<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST'){
$current_date_ref=$_POST['current_date'];
///////////////Update Log////////////////
$log_object=array($url_ref,'Generate','Successful',$current_date_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

}
else {
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

if($current_date_ref=='')
$current_date_ref=date('d-m-Y H:i');
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>
     <link href='css/salary.css?v=2' rel='stylesheet' type='text/css' />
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
    <div class="col-sm-12 student_container2">

      <section class="panel">
      <div class="panel-body">
<div class="form">

  <div class="form-group ">
    <label  class="control-label col-sm-2"> Date & time </label>
    <div class="col-sm-2">
      <input name="current_date" type="text" class="form-control dtcalendar" id="current_date"  value="<?PHP echo $current_date_ref ?>"  />
  </div>
  <div class="col-sm-2"><input type="submit" name="Submit" value="Go"   class="btn btn-danger"  /> </div>
  <?PHP

 if($_POST['Submit']=='Go' &&  $current_date_ref )
 { ?>
 <div class="col-sm-4 text-right">
<input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','')" /></div>
   <?PHP
   $att_header=array();
   $att_header[0]='';
   callPrintHeader($att_header,'');
 }
 ?>
  </div>
<?PHP
if($_POST['Submit']=='Go' &&  $current_date_ref ){
?>
     <div class="form-group " >
          <p></p>
     <div class="col-sm-12" id="att_report_span">

     <?PHP
     $current_date=date('Y-m-d',strtotime($current_date_ref));
     $current_time=date('H:i',strtotime($current_date_ref));
     $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
     $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
     $row_c_academic=mysqli_fetch_array($result_c_academic);
     $academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
     $academic_year_array['P.G']=$row_c_academic['pg_academic_year'];


       include_once('staff_attendance.php');
       $period_day=date('l',strtotime($current_date));
       $period_day_string=' AND (p_days="'.$period_day.'" OR p_days LIKE "'.$period_day.',%" OR p_days LIKE "%,'.$period_day.'" OR p_days LIKE "%,'.$period_day.',%")';

       $sql_period=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT DISTINCT(period_no), course_name, academic_year, academic_type, from_time, to_time FROM  period_set_up WHERE del!=0 AND period_no!="Break" AND p_combined="0" '.$period_day_string.' AND from_time!="00:00:00" AND to_time!="00:00:00" AND from_time<="'.$current_time.'" AND to_time>="'.$current_time.'" ORDER BY  academic_year+0 ASC, period_no+0 ASC');
       $session_details=array();
       while(($row_period=mysqli_fetch_array($sql_period))!=false)
       {
       $period_no=$row_period[0];
       $course_name=$row_period[1];
       $academic_year=$row_period[2];
       $academic_type=$row_period[3];
       $from_time=$row_period[4];
       $to_time=$row_period[5];

       $session_details[$course_name][$academic_year][$academic_type][$period_no]['time']=substr($from_time,0,-3).' - '.substr($to_time,0,-3);
       $session_details[$course_name][$academic_year][$academic_type]['prd'].=" A.period='".$period_no."' OR ";
       }

       $total_staff_count=0;
       $total_in_count=0;
       $total_out_count=0;

       $current_staff_details=array();
       $f_staff_att=array();
       foreach($session_details as $course_name => $course_sub)
       {
           $sql_course=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM basic_setup_course_tb WHERE course_name="'.$course_name.'"  AND del=1 ORDER BY c_order ASC');
           while(($row_course=mysqli_fetch_array($sql_course))!=false)
            {
            $course_id=$row_course['id'];
            $degree_name=$row_course['degree_name'];
            $department_name=$row_course['department_short_name'];
            $degree_name=stripslashes($degree_name);
            $department_name=stripslashes($department_name);
            $academic_year_ref=$academic_year_array[$course_name];
            if(trim($department_name)!='' && trim($department_name)!='-')
            $department_name=' | '.$department_name;
            else
            $department_name='';
            foreach($course_sub as $current_year => $academic_sub)
            {
               $degree_name_str='<strong>'.convertNYear($current_year, $course_name).' '.$degree_name.'</strong>'.$department_name;
               foreach($academic_sub as $academic_type => $academic_period)
               {
                 if($academic_period['prd'])
                 {
                   $prd_str=" AND (".substr($academic_period['prd'],0,-3).")";
                  $sql_time=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.staff_id, A.batch_no, A.period, B.subject_id, B.subject_name, B.subject_category, B.s_batch, B.room_no FROM timetable_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.subject_id=B.id  WHERE A.del=1 AND B.del=1 AND A.course_id='$course_id' AND A.academic_year='$academic_year_ref' AND A.current_year='$current_year' AND A.academic_type='$academic_type' AND A.t_day='$period_day' AND A.from_date<='$current_date' AND A.from_date!='0000-00-00' AND (A.to_date>='$current_date' OR A.to_date='0000-00-00') $prd_str  ORDER BY B.subject_id ASC");

                    while(($row_time=mysqli_fetch_array($sql_time))!=false)
                   {
                       $t_staff_id=$row_time[0];
                       $t_batch_no=$row_time[1];
                       $t_period=$row_time[2];
                       $t_subject_id=$row_time[3];
                       $t_subject_name=$row_time[4];
                       $t_subject_category=$row_time[5];
                       $t_s_batch=$row_time[6];
                       $t_room_no=$row_time[7];
                       if($block_details_array[$t_room_no]=='')
                       {
                         $sql_sroom=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.room_name, B.block_name FROM rooms_tb AS A INNER JOIN blocks_tb AS B ON A.block_id=B.id WHERE  A.del=1  AND B.del=1  AND A.id="'.$t_room_no.'"'));
                         $block_details_array[$t_room_no]='<strong>'.$sql_sroom[0].'</strong> | '.$sql_sroom[1];
                       }
                       $t_room_no=$block_details_array[$t_room_no];
                       $prd_time=$academic_period[$t_period]['time'];

                       $staff_id_list=explode(',',$t_staff_id);
                       $staff_id_tmp=implode("' OR id='",$staff_id_list);
                       if(trim(str_replace("' OR id='",'',$staff_id_tmp)))
                       {
                         $staff_id_str=" AND (id='$staff_id_tmp') ";

                         $sql_staff="SELECT id, staff_id, staff_title, staff_name,  staff_initial, att_category FROM staff_profile_tb  WHERE del=1 $staff_id_str ORDER BY staff_id ASC";
                         $result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
                         while(($row_staff=mysqli_fetch_array($result_staff))!=false)
                         {
                          $st_id=$row_staff['id'];
                          $staff_id=$row_staff['staff_id'];
                          $name_title=$row_staff['staff_title'];
                          $staff_name=$row_staff['staff_name'];
                          $staff_initial=$row_staff['staff_initial'];
                          $att_category=$row_section['att_category'];
                          $st_label=stripslashes(trim('<small><strong>'.$staff_initial.' '.$staff_name.'</strong> | '.$staff_id.'</small>'));
                          if($f_staff_att[$st_id]==''){
                          $late_permission=getLPTime($att_category);
                          $attendance_status1=getAttendance($st_id,$staff_id,$current_date,$late_permission);if(strtolower($attendance_status1['s'])=='h')
                          {
                          $attendance_status1['m']="h";
                          $attendance_status1['e']="h";
                          }
                          $attendance_status=modifiedAttendance($st_id,$staff_id,$current_date,$late_permission,$attendance_status1,0);
                          if($attendance_status['m']=='h')
                              $f_staff_att[$st_id]='h';
                          else if($attendance_status['m']=='le' || ($attendance_status['m']=='p' && $attendance_status['attopt']['m']=='od') || ($attendance_status['m']=='a' && ($attendance_status['msrc']=='lr' || $attendance_status['msrc']=='dr')))
                              $f_staff_att[$st_id]='le';
                          elseif($attendance_status['m']!='a')
                              $f_staff_att[$st_id]='p';
                          }
                          $txt_color='';
                          if($f_staff_att[$st_id]=='le')
                          $txt_color=' style="color:#5D9800;" ';
                          else if($f_staff_att[$st_id]!='p')
                          $txt_color=' style="color:#9F050F;" ';
                          $sa_type=$f_staff_att[$st_id];
                          if($sa_type=='')
                          $sa_type='a';

                          if($sa_type!='h'){
                               $alternative_staff='';
                               if($sa_type=='le')
                               {
                                     $sql_task=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.staff_id,  A.staff_initial, A.staff_name, A.staff_title FROM staff_profile_tb AS A INNER JOIN att_leave_task AS B ON A.id=B.allocated_to WHERE A.del=1 AND B.del=1 AND B.staff_id='$st_id'
                                     AND B.req_date='$current_date' AND B.from_time<='$current_time' AND B.to_time>='$current_time' ");
                                     while(($row_task=mysqli_fetch_array($sql_task))!=false)
                                     {
                                       $tmp_name=stripslashes(trim('<small><strong>'.$row_task[1].' '.$row_task[2].'</strong> | '.$row_task[0].'</small>'));
                                       $alternative_staff.='<br>'.$tmp_name;
                                     }
                                     if($alternative_staff)
                                     $st_label='<s>'.$st_label.'</s>'.$alternative_staff;
                               }
                          $current_staff_details[$sa_type][$staff_id].='
                          <tr >
                             <td '.$txt_color.'>'.$st_label.'</td>
                             <td '.$txt_color.' ><small>'.$degree_name_str.'</small></td>
                             <td '.$txt_color.'>'.$t_period.'</td>
                             <td '.$txt_color.'><small>'.$t_subject_name.'</small></td>
                             <td '.$txt_color.'><small>'.$t_room_no.'</small> </td>
                             </tr>';
                          }

                         }


                       }


                   }



                 }

               }
            }
           }
       }
     if(sizeof($current_staff_details['a'])>0)
     ksort($current_staff_details['a']);
     if(sizeof($current_staff_details['le'])>0)
     ksort($current_staff_details['le']);
     if(sizeof($current_staff_details['p'])>0)
     ksort($current_staff_details['p']);

       $attendance_details='
        <table width="283" cellpadding="0" cellspacing="0" class="table table-bordered staff_attendance">
       <tr bgcolor="#F4F4F4">
         <th width="20%" height="30">Staff</th>
         <th width="15%" >Class</th>
         <th width="5%" >Period</th>
         <th width="30%" >Subject</th>
         <th width="30%" >Class Room</th>
         </tr> '.implode('',$current_staff_details['a']).implode('',$current_staff_details['le']).implode('',$current_staff_details['p']).'
        </table> ';

     echo  $attendance_details;





     ?>
    </div>
    </div>



 <?PHP
 }






 ?>


  <?PHP   echo $report ?>
    </div>
    </div>
      </section>
    </div>

    </form>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>

  <span id="update_script">  </span>
   <?PHP 
    echo $basic_js_details_array['basic'].$basic_js_details_array['date_time_picker'] ?>
     <script>

  $(function () {
      $('#current_date').datetimepicker({
    	format: "DD-MM-YYYY HH:mm"});
  });

     </script>
  </body>
</html>
