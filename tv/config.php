<?PHP 
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
$host="localhost"; // Host name
$username_db="apdchedu_cisapp"; // Mysql username
$password_db="Qw4)u[cdgTSE"; // Mysql password
$db_name="apdchedu_cisapp"; // Database name
($GLOBALS["__CIS_MYSQLI"] = mysqli_connect($host,  $username_db,  $password_db))or die("cannot connect to server");
mysqli_select_db($GLOBALS["__CIS_MYSQLI"], $db_name)or die("cannot select DB");

$query_time_zone="SELECT * FROM basic_setup_tb Where del = 1" ;
$result_time_zone=mysqli_query($GLOBALS["__CIS_MYSQLI"],$query_time_zone);
if($result_time_zone)
{
$rows_time_zone = mysqli_fetch_array($result_time_zone);
$bs_time_zone = $rows_time_zone['time_zone'];
$bs_site_url = $rows_time_zone['site_url'];
$bs_institution_name = $rows_time_zone['institution_name'];
$bs_institution_name_2 = $rows_time_zone['institution_name_2'];
$bs_institution_short_name = $rows_time_zone['institution_short_name'];
$bs_c_email_id= $rows_time_zone['instution_email'];
$bs_c_logo_url= $rows_time_zone['institution_logo'];
$bs_logo_c_name=stripslashes($bs_logo_c_name);

mysqli_query($GLOBALS["__CIS_MYSQLI"],"SET SESSION group_concat_max_len = 1000000");
}
define('ADMIN_PATH',$bs_site_url);
define('ADMIN_TITLE',$bs_institution_short_name);
define('ADMIN_LARGE_TITLE',trim($bs_institution_name.' '.$bs_institution_name_2));
define('ADMIN_EMAIL',$bs_c_email_id);
define('ADMIN_TIME_ZONE',$bs_time_zone);
define('ADMIN_IMAGE',$bs_c_logo_url);



?>
