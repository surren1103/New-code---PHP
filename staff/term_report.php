<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']!='POST')
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
$exam_name_ref=$_POST['exam_name'];
$course_name_ref=$_POST['course_name'];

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
  $sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.dept_id FROM  dept_auth AS A INNER JOIN staff_profile_tb AS B ON A.dept_hod=B.id WHERE A.del=1 AND B.del=1 AND B.staff_id="'.$a_username.'" '));
  $sql_staff_list=explode(',', $sql_desig[0]);
//  echo $sql_desig;
  $staff_id_search_str='';
  foreach($sql_staff_list as $a_sid)
  {
    $a_sid=trim($a_sid);
    if($a_sid){
      $staff_id_search_str.=' '.$opt.'department="'.$a_sid.'" OR';
    }
  }
  if($staff_id_search_str)
    $staff_id_search_str=' AND ('.substr($staff_id_search_str,0,-2).') ';
  return $staff_id_search_str;
}

function pgAuthentication($preTxt)
{
  $staff_id_search_str='';
  
  $a_username=$_SESSION['stclgusername_login'];
  $sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.dept_pg FROM  dept_authentication AS A INNER JOIN web_account_setup AS B ON A.user_id=B.id WHERE A.del=1 AND B.del=1 AND B.member_id="'.$a_username.'" '));
  $sql_staff_list=explode(',', $sql_desig[0]);
  foreach($sql_staff_list as $a_sid)
  {
    $a_sid=trim($a_sid);
    if($a_sid){
      $staff_id_search_str.=' '.$preTxt.'="1" OR '.$preTxt.'="'.$a_sid.'" OR '.$preTxt.' LIKE "'.$a_sid.',%" OR '.$preTxt.' LIKE "%,'.$a_sid.'" OR '.$preTxt.' LIKE "%,'.$a_sid.',%" OR';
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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>
<style>
.marks{ width:50px; padding-left:5px; padding-right:2px;}
.ms-drop {width: 250px; }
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
             <label for="course_name" class="control-label col-sm-2">Exam <span class="text-danger" >*</span></label>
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
          $ref_exam_label=array();
          $ref_exam_option=array();
          $exam_name_array=array();
         $sql_dept="SELECT * FROM  cia_exam_name WHERE del=1  ORDER BY exam_order ASC";
         $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_dept);
         while(($row_dept=mysqli_fetch_array($result_dept))!=false)
         {
         $r_e_name=$row_dept['exam_name'];
         $r_id=$row_dept['id'];
         $r_exam_month=$row_dept['exam_month'];
         $r_e_name=stripslashes($r_e_name).($r_exam_month?" ($r_exam_month)":'');
         $exam_name_array[$r_id]=$r_e_name;
         }
         $exam_name_string=' academic_year="'.$academic_year_array['U.G']['regular'].'" OR 
         academic_year="'.$academic_year_array['U.G']['additional'].'" OR 
         academic_year="'.$academic_year_array['P.G']['regular'].'" OR';
         foreach($academic_year_array['EXAM'] as $eac_year)
         $exam_name_string.=' academic_year="'.$eac_year.'" OR';
         $exam_name_string=' AND ('.substr($exam_name_string,0,-2).') ';

           $sql_section='SELECT DISTINCT(course_name) FROM basic_setup_course_tb WHERE  del=1 ORDER BY c_order ASC';
             $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
             $atype_array=array('regular' => 'Regular', 'additional' => 'Additional');
             while(($row_section=mysqli_fetch_array($result_section))!=false)
               {
                $course_name=$row_section['course_name'];

                foreach($atype_array as $atype => $alabel)
                {
                  $sql_acyear=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT DISTINCT(academic_year) FROM  cia_setup WHERE del=1 AND course_name="'.$course_name.'" AND academic_type="'.$atype.'" '.$exam_name_string.' ORDER BY academic_year DESC');
                  while(($row_acyear=mysqli_fetch_array($sql_acyear))!=false)
                  {
                    $ac_year=$row_acyear[0];
                    $sql_exam=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id,exam_name, exam_internal, exam_viva, exam_external, mark_option FROM  cia_setup WHERE del=1 AND course_name="'.$course_name.'" AND academic_year="'.$ac_year.'"  AND academic_type="'.$atype.'" AND exam_status="0" ORDER BY id ASC');
                      if(mysqli_num_rows($sql_exam)>0){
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
                     $ref_exam_option['exam_tmark']=$exam_internal+$exam_viva+$exam_external;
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
// $pg_authetication_str=pgAuthentication('course_department'); 
             $sql_section='SELECT * FROM basic_setup_course_tb WHERE course_name="'.$ref_course_name.'" '.$pg_authetication_str.'  AND del=1 ORDER BY course_name ASC';
             $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
             while(($row_section=mysqli_fetch_array($result_section))!=false)
             {
              $c_id=$row_section['id'];
              $total_semester=$row_section['total_semester'];
              $degree_name=$row_section['degree_name'];
              $degree_short_name=$row_section['degree_short_name'];
              $department_name=$row_section['department_name'];
              $department_short_name=$row_section['department_short_name'];

              $degree_name=stripslashes($degree_name);
              $department_name=stripslashes($department_name);
              echo '<label for="course_name" class="control-label col-sm-2">'.$degree_name.' | '.$department_short_name.' | '.$ref_academic_year.'</label><div class="col-sm-10">';
              for($i=1;$i<=$total_semester;$i++)
              {
              if($course_name_ref==$c_id.'___'.$i)
              {
              $ref_course_id=$c_id;
              $ref_current_year=$i;

              if(trim($department_name)!='' && trim($department_name)!='-')
              $department_name=' - '.$department_name;
              else
              $department_name='';

              $ref_exam_label['course']=convertNYear($i, $ref_course_name).' - '.$degree_name.$department_name;
              echo ' <label><input class="form-check-input" type="radio" name="course_name" onclick="this.form.submit();" value="'.$c_id.'___'.$i.'" checked> '.$i.' Year </label> ';
              }
              else
              echo ' <label><input class="form-check-input" type="radio" name="course_name" onclick="this.form.submit();" value="'.$c_id.'___'.$i.'"> '.$i.' Year </label> ';
              }
              echo '</div>';
             }
               ?>
         </div>
         <div class="form-group"  id="f_status">
          <div class="col-sm-offset-2 col-sm-3">
              <button class="btn btn-danger btn-lg" name="Submit" type="submit" value="Update"><i class="uil uil-process  me-2"></i> Go</button>
              <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
          </div>
          <?PHP
           if($ref_academic_year && $ref_course_name && $ref_academic_type  && $ref_exam_id && $ref_course_id && $ref_current_year)
          { ?> <div class="col-sm-3">
    <button type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','')" ><i class="uil uil-print  me-2"></i> Print</button></div>
          <?PHP


          $att_header=array();
          $att_header[0]=$ref_exam_label['exam_name'];  // "dddd".$ref_exam_label['exam_name'];  (or) "<span style='font-size:10px; color:#666;'>Add Text</span>".$ref_exam_label['exam_name']; 
          $att_header[1]=$ref_academic_year;
          callPrintHeader($att_header,'1');

           

 } ?>
          </div>
         <?PHP
          if($ref_academic_year && $ref_course_name && $ref_academic_type  && $ref_exam_id && $ref_course_id && $ref_current_year)
         {
         ?>
         <div class="form-group ">
         <div class="col-sm-10" id="att_report_span">
         <?PHP
         $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, category_name  FROM  subject_master WHERE del=1 ");
         while(($row_dept=mysqli_fetch_array($result_dept))!=false)
         {
         $r_department_name=$row_dept['category_name'];
         $r_id=$row_dept['id'];
         $r_department_name=stripslashes($r_department_name);
         $subject_category_array[$r_id]=$r_department_name;
         }
$staff_authentication_str=staffAuthentication("B.");
         $sql_section="SELECT  DISTINCT(B.subject_id), B.short_subject_name, B.subject_category,  A.internal_max, A.viva_max, A.external_max  FROM cia_schedule_tb AS A INNER JOIN basic_subject_marks_tb AS B ON A.subject_id=B.subject_id  INNER JOIN basic_setup_subject_tb AS C ON C.id=B.rid WHERE A.del=1 AND B.del=1 AND A.academic_year ='$ref_academic_year'  AND A.current_year ='$ref_current_year'  AND A.academic_type ='$ref_academic_type'  AND A.course_id ='$ref_course_id' AND  A.exam_name='$ref_exam_id' AND C.del=1 AND C.academic_year='$ref_academic_year' $staff_authentication_str AND C.course_id='$ref_course_id' AND C.semester_no='$ref_current_year' AND C.subject_enable=1 ORDER BY C.subject_order+0 ASC";
         $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
         $subject_id_list=array();
         $ref_sub_allow=array();
         $subject_id_string='';
         $subject_id_string1='';
         $subject_id_string2='';
         while(($row_section=mysqli_fetch_array($result_section))!=false)
         {
          $c_subject_id=$row_section[0];
          $c_subject_name=$row_section[1];
          $c_subject_cat=$row_section[2];
          $c_internal_max=$row_section[3];
          $c_viva_max=$row_section[4];
          $c_external_max=$row_section[5];

          $c_subject_id=stripslashes($c_subject_id);
          $c_subject_name=stripslashes($c_subject_name);
          $c_subject_category=$subject_category_array[$c_subject_cat];

          $subject_id_list[]=$c_subject_id;
          $subject_id_string.='<th width="20"><div class="att_vtext">'.$c_subject_id.'</div></th>';
          if($ref_exam_option['exam_tmark']>1)
          {


            $colspan=0;
            if($ref_exam_option['exam_internal']==1 && $c_internal_max>0)
            {
              $ref_sub_allow[$c_subject_id]['I']=1;
              $subject_id_string2.='<th height="15" style="text-align: center;"> I<small><br>'.$c_internal_max.'</small> </th>';
              $colspan++;
            }
            if($ref_exam_option['exam_viva']==1 && $c_viva_max>0)
            {
              $ref_sub_allow[$c_subject_id]['V']=1;
              $subject_id_string2.='<th height="15" style="text-align: center;"> V<small><br>'.$c_viva_max.'</small> </th>';
              $colspan++;
            }
            if($ref_exam_option['exam_external']==1 && $c_external_max>0)
            {
              $ref_sub_allow[$c_subject_id]['E']=1;
              $subject_id_string2.='<th height="15" style="text-align: center;"> '.substr($c_subject_category,0,1).'<small><br>'.$c_external_max.'</small> </th>';
              $colspan++;
            }
            if($ref_sub_allow[$c_subject_id]>1)
            {
             $subject_id_string2.='<th height="15" style="text-align: center;"> #T<small><br>'.($c_internal_max+$c_viva_max+$c_external_max).'</small> </th>';
              $colspan++;
            }

            $subject_id_string1.='<th height="15" style="text-align: center;" '.($colspan?'colspan="'.$colspan.'"':'').'> '.$c_subject_name.' </th>';



          }
          else {
               if($ref_exam_option['exam_internal']==1 && $c_internal_max>0)
                 $ref_sub_allow[$c_subject_id]['I']=1;
               if($ref_exam_option['exam_viva']==1 && $c_viva_max>0)
                 $ref_sub_allow[$c_subject_id]['V']=1;
               if($ref_exam_option['exam_external']==1 && $c_external_max>0)
                 $ref_sub_allow[$c_subject_id]['E']=1;

            $subject_id_string1.='<th width="20"><div class="att_vtext">'.$c_subject_id.'</div></th>';
          }
         }

          $subject_details=' 
          <h4>'.$ref_exam_label['course'].' | '.$ref_academic_year.' - '.$ref_academic_type.'</h4>';

              $subject_details.='
          <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
           <thead><tr bgcolor="#CCCCCC">
           <th width="30" height="60" rowspan="2">#</th>
           <th width="60" nowrap rowspan="2">Roll No</th>
           <th width="80" nowrap rowspan="2">Reg No</th>
           <th width="150" nowrap rowspan="2">Student Name</th>
           '.$subject_id_string1.'
           </tr>'.($subject_id_string2?'<tr  bgcolor="#CCCCCC">'.$subject_id_string2.'</tr>':'').'</thead><tbody>';


           $sql_sub='SELECT GROUP_CONCAT( roll_no SEPARATOR ",") FROM cia_batch_tb WHERE del=1 AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND academic_type="'.$ref_academic_type.'" AND current_year="'.$ref_current_year.'" ';
           $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
           $row_section=mysqli_fetch_array($result_sub);
           $roll_no=$row_section[0];
           $reg_no_string='';
           $student_regno_list=explode(',',$roll_no);
           $reg_no_tmp=implode("' OR register_no='",$student_regno_list);
           if(trim(str_replace("' OR register_no='",'',$reg_no_tmp)))
           $reg_no_string=" AND (register_no='$reg_no_tmp') ";

           $f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT uregister_no, register_no, student_name, student_initial FROM student_profile_tb WHERE del=1 $reg_no_string ORDER BY academic_year DESC, uregister_no ASC");
           $student_regno=array();
           $counter=0;
           while(($row_stu=mysqli_fetch_array($f_result_stu))!=false)
           {
                 $register_no=$row_stu['register_no'];
                 $uregister_no=$row_stu['uregister_no'];
                 $student_name=$row_stu['student_name'];
                 $student_initial=$row_stu['student_initial'];
                 $student_name=trim(stripslashes($student_name.' '.$student_initial));
                   $subject_details.='<tr>
                 <td >'.($counter+1).'</td>
                 <td >'.$register_no.'</td>
                 <td >'.$uregister_no.'</td>
                 <td nowrap>'.$student_name.'</td>
                 ';
                 foreach($subject_id_list as $subid)
                 {
                   $sql_marks='SELECT i_marks, v_marks, e_marks, t_marks FROM cia_marks_tb WHERE del=1 AND exam_name="'.$ref_exam_id.'" AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND subject_id="'.$subid.'" AND register_no="'.$register_no.'" ';
                   $result_marks=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_marks);
                   $row_marks=mysqli_fetch_array($result_marks);
                   $i_marks=$row_marks['i_marks'];
                   $v_marks=$row_marks['v_marks'];
                   $e_marks=$row_marks['e_marks'];
                   $t_marks=$row_marks['t_marks'];


                 if($ref_exam_option['exam_tmark']>1)
                 {
                   if($ref_sub_allow[$subid]['I']==1)
                    $subject_details.='
                    <td bgcolor="#F4F4F4" style="text-align: center;">'.$i_marks.'</td>';
                   if($ref_sub_allow[$subid]['V']==1)
                    $subject_details.='
                    <td bgcolor="#E4E4E4" style="text-align: center;">'.$v_marks.'</td>';
                   if($ref_sub_allow[$subid]['E']==1)
                    $subject_details.='
                    <td bgcolor="#D4D4D4" style="text-align: center;">'.$e_marks.'</td>';

                 }

                 if($ref_sub_allow[$subid]>1)
                 $subject_details.='<td style="text-align: center;">'.$t_marks.'</td>';
                 }
                 $subject_details.='
                 </tr>';
                 $counter++;
           }



          $subject_details.='</table>';

         echo $subject_details;
     ?>

                                               </div>
                                               </div>


     <?PHP }
          } ?>

<?PHP   echo $report ?>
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
<span id="update_script">  </span>
 <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker']; ?>
<script>
$(document).ready(function() {
  $(".calendar").datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0   });
});
</script>
  </body>
</html>
