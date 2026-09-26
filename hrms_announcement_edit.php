<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$edit_row_id='';

/*
 * CIS HRMS - general Announcement module list/edit/soft-delete (Phase 8B).
 * See hrms_announcement_add.php for the shared upload-validation rules
 * (hard-blocking, random filename, MIME+extension check).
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

function cis_announcement_handle_upload($file) {
    if (!$file || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return array('ok' => true, 'attachment_path' => null, 'attachment_type' => null, 'attachment_name' => null, 'replaced' => false);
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
    if (strpos($stored_name, '/') !== false || strpos($stored_name, '\\') !== false) {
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
        'replaced' => true,
    );
}

/*
 * Deletes an attachment file belonging to THIS module's upload dir only,
 * and only after confirming no other non-deleted announcement_tb row
 * still references the same attachment_path (defensive, though paths
 * are randomly generated and effectively unique).
 */
function cis_announcement_safe_delete_attachment($db, $stored_name, $exclude_id) {
    if (!$stored_name) return;
    $stored_name_esc = mysqli_real_escape_string($db, $stored_name);
    $exclude_id_int = (int)$exclude_id;
    $r = mysqli_query($db, "SELECT id FROM announcement_tb WHERE attachment_path='$stored_name_esc' AND id!='$exclude_id_int' AND del=1 LIMIT 1");
    if ($r && mysqli_num_rows($r) > 0) return; // still referenced elsewhere - do not delete
    $real_dir = realpath(CIS_ANNOUNCEMENT_UPLOAD_DIR);
    $target = realpath(CIS_ANNOUNCEMENT_UPLOAD_DIR . $stored_name);
    if ($real_dir && $target && strpos($target, $real_dir) === 0) {
        @unlink($target);
    }
}

$db = $GLOBALS['__CIS_MYSQLI'];
$report = '';

if ($_SERVER['REQUEST_METHOD']=='POST')
{
if (($_POST['delete'] ?? '') == 'Confirm')
{
$confirm = (int)($_POST['confirm'] ?? 0);
$sql_query = "UPDATE announcement_tb SET
	del= 0,
	updated_dt= '$a_user_dt',
	updated_ip= '$a_user_ip',
	updated_by= '".mysqli_real_escape_string($db,$a_username)."'
	where id = '$confirm'";
$result = mysqli_query($db, $sql_query);
if ($result) {
$report='<div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Announcement deleted...</div>';
$log_object=array($url_ref,'Delete','Successful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
} else {
$report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
$log_object=array($url_ref,'Delete','Unsuccessful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
else if (($_POST['Submit'] ?? '') == 'Save')
{
$edit_row_id = (int)($_POST['edit_row_id'] ?? 0);
$u_title = trim($_POST['title'] ?? '');
$u_message = trim($_POST['message'] ?? '');
$u_target_audience = $_POST['target_audience'] ?? '';
$u_start_dt = $_POST['start_dt'] ?? '';
$u_expiry_dt = $_POST['expiry_dt'] ?? '';
$u_is_active = isset($_POST['is_active']) ? 1 : 0;
$remove_attachment = isset($_POST['remove_attachment']) ? 1 : 0;

$errors = array();
if ($u_title === '') $errors[] = 'Title is required.';
if ($u_message === '') $errors[] = 'Message is required.';
if (!in_array($u_target_audience, array('staff','student','both'), true)) $errors[] = 'Target audience is required.';

$start_ts = strtotime($u_start_dt);
$expiry_ts = strtotime($u_expiry_dt);
if (!$u_start_dt || $start_ts === false) $errors[] = 'A valid start date/time is required.';
if (!$u_expiry_dt || $expiry_ts === false) $errors[] = 'A valid expiry date/time is required.';
if ($start_ts !== false && $expiry_ts !== false && $expiry_ts <= $start_ts) $errors[] = 'Expiry date/time must be after the start date/time.';

$upload_result = cis_announcement_handle_upload($_FILES['attachment'] ?? null);
if (!$upload_result['ok']) $errors[] = $upload_result['error'];

if (count($errors) === 0) {
    $r = mysqli_query($db, "SELECT attachment_path FROM announcement_tb WHERE id='$edit_row_id' LIMIT 1");
    $existing = $r ? mysqli_fetch_assoc($r) : null;
    $old_attachment = $existing ? $existing['attachment_path'] : null;

    $u_title_esc = mysqli_real_escape_string($db, $u_title);
    $u_message_esc = mysqli_real_escape_string($db, $u_message);
    $u_target_audience_esc = mysqli_real_escape_string($db, $u_target_audience);
    $u_start_dt_sql = date('Y-m-d H:i:s', $start_ts);
    $u_expiry_dt_sql = date('Y-m-d H:i:s', $expiry_ts);

    if ($upload_result['replaced']) {
        $attachment_path_sql = "'".mysqli_real_escape_string($db,$upload_result['attachment_path'])."'";
        $attachment_type_sql = "'".mysqli_real_escape_string($db,$upload_result['attachment_type'])."'";
        $attachment_name_sql = "'".mysqli_real_escape_string($db,$upload_result['attachment_name'])."'";
    } elseif ($remove_attachment) {
        $attachment_path_sql = 'NULL';
        $attachment_type_sql = 'NULL';
        $attachment_name_sql = 'NULL';
    } else {
        $attachment_path_sql = 'attachment_path';
        $attachment_type_sql = 'attachment_type';
        $attachment_name_sql = 'attachment_name';
    }

    $sql_update = "UPDATE announcement_tb SET
    title = '$u_title_esc',
    message = '$u_message_esc',
    attachment_path = $attachment_path_sql,
    attachment_type = $attachment_type_sql,
    attachment_name = $attachment_name_sql,
    target_audience = '$u_target_audience_esc',
    start_dt = '$u_start_dt_sql',
    expiry_dt = '$u_expiry_dt_sql',
    is_active = '$u_is_active',
    updated_dt= '$a_user_dt',
    updated_ip= '$a_user_ip',
    updated_by= '".mysqli_real_escape_string($db,$a_username)."'
    where id ='$edit_row_id'";

    $result = mysqli_query($db, $sql_update);
    if ($result) {
        if (($upload_result['replaced'] || $remove_attachment) && $old_attachment) {
            cis_announcement_safe_delete_attachment($db, $old_attachment, $edit_row_id);
        }
        $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Announcement updated...</div>';
        $log_object=array($url_ref,'Update','Successful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
        insert_log($log_object);
        $edit_row_id='';
    } else {
        if ($upload_result['replaced'] && $upload_result['attachment_path']) {
            @unlink(CIS_ANNOUNCEMENT_UPLOAD_DIR . $upload_result['attachment_path']);
        }
        $report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
        $log_object=array($url_ref,'Update','Unsuccessful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
        insert_log($log_object);
    }
} else {
    if ($upload_result['ok'] && $upload_result['replaced'] && $upload_result['attachment_path']) {
        @unlink(CIS_ANNOUNCEMENT_UPLOAD_DIR . $upload_result['attachment_path']);
    }
    $report='<div class="alert alert-block alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Error:</strong> '.htmlspecialchars(implode(' ',$errors),ENT_QUOTES).'</div>';
}
}
else if (isset($_POST['update']) && sizeof($_POST['update'])>0)
{
$update=$_POST['update'];
foreach($update as $edit_row_id)
break;
$log_object=array($url_ref,'View','Successful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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

  <section id="container" class="">
      <!--header start-->
      <?PHP require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		     <?PHP echo $breadcrumb_details ;	?>
              <div class="row">
				<?PHP
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>
                  <div class="col-lg-12">
				  <section class="panel">
                      <div class="panel-body">

					  <?PHP if($edit_row_id=='')
					  { ?>
					<form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >

							 <div class="form-group ">
                                          <div class="col-sm-6">
										  <div class="col-sm-6">
										   <input class="form-control " id="search" name="search" type="text" autocomplete="off" value="<?PHP echo htmlspecialchars($_REQUEST['search'] ?? '', ENT_QUOTES); ?>" />
										   </div>
										   <div class="col-sm-2" style="padding-left:0px;">
										   <button class="btn btn-sm btn-info icon-search"   title="Search" id="searchbtn" name="searchbtn"  value="Search" >
									 </button>
										   </div>
                                          </div>
										   <div  class="col-sm-6">
										   <ul class="pagination pagination-sm pull-right">
										   <?PHP
										$search_string='';
										$news_link_details='';
										$search_req = $_REQUEST['search'] ?? '';
										if ($search_req !== '' && (ctype_alnum(str_replace(array(' ',',','-','.'),'',$search_req))))
										{
										   $search_string=" AND ( title LIKE '%".mysqli_real_escape_string($db,$search_req)."%'  OR message LIKE '%".mysqli_real_escape_string($db,$search_req)."%' ) ";
										   $news_link_details="search=".urlencode($search_req)."&";
										}
										 $sql_section_region='SELECT id FROM announcement_tb where del =1 '.$search_string.' ';
										  $total_pages=mysqli_num_rows(mysqli_query($db, $sql_section_region));
										  $limit=20;
										  $start=0;
										  $page=(int)($_REQUEST['page'] ?? 0);
										  $pagenation_details=call_pagenation($total_pages,$url,$page,$news_link_details,$limit);
										  if($pagenation_details[1])
										  $start=$pagenation_details[1];
										if(($start+$limit)>$total_pages)
										$current_count=$total_pages;
										else
										$current_count=($start+$limit);
										if($total_pages>0)
										echo 'Showing '.($start+1).' to '.($current_count).' of '.$total_pages.' entries';
										else
										echo 'Showing 0 to 0 of 0 entries';
	                                  ?>
									  </ul>
                                </div>
                               </div>
							 <div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                                  <div class="modal-dialog">
                                      <div class="modal-content">
                                          <div class="modal-header">
                                              <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                                              <h4 class="modal-title">Confirm</h4>
                                          </div>
                                          <div class="modal-body">
                                              Are you sure to delete...
                                          </div>
                                          <div class="modal-footer">
                                              <button data-dismiss="modal" class="btn btn-default" type="button">Close</button>
											  <input type="hidden" id="confirm" name="confirm" value=""/>
                                              <button class="btn btn-warning" type="submit" value="Confirm" name="delete" >Confirm</button>
                                          </div>
                                      </div>
                                  </div>
                              </div>
                          <table class="table table-hover" id="sample_1">
                            <thead>
                              <tr>
                                <th>ID</th>
                                <th>Title </th>
								 <th>Audience </th>
								 <th>Start</th>
								 <th>Expiry</th>
								 <th>Active</th>
								 <th>Attachment</th>
								 <th>Created By</th>
								 <th>Created Date</th>
                                <th>Actions</th>
                              </tr>
                            </thead>
                            <tbody>
	<?PHP
	$counter=0;
	$sql='SELECT * FROM announcement_tb WHERE del=1 '.$search_string.' ORDER BY id DESC LIMIT '.$start.','.$limit;
	$result=mysqli_query($db, $sql);
	$row_count= mysqli_num_rows($result);
	if($row_count>0){
	while(($rows=mysqli_fetch_array($result))!=false)
   {
        $p_id = $rows['id'];
        $p_title= htmlspecialchars(stripslashes($rows['title']), ENT_QUOTES);
        $p_audience= htmlspecialchars($rows['target_audience'], ENT_QUOTES);
        $p_start= $rows['start_dt'];
        $p_expiry= $rows['expiry_dt'];
        $p_active= $rows['is_active']==1 ? 'Yes' : 'No';
        $p_attach_name= $rows['attachment_name'] ? htmlspecialchars($rows['attachment_name'], ENT_QUOTES) : '-';
        $p_created_by= htmlspecialchars($rows['created_by'], ENT_QUOTES);
        $p_created_dt= $rows['created_dt'];
                echo '<tr class="odd gradeX" >
					  <td>'.$p_id.'</td>
				      <td >'.$p_title.'</td>
							 <td >'.ucwords($p_audience).'</td>
							 <td >'.$p_start.'</td>
							 <td >'.$p_expiry.'</td>
							 <td >'.$p_active.'</td>
							 <td >'.$p_attach_name.'</td>
							 <td >'.$p_created_by.'</td>
							 <td >'.$p_created_dt.'</td>
							<td nowrap>
							<button class="btn btn-sm btn-primary"   title="Edit" id="inline_save_'.$counter.'" name="update['.$counter.']"  value="'.$p_id.'" ><i class="icon-pencil"></i></button>
							<a class="btn btn-sm btn-danger padding_8" title="Trash" id="inline_delete_'.$counter.'" data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$p_id.'\'"><i class="icon-trash " ></i></a>
							</td>
                       </tr>';
					   $counter++;
		}
		}else{
		echo '<tr class="odd gradeX"><td colspan="10">No data available</td> </tr>';
		}
		?>
                            </tbody>
                          </table>
					   <div class="col-sm-12">
					   <div  class="text-center">
							<?PHP echo  $pagenation_details[0] ?? '' ?>
                          </div>
					  </div>
					  </form>
			      <?PHP
				  }
				  else
				  {
				  if($edit_row_id!='')
				  {
$afor_array=array('staff', 'student', 'both');
    $sql='SELECT * FROM announcement_tb WHERE del=1 and id="'.(int)$edit_row_id.'" ';
    $result=mysqli_query($db, $sql);
    $rows=mysqli_fetch_array($result);
    $p_id = $rows['id'];
    $p_title= stripslashes($rows['title']);
    $p_message= stripslashes($rows['message']);
    $p_target_audience= $rows['target_audience'];
    $p_start_dt= $rows['start_dt'];
    $p_expiry_dt= $rows['expiry_dt'];
    $p_is_active= $rows['is_active'];
    $p_attachment_name= $rows['attachment_name'];

	$afor_str='';
	foreach($afor_array as $afor)
	{
		$tchecked='';
		if($afor==$p_target_audience)
		$tchecked='checked';
		$afor_str.='<label><input name="target_audience" type="radio"    value="'.$afor.'" '.$tchecked.' required />&nbsp; '.ucwords($afor).' &nbsp; </label>';
	}
				}
				  ?>

			   <div class="form">
								 <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP echo $url.'?page='.($_REQUEST['page'] ?? '').'&search='.urlencode($_REQUEST['search'] ?? '') ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>

                      <div class="row">
                      <section class="panel">
                          <div class="panel-body bio-graph-info">
						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

                    <div class="form-group ">
                   		 <label for="title" class="control-label col-sm-2">Title  <span class="text-danger">*</span></label>
                   		 <div class="col-sm-5"> <input name="title" type="text" class="form-control" maxlength="255" required value="<?PHP echo htmlentities($p_title, ENT_QUOTES) ?>" />
                   		 </div>
                    </div>

                    <div class="form-group ">
                    <label for="message" class="control-label col-sm-2">Message <span class="text-danger">*</span></label>
                    <div class="col-sm-7"><textarea name="message" class="form-control" rows="5" required><?PHP echo htmlentities($p_message, ENT_QUOTES) ?></textarea>
                    </div>
                    </div>

                    <div class="form-group ">
                    <label class="control-label col-sm-2">Current Attachment</label>
                    <div class="col-sm-5"><?PHP echo $p_attachment_name ? htmlspecialchars($p_attachment_name, ENT_QUOTES) : '<em>None</em>'; ?>
                    <?PHP if ($p_attachment_name) { ?>
                    <br><label><input type="checkbox" name="remove_attachment" value="1"> Remove current attachment</label>
                    <?PHP } ?>
                    </div>
                    </div>

                    <div class="form-group ">
                    <label for="attachment" class="control-label col-sm-2">Replace Attachment</label>
                    <div class="col-sm-5"><input name="attachment" type="file" class="form-control" accept=".jpg,.jpeg,.png,.gif,.pdf">
                    <small class="text-muted">Optional. Allowed: jpg, jpeg, png, gif, pdf. Maximum 2 MB.</small>
                    </div>
                    </div>

                <div class="form-group ">
				 <label for="target_audience" class="control-label col-sm-2">Target Audience </label>
				 <div class="col-sm-5"> <?PHP echo $afor_str ?></div>
					  </div>

                     <div class="form-group ">
                     		<label for="start_dt" class="control-label col-sm-2">Start Date/Time <span class="text-danger" >*</span></label>
                     		<div class="col-sm-3">
                     		 <input name="start_dt" type="text"  class="form-control" id="start_dt" required value="<?PHP echo htmlspecialchars($p_start_dt, ENT_QUOTES); ?>" />
                       		</div>
							 <label for="expiry_dt" class="control-label col-sm-2">Expiry Date/Time<span class="text-danger" >*</span></label>
                             <div class="col-sm-3">
							 <input name="expiry_dt" type="text"  class="form-control" id="expiry_dt" required value="<?PHP echo htmlspecialchars($p_expiry_dt, ENT_QUOTES); ?>" />
                                         </div>
                       </div>

					  <div class="form-group ">
				 <label for="is_active" class="control-label col-sm-2">Active </label>
				 <div class="col-sm-3">
				 <label>  <input name="is_active" type="checkbox" value="1" <?PHP echo ($p_is_active==1?'checked':''); ?> /> Active </label>
				 </div>
					  </div>

                   		   <div class="form-group">
                                          <div class="col-sm-offset-2 col-sm-10">
										  <input type="hidden" name="edit_row_id" value="<?PHP echo $edit_row_id ?>" />
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Save">Save</button>
                                              <button class="btn btn-default" type="reset">Reset</button>
                                          </div>
                                      </div>

                                  </form>
                              </div>
                          </div>
                      </section>
					  </div>

										  <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP echo $url.'?page='.($_REQUEST['page'] ?? '').'&search='.urlencode($_REQUEST['search'] ?? '') ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>
                              </div>
							   <?PHP } echo $report ?>
						</div>
                  </section>
                  </div>
                </aside>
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
