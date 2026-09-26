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
$academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_array['P.G']=$row_c_academic['pg_academic_year'];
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
         $exam_name_string=' academic_year="'.$academic_year_array['U.G'].'" OR academic_year="'.$academic_year_array['P.G'].'" OR';
         foreach($academic_year_array['EXAM'] as $eac_year)
         $exam_name_string.=' academic_year="'.$eac_year.'" OR';
         $exam_name_string=' AND ('.substr($exam_name_string,0,-2).') ';

           $sql_section='SELECT DISTINCT(course_name) FROM basic_setup_course_tb WHERE  del=1 ORDER BY c_order ASC';
             $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
             $atype_array=array('Regular', 'Additional');
             while(($row_section=mysqli_fetch_array($result_section))!=false)
               {
                $course_name=$row_section['course_name'];

                foreach($atype_array as $atype)
                {
                  $sql_acyear=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT DISTINCT(academic_year) FROM  cia_setup WHERE del=1 AND course_name="'.$course_name.'" AND academic_type="'.$atype.'"  '.$exam_name_string.' AND exam_status="0" ORDER BY academic_year DESC');
                  while(($row_acyear=mysqli_fetch_array($sql_acyear))!=false)
                  {
                    $ac_year=$row_acyear[0];
                    $sql_exam=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id,exam_name, exam_internal, exam_viva, exam_external, mark_option FROM  cia_setup WHERE del=1 AND course_name="'.$course_name.'" AND academic_year="'.$ac_year.'"  AND academic_type="'.$atype.'" AND exam_status="0" ORDER BY id ASC');
                    echo '<optgroup label="'.$course_name.' | '.$ac_year.' ('.$atype.')">';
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
              echo '<label for="course_name" class="control-label col-sm-2">'.$degree_name.' | '.$ref_academic_year.'</label><div class="col-sm-6">';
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

          <?PHP
           if($ref_academic_year && $ref_course_name && $ref_academic_type  && $ref_exam_id && $ref_course_id && $ref_current_year)
          { ?> <div class="col-sm-3">
    <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','marks_style_id')" /></div>
          <?PHP

          $att_header=array();
          $att_header[0]='Term Report';
          $att_header[1]=$ref_exam_label['exam_name'];
          callPrintHeader($att_header);



 } ?>
          </div>
         <?PHP
          if($ref_academic_year && $ref_course_name && $ref_academic_type  && $ref_exam_id && $ref_course_id && $ref_current_year)
         {
         ?>
         <div class="form-group ">
         <div class="col-sm-10" id="att_report_span">
         <?PHP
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

         $sql_section="SELECT A.exam_date, A.exam_session, A.internal_max, A.viva_max, A.external_max, A.pass_mark, B.subject_id, B.subject_name, B.subject_category, B.rid, C.subject_name FROM cia_schedule_tb AS A INNER JOIN basic_subject_marks_tb AS B ON A.subject_id=B.subject_id  INNER JOIN basic_setup_subject_tb AS C ON C.id=B.rid WHERE A.del=1 AND B.del=1 AND A.academic_year ='$ref_academic_year'  AND A.current_year ='$ref_current_year'  AND A.academic_type ='$ref_academic_type'  AND A.course_id ='$ref_course_id' AND  A.exam_name='$ref_exam_id' AND C.del=1 AND C.academic_year='$ref_academic_year' AND C.course_id='$ref_course_id' AND C.semester_no='$ref_current_year' AND C.subject_enable=1 ORDER BY C.subject_order+0 ASC".$scat_order_str;
         $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
         $subject_id_list=array();
         $subject_id_string1='';
         $subject_id_string2='';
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
          $c_subject_category=$subject_type_array[$c_subject_cat];
          $c_subject_id=stripslashes($c_subject_id);
          $c_subject_name=stripslashes($c_subject_name);
          $tmark=$c_internal_max+$c_viva_max+$c_external_max;
          $subject_id_list[$c_rid]['name']=stripslashes($c_rsub_name);
          $subject_id_list[$c_rid]['exam'][$c_subject_id]['id']=$c_subject_id;
          $subject_id_list[$c_rid]['exam'][$c_subject_id]['pmark']=$c_pass_mark;
          $subject_id_list[$c_rid]['exam'][$c_subject_id]['tmark']=$tmark;
          $subject_id_list[$c_rid]['exam'][$c_subject_id]['cat']=$c_subject_category;
         }
         $total_no_of_subject=0;
         $total_subject_marks=0;
         $tcolspan=7;
         foreach($subject_id_list as $rsubid => $rsub_details)
         {
           $esize=sizeof($rsub_details['exam'])+1;
           $tcolspan+=$esize;
          $subject_id_string1.='
          <th colspan="'.$esize.'">'.$rsub_details['name'].'</th>';
          $tmark=0;
          foreach($rsub_details['exam'] as $subid => $sub_details)
          {
            $tmark+=$sub_details['tmark'];
            $subject_id_string2.='
           <th class="text-center"><small><strong>'.$sub_details['cat'].'</strong>
           <br>'.$sub_details['tmark'].'</small></th>';

          }
          $subject_id_list[$rsubid]['tmark']=$tmark;
          $total_subject_marks+=$tmark;
          $total_no_of_subject++;
          $subject_id_string2.='
         <th class="text-center"><small><strong>Total</strong>
         <br>'.$tmark.'</small></th>';

         }

          $subject_details='
          <h4>Statement of Marks - '.$ref_exam_label['exam_name'].' | '.$ref_exam_label['course'].'  </h4>';

           $subject_details.='
           <table width="100%" border="0" cellspacing="0" cellpadding="3" class="table table-bordered" id="mySampleTable">
           <thead>
           <tr >
           <th width="20" colspan="'.$tcolspan.'" style="border-top:0px; border-left:0px; border-right:0px;"></th>
           </tr>
           <tr bgcolor="#CCCCCC">
           <th width="30" height="80" rowspan="2">#</th>
           <th width="100" nowrap rowspan="2">Roll No</th>
           <th width="100" nowrap rowspan="2">Reg. No</th>
           <th width="200" nowrap rowspan="2">Student Name</th>
           <th width="20" nowrap rowspan="2">App</th>
           <th width="20" nowrap rowspan="2">No. of Papers</th>
           '.$subject_id_string1.'
           <th width="20" nowrap rowspan="2">Over all Total</th>
           <th width="20" nowrap rowspan="2">Results</th>
           </tr> <tr  bgcolor="#CCCCCC">'.$subject_id_string2.'</tr>
           </thead>
           <tfoot>
           <tr >
           <th width="30" colspan="'.$tcolspan.'"  style="border-bottom:0px; border-left:0px; border-right:0px;"></th>
           </tr>
           </tfoot><tbody>';


           $sql_sub='SELECT GROUP_CONCAT( roll_no SEPARATOR ",") FROM cia_batch_tb WHERE del=1 AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND academic_type="'.$ref_academic_type.'" AND current_year="'.$ref_current_year.'" ';
           $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
           $row_section=mysqli_fetch_array($result_sub);
           $roll_no=$row_section[0];
           $reg_no_string='';
           $student_regno_list=explode(',',$roll_no);
           $reg_no_tmp=implode("' OR register_no='",$student_regno_list);
           if(trim(str_replace("' OR register_no='",'',$reg_no_tmp)))
           $reg_no_string=" AND (register_no='$reg_no_tmp') ";

           $f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, uregister_no, register_no, student_name, student_initial FROM student_profile_tb WHERE del=1 $reg_no_string ORDER BY academic_year DESC, uregister_no ASC ");
           $student_regno=array();
           $student_total_marks=array();
           $counter=0;
           while(($row_stu=mysqli_fetch_array($f_result_stu))!=false)
           {
                 $register_no=$row_stu['register_no'];
                 $uregister_no=$row_stu['uregister_no'];
                 $student_name=$row_stu['student_name'];
                 $student_initial=$row_stu['student_initial'];
                 $student_id=$row_stu['id'];
                 $student_name=trim(stripslashes($student_name.' '.$student_initial));


                 $subject_details.='<tr>
                 <td >'.($counter+1).'</td>
                 <td >'.$register_no.'</td>
                 <td >'.$uregister_no.'</td>
                 <td >'.$student_name.'</td>
                 <td >1</td>
                 <td >'.$total_no_of_subject.'</td>
                 ';
                 $overall_total=0;
                 $overall_result=array('NONE'=>0, 'FAIL'=>0, 'AB'=>0, 'PASS'=>0);
                 foreach($subject_id_list as $rsubid => $rsub_details)
                 {
                  $r_status=array();
                  $c_status=0;
                  $t_exam=sizeof($rsub_details['exam']);
                  $c_total=0;
                 foreach($rsub_details['exam'] as $subid => $sub_details)
                 {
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
                     if(strtolower($t_marks)!='a')
                     {
                       $c_total+=$t_marks;
                       $overall_total+=$t_marks;
                     }
                     $r_status[$p_status]++;
                   }
                   else
                   $r_status['NONE']++;
                   $c_status++;


                  $subject_details.='<td '.($p_status!='PASS' && $p_status?' bgcolor="#FEC4C0"':'').'  align="right">'.$t_marks.'</td>';
                 }
                 if($r_status['NONE']>0)
                 {
                   $p_label='-';
                   $overall_result['NONE']++;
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

                  $subject_details.='<td
                  '.($p_label!='PASS'?' bgcolor="#FEC4C0"':'').' align="right">
                  <strong>'.($p_label=='PASS'?$c_total:$p_label).'<strong></td>';
                 }
                 $student_total_marks[$overall_total][$student_id]=$student_id;

                 $student_regno[$student_id]['name']=$student_name;
                 $student_regno[$student_id]['rno']=$uregister_no;

                 if($overall_result['NONE']>0)
                   $p_label='-';
                 else if($overall_result['FAIL']>0)
                   $p_label='FAIL';
                 else if($overall_result['AB']>0 && $overall_result['FAIL']==0 && $overall_result['NONE']==0)
                   $p_label='AB';
                 else if($overall_result['PASS']==$total_no_of_subject)
                 {
                       $student_regno[$student_id]['result']='PASS';
                        $p_label='PASS';
                 }
                 else
                   $p_label='FAIL';




                 $subject_details.='<td  align="right">'.$overall_total.'</td>
                 <td '.($p_label!='PASS'?' bgcolor="#FEC4C0"':'').' >'.$p_label.'</td>
                 </tr>';
                 $counter++;
           }
          $subject_details.='</table>';

          if(sizeof($student_total_marks)>0)
          {
            krsort($student_total_marks);
            $rank=1;
            $result_details=''; 

            foreach($student_total_marks as $tmarks => $stu_details)
            {
              $p_rank_tot=0;
               if($tmarks>0)
               {
               foreach($stu_details as $stu_id )
               {
               if($student_regno[$stu_id]['result']=='PASS')
               {
                    $result_details.='<tr>
                    <td  height="25">'.($rank).' Rank</td>
                    <td >'.$student_regno[$stu_id]['rno'].'</td>
                    <td >'.$tmarks.'/'.$total_subject_marks.'</td>
                    <td >'.$student_regno[$stu_id]['name'].'</td>
                    </tr>';
                    $p_rank_tot++;
               }
               }

               if($p_rank_tot>0)
               $rank++;

              if($rank>3)
              break;
             }
            }
            if($result_details)
            {
              $result_details='
              <table width="30%" border="0" cellspacing="0" cellpadding="3" class="table table-bordered" >
              <tbody><tr bgcolor="#CCCCCC">
              <td height="30" colspan="4">Results</td>
              </tr>'.$result_details.'</tbody></table>';
            }


          }
          echo $subject_details.$result_details;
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
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>
<textarea id="marks_style_id" style="display:none;"><?PHP $style_txt="<link href='css/exam.css?v=1' rel='stylesheet' type='text/css' />"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
 <?PHP   echo $basic_js_details_array['basic']; ?>

  </body>
</html>
