<?PHP 
session_start();
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include_once('config.php');
$_SESSION['myusername_login']='';
$_SESSION['myuserid_login']='';
$_SESSION['current_staffid']='';
$_SESSION['current_session']='';
$_SESSION['current_stype']='';
ob_start();
include_once('log.php');
include_once('../password.php');
$wrongusername='';//////////////Set Time Zone/////////////////
date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_dt=date("Y-m-d H:i:s");
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$past_fivemin=date('Y-m-d H:i:s', strtotime('-5 minutes', strtotime(date('d-m-Y H:i:s'))));
$sql_1=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT log_timestamp FROM att_log_tb WHERE log_ipaddress='$a_user_ip' AND log_page='index' AND log_status!='Successful'  AND log_timestamp>='$past_fivemin'");

if(mysqli_num_rows($sql_1)<5)
{
$login_user_id=$_COOKIE['access_token'];
if(trim($login_user_id)!='')
{
//$login_user_id = mysqli_real_escape_string($login_user_id);
$login_user_id = strtoupper(strtolower($login_user_id));
$sql="SELECT * FROM web_account_setup WHERE  del=1";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
while(($rows = mysqli_fetch_array($result))!=false)
{
$user_id=$rows['id'];
$a_username = $rows['member_id'];
$a_password = $rows['password'];
$access_type=$rows['access_type'];
if($user_id && $a_username && $a_password)
{
if(strtolower(md5($user_id.'_'.$a_username)) == strtolower($login_user_id))
{
$_SESSION['myusername_login'] = $a_username;
$_SESSION['myuserid_login'] = trim($user_id);

if($_SESSION['myusername_session_id']=='')
{
$_SESSION['myusername_session_id']=date('dmyHis').rand(1000,9999);
$log_object=array('index','login','Successful',$user_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
redirectPage();

}
}
}
}

$_SESSION['myusername_session_id']=date('dmyHis').rand(1000,9999);
if($_SERVER['REQUEST_METHOD'] == "POST")
{
$button = $_POST['btnSubmit'];
if($button=="Sign in")
{
$myusername_login=$_POST['a_username'];
$mypassword_login=$_POST['a_password'];
$myusername_login = trim(stripslashes($myusername_login));
$mypassword_login = trim(stripslashes($mypassword_login));
//$myusername_login = mysqli_real_escape_string($myusername_login);
//$mypassword_login = mysqli_real_escape_string($mypassword_login);
$myusername_login = strtoupper(strtolower($myusername_login));
$sql="SELECT * FROM web_account_setup WHERE member_id='$myusername_login' AND del=1";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
if($result)
{
$rows = mysqli_fetch_array($result);
$user_id=$rows['id'];
$a_username = $rows['member_id'];
$a_password = $rows['password'];
$access_type=$rows['access_type'];
if($a_password)
$a_password=decrypt($a_password);
}
// mysqli_num_row is counting table row
// If result matched $myusername and $mypassword, table row must be 1 row

$a_password=trim($a_password);
if($a_password!=NULL && $mypassword_login!=NULL && $a_username!=NULL && $myusername_login!=NULL && $user_id)
{
if($a_password==$mypassword_login && strtolower($a_username)==strtolower($myusername_login))
{
$_SESSION['myusername_login'] = $a_username;
$_SESSION['myuserid_login'] = trim($user_id);

$inOneYear = 60 * 60 * 24 * 365 + time();
$random_id_ref=md5($user_id.'_'.$a_username);
setcookie("access_token", $random_id_ref, $inOneYear);

$log_object=array('index','login','Successful',$user_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
redirectPage();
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

function redirectPage()
{
  $final_page_link='';
  $sql_auth='SELECT m_url FROM  att_menu_tb  WHERE del=1 AND m_enable=1 ORDER BY m_order ASC';
  $result_auth=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_auth);
  while(($row_auth=mysqli_fetch_array($result_auth))!=false)
  {
  $bs_m_url=$row_auth['m_url'];
  if($bs_m_url!='')
  {
  header("location:$bs_m_url");
  break;
  }
  }
}

?><!DOCTYPE html>
<html lang="en" oncontextmenu="return false;">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?PHP  echo mb_convert_encoding($bs_institution_short_name, 'HTML-ENTITIES', 'UTF-8'); ?></title>
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/bootstrap-reset.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
    <link href="css/style-responsive.css" rel="stylesheet" />
    <script src="js/jquery.js"></script>
    <script src="js/bootstrap.min.js"></script>
</head>

  <body  >

    <div id="container">
   <aside class="left-container">
      <form class="cmxform form-signin"  method="post" style="border: solid 1px #CCC;">
        <h2 class="form-signin-heading" title="new">Attendance Login</h2>
        <div class="login-wrap">
            <input type="text" name="a_username" class="form-control" placeholder="User ID" autofocus autocomplete="off">
            <input type="password" name="a_password" class="form-control" placeholder="Password">
            <!--<label class="checkbox">
                <input type="checkbox" value="remember-me"> Remember me
                <span class="pull-right"> <a href="#"> Forgot Password?</a></span>
            </label>-->
            <input class="btn btn-lg btn-login btn-block" name="btnSubmit" type="submit" value="Sign in">

            <?PHP  echo $wrongusername ?>

        </div>

      </form>
</aside>
<aside class="right-panel" >
</aside>
    </div>
<?PHP include('widget.php'); ?>

  </body>
</html>
