<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);


function convertNYear($year, $ctype='1')
{
if(strtolower($ctype)=="u.g")
$year_label_array=array('','I','II','III','IV','Int.','VI','VII','VIII','IX','X');
else if(strtolower($ctype)=="p.g")
$year_label_array=array('','I','II','III','IV','V','VI','VII','VIII','IX','X');
else
$year_label_array=array('','I','II','III','IV','V','VI','VII','VIII','IX','X');

return $year_label_array[$year];
}
$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_array['P.G']=$row_c_academic['pg_academic_year'];
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
		<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>
    <style>
    .shide{ display:none; }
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
			   <!-- Popup message-->

         <section class="card">
           <div class="card-body">

                <div class="form">
               <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

<?PHP

$sql_section='SELECT * FROM  lesson_plan_setup WHERE category="Limit"  AND del!=0 ORDER BY l_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
$row_section=mysqli_fetch_array($result_section);
$date_limit=$row_section['name'];

$to_date_ref=date('Y-m-d');
//$to_date_ref='2022-11-07';
$from_date_ref=date('Y-m-d',strtotime($to_date_ref." -$date_limit day "));


?>



   <div class="form-group" >
        <label for="page_title" class="control-label col-sm-2">Subject <span class="text-danger">*</span></label>

          <div class="col-sm-3 mb-3 mt-3">
            <select name="subject_name" id="subject_name" class="form-select" onchange="this.form.submit()" >
               <option value="">--Select Course--</option>
               <?PHP
               $ref_course_id='';
               $ref_academic_year='';
               $ref_current_year='';
               $ref_course_name='';
               $ref_academic_type='';
               $ref_subject_id='';
               $ref_batch_enable='';
               $sub_id_ref=$_POST['subject_name'];
               $selected_course_name='';
               $selected_subject_name='';
               $selected_room_no='';
               $time_table_day=array();

               $sql_search="SELECT A.id, A.att_category,B.department FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1 AND B.is_academic=1 AND A.staff_id='$a_username' ";
              $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
              $row_search=mysqli_fetch_array($result_search);
              $st_id=$row_search['id'];
              $att_category_ref=$row_search['att_category'];
              $stf_dept=$row_search['department'];

              $subject_subcat_array=array();
            $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  subject_master WHERE del=1 AND category='Timetable' ORDER BY category_order ASC");
            while(($row_dept=mysqli_fetch_array($result_dept))!=false)
            {
            $r_department_name=$row_dept['category_name'];
            $r_id=$row_dept['id'];
            $r_department_name=stripslashes($r_department_name);
            $subject_subcat_array[$r_id]=$r_department_name;
            }




                  $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 ORDER BY c_order ASC';
                  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                  while(($row_section=mysqli_fetch_array($result_section))!=false)
                   {
                    $c_id=$row_section['id'];
                    $course_name=$row_section['course_name'];
                    $full_part_time=$row_section['full_part_time'];
                    $degree_name=$row_section['degree_name'];
                    $degree_short_name=$row_section['degree_short_name'];
                    $department_name=$row_section['department_name'];
                    $department_short_name=$row_section['department_short_name'];
                    $year_of_start=$row_section['year_of_start'];
                    $course_duration=$row_section['course_duration'];

                    $degree_name=stripslashes($degree_name);
                    $course_duration=stripslashes($course_duration);
                    $department_name=stripslashes($department_name);
                    $full_part_time=stripslashes($full_part_time);
                    if($course_name=='U.G')
                    $course_duration--;

                    if(trim($department_name)!='' && trim($department_name)!='-')
                    $department_name=' - '.$department_name;
                    else
                    $department_name='';
                    $a_year_temp1=explode('-',$academic_year_array[$course_name]);
                    $a_year_1=$a_year_temp1[0];
                     if($full_part_time=='Full Time')
                    $full_part_time='FT';
                    else
                    $full_part_time='PT';


                $ac_year=$academic_year_array[$course_name];//$i.'-'.($i+1);
                for($i=1;$i<=$course_duration;$i++)
                {
                $cyear=$i;
                if($i==3){
                    $cyear='4';
                    $ac_year='2022-2023';}
                
                $cyear_label=convertNYear($cyear, $course_name);


                $tmp_course_name=$cyear_label.'  '.$degree_name.$department_name;


                  $sql_time=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.subject_id, A.staff_id, B.subject_id, B.subject_name, B.subject_category, B.s_batch, B.room_no,  GROUP_CONCAT( A.t_day SEPARATOR ',')
                  FROM timetable_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.subject_id=B.id  WHERE A.del=1 AND B.del=1 AND A.course_id='$c_id' AND A.academic_year='$ac_year'
                  AND A.current_year='$cyear' AND A.academic_type='Regular'
                  AND (A.staff_id='$st_id' OR A.staff_id LIKE '%,$st_id' OR A.staff_id LIKE '$st_id,%' OR A.staff_id LIKE '%,$st_id,%')
                  AND A.from_date!='0000-00-00' AND (
                  (A.from_date>='$from_date_ref' AND (A.to_date<='$to_date_ref' OR A.to_date='0000-00-00')) OR
                  (A.from_date<='$from_date_ref' AND (A.to_date>='$to_date_ref' OR A.to_date='0000-00-00')) OR (A.from_date<='$from_date_ref' AND A.to_date>='$from_date_ref' AND (A.to_date<='$to_date_ref' OR A.to_date='0000-00-00') ) OR
                  (A.from_date>='$from_date_ref' AND A.from_date<='$to_date_ref' AND  A.to_date>='$to_date_ref' )) GROUP BY A.subject_id, A.staff_id  ORDER BY B.subject_id ASC");


                  if(mysqli_num_rows($sql_time)>0)
                  {
                       echo '<optgroup label="'.$tmp_course_name.' | '.$ac_year.'">';

                       while(($row_time=mysqli_fetch_array($sql_time))!=false)
                     {
                         $t_sub_id=$row_time[0];
                         $t_staff_id=$row_time[1];
                         $t_subject_id=$row_time[2];
                         $t_subject_name=$row_time[3];
                         $t_subject_category=$row_time[4];
                         $t_s_batch=$row_time[5];
                         $t_room_no=$row_time[6];
                         $t_day_tmp=$row_time[7];
                         if($sub_id_ref==$t_sub_id)
                         {
                              $ref_course_id=$c_id;
                              $ref_academic_year=$ac_year;
                              $ref_course_name=$course_name;
                              $ref_current_year=$cyear;
                              $ref_academic_type='Regular';
                              $ref_subject_id=$t_sub_id;
                              $ref_batch_enable=$t_s_batch;
                              $selected_room_no=$t_room_no;
                              if($t_day_tmp)
                              $time_table_day=$t_day_tmp;
                              //$time_table_day=explode(',',$t_day_tmp);
                              $selected_course_name=$tmp_course_name;
                              $selected_subject_name=$subject_subcat_array[$t_subject_category].' : '.$t_subject_name;

                              echo '<option value="'.$t_sub_id.'" selected >'.$subject_subcat_array[$t_subject_category].' : '.$t_subject_name.'</option>';
                         }
                         else
                         echo '<option value="'.$t_sub_id.'" >'.$subject_subcat_array[$t_subject_category].' : '.$t_subject_name.'</option>';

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

//echo "&&&".$time_table_day."&&&".$ref_academic_year."---".$ref_current_year.$ref_academic_type;
if($ref_subject_id && sizeof($time_table_day)>0){ ?>

      <div class="form-group" >
       <div class="col-sm-12">
            <input type="hidden" name="cid" value="<?PHP echo $ref_course_id ?>" />
            <input type="hidden" name="c_ayear" value="<?PHP echo $ref_academic_year ?>" />
            <input type="hidden" name="c_cyear" value="<?PHP echo $ref_current_year ?>" />
            <input type="hidden" name="c_atype" value="<?PHP echo $ref_academic_type ?>" />
            <input type="hidden" name="c_sid" value="<?PHP echo $ref_subject_id ?>" />
            <input type="hidden" name="c_staff" value="<?PHP echo $st_id ?>" />
<?PHP

$result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  lesson_plan_setup WHERE del=1 AND category='Type' ORDER BY l_order ASC");
$hd_enable_list="";
while(($row_dept=mysqli_fetch_array($result_dept))!=false)
{
$r_type_name=$row_dept['name'];
$l_type=$row_section['l_type'];
$r_id=$row_dept['id'];
$r_type_name=stripslashes($r_type_name);
$s_type_list[$r_id]=$r_type_name;
$hd_enable_list.="'$r_id', ";
}
///AND subject_id="'.$ref_subject_id.'"  AND academic_year="'.$ref_academic_year.'"
$unit_name_details=array();
$unit_name_string=array();
$sql_unit=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM basic_subject_new_unit WHERE  del=1 AND course_id="'.$ref_course_id.'"  AND current_year="'.$ref_current_year.'"  ORDER BY u_order ASC');
while(($row_unit=mysqli_fetch_array($sql_unit))!=false)
{
          $unit_id=$row_unit['id'];
          $unit_name=$row_unit['name'];
          $unit_name=stripslashes($unit_name);

          $sql_chapter=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  basic_subject_new_chapter WHERE  del=1 AND u_id='$unit_id' ORDER BY c_order ASC");
          if(mysqli_num_rows($sql_chapter)>0)
          {
               $unit_name_details[$unit_id]['n']=$unit_name;
               $unit_name_string.='<optgroup label="'.$unit_name.'">';
               while(($row_chapter=mysqli_fetch_array($sql_chapter))!=false)
           	{
                  $chapter_name=$row_chapter['name'];
                  $c_id=$row_chapter['id'];
                  $chapter_name=stripslashes($chapter_name);
                  $unit_name_details[$unit_id]['c'][$c_id]=$chapter_name;
                  $unit_name_string.='<option value="'.$c_id.'">'.$chapter_name.'</option>';
               }
                  $unit_name_string.='</optgroup>';
          }
}

$machine_array_string='';
if($selected_room_no)
{
     $sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, machine_id, room_name from  rooms_tb where del=1 AND id='$selected_room_no'");
     while(($row_room=mysqli_fetch_array($sql_query))!=false)
     {
       $room_id=$row_room[0];
       $machine_id=$row_room[1];
       $room_name=$row_room[2];
       if($room_id && $machine_id)
       {
         $machine_id_list=explode(',',$machine_id);
         foreach($machine_id_list as $mid)
         {
           $mid=trim($mid);
           if($mid)
           $machine_array_string.=" flag='$mid' OR";
         }
       }
       if($room_id && $room_name)
       {
         $machine_id_list=explode(',',$room_name);
         foreach($machine_id_list as $mid)
         {
           $mid=trim($mid);
           if($mid)
           $machine_array_string.=" flag='$mid' OR";
         }
       }
       if($machine_array_string)
         $machine_array_string=" AND ( ".substr($machine_array_string,0,-2)." )";
     }
}

$sql_staff="SELECT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1 AND B.is_academic=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date>='$from_date_ref') AND (A.job_category='254' OR A.job_category='255' OR A.job_category='271' ) AND B.department='$stf_dept' AND A.id!='$st_id' ORDER BY A.staff_id ASC";
$result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
$staff_name_list=array();
$staff_name_str='';
while(($row_staff=mysqli_fetch_array($result_staff))!=false)
{
      $a_st_id=$row_staff['id'];
      $a_staff_id=$row_staff['staff_id'];
      $a_name_title=$row_staff['staff_title'];
      $a_staff_name=$row_staff['staff_name'];
      $a_staff_initial=$row_staff['staff_initial'];
      $st_label=stripslashes(trim($a_staff_id." | ".$a_name_title.'. '.$a_staff_name.' '.$a_staff_initial));
      $staff_name_list[$a_st_id]=$st_label;
      $staff_name_str.='<option value="'.$a_st_id.'">'.$st_label.'</option>';
}



$sql_period=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT DISTINCT(p_days), period_no, session, from_time, to_time FROM  period_set_up WHERE del!=0 AND period_no!="Break" AND p_combined="0"  AND from_time!="00:00:00" AND to_time!="00:00:00" AND course_name="'.$ref_course_name.'" AND academic_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" ORDER BY  p_days  ASC, period_no+0 ASC');
$session_details=array();
while(($row_period=mysqli_fetch_array($sql_period))!=false)
{
$period_day=$row_period[0];
$period_no=$row_period[1];
$period_session=$row_period[2];
$from_time=$row_period[3];
$to_time=$row_period[4];

$session_details['session'][$period_day][$period_no]=$period_session;
$session_details['from_time'][$period_day][$period_no]=$from_time;
$session_details['to_time'][$period_day][$period_no]=$to_time;
}

echo '<h4>'.$selected_course_name.' | '.$selected_subject_name.'</h4>
  <div class="table-responsive">
<table border="0" cellpadding="5" cellspacing="0" class="table table-bordered" >
<thead>
<tr>
<th height="20" width="50">S.No</th>
<th width="80" nowrap>Date</th>
<th width="30">Status</th>
<th width="50">Period</th>
<th width="30">Batch</th>
<th width="50">S.Attended</th>
<th width="200">Type</th>
<th width="200">Topic</th>
<th width="200">Alternate</th>
<th width="100">Update</th>
</tr>
</thead>
<tbody>
';
$batch_str='A';
for($b=1;$b<27;$b++)
$f_batch_name[$b]=$batch_str++;

include_once('staff_attendance.php');
$from_date_str=strtotime($from_date_ref);
$to_date_str=strtotime($to_date_ref);

//echo "&".date('Y-m-d',$from_date_str)."^^".date('Y-m-d',$to_date_str);
$late_permission=getLPTime($att_category_ref);
$cur_date=date('Y-m-d',$to_date_str);
//echo $cur_date;
$att_date_string='';
$final_attendance_status=array();
$counter=0;
for($m=$to_date_str;$m>=$from_date_str;$m=strtotime(date('Y-m-d',strtotime($cur_date.' -1 day'))))
{
    $cur_date=date('Y-m-d',$m);
    $day_no=date('d',$m);
    $t_day=strtolower(date('l',$m));
  //  $time_table_day=strtolower($time_table_day);
//echo "^^".$t_day."&&".$time_table_day."<br>";
    if(in_array($t_day, $time_table_day)==false)
    {
     //   echo $ref_course_id."-/-".$ref_academic_year."-/-".$ref_course_name."-/-".$ref_current_year."-/-".$ref_academic_type."-/-".$ref_subject_id."-/-".$ref_batch_enable."-/-".$selected_room_no."-/-".$time_table_day."-/-".$selected_course_name."-/-".$selected_subject_name;
    // echo "8888".$t_day."999".$time_table_day;
         $attendance_status1=getAttendance($st_id,$a_username,$cur_date,$late_permission);
         if(strtolower($attendance_status1['s'])=='h')
         {
         $attendance_status1['m']="h";
         $attendance_status1['e']="h";
         }
         $attendance_status=modifiedAttendance($st_id,$a_username,$cur_date,$late_permission,$attendance_status1,0);

         if($attendance_status['m']!='h' || $attendance_status['e']!='h')
         {
              $sql_period=mysqli_query($GLOBALS["__CIS_MYSQLI"], " SELECT subject_id, period, batch_no   FROM timetable_tb   WHERE del=1 AND t_day='$t_day' AND course_id='$ref_course_id' AND academic_year='$ref_academic_year' AND current_year='$ref_current_year' AND academic_type='$ref_academic_type' AND subject_id='$ref_subject_id' AND ( staff_id='$st_id' OR staff_id LIKE '$st_id,%' OR staff_id LIKE '%,$st_id' OR staff_id LIKE '%,$st_id,%') AND from_date!='0000-00-00' AND from_date<='$cur_date' AND (to_date='0000-00-00' OR to_date>='$cur_date' ) ORDER BY period ASC ");
             
              
              if(mysqli_num_rows($sql_period)>0)
              {
                   while(($row_period=mysqli_fetch_array($sql_period))!=false)
                   {

                        $att_sid=$row_period[0];
                        $att_period=$row_period[1];
                        $att_batch=$row_period[2];
                        $period_session=$session_details['session'][$t_day][$att_period];
                        $reg_no_str='';
                        $att_batch_name='';
                        if($ref_batch_enable==1)
                        {
                        $att_batch_list=explode(',',$att_batch);
                        $att_batch_str='';
                        if($att_batch)
                        {
                           foreach($att_batch_list as $bname)
                           {
                                $bname=trim($bname);
                               if($bname)
                               {
                                    $att_batch_str.=' batch_no="'.$bname.'" OR';
                                    $att_batch_name.=$f_batch_name[$bname].', ';
                               }
                           }
                        }
                        if($att_batch_str)
                        {
                          $att_batch_str=" AND (".substr($att_batch_str,0,-2).") ";
                          $att_batch_name=substr($att_batch_name,0,-2);
                        }

                        }
$stbl_name='punchtimedetails_'.date('Y',strtotime($cur_date)).ceil(date('m',strtotime($cur_date))/4);

                          $sql_batch='SELECT GROUP_CONCAT( roll_no SEPARATOR ",") FROM basic_subject_batch_tb WHERE course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND del=1 '.$att_batch_str.' ';
                          $result_batch=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_batch);
                          $row_batch=mysqli_fetch_array($result_batch);
                          $roll_no=$row_batch[0];
                          if($roll_no)
                          {
                          $student_regno_list=explode(',',$roll_no);
                          $reg_no_tmp=implode("' OR register_no='",$student_regno_list);
                          if(trim(str_replace("' OR register_no='",'',$reg_no_tmp)))
                          $reg_no_str=" AND (register_no='$reg_no_tmp') ";
                          }

                          $total_attended=0;
                          $stu_count=0;
                          if($reg_no_str)
                          {
                             $f_result_stu=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT count(id), GROUP_CONCAT(DISTINCT(register_no) SEPARATOR ','), student_name, student_initial  FROM student_profile_tb WHERE del=1 AND (releaving_date='0000-00-00' OR releaving_date>'$cur_date') $reg_no_str "));
                             
                         //    $f_result_stu=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT count(A.id), GROUP_CONCAT(DISTINCT(A.register_no) SEPARATOR ',') FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND B.del=1 AND B.current_year='.$ref_current_year.' AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') $reg_no_str "));
                          //   echo $f_result_stu;
                             $stu_count=$f_result_stu[0];
                             $student_regno=$f_result_stu[1];
                             $student_name=$f_result_stu[2];
                             $student_initial=$f_result_stu[3];
                             $student_name=stripslashes(trim($student_initial.' '.$student_name));
                             if($student_regno)
                             {
                                 $stud_reg=$student_regno;
                             $student_regno_list=explode(',',$student_regno);
                             $reg_no_tmp=implode("' OR tktno='",$student_regno_list);
                             if(trim(str_replace("' OR tktno='",'',$reg_no_tmp)))
                             $reg_no_list=" AND (tktno='$reg_no_tmp') ";
                             }
                          }
                        if($machine_array_string && $reg_no_list)
                        {
                             $from_time=$cur_date.' '.$session_details['from_time'][$t_day][$att_period];
                             $to_time=$cur_date.' '.$session_details['to_time'][$t_day][$att_period];
                             $from_time=date('Y-m-d H:i:s',strtotime($from_time." -10 minutes"));
                             $total_attended=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(tktno)  FROM $stbl_name WHERE  p_date>='$from_time' AND p_date<='$to_time' $machine_array_string $reg_no_list "));
                        }



                        $f_attendance='';
                        if($period_session=='forenoon' )
                        {
                        if($attendance_status['m']=='le' || ($attendance_status['m']=='p' && $attendance_status['attopt']['m']=='od') || $attendance_status['m']=='a')
                        {
                            $f_attendance='L';
                            $alternate_flag=1;
                        }
                        else if($attendance_status['m']!='a' && $attendance_status['m']!='h')
                          $f_attendance='P';

                       }
                       else if($period_session=='afternoon' )
                       {
                       if($attendance_status['e']=='le' || ($attendance_status['e']=='p' && $attendance_status['attopt']['e']=='od') || $attendance_status['e']=='a')
                       {
                          $f_attendance='L';
                          $alternate_flag=1;
                       }
                       else if($attendance_status['e']!='a' && $attendance_status['e']!='h')
                          $f_attendance='P';
                        }
                        else
                        {
                             $f_attendance='L';
                             $alternate_flag=1;
                        }

                        $sql_lp=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM lesson_plan WHERE del=1 AND  course_id='$ref_course_id' AND academic_year='$ref_academic_year' AND current_year='$ref_current_year' AND academic_type='$ref_academic_type' AND subject_id='$ref_subject_id' AND staff_id='$st_id' AND t_date='$cur_date' AND t_period ='$att_period'");
                        $row_lp=mysqli_fetch_array($sql_lp);
                        $lp_type=$row_lp['t_type'];
                        $lp_topic=$row_lp['t_topic'];
                        $lp_assign=$row_lp['t_assign'];
                        $lp_type_list=explode(',',$lp_type);
                        $lp_topic_list=explode(',',$lp_topic);



                    
                        $alternative_staff='
                        <input type="hidden" name="alter_staff['.$counter.']" value="" />';
                        if($f_attendance=='L')
                        {
                             $alternative_staff='<select name="alter_staff['.$counter.']"  class="form-control "   onchange="callChangeBtn('.$counter.')" ><option value="">-- Select --</option>';
                             if($lp_assign=='')
                             $alternative_staff.=$staff_name_str;
                             foreach($staff_name_list as $lp_sid => $lp_sname)
                             {
                                 if($lp_sid==$lp_assign)
                                  $alternative_staff.='<option value="'.$lp_sid.'" selected>'.$lp_sname.'</option>';
                                 else
                                  $alternative_staff.='<option value="'.$lp_sid.'">'.$lp_sname.'</option>';
                             }
                             $alternative_staff.='</select>';
                        }
                        $final_topic_string='';
                        if($lp_topic=='')
                        $final_topic_string=$unit_name_string;
                        else
                        {
                             foreach($unit_name_details as $unit_id => $chapter_details)
                             {
                                  $final_topic_string.='<optgroup label="'.$chapter_details['n'].'">';
                                  foreach($chapter_details['c'] as $chapter_id => $chapter_name)
                                  {
                                      if(in_array($chapter_id, $lp_topic_list)==true)
                                     $final_topic_string.='<option value="'.$chapter_id.'" selected >'.$chapter_name.'</option>';
                                     else
                                    $final_topic_string.='<option value="'.$chapter_id.'" >'.$chapter_name.'</option>';
                                  }
                                     $final_topic_string.='</optgroup>';
                             }
                        }


      $f_type_str='';
                        foreach($s_type_list as $tid => $tname)
                        {
                           
                             $c1='';
                              if(in_array($tid,$lp_type_list)==true)
                              
                                     $f_type_str.='<option value="'.$tid.'" selected="selected" >'.$tname.'</option>';
                             else
                                     $f_type_str.='<option value="'.$tid.'"  >'.$tname.'</option>';
                        }  
                        
                        
 

                        echo '
                        <tr '.($counter%2==1?'bgcolor="#F4F4F4"':'').'>
                        <td height="30" valign="top">'.($counter+1).'
                        <input type="hidden" name="t_date['.$counter.']" value="'.$cur_date.'" />
                        <input type="hidden" name="t_period['.$counter.']" value="'.$att_period.'" />

                        </td>
                        <td valign="top">'.date('d-m-Y',$m).'</td>
                        <td valign="top">'.$f_attendance.'</td>
                        <td valign="top" nowrap>'.$att_period.'</td>
                        <td valign="top" >'.($att_batch_name?$att_batch_name:'-').'</td>
                        <td valign="top">'.$total_attended.' / '.$stu_count.' </td>
                       
                        <td valign="top"><select name="t_type_'.$counter.'[]"  class="form-control mcheck" multiple onchange="callChangeBtn('.$counter.')" '.$c1.' >'.$f_type_str.'</select></td>
                        <td valign="top"><select name="t_topics_'.$counter.'[]"  class="form-control mcheck" multiple onchange="callChangeBtn('.$counter.')" >'.$final_topic_string.'</select></td>
                        <td valign="top">'.$alternative_staff.'</td>
                        <td valign="top"><button type="button" name="Submit" value="Submit" class="btn btn-danger btn-md" id="sbtn_'.$counter.'" onclick="callSave('.$counter.')" style="display:none;"><i class="uil uil-database  me-2"></i> Save</button><span id="box_info_'.$counter.'"></span></td>
                        </tr>';

                        $counter++;


                   }
              }
         }

    }
}


echo '</tbody></table></div>';



?>

       </div>
      </div>

<?PHP } ?>
               </form>
               </div>

                    </div>
                     </section>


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



   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'];?>
   <script>
   $(document).ready(function() {  $('.mcheck').multipleSelect({ filter: true });  });

   function callChangeBtn(id)
  {
       $("#sbtn_"+id).css('display','block');
  }
  function callSave(id){
        dataString = $("#signupForm").serialize();
        $('#box_info_'+id).html('<span class="text-danger">Updating...</span></div>');
        $.ajax({
          type: "POST",
          url: "task_more.php",
          data: dataString+"&rowid="+id,
          success: function(responseText) {
    			var obj = JSON.parse(responseText);
     		if(obj[0]==1){
               $('#box_info_'+id).html('<span class="text-success">Updated</span></div>');
               $("#sbtn_"+id).css('display','none');
               setTimeout(function(){$('#box_info_'+id).fadeOut();}, 8000);
               }
               else
               {
               $('#box_info_'+id).html('<span class="text-danger">Try again...</span></div>');
               setTimeout(function(){$('#box_info_'+id).fadeOut();}, 8000);
               }
          }
     });

  }
   </script>
  </body>
</html>
