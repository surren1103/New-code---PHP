<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST handling below runs
require_once(dirname(__FILE__) . '/announcement_lib.php');
cis_ann_require_access(basename(__FILE__)); // fail closed: also deny a page that has no menu row

/*
 * CIS HRMS - scheduled Staff notifications: create (Save Draft / Publish).
 * Uses announcement_tb. Times are Asia/Kolkata wall-clock times; a published row is
 * shown on the Staff Dashboard while start_dt <= now <= expiry_dt (see staff/dashboard.php).
 * All writes: session CSRF token, prepared statements, audit through insert_log().
 */

$report = '';
$form = array('title' => '', 'message' => '', 'priority' => '0', 'start_dt' => '', 'expiry_dt' => '', 'link_url' => '', 'link_label' => '', 'target_audience' => 'staff');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!cis_ann_csrf_ok()) {
        // Rejected before anything is read or written.
        cis_ann_audit('Create', 'Unsuccessful', 'csrf_rejected');
        $report = cis_ann_alert('err', 'Your session form token is missing or has expired. Nothing was saved - please reload the page and try again.');
    } else {
        $form_reset = $_POST['form_reset'] ?? '';
        if (($_SESSION['check_form_submit'] ?? null) != $form_reset) {
            $_SESSION['check_form_submit'] = $form_reset;

            $action = $_POST['action'] ?? '';
            if ($action === 'draft' || $action === 'publish') {
                $publish = ($action === 'publish');
                $now = cis_ann_now();
                $v = cis_ann_validate_form($_POST, $publish, $now, array('staff'));
                $errors = $v['errors'];
                $d = $v['data'];

                $upload_result = cis_announcement_handle_upload($_FILES['attachment'] ?? null);
                if (!$upload_result['ok']) $errors[] = $upload_result['error'];

                if (count($errors) === 0) {
                    $status = $publish ? 1 : 0;
                    $n = cis_ann_exec(
                        'INSERT INTO announcement_tb (title, message, attachment_path, attachment_type, attachment_name, target_audience, start_dt, expiry_dt, is_active, status, priority, link_url, link_label, del, created_by, created_dt, created_ip)
                         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,1,?,?,?)',
                        'ssssssssiiisssss',
                        array($d['title'], $d['message'], $upload_result['attachment_path'], $upload_result['attachment_type'], $upload_result['attachment_name'],
                              $d['target'], $d['start'], $d['expiry'], $status, $status, $d['priority'], $d['link_url'], $d['link_label'],
                              (string)$a_username, $now, (string)$a_user_ip)
                    );
                    if ($n !== false && $n > 0) {
                        $new_id = (int)mysqli_insert_id($GLOBALS['__CIS_MYSQLI']);
                        cis_ann_audit($publish ? 'Publish' : 'Create', 'Successful', 'id:' . $new_id . ' status:' . ($publish ? 'published' : 'draft'));
                        $report = cis_ann_alert('ok', $publish ? 'Notification published.' : 'Draft saved.');
                    } else {
                        if ($upload_result['attachment_path']) {
                            @unlink(CIS_ANNOUNCEMENT_UPLOAD_DIR . $upload_result['attachment_path']);
                        }
                        cis_ann_audit('Create', 'Unsuccessful', 'insert_failed');
                        $report = cis_ann_alert('err', 'The notification could not be saved. Please try again.');
                        $form = array('title' => $d['title'], 'message' => $d['message'], 'priority' => (string)$d['priority'], 'start_dt' => (string)($_POST['start_dt'] ?? ''), 'expiry_dt' => (string)($_POST['expiry_dt'] ?? ''), 'link_url' => (string)($_POST['link_url'] ?? ''), 'link_label' => (string)($_POST['link_label'] ?? ''), 'target_audience' => 'staff');
                    }
                } else {
                    if ($upload_result['ok'] && $upload_result['attachment_path']) {
                        @unlink(CIS_ANNOUNCEMENT_UPLOAD_DIR . $upload_result['attachment_path']);
                    }
                    cis_ann_audit('Create', 'Unsuccessful', 'validation_failed');
                    $report = cis_ann_alert('err', implode(' ', $errors));
                    // keep what the admin typed (escaped when rendered)
                    $form = array('title' => (string)($_POST['title'] ?? ''), 'message' => (string)($_POST['message'] ?? ''), 'priority' => (string)($_POST['priority'] ?? '0'), 'start_dt' => (string)($_POST['start_dt'] ?? ''), 'expiry_dt' => (string)($_POST['expiry_dt'] ?? ''), 'link_url' => (string)($_POST['link_url'] ?? ''), 'link_label' => (string)($_POST['link_label'] ?? ''), 'target_audience' => 'staff');
                }
            }
        }
    }
} else {
    cis_ann_audit('View', 'Successful', '');
}
$h = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>
	<style>
	.ann-preview{border:1px solid #dcdcdc;border-left-width:5px;border-radius:4px;padding:12px 14px;background:#fff;max-width:520px}
	.ann-preview.p0{border-left-color:#1b5282}.ann-preview.p1{border-left-color:#d68a00}.ann-preview.p2{border-left-color:#c0392b}
	.ann-preview h5{margin:0 0 6px;font-weight:600}
	.ann-preview .ann-pv-msg{white-space:pre-wrap;margin:0 0 6px;overflow-wrap:anywhere}
	.ann-preview .ann-pv-meta{color:#777;font-size:12px}
	.ann-count{color:#777;font-size:12px}
	</style>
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
                    <?PHP echo cis_ann_csrf_field(); ?>

                    <div class="form-group ">
		 <label for="title" class="control-label col-sm-2">Title  <span class="text-danger">*</span></label>
		 <div class="col-sm-5"> <input name="title" id="title" type="text" class="form-control" maxlength="255" required value="<?PHP echo $h($form['title']); ?>"/>
		 </div>
                    </div>

                    <div class="form-group ">
                    <label for="message" class="control-label col-sm-2">Message <span class="text-danger">*</span></label>
                    <div class="col-sm-7"><textarea name="message" id="message" class="form-control" rows="5" maxlength="5000" required><?PHP echo $h($form['message']); ?></textarea>
                    <small class="ann-count">Plain text only (HTML is not rendered). <span id="msg_count">0</span>/5000</small>
                    </div>
                    </div>

                    <div class="form-group ">
                    <label for="attachment" class="control-label col-sm-2">Attachment</label>
                    <div class="col-sm-5"><input name="attachment" type="file" class="form-control" accept=".jpg,.jpeg,.png,.gif,.pdf">
                    <small class="text-muted">Optional. Allowed: jpg, jpeg, png, gif, pdf. Maximum 2 MB.</small>
                    </div>
                    </div>

                <div class="form-group ">
				 <label for="priority" class="control-label col-sm-2">Priority</label>
				 <div class="col-sm-3">
				 <select name="priority" id="priority" class="form-control">
				 <?PHP foreach (cis_ann_priority_labels() as $pv => $pl) { echo '<option value="'.$pv.'"'.((string)$pv === (string)$form['priority'] ? ' selected' : '').'>'.$h($pl).'</option>'; } ?>
				 </select>
				 <small class="text-muted">Urgent notices also open as a pop-up on the Staff Dashboard.</small>
				 </div>
				 <label for="target_audience" class="control-label col-sm-2">Target</label>
				 <div class="col-sm-3">
				 <select name="target_audience" id="target_audience" class="form-control">
				 <option value="staff" selected>All Staff</option>
				 </select>
				 </div>
				</div>

                     <div class="form-group ">
		<label for="start_dt" class="control-label col-sm-2">Start Date/Time <span class="text-danger" >*</span></label>
		<div class="col-sm-3">
		 <input name="start_dt" type="text"  class="form-control" id="start_dt" required autocomplete="off" placeholder="YYYY-MM-DD HH:MM" value="<?PHP echo $h($form['start_dt']); ?>" />
		</div>
							 <label for="expiry_dt" class="control-label col-sm-2">End Date/Time<span class="text-danger" >*</span></label>
                             <div class="col-sm-3">
							 <input name="expiry_dt" type="text"  class="form-control" id="expiry_dt" required autocomplete="off" placeholder="YYYY-MM-DD HH:MM" value="<?PHP echo $h($form['expiry_dt']); ?>" />
                                         </div>
                       </div>
                     <div class="form-group ">
                       <div class="col-sm-offset-2 col-sm-8"><small class="text-muted"><strong>Times are Asia/Kolkata.</strong> A date without a time starts at 00:00 and ends at 23:59:59. An end date/time is required.</small></div>
                     </div>

                     <div class="form-group ">
		<label for="link_label" class="control-label col-sm-2">Link Label</label>
		<div class="col-sm-3">
		 <input name="link_label" id="link_label" type="text" class="form-control" maxlength="60" placeholder="e.g. Apply now" value="<?PHP echo $h($form['link_label']); ?>" />
		</div>
							 <label for="link_url" class="control-label col-sm-2">Link URL</label>
                             <div class="col-sm-3">
							 <input name="link_url" id="link_url" type="text" class="form-control" maxlength="500" placeholder="https://... or circular.php" value="<?PHP echo $h($form['link_url']); ?>" />
                             </div>
                       </div>
                     <div class="form-group ">
                       <div class="col-sm-offset-2 col-sm-8"><small class="text-muted">Optional. Only https:// addresses or the name of a staff page (for example <code>circular.php</code>) are accepted.</small></div>
                     </div>

                     <div class="form-group ">
                       <label class="control-label col-sm-2">Preview</label>
                       <div class="col-sm-8">
                         <div class="ann-preview p0" id="ann_preview" aria-live="polite">
                           <h5 id="pv_title">Title</h5>
                           <p class="ann-pv-msg" id="pv_msg">Message</p>
                           <div class="ann-pv-meta" id="pv_meta"></div>
                         </div>
                       </div>
                     </div>

		   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">

                                              <button class="btn btn-default" name="action" type="submit" value="draft">Save Draft</button>
                                              <button class="btn btn-danger" name="action" type="submit" value="publish">Publish</button>
                                              <a class="btn btn-link" href="hrms_announcement_edit.php">Manage notifications</a>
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
    $('#start_dt').datetimepicker({format: 'Y-m-d H:i'});
    $('#expiry_dt').datetimepicker({format: 'Y-m-d H:i'});
  }
  // Live preview: built with textContent only, so nothing typed here is ever interpreted as HTML.
  var names = ['Normal', 'Important', 'Urgent'];
  function val(id) { return document.getElementById(id).value; }
  function refresh() {
    var p = val('priority');
    document.getElementById('ann_preview').className = 'ann-preview p' + (['0','1','2'].indexOf(p) > -1 ? p : '0');
    document.getElementById('pv_title').textContent = val('title') || 'Title';
    document.getElementById('pv_msg').textContent = val('message') || 'Message';
    var meta = names[+p] + ' · ' + (val('start_dt') || '...') + ' → ' + (val('expiry_dt') || '...') + ' (Asia/Kolkata)';
    if (val('link_url')) { meta += ' · Link: ' + (val('link_label') || 'Open'); }
    document.getElementById('pv_meta').textContent = meta;
    document.getElementById('msg_count').textContent = val('message').length;
  }
  ['title','message','priority','start_dt','expiry_dt','link_url','link_label'].forEach(function (id) {
    var el = document.getElementById(id);
    el.addEventListener('input', refresh); el.addEventListener('change', refresh);
  });
  setInterval(refresh, 1000); // picks up values set by the date picker
  refresh();
});
</script>
  </body>
</html>
