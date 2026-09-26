<?PHP
session_start();
error_reporting(E_ALL ^ E_NOTICE | E_WARNING);
$a_username=$_SESSION['myusername_login'];
include_once('config.php');
date_default_timezone_set(ADMIN_TIME_ZONE);
function insert_log($log_object)
{
$log_object[0]=addslashes($log_object[0]);
$log_object[1]=addslashes($log_object[1]);
$log_object[2]=addslashes($log_object[2]);
$log_object[3]=addslashes($log_object[3]);
$log_object[4]=addslashes($log_object[4]);
$log_object[5]=addslashes($log_object[5]);
$log_object[6]=addslashes($log_object[6]);
$log_object[7]=addslashes($log_object[7]);

$url_1=explode('?',$log_object[0]);
$url_2=explode('/',$url_1[0]);
$url_3=$url_2[sizeof($url_2)-1];
if($log_object[3]=='' && $_SERVER['REQUEST_METHOD']!='POST' && sizeof($_REQUEST)>0)
{
$bs_post_datas = print_r($_REQUEST, true);
$log_object[3] =addslashes($bs_post_datas);
}

$myusername_session_id=$_SESSION['myusername_session_id'];
$st_id=$_SESSION['current_staffid'];
$st_type=$_SESSION['current_stype'];
if($st_id)
$log_object[7]=$st_id;

if($log_object[1]!='logout' || $log_object[7]!='')
{
$sql="INSERT INTO att_log_tb(log_page, log_operation, log_status, log_description, log_timestamp, log_ipaddress, log_os, log_username, log_session, log_type) VALUES ('$url_3','$log_object[1]','$log_object[2]','$log_object[3]','$log_object[4]','$log_object[5]','$log_object[6]','$log_object[7]', '$myusername_session_id', '$st_type')";

mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
}

}
if($_SERVER['REQUEST_METHOD']=='GET')
{
$flag=$_GET['flag'];
$p_k=$_GET['p_k'];
$url=$_GET['url'];
if($flag==1 && $p_k=='true')
{
$a_user_dt=date("Y-m-d H:i:s");
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_os=$_SERVER['HTTP_USER_AGENT'];

$url_1=explode('?',$url);
$url_2=explode('/',$url_1[0]);
$url_3=$url_2[sizeof($url_2)-1];

$log_object_1=array($url_3,'Print Screen','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);

insert_log($log_object_1);

echo $log_object_1[0];

}
else if($flag==2)
{

$a_user_dt=date("Y-m-d H:i:s");
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_os=$_SERVER['HTTP_USER_AGENT'];

$url_1=explode('?',$url);
$url_2=explode('/',$url_1[0]);
$url_3=$url_2[sizeof($url_2)-1];

$log_object_1=array($url_3,'Print '.$p_k,'Successful',$p_k,$a_user_dt,$a_user_ip,$a_user_os,$a_username);

insert_log($log_object_1);

echo $log_object_1[0];

}
}
?>
