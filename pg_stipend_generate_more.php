<?PHP
session_start();
if(empty($_SESSION['empusername_login'])){
header("location:logout");
exit;   // stop here: without exit the script went on and returned the page with its data to requests without a session
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
/*
 * RETIRED: the PG stipend generator (flag 1 = one student's month into pg_stipend_payroll_tb, flag 2 = the category stamp in pg_stipend_payroll_log).
 * Its page (pg_stipend_generate.php) is not part of this application, its menu rows (PG Stipend: pg_stipend_setup / generate / salary / cheque) are deleted and
 * nobody holds a right on them, nothing in the application calls this endpoint and nothing reads the two tables it wrote (last written 2022-10-16). It took
 * the request of any logged-in administrator - no permission check - and built its SQL from the request (s_cate).
 * Every generation request is now refused and logged; nothing is read or written. The stored rows stay as they are; the previous code is in the git history.
 */
$flag=$_REQUEST['flag'] ?? '';
if($flag==1 || $flag==2)
{
if(function_exists('insert_log')) insert_log(array('pg_stipend_generate_more.php','Generate','Denied','flag '.(is_string($flag) ? (int)$flag : 0).' (retired endpoint)',(string)$a_user_dt,(string)$a_user_ip,(string)$a_user_os,(string)$a_username));
echo json_encode(array(($flag==1) ? '<tr><td colspan="13" class="text-danger">Not generated: this stipend generator is retired.</td></tr>' : 0,'retired'));
exit;
}
echo json_encode(array(''));   // any other request: the answer it always gave (nothing to do)
 ?>
