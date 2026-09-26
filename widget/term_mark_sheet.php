<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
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
$ref_mopt=$_POST['mopt'];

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

<?PHP   echo $report ?>
        </div>
       </div>
       </section>

       <?PHP
        if($ref_academic_year && $ref_course_name && $ref_academic_type  && $ref_exam_id && $ref_course_id && $ref_current_year)
       {
       ?>
         <div class="row">

             <?PHP

             $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, category_name  FROM  subject_master WHERE del=1 ");
             while(($row_dept=mysqli_fetch_array($result_dept))!=false)
             {
             $r_department_name=$row_dept['category_name'];
             $r_id=$row_dept['id'];
             $r_department_name=stripslashes($r_department_name);
             $subject_category_array[$r_id]=$r_department_name;
             }
             $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM cia_batch_tb WHERE course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND del=1 ORDER BY batch_no+0 DESC LIMIT 0,1'));
             $total_batch_ref=1;
             $f_batch_str=array();
             if($sql_batch[0]>0)
             $total_batch_ref=$sql_batch[0];
             $bstr='A';
             for($b=1;$b<=$total_batch_ref;$b++)
             {
               $f_batch_str[$b]=$bstr++;
             }



             $sql_section="SELECT A.exam_date, A.exam_session,  A.internal_max, A.viva_max, A.external_max, A.pass_mark, B.subject_id, B.subject_name, B.subject_category, C.subject_id, C.subject_name, A.id, A.batch_no  FROM cia_schedule_tb AS A INNER JOIN basic_subject_marks_tb  AS B ON A.subject_id=B.subject_id INNER JOIN basic_setup_subject_tb AS C ON C.id=B.rid  WHERE A.del=1  AND B.del=1  AND A.academic_year ='$ref_academic_year'  AND A.current_year ='$ref_current_year'  AND A.academic_type ='$ref_academic_type'  AND A.course_id ='$ref_course_id' AND  A.exam_name='$ref_exam_id' AND C.del=1 AND C.academic_year='$ref_academic_year' AND C.course_id='$ref_course_id' AND C.semester_no='$ref_current_year' AND C.subject_enable=1";
             $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
             $counter=0;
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
              $c_subject_mainid=$row_section[9];
              $c_subject_main=$row_section[10];
              $c_exam_sub_id=$row_section[11];
              $c_batch=$row_section[12];
              $c_subject_id=stripslashes($c_subject_id);
              $c_subject_name=stripslashes($c_subject_name);
              $c_subject_main=stripslashes($c_subject_main);
              $c_batch_list=explode(',',$c_batch);
              $batch_str='';
              if(sizeof($c_batch_list)==$total_batch_ref)
              $batch_str='All';
              else {
                foreach($c_batch_list as $bid)
                  $batch_str.=$f_batch_str[$bid].', ';
                $batch_str=substr($batch_str,0,-2);
              }


              $print_str='\''.$c_subject_id.'\',\''.$ref_exam_id.'\',\''.$ref_course_id.'\',\''.$ref_academic_year.'\',\''.$ref_current_year.'\',\''.$ref_academic_type.'\',\''.$c_subject_id.'\',\''.$c_exam_sub_id.'\'';

              $print_details_text='';

              if($ref_exam_option['exam_internal']=='1' && $c_internal_max>0)
              {
                $sql_check=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT count(id), sum(status) FROM cia_omr_sheet_tb WHERE del=1 AND exam_name="'.$ref_exam_id.'" AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND subject_id="'.$c_subject_id.'" AND schedule_id="'.$c_exam_sub_id.'" AND mark_type="I"'));
 $sql_count_check=$sql_check[0];
 $sql_upload_check=$sql_check[1];

                $print_details_text.="<tr>";
                $c_name='btn-primary';
                if($sql_upload_check>0)
                $print_details_text.="<td colspan='2' >Internal | ".$c_internal_max." mark <small style='color:#5A9800;'><br>Printed & uploaded: $sql_upload_check of $sql_count_check sheet</small></td>";
                else if($sql_count_check>0)
                $print_details_text.="<td colspan='2' >Internal | ".$c_internal_max." mark <small style='color:#5A9800;'><br>Printed</small></td>";
                else
                {
                $print_details_text.="<td colspan='2' >Internal | ".$c_internal_max." mark</td>";
                $c_name='btn-danger';
                }
               if($sql_upload_check==0)
                $print_details_text.='<td><a class="label '.$c_name.'"   onclick="callPrint('.$print_str.',\'I\')" style="margin:5px; cursor:pointer;"> Print </a></td></tr>';
               else
                $print_details_text.='<td></td></tr>';
              }

              if($ref_exam_option['exam_viva']=='1' && $c_viva_max>0)
              {
                $sql_check=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT count(id), sum(status) FROM cia_omr_sheet_tb WHERE del=1 AND exam_name="'.$ref_exam_id.'" AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND subject_id="'.$c_subject_id.'" AND schedule_id="'.$c_exam_sub_id.'" AND mark_type="V"'));
 $sql_count_check=$sql_check[0];
 $sql_upload_check=$sql_check[1];

                $print_details_text.="<tr>";
                $c_name='btn-primary';
                if($sql_upload_check>0)
                $print_details_text.="<td colspan='2' >Viva | ".$c_viva_max." mark <small style='color:#5A9800;'><br>Printed & uploaded: $sql_upload_check of $sql_count_check sheet </small></td>";
                else if($sql_count_check>0)
                $print_details_text.="<td colspan='2' >Viva | ".$c_viva_max." mark <small style='color:#5A9800;'> <br>Printed</small></td>";
                else
                {
                $print_details_text.="<td colspan='2' >Viva | ".$c_viva_max." mark</td>";
                $c_name='btn-danger';
                }
               if($sql_upload_check==0)
                $print_details_text.='<td><a class="label '.$c_name.'"   onclick="callPrint('.$print_str.',\'V\')" style="margin:5px; cursor:pointer;"> Print </a></td></tr>';
               else
                $print_details_text.='<td></td></tr>';
              }

              if($ref_exam_option['exam_external']=='1' && $c_external_max>0)
              {
                $sql_check=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT count(id), sum(status) FROM cia_omr_sheet_tb WHERE del=1 AND exam_name="'.$ref_exam_id.'" AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND subject_id="'.$c_subject_id.'" AND schedule_id="'.$c_exam_sub_id.'" AND mark_type="E"'));
 $sql_count_check=$sql_check[0];
 $sql_upload_check=$sql_check[1];

                $print_details_text.="<tr>";
                $c_name='label-primary';
                if($sql_upload_check>0)
                $print_details_text.="<td colspan='2' >".$subject_category_array[$c_subject_cat]." | ".$c_external_max." mark<small style='color:#5A9800;'><br>Printed & uploaded: $sql_upload_check of $sql_count_check sheet</small></td>";
                else if($sql_count_check>0)
                $print_details_text.="<td colspan='2' >".$subject_category_array[$c_subject_cat]." | ".$c_external_max." mark <small style='color:#5A9800;'><br>Printed</small></td>";
                else
                {
                $print_details_text.="<td colspan='2' >".$subject_category_array[$c_subject_cat]." | ".$c_external_max." mark</td>";
                $c_name='label-danger';
                }
               if($sql_upload_check==0)
                $print_details_text.='<td><a class="label '.$c_name.'"   onclick="callPrint('.$print_str.',\'E\')" style="margin:5px; cursor:pointer;"> Print </a></td></tr>';
               else
                $print_details_text.='<td></td></tr>';
              }






              echo '<div class="col-sm-3">
              <section class="panel">
                        <div class="panel-body">
                            <div>
                                <h4><a href="#">'.$c_subject_id.' ('.$subject_category_array[$c_subject_cat].')</a></h4>
                                <p>'.$c_subject_name.'</p>
                            </div>
                        </div>
                        <table class="table table-hover personal-task">
                            <tbody>
                              <tr>
                                  <td>
                                      <i class="icon-group"></i>
                                  </td>
                                  <td>'.$batch_str.'</td>
                                  <td>  </td>
                              </tr>
                              <tr>
                                  <td>
                                      <i class="icon-calendar"></i>
                                  </td>
                                  <td>'.date('d-m-Y',strtotime($c_exam_date)).' & '.$c_exam_session.'</td>
                                  <td>  </td>
                              </tr>
                              <tr>
                                  <td>
                                      <i class="icon-sitemap"></i>
                                  </td>
                                  <td>'.$c_subject_main.'</td>
                                  <td>  </td>
                              </tr>
                              '.$print_details_text.'
                                </tbody>
                            </table>

                    </section>
                    </div>';
              $counter++;
              if($counter%4==0)
              echo '</div><div class="row">';


             }
             ?>
       </div>
        <?PHP } ?>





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


<script>
function callPrint(eid,exam,course,ayear,cyear,atype,subject,scheid,mark)
{
	var url="term_mark_sheet_print.php?eid="+encodeURIComponent(eid)
  +"&exam="+encodeURIComponent(exam)
  +"&course="+encodeURIComponent(course)
  +"&ayear="+encodeURIComponent(ayear)
  +"&cyear="+encodeURIComponent(cyear)
  +"&atype="+encodeURIComponent(atype)
  +"&subject="+encodeURIComponent(subject)
  +"&scheid="+encodeURIComponent(scheid)
  +"&mark="+encodeURIComponent(mark)
  +"&flag=1";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();
}
</script>
  </body>
</html>
