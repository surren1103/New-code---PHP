<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');


$flag=$_REQUEST['flag'];
$s_staff=$_REQUEST['s_staff'];
$fmonth=$_REQUEST['fmonth'];
$rtype=$_REQUEST['rtype'];
$counter=$_REQUEST['id']+1;

$fresult[0]='';
if($flag==1 && $s_staff && is_numeric($s_staff) && $fmonth && is_numeric($fmonth))
{
$payroll_month_ref=date('Y-m-d',$pmonth);
require_once("staff_attendance.php");
//$sAtt=new getLPTime;
    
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
 
$attendance_date=date('Y-m-d',$fmonth);
//$late_permission=$sAtt -> getLPTime(($att_category?$att_category:1)); 
$late_permission=getLPTime($att_category);
$leave_con=$late_permission;  
//$available_leave=$sAtt -> getAvailableLeave($st_id, $cl_month, $late_permission, $except_date='', $except_id='');
$available_leave=getAvailableLeave($s_id, $attendance_date, $late_permission);
// $available_leave=$sAtt -> getAvailableLeave($s_id, $attendance_date, $late_permission);

$joined_date1=($joined_date!='0000-00-00'?date('d-m-Y',strtotime($joined_date)):'-');

///////////////////Get Remaining CL EL OD/////////////////////
    $available_cl=$available_leave['a_cl'];
    $available_el=$available_leave['a_el'];
    $available_od=$available_leave['a_od'];
    $available_off=$available_leave['a_off'];
    $available_pdo=$available_leave['a_pdo'];
    $available_col=$available_leave['a_col'];

    $m_total_cl=$available_leave['m_cl'];
    $m_total_el=$available_leave['m_el'];
    $m_total_od=$available_leave['m_od'];
    $m_total_off=$available_leave['m_off'];
    $m_total_pdo=$available_leave['m_pdo'];
    $m_total_col=$available_leave['m_col'];
    $available_cl1=$available_cl;
    if($available_cl!='Unlimited' && $late_permission['max_leave']>0)
    {
    $available_cl1=$late_permission['max_leave']-$m_total_cl;
    if($available_cl<$available_cl1)
    $available_cl1=$available_cl;
    }
    $available_cl=$available_cl1;

 
    $total_leave=0;
    if($available_cl1!='Unlimited')
      $total_leave+=$available_cl1;
    if($available_el!='Unlimited')
      $total_leave+=$available_el;
    if($available_od!='Unlimited')
      $total_leave+=$available_od;
    if($available_off!='Unlimited')
      $total_leave+=$available_off;
      $total_leave+=$available_pdo+$available_col;

   

     
$sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.name, B.name FROM  staff_dept_master AS A INNER JOIN staff_desg_master AS B ON A.id=B.d_id INNER JOIN staff_designation_tb AS C ON B.id=C.designation WHERE A.del=1 AND B.del=1 AND C.staff_id='$s_id' AND C.from_date<='$attendance_date' AND (C.to_date>='$attendance_date' OR  C.to_date='0000-00-00')   "));
 
$attendance_body=' 
<tr>
<td>'.($counter).'</td>
<td>'.$staff_id.'</td>
<td nowrap>'.$staff_name.'</td>
<td nowrap>'.$joined_date1.'</td>
<td nowrap>'.$sql_desig[0].' </td>
<td nowrap>'.$sql_desig[1].' </td>
<td align="right">'.$available_cl.'</td> 
<td align="right">'.$available_leave['a_el'].'</td> 
<td align="right">'.$available_leave['a_od'].'</td> 
<td align="right">'.$available_leave['a_off'].'</td> 
<td align="right">'.$total_leave.'</td>  
</tr>';


}

$fresult[0]=$attendance_body;

}
echo json_encode($fresult);

// $fresult[0]='';
// if($flag==1 && $s_staff && is_numeric($s_staff) && $fmonth && is_numeric($fmonth))
// {
// $payroll_month_ref=date('Y-m-d',$fmonth);
// require_once("staff_attendance.php");
// $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND id='$s_staff' ";

// $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
// $attendance_body='';
// while(($row_section=mysqli_fetch_array($result_sub))!=false)
// {
// $s_id=$row_section['id'];
// $staff_id=$row_section['staff_id'];
// $name_title=$row_section['staff_title'];
// $staff_name=$row_section['staff_name'];
// $staff_initial=$row_section['staff_initial'];
// $att_category=$row_section['att_category'];
// $releaving_date=$row_section['releaving_date'];
// $joined_date=$row_section['joined_date'];
// if(trim($name_title))
// $name_title.='. ';
// $staff_name=$name_title.trim($staff_name.' '.$staff_initial);
// $late_permission=getLPTime($att_category);

// $from_date_str=$att_from_date=($fmonth);
// $to_date_str=$att_to_date=($tmonth);
// $report_type=$rtype;



// $attendance_body.='
// <tr>
// <td>'.($counter).'</td>
// <td>'.$staff_id.'</td>
// <td nowrap>'.$staff_name.'</td>';
// $total_att_no_of_days=0;
// $total_att_working_days=0;
// $total_att_present=0;
// $total_att_cl=0;
// $total_att_el=0;
// $total_att_od=0;
// $total_att_absent=0;
// $total_att_permission=0;
// $total_att_late=0;
// if($late_permission['o']['day_type']!=1)
// $lop_list=calDefaulterPending($s_id,$staff_id,$late_permission,date('Y-m-d',$from_date_str),date('Y-m-d',$to_date_str),1);
// if($report_type=='Overall')
// {
//   $att_current_date=date('Y-m-d',$att_from_date);
//   for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 month'))))
//   {
//     $att_current_date=date('Y-m-d',$m);
//     if(date('m',$from_date_str)==date('m',$m))
//     $month_att_from=date('Y-m-d',$from_date_str);
//     else
//     $month_att_from=date('Y-m',$m).'-01';

//     if(date('m',$to_date_str)==date('m',$m))
//     $month_att_to=date('Y-m-d',$to_date_str);
//     else
//     $month_att_to=date('Y-m-t',$m);


//     $month_att_from=strtotime($month_att_from);
//     $month_att_to=strtotime($month_att_to);

//     $matt_current_date=date('Y-m-d',$month_att_from);
//     $monthly_total_working_days=0;
//     $monthly_total_att_present=0;
//     for($ma=$month_att_from;$ma<=$month_att_to;$ma=strtotime(date('Y-m-d',strtotime($matt_current_date.' +1 day'))))
//     {
//       $matt_current_date=date('Y-m-d',$ma);
//       if(($releaving_date=='0000-00-00' || strtotime($releaving_date)>$ma) && ($joined_date=='0000-00-00' || strtotime($joined_date)<=$ma))
//       {
          
//       $attendance_status1=getAttendance($s_id,$staff_id,$att_current_date,$late_permission);
//       if(strtolower($attendance_status1['s'])=='h')
//       {
//       $attendance_status1['m']="h";
//       $attendance_status1['e']="h";
//       }
//       $attendance_status=modifiedAttendance($s_id,$staff_id,$att_current_date,$late_permission,$attendance_status1,1);
//       $total_att_no_of_days++;

//       if(in_array($m,$lop_list['m'])==true)
//       {
//         $attendance_status['m']='a';
//         $total_att_absent+=0.5;
//         $monthly_total_working_days+=0.5;
//       }
//       else {
//       if($attendance_status['m']=='la')  $total_att_late++;
//       if($attendance_status['m']=='pe') $total_att_permission++;
//       if($attendance_status['m']=='a')   $total_att_absent+=0.5;
//       else if($attendance_status['m']=='le' && $attendance_status['attopt']['m']=='cl')
//       $total_att_cl+=0.5;
//       else if($attendance_status['m']=='le' && $attendance_status['attopt']['m']=='el')
//       $total_att_el+=0.5;
//       else if($attendance_status['m']=='p' && $attendance_status['attopt']['m']=='od')
//       $total_att_od+=0.5;
//       else if($attendance_status['m']!='h' && $attendance_status['m'])
//       $monthly_total_att_present+=0.5;
//       if(strtolower($attendance_status['m'])!='h')
//       $monthly_total_working_days+=0.5;
//       }

//       if(in_array($m,$lop_list['e'])==true)
//       {
//         $attendance_status['e']='a';
//         $total_att_absent+=0.5;
//         $monthly_total_working_days+=0.5;
//       }
//       else {
//       if($attendance_status['e']=='la')  $total_att_late++;
//       if($attendance_status['e']=='pe') $total_att_permission++;
//       if($attendance_status['e']=='a') $total_att_absent+=0.5;
//       else if($attendance_status['e']=='le' && $attendance_status['attopt']['e']=='cl')
//       $total_att_cl+=0.5;
//       else if($attendance_status['e']=='le' && $attendance_status['attopt']['e']=='el')
//       $total_att_el+=0.5;
//       else if($attendance_status['e']=='p' && $attendance_status['attopt']['e']=='od')
//       $total_att_od+=0.5;
//       else if($attendance_status['e']!='h' && $attendance_status['e'])
//       $monthly_total_att_present+=0.5;
//       if(strtolower($attendance_status['e'])!='h')
//       $monthly_total_working_days+=0.5;
//       }


//       $total_att_permission+=$attendance_status['pe'];
//       }
//     }
//     $total_att_working_days+=$monthly_total_working_days;
//     $total_att_present+=$monthly_total_att_present;

//     $attendance_body.='
//     <td>'.$monthly_total_att_present.'<small>/'.$monthly_total_working_days.'</small></td>';
//   }
// }
// else {
//   $att_current_date=date('Y-m-d',$att_from_date);
//   for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
//   {
//     $att_current_date=date('Y-m-d',$m);
//     if(($releaving_date=='0000-00-00' || strtotime($releaving_date)>$m) && ($joined_date=='0000-00-00' || strtotime($joined_date)<=$m))
//     {
//     $attendance_status1=getAttendance($s_id,$staff_id,$att_current_date,$late_permission);
//     if(strtolower($attendance_status1['s'])=='h')
//     {
//     $attendance_status1['m']="h";
//     $attendance_status1['e']="h";
//     }
//     $attendance_status=modifiedAttendance($s_id,$staff_id,$att_current_date,$late_permission,$attendance_status1,1);
//     $total_att_no_of_days++;

//     if(in_array($m,$lop_list['m'])==true && in_array($m,$lop_list['e'])==true)
//      $attendance_status['msinfo']='Ab';
//     else if(in_array($m,$lop_list['m'])==true)
//      $attendance_status['msinfo']='<span style="FN:Ab';
//     else if(in_array($m,$lop_list['e'])==true)
//      $attendance_status['msinfo']='AN:Ab';

//      if(in_array($m,$lop_list['m'])==true)
//      {
//       $attendance_status['m']='a';
//       $total_att_absent+=0.5;
//       $total_att_working_days+=0.5;
//      }
//      else {
//     if($attendance_status['m']=='la')  $total_att_late++;
//     if($attendance_status['m']=='pe') $total_att_permission++;
//     if($attendance_status['m']=='a')   $total_att_absent+=0.5;
//     else if($attendance_status['m']=='le' && $attendance_status['attopt']['m']=='cl')
//     $total_att_cl+=0.5;
//     else if($attendance_status['m']=='le' && $attendance_status['attopt']['m']=='el')
//     $total_att_el+=0.5;
//     else if($attendance_status['m']=='p' && $attendance_status['attopt']['m']=='od')
//     $total_att_od+=0.5;
//     else if($attendance_status['m']!='h' && $attendance_status['m'])
//     $total_att_present+=0.5;

//     if(strtolower($attendance_status['m'])!='h')
//         $total_att_working_days+=0.5;
//     }

//     if(in_array($m,$lop_list['e'])==true)
//     {
//       $attendance_status['e']='a';
//       $total_att_absent+=0.5;
//       $total_att_working_days+=0.5;
//     }
//     else {
//     if($attendance_status['e']=='la')  $total_att_late++;
//     if($attendance_status['e']=='pe') $total_att_permission++;
//     if($attendance_status['e']=='a') $total_att_absent+=0.5;
//     else if($attendance_status['e']=='le' && $attendance_status['attopt']['e']=='cl')
//     $total_att_cl+=0.5;
//     else if($attendance_status['e']=='le' && $attendance_status['attopt']['e']=='el')
//     $total_att_el+=0.5;
//     else if($attendance_status['e']=='p' && $attendance_status['attopt']['e']=='od')
//     $total_att_od+=0.5;
//     else if($attendance_status['e']!='h' && $attendance_status['e'])
//     $total_att_present+=0.5;
//     if(strtolower($attendance_status['e'])!='h')
//         $total_att_working_days+=0.5;
//     }


//     $att_status=call_attendance_flag($attendance_status['m'],$attendance_status['e']);

//     $total_att_permission+=$attendance_status['pe'];
//     $acmd=$attendance_status['msinfo'];
//     $abg='';
//     if($att_status=='-' && strtolower($attendance_status['s'])=='h' )
//     {
//       $att_status='H';
//       $abg=' bgcolor="#F8BBCA" ';
//     }
//     else if(strtolower($att_status)=='h')
//     {
//       $att_status='H';
//       $abg=' bgcolor="#F8BBCA" ';
//     }
//     }
//     else
//     {
//       $acmd=''; 
//       $att_status='-';
//     }

//     $attendance_body.='
//     <td '.$abg.'>'.$att_status.($acmd?'<small style="font-size:8px;"><br>'.$acmd.'</small>':'').'</td>';
//   }
// }
// $per_attend='0';
// if($total_att_working_days>0)
// $per_attend=round((($total_att_present+$total_att_cl+$total_att_el+$total_att_od)/$total_att_working_days)*100);



// ///////////////////Get Remaining CL EL OD/////////////////////
// $att_current_date=date('Y-m-d',$fmonth);
// $available_leave=getAvailableLeave($s_id, $att_current_date, $late_permission);
// $available_cl=$available_leave['a_cl'];
// $available_el=$available_leave['a_el'];
// $available_od=$available_leave['a_od'];

// $m_total_cl=$available_leave['m_cl'];
// $m_total_el=$available_leave['m_el'];
// $m_total_od=$available_leave['m_od'];
// $available_cl1=$available_cl;
// if($available_cl!='Unlimited' && $late_permission['max_leave']>0)
// {
// $available_cl1=$late_permission['max_leave']-$m_total_cl;
// if($available_cl<$available_cl1)
// $available_cl1=$available_cl;
// }
// $total_leave=0;

// $attendance_body.='
// <td>'.$available_od.'</td>
// <td>'.$available_cl1.'</td>
// <td>'.$available_el.'</td>
// <td>'.$total_att_no_of_days.'</td>
// <td>'.$total_att_working_days.'</td>
// <td>'.$total_att_present.'</td>
// <td>'.$total_att_od.'</td>
// <td>'.$total_att_cl.'</td>
// <td>'.$total_att_el.'</td>
// <td>'.$total_att_absent.'</td>
// <td>'.$total_att_late.'</td>
// <td>'.$total_att_permission.'</td>
// <td>'.$per_attend.'</td>
// <td></td>
// </tr>  ';




// }

// $fresult[0]=$attendance_body;

// }
// echo json_encode($fresult);






 ?>
