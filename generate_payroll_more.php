<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
// Only users who hold the Generate Payroll right may generate: the same live rule as the generate_payroll.php page, strict (if that page has no
// menu row nobody but Global may generate). The page calls this endpoint by AJAX, so a refusal answers JSON; nothing is calculated or written.
if(!cis_admin_page_allowed('generate_payroll.php', true))
{
if(function_exists('insert_log')) insert_log(array(basename(__FILE__),'Generate','Denied',substr('flag '.(int)($_REQUEST['flag'] ?? 0),0,250),$a_user_dt,$a_user_ip,$a_user_os,$a_username));
echo json_encode(array((($_REQUEST['flag'] ?? '')=='1') ? '<tr><td colspan="13" class="text-danger">Not generated: you do not have the Generate Payroll permission.</td></tr>' : 0, 'not_authorized'));
exit;
}
define('CACHE_REFRESH','1');
include_once('staff_attendance.php');
require_once(dirname(__FILE__) . '/payroll_attendance_lib.php');

$flag=$_REQUEST['flag'];
$s_staff=$_REQUEST['s_staff'];
$pmonth=$_REQUEST['pmonth'];
$s_cate=$_REQUEST['s_cate'];
$counter=$_REQUEST['id']+1;

$fresult[0]='';
// Payroll Close: a payroll month marked Completed is never regenerated (flag 1 rewrites the stored staff_payroll_tb snapshot, flag 2 stamps the
// generation on staff_payroll_log). generate_payroll.php only leaves closed months out of its list; this endpoint is what writes, so it refuses
// them itself. The month can be generated again only after it is reopened in Payroll Close.
if(($flag==1 || $flag==2) && $pmonth && is_numeric($pmonth) && cis_payroll_month_closed(date('Y-m-d',$pmonth)))
{
require_once(dirname(__FILE__) . '/leave_lock_lib.php');   // cis_plock_month_label(): the month as Payroll Close shows it
$pclose_msg='Not generated: the payroll of '.cis_plock_month_label(date('Y-m-d',$pmonth)).' is closed (Completed in Payroll Close). Reopen it in Payroll Close to generate it again.';
$fresult[0]=($flag==1) ? '<tr><td colspan="13" class="text-danger">'.htmlspecialchars($pclose_msg, ENT_QUOTES, 'UTF-8').'</td></tr>' : 0;
$fresult[1]='payroll_closed';
if(function_exists('insert_log')) insert_log(array(basename(__FILE__),'Generate','Closed',substr('flag '.(int)$flag.' '.date('Y-m-d',$pmonth).($flag==1 ? ' staff '.(int)$s_staff : ''),0,250),$a_user_dt,$a_user_ip,$a_user_os,$a_username));
}
else if($flag==1 && $s_staff && is_numeric($s_staff) && $pmonth && is_numeric($pmonth))
{
$fresult[0]=cis_payroll_attendance_refresh($s_staff,$pmonth,$counter);

}
else if($flag==2 && $s_cate && $pmonth && is_numeric($pmonth))
{
$payroll_month_ref=date('Y-m-d',$pmonth);
$search_category=explode(',',$s_cate);
// s_cate is the page's Category list: edu_setup_tb ids. A list with any other value is refused as a whole (nothing is stamped) and logged; the values are
// bound as statement parameters, never put into the SQL text.
$bad_cate=null;
foreach($search_category as $c) { $c=trim($c); if($c!=='' && !ctype_digit($c)) { $bad_cate=$c; break; } }
if($bad_cate!==null)
{
if(function_exists('insert_log')) insert_log(array(basename(__FILE__),'Generate','Unsuccessful',substr('flag 2 invalid s_cate: '.preg_replace('#[^0-9A-Za-z_\-,.:/ ]#','?',substr($bad_cate,0,60)),0,250),(string)$a_user_dt,(string)$a_user_ip,(string)$a_user_os,(string)$a_username));
$fresult[0]=0;
$fresult[1]='invalid_input';
}
else
{
$gp_by=(string)$a_username; $gp_dt=(string)$a_user_dt; $gp_ip=(string)$a_user_ip;   // as text, like the quoted literals (a bound PHP null would be SQL NULL)
for($i=0;$i<sizeof($search_category);$i++)
{
$search_category[$i]=trim($search_category[$i]);
if($search_category[$i]!='')
{
  $payroll_types=$search_category[$i];
  $stmt_pcal=mysqli_prepare($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM  staff_payroll_log WHERE del=1 AND payroll_month=? AND payroll_type=?');   // bound as text, as the quoted literals were
  mysqli_stmt_bind_param($stmt_pcal, 'ss', $payroll_month_ref, $payroll_types);
  mysqli_stmt_execute($stmt_pcal);
  $row_pcal=mysqli_fetch_array(mysqli_stmt_get_result($stmt_pcal));
  $pcal_id=$row_pcal['id'];
  if($pcal_id=='')
  {
  $stmt_upd=mysqli_prepare($GLOBALS["__CIS_MYSQLI"], "INSERT INTO staff_payroll_log(payroll_type, payroll_month, generated_by, generated_on, generated_ip, updated_dt, updated_ip, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
  mysqli_stmt_bind_param($stmt_upd, 'ssssssss', $payroll_types, $payroll_month_ref, $gp_by, $gp_dt, $gp_ip, $gp_dt, $gp_ip, $gp_by);
  $result=mysqli_stmt_execute($stmt_upd);
  }
  else
  {
  $stmt_upd=mysqli_prepare($GLOBALS["__CIS_MYSQLI"], "UPDATE staff_payroll_log SET generated_by=?, generated_on=?, generated_ip=?, updated_dt=?, updated_ip=?, updated_by=? WHERE id=?");
  $pcal_id=(string)$pcal_id;
  mysqli_stmt_bind_param($stmt_upd, 'sssssss', $gp_by, $gp_dt, $gp_ip, $gp_dt, $gp_ip, $gp_by, $pcal_id);
  $result=mysqli_stmt_execute($stmt_upd);
  }
}
}
$fresult[0]=1;
}
}
echo json_encode($fresult);





 ?>
