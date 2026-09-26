<?PHP
session_start();
if(!$_SESSION['tvusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysql_query($sql_c_academic);
$row_c_academic=mysql_fetch_array($result_c_academic);
$academic_year_ref['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_ref['P.G']=$row_c_academic['pg_academic_year'];
$academic_date=date('Y-m-d'); 
$request_option=$_REQUEST['report'];
$request_refresh=$_REQUEST['r_refresh']+0;

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
		<?PHP echo $basic_style_details_array['basic']; ?>
	 <style>
  .table td, .table th{ padding:5px 10px 0px 5px !important; border-color:rgba(120, 47, 47, 0.1) !important;}
 .table td p{ margin: 6px 0px 3px !important; }
.att_in_header{ background: #DA0000; color:#FFF; text-align:center;}
.att_in_body{ background: #F80000; color:#FFF; text-align:right; }
.att_out_header{ background: #FCB322; color:#000; text-align:center;}
.att_out_body{ background: #F8D347; color:#000; text-align:right; }
.att_work_header{ background: #EF410A; text-align:right; }
.att_work_body{ background: #EF5829; text-align:right; }
.att_in_header.ar, .att_out_header.ar{ text-align:right;}
.att_in_body.trans{background:rgba(255, 24, 24, 0.9);}
.att_out_body.trans{background: rgba(248,211,71,0.7); }
  </style>
  </head>

<body> 
 
  <section id="container" class="">
<!--header start-->
<?PHP  require('header.php'); ?> 
<?PHP  require('sidebar.php'); ?> 
<section class=" wrapper"> 
<div class="row"> 
<aside class="profile-info container row">  

<? 
 $file_name='cache/wd_'.md5($request_option).'.txt';
 $file_content='';

 
    if($request_option=='staff_attendance' || $request_option=='staff_incampus' || $request_option=='staff_leave_request')
    {  
     $file_name1='cache/wd_'.md5('staff_attendance').'.txt'; 
     $file_name2='cache/wd_'.md5('staff_incampus').'.txt'; 
     $file_name3='cache/wd_'.md5('staff_leave_request').'.txt';
     if(file_exists($file_name) && $request_refresh==0)
     {
     $file_content=file_get_contents($file_name); 
     }
     else
     {
      $file_content1=staff_attendance($academic_date); 
      file_put_contents($file_name1, utf8_encode($file_content1[0])); 
      file_put_contents($file_name2, utf8_encode($file_content1[1])); 
      file_put_contents($file_name3, utf8_encode($file_content1[2])); 
      
      if($request_option=='staff_attendance') $file_content=$file_content1[0]; 
      else if($request_option=='staff_incampus') $file_content=$file_content1[1]; 
      else $file_content=$file_content1[2]; 
     }
    }
    else if($request_option=='intenship_attendance')
    { 
     
      $file_content=attendance_details($academic_date,$academic_year_ref); 
      file_put_contents($file_name, utf8_encode($file_content));  
      
    } 
    else if($request_option=='gents_hostel_attendance')
    { 
      $student_hostel=student_hostel_details($academic_date,$academic_year_ref);
      $file_content=student_hostel_att_details($academic_date,$academic_year_ref,'male',$student_hostel[1]);  
    }
    else if($request_option=='ladies_hostel_attendance')
    { 
      $student_hostel=student_hostel_details($academic_date,$academic_year_ref);
      $file_content=student_hostel_att_details($academic_date,$academic_year_ref,'female',$student_hostel[1]);     
    }
    else if($request_option=='staff_strength')
    {  
      $file_content=staff_details($academic_date);     
    }
    else if($request_option=='student_strength')
    {  
      $file_content1=student_details($academic_date,$academic_year_ref); 
      $file_content= $file_content1[0];
    }
    else if($request_option=='staff_current')
    {  
      $file_content=staff_current($academic_date,$academic_year_ref,'');  
    }
    
 
 
 echo $file_content;

?> 

</aside>   
</div>      
</section>   
</section>      

<?
echo $basic_js_details_array['basic'];?> 
</body>
</html>


<?
 
function attendance_details($current_date,$academic_year_array)
{
  $period_day=date('l',strtotime($current_date));
  $period_day_string=' AND (p_days="'.$period_day.'" OR p_days LIKE "'.$period_day.',%" OR p_days LIKE "%,'.$period_day.'" OR p_days LIKE "%,'.$period_day.',%")';

  
  $total_present_details=array();

  $sql_query=mysql_query("SELECT id, machine_id, room_name from  rooms_tb where del=1");
  $machine_array=array();
  $room_array=array();
  while(($row_room=mysql_fetch_array($sql_query))!==false)
  {
    $room_id=$row_room[0];
    $machine_id=$row_room[1];
    $room_name=$row_room[2];
    $machine_array_string='';
    if($room_id && $machine_id)
    {
      $machine_id_list=explode(',',$machine_id);
      foreach($machine_id_list as $mid)
      {
        $mid=trim($mid);
        if($mid)
        $machine_array_string.=" flag='$mid' OR";
      }
    }
    if($room_id && $room_name)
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
      $machine_array[$room_id]=$machine_array_string;
    }

  }

 

//////////////////////////Internship Details///////////////////////////////


$idepartment_array=array();
$sql_section=mysql_query('SELECT * FROM  master_setup WHERE category="Internship Department"  AND del!=0 ORDER BY category_order ASC');
while(($row_section=mysql_fetch_array($sql_section))!==false)
{
$a_id=$row_section['id'];
$category_name=$row_section['category_sname'];
$idepartment_array[$a_id]=$category_name;
}
$sql_cat='SELECT * FROM basic_setup_stuatt WHERE id="1" ';
$late_permission = mysql_fetch_array(mysql_query($sql_cat));

$l_permission_time=t_to_m($late_permission['permission_time']);
$l_late_time=t_to_m($late_permission['late_time']);
$l_sat_time=$late_permission['sat_time'];

  $sql_query=mysql_query('SELECT * FROM  internship_timetable WHERE del=1 AND  from_date<="'.$current_date.'" AND to_date>="'.$current_date.'" ORDER BY academic_year ASC');
  $total_intern_student=0;
  $total_intern_in=0;
  $total_intern_out=0;
  $total_intern_lp=array();
  $intern_attendance_details='';
  $total_intern=array();
  $fill_reg_no=array();
  while(($row_query=mysql_fetch_array($sql_query))!==false)
  {
    $i_course_id=$row_query['course_id'];
    $i_academic_year=$row_query['academic_year'];
    $i_current_year=$row_query['current_year'];
    $i_academic_type=$row_query['academic_type'];
    $i_batch_no=$row_query['batch_no'];
    $i_department=$row_query['department'];
    $i_from_time=$row_query['from_time'];
    $i_to_time=$row_query['to_time'];
    $i_room_no=$row_query['room_no'];

    if(strtolower(date('l',strtotime($current_date)))=='saturday')
    $i_to_time=$l_sat_time;


    $machine_id=$machine_array[$i_room_no];

    $sql_stu=mysql_fetch_array(mysql_query('SELECT roll_no FROM  basic_subject_batch_tb WHERE del=1 AND  course_id="'.$i_course_id.'" AND academic_year="'.$i_academic_year.'" AND current_year="'.$i_current_year.'" AND academic_type="'.$i_academic_type.'" AND batch_no="'.$i_batch_no.'"'));
    $student_regno=$sql_stu[0];

    if($student_regno && $machine_id)
    {

      $i_ftime=$current_date.' '.$i_from_time;
      $i_ttime=$current_date.' '.$i_to_time;

      $f_present_time=strtotime($i_ftime);
      $f_late_time=strtotime($i_ftime." +".$l_late_time." minutes");
      $f_permission_time=strtotime($i_ftime." +".$l_permission_time." minutes");

      $t_present_time=strtotime($i_ttime);
      $t_late_time=strtotime($i_ttime." -".$l_late_time." minutes");
      $t_permission_time=strtotime($i_ttime." -".$l_permission_time." minutes");

      $intern_in_from=date('Y-m-d H:i:s',$f_permission_time);
      $intern_in_to=date('Y-m-d H:i:s',$t_permission_time);


    $student_regno_list=explode(',',$student_regno);
    $reg_no_tmp=implode("' OR tktno='",$student_regno_list);
    if(trim(str_replace("' OR tktno='",'',$reg_no_tmp)))
    $reg_no_list=" AND (tktno='$reg_no_tmp') ";
    $reg_no_list1=str_replace("tktno='", "B.register_no='",$reg_no_list);


    $in_tot=sizeof($student_regno_list)+0;
    $intern_in=0;
    $intern_out=0;
    $intern_lp=array();
    $intern_in_sql=mysql_query("SELECT DISTINCT(tktno),p_date  FROM punchtimedetails WHERE DATE(p_date)='$current_date' AND p_date<='$intern_in_from' $machine_id $reg_no_list ORDER BY p_date ASC");
    while(($irow=mysql_fetch_array($intern_in_sql))!==false)
    {
        $tktno=$irow[0];
        $tdate=strtotime($irow[1]);
        if(in_array($tktno,$fill_reg_no['m'])==false){
        $intern_in++;
          $fill_reg_no['m'][]=$tktno;
        if($tdate<=$f_present_time)
        $intern_lp['mp']++;
        else if($tdate<=$f_late_time)
        $intern_lp['mla']++;
        else if($tdate<=$f_permission_time)
        $intern_lp['mpe']++;
        }
    }

    $intern_out_sql=mysql_query("SELECT DISTINCT(tktno),p_date  FROM punchtimedetails WHERE  DATE(p_date)='$current_date' AND p_date>='$intern_in_to' $machine_id $reg_no_list ORDER BY p_date ASC");
    while(($irow=mysql_fetch_array($intern_out_sql))!==false)
    {
        $tktno=$irow[0];
        $tdate=strtotime($irow[1]);
        if(in_array($tktno,$fill_reg_no['e'])==false){
          $fill_reg_no['e'][]=$tktno;
        $intern_out++;


        if($tdate>=$t_present_time)
        $intern_lp['ep']++;
        else if($tdate>=$t_late_time)
        $intern_lp['ela']++;
        else if($tdate>=$t_permission_time)
        $intern_lp['epe']++;
        }
    }
    /////////////////////Leave Apply//////////////////

    }



    $total_intern_student+=$in_tot;
    $total_intern_in+=$intern_in;
    $total_intern_out+=$intern_out;
 


    $total_intern[$i_department]['in']+=$intern_in;
    $total_intern[$i_department]['out']+=$intern_out;
    $total_intern[$i_department]['total']+=$in_tot;
 
 
  }
  $intern_attendance_details=$intern_attendance_details1=$intern_attendance_details2='';
 
 

 

$last_atime=mysql_fetch_array(mysql_query("SELECT log_timestamp FROM log_tb WHERE log_page='cron' AND log_operation='Sync' ORDER BY log_timestamp DESC LIMIT 0,1"));

$attendance_details= '<div class="col-sm-4 dashboard-container">
  <section class="panel">
  <div class="revenue-head">
      <span>
          <i class="icon-bar-chart"></i>
      </span>
      <h3>Internship Attendance</h3>
  </div>
  <div class="dashboard-panel no-padding">
  <div class="weather-bg">
      <div class="panel-body">
          <div class="row">
              <div class="col-xs-6">
                Clock IN
                <div class="degree cinfo" onclick="call_internatt(\'\',\''.strtotime($current_date).'\',\'in\')">
                      '.($total_intern_in+0).'
                </div>
              </div>
              <div class="col-xs-6 border-left">
                Clock Out
                <div class="degree cinfo" onclick="call_internatt(\'\',\''.strtotime($current_date).'\',\'out\')">
                      '.($total_intern_out+0).'
                </div>
              </div>
          </div>
      </div>
  </div>
  <footer class="weather-category">
      <ul>
          <li>
              of '.($total_intern_student+0).'
              <small style="font-size:11px; color:#333; line-height:30px;"> <br> Last sync: '.date('d-m-Y h:i a',strtotime($last_atime[0])).'</small>
          </li>
      </ul>
  </footer>
   </div>
  </section>
</div>';
   
return $attendance_details;

}

function student_details($current_date,$academic_year_array)
{
$final_course_list=array();
$total_student=array('t'=>0,'m'=>0,'f'=>0);
$final_course_details='';
$year_str=array('0'=>'','1'=>'I - ','2'=>'II - ','3'=>'III - ','4'=>'IV - ','5'=>'Int. - ','6'=>'VI - ','7'=>'VII - ','8'=>'VIII - ','9'=>'IX - ','10'=>'X - ');
$final_course_list['ystr']=$year_str;
$class_type_array=array(
  'R' => " AND B.academic_type!='break' AND B.academic_type!='additional' ",
  'A' => " AND B.academic_type='additional' ",
  'B' => " AND B.academic_type='break' ");

$sql_course=mysql_query("SELECT DISTINCT(course_name) FROM basic_setup_course_tb WHERE del=1 ORDER BY c_order ASC");
while(($row_course=mysql_fetch_array($sql_course))!==false)
{
$ref_course_name=$row_course[0];
$academic_year_ref=$academic_year_array[$ref_course_name];
$a_year_temp1=explode('-',$academic_year_ref);
$a_year_1=$a_year_temp1[0];

$sql_degree=mysql_query('SELECT * FROM basic_setup_course_tb WHERE course_name="'.$ref_course_name.'"   AND del=1 ORDER BY course_name ASC');
if(mysql_num_rows($sql_degree)>0)
{

$final_course_details_temp='';
$total_student_temp=array('t'=>0,'m'=>0,'f'=>0);
while(($row_degree=mysql_fetch_array($sql_degree))!==false)
{
$course_id=$row_degree['id'];
$semester_per_year=$row_degree['semester_per_year'];
$course_duration=$row_degree['course_duration'];
$degree_name=$row_degree['degree_name'];
$department_short_name=$row_degree['department_short_name'];
$full_part_time=$row_degree['full_part_time'];
$s_year=$a_year_1;
if($full_part_time=='Part Time')
$full_part_time=' (P)';
else
$full_part_time='';
if($final_course_list['max']=='' || $final_course_list['max']<$course_duration)
$final_course_list['max']=$course_duration;
$cx=0;
for($cx=1;$cx<=$course_duration;$cx++)
{
$f_count=0;
$m_count=0;
$final_course_details_temp1='';
foreach($class_type_array as $ft_txt => $ft_str)
{
$m_result_stu=mysql_fetch_array(mysql_query("SELECT count(A.id) FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND A.course_id='$course_id' AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$current_date') AND A.student_gender='Male' AND B.del=1 AND B.academic_year='$academic_year_ref'  AND B.current_year='$cx' $ft_str"));
$f_result_stu=mysql_fetch_array(mysql_query("SELECT count(A.id) FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND A.course_id='$course_id' AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$current_date') AND A.student_gender='Female' AND B.del=1 AND B.academic_year='$academic_year_ref' AND B.current_year='$cx' $ft_str"));

$f_count+=$f_result_stu[0];
$m_count+=$m_result_stu[0];
$final_course_details_temp1.='<tr class="td_bottom_border">
<td height="20"><small>'.$ft_txt.'</small></td>
<td  style="text-align:right; padding-right:15px;"><span class="cinfo"  onclick="callstudent(\''.$course_id.'\',\''.$cx.'\',\''.$current_date.'\',\'t\',\''.$ft_txt.'\')">'.($m_result_stu[0]+$f_result_stu[0]).'</span></td>
<td  style="text-align:right; padding-right:15px;"><span class="cinfo"  onclick="callstudent(\''.$course_id.'\',\''.$cx.'\',\''.$current_date.'\',\'m\',\''.$ft_txt.'\')">'.$m_result_stu[0].'</span></td>
<td  style="text-align:right; padding-right:15px;"><span class="cinfo"  onclick="callstudent(\''.$course_id.'\',\''.$cx.'\',\''.$current_date.'\',\'f\',\''.$ft_txt.'\')">'.$f_result_stu[0].'</span></td>
</tr>';

}


$t_count=$f_count+$m_count;

$final_course_list['course'][$ref_course_name][$course_id][$cx]['year']=$year_str[($cx)];
$final_course_list['course'][$ref_course_name][$course_id][$cx]['t']=$t_count;
$final_course_list['course'][$ref_course_name][$course_id][$cx]['m']=$m_count;
$final_course_list['course'][$ref_course_name][$course_id][$cx]['f']=$f_count;
$final_course_list['degree'][$course_id]['degree']=$degree_name;
$final_course_list['degree'][$course_id]['department']=$department_short_name;
$final_course_list['degree'][$course_id]['name']=$degree_name.' '.$department_short_name.$full_part_time;

$final_course_list['ayear'][$ref_course_name][]=$cx;

$final_course_details_temp.='<tr class="td_bottom_border">
<td rowspan="4"><p class="class_name" style="padding-left:10px;">'.$year_str[$cx].' '.$degree_name.' '.$department_short_name.$full_part_time.'</p></td>
<td></td>
<td  style="text-align:right; padding-right:15px;"><p class="class_name cinfo"  onclick="callstudent(\''.$course_id.'\',\''.$cx.'\',\''.$current_date.'\',\'t\',\'\')"><strong>'.$t_count.'</strong></p></td>
<td  style="text-align:right; padding-right:15px;"><p class="class_name cinfo"  onclick="callstudent(\''.$course_id.'\',\''.$cx.'\',\''.$current_date.'\',\'m\',\'\')"><strong>'.$m_count.'</strong></p></td>
<td  style="text-align:right; padding-right:15px;"><p class="class_name cinfo"  onclick="callstudent(\''.$course_id.'\',\''.$cx.'\',\''.$current_date.'\',\'f\',\'\')"><strong>'.$f_count.'</strong></p></td>
</tr>'.$final_course_details_temp1;

$total_student_temp['t']+=$t_count;
$total_student_temp['m']+=$m_count;
$total_student_temp['f']+=$f_count;
}
}
if($final_course_details_temp)
{
  $final_course_details.='<tr class="td_bottom_border"  bgcolor="#F0F0F0">
  <td colspan="2"><p class="class_name" style="padding-left:10px;"><strong>  '.$ref_course_name.'</strong></p></td>

  <td  style="text-align:right; padding-right:15px;"><p class="class_name cinfo"  onclick="callscourse(\''.$ref_course_name.'\',\''.$current_date.'\',\'t\')"><strong>'.$total_student_temp['t'].'</strong></p></td>
  <td  style="text-align:right; padding-right:15px;"><p class="class_name cinfo"  onclick="callscourse(\''.$ref_course_name.'\',\''.$current_date.'\',\'m\')"><strong>'.$total_student_temp['m'].'</strong></p></td>
  <td  style="text-align:right; padding-right:15px;"><p class="class_name cinfo"  onclick="callscourse(\''.$ref_course_name.'\',\''.$current_date.'\',\'f\')"><strong>'.$total_student_temp['f'].'</strong></p></td>
  </tr>'.$final_course_details_temp;

  $total_student['t']+=$total_student_temp['t'];
  $total_student['m']+=$total_student_temp['m'];
  $total_student['f']+=$total_student_temp['f'];
}

}
}

$final_course_details='
<div class="col-sm-4 dashboard-container">
  <section class="panel">
      <div class="revenue-head">
          <span>
              <i class="icon-users"></i>
          </span>
          <h3>Student Details</h3>
          <span class="rev-combo pull-right">
            '.($total_student['t']).'
          </span>
      </div>
<div class="dashboard-panel"><table width="283" cellpadding="0" cellspacing="0" class="table table-bordered">
<tr class="td_head_color">
      <th width="130"  colspan="2"><p class="staff_period">Class</p></th>
  <th width="55"  align="center" ><p class="staff_period" title="Total">#T</p></th>
      <th width="55"  align="center"><p class="staff_period" title="Boys">#B</p></th>
  <th width="55"  align="center" ><p class="staff_period" title="Girls">#G</p></th>
      </tr>
      <tr class="td_bottom_border" bgcolor="#F4F4F4">
      <td  colspan="2"><p class="class_name" style="padding-left:10px;">  <strong>Total</strong></p></td>
      <td  style="text-align:right; padding-right:15px;"><p class="class_name"><strong>'.$total_student['t'].'</strong></p></td>
      <td  style="text-align:right; padding-right:15px;"><p class="class_name"><strong>'.$total_student['m'].'</strong></p></td>
      <td  style="text-align:right; padding-right:15px;"><p class="class_name"><strong>'.$total_student['f'].'</strong></p></td>
      </tr>
        '.$final_course_details.' </table></div></section>
</div>';
if(sizeof($final_course_list['ayear'])>0)
{
  foreach($final_course_list['ayear'] as $cname => $cayear)
  {
  $final_course_list['ayear'][$cname]=array_unique($final_course_list['ayear'][$cname]);
  sort($final_course_list['ayear'][$cname]);
  }
}


return  array($final_course_details,$final_course_list);
}

function staff_details($current_date)
{
$sql_staff="SELECT COUNT( A.id ) , B.category_name, B.id
FROM staff_profile_tb AS A
INNER JOIN edu_setup_tb AS B ON A.job_category = B.id
WHERE A.del =1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$current_date')
AND B.category = 'Category'
GROUP BY B.id
ORDER BY B.category_order ASC ";
$final_info_temp='<tr class="td_head_color">
      <th width="190" ><p class="staff_period">Category</p></th>
      <th  align="right" width="100" ><p class="staff_period" >#T</p></th>
      </th>';
$result_staff=mysql_query($sql_staff);
$total_staff=0;
while(($row_staff=mysql_fetch_array($result_staff))!==false)
{
  $category_count=$row_staff[0];
  $category_name=$row_staff[1];
  $category_id=$row_staff[2];

  $final_info_temp.='<tr class="td_bottom_border">
  <td ><p class="class_name" style="padding-left:10px;">'.stripslashes($category_name).'</p></td><td width="'.$col_width.'"  style="text-align:right; padding-right:15px;"><p class="class_name cinfo"  onclick="callstaff(\''.$category_id.'\',\''.$current_date.'\')">'.$category_count.'</p></td></tr>';
  $total_staff+=$category_count;
}

$final_course_details='
<div class="col-sm-4 dashboard-container">
  <section class="panel">
  <div class="revenue-head">
      <span>
          <i class="icon-users"></i>
      </span>
      <h3>Staff Details</h3>
      <span class="rev-combo pull-right">
        '.($total_staff).'
      </span>
  </div>
<div class="dashboard-panel"><table width="283" cellpadding="0" cellspacing="0" class="table table-bordered">

        '.$final_info_temp.' </table></div></section>
</div>';

return $final_course_details;
}

function staff_attendance($current_date)
{
  $total_staff_count=0;
  $total_in_count=0;
  $total_out_count=0;
  include_once('staff_attendance.php');

  $attendance_details[1]='
  <div class="col-sm-12 dashboard-container">
    <section class="panel">
        <div class="revenue-head">
            <span>
                <i class="icon-user-following"></i>
            </span>
            <h3>Staff Att. (Incampus)</h3>
        </div>
  <div class="dashboard-panel"><table width="283" cellpadding="0" cellspacing="0" class="table table-bordered staff_attendance">
  <tr class="td_head_color">
    <th width="40" rowspan="2">Cat.</th>
    <th width="30" rowspan="2" title="Total">#T</th>
    <th width="30" rowspan="2" title="Working" class="att_work_header">#W</th>
    <th colspan="3" class="text-center att_in_header" height="10" >Clock In</th>
    <th colspan="3" class="text-center att_out_header">Clock Out</th>
    </tr>
    <tr class="td_head_color">
    <th width="20" height="10" title="IN" class="att_in_header">I</th>
    <th width="20" title="Late" class="att_in_header">L</th>
    <th width="20" title="Premission" class="att_in_header">P</th>
    <th width="20" title="Out" class="att_out_header">O</th>
    <th width="20" title="Late" class="att_out_header">L</th>
    <th width="20" title="Premission" class="att_out_header">P</th>
    </tr>';

    $attendance_details[2]='
    <div class="col-sm-12 dashboard-container">
      <section class="panel">
          <div class="revenue-head">
              <span>
                  <i class="icon-user-unfollow"></i>
              </span>
              <h3>Staff Leave Request</h3>
          </div>
    <div class="dashboard-panel"><table width="283" cellpadding="0" cellspacing="0" class="table table-bordered staff_attendance">
    <tr class="td_head_color">
      <th width="40" rowspan="2">Cat.</th>
      <th width="30" rowspan="2" title="Total">#T</th>
      <th width="30" rowspan="2" title="Working" class="att_work_header">#W</th>
      <th colspan="3" class="text-center att_in_header" height="10" >Clock In</th>
      <th colspan="3" class="text-center att_out_header">Clock Out</th>
      </tr>
      <tr class="td_head_color">
      <th width="20" height="10" title="Not Showing" class="att_in_header">N</th>
      <th width="20" title="Leave" class="att_in_header">L</th>
      <th width="20" title="Waiting for Approval" class="att_in_header">A</th>
      <th width="20" title="Not Showing" class="att_out_header">N</th>
      <th width="20" title="Leave" class="att_out_header">L</th>
      <th width="20" title="Waiting for Approval" class="att_out_header">A</th>
      </tr>';
  $category_wise_att=array();
  $total_att_array=array();
  $sql_staff=mysql_query("SELECT  A.id , A.staff_id, A.att_category, B.category_sname, B.id
  FROM staff_profile_tb AS A
  INNER JOIN edu_setup_tb AS B ON A.job_category = B.id
  WHERE A.del =1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$current_date')
  AND B.category = 'Category'
  AND B.category_name!='hostel'
  AND B.category_name!='Teaching Basic Science'
  AND B.category_name!='College Support' ORDER BY B.category_order ASC ");
  while(($row_staff=mysql_fetch_array($sql_staff))!==false)
  {
    $st_id=$row_staff[0];
    $staff_id=$row_staff[1];
    $att_category=$row_staff[2];
    $category_name=$row_staff[3];
    $cat_id=$row_staff[4];

    $late_permission=getLPTime($att_category);
    $attendance_status=getAttendance($st_id,$staff_id,$current_date,$late_permission,'actual');

    $category_wise_att[$cat_id]['name']=$category_name;
    $category_wise_att[$cat_id]['total']++;
    $l_apply=0;
    if($attendance_status['s']!='H')
    {
      $category_wise_att[$cat_id]['w']++;
      $row_l=mysql_fetch_array(mysql_query("SELECT status,id FROM att_leave_request_more WHERE del=1 AND req_date='$current_date' AND staff_id='$st_id' AND (r_session='fullday' OR r_session='forenoon') AND status<=1"));
      if($row_l[1])
      {
      $category_wise_att[$cat_id]['f_leave']++;
      if($row_l[0]==1)
      $category_wise_att[$cat_id]['f_approve']++;
      $l_apply++;
      }

      $row_l=mysql_fetch_array(mysql_query("SELECT status,id FROM att_leave_request_more WHERE del=1 AND req_date='$current_date' AND staff_id='$st_id' AND (r_session='fullday' OR r_session='afternoon') AND status<=1"));
      if($row_l[1])
      {
      $category_wise_att[$cat_id]['a_leave']++;
      if($row_l[0]==1)
      $category_wise_att[$cat_id]['a_approve']++;
      $l_apply++;
      }
      if($l_apply==0)$category_wise_att[$cat_id]['la_total']++;
    }
    if($attendance_status['mt'])$category_wise_att[$cat_id]['in']++;
    if($attendance_status['et'])$category_wise_att[$cat_id]['out']++;
    if($attendance_status['m']=='la')$category_wise_att[$cat_id]['late']++;
    if($attendance_status['m']=='pe')$category_wise_att[$cat_id]['permission']++;
    if($attendance_status['e']=='la')$category_wise_att[$cat_id]['o_late']++;
    if($attendance_status['e']=='pe')$category_wise_att[$cat_id]['o_permission']++;
    if($attendance_status['m']=='a')$category_wise_att[$cat_id]['f_absent']++;
    if($attendance_status['e']=='a')$category_wise_att[$cat_id]['a_absent']++;



  }

  foreach($category_wise_att as $cid => $c_details)
  {
    $total_att_array['total']+=$c_details['total'];
    $total_att_array['la_total']+=$c_details['la_total'];
    $total_att_array['w']+=$c_details['w'];
    $total_att_array['in']+=$c_details['in'];
    $total_att_array['out']+=$c_details['out'];
    $total_att_array['late']+=$c_details['late'];
    $total_att_array['permission']+=$c_details['permission'];
    $total_att_array['o_late']+=$c_details['o_late'];
    $total_att_array['o_permission']+=$c_details['o_permission'];
    $total_att_array['f_approve']+=$c_details['f_approve'];
    $total_att_array['a_approve']+=$c_details['a_approve'];
    $total_att_array['f_leave']+=$c_details['f_leave'];
    $total_att_array['a_leave']+=$c_details['a_leave'];

    $attendance_details[1].='<tr class="td_bottom_border">
    <td nowrap><p class="class_name" > '.$c_details['name'].' </p></td>
    <td style="text-align:right;"><p class="class_name" style="color:#666;"><strong>'.$c_details['total'].'</strong></p></td>
    <td class="att_work_body"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'working\')"><strong>'.$c_details['w'].'</strong></p></td>
    <td class="att_in_body"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'in\')"><strong>'.($c_details['in']+0).'</strong></p></td>
    <td class="att_in_body trans"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'late\')">'.($c_details['late']+0).'</p></td>
    <td class="att_in_body trans"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'permission\')">'.($c_details['permission']+0).'</p></td>
    <td class="att_out_body"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'out\')"><strong>'.($c_details['out']+0).'</strong></p></td>
    <td class="att_out_body trans"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'out late\')">'.($c_details['o_late']+0).'</p></td>
    <td class="att_out_body trans"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'out permission\')">'.($c_details['o_permission']+0).'</p></td>
    </tr>';

    $attendance_details[2].='<tr class="td_bottom_border">
    <td nowrap><p class="class_name" > '.$c_details['name'].' </p></td>
    <td style="text-align:right;"><p class="class_name" style="color:#666;"><strong>'.$c_details['total'].'</strong></p></td>
    <td class="att_work_body"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'working\')"><strong>'.$c_details['w'].'</strong></p></td>
    <td class="att_in_body"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'Forenoon Not Showing\')"><strong>'.($c_details['w']-($c_details['in']+0)+0).'</strong></p></td>
    <td class="att_in_body trans"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'Forenoon Leave\')">'.($c_details['f_leave']+0).'</p></td>
    <td class="att_in_body trans"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'Forenoon Leave Approval\')">'.($c_details['f_approve']+0).'</p></td>
    <td class="att_out_body"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'Afternoon Not Showing\')"><strong>'.($c_details['w']-($c_details['out']+0)+0).'</strong></p></td>
    <td class="att_out_body trans"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'Afternoon Leave\')">'.($c_details['a_leave']+0).'</p></td>
    <td class="att_out_body trans"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'Afternoon Leave Approval\')">'.($c_details['a_approve']+0).'</p></td>
    </tr>';

  }
  $attendance_details[1].='<tr class="td_bottom_border" bgcolor="#F4F4F4">
  <td ><p class="class_name"> Total </p></td>
  <td style="text-align:right;"><p class="class_name" style="color:#666;"><strong>'.$total_att_array['total'].'</strong></p></td>
  <td class="att_work_header"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'working\')"><strong>'.$total_att_array['w'].'</strong></p></td>
  <td class="att_in_header ar"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'in\')"><strong>'.($total_att_array['in']+0).'</strong></p></td>
  <td class="att_in_header ar"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'late\')"><strong>'.($total_att_array['late']+0).'</strong></p></td>
  <td class="att_in_header ar"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'permission\')"><strong>'.($total_att_array['permission']+0).'</strong></p></td>
  <td class="att_out_header ar"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'out\')"><strong>'.($total_att_array['out']+0).'</strong></p></td>
  <td class="att_out_header ar"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'out late\')"><strong>'.($total_att_array['o_late']+0).'</strong></p></td>
  <td class="att_out_header ar"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'out permission\')"><strong>'.($total_att_array['o_permission']+0).'</strong></p></td>
  </tr>';


  $attendance_details[2].='<tr class="td_bottom_border" bgcolor="#F4F4F4">
  <td ><p class="class_name"> Total </p></td>
  <td style="text-align:right;"><p class="class_name" style="color:#666;"><strong>'.$total_att_array['total'].'</strong></p></td>
  <td class="att_work_header"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'working\')"><strong>'.$total_att_array['w'].'</strong></p></td>
  <td class="att_in_header ar"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'Forenoon Not Showing\')"><strong>'.($total_att_array['w']-($total_att_array['in']+0)+0).'</strong></p></td>
  <td class="att_in_header ar"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'Forenoon Leave\')"><strong>'.($total_att_array['f_leave']+0).'</strong></p></td>
  <td class="att_in_header ar"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'Forenoon Leave Approval\')"><strong>'.($total_att_array['f_approve']+0).'</strong></p></td>
  <td class="att_out_header ar"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'Afternoon Not Showing\')"><strong>'.($total_att_array['w']-($total_att_array['out']+0)+0).'</strong></p></td>
  <td class="att_out_header ar"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'Afternoon Leave\')"><strong>'.($total_att_array['a_leave']+0).'</strong></p></td>
  <td class="att_out_header ar"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'Afternoon Leave Approval\')"><strong>'.($total_att_array['a_approve']+0).'</strong></p></td>
  </tr>';
   $last_atime=mysql_fetch_array(mysql_query("SELECT log_timestamp FROM log_tb WHERE log_page='cron' AND log_operation='Sync' ORDER BY log_timestamp DESC LIMIT 0,1"));

  $attendance_details[1].=' </table>
  
    <footer class="weather-category">
        <ul>
            <li> 
                <small style="font-size:11px; color:#333; line-height:30px;"> <br> Last sync: '.date('d-m-Y h:i a',strtotime($last_atime[0])).'</small>
                <form method="post" class="text-center" /> <input type="hidden" name="r_refresh" value="1"><button type="submit" name="btn_refresh" class="btn btn-sm btn-info" value="refresh" > <i class="icon-refresh"></i> Refresh</button>
            </li>
        </ul>
    </footer>
    </div></section> </div>';
    $attendance_details[2].=' </table>
    <footer class="weather-category">
        <ul>
            <li> 
                <small style="font-size:11px; color:#333; line-height:30px;"> <br> Last sync: '.date('d-m-Y h:i a',strtotime($last_atime[0])).'</small>
                <form method="post" class="text-center" /> <input type="hidden" name="r_refresh" value="1"><button type="submit" name="btn_refresh" class="btn btn-sm btn-info" value="refresh" > <i class="icon-refresh"></i> Refresh</button>
            </li>
        </ul>
    </footer>
    </div></section> </div>';

 
  $attendance_details[0]='  <div class="col-sm-12 dashboard-container">
    <section class="panel">
    <div class="revenue-head">
        <span>
            <i class="icon-speedometer"></i>
        </span>
        <h3>Staff Attendance</h3>
    </div>
    <div class="dashboard-panel no-padding">
    <div class="weather-bg">
        <div class="panel-body">
            <div class="row">
                <div class="col-xs-6">
                    Clock In
                    <div class="degree cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'in\')">
                        '.($total_att_array['in']).'
                    </div>
                </div>
                <div class="col-xs-6 border-left">
                  Clock Out
                    <div class="degree cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'out\')">
                        '.($total_att_array['out']).'
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    
    <footer class="weather-category">
        <ul>
            <li>
                <span style="font-size:26px; line-height:50px;">of '.($total_att_array['w']+0).' | '.($total_att_array['la_total']+0).'</span>
                <small style="font-size:11px; color:#333; line-height:30px;"> <br> Last sync: '.date('d-m-Y h:i a',strtotime($last_atime[0])).'</small>
                <form method="post" class="text-center" /> <input type="hidden" name="r_refresh" value="1"><button type="submit" name="btn_refresh" class="btn btn-sm btn-info" value="refresh" > <i class="icon-refresh"></i> Refresh</button>
            </li>
        </ul>
    </footer>
   
     </div>
    </section>
  </div>';
return $attendance_details;
}

 

function staff_permission($current_date)
{
  $total_staff_count=0;
  $total_in_count=0;
  $total_out_count=0;
  include_once('staff_attendance.php');

  $attendance_details='
  <div class="col-sm-4 dashboard-container">
    <section class="panel">
        <div class="revenue-head">
            <span>
                <i class="icon-user-follow"></i>
            </span>
            <h3>Staff Permission </h3>
        </div>
  <div class="dashboard-panel"><table width="283" cellpadding="0" cellspacing="0" class="table table-bordered staff_attendance">
  <tr class="td_head_color">
    <th width="40" rowspan="2">Cat.</th>
    <th width="30" rowspan="2" title="Total" class="att_work_header">#T</th>
    <th colspan="2" class="text-center att_in_header" height="10" >Personal</th>
    <th colspan="2" class="text-center att_out_header">Official</th>
    </tr>
    <tr class="td_head_color">
    <th width="20" height="10" title="Apply" class="att_in_header">A</th>
    <th width="20" title="Waiting for Approval" class="att_in_header">A</th>
    <th width="20" title="Apply" class="att_out_header">A</th>
    <th width="20" title="Waiting for Approval" class="att_out_header">A</th>
    </tr>';
    $category_wise_att=array();
    $total_att_array=array();
    $sql_c_academic="Select DISTINCT(B.id),B.category_sname from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1 AND (A.releaving_date > '$current_date' OR A.releaving_date='0000-00-00') AND B.category='Category'  AND B.category_name!='hostel'
    AND B.category_name!='Teaching Basic Science'
    AND B.category_name!='College Support' ORDER BY A.job_category ASC ";
    $result_c_academic=mysql_query($sql_c_academic);
    while(($row_c_academic=mysql_fetch_array($result_c_academic))!==false)
    {
      $cid=$row_c_academic[0];
      $category_name=$row_c_academic[1];
      $category_wise_att=array();
    $sql_l=mysql_query("SELECT A.status, A.p_type FROM att_permission_request AS A INNER JOIN staff_profile_tb AS B ON A.staff_id=B.id WHERE A.del=1 AND DATE(A.from_date)='$current_date' AND A.status<=1 AND B.del=1 AND B.job_category='$cid' AND (B.releaving_date > '$current_date' OR B.releaving_date='0000-00-00')");
      while(($row_l=mysql_fetch_array($sql_l))!==false)
      {
      if($row_l[1]){
      $category_wise_att[$row_l[1]]['apply']++;
      if($row_l[0]==1)
      $category_wise_att[$row_l[1]]['approve']++;
      }
      }
      $tapply=$category_wise_att['personal']['apply']+$category_wise_att['official']['apply']+0;
      $total_att_array['personal']['apply']+=$category_wise_att['personal']['apply'];
      $total_att_array['personal']['approve']+=$category_wise_att['personal']['approve'];
      $total_att_array['official']['apply']+=$category_wise_att['official']['apply'];
      $total_att_array['official']['approve']+=$category_wise_att['official']['approve'];
      $total_att_array['total']+=$tapply;

      $attendance_details.='<tr class="td_bottom_border">
      <td nowrap><p class="class_name" > '.$category_name.' </p></td><td class="att_work_body"><p class="class_name cinfo" onclick="callstaffpermission(\''.$cid.'\',\''.$current_date.'\',\'Personal & Official\')"><strong>'.$tapply.'</strong></p></td>
      <td class="att_in_body"><p class="class_name cinfo" onclick="callstaffpermission(\''.$cid.'\',\''.$current_date.'\',\'Personal\')"><strong>'.($category_wise_att['personal']['apply']+0).'</strong></p></td>
      <td class="att_in_body trans"><p class="class_name cinfo" onclick="callstaffpermission(\''.$cid.'\',\''.$current_date.'\',\'Personal Approve\')">'.($category_wise_att['personal']['approve']+0).'</p></td>
      <td class="att_out_body"><p class="class_name cinfo" onclick="callstaffpermission(\''.$cid.'\',\''.$current_date.'\',\'Official\')"><strong>'.($category_wise_att['official']['apply']+0).'</strong></p></td>
      <td class="att_out_body trans"><p class="class_name cinfo" onclick="callstaffpermission(\''.$cid.'\',\''.$current_date.'\',\'Official Approve\')">'.($category_wise_att['official']['approve']+0).'</p></td>
      </tr>';
    }

    $attendance_details.='<tr class="td_bottom_border" bgcolor="#F4F4F4">
    <td nowrap><p class="class_name" > Total </p></td>
    <td class="att_work_header"><p class="class_name cinfo" onclick="callstaffpermission(\'\',\''.$current_date.'\',\'Personal & Official\')"><strong>'.$total_att_array['total'].'</strong></p></td>
    <td class="att_in_header ar"><p class="class_name cinfo" onclick="callstaffpermission(\'\',\''.$current_date.'\',\'Personal\')"><strong>'.($total_att_array['personal']['apply']+0).'</strong></p></td>
    <td class="att_in_header ar"><p class="class_name cinfo" onclick="callstaffpermission(\'\',\''.$current_date.'\',\'Personal Approve\')">'.($total_att_array['personal']['approve']+0).'</p></td>
    <td class="att_out_header ar"><p class="class_name cinfo" onclick="callstaffpermission(\'\',\''.$current_date.'\',\'Official\')"><strong>'.($total_att_array['official']['apply']+0).'</strong></p></td>
    <td class="att_out_header ar"><p class="class_name cinfo" onclick="callstaffpermission(\'\',\''.$current_date.'\',\'Official Approve\')">'.($total_att_array['official']['approve']+0).'</p></td>
    </tr>
   </table></div></section> </div>';

return $attendance_details;
}

function student_academic($current_date,$academic_year_array,$course_name_ref,$option)
{


$title=$search_str='';
  if($option=='hostel')
    $title='Hostel';
  else if($option=='transport')
    $title='Transport';
  else if($option=='scholarship')
    $title='Scholarship';
  else if($option=='firstgraduate')
    $title='First Graduate';

if($title)
{
  $final_hostel_info='';
  $col_width=30;
  $a_year_1=substr($academic_year_array['P.G'],-4);
  $lg_cid='P.G';
  $t_acyear=sizeof($course_name_ref['ayear']['P.G']);
  if(sizeof($course_name_ref['ayear']['U.G'])>$t_acyear)
  {
    $lg_cid='U.G';
    $t_acyear=sizeof($course_name_ref['ayear']['U.G']);
  }


    $col_width=round(180/($t_acyear+1),0);
  $table_header='<tr class="td_head_color">
        <th width="80" ><p class="staff_period">Class</p></th>'.($option=='scholarship'?'<th width="30" ><p class="staff_period">#</p></th>':'').'
        <th width="'.$col_width.'"  align="center" ><p class="staff_period" >T</p></th>';
  for($cyear=0;$cyear<$t_acyear;$cyear++)
  {
    $a_year=$course_name_ref['ystr'][($cyear+1)];
    $table_header.='<th width="'.$col_width.'"  align="center" ><p class="staff_period" >'.substr($a_year,0,-3).'</p></th>';
  }
  $table_header.='</tr>';
  $year_wise_total=array();
  foreach($course_name_ref['course'] as $cname => $cinfo)
  {
     $academic_year_ref=$academic_year_array[$cname];
    $final_hostel_info_temp='';
    $dcount=0;
    $year_wise_total_temp=array();
    foreach($cinfo as $dname => $dinfo)
    {
      $dtemp_str='';
      $dtemp_str1=array();
      $total=0;
      $total1=array();
      $row_count=0;
      foreach($course_name_ref['ayear'][$cname] as $ayear)
      {
        if($option=='scholarship')
       {
         $result_stu=mysql_fetch_array(mysql_query("SELECT count(A.id) FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND A.course_id='$dname'  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$current_date') AND B.del=1 AND B.academic_year='$academic_year_ref' AND B.current_year='$ayear' AND A.scholar_ship='1' AND A.caste_scholar_ship='scst'"));
         $scst_count=$result_stu[0]+0;
         $result_stu=mysql_fetch_array(mysql_query("SELECT count(A.id) FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND A.course_id='$dname'  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$current_date') AND B.del=1 AND B.academic_year='$academic_year_ref' AND B.current_year='$ayear' AND A.scholar_ship='1' AND A.caste_scholar_ship='bc'"));
         $bc_count=$result_stu[0]+0;
         $result_stu=mysql_fetch_array(mysql_query("SELECT count(A.id) FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND A.course_id='$dname'  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$current_date') AND B.del=1 AND B.academic_year='$academic_year_ref' AND B.current_year='$ayear' AND A.scholar_ship='1' AND A.caste_scholar_ship='mbc'"));
         $mbc_count=$result_stu[0]+0;

         $f_count=$scst_count+$bc_count+$mbc_count;

         $dtemp_str1[0].='<td style="text-align:right; padding-right:15px;" title="'.$academic_year_ref.'"><span class="cinfo"  onclick="callstudent1(\''.$dname.'\',\''.$ayear.'\',\''.$current_date.'\',\''.$option.'\',\'dind\',\'scst\')">'.$scst_count.'</span></td>';
         $dtemp_str1[1].='<td style="text-align:right; padding-right:15px;" title="'.$academic_year_ref.'"><span class="cinfo"  onclick="callstudent1(\''.$dname.'\',\''.$ayear.'\',\''.$current_date.'\',\''.$option.'\',\'dind\',\'bc\')">'.$bc_count.'</span></td>';
         $dtemp_str1[2].='<td style="text-align:right; padding-right:15px;" title="'.$academic_year_ref.'"><span class="cinfo" onclick="callstudent1(\''.$dname.'\',\''.$ayear.'\',\''.$current_date.'\',\''.$option.'\',\'dind\',\'mbc\')">'.$mbc_count.'</span></td>';

         $dtemp_str.='<td style="text-align:right; padding-right:15px;" title="'.$academic_year_ref.'"><p class="class_name cinfo"  onclick="callstudent1(\''.$dname.'\',\''.$ayear.'\',\''.$current_date.'\',\''.$option.'\',\'dind\',\'\')">'.$f_count.'</p></td>';
         $year_wise_total_temp[$row_count]+=$f_count;
         $total+=$f_count;
         $row_count++;
         $total1[0]+=$scst_count;
         $total1[1]+=$bc_count;
         $total1[2]+=$mbc_count;



       }
       else {


        if($option=='hostel')
        {
          $result_stu=mysql_fetch_array(mysql_query("SELECT count(A.id) FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN student_hostel_tb AS C ON A.id=C.s_id WHERE A.del=1 AND A.course_id='$dname' AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$current_date') AND B.del=1 AND B.academic_year='$academic_year_ref' AND B.current_year='$ayear' AND C.del=1 AND (C.to_month='0000-00-00' OR C.to_month>'$current_date')"));
          $f_count=$result_stu[0]+0;
        }
        else if($option=='transport')
        {
          $result_stu=mysql_fetch_array(mysql_query("SELECT count(A.id) FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN student_transport_tb AS C ON A.id=C.s_id WHERE A.del=1 AND A.course_id='$dname' AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$current_date') AND B.del=1 AND B.academic_year='$academic_year_ref' AND B.current_year='$ayear' AND C.del=1 AND (C.to_month='0000-00-00' OR C.to_month>'$current_date')"));
          $f_count=$result_stu[0]+0;
        }
        else if($option=='firstgraduate')
        {
          $result_stu=mysql_fetch_array(mysql_query("SELECT count(A.id) FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND A.course_id='$dname'  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$current_date') AND B.del=1 AND B.academic_year='$academic_year_ref' AND B.current_year='$ayear' AND A.first_graduate='1'"));
          $f_count=$result_stu[0]+0;
        }

        $dtemp_str.='<td style="text-align:right; padding-right:15px;" title="'.$academic_year_ref.'"><p class="class_name cinfo"  onclick="callstudent1(\''.$dname.'\',\''.$ayear.'\',\''.$current_date.'\',\''.$option.'\',\'dind\',\'\')">'.$f_count.'</p></td>';
        $year_wise_total_temp[$row_count]+=$f_count;
        $total+=$f_count;
        $row_count++;
        }
      }
      for($cyear=$row_count;$cyear<$t_acyear;$cyear++)
      {
        if($option=='scholarship')
        {
          $dtemp_str1[0].='<td    style="text-align:right; padding-right:15px;" >-</td>';
          $dtemp_str1[1].='<td    style="text-align:right; padding-right:15px;" >-</td>';
          $dtemp_str1[2].='<td    style="text-align:right; padding-right:15px;" >-</td>';
        }

          $dtemp_str.='<td    style="text-align:right; padding-right:15px;" ><p class="class_name cinfo">-</p></td>';
      }

        $final_hostel_info_temp.='<tr class="td_bottom_border">
        <td '.($dtemp_str1[0]?'rowspan="4"':'').'><p class="class_name" style="padding-left:10px;" >'.$course_name_ref['degree'][$dname]['name'].'</p></td>
        '.($dtemp_str1[0]?'<td></td>':'').'
        <td  style="text-align:right; padding-right:15px;"><p class="class_name cinfo"  onclick="callstudent1(\''.$dname.'\',\'\',\''.$current_date.'\',\''.$option.'\',\'dcmb\',\'\')">'.$total.'</p></td>'.$dtemp_str.'</tr>
        ';
        if($dtemp_str1[0])
        {
          $final_hostel_info_temp.='<tr>
          <td><small>SC/ST</small></td>
          <td style="text-align:right; padding-right:15px; height:20px;"><span class="cinfo"  onclick="callstudent1(\''.$dname.'\',\'\',\''.$current_date.'\',\''.$option.'\',\'dcmb\',\'scst\')">'.$total1[0].'</span></td>'.$dtemp_str1[0].'</tr>
          <tr>
          <td><small>BC</small></td>
          <td style="text-align:right; padding-right:15px; height:20px;"><span class="cinfo"  onclick="callstudent1(\''.$dname.'\',\'\',\''.$current_date.'\',\''.$option.'\',\'dcmb\',\'bc\')">'.$total1[1].'</span></td>'.$dtemp_str1[1].'</tr>
          <tr>
          <td ><small>MBC</small></td>
          <td style="text-align:right; padding-right:15px; height:20px;"><span class="cinfo"  onclick="callstudent1(\''.$dname.'\',\'\',\''.$current_date.'\',\''.$option.'\',\'dcmb\',\'mbc\')">'.$total1[2].'</span></td>'.$dtemp_str1[2].'</tr>
          ';
        }
        $dcount++;
    }

    $dtemp_str='';
    $total=0;
    $row_count=0;
    foreach($course_name_ref['ayear'][$cname] as $ayear)
    {
      $dtemp_str.='<td   style="text-align:right; padding-right:15px;"><p class="class_name "  onclick="callstudent1(\''.$cname.'\',\''.$ayear.'\',\''.$current_date.'\',\''.$option.'\',\'cind\',\'\')"><strong>'.$year_wise_total_temp[$row_count].'</strong></p></td>';
      $year_wise_total[$row_count]+=$year_wise_total_temp[$row_count];
      $total+=$year_wise_total_temp[$row_count];
      $row_count++;
    }

    for($cyear=$row_count;$cyear<$t_acyear;$cyear++)
    {
        $dtemp_str.='<td    style="text-align:right; padding-right:15px;" ><p class="class_name cinfo">-</p></td>';
    }
    if($dcount>1)
      $final_hostel_info.='<tr class="td_bottom_border" bgcolor="#F0F0F0">
      <td '.($option=='scholarship'?"colspan='2'":'').'><p class="class_name" style="padding-left:10px;"><strong>'.$cname.'</strong></p></td><td width="'.$col_width.'"  style="text-align:right; padding-right:15px;"><p class="class_name "  onclick="callstudent1(\''.$cname.'\',\'\',\''.$current_date.'\',\''.$option.'\',\'ccmb\',\'\')"><strong>'.$total.'</strong></p></td>'.$dtemp_str.'</tr>'.$final_hostel_info_temp;
    else
    $final_hostel_info.=$final_hostel_info_temp;
  }


  $dtemp_str='';
  $total=0;
  $row_count=0;
  foreach($course_name_ref['ayear'][$lg_cid] as $ayear)
  {
    $dtemp_str.='<td width="'.$col_width.'"  style="text-align:right; padding-right:15px;"><p class="class_name "  onclick="callstudent1(\'\',\''.$ayear.'\',\''.$current_date.'\',\''.$option.'\',\'oind\',\'\')"><strong>'.$year_wise_total[$row_count].'</strong></p></td>';
    $total+=$year_wise_total[$row_count];
    $row_count++;
  }

    $final_hostel_info='<tr class="td_bottom_border" bgcolor="#F4F4F4">
    <td '.($option=='scholarship'?"colspan='2'":'').'><p class="class_name" style="padding-left:10px;"><strong>Total</strong></p></td><td width="'.$col_width.'"  style="text-align:right; padding-right:15px;"><p class="class_name "  onclick="callstudent1(\'\',\'\',\''.$current_date.'\',\''.$option.'\',\'ccmb\',\'\')"><strong>'.$total.'</strong></p></td>'.$dtemp_str.'</tr>'.$final_hostel_info;


  $final_course_details='
  <div class="col-sm-4 dashboard-container">
    <section class="panel">
    <div class="revenue-head">
        <span>
            <i class="icon-bar-chart"></i>
        </span>
        <h3>'.$title.'</h3>
        <span class="rev-combo pull-right">
          '.($total).'
        </span>
    </div>
  <div class="dashboard-panel"><table width="283" cellpadding="0" cellspacing="0" class="table table-bordered">
   '.$table_header.'
          '.$final_hostel_info.' </table></div></section>
  </div>';
}

return $final_course_details;
}

function student_hostel_details($current_date,$academic_year_array)
{
$total_student=array('t'=>0,'m'=>0,'f'=>0);
$final_course_details='';
$year_str=array('0'=>'','1'=>'I - ','2'=>'II - ','3'=>'III - ','4'=>'IV - ','5'=>'Int. - ','6'=>'VI - ','7'=>'VII - ','8'=>'VIII - ','9'=>'IX - ','10'=>'X - ');
$class_type_array=array(
  'R' => " AND B.academic_type!='break' AND B.academic_type!='additional' ",
  'A' => " AND B.academic_type='additional' ",
  'B' => " AND B.academic_type='break' ");

$sql_course=mysql_query("SELECT DISTINCT(course_name) FROM basic_setup_course_tb WHERE del=1 ORDER BY c_order ASC");
while(($row_course=mysql_fetch_array($sql_course))!==false)
{
$ref_course_name=$row_course[0];
$academic_year_ref=$academic_year_array[$ref_course_name];
$a_year_temp1=explode('-',$academic_year_ref);
$a_year_1=$a_year_temp1[0];

$sql_degree=mysql_query('SELECT * FROM basic_setup_course_tb WHERE course_name="'.$ref_course_name.'"   AND del=1 ORDER BY course_name ASC');
if(mysql_num_rows($sql_degree)>0)
{

$final_course_details_temp='';
$total_student_temp=array('t'=>0,'m'=>0,'f'=>0);
while(($row_degree=mysql_fetch_array($sql_degree))!==false)
{
$course_id=$row_degree['id'];
$semester_per_year=$row_degree['semester_per_year'];
$course_duration=$row_degree['course_duration'];
$degree_name=$row_degree['degree_name'];
$department_short_name=$row_degree['department_short_name'];
$full_part_time=$row_degree['full_part_time'];
$s_year=$a_year_1;
if($full_part_time=='Part Time')
$full_part_time=' (P)';
else
$full_part_time='';
$cx=0;
for($cx=1;$cx<=$course_duration;$cx++)
{
$f_count=0;
$m_count=0;
$final_course_details_temp1='';
foreach($class_type_array as $ft_txt => $ft_str)
{

$m_result_stu=mysql_fetch_array(mysql_query("SELECT count(DISTINCT(A.id)) FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN student_hostel_tb AS C ON A.id=C.s_id WHERE A.del=1 AND A.course_id='$course_id' AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$current_date') AND A.student_gender='Male' AND B.del=1 AND B.academic_year='$academic_year_ref' AND B.current_year='$cx' AND C.del=1 AND (C.to_month='0000-00-00' OR C.to_month>'$current_date') $ft_str"));
$f_result_stu=mysql_fetch_array(mysql_query("SELECT count(DISTINCT(A.id)) FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN student_hostel_tb AS C ON A.id=C.s_id WHERE A.del=1 AND A.course_id='$course_id' AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$current_date') AND A.student_gender='Female' AND B.del=1 AND B.academic_year='$academic_year_ref' AND B.current_year='$cx' AND C.del=1 AND (C.to_month='0000-00-00' OR C.to_month>'$current_date') $ft_str"));

$f_count+=$f_result_stu[0];
$m_count+=$m_result_stu[0];
$final_course_details_temp1.='<tr class="td_bottom_border">
<td height="20"><small>'.$ft_txt.'</small></td>
<td  style="text-align:right; padding-right:15px;"><span class="cinfo"  onclick="callstudentH(\''.$course_id.'\',\''.$cx.'\',\''.$current_date.'\',\'t\',\''.$ft_txt.'\')">'.($m_result_stu[0]+$f_result_stu[0]).'</span></td>
<td  style="text-align:right; padding-right:15px;"><span class="cinfo"  onclick="callstudentH(\''.$course_id.'\',\''.$cx.'\',\''.$current_date.'\',\'m\',\''.$ft_txt.'\')">'.$m_result_stu[0].'</span></td>
<td  style="text-align:right; padding-right:15px;"><span class="cinfo"  onclick="callstudentH(\''.$course_id.'\',\''.$cx.'\',\''.$current_date.'\',\'f\',\''.$ft_txt.'\')">'.$f_result_stu[0].'</span></td>
</tr>';

}


$t_count=$f_count+$m_count;


$final_course_details_temp.='<tr class="td_bottom_border">
<td rowspan="4"><p class="class_name" style="padding-left:10px;">'.$year_str[$cx].' '.$degree_name.' '.$department_short_name.$full_part_time.'</p></td>
<td></td>
<td  style="text-align:right; padding-right:15px;"><p class="class_name cinfo"  onclick="callstudentH(\''.$course_id.'\',\''.$cx.'\',\''.$current_date.'\',\'t\',\'\')"><strong>'.$t_count.'</strong></p></td>
<td  style="text-align:right; padding-right:15px;"><p class="class_name cinfo"  onclick="callstudentH(\''.$course_id.'\',\''.$cx.'\',\''.$current_date.'\',\'m\',\'\')"><strong>'.$m_count.'</strong></p></td>
<td  style="text-align:right; padding-right:15px;"><p class="class_name cinfo"  onclick="callstudentH(\''.$course_id.'\',\''.$cx.'\',\''.$current_date.'\',\'f\',\'\')"><strong>'.$f_count.'</strong></p></td>
</tr>'.$final_course_details_temp1;

$total_student_temp['t']+=$t_count;
$total_student_temp['m']+=$m_count;
$total_student_temp['f']+=$f_count;
}
}
if($final_course_details_temp)
{
  $final_course_details.='<tr class="td_bottom_border"  bgcolor="#F0F0F0">
  <td colspan="2"><p class="class_name" style="padding-left:10px;"><strong>  '.$ref_course_name.'</strong></p></td>

  <td  style="text-align:right; padding-right:15px;"><p class="class_name"><strong>'.$total_student_temp['t'].'</strong></p></td>
  <td  style="text-align:right; padding-right:15px;"><p class="class_name"><strong>'.$total_student_temp['m'].'</strong></p></td>
  <td  style="text-align:right; padding-right:15px;"><p class="class_name"><strong>'.$total_student_temp['f'].'</strong></p></td>
  </tr>'.$final_course_details_temp;

  $total_student['t']+=$total_student_temp['t'];
  $total_student['m']+=$total_student_temp['m'];
  $total_student['f']+=$total_student_temp['f'];
}

}
}
$final_hostel_details=array();
$final_hostel_details[0]='
<div class="col-sm-4 dashboard-container">
  <section class="panel">
      <div class="revenue-head">
          <span>
              <i class="icon-home"></i>
          </span>
          <h3>Hostel</h3>
          <span class="rev-combo pull-right">
            '.($total_student['t']).'
          </span>
      </div>
<div class="dashboard-panel"><table width="283" cellpadding="0" cellspacing="0" class="table table-bordered">
<tr class="td_head_color">
      <th width="130"  colspan="2"><p class="staff_period">Class</p></th>
  <th width="55"  align="center" ><p class="staff_period" title="Total">#T</p></th>
      <th width="55"  align="center"><p class="staff_period" title="Boys">#B</p></th>
  <th width="55"  align="center" ><p class="staff_period" title="Girls">#G</p></th>
      </tr>
      <tr class="td_bottom_border" bgcolor="#F4F4F4">
      <td  colspan="2"><p class="class_name" style="padding-left:10px;">  <strong>Total</strong></p></td>
      <td  style="text-align:right; padding-right:15px;"><p class="class_name"><strong>'.$total_student['t'].'</strong></p></td>
      <td  style="text-align:right; padding-right:15px;"><p class="class_name"><strong>'.$total_student['m'].'</strong></p></td>
      <td  style="text-align:right; padding-right:15px;"><p class="class_name"><strong>'.$total_student['f'].'</strong></p></td>
      </tr>
        '.$final_course_details.' </table></div></section>
</div>';
$final_hostel_details[1]=$total_student['m'];
$final_hostel_details[2]=$total_student['f'];





return  $final_hostel_details;
}


function student_hostel_att_details($current_date,$academic_year_array,$gender,$total_student)
{


$chart_title="Ladies Hostel Attendance";
if($gender=='male')
$chart_title="Gents Hostel Attendance";




$sql_cat='SELECT * FROM basic_setup_hostelatt WHERE del=1 AND  id="1" ';
$result_cat = mysql_query($sql_cat);
$rows_cat = mysql_fetch_array($result_cat);
$p_out_from=$rows_cat['out_from'];
$p_out_to=$rows_cat['out_to'];
$p_in_from=$rows_cat['in_from'];
$p_in_to=$rows_cat['in_to'];
$mout_count=0;
$ein_count=0;
if($p_out_from && $p_out_to && $p_out_from!='00:00:00' && $p_out_to!='00:00:00')
{
  $i_ftime=$current_date.' '.$p_out_from;
  $i_ttime=$current_date.' '.$p_out_to;
  $f_result_stu=mysql_fetch_array(mysql_query("SELECT count(DISTINCT(A.id)) FROM student_profile_tb AS A  INNER JOIN student_hostel_tb AS B ON A.id=B.s_id INNER JOIN hostel_att AS C ON TRIM(LEADING '0' FROM A.bregister_no)=TRIM(LEADING '0' FROM C.tktno) WHERE A.del=1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$current_date') AND A.student_gender='$gender'  AND B.del=1 AND (B.to_month='0000-00-00' OR B.to_month>'$current_date') AND C.p_date>='$i_ftime' AND C.p_date<='$i_ttime' "));
  $mout_count=$f_result_stu[0];
}

if($p_in_from && $p_in_to && $p_in_from!='00:00:00' && $p_in_to!='00:00:00')
{
  $i_ftime=$current_date.' '.$p_in_from;
  $i_ttime=$current_date.' '.$p_in_to;
  $f_result_stu=mysql_fetch_array(mysql_query("SELECT count(DISTINCT(A.id)) FROM student_profile_tb AS A  INNER JOIN student_hostel_tb AS B ON A.id=B.s_id INNER JOIN hostel_att AS C ON TRIM(LEADING '0' FROM A.bregister_no)=TRIM(LEADING '0' FROM C.tktno) WHERE A.del=1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$current_date') AND A.student_gender='$gender'  AND B.del=1 AND (B.to_month='0000-00-00' OR B.to_month>'$current_date') AND C.p_date>='$i_ftime' AND C.p_date<='$i_ttime' "));
  $ein_count=$f_result_stu[0];
}

$last_atime=mysql_fetch_array(mysql_query("SELECT log_timestamp FROM log_tb WHERE log_page='cron_hostel' AND log_operation='Sync' ORDER BY log_timestamp DESC LIMIT 0,1"));

$final_hostel_details='  <div class="col-sm-4 dashboard-container">
  <section class="panel">
  <div class="revenue-head">
      <span>
          <i class="icon-speedometer"></i>
      </span>
      <h3>'.$chart_title.'</h3>
  </div>
  <div class="dashboard-panel no-padding">
  <div class="weather-bg">
      <div class="panel-body">
          <div class="row">
              <div class="col-xs-6">
                 Out
                  <div class="degree cinfo" onclick="callhostelatt(\'\',\''.$current_date.'\',\'out\',\''.$gender.'\')">
                      '.($mout_count+0).'
                  </div>
              </div>
              <div class="col-xs-6 border-left">
                IN
                  <div class="degree cinfo" onclick="callhostelatt(\'\',\''.$current_date.'\',\'in\',\''.$gender.'\')">
                      '.($ein_count+0).'
                  </div>
              </div>
          </div>
      </div>
  </div>
  <footer class="weather-category">
      <ul>
          <li>
              <span style="font-size:26px; line-height:50px;">of '.($total_student+0).' </span>
<small style="font-size:11px; color:#333; line-height:30px;"> <br> Last sync: '.date('d-m-Y h:i a',strtotime($last_atime[0])).'</small>
          </li>
      </ul>
  </footer>
   </div>
  </section>
</div>';



return  $final_hostel_details;
}
function staff_current($current_date,$academic_year_array)
{ 
  $current_time=date('H:i:s');
  $current_time_txt=date('h:i a');
  include_once('staff_attendance.php');
  $period_day=date('l',strtotime($current_date));
  $period_day_string=' AND (p_days="'.$period_day.'" OR p_days LIKE "'.$period_day.',%" OR p_days LIKE "%,'.$period_day.'" OR p_days LIKE "%,'.$period_day.',%")';

  $sql_period=mysql_query('SELECT DISTINCT(period_no), course_name, academic_year, academic_type, from_time, to_time FROM  period_set_up WHERE del!=0 AND period_no!="Break" AND p_combined="0" '.$period_day_string.' AND from_time!="00:00:00" AND to_time!="00:00:00" AND from_time<="'.$current_time.'" AND to_time>="'.$current_time.'" ORDER BY  academic_year+0 ASC, period_no+0 ASC');
  $session_details=array();
  while(($row_period=mysql_fetch_array($sql_period))!==false)
  {
  $period_no=$row_period[0];
  $course_name=$row_period[1];
  $academic_year=$row_period[2];
  $academic_type=$row_period[3];
  $from_time=$row_period[4];
  $to_time=$row_period[5];

  $session_details[$course_name][$academic_year][$academic_type][$period_no]['time']=substr($from_time,0,-3).' - '.substr($to_time,0,-3);
  $session_details[$course_name][$academic_year][$academic_type]['prd'].=" A.period='".$period_no."' OR ";
  }

  $total_staff_count=0;
  $total_in_count=0;
  $total_out_count=0;

  $current_staff_details=array();
  $f_staff_att=array();
  foreach($session_details as $course_name => $course_sub)
  {
      $sql_course=mysql_query('SELECT * FROM basic_setup_course_tb WHERE course_name="'.$course_name.'"  AND del=1 ORDER BY c_order ASC');
      while(($row_course=mysql_fetch_array($sql_course))!==false)
       {
        $course_id=$row_course['id'];
        $degree_name=$row_course['degree_name'];
        $department_name=$row_course['department_short_name'];
        $degree_name=stripslashes($degree_name);
        $department_name=stripslashes($department_name);
        $academic_year_ref=$academic_year_array[$course_name];
        if(trim($department_name)!='' && trim($department_name)!='-')
        $department_name='<br>'.$department_name;
        else
        $department_name='';
        foreach($course_sub as $current_year => $academic_sub)
        {
          $degree_name_str='<strong>'.convertNYear($current_year, $course_name).' '.$degree_name.'</strong>'.$department_name;
          foreach($academic_sub as $academic_type => $academic_period)
          {
            if($academic_period['prd'])
            {
              $prd_str=" AND (".substr($academic_period['prd'],0,-3).")";
             $sql_time=mysql_query("SELECT A.staff_id, A.batch_no, A.period, B.subject_id, B.subject_name, B.subject_category, B.s_batch, B.room_no FROM timetable_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.subject_id=B.id  WHERE A.del=1 AND B.del=1 AND A.course_id='$course_id' AND A.academic_year='$academic_year_ref' AND A.current_year='$current_year' AND A.academic_type='$academic_type' AND A.t_day='$period_day' AND A.from_date<='$current_date' AND A.from_date!='0000-00-00' AND (A.to_date>='$current_date' OR A.to_date='0000-00-00') $prd_str  ORDER BY B.subject_id ASC");

               while(($row_time=mysql_fetch_array($sql_time))!==false)
              {
                  $t_staff_id=$row_time[0];
                  $t_batch_no=$row_time[1];
                  $t_period=$row_time[2];
                  $t_subject_id=$row_time[3];
                  $t_subject_name=$row_time[4];
                  $t_subject_category=$row_time[5];
                  $t_s_batch=$row_time[6];
                  $t_room_no=$row_time[7];
                  if($block_details_array[$t_room_no]=='')
                  {
                    $sql_sroom=mysql_fetch_array(mysql_query('SELECT A.room_name, B.block_name FROM rooms_tb AS A INNER JOIN blocks_tb AS B ON A.block_id=B.id WHERE  A.del=1  AND B.del=1  AND A.id="'.$t_room_no.'"'));
                    $block_details_array[$t_room_no]='<strong>'.$sql_sroom[0].'</strong> | '.$sql_sroom[1];
                  }
                  $t_room_no=$block_details_array[$t_room_no];
                  $prd_time=$academic_period[$t_period]['time'];

                  $staff_id_list=explode(',',$t_staff_id);
                  $staff_id_tmp=implode("' OR id='",$staff_id_list);
                  if(trim(str_replace("' OR id='",'',$staff_id_tmp)))
                  {
                    $staff_id_str=" AND (id='$staff_id_tmp') ";

                    $sql_staff="SELECT id, staff_id, staff_title, staff_name,  staff_initial, att_category FROM staff_profile_tb  WHERE del=1 $staff_id_str ORDER BY staff_id ASC";
                    $result_staff=mysql_query($sql_staff);
                    while(($row_staff=mysql_fetch_array($result_staff))!==false)
                    {
                      $st_id=$row_staff['id'];
                      $staff_id=$row_staff['staff_id'];
                      $name_title=$row_staff['staff_title'];
                      $staff_name=$row_staff['staff_name'];
                      $staff_initial=$row_staff['staff_initial'];
                      $att_category=$row_section['att_category'];
                      $st_label=stripslashes(trim('<small><strong>'.$staff_initial.' '.$staff_name.'</strong><br>'.$staff_id.'</small>'));
                      if($f_staff_att[$st_id]==''){
                      $late_permission=getLPTime($att_category);
                      $attendance_status1=getAttendance($st_id,$staff_id,$current_date,$late_permission);if(strtolower($attendance_status1['s'])=='h')
                      {
                      $attendance_status1['m']="h";
                      $attendance_status1['e']="h";
                      }
                      $attendance_status=modifiedAttendance($st_id,$staff_id,$current_date,$late_permission,$attendance_status1,0);
                      if($attendance_status['m']=='h')
                         $f_staff_att[$st_id]='h';
                      else if($attendance_status['m']=='le' || ($attendance_status['m']=='p' && $attendance_status['attopt']['m']=='od') || ($attendance_status['m']=='a' && ($attendance_status['msrc']=='lr' || $attendance_status['msrc']=='dr')))
                         $f_staff_att[$st_id]='le';
                      elseif($attendance_status['m']!='a')
                         $f_staff_att[$st_id]='p';
                      }
                      $txt_color='';
                      if($f_staff_att[$st_id]=='le')
                      $txt_color=' style="color:#5D9800;" ';
                      else if($f_staff_att[$st_id]!='p')
                      $txt_color=' style="color:#9F050F;" ';
                      $sa_type=$f_staff_att[$st_id];
                      if($sa_type=='')
                      $sa_type='a';

                      if($sa_type!='h'){
                           $alternative_staff='';
                           if($sa_type=='le')
                           {
                                $sql_task=mysql_query("SELECT A.staff_id,  A.staff_initial, A.staff_name, A.staff_title FROM staff_profile_tb AS A INNER JOIN att_leave_task AS B ON A.id=B.allocated_to WHERE A.del=1 AND B.del=1 AND B.staff_id='$st_id'
                                AND B.req_date='$current_date' AND B.from_time<='$current_time' AND B.to_time>='$current_time' ");
                                while(($row_task=mysql_fetch_array($sql_task))!==false)
                                {
                                   $tmp_name=stripslashes(trim('<small><strong>'.$row_task[1].' '.$row_task[2].'</strong><br>'.$row_task[0].'</small>'));
                                   $alternative_staff.='<br>'.$tmp_name;
                                }
                                if($alternative_staff)
                                $st_label='<s>'.$st_label.'</s>'.$alternative_staff;
                           }
                      $current_staff_details[$sa_type][$staff_id].='
                      <tr >
                        <td '.$txt_color.'>'.$st_label.'</th>
                        <td '.$txt_color.' nowrap><small>'.$degree_name_str.'</small></th>
                        <td '.$txt_color.'><small>'.$t_subject_name.'</small>
                        <br><small>'.$t_room_no.'</small> </th>
                        </tr>';
                      }

                    }


                  }


              }



            }

          }
        }
      }
  }
if(sizeof($current_staff_details['a'])>0)
ksort($current_staff_details['a']);
if(sizeof($current_staff_details['le'])>0)
ksort($current_staff_details['le']);
if(sizeof($current_staff_details['p'])>0)
ksort($current_staff_details['p']);

  $attendance_details='
  <div class="col-sm-4 dashboard-container">
    <section class="panel">
        <div class="revenue-head">
            <span>
                <i class="icon-user-follow"></i>
            </span>
            <h3>Staff Current </h3>
             <span class="rev-combo pull-right">
        '.($current_time_txt).'
      </span>
        </div>
  <div class="dashboard-panel"><table width="283" cellpadding="0" cellspacing="0" class="table table-bordered staff_attendance">
  <tr bgcolor="#F4F4F4">
    <th width="35%" height="30">Staff</th>
    <th width="10%" >Class</th>
    <th width="55%" >Subject & Class Room</th>
    </tr> '.implode('',$current_staff_details['a']).implode('',$current_staff_details['le']).implode('',$current_staff_details['p']).'
   </table></div></section> </div>';

return $attendance_details;
}

function t_to_m($time)
{
  $time_array=explode(':',$time);
  return (($time_array[0]*60)+$time_array[1])+0;
}
