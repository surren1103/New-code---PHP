<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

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
     //   $e_m_exam_date=$_POST['m_exam_date'];
          $e_m_exam_id=addslashes($e_m_exam_id);
          $e_m_course_id=addslashes($e_m_course_id);
          $e_m_ayear=addslashes($e_m_ayear);
          $e_m_cyear=addslashes($e_m_cyear);
          $e_m_atype=addslashes($e_m_atype);
          $e_m_sub_id=addslashes($e_m_sub_id);
     //     $e_m_exam_date=addslashes($e_m_exam_date);
          $estr="$e_m_exam_id : $e_m_course_id : $e_m_ayear : $e_m_cyear : $e_m_atype : $e_m_sub_id";
          if($e_m_exam_id && $e_m_course_id && $e_m_ayear && $e_m_cyear && $e_m_atype && $e_m_sub_id)
          {


               mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE cia_att_examiners_tb SET
          	del= "0",
          	updated_dt= "'.$a_user_dt.'",
          	updated_ip= "'.$a_user_ip.'",
          	updated_by= "'.$a_username.'"
          	where del = "1" AND exam_name="'.$e_m_exam_id.'" AND course_id="'.$e_m_course_id.'" AND academic_year="'.$e_m_ayear.'" AND current_year="'.$e_m_cyear.'" AND academic_type="'.$e_m_atype.'" AND subject_id="'.$e_m_sub_id.'" ');
               $e_m_examiner_type=$_POST['m_examiner_type'];
               $e_m_rid=$_POST['m_rid'];
               
               $e_ext_name=$_POST['e_ext_name'];
               $e_ext_desig=$_POST['e_ext_desig'];
               $e_ext_working=$_POST['e_ext_working'];
               $e_ext_mobile=$_POST['e_ext_mobile'];
               $e_ext_email=$_POST['e_ext_email'];

               for($i=0;$i<sizeof($e_m_examiner_type);$i++)
               {
               $f_m_examiner_type=addslashes($e_m_examiner_type[$i]);
               $f_m_rid=addslashes($e_m_rid[$i]);
                 
               $f_ext_name=addslashes($e_ext_name[$i]);
               $f_ext_desig=addslashes($e_ext_desig[$i]);
               $f_ext_working=addslashes($e_ext_working[$i]);
               $f_ext_mobile=addslashes($e_ext_mobile[$i]);
               $f_ext_email=addslashes($e_ext_email[$i]);



               if($f_m_rid=='')
               {
               $sql_uquery="INSERT INTO cia_att_examiners_tb(exam_name, course_id, academic_year, current_year, academic_type, subject_id, exam_date, examiner_type, ext_name, ext_desig, ext_working, ext_mobile, ext_email, created_dt, created_ip, created_by) VALUES ('$e_m_exam_id', '$e_m_course_id', '$e_m_ayear', '$e_m_cyear', '$e_m_atype', '".$e_m_sub_id."', '".$e_m_exam_date."', '$f_m_examiner_type', '$f_ext_name', '$f_ext_desig', '$f_ext_working', '$f_ext_mobile', '$f_ext_email', '$a_user_dt', '$a_user_ip','$a_username')";
               $result_uquery=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_uquery);
               }
               else
               {
               $sql_uquery="UPDATE cia_att_examiners_tb SET
               exam_name='".$e_m_exam_id."',
               course_id='".$e_m_course_id."',
               academic_year='".$e_m_ayear."',
               current_year='".$e_m_cyear."',
               academic_type='".$e_m_atype."',
               subject_id='".$e_m_sub_id."',
            exam_date= '".$e_m_exam_date."',
               examiner_type='".$f_m_examiner_type."',
               ext_name='".$f_ext_name."',
               ext_desig='".$f_ext_desig."',
               ext_working='".$f_ext_working."',
               ext_mobile='".$f_ext_mobile."',
               ext_email='".$f_ext_email."',               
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
          $report='<div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
          ///////////////Update Log////////////////
          $log_object=array($url_ref,'Update','Successful',$estr,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
          insert_log($log_object);
          }
          else
          {
          $report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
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
             <label for="course_name" class="control-label col-sm-3">Exam <span class="text-danger" >*</span></label>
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
                  $sql_acyear=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT DISTINCT(academic_year) FROM  cia_setup WHERE del=1 AND course_name="'.$course_name.'" AND academic_type="'.$atype.'" AND exam_status="0" ORDER BY academic_year DESC');
                  while(($row_acyear=mysqli_fetch_array($sql_acyear))!=false)
                  {
                    $ac_year=$row_acyear[0];

                    if($academic_year_array[$course_name][$atype]==$ac_year || in_array($ac_year,$academic_year_array['EXAM'])==true)
                    {
                    $sql_exam=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, exam_name FROM  cia_setup WHERE del=1 AND course_name="'.$course_name.'" AND academic_year="'.$ac_year.'"  AND academic_type="'.$atype.'" AND exam_status="0" ORDER BY id ASC');
                    echo '<optgroup label="'.$course_name.' | '.$ac_year.' ('.$alabel.')">';
                    while(($row_exam=mysqli_fetch_array($sql_exam))!=false)
                    {
                      $exam_id=$row_exam[0];
                      $exam_name=$row_exam[1];
                 	$exam_name=$exam_name_array[$exam_name];
                      if($exam_name_ref==$exam_id)
                    {
                     $ref_academic_year=$ac_year;
                     $ref_course_name=$course_name;
                     $ref_academic_type=$atype;
                     $ref_exam_id=$exam_id;
                     $ref_exam_label['exam_name']=$exam_name;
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
              echo '<label><input type="radio" name="course_name" onclick="this.form.submit();"  value="'.$c_id.'___'.$i.'" checked> '.$i.' Year </label> ';
              }
              else
              echo '<label><input type="radio" name="course_name" onclick="this.form.submit();"  value="'.$c_id.'___'.$i.'"> '.$i.' Year </label> ';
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
          ?>
            <div class="form-group ">
               <label for="course_name" class="control-label col-sm-3">Exam <span class="text-danger" >*</span></label>
               <div class="col-sm-3">
            <select name="subject_name" id="subject_name" class="form-control" >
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
            //   $entry_marks_option=array('I' => 0 , 'V' => 0, 'E' => 0, 'T' =>0);

               $sql_section="SELECT DISTINCT(B.subject_id), B.subject_name, B.subject_category, C.subject_id, C.subject_name FROM cia_schedule_tb AS A INNER JOIN basic_subject_marks_tb  AS B ON A.subject_id=B.subject_id INNER JOIN basic_setup_subject_tb AS C ON C.id=B.rid  WHERE A.del=1  AND B.del=1  AND A.academic_year ='$ref_academic_year'  AND A.current_year ='$ref_current_year'  AND A.academic_type ='$ref_academic_type'  AND A.course_id ='$ref_course_id' AND  A.exam_name='$ref_exam_id' AND C.del=1 AND C.academic_year='$ref_academic_year' AND C.course_id='$ref_course_id' AND C.semester_no='$ref_current_year' AND C.subject_enable=1 AND (B.subject_category NOT LIKE 4)";
               $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
               $counter=0;
               while(($row_section=mysqli_fetch_array($result_section))!=false)
               {

                 $c_subject_id=$row_section[0];
                 $c_subject_name=$row_section[1];
                 $c_subject_cat=$row_section[2];
                 $c_subject_mainid=$row_section[3];
                 $c_subject_main=$row_section[4];
                 $c_exam_date=$row_section[5];


                 $c_subject_id=stripslashes($c_subject_id);
                 $c_subject_name=stripslashes($c_subject_name);
                 $c_subject_main=stripslashes($c_subject_main);
                 //$c_exam_date=stripslashes($c_exam_date);



                 $sql_check=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM cia_att_examiners_tb WHERE del=1 AND exam_name="'.$ref_exam_id.'" AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND subject_id="'.$c_subject_id.'" LIMIT 0,2'));
                 $bgcolor=$fil_txt="";
                 if($sql_check>0)
                 {
                    $bgcolor=" style='background:#9ABB44;' ";
                    $fil_txt=" *";
                 }

                 if($subject_name_ref==$c_subject_id)
                 {
                     
                      $entry_marks_option['SCAT']=$subject_category_array[$c_subject_cat];
                      $entry_marks_option['SUB']=$c_subject_id;
                      

                      echo '<option value="'.$c_subject_id.'" selected '.$bgcolor.'>'.$c_subject_id.' | '.$subject_category_array[$c_subject_cat].' | '.$c_subject_name.$fil_txt.'</option>';
                 }
                 else {
                      echo '<option value="'.$c_subject_id.'" '.$bgcolor.'>'.$c_subject_id.' | '.$subject_category_array[$c_subject_cat].' | '.$c_subject_name.$fil_txt.'</option>';
                 }


                 $counter++;


               }
               ?>
          </select>
          </div>
          <div class="col-sm-2">

                  <button class="btn btn-danger" name="Submit" type="submit" value="Go"> Go </button>
          </div>
              
          </div>
          <?PHP }
          if(($_POST['Submit']=='Go' || $_POST['Submit']=='Update') && $entry_marks_option['SUB'])
          {
              
               $c_exam_sub_id=$entry_marks_option['SUB'];
            //   $c_exam_date_id=$entry_marks_option['DATE'];
echo '
                 <div class="form-group "><div class="col-sm-12">Prabhu</div></div>';
               $sql_sub='SELECT GROUP_CONCAT( type_examiner SEPARATOR ",") FROM cia_att_examiner_batch WHERE del=1 AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND academic_type="'.$ref_academic_type.'" AND current_year="'.$ref_current_year.'"';
               $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
               $row_section=mysqli_fetch_array($result_sub);
               $type_examiner=$row_section[0];
               $type_examiner_string='';
               $type_examiner_list=explode(',',$type_examiner);
               $type_examiner_tmp=implode("' OR examiner_type='",$type_examiner_list);
               if(trim(str_replace("' OR examiner_type='",'',$type_examiner_tmp)))
               $type_examiner_string=" AND (examiner_type='$type_examiner_tmp') ";
               if($type_examiner_string)
               {

               echo '
                 <div class="form-group "><div class="col-sm-12"><table class="table-bordered" cellspacing="0" cellpadding="5" ><thead>
               <tr bgcolor="#F4F4F4">
               <th width="200">Type</th>
               <th width="300">Examiner Name</th>
               <th width="200">Designation</th>
               <th width="300">College</th>
               <th width="200">Mobile No.</th>
               <th width="200">E-Mail ID
               <input type="hidden" name="m_exam_id" id="m_exam_id" value="'.$ref_exam_id.'" />
               <input type="hidden" name="m_course_id" id="m_course_id" value="'.$ref_course_id.'" />
               <input type="hidden" name="m_ayear" id="m_ayear" value="'.$ref_academic_year.'" />
               <input type="hidden" name="m_cyear" id="m_cyear" value="'.$ref_current_year.'" />
               <input type="hidden" name="m_atype" id="m_atype" value="'.$ref_academic_type.'" />
               <input type="hidden" name="m_sub_id" id="m_sub_id" value="'.$c_exam_sub_id.'" />
               
                           

               
               </th></tr></thead><tbody>';
                    //$entry_marks_option['T']=$entry_marks_option['I']+$entry_marks_option['V']+$entry_marks_option['E'];



               $f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT examiner_type, examiner_name FROM cia_att_examiners_type WHERE del=1 $type_examiner_string ORDER BY id ASC");
               $scount=0;
               while(($row_stu=mysqli_fetch_array($f_result_stu))!=false)
               {
                 
                 $e_examiner_type=$row_stu[0];
                 $examiner_dtype=$row_stu[1];
                 



                $sql_marks='SELECT id, ext_name, ext_desig, ext_working, ext_mobile, ext_email FROM cia_att_examiners_tb WHERE del=1 AND exam_name="'.$ref_exam_id.'" AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND subject_id="'.$c_exam_sub_id.'" AND examiner_type="'.$e_examiner_type.'" ';
                $result_marks=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_marks);
                $row_marks=mysqli_fetch_array($result_marks);
                $ref_exa_id=$row_marks['id'];
                
                $ref_ext_name=$row_marks['ext_name'];
                $ref_ext_desig=$row_marks['ext_desig'];
                $ref_ext_working=$row_marks['ext_working'];
                $ref_ext_mobile=$row_marks['ext_mobile'];
                $ref_ext_email=$row_marks['ext_email'];                





                 echo '
                <tr>
                
                <td>
            <input type="hidden" name="m_examiner_type[]"  value="'.$e_examiner_type.'" />
            <input type="hidden" name="m_rid[]" value="'.$ref_exa_id.'" />
            
                '.$examiner_dtype.'</td>
                <td>
            <input type="text" name="e_ext_name[]" class="form-control" value="'.$ref_ext_name.'"/></td>
            <td><input type="text" name="e_ext_desig[]" class="form-control" value="'.$ref_ext_desig.'"/></td>
            <td><textarea name="e_ext_working[]" class="form-control" >'.$ref_ext_working.'</textarea></td>
            <td><input type="text" name="e_ext_mobile[]" class="form-control" value="'.$ref_ext_mobile.'"/></td>
            <td><input type="text" name="e_ext_email[]" class="form-control" value="'.$ref_ext_email.'"/></td></tr>';


                $scount++;
               }
               echo '</tbody></table></div></div>
               <div class="form-group" >
              <div class="col-sm-offset-2 col-sm-10">
                  <button class="btn btn-danger btn-lg" name="Submit" type="submit" value="Update">Save</button>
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
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="mark_sheet_container" style="display:none;"><?PHP echo $print_container ?></span>
<?PHP
   echo $basic_js_details_array['basic']; ?>
  </body>
</html>
