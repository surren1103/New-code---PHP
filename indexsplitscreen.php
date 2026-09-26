<?PHP 
session_start();
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
$from_webpage=$_SESSION['empusername_login'];
$_SESSION['empusername_login']='';
$_SESSION['empuserid_login']='';
$_SESSION['empuserauth_login']='';
$_SESSION['accessid_login']='';
$_SESSION['access_type']='';
ob_start();
include_once('config.php');
include_once('log.php');
require_once('password.php');
$wrongusername='';


//////////////Set Time Zone/////////////////
// $query_time_zone="SELECT * FROM basic_setup_tb Where del = 1" ;

// $result_time_zone=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_time_zone);
// if($result_time_zone)
// {
// $rows_time_zone = mysqli_fetch_array($result_time_zone);
// $time_zone = $rows_time_zone['time_zone']; 
// $bs_site_url=$rows_time_zone['site_url'];
// }
date_default_timezone_set($time_zone);
$a_user_dt=date("Y-m-d H:i:s");
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_os=$_SERVER['HTTP_USER_AGENT'];



// if(!isset($_SERVER["HTTPS"]) || $_SERVER["HTTPS"] !="on")
// {
//     //Tell the browser to redirect to the HTTPS URL.
//     header("Location: ".$bs_site_url);
//     //Prevent the rest of the script from executing.
//     exit;
// }

$past_fivemin=date('Y-m-d H:i:s', strtotime('-5 minutes', strtotime(date('d-m-Y H:i:s'))));
$sql_1=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT log_timestamp FROM log_tb WHERE log_ipaddress='$a_user_ip' AND log_page='index' AND log_status!='Successful'  AND log_timestamp>='$past_fivemin'");

if(mysqli_num_rows($sql_1)<5)
{
	
if(trim($from_webpage)!='')
{
	
//$from_webpage = mysqli_real_escape_string($from_webpage);
$from_webpage = strtoupper(strtolower($from_webpage));
$sql="SELECT * FROM web_account_setup WHERE member_id='$from_webpage' AND del=1";

$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
if($result)
{
$rows = mysqli_fetch_array($result);
$a_username = $rows['member_id'];
$a_address_email = $rows['address_email'];
$a_password = $rows['password'];
$re_password = $rows['reset_password'];
$user_id=$rows['id'];
$auth_type=$rows['access_type'];

if($a_password!=NULL  && $a_username!=NULL   && $from_webpage!=NULL)
{
if(strtolower($a_username)==strtolower($from_webpage))
{

$results=access_check($user_id,$a_username,$auth_type,$a_username,$a_user_dt,$a_user_ip,$a_user_os);
if($results[0]==1)
{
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
$button = $_POST['btnSubmit'];
if($button=="Sign in")
{
// Define $myusername and $mypassword
$myusername_login=$_POST['a_username'];
$mypassword_login=$_POST['a_password'];
// To protect mysqli injection (more detail about mysqli injection)
$myusername_login = trim(addslashes($myusername_login));
$mypassword_login = trim(addslashes($mypassword_login));
//$myusername_login = mysqli_real_escape_string($myusername_login);
//$mypassword_login = mysqli_real_escape_string($mypassword_login);
$myusername_login = strtoupper(strtolower($myusername_login));
$sql="SELECT * FROM web_account_setup WHERE (member_id='$myusername_login' OR address_email='$myusername_login') AND del=1";

$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
if($result)
{
$rows = mysqli_fetch_array($result);
$a_username = $rows['member_id'];
$a_address_email = $rows['address_email'];
$a_password = $rows['password'];
$re_password = $rows['reset_password'];
$user_id=$rows['id'];
$auth_type=$rows['access_type'];
$a_username=strtoupper(strtolower($a_username));
//$auth_type=$rows['authentication_type'];
//$access_type=$rows['access_type'];
}
// mysqli_num_row is counting table row
// If result matched $myusername and $mypassword, table row must be 1 row
$a_password=decrypt($a_password);

$a_password=trim($a_password);
if($a_password!=NULL && $mypassword_login!=NULL && ($a_username!=NULL || $a_address_email!=NULL) && $myusername_login!=NULL)
{
if($a_password==$mypassword_login && (strtolower($a_username)==strtolower($myusername_login) || strtolower($a_address_email)==strtolower($myusername_login)) )
{ 
$results=access_check($user_id,$a_username,$auth_type,$a_username,$a_user_dt,$a_user_ip,$a_user_os);
if($results[0]==1)
{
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
if(mysqli_num_rows($sql_menu)>0)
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
/*if($ig_access_id)
{
$string = file_get_contents("http://igrapix.org/attendance/igaccess.php?id=$ig_access_id&app=iGA001");
$json=json_decode($string,true);
$ig_access_allow=$json['allow_flag'];
}*/

if($auth_type=='admin' || $auth_type=='Global')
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
if(mysqli_num_rows($result_access_1)==1)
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
$allow_day_temp=explode(',',$allow_day);
$allow_from_time =strtotime($allow_from_time_ref);
$allow_to_time=strtotime($allow_to_time_ref);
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
$from_date_ref=strtotime($from_date_ref);
$to_date_ref=strtotime($to_date_ref);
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
	$random_id_1_check=md5($random_id_1);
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
	$random_id_2_check=md5($random_id_2);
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
	$random_id_3_check=md5($random_id_3);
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
	$random_id_4_check=md5($random_id_4);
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
if($json['err_msg'])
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
<html lang="en" data-theme="light" data-color-theme="ocean">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <meta name="theme-color" content="#1D5D93">
    <title>RIT-Central Login</title>
    <link rel="stylesheet" href="assets_index/bootstrap/css/bootstrap.min.css">

    <script>
    /* Match the theme the user already picked inside the ERP (header.php writes these keys).
       Runs before paint so there is no flash of the wrong theme. */
    (function () {
        try {
            var a = localStorage.getItem('erpAppearance') || 'light';
            var c = localStorage.getItem('erpColorTheme') || 'ocean';
            var resolved = a === 'auto'
                ? ((window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light')
                : (a === 'dark' ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', resolved);
            document.documentElement.setAttribute('data-appearance', a);
            document.documentElement.setAttribute('data-color-theme', c);
        } catch (e) {}
    })();
    </script>

    <style>
    /* ============================================================
       ERP Login — tokens mirror erp-modern.css so the sign-in page
       and the application share one visual language.
       ============================================================ */
    :root{
        --erp-primary:#1D5D93; --erp-primary-light:#2E7EBF; --erp-primary-dark:#174A75;
        --erp-primary-soft:#E8F2FA; --erp-accent:#F0805A; --erp-accent-hover:#DD6D49;
        --erp-bg:#F7FAFC; --erp-surface:#FFFFFF; --erp-surface-alt:#F8FAFC;
        --erp-border:#E5EAF0; --erp-text:#243444; --erp-muted:#718096;
        --erp-danger:#D64545; --erp-radius:14px;
        --erp-panel-fg:#FFFFFF;
        --erp-font:-apple-system,BlinkMacSystemFont,"Segoe UI","Open Sans",Roboto,"Helvetica Neue",Arial,sans-serif;
    }
    html[data-color-theme="ocean"]{--erp-primary:#1D5D93;--erp-primary-light:#2E7EBF;--erp-primary-dark:#174A75;--erp-primary-soft:#E8F2FA;--erp-accent:#F0805A;--erp-accent-hover:#DD6D49}
    html[data-color-theme="midnight"]{--erp-primary:#0D1B2A;--erp-primary-light:#24445F;--erp-primary-dark:#07111C;--erp-primary-soft:#E9EEF3;--erp-accent:#E8935C;--erp-accent-hover:#C9662E}
    html[data-color-theme="teal"]{--erp-primary:#115E59;--erp-primary-light:#0F766E;--erp-primary-dark:#0B4A46;--erp-primary-soft:#E3F5F2;--erp-accent:#F59E72;--erp-accent-hover:#DE8057}
    html[data-color-theme="indigo"]{--erp-primary:#4F46A5;--erp-primary-light:#6366C7;--erp-primary-dark:#3D3785;--erp-primary-soft:#EEEDFF;--erp-accent:#F0805A;--erp-accent-hover:#DD6D49}

    html[data-theme="dark"]{
        color-scheme:dark;
        --erp-bg:#0F172A; --erp-surface:#172033; --erp-surface-alt:#1E293B;
        --erp-border:#2B3A50; --erp-text:#E8EEF7; --erp-muted:#94A3B8;
    }
    html[data-theme="dark"][data-color-theme="ocean"]{--erp-primary-soft:#18344D}
    html[data-theme="dark"][data-color-theme="midnight"]{--erp-primary-soft:#243447}
    html[data-theme="dark"][data-color-theme="teal"]{--erp-primary-soft:#163D3A}
    html[data-theme="dark"][data-color-theme="indigo"]{--erp-primary-soft:#302E58}

    *,*::before,*::after{box-sizing:border-box}
    html,body{height:100%}
    body{
        margin:0; padding:0;
        background:var(--erp-bg);
        color:var(--erp-text);
        font-family:var(--erp-font);
        font-size:14px;
        -webkit-font-smoothing:antialiased;
    }

    /* ---------- Shell ---------- */
    .erp-login{
        display:grid;
        grid-template-columns:1.05fr .95fr;
        min-height:100vh;
        min-height:100dvh;
    }

    /* ---------- Left: brand panel ---------- */
    .erp-login-brand{
        position:relative;
        display:flex;
        flex-direction:column;
        justify-content:space-between;
        padding:44px 52px;
        overflow:hidden;
        color:var(--erp-panel-fg);
        background:var(--erp-primary); /* fallback: no color-mix() */
        background:
            linear-gradient(155deg,
                color-mix(in srgb,var(--erp-primary) 88%,#000) 0%,
                var(--erp-primary) 46%,
                var(--erp-primary-light) 100%);
    }
    /* Signature: a faint blueprint grid — the ledger/schedule world this ERP lives in. */
    .erp-login-brand::before{
        content:"";
        position:absolute; inset:0;
        background-image:
            linear-gradient(rgba(255,255,255,.055) 1px,transparent 1px),
            linear-gradient(90deg,rgba(255,255,255,.055) 1px,transparent 1px);
        background-size:52px 52px;
        mask-image:radial-gradient(120% 90% at 22% 18%,#000 35%,transparent 78%);
        -webkit-mask-image:radial-gradient(120% 90% at 22% 18%,#000 35%,transparent 78%);
    }
    .erp-login-brand::after{
        content:"";
        position:absolute;
        right:-140px; bottom:-160px;
        width:460px; height:460px;
        border-radius:50%;
        background:radial-gradient(circle at 30% 30%,rgba(240,128,90,.42),transparent 62%);
        background:radial-gradient(circle at 30% 30%,
            color-mix(in srgb,var(--erp-accent) 42%,transparent),transparent 62%);
        filter:blur(6px);
    }
    .erp-login-brand > *{position:relative;z-index:1}

    .erp-brand-mark{
        display:inline-flex; align-items:center; gap:12px;
        font-size:15px; font-weight:600; letter-spacing:.01em;
    }
    .erp-brand-mark .mark{
        width:42px; height:42px; flex:0 0 42px;
        display:grid; place-items:center;
        border-radius:11px;
        background:rgba(255,255,255,.14);
        border:1px solid rgba(255,255,255,.22);
        font-size:15px; font-weight:700; letter-spacing:.04em;
    }
    .erp-brand-copy{max-width:460px; padding:38px 0}
    .erp-eyebrow{
        display:block;
        margin:0 0 16px;
        font-size:11px; font-weight:700;
        letter-spacing:.16em; text-transform:uppercase;
        color:var(--erp-accent);
        color:color-mix(in srgb,var(--erp-accent) 70%,#fff);
    }
    .erp-brand-copy h1{
        margin:0 0 16px;
        font-size:38px; line-height:1.15; font-weight:650;
        letter-spacing:-.02em;
    }
    .erp-brand-copy h1 em{
        font-style:normal;
        display:inline-block;
        padding-bottom:2px;
        border-bottom:3px solid var(--erp-accent);
    }
    .erp-brand-copy p{
        margin:0;
        font-size:15px; line-height:1.65;
        color:rgba(255,255,255,.78);
    }
    .erp-brand-modules{
        display:flex; flex-wrap:wrap; gap:8px;
        margin:26px 0 0; padding:0; list-style:none;
    }
    .erp-brand-modules li{
        padding:7px 13px;
        border:1px solid rgba(255,255,255,.2);
        border-radius:999px;
        background:rgba(255,255,255,.07);
        font-size:12.5px;
        color:rgba(255,255,255,.9);
    }
    .erp-brand-foot{
        display:flex; align-items:center; gap:10px;
        font-size:12px;
        color:rgba(255,255,255,.6);
    }
    .erp-brand-foot .dot{
        width:6px; height:6px; border-radius:50%;
        background:var(--erp-accent);
    }

    /* ---------- Right: form ---------- */
    .erp-login-form{
        display:flex; align-items:center; justify-content:center;
        padding:48px 40px;
        background:var(--erp-surface);
    }
    .erp-form-inner{width:100%; max-width:392px}

    .erp-form-inner h2{
        margin:0 0 6px;
        font-size:26px; font-weight:650; letter-spacing:-.015em;
        color:var(--erp-text);
    }
    .erp-form-sub{
        margin:0 0 28px;
        font-size:14px; color:var(--erp-muted);
    }

    .erp-field{margin-bottom:18px}
    .erp-field label{
        display:block;
        margin:0 0 7px;
        font-size:12.5px; font-weight:600;
        letter-spacing:.01em;
        color:var(--erp-text);
    }
    .erp-input-wrap{position:relative; display:block}
    .erp-input-wrap .lead-icon{
        position:absolute; left:14px; top:50%;
        transform:translateY(-50%);
        width:17px; height:17px;
        color:var(--erp-muted);
        pointer-events:none;
    }
    .erp-login .form-control{
        display:block;
        width:100%;
        height:48px;
        padding:0 14px 0 42px;
        border:1px solid var(--erp-border);
        border-radius:10px;
        background:var(--erp-surface-alt);
        color:var(--erp-text);
        font-family:inherit;
        font-size:14.5px;
        line-height:normal;
        box-shadow:none;
        transition:border-color .16s ease,box-shadow .16s ease,background .16s ease;
    }
    .erp-login .form-control::placeholder{color:var(--erp-muted); opacity:.75}
    .erp-login .form-control:hover{border-color:var(--erp-primary-light);border-color:color-mix(in srgb,var(--erp-primary) 32%,var(--erp-border))}
    .erp-login .form-control:focus{
        outline:0;
        background:var(--erp-surface);
        border-color:var(--erp-primary-light);
        box-shadow:0 0 0 3px rgba(46,126,191,.16);
        box-shadow:0 0 0 3px color-mix(in srgb,var(--erp-primary) 16%,transparent);
    }
    #a_password{padding-right:46px}

    .erp-reveal{
        position:absolute; right:6px; top:50%;
        transform:translateY(-50%);
        width:36px; height:36px;
        display:grid; place-items:center;
        border:0; border-radius:8px;
        background:transparent;
        color:var(--erp-muted);
        cursor:pointer;
    }
    .erp-reveal:hover{background:var(--erp-primary-soft); color:var(--erp-primary)}
    .erp-reveal svg{width:18px; height:18px}
    .erp-reveal .icon-hide{display:none}
    .erp-reveal.is-on .icon-hide{display:block}
    .erp-reveal.is-on .icon-show{display:none}

    .erp-caps{
        display:none;
        margin-top:7px;
        font-size:12px;
        color:var(--erp-accent-hover);
    }
    .erp-caps.is-on{display:block}

    .erp-login .btn-signin{
        width:100%;
        height:48px;
        margin-top:6px;
        border:0; border-radius:10px;
        background:var(--erp-primary);
        color:#fff;
        font-family:inherit;
        font-size:15px; font-weight:600; letter-spacing:.01em;
        cursor:pointer;
        transition:background .16s ease,transform .12s ease,box-shadow .16s ease;
    }
    .erp-login .btn-signin:hover{
        background:var(--erp-primary-dark);
        box-shadow:0 8px 20px rgba(29,93,147,.28);
        box-shadow:0 8px 20px color-mix(in srgb,var(--erp-primary) 28%,transparent);
    }
    .erp-login .btn-signin:active{transform:translateY(1px)}
    .erp-login .btn-signin:focus-visible{
        outline:3px solid var(--erp-primary-light);
        outline:3px solid color-mix(in srgb,var(--erp-primary) 40%,transparent);
        outline-offset:2px;
    }
    .btn-signin .spinner{
        display:none;
        width:15px; height:15px;
        margin-right:9px;
        vertical-align:-2px;
        border:2px solid rgba(255,255,255,.4);
        border-top-color:#fff;
        border-radius:50%;
        animation:erpSpin .7s linear infinite;
    }
    .btn-signin.is-busy .spinner{display:inline-block}
    @keyframes erpSpin{to{transform:rotate(360deg)}}

    .erp-form-links{
        margin:18px 0 0;
        text-align:center;
        font-size:13px;
    }
    .erp-form-links a{
        color:var(--erp-primary);
        font-weight:600;
        text-decoration:none;
    }
    .erp-form-links a:hover{text-decoration:underline}

    .erp-form-foot{
        margin:30px 0 0;
        padding-top:18px;
        border-top:1px solid var(--erp-border);
        text-align:center;
        font-size:11.5px;
        color:var(--erp-muted);
        line-height:1.6;
    }

    /* ---------- Alert (server messages keep their original markup) ---------- */
    .erp-message{margin:0 0 20px}
    .erp-message:empty{display:none}
    .erp-login .alert{
        position:relative;
        margin:0 0 18px;
        padding:13px 40px 13px 14px;
        border:1px solid rgba(214,69,69,.32);
        border:1px solid color-mix(in srgb,var(--erp-danger) 32%,transparent);
        border-left:3px solid var(--erp-danger);
        border-radius:10px;
        background:#FCEDED;
        background:color-mix(in srgb,var(--erp-danger) 9%,var(--erp-surface));
        color:#A93232;
        color:color-mix(in srgb,var(--erp-danger) 78%,var(--erp-text));
        font-size:13.5px; line-height:1.55;
        opacity:1;                 /* BS4 ".fade" without ".show" would hide this */
        text-shadow:none;
    }
    .erp-login .alert strong{font-weight:700}
    .erp-login .alert .close{
        position:absolute; top:8px; right:9px;
        width:26px; height:26px;
        padding:0; border:0;
        border-radius:6px;
        background:transparent;
        color:inherit;
        opacity:.6;
        font-size:15px; line-height:26px;
        cursor:pointer;
    }
    .erp-login .alert .close:hover{opacity:1; background:rgba(0,0,0,.06)}
    /* The legacy markup uses <i class="icon-remove">; no icon font is loaded here. */
    .erp-login .alert .close .icon-remove::before{content:"\00d7"; font-style:normal; font-size:19px}

    /* ---------- Responsive ---------- */
    @media (max-width:1100px){
        .erp-login-brand{padding:38px 40px}
        .erp-brand-copy h1{font-size:33px}
    }
    @media (max-width:900px){
        .erp-login{grid-template-columns:1fr; min-height:0}
        .erp-login-brand{
            padding:30px 26px 34px;
            min-height:auto;
        }
        .erp-brand-copy{padding:24px 0 0; max-width:none}
        .erp-brand-copy h1{font-size:27px}
        .erp-brand-copy p{font-size:14px}
        .erp-brand-modules{margin-top:20px}
        .erp-brand-foot{display:none}
        .erp-login-form{padding:34px 26px 46px}
        .erp-form-inner{max-width:440px}
    }
    @media (max-width:420px){
        .erp-login-brand{padding:24px 20px 28px}
        .erp-brand-copy h1{font-size:24px}
        .erp-brand-modules li{font-size:12px; padding:6px 11px}
        .erp-login-form{padding:28px 20px 38px}
        .erp-form-inner h2{font-size:23px}
    }
    /* Short landscape phones: let the page scroll instead of squeezing */
    @media (max-height:620px) and (min-width:901px){
        .erp-login-brand{padding:30px 44px}
        .erp-brand-copy{padding:20px 0}
        .erp-brand-copy h1{font-size:30px}
    }
    @media (prefers-reduced-motion:reduce){
        *,*::before,*::after{animation-duration:.001ms!important;transition-duration:.001ms!important}
    }
    </style>
</head>

<body class="erp-login-body">
    <main class="erp-login">

        <!-- Brand panel -->
        <section class="erp-login-brand">
            <div class="erp-brand-mark">
                <span class="mark">APD</span>
                <span>RIT Central</span>
            </div>

            <div class="erp-brand-copy">
                <span class="erp-eyebrow">Enterprise Resource Planning</span>
                <h1>One sign-in for <em>every department</em>.</h1>
                <p>Admissions, attendance, fees, library, payroll and reporting — the same records, updated once, available to everyone who needs them.</p>
                <ul class="erp-brand-modules">
                    <li>Admissions</li>
                    <li>Attendance</li>
                    <li>Fees</li>
                    <li>Library</li>
                    <li>Payroll</li>
                    <li>Reports</li>
                </ul>
            </div>

            <div class="erp-brand-foot">
                <span class="dot"></span>
                <span>Authorised users only. Activity on this system is logged.</span>
            </div>
        </section>

        <!-- Sign-in panel -->
        <section class="erp-login-form">
            <div class="erp-form-inner">
                <h2>Sign in</h2>
                <p class="erp-form-sub">Use the account issued by your administrator.</p>

                <div class="erp-message"><?PHP    echo $wrongusername ?></div>

                <form class="cmxform form-signin" method="post" autocomplete="off">
                    <div class="erp-field">
                        <label for="a_username">Username</label>
                        <span class="erp-input-wrap">
                            <svg class="lead-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                            <input type="text" id="a_username" name="a_username" class="form-control"
                                   placeholder="Enter your username" autofocus autocomplete="off"
                                   onkeyup="validateCharNum(this)" maxlength="20">
                        </span>
                    </div>

                    <div class="erp-field">
                        <label for="a_password">Password</label>
                        <span class="erp-input-wrap">
                            <svg class="lead-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="4" y="10.5" width="16" height="10" rx="2"></rect>
                                <path d="M8 10.5V7a4 4 0 0 1 8 0v3.5"></path>
                            </svg>
                            <input type="password" id="a_password" name="a_password" class="form-control"
                                   placeholder="Enter your password" maxlength="12" autocomplete="off">
                            <button type="button" class="erp-reveal" id="togglePassword"
                                    aria-label="Show password" aria-pressed="false" tabindex="0">
                                <svg class="icon-show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12z"></path>
                                    <circle cx="12" cy="12" r="2.7"></circle>
                                </svg>
                                <svg class="icon-hide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M10.7 6.1A9.9 9.9 0 0 1 12 5.5c6.4 0 10 6.5 10 6.5a17.6 17.6 0 0 1-3.4 4.2M6.4 7.8A17.4 17.4 0 0 0 2 12s3.6 6.5 10 6.5a10 10 0 0 0 4-.8"></path>
                                    <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"></path>
                                    <path d="M3 3l18 18"></path>
                                </svg>
                            </button>
                        </span>
                        <span class="erp-caps" id="capsHint">Caps Lock is on.</span>
                    </div>

                    <button class="btn-signin" type="submit" name="btnSubmit" value="Sign in">
                        <span class="spinner" aria-hidden="true"></span>Sign in
                    </button>
                </form>

                <p class="erp-form-links" style="display:none;">
                    <a href="forgot_password">Forgot your password?</a>
                </p>

                <p class="erp-form-foot">
                    Trouble signing in? Contact the system administrator.<br>
                    &copy; <?PHP echo date('Y'); ?> RIT Central &middot; All rights reserved.
                </p>
            </div>
        </section>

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
        var caps   = document.getElementById('capsHint');
        var form   = document.querySelector('.form-signin');

        /* Show / hide password */
        if (toggle && pwd) {
            toggle.addEventListener('click', function () {
                var show = pwd.getAttribute('type') === 'password';
                pwd.setAttribute('type', show ? 'text' : 'password');
                toggle.classList.toggle('is-on', show);
                toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
                toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                pwd.focus();
            });
        }

        /* Caps Lock hint */
        function capsCheck(e) {
            if (!caps || typeof e.getModifierState !== 'function') { return; }
            caps.classList.toggle('is-on', e.getModifierState('CapsLock'));
        }
        if (pwd) {
            pwd.addEventListener('keydown', capsCheck);
            pwd.addEventListener('keyup', capsCheck);
            pwd.addEventListener('blur', function () {
                if (caps) { caps.classList.remove('is-on'); }
            });
        }

        /* Submit feedback. The button is never disabled — disabling it would drop
           btnSubmit from the POST body and the server check would fail. */
        if (form) {
            form.addEventListener('submit', function () {
                var btn = form.querySelector('.btn-signin');
                if (btn) { btn.classList.add('is-busy'); }
            });
        }

        /* Dismiss the server message without depending on Bootstrap's JS version */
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