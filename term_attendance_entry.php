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
          $e_m_page=$_POST['page'];
          $e_m_exam_id=addslashes($e_m_exam_id);
          $e_m_course_id=addslashes($e_m_course_id);
          $e_m_ayear=addslashes($e_m_ayear);
          $e_m_cyear=addslashes($e_m_cyear);
          $e_m_atype=addslashes($e_m_atype);
          $estr="$e_m_exam_id : $e_m_course_id : $e_m_ayear : $e_m_cyear : $e_m_atype : $e_m_page";
          if($e_m_exam_id && $e_m_course_id && $e_m_ayear && $e_m_cyear && $e_m_atype )
          {



               $e_m_regno=$_POST['m_regno'];
               $m_sub_id=$_POST['m_sub_id'];


               for($i=0;$i<sizeof($e_m_regno);$i++)
               {
               $f_m_regno=addslashes($e_m_regno[$i]);

               $t_att='att_per_'.$i;
               $f_att=$_POST[$t_att];


               mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE cia_att_tb SET
          	del= "0",
          	updated_dt= "'.$a_user_dt.'",
          	updated_ip= "'.$a_user_ip.'",
          	updated_by= "'.$a_username.'"
          	where del = "1" AND exam_name="'.$e_m_exam_id.'" AND course_id="'.$e_m_course_id.'" AND academic_year="'.$e_m_ayear.'" AND current_year="'.$e_m_cyear.'" AND academic_type="'.$e_m_atype.'" AND register_no="'.$f_m_regno.'"');

               for($j=0;$j<sizeof($m_sub_id);$j++)
               {
               $e_m_sub_id=addslashes($m_sub_id[$j]);
               $f_m_att=addslashes($f_att[$j]);

               $sql_marks=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM cia_att_tb WHERE del=0 AND exam_name="'.$e_m_exam_id.'" AND course_id="'.$e_m_course_id.'" AND academic_year="'.$e_m_ayear.'" AND current_year="'.$e_m_cyear.'" AND academic_type="'.$e_m_atype.'" AND subject_id="'.$e_m_sub_id.'" AND register_no="'.$f_m_regno.'" '));
               $f_m_rid=$sql_marks['id'];



               if($f_m_rid=='' && $f_m_att!='' && $e_m_sub_id)
               {
               $sql_uquery="INSERT INTO cia_att_tb(exam_name, course_id, academic_year, current_year, academic_type, subject_id, register_no, att_per ,  created_dt, created_ip, created_by) VALUES ('$e_m_exam_id', '$e_m_course_id', '$e_m_ayear', '$e_m_cyear', '$e_m_atype', '".$e_m_sub_id."',  '$f_m_regno', '$f_m_att',  '$a_user_dt', '$a_user_ip','$a_username')";
               $result_uquery=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_uquery);
               }
               else if($f_m_rid && $e_m_sub_id)
               {
               $sql_uquery="UPDATE cia_att_tb SET
               exam_name='".$e_m_exam_id."',
               course_id='".$e_m_course_id."',
               academic_year='".$e_m_ayear."',
               current_year='".$e_m_cyear."',
               academic_type='".$e_m_atype."',
               subject_id='".$e_m_sub_id."',
               register_no='".$f_m_regno."',
               att_per ='".$f_m_att."',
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
                  $sql_acyear=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT DISTINCT(academic_year) FROM  cia_setup WHERE del=1 AND course_name="'.$course_name.'" AND academic_type="'.$atype.'" AND exam_status="0" ORDER BY academic_year DESC');
                  while(($row_acyear=mysqli_fetch_array($sql_acyear))!=false)
                  {
                    $ac_year=$row_acyear[0];

                    if($academic_year_array[$course_name][$atype]==$ac_year )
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
              echo '<label for="course_name" class="control-label col-sm-2">'.$degree_name.' | '.$department_short_name.' | '.$ref_academic_year.'</label><div class="col-sm-10">';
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

             echo '<input type="hidden" name="page" value="'.$page_name_ref.'" /> ';
               ?>
         </div>


          <?PHP
               } ?>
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



                 $subect_header.='<th width="20" valign="top" align="center"><small style="font-size:10px;">'.$c_subject_sname.'<br>('.$f_Subject_list[$counter]['cat'].')</small>

                <input type="hidden" name="m_sub_id['.$counter.']" id="m_sub_id" value="'.$c_subject_id.'" />
                </th>';


                $subect_iheader.='<td class="short_info" valign="top" align="center">'.$c_subject_sname.'<br>('.$f_Subject_list[$counter]['cat'].')</td>';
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

                    $total_pages=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT uregister_no, register_no, student_name, student_initial FROM student_profile_tb WHERE del=1 $reg_no_string ORDER BY academic_year DESC, register_no ASC, uregister_no ASC"));
                    if($counter>0)
                    $limit=floor(804/$counter);
                    else
                    $limit=30;

                    $start=0;
                    $page=$page_name_ref;
                    $news_link_details='exam_name='.$exam_name_ref.'&course_name='.$course_name_ref.'&';
                    $pagenation_details=call_pagenation($total_pages,$url,$page,$news_link_details,$limit);
                    if($pagenation_details[1])
                    $start=$pagenation_details[1];

                  if(($start+$limit)>$total_pages)
                  $current_count=$total_pages;
                  else
                  $current_count=($start+$limit);
                  if($total_pages>0)
                  $slimit='Showing '.($start+1).' to '.($current_count).' of '.$total_pages.' entries';
                  else
                  $slimit='Showing 0 to 0 of 0 entries';


               echo '
               <div class="form-group ">
                  <label for="course_name" class="control-label col-sm-2"> </label>
             <div class="col-sm-2">

                     <button class="btn btn-danger" name="Submit" type="submit" value="Go"> Go </button>
             </div>
             <div class="col-sm-6 text-right"> '.$slimit.' </div>
             </div>

                 <div class="form-group ">
                 <div class="col-sm-9">
                 <table class="table-bordered" cellspacing="0" cellpadding="3" ><thead>
               <tr bgcolor="#F4F4F4"><th  width="30">#</th><th  width="130">Roll.No</th><th width="250">Name</th>'.$subect_header.'
               <input type="hidden" name="m_exam_id" id="m_exam_id" value="'.$ref_exam_id.'" />
               <input type="hidden" name="m_course_id" id="m_course_id" value="'.$ref_course_id.'" />
               <input type="hidden" name="m_ayear" id="m_ayear" value="'.$ref_academic_year.'" />
               <input type="hidden" name="m_cyear" id="m_cyear" value="'.$ref_current_year.'" />
               <input type="hidden" name="m_atype" id="m_atype" value="'.$ref_academic_type.'" />
               </tr></thead><tbody>';

               $subect_iheader='<tr bgcolor="#F4F4F4"><td class="short_info"></td><td class="short_info"></td><td class="short_info"></td>'.$subect_iheader.'</tr>';


               $f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT uregister_no, register_no, student_name, student_initial FROM student_profile_tb WHERE del=1 $reg_no_string ORDER BY academic_year DESC, register_no ASC, uregister_no ASC  LIMIT $start,$limit");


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
                <td>
                <input type="hidden" name="m_regno['.$scount.']"  value="'.$register_no.'" />
                '.$register_no.'</td>
                <td nowrap>'.trim(stripslashes($student_name.' '.$student_initial)).'</td>';
                $counter=0;
                foreach($f_Subject_list as $sub_details)
                {

                     $sql_marks='SELECT id, att_per FROM cia_att_tb WHERE del=1 AND exam_name="'.$ref_exam_id.'" AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND subject_id="'.$sub_details['id'].'" AND register_no="'.$register_no.'" ';
                     $result_marks=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_marks);
                     $row_marks=mysqli_fetch_array($result_marks);
                     $ref_sid=$row_marks['id'];
                     $ref_att_per=$row_marks['att_per'];

                    echo '<td>
                   <input type="text" name="att_per_'.$scount.'['.$counter.']" class="form-control dtime" value="'.$ref_att_per.'" onkeyup="validatemarks(this);" maxlength="5" autocomplete="off" /> </td>';
                    $counter++;
                }
                echo '</tr>';

                $scount++;
                if($scount%13==0)
                echo $subect_iheader;



               }
               echo '</tbody></table></div></div>
               <div class="form-group" ><div class="col-sm-12 text-center">
                      '.$pagenation_details[0].'
        </div>
              </div>

               <div class="form-group" >
              <div class="col-sm-offset-2 col-sm-10">
                  <button class="btn btn-danger btn-lg" name="Submit" type="submit" value="Update">Save</button>
                  <input type="hidden" name="form_reset" value="'.date('His').rand(0000,1111).'" />
              </div>
          </div>
          ';
               }

          }
          else if($ref_academic_year && $ref_course_name && $ref_academic_type && $ref_exam_id){
               ?>
               <div class="form-group ">
                  <label for="course_name" class="control-label col-sm-2"> </label>
               <div class="col-sm-2">

                     <button class="btn btn-danger" name="Submit" type="submit" value="Go"> Go </button>
               </div>
               </div>
               <?PHP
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
   <script>


   function validatemarks(xxxxx) {
    var numval = xxxxx.value;
    curphonevar = numval.replace(/[\\B-Zb-z!"$%^&+\- *_={};:'@#~,\/<>?|`\]\[]/g,'');
    if(curphonevar.indexOf('A')>=0 || curphonevar.indexOf('a')>=0)
    curphonevar='A';
    xxxxx.value = curphonevar;
    var maintainplus = '';
    xxxxx.focus;
}

   </script>

  </body>
</html>
