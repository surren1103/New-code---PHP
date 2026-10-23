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

include_once('staff_attendance.php');
$sql_search="SELECT * FROM staff_profile_tb WHERE del=1 AND staff_id='$a_username' ";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
$row_search=mysqli_fetch_array($result_search);
$st_id=$row_search['id'];
$att_category=$row_search['att_category'];
$late_permission=getLPTime($att_category);
$current_date=date('Y-m-d');
if($late_permission['payroll_start']=='')
$late_permission['payroll_start']='01';
$current_day=date('d');
if($late_permission['payroll_start']==1)
{
 $cl_month=date('Y-m',strtotime($current_date)).'-'.$late_permission['payroll_start'];
 $cl_month=date('Y-m-d',strtotime($cl_month));
 $cl_month_last=date('Y-m-t',strtotime($cl_month));
}
else if($current_day>=$late_permission['payroll_start'])
{
$cl_month=date('Y-m',strtotime($current_date)).'-'.$late_permission['payroll_start'];
$cl_month=date('Y-m-d',strtotime($cl_month));
$cl_month_last=date('Y-m-d',strtotime($cl_month." +1 month -1 day"));
}
else {
$cl_month=date('Y-m',strtotime($current_date." -1 month")).'-'.$late_permission['payroll_start'];
$cl_month=date('Y-m-d',strtotime($cl_month));
$cl_month_last=date('Y-m-d',strtotime($cl_month." +1 month -1 day"));
}

$schedule_type=$late_permission['o']['day_type'];
$schedule_working_day=$late_permission['o']['day_count'];
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
		<?PHP   echo $basic_style_details_array['basic']; ?>

    <style>
        td .event { font-size:26px; line-height:16px; padding: 3px 0px; margin:-15px 0px 0px; text-align:center; }
        td .event_name{ font-size:11px; line-height:12px; padding: 3px 0px 0px; margin:0px;  }
        td .day-number{ font-size:12px; line-height:12px;color:#999; padding:  3px 0px; margin:0px; }
        td.calendar-day{ padding:0px!important; }
        .total_leave td{ font-size:16px; }
        .sday{ display:none; }
        .sday_label{ 
        width:100%;
        -webkit-touch-callout: none; 
        -webkit-user-select: none; 
        -khtml-user-select: none; 
        -moz-user-select: none; 
        -ms-user-select: none; 
        user-select: none;
        padding: 4px;
        margin:0px;
        }
        td .event.schedule{ display: none; color:darkgreen; padding-top: 15px;}
        .sday:checked + label { background:#B1F6AF; }
        .sday:checked + label .schedule{ display:block; }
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
           <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" onSubmit="return validate_form(this);">
           <div class="card-body row">
             <?PHP
                 $req_from_month=$_REQUEST['m1'];
                 $req_to_month=$_REQUEST['m2'];
                 if($req_from_month=='' || $req_to_month=='')
                 {
                   $req_from_month=$cl_month;
                   $req_to_month=$cl_month_last;

                 }

                if($late_permission['payroll_start']==1)
          $current_month=date('M Y',strtotime($req_from_month));
          else if(date('m',strtotime($req_from_month))==12)
          $current_month=date('M Y',strtotime($req_from_month)).' - '.date('M Y',strtotime($req_to_month));
          else
          $current_month=date('M',strtotime($req_from_month)).' - '.date('M Y',strtotime($req_to_month));


          $pre_from_month=date('Y-m-d',strtotime($req_from_month.' -1 month'));
          $pre_to_month=date('Y-m-d',strtotime($req_to_month.' -1 month'));
          $next_from_month=date('Y-m-d',strtotime($req_from_month.' +1 month'));
          $next_to_month=date('Y-m-d',strtotime($req_to_month.' +1 month'));

          if($late_permission['payroll_start']==1)
          {
               $pre_to_month=date('Y-m-d',strtotime($req_from_month.' -1 month'));
               $pre_to_month=date('Y-m-t',strtotime($pre_to_month));

               $pre_month=date('M Y',strtotime($pre_from_month));
          }
          else if(date('m',strtotime($pre_from_month))==12)
          $pre_month=date('M Y',strtotime($pre_from_month)).' - '.date('M Y',strtotime($pre_to_month));
          else
          $pre_month=date('M',strtotime($pre_from_month)).' - '.date('M Y',strtotime($pre_to_month));




          if($late_permission['payroll_start']==1)
          {
               $next_to_month=date('Y-m-d',strtotime($req_from_month.' +1 month'));
               $next_to_month=date('Y-m-t',strtotime($next_to_month));

               $next_month=date('M Y',strtotime($next_from_month));
          }
          else if(date('m',strtotime($next_from_month))==12)
          $next_month=date('M Y',strtotime($next_from_month)).' - '.date('M Y',strtotime($next_to_month));
          else
          $next_month=date('M',strtotime($next_from_month)).' - '.date('M Y',strtotime($next_to_month));

          $pre_month_link="m1=".$pre_from_month."&m2=".$pre_to_month;
          $next_month_link="m1=".$next_from_month."&m2=".$next_to_month;

          if(strtotime($next_from_month) >= strtotime($current_date.'+1 month') )
          {
           $next_month_link='#';
          }

 $calendar= '<div class="col-xl-9">
    <div class="card card-h-100">
                                            <div class="card-body">
          <div id="calendar" class="fc fc-media-screen fc-direction-ltr fc-theme-bootstrap fc-liquid-hack ">
    <div class="fc-header-toolbar fc-toolbar fc-toolbar-ltr mb-3 mt-3" id="session_ref">
       <div class="fc-toolbar-chunk" style="float:right;"><div class="btn-group"><a href="att_report.php?'.$pre_month_link.'" style="color:#fff;"><button class="fc-prev-button btn btn-primary" type="button" aria-label="prev"><span class="fa fa-chevron-left"></span></button></a><a href="att_report.php?'.$next_month_link.'" style="color:#fff;"><button class="fc-next-button btn btn-primary" type="button" aria-label="next"><span class="fa fa-chevron-right"></span></button></a></div><button class="fc-today-button btn btn-primary" type="button" disabled=""><a href="att_report.php" style="color:#fff;" >today</a></button></div>
         <div class="fc-toolbar-chunk"><h2 class="fc-toolbar-title" 
   style="text-align: center;">'.$current_month.' </h2></div>
      <div class="fc-toolbar-chunk"><h2 class="fc-toolbar-title"> </h2></div>
      </div>';

             ?>

             <!--<div class="row">-->
             <!--<div class="col-xs-3 text-center"> <a href="att_schedule?<PHP echo $pre_month_link ?>" class="btn btn-default"> &lt; &lt; <PHP echo $pre_month ?></a>-->
             <!--</div>-->
             <!--  <div class="col-xs-6 text-center">-->
             <!--  <h4>  <PHP echo $current_month ?> </h4>-->

             <!--  </div>-->
             <!--    <div class="col-xs-3 text-center">-->
             <!--  <a href="att_schedule?<PHP echo $next_month_link ?>" class="btn btn-default">  <PHP echo  $next_month  ?> &gt; &gt;</a>-->
             <!--</div>-->
             <!--</div>-->

             <?PHP
             $attendance_details='';
               if($req_from_month && $req_to_month)
               {
                   if($_SERVER['REQUEST_METHOD']=='POST')
                    {
                    // Leave & Permission Lock: a working-day change that touches a locked payroll period (or whose lock / period cannot be verified) is refused
                    $plock_sched=array('ok'=>true);
                    if($_POST['Submit']=='Save' && $schedule_type==1)
                    {
                         require_once(dirname(__FILE__) . '/../leave_lock_lib.php');
                         $plock_sched=cis_plock_guard_schedule($GLOBALS["__CIS_MYSQLI"],$st_id);
                         if(!$plock_sched['ok'])
                         {
                              $attendance_details=cis_plock_alert($plock_sched['message']);
                              cis_plock_log_blocked('working days schedule',$plock_sched);
                         }
                    }
                    if($_POST['Submit']=='Save' && $schedule_type==1 && $plock_sched['ok'])
                    { 
                        $sch_from_date=date('Y-m-d',$_POST['sch_from_date']);
                        $sch_to_date=date('Y-m-d',$_POST['sch_to_date']);
                        $workingday=$_POST['workingday'];  
                      
                        if($st_id && $sch_from_date && $sch_to_date && $sch_from_date==$req_from_month && $sch_to_date==$sch_to_date){
                            mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE staff_att_working SET
                                        del= "0",
                                        updated_dt= "'.$a_user_dt.'",
                                        updated_ip= "'.$a_user_ip.'",
                                        updated_by= "'.$st_id.'"
                                        where staff_id = "'.$st_id.'" AND att_date>="'.$sch_from_date.'" AND att_date<="'.$sch_to_date.'" AND del=1 ');
                            $fatt_str=strtotime($sch_from_date);
                            $tatt_str=strtotime($sch_to_date);
                            for($i=0;$i<sizeof($workingday);$i++){
                                $att_dt=$workingday[$i];
                                if($fatt_str<=$fatt_str && $tatt_str>=$tatt_str){
                                    $att_dt=date('Y-m-d',$att_dt);
                                    $sql_check=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM staff_att_working WHERE del=0 AND att_date='$att_dt' AND staff_id='$st_id' LIMIT 0,1"));
                                    if($sql_check['id']){
                                        mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE staff_att_working SET
                                        del= "1", 
                                        updated_dt= "'.$a_user_dt.'",
                                        updated_ip= "'.$a_user_ip.'",
                                        updated_by= "'.$st_id.'"
                                        where id="'.$sql_check['id'].'" ');
                                    }
                                    else{
                                        mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO staff_att_working(staff_id, att_date,  updated_dt, updated_ip, updated_by) VALUES( '$st_id', '$att_dt',  '$a_user_dt', '$a_user_ip', '$st_id')");
                                    } 
                                }
                            }
                        }
                    }
                    } 
              
              
                 $sql_search="SELECT staff_id, staff_name, staff_initial, staff_title, staff_gender, job_category   FROM staff_profile_tb WHERE del=1 AND id='$st_id' AND ( releaving_date>DATE(NOW()) OR releaving_date='0000-00-00')  ";
                 $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
                 if(mysqli_num_rows($result_search)>0)
                 {
                   /* $attendance_details='<div class="form-group" >
                    <div class="col-xs-6">
                     <table border="0" cellpadding="0" cellspacing="0" class="table table-bordered"  >
                     <thead>
                     <tr>
                     <th height="40" width="200">Day</th>
                     <th width="30">Attendance</th>
                     </tr>
                     </thead>
                     <tbody>'; */

                 $row_search=mysqli_fetch_array($result_search);
                 $staff_id=$row_search[0];
                 $staff_name=$row_search[1];
                 $staff_initial=$row_search[2];
                 $staff_title=$row_search[3];
                 $staff_gender=$row_search[4];
                 $job_category=$row_search[5];
                 $att_category=$row_search[8];
                 if($staff_title)$staff_title.='. ';
                 $staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));

                 $att_from_date=strtotime($req_from_month);
                 $att_to_date=strtotime($req_to_month); 
                 $total_holiday=0;
                
                 $sql_att=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT att_date FROM staff_att_working WHERE del=1 AND att_date>='$req_from_month' AND att_date<='$req_to_month' AND staff_id='$st_id' "); 
                 $scheduled_dt=array();
                 while(($row_att=mysqli_fetch_array($sql_att))!=false){
                    $scheduled_dt[]=strtotime($row_att[0]);   
                 }
 
                      /* draw table */
            $calendar .= '
            <div class="fc-view-harness fc-view-harness-active" style="height: 684.444px;">
<div class="fc-daygrid fc-dayGridMonth-view fc-view table-responsive">
          <table class="fc-scrollgrid table-bordered fc-scrollgrid-liquid" style="
    width: 100%;
>';

                 /* table headings */
                // $headings = array('Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday');
                 $calendar.= '<tbody><tr class="fc-scrollgrid-section fc-scrollgrid-section-header "><td><div class="fc-scroller-harness"><div class="fc-scroller" style="overflow: hidden;"><table class="fc-col-header " style="width: 100%;"><colgroup></colgroup><tbody>
            
            <thead><tr class="calendar-row"  bgcolor="#f4f4f4"><th class="fc-col-header-cell fc-day fc-day-sun"><div class="fc-scrollgrid-sync-inner"><a class="fc-col-header-cell-cushion ">Sun</a></div></th><th class="fc-col-header-cell fc-day fc-day-mon"><div class="fc-scrollgrid-sync-inner"><a class="fc-col-header-cell-cushion ">Mon</a></div></th><th class="fc-col-header-cell fc-day fc-day-tue"><div class="fc-scrollgrid-sync-inner"><a class="fc-col-header-cell-cushion ">Tue</a></div></th><th class="fc-col-header-cell fc-day fc-day-wed"><div class="fc-scrollgrid-sync-inner"><a class="fc-col-header-cell-cushion ">Wed</a></div></th><th class="fc-col-header-cell fc-day fc-day-thu"><div class="fc-scrollgrid-sync-inner"><a class="fc-col-header-cell-cushion ">Thu</a></div></th><th class="fc-col-header-cell fc-day fc-day-fri"><div class="fc-scrollgrid-sync-inner"><a class="fc-col-header-cell-cushion ">Fri</a></div></th><th class="fc-col-header-cell fc-day fc-day-sat"><div class="fc-scrollgrid-sync-inner"><a class="fc-col-header-cell-cushion ">Sat</a></div></th>
            </tr></thead></tbody></table></div></td></tr>
            <tr class="fc-scrollgrid-section fc-scrollgrid-section-body  fc-scrollgrid-section-liquid"><td><div class="fc-scroller-harness fc-scroller-harness-liquid"><div class="fc-scroller fc-scroller-liquid-absolute" style="overflow: hidden auto;"><div class="fc-daygrid-body fc-daygrid-body-unbalanced " style="width: 922px;"><table class="fc-scrollgrid-sync-table" style="width: 922px; height: 644px;"><colgroup></colgroup><tbody>';

                 /* days and weeks vars now ... */
                 $present_day = date('w',$att_from_date);
                 $days_in_this_week = 1;
                 $day_count = 0;


                  /* row for week one */
                 $calendar.= '<tr class="calendar-row">';

                 //space for current day starts
                 for($j = 0; $j < $present_day; $j++)
                 {
                   $calendar.= '<td class="calendar-day-np" style="height:60px;" bgcolor="#EEEEEE">&nbsp;</td>';
                   $days_in_this_week=$days_in_this_week+1;
                 }

                 /* keep going with days.... */
                   $cur_date=date('Y-m-d',$att_from_date);
              $total_att_array=array();
              $wdays=0;
              for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($cur_date.' +1 day'))))
              {
                    $cur_date=date('Y-m-d',$m);
                    $day_no=date('d',$m);
                    $row_academic_aca=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT academic_events FROM calendar_tb where  academic_date='$cur_date' AND del=1"));
                    $academic_events =$row_academic_aca['academic_events'];
                    $academic_events=strtolower(substr($academic_events,0,7));
                    $abg='';
                    $acmd='';
                    $att_status='';
                    $att_status1='';
                    if($academic_events && $academic_events!='holiday'){
                       if($schedule_type==1){ 
                        $ckd='';
                       if(in_array($m,$scheduled_dt)==true) $ckd=' checked ';
                       
                      /* $dchk='';
                       if($cur_date<date('Y-m-d')) $dchk= "disabled";
                       '.$dchk.'
                       
                       */
                     
                      
                       $att_status1='<input type="checkbox" id="wd_'.$day_no.'" name="workingday[]" value="'.$m.'" class="sday" onclick="callTotalDay(\'wd_'.$day_no.'\')" '.$ckd.'   />';
                       $att_status='<p class="event schedule">S</p>';
                       }
                        else{
                         $att_status='<p class="event">W</p>'; 
                         $wdays++;  
                        }
                    }
                    else{
                        $att_status='<p class="event">H</p>';
                        $abg=' bgcolor="#F8BBCA" ';
                        $total_holiday++;
                    }  
                    $calendar.= '<td class="calendar-day"  style="height:60px;" '.$abg.'>
                    '.$att_status1.'<label for="wd_'.$day_no.'" class="sday_label">
                    <div style="position:relative;height:60px;">'; 
                    $calendar.= '<p class="day-number">'.$day_no.'</p>'.$att_status;
                  

                    $calendar.= '</div></label></td>';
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
                    $calendar.= '<td class="calendar-day-np" style="height:60px;" bgcolor="#EEEEEE">&nbsp;</td>';
                  }
               }

                 /* final row */
                 $calendar.= '</tr>';


                 /* end the table */
            $calendar.= '</tbody></table></div></div></div></td></tr></tbody></table></div>   </div>   </div>
                     </div>
 </div><!-- cardbody -->
</div>';


echo $calendar.'
<div class="col-xl-3">
 <div class="card card-h-70">
                                            <div class="card-body">
                                              <div id="external-events">
                                                  
                                         <div class="external-event fc-event bg-success" data-class="bg-success">
                                                    <div class="external-event fc-event bg-info" data-class="bg-info">
                                                        <i class="mdi mdi-checkbox-blank-circle font-size-11 me-2"></i>Working Days: <strong>'.(($schedule_type==1?$schedule_working_day:$wdays)+0).'</strong> <input type="hidden" name="total_days" id="total_days" value="'.$schedule_working_day.'"/>
                                                    </div>
                                        <div class="external-event fc-event bg-warning" data-class="bg-warning">
                                                        <i class="mdi mdi-checkbox-blank-circle font-size-11 me-2"></i>Scheduled Days <strong>'.(($schedule_type==1?sizeof($scheduled_dt):$wdays)+0).'</strong>
                                                    </div>       
                                              
                                                    
                                                    
                                                    </div></div></div></div>';
                                                  
                                                  
                                                  
                                                  
                                                  

//      echo '<div id="errorInfo"></div><table class="table table-bordered total_leave" style="margin:0px;"><tr>
// <td width="25%" height="35" class="text-right">Your Working days</td>
// <td width="10%" bgcolor="#f4f4f4" ><strong>'.(($schedule_type==1?$schedule_working_day:$wdays)+0).'</strong>
// <input type="hidden" name="total_days" id="total_days" value="'.$schedule_working_day.'"/></td>
// <td width="25%" class="text-right">Scheduled Days</td>
// <td width="10%" bgcolor="#f4f4f4" ><strong id="schedule_count">'.(($schedule_type==1?sizeof($scheduled_dt):$wdays)+0).'</strong></td>
// <td width="30%" class="text-right"> </td> 
// </tr></table>'.$calendar;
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
                <div class="row col-sm-12">
                <p>
                <strong style="font-size:18px;">Note:</strong> &nbsp;  &nbsp;
                <strong style="font-size:18px;">H</strong> &nbsp;Holiday &nbsp; | &nbsp;  &nbsp;
                <strong style="font-size:18px;">S</strong> &nbsp;Scheduled &nbsp; | &nbsp;  &nbsp;
                <strong style="font-size:18px;">W</strong> &nbsp;Working 
                </p>
                
                
                 <div class="col-sm-offset-2 col-xs-6" >
                 
                 
                 <input name="sch_from_date" value="'.$att_from_date.'" type="hidden" />
                 <input name="sch_to_date" value="'.$att_to_date.'" type="hidden" />
                 <button class="btn btn-danger btn-lg btn-block" id="save_btn"  name="Submit" type="submit" value="Save" style="display:none;"><i class="uil uil-database  me-2"></i> Save Schedule</button></div>
                 
                 
                
                </div>
                </div>';
                 }

               }
               echo $attendance_details;

             ?>


           </div>
           </form>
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



   <?PHP   echo $basic_js_details_array['basic'];?>
<script>
 function callTotalDay(cid){
        var total_days=parseInt($("#total_days").val());
        var sch_days = $('input[name="workingday[]"]:checked').length;
        $("#schedule_count").html(sch_days);
        $("#save_btn").css('display','block');
        /*if(sch_days>total_days){
            $("#"+cid).prop('checked', false); 
            $("#schedule_count").html(total_days);
        } */
 }
 
 function validate_form(thisform) 
{
 var total_days=parseInt($("#total_days").val());
 var sch_days = $('input[name="workingday[]"]:checked').length;	
 if(sch_days<total_days){
     $("#errorInfo").html("<p style='color:#FF0000;'> Please select minimum "+total_days+" Scheduled Days</p>");
     return false;
 }
}
</script>
  </body>
</html>
