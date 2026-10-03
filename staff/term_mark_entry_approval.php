<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_staff_page_gate(basename(__FILE__)); // deny before any POST/write below runs

if($_SERVER['REQUEST_METHOD']=='POST')
{
     $form_reset=$_POST['form_reset'];
     if($_SESSION['check_form_submit']!=$form_reset)
     {
     $_SESSION['check_form_submit']=$form_reset;
     if($_POST['Submit']=='Update')
     {
          $e_m_exam_id=$_POST['m_exam_id'];
          $e_m_course_id=$_POST['m_course_id'];
          $e_m_ayear=$_POST['m_ayear'];
          $e_m_cyear=$_POST['m_cyear'];
          $e_m_atype=$_POST['m_atype'];
          $e_m_sub_id=$_POST['m_sub_id'];
          $e_m_regno=$_POST['m_regno'];
          
          $e_m_exam_id=addslashes($e_m_exam_id);
          $e_m_course_id=addslashes($e_m_course_id);
          $e_m_ayear=addslashes($e_m_ayear);
          $e_m_cyear=addslashes($e_m_cyear);
          $e_m_atype=addslashes($e_m_atype);
          $e_m_sub_id=addslashes($e_m_sub_id);
          
          $estr="$e_m_exam_id : $e_m_course_id : $e_m_ayear : $e_m_cyear : $e_m_atype : $e_m_sub_id";
          if($e_m_exam_id && $e_m_course_id && $e_m_ayear && $e_m_cyear && $e_m_atype && $e_m_sub_id)
          {


               mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE cia_marks_tb SET
          	del= "0",
          	updated_dt= "'.$a_user_dt.'",
          	updated_ip= "'.$a_user_ip.'",
          	updated_by= "'.$a_username.'"
          	where del = "1" AND exam_name="'.$e_m_exam_id.'" AND course_id="'.$e_m_course_id.'" AND academic_year="'.$e_m_ayear.'" AND current_year="'.$e_m_cyear.'" AND academic_type="'.$e_m_atype.'" AND subject_id="'.$e_m_sub_id.'" AND register_no="'.$e_m_regno.'"');
               
               $e_m_rid=$_POST['m_rid'];
               $e_i_mark=$_POST['i_mark'];
               $e_v_mark=$_POST['v_mark'];
               $e_v_tmp=$_POST['v_tmp'];
               $e_e_mark=$_POST['e_mark'];
               $e_t_mark=$_POST['t_mark'];
               $e_e_result=$_POST['e_result'];

               for($i=0;$i<sizeof($e_m_regno);$i++)
               {
               $f_m_regno=addslashes($e_m_regno[$i]);
               $f_m_rid=addslashes($e_m_rid[$i]);
               $f_i_mark=addslashes($e_i_mark[$i]);
               $f_v_mark=addslashes($e_v_mark[$i]);
               $f_v_tmp=addslashes($e_v_tmp[$i]);
               $f_e_mark=addslashes($e_e_mark[$i]);
               $f_t_mark=addslashes($e_t_mark[$i]);
               $f_e_result=addslashes($e_e_result[$i]);

               if($f_m_rid=='')
               {
               $sql_uquery="INSERT INTO cia_marks_tb(exam_name, course_id, academic_year, current_year, academic_type, subject_id, register_no, i_marks, v_marks, v_temp, e_marks, t_marks, p_status, created_dt, created_ip, created_by) VALUES ('$e_m_exam_id', '$e_m_course_id', '$e_m_ayear', '$e_m_cyear', '$e_m_atype', '".$e_m_sub_id."',  '$f_m_regno', '$f_i_mark', '$f_v_mark', '$f_v_tmp', '$f_e_mark', '$f_t_mark', '$f_e_result',  '$a_user_dt', '$a_user_ip','$a_username')";
               $result_uquery=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_uquery);
               }
               else
               {
               $sql_uquery="UPDATE cia_marks_tb SET
               exam_name='".$e_m_exam_id."',
               course_id='".$e_m_course_id."',
               academic_year='".$e_m_ayear."',
               current_year='".$e_m_cyear."',
               academic_type='".$e_m_atype."',
               subject_id='".$e_m_sub_id."',
               register_no='".$f_m_regno."',
               i_marks='".$f_i_mark."',
               v_marks='".$f_v_mark."',
               v_temp='".$f_v_tmp."',
               e_marks='".$f_e_mark."',
               t_marks='".$f_t_mark."',
               p_status='".$f_e_result."',
               del='1',
               updated_dt='$a_user_dt',
               updated_ip='$a_user_ip',
               updated_by='$a_username'
               where
               id='$f_m_rid' ";
               $result_uquery=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_uquery);
               }
               }


          }
          if($result_uquery)
          {
          $report='<div class="alert alert-success alert-dismissible fade show" role="alert"><i class="uil uil-user-check  me-2"></i><strong>Success!</strong> Your details are updated... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
          ///////////////Update Log////////////////
          $log_object=array($url_ref,'Update','Successful',$estr,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
          insert_log($log_object);
          }
          else
          {
          $report='<div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="uil uil-exclamation-octagon me-2"></i><strong>Wrong!</strong> Please try again... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
          ///////////////Update Log////////////////
          $log_object=array($url_ref,'Update','Unsuccessful',$estr,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
          insert_log($log_object);
          }
     }
     }
     if($_POST['Submit']=='Go')
     {

          $exam_name_ref=$_POST['exam_name'];
          $course_name_ref=$_POST['course_name'];
          $subject_name_ref=$_POST['subject_name'];
          ///////////////Update Log////////////////
          $log_object=array($url_ref,'View','Successful',$exam_name_ref.' : '.$course_name_ref.' : '.$subject_name_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
          insert_log($log_object);

     }
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
$exam_name_ref=$_POST['exam_name'];
$course_name_ref=$_POST['course_name'];
$subject_name_ref=$_POST['subject_name'];


$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];
$academic_year_exam=$row_c_academic['exam_academic_year'];
$academic_year_array['EXAM']=explode(',',$academic_year_exam);

function staffAuthentication($opt='')
{
 
  $a_username=$_SESSION['stclgusername_login'];
  $sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.dept_staff FROM  dept_authentication AS A INNER JOIN staff_profile_tb AS B ON A.dept_hod=B.id WHERE A.del=1 AND B.del=1 AND B.staff_id="'.$a_username.'" '));
  $sql_staff_list=explode(',', $sql_desig[0]);
//  echo $sql_desig;
  $staff_id_search_str='';
  foreach($sql_staff_list as $a_sid)
  {
    $a_sid=trim($a_sid);
    if($a_sid){
      $staff_id_search_str.=' '.$opt.'staff_id="'.$a_sid.'" OR';
    }
  }
  if($staff_id_search_str)
    $staff_id_search_str=' AND ('.substr($staff_id_search_str,0,-2).') ';
  return $staff_id_search_str;
}


?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic']; ?>
<style>
.marks{ width:50px; padding-left:5px; padding-right:2px;}
.dtime {width: 60px; text-align:right; }
.dtimer{width: 60px; text-align:right; border:none; background: rgba(255,255,255,0)!important;}
.center{text-align:center; }
</style>
  </head>
  <body data-layout="horizontal" data-topbar="dark" >

<!-- <body data-layout="horizontal"> -->

<!-- Begin page -->
<div id="layout-wrapper">

  <!--header start-->
  <?PHP     require('header.php'); ?>
  <!--header end-->
  <!--sidebar start-->
     <!--<?PHP    /* require('sidebar.php'); */?>-->
  <!--sidebar end-->
  <!--main content start-->
 <div class="hori-overlay"></div>



    <!-- ============================================================== -->
    <!-- Start right Content here -->
    <!-- ============================================================== -->
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
		  <?PHP   echo $breadcrumb_details ?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';



			   ?>
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>


    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

      <section class="card">
       <div class="card-body">
       <div class="form">
         <div class="form-group ">
             <label for="course_name" class="control-label col-sm-3">Exam <span class="text-danger" >*</span></label>
             <div class="col-sm-3">
          <select name="exam_name" id="exam_name" class="form-select"  onchange="this.form.submit();">
          <option value="">--Select Exam--</option>
          <?PHP
          $ref_academic_year='';
          $ref_course_name='';
          $ref_academic_type='';
          $ref_exam_id='';
          $ref_course_id='';
          $ref_current_year='';
          $ref_subject_name='';
          $ref_mark_option='';
          $ref_exam_label=array();
          $ref_exam_option=array();
          
          $sql_search="SELECT A.id,B.department,B.designation FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1 AND B.is_academic=1 AND A.staff_id='$a_username' ";
              $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
              $row_search=mysqli_fetch_array($result_search);
              $st_id=$row_search['0'];
              $st_department=$row_search['1'];
              $st_designation=$row_search['2'];

          $exam_name_array=array();
         $sql_dept="SELECT * FROM  cia_exam_name WHERE del=1 ORDER BY exam_order ASC";
         $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_dept);
         while(($row_dept=mysqli_fetch_array($result_dept))!=false)
         {
         $r_e_name=$row_dept['exam_name'];
         $r_id=$row_dept['id'];
         $r_exam_month=$row_dept['exam_month'];
         $r_e_name=stripslashes($r_e_name).($r_exam_month?" ($r_exam_month)":'');
         $exam_name_array[$r_id]=$r_e_name;
         }

           $sql_section='SELECT DISTINCT(course_name) FROM basic_setup_course_tb WHERE  del=1 ORDER BY c_order ASC';
             $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
             $atype_array=array('regular' => 'Regular', 'additional' => 'Additional');
             while(($row_section=mysqli_fetch_array($result_section))!=false)
               {
                $course_name=$row_section['course_name'];

                foreach($atype_array as $atype => $alabel)
                {
                  $sql_acyear=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT DISTINCT(academic_year) FROM  cia_setup WHERE del=1 AND course_name="'.$course_name.'" AND academic_type="'.$atype.'" AND exam_status="0" ORDER BY academic_year DESC');
                  while(($row_acyear=mysqli_fetch_array($sql_acyear))!=false)
                  {
                    $ac_year=$row_acyear[0];

                    if($academic_year_array[$course_name][$atype]==$ac_year || in_array($ac_year,$academic_year_array['EXAM'])==true)
                    {
                    $sql_exam=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, exam_name, exam_internal, exam_viva, exam_external, mark_option FROM  cia_setup WHERE del=1 AND course_name="'.$course_name.'" AND academic_year="'.$ac_year.'"  AND academic_type="'.$atype.'" AND exam_status="0" ORDER BY id ASC');
                    echo '<optgroup label="'.$course_name.' | '.$ac_year.' ('.$alabel.')">';
                    while(($row_exam=mysqli_fetch_array($sql_exam))!=false)
                    {
                      $exam_id=$row_exam[0];
                      $exam_name=$row_exam[1];
                 			$exam_internal=$row_exam[2];
                 			$exam_viva=$row_exam[3];
                 			$exam_external=$row_exam[4];
                 			$mark_option=$row_exam[5];
                              $exam_name=$exam_name_array[$exam_name];
                      if($exam_name_ref==$exam_id)
                    {
                     $ref_academic_year=$ac_year;
                     $ref_course_name=$course_name;
                     $ref_academic_type=$atype;
                     $ref_exam_id=$exam_id;
                     $ref_exam_label['exam_name']=$exam_name;
                     $ref_exam_option['exam_internal']=$exam_internal;
                     $ref_exam_option['exam_viva']=$exam_viva;
                     $ref_exam_option['exam_external']=$exam_external;
                     $ref_exam_option['mark_option']=$mark_option;
                    echo '<option value="'.$exam_id.'" selected="selected">'.$exam_name.' </option>';
                    }
                    else
                   echo '<option value="'.$exam_id.'">'.$exam_name.' </option>';
                     }
                    echo '</optgroup>';
                  }
                  }
                }

               }
               ?>
           </select>
             </div>
         </div>
         <?PHP
         if($ref_academic_year && $ref_course_name && $ref_academic_type && $ref_exam_id)
         {
         ?>
         <div class="form-group ">
               <?PHP

             $sql_section='SELECT * FROM basic_setup_course_tb WHERE course_name="'.$ref_course_name.'"  AND del=1 ORDER BY course_name ASC';
             $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
             while(($row_section=mysqli_fetch_array($result_section))!=false)
             {
              $c_id=$row_section['id'];
              $total_semester=$row_section['total_semester'];
              $degree_name=$row_section['degree_name'];
              $degree_short_name=$row_section['degree_short_name'];
              $department_name=$row_section['department_name'];
              $department_short_name=$row_section['department_short_name'];
              $course_name=$row_section['course_name'];

              $degree_name=stripslashes($degree_name);
              $department_name=stripslashes($department_name);
              if(trim($department_name)!='' && trim($department_name)!='-')
              $department_name=' - '.$department_name;
              else
              $department_name='';
              echo '<label for="course_name" class="control-label col-sm-3">'.$degree_name.' | '.$department_short_name.' | '.$ref_academic_year.'</label><div class="col-sm-8">';
              for($i=1;$i<=$total_semester;$i++)
              {
              if($course_name_ref==$c_id.'___'.$i)
              {
              $ref_course_id=$c_id;
              $ref_current_year=$i;
              $ref_exam_label['course']=convertNYear($i, $course_name).' - '.$degree_name;
              echo '<label><input class="form-check-input" type="radio" name="course_name" onclick="this.form.submit();"  value="'.$c_id.'___'.$i.'" checked> '.$i.' Year </label> ';
              }
              else
              echo '<label><input class="form-check-input" type="radio" name="course_name" onclick="this.form.submit();"  value="'.$c_id.'___'.$i.'"> '.$i.' Year </label> ';
              }
              echo '</div>';
             }
               ?>
         </div>



     <?PHP
          } ?>


          <?PHP
          if($ref_academic_year && $ref_course_name && $ref_academic_type  && $ref_exam_id && $ref_course_id && $ref_current_year)
          {
              $batchstr=array('1' => 'A','2' => 'B','3' => 'C','4' => 'D','5' => 'E','6' => 'F','7' => 'G','8' => 'H','9' => 'I','10' => 'J','11' => 'K','12' => 'L','1,2' => 'A,B','3,4' => 'C,D','1,3' => 'A,C','2,4' => 'B,D');      
              
          ?>
            <div class="form-group ">
               <label for="course_name" class="control-label col-sm-3">Exam <span class="text-danger" >*</span></label>
               <div class="col-sm-3">
            <select name="subject_name" id="subject_name" class="form-select" >
            <option value="">--Select Subject--</option>

               <?PHP

               $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, category_name  FROM  subject_master WHERE del=1 ");
               while(($row_dept=mysqli_fetch_array($result_dept))!=false)
               {
               $r_department_name=$row_dept['category_name'];
               $r_id=$row_dept['id'];
               $r_department_name=stripslashes($r_department_name);
               $subject_category_array[$r_id]=$r_department_name;
               }
               $entry_marks_option=array('I' => 0 , 'V' => 0, 'E' => 0, 'T' =>0);
///
$sql_section="SELECT DISTINCT(B.subject_id), B.subject_name, B.subject_category, C.subject_id, C.subject_name,  A.internal_max, A.viva_max, A.external_max, A.pass_mark,A.batch_no   FROM cia_schedule_tb AS A INNER JOIN basic_subject_marks_tb  AS B ON A.subject_id=B.subject_id INNER JOIN basic_setup_subject_tb AS C ON C.id=B.rid  WHERE A.del=1  AND B.del=1  AND A.academic_year ='$ref_academic_year' AND B.subject_category!=4  AND A.current_year ='$ref_current_year'  AND A.academic_type ='$ref_academic_type'  AND A.course_id ='$ref_course_id' AND B.department='$st_department' AND A.exam_name='$ref_exam_id' AND A.exam_date=DATE(NOW())   AND C.del=1 AND C.academic_year='$ref_academic_year' AND C.course_id='$ref_course_id' AND C.semester_no='$ref_current_year' AND C.subject_enable=1";
//echo "Subject".$sql_section;

               $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
               $counter=0;
               while(($row_section=mysqli_fetch_array($result_section))!=false)
               {

                 $c_subject_id=$row_section[0];
                 $c_subject_name=$row_section[1];
                 $c_subject_cat=$row_section[2];
                 $c_subject_mainid=$row_section[3];
                 $c_subject_main=$row_section[4];

                  $c_internal_max=$row_section[5];
                  $c_viva_max=$row_section[6];
                  $c_external_max=$row_section[7];
                  $c_pass_mark=$row_section[8];
                  $c_batch_no=$row_section[9];

                 $c_subject_id=stripslashes($c_subject_id);
                 $c_subject_name=stripslashes($c_subject_name);
                 $c_subject_main=stripslashes($c_subject_main);

$x_exam_batch=explode(',', $c_batch_no);

  foreach($x_exam_batch as $x_bid)
  {
    $x_bid=trim($x_bid);
    if($x_bid){ 
                 $sql_check=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM cia_exa_marks_tb WHERE del=1 AND exam_name="'.$ref_exam_id.'" AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND batch_no="'.$x_bid.'" AND subject_id="'.$c_subject_id.'" LIMIT 0,2'));
                 $bgcolor=$fil_txt="";
                 if($sql_check>0)
                 {
                    $bgcolor=" style='background:#9ABB44;' ";
                    $fil_txt=" *";
                 }

                 if($subject_name_ref==$c_subject_id.'___'.$x_bid)
                 {
                      if($ref_exam_option['exam_internal']=='1' && $c_internal_max>0)
                      $entry_marks_option['I']=1;
                      if($ref_exam_option['exam_viva']=='1' && $c_viva_max>0)
                      $entry_marks_option['V']=1;
                      if($ref_exam_option['exam_external']=='1' && $c_external_max>0)
                      $entry_marks_option['E']=1;

                      $entry_marks_option['T']=$entry_marks_option['I']+$entry_marks_option['V']+$entry_marks_option['E'];
                      $entry_marks_option['I_MAX']=$c_internal_max;
                      $entry_marks_option['V_MAX']=$c_viva_max;
                      $entry_marks_option['E_MAX']=$c_external_max;
                      $entry_marks_option['P_MIN']=$c_pass_mark;
                      $entry_marks_option['SCAT']=$subject_category_array[$c_subject_cat];
                      $entry_marks_option['SUB']=$c_subject_id;
                      $entry_marks_option['BAT']=$x_bid;

                      echo '<option value="'.$c_subject_id.'___'.$x_bid.'" selected '.$bgcolor.'>'.$c_subject_name.' | '.$subject_category_array[$c_subject_cat].' (Batch '.$batchstr[$x_bid].')</option>';
                 }
                 else {
                      echo '<option value="'.$c_subject_id.'___'.$x_bid.'" '.$bgcolor.'>'.$c_subject_name.' | '.$subject_category_array[$c_subject_cat].' (Batch '.$batchstr[$x_bid].')</option>';
                 }




                 $counter++;


               }
  }
               }
/////
$sql_section1="SELECT DISTINCT(B.subject_id), B.subject_name, B.subject_category, C.subject_id, C.subject_name,  A.internal_max, A.viva_max, A.external_max, A.pass_mark,A.batch_no   FROM cia_schedule_the_tb AS A INNER JOIN basic_subject_marks_tb  AS B ON A.subject_id=B.subject_id INNER JOIN basic_setup_subject_tb AS C ON C.id=B.rid  WHERE A.del=1  AND B.del=1  AND A.academic_year ='$ref_academic_year'  AND A.current_year ='$ref_current_year' AND B.subject_category=4 AND A.academic_type ='$ref_academic_type' AND B.department='$st_department'  AND A.course_id ='$ref_course_id' AND  A.exam_name='$ref_exam_id' AND C.del=1 AND C.academic_year='$ref_academic_year'  AND C.course_id='$ref_course_id' AND A.evaluation_frm_date<=DATE(NOW()) AND A.evaluation_to_date>=DATE(NOW()) AND C.semester_no='$ref_current_year' AND C.subject_enable=1";
               $result_section1=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section1);
               $counter=0;
               while(($row_section=mysqli_fetch_array($result_section1))!=false)
               {

                 $c_subject_id=$row_section[0];
                 $c_subject_name=$row_section[1];
                 $c_subject_cat=$row_section[2];
                 $c_subject_mainid=$row_section[3];
                 $c_subject_main=$row_section[4];

                  $c_internal_max=$row_section[5];
                  $c_viva_max=$row_section[6];
                  $c_external_max=$row_section[7];
                  $c_pass_mark=$row_section[8];
                  $c_batch_no=$row_section[9];

                 $c_subject_id=stripslashes($c_subject_id);
                 $c_subject_name=stripslashes($c_subject_name);
                 $c_subject_main=stripslashes($c_subject_main);


                 $sql_check=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM cia_exa_marks_tb WHERE del=1 AND exam_name="'.$ref_exam_id.'" AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND batch_no="'.$c_batch_no.'" AND subject_id="'.$c_subject_id.'" LIMIT 0,2'));
                 $bgcolor=$fil_txt="";
                 if($sql_check>0)
                 {
                    $bgcolor=" style='background:#9ABB44;' ";
                    $fil_txt=" *";
                 }

                 if($subject_name_ref==$c_subject_id.'___'.$c_batch_no)
                 {
                      if($ref_exam_option['exam_internal']=='1' && $c_internal_max>0)
                      $entry_marks_option['I']=1;
                      if($ref_exam_option['exam_viva']=='1' && $c_viva_max>0)
                      $entry_marks_option['V']=1;
                      if($ref_exam_option['exam_external']=='1' && $c_external_max>0)
                      $entry_marks_option['E']=1;

                      $entry_marks_option['T']=$entry_marks_option['I']+$entry_marks_option['V']+$entry_marks_option['E'];
                      $entry_marks_option['I_MAX']=$c_internal_max;
                      $entry_marks_option['V_MAX']=$c_viva_max;
                      $entry_marks_option['E_MAX']=$c_external_max;
                      $entry_marks_option['P_MIN']=$c_pass_mark;
                      $entry_marks_option['SCAT']=$subject_category_array[$c_subject_cat];
                      $entry_marks_option['SUB']=$c_subject_id;
                      $entry_marks_option['BAT']=$c_batch_no;

                      echo '<option value="'.$c_subject_id.'___'.$c_batch_no.'" selected '.$bgcolor.'>'.$c_subject_name.' | '.$subject_category_array[$c_subject_cat].' (Batch '.$batchstr[$c_batch_no].')</option>';
                 }
                 else {
                      echo '<option value="'.$c_subject_id.'___'.$c_batch_no.'" '.$bgcolor.'>'.$c_subject_name.' | '.$subject_category_array[$c_subject_cat].' (Batch '.$batchstr[$c_batch_no].')</option>';
                 }




                 $counter++;

               }
               ?>
          </select>
          </div>
          <div class="col-sm-2">

                  <button class="btn btn-danger" name="Submit" type="submit" value="Go"><i class="uil uil-process  me-2"></i>  Go </button>
          </div>
          </div>
          <?PHP }
          if(($_POST['Submit']=='Go' || $_POST['Submit']=='Update') && $entry_marks_option['SUB'] && $entry_marks_option['BAT'])
          {
               //$print_str='\''.$c_subject_id.'\',\''.$ref_exam_id.'\',\''.$ref_course_id.'\',\''.$ref_academic_year.'\',\''.$ref_current_year.'\',\''.$ref_academic_type.'\',\''.$c_subject_id.'\',\''.$c_exam_sub_id.'\'';
               $c_exam_sub_id=$entry_marks_option['SUB'];
               $c_exam_batch_id=$entry_marks_option['BAT'];



               $sql_sub='SELECT GROUP_CONCAT( roll_no SEPARATOR ",") FROM cia_batch_tb WHERE del=1 AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND academic_type="'.$ref_academic_type.'" AND batch_no="'.$c_exam_batch_id.'" AND current_year="'.$ref_current_year.'"';
               $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
               $row_section=mysqli_fetch_array($result_sub);
               $roll_no=$row_section[0];
               $reg_no_string='';
               $student_regno_list=explode(',',$roll_no);
               $reg_no_tmp=implode("' OR register_no='",$student_regno_list);
               if(trim(str_replace("' OR register_no='",'',$reg_no_tmp)))
               $reg_no_string=" AND (register_no='$reg_no_tmp') ";
               if($reg_no_string)
               {

               echo '
                 <div class="form-group "><div class="col-sm-9"><table class="table-bordered" cellspacing="0" cellpadding="5" ><thead>
               <tr bgcolor="#F4F4F4"><th width="130" height="30">Reg.No</th><th  width="130">Roll.No</th><th width="200">Name</th><th  width="60">Batch</th>';
               if($entry_marks_option['I']==1)
               echo '<th width="80">Int.('.$entry_marks_option['I_MAX'].')</th>';
            if($entry_marks_option['V']==1)
            echo '<th width="80">Viva('.$entry_marks_option['V_MAX'].')</th>';
            else
            echo '<th width="80">T-Viva(20)</th>';
               if($entry_marks_option['E']==1)
               echo '<th width="80">'.substr($entry_marks_option['SCAT'],0,3).'('.$entry_marks_option['E_MAX'].')</th>';

               if($entry_marks_option['T']>1)
               echo '<th width="100">Total</th>';

               echo '<th width="100">Result
               <input type="hidden" name="m_exam_id" id="m_exam_id" value="'.$ref_exam_id.'" />
               <input type="hidden" name="m_course_id" id="m_course_id" value="'.$ref_course_id.'" />
               <input type="hidden" name="m_ayear" id="m_ayear" value="'.$ref_academic_year.'" />
               <input type="hidden" name="m_cyear" id="m_cyear" value="'.$ref_current_year.'" />
               <input type="hidden" name="m_atype" id="m_atype" value="'.$ref_academic_type.'" />
               <input type="hidden" name="m_sub_id" id="m_sub_id" value="'.$c_exam_sub_id.'" />
               

               <input type="hidden" name="i_max" id="i_max" value="'.$entry_marks_option['I_MAX'].'" />
               <input type="hidden" name="v_max" id="v_max" value="'.$entry_marks_option['V_MAX'].'" />
               <input type="hidden" name="e_max" id="e_max" value="'.$entry_marks_option['E_MAX'].'" />
               <input type="hidden" name="p_min" id="p_min" value="'.$entry_marks_option['P_MIN'].'" />
               </th></tr></thead><tbody>';
                    //$entry_marks_option['T']=$entry_marks_option['I']+$entry_marks_option['V']+$entry_marks_option['E'];



               $f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT uregister_no, register_no, student_name, student_initial FROM student_profile_tb WHERE del=1 $reg_no_string ORDER BY student_name ASC, student_initial ASC");
               $scount=0;
               while(($row_stu=mysqli_fetch_array($f_result_stu))!=false)
               {
                 $uregister_no=($row_stu[0]?$row_stu[0]:$row_stu[1]);
                 $register_no=$row_stu[1];
                 $student_name=$row_stu[2];
                 $student_initial=$row_stu[3];

$sql_mark='SELECT id, i_marks, v_marks, e_marks, t_marks, p_status FROM cia_marks_tb WHERE del=1 AND exam_name="'.$ref_exam_id.'" AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND subject_id="'.$c_exam_sub_id.'" AND register_no="'.$register_no.'" ';
                $result_mark=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_mark);
                $row_mark=mysqli_fetch_array($result_mark);
                $ref_stu_id=$row_mark['id'];


                $sql_marks='SELECT * FROM cia_exa_marks_tb WHERE del=1 AND exam_name="'.$ref_exam_id.'" AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND subject_id="'.$c_exam_sub_id.'" AND register_no="'.$register_no.'" ';
                //echo "Entry".$sql_marks;
                $result_marks=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_marks);
                $row_marks=mysqli_fetch_array($result_marks);
                
                $ref_i_marks=$row_marks['i_marks'];
                $ref_v_marks=$row_marks['v_marks'];
                $ref_v_temp=$row_marks['v_temp'];
                $ref_e_marks=$row_marks['e_marks'];
                $ref_t_marks=$row_marks['t_marks'];
                $ref_p_status=$row_marks['p_status'];
$ref_t_marks_approve='';
  $sql_marks_approve='SELECT * FROM cia_marks_tb WHERE del=1 AND exam_name="'.$ref_exam_id.'" AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND subject_id="'.$c_exam_sub_id.'" AND register_no="'.$register_no.'" ';
                $result_marks_approve=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_marks_approve);
                $row_marks_approve=mysqli_fetch_array($result_marks_approve);
                $ref_stu_id_approve=$row_marks_approve['id'];
                $ref_i_marks_approve=$row_marks_approve['i_marks'];
                $ref_v_marks_approve=$row_marks_approve['v_marks'];
                $ref_v_temp_approve=$row_marks_approve['v_temp'];
                $ref_e_marks_approve=$row_marks_approve['e_marks'];
                $ref_t_marks_approve=$row_marks_approve['t_marks'];
                $ref_p_status_approve=$row_marks_approve['p_status'];

if($ref_t_marks_approve>1 || $ref_t_marks_approve==NA || $ref_t_marks_approve==A)
{ 
    echo '
                <tr>
                <td>
                <input type="hidden" name="m_regno[]"  value="'.$register_no.'" />
                <input type="hidden" name="m_rid[]" value="'.$ref_stu_id.'" />
                '.$uregister_no.'</td>
                <td>'.$register_no.'</td>
                <td>'.trim(stripslashes($student_name.' '.$student_initial)).'</td>
                <td class="center">'.$batchstr[$c_exam_batch_id].'</td>';
                $hd_txt='';
                if($entry_marks_option['I']==1)
                echo '<td><input type="text" name="i_mark[]" class="form-control dtime" value="'.$ref_i_marks_approve.'" onkeyup="validatemarks(this); calculateTotal('.$scount.');" maxlength="2" autocomplete="off"/></td>';
                else
                $hd_txt.='<input type="hidden" name="i_mark[]" class="form-control" value="0" />';
                if($entry_marks_option['V']==1)
                echo '<td><input type="text" name="v_mark[]" class="form-control dtime" value="'.$ref_v_marks_approve.'" onkeyup="validatemarks(this); calculateTotal('.$scount.');" maxlength="2" autocomplete="off"/></td>';
                else
                $hd_txt.='<input type="hidden" name="v_mark[]" class="form-control" value="0" />';
                if($entry_marks_option['V']==0)
                echo '<td><input type="text" name="v_tmp[]" class="form-control dtime" value="'.$ref_v_temp_approve.'" onkeyup="validatemarks(this); calculateTotal('.$scount.');" maxlength="2" autocomplete="off"/></td>';
                else
                $hd_txt.='<input type="hidden" name="v_tmp[]" class="form-control" value="0" />';
                if($entry_marks_option['E']==1)
                echo '<td><input type="text" name="e_mark[]" class="form-control dtime" value="'.$ref_e_marks_approve.'" onkeyup="validatemarks(this); calculateTotal('.$scount.');" maxlength="3" autocomplete="off"/></td>';
                else
                $hd_txt.='<input type="hidden" name="e_mark[]" class="form-control" value="0" />';

                if($entry_marks_option['T']>1)
                echo '<td><input type="text" name="t_mark[]" class="form-control dtimer" value="'.$ref_t_marks_approve.'" readonly tabindex="-1" /></td>';
                else
                $hd_txt.='<input type="hidden" name="t_mark[]" class="form-control" value="'.$ref_t_marks_approve.'" />';

                echo '<td>'.$hd_txt.'<input type="text" name="e_result[]" class="form-control dtimer" value="'.$ref_p_status_approve.'" readonly tabindex="-1" /></td></tr>';


                $scount++;
    
}
else {
                 echo '
                <tr>
                <td>
                <input type="hidden" name="m_regno[]"  value="'.$register_no.'" />
                <input type="hidden" name="m_rid[]" value="'.$ref_stu_id.'" />
                '.$uregister_no.'</td>
                <td>'.$register_no.'</td>
                <td>'.trim(stripslashes($student_name.' '.$student_initial)).'</td>
                <td class="center">'.$batchstr[$c_exam_batch_id].'</td>';
                $hd_txt='';
                if($entry_marks_option['I']==1)
                echo '<td><input type="text" name="i_mark[]" class="form-control dtime" value="'.$ref_i_marks.'" onkeyup="validatemarks(this); calculateTotal('.$scount.');" maxlength="2" autocomplete="off"/></td>';
                else
                $hd_txt.='<input type="hidden" name="i_mark[]" class="form-control" value="0" />';
                if($entry_marks_option['V']==1)
                echo '<td><input type="text" name="v_mark[]" class="form-control dtime" value="'.$ref_v_marks.'" onkeyup="validatemarks(this); calculateTotal('.$scount.');" maxlength="2" autocomplete="off"/></td>';
                else
                $hd_txt.='<input type="hidden" name="v_mark[]" class="form-control" value="0" />';
                if($entry_marks_option['V']==0)
                echo '<td><input type="text" name="v_tmp[]" class="form-control dtime" value="'.$ref_v_temp.'" onkeyup="validatemarks(this); calculateTotal('.$scount.');" maxlength="2" autocomplete="off"/></td>';
                else
                $hd_txt.='<input type="hidden" name="v_tmp[]" class="form-control" value="0" />';
                if($entry_marks_option['E']==1)
                echo '<td><input type="text" name="e_mark[]" class="form-control dtime" value="'.$ref_e_marks.'" onkeyup="validatemarks(this); calculateTotal('.$scount.');" maxlength="3" autocomplete="off"/></td>';
                else
                $hd_txt.='<input type="hidden" name="e_mark[]" class="form-control" value="0" />';

                if($entry_marks_option['T']>1)
                echo '<td><input type="hidden" name="t_mark[]" class="form-control dtimer" value="'.$ref_t_marks.'" readonly tabindex="-1" /></td>';
                else
                $hd_txt.='<input type="hidden" name="t_mark[]" class="form-control" value="'.$ref_t_marks.'" />';

                echo '<td>'.$hd_txt.'<input type="hidden" name="e_result[]" class="form-control dtimer" value="'.$ref_p_status.'" readonly tabindex="-1" /></td></tr>';


                $scount++;
               }
               }
               echo '</tbody></table></div></div>
               <div class="form-group" >
              <div class="col-sm-offset-2 col-sm-10">
                  <button class="btn btn-danger btn-lg" name="Submit" type="submit" value="Update"><i class="uil uil-database  me-2"></i> Approved</button>
                  <input type="hidden" name="form_reset" value="'.date('His').rand(0000,1111).'" />
              </div>
          </div>
          ';
               }

          }

             echo $report ?>
           <div class="form-group" >
       </div>
        </div>
       </div>
       </section>







                    </form>
                    </aside>
				<!-- last div container-->	 
	
		 </div>
      </div>
      </div>
      <!--main content end-->
  </div>
  
  
  
  
  
            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            <script>document.write(new Date().getFullYear())</script> &copy; <?PHP  echo ADMIN_TITLE ?>.
                        </div>
                   
                    </div>
                </div>
            </footer>
        </div>
        <!-- end main content-->

    </div>
    <!-- END layout-wrapper -->
    <?PHP     echo $basic_theme_details_array['theme']; ?>
<span id="mark_sheet_container" style="display:none;"><?PHP echo $print_container ?></span>
<?PHP
   echo $basic_js_details_array['basic']; ?>
   <script>
   function calculateTotal(rid)
   {
   var i_max=document.getElementById("i_max").value;
   var v_max=document.getElementById("v_max").value;
   var e_max=document.getElementById("e_max").value;
   var p_min=document.getElementById("p_min").value;


   var i_mark=document.getElementsByName("i_mark[]");
   var v_mark=document.getElementsByName("v_mark[]");
   var e_mark=document.getElementsByName("e_mark[]");
   var t_mark=document.getElementsByName("t_mark[]");
   var e_result=document.getElementsByName("e_result[]");
   var v_tmp=document.getElementsByName("v_tmp[]");

   var tot_marks=0, cal_flag=0, pass_status='';
   var i_marks=i_mark[rid].value;
   var v_marks=v_mark[rid].value;
   var e_marks=e_mark[rid].value;
   var v_temp=v_tmp[rid].value;
   i_marks=i_marks.trim();
   v_marks=v_marks.trim();
   e_marks=e_marks.trim();
   v_temp=v_temp.trim();

   if(i_marks.toLowerCase()=='a' || i_marks.toLowerCase()=='na' || (!isNaN(i_marks) && i_marks!=''))
   {

     if(i_marks.toLowerCase()=='a'){
          i_mark[rid].value='A';
          cal_flag++;
     }
     else if(i_marks.toLowerCase()=='na'){
          i_mark[rid].value='NA';
          cal_flag++;
     }
     else {
     i_marks=parseFloat(i_marks);
     if(i_marks>i_max)
     i_mark[rid].value='';
     else{
     tot_marks+=i_marks;
     cal_flag++;
     }
     }
   }
      if(v_marks.toLowerCase()=='a' || v_marks.toLowerCase()=='na' || (!isNaN(v_marks) && v_marks!=''))
   {

     if(v_marks.toLowerCase()=='a'){
          v_mark[rid].value='A';
          cal_flag++;
     }
     else if(v_marks.toLowerCase()=='na'){
          v_mark[rid].value='NA';
          cal_flag++;
     }
     else {
     v_marks=parseFloat(v_marks);
     if(v_marks>v_max)
     v_mark[rid].value='';
     else{
     tot_marks+=v_marks;
     cal_flag++;
     }
     }
   }
   if(v_temp.toLowerCase()=='a' || v_temp.toLowerCase()=='na' || (!isNaN(v_temp) && v_temp!=''))
   {

     if(v_temp.toLowerCase()=='a'){
          v_tmp[rid].value='A';
          cal_flag++;
     }
     else if(v_temp.toLowerCase()=='na'){
          v_tmp[rid].value='NA';
          cal_flag++;
     }
     else {
     v_temp=parseFloat(v_temp);
     if(v_temp>20)
     v_tmp[rid].value='';
     
     }
   }
   if(e_marks.toLowerCase()=='a')
   {
     tot_marks='A';
     cal_flag++;
   }
   else if(e_marks.toLowerCase()=='na')
   {
     tot_marks='NA';
     cal_flag++;
   }
   else if(!isNaN(e_marks) && e_marks!='')
   {
     e_marks=parseFloat(e_marks);
     if(e_marks>e_max)
     e_mark[rid].value='';
     else{
     tot_marks+=e_marks;
     cal_flag++;
     }
   }
   if(cal_flag==3)
   {
      if(tot_marks=='A')
         pass_status='AB';
      else if(tot_marks=='NA')
         pass_status='NA';
      else if(tot_marks<p_min)
         pass_status='FAIL';
      else if(tot_marks>=p_min)
         pass_status='PASS';
   }
   else {
          tot_marks='';
          pass_status='';
   }
   t_mark[rid].value=tot_marks;
   e_result[rid].value=pass_status;

   }

   function validatemarks(xxxxx) {
    var numval = xxxxx.value;
    curphonevar = numval.replace(/[\\B-MOZb-mo-z!"$%^&+\- *_={};:'@#~,\/<>?|`\]\[]/g,'');
    if((curphonevar.indexOf('N')>=0 && curphonevar.indexOf('A')>=0)  || (curphonevar.indexOf('n')>=0 && curphonevar.indexOf('a')>=0))
    curphonevar='NA';
    else if(curphonevar.indexOf('A')>=0 || curphonevar.indexOf('a')>=0)
    curphonevar='A'; 
    xxxxx.value = curphonevar;
    var maintainplus = '';
    xxxxx.focus;
}

   </script>

  </body>
</html>
