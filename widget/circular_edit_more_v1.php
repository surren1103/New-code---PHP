<?PHP
include_once('config.php');
 $flag=$_REQUEST['flag'];
 if($flag==1)
{
    
	 $sms_rid=$_REQUEST['sms_rid'];
	    $current_date=date('Y-m-d');
/*******get mobile number********/
 $sql_section='SELECT * FROM  circular_setup WHERE del=1 AND c_type="signature" ORDER BY c_order ASC';
    $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
    while(($row_section=mysqli_fetch_array($result_section))!=false)
    {
        $c_id=$row_section['id'];
        $category_mobile_no=$row_section['mobile_no'];
        $category_name=$row_section['name'];
        $category_mobile_no=stripslashes($category_mobile_no);  
        $circular_mobile[$c_id]=$category_mobile_no;
        $circular_name[$c_id]=$category_name;
     } 
                           

    $sql_request=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id,title,description,c_signature FROM circular_tb_01062022 where del=1 AND id='$sms_rid' AND c_status=0 AND to_date > $current_date"));
         $sms_sid=$sql_request[0];
         $sms_staff_title=$sql_request[1];
         $sms_staff_description=$sql_request[2];
         $sms_staff_signature=$sql_request[3];
         $p_s_signature_list=explode(',',$sms_staff_signature);
         $p_s_signature_size=sizeof($p_s_signature_list);
       for($i=0;$i<$p_s_signature_size;$i++){
          $sign_id= $p_s_signature_list[$i];
          $mobile_no.=$circular_mobile[$sign_id].', ';
          $mobile_name.=$circular_name[$sign_id].', ';
       }
    $sms_mobile_no=substr($mobile_no,0,-2);
	

  include_once('sms_sender.php');
  $req_link='http://apdch.edu.in/cr.php?id='.$sms_sid;
  $template_id='1207162867810124531';
  $sms_message="Dear ".$mobile_name.", Request Circular for ".$sms_staff_title." to approve click the link ".$req_link." -APDCH";
  
  
 /* Dear Staff, Request Circular ".$sms_staff_title." to approve click the link ".$req_link." -APDCH-CIS*/
  $a_user_dt=date("Y-m-d H:i:s");
  $a_user_ip=$_SERVER['REMOTE_ADDR'];
  $a_username=$_SESSION['empusername_login'];
    sendSMS($sms_mobile_no,$sms_message,$template_id,''); 
			$sql="INSERT INTO sms_message_tb (register_no, mobile_no, message_type, sample_message,template_id, created_dt,created_ip, created_by) VALUES ('$mobile_name', '$sms_mobile_no', 'Circular', '$sms_message','$template_id','$a_user_dt', '$a_user_ip', '$a_username')";
          $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
			$final_attendance_status='Message sent ';
  
  }
 $final_attendance_status=$final_attendance_status;
  
 echo $final_attendance_status;

?>
