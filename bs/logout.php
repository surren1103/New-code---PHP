<?PHP 
session_start();
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
$a_username=$_SESSION['bsusername_login'];
$a_user_ip=$_SERVER['REMOTE_ADDR'];
include('config.php');
//////////////Log////////////
include('log.php');
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
//////////////Set Time Zone/////////////////
$query_time_zone="SELECT * FROM basic_setup_tb Where del = 1" ;
$result_time_zone=mysqli_query($GLOBALS["__CIS_MYSQLI"],$query_time_zone);
if($result_time_zone)
	{
	$rows_time_zone = mysqli_fetch_array($result_time_zone);
	$time_zone = $rows_time_zone['time_zone'];
	$bs_site_url = $rows_time_zone['site_url'];
	}
date_default_timezone_set($time_zone); 
$a_user_dt=date("Y-m-d H:i:s"); 
$log_object=array($url_ref,'logout','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
header("location:index");

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
<title>logout</title>
</head>

<body>
</body>
</html>
