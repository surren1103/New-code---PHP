<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
include_once('igsCache.php');
require_once(dirname(__FILE__) . '/page_gate.php');
require_once(dirname(__FILE__) . '/stipend_payroll_lib.php');
$stipend_log_ctx=array($a_user_dt,$a_user_ip,$a_user_os,$a_username);
// Only users who hold the stipend payroll right may generate: the live rule of the stipend_generate_payroll.php page, strict - while that page has no enabled
// menu row (it is disabled in the menu) only Global accounts pass. The page calls this endpoint by AJAX, so a refusal answers JSON; nothing is calculated or written.
if(!cis_admin_page_allowed('stipend_generate_payroll.php', true))
cis_stipend_refuse($_REQUEST['flag'] ?? '','not_authorized','Not generated: you do not have the stipend payroll permission.','Denied','flag '.cis_stipend_log_value($_REQUEST['flag'] ?? ''),$stipend_log_ctx);

$flag=$_REQUEST['flag'];
$s_student=$_REQUEST['s_staff'];
$fmonth=$_REQUEST['pmonth'];
$tmonth=$_REQUEST['tmonth'];

$pmonth=$fmonth;
$s_cate=$_REQUEST['s_cate'];
// $firstDayDateTime = new DateTime($fmonth);

// // Get the last day of the month
// $lastDayOfMonth = $firstDayDateTime->format('Y-m-t');
// $tmonth=$lastDayOfMonth;

$counter=$_REQUEST['id']+1;

$ac_year=$_REQUEST['ac_year'];

$fresult[0]='';
// Generation requests are checked before anything is read or written (stipend_payroll_lib.php): every parameter must have the form the page sends (all
// values are bound as statement parameters below), and a completed stipend period is never written - a completed month is refused as a whole, flag 1 is
// refused for a student of a completed category and flag 2 leaves completed categories out. Every refusal is logged.
if($flag==1 || $flag==2)
{
$stipend_bad=cis_stipend_invalid_param($flag,$_REQUEST);
if($stipend_bad!=='')
cis_stipend_refuse($flag,'invalid_input','Not generated: invalid request ('.$stipend_bad.').','Unsuccessful','flag '.(int)$flag.' invalid '.$stipend_bad.': '.cis_stipend_log_value($_REQUEST[$stipend_bad] ?? ''),$stipend_log_ctx);
$stipend_ref=date('Y-m-d',(int)$fmonth);
$stipend_label=date('F Y',(int)$fmonth);
$stipend_who=($flag==1) ? ' student '.cis_stipend_log_value($s_student) : ' categories '.cis_stipend_log_value($s_cate);
$stipend_state=cis_stipend_month_state($GLOBALS["__CIS_MYSQLI"],$stipend_ref);
if($stipend_state['error'])
cis_stipend_refuse($flag,'payroll_closed','Not generated: the completion status of the stipend payroll of '.$stipend_label.' could not be read.','Closed','flag '.(int)$flag.' '.$stipend_ref.$stipend_who.' (status unreadable)',$stipend_log_ctx);
if($stipend_state['month'])
cis_stipend_refuse($flag,'payroll_closed','Not generated: the stipend payroll of '.$stipend_label.' is completed.','Closed','flag '.(int)$flag.' '.$stipend_ref.$stipend_who.' (month completed)',$stipend_log_ctx);
$stipend_in_done=($flag==1 && $stipend_state['types']) ? cis_stipend_student_completed($GLOBALS["__CIS_MYSQLI"],$s_student,$stipend_state['types']) : false;
if($stipend_in_done===true)
cis_stipend_refuse($flag,'payroll_closed','Not generated: the stipend payroll of '.$stipend_label.' is completed for this student\'s category.','Closed','flag 1 '.$stipend_ref.$stipend_who.' (category completed: '.cis_stipend_log_value(implode(',',$stipend_state['types'])).')',$stipend_log_ctx);
if($stipend_in_done===null)
cis_stipend_refuse($flag,'payroll_closed','Not generated: the completion status of the stipend payroll of '.$stipend_label.' could not be read for this student.','Closed','flag 1 '.$stipend_ref.$stipend_who.' (category status undecided: '.cis_stipend_log_value(implode(',',$stipend_state['types'])).')',$stipend_log_ctx);
}

if($flag==1 && $s_student && is_numeric($s_student) && $fmonth && is_numeric($fmonth)  )
{
$a_username=$_SESSION['empusername_login'];
$sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.dept_intern FROM  dept_authentication AS A INNER JOIN web_account_setup AS B ON A.user_id=B.id WHERE A.del=1 AND B.del=1 AND B.member_id="'.$a_username.'" '));
$sql_staff_str=$sql_desig[0];
$sql_staff_list=explode(',', $sql_desig[0]);


$payroll_month_ref=date('Y-m-d',$fmonth);
$attendance_body='';
$stmt_sub=mysqli_prepare($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_profile_tb WHERE del=1 AND register_no=?");   // s_staff / ac_year from the request: bound as text, as the quoted literals were
mysqli_stmt_bind_param($stmt_sub, 's', $s_student);
mysqli_stmt_execute($stmt_sub);
$result_sub=mysqli_stmt_get_result($stmt_sub);


$stmt_sub1=mysqli_prepare($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1  AND academic_year=?  AND register_no=?");
mysqli_stmt_bind_param($stmt_sub1, 'ss', $ac_year, $s_student);
mysqli_stmt_execute($stmt_sub1);
$result_sub1=mysqli_fetch_array(mysqli_stmt_get_result($stmt_sub1));
$b_course_id=$result_sub1['course_id'];
$b_academic_year=$result_sub1['academic_year'];
$b_current_year=$result_sub1['current_year'];
$b_academic_type=$result_sub1['academic_type'];
// $b_batch_no=$result_sub1['batch_no'];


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


if($b_current_year==5)
{
    $b_course_id=$row_btch['course_id'];
$b_academic_year=$row_btch['academic_year'];
$b_current_year=$row_btch['current_year'];
$b_academic_type=$row_btch['academic_type'];
$b_batch_no=$row_btch['batch_no'];

$rtype="";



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
';
$att_stmt_fdate=date('Y-m-d',$att_from_date);
$att_stmt_tdate=date('Y-m-d',$att_to_date);
$total_att_no_of_days=0;
$total_att_working_days=0;
$total_att_present=0;
$total_att_cl=0;
$total_att_el=0;
$total_att_od=0;
$total_att_absent=0;
$total_att_permission=0;
$total_att_late=0;

$final_att_statement=array();

$dept_list=array();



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
      
      $final_att_statement['att'][$att_current_date]=$att_status;
      $final_att_statement['cmd'][$att_current_date]=$acmd;
      
  }

$per_attend='0';
if($total_att_working_days>0)
$per_attend=round((($total_att_present+$total_att_cl+$total_att_el+$total_att_od)/$total_att_working_days)*100);

$total_leave_count=$total_att_cl+$total_att_el+$total_att_od;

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


$final_att_statement['total_days']=$total_att_no_of_days;
$final_att_statement['working_days']=$total_att_working_days;
$final_att_statement['present_days']=$total_att_present;
$final_att_statement['leave_days']=$total_att_leave;
$final_att_statement['absent_days']=$total_att_absent;
$final_att_statement['late_days']=$total_att_late;
$final_att_statement['permission_days']=$total_att_permission;
$final_att_statement['lop_days']=$total_att_absent;
$final_att_statement['att_present']=$per_attend;
$final_att_statement['tot_cl']=$total_att_cl;
$final_att_statement['tot_el']=$total_att_el;
$final_att_statement['tot_od']=$total_att_od;
$final_att_statement['ava_cl']=$available_cl1;
$final_att_statement['ava_el']=$available_el;
$final_att_statement['ava_od']=$available_od;

$att_stmt_data = json_encode($final_att_statement, true);   // bound as a parameter when stored: not escaped here any more


$attendance_body.=$attendance_body_pre.
'
<td align="right">'.$total_att_no_of_days.'</td>
<td align="right">'.$total_att_working_days.'</td>
<td align="right">'.$total_att_present.'</td>
<td align="right">'.$total_att_absent.'</td>
<td align="right">'.$total_att_late.'</td>
<td align="right">'.$total_att_permission.'</td>
<td align="right">'.$total_leave_count.'</td>
<td align="right">'.$total_att_absent.'</td>
<td align="right">'.$per_attend.'</td> 
</tr>  ';

     // insert, or update of the live row: the same columns and values as before, every value bound (stipend_payroll_lib.php)
        cis_stipend_payroll_save($GLOBALS["__CIS_MYSQLI"], $s_id, $payroll_month_ref, array('total_days' => $total_att_no_of_days, 'working_days' => $total_att_working_days,
        'a_present' => $total_att_present, 'a_late' => $total_att_late, 'a_permission' => $total_att_permission, 'a_leave' => $total_leave_count, 'a_absent' => $total_att_absent,
        'p_from_date' => $att_stmt_fdate, 'p_to_date' => $att_stmt_tdate, 'att_statement' => $att_stmt_data), $a_username, $a_user_dt, $a_user_ip);




}


else
{
    $from_date_str=$att_from_date=($fmonth);
    $to_date_str=$att_to_date=($tmonth);
    $report_type="";
    $batch_str=array( 1 => 'A', 2 => 'B', 3 => 'C', 4 => 'D', 5 => 'E', 6 => 'F', 7 => 'G', 8 => 'H', 9 => 'I', 10 => 'J', 11 => 'K', 12 => 'L',  13 => 'M', 14 => 'N', 15 => 'O', 16 => 'P', 17 => 'Q', 18 => 'R', 19 => 'S', 20 => 'T', 21 => 'U', 22 => 'V', 23 => 'W', 24 => 'X', 25 => 'Y', 26 => 'Z');
    
    $attendance_body_post='';
    $attendance_body_pre='
    <tr>
    <td>'.($counter).'</td>
    <td>'.$s_student.'</td>
    <td nowrap>'.$staff_name.'</td>
    ';
    $att_stmt_fdate=date('Y-m-d',$att_from_date);
$att_stmt_tdate=date('Y-m-d',$att_to_date);
    $total_att_no_of_days=0;
    $total_att_working_days=0;
    $total_att_present=0;
    $total_att_cl=0;
    $total_att_el=0;
    $total_att_od=0;
    $total_att_absent=0;
    $total_att_permission=0;
    $total_att_late=0;
    
    $final_att_statement=array();
    
    $dept_list=array();
    
    $row_btch=array('course_id' => $b_course_id,
                    'academic_year' => $b_academic_year,
                    'current_year' => $b_current_year,
                    'academic_type' => $b_academic_type);
    
      $att_current_date=date('Y-m-d',$att_from_date);
      for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
      {
        $att_current_date=date('Y-m-d',$m);
        
        $igsCache= new igsCache;  
        $cache_data=$igsCache->getkey($s_id, $m); 
        $icache=0;
        if(!$cache_data[0] )
        { 
            $attendance_status1=getPGAttendance($s_id,$s_student,$att_current_date,$row_btch,$late_permission);
            $attendance_status=array();
            
            $attendance_status=modifiedAttendance($s_id,$s_student,$att_current_date,$row_btch,$late_permission,$attendance_status1,1);
            
            $igsCache->setKey($s_id, $m, $attendance_status1, $attendance_status, $cache_data[0]); 
        }
        else{
            $attendance_status1 = $cache_data[1]; 
            $attendance_status = $cache_data[2];   
        }
         
        
    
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
        
        $final_att_statement['att'][$att_current_date]=$att_status;
      $final_att_statement['cmd'][$att_current_date]=$acmd;
    
        $attendance_body_post.='
        <td '.$abg.' title="'.$attendance_status['st'].'" align="center">'.$att_status.($acmd?'<small style="font-size:8px;"  class="hide_abinfo"><br>'.$acmd.'</small>':'').'</td>';//.$attendance_status['st'];
      
      }
    
    $per_attend='0';
    if($total_att_working_days>0)
    $per_attend=round((($total_att_present+$total_att_cl+$total_att_el+$total_att_od)/$total_att_working_days)*100);
    
    
    $total_leave_count=$total_att_cl+$total_att_el+$total_att_od;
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
    
    
    
    $final_att_statement['total_days']=$total_att_no_of_days;
$final_att_statement['working_days']=$total_att_working_days;
$final_att_statement['present_days']=$total_att_present;
$final_att_statement['leave_days']=$total_att_leave;
$final_att_statement['absent_days']=$total_att_absent;
$final_att_statement['late_days']=$total_att_late;
$final_att_statement['permission_days']=$total_att_permission;
$final_att_statement['lop_days']=$total_att_absent;
$final_att_statement['att_present']=$per_attend;
$final_att_statement['tot_cl']=$total_att_cl;
$final_att_statement['tot_el']=$total_att_el;
$final_att_statement['tot_od']=$total_att_od;
$final_att_statement['ava_cl']=$available_cl1;
$final_att_statement['ava_el']=$available_el;
$final_att_statement['ava_od']=$available_od;

$att_stmt_data = json_encode($final_att_statement, true);   // bound as a parameter when stored: not escaped here any more
    
    $attendance_body.=$attendance_body_pre.
    '
    <td align="right">'.$total_att_no_of_days.'</td>
    <td align="right">'.$total_att_working_days.'</td>
    <td align="right">'.$total_att_present.'</td>
    <td align="right">'.$total_att_absent.'</td>
    <td align="right">'.$total_att_late.'</td>
    <td align="right">'.$total_att_permission.'</td>
    <td align="right">'.$total_leave_count.'</td>
    <td align="right">'.$total_att_absent.'</td>
    <td align="right">'.$per_attend.'</td> 
    
    </tr>  ';
    
    
    // insert, or update of the live row: the same columns and values as before, every value bound (stipend_payroll_lib.php)
        cis_stipend_payroll_save($GLOBALS["__CIS_MYSQLI"], $s_id, $payroll_month_ref, array('total_days' => $total_att_no_of_days, 'working_days' => $total_att_working_days,
        'a_present' => $total_att_present, 'a_late' => $total_att_late, 'a_permission' => $total_att_permission, 'a_leave' => $total_leave_count, 'a_absent' => $total_att_absent,
        'p_from_date' => $att_stmt_fdate, 'p_to_date' => $att_stmt_tdate, 'att_statement' => $att_stmt_data), $a_username, $a_user_dt, $a_user_ip);
    
    
}




}

$fresult[0]=$attendance_body;

}


else if($flag==2 && $s_cate && $pmonth && is_numeric($pmonth))
{
$payroll_month_ref=date('Y-m-d',$pmonth);
$search_category=cis_stipend_categories($s_cate);
$stipend_skipped=array();
foreach($search_category as $payroll_types)
{
  // a completed category of this month keeps its generation stamp; the other categories are stamped (insert, or update of the live row), every value bound
  if(cis_stipend_type_in($payroll_types,$stipend_state['types']))
  {
  $stipend_skipped[]=$payroll_types;
  cis_stipend_log_blocked('Closed','flag 2 '.$payroll_month_ref.' category '.cis_stipend_log_value($payroll_types).' (category completed, not stamped)',$stipend_log_ctx);
  continue;
  }
  cis_stipend_log_stamp($GLOBALS["__CIS_MYSQLI"],$payroll_types,$payroll_month_ref,$a_username,$a_user_dt,$a_user_ip);
}
$fresult[0]=(sizeof($stipend_skipped)==sizeof($search_category)) ? 0 : 1;
if($stipend_skipped) $fresult[1]='payroll_closed';
}

echo json_encode($fresult);


 ?>
