<?PHP
session_start();
if(!$_SESSION['myusername_login']){
header("location:logout");
}
$a_username=$_SESSION['myusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);//////////////Log////////////
include_once('config.php');
include_once('log.php');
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
$st_id=$_SESSION['current_staffid'];
$session_id=$_SESSION['current_session'];

  $r_id=$_REQUEST['r_id'];

$sql_search="SELECT A.register_no, A.student_name, A.student_initial, A.student_title, A.student_gender, A.course_id, B.staff_image, B.created_dt, A.academic_year,A.door_no,A.street,A.post,A.taluk,A.district,A.state,A.pincode,A.father_mobile_1 FROM student_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id WHERE A.del=1 AND A.id='$st_id' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1 AND B.staff_id='$st_id' AND B.id='$session_id'  ";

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
$accd_year=$row_search[8];
$door_no=$row_search[9];
$street=$row_search[10];
$post=$row_search[11];
$taluk=$row_search[12];
$district=$row_search[13];
$state=$row_search[14];
$pincode=$row_search[15];
$sms_mobile_no=$row_search[16];

$student_address=$door_no.".".$street.",<br>".$post.",".$taluk.",<br>".$district.",".$state."-".$pincode.".";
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



$leave_dt=$_POST['leave_dt'];

$final_error_msg='';






if($final_error_msg=='')
{
  $staff_id=addslashes($staff_id);
  $staff_img=addslashes($staff_img);


  include_once("assets/barcode/barcode.inc.php");
  include_once("widget_config.php");
  $pre_ref='HR'.call_rnumber(4);
  $post_ref=call_rnumber(4);

  $sql_rel1="SELECT id,request_id, req_reference, student_id, student_img,  from_date, to_date, purpose_type,pass_type,status FROM hostel_pass_request WHERE del=1 AND id ='".$r_id."' ";  
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_rel1);
  $row_request= mysqli_fetch_array($result); 
    $ref_id=$row_request["id"];
    $receipt_id='HR'.$row_request["request_id"];
    $receipt_ref=$row_request["req_reference"];
    $student_id=$row_request["student_id"];
	$student_img=$row_request["student_img"];
    $fdate=$row_request["from_date"];
    $tdate=$row_request["to_date"];
    $purpose_type=$row_request["purpose_type"];
    $pass_type=$row_request["pass_type"];
    $status=$row_request["status"];
    
    if($status==1)
    $status_warden='APPROVED';
  
//$fdate=date('Y-m-d H:i',strtotime($fdate));
//$tdate=date('Y-m-d H:i',strtotime($tdate));

  if($result)
  { 
    $get_department=getDepartment($st_id,$staff_id,$job_category,$course_name,$fdate);

	///Block and Room
	 $row_room_request= mysqli_fetch_array( mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.block_name , B.room_name, B.floor_name  FROM student_hostel_tb AS C INNER JOIN hostel_blocks_tb AS A ON C.block_no = A.id INNER JOIN hostel_rooms_tb AS B ON C.room_no=B.id WHERE A.del=1 AND B.del=1 AND C.del=1 AND C.s_id='".$st_id."'  "));

	$block_name=$row_room_request[0];
    $room_name=$row_room_request[1];
    $floor_name=$row_room_request[2];
	$block_room = $block_name." | ".$room_name." | ".$floor_name;
	//purpose
	 $row_purpose_request= mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  master_setup WHERE category="HostelHomePass"  AND del!=0 AND id="'.$purpose_type.'" '));
	$purpose_type_name=$row_purpose_request[0];
	
	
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

    $log_object=array('pass_home_request','Add','Successful',$receipt_id,$a_user_dt,$a_user_ip,$a_user_os,$st_id);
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


    }

 
   
    $leave_msg=" Date & Time of leaving the hostel: <br><strong>".date('d-m-Y h:i a l ',strtotime($fdate))."</strong>";
	$leave_msg2=" Date & Time of arriving the hostel: <br><strong>".date('d-m-Y h:i a l',strtotime($tdate))."</strong>";
	 $leave_msg3="Purpose : ".$purpose_type_name;
	 

      $final_attendance_status='<div id="container" style="min-height:400px; height:auto;">
	   
          <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%">
        	<tbody><tr> <td  valign="top"><div id="top">
        	  <table border="0" cellpadding="0" cellspacing="0" width="100%">
          <tbody><tr><td height="92" valign="middle" align="center"><p class="company">RIT </p>
<p class="company1">RIT & Hospital - Hostel</p>
            <p class="address"> (A Unit of ACMEC Trust)</p>
            <p class="address1"> Kuthambakkam,Chennai, Tamil Nadu - 603319.</p></td>
        	  </tr></tbody></table>
        	  </div></td>
        	</tr>
        	<tr><td height="40"align="center" valign="middle" ><p class="receipt">Home Pass Request</p>
                <p class="name" style="padding:5px;"><strong>'.$receipt_id.'</strong></p></td></tr>
          <tr><td  align="left" valign="middle" ><p class="content3" style="padding:5px;">Generated on '.date('d-m-Y h:i a',strtotime($a_user_dt)).'</p></td></tr>
          <tr> <td  > <p class="name" style="padding:5px;"><strong>'.stripslashes($staff_name).'</strong><br>'.$staff_id.' | '.($get_department[0]?convertNYear($get_department[0],$course_name).' - ':'').' '.stripslashes($job_designation) . ($get_department[2]?'<br>Department: '.$get_department[2]:'').' </p>
		   <p class="name" style="padding:5px;">'.$student_address.'       </p> 
		   <p class="name" style="padding:5px;">Block & Room No: '.$block_room.'       </p>
          <p class="name" style="padding:5px;">'.$leave_msg.'       </p> 
		   <p class="name" style="padding:5px;">'.$leave_msg2.'       </p>
		    <p class="name" style="padding:5px;">'.$leave_msg3.'       </p>   </td>
        	</tr>

        	
        	<tr><td height="80" align="left" valign="top"> <p class="fees_table name">Any other purpose:</p></td></tr>
			<tr><td height="50" > <table border="0" cellpadding="0" cellspacing="0" width="100%" >
          <tbody>
          <tr>
          <td align="left" width="50%"  height="30" valign="top"><p class="content" style="padding:5px;">Contact Person:</p></td>
            <td align="left" width="50%" valign="top"><p class="content"></p></td>
          </tr>
            <tr>
          <td align="left" width="50%"  height="30" valign="top"><p class="content" style="padding:5px;">Phone / Mobile:</p></td>
            <td align="left" width="50%" valign="top"><p class="content"></p></td>
          </tr>
            <tr>
          <td align="left" width="50%" valign="top" height="70"><p class="content" style="padding:5px;">Address(Leaving to): </p></td>
            <td align="left" width="50%" valign="bottom"><p class="content"></p></td>
          </tr>
          </tbody></table></td></tr>
        	<tr> <td > <table border="0" cellpadding="0" cellspacing="0" width="100%" height="80"  class="fees_table">
          <tbody>
          <tr>
          <td align="center" width="50%" valign="bottom"><p class="content"><strong>SMS APPROVED</strong></br> Parent / Guardian :  </p></td>
            <td align="center" width="50%" valign="bottom"><p class="content">Signature of Student </p></td>
          </tr>
          </tbody></table>
          <table border="0" cellpadding="0" cellspacing="0" width="100%" height="80" class="fees_table">
          <tbody>
          <tr>
          <td align="center"  width="50%"  valign="bottom"><p class="content"></p></td>
            <td align="center"  width="50%" valign="bottom"><p class="content"> <strong>'. $status_warden.'</strong></br>Signature of Resi. Warden </p></td>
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
