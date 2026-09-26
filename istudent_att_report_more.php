<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
include_once('igsCache.php');

$flag=$_REQUEST['flag'];
$s_student=$_REQUEST['s_student'];
$fmonth=$_REQUEST['fmonth'];
$tmonth=$_REQUEST['tmonth'];
$rtype=$_REQUEST['rtype'];
$counter=$_REQUEST['id']+1;
$icache=($_REQUEST['icache']+0);

$fresult[0]='';
if($flag==1 && $s_student && is_numeric($s_student) && $fmonth && is_numeric($fmonth) && $tmonth && is_numeric($tmonth) && $rtype)
{
$a_username=$_SESSION['empusername_login'];
$sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.dept_intern FROM  dept_authentication AS A INNER JOIN web_account_setup AS B ON A.user_id=B.id WHERE A.del=1 AND B.del=1 AND B.member_id="'.$a_username.'" '));
$sql_staff_str=$sql_desig[0];
$sql_staff_list=explode(',', $sql_desig[0]);


$payroll_month_ref=date('Y-m-d',$pmonth);
$attendance_body='';
$sql_sub="SELECT * FROM student_profile_tb WHERE del=1 AND register_no='$s_student' ";
$result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
while(($row_section=mysqli_fetch_array($result_sub))!=false)
{
$s_id=$row_section['id'];
$s_student=$row_section['register_no'];
$name_title=$row_section['student_title'];
$staff_name=$row_section['student_name'];
$staff_initial=$row_section['student_initial'];
if(trim($name_title))
$name_title.='. ';
$staff_name=$name_title.trim($staff_name.' '.$staff_initial);
//$late_permission=getLPTime($att_category);


include_once('student_attendance.php');

$late_permission=getLPTime();
$row_btch=getIBatch($s_student);
$b_course_id=$row_btch['course_id'];
$b_academic_year=$row_btch['academic_year'];
$b_current_year=$row_btch['current_year'];
$b_academic_type=$row_btch['academic_type'];
$b_batch_no=$row_btch['batch_no'];




$from_date_str=$att_from_date=($fmonth);
$to_date_str=$att_to_date=($tmonth);
$report_type=$rtype;
$batch_str=array( 1 => 'A', 2 => 'B', 3 => 'C', 4 => 'D', 5 => 'E', 6 => 'F', 7 => 'G', 8 => 'H', 9 => 'I', 10 => 'J', 11 => 'K', 12 => 'L',  13 => 'M', 14 => 'N', 15 => 'O', 16 => 'P', 17 => 'Q', 18 => 'R', 19 => 'S', 20 => 'T', 21 => 'U', 22 => 'V', 23 => 'W', 24 => 'X', 25 => 'Y', 26 => 'Z');

$attendance_body_post='';
$attendance_body_pre='
<tr>
<td>'.($counter).'</td>
<td>'.$s_student.'</td>
<td nowrap>'.$staff_name.'</td>
<td nowrap align="center">'.$batch_str[$b_batch_no].'</td>';
$total_att_no_of_days=0;
$total_att_working_days=0;
$total_att_present=0;
$total_att_cl=0;
$total_att_el=0;
$total_att_od=0;
$total_att_absent=0;
$total_att_permission=0;
$total_att_late=0;
$dept_list=array();
if($report_type=='Overall')
{
  $att_current_date=date('Y-m-d',$att_from_date);
  for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
  {
    $att_current_date=date('Y-m-d',$m);
    
    $igsCache= new igsCache;  
    $cache_data=$igsCache->getkey($s_id, $m); 
    if(!$cache_data[0] || $icache==1)
    { 
        $attendance_status1=getIAttendance($s_id,$s_student,$att_current_date,$row_btch,$late_permission);
        $attendance_status=array();
        if(($sql_staff_str && in_array($attendance_status1['dept'],$sql_staff_list)==true) || $sql_staff_str==''){
        $attendance_status=modifiedAttendance($s_id,$s_student,$att_current_date,$row_btch,$late_permission,$attendance_status1,1);
        } 
        $igsCache->setKey($s_id, $m, $attendance_status1, $attendance_status, $cache_data[0]); 
    }
    else{
        $attendance_status1 = $cache_data[1]; 
        $attendance_status = $cache_data[2];   
    }
     
    if(($sql_staff_str && in_array($attendance_status1['dept'],$sql_staff_list)==true) || $sql_staff_str==''){
        
    $dept_list[]=$attendance_status['dept'];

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

 /*   $attendance_body_post.='
    <td '.$abg.' title="'.$attendance_status['st'].'" align="center">'.$att_status.($acmd?'<small style="font-size:8px;"  class="hide_abinfo"><br>'.$acmd.'</small>':'').'</td>';//.$attendance_status['st']; */
  }
 /*  else{
   $attendance_body_post.='
    <td align="center">-</td>';
  } */
  }
}
/*{
  $att_current_date=date('Y-m-d',$att_from_date);
  for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 month'))))
  {
    $att_current_date=date('Y-m-d',$m);
    if(date('m',$from_date_str)==date('m',$m))
    $month_att_from=date('Y-m-d',$from_date_str);
    else
    $month_att_from=date('Y-m',$m).'-01';

    if(date('m',$to_date_str)==date('m',$m))
    $month_att_to=date('Y-m-d',$to_date_str);
    else
    $month_att_to=date('Y-m-t',$m);


    $month_att_from=strtotime($month_att_from);
    $month_att_to=strtotime($month_att_to);

    $matt_current_date=date('Y-m-d',$month_att_from);
    $monthly_total_working_days=0;
    $monthly_total_att_present=0;
    for($ma=$month_att_from;$ma<=$month_att_to;$ma=strtotime(date('Y-m-d',strtotime($matt_current_date.' +1 day'))))
    {
      $matt_current_date=date('Y-m-d',$ma);
      $igsCache= new igsCache;  
      $cache_data=$igsCache->getkey($s_id, $ma); 
      if(!$cache_data[0] || $icache==1)
      { 
          $attendance_status1=getIAttendance($s_id,$s_student,$att_current_date,$row_btch,$late_permission);
          $attendance_status=array();
          if(($sql_staff_str && in_array($attendance_status1['dept'],$sql_staff_list)==true) || $sql_staff_str=='' || ($attendance_status['m']=='h' && $attendance_status['e']=='h')){
          $attendance_status=modifiedAttendance($s_id,$s_student,$att_current_date,$row_btch,$late_permission,$attendance_status1,1);
          }
          $igsCache->setKey($s_id, $ma, $attendance_status1, $attendance_status, $cache_data[0]); 
      }
      else{
          $attendance_status1 = $cache_data[1]; 
          $attendance_status = $cache_data[2];   
      }
      
       
      if(($sql_staff_str && in_array($attendance_status1['dept'],$sql_staff_list)==true) || $sql_staff_str=='' || ($attendance_status['m']=='h' && $attendance_status['e']=='h')){
      $dept_list[]=$attendance_status['dept'];
      $total_att_no_of_days++;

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



      $total_att_permission+=$attendance_status['pe'];
    }

    }
    $total_att_working_days+=$monthly_total_working_days;
    $total_att_present+=$monthly_total_att_present;

    $attendance_body_post.='
    <td align="right">'.$monthly_total_att_present.'<small>/'.$monthly_total_working_days.'</small></td>';
  }
} */
else {
  $att_current_date=date('Y-m-d',$att_from_date);
  for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
  {
    $att_current_date=date('Y-m-d',$m);
    
    $igsCache= new igsCache;  
    $cache_data=$igsCache->getkey($s_id, $m); 
    if(!$cache_data[0] || $icache==1)
    { 
        $attendance_status1=getIAttendance($s_id,$s_student,$att_current_date,$row_btch,$late_permission);
        $attendance_status=array();
        if(($sql_staff_str && in_array($attendance_status1['dept'],$sql_staff_list)==true) || $sql_staff_str==''){
        $attendance_status=modifiedAttendance($s_id,$s_student,$att_current_date,$row_btch,$late_permission,$attendance_status1,1);
        } 
        $igsCache->setKey($s_id, $m, $attendance_status1, $attendance_status, $cache_data[0]); 
    }
    else{
        $attendance_status1 = $cache_data[1]; 
        $attendance_status = $cache_data[2];   
    }
     
    if(($sql_staff_str && in_array($attendance_status1['dept'],$sql_staff_list)==true) || $sql_staff_str==''){
        
    $dept_list[]=$attendance_status['dept'];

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

    $attendance_body_post.='
    <td '.$abg.' title="'.$attendance_status['st'].'" align="center">'.$att_status.($acmd?'<small style="font-size:8px;"  class="hide_abinfo"><br>'.$acmd.'</small>':'').'</td>';//.$attendance_status['st'];
  }
  else{
    $attendance_body_post.='
    <td align="center">-</td>';
  }
  }
}
$per_attend='0';
if($total_att_working_days>0)
$per_attend=round((($total_att_present+$total_att_cl+$total_att_el+$total_att_od)/$total_att_working_days)*100);



///////////////////Get Remaining CL EL OD/////////////////////
$att_current_date=date('Y-m-d',$att_from_date);
$total_leave=0;
$department_details='';
if(sizeof($dept_list)>0)
{
  $dept_list=array_unique($dept_list);
  $dept_list_tmp=implode("' OR id='",$dept_list);
  if(trim(str_replace("' OR id='",'',$dept_list_tmp)))
  {
  $dept_list_str=" AND (id='$dept_list_tmp') ";

  $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT GROUP_CONCAT( category_sname SEPARATOR ", ") FROM  master_setup WHERE  del=1 '.$dept_list_str.' ORDER BY category_order ASC');
  $row_section=mysqli_fetch_array($sql_section);
  $department_details=stripslashes($row_section[0]);
  }
}

$attendance_body.=$attendance_body_pre.
'<td>'.$department_details.'</td>'.
$attendance_body_post.'
<td align="right">'.$total_att_no_of_days.'</td>
<td align="right">'.$total_att_working_days.'</td>
<td align="right">'.$total_att_present.'</td>
<td align="right">'.$total_att_absent.'</td>
<td align="right">'.$total_att_late.'</td>
<td align="right">'.$total_att_permission.'</td>
<td align="right">'.$per_attend.'</td> 
</tr>  ';




}

$fresult[0]=$attendance_body;

}
echo json_encode($fresult);



 ?>
