<?PHP
session_start();
if(!$_SESSION['myusername_login']){
header("location:logout");
}
$a_username=$_SESSION['myusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);//////////////Log////////////
include_once('config.php');
include_once('log.php');
date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_dt=date("Y-m-d H:i:s");
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
 $request_status=0;
 $final_attendance_status='Invalid Staff...';
 if($_SERVER['REQUEST_METHOD']=='POST')
 {
 $flag=$_REQUEST['flag'];
if($flag==1)
{
$st_id=$_SESSION['current_staffid'];
$session_id=$_SESSION['current_session'];

$sql_search="SELECT A.staff_id, A.staff_name, A.staff_initial, A.staff_title, A.staff_gender, A.job_category, B.staff_image, B.created_dt, A.att_category FROM staff_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id WHERE A.del=1 AND A.id='$st_id' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1 AND B.staff_id='$st_id' AND B.id='$session_id' ";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
if(mysqli_num_rows($result_search)>0)
{
$row_search=mysqli_fetch_array($result_search);
$staff_id=$row_search[0];
$staff_name=$row_search[1];
$staff_initial=$row_search[2];
$staff_title=$row_search[3];
$staff_gender=$row_search[4];
$job_category=$row_search[5];
$staff_image=$row_search[6];
$created_dt=$row_search[7];
$att_category=$row_search[8];
if($staff_title)$staff_title.='. ';
$staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));
$current_date=date("Y-m-d");
$row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  B.name FROM staff_designation_tb AS A INNER JOIN  staff_desg_master AS B ON A.designation=B.id WHERE A.del=1 AND A.is_academic=1 AND A.staff_id='$st_id'  AND A.from_date<='$current_date' AND (A.to_date>='$current_date' OR  A.to_date='0000-00-00') AND B.del=1 ORDER BY A.id ASC"));
$job_designation=$row_cat[0];
if($job_designation=='')
{
$row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  edu_setup_tb WHERE category="Category"  AND id="'.$job_category.'" ORDER BY category_order ASC'));
$job_designation=$row_cat['category_name'];
}

$r_date=$_POST['r_date'];
$final_error_msg='';
if($r_date=='')
{
$final_error_msg='Invalid';
}
// Leave & Permission Lock: the day being regularised decides (refused when its payroll period is locked or the lock status / period cannot be verified)
if($final_error_msg=='' && $r_date)
{
  require_once(dirname(__FILE__) . '/../leave_lock_lib.php');
  $plk_day=is_numeric($r_date) ? date('Y-m-d',(int)$r_date) : '';
  $plock=cis_plock_check($GLOBALS["__CIS_MYSQLI"],array((int)$st_id),array(array($plk_day,$plk_day)),false,true);   // locked or CLOSED payroll period
  if(!$plock['ok'])
  {
    $final_error_msg=cis_plock_alert($plock['message'],$plock['code']);
    cis_plock_log_blocked('post-leave request',$plock);
  }
}
$receipt_print_details='';
if($final_error_msg=='')
{
  $status_string=array('a'=>'Absent','la' => 'Late', 'pe' => 'Permission');
  $staff_id=addslashes($staff_id);
  $staff_img=addslashes($staff_img);
  include_once('staff_attendance.php');
  $r_date=date('Y-m-d',$r_date);
  $late_permission=getLPTime($att_category);
  $attendance_status=getAttendance($st_id,$staff_id,$r_date,$late_permission);

  $sql='SELECT id, request_id, status  FROM att_defaulter_more WHERE del=1 AND staff_id="'.$st_id.'"  AND req_date="'.$r_date.'" ORDER BY id DESC';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
  $row=mysqli_fetch_array($result);
  $r_id=$row[0];
  $request_id=$row[1];
  $r_status=$row[2]+0;
  if($r_status==1)
  $final_error_msg='Approved';

  if(strtolower($attendance_status['s'])!='h' && strtolower($attendance_status['s'])!='x' && $r_status==0)
  {
      $req_session='';
      $att_status='';
      if($attendance_status['m']==$attendance_status['e'])
      {
        $req_session='fullday';
        $att_status= $status_string[$attendance_status['m']];
      }
      else
      {
        if($attendance_status['m']!='p' && $attendance_status['m']!='h')
      {
          $req_session='forenoon';
          $att_status= $status_string[$attendance_status['m']].' on forenoon';
      }
       if($attendance_status['e']!='p' && $attendance_status['e']!='h')
      {
          if($req_session)
          {
          $req_session='fullday';
          $att_status.=', ';
          }
          else
          $req_session='afternoon';
          $att_status.= $status_string[$attendance_status['e']].' on afternoon ';
      }
      }
      if($r_id)
      $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE att_defaulter_more SET m_att="", e_att="", r_session= "'.$req_session.'" where id = "'.$r_id.'"');
      else {
        $sql_rel1="INSERT INTO att_defaulter_more(request_id, staff_id, req_date, r_session, created_dt, created_ip, created_by) SELECT (request_id+1), '$st_id', '$r_date', '$req_session',   '$a_user_dt', '$a_user_ip', '$a_username' FROM att_defaulter_more WHERE del=1  ORDER BY request_id+0 DESC LIMIT 0,1";
        $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_rel1);
        if($result){
        $row_request= mysqli_fetch_array( mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT request_id FROM att_defaulter_more WHERE del=1 AND staff_id='".$st_id."' AND req_date='".$r_date."'  AND created_dt='".$a_user_dt."' AND created_ip='".$a_user_ip."' AND created_by='".$a_username."' "));
        $request_id=$row_request[0];
      }
      }
      if($result)
      {
        $receipt_id='DR'.$request_id;
        $final_attendance_status='Waiting for Approve';
            $receipt_print_details='<div id="container" style="min-height:400px; height:auto;">
              <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%">
            	<tbody><tr> <td  valign="top"><div id="top">
            	  <table border="0" cellpadding="0" cellspacing="0" width="100%">
              <tbody><tr><td height="92" valign="middle" align="center"><p class="company">RIT </p>
    <p class="company1">RIT & Hospital</p>
                <p class="address"> (A Unit of ACMEC Trust)</p>
                <p class="address1"> Kuthambakkam,Chennai, Tamil Nadu - 603319.</p></td>
            	  </tr></tbody></table>
            	  </div></td>
            	</tr>
            	<tr><td height="40"align="center" valign="middle" ><p class="receipt">Leave Request</p>
     <p class="name" style="padding:5px;"><strong>'.$receipt_id.'</strong></p></td></tr>
              <tr><td  align="left" valign="middle" ><p class="content3" style="padding:5px;">Generated on '.date('d-m-Y h:i a',strtotime($a_user_dt)).'</p></td></tr>
              <tr> <td  > <p class="name" style="padding:5px;"><strong>'.stripslashes($staff_name).'</strong><br>'.$staff_id.' | '.stripslashes($job_designation).' </p>   </td>
            	</tr>

            	<tr><td height="30" align="left" valign="top"> <p class="fees_table name">Date: '.date('d-m-y l',strtotime($r_date)).' <br>
              L/P/A : '.$att_status.'  </p></td></tr>
            	<tr><td height="120" align="left" valign="top"> <p class="fees_table name">Reason</p></td></tr>
            	<tr> <td >
                <table border="0" cellpadding="0" cellspacing="0" width="100%" height="65">
            		<tbody>
            		<tr>
                <td align="left" width="50%" valign="bottom"><p class="content">Staff Sign</p></td>
            		  <td align="center" width="50%" valign="bottom"><p class="content"></p></td>
            		</tr>
            	  </tbody></table>

                <table border="0" cellpadding="0" cellspacing="0" width="100%" height="130" class="fees_table">
            		<tbody>
            		<tr>
                <td align="left"  width="50%"  valign="bottom"><p class="content">HOD Sign</p></td>
            		<td align="center"  width="50%" valign="bottom"><p class="content">Principal Sign</p></td>
            	  </tbody></table>

     </td>
            	</tr>

            	<tr><td height="30" align="left" valign="bottom" style="bottom-border:dotted 1px #f4f4f4;">
    <p class="fees_table name-small"> Knowledge coming from experience is more important than knowledge coming from education alone. - Amma</p> </td></tr>
    <tr><td height="40" align="left" valign="bottom" style="bottom-border:dotted 1px #f4f4f4;"> - </td></tr>
              </tbody></table>
            </div>';
            $request_status=1;
      }


  }
}
else {
  $final_attendance_status=$final_error_msg;
  $request_status=2;
}

 }


 }

 }
 echo $request_status.'^^^^^'.$final_attendance_status.'^^^^^'.$receipt_print_details;
?>
