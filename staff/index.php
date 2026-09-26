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
$sql_1=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT log_timestamp FROM staff_log_tb WHERE log_ipaddress='$a_user_ip' AND log_page='index' AND log_status!='Successful'  AND log_timestamp>='$past_fivemin'");
if(mysqli_num_rows($sql_1)<5)
{

if(trim($from_webpage)!='')
{
//$from_webpage = mysqli_real_escape_string($from_webpage);
$from_webpage = strtoupper(strtolower($from_webpage));
$sql="SELECT * FROM staff_profile_tb WHERE staff_id='$myusername_login' AND  (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW()))  AND del=1";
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
$_SESSION['stclgusername_login'] = $a_username;
$_SESSION['stclguserid_login'] = trim($user_id);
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
$myusername_login=$_POST['username-input'];
$mypassword_login=$_POST['password-input'];
// To protect mysqli injection (more detail about mysqli injection)
$myusername_login = trim(addslashes($myusername_login));
$mypassword_login = trim(addslashes($mypassword_login));
$myusername_login =preg_replace('/[^0-9]+/', '', $myusername_login);
//$myusername_login = mysqli_real_escape_string($myusername_login);
//$mypassword_login = mysqli_real_escape_string($mypassword_login);
$myusername_login = strtoupper(strtolower($myusername_login));
$sql="SELECT * FROM staff_profile_tb WHERE staff_id='$myusername_login' AND  (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW()))  AND del=1";
//echo $sql;
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
if($result)
{
$rows = mysqli_fetch_array($result);
$a_username = $rows['staff_id'];
$a_password = $rows['a_pin'];
$user_id=$rows['id'];
$a_username=strtoupper(strtolower($a_username));
//echo "^^^".$a_username."&&&&&".$a_password."^^^^".$user_id;
}
// mysqli_num_row is counting table row
$a_password=trim($a_password);
if($a_password!=NULL && $mypassword_login!=NULL && $a_username!=NULL  && $myusername_login!=NULL)
{
if($a_password==$mypassword_login &&  strtolower($a_username)==strtolower($myusername_login) )
{

$log_object=array('index','login','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

$_SESSION['stclgusername_login'] = $a_username;
$_SESSION['stclguserid_login'] = trim($user_id);

if($_POST["remember_me"]=='1' || $_POST["remember_me"]=='on')
                    {
                    $hour = time() + 3600 * 24 * 30;
                    setcookie('username', $a_username, $hour);
                    setcookie('password', $a_password, $hour);
                    setcookie('rme', 'on', $hour);
                    }else{
                    setcookie('username', '', $hour);
                    setcookie('password', '', $hour);
                    setcookie('rme', '', $hour);  
                    }
                    
header("location:dashboard");


}
else
{
 $wrongusername ='<div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="uil uil-exclamation-octagon me-2"></i><strong>Wrong!</strong> Username or Password... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
 $log_object=array('index','login','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
else
{
 $wrongusername ='<div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="uil uil-exclamation-octagon me-2"></i><strong>Wrong!</strong> Username or Password.. <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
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
 $wrongusername ='<div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="uil uil-exclamation-octagon me-2"></i><strong>Wrong!</strong>Your login has been temporarily disabled due to excessive login failures. Please try again in 5 minutes... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
 $log_object=array('index','View','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
ob_end_flush();


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?PHP  echo ADMIN_TITLE ?></title>
    <!-- Bootstrap Css -->
        <link href="assets/css/bootstrap.min.css" id="bootstrap-style" rel="stylesheet" type="text/css" />
        <!-- Icons Css -->
        <link href="assets/css/icons.min.css" rel="stylesheet" type="text/css" />
        <!-- App Css-->
        <link href="assets/css/app.min.css" id="app-style" rel="stylesheet" type="text/css" />
         <style>
      .mobile-hidden { display:block; }
      .img_logo{ background-color: #1e98e4;mix-blend-mode: multiply; }
      /*991.98px height:180px;*/
      @media (max-width: 900px) {
        .mobile-hidden { display: none; }
        .img_logo{ mix-blend-mode: multiply;  }/*height:120px;*/
        .min-vh-100 {   min-height: 0vh !important; }
        .py-5 {  
            padding-top: 2rem !important;
            padding-bottom: 1rem !important;
            }
      }
      
      .form-check-input{
      border: 1px solid #280bf6;
      }

      /* ===== Redesigned split login card ===== */
      .login-outer{ width:100%; display:flex; align-items:center; justify-content:center; padding:24px 16px; }
      .login-shell{
        max-width: 940px; width:100%;
        background:#ffffff;
        border-radius: 26px;
        overflow:hidden;
        box-shadow: 0 25px 60px rgba(58,44,196,0.16);
        display:flex;
        min-height: 480px;
      }
      .login-pane-left{
        flex: 1 1 46%;
        padding: 46px 44px;
        display:flex;
        flex-direction:column;
        justify-content:center;
      }
      .login-pane-right{
        flex: 1 1 54%;
        position:relative;
        overflow:hidden;
        background: linear-gradient(135deg,#6f5cf6 0%, #4a37e0 100%);
        display:flex;
        align-items:center;
        justify-content:center;
        padding: 30px;
      }
      .login-pane-right::before{
        content:''; position:absolute; top:-46px; left:-46px;
        width:130px; height:130px; border-radius:50%;
        background: rgba(255,255,255,0.14);
      }
      .login-pane-right::after{
        content:''; position:absolute; bottom:-36px; right:-36px;
        width:100px; height:100px; border-radius:50%;
        background: rgba(255,255,255,0.10);
      }
      .login-right-inner{
        position:relative; z-index:2;
        text-align:center;
        color:#fff;
      }
      .login-right-inner .brand-logo-wrap{
        background: rgba(255,255,255,0.94);
        border-radius: 16px;
        padding: 14px 22px;
        display:inline-flex;
        align-items:center;
        justify-content:center;
        margin-bottom: 22px;
        max-width: 240px;
        min-height: 64px;
      }
      .login-right-inner .brand-logo-wrap img{
        max-width: 100%;
        max-height: 56px;
        width:auto;
        height:auto;
        object-fit: contain;
        display:block;
        background: transparent !important;
        mix-blend-mode: normal !important;
      }
      .login-right-inner .auth-photo-wrap{
        background: rgba(255,255,255,0.16);
        border-radius: 20px;
        padding: 16px;
        display:inline-block;
      }
      .login-right-inner .auth-photo-wrap img{
        max-width: 260px;
        width:100%;
        border-radius: 14px;
        display:block;
      }
      .login-right-inner .rit-copyright{
        margin-top: 20px;
        font-size: 12.5px;
        color: rgba(255,255,255,0.85);
      }

      .login-heading{ font-weight:700; letter-spacing:0.5px; }
      .login-subtext{ font-size:13.5px; }

      .divider-text{
        display:flex; align-items:center; gap:10px;
        color:#9a97ad; font-size:13px; margin:18px 0 12px;
      }
      .divider-text::before, .divider-text::after{
        content:''; flex:1; height:1px; background:#ECEAF5;
      }
      .social-row{ display:flex; gap:10px; }
      .social-btn{
        flex:1;
        display:flex; align-items:center; justify-content:center; gap:8px;
        border:1px solid #E6E3F2; border-radius:10px;
        padding:9px 10px;
        font-size:13px; font-weight:600; color:#33313f;
        text-decoration:none;
        background:#fff;
        transition: background 0.15s ease;
      }
      .social-btn:hover{ background:#F6F5FD; color:#33313f; }
      .social-btn i{ font-size:16px; }
      .social-btn.google i{ color:#EA4335; }
      .social-btn.facebook i{ color:#1877F2; }

      @media (max-width: 900px){
        .login-shell{ flex-direction:column; border-radius:20px; }
        .login-pane-right{ order:-1; padding:30px 20px; }
        .login-pane-left{ padding:34px 26px; }
      }
        </style>
</head>
  <body >

         <div class="auth-page d-flex align-items-center min-vh-100">
            <div class="container-fluid p-0">
                <div class="login-outer">
                    <div class="login-shell">

                        <!-- ===== LEFT: Login form ===== -->
                        <div class="login-pane-left">
                            <div class="mb-2">
                                <h5 class="mb-0 login-heading">LOGIN</h5>
                                <p class="text-muted mt-2 login-subtext">Sign in to <?PHP  echo ADMIN_TITLE ?> Staff Login.</p>
                            </div>
                            <form  method="post" class="mt-3">
                                <div class="form-floating form-floating-custom mb-3">
                                    <input type="text" class="form-control" id="username-input" name="username-input" value="<?PHP echo ($_COOKIE["username"]?$_COOKIE["username"]:''); ?>" placeholder="Enter User Name">
                                    <label for="input-username">Username</label>
                                    <div class="form-floating-icon">
                                        <i class="uil uil-users-alt"></i>
                                    </div>
                                </div>
                                <div class="form-floating form-floating-custom mb-3 auth-pass-inputgroup">
                                    <input type="password" class="form-control" id="password-input" name="password-input" placeholder="Enter Password" value="<?PHP echo ($_COOKIE["password"]?$_COOKIE["password"]:''); ?>">
                                    <button type="button" class="btn btn-link position-absolute h-100 end-0 top-0" id="password-addon">
                                        <i class="mdi mdi-eye-outline font-size-18 text-muted"></i>
                                    </button>
                                    <label for="password-input">Password</label>
                                    <div class="form-floating-icon">
                                        <i class="uil uil-padlock"></i>
                                    </div>
                                </div>
                                <div class="form-check form-check-primary font-size-16 py-1">
                                    <input class="form-check-input" type="checkbox" name="remember_me" id="remember-check" <?PHP echo ($_COOKIE["rme"]?'checked':''); ?>>
                                    <div class="float-end" style="display:none">
                                        <a href="forgot_password.php" class="text-muted text-decoration-underline font-size-14">Forgot your password?</a>
                                    </div>
                                    <label class="form-check-label font-size-14" for="remember-check">
                                        Remember me
                                    </label>
                                </div>

                                <div class="mt-3">
                                    <button class="btn btn-primary w-100"  name="btnSubmit" type="submit" value="Sign in">Login here</button>
                                </div>
                                <div class="mt-3">
                                    <?PHP    echo $wrongusername ?>
                                </div>
                            </form><!-- end form -->

                            <div class="divider-text">Login with Others</div>
                            <div class="social-row">
                                <a href="https://www.ritchennai.org" target="_blank" rel="noopener" class="social-btn google">
                                    <i class="mdi mdi-google"></i> Login with Google
                                </a>
                                <a href="#" class="social-btn facebook">
                                    <i class="mdi mdi-facebook"></i> Login with Facebook
                                </a>
                            </div>
                        </div>
                        <!-- ===== end left pane ===== -->

                        <!-- ===== RIGHT: RIT branding (unchanged assets) ===== -->
                        <div class="login-pane-right">
                            <div class="login-right-inner">
                                <div class="brand-logo-wrap">
                                    <a href="index.php">
                                        <img src="assets/images/logo.png?v2" alt="" class="img_logo">
                                    </a>
                                </div>
                                <div class="auth-photo-wrap mobile-hidden">
                                    <img src="assets/images/auth-img.png" alt="" class="img-fluid">
                                </div>
                                <div class="rit-copyright mobile-hidden">
                                    &copy; <script>document.write(new Date().getFullYear())</script> <?PHP  echo ADMIN_TITLE ?>
                                </div>
                            </div>
                        </div>
                        <!-- ===== end right pane ===== -->

                    </div>
                </div>
                <!-- end row -->
            </div>
            <!-- end container fluid -->
        </div>
        <!-- end authentication section -->

   
 <!-- JAVASCRIPT -->
        <script src="assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
        <script src="assets/libs/metismenujs/metismenujs.min.js"></script>
        <script src="assets/libs/simplebar/simplebar.min.js"></script>
        <script src="assets/libs/feather-icons/feather.min.js"></script>

        <script src="assets/js/pages/pass-addon.init.js"></script>

  </body>

</html>
<!--<html lang="en">-->

<!--<head>-->
<!--    <meta charset="utf-8">-->
<!--    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">-->
<!--    <title>RIT-Staff Login</title>-->
<!--    <link rel="stylesheet" href="assets_index/bootstrap/css/bootstrap.min.css">-->
<!--    <link rel="stylesheet" href="assets_index/css/-Login-form-Page-BS4-.css">-->
<!--    <link rel="stylesheet" href="assets_index/css/styles.css">-->
<!--</head>-->

<!--<body>-->
<!--    <div class="container-fluid">-->
<!--        <div class="row mh-100vh">-->
<!--            <div class="col-lg-6 d-flex align-items-end" id="bg-block" style="background: url(&quot;assets_index/img/login_bg.jpg&quot;) center center / cover;">-->

<!--            </div>-->
<!--            <div class="col-10 col-sm-8 col-md-6 col-lg-6 offset-1 offset-sm-2 offset-md-3 offset-lg-0 align-self-center d-lg-flex align-items-lg-center align-self-lg-stretch bg-white p-5 rounded rounded-lg-0 my-5 my-lg-0" id="login-block">-->
<!--                <div class="text-primary m-auto w-lg-75 w-xl-50">-->
<!--                    <h2  title="Employee Login" class="form-signin-heading"><img src="<PHP  echo ADMIN_PATH.'/img/global_images/'.ADMIN_IMAGE ?>" width="100%"/>   </h2>-->
<!--                    <p style="font-size:25px;color:#000">RIT Staff Login</p>-->
<!--                    <form class="cmxform form-signin"  method="post">-->
<!--                        <div class="form-group"><label class="text-secondary">Username</label><input type="text" name="a_username" class="form-control"  autofocus autocomplete="off" onkeyup="validateCharNum(this)" maxlength="20"></div>-->
<!--                        <div class="form-group"><label class="text-secondary">Password</label><input type="password" name="a_password" class="form-control" maxlength="12" ></div>-->
<!--                         <button class="btn btn-primary mt-2" type="submit" name="btnSubmit" value="Sign in">Log In</button>-->
                    

<!--                    </form>-->
<!--                     <PHP    echo $wrongusername ?>   -->
<!--                    <p class="mt-3 mb-0" style="display:none;"><a class="text-info small" href="forgot_password">Forgot your password?</a></p>-->
<!--                </div>-->
<!--            </div>-->
<!--        </div>-->
<!--    </div>-->
<!--    <script src="assets_index/js/jquery.min.js"></script>-->
<!--    <script src="assets_index/bootstrap/js/bootstrap.min.js"></script>-->
<!--    <script>-->
<!--        /**************** Validation only Alpha-Numeric**********/-->
<!--function validateCharNum(xxxxx) {-->
<!--     var maintainplus = '';-->
<!--    var numval = xxxxx.value-->
<!--    if ( numval.charAt(0)=='+' ){ var maintainplus = '+';}-->
<!--    curphonevar = numval.replace(/[\\!"$%^&+*_={};:'@#~,\(\)\-\/<>?|`\]\[]/g,'');-->
<!--    xxxxx.value = maintainplus + curphonevar;-->
<!--    var maintainplus = '';-->
<!--    xxxxx.focus;-->
<!--}-->
<!--    </script>-->
<!--</body>-->

<!--</html>-->