<?PHP
session_start();
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING); 
include_once('config.php');
$_SESSION['tvusername_login']='';
$_SESSION['tvuserid_login']='';
ob_start();
include_once('log.php');
$wrongusername='';//////////////Set Time Zone/////////////////
date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_dt=date("Y-m-d H:i:s");
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$past_fivemin=date('Y-m-d H:i:s', strtotime('-5 minutes', strtotime(date('d-m-Y H:i:s'))));
$sql_1=mysql_query("SELECT log_timestamp FROM tv_log_tb WHERE log_ipaddress='$a_user_ip' AND log_page='index' AND log_status!='Successful'  AND log_timestamp>='$past_fivemin'");

if(mysql_num_rows($sql_1)<5)
{
$login_user_id=$_COOKIE['app_access_token'];
if(trim($login_user_id)!='')
{
$login_user_id = mysql_real_escape_string($login_user_id);
$login_user_id = strtoupper(strtolower($login_user_id));
$sql="SELECT * FROM web_account_setup WHERE  del=1";
$result=mysql_query($sql);
while(($rows = mysql_fetch_array($result))!==false)
{
$user_id=$rows['id'];
$a_username = $rows['member_id'];
$a_password = $rows['password'];
$access_type=$rows['access_type'];
if($user_id && $a_username && $a_password)
{
if(strtolower(md5($user_id.'_'.$a_username)) == strtolower($login_user_id))
{
$_SESSION['tvusername_login'] = $a_username;
$_SESSION['tvuserid_login'] = trim($user_id);

if($_SESSION['tvusername_session_id']=='')
{
$_SESSION['tvusername_session_id']=date('dmyHis').rand(1000,9999);
$log_object=array('index','login','Successful',$user_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
header("location:dashboard");
}
}
}
}

$_SESSION['tvusername_session_id']=date('dmyHis').rand(1000,9999);
if($_SERVER['REQUEST_METHOD'] == "POST")
{
$button = $_POST['btnSubmit'];
if($button=="Sign in")
{
$tvusername_login=$_POST['a_username'];
$mypassword_login=$_POST['a_password'];
$tvusername_login = trim(stripslashes($tvusername_login));
$mypassword_login = trim(stripslashes($mypassword_login));
$tvusername_login = mysql_real_escape_string($tvusername_login);
$mypassword_login = mysql_real_escape_string($mypassword_login);
$tvusername_login = strtoupper(strtolower($tvusername_login));
$sql="SELECT * FROM web_account_setup WHERE member_id='$tvusername_login' AND del=1";
$result=mysql_query($sql);
if($result)
{
$rows = mysql_fetch_array($result);
$user_id=$rows['id'];
$a_username = $rows['member_id'];
$a_password = $rows['password'];
$access_type=$rows['access_type'];
}
// Mysql_num_row is counting table row
// If result matched $myusername and $mypassword, table row must be 1 row
$a_password=decrypt($a_password);
$a_password=trim($a_password);
if($a_password!=NULL && $mypassword_login!=NULL && $a_username!=NULL && $tvusername_login!=NULL && $user_id)
{
if($a_password==$mypassword_login && strtolower($a_username)==strtolower($tvusername_login))
{
$_SESSION['tvusername_login'] = $a_username;
$_SESSION['tvuserid_login'] = trim($user_id);

$inOneYear = 60 * 60 * 24 * 365 + time();
$random_id_ref=md5($user_id.'_'.$a_username);
setcookie("app_access_token", $random_id_ref, $inOneYear);

$log_object=array('index','login','Successful',$user_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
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
function decrypt($encoded_64){
    $decoded_64=base64_decode($encoded_64);
    $key = "igrapixkey1";// same as you used to encrypt
    $td = mcrypt_module_open('cast-256', '', 'ecb', '');
    $iv = mcrypt_create_iv (mcrypt_enc_get_iv_size($td), MCRYPT_RAND);
    mcrypt_generic_init($td, $key, $iv);
    $decrypted_data = mdecrypt_generic($td, $decoded_64);
    mcrypt_generic_deinit($td);
    mcrypt_module_close($td);
    return $decrypted_data;
}


?><!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?PHP  echo ADMIN_TITLE ?></title>
    <!-- Bootstrap core CSS -->
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/bootstrap-reset.css" rel="stylesheet">
    <!--external css-->
    <link href="../assets/font-awesome/css/font-awesome.css" rel="stylesheet" />
    <!-- Custom styles for this template -->
    <link href="../css/style.css" rel="stylesheet">
    <link href="../css/style-responsive.css" rel="stylesheet" />


    <script src="../js/jquery.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</head>

  <body class="login-body-index">

    <div class="container">

      <form class="cmxform form-signin"  method="post">
              <h2  title="Employee Login" class="form-signin-heading"> <? echo ADMIN_TITLE ?> </h2>
<p style="font-size:20px;  color:#FFF;">App Login</p>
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
