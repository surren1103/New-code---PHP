<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php'); 
$edit_row_id=$_REQUEST['id']; 
$flag=$_REQUEST['flag'];
$str1=$bs_site_url.'/webadmin/technical_schedule.php';
$str2=$_SERVER["HTTP_REFERER"];
$str1=str_replace('https://www.','',$str1);
$str1=str_replace('https://','',$str1);
$str2=str_replace('https://www.','',$str2);
$str2=str_replace('https://','',$str2);

if(is_numeric($edit_row_id) && $edit_row_id && $str1==$str2)
{ 
$sql_section='SELECT * FROM  resumes_tb WHERE (del=1 OR del=2) AND id="'.$edit_row_id.'" ';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
if(mysqli_num_rows($result_section)>0)
{ 
$technical_schedule=$_REQUEST['technical_schedule']; 
if($technical_schedule!='')
$technical_schedule=date('Y-m-d H:i:s',strtotime($technical_schedule));
 
$sql_user="SELECT id FROM telephonic_interview_tb WHERE candidate_id='".$edit_row_id."'"; 
$result_user=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_user);
$row_user=mysqli_fetch_array($result_user);
$rid=$row_user[0];
 if($rid){
$sql4 = 'UPDATE telephonic_interview_tb SET 
technical_schedule="'.$technical_schedule.'", 
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
WHERE
id="'.$rid.'" and del =1 '; 
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql4);
 }	 
if($result && $technical_schedule)
{ 
if(strtotime($technical_schedule)>strtotime($a_user_dt))
{ 
$rows=mysqli_fetch_array($result_section); 
$job_ref_no = $rows['job_ref_no']; 
$title= $rows['title'];
$first_name= $rows['first_name'];
$last_name= $rows['last_name'];
$email_id= $rows['email_id'];
$c_username= $rows['username'];
$c_password= $rows['password'];
$name=$title." ".$first_name." ".$last_name; 

$sql_written='SELECT job_ref_no, job_title  FROM  job_post_tb WHERE del=1 AND job_ref_no="'.$job_ref_no.'"';  
$result_written=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_written);	
$row_written=mysqli_fetch_array($result_written); 
$t_job_ref_no=$row_written['job_ref_no'];
$job_title=$row_written['job_title']; 
$job_title=stripslashes($job_title);

$sql_sent_email="SELECT * FROM  basic_setup_email_tb WHERE del=1 and page_name='career_admin'";
$result_sent_email=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sent_email);
$row_sent_email=mysqli_fetch_array($result_sent_email); 
$bs_to_title =$row_sent_email['to_title'];
$bs_to_email =$row_sent_email['to_email'];
$bs_email_signature=$row_sent_email['email_signature'];
$bs_to_title=stripslashes($bs_to_title);
$bs_email_signature=stripslashes($bs_email_signature);

$email_temp=explode('@',$email_id);
if (checkdnsrr($email_temp[1],"MX"))
{
$to = $email_id; 
$subject=$bs_to_title." | ".$job_ref_no." | Technical Discussion";  
$subject = html_entity_decode($subject, ENT_NOQUOTES, 'UTF-8');
$from=$bs_to_title." <".$bs_to_email.">";
$message ="<html>
<head>
<style>
.company_ref {
	color:#000;
	font-family:Verdana, Arial, Helvetica, sans-serif;
	font-size: 11px;
	background-color: #fff;	
	padding-right: 8px;
	padding-left: 15px;
	padding-top: 5px;
	padding-bottom: 5px;
}

</style>
</head>
<body><table width='550' border='0'  >
  <tr>
    <td height='242' class='company_ref'>Hi ".$name." , <br> 
	<blockquote>
     		we are glad to inform you that you have been shortlisted for a technical discussion with us as per the below listed details: 
<br><br> 
 <p>
<strong>
Job: ".$job_title." (".$job_ref_no.").<br>
Date: ".date('d-m-Y',strtotime($technical_schedule))."<br>
Time: ".date('h:i a',strtotime($technical_schedule))."<br>
 </strong>
	</p> </blockquote>
<br>
<br> 
	".$bs_email_signature."
    </td>
  </tr>
</table></body></html>";

$mime_boundary="==Multipart_Boundary_x".md5(date('r', time()))."x";
$headers  = 'MIME-Version: 1.0' . "\r\n"; 
$headers .= "Content-Type: multipart/relative; boundary=\"{$mime_boundary}\"\r\n"; 
$headers .= 'From: ' .$from. "\r\n";
$headers .= 'Sensitivity: Personal'. "\r\n"; 
$headers .= 'Date: ' . date('r', $_SERVER['REQUEST_TIME']) . "\r\n";
$headers .= 'Message-ID: <' . $_SERVER['REQUEST_TIME'] . md5($_SERVER['REQUEST_TIME']) . '@' . $_SERVER['SERVER_NAME'] . '>' . "\r\n";
$headers .= 'X-Originating-IP: ' . $_SERVER['SERVER_ADDR']. "\r\n";
$emailMessage = "--{$mime_boundary}\r\n" ;
$emailMessage.= 'Content-type: text/html; charset=utf-8' . "\r\n";
$emailMessage.= 'Content-Transfer-Encoding: 7bit' . "\r\n";
$emailMessage.= 'Content-Disposition: inline' . "\r\n" . $message . "\r\n--{$mime_boundary}\r\n" ;
$mailSent =  mail($to, $subject, $emailMessage, $headers, "-f".$bs_to_email); 
}

}
echo 1;
}
else
echo 0;
}
else
echo 0;
}
else
echo 0;

 
?>