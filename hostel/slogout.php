<?PHP
session_start();
$a_username=$_SESSION['myusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
$csession=$_SESSION['current_session'];
//////////////Log////////////
include_once('config.php');
include_once('log.php');
date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_dt=date("Y-m-d H:i:s");
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_os=$_SERVER['HTTP_USER_AGENT'];

$log_object=array('staff_login','Login','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$_SESSION['current_staffid']);
insert_log($log_object);
$_SESSION['current_staffid']='';
$_SESSION['current_session']='';

mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE att_access_tb SET log_out= "'.$a_user_dt.'" where id = "'.$csession.'"');
header("location:dashboard.php");
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
<title>logout</title>
</head>
<body>
  <a href="<?PHP echo ADMIN_PATH ?>">Home</a>
</body>
</html>
