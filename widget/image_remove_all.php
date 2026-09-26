<?PHP 

session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
$a_username=$_SESSION['empusername_login'];
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
//////////////Log////////////
include('config.php');
include('log.php');
//////////////Set Time Zone/////////////////
$query_time_zone="SELECT * FROM basic_setup_tb Where del = 1" ;
$result_time_zone=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_time_zone);
if($result_time_zone)
{
$rows_time_zone = mysqli_fetch_array($result_time_zone);
$time_zone = $rows_time_zone['time_zone'];
$bs_site_url = $rows_time_zone['site_url'];
}
date_default_timezone_set($time_zone); 
$a_user_dt=date("Y-m-d H:i:s"); 
$desc = print_r($_REQUEST, true);
$desc =addslashes($desc);
$a_username=$_SESSION['empusername_login'];
$log_object=array($url_ref,'View','Successful',$desc,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
 
  
   // Retrieve data from table where row that match this name and email
$sql="DELETE FROM upload_image_tb";

$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);

$report='<span id="span_events_image_link" name="span_events_image_link"></span>';
 
echo "$report";
 
?>

