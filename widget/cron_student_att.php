<?PHP
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
include('config.php');
$att_id=$_REQUEST['id'];
$attendance=$_REQUEST['attendance'];
$fresult=0;
if($att_id==md5(APDCHINITIAL_SERVERHANDSHAKE))
{
foreach($attendance as $rowid => $row )
{ 
$ptid = addslashes($row['ptid']);
$tktno = addslashes($row['tktno']); 
$hhmm = addslashes($row['hhmm']);  
$tmmm = addslashes($row['tmmm']);
$hh_mm = addslashes($row['hh_mm']);
$flag = addslashes($row['flag']);	
$p_date = addslashes($row['p_date']);  
$sno = addslashes($row['sno']);
$in_out = addslashes($row['in_out']);

$sql_string="INSERT INTO student_punchtime(ptid, tktno, hhmm, tmmm, hh_mm, flag, p_date, sno, in_out) VALUES ('$ptid', '$tktno', '$hhmm', '$tmmm', '$hh_mm', '$flag', '$p_date', '$sno', '$in_out')";
if(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_string) && $fresult!=2)
$fresult=1; 
else
$fresult=2; 
}
}
if($fresult==1){
date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_dt=date("Y-m-d H:i:s");
$a_user_ip=$_SERVER['REMOTE_ADDR'];
mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO log_tb(log_page, log_operation, log_status, log_description, log_timestamp, log_ipaddress) VALUES ('cron_student', 'Sync', 'Succcess', '$fresult', '$a_user_dt', '$a_user_ip')");
}
echo $fresult;

?>