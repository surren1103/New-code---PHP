<?PHP 
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
		<?PHP   echo $basic_style_details_array['basic']; ?>
    <style>
    .shide{ display:none; }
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
			   <!-- Popup message-->



             <?PHP
             $sql_search="SELECT * FROM student_profile_tb WHERE del=1 AND register_no='$a_username' ";
             $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
             $row_stu=mysqli_fetch_array($result_search);
             $u_sid=$row_stu['id'];
             $u_admission_no=$row_stu['admission_no'];
             $u_course_id=$row_stu['course_id'];
             $u_uregister_no=$row_stu['uregister_no'];
             $u_register_no=$row_stu['register_no'];
             $u_student_name=$row_stu['student_name'];
             $u_student_initial=$row_stu['student_initial'];

             $sql_course='SELECT course_name, degree_name, department_name, course_duration FROM basic_setup_course_tb WHERE id="'.$u_course_id.'" ';
             $result_course=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_course);
             $row_course=mysqli_fetch_array($result_course);
             $bs_course_name=$row_course['course_name'];
             $bs_degree_name=$row_course['degree_name'];
             $bs_department_name=$row_course['department_name'];
             $bs_course_duration=$row_course['course_duration'];
             $bs_degree_name=stripslashes($bs_degree_name).(trim($bs_department_name)?" - ".stripslashes($bs_department_name):"");

             $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
             $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
             $row_c_academic=mysqli_fetch_array($result_c_academic);
             $academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
             $academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
             $academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year']; 
             
             $ac_year=$academic_year_array[$bs_course_name]['regular'];
             $ac_year_string=" AND academic_year='$ac_year' AND academic_batch='regular' ";
             if($bs_course_name=='U.G'){
              $ac_year_string=" AND ((academic_year='$ac_year' AND academic_batch='regular') OR (academic_year='".$academic_year_array[$bs_course_name]['additional']."' AND academic_batch='additional'))";   
             }

             $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$u_sid' $ac_year_string AND course_id='$u_course_id' ORDER BY academic_year DESC, academic_batch DESC"); 
             $row_ac=mysqli_fetch_array($sql_ac);
             $ua_id =$row_ac['id'];
             $ua_current_year=$row_ac['current_year'];
             $ua_academic_type=$row_ac['academic_type'];
             $ua_academic_batch=$row_ac['academic_batch'];
             $ac_year=$row_ac['academic_year'];

             $ref_academic_year=$ac_year;
             $ref_course_name=$bs_course_name;
             $ref_course_id=$u_course_id;
             $ref_current_year=$ua_current_year;
             $ref_academic_type=$ua_academic_batch;
             $ref_student_no=$u_sid;
 
             ?>

             <div class="profile-nav col-sm-3">
               <section class="panel">
               <header class="panel-heading">
               Exam
               </header>
                 <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

                   <ul class="nav nav-pills nav-stacked">



                 <?PHP
                 $exam_name_ref=$_POST['exam_id'];
                 $ref_exam_id='';
                 $sql_exam=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, exam_name, exam_internal, exam_viva, exam_external, mark_option FROM  cia_setup WHERE del=1 AND course_name="'.$ref_course_name.'" AND academic_year="'.$ref_academic_year.'"  AND academic_type="'.$ref_academic_type.'"  ORDER BY id ASC');
                 //AND exam_status="0"
                 while(($row_exam=mysqli_fetch_array($sql_exam))!=false)
                 {
                   $exam_id=$row_exam[0];
                   $exam_name=$row_exam[1];
                   $exam_internal=$row_exam[2];
                   $exam_viva=$row_exam[3];
                   $exam_external=$row_exam[4];
                   $mark_option=$row_exam[5];

                $row_ename=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT exam_name FROM  cia_exam_name WHERE del=1 AND id="'.$exam_name.'" '));
                $exam_name=$row_ename[0];


                $marks_check=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM cia_marks_tb WHERE del=1 AND exam_name="'.$exam_id.'" AND register_no="'.$u_register_no.'" '));
                if($marks_check>0)
                {

                   if($exam_name_ref==$exam_id || $exam_name_ref=='')
                 {
                  $exam_name_ref=$exam_id;
                  $ref_exam_id=$exam_id;
                  $ref_exam_label['exam_name']=$exam_name;
                  if($exam_internal==1)
                  $ref_exam_option['exam_sheet']['Internal']='I';
                  if($exam_viva==1)
                  $ref_exam_option['exam_sheet']['Viva']='V';
                  if($exam_external==1)
                  $ref_exam_option['exam_sheet']['Theory']='E';

                  $ref_exam_option['mark_option']=$mark_option;

                echo '
                <li class="active"><a ><label style="cursor:pointer;">
                  <input name="exam_id" type="radio" value="'.$exam_id.'"  checked onclick="this.form.submit()" style="display:none;"/>
                   &nbsp; &nbsp; '.$exam_name.'</label></a></li>';

                 }
                 else
                 {
                   echo '
                   <li><a><label style="cursor:pointer;">
                     <input name="exam_id" type="radio" value="'.$exam_id.'"    onclick="this.form.submit()" style="display:none;"/>
                    &nbsp; &nbsp;   '.$exam_name.' </a></label></li> ';
                 }
               }
                  }

                  ?>
              </ul>
                </form>
               </section>
               </div>
<?PHP

if( $ref_academic_year && $ref_course_name && $ref_academic_type  && $ref_exam_id && $ref_course_id && $ref_current_year && $ref_student_no) { ?>
<div class="col-sm-9">
 <section class="panel">
   <header class="panel-heading">
   <?PHP echo $ref_exam_label['exam_name'] ?> - Marks Statement
   </header>
   <div class="panel-body">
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
<table width="100%" cellspacing="0" cellpadding="3" border="0" class="table table-bordered">
<tbody><tr bgcolor="#CCCCCC">
<td  align="center" width="25"><strong>SL.NO</strong></td>
<td  align="center"  width="200"><strong>NAME OF THE SUBJECT</strong></td>';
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
       <td  align="center" width="60"><strong>'.strtoupper(strtolower($scat)).'</strong>'.$mstr.'</td>';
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
       <td align="center" width="60"><strong>MARKS OBTAINED</strong>'.$mstr.'</td>
       <td align="center" width="60"><strong>CLASS HIGHEST</strong></td>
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

     $f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, uregister_no, register_no, student_name, student_initial, district, pincode, post, state, street, taluk, door_no, father_name, student_gender, father_mobile_1 FROM student_profile_tb WHERE del=1 $reg_no_string ORDER BY academic_year DESC, uregister_no ASC");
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
<table align="center" width="100%" cellspacing="0" cellpadding="0" border="0">
<tbody>
<tr>
<td align="left" valign="top" colspan="2">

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
          <td align="left" valign="top" height="40">'.(++$sub_count).'</td>
          <td align="left" valign="top" bgcolor="#F4F4F4">'.$rsub_details['name'].$mdiff_symbol[$msym].'</td>';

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
                $subject_details.='<td class="marks_details" align="right" valign="top" >'.($t_c_status>0?$t_c_total:'-').'&nbsp;</td>';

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
            <td align="right" valign="top" bgcolor="#F4F4F4">'.($tmp_total!='PASS'?'<u>'.$tmp_total.'</u>':$tmp_total).'&nbsp;</td>
            <td align="right" valign="top">'.$rsub_details['tmax'].'&nbsp;</td>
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

           $counter++;
          $subject_details.='</table>'.$marks_note_string.'
          </td><td width="30%" style="padding-left:20px;">
  <table height="298" width="120" cellspacing="0" cellpadding="0" border="0" class="table-bordered">
  <tbody><tr>
  <td  nowrap="nowrap" height="60" align="center" width="107">
  <p>Total Marks</p>
  <h3>  '.$overall_total.' </h3>
  <p>out of '.$total_subject_marks.'</p>  </td>
  </tr>
  <tr>
  <td  height="60" align="center">
  <p>Result</p>
  <h3> '.$p_label.' </h3>  </td>
  </tr>';

/*<tr>
<td class="border_bottom border_right  border_left" nowrap="nowrap" height="60" align="center"><p class="subtitle3">Position</p>
<p class="subtitle1"> 18 </p>
<p class="subtitle6">out of 31</p></td>
</tr>*/

$student_progress_card[$student_id]['none']=$overall_result['NONE'];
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
<td style="padding-left:25px;" align="left" width="53%" valign="top"><strong>Remarks:</strong> '.call_remarks($p_label, $total_percentage).'</td></tr></table> ';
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
     if($previous_total!=$value)
     {
     $previous_total=$value;
     $pos++;
     }
     $student_progress_card[$key]['position']=$pos;
   }

   $card_details=$student_progress_card[$ref_student_no];
   if($card_details['none']==0)
   {
   echo $card_details['header'].'
   <tr>
   <td nowrap="nowrap" height="60" align="center"><p>Position</p>
   <h3> '.$card_details['position'].' </h3>
   <p>out of '.$total_number_of_student.'</p></td>
   </tr>
   '.$card_details['body'];
  }

 }




     ?>


   </div>
  </section>
  </div>

  <?PHP } ?>


           </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>



   <?PHP function call_remarks($pass_status, $mark_per)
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

     echo $basic_js_details_array['basic'];?>

  </body>
</html>
