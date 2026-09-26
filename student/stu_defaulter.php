<?PHP
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}$a_username=$_SESSION['suclgusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);//////////////Log////////////
// include_once('config.php');
// include_once('log.php');
// include_once('menu_widget.php');
include('widget.php');

date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_dt=date("Y-m-d H:i:s");
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
// $menu_details=menu_widget("stu_defaulter.php");
$reg_no=$_SESSION['suclgusername_login'];
// echo $reg_no;
?>
<!DOCTYPE html>
<html lang="en" oncontextmenu="return false;">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<?PHP    echo $basic_style_details_array['basic']; ?>
   <?PHP  echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker']; ?> 
<link rel="stylesheet" type="text/css" href="../attendance/css/receipt.css?v=5" media="print"/>
<script type="text/javascript" src="stu_defaulter.js?v=5"></script>
<style>
.input-id{ padding:10px; font-size:26px; margin-bottom:15px; }
.datepicker.dropdown-menu th, .datepicker.dropdown-menu td { padding: 10px;}
.datepicker.dropdown-menu{ font-size:23px; line-height:30px; }
.datepicker.dropdown-menu .datepicker-months td,
.datepicker.dropdown-menu .datepicker-years td
{ width: 350px;}
@media screen  {
#print_container{ display:none; }
}
.ropt, .lopt{ padding-bottom:10px;}
.ropt label, .lopt {
 display: inline-block;
 cursor: pointer;
 position: relative;
 padding-left: 35px;
 margin-right: 25px;
 font-size: 21px;
 font-weight:normal;
 color: #999;
}
.ropt input[type=radio] {display: none;}
.ropt label:before {
 content: "";
 display: inline-block;
 width: 25px;
 height: 25px;
 margin-right: 30px;
 position: absolute;
 left: 0;
 bottom: 1px;
 background-color: #999;
 box-shadow: inset 0px 2px 3px 0px rgba(0, 0, 0, .3), 0px 1px 0px 0px rgba(255, 255, 255, .8);
}
.ropt label:before { border-radius: 12px;}
.ropt input[type=radio]:checked + label:before {
	 content: "\2022";
	 color: #f0f0f3;
	 font-size: 40px;
	 text-align: center;
	 line-height: 24px;
}
#msession{ float:left; }
</style>
<script>
</script>
<script>
$(document).ready(function(){
$("#clear_btn").on('click', function(event) {
  formResets();
 <?PHP if($_POST['submit']!='') echo 'callDays();' ?>
});
<?PHP if($_POST['submit']!='') echo 'callDays();' ?>
});
</script>
</head>
<body>
  <div id="hidden_print">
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

<?PHP if($_POST['submit']!='')
{
  $opt_str=array('a'=>'Absent','la'=>'Late','pe'=>'Permission', 'p'=> 'Present');
  $f_id=$_POST['submit'];
  $t_f_date=$_POST['f_date'];
  $t_f_session=$_POST['f_session'];
  $t_t_date=$_POST['t_date'];
  $t_t_session=$_POST['t_session'];
  $t_leave_type=$_POST['leave_type'];

$leave_type=$t_leave_type[$f_id];
$f_date=$t_f_date[$f_id];
$f_session=$t_f_session[$f_id];
$t_date=$t_t_date[$f_id];
$t_session=$t_t_session[$f_id];

include_once('student_attendance.php');
// $st_id=$_SESSION['current_staffid'];
$session_id=$_SESSION['current_session'];

$late_permission=getLPTime();
$od_list=explode(',',$late_permission['od_type']);


$leave_day='';
$date_label='';

if($f_date==$t_date)
{
$leave_day='lessone';
$date_label=date('d-m-Y',strtotime($f_date));
if($f_session==$t_session)
$date_label.=' ('.$f_session.')';
}
else if($f_date!=$t_date)
{
$leave_day='moreone';
$fsn=$tsn='';
if($f_session=='AN') $fsn=' ('.$f_session.')';
if($t_session=='FN') $asn=' ('.$t_session.')';

$date_label=date('d-m-Y',strtotime($f_date)).$fsn.' to '.date('d-m-Y',strtotime($t_date)).$asn;
}

echo '
<input type="hidden" name="leave_day" id="leave_day" value="'.$leave_day.'" >
<input type="hidden" name="leave_opt" id="leave_opt" value="'.$leave_type.'" >
<input type="hidden" name="from_session" id="from_session" value="'.$f_session.'" >
<input type="hidden" name="to_session" id="to_session" value="'.$t_session.'" >
<input type="hidden" name="from_date" id="from_date" value="'.$f_date.'" >
<input type="hidden" name="to_date" id="to_date" value="'.$t_date.'" >

<div class="form-group ">
<label class="col-xs-12 lopt">'.$opt_str[$leave_type].' : '.$date_label.'</label>
</div>
<div class="form-group ">
<label class="control-label col-xs-12">Type</label>
<div class="ropt col-xs-12">
<input type="radio" name="leave_apply" id="leave_apply1" value="Unauthorized" onclick="callDays()" > <label  for="leave_apply1">Unauthorized</label>
<input type="radio" name="leave_apply" id="leave_apply2" value="Others" onclick="callDays()"  > <label  for="leave_apply2">Others</label>

</div>
</div>';

  echo '
<div class="form-group " id="ltype_ref">
<label class="control-label col-xs-12">Leave</label>
<div class="ropt col-xs-12">
<input type="radio" name="leave_types" id="leave_types1" value="Personal" onclick="callDays()" > <label  for="leave_types1">Absent</label>
<input type="radio" name="leave_types" id="leave_types2" value="OD" onclick="callDays()"  > <label  for="leave_types2">OD</label>

</div>
</div>


<div class="form-group" id="odtype_ref">
<label class="control-label col-xs-12">OD For</label>
<div class="ropt col-xs-12">';

$odt_count=0;
if(trim($late_permission['od_type'])!='')
{
   foreach($od_list as $od_type)
   {
     $od_type=trim($od_type);
     if($od_type){
     echo '<input type="radio" name="od_types" id="od_types'.$odt_count.'" value="'.$od_type.'" onclick="callDays()" > <label  for="od_types'.$odt_count.'">'.$od_type.'</label>';
     $odt_count++;
     }
   }
}

echo '<input type="hidden" id="odt_count" value="'.$odt_count.'" />
</div>
</div>


';


echo '<div class="form-group" id="leavetype_ref">


  </div>
  <div class="form-group" id="req_emsg"></div>
<div class="form-group " id="submit_ref">
<div class="col-xs-6">
<button class="btn btn-danger btn-lg btn-block" onclick="generate_lrequest()" name="Submit" type="button" value="Save">Submit</button>
</div>
</div>';







}
else {
        $attendance_details='';

            // $st_id=$_SESSION['current_staffid'];
            $session_id=$_SESSION['current_session'];
            $sql_search="SELECT A.register_no, A.student_name, A.student_initial, A.student_title, A.student_gender, A.course_id, A.academic_year, A.id FROM student_profile_tb AS A  WHERE A.del=1 AND A.register_no='$reg_no' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00')   ";
             //echo $sql_search;
            $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
            if(mysqli_num_rows($result_search)>0)
            {
            include_once('student_attendance.php');
            $row_search=mysqli_fetch_array($result_search);
            $staff_id=$row_search[0];
            $staff_name=$row_search[1];
            $staff_initial=$row_search[2];
            $staff_title=$row_search[3];
            $staff_gender=$row_search[4];
            $course_id=$row_search[5];
            // $staff_image=$row_search[6];
            // $created_dt=$row_search[7];
            $academic_year=$row_search[6]; 
            $st_id=$row_search[7];
            if($staff_title)$staff_title.='. ';
            $staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));

            ////////////////Get Late Permission Time//////////////////////
            $late_permission=getLPTime();
            $sql_course='SELECT course_name, degree_name, department_name, course_duration FROM basic_setup_course_tb WHERE id="'.$course_id.'" ';
            $result_course=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_course);
            $row_course=mysqli_fetch_array($result_course);
            $bs_course_name=$row_course['course_name']; 
                
             if($bs_course_name=='P.G'){
                 
                $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
                $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
                $row_c_academic=mysqli_fetch_array($result_c_academic); 
                $ac_year=$row_c_academic['pg_academic_year'];  
                 
                $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$st_id'   AND course_id='$course_id' AND academic_year='$ac_year'");
                $row_ac=mysqli_fetch_array($sql_ac); 
                $ua_current_year=$row_ac['current_year'];
                $ua_academic_type=$row_ac['academic_batch'];
                $ac_year=$row_ac['academic_year']; 
                 
                $row_btch=array('course_id' => $course_id,
                    'academic_year' => $ac_year,
                    'current_year' => $ua_current_year,
                    'academic_type' => $ua_academic_type ); 
             }  
             else
             {
               
                $row_btch=getIBatch($staff_id);
             ///sizeof($row_batch
                if(sizeof($row_btch)==0)
                {
                    $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
                $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
                $row_c_academic=mysqli_fetch_array($result_c_academic); 
                $ac_year=$row_c_academic['ug_academic_year'];  
                 
                $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$st_id'   AND course_id='$course_id' AND academic_year='$ac_year'");
                $row_ac=mysqli_fetch_array($sql_ac); 
                $ua_current_year=$row_ac['current_year'];
                $ua_academic_type=$row_ac['academic_batch'];
                $ac_year=$row_ac['academic_year']; 
                 
                $row_btch=array('course_id' => $course_id,
                    'academic_year' => $ac_year,
                    'current_year' => $ua_current_year,
                    'academic_type' => $ua_academic_type ); 
                }
                
             }
                
             
            //print_r($row_btch);   
            if($row_btch['course_id']){
            $attendance_details='<div class="form-group" >
            <div class="col-xs-12">
             <table border="0" cellpadding="0" cellspacing="0" class="table table-bordered"  >
             <thead>
             <tr>
             <th width="30%">Date</th>
             <th height="20"  width="10%">Attendance</th>
             <th width="40%" >Status</th>
             <th width="20%" >Print Receipt</th>
             </tr>
             </thead>
             <tbody>';

            $req_month=date('Y-m-d',strtotime('-'.($late_permission['leave_apply_days']+0).' day'));
            //if(strtotime($req_month)<strtotime('2016-08-17'))
            //$req_month='2016-08-17';
            $att_from_date=strtotime($req_month);
            $att_to_date=strtotime(date('Y-m-d'));

            $att_current_date=date('Y-m-d',$att_from_date);
            $counter=0;
            $previous_attendance_status='';
            $att_satus=array();
            $att_defaulter=array();
            $working_day=array();
            $last_working_day=date('Y-m-d',strtotime('-'.$late_permission['defaulter_apply'].' day'));
            for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
            {
              $att_current_date=date('Y-m-d',$m);
              if($bs_course_name=='P.G') 
                    $attendance_status=getPGAttendance($st_id,$staff_id,$att_current_date,$row_btch,$late_permission); 
              else
              {
            
                     $attendance_status=getIAttendance($st_id,$staff_id,$att_current_date,$row_btch,$late_permission); 
                  
                  
              }
                    
         // print_r($attendance_status);
            //  echo $att_current_date.":".$attendance_status['m'].' & '.$attendance_status['e'].'<br>';

              $pflag=array();
              $row_l=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM stu_leave_request_more WHERE del=1 AND req_date='$att_current_date' AND student_id='$st_id' AND (r_session='fullday' OR r_session='forenoon') AND status<=1"));
              
              if($row_l>0)
              {
                $pflag['m']=1;
                $attendance_status['m']='le';
              }
              $row_l=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM stu_leave_request_more WHERE del=1 AND req_date='$att_current_date' AND student_id='$st_id' AND (r_session='fullday' OR r_session='afternoon') AND status<=1"));
              if($row_l>0)
              {
                $pflag['e']=1;
                $attendance_status['e']='le';
              }
              $day_ftime=$attendance_status['it'];
              $day_ttime=$attendance_status['tt'];


              if($day_ftime && $day_ttime)
              {
              $day_from_time=$day_to_time=0;
              if($day_ftime)
              $day_from_time=t_to_s($day_ftime);
              if($day_ttime)
              $day_to_time=t_to_s($day_ttime);
              $permission_att_status=array();
              $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT from_date, to_date, status  FROM stu_permission_request WHERE del=1 AND DATE(from_date)='$att_current_date' AND DATE(to_date)='$att_current_date' AND student_id='$st_id'  AND status<=1");
                if(mysqli_num_rows($sql_l)>0)
                {
                 while(($row_1=mysqli_fetch_array($sql_l))!=false){
                  $l_from_date=$row_1['from_date'];
                  $l_to_date=$row_1['to_date'];
                  $l_f_time=t_to_s(date('H:i:s',strtotime($l_from_date)));
                  $l_t_time=t_to_s(date('H:i:s',strtotime($l_to_date)));
                  if($day_from_time>0 && $day_to_time>0 && $day_from_time>=$l_f_time && $day_to_time<=$l_t_time)
                  {
                    $permission_att_status['m']='p';
                    $permission_att_status['e']='p';
                  }
                  else if($day_from_time>0 && $day_from_time>=$l_f_time && $day_from_time<=$l_t_time)
                  {
                    $permission_att_status['m']='p';
                  }
                  else if($day_to_time>0 && $day_to_time>=$l_f_time && $day_to_time<=$l_t_time)
                  {
                    $permission_att_status['e']='p';
                  }
                }
                }
                if($pflag['m']!=1 && $permission_att_status['m'])
                $attendance_status['m']='p';
                if($pflag['e']!=1 && $permission_att_status['e'])
                $attendance_status['e']='p';

              }

              if(strtolower($attendance_status['s'])!='h')
              {
                if($att_to_date!=$m)
                $working_day[]=$m;

                if(strtolower($attendance_status['m'])==$previous_attendance_status)
                {
                $att_satus['to']['date']=$att_current_date;
                $att_satus['to']['session']='FN';
                }
                else {
                  $att_defaulter[]=$att_satus;
                  //$aresult=callDefaulters($st_id,$staff_id,$att_satus,$counter);
                  //$counter=$aresult[0];
                  //$attendance_details.=$aresult[1];
                  $previous_attendance_status=strtolower($attendance_status['m']);
                  $att_satus['from']['date']=$att_current_date;
                  $att_satus['from']['session']='FN';
                  $att_satus['type']=$previous_attendance_status;

                  $att_satus['to']['date']=$att_current_date;
                  $att_satus['to']['session']='FN';
                }
                if(strtolower($attendance_status['e'])==$previous_attendance_status)
                {
                $att_satus['to']['date']=$att_current_date;
                $att_satus['to']['session']='AN';
                }
                else {
                  $att_defaulter[]=$att_satus;
                  //$aresult=callDefaulters($st_id,$staff_id,$att_satus,$counter);
                  //$counter=$aresult[0];
                  //$attendance_details.=$aresult[1];
                  $previous_attendance_status=strtolower($attendance_status['e']);
                  $att_satus['from']['date']=$att_current_date;
                  $att_satus['from']['session']='AN';
                  $att_satus['type']=$previous_attendance_status;

                  $att_satus['to']['date']=$att_current_date;
                  $att_satus['to']['session']='AN';
                }
              }

            }
            if(sizeof($working_day)>0){
            rsort($working_day);
            $lpday=$late_permission['defaulter_apply']-1;
            if($lpday>=0)
            $wdate=$working_day[$lpday];
            if($wdate)
            $last_working_day=date('Y-m-d',$wdate);
            }

            foreach($att_defaulter as $a_satus)
            {
              if(strtotime($a_satus['to']['date'])>=strtotime($last_working_day))
              {

                $aresult=callDefaulters($st_id,$staff_id,$a_satus,$counter);

                $counter=$aresult[0];
                $attendance_details.=$aresult[1];
              }
            }
            /*$aresult=callDefaulters($st_id,$staff_id,$att_satus,$counter);
            $counter=$aresult[0];
            $attendance_details.=$aresult[1];*/
            $attendance_details.='</tbody></table> </div>
          </div>';
            }
            }
           echo $attendance_details;
}
    function callDefaulters($st_id,$staff_id,$att_satus,$counter)
    {
       
      $opt_str=array('a'=>'Absent','la'=>'Late','pe'=>'Permission', 'p'=> 'Present');
    if($att_satus['type'] && $att_satus['type']!='p' && $att_satus['type']!='h' && $att_satus['type']!='le'){
    $date_label='';
    $fdate=$att_satus['from']['date'];
    $tdate=$att_satus['to']['date'];
    $fsession=$att_satus['from']['session'];
    $tsession=$att_satus['to']['session'];
    $session_label='';
    if($fdate==$tdate)
    {
    $date_label=date('d-m-Y',strtotime($fdate));
    if($fsession==$tsession)
    $date_label.=' ('.$fsession.')';
    }
    else if($fdate!=$tdate)
    {
    $fsn=$tsn='';
    if($fsession=='AN') $fsn=' ('.$fsession.')';
    if($tsession=='FN') $asn=' ('.$tsession.')';

    $date_label=date('d-m-Y',strtotime($fdate)).$fsn.' to '.date('d-m-Y',strtotime($tdate)).$asn;
    }

      $row_request= mysqli_fetch_array( mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, status FROM stu_att_defaulter WHERE del=1 AND student_id='".$st_id."' AND from_date='".$fdate."'  AND to_date='".$tdate."' AND f_session='".$fsession."'AND leave_type='".$att_satus['type']."' AND status<=1 "));


      if($row_request[0]==''){
         
    $result='<tr >
    <td height="35">'.$date_label.' '.$session_label.'</td>
    <td>'.($opt_str[$att_satus['type']]?$opt_str[$att_satus['type']]:$att_satus['type']).'</td>
    <td></td>
    <td>
    <input type="hidden" name="f_date[]" value="'.$att_satus['from']['date'].'" />
    <input type="hidden" name="f_session[]" value="'.$att_satus['from']['session'].'" />
    <input type="hidden" name="t_date[]" value="'.$att_satus['to']['date'].'" />
    <input type="hidden" name="t_session[]" value="'.$att_satus['to']['session'].'" />
    <input type="hidden" name="leave_type[]" value="'.$att_satus['type'].'" />
    <button type="submit" name="submit" class="btn btn-lg btn-block btn-danger" value="'.$counter.'"> Go </button></td>
    </tr>';

    $counter++;
    }
    else if($row_request[0] && $row_request[1]==0){
    $result='<tr >
    <td height="35">'.$date_label.' '.$session_label.'</td>
    <td>'.($opt_str[$att_satus['type']]?$opt_str[$att_satus['type']]:$att_satus['type']).'</td>
    <td>Waiting for Approval</td>
    <td>
    <button type="button" name="submit" class="btn btn-lg btn-block btn-info" onclick="callReceipt('.$row_request[0].')" value="'.$row_request[0].'"> Print </button></td>
    </tr>';
    }


    }
    return array($counter,$result);
    }

        ?>



       <div class="col-xs-12" id="req_emsg"></div>
         </form>
           </div>


           <div class="col-xs-12" ><button class="btn btn-info btn-lg btn-block" id="print_btn" onclick="print_receipt(1)" name="Submit" type="button" value="Print" style="display:none;">Print Receipt</button></div>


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



  </section>
  
</div>
  <div id="print_container"></div>
</body>
</html>
