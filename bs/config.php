<?PHP 
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
require_once __DIR__ . '/../config/container.php';
$cis_db = cis_db_settings('spayroll'); // env DB_HOST/DB_PORT + SPAYROLL_DB* (legacy fallback: config/legacy_defaults.php)
$host=$cis_db['host']; // Host name
$username_db=$cis_db['user']; // Mysql username
$password_db=$cis_db['password']; // Mysql password
$db_name=$cis_db['name']; // Database name
$port_db=$cis_db['port']; // null = mysqli default port (legacy behaviour)
unset($cis_db);
//Connect to server and select database.
($GLOBALS["__CIS_MYSQLI"] = mysqli_connect($host,  $username_db,  $password_db, null, $port_db))or die("cannot connect to server");
mysqli_select_db($GLOBALS["__CIS_MYSQLI"], $db_name)or die("cannot select DB");
?>
