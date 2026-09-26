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
 
  $image_id = $_GET['image_id'];
  
   // Retrieve data from table where row that match this name and email
$sql="DELETE FROM upload_image_tb WHERE id ='$image_id'";

$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);

$report=' <span id="span_events_image_link" name="span_events_image_link"></span>';
$query_image = "SELECT image_filename,id from upload_image_tb where del = 1 Order By ABS(id) DESC";
$result_image = mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_image);
$counter_image = 0;
while(($row_view_image = mysqli_fetch_array($result_image)) != false)
		{
$select_image=$row_view_image[0];
$select_image_id=$row_view_image[1];
 $image_upload ="<img src='img/gallery/$select_image' width='55' height='55' style='text-decoration:none;'/>";

$report.="<div style='float:left; height:70px;	width:70px;	margin: 5px; padding: 5px; border:1px solid #CCCCCC;'>
	   $image_upload<br />
<a  onclick='javascript:callRemove($select_image_id)' style='position:relative; float:right;  z-index:10; margin-top:-67px; margin-right:-8px; cursor:pointer;'><i class='icon-remove-sign'></i></a> 
        </div>";
++$counter_image;
} 


echo "$report";
 
?>

