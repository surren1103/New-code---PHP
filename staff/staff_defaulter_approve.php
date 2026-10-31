<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_staff_page_gate(basename(__FILE__)); // deny before any POST/write below runs
$view_rid_ref='';
if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
  // Leave & Permission Lock: the stored request's own dates decide; nothing below runs when its payroll period is locked (or the lock cannot be verified)
  if($_POST['update']=='Confirm')
  {
       require_once(dirname(__FILE__) . '/../leave_lock_lib.php');
       $plock=cis_plock_request($GLOBALS["__CIS_MYSQLI"],'defaulter',$_POST['rid'],0,true);   // ANY status save (approve, reject, back to pending / un-approve): a closed payroll period (Payroll Close) refuses it too
       if(!$plock['ok'])
       {
            $report=cis_plock_alert($plock['message'],$plock['code']);
            cis_plock_log_blocked('approve/reject post-leave request '.(int)$_POST['rid'],$plock);
            $_POST['update']='';
       }
  }
  // OFF / approval input checks: refuse (nothing written) with the exact reason instead of the generic "Wrong!"
  if($_POST['update']=='Confirm')
  {
       require_once(dirname(__FILE__) . '/../leave_off_lib.php');
       $off_err=cis_off_approval_precheck('defaulter',$_POST);
       if($off_err!=='')
       {
            $report=cis_off_alert($off_err,true);
            $_POST['update']='';
       }
  }
  if($_POST['update']=='Confirm')
  {
  $att_status=$_POST['att_status'];
  $l_comments=$_POST['l_comments'];
  $rid=$_POST['rid'];
  $ref_id=$_POST['ref_id'];
  $view_rid_ref=$rid;
  $att_status=addslashes($att_status);
  $l_comments=addslashes($l_comments);
  $rid=addslashes($rid);
  $inital_status='NONE';
  if($rid && is_numeric($rid)){
  $sql_istatus=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  status FROM att_defaulter where id='$rid'"));
  $inital_status=$sql_istatus[0];

  $sql_query='UPDATE att_defaulter  SET
    comments= "'.$l_comments.'",
  	status= "'.$att_status.'",
  	updated_dt= "'.$a_user_dt.'",
  	updated_ip= "'.$a_user_ip.'",
  	updated_by= "'.$a_username.'"
  	where id = "'.$rid.'"';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  if($result)
  {

  $sql_query='UPDATE att_defaulter_more  SET
  status= "'.$att_status.'",
  updated_dt= "'.$a_user_dt.'",
  updated_ip= "'.$a_user_ip.'",
  updated_by= "'.$a_username.'"
  where request_id = "'.$rid.'"';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
for($i=0;$i<sizeof($ref_id);$i++)
{
  $att_m_temp='att_m_'.$i;
  $att_e_temp='att_e_'.$i;
  $att_m=$_POST[$att_m_temp];
  $att_e=$_POST[$att_e_temp];
  $frid=$ref_id[$i];

  $a_od=0;
  $a_cl=0;
  $a_el=0;
  $a_lop=0;
  $a_off=0;
  $a_hol=0;
  $att_m_s=strtolower($att_m);
  $att_e_s=strtolower($att_e);
  if($att_m_s=='lop')$a_lop+=0.5;
  else if($att_m_s=='cl')$a_cl+=0.5;
  else if($att_m_s=='el')$a_el+=0.5;
  else if($att_m_s=='od')$a_od+=0.5;
  else if($att_m_s=='off')$a_off+=0.5;
  else if($att_m_s=='h')$a_hol+=0.5;

  if($att_e_s=='lop')$a_lop+=0.5;
  else if($att_e_s=='cl')$a_cl+=0.5;
  else if($att_e_s=='el')$a_el+=0.5;
  else if($att_e_s=='od')$a_od+=0.5;
  else if($att_e_s=='off')$a_off+=0.5;
  else if($att_e_s=='h')$a_hol+=0.5;


  if($frid && is_numeric($frid)){
  $sql_query='UPDATE att_defaulter_more  SET
    m_att= "'.$att_m.'",
  	e_att= "'.$att_e.'",
    cl_days= "'.$a_cl.'",
    el_days= "'.$a_el.'",
    od_days= "'.$a_od.'",
    lop_days= "'.$a_lop.'",
    off_days= "'.$a_off.'",
    h_days= "'.$a_hol.'",
  	updated_dt= "'.$a_user_dt.'",
  	updated_ip= "'.$a_user_ip.'",
  	updated_by= "'.$a_username.'"
  	where id = "'.$frid.'" AND request_id = "'.$rid.'"';   // only a day row of THIS request (the one whose dates the lock / closed-period check read)
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
}

//////////////////////Task Manage/////////////
$auto_tid=$_POST['auto_tid'];
$auto_tallocate=$_POST['auto_tallocate'];

//for($t=0;$t<sizeof($auto_tid);$t++)
for($t=0;$t<sizeof((array)$auto_tid);$t++)
{
     $fall_to=addslashes($auto_tallocate[$t]);
     $fall_id=addslashes($auto_tid[$t]);
     if($fall_id)
     {
          $sql_query='UPDATE att_leave_task  SET
          allocated_to= "'.$fall_to.'",
          updated_dt= "'.$a_user_dt.'",
          updated_ip= "'.$a_user_ip.'",
          updated_by= "'.$a_username.'"
          where req_id = "'.$rid.'" AND id="'.$fall_id.'"';
          $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
     }
}




$stid=$_POST['stid'];
$atype=$_POST['atype'];
$admin_tfrom=$_POST['admin_tfrom'];
$admin_ftime=$_POST['admin_ftime'];
$admin_ttime=$_POST['admin_ttime'];
$admin_tcomments=$_POST['admin_tcomments'];
$admin_tallocate=$_POST['admin_tallocate'];
$admin_tid=$_POST['admin_tid'];
$atype=addslashes($atype);
$stid=addslashes($stid);
if($atype)
{
$sql_query='UPDATE att_leave_task  SET
del= "0",
updated_dt= "'.$a_user_dt.'",
updated_ip= "'.$a_user_ip.'",
updated_by= "'.$a_username.'"
where req_id = "'.$rid.'" AND req_type="'.$atype.'" AND del="1" AND from_admin="1"';
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);

for($t=0;$t<sizeof($admin_tfrom);$t++)
{
 $f_adm_fdate=$admin_tfrom[$t];
 $f_adm_ftime=addslashes($admin_ftime[$t]);
 $f_adm_ttime=addslashes($admin_ttime[$t]);
 $f_adm_comments=addslashes($admin_tcomments[$t]);
 $f_adm_allc=addslashes($admin_tallocate[$t]);
 $f_adm_aid=addslashes($admin_tid[$t]);
 if($f_adm_fdate)$f_adm_fdate=date('Y-m-d',strtotime($f_adm_fdate));
 if($f_adm_aid)
 {
      $sql_query='UPDATE att_leave_task  SET
     req_date= "'.$f_adm_fdate.'",
     from_time= "'.$f_adm_ftime.'",
     to_time= "'.$f_adm_ttime.'",
     allocated_to= "'.$f_adm_allc.'",
     comments= "'.$f_adm_comments.'",
     from_admin="1",
     del= "1",
     updated_dt= "'.$a_user_dt.'",
     updated_ip= "'.$a_user_ip.'",
     updated_by= "'.$a_username.'"
     where req_id = "'.$rid.'" AND id="'.$f_adm_aid.'" ';
     $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
 }
 else if($f_adm_allc || $f_adm_comments){
     $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO att_leave_task( req_type, req_id, req_date, staff_id, from_time, to_time, allocated_to, comments, from_admin, created_dt, created_ip, created_by) VALUES ('$atype', '$rid', '$f_adm_fdate', '$stid',  '$f_adm_ftime', '$f_adm_ttime',  '$f_adm_allc', '$f_adm_comments', '1',   '$a_user_dt', '$a_user_ip', '$a_username')");
 }
}
}


if($att_status>0)
{
    $leave_type_array=array('a'=>'Absent', 'la' => 'Late', 'pe' => 'Permission', 'p' => 'Present');
    $status_flag=array('id' => 'DR', 1 => 'Approved', 2 => 'Rejected');
    $sms_title_allow=array(1 => 'Staff Defaulter - Approve', 2 => 'Staff Defaulter - Reject');
    $sql_request=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.request_id, A.staff_id, A.status, B.staff_id, B.staff_name, B.staff_initial, B.staff_title, B.mobile_1, A.id, A.leave_type, A.leave_stype FROM att_defaulter AS A INNER JOIN staff_profile_tb AS B ON A.staff_id=B.id where A.del=1 AND B.del=1 AND A.id='$rid'"));
    $sms_reqid=$sql_request[0];
    $sms_sid=$sql_request[1];
    $sms_status=$sql_request[2];
    $sms_allow=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM sms_config_tb WHERE del=1 AND c_status=1 AND c_title="'.$sms_title_allow[$sms_status].'"'))+0;
    if($inital_status!=$sms_status && $sms_status>0 && $sms_allow>0)
    {
         $sms_staff_id=$sql_request[3];
         $sms_staff_name=$sql_request[4];
         $sms_staff_initial=$sql_request[5];
         $sms_staff_title=$sql_request[6];
         $sms_mobile_no=$sql_request[7];
         $sms_req_id=$sql_request[8];
         $sms_leave_type=$sql_request[9];
         $sms_leave_stype_tmp=$sql_request[10];
        //  include_once('sms_sender.php');
        include_once('../whatsapp_api.php');
         $sms_mobile_no=str_replace(' ','',$sms_mobile_no);
         if($sms_mobile_no)
         {
             $sms_leave_type=strtolower($leave_type_array[$sms_leave_type]);
             $sms_leave_stype=explode(':',$sms_leave_stype_tmp);
             $sms_leave_stype[0]=trim(strtolower($sms_leave_stype[0]));
             if($sms_leave_stype[0]=='od')
             $sms_leave_type="OD";
             else if($sms_leave_stype[0]=='off')
             $sms_leave_type="OFF";


             $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM att_defaulter_more WHERE del=1 AND request_id='$sms_req_id' ORDER BY req_date ASC");
             $leave_info_string='';
             while(($row_leave=mysqli_fetch_array($sql_leave))!=false)
             {
               $req_date=$row_leave['req_date'];
               $r_session=$row_leave['r_session'];
               $r_m_att=$row_leave['m_att'];
               $r_e_att=$row_leave['e_att'];
               $r_a_info=$row_leave['a_info'];
               $ref_id=$row_leave['id'];

               if($leave_type_array[$r_m_att])
               $r_m_att=$leave_type_array[$r_m_att];
               if($leave_type_array[$r_e_att])
               $r_e_att=$leave_type_array[$r_e_att];

               $leave_date_tmp1=($r_m_att).(($r_m_att!=$r_e_att && ($r_e_att))? (($r_m_att)?" & ":"").($r_e_att):"");


               $leave_info_string.=date('d M',strtotime($req_date)).(strtolower($r_session)!='fullday'?' ('.ucwords(substr($r_session,0,1)).')':'')." - ".$leave_date_tmp1.", ";

             }
             if($leave_info_string)
             $leave_info_string=' : '.substr($leave_info_string,0,-2);


             //$sms_message="Dear Staff, Your ".$sms_leave_type." defaulter request (".$status_flag['id'].$sms_reqid.") was ".$status_flag[$sms_status].$leave_info_string." -Principal";
             //sendSMS($sms_mobile_no,$sms_message,'');
             $template_id='leave001';
              $sms_message=array($sms_leave_type,$status_flag['id'].$sms_reqid, $status_flag[$sms_status].$leave_info_string);
               $obj->sendWhatsappFile($sms_mobile_no,$sms_message,$template_id,'');
             $sql="INSERT INTO sms_message_tb (register_no, mobile_no, message_type, sample_message, created_dt,created_ip, created_by) VALUES ('$sms_staff_id', '$sms_mobile_no', 'Defaulter', '$sms_message', '$a_user_dt', '$a_user_ip', '$a_username')";
             $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
         }
    }
}

  $report='<div class="alert alert-success alert-dismissible fade show" role="alert"><i class="uil uil-user-check  me-2"></i><strong>Success!</strong> Your details are updated... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref, 'Update', 'Successful', $rid.' - '.$att_status, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
  insert_log($log_object);
  }
  else
  {
  $report='<div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="uil uil-exclamation-octagon me-2"></i><strong>Not saved.</strong> The request could not be updated and nothing was changed. Please reload the page and try again. <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Update', 'Unsuccessful', $rid.' - '.$att_status, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
  insert_log($log_object);
  }

  }
  }

}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

function staffAuthentication($opt='')
{
 
  $a_username=$_SESSION['stclgusername_login'];
  $sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.dept_id FROM  dept_auth AS A INNER JOIN staff_profile_tb AS B ON A.dept_hod=B.id WHERE A.del=1 AND B.del=1 AND B.staff_id="'.$a_username.'" '));
  $sql_staff_list=explode(',', $sql_desig[0]);
  $staff_id_search_str='';
  foreach($sql_staff_list as $a_sid)
  {
    $a_sid=trim($a_sid);
    if($a_sid){
      $staff_id_search_str.=' '.$opt.'department="'.$a_sid.'" OR';
    }
  }
  if($staff_id_search_str)
    $staff_id_search_str=' AND ('.substr($staff_id_search_str,0,-2).') ';
  return $staff_id_search_str;
}
function deptstaffAuthentication($opt='')
{
 
  $a_username=$_SESSION['stclgusername_login'];
  $sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.dept_id FROM  dept_auth AS A INNER JOIN staff_profile_tb AS B ON A.dept_hod=B.id WHERE A.del=1 AND B.del=1  AND B.staff_id="'.$a_username.'"  '));
  $sql_staff_list=explode(',', $sql_desig[0]);
  $staff_id_search_str='';
  foreach($sql_staff_list as $a_sid)
  {
    $a_sid=trim($a_sid);
    if($a_sid){
      $staff_id_search_str.=' '.$opt.'department="'.$a_sid.'" OR';
    }
  }
  if($staff_id_search_str)
    $staff_id_search_str=' AND ('.substr($staff_id_search_str,0,-2).') ';
  return $staff_id_search_str;
}


function getAllocatedperiod( $a_id, $leave_type, $staff_list_array, $staff_list_str, $except_date_from )
{
     $final_table_details='<table class="table table-bordered" id="ex_myTaskTable">
     <tr bgcolor="#F4F4F4">
     <td width="15%" height="30"><strong>Date</strong></td>
     <td width="10%"><strong>F.Time</strong></td>
     <td width="10%"><strong>T.Time</strong></td>
     <td width="30%"><strong>Description</strong></td>
     <td width="25%"><strong>Allocated To</strong></td>
     <td width="10%"></td>
     </tr>
     ';

     $sql_task=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  att_leave_task WHERE del=1 AND req_type="'.$leave_type.'" AND req_id="'.$a_id.'" ORDER BY from_admin ASC, req_date ASC, id ASC');
     $row_count= mysqli_num_rows($sql_task);
     $ref_str=array();
     if($row_count>0)
     {
     while(($row_task=mysqli_fetch_array($sql_task))!=false)
     {
          $req_date=$row_task['req_date'];
          $class_name=$row_task['class_name'];
          $current_year=$row_task['current_year'];
          $subject_id=$row_task['subject_id'];
          $period=$row_task['period'];
          $from_time=$row_task['from_time'];
          $to_time=$row_task['to_time'];
          $allocated_to=$row_task['allocated_to'];
          $comments=$row_task['comments'];
          $from_admin=$row_task['from_admin'];
          $rid=$row_task['id'];
          $comments=stripslashes($comments);
          $allocated_to_str='';
          if($allocated_to)
          {
               foreach($staff_list_array as $stfid => $stfname)
               {
                    if($stfid==$allocated_to)
                    $allocated_to_str.='<option value="'.$stfid.'" selected>'.$stfname.'</option>';
                    else
                    $allocated_to_str.='<option value="'.$stfid.'">'.$stfname.'</option>';
               }
          }
          else
          $allocated_to_str=$staff_list_str;

          if($from_admin==0)
          {
          if($ref_str['subject'][$subject_id]=='' && $subject_id)
          {
           $sql_subject=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT subject_name FROM basic_subject_tt_tb WHERE del=1 AND subject_id='$subject_id' ORDER BY id DESC"));
           $ref_str['subject'][$subject_id]=$sql_subject[0];
          }
          $subject_name=$ref_str['subject'][$subject_id];
          if($ref_str['course'][$class_name]=='' && $class_name)
          {
           $sql_course=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT course_name, degree_short_name, department_short_name FROM  basic_setup_course_tb WHERE del=1 AND id='$class_name' "));

           $ref_str['course'][$class_name]['cname']=$sql_course[0];
           $dept_name=trim($sql_course[2]);
           $ref_str['course'][$class_name]['dname']=$sql_course[1].($dept_name?' - '.$dept_name:'');
          }
          $course_name=$ref_str['course'][$class_name]['cname'];
          $degree_name=convertNYear($current_year, $course_name).' '.$ref_str['course'][$class_name]['dname'];



          $final_table_details.='
          <tr>
          <td height="30">'.date('d-m-Y',strtotime($req_date)).'</td>
          <td>'.substr($from_time,0,-3).'</td>
          <td>'.substr($to_time,0,-3).'</td>
          <td>'.$subject_name.'<br><small>'.$degree_name.'</small></td>
          <td><input type="hidden" name="auto_tid[]" value="'.$rid.'" />
          <select name="auto_tallocate[]" class="form-select" ><option value="">--Select--</option>'.$allocated_to_str.'</select></td>
          <td></td>
          </tr>
          ';
          }
          else {

               if($req_date && $req_date!='0000-00-00')
               $req_date=date('d-m-Y',strtotime($req_date));
               else
               $req_date='';


               $final_table_details.='
               <tr id="del_row_'.$rid.'">
               <td  height="30">
               <input name="admin_tfrom[]" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy"  value="'.$req_date.'" /></td>
               <td><input name="admin_ftime[]" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM"  value="'.substr($from_time,0,-3).'" /></td>
               <td><input name="admin_ttime[]" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM"  value="'.substr($to_time,0,-3).'" /></td>
               <td><textarea name="admin_tcomments[]"  class="form-control" >'.$comments.'</textarea></td>
               <td><input type="hidden" name="admin_tid[]" value="'.$rid.'" />
               <select name="admin_tallocate[]" class="form-select" ><option value="">--Select--</option>'.$allocated_to_str.'</select></td>
               <td><a class="btn btn-sm btn-danger padding_8" title="Trash"  data-bs-toggle="modal"   onClick="deleteRow(\'del_row_'.$rid.'\')"><i class="icon-trash " ></i></a></td>
               </tr>
               ';
          }

     }
     }
     else {
          $final_table_details.='
          <tr>
          <td  height="30">
          <input name="admin_tfrom[]" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy"  value="'.$except_date_from.'" /></td>
          <td><input name="admin_ftime[]" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM"   /></td>
          <td><input name="admin_ttime[]" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM"  /></td>
          <td><textarea name="admin_tcomments[]"  class="form-control" ></textarea></td>
          <td>
          <select name="admin_tallocate[]" class="form-select" ><option value="">--Select--</option>'.$staff_list_str.'</select></td>
          <td> </td>
          </tr>
          ';
     }
     $final_table_details.='</table>
     ';

     return $final_table_details;

}
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>

  <style>#lop_opt td{ padding:2px;}
  .modal-dialog {
    width: 750px!important;
    } </style>
  </head>
  <body data-layout="horizontal" data-topbar="dark" >

<!-- <body data-layout="horizontal"> -->

<!-- Begin page -->
<div id="layout-wrapper">

  <!--header start-->
  <?PHP     require('header.php'); ?>
  <!--header end-->
  <!--sidebar start-->
     <!--<?PHP    /* require('sidebar.php'); */?>-->
  <!--sidebar end-->
  <!--main content start-->
 <div class="hori-overlay"></div>
    <!-- ============================================================== -->
    <!-- Start right Content here -->
    <!-- ============================================================== -->
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
  <?PHP   echo $breadcrumb_details ?>
          <div class="row">
		<?PHP 
	  if($bs_sidebar_details !='')
	  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
	  else
	  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
	   ?>
     <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>
    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >



      <div class="col-sm-9" >
        <?PHP
          $from_date_ref=$_REQUEST['from_date'];
          $to_date_ref=$_REQUEST['to_date'];
          $status_ref=$_REQUEST['a_status'];
          $staffid_ref=$_REQUEST['a_staff'];
          $default_view_id='';
          if($status_ref==="")
          {
            $status_ref='0';
          }
        ?>

          <div class="row"><div class="col-sm-12">
               <section class="card" id="edit_container" style="display:none;">
               <div class="card-body">
               <div class="form">
               <div class="form-group ">
                   <div class="col-sm-6">Leave Approval </div>
                   <div class="col-sm-6" style="text-align:right;"><a onclick="callEditClose()" href="#" ><i class="icon-arrow-left"></i> Back</a></div>
              </div>
               <div   id="approve_content_data">

               </div>
               <div class="form-group ">
               <div class="col-sm-offset-2 col-sm-2">
               <button class="btn btn-danger" type="submit" value="Confirm" name="update" >Confirm</button>
               </div>
                <div class="col-sm-8" style="text-align:right;"><a onclick="callEditClose()" href="#" ><i class="icon-arrow-left"></i> Back</a></div>
               </div>
               </div>
               </div>
               </section>

               <section class="card"  id="view_container" >

            <header class="card-heading">
            Filter
            </header>
          <div class="card-body">
          <div class="form">
            <div class="form-group ">
              <label  class="control-label col-sm-1">
              Staff
              </label>
              <div class="col-sm-3">
                <input name="a_staff" type="text" class="form-control" id="a_staff"  value="<?PHP echo $staffid_ref ?>" placeholder="Staff ID" />
              </div>
            <label  class="control-label col-sm-1">
            Date
            </label>
            <div class="col-sm-2">
              <input name="from_date" type="text" class="form-control calendar" id="from_date"  value="<?PHP echo $from_date_ref ?>" placeholder="From Date" />
            </div>

            <div class="col-sm-2">
              <input name="to_date" type="text" class="form-control calendar" id="to_date"  value="<?PHP echo $to_date_ref ?>" placeholder="To Date"/>
            </div>

          </div>
          <div class="form-group ">
          <?PHP
           $c1=$c2=$c3='';
           if($status_ref=='2')
           $c3=' checked ';
           else if($status_ref=='1')
           $c2=' checked ';
           else
           $c1=' checked ';
          ?>
          <label  class="control-label col-sm-1">
          Status
          </label>
            <div class="col-sm-5">
              <label><input class="form-check-input" name="a_status" type="radio" id="a_status1" <?PHP echo $c1 ?>  value="0" /> Pending</label>
              <label><input class="form-check-input" name="a_status" type="radio" id="a_status2" <?PHP echo $c2 ?>  value="1" /> Approved</label>
              <label><input class="form-check-input" name="a_status" type="radio" id="a_status3" <?PHP echo $c3 ?>  value="2" /> Rejected</label>
           &nbsp; &nbsp; &nbsp; <button type="submit" name="Submit" value="Search"   class="btn btn-info"  ><i class="uil uil-search  me-2"></i> Search</button>
                <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111); ?>" />
              </div>
            <?PHP

             $from_date=$from_date_ref;
             $to_date=$to_date_ref;
             $str_date_ref='';
            if($from_date!='')
            {
            $from_date=date('Y-m-d',strtotime($from_date));
            $str_date_ref="AND  date(	A.from_date )>='$from_date' ";
            }
            if($to_date!='')
            {
            $to_date=date('Y-m-d',strtotime($to_date));
            $str_date_ref.="AND   date(	A.from_date )<='$to_date' ";
            }
            if($staffid_ref)
            {
              $staffid_ref_list=explode(',',$staffid_ref);
              $staff_str='';
              foreach($staffid_ref_list as $stfid)
              {
                $stfid=trim($stfid);
                if($stfid)
                $staff_str.=' B.staff_id="'.$stfid.'" OR ';
              }
              if($staff_str)
              $str_date_ref.=' AND ('.substr($staff_str,0,-3).' )';
            }

             if( $status_ref>=0 )
             {
            ?>


               <div  class="col-sm-6">
               <ul class="pagination pagination-sm pull-right">
            <?PHP
            $staff_authentication_str=staffAuthentication("C.");
             $sql_section_region="SELECT A.id FROM att_defaulter AS A INNER JOIN staff_profile_tb AS B ON A.staff_id=B.id  INNER JOIN staff_designation_tb AS C ON C.staff_id=B.id where A.del=1 AND B.del=1 $staff_authentication_str AND B.staff_id!='$a_username' AND A.status='$status_ref' $str_date_ref ORDER BY A.created_dt ASC";
              $total_pages=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region));
              $limit=20;
              $start=0;
              $page=$_REQUEST['page'];
              $news_link_details='a_status='.$status_ref.'&from_date='.$from_date_ref.'&to_date='.$to_date_ref.'&a_staff='.$staffid_ref.'&';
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

                      <div class="form-group ">
               <div class="col-sm-12">
            <div class="col-sm-12" id="form_details_panel">
               <?PHP


               $s_no=1;

                $sql_fee="SELECT A.id, A.request_id, A.staff_id, A.staff_img, A.from_date, A.to_date, A.f_session, A.t_session, A.leave_for, A.leave_type, A.leave_auth, A.comments, A.status, B.staff_id, B.staff_name, B.staff_initial, B.staff_title, B.job_category, B.att_category, A.req_comments, A.leave_stype  FROM att_defaulter AS A INNER JOIN staff_profile_tb AS B ON A.staff_id=B.id INNER JOIN staff_designation_tb AS C ON C.staff_id=B.id where A.del=1 AND B.del=1 AND C.del=1  AND C.is_academic=1 $staff_authentication_str AND B.staff_id!='$a_username' AND A.status='$status_ref' $str_date_ref ORDER BY A.created_dt ASC LIMIT  $start , $limit";
               $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
               if(mysqli_num_rows($result_fee)>0)
               {
                  include_once('staff_attendance.php');
               echo '
               		 <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
               		 <thead>
               		 <tr bgcolor="#CCCCCC">
               		 <th width="10%">R.ID</th>
               		 <th width="25%">Staff</th>
                   <th width="25%">Leave Date</th>
               		 <th width="15%">Days</th>
               		 <th width="15%">Status</th>
               		 <th width="10%"></th>
                   </tr></thead> ';
               $job_category_array=array();
               $counter=0;
               $status_name_array=array('Pending','Approve','Rejected');
               $staff_authentication_sr=deptstaffAuthentication("B.");
               $staff_order=getstaffOrder();
     $staff_order_str="";
     if($staff_order)
     $staff_order_str=" ORDER BY FIELD(A.id, $staff_order)";
     
            //   $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM staff_profile_tb WHERE del=1 ORDER BY staff_name ASC, staff_initial ASC");
            $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id,A.staff_id,A.staff_title,A.staff_name,A.staff_initial FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON B.staff_id=A.id where A.del=1 AND B.del=1 AND A.job_category=255 AND B.is_academic=1 $staff_authentication_sr AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00')   $staff_order_str");
               $staff_name_list_array=array();
               $staff_name_list_str='';
               while(($row_section=mysqli_fetch_array($result_sub))!=false)
               {
                    $s_id=$row_section['id'];
     			$staff_id=$row_section['staff_id'];
     			$staff_title=$row_section['staff_title'];
     			$staff_name=$row_section['staff_name'];
     			$staff_initial=$row_section['staff_initial'];

     			$staff_name=stripslashes(trim($staff_name.' '.$staff_initial));
                    $staff_name_list_str.='<option value="'.$s_id.'">'.$staff_name.' | '.$staff_id.'</option>';
                    $staff_name_list_array[$s_id]=$staff_name.' | '.$staff_id;
               }

               while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
               {
               $r_id=$row_fee[0];
               $request_id=$row_fee[1];
               $st_id=$row_fee[2];
               $staff_img=$row_fee[3];
               $from_date=$row_fee[4];
               $to_date=$row_fee[5];
               require_once(dirname(__FILE__) . '/../leave_lock_lib.php');
               $pclose_note=cis_plock_closed_note($GLOBALS["__CIS_MYSQLI"],$st_id,$from_date,$to_date);   // "Period Closed" indicator (display only; the handler's own check decides)
               $fsession=$row_fee[6];
               $tsession=$row_fee[7];
               $leave_for=$row_fee[8];
               $leave_opt=$row_fee[9];
               $leave_auth=$row_fee[10];
               $l_comments=$row_fee[11];
               $l_status=$row_fee[12];
               $staff_id=$row_fee[13];
               $staff_name=$row_fee[14];
               $staff_initial=$row_fee[15];
               $staff_title=$row_fee[16];
               $job_category=$row_fee[17];
               $att_category=$row_fee[18];
               $ref_comments=$row_fee[19];
               // what the staff member asked for (Personal / OD : type / OFF): shown so an OFF request is never mistaken for the LOP days it may contain
               $requested_kind=htmlspecialchars(trim((string)$row_fee[20]), ENT_QUOTES, 'UTF-8');

               $l_comments=stripslashes($l_comments);
               $ref_comments=stripslashes($ref_comments);
               if($leave_opt=='a')
               $day_ses_str='day';
               else
               $day_ses_str='session';

               $fsn=$tsn='';
               if($leave_for=='lessone')
               {
                 if($fsession==$tsession && $fsession)
                 $fsn=' ('.$fsession.')';
               }
               else
               {
                 if($fsession=='AN') $fsn=' (AN)';
                 if($esession=='FN') $asn=' (FN)';
               }




               if($staff_title)$staff_title.='. ';
               $staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));
               $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  B.name FROM staff_designation_tb AS A INNER JOIN  staff_desg_master AS B ON A.designation=B.id WHERE A.del=1  AND A.is_academic=1 AND A.staff_id='$st_id'  AND A.from_date<='$from_date' AND (A.to_date>='$from_date' OR  A.to_date='0000-00-00') AND B.del=1 ORDER BY A.id ASC"));
               $job_designation=$row_cat[0];
               if($job_category_array[$job_category]=='' && $job_category)
               {
               $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  edu_setup_tb WHERE category="Category"  AND id="'.$job_category.'" ORDER BY category_order ASC'));
               $job_category=$row_cat['category_name'];
               $job_category_array[$job_category]=$job_category;
               }
               $job_category=$job_category_array[$job_category];


               if($from_date!='0000-00-00' && $from_date)
               $from_date=date('d-m-Y',strtotime($from_date));
               else
               $from_date='';
               if($to_date!='0000-00-00' && $to_date)
               $to_date=date('d-m-Y',strtotime($to_date));
               else
               $to_date='';
               $except_date_from=$from_date;
               $except_date_to=$to_date;

               if($from_date==$to_date)
               $to_date='';
               else
               $to_date=' - '.$to_date;

               /*if($leave_opt=='a')
               {
               ///////////////////Get Attendance Setup/////////////////////
               $late_permission=getLPTime($att_category);
               $available_leave=getAvailableLeave($st_id, $from_date, $late_permission);

               ///////////////////Get Remaining CL EL OD/////////////////////
               $available_cl=$available_leave['a_cl'];
               $available_el=$available_leave['a_el'];
               $available_od=$available_leave['a_od'];
               $m_total_cl=$available_leave['m_cl'];
               $m_total_el=$available_leave['m_el'];
               $m_total_od=$available_leave['m_od'];
               $available_cl1=$available_cl;
               if($available_cl!='Unlimited' && $late_permission['max_leave']>0)
               {
               $available_cl1=$late_permission['max_leave']-$m_total_cl;
               if($available_cl<$available_cl1)
               $available_cl1=$available_cl;
               }
             }*/


             ///////////////////Get Attendance Setup/////////////////////
             $late_permission=getLPTime($att_category);
             $exp_id=array('',$r_id);
             $available_leave=getAvailableLeave($st_id, date('Y-m-d',strtotime($from_date)), $late_permission, '',$exp_id);

             ///////////////////Get Remaining CL EL OD/////////////////////
             $available_cl=$available_leave['a_cl'];
             $available_el=$available_leave['a_el'];
             $available_od=$available_leave['a_od'];
             $available_off=$available_leave['a_off'];

             $m_total_cl=$available_leave['m_cl'];
             $m_total_el=$available_leave['m_el'];
             $m_total_od=$available_leave['m_od'];
             $m_total_off=$available_leave['m_off'];
             $available_cl1=$available_cl;
             if($available_cl!='Unlimited' && $late_permission['max_leave']>0)
             {
             $available_cl1=$late_permission['max_leave']-$m_total_cl;
             if($available_cl<$available_cl1)
             $available_cl1=$available_cl;
             }
             $available_cl=$available_cl1;


               $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM att_defaulter_more WHERE del=1 AND request_id='$r_id' ORDER BY req_date ASC");
               $number_of_days=0;
               $leave_date_table='
               <input type="hidden" id="available_cl" value="'.($available_cl).'" />
               <input type="hidden" id="available_el" value="'.($available_el).'" />
               <input type="hidden" id="available_od" value="'.($available_od).'" />
               <input type="hidden" id="available_off" value="'.($available_off).'" /> <table class="table table-bordered" id="lop_opt"><tr bgcolor="#F4F4F4"> <td colspan="3">Ava.</td> <td>CL: '.$available_cl.', EL:  '.$available_el.', OD:  '.$available_od.', OFF:  '.$available_off.'</td>
               </tr>';
               $leave_date_string='';
               $refc=0;
               while(($row_leave=mysqli_fetch_array($sql_leave))!=false)
               {
                 $req_date=$row_leave['req_date'];
                 $r_session=$row_leave['r_session'];
                 $r_cl_days=$row_leave['cl_days'];
                 $r_el_days=$row_leave['el_days'];
                 $r_od_days=$row_leave['od_days'];
                 $r_lop_days=$row_leave['lop_days'];
                 $r_off_days=$row_leave['off_days'];
                 $r_h_days=$row_leave['h_days'];
                 $r_a_matt=$row_leave['a_matt'];
                 $r_a_eatt=$row_leave['a_eatt'];
                 $r_m_att=$row_leave['m_att'];
                 $r_e_att=$row_leave['e_att'];
                 $r_a_info=$row_leave['a_info'];
                 $ref_id=$row_leave['id'];

                 if($leave_opt=='a')
                 {
                 $number_of_days+=$r_cl_days+$r_el_days+$r_od_days+$r_lop_days+$r_off_days+$r_h_days;
                 }
                 else {
                   $leave_type=$leave_opt;
                   if($r_session=='fullday')
                   $number_of_days+=2;
                   else
                   $number_of_days+=1;
                 }

                 $no_col=$bgcolor='';
                 if($refc%2==0)
                 $bgcolor=" bgcolor='#F4F4F4' ";

                 if($r_session=='fullday')
                   $no_col=' rowspan="2" ';
                 $leave_date_table.='<tr '.$bgcolor.'><td '.$no_col.'>'.
                 date('d M | D',strtotime($req_date)).(strtolower($r_session)!='fullday'?' ('.ucwords(substr($r_session,0,1)).')':'').'<br>'.$r_a_info.'
                 <input type="hidden" name="ref_id['.$refc.']" value="'.$ref_id.'" /></td>
                 ';
                 $forenoon_string=$afternoon_string='';
                 if($r_session=='fullday' || $r_session=='forenoon')
                 {
                   $a1=$a2=$a3=$a4=$a5=$a6=$a7=$a8=$a9='';
                   $r_m_att=strtolower($r_m_att);
                   if($r_m_att=='p')$a1=' checked ';
                   else if($r_m_att=='la')$a2=' checked ';
                   else if($r_m_att=='pe')$a3=' checked ';
                   else if($r_m_att=='lop')$a4=' checked ';
                   else if($r_m_att=='cl')$a5=' checked ';
                   else if($r_m_att=='el')$a6=' checked ';
                   else if($r_m_att=='od')$a7=' checked ';
                   else if($r_m_att=='off')$a8=' checked ';
                   else if($r_m_att=='h')$a9=' checked ';

                   $forenoon_string='
                   <label><input class="form-check-input" name="att_m_'.$refc.'" onclick="validateApproval()" type="radio" value="la" '.$a2.'/> La</label>
                   <label><input class="form-check-input" name="att_m_'.$refc.'" onclick="validateApproval()" type="radio" value="pe" '.$a3.'/> Pe</label>
                   <label><input class="form-check-input" name="att_m_'.$refc.'" onclick="validateApproval()" type="radio" value="LOP" '.$a4.'/> LOP</label>
                   <label><input class="form-check-input" name="att_m_'.$refc.'" onclick="validateApproval()" type="radio" value="H" '.$a9.'/> HD </label>
                   ';


                   if($available_cl>=0.5 || $available_cl==='Unlimited')
                   $forenoon_string.='<label><input class="form-check-input" name="att_m_'.$refc.'" type="radio" value="CL" '.$a5.' onclick="validateApproval()"/> CL</label> &nbsp; ';
                   if($available_el>=0.5 || $available_el==='Unlimited')
                   $forenoon_string.='<label><input class="form-check-input" name="att_m_'.$refc.'" type="radio" value="EL" '.$a6.' onclick="validateApproval()"/> EL</label> &nbsp; ';
                   if($available_od>=0.5 || $available_od==='Unlimited')
                   $forenoon_string.='<label><input class="form-check-input" name="att_m_'.$refc.'" type="radio" value="OD" '.$a7.' onclick="validateApproval()"/> OD</label> &nbsp; ';
                   if($available_off>=0.5 || $available_off==='Unlimited')
                   $forenoon_string.='<label><input class="form-check-input" name="att_m_'.$refc.'" type="radio" value="OFF" '.$a8.' onclick="validateApproval()"/> OFF</label> &nbsp; ';
//<label><input name="att_m_'.$refc.'" onclick="validateApproval()" type="radio" value="p" '.$a1.'/> P</label>


                 }
                 if($r_session=='fullday' || $r_session=='afternoon'){
                   $a1=$a2=$a3=$a4=$a5=$a6=$a7=$a8=$a9='';
                   $r_e_att=strtolower($r_e_att);
                   if($r_e_att=='p')$a1=' checked ';
                   else if($r_e_att=='la')$a2=' checked ';
                   else if($r_e_att=='pe')$a3=' checked ';
                   else if($r_e_att=='lop')$a4=' checked ';
                   else if($r_e_att=='cl')$a5=' checked ';
                   else if($r_e_att=='el')$a6=' checked ';
                   else if($r_e_att=='od')$a7=' checked ';
                   else if($r_e_att=='off')$a8=' checked ';
                   else if($r_e_att=='h')$a9=' checked ';

                   $afternoon_string='
                  
                  <label><input class="form-check-input" name="att_e_'.$refc.'" onclick="validateApproval()" type="radio"  value="la" '.$a2.'/> La</label>
                   <label><input class="form-check-input" name="att_e_'.$refc.'" onclick="validateApproval()" type="radio"  value="pe" '.$a3.'/> Pe</label>
                   <label><input class="form-check-input" name="att_e_'.$refc.'" onclick="validateApproval()" type="radio"  value="LOP" '.$a4.'/> LOP</label>
                   <label><input class="form-check-input" name="att_e_'.$refc.'" onclick="validateApproval()" type="radio"  value="H" '.$a9.'/> HD </label>
                   ';

                   if($available_cl>=0.5 || $available_cl==='Unlimited')
                   $afternoon_string.='<label><input class="form-check-input" name="att_e_'.$refc.'" type="radio" value="CL" '.$a5.' onclick="validateApproval()"/> CL</label> &nbsp; ';
                   if($available_el>=0.5 || $available_el==='Unlimited')
                   $afternoon_string.='<label><input class="form-check-input" name="att_e_'.$refc.'" type="radio" value="EL" '.$a6.' onclick="validateApproval()"/> EL</label> &nbsp; ';
                   if($available_od>=0.5 || $available_od==='Unlimited')
                   $afternoon_string.='<label><input class="form-check-input" name="att_e_'.$refc.'" type="radio" value="OD" '.$a7.' onclick="validateApproval()"/> OD</label> &nbsp; ';
                   if($available_off>=0.5 || $available_off==='Unlimited')
                   $afternoon_string.='<label><input class="form-check-input" name="att_e_'.$refc.'" type="radio" value="OFF" '.$a8.' onclick="validateApproval()"/> OFF</label> &nbsp; ';
// <label><input name="att_e_'.$refc.'" onclick="validateApproval()" type="radio" value="p" '.$a1.'/> P</label>
                 }

                 $refc++;

                 if($r_session=='fullday')
                 {
                   $leave_date_table.='
                    <td>FN</td><td> '.strtoupper($r_a_matt).' </td><td>'.$forenoon_string.'</td></tr>
                    <tr '.$bgcolor.'><td>AN</td><td> '.strtoupper($r_a_eatt).' </td><td>'.$afternoon_string.'</td></tr>';
                 }
                 else
                 {
                  $leave_date_table.='
                   <td>'.ucwords(substr($r_session,0,1)).'N</td><td> '.strtoupper($r_a_matt).strtoupper($r_a_eatt).' </td><td>'.$forenoon_string.$afternoon_string.'</td></tr>
                  ';
                 }
                 $leave_date_string.=date('d M ',strtotime($req_date)).(strtolower($r_session)!='fullday'?' ('.ucwords(substr($r_session,0,1)).')':'')." : (".strtoupper($r_a_matt).(($r_a_matt!=$r_a_eatt && strtoupper($r_a_eatt))? (strtoupper($r_a_matt)?" & ":"").strtoupper($r_a_eatt):"").") <br>";

               }
               $leave_date_table.='</table>
               <input type="hidden" id="a_limit" value="'.$refc.'" />';


                $c1=$c2=$c3='';
                if($l_status=='2')
                $c3=' checked ';
                else if($l_status=='1')
                $c2=' checked ';
                else
                $c1=' checked ';

               $approve_html='<div class="form-group">
               <label class="control-label col-sm-2">Request ID </label>
               <div class="col-sm-3">DR'.$request_id.' | '.$leave_auth.($requested_kind!==''?' | Requested: <strong>'.$requested_kind.'</strong>':'').'</div></div>

               <div class="form-group">
               <label class="control-label col-sm-2">Staff </label>
               <div class="col-sm-8"><strong>'.$staff_name.'</strong><br>
               '.$staff_id.' | '.$job_designation.' | '.$job_category.'</div></div>

               <div class="form-group">
               <label class="control-label col-sm-2">Defaulter Date </label>
               <div class="col-sm-8">'.$from_date.$fsn.$to_date.$asn.' | <strong>'.$number_of_days.($number_of_days>1?' '.$day_ses_str.'s':' '.$day_ses_str).'</strong></div></div>

               <div class="form-group">
               <label class="control-label col-sm-2">Days</label>
               <div class="col-sm-8">'.$leave_date_table.'</div></div>

               <div class="form-group">
               <label class="control-label col-sm-2">Status</label>
               <div class="col-sm-8">
               <label><input class="form-check-input" name="att_status" type="radio" id="att_status1" value="0" '.$c1.cis_plock_closed_choice($pclose_note,$c1).'/> Pending</label>
               <label><input class="form-check-input" name="att_status" type="radio" id="att_status2" value="1" '.$c2.cis_plock_closed_choice($pclose_note,$c2).'/> Approved</label>
               <label><input class="form-check-input" name="att_status" type="radio" id="att_status3" value="2" '.$c3.cis_plock_closed_choice($pclose_note,$c3).'/> Rejected</label>'.cis_plock_closed_form_note($pclose_note).'</div></div>
               
               <div class="form-group">
               <label class="control-label col-sm-2">Reason</label>
               <div class="col-sm-9"><p>'.$ref_comments.'</p></div></div>

               <div class="form-group">
               <label class="control-label col-sm-2">Comments</label>
               <div class="col-sm-7"><textarea name="l_comments" class="form-control" >'.$l_comments.'</textarea><input type="hidden" name="rid" value="'.$r_id.'" />
               <input type="hidden" name="stid" value="'.$st_id.'" />
               <input type="hidden" name="efdt" id="efdt" value="'.$except_date_from.'" />
               <input type="hidden" name="etdt" id="etdt" value="'.$except_date_to.'" />
               <input type="hidden" name="atype" value="defaulter" /></div></div>

               <div class="form-group">
               <div class="col-sm-12"><h4>Task Manage</h4>
               '.getAllocatedperiod($r_id,'defaulter',$staff_name_list_array,$staff_name_list_str,$except_date_from).'</div>
               <div class="col-sm-10 text-right">
               <input name="button3" class="btn btn-sm btn-info" onclick="task_addRow()" title="Add Row" value="+" type="button">
               </div>
               </div>';
               $approve_content_data.='
               <textarea id="approve_count_'.$counter.'" style="display:none;">'.htmlentities($approve_html, ENT_QUOTES).'</textarea>';


               echo  '
                <tr >
                <td height="35">DR'.$request_id.cis_plock_closed_badge($pclose_note).'</td>
                <td><strong>'.$staff_name.'</strong><br>
                '.$staff_id.' | '.$job_designation.'<br>'.$job_category.'</td>
                <td>'.$from_date.$fsn.$to_date.$asn.'<br><strong>'.$number_of_days.($number_of_days>1?' '.$day_ses_str.'s':' '.$day_ses_str).'</strong> | '.$leave_auth.($requested_kind!==''?'<br>Requested: <strong>'.$requested_kind.'</strong>':'').'</td>
               	<td>'.$leave_date_string.'</td>
               	<td>'.$status_name_array[$l_status].'</td>
               	<td><button type="button" class="btn btn-sm btn-danger padding_8" title="Trash"    onClick="callApprove(\'approve_count_'.$counter.'\')"> Approve / Reject</button></td>
                </tr>';
                if($view_rid_ref==$r_id)
                $default_view_id='approve_count_'.$counter;

               $counter++;
               }
               echo '</table>';
             }
             else {
               echo "<p class='text-danger'> No data found...</p>";
             }


               ?>
            </div>
            </div>

            </div><?PHP }
            else { ?>
            </div>
            <?PHP } ?>
            <div class="form-group ">
            <div class="col-sm-12">
            <div  class="text-center">
             <?PHP echo  $pagenation_details[0]; ?>
                       </div>
           </div>
</div>

          </div>
    </div>
          </section>
          </div></div>
        </div>


            <div class="col-sm-3">

              <section class="card">
              <header class="card-heading">
              Report
              </header>
              <div class="card-body">
              <div class="col-sm-12">
              <div class="form">
               <div class="form-group" id="sResult_pane">

                <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
                  <?PHP
                //   $sql_report=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT status, count(status) FROM att_defaulter WHERE del=1 GROUP BY status order by status ASC");
                $sql_report=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.status, count(A.status) FROM att_defaulter AS A INNER JOIN staff_profile_tb AS B ON A.staff_id=B.id 
             INNER JOIN staff_designation_tb AS C ON C.staff_id=B.id
             where A.del=1 AND B.del=1 AND C.del=1 AND C.is_academic=1 AND B.staff_id!='$a_username'  $staff_authentication_str GROUP BY A.status order by A.status ASC");
                   $status_array=array();
                   $total_req=0;
                   while(($row_report=mysqli_fetch_array($sql_report))!=false)
                   {
                     $status_id=$row_report[0];
                     $status_count=$row_report[1];
                     $status_array[$status_id]=$status_count;
                     $total_req+=$status_count;
                   }
                   echo '
                   <tr><td>Total</td><td>'.$total_req.'</td></tr>
                   <tr><td>Approve</td><td>'.($status_array[1]+0).'</td></tr>
                   <tr><td>Pending</td><td>'.($status_array[0]+0).'</td></tr>
                   <tr><td>Rejected</td><td>'.($status_array[2]+0).'</td></tr>';

                  ?>

              </table>
              </div>

              </div>
              </div>
              </div>
              </section>
            </div>
  </form>
  <?PHP echo '
 <textarea id="staff_name_list" style="display:none;">'.htmlentities($staff_name_list_str ?? '', ENT_QUOTES).'</textarea>'.$approve_content_data ?>
					 
		<!-- last div container-->	 
	
    </div>
      </div>
      </div>
      <!--main content end-->
  </div>
  
  
  
  
  
            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            <script>document.write(new Date().getFullYear())</script> &copy; <?PHP  echo ADMIN_TITLE ?>.
                        </div>
                   
                    </div>
                </div>
            </footer>
        </div>
        <!-- end main content-->

    </div>
    <!-- END layout-wrapper -->
    <?PHP     echo $basic_theme_details_array['theme']; ?>
  <span id="update_script">  </span> <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'] ?>
   <script>
   function task_addRow()
   {
        var tbl = document.getElementById('ex_myTaskTable');
     var lastRow = tbl.rows.length;
     var iteration = lastRow-1;
     var row = tbl.insertRow(lastRow);
     row.style.verticalAlign ='top';
     row.style.height ='30px';

     var efdt=document.getElementById('efdt').value;
     var etdt=document.getElementById('etdt').value;

     var cellTwo = row.insertCell(0);
     cellTwo.innerHTML='<input name="admin_tfrom[]" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy" value="'+(efdt==etdt?efdt:'')+'" />';

     var cellTwo = row.insertCell(1);
     cellTwo.innerHTML='<input name="admin_ftime[]" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM"   />';

     var cellTwo = row.insertCell(2);
     cellTwo.innerHTML='<input name="admin_ttime[]" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM"   />';

     var cellTwo = row.insertCell(3);
     cellTwo.innerHTML='<textarea name="admin_tcomments[]"  class="form-control" ></textarea>';

     var cellTwo = row.insertCell(4);
     cellTwo.innerHTML='<select name="admin_tallocate[]" class="form-select" ><option value="">--Select--</option>'+document.getElementById('staff_name_list').value+'</select>';

     var cellTwo = row.insertCell(5);
     $( '.calendar' ).datepicker( "remove" );
     $( '.calendar' ).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
     startDate: "'"+efdt+"'", endDate: "'"+etdt+"'" });



   }

   function deleteRow(rowid)
   {
    var row = document.getElementById(rowid);
    var table = row.parentNode;
    while ( table && table.tagName !='TABLE' )
        table = table.parentNode;
    if ( !table )
        return;
    table.deleteRow(row.rowIndex);
   }

   function validateApproval()
   {
     var total_row=document.getElementById('a_limit').value;
     var available_cl=parseFloat(document.getElementById('available_cl').value);
     var available_el=parseFloat(document.getElementById('available_el').value);
     var available_od=parseFloat(document.getElementById('available_od').value);
     var available_off=parseFloat(document.getElementById('available_off').value);


     var available_cl1=(document.getElementById('available_cl').value);
     var available_el1=(document.getElementById('available_el').value);
     var available_od1=(document.getElementById('available_od').value);
     var available_off1=(document.getElementById('available_off').value);
     var total_cl=0, total_el=0, total_od=0, total_off=0;
     for(var i=0;i<total_row;i++){
       for(var k=0;k<2;k++){
         if(k==0)
       var att_m=document.getElementsByName("att_m_"+i);
       else
       var att_m=document.getElementsByName("att_e_"+i);
       var inct=parseFloat('0.5');
       if(att_m && att_m.length>0){
       var cstatus='';
       for(var j=0;j<att_m.length;j++)
       {
         if(att_m[j].checked==true)
         cstatus=att_m[j].value;
       }
       if(cstatus=='CL')
       {
         total_cl+=inct;
         if(total_cl>available_cl && available_cl1!='Unlimited')
         {
          att_m[3].checked=true;
          total_cl-=inct;
         }
       }
       else if(cstatus=='EL')
       {
         total_el+=inct;
         if(total_el>available_el && available_el1!='Unlimited')
         {
          att_m[3].checked=true;
          total_el-=inct;
         }
       }
       else if(cstatus=='OD')
       {
         total_od+=inct;
         if(total_od>available_od && available_od1!='Unlimited')
         {
          att_m[3].checked=true;
          total_od-=inct;
         }
       }
       else if(cstatus=='OFF')
       {
         total_off+=inct;
         if(total_off>available_off && available_off1!='Unlimited')
         {
          att_m[3].checked=true;
          total_off-=inct;
         }
       }
     }
     }
     }
}

   setDatepicker("#from_date","#to_date");


   function callApprove(appid)
   {
      $("#approve_content_data").html($("#"+appid).val());
      $("#edit_container").css("display","block");
      $("#view_container").css("display","none");
      var efdt=document.getElementById('efdt').value;
      var etdt=document.getElementById('etdt').value;
      $( '.calendar' ).datepicker( "remove" );
      $( '.calendar' ).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
      startDate: "'"+efdt+"'", endDate: "'"+etdt+"'" });
   }
   function callEditClose()
   {
      $("#approve_content_data").html('');
      $("#edit_container").css("display","none");
      $("#view_container").css("display","block");
   }
function setDatepicker(frange,trange)
{

$( frange ).datepicker( "remove" );
$( trange ).datepicker( "remove" );

var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
endDate: "'"+trval+"'" });
}
else{
  $(frange ).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0  });
}
if(frval)
{
$(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
startDate: "'"+frval+"'"  });
}
else {
  $( trange ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0   });
}


$(frange+", "+trange).change(function(){
var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$( frange ).datepicker( "remove" );
$(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
endDate: "'"+trval+"'" });
}
if(frval)
{
$( trange ).datepicker( "remove" );
$(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
startDate: "'"+frval+"'"  });
}
});

}

<?PHP if($default_view_id) echo '$(document).ready(function() { callApprove("'.$default_view_id.'") }); '; ?>

   </script>

  </body>
</html>
