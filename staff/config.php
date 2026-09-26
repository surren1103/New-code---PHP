<?PHP
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
require_once __DIR__ . '/../config/container.php';
$cis_db = cis_db_settings('staff'); // env DB_* (legacy fallback: config/legacy_defaults.php)
$host = $cis_db['host'];          // Host name (use IP, not "localhost")
$username_db = $cis_db['user'];   // Mysql username
$password_db = $cis_db['password']; // Mysql password
$db_name = $cis_db['name'];       // Database name
$port_db = $cis_db['port'];       // MySQL port (legacy XAMPP value 3309)
unset($cis_db);

$GLOBALS["__CIS_MYSQLI"] = mysqli_connect($host, $username_db, $password_db, $db_name, $port_db)
    or die("cannot connect to server");

/*mysqli_connect($host, $username_db, $password_db)or die("cannot connect to server");
mysqli_select_db($db_name)or die("cannot select DB");*/

$query_time_zone="SELECT * FROM basic_setup_tb Where del = 1" ;
$result_time_zone=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_time_zone);
if($result_time_zone)
{
$rows_time_zone = mysqli_fetch_array($result_time_zone);
$bs_time_zone = $rows_time_zone['time_zone'];
$bs_site_url = cis_site_url($rows_time_zone['site_url']); // APP_BASE_URL overrides when set
$bs_institution_name = $rows_time_zone['institution_name'];
$bs_institution_name_2 = $rows_time_zone['institution_name_2'];
$bs_instution_address   = $rows_time_zone['instution_address']; 
$bs_institution_short_name = $rows_time_zone['institution_short_name'];
$bs_c_email_id= $rows_time_zone['instution_email'];
$bs_c_logo_url= $rows_time_zone['institution_logo'];
$bs_logo_c_name=stripslashes($bs_logo_c_name);

mysqli_query($GLOBALS["__CIS_MYSQLI"], "SET SESSION group_concat_max_len = 1000000");
}
define('ADMIN_PATH',cis_site_url($bs_site_url));
define('ADMIN_TITLE',$bs_institution_short_name);
define('ADMIN_LARGE_TITLE',trim($bs_institution_name.' '.$bs_institution_name_2));
define('ADMIN_EMAIL',$bs_c_email_id);
define('ADMIN_TIME_ZONE',$bs_time_zone);
define('ADMIN_IMAGE',$bs_c_logo_url);
define('ATT_EOS',2016);
define('IDCARD_YEAR','RIT');
define('IDCARD_LEN','4');
define('ADMIN_TITLE1',$bs_institution_name);
define('ADMIN_TITLE2',$bs_institution_name_2);
define('ADMIN_ADDRESS',$bs_instution_address);

?>
