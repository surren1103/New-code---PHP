<?PHP 
session_start();
if(!$_SESSION['suclgusername_login']){
echo '0';
}
else
{
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
$a_username=$_SESSION['suclgusername_login'];
//require('config.php');
//////////////Log////////////
$email_notification_details='';
$nc=$_GET['nc'];
$ig_access_allow=1;
//$sql="SELECT * FROM student_profile_tb WHERE register_no='$a_username' AND del=1";
//$active_user = mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql));
//if($active_user>0 && $ig_access_allow==1)
if($a_username)
{
$message_count='';
$email_notification_details='<a data-toggle="dropdown" class="dropdown-toggle" href="#"  onclick="callchat()" style="display:none"><i class=" icon-bubbles" title="Chat"></i>'.$message_count.'</a>^^^^^'.$task_notification_details.'';
} 
echo $email_notification_details;
}



?>
