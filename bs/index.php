<?PHP 
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
session_start();
$_SESSION['bsusername_login'] = '';
$_SESSION['bspassword_login'] = '';
ob_start();
include('config.php');
include('log.php');
include_once('../password.php');
$wrongusername='';
if($_SERVER['REQUEST_METHOD'] == "POST")
{
$button = $_POST['btnSubmit'];
if($button=="Sign in")
{

//////////////Set Time Zone/////////////////
$query_time_zone="SELECT * FROM basic_setup_tb Where del = 1" ;
$result_time_zone=mysqli_query($GLOBALS["__CIS_MYSQLI"],$query_time_zone);
if($result_time_zone)
{
$rows_time_zone = mysqli_fetch_array($result_time_zone);
$time_zone = $rows_time_zone['time_zone'];
$bs_logo_image = $rows_time_zone['institution_logo'];
$bs_site_url=$rows_time_zone['site_url'];
}
date_default_timezone_set($time_zone);
$a_user_dt=date("Y-m-d H:i:s");
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_os=$_SERVER['HTTP_USER_AGENT'];


// Define $myusername and $mypassword
$myusername_login=$_POST['a_username'];
$mypassword_login=$_POST['a_password'];
// To protect MySQL injection (more detail about MySQL injection)
$myusername_login = stripslashes($myusername_login);
$mypassword_login = stripslashes($mypassword_login);
//$myusername_login = mysqli_real_escape_string($myusername_login);
//$mypassword_login = mysqli_real_escape_string($mypassword_login);


$sql="SELECT a_username,a_password FROM basic_admin_tb WHERE a_username='$myusername_login' AND a_del=1";

$result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql);
if($result)
{
$rows = mysqli_fetch_array($result);
$a_username = $rows[0];
$a_password = $rows[1];
}
// mysqli_num_row is counting table row
// If result matched $myusername and $mypassword, table row must be 1 row

$a_password=decrypt($a_password);



if($a_password!=NULL && $mypassword_login!=NULL && $a_username!=NULL && $myusername_login!=NULL)
{
if((trim($a_username)==trim($myusername_login)) && (trim($a_password)==trim($mypassword_login)))
{
// Register $myusername, $mypassword and redirect to file "login_success.php"
$_SESSION['bsusername_login'] = $a_username;
$_SESSION['bspassword_login'] = $a_password;

$log_object=array('bs/index','login','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
header("location:dashboard.php");
}
else
{
 $wrongusername ='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Username or Password.</div>';
 $log_object=array('bs/index','login','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
else
{
 $wrongusername ='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Username or Password.</div>';
 $log_object=array('bs/index','login','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
}
ob_end_flush();
/*
function decrypt($encoded_64){
    $decoded_64=base64_decode($encoded_64);
    $key = "key1";// same as you used to encrypt
    $td = mcrypt_module_open('cast-256', '', 'ecb', '');
    $iv = mcrypt_create_iv (mcrypt_enc_get_iv_size($td), MCRYPT_RAND);
    mcrypt_generic_init($td, $key, $iv);
    $decrypted_data = mdecrypt_generic($td, $decoded_64);
    mcrypt_generic_deinit($td);
    mcrypt_module_close($td);
    return $decrypted_data;
}
*/

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="img/favicon.html">

    <title>Basic Setup</title>

    <!-- Bootstrap core CSS -->
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/bootstrap-reset.css" rel="stylesheet">
    <!--external css-->
    <link href="../assets/font-awesome/css/font-awesome.css" rel="stylesheet" />
    <!-- Custom styles for this template -->
    <link href="../css/style.css" rel="stylesheet">
    <link href="../css/style-responsive.css" rel="stylesheet" />


    <!--[if lt IE 9]>
    <script src="../js/html5shiv.js"></script>
    <script src="../js/respond.min.js"></script>
    <![endif]-->
    <!-- js placed at the end of the document so the pages load faster -->
    <script src="../js/jquery.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</head>

  <body class="login-body-index">

    <div class="container">

      <form class="cmxform form-signin"  method="post">
        <h2 class="form-signin-heading">Basic Setup</h2>
        <div class="login-wrap">
            <input type="text" name="a_username" class="form-control" placeholder="User ID" autofocus autocomplete="off">
            <input type="password" name="a_password" class="form-control" placeholder="Password">
            <label class="checkbox">
                <input type="checkbox" value="remember-me"> Remember me
                <span class="pull-right"> <a href="#"> Forgot Password?</a></span>
            </label>
            <input class="btn btn-lg btn-login btn-block" name="btnSubmit" type="submit" value="Sign in">

            <?PHP  echo $wrongusername ?>

        </div>

      </form>

    </div>

  </body>
</html>
