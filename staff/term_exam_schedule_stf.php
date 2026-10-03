<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_staff_page_gate(basename(__FILE__)); // deny before any POST/write below runs

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
  if($_POST['delete']=='Confirm')
  {
  $confirm=$_POST['confirm'];


  $sql_query='UPDATE cia_schedule_tb SET
  	del= "0",
  	updated_dt= "'.$a_user_dt.'",
  	updated_ip= "'.$a_user_ip.'",
  	updated_by= "'.$a_username.'"
  	where id = "'.$confirm.'"';

  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  if($result)
  {

  $report='<div class="alert alert-success alert-dismissible fade show" role="alert"><i class="uil uil-user-check  me-2"></i><strong>Success!</strong> Your details are deleted... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Delete','Successful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
  else
  {
  $report='<div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="uil uil-exclamation-octagon me-2"></i><strong>Wrong!</strong> Please try again... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Delete','Unsuccessful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
  }
  else if($_POST['Submit']=='Update')
  {

  $s_course=$_POST['s_course'];
  $s_ayear=$_POST['s_ayear'];
  $s_cyear=$_POST['s_cyear'];
  $s_academic=$_POST['s_academic'];
  $s_exam=$_POST['s_exam'];


  $sub_id=$_POST['sub_id'];
  $e_sub_id=$_POST['e_sub_id'];
  $exam_date=$_POST['exam_date'];
  $exam_session=$_POST['exam_session'];


  $i_max=$_POST['i_max'];
  $v_max=$_POST['v_max'];
  $e_max=$_POST['e_max'];
  $p_mark=$_POST['p_mark'];
  $inv_exam=$_POST['e_invigilator'];




  $s_course=addslashes($s_course);
  $s_ayear=addslashes($s_ayear);
  $s_cyear=addslashes($s_cyear);
  $s_academic=addslashes($s_academic);
  $s_exam=addslashes($s_exam);


/*
  mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE cia_schedule_tb SET
  del= "0",
  updated_by= "'.$a_username.'",
  updated_ip= "'.$a_user_ip.'",
  updated_dt = "'.$a_user_dt.'"
  where
  exam_name= "'.$s_exam.'" AND   course_id= "'.$s_course.'" AND   academic_year= "'.$s_ayear.'" AND   current_year= "'.$s_cyear.'" AND   academic_type= "'.$s_academic.'"  AND   subject_id= "'.$sub_id.'"  ');
*/


  for($i=0;$i<sizeof($sub_id);$i++)
  {
  $s_sub_id=addslashes($sub_id[$i]);
  $s_sid=addslashes($e_sub_id[$i]);
  $s_exam_date=addslashes($exam_date[$i]);
  $s_exam_session=addslashes($exam_session[$i]);
  
  $s_i_max=addslashes($i_max[$i]);
  $s_v_max=addslashes($v_max[$i]);
  $s_e_max=addslashes($e_max[$i]);
  $s_p_mark=addslashes($p_mark[$i]);
  $invigilator_list=addslashes($inv_exam[$i]);
  

//  $invigilator_list_tmp='e_invigilator_'.$i;
//  $invigilator_list=addslashes(implode(',',$_POST[$invigilator_list_tmp]));

  $bath_no_tmp='bath_no_'.$i;
  $s_bath_no=addslashes(implode(',',$_POST[$bath_no_tmp]));

  if($s_exam_date)
  $s_exam_date=date('Y-m-d',strtotime($s_exam_date));
  if($s_sid=='' && $s_exam_date)
  {


  $sql_query="INSERT INTO cia_schedule_tb(invigilator,  created_dt, created_ip, created_by) VALUES ('$invigilator_list', '$a_user_dt', '$a_user_ip', '$a_username') ";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  else if($s_sid && $s_exam_date)
  {
  $sql_query='UPDATE cia_schedule_tb SET
  invigilator= "'.$invigilator_list.'",
  del= "1",
  updated_by= "'.$a_username.'",
  updated_ip= "'.$a_user_ip.'",
  updated_dt = "'.$a_user_dt.'"
  where id ="'.$s_sid.'"';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  }
  if($result)
  {
   ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success alert-dismissible fade show" role="alert"><i class="uil uil-user-check  me-2"></i><strong>Success!</strong> Your details are updated... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
  }
  else
          {
          $report='<div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="uil uil-exclamation-octagon me-2"></i><strong>Wrong!</strong> Please try again... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
          ///////////////Update Log////////////////
          $log_object=array($url_ref,'Update','Unsuccessful',$estr,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
          insert_log($log_object);
          }
  }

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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>
<style>
.marks{ width:50px; padding-left:5px; padding-right:2px;}
.ms-drop {width: 250px; }
.tmark{ width:60px;}
</style>
  </head>
  <body data-layout="horizontal" data-topbar="dark" >

<!-- <body data-layout="horizontal"> -->

<!-- Begin page -->
<div id="layout-wrapper">

  <!--header start-->
  <?PHP     require('header.php'); ?>
  <!--header end-->
  <!--sidebar start-->
     <!--<?PHP    /* require('sidebar.php'); */?>-->
  <!--sidebar end-->
  <!--main content start-->
 <div class="hori-overlay"></div>



    <!-- ============================================================== -->
    <!-- Start right Content here -->
    <!-- ============================================================== -->
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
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

           Are you sure to delete...

       </div>
       <div class="modal-footer">
           <button data-dismiss="modal" class="btn btn-default" type="button">Close</button>
<input type="hidden" id="confirm" name="confirm" value=""/>
           <button class="btn btn-warning" type="submit" value="Confirm" name="delete" >Confirm</button>
       </div>
         </div>
     </div>
 </div>

      <section class="card">
       <div class="card-body">
       <div class="form row">
         <div class="form-group col-sm-3 mt-3">
             <label for="course_name" class="control-label col-sm-12">Exam <span class="text-danger" >*</span></label>
             <div class="col-sm-12">
          <select name="exam_name" id="exam_name" class="form-select"  onchange="this.form.submit();">
          <option value="">--Select Exam--</option>
          <?PHP
          $ref_academic_year='';
          $ref_course_name='';
          $ref_academic_type='';
          $ref_exam_id='';
          $ref_course_id='';
          $ref_current_year='';
          $ref_exam_option=array();
          
          
          $sql_search="SELECT A.id,B.department,B.designation FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1 AND B.is_academic=1 AND A.staff_id='$a_username' ";
              $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
              $row_search=mysqli_fetch_array($result_search);
              $st_id=$row_search['0'];
              $st_department=$row_search['1'];
              $st_designation=$row_search['2'];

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
         <div class="form-group  col-sm-9">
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
              echo '<label for="course_name" class="control-label mt-3 col-sm-12">'.$degree_name.' | '.$department_short_name.' | '.$ref_academic_year.'</label><div class="col-sm-12">';
              for($i=1;$i<=$total_semester;$i++)
              {
              if($course_name_ref==$c_id.'___'.$i)
              {
              $ref_course_id=$c_id;
              $ref_current_year=$i;
              echo '  <label for="course_name" class="control-label col-sm-2"><input class="form-check-input" type="radio" name="course_name" onclick="this.form.submit();" value="'.$c_id.'___'.$i.'" checked> '.$i.' Year </label> ';
              }
              else
              echo '  <label for="course_name" class="control-label col-sm-2"><input class="form-check-input" type="radio" name="course_name" onclick="this.form.submit();" value="'.$c_id.'___'.$i.'"> '.$i.' Year </label> ';
              }
              echo '</div>';
             }
               ?>
         </div>
         <?PHP
          if($ref_academic_year && $ref_course_name && $ref_academic_type  && $ref_exam_id && $ref_course_id && $ref_current_year)
         {
         ?>
         <div class="form-group mt-3 ">
         <div class="col-sm-12">
         <?PHP
          $subject_details='
          <input type="hidden" name="s_course" value="'.$ref_course_id.'" />
          <input type="hidden" name="s_ayear" value="'.$ref_academic_year.'" />
          <input type="hidden" name="s_cyear" value="'.$ref_current_year.'" />
          <input type="hidden" name="s_academic" value="'.$ref_academic_type.'" />
          <input type="hidden" name="s_exam" value="'.$ref_exam_id.'" />
           <div class="table-responsive">
          <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
           <tr class="table-secondary" bgcolor="#CCCCCC">
           <td width="10%" >Subject ID</td>
           <td width="20%" >Subject Name</td>
           <td width="7%" >Category</td>
           <td width="10%" > Date</td>
           <td  width="5%" >Session</td>
           <td  width="5%" >Batch</td>
           <td width="15%" >Examiner</td>
           '.($ref_exam_option['exam_internal']=='1'?'
           <td  width="4%" >I.Mark</td>':'').'
           '.($ref_exam_option['exam_viva']=='1'?'
           <td  width="4%" >V.Mark</td>':'').'
           '.($ref_exam_option['exam_external']=='1'?'
           <td  width="4%" >T.Mark</td>':'').'
           <td  width="4%" >P.Mark</td>
           <td  width="2%" > </td>
           </tr>';
           $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, category_name,category  FROM  subject_master WHERE del=1 ");
           $subs=array();
           while(($row_dept=mysqli_fetch_array($result_dept))!=false)
           {
             $r_department_name=$row_dept['category_name'];
             $r_category=$row_dept['category'];
             $r_id=$row_dept['id'];
             $r_department_name=stripslashes($r_department_name);
             $subject_category_array[$r_id]=$r_department_name;
             $c_str=strtolower(substr($r_department_name,0,1));
             if($r_category=='Type')
             $subs[$c_str]=$r_id;
           }
           $order_by_str='';
           if(sizeof($subs)>0)
           {
             if($subs['t'])
             $order_by_str.="'".$subs['t']."', ";
             if($subs['c'])
             $order_by_str.="'".$subs['c']."', ";
             if($subs['p'])
             $order_by_str.="'".$subs['p']."', ";
             if($order_by_str)
             $order_by_str=" FIELD(A.subject_category ,".substr($order_by_str,0,-2)."), ";
           }

$batchstr=array('1' => 'A','2' => 'B','3' => 'C','4' => 'D','5' => 'E','6' => 'F','7' => 'G','8' => 'H','9' => 'I','10' => 'J','11' => 'K','12' => 'L','1,2' => 'A,B','3,4' => 'C,D','1,3' => 'A,C','2,4' => 'B,D');      


           $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM cia_batch_tb WHERE course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND del=1 ORDER BY batch_no+0 DESC LIMIT 0,1'));
           $total_batch_ref=1;
           $f_batch_str=array();
           if($sql_batch[0]>0)
           $total_batch_ref=$sql_batch[0];
           $bstr='A';
           $batch_string_ref='';
           $batch_input_ref='';
           for($b=1;$b<=$total_batch_ref;$b++)
           {
             $f_batch_str[$b]=$bstr;
             $batch_string_ref.='<option value="'.$b.'" selected>'.$bstr.'</option>';
             $batch_input_ref.=$b.',';
             $bstr++;
           }
           $batch_input_ref=substr($batch_input_ref,0,-1);
           
     
  
           $sql_invigilator='SELECT * FROM staff_profile_tb WHERE del=1 AND job_category=255 AND (releaving_date ="0000-00-00" OR releaving_date>DATE(NOW())) ORDER BY staff_name ASC,  staff_initial ASC';
           $result_invigilator=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_invigilator);
           while(($row_invigilator=mysqli_fetch_array($result_invigilator))!=false)
           {
           $e_st_id=$row_invigilator['id'];
           $e_staff_id=$row_invigilator['staff_id'];
           $e_staff_name=$row_invigilator['staff_name'];
           $e_staff_initial=$row_invigilator['staff_initial'];
           $e_staff_title=$row_invigilator['staff_title'];

           $e_staff_id=stripslashes($e_staff_id);
           $e_staff_name=stripslashes($e_staff_name);
           $e_staff_initial=stripslashes($e_staff_initial);
           $e_staff_title=stripslashes($e_staff_title);
           $e_staff_name=trim($e_staff_title.' '.$e_staff_name.' '.$e_staff_initial).' | '.$e_staff_id;
           $invigilator_array[$e_st_id]=$e_staff_name;
         
          
           }
     
     
          

           $sql_section="SELECT A.subject_id, A.subject_name, A.internal_max, A.viva_max, A.external_max, A.pass_mark, A.subject_category FROM basic_subject_marks_tb AS A INNER JOIN basic_setup_subject_tb AS B ON A.rid=B.id WHERE A.del=1 AND B.del=1 AND B.academic_year='$ref_academic_year' AND B.course_id='$ref_course_id' AND B.semester_no='$ref_current_year' AND B.subject_enable=1 ORDER BY $order_by_str B.subject_order ASC";
           $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
           $slist_array=array();
           $subject_id_order='';
           $subject_details_tmp='';
           if((mysqli_num_rows($result_section))>0)
           {
            $readonly_opt='';
            if($ref_exam_option['mark_option']==1)
            $readonly_opt=' readonly ';
             $subject_details_string=array();
             $count=0;
         	   while(($row_section=mysqli_fetch_array($result_section))!=false)
         	   {
              $subject_id=$row_section[0];
              $subject_name=$row_section[1];
              $ri_max=$row_section[2];
              $rv_max=$row_section[3];
              $re_max=$row_section[4];
              $r_pmark=$row_section[5];
              $r_scat=$row_section[6];


              if($ref_exam_option['exam_internal']=='0') $ri_max=0;
              if($ref_exam_option['exam_viva']=='0') $rv_max=0;
              if($ref_exam_option['exam_external']=='0') $re_max=0;



         			$slist_array[$subject_id]['sname']=$subject_name;
         			$slist_array[$subject_id]['imax']=$ri_max;
         			$slist_array[$subject_id]['vmax']=$rv_max;
         			$slist_array[$subject_id]['emax']=$re_max;
         			$slist_array[$subject_id]['pmark']=$r_pmark;
         			$slist_array[$subject_id]['scat']=$r_scat;
              $subject_id_order.=" '$subject_id', ";


              $internal_max=$ri_max;
              $viva_max=$rv_max;
              $external_max=$re_max;
              $pass_mark=$r_pmark;
         			$subject_id=stripslashes($subject_id);
              $subject_name=stripslashes($subject_name);


              $opt_title="$internal_max || $viva_max || $external_max || $pass_mark";

              $subject_details_string.="<option value='".$subject_id."' title='$opt_title'>$subject_id | ".$subject_category_array[$r_scat]." | $subject_name </option>";

              $morning_label='';
              $evening_label='';
              if(trim(strtolower($exam_session))=='an')
              $evening_label=' checked="checked" ';
              else
              $morning_label=' checked="checked" ';

              if(strtolower($subject_category_array[$r_scat])=='theory')
              {
                $batch_opt='<input name="bath_no_'.$count.'[]" type="hidden"  id="bath_no_'.$count.'" value="'.$batch_input_ref.'" />';
                
                     }
              else {
                $batch_opt='<select name="bath_no_'.$count.'[]" id="bath_no_'.$count.'" class="form-control multiple_check" multiple="multiple">'.$batch_string_ref.'</select>';
                              }
              

           

              $subject_details_tmp.='
        			<tr>
        			<td height="35">'.$subject_id.'</td>
              <td>
              '.$subject_name.'
        		  <input name="sub_id[]" type="hidden" class="input" id="sub_id[]"  value="'.$subject_id.'" />
        		  </td>
              <td width="10%" >'.$subject_category_array[$r_scat].'</td>

        		  <td>
              <input name="exam_date[]" type="text" class="form-control calendar" id="exam_date[]"  maxlength="10"  />
        		  </td>
        		  <td nowrap>
              <label><input class="form-check-input" type="radio" name="exam_session['.$count.']"  value="FN" checked="checked" > FN <label>
        			<label><input class="form-check-input" type="radio" name="exam_session['.$count.']"  value="AN" > AN <label></td>
        		  <td>'.$batch_opt.'</td>
        		  <td>'.$invigilator_opt.'</select></td>

              '.($ref_exam_option['exam_internal']=='1'?'
              <td><input name="i_max[]" type="text" class="form-control tmark" id="i_max[]"  maxlength="3" value="'.$internal_max.'" readonly/></td>':'<input name="i_max[]" type="hidden" class="form-control " id="i_max[]" value="0"/>').'

              '.($ref_exam_option['exam_viva']=='1'?'
              <td><input name="v_max[]" type="text" class="form-control tmark" id="v_max[]"  maxlength="3" value="'.$viva_max.'" readonly/></td>':'<input name="v_max[]" type="hidden" class="form-control " id="v_max[]" value="0"/>').'

              '.($ref_exam_option['exam_external']=='1'?'
              <td><input name="e_max[]" type="text" class="form-control tmark" id="e_max[]"  maxlength="3" value="'.$external_max.'" readonly/></td>':'<input name="e_max[]" type="hidden" class="form-control " id="e_max[]" value="0"/>').'


              <td><input name="p_mark[]" type="text" class="form-control tmark" id="p_mark[]"  maxlength="3" value="'.$pass_mark.'" readonly/> </td>
              <td></td>
                </tr>';


         		$count++;

            }

            if($subject_id_order)
            $subject_id_order=" FIELD(A.subject_id ,".substr($subject_id_order,0,-2)."), ";

            $sql_she="SELECT DISTINCT(A.exam_date),A.subject_id,A.id,A.exam_session,A.internal_max,A.viva_max,A.external_max,A.pass_mark,A.batch_no,A.invigilator FROM cia_schedule_tb AS A INNER JOIN basic_subject_marks_tb AS B ON B.subject_id=A.subject_id WHERE A.del=1 AND B.del=1 AND B.subject_category!=4 AND B.department='$st_department' AND A.academic_year ='$ref_academic_year'  AND A.current_year ='$ref_current_year'  AND A.academic_type ='$ref_academic_type'  AND A.course_id ='$ref_course_id' AND  A.exam_name='$ref_exam_id' ORDER BY $subject_id_order A.exam_date ASC ";
       //     echo $sql_she;
            $result_she=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_she);
            if((mysqli_num_rows($result_she))>0)
            {
             $count=0;
         	   while(($row_she=mysqli_fetch_array($result_she))!=false)
         	   {
              $exam_sub_id=$row_she['id'];
              $subject_id=$row_she['subject_id'];
              $exam_date=$row_she['exam_date'];
              $exam_date_str=$row_she['exam_date'];
              $exam_session=$row_she['exam_session'];
              $internal_max=$row_she['internal_max'];
              $viva_max=$row_she['viva_max'];
              $external_max=$row_she['external_max'];
              $pass_mark=$row_she['pass_mark'];
              $batch_no=$row_she['batch_no'];
              $g_invigilator=$row_she['invigilator'];
           

        			$subject_name=$slist_array[$subject_id]['sname'];
        			$ri_max=$slist_array[$subject_id]['imax'];
        			$rv_max=$slist_array[$subject_id]['vmax'];
        			$re_max=$slist_array[$subject_id]['emax'];
        			$r_pmark=$slist_array[$subject_id]['pmark'];
        			$r_scat=$slist_array[$subject_id]['scat'];



              if($exam_date!='0000-00-00' && $exam_date!='')
              $exam_date=date('d-m-Y',strtotime($exam_date));
              else
              $exam_date='';
              if($ref_exam_option['mark_option']==1 || $exam_sub_id=='')
              {
                $internal_max=$ri_max;
                $viva_max=$rv_max;
                $external_max=$re_max;
                $pass_mark=$r_pmark;
              }
         			$subject_id=stripslashes($subject_id);
              $subject_name=stripslashes($subject_name);
              $morning_label='';
              $evening_label='';
              if(trim(strtolower($exam_session))=='an')
              $evening_label=' checked="checked" ';
              else
              $morning_label=' checked="checked" ';

              if(strtolower($subject_category_array[$r_scat])=='theory')
              {
                $batch_opt='<input name="bath_no_'.$count.'[]" type="hidden"  id="bath_no_'.$count.'" value="'.$batch_input_ref.'" />';
              }
              else {
                if($batch_no=='')
                $batch_no=$batch_input_ref;
                $batch_no_list=explode(',',$batch_no);
                $batch_opt='<select name="bath_no_'.$count.'[]" id="bath_no_'.$count.'" class="form-control multiple_check" multiple="multiple" >';
                foreach($f_batch_str as $bid => $bname)
                {
                  if(in_array($bid,$batch_no_list)==true){
                  $batch_opt.='<option value="'.$bid.'" selected>'.$bname.'</option>';
                  $batstr=$bname;}
                  else
                  $batch_opt.='<option value="'.$bid.'">'.$bname.'</option>';
                }
                $batch_opt.='</select>';
              
                            }
                $today_date=date('Y-m-d',strtotime($a_user_dt.' +1 day'));
           
              $subject_details.='
        			<tr>
        			<td height="35">'.$subject_id.'</td>
              <td>
              '.$subject_name.'
        		  <input name="sub_id[]" type="hidden" class="input" id="sub_id[]"  value="'.$subject_id.'" />
              <input name="e_sub_id[]" type="hidden" class="input" id="e_sub_id[]"  value="'.$exam_sub_id.'" />
        		  </td>
              <td width="10%" >'.$subject_category_array[$r_scat].'</td>

        		  <td>'.$exam_date.'
              <input name="exam_date[]" type="hidden" class="form-control" id="exam_date[]"  maxlength="10" value="'.$exam_date.'" readonly/>
        		  </td>
        		  <td nowrap>'.$exam_session.'
              <input type="hidden" name="exam_session['.$count.']"  value="'.$exam_session.'" ></td>

        		  <td>'.$batchstr[$batch_no].'<input name="bath_no_'.$count.'[]" type="hidden"  id="bath_no_'.$count.'" value="'.$batch_no.'" /></td>';
        		  
if($exam_date_str>=$today_date)
{
        		  $subject_details.='<td><select name="e_invigilator[]" id="e_invigilator[]" class="form-select" >
               <option value="">--Select Staff--</option>';
  $sql_check="SELECT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date>DATE(NOW())) AND A.job_category=255 AND B.del=1 AND B.is_academic=1 AND B.department='$st_department'  ORDER BY A.staff_id ASC";
$result_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_check);
   while(($row_check=mysqli_fetch_array($result_check))!=false)
		{			
		$trans_id=$row_check['id'];	
		$trans_sid=$row_check['staff_id'];							
		$trans_no=$row_check['staff_name'];
		$staff_initial=$row_check['staff_initial'];
        $staff_title=$row_check['staff_title'];														
		if($trans_id==$g_invigilator)
		$subject_details.='<option value="'.$trans_id.'" selected>'.$staff_title.' '.stripslashes($trans_no).' '.$staff_initial.' - '.$trans_sid.'</option>';
		else
		$subject_details.='<option value="'.$trans_id.'">'.$staff_title.' '.stripslashes($trans_no).' '.$staff_initial.' - '.$trans_sid.'</option>';
						 }
    $subject_details.='</select></td>';
        		              		  }
    else
    {
        $subject_details.='<td>'.$invigilator_array[$g_invigilator].'<input name="e_invigilator[]" type="hidden"  id="e_invigilator[]" value="'.$g_invigilator.'" /></td>';
    }

             $subject_details.=' '.($ref_exam_option['exam_internal']=='1'?'
              <td><input name="i_max[]" type="text" class="form-control tmark" id="i_max[]"  maxlength="3" value="'.$internal_max.'" readonly/></td>':'<input name="i_max[]" type="hidden" class="form-control " id="i_max[]" value="0"/>').'

              '.($ref_exam_option['exam_viva']=='1'?'
              <td><input name="v_max[]" type="text" class="form-control tmark" id="v_max[]"  maxlength="3" value="'.$viva_max.'" readonly/></td>':'<input name="v_max[]" type="hidden" class="form-control " id="v_max[]" value="0"/>').'

              '.($ref_exam_option['exam_external']=='1'?'
              <td><input name="e_max[]" type="text" class="form-control tmark" id="e_max[]"  maxlength="3" value="'.$external_max.'" readonly/></td>':'<input name="e_max[]" type="hidden" class="form-control " id="e_max[]" value="0"/>').'


              <td><input name="p_mark[]" type="text" class="form-control tmark" id="p_mark[]"  maxlength="3" value="'.$pass_mark.'" readonly/> </td>

              <td>-</td>
                </tr>';


         		$count++;
         	   }
         	   }
             else {
               $subject_details.=' ';
             }
          $subject_details.='</table></div>';

         echo $subject_details;
     ?>

                                               </div>
                                               </div>

     								   <div class="form-group mt-3 mb-3"  id="f_status">
                                               <div class="col-sm-offset-2 col-sm-10">
                                                   <button class="btn btn-danger" name="Submit" type="submit" value="Update"><i class="uil uil-database  me-2"></i> Save</button>
     											  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                                               </div>
                                           </div>
     <?PHP }
          }
        } ?>

<?PHP   echo $report ?>
        </div>
       </div>
       </section>







                    </form>
                    </aside>
				<!-- last div container-->	 
	
		 </div>
      </div>
      </div>
      <!--main content end-->
  </div>
  
  
  
  
  
            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            <script>document.write(new Date().getFullYear())</script> &copy; <?PHP  echo ADMIN_TITLE ?>.
                        </div>
                   
                    </div>
                </div>
            </footer>
        </div>
        <!-- end main content-->

    </div>
    <!-- END layout-wrapper -->
    <?PHP     echo $basic_theme_details_array['theme']; ?>
<span id="update_script">  </span>
<textarea style="display:none;" id="hd_sublist"><?PHP echo $subject_details_string ?></textarea>
<textarea style="display:none;" id="hd_batchlist"><?PHP echo $batch_input_ref ?></textarea>
<textarea style="display:none;" id="hd_batchopt"><?PHP echo $batch_string_ref ?></textarea>
<textarea style="display:none;" id="hd_staffopt"><?PHP echo $invigilator_string_ref ?></textarea>
 <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker'].$basic_js_details_array['drop_down']; ?>
<script>


$(document).ready(function() {
  $(".calendar").datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0   });
  $('.multiple_check').multipleSelect({ });
});
function callSubject(id)
{
    var subid = document.getElementById('sub_id_'+id);
    document.getElementById('sub_name_span_'+id).innerHTML='';
    document.getElementById('sub_name_span_'+id).innerHTML='';
    document.getElementById('sub_batch_span_'+id).innerHTML='<input name="bath_no_'+id+'[]" type="hidden"  id="bath_no_'+id+'"  value="'+document.getElementById('hd_batchlist').value+'" />';
    var i_max=document.getElementsByName('i_max[]');
    var v_max=document.getElementsByName('v_max[]');
    var e_max=document.getElementsByName('e_max[]');
    var p_mark=document.getElementsByName('p_mark[]');
    i_max[id].value=v_max[id].value=e_max[id].value=p_mark[id].value='';
    if(subid.value!='')
    {
      var txt=subid.options[subid.selectedIndex].text.split(' | ');
      var tit=subid.options[subid.selectedIndex].title.split(' || ');
      document.getElementById('sub_category_span_'+id).innerHTML=txt[1];
      document.getElementById('sub_name_span_'+id).innerHTML=txt[2];
      if(txt[1].toLowerCase().trim()!='theory')
      {
        document.getElementById('sub_batch_span_'+id).innerHTML='<select name="bath_no_'+id+'[]" id="bath_no_'+id+'" class="form-control multiple_check" multiple="multiple" >'+document.getElementById('hd_batchopt').value+'</select>';
        $('#bath_no_'+id).multipleSelect({ }); 
       
      }
      if(tit[0]>=0)
      i_max[id].value=tit[0];
      if(tit[1]>=0)
      v_max[id].value=tit[1];
      if(tit[2]>=0)
      e_max[id].value=tit[2];
      if(tit[3]>=0)
      p_mark[id].value=tit[3];

    }
}

function subject_addRow(opt)
{
    var tbl = document.getElementById('mySampleTable');
    var lastRow = tbl.rows.length;

    var iteration = lastRow;
    var row = tbl.insertRow(lastRow);
    row.style.verticalAlign ='top';
    var i=iteration-1;
    var readonly_opt='';
    if(opt==1)
    readonly_opt=' readonly ';

    var cellTwo = row.insertCell(0);
    cellTwo.innerHTML='<select name="sub_id[]" id="sub_id_'+i+'" class="form-select" onchange="callSubject('+i+')"><option value="">--Sub ID--</option>'+document.getElementById('hd_sublist').value+'</select>';

    var cellTwo = row.insertCell(1);
    cellTwo.id="sub_name_span_"+i;

    var cellTwo = row.insertCell(2);
    cellTwo.id="sub_category_span_"+i;

    var cellTwo = row.insertCell(3);
    cellTwo.innerHTML='<input name="exam_date[]" type="text" class="form-control calendar" id="exam_date_'+i+'"  maxlength="10" />';


    var cellTwo = row.insertCell(4);
    cellTwo.innerHTML='<label><input class="form-check-input" type="radio" name="exam_session['+i+']"  value="FN" checked="checked" > FN <label> <label><input class="form-check-input" type="radio" name="exam_session['+i+']"  value="AN" > AN <label>';


    var cellTwo = row.insertCell(5);
    cellTwo.id="sub_batch_span_"+i;
    cellTwo.innerHTML='<input name="bath_no_'+i+'[]" type="hidden"  id="bath_no_'+i+'"  value="'+document.getElementById('hd_batchlist').value+'" />';

    var cellTwo = row.insertCell(6);


    var ccount=7;
    var ftext='';

    <?PHP
    $ftext='';
    if($ref_exam_option['exam_internal']=='1')
    {
    ?>
    var cellTwo = row.insertCell(ccount);
    cellTwo.innerHTML='<input name="i_max[]" type="text" class="form-control tmark" id="i_max[]"  maxlength="3" '+readonly_opt+'/>';
    ccount++;
    <?PHP
    }
    else
    $ftext.='<input name="i_max[]" type="hidden" class="form-control " id="i_max[]" value="0"/>';
    ?>

    <?PHP
    if($ref_exam_option['exam_viva']=='1')
    {
    ?>
    var cellTwo = row.insertCell(ccount);
    cellTwo.innerHTML='<input name="v_max[]" type="text" class="form-control tmark" id="v_max[]"  maxlength="3" '+readonly_opt+'/>';
    ccount++;
    <?PHP
    }
    else
    $ftext.='<input name="v_max[]" type="hidden" class="form-control " id="v_max[]" value="0"/>';
    ?>

    <?PHP
    if($ref_exam_option['exam_external']=='1')
    {
    ?>
    var cellTwo = row.insertCell(ccount);
    cellTwo.innerHTML='<input name="e_max[]" type="text" class="form-control tmark" id="e_max[]"  maxlength="3" '+readonly_opt+'/>';
    ccount++;
    <?PHP
    }
    else
    $ftext.='<input name="e_max[]" type="hidden" class="form-control " id="e_max[]" value="0"/>';
    ?>

     var cellTwo = row.insertCell(ccount);
     cellTwo.innerHTML='<input name="p_mark[]" type="text" class="form-control tmark" id="p_mark[]"  maxlength="3" '+readonly_opt+' /><?PHP echo $ftext ?>';
     ccount++;

     var cellTwo = row.insertCell(ccount);


     $("#exam_date_"+i).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0   });

}

</script>
  </body>
</html>
