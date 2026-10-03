<?PHP
session_start();
$a_username=$_SESSION['empusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('config.php');
include('log.php');
//////////////Set Time Zone///////////////// login 
$query_time_zone="SELECT * FROM basic_setup_tb Where del=1" ;
$result_time_zone=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_time_zone);
if($result_time_zone)
{
  $rows_time_zone = mysqli_fetch_array($result_time_zone);
  $time_zone = $rows_time_zone['time_zone'];
}

date_default_timezone_set($time_zone); 
$a_user_dt=date("Y-m-d H:i:s");  
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$status=$_REQUEST['status'];
$query_update = mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE chat_register_tb SET  end_time='$a_user_dt' where user_id = '".$_SESSION['empuserid_login']."' ");
$log_object=array('logout','logout','Successful',$status,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
// Terminate the whole PHP session (data, cookie, server-side file).
$_SESSION = array();
if (ini_get('session.use_cookies')) {
    $__p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $__p['path'], $__p['domain'], $__p['secure'], $__p['httponly']);
}
session_destroy();
header("location:index.php");
?> 