<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
$a_username=$_SESSION['empusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
date_default_timezone_set('Asia/Kolkata');
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_dt=date("Y-m-d H:i:s");
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];

 include('config.php');
  error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
 if($_SERVER['REQUEST_METHOD']=='GET')
 {
 $staff_id=$_GET['staff_id'];
 $staff_id=strtoupper(strtolower($staff_id));
 $flag=$_GET['flag'];
 $msg=$_GET['msg'];
 if($flag==1)
 {

 $staff_id_ref='';
 $sql_search="SELECT * FROM staff_profile_tb WHERE del=1 AND  staff_id='$staff_id' AND  (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW()))  ORDER BY created_dt DESC";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
if(mysqli_num_rows($result_search)>0)
{
$row_search=mysqli_fetch_array($result_search);
$st_id=$row_search['id'];
$staff_id_photo=$row_search['staff_id'];
$staff_name=$row_search['staff_name'];
$staff_initial=$row_search['staff_initial'];

$staff_id_ref=$staff_id_photo;
$job_category=$row_search['job_category'];
$designation=$row_search['designation'];

 $photo_links='files/staff_idcard/'.$staff_id_photo.'.png';
if(!file_exists($photo_links))
$photo_links='images/empty_image.jpg';
$staff_name=trim(stripslashes($staff_name).' '.stripslashes($staff_initial));
}
else
{
$sql_sub="SELECT * FROM student_profile_tb WHERE del=1 AND  register_no='$staff_id'";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
if(mysqli_num_rows($result_search)>0)
{
$row_search=mysqli_fetch_array($result_search);
$staff_id_ref=$row_search['register_no'];
$staff_name=$row_search['student_name'];
$staff_initial=$row_search['student_initial'];
$academic_year=$row_search['academic_year'];
$course_id=$row_search['course_id'];
$staff_name=trim(stripslashes($staff_name).' '.stripslashes($staff_initial));
$photo_links='files/student_idcard/'.$staff_id_ref.'.png';
if(!file_exists($photo_links))
$photo_links='images/empty_image.jpg';




$sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND id="'.$course_id.'"';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
$row_section=mysqli_fetch_array($result_section);
$degree_name=$row_section['degree_name'];
$department_name=$row_section['department_name'];
$degree_name=stripslashes($degree_name);
$department_name=stripslashes($department_name);
if(trim($department_name)!='' && trim($department_name)!='-')
$department_name=' '.$department_name;
else
$department_name='';

$job_category=$academic_year.' | '.$degree_name.$department_name;

}

}
if($staff_id_ref)
{
$t_date=date('Y-m-d',strtotime($a_user_dt));
$entry_in_out='';
$sql_check="SELECT * FROM library_image_att_tb WHERE del=1 AND s_id='$staff_id_ref' AND date(entry_date_time)='$t_date' ORDER BY entry_date_time DESC";
$result_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_check);
if(mysqli_num_rows($result_check)>0)
{
$row_check=mysqli_fetch_array($result_check);
$entry_in_out=$row_check['entry_in_out'];
}
if($entry_in_out=='' || $entry_in_out=='Out')
{
$entry_in_out='In';
}
else
{
$entry_in_out='Out';
}
$sql_insert="INSERT INTO library_image_att_tb(s_id, staff_image, entry_date_time, entry_in_out, created_dt, created_ip, created_by) VALUES ( '$staff_id_ref', '$msg', '$a_user_dt', '$entry_in_out',   '$a_user_dt', '$a_user_ip', '$a_username')";

if($msg=='-')$msg=$photo_links;
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_insert);
if($result)
{
$f_result=stripslashes($staff_name)." (".$staff_id_ref.")^".stripslashes($job_category)."^".date('d M Y h:i a',strtotime($a_user_dt))."^".$entry_in_out."^".$msg."^";
echo $f_result;
}
else
{
echo "^^^^^<p class='text-danger'>Invalid ID: $staff_id...</p>";
}
}
else
{
echo "^^^^^<p class='text-danger'>Invalid ID: $staff_id...</p>";
}
 }
 }
?>
