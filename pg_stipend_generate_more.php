<?PHP 
session_start();
if(empty($_SESSION['empusername_login'])){
header("location:logout");
exit;   // stop here: without exit the script went on and returned the page with its data to requests without a session
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
define('CACHE_REFRESH','1');
include_once('student_attendance.php');

$flag=$_REQUEST['flag'];
$s_staff=$_REQUEST['s_staff'];
$pmonth=$_REQUEST['pmonth'];
$s_cate=$_REQUEST['s_cate'];
$counter=$_REQUEST['id']+1;

$fresult[0]='';
if($flag==1 && $s_staff && is_numeric($s_staff) && $pmonth && is_numeric($pmonth))
{
$payroll_month_ref=date('Y-m-d',$pmonth);

$sql_sub="SELECT * FROM student_profile_tb WHERE del=1 AND id='$s_staff' ";
$result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
$attendance_body='';
while(($row_section=mysqli_fetch_array($result_sub))!=false)
{
$s_id=$row_section['id'];
$staff_id=$row_section['register_no'];
$name_title=$row_section['student_title'];
$staff_name=$row_section['student_name'];
$staff_initial=$row_section['student_initial'];
$att_category=$row_section['att_category'];
$joined_date=$row_section['admission_date'];
$releaving_date=$row_section['releaving_date'];
if(trim($name_title))
$name_title.='. ';
$staff_name=$name_title.trim($staff_name.' '.$staff_initial);
$late_permission=getLPTime($att_category);

$current_date=$payroll_month_ref;
if($late_permission['payroll_start']=='')
$late_permission['payroll_start']='01';
$current_day=date('d',strtotime($payroll_month_ref));
if($current_day>=$late_permission['payroll_start'])
{
$cl_month=date('Y-m',strtotime($current_date)).'-'.$late_permission['payroll_start'];
$cl_month=date('Y-m-d',strtotime($cl_month));
$cl_month_last=date('Y-m-d',strtotime($cl_month." +1 month -1 day"));
}
else {
$cl_month=date('Y-m',strtotime($current_date." -1 month")).'-'.$late_permission['payroll_start'];
$cl_month=date('Y-m-d',strtotime($cl_month));
$cl_month_last=date('Y-m-d',strtotime($cl_month." +1 month -1 day"));
}


$att_from_date=strtotime($cl_month);
$att_to_date=strtotime($cl_month_last);
if($late_permission['o']['day_type']!=1)
$lop_list=calDefaulterPending($s_id,$staff_id,$late_permission,$cl_month,$cl_month_last,1);


$attendance_body.='
<tr>
<td>'.($counter).'</td>
<td>'.$staff_id.'</td>
<td nowrap>'.$staff_name.'</td>
<td nowrap>'.date('d-m-Y',$att_from_date).' to '.date('d-m-Y',$att_to_date).'</td>';
$att_stmt_fdate=date('Y-m-d',$att_from_date);
$att_stmt_tdate=date('Y-m-d',$att_to_date);
$total_att_no_of_days=0;
$total_att_working_days=0;
$total_att_present=0;
$total_att_leave=0;
$total_att_absent=0;
$total_att_permission=0;
$total_att_late=0;
$total_att_cl=0;
$total_att_el=0;
$total_att_od=0;
$final_att_statement=array();


$att_current_date=date('Y-m-d',$att_from_date);
for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
{
$att_current_date=date('Y-m-d',$m);
$attendance_status1=getPGAttendance($s_id,$staff_id,$att_current_date,$row_btch,$late_permission);


if(($joined_date=='0000-00-00' || strtotime($joined_date)<=$m) && ($releaving_date=='0000-00-00' || strtotime($releaving_date)>=$m))
{
if(strtolower($attendance_status1['s'])=='h')
{
$attendance_status1['m']="h";
$attendance_status1['e']="h";
}
$attendance_status=modifiedAttendance($s_id,$staff_id,$att_current_date,$row_btch,$late_permission,$attendance_status1,1);

if(in_array($m,$lop_list['m'])==true && in_array($m,$lop_list['e'])==true)
 $attendance_status['msinfo']='Ab';
else if(in_array($m,$lop_list['m'])==true)
 $attendance_status['msinfo']='<span style="FN:Ab';
else if(in_array($m,$lop_list['e'])==true)
 $attendance_status['msinfo']='AN:Ab';

$total_att_no_of_days++;

    $acmd='';
    if($attendance_status['m']=='la' || $attendance_status['m']=='pe' || $attendance_status['e']=='la' || $attendance_status['e']=='pe')
    {
      if($attendance_status['m']==$attendance_status['e'])
      $acmd.=ucwords($attendance_status['m']).", ";
      else
      {
      if($attendance_status['m']=='la' || $attendance_status['m']=='pe')
      $acmd.="F:".ucwords($attendance_status['m']).",";
      if($attendance_status['e']=='la' || $attendance_status['e']=='pe')
      $acmd.="A:".ucwords($attendance_status['e']).",";
      }
      $acmd=substr($acmd,0,-1);
    }
    if($attendance_status['msinfo'])
    $acmd=$attendance_status['msinfo'];




    if($attendance_status['m']=='la')  $total_att_late++;
    if($attendance_status['m']=='pe') $total_att_permission++;
    if($attendance_status['m']=='a')   $total_att_absent+=0.5;
    else if($attendance_status['m']=='le' && $attendance_status['attopt']['m']=='cl')
    $total_att_cl+=0.5;
    else if($attendance_status['m']=='le' && $attendance_status['attopt']['m']=='el')
    $total_att_el+=0.5;
    else if($attendance_status['m']=='p' && $attendance_status['attopt']['m']=='od')
    $total_att_od+=0.5;
    else if($attendance_status['m']!='h' && $attendance_status['m'])
    $total_att_present+=0.5;

    if(strtolower($attendance_status['m'])!='h')
        $total_att_working_days+=0.5;



    if($attendance_status['e']=='la')  $total_att_late++;
    if($attendance_status['e']=='pe') $total_att_permission++;
    if($attendance_status['e']=='a') $total_att_absent+=0.5;
    else if($attendance_status['e']=='le' && $attendance_status['attopt']['e']=='cl')
    $total_att_cl+=0.5;
    else if($attendance_status['e']=='le' && $attendance_status['attopt']['e']=='el')
    $total_att_el+=0.5;
    else if($attendance_status['e']=='p' && $attendance_status['attopt']['e']=='od')
    $total_att_od+=0.5;
    else if($attendance_status['e']!='h' && $attendance_status['e'])
    $total_att_present+=0.5;
    if(strtolower($attendance_status['e'])!='h')
        $total_att_working_days+=0.5;



    $att_status=call_attendance_flag($attendance_status['m'],$attendance_status['e']);

    $total_att_permission+=$attendance_status['pe'];

    $abg='';
    if($att_status=='-' && strtolower($attendance_status['s'])=='h' )
    {
      $att_status='H';
      $abg=' bgcolor="#F8BBCA" ';
    }
    else if(strtolower($att_status)=='h')
    {
      $att_status='H';
      $abg=' bgcolor="#F8BBCA" ';
    }

}

}
$b_minimum_late=$late_permission['o']['minimum_late'];
$b_l_lop=$late_permission['o']['l_lop'];
$b_late_deduct=$late_permission['o']['late_deduct'];
$b_l_lop_type=$late_permission['o']['l_lop_type'];
$b_minimum_permission=$late_permission['o']['minimum_permission'];
$b_p_lop=$late_permission['o']['p_lop'];
$b_p_lop_type=$late_permission['o']['p_lop_type'];
$b_p_lop_type=$late_permission['o']['p_lop_type'];
$scheduled_working_days=$total_att_no_of_days;
if($late_permission['o']['day_type']==1)
$scheduled_working_days=$late_permission['o']['day_count'];
    
$monthly_lop=$total_att_absent;
$monthly_permission=$total_att_permission;
if($b_minimum_late!=0 && $total_att_late>$b_minimum_late)
{
$total_late=$total_att_late-$b_minimum_late;
$monthly_late_count=0;
if($b_l_lop_type=='each')
$monthly_late_count=floor($total_late/$b_minimum_late);
else
$monthly_late_count=$total_late;

$monthly_late_count=($monthly_late_count*$b_l_lop);
if($b_late_deduct=='permission')
$monthly_permission+=$monthly_late_count;
else
$monthly_lop+=$monthly_late_count;
}

if($b_minimum_permission!=0 && $monthly_permission>$b_minimum_permission)
{
$total_permission=$monthly_permission-$b_minimum_permission;
if($b_p_lop_type=='each')
$monthly_permission_count=floor($total_permission/$b_minimum_permission);
else
$monthly_permission_count=$total_permission;
$monthly_lop+=($monthly_permission_count*$b_p_lop);
}


$per_attend='0';
if($total_att_working_days>0)
$per_attend=round(($total_att_present/$total_att_working_days)*100);

///////////////////Get Remaining CL EL OD/////////////////////
$att_current_date=date('Y-m-d',$att_from_date);
//$available_leave=getAvailableLeave($s_id, $att_current_date, $late_permission);
$available_cl=$available_leave['a_cl'];
$available_el=$available_leave['a_el'];
$available_od=$available_leave['a_od'];

$m_total_cl=$available_leave['m_cl'];
$m_total_el=$available_leave['m_el'];
$m_total_od=$available_leave['m_od'];
$available_cl1=$available_cl;
if($available_cl!='Unlimited' && $available_cl>0)
{
$available_cl1=$available_cl-$m_total_cl;
if($available_cl1<0)
$available_cl1=0;
}


$final_att_statement['total_days']=$total_att_no_of_days;
$final_att_statement['working_days']=$total_att_working_days;
$final_att_statement['present_days']=$total_att_present;
$final_att_statement['leave_days']=$total_att_leave;
$final_att_statement['absent_days']=$total_att_absent;
$final_att_statement['late_days']=$total_att_late;
$final_att_statement['permission_days']=$total_att_permission;
$final_att_statement['lop_days']=$monthly_lop;
$final_att_statement['att_present']=$per_attend;
$final_att_statement['tot_cl']=$total_att_cl;
$final_att_statement['tot_el']=$total_att_el;
$final_att_statement['tot_od']=$total_att_od;
$final_att_statement['ava_cl']=$available_cl1;
$final_att_statement['ava_el']=$available_el;
$final_att_statement['ava_od']=$available_od;

$att_stmt_data = json_encode($final_att_statement, true);
$att_stmt_data = addslashes($att_stmt_data);

$attendance_body.='
<td>'.$total_att_no_of_days.'</td>
<td>'.$total_att_working_days.'</td>
<td>'.$total_att_present.'</td>
<td>'.$total_att_leave.'</td>
<td>'.$total_att_absent.'</td>
<td>'.$total_att_late.'</td>
<td>'.$total_att_permission.'</td>
<td>'.$monthly_lop.'</td>
<td>'.$per_attend.'</td>
</tr>';
$counter++;
$sql_pcal='SELECT * FROM  pg_stipend_payroll_tb WHERE del=1 AND staff_id="'.$s_id.'" AND payroll_month="'.$payroll_month_ref.'"';
$result_pcal=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_pcal);
$row_pcal=mysqli_fetch_array($result_pcal);
$pcal_id=$row_pcal['id'];
if($pcal_id=='')
{
mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO pg_stipend_payroll_tb(staff_id, payroll_month, total_days, scheduled_days, working_days, a_present, a_late, a_permission, a_leave, a_absent, a_llp, p_from_date, p_to_date, att_statement, created_dt, created_ip, created_by) VALUES ('$s_id', '$payroll_month_ref', '$total_att_no_of_days', '$scheduled_working_days', '$total_att_working_days', '$total_att_present', '$total_att_late', '$total_att_permission', '$total_att_leave', '$total_att_absent', '$monthly_lop', '$att_stmt_fdate', '$att_stmt_tdate',  '$att_stmt_data', '$a_user_dt', '$a_user_ip', '$a_username')");
}
else
{
mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE pg_stipend_payroll_tb SET
total_days='".$total_att_no_of_days."',
scheduled_days='".$scheduled_working_days."',
working_days='".$total_att_working_days."',
a_present='".$total_att_present."',
a_late='".$total_att_late."',
a_permission='".$total_att_permission."',
a_leave='".$total_att_leave."',
a_absent='".$total_att_absent."',
a_llp='".$monthly_lop."',
p_from_date='".$att_stmt_fdate."',
p_to_date='".$att_stmt_tdate."',
att_statement='".$att_stmt_data."',
updated_dt='".$a_user_dt."',
updated_ip='".$a_user_ip."',
updated_by='".$a_username."'
WHERE id='".$pcal_id."'");
}
}


$fresult[0]=$attendance_body;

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
  $sql_pcal='SELECT * FROM  pg_stipend_payroll_log WHERE del=1 AND payroll_month="'.$payroll_month_ref.'" AND payroll_type="'.$payroll_types.'"';
  $result_pcal=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_pcal);
  $row_pcal=mysqli_fetch_array($result_pcal);
  $pcal_id=$row_pcal['id'];
  if($pcal_id=='')
  {
  $update_query="INSERT INTO pg_stipend_payroll_log(payroll_type, payroll_month, generated_by, generated_on, generated_ip, updated_dt, updated_ip, updated_by) VALUES ('$payroll_types', '$payroll_month_ref', '$a_username', '$a_user_dt', '$a_user_ip', '$a_user_dt', '$a_user_ip', '$a_username')";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $update_query);
  }
  else
  {
  $update_query="UPDATE pg_stipend_payroll_log SET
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
