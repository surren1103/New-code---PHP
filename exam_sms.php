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
$exam_name_ref=$_POST['exam_name'];
$course_name_ref=$_POST['course_name'];

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];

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
<div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
      <div class="modal-dialog">
          <div class="modal-content">
              <div class="modal-header">
                  <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                  <h4 class="modal-title">Confirm</h4>
              </div>
              <div class="modal-body">

                  Are you sure to send SMS...

              </div>
              <div class="modal-footer">
                  <button data-dismiss="modal" class="btn btn-default" type="button">Close</button>
				  <button type="button" name="Submit" value="Generate" class="btn btn-lg btn-danger" onclick="sendExamMark()">Send SMS</button>
              </div>
          </div>
      </div>
  </div>
                              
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
         $r_e_name=stripslashes($r_e_name);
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
                  $sql_acyear=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT DISTINCT(academic_year) FROM  cia_setup WHERE del=1 AND course_name="'.$course_name.'" AND academic_type="'.$atype.'" AND (academic_year="'.$academic_year_array['U.G']['regular'].'" OR academic_year="'.$academic_year_array['U.G']['additional'].'" OR academic_year="'.$academic_year_array['P.G']['regular'].'") ORDER BY academic_year DESC');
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

              $degree_name=stripslashes($degree_name);
              $department_name=stripslashes($department_name);
              echo '<label for="course_name" class="control-label col-sm-2">'.$degree_name.' | '.$ref_academic_year.'</label><div class="col-sm-10">';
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
              echo ' <label><input type="radio" name="course_name" onclick="this.form.submit();" value="'.$c_id.'___'.$i.'" checked> '.$i.' Year </label> ';
              }
              else
              echo ' <label><input type="radio" name="course_name" onclick="this.form.submit();" value="'.$c_id.'___'.$i.'"> '.$i.' Year </label> ';
              }
              echo '</div>';
             }
               ?>
          </div>
         <?PHP
          if($ref_academic_year && $ref_course_name && $ref_academic_type  && $ref_exam_id && $ref_course_id && $ref_current_year)
         {
         
         $scat_order_str='';
         $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  subject_master WHERE del=1 AND category='Type' ORDER BY category_order ASC");
         while(($row_dept=mysqli_fetch_array($result_dept))!=false)
         {
         $r_department_name=$row_dept['category_name'];
         $r_id=$row_dept['id'];
         $r_department_name=stripslashes($r_department_name);
         $subject_type_array[$r_id]=$r_department_name;
         $scat_order_str.="'$r_id',";
         }
         if($scat_order_str)
         $scat_order_str=", FIELD(B.subject_category,".substr($scat_order_str,0,-1).")";

         $sql_section="SELECT A.exam_date, A.exam_session, A.internal_max, A.viva_max, A.external_max, A.pass_mark, B.subject_id, B.subject_name, B.subject_category, B.rid, C.subject_name, C.short_subject_name FROM cia_schedule_tb AS A INNER JOIN basic_subject_marks_tb AS B ON A.subject_id=B.subject_id  INNER JOIN basic_setup_subject_tb AS C ON C.id=B.rid WHERE A.del=1 AND B.del=1 AND A.academic_year ='$ref_academic_year'  AND A.current_year ='$ref_current_year'  AND A.academic_type ='$ref_academic_type'  AND A.course_id ='$ref_course_id' AND  A.exam_name='$ref_exam_id' AND C.del=1 AND C.academic_year='$ref_academic_year' AND C.course_id='$ref_course_id' AND C.semester_no='$ref_current_year' AND C.subject_enable=1 ORDER BY C.subject_order+0 ASC".$scat_order_str;
         
        
         $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
         $subject_id_list=array();
         $sms_template_format='';
         $final_sms_content_details='';
         while(($row_section=mysqli_fetch_array($result_section))!=false)
         {
          $c_exam_date=$row_section[0];
          $c_exam_session=$row_section[1];
          $c_internal_max=$row_section[2];
          $c_viva_max=$row_section[3];
          $c_external_max=$row_section[4];
          $c_pass_mark=$row_section[5];

          $c_subject_id=$row_section[6];
          $c_subject_name=$row_section[7];
          $c_subject_cat=$row_section[8];
          $c_rid=$row_section[9];
          $c_rsub_name=$row_section[10];
          $c_rshort_sub_name=$row_section[11];
          if($c_rshort_sub_name=='')
          $c_rshort_sub_name=$c_rsub_name;
          $c_subject_category=$subject_type_array[$c_subject_cat];
          $c_subject_id=stripslashes($c_subject_id);
          $c_subject_name=stripslashes($c_subject_name);
          $c_rshort_sub_name=stripslashes($c_rshort_sub_name);
          $tmark=$c_internal_max+$c_viva_max+$c_external_max;
          $subject_id_list[$c_rid]['name']=stripslashes($c_rsub_name);
          $subject_id_list[$c_rid]['sname']=stripslashes($c_rshort_sub_name);
          $subject_id_list[$c_rid]['exam'][$c_subject_id]['id']=$c_subject_id;
          $subject_id_list[$c_rid]['exam'][$c_subject_id]['pmark']=$c_pass_mark;
          $subject_id_list[$c_rid]['exam'][$c_subject_id]['tmark']=$tmark;
          $subject_id_list[$c_rid]['exam'][$c_subject_id]['cat']=$c_subject_category;
         }
         $total_no_of_subject=0;
         $total_subject_marks=0;
         $theory_practial_list=array();
         $theory_practial_marks=array(); 
         $theory_practial_cat=array();
         $max_sub_marks_str=''; 
         $sms_template_format='';
         
         foreach($subject_id_list as $rsubid => $rsub_details)
         { 
            $tmark=0;
            $max_ssub_marks_str='';
            foreach($rsub_details['exam'] as $subid => $sub_details)
            {
            $tmark+=$sub_details['tmark'];
            $scat=$sub_details['cat'];
            $theory_practial_cat[$rsubid]['total'][$scat]+=$sub_details['tmark'];
            $theory_practial_cat[$rsubid]['pass'][$scat]+=$sub_details['pmark'];
            $theory_practial_list[$scat][$rsubid][]=$subid;
            $theory_practial_marks['I'][$scat][]=$sub_details['tmark'];
            $max_ssub_marks_str.=' subject_id="'.$subid.'" OR';
            $max_sub_marks_str.=' subject_id="'.$subid.'" OR';
                 
            }
            $subject_id_list[$rsubid]['tmark']=$tmark;
            if($max_ssub_marks_str)
            {
            $max_ssub_marks_str=' AND ('.substr($max_ssub_marks_str,0,-2).') ';
            $sql_max=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT SUM(t_marks) AS TMARK FROM cia_marks_tb WHERE del=1 AND exam_name="'.$ref_exam_id.'" AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND t_marks!="A" '.$max_ssub_marks_str.' GROUP BY register_no ORDER BY TMARK DESC'));
            $subject_id_list[$rsubid]['tmax']=$sql_max[0];
            }
            $theory_practial_marks['T'][]=$tmark;
            $total_subject_marks+=$tmark;
            $total_no_of_subject++;   
         }
        


           $sql_sub='SELECT GROUP_CONCAT( roll_no SEPARATOR ",") FROM cia_batch_tb WHERE del=1 AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND academic_type="'.$ref_academic_type.'" AND current_year="'.$ref_current_year.'" ';
           $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
           $row_section=mysqli_fetch_array($result_sub);
           $roll_no=$row_section[0];
           $reg_no_string='';
           $student_regno_list=explode(',',$roll_no);
           $reg_no_tmp=implode("' OR register_no='",$student_regno_list);
           if(trim(str_replace("' OR register_no='",'',$reg_no_tmp)))
           $reg_no_string=" AND (register_no='$reg_no_tmp') ";

$f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, uregister_no, register_no, student_name, student_initial, student_gender, father_mobile_1 FROM student_profile_tb WHERE del=1 $reg_no_string ORDER BY academic_year DESC, uregister_no ASC, register_no ASC");
$student_regno=array();
$student_total_marks=array();
$counter=0;
$sms_sample_report='';
$total_sms_template=array();
while(($row_stu=mysqli_fetch_array($f_result_stu))!=false)
{
$register_no=$row_stu['register_no'];
$uregister_no=$row_stu['uregister_no'];
$student_name=$row_stu['student_name'];
$student_initial=$row_stu['student_initial'];
$student_id=$row_stu['id'];
$student_genter=$row_stu['student_gender'];
$student_father_mobile=$row_stu['father_mobile_1'];
$student_name=trim(stripslashes($student_name.' '.$student_initial));
 
if($student_father_mobile){
$gender_str='son/daughter';
if(strtolower($student_genter)=='male')
$gender_str='son';
else if(strtolower($student_genter)=='female')
$gender_str='daughter';


$overall_total=0;
$overall_result=array('NONE'=>0, 'FAIL'=>0, 'AB'=>0, 'PASS'=>0);
$sms_message_text='Dear Parent, 
Your '.$gender_str.' '.$student_name.', '.$ref_exam_label['exam_name'].' marks statement.';
$sub_count=0;
    
foreach($subject_id_list as $rsubid => $rsub_details)
{
$r_status=array();
$c_status=0;
$t_exam=sizeof($rsub_details['exam']);
$c_total=0;
$msym=$subject_id_list[$rsubid]['tmark'];
$sms_message_text.="
".$rsub_details['sname'].':';
foreach($theory_practial_list as $scat => $rsubtmp)
{
$cat_totalm=$theory_practial_cat[$rsubid]['total'][$scat];
$cat_passm=$theory_practial_cat[$rsubid]['pass'][$scat];
$t_r_status=array();
$t_c_status=0;
$t_p_status='';
$t_c_total=0;
if(sizeof($theory_practial_list[$scat][$rsubid])>0){
foreach($theory_practial_list[$scat][$rsubid] as $subid)
{
$sub_details=$rsub_details['exam'][$subid];
/*foreach($rsub_details['exam'] as $subid => $sub_details)
*/
 $sql_marks='SELECT id, i_marks, v_marks, e_marks, t_marks, p_status FROM cia_marks_tb WHERE del=1 AND exam_name="'.$ref_exam_id.'" AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND subject_id="'.$subid.'" AND register_no="'.$register_no.'" ';
 $result_marks=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_marks);
 $row_marks=mysqli_fetch_array($result_marks);
 $i_marks=$row_marks['i_marks'];
 $v_marks=$row_marks['v_marks'];
 $e_marks=$row_marks['e_marks'];
 $t_marks=$row_marks['t_marks'];
 $p_status=$row_marks['p_status'];
 $m_id=$row_marks['id'];
 if($p_status)
 {
   if(strtolower($t_marks)!='a' && strtolower($t_marks)!='na')
   {
    $c_total+=$t_marks;
    $overall_total+=$t_marks;
    $t_c_total+=$t_marks;
   }
   $t_r_status[$p_status]++;
 }
 else
 $t_r_status['NONE']++;
 $t_c_status++;
}

$c_status++;
$p_status='';
if($t_r_status['NONE']>0)
{
$r_status['NONE']++;
$p_status='';
}
else if($t_r_status['NA']>0)
{
$r_status['NA']++;
$p_status='NA';
$t_c_total='NA';
}
else if($t_c_status==$t_r_status['AB'])
{
$r_status['AB']++;
$p_status='AB';
$t_c_total='AB';
}
else if($t_c_total>=$cat_passm)
{
$r_status['PASS']++;
$p_status='PASS';
}
else
{
$r_status['FAIL']++;
$p_status='FAIL';
}
}

}
$tmp_total=$c_total;
if($r_status['NONE']>0)
{
 $p_label='-';
 $overall_result['NONE']++;
 $tmp_total='NA';
}
else if($r_status['NA']>0)
{
 $p_label='NA';
 $overall_result['NA']++;
  $tmp_total='NA';
}
else if($r_status['FAIL']>0)
{
  $p_label='FAIL';
  $overall_result['FAIL']++;
}
else if($r_status['AB']==$c_status)
{
  $p_label='AB';
  $overall_result['AB']++;
  $tmp_total='AB';
}
else if($r_status['PASS']==$c_status)
{
  $p_label='PASS';
  $overall_result['PASS']++;
}
else
{
  $p_label='FAIL';
  $overall_result['FAIL']++;
}
$ref_graph_marks[]=$c_total;
     

$sms_message_text.=' '.$tmp_total.' - '.$p_label;
}

if($overall_result['NONE']>0)
 $p_label='-';
else if($overall_result['NA']>0)
 $p_label='NA';
else if($overall_result['FAIL']>0)
 $p_label='FAIL';
else if($overall_result['AB']>0 && $overall_result['FAIL']==0 && $overall_result['NONE']==0 && $overall_result['NA']==0)
 $p_label='AB';
else if($overall_result['PASS']==$total_no_of_subject)
 $p_label='PASS';
else
 $p_label='FAIL';

$sms_message_text.='
Total: '.$overall_total.'
Result: '.$p_label.'
 -Principal';

$final_sms_content_details.='
<input type="hidden" name="s_mobile[]" value="'.$student_father_mobile.'">
<textarea style="display:none;"  name="s_message[]">'.urlencode($sms_message_text).'</textarea>
';

$total_sms_template['mobile'][]=$student_father_mobile;

$sms_sample_report.='<tr><td>'.($uregister_no?$uregister_no:$register_no).'</td><td>'.$sms_message_text.'</td></tr>';
if($sms_template_format==''){
    $total_sms_template['message']=urlencode($sms_message_text);
    $sms_template_format=nl2br($sms_message_text);
}
$counter++;
}



}
         
   
  if($final_sms_content_details)
           {
           echo '
           <div class="form-group "  >
       <label  class="control-label col-sm-2">Total No. of Student</label>
       <div class="col-sm-10"><h4>'.($counter+0).'</h4>
        </div> 
     </div> 
           ';
          }
          else {
            echo '
           <div class="form-group "  >
       <label  class="control-label col-sm-2"> </label>
       <div class="col-sm-10"><p> No data found </p>
        </div> 
     </div> 
     ';
          }
          
      if($final_sms_content_details){ ?>
     <div id="report_span"></div>
     
     <div class="form-group " id="generate_btn" >
       <label  class="control-label col-sm-2"> </label>
       <div class="col-sm-10">
        <a class="btn btn-lg btn-danger" data-toggle="modal" href="#myModal2" >Send SMS</a>
      <br> <br>
        </div>
        
        <div class="col-sm-10">
            <table class="table table-bordered"><?PHP echo $sms_sample_report ?></table>
        </div>
     </div>

     
<div class="form-group" id="process_container" style="display:none;">
           <label  class="control-label col-sm-2"> </label>
           <div class="col-sm-6" id="gen-container">
              <div class="progress progress-striped active progress-sm">
                <div id="progress_counter" class="progress-bar progress-bar-success" role="progressbar" aria-valuenow="45" aria-valuemin="0" aria-valuemax="100" style=" width: 1%" > </div>
                </div>
                <p  id="gen-text">0/0 SMS Sended...</p>
           </div>
</div>

             <?PHP } ?>


     <?PHP }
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
<?PHP echo $final_sms_content_details;

echo '
<textarea style="display:none;"  id="s_moblie_tmp">'.implode(',',$total_sms_template['mobile']).'</textarea>
<textarea style="display:none;"  id="s_message_tmp">'.$total_sms_template['message'].'</textarea>
';
 

?>
 <?PHP   echo $basic_js_details_array['basic']; ?>
 <script>
 function sendExamMark(){
     var s_moblie_tmp=$('#s_moblie_tmp').val();
     var s_message_tmp=$('#s_message_tmp').val();
     
     
   $.ajax({
   type:"GET",
   url:"exam_sms_more.php?s_mobile="+s_moblie_tmp+"&s_message="+s_message_tmp+"&flag=2",
   cache:false,
   success:function(responseText)
     {
     var obj = JSON.parse(responseText); 
     if(obj[0]==1)
     generateAttendance(0);
     else
     $('#report_span').html("<div class='alert alert-success fade in' id='f_status'><button data-dismiss='alert' class='close close-sm' type='button'><i class='icon-remove'></i> </button><strong>Error!</strong> Please try again...</div>");
     
     }
   });
   
 }
 function generateAttendance(i)
 {
    $("#myModal2").modal("hide");
    $('#generate_btn').css('display','none');
    $('#process_container').css('display','block');
    $('#report_span').html("");

   var s_mobile=document.getElementsByName('s_mobile[]');
   var s_message=document.getElementsByName('s_message[]');
   var slength=s_mobile.length;
   var precentage=0;
   $('#gen-text').html(i+' of '+slength+' SMS Sent...');
   if(slength>0)
   {
     var sid=i;
     if(sid==0)
     sid=0.5;
   $('#progress_counter').css('width',parseInt((sid/slength)*100)+'%');
   }
   if(i<slength && s_mobile[i].value && s_message[i].value){
   $.ajax({
   type:"GET",
   url:"exam_sms_more.php?s_mobile="+s_mobile[i].value+"&s_message="+s_message[i].value+"&flag=1",
   cache:false,
   success:function(responseText)
     {
     var obj = JSON.parse(responseText);
     precentage=parseInt(i/slength);
     generateAttendance(i+1);
     }
   });
 }
 else if (i<slength && (s_mobile[i].value=='' || s_message[i].value=='')) {
   generateAttendance(i+1);
 }
 else {
      $('#report_span').html("<div class='alert alert-success fade in' id='f_status'><button data-dismiss='alert' class='close close-sm' type='button'><i class='icon-remove'></i> </button><strong>Success!</strong> "+i+" SMS Sent...</div>");
      $('#generate_btn').css('display','block');
      $('#process_container').css('display','none');
 }
 }
 </script>


  </body>
</html>
