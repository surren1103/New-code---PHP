<?PHP 
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
include_once('student_attendance.php');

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
    
    td .event { font-size:26px; line-height:16px; padding: 3px 0px; margin:-15px 0px 0px; text-align:center; }
    
    table.tbl-info td{ padding: 1px 0px !important; margin: 0px; line-height:14px; border: none !important; height:20px; vertical-align: middle !important;}
   
.att-prd{ font-size:12px; color:#666; }
.att-sub{ font-size:14px; color:#666; }
.att-stat{ font-size:18px; color:#111; }

    td .event_name{ font-size:11px; line-height:12px; padding: 3px 0px 0px; margin:0px;  }
    td .day-number{ font-size:18px; line-height:11px;color:#541a1a; padding:  3px 0px; margin:0px; }
    td.calendar-day{ padding:4px 0 0 4px!important; }
    .total_leave td{ font-size:16px; }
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

      //      echo "IDDDD".$u_sid."--".$bs_course_duration."--".$u_course_id;
            
             $internship_flag=0;
             if($bs_course_name=='U.G')
             {
               $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$u_sid' AND current_year='$bs_course_duration' AND course_id='$u_course_id'");
               $row_ac=mysqli_fetch_array($sql_ac);
               $ua_id =$row_ac['id'];
               $ua_current_year=$row_ac['current_year'];
               $ua_academic_type=$row_ac['academic_batch'];
               $ua_academic_year=$row_ac['academic_year'];
               if($ua_current_year)
               {
               $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM basic_subject_batch_tb WHERE course_id="'.$u_course_id.'" AND academic_year="'.$ua_academic_year.'" AND current_year="'.$ua_current_year.'" AND academic_type="'.$ua_academic_type.'" AND ( roll_no="'.$u_register_no.'" OR roll_no LIKE "'.$u_register_no.',%" OR roll_no LIKE "%,'.$u_register_no.'" OR roll_no LIKE "%,'.$u_register_no.',%") AND del=1'));
                $ref_student_batch=$sql_batch[0];
                $ref_academic_year=$ua_academic_year;
                $ref_course_name=$bs_course_name;
                $ref_course_id=$u_course_id;
                $ref_current_year=$ua_current_year;
                $ref_academic_type=$ua_academic_type;
                $ref_student_no=$u_sid;
                $internship_flag=1;

               }

             }


             if($internship_flag==0){  
                 $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
             $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
             $row_c_academic=mysqli_fetch_array($result_c_academic);
             $academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
             $academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
             $academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year']; 
       
       
$temp_acyear=$academic_year_array[$bs_course_name]['regular'];
if($temp_acyear=='2022-2023')  { 
$a_year_temp1=explode('-',$academic_year_array[$bs_course_name]['regular']);
    $a_year_1=$a_year_temp1[0];
    $a_year_2=$a_year_temp1[1];
    $ac_year=($a_year_1+1).'-'.($a_year_2+1);
}
else  
    $ac_year=$academic_year_array[$bs_course_name]['regular'];
                 
             $ac_year_string=" AND academic_year='$ac_year' AND academic_batch='regular' ";
             if($bs_course_name=='U.G'){
               $ac_year_string=" AND ((academic_year='$ac_year' AND academic_batch='regular') OR (academic_year='".$academic_year_array[$bs_course_name]['additional']."' AND academic_batch='additional'))"; 
             }
                 
                 
             $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$u_sid' $ac_year_string AND course_id='$u_course_id' ORDER BY academic_year DESC, academic_batch DESC");
             $row_ac=mysqli_fetch_array($sql_ac);
             $ua_id =$row_ac['id'];
             $ua_current_year=$row_ac['current_year'];
             $ua_academic_type=$row_ac['academic_batch'];
             $ac_year=$row_ac['academic_year'];
                  


             $ref_academic_year=$ac_year;
             $ref_course_name=$bs_course_name;
             $ref_course_id=$u_course_id;
             $ref_current_year=$ua_current_year;
             $ref_academic_type=$ua_academic_type;
             $ref_student_no=$u_sid;
          //   echo "ACY".$ac_year;
//                 /////////// temp for 2023-2024 ////////////
//if($temp_acyear=='2022-2023'){

//}


 // //////end///////

        
             
 //          
             
             if($bs_course_name=='P.G'){
               $internship_flag=1;
             }
             else{

                  $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM basic_subject_batch_tb WHERE course_id="'.$u_course_id.'" AND academic_year="'.$ac_year.'" AND current_year="'.$ua_current_year.'" AND academic_type="'.$ua_academic_type.'" AND ( roll_no="'.$u_register_no.'" OR roll_no LIKE "'.$u_register_no.',%" OR roll_no LIKE "%,'.$u_register_no.'" OR roll_no LIKE "%,'.$u_register_no.',%") AND del=1'));
                  
           //       echo 'SELECT batch_no FROM basic_subject_batch_tb WHERE course_id="'.$u_course_id.'" AND academic_year="'.$ac_year.'" AND current_year="'.$ua_current_year.'" AND academic_type="'.$ua_academic_type.'" AND ( roll_no="'.$u_register_no.'" OR roll_no LIKE "'.$u_register_no.',%" OR roll_no LIKE "%,'.$u_register_no.'" OR roll_no LIKE "%,'.$u_register_no.',%") AND del=1';
                 $ref_student_batch=$sql_batch[0];


                ////////////////////Academic Details////////////////////////
                $sql_btch=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT course_id, academic_year, current_year, academic_type,  batch_no FROM basic_subject_batch_tb WHERE del=1 AND course_id='$ref_course_id' AND academic_year='$ref_academic_year' AND current_year='$ref_current_year' AND academic_type='$ref_academic_type' AND (roll_no='$u_register_no' OR roll_no LIKE '$u_register_no,%' OR roll_no LIKE '%,$u_register_no' OR roll_no LIKE '%,$u_register_no,%') ");
         ///       echo "SELECT course_id, academic_year, current_year, academic_type,  batch_no FROM basic_subject_batch_tb WHERE del=1 AND course_id='$ref_course_id' AND academic_year='$ref_academic_year' AND current_year='$ref_current_year' AND academic_type='$ref_academic_type' AND (roll_no='$u_register_no' OR roll_no LIKE '$u_register_no,%' OR roll_no LIKE '%,$u_register_no' OR roll_no LIKE '%,$u_register_no,%') ";
                $row_btch=mysqli_fetch_array($sql_btch);
                $b_course_id=$row_btch['course_id'];
                $b_academic_year=$row_btch['academic_year'];
                $b_current_year=$row_btch['current_year'];
                $b_academic_type=$row_btch['academic_type'];
                $b_batch_no=$row_btch['batch_no'];

//  if($b_current_year==2)
//  {
//  $b_academic_year='2022-2023';
//  $ref_current_year='1';
//  $b_current_year='1';
//  }
//  elseif($b_current_year=='4')
//  {
//  $b_academic_year='2022-2023';
//  $ref_current_year='3';
//  $b_current_year='3';
//  }
 

// echo "<br>ACY".$ac_year."--".$ref_current_year."--".$b_current_year;


                $reference_input=array();
                ///////////////Period Details//////////////////////////
                $sql_section='SELECT * FROM  period_set_up WHERE course_name="'.$ref_course_name.'" AND  academic_year="'.$b_current_year.'" AND  academic_type="'.$b_academic_type.'" AND from_time!="00:00:00" AND to_time!="00:00:00" AND period_no!="break" AND del!=0';
                $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                while(($row_section=mysqli_fetch_array($result_section))!=false)
                {
                     $period_no=$row_section['period_no'];
                     $from_time=$row_section['from_time'];
                     $to_time=$row_section['to_time'];
                     $prd_days=$row_section['p_days'];
                     $prd_session=$row_section['session'];
                     $reference_input['prd'][$prd_days][$period_no]['f']=$from_time;
                     $reference_input['prd'][$prd_days][$period_no]['t']=$to_time;
                     $reference_input['prd'][$prd_days][$period_no]['s']=$prd_session;
                }

                $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  subject_master WHERE del=1 AND category='Timetable' ORDER BY category_order ASC"); 
                while(($row_dept=mysqli_fetch_array($result_dept))!=false)
                {
                    $r_department_name=$row_dept['category_name'];
                    $r_id=$row_dept['id'];
                    $r_department_name=stripslashes($r_department_name);
                    $subject_subcat_array[$r_id]=substr($r_department_name,0,15);
                    $subject_subcat_array1[$r_id]=strtolower($r_department_name);
                }
      
                //////////////////////Subject Details //////////////////////
 
                  $sql_sub="SELECT DISTINCT(B.id),  B.s_batch, B.room_no, B.subject_category, B.short_subject_name FROM basic_setup_subject_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.id=B.rid WHERE A.del=1 AND A.academic_year='$b_academic_year' AND A.course_id='$b_course_id' AND A.semester_no='$b_current_year' AND B.del=1 $sub_str";
                  $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
               //   echo $sql_sub;
                  $subject_search_str='';
                  $final_subject_name_list=$final_subject_name_alist=$t_sub_cat=array();
                  while(($row_tsection=mysqli_fetch_array($result_sub))!=false)
                  {
                      $t_sid=$row_tsection[0];
                      $t_batch=$row_tsection[1];
                      $t_room_no=$row_tsection[2];
                      
                      $t_sub_cat=$row_tsection[3];
                      $t_sub_sname=$row_tsection[4];
                      
                      $ttt_sub.=$t_sub_cat.',';
                      
                      $final_subject_name_list[$t_sid]=substr($t_sub_sname,0,35)." (".$subject_subcat_array[$t_sub_cat].")";
                      
                      $final_subject_name_alist[$t_sid]=substr($t_sub_sname,0,35);
                      
                      if($reference_input['room'][$t_room_no]=='')
                      $reference_input['room'][$t_room_no]=getClassRoomNo($t_room_no);

                      $reference_input['sub'][$t_sid]=$reference_input['room'][$t_room_no];
                      $reference_input['subcat'][$t_sid]=$subject_subcat_array1[$t_sub_cat];

                      if($t_batch==1)
                      $subject_search_str.=" (subject_id='$t_sid' AND
                      (batch_no='$b_batch_no' OR batch_no LIKE '".$b_batch_no.",%' OR batch_no LIKE '%,".$b_batch_no."' OR batch_no LIKE '%,".$b_batch_no.",%')) OR";
                      else
                      $subject_search_str.=" (subject_id='$t_sid') OR";
                  }
                  if($subject_search_str)
                  $subject_search_str=" AND (".substr($subject_search_str,0,-2).") ";
             }
             }






             ?>
             <div class="col-xs-12">
             <section class="panel">
             <div class="col-xs-12">
             <div class="panel-body">
             <div class="form form-horizontal tasi-form">
             <div class="form-group ">
             <div class="row">
             <div class="col-xs-12 nopadding">
             <div class="col-xs-12" id="request_form" >
              <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
               <h4><?PHP echo $menu_details[0] ?></h4>

             <?PHP
             $req_from_month=$_REQUEST['m'];
             $current_date=date('Y-m-d');
             if($req_from_month=='')
             {
               $req_from_month=date('Y-m').'-01';
             }

             $current_month=date('M Y',strtotime($req_from_month));


             $pre_from_month=date('Y-m-d',strtotime($req_from_month.' -1 month'));
             $next_from_month=date('Y-m-d',strtotime($req_from_month.' +1 month'));
             $pre_month_link="m=".$pre_from_month;
             $next_month_link="m=".$next_from_month;
             $pre_month=date('M Y',strtotime($pre_from_month));
             $next_month=date('M Y',strtotime($next_from_month));

             if(strtotime($pre_month) < strtotime('2016-11-01') )
              $pre_month_link='#';
             if(strtotime($next_from_month) >= strtotime($current_date) )
              $next_month_link='#';



             ?>
             <div class="form-group p-load" id="session_ref">
             <div class="col-xs-3 text-center"> <a href="attendance.php?<?PHP echo $pre_month_link ?>" class="btn btn-default"> &lt; &lt; <?PHP echo $pre_month ?></a>
             </div>
             <div class="col-xs-6 text-center">
             <h4>  <?PHP echo $current_month ?> </h4>

             </div>
             <div class="col-xs-3 text-center">
             <a href="attendance.php?<?PHP echo $next_month_link ?>" class="btn btn-default">  <?PHP echo  $next_month  ?> &gt; &gt;</a>
             </div>
             </div>


             <?PHP

             $attendance_details='';
             if($req_from_month && $internship_flag==1)
             {
                 
               $st_id=$ref_student_no;
               $sql_search="SELECT register_no, student_name,  student_initial,  student_title,  student_gender, course_id FROM student_profile_tb WHERE del=1 AND id='$st_id' AND (releaving_date>DATE(NOW()) OR releaving_date='0000-00-00')";
               $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
               if(mysqli_num_rows($result_search)>0)
               {

               $row_search=mysqli_fetch_array($result_search);
               $staff_id=$row_search[0];
               $staff_name=$row_search[1];
               $staff_initial=$row_search[2];
               $staff_title=$row_search[3];
               $staff_gender=$row_search[4];
               $job_category=$row_search[5];
               $staff_image=$row_search[6];
               $created_dt=$row_search[7];
               $att_category=$row_search[8];
               if($staff_title)$staff_title.='. ';
               $staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));

               $req_to_month=date('Y-m-t',strtotime($req_from_month));

               $att_from_date=strtotime($req_from_month);
               $att_to_date=strtotime($req_to_month);

               $late_permission=getLPTime();
               if($bs_course_name=='P.G'){   
                    $row_btch=array('course_id' => $ref_course_id,
                    'academic_year' => $ref_academic_year,
                    'current_year' => $ref_current_year,
                    'academic_type' => $ref_academic_type );
                }
                else
               $row_btch=getIBatch($staff_id);




               $leave_type_list=array('a' => 'Absent', 'la' => 'Late', 'pe'=>'permission', 'p' =>'Present');
               /* draw table */
               $calendar = '<table cellpadding="0" cellspacing="0" border="0" class="table table-bordered">';

               /* table headings */
              // $headings = array('Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday');
               $calendar.= '<thead><tr class="calendar-row"  bgcolor="#f4f4f4"><th>Sunday</th>
               <th width="14.28%" height="50">Monday</th>
               <th width="14.28%">Tuesday</th>
               <th width="14.28%">Wednesday</th>
               <th width="14.28%">Thursday</th>
               <th width="14.28%">Friday</th>
               <th width="14.28%">Saturday</th>
               </tr></thead><tbody>';

               /* days and weeks vars now ... */
               $present_day = date('w',$att_from_date);
               $days_in_this_week = 1;
               $day_count = 0;


                /* row for week one */
               $calendar.= '<tr class="calendar-row">';

               //space for current day starts
               for($j = 0; $j < $present_day; $j++)
               {
                 $calendar.= '<td class="calendar-day-np" style="height:80px;">&nbsp;</td>';
                 $days_in_this_week=$days_in_this_week+1;
               }

               /* keep going with days.... */
                 $cur_date=date('Y-m-d',$att_from_date);
                 $total_att_array=array();
                 for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($cur_date.' +1 day'))))
                 {
                 $cur_date=date('Y-m-d',$m);
                 $day_no=date('d',$m);
                 if($row_btch['course_id']){
                 //$attendance_status1=getAttendance($st_id,$staff_id,$cur_date,$late_permission);
                 //$attendance_status=modifiedAttendance($st_id,$staff_id,$cur_date,$late_permission,$attendance_status1,0);
                 if($bs_course_name=='P.G')
                     $attendance_status1=getPGAttendance($st_id,$staff_id,$cur_date,$row_btch,$late_permission);
                 else
                     $attendance_status1=getIAttendance($st_id,$staff_id,$cur_date,$row_btch,$late_permission);
                 $attendance_status=modifiedAttendance($st_id,$staff_id,$cur_date,$row_btch,$late_permission,$attendance_status1,0);
               }
               //echo '<br>'.$cur_date.':'.$attendance_status['s'];
                 $abg='';
                 $acmd='';
                 $acmd_tmp='';
                 $att_status='';


                 if(strtotime($cur_date)>strtotime($current_date))
                 $att_status='';
                 else
                 {


                     if($attendance_status['m']=='la')
                     $total_att_array['late']+=1;
                     else if($attendance_status['m']=='pe')
                     $total_att_array['per']+=1;
                     if($attendance_status['m']=='a')
                     $total_att_array['absent']+=0.5;
                     else if($attendance_status['m']=='le')
                     $total_att_array['leave']+=0.5;
                     else if($attendance_status['m']!='h')
                     $total_att_array['present']+=0.5;
                     if($attendance_status['m']!='h')
                     $total_att_array['total']+=0.5;


                     if($attendance_status['e']=='la')
                     $total_att_array['late']+=1;
                     else if($attendance_status['e']=='pe')
                     $total_att_array['per']+=1;
                     if($attendance_status['e']=='a')
                     $total_att_array['absent']+=0.5;
                     else if($attendance_status['e']=='le')
                     $total_att_array['leave']+=0.5;
                     else if($attendance_status['e']!='h')
                     $total_att_array['present']+=0.5;
                     if($attendance_status['e']!='h')
                     $total_att_array['total']+=0.5;


                     $att_status=call_attendance_flag($attendance_status['m'],$attendance_status['e']);
                     if($attendance_status['minfo'])
                     $acmd='<p class="event_name">'.$attendance_status['minfo'].'</p>';
                     $total_att_array['per']+=$attendance_status['pe'];

                     if($att_status=='-' && strtolower($attendance_status['s'])=='h')
                     {
                     $attendance_status['m']="h";
                     $attendance_status['e']="h";
                     if($attendance_status['cmd'])
                     $acmd='<p class="event_name">'.$attendance_status['cmd'].'</p>';
                     else
                     $acmd='<p class="event_name">Weekly Off</p>';
                     }
                 }

                 if($attendance_status['m']=='h' || $attendance_status['e']=='h')
                 $abg=' bgcolor="#b8f7a6" ';


                 $calendar.= '<td class="calendar-day"  style="height:80px;" '.$abg.'><div style="position:relative;height:60px;">';
                   /* add in the day number */
                   $calendar.= '<p class="day-number">'.$day_no.'</p>';

                   $calendar.= '<p class="event">'.strtoupper(strtolower($att_status)).'</p>'.$acmd;

                 $calendar.= '</div></td>';
                 if(($present_day == 6) && ($day_count+1) !=($days_in_month))
              {
                   $calendar.= '</tr>';
                   if(($day_count+1) !=$days_in_month)
                {
                     $calendar.= '<tr class="calendar-row">';
                  }
                   $present_day = -1;
                   $days_in_this_week = 0;
                 }
                 $days_in_this_week++; $present_day++; $day_count++;
               }

               /* finish the rest of the days in the week */
               if($days_in_this_week < 8)
               {
                 for($x = 1; $x <= (8 - $days_in_this_week); $x++)
              {
                   $calendar.= '<td class="calendar-day-np" style="height:80px;">&nbsp;</td>';
                }
             }

               /* final row */
               $calendar.= '</tr>';


               /* end the table */
               $calendar.= '</tbody></table>';


             echo '<table class="table table-bordered total_leave" style="margin:0px;"><tr>
             <td width="18%" height="35" class="text-right">Working Days</td>
             <td width="5%" bgcolor="#f4f4f4" ><strong>'.($total_att_array['total']+0).'</strong></td>
             <td width="10%" class="text-right">Present</td>
             <td width="5%" bgcolor="#f4f4f4" ><strong>'.($total_att_array['present']+0).'</strong></td>
             <td width="8%" class="text-right">Leave</td>
             <td width="5%" bgcolor="#f4f4f4" ><strong>'.($total_att_array['leave']+0).'</strong></td>
             <td width="8%" class="text-right">Absent</td>
             <td width="5%" bgcolor="#f4f4f4" ><strong>'.($total_att_array['absent']+0).'</strong></td>
             <td width="8%" class="text-right">Late</td>
             <td width="5%" bgcolor="#f4f4f4" ><strong>'.($total_att_array['late']+0).'</strong></td>
             <td width="12%" class="text-right">Permission</td>
             <td width="5%" bgcolor="#f4f4f4" ><strong>'.($total_att_array['per']+0).'</strong></td>
             </tr></table>'.$calendar;
             /*
               $att_current_date=date('Y-m-d',$att_from_date);
               for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
               {
                 $att_current_date=date('Y-m-d',$m);
                 $attendance_status=getAttendance($st_id,$staff_id,$att_current_date,$late_permission);
                 $abg='';
                 if(strtolower($attendance_status['s'])=='h')
                 $abg=' bgcolor="#F4F4f4" ';
                 $attendance_details.='<tr '.$abg.'>
                   <td height="35">'.date('d-m-Y l',strtotime($att_current_date)).'</td>
                   <td class="text-center">'.$attendance_status['s'].'</td>
                   </tr>';
               }
               $attendance_details.='</tbody></table>
               </div></div>';*/
               $attendance_details.='
               <p>
               <strong style="font-size:18px;">Note:</strong> &nbsp;  &nbsp;
               <strong style="font-size:18px;">X</strong> &nbsp;Present &nbsp; | &nbsp;  &nbsp;
               <strong style="font-size:18px;">/</strong> &nbsp;Forenoon Present &nbsp; | &nbsp;  &nbsp;
               <strong style="font-size:18px;">\\</strong> &nbsp;Afternoon Present &nbsp; | &nbsp;  &nbsp;
               <strong style="font-size:18px;">FN</strong> &nbsp;Forenoon &nbsp; | &nbsp;  &nbsp;
               <strong style="font-size:18px;">AN</strong> &nbsp;Afternoon &nbsp; | &nbsp;  &nbsp;<br>
               <strong style="font-size:18px;">L</strong> &nbsp;Leave &nbsp; | &nbsp;  &nbsp;
               <strong style="font-size:18px;">A</strong> &nbsp;Absent &nbsp; | &nbsp;  &nbsp;
               <strong style="font-size:18px;">H</strong> &nbsp;Holiday &nbsp; | &nbsp;  &nbsp;
               <strong style="font-size:18px;">Pr</strong> &nbsp;Present &nbsp; | &nbsp;  &nbsp;
               <strong style="font-size:18px;">Ab</strong> &nbsp;Absent &nbsp; | &nbsp;  &nbsp;
               <strong style="font-size:18px;">Le</strong> &nbsp;Leave &nbsp; | &nbsp;  &nbsp;
               <strong style="font-size:18px;">OD</strong> &nbsp;On Duty &nbsp; | &nbsp;  &nbsp;<br>
               <strong style="font-size:18px;">Pe</strong> &nbsp;Permission &nbsp; | &nbsp;  &nbsp;
               <strong style="font-size:18px;">La</strong> &nbsp;Late &nbsp; &nbsp;  &nbsp;
               </p>
               </div>';
               }
             }
             else if($req_from_month && $internship_flag==0)
             {
                 $sql_cat='SELECT * FROM basic_setup_stuatt WHERE id="1" ';
                 $late_permission = mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat));

                $total_att_no_of_days=0;
                $total_att_working_days=0;
                $total_att_present=0;
                $total_att_leave=0; 
                $total_att_absent=0;
                 
                 
               $st_id=$ref_student_no;
               $sql_search="SELECT register_no, student_name,  student_initial,  student_title,  student_gender, course_id FROM student_profile_tb WHERE del=1 AND id='$st_id' AND (releaving_date>DATE(NOW()) OR releaving_date='0000-00-00')";
               $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
               if(mysqli_num_rows($result_search)>0)
               {

               $row_search=mysqli_fetch_array($result_search);
               $staff_id=$row_search[0];
               $staff_name=$row_search[1];
               $staff_initial=$row_search[2];
               $staff_title=$row_search[3];
               $staff_gender=$row_search[4];
               $job_category=$row_search[5];
               $staff_image=$row_search[6];
               $created_dt=$row_search[7];
               $att_category=$row_search[8];
               if($staff_title)$staff_title.='. ';
               $staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));

               $req_to_month=date('Y-m-t',strtotime($req_from_month));

               $att_from_date=strtotime($req_from_month);
               $att_to_date=strtotime($req_to_month);



               $leave_type_list=array('a' => 'Absent', 'la' => 'Late', 'pe'=>'permission', 'p' =>'Present');
               /* draw table */
               $calendar = '<table cellpadding="0" cellspacing="0" border="0" class="table table-bordered">';

               /* table headings */
              // $headings = array('Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday');
               $calendar.= '<thead><tr class="calendar-row"  bgcolor="#f4f4f4"><th>Sunday</th>
               <th width="14.28%" height="50">Monday</th>
               <th width="14.28%">Tuesday</th>
               <th width="14.28%">Wednesday</th>
               <th width="14.28%">Thursday</th>
               <th width="14.28%">Friday</th>
               <th width="14.28%">Saturday</th>
               </tr></thead><tbody>';

               /* days and weeks vars now ... */
               $present_day = date('w',$att_from_date);
               $days_in_this_week = 1;
               $day_count = 0;


                /* row for week one */
               $calendar.= '<tr class="calendar-row">';

               //space for current day starts
               for($j = 0; $j < $present_day; $j++)
               {
                 $calendar.= '<td class="calendar-day-np" style="height:80px;">&nbsp;</td>';
                 $days_in_this_week=$days_in_this_week+1;
               }

               /* keep going with days.... */
                 $cur_date=date('Y-m-d',$att_from_date);
                 $total_att_array=array();
                 for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($cur_date.' +1 day'))))
                 {
                     
                 $cur_date=date('Y-m-d',$m);
                 
                 $day_no=date('d',$m);
                     $att_status=$att_staxxx='';
                     $att_status1='';
                     $abg='';
                     $acmd='';
                       if(strtotime($cur_date)<=strtotime($current_date) && $row_btch['course_id']){
                           
                           
          //      echo $st_id.' & '.$staff_id.' & '.$cur_date.' & '.$row_btch.' & '.$subject_search_str.' & '.$late_permission.' & '.$reference_input.' & '.$ref_course_name.'<br>';
                    $attendance_status=getRAttendance($st_id,$staff_id,$cur_date,$row_btch,$subject_search_str,$late_permission,$reference_input,$ref_course_name);

                    $total_att_no_of_days++;




                    if($attendance_status['a'])   $total_att_absent+=$attendance_status['a'];
                    if($attendance_status['p'])   $total_att_present+=$attendance_status['p']+$attendance_status['le'];
                    if($attendance_status['le'])  $total_att_leave+=$attendance_status['le'];
                    if($attendance_status['t'])   $total_att_working_days+=$attendance_status['t'];
                    $acmd=$attendance_status['i'];




                    
                    $att_status=$attendance_status['s'];
                    
                    $att_staxxx=$attendance_status['s'];
                //    echo '<br>Dt-'.$cur_date.' & '.$att_staxxx;
                //    print_r($attendance_status['sa']);
                    if(strtolower($att_status)=='h' )
                    {
                      $att_status='H';
                      $abg=' bgcolor="#b8f7a6" ';
                    }
                    else if($ref_course_name=='U.G')
                    {
                           $att_status='';
                        if(sizeof($attendance_status['sa'])>0)
                        {
                            ksort($attendance_status['sa']);
                            
                            
                            foreach($attendance_status['sa'] as $prd => $sub_att)
                            { 
                                foreach($sub_att as $subid => $att)
                                {
                                $att_status1.='<tr>
                                <td class="att-prd" nowrap>'.$prd.'. </td>
                                <td class="att-sub" nowrap>'.$final_subject_name_list[$subid].'</td>
                                <td class="att-sub" nowrap> - </td>
                                <td class="att-stat" nowrap>'.strtoupper(strtolower($att))."</td></tr>";
                                }
                                
                            }
                            if($att_status1)
                            { 
                                $att_status1='<table cellpadding="0" cellspacing="0" class="tbl-info">'.$att_status1.'</table>';
                            }
                           
                        }
                    }
                     
               }
                  
              

           


                 $calendar.= '<td class="calendar-day"  height="80" '.$abg.'><div style="position:relative;min-height:60px;">';
                   /* add in the day number */
                   $calendar.= '<p class="day-number">'.$day_no.'</p>';

                   $calendar.= ($att_status?'<p class="event">'.strtoupper(strtolower($att_status)).'</p>':'').$att_status1.$acmd;

                 $calendar.= '</div></td>';
                 if(($present_day == 6) && ($day_count+1) !=($days_in_month))
              {
                   $calendar.= '</tr>';
                   if(($day_count+1) !=$days_in_month)
                {
                     $calendar.= '<tr class="calendar-row">';
                  }
                   $present_day = -1;
                   $days_in_this_week = 0;
                 }
                 $days_in_this_week++; $present_day++; $day_count++;
               }

               /* finish the rest of the days in the week */
               if($days_in_this_week < 8)
               {
                 for($x = 1; $x <= (8 - $days_in_this_week); $x++)
              {
                   $calendar.= '<td class="calendar-day-np" style="height:80px;">&nbsp;</td>';
                }
             }

               /* final row */
               $calendar.= '</tr>';


               /* end the table */
               $calendar.= '</tbody></table>';


             echo '<table class="table table-bordered total_leave" style="margin:0px;"><tr>
             <td width="18%" height="35" class="text-right">'.($ref_course_name=='U.G'?'Total Period':'Working Days').'</td>
             <td width="5%" bgcolor="#f4f4f4" ><strong>'.($total_att_working_days+0).'</strong></td>
             <td width="10%" class="text-right">Present</td>
             <td width="5%" bgcolor="#f4f4f4" ><strong>'.($total_att_present+0).'</strong></td>
             <td width="8%" class="text-right">Leave</td>
             <td width="5%" bgcolor="#f4f4f4" ><strong>'.($total_att_leave+0).'</strong></td>
             <td width="8%" class="text-right">Absent</td>
             <td width="5%" bgcolor="#f4f4f4" ><strong>'.($total_att_absent+0).'</strong></td>
             <td width="8%" class="text-right"> </td>
             <td width="5%" bgcolor="#f4f4f4" ><strong> </strong></td>
             <td width="12%" class="text-right"> </td>
             <td width="5%" bgcolor="#f4f4f4" ><strong> </strong></td>
             </tr></table>'.$calendar;
             /*
               $att_current_date=date('Y-m-d',$att_from_date);
               for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
               {
                 $att_current_date=date('Y-m-d',$m);
                 $attendance_status=getAttendance($st_id,$staff_id,$att_current_date,$late_permission);
                 $abg='';
                 if(strtolower($attendance_status['s'])=='h')
                 $abg=' bgcolor="#F4F4f4" ';
                 $attendance_details.='<tr '.$abg.'>
                   <td height="35">'.date('d-m-Y l',strtotime($att_current_date)).'</td>
                   <td class="text-center">'.$attendance_status['s'].'</td>
                   </tr>';
               }
               $attendance_details.='</tbody></table>
               </div></div>';*/
               
             
             $attendance_details.='<div class="row"><div class="col-sm-12">';
               
              $sql_catsub="SELECT DISTINCT(B.subject_category) FROM basic_setup_subject_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.id=B.rid WHERE A.del=1 AND A.academic_year='$b_academic_year' AND A.course_id='$b_course_id' AND A.semester_no='$b_current_year' AND B.del=1 $sub_str";
                  $result_catsub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_catsub);
              
              
                  while(($row_catts=mysqli_fetch_array($result_catsub))!=false)
                  {     
                        $x_cat=$row_catts[0];
             
                    $attendance_details.='<div class="col-sm-4"><table class="table table-bordered total_leave" style="margin:0px;">';
                    $attendance_details.='<tr><th colspan="3">'.$subject_subcat_array[$x_cat].'</th></tr><tr><th >Subject</th><th>Total Periods</th><th>Percentage</th></tr>';
              
                   $sql_sub="SELECT DISTINCT(B.id),  B.s_batch, B.room_no, B.subject_category, B.short_subject_name FROM basic_setup_subject_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.id=B.rid WHERE A.del=1 AND A.academic_year='$b_academic_year' AND A.course_id='$b_course_id' AND B.subject_category='$x_cat' AND A.semester_no='$b_current_year' AND B.del=1 $sub_str";
                  $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
              
            //    echo $sql_sub.'<br>';
                  $final_subject_name_list=$final_subject_name_alist=$t_sub_cat=array();
                  while(($row_tsection=mysqli_fetch_array($result_sub))!=false)
                  {
                      $t_sid=$row_tsection[0];
                      $t_batch=$row_tsection[1];
                      $t_room_no=$row_tsection[2];
                      
                      $t_sub_cat=$row_tsection[3];
                      $t_sub_sname=$row_tsection[4];
                      
                      
                       $temp_sub_list='';
                           $sql_tsub="SELECT DISTINCT(subject_id), from_date, to_date,period FROM timetable_tb WHERE del=1 AND course_id='$b_course_id' AND academic_year='$b_academic_year' AND current_year='$b_current_year' AND academic_type='Regular' AND subject_id='$t_sid' AND to_date<='$current_date' ORDER BY id ASC";
//echo $sql_tsub.'<br>';
                           $result_tsub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_tsub);
                           $scount=0;$totalttt='';
                           
                           $total_att_present=0;
             //   $total_att_leave=0; 
                $total_att_absent=0;
                           while(($row_tt=mysqli_fetch_array($result_tsub))!=false)
                           {
                             $tt_subject_id=$row_tt['subject_id'];
                             $tt_sub_combine=$tt_subject_id;
                             $tt_from_date=$row_tt['from_date'];
                             $tt_to_date=$row_tt['to_date'];
                             $tt_period=$row_tt['period'];


                      if($t_batch==1)
                      $sub_search_str="AND subject_id='$t_sid' AND (batch_no='$b_batch_no' OR batch_no LIKE '".$b_batch_no.",%' OR batch_no LIKE '%,".$b_batch_no."' OR batch_no LIKE '%,".$b_batch_no.",%')";
                      else
                      $sub_search_str="AND (subject_id='$t_sid') ";

                      /*       if($tt_from_date && $tt_from_date!='0000-00-00')
                             $tt_from_date=date('d-m-Y',strtotime($tt_from_date));
                             else
                             $tt_from_date='';

                             if($tt_to_date && $tt_to_date!='0000-00-00')
                             $tt_to_date=date('d-m-Y',strtotime($tt_to_date));
                             else
                             $tt_to_date=''; */
$cur_date=$tt_from_date;




  
                 
 
                       if(strtotime($cur_date)<=strtotime($current_date) && $row_btch['course_id']){
           //       echo "TESTTTT--".$scount." - ".$b_batch_no." - ".$tt_period." & ".$tt_subject_id." & ".$cur_date." & ".$current_date."<br>";
        
                           
         ///       echo $st_id.' & '.$staff_id.' & '.$cur_date.' & '.$row_btch.' & '.$sub_search_str.' & '.$late_permission.' & '.$reference_input.' & '.$ref_course_name.'<br>';
                    $attn_period_status=getRAttendance($st_id,$staff_id,$cur_date,$row_btch,$sub_search_str,$late_permission,$reference_input,$ref_course_name);

                    $total_att_no_of_days++;

                    if($attn_period_status['a'] || $attn_period_status['p'] || $attn_period_status['le'])
                    $totalttt+=1;  

                    if($attn_period_status['a'])   $total_att_absent+=$attn_period_status['a'];
                    if($attn_period_status['p'])   $total_att_present+=$attn_period_status['p']+$attn_period_status['le'];
                    if($attn_period_status['le'])  $total_att_leave+=$attn_period_status['le'];
                    if($attn_period_status['t'])   $total_att_working_days+=$attn_period_status['t'];
                    $acmd=$attn_period_status['i'];

 


                    
         /*           $att_status=$attendance_status['s'];
                    
                    $att_staxxx=$attendance_status['s'];
                //    echo '<br>Dt-'.$cur_date.' & '.$att_staxxx;
                //    print_r($attendance_status['sa']);
                    if(strtolower($att_status)=='h' )
                    {
                      $att_status='H';
                      $abg=' bgcolor="#b8f7a6" ';
                    }
                    else if($ref_course_name=='U.G')
                    {
                           $att_status='';
                        if(sizeof($attendance_status['sa'])>0)
                        {
                            ksort($attendance_status['sa']);
                            
                            
                            foreach($attendance_status['sa'] as $prd => $sub_att)
                            { 
                                foreach($sub_att as $subid => $att)
                                {
                                $att_status1.='<tr>
                                <td class="att-prd" nowrap>'.$prd.'. </td>
                                <td class="att-sub" nowrap>'.$final_subject_name_list[$subid].'</td>
                                <td class="att-sub" nowrap> - </td>
                                <td class="att-stat" nowrap>'.strtoupper(strtolower($att))."</td></tr>";
                                }
                                
                            }
                            if($att_status1)
                            { 
                                $att_status1='<table cellpadding="0" cellspacing="0" class="tbl-info">'.$att_status1.'</table>';
                            }
                           
                        }
                    }  */
                     
               }




                         $scount++;
                           }
                           
                           $totalttt=$total_att_present+$total_att_absent;
                           
                $percentage='';
                if($totalttt)
                $percentage=round($total_att_present/$totalttt*100).'%';
                
                $attendance_details.='<tr><td>'.substr($t_sub_sname,0,35).'</td><td><label style="text-align: right;width: 20%;">'.$totalttt.'</label><label style="font-size: 10px;text-align: right;width: 80%;">'.($total_att_present?$total_att_present.' Pre':'').' '.($total_att_absent?' & '.$total_att_absent.' Ab':'').'<label></td><td style="text-align: right;">'.$percentage.'</td></tr>';
                   }
             
             $attendance_details.='</tr></table></div>';
              }
                        
                   
              
              
               $attendance_details.='</div></div><br><br>';
               
               
               
               
               $attendance_details.='
               <p>
               <strong style="font-size:18px;">Note:</strong> &nbsp;  &nbsp;
               <strong style="font-size:18px;">X</strong> &nbsp;Present &nbsp; | &nbsp;  &nbsp;
               <strong style="font-size:18px;">/</strong> &nbsp;Forenoon Present &nbsp; | &nbsp;  &nbsp;
               <strong style="font-size:18px;">\\</strong> &nbsp;Afternoon Present &nbsp; | &nbsp;  &nbsp;
               <strong style="font-size:18px;">FN</strong> &nbsp;Forenoon &nbsp; | &nbsp;  &nbsp;
               <strong style="font-size:18px;">AN</strong> &nbsp;Afternoon &nbsp; | &nbsp;  &nbsp;<br>
               <strong style="font-size:18px;">L</strong> &nbsp;Leave &nbsp; | &nbsp;  &nbsp;
               <strong style="font-size:18px;">A</strong> &nbsp;Absent &nbsp; | &nbsp;  &nbsp;
               <strong style="font-size:18px;">H</strong> &nbsp;Holiday &nbsp; | &nbsp;  &nbsp;
               <strong style="font-size:18px;">Pr</strong> &nbsp;Present &nbsp; | &nbsp;  &nbsp;
               <strong style="font-size:18px;">Ab</strong> &nbsp;Absent &nbsp; | &nbsp;  &nbsp;
               <strong style="font-size:18px;">Le</strong> &nbsp;Leave &nbsp; | &nbsp;  &nbsp;
               <strong style="font-size:18px;">OD</strong> &nbsp;On Duty &nbsp; | &nbsp;  &nbsp;<br>
               <strong style="font-size:18px;">Pe</strong> &nbsp;Permission &nbsp; | &nbsp;  &nbsp;
               <strong style="font-size:18px;">La</strong> &nbsp;Late &nbsp; &nbsp;  &nbsp;
               </p>
               </div>';
               }

             }
             echo $attendance_details;



             ?>



             <div class="col-xs-12" id="req_emsg"></div>
             </form>
              </div>




             </div>

             </div>
             </div>
             </div>
             <?PHP  echo $report ?>
             </div></div>
                   </section>
             </div>

           </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>



   <?PHP 

     echo $basic_js_details_array['basic'];?>

  </body>
</html>