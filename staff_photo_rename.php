<?PHP
include('config.php');
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
$sql_stu="SELECT * FROM staff_profile_tb WHERE del=1 ";
$result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_stu);
while(($row_stu=mysqli_fetch_array($result_stu))!=false)
{
  $u_staff_id=$row_stu['staff_id'];
  $u_device_id=$row_stu['device_id'];
  $file1="files/staff_idcard/".strtoupper(strtolower($u_staff_id)).".png";
	$file2="files/staff_idcard/".strtoupper(strtolower($u_device_id)).".png";
  if(file_exists($file1))
  rename($file1, $file2);
}

?>
