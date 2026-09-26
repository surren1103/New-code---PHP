<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
$a_username=$_SESSION['empusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
date_default_timezone_set('Asia/Kolkata');
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_dt=date("Y-m-d H:i:s");
//////////////Log////////////
include('widget.php');
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
////////////////////HEADER///////////////////////

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];

$d_flag=$_GET['flag'];
$year_label_array=array('','I','II','III','IV','Int.','VI','VII','VIII');
if($d_flag==1)
{
  $academic_course_name_label='Absent List';
  $f_course=$_GET['course'];
  $f_ayear=$_GET['ayear'];
  $f_cdate=$_GET['cdate'];
  $f_rtype=$_GET['rtype'];
  $f_rtype_list=array('t'=> 'Full Day', 'm' => 'Morning', 'e' => 'Evening');

if($f_course && is_numeric($f_course) && $f_ayear && is_numeric( $f_ayear ) && $f_cdate && is_numeric(str_replace('-','',$f_cdate)) && $f_rtype)
{
  $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND id="'.$f_course.'" ';
  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
  $row_section=mysqli_fetch_array($result_section);
  $c_id=$row_section['id'];
  $ref_course_name=$row_section['course_name'];
  $full_part_time=$row_section['full_part_time'];
  $degree_name=$row_section['degree_name'];
  $degree_short_name=$row_section['degree_short_name'];
  $department_name=$row_section['department_name'];
  $department_short_name=$row_section['department_short_name'];
  $year_of_start=$row_section['year_of_start'];
  $course_duration=$row_section['course_duration'];
  $semester_per_year=$row_section['semester_per_year'];
  $degree_name=stripslashes($degree_name);
  $course_duration=stripslashes($course_duration);
  $department_name=stripslashes($department_name);
  $full_part_time=stripslashes($full_part_time);


  if(trim($department_name)!='' && trim($department_name)!='-')
  $department_name=' - '.$department_name;
  else
  $department_name='';


  $sql_period=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  period_set_up WHERE del!=0  AND course_name="'.$ref_course_name.'" ORDER BY  period_no ASC');
  $session_details=array();
  while(($row_period=mysqli_fetch_array($sql_period))!=false)
  {
  $period_no=$row_period['period_no'];
  $prd_ses=$row_period['session'];
  $course_name=$row_period['course_name'];
  if($period_no)
  $session_details[strtolower($prd_ses)].=" att_period='$period_no' OR";
  }
    $mperiod=$session_details['morning'];
    $eperiod=$session_details['evening'];
    if($mperiod)
    $mperiod=" AND (".substr($mperiod,0,-2).")";
    if($eperiod)
    $eperiod=" AND (".substr($eperiod,0,-2).")";
    $absent_regno=array();
    $academic_year_ref=$academic_year_array[$ref_course_name]['regular'];
    if($mperiod && ($f_rtype=='t' || $f_rtype='m'))
    {
      $row_class=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT count(id), GROUP_CONCAT( att_absent SEPARATOR ',') FROM student_att_tb WHERE academic_year='$academic_year_ref' AND academic_date='$f_cdate'  AND course_id ='$f_course'  AND admission_year = '$f_ayear'  AND del=1 $mperiod "));
      $mcount=$row_class[0];
      $mabsent=$row_class[1];
      if($mcount>0){
        $mabsent_list=explode(',',$mabsent);
        $mabsent_list=array_unique($mabsent_list);
        for($i=0;$i<sizeof($mabsent_list ?? []);$i++)
        {
          $aregno=trim($mabsent_list[$i]);
          if($aregno!='')
          $absent_regno[$aregno]['m']='Absent';
        }
      }
    }
    if($eperiod && ($f_rtype=='t' || $f_rtype='e'))
    {
      $row_class=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT count(id), GROUP_CONCAT( att_absent SEPARATOR ',') FROM student_att_tb WHERE academic_year='$academic_year_ref' AND academic_date='$f_cdate'  AND course_id ='$f_course'  AND admission_year = '$f_ayear'  AND del=1 $eperiod "));
      $ecount=$row_class[0];
      $eabsent=$row_class[1];
      if($ecount>0){
        $eabsent_list=explode(',',$eabsent);
        $eabsent_list=array_unique($eabsent_list);
        for($i=0;$i<sizeof($eabsent_list);$i++)
        {
          $aregno=trim($eabsent_list[$i]);
          if($aregno!='')
          $absent_regno[$aregno]['e']='Absent';
        }
      }
    }
if(sizeof($absent_regno ?? [])>0)
{

  asort($absent_regno ?? []);


  $year_diff=substr($academic_year_ref,0,4)-substr($f_ayear,0,4);
  if($course_duration>$year_diff)
  $year_diff=$year_label_array[$year_diff].' - ';
  else $year_diff=$f_ayear.' - ';

$f_report_title='<h3>Course:   '.$year_diff.$degree_name.$department_name.'</h3>
<p><strong>Date:</strong> '.date('d-m-Y',strtotime($f_cdate)).' | '.$f_rtype_list[$f_rtype].'</p>';

$field_name_list_label="<table cellpadding='5' cellspacing='0' class='table table-bordered'>
<thead>
<tr bgcolor='#CCCCCC'>
<th width='50' nowrap height='30' align='left'>S.No.</th>
<th width='50' nowrap height='30' align='left'>R.No.</th>
<th width='250' nowrap height='30' align='left'>Student Name</th>
";
if($f_rtype=='t')
$field_name_list_label.="
<th width='50' nowrap height='30' align='left'> M </th>
<th width='50' nowrap height='30' align='left'> E </th>
";
$field_name_list_label.="</tr></thead><tbody>";
$counter=0;
foreach($absent_regno as $regno => $a_period)
{
    $sql_stu="SELECT * FROM student_profile_tb WHERE del=1 AND register_no='$regno' ";
    $result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_stu);
    $row_stu=mysqli_fetch_array($result_stu);
    $u_sid=$row_stu['id'];
    if($u_sid){
    $u_admission_no=$row_stu['admission_no'];
    $u_course_id=$row_stu['course_id'];
    $u_uregister_no=$row_stu['uregister_no'];
    $u_register_no=$row_stu['register_no'];
    $u_student_name=$row_stu['student_name'];
    $u_student_initial=$row_stu['student_initial'];

    $field_name_list_label.="<tr>
    <td nowrap valign='top'>".(++$counter)."</td>
    <td nowrap valign='top' >".stripslashes($u_register_no)."&nbsp;</td>
    <td nowrap valign='top' >".stripslashes($u_student_name)." ".stripslashes($u_student_initial)."&nbsp;</td>
    ";
    if($f_rtype=='t')
    $field_name_list_label.="
    <td nowrap valign='top' >".stripslashes($a_period['m'])."&nbsp;</td><td nowrap valign='top' >".stripslashes($a_period['e'])."&nbsp;</td>
    ";
    $field_name_list_label.="</tr>";

    }


}
$field_name_list_label.="</tbody></table>";
}
}
}
else if($d_flag==2)
{
  $academic_course_name_label='Student List';
  $f_course=$_GET['course'];
  $f_ayear=$_GET['ayear'];
  $f_cdate=$_GET['cdate'];
  $f_rtype=$_GET['rtype'];
  $f_rcat=$_GET['rcat'];
  $f_rtype_list=array( 'm' => 'Male', 'f' => 'Female');
  $class_type_array=array(
    'R' => " AND B.academic_type!='break' AND B.academic_type!='additional' ",
    'A' => " AND B.academic_type='additional' ",
    'B' => " AND B.academic_type='break' ");
    $class_label_array=array(
      'R' => " Regular ",
      'A' => " Additional ",
      'B' => " Break ");

if($f_course  && $f_cdate && is_numeric(str_replace('-','',$f_cdate)) && $f_rtype)
{
  $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND course_name="'.$f_course.'" ';
  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
  $course_list_array=array();
  $course_id_str='';
  while(($row_section=mysqli_fetch_array($result_section))!=false){
      $c_id=$row_section['id'];
      $ref_course_name=$row_section['course_name'];
      $full_part_time=$row_section['full_part_time'];
      $degree_name=$row_section['degree_name'];
      $degree_short_name=$row_section['degree_short_name'];
      $department_name=$row_section['department_name'];
      $department_short_name=$row_section['department_short_name'];
      $year_of_start=$row_section['year_of_start'];
      $course_duration=$row_section['course_duration'];
      $semester_per_year=$row_section['semester_per_year'];
      $degree_name=stripslashes($degree_name);
      $course_duration=stripslashes($course_duration);
      $department_name=stripslashes($department_name);
      $full_part_time=stripslashes($full_part_time);
      
      $course_list_array[$c_id]=$degree_name.' '.$department_short_name;
      $course_id_str.=" A.course_id='$c_id' OR";
  } 
  $academic_year_ref=$academic_year_array[$f_course][$f_rcat];
  if($course_id_str)$course_id_str=" AND (".substr($course_id_str,0,-2).") ";
  
 
$f_report_title='<h3>Course: '.($f_ayear?$year_label_array[$f_ayear].' - ':'').$f_course.'</h3>';

if($f_rtype_list[$f_rtype])
$f_report_title.='<p><strong>Gender:</strong> '.$f_rtype_list[$f_rtype].'</p>';
if($class_label_array[$f_rcat])
$f_report_title.='<p><strong>Type:</strong> '.ucwords($f_rcat).'</p>';

$f_report_title.='<p>As on  <strong>'.date('d-m-Y',strtotime($f_cdate)).'</strong></p>';

  $field_name_list_label="
  <table cellpadding='5' cellspacing='0' class='table table-bordered'>
  <thead>
  <tr bgcolor='#CCCCCC'>
  <th width='50' nowrap height='30' align='left'>S.No.</th>
  <th width='50' nowrap height='30' align='left'>R.No.</th>
  <th width='250' nowrap height='30' align='left'>Student Name</th>
  <th width='250' nowrap height='30' align='left'>Course</th>
  </tr></thead><tbody>";
  $counter=0;
  if($f_rtype_list[$f_rtype])
  $f_rtype_str=" AND A.student_gender='".$f_rtype_list[$f_rtype]."' ";
  if($f_ayear)
  $f_rtype_str.=" AND B.current_year='".$f_ayear."' ";
  


      $sql_stu="SELECT  A.id , A.admission_no, A.course_id, A.uregister_no, A.register_no, A.student_name, A.student_initial, B.current_year FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 $course_id_str AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$f_cdate') $f_rtype_str  AND B.del=1 AND B.academic_year='$academic_year_ref' AND B.academic_batch='$f_rcat' ORDER BY B.current_year ASC, A.academic_year DESC,  A.register_no ASC";
     
      $result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_stu);
      while(($row_stu=mysqli_fetch_array($result_stu))!=false)
      {
      $u_sid=$row_stu[0];
      $u_admission_no=$row_stu[1];
      $u_course_id=$row_stu[2];
      $u_uregister_no=$row_stu[3];
      $u_register_no=$row_stu[4];
      $u_student_name=$row_stu[5];
      $u_student_initial=$row_stu[6];
      $u_cyear=$row_stu[7];

      $field_name_list_label.="<tr>
      <td nowrap valign='top'>".(++$counter)."</td>
      <td nowrap valign='top' >".stripslashes($u_register_no)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($u_student_name)." ".stripslashes($u_student_initial)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($year_label_array[$u_cyear].' - '.$course_list_array[$u_course_id])."&nbsp;</td>
      </tr>";

      }


      $field_name_list_label.="</tbody></table>";




}
}
else if($d_flag==3)
{
  $academic_course_name_label='Student List';
  $f_course=$_GET['course'];
  $f_ayear=$_GET['ayear'];
  $f_cdate=$_GET['cdate'];
  $f_rtype=$_GET['rtype']; 
 
  $scholar_ship_details=array('s'=>'SC/ST','b'=>'BC','m'=>'MBC','f'=>'First Graduate');
$scholar_ship_array=array('scst'=>'SC/ST','bc'=>'BC','mbc'=>'MBC','1'=>'First Graduate');
$course_details=array();
$search_str1='';
if($f_course  && $f_cdate && is_numeric(str_replace('-','',$f_cdate)) && $f_rtype)
{
    
  $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND course_name="'.$f_course.'" ';
  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
  $course_list_array=array();
  $course_id_str='';
  while(($row_section=mysqli_fetch_array($result_section))!=false){
      $c_id=$row_section['id'];
      $ref_course_name=$row_section['course_name'];
      $full_part_time=$row_section['full_part_time'];
      $degree_name=$row_section['degree_name'];
      $degree_short_name=$row_section['degree_short_name'];
      $department_name=$row_section['department_name'];
      $department_short_name=$row_section['department_short_name'];
      $year_of_start=$row_section['year_of_start'];
      $course_duration=$row_section['course_duration'];
      $semester_per_year=$row_section['semester_per_year'];
      $degree_name=stripslashes($degree_name);
      $course_duration=stripslashes($course_duration);
      $department_name=stripslashes($department_name);
      $full_part_time=stripslashes($full_part_time);
      
      $course_list_array[$c_id]=$degree_name.' '.$department_short_name;
      $course_id_str.=" A.course_id='$c_id' OR";
  } 
  $academic_year_ref=$academic_year_array[$f_course]['regular'];
  $academic_year_ref1=$academic_year_array[$f_course]['additional'];
  if($course_id_str)$course_id_str=" AND (".substr($course_id_str,0,-2).") ";
    
  if($academic_year_ref && $academic_year_ref1)
       $course_id_str.=" AND ((B.academic_year='$academic_year_ref' AND B.academic_batch='regular') OR 
       (B.academic_year='$academic_year_ref1' AND B.academic_batch='additional'))";
  else if($academic_year_ref)
       $course_id_str.=" AND B.academic_year='$academic_year_ref' AND B.academic_batch='regular' ";
      
  $f_report_title='<h3>Course: '.($f_ayear?$year_label_array[$f_ayear].' - ':'').$f_course.'</h3>';

  if($scholar_ship_details[$f_rtype])
    $f_report_title.='<p><strong>Type:</strong> '.$scholar_ship_details[$f_rtype].'</p>';
    
    
 
  $f_report_title.='<p>As on  <strong>'.date('d-m-Y',strtotime($f_cdate)).'</strong></p>';

  $field_name_list_label="
  <table cellpadding='5' cellspacing='0' class='table table-bordered'>
  <thead>
  <tr bgcolor='#CCCCCC'>
  <th width='50' nowrap height='30' align='left'>S.No.</th>
  <th width='50' nowrap height='30' align='left'>R.No.</th>
  <th width='250' nowrap height='30' align='left'>Student Name</th>
  <th width='250' nowrap height='30' align='left'>Course Name</th> 
  <th width='150' nowrap height='30' align='left'>Scholarship Type</th> 
  </tr></thead><tbody>";
  $counter=0;
  $sql_stu='';
    
      if($f_ayear)
    $course_id_str.=" AND B.current_year='".$f_ayear."' ";
 

 
    
    $sql_stu='';
    if($f_rtype=='s')
    {
      $sql_stu="SELECT A.course_id, A.uregister_no, A.register_no, A.student_name, A.student_initial, B.current_year, A.caste_scholar_ship FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1   AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$f_cdate') AND B.del=1 $course_id_str AND A.scholar_ship='1' AND A.caste_scholar_ship!=''  AND A.caste_scholar_ship='scst'  ORDER BY B.current_year ASC, A.academic_year DESC,  A.register_no ASC ";
    }
    else if($f_rtype=='b')
    {
      $sql_stu="SELECT A.course_id, A.uregister_no, A.register_no, A.student_name, A.student_initial, B.current_year, A.caste_scholar_ship FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1   AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$f_cdate') AND B.del=1 $course_id_str AND A.scholar_ship='1' AND A.caste_scholar_ship!=''  AND A.caste_scholar_ship='bc'  ORDER BY B.current_year ASC, A.academic_year DESC,  A.register_no ASC ";
    }
    else if($f_rtype=='m')
    { 
      $sql_stu="SELECT A.course_id, A.uregister_no, A.register_no, A.student_name, A.student_initial, B.current_year, A.caste_scholar_ship FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1   AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$f_cdate') AND B.del=1 $course_id_str AND A.scholar_ship='1' AND A.caste_scholar_ship!=''  AND A.caste_scholar_ship='mbc'  ORDER BY B.current_year ASC, A.academic_year DESC,  A.register_no ASC ";
    }
    else if($f_rtype=='f')
    {
      $sql_stu="SELECT A.course_id, A.uregister_no, A.register_no, A.student_name, A.student_initial, B.current_year, A.first_graduate FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 $course_id_str AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$f_cdate') AND B.del=1 AND A.first_graduate='1'  ORDER BY B.current_year ASC, A.academic_year DESC,  A.register_no ASC ";
    }
    else if($f_rtype=='t')
    { 
      $sql_stu="(SELECT A.course_id, A.uregister_no, A.register_no, A.student_name, A.student_initial, B.current_year, A.caste_scholar_ship AS sctype FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1   AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$f_cdate') AND B.del=1 $course_id_str AND  A.scholar_ship='1' AND A.caste_scholar_ship!='' ORDER BY sctype DESC, B.current_year ASC, A.academic_year DESC,  A.register_no ASC ) UNION (SELECT A.course_id, A.uregister_no, A.register_no, A.student_name, A.student_initial, B.current_year,  A.first_graduate AS sctype FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1   AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$f_cdate') AND B.del=1 $course_id_str AND   A.first_graduate='1'  ORDER BY sctype DESC, B.current_year ASC, A.academic_year DESC,  A.register_no ASC)   ";
    }  
    if($sql_stu){
      $result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_stu);
      while(($row_stu=mysqli_fetch_array($result_stu))!=false)
      {
      $u_course_id=$row_stu[0];
      $u_uregister_no=$row_stu[1];
      $u_register_no=$row_stu[2];
      $u_student_name=$row_stu[3];
      $u_student_initial=$row_stu[4];
      $u_cyear=$row_stu[5];
      $u_scholar_ship_type=$row_stu[6]; 

 
      $field_name_list_label.="<tr>
      <td nowrap valign='top'>".(++$counter)."</td>
      <td nowrap valign='top' >".stripslashes($u_register_no)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($u_student_name)." ".stripslashes($u_student_initial)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($year_label_array[$u_cyear].' - '.$course_list_array[$u_course_id])."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($scholar_ship_array[$u_scholar_ship_type])."&nbsp;</td>
      </tr>";

      }
      }
      $field_name_list_label.="</tbody></table>";


}



}
else if($d_flag==4)
{
  $cat=$_REQUEST['cat'];
  $cdate=$_REQUEST['cdate'];
  $academic_course_name_label='Staff List';
  if($cat && $cdate){
  $department_array=array();
  $designation_array=array();
  $sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
  while(($row_section=mysqli_fetch_array($result_section))!=false)
  {
  $c_id=$row_section['id'];
  $category_name=$row_section['name'];
  $category_name=stripslashes($category_name);
  $department_array[$c_id]=$category_name;
  }
  $sql_section='SELECT * FROM  staff_desg_master WHERE  del=1 ORDER BY d_order ASC';
  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
  while(($row_section=mysqli_fetch_array($result_section))!=false)
  {
  $c_id=$row_section['id'];
  $category_name=$row_section['name'];
  $category_name=stripslashes($category_name);
  $designation_array[$c_id]=$category_name;
  }
  $sql_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  edu_setup_tb WHERE id="'.$cat.'"'));

  $f_report_title.='<p>Category:   <strong>'.$sql_cat[0].'</strong></p>';
  $field_name_list_label="
  <table cellpadding='5' 444 cellspacing='0' class='table table-bordered'>
  <thead>
  <tr bgcolor='#CCCCCC'>
  <th width='50' nowrap height='30' align='left'>S.No.</th>
  <th width='50' nowrap height='30' align='left'>S.ID</th>
  <th width='250' nowrap height='30' align='left'>Staff Name</th>
  <th width='250' nowrap height='30' align='left'>Designation</th>
  </tr></thead><tbody>";

    $staff_id_search_str=staffAuthentication(""); 
  $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND job_category='$cat' AND (releaving_date ='0000-00-00' OR releaving_date>'$cdate') $staff_id_search_str ORDER BY staff_id";
  $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
  $counter=0;
  while(($row_section=mysqli_fetch_array($result_sub))!=false)
    {
        $s_id=$row_section['id'];
        $staff_id=$row_section['staff_id'];
        $name_title=$row_section['staff_title'];
        $staff_name=$row_section['staff_name'];
        $staff_initial=$row_section['staff_initial'];


        $staff_name=stripslashes($staff_name);
        $staff_initial=stripslashes($staff_initial);
        if(trim($name_title))
        $name_title=$name_title.'. ';
        else
        $name_title='';
        $staff_name=trim($name_title.$staff_name.' '.$staff_initial);

        $department='';
        $designation='';
        $sql_search="SELECT * FROM staff_designation_tb WHERE del=1 AND staff_id='$s_id' AND is_academic=1 ORDER BY id DESC";
        $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
        if(mysqli_num_rows($result_search)>0)
        {
        $row_search=mysqli_fetch_array($result_search);
        $e_department=$row_search['department'];
        $e_designation=$row_search['designation'];
        $designation=$designation_array[$e_designation];
        $department=$department_array[$e_department];
        }

        $field_name_list_label.="<tr>
        <td nowrap valign='top'>".(++$counter)."</td>
        <td nowrap valign='top' >".stripslashes($staff_id)."&nbsp;</td>
        <td nowrap valign='top' >".stripslashes($staff_name)."&nbsp;</td>
        <td nowrap valign='top' >".stripslashes($designation)."&nbsp;</td>
        </tr>";

        }
        $field_name_list_label.="</tbody></table>";
  }
}
else if($d_flag==5)
{
  $cat=$_REQUEST['cat'];
  $cdate=$_REQUEST['cdate'];
  $atype=$_REQUEST['atype'];
  $academic_course_name_label='Staff Attendance';
  if($cdate && $atype)
  {
    $department_array=array(); 
    $sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
    $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
    while(($row_section=mysqli_fetch_array($result_section))!=false)
    {
    $c_id=$row_section['id'];
    $category_name=$row_section['name'];
    $category_name=stripslashes($category_name);
    $department_array[$c_id]=$category_name;
    }
    
    $sql_section='SELECT * FROM  staff_desg_master WHERE  del=1 ORDER BY d_order ASC';
    $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
    while(($row_section=mysqli_fetch_array($result_section))!=false)
    {
    $c_id=$row_section['id'];
    $category_name=$row_section['name'];
    $category_name=stripslashes($category_name);
    $designation_array[$c_id]=$category_name;
    }
    
    
  include_once('staff_attendance.php');
    $cat_str=''; 
    $sql_c_academic='SELECT * FROM  edu_setup_tb WHERE category="Category"  AND del!=0 ORDER BY category_order ASC';
	$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
	$f_category_name_list=array();
	while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
	{
        $cat_id=$row_c_academic['id'];                                                                      
        $category_name=$row_c_academic['category_name'];
        $f_category_name_list[$cat_id]=$category_name;
        if($cat_id==$cat)
        {
            $f_report_title.='<br><p>Category:   <strong>'.$sql_cat[0].'</strong></p>';
            $cat_str=' AND A.job_category="'.$cat_id.'" ';
        }
        else if(strtolower($category_name)=='hostel')
            $cat_str.=' AND A.job_category!="'.$cat_id.'" ';
	}
						
     

    $afn=trim(substr(strtolower($atype),0,9));
    $colspan="5";
    if($atype=='working')
    {     
    $td_head="<th width='200' nowrap align='left'> </th>  ";
    }
    else if($atype!='working' && $afn!='afternoon' && $afn!='forenoon'){
    $td_head="<th width='100' nowrap align='left' colspan='2'>". strtoupper(strtolower($atype)) ." Time</th>
    <th width='200' nowrap align='left'>Other FP </th>  ";
     $f_report_title.='<br><p>Attendance:   <strong>'.strtoupper(strtolower($atype)).'</strong> on '.date('d-m-Y',strtotime($cdate)).'</p>';
    $colspan="7";
    }
    else
    {
      $td_head=" 
      <th width='50' nowrap align='left'>Status</th>
      <th width='150' nowrap align='left'>Comments</th>
      <th width='50' nowrap align='left'>Last 7 days</th>
      <th width='50' nowrap align='left'>Periods</th>
      ";
       $colspan="8";
      $f_report_title.='<br><p>Attendance:   <strong>'.$atype.'</strong> on '.date('d-m-Y',strtotime($cdate)).'</p>';
    }

    if($atype=='out')
    { 
       $colspan="9";
    $td_head="
    <th width='100' nowrap align='left' colspan='2'>IN Time</th>".$td_head;
    } 

    $field_name_list_label=" 
    <table cellpadding='4' cellspacing='0' class='table table-bordered'>
    <thead  >
    <tr >
      <th nowrap valign='top' colspan='$colspan' height='30' class='border_none' > </th>
    </tr>
    <tr bgcolor='#CCCCCC'>
    <th width='50' nowrap height='20' align='left'>S.No.</th>
    <th width='50' nowrap align='left'>S.ID</th>
    <th width='200' nowrap align='left'>Staff Name</th>
    <th width='150' nowrap align='left'>Designation</th>
    ".
    $td_head
    ."
    </tr></thead>
   <tfoot >
    <tr >
      <th nowrap valign='top' colspan='$colspan' height='30' class='border_none' > </th>
    </tr>
    </tfoot>
    <tbody>";
    $counter=0;
    $counter1=0;
    $abStr=array('p'=>'Present','la'=>'Late','pe'=>'Permission','a'=>'Absent');
    $abClr=array('la'=>"style='background:rgba(253,216,53,0.6);'",
    'pe'=>"style='background:rgba(255,179,0,0.6);'",
    'a'=>"style='background:rgba(255,171,145,0.6);'",
    'o' => "style='background:rgba(255,138,101,0.7);'");
    
    /*$sql_c_academic='SELECT * FROM  edu_setup_tb WHERE category="Category" '.$cat_str1.'  AND del!=0 ORDER BY category_order ASC';
	$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
	while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
	{
     $cts_id=$row_c_academic['id'];
     $category_name=$row_c_academic['category_name'];
                                                        

  $sql_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, staff_id, att_category, staff_title, staff_name, staff_initial, job_category 
    FROM staff_profile_tb WHERE del =1   AND ( releaving_date='0000-00-00' OR releaving_date>'$cdate')  $cat_str ORDER BY staff_id ASC ");
    */ 
    $staff_order=getstaffOrder();
  $staff_order_str="";
  if($staff_order)
  $staff_order_str=" ORDER BY FIELD(A.id, $staff_order)";
          
          $staff_authentication_str=staffAuthentication("A.");
         
  
     $sql_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  A.id , A.staff_id, A.att_category, A.staff_title, A.staff_name, A.staff_initial, A.job_category, B.category_sname, B.id
  FROM staff_profile_tb AS A
  INNER JOIN edu_setup_tb AS B ON A.job_category = B.id
  WHERE A.del =1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cdate')  $cat_str
  AND B.category = 'Category'   $staff_authentication_str  $staff_order_str ");
  
   
      
    $dept_time_details=array();
    $field_name_array=array();
    $f_tmp_data='';
    $dept_data_list=array();
    $final_staff_list=array();
    $final_cat_att=array();
    $format_type=0;
     while(($row_staff=mysqli_fetch_array($sql_staff))!=false)
    {
        $st_id=$row_staff[0];
        $staff_id=$row_staff[1];
        $att_category=$row_staff[2];
        $name_title=$row_staff[3];
        $staff_name=$row_staff[4];
        $staff_initial=$row_staff[5];
        $jcat=$row_staff[6];
        

        $staff_name=stripslashes($staff_name);
        $staff_initial=stripslashes($staff_initial);
        if(trim($name_title))
        $name_title=$name_title.'. ';
        else
        $name_title='';
        $staff_name=trim($name_title.$staff_name.' '.$staff_initial);
        
       
        $e_department='0';
        $e_designation=0;
        $sql_search="SELECT * FROM staff_designation_tb WHERE del=1 AND staff_id='$st_id' AND is_academic=1 ORDER BY id DESC";
        $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
        if(mysqli_num_rows($result_search)>0)
        {
        $row_search=mysqli_fetch_array($result_search);
        $e_department=$row_search['department']; 
        $e_designation=$row_search['designation']; 
        }
        $e_designation=$designation_array[$e_designation];
        $final_staff_list[$st_id]['id']=$staff_id;
		$final_staff_list[$st_id]['name']=$staff_name;
		$final_staff_list[$st_id]['dept']=$department_array[$e_department];
     

        $late_permission=getLPTime($att_category);
        $attendance_status=getAttendance($st_id,$staff_id,$cdate,$late_permission,'actual'); 
        $crntime=strtotime(date('Y-m-d H:i:s'));
        
        
        if($attendance_status['s']!='H')
        {
         $final_cat_att[$jcat]['wstaff']++; 
         if($attendance_status['mt'])  
          $final_cat_att[$jcat]['m'][$attendance_status['m']]++;
      
          if($attendance_status['et'])  
          $final_cat_att[$jcat]['e'][$attendance_status['e']]++;
       
          
        }

        $io_time='';
        $so_time='';
        if($atype=='working')
        {
        $final_cat_att[$jcat]['tstaff']++;
          if($attendance_status['s']!='H') 
          $io_time='Working'; 
          else 
          $io_time='Holiday';
          
          $dept_data_list[$e_department][$io_time][]="
          <td nowrap valign='top' >".stripslashes($staff_id)."&nbsp;</td>
          <td nowrap valign='top' >".stripslashes($staff_name)."&nbsp;</td> 
          <td valign='top' >".stripslashes($e_designation)."&nbsp;</td>
          <td nowrap valign='top' >&nbsp;</td>
          </tr>";
        }
        else {
       
     //if($frmtime<$crntime && $frmtime!=''){ 
         $final_cat_att[$jcat]['tstaff']++;
        if($afn=='afternoon' || $afn=='forenoon')
        {
            $format_type=1;
          $fp_status='No FP';
          $fp_comments='';
          if($attendance_status['mt']=='' && $attendance_status['s']!='H' && $atype=='Forenoon Not Showing')
          $io_time=1;
          else if($attendance_status['et']=='' && $attendance_status['s']!='H' && $atype=='Afternoon Not Showing')
          $io_time=1;
          if(($afn=='forenoon' && $attendance_status['s']!='H')){
            $row_l=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.status, A.id, A.r_att, A.m_att, B.leave_type, B.comments FROM att_leave_request_more AS A INNER JOIN att_leave_request AS B ON A.request_id=B.id WHERE A.del=1 AND A.req_date='$cdate' AND A.staff_id='$st_id' AND (A.r_session='fullday' OR A.r_session='forenoon') AND A.status<=1 AND B.del=1"));
            if($row_l[1])
            {
            $fp_status='LR Taken';
            if($row_l[0]==1)
            $fp_status='LR Approved';
            $r_att=$row_l[2];
            $m_att=$row_l[3];
            $fp_comments=$row_l[4].' | '.(($r_att==$m_att)? $r_att : '<del>'.$r_att.'</del> '.$m_att);


            if($atype=='Forenoon Leave')
            $io_time=1;
            else if($row_l[0]==1 && $atype=='Forenoon Leave Approval')
            $io_time=1;
            }

          }
          else if($afn=='afternoon' && $attendance_status['s']!='H' ){
            $row_l=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.status, A.id, A.r_att, A.m_att, B.leave_type, B.comments FROM att_leave_request_more AS A INNER JOIN att_leave_request AS B ON A.request_id=B.id WHERE A.del=1 AND A.req_date='$cdate' AND A.staff_id='$st_id' AND (A.r_session='fullday' OR A.r_session='afternoon') AND A.status<=1 AND B.del=1"));
            if($row_l[1])
            {
            $fp_status='LR Taken';
            if($row_l[0]==1)
            $fp_status='LR Approved';
            $r_att=$row_l[2];
            $m_att=$row_l[3];
            $fp_comments=$row_l[4].' | '.(($r_att==$m_att)? $r_att : '<del>'.$r_att.'</del> '.$m_att);
            if($atype=='Afternoon Leave')
            $io_time=1;
            else if($row_l[0]==1 && $atype=='Afternoon Leave Approval')
            $io_time=1;
            }
          }
          if($io_time==1){
          $dept_data_list[$e_department][]="
          <td nowrap valign='top' >".stripslashes($staff_id)."&nbsp;</td>
          <td nowrap valign='top' >".stripslashes($staff_name)."&nbsp;</td> 
          <td valign='top' >".stripslashes($e_designation)."&nbsp;</td>
          <td nowrap valign='top' >".$fp_status."</td>
          <td nowrap valign='top' >".$fp_comments."</td>
          <td nowrap valign='top' >&nbsp;</td>
          <td nowrap valign='top' >&nbsp;</td>
          </tr>";
        }
        }
        else{
            $format_type=2;
         $intime='';
         $inout_status='';
         $bgcolor='';
         if($atype=='out' && $attendance_status['s']!='H')
         {
          
         $min_status='';
         $min_flag='';
         $min_time=$attendance_status['mt'];
         $min_flag=$attendance_status['mpu'];
        $bgcolor=$abClr[$attendance_status['m']];
        if($attendance_status['mt']) 
        $min_status=$abStr[$attendance_status['m']];   
        else if(!$attendance_status['mt'])
        {
            $final_cat_att[$jcat]['m']['ab']++;
            $row_l=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.status, A.id, A.r_att, A.m_att, B.leave_type, B.comments FROM att_leave_request_more AS A INNER JOIN att_leave_request AS B ON A.request_id=B.id WHERE A.del=1 AND A.req_date='$cdate' AND A.staff_id='$st_id' AND (A.r_session='fullday' OR A.r_session='forenoon') AND A.status<=1 AND B.del=1"));
            if($row_l[1])
            {
            $min_time='LR Taken';
            $min_flag='';
            $final_cat_att[$jcat]['m']['lrt']++;
            if($row_l[0]==1)
            {
            $final_cat_att[$jcat]['m']['lra']++;
            $min_time='LR Approved';
            $min_flag='';
            }
            $r_att=$row_l[2];
            $m_att=$row_l[3];
            $min_status=$row_l[4].' | '.(($r_att==$m_att)? $r_att : '<del>'.$r_att.'</del> '.$m_att); 
            }
            $bgcolor=$abClr['o'];
            if($min_status=='')$min_status='No FP'; 
            if($min_time==''){$min_time='-';$min_flag='';   }
        } 
        
        $intime="
        <td nowrap valign='top' $bgcolor>".$min_time."<br><small>".$min_flag."</small>&nbsp;</td>
        <td nowrap valign='top' $bgcolor>".$min_status."&nbsp;</td>";
        $bgcolor='';
        
         }
        
        if($attendance_status['mt'] && $attendance_status['s']!='H' && $atype=='in')
        { 
            $io_time=$attendance_status['mt'];
            $io_flag=$attendance_status['mpu'];
      //   print_r($attendance_status['mpu'].'<br>');
         
            $inout_status=$abStr[$attendance_status['m']];
            $bgcolor=$abClr[$attendance_status['m']];  
        }
        else if($attendance_status['s']!='H' && $atype=='in')
        {  
            $final_cat_att[$jcat]['m']['ab']++;
            $row_l=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.status, A.id, A.r_att, A.m_att, B.leave_type, B.comments FROM att_leave_request_more AS A INNER JOIN att_leave_request AS B ON A.request_id=B.id WHERE A.del=1 AND A.req_date='$cdate' AND A.staff_id='$st_id' AND (A.r_session='fullday' OR A.r_session='forenoon') AND A.status<=1 AND B.del=1"));
            if($row_l[1])
            {
            $io_time='LR Taken';
            $io_flag='';
            $final_cat_att[$jcat]['m']['lrt']++;
            if($row_l[0]==1)
            {
            $final_cat_att[$jcat]['m']['lra']++;
            $io_time='LR Approved';
            $io_flag='';
            }
            $r_att=$row_l[2];
            $m_att=$row_l[3];
            $inout_status=$row_l[4].' | '.(($r_att==$m_att)? $r_att : '<del>'.$r_att.'</del> '.$m_att); 
            } 
            $bgcolor=$abClr['o'];
            if($inout_status=='')$inout_status='No FP';
            if($io_time==''){$io_time='-';$io_flag='';   }
        }
        else if($attendance_status['et'] && $attendance_status['s']!='H' && $atype=='out')
        {
            $io_time=$attendance_status['et']; 
            $io_flag=$attendance_status['epu'];
            $inout_status=$abStr[$attendance_status['e']];  
            $bgcolor=$abClr[$attendance_status['e']];
        }
        else if($attendance_status['s']!='H' && $atype=='out')
        {  
            $final_cat_att[$jcat]['e']['ab']++;
            $row_l=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.status, A.id, A.r_att, A.m_att, B.leave_type, B.comments FROM att_leave_request_more AS A INNER JOIN att_leave_request AS B ON A.request_id=B.id WHERE A.del=1 AND A.req_date='$cdate' AND A.staff_id='$st_id' AND (A.r_session='fullday' OR A.r_session='afternoon') AND A.status<=1 AND B.del=1"));
            if($row_l[1])
            {
            $io_time='LR Taken';
            $io_flag='';
            $final_cat_att[$jcat]['e']['lrt']++;
            if($row_l[0]==1)
            {
            $final_cat_att[$jcat]['e']['lra']++;
            $io_time='LR Approved';
            $io_flag='';
            }
            $r_att=$row_l[2];
            $m_att=$row_l[3];
            $inout_status=$row_l[4].' | '.(($r_att==$m_att)? $r_att : '<del>'.$r_att.'</del> '.$m_att); 
            } 
            $bgcolor=$abClr['o'];
            if($inout_status=='')$inout_status='No FP';
            if($io_time==''){$io_time='-';$io_flag='';   }
        }
        else if($attendance_status['m']=='la' && $attendance_status['s']!='H' && $atype=='late')
        $io_time=$attendance_status['mt'];
        else if($attendance_status['m']=='pe' && $attendance_status['s']!='H' && $atype=='permission')
        $io_time=$attendance_status['mt'];
        else if($attendance_status['e']=='la' && $attendance_status['s']!='H' && $atype=='out late')
        $io_time=$attendance_status['et'];
        else if($attendance_status['e']=='pe' && $attendance_status['s']!='H' && $atype=='out permission')
        $io_time=$attendance_status['et'];

        if($io_time){ 
            
            if($attendance_status['mt'])
            $so_time=$attendance_status['mt']; 
            else if($attendance_status['et'])
            $so_time=$attendance_status['et']; 
            else
            $so_time='23:50:00'; 
             
            $ftime=strtotime(date('Y-m-d'));   //.' '.$so_time
            $dept_data_list[$e_department][$ftime][]=" 
            <td nowrap valign='top' >".stripslashes($staff_id)."&nbsp;</td>
            <td nowrap valign='top' >".stripslashes($staff_name)."&nbsp;</td>
            <td valign='top' >".stripslashes($e_designation)."&nbsp;</td>
            ".$intime."
            <td nowrap valign='top' $bgcolor>".$io_time."<br><small>".$io_flag."</small>&nbsp;</td>
            <td nowrap valign='top' $bgcolor>".$inout_status."&nbsp;</td> 
          <td  valign='top' >".str_replace(', ', ' -<br>', $attendance_status['other_entry'] ?? '')
.($attendance_status['other_entry']?' -':'')."&nbsp;</td> 
          


            </tr>";
      }
      }
       
       // }
        }

    }
    
    if($format_type==1)
    {
        foreach($department_array as $d_id => $d_name)
        {
           if(sizeof($dept_data_list[$d_id]??[])>0) 
           {
                $field_name_list_label.=  "<tr bgcolor='#F4F4F4'>
                  <td nowrap valign='top' colspan='$colspan'><strong>$d_name</strong></td>
                  </tr>";
              foreach($dept_data_list[$d_id] as $st_key => $staff_time)
              {
                $field_name_list_label.=  "<tr>
                <td nowrap valign='top'>".(++$counter)."</td>". $staff_time; 
              } 
           }
        }
    }
    else if($format_type==2)
    {
      
    
    foreach($department_array as $d_id => $d_name)
    {
        $dept_time_details=$dept_data_list[$d_id];
        if(sizeof($dept_time_details??[])>0) 
        {
          //  ksort($dept_time_details);
             $field_name_list_label.=  "<tr bgcolor='#F4F4F4'>
                  <td nowrap valign='top' colspan='$colspan'><strong>$d_name</strong></td>
                  </tr>";
            foreach($dept_time_details as $key => $staff_details)
            {
                foreach($staff_details as $st_key => $staff_time)
                {
                    $field_name_list_label.=  "<tr>
                    <td nowrap valign='top'>".(++$counter)."</td>". $staff_time; 
                }  
            } 
        } 
    }
        
    
    
    }
    else
    {
      
    if($atype=='working')
    {
        foreach($department_array as $d_id => $d_name)
        {
            $dept_time_details=$dept_data_list[$d_id]; 
              if(sizeof($dept_time_details['Working']??[])>0) 
              {  
                  $field_name_list_label.=  "<tr bgcolor='#F4F4F4'>
                  <td nowrap valign='top' colspan='$colspan'><strong>$d_name - Working</strong></td>
                  </tr>"; 
                  foreach($dept_time_details['Working'] as $st_key => $staff_time)
                  {
                    $field_name_list_label.=  "<tr>
                    <td nowrap valign='top'>".(++$counter)."</td>". $staff_time; 
                  } 
              }
              
              if(sizeof($dept_time_details['Holiday']??[])>0) 
              {  
                  $field_name_list_label.=  "<tr bgcolor='#F4F4F4'>
                  <td nowrap valign='top' colspan='$colspan'><strong>$d_name - Holiday</strong></td>
                  </tr>"; 
                  foreach($dept_time_details['Holiday'] as $st_key => $staff_time)
                  {
                    $field_name_list_label.=  "<tr>
                    <td nowrap valign='top'>".(++$counter)."</td>". $staff_time; 
                  } 
              } 
        }
    }
    
    }
 
    /*
    if($f_tmp_data)
    $field_name_list_label.=  "<tr bgcolor='#F4F4F4'>
      <td nowrap valign='top' colspan='$colspan'><strong>$category_name</strong></td>
      </tr>".$f_tmp_data;
    
 	} */

    $field_name_list_label.="</tbody></table>";
   
if($atype=='in' || $atype=='out')
	{
	    $cat_data_tmp='
					 <table cellpadding="0" cellspacing="0" border="0"  class="table table-bordered" > 
					 <tr><td '.($atype=='out'?' rowspan="2" ':'').'>
                   <table cellpadding="5" cellspacing="0" border="0"  class="table table-bordered" >
                   <thead>
                   <tr bgcolor="#CCCCCC">
                   <th width="120" rowspan="2" height="35">Category</th>
                   <th width="30" rowspan="2" bgcolor="#B4B4B4">#S</th>
                   <th width="30" rowspan="2" bgcolor="#D4D4D4">#Sch</th>
                   <th colspan="7">Morning</th>
                   '.($atype=='out'?'<th colspan="7">Evening</th>':'').'  
                   </tr>
                   <tr> 
                   <th width="30" bgcolor="#E1ECD7">P</th>
                   <th width="30" bgcolor="#E1ECD7">La</th>
                   <th width="30" bgcolor="#E1ECD7">Per</th> 
                   <th width="30" bgcolor="#E1ECD7">Ab</th> 
                   <th width="30" bgcolor="#E1ECD7">AP</th> 
                   <th width="30" bgcolor="#E1ECD7">SLRG</th> 
                   <th width="30" bgcolor="#E1ECD7">SLRA</th> 
                   
                   '.($atype=='out'?'
                   <th width="30" bgcolor="#F3DC7B">P</th>
                   <th width="30" bgcolor="#F3DC7B">La</th>
                   <th width="30" bgcolor="#F3DC7B">Per</th> 
                   <th width="30" bgcolor="#F3DC7B">Ab</th> 
                   <th width="30" bgcolor="#F3DC7B">AP</th> 
                   <th width="30" bgcolor="#F3DC7B">SLRG</th> 
                   <th width="30" bgcolor="#F3DC7B">SLRA</th>':'').'
                     
                   </tr>
                   </thead><tbody>';
                    
                   $f_tot_att=array();
            	   foreach($f_category_name_list as $catid => $catname)
            	   {
            	       
            	   $cat_data_tmp.='<tr> 
                   <td > '.$catname.'</td>
                   <td class="text-right" bgcolor="#B4B4B4"> <strong>'.($final_cat_att[$catid]['tstaff']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#D4D4D4"> <strong>'.($final_cat_att[$catid]['wstaff']+0).'</strong> </td>
                    
                   <td class="text-right" bgcolor="#EFFAE4"> '.($final_cat_att[$catid]['m']['p']+$final_cat_att[$catid]['m']['la']+$final_cat_att[$catid]['m']['pe']+0).' </td>
                   <td class="text-right" bgcolor="#EFFAE4"> '.($final_cat_att[$catid]['m']['la']+0).' </td>
                   <td class="text-right" bgcolor="#EFFAE4"> '.($final_cat_att[$catid]['m']['pe']+0).' </td>
                   <td class="text-right" bgcolor="#EFFAE4"> '.($final_cat_att[$catid]['m']['a']+$final_cat_att[$catid]['m']['ab']+0).' </td>
                   <td class="text-right" bgcolor="#EFFAE4"> '.($final_cat_att[$catid]['m']['a']+0).' </td>
                   <td class="text-right" bgcolor="#EFFAE4"> '.($final_cat_att[$catid]['m']['lrt']+0).' </td>
                   <td class="text-right" bgcolor="#EFFAE4"> '.($final_cat_att[$catid]['m']['lra']+0).' </td>
                   
                   '.($atype=='out'?'
                   <td class="text-right" bgcolor="#FEE785"> '.($final_cat_att[$catid]['e']['p']+$final_cat_att[$catid]['e']['la']+$final_cat_att[$catid]['e']['pe']+0).' </td>
                   <td class="text-right" bgcolor="#FEE785"> '.($final_cat_att[$catid]['e']['la']+0).' </td>
                   <td class="text-right" bgcolor="#FEE785"> '.($final_cat_att[$catid]['e']['pe']+0).' </td>
                   <td class="text-right" bgcolor="#FEE785"> '.($final_cat_att[$catid]['e']['a']+$final_cat_att[$catid]['e']['ab']+0).' </td>
                   <td class="text-right" bgcolor="#FEE785"> '.($final_cat_att[$catid]['e']['a']+0).' </td>
                   <td class="text-right" bgcolor="#FEE785"> '.($final_cat_att[$catid]['e']['lrt']+0).' </td>
                   <td class="text-right" bgcolor="#FEE785"> '.($final_cat_att[$catid]['e']['lra']+0).' </td>':'').' 
                   </tr>';
                   $f_tot_att['tstaff']+=$final_cat_att[$catid]['tstaff']+0;
                   $f_tot_att['wstaff']+=$final_cat_att[$catid]['wstaff']+0;
                   $f_tot_att['m']['p']+=$final_cat_att[$catid]['m']['p']+0;
                   $f_tot_att['m']['la']+=$final_cat_att[$catid]['m']['la']+0;
                   $f_tot_att['m']['pe']+=$final_cat_att[$catid]['m']['pe']+0;
                   $f_tot_att['m']['a']+=$final_cat_att[$catid]['m']['a']+0;
                   $f_tot_att['m']['ab']+=$final_cat_att[$catid]['m']['ab']+0;
                   $f_tot_att['m']['lrt']+=$final_cat_att[$catid]['m']['lrt']+0;
                   $f_tot_att['m']['lra']+=$final_cat_att[$catid]['m']['lra']+0;
                   
                   
                   $f_tot_att['e']['p']+=$final_cat_att[$catid]['e']['p']+0;
                   $f_tot_att['e']['la']+=$final_cat_att[$catid]['e']['la']+0;
                   $f_tot_att['e']['pe']+=$final_cat_att[$catid]['e']['pe']+0;
                   $f_tot_att['e']['a']+=$final_cat_att[$catid]['e']['a']+0;
                   $f_tot_att['e']['ab']+=$final_cat_att[$catid]['e']['ab']+0;
                   $f_tot_att['e']['lrt']+=$final_cat_att[$catid]['e']['lrt']+0;
                   $f_tot_att['e']['lra']+=$final_cat_att[$catid]['e']['lra']+0;
                   
                   
                   $f_tot_att['m']['present']+=$final_cat_att[$catid]['m']['p']+$final_cat_att[$catid]['m']['la']+$final_cat_att[$catid]['m']['pe']+0;
                   $f_tot_att['e']['present']+=$final_cat_att[$catid]['e']['p']+$final_cat_att[$catid]['e']['la']+$final_cat_att[$catid]['e']['pe']+0;
                   
                   $f_tot_att['m']['absent']+=$final_cat_att[$catid]['m']['a']+0;
                   $f_tot_att['e']['absent']+=$final_cat_att[$catid]['e']['a']+0;
                   
                   
            	       
            	   }
            	   
            	   $cat_data_tmp.='<tr> 
                   <td > <strong>Total</strong></td>
                   <td class="text-right" bgcolor="#B4B4B4"> <strong>'.($f_tot_att['tstaff']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#D4D4D4"> <strong>'.($f_tot_att['wstaff']+0).'</strong> </td>
                    
                   <td class="text-right" bgcolor="#EFFAE4"> <strong>'.($f_tot_att['m']['present']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#EFFAE4"> <strong>'.($f_tot_att['m']['la']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#EFFAE4"> <strong>'.($f_tot_att['m']['pe']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#EFFAE4"> <strong>'.($f_tot_att['m']['a']+$f_tot_att['m']['ab']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#EFFAE4"> <strong>'.($f_tot_att['m']['a']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#EFFAE4"> <strong>'.($f_tot_att['m']['lrt']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#EFFAE4"> <strong>'.($f_tot_att['m']['lra']+0).'</strong> </td>
                   
                   '.($atype=='out'?'
                   <td class="text-right" bgcolor="#FEE785"> <strong>'.($f_tot_att['e']['present']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#FEE785"> <strong>'.($f_tot_att['e']['la']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#FEE785"> <strong>'.($f_tot_att['e']['pe']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#FEE785"> <strong>'.($f_tot_att['e']['a']+$f_tot_att['e']['ab']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#FEE785"> <strong>'.($f_tot_att['e']['a']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#FEE785"> <strong>'.($f_tot_att['e']['lrt']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#FEE785"> <strong>'.($f_tot_att['e']['lra']+0).'</strong> </td>':'').' 
                   </tr>
                   </tbody></table></td><td nowrap>
                    <p style="text-align:center; padding:10px 8px 0px; font-size:13px; white-space:nowrap;" >Morning<br>Present<br><br>
                   <span style="font-size:30px; line-height:35px;">'.$f_tot_att['m']['present'].'</span><span style="font-size:20px; color:#999; line-height:35px;">'.($f_tot_att['m']['absent']>0?' + '.$f_tot_att['m']['absent']:'').'</span><br>
                  <span style="text-align:center; padding:10px 8px 0px; font-size:13px; white-space:nowrap;" > of '.($f_tot_att['tstaff']+0).'</span></p></td></tr> '.($atype=='out'?'
                  <tr><td nowrap> <p style="text-align:center; padding:10px 8px 0px; font-size:13px; white-space:nowrap;" > Evening<br>Present<br></br>
                   <span style="font-size:30px; line-height:35px;">'.$f_tot_att['e']['present'].'</span> <span style="font-size:20px; color:#999; line-height:35px;">'.($f_tot_att['e']['absent']>0?' + '.$f_tot_att['e']['absent']:'').'</span><br><span style="text-align:center; padding:10px 8px 0px; font-size:13px; white-space:nowrap;" > of '.($f_tot_att['tstaff']+0).'</span></p>
                  </td> </tr>':'').' </table>
                    <p><small><strong>Note:</strong> #S: Staff Strength / #Sch: Staff Scheduled  / P: Present / La: Late / Per: Permission / Ab: Absences / AP: Absences Punch / SLRG: Self Leave Request Generated / SLRA: Self Leave Request Approved</small></p> 
                   ';
            	    
	         $field_name_list_label=$cat_data_tmp.$field_name_list_label;
	         $status_string=array( '0'=>'Pending', '1' => 'Approved', '2' => 'Rejected', '3' => 'Cancelled');
	         foreach($status_string as $status_id => $status_name)
	         {
		 $field_smr_ack='';
				 $counter=0;   
                 $counter1=0;
				///////////////////////////LEave Request////////////////////
               $sql_fee="SELECT * FROM 	att_leave_request  where del=1 AND (DATE(created_dt)='$cdate' OR DATE(updated_dt)='$cdate') AND status='$status_id' ORDER BY created_dt ";
               $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
               if(mysqli_num_rows($result_fee)>0)
               {
				$field_smr_ack_tmp='';
               $status_name_array=array('Pending','Approve','Rejected');
               while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
               {
               $r_id=$row_fee['id'];
               $request_id=$row_fee['request_id'];
               $st_id=$row_fee['staff_id'];
               $staff_img=$row_fee['staff_img'];
               $from_date=$row_fee['from_date'];
               $to_date=$row_fee['to_date'];
               $leave_for=$row_fee['leave_for'];
               $leave_stype=$row_fee['leave_type'];
               $l_comments=$row_fee['comments'];
               $l_status=$row_fee['status'];
               $l_created_dt=$row_fee['created_dt'];
               $l_updated_dt=$row_fee['updated_dt'];
               $l_updated_by=$row_fee['updated_by'];
               $l_comments=stripslashes($l_comments);
             
               $staff_id=$final_staff_list[$st_id]['id'];
			   $staff_name=$final_staff_list[$st_id]['name'];
			   $staff_dept=$final_staff_list[$st_id]['dept'];
               $l_updated_status='';
               if($l_status>0) 
               $l_updated_status='<small><br>by '.($l_status==3?$staff_id:$l_updated_by).'<br>on '.date('d-m-Y h:i a',strtotime($l_updated_dt)).'</small>'; 
               
				 
			   if($staff_id){ 
               if($from_date!='0000-00-00' && $from_date)
               $from_date=date('d-m-Y, l',strtotime($from_date));
               else
               $from_date='';
               if($to_date!='0000-00-00' && $to_date)
               $to_date=date('d-m-Y, l',strtotime($to_date));
               else
               $to_date='';
               if($from_date==$to_date)
               $to_date='';
               else
               $to_date=' - '.$to_date;

               $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM att_leave_request_more WHERE del=1 AND request_id='$r_id' ");
               $number_of_days=0;
               $leave_date_string='';
               while(($row_leave=mysqli_fetch_array($sql_leave))!=false)
               {
                 $req_date=$row_leave['req_date'];
                 $r_session=$row_leave['r_session'];
                 $r_cl_days=$row_leave['cl_days'];
                 $r_el_days=$row_leave['el_days'];
                 $r_od_days=$row_leave['od_days'];
                 $r_lop_days=$row_leave['lop_days'];
                 $r_att=$row_leave['r_att'];
                 $m_att=$row_leave['m_att'];
                 $leave_type='';
                 if($r_cl_days>0) $leave_type='CL';
                 else if($r_el_days>0) $leave_type='EL';
                 else if($r_od_days>0) $leave_type='OD';
                 else if($r_lop_days>0) $leave_type='LOP';
                 $number_of_days+=$r_cl_days+$r_el_days+$r_od_days+$r_lop_days;

                 $leave_date_string.=date('d M, D',strtotime($req_date)).(strtolower($r_session)!='fullday'?' ('.ucwords(substr($r_session,0,1)).')':'')." : ".(($r_att==$m_att || $l_status!=1)? $r_att.', ' : '<del>'.$r_att.'</del> '.$m_att.', ');
             
             
                }

               if($field_smr_ack_tmp!='')
            $field_smr_ack_tmp.='<tr >';
            
            $counter++;
			$field_smr_ack_tmp.=' 
                <td>'.(++$counter1).'</td>
                <td height="35" nowrap>'.$staff_id.'</td> 
                <td nowrap>'.$staff_name.'<br>'.$staff_dept.'</td>
                <td nowrap>LR'.$request_id.'</td> 
                <td>'.$from_date.$to_date.' | '.$number_of_days.($number_of_days>1?' days':' day').' | '.$leave_stype.'<br>
                <small>'.substr($leave_date_string,0,-2).'<br>Generated on '.date('d-m-Y h:i a',strtotime($l_created_dt)).'</small></td> 
                <td nowrap>'.$status_string[$l_status].$l_updated_status.'</td>
                </tr>';
				}
               }
			   if($field_smr_ack_tmp)
			    $field_smr_ack.=  "<tr>
                  <td  bgcolor='#F4F4F4' valign='top' rowspan='$counter' ><strong>Pre Leave</strong></td>  
                  ".$field_smr_ack_tmp; 
				  
             }
		   
		   ////////////////////////Permission REquest/////////////////////////
             $sql_fee="SELECT * FROM 	att_permission_request  where del=1  AND (DATE(created_dt)='$cdate' OR DATE(updated_dt)='$cdate') AND status='$status_id'  ORDER BY created_dt ASC ";
             $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
             if(mysqli_num_rows($result_fee)>0)
             {
				$field_smr_ack_tmp='';
				$counter=0;
             while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
             {
             $r_id=$row_fee['id'];
             $request_id=$row_fee['request_id'];
             $st_id=$row_fee['staff_id'];
             $staff_img=$row_fee['staff_img'];
             $l_from_date=$row_fee['from_date'];
             $l_to_date=$row_fee['to_date'];
             $l_p_type=$row_fee['p_type'];
             $l_comments=$row_fee['comments'];
             $l_status=$row_fee['status'];
             $l_created_dt=$row_fee['created_dt']; 
             $l_updated_dt=$row_fee['updated_dt'];
             $l_updated_by=$row_fee['updated_by'];  
             $l_comments=stripslashes($l_comments);
             $l_p_type=ucwords(stripslashes($l_p_type));

             $staff_id=$final_staff_list[$st_id]['id'];
			 $staff_name=$final_staff_list[$st_id]['name'];
			 $staff_dept=$final_staff_list[$st_id]['dept'];
             $l_updated_status='';
             if($l_status>0) 
             $l_updated_status='<small><br>by '.($l_status==3?$staff_id:$l_updated_by).'<br>on '.date('d-m-Y h:i a',strtotime($l_updated_dt)).'</small>'; 
				 
			 if($staff_id){ 
 
             $from_date='';
             $current_date=date('Y-m-d');
             if($l_from_date!='0000-00-00 00:00:00' && $l_from_date)
             {
               $current_date=date('Y-m-d',strtotime($l_from_date));
               $from_date=date('d-m-Y, l',strtotime($l_from_date));
             }
 

             $leave_date_string='F: '.date('h:i a',strtotime($l_from_date)).', T: '.date('h:i a',strtotime($l_to_date));
            if($field_smr_ack_tmp!='')
            $field_smr_ack_tmp.='<tr >';
            
            $counter++;
			$field_smr_ack_tmp.=' 
                <td>'.(++$counter1).'</td>
                <td height="35" nowrap>'.$staff_id.'</td> 
                <td nowrap>'.$staff_name.'<br>'.$staff_dept.'</td>
                <td nowrap>PR'.$request_id.'</td> 
                <td>'.$from_date.' | '.$l_p_type.'<br>
                  <small>'.$leave_date_string.'<br>Generated on '.date('d-m-Y h:i a',strtotime($l_created_dt)).'</small></td> 
                <td nowrap>'.$status_string[$l_status].$l_updated_status.'</td>
                </tr>';
				 
			   }
             }
			 
			 if($field_smr_ack_tmp)
			    $field_smr_ack.=  "<tr>
                  <td  bgcolor='#D4D4D4' valign='top' rowspan='$counter' ><strong>Permission</strong></td> 
                   ".$field_smr_ack_tmp; 
           }
		   
		    ///////////////////////////Defaulters///////////////////////////////


           $sql_fee="SELECT * FROM 	att_defaulter  where del=1   AND (DATE(created_dt)='$cdate' OR DATE(updated_dt)='$cdate') AND status='$status_id' ORDER BY created_dt ASC ";
           $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
           if(mysqli_num_rows($result_fee)>0)
           {
			$field_smr_ack_tmp='';
			$counter=0;
           while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
           {
           $r_id=$row_fee['id'];
           $request_id=$row_fee['request_id'];
           $st_id=$row_fee['staff_id'];
           $staff_img=$row_fee['staff_img'];
           $from_date=$row_fee['from_date'];
           $to_date=$row_fee['to_date'];
           $fsession=$row_fee['f_session'];
           $tsession=$row_fee['t_session'];
           $leave_for=$row_fee['leave_for'];
           $leave_opt=$row_fee['leave_type'];
           $leave_auth=$row_fee['leave_auth'];
           $leave_stype=$row_fee['leave_stype'];
           $l_comments=$row_fee['comments'];
           $l_status=$row_fee['status'];
           $l_created_dt=$row_fee['created_dt'];
           $l_updated_dt=$row_fee['updated_dt'];
           $l_updated_by=$row_fee['updated_by'];  
		   
			$staff_id=$final_staff_list[$st_id]['id'];
			$staff_name=$final_staff_list[$st_id]['name'];
			$staff_dept=$final_staff_list[$st_id]['dept'];
             $l_updated_status='';
             if($l_status>0) 
             $l_updated_status='<small><br>by '.($l_status==3?$staff_id:$l_updated_by).'<br>on '.date('d-m-Y h:i a',strtotime($l_updated_dt)).'</small>';

			if($staff_id){
				   
           $l_created_dt=date('d-m-y h:i a',strtotime($l_created_dt));
           $l_comments=stripslashes($l_comments);
           if($leave_opt=='a')
           $day_ses_str='day';
           else
           $day_ses_str='session';

           $fsn=$tsn='';
           if($leave_for=='lessone')
           {
             if($fsession==$tsession && $fsession)
             $fsn=' ('.$fsession.')';
           }
           else
           {
             if($fsession=='AN') $fsn=' (AN)';
             if($esession=='FN') $asn=' (FN)';
           }

      
 
           if($from_date!='0000-00-00' && $from_date)
           $from_date=date('d-m-Y, l',strtotime($from_date));
           else
           $from_date='';
           if($to_date!='0000-00-00' && $to_date)
           $to_date=date('d-m-Y, l',strtotime($to_date));
           else
           $to_date='';
           if($from_date==$to_date)
           $to_date='';
           else
           $to_date=' - '.$to_date;


           $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM att_defaulter_more WHERE del=1 AND request_id='$r_id' ORDER BY req_date ASC");
           $number_of_days=0; 
           $leave_date_string='';
           $refc=0;
           while(($row_leave=mysqli_fetch_array($sql_leave))!=false)
           {
             $req_date=$row_leave['req_date'];
             $r_session=$row_leave['r_session'];
             $r_cl_days=$row_leave['cl_days'];
             $r_el_days=$row_leave['el_days'];
             $r_od_days=$row_leave['od_days'];
             $r_lop_days=$row_leave['lop_days'];
             $r_a_matt=$row_leave['a_matt'];
             $r_a_eatt=$row_leave['a_eatt'];
             $r_m_att=$row_leave['m_att'];
             $r_e_att=$row_leave['e_att'];
             $r_a_info=$row_leave['a_info'];
             $ref_id=$row_leave['id'];
             
             
             if($leave_opt=='a' && ($r_cl_days+$r_el_days+$r_od_days+$r_lop_days)>0)
             {
             $number_of_days+=$r_cl_days+$r_el_days+$r_od_days+$r_lop_days;
             }
             else {
                 
               $leave_type=$leave_opt;
               if($r_session=='fullday')
               {
                if($r_m_att=='p')
                $number_of_days+=0.5;
                else
                $number_of_days+=1;
                
                if($r_e_att=='p')
                $number_of_days+=0.5;
                else
                $number_of_days+=1;
               }
               else
               {
                   if($r_e_att=='p' || $r_m_att=='p')
                    $number_of_days+=0.5;
                    else
                    $number_of_days+=1;
               }
             }
                $leave_date_tmp=($r_a_matt).(($r_a_matt!=$r_a_eatt && ($r_a_eatt))? (($r_a_matt)?" & ":"").($r_a_eatt):"");
                $leave_date_tmp1=($r_m_att).(($r_m_att!=$r_e_att && ($r_e_att))? (($r_m_att)?" & ":"").($r_e_att):"");
                $fdtmp='';
                if($leave_date_tmp==$leave_date_tmp1 || $l_status!=1)
                $fdtmp=$leave_date_tmp1;
                else
                $fdtmp='<del>'.$leave_date_tmp.'</del> '.$leave_date_tmp1;
                $leave_date_string.=date('d M, D',strtotime($req_date)).(strtolower($r_session)!='fullday'?' ('.ucwords(substr($r_session,0,1)).')':'')." : ".$fdtmp.", ";
           }
           if($field_smr_ack_tmp!='')
            $field_smr_ack_tmp.='<tr >';
            $counter++;
			$field_smr_ack_tmp.=' 
                <td>'.(++$counter1).'</td>
                <td height="35" nowrap>'.$staff_id.'</td> 
                <td nowrap>'.$staff_name.'<br>'.$staff_dept.'</td>
                <td nowrap>DR'.$request_id.'</td> 
                <td>'.$from_date.$fsn.$to_date.$asn.' | '.$number_of_days.($number_of_days>1?' '.$day_ses_str.'s':' '.$day_ses_str).($leave_stype?' | '.$leave_stype:'') .' | '.$leave_auth.'<br>
				<small>'.substr($leave_date_string,0,-2).'<br>Generated on '.$l_created_dt.'</small></td> 
                <td nowrap>'.$status_string[$l_status].$l_updated_status.'</td>
                </tr>';
				
			}
           }
           if($field_smr_ack_tmp)
                $field_smr_ack.=  "<tr>
                  <td  bgcolor='#B4B4B4' valign='top' rowspan='$counter' ><strong>Post Leave</strong></td>
                 ".$field_smr_ack_tmp; 
				  
         }
         
         if($field_smr_ack)
         $field_name_list_label.='
					<p style="clear:both;"></p> <br>
					<p><strong>'.$status_name.':</strong> Pre & Post Leave / Permission   on '.date('d-m-Y',strtotime($cdate)).'</p>
                   <table cellpadding="4" cellspacing="0" border="0"  class="table table-bordered" >
                   <thead>
                   <tr bgcolor="#CCCCCC">
                   <th width="50">Request</th>
                   <th width="50" height="25">#</th>
                   <th width="90">S.ID</th>
                   <th width="200">Name & Department</th>
                   <th width="90">R.ID</th>
                   <th width="300">Date & Request</th> 
                   <th width="100">Status</th> 
                   </tr></thead><tbody>'.$field_smr_ack.'</tbody></table>';
	         }
	}
  }
}
else if($d_flag==115)
{
  $cat=$_REQUEST['cat'];
  $cdate=$_REQUEST['cdate'];
  $atype=$_REQUEST['atype'];
  $academic_course_name_label='Staff Attendance';
  if($cdate && $atype)
  {
  include_once('staff_attendance.php');
    $cat_str='';
    if($cat){
    $sql_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  edu_setup_tb WHERE id="'.$cat.'"'));
    $f_report_title.='<p>Category:   <strong>'.$sql_cat[0].'</strong></p>';
    $cat_str=' AND job_category="'.$cat.'" ';
    }
    $sql_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM  edu_setup_tb WHERE category_name="hostel"'));
    if($sql_cat[0])
    $cat_str.=' AND job_category!="'.$sql_cat[0].'" ';

    $afn=trim(substr(strtolower($atype),0,9));
    if($atype!='working' && $afn!='afternoon' && $afn!='forenoon'){
    $td_head="<th width='250' nowrap height='30' align='left'>". strtoupper(strtolower($atype)) ."</th>";
     $f_report_title.='<p>Attendance:   <strong>'.strtoupper(strtolower($atype)).'</strong> on '.date('d-m-Y',strtotime($cdate)).'</p>';
    }
    else if($atype=='working'){
      $td_head="";
    }
    else
    {
      $td_head="
      <th width='50' nowrap height='30' align='left'>Status</th>
      <th width='150' nowrap height='30' align='left'>Comments</th>
      <th width='50' nowrap height='30' align='left'>Last 7 days</th>
      <th width='50' nowrap height='30' align='left'>Periods</th>
      ";
      $f_report_title.='<p>Attendance:   <strong>'.$atype.'</strong> on '.date('d-m-Y',strtotime($cdate)).'</p>';
    }


    $field_name_list_label="
    <table cellpadding='5' cellspacing='0' class='table table-bordered'>
    <thead>
    <tr bgcolor='#CCCCCC'>
    <th width='50' nowrap height='30' align='left'>S.No.</th>
    <th width='50' nowrap height='30' align='left'>S.ID</th>
    <th width='250' nowrap height='30' align='left'>Staff Name</th>
    ".
    $td_head
    ."
    </tr></thead><tbody>";
    $staff_id_search_str=staffAuthentication(""); 
    $sql_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, staff_id, att_category, staff_title, staff_name, staff_initial
    FROM staff_profile_tb WHERE del =1  AND ( releaving_date='0000-00-00' OR releaving_date>'$cdate') $staff_id_search_str $cat_str ORDER BY staff_id ASC ");
    $counter=0;
    $counter1=0;
    $field_name_array=array();
     while(($row_staff=mysqli_fetch_array($sql_staff))!=false)
    {
        $st_id=$row_staff[0];
        $staff_id=$row_staff[1];
        $att_category=$row_staff[2];
        $name_title=$row_staff[3];
        $staff_name=$row_staff[4];
        $staff_initial=$row_staff[5];

        $staff_name=stripslashes($staff_name);
        $staff_initial=stripslashes($staff_initial);
        if(trim($name_title))
        $name_title=$name_title.'. ';
        else
        $name_title='';
        $staff_name=trim($name_title.$staff_name.' '.$staff_initial);

        $late_permission=getLPTime($att_category);
        $attendance_status=getAttendance($st_id,$staff_id,$cdate,$late_permission,'actual');

        $io_time='';
        if($atype=='working')
        {
          if($attendance_status['s']!='H'){
          $io_time='Working';
          $sno=(++$counter);
          }
          else
          {
          $io_time='Holiday';
          $sno=(++$counter1);
          }
          $field_name_array[$io_time].="<tr>
          <td nowrap valign='top'>".($sno)."</td>
          <td nowrap valign='top' >".stripslashes($staff_id)."&nbsp;</td>
          <td nowrap valign='top' >".stripslashes($staff_name)."&nbsp;</td>
         </tr>";
        }
        else if($afn=='afternoon' || $afn=='forenoon')
        {
          $fp_status='No FP';
          $fp_comments='';
          if($attendance_status['mt']=='' && $attendance_status['s']!='H' && $atype=='Forenoon Not Showing')
          $io_time=1;
          else if($attendance_status['et']=='' && $attendance_status['s']!='H' && $atype=='Afternoon Not Showing')
          $io_time=1;
          if(($afn=='forenoon' && $attendance_status['s']!='H')){
            $row_l=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.status, A.id, A.r_att, A.m_att, B.leave_type, B.comments FROM att_leave_request_more AS A INNER JOIN att_leave_request AS B ON A.request_id=B.id WHERE A.del=1 AND A.req_date='$cdate' AND A.staff_id='$st_id' AND (A.r_session='fullday' OR A.r_session='forenoon') AND A.status<=1 AND B.del=1"));
            if($row_l[1])
            {
            $fp_status='LR Taken';
            if($row_l[0]==1)
            $fp_status='LR Approved';
            $r_att=$row_l[2];
            $m_att=$row_l[3];
            $fp_comments=$row_l[4].' | '.(($r_att==$m_att)? $r_att : '<del>'.$r_att.'</del> '.$m_att);


            if($atype=='Forenoon Leave')
            $io_time=1;
            else if($row_l[0]==1 && $atype=='Forenoon Leave Approval')
            $io_time=1;
            }

          }
          else if($afn=='afternoon' && $attendance_status['s']!='H'){
            $row_l=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.status, A.id, A.r_att, A.m_att, B.leave_type, B.comments FROM att_leave_request_more AS A INNER JOIN att_leave_request AS B ON A.request_id=B.id WHERE A.del=1 AND A.req_date='$cdate' AND A.staff_id='$st_id' AND (A.r_session='fullday' OR A.r_session='afternoon') AND A.status<=1 AND B.del=1"));
            if($row_l[1])
            {
            $fp_status='LR Taken';
            if($row_l[0]==1)
            $fp_status='LR Approved';
            $r_att=$row_l[2];
            $m_att=$row_l[3];
            $fp_comments=$row_l[4].' | '.(($r_att==$m_att)? $r_att : '<del>'.$r_att.'</del> '.$m_att);
            if($atype=='Afternoon Leave')
            $io_time=1;
            else if($row_l[0]==1 && $atype=='Afternoon Leave Approval')
            $io_time=1;
            }
          }
          if($io_time==1){
          $field_name_list_label.="<tr>
          <td nowrap valign='top'>".(++$counter)."</td>
          <td nowrap valign='top' >".stripslashes($staff_id)."&nbsp;</td>
          <td nowrap valign='top' >".stripslashes($staff_name)."&nbsp;</td>
          <td nowrap valign='top' >".$fp_status."</td>
          <td nowrap valign='top' >".$fp_comments."</td>
          <td nowrap valign='top' >&nbsp;</td>
          <td nowrap valign='top' >&nbsp;</td>
          </tr>";
        }

        }
        else{
        if($attendance_status['mt'] && $attendance_status['s']!='H' && $atype=='in')
        $io_time=$attendance_status['mt'];
        else if($attendance_status['et'] && $attendance_status['s']!='H' && $atype=='out')
        $io_time=$attendance_status['et'];
        else if($attendance_status['m']=='la' && $attendance_status['s']!='H' && $atype=='late')
        $io_time=$attendance_status['mt'];
        else if($attendance_status['m']=='pe' && $attendance_status['s']!='H' && $atype=='permission')
        $io_time=$attendance_status['mt'];
        else if($attendance_status['e']=='la' && $attendance_status['s']!='H' && $atype=='out late')
        $io_time=$attendance_status['et'];
        else if($attendance_status['e']=='pe' && $attendance_status['s']!='H' && $atype=='out permission')
        $io_time=$attendance_status['et'];

        if($io_time){
        $field_name_list_label.="<tr>
        <td nowrap valign='top'>".(++$counter)."</td>
        <td nowrap valign='top' >".stripslashes($staff_id)."&nbsp;</td>
        <td nowrap valign='top' >".stripslashes($staff_name)."&nbsp;</td>
        <td nowrap valign='top' >".$io_time."&nbsp;</td>
        </tr>";
      }
      }

    }
    if($atype=='working')
    {
      $field_name_list_label.= "<tr>
      <td nowrap valign='top' colspan='3'><strong>Working</strong></td>
      </tr>".$field_name_array['Working']."<tr>
      <td nowrap valign='top' colspan='3'><strong>Holiday</strong></td>
      </tr>".$field_name_array['Holiday'];
    }

    $field_name_list_label.="</tbody></table>";

  }
}
else if($d_flag==6)
{
  $cat=$_REQUEST['cat'];
  $cdate=$_REQUEST['cdate'];
  $atype=$_REQUEST['atype'];
  $academic_course_name_label='Staff Permission';
  if($cdate && $atype)
  {
  include_once('staff_attendance.php');
    $cat_str='';
    if($cat){
    $sql_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  edu_setup_tb WHERE id="'.$cat.'"'));
    $f_report_title.='<p>Category:   <strong>'.$sql_cat[0].'</strong></p>';
    $cat_str=' AND B.job_category="'.$cat.'" ';
    }
    $sql_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM  edu_setup_tb WHERE category_name="hostel"'));
    if($sql_cat[0])
    $cat_str.=' AND B.job_category!="'.$sql_cat[0].'" ';


    $f_report_title.='<p>Permission: <strong>'.$atype.'</strong></p>';


    $field_name_list_label="
    <table cellpadding='5' cellspacing='0' class='table table-bordered'>
    <thead>
    <tr bgcolor='#CCCCCC'>
    <th width='50' nowrap height='30' align='left'>S.No.</th>
    <th width='50' nowrap height='30' align='left'>S.ID</th>
    <th width='250' nowrap height='30' align='left'>Staff Name</th>
    ".
    $td_head
    ."
    </tr></thead><tbody>";
    $staff_id_search_str=staffAuthentication("B."); 
    $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.status, A.p_type, B.staff_id, B.staff_title, B.staff_name, B.staff_initial FROM att_permission_request AS A INNER JOIN staff_profile_tb AS B ON A.staff_id=B.id WHERE A.del=1 AND DATE(A.from_date)='$cdate' AND A.status<=1 AND B.del=1 $cat_str $staff_id_search_str AND (B.releaving_date > '$cdate' OR B.releaving_date='0000-00-00')");
    $counter=0;
      while(($row_staff=mysqli_fetch_array($sql_l))!=false)
      {

            $st_status=$row_staff[0];
            $st_type=$row_staff[1];
            $staff_id=$row_staff[2];
            $name_title=$row_staff[3];
            $staff_name=$row_staff[4];
            $staff_initial=$row_staff[5];


      $io_time='';
      if($atype=='Personal & Official' && $st_type)
        $io_time=1;
      else if($atype=='Personal' && $st_type=='personal')
        $io_time=1;
      else if($atype=='Official' && $st_type=='official')
        $io_time=1;
      else if($atype=='Personal Approve' && $st_type=='personal' && $st_status==1)
        $io_time=1;
      else if($atype=='Official Approve' && $st_type=='official' && $st_status==1)
        $io_time=1;
      if($io_time==1){
      $field_name_list_label.="<tr>
      <td nowrap valign='top'>".(++$counter)."</td>
      <td nowrap valign='top' >".stripslashes($staff_id)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($staff_name)."&nbsp;</td>
      </tr>";
      }

    }


    $field_name_list_label.="</tbody></table>";

  }
}
else if($d_flag==7)
{
  $course_id=$_REQUEST['c_id'];
  $a_year=$_REQUEST['a_year'];
  $c_year=$_REQUEST['cx'];
  $c_date=$_REQUEST['c_date'];
  $c_period=$_REQUEST['period'];
  $att_tmp=$_REQUEST['att_tmp'];
  $abatch=$_REQUEST['abatch'];

    $academic_course_name_label='Student Attendance';

  if($course_id && $a_year && $c_year && $c_date && $c_period && $abatch)
  {

  $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND id="'.$course_id.'"';
  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
  $row_section=mysqli_fetch_array($result_section);
  $c_id=$row_section['id'];
  $ref_course_name=$row_section['course_name'];
  $degree_name=$row_section['degree_name'];
  $department_name=$row_section['department_name'];

  $f_report_title="
  <table cellpadding='5' cellspacing='0' class='table table-bordered'>
  <tr>
  <td width='10%' nowrap height='30' align='left'><strong>".$year_label_array[$c_year]." ".$degree_name." ".$department_name."</strong></td>
  <td width='10%' nowrap height='30' align='left'>Period<br> <strong>".$c_period."</strong> </td>";

$batch_report_title="<td width='10%' nowrap height='30' align='left'><strong>".$year_label_array[$c_year]." ".$degree_name." ".$department_name."</strong></td>
<td width='10%' nowrap height='30' align='left'>Period<br> <strong>".$c_period."</strong> </td>";

  $period_day=date('l',($c_date));
  $c_date=date('Y-m-d',($c_date));
  $period_day_string=' AND (p_days="'.$period_day.'" OR p_days LIKE "'.$period_day.',%" OR p_days LIKE "%,'.$period_day.'" OR p_days LIKE "%,'.$period_day.',%")';
  $sql_period=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT   from_time, to_time, period_no, academic_type FROM  period_set_up WHERE del!=0 AND course_name="'.$ref_course_name.'" AND academic_year="'.$c_year.'"   AND period_no!="Break" '.$period_day_string.' ORDER BY  period_no+0 ASC');
 
  $period_time_details=array();
  while(($row_period=mysqli_fetch_array($sql_period))!=false){
      $a_ft=$row_period[0];
      $a_tt=$row_period[1];
      $a_prd=$row_period[2];
      $a_atype=strtolower($row_period[3]);
      $period_time_details[$a_prd][$a_atype]['f']=$a_ft;
      $period_time_details[$a_prd][$a_atype]['t']=$a_tt;
      if($c_period==$a_prd)
      {
        $ref_from_time=$row_period[0];
        $ref_to_time=$row_period[1];
      }
  }
//print_r($period_time_details);
  $punch_from_time='';
  $punch_to_time='';

  $sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, machine_id, room_name from  rooms_tb where del=1");
 
  $machine_array=array();
  $machine_not_array=array();
  $room_array=array();
  while(($row_room=mysqli_fetch_array($sql_query))!=false)
  {
    $room_id=$row_room[0];
    $machine_id=$row_room[1];
    $room_name=$row_room[2];
    $room_array[$room_id]=$room_name;

    $machine_array_string='';
    $machine_n_array_string='';
    if($room_id && $machine_id)
    {
      $machine_id_list=explode(',',$machine_id);
      foreach($machine_id_list as $mid)
      {
        $mid=trim($mid);
        if($mid){
            $machine_n_array_string.=" AND flag!='$mid'";
            $machine_array_string.=" flag='$mid' OR";
        }
        
      }
    }
    if($room_id && $room_name)
    {
      $machine_id_list=explode(',',$room_name);
      foreach($machine_id_list as $mid)
      {
        $mid=trim($mid);
        if($mid){
            $machine_n_array_string.=" AND flag!='$mid'";
            $machine_array_string.=" flag='$mid' OR";
        }
      }
    }
    if($machine_array_string)
    {
      $machine_array_string=" AND ( ".substr($machine_array_string,0,-2)." )";
      $machine_array[$room_id]=$machine_array_string;
      $machine_not_array[$room_id]=$machine_n_array_string;
    }
  }
  $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  subject_master WHERE del=1 AND category='Timetable' ORDER BY category_order ASC");
  while(($row_dept=mysqli_fetch_array($result_dept))!=false)
  {
    $r_department_name=$row_dept['category_name'];
    $r_id=$row_dept['id'];
    $r_department_name=stripslashes($r_department_name);
    $subject_subcat_array[$r_id]=strtolower($r_department_name);
  }

  $batch_color_array=array();
  $sql_bclr=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  batch_color_tb WHERE  del=1');
  while(($row_bclr=mysqli_fetch_array($sql_bclr))!=false)
  {
   $b_no=$row_bclr['batch_no'];
   $bback_color=$row_bclr['back_color'];
   $bfore_color=$row_bclr['fore_color'];
   $batch_color_array[$b_no]=" style='background:#$bback_color; color:#$bfore_color;'";
  }

  $reg_no_list=array();
  $student_name_list=array();
  $f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  DISTINCT(A.register_no), A.student_name, A.student_initial, B.academic_type FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND A.course_id='$course_id' AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$c_date')  AND B.del=1 AND B.academic_year='$a_year' AND B.current_year='$c_year' AND B.academic_batch='$abatch' ORDER BY A.register_no ASC");

  $stu_count=0;
  $reg_no_tmp='';
  $student_attended_list=array();
  $student_atype_list=array();
  while(($row_stu=mysqli_fetch_array($f_result_stu))!=false)
  {
  $student_regno=$row_stu[0];
  $student_name=$row_stu[1];
  $student_initial=$row_stu[2];
  $actype=$row_stu[3];
  $stu_count++;
  $reg_no_tmp.=" tktno='$student_regno' OR";
  $student_name_list[$student_regno]=trim($student_name.' '.$student_initial);
  $student_atype_list[$student_regno]=$actype;
  $register_no_list[]=$student_regno;
  $student_attended_list['att'][$student_regno]=0;
  }

  if($reg_no_tmp)
  $reg_no_list['all']=" AND (".substr($reg_no_tmp,0,-3).") ";
  $batch_list_array=array();
  $sql_batch='SELECT * FROM basic_subject_batch_tb WHERE course_id="'.$course_id.'" AND academic_year="'.$a_year.'" AND current_year="'.$c_year.'" AND academic_type="'.$abatch.'" AND del=1 ORDER BY batch_no ASC';
  $result_batch=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_batch);
  while(($row_batch=mysqli_fetch_array($result_batch))!=false)
  {
    $roll_no=$row_batch['roll_no'];
    $batch_no=$row_batch['batch_no'];
    $academic_type=strtolower($row_batch['academic_type']);
    $batch_list_array[]=$batch_no;
    if($roll_no)
    {
    $student_regno_list=explode(',',$roll_no);
    $reg_no_tmp=implode("' OR tktno='",$student_regno_list);
    if(trim(str_replace("' OR tktno='",'',$reg_no_tmp)))
    $reg_no_list[$batch_no][$academic_type]=" AND (tktno='$reg_no_tmp') ";
    foreach($student_regno_list as $rgno)
    {
      if($student_name_list[$rgno])
      {
        $batch_no_reg[$batch_no][]=$rgno;
      $student_attended_list['batch'][$rgno]=$batch_no;
      }
    }


    }
  }
   $batch_no_label=array();
   $bno='A';
   for($b=1;$b<27;$b++)
   $batch_no_label[$b]=$bno++;

   $sql_staff="SELECT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date>DATE(NOW())) AND B.del=1 AND B.is_academic=1  ORDER BY A.staff_id ASC";
   $result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
   while(($row_staff=mysqli_fetch_array($result_staff))!=false)
   {
     $st_id=$row_staff['id'];
     $staff_id=$row_staff['staff_id'];
     $name_title=$row_staff['staff_title'];
     $staff_name=$row_staff['staff_name'];
     $staff_initial=$row_staff['staff_initial'];
     $st_label=stripslashes(trim($name_title.'. '.$staff_initial.' '.$staff_name));
     $staff_list_array[$st_id]=$st_label;
   }
    $student_authetication_str=studAuthentication('B.department');
   $sql_tsub="SELECT A.id, A.subject_id, A.batch_no, A.staff_id, B.room_no, B.subject_id, B.subject_name, B.s_batch, B.subject_category, B.department, A.period, A.academic_type FROM timetable_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.subject_id=B.id WHERE A.del=1 AND A.course_id='$course_id' AND A.academic_year='$a_year' AND A.current_year='$c_year'  AND A.t_day='$period_day' AND A.period<='$c_period' AND (A.from_date<='$c_date' AND (A.to_date>='$c_date' OR A.to_date='0000-00-00' )) AND A.academic_type='$abatch' AND B.del=1 $student_authetication_str ORDER BY A.period ASC, A.batch_no ASC";
      //echo $sql_tsub;
     
   $result_tsub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_tsub);
   $f_report_title_sub='';
   $f_report_title_room='';
   $att_prd=array();
   $att_batch_sub=array();
   $filled_subject_list=array();
   $a_counter=0;
   $batch_include_ref=0;
   $other_punch_details=array();
      
    
   if(mysqli_num_rows($result_tsub)>0)
   {
   while(($row_tt=mysqli_fetch_array($result_tsub))!=false)
   {
     $tt_id=$row_tt[0];
     $tt_subid=$row_tt[1];
     $tt_batch_temp=$row_tt[2];
     $tt_staff_id=$row_tt[3];
     $tt_room_no=$row_tt[4];
     $tt_subject_id=$row_tt[5];
     $tt_subject_name=$row_tt[6];
     $tt_subject_batch=$row_tt[7];
    $tt_scat=$row_tt[8];
    $tt_subject_cat=$subject_subcat_array[$tt_scat];
     $tt_subject_prd=$row_tt[10];
     $tt_actype=strtolower($row_tt[11]);
     $att_prd[$tt_subject_prd]=$tt_subject_prd;
     
     
     $from_time=$c_date.' '.$period_time_details[$tt_subject_prd][$tt_actype]['f'];
     $to_time=$c_date.' '.$period_time_details[$tt_subject_prd][$tt_actype]['t'];
     if($c_period==$tt_subject_prd)
     {
       $tt_staff_id_list=explode(',',$tt_staff_id);
       $tt_staff_name='';
       foreach($tt_staff_id_list as $stfid)
       $tt_staff_name.=$staff_list_array[$stfid].', ';
       if($tt_staff_name)
       $tt_staff_name='<br>'.substr($tt_staff_name,0,-2);
     }
     $from_time=date('Y-m-d H:i:s',strtotime($from_time." -10 minutes"));

     $tt_batch_no_list=explode(',',$tt_batch_temp);
     foreach($tt_batch_no_list as $tt_batch_no){
     $reg_search_str=$reg_no_list['all'];
     if($c_period==$tt_subject_prd)
     {
     
      $fill_sub=$tt_subject_prd.'_'.$tt_subject_id.'_'.$tt_staff_id.'_'.$tt_batch_no.'_'.$tt_room_no;
         
    if(in_array($fill_sub,$filled_subject_list)==false) 
    {
      $filled_subject_list[]=$fill_sub;
       if($tt_subject_batch==1){
       $f_report_title_sub.='<strong>'.$tt_subject_name.' - Batch '.$batch_no_label[$tt_batch_no].'</strong>'.$tt_staff_name.',<br>';
       $f_report_title_room.=$room_array[$tt_room_no].',<br>';
       ////////////////////Batch Wise//////////////////////
       $att_batch_sub[$tt_batch_no]['sub']='<strong>'.$tt_subject_name.' - Batch '.$batch_no_label[$tt_batch_no].'</strong>'.$tt_staff_name.',<br>';
       $att_batch_sub[$tt_batch_no]['room']=$room_array[$tt_room_no].',<br>';
       $batch_include_ref=1;
      }
       else
       {
         $f_report_title_sub.='<strong>'.$tt_subject_name.'</strong>'.$tt_staff_name.',<br>';
         $f_report_title_room.=$room_array[$tt_room_no].',<br>';
       }
    }
     }
     if($tt_subject_batch==1){
     $reg_search_str=$reg_no_list[$tt_batch_no][$tt_actype];
     }
     $machine_id=$machine_array[$tt_room_no];
     $nmachine_id=$machine_not_array[$tt_room_no];
     // echo $tt_batch_no."->".$tt_subject_prd."---".$machine_id."  &&   ".$reg_search_str.'<br><br><br>';
     if($machine_id && $reg_search_str){

      $tt_exam_id='';
      if($tt_subject_cat=='e-learning'){ 
        $in_sql=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id  FROM activity_task_tb WHERE 
        exam_date='$c_date' AND
        academic_year ='$a_year' AND
        course_type ='$abatch' AND 
        course_id ='$course_id'  AND
        current_year = '$c_year' AND
        exam_period='$tt_subject_prd' AND
        subject_id='$tt_subid'
        ")); 
        $tt_exam_id=$in_sql[0];
      } 

     /////////////////////Present List//////////////////////
     if($tt_exam_id){
      $rnolist=str_replace('tktno=', 'register_no=',$reg_search_str);
      $sql_att=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT register_no, created_dt FROM activity_answer_tb WHERE del=1  AND exam_id='$tt_exam_id' ".$rnolist); 
    }
    else{
     $tbl_name='punchtimedetails_'.date('Y',strtotime($from_time)).ceil(date('m',strtotime($from_time))/4);  
     $sql_att=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT tktno, p_date  FROM $tbl_name WHERE date(p_date)='$c_date' AND p_date>='$from_time' AND   p_date<='$to_time' $machine_id $reg_search_str ORDER BY tktno DESC");
    }
    // echo "SELECT tktno, p_date  FROM $tbl_name WHERE date(p_date)='$c_date' AND p_date>='$from_time' AND   p_date<='$to_time' $machine_id $reg_search_str ORDER BY tktno DESC<br><br>";
   //echo mysqli_num_rows($sql_att);
     while(($row_att=mysqli_fetch_array($sql_att))!=false)
     {
       $f_regno=$row_att[0];
       $p_date=$row_att[1]; 
       if($student_attended_list['prd'][$f_regno][$tt_subject_prd]=='')
       { 
         if($c_period==$tt_subject_prd)
         {
         if($punch_from_time=='' || strtotime($punch_from_time)>strtotime($p_date))
         $punch_from_time=$p_date;
         if($punch_to_time=='' || strtotime($punch_to_time)<strtotime($p_date))
         $punch_to_time=$p_date;
         $a_counter++;
         $student_attended_list['att'][$f_regno]-=0.5;
         ////////////////////Batch Wise//////////////////////
         if($att_batch_sub[$tt_batch_no]['ft']=='' || strtotime($att_batch_sub[$tt_batch_no]['ft'])>strtotime($p_date))
         $att_batch_sub[$tt_batch_no]['ft']=$p_date;
         if($att_batch_sub[$tt_batch_no]['tt']=='' || strtotime($att_batch_sub[$tt_batch_no]['tt'])<strtotime($p_date))
         $att_batch_sub[$tt_batch_no]['tt']=$p_date;
         $att_batch_sub[$tt_batch_no]['att']++;
         }
         $student_attended_list['prd'][$f_regno][$tt_subject_prd]=$p_date;
         $student_attended_list['att'][$f_regno]++;
       }
     }
     if($c_period==$tt_subject_prd && $nmachine_id && $reg_search_str && $tt_exam_id=='') 
     {
         $tbl_name='punchtimedetails_'.date('Y',strtotime($from_time)).ceil(date('m',strtotime($from_time))/4); 
        $sql_att=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT tktno, p_date, flag  FROM $tbl_name WHERE date(p_date)='$c_date' AND p_date>='$from_time' AND   p_date<='$to_time' $nmachine_id $reg_search_str ORDER BY tktno DESC"); 
       while(($row_att=mysqli_fetch_array($sql_att))!=false)
         { 
            $f_regno=$row_att[0];
            $p_date=$row_att[1]; 
            $p_mflag=$row_att[2]; 
            
            $other_punch_details[$f_regno][]=date('h:ia',strtotime($p_date)).'('.$p_mflag.')';
         }
     }
     
     
     }
     }
   }
   }


if($punch_to_time=='')
$punch_to_time=$ref_to_time;
if($punch_from_time=='')
$punch_from_time=$ref_from_time;

$f_report_title_tmp="
<td width='10%' nowrap height='30' align='left'>Subject<br> ".substr($f_report_title_sub,0,-5)." </td>
<td width='10%' nowrap height='30' align='left'>Room<br> <strong>".substr($f_report_title_room,0,-5)."</strong> </td>
<td width='10%' nowrap height='30' align='left'>Total/Present<br> <strong>";
$f_report_title_tmp1="/".$a_counter."</strong> </td>
<td width='10%' nowrap height='30' align='left'>Punch Time<br> <strong>".date('h:i',strtotime($punch_from_time))." to ".date('h:i',strtotime($punch_to_time))."</strong> </td> </tr></table>";




arsort($student_attended_list['att']);
if(sizeof($att_prd??[])>0)
{
asort($att_prd);
$batch_loop=array();
if($batch_include_ref==1)
$batch_loop=$batch_list_array;
$batch_loop[]=0;
$total_prd=-0.5;
$field_name_list_label1='';
foreach($att_prd as  $pid)
{
$total_prd++;
$field_name_list_label1.="<th width='80' nowrap align='left'>".$pid."</th>";
}


$flist=array();
$stu_count1=0;
foreach($batch_loop as $batchno)
{
  $allow_flag=1;
  if($att_batch_sub[$batchno]['sub']=='' && $student_authetication_str && sizeof($batch_loop??[])>1)
    $allow_flag=0;


if($allow_flag==1){
  if($batchno>0) 
  {

  $bpunch_from_time=$att_batch_sub[$batchno]['ft'];
  $bpunch_to_time=$att_batch_sub[$batchno]['tt'];
  if($bpunch_to_time=='')
  $bpunch_to_time=$ref_to_time;
  if($bpunch_from_time=='')
  $bpunch_from_time=$ref_from_time;

  $field_name_list_label.="<br>
  <table cellpadding='5' cellspacing='0' class='table table-bordered'>
  <tr ".$batch_color_array[$batchno].">".$batch_report_title."
  <td width='10%' nowrap height='30' align='left'>Batch<br> <strong>".$batch_no_label[$batchno]."</strong> </td>
  <td width='10%' nowrap height='30' align='left'>Subject<br> ".substr($att_batch_sub[$batchno]['sub'],0,-5)." </td>
  <td width='10%' nowrap height='30' align='left'>Room<br> <strong>".substr($att_batch_sub[$batchno]['room'],0,-5)."</strong> </td>
  <td width='10%' nowrap height='30' align='left'>Total/Present<br> <strong>".(sizeof($batch_no_reg[$batchno] ?? []))."/".($att_batch_sub[$batchno]['att']+0)."</strong> </td>
  <td width='10%' nowrap height='30' align='left'>Punch Time<br> <strong>".date('h:i',strtotime($bpunch_from_time))." to ".date('h:i',strtotime($bpunch_to_time))."</strong> </td> </tr></table>";
  $stu_count1+=sizeof($batch_no_reg[$batchno] ?? []);
  }

$field_name_list_label.="
<table cellpadding='5' cellspacing='0' class='table table-bordered'>
<thead>
<tr bgcolor='#CCCCCC'>
<th width='50' nowrap height='30' align='left'>S.No.</th>
<th width='50' nowrap align='left'>R.No.</th>
<th width='250' nowrap align='left'>Name</th>
<th width='250' nowrap align='left'>Type</th>
<th width='80' nowrap align='left'>Time</th>".$field_name_list_label1."
<th width='100' nowrap align='left'>Other Punches</th>
</tr></thead><tbody>";
$counter=0;
for($l=0;$l<2;$l++)
{
foreach($student_attended_list['att'] as $regno => $att_count)
{
  $tt_batch_no=$student_attended_list['batch'][$regno];

  if($tt_batch_no==$batchno || $batchno==0){
  if(($total_prd>$att_count || $l==1) && in_array($regno,$flist)==false){
  $flist[]=$regno;
  $bgcolor='';
  if($batch_include_ref==1)
  $bgcolor=$batch_color_array[$tt_batch_no];
  $p_date=$student_attended_list['prd'][$regno][$c_period];
  $field_name_list_label.="<tr $bgcolor>
  <td nowrap valign='top'>".(++$counter)."</td>
  <td nowrap valign='top' >".stripslashes($regno)."&nbsp;</td>
  <td nowrap valign='top' >".stripslashes($student_name_list[$regno])."&nbsp;</td>
  <td nowrap valign='top' >".stripslashes($student_atype_list[$regno])."&nbsp;</td>
  
  ";
  $field_name_list_label.="<td nowrap valign='top' >".($p_date?date('h:i:s a',strtotime($p_date)):'-')."&nbsp;</td>";

  foreach($att_prd as $plabel_id => $pid)
  {
  $p_date=$student_attended_list['prd'][$regno][$pid];
  $field_name_list_label.="<td  nowrap align='left'>".($p_date?'X':'-')."</td>";
  }

  $field_name_list_label.="
  <td>".implode(', ',$other_punch_details[$regno])."</td></tr>";
  }
  }

}
}
$field_name_list_label.="</tbody></table>";
}
}

/*if($stu_count1>0)
$f_report_title.=$f_report_title_tmp.$stu_count1.$f_report_title_tmp1;
else*/
$f_report_title.=$f_report_title_tmp.$stu_count.$f_report_title_tmp1;


}




}
}
else if($d_flag==8)
{
  $c_date=$_REQUEST['c_date'];
  $c_type_tmp=$_REQUEST['c_type'];
  $c_dept=$_REQUEST['dept'];

  $in_tmp_list=array("in late", "in permission", "Forenoon Not Showing", "Forenoon Leave", "Forenoon Leave Approval");
  $out_tmp_list=array("Afternoon Not Showing", "Afternoon Leave", "Afternoon Leave Approval", "out late", "out permission");
  $in_leave_list=array("Forenoon Not Showing", "Forenoon Leave", "Forenoon Leave Approval");
  $out_leave_list=array("Afternoon Not Showing", "Afternoon Leave", "Afternoon Leave Approval");

  $c_type=$c_type_tmp;
  if(in_array($c_type_tmp,$in_tmp_list)==true)
  $c_type='in';
  if(in_array($c_type_tmp,$out_tmp_list)==true)
  $c_type='out';

  $comments_column=0;
  if(in_array($c_type_tmp,$in_leave_list)==true || in_array($c_type_tmp,$out_leave_list)==true)
  $comments_column=1;



  $academic_course_name_label='Internship Attendance';
  if($c_date && $c_type)
  {

  $current_date=date('Y-m-d',$c_date);
  $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND id="1"';
  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
  $row_section=mysqli_fetch_array($result_section);
  $c_id=$row_section['id'];
  $ref_course_name=$row_section['course_name'];
  $degree_name=$row_section['degree_name'];
  $department_name=$row_section['department_name'];

  $f_report_title.='<p>Course:   <strong>'.$degree_name.' '.$department_name.'</strong></p>
  <p>Date & IN/OUT:   <strong>'.date('d-m-Y',($c_date)).' | '.($c_type_tmp=='all'?'In & Out':ucwords($c_type_tmp)).'</strong></p>';





  $sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, machine_id, room_name from  rooms_tb where del=1");
  $machine_array=array();
  $room_array=array();
  while(($row_room=mysqli_fetch_array($sql_query))!=false)
  {
    $room_id=$row_room[0];
    $machine_id=$row_room[1];
    $room_name=$row_room[2];
    $room_array[$room_id]=$room_name;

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

  $batch_color_array=array();
  $sql_bclr=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  batch_color_tb WHERE  del=1');
  while(($row_bclr=mysqli_fetch_array($sql_bclr))!=false)
  {
   $b_no=$row_bclr['batch_no'];
   $bback_color=$row_bclr['back_color'];
   $bfore_color=$row_bclr['fore_color'];
   $batch_color_array[$b_no]=" style='background:#$bback_color; color:#$bfore_color;'";
  }

  $sql_cat='SELECT * FROM basic_setup_stuatt WHERE id="1" ';
  $late_permission = mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat));

  $l_permission_time=t_to_m($late_permission['permission_time']);
  $l_late_time=t_to_m($late_permission['late_time']);
  $l_sat_time=$late_permission['sat_time'];


  $student_name_list=array();
  $student_attendance_list=array();
  $student_attendance_lp=array();
  $reg_search_str=array();
  if($c_dept && is_numeric($c_dept))
  $c_dept_str=' AND department="'.$c_dept.'" ';
  $c_dept_str.=internAuthentication('department'); 


  $sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  internship_timetable WHERE del=1  AND  from_date<="'.$current_date.'" AND to_date>="'.$current_date.'" '.$c_dept_str.' ORDER BY academic_year ASC');
  $total_intern_student=0;
  $total_intern_in=0;
  $total_intern_out=0;
  while(($row_query=mysqli_fetch_array($sql_query))!=false)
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


    $sql_stu=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT roll_no FROM  basic_subject_batch_tb WHERE del=1 AND  course_id="'.$i_course_id.'" AND academic_year="'.$i_academic_year.'" AND current_year="'.$i_current_year.'" AND academic_type="'.$i_academic_type.'" AND batch_no="'.$i_batch_no.'"'));
    $student_regno=$sql_stu[0];
   // echo $i_course_id.':Y '.$i_academic_year.':c: '.$i_current_year.' a:'.$i_academic_type.' b: '.$i_batch_no.' r: '.$student_regno.'<br>';
    if($student_regno && $machine_id)
    {
    $student_regno_list=explode(',',$student_regno);
    $reg_no_tmp=implode("' OR tktno='",$student_regno_list);
    if(trim(str_replace("' OR tktno='",'',$reg_no_tmp)))
    $reg_no_list=" AND (tktno='$reg_no_tmp') ";
    $total_intern_student+=sizeof($student_regno_list ?? []);

    $reg_search_str['all'][$i_academic_year][$i_batch_no][$i_academic_type]=$student_regno;
    $reg_search_str['dept'][$i_academic_year][$i_batch_no][$i_academic_type]=$i_department;

    if($c_type=='in' || $c_type=='all')
    {
    $tbl_name='punchtimedetails_'.date('Y',strtotime($current_date)).ceil(date('m',strtotime($current_date))/4); 
    $sql_in=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT tktno, p_date  FROM $tbl_name WHERE DATE(p_date)='$current_date' AND p_date<='$intern_in_from' $machine_id $reg_no_list ORDER BY p_date ASC");

    while(($row_att=mysqli_fetch_array($sql_in))!=false)
    {
      $f_regno=$row_att[0];
      $p_date=$row_att[1];
      if($student_attendance_list[$f_regno]['in']=='')
      {
        $student_attendance_list[$f_regno]['in']=$p_date;
        $tdate=strtotime($p_date);
        if($tdate<=$f_present_time)
        $student_attendance_lp['mp'][]=$f_regno;
        else if($tdate<=$f_late_time)
        $student_attendance_lp['mla'][]=$f_regno;
        else if($tdate<=$f_permission_time)
        $student_attendance_lp['mpe'][]=$f_regno;
        $reg_search_str['in'][$i_academic_year][$i_batch_no][$i_academic_type].=" '".$f_regno."', ";
      }
    }

    }
    if($c_type=='out' || $c_type=='all')
    {
    $tbl_name='punchtimedetails_'.date('Y',strtotime($current_date)).ceil(date('m',strtotime($current_date))/4);
    $sql_out=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT tktno, p_date  FROM $tbl_name WHERE DATE(p_date)='$current_date' AND p_date>='$intern_in_to' $machine_id $reg_no_list ORDER BY p_date ASC");



    while(($row_att=mysqli_fetch_array($sql_out))!=false)
    {
      $f_regno=$row_att[0];
      $p_date=$row_att[1];

      if($student_attendance_list[$f_regno]['out']=='')
      {
        $student_attendance_list[$f_regno]['out']=$p_date;
        $tdate=strtotime($p_date);
        if($tdate>=$t_present_time)
        $student_attendance_lp['ep'][]=$f_regno;
        else if($tdate>=$t_late_time)
        $student_attendance_lp['ela'][]=$f_regno;
        else if($tdate>=$t_permission_time)
        $student_attendance_lp['epe'][]=$f_regno;
        $reg_search_str['out'][$i_academic_year][$i_batch_no][$i_academic_type].=" '".$f_regno."', ";
      }

    }
    }
    }
  }

  if($c_type)
  {
  $department_array=array();
  $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Internship Department"  AND del!=0 ORDER BY category_order ASC');
  while(($row_section=mysqli_fetch_array($sql_section))!=false)
  {
  $a_id=$row_section['id'];
  $category_name=$row_section['category_name'];
  $category_sname=$row_section['category_sname'];
  $department_array[$a_id]['name']=$category_name;
  $department_array[$a_id]['sname']=$category_sname;
  }
  $search_reg_no_str='';
  $order_by_reg_no_str='';
  $stu_batch_array=array();
  foreach($reg_search_str['all'] as $a_year => $_year_no)
  {

  foreach($reg_search_str['all'][$a_year] as $batch_no => $stu_reg_no1)
  {
  foreach($reg_search_str['all'][$a_year][$batch_no] as $a_type => $stu_reg_no)
  {
      $student_regno_list=explode(',',$stu_reg_no);
      $order_by_reg_no_str.=$reg_search_str['in'][$a_year][$batch_no][$a_type];
      $order_by_reg_no_str.=$reg_search_str['out'][$a_year][$batch_no][$a_type];
      $department_id=$reg_search_str['dept'][$a_year][$batch_no][$a_type];
      foreach($student_regno_list as $rno)
      {
        $rno=trim($rno);
        if($rno)
        {
          if(($c_type_tmp=='in late' && in_array($rno,$student_attendance_lp['mla'])==true) ||
          ($c_type_tmp=='in permission' && in_array($rno,$student_attendance_lp['mpe'])==true) ||
          ($c_type_tmp=='out late' && in_array($rno,$student_attendance_lp['ela'])==true) ||
          ($c_type_tmp=='out permission' && in_array($rno,$student_attendance_lp['epe'])==true) ||
          $c_type_tmp=='in' || $c_type_tmp=='out' || $c_type_tmp=='all' ||
          (in_array($c_type_tmp,$in_leave_list)==true && $student_attendance_list[$rno]['in']=='') ||
          (in_array($c_type_tmp,$out_leave_list)==true && $student_attendance_list[$rno]['out']==''))
          {
          $search_reg_no_str.=" A.register_no='$rno' OR";
          $order_by_reg_no_str.=" '".$rno."', ";

          $student_attendance_list[$rno]['depart']=$department_id;
          $student_attendance_list[$rno]['batch']=$batch_no;
          }
        }
      }
  }
  }
  }

    if($search_reg_no_str)
    $search_reg_no_str=" AND ( ".substr($search_reg_no_str,0,-2)." ) ";
   $batch_name_array=array();
   $bno='A';
   for($b=1;$b<27;$b++)
   $batch_name_array[$b]=$bno++;

  if($order_by_reg_no_str)
  $order_by_reg_no_str="ORDER BY FIELD(A.register_no, ".substr($order_by_reg_no_str,0,-2)."  ) ASC ";
  $f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.register_no, A.student_name, A.student_initial, A.id, B.academic_type FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.register_no=B.register_no WHERE A.del=1 AND B.del=1 AND B.current_year=5 $search_reg_no_str $order_by_reg_no_str");
 // print_r("SELECT A.register_no, A.student_name, A.student_initial, A.id, B.academic_type FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.register_no=B.register_no WHERE A.del=1 AND B.del=1 AND B.current_year=5 $search_reg_no_str $order_by_reg_no_str");
  $counter=0;
  while(($row_stu=mysqli_fetch_array($f_result_stu))!=false)
  {
  $student_regno=$row_stu[0];
  $student_name=$row_stu[1];
  $student_initial=$row_stu[2];
  $st_id=$row_stu[3];
  $student_atype=$row_stu[4];
  
  
  
  $dept=$student_attendance_list[$student_regno]['depart'];
  $sin=$student_attendance_list[$student_regno]['in'];
  $sout=$student_attendance_list[$student_regno]['out'];
  $sbatch=$student_attendance_list[$student_regno]['batch'];
  $in_status=$out_status='No FP';
  if(in_array($student_regno,$student_attendance_lp['mp'])==true)
  $in_status='';
  else if(in_array($student_regno,$student_attendance_lp['mla'])==true)
  $in_status=' (late)';
  else if(in_array($student_regno,$student_attendance_lp['mpe'])==true)
  $in_status=' (permission)';
  if(in_array($student_regno,$student_attendance_lp['ep'])==true)
  $out_status='';
  else if(in_array($student_regno,$student_attendance_lp['ela'])==true)
  $out_status=' (late)';
  else if(in_array($student_regno,$student_attendance_lp['epe'])==true)
  $out_status=' (permission)';


  $fp_comments='';
  $io_time=1;
  if($comments_column==1)
  {
  $io_time=0;
  $in_status=$out_status='No FP';
  if($c_type=='in' && $c_type_tmp=='Forenoon Not Showing')
  $io_time=1;
  else if($c_type=='out' && $c_type_tmp=='Afternoon Not Showing')
  $io_time=1;
  if($c_type=='in'){
    $row_l=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.status, A.id, A.r_att, A.m_att, B.leave_type, B.comments FROM stu_leave_request_more AS A INNER JOIN stu_leave_request AS B ON A.request_id=B.id WHERE A.del=1 AND A.req_date='$current_date' AND A.student_id='$st_id' AND (A.r_session='fullday' OR A.r_session='forenoon') AND A.status<=1 AND B.del=1"));
    if($row_l[1])
    {
    $in_status='LR Taken';
    if($row_l[0]==1)
    $in_status='LR Approved';
    $r_att=$row_l[2];
    $m_att=$row_l[3];
    $fp_comments=$row_l[4].' | '.(($r_att==$m_att)? $r_att : '<del>'.$r_att.'</del> '.$m_att);


    if($c_type_tmp=='Forenoon Leave')
    $io_time=1;
    else if($row_l[0]==1 && $c_type_tmp=='Forenoon Leave Approval')
    $io_time=1;
    }

  }
  else if($c_type=='out'){
    $row_l=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.status, A.id, A.r_att, A.m_att, B.leave_type, B.comments FROM stu_leave_request_more AS A INNER JOIN stu_leave_request AS B ON A.request_id=B.id WHERE A.del=1 AND A.req_date='$current_date' AND A.student_id='$st_id' AND (A.r_session='fullday' OR A.r_session='afternoon') AND A.status<=1 AND B.del=1"));
    if($row_l[1])
    {
    $out_status='LR Taken';
    if($row_l[0]==1)
    $out_status='LR Approved';
    $r_att=$row_l[2];
    $m_att=$row_l[3];
    $fp_comments=$row_l[4].' | '.(($r_att==$m_att)? $r_att : '<del>'.$r_att.'</del> '.$m_att);
    if($c_type_tmp=='Afternoon Leave')
    $io_time=1;
    else if($row_l[0]==1 && $c_type_tmp=='Afternoon Leave Approval')
    $io_time=1;
    }
  }
  }


if($io_time==1)
{
  $field_name_list_label.="<tr $batch_color_array[$sbatch]>
  <td nowrap valign='top'>".(++$counter)."</td>
  <td nowrap valign='top' >".stripslashes($student_regno)."&nbsp;</td>
  <td nowrap valign='top' >".stripslashes($student_name.' '.$student_initial)."&nbsp;</td>
  <td nowrap valign='top' >".stripslashes($student_atype)."&nbsp;</td>
  <td nowrap valign='top' >".stripslashes($batch_name_array[$sbatch])."&nbsp;</td>";
  if($c_dept=='' || !is_numeric($c_dept))
  $field_name_list_label.="
  <td nowrap valign='top' >".stripslashes($department_array[$dept]['sname'])."&nbsp;</td>";
  if($c_type=='in' || $c_type=='all')
  $field_name_list_label.="<td nowrap valign='top' >".($sin?date('h:i:s a',strtotime($sin)):'').$in_status."&nbsp;</td>";
  if($c_type=='out' || $c_type=='all')
  $field_name_list_label.="<td nowrap valign='top' >".($sout?date('h:i:s a',strtotime($sout)):'').$out_status."&nbsp;</td>";
  if($comments_column==1)
  $field_name_list_label.="<td nowrap valign='top' >".$fp_comments."&nbsp;</td>";
  $field_name_list_label.="</tr>";
}
  }
  }
  if($c_dept && is_numeric($c_dept))
  {
    $f_report_title.='<p>Department:   <strong>'.$department_array[$c_dept]['name'].'</strong></p>';
  }


if($field_name_list_label)
{
$field_name_list_label1="
<table cellpadding='5' cellspacing='0' class='table table-bordered'>
<thead>
<tr bgcolor='#CCCCCC'>
<th width='50' nowrap height='30' align='left'>S.No.</th>
<th width='50' nowrap height='30' align='left'>R.No.</th>
<th width='250' nowrap height='30' align='left'>Name</th>
<th width='250' nowrap height='30' align='left'>Type</th>
<th width='50' nowrap height='30' align='left'>Batch</th>";
if($c_dept=='' || !is_numeric($c_dept))
$field_name_list_label1.="
<th width='120' nowrap height='30' align='left'>Department</th>";
if($c_type=='in' || $c_type=='all')
$field_name_list_label1.="<th width='80' nowrap height='30' align='left'>In</th>";
if($c_type=='out' || $c_type=='all')
$field_name_list_label1.="<th width='80' nowrap height='30' align='left'>OUT</th>";
if($comments_column==1)
$field_name_list_label1.="<th width='150' nowrap height='30' align='left'>Comments</th>";

$field_name_list_label=$field_name_list_label1."
</tr></thead><tbody>".$field_name_list_label."</tbody></table>";
}


}
}
else if($d_flag==9)
{
  $academic_course_name_label='Hostel List';
  $f_course=$_GET['course'];
  $f_ayear=$_GET['ayear'];
  $f_cdate=$_GET['cdate'];
  $f_rtype=$_GET['rtype'];
  $f_rcat=$_GET['rcat'];
     
  $f_rtype_list=array( 'm' => 'Male', 'f' => 'Female');
  $class_type_array=array(
    'R' => " AND B.academic_type!='break' AND B.academic_type!='additional' ",
    'A' => " AND B.academic_type='additional' ",
    'B' => " AND B.academic_type='break' ");
    $class_label_array=array(
      'R' => " Regular ",
      'A' => " Additional ",
      'B' => " Break ");

if($f_course && $f_cdate && is_numeric(str_replace('-','',$f_cdate)) && $f_rtype)
{
    
    
  $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND course_name="'.$f_course.'" ';
  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
  $course_list_array=array();
  $course_id_str='';
  while(($row_section=mysqli_fetch_array($result_section))!=false){
      $c_id=$row_section['id'];
      $ref_course_name=$row_section['course_name'];
      $full_part_time=$row_section['full_part_time'];
      $degree_name=$row_section['degree_name'];
      $degree_short_name=$row_section['degree_short_name'];
      $department_name=$row_section['department_name'];
      $department_short_name=$row_section['department_short_name'];
      $year_of_start=$row_section['year_of_start'];
      $course_duration=$row_section['course_duration'];
      $semester_per_year=$row_section['semester_per_year'];
      $degree_name=stripslashes($degree_name);
      $course_duration=stripslashes($course_duration);
      $department_name=stripslashes($department_name);
      $full_part_time=stripslashes($full_part_time);
      
      $course_list_array[$c_id]=$degree_name.' '.$department_short_name;
      $course_id_str.=" A.course_id='$c_id' OR";
  } 
  $academic_year_ref=$academic_year_array[$f_course]['regular'];
  $academic_year_ref1=$academic_year_array[$f_course]['additional'];
  if($course_id_str)$course_id_str=" AND (".substr($course_id_str,0,-2).") ";
    
   if($academic_year_ref && $academic_year_ref1)
       $course_id_str.=" AND ((B.academic_year='$academic_year_ref' AND B.academic_batch='regular') OR 
       (B.academic_year='$academic_year_ref1' AND B.academic_batch='additional'))";
   else if($academic_year_ref)
       $course_id_str.=" AND B.academic_year='$academic_year_ref' AND B.academic_batch='regular' ";
      

$f_report_title='<h3>Course: '.($f_ayear?$year_label_array[$f_ayear].' - ':'').$f_course.'</h3>';

if($f_rtype_list[$f_rtype])
$f_report_title.='<p><strong>Gender:</strong> '.$f_rtype_list[$f_rtype].'</p>';
if($class_label_array[$f_rcat])
$f_report_title.='<p><strong>Type:</strong> '.ucwords($f_rcat).'</p>';

$f_report_title.='<p>As on  <strong>'.date('d-m-Y',strtotime($f_cdate)).'</strong></p>';

  $field_name_list_label="
  <table cellpadding='5' cellspacing='0' class='table table-bordered'>
  <thead>
  <tr bgcolor='#CCCCCC'>
  <th width='50' nowrap height='30' align='left'>S.No.</th>
  <th width='50' nowrap height='30' align='left'>R.No.</th>
  <th width='50' nowrap height='30' align='left'>Biometric R.No.</th>
  <th width='250' nowrap height='30' align='left'>Student Name</th>
  <th width='200' nowrap height='30' align='left'>Course</th>
  <th width='250' nowrap height='30' align='left'>Block</th>
  <th width='250' nowrap height='30' align='left'>Room</th>
  </tr></thead><tbody>";
  $counter=0;
  if($f_rtype_list[$f_rtype])
  $f_rtype_str=" AND A.student_gender='".$f_rtype_list[$f_rtype]."' ";
  if($f_ayear)
  $f_rtype_str.=" AND B.current_year='".$f_ayear."' ";
 

 
    
      $sql_stu="SELECT   DISTINCT(A.id), A.course_id, A.uregister_no, A.register_no, A.student_name, A.student_initial, A.bregister_no, B.current_year FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN student_hostel_tb AS C ON A.id=C.s_id WHERE A.del=1 $course_id_str AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$f_cdate') $f_rtype_str  AND B.del=1  AND C.del=1 AND C.from_month<='$f_cdate' AND (C.to_month='0000-00-00' OR C.to_month>'$f_cdate')  ORDER BY B.current_year ASC, A.academic_year DESC,  A.register_no ASC"; 
      $result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_stu);
      while(($row_stu=mysqli_fetch_array($result_stu))!=false)
      {
      $student_id=$row_stu[0];
      $u_course_id=$row_stu[1];
      $u_uregister_no=$row_stu[2];
      $u_register_no=$row_stu[3];
      $u_student_name=$row_stu[4];
      $u_student_initial=$row_stu[5];
      $u_bregister_no=$row_stu[6];
      $u_cyear=$row_stu[7];
          
      $room_query="SELECT A.room_id, C.block_id FROM hostel_rooms_tb AS A INNER JOIN  student_hostel_tb AS B ON A.id=B.room_no INNER JOIN hostel_blocks_tb AS C ON B.block_no=C.id where  A.del =1 AND B.del =1 AND C.del =1 AND B.s_id='$student_id'  AND B.from_month<='$f_cdate' AND (B.to_month>='$f_cdate' OR B.to_month='0000-00-00') " ;
      $room_result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $room_query);
      $room_rows = mysqli_fetch_array($room_result);
      $room_id = $room_rows[0];
      $block_id = $room_rows[1];

      $field_name_list_label.="<tr>
      <td nowrap valign='top'>".(++$counter)."</td>
      <td nowrap valign='top' >".stripslashes($u_register_no)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($u_bregister_no)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($u_student_name)." ".stripslashes($u_student_initial)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($year_label_array[$u_cyear].' - '.$course_list_array[$u_course_id])."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($block_id)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($room_id)."&nbsp;</td>
      </tr>";

      }


      $field_name_list_label.="</tbody></table>";




}
}

else if($d_flag==16)
{
  $academic_course_name_label='Hostel List';
  $f_course=$_GET['course'];
  $f_ayear=$_GET['ayear'];
  $f_cdate=$_GET['cdate'];
  $f_rtype=$_GET['rtype'];
  $f_rcat=$_GET['rcat'];
     
  $f_rtype_list=array( 'male' => 'Male', 'female' => 'Female');
  $class_type_array=array(
    'R' => " AND B.academic_type!='break' AND B.academic_type!='additional' ",
    'A' => " AND B.academic_type='additional' ",
    'B' => " AND B.academic_type='break' ");
    $class_label_array=array(
      'o' => " OUT ",
      'i' => " IN ",
      'B' => " Break ");

if($f_course && $f_cdate && is_numeric(str_replace('-','',$f_cdate)) && $f_rtype)
{
    
    
  $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND course_name="'.$f_course.'" ';
  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
  $course_list_array=array();
  $course_id_str='';
  while(($row_section=mysqli_fetch_array($result_section))!=false){
      $c_id=$row_section['id'];
      $ref_course_name=$row_section['course_name'];
      $full_part_time=$row_section['full_part_time'];
      $degree_name=$row_section['degree_name'];
      $degree_short_name=$row_section['degree_short_name'];
      $department_name=$row_section['department_name'];
      $department_short_name=$row_section['department_short_name'];
      $year_of_start=$row_section['year_of_start'];
      $course_duration=$row_section['course_duration'];
      $semester_per_year=$row_section['semester_per_year'];
      $degree_name=stripslashes($degree_name);
      $course_duration=stripslashes($course_duration);
      $department_name=stripslashes($department_name);
      $full_part_time=stripslashes($full_part_time);
      
      $course_list_array[$c_id]=$degree_name.' '.$department_short_name;
      $course_id_str.=" A.course_id='$c_id' OR";
  } 
  $academic_year_ref=$academic_year_array[$f_course]['regular'];
  $academic_year_ref1=$academic_year_array[$f_course]['additional'];
  if($course_id_str)$course_id_str=" AND (".substr($course_id_str,0,-2).") ";
    
   if($academic_year_ref && $academic_year_ref1)
       $course_id_str.=" AND ((B.academic_year='$academic_year_ref' AND B.academic_batch='regular') OR 
       (B.academic_year='$academic_year_ref1' AND B.academic_batch='additional'))";
   else if($academic_year_ref)
       $course_id_str.=" AND B.academic_year='$academic_year_ref' AND B.academic_batch='regular' ";
      

$f_report_title='<h3>Course: '.($f_ayear?$year_label_array[$f_ayear].' - ':'').$f_course.'</h3>';

if($f_rtype_list[$f_rtype])
$f_report_title.='<p><strong>Gender:</strong> '.$f_rtype_list[$f_rtype].'</p>';
if($class_label_array[$f_rcat])
$f_report_title.='<p><strong>Type:</strong> '.ucwords($class_label_array[$f_rcat]).'</p>';

$f_report_title.='<p>As on  <strong>'.date('d-m-Y',strtotime($f_cdate)).'</strong></p>';

  $field_name_list_label="
  <table cellpadding='5' cellspacing='0' class='table table-bordered'>
  <thead>
  <tr bgcolor='#CCCCCC'>
  <th width='50' nowrap height='30' align='left'>S.No.</th>
  <th width='50' nowrap height='30' align='left'>R.No.</th>
  <th width='50' nowrap height='30' align='left'>Biometric R.No.</th>
  <th width='250' nowrap height='30' align='left'>Student Name</th>
  <th width='50' nowrap height='30' align='left'>Course</th>
  <th width='50' nowrap height='30' align='left'>Block</th>
  <th width='50' nowrap height='30' align='left'>Room</th>"
  .($f_rcat!='h'?
  "<th width='50' nowrap height='30' align='left'>Punched</th>":"")."
  </tr></thead><tbody>";
  $counter=0;
  if($f_rtype_list[$f_rtype])
  $f_rtype_str.=" AND A.student_gender='".$f_rtype_list[$f_rtype]."' ";
  if($f_ayear)
  $f_rtype_str.=" AND B.current_year='".$f_ayear."' ";
 
$sql_cat='SELECT * FROM basic_setup_hostelatt WHERE del=1 AND  id="1" ';
$result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
$rows_cat = mysqli_fetch_array($result_cat);
$p_out_from=$rows_cat['out_from'];
$p_out_to=$rows_cat['out_to'];
$p_in_from=$rows_cat['in_from'];
$p_in_to=$rows_cat['in_to'];
$mout_count=0;
$ein_count=0;
 
if($f_rcat=='o' || $f_rcat=='oa') { 
if($p_out_from && $p_out_to && $p_out_from!='00:00:00' && $p_out_to!='00:00:00')
{
  $i_ftime=$f_cdate.' '.$p_out_from;
  $i_ttime=$f_cdate.' '.$p_out_to; 
}
}
if($f_rcat=='i' || $f_rcat=='ia') {
if($p_in_from && $p_in_to && $p_in_from!='00:00:00' && $p_in_to!='00:00:00')
{
  $i_ftime=$f_cdate.' '.$p_in_from;
  $i_ttime=$f_cdate.' '.$p_in_to;
}
}
      $sql_stu="SELECT   DISTINCT(A.id), A.course_id, A.uregister_no, A.register_no, A.student_name, A.student_initial, A.bregister_no, B.current_year FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN student_hostel_tb AS C ON A.id=C.s_id   WHERE A.del=1 $course_id_str AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$f_cdate') $f_rtype_str  AND B.del=1  AND C.del=1 AND C.from_month<='$f_cdate'  AND (C.to_month='0000-00-00' OR C.to_month>'$f_cdate')     ORDER BY B.current_year ASC, A.academic_year DESC,  A.register_no ASC"; 
     // echo $sql_stu;
      
    //  INNER JOIN hostel_att AS D ON TRIM(LEADING '0' FROM A.register_no)=TRIM(LEADING '0' FROM D.tktno) AND D.p_date>='$i_ftime' AND D.p_date<='$i_ttime'
      $result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_stu);
      while(($row_stu=mysqli_fetch_array($result_stu))!=false)
      {
      $student_id=$row_stu[0];
      $u_course_id=$row_stu[1];
      $u_uregister_no=$row_stu[2];
      $u_register_no=$row_stu[3];
      $u_student_name=$row_stu[4];
      $u_student_initial=$row_stu[5];
      $u_bregister_no=$row_stu[6];
      $u_cyear=$row_stu[7];
          
      $room_query="SELECT A.room_id, C.block_id FROM hostel_rooms_tb AS A INNER JOIN  student_hostel_tb AS B ON A.id=B.room_no INNER JOIN hostel_blocks_tb AS C ON B.block_no=C.id where  A.del =1 AND B.del =1 AND C.del =1 AND B.s_id='$student_id'  AND B.from_month<='$f_cdate' AND (B.to_month>='$f_cdate' OR B.to_month='0000-00-00') " ;
      $room_result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $room_query);
      $room_rows = mysqli_fetch_array($room_result);
      $room_id = $room_rows[0];
      $block_id = $room_rows[1];
      $pre_id ='';
       $present_query="SELECT id FROM hostel_att WHERE tktno = '$u_register_no' AND p_date >= '$i_ftime' AND p_date <= '$i_ttime' " ;
      // echo $present_query;
      $present_result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $present_query);
      $present_rows = mysqli_fetch_array($present_result);
      $pre_id = $present_rows['id'];
   // if($pre_id)$pre="p";else $pre="a";
    if($pre_id && ($f_rcat=='o' || $f_rcat=='i')){
      $field_name_list_label.="<tr>
      <td nowrap valign='top'>".(++$counter)."</td>
      <td nowrap valign='top' >".stripslashes($u_register_no)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($u_bregister_no)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($u_student_name)." ".stripslashes($u_student_initial)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($year_label_array[$u_cyear].' - '.$course_list_array[$u_course_id])."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($block_id)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($room_id)."&nbsp;</td>"
      .($f_rcat!='h'?
      "<td nowrap valign='top' ><span style='color:green'>P</span>&nbsp;</td>":"")."
      </tr>";
    }
     if($pre_id=='' && ($f_rcat=='oa' || $f_rcat=='ia')){
        $field_name_list_label.="<tr>
      <td nowrap valign='top'>".(++$counter)."</td>
      <td nowrap valign='top' >".stripslashes($u_register_no)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($u_bregister_no)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($u_student_name)." ".stripslashes($u_student_initial)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($year_label_array[$u_cyear].' - '.$course_list_array[$u_course_id])."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($block_id)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($room_id)."&nbsp;</td>"
      .($f_rcat!='h'?
      "<td nowrap valign='top' ><span style='color:red'>A</span>&nbsp;</td>":"")."
      
      </tr>";
     }
      if($f_rcat=='h'){
      $field_name_list_label.="<tr>
      <td nowrap valign='top'>".(++$counter)."</td>
      <td nowrap valign='top' >".stripslashes($u_register_no)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($u_bregister_no)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($u_student_name)." ".stripslashes($u_student_initial)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($year_label_array[$u_cyear].' - '.$course_list_array[$u_course_id])."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($block_id)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($room_id)."&nbsp;</td>
      </tr>";
       }

      }



      $field_name_list_label.="</tbody></table>";




}
}
else if($d_flag==10)
{
  $academic_course_name_label='Hostel Attendance';
  $f_cdate=$_GET['cdate'];
  $f_rcat=$_GET['cat'];
  $f_gen=$_GET['gen'];


if( $f_cdate  && $f_rcat && $f_gen)
{

  $chart_title="Ladies Hostel Attendance";
  if($f_gen=='male')
  $chart_title="Gents Hostel Attendance";

  $f_rcat_label='Evening In';
  if($f_rcat=='out')
  $f_rcat_label='Morning Out';
  

  $f_report_title='<h3>'.$chart_title.'</h3><p> '.$f_rcat_label.'  on  <strong>'.date('d-m-Y',strtotime($f_cdate)).'</strong></p>';


  $sql_cat='SELECT * FROM basic_setup_hostelatt WHERE del=1 AND  id="1" ';
  $result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
  $rows_cat = mysqli_fetch_array($result_cat);
  $p_out_from=$rows_cat['out_from'];
  $p_out_to=$rows_cat['out_to'];
  $p_in_from=$rows_cat['in_from'];
  $p_in_to=$rows_cat['in_to'];
  $mout_count=0;
  $ein_count=0;
  $f_result_stu='';
  if($f_rcat=='out' && $p_out_from && $p_out_to && $p_out_from!='00:00:00' && $p_out_to!='00:00:00')
  {
    $i_ftime=$f_cdate.' '.$p_out_from;
    $i_ttime=$f_cdate.' '.$p_out_to;
    $f_result_stu="SELECT DISTINCT(A.id), A.course_id,  A.register_no, A.student_name, A.student_initial,  A.bregister_no, C.p_date,D.academic_year,D.academic_batch,D.current_year   FROM student_profile_tb AS A  INNER JOIN student_hostel_tb AS B ON A.id=B.s_id INNER JOIN hostel_att AS C ON TRIM(LEADING '0' FROM A.register_no)=TRIM(LEADING '0' FROM C.tktno) INNER JOIN student_academic_tb AS D ON A.id=D.s_id WHERE A.del=1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$f_cdate') AND A.student_gender='$f_gen'  AND B.del=1 AND (B.to_month='0000-00-00' OR B.to_month>'$f_cdate') AND C.p_date>='$i_ftime' AND C.p_date<='$i_ttime' ";


  }
  else if($f_rcat=='in' &&$p_in_from && $p_in_to && $p_in_from!='00:00:00' && $p_in_to!='00:00:00')
  {
    $i_ftime=$f_cdate.' '.$p_in_from;
    $i_ttime=$f_cdate.' '.$p_in_to;
    $f_result_stu="SELECT DISTINCT(A.id), A.course_id,  A.register_no, A.student_name, A.student_initial,  A.bregister_no, C.p_date,D.academic_year,D.academic_batch,D.current_year   FROM student_profile_tb AS A  INNER JOIN student_hostel_tb AS B ON A.id=B.s_id INNER JOIN hostel_att AS C ON TRIM(LEADING '0' FROM A.register_no)=TRIM(LEADING '0' FROM C.tktno) INNER JOIN student_academic_tb AS D ON A.id=D.s_id WHERE A.del=1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$f_cdate') AND A.student_gender='$f_gen'  AND B.del=1 AND (B.to_month='0000-00-00' OR B.to_month>'$f_cdate') AND C.p_date>='$i_ftime' AND C.p_date<='$i_ttime' ";
   
  }
if($f_result_stu){
  $c_name_list=array();
  $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 ';
  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
  while(($row_section=mysqli_fetch_array($result_section))!=false){
  $c_id=$row_section['id'];
  $degree_name=$row_section['degree_name'];
  $department_name=$row_section['department_short_name'];
  $degree_name=stripslashes($degree_name);
  $department_name=stripslashes($department_name);

  if(trim($department_name)!='' && trim($department_name)!='-')
  $department_name=' - '.$department_name;
  else
  $department_name='';
  $c_name_list[$c_id]=$degree_name.$department_name;
  
  
  
}

  $field_name_list_label="
  <table cellpadding='5' cellspacing='0' class='table table-bordered'>
  <thead>
  <tr bgcolor='#CCCCCC'>
  <th width='50' nowrap height='30' align='left'>S.No.</th>
  <th width='50' nowrap height='30' align='left'>R.No.</th>
  <th width='50' nowrap height='30' align='left'>Biometric R.No.</th>
  <th width='250' nowrap height='30' align='left'>Student Name</th>
  <th width='150' nowrap height='30' align='left'>Course</th>
   <th width='150' nowrap height='30' align='left'>Year</th>
  <th width='50' nowrap height='30' align='left'>Time</th>
  </tr></thead><tbody>";
  $counter=0;

$fslist=array();
      $result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $f_result_stu);
      while(($row_stu=mysqli_fetch_array($result_stu))!=false)
      {
      $u_course_id=$row_stu[1];
      $u_register_no=$row_stu[2];
      $u_student_name=$row_stu[3];
      $u_student_initial=$row_stu[4];
      $u_bregister_no=$row_stu[5];
      $u_p_date=$row_stu[6];
      $u_sid=$row_stu[0];
      $u_academic_year=$row_stu[7];
      $u_academic_batch=$row_stu[8];
      $u_current_year=$row_stu[9];


      if(in_array($u_sid,$fslist)==false)
      {
          $fslist[]=$u_sid;
          $field_name_list_label.="<tr>
          <td nowrap valign='top'>".(++$counter)."</td>
          <td nowrap valign='top' >".stripslashes($u_register_no)."&nbsp;</td>
          <td nowrap valign='top' >".stripslashes($u_bregister_no)."&nbsp;</td>
          <td nowrap valign='top' >".stripslashes($u_student_name)." ".stripslashes($u_student_initial)."&nbsp;</td>
          <td nowrap valign='top' >".$c_name_list[$u_course_id]."&nbsp;</td>
          <td nowrap valign='top' >".$u_academic_year." | ".$u_academic_batch." | ".$u_current_year."&nbsp;</td>
          <td nowrap valign='top' >".date('h:i a',strtotime($u_p_date))."&nbsp;</td>
          </tr>";
      }
      }

}
      $field_name_list_label.="</tbody></table>";




}
}
else if($d_flag==15)
{

  $academic_course_name_label='Hostel Attendance';
  $f_cdate=$_GET['cdate'];
  $f_rcat=$_GET['cat'];
  $f_gen=$_GET['gen'];


if( $f_cdate  && $f_rcat && $f_gen)
{

  $chart_title="Ladies Hostel Attendance";
  if($f_gen=='male')
  $chart_title="Gents Hostel Attendance";

 
  $f_rcat_label='Overall';

  $f_report_title='<h3>'.$chart_title.'</h3><p> '.$f_rcat_label.'  on  <strong>'.date('d-m-Y',strtotime($f_cdate)).'</strong></p>';


  $sql_cat='SELECT * FROM basic_setup_hostelatt WHERE del=1 AND  id="1" ';
  $result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
  $rows_cat = mysqli_fetch_array($result_cat);
  $p_out_from=$rows_cat['out_from'];
  $p_out_to=$rows_cat['out_to'];
  $p_in_from=$rows_cat['in_from'];
  $p_in_to=$rows_cat['in_to'];
  $mout_count=0;
  $ein_count=0;
  $f_result_stu='';
  /*if($f_rcat=='out' && $p_out_from && $p_out_to && $p_out_from!='00:00:00' && $p_out_to!='00:00:00')
  {
    $i_ftime=$f_cdate.' '.$p_out_from;
    $i_ttime=$f_cdate.' '.$p_out_to;
    $f_result_stu="SELECT DISTINCT(A.id), A.course_id,  A.register_no, A.student_name, A.student_initial,  A.bregister_no, C.p_date   FROM student_profile_tb AS A  INNER JOIN student_hostel_tb AS B ON A.id=B.s_id INNER JOIN hostel_att AS C ON TRIM(LEADING '0' FROM A.register_no)=TRIM(LEADING '0' FROM C.tktno) WHERE A.del=1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$f_cdate') AND A.student_gender='$f_gen'  AND B.del=1 AND (B.to_month='0000-00-00' OR B.to_month>'$f_cdate') AND C.p_date>='$i_ftime' AND C.p_date<='$i_ttime' ";

  }
  else if($f_rcat=='in' &&$p_in_from && $p_in_to && $p_in_from!='00:00:00' && $p_in_to!='00:00:00')
  {
    $i_ftime=$f_cdate.' '.$p_in_from;
    $i_ttime=$f_cdate.' '.$p_in_to;
    $f_result_stu="SELECT DISTINCT(A.id), A.course_id,  A.register_no, A.student_name, A.student_initial,  A.bregister_no, C.p_date   FROM student_profile_tb AS A  INNER JOIN student_hostel_tb AS B ON A.id=B.s_id INNER JOIN hostel_att AS C ON TRIM(LEADING '0' FROM A.register_no)=TRIM(LEADING '0' FROM C.tktno) WHERE A.del=1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$f_cdate') AND A.student_gender='$f_gen'  AND B.del=1 AND (B.to_month='0000-00-00' OR B.to_month>'$f_cdate') AND C.p_date>='$i_ftime' AND C.p_date<='$i_ttime' ";
  }*/
    $i_ftime_o=$f_cdate.' '.$p_out_from;
    $i_ttime_o=$f_cdate.' '.$p_out_to;
	$i_ftime_i=$f_cdate.' '.$p_in_from;
    $i_ttime_i=$f_cdate.' '.$p_in_to;
	
	 $f_result_stu="SELECT DISTINCT(A.id), A.course_id,  A.register_no, A.student_name, A.student_initial,  A.bregister_no   FROM student_profile_tb AS A  INNER JOIN student_hostel_tb AS B ON A.id=B.s_id  WHERE A.del=1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$f_cdate') AND A.student_gender='$f_gen'  AND B.del=1 AND (B.to_month='0000-00-00' OR B.to_month>'$f_cdate') ";
  
  
if($f_result_stu){
  $c_name_list=array();
  $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 ';
  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
  while(($row_section=mysqli_fetch_array($result_section))!=false){
  $c_id=$row_section['id'];
  $degree_name=$row_section['degree_name'];
  $department_name=$row_section['department_short_name'];
  $degree_name=stripslashes($degree_name);
  $department_name=stripslashes($department_name);

  if(trim($department_name)!='' && trim($department_name)!='-')
  $department_name=' - '.$department_name;
  else
  $department_name='';
  $c_name_list[$c_id]=$degree_name.$department_name;
}

  $field_name_list_label="
  <table cellpadding='5' cellspacing='0' class='table table-bordered'>
  <thead>
  <tr bgcolor='#CCCCCC'>
  <th width='50' nowrap height='30' align='left'>S.No.</th>
  <th width='50' nowrap height='30' align='left'>R.No.</th>
  <th width='50' nowrap height='30' align='left'>Biometric R.No.</th>
  <th width='250' nowrap height='30' align='left'>Student Name</th>
  <th width='150' nowrap height='30' align='left'>Course</th>
  <th width='50' nowrap height='30' align='left'>Time Out</th>
  <th width='50' nowrap height='30' align='left'>Time In</th>
  </tr></thead><tbody>";
  $counter=0;

$fslist=array();
      $result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $f_result_stu);
      while(($row_stu=mysqli_fetch_array($result_stu))!=false)
      {
      $u_course_id=$row_stu[1];
      $u_register_no=$row_stu[2];
      $u_student_name=$row_stu[3];
      $u_student_initial=$row_stu[4];
      $u_bregister_no=$row_stu[5];      
      $u_sid=$row_stu[0];

 $f_result_stu_in="SELECT p_date  FROM  hostel_att  WHERE  TRIM(LEADING '0' FROM tktno) = TRIM(LEADING '0' FROM '$u_register_no') AND p_date>='$i_ftime_i' AND p_date<='$i_ttime_i' ";
 $result_stu_in=mysqli_query($GLOBALS["__CIS_MYSQLI"], $f_result_stu_in);
 $row_stu_in=mysqli_fetch_array($result_stu_in);
 $in_date=$row_stu_in["p_date"];
 if($in_date) $inn_date = date('h:i a',strtotime($in_date)); else  $inn_date ='-';
 
$f_result_stu_out="SELECT p_date  FROM  hostel_att WHERE  TRIM(LEADING '0' FROM tktno) = TRIM(LEADING '0' FROM '$u_register_no') AND p_date>='$i_ftime_o' AND p_date<='$i_ttime_o' ";
 $result_stu_out=mysqli_query($GLOBALS["__CIS_MYSQLI"], $f_result_stu_out);
  $row_stu_out=mysqli_fetch_array($result_stu_out);
  $out_date=$row_stu_out["p_date"];
   if($out_date) $oout_date = date('h:i a',strtotime($out_date)); else  $oout_date ='-';

      if(in_array($u_sid,$fslist)==false)
      {
          $fslist[]=$u_sid;
          $field_name_list_label.="<tr>
          <td nowrap valign='top'>".(++$counter)."</td>
          <td nowrap valign='top' >".stripslashes($u_register_no)."&nbsp;</td>
          <td nowrap valign='top' >".stripslashes($u_bregister_no)."&nbsp;</td>
          <td nowrap valign='top' >".stripslashes($u_student_name)." ".stripslashes($u_student_initial)."&nbsp;</td>
          <td nowrap valign='top' >".$c_name_list[$u_course_id]."&nbsp;</td>
		  <td nowrap valign='top' >".$oout_date."&nbsp;</td>
          <td nowrap valign='top' >".$inn_date."&nbsp;</td>
		  
          </tr>";
      }
      }

}
      $field_name_list_label.="</tbody></table>";




}

}
else if($d_flag==11)
{
  $c_dept=$_REQUEST['cat'];
  $cdate=$_REQUEST['cdate'];
  $atype=$_REQUEST['atype'];
  $academic_course_name_label='Internship Permission';
  if($cdate && $atype)
  {
    $current_date= $cdate;
    $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND id="1"';
    $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
    $row_section=mysqli_fetch_array($result_section);
    $c_id=$row_section['id'];
    $ref_course_name=$row_section['course_name'];
    $degree_name=$row_section['degree_name'];
    $department_name=$row_section['department_name'];

    $f_report_title.='<p>Course:   <strong>'.$degree_name.' '.$department_name.'</strong></p>
    <p>Date:   <strong>'.date('d-m-Y',strtotime($cdate)).'  </strong></p>';
    $f_report_title.='<p>Permission: <strong>'.$atype.'</strong></p>';

    $batch_color_array=array();
    $sql_bclr=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  batch_color_tb WHERE  del=1');
    while(($row_bclr=mysqli_fetch_array($sql_bclr))!=false)
    {
     $b_no=$row_bclr['batch_no'];
     $bback_color=$row_bclr['back_color'];
     $bfore_color=$row_bclr['fore_color'];
     $batch_color_array[$b_no]=" style='background:#$bback_color; color:#$bfore_color;'";
    }


    $field_name_list_label="
    <table cellpadding='5' cellspacing='0' class='table table-bordered'>
    <thead>
    <tr bgcolor='#CCCCCC'>
    <th width='50' nowrap height='30' align='left'>S.No.</th>
    <th width='50' nowrap height='30' align='left'>Roll No</th>
    <th width='250' nowrap height='30' align='left'>Sudent Name</th>
    <th width='50' nowrap height='30' align='left'>Batch</th>
    ".(($c_dept=='' || !is_numeric($c_dept))?"
    <th width='50' nowrap height='30' align='left'>Departament</th>":"")."
    <th width='50' nowrap height='30' align='left'>Permission</th>
    <th width='80' nowrap height='30' align='left'>Time</th>
    <th width='50' nowrap height='30' align='left'>Status</th>

    </tr></thead><tbody>";

    if($c_dept && is_numeric($c_dept))
    $c_dept_str1=' AND id="'.$c_dept.'" ';
    $department_array=array();
    $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Internship Department"  AND del!=0  '.$c_dept_str1.' ORDER BY category_order ASC');
    while(($row_section=mysqli_fetch_array($sql_section))!=false)
    {
    $a_id=$row_section['id'];
    $category_name=$row_section['category_name'];
    $category_sname=$row_section['category_sname'];
    $department_array[$a_id]['name']=$category_name;
    $department_array[$a_id]['sname']=$category_sname;
    }

    if($c_dept && is_numeric($c_dept))
    {
      $f_report_title.='<p>Department:   <strong>'.$department_array[$c_dept]['name'].'</strong></p>';
    }

    $batch_name_array=array();
    $bno='A';
    for($b=1;$b<27;$b++)
    $batch_name_array[$b]=$bno++;


    $student_name_list=array();
    $student_attendance_list=array();
    $student_attendance_lp=array();
    $reg_search_str=array();
    if($c_dept && is_numeric($c_dept))
    $c_dept_str=' AND department="'.$c_dept.'" ';
    $c_dept_str.=internAuthentication('department'); 
    $sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  internship_timetable WHERE del=1 AND  from_date<="'.$current_date.'" AND to_date>="'.$current_date.'" '.$c_dept_str.' ORDER BY academic_year ASC');
    $total_intern_student=0;
    $total_intern_in=0;
    $total_intern_out=0;
    while(($row_query=mysqli_fetch_array($sql_query))!=false)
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

      $sql_stu=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT roll_no FROM  basic_subject_batch_tb WHERE del=1 AND  course_id="'.$i_course_id.'" AND academic_year="'.$i_academic_year.'" AND current_year="'.$i_current_year.'" AND academic_type="'.$i_academic_type.'" AND batch_no="'.$i_batch_no.'"'));
      $student_regno=$sql_stu[0];
      if($student_regno)
      {
      $student_regno_list=explode(',',$student_regno);
      $reg_no_tmp=implode("' OR B.register_no='",$student_regno_list);
      if(trim(str_replace("' OR B.register_no='",'',$reg_no_tmp)))
      $reg_no_list=" AND (B.register_no='$reg_no_tmp') ";
      $total_intern_student+=sizeof($student_regno_list ?? []);

      $reg_search_str['all'][$i_academic_year][$i_batch_no]=$student_regno;
      $reg_search_str['dept'][$i_academic_year][$i_batch_no]=$i_department;
      $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.status, A.p_type, B.register_no, B.student_title, B.student_name, B.student_initial, A.from_date, A.to_date FROM stu_permission_request AS A INNER JOIN student_profile_tb AS B ON A.student_id=B.id WHERE A.del=1 AND DATE(A.from_date)='$cdate' AND A.status<=1 AND B.del=1 AND (B.releaving_date > '$cdate' OR B.releaving_date='0000-00-00') $reg_no_list ORDER BY B.register_no ASC");

      $counter=0;
      while(($row_staff=mysqli_fetch_array($sql_l))!=false)
      {

            $st_status=$row_staff[0];
            $st_type=$row_staff[1];
            $staff_id=$row_staff[2];
            $name_title=$row_staff[3];
            $staff_name=$row_staff[4];
            $staff_initial=$row_staff[5];
            $from_date=$row_staff[6];
            $to_date=$row_staff[7];


            $io_time='';
            if($atype=='Personal & Official' && $st_type)
              $io_time=1;
            else if($atype=='Personal' && $st_type=='personal')
              $io_time=1;
            else if($atype=='Official' && $st_type=='official')
              $io_time=1;
            else if($atype=='Personal Approve' && $st_type=='personal' && $st_status==1)
              $io_time=1;
            else if($atype=='Official Approve' && $st_type=='official' && $st_status==1)
              $io_time=1;
            if($io_time==1){
            $field_name_list_label.="<tr $batch_color_array[$i_batch_no]>
            <td nowrap valign='top'>".(++$counter)."</td>
            <td nowrap valign='top' >".stripslashes($staff_id)."&nbsp;</td>
            <td nowrap valign='top' >".stripslashes($staff_name)."&nbsp;</td>
            <td nowrap valign='top' >".stripslashes($batch_name_array[$i_batch_no])."&nbsp;</td>";
            if($c_dept=='' || !is_numeric($c_dept))
            $field_name_list_label.="
            <td nowrap valign='top' >".stripslashes($department_array[$i_department]['sname'])."&nbsp;</td>";

            $field_name_list_label.="<td nowrap valign='top' >".stripslashes($st_type)."&nbsp;</td>
            <td nowrap valign='top' >".date('h:m a',strtotime($from_date))." - ".date('h:m a',strtotime($to_date))."&nbsp;</td>
            <td nowrap valign='top' >".($st_status==1?'Approved':'Pending')."&nbsp;</td>
            </tr>
            ";
            }

      }
      }
    }


    $field_name_list_label.="</tbody></table>";

  }
}
else if($d_flag==12)
{
   $academic_course_name_label='Student List';
  $f_cat=$_GET['cat']; 
  $f_cdate=$_GET['cdate'];
  $f_atype=$_GET['atype'];
  $f_rtype_list=array( 'm' => 'Male', 'f' => 'Female');
  
  $f_report_title='<h3>Course:   '.$f_cat.'</h3>';

if($f_rtype_list[$f_atype])
$f_report_title.='<p><strong>Gender:</strong> '.$f_rtype_list[$f_atype].'</p>';
 
$f_report_title.='<p>As on  <strong>'.date('d-m-Y',strtotime($f_cdate)).'</strong></p>';


  if($f_cat  && $f_cdate && is_numeric(str_replace('-','',$f_cdate)) )
{
  
   $field_name_list_label="
 <table cellpadding='5' cellspacing='0' class='table table-bordered'>
  <thead>
  <tr bgcolor='#CCCCCC'>
  <th width='50' nowrap align='left'>S.No.</th>
  <th width='50' nowrap align='left'>R.No.</th>
  <th width='250' nowrap align='left'>Student Name</th>
  <th width='250' nowrap align='left'>Degree</th>
  <th width='50' nowrap align='left'>In</th>
  <th width='50' nowrap align='left'>Out</th>
  </tr></thead><tbody>";
  
   if($f_rtype_list[$f_atype])
   $f_rtype_str=" AND A.student_gender='".$f_rtype_list[$f_atype]."' ";


  
  $counter=0;
  $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND course_name="'.$f_cat.'" ';
  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
  while(($row_section=mysqli_fetch_array($result_section))!=false)
  {
  $c_id=$row_section['id'];
  $ref_course_name=$row_section['course_name'];
  $full_part_time=$row_section['full_part_time'];
  $degree_name=$row_section['degree_name'];
  $degree_short_name=$row_section['degree_short_name'];
  $department_name=$row_section['department_name'];
  $department_short_name=$row_section['department_short_name'];
  $year_of_start=$row_section['year_of_start'];
  $course_duration=$row_section['course_duration'];
  $semester_per_year=$row_section['semester_per_year'];
  $degree_name=stripslashes($degree_name);
  $course_duration=stripslashes($course_duration);
  $department_name=stripslashes($department_name);
  $full_part_time=stripslashes($full_part_time);
  $academic_year_ref=$academic_year_array[$ref_course_name]['regular'];
  
  if(trim($department_name))$department_name=' - '.$department_name;
   for($f_ayear=1;$f_ayear<=$course_duration;$f_ayear++)
   {
      $class_name=$year_label_array[$f_ayear].' - '.$degree_name.$department_name;
 

  

      $sql_stu="SELECT  A.id , A.admission_no, A.course_id, A.uregister_no, A.register_no, A.student_name, A.student_initial FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND A.course_id='$c_id' AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$f_cdate') $f_rtype_str  AND B.del=1 AND B.academic_year='$academic_year_ref'  AND B.current_year='$f_ayear' ORDER BY A.student_name ASC, A.student_initial ASC";
      $result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_stu);
      while(($row_stu=mysqli_fetch_array($result_stu))!=false)
      {
      $u_sid=$row_stu[0];
      $u_admission_no=$row_stu[1];
      $u_course_id=$row_stu[2];
      $u_uregister_no=$row_stu[3];
      $u_register_no=$row_stu[4];
      $u_student_name=$row_stu[5];
      $u_student_initial=$row_stu[6]; 
      $in_time=$out_time='-';
       $tbl_name='punchtimedetails_'.date('Y',strtotime($f_cdate)).ceil(date('m',strtotime($f_cdate))/4);
       $sql_att=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, p_date  FROM $tbl_name WHERE date(p_date)='$f_cdate'
       AND tktno='$u_register_no' ORDER BY p_date ASC LIMIT 0,1"));
       $in_id=$sql_att[0];
       if($in_id)
       {
         $in_time=date('h:i a',strtotime($sql_att[1]));  
         $out_time_from=date('Y-m-d H:i:s',strtotime($sql_att[1]." + 10 minutes"));
         
         
         $sql_att=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, p_date  FROM $tbl_name WHERE date(p_date)='$f_cdate'
         AND tktno='$u_register_no' AND p_date>='".$out_time_from."' ORDER BY p_date DESC LIMIT 0,1"));
         $in_id=$sql_att[0];
         if($in_id) 
         $out_time=date('h:i a',strtotime($sql_att[1]));  
         
       
       }
       

      $field_name_list_label.="<tr>
      <td nowrap valign='top'>".(++$counter)."</td>
      <td nowrap valign='top' >".stripslashes($u_register_no)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($u_student_name)." ".stripslashes($u_student_initial)."&nbsp;</td>
      <td nowrap valign='top' >".$class_name."&nbsp;</td>
      <td nowrap valign='top'>".$in_time."</td>
      <td nowrap valign='top'>".$out_time."</td>
      </tr>";

      }
   }
    
  }
  
  $field_name_list_label.='</table>';   
}
}
else if($d_flag==13)
{
   $academic_course_name_label='Feedback Analysis';
  $f_fid=$_GET['fid']; 
  $f_cdate=$_GET['cdate'];
  $f_atype=$_GET['atype'];
  $f_cstr=$_GET['cstr'];
  $f_fid=addslashes($f_fid);
  
$sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  feedback_master WHERE id="'.$f_fid.'" ');
$row_section=mysqli_fetch_array($sql_section);
$final_feedback_id=$row_section['id'];
$final_feedback_title=$row_section['title']; 
  
  
if($final_feedback_id){
  $f_report_title='<h3>'.$final_feedback_title.'</h3>';
  $cdetails=explode('___',$f_cstr); 
  $final_course_id=$cdetails[0];
  $final_academic_year=$cdetails[1];
  $final_current_year=$cdetails[2]; 
  $final_cid_str=$f_cstr;
   
           
  $sql_section='SELECT * FROM basic_setup_course_tb WHERE  id="'.$final_course_id.'" ';
  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section); 
  $row_section=mysqli_fetch_array($result_section); 
  $course_name=$row_section['course_name']; 
  $degree_name=$row_section['degree_name'];  
  $degree_name=stripslashes($degree_name); 
  $cyear_label=convertNYear($cyear, $course_name);  
  $course_name_str=$cyear_label.' Year '.$degree_name;    
    
  $f_report_title.='<p><strong>Course:</strong> '.$course_name_str.' ';
  if($f_atype!='all')
  $f_report_title.=' | <strong>Status:</strong> '.ucwords($f_atype).' ';
  
  $f_report_title.=' | As on  <strong>'.date('d-m-Y',strtotime($f_cdate)).'</strong></p>';
  $academic_date=date('Y-m-d',strtotime($f_cdate));
  
  $field_name_list_label="
 <table cellpadding='5' cellspacing='0' class='table table-bordered'>
  <thead>
  <tr bgcolor='#CCCCCC'>
  <th width='50' nowrap align='left'>S.No.</th>
  <th width='50' nowrap align='left'>R.No.</th>
  <th width='250' nowrap align='left'>Student Name</th> 
  <th width='50' nowrap align='left'>Status</th>
  ".($f_atype!='completed'?"<th width='50' nowrap align='left'>#Pending</th>":'')."
  </tr></thead><tbody>";

  $f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.id), A.register_no, A.student_name, A.student_initial FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND A.course_id='$final_course_id' AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$academic_date')  AND B.del=1 AND B.academic_year='$final_academic_year' AND B.current_year='$final_current_year' ");
  $final_total_student=0;
  $final_student_list=array(); 
  while(($f_row_stu=mysqli_fetch_array($f_result_stu))!=false)
  { 
  $regno=$f_row_stu[1];
  $stud_name=$f_row_stu[2];
  $stud_initial=$f_row_stu[3];
  $final_student_list[$regno]=trim($stud_name.' '.$stud_initial); 
  $final_total_student++;
  }

  

  $sql_sub="SELECT A.subject_id, A.subject_name, B.id, B.subject_id, B.subject_name, B.subject_category, B.s_batch, B.department, C.id, C.staff_id FROM basic_setup_subject_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.id=B.rid INNER JOIN feedback_subject AS C ON B.id=C.subject_id WHERE A.del=1 AND A.academic_year='$final_academic_year' AND A.course_id='$final_course_id' AND A.semester_no='$final_current_year' AND B.del=1 AND C.del=1 AND C.f_id='$final_feedback_id' AND C.course_id='$final_cid_str' AND C.staff_id!='' ORDER BY B.subject_category ASC, A.subject_order ASC"; 
  $student_fill_status=array();
  $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
  $total_sub_count=0;
  while(($row_tsection=mysqli_fetch_array($result_sub))!=false)
  {
    $subject_id=$row_tsection[0];
    $subject_name=$row_tsection[1];
    $t_sid=$row_tsection[2];
    $t_subject_id=$row_tsection[3];
    $t_subject_name=$row_tsection[4];
    $t_subject_cat=$row_tsection[5];
    $t_batch=$row_tsection[6];
    $t_dept=$row_tsection[7];
    $t_fbrow=$row_tsection[8];
    $t_fbstaff=$row_tsection[9];
    
    $t_subject_id=stripslashes($t_subject_id);
    $t_subject_name=stripslashes($t_subject_name); 
    

     $final_subject_type='Practical';
     if(strtolower($t_subject_category)=='theory' || strtolower($t_subject_category)=='lecture' )
     $final_subject_type='Theory'; 
     $stype_str=strtolower($final_subject_type); 
     
    $staff_list=explode(',',$t_fbstaff); 
    foreach($staff_list as $stf_id)
    {
      $stf_id=trim($stf_id);
      if($stf_id)
      { 
        $total_sub_count++;
        $sql_rate=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT GROUP_CONCAT(student_id SEPARATOR ",")   FROM  feedback_tb WHERE  feedback_id="'.$final_feedback_id.'" AND course_id="'.$final_cid_str.'" AND  subject_id="'.$t_sid.'" AND staff_id="'.$stf_id.'" AND  del=1  '));
       
        if($sql_rate[0]){ 
          $student_id_list=explode(',',$sql_rate[0]); 
          foreach($student_id_list as $stuid)
          $student_fill_status[$stuid][$stf_id]=$stf_id; 
        }
      }
    }  
  }
    
  $counter=0;
  foreach($final_student_list as $stuid => $stuname)
  {
        $f_stasus='';
        $f_pending='';
        if(sizeof($student_fill_status[$stuid] ?? [])==$total_sub_count)
            $f_stasus='Completed';
        else 
        {
            $f_stasus='Pending';
            $f_pending=($total_sub_count-sizeof($student_fill_status[$stuid] ?? []));
        } 
       if($f_atype=='all' || $f_atype==strtolower($f_stasus))  
       {
        $field_name_list_label.="<tr>
        <td nowrap valign='top'>".(++$counter)."</td>
        <td nowrap valign='top' >".stripslashes($stuid)."&nbsp;</td>
        <td nowrap valign='top' >".stripslashes($stuname)."&nbsp;</td>
        <td nowrap valign='top' >".$f_stasus."&nbsp;</td> 
       ".($f_atype!='completed'?'<td nowrap valign="top" align="right" >'.$f_pending.'</td>':'')."
        </tr>"; 
       }
  } 
  $field_name_list_label.='</table>';
 } 
} 
else if($d_flag==14)
{
  $c_date=$_REQUEST['c_date'];
  $c_type_tmp=$_REQUEST['c_type'];
  $c_dept=$_REQUEST['dept'];
  $c_academic_year=$academic_year_array['P.G']['regular'];

  $in_tmp_list=array("in late", "in permission", "Forenoon Not Showing", "Forenoon Leave", "Forenoon Leave Approval");
  $out_tmp_list=array("Afternoon Not Showing", "Afternoon Leave", "Afternoon Leave Approval", "out late", "out permission");
  $in_leave_list=array("Forenoon Not Showing", "Forenoon Leave", "Forenoon Leave Approval");
  $out_leave_list=array("Afternoon Not Showing", "Afternoon Leave", "Afternoon Leave Approval");

  $c_type=$c_type_tmp;
  if(in_array($c_type_tmp,$in_tmp_list)==true)
  $c_type='in';
  if(in_array($c_type_tmp,$out_tmp_list)==true)
  $c_type='out';

  $comments_column=0;
  if(in_array($c_type_tmp,$in_leave_list)==true || in_array($c_type_tmp,$out_leave_list)==true)
  $comments_column=1;



  $academic_course_name_label='P.G Attendance';
  if($c_date && $c_type)
  {

  $current_date=date('Y-m-d',$c_date);
  $period_day=date('l',strtotime($current_date));
      
  $department_array=array();
  $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Department"  AND del!=0 ORDER BY category_order ASC');
  while(($row_section=mysqli_fetch_array($sql_section))!=false)
  {
    $a_id=$row_section['id']; 
    $category_name=$row_section['category_name'];
    $category_sname=$row_section['category_sname'];  
    $department_array[$a_id]['name']=$category_name;
    $department_array[$a_id]['sname']=$category_sname;
       
  }
      
  

  $f_report_title.='<p>Course:   <strong>P.G </strong></p>
  <p>Date & IN/OUT:   <strong>'.date('d-m-Y',($c_date)).' | '.($c_type_tmp=='all'?'In & Out':ucwords($c_type_tmp)).'</strong></p>';





  $sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, machine_id, room_name from  rooms_tb where del=1");
  $machine_array=array();
  $room_array=array();
  while(($row_room=mysqli_fetch_array($sql_query))!=false)
  {
    $room_id=$row_room[0];
    $machine_id=$row_room[1];
    $room_name=$row_room[2];
    $room_array[$room_id]=$room_name;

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

  $batch_color_array=array();
  $sql_bclr=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  batch_color_tb WHERE  del=1');
  while(($row_bclr=mysqli_fetch_array($sql_bclr))!=false)
  {
   $b_no=$row_bclr['batch_no'];
   $bback_color=$row_bclr['back_color'];
   $bfore_color=$row_bclr['fore_color'];
   $batch_color_array[$b_no]=" style='background:#$bback_color; color:#$bfore_color;'";
  }

  $sql_cat='SELECT * FROM basic_setup_stuatt WHERE id="1" ';
  $late_permission = mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat));

  $l_permission_time=t_to_m($late_permission['permission_time']);
  $l_late_time=t_to_m($late_permission['late_time']);
  $l_sat_time=$late_permission['sat_time'];


  $student_name_list=array();
  $student_attendance_list=array();
  $student_attendance_lp=array();
  $reg_search_str=array();
  if($c_dept && is_numeric($c_dept)) 
  $c_dept_str=' and course_department="'.$c_dept.'" '; 
  else{
  $c_dept_tmp=pgAuthentication('course_department'); 
  $c_dept_str=$c_dept_tmp[2];
  }

  
   

  $sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM basic_setup_course_tb WHERE  del=1 AND course_name="P.G" '.$c_dept_str.'  ORDER BY degree_name ASC');
  $total_intern_student=0;
  $total_intern_in=0;
  $total_intern_out=0;
  while(($row_section=mysqli_fetch_array($sql_query))!=false)
  {
    $p_c_id=$row_section['id'];
    $p_ref_course_name=$row_section['course_name'];
    $p_full_part_time=$row_section['full_part_time'];
    $p_degree_name=$row_section['degree_name'];
    $p_degree_short_name=$row_section['degree_short_name'];
    $p_department_name=$row_section['department_name'];
    $p_department_short_name=$row_section['department_short_name'];
    $p_year_of_start=$row_section['year_of_start'];
    $p_course_duration=$row_section['course_duration'];
    $p_semester_per_year=$row_section['semester_per_year'];
    $i_department=$row_section['course_department'];
    $p_degree_name=stripslashes($p_degree_name);
    $p_course_duration=stripslashes($p_course_duration);
    $p_department_name=stripslashes($p_department_name);
    $p_full_part_time=stripslashes($p_full_part_time);
      $i_academic_type=$i_department;
  for($cx=1;$cx<=$p_course_duration;$cx++){
      
      
      
    $sql_hr=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT from_time, to_time, room_no  FROM student_pgatt_time WHERE del=1  AND  course_id='$p_c_id' AND  academic_year='$c_academic_year' AND  current_year='$cx' AND  academic_type='regular' AND  days='$period_day' AND  from_date<='$current_date' AND to_date>='$current_date' GROUP BY att_group ORDER BY att_group ASC");
 
    if(mysqli_num_rows($sql_hr)>0)
    { 
    $row_hr=mysqli_fetch_array($sql_hr);
    $i_from_time=$row_hr[0];
    $i_to_time=$row_hr[1];
    $i_room_no=$row_hr[2];
                  
       
 
    $machine_id=$machine_array[$i_room_no];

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


    $sql_stu=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT count(A.id), GROUP_CONCAT( A.register_no SEPARATOR ',') FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND A.course_id='$p_c_id' AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$current_date')  AND B.del=1 AND B.academic_year='$c_academic_year' AND B.current_year='$cx' "));
    $student_regno=$sql_stu[1]; 
   // echo $i_course_id.':Y '.$c_academic_year.':c: '.$i_current_year.' a:'.$i_academic_type.' b: '.$i_batch_no.' r: '.$student_regno.'<br>';
    if($student_regno && $machine_id)
    {
    $student_regno_list=explode(',',$student_regno);
    $reg_no_tmp=implode("' OR tktno='",$student_regno_list);
    if(trim(str_replace("' OR tktno='",'',$reg_no_tmp)))
    $reg_no_list=" AND (tktno='$reg_no_tmp') ";
    $total_intern_student+=sizeof($student_regno_list);

    $reg_search_str['all'][$c_academic_year][$cx][$i_academic_type]=$student_regno;
    $reg_search_str['dept'][$c_academic_year][$cx][$i_academic_type]=$i_department;
    $tbl_name='punchtimedetails_'.date('Y',strtotime($current_date)).ceil(date('m',strtotime($current_date))/4);
        
    if($c_type=='in' || $c_type=='all')
    {
    $sql_in=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT tktno, p_date  FROM $tbl_name WHERE DATE(p_date)='$current_date' AND p_date<='$intern_in_from' $machine_id $reg_no_list ORDER BY p_date ASC");

    while(($row_att=mysqli_fetch_array($sql_in))!=false)
    {
      $f_regno=$row_att[0];
      $p_date=$row_att[1];
      if($student_attendance_list[$f_regno]['in']=='')
      {
        $student_attendance_list[$f_regno]['in']=$p_date;
        $tdate=strtotime($p_date);
        if($tdate<=$f_present_time)
        $student_attendance_lp['mp'][]=$f_regno;
        else if($tdate<=$f_late_time)
        $student_attendance_lp['mla'][]=$f_regno;
        else if($tdate<=$f_permission_time)
        $student_attendance_lp['mpe'][]=$f_regno;
        $reg_search_str['in'][$c_academic_year][$cx][$i_academic_type].=" '".$f_regno."', ";
      }
    }

    }
    if($c_type=='out' || $c_type=='all')
    {
    $sql_out=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT tktno, p_date  FROM $tbl_name WHERE DATE(p_date)='$current_date' AND p_date>='$intern_in_to' $machine_id $reg_no_list ORDER BY p_date ASC");



    while(($row_att=mysqli_fetch_array($sql_out))!=false)
    {
      $f_regno=$row_att[0];
      $p_date=$row_att[1];

      if($student_attendance_list[$f_regno]['out']=='')
      {
        $student_attendance_list[$f_regno]['out']=$p_date;
        $tdate=strtotime($p_date);
        if($tdate>=$t_present_time)
        $student_attendance_lp['ep'][]=$f_regno;
        else if($tdate>=$t_late_time)
        $student_attendance_lp['ela'][]=$f_regno;
        else if($tdate>=$t_permission_time)
        $student_attendance_lp['epe'][]=$f_regno;
        $reg_search_str['out'][$c_academic_year][$i_batch_no][$i_academic_type].=" '".$f_regno."', ";
      }

    }
    }
    }
    }
  }
  } 
  if($c_type)
  {
  
  $search_reg_no_str='';
  $order_by_reg_no_str='';
  $stu_batch_array=array();
  foreach($reg_search_str['all'] as $a_year => $_year_no)
  {

  foreach($reg_search_str['all'][$a_year] as $batch_no => $stu_reg_no1)
  {
  foreach($reg_search_str['all'][$a_year][$batch_no] as $a_type => $stu_reg_no)
  {
      $student_regno_list=explode(',',$stu_reg_no);
      $order_by_reg_no_str.=$reg_search_str['in'][$a_year][$batch_no][$a_type];
      $order_by_reg_no_str.=$reg_search_str['out'][$a_year][$batch_no][$a_type];
      $department_id=$reg_search_str['dept'][$a_year][$batch_no][$a_type];
      foreach($student_regno_list as $rno)
      {
        $rno=trim($rno);
        if($rno)
        {
          if(($c_type_tmp=='in late' && in_array($rno,$student_attendance_lp['mla'])==true) ||
          ($c_type_tmp=='in permission' && in_array($rno,$student_attendance_lp['mpe'])==true) ||
          ($c_type_tmp=='out late' && in_array($rno,$student_attendance_lp['ela'])==true) ||
          ($c_type_tmp=='out permission' && in_array($rno,$student_attendance_lp['epe'])==true) ||
          $c_type_tmp=='in' || $c_type_tmp=='out' || $c_type_tmp=='all' ||
          (in_array($c_type_tmp,$in_leave_list)==true && $student_attendance_list[$rno]['in']=='') ||
          (in_array($c_type_tmp,$out_leave_list)==true && $student_attendance_list[$rno]['out']==''))
          {
          $search_reg_no_str.=" A.register_no='$rno' OR";
          $order_by_reg_no_str.=" '".$rno."', ";

          $student_attendance_list[$rno]['depart']=$department_id;
          $student_attendance_list[$rno]['batch']=$batch_no;
          }
        }
      }
  }
  }
  }

    if($search_reg_no_str)
    $search_reg_no_str=" AND ( ".substr($search_reg_no_str,0,-2)." ) ";
   $batch_name_array=array(1 => "I year", 2=> "II Year", 3 => "III Year");
    

  if($order_by_reg_no_str)
  $order_by_reg_no_str="ORDER BY FIELD(A.register_no, ".substr($order_by_reg_no_str,0,-2)."  ) ASC ";
       
  $f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.register_no, A.student_name, A.student_initial, A.id, B.academic_type FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.register_no=B.register_no WHERE A.del=1 AND B.del=1 AND B.academic_year='$c_academic_year'  $search_reg_no_str $order_by_reg_no_str"); 
  $counter=0;
  while(($row_stu=mysqli_fetch_array($f_result_stu))!=false)
  {
  $student_regno=$row_stu[0];
  $student_name=$row_stu[1];
  $student_initial=$row_stu[2];
  $st_id=$row_stu[3];
  $student_atype=$row_stu[4];
  
  
  
  $dept=$student_attendance_list[$student_regno]['depart'];
  $sin=$student_attendance_list[$student_regno]['in'];
  $sout=$student_attendance_list[$student_regno]['out'];
  $sbatch=$student_attendance_list[$student_regno]['batch'];
  $in_status=$out_status='No FP';
  if(in_array($student_regno,$student_attendance_lp['mp'])==true)
  $in_status='';
  else if(in_array($student_regno,$student_attendance_lp['mla'])==true)
  $in_status=' (late)';
  else if(in_array($student_regno,$student_attendance_lp['mpe'])==true)
  $in_status=' (permission)';
  if(in_array($student_regno,$student_attendance_lp['ep'])==true)
  $out_status='';
  else if(in_array($student_regno,$student_attendance_lp['ela'])==true)
  $out_status=' (late)';
  else if(in_array($student_regno,$student_attendance_lp['epe'])==true)
  $out_status=' (permission)';


  $fp_comments='';
  $io_time=1;
  if($comments_column==1)
  {
  $io_time=0;
  $in_status=$out_status='No FP';
  if($c_type=='in' && $c_type_tmp=='Forenoon Not Showing')
  $io_time=1;
  else if($c_type=='out' && $c_type_tmp=='Afternoon Not Showing')
  $io_time=1;
  if($c_type=='in'){
    $row_l=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.status, A.id, A.r_att, A.m_att, B.leave_type, B.comments FROM stu_leave_request_more AS A INNER JOIN stu_leave_request AS B ON A.request_id=B.id WHERE A.del=1 AND A.req_date='$current_date' AND A.student_id='$st_id' AND (A.r_session='fullday' OR A.r_session='forenoon') AND A.status<=1 AND B.del=1"));
    if($row_l[1])
    {
    $in_status='LR Taken';
    if($row_l[0]==1)
    $in_status='LR Approved';
    $r_att=$row_l[2];
    $m_att=$row_l[3];
    $fp_comments=$row_l[4].' | '.(($r_att==$m_att)? $r_att : '<del>'.$r_att.'</del> '.$m_att);


    if($c_type_tmp=='Forenoon Leave')
    $io_time=1;
    else if($row_l[0]==1 && $c_type_tmp=='Forenoon Leave Approval')
    $io_time=1;
    }

  }
  else if($c_type=='out'){
    $row_l=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.status, A.id, A.r_att, A.m_att, B.leave_type, B.comments FROM stu_leave_request_more AS A INNER JOIN stu_leave_request AS B ON A.request_id=B.id WHERE A.del=1 AND A.req_date='$current_date' AND A.student_id='$st_id' AND (A.r_session='fullday' OR A.r_session='afternoon') AND A.status<=1 AND B.del=1"));
    if($row_l[1])
    {
    $out_status='LR Taken';
    if($row_l[0]==1)
    $out_status='LR Approved';
    $r_att=$row_l[2];
    $m_att=$row_l[3];
    $fp_comments=$row_l[4].' | '.(($r_att==$m_att)? $r_att : '<del>'.$r_att.'</del> '.$m_att);
    if($c_type_tmp=='Afternoon Leave')
    $io_time=1;
    else if($row_l[0]==1 && $c_type_tmp=='Afternoon Leave Approval')
    $io_time=1;
    }
  }
  }


if($io_time==1)
{
  $field_name_list_label.="<tr $batch_color_array[$sbatch]>
  <td nowrap valign='top'>".(++$counter)."</td>
  <td nowrap valign='top' >".stripslashes($student_regno)."&nbsp;</td>
  <td nowrap valign='top' >".stripslashes($student_name.' '.$student_initial)."&nbsp;</td> 
  <td nowrap valign='top' >".stripslashes($batch_name_array[$sbatch])."&nbsp;</td>";
  if($c_dept=='' || !is_numeric($c_dept))
  $field_name_list_label.="
  <td nowrap valign='top' >".stripslashes($department_array[$dept]['sname'])."&nbsp;</td>";
  if($c_type=='in' || $c_type=='all')
  $field_name_list_label.="<td nowrap valign='top' >".($sin?date('h:i:s a',strtotime($sin)):'').$in_status."&nbsp;</td>";
  if($c_type=='out' || $c_type=='all')
  $field_name_list_label.="<td nowrap valign='top' >".($sout?date('h:i:s a',strtotime($sout)):'').$out_status."&nbsp;</td>";
  if($comments_column==1)
  $field_name_list_label.="<td nowrap valign='top' >".$fp_comments."&nbsp;</td>";
  $field_name_list_label.="</tr>";
}
  }
  }
  if($c_dept && is_numeric($c_dept))
  {
    $f_report_title.='<p>Department:   <strong>'.$department_array[$c_dept]['name'].'</strong></p>';
  }


if($field_name_list_label)
{
$field_name_list_label1="
<table cellpadding='5' cellspacing='0' class='table table-bordered'>
<thead>
<tr bgcolor='#CCCCCC'>
<th width='50' nowrap height='30' align='left'>S.No.</th>
<th width='50' nowrap height='30' align='left'>R.No.</th>
<th width='250' nowrap height='30' align='left'>Name</th> 
<th width='50' nowrap height='30' align='left'>Batch</th>";
if($c_dept=='' || !is_numeric($c_dept))
$field_name_list_label1.="
<th width='120' nowrap height='30' align='left'>Department</th>";
if($c_type=='in' || $c_type=='all')
$field_name_list_label1.="<th width='80' nowrap height='30' align='left'>In</th>";
if($c_type=='out' || $c_type=='all')
$field_name_list_label1.="<th width='80' nowrap height='30' align='left'>OUT</th>";
if($comments_column==1)
$field_name_list_label1.="<th width='150' nowrap height='30' align='left'>Comments</th>";

$field_name_list_label=$field_name_list_label1."
</tr></thead><tbody>".$field_name_list_label."</tbody></table>";
}


}
}
/*else if($flag==14)
{

  $academic_course_name_label='PG Attendance';
  $cdate=$_REQUEST['cdate'];
  $atype=$_REQUEST['atype'];
  if($cdate && $atype){

     $f_report_title.='
     <p><strong>PG Attendance</strong></p>
     <p>Date & IN/OUT:   <strong>'.date('d-m-Y',($cdate)).' | '.($atype=='all'?'In & Out':ucwords($atype)).'</strong></p>';


  $current_date=date('Y-m-d',$cdate); 
  $period_day=date('l',strtotime($current_date));
  $period_day_string=' AND (p_days="'.$period_day.'" OR p_days LIKE "'.$period_day.',%" OR p_days LIKE "%,'.$period_day.'" OR p_days LIKE "%,'.$period_day.',%")'; 
  $sql_period=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT DISTINCT(period_no), course_name, academic_year, academic_type, from_time, to_time FROM  period_set_up WHERE del!=0 AND period_no!="Break" '.$period_day_string.' ORDER BY  period_no+0 ASC'); 
  $session_details=array();
  $period_details=array();
  while(($row_period=mysqli_fetch_array($sql_period))!=false)
  {
  $period_no=$row_period[0];
  $course_name=$row_period[1];
  $academic_year=$row_period[2];
  $academic_type=$row_period[3];
  $from_time=$row_period[4];
  $to_time=$row_period[5];

  $session_details[$course_name][$academic_year][$academic_type][$period_no]['from']=$from_time;
  $session_details[$course_name][$academic_year][$academic_type][$period_no]['to']=$to_time;
  $period_details[$period_no]=$period_no;
  }
  $total_present_details=array();

  $sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, machine_id, room_name from  rooms_tb where del=1");
  $machine_array=array();
  $room_array=array();
  while(($row_room=mysqli_fetch_array($sql_query))!=false)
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

   $student_authetication_str=studAuthentication('B.department');

   $c_counter=0;
   $year_label_array=array('I','II','III','IV','V','VI','VII','VIII');
   $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND course_name="P.G"  ORDER BY degree_name ASC';
   $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
   $final_att_counter=0;
   $pg_details_comb=array();
   $pg_max_prd=0;
    $f_student_list=array();
   while(($row_section=mysqli_fetch_array($result_section))!=false)
   {
        $c_id=$row_section['id'];
        $ref_course_name=$row_section['course_name'];
        $full_part_time=$row_section['full_part_time'];
        $degree_name=$row_section['degree_name'];
        $degree_short_name=$row_section['degree_short_name'];
        $department_name=$row_section['department_name'];
        $department_short_name=$row_section['department_short_name'];
        $year_of_start=$row_section['year_of_start'];
        $course_duration=$row_section['course_duration'];
         $semester_per_year=$row_section['semester_per_year'];
        $degree_name=stripslashes($degree_name);
        $course_duration=stripslashes($course_duration);
        $department_name=stripslashes($department_name);
        $full_part_time=stripslashes($full_part_time);


        if(trim($department_short_name)!='' && trim($department_short_name)!='-')
        $department_short_name=' - '.$department_short_name;
        else
        $department_short_name='';
        $academic_year_ref=$academic_year_array[$ref_course_name]['regular']; 


       
        for($cx=1;$cx<=$course_duration;$cx++)
        {
          $reg_no_list=array();
          $reg_no_count=array();
          $student_name_list=array();
          $f_degree_name=convertNYear($cx, $ref_course_name).' '.$degree_name.$department_short_name;
        
          $f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.register_no), A.student_name, A.student_initial, B.academic_type FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND A.course_id='$c_id' AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$current_date')  AND B.del=1 AND B.academic_year='$academic_year_ref' AND B.current_year='$cx' ");
          $stu_count=0;
          $reg_no_tmp='';
          while(($row_stu=mysqli_fetch_array($f_result_stu))!=false)
          {
            $student_regno=$row_stu[0];
            $student_name=$row_stu[1];
            $student_initial=$row_stu[2];
            $actype=$row_stu[3];
            $stu_count++;
            $reg_no_tmp.=" tktno='$student_regno' OR";
            $student_name_list['all'][$student_regno]=trim($student_name.' '.$student_initial); 

            $f_student_list[$cx][$student_regno]['name']=trim($student_name.' '.$student_initial); 
            $f_student_list[$cx][$student_regno]['class']=$f_degree_name; 
           
          } 
          if($reg_no_tmp)
          {
            $reg_no_list['all']=" AND (".substr($reg_no_tmp,0,-3).") "; 
            $reg_no_count['all']=$stu_count;
          }

          $sql_batch='SELECT * FROM basic_subject_batch_tb WHERE course_id="'.$c_id.'" AND academic_year="'.$academic_year_ref.'" AND current_year="'.$cx.'" AND academic_type="Regular" AND del=1';
          $result_batch=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_batch);
          while(($row_batch=mysqli_fetch_array($result_batch))!=false)
          {
            $roll_no=$row_batch['roll_no'];
            $batch_no=$row_batch['batch_no'];
            if($roll_no)
            {
            $student_regno_list=explode(',',$roll_no);
            $reg_no_tmp=implode("' OR tktno='",$student_regno_list);
            if(trim(str_replace("' OR tktno='",'',$reg_no_tmp)))
            $reg_no_list[$batch_no]=" AND (tktno='$reg_no_tmp') ";
             
            $bcount=0;
            foreach($student_regno_list as $rgno)
            {
              if($student_name_list[$rgno])
              { 
                $student_name_list['batch'][$batch_no][$rgno]=$student_name_list['all'][$rgno];
                $bcount++;
              }
            }
            $reg_no_count[$batch_no]=$bcount;
            }

          }
      
            
          $allocated_periods=array();
          foreach($period_details as $period)
          {

            $sql_tsub="SELECT A.id, A.subject_id, A.batch_no, A.staff_id, B.room_no, B.subject_id, B.subject_name, B.s_batch, B.subject_category, B.department FROM timetable_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.subject_id=B.id WHERE A.del=1 AND A.course_id='$c_id' AND A.academic_year='$academic_year_ref' AND A.current_year='$cx' AND A.academic_type='Regular' AND A.t_day='$period_day' AND A.period='$period' AND (A.from_date<='$current_date' AND (A.to_date>='$current_date' OR A.to_date='0000-00-00' )) AND B.del=1 $student_authetication_str ORDER BY A.id ASC";
            $result_tsub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_tsub);
            $total_attended=array();
            $total_stu_count=array();
            if(mysqli_num_rows($result_tsub)>0)
            { 
            while(($row_tt=mysqli_fetch_array($result_tsub))!=false)
            {
              $tt_id=$row_tt[0];
              $tt_subid=$row_tt[1];
              $tt_batch_temp=$row_tt[2];
              $tt_staff_id=$row_tt[3];
              $tt_room_no=$row_tt[4];
              $tt_subject_id=$row_tt[5];
              $tt_subject_name=$row_tt[6];
              $tt_subject_batch=$row_tt[7];

              $from_time=$current_date.' '.$session_details[$ref_course_name][$cx]['Regular'][$period]['from'];
              $to_time=$current_date.' '.$session_details[$ref_course_name][$cx]['Regular'][$period]['to'];
              $from_time=date('Y-m-d H:i:s',strtotime($from_time." -10 minutes"));
              $tt_batch_no_list=explode(',',$tt_batch_temp);
              foreach($tt_batch_no_list as $tt_batch_no){
            //  $btch_info.=$period.':'.$from_time.' '.$to_time.'<br>';
              $reg_search_str=$reg_no_list['all'];
              if($tt_subject_batch==1)
              {  
                $reg_search_str=$reg_no_list[$tt_batch_no]; 
                $total_stu_count=arrayMerge($total_stu_count, $student_name_list['batch'][$tt_batch_no]); 
              }
              else
              {
                $total_stu_count=$student_name_list['all'];
              }
              $machine_id=$machine_array[$tt_room_no];
              if(in_array($reg_search_str,$allocated_periods[$period])==false)
              {
              $allocated_periods[$period][]=$reg_search_str;
              if($machine_id)
              {
              $tbl_name='punchtimedetails_'.date('Y',strtotime($from_time)).ceil(date('m',strtotime($from_time))/4);
     
               $sql_attended=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(tktno), p_date FROM $tbl_name WHERE date(p_date)='$current_date' AND p_date>='$from_time' AND p_date<='$to_time' $machine_id $reg_search_str ORDER BY p_date ASC"); 
               while(($row_attended=mysqli_fetch_array($sql_attended))!=false) { 
                 $att_regno=$row_attended[0];
                 if($total_attended[$att_regno]=='')
                 $total_attended[$att_regno]=date('h:i a',strtotime($row_attended[1]));
               }
               
              }
              
              }
//echo $period."<br>SELECT DISTINCT(tktno)  FROM $tbl_name WHERE  p_date>='$from_time' AND p_date<='$to_time' $machine_id $reg_search_str <br>";
              }



            }
          }

         
          
              $pg_details_comb[$cx]['p'][$period]=arrayMerge($pg_details_comb[$cx]['p'][$period],$total_attended); 
              $pg_details_comb[$cx]['ptot'][$period]=arrayMerge($pg_details_comb[$cx]['ptot'][$period],$total_stu_count);
       

            
              
            if($pg_max_prd<$period)
            $pg_max_prd=$period;

          } 
        }
 

   }

   
   $pg_attendance_details=array(); 
   foreach($pg_details_comb as $pg_year => $pg_details)
   { 
      $pg_in=array();
      $pg_out=array();
      $pg_tot=array();
      $pcount=0;
      for($p=1;$p<=$pg_max_prd;$p++)
      {
        $tatt=$pg_details['p'][$p];

        if(sizeof($pg_tot??[])==0) 
          $pg_in=arrayMerge($pg_in,$tatt); 
        else
          $pg_out=arrayMerge($pg_out,$tatt);  

        if(sizeof($pg_details['ptot'][$p] ?? [])>sizeof($pg_tot ?? []))
        $pg_tot=$pg_details['ptot'][$p];
         
        $pcount++;
        if($pcount==2)break; 
      } 
      $pg_attendance_details['tot']=arrayMerge($pg_tot,$pg_attendance_details['tot']);
      $pg_attendance_details['in']=arrayMerge($pg_in,$pg_attendance_details['in']);
      $pg_attendance_details['out']=arrayMerge($pg_out,$pg_attendance_details['out']); 
    }

$field_name_list_label='';
$counter=0;
  if(sizeof($f_student_list??[])>0)
  {
    krsort($f_student_list);
    foreach($f_student_list as $c_year => $c_student_list)
    {
      ksort($c_student_list);
      foreach($c_student_list as $s_id => $s_details)
      {
        $itime=$pg_attendance_details['in'][$s_id];
        $otime=$pg_attendance_details['out'][$s_id];
        if($pg_attendance_details['tot'][$s_id] && (($atype=='all' && ($itime || $otime)) || ($atype=='in' &&  $itime)  || ($atype=='out' &&  $otime)))
        {
           $field_name_list_label.="<tr>
            <td nowrap valign='top'>".(++$counter)."</td>
            <td nowrap valign='top' >".($s_id)."&nbsp;</td>
            <td nowrap valign='top' >".($s_details['name'])."&nbsp;</td>
            <td nowrap valign='top' >".($s_details['class'])."&nbsp;</td>";

            if($atype=='in' || $atype=='all')
            $field_name_list_label.="<td nowrap valign='top' >".($itime?$itime:'No FP')."&nbsp;</td>";
            if($atype=='out' || $atype=='all')
            $field_name_list_label.="<td nowrap valign='top' >".($otime?$otime:'No FP')."&nbsp;</td>";  

            $field_name_list_label.="</tr>";
        }
        else
        {
          $itime=$otime='';
        }
      }
      foreach($c_student_list as $s_id => $s_details)
      {
        $itime=$pg_attendance_details['in'][$s_id];
        $otime=$pg_attendance_details['out'][$s_id];
        if($pg_attendance_details['tot'][$s_id] && !(($atype=='all' && ($itime || $otime)) || ($atype=='in' &&  $itime)  || ($atype=='out' &&  $otime)))
        {
           $field_name_list_label.="<tr>
            <td nowrap valign='top'>".(++$counter)."</td>
            <td nowrap valign='top' >".($s_id)."&nbsp;</td>
            <td nowrap valign='top' >".($s_details['name'])."&nbsp;</td>
            <td nowrap valign='top' >".($s_details['class'])."&nbsp;</td>";

            if($atype=='in' || $atype=='all')
            $field_name_list_label.="<td nowrap valign='top' >".($itime?$itime:'No FP')."&nbsp;</td>";
            if($atype=='out' || $atype=='all')
            $field_name_list_label.="<td nowrap valign='top' >".($otime?$otime:'No FP')."&nbsp;</td>";  

            $field_name_list_label.="</tr>";
        }
      }

    }
  }


if($field_name_list_label)
{
$field_name_list_label1="
<table cellpadding='5' cellspacing='0' class='table table-bordered'>
<thead>
<tr bgcolor='#CCCCCC'>
<th width='50' nowrap height='30' align='left'>S.No.</th>
<th width='50' nowrap height='30' align='left'>R.No.</th>
<th width='250' nowrap height='30' align='left'>Name</th>
<th width='250' nowrap height='30' align='left'>Course</th>";
if($atype=='in' || $atype=='all')
$field_name_list_label1.="<th width='80' nowrap height='30' align='left'>IN</th>";
if($atype=='out' || $atype=='all')
$field_name_list_label1.="<th width='80' nowrap height='30' align='left'>OUT</th>"; 

$field_name_list_label=$field_name_list_label1."
</tr></thead><tbody>".$field_name_list_label."</tbody></table>";
}




 }
}*/



function t_to_m($time)
{
  $time_array=explode(':',$time);
  return (($time_array[0]*60)+$time_array[1])+0;
}


function staffAuthentication($opt='')
{
 
  $a_username=$_SESSION['empusername_login'];
  $sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.dept_staff FROM  dept_authentication AS A INNER JOIN web_account_setup AS B ON A.user_id=B.id WHERE A.del=1 AND B.del=1 AND B.member_id="'.$a_username.'" '));
  $sql_staff_list=explode(',', $sql_desig[0]);
  $staff_id_search_str='';
  foreach($sql_staff_list as $a_sid)
  {
    $a_sid=trim($a_sid);
    if($a_sid){
      $staff_id_search_str.=' '.$opt.'id="'.$a_sid.'" OR';
    }
  }
  if($staff_id_search_str)
    $staff_id_search_str=' AND ('.substr($staff_id_search_str,0,-2).') ';
  return $staff_id_search_str;
}

function internAuthentication($preTxt)
{
  $staff_id_search_str='';
  if($preTxt){
  $a_username=$_SESSION['empusername_login'];
  $sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.dept_intern FROM  dept_authentication AS A INNER JOIN web_account_setup AS B ON A.user_id=B.id WHERE A.del=1 AND B.del=1 AND B.member_id="'.$a_username.'" '));
  $sql_staff_list=explode(',', $sql_desig[0]);
  foreach($sql_staff_list as $a_sid)
  {
    $a_sid=trim($a_sid);
    if($a_sid){
      $staff_id_search_str.=' '.$preTxt.'="'.$a_sid.'" OR';
    }
  }
  if($staff_id_search_str)
    $staff_id_search_str=' AND ('.substr($staff_id_search_str,0,-2).') ';
  }
  return $staff_id_search_str;
}

function pgAuthentication($preTxt)
{
  $staff_id_search_str='';
  
  $a_username=$_SESSION['empusername_login'];
  $sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.dept_pg FROM  dept_authentication AS A INNER JOIN web_account_setup AS B ON A.user_id=B.id WHERE A.del=1 AND B.del=1 AND B.member_id="'.$a_username.'" '));
  $sql_staff_list=explode(',', $sql_desig[0]);
    
   $staff_id_search_str='';
  if($preTxt){ 
    foreach($sql_staff_list as $a_sid)
  {
    $a_sid=trim($a_sid);
    if($a_sid){
      $staff_id_search_str.=' '.$preTxt.'="'.$a_sid.'" OR';
    }
  }
  if($staff_id_search_str)
    $staff_id_search_str=' AND ('.substr($staff_id_search_str,0,-2).') ';
  }
 
   
  return array($sql_desig[0], $sql_staff_list, $staff_id_search_str);
}

function studAuthentication($preTxt)
{
  $staff_id_search_str='';
  if($preTxt){
  $a_username=$_SESSION['empusername_login'];
  $sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.dept_student FROM  dept_authentication AS A INNER JOIN web_account_setup AS B ON A.user_id=B.id WHERE A.del=1 AND B.del=1 AND B.member_id="'.$a_username.'" '));
  $sql_staff_list=explode(',', $sql_desig[0]);
  foreach($sql_staff_list as $a_sid)
  {
    $a_sid=trim($a_sid);
    if($a_sid){
      $staff_id_search_str.=' '.$preTxt.'="'.$a_sid.'" OR '.$preTxt.' LIKE "'.$a_sid.',%" OR '.$preTxt.' LIKE "%,'.$a_sid.'" OR '.$preTxt.' LIKE "%,'.$a_sid.',%" OR';
    }
  }
  if($staff_id_search_str)
    $staff_id_search_str=' AND ('.substr($staff_id_search_str,0,-2).') ';
  }
  return $staff_id_search_str;
}

function arrayMerge($arr1, $arr2)
{
  $result_arr=array();
  foreach($arr1 as $key => $value)
    $result_arr[$key]=$value;
  foreach($arr2 as $key => $value)
    $result_arr[$key]=$value;
  return $result_arr;
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
<title>Student Report</title>
 <link href="css/style_print.css?v=<?PHP echo date('dmyH;is'); ?>" rel="stylesheet"> 
<style>
h1, h2, h3, h4, h5, h6, p {margin: 5px 0px; }
#printHeaderpanel, .header_table{ width:850px; }
<?PHP if($d_flag==8) echo '@media print{ table tbody tr { background:none!important; } table tr td{ background:none; color:#333; } }'; ?>
</style>
</head>
<body   style="padding-left:50px;">
<div style="width:850px; margin:20px 10px 20px 30px;">
<?PHP 

$att_header=array();
$att_header[0]='';
$att_header[1]='';
$print_setup=array();
$header_text1=callPrintHeader($att_header,$print_setup,'large','pass');
echo $header_text1[0]; 
          
          
          /*
$sql_c_academic='SELECT * FROM basic_banner_tb WHERE del=1 AND id=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$banner_image=$row_c_academic['banner_image'];
if($banner_image)
{
$i_logo_link="<img src='img/global_images/$banner_image'  width='500' height='100'  />";
}

?>
<table class="header_table" height="96" border="0" cellpadding="0" cellspacing="0" width="100%" >
    <tbody><tr>
      <td height="95" align="center" valign="middle" width="70%">
    <?PHP echo $i_logo_link ?>
        </td>
      <td nowrap="" valign="top" width="30%"><div class="promote_card">
        <?PHP echo $academic_course_name_label ?>
          <?PHP if($academic_year_ref)
          echo "<br><span class='note_content'>Academic Year:  ".$academic_year_ref.'</span>';  ?>


      </div></td>
    </tr>
  </tbody></table>
   <?PHP*/ echo stripslashes($f_report_title) ?>
  <?PHP

 echo $field_name_list_label; ?>
</div>
</body>
</html>
