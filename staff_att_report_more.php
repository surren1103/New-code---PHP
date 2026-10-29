<?PHP 
session_start();
if(empty($_SESSION['empusername_login'])){
header("location:logout");
exit;   // stop here: without exit the script went on and sent the report to requests without a session
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate('staff_att_report.php');   // AJAX endpoint of that report page: same menu permission, checked before any report query (the gate exits when denied)
// One employee per AJAX request: the batched getAttendance() prefetch is built per request and would be rebuilt for every employee (measured slower), so this endpoint uses
// the original per-employee path whatever CIS_BATCH_ATTENDANCE says. Request-scoped: staff_attendance.php only defines the constant when it is not defined yet, and nothing
// above (widget.php, config, log) includes it. If the constant were already defined, this is skipped and the existing mode applies.
if (!defined('CIS_BATCH_ATTENDANCE')) define('CIS_BATCH_ATTENDANCE', 0);
include_once('staff_attendance.php');
cis_att_time_prefetch(true);   // one employee per request: read this employee's staff_att_time rows once instead of once per day (see staff_attendance.php)

$flag=$_REQUEST['flag'];
$s_staff=$_REQUEST['s_staff'];
$fmonth=$_REQUEST['fmonth'];
$tmonth=$_REQUEST['tmonth'];
$rtype=$_REQUEST['rtype'];
$counter=$_REQUEST['id'];

$fresult[0]='';
if($flag==1 && $s_staff && is_numeric($s_staff) && $fmonth && is_numeric($fmonth) && $tmonth && is_numeric($tmonth) && $rtype)
{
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
$releaving_date=$row_section['releaving_date'];
$joined_date=$row_section['joined_date'];
if(trim($name_title))
$name_title.='. ';
$staff_name=$name_title.trim($staff_name.' '.$staff_initial);
$late_permission=getLPTime($att_category);

$from_date_str=$att_from_date=($fmonth);
$to_date_str=$att_to_date=($tmonth);
$report_type=$rtype;



$attendance_body.='
<tr>
<td>'.($counter).'</td>
<td>'.$staff_id.'</td>
<td nowrap>'.$staff_name.'</td>';
$total_att_no_of_days=0;
$total_att_working_days=0;
$total_att_present=0;
$total_att_cl=0;
$total_att_el=0;
$total_att_od=0;
$total_att_absent=0;
$total_att_permission=0;
$total_att_late=0;
$lop_list=array();
// Unapplied absence runs are overlaid only for day-wise policies, as payroll (payroll_attendance_lib.php), both calendars and the teaching endpoint do.
if($late_permission['o']['day_type']!=1)
$lop_list=calDefaulterPending($s_id,$staff_id,$late_permission,date('Y-m-d',$from_date_str),date('Y-m-d',$to_date_str),1);
if($report_type=='Overall')
{
  // One cell per calendar month, from the month of the start date to the month of the end date (the same months the page header draws).
  // The first and last month are clipped to the selected dates, e.g. 26-09-2026 to 25-10-2026 -> 26..30 Sep and 01..25 Oct.
  // Each day is evaluated as itself ($matt_current_date / $ma); this loop used to evaluate every day as the month's start date and stopped
  // after the first month of a range such as a payroll period (the same fix as teaching_staff_att_report_more.php).
  $att_first_month=strtotime(date('Y-m',$from_date_str).'-01');
  $att_last_month=strtotime(date('Y-m',$to_date_str).'-01');
  $att_current_date=date('Y-m-d',$att_first_month);
  for($m=$att_first_month;$m<=$att_last_month;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 month'))))
  {
    $att_current_date=date('Y-m-d',$m);
    $month_att_from=max($from_date_str,$m);
    $month_att_to=min($to_date_str,strtotime(date('Y-m-t',$m)));

    $matt_current_date=date('Y-m-d',$month_att_from);
    $monthly_total_working_days=0;
    $monthly_total_att_present=0;
    for($ma=$month_att_from;$ma<=$month_att_to;$ma=strtotime(date('Y-m-d',strtotime($matt_current_date.' +1 day'))))
    {
      $matt_current_date=date('Y-m-d',$ma);
      if(($releaving_date=='0000-00-00' || strtotime($releaving_date)>$ma) && ($joined_date=='0000-00-00' || strtotime($joined_date)<=$ma))
      {
          
      $attendance_status1=getAttendance($s_id,$staff_id,$matt_current_date,$late_permission);
      
      
      $lop_check_flag=1;  
      if(strtolower($attendance_status1['s'])=='h')
      {
        $row_academic_aca=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT academic_events, comments FROM  calendar_tb where  academic_date='$matt_current_date'   AND del=1"));
      	$academic_events1 =$row_academic_aca['academic_events']; 
        $academic_events=strtolower(substr($academic_events1,0,7)); 
        if($academic_events!='holiday' && strtolower(date('l',$ma))!='sunday')
        { 
          $attendance_status1['m']="p";
          $attendance_status1['e']="p"; 
          $attendance_status['msinfo']='';
          $lop_check_flag=0;
        }
        else
        {
          $attendance_status1['m']="h";
          $attendance_status1['e']="h";   
        } 
      }
      $attendance_status=modifiedAttendance($s_id,$staff_id,$matt_current_date,$late_permission,$attendance_status1,1);
      $total_att_no_of_days++;

      if(in_array($ma,$lop_list['m']??[])==true)   // calDefaulterPending() has no 'm' key when the employee has no pending LOP days: null would be a TypeError on PHP 8
      {
        $attendance_status['m']='a';
        $total_att_absent+=0.5;
        $monthly_total_working_days+=0.5;
      }
      else {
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
      $monthly_total_att_present+=0.5;
      if(strtolower($attendance_status['m'])!='h')
      $monthly_total_working_days+=0.5;
      }

      if(in_array($ma,$lop_list['e']??[])==true)
      {
        $attendance_status['e']='a';
        $total_att_absent+=0.5;
        $monthly_total_working_days+=0.5;
      }
      else {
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
      $monthly_total_att_present+=0.5;
      if(strtolower($attendance_status['e'])!='h')
      $monthly_total_working_days+=0.5;
      }


      $total_att_permission+=$attendance_status['pe'];
      }
    }
    $total_att_working_days+=$monthly_total_working_days;
    $total_att_present+=$monthly_total_att_present;

    $attendance_body.='
    <td>'.$monthly_total_att_present.'<small>/'.$monthly_total_working_days.'</small></td>';
  }
}
else {
  $att_current_date=date('Y-m-d',$att_from_date);
  for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
  {
    $att_current_date=date('Y-m-d',$m);
     if(($releaving_date=='0000-00-00' || strtotime($releaving_date)>$m) && ($joined_date=='0000-00-00' || strtotime($joined_date)<=$m))
    {
          
    $attendance_status1=getAttendance($s_id,$staff_id,$att_current_date,$late_permission);
    $lop_check_flag=1;
    if(strtolower($attendance_status1['s'])=='h')
    {
        $row_academic_aca=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT academic_events, comments FROM  calendar_tb where  academic_date='$att_current_date'   AND del=1"));
      	$academic_events1 =$row_academic_aca['academic_events']; 
        //$academic_events=strtolower(substr($academic_events1,0,7));
        $academic_events = strtolower(substr($academic_events1 ?? '', 0, 7)); 
        // $m is this branch's day; $ma (the Over All loop's day) is not set here, and date('l', null) is TODAY's weekday, so a Sunday was
        // counted as Present whenever the report was not run on a Sunday.
        if($academic_events!='holiday' && strtolower(date('l',$m))!='sunday')
        { 
          $attendance_status1['m']="p";
          $attendance_status1['e']="p"; 
          $attendance_status['msinfo']='';
          $lop_check_flag=0;
        }
        else
        {
          $attendance_status1['m']="h";
          $attendance_status1['e']="h";   
        } 
    }
    $attendance_status=modifiedAttendance($s_id,$staff_id,$att_current_date,$late_permission,$attendance_status1,1);
    $total_att_no_of_days++;
    if(in_array($m,$lop_list['m']??[])==true && in_array($m,$lop_list['e']??[])==true)
     $attendance_status['msinfo']='Ab';
    else if(in_array($m,$lop_list['m']??[])==true)
     $attendance_status['msinfo']='<span style="FN:Ab';
    else if(in_array($m,$lop_list['e']??[])==true)
     $attendance_status['msinfo']='AN:Ab';

     if(in_array($m,$lop_list['m']??[])==true)
     {
       $attendance_status['m']='a';
       $total_att_absent+=0.5;
       $total_att_working_days+=0.5;
     }
     else {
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
    }

    if(in_array($m,$lop_list['e']??[])==true)
    {
      $attendance_status['e']='a';
      $total_att_absent+=0.5;
      $total_att_working_days+=0.5;
    }
    else {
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
    }


    $att_status=call_attendance_flag($attendance_status['m'],$attendance_status['e']);

    $total_att_permission+=$attendance_status['pe'];
    $acmd=$attendance_status['msinfo'];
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
    else
    {
       $acmd=''; 
       $att_status='-';
    }
    $attendance_body.='
    <td '.$abg.'>'.$att_status.'</td>';
    //.($acmd?'<small style="font-size:8px;"><br>'.$acmd.'</small>':'')
  }
}
$per_attend='0';
if($total_att_working_days>0)
$per_attend=round((($total_att_present+$total_att_cl+$total_att_el+$total_att_od)/$total_att_working_days)*100);



///////////////////Get Remaining CL EL OD/////////////////////
$att_current_date=date('Y-m-d',$att_from_date);
$available_leave=getAvailableLeave($s_id, $att_current_date, $late_permission);
$available_cl=$available_leave['a_cl'];
$available_el=$available_leave['a_el'];
$available_od=$available_leave['a_od'];

$m_total_cl=$available_leave['m_cl'];
$m_total_el=$available_leave['m_el'];
$m_total_od=$available_leave['m_od'];
$available_cl1=$available_cl;
if($available_cl!='Unlimited' && $late_permission['max_leave']>0)
{
$available_cl1=$late_permission['max_leave']-$m_total_cl;
if($available_cl<$available_cl1)
$available_cl1=$available_cl;
}
$total_leave=0;

$attendance_body.='
<td style="display:none;">'.$available_od.'</td>
<td style="display:none;">'.$available_cl1.'</td>
<td style="display:none;">'.$available_el.'</td>
<td>'.$total_att_no_of_days.'</td>
<td style="display:none;">'.$total_att_working_days.'</td>
<td>'.$total_att_present.'</td>
<td>'.$total_att_od.'</td>
<td style="display:none;">'.$total_att_cl.'</td>
<td style="display:none;">'.$total_att_el.'</td>
<td>'.($total_att_cl+$total_att_el).'</td>
<td>'.($total_att_no_of_days-$total_att_working_days).'</td>
<td>'.$total_att_absent.'</td>
<td style="display:none;">'.$total_att_late.'</td>
<td style="display:none;">'.$total_att_permission.'</td>
<td style="display:none;">'.$per_attend.'</td>
</tr>  ';




}

$fresult[0]=$attendance_body;

}
echo json_encode($fresult);





 ?>
