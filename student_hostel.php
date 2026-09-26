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
    $s_id=$_POST['student_id'];
    $t_id=$_POST['t_id'];
    $t_curr_year=$_POST['curr_year'];
    $block_no=$_POST['block_no'];
    $room_no=$_POST['room_no'];
    $from_month=$_POST['from_month'];
    $to_month=$_POST['to_month'];
    $hostel_discontinue=$_POST['hostel_discontinue'];
    $d_month=$_POST['d_month'];
    $discontinue_reason=$_POST['discontinue_reason'];
    $join_reason=$_POST['join_reason'];
    $sms_mobile=$_POST['sms_mobile'];

    mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE student_hostel_tb SET del= "0", updated_by= "'.$a_username.'", updated_ip= "'.$a_user_ip.'", updated_dt = "'.$a_user_dt.'" where s_id ="'.$s_id.'"');
    mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE student_profile_tb SET sms_mobile= "'.$sms_mobile.'", updated_by= "'.$a_username.'", updated_ip= "'.$a_user_ip.'", updated_dt = "'.$a_user_dt.'" where id ="'.$s_id.'"');
    
      for($t=0;$t<sizeof($block_no);$t++)
      {
        if($from_month[$t])
        $from_month[$t]=date('Y-m-d',strtotime($from_month[$t]));
        if($to_month[$t])
        $to_month[$t]=date('Y-m-d',strtotime($to_month[$t]));

        if($t_id[$t]!='')
        {
        $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE student_hostel_tb SET
          block_no= "'.$block_no[$t].'",
          room_no= "'.$room_no[$t].'",
          from_month= "'.$from_month[$t].'",
          to_month= "'.$to_month[$t].'",
          join_reason= "'.$join_reason[$t].'",
          hostel_discontinue= "'.$hostel_discontinue[$t].'",
          discontinue_reason= "'.$discontinue_reason[$t].'",
          stay_year= "'.$t_curr_year[$t].'",
          del= "1",
          updated_by= "'.$a_username.'",
          updated_ip= "'.$a_user_ip.'",
          updated_dt = "'.$a_user_dt.'"
          where id ="'.$t_id[$t].'"');

        }
        else
        {
        $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO student_hostel_tb (s_id,  block_no,  room_no,   from_month, to_month, join_reason, stay_year, hostel_discontinue,  discontinue_reason, created_dt, created_ip, created_by ) VALUES ('$s_id',  '".$block_no[$t]."',   '".$room_no[$t]."',   '".$from_month[$t]."', '".$to_month[$t]."', '".$join_reason[$t]."', '".$t_curr_year[$t]."', '".$hostel_discontinue[$t]."', '".$discontinue_reason[$t]."',  '$a_user_dt', '$a_user_ip', '$a_username')");
        }
      }


    if($result)
    {

    ////////////Update Log///////////////
    $log_object=array($url_ref,'Update','Successful',$s_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
    insert_log($log_object);
    $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';

  }
  else
  {

   ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Unsuccessful',$s_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Please try later..</div>';

  }



}
else if($_POST['delete']=='Confirm')
{
$trans_id=$_POST['confirm'];
if($trans_id)
{
 $sql3='UPDATE student_hostel_tb SET  del = "0",updated_by = "'.$a_username.'",
		updated_ip = "'.$a_user_ip.'", updated_dt ="'.$a_user_dt.'" where id ="'.$trans_id.'"';
	$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql3);

if($result)
{
$log_object=array($url_ref,'Delete','Successful',$trans_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
$report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are deleted...</div>';
}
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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>
<style> 
 .btn_result.filled{ color:#913600; }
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

    <div class="col-sm-3">
      <?PHP
        $search_by_ref=$_POST['search_by'];
        $c1=$c2=$c3='';
        if($search_by_ref=='batch')
        $c3='checked';
        else if($search_by_ref=='year')
        $c2='checked';
        else
        $c1='checked';
      ?>
      <section class="panel">
      <header class="panel-heading">
      Filter
      </header>
      <div class="col-sm-12">
      <div class="form">
      <div class="form-group ">
      <label  class="control-label col-sm-12">
      Search By
      </label>
      <div class="col-sm-12">
        <label title="Roll Number">
          <input name="search_by" type="radio" value="roll_no" <?PHP echo $c1 ?> onclick="callSearchOption()"/>
           R.No </label>
        <label title="Year">  <input name="search_by" type="radio" value="year" <?PHP echo $c2 ?> onclick="callSearchOption()"/>
            Year </label>
         <label title="Batch">  <input name="search_by" type="radio" value="batch" <?PHP echo $c3 ?> onclick="callSearchOption()"/>
             Batch </label>
      </div>
      </div>
      <div class="form-group ">
      <?PHP
      $hide_1=$hide_2=$hide_3=' style="display:none;" ';
      if($search_by_ref=='batch')
      $hide_3='';
      else if($search_by_ref=='year')
      $hide_2='';
      else
      $hide_1='';

          $final_result_details='<div  id="rollno_search_span" '.$hide_1.'> <div class="col-xs-10"><input name="search_input" type="text" class="form-control" id="search_input" placeholder="Roll No. seperated by ," value="'.$_POST['search_input'].'"/></div>      <div class="col-xs-2"><input name="Submit" type="button" class="btn btn-info btn-sm pull-right" value="Go" onclick="callstudentDetails()"  /></div></div>';

          $final_result_details.='<div class="col-sm-12" id="batch_search_span" '.$hide_3.'> <select name="search_course" id="search_course" class="form-control" onchange="callstudentDetails()">
          <option value="">--Select--</option>';
          $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1  ORDER BY c_order ASC';
          $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
          while(($row_section=mysqli_fetch_array($result_section))!=false)
          {
          $c_id=$row_section['id'];
          $ref_course_name=$row_section['course_name'];
          $full_part_time=$row_section['full_part_time'];
          $degree_name=$row_section['degree_name'];
          $degree_short_name=$row_section['degree_short_name'];
          $department_name=$row_section['department_name'];
          $department_short_name=$row_section['department_short_name'];
          $year_of_start=$row_section['year_of_start'];
          $course_duration=$row_section['course_duration'];
          if($full_part_time=='Full Time')
          $full_part_time='FT';
          else
          $full_part_time='PT';
          $degree_name=stripslashes($degree_name);
          $course_duration=stripslashes($course_duration);
          $department_name=stripslashes($department_name);
          $full_part_time=stripslashes($full_part_time);
          if(trim($department_name)!='' && trim($department_name)!='-')
          $department_name=' - '.$department_name;
          else
          $department_name='';
          $a_year_temp1=explode('-',$academic_year_array[$ref_course_name]['regular']);
          $a_year_1=$a_year_temp1[0];
          $final_result_details.='<optgroup label="'.$ref_course_name.' | '.$degree_name.$r_section_name.$department_name.' | '.$full_part_time.'">';
          for($i=$a_year_1;$i>=$year_of_start;$i--)
          {
          $ac_year=$i.'-'.($i+1);
          if($_POST['search_course']==$c_id.'___'.$ac_year)
          $final_result_details.='<option value="'.$c_id.'___'.$ac_year.'" selected>'.$degree_name.$department_name.' |  '.$ac_year.' </option>';
          else
          $final_result_details.='<option value="'.$c_id.'___'.$ac_year.'">'.$degree_name.$department_name.' |  '.$ac_year.' </option>';
          }
          $final_result_details.='</optgroup>';
          }
          $final_result_details.='</select></div>';

          $final_result_details.='<div class="col-sm-12" id="year_search_span" '.$hide_2.'> <select name="search_year" id="search_year" class="form-control" onchange="callstudentDetails()">
          <option value="">--Select--</option>';
          $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1  ORDER BY c_order ASC';
          $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
          while(($row_section=mysqli_fetch_array($result_section))!=false)
          {
          $c_id=$row_section['id'];
          $ref_course_name=$row_section['course_name'];
          $full_part_time=$row_section['full_part_time'];
          $degree_name=$row_section['degree_name'];
          $degree_short_name=$row_section['degree_short_name'];
          $department_name=$row_section['department_name'];
          $department_short_name=$row_section['department_short_name'];
          $year_of_start=$row_section['year_of_start'];
          $course_duration=$row_section['course_duration'];
          if($full_part_time=='Full Time')
          $full_part_time='FT';
          else
          $full_part_time='PT';
          $degree_name=stripslashes($degree_name);
          $course_duration=stripslashes($course_duration);
          $department_name=stripslashes($department_name);
          $full_part_time=stripslashes($full_part_time);
          if(trim($department_name)!='' && trim($department_name)!='-')
          $department_name=' - '.$department_name;
          else
          $department_name='';

          $final_result_details.='<optgroup label="'.$ref_course_name.' | '.$degree_name.$r_section_name.$department_name.' | '.$full_part_time.' | Regular">';
          for($i=1;$i<=$course_duration;$i++)
          {
          $ac_year=convertNYear($i,$ref_course_name);
          if($_POST['search_year']==$c_id.'___'.$i.'___regular')
          $final_result_details.='<option value="'.$c_id.'___'.$i.'___regular" selected> '.$ac_year.' - '.$degree_name.$department_name.'</option>';
          else
          $final_result_details.='<option value="'.$c_id.'___'.$i.'___regular"> '.$ac_year.' - '.$degree_name.$department_name.'</option>';
          }
          $final_result_details.='</optgroup>';
              
          if($ref_course_name=='U.G'){
              $final_result_details.='<optgroup label="'.$ref_course_name.' | '.$degree_name.$r_section_name.$department_name.' | '.$full_part_time.' | Additional">';
              for($i=1;$i<=$course_duration;$i++)
              {
              $ac_year=convertNYear($i,$ref_course_name);
              if($_POST['search_year']==$c_id.'___'.$i.'___additional')
              $final_result_details.='<option value="'.$c_id.'___'.$i.'___additional" selected> '.$ac_year.' - '.$degree_name.$department_name.'</option>';
              else
              $final_result_details.='<option value="'.$c_id.'___'.$i.'___additional"> '.$ac_year.' - '.$degree_name.$department_name.'</option>';
              }
              $final_result_details.='</optgroup>';  
          }
          }
          $final_result_details.='</select></div>';

          echo $final_result_details;
      ?>
      </div>
      <div class="form-group" id="sResult_pane">
      <?PHP
      $final_search_result=array();
        if($_SERVER['REQUEST_METHOD']=='POST')
        {
          $search_opt=0;
          $student_id=$_POST['student_id'];
          if($search_by_ref=='batch')
          {
            $search_string=$_POST['search_course'];
            $search_opt=3;
          }
          else if($search_by_ref=='year')
          {
            $search_string=$_POST['search_year'];
            $search_opt=2;
          }
          else
          {
            $search_string=$_POST['search_input'];
            $search_opt=1;
          }
          if($search_string && $search_opt)
          {
            include_once("student_hostel_more.php");
            $temp_result=searchByRollNo($search_string, $search_opt,  $student_id);
            $final_search_result=explode('^^^^^',$temp_result);
          }
          echo $final_search_result[0];
        }
      ?>
      </div>

      </div>
      </div>
      </section>
    </div>
      <div class="col-sm-9" id="form_details_pane">
    <?PHP   if($final_search_result[1])echo $final_search_result[1];
    echo $report; ?>
      </div>
    </form>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span>
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker']; ?>

   <script src="student_hostel.js" type="text/javascript"></script>

   <?PHP if($final_search_result[1]) echo '<script>$(document).ready(function() { setdate() });</script>'; ?>
  </body>
</html>
