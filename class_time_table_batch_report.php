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
                    $sql_exam=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id,exam_name, exam_internal, exam_viva, exam_external, mark_option FROM  cia_setup WHERE del=1 AND course_name="'.$course_name.'" AND academic_year="'.$ac_year.'"  AND academic_type="'.$atype.'" ORDER BY id ASC');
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
         if($category_type_ref=='Clinical'){
           $s2=' checked ';
           $cat_type.='AND (B.subject_category=5 OR B.subject_category=20)';
         }
           else {
           $s1=' checked ';
           $cat_type.='AND B.subject_category=4';
           }
           ?>
         <div class="form-group">
             <div>
                 <label for="course_name" class="control-label col-sm-3">Subject Category</label>
                 <div class="col-sm-8">
             <label><input name="a_pass_type" onclick="this.form.submit();" type="radio" id="a_pass_type1" <?PHP echo $s1 ?>  value="Theory" /> Theory</label>
              <label><input name="a_pass_type" onclick="this.form.submit();" type="radio" id="a_pass_type2" <?PHP echo $s2 ?>  value="Clinical" /> Clinical</label></div></div></div>
         <?PHP
         
        
           if($ref_academic_year && $ref_course_name && $ref_academic_type  && $ref_exam_id)
          { ?> <div class="form-group "><label class="col-sm-3"></label> <div class="col-sm-3">
    <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','marks_style_id')" /></div></div>
          <?PHP

          $att_header=array();
          $att_header[0]='Result Analysis : '.  $ref_academic_year;
          $att_header[1]=$ref_exam_label['exam_name'].' - '.$ref_exam_label['course'].' - '.$ref_academic_type;
          callPrintHeader($att_header,'1');



 }  
        $batchstr=array('1' => 'A','2' => 'B','3' => 'C','4' => 'D','5' => 'E','6' => 'F','7' => 'G','8' => 'H','9' => 'I','10' => 'J','11' => 'K','12' => 'L','1,2' => 'A,B','3,4' => 'C,D','1,3' => 'A,C','2,4' => 'B,D');  
         ?>
         
         <div class="form-group ">
         <div  id="att_report_span">
          <?PHP   $sql_section='SELECT * FROM basic_setup_course_tb WHERE course_name="'.$ref_course_name.'" '.$pg_authetication_str.' AND del=1 ORDER BY course_name ASC';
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
              
              for($i=1;$i<=$total_semester;$i++)
              {
                  $ref_course_id=$c_id;
              $ref_current_year=$i;
             
             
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

         $sql_section="SELECT  DISTINCT(B.subject_id), B.short_subject_name, B.subject_category,  A.internal_max, A.viva_max, A.external_max  FROM cia_schedule_tb AS A INNER JOIN basic_subject_marks_tb AS B ON A.subject_id=B.subject_id  INNER JOIN basic_setup_subject_tb AS C ON C.id=B.rid WHERE A.del=1 AND B.del=1 AND A.academic_year ='$ref_academic_year' $cat_type AND A.current_year ='$ref_current_year'  AND A.academic_type ='$ref_academic_type'  AND A.course_id ='$ref_course_id' AND  A.exam_name='$ref_exam_id' AND C.del=1 AND C.academic_year='$ref_academic_year' AND C.course_id='$ref_course_id' AND C.semester_no='$ref_current_year' AND C.subject_enable=1 ORDER BY C.subject_order+0 ASC";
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
       //   $subject_id_string.='<th width="20"><div class="att_vtext">'.$c_subject_id.'</div></th>';
          if($ref_exam_option['exam_tmark']>1)
          {


            $colspan=0;
            if($ref_exam_option['exam_internal']==1 && $c_internal_max>0)
            {
              $ref_sub_allow[$c_subject_id]['I']=1;
             // $subject_id_string2.='<th height="15" align="center"> I<small><br>'.$c_internal_max.'</small> </th>';
              $colspan++;
            }
            
            

            $subject_id_string1.='<th height="15" style="width: 70px;"> '.$c_subject_name.' </th>';



          }
          
         }
         $subject_details='<h4>'.$ref_current_year.' Year - '.$degree_name.'</h4>';
       if($category_type_ref=='Clinical'){
              $subject_details.='
          <table border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
           <thead><tr bgcolor="#CCCCCC">
           <th width="120" nowrap >Student Name</th>
           '.$subject_id_string1.'
           </tr>'.($subject_id_string2?'<tr  bgcolor="#CCCCCC">'.$subject_id_string2.'</tr>':'').'</thead><tbody>';

           $f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.exam_date) FROM cia_schedule_tb AS A INNER JOIN basic_subject_marks_tb AS B ON A.subject_id=B.subject_id WHERE A.del=1 AND B.del=1 AND A.academic_year ='$ref_academic_year' $cat_type AND A.current_year ='$ref_current_year'  AND A.academic_type ='$ref_academic_type'  AND A.course_id ='$ref_course_id' AND  A.exam_name='$ref_exam_id' ORDER BY exam_date ASC");
           $student_regno=array();
           $counter=0;
           while(($row_stu=mysqli_fetch_array($f_result_stu))!=false)
           {
                 $y_exam_date=$row_stu['exam_date'];
                 $h_exam_date=date('d-m-Y',strtotime($y_exam_date));
                 
                 
                   $subject_details.='<tr>
                 <td align="center">'.$h_exam_date.' / '.substr(date('l',strtotime($h_exam_date)),0,3).'</td>';
                 foreach($subject_id_list as $subid)
                 {
                   $sql_marks='SELECT batch_no FROM cia_schedule_tb WHERE del=1 AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND exam_date="'.$y_exam_date.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND subject_id="'.$subid.'" ';
                   $result_marks=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_marks);
                   $row_marks=mysqli_fetch_array($result_marks);
                   $sch_batch=$row_marks['batch_no'];
                  $bstr=$batchstr[$sch_batch];

                 if($ref_sub_allow[$subid]>1)
                 
                 $subject_details.='<td align="center">'.$bstr.'</td>';
                 } 
                 $subject_details.='</tr>';
                 $counter++;
           } 

}
else {
              $subject_details.='
          <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
           <thead><tr bgcolor="#CCCCCC">
           <th width="120" nowrap >Date/Day</th>
           <th width="120" nowrap >Time</th>
           <th width="120" nowrap >Subject | Category</th>
           </tr></thead><tbody>';

           $f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  DISTINCT(A.exam_date), B.subject_name, B.short_subject_name,A.exam_session FROM cia_schedule_tb AS A INNER JOIN basic_subject_marks_tb AS B ON A.subject_id=B.subject_id  INNER JOIN basic_setup_subject_tb AS C ON C.id=B.rid WHERE A.del=1 AND B.del=1 AND A.academic_year ='$ref_academic_year' AND B.subject_category=4 AND A.current_year ='$ref_current_year'  AND A.academic_type ='$ref_academic_type'  AND A.course_id ='$ref_course_id' AND  A.exam_name='$ref_exam_id' AND C.del=1 AND C.academic_year='$ref_academic_year' AND C.course_id='$ref_course_id' AND C.semester_no='$ref_current_year' AND C.subject_enable=1 ORDER BY C.subject_order+0 ASC");
           $student_regno=array();
           $counter=0;
           while(($row_stu=mysqli_fetch_array($f_result_stu))!=false)
           {
                 $y_exam_date=$row_stu['exam_date'];
                 $y_sub_name=$row_stu['short_subject_name'];
                // $y_sub_cat=$row_stu['subject_category'];
                 $y_exam_session=$row_stu['exam_session'];
                 
                 $h_exam_date=date('d-m-Y',strtotime($y_exam_date));
                 if($y_exam_session=='FN')$y_examsession='08:30am to 12:30pm';
                 else $y_examsession='01:30pm to 04:30pm';
                 
                   $subject_details.='<tr>
                 <td align="center">'.$h_exam_date.' / '.substr(date('l',strtotime($h_exam_date)),0,3).'</td>
                 <td align="center">'.$y_examsession.'</td>
                 <td align="center">'.$y_sub_name.'</td>';
          //       <td align="center">'.$y_sub_name.' | '.$subject_category_array[$y_sub_cat].'</td>';
                 
                 $subject_details.='</tr>';
                 $counter++;
           } 

}

echo $subject_details.'</tr></table></div>';
            
              }
              
             } 
            $batch_str++;
            $total_student+=$count;
            echo '</br>
             <table cellpadding="0" cellspacing="0" border="0" width="100%"  style="font-family: bookman antique;text-align: center;padding: 20px;height: 150px;">
             <tr>
             <td nowrap="nowrap" valign="bottom" >
    	      <p style="font-family: bookman antique;font-size: 15px;text-align: left;padding-left: 150px;padding-bottom: 50px;"><strong></strong></p></td>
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
