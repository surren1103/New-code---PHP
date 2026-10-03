<?PHP
/* =========================================================
   DATABASE SETTINGS  (change these to match phpMyAdmin)
   ========================================================= */
$cis_db_host = 'localhost';
$cis_db_user = 'root';
$cis_db_pass = '';            // XAMPP default password is empty
$cis_db_name = 'cis';         // <-- CHANGE to your database name
$cis_default_timezone = 'Asia/Kolkata';
/* ========================================================= */

session_start();
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
ob_start();

$from_webpage = $_SESSION['empusername_login'] ?? '';
$_SESSION['empusername_login']='';
$_SESSION['empuserid_login']='';
$_SESSION['empuserauth_login']='';
$_SESSION['accessid_login']='';
$_SESSION['access_type']='';

// log.php checks this constant, so define it before including files
if (!defined('ADMIN_PATH')) {
    define('ADMIN_PATH', __DIR__ . '/');
}

include_once('config.php');

// If config.php did not create the connection, create it here
if (empty($GLOBALS["__CIS_MYSQLI"]) || !($GLOBALS["__CIS_MYSQLI"] instanceof mysqli)) {
    try {
        $GLOBALS["__CIS_MYSQLI"] = mysqli_connect($cis_db_host, $cis_db_user, $cis_db_pass, $cis_db_name);
    } catch (Throwable $e) {
        die("Database connection failed: " . $e->getMessage());
    }
    if (!$GLOBALS["__CIS_MYSQLI"]) {
        die("Database connection failed: " . mysqli_connect_error());
    }
}

include_once('log.php');
require_once('password.php');

$wrongusername='';
$a_username='';

//////////////Set Time Zone/////////////////
$time_zone = $time_zone ?? null;
try {
    $result_time_zone = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM basic_setup_tb WHERE del = 1");
    if ($result_time_zone) {
        $rows_time_zone = mysqli_fetch_array($result_time_zone);
        if ($rows_time_zone) {
            if (!empty($rows_time_zone['time_zone'])) {
                $time_zone = $rows_time_zone['time_zone'];
            }
            $bs_site_url = $rows_time_zone['site_url'] ?? '';
        }
    }
} catch (Throwable $e) {
    // table missing or query failed - fall back to default timezone
}
if (empty($time_zone) || !in_array($time_zone, timezone_identifiers_list())) {
    $time_zone = $cis_default_timezone;
}
date_default_timezone_set($time_zone);

$a_user_dt=date("Y-m-d H:i:s");
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_os=$_SERVER['HTTP_USER_AGENT'] ?? '';



// if(!isset($_SERVER["HTTPS"]) || $_SERVER["HTTPS"] !="on")
// {
//     //Tell the browser to redirect to the HTTPS URL.
//     header("Location: ".$bs_site_url);
//     //Prevent the rest of the script from executing.
//     exit;
// }

$past_fivemin=date('Y-m-d H:i:s', strtotime('-5 minutes'));

$db = $GLOBALS["__CIS_MYSQLI"];
$stmt = mysqli_prepare($db, "SELECT log_timestamp FROM log_tb WHERE log_ipaddress = ? AND log_page = 'index' AND log_status != 'Successful' AND log_timestamp >= ?");
if (!$stmt) {
    die("Query failed: " . mysqli_error($db) . " (check that table log_tb exists)");
}
mysqli_stmt_bind_param($stmt, "ss", $a_user_ip, $past_fivemin);
mysqli_stmt_execute($stmt);
$sql_1 = mysqli_stmt_get_result($stmt);

if(mysqli_num_rows($sql_1)<5)
{
	
if(trim($from_webpage)!='')
{
	
$from_webpage = strtoupper(strtolower($from_webpage));
$sql="SELECT * FROM web_account_setup WHERE member_id='$from_webpage' AND del=1";

$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
if($result)
{
$rows = mysqli_fetch_array($result);
$a_username = $rows['member_id'] ?? '';
$a_address_email = $rows['address_email'] ?? '';
$a_password = $rows['password'] ?? '';
$re_password = $rows['reset_password'] ?? '';
$user_id=$rows['id'] ?? '';
$auth_type=$rows['access_type'] ?? '';

if($a_password!=NULL  && $a_username!=NULL   && $from_webpage!=NULL)
{
if(strtolower($a_username)==strtolower($from_webpage))
{

$results=access_check($user_id,$a_username,$auth_type,$a_username,$a_user_dt,$a_user_ip,$a_user_os);
if($results[0]==1)
{
// One identity per PHP session: drop any staff-portal login before the admin identity is established.
foreach (array('stclgusername_login', 'stclguserid_login', 'stclgusername_session_id') as $__k) { unset($_SESSION[$__k]); }
$_SESSION['empusername_login'] = $a_username;
$_SESSION['empuserid_login'] = trim($user_id);
$_SESSION['empuserauth_login'] = $auth_type;
$_SESSION['accessid_login'] =$a_username;
$_SESSION['access_type']= 'admin';
 if($re_password==''){
header("location:dashboard.php");
}else{
  header("location:otp_request.php");  
}

}
}
}
}
}

$_SESSION['empusername_session_id']=date('dmyHis').rand(1000,9999);
if($_SERVER['REQUEST_METHOD'] == "POST")
{
$button = $_POST['btnSubmit'] ?? '';
if($button=="Sign in")
{
// Define $myusername and $mypassword
$myusername_login=$_POST['a_username'] ?? '';
$mypassword_login=$_POST['a_password'] ?? '';
$myusername_login = trim(addslashes($myusername_login));
$mypassword_login = trim(addslashes($mypassword_login));
$myusername_login = strtoupper(strtolower($myusername_login));
$sql="SELECT * FROM web_account_setup WHERE (member_id='$myusername_login' OR address_email='$myusername_login') AND del=1";

$a_password = '';
$a_address_email = '';
$re_password = '';
$user_id = '';
$auth_type = '';

$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
if($result)
{
$rows = mysqli_fetch_array($result);
if ($rows) {
$a_username = $rows['member_id'];
$a_address_email = $rows['address_email'];
$a_password = $rows['password'];
$re_password = $rows['reset_password'];
$user_id=$rows['id'];
$auth_type=$rows['access_type'];
$a_username=strtoupper(strtolower($a_username));
}
}

$a_password = ($a_password != '') ? decrypt($a_password) : '';
$a_password = trim((string)$a_password);
if($a_password!=NULL && $mypassword_login!=NULL && ($a_username!=NULL || $a_address_email!=NULL) && $myusername_login!=NULL)
{
if($a_password==$mypassword_login && (strtolower($a_username)==strtolower($myusername_login) || strtolower($a_address_email)==strtolower($myusername_login)) )
{ 
$results=access_check($user_id,$a_username,$auth_type,$a_username,$a_user_dt,$a_user_ip,$a_user_os);
if($results[0]==1)
{
// One identity per PHP session: drop any staff-portal login before the admin identity is established.
foreach (array('stclgusername_login', 'stclguserid_login', 'stclgusername_session_id') as $__k) { unset($_SESSION[$__k]); }
$_SESSION['empusername_login'] = $a_username;
$_SESSION['empuserid_login'] = trim($user_id);
$_SESSION['empuserauth_login'] = $auth_type;
$_SESSION['accessid_login'] =$a_username;
$_SESSION['access_type'] = 'admin';

    if($re_password==''){
        
if($auth_type=='Global')
{
  header("location:dashboard.php");
}
else {
$sql_menu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.sub_menu_link FROM basic_admin_menu_tb AS A INNER JOIN admin_menu_category_tb AS B ON A.category_id=B.id INNER JOIN authentication_tb AS C ON A.id=C.menu_id  WHERE A.del=1 AND A.menu_enable=1 AND B.del=1 AND C.del=1 AND C.user_id='$user_id' AND C.authentication=1 ORDER BY B.category_order+0 ASC, A.main_menu_order+0 ASC LIMIT 0,1");
if($sql_menu && mysqli_num_rows($sql_menu)>0)
{
$row_menu=mysqli_fetch_array($sql_menu);
$menu_link=$row_menu[0];
header("location:".$menu_link);
}
else
header("location:dashboard.php");
}

}
else{
 header("location:otp_request.php");
}//reset_password
}
else
{
$wrongusername =$results[1];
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


function access_check($user_id,$ig_access_id,$auth_type,$a_username,$a_user_dt,$a_user_ip,$a_user_os)
{
$ig_access_id=1;
$ig_access_allow=1;
$access_success=0;
$wrongusername='';
$json=array();
$keep_sign=0;
$user_id_temp='';
$random_id_temp='';
$char_c='';

if($auth_type=='Limit' || $auth_type=='Global')
{
$access_success=1;
$log_object=array('index','login','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
if($ig_access_allow==1)
{

$sql_access_1="SELECT * FROM  access_tb where user_id='$user_id' AND del=1";

$result_access_1=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_access_1);
if($result_access_1 && mysqli_num_rows($result_access_1)==1)
{
$row_access=mysqli_fetch_array($result_access_1);
$access_id=$row_access['id'];
$user_id=$row_access['user_id'];
$local_access=$row_access['local_access'];
$random_id=$row_access['random_id'];
$random_id_1=$row_access['random_id_1'];
$random_id_2=$row_access['random_id_2'];
$random_id_3=$row_access['random_id_3'];
$random_id_4=$row_access['random_id_4'];
$date_base=$row_access['date_base'];
$from_date_ref=$row_access['from_date'];
$to_date_ref=$row_access['to_date'];
$day_base=$row_access['day_base'];
$allow_day=$row_access['allow_day'];
$allow_from_time_ref =$row_access['allow_from_time'];
$allow_to_time_ref=$row_access['allow_to_time'];

$allow_flag=0;
if($day_base==0 && $date_base==0)
{
$allow_flag=1;
}
else if($day_base==1)
{
$c_day_ref=date('N');
$allow_day_temp=explode(',',(string)$allow_day);
$allow_from_time =strtotime((string)$allow_from_time_ref);
$allow_to_time=strtotime((string)$allow_to_time_ref);
$allow_current_time=strtotime(date('H:i'));
for($i=0;$i<sizeof($allow_day_temp);$i++)
{
if(($allow_day_temp[$i]==$c_day_ref)&&($allow_current_time>=$allow_from_time)&&($allow_current_time<=$allow_to_time))
{
$allow_flag=1;
break;
}
}
}
else if($date_base==1)
{
$from_date_ref=strtotime((string)$from_date_ref);
$to_date_ref=strtotime((string)$to_date_ref);
$c_date_ref=strtotime($a_user_dt);
if(($from_date_ref<=$c_date_ref)&&($to_date_ref>=$c_date_ref))
{
$allow_flag=1;
}
} 
if($allow_flag==1 && $local_access==0)
{
$access_success=1;
$log_object=array('index','login','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else if($allow_flag==1 && $local_access==1)
{

	$login_random_id='login_random_id_'.$user_id;
	$login_user_id='login_user_id_'.$user_id;

	if((isset($_COOKIE[$login_user_id]))&&(isset($_COOKIE[$login_random_id])))
	{
		$random_id_temp = $_COOKIE[$login_random_id];
		$user_id_temp = $_COOKIE[$login_user_id];
	}
	$empty_input=0;
	$user_id_check=md5($user_id);

	if($random_id>=1)
	{
	$random_id_1_check=md5((string)$random_id_1);
	if(($user_id_temp==$user_id_check) && ($random_id_temp==$random_id_1_check))
	{
	$access_success=1;
	}
	if($random_id_1=='')
	{
	$empty_input=1;
	}
	}

	if($random_id>=2 && $access_success==0)
	{
	$random_id_2_check=md5((string)$random_id_2);
	if(($user_id_temp==$user_id_check) && ($random_id_temp==$random_id_2_check))
	{
	$access_success=1;
	}
	if($random_id_2=='' && $empty_input==0)
	{
	$empty_input=2;
	}
	}

	if($random_id>=3 && $access_success==0)
	{
	$random_id_3_check=md5((string)$random_id_3);
	if(($user_id_temp==$user_id_check) && ($random_id_temp==$random_id_3_check))
	{
	$access_success=1;
	}
	if($random_id_3=='' && $empty_input==0)
	{
	$empty_input=3;
	}
	}

	if($random_id>=4 && $access_success==0)
	{
	$random_id_4_check=md5((string)$random_id_4);
	if(($user_id_temp==$user_id_check) && ($random_id_temp==$random_id_4_check))
	{
	$access_success=1;
	}
	if($random_id_4=='' && $empty_input==0)
	{
	$empty_input=4;
	}
	}

	if($empty_input>0)
	{
	$char="abxdefghijklmnopqrstuvwxyz0987654321";
	for($i=0;$i<8;$i++)
	{
	$char_c.=$char[rand(0,35)];
	}
	$random_id=$char_c;
	$inOneYear = 60 * 60 * 24 * 365 + time();

	$random_id_ref=md5($random_id);
	$user_id_ref=md5($user_id);

	setcookie($login_random_id, $random_id_ref, $inOneYear);
	setcookie($login_user_id, $user_id_ref, $inOneYear);

	$random_label='random_id_'.$empty_input.'="'.$random_id.'",';

	$sql_access='UPDATE  access_tb SET
'.$random_label.'
updated_by= "'.$a_username.'",
updated_ip= "'.$a_user_ip.'",
updated_dt = "'.$a_user_dt.'"
where id ="'.$access_id.'"';
$sql_update=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_access);

if($sql_update)
{
$access_success=1;
$log_object=array('index','login','Successful','set cookies and login',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

	}
	else if($access_success==1)
	{
	$log_object=array('index','login','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
	insert_log($log_object);
	}
	else
	{
$wrongusername ='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> You are not an autherised user...</div>';

	$log_object=array('index','login','Unsuccessful','Unknown device',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
	insert_log($log_object);
	$access_success=0;
	}
	}
	else
	{
	$wrongusername ='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> You are not an autherised user...</div>';
	$log_object=array('index','login','Unsuccessful','Not an autherised at this time',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
	insert_log($log_object);
	}
	}
	else
	{
	$wrongusername ='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> You are not an autherised user...</div>';
	$log_object=array('index','login','Unsuccessful','Not an autherised',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
	insert_log($log_object);
	}
}
else
{
if(!empty($json['err_msg']))
$wrongusername =$json['err_msg'];
else
$wrongusername='Please Check your attendance...';

$log_object=array('index','login','Unsuccessful',$wrongusername,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

$wrongusername ='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> '.$wrongusername.'</div>';

}
}

if($access_success==1)
{
if($keep_sign==1)
{
$inOneYear=60*60*24*365+time();
setcookie("icusername_login", $a_username,$inOneYear, "/","igrapix.org");
}

}
$res[0] =$access_success;
$res[1] =$wrongusername;

return $res;
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <meta name="theme-color" content="#123B5E">
    <title>RIT-Central Login</title>
    <link rel="stylesheet" href="assets_index/bootstrap/css/bootstrap.min.css">
    <style>
    :root{
        --bg-image:url("assets_index/img/login.jpg");
        --ink:#12283D;
        --blue:#1D5D93;
        --blue-deep:#123B5E;
        --blue-light:#2E7EBF;
        --coral:#F0805A;
        --line:#E3E9F0;
        --muted:#7A8CA0;
        --font:-apple-system,BlinkMacSystemFont,"Segoe UI","Open Sans",Roboto,"Helvetica Neue",Arial,sans-serif;
    }

    *,*::before,*::after{box-sizing:border-box}
    html,body{height:100%}
    body{
        margin:0;
        background:var(--blue-deep);
        color:var(--ink);
        font-family:var(--font);
        font-size:14px;
        -webkit-font-smoothing:antialiased;
    }

    .rit-stage{
        position:relative;
        display:flex;
        align-items:center;
        justify-content:center;
        min-height:100vh;
        min-height:100dvh;
        padding:64px 20px 76px;
        background-image:var(--bg-image);
        background-position:center center;
        background-size:cover;
        background-repeat:no-repeat;
        background-attachment:fixed;
    }
    .rit-stage::before{
        content:"";
        position:absolute;
        inset:0;
        background:linear-gradient(180deg,
            rgba(9,28,46,.72) 0%,
            rgba(13,44,72,.80) 45%,
            rgba(9,28,46,.90) 100%);
    }

    .rit-card{
        position:relative;
        z-index:1;
        width:100%;
        max-width:396px;
        margin:0 auto;
        padding:70px 38px 34px;
        border-radius:20px;
        background:#fff;
        box-shadow:0 26px 70px rgba(4,18,32,.45);
    }

    .rit-logo{
        position:absolute;
        top:-52px;
        left:50%;
        transform:translateX(-50%);
        width:104px;
        height:104px;
        padding:7px;
        border-radius:50%;
        background:#fff;
        box-shadow:0 12px 28px rgba(4,18,32,.28);
    }
    .rit-logo img{
        display:block;
        width:100%;
        height:100%;
        border-radius:50%;
        object-fit:cover;
    }

    .rit-wordmark{
        margin:0;
        color:var(--blue-deep);
        font-size:23px;
        font-weight:700;
        letter-spacing:.005em;
        text-align:center;
    }
    .rit-wordmark span{color:var(--coral)}

    .rit-rule{
        width:44px;
        height:3px;
        margin:14px auto 22px;
        border-radius:3px;
        background:var(--coral);
    }

    .rit-heading{
        margin:0 0 26px;
        color:var(--muted);
        font-size:11.5px;
        font-weight:700;
        letter-spacing:.2em;
        text-align:center;
        text-transform:uppercase;
    }

    .rit-field{margin-bottom:16px}
    .rit-field label{
        display:block;
        margin:0 0 7px;
        color:var(--ink);
        font-size:12px;
        font-weight:600;
        letter-spacing:.02em;
    }
    .rit-input{position:relative;display:block}
    .rit-input .glyph{
        position:absolute;
        top:50%;
        left:15px;
        width:17px;
        height:17px;
        color:var(--muted);
        transform:translateY(-50%);
        pointer-events:none;
    }
    .rit-stage .form-control{
        display:block;
        width:100%;
        height:50px;
        padding:0 15px 0 44px;
        border:1px solid var(--line);
        border-radius:12px;
        background:#F6F8FB;
        color:var(--ink);
        font-family:inherit;
        font-size:14.5px;
        line-height:normal;
        box-shadow:none;
        transition:border-color .16s ease,box-shadow .16s ease,background .16s ease;
    }
    .rit-stage .form-control::placeholder{color:#9BAABB}
    .rit-stage .form-control:focus{
        outline:0;
        border-color:var(--blue-light);
        background:#fff;
        box-shadow:0 0 0 3px rgba(46,126,191,.16);
    }
    #a_password{padding-right:48px}

    .rit-eye{
        position:absolute;
        top:50%;
        right:7px;
        display:grid;
        width:36px;
        height:36px;
        padding:0;
        border:0;
        border-radius:9px;
        background:transparent;
        color:var(--muted);
        cursor:pointer;
        place-items:center;
        transform:translateY(-50%);
    }
    .rit-eye:hover{background:#EDF3F9;color:var(--blue)}
    .rit-eye svg{width:18px;height:18px}
    .rit-eye .off{display:none}
    .rit-eye.on .off{display:block}
    .rit-eye.on .on-icon{display:none}

    .rit-submit{
        width:100%;
        height:50px;
        margin-top:10px;
        border:0;
        border-radius:12px;
        background:var(--blue);
        color:#fff;
        font-family:inherit;
        font-size:15px;
        font-weight:600;
        letter-spacing:.04em;
        cursor:pointer;
        transition:background .16s ease,box-shadow .16s ease,transform .12s ease;
    }
    .rit-submit:hover{
        background:var(--blue-deep);
        box-shadow:0 10px 24px rgba(18,59,94,.34);
    }
    .rit-submit:active{transform:translateY(1px)}
    .rit-submit:focus-visible{outline:3px solid var(--coral);outline-offset:2px}
    .rit-submit .spin{
        display:none;
        width:15px;
        height:15px;
        margin-right:9px;
        vertical-align:-2px;
        border:2px solid rgba(255,255,255,.42);
        border-top-color:#fff;
        border-radius:50%;
        animation:ritSpin .7s linear infinite;
    }
    .rit-submit.busy .spin{display:inline-block}
    @keyframes ritSpin{to{transform:rotate(360deg)}}

    .rit-reset{margin:16px 0 0;text-align:center;font-size:13px}
    .rit-reset a{color:var(--blue);font-weight:600;text-decoration:none}
    .rit-reset a:hover{text-decoration:underline}

    .rit-foot{
        position:absolute;
        bottom:22px;
        left:0;
        right:0;
        z-index:1;
        color:rgba(255,255,255,.62);
        font-size:11.5px;
        letter-spacing:.03em;
        text-align:center;
    }

    .rit-alert{margin:0 0 18px}
    .rit-alert:empty{display:none}
    .rit-stage .alert{
        position:relative;
        margin:0 0 16px;
        padding:12px 38px 12px 14px;
        border:1px solid rgba(214,69,69,.3);
        border-left:3px solid #D64545;
        border-radius:11px;
        background:#FCEDED;
        color:#A02F2F;
        font-size:13.5px;
        line-height:1.55;
        opacity:1;
        text-shadow:none;
    }
    .rit-stage .alert strong{font-weight:700}
    .rit-stage .alert .close{
        position:absolute;
        top:7px;
        right:8px;
        width:26px;
        height:26px;
        padding:0;
        border:0;
        border-radius:7px;
        background:transparent;
        color:inherit;
        opacity:.6;
        font-size:15px;
        line-height:26px;
        cursor:pointer;
    }
    .rit-stage .alert .close:hover{opacity:1;background:rgba(0,0,0,.06)}
    .rit-stage .alert .close .icon-remove::before{content:"\00d7";font-size:19px;font-style:normal}

    @media (max-width:560px){
        .rit-stage{padding:56px 16px 64px;background-attachment:scroll}
        .rit-card{max-width:100%;padding:62px 24px 28px;border-radius:18px}
        .rit-logo{top:-46px;width:92px;height:92px}
        .rit-wordmark{font-size:21px}
    }
    @media (max-height:600px){
        .rit-stage{align-items:flex-start;padding-top:70px}
    }
    @media (prefers-reduced-motion:reduce){
        *,*::before,*::after{animation-duration:.001ms!important;transition-duration:.001ms!important}
    }
    </style>
</head>

<body>
    <main class="rit-stage">

        <div class="rit-card">

            <div class="rit-logo">
                <img src="assets_index/img/tree.jpg" alt="RIT Possibilities">
            </div>

            <p class="rit-wordmark">RIT <span>Possibilities</span></p>
            <div class="rit-rule"></div>
            <p class="rit-heading">Admin Login</p>

            <div class="rit-alert"><?PHP echo $wrongusername; ?></div>

            <form class="cmxform form-signin" method="post" autocomplete="off">

                <div class="rit-field">
                    <label for="a_username">Username</label>
                    <span class="rit-input">
                        <svg class="glyph" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        <input type="text" id="a_username" name="a_username" class="form-control"
                               placeholder="Username" autofocus autocomplete="off"
                               onkeyup="validateCharNum(this)" maxlength="20">
                    </span>
                </div>

                <div class="rit-field">
                    <label for="a_password">Password</label>
                    <span class="rit-input">
                        <svg class="glyph" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="4" y="10.5" width="16" height="10" rx="2"></rect>
                            <path d="M8 10.5V7a4 4 0 0 1 8 0v3.5"></path>
                        </svg>
                        <input type="password" id="a_password" name="a_password" class="form-control"
                               placeholder="Password" maxlength="12" autocomplete="off">
                        <button type="button" class="rit-eye" id="togglePassword" aria-label="Show password" aria-pressed="false">
                            <svg class="on-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12z"></path>
                                <circle cx="12" cy="12" r="2.7"></circle>
                            </svg>
                            <svg class="off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M10.7 6.1A9.9 9.9 0 0 1 12 5.5c6.4 0 10 6.5 10 6.5a17.6 17.6 0 0 1-3.4 4.2M6.4 7.8A17.4 17.4 0 0 0 2 12s3.6 6.5 10 6.5a10 10 0 0 0 4-.8"></path>
                                <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"></path>
                                <path d="M3 3l18 18"></path>
                            </svg>
                        </button>
                    </span>
                </div>

                <button class="rit-submit" type="submit" name="btnSubmit" value="Sign in">
                    <span class="spin" aria-hidden="true"></span>SIGN IN
                </button>

            </form>

            <p class="rit-reset" style="display:none;"><a href="forgot_password">Forgot your password?</a></p>

        </div>

        <p class="rit-foot">&copy; <?PHP echo date('Y'); ?> RIT Possibilities</p>

    </main>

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
    <script>
    (function () {
        'use strict';

        var pwd    = document.getElementById('a_password');
        var toggle = document.getElementById('togglePassword');
        var form   = document.querySelector('.form-signin');

        if (toggle && pwd) {
            toggle.addEventListener('click', function () {
                var show = pwd.getAttribute('type') === 'password';
                pwd.setAttribute('type', show ? 'text' : 'password');
                toggle.classList.toggle('on', show);
                toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
                toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                pwd.focus();
            });
        }

        /* Spinner only. The button is never disabled, or btnSubmit would not post. */
        if (form) {
            form.addEventListener('submit', function () {
                var btn = form.querySelector('.rit-submit');
                if (btn) { btn.classList.add('busy'); }
            });
        }

        document.addEventListener('click', function (e) {
            var closer = e.target.closest ? e.target.closest('[data-dismiss="alert"]') : null;
            if (!closer) { return; }
            var box = closer.closest('.alert');
            if (box && box.parentNode) {
                e.preventDefault();
                box.parentNode.removeChild(box);
            }
        });
    })();
    </script>
</body>
</html>