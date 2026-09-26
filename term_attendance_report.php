<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
      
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
$exam_name_ref=$_REQUEST['exam_name'];
$course_name_ref=$_REQUEST['course_name'];
$page_name_ref=$_REQUEST['page'];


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
.dtime {width: 50px; text-align:right; }
.dtimer{width: 60px; text-align:right; border:none; background: rgba(255,255,255,0)!important;}

.short_info{ height: 5px !important; padding: 0px 2px; margin: 0px; font-size:10px;}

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
          $ref_subject_name='';
          $ref_mark_option='';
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

           $sql_section='SELECT DISTINCT(course_name) FROM basic_setup_course_tb WHERE  del=1 ORDER BY c_order ASC';
             $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
             $atype_array=array('regular' => 'Regular', 'additional' => 'Additional');
             while(($row_section=mysqli_fetch_array($result_section))!=false)
               {
                $course_name=$row_section['course_name'];

                foreach($atype_array as $atype => $alabel)
                {
                  $sql_acyear=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT DISTINCT(academic_year) FROM  cia_setup WHERE del=1 AND course_name="'.$course_name.'" AND academic_type="'.$atype.'" AND academic_year="'.$academic_year_array[$course_name][$atype].'" ORDER BY academic_year DESC');
                  while(($row_acyear=mysqli_fetch_array($sql_acyear))!=false)
                  {
                    $ac_year=$row_acyear[0];

                    if($academic_year_array[$course_name][$atype]==$ac_year )
                    {
                    $sql_exam=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, exam_name, exam_internal, exam_viva, exam_external, mark_option FROM  cia_setup WHERE del=1 AND course_name="'.$course_name.'" AND academic_year="'.$ac_year.'"  AND academic_type="'.$atype.'"  ORDER BY id ASC');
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
              echo '<label for="course_name" class="control-label col-sm-2">'.$degree_name.' | '.$ref_academic_year.'</label><div class="col-sm-10">';
              for($i=1;$i<=$total_semester;$i++)
              {
              if($course_name_ref==$c_id.'___'.$i)
              {
              $ref_course_id=$c_id;
              $ref_current_year=$i;
              $ref_exam_label['course']=convertNYear($i, $course_name).' - '.$degree_name;
              echo '<label><input type="radio" name="course_name"   value="'.$c_id.'___'.$i.'" checked> '.$i.' Year </label> ';
              }
              else
              echo '<label><input type="radio" name="course_name"    value="'.$c_id.'___'.$i.'"> '.$i.' Year </label> ';
              }
              echo '</div>';
             }
 
               ?>
         </div> 
         <div class="form-group ">
                  <label for="course_name" class="control-label col-sm-2"> </label>
               <div class="col-sm-2">
                     <button class="btn btn-danger" name="Submit" type="submit" value="Go"> Go </button>
               </div>
                <?PHP if( $ref_academic_year && $ref_course_name && $ref_academic_type  && $ref_exam_id && $ref_course_id && $ref_current_year) { ?> &nbsp; &nbsp; &nbsp;
         <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','marks_style_id')" /></div>
         <?PHP 
          $att_header=array();
          $att_header[0]= 'Term Attendance';
          $att_header[1]= $ref_exam_label['exam_name'].'<br>'.$ref_exam_label['course'];
          $print_setup=callPrintSetup(16);    
          callPrintHeader($att_header,$print_setup); 
          
          } ?>
         
               </div> 
          <?PHP } ?> 
               
          <?PHP
          if( $ref_academic_year && $ref_course_name && $ref_academic_type  && $ref_exam_id && $ref_course_id && $ref_current_year)
          {
               $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, category_name  FROM  subject_master WHERE del=1 ");
               while(($row_dept=mysqli_fetch_array($result_dept))!=false)
               {
               $r_department_name=$row_dept['category_name'];
               $r_id=$row_dept['id'];
               $r_department_name=stripslashes($r_department_name);
               $subject_category_array[$r_id]=$r_department_name;
               }

               $sql_section="SELECT DISTINCT(B.subject_id), B.subject_name, B.subject_category, C.subject_id, C.subject_name,  A.internal_max, A.viva_max, A.external_max, A.pass_mark, B.short_subject_name   FROM cia_schedule_tb AS A INNER JOIN basic_subject_marks_tb  AS B ON A.subject_id=B.subject_id INNER JOIN basic_setup_subject_tb AS C ON C.id=B.rid  WHERE A.del=1  AND B.del=1  AND A.academic_year ='$ref_academic_year'  AND A.current_year ='$ref_current_year'  AND A.academic_type ='$ref_academic_type'  AND A.course_id ='$ref_course_id' AND  A.exam_name='$ref_exam_id' AND C.del=1 AND C.academic_year='$ref_academic_year' AND C.course_id='$ref_course_id' AND C.semester_no='$ref_current_year' AND C.subject_enable=1 ORDER BY C.subject_order ASC, B.subject_id ASC";
               $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
               $counter=0;
               $f_Subject_list=array();
               $subect_header='';
               $subect_iheader='';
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
                  $c_subject_sname=$row_section[9];


                 $c_subject_id=stripslashes($c_subject_id);
                 $c_subject_name=stripslashes($c_subject_name);
                 $c_subject_main=stripslashes($c_subject_main);
                 $c_subject_sname=stripslashes($c_subject_sname);



                 $f_Subject_list[$counter]['id']=$c_subject_id;
                 $f_Subject_list[$counter]['name']=$c_subject_name;
                 $f_Subject_list[$counter]['sname']=$c_subject_sname;
                 $f_Subject_list[$counter]['cat']=$subject_category_array[$c_subject_cat];



                 $subect_header.='<th width="20" valign="top" align="center"><small style="font-size:10px;">'.$c_subject_sname.'<br>('.substr($f_Subject_list[$counter]['cat'],0,3).')</small>

                <input type="hidden" name="m_sub_id['.$counter.']" id="m_sub_id" value="'.$c_subject_id.'" />
                </th>';


                $subect_iheader.='<td class="short_info" valign="top" align="center">'.$c_subject_sname.'<br>('.substr($f_Subject_list[$counter]['cat'],0,3).')</td>';
                 $counter++;
               }




               $sql_sub='SELECT GROUP_CONCAT( roll_no SEPARATOR ",") FROM cia_batch_tb WHERE del=1 AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND academic_type="'.$ref_academic_type.'" AND current_year="'.$ref_current_year.'"';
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
                

                 <div class="form-group ">
                 <div class="col-sm-9" id="att_report_span">
                 <table class="table-bordered" cellspacing="0" cellpadding="3" class="table table-header" ><thead>
               <tr bgcolor="#F4F4F4"><th  width="30">#</th><th  width="130">Roll.No</th><th width="250">Name</th>'.$subect_header.'
               
               </tr></thead><tbody>';

               $subect_iheader='<tr bgcolor="#F4F4F4"><td class="short_info"></td><td class="short_info"></td><td class="short_info"></td>'.$subect_iheader.'</tr>';


               $f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT uregister_no, register_no, student_name, student_initial FROM student_profile_tb WHERE del=1 $reg_no_string ORDER BY academic_year DESC, register_no ASC, uregister_no ASC  ");


               $scount=0;
               $stu_count=$start;
               while(($row_stu=mysqli_fetch_array($f_result_stu))!=false)
               {
                 $uregister_no=($row_stu[0]?$row_stu[0]:$row_stu[1]);
                 $register_no=$row_stu[1];
                 $student_name=$row_stu[2];
                 $student_initial=$row_stu[3];




                 echo '
                <tr>
                <td>'.(++$stu_count).'</td>
                <td>'.$register_no.'</td>
                <td nowrap>'.trim(stripslashes($student_name.' '.$student_initial)).'</td>';
                $counter=0;
                foreach($f_Subject_list as $sub_details)
                {

                     $sql_marks='SELECT id, att_per FROM cia_att_tb WHERE del=1 AND exam_name="'.$ref_exam_id.'" AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND subject_id="'.$sub_details['id'].'" AND register_no="'.$register_no.'" ';
                     $result_marks=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_marks);
                     $row_marks=mysqli_fetch_array($result_marks);
                     $ref_sid=$row_marks['id'];
                     $ref_att_per=$row_marks['att_per'];

                    echo '<td align="right"> '.$ref_att_per.' </td>';
                    $counter++;
                }
                echo '</tr>';

                $scount++;
               


               }
               echo '</tbody></table></div></div>
                

               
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
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
  <textarea id="marks_style_id" style="display:none;"><?PHP $style_txt="<link href='css/exam.css?v=2' rel='stylesheet' type='text/css' />"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>

<span id="mark_sheet_container" style="display:none;"><?PHP echo $print_container ?></span>
<?PHP
   echo $basic_js_details_array['basic']; ?>
   <script>


   

   </script>

  </body>
</html>
