<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
$a_username=$_SESSION['empusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
date_default_timezone_set('Asia/Kolkata');
include('widget.php');

$flag=$_REQUEST['flag'];
$c_flag=$_REQUEST['c'];
$cRefresh=$_REQUEST['cRefresh'];
define('CACHE_REFRESH',$cRefresh+0);
$final_result[0]=0;
$counter=0;
if($flag==1)
{

  $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
  $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
  $row_c_academic=mysqli_fetch_array($result_c_academic);
  $academic_year_ref['U.G']['regular']=$row_c_academic['ug_academic_year'];
  $academic_year_ref['U.G']['additional']=$row_c_academic['uga_academic_year'];
  $academic_year_ref['P.G']['regular']=$row_c_academic['pg_academic_year'];
  $w_list_tmp=$_REQUEST['w'];
  $r_date=$_REQUEST['d'];
  if($c_flag==1)
  {
    $academic_time=$_REQUEST['t'];
    if($academic_time=='')
    $academic_time=date('H:i');
    $academic_date=date('Y-m-d',strtotime($r_date));
  }
  else
  {
    $academic_date=date('Y-m-d',$r_date);
    $academic_time=date('H:i');
  }
  $w_list=explode(',',$w_list_tmp);
  $student_info=array();
  $student_att=array();
  $staff_att=array();
  $student_hostel=array();
  foreach($w_list as $w_name)
  {
    if(($w_name=='staff_attendance' || $w_name=='staff_attendance_incampus' || $w_name=='staff_leave_absent') && sizeof($staff_att)==0)
      $staff_att=staff_attendance($academic_date);
    else if(($w_name=='ug_attendance' || $w_name=='ug_attendance_add' || $w_name=='pg_attendance' || $w_name=='internship_attendance'  || $w_name=='internship_attendance_batch' || $w_name=='internship_leave_absent' || $w_name=='internship_permission'  || $w_name=='pg_attendance_dept' || $w_name=='pg_leave_absent' || $w_name=='pg_permission') && sizeof($student_att)==0)
      $student_att=attendance_details($academic_date,$academic_year_ref);
    else if(($w_name=='student_details' || $w_name=='student_add_details') && sizeof($student_info)==0)
      $student_info=student_details($academic_date,$academic_year_ref);
    else if(($w_name=='student_hostel' || $w_name=='gents_hostel_attendance' || $w_name=='ladies_hostel_attendance') && sizeof($student_hostel)==0)
      $student_hostel=student_hostel_details($academic_date,$academic_year_ref);


      if($w_name=='staff_unit'){
        $final_result[1][$counter]=$w_name; $final_result[2][$counter]=staff_unit($academic_date);
      }
      else if($w_name=='staff_unit_1'){
        $final_result[1][$counter]=$w_name; $final_result[2][$counter]=staff_unit_1($academic_date);
      }
      else if($w_name=='staff_unit_2'){
        $final_result[1][$counter]=$w_name; $final_result[2][$counter]=staff_unit_2($academic_date);
      }
      if($final_result[1][$counter])
      $counter++;
  }
  $final_result[0]=$counter;
  echo json_encode($final_result);
}

function staff_unit($current_date)
{
 
      $final_info_temp="<table cellpadding='5' cellspacing='0' class='table table-bordered'>
  <thead>
  <tr bgcolor='#CCCCCC'>
  <th style='text-align: center;vertical-align: middle;' width='300' rowspan='2' nowrap height='30' align='center'>Department</th>
  <th style='text-align: center;vertical-align: middle;' width='150' colspan='3' nowrap height='30' align='left'>Professor</th>
  <th style='text-align: center;vertical-align: middle;' width='150' colspan='3' nowrap height='30' align='left'>Reader</th>
  <th style='text-align: center;vertical-align: middle;' width='150' colspan='3' nowrap height='30' align='left'>Lecturer</th>
  </tr>
  <tr bgcolor='#CCCCCC'>
  
  <th style='text-align: center;vertical-align: middle;' width='50' nowrap height='30' align='left'>Norms</th>
  <th style='text-align: center;vertical-align: middle;' width='50' nowrap height='30' align='left'>Avai.</th>
  <th style='text-align: center;vertical-align: middle;' width='50' nowrap height='30' align='left'>Vacant</th>
   <th style='text-align: center;vertical-align: middle;' width='50' nowrap height='30' align='left'>Norms</th>
  <th style='text-align: center;vertical-align: middle;' width='50' nowrap height='30' align='left'>Avai.</th>
  <th style='text-align: center;vertical-align: middle;' width='50' nowrap height='30' align='left'>Vacant</th>
   <th style='text-align: center;vertical-align: middle;' width='50' nowrap height='30' align='left'>Norms</th>
  <th style='text-align: center;vertical-align: middle;' width='50' nowrap height='30' align='left'>Avai.</th>
  <th style='text-align: center;vertical-align: middle;' width='50' nowrap height='30' align='left'>Vacant</th>
  </tr>
  </thead><tfoot>
    <tr >
      <th nowrap valign='top' colspan='$colspan' height='30' class='border_none' > </th>
    </tr>
    </tfoot><tbody>";  
    
    ////////// start department names ///////////
$sql_section='SELECT * FROM  staff_dept_master WHERE del=1 AND d_dept=1 ORDER BY d_order ASC';
  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
  while(($row_section=mysqli_fetch_array($result_section))!=false)
  {
  $c_id=$row_section['id'];
  $category_name=$row_section['name'];
  $category_name=stripslashes($category_name);
$colspan=10;

         
                $final_info_temp.=  "<tr bgcolor='#F4F4F4'>
                  <td nowrap valign='top' colspan='$colspan'><strong style='font-size: 18px;'>$category_name</strong></td></tr>";
              
         ///////// unit wise factulty strength/////////     
      $sql_group="SELECT d_id, name, profess_hod, reader_assoc, lecturer_assist	 FROM staff_dept_unit_master  WHERE del=1 AND d_id=$c_id ORDER BY id ASC";
     //   echo $sql_group;
        $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
        if(mysqli_num_rows($result_group)>0)
        {
        while(($row_group=mysqli_fetch_array($result_group))!=false)
        {
        $g_id=$row_group[0];
        $g_name=$row_group[1];
        $g_professor=$row_group[2];
        $g_reader=$row_group[3];
        $g_lecturer=$row_group[4];
  
  //////////////////Available //////////////
if($g_name=='Unit I')  {
$sql_staff1="SELECT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id INNER JOIN staff_desg_master AS C ON C.id=B.designation WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date<'$current_dt') AND B.del=1  AND B.department='$c_id' AND B.is_academic=1 AND C.del=1 AND B.unit_type='I' AND (C.name LIKE '%Professor%' OR C.name LIKE '%Principal%') ORDER BY A.staff_id ASC";
    $result_staff1=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff1);
 //  echo $sql_staff1;
  $a_professor=mysqli_num_rows($result_staff1) ;
    
  
  $sql_staff2="SELECT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id INNER JOIN staff_desg_master AS C ON C.id=B.designation WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date<'$current_dt') AND B.del=1  AND B.department='$c_id' AND B.is_academic=1 AND B.unit_type='I' AND C.del=1 AND (C.name LIKE '%Reader%' OR C.name LIKE '%Associate%') ORDER BY A.staff_id ASC";
    $result_staff2=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff2);
 //  echo $sql_staff1;
  $a_reader=mysqli_num_rows($result_staff2) ;
  
  $sql_staff3="SELECT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id INNER JOIN staff_desg_master AS C ON C.id=B.designation WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date<'$current_dt') AND B.del=1  AND B.department='$c_id' AND B.is_academic=1 AND B.unit_type='I' AND C.del=1 AND (C.name LIKE '%Lect%' OR C.name LIKE '%Senior%') ORDER BY A.staff_id ASC";
    $result_staff3=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff3);
 //  echo $sql_staff1;
  $a_lecturer=mysqli_num_rows($result_staff3) ; }
  else {
$sql_staff1="SELECT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id INNER JOIN staff_desg_master AS C ON C.id=B.designation WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date<'$current_dt') AND B.del=1  AND B.department='$c_id' AND B.is_academic=1 AND C.del=1 AND B.unit_type='II' AND (C.name LIKE '%Professor%' OR C.name LIKE '%Principal%') ORDER BY A.staff_id ASC";
    $result_staff1=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff1);
 //  echo $sql_staff1;
  $a_professor=mysqli_num_rows($result_staff1) ;
    
  
  $sql_staff2="SELECT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id INNER JOIN staff_desg_master AS C ON C.id=B.designation WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date<'$current_dt') AND B.del=1  AND B.department='$c_id' AND B.is_academic=1 AND B.unit_type='II' AND C.del=1 AND (C.name LIKE '%Reader%' OR C.name LIKE '%Associate%') ORDER BY A.staff_id ASC";
    $result_staff2=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff2);
 //  echo $sql_staff1;
  $a_reader=mysqli_num_rows($result_staff2) ;
  
  $sql_staff3="SELECT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id INNER JOIN staff_desg_master AS C ON C.id=B.designation WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date<'$current_dt') AND B.del=1  AND B.department='$c_id' AND B.is_academic=1 AND B.unit_type='II' AND C.del=1 AND (C.name LIKE '%Lect%' OR C.name LIKE '%Senior%') ORDER BY A.staff_id ASC";
    $result_staff3=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff3);
 //  echo $sql_staff1;
  $a_lecturer=mysqli_num_rows($result_staff3) ; }
  
  //////////////Vacant///////////////////
        $v_prof=$g_professor-$a_professor;
        $v_read=$g_reader-$a_reader;
        $v_lect=$g_lecturer-$a_lecturer;

if($v_prof<0)
  $v_reader=$v_read+$v_prof;
  else
  $v_reader=$v_read;

  if($v_prof>0.5) $bg_color1="style='text-align:center; padding-right:15px;background-color:#ff1800;border-right: 15px solid;'";
  else $bg_color1="style='text-align:center; padding-right:15px;border-right: 15px solid;'";
  
  if($v_reader>0.5) $bg_color2="style='text-align:center; padding-right:15px;background-color:#ff1800;border-right: 15px solid;'";
  else $bg_color2="style='text-align:center; padding-right:15px;border-right: 15px solid;'";

  if($v_lect>0.5) $bg_color3="style='text-align:center; padding-right:15px;background-color:#ff1800;'";
  else $bg_color3="style='text-align:center; padding-right:15px;'";
       
  $sql_staf_desg='SELECT * FROM  staff_designation_tb WHERE  del=1 AND department='.$g_id.' AND is_academic=1 ORDER BY d_order ASC';
  $result_staf_desg=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staf_desg);
  while(($row_staf_desg=mysqli_fetch_array($result_staf_desg))!=false)
  {
  $h_id=$row_staf_desg['id'];
  $category_name=$row_staf_desg['name'];
  $category_name=stripslashes($category_name);
  $designation_array[$h_id]=$category_name;
  }
  
  

          $final_info_temp.=  "<tr><td   style='text-align:center; padding-right:15px;border-right: 15px solid;'>
  <p class='class_name cinfo' style='font-size: 18px;'>$g_name</p></td>
 <td   style='text-align:center; padding-right:15px;'>
  <p class='class_name cinfo' style='font-size: 18px;'>$g_professor</p></td>
  <td   style='text-align:center; padding-right:15px;'>
  <p class='class_name cinfo' style='font-size: 18px;'>$a_professor</p></td>
   <td   $bg_color1>
  <p class='class_name cinfo' style='font-size: 18px;'>$v_prof</p></td>
   
   <td   style='text-align:center; padding-right:15px;'>
  <p class='class_name cinfo' style='font-size: 18px;'>$g_reader</p></td>
  <td   style='text-align:center; padding-right:15px;'>
  <p class='class_name cinfo' style='font-size: 18px;'> $a_reader</p></td>
   <td   $bg_color2>
  <p class='class_name cinfo' style='font-size: 18px;'>$v_reader</p></td>
   <td   style='text-align:center; padding-right:15px;'>
  <p class='class_name cinfo' style='font-size: 18px;'>$g_lecturer</p></td>
  <td   style='text-align:center; padding-right:15px;'>
  <p class='class_name cinfo' style='font-size: 18px;'>$a_lecturer </p></td>
  <td   $bg_color3>
  <p class='class_name cinfo' style='font-size: 18px;' >$v_lect</p></td></tr>"; 

        }
        }             
  }
   

$final_course_details='
<div class="col-sm-12 dashboard-container">
  <section class="panel">
  <div class="revenue-head">
      <span>
          <i class="icon-users"></i>
      </span>
      <h3>Faculty - DCI Norms</h3>
      
  </div>
<div class="dashboard-panel-unit"><table width="283" cellpadding="0" cellspacing="0" class="table table-bordered">

        '.$final_info_temp.' </table></div></section>
</div>';

return $final_course_details;

}


function staff_unit_1($current_date)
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

    
 /*     include_once('staff_attendance.php');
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
	}*/
$colspan="4";
$counter=0;
    $counter1=0;

     $staff_order=getstaffOrder();
  $staff_order_str="";
  if($staff_order)
  $staff_order_str=" ORDER BY FIELD(A.id, $staff_order)";


 // $staff_id_search_str=staffAuthentication('A.');

$sql_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  A.id , A.staff_id, A.att_category, A.staff_title, A.staff_name, A.staff_initial, A.job_category, B.category_sname, B.id
  FROM staff_profile_tb AS A
  INNER JOIN edu_setup_tb AS B ON A.job_category = B.id
  WHERE A.del =1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$current_date')  AND A.job_category=255 AND B.category = 'Category' $staff_order_str ");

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
        $sql_search="SELECT * FROM staff_designation_tb WHERE del=1 AND staff_id='$st_id' AND is_academic=1 AND unit_type='I' ORDER BY id DESC";
        // echo $sql_search;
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

         $dept_data_list[$e_department][]="
       <td nowrap valign='top' >".stripslashes($st_id)."&nbsp;</td>
          <td nowrap valign='top' >".stripslashes($staff_id)."&nbsp;</td>
          <td nowrap valign='top' >".stripslashes($staff_name)."&nbsp;</td> 
          <td valign='top' >".stripslashes($e_designation)."&nbsp;</td>
          
          </tr>";
          
      $final_info_temp="<table cellpadding='5' cellspacing='0' class='table table-bordered'>
  <thead>
  <tr bgcolor='#CCCCCC'>
  <th width='150' nowrap height='30' align='left'>Norms</th>
  <th width='50' nowrap height='30' align='left'>S.ID</th>
  <th width='250' nowrap height='30' align='left'>Staff Name</th>
  <th width='150' nowrap height='30' align='left'>Designation</th>
  </tr></thead><tfoot>
    <tr >
      <th nowrap valign='top' colspan='$colspan' height='30' class='border_none' > </th>
    </tr>
    </tfoot><tbody>";    
 /* $category_count=$row_staff[0];
  $category_name=$row_staff[1];
  $category_id=$row_staff[2];

  $final_info_temp.='<tr class="td_bottom_border">
  <td ><p class="class_name" style="padding-left:10px;">'.stripslashes($category_name).'</p></td>
  <td   style="text-align:right; padding-right:15px;"><p class="class_name cinfo"  onclick="callstaff(\''.$category_id.'\',\''.$current_date.'\')">'.$category_count.'</p></td></tr>';
  $total_staff+=$category_count;*/
}

foreach($department_array as $d_id => $d_name)
        {
           if(sizeof($dept_data_list[$d_id])>0) 
           {
                $final_info_temp.=  "<tr bgcolor='#F4F4F4'>
                  <td nowrap valign='top' colspan='$colspan'><strong>$d_name</strong></td>
                  </tr>";
              foreach($dept_data_list[$d_id] as $st_key => $staff_time)
              {
                $final_info_temp.=  "<tr>". $staff_time; 
              } 
           }
        }

$final_course_details='
<div class="col-sm-6 dashboard-container">
  <section class="panel">
  <div class="revenue-head">
      <span>
          <i class="icon-users"></i>
      </span>
      <h3>Faculty - Unit I</h3>
      <span class="rev-combo pull-right">
        '.($total_staff).'
      </span>
  </div>
<div class="dashboard-panel-unit"><table width="283" cellpadding="0" cellspacing="0" class="table table-bordered">

        '.$final_info_temp.' </table></div></section>
</div>';

return $final_course_details;
}

function staff_unit_2($current_date)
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
$colspan="4";
$counter=0;
    $counter1=0;

     $staff_order=getstaffOrder();
  $staff_order_str="";
  if($staff_order)
  $staff_order_str=" ORDER BY FIELD(A.id, $staff_order)";


//  $staff_id_search_str=staffAuthentication('A.');

$sql_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  A.id , A.staff_id, A.att_category, A.staff_title, A.staff_name, A.staff_initial, A.job_category, B.category_sname, B.id
  FROM staff_profile_tb AS A
  INNER JOIN edu_setup_tb AS B ON A.job_category = B.id
  WHERE A.del =1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$current_date')  AND A.job_category=255 AND B.category = 'Category'    $staff_order_str ");


 
$final_info_temp="<table cellpadding='5' cellspacing='0' class='table table-bordered'>
  <thead>
  <tr bgcolor='#CCCCCC'>
  <th width='150' nowrap height='30' align='left'>Norms</th>
  <th width='50' nowrap height='30' align='left'>S.ID</th>
  <th width='250' nowrap height='30' align='left'>Staff Name</th>
  <th width='150' nowrap height='30' align='left'>Designation</th>
  </tr></thead><tfoot>
    <tr >
      <th nowrap valign='top' colspan='$colspan' height='30' class='border_none' > </th>
    </tr>
    </tfoot><tbody>";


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
        $sql_search="SELECT * FROM staff_designation_tb WHERE del=1 AND staff_id='$st_id' AND is_academic=1 AND unit_type='II' ORDER BY id DESC";
       // echo $sql_search.";";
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

         $dept_data_list[$e_department][]="
         <td nowrap valign='top' >".stripslashes($st_id)."&nbsp;</td>
          <td nowrap valign='top' >".stripslashes($staff_id)."&nbsp;</td>
          <td nowrap valign='top' >".stripslashes($staff_name)."&nbsp;</td> 
          <td valign='top' >".stripslashes($e_designation)."&nbsp;</td>
          
          </tr>";
          
          
 /* $category_count=$row_staff[0];
  $category_name=$row_staff[1];
  $category_id=$row_staff[2];

  $final_info_temp.='<tr class="td_bottom_border">
  <td ><p class="class_name" style="padding-left:10px;">'.stripslashes($category_name).'</p></td>
  <td   style="text-align:right; padding-right:15px;"><p class="class_name cinfo"  onclick="callstaff(\''.$category_id.'\',\''.$current_date.'\')">'.$category_count.'</p></td></tr>';
  $total_staff+=$category_count;*/
}

foreach($department_array as $d_id => $d_name)
        {
           if(sizeof($dept_data_list[$d_id])>0) 
           {
                $final_info_temp.=  "<tr bgcolor='#F4F4F4'>
                  <td nowrap valign='top' colspan='$colspan'><strong>$d_name</strong></td>
                  </tr>";
              foreach($dept_data_list[$d_id] as $st_key => $staff_time)
              {
                $final_info_temp.=  "<tr>". $staff_time; 
              } 
           }
        }

$final_course_details='
<div class="col-sm-6 dashboard-container">
  <section class="panel">
  <div class="revenue-head">
      <span>
          <i class="icon-users"></i>
      </span>
      <h3>Faculty - Unit II</h3>
      <span class="rev-combo pull-right">
        '.($total_staff).'
      </span>
  </div>
<div class="dashboard-panel-unit"><table width="283" cellpadding="0" cellspacing="0" class="table table-bordered">

        '.$final_info_temp.' </table></div></section>
</div>';

return $final_course_details;
}



function t_to_m($time)
{
  $time_array=explode(':',$time);
  return (($time_array[0]*60)+$time_array[1])+0;
}

function staffAuthentication($preTxt)
{
  $a_username=$_SESSION['empusername_login'];
  $sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.dept_staff FROM  dept_authentication AS A INNER JOIN web_account_setup AS B ON A.user_id=B.id WHERE A.del=1 AND B.del=1 AND B.member_id="'.$a_username.'" '));
  $sql_staff_list=explode(',', $sql_desig[0]);
  $staff_id_search_str='';
  foreach($sql_staff_list as $a_sid)
  {
    $a_sid=trim($a_sid);
    if($a_sid){
      $staff_id_search_str.=' '.$preTxt.'id="'.$a_sid.'" OR';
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
 
   
  return array($sql_desig[0], $sql_staff_list);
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