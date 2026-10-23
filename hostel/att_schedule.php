<?PHP
session_start();
if(!$_SESSION['myusername_login']){
header("location:logout");
}$a_username=$_SESSION['myusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);//////////////Log////////////
include_once('config.php');
include_once('log.php');
include_once('menu_widget.php');
include_once('staff_attendance.php');
date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_dt=date("Y-m-d H:i:s");
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
$menu_details=menu_widget("att_schedule.php");

$st_id=$_SESSION['current_staffid'];
$session_id=$_SESSION['current_session'];
$sql_search="SELECT   A.att_category FROM staff_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id WHERE A.del=1 AND A.id='$st_id' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1 AND B.staff_id='$st_id' AND B.id='$session_id' ";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
$row_search=mysqli_fetch_array($result_search);
$att_category=$row_search[0];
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
<html lang="en" oncontextmenu="return false;">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?PHP echo $menu_details[0] ?></title>
<?PHP echo $menu_details[1] ?>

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
<script>
$(document).ready(function(){
$("#clear_btn").on('click', function(event) {
  formResets()
});
});
function formResets()
{
  document.getElementById("print_btn").style.display='none';
  $("#signupForm").trigger('reset');
}


</script>
</head>
<body>
  <div id="hidden_print">
  <section id="container" >
  <?PHP echo $menu_details[2] ?>

  <aside class="left-container">
    <?PHP
    if($menu_details[4])
    echo $menu_details[4]; ?>

          <div class="col-xs-12">
    <section class="panel">
          <div class="col-xs-12">
   <div class="panel-body">
      <div class="form form-horizontal tasi-form">
      <div class="form-group ">
      <div class="row">
      <div class="col-xs-12 nopadding">
         <div class="col-xs-12" id="request_form" >
           <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" onSubmit="return validate_form(this);">
            <h4><?PHP echo $menu_details[0] ?></h4>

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
          
          $result_pcal=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM  staff_payroll_log WHERE del=1 AND payroll_month="'.$pre_from_month.'" AND payroll_complete=1 AND payroll_type="Salary"'));  
          if($result_pcal>0 ) $pre_month_link='#'; 



      ?>
      <div class="form-group p-load" id="session_ref">
      <div class="col-xs-3 text-center"> <a href="att_schedule.php?<?PHP echo $pre_month_link ?>" class="btn btn-default"> &lt; &lt; <?PHP echo $pre_month ?></a>
      </div>
        <div class="col-xs-6 text-center">
        <h4>  <?PHP echo $current_month ?> </h4>

        </div>
          <div class="col-xs-3 text-center">
        <a href="att_schedule.php?<?PHP echo $next_month_link ?>" class="btn btn-default">  <?PHP echo  $next_month  ?> &gt; &gt;</a>
      </div>
      </div>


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
                      $report=cis_plock_alert($plock_sched['message']);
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
              
            
              
            $st_id=$_SESSION['current_staffid'];
            $session_id=$_SESSION['current_session'];
            $sql_search="SELECT A.staff_id, A.staff_name, A.staff_initial, A.staff_title, A.staff_gender, A.job_category, B.staff_image, B.created_dt, A.att_category FROM staff_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id WHERE A.del=1 AND A.id='$st_id' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1 AND B.staff_id='$st_id' AND B.id='$session_id' ";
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

            

            $att_from_date=strtotime($req_from_month);
            $att_to_date=strtotime($req_to_month);
            $total_holiday=0;
                
               $sql_att=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT att_date FROM staff_att_working WHERE del=1 AND att_date>='$req_from_month' AND att_date<='$req_to_month' AND staff_id='$st_id' "); 
               $scheduled_dt=array();
               while(($row_att=mysqli_fetch_array($sql_att))!=false){
                $scheduled_dt[]=strtotime($row_att[0]);   
               }
                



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
                       $att_status1='<input type="checkbox" id="wd_'.$day_no.'" name="workingday[]" value="'.$m.'" class="sday" onclick="callTotalDay(\'wd_'.$day_no.'\')" '.$ckd.' />';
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
            $calendar.= '</tbody></table>';


echo '<div id="errorInfo"></div><table class="table table-bordered total_leave" style="margin:0px;"><tr>
<td width="25%" height="35" class="text-right">Your Working days</td>
<td width="10%" bgcolor="#f4f4f4" ><strong>'.(($schedule_type==1?$schedule_working_day:$wdays)+0).'</strong>
<input type="hidden" name="total_days" id="total_days" value="'.$schedule_working_day.'"/></td>
<td width="25%" class="text-right">Scheduled Days</td>
<td width="10%" bgcolor="#f4f4f4" ><strong id="schedule_count">'.(($schedule_type==1?sizeof($scheduled_dt):$wdays)+0).'</strong></td>
<td width="30%" class="text-right"> </td> 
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
            <strong style="font-size:18px;">H</strong> &nbsp;Holiday &nbsp; | &nbsp;  &nbsp;
            <strong style="font-size:18px;">S</strong> &nbsp;Scheduled &nbsp; | &nbsp;  &nbsp;
            <strong style="font-size:18px;">W</strong> &nbsp;Working 
            </p>
            
            
             <div class="col-sm-offset-2 col-xs-6" >
             
             
             <input name="sch_from_date" value="'.$att_from_date.'" type="hidden" />
             <input name="sch_to_date" value="'.$att_to_date.'" type="hidden" />
             <button class="btn btn-danger btn-lg btn-block" id="save_btn"  name="Submit" type="submit" value="Save" style="display:none;" >Save Schedule</button></div>
             
             
            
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

<?PHP echo $menu_details[3] ?>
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


  </section>
  <?PHP include('widget.php'); ?>
</div>
  <div id="print_container"></div>
</body>
</html>
