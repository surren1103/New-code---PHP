<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE);
$a_username=$_SESSION['empusername_login'];
require('widget.php');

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
	<?PHP  echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'] ?>


  </head>

  <body>

  <section id="container" class="">
      <!--header start-->
      <?PHP  require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP  require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
      <section class=" wrapper">
      <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
		   <?PHP   echo $breadcrumb_details ?>
     </form>
     <div class="row"><div class="col-lg-12" align="right"><input name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('exam_report_span','1','marks_style_id')" type="button">
     <?PHP $att_header=array();
               $att_header[0]='Exam Report';
               callPrintHeader($att_header,''); 
 ?></div>
<?PHP echo   $pageloader ?>
	 <aside class="profile-info container col-lg-12 page_container">

                  <div class="col-lg-12" id="exam_report_span" name="exam_report_span">
                      

<?PHP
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

       $sql_acyear=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT DISTINCT(course_name), academic_type, academic_year FROM  cia_setup WHERE del=1 AND exam_status="0" ORDER BY academic_year DESC');
       while(($row_acyear=mysqli_fetch_array($sql_acyear))!=false)
       {
         $course_name=$row_acyear[0];
         $atype=$row_acyear[1];
         $ac_year=$row_acyear[2];
         $sql_exam=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, exam_name, exam_internal, exam_viva, exam_external, mark_option FROM  cia_setup WHERE del=1 AND course_name="'.$course_name.'" AND academic_year="'.$ac_year.'"  AND academic_type="'.$atype.'" AND exam_status="0" ORDER BY id ASC');
         while(($row_exam=mysqli_fetch_array($sql_exam))!=false)
         {
           $exam_id=$row_exam[0];
           $exam_name=$row_exam[1];
           $exam_internal=$row_exam[2];
           $exam_viva=$row_exam[3];
           $exam_external=$row_exam[4];
           $mark_option=$row_exam[5];
           $getStat=getSheetStatus($exam_id);
           $exam_name=$exam_name_array[$exam_name];
           $fs_t_subject=$getStat['t_subject'];
           $fs_t_subject=array_unique($fs_t_subject);
           if(sizeof($fs_t_subject)>0){

             $fs_t_qr_subject=$getStat['t_qr_subject'];
             $fs_t_qr_subject_print=$getStat['t_qr_subject_print'];
             $fs_qr_not_printed=$getStat['qr_not_printed'];
             $fs_t_qr_sheet_print=$getStat['t_qr_sheet_print'];
             $fs_completed=$getStat['Completed'];
             $fs_error=$getStat['Error'];
             $fs_printed=$getStat['Printed'];

             $fs_sf_time=$getStat['sf_time'];
             $fs_st_time=$getStat['st_time'];
             $fs_qf_time=$getStat['qf_time'];
             $fs_qt_time=$getStat['qt_time'];

             $fs_uf_time=$getStat['uf_time'];
             $fs_ut_time=$getStat['ut_time'];
             $fs_ef_time=$getStat['ef_time'];
             $fs_et_time=$getStat['et_time'];

             $total_schedule_days='';
             $total_qr_days='';
             $total_upload_days='';
             $total_error_days='';
             $total_nupload_days='';
             if($fs_sf_time>0 && $fs_st_time>0)
             {
             $total_schedule_days=floor(($fs_st_time-$fs_sf_time)/86400)+1;
             $total_schedule_days.=($total_schedule_days>1?' days':' day');
             }
             if($fs_qf_time>0 && $fs_qt_time>0)
             {
             $total_qr_days=floor(($fs_qt_time-$fs_qf_time)/86400)+1;
             $total_qr_days.=($total_qr_days>1?' days':' day');

             $cdate=strtotime(date('Y-m-d'));
             $total_nupload_days=floor(($cdate-$fs_qf_time)/86400)+1;
             $total_nupload_days.=($total_nupload_days>1?' days':' day');
             }

             if($fs_uf_time>0 && $fs_ut_time>0)
             {
             $total_upload_days=floor(($fs_ut_time-$fs_uf_time)/86400)+1;
             $total_upload_days.=($total_upload_days>1?' days':' day');
             }

             if($fs_ef_time>0 && $fs_et_time>0)
             {
             $total_error_days=floor(($fs_et_time-$fs_ef_time)/86400)+1;
             $total_error_days.=($total_error_days>1?' days':' day');
             }



           echo '<div class="row"   >';
           echo '<div class="col-sm-12" ><h4>'.$exam_name.' | '.$course_name.' | '.$ac_year.' | '.ucwords($atype).' </h4></div>';
           echo '<div class="col-sm-4 " >
             <section class="panel" style="height:330px;">
             <header class="panel-heading">
                 <strong>Exam</strong>
             </header>
             <div class="panel-body">
             <table class="table table-bordered">
             <thead><tr><th> </th><th>#T</th><th>Days</th></tr></thead>
             <tbody>
             <tr><td>Total Subjects</td>
             <td class="text-right">'.(sizeof($fs_t_subject)+0).'</td>
             <td>'.$total_schedule_days.'</td></tr>
             <tr><td>Total QR Subjects</td>
             <td class="text-right">'.($fs_t_qr_subject+0).'</td>
             <td>'.$total_schedule_days.'</td></tr>
             <tr><td>Total QR Printed Subjects</td>
             <td class="text-right">'.($fs_t_qr_subject_print+0).'</td>
             <td>'.$total_qr_days.'</td></tr>
             <tr><td>Total QR Not Printed Subjects</td>
             <td class="text-right">'.($fs_qr_not_printed+0).'</td>
             <td></td></tr>
             <tr><td>Printed QR Sheets</td>
             <td class="text-right">'.($fs_t_qr_sheet_print+0).'</td>
             <td>'.$total_qr_days.'</td></tr>
             <tr><td>Upload Completed Sheets</td>
             <td class="text-right">'.($fs_completed+0).'</td>
             <td>'.$total_upload_days.'</td></tr>
             <tr><td>Upload Mistake Sheets</td>
             <td class="text-right">'.($fs_error+0).'</td>
             <td>'.($fs_printed>0?$total_error_days:'').'</td></tr>
             <tr><td>Upload Not Yet Process</td>
             <td class="text-right">'.($fs_printed+0).'</td>
             <td>'.($fs_printed>0?$total_nupload_days:'').'</td></tr>
             </tbody>
             </table>
              </div>
             </section>
           </div>'.getAnalysisStatus($exam_id);
           echo '</div>';
         }

          }
       }



function getSheetStatus($exam_id)
{
  $final_sheet_status=array();
  $sql_exam=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM cia_setup WHERE del=1 AND id="'.$exam_id.'" AND exam_status="0"');
  $ref_exam_label=array();
  if(mysqli_num_rows($sql_exam)>0)
  {
    $row_exam=mysqli_fetch_array($sql_exam);
    $exam_id=$row_exam['id'];
    $exam_name=$row_exam['exam_name'];
    $exam_internal=$row_exam['exam_internal'];
    $exam_viva=$row_exam['exam_viva'];
    $exam_external=$row_exam['exam_external'];
    $mark_option=$row_exam['mark_option'];

    $ref_exam_label['exam_name']=$exam_name;
    if($exam_internal==1)
    $ref_exam_option['exam_sheet']['Internal']='I';
    if($exam_viva==1)
    $ref_exam_option['exam_sheet']['Viva']='V';
    if($exam_external==1)
    $ref_exam_option['exam_sheet']['Theory']='E';
    $ref_exam_option['mark_option']=$mark_option;

    $ref_academic_year=$row_exam['academic_year'];
    $ref_course_name=$row_exam['course_name'];
    $ref_academic_type=$row_exam['academic_type'];
    $ref_exam_id=$exam_id;


    $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, category_name  FROM  subject_master WHERE del=1 ");
    while(($row_dept=mysqli_fetch_array($result_dept))!=false)
    {
    $r_department_name=$row_dept['category_name'];
    $r_id=$row_dept['id'];
    $r_department_name=stripslashes($r_department_name);
    $subject_category_array[$r_id]=$r_department_name;
    }

    $sql_course='SELECT * FROM basic_setup_course_tb WHERE course_name="'.$ref_course_name.'"  AND del=1 ORDER BY course_name ASC';
    $result_course=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_course);
    while(($row_course=mysqli_fetch_array($result_course))!=false)
    {
      $c_id=$row_course['id'];
      $total_semester=$row_course['total_semester'];
      $degree_name=$row_course['degree_name'];
      $degree_short_name=$row_course['degree_short_name'];
      $department_name=$row_course['department_name'];
      $department_short_name=$row_course['department_short_name'];
      $course_name=$row_course['course_name'];

      $degree_name=stripslashes($degree_name);
      $department_name=stripslashes($department_name);
      if(trim($department_short_name)!='' && trim($department_short_name)!='-')
      $department_short_name=' - '.$department_short_name;
      else
      $department_short_name='';
      $ref_degree_name=$degree_name.$department_short_name;
      $ref_course_id=$c_id;
      for($ref_current_year=1;$ref_current_year<=$total_semester;$ref_current_year++)
      {

      $sql_section="SELECT A.exam_date, A.exam_session,  A.internal_max, A.viva_max, A.external_max, A.pass_mark, B.subject_id, B.subject_name, B.subject_category, C.subject_id, C.subject_name, A.id, A.batch_no, A.created_dt, A.updated_dt  FROM cia_schedule_tb AS A INNER JOIN basic_subject_marks_tb  AS B ON A.subject_id=B.subject_id INNER JOIN basic_setup_subject_tb AS C ON C.id=B.rid  WHERE A.del=1  AND B.del=1  AND A.academic_year ='$ref_academic_year'  AND A.current_year ='$ref_current_year'  AND A.academic_type ='$ref_academic_type'  AND A.course_id ='$ref_course_id' AND  A.exam_name='$ref_exam_id' AND C.del=1 AND C.academic_year='$ref_academic_year' AND C.course_id='$ref_course_id' AND C.semester_no='$ref_current_year' AND C.subject_enable=1 ORDER BY C.subject_order ASC";
      $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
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
      $c_created_dt=$row_section[13];
      $c_updated_dt=$row_section[14];
      $c_subject_id=stripslashes($c_subject_id);
      $c_subject_name=stripslashes($c_subject_name);
      $c_subject_main=stripslashes($c_subject_main);


      $ref_max_marks['I']=$c_internal_max;
      $ref_max_marks['V']=$c_viva_max;
      $ref_max_marks['E']=$c_external_max;
      $final_sheet_status['t_subject'][]=$ref_course_id.'_'.$ref_current_year.'_'.$c_subject_id;

      if($c_created_dt!='0000-00-00 00:00:00')
      {
        $c_created_dt=strtotime(date('Y-m-d',strtotime($c_created_dt)));
        if($final_sheet_status['sf_time']=='' || $final_sheet_status['sf_time']>$c_created_dt)
        $final_sheet_status['sf_time']=$c_created_dt;

        if($final_sheet_status['st_time']=='' || $final_sheet_status['st_time']<$c_created_dt)
        $final_sheet_status['st_time']=$c_created_dt;
      }
      if($c_updated_dt!='0000-00-00 00:00:00')
      {
        $c_updated_dt=strtotime(date('Y-m-d',strtotime($c_updated_dt)));
        if($final_sheet_status['st_time']=='' || $final_sheet_status['st_time']<$c_updated_dt)
        $final_sheet_status['st_time']=$c_updated_dt;
      }

      $print_details_text='';
      foreach($ref_exam_option['exam_sheet'] as $mark_label => $marks_type)
      {
          if($ref_max_marks[$marks_type]>0)
          {
          $final_sheet_status['t_qr_subject']++;
          $sql_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM cia_omr_sheet_tb WHERE del=1 AND exam_name="'.$ref_exam_id.'" AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND subject_id="'.$c_subject_id.'"  AND schedule_id="'.$c_exam_sub_id.'" AND mark_type="'.$marks_type.'" ORDER BY page_no');
          if(mysqli_num_rows($sql_check)>0)
          {
            $final_sheet_status['t_qr_subject_print']++;
            while(($row_check=mysqli_fetch_array($sql_check))!=false)
            {
            $folio_no=$row_check['id'];
            $page_no=$row_check['page_no'];
            $sheet_status=$row_check['status'];
            $s_created_dt=$row_check['created_dt'];
            $s_updated_dt=$row_check['updated_dt'];

            if($s_created_dt!='0000-00-00 00:00:00')
            {
              $s_created_dt=strtotime(date('Y-m-d',strtotime($s_created_dt)));
              if($final_sheet_status['qf_time']=='' || $final_sheet_status['qf_time']>$s_created_dt)
              $final_sheet_status['qf_time']=$s_created_dt;

              if($final_sheet_status['qt_time']=='' || $final_sheet_status['qt_time']<$s_created_dt)
              $final_sheet_status['qt_time']=$s_created_dt;
            }


            $search_str=$status_str=$remarks_str=$ref_sheet='';
            if($sheet_status==1)
            {
            $search_str=" AND status='Completed' ";
            $status_str='Completed';

            if($s_updated_dt!='0000-00-00 00:00:00')
            {
              $s_updated_dt=strtotime(date('Y-m-d',strtotime($s_updated_dt)));
              if($final_sheet_status['uf_time']=='' || $final_sheet_status['uf_time']>$s_updated_dt)
              $final_sheet_status['uf_time']=$s_updated_dt;

              if($final_sheet_status['ut_time']=='' || $final_sheet_status['ut_time']<$s_updated_dt)
              $final_sheet_status['ut_time']=$s_updated_dt;
            }

            }
            else {
            $status_str='Error';
            }

            $sql_status=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM cia_omr_log_tb WHERE del=1 AND foil_sheet_no='$folio_no' $search_str  ORDER BY created_dt DESC");
            $row_status=mysqli_fetch_array($sql_status);
            $sheet_id=$row_status['id'];
            if($sheet_id)
            {
            $sdt=$row_status['created_dt'];

            if($sdt!='0000-00-00 00:00:00')
            {
              $e_updated_dt=strtotime(date('Y-m-d',strtotime($sdt)));
              if($final_sheet_status['ef_time']=='' || $final_sheet_status['ef_time']>$e_updated_dt)
              $final_sheet_status['ef_time']=$e_updated_dt;

              if($final_sheet_status['et_time']=='' || $final_sheet_status['et_time']<$e_updated_dt)
              $final_sheet_status['et_time']=$e_updated_dt;
            }

            }
            else {
            $status_str='Printed';
            }

            $final_sheet_status['t_qr_sheet_print']++;
            $final_sheet_status[$status_str]++;
            }
          }
          else {
              $final_sheet_status['qr_not_printed']++;
            }
          }
        }
      }
      }
    }
  }
  return $final_sheet_status;
}




function getAnalysisStatus($exam_id)
{
  $final_exam_status='<div class="col-sm-4 " >
   <section class="panel" style="height:330px;">
   <header class="panel-heading">
   <strong>Analysis</strong>
   </header>
   <div class="panel-body"  style="overflow-y: auto; height:270px;">
   <table class="table table-bordered">
   <thead><tr>
   <th width="50%">Year</th>
   <th  width="10%">#T</th>
   <th  width="10%">Pass</th>
   <th  width="10%">Fail</th>
   <th  width="10%">AB</th>
   <th  width="10%">Highest</th></tr></thead>
   <tbody>';

  $sql_exam=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM cia_setup WHERE del=1 AND id="'.$exam_id.'" AND exam_status="0"');
  $ref_exam_label=array();
  $department_analysis=array();
  $dept_max_year=0;
  if(mysqli_num_rows($sql_exam)>0)
  {
    $row_exam=mysqli_fetch_array($sql_exam);
    $exam_id=$row_exam['id'];
    $exam_name=$row_exam['exam_name'];
    $exam_internal=$row_exam['exam_internal'];
    $exam_viva=$row_exam['exam_viva'];
    $exam_external=$row_exam['exam_external'];
    $mark_option=$row_exam['mark_option'];

    $ref_exam_label['exam_name']=$exam_name;
    if($exam_internal==1)
    $ref_exam_option['exam_sheet']['Internal']='I';
    if($exam_viva==1)
    $ref_exam_option['exam_sheet']['Viva']='V';
    if($exam_external==1)
    $ref_exam_option['exam_sheet']['Theory']='E';
    $ref_exam_option['mark_option']=$mark_option;

    $ref_academic_year=$row_exam['academic_year'];
    $ref_course_name=$row_exam['course_name'];
    $ref_academic_type=$row_exam['academic_type'];
    $ref_exam_id=$exam_id;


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


    $sql_course='SELECT * FROM basic_setup_course_tb WHERE course_name="'.$ref_course_name.'"  AND del=1 ORDER BY course_name ASC';
    $result_course=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_course);
    while(($row_course=mysqli_fetch_array($result_course))!=false)
    {
      $c_id=$row_course['id'];
      $total_semester=$row_course['total_semester'];
      $degree_name=$row_course['degree_name'];
      $degree_short_name=$row_course['degree_short_name'];
      $department_name=$row_course['department_name'];
      $department_short_name=$row_course['department_short_name'];
      $course_name=$row_course['course_name'];

      $degree_name=stripslashes($degree_name);
      $department_name=stripslashes($department_name);
      if(trim($department_short_name)!='' && trim($department_short_name)!='-')
      $department_short_name=' - '.$department_short_name;
      else
      $department_short_name='';
      $ref_degree_name=$degree_name.$department_short_name;
      $ref_course_id=$c_id;
      $final_exam_status.='<tr><td bgcolor="#F4F4F4" colspan="6">'.$ref_degree_name.'</td></tr>';
      if($dept_max_year<$total_semester)
      $dept_max_year=$total_semester;

      for($ref_current_year=1;$ref_current_year<=$total_semester;$ref_current_year++)
      {

        $sql_section="SELECT A.exam_date, A.exam_session, A.internal_max, A.viva_max, A.external_max, A.pass_mark, B.subject_id, B.subject_name, B.subject_category, B.rid, C.subject_name, C.short_subject_name, B.department FROM cia_schedule_tb AS A INNER JOIN basic_subject_marks_tb AS B ON A.subject_id=B.subject_id  INNER JOIN basic_setup_subject_tb AS C ON C.id=B.rid WHERE A.del=1 AND B.del=1 AND A.academic_year ='$ref_academic_year'  AND A.current_year ='$ref_current_year'  AND A.academic_type ='$ref_academic_type'  AND A.course_id ='$ref_course_id' AND  A.exam_name='$ref_exam_id' AND C.del=1 AND C.academic_year='$ref_academic_year' AND C.course_id='$ref_course_id' AND C.semester_no='$ref_current_year' AND C.subject_enable=1 ORDER BY C.subject_order+0 ASC".$scat_order_str;
        $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
        $subject_id_list=array();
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
         $c_dept_list=$row_section[12];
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
         $subject_id_list[$c_rid]['exam'][$c_subject_id]['dept']=explode(',',$c_dept_list);
        }
        $total_no_of_subject=0;
        $total_subject_marks=0;
        foreach($subject_id_list as $rsubid => $rsub_details)
        {
           $tmark=0;
           foreach($rsub_details['exam'] as $subid => $sub_details)
           {
             $tmark+=$sub_details['tmark'];
           }
           $subject_id_list[$rsubid]['tmark']=$tmark;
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

        $student_regno=array();
        $student_total_marks=array();
        $student_pass_status=array();
        $counter=0;
        if($reg_no_string)
        {
        $f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, uregister_no, register_no, student_name, student_initial FROM student_profile_tb WHERE del=1 $reg_no_string ORDER BY academic_year DESC, uregister_no ASC");
        while(($row_stu=mysqli_fetch_array($f_result_stu))!=false)
        {
              $register_no=$row_stu['register_no'];
              $uregister_no=$row_stu['uregister_no'];
              $student_name=$row_stu['student_name'];
              $student_initial=$row_stu['student_initial'];
              $student_id=$row_stu['id'];
              $student_name=trim(stripslashes($student_name.' '.$student_initial));
              $overall_total=0;
              $overall_result=array('NONE'=>0, 'FAIL'=>0, 'AB'=>0, 'PASS'=>0);
              foreach($subject_id_list as $rsubid => $rsub_details)
              {
               $r_status=array();
               $c_status=0;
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
               foreach($sub_details['dept'] as $d_id)
               {
                    $department_analysis[$d_id][$ref_current_year]['appear']++;
                    if($p_status=='PASS')
                    $department_analysis[$d_id][$ref_current_year]['pass']++;
               }
              }
              if($r_status['NONE']>0)
              {
               $p_label='-';
               $overall_result['NONE']++;
               $subject_id_list[$rsubid]['FAIL']++;
              }
              else if($r_status['FAIL']>0)
               {
                 $p_label='FAIL';
                 $overall_result['FAIL']++;
                 $subject_id_list[$rsubid]['FAIL']++;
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
                 $mpre=round(($c_total/$subject_id_list[$c_rid]['tmark'])*100,2);
                 if($mpre>=75)
                 $subject_id_list[$rsubid]['DIST']++;
                 else if($mpre>=70)
                 $subject_id_list[$rsubid]['FIRST']++;

                 $subject_id_list[$rsubid]['topper'][$c_total][]=$student_id;

               }
               else
               {
                 $p_label='-';
                 $overall_result['FAIL']++;
                 $subject_id_list[$rsubid]['FAIL']++;
               }

              }
              $student_total_marks[$overall_total][$student_id]=$student_id;

              $student_regno[$student_id]['name']=$student_name;
              $student_regno[$student_id]['rno']=$uregister_no;

              if($overall_result['NONE']>0)
              {
                  $student_pass_status['FAIL']++;
                  $student_pass_status['NONE']++;
              }
              else if($overall_result['FAIL']>0)
                 $student_pass_status['FAIL']++;
              else if($overall_result['AB']>0 && $overall_result['FAIL']==0 && $overall_result['NONE']==0)
                 $student_pass_status['AB']++;
              else if($overall_result['PASS']==$total_no_of_subject)
                 $student_pass_status['PASS']++;
              else
                 $student_pass_status['FAIL']++;


              $counter++;
        }
        }
        $total_no_of_student=$counter;
        $top_mark='';
        if(sizeof($student_total_marks)>0)
        {
          krsort($student_total_marks);
          foreach($student_total_marks as $tmarks => $stu_details)
          {
               $top_mark=$tmarks.'/'.$total_subject_marks;
               break;
          }
       }

       if($student_pass_status['NONE']==0)
       {
           $final_exam_status.='<tr>
          <td height="35">'.convertNYear($ref_current_year,$ref_course_name).' Year</td>
          <td class="text-right">'.$total_no_of_student.'</td>
          <td class="text-right">'.($student_pass_status['PASS']+0).'</td>
          <td class="text-right">'.($student_pass_status['FAIL']+0).'</td>
          <td class="text-right">'.($student_pass_status['AB']+0).'</td>
          <td class="text-right">'.$top_mark.'</td></tr>';
       }
       else {
          $final_exam_status.='<tr>
          <td height="35">'.convertNYear($ref_current_year,$ref_course_name).' Year</td>
          <td class="text-right">'.$total_no_of_student.'</td>
          <td> </td>
          <td> </td>
          <td> </td>
          <td> </td></tr>';
       }
       //////////////////For Each Current Year End////////////////////
      }
      //////////////////Course End////////////////////
    }
    //////////////////Exam End////////////////////
  }
  $final_exam_status.='</table>
  </div>
 </section>
</div>';

  $final_department_status='<div class="col-sm-4 " >
   <section class="panel" style="height:330px;">
   <header class="panel-heading">
   <strong>Department Analysis</strong>
   </header>
   <div class="panel-body" style="overflow-y: auto; height:270px;">
   <table class="table table-bordered">
   <thead><tr>
   <th width="50%">Department</th>';
   for($y=1;$y<=$dept_max_year;$y++)
   {
     $final_department_status.='<th  width="10%">'.convertNYear($y,$ref_course_name).' </th>';
   }
   $final_department_status.='</tr></thead>
   <tbody>';

   $sql_dept="SELECT * FROM  staff_dept_master WHERE del=1  ORDER BY d_order ASC";
   $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_dept);
   while(($row_dept=mysqli_fetch_array($result_dept))!=false)
   {
   $r_department_name=$row_dept['name'];
   $r_id=$row_dept['id'];
   $r_department_name=stripslashes($r_department_name);
   if(sizeof($department_analysis[$r_id])>0)
   {
     $final_department_status.='<tr>
     <td><div style="white-space: nowrap;overflow: hidden; width: 150px;
text-overflow: ellipsis; font-size:12px;">'.$r_department_name.'</div></td>';
     for($y=1;$y<=$dept_max_year;$y++)
     {
          $pass_count=$department_analysis[$r_id][$y]['pass'];
          $appear_count=$department_analysis[$r_id][$y]['appear'];
          $m_pre='';
          if($appear_count>0)
          $m_pre=round(($pass_count/$appear_count)*100,2);

          $final_department_status.='
          <td class="text-right" >'.$m_pre.'</td>';
     }
     $final_department_status.='</tr>';
   }
   }
   $final_department_status.='</table>
  </div>
 </section>
</div>';



  return $final_exam_status.$final_department_status;
}

?>



                  </div> </aside></div>
          </section>
      </section>
      <!--main content end-->
  </section>
  <textarea id="marks_style_id" style="display:none;"><?PHP $style_txt="<style>.panel {height:auto!important;}.panel-body{height:auto!important;}</style>"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>

  <?PHP   echo $basic_js_details_array['basic'] ?>

  </body>
</html>
