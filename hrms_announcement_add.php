<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

/*
 * CIS HRMS - general Announcement module (Phase 8B).
 * Independent of the old staff_announcement/TV-widget feature and of
 * circular_tb - uses its own table announcement_tb, created in Phase 8B.
 * Upload validation here is hard-blocking: if the attachment fails any
 * check, the DB insert does NOT happen (unlike circular_add.php's
 * upload block, which logs a warning but inserts anyway).
 */

define('CIS_ANNOUNCEMENT_UPLOAD_DIR', __DIR__ . '/files/announcement/');
define('CIS_ANNOUNCEMENT_MAX_BYTES', 2 * 1024 * 1024); // 2MB

function cis_announcement_allowed_types() {
    return array(
        'jpg'  => array('type' => 'image', 'mime' => array('image/jpeg')),
        'jpeg' => array('type' => 'image', 'mime' => array('image/jpeg')),
        'png'  => array('type' => 'image', 'mime' => array('image/png')),
        'gif'  => array('type' => 'image', 'mime' => array('image/gif')),
        'pdf'  => array('type' => 'pdf',   'mime' => array('application/pdf')),
    );
}

/*
 * Validates $_FILES['attachment'] and, on success, moves it into
 * files/announcement/ under a cryptographically random filename.
 * Returns array('ok'=>bool, 'error'=>string, 'attachment_path'=>..,
 * 'attachment_type'=>.., 'attachment_name'=>..) - 'ok'=false means the
 * caller MUST NOT insert the DB row.
 */
function cis_announcement_handle_upload($file) {
    if (!$file || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return array('ok' => true, 'attachment_path' => null, 'attachment_type' => null, 'attachment_name' => null);
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return array('ok' => false, 'error' => 'Upload failed (error code ' . $file['error'] . ').');
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        return array('ok' => false, 'error' => 'Invalid upload.');
    }

    $original_name = basename($file['name']);
    if ($original_name === '' || $original_name === '.' || $original_name === '..') {
        return array('ok' => false, 'error' => 'Invalid file name.');
    }

    if ($file['size'] <= 0 || $file['size'] > CIS_ANNOUNCEMENT_MAX_BYTES) {
        return array('ok' => false, 'error' => 'File must be a non-empty file no larger than 2 MB.');
    }

    // Extension check - reject anything with more than one extension
    // segment we don't recognise (blocks "test.php.jpg" style tricks by
    // requiring the FINAL extension to be in the whitelist AND rejecting
    // filenames that contain a disallowed extension anywhere in the name).
    $lower_name = strtolower($original_name);
    $dangerous_ext = array('php','phtml','php3','php4','php5','php7','phar','pht','htaccess','htm','html','js','shtml','cgi','exe','sh');
    foreach ($dangerous_ext as $bad) {
        if (preg_match('/\.' . preg_quote($bad, '/') . '(\.|$)/', $lower_name)) {
            return array('ok' => false, 'error' => 'File type not allowed.');
        }
    }

    $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
    $allowed = cis_announcement_allowed_types();
    if (!isset($allowed[$ext])) {
        return array('ok' => false, 'error' => 'Allowed file types: jpg, jpeg, png, gif, pdf.');
    }

    // MIME check via finfo - must agree with the extension's expected type.
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $detected_mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : false;
    if ($finfo) finfo_close($finfo);
    if (!$detected_mime || !in_array($detected_mime, $allowed[$ext]['mime'], true)) {
        return array('ok' => false, 'error' => 'File content does not match its extension.');
    }

    if (!is_dir(CIS_ANNOUNCEMENT_UPLOAD_DIR)) {
        if (!mkdir(CIS_ANNOUNCEMENT_UPLOAD_DIR, 0755, true) && !is_dir(CIS_ANNOUNCEMENT_UPLOAD_DIR)) {
            return array('ok' => false, 'error' => 'Could not create upload directory.');
        }
    }

    $stored_name = bin2hex(random_bytes(16)) . '.' . $ext;
    $dest_path = CIS_ANNOUNCEMENT_UPLOAD_DIR . $stored_name;

    // Defense in depth: confirm the resolved destination is still inside
    // the intended directory (guards against any unexpected basename()
    // edge case producing a path-traversal sequence).
    $real_dir = realpath(CIS_ANNOUNCEMENT_UPLOAD_DIR);
    if ($real_dir === false || strpos($stored_name, '/') !== false || strpos($stored_name, '\\') !== false) {
        return array('ok' => false, 'error' => 'Invalid destination path.');
    }

    if (!move_uploaded_file($file['tmp_name'], $dest_path)) {
        return array('ok' => false, 'error' => 'Could not save uploaded file.');
    }

    return array(
        'ok' => true,
        'attachment_path' => $stored_name,
        'attachment_type' => $allowed[$ext]['type'],
        'attachment_name' => $original_name,
    );
}

$report = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $form_reset = $_POST['form_reset'] ?? '';
    if (($_SESSION['check_form_submit'] ?? null) != $form_reset) {
        $_SESSION['check_form_submit'] = $form_reset;

        if (($_POST['Submit'] ?? '') == 'Submit') {
            $u_title = trim($_POST['title'] ?? '');
            $u_message = trim($_POST['message'] ?? '');
            $u_target_audience = $_POST['target_audience'] ?? '';
            $u_start_dt = $_POST['start_dt'] ?? '';
            $u_expiry_dt = $_POST['expiry_dt'] ?? '';
            $u_is_active = isset($_POST['is_active']) ? 1 : 0;

            $errors = array();
            if ($u_title === '') $errors[] = 'Title is required.';
            if ($u_message === '') $errors[] = 'Message is required.';
            if (!in_array($u_target_audience, array('staff', 'student', 'both'), true)) $errors[] = 'Target audience is required.';

            $start_ts = strtotime($u_start_dt);
            $expiry_ts = strtotime($u_expiry_dt);
            if (!$u_start_dt || $start_ts === false) $errors[] = 'A valid start date/time is required.';
            if (!$u_expiry_dt || $expiry_ts === false) $errors[] = 'A valid expiry date/time is required.';
            if ($start_ts !== false && $expiry_ts !== false && $expiry_ts <= $start_ts) $errors[] = 'Expiry date/time must be after the start date/time.';

            $upload_result = cis_announcement_handle_upload($_FILES['attachment'] ?? null);
            if (!$upload_result['ok']) $errors[] = $upload_result['error'];

            if (count($errors) === 0) {
                $db = $GLOBALS['__CIS_MYSQLI'];
                $u_title_esc = mysqli_real_escape_string($db, $u_title);
                $u_message_esc = mysqli_real_escape_string($db, $u_message);
                $u_target_audience_esc = mysqli_real_escape_string($db, $u_target_audience);
                $u_start_dt_sql = date('Y-m-d H:i:s', $start_ts);
                $u_expiry_dt_sql = date('Y-m-d H:i:s', $expiry_ts);
                $attachment_path_sql = $upload_result['attachment_path'] !== null ? "'" . mysqli_real_escape_string($db, $upload_result['attachment_path']) . "'" : 'NULL';
                $attachment_type_sql = $upload_result['attachment_type'] !== null ? "'" . mysqli_real_escape_string($db, $upload_result['attachment_type']) . "'" : 'NULL';
                $attachment_name_sql = $upload_result['attachment_name'] !== null ? "'" . mysqli_real_escape_string($db, $upload_result['attachment_name']) . "'" : 'NULL';
                $a_username_esc = mysqli_real_escape_string($db, $a_username);
                $a_user_ip_esc = mysqli_real_escape_string($db, $a_user_ip);

                $sql_query = "INSERT INTO announcement_tb
                    (title, message, attachment_path, attachment_type, attachment_name, target_audience, start_dt, expiry_dt, is_active, del, created_by, created_dt, created_ip)
                    VALUES
                    ('$u_title_esc', '$u_message_esc', $attachment_path_sql, $attachment_type_sql, $attachment_name_sql, '$u_target_audience_esc', '$u_start_dt_sql', '$u_expiry_dt_sql', '$u_is_active', 1, '$a_username_esc', '$a_user_dt', '$a_user_ip_esc')";

                $sql_result = mysqli_query($db, $sql_query);
                if ($sql_result) {
                    $log_object = array($url_ref, 'Update', 'Successful', 1, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
                    insert_log($log_object);
                    $report = '<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Announcement added.</div>';
                } else {
                    // Insert failed after a successful upload - remove the
                    // orphaned file so files/announcement/ doesn't accumulate
                    // attachments with no matching DB row.
                    if ($upload_result['attachment_path']) {
                        @unlink(CIS_ANNOUNCEMENT_UPLOAD_DIR . $upload_result['attachment_path']);
                    }
                    $report = '<div class="alert alert-block alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Wrong!</strong> Please try again...</div>';
                }
            } else {
                if ($upload_result['ok'] && $upload_result['attachment_path']) {
                    @unlink(CIS_ANNOUNCEMENT_UPLOAD_DIR . $upload_result['attachment_path']);
                }
                $report = '<div class="alert alert-block alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Error:</strong> ' . htmlspecialchars(implode(' ', $errors), ENT_QUOTES) . '</div>';
            }
        }
    }
} else {
    $bs_post_data = print_r($_REQUEST, true);
    $bs_post_data = addslashes($bs_post_data);
    $log_object = array($url_ref, 'View', 'Successful', $bs_post_data, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
    insert_log($log_object);
}
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>
  </head>

  <body>

  <section id="container" >

      <!--header start-->
      <?PHP require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		  <?PHP echo $breadcrumb_details ?>
              <div class="row">
				<?PHP
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
			   <!-- Popup message-->
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                     <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

                    <div class="form-group ">
                   		 <label for="title" class="control-label col-sm-2">Title  <span class="text-danger">*</span></label>
                   		 <div class="col-sm-5"> <input name="title" type="text" class="form-control" maxlength="255" required/>
                   		 </div>
                    </div>

                    <div class="form-group ">
                    <label for="message" class="control-label col-sm-2">Message <span class="text-danger">*</span></label>
                    <div class="col-sm-7"><textarea name="message" class="form-control" rows="5" required></textarea>
                    </div>
                    </div>

                    <div class="form-group ">
                    <label for="attachment" class="control-label col-sm-2">Attachment</label>
                    <div class="col-sm-5"><input name="attachment" type="file" class="form-control" accept=".jpg,.jpeg,.png,.gif,.pdf">
                    <small class="text-muted">Optional. Allowed: jpg, jpeg, png, gif, pdf. Maximum 2 MB.</small>
                    </div>
                    </div>

                <div class="form-group ">
				 <label for="target_audience" class="control-label col-sm-2">Target Audience <span class="text-danger">*</span></label>
				 <div class="col-sm-5">
				 <label>  <input name="target_audience" type="radio" value="staff" required /> Staff </label>
				 <label>  <input name="target_audience" type="radio" value="student" /> Student </label>
				 <label>  <input name="target_audience" type="radio" value="both" /> Both </label>
				 </div>
					  </div>

                     <div class="form-group ">
                     		<label for="start_dt" class="control-label col-sm-2">Start Date/Time <span class="text-danger" >*</span></label>
                     		<div class="col-sm-3">
                     		 <input name="start_dt" type="text"  class="form-control" id="start_dt" required placeholder="YYYY-MM-DD HH:MM:SS" />
                       		</div>
							 <label for="expiry_dt" class="control-label col-sm-2">Expiry Date/Time<span class="text-danger" >*</span></label>
                             <div class="col-sm-3">
							 <input name="expiry_dt" type="text"  class="form-control" id="expiry_dt" required placeholder="YYYY-MM-DD HH:MM:SS" />
                                         </div>
                       </div>

					  <div class="form-group ">
				 <label for="is_active" class="control-label col-sm-2">Active </label>
				 <div class="col-sm-3">
				 <label>  <input name="is_active" type="checkbox" value="1" checked /> Active </label>
				 </div>
					  </div>

                   		   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">

                                              <button class="btn btn-danger" name="Submit" type="submit" value="Submit">Save</button>
                                              <button class="btn btn-default" type="reset">Reset</button>
											  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                                          </div>
                                      </div>

                                  </form>
                              </div>
						  <?PHP echo $report ?>
						   </div>
                      </section></div>    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>

   <?PHP echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker'].$basic_js_details_array['text_editor'];?>
<script>
$(document).ready(function() {
  if ($.fn.datetimepicker) {
    $('#start_dt').datetimepicker({format: 'Y-m-d H:i:s'});
    $('#expiry_dt').datetimepicker({format: 'Y-m-d H:i:s'});
  }
});
</script>
  </body>
</html>
