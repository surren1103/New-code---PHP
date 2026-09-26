<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$flag=$_REQUEST['flag'];
$fresult[0]=0;
if($flag==3)
{
    $s_mobile=$_REQUEST['s_mobile'];
    $s_message=$_REQUEST['s_message'];
    $s_mobile=addslashes($s_mobile);
    $s_message=addslashes($s_message);
    
    $sql="INSERT INTO sms_message_tb ( mobile_no, message_type, sample_message, created_dt,created_ip, created_by) VALUES ( '$s_mobile', 'Fee Pending', '$s_message', '$a_user_dt', '$a_user_ip', '$a_username')";
   $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
   if($result)
   $fresult[0]=1; 
}
else if($flag==2)
{
    $s_mobile=$_REQUEST['s_mobile'];
    $s_message=$_REQUEST['s_message'];
    $s_mobile=addslashes($s_mobile);
    $s_message=addslashes($s_message);
    
    $sql="INSERT INTO sms_message_tb ( mobile_no, message_type, sample_message, created_dt,created_ip, created_by) VALUES ( '$s_mobile', 'Exam Mark', '$s_message', '$a_user_dt', '$a_user_ip', '$a_username')";
   $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
   if($result)
   $fresult[0]=1; 
}
else if($flag==1)
{  
   $s_mobile=$_REQUEST['s_mobile'];
   $s_message=$_REQUEST['s_message'];
  include('sms_sender.php');
  if($s_mobile && $s_message)
  $fresult[1]=sendSMS($s_mobile,$s_message,'');
   
   $fresult[0]=1;
}


echo json_encode($fresult);
?>
