<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
if($_SERVER['REQUEST_METHOD']=="GET")
{
$flag=$_GET['flag'];
if($flag==1)
{
$s_id=addslashes($_GET['id']);
$fdate=addslashes($_GET['fdate']);
$form_data='';
if($s_id)
{
$search_string=" AND job_category='$s_id' ";
if($fdate)
$search_string.=" AND (releaving_date>'".date('Y-m-d',strtotime($fdate))."' OR releaving_date='0000-00-00') ";
else
$search_string.=" AND (releaving_date>DATE(NOW()) OR releaving_date='0000-00-00') ";

$sql_search="SELECT * FROM staff_profile_tb WHERE del=1 $search_string ORDER BY staff_name ASC,  staff_initial ASC";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
while(($row_search=mysqli_fetch_array($result_search))!=false)
{
$st_id=$row_search['id'];
$staff_id=$row_search['staff_id'];
$staff_name=$row_search['staff_name'];
$staff_initial=$row_search['staff_initial'];
$staff_title=$row_search['staff_title'];

$st_id=stripslashes($st_id);
$staff_id=stripslashes($staff_id);
$staff_name=stripslashes($staff_name);
$staff_initial=stripslashes($staff_initial);
$staff_title=stripslashes($staff_title);
$staff_name=$staff_id.' | '.trim($staff_title.' '.$staff_name.' '.$staff_initial);
$form_data.='<option value="'.$st_id.'">'.$staff_name.'</option>';
}
}
echo $form_data;
}
}




?>
