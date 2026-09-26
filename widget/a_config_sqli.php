<?PHP

if(!function_exists('connectDB'))
{
function connectDB()
{/*
$dbhost = 'aaizoi43qctif3.cwzilhvn6uop.us-west-2.rds.amazonaws.com:3306';
$dbuser = 'myfdb';
$dbpass = 'Myfdb*33';
$dbname = 'ebdb'; */
 

$dbhost = 'localhost';
$dbuser = 'apdchedu_cisapp';
$dbpass = 'Qw4)u[cdgTSE';
$dbname = 'apdchedu_cisapp';

$conn = mysqlii_connect($dbhost, $dbuser, $dbpass)or die("cannot connect to server");
mysqlii_select_db( $conn,  $dbname)or die("cannot select DB");
return $conn;
}
$conn=connectDB();

//////////////Set Time Zone/////////////////
$query_time_zone="SELECT * FROM basic_setup_tb Where del = 1" ;
$result_time_zone=mysqlii_query($conn, $query_time_zone);
if($result_time_zone)
{
	$rows_time_zone = mysqlii_fetch_array($result_time_zone);
	$bs_site_url=$rows_time_zone['site_url'];
	$c_name = $rows_time_zone['logo_company_name'];
	$c_email_id = $rows_time_zone['email_id'];
	$time_zone = $rows_time_zone['time_zone'];
	$c_name=stripslashes($c_name);
	$c_email_id=stripslashes($c_email_id); 
}
define('ADMIN_PATH',$bs_site_url);
define('ADMIN_TITLE',$c_name);
define('ADMIN_EMAIL',$c_email_id);
define('ADMIN_TIME_ZONE',$time_zone);
define('WEB_VIEW','1');

}


?>
