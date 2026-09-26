<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);


define('SALARY_ADVANCE',"RITAD");
define('SALARY_ARREAR',"RITAR");
define('LEAVE_REQ',"LR");
define('DEFAULTER_REQ',"DR");
define('PERMISSION_REQ',"PR");
define('SECURITY_DEPOSIT',"RITSD");

?>
