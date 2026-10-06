<?PHP
session_start();
if(!$_SESSION['empusername_login']){ header('location:logout'); exit; }
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

function notificationPageCanAccess(){
    $db=$GLOBALS['__CIS_MYSQLI'];
    $member=mysqli_real_escape_string($db,$_SESSION['empusername_login']);
    $user=mysqli_fetch_assoc(mysqli_query($db,"SELECT id FROM web_account_setup WHERE del=1 AND member_id='$member' LIMIT 1"));
    if(!$user || !$user['id']) return false;

    /* Preferred: permission for this new page. */
    $menu=mysqli_fetch_assoc(mysqli_query($db,
      "SELECT id FROM basic_admin_menu_tb WHERE del=1 AND menu_enable=1
       AND sub_menu_link='staff_attendance_notification.php' LIMIT 1"));
    if($menu && $menu['id']){
        $auth=mysqli_fetch_assoc(mysqli_query($db,
          "SELECT authentication FROM authentication_tb WHERE del=1
           AND user_id='".(int)$user['id']."' AND menu_id='".(int)$menu['id']."' LIMIT 1"));
        return (!$auth || (int)$auth['authentication']===1);
    }

    /* Until the new menu is added, use the existing Staff Attendance permission. */
    $menu=mysqli_fetch_assoc(mysqli_query($db,
      "SELECT id FROM basic_admin_menu_tb WHERE del=1 AND menu_enable=1
       AND (sub_menu_link='staff_daily_attendance.php'
            OR sub_menu_link LIKE '%staff_daily_attendance%') LIMIT 1"));
    if(!$menu || !$menu['id']) return true;
    $auth=mysqli_fetch_assoc(mysqli_query($db,
      "SELECT authentication FROM authentication_tb WHERE del=1
       AND user_id='".(int)$user['id']."' AND menu_id='".(int)$menu['id']."' LIMIT 1"));
    return (!$auth || (int)$auth['authentication']===1);
}
if(!notificationPageCanAccess()){ http_response_code(403); die('Access denied.'); }

if($_SERVER['REQUEST_METHOD']=='POST'){
    $current_date_ref=$_POST['current_date'] ?? date('d-m-Y');
    $att_type_ref=$_POST['att_type'] ?? 'Teaching';
}else{
    $current_date_ref=date('d-m-Y');
    $att_type_ref='Teaching';
}

if(!$current_date_ref) $current_date_ref=date('d-m-Y');
if(!$att_type_ref) $att_type_ref='Teaching';

function staffAuthentication($opt=''){
    $a_username=$_SESSION['empusername_login'];
    $db=$GLOBALS['__CIS_MYSQLI'];
    $a_username=mysqli_real_escape_string($db,$a_username);
    $sql_desig=mysqli_fetch_array(mysqli_query($db,
      'SELECT A.dept_staff FROM dept_authentication AS A
       INNER JOIN web_account_setup AS B ON A.user_id=B.id
       WHERE A.del=1 AND B.del=1 AND B.member_id="'.$a_username.'"'));
    $sql_staff_list=explode(',',$sql_desig[0]);
    $staff_id_search_str='';
    foreach($sql_staff_list as $a_sid){
        $a_sid=trim($a_sid);
        if($a_sid) $staff_id_search_str.=' '.$opt.'id="'.mysqli_real_escape_string($db,$a_sid).'" OR';
    }
    if($staff_id_search_str) $staff_id_search_str=' AND ('.substr($staff_id_search_str,0,-2).') ';
    return $staff_id_search_str;
}

$db=$GLOBALS['__CIS_MYSQLI'];
$report='';

/* Save Manual/Automatic enable settings. */
if($_SERVER['REQUEST_METHOD']=='POST' && ($_POST['Submit']??'')==='Save Notification Settings'){
    $manual=$_POST['notif_manual'] ?? array();
    $automatic=$_POST['notif_auto'] ?? array();
    $dt=mysqli_real_escape_string($db,$a_user_dt);
    $by=mysqli_real_escape_string($db,$a_username);

    mysqli_query($db,"UPDATE staff_attendance_notification_tb SET manual_enabled=0, automatic_enabled=0,
      updated_dt='$dt', updated_by='$by' WHERE del=1");

    $all_ids=array_unique(array_merge(array_keys($manual),array_keys($automatic)));
    foreach($all_ids as $staff_pk){
        $staff_pk=(int)$staff_pk; if(!$staff_pk) continue;
        $m=isset($manual[$staff_pk])?1:0;
        $a=isset($automatic[$staff_pk])?1:0;
        mysqli_query($db,"INSERT INTO staff_attendance_notification_tb
          (staff_pk,manual_enabled,automatic_enabled,created_dt,created_by,updated_dt,updated_by,del)
          VALUES('$staff_pk','$m','$a','$dt','$by','$dt','$by',1)
          ON DUPLICATE KEY UPDATE manual_enabled=VALUES(manual_enabled),
          automatic_enabled=VALUES(automatic_enabled),updated_dt=VALUES(updated_dt),
          updated_by=VALUES(updated_by),del=1");
    }
    $report='<div class="alert alert-success"><strong>Saved.</strong> Notification trigger settings updated.</div>';
}

/* For manual sending, selected checkboxes are posted to notification_cron.php. */
$showRows=false;
if($_SERVER['REQUEST_METHOD']=='POST' && (($_POST['Submit']??'')==='Go' || ($_POST['Submit']??'')==='Save Notification Settings'))
    $showRows=true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<?PHP echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>
<link href='css/salary.css?v=2' rel='stylesheet' type='text/css' />
<style>
.notification-table th,.notification-table td{vertical-align:middle!important;}
.notification-table input[type=checkbox]{width:18px;height:18px;}
.notification-note{margin-top:10px;padding:10px;background:#f7f7f7;border:1px solid #ddd;}
</style>
</head>
<body>
<section id="container">
<?PHP require('header.php'); ?>
<?PHP require('sidebar.php'); ?>
<section id="main-content"><section class="wrapper">
<?PHP echo $breadcrumb_details; ?>
<div class="row">
<?PHP
if($bs_sidebar_details!='') echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
else echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
?>
<div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>
<form class="form-horizontal tasi-form" method="post" id="notificationForm">
<section class="panel">
<div class="panel-body">
<h4 style="margin-top:0;"><strong>Staff Attendance Mail Notification</strong></h4>
<div class="form-group">
<label class="control-label col-sm-2">Date</label>
<div class="col-sm-2"><input name="current_date" type="text" class="form-control calendar" id="current_date" value="<?PHP echo htmlspecialchars($current_date_ref,ENT_QUOTES); ?>"></div>
<div class="col-sm-4">
<?PHP
$c1=$c2=$c3='';
$ref_search_str='';
if($att_type_ref==='All'){$c3='checked';$ref_search_str='AND (sub_category="Teaching" OR sub_category="Non Teaching")';}
elseif($att_type_ref==='NON Teaching'){$c2='checked';$ref_search_str='AND (sub_category="Non Teaching" OR category="Administration")';}
else{$c1='checked';$ref_search_str='AND sub_category="Teaching" AND category_name!="Administration"';}
?>
<label><input name="att_type" type="radio" value="Teaching" <?PHP echo $c1; ?>> Teaching</label>
&nbsp;&nbsp;<label><input name="att_type" type="radio" value="NON Teaching" <?PHP echo $c2; ?>> Non Teaching</label>
&nbsp;&nbsp;<label><input name="att_type" type="radio" value="All" <?PHP echo $c3; ?>> All</label>
</div>
<div class="col-sm-2"><button type="submit" name="Submit" value="Go" class="btn btn-danger">Go</button></div>
</div>

<?PHP if($showRows){
$cdate=date('Y-m-d',strtotime($current_date_ref));
$department_array=array(); $designation_array=array();
$r=mysqli_query($db,'SELECT * FROM staff_dept_master WHERE del=1 ORDER BY d_order ASC');
while($x=mysqli_fetch_assoc($r)) $department_array[$x['id']]=stripslashes($x['name']);
$r=mysqli_query($db,'SELECT * FROM staff_desg_master WHERE del=1 ORDER BY d_order ASC');
while($x=mysqli_fetch_assoc($r)) $designation_array[$x['id']]=stripslashes($x['name']);

include_once('staff_attendance.php');
$cat_str='';
$sql_c_academic='SELECT * FROM edu_setup_tb WHERE category="Category" AND del!=0 '.$ref_search_str.' ORDER BY category_order ASC';
$r=mysqli_query($db,$sql_c_academic);
while($x=mysqli_fetch_assoc($r)) $cat_str.=' A.job_category="'.(int)$x['id'].'" OR';
if($cat_str) $cat_str=' AND ('.substr($cat_str,0,-2).')';

$staff_order=getstaffOrder();
$staff_order_str=$staff_order ? ' ORDER BY FIELD(A.id, '.$staff_order.')' : ' ORDER BY A.staff_id ASC';
$staff_authentication_str=staffAuthentication('A.');

$sql_staff="SELECT A.id,A.staff_id,A.att_category,A.staff_title,A.staff_name,A.staff_initial,A.job_category,A.email_id,
                    D.department,D.designation
             FROM staff_profile_tb A
             INNER JOIN edu_setup_tb B ON A.job_category=B.id
             LEFT JOIN staff_designation_tb D ON D.id=(SELECT DD.id FROM staff_designation_tb DD
                 WHERE DD.del=1 AND DD.staff_id=A.id AND DD.is_academic=1 ORDER BY DD.id DESC LIMIT 1)
             WHERE A.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cdate')
             $cat_str AND B.category='Category' AND A.job_category!='271'
             $staff_authentication_str $staff_order_str";
$res=mysqli_query($db,$sql_staff);
?>
<div class="table-responsive">
<table class="table table-bordered table-striped notification-table" style="min-width:1050px;">
<thead>
<tr bgcolor="#CCCCCC">
<th>S.No.</th><th>S.ID</th><th>Staff Name</th><th>Designation</th><th>IN</th><th>OUT</th>
<th>Mail ID</th><th class="text-center">Manual Mail Trigger</th><th class="text-center">Auto Mail Trigger</th>
</tr>
</thead><tbody>
<?PHP
$counter=0;
while($row=mysqli_fetch_assoc($res)){
    $st_id=(int)$row['id'];
    $staff_id=$row['staff_id'];
    $name=trim(($row['staff_title']?stripslashes($row['staff_title']).'. ':'').stripslashes($row['staff_name']).' '.stripslashes($row['staff_initial']));
    $designation=$designation_array[$row['designation']] ?? $row['designation'];
    $att=getAttendance($st_id,$staff_id,$cdate,getLPTime($row['att_category']),'actual');
    $in=trim((string)($att['mt']??''));
    $out=trim((string)($att['et']??''));
    $setting=mysqli_fetch_assoc(mysqli_query($db,"SELECT manual_enabled,automatic_enabled FROM staff_attendance_notification_tb WHERE del=1 AND staff_pk='$st_id' LIMIT 1"));
    $manual=(int)($setting['manual_enabled']??0);
    $auto=(int)($setting['automatic_enabled']??0);
    echo '<tr>';
    echo '<td>'.(++$counter).'</td>';
    echo '<td>'.htmlspecialchars($staff_id,ENT_QUOTES).'</td>';
    echo '<td>'.htmlspecialchars($name,ENT_QUOTES).'</td>';
    echo '<td>'.htmlspecialchars($designation,ENT_QUOTES).'</td>';
    echo '<td>'.htmlspecialchars($in?:'-',ENT_QUOTES).'</td>';
    echo '<td>'.htmlspecialchars($out?:'-',ENT_QUOTES).'</td>';
    echo '<td>'.htmlspecialchars($row['email_id']??'',ENT_QUOTES).'</td>';
    echo '<td class="text-center"><input type="checkbox" name="notif_manual['.$st_id.']" value="1" '.($manual?'checked':'').'></td>';
    echo '<td class="text-center"><input type="checkbox" name="notif_auto['.$st_id.']" value="1" '.($auto?'checked':'').'></td>';
    echo '</tr>';
}
if($counter===0) echo '<tr><td colspan="9" class="text-center">No staff found for the selected filter.</td></tr>';
?>
</tbody></table></div>
<div class="notification-note">
<strong>Trigger behaviour:</strong><br>
1. <strong>IN received:</strong> automatic mail is sent immediately on the next cron run.<br>
2. <strong>OUT received:</strong> automatic mail is sent independently; it does <strong>not</strong> wait for IN.<br>
3. If IN is received first and OUT is received later, <strong>two separate mails</strong> can be sent.<br>
4. Manual Mail Trigger sends the selected staff notification when the manual button is pressed.<br>
5. Run <strong>notification_cron.php every 1 minute</strong> for near-instant automatic notification.
</div>
<div style="margin-top:10px;">
<button type="submit" name="Submit" value="Save Notification Settings" class="btn btn-success">Save Trigger Settings</button>
<button type="submit" name="Submit" value="Manual Notification" formaction="notification_cron.php" formmethod="post" class="btn btn-primary">Send Manual Mail for Selected Staff</button>
</div>
<?PHP } ?>
</div></section>
</form>
</aside></div></section></section>
<span id="update_script"></span>
<?PHP echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker']; ?>
<script>
$(function () {
    $('#current_date').datepicker({ format: "dd-mm-yyyy", weekStart: 1, autoclose: 1, todayHighlight: 0, startView: 0, endDate: "<?PHP echo date('d-m-Y'); ?>" });
});
</script>
</body></html>
