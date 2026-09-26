<?PHP
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
include('config.php'); 
date_default_timezone_set(ADMIN_TIME_ZONE);

$data = json_decode(file_get_contents('php://input'), true);
$fresult=0;
$addflag=0;

foreach($data as $row_key => $row_data)
{ 
$ptid = addslashes($row_data['Value'][0]['Value']);
$t_machine = addslashes($row_data['Value'][1]['Value']); 
$enroll_no = addslashes($row_data['Value'][2]['Value']);  
$e_machine = addslashes($row_data['Value'][3]['Value']);
$v_mode = addslashes($row_data['Value'][4]['Value']);
$punch_dt = addslashes($row_data['Value'][5]['Value']);	
$device_id = addslashes($row_data['Value'][6]['Value']);
$p_dstr=strtotime($punch_dt);

$tbl_name='hostel_att';//.date('Y',$p_dstr).ceil(date('m',$p_dstr)/4); 
/*
if(mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "show tables like '$tbl_name'"))==0){
mysqli_query($GLOBALS["__CIS_MYSQLI"], "CREATE TABLE IF NOT EXISTS `$tbl_name` (
  `id` int(8) NOT NULL AUTO_INCREMENT,
  `ptid` varchar(70) NOT NULL,
  `tktno` varchar(70) NOT NULL,
  `hhmm` varchar(70) NOT NULL,
  `tmmm` varchar(70) NOT NULL,
  `hh_mm` varchar(70) NOT NULL,
  `flag` varchar(70) NOT NULL,
  `p_date` datetime NOT NULL, 
  `sno` int(11) NOT NULL,
  `in_out` varchar(20) NOT NULL,
  PRIMARY KEY (`id`)
) ");
}*/

$sql_string=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO $tbl_name(flag, ptid, hhmm, tktno, in_out, sno, p_date  ) VALUES ('$device_id', '$ptid', '$t_machine', '$enroll_no', '$e_machine', '$v_mode', '$punch_dt'  )");
if($sql_string && $fresult!=2)
$fresult=1; 
else
$fresult=2; 
$addflag=1;
}

if($addflag==1 && $fresult==1)
{
date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_dt=date("Y-m-d H:i:s");
$a_user_ip=$_SERVER['REMOTE_ADDR'];
mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO log_tb(log_page, log_operation, log_status, log_description, log_timestamp, log_ipaddress) VALUES ('cron_hostel', 'Sync', 'Success', '$fresult', '$a_user_dt', '$a_user_ip')");
}

if($fresult==1)
echo 'completed';
else
echo 'error';
/*
 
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

$sql_string="INSERT INTO hostel_att(ptid, tktno, hhmm, tmmm, hh_mm, flag, p_date, sno, in_out) VALUES ('$ptid', '$tktno', '$hhmm', '$tmmm', '$hh_mm', '$flag', '$p_date', '$sno', '$in_out')";
if(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_string) && $fresult!=2)
$fresult=1; 
else
$fresult=2; 
}
}

date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_dt=date("Y-m-d H:i:s");
$a_user_ip=$_SERVER['REMOTE_ADDR'];
mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO log_tb(log_page, log_operation, log_status, log_description, log_timestamp, log_ipaddress) VALUES ('cron_hostel', 'Sync', 'Scuccess', '$fresult', '$a_user_dt', '$a_user_ip')");

echo $fresult;
*/
?>