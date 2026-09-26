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
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?PHP echo ADMIN_TITLE ?></title>
    <!-- Bootstrap Css -->
    <link href="assets/css/bootstrap.min.css" id="bootstrap-style" rel="stylesheet" type="text/css" />
    <!-- Icons Css -->
    <link href="assets/css/icons.min.css" rel="stylesheet" type="text/css" />
    <!-- App Css-->
    <link href="assets/css/app.min.css" id="app-style" rel="stylesheet" type="text/css" />
    <style>
      html, body{ height:100%; }
      body{
        margin:0;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
      }

      .form-check-input{
        border: 1px solid #280bf6;
      }

      /* ===== Full-bleed photo background login ===== */
      .rit-login-bg{
        min-height: 100vh;
        width: 100%;
        display:flex;
        align-items:center;
        justify-content:center;
        background: url('assets/images/login-bg.jpg') center center / cover no-repeat;
        padding: 40px 16px 90px;
        position:relative;
      }

      .rit-login-card{
        width: 100%;
        max-width: 400px;
        background:#ffffff;
        border-radius: 18px;
        box-shadow: 0 25px 55px rgba(15,35,60,0.28);
        padding: 70px 40px 40px;
        text-align:center;
        position:relative;
        margin-top: 60px;
      }

      .rit-login-logo{
        position:absolute;
        top: -60px;
        left:50%;
        transform: translateX(-50%);
        width: 100px;
        height: 100px;
        border-radius: 50%;
        background:#fff;
        border: 4px solid #fff;
        box-shadow: 0 6px 18px rgba(15,35,60,0.25);
        display:flex;
        align-items:center;
        justify-content:center;
        overflow:hidden;
      }
      .rit-login-logo img{
        width: 78%;
        height: 78%;
        object-fit: contain;
      }

      .rit-login-title{
        font-size: 26px;
        font-weight: 800;
        margin: 6px 0 0;
        letter-spacing: 0.2px;
      }
      .rit-login-title .rit-navy{ color:#16324a; }
      .rit-login-title .rit-orange{ color:#e8743b; }

      .rit-login-divider{
        width: 44px;
        height: 3px;
        background:#e8743b;
        border-radius:2px;
        margin: 14px auto 16px;
      }

      .rit-login-subtitle{
        font-size: 12.5px;
        font-weight:700;
        letter-spacing: 2px;
        color:#8a94a6;
        margin-bottom: 26px;
      }

      .rit-form-group{
        text-align:left;
        margin-bottom: 18px;
      }
      .rit-form-group label{
        display:block;
        font-size: 14px;
        font-weight:700;
        color:#1c2b3a;
        margin-bottom: 8px;
      }
      .rit-input-wrap{
        position:relative;
        display:flex;
        align-items:center;
        background:#f4f6f9;
        border: 1px solid #e6e9ee;
        border-radius: 10px;
        padding: 0 14px;
      }
      .rit-input-wrap i{
        color:#8a94a6;
        font-size:17px;
        margin-right:10px;
        flex-shrink:0;
      }
      .rit-input-wrap input{
        border:0;
        background:transparent;
        outline:none;
        box-shadow:none;
        width:100%;
        padding: 13px 0;
        font-size: 14.5px;
        color:#1c2b3a;
      }
      .rit-input-wrap input::placeholder{ color:#9aa3b1; }
      .rit-input-wrap #password-addon{
        color:#8a94a6;
        padding:6px;
        margin:0;
        text-decoration:none;
        line-height:1;
      }
      .rit-input-wrap #password-addon:hover{ color:#5a6472; }

      .rit-remember-row{
        text-align:left;
        margin: 2px 0 22px;
        font-size: 13.5px;
        color:#5a6472;
      }

      .rit-signin-btn{
        width:100%;
        border:0;
        border-radius: 10px;
        background: #1c5478;
        color:#fff;
        font-weight:700;
        letter-spacing: 1px;
        font-size: 14.5px;
        padding: 14px 0;
        text-transform: uppercase;
        transition: background 0.15s ease;
      }
      .rit-signin-btn:hover{ background:#164460; color:#fff; }

      .rit-login-alert{
        margin-top: 16px;
        text-align:left;
      }

      .rit-page-footer{
        position:absolute;
        bottom: 22px;
        left:0;
        right:0;
        text-align:center;
        font-size: 13px;
        color:#f1f3f6;
        text-shadow: 0 1px 3px rgba(0,0,0,0.35);
      }

      @media (max-width: 480px){
        .rit-login-card{ padding: 66px 24px 32px; max-width: 92vw; }
        .rit-login-title{ font-size: 22px; }
      }
    </style>
</head>
<body>

    <div class="rit-login-bg">
        <div class="rit-login-card">
            <div class="rit-login-logo">
                <img src="assets/images/logo.png?v2" alt="<?PHP echo ADMIN_TITLE ?>">
            </div>

            <?PHP
            $admin_title_parts = explode(' ', trim(ADMIN_TITLE), 2);
            $rit_word_one = $admin_title_parts[0];
            $rit_word_two = isset($admin_title_parts[1]) ? $admin_title_parts[1] : '';
            ?>
            <div class="rit-login-title">
                <span class="rit-navy"><?PHP echo $rit_word_one ?></span> <span class="rit-orange"><?PHP echo $rit_word_two ?></span>
            </div>
            <div class="rit-login-divider"></div>
            <div class="rit-login-subtitle">ADMIN LOGIN</div>

            <form method="post">
                <div class="rit-form-group">
                    <label for="username-input">Username</label>
                    <div class="rit-input-wrap">
                        <i class="uil uil-user"></i>
                        <input type="text" id="username-input" name="username-input" value="<?PHP echo ($_COOKIE["username"]?$_COOKIE["username"]:''); ?>" placeholder="Username">
                    </div>
                </div>

                <div class="rit-form-group auth-pass-inputgroup">
                    <label for="password-input">Password</label>
                    <div class="rit-input-wrap">
                        <i class="uil uil-padlock"></i>
                        <input type="password" id="password-input" name="password-input" value="<?PHP echo ($_COOKIE["password"]?$_COOKIE["password"]:''); ?>" placeholder="Password">
                        <button type="button" class="btn btn-link" id="password-addon">
                            <i class="mdi mdi-eye-outline"></i>
                        </button>
                    </div>
                </div>

                <div class="rit-remember-row form-check form-check-primary">
                    <input class="form-check-input" type="checkbox" name="remember_me" id="remember-check" <?PHP echo ($_COOKIE["rme"]?'checked':''); ?>>
                    <label class="form-check-label" for="remember-check">
                        Remember me
                    </label>
                </div>

                <button class="rit-signin-btn" name="btnSubmit" type="submit" value="Sign in">Sign in</button>

                <div class="rit-login-alert">
                    <?PHP echo $wrongusername ?>
                </div>
            </form>
        </div>

        <div class="rit-page-footer">
            &copy; <script>document.write(new Date().getFullYear())</script> <?PHP echo ADMIN_TITLE ?>
        </div>
    </div>

    <!-- JAVASCRIPT -->
    <script src="assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="assets/libs/metismenujs/metismenujs.min.js"></script>
    <script src="assets/libs/simplebar/simplebar.min.js"></script>
    <script src="assets/libs/feather-icons/feather.min.js"></script>

    <script src="assets/js/pages/pass-addon.init.js"></script>

</body>
</html>
