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
$edit_row_id='';

/*
 * CIS HRMS - scheduled Staff notifications: list, edit, publish / unpublish, duplicate, soft-delete.
 * Derived status: Draft (status=0) | Scheduled (published, start in the future) |
 * Active (published, start <= now <= end) | Expired (published, end < now), evaluated in Asia/Kolkata.
 * Every write: session CSRF token, prepared statements, audit through insert_log().
 * See hrms_announcement_add.php for creation and announcement_lib.php for the shared rules.
 */

$db = $GLOBALS['__CIS_MYSQLI'];
$report = '';
$now = cis_ann_now();
$edit_override = null; // posted values to redisplay after a failed save

function cis_ann_load($id)
{
    $rows = cis_ann_fetch_all('SELECT * FROM announcement_tb WHERE id=? AND del=1 LIMIT 1', 'i', array((int)$id));
    return count($rows) ? $rows[0] : null;
}

if ($_SERVER['REQUEST_METHOD']=='POST')
{
$is_write = isset($_POST['delete']) || isset($_POST['row_action']) || isset($_POST['action']);
if ($is_write && !cis_ann_csrf_ok())
{
    // Rejected before anything is read or written.
    cis_ann_audit('Update', 'Unsuccessful', 'csrf_rejected');
    $report = cis_ann_alert('err', 'Your session form token is missing or has expired. Nothing was changed - please reload the page and try again.');
}
else if (($_POST['delete'] ?? '') == 'Confirm')
{
    $confirm = (int)($_POST['confirm'] ?? 0);
    $n = $confirm > 0 ? cis_ann_exec('UPDATE announcement_tb SET del=0, updated_dt=?, updated_ip=?, updated_by=? WHERE id=? AND del=1', 'sssi', array($now, (string)$a_user_ip, (string)$a_username, $confirm)) : false;
    if ($n !== false && $n > 0) {
        $report = cis_ann_alert('ok', 'Notification deleted.');
        cis_ann_audit('Delete', 'Successful', 'id:' . $confirm);
    } else {
        $report = cis_ann_alert('err', 'The notification could not be deleted.');
        cis_ann_audit('Delete', 'Unsuccessful', 'id:' . $confirm);
    }
}
else if (preg_match('/^(publish|unpublish|duplicate):(\d+)$/', (string)($_POST['row_action'] ?? ''), $m))
{
    $op = $m[1]; $rid = (int)$m[2];
    $row = cis_ann_load($rid);
    if (!$row) {
        $report = cis_ann_alert('err', 'That notification no longer exists.');
    } else if ($op === 'publish') {
        if ($row['expiry_dt'] < $now) {
            $report = cis_ann_alert('err', 'A notification whose end date/time is already in the past cannot be published. Edit its dates first.');
            cis_ann_audit('Publish', 'Unsuccessful', 'id:' . $rid . ' expired');
        } else {
            $n = cis_ann_exec('UPDATE announcement_tb SET status=1, is_active=1, updated_dt=?, updated_ip=?, updated_by=? WHERE id=? AND del=1', 'sssi', array($now, (string)$a_user_ip, (string)$a_username, $rid));
            $report = ($n !== false) ? cis_ann_alert('ok', 'Notification published.') : cis_ann_alert('err', 'Could not publish the notification.');
            cis_ann_audit('Publish', $n !== false ? 'Successful' : 'Unsuccessful', 'id:' . $rid);
        }
    } else if ($op === 'unpublish') {
        $n = cis_ann_exec('UPDATE announcement_tb SET status=0, is_active=0, updated_dt=?, updated_ip=?, updated_by=? WHERE id=? AND del=1', 'sssi', array($now, (string)$a_user_ip, (string)$a_username, $rid));
        $report = ($n !== false) ? cis_ann_alert('ok', 'Notification unpublished (now a draft).') : cis_ann_alert('err', 'Could not unpublish the notification.');
        cis_ann_audit('Unpublish', $n !== false ? 'Successful' : 'Unsuccessful', 'id:' . $rid);
    } else { // duplicate -> new draft
        $copy_title = mb_substr('Copy of ' . $row['title'], 0, 255);
        $n = cis_ann_exec(
            'INSERT INTO announcement_tb (title, message, attachment_path, attachment_type, attachment_name, target_audience, start_dt, expiry_dt, is_active, status, priority, link_url, link_label, del, created_by, created_dt, created_ip)
             VALUES (?,?,?,?,?,?,?,?,0,0,?,?,?,1,?,?,?)',
            'ssssssssissss' . 's',
            array($copy_title, $row['message'], $row['attachment_path'], $row['attachment_type'], $row['attachment_name'], $row['target_audience'], $row['start_dt'], $row['expiry_dt'], (int)$row['priority'], $row['link_url'], $row['link_label'], (string)$a_username, $now, (string)$a_user_ip)
        );
        $new_id = (int)mysqli_insert_id($db);
        $report = ($n !== false && $n > 0) ? cis_ann_alert('ok', 'Notification duplicated as a new draft (#' . $new_id . ').') : cis_ann_alert('err', 'Could not duplicate the notification.');
        cis_ann_audit('Duplicate', ($n !== false && $n > 0) ? 'Successful' : 'Unsuccessful', 'id:' . $rid . ' new:' . $new_id);
    }
}
else if (($_POST['action'] ?? '') === 'draft' || ($_POST['action'] ?? '') === 'publish')
{
    $edit_row_id = (int)($_POST['edit_row_id'] ?? 0);
    $publish = (($_POST['action'] ?? '') === 'publish');
    $existing = $edit_row_id > 0 ? cis_ann_load($edit_row_id) : null;
    if (!$existing) {
        $edit_row_id = '';
        $report = cis_ann_alert('err', 'That notification no longer exists.');
    } else {
        $allowed_targets = array('staff');
        if (!in_array($existing['target_audience'], $allowed_targets, true)) $allowed_targets[] = $existing['target_audience']; // legacy student/both rows stay editable
        $v = cis_ann_validate_form($_POST, $publish, $now, $allowed_targets);
        $errors = $v['errors'];
        $d = $v['data'];
        $remove_attachment = isset($_POST['remove_attachment']) ? 1 : 0;

        $upload_result = cis_announcement_handle_upload($_FILES['attachment'] ?? null);
        if (!$upload_result['ok']) $errors[] = $upload_result['error'];

        if (count($errors) === 0) {
            if ($upload_result['replaced']) {
                $att = array($upload_result['attachment_path'], $upload_result['attachment_type'], $upload_result['attachment_name']);
            } elseif ($remove_attachment) {
                $att = array(null, null, null);
            } else {
                $att = array($existing['attachment_path'], $existing['attachment_type'], $existing['attachment_name']);
            }
            $status = $publish ? 1 : 0;
            $n = cis_ann_exec(
                'UPDATE announcement_tb SET title=?, message=?, attachment_path=?, attachment_type=?, attachment_name=?, target_audience=?, start_dt=?, expiry_dt=?, is_active=?, status=?, priority=?, link_url=?, link_label=?, updated_dt=?, updated_ip=?, updated_by=? WHERE id=? AND del=1',
                'ssssssssiiisssssi',
                array($d['title'], $d['message'], $att[0], $att[1], $att[2], $d['target'], $d['start'], $d['expiry'], $status, $status, $d['priority'], $d['link_url'], $d['link_label'], $now, (string)$a_user_ip, (string)$a_username, $edit_row_id)
            );
            if ($n !== false) {
                if (($upload_result['replaced'] || $remove_attachment) && $existing['attachment_path']) {
                    cis_announcement_safe_delete_attachment($existing['attachment_path'], $edit_row_id);
                }
                $was = (int)$existing['status'];
                $op = ($publish && !$was) ? 'Publish' : ((!$publish && $was) ? 'Unpublish' : 'Update');
                cis_ann_audit($op, 'Successful', 'id:' . $edit_row_id . ' status:' . ($publish ? 'published' : 'draft'));
                $report = cis_ann_alert('ok', $publish ? 'Notification saved and published.' : 'Draft saved.');
                $edit_row_id = '';
            } else {
                if ($upload_result['replaced'] && $upload_result['attachment_path']) {
                    @unlink(CIS_ANNOUNCEMENT_UPLOAD_DIR . $upload_result['attachment_path']);
                }
                cis_ann_audit('Update', 'Unsuccessful', 'id:' . $edit_row_id);
                $report = cis_ann_alert('err', 'The notification could not be saved. Please try again.');
                $edit_override = $_POST;
            }
        } else {
            if ($upload_result['ok'] && $upload_result['replaced'] && $upload_result['attachment_path']) {
                @unlink(CIS_ANNOUNCEMENT_UPLOAD_DIR . $upload_result['attachment_path']);
            }
            cis_ann_audit('Update', 'Unsuccessful', 'id:' . $edit_row_id . ' validation_failed');
            $report = cis_ann_alert('err', implode(' ', $errors));
            $edit_override = $_POST;
        }
    }
}
else if (isset($_POST['update']) && is_array($_POST['update']) && sizeof($_POST['update'])>0)
{
    // opening the edit form is read-only
    foreach($_POST['update'] as $open_id) { $edit_row_id = (int)$open_id; break; }
    cis_ann_audit('View', 'Successful', 'id:' . $edit_row_id);
}
else
{
    cis_ann_audit('View', 'Successful', '');
}
}
else
{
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
	.ann-actions form{display:inline}
	.ann-filter .form-control{display:inline-block;width:auto;min-width:220px;vertical-align:middle}
	.ann-filter .btn{vertical-align:middle}
	</style>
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
					  {
						$f_status = (string)($_GET['status'] ?? '');
						if (!in_array($f_status, array('draft','scheduled','active','expired'), true)) $f_status = '';
						$f_search = trim((string)($_GET['search'] ?? ''));
						if (mb_strlen($f_search) > 100) $f_search = mb_substr($f_search, 0, 100);
					  ?>
					<form class="form-inline ann-filter" method="get" style="margin-bottom:12px;">
						<input class="form-control" id="search" name="search" type="text" placeholder="Search title / message" autocomplete="off" value="<?PHP echo $h($f_search); ?>" />
						<select class="form-control" name="status" aria-label="Filter by status">
							<option value="">All statuses</option>
							<?PHP foreach (array('draft'=>'Draft','scheduled'=>'Scheduled','active'=>'Active','expired'=>'Expired') as $sk => $sl) { echo '<option value="'.$sk.'"'.($f_status===$sk?' selected':'').'>'.$sl.'</option>'; } ?>
						</select>
						<button class="btn btn-sm btn-info" type="submit" title="Apply filter"><i class="icon-search"></i> Filter</button>
						<a class="btn btn-sm btn-default" href="hrms_announcement_edit.php">Clear</a>
						<a class="btn btn-sm btn-primary pull-right" href="hrms_announcement_add.php"><i class="icon-plus"></i> New notification</a>
					</form>

					<form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
						<?PHP echo cis_ann_csrf_field(); ?>
						<div class="form-group ">
							<div class="col-sm-12">
							<ul class="pagination pagination-sm pull-right">
							<?PHP
							$where = ' WHERE del=1';
							$types = ''; $params = array();
							if ($f_status === 'draft') { $where .= ' AND status=0'; }
							else if ($f_status === 'scheduled') { $where .= ' AND status=1 AND start_dt>?'; $types .= 's'; $params[] = $now; }
							else if ($f_status === 'active') { $where .= ' AND status=1 AND start_dt<=? AND expiry_dt>=?'; $types .= 'ss'; $params[] = $now; $params[] = $now; }
							else if ($f_status === 'expired') { $where .= ' AND status=1 AND expiry_dt<?'; $types .= 's'; $params[] = $now; }
							$news_link_details = '';
							if ($f_search !== '') {
								$like = '%' . addcslashes($f_search, '%_\\') . '%';
								$where .= ' AND (title LIKE ? OR message LIKE ?)'; $types .= 'ss'; $params[] = $like; $params[] = $like;
								$news_link_details .= 'search=' . urlencode($f_search) . '&';
							}
							if ($f_status !== '') { $news_link_details .= 'status=' . urlencode($f_status) . '&'; }
							$cnt = cis_ann_fetch_all('SELECT COUNT(*) AS c FROM announcement_tb' . $where, $types, $params);
							$total_pages = (int)$cnt[0]['c'];
							$limit = 20;
							$start = 0;
							$page = (int)($_REQUEST['page'] ?? 0);
							$pagenation_details = call_pagenation($total_pages,$url,$page,$news_link_details,$limit);
							if($pagenation_details[1])
							$start = (int)$pagenation_details[1];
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
                      <div class="table-responsive">
                      <table class="table table-hover" id="sample_1">
                        <thead>
                          <tr>
                            <th>Title</th>
							 <th>Target</th>
							 <th>Priority</th>
							 <th>Start</th>
							 <th>End</th>
							 <th>Status</th>
							 <th>Created By</th>
                            <th>Actions</th>
                          </tr>
                        </thead>
                        <tbody>
	<?PHP
	$counter=0;
	$list_rows = cis_ann_fetch_all('SELECT * FROM announcement_tb' . $where . ' ORDER BY id DESC LIMIT ' . (int)$start . ',' . (int)$limit, $types, $params);
	$prio_labels = cis_ann_priority_labels();
	$target_labels = cis_ann_target_labels();
	$status_class = array('Draft'=>'label-default','Scheduled'=>'label-info','Active'=>'label-success','Expired'=>'label-warning');
	if(count($list_rows)>0){
	foreach($list_rows as $rows)
   {
        $p_id = (int)$rows['id'];
        $p_status = cis_ann_derived_status($rows, $now);
        $p_prio = $prio_labels[(int)$rows['priority']] ?? 'Normal';
        echo '<tr class="odd gradeX" >
				      <td >'.$h($rows['title']).($rows['attachment_name'] ? ' <i class="icon-paper-clip" title="'.$h($rows['attachment_name']).'"></i>' : '').'</td>
							 <td >'.$h($target_labels[$rows['target_audience']] ?? ucwords($rows['target_audience'])).'</td>
							 <td >'.$h($p_prio).'</td>
							 <td nowrap>'.$h(substr($rows['start_dt'],0,16)).'</td>
							 <td nowrap>'.$h(substr($rows['expiry_dt'],0,16)).'</td>
							 <td ><span class="label '.$status_class[$p_status].'">'.$p_status.'</span></td>
							 <td >'.$h($rows['created_by']).'</td>
							<td nowrap class="ann-actions">
							<button class="btn btn-sm btn-primary" title="Edit" name="update['.$counter.']"  value="'.$p_id.'" ><i class="icon-pencil"></i></button>';
        if ((int)$rows['status'] === 1) {
            echo ' <button class="btn btn-sm btn-default" title="Unpublish" name="row_action" value="unpublish:'.$p_id.'">Unpublish</button>';
        } else {
            echo ' <button class="btn btn-sm btn-success" title="Publish" name="row_action" value="publish:'.$p_id.'">Publish</button>';
        }
        echo ' <button class="btn btn-sm btn-default" title="Duplicate" name="row_action" value="duplicate:'.$p_id.'">Duplicate</button>
							<a class="btn btn-sm btn-danger padding_8" title="Delete" data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$p_id.'\'"><i class="icon-trash " ></i></a>
							</td>
                       </tr>';
					   $counter++;
		}
		}else{
		echo '<tr class="odd gradeX"><td colspan="8">No notifications found</td> </tr>';
		}
		?>
                        </tbody>
                      </table>
                      </div>
					   <div class="col-sm-12">
					   <div  class="text-center">
							<?PHP echo  $pagenation_details[0] ?? '' ?>
                      </div>
					  <small class="text-muted">Times are Asia/Kolkata. Server time now: <?PHP echo $h($now); ?></small>
					  </div>
					  </form>
			      <?PHP
				  }
				  else
				  {
				  if($edit_row_id!='')
				  {
    $row = cis_ann_load($edit_row_id);
    if (!$row) { $row = array('id'=>0,'title'=>'','message'=>'','target_audience'=>'staff','start_dt'=>'','expiry_dt'=>'','status'=>0,'priority'=>0,'link_url'=>'','link_label'=>'','attachment_name'=>null); }
    $src = $edit_override !== null
        ? array('title'=>(string)$edit_override['title'], 'message'=>(string)$edit_override['message'], 'priority'=>(string)($edit_override['priority'] ?? '0'), 'start_dt'=>(string)($edit_override['start_dt'] ?? ''), 'expiry_dt'=>(string)($edit_override['expiry_dt'] ?? ''), 'link_url'=>(string)($edit_override['link_url'] ?? ''), 'link_label'=>(string)($edit_override['link_label'] ?? ''))
        : array('title'=>$row['title'], 'message'=>$row['message'], 'priority'=>(string)(int)$row['priority'], 'start_dt'=>substr($row['start_dt'],0,16), 'expiry_dt'=>substr($row['expiry_dt'],0,16), 'link_url'=>(string)$row['link_url'], 'link_label'=>(string)$row['link_label']);
    $p_attachment_name = $row['attachment_name'];
    $is_published = ((int)$row['status'] === 1);
    $target_labels = cis_ann_target_labels();
				  }
				  ?>

			   <div class="form">
								 <div class="form-group ">
                                    <div class="col-sm-12" style="text-align:right;"><a href="<?PHP echo $h('hrms_announcement_edit.php') ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                              </div>

                  <div class="row">
                  <section class="panel">
                      <div class="panel-body bio-graph-info">
						  <div class="form">
                              <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
                <?PHP echo cis_ann_csrf_field(); ?>

                <div class="form-group ">
		 <label for="title" class="control-label col-sm-2">Title  <span class="text-danger">*</span></label>
		 <div class="col-sm-5"> <input name="title" id="title" type="text" class="form-control" maxlength="255" required value="<?PHP echo $h($src['title']) ?>" />
		 </div>
                </div>

                <div class="form-group ">
                <label for="message" class="control-label col-sm-2">Message <span class="text-danger">*</span></label>
                <div class="col-sm-7"><textarea name="message" id="message" class="form-control" rows="5" maxlength="5000" required><?PHP echo $h($src['message']) ?></textarea>
                <small class="ann-count">Plain text only (HTML is not rendered). <span id="msg_count">0</span>/5000</small>
                </div>
                </div>

                <div class="form-group ">
                <label class="control-label col-sm-2">Current Attachment</label>
                <div class="col-sm-5"><?PHP echo $p_attachment_name ? $h($p_attachment_name) : '<em>None</em>'; ?>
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
				 <label for="priority" class="control-label col-sm-2">Priority</label>
				 <div class="col-sm-3">
				 <select name="priority" id="priority" class="form-control">
				 <?PHP foreach (cis_ann_priority_labels() as $pv => $pl) { echo '<option value="'.$pv.'"'.((string)$pv === (string)$src['priority'] ? ' selected' : '').'>'.$h($pl).'</option>'; } ?>
				 </select>
				 <small class="text-muted">Urgent notices also open as a pop-up on the Staff Dashboard.</small>
				 </div>
				 <label for="target_audience" class="control-label col-sm-2">Target</label>
				 <div class="col-sm-3">
				 <select name="target_audience" id="target_audience" class="form-control">
				 <option value="<?PHP echo $h($row['target_audience']); ?>" selected><?PHP echo $h($target_labels[$row['target_audience']] ?? $row['target_audience']); ?></option>
				 <?PHP if ($row['target_audience'] !== 'staff') { echo '<option value="staff">All Staff</option>'; } ?>
				 </select>
				 </div>
				</div>

                 <div class="form-group ">
		<label for="start_dt" class="control-label col-sm-2">Start Date/Time <span class="text-danger" >*</span></label>
		<div class="col-sm-3">
		 <input name="start_dt" type="text"  class="form-control" id="start_dt" required autocomplete="off" value="<?PHP echo $h($src['start_dt']); ?>" />
		</div>
						 <label for="expiry_dt" class="control-label col-sm-2">End Date/Time<span class="text-danger" >*</span></label>
                         <div class="col-sm-3">
						 <input name="expiry_dt" type="text"  class="form-control" id="expiry_dt" required autocomplete="off" value="<?PHP echo $h($src['expiry_dt']); ?>" />
                                     </div>
                   </div>
                 <div class="form-group ">
                   <div class="col-sm-offset-2 col-sm-8"><small class="text-muted"><strong>Times are Asia/Kolkata.</strong> A date without a time starts at 00:00 and ends at 23:59:59. An end date/time is required.</small></div>
                 </div>

                 <div class="form-group ">
		<label for="link_label" class="control-label col-sm-2">Link Label</label>
		<div class="col-sm-3">
		 <input name="link_label" id="link_label" type="text" class="form-control" maxlength="60" value="<?PHP echo $h($src['link_label']); ?>" />
		</div>
						 <label for="link_url" class="control-label col-sm-2">Link URL</label>
                         <div class="col-sm-3">
						 <input name="link_url" id="link_url" type="text" class="form-control" maxlength="500" placeholder="https://... or circular.php" value="<?PHP echo $h($src['link_url']); ?>" />
                         </div>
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

		   <div class="form-group">
                                      <div class="col-sm-offset-2 col-sm-10">
									  <input type="hidden" name="edit_row_id" value="<?PHP echo (int)$edit_row_id ?>" />
                                          <?PHP if ($is_published) { ?>
                                          <button class="btn btn-danger" name="action" type="submit" value="publish">Save Changes (stays published)</button>
                                          <button class="btn btn-default" name="action" type="submit" value="draft">Save as Draft (unpublish)</button>
                                          <?PHP } else { ?>
                                          <button class="btn btn-default" name="action" type="submit" value="draft">Save Draft</button>
                                          <button class="btn btn-danger" name="action" type="submit" value="publish">Publish</button>
                                          <?PHP } ?>
                                      </div>
                                  </div>

                              </form>
                          </div>
                      </div>
                  </section>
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
<span id="update_script">  </span>

 <?PHP echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker'].$basic_js_details_array['text_editor'];?>
<script>
$(document).ready(function() {
  if ($.fn.datetimepicker) {
    $('#start_dt').datetimepicker({format: 'Y-m-d H:i'});
    $('#expiry_dt').datetimepicker({format: 'Y-m-d H:i'});
  }
  if (!document.getElementById('ann_preview')) { return; }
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
  setInterval(refresh, 1000);
  refresh();
});
</script>
  </body>
</html>
