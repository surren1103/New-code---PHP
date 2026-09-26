<?PHP 
session_start();
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
$from_webpage=$_SESSION['stclgusername_login'];
$_SESSION['stclgusername_login'] = '';
$_SESSION['stclguserid_login'] = '';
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
//$myusername_login =preg_replace('/[^0-9]+/', '', $myusername_login);
//$myusername_login = mysqli_real_escape_string($myusername_login);
//$mypassword_login = mysqli_real_escape_string($mypassword_login);
//$myusername_login = strtoupper(strtolower($myusername_login));
$sql="SELECT * FROM student_profile_tb WHERE register_no='$myusername_login' AND  (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW()))  AND del=1";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
echo $sql;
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
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <title>RIT-Student Login</title>
    <link rel="stylesheet" href="assets_index/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets_index/css/-Login-form-Page-BS4-.css">
    <link rel="stylesheet" href="assets_index/css/styles.css">
</head>

<body>
    <div class="container-fluid">
        <div class="row mh-100vh">
            <div class="col-lg-6 d-flex align-items-end" id="bg-block" style="background: url(&quot;assets_index/img/login_bg.jpg&quot;) center center / cover;">

            </div>
            <div class="col-10 col-sm-8 col-md-6 col-lg-6 offset-1 offset-sm-2 offset-md-3 offset-lg-0 align-self-center d-lg-flex align-items-lg-center align-self-lg-stretch bg-white p-5 rounded rounded-lg-0 my-5 my-lg-0" id="login-block">
                <div class="text-primary m-auto w-lg-75 w-xl-50">
                    <h2  title="Employee Login" class="form-signin-heading"><img src="<?PHP  echo ADMIN_PATH.'/img/global_images/'.ADMIN_IMAGE ?>" width="100%"/>   </h2>
                    <p style="font-size:25px;color:#000">RIT Student Login</p>
                    <form class="cmxform form-signin"  method="post">
                        <div class="form-group"><label class="text-secondary">Username</label><input type="text" name="a_username" class="form-control"  autofocus autocomplete="off"  maxlength="20"></div>
                        <div class="form-group"><label class="text-secondary">Password</label><input type="password" name="a_password" class="form-control" maxlength="12" ></div>
                         <button class="btn btn-primary mt-2" type="submit" name="btnSubmit" value="Sign in">Log In</button>
                    

                    </form>
                     <?PHP    echo $wrongusername ?>   
                    <p class="mt-3 mb-0" style="display:none;"><a class="text-info small" href="forgot_password">Forgot your password?</a></p>
                </div>
            </div>
        </div>
    </div>
    <script src="assets_index/js/jquery.min.js"></script>
    <script src="assets_index/bootstrap/js/bootstrap.min.js"></script>
    <script>
        /**************** Validation only Alpha-Numeric**********/
function validateCharNum(xxxxx) {
     var maintainplus = '';
    var numval = xxxxx.value
    if ( numval.charAt(0)=='+' ){ var maintainplus = '+';}
    curphonevar = numval.replace(/[\\!"$%^&+*_={};:'@#~,\(\)\-\/<>?|`\]\[]/g,'');
    xxxxx.value = maintainplus + curphonevar;
    var maintainplus = '';
    xxxxx.focus;
}
    </script>
</body>

</html>
