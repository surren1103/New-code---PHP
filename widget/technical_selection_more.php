<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php'); 
$edit_row_id=$_REQUEST['id']; 
$flag=$_REQUEST['flag'];
$str1=$bs_site_url.'/webadmin/technical_selection.php';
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
$t_select=$_REQUEST['t_select'];   
$sql_user="SELECT id FROM telephonic_interview_tb WHERE candidate_id='".$edit_row_id."'"; 
$result_user=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_user);
$row_user=mysqli_fetch_array($result_user);
$rid=$row_user[0];
 if($rid){
$sql4 = 'UPDATE telephonic_interview_tb SET 
    technical_sel="'.$t_select.'", 
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
WHERE
id="'.$rid.'" and del =1 '; 
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql4);
 }	 
if($result)
{  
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