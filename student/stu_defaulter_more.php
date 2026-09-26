<?PHP
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
ini_set('max_execution_time', 10);
$a_username=$_SESSION['suclgusername_login'];
$reg_no=$_SESSION['suclgusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);//////////////Log////////////
// include_once('config.php');
// include_once('log.php');
include_once('student_attendance.php');
include('widget.php');
date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_dt=date("Y-m-d H:i:s");
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
 $request_status=0;
 $final_attendance_status='<p>Invalid Student...</p>';
 if($_SERVER['REQUEST_METHOD']=='POST')
 {
$sesarray=array("AN" => "afternoon", "FN" => "forenoon");
$ses_sarray=array("afternoon" => "AN", "forenoon" => "FN", "fullday" => '');
$alp_array=array("a" => "Absent", "la" => "Late", "pe" => 'Permission', "p" => 'Present');
 $flag=$_REQUEST['flag'];
if($flag==1)
{
//   $st_id=$_SESSION['current_staffid'];
  $session_id=$_SESSION['current_session'];

//   $sql_search="SELECT A.register_no, A.student_name, A.student_initial, A.student_title, A.student_gender, A.course_id, B.staff_image, B.created_dt, A.academic_year,A.id FROM student_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id WHERE A.del=1 AND A.register_no='$reg_no' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1   ";
  $sql_search="SELECT A.register_no, A.student_name, A.student_initial, A.student_title, A.student_gender, A.course_id, A.academic_year,A.id FROM student_profile_tb AS A WHERE A.del=1 AND A.register_no='$reg_no' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00')    ";
  //echo "ST".$sql_search;
  $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
  if(mysqli_num_rows($result_search)>0)
  {
  $row_search=mysqli_fetch_array($result_search);
  $staff_id=$row_search[0];
  $staff_name=$row_search[1];
  $staff_initial=$row_search[2];
  $staff_title=$row_search[3];
  $staff_gender=$row_search[4];
  $course_id=$row_search[5];
//   $staff_image=$row_search[6];
//   $created_dt=$row_search[7];
  $academic_year=$row_search[6];
  $st_id=$row_search[7];


  $leave=$_POST['leave'];  //single or morethan one
  $fdate=$_POST['fdate'];
  $tdate=$_POST['tdate'];
  $fsession=$_POST['fsession'];
  $tsession=$_POST['tsession'];
  $leave_opt=$_POST['leave_opt'];  // a/pe/la
  $leave_type=$_POST['leave_type']; // Persional / OD

  $from_date_session='fullday';
  $to_date_session='fullday';
  if($leave=='lessone')
  {
  if($fsession==$tsession && $fsession)
  $from_date_session=$sesarray[$fsession];
  }
  else
  {
  if($fsession=='AN') $from_date_session=$sesarray[$fsession];
  if($tsession=='FN') $to_date_session=$sesarray[$tsession];
  }


  $leave=addslashes($leave);
  $leave_type=addslashes($leave_type);
  $final_error_msg='';
  if(($fdate=='') || ($leave=='moreone' && $tdate==''))
  $final_error_msg='Invalid Input...';
  else if($leave=='lessone' &&  $fdate )
  $tdate=$fdate;
  else if($leave=='moreone' && strtotime($tdate)<strtotime($fdate))
  $final_error_msg='Invalid Input...';

    $staff_id=addslashes($staff_id);
    $staff_img=addslashes($staff_img);
    $leave=addslashes($leave);
    $fdate=date('Y-m-d',strtotime($fdate));
    $tdate=date('Y-m-d',strtotime($tdate));
    if($final_error_msg=='')
    {
    if($leave=='lessone')
    {
      $sql_lcheck=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT req_date, r_session FROM stu_att_defaulter_more WHERE del=1 AND req_date='$fdate' AND student_id='$st_id' AND status<=1");
      while(($row_lcheck=mysqli_fetch_array($sql_lcheck))!=false)
      {
      $req_session=$row_lcheck[1];
      if(($from_date_session!='' && $req_session=='') || ($from_date_session!='fullday' && $req_session!='fullday' && $req_session!=$from_date_session))
      $final_error_msg='';
      else
      $final_error_msg='Request exist on '.$fdate;
      if($final_error_msg!='')
      break;
      }
    }
    else {
      $sql_lcheck=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT req_date, r_session FROM stu_att_defaulter_more WHERE del=1 AND ((req_date>='$fdate' AND req_date<='$tdate') OR (req_date='$fdate' AND r_session='$from_date_session')  OR (req_date='$tdate' AND r_session='$to_date_session'))  AND student_id='$st_id' AND status<=1");
      while(($row_lcheck=mysqli_fetch_array($sql_lcheck))!=false)
      $req_session.=date('d-m', strtotime($row_lcheck[0])).', ';

      if($req_session)
      $final_error_msg='Request exist on '.substr($req_session,0,-2).'.';
    }
    }

    if($final_error_msg=='')
    {
    $sql_course='SELECT course_name, degree_name, department_name, course_duration FROM basic_setup_course_tb WHERE id="'.$course_id.'" ';
    $result_course=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_course);
    $row_course=mysqli_fetch_array($result_course);
    $att_course_str=$row_course['course_name'];  
    $bs_course_duration=$row_course['course_duration']; 
    if($att_course_str=='U.G'){
    $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM student_academic_tb WHERE del=1 AND  s_id='$st_id' AND current_year='$bs_course_duration' AND course_id='$course_id'");
    if(mysqli_num_rows($sql_ac)>0) $att_course_str='Int'; 
    }
        
    include_once('student_attendance.php');
    ///////////////////Get Attendance Setup/////////////////////
    $late_permission=getLPTime();
    $row_btch=getIBatch($staff_id);
    $inc_leave_req_holiday=$late_permission['inc_lr_holiday'];


    $attendance_details="<div  class='col-xs-8' >
    <table class='table table-bordered' >
    <thead>
    <tr><th height='30' width='40%'>Date</th>
    <th width='30%'>Session</th>
    <th width='30%'>Leave Type</th></tr>
    </thead>
    <tbody>";

    ///////////////////Get Working or Holiday/////////////////////
    $att_from_date=strtotime($fdate);
    $att_to_date=strtotime($tdate);
    $att_current_date=date('Y-m-d',$att_from_date);
    $att_day_array=array();
    $attendance_status=array();
    $total_no_day=0;
    $has_holiday=0;
    for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
    {
      $att_current_date=date('Y-m-d',$m);
      $att_day_array[]=$att_current_date;
      $sql_work=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, academic_events, course_type FROM  academic_calender_tb where academic_date='$att_current_date' AND del=1  "));
      $academic_events =$sql_work['academic_events']; 
      $academic_class_list=$sql_work['course_type'];
      $academic_class_array=explode(',,,',$academic_class_list);
      $class_contain=0;
      if($academic_class_list=='' || in_array($att_course_str,$academic_class_array)==true)
      $class_contain=1; 
      $academic_events=strtolower(substr($academic_events,0,7)); 
      if(($academic_events=='working' && $class_contain==1) ||  ($academic_events=='holiday' && $class_contain==0))
      $attendance_status[$att_current_date][4]='w';
      if($sql_work==0)
      $attendance_status[$att_current_date][4]='h';
    }
    ///////////////////Get Working or Holiday END/////////////////////

    if($leave_opt=='a'){

    ///////////////////Calculate Leave Types/////////////////////
    $counter=0;
    $taken_leave=array('AB'=>0, 'OD' => 0);
    foreach($att_day_array as $att_dt)
    {
      $cur_date=$att_dt;
      $cur_att_status=strtolower($attendance_status[$cur_date][4]);
      $current_session='';
      if($from_date_session!='fullday' && $cur_date==$fdate)
      {
        $current_session=$from_date_session;
          $leave_lmt=0.5;
      }
      else if($to_date_session!='fullday' && $cur_date==$tdate && $leave=='moreone')
      {
          $current_session=$to_date_session;
          $leave_lmt=0.5;
      }
      else
      {
        $current_session='fullday';
        $leave_lmt=1;
      }

      $allow_leave=0;
      if($inc_leave_req_holiday==1 || $cur_att_status=='w'){

      $leave_fill='AB';
      if($leave_type=='OD'){
        if(($inc_leave_req_holiday==1 ||  $cur_att_status=='w'))
        {
          $leave_fill="OD";
        }
        $allow_leave=1;
      }
      else if( $cur_att_status=='w' || $inc_leave_req_holiday==1)
        $allow_leave=1;

      }
      if($allow_leave==1){
      $taken_leave[$leave_fill]+=$leave_lmt;
      $attendance_details.="<tr>
      <td height='30' nowrap>".date('d-m-Y l',strtotime($cur_date))."
      <input type='hidden' name='leave_dt[]' id='leave_dt[]' value='$cur_date' />
      <input type='hidden' name='leave_session[]' id='leave_session[]' value='$current_session' />
      <input type='hidden' name='att_leave_type[]' id='att_leave_type[]' value='$leave_fill' />
      </td>
      <td>".ucwords($current_session)."</td>
      <td>".($alp_array[$leave_fill]?$alp_array[$leave_fill]:$leave_fill)."</td></tr>";
      $counter++;
      }

    }

    ///////////////////Calculate Leave Types END/////////////////////


    $attendance_details.="</tbody></table></div>


    ";
  }
    else {


      ///////////////////Calculate Leave Types/////////////////////
      $counter=0;
      foreach($att_day_array as $att_dt)
      {
        $cur_date=$att_dt;
        $cur_att_status=strtolower($attendance_status[$cur_date][4]);
        $current_session='';
        if($from_date_session!='fullday' && $cur_date==$fdate)
        {
          $current_session=$from_date_session;
            $leave_lmt=0.5;
        }
        else if($to_date_session!='fullday' && $cur_date==$tdate && $leave=='moreone')
        {
            $current_session=$to_date_session;
            $leave_lmt=0.5;
        }
        else
        {
          $current_session='fullday';
          $leave_lmt=1;
        }

        if($cur_att_status=='w'){
        $attendance_status=getIAttendance($st_id,$staff_id,$cur_date,$row_btch,$late_permission);
        if($current_session=='fullday')
          $session_time="I: ".$attendance_status['mt']." O: ".$attendance_status['et'];
        else if($current_session=='forenoon')
          $session_time=$attendance_status['mt'];
        else if($current_session=='afternoon')
          $session_time=$attendance_status['et'];

        $attendance_details.="<tr>
        <td height='30' nowrap>".date('d-m-Y l',strtotime($cur_date))."
        <input type='hidden' name='leave_dt[]' id='leave_dt[]' value='$cur_date' />
        <input type='hidden' name='leave_session[]' id='leave_session[]' value='$current_session' />
        <input type='hidden' name='session_time[]' id='session_time[]' value='$session_time' />
        <input type='hidden' name='att_leave_type[]' id='att_leave_type[]' value='$leave_opt' />
        </td>
        <td>".$ses_sarray[$current_session]." ($session_time)</td>
        <td>".($alp_array[$leave_opt]?$alp_array[$leave_opt]:$leave_opt)."</td></tr>";
        $counter++;
        }

      }

      ///////////////////Calculate Leave Types END/////////////////////


      $attendance_details.="</tbody></table></div>";

    }
if($counter>0){
    $final_attendance_status=$attendance_details;
    $request_status=1;
}
else
{
    $final_attendance_status='<div class="alert alert-block alert-danger fade in">
   <button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>Please Try Later</div>';
    $request_status=2;
}


  }
  else {
    $final_attendance_status='<div class="alert alert-block alert-danger fade in">
   <button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>'.$final_error_msg.'</div>';
    $request_status=2;
  }
  }
}
else if($flag==2)
{
// $st_id=$_SESSION['current_staffid'];
$session_id=$_SESSION['current_session'];

// $sql_search="SELECT A.register_no, A.student_name, A.student_initial, A.student_title, A.student_gender, A.course_id, B.staff_image, B.created_dt, A.academic_year,A.id FROM student_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id WHERE A.del=1 AND A.register_no='$reg_no' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1  ";
$sql_search="SELECT A.register_no, A.student_name, A.student_initial, A.student_title, A.student_gender, A.course_id, A.academic_year,A.id FROM student_profile_tb AS A  WHERE A.del=1 AND A.register_no='$reg_no' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00')  ";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
if(mysqli_num_rows($result_search)>0)
{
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

$staff_image='-';

if($staff_title)$staff_title.='. ';
$staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));
$current_date=date("Y-m-d");

$row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT degree_name, department_short_name, course_name FROM basic_setup_course_tb WHERE del=1 AND id="'.$course_id.'"'));
$degree_name=$row_cat['degree_name'];
$department_name=$row_cat['department_short_name'];
$course_name=$row_cat['course_name'];
if(trim($department_name))
$department_name=' - '.$department_name;
else
$department_name='';
$job_designation=$degree_name.$department_name;




$leave_day=$_POST['leave_day'];  //single or morethan one
$leave_opt=$_POST['leave_opt'];  // a/pe/la
$fdate=$_POST['from_date'];
$tdate=$_POST['to_date'];
$fsession=$_POST['from_session'];
$tsession=$_POST['to_session'];
$leave_types=$_POST['leave_types']; // Persional / OD
$leave_apply=$_POST['leave_apply']; // Auth / Others
$od_types=$_POST['od_types']; //  OD list



$leave_dt=$_POST['leave_dt']; // date list
$leave_session=$_POST['leave_session']; // session list
$session_time=$_POST['session_time']; // time list
$att_leave_type=$_POST['att_leave_type']; // leave type list
$session_time=$_POST['session_time']; // leave type list


$final_error_msg='';

if($leave_day=='' || $leave_opt=='' || $fdate=='' || $tdate=='' || $fsession=='' || $tsession=='')
{

    $final_error_msg='<div class="alert alert-block alert-danger fade in">
    <button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button> Please try later...  </div>';
}
else if($leave_apply=='' || ($leave_opt=='a' && $leave_types=='') || ($leave_opt=='a' && $leave_types=='OD' && $od_types==''))
{
  $final_error_msg='<div class="alert alert-block alert-danger fade in">
  <button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button> Please fill all fields...  </div>';
}
$receipt_print_details='';
if($final_error_msg=='')
{
$staff_id=addslashes($staff_id);
$staff_img=addslashes($staff_img);
$fdate=addslashes($fdate);
$tdate=addslashes($tdate);
$leave_day=addslashes($leave_day);
$leave_opt=addslashes($leave_opt);
$fsession=addslashes($fsession);
$tsession=addslashes($tsession);
$leave_types=addslashes($leave_types);
$leave_apply=addslashes($leave_apply);
$od_types=addslashes($od_types);




$leave_types='';
if($leave_opt=='a'){
$leave_types=$_POST['leave_types']; // Persional / OD
if($leave_types=='OD')
$leave_types.=' : '.$_POST['od_types']; //  OD list
}

include_once("assets/barcode/barcode.inc.php");
include_once("widget_config.php");
$pre_ref='SUD'.call_rnumber(4);
$post_ref=call_rnumber(4);

  $sql_rel1="INSERT INTO stu_att_defaulter(request_id, student_id, student_img, leave_auth, leave_type, leave_stype, leave_for, from_date, to_date, f_session, t_session, req_reference, created_dt, created_ip, created_by) SELECT (request_id+1), '$st_id', '$staff_image', '$leave_apply', '$leave_opt','$leave_types', '$leave_day', '$fdate', '$tdate', '$fsession', '$tsession', CONCAT('$pre_ref', (id+1) ,'$post_ref'), '$a_user_dt', '$a_user_ip', '$a_username' FROM stu_att_defaulter WHERE del=1  ORDER BY request_id+0 DESC LIMIT 0,1";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_rel1);
  if($result)
  {
$get_department=getDepartment($st_id,$staff_id,$course_id,$course_name,$fdate);
    $row_request= mysqli_fetch_array( mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, request_id, req_reference FROM stu_att_defaulter WHERE del=1 AND student_id='".$st_id."' AND student_img='".$staff_image."'  AND created_dt='".$a_user_dt."' AND created_ip='".$a_user_ip."' AND created_by='".$a_username."' "));
    $ref_id=$row_request[0];
    $receipt_id='DR'.$row_request[1];
    $receipt_ref=$row_request[2];

    $b_data=$receipt_ref;
    // if($b_data){
    // // $bar= new BARCODE();
    // // if($bar==false)
    // // {
    // // die($bar->error());
    // // }
    // $barnumber=$b_data;  // Data
    // $encode='CODE128';
    // $bar->setSymblogy($encode);
    // $bar->setHeight(28);  // Height
    // $bar->setScale(2);    // Scale
    // $bar->setHexColor('#230000','#FFFFFF');  // Font Color && Bg Color
    // $return = $bar->genBarCode($barnumber,'png',$b_data); //file_type, File Name
    // $barcode_image="<img src='../attendance/assets/barcode/img/$b_data.png' class='barcode' />";
    // }

    $log_object=array('defaulter','Add','Successful',$receipt_id,$a_user_dt,$a_user_ip,$a_user_os,$st_id);
    insert_log($log_object);

    $total_leave_type=array();
    $allocated_period='';
    for($l=0;$l<sizeof($leave_dt);$l++)
    {



      $leave_dt[$l]=addslashes($leave_dt[$l]);
      $leave_session[$l]=addslashes($leave_session[$l]);
      $session_time[$l]=addslashes($session_time[$l]);
      $clday=$elday=$odday=$lopday=$offday=0;
      $leave_type=$att_leave_type[$l];
      $linc=1;
      $m_att=$e_att='';
      if($leave_session[$l]=='fullday')
      {
      $linc=1;
      $m_att=$e_att=$leave_type;
      }
      else if($leave_session[$l]=='forenoon'){
      $linc=0.5;
      $m_att=$leave_type;
      }
      else if($leave_session[$l]=='afternoon'){
      $linc=0.5;
      $e_att=$leave_type;
      }
      if($leave_type=='OD')
      $odday=$linc;
      else if($leave_type=='AB')
      $lopday=$linc;

      if($leave_opt=='a'){
      $total_leave_type[$leave_type]+=$linc;
      $total_leave_type["total"]+=$linc;
      }
      else {
        $total_leave_type[strtoupper($leave_opt)]+=1;
        $total_leave_type["total"]+=1;
      }

      $sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO stu_att_defaulter_more(request_id, student_id, req_date, r_session, a_matt, a_eatt, m_att, e_att, od_days,  lop_days,   a_info, created_dt, created_ip, created_by) VALUES ('$ref_id', '$st_id', '$leave_dt[$l]', '$leave_session[$l]', '$m_att', '$e_att', '$m_att', '$e_att',   '$odday', '$lopday',   '$session_time[$l]',  '$a_user_dt', '$a_user_ip', '$a_username')");

    }



    $lappend='';
    if($leave_opt=='a'){
    if($total_leave_type["total"]>1)
	{
    $total_leave_type["total"].=' days';
	$days_leave=" days";
	}
    else
	{
    $total_leave_type["total"].=' day';
	$days_leave=" day";
	}
  }
  else {
  if($total_leave_type["total"]>1)
  {
  $total_leave_type["total"].=' sessions';
  $days_leave=" sessions";
  }
  else
  {
  $total_leave_type["total"].=' session';
  $days_leave=" session";
  }
  }
  if($total_leave_type["total"]>1)
  $lappend='s';

    $leave_type_str='';
    if($total_leave_type['OD']>0)
    $leave_type_str.='OD: '.$total_leave_type['OD'].', ';
    if($total_leave_type['AB']>0)
    $leave_type_str.='AB: '.$total_leave_type['AB'].', ';
    if($total_leave_type['PE']>0)
    $leave_type_str.='Permission: '.$total_leave_type['PE'].', ';
    if($total_leave_type['LA']>0)
    $leave_type_str.='Late: '.$total_leave_type['LA'].', ';

    if($leave_day=='lessone')
    $leave_msg=" ".$alp_array[$leave_opt].$lappend." on ".date('d-m-Y l',strtotime($fdate)).($fsession==$tsession && $fsession?' '.$fsession:'').", ".$total_leave_type["total"]." only.";
    else
    {
      $fsn=$tsn='';
      if($fsession=='AN') $fsn=' (AN)';
      if($tsession=='FN') $asn=' (FN)';
      $leave_msg=" ".$alp_array[$leave_opt].$lappend." from ".date('d-m-Y l',strtotime($fdate)).$fsn." to ".date('d-m-Y l',strtotime($tdate)).$asn.", ".$total_leave_type["total"].".";
    }



        $final_attendance_status='<div id="container" style="min-height:400px; height:auto;">
          <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%">
        	<tbody><tr> <td  valign="top"><div id="top">
        	  <table border="0" cellpadding="0" cellspacing="0" width="100%">
          <tbody><tr><td height="92" valign="middle" align="center"><p class="company">RIT </p>
<p class="company1">RIT & Hospital</p>
            <p class="address"> (A Unit of ACMEC Trust)</p>
            <p class="address1"> Kuthambakkam,Chennai, Tamil Nadu - 603319.</p></td>
        	  </tr></tbody></table>
        	  </div></td>
        	</tr>
        	<tr><td height="40"align="center" valign="middle" ><p class="receipt">Leave Post Approval Request</p>
 <p class="name" style="padding:5px;"><strong>'.$receipt_id.'</strong></p></td></tr>
          <tr><td  align="left" valign="middle" ><p class="content3" style="padding:5px;">Generated on '.date('d-m-Y h:i a',strtotime($a_user_dt)).'</p></td></tr>
          <tr> <td  > <p class="name" style="padding:5px;"><strong>'.stripslashes($staff_name).'</strong><br>'.$staff_id.' | '.($get_department[0]?convertNYear($get_department[0],$course_name).' - ':'').' '.stripslashes($job_designation) . ($get_department[2]?'<br>Department: '.$get_department[2]:'').' </p>
          <p class="name" style="padding:5px;">'.$leave_msg.'       </p>   </td>
        	</tr>
        	<tr><td height="30" align="left" valign="top"> <p class="fees_table name">Defaulter Type: '.$leave_apply.'</p></td></tr>
        	<tr><td height="30" align="left" valign="top"> <p class="fees_table name"> '.substr($leave_type_str,0,-2).' '.$days_leave.'</p></td></tr>
        	<tr><td height="80" align="left" valign="top"> <p class="fees_table name">Reason:</p></td></tr>
            <tr> <td height="50"> <table border="0" cellpadding="0" cellspacing="0" width="100%" >
          <tbody>
          <tr>
          <td align="left" width="50%"  height="30" valign="top"><p class="content" style="padding:5px;">Leave Contact Person:</p></td>
            <td align="left" width="50%" valign="top"><p class="content"></p></td>
          </tr>
            <tr>
          <td align="left" width="50%"  height="30" valign="top"><p class="content" style="padding:5px;">Phone / Mobile:</p></td>
            <td align="left" width="50%" valign="top"><p class="content"></p></td>
          </tr>
            <tr>
          <td align="left" width="50%" valign="top" height="70"><p class="content" style="padding:5px;">Address: </p></td>
            <td align="left" width="50%" valign="bottom"><p class="content"></p></td>
          </tr>
          </tbody></table></td></tr>
          <tr> <td > <table border="0" cellpadding="0" cellspacing="0" width="100%" height="80" class="fees_table">
          <tbody>
          <tr>
          <td align="center" width="50%" valign="bottom"><p class="content">Student Sign </p></td>
            <td align="center" width="50%" valign="bottom"><p class="content">Department I/c Faculty Sign</p></td>
          </tr>
          </tbody></table>
          <table border="0" cellpadding="0" cellspacing="0" width="100%" height="80" class="fees_table">
          <tbody>
          <tr>
          <td align="center"  width="50%"  valign="bottom"><p class="content">HOD Sign</p></td>
            <td align="center"  width="50%" valign="bottom"><p class="content"> Principal Sign</p></td>
          </tr>
          </tbody></table>

 </td>
        	</tr>

            <tr><td height="30" align="left" >'.$barcode_image.' </td> 	</tr>
        	<tr><td height="30" align="left" valign="bottom" style="bottom-border:dotted 1px #f4f4f4;">
<p class="fees_table name-small"> Knowledge coming from experience is more important than knowledge coming from education alone. - Amma</p> </td></tr>
<tr><td height="40" align="left" valign="bottom" style="bottom-border:dotted 1px #f4f4f4;"> - </td></tr>
          </tbody></table>
        </div>';
        $request_status=1;

  }
}
else {
  $final_attendance_status=$final_error_msg;
  $request_status=2;
}

 }


 }
 else if($flag==3)
 {
//  $st_id=$_SESSION['current_staffid'];
 $session_id=$_SESSION['current_session'];

$sql_search="SELECT A.register_no, A.student_name, A.student_initial, A.student_title, A.student_gender, A.course_id, A.academic_year,A.id FROM student_profile_tb AS A  WHERE A.del=1 AND A.register_no='$reg_no' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1  ";
 $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
 if(mysqli_num_rows($result_search)>0)
 {
 $row_search=mysqli_fetch_array($result_search);
 $staff_id=$row_search[0];
 $staff_name=$row_search[1];
 $staff_initial=$row_search[2];
 $staff_title=$row_search[3];
 $staff_gender=$row_search[4];
 $course_id=$row_search[5];
//  $staff_image=$row_search[6];
//  $created_dt=$row_search[7];
 $academic_year=$row_search[6];
 $st_id=$row_search[7];
 if($staff_title)$staff_title.='. ';
 $staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));
 $current_date=date("Y-m-d");
 $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT degree_name, department_short_name, course_name FROM basic_setup_course_tb WHERE del=1 AND id="'.$course_id.'"'));
 $degree_name=$row_cat['degree_name'];
 $department_name=$row_cat['department_short_name'];
 $course_name=$row_cat['course_name'];
 if(trim($department_name))
 $department_name=' - '.$department_name;
 else
 $department_name='';
 $job_designation=$degree_name.$department_name;




 $req_id=$_POST['id'];


 $final_error_msg='';
 if($req_id=='')
 {

     $final_error_msg='<div class="alert alert-block alert-danger fade in">
     <button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button> Please try later...  </div>';
 }
 $receipt_print_details='';
 if($final_error_msg=='')
 {


$row_request= mysqli_fetch_array( mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM stu_att_defaulter WHERE del=1 AND student_id='".$st_id."' AND id='".$req_id."'"));
$ref_id=$row_request['id'];
$receipt_id='DR'.$row_request['request_id'];
$leave_apply=$row_request['leave_auth'];
$leave_opt=$row_request['leave_type'];
$leave_day=$row_request['leave_for'];
$fdate=$row_request['from_date'];
$tdate=$row_request['to_date'];
$fsession=$row_request['f_session'];
$tsession=$row_request['t_session'];
$leave_types=$row_request['leave_stype'];
$receipt_ref=$row_request['req_reference'];

$allocated_period='';

   if($ref_id)
   {
 $get_department=getDepartment($st_id,$staff_id,$course_id,$course_name,$fdate);
     include_once("../attendance/assets/barcode/barcode.inc.php");
     $b_data=$receipt_ref;
     if($b_data){
     $bar= new BARCODE();
     if($bar==false)
     {
     die($bar->error());
     }
     $barnumber=$b_data;  // Data
     $encode='CODE128';
     $bar->setSymblogy($encode);
     $bar->setHeight(28);  // Height
     $bar->setScale(2);    // Scale
     $bar->setHexColor('#230000','#FFFFFF');  // Font Color && Bg Color
     $return = $bar->genBarCode($barnumber,'png',$b_data); //file_type, File Name
     $barcode_image="<img src='../attendance/assets/barcode/img/$b_data.png' class='barcode' />";
     }

     $log_object=array('defaulter','Print','Successful',$receipt_id,$a_user_dt,$a_user_ip,$a_user_os,$st_id);
     insert_log($log_object);

     $sql_query= mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM stu_att_defaulter_more WHERE del=1 AND student_id='".$st_id."' AND request_id='".$ref_id."' ORDER BY  req_date ASC");
     $tot_row=mysqli_num_rows($sql_query);
     while(($row_days=mysqli_fetch_array($sql_query))!=false)
     {
       $leave_dt=$row_days['req_date'];
       $leave_session=$row_days['r_session'];
       $a_matt=$row_days['a_matt'];
       $a_eatt=$row_days['a_eatt'];

       $a_od_days=$row_days['od_days'];
       $a_lop_days=$row_days['lop_days'];

       if($leave_opt=='a'){
       if($a_matt){
       $total_leave_type[$a_matt]+=0.5;
       $total_leave_type["total"]+=0.5;
       }
       if($a_eatt){
       $total_leave_type[$a_eatt]+=0.5;
       $total_leave_type["total"]+=0.5;
       }
       }
       else {
         $total_leave_type[strtoupper($leave_opt)]+=1;
         $total_leave_type["total"]+=1;
       }




     }




     $lappend='';
     if($leave_opt=='a'){
     if($total_leave_type["total"]>1)
	 {
     $total_leave_type["total"].=' days';
	  $days_leave=" days";
	 }
     else
	 {
     $total_leave_type["total"].=' day';
	  $days_leave=" day";
	 }
   }
   else {
   if($total_leave_type["total"]>1)
   {
   $total_leave_type["total"].=' sessions';
    $days_leave=" sessions";
   }
   else
   {
   $total_leave_type["total"].=' session';
   $days_leave=" session";
   }
   }
   if($total_leave_type["total"]>1)
   $lappend='s';

     $leave_type_str='';
     if($total_leave_type['OD']>0)
     $leave_type_str.='OD: '.$total_leave_type['OD'].', ';
     if($total_leave_type['AB']>0)
     $leave_type_str.='AB: '.$total_leave_type['AB'].', ';
     if($total_leave_type['PE']>0)
     $leave_type_str.='Permission: '.$total_leave_type['PE'].', ';
     if($total_leave_type['LA']>0)
     $leave_type_str.='Late: '.$total_leave_type['LA'].', ';

     if($leave_day=='lessone')
     $leave_msg=" ".$alp_array[$leave_opt].$lappend." on ".date('d-m-Y l',strtotime($fdate)).($fsession==$tsession && $fsession?' '.$fsession:'').", ".$total_leave_type["total"]." only.";
     else
     {
       $fsn=$tsn='';
       if($fsession=='AN') $fsn=' (AN)';
       if($tsession=='FN') $asn=' (FN)';
       $leave_msg=" ".$alp_array[$leave_opt].$lappend." from ".date('d-m-Y l',strtotime($fdate)).$fsn." to ".date('d-m-Y l',strtotime($tdate)).$asn.", ".$total_leave_type["total"].".";
     }



         $final_attendance_status='<div id="container" style="min-height:400px; height:auto;">
          <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%">
        	<tbody><tr> <td  valign="top"><div id="top">
        	  <table border="0" cellpadding="0" cellspacing="0" width="100%">
          <tbody><tr><td height="92" valign="middle" align="center"><p class="company">RIT </p>
<p class="company1">RIT & Hospital</p>
            <p class="address"> (A Unit of ACMEC Trust)</p>
            <p class="address1"> Kuthambakkam,Chennai, Tamil Nadu - 603319.</p></td>
        	  </tr></tbody></table>
        	  </div></td>
        	</tr>
        	<tr><td height="40"align="center" valign="middle" ><p class="receipt">Leave Post Approval Request</p>
 <p class="name" style="padding:5px;"><strong>'.$receipt_id.'</strong></p></td></tr>
          <tr><td  align="left" valign="middle" ><p class="content3" style="padding:5px;">Generated on '.date('d-m-Y h:i a',strtotime($a_user_dt)).'</p></td></tr>
          <tr> <td  > <p class="name" style="padding:5px;"><strong>'.stripslashes($staff_name).'</strong><br>'.$staff_id.' | '.($get_department[0]?convertNYear($get_department[0],$course_name).' - ':'').' '.stripslashes($job_designation) . ($get_department[2]?'<br>Department: '.$get_department[2]:'').' </p>
          <p class="name" style="padding:5px;">'.$leave_msg.'       </p>   </td>
        	</tr>
        	<tr><td height="30" align="left" valign="top"> <p class="fees_table name">Defaulter Type: '.$leave_apply.'</p></td></tr>
        	<tr><td height="30" align="left" valign="top"> <p class="fees_table name"> '.substr($leave_type_str,0,-2).' '.$days_leave.'</p></td></tr>
        	<tr><td height="80" align="left" valign="top"> <p class="fees_table name">Reason:</p></td></tr>
            <tr> <td height="50"> <table border="0" cellpadding="0" cellspacing="0" width="100%" >
          <tbody>
          <tr>
          <td align="left" width="50%"  height="30" valign="top"><p class="content" style="padding:5px;">Leave Contact Person:</p></td>
            <td align="left" width="50%" valign="top"><p class="content"></p></td>
          </tr>
            <tr>
          <td align="left" width="50%"  height="30" valign="top"><p class="content" style="padding:5px;">Phone / Mobile:</p></td>
            <td align="left" width="50%" valign="top"><p class="content"></p></td>
          </tr>
            <tr>
          <td align="left" width="50%" valign="top" height="70"><p class="content" style="padding:5px;">Address: </p></td>
            <td align="left" width="50%" valign="bottom"><p class="content"></p></td>
          </tr>
          </tbody></table></td></tr>
          <tr> <td > <table border="0" cellpadding="0" cellspacing="0" width="100%" height="80" class="fees_table">
          <tbody>
          <tr>
          <td align="center" width="50%" valign="bottom"><p class="content">Student Sign </p></td>
            <td align="center" width="50%" valign="bottom"><p class="content">Department I/c Faculty Sign</p></td>
          </tr>
          </tbody></table>
          <table border="0" cellpadding="0" cellspacing="0" width="100%" height="80" class="fees_table">
          <tbody>
          <tr>
          <td align="center"  width="50%"  valign="bottom"><p class="content">HOD Sign</p></td>
            <td align="center"  width="50%" valign="bottom"><p class="content"> Principal Sign</p></td>
          </tr>
          </tbody></table>

 </td>
        	</tr>

            <tr><td height="30" align="left" >'.$barcode_image.' </td> 	</tr>
        	<tr><td height="30" align="left" valign="bottom" style="bottom-border:dotted 1px #f4f4f4;">
<p class="fees_table name-small"> Knowledge coming from experience is more important than knowledge coming from education alone. - Amma</p> </td></tr>
<tr><td height="40" align="left" valign="bottom" style="bottom-border:dotted 1px #f4f4f4;"> - </td></tr>
          </tbody></table>
        </div>
';
         $request_status=1;

   }
 }
 else {
   $final_attendance_status=$final_error_msg;
   $request_status=2;
 }

  }


  }

 }
 echo $request_status.'^^^^^'.$final_attendance_status.'^^^^^'.$receipt_print_details;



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
?>
