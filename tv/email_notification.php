<?PHP 
session_start();
if(!$_SESSION['tvusername_login']){
echo '0';
}
else
{
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
$a_userid=$_SESSION['tvuserid_login'];
require('widget.php');
//////////////Log////////////

$email_notification_details='';



//$sql="SELECT * FROM web_account_setup WHERE id='$a_userid' AND del=1";
//$active_user = mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql));
//if($active_user>0)
//{
$message_count='';
$email_notification_details='<a data-toggle="dropdown" class="dropdown-toggle" href="#"  onclick="callchat()" style="display:none"><i class=" icon-bubbles" title="Chat"></i>'.$message_count.'</a>^^^^^'.$task_notification_details.'';
//}

echo $email_notification_details;
}



?>
