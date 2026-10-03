<?PHP
session_start();
$a_username=$_SESSION['stclgusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('config.php');
include('log.php');
//////////////Set Time Zone/////////////////
date_default_timezone_set('Asia/Kolkata'); 
$a_user_dt=date("Y-m-d H:i:s");  
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$log_object=array('logout','logout','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
// Terminate the whole PHP session (data, cookie, server-side file).
$_SESSION = array();
if (ini_get('session.use_cookies')) {
    $__p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $__p['path'], $__p['domain'], $__p['secure'], $__p['httponly']);
}
session_destroy();
header("location:index");

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
<title>logout</title>
<link href="style/style_new.css" rel="stylesheet" type="text/css" /><link href="style/responsive_new.css" rel="stylesheet" type="text/css" />
</head>

<body>
</body>
</html>
