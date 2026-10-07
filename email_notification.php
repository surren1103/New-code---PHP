<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
echo '0';
}
else
{
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
$a_username=$_SESSION['empusername_login'];
require('widget.php');
// Release the session lock: widget.php / config.php / log.php have read what they need and nothing below writes to $_SESSION. This
// poll runs every 30 seconds on every page and must not queue behind (or hold up) the user's other requests. Keep it AFTER the
// require, because log.php calls session_start() when it is included.
session_write_close();
//////////////Log////////////

$email_notification_details='';
$nc=$_GET['nc'];
$ig_access_allow=1;



$sql="SELECT * FROM web_account_setup WHERE member_id='$a_username' AND del=1";
$active_user = mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql));
if($active_user>0 && $ig_access_allow==1)
{
$message_count=''; 
$email_notification_details='<a data-toggle="dropdown" class="dropdown-toggle" href="#"  onclick="callchat()" style="display:none"><i class=" icon-bubbles" title="Chat"></i>'.$message_count.'</a>^^^^^'.$task_notification_details.'';
}

echo $email_notification_details;
}



?>
