<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
define('CACHE_REFRESH','1');
include_once('staff_attendance.php');
require_once(dirname(__FILE__) . '/payroll_attendance_lib.php');

$flag=$_REQUEST['flag'];
$s_staff=$_REQUEST['s_staff'];
$pmonth=$_REQUEST['pmonth'];
$s_cate=$_REQUEST['s_cate'];
$counter=$_REQUEST['id']+1;

$fresult[0]='';
if($flag==1 && $s_staff && is_numeric($s_staff) && $pmonth && is_numeric($pmonth))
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
