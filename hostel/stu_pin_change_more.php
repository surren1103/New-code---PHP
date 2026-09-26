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
Invalid Register no... </div>';
 if($_SERVER['REQUEST_METHOD']=='POST')
 {
 $flag=$_REQUEST['flag'];
if($flag==1)
{
$st_id=$_SESSION['current_staffid'];
$session_id=$_SESSION['current_session'];


$sql_search="SELECT A.register_no, A.student_name, A.student_initial, A.student_title, A.student_gender, A.course_id, B.staff_image, B.created_dt, A.a_pin FROM student_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id WHERE A.del=1 AND A.id='$st_id' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1 AND B.staff_id='$st_id' AND B.id='$session_id' ";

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
$a_pin=$row_search[8];
if($staff_title)$staff_title.='. ';
$staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));


$old_pinNumber=$_POST['old_pinNumber'];
$new_pinNumber=$_POST['new_pinNumber'];
$confirm_pinNumber=$_POST['confirm_pinNumber'];
$old_pinNumber=addslashes($old_pinNumber);
$new_pinNumber=addslashes(trim($new_pinNumber));
$confirm_pinNumber=addslashes($confirm_pinNumber);
$final_error_msg='';
if($old_pinNumber=='' || $new_pinNumber=='' || $confirm_pinNumber=='')
{
$final_error_msg='<div class="alert alert-block alert-danger fade in">
<button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>
Please fill all fields...  </div>';
$log_object=array('pin_change','Update','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$st_id);
insert_log($log_object);
}
else if($old_pinNumber!=$a_pin)
{
  $final_error_msg='<div class="alert alert-block alert-danger fade in">
  <button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>
  Invalid Pin...  </div>';
  $log_object=array('pin_change','Update','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$st_id);
  insert_log($log_object);
}
else if($new_pinNumber!=$confirm_pinNumber)
{
$final_error_msg='<div class="alert alert-block alert-danger fade in">
<button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>
Pin does not match...  </div>';
$log_object=array('pin_change','Update','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$st_id);
insert_log($log_object);
}

if($final_error_msg=='')
{
  $staff_id=addslashes($staff_id);
  $staff_img=addslashes($staff_img);

  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE student_profile_tb SET a_pin= "'.$new_pinNumber.'" where id = "'.$st_id.'"');
  if($result)
  {
      $request_status=1;
      $final_attendance_status='<div class="alert alert-block alert-success fade in">
      <button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>
      Pin updated. Logout in 5 Second...  </div>';
      $log_object=array('pin_change','Update','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$st_id);
      insert_log($log_object);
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
