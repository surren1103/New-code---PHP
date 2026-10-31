<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;   // stop here: without exit the script went on and wrote PG stipend payroll rows for requests without a session
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
/*
 * RETIRED: the widget/ copy of the PG stipend generator (retired in the main application as well: pg_stipend_generate_more.php). widget/ is a separate
 * legacy copy of the application, not linked from the main application or its menus; this copy had no permission check and built its SQL from the request.
 * Every generation request is refused and logged; nothing is read or written. The previous code is in the git history.
 */
$flag=$_REQUEST['flag'] ?? '';
if($flag==1 || $flag==2)
{
if(function_exists('insert_log')) insert_log(array('pg_stipend_generate_more.php','Generate','Denied','flag '.(is_string($flag) ? (int)$flag : 0).' (retired endpoint, widget/ copy)',(string)$a_user_dt,(string)$a_user_ip,(string)$a_user_os,(string)$a_username));
echo json_encode(array(($flag==1) ? '<tr><td colspan="13" class="text-danger">Not generated: this stipend generator is retired.</td></tr>' : 0,'retired'));
exit;
}
echo json_encode(array(''));   // any other request: the answer it always gave (nothing to do)
 ?>
