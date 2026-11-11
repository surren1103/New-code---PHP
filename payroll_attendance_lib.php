<?PHP
/*
 * Payroll attendance snapshot: the per-employee, per-payroll-month attendance counts stored in staff_payroll_tb
 * (a_present, a_late, a_permission, a_leave, a_absent, a_llp, total/scheduled/working days, p_from_date, p_to_date, att_statement).
 * The salary statement, payroll reports and payslip PDFs read this snapshot; the Staff Portal / calendar / mobile API do NOT, they call
 * getAttendance() live on every request.
 *
 *   cis_payroll_attendance_refresh()        the original calculation of generate_payroll_more.php (flag=1), moved here unchanged so that the
 *                                           payroll generator and the transport-attendance save use the SAME code.
 *   cis_payroll_month_ref_for_date()        the payroll month (staff_payroll_tb.payroll_month) whose period contains a date.
 *   cis_transport_refresh_payroll_snapshot()  re-runs the calculation for the staff/month affected by a changed transport time. Only an
 *                                           already generated snapshot of a payroll month that is not closed is refreshed; nothing is created.
 * Requires staff_attendance.php (getAttendance, modifiedAttendance, calDefaulterPending, getAvailableLeave, cis_cl_balance, getLPTime) and widget.php ($a_user_*).
 */

if (!function_exists('cis_payroll_attendance_refresh'))
{
/* One employee ($s_staff = staff_profile_tb.id) for one payroll month ($pmonth = timestamp of staff_payroll_tb.payroll_month). Returns the
 * <td> cells shown by the generator screen; writes/updates the staff_payroll_tb snapshot. */
function cis_payroll_attendance_refresh($s_staff,$pmonth,$counter=1)
{
global $a_user_dt,$a_user_ip,$a_username;
$payroll_month_ref=date('Y-m-d',$pmonth);

$sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND id='$s_staff' ";
$result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
$attendance_body='';
while(($row_section=mysqli_fetch_array($result_sub))!=false)
{
$s_id=$row_section['id'];
$staff_id=$row_section['staff_id'];
$name_title=$row_section['staff_title'];
$staff_name=$row_section['staff_name'];
$staff_initial=$row_section['staff_initial'];
$att_category=$row_section['att_category'];
$joined_date=$row_section['joined_date'];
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
$attendance_status1=getAttendance($s_id,$staff_id,$att_current_date,$late_permission);
$total_att_no_of_days++;

if(($joined_date=='0000-00-00' || strtotime($joined_date)<=$m) && ($releaving_date=='0000-00-00' || strtotime($releaving_date)>=$m))
{
if(strtolower($attendance_status1['s'])=='h')
{
$attendance_status1['m']="h";
$attendance_status1['e']="h";
}
$attendance_status=modifiedAttendance($s_id,$staff_id,$att_current_date,$late_permission,$attendance_status1,1);

if(in_array($m,$lop_list['m']?? [])==true && in_array($m,$lop_list['e']?? [])==true)
 $attendance_status['msinfo']='Ab';
else if(in_array($m,$lop_list['m']?? [])==true)
 $attendance_status['msinfo']='<span style="FN:Ab';
else if(in_array($m,$lop_list['e']?? [])==true)
 $attendance_status['msinfo']='AN:Ab';

if(in_array($m,$lop_list['m']?? [])==true)
{
  $attendance_status['m']='a';
  $total_att_absent+=0.5;
  $total_att_working_days+=0.5;
}
else {
if($attendance_status['m']=='p') $total_att_present+=0.5;
if($attendance_status['m']=='le'){ $total_att_leave+=0.5; $total_att_present+=0.5;}
if($attendance_status['m']=='a') $total_att_absent+=0.5;
if($attendance_status['m']=='la'){ $total_att_late++; $total_att_present+=0.5;}
if($attendance_status['m']=='pe'){ $total_att_permission++; $total_att_present+=0.5;}

if($attendance_status['m']=='le' && $attendance_status['attopt']['m']=='cl')
$total_att_cl+=0.5;
else if($attendance_status['m']=='le' && $attendance_status['attopt']['m']=='el')
$total_att_el+=0.5;
else if($attendance_status['m']=='p' && $attendance_status['attopt']['m']=='od')
$total_att_od+=0.5;

if(strtolower($attendance_status['m'])!='h')
$total_att_working_days+=0.5;
}

if(in_array($m,$lop_list['e']?? [])==true)
{
  $attendance_status['e']='a';
  $total_att_absent+=0.5;
  $total_att_working_days+=0.5;
}
else {
if($attendance_status['e']=='p') $total_att_present+=0.5;
if($attendance_status['e']=='le'){ $total_att_leave+=0.5; $total_att_present+=0.5;}
if($attendance_status['e']=='a') $total_att_absent+=0.5;
if($attendance_status['e']=='la'){ $total_att_late++; $total_att_present+=0.5;}
if($attendance_status['e']=='pe'){ $total_att_permission++; $total_att_present+=0.5;}
if($attendance_status['e']=='le' && $attendance_status['attopt']['e']=='cl')
$total_att_cl+=0.5;
else if($attendance_status['e']=='le' && $attendance_status['attopt']['e']=='el')
$total_att_el+=0.5;
else if($attendance_status['e']=='p' && $attendance_status['attopt']['e']=='od')
$total_att_od+=0.5;

if(strtolower($attendance_status['e'])!='h')
$total_att_working_days+=0.5;
}

$total_att_permission+=$attendance_status['pe'];
  $att_status=call_attendance_flag($attendance_status['m'],$attendance_status['e']);
  $acmd=$attendance_status['msinfo'];
  $abg='';
  if($att_status=='-' && strtolower($attendance_status['s'])=='h' )
  {
    $att_status='H';
  }
  else if(strtolower($att_status)=='h')
  {
    $att_status='H';
  }
  $final_att_statement['att'][$att_current_date]=$att_status;
  $final_att_statement['cmd'][$att_current_date]=$acmd;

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
$cl_bal=cis_cl_balance($s_id, $att_current_date, $late_permission);
$available_leave=$cl_bal['leave'];
$available_cl=$available_leave['a_cl'];
$available_el=$available_leave['a_el'];
$available_od=$available_leave['a_od'];

$m_total_cl=$available_leave['m_cl'];
$m_total_el=$available_leave['m_el'];
$m_total_od=$available_leave['m_od'];
// payslip CL = the balance at the end of this payroll month. getAvailableLeave() already deducts this month's CL; it was subtracted a second
// time here (available - this month's CL).
$available_cl1=$cl_bal['available'];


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
$sql_pcal='SELECT * FROM  staff_payroll_tb WHERE del=1 AND staff_id="'.$s_id.'" AND payroll_month="'.$payroll_month_ref.'"';
$result_pcal=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_pcal);
$row_pcal=mysqli_fetch_array($result_pcal);
$pcal_id=$row_pcal['id'];
if($pcal_id=='')
{
mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO staff_payroll_tb(staff_id, payroll_month, total_days, scheduled_days, working_days, a_present, a_late, a_permission, a_leave, a_absent, a_llp, p_from_date, p_to_date, att_statement, created_dt, created_ip, created_by) VALUES ('$s_id', '$payroll_month_ref', '$total_att_no_of_days', '$scheduled_working_days', '$total_att_working_days', '$total_att_present', '$total_att_late', '$total_att_permission', '$total_att_leave', '$total_att_absent', '$monthly_lop', '$att_stmt_fdate', '$att_stmt_tdate',  '$att_stmt_data', '$a_user_dt', '$a_user_ip', '$a_username')");
}
else
{
mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE staff_payroll_tb SET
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


return $attendance_body;
}
}

if (!function_exists('cis_payroll_month_ref_for_date'))
{
/* The payroll month (first day, as stored in staff_payroll_tb.payroll_month) whose period contains $date for a policy starting on $payroll_start.
 * Same convention as cis_payroll_attendance_refresh(): start 01 -> the calendar month; otherwise the period start..start-1 is named after the month it ends in. */
function cis_payroll_month_ref_for_date($date,$payroll_start)
{
	$ps=(int)$payroll_start;
	if($ps<1) $ps=1;
	$t=strtotime($date);
	$first=date('Y-m-01',$t);
	if($ps>1 && (int)date('d',$t)>=$ps)
		return date('Y-m-d',strtotime($first.' +1 month'));
	return $first;
}
}

if (!function_exists('cis_payroll_month_closed'))
{
/* Payroll Close: is the 'Salary' payroll of payroll month $ref (its first day) marked Completed (staff_payroll_log.payroll_complete=1)?
 * A failed lookup counts as closed (nothing is regenerated when the state cannot be read). */
function cis_payroll_month_closed($ref)
{
	$ref=date('Y-m-d',strtotime($ref));
	$r=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT id FROM staff_payroll_log WHERE del=1 AND payroll_type='Salary' AND payroll_month='$ref' AND payroll_complete=1");
	if(!$r) return true;
	return mysqli_num_rows($r)>0;
}
}

if (!function_exists('cis_transport_refresh_payroll_snapshot'))
{
/*
 * $date: the attendance date whose transport time changed; $staff_codes: staff_profile_tb.staff_id values whose transport time/assignment changed.
 * For each of them the payroll snapshot of the payroll month containing $date is recalculated (only that employee and that month - never other
 * employees or months), but only when the snapshot already exists and the 'Salary' payroll of that month is not closed (payroll_complete=1).
 * Returns array('refreshed'=>[code..], 'skipped'=>[code=>reason], 'errors'=>[code=>message]); never throws.
 */
function cis_transport_refresh_payroll_snapshot($date,$staff_codes)
{
	$out=array('refreshed'=>array(),'skipped'=>array(),'errors'=>array());
	if(!function_exists('getAttendance')) require_once(dirname(__FILE__) . '/staff_attendance.php');
	$db=$GLOBALS["__CIS_MYSQLI"];
	if(function_exists('set_time_limit')) @set_time_limit(120);
	foreach(array_values(array_unique($staff_codes)) as $code)
	{
		if($code==='') continue;
		try
		{
			$row=mysqli_fetch_array(mysqli_query($db,"SELECT id, att_category FROM staff_profile_tb WHERE del=1 AND staff_id='".mysqli_real_escape_string($db,(string)$code)."' LIMIT 1"));
			if(!$row) { $out['skipped'][$code]='staff not found'; continue; }
			$sid=(int)$row[0];
			$lp=getLPTime($row[1]);
			$ref=cis_payroll_month_ref_for_date($date,$lp['payroll_start']);
			$have=mysqli_num_rows(mysqli_query($db,"SELECT id FROM staff_payroll_tb WHERE del=1 AND staff_id='$sid' AND payroll_month='$ref'"));
			if($have==0) { $out['skipped'][$code]='payroll not generated for '.$ref; continue; }
			$closed=mysqli_num_rows(mysqli_query($db,"SELECT id FROM staff_payroll_log WHERE del=1 AND payroll_type='Salary' AND payroll_month='$ref' AND payroll_complete=1"));
			if($closed>0) { $out['skipped'][$code]='payroll '.$ref.' is closed'; continue; }
			cis_payroll_attendance_refresh($sid,strtotime($ref));
			$out['refreshed'][]=$code;
		}
		catch(Throwable $e)
		{
			$out['errors'][$code]=$e->getMessage();
		}
	}
	return $out;
}
}
