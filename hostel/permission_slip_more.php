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
 $final_attendance_status='<div class="alert alert-block alert-danger fade in">
<button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>
Invalid Staff ID: <strong>'.$staff_id.'</strong> </div>';
 if($_SERVER['REQUEST_METHOD']=='POST')
 {
 $flag=$_REQUEST['flag'];
if($flag==1)
{
$st_id=$_SESSION['current_staffid'];
$session_id=$_SESSION['current_session'];

$sql_search="SELECT A.staff_id, A.staff_name, A.staff_initial, A.staff_title, A.staff_gender, A.job_category, B.staff_image, B.created_dt FROM staff_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id WHERE A.del=1 AND A.id='$st_id' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1 AND B.staff_id='$st_id' AND B.id='$session_id' ";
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
if($staff_title)$staff_title.='. ';
$staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));
$current_date=date("Y-m-d");
$row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  B.name FROM staff_designation_tb AS A INNER JOIN  staff_desg_master AS B ON A.designation=B.id WHERE A.del=1 AND A.is_academic=1 AND A.staff_id='$st_id'  AND A.from_date<='$current_date' AND (A.to_date>='$current_date' OR  A.to_date='0000-00-00') AND B.del=1 ORDER BY A.id ASC"));
$job_designation=$row_cat[0];
if($job_designation=='')
{
$row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  edu_setup_tb WHERE category="Category"  AND id="'.$job_category.'" ORDER BY category_order ASC'));                                                                   $job_designation=$row_cat['category_name'];
}

$ftdate=$_POST['fdate'];
$ftime=$_POST['ftime'];
$ttime=$_POST['ttime'];
$permission_type=$_POST['permission_type'];

$fdate='';
$tdate='';
$final_error_msg='';
if($ftdate=='' || $ftime=='' || $ttime=='' || $permission_type=='')
{
$final_error_msg='<div class="alert alert-block alert-danger fade in">
<button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>
Please fill all fields...  </div>';
}
else
{
$fdate=date('Y-m-d', strtotime($ftdate)).' '.$ftime;
$tdate=date('Y-m-d', strtotime($ftdate)).' '.$ttime;
$fdate=date('Y-m-d H:i:s', strtotime($fdate));
$tdate=date('Y-m-d H:i:s', strtotime($tdate));
if(strtotime($fdate)<strtotime($a_user_dt))
{
  $final_error_msg='<div class="alert alert-block alert-danger fade in">
  <button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>
  Invalid time selection...  </div>';
}
else if(strtotime($tdate)<strtotime($fdate))
{
$final_error_msg='<div class="alert alert-block alert-danger fade in">
<button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>
Invalid time selection...  </div>';
}
}

// Leave & Permission Lock: a permission on a day in a locked payroll period (or whose lock / period cannot be verified) is refused before anything is saved
if($final_error_msg=='' && $fdate && $tdate)
{
  require_once(dirname(__FILE__) . '/../leave_lock_lib.php');
  $plock=cis_plock_check($GLOBALS["__CIS_MYSQLI"],array((int)$st_id),array(array($fdate,$tdate)),false,true);   // locked or CLOSED payroll period
  if(!$plock['ok'])
  {
    $final_error_msg=cis_plock_alert($plock['message'],$plock['code']);
    cis_plock_log_blocked('permission request',$plock);
  }
}
if($final_error_msg=='' && $fdate && $tdate)
{
  $staff_id=addslashes($staff_id);
  $staff_img=addslashes($staff_img);
  $permission_type=addslashes($permission_type);

  include_once("assets/barcode/barcode.inc.php");
  include_once("widget_config.php");
  $pre_ref='SAP'.call_rnumber(4);
  $post_ref=call_rnumber(4);

  $sql_rel1="INSERT INTO att_permission_request(request_id, staff_id, staff_img,  from_date, to_date, p_type, req_reference, created_dt, created_ip, created_by) SELECT (request_id+1),  '$st_id', '$staff_image', '$fdate', '$tdate', '$permission_type', CONCAT('$pre_ref', (id+1) ,'$post_ref'), '$a_user_dt', '$a_user_ip', '$a_username' FROM att_permission_request WHERE del=1  ORDER BY request_id+0 DESC LIMIT 0,1";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_rel1);
  if($result)
  {
$row_request= mysqli_fetch_array( mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT request_id, req_reference FROM att_permission_request WHERE del=1 AND staff_id='".$st_id."' AND staff_img='".$staff_image."'  AND created_dt='".$a_user_dt."' AND created_ip='".$a_user_ip."' AND created_by='".$a_username."' "));
$receipt_id='PR'.$row_request[0];
$receipt_ref=$row_request[1];

$b_data=$receipt_ref;
if($b_data){
$bar= new BARCODE();
if($bar==false)
{
die($bar->error());
}
$barnumber=$b_data;  // Data
$encode='CODE128';
$bar->setSymblogy($encode);
$bar->setHeight(28);  // Height
$bar->setScale(2);    // Scale
$bar->setHexColor('#230000','#FFFFFF');  // Font Color && Bg Color
$return = $bar->genBarCode($barnumber,'png',$b_data); //file_type, File Name
$barcode_image="<img src='assets/barcode/img/$b_data.png' class='barcode' />";
}

$log_object=array('permission_request','Add','Successful',$receipt_id,$a_user_dt,$a_user_ip,$a_user_os,$st_id);
insert_log($log_object);


    $leave_msg=" Permission on ".date('d-m-Y l',strtotime($fdate))." from  ".date('h:i a',strtotime($fdate))." to ".date('h:i a',strtotime($tdate)).".";

        $final_attendance_status='<div id="container" style="min-height:400px; height:auto;">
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
        	<tr><td height="40"align="center" valign="middle" ><p class="receipt">Permission Request</p>
<p class="name" style="padding:5px;"><strong>'.$receipt_id.'</strong></p></td></tr>
          <tr><td  align="left" valign="middle" ><p class="content3" style="padding:5px;">Generated on '.date('d-m-Y h:i a',strtotime($a_user_dt)).'</p></td></tr>
          <tr> <td  > <p class="name" style="padding:5px;"><strong>'.stripslashes($staff_name).'</strong><br>'.$staff_id.' | '.stripslashes($job_designation).' </p>
          <p class="name" style="padding:5px;">'.$leave_msg.'</p>   </td>
        	</tr>
        	<tr><td height="30" align="left" valign="top"> <p class="fees_table name">Type of permission : '.Ucwords($permission_type).'</p></td></tr>
           <tr><td height="80" align="left" valign="top"> <p class="fees_table name">Reason for applying permission</p></td></tr>
        	<tr><td height="20" align="left" valign="top"> <p class="fees_table name">Task Manage</p></td></tr>

        	<tr> <td >
          <table class="table-bordered" border="0" cellpadding="3" cellspacing="0" width="100%">
          <thead>
          <tr>
          <th height="20" class="name_size" width="40%"><strong>Subject/Description</strong></th>
          <th class="name_size" width="20%"><strong>Time</strong></th>
          <th nowrap class="name_size" width="20%"><strong>Allocated to</strong></th>
          <th class="name_size" width="20%"><strong>Sign</strong></th>
          </tr>
          </thead>
          <tbody>
          <tr><td height="30">&nbsp;</td><td>&nbsp;</td><td></td><td></td></tr>
          <tr><td height="30">&nbsp;</td><td>&nbsp;</td><td></td><td></td></tr>
          </tbody></table><table border="0" cellpadding="0" cellspacing="0" width="100%" height="60">
          <tbody>
          <tr>
          <td align="left" width="50%" valign="bottom"><p class="content"> </p></td>
            <td align="center" width="50%" valign="bottom"><p class="content">Staff Sign</p></td>
          </tr>
          </tbody></table>

          <table border="0" cellpadding="0" cellspacing="0" width="100%" height="80" class="fees_table">
          <tbody>
          <tr>
          <td align="left"  width="50%"  valign="bottom"><p class="content"> </p></td>
            <td align="center"  width="50%" valign="bottom"><p class="content">'.(substr($staff_id,0,1)==3?'Admin Manager':'HOD').' Sign</p></td>
          </tr>
          </tbody></table>
          <table border="0" cellpadding="0" cellspacing="0" width="100%" height="100" class="fees_table">
          <tbody>
          <tr>
          <td align="left"  width="50%"  valign="bottom"><p class="content">Principal Sign</p></td>
            <td align="center"  width="50%" valign="bottom"><p class="content">Att. Sign</p></td>
          </tr>
          </tbody></table>

 </td>
        	</tr>

            <tr><td height="30" align="left" >'.$barcode_image.' </td> 	</tr>
        	<tr><td height="30" align="left" valign="bottom" style="bottom-border:dotted 1px #f4f4f4;">
<p class="fees_table name-small">Life in the world today is going beyond control. Only spiritualistic powers can contain it. - Amma</p> </td></tr>

        	<tr><td height="40" align="left" valign="bottom" style="bottom-border:dotted 1px #f4f4f4;"> - </td></tr>
          </tbody></table>
        </div>';
        $request_status=1;
  }
}
else {
  $final_attendance_status=$final_error_msg;
  $request_status=2;
}






 }


 }

 }
 echo $request_status.'^^^^^'.$final_attendance_status;
?>
