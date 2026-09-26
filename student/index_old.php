<?PHP 
session_start();

header("location:https://www.cis.RIT.org/student/signin");
exit;

error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
$from_webpage=$_SESSION['suclgusername_login'];
$_SESSION['suclgusername_login'] = '';
$_SESSION['suclguserid_login'] = '';
ob_start();
include_once('config.php');
include_once('log.php');
$wrongusername='';

 

//////////////Set Time Zone/////////////////
$query_time_zone="SELECT * FROM basic_setup_tb Where del = 1" ;
$result_time_zone=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_time_zone);
if($result_time_zone)
{
$rows_time_zone = mysqli_fetch_array($result_time_zone);
$time_zone = $rows_time_zone['time_zone'];
$bs_site_url=$rows_time_zone['site_url'];
}
date_default_timezone_set($time_zone);
$a_user_dt=date("Y-m-d H:i:s");
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_os=$_SERVER['HTTP_USER_AGENT'];

$past_fivemin=date('Y-m-d H:i:s', strtotime('-5 minutes', strtotime(date('d-m-Y H:i:s'))));
$sql_1=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT log_timestamp FROM student_log_tb WHERE log_ipaddress='$a_user_ip' AND log_page='index' AND log_status!='Successful'  AND log_timestamp>='$past_fivemin'");
if(mysqli_num_rows($sql_1)<5)
{

if(trim($from_webpage)!='')
{
//$from_webpage = mysqli_real_escape_string($from_webpage);
$from_webpage = strtoupper(strtolower($from_webpage));
$sql="SELECT * FROM student_profile_tb WHERE register_no='$myusername_login' AND  (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW()))  AND del=1";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
if($result)
{
$rows = mysqli_fetch_array($result);
$a_username = $rows['staff_id'];
$a_password = $rows['a_pin'];
$user_id=$rows['id'];

if($a_password!=NULL  && $a_username!=NULL   && $from_webpage!=NULL)
{
if(strtolower($a_username)==strtolower($from_webpage))
{
$_SESSION['suclgusername_login'] = $a_username;
$_SESSION['suclguserid_login'] = trim($user_id);
header("location:dashboard");
}
}
}
}

$_SESSION['stclgusername_session_id']=date('dmyHis').rand(1000,9999);
if($_SERVER['REQUEST_METHOD'] == "POST")
{
$button = $_POST['btnSubmit'];
if($button=="Sign in")
{
// Define $myusername and $mypassword
$myusername_login=$_POST['a_username'];
$mypassword_login=$_POST['a_password'];
// To protect mysqli injection (more detail about mysqli injection)
$myusername_login = trim(addslashes($myusername_login));
$mypassword_login = trim(addslashes($mypassword_login));
$myusername_login =preg_replace('/[^0-9]+/', '', $myusername_login);
//$myusername_login = mysqli_real_escape_string($myusername_login);
//$mypassword_login = mysqli_real_escape_string($mypassword_login);
$myusername_login = strtoupper(strtolower($myusername_login));
$sql="SELECT * FROM student_profile_tb WHERE register_no='$myusername_login' AND  (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW()))  AND del=1";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
if($result)
{
$rows = mysqli_fetch_array($result);
$a_username = $rows['register_no'];
$a_password = $rows['a_pin'];
$user_id=$rows['id'];
$a_username=strtoupper(strtolower($a_username));
}
// mysqli_num_row is counting table row
$a_password=trim($a_password);
if($a_password!=NULL && $mypassword_login!=NULL && $a_username!=NULL  && $myusername_login!=NULL)
{
if($a_password==$mypassword_login &&  strtolower($a_username)==strtolower($myusername_login) )
{

$log_object=array('index','login','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

$_SESSION['suclgusername_login'] = $a_username;
$_SESSION['suclguserid_login'] = trim($user_id);
header("location:dashboard");


}
else
{
 $wrongusername ='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Username or Password.</div>';
 $log_object=array('index','login','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
else
{
 $wrongusername ='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Username or Password.</div>';
 $log_object=array('index','login','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array('index','View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array('index','View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
else
{
 $wrongusername ='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Your login has been temporarily disabled due to excessive login failures. Please try again in 5 minutes...</div>';
 $log_object=array('index','View','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
ob_end_flush();


?><!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?PHP  echo ADMIN_TITLE ?></title>
    <!-- Bootstrap core CSS -->
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/bootstrap-reset.css" rel="stylesheet">
    <!--external css-->
    <link href="assets/font-awesome/css/font-awesome.css" rel="stylesheet" />
    <!-- Custom styles for this template -->
    <link href="css/style.css" rel="stylesheet">
    <link href="css/style-responsive.css" rel="stylesheet" />


    <script src="js/jquery.js"></script>
    <script src="js/bootstrap.min.js"></script>
</head>

  <body class="login-body-index">

    <div class="container">

      <form class="cmxform form-signin"  method="post">
              <h2  title="Staff Login" class="form-signin-heading"> <?PHP echo ADMIN_TITLE ?> </h2>
<p style="font-size:20px;text-transform: lowercase;">Student Login</p>
        <div class="login-wrap">
            <input type="text" name="a_username" class="form-control" placeholder="Username" autofocus autocomplete="off">
            <input type="password" name="a_password" class="form-control" placeholder="Password">

            <button class="btn btn-lg btn-login btn-block" name="btnSubmit" type="submit" value="Sign in" style="background: rgb(62, 185, 225) none repeat scroll 0% 0%;box-shadow: 0px 4px rgb(41, 171, 213);">Login</button>

            <?PHP  echo $wrongusername ?>
<label class="checkbox" style="padding-right:60px;" >

            </label>
        </div>

      </form>

    </div>

  </body>
</html>
