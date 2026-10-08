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
for($i=0;$i<sizeof($search_category);$i++)
{
$search_category[$i]=trim($search_category[$i]);
if($search_category[$i]!='')
{
  $payroll_types=$search_category[$i];
  $sql_pcal='SELECT * FROM  staff_payroll_log WHERE del=1 AND payroll_month="'.$payroll_month_ref.'" AND payroll_type="'.$payroll_types.'"';
  $result_pcal=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_pcal);
  $row_pcal=mysqli_fetch_array($result_pcal);
  $pcal_id=$row_pcal['id'];
  if($pcal_id=='')
  {
  $update_query="INSERT INTO staff_payroll_log(payroll_type, payroll_month, generated_by, generated_on, generated_ip, updated_dt, updated_ip, updated_by) VALUES ('$payroll_types', '$payroll_month_ref', '$a_username', '$a_user_dt', '$a_user_ip', '$a_user_dt', '$a_user_ip', '$a_username')";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $update_query);
  }
  else
  {
  $update_query="UPDATE staff_payroll_log SET
  generated_by='".$a_username."',
  generated_on='".$a_user_dt."',
  generated_ip='".$a_user_ip."',
  updated_dt='".$a_user_dt."',
  updated_ip='".$a_user_ip."',
  updated_by='".$a_username."'
  WHERE id='".$pcal_id."'";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $update_query);
  }
}
}
$fresult[0]=1;
}
echo json_encode($fresult);





 ?>
