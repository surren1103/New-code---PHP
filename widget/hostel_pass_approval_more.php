<?PHP
include_once('config.php');
 $flag=$_REQUEST['flag'];
 if($flag==1)
{
    
	 $sms_rid=$_REQUEST['sms_rid'];
	 $btnid=$_REQUEST['btnid'];

	
    $sql_request=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.request_id, A.student_id, A.status, B.register_no, B.student_name, B.student_initial, B.student_title, B.mobile_no,  A.id, B.sms_mobile, A.pass_type, A.from_date, A.to_date FROM hostel_pass_request AS A INNER JOIN student_profile_tb AS B ON A.student_id=B.id where A.del=1 AND B.del=1 AND A.id='$sms_rid'"));

    $sms_reqid=$sql_request[0];
    $sms_sid=$sql_request[1];
    $sms_status=$sql_request[2];
         $sms_staff_id=$sql_request[3];
         $sms_staff_name=$sql_request[4];
         $sms_staff_initial=$sql_request[5];
         $sms_staff_title=$sql_request[6];
         $sms_mobile_no=$sql_request[7];
        // $sms_leave_type_tmp=$sql_request[8];
         $sms_req_id=$sql_request[8];
         $sms_father_mobile_no=$sql_request[9];
         $sms_pass_type=ucfirst($sql_request[10]);
         $sms_from_date=$sql_request[11];
         $sms_to_date=ucfirst($sql_request[12]);
        //echo $sms_father_mobile_no;
        if($sms_staff_title)$sms_staff_title.='. ';
               $sms_staff_name=trim(addslashes($sms_staff_initial.' '.$sms_staff_name));
	

  include_once('sms_sender.php');
  $req_link='apdch.edu.in/pr.php?id='.$sms_req_id.'s'.$sms_sid;
  
  if($sms_pass_type=='Home')
  {
   //$template_id1='1207164699451853636';	
   $template_id1='1207164700858374185';	
   //$template_id='hostelpass';
   $template_id='hostelhomepass';
  $sms_message1="Dear Parent, Your ward ".stripslashes($sms_staff_name)." request home pass to approve click the link ".$req_link."  -APDCH Hostel";
  }else{
      //$template_id1='1207164700862274837';
      $template_id1='1207164700862274837';
      $template_id='hosteloutpass';
   $sms_message1="Dear Parent,
Your ward ".stripslashes($sms_staff_name)." request outing pass to approve click the link ".$req_link." 
-APDCH";
   }
    sendSMS($sms_father_mobile_no,$sms_message1,$template_id1,''); 
    include_once('whatsapp_api2.php');
    $sms_message=array($sms_staff_name,$req_link);
    $obj->sendWhatsappFile($sms_father_mobile_no,$sms_message,$template_id,'');
    
    
    
    
    
			$sql="INSERT INTO sms_message_tb (register_no, mobile_no, message_type, sample_message, template_id, created_dt,created_ip, created_by) VALUES ('$staff_id', '$sms_mobile_no', 'Home Pass Request', '$sms_message', '$template_id', '$a_user_dt', '$a_user_ip', '$a_username')";
          $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
			$final_attendance_status='Message sent to his/her parent '.$sms_father_mobile_no;
  
  }
$final_attendance_status=$final_attendance_status;
    $request_status=$btnid;

 echo $request_status.'^^^^^'.$final_attendance_status;

?>
