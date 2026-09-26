<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
ini_set('max_execution_time', 300);
if($_SERVER['REQUEST_METHOD']=='POST'){
  $from_date_ref=$_POST['from_date'];
  $to_date_ref=$_POST['to_date'];
 $postdata=addslashes(implode(',',$search_subject).' __ '.$report_type.' __ '.$from_date_ref.' __ '.$to_date_ref);
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Generate','Successful',$postdata,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
}
else {
$from_date_ref=date('d-m-Y', strtotime('-1 month +1 day'));
$to_date_ref=date('d-m-Y');
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>
  <style>
  .att_vtext{
    -webkit-transform-origin: 100% 100%;
    -webkit-transform: rotate(270deg);
    -moz-transform: rotate(270deg);
    -o-transform: rotate(270deg);
    width: 5px;
    height: 7px;
    font-size:10px;
  }
  .att_report_span table { background: #FFF;  }
  .progress-striped{ height:25px; margin-bottom: 3px;}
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
    <div class="col-sm-12 student_container2">
      <?PHP
        $search_by_ref=$_POST['search_by'];
        $c1=$c2='';
        if($search_by_ref=='year')
        $c2='checked';
        else
        $c1='checked';
      ?>
      <section class="panel">
      <header class="panel-heading">
      Filter
      </header>
      <div class="panel-body">
<div class="form">
        <div class="form-group ">
        <label  class="control-label col-sm-2">
        Department
        </label>
        <div class="col-sm-2">
          <select name="department_id" id="department_id" class="form-control" >
     <option value="">--Select Department--</option>
     <?PHP
     $ref_department_id='';
     $department_id_ref=$_POST['department_id'];
     $selected_department_name='';
     $current_date=date('Y-m-d');



          $sql_tt=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT GROUP_CONCAT(DISTINCT(department) SEPARATOR ',') FROM basic_subject_tt_tb WHERE del=1 AND department!=''");
          $row_tt=mysqli_fetch_array($sql_tt);
          $roll_no=$row_tt[0];
          if($roll_no)
          {
          $student_regno_list=explode(',',$roll_no);
          $reg_no_tmp=implode("' OR id='",$student_regno_list);
          if(trim(str_replace("' OR id='",'',$reg_no_tmp)))
          $reg_no_str=" AND (id='$reg_no_tmp') ";


          $sql_staff="SELECT * FROM staff_dept_master WHERE del=1  $reg_no_str ORDER BY d_order ASC";
          $result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
          while(($row_staff=mysqli_fetch_array($result_staff))!=false)
          {
                $a_st_id=$row_staff['id'];
                $a_category_name=$row_staff['name'];


                $a_category_name=stripslashes($a_category_name);

                if($department_id_ref==$a_st_id){
                echo '<option value="'.$a_st_id.'" selected>'.$a_category_name.'</option>';
                $ref_department_id=$a_st_id;
                $selected_department_name=$a_category_name;
                }
                else
                echo '<option value="'.$a_st_id.'">'.$a_category_name.'</option>';
          }
          }
         ?>
       </select>
        </div>
      </div>


      <div class="form-group ">
        <label  class="control-label col-sm-2"> Date </label>
        <div class="col-sm-2">
          <input name="from_date" type="text" class="form-control calendar" id="from_date"  value="<?PHP echo $from_date_ref ?>" /></div>
        <div class="col-sm-2">
          <input name="to_date" type="text" class="form-control calendar" id="to_date"  value="<?PHP echo $to_date_ref ?>" />  </div>
      </div>


      <div class="form-group "  >
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-3">
        <button type="submit" name="Submit" value="Generate" class="btn btn-lg btn-danger">Go</button> </div>

        <?PHP
        if($_POST['Submit']=='Generate' && $ref_department_id &&  $from_date_ref && $to_date_ref )
        { ?>
        <div class="col-sm-3">
      <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','')" /></div>
          <?PHP

 
          $att_header=array();
          $att_header[0]='Department Period Completed';
          $att_header[1]=$from_date_ref.' to '.$to_date_ref;
          callPrintHeader($att_header,'1');

        }
        ?>

      </div>


      <?PHP
     if($_POST['Submit']=='Generate' && $ref_department_id &&  $from_date_ref && $to_date_ref )
     {

          ?>
           <div class="form-group ">
                   <div class="col-sm-12" id="att_report_span">
<?PHP
       include_once('staff_attendance.php');


       $from_date_ref=date('Y-m-d',strtotime($from_date_ref));
       $to_date_ref=date('Y-m-d',strtotime($to_date_ref));
       $from_date_str=strtotime($from_date_ref);
       $to_date_str=strtotime($to_date_ref);
       $f_total_array=array();


       $subject_subcat_array=array();
     $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  subject_master WHERE del=1 AND category='Timetable' ORDER BY category_order ASC");
     while(($row_dept=mysqli_fetch_array($result_dept))!=false)
     {
     $r_department_name=$row_dept['category_name'];
     $r_id=$row_dept['id'];
     $r_department_name=stripslashes($r_department_name);
     $subject_subcat_array[$r_id]=$r_department_name;
     }

     $sql_period=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT DISTINCT(course_name), academic_year, academic_type, p_days , period_no, session, from_time, to_time FROM  period_set_up WHERE del!=0 AND period_no!="Break" AND p_combined="0"  AND from_time!="00:00:00" AND to_time!="00:00:00"  ORDER BY  course_name, academic_year, p_days  ASC, period_no+0 ASC');
     $session_ref=array();
     while(($row_period=mysqli_fetch_array($sql_period))!=false)
     {
     $prd_cname=$row_period[0];
     $prd_ayear=$row_period[1];
     $prd_atype=strtolower($row_period[2]);

     $prd_day=$row_period[3];
     $prd_no=$row_period[4];
     $period_session=$row_period[5];
     $from_time=$row_period[6];
     $to_time=$row_period[7];

     $session_ref[$prd_cname][$prd_ayear][$prd_atype]['session'][$prd_day][$prd_no]=$period_session;
     $session_ref[$prd_cname][$prd_ayear][$prd_atype]['from_time'][$prd_day][$prd_no]=$from_time;
     $session_ref[$prd_cname][$prd_ayear][$prd_atype]['to_time'][$prd_day][$prd_no]=$to_time;
     }
      


     $st_id=$ref_staff_id;
     $staff_id=$selected_staff_details[$st_id]['staff_id'];
     $staff_name=$selected_staff_details[$st_id]['name'];
     $att_category=$selected_staff_details[$st_id]['att_category'];
     $late_permission=getLPTime($att_category);
     $attendance_store=array();
     $course_name_store=array();
     $completed_subject==array();

       $sql_time=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.course_id, A.academic_year, A.current_year, A.academic_type,
       A.subject_id, A.staff_id, B.subject_id, B.subject_name, B.subject_category,
       GROUP_CONCAT( A.t_day SEPARATOR ',')  FROM timetable_tb AS A
       INNER JOIN basic_subject_tt_tb AS B ON A.subject_id=B.id
       WHERE A.del=1 AND B.del=1
       AND (B.department='$ref_department_id' OR B.department LIKE '%,$ref_department_id' OR B.department LIKE '$ref_department_id,%' OR B.department LIKE '%,$ref_department_id,%') AND A.from_date!='0000-00-00'
       AND  (
       (A.from_date>='$from_date_ref' AND (A.to_date<='$to_date_ref' OR A.to_date='0000-00-00')) OR
       (A.from_date<='$from_date_ref' AND (A.to_date>='$to_date_ref' OR A.to_date='0000-00-00')) OR (A.from_date<='$from_date_ref' AND A.to_date>='$from_date_ref' AND (A.to_date<='$to_date_ref' OR A.to_date='0000-00-00') ) OR
       (A.from_date>='$from_date_ref' AND A.from_date<='$to_date_ref' AND  A.to_date>='$to_date_ref' ))
        GROUP BY A.subject_id, A.staff_id  ORDER BY B.subject_id ASC");
        
 


        echo '<h4>'.$selected_department_name.'</h4>
        <table border="0" cellpadding="5" cellspacing="0" class="table-bordered" >
        <thead>
        <tr>
        <th height="20" width="50">S.No</th>
        <th width="50" nowrap>Staff ID</th>
        <th width="150" nowrap>Name</th>
        <th width="150" nowrap>Course</th>
        <th width="150">Subject</th>
        <th width="80">Type</th>
        <th width="80">Assigned Period</th>
        <th width="80">Actual Period</th>
        <th width="80">Missed Period</th>
        <th width="150">Reason</th>
        <th width="350">Alternate</th>
        </tr>
        </thead>
        <tbody>
        ';

        $counter=0;
        while(($row_time=mysqli_fetch_array($sql_time))!=false)
       {
           $course_id=$row_time[0];
           $a_year_temp=$row_time[1];
           $current_year=$row_time[2];
           $academic_type=strtolower($row_time[3]);
           $t_sub_id=$row_time[4];
           $t_staff_id=$row_time[5];
           $t_subject_id=$row_time[6];
           $t_subject_name=$row_time[7];
           $t_subject_category=$row_time[8];
           $t_day_tmp=$row_time[9];

           if(sizeof($course_name_store[$course_id])==0)
           {
                $sql_course=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM basic_setup_course_tb WHERE  del=1 AND id="'.$course_id.'"');
                $row_course=mysqli_fetch_array($sql_course);
                $course_name_ref=$row_course['course_name'];
                $degree_name=$row_course['degree_name'];
                $department_name=$row_course['department_name'];
                if(trim($department_name)!='' && trim($department_name)!='-')
                $department_name=' - '.$department_name;
                else
                $department_name='';
                $tmp_course_name=$degree_name.$department_name;
                $course_name_store[$course_id]['course_name']=$course_name_ref;
                $course_name_store[$course_id]['degree_name']=$tmp_course_name;
           }

           $cname=$course_name_store[$course_id]['course_name'];
           $cyear_label=convertNYear($current_year, $cname);
           $degree_name=$cyear_label.'  '.$course_name_store[$course_id]['degree_name'];
           $session_details=$session_ref[$cname][$current_year][$academic_type];
           
           $staff_id_list=explode(',',$t_staff_id);
           $staff_id_tmp=implode("' OR id='",$staff_id_list);
           if(trim(str_replace("' OR id='",'',$staff_id_tmp)) )
           {
                $staff_id_str=" AND (id='$staff_id_tmp') ";

                $sql_staff="SELECT id, staff_id, staff_title, staff_name,  staff_initial, att_category FROM staff_profile_tb  WHERE del=1 AND (releaving_date>='$from_date_ref' OR releaving_date='0000-00-00') $staff_id_str ORDER BY staff_id ASC";

                $result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
                while(($row_staff=mysqli_fetch_array($result_staff))!=false)
                {
                 $st_id=$row_staff['id'];
                 $staff_id=$row_staff['staff_id'];
                 $name_title=$row_staff['staff_title'];
                 $staff_name=$row_staff['staff_name'];
                 $staff_initial=$row_staff['staff_initial'];
                 $att_category=$row_section['att_category'];

                 if(sizeof($attendance_store[$st_id]['category'])==0)
                 {
                 $late_permission=getLPTime($att_category);
                 $attendance_store[$st_id]['category']=$late_permission;
                 }
                 else
                 $late_permission=$attendance_store[$st_id]['category'];

                 $completed_subject[]=$t_sub_id;
                 $t_day_list=explode(',',$t_day_tmp);
                 $cur_date=date('Y-m-d',$from_date_str);
                 $att_date_string='';
                 $final_attendance_status=array();
                 for($m=$from_date_str;$m<=$to_date_str;$m=strtotime(date('Y-m-d',strtotime($cur_date.' +1 day'))))
                 {
                     $cur_date=date('Y-m-d',$m);
                     $day_no=date('d',$m);
                     $t_day=strtolower(date('l',$m));

                     if(in_array($t_day,$t_day_list)==true)
                     {

                          if(sizeof($attendance_store[$st_id][$cur_date])==0)
                          {
                          $attendance_status1=getAttendance($st_id,$staff_id,$cur_date,$late_permission);
                          if(strtolower($attendance_status1['s'])=='h')
                          {
                          $attendance_status1['m']="h";
                          $attendance_status1['e']="h";
                          }
                          $attendance_status=modifiedAttendance($st_id,$staff_id,$cur_date,$late_permission,$attendance_status1,0);
                          $attendance_store[$st_id][$cur_date]=$attendance_status;
                          }
                          else
                          $attendance_status=$attendance_store[$st_id][$cur_date];

                          if($attendance_status['m']!='h' || $attendance_status['e']!='h')
                          {
                               $att_date_string.=" (SELECT '$cur_date', subject_id, period   FROM timetable_tb   WHERE del=1 AND t_day='$t_day' AND course_id='$course_id' AND academic_year='$a_year_temp' AND current_year='$current_year' AND academic_type='$academic_type' AND subject_id='$t_sub_id' AND ( staff_id='$st_id' OR staff_id LIKE '$st_id,%' OR staff_id LIKE '%,$st_id' OR staff_id LIKE '%,$st_id,%') AND from_date!='0000-00-00' AND from_date<='$cur_date' AND (to_date='0000-00-00' OR to_date>='$cur_date' ) ORDER BY period ASC) UNION";
                               $final_attendance_status[$cur_date]=$attendance_status;
                          }

                     }
               }
               if($att_date_string)
               $att_date_string=substr($att_date_string,0,-6);


               $sql_period=mysqli_query($GLOBALS["__CIS_MYSQLI"], $att_date_string);
               $total_period=mysqli_num_rows($sql_period);

               if($total_period>0)
               {
                    $allocated_period=0;
                    $attended_period=0;
                    $not_attended_period=0;
                    $od_period=0;
                    $al_period=0;
                    $ul_period=0;
                    $alternate_staff=array();


                    while(($row_period=mysqli_fetch_array($sql_period))!=false)
                    {
                         $att_date=$row_period[0];
                         $att_sid=$row_period[1];
                         $att_period=$row_period[2];
                         $period_day=strtolower(date('l',strtotime($att_date)));
                         $period_session=$session_details['session'][$period_day][$att_period];
                         $attendance_status=$final_attendance_status[$att_date];
                         
                         
                         $allocated_period++;
                         $alternate_flag=0;
                         if($period_session=='forenoon' )
                         {
                         if($attendance_status['m']=='le' || ($attendance_status['m']=='p' && $attendance_status['attopt']['m']=='od') || $attendance_status['m']=='a')
                         {
                             $m_att_status='le';
                             if($attendance_status['m']=='p' && $attendance_status['attopt']['m']=='od')
                             $od_period++;
                             else if($attendance_status['msrc']=='lr')
                             $al_period++;
                             else if($attendance_status['msrc']=='dr')
                             $ul_period++;
                             else
                             $ul_period++;
                             $not_attended_period++;
                             $alternate_flag=1;
                         }
                         else if($attendance_status['m']!='a' && $attendance_status['m']!='h')
                            $attended_period++;

                        }
                        else if($period_session=='afternoon' )
                        {
                        if($attendance_status['e']=='le' || ($attendance_status['e']=='p' && $attendance_status['attopt']['e']=='od') || $attendance_status['e']=='a')
                        {
                            $e_att_status='le';
                            if($attendance_status['e']=='p' && $attendance_status['attopt']['e']=='od')
                            $od_period++;
                            else if($attendance_status['esrc']=='lr')
                            $al_period++;
                            else if($attendance_status['esrc']=='dr')
                            $ul_period++;
                            else
                            $ul_period++;
                            $not_attended_period++;
                            $alternate_flag=1;
                        }
                        else if($attendance_status['e']!='a' && $attendance_status['e']!='h')
                          $attended_period++;
                       }
                         else
                         {
                              $not_attended_period++;
                              $ul_period++;
                              $alternate_flag=1;
                         }
                         
                       
                         

                         if($alternate_flag==1)
                         {
                              $sql_task=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.staff_id,  A.staff_initial, A.staff_name, A.staff_title FROM staff_profile_tb AS A INNER JOIN att_leave_task AS B ON A.id=B.allocated_to WHERE A.del=1 AND B.del=1 AND B.staff_id='$st_id'
                             AND B.req_date='$att_date' AND B.period='$att_period' ");


                             while(($row_task=mysqli_fetch_array($sql_task))!=false)
                             {
                                $al_sid=$row_task[0];
                                $alternate_staff[$al_sid]['period']++;
                                $alternate_staff[$al_sid]['name']=$al_sid.' | '.$row_task[1].' '.$row_task[2];
                             }
                         }


                    }
                    $al_list_str='';
                    if(sizeof($alternate_staff)>0)
                    {
                         foreach($alternate_staff as $asid => $as_details)
                         $al_list_str.=$as_details['period'].' Period : '.$as_details['name'].'<br>';
                    }


                echo '
                <tr>
                <td height="30" valign="top">'.(++$counter).'</td>
                <td valign="top">'.$staff_id.'</td>
                <td valign="top">'.$staff_initial.' '.$staff_name.'</td>
                <td valign="top">'.$degree_name.'</td>
                <td valign="top">'.$t_subject_name.'</td>
                <td valign="top">'.$subject_subcat_array[$t_subject_category].'</td>
                <td valign="top" class="text-right">'.$allocated_period.'</td>
                <td valign="top" class="text-right">'.$attended_period.'</td>
                <td valign="top" class="text-right">'.$not_attended_period.'</td>
                <td valign="top" nowrap>OD : '.$od_period.' Period<br>
                    AL : '.$al_period.' Period<br>
                    UL : '.$ul_period.' period<br>
                     </td>
                <td valign="top" nowrap>'.$al_list_str.'</td>
                </tr>';
                $f_total_array['total']+=$allocated_period;
                $f_total_array['attend']+=$attended_period;
                $f_total_array['unattend']+=$not_attended_period;
               }

               }
           }

      }
      echo '</tbody>';
      if($counter>0)
      echo '<tfoot>
       <tr>
       <th height="30" valign="top" colspan="6" class="text-right"> Total </th>
       <th valign="top" class="text-right">'.($f_total_array['total']+0).'</th>
       <th valign="top" class="text-right">'.($f_total_array['attend']+0).'</th>
       <th valign="top" class="text-right">'.($f_total_array['unattend']+0).'</th>
       <th valign="top" nowrap> </th>
       <th valign="top" nowrap> </th>
       </tr></tfoot>';

      echo '</table>';

?>
</div>
</div>
<?PHP }
?>

<?PHP


function getStaffPeriod($st_id, $att_date, $subject_id, $course_id, $academic_year, $current_year, $academic_type)
{
  $fresult=array('m' => 0 , 'e' => 0);
  $day=strtolower(date('l',strtotime($att_date)));

  $sql_tsub="SELECT  subject_id, period   FROM timetable_tb   WHERE del=1 AND t_day='$day' AND course_id='$course_id' AND academic_year='$academic_year' AND current_year='$current_year' AND academic_type='$academic_type' AND subject_id='$subject_id' AND ( staff_id='$st_id' OR staff_id LIKE '$st_id,%' OR staff_id LIKE '%,$st_id' OR staff_id LIKE '%,$st_id,%') AND from_date!='0000-00-00' AND from_date<='$att_date' AND (to_date='0000-00-00' OR to_date>='$att_date' ) ORDER BY period ASC";
  echo $sql_tsub.'<br>';
  return;
  $result_tsub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_tsub);
  $trow=mysqli_num_rows($result_tsub);
  if($trow>0){
  while(($row_tt=mysqli_fetch_array($result_tsub))!=false)
  {
    $tt_subject_id=$row_tt[0];
    $tt_period=$row_tt[1];



    $sql_ptype=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.category_name, B.subject_id, B.subject_name FROM subject_master AS A INNER JOIN  basic_subject_tt_tb AS B ON A.id=B.subject_category INNER JOIN basic_setup_subject_tb AS C ON B.rid=C.id  WHERE A.del=1 AND B.del=1 AND B.id="'.$tt_subject_id.'" AND C.del=1 AND C.course_id="'.$tt_course_id.'" AND C.academic_year="'.$tt_academic_year.'" AND C.semester_no="'.$tt_current_year.'" LIMIT 0,1 '));
    $ptype=strtolower(substr($sql_ptype[0],0,2));
    //echo $sql_ptype[0].'-'.$sql_ptype[1].'-'.$sql_ptype[2].', ';
    if($ptype=='')$ptype='le';




    $period_day_string=' AND (p_days="'.$day.'" OR p_days LIKE "'.$day.',%" OR p_days LIKE "%,'.$day.'" OR p_days LIKE "%,'.$day.',%")';
    $sql_period=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT from_time, to_time, session FROM  period_set_up WHERE del!=0 AND period_no="'.$tt_period.'" AND course_name="'.$tt_course.'" AND academic_year="'.$tt_current_year.'" AND academic_type="'.$tt_academic_type.'"  '.$period_day_string.'  ORDER BY  period_no+0 ASC');
    $row_period=mysqli_fetch_array($sql_period);
    $session=$row_period[2];
    if($session=='forenoon')
    {
    $fresult[$ptype]['m']++;
    $fresult['m']++;
    }
    else if($session=='afternoon')
    {
    $fresult[$ptype]['e']++;
    $fresult['e']++;
    }
  }
  }

return $fresult;
}


?>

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
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker']; ?>
   <script>

   $(function(){
     setDatepicker("#from_date","#to_date");
   });



function setDatepicker(frange,trange)
{

$( frange ).datepicker( "remove" );
$( trange ).datepicker( "remove" );

var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
endDate: "'"+trval+"'" });
}
else{
  $(frange ).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0  });
}
if(frval)
{
$(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
startDate: "'"+frval+"'"  , endDate: "<?PHP echo date('d-m-Y') ?>" });
}
else {
  $( trange ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0 , endDate: "<?PHP echo date('d-m-Y') ?>"   });
}


$(frange+", "+trange).change(function(){
var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$( frange ).datepicker( "remove" );
$(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
endDate: "'"+trval+"'" });
}
if(frval)
{
$( trange ).datepicker( "remove" );
$(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
startDate: "'"+frval+"'" , endDate: "<?PHP echo date('d-m-Y') ?>"  });
}
});

}

   </script>
  </body>
</html>
