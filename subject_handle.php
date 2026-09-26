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
        Course
        </label>
        <div class="col-sm-2">
          <select name="course_name" id="course_name" class="form-control" >
     <option value="">--Select Course--</option>
     <?PHP
     $ref_course_id='';
     $ref_academic_year='';
     $ref_current_year='';
     $ref_course_name='';
     $ref_academic_type='';
     $course_list_string='';
     $selected_course_name='';
     $course_name_ref=$_POST['course_name'];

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
      echo '<optgroup label="'.$degree_name.$department_name.' | '.$ac_year.'" />';
      for($i=1;$i<=$course_duration;$i++)
     	{
      $cyear=$i;
      $cyear_label=convertNYear($cyear, $course_name);

      if($course_name_ref==$c_id.'___'.$ac_year.'___'.$cyear)
      {
      $ref_course_id=$c_id;
      $ref_academic_year=$ac_year;
      $ref_course_name=$course_name;
      $ref_current_year=$cyear;
      $ref_academic_type='Regular';

      $selected_course_name=$cyear_label.'  '.$degree_name.$department_name;

      $course_list_string=$ref_course_id.'___'.$ref_academic_year.'___'.$ref_current_year.'___'.$ref_academic_type.'___'.$ref_course_name;
        echo '<option value="'.$c_id.'___'.$ac_year.'___'.$cyear.'" selected="selected">'.$cyear_label.' Year </option>';
      }
      else
      echo '<option value="'.$c_id.'___'.$ac_year.'___'.$cyear.'">'.$cyear_label.' Year </option>';




     	}
      echo '</optgroup>';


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
        if($_POST['Submit']=='Generate' && $course_name_ref &&  $from_date_ref && $to_date_ref )
        { ?>
        <div class="col-sm-3">
      <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','')" /></div>
          <?PHP



          $att_header[0]='Teaching Schedule';
          $att_header[1]=$from_date_ref.' to '.$to_date_ref; 
          callPrintHeader($att_header,'1');

        }
        ?>

      </div>


      <?PHP
     if($_POST['Submit']=='Generate' && $course_name_ref &&  $from_date_ref && $to_date_ref )
     {

          ?>
           <div class="form-group ">
                   <div class="col-sm-12" id="att_report_span">
<?PHP
       include_once('staff_attendance.php');
       $a_year_temp=$ref_academic_year;
       $course_name=$ref_course_name;
       $degree_name=$ref_course_id;
       $current_year=$ref_current_year;
       $academic_type='Regular';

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

     $sql_period=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT DISTINCT(p_days), period_no, session, from_time, to_time FROM  period_set_up WHERE del!=0 AND period_no!="Break" AND p_combined="0"  AND from_time!="00:00:00" AND to_time!="00:00:00" AND course_name="'.$course_name.'" AND academic_year="'.$current_year.'" AND academic_type="'.$academic_type.'" ORDER BY  p_days  ASC, period_no+0 ASC');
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

       $sql_time=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.subject_id, A.staff_id, B.subject_id, B.subject_name, B.subject_category, GROUP_CONCAT( A.t_day SEPARATOR ',')  FROM timetable_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.subject_id=B.id  WHERE A.del=1 AND B.del=1 AND A.course_id='$degree_name' AND A.academic_year='$a_year_temp'
       AND A.current_year='$current_year' AND A.academic_type='$academic_type' AND A.from_date!='0000-00-00' AND (
       (A.from_date>='$from_date_ref' AND (A.to_date<='$to_date_ref' OR A.to_date='0000-00-00')) OR
       (A.from_date<='$from_date_ref' AND (A.to_date>='$to_date_ref' OR A.to_date='0000-00-00')) OR (A.from_date<='$from_date_ref' AND A.to_date>='$from_date_ref' AND (A.to_date<='$to_date_ref' OR A.to_date='0000-00-00') ) OR
       (A.from_date>='$from_date_ref' AND A.from_date<='$to_date_ref' AND  A.to_date>='$to_date_ref' )) GROUP BY A.subject_id, A.staff_id  ORDER BY B.subject_id ASC");


        echo '<h4>'.$selected_course_name.'</h4>
        <table border="0" cellpadding="5" cellspacing="0" class="table-bordered" >
        <thead>
        <tr>
        <th height="20" width="50">S.No</th>
        <th width="60" nowrap>S.ID</th>
        <th width="200">Staff Name</th>
        <th width="150">Subject</th>
        <th width="80">Type</th>
        <th width="80">Scheduled Period(s)</th>
        <th width="80">Actual Period(s)</th>
        <th width="80">Missed Period(s)</th>
        <th width="150">OD/AL/UL Period(s)</th>
        <th width="350">Deputation Staff</th>
        </tr>
        </thead>
        <tbody>
        ';

        $counter=0;
        while(($row_time=mysqli_fetch_array($sql_time))!=false)
       {
           $t_sub_id=$row_time[0];
           $t_staff_id=$row_time[1];
           $t_subject_id=$row_time[2];
           $t_subject_name=$row_time[3];
           $t_subject_category=$row_time[4];
           $t_day_tmp=$row_time[5];

           $t_day_list=explode(',',$t_day_tmp);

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


                 $late_permission=getLPTime($att_category);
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
                          $attendance_status1=getAttendance($st_id,$staff_id,$cur_date,$late_permission);
                          if(strtolower($attendance_status1['s'])=='h')
                          {
                          $attendance_status1['m']="h";
                          $attendance_status1['e']="h";
                          }
                          $attendance_status=modifiedAttendance($st_id,$staff_id,$cur_date,$late_permission,$attendance_status1,0);

                          if($attendance_status['m']!='h' || $attendance_status['e']!='h')
                          {
                               $att_date_string.=" (SELECT '$cur_date', subject_id, period   FROM timetable_tb   WHERE del=1 AND t_day='$t_day' AND course_id='$degree_name' AND academic_year='$a_year_temp' AND current_year='$current_year' AND academic_type='$academic_type' AND subject_id='$t_sub_id' AND ( staff_id='$st_id' OR staff_id LIKE '$st_id,%' OR staff_id LIKE '%,$st_id' OR staff_id LIKE '%,$st_id,%') AND from_date!='0000-00-00' AND from_date<='$cur_date' AND (to_date='0000-00-00' OR to_date>='$cur_date' ) ORDER BY period ASC) UNION";
                               $final_attendance_status[$cur_date]=$attendance_status;
                          }
                          //$att=getStaffPeriod($st_id, $cur_date, $t_sub_id, $degree_name, $a_year_temp, $current_year, $academic_type);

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
                         /*if($staff_id=='10006')
                         {
                              echo '<br>'.$att_date.' : '.$period_day.' : '.$att_period.' : '.$period_session.' : '.$m_att_status.' : '.$e_att_status.' : ';
                              print_r($attendance_status);
                         }*/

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
                <td valign="top">'.$t_subject_name.'</td>
                <td valign="top">'.$subject_subcat_array[$t_subject_category].'</td>
                <td valign="top" class="text-right">'.$allocated_period.'</td>
                <td valign="top" class="text-right">'.$attended_period.'</td>
                <td valign="top" class="text-right">'.$not_attended_period.'</td>
                <td valign="top" nowrap>'.$od_period.' / '.$al_period.' / '.$ul_period.' <br>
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
       <th height="30" valign="top" colspan="5" class="text-right"> Total </th>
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
