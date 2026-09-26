<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$flag=$_REQUEST['flag'];
$fresult[0]=0;
if($flag==3)
{
    $s_mobile=$_REQUEST['s_mobile'];
    $mobile_number_list=explode(',',$s_mobile);
    array_unique($mobile_number_list);
    $s_message=$_REQUEST['s_message'];
    $message_list=explode('___',$s_message);

    $s_mobile=addslashes($s_mobile);
    
    $template_id='fee_pending_sms';
    // $sms_message=$s_message;
     //include('sms_sender.php');
     include('whatsapp_api.php');
     
   for($i=0;$i<sizeof($mobile_number_list);$i++)
  {
  $s_mobile_number=trim($mobile_number_list[$i]);
  if($s_mobile_number)
  {
  $mobile_no_list[]=$s_mobile_number;
  }
  }
  if(sizeof($mobile_no_list)>0)
  {  
   $mobile_no_array=array();
  $mobile_no_array=array_chunk($mobile_no_list,1);
  $j=0;
  foreach($mobile_no_array as $key => $value)
  {
  $mobile_no_string=implode(',',$mobile_no_array[$key]);
  $sms_mobile_no=$mobile_no_string;  
  $sms_message=$message_list[$j];
  $sms_message=explode(",",$sms_message);
  //$fresult[1]=sendSMS($s_mobile,$s_message,'');
  //print_r($sms_message);
  $obj->sendWhatsappFile($sms_mobile_no,$sms_message,$template_id,'');
  $j++;
  }
    $sql="INSERT INTO sms_message_tb ( mobile_no, message_type, sample_message, created_dt,created_ip, created_by) VALUES ( '$s_mobile', 'Fee Pending', '$sms_message', '$a_user_dt', '$a_user_ip', '$a_username')";
   $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
   if($result)
   $fresult[0]=1; 
}
}
else if($flag==2)
{
    $s_mobile=$_REQUEST['s_mobile'];
    $s_message=$_REQUEST['s_message'];
    $s_mobile=addslashes($s_mobile);
    $s_message=addslashes($s_message);
    
    $sql="INSERT INTO sms_message_tb ( mobile_no, message_type, sample_message, created_dt,created_ip, created_by) VALUES ( '$s_mobile', 'Exam Mark', '$s_message', '$a_user_dt', '$a_user_ip', '$a_username')";
   $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
   if($result)
   $fresult[0]=1; 
}
else if($flag==1)
{  
   $s_mobile=$_REQUEST['s_mobile'];
   $s_message=$_REQUEST['s_message'];
  include('sms_sender.php');
  if($s_mobile && $s_message)
  $fresult[1]=sendSMS($s_mobile,$s_message,'');
   
   $fresult[0]=1;
}

if($flag==5)
{
    $s_mobile=$_REQUEST['s_mobile'];
    $mobile_number_list=explode(',',$s_mobile);
    array_unique($mobile_number_list);
    $s_meeting_name=$_REQUEST['meeting_name'];
    $s_meeting_date=$_REQUEST['meeting_date'];
    $s_meeting_time=$_REQUEST['meeting_time'];
    $s_meeting_attach=$_REQUEST['meeting_attach'];

    //$message_list=explode('___',$s_message);

    $s_mobile=addslashes($s_mobile);
    
    $template_id='ptm_schedule';
    // $sms_message=$s_message;
     //include('sms_sender.php');
     //include('whatsapp_api.php');
     include('whatsapp_api_for_test.php');
     
   for($i=0;$i<sizeof($mobile_number_list);$i++)
  {
  $s_mobile_number=trim($mobile_number_list[$i]);
  if($s_mobile_number)
  {
  $mobile_no_list[]=$s_mobile_number;
  }
  }
  if(sizeof($mobile_no_list)>0)
  {  
   $mobile_no_array=array();
  $mobile_no_array=array_chunk($mobile_no_list,1);
  foreach($mobile_no_array as $key => $value)
  {
  $mobile_no_string=implode(',',$mobile_no_array[$key]);
  $sms_mobile_no=$mobile_no_string;  
  //$sms_message=$s_message;
 
 $sms_message=array($s_meeting_name,$s_meeting_date,$s_meeting_time);

  $attachment="https://www.cis.apdch.edu.in/files/circular/$s_meeting_attach";
   
  //$sms_message=explode(",",$sms_message);
  //$fresult[1]=sendSMS($s_mobile,$s_message,'');
  //print_r($sms_message);
  $obj->sendWhatsappFile($sms_mobile_no,$sms_message,$template_id,$attachment,'');
  }
    $sql="INSERT INTO sms_message_tb ( mobile_no, message_type, sample_message, created_dt,created_ip, created_by) VALUES ( '$s_mobile', 'Parent Meeting', '$sms_message', '$a_user_dt', '$a_user_ip', '$a_username')";
   $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
   if($result)
   $fresult[0]=1; 
}
}

echo json_encode($fresult);
?>
