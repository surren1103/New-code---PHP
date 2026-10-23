<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  // Leave & Permission Lock: the event's dates and employees (new AND stored values) decide; a locked payroll period, or a lock / period that cannot be verified, refuses the save or delete
  $plock_blocked=false;
  if($_POST['Submit']=='Update' || $_POST['Submit']=='Delete')
  {
       require_once(dirname(__FILE__) . '/leave_lock_lib.php');
       $plock_db=$GLOBALS["__CIS_MYSQLI"];
       $plock_new_staff=array();
       try{ $plock_new_staff=($_POST['Submit']=='Update') ? cis_plock_codes_to_pks($plock_db,(string)$_POST['staff_id']) : array(); }catch(Throwable $e){ $plock_new_staff=array(0); }
       $plock=cis_plock_dated_rows($plock_db,($_POST['Submit']=='Update') ? (string)$_POST['from_date'] : '',($_POST['Submit']=='Update') ? (string)$_POST['to_date'] : '',$plock_new_staff,
            array('table'=>'staff_calendar_tb','id'=>(int)$_POST['eid'],'from'=>'from_academic_date','to'=>'to_academic_date','staff'=>'staff_id','staff_is_code'=>true));
       if(!$plock['ok'])
       {
            $plock_blocked=true;
            $report=cis_plock_alert($plock['message']);
            cis_plock_log_blocked('manual attendance '.$_POST['Submit'],$plock);
       }
  }
  if($_SESSION['check_form_submit']!=$form_reset && !$plock_blocked)
  {
  $_SESSION['check_form_submit']=$form_reset;
  if($_POST['Submit']=='Update')
  {
    $from_date=$_POST['from_date'];
    $to_date=$_POST['to_date'];
    $a_event=$_POST['a_event'];
    $comments=$_POST['comments'];
    $from_time=$_POST['from_time'];
    $to_time=$_POST['to_time'];
    $staff_category=$_POST['staff_category'];
    $staff_id=$_POST['staff_id'];
    $permission_time=$_POST['permission_time'];
    $eid=$_POST['eid'];
    $authority=$_POST['authority'];
    $fresult=$_POST['fresult'];
    if($fresult==1){for($c=0;$c<sizeof($staff_category);$c++)
    {
    if($staff_category[$c]!='All')
    $staff_category_list.=$staff_category[$c].',';
    }
    if($staff_category_list!='')
    $staff_category_list=substr($staff_category_list,0,-1);

    $from_date=date('Y-m-d',strtotime($from_date));
    $to_date=date('Y-m-d',strtotime($to_date));
    $comments=addslashes($comments);

    $from_time=$from_time.':00';
    $to_time=$to_time.':00';


    	$sql = 'UPDATE staff_calendar_tb SET
    	from_academic_date= "'.$from_date.'",
    	to_academic_date= "'.$to_date.'",
    	authority= "'.$authority.'",
    	academic_year= "'.$academic_year_ref.'",
    	academic_events= "'.$a_event.'",
    	comments= "'.$comments.'",
    	p_time= "'.$permission_time.'",
    	from_time= "'.$from_time.'",
    	to_time= "'.$to_time.'",
    	staff_category= "'.$staff_category_list.'",
    	staff_id="'.$staff_id.'",
    	updated_dt= "'.$a_user_dt.'",
    	updated_ip= "'.$a_user_ip.'",
    	updated_by= "'.$a_username.'"
    	where id = "'.$eid.'"';
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);

  }


  if($result)
  {
  ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful',$eid,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
  }
  else
  {
   ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Unsuccessful',$eid,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Please try again...</div>';
  }
  }
  else if($_POST['Submit']=='Delete')
  {
    $eid=$_POST['eid'];
    if($eid){
    	$sql = 'UPDATE staff_calendar_tb SET
    	del= "0",
    	updated_dt= "'.$a_user_dt.'",
    	updated_ip= "'.$a_user_ip.'",
    	updated_by= "'.$a_username.'"
    	where id = "'.$eid.'"';
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
    }
    if($result)
    {
    ////////////Update Log///////////////
    $log_object=array($url_ref,'Delete','Successful',$eid,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
    insert_log($log_object);
    $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
    }
    else
    {
     ////////////Update Log///////////////
    $log_object=array($url_ref,'Delete','Unsuccessful',$eid,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
    insert_log($log_object);
    $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Please try again...</div>';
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
$academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_array['P.G']=$row_c_academic['pg_academic_year'];
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>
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
     <div class="col-lg-12"><section class="panel">
          <div class="panel-body">

   <div class="form">

     <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post">
       <div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                          <div class="modal-dialog">
                              <div class="modal-content">
                                  <div class="modal-header">
                                      <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                                      <h4 class="modal-title">Attendance</h4>
                                  </div>
                                  <div class="modal-body" id="attendance_data">


                                  </div>
                                  <div class="modal-footer">
                                      <button data-dismiss="modal" class="btn btn-default" type="button">Close</button>
                                  </div>
                              </div>
                          </div>
                      </div>






         <?PHP


         /* draws a calendar */
         function draw_calendar($month,$year,$bgcolor_array,$holiday_array){

           /* draw table */
           $calendar = '<table cellpadding="0" cellspacing="0" border="0" class="table table-bordered">';

           /* table headings */
          // $headings = array('Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday');
           $calendar.= '<thead><tr class="calendar-row"><th>Sunday</th>
           <th>Monday</th>
           <th>Tuesday</th>
           <th>Wednesday</th>
           <th>Thursday</th>
           <th>Friday</th>
           <th>Saturday</th>
           </tr></thead><tbody>';

           /* days and weeks vars now ... */
           $present_day = date('w',mktime(0,0,0,$month,1,$year));
           $days_in_month = date('t',mktime(0,0,0,$month,1,$year));
           $days_in_this_week = 1;
           $day_count = 0;

            /* row for week one */
           $calendar.= '<tr class="calendar-row">';

           //space for current day starts
           for($j = 0; $j < $present_day; $j++)
           {
             $calendar.= '<td class="calendar-day-np" style="height:150px;">&nbsp;</td>';
             $days_in_this_week=$days_in_this_week+1;
         }

           /* keep going with days.... */
           for($day_no = 1; $day_no <= $days_in_month; $day_no++)
           {
             $calendar.= '<td class="calendar-day" '.$bgcolor_array[$day_no].' style="height:150px;"><div style="position:relative;height:120px;">';
               /* add in the day number */
               $calendar.= '<div class="day-number">'.$day_no.'</div>';



                $cur_date = $year.'-'.$month.'-'.$day_no;

         	   $cur_date_check= date("Y-m-d",strtotime($cur_date));

         	 /*  for($i=0;$i<sizeof($draw_calendar);$i++)
         	   {
              if($draw_calendar[$i]==$cur_date_check)
         	 {
                   $calendar.= '<div class="event">'.$title[$i].'</div>';
         		  $i++;
                 }
               }*/

         	     $calendar.= '<div class="event">'. $holiday_array[$day_no].'</div>';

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
               $calendar.= '<td class="calendar-day-np" style="height:150px;">&nbsp;</td>';
            }
         }

           /* final row */
           $calendar.= '</tr>';


           /* end the table */
           $calendar.= '</tbody></table>';


           /* all done, return result */
           return $calendar;
         }
         function nextmonth($month,$year)
         {
         $next_month = '<a href="?month='.($month !=12 ? $month + 1 : 1).'&year='.($month !=12 ? $year : $year + 1).'">Next Month &gt;&gt;</a>';
         return $next_month;
         }
         /* "previous month"  */
         function prevmonth($month,$year)
         {
         $previous_month = '<a href="?month='.($month !=1 ? $month - 1 : 12).'&year='.($month !=1 ? $year : $year - 1).'">&lt;&lt;   Previous Month</a>';
         return $previous_month;
         }
         /* date settings */
         error_reporting(E_ALL ^ E_NOTICE);
         $month =($_GET['month'] ? $_GET['month'] : date('m'));
         $year = ($_GET['year'] ? $_GET['year'] : date('Y'));

         /* select month control */
         $select_month = '<select name="month" id="month" class="form-control">';
         for($x = 1; $x <= 12; $x++) {
           $select_month.= '<option value="'.$x.'"'.($x !=$month ? '' : ' selected="selected"').'>'.date('F',mktime(0,0,0,$x,1,$year)).'</option>';

         }
         $select_month.='</select>';
         /* select year control */
         $academic_year_ref_temp=date('Y')+1;
         $select_year = '<select name="year" id="year" class="form-control">';
         for($x = $academic_year_ref_temp; $x >= 2016; $x--) {
           $select_year.= '<option value="'.$x.'"'.($x !=$year ? '' : ' selected="selected"').'>'.$x.'</option>';
         }
         $select_year.= '</select>';

         echo '
         <div class="form-group ">
         <div class="col-sm-2">'.$select_month.'</div>
         <div class="col-sm-2">'.$select_year.'</div>
         <div class="col-sm-1"><input type="submit" name="submit" value="Go" class="btn btn-sm btn-info"/></div>
         <div class="col-sm-4">'.prevmonth($month,$year).' &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;'.nextmonth($month,$year).'
         </div>
         </div> ';

         $bgcolor_array=array();
         $holiday_array=array();
         $sql_event="select * from calendar_tb WHERE del=1 AND MONTH(academic_date)='$month' AND Year(academic_date)='$year'";
         $result_event=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_event);
         while(($row_event = mysqli_fetch_array($result_event))!=false)
         {
         $academic_date=$row_event['academic_date'];
         $academic_events=$row_event['academic_events'];
         $comments=$row_event['comments'];
         $academic_day=date('j',strtotime($academic_date));
         $comments=stripslashes($comments);

         $event_count=0;
         $staff_event_details='';
         $sql_staff="select * from staff_calendar_tb WHERE del=1 AND from_academic_date<='$academic_date' AND to_academic_date>='$academic_date'";
         $result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
         while(($row_staff = mysqli_fetch_array($result_staff))!=false)
         {
         $sid=$row_staff['id'];
         $staff_events=$row_staff['academic_events'];
         $staff_comments=$row_staff['comments'];
         $p_time=$row_staff['p_time'];
         $staff_id=$row_staff['staff_id'];
         $from_time=$row_staff['from_time'];
         $to_time=$row_staff['to_time'];
         $staff_category=$row_staff['staff_category'];
         $staff_events=stripslashes($staff_events);
         $staff_comments=stripslashes($staff_comments);
         if($event_count%2==0)
         $bg=' background-color:#CCFFFF; ';
         else
         $bg=' background-color:#FFFFCC; ';
         $staff_event_details.="<p class='event_link' title='".$staff_comments." | Time: ".$from_time."-".$to_time." | ".$staff_category." (".$staff_id.")' style='padding:0px 5px; margin:0px; color:#000000; cursor:pointer; $bg' onclick='call_month_details(".$sid.")'>".substr($p_time,0,1)." - ".$staff_events." </p>";
         $event_count++;
         }

         if($academic_events=='Holiday-Weekly' || $academic_events=='Holiday-Public' || $academic_events=='Holiday-Local' || $academic_events=='Holiday-Govt' || $academic_events=='Holiday-Mgmt' || $academic_events=='Holiday-Exam' || $academic_events=='Holiday-Study')
         {
         $bgcolor_array[$academic_day]=' bgcolor="#FFD9D9" ';
         if($event_count>5)
         $holiday_array[$academic_day]="<div style='height:80px;  overflow:auto;'><span class='event_link' title='".$comments."'>".$academic_events."<br></span><br>".$staff_event_details."</div>";
         else
         $holiday_array[$academic_day]="<span class='event_link' title='".$comments."'>".$academic_events."<br></span><br>".$staff_event_details;
         }
         else
         {
         $bgcolor_array[$academic_day]='';
         if($event_count>5)
         $holiday_array[$academic_day]="<div style='height:80px;  overflow:auto;'><span class='event_link'>".$comments."</span><br>".$staff_event_details."</div>";
         else
         $holiday_array[$academic_day]="<span class='event_link'>".$comments."</span><br>".$staff_event_details;
         }
         }

         echo '  <div class="form-group "><div class="col-sm-12">'. draw_calendar($month,$year,$bgcolor_array,$holiday_array). '</div></div>';
         ?>



     <?PHP   echo $report ?>
    </form>
      </div>
      </div>
      </section>
        </div>

  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span>
<?PHP echo $job_category_inputs; ?>
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'].$basic_js_details_array['date_picker']; ?>
   <script src="staff_calendar.js" type="text/javascript"></script>
   <script>$(document).ready(function() { callDatepicker() });</script>
  </body>
</html>
