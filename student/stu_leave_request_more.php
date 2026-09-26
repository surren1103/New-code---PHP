<?PHP
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
$a_username=$_SESSION['suclgusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);//////////////Log////////////
// include_once('config.php');
// include_once('log.php');
include('widget.php');
include_once('student_attendance.php');
date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_dt=date("Y-m-d H:i:s");
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
 $request_status=0;
 $final_attendance_status='<div class="alert alert-block alert-danger fade in">
<button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>
Invalid Staff ID... </div>';
 if($_SERVER['REQUEST_METHOD']=='POST')
 {
 $flag=$_REQUEST['flag'];
if($flag==1)
{
//   $st_id=$_SESSION['current_staffid'];
  $session_id=$_SESSION['current_session'];

//   $sql_search="SELECT A.register_no, A.student_name, A.student_initial, A.student_title, A.student_gender, A.course_id, B.staff_image, B.created_dt, A.academic_year,A.id FROM student_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id WHERE A.del=1 AND A.register_no='$a_username' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1  ";
$sql_search="SELECT A.register_no, A.student_name, A.student_initial, A.student_title, A.student_gender, A.course_id, A.academic_year,A.id FROM student_profile_tb AS A  WHERE A.del=1 AND A.register_no='$a_username' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND A.del=1  ";
  $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
  if(mysqli_num_rows($result_search)>0)
  {
  $row_search=mysqli_fetch_array($result_search);
  $student_id=$row_search[0];
  $staff_name=$row_search[1];
  $staff_initial=$row_search[2];
  $staff_title=$row_search[3];
  $staff_gender=$row_search[4];
  $job_category=$row_search[5];
  $staff_image='-';
//   $created_dt=$row_search[7];
  $att_category=$row_search[6];
  $st_id=$row_search[7];

  $leave=$_POST['leave'];
  $fdate=$_POST['fdate'];
  $tdate=$_POST['tdate'];
  $lsession=$_POST['lsession'];
  $leave_type=$_POST['leave_type'];
  $leave=addslashes($leave);
  $lsession=addslashes($lsession);
  $leave_type=addslashes($leave_type);
  $final_error_msg='';
  if(($fdate=='') || ($leave=='lessone' && $lsession=='') || ($leave=='moreone' && $tdate==''))
  $final_error_msg='Invalid Input...';
  else if($leave=='lessone' &&  $fdate )
  $tdate=$fdate;
  else if($leave=='moreone' && strtotime($tdate)<strtotime($fdate))
  $final_error_msg='Invalid Input...';

    $student_id=addslashes($student_id);
    $staff_img=addslashes($staff_img);
    $leave=addslashes($leave);
    $lsession=addslashes($lsession);
    $fdate=date('Y-m-d',strtotime($fdate));
    $tdate=date('Y-m-d',strtotime($tdate));
    if($lsession=='')
    $lsession='fullday';
    if($final_error_msg=='')
    {
    if($leave=='lessone')
    {
      $sql_lcheck=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT req_date, r_session FROM stu_leave_request_more WHERE del=1 AND req_date='$fdate' AND student_id='$st_id' AND status<=1");
      while(($row_lcheck=mysqli_fetch_array($sql_lcheck))!=false)
      {
      $req_session=$row_lcheck[1];
      if(($lsession!='' && $req_session=='') || ($lsession!='fullday' && $req_session!='fullday' && $req_session!=$lsession))
      $final_error_msg='';
      else
      $final_error_msg='Leave request exist on '.$fdate;
      if($final_error_msg!='')
      break;
    }
    }
    else {
      $sql_lcheck=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT req_date, r_session FROM stu_leave_request_more WHERE del=1 AND req_date>='$fdate' AND req_date<='$tdate' AND student_id='$st_id' AND status<=1");
      while(($row_lcheck=mysqli_fetch_array($sql_lcheck))!=false)
      $req_session.=date('d-m', strtotime($row_lcheck[0])).', ';

      if($req_session)
      $final_error_msg='Leave request exist on '.substr($req_session,0,-2).'.';
    }
    }

    if($final_error_msg=='')
    {
        
        $sql_course='SELECT course_name, degree_name, department_name, course_duration FROM basic_setup_course_tb WHERE id="'.$job_category.'" ';
        $result_course=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_course);
        $row_course=mysqli_fetch_array($result_course);
        $att_course_str=$row_course['course_name'];  
        $bs_course_duration=$row_course['course_duration']; 
        if($att_course_str=='U.G'){
        $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM student_academic_tb WHERE del=1 AND  s_id='$st_id' AND current_year='$bs_course_duration' AND course_id='$job_category'");
        if(mysqli_num_rows($sql_ac)>0) $att_course_str='Int'; 
        }
        
        


       ///////////////////Get Remaining CL EL OD END/////////////////////


    $attendance_details="<div  class='col-xs-8' >
    <table class='table table-bordered' >
    <thead>
    <tr><th height='30' width='70%'>Date</th><th width='30%'>Leave Type</th></tr>
    </thead>
    <tbody>";

    ///////////////////Get Working or Holiday/////////////////////
    $att_from_date=strtotime($fdate);
    $att_to_date=strtotime($tdate);
    $att_current_date=date('Y-m-d',$att_from_date);
    $att_day_array=array();
    $attendance_status=array();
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


    ///////////////////Calculate Leave Types/////////////////////
    $counter=0;
    $leave_lmt=1;
    if($lsession!='fullday')
    $leave_lmt=0.5;
    $taken_leave=array('LOP'=>0, 'OD' => 0, 'CL' => 0, 'EL' => 0);
    foreach($att_day_array as $att_dt)
    {
      $cur_date=$att_dt;
      $allow_leave=0;
      $cur_att_status=strtolower($attendance_status[$cur_date][4]);
      $leave_fill='';
      if($cur_att_status=='w'){
      if($leave_type=='OD'){
          $leave_fill="OD";
          $allow_leave=1;
      }
      else {
          $leave_fill="LE";
          $allow_leave=1;
      }
      }
      if($allow_leave==1){
      $attendance_details.="<tr>
      <td height='30' nowrap>".date('d-m-Y l',strtotime($cur_date))."
      <input type='hidden' name='leave_dt[]' id='leave_dt[]' value='$cur_date' />
      <input type='hidden' name='leave_session[]' id='leave_session[]' value='$lsession' />
      <input type='hidden' name='att_leave_type[]' id='att_leave_type[]' value='$leave_fill' />
      </td>
      <td>".$leave_fill."</td></tr>";
      $counter++;
      }

    }

    ///////////////////Calculate Leave Types END/////////////////////


    $attendance_details.="</tbody></table></div>


    ";



if($counter>0){
 $final_attendance_status=$attendance_details;
    $request_status=1;
}
  else {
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


// $sql_search="SELECT A.register_no, A.student_name, A.student_initial, A.student_title, A.student_gender, A.course_id, B.staff_image, B.created_dt, A.academic_year,A.id FROM student_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id WHERE A.del=1 AND A.register_no='$a_username' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1  ";
$sql_search="SELECT A.register_no, A.student_name, A.student_initial, A.student_title, A.student_gender, A.course_id, A.academic_year,A.id FROM student_profile_tb AS A  WHERE A.del=1 AND A.register_no='$a_username' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND A.del=1  ";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
if(mysqli_num_rows($result_search)>0)
{
$row_search=mysqli_fetch_array($result_search);
// $staff_id=$row_search[0];
// $staff_name=$row_search[1];
// $staff_initial=$row_search[2];
// $staff_title=$row_search[3];
// $staff_gender=$row_search[4];
// $job_category=$row_search[5];
// $staff_image=$row_search[6];
// $created_dt=$row_search[7];
// $st_id=$row_search[9];

$staff_id=$row_search[0];
  $staff_name=$row_search[1];
  $staff_initial=$row_search[2];
  $staff_title=$row_search[3];
  $staff_gender=$row_search[4];
  $job_category=$row_search[5];
  $staff_image='-';
//   $created_dt=$row_search[7];
  $att_category=$row_search[6];
  $st_id=$row_search[7];

if($staff_title)$staff_title.='. ';
$staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));
$current_date=date("Y-m-d");

$row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT degree_name, department_short_name, course_name FROM basic_setup_course_tb WHERE del=1 AND id="'.$job_category.'"'));
$degree_name=$row_cat['degree_name'];
$department_name=$row_cat['department_short_name'];
$course_name=$row_cat['course_name'];
if(trim($department_name))
$department_name=' - '.$department_name;
else
$department_name='';
$job_designation=$degree_name.$department_name;



$leave=$_POST['f_leave'];
$fdate=$_POST['f_fdate'];
$tdate=$_POST['f_tdate'];
$lsession=$_POST['f_lsession'];

$leave_dt=$_POST['leave_dt'];
$leave_session=$_POST['leave_session'];
$att_leave_type=$_POST['att_leave_type'];
$leave_types=$_POST['leave_types'];
if($leave_types=='OD')
$leave_types.=' : '.$_POST['od_types'];

$leave=addslashes($leave);
$lsession=addslashes($lsession);
$leave_types=addslashes($leave_types);
$final_error_msg='';
if(($fdate=='') || ($leave=='lessone' && $lsession=='') || ($leave=='moreone' && $tdate==''))
{
$final_error_msg='<div class="alert alert-block alert-danger fade in">
<button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>
Please fill all fields...  </div>';
}
else if($leave=='lessone' &&  $fdate )
{
$tdate=$fdate;
}
else if($leave=='moreone' && strtotime($tdate)<strtotime($fdate))
{
$final_error_msg='<div class="alert alert-block alert-danger fade in">
<button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>
Invalid date selection...  </div>';
}
else if(sizeof($leave_dt)==0)
{
$final_error_msg='<div class="alert alert-block alert-danger fade in">
<button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>
Invalid date selection...  </div>';
}


$fdate=date('Y-m-d',strtotime($fdate));
$tdate=date('Y-m-d',strtotime($tdate));
if($final_error_msg=='')
{
if($leave=='lessone')
{
  $sql_lcheck=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT req_date, r_session FROM stu_leave_request_more WHERE del=1 AND req_date='$fdate' AND student_id='$st_id' AND status<=1");
  while(($row_lcheck=mysqli_fetch_array($sql_lcheck))!=false)
  {
  $req_session=$row_lcheck[1];
  if(($lsession!='' && $req_session=='') || ($lsession!='fullday' && $req_session!=$lsession))
  $final_error_msg='';
  else
  $final_error_msg='<div class="alert alert-block alert-danger fade in">
  <button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>
  Leave request exist...  </div>';
  if($final_error_msg!='')
  break;
 }
}
else {

if(mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT req_date, r_session FROM stu_leave_request_more WHERE del=1 AND req_date>='$fdate' AND req_date<='$tdate' AND student_id='$st_id' AND status<=1"))>0)
$final_error_msg='<div class="alert alert-block alert-danger fade in">
<button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>
Leave request exist...  </div>';
}
}



if($final_error_msg=='')
{
  $staff_id=addslashes($staff_id);
  $staff_img=addslashes($staff_img);
  $leave=addslashes($leave);
  $lsession=addslashes($lsession);

  include_once("../attendance/assets/barcode/barcode.inc.php");
  include_once("widget_config.php");
  $pre_ref='SUL'.call_rnumber(4);
  $post_ref=call_rnumber(4);

  $sql_rel1="INSERT INTO stu_leave_request(request_id, student_id, student_img, leave_for, from_date, to_date, leave_type, req_reference, created_dt, created_ip, created_by) SELECT (request_id+1), '$st_id', '$staff_image', '$leave', '$fdate', '$tdate', '$leave_types', CONCAT('$pre_ref', (id+1) ,'$post_ref'), '$a_user_dt', '$a_user_ip', '$a_username' FROM stu_leave_request WHERE del=1  ORDER BY request_id+0 DESC LIMIT 0,1";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_rel1);
  if($result)
  { 
    $get_department=getDepartment($st_id,$staff_id,$job_category,$course_name,$fdate);

    $row_request= mysqli_fetch_array( mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, request_id, req_reference FROM stu_leave_request WHERE del=1 AND student_id='".$st_id."' AND student_img='".$staff_image."'  AND created_dt='".$a_user_dt."' AND created_ip='".$a_user_ip."' AND created_by='".$a_username."' "));
    $ref_id=$row_request[0];
    $receipt_id='LR'.$row_request[1];
    $receipt_ref=$row_request[2];
    $total_leave_type=array();
    $allocated_period='';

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
    $barcode_image="<img src='assets/barcode/img/$b_data.png' class='barcode' />";
    }

    $log_object=array('leave_request','Add','Successful',$receipt_id,$a_user_dt,$a_user_ip,$a_user_os,$st_id);
    insert_log($log_object);

    for($l=0;$l<sizeof($leave_dt);$l++)
    {
      $leave_dt[$l]=addslashes($leave_dt[$l]);
      $leave_session[$l]=addslashes($leave_session[$l]);
      $clday=$elday=$odday=$lopday=0;
      $leave_type=$att_leave_type[$l];
      $linc=1;
      if($leave_session[$l]!='fullday')
      $linc=0.5;
      if($leave_type=='OD')
      $odday=$linc;
      else if($leave_type=='LE')
      $lopday=$linc;
      $total_leave_type[$leave_type]+=$linc;
      $total_leave_type["total"]+=$linc;
      $sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO stu_leave_request_more(request_id, student_id, req_date, r_session, r_att, m_att, od_days,  lop_days, created_dt, created_ip, created_by) VALUES ('$ref_id', '$st_id', '$leave_dt[$l]', '$leave_session[$l]', '$leave_type', '$leave_type', '$odday', '$lopday',   '$a_user_dt', '$a_user_ip', '$a_username')");


    }

    if($total_leave_type["total"]>1)
	{	
    $total_leave_type["total"].=' working days';
	 $days_leave=" days";
	}
    else
	{
    $total_leave_type["total"].=' working day';
	$days_leave=" day";
	}
    $leave_type_str='';
    if($total_leave_type['OD']>0)
    $leave_type_str.='OD: '.$total_leave_type['OD'].', ';
    if($total_leave_type['LE']>0)
    $leave_type_str.='LE: '.$total_leave_type['LE'].', ';

    if($leave=='lessone')
    $leave_msg=" Leave on ".date('d-m-Y l',strtotime($fdate))." ".$lsession.", ".$total_leave_type["total"]." only.";
    else
    $leave_msg=" Leave from ".date('d-m-Y l',strtotime($fdate))." to ".date('d-m-Y l',strtotime($tdate)).", ".$total_leave_type["total"].".";
	
	 
	 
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
        	<tr><td height="40"align="center" valign="middle" ><p class="receipt">Leave Pre Approval Request</p>
                <p class="name" style="padding:5px;"><strong>'.$receipt_id.'</strong></p></td></tr>
          <tr><td  align="left" valign="middle" ><p class="content3" style="padding:5px;">Generated on '.date('d-m-Y h:i a',strtotime($a_user_dt)).'</p></td></tr>
          <tr> <td  > <p class="name" style="padding:5px;"><strong>'.stripslashes($staff_name).'</strong><br>'.$staff_id.' | '.($get_department[0]?convertNYear($get_department[0],$course_name).' - ':'').' '.stripslashes($job_designation) . ($get_department[2]?'<br>Department: '.$get_department[2]:'').' </p>
          <p class="name" style="padding:5px;">'.$leave_msg.'       </p>   </td>
        	</tr>

        	<tr><td height="30" align="left" valign="top"> <p class="fees_table name">Type of leave: '.substr($leave_type_str,0,-2).' '.$days_leave.'</p></td></tr>
        	<tr><td height="80" align="left" valign="top"> <p class="fees_table name">Reason for applying leave:</p></td></tr>
			<tr><td height="50" > <table border="0" cellpadding="0" cellspacing="0" width="100%" >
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
        	<tr> <td > <table border="0" cellpadding="0" cellspacing="0" width="100%" height="80"  class="fees_table">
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
 }
 echo $request_status.'^^^^^'.$final_attendance_status;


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
