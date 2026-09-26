<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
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
$a_username=$_SESSION['empusername_login'];
$exam_name_ref=$_POST['exam_name'];
$course_name_ref=$_POST['course_name'];

$category_type_ref=$_REQUEST['a_pass_type'];
$session_type_ref=$_REQUEST['a_session_type'];

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];
$academic_year_exam=$row_c_academic['exam_academic_year'];
$academic_year_array['EXAM']=explode(',',$academic_year_exam);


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

function pgAuthentication($preTxt)
{
  $staff_id_search_str='';
  
  $a_username=$_SESSION['empusername_login'];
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
	<?PHP   echo $basic_style_details_array['basic']; ?>
<style>
.marks{ width:50px; padding-left:5px; padding-right:2px;}
.ms-drop {width: 250px; }
</style>
  </head>
  <body>
  <section id="container" >
      <!--header start-->
      <?PHP   require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP   require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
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

      <section class="panel">
       <div class="panel-body">
       <div class="form">
         <div class="form-group ">
             <label for="course_name" class="control-label col-sm-2">Exam <span class="text-danger" >*</span></label>
             <div class="col-sm-3">
          <select name="exam_name" id="exam_name" class="form-control"  onchange="this.form.submit();">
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
                  $sql_acyear=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT DISTINCT(academic_year) FROM  cia_setup WHERE del=1 AND course_name="'.$course_name.'" AND academic_type="'.$atype.'"  '.$exam_name_string.' ORDER BY academic_year DESC');
                  while(($row_acyear=mysqli_fetch_array($sql_acyear))!=false)
                  {
                    $ac_year=$row_acyear[0];
                    $sql_exam=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id,exam_name, exam_internal, exam_viva, exam_external, mark_option,session_fn,session_an FROM  cia_setup WHERE del=1 AND course_name="'.$course_name.'" AND academic_year="'.$ac_year.'"  AND academic_type="'.$atype.'" ORDER BY id ASC');
                    if(mysqli_num_rows($sql_exam)>0){
                    echo '<optgroup label="'.$course_name.' | '.$ac_year.' ('.$alabel.')">';
                    while(($row_exam=mysqli_fetch_array($sql_exam))!=false)
                    {
                      $exam_id=$row_exam[0];
                      $exam_name1=$row_exam[1];
                 			$exam_internal=$row_exam[2];
                 			$exam_viva=$row_exam[3];
                 			$exam_external=$row_exam[4];
                 			$mark_option=$row_exam[5];
                 			$fn_ses=$row_exam[6];
                 			$an_ses=$row_exam[7];
                              $exam_name=$exam_name_array[$exam_name1];
                      if($exam_name_ref==$exam_id)
                    {
                     $ref_academic_year=$ac_year;
                     $ref_course_name=$course_name;
                     $ref_academic_type=$atype;
                     $ref_exam_id=$exam_id;
                     $ref_exam_label['exam_name']=$exam_name1;
                     $ref_exam_option['exam_internal']=$exam_internal;
                     $ref_exam_option['exam_viva']=$exam_viva;
                     $ref_exam_option['exam_external']=$exam_external;
                     $ref_exam_option['exam_tmark']=$exam_internal+$exam_viva+$exam_external;
                     $ref_exam_option['mark_option']=$mark_option;
                     $ref_fn_ses=$fn_ses;
                     $ref_an_ses=$an_ses;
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
         if($category_type_ref=='Clinical'){
           $s2=' checked ';
           $cat_type.='AND B.subject_category!=4';
         }
           else {
           $s1=' checked ';
           $cat_type.='AND B.subject_category=4';
           }
           
           if($session_type_ref=='Afternoon'){
           $f2=' checked ';
           $session_type='AN';
         }
           else {
           $f1=' checked ';
           $session_type='FN';
           }
           ?>
         <div class="form-group">
             <div>
                 <label for="course_name" class="control-label col-sm-3">Subject Category</label>
                 <div class="col-sm-8">
             <label><input name="a_pass_type" onclick="this.form.submit();" type="radio" id="a_pass_type1" <?PHP echo $s1 ?>  value="Theory" /> Theory</label>
              <label><input name="a_pass_type" onclick="this.form.submit();" type="radio" id="a_pass_type2" <?PHP echo $s2 ?>  value="Clinical" /> Clinical</label></div></div>
              
              <div>
                 <label for="course_name" class="control-label col-sm-3">Exam Session</label>
                 <div class="col-sm-8">
             <label><input name="a_session_type" onclick="this.form.submit();" type="radio" id="a_session_type1" <?PHP echo $f1 ?>  value="Forenoon" /> Morning</label>
              <label><input name="a_session_type" onclick="this.form.submit();" type="radio" id="a_session_type2" <?PHP echo $f2 ?>  value="Afternoon" /> Afternoon</label></div></div>
              
              
              </div>
         <?PHP
         
        
           if($ref_academic_year && $ref_course_name && $ref_academic_type  && $ref_exam_id)
          { ?> <div class="form-group "><label class="col-sm-3"></label> <div class="col-sm-3">
    <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','marks_style_id')" /></div></div>
          <?PHP

          $att_header=array();
          $att_header[0]=$ref_course_name.' - '.ucfirst($ref_academic_type).' Batch - '.$ref_academic_year;
      //    $att_header[1]=$ref_academic_year;
          callPrintHeader($att_header,'1');



 }  
        $batchstr=array('1' => 'A','2' => 'B','3' => 'C','4' => 'D','5' => 'E','6' => 'F','7' => 'G','8' => 'H','9' => 'I','10' => 'J','11' => 'K','12' => 'L','1,2' => 'A,B','3,4' => 'C,D','1,3' => 'A,C','2,4' => 'B,D');  
        $words=array('1' => 'First Terminal','2' => 'Second Terminal','3' => 'Third Terminal','4' => 'Fourth Terminal','5' => 'University')
         ?>
         
         <div class="form-group ">
         <div  id="att_report_span">
          <?PHP  
          
          $staff_order=getstaffOrder();
     $staff_order_str="";
     if($staff_order)
     $staff_order_str=" ORDER BY FIELD(id, $staff_order)";
     
          $invigilator_string_ref='';
           $invigilator_input_ref='';
           $sql_invigilator='SELECT * FROM staff_profile_tb WHERE del=1 AND job_category=255 AND (releaving_date ="0000-00-00" OR releaving_date>DATE(NOW())) '.$staff_order_str.' ';
           $result_invigilator=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_invigilator);
           while(($row_invigilator=mysqli_fetch_array($result_invigilator))!=false)
           {
           $e_st_id=$row_invigilator['id'];
           $e_staff_id=$row_invigilator['staff_id'];
           $e_staff_name=$row_invigilator['staff_name'];
           $e_staff_initial=$row_invigilator['staff_initial'];
           $e_staff_title=$row_invigilator['staff_title'];

           $e_staff_id=stripslashes($e_staff_id);
           $e_staff_name=stripslashes($e_staff_name);
           $e_staff_initial=stripslashes($e_staff_initial);
           $e_staff_title=stripslashes($e_staff_title);
           $e_staff_name=trim($e_staff_title.' '.$e_staff_name.' '.$e_staff_initial);
           $invigilator_array[$e_st_id]=$e_staff_name;
           $invigilator_string_ref.='<option value="'.$e_st_id.'" selected>'.$e_staff_name.'</option>';
           $invigilator_input_ref.=$e_st_id.',';
          
           }
          
          
          
          $sql_section='SELECT * FROM basic_setup_course_tb WHERE course_name="'.$ref_course_name.'" '.$pg_authetication_str.' AND del=1 ORDER BY course_name ASC';
           //  echo $sql_section;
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
              
         $ref_exam_label['course']=$degree_name;
                  $ref_course_id=$c_id;
         //     $ref_current_year=$i;
             
             
             echo '<div class="col-sm-12">
                   <section>';
               
               
$result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, category_name  FROM  subject_master WHERE del=1 ");
         while(($row_dept=mysqli_fetch_array($result_dept))!=false)
         {
         $r_department_name=$row_dept['category_name'];
         $r_id=$row_dept['id'];
         $r_department_name=stripslashes($r_department_name);
         $subject_category_array[$r_id]=$r_department_name;
         }

       
         $subject_details='<h4 style="text-align:center;line-height:25px;">'.$words[$ref_exam_label['exam_name']].' Examination Invigilation Schedule</h4>';
       if($category_type_ref=='Theory'){
              

              $subject_details.='
          <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
           <thead><tr bgcolor="#CCCCCC">
           
           <th width="40%" style="vertical-align: middle;" >Subject</th>
           <th width="10%" style="vertical-align: middle;" >No of Candidates</th>
           <th width="25%" style="vertical-align: middle;" >Invigilator Staff Name</th>
           <th width="25%" style="vertical-align: middle;" >Signature</th>
           </tr></thead><tbody>';

           $f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  DISTINCT(A.exam_date),A.exam_session FROM cia_schedule_tb  AS A INNER JOIN basic_subject_marks_tb AS B ON A.subject_id=B.subject_id WHERE  A.del=1 AND B.del=1 AND A.academic_year ='$ref_academic_year' AND A.academic_type ='$ref_academic_type' AND B.subject_category=4 AND A.course_id ='$ref_course_id' AND  A.exam_name='$ref_exam_id' AND A.exam_session='$session_type'  ORDER BY exam_date ASC");
     //      echo "SELECT  DISTINCT(A.exam_date),A.exam_session FROM cia_schedule_tb  AS A INNER JOIN basic_subject_marks_tb AS B ON A.subject_id=B.subject_id WHERE  A.del=1 AND B.del=1 AND A.academic_year ='$ref_academic_year' AND A.academic_type ='$ref_academic_type' AND B.subject_category=4 AND A.course_id ='$ref_course_id' AND  A.exam_name='$ref_exam_id' AND A.exam_session='$session_type'  ORDER BY exam_date ASC";
           $student_regno=array();
           $counter=0;
           while(($row_stu=mysqli_fetch_array($f_result_stu))!=false)
           {
                 $y_exam_date=$row_stu['0'];
                 $h_exam_date=date('d-m-Y',strtotime($y_exam_date));
                 $y_exam_session=$row_stu['1'];
                 if($y_exam_session=='FN')$h_examsession=$ref_fn_ses;
                 else $h_examsession=$ref_an_ses;  
              //   $y_sub_name=$row_stu['subject_name'];
                // $y_sub_cat=$row_stu['subject_category'];
               
               $subject_details.='<tr>
                 <td colspan="4" style="font-size:15px;height: 40px;text-align:center;vertical-align: middle;font-weight: bold;" >Exam Date : '.$h_exam_date.' / '.substr(date('l',strtotime($h_exam_date)),0,12).' - Session: '.$y_examsession.' Time:'.$h_examsession.'</td></tr>';  
                 
                  
                 
              $f_result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(C.subject_name), B.subject_category,A.current_year,A.invigilator FROM cia_schedule_tb AS A INNER JOIN basic_subject_marks_tb AS B ON A.subject_id=B.subject_id INNER JOIN basic_setup_subject_tb AS C ON C.id=B.rid WHERE A.del=1 AND B.del=1 AND A.academic_year ='$ref_academic_year' AND A.academic_type ='$ref_academic_type' AND A.exam_date='$y_exam_date' AND B.subject_category=4 AND A.course_id ='$ref_course_id' AND  A.exam_name='$ref_exam_id' AND C.del=1 AND C.academic_year='$ref_academic_year' AND C.course_id='$ref_course_id' AND C.subject_enable=1 AND A.exam_session='$session_type' ORDER BY A.exam_session DESC");
              if(mysqli_num_rows($f_result_sub)>0){
                  
                  
                  
               while(($row_sub=mysqli_fetch_array($f_result_sub))!=false)
           {   
          $c_subject_name=$row_sub[0];
          $c_subject_cat=$row_sub[1];
          $c_course_year=$row_sub[2];
          $g_invigilator=$row_sub['3'];
              $g_invigilator_array=array();
              $g_invigilator_array=explode(',',$g_invigilator);
              
             $student_count=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT count(A.id) FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND B.del=1 AND A.course_id='$ref_course_id' AND B.course_id='$ref_course_id' AND B.academic_year='$ref_academic_year'  AND B.current_year='$c_course_year' AND B.academic_batch='$ref_academic_type'"));
          $stu_count=$student_count[0];
              
              
                 
                 $subject_details.='<tr>
                 
                 <td style="vertical-align: middle;padding-left: 15px;"><strong>'.convertNYear($c_course_year).' Year </strong>- '.$c_subject_name.'</td>
                 <td style="vertical-align: middle;text-align: center;">'.$stu_count.'</td>';
                 
            //     $invigilator_opt='<td>';
      foreach($invigilator_array as $keys => $values )
      {
      if(in_array($keys,$g_invigilator_array)==true)
      $invigilator_opt.=$values.'<br>';
      
      }
   //   $invigilator_opt.='</td>';
                 $subject_details.='<td>'.$invigilator_opt.'</td>
                 
                 <td> </td>';
                 
                 
                 $invigilator_opt='';
                 
                 $subject_details.='</tr>';
          
                 
        //    $subject_details.='</tr>';
               
           }
        //   $subject_details.='</td></tr>';
              }
          //    $subject_details.='</tr>';
           } 
            

}

echo $subject_details.'</tr></table></div>';
            
              
              
             } 
            $batch_str++;
            $total_student+=$count;
            echo '</br>
            <div style="font-size: 15px;text-align: left;"><strong>Note:</strong><br>* No Exchange of Invigilation duties permitted. No Leave / Week off is strictly permitted on the day of invigilation.</br>* Invigilators have to report 30 minutes before commencement of exams to the examination hall</div>
             <table cellpadding="0" cellspacing="0" border="0" width="100%"  style="font-family: bookman antique;text-align: center;padding: 20px;height: 150px;">
             
             <tr>
             <td nowrap="nowrap" valign="bottom" >
    	      <p style="font-family: bookman antique;font-size: 15px;text-align: center;padding-bottom: 50px;"><strong>Examination Committee<br></strong>Member Sectratary</p></td>
    	      <td nowrap="nowrap" valign="bottom" >
    	      <p style="font-family: bookman antique;font-size: 15px;text-align: right;padding-right: 150px;padding-bottom: 50px;"><strong>Principal</strong></p></td>
    	      
    	      </tr>
    	      </table>'
               ?>
               </section></div>
               
               
               
         </div>
     </div>
     <?PHP 
          } ?>
<?PHP   echo $report ?>
  </div>
  </div>
  </section>
   </form>
     </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>
<textarea id="marks_style_id" style="display:none;"><?PHP $style_txt="<link href='css/exam.css?v=1' rel='stylesheet' type='text/css' />"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
 <?PHP  echo $basic_js_details_array['basic']; ?>
 <script src="assets/chart-master/Chart.js?v=2"></script>
  </body>
</html>
