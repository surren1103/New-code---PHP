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


?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
		<?PHP   echo $basic_style_details_array['basic']; ?>

    <style>
    td .event { font-size:26px; line-height:16px; padding: 3px 0px; margin:-15px 0px 0px; text-align:center; }
    td .event_name{ font-size:11px; line-height:12px; padding: 3px 0px 0px; margin:0px;  }
    td .in_out{ font-size:11px; line-height:12px; padding: 3px 0px 0px; margin:0px;  }
    td .day-number{ font-size:12px; line-height:14px;color:#999; padding:  6px 0px; margin:0px; }
    td.calendar-day{ padding:4px 0 0 4px!important; }
    .total_leave td{ font-size:16px; }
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

          <div class="col-12">   
   <div class="row">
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

          if(strtotime($next_from_month) >= strtotime($current_date) )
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
             <!--<div class="col-xs-3 text-center"> <a href="att_report?<?PHP echo $pre_month_link ?>" class="btn btn-default"> &lt; &lt; <?PHP echo $pre_month ?></a>-->
             <!--</div>-->
             <!--  <div class="col-xs-6 text-center">-->
             <!--  <h4>  <?PHP echo $current_month ?> </h4>-->

             <!--  </div>-->
             <!--    <div class="col-xs-3 text-center">-->
             <!--  <a href="att_report?<?PHP echo $next_month_link ?>" class="btn btn-default">  <?PHP echo  $next_month  ?> &gt; &gt;</a>-->
             <!--</div>-->
             <!--</div>-->

             <?PHP
             $attendance_details='';
               if($req_from_month && $req_to_month)
               {
                 $sql_search="SELECT staff_id, staff_name, staff_initial, staff_title, staff_gender, job_category ,releaving_date,joined_date  FROM staff_profile_tb WHERE del=1 AND id='$st_id' AND ( releaving_date>DATE(NOW()) OR releaving_date='0000-00-00')  ";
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
                 $releaving_date=$row_search[6];
                 $joined_date=$row_search[7];
            
                 if($staff_title)$staff_title.='. ';
                 $staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));

                 $att_from_date=strtotime($req_from_month);
                 $att_to_date=strtotime($req_to_month);
                 if($late_permission['o']['day_type']!=1)
                 $lop_list=calDefaulterPending($st_id,$staff_id,$late_permission,$req_from_month,$req_to_month,0);


                 $leave_type_list=array('a' => 'Absent', 'la' => 'Late', 'pe'=>'permission', 'p' =>'Present');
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
                   
                   if(($releaving_date=='0000-00-00' || strtotime($releaving_date)>=$m) && ($joined_date=='0000-00-00' || strtotime($joined_date)<=$m))
                  {
                   
                   $attendance_status1=getAttendance($st_id,$staff_id,$cur_date,$late_permission);
                   $attendance_status=modifiedAttendance($st_id,$staff_id,$cur_date,$late_permission,$attendance_status1,0);
                   //echo '<br>'.$cur_date.':'.$attendance_status['s'];
                   //IN OUT Details each staff iD
    $from_att_punch='';
    $to_att_punch=''; 
     $session1_id='';
    $tbl_name='punchtimedetails_'.date('Y',strtotime($cur_date)).ceil(date('m',strtotime($cur_date))/4);
    $sql_att_s1_in=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id,p_date,flag FROM $tbl_name where (tktno='$staff_id' OR tktno='$staff_id1') AND  p_date LIKE '$cur_date%' AND (flag='Admin Block' OR flag='Clinical Block' OR flag='adm off' OR flag='Admin Office' OR flag='Hosteloffice' OR flag='DENTALOPBIO' OR flag='AZ - Clinical Block' OR flag='CZ - Admin Block')  ORDER BY p_date ASC LIMIT 0,1");
    //echo "SELECT id,p_date FROM $tbl_name where (tktno='$staff_id' OR tktno='$staff_id1') AND  p_date LIKE '$cur_date%' AND (flag='Admin Block' OR flag='Clinical Block' OR flag='adm off' OR flag='Admin Office' OR flag='Hosteloffice' OR flag='DENTALOPBIO')  ORDER BY p_date ASC LIMIT 0,1";
    $total_s1_in=mysqli_num_rows($sql_att_s1_in);
    if($total_s1_in>0)
    {
      $row_att=mysqli_fetch_array($sql_att_s1_in);
      $session1_id=$row_att[0];
     $from_att_punch=$row_att[1];
     $from_att_punch_flag=$row_att[2];
    }
    if($session1_id)
    {
      $fatt_str=strtotime($from_att_punch)+600;
      $fatt_str=date('Y-m-d H:i:s', $fatt_str);
      $sql_att_s1_out=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT p_date,flag FROM $tbl_name where (tktno='$staff_id' OR tktno='$staff_id1') AND id!='$session1_id' AND p_date LIKE '$cur_date%' AND p_date>='$fatt_str' AND (flag='Admin Block' OR flag='Clinical Block' OR flag='adm off' OR flag='Admin Office' OR flag='Hosteloffice' OR flag='DENTALOPBIO' OR flag='AZ - Clinical Block' OR flag='CZ - Admin Block') ORDER BY p_date DESC LIMIT 0,1");
      $total_s1_out=mysqli_num_rows($sql_att_s1_out);
      if($total_s1_out>0)
      
      {
        $row_att=mysqli_fetch_array($sql_att_s1_out);
        $to_att_punch=$row_att[0];
        $to_att_punch_flag=$row_att[1];
      }
    } 
    $from_att_punch_str=$to_att_punch_str=$in_out_cmd='';
    if($from_att_punch || $to_att_punch)
    {
        $to_att_punch_str=date(strtotime($to_att_punch));
        if($to_att_punch_str>1)$to_att_punch_str=date('h:i a',strtotime($to_att_punch));
        else $to_att_punch_str='';
  $in_out_cmd= '<strong>In: </strong>'.$from_att_punch_str=date('h:i a',strtotime($from_att_punch)).' - '.$from_att_punch_flag.' <br><strong>Out: </strong>'.$to_att_punch_str.' - '.$to_att_punch_flag;
  $from_att_punch_flag='';
    $to_att_punch_flag='';
    }
              
       /*************************************/       
              
                   
                   
                   $abg='';
                   $acmd='';
                   $acmd_tmp='';
                   $att_status=$attendance_status['s'];
                   if(strtolower($attendance_status['s'])=='h')
                   {
                   $abg=' bgcolor="#B3AD57" ';
                   $attendance_status['m']="h";
                   $attendance_status['e']="h";
                   if($attendance_status['cmd'])
                   $acmd='<p class="event_name">'.$attendance_status['cmd'].'</p>';
                   else
                   $acmd='<p class="event_name">Weekly Off</p>';
                   }

                   if(strtotime($cur_date)>strtotime($current_date))
                   $att_status='';
                   else
                   {


                     if(in_array($m,$lop_list['m']?? [])==true && in_array($m,$lop_list['e']?? [])==true)
                      $attendance_status['minfo']='<span style="color:#E73400">Unauthorized: Ab</span>';
                     else if(in_array($m,$lop_list['m']?? [])==true)
                      $attendance_status['minfo']='<span style="color:#E73400">Unauthorized: FN: Ab</span>';
                     else if(in_array($m,$lop_list['e']?? [])==true)
                      $attendance_status['minfo']='<span style="color:#E73400">Unauthorized: AN: Ab</span>';

                     if(in_array($m,$lop_list['m']?? [])==true)
                     {
                       $attendance_status['m']='a';
                       $total_att_array['absent']+=0.5;
                       $total_att_array['total']+=0.5;
                     }
                     else {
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
                     }
                     if(in_array($m,$lop_list['e']?? [])==true)
                     {
                       $attendance_status['e']='a';
                       $total_att_array['absent']+=0.5;
                       $total_att_array['total']+=0.5;
                     }
                     else {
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
                     }

                     $att_status=call_attendance_flag($attendance_status['m'],$attendance_status['e']);
                     if($attendance_status['minfo'])
                     $acmd='<p class="event_name">'.$attendance_status['minfo'].'</p>';
                     $total_att_array['per']+=$attendance_status['pe'];

                   }
                 if($attendance_status['m']=='h' || $attendance_status['e']=='h')
                 $abg=' bgcolor="#B3AD57" ';

                   $calendar.= '<td class="calendar-day"  style="height:80px;" '.$abg.'><div style="position:relative;height:60px;">';
                     /* add in the day number */
                     $calendar.= '<p class="day-number">'.$day_no.'</p>';

                     $calendar.= '<p class="event">'.strtoupper(strtolower($att_status)).'</p>'.$acmd;

                   $calendar.= '</div><small>'.$in_out_cmd.'</small></td>';
                   
                  }//joining date condition checking  if block ending
                else
                {
                   
                   $calendar.= '<td class="calendar-day"  style="height:80px;" '.$abg.'><div style="position:relative;height:60px;">';
                    /* add in the day number */
                    $calendar.= '<p class="day-number">'.$day_no.' </p>';
    
                    $calendar.= '<p class="event"><span style="font-size:20px;">-</span></p>';
    
                  $calendar.= '</div></td>';
                }
                   
                   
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
            $calendar.= '</tbody></table></div></div></div></td></tr></tbody></table></div>   </div>   </div>
                     </div>
 </div><!-- cardbody -->
</div>';


echo $calendar.'
<div class="col-xl-3">
                                        <div class="card card-h-100">
                                            <div class="card-body">
                                              <div id="external-events">
                                                  
                                                    <div class="external-event fc-event bg-success" data-class="bg-success">
                                                    <div class="external-event fc-event bg-info" data-class="bg-info">
                                                        <i class="mdi mdi-checkbox-blank-circle font-size-11 me-2"></i>Working Days: <strong>'.($total_att_array['total']+0).'</strong> 
                                                    </div>
                                                    <div class="external-event fc-event bg-warning" data-class="bg-warning">
                                                        <i class="mdi mdi-checkbox-blank-circle font-size-11 me-2"></i>NWD: <strong>'.($total_att_array['nwd']+0).'</strong>
                                                    </div>
                                                    <div class="external-event fc-event bg-danger" data-class="bg-danger">
                                                        <i class="mdi mdi-checkbox-blank-circle font-size-11 me-2"></i>OFF: <strong>'.($tot_off+0).'</strong>
                                                    </div>
                                                    <div class="external-event fc-event bg-primary" data-class="bg-primary">
                                                        <i class="mdi mdi-checkbox-blank-circle font-size-11 me-2"></i>Present: <strong>'.($total_att_array['present']+0).'</strong>
                                                    </div>
                                                    <div class="external-event fc-event bg-secondary" data-class="bg-success">
                                                        <i class="mdi mdi-checkbox-blank-circle font-size-11 me-2"></i>Leave: <strong>'.($total_att_array['leave']+0).'</strong>
                                                    </div>
                                                    <div class="external-event fc-event bg-info" data-class="bg-info">
                                                        <i class="mdi mdi-checkbox-blank-circle font-size-11 me-2"></i>Absent: <strong>'.($total_att_array['absent']+0).'</strong>
                                                    </div>
                                                    <div class="external-event fc-event bg-warning" data-class="bg-warning">
                                                        <i class="mdi mdi-checkbox-blank-circle font-size-11 me-2"></i>Late: <strong>'.($total_att_array['late']+0).'</strong>
                                                    </div>
                                                     <div class="external-event fc-event bg-danger" data-class="bg-danger">
                                                        <i class="mdi mdi-checkbox-blank-circle font-size-11 me-2"></i>Permission: <strong>ion</td>
     <td width="5%" bgcolor="#f4f4f4" ><strong>'.($total_att_array['per']+0).'</strong>
                                                    </div>
                                                </div>

                                            </div>
                                        </div>
                                    </div>';

    //  echo '<table class="table table-bordered total_leave" style="margin:0px;" width="100%"><tr>
    //  <td width="18%" height="35" class="text-right">Working Days</td>
    //  <td width="5%" bgcolor="#f4f4f4" ><strong>'.($total_att_array['total']+0).'</strong></td>
    //  <td width="10%" class="text-right">Present</td>
    //  <td width="5%" bgcolor="#f4f4f4" ><strong>'.($total_att_array['present']+0).'</strong></td>
    //  <td width="8%" class="text-right">Leave</td>
    //  <td width="5%" bgcolor="#f4f4f4" ><strong>'.($total_att_array['leave']+0).'</strong></td>
    //  <td width="8%" class="text-right">Absent</td>
    //  <td width="5%" bgcolor="#f4f4f4" ><strong>'.($total_att_array['absent']+0).'</strong></td>
    //  <td width="8%" class="text-right">Late</td>
    //  <td width="5%" bgcolor="#f4f4f4" ><strong>'.($total_att_array['late']+0).'</strong></td>
    //  <td width="12%" class="text-right">Permission</td>
    //  <td width="5%" bgcolor="#f4f4f4" ><strong>'.($total_att_array['per']+0).'</strong></td>
    //  </tr></table>'.$calendar;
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
            <div class="col-12">
           <div class="card card-h-100">
                                            <div class="card-body">
                 <strong style="font-size:18px;">Note:</strong> &nbsp;  &nbsp;
                 <strong style="font-size:18px;">X</strong> &nbsp;Present &nbsp; | &nbsp;  &nbsp;
                 <strong style="font-size:18px;">/</strong> &nbsp;Forenoon Present &nbsp; | &nbsp;  &nbsp;
                 <strong style="font-size:18px;">\\</strong> &nbsp;Afternoon Present &nbsp; | &nbsp;  &nbsp;
                 <strong style="font-size:18px;">L</strong> &nbsp;Leave &nbsp; | &nbsp;  &nbsp;
                 <strong style="font-size:18px;">A</strong> &nbsp;Absent &nbsp; | &nbsp;  &nbsp;
                 <strong style="font-size:18px;">H</strong> &nbsp;Holiday &nbsp; | &nbsp;  &nbsp;
                 <strong style="font-size:18px;">FN</strong> &nbsp;Forenoon &nbsp; | &nbsp;  &nbsp;
                 <strong style="font-size:18px;">AN</strong> &nbsp;Afternoon &nbsp; | &nbsp;  &nbsp;<br>
                 <strong style="font-size:18px;">Pr</strong> &nbsp;Present &nbsp; | &nbsp;  &nbsp;
                 <strong style="font-size:18px;">Ab</strong> &nbsp;Absent &nbsp; | &nbsp;  &nbsp;
                 <strong style="font-size:18px;">Le</strong> &nbsp;Leave &nbsp; | &nbsp;  &nbsp;
                 <strong style="font-size:18px;">Pe</strong> &nbsp;Permission &nbsp; | &nbsp;  &nbsp;
                 <strong style="font-size:18px;">La</strong> &nbsp;Late &nbsp; | &nbsp;  &nbsp;
                 <strong style="font-size:18px;">CL</strong> &nbsp;Casual Leave &nbsp; | &nbsp;  &nbsp;
                 <strong style="font-size:18px;">ML</strong> &nbsp;Medical Leave &nbsp; | &nbsp;  &nbsp;  
                 <strong style="font-size:18px;">OD</strong> &nbsp;On Duty &nbsp; | &nbsp;  &nbsp;
                 <strong style="font-size:18px;">LOP</strong> &nbsp;Loss of Pay
                 </p>
                </div></div></div>';
                 }

               }
               echo $attendance_details;

             ?>


           </div>
                    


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

  </body>
</html>
