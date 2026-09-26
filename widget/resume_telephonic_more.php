<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php'); 
$edit_row_id=$_REQUEST['id']; 
$flag=$_REQUEST['flag'];
$str1=$bs_site_url.'/webadmin/resume_telephonic.php';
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
$communication=$_REQUEST['communication']+0;
$technical=$_REQUEST['technical']+0;
$persional=$_REQUEST['persional']+0;
$decision_making=$_REQUEST['decision_making']+0;
$status=$_REQUEST['status'];
$t_select=$_REQUEST['t_select'];
$total= $communication + $technical + $persional + $decision_making;
  
$sql_user="SELECT id FROM telephonic_interview_tb WHERE candidate_id='".$edit_row_id."'"; 
$result_user=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_user);
$row_user=mysqli_fetch_array($result_user);
$rid=$row_user[0];

if($rid=='')
{
$sql3="INSERT INTO telephonic_interview_tb (candidate_id, communication, technical, persional, decision_making, total, status, 	telephonic_sel, created_dt) VALUES ('$edit_row_id','$communication', '$technical', '$persional', '$decision_making', '$total', '$status', '$t_select', '$a_user_dt')"; 
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql3); 	
}
else
{
$sql4 = 'UPDATE telephonic_interview_tb SET 
communication="'.$communication.'",
technical="'.$technical.'",
persional="'.$persional.'",
decision_making="'.$decision_making.'",
total="'.$total.'",
status="'.$status.'",
telephonic_sel="'.$t_select.'",
updated_dt ="'.$a_user_dt.'" WHERE
id="'.$rid.'" and del =1 '; 
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql4);
} 	 
if($result && $t_select==1)
echo 1;
else
echo 0;
}
else
echo 0;
}
else
echo 0;

 
?>