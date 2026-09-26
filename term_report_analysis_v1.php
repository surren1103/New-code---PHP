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
        
            echo '<div class="form-group "> ';
//	 $pg_authetication_str=pgAuthentication('course_department'); 
	 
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
              echo '<label for="course_name" class="control-label col-sm-3">'.$degree_name.' | '.$department_short_name.' | '.$ref_academic_year.'</label><div class="col-sm-8">';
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
              echo '</div>';
              
           if($ref_academic_year && $ref_course_name && $ref_academic_type  && $ref_exam_id && $ref_course_id && $ref_current_year)
          { ?> <div class="form-group "><label class="col-sm-3"></label> <div class="col-sm-3">
    <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','marks_style_id')" /></div></div>
          <?PHP

          $att_header=array();
          $att_header[0]='Result Analysis : '.  $ref_academic_year;
          $att_header[1]=$ref_exam_label['exam_name'].' - '.$ref_exam_label['course'].' - '.$ref_academic_type;
          callPrintHeader($att_header,'1');



 }  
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

         $sql_section="SELECT A.exam_date, A.exam_session, A.internal_max, A.viva_max, A.external_max, A.pass_mark, B.subject_id, B.subject_name, B.subject_category, B.rid, C.subject_name, C.short_subject_name FROM cia_schedule_tb AS A INNER JOIN basic_subject_marks_tb AS B ON A.subject_id=B.subject_id  INNER JOIN basic_setup_subject_tb AS C ON C.id=B.rid WHERE A.del=1 AND B.del=1 AND A.academic_year ='$ref_academic_year'  AND A.current_year ='$ref_current_year'  AND A.academic_type ='$ref_academic_type'  AND A.course_id ='$ref_course_id' AND  A.exam_name='$ref_exam_id' AND C.del=1 AND C.academic_year='$ref_academic_year' AND C.course_id='$ref_course_id' AND C.semester_no='$ref_current_year' AND C.subject_enable=1 ORDER BY C.subject_order+0 ASC".$scat_order_str;
         $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
         $subject_id_list=array();
         $subject_id_string1='';
         $subject_id_string2='';
         $final_chart_details=array();
         $final_chart_subject='';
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
         $theory_practial_list=array();
         $theory_practial_cat=array();
         foreach($subject_id_list as $rsubid => $rsub_details)
         {
            $tmark=0;
           $final_chart_subject.='"'.$rsub_details['sname'].'", ';
           $subject_id_string1.='
           <th width="80" nowrap>'.$rsub_details['sname'].'</th>';
            foreach($rsub_details['exam'] as $subid => $sub_details)
            {
              $tmark+=$sub_details['tmark'];
             $scat=$sub_details['cat'];
             $theory_practial_cat[$rsubid]['total'][$scat]+=$sub_details['tmark'];
             $theory_practial_cat[$rsubid]['pass'][$scat]+=$sub_details['pmark'];
             $theory_practial_list[$rsubid][$scat][]=$subid;
            }
            $subject_id_list[$rsubid]['tmark']=$tmark;
            $total_subject_marks+=$tmark;
            $total_no_of_subject++;
         }
        
          $subject_details='
          <h4>Individual Department Pass Percentage</h4>';

           $sql_sub='SELECT GROUP_CONCAT( roll_no SEPARATOR ",") FROM cia_batch_tb WHERE del=1 AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND academic_type="'.$ref_academic_type.'" AND current_year="'.$ref_current_year.'" ';
           $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
           $row_section=mysqli_fetch_array($result_sub);
           $roll_no=$row_section[0];
           $reg_no_string='';
           $student_regno_list=explode(',',$roll_no);
           $reg_no_tmp=implode("' OR register_no='",$student_regno_list);
           if(trim(str_replace("' OR register_no='",'',$reg_no_tmp)))
           $reg_no_string=" AND (register_no='$reg_no_tmp') ";

           $f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, uregister_no, register_no, student_name, student_initial FROM student_profile_tb WHERE del=1 $reg_no_string ORDER BY academic_year DESC, uregister_no ASC");
           $student_regno=array();
           $student_total_marks=array();
           $student_pass_status=array();
           $student_fail_list=array();
           $student_fail_subject_list=array();
           $counter=0;
           while(($row_stu=mysqli_fetch_array($f_result_stu))!=false)
           {
                 $register_no=$row_stu['register_no'];
                 $uregister_no=$row_stu['uregister_no'];
                 $student_name=$row_stu['student_name'];
                 $student_initial=$row_stu['student_initial'];
                 $student_id=$row_stu['id'];
                 $student_name=trim(stripslashes($student_name.' '.$student_initial));


                // $subject_details.='<tr>                 <td >'.($counter+1).'</td>                 <td >'.$uregister_no.'</td>                 <td >'.$student_name.'</td>                 <td >1</td>                 <td >'.$total_no_of_subject.'</td>                 ';
                 $overall_total=0;
                 $overall_result=array('NONE'=>0, 'FAIL'=>0, 'AB'=>0, 'PASS'=>0);
                 foreach($subject_id_list as $rsubid => $rsub_details)
                 {
                  $r_status=array();
                  $c_status=0;
                  $c_total=0;

                  foreach($theory_practial_list[$rsubid] as $subcat => $subid_details)
                  {
                      $cat_totalm=$theory_practial_cat[$rsubid]['total'][$subcat];
                      $cat_passm=$theory_practial_cat[$rsubid]['pass'][$subcat];
                      $t_r_status=array();
                      $t_c_status=0;
                      $t_p_status='';
                      $t_c_total=0;

                   foreach($subid_details as $subid )
                   {
                   $sub_details=$rsub_details['exam'][$subid];


                   $sql_marks='SELECT id, i_marks, v_marks, e_marks, t_marks, p_status FROM cia_marks_tb WHERE del=1 AND exam_name="'.$ref_exam_id.'" AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND subject_id="'.$subid.'" AND register_no="'.$register_no.'" ';
                //   if($register_no=='2324001')
                //   {
                //       echo $sql_marks;
                //   }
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

                $pass_mark= $subject_id_list[$rsubid]['exam'][$subid]['pmark'];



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
                 //   else if($t_c_total>=$cat_passm)
                   else if($t_c_total>=$pass_mark)
                 {
                  $r_status['PASS']++;
                  $p_status='PASS';
                 }
                 else
                 {
                  $r_status['FAIL']++;
                  $p_status='FAIL';
                 }
                    //$subject_details.='<td '.($p_status!='PASS' && $p_status?' bgcolor="#FEC4C0"':'').'>'.$t_marks.'</td>';
                 }
                 
                 
                //  if($register_no=='2324001' || $register_no=='2324010' || $register_no=='2324048')
                //   {
                //       echo $r_status['PASS']."-".$c_status."<br>";
                //   }

                 
                 if($r_status['NONE']>0)
                 {
                   $p_label='--';
                   $overall_result['NONE']++;
                   $subject_id_list[$rsubid]['NONE']++;
                 }
                 else if($r_status['NA']>0)
                 {
                   $p_label='NA';
                //   $overall_result['NA']++;
                   $subject_id_list[$rsubid]['NA']++;
                   $overall_result['PASS']++;
                 }
                 else if($r_status['FAIL']>0)
                  {
                    $p_label='FAIL';
                    $overall_result['FAIL']++;
                    $subject_id_list[$rsubid]['FAIL']++;
                    $student_fail_subject_list[$student_id]['fail'].=$rsub_details['sname'].'-'.$c_total.',';
                  }
                  else if($r_status['AB']==$c_status)
                  {
                    $p_label='AB';
                    $overall_result['AB']++;
                    $subject_id_list[$rsubid]['AB']++;
                  }
                  else if($r_status['PASS']==$c_status)
                  {
                    $p_label='PASS';
                    $overall_result['PASS']++;
                    $subject_id_list[$rsubid]['PASS']++;
                    $mpre=round(($c_total/$subject_id_list[$rsubid]['tmark'])*100,2);
                    if($mpre>=75)
                    $subject_id_list[$rsubid]['DIST']++;
                    else if($mpre>=60)
                    $subject_id_list[$rsubid]['FIRST']++;

                    $subject_id_list[$rsubid]['topper'][$c_total][]=$student_id;

                  }
                  else
                  {
                    $p_label='-';
                    $overall_result['FAIL']++;
                    $subject_id_list[$rsubid]['FAIL']++;
                     $student_fail_subject_list[$student_id]['fail'].=$rsub_details['sname'].'-'.$c_total.',';
                  }

                  if($p_label!='NA' && $p_label!='--')
                  {
                    $subject_id_list[$rsubid]['TOTAL']++;
                  }

                //  $subject_details.='<td                  '.($p_label!='PASS'?' bgcolor="#FEC4C0"':'').'>                  '.($p_label=='PASS'?$c_total:$p_label).'</td>';
                 }
                 $student_total_marks[$overall_total][$student_id]=$student_id;

                 $student_regno[$student_id]['name']=$student_name;
                 $student_regno[$student_id]['rno']=$uregister_no;
                 
                //  if($register_no=='2324001' || $register_no=='2324010' || $register_no=='2324048')
                //  {
                //      echo $overall_result['PASS']."-".$total_no_of_subject;
                //  }

                 if($overall_result['NA']>0 && $overall_result['FAIL']==0 && $overall_result['NONE']==0 && $overall_result['PASS']==0 && $overall_result['AB']==0)
                    $student_pass_status['NA']++;
                 else if($overall_result['NONE']>0 && $overall_result['FAIL']==0 && $overall_result['NA']==0 && $overall_result['PASS']==0 && $overall_result['AB']==0)
                    $student_pass_status['NONE']++;
                 else if($overall_result['NONE']>0 || $overall_result['NA']>0)
                    $student_pass_status['FAIL']++;
                 else if($overall_result['FAIL']>0)
                 {
                    $student_pass_status['FAIL']++; 
                    $student_fail_list[$student_id]=$overall_total;
                 }
                    
                 else if($overall_result['AB']>0 && $overall_result['FAIL']==0 && $overall_result['NONE']==0 && $overall_result['NA']==0)
                    $student_pass_status['AB']++;
                 else if($overall_result['PASS']==$total_no_of_subject )
                 {
                       $student_regno[$student_id]['result']='PASS';
                         $student_pass_status['PASS']++;
                 }
                 else
                 {
                     $student_pass_status['FAIL']++;
                     $student_fail_list[$student_id]="";
                 }
                    


                 $counter++;
           }
           $total_no_of_student=$counter;

           $subject_details.='
           <table border="0" cellspacing="0" cellpadding="3" class="table table-bordered" id="mySampleTable">
           <thead>
           <tr bgcolor="#CCCCCC">
           <th width="100" height="25" >Subject</th>
           '.$subject_id_string1.'
           </thead> <tbody>';
           ///////////////////Total Number of Student//////////////
           $subject_details.='<tr><td height="25" nowrap>Total Number of Students</td>';
           $c_chart=0;
           $final_chart_details[$c_chart]['label']='Total Number of Students';
           $final_chart_details[$c_chart]['bg']='rgba(44, 62, 80,0.5)';
           $final_chart_details[$c_chart]['border']='rgba(44, 62, 80,1.0)';
           foreach($subject_id_list as $rsubid => $rsub_details)
           {
              $subject_details.='<td align="right">'.($rsub_details['TOTAL']+0).'</td>';
              $final_chart_details[$c_chart]['data'].=($rsub_details['TOTAL']+0).', ';
           }
           $subject_details.='</tr>';

           ///////////////////Total Number of Passed//////////////
           $subject_details.='<tr><td height="25" nowrap>Number of Students Passed</td>';
           $c_chart++;
           $final_chart_details[$c_chart]['label']='Number of Students Passed';
           $final_chart_details[$c_chart]['bg']='rgba(22, 160, 133,0.5)';
           $final_chart_details[$c_chart]['border']='rgba(22, 160, 133,1.0)';
           foreach($subject_id_list as $rsubid => $rsub_details)
           {
              $subject_details.='<td align="right">'.($rsub_details['PASS']+0).'</td>';
              $final_chart_details[$c_chart]['data'].=($rsub_details['PASS']+0).', ';
           }
           $subject_details.='</tr>';
           ///////////////////Total Number of Failed//////////////
           $subject_details.='<tr><td height="25" nowrap>Number of Students Failed</td>';
           $c_chart++;
           $final_chart_details[$c_chart]['label']='Number of Students Failed';
           $final_chart_details[$c_chart]['bg']='rgba(192, 57, 43,0.5)';
           $final_chart_details[$c_chart]['border']='rgba(192, 57, 43,1.0)';
           foreach($subject_id_list as $rsubid => $rsub_details)
           {
              $subject_details.='<td align="right">'.($rsub_details['FAIL']+0).'</td>';
              $final_chart_details[$c_chart]['data'].=($rsub_details['FAIL']+0).', ';
           }
           $subject_details.='</tr>';
           ///////////////////Total Number of Absent//////////////
           $subject_details.='<tr><td height="25" nowrap>Absentees</td>';
           $c_chart++;
           $final_chart_details[$c_chart]['label']='Absentees';
           $final_chart_details[$c_chart]['bg']='rgba(243, 156, 18,0.5)';
           $final_chart_details[$c_chart]['border']='rgba(243, 156, 18,1.0)';
           foreach($subject_id_list as $rsubid => $rsub_details)
           {
              $subject_details.='<td align="right">'.($rsub_details['AB']+0).'</td>';
              $final_chart_details[$c_chart]['data'].=($rsub_details['AB']+0).', ';
           }
           $subject_details.='</tr>';
           ///////////////////Total Number of Distinction//////////////
           $subject_details.='<tr><td height="25" nowrap>Distinction</td>';
           $c_chart++;
           $final_chart_details[$c_chart]['label']='Distinction';
           $final_chart_details[$c_chart]['bg']='rgba(39, 174, 96,0.5)';
           $final_chart_details[$c_chart]['border']='rgba(39, 174, 96,1.0)';
           foreach($subject_id_list as $rsubid => $rsub_details)
           {
              $subject_details.='<td align="right">'.($rsub_details['DIST']+0).'</td>';
              $final_chart_details[$c_chart]['data'].=($rsub_details['DIST']+0).', ';
           }
           $subject_details.='</tr>';
           ///////////////////Total Number of First Class//////////////
           $subject_details.='<tr><td height="25" nowrap>First Class </td>';
           $c_chart++;
           $final_chart_details[$c_chart]['label']='First Class';
           $final_chart_details[$c_chart]['bg']='rgba(41, 128, 185,0.5)';
           $final_chart_details[$c_chart]['border']='rgba(41, 128, 185,1.0)';
           foreach($subject_id_list as $rsubid => $rsub_details)
           {
              $subject_details.='<td align="right">'.($rsub_details['FIRST']+0).'</td>';
              $final_chart_details[$c_chart]['data'].=($rsub_details['FIRST']+0).', ';
           }
           $subject_details.='</tr>';
           ///////////////////Total Number of Pass %//////////////
           $subject_details.='<tr><td height="25" nowrap>Pass %</td>';
           $c_chart++;
           $final_chart_details[$c_chart]['label']='Pass %';
           $final_chart_details[$c_chart]['bg']='rgba(142, 68, 173,0.5)';
           $final_chart_details[$c_chart]['border']='rgba(142, 68, 173,1.0)';
           $tot_pass_pre=0;
           $tot_pcount=0;
           foreach($subject_id_list as $rsubid => $rsub_details)
           {
              $mpre=0;
              if($rsub_details['TOTAL']>0)
              {
              $mpre=round(($rsub_details['PASS']/$rsub_details['TOTAL'])*100,2);
              $tot_pass_pre+=$mpre;
              $tot_pcount++;
              }
              $subject_details.='<td align="right">'.$mpre.'%</td>';
              $final_chart_details[$c_chart]['data'].=($mpre+0).', ';
           }
           $subject_details.='</tr>';


           $subject_details.='</tbody></table>';
          ///////////////////Overall Pass Percentage//////////////

            $mpre=0;
            $total_no_of_student1=($total_no_of_student-($student_pass_status['NONE']+$student_pass_status['NA']));
            if($tot_pcount>0)
            $mpre=round(($tot_pass_pre/$tot_pcount),2);

            $subject_details.='
            <h4>Overall Pass Percentage</h4>
            <table  border="0" cellspacing="0" cellpadding="3" class="table table-bordered" >
            <thead>
            <tr bgcolor="#CCCCCC">
            <th width="100" height="25" >Pass %</th>
            </tr>
            </thead> <tbody>
            <tr> 
            <td height="25" align="right"><strong style="font-size:18px;">'.$mpre.'%</h4></td>
            </tbody></table>';
            /*
            <table  border="0" cellspacing="0" cellpadding="3" class="table table-bordered" style="display:none;">
            <thead>
            <tr bgcolor="#CCCCCC">
            <th width="100" height="25" >Total Number of Students</th>
            <th width="100">Passed</th>
            <th width="100">Failed</th>
            <th width="100">Absent</th>
            <th width="100">Pass %</th>
            </tr>
            </thead> <tbody>
            <tr>
            <td height="25" align="right" ><strong style="font-size:18px;">'.($total_no_of_student1+0).'</strong></td>
            <td align="right"><strong style="font-size:18px;">'.($student_pass_status['PASS']+0).'</strong></td>
            <td align="right"><strong style="font-size:18px;">'.($student_pass_status['FAIL']+0).'</strong></td>
            <td align="right"><strong style="font-size:18px;">'.($student_pass_status['AB']+0).'</strong></td>
            <td align="right"><strong style="font-size:18px;">'.$mpre.'%</h4></td>
            </tbody></table>';
            */






           ///////////////////Overall Toppers//////////////
           
        //   print_r($student_fail_list);
        
        // print_r($student_fail_subject_list);
           
           if(sizeof($student_total_marks)>0)
           {
             krsort($student_total_marks);
            //  print_r($student_total_marks);
             $rank=1;
             $result_details='';
            
            // print_r($student_regno);
            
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
               $subject_details.='
               <h4>Overall Topper</h4>
               <table border="0" cellspacing="0" cellpadding="3" class="table table-bordered" >
               <thead>
               <tr bgcolor="#CCCCCC">
               <th width="60" height="25" >Rank</th>
               <th width="150">Reg.No.</th>
               <th width="100">Marks</th>
               <th width="300">Name</th>
               </tr>
               </thead> <tbody>'.$result_details.'</tbody></table>';
             }
           }
           ///////////////////Subject Wise Topper//////////////
           $result_details='';
           foreach($subject_id_list as $rsubid => $rsub_details)
           {
             $topper_list=$rsub_details['topper'];
             if(sizeof($topper_list)>0)
             {
               krsort($topper_list);
               foreach($topper_list as $tmarks => $stu_details)
               {
                 $rspan=sizeof($stu_details);
                 if($rspan>1) $rspan=' rowspan="'.$rspan.'" ';
                 else $rspan='';
                 $result_details.='<tr><td '.$rspan.'  height="25">'.$rsub_details['name'].'</td>';
                 $rcount=0;
                 foreach($stu_details as $stu_id )
                 {
                   if($rcount>0)
                   $result_details.='<tr>';
                   $rcount++;
                   $result_details.='
                   <td  height="25">'.$student_regno[$stu_id]['rno'].'</td>
                   <td >'.$tmarks.'/'.$rsub_details['tmark'].'</td>
                   <td >'.$student_regno[$stu_id]['name'].'</td>
                   </tr>';
                 }
                 break;
               }
             }
           }
           if($result_details)
           {
             $subject_details.='
             <h4>Subject wise Topper</h4>
             <table border="0" cellspacing="0" cellpadding="3" class="table table-bordered" >
             <thead>
             <tr bgcolor="#CCCCCC">
             <th width="400" height="25" >Subject</th>
             <th width="150">Reg.No.</th>
             <th width="100">Marks</th>
             <th width="300">Name</th>
             </tr>
             </thead>
             <tbody> '.$result_details.'</tbody></table>';
           }

            
            $fail_student_details='
             <h4>Failed  Student Details</h4>
             <table border="0" cellspacing="0" cellpadding="3" class="table table-bordered" >
             <thead>
             <tr bgcolor="#CCCCCC">
             <th width="50" height="25" >S.No</th>
             <th width="200">Reg.No.</th>
             <th width="300">Name</th>
             <th width="100">Marks</th>
             <th width="200">Failed Subject(s)</th>
             </tr>
             </thead>';
             
             $sno=0;
             foreach($student_fail_list as $stu_id=>$smarks)
             {
                 $subjects_list=$student_fail_subject_list[$stu_id]['fail']?substr($student_fail_subject_list[$stu_id]['fail'],0,-1):'';
                 
                 $sno++;
                $fail_student_details.='<tr>
                  <td  >'.$sno.'</td>
                  <td  >'.$student_regno[$stu_id]['rno'].'</td>
                  <td >'.$student_regno[$stu_id]['name'].'</td>
                  <td >'.$smarks.'/'.$total_subject_marks.'</td>
                   <td>'.$subjects_list.'</td>
                  </tr>'; 
             }
            $fail_student_details.='</table>';
            
          echo $subject_details.$fail_student_details.'
          <canvas id="bar" height="300" width="1200" style="max-width:100%;" ></canvas>';



            if($final_chart_subject){

                ?>
<script src='js/jquery.js'></script>
 <script src="assets/chart-master/Chart.js?v=2"></script>
           <script>
           $(document).ready(function() {
              var barChartData = {
                   labels : [<?PHP echo substr($final_chart_subject,0,-2) ?>],
                   datasets : [
                     <?PHP
                     $datasets='';
                     foreach($final_chart_details as $did => $data_details)
                     {
                        $datasets.='
                        {
                            label: "'.$data_details['label'].'",
                            backgroundColor : "'.$data_details['bg'].'",
                            borderColor : "'.$data_details['border'].'",
                            borderWidth: 1,
                            data : ['.substr($data_details['data'],0,-2).']
                        },';
                     }
                     echo substr($datasets,0,-1);
                     ?>
                   ]
               };
               var ctx = document.getElementById("bar").getContext("2d");
                var myBar = new Chart(ctx, {
                    type: "bar",

                    data: barChartData,
                    options: {
                      animation: {
                 onComplete: function () {
                   var ctx = this.chart.ctx;
                   ctx.textAlign = "center";
                   ctx.textBaseline = "middle";
                   var chart = this;
                   var datasets = this.config.data.datasets;
                   datasets.forEach(function (dataset, i) {
                           ctx.font = "12px Arial";
                           ctx.fillStyle = "Black";
                           chart.getDatasetMeta(i).data.forEach(function (p, j) {
                           ctx.fillText(datasets[i].data[j], p._model.x, p._model.y - 5);
                         });

                   });
                 }
               },
                        tooltips: {
                            mode: "label"
                        },
                        scales: {
                      yAxes: [{
                          ticks: {
                              max: <?PHP echo $total_no_of_student+30 ?>,
                              min: 0,
                              stepSize: 30
                          }
                      }]
                  },
                        responsive: false,
                    }
                });

              });

          </script>
          <?PHP }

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
 <?PHP  echo $basic_js_details_array['basic']; ?>
 <script src="assets/chart-master/Chart.js?v=2"></script>
  </body>
</html>
