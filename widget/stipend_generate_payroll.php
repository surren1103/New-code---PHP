<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;   // stop here: without exit the page went on and ran its queries for requests without a session
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
/*
 * RETIRED: the widget/ copy of the stipend payroll generation page. widget/ is a separate legacy copy of the application, not linked from the main application
 * or its menus; the stipend payroll is generated from the main application's stipend_generate_payroll.php. This copy checked no permission and built its SQL
 * from the form (categories, register numbers); its generator (widget/stipend_generate_payroll_more.php) is retired. Every request is refused and logged,
 * then sent to the welcome page; nothing else is read or written. The previous code is in the git history.
 */
if(function_exists('insert_log')) insert_log(array('stipend_generate_payroll.php',($_SERVER['REQUEST_METHOD']=='POST') ? 'Generate' : 'View','Denied','retired page (widget/ copy)',(string)$a_user_dt,(string)$a_user_ip,(string)$a_user_os,(string)$a_username));
header("location:welcome.php");
exit;
 ?>
