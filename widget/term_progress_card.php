<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
include("barchart.php");

if($_SERVER['REQUEST_METHOD']=='POST')
{

  $exam_name_ref=$_POST['exam_name'];
  $course_name_ref=$_POST['course_name'];
  $roll_no_list_ref=$_POST['roll_no_list'];
  if($_POST['Submit']=='Go')
  {
    $view_str=$exam_name_ref.'-'.$course_name_ref.' - '.$roll_no_list_ref;
  //////////////Update Log////////////////
  $log_object=array($url_ref,'Generate','Successful',$view_str,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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
                  $sql_acyear=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT DISTINCT(academic_year) FROM  cia_setup WHERE del=1 AND course_name="'.$course_name.'" AND academic_type="'.$atype.'" '.$exam_name_string.'  ORDER BY academic_year DESC');
                  while(($row_acyear=mysqli_fetch_array($sql_acyear))!=false)
                  {
                    $ac_year=$row_acyear[0];
                    $sql_exam=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, exam_name, exam_internal, exam_viva, exam_external, mark_option FROM  cia_setup WHERE del=1 AND course_name="'.$course_name.'" AND academic_year="'.$ac_year.'"  AND academic_type="'.$atype.'" ORDER BY id ASC');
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
                     if($exam_internal==1)
                     $ref_exam_option['exam_sheet']['Internal']='I';
                     if($exam_viva==1)
                     $ref_exam_option['exam_sheet']['Viva']='V';
                     if($exam_external==1)
                     $ref_exam_option['exam_sheet']['Theory']='E';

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
             $ref_rollno_textarea='';
             $ref_rollno='';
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

                  $sql_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT GROUP_CONCAT( roll_no SEPARATOR ",") FROM cia_batch_tb WHERE del=1 AND course_id="'.$c_id.'" AND academic_year="'.$ref_academic_year.'" AND academic_type="'.$ref_academic_type.'" AND current_year="'.$i.'" ');
                  $row_sub=mysqli_fetch_array($sql_sub);
                  $roll_no=$row_sub[0];

                  $ref_rollno_textarea.='<textarea id="cy_'.$c_id.'___'.$i.'" style="display:none;">'.$roll_no.'</textarea>';


              if($course_name_ref==$c_id.'___'.$i || $course_name_ref=='')
              {
              $ref_course_id=$c_id;
              $ref_current_year=$i;
              $course_name_ref=$c_id.'___'.$i;
              $ref_rollno=$roll_no;
              $ref_exam_label['course']=convertNYear($i, $course_name).' - '.$degree_name;
              $ref_exam_label['cYear']=convertNYear($i, $course_name).' Year';
              echo '<label><input type="radio" name="course_name" onclick="callRollNo(\''.$c_id.'___'.$i.'\')" value="'.$c_id.'___'.$i.'" checked> '.$i.' Year </label> ';
              }
              else
              echo '<label><input type="radio" name="course_name" onclick="callRollNo(\''.$c_id.'___'.$i.'\')" value="'.$c_id.'___'.$i.'"> '.$i.' Year </label> ';
              }
              echo '</div>';
             }



             $process_type_list=array('Completed','Pending', 'Printed', 'Not Printed');
             $mark_type_array=array();
             $process_type_array=array();

             if(sizeof($mark_option_ref)==0)
             $mark_option_ref=$ref_exam_option['exam_sheet'];
             if(sizeof($process_option_ref)==0)
             $process_option_ref=$process_type_list;

               ?>
         </div>



         <div class="form-group ">
             <label for="roll_no_list" class="control-label col-sm-2">Roll No./Reg No. (separated by ,)</label>
             <div class="col-sm-4">
                 <textarea name="roll_no_list" id="roll_no_list" class="form-control"><?PHP echo ($roll_no_list_ref?$roll_no_list_ref:$ref_rollno) ?></textarea>
             </div>
         </div>
         <div class="form-group"  id="f_status">
                          <div class="col-sm-offset-2 col-sm-10">
         <button class="btn btn-danger btn-lg" name="Submit" type="submit" value="Go">Go</button>
         <?PHP if($_POST['Submit']=='Go') { ?> &nbsp; &nbsp; &nbsp;
         <input type="button" name="Submit" value="Print" class="btn btn-info btn-lg" onclick="callPrintContent('att_report_span','0','marks_style_id')" /></div>
         <?PHP } ?>

                          </div>
                      </div>

     <?PHP
          } ?>



       <?PHP
        if($ref_academic_year && $ref_course_name && $ref_academic_type  && $ref_exam_id && $ref_course_id && $ref_current_year && $_POST['Submit']=='Go')
       {
       ?>
       <div class="form-group ">
       <div class="col-sm-10" id="att_report_span" style="display:none;">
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



      $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  signature_setup WHERE category="progress card" AND staff_order=1  AND del=1 ORDER BY ref_name ASC');
      $f_signature_setup=array();
      while(($row_section=mysqli_fetch_array($sql_section))!=false)
      {
           $refid=$row_section['ref_name'];
           $f_signature_setup[$refid]['name']=$row_section['staff_designation'];
           $f_signature_setup[$refid]['sign']=$row_section['staff_name'];
      }


       $sql_section="SELECT A.exam_date, A.exam_session, A.internal_max, A.viva_max, A.external_max, A.pass_mark, B.subject_id, B.subject_name, B.subject_category, B.rid, C.subject_name, C.short_subject_name FROM cia_schedule_tb AS A INNER JOIN basic_subject_marks_tb AS B ON A.subject_id=B.subject_id  INNER JOIN basic_setup_subject_tb AS C ON C.id=B.rid WHERE A.del=1 AND B.del=1 AND A.academic_year ='$ref_academic_year'  AND A.current_year ='$ref_current_year'  AND A.academic_type ='$ref_academic_type'  AND A.course_id ='$ref_course_id' AND  A.exam_name='$ref_exam_id' AND C.del=1 AND C.academic_year='$ref_academic_year' AND C.course_id='$ref_course_id' AND C.semester_no='$ref_current_year' AND C.subject_enable=1 ORDER BY C.subject_order+0 ASC".$scat_order_str;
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
        $c_rshort_sub_name=$row_section[11];
        if($c_rshort_sub_name=='')
        $c_rshort_sub_name=$c_rsub_name;
        $c_subject_category=$subject_type_array[$c_subject_cat];
        $c_subject_id=stripslashes($c_subject_id);
        $c_subject_name=stripslashes($c_subject_name);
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
       $tcolspan=7;
       $theory_practial_list=array();
       $theory_practial_marks=array();
       $graph_input_details=array();
       $theory_practial_cat=array();
       $graph_input_details['exam_name'][]=$ref_exam_label['exam_name'];
       $graph_input_details['yaxis']=array(0,50,100);
       $graph_input_details['title']='Analysis';
       $max_sub_marks_str='';
       foreach($subject_id_list as $rsubid => $rsub_details)
       {
         $esize=sizeof($rsub_details['exam'])+1;
         $tcolspan+=$esize;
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
        //////////For Graph//////////
        $graph_input_details['subject'][]=$rsub_details['sname'];
        $graph_input_details['total'][]=$tmark;
       }
       $subject_id_string1='
<table width="100%" cellspacing="0" cellpadding="3" border="0">
<tbody><tr>
<td class="marks_details border_top border_bottom border_right  border_left" align="center" width="25" valign="middle"><strong>SL.NO</strong></td>
<td class="marks_details border_top border_bottom border_right" align="center"  width="250" valign="middle"><strong>NAME OF THE SUBJECT</strong></td>';
       foreach($theory_practial_list as $scat => $stmp)
       {
         $tmark=$theory_practial_marks['I'][$scat];
         $mstr='';
         if(sizeof($tmark)>0)
         {
           $tmark=array_unique($tmark);
           $mstr="<br>(".max($tmark).")";
         }
         $subject_id_string1.='
         <td class="marks_details border_top border_bottom border_right" align="center" width="60" valign="middle"><strong>'.strtoupper(strtolower($scat)).'</strong>'.$mstr.'</td>';
       }
       $tmark=$theory_practial_marks['T'];
       $mstr='';
       $f_tmref=0;
       $mdiff_symbol=array();
       $marks_note_string='';
       if(sizeof($tmark)>0)
       {
         $tmark=array_unique($tmark);
         $f_tmref=max($tmark);
         $mstr="<br>(".$f_tmref.")";
         $tsym="";
         if(sizeof($tmark)>1)
         {
         sort($tmark);
         foreach($tmark as $mmax)
         {
              if($f_tmref!=$mmax)
              {
              $tsym.="*";
              $mdiff_symbol[$mmax]=" ".$tsym;
              $marks_note_string.=$tsym.' - Marks Obtained ('.$mmax.'), ';
              }
         }
         if($marks_note_string)
         $marks_note_string="<p class='subtitle3' style='z-index:2; font-size:0.7em; font-weight:normal;'> <strong>Note: </strong>".substr($marks_note_string,0,-2).'</p>';
         }

       }




         $subject_id_string1.='
         <td class="marks_details border_top border_bottom border_right" align="center" width="60" valign="middle"><strong>MARKS OBTAINED</strong>'.$mstr.'</td>
         <td class="marks_details border_top border_bottom border_right" align="center" width="60" valign="middle"><strong>CLASS HIGHEST</strong></td>
       </tr>';

        $subject_details='';

         $sql_sub='SELECT GROUP_CONCAT( roll_no SEPARATOR ",") FROM cia_batch_tb WHERE del=1 AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND academic_type="'.$ref_academic_type.'" AND current_year="'.$ref_current_year.'" ';
         $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
         $row_section=mysqli_fetch_array($result_sub);
         $roll_no=$row_section[0];
         $reg_no_string='';
         $student_regno_list=explode(',',$roll_no);
         $reg_no_tmp=implode("' OR register_no='",$student_regno_list);
         if(trim(str_replace("' OR register_no='",'',$reg_no_tmp)))
         $reg_no_string=" AND (register_no='$reg_no_tmp') ";

         $f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, uregister_no, register_no, student_name, student_initial, district, pincode, post, state, street, taluk, door_no, father_name, student_gender, father_mobile_1 FROM student_profile_tb WHERE del=1 $reg_no_string ORDER BY academic_year DESC, uregister_no ASC, register_no ASC");
         $student_regno=array();
         $student_total_marks=array();
         $student_progress_card=array();
         $counter=0;
         while(($row_stu=mysqli_fetch_array($f_result_stu))!=false)
         {
               $register_no=$row_stu['register_no'];
               $uregister_no=$row_stu['uregister_no'];
               $student_name=$row_stu['student_name'];
               $student_initial=$row_stu['student_initial'];
               $student_id=$row_stu['id'];



               $student_name=trim(stripslashes($student_name.' '.$student_initial));


               $subject_details='
               <div class="container">
               <div class="pheader">
               <div class="title_div">
               <p class="top_heading">Statement of Marks</p>
               <p class="top_content">'.$ref_exam_label['exam_name'].'
               <br>'.$ref_academic_year.' | '.$ref_exam_label['cYear'].'</span></p></div>
               </div>
               <div class="pbody">
<table height="629" align="center" width="100%" cellspacing="0" cellpadding="0" border="0">
<tbody>
<tr>
	<td align="left" valign="top" colspan="2">
		<table height="298" width="100%" cellspacing="0" cellpadding="0" border="0">
		<tr><td width="80%"  valign="top">
			<table width="100%" border="0">
			<tbody><tr>  <td valign="top"><p class="student_name">'.$student_name.' <span class="class_name">| '.$ref_exam_label['course'].'  &nbsp;</span></p>
			</td> </tr>
			<tr> <td class="roll_no" nowrap="nowrap" valign="top">R.No: '.(trim($uregister_no)?$uregister_no:$register_no).' </td>  </tr>
			</tbody></table>
               '.$subject_id_string1;

               $overall_total=0;
               $overall_result=array('NONE'=>0, 'FAIL'=>0, 'AB'=>0, 'PASS'=>0);
               $sub_count=0;
               $ref_graph_marks=array();
               foreach($subject_id_list as $rsubid => $rsub_details)
               {
                $r_status=array();
                $c_status=0;
                $t_exam=sizeof($rsub_details['exam']);
                $c_total=0;
                $msym=$subject_id_list[$rsubid]['tmark'];
                $subject_details.='
                <tr>
              <td class="psubject_name border_bottom border_right  border_left" height="12" align="center" valign="top" >'.(++$sub_count).'</td>
              <td class="psubject_name border_bottom border_right"  align="left" valign="top" style="padding-left:8px;">'.$rsub_details['name'].$mdiff_symbol[$msym].'</td>';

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
                $subject_details.='<td class="marks_details border_bottom border_right" align="right" valign="top" >'.($t_c_status>0?$t_c_total:'-').'&nbsp;</td>';

               }


               $tmp_total=$c_total;
               if($r_status['NONE']>0)
               {
                 $p_label='-';
                 $overall_result['NONE']++;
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
                $subject_details.='
                <td class="marks_details border_bottom border_right" align="right" valign="top">'.($p_label!='PASS'?'<u>'.$tmp_total.'</u>':$tmp_total).'&nbsp;</td>
                <td class="marks_details border_bottom border_right" align="right" valign="top">'.$rsub_details['tmax'].'&nbsp;</td>
                </tr>';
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


               $student_total_marks[$student_id]=$overall_total;
               if($p_label=='PASS')
               $student_total_marks[$student_id]+=$total_subject_marks;


              $total_percentage=0;
              if($total_subject_marks>0)
              $total_percentage=round((($overall_total/$total_subject_marks)*100),2);
              /* $subject_details.='<td>'.$overall_total.'</td>
               <td '.($p_label!='PASS'?' bgcolor="#FEC4C0"':'').'>'.$p_label.'</td>
               </tr>'; */
               $counter++;
               ///////////////////Subject Wise Attendance Percentage/////////////////
               $final_attendance=array();
               $final_attendance['name']='<tr><td class="marks_details border_top border_bottom border_right  border_left" width="40" height="20" style="padding-left:8px;"><strong>#</strong></td>';
               foreach($theory_practial_list as $scat => $stmp)
               {
               $final_attendance['type'][$scat]='<tr><td class="psubject_name border_bottom border_right  border_left" height="20" style="padding-left:8px;"><strong>'.$scat.'</strong></td>';
               }

               foreach($subject_id_list as $rsubid => $rsub_details)
               {
                    $final_attendance['name'].='<td class="marks_details border_top border_bottom border_right" width="40"><strong>'.$rsub_details['sname'].'</strong></td>';
                    $f_att_details=array();
                    foreach($rsub_details['exam'] as $att_sid => $att_sdetails)
                    {
                         $sql_marks='SELECT att_per FROM cia_att_tb WHERE del=1 AND exam_name="'.$ref_exam_id.'" AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND subject_id="'.$att_sid.'" AND register_no="'.$register_no.'" ';
                         $result_marks=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_marks);
                         $row_marks=mysqli_fetch_array($result_marks);
                         $att_per=$row_marks['att_per'];
                         $acat=$att_sdetails['cat'];
                         if($acat=='')$acat='Theory';
                         if($att_per!=''){
                         $f_att_details['tot'][$acat]+=($att_per);
                         $f_att_details['count'][$acat]++;
                         }
                    }

                    foreach($theory_practial_list as $scat => $stmp)
                    {
                    if($f_att_details['tot'][$scat]!='')
                    $fatt_tot=$f_att_details['tot'][$scat];
                    else
                    $fatt_tot='';
                    if($f_att_details['count'][$scat]>1)
                    {
                    if($f_att_details['tot'][$scat]!='')
                    $fatt_tot=round(($f_att_details['tot'][$scat]/$f_att_details['count'][$scat]),0);
                    else
                    $fatt_tot='';
                    }
                    $final_attendance['type'][$scat].='<td class="psubject_name border_bottom border_right" align="right">'.($f_att_details['count'][$scat]>0?$fatt_tot:'-').' &nbsp;</td>';
                    }
               }
               $fatt_table='<table width="100%" cellspacing="0" cellpadding="0" border="0">'.$final_attendance['name'].'<tr>';
               foreach($theory_practial_list as $scat => $stmp)
               {
                    $fatt_table.=$final_attendance['type'][$scat].'</tr>';
               }
               $fatt_table.='</table>';


              $subject_details.='</table>'.$marks_note_string.'<p class="subtitle3">Attendance</p>'.$fatt_table.'<br>
              </td><td width="20%" style="padding-left:20px; padding-top: 15px;">
			<table height="298" width="120" cellspacing="0" cellpadding="0" border="0">
			<tbody><tr>
			<td class=" border_top border_bottom border_right  border_left" nowrap="nowrap" height="60" align="center" width="107">
			<p class="subtitle3">Total Marks</p>
			<p class="subtitle1">  '.$overall_total.' </p>
			<p class="subtitle6">out of '.$total_subject_marks.'</p>  </td>
			</tr>
			<tr>
			<td class="border_bottom border_right  border_left" nowrap="nowrap" height="60" align="center">
			<p class="subtitle3">Result</p>
			<p class="subtitle1"> '.$p_label.' </p>  </td>
			</tr>';

/*<tr>
<td class="border_bottom border_right  border_left" nowrap="nowrap" height="60" align="center"><p class="subtitle3">Position</p>
<p class="subtitle1"> 18 </p>
<p class="subtitle6">out of 31</p></td>
</tr>*/
$student_photo='';
$student_photo_path='files/student_idcard/'.$register_no.'.png';
if(file_exists($student_photo_path))
$student_photo='<img src="thumb.php?src='.$student_photo_path.'&size=150x200" >';

$student_progress_card[$student_id]['rollno']=$register_no;
$student_progress_card[$student_id]['regno']=$uregister_no;
$student_progress_card[$student_id]['header']=$subject_details;
$student_progress_card[$student_id]['graph'][0]=$ref_graph_marks;
$student_progress_card[$student_id]['body']='


			</tbody></table>
		</td></tr></table>
	</td>
</tr>
<tr>
<td style="padding-left:25px;" align="left" width="53%" valign="top">  ';




$student_progress_card[$student_id]['footer']='
              </td>
<td style="padding-top:15px; padding-left:10px; padding-right:5px;" align="left" width="47%" valign="top">


<table width="100%" cellspacing="0" cellpadding="0" border="0">
<tbody>
<tr>
<td class="subtitle3" valign="top">&nbsp;Remarks</td>
</tr>
<tr>
<td height="30" valign="top"><p class="subtitle3" style="z-index:2; font-size:0.8em; font-weight:normal;">'.call_remarks($p_label, $total_percentage).'</p><p class="subtitle3" style="z-index:2; font-size:0.8em;">&nbsp;</p></td>
</tr>
<tr>
<td class="subtitle3" style="font-size: 0.7em;" height="65" valign="bottom">'.($f_signature_setup[1]['sign']?'<img src="files/stf_signature/'.$f_signature_setup[1]['sign'].'" style="position: relative; height: 60px; margin-bottom: -23px;" />':'').'<br>'.$f_signature_setup[1]['name'].' </td>
</tr>
<tr>
<td class="subtitle3" style="font-size: 0.7em;" height="80" valign="bottom">'.($f_signature_setup[2]['sign']?'<img src="files/stf_signature/'.$f_signature_setup[2]['sign'].'"  style="position: relative; height: 60px; margin-bottom: -23px;" />':'').'<br>&nbsp;'.$f_signature_setup[2]['name'].'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Parent Signature </td>
</tr>
<tr>
<td valign="top"> </td>
</tr>
</tbody></table></td>
</tr>
</tbody>
</table>
<div class="student_image">'.$student_photo.'</div>
</div>
<div class="pfooter">
<table align="center" width="100%" cellspacing="0" cellpadding="0" border="0">
<tbody>
<tr>
<td style="padding-left:23px;" align="left" width="53%" valign="top">
<div class="title_div" style=" margin-top:50px; padding:0px;">
<p class="top_heading">Statement of Marks</p>
<p class="top_content">'.$ref_exam_label['exam_name'].'
<br>'.$ref_academic_year.' | '.$ref_exam_label['cYear'].'</span></p></div>
</div>

<div style=" margin-top:100px; width:100%; float:left;">
<p class="footer_company"><strong>From<br>Adhiparasakthi Dental College & Hospital</strong>
<br>GST Road, Melmaruvathur - 603319.
<br>Ph: 044 - 2752 8082 & 83.<br>https://www.apdch.edu.in</p>
</div>
</td>
<td align="left" width="47%" valign="top">
<table width="100%" border="0">
<tbody><tr>
<td height="50"><div style=" margin:30px 30px 0 0; float:right; border:dashed 1px #999; width:55px; height:65px; line-height:65px; font-size:11px; color:#999; text-align:center;"> Stamp </div></td>
</tr>
<tr>
<td align="center"> </td>
</tr>
<tr>
<td>&nbsp;</td>
</tr>
<tr>
<td>
<div style=" margin-top:50px;">
<p class="student_address"><strong>To</strong><br>'.formatAddress($row_stu).'</div></td>
</tr>
</tbody></table></td>
</tr><tr>
<td colspan="2" align="left" valign="top" style="padding-left:23px;">
<p class="footer_message"> Knowledge coming from experience is more important than knowledge coming from education alone. - Amma</p></td>
</tr>
</tbody>
</table>
</div></div>
';
         }
         $total_number_of_student=$counter;

         $position_list='';
         if(sizeof($student_total_marks)>0)
         {
           arsort($student_total_marks);
           $pos=0;
           $previous_total='';
           foreach($student_total_marks as $key=>$value)
           {
             if($value>0)
             {
             if($previous_total!=$value)
             {
             $previous_total=$value;
             $pos++;
             }
             $student_progress_card[$key]['position']=$pos;
             }
             else
             $student_progress_card[$key]['position']='-';
           }
           $filter_status=0;
           $roll_no_array=array();
           $roll_no_list_ref=str_replace(' ','',$roll_no_list_ref);
           if(trim($roll_no_list_ref))
           {
              $filter_status=1;
              $roll_no_array=explode(',',$roll_no_list_ref);
           }

           $scount=0;
         foreach($student_progress_card as $student_id => $card_details)
         {

           if($filter_status==0 || ($filter_status==1 && in_array($card_details['rollno'],$roll_no_array)==true || in_array($card_details['regno'],$roll_no_array)==true))
           {
           $fpath="files/pcard/".$ref_exam_id."_".$student_id.".jpg";
           echo $card_details['header'].'
           <tr>
           <td class="border_bottom border_right  border_left" nowrap="nowrap" height="60" align="center"><p class="subtitle3">Position</p>
           <p class="subtitle1"> '.$card_details['position'].' </p>
           <p class="subtitle6">out of '.$total_number_of_student.'</p></td>
           </tr>
           '.$card_details['body'].'<img src="'.draw_barchart(
             $graph_input_details['title'],
             $graph_input_details['exam_name'],
             $graph_input_details['yaxis'],
             $graph_input_details['subject'],
             $card_details['graph'],
             $graph_input_details['total'],
             10,
             $fpath).'?v=1" height="220" style="width:auto; max-width:100%;" />'.$card_details['footer'];
             $scount++;
           }
         }
         }

   ?>
   </div>
   <div class="col-sm-10" >

     <?PHP  if($scount>0)
     {
       echo '<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>"'.$scount.'"</strong> Mark statement generated successfully. Press "Print" button for preview or print...</div>';
     } ?>
   </div>
   </div>
   <?PHP } ?>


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
<?PHP echo $ref_rollno_textarea; ?>
<textarea id="marks_style_id" style="display:none;"><?PHP $style_txt="<link href='css/progress_card.css?v=".date('dmyHis')."' rel='stylesheet' type='text/css' />"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
<?PHP

function call_remarks($pass_status, $mark_per)
{
if($pass_status=='PASS')
{
if($mark_per>=95)
{
$grade='Outstanding Performance! Keep it up.';
}
else if($mark_per>=90)
{
$grade='Excellent Performance! Try to achieve outstanding scores.';
}
else if($mark_per>=75)
{
$grade='Very Good Performance!  Try to achieve more scores.';
}
else if($mark_per>=70)
{
$grade='Good Performance!  Try to achieve more scores.';
}
else
{
$grade='You have secured average scores, you can put in your potential to score more.';
}
}
else
$grade='You need to do well with writing to get good scores.';
return $grade;
}


function formatAddress($row_stu)
{
     $district=$row_stu['district'];
     $pincode=$row_stu['pincode'];
     $post=$row_stu['post'];
     $state=$row_stu['state'];
     $street=$row_stu['street'];
     $taluk=$row_stu['taluk'];
     $door_no=$row_stu['door_no'];
     $u_father_name=$row_stu['father_name'];
     $u_student_gender=$row_stu['student_gender'];
     $u_father_mobile_1=$row_stu['father_mobile_1'];

     $register_no=$row_stu['register_no'];
     $uregister_no=$row_stu['uregister_no'];
     $student_name=$row_stu['student_name'];
     $student_initial=$row_stu['student_initial'];
     $student_id=$row_stu['id'];



     $student_name=trim(stripslashes($student_name.' '.$student_initial));


     if($u_father_name)
     if(strtolower($u_student_gender)=='female')
     $u_father_name="D/O. ".$u_father_name.",<br>";
     else
     $u_father_name="S/O. ".$u_father_name.",<br>";
     if($u_father_mobile_1)
     $u_father_mobile_1="<br>M: ".$u_father_mobile_1;



     $street=trim(stripslashes($street));
     $post=trim(stripslashes($post));
     $taluk=trim(stripslashes($taluk));
     $district=trim(stripslashes($district));
     $state=trim(stripslashes($state));
     $pincode=trim(stripslashes($pincode));
     $door_no=trim(stripslashes($door_no));

     $address_details='';
if($door_no)
{
if(substr(trim($door_no),-1)==',')
$address_details=$door_no.' ';
else
$address_details=$door_no.', ';
}
if($street)
{
if(substr($street,-1)==',')
$address_details.=$street.'<br>';
else
$address_details.=$street.',<br>';
}
if($post)
{
if(substr($post,-1)==',')
$address_details.=$post.'<br>';
else
$address_details.=$post.',<br>';
}
if($taluk)
{
if(substr($taluk,-1)==',')
$address_details.=$taluk.'<br>';
else
$address_details.=$taluk.',<br>';
}
if($district)
{
if(substr($district,-1)==',')
$address_details.=substr($district,0,-1).'<br>';
else
$address_details.=$district.',<br>';
}
$address_details=trim($address_details);
if(substr(trim($address_details),-5)==',<br>')
{
$address_details=substr($address_details,0,-5);
}
else if(substr(trim($address_details),-4)=='<br>')
{
$address_details=substr($address_details,0,-4);
}
if($pincode!='' && $address_details!='')
{
$address_details.=' - '.$pincode.'.';
}

$address_details='<strong>'.$student_name.'</strong><br>'.$u_father_name.$address_details.$u_father_mobile_1;

return $address_details;
}

   echo $basic_js_details_array['basic']; ?>
<script>
function callRollNo(rid)
{
   document.getElementById("roll_no_list").value=document.getElementById("cy_"+rid).value;
}
</script>


  </body>
</html>
