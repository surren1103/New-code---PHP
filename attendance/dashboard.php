<?
session_start();
if(!$_SESSION['myusername_login']){
header("location:logout");
}
$a_username=$_SESSION['myusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
$st_id=$_SESSION['current_staffid'];
$session_id=$_SESSION['current_session'];
$session_type=$_SESSION['current_stype'];

//////////////Log////////////
include_once('config.php');
include_once('log.php');
include_once('menu_widget.php');
date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_dt=date("Y-m-d H:i:s");
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
$menu_details=menu_widget("dashboard.php");

$today_date=date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en"  oncontextmenu="return false;">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?PHP echo $menu_details[0] ?></title>
<?PHP echo $menu_details[1] ?>
<link rel="stylesheet" type="text/css" href="css/receipt.css?v=3" media="print"/>
<style>

@media screen  {
#print_container{ display:none; }
}
.lr_title{font-size:18px; color:#fff; text-align:left; padding:10px 10px; border-bottom: dotted 1px #F4F4F4; background-color:#D2259F;}
.leave_request{ border-bottom: dotted 1px #F4F4F4; margin: 0px; padding:8px 10px; }
.leave_request_id{ font-size:16px; font-weight:bold; padding:0px; margin:0px; }
.leave_request_status{ font-size:14px; padding:0px; margin:0px; }.title .value{ font-size:18px;  line-height:28px; }
.chart p{margin:0px;}
</style>
</head>
<body>
  <div id="hidden_print">
  <section id="container" >
  <?PHP echo $menu_details[2] ?>
   <aside class="left-container">
     <?
     if($menu_details[4])
     echo $menu_details[4]; ?>


      <div class="col-xs-12">
    <section class="panel">
   <div class="panel-body">
      <div class="form form-horizontal tasi-form">
<div class="form">
<?
$leave_request_status='';
$lallow=0;
if($st_id && $session_id && $session_type=='staff'){
 $sql_search="SELECT A.staff_id, A.staff_name, A.staff_initial, A.staff_title, A.staff_gender, A.job_category, B.staff_image, B.created_dt, A.att_category  FROM staff_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id WHERE A.del=1 AND A.id='$st_id' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1 AND B.staff_id='$st_id' AND B.id='$session_id' ";
 $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
 if( mysqli_num_rows($result_search)>0)
 $lallow=1;
}
else if($st_id && $session_id && $session_type=='student'){
  $sql_search="SELECT A.register_no, A.student_name, A.student_initial, A.student_title, A.student_gender, A.course_id, B.staff_image, B.created_dt, A.academic_year FROM student_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id WHERE A.del=1 AND A.id='$st_id' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1 AND B.staff_id='$st_id' AND B.id='$session_id' ";
  $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
  if( mysqli_num_rows($result_search)>0)
  {
    $lallow=2;

      $row_search=mysqli_fetch_array($result_search);
      $staff_id=$row_search[0];
      $staff_name=$row_search[1];
      $staff_initial=$row_search[2];
      $staff_title=$row_search[3];
      $staff_gender=$row_search[4];
      $course_id=$row_search[5];
      $staff_image=$row_search[6];
      $created_dt=$row_search[7];
      $academic_year=$row_search[8];
      include_once('student_attendance.php');
      $late_permission=getLPTime();
      $row_btch=getIBatch($staff_id);
  }
}

if($lallow==1)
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

  include_once('staff_attendance.php');
  ///////////////////Get Attendance Setup/////////////////////
  $leave_ava_month=date('Y-m-d');
  $late_permission=getLPTime($att_category);
  $available_leave=getAvailableLeave($st_id, $leave_ava_month, $late_permission);

  $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  B.name FROM staff_designation_tb AS A INNER JOIN  staff_desg_master AS B ON A.designation=B.id WHERE A.del=1 AND A.is_academic=1 AND A.staff_id='$st_id'  AND A.from_date<='$leave_ava_month' AND (A.to_date>='$leave_ava_month' OR  A.to_date='0000-00-00') AND B.del=1 ORDER BY A.id ASC"));
  $job_designation=$row_cat[0];
  $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  B.name FROM staff_designation_tb AS A INNER JOIN  staff_dept_master AS B ON A.department=B.id WHERE A.del=1 AND A.is_academic=1 AND A.staff_id='$st_id'  AND A.from_date<='$leave_ava_month' AND (A.to_date>='$leave_ava_month' OR  A.to_date='0000-00-00') AND B.del=1 ORDER BY A.id ASC"));
  $job_department=$row_cat[0];
  if($job_designation=='')
  {
  $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  edu_setup_tb WHERE category="Category"  AND id="'.$job_category.'" ORDER BY category_order ASC'));
  $job_designation=$row_cat['category_name'];
  }


  $current_date=date('Y-m-d');
  if($late_permission['payroll_start']=='')
  $late_permission['payroll_start']='01';
  $current_day=date('Y-m-',strtotime($current_date." -1 month")).$late_permission['payroll_start'];
  $date_str=floor((strtotime($current_date)-strtotime($current_day." +1 month"))/86400);
  $attsflag=0; 
  if(((strtotime($current_date)>strtotime($current_day) && $date_str<10) || $staff_id=='30119') && $attsflag==1)
  {
  if($late_permission['payroll_start']=='01')
  {
       $cl_month=date('Y-m',strtotime($current_date." -1 month")).'-'.$late_permission['payroll_start'];
       $req_from_month=date('Y-m-d',strtotime($cl_month));
       $req_to_month=date('Y-m-t',strtotime($req_from_month));
       $current_month=date('M Y',strtotime($req_from_month));
  }
  else
  {
  if(strtotime($current_day.'+1 month')>strtotime($current_date))
  $cl_month=date('Y-m',strtotime($current_day.'-1 month')).'-'.$late_permission['payroll_start'];
  else
  $cl_month=date('Y-m',strtotime($current_day)).'-'.$late_permission['payroll_start'];
  $req_from_month=date('Y-m-d',strtotime($cl_month));
  $req_to_month=date('Y-m-d',strtotime($req_from_month." +1 month -1 day"));

  $current_month=date('M',strtotime($req_from_month)).' - '.date('M Y',strtotime($req_to_month));
  if(date('m',strtotime($req_from_month))==12)
  $current_month=date('M Y',strtotime($req_from_month)).' - '.date('M Y',strtotime($req_to_month));
  }
  $attendance_statement=callAttendanceStatment($st_id,$staff_id,$req_from_month,$req_to_month,$late_permission,$job_category);


  $final_attendance_status='<div id="container" style="min-height:400px; height:auto;">
    <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%">
    <tbody><tr> <td  valign="top"><div id="top">
      <table border="0" cellpadding="0" cellspacing="0" width="100%">
    <tbody><tr><td height="92" valign="middle" align="center"><p class="company">Adhiparasakthi </p>
<p class="company1">Dental College & Hospital</p>
      <p class="address"> (A Unit of ACMEC Trust)</p>
      <p class="address1"> Melmaruvathur, Tamil Nadu - 603319.</p></td>
      </tr></tbody></table>
      </div></td>
    </tr>
    <tr><td height="40"align="center" valign="middle" ><br><p class="receipt">Attendance Statement </p> <p class="name" style="padding:5px;"><strong>'.(date('mY',strtotime($req_from_month))==date('mY',strtotime($req_to_month))?date('F Y',strtotime($req_from_month)):date('d M Y',strtotime($req_from_month)).' to '.date('d M Y',strtotime($req_to_month))).'</strong></p></td></tr>
    <tr><td  align="left" valign="middle" ><p class="content3" style="padding:5px;">Generated on '.date('d-m-Y h:i a',strtotime($a_user_dt)).'</p></td></tr>
    <tr> <td  > <p class="name" style="padding:5px; font-size:11px;"><strong>'.stripslashes($staff_name).'</strong><br>'.$staff_id.' | '.stripslashes($job_designation).' | '.stripslashes($job_department).' </p>  </td>
    </tr>
    <tr><td height="30" align="left" valign="top">'.$attendance_statement.'</td></tr>
    <tr> <td >
    <table border="0" cellpadding="0" cellspacing="0" width="100%" height="65">
    <tbody>
    <tr>
    <td align="left" width="50%" valign="bottom"><p class="content">Staff Sign</p></td>
      <td align="center" width="50%" valign="bottom"><p class="content"></p></td>
    </tr>
    </tbody></table>
    <table border="0" cellpadding="0" cellspacing="0" width="100%" height="65">
    <tbody>
    <tr>
    <td align="left" width="50%" valign="bottom"><p class="content">Attendance Dept. Sign </p></td>
      <td align="center" width="50%" valign="bottom"><p class="content">Authorized Sign</p></td>
    </tr>
    </tbody></table>

</td>
    </tr>

    <tr><td height="30" align="left" valign="bottom" style="bottom-border:dotted 1px #f4f4f4;">
<p class="fees_table name-small"> Knowledge coming from experience is more important than knowledge coming from education alone. - Amma</p> </td></tr>
<tr><td height="40" align="left" valign="bottom" style="bottom-border:dotted 1px #f4f4f4;"> - </td></tr>
    </tbody></table>
  </div>';


  echo '<div class="col-xs-12 nopadding r-menu"> <div class="col-xs-12">
  <button type="button" class="btn btn-danger btn-lg btn-block" onclick="callPrintRequest(\'Attendance Statement\'); window.print();" style="background:#9C1E31; padding:20px; border:none;">
  <span class="pull-left"> &nbsp; Print :  <strong > '.$current_month.'</strong> Attendance Statements</span>
  </button>
  </br>
  </div></div>';
}
}
function callAttendanceStatment($st_id,$staff_id,$req_from_month,$req_to_month,$late_permission,$job_category)
{

  $att_from_date=strtotime($req_from_month);
  $att_to_date=strtotime($req_to_month);
  $lop_list=calDefaulterPending($st_id,$staff_id,$late_permission,$req_from_month,$req_to_month,1);

  $sql_she="SELECT stmt_option FROM att_statement WHERE del=1  AND staff_cat ='$job_category'  AND a_status ='1' ";
  $result_she=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_she);
  while(($row_she=mysqli_fetch_array($result_she))!=false)
  $leave_option_list[]=$row_she['stmt_option'];
  $calculate_period=0;
  if(in_array('periods_attended_allocated',$leave_option_list)==true)
  $calculate_period=1;




  $leave_type_list=array('a' => 'Absent', 'la' => 'Late', 'pe'=>'permission', 'p' =>'Present');
  /* draw table */
  $calendar = '<table cellpadding="3" cellspacing="0" border="0" class="table table-bordered" width="100%">';
  $calendar.= '<thead>
  <tr bgcolor="#f4f4f4">
  <th width="14.28%" height="30">Su</th>
  <th width="14.28%">Mo</th>
  <th width="14.28%">Tu</th>
  <th width="14.28%">We</th>
  <th width="14.28%">Th</th>
  <th width="14.28%">Fr</th>
  <th width="14.28%">Sa</th>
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
    $calendar.= '<td style="height:30px;">&nbsp;</td>';
    $days_in_this_week=$days_in_this_week+1;
  }

  /* keep going with days.... */
    $cur_date=date('Y-m-d',$att_from_date);
    $total_att_array=array();



    for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($cur_date.' +1 day'))))
    {
    $cur_date=date('Y-m-d',$m);
    $day_no=date('d',$m);
    $attendance_status1=getAttendance($st_id,$staff_id,$cur_date,$late_permission);
    $attendance_status=modifiedAttendance($st_id,$staff_id,$cur_date,$late_permission,$attendance_status1,1);
    $staff_period=array('m' => 0 , 'e' => 0);
    if($calculate_period==1)
    $staff_period=getStaffPeriod($st_id, $cur_date);
    $total_att_array['allocated_prd']+=($staff_period['m']+$staff_period['e']);
    $total_att_array['le_allocated_prd']+=($staff_period['le']['m']+$staff_period['le']['e']);
    $total_att_array['cl_allocated_prd']+=($staff_period['cl']['m']+$staff_period['cl']['e']);
    $total_att_array['la_allocated_prd']+=($staff_period['la']['m']+$staff_period['la']['e']);
    $acmd='';
    $acmd_tmp='';
    $att_status=$attendance_status['s'];
    if(strtolower($attendance_status['s'])=='h')
    {
      $attendance_status['m']="h";
      $attendance_status['e']="h";
      if($attendance_status['h_str'] && $attendance_status['msinfo']=='')
      $attendance_status['msinfo']=$attendance_status['h_str'];
      if($attendance_status['msinfo']=='')
      $attendance_status['msinfo']='HW';
    }

    if(in_array($m,$lop_list['m'])==true && in_array($m,$lop_list['e'])==true)
     $attendance_status['msinfo']='Ab';
    else if(in_array($m,$lop_list['m'])==true)
     $attendance_status['msinfo']='<span style="FN:Ab';
    else if(in_array($m,$lop_list['e'])==true)
     $attendance_status['msinfo']='AN:Ab';


     if(in_array($m,$lop_list['m'])==true)
     {
       $attendance_status['m']='a';
       $total_att_array['absent']+=0.5;
       $total_att_array['total']+=0.5;
     }
     else {
        if($attendance_status['m']=='la')
        $total_att_array['late']+=1;
        if($attendance_status['m']=='pe')
        $total_att_array['per']+=1;
        if($attendance_status['m']=='a')
        $total_att_array['absent']+=0.5;
        if($attendance_status['attopt']['m']=='od')
        $total_att_array['od']+=0.5;
        else if($attendance_status['m']=='le' && $attendance_status['attopt']['m']=='cl')
        $total_att_array['cl']+=0.5;
        else if($attendance_status['m']=='le' && $attendance_status['attopt']['m']=='el')
        $total_att_array['el']+=0.5;
        else if($attendance_status['m']!='h')
        {
        $total_att_array['present']+=0.5;
        $total_att_array['attended_prd']+=$staff_period['m'];

        $total_att_array['le_attended_prd']+=$staff_period['le']['m'];
        $total_att_array['cl_attended_prd']+=$staff_period['cl']['m'];
        $total_att_array['la_attended_prd']+=$staff_period['la']['m'];

        }
        if($attendance_status['m']!='h')
        $total_att_array['total']+=0.5;

        if($attendance_status['msrc']=='lr')
        $total_att_array['app_frm_leave']+=0.5;
        else if($attendance_status['msrc']=='dr')
        $total_att_array['app_frm_defaulter']+=0.5;
        else if($attendance_status['msrc']=='pr')
        $total_att_array['app_frm_permission']++;

        if($attendance_status['m']=='pe' && $attendance_status['msrc']=='dr')
        $total_att_array['app_post_permission']++;
        else if($attendance_status['m']=='a' && $attendance_status['msrc']=='dr')
        $total_att_array['app_post_defaulter']+=0.5;
      }
      if(in_array($m,$lop_list['e'])==true)
      {
        $attendance_status['e']='a';
        $total_att_array['absent']+=0.5;
        $total_att_array['total']+=0.5;
      }
      else {
        if($attendance_status['e']=='la')
        $total_att_array['late']+=1;
        if($attendance_status['e']=='pe')
        $total_att_array['per']+=1;
        if($attendance_status['e']=='a')
        $total_att_array['absent']+=0.5;
        if($attendance_status['attopt']['e']=='od')
        $total_att_array['od']+=0.5;
        else if($attendance_status['e']=='le' && $attendance_status['attopt']['e']=='cl')
        $total_att_array['cl']+=0.5;
        else if($attendance_status['e']=='le' && $attendance_status['attopt']['e']=='el')
        $total_att_array['el']+=0.5;
        else if($attendance_status['e']!='h')
        {
        $total_att_array['present']+=0.5;
        $total_att_array['attended_prd']+=$staff_period['e'];

        $total_att_array['le_attended_prd']+=$staff_period['le']['e'];
        $total_att_array['cl_attended_prd']+=$staff_period['cl']['e'];
        $total_att_array['la_attended_prd']+=$staff_period['la']['e'];
        }
        if($attendance_status['e']!='h')
        $total_att_array['total']+=0.5;

        if($attendance_status['esrc']=='lr')
        $total_att_array['app_frm_leave']+=0.5;
        else if($attendance_status['esrc']=='dr')
        $total_att_array['app_frm_defaulter']+=0.5;
        else if($attendance_status['esrc']=='pr')
        $total_att_array['app_frm_permission']++;

        if($attendance_status['e']=='pe' && $attendance_status['esrc']=='dr')
        $total_att_array['app_post_permission']++;
        else if($attendance_status['e']=='a' && $attendance_status['esrc']=='dr')
        $total_att_array['app_post_defaulter']+=0.5;

      }
        $total_att_array['app_frm_permission']+=$attendance_status['pe'];
        $att_status=call_attendance_flag($attendance_status['m'],$attendance_status['e']);
        ///  echo '<br>'.$cur_date.':'.$attendance_status['m'].'-'.$attendance_status['e'];
        $total_att_array['per']+=$attendance_status['pe'];

        if($attendance_status['msinfo'])
        $acmd='<p style="font-size:10px; margin:0px; padding:0px; color:#333;">'.$attendance_status['msinfo'].'</p>';






    $calendar.= '<td valign="top"  style="height:30px;" >';
      /* add in the day number */
      $calendar.= '<p style="font-size:10px; margin:0px; padding:0px; color:#666;">'.$day_no.'</p>';

      $calendar.= '<p style="font-size:13px; margin:0px; padding:0px;">'.strtoupper(strtolower($att_status)).'</p>'.$acmd;

    $calendar.= '</td>';
    if(($present_day == 6) && ($day_count+1) !=($days_in_month))
 {
      $calendar.= '</tr>';
      if(($day_count+1) !=$days_in_month)
   {
        $calendar.= '<tr>';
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
      $calendar.= '<td style="height:30px;">&nbsp;</td>';
   }
}

  /* final row */
  $calendar.= '</tr>';


  /* end the table */
  $calendar.= '</tbody></table>';


  $b_minimum_late=$late_permission['o']['minimum_late'];
  $b_l_lop=$late_permission['o']['l_lop'];
  $b_late_deduct=$late_permission['o']['late_deduct'];
  $b_l_lop_type=$late_permission['o']['l_lop_type'];
  $b_minimum_permission=$late_permission['o']['minimum_permission'];
  $b_p_lop=$late_permission['o']['p_lop'];
  $b_p_lop_type=$late_permission['o']['p_lop_type'];

  $total_att_working_days=$total_att_array['total']+0;
  $total_att_present=$total_att_array['present']+0;
  $total_att_cl=$total_att_array['cl']+0;
  $total_att_el=$total_att_array['el']+0;
  $total_att_od=$total_att_array['od']+0;
  $total_att_absent=$total_att_array['absent']+0;
  $total_att_permission=$total_att_array['per']+0;
  $total_att_late=$total_att_array['late']+0;


  $total_req_from_leave=$total_att_array['app_frm_leave']+0;
  $total_req_from_defaulters=$total_att_array['app_frm_defaulter']+0;
  $total_req_from_permission=$total_att_array['app_frm_permission']+0;
  $total_allocated_prd=$total_att_array['allocated_prd']+0;
  $total_attended_prd=$total_att_array['attended_prd']+0;
  $total_allocated_prd_theory=$total_att_array['le_allocated_prd']+0;
  $total_allocated_prd_clinic=$total_att_array['cl_allocated_prd']+0;
  $total_allocated_prd_lab=$total_att_array['la_allocated_prd']+0;



  $total_attended_prd_theory=$total_att_array['le_attended_prd']+0;
  $total_attended_prd_clinic=$total_att_array['cl_attended_prd']+0;
  $total_attended_prd_lab=$total_att_array['la_attended_prd']+0;



  $total_req_post_defaulters=$total_att_array['app_post_defaulter']+0;
  $total_req_post_permission=$total_att_array['app_post_permission']+0;




  $monthly_lop=$total_att_absent;
  $monthly_permission=$total_att_permission;
  if($b_minimum_late!=0 && $total_att_late>$b_minimum_late)
  {
  $total_late=$total_att_late-$b_minimum_late;
  $monthly_late_count=0;
  if($b_l_lop_type=='each')
  $monthly_late_count=floor($total_late/$b_minimum_late);
  else
  $monthly_late_count=$total_late;

  $monthly_late_count=($monthly_late_count*$b_l_lop);
  if($b_late_deduct=='permission')
  $monthly_permission+=$monthly_late_count;
  else
  $monthly_lop+=$monthly_late_count;
  }

  if($b_minimum_permission!=0 && $monthly_permission>$b_minimum_permission)
  {
  $total_permission=$monthly_permission-$b_minimum_permission;
  if($b_p_lop_type=='each')
  $monthly_permission_count=floor($total_permission/$b_minimum_permission);
  else
  $monthly_permission_count=$total_permission;
  $monthly_lop+=($monthly_permission_count*$b_p_lop);
  }

$calendar.='
<p style="font-size:10px;">
<strong>Note:</strong> &nbsp;
<strong>X</strong> &nbsp;Present &nbsp; | &nbsp;
<strong>L</strong> &nbsp;Leave &nbsp; | &nbsp;
<strong>A</strong> &nbsp;Absent &nbsp; | &nbsp;
<strong>H</strong> &nbsp;Holiday &nbsp; | &nbsp;<br>
<strong>/</strong> &nbsp;FN Present &nbsp; | &nbsp;
<strong>\\</strong> &nbsp;AN Present &nbsp; | &nbsp;
<strong>Pr</strong> &nbsp;Present &nbsp; | &nbsp;<br>
<strong>Ab</strong> &nbsp;Absent &nbsp; | &nbsp;
<strong>Pe</strong> &nbsp;Permission &nbsp; | &nbsp;
<strong>La</strong> &nbsp;Late &nbsp;
</p>
<table  style="margin:0px;"  cellpadding="3" cellspacing="0" border="0" class="table table-bordered" width="80%">
'.(in_array('periods_attended_allocated',$leave_option_list)==true?'
<tr>
<td height="20" align="left" valign="top" class="name_size" width="70%"> Periods Attended/Allocated</br>
Theory: '.$total_attended_prd_theory.'/'.$total_allocated_prd_theory.' | Clinical: '.$total_attended_prd_clinic.'/'.$total_allocated_prd_clinic.'<br>Lab: '.$total_attended_prd_lab.'/'.$total_allocated_prd_lab.' </td>
<td align="right" valign="top" class="name_size" width="30%"> <strong>'.$total_attended_prd.'/'.$total_allocated_prd.'</strong> &nbsp; &nbsp; </td>
</tr>
':'').
(in_array('deputation_periods',$leave_option_list)==true?'
<tr>
<td height="20" align="left" valign="top" class="name_size" width="70%"> Deputation Periods</td>
<td align="right" valign="top" class="name_size" width="30%"> <strong>-</strong> &nbsp; &nbsp; </td>
</tr>
':'').
(in_array('od',$leave_option_list)==true?'
<tr>
<td height="20" align="left" valign="top" class="name_size" width="70%"> OD</td>
<td align="right" valign="top" class="name_size" width="30%"> <strong>'.$total_att_od.'</strong> &nbsp; &nbsp; </td>
</tr>
':'').
(in_array('non_fp_punch',$leave_option_list)==true?'
<tr>
<td height="20" align="left" valign="top" class="name_size" width="70%"> Non FP Punch - Modified (days)</td>
<td align="right" valign="top" class="name_size" width="30%"> <strong>'.$total_req_from_defaulters.'</strong> &nbsp; &nbsp; </td>
</tr>
':'').
(in_array('pre_approval',$leave_option_list)==true?'
<tr>
<td height="20" align="left" valign="top" class="name_size" width="70%"> Pre Approval - Leave/Permission</td>
<td align="right" valign="top" class="name_size" width="30%"> <strong>'.$total_req_from_leave.'/'.$total_req_from_permission.'</strong> &nbsp; &nbsp; </td>
</tr>
':'').
(in_array('post_approval',$leave_option_list)==true?'
<tr>
<td height="20" align="left" valign="top" class="name_size" width="70%"> Post Approval - Leave/Permission</td>
<td align="right" valign="top" class="name_size" width="30%"> <strong>'.$total_req_post_defaulters.'/'.$total_req_post_permission.'</strong> &nbsp; &nbsp; </td>
</tr>
':'').'
</table>
<p style="font-size:8px; padding:0px; margin:0px;">  &nbsp; </p>
<table  style="margin:0px;"  cellpadding="3" cellspacing="0" border="0" class="table table-bordered" width="80%">
'.(in_array('total_working',$leave_option_list)==true?'
<tr>
<td height="20" align="left" valign="top" class="name_size" width="70%">No. of Working Days</td>
<td align="right" valign="top" class="name_size" width="30%"> <strong>'.$total_att_working_days.'</strong> &nbsp; &nbsp; </td>
</tr>
':'').
(in_array('present',$leave_option_list)==true?'
<tr>
<td height="20" align="left" valign="top" class="name_size" width="70%"> Present</td>
<td align="right" valign="top" class="name_size" width="30%"> <strong>'.$total_att_present.'</strong> &nbsp; &nbsp; </td>
</tr>
':'').
(in_array('leave',$leave_option_list)==true?'
<tr>
<td height="20" align="left" valign="top" class="name_size" width="70%"> Total Leave(s) <br>
 CL '.$total_att_cl.' | EL '.$total_att_el.' | LOP '.$total_att_absent.' </td>
<td align="right" valign="top" class="name_size" width="30%"> <strong>'.($total_att_cl+$total_att_el+$total_att_absent).'</strong> &nbsp; &nbsp; </td>
</tr>
':'').
(in_array('late',$leave_option_list)==true?'
<tr>
<td height="20" align="left" valign="top" class="name_size" width="70%"> Late</td>
<td align="right" valign="top" class="name_size" width="30%"> <strong>'.$total_att_late.'</strong> &nbsp; &nbsp; </td>
</tr>
':'').
(in_array('permission',$leave_option_list)==true?'
<tr>
<td height="20" align="left" valign="top" class="name_size" width="70%"> Permission</td>
<td align="right" valign="top" class="name_size" width="30%"> <strong>'.$total_att_permission.'</strong> &nbsp; &nbsp; </td>
</tr>
':'').
(in_array('lop',$leave_option_list)==true?'

<tr>
<td height="20" align="left" valign="top" class="name_size" width="70%"> LOP Deduction (days)</td>
<td align="right" valign="top" class="name_size" width="30%"> <strong>'.$monthly_lop.'</strong> &nbsp; &nbsp; </td>
</tr>
':'').' </table>';




return $calendar;

}
function getStaffPeriod($st_id, $att_date)
{
  $fresult=array('m' => 0 , 'e' => 0);
  $day=strtolower(date('l',strtotime($att_date)));
  //echo '<br>'.$att_date.'<br>';
  $row_academic_aca=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, academic_events, comments, course_type FROM  academic_calender_tb where  academic_date='$att_date'   AND del=1"));
  $academic_events =$row_academic_aca['academic_events']; 
  $academic_class_list=$row_academic_aca['course_type'];
  $academic_class_array=explode(',,,',$academic_class_list);
  
    
  $academic_events=strtolower(substr($academic_events,0,7));
  
  $sql_tsub="SELECT  DISTINCT(A.subject_id), A.course_id, A.academic_year, A.current_year, A.academic_type,  A.period, B.course_name   FROM timetable_tb AS A INNER JOIN basic_setup_course_tb AS B ON A.course_id=B.id  WHERE A.del=1 AND A.t_day='$day'  AND (A.staff_id='$st_id' OR A.staff_id LIKE '$st_id,%' OR A.staff_id LIKE '%,$st_id' OR A.staff_id LIKE '%,$st_id,%') AND A.from_date<='$att_date' AND (A.to_date='0000-00-00' OR A.to_date>='$att_date' ) AND B.del=1 ORDER BY A.period ASC";
  $result_tsub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_tsub);
  $trow=mysqli_num_rows($result_tsub);
  if($trow>0){
  while(($row_tt=mysqli_fetch_array($result_tsub))!=false)
  {
    $tt_subject_id=$row_tt[0];
    $tt_course_id=$row_tt[1];
    $tt_academic_year=$row_tt[2];
    $tt_current_year=$row_tt[3];
    $tt_academic_type=$row_tt[4];
    $tt_period=$row_tt[5];
    $tt_course=$row_tt[6];
  
    $class_contain=0;
    if($academic_class_list=='' || in_array($tt_course,$academic_class_array)==true)
    $class_contain=1;
      
   if(($academic_events=='working' && $class_contain==1) ||  ($academic_events=='holiday' && $class_contain==0) || $row_academic_aca['id']=='')
   {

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
  }
return $fresult;
}
?>



     <div class="col-xs-12 nopadding <?PHP if($menu_details[4]=='') echo "paddingt-70"; ?>">

<div class="col-xs-6">

<?

  if($lallow==1)
  {



    $lp_month=$late_permission['payroll_start'];
    if($lp_month=='')
    $lp_month='01';

    ///////////////////Get Remaining CL EL OD/////////////////////
    $available_cl=$available_leave['a_cl'];
    $available_el=$available_leave['a_el'];
    $available_od=$available_leave['a_od'];
    $available_off=$available_leave['a_off'];

    $m_total_cl=$available_leave['m_cl'];
    $m_total_el=$available_leave['m_el'];
    $m_total_od=$available_leave['m_od'];
    
    /*$available_cl1=$available_cl;
    if($available_cl!='Unlimited' && $available_cl>0)
    {
    $available_cl1=$available_cl-$m_total_cl;
    if($available_cl1<0)
    $available_cl1=0;
    }
    $available_cl=$available_cl1;*/
    
    if($late_permission['o']['allow_leave']==1 && $late_permission['o']['max_leave']==1 && $available_cl!='Unlimited'){
        if($m_total_cl>=1)
        $available_cl=0;
        else
        $available_cl=1-$m_total_cl;
    }
    
    $total_leave=0;
    if($available_cl!='Unlimited')
      $total_leave+=$available_cl;
    if($available_el!='Unlimited')
      $total_leave+=$available_el;
    if($available_od!='Unlimited')
      $total_leave+=$available_od;
    if($available_off!='Unlimited')
      $total_leave+=$available_off;
if($late_permission['payroll_start']=='01')
$att_month_label=date('M Y',strtotime($leave_ava_month));
else
{
if(date('d',strtotime($leave_ava_month))>=$lp_month)
$att_month_label=date('M',strtotime($leave_ava_month)).' - '.date('M Y',strtotime($leave_ava_month." +1 month "));
else
$att_month_label=date('M',strtotime($leave_ava_month." -1 month ")).' - '.date('M Y',strtotime($leave_ava_month));
}
$permission_count=$late_permission['min_permission']+0;
$late_count=$late_permission['min_late']+0;

    echo '<div class="panel terques-chart" style="background-color:#77509F;">
    <div class="chart-tittle" style="background-color:#502D74;">
        <h3 class="title" style="margin:0px;" ><strong>Leave Available</strong> <span class="value">   '. $att_month_label.' </span></h3>

    </div>
        <div class="panel-body" style="height: 250px; overflow-y: auto;">
            <div class="chart">

            <table class="table table-bordered" >
            <thead>
            <tr>
            <th height="30" width="60%" class="text-left">Leave Type</th>
            <th width="40%" class="text-center">Available </th>
            </tr>
            </thead>
            <tbody>
            <tr>
            <td class="text-left"><p style="font-size:18px;">OD</p></td>
            <td><p style="font-size:18px; font-weight:bold;">'.$available_od.'</p></td>
            </tr>
            <tr>
            <td class="text-left"><p style="font-size:18px;">CL</p></td>
            <td><p style="font-size:18px; font-weight:bold;">'.$available_cl.'</p></td>
            </tr>
            <tr>
            <td class="text-left"><p style="font-size:18px;">EL</p></td>
            <td><p style="font-size:18px; font-weight:bold;">'.$available_el.'</p></td>
            </tr>
            <tr>
            <td class="text-left"><p style="font-size:18px;">OFF</p></td>
            <td><p style="font-size:18px; font-weight:bold;">'.$available_off.'</p></td>
            </tr>
            <tr>
            <td class="text-left"><p style="font-size:18px;">Total</p></td>
            <td><p style="font-size:18px; font-weight:bold;">'.$total_leave.'</p></td>
            </tr>
            </tbody>
            </table>

            </div>
            </div>
            </div>';



          $status_string=array(
            '0'=>'<span style="color:#FFF; background:#FD9000; padding:2px 5px; display:inline;">Pending</span>',
            '1' => '<span style="color:#FFF; background:#337100; padding:2px 5px; display:inline;">Approved</span>',
            '2' => '<span style="color:#FFF; background:#D20000; padding:2px 5px; display:inline;">Rejected</span>',
            '3' => '<span style="color:#FFF; background:#FD00D5; padding:2px 5px; display:inline;">Cancelled</span>');
          $request_sdate= date('Y-m-d',strtotime(' -'.$late_permission['leave_apply'].' day'));
          ///////////////////////Leave Request///////////////////////
          $sql_fee="SELECT * FROM 	att_leave_request  where del=1 AND staff_id='$st_id' AND status<'4'  ORDER BY created_dt DESC LIMIT 0,5";
          $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
          if(mysqli_num_rows($result_fee)>0)
          {
            $leave_request_status.='<p class="lr_title">Leave Request</p>';
            while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
            {
              $r_id=$row_fee['id'];
              $request_id=$row_fee['request_id'];
              $from_date=$row_fee['from_date'];
              $to_date=$row_fee['to_date'];
              $leave_type=$row_fee['leave_type'];
              $l_comments=$row_fee['comments'];
              $l_status=$row_fee['status'];
              $req_session='';
              $leave_date_string='';
              $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM att_leave_request_more WHERE del=1 AND request_id='$r_id' ");
              while(($row_leave=mysqli_fetch_array($sql_leave))!=false)
              {
                $req_date=$row_leave['req_date'];
                $r_session=$row_leave['r_session'];
                $r_att=$row_leave['r_att'];
                $m_att=$row_leave['m_att'];

                $leave_date_string.=date('d M',strtotime($req_date)).(strtolower($r_session)!='fullday'?' ('.ucwords(substr($r_session,0,1)).')':'')." : ".(($r_att==$m_att || $l_status!=1)? $r_att.', ' : '<del>'.$r_att.'</del> '.$m_att.', ');
              }
              if($leave_date_string)
              $leave_date_string=substr($leave_date_string,0,-2);

              $leave_request_status.='<div class="heading leave_request" >
              <p class="leave_request_id" >LR'.$request_id.(trim($leave_type)?' | '.$leave_type:'').'</p>
              <p class="leave_request_status">  '.$status_string[$l_status].' '.$leave_date_string.(trim($l_comments)?'<br>'.$l_comments:'').'</p>
              </div>
              ';
           }
          }

          ///////////////////////Permission Request///////////////////////
          $sql_fee="SELECT * FROM att_permission_request  where del=1 AND staff_id='$st_id' AND status<'4' ORDER BY created_dt DESC LIMIT 0,5";
          $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
          if(mysqli_num_rows($result_fee)>0)
          {
            $leave_request_status.='<p class="lr_title">Permission Request</p>';
            while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
            {
              $r_id=$row_fee['id'];
              $request_id=$row_fee['request_id'];
              $from_date=$row_fee['from_date'];
              $to_date=$row_fee['to_date'];
              $leave_type=$row_fee['p_type'];
              $l_comments=$row_fee['comments'];
              $l_status=$row_fee['status'];


              $date_str=date('d M',strtotime($from_date)).' : '.
              date('h:i a',strtotime($from_date)).' to '.date('h:i a',strtotime($to_date));



              $leave_request_status.='<div class="heading leave_request" >
              <p class="leave_request_id" >PR'.$request_id.' | '.$leave_type.'</p>
              <p class="leave_request_status">  '.$status_string[$l_status].' '.$date_str.(trim($l_comments)?'<br>'.$l_comments:'').'</p>
              </div>
              ';
           }
          }

          ///////////////////////Defaulter Request///////////////////////
          $leave_type_array=array('a'=>'Absent', 'la' => 'Late', 'pe' => 'Permission', 'p' => 'Present');
          $sql_fee="SELECT * FROM 	att_defaulter  where del=1 AND staff_id='$st_id' ORDER BY created_dt DESC LIMIT 0,5";
          $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
          if(mysqli_num_rows($result_fee)>0)
          {
            $leave_request_status.='<p class="lr_title">Defaulter Request</p>';
            while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
            {
              $r_id=$row_fee['id'];
              $request_id=$row_fee['request_id'];
              $from_date=$row_fee['from_date'];
              $to_date=$row_fee['to_date'];
              $leave_type=$row_fee['leave_type'];
              $leave_stype=$row_fee['leave_stype'];
              $l_comments=$row_fee['comments'];
              $l_status=$row_fee['status'];
              $fsession=$row_fee['f_session'];
              $tsession=$row_fee['t_session'];
              $req_session='';
              $date_str='';
              $fsn=$tsn='';



              $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM att_defaulter_more WHERE del=1 AND request_id='$r_id' ORDER BY req_date ASC");
              $leave_date_string='';
              while(($row_leave=mysqli_fetch_array($sql_leave))!=false)
              {
                $req_date=$row_leave['req_date'];
                $r_session=$row_leave['r_session'];
                $r_a_matt=$row_leave['a_matt'];
                $r_a_eatt=$row_leave['a_eatt'];
                $r_m_att=$row_leave['m_att'];
                $r_e_att=$row_leave['e_att'];
                $r_a_info=$row_leave['a_info'];
                $ref_id=$row_leave['id'];

                if($leave_type_array[$r_m_att])
                $r_m_att=$leave_type_array[$r_m_att];
                if($leave_type_array[$r_e_att])
                $r_e_att=$leave_type_array[$r_e_att];
                if($leave_type_array[$r_a_matt])
                $r_a_matt=$leave_type_array[$r_a_matt];
                if($leave_type_array[$r_a_eatt])
                $r_a_eatt=$leave_type_array[$r_a_eatt];

                $leave_date_tmp=($r_a_matt).(($r_a_matt!=$r_a_eatt && ($r_a_eatt))? (($r_a_matt)?" & ":"").($r_a_eatt):"");
                $leave_date_tmp1=($r_m_att).(($r_m_att!=$r_e_att && ($r_e_att))? (($r_m_att)?" & ":"").($r_e_att):"");
                $fdtmp='';
                if($leave_date_tmp==$leave_date_tmp1 || $l_status!=1)
                $fdtmp=$leave_date_tmp1;
                else
                $fdtmp='<del>'.$leave_date_tmp.'</del> '.$leave_date_tmp1;


                $leave_date_string.=date('d M',strtotime($req_date)).(strtolower($r_session)!='fullday'?' ('.ucwords(substr($r_session,0,1)).')':'')." : ".$fdtmp.", ";

              }
              if($leave_date_string)
              $leave_date_string=substr($leave_date_string,0,-2);


              $leave_request_status.='<div class="heading leave_request" >
              <p class="leave_request_id" >DR'.$request_id.' | '.$leave_type_array[$leave_type].' '.($leave_stype?' | '.$leave_stype:'').'</p>
              <p class="leave_request_status">   '.$status_string[$l_status].' '.$leave_date_string.(trim($l_comments)?'<br>'.$l_comments:'').'</p>
              </div>
              ';
           }
          }

  }
  else {

?>
                        <!--new earning start-->
                        <div class="panel terques-chart" style="background-color:#77509F;">
                        <div class="chart-tittle" style="background-color:#502D74;">
                            <h3 class="title" style="margin:0px;" ><strong>Today</strong> <span class="value"> <?PHP echo date('d-m-Y',strtotime($today_date)) ?>     </span></h3>

                        </div>
                            <div class="panel-body" style="height: 250px; overflow-y: auto;">
                                <div class="chart">

                                      <?
/*
                                      $sql_chapter='SELECT event_name, event_place FROM  att_daily_program WHERE del=1 AND event_date="'.$today_date.'" ORDER BY id ASC';
                                      $result_chapter=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_chapter);
                                      if(mysqli_num_rows($result_chapter)>0)
                                      {

                                      while(($row_chapter=mysqli_fetch_array($result_chapter))!=false)
                                      {
                                       $event_name=$row_chapter['event_name'];
                                       $event_place=$row_chapter['event_place'];

                                       echo '<div class="heading">
                                       <strong style="font-size:18px;">'.stripslashes($event_name).'</strong>
                                       <span style="font-size:16px;">'.stripslashes($event_place).'</span>
                                       </div>
                                       ';
                                      }
                                    }*/

                                      ?>


                                </div>
                            </div>
                        </div>
                        <?PHP } ?>
                        <!--new earning end-->  </div>
<div class="col-xs-6">
                        <!--total earning start-->
                  <?PHP      if($lallow==1)
                        {
                          echo '  <div class="panel green-chart" style="background-color:#ad2589;">
                            <div class="chart-tittle" style="background-color:#aa0a80;">
                                <h3 class="title"  style="margin:0px;" ><strong>Status</strong></h3>
                                <span class="value"></span>
                            </div>
                                <div class="panel-body" style="height: 250px; overflow-y: auto; padding:0;">
                                    <div class="chart">'.$leave_request_status.'</div>
                                </div>
                            </div>';
                        }
                        else if($lallow==2 )
                        {
                          $leave_request_status='';
                          $status_string=array(
                            '0'=>'<span style="color:#FFF; background:#FD9000; padding:2px 5px; display:inline;">Pending</span>',
                            '1' => '<span style="color:#FFF; background:#337100; padding:2px 5px; display:inline;">Approved</span>',
                            '2' => '<span style="color:#FFF; background:#D20000; padding:2px 5px; display:inline;">Rejected</span>');
                          $request_sdate= date('Y-m-d',strtotime(' -'.$late_permission['leave_apply'].' day'));


                          ///////////////////////Certificate Request///////////////////////
                          $sql_fee="SELECT * FROM 	certificate_receipt_tb  where del=1 AND student_id='$st_id' ORDER BY created_dt DESC LIMIT 0,5";
                          $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
                          if(mysqli_num_rows($result_fee)>0)
                          {
                            $sql_subc="SELECT * FROM  cer_subcategory_tb WHERE  del=1  ORDER BY c_order ASC";
                            $result_subc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_subc);
                            while(($row_subc=mysqli_fetch_array($result_subc))!=false)
                            {
                              $r_certificate_name=$row_subc['name'];
                              $r_id=$row_subc['id'];
                              $r_certificate_name=stripslashes($r_certificate_name);
                              $final_scat_array[$r_id]=$r_certificate_name;
                            }

                            $leave_request_status.='<p class="lr_title">Certificate Request</p>';
                            while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
                            {
                              $r_id=$row_fee['id'];
                              $request_id=$row_fee['application_no'];
                              $application_date=$row_fee['application_date'];
                              $apply_for=$row_fee['apply_for'];
                              $l_status=$row_fee['status'];
                              $l_comments=$row_fee['comments'];


                              $date_str=date('d M',strtotime($application_date));



                              $leave_request_status.='<div class="heading leave_request" >
                              <p class="leave_request_id" >CR'.$request_id.' | '.$final_scat_array[$apply_for].'</p>
                              <p class="leave_request_status">  '.$status_string[$l_status].'  '.$date_str.(trim($l_comments)?'<br>'.$l_comments:'').'</p>
                              </div>
                              ';
                           }
                          }

                          ///////////////////////Leave Request///////////////////////
                          $sql_fee="SELECT * FROM 	stu_leave_request  where del=1 AND student_id='$st_id'  ORDER BY created_dt DESC LIMIT 0,5";
                          $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
                          if(mysqli_num_rows($result_fee)>0)
                          {
                            $leave_request_status.='<p class="lr_title">Leave Request</p>';
                            while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
                            {
                              $r_id=$row_fee['id'];
                              $request_id=$row_fee['request_id'];
                              $from_date=$row_fee['from_date'];
                              $to_date=$row_fee['to_date'];
                              $leave_type=$row_fee['leave_type'];
                              $l_comments=$row_fee['comments'];
                              $l_status=$row_fee['status'];
                              $req_session='';
                              $leave_date_string='';
                              $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM stu_leave_request_more WHERE del=1 AND request_id='$r_id' ");
                              while(($row_leave=mysqli_fetch_array($sql_leave))!=false)
                              {
                                $req_date=$row_leave['req_date'];
                                $r_session=$row_leave['r_session'];
                                $r_att=$row_leave['r_att'];
                                $m_att=$row_leave['m_att'];

                                $leave_date_string.=date('d M',strtotime($req_date)).(strtolower($r_session)!='fullday'?' ('.ucwords(substr($r_session,0,1)).')':'')." : ".(($r_att==$m_att || $l_status!=1)? $r_att.', ' : '<del>'.$r_att.'</del> '.$m_att.', ');
                              }
                              if($leave_date_string)
                              $leave_date_string=substr($leave_date_string,0,-2);

                              $leave_request_status.='<div class="heading leave_request" >
                              <p class="leave_request_id" >LR'.$request_id.(trim($leave_type)?' | '.$leave_type:'').'</p>
                              <p class="leave_request_status">  '.$status_string[$l_status].' '.$leave_date_string.(trim($l_comments)?'<br>'.$l_comments:'').'</p>
                              </div>
                              ';
                           }
                          }
                          if($row_btch['course_id']){
                            ///////////////////////Permission Request///////////////////////
                            $sql_fee="SELECT * FROM 	stu_permission_request  where del=1 AND student_id='$st_id' ORDER BY created_dt DESC LIMIT 0,5";
                            $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
                            if(mysqli_num_rows($result_fee)>0)
                            {
                              $leave_request_status.='<p class="lr_title">Permission Request</p>';
                              while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
                              {
                                $r_id=$row_fee['id'];
                                $request_id=$row_fee['request_id'];
                                $from_date=$row_fee['from_date'];
                                $to_date=$row_fee['to_date'];
                                $leave_type=$row_fee['p_type'];
                                $l_comments=$row_fee['comments'];
                                $l_status=$row_fee['status'];


                                $date_str=date('d M',strtotime($from_date)).' : '.
                                date('h:i a',strtotime($from_date)).' to '.date('h:i a',strtotime($to_date));



                                $leave_request_status.='<div class="heading leave_request" >
                                <p class="leave_request_id" >PR'.$request_id.' | '.$leave_type.'</p>
                                <p class="leave_request_status">  '.$status_string[$l_status].' '.$date_str.(trim($l_comments)?'<br>'.$l_comments:'').'</p>
                                </div>
                                ';
                             }
                            }

                          ///////////////////////Defaulter Request///////////////////////
                          $leave_type_array=array('a'=>'Absent', 'ab'=>'Absent', 'la' => 'Late', 'pe' => 'Permission', 'p' => 'Present');
                          $sql_fee="SELECT * FROM 	stu_att_defaulter  where del=1 AND student_id='$st_id' ORDER BY created_dt DESC LIMIT 0,5";
                          $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
                          if(mysqli_num_rows($result_fee)>0)
                          {
                            $leave_request_status.='<p class="lr_title">Defaulter Request</p>';
                            while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
                            {
                              $r_id=$row_fee['id'];
                              $request_id=$row_fee['request_id'];
                              $from_date=$row_fee['from_date'];
                              $to_date=$row_fee['to_date'];
                              $leave_type=$row_fee['leave_type'];
                              $leave_stype=$row_fee['leave_stype'];
                              $l_comments=$row_fee['comments'];
                              $l_status=$row_fee['status'];
                              $fsession=$row_fee['f_session'];
                              $tsession=$row_fee['t_session'];
                              $req_session='';
                              $date_str='';
                              $fsn=$tsn='';



                              $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM stu_att_defaulter_more WHERE del=1 AND request_id='$r_id' ORDER BY req_date ASC");
                              $leave_date_string='';
                              while(($row_leave=mysqli_fetch_array($sql_leave))!=false)
                              {
                                $req_date=$row_leave['req_date'];
                                $r_session=$row_leave['r_session'];
                                $r_a_matt=$row_leave['a_matt'];
                                $r_a_eatt=$row_leave['a_eatt'];
                                $r_m_att=$row_leave['m_att'];
                                $r_e_att=$row_leave['e_att'];
                                $r_a_info=$row_leave['a_info'];
                                $ref_id=$row_leave['id'];

                                if($leave_type_array[$r_m_att])
                                $r_m_att=$leave_type_array[$r_m_att];
                                if($leave_type_array[$r_e_att])
                                $r_e_att=$leave_type_array[$r_e_att];
                                if($leave_type_array[$r_a_matt])
                                $r_a_matt=$leave_type_array[$r_a_matt];
                                if($leave_type_array[$r_a_eatt])
                                $r_a_eatt=$leave_type_array[$r_a_eatt];

                                $leave_date_tmp=($r_a_matt).(($r_a_matt!=$r_a_eatt && ($r_a_eatt))? (($r_a_matt)?" & ":"").($r_a_eatt):"");
                                $leave_date_tmp1=($r_m_att).(($r_m_att!=$r_e_att && ($r_e_att))? (($r_m_att)?" & ":"").($r_e_att):"");
                                $fdtmp='';
                                if($leave_date_tmp==$leave_date_tmp1 || $l_status!=1)
                                $fdtmp=$leave_date_tmp1;
                                else
                                $fdtmp='<del>'.$leave_date_tmp.'</del> '.$leave_date_tmp1;


                                $leave_date_string.=date('d M',strtotime($req_date)).(strtolower($r_session)!='fullday'?' ('.ucwords(substr($r_session,0,1)).')':'')." : ".$fdtmp.", ";

                              }
                              if($leave_date_string)
                              $leave_date_string=substr($leave_date_string,0,-2);


                              $leave_request_status.='<div class="heading leave_request" >
                              <p class="leave_request_id" >DR'.$request_id.' | '.$leave_type_array[$leave_type].' '.($leave_stype?' | '.$leave_stype:'').'</p>
                              <p class="leave_request_status">   '.$status_string[$l_status].' '.$leave_date_string.(trim($l_comments)?'<br>'.$l_comments:'').'</p>
                              </div>
                              ';
                           }
                          }
                          }


                            echo '  <div class="panel green-chart" style="background-color:#ad2589;">
                              <div class="chart-tittle" style="background-color:#aa0a80;">
                                  <h3 class="title"  style="margin:0px;" ><strong>Status</strong></h3>
                                  <span class="value"></span>
                              </div>
                                  <div class="panel-body" style="height: 250px; overflow-y: auto; padding:0;">
                                      <div class="chart">'.$leave_request_status.'</div>
                                  </div>
                              </div>';
                        }
                        else
                        { ?>
                        <div class="panel green-chart" style="background-color:#ad2589;">
                        <div class="chart-tittle" style="background-color:#aa0a80;">
                            <h3 class="title"  style="margin:0px;" ><strong>Announcements</strong></h3>
                            <span class="value"></span>
                        </div>
                            <div class="panel-body" style="height: 250px; overflow-y: auto;">
                                <div class="chart">
                                    <div class="heading">

                                      <?

                                      $sql_chapter='SELECT title, description FROM  staff_announcement WHERE del=1 AND from_date<="'.$today_date.'" AND to_date>="'.$today_date.'" AND (a_for="'.$session_type.'" or a_for="all")  ORDER BY from_date DESC';
                                      $result_chapter=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_chapter);
                                      if(mysqli_num_rows($result_chapter)>0)
                                      {

                                      while(($row_chapter=mysqli_fetch_array($result_chapter))!=false)
                                      {
                                       $event_title=$row_chapter['title'];
                                       $event_description=$row_chapter['description'];

                                       echo '<div class="heading">
                                       <strong style="font-size:18px;">'.stripslashes(utf8_decode($event_title)).'</strong>
                                       <span style="font-size:16px;">'.stripslashes($event_description).'</span>
                                       </div>
                                       ';
                                      }
                                      }

                                      ?>

                                    </div>
                                </div>
                            </div>
                        </div>
                        <?PHP } ?>
                        <!--total earning end-->
                    </div>

            </div>             <div class="col-xs-12 nopadding r-menu">

<div class="col-xs-12">

                    <section class="panel">
                                              <div style="height: 250px; overflow-y: auto; background-color:#F4F4F4; padding:15px;">

<?
$sql_check='SELECT * FROM  pages_tb WHERE id="2" AND del=1';
$result_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_check);
$row_check=mysqli_fetch_array($result_check);
$page_id=$row_check['id'];
$a_title=$row_check['page_title'];
$a_description=$row_check['page_content'];
$a_title=stripslashes($a_title);
$a_description=stripslashes($a_description);
echo "<h3 class='title'  style='margin:0px;' ><strong>$a_title</strong></h3> ";
echo '<div  style="font-size:16px; padding-top:15px;">'.$a_description.'</div>';
?>

                                              </div>

                    </section>
                    </div>
                    </div>

  </div>
   </div>
         </div>
                </section></div>

    </aside>


<?PHP echo $menu_details[3] ?>

<div class="modal fade passPad" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
<div class="modal-dialog">
<div class="modal-content">
<div class="modal-header">
<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
<h4 class="modal-title">Enter Pin</h4>
</div>
<div class="modal-body">

<div class="pass-pad">
<div class="pass-num-pad">
<input type="text" id="pinNumber" class="form-control pass-text" maxlength="6"/>
<div class="pass-col4"> <div class="pass-num clear"> <div class="pass-txt"> C </div> </div> </div>
<div class="pass-col4"> <div class="pass-num"> <div class="pass-txt"> 0 </div> </div> </div>
<div class="pass-col4"> <div class="pass-num  go"> <div class="pass-txt"> GO </div> </div> </div>


<div class="pass-col4"> <div class="pass-num"> <div class="pass-txt"> 1 </div> </div> </div>
<div class="pass-col4"> <div class="pass-num"> <div class="pass-txt"> 2 </div> </div> </div>
<div class="pass-col4"> <div class="pass-num"> <div class="pass-txt"> 3 </div> </div> </div>

<div class="pass-col4"> <div class="pass-num"> <div class="pass-txt"> 4 </div> </div> </div>
<div class="pass-col4"> <div class="pass-num"> <div class="pass-txt"> 5 </div> </div> </div>
<div class="pass-col4"> <div class="pass-num"> <div class="pass-txt"> 6 </div> </div> </div>

<div class="pass-col4"> <div class="pass-num"> <div class="pass-txt"> 7 </div> </div> </div>
<div class="pass-col4"> <div class="pass-num"> <div class="pass-txt"> 8 </div> </div> </div>
<div class="pass-col4"> <div class="pass-num"> <div class="pass-txt"> 9 </div> </div> </div>


</div>
</div>

</div>
</div>
</div>
</div>
      </section>
  <?PHP include('widget.php'); ?>

</div>
<?
  if($lallow==1)
  {
    ?>
<script>
function generateAttStatement(pmonth)
{

}
</script>
  <?
        }

        ?>

</body>
  <div id="print_container"><?PHP echo $final_attendance_status ?></div>
</html>
