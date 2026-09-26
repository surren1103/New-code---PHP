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
$rcourse=$_REQUEST['rcourse'];
$rsubject=$_REQUEST['rsubject'];
$counter=$_REQUEST['id']+1;
$icache=($_REQUEST['icache']+0);
$theory_pract=$_REQUEST['theory_pract'];

$theory_pract=explode(",",$theory_pract);
// print_r($theory_pract);
// exit;

$fresult[0]='';
if($flag==1 && $s_student && is_numeric($s_student) && $fmonth && is_numeric($fmonth) && $tmonth && is_numeric($tmonth) && $rtype && $rcourse  && $rsubject)
{
$payroll_month_ref=date('Y-m-d',$pmonth);

$sql_sub="SELECT * FROM student_profile_tb WHERE del=1 AND register_no='$s_student'";
$result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
$attendance_body='';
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

$ctemp=explode('___',$rcourse);


$ref_course_id=$ctemp[0];
$ref_academic_year=$ctemp[1];
$ref_current_year=$ctemp[2];
$ref_academic_type=$ctemp[3];
$ref_course_name=$ctemp[4];


////////////////////Academic Details////////////////////////
$sql_btch=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT course_id, academic_year, current_year, academic_type,  batch_no FROM basic_subject_batch_tb WHERE del=1 AND course_id='$ref_course_id' AND academic_year='$ref_academic_year' AND current_year='$ref_current_year' AND academic_type='$ref_academic_type' AND (roll_no='$s_student' OR roll_no LIKE '$s_student,%' OR roll_no LIKE '%,$s_student' OR roll_no LIKE '%,$s_student,%') ");
$row_btch=mysqli_fetch_array($sql_btch);
$b_course_id=$row_btch['course_id'];
$b_academic_year=$row_btch['academic_year'];
$b_current_year=$row_btch['current_year'];
$b_academic_type=$row_btch['academic_type'];
$b_batch_no=$row_btch['batch_no'];


$reference_input=array();
///////////////Period Details//////////////////////////
$sql_section='SELECT * FROM  period_set_up WHERE course_name="'.$ref_course_name.'" AND  academic_year="'.$b_current_year.'" AND  academic_type="'.$b_academic_type.'" AND from_time!="00:00:00" AND to_time!="00:00:00" AND period_no!="break" AND del!=0';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
     $period_no=$row_section['period_no'];
     $from_time=$row_section['from_time'];
     $to_time=$row_section['to_time'];
     $prd_days=$row_section['p_days'];
     $prd_session=$row_section['session'];
     $reference_input['prd'][$prd_days][$period_no]['f']=$from_time;
     $reference_input['prd'][$prd_days][$period_no]['t']=$to_time;
     $reference_input['prd'][$prd_days][$period_no]['s']=$prd_session;
}

//////////////////////Subject Details //////////////////////

$stemp=explode(',',$rsubject);
$sub_str='';
foreach($stemp as $sub_id)
{
  $sub_id=trim($sub_id);
  if($sub_id)
    $sub_str.=" B.id='$sub_id' OR";
}
if($sub_str)
$sub_str=" AND (".substr($sub_str,0,-2).")";

$result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  subject_master WHERE del=1 AND category='Timetable' ORDER BY category_order ASC");
while(($row_dept=mysqli_fetch_array($result_dept))!=false)
{
  $r_department_name=$row_dept['category_name'];
  $r_id=$row_dept['id'];
  $r_department_name=stripslashes($r_department_name);
  $subject_subcat_array[$r_id]=strtolower($r_department_name);
}

  $sql_sub="SELECT DISTINCT(B.id),  B.s_batch, B.room_no, B.subject_category FROM basic_setup_subject_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.id=B.rid WHERE A.del=1 AND A.academic_year='$b_academic_year' AND A.course_id='$b_course_id' AND A.semester_no='$b_current_year' AND B.del=1 $sub_str";
 
  $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
  $subject_search_str='';
  while(($row_tsection=mysqli_fetch_array($result_sub))!=false)
  {
      $t_sid=$row_tsection[0];
      $t_batch=$row_tsection[1];
      $t_room_no=$row_tsection[2];
      $t_subject_category=$row_tsection[3];
      if($reference_input['room'][$t_room_no]=='')
      $reference_input['room'][$t_room_no]=getRoomNo($t_room_no);

      $reference_input['sub'][$t_sid]=$reference_input['room'][$t_room_no];
      $reference_input['subcat'][$t_sid]=$subject_subcat_array[$t_subject_category];

      if($t_batch==1)
      $subject_search_str.=" (subject_id='$t_sid' AND
      (batch_no='$b_batch_no' OR batch_no LIKE '".$b_batch_no.",%' OR batch_no LIKE '%,".$b_batch_no."' OR batch_no LIKE '%,".$b_batch_no.",%')) OR";
      else
      $subject_search_str.=" (subject_id='$t_sid') OR";
  }
  if($subject_search_str)
  $subject_search_str=" AND (".substr($subject_search_str,0,-2).") ";
//////////////////////// Subject Details////////////////////

$sql_cat='SELECT * FROM basic_setup_stuatt WHERE id="1" ';
$late_permission = mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat));

$from_date_str=$att_from_date=($fmonth);
$to_date_str=$att_to_date=($tmonth);
$report_type=$rtype;

$attendance_body.='
<tr>
<td>'.($counter).'</td>
<td>'.$s_student.'</td>
<td nowrap>'.$staff_name.'</td>
';
$total_att_no_of_days=0;
$total_att_working_days=0;
$total_att_present=0;
$total_att_leave=0;
$total_att_cl=0;
$total_att_el=0;
$total_att_od=0;
$total_att_absent=0;
$total_att_permission=0;
$total_att_late=0;

$attendance_body_theory='';

$attendance_body_practical='';

$total_att_working_days_pra=0;
$total_att_present_pra=0;

// if($report_type=='Overall')
// {
    
  $att_from_date1=strtotime(date('Y-m',$from_date_str).'-01');
  $att_to_date1=strtotime(date('Y-m',$to_date_str).'-01');
            
  $att_current_date=date('Y-m-d',$att_from_date1);
  for($m=$att_from_date1;$m<=$att_to_date1;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 month'))))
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
    $monthly_total_att_leave=0;
    
    $monthly_total_att_presentc=0;
$monthly_total_att_leavec=0;
$monthly_total_working_daysc=0;
    for($ma=$month_att_from;$ma<=$month_att_to;$ma=strtotime(date('Y-m-d',strtotime($matt_current_date.' +1 day'))))
    {
        $matt_current_date=date('Y-m-d',$ma);
        
        $igsCache= new igsCache; 
        $cache_staff=$s_id; 
        $cache_data=$igsCache->getkey($s_id, $ma); 
        if(!$cache_data[0] || $icache==1)
        { 
            $attendance_status = getAttendance($s_id,$s_student,$matt_current_date,$row_btch,$subject_search_str,$late_permission,$reference_input,$ref_course_name); 
            $igsCache->setKey($s_id, $ma, $attendance_status, '', $cache_data[0]); 
        }
        else{
            $attendance_status = $cache_data[1];   
        }  
        $total_att_no_of_days++; 
        
        if($attendance_status['lecture']['a'])   $total_att_absent+=$attendance_status['lecture']['a'];
        if($attendance_status['lecture']['p'])   $monthly_total_att_present+=$attendance_status['lecture']['p']+$attendance_status['lecture']['le'];
        if($attendance_status['lecture']['le'])   $monthly_total_att_leave+=$attendance_status['lecture']['le'];
        if($attendance_status['lecture']['t'])   $monthly_total_working_days+=$attendance_status['lecture']['t'];
        
         if($attendance_status['clinical']['a'])   $total_att_absentc+=$attendance_status['clinical']['a'];
        if($attendance_status['clinical']['p'])   $monthly_total_att_presentc+=$attendance_status['clinical']['p']+$attendance_status['clinical']['le'];
        if($attendance_status['clinical']['le'])   $monthly_total_att_leavec+=$attendance_status['clinical']['le'];
        if($attendance_status['clinical']['t'])   $monthly_total_working_daysc+=$attendance_status['clinical']['t'];
         
         
    }
    $total_att_working_days+=$monthly_total_working_days;
    $total_att_present+=$monthly_total_att_present;
    
    $total_att_working_days_pra+=$monthly_total_working_daysc;
    $total_att_present_pra+=$monthly_total_att_presentc;
    
//$select_query="SELECT subject_id, period FROM timetable_tb WHERE del=1 AND course_id='$b_course_id' AND academic_year='$b_academic_year' AND current_year='$b_current_year' AND academic_type='$b_academic_type' AND from_date<='$att_current_date' AND to_date>='$att_current_date' AND t_day='$att_current_day' AND subject_id!='' AND period!=''   ORDER BY period ASC";

    // $attendance_body.='
    // <td align="right">'.$monthly_total_att_present.'<small>/'.$monthly_total_working_days.'</small></td>';
    
    $thoery_attend=0;
if($monthly_total_att_present>0)
$thoery_attend=round((($monthly_total_att_present)/$monthly_total_working_days)*100);

 $practical_attend=0;
if($monthly_total_att_presentc>0)
$practical_attend=round((($monthly_total_att_presentc)/$monthly_total_working_daysc)*100);
    
    if(in_array("Lecture",$theory_pract))
     {
    $attendance_body_theory.='
    <td class="theory" align="right" style="background-color: #D3ECF780 !important;">'.$thoery_attend.'</td>';
     }
    
    if(in_array("Clinical",$theory_pract))
    {
    $attendance_body_practical.='
    <td class="practical" align="right" style="background-color: #d3f7f3 !important;">'.$practical_attend.'</td>';
    }
    
  }

    
//}

// else {
//   $att_current_date=date('Y-m-d',$att_from_date);
//   for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
//   {
//     $att_current_date=date('Y-m-d',$m);
    
//     $igsCache= new igsCache; 
//     $cache_staff=$s_id; 
//     $cache_data=$igsCache->getkey($s_id, $m); 
//     if(!$cache_data[0] || $icache==1)
//     {     
//         $attendance_status=getAttendance($s_id,$s_student,$att_current_date,$row_btch,$subject_search_str,$late_permission,$reference_input,$ref_course_name);
//         $igsCache->setKey($s_id, $m, $attendance_status, '', $cache_data[0]); 
//     }
//     else{
//         $attendance_status = $cache_data[1];   
//     } 
//     $total_att_no_of_days++;

//     if($attendance_status['a'])   $total_att_absent+=$attendance_status['a'];
//     if($attendance_status['p'])   $total_att_present+=$attendance_status['p']+$attendance_status['le'];
//     if($attendance_status['le'])  $total_att_leave+=$attendance_status['le'];
//     if($attendance_status['t'])   $total_att_working_days+=$attendance_status['t'];
//     $acmd=$attendance_status['i'];

//     $abg='';
//     $att_status=$attendance_status['s'];
//     if(strtolower($att_status)=='h' )
//     {
//       $att_status='H';
//       $abg=' bgcolor="#F8BBCA" ';
//     }

  

//     $attendance_body.='
//     <td '.$abg.' title="'.$attendance_status['st'].'" align="center" class="attInfo" '.($att_status=="H"?'style="display:none;"':'').' '.(($att_status=="H" && $counter==1)?'data-hide="'.$b_course_id.'_'.$b_current_year.'_'.strtolower($b_academic_type).'_'.$m.'"':'').' >'.$att_status.($acmd?'<small style="font-size:8px;" class="hide_abinfo"><br>'.$acmd.'</small>':'').'</td>'; 
//   }
// }
$per_attend='0';
if($total_att_working_days>0)
$per_attend=round((($total_att_present+$total_att_cl+$total_att_el+$total_att_od)/$total_att_working_days)*100);

$pra_attend=0;
if($total_att_working_days_pra>0)
$pra_attend=round((($total_att_present_pra)/$total_att_working_days_pra)*100);

///////////////////Get Remaining CL EL OD/////////////////////
$att_current_date=date('Y-m-d',$att_from_date);



$total_leave=0;




$attendance_body.=$attendance_body_theory;

if(in_array("Lecture",$theory_pract))
{
$attendance_body.='
<td class="theory" align="right" style="background-color: #D3ECF780 !important;">'.$per_attend.'</td>';
}
$attendance_body.=$attendance_body_practical;

if(in_array("Clinical",$theory_pract))
{
$attendance_body.='<td class="practical" align="right" style="background-color: #d3f7f3 !important;">'.$pra_attend.'</td>';
}

$attendance_body.='</tr>  ';//<td align="right">'.$per_attend.'</td>




}

$fresult[0]=$attendance_body;

}
echo json_encode($fresult);

function getAttendance($s_id,$s_student,$att_current_date,$row_btch,$subject_search_str,$late_permission,$ref_input,$ref_course_name)
{
  $b_course_id=$row_btch['course_id'];
  $b_academic_year=$row_btch['academic_year'];
  $b_current_year=$row_btch['current_year'];
  $b_academic_type=$row_btch['academic_type'];
  $b_batch_no=$row_btch['batch_no'];
  $b_course_name=$ref_course_name;


  $sql_section='SELECT * FROM  period_set_up WHERE course_name="'.$b_course_name.'" AND  academic_year="'.$b_current_year.'" AND  academic_type="'.$b_academic_type.'" AND from_time!="00:00:00" AND to_time!="00:00:00"  AND del!=0 ORDER BY p_days ASC, p_order ASC';


  $l_permission_time=htom($late_permission['permission_time']);
  $l_late_time=htom($late_permission['late_time']);
  $l_sat_time=$late_permission['sat_time'];
  $att_current_day=strtolower(date('l',strtotime($att_current_date)));

  $row_academic_aca=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT academic_events, comments, course_type FROM  academic_calender_tb where  academic_date='$att_current_date'   AND del=1"));
  $academic_events =$row_academic_aca['academic_events'];
  $academic_comments =$row_academic_aca['comments'];
  $academic_class_list=$row_academic_aca['course_type'];
  $academic_class_array=explode(',,,',$academic_class_list);
  $class_contain=0;
  if($academic_class_list=='' || in_array($b_course_name,$academic_class_array)==true)
  $class_contain=1;
    
  $academic_events=strtolower(substr($academic_events,0,7));
  $attendance_status=array();
//   $attendance_status['s']="-";
//   $attendance_status['p']=0;
//   $attendance_status['a']=0;
//   $attendance_status['t']=0;
  if(($academic_events=='working' && $class_contain==1) || ($academic_events=='holiday' && $class_contain==0)) {

    $f_attendance=array();
    //echo "SELECT r_session, m_att, status  FROM stu_leave_request_more WHERE del=1 AND req_date='$att_current_date' AND student_id='$s_id' AND (r_session='fullday' OR r_session='forenoon') AND status =1<br>";
    $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT r_session, m_att, status  FROM stu_leave_request_more WHERE del=1 AND req_date='$att_current_date' AND student_id='$s_id' AND (r_session='fullday' OR r_session='forenoon') AND status =1"); 
    if(mysqli_num_rows($sql_l)>0)
    {
    $row_1=mysqli_fetch_array($sql_l);
    $ases=$row_1['r_session'];
    $f_attendance[$ases]=$row_1['m_att']; 
    }


    $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT r_session, m_att, status  FROM stu_leave_request_more WHERE del=1 AND req_date='$att_current_date' AND student_id='$s_id' AND (r_session='fullday' OR r_session='afternoon') AND status =1"); 
    if(mysqli_num_rows($sql_l)>0)
    {
    $row_1=mysqli_fetch_array($sql_l); 
    $ases=$row_1['r_session'];
    $f_attendance[$ases]=$row_1['m_att']; 
    }
    
    $f_info='';
    if($f_attendance['fullday'] || $f_attendance['forenoon']==$f_attendance['afternoon']){ 
          $f_info=ucwords(($f_attendance['fullday']?$f_attendance['fullday']:$f_attendance['forenoon'])).', ';
    }
    else
    {
        if($f_attendance['forenoon'])
        $f_info.='F:'.ucwords($f_attendance['forenoon']).', ';
        if($f_attendance['afternoon'])
        $f_info.='A:'.ucwords($f_attendance['afternoon']).', ';
    } 
    $f_info=substr($f_info,0,-2);
      

    $prd_str='';
    $sql_tsub=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT subject_id, period FROM timetable_tb WHERE del=1 AND course_id='$b_course_id' AND academic_year='$b_academic_year' AND current_year='$b_current_year' AND academic_type='$b_academic_type' AND from_date<='$att_current_date' AND to_date>='$att_current_date' AND t_day='$att_current_day' AND subject_id!='' AND period!='' $subject_search_str  ORDER BY period ASC");
    
      
  $prd_count=0;
  $m_flag=array();
    while(($row_query=mysqli_fetch_array($sql_tsub))!=false)
    {
      $subject_id=$row_query[0];
      $period=$row_query[1];
      $machine_id=$ref_input['sub'][$subject_id];
      $a_from_time=$ref_input['prd'][$att_current_day][$period]['f'];
      $a_to_time=$ref_input['prd'][$att_current_day][$period]['t'];
      $a_session=$ref_input['prd'][$att_current_day][$period]['s'];
      $sub_cat=$ref_input['subcat'][$subject_id];
      //$prd_str.=$att_current_day.":".$period.":".$a_from_time.", ";
      
      if($f_attendance['fullday']){
          $f_leave_app=strtolower($f_attendance['fullday']); 
      }  
      else if($b_course_name=='P.G' && $prd_count==0){
        $f_leave_app=strtolower($f_attendance['forenoon']); 
      }    
      else if($b_course_name=='P.G' && $prd_count==1){ 
        $f_leave_app=strtolower($f_attendance['afternoon']); 
      }  
      if($f_attendance[$a_session] && $f_leave_app==''){
        $f_leave_app=strtolower($f_attendance[$a_session]); 
      }  
      

      if($f_leave_app){ 
        if($b_course_name=='P.G'){
         if($prd_count<2)
         {
          if($f_leave_app=='le')
          {
            $m_flag[$prd_count]='le';
            $attendance_status[$sub_cat] ['le']+=0.5;  
          }
          else
          {
            $m_flag[$prd_count]='p';
            $attendance_status[$sub_cat]['p']+=0.5;   
          }
            $attendance_status [$sub_cat]['t']+=0.5; 
         }
        }
        else{ 
          if($f_leave_app=='le')
          {
            $prd_str.="l";
            $attendance_status [$sub_cat]['le']++;
          }
          else
          {
            $prd_str.="X";
            $attendance_status [$sub_cat]['p']++;  
          } 
          $attendance_status [$sub_cat]['t']++;
        } 
        $attendance_status [$sub_cat]['i']=$f_info;
      }  
      else
      {
      $sql_att_check="SELECT att_absent, att_present FROM student_att_tb WHERE
  del=1 AND
  academic_date='$att_current_date' AND
  academic_year ='$b_academic_year' AND
  academic_type ='$b_academic_type' AND 
  course_id ='".$b_course_id."'  AND
  current_year = '".$b_current_year."' AND
  att_period='$period'";
  $result_att_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_att_check);
  $row_att_check=mysqli_fetch_array($result_att_check);
  $f_present_list=explode(',',strtolower($row_att_check['att_present']));
    if(in_array(strtolower($s_student),$f_present_list)==true)
    {
      if($b_course_name=='P.G'){
       if($prd_count<2)
       {
        $m_flag[$prd_count]='p';
        $attendance_status [$sub_cat]['p']+=0.5; 
        $attendance_status [$sub_cat]['t']+=0.5; 
       }
      }
      else{
      $prd_str.="X";
      $attendance_status [$sub_cat]['p']++; 
      $attendance_status [$sub_cat]['t']++;
      }  
    }
    else{

      


        
      if($machine_id && $a_from_time && $a_to_time)
      {
        $a_from_time=$att_current_date.' '.$a_from_time;
        $a_to_time=$att_current_date.' '.$a_to_time;
        $a_from_time=date('Y-m-d H:i:s',strtotime($a_from_time." -10 minutes"));
        $a_to_time=date('Y-m-d H:i:s',strtotime($a_to_time));
        $tbl_name='punchtimedetails_'.date('Y',strtotime($att_current_date)).ceil(date('m',strtotime($att_current_date))/4);
        $exam_id='';
        if($sub_cat=='e-learning'){ 
          $in_sql=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id  FROM activity_task_tb WHERE 
          exam_date='$att_current_date' AND
          academic_year ='$b_academic_year' AND
          course_type ='$b_academic_type' AND 
          course_id ='$b_course_id'  AND
          current_year = '$b_current_year' AND
          exam_period='$period' AND
          subject_id='$subject_id'
          ")); 
          $exam_id=$in_sql[0];
        } 
        if($exam_id)
          $in_sql=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM activity_answer_tb WHERE del=1 AND register_no='$s_student' AND exam_id='$exam_id' ")); 
        else 
          $in_sql=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT p_date  FROM $tbl_name WHERE p_date>='$a_from_time' AND p_date<='$a_to_time' AND tktno='$s_student' $machine_id ")); 
     if($b_course_name=='P.G'){
       if($prd_count<2)
       { 
        if($in_sql>0)
        {
          $m_flag[$prd_count]='p';
          $attendance_status [$sub_cat]['p']+=0.5;
        }
        else
        { 
          $m_flag[$prd_count]='a';
          $attendance_status [$sub_cat]['a']+=0.5;
        }
        $attendance_status [$sub_cat]['t']+=0.5;  
       }
      }
      else{
      if($in_sql>0)
      {
        $prd_str.="X";
        $attendance_status [$sub_cat]['p']++;
      }
      else
      {
        $prd_str.="a";
        $attendance_status [$sub_cat]['a']++;
      }
      $attendance_status [$sub_cat]['t']++;
      }  
      }
    }
    }
    $prd_count++;
    }
  
  $sub_cat='testing';
  if($b_course_name=='P.G') 
  $attendance_status [$sub_cat] ['s']=call_attendance_flag($m_flag[0],$m_flag[1]);
   
    if($prd_str)
    $attendance_status [$sub_cat]['s']=$prd_str;

  }
  else {
    $attendance_status [$sub_cat]['s']='h';
  }

  return $attendance_status;

}
function getRoomNo($i_room_no)
{

  $row_room=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT machine_id, room_name from rooms_tb where del=1 AND id='$i_room_no'"));
  $machine_id=$row_room[0];
  $room_name=$row_room[1];
  $machine_array_string='';
  if($machine_id)
  {
    $machine_id_list=explode(',',$machine_id);
    foreach($machine_id_list as $mid)
    {
      $mid=trim($mid);
      if($mid)
      $machine_array_string.=" flag='$mid' OR";
    }
  }
  if($room_name)
  {
    $machine_id_list=explode(',',$room_name);
    foreach($machine_id_list as $mid)
    {
      $mid=trim($mid);
      if($mid)
      $machine_array_string.=" flag='$mid' OR";
    }
  }
  if($machine_array_string)
  {
    $machine_array_string=" AND ( ".substr($machine_array_string,0,-2)." )";
  }
  return $machine_array_string;
}
function htom($time)
{
  $time_split=explode(':',$time);
  $ftime=($time_split[0]*60)+$time_split[1];
  return $ftime;
}
function call_attendance_flag($m_flag,$e_flag)
{

    $flag=$m_flag.'-'.$e_flag;


    switch ($m_flag) {
    case 'p':
        $flag= '/';
        break;
    case 'a':
        $flag= 'a';
        break;
    case 'le':
        $flag= 'l';
        break;
    case 'pe':
    $flag= '/';
    break;
    case 'la':
        $flag ='/';
        break;
    case 'H':
        $flag ='h';
        break;
    case 'h':
        $flag ='h';
        break;
    case '':
        $flag ='-';
        break;
    }
    switch ($e_flag) {
    case 'p':
        $flag.= "\\";
        break;
    case 'a':
        $flag.= 'a';
        break;
    case 'le':
        $flag.= 'l';
        break;
    case 'pe':
        $flag.= '\\';
        break;
    case 'la':
        $flag.="\\";
        break;
    case 'H':
        $flag.='h';
        break;
    case 'h':
        $flag.='h';
        break;
    case '':
        $flag.='-';
        break;
    }
    if($flag=='/\\')
    $flag='X';
    else if($flag=='aa')
    $flag='a';
    else if($flag=='ll')
    $flag='l';
    else if($flag=='lala')
    $flag='la';
    else if($flag=='pp')
    $flag='p';
    else if($flag=='hh')
    $flag='h';
    else if($flag=='--')
    $flag='-';

    return $flag;
}

 ?>
