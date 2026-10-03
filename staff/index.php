<?PHP 
// ---- login-page session hardening: cookie-only sessions, HttpOnly, SameSite, strict ids, no error display ----
$__https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (strtolower((string)(isset($_SERVER['HTTP_X_FORWARDED_PROTO']) ? $_SERVER['HTTP_X_FORWARDED_PROTO'] : '')) === 'https');
ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');
session_set_cookie_params(array('lifetime' => 0, 'path' => '/', 'secure' => $__https, 'httponly' => true, 'samesite' => 'Lax'));
session_start();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
$from_webpage=$_SESSION['stclgusername_login'];
$_SESSION['stclgusername_login'] = '';
$_SESSION['stclguserid_login'] = '';
ob_start();
include_once('config.php');
include_once('log.php');
$wrongusername='';
$wrongusername_kind='';

// The old "remember me" stored the Staff ID, the PIN (plain text) and a flag in cookies. Expire them for good.
// Only these three legacy cookies are touched; the session cookie is left alone.
$__legacy_paths = array_unique(array(rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/', '/'));
foreach (array('username', 'password', 'rme') as $__c) {
    if (isset($_COOKIE[$__c])) {
        foreach ($__legacy_paths as $__p) {
            setcookie($__c, '', array('expires' => time() - 3600, 'path' => $__p));
        }
        unset($_COOKIE[$__c]);
    }
}

// Request dump for the audit log with secrets masked (the PIN must never reach a log).
if (!function_exists('cis_login_safe_request')) {
    function cis_login_safe_request()
    {
        $r = $_REQUEST;
        foreach (array('password-input', 'csrf_token', 'password', 'a_password') as $k) {
            if (isset($r[$k])) { $r[$k] = '***'; }
        }
        return $r;
    }
}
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

// The audit logger (log.php) needs a session marker on EVERY branch, including the lockout branch below.
// Previously a brand-new session was locked out with an empty marker -> SQL error in log.php -> HTTP 500.
if (empty($_SESSION['stclgusername_session_id'])) {
    $_SESSION['stclgusername_session_id'] = date('dmyHis') . rand(1000, 9999);
}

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
if (empty($_SESSION['staff_login_csrf'])) {
    $_SESSION['staff_login_csrf'] = bin2hex(random_bytes(32));
}
if($_SERVER['REQUEST_METHOD'] == "POST")
{
$button = $_POST['btnSubmit'];
$__csrf_ok = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) && isset($_SESSION['staff_login_csrf']) && hash_equals((string)$_SESSION['staff_login_csrf'], $_POST['csrf_token']);
if($button=="Sign in" && !$__csrf_ok)
{
// Rejected before any lookup: no authentication attempt, and nothing that counts toward the lockout.
$wrongusername = 'Your sign-in form has expired. Please try again.';
$wrongusername_kind = 'expired';
$_SESSION['staff_login_csrf'] = bin2hex(random_bytes(32));
}
else if($button=="Sign in")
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

// One identity per PHP session: the admin app and the staff portal share one session cookie,
// so drop any admin login (incl. Global) before the staff identity is established.
foreach (array('empusername_login', 'empuserid_login', 'empuserauth_login', 'accessid_login', 'access_type', 'empusername_session_id') as $__k) { unset($_SESSION[$__k]); }
session_regenerate_id(true); // fresh session id once the login is proven (session fixation defence)
$_SESSION['stclgusername_login'] = $a_username;
$_SESSION['stclguserid_login'] = trim($user_id);
unset($_SESSION['staff_login_csrf']);

// Remember me = remember the Staff ID only. The PIN is never written to a cookie.
$__rm_path = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/';
if(!empty($_POST['remember_me']))
{
setcookie('cis_staff_id', preg_replace('/\D+/', '', (string)$myusername_login), array('expires' => time() + 3600 * 24 * 30, 'path' => $__rm_path, 'secure' => $__https, 'httponly' => true, 'samesite' => 'Lax'));
}
else
{
setcookie('cis_staff_id', '', array('expires' => time() - 3600, 'path' => $__rm_path, 'secure' => $__https, 'httponly' => true, 'samesite' => 'Lax'));
}

header("location:dashboard");
exit;


}
else
{
 $wrongusername = 'Incorrect Staff ID or PIN. Please check your details and try again.';
$wrongusername_kind = 'error';
 $log_object=array('index','login','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
else
{
 $wrongusername = 'Incorrect Staff ID or PIN. Please check your details and try again.';
$wrongusername_kind = 'error';
 $log_object=array('index','login','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
else
{
$bs_post_data = print_r(cis_login_safe_request(), true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array('index','View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
else
{
$bs_post_data = print_r(cis_login_safe_request(), true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array('index','View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
else
{
 $wrongusername = 'Your login has been temporarily disabled due to excessive login failures. Please try again in 5 minutes.';
$wrongusername_kind = 'locked';
 $log_object=array('index','View','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
ob_end_flush();


?>
<?PHP
/* ---------------------------------------------------------------------------
   PRESENTATION ONLY. All authentication, throttling, logging and session
   handling happens above this point. Nothing below reads or prints the PIN.
   --------------------------------------------------------------------------- */
$__h        = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$__inst     = defined('ADMIN_TITLE') ? (string)ADMIN_TITLE : 'Staff Portal';
$__prefill  = substr(preg_replace('/\D+/', '', (string)(isset($_POST['username-input']) ? $_POST['username-input'] : (isset($_COOKIE['cis_staff_id']) ? $_COOKIE['cis_staff_id'] : ''))), 0, 20);
$__remember = ($_SERVER['REQUEST_METHOD'] === 'POST') ? !empty($_POST['remember_me']) : isset($_COOKIE['cis_staff_id']);
$__csrf     = isset($_SESSION['staff_login_csrf']) ? (string)$_SESSION['staff_login_csrf'] : '';
$__error    = (isset($wrongusername) && trim((string)$wrongusername) !== '') ? trim((string)$wrongusername) : '';
$__year     = date('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="referrer" content="same-origin">
<meta name="robots" content="noindex">
<title>Staff Login &middot; <?PHP echo $__h($__inst); ?></title>
<style>
:root{
  --navy-950:#071a2e; --navy-900:#0b2540; --navy-800:#123b5e; --navy-700:#1b5282; --navy-100:#e7eff7;
  --ink:#14202b; --muted:#566676; --paper:#ffffff; --mist:#f2f5f9;
  --hair:rgba(18,59,94,.14); --hair-strong:rgba(18,59,94,.28);
  --danger:#a8201a; --danger-bg:#fdf1f0; --danger-hair:rgba(168,32,26,.28);
  --ease:cubic-bezier(.32,.72,0,1);
  --font:"Segoe UI Variable Text","Segoe UI",system-ui,-apple-system,"Noto Sans","DejaVu Sans",sans-serif;
}
*,*::before,*::after{box-sizing:border-box}
html{-webkit-text-size-adjust:100%;text-size-adjust:100%}
body{margin:0;font-family:var(--font);color:var(--ink);background:var(--mist);line-height:1.5;-webkit-font-smoothing:antialiased}
.sr-only{position:absolute;width:1px;height:1px;margin:-1px;padding:0;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap;border:0}
[hidden]{display:none!important}
svg{display:block}
.ico{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.25;stroke-linecap:round;stroke-linejoin:round;flex:none}

/* ---------- page grid: brand panel + form panel ---------- */
.page{min-height:100vh;min-height:100dvh;display:grid;grid-template-columns:minmax(0,1fr)}
@media (min-width:960px){ .page{grid-template-columns:minmax(0,1.05fr) minmax(0,1fr)} }

/* ---------- brand panel ---------- */
.brand{position:relative;color:#eaf1f8;background:
  radial-gradient(120% 90% at 0% 0%,rgba(63,124,186,.35) 0%,rgba(63,124,186,0) 55%),
  linear-gradient(165deg,var(--navy-800) 0%,var(--navy-950) 100%);
  padding:28px 24px;display:flex;flex-direction:column;gap:28px;min-width:0}
.brand-top{display:flex;align-items:center;gap:14px;min-width:0}
.logo-plate{background:#fff;border-radius:14px;padding:9px 14px;box-shadow:0 0 0 1px rgba(255,255,255,.35),0 10px 30px -12px rgba(0,0,0,.45);display:inline-flex;max-width:100%}
.logo-plate img{height:40px;width:auto;max-width:100%;display:block}
.brand-body{display:none}
.brand-foot{display:none}
@media (min-width:960px){
  .brand{padding:clamp(40px,5vw,72px);justify-content:space-between;gap:48px}
  .brand-body{display:block}
  .brand-foot{display:block;font-size:13px;color:rgba(234,241,248,.72)}
  .logo-plate img{height:48px}
}
.eyebrow{display:inline-flex;align-items:center;gap:8px;padding:6px 12px;border-radius:999px;font-size:11px;letter-spacing:.16em;text-transform:uppercase;font-weight:600}
.brand .eyebrow{background:rgba(255,255,255,.08);box-shadow:0 0 0 1px rgba(255,255,255,.18) inset;color:#d6e4f2}
.brand h2{margin:20px 0 14px;font-size:clamp(30px,3.4vw,46px);line-height:1.08;letter-spacing:-.02em;font-weight:650;max-width:15ch}
.brand p.lead{margin:0 0 36px;font-size:16px;color:rgba(234,241,248,.82);max-width:42ch}
.features{list-style:none;margin:0;padding:0;display:grid;gap:12px;max-width:440px}
.features li{display:flex;align-items:center;gap:14px;padding:12px 14px;border-radius:16px;background:rgba(255,255,255,.06);box-shadow:0 0 0 1px rgba(255,255,255,.10) inset;font-size:15px}
.features .ico{width:22px;height:22px;color:#a9c9e6}

/* ---------- form panel ---------- */
.panel{display:flex;align-items:center;justify-content:center;padding:28px 16px 36px;min-width:0;
  background:radial-gradient(90% 60% at 100% 0%,rgba(27,82,130,.07) 0%,rgba(27,82,130,0) 60%),var(--mist)}
@media (min-width:960px){ .panel{padding:48px} }
.card-wrap{width:100%;max-width:440px}

/* double-bezel card: outer shell + inner core */
.shell{padding:6px;border-radius:30px;background:rgba(18,59,94,.045);box-shadow:0 0 0 1px var(--hair);
  animation:rise .55s var(--ease) both}
.core{border-radius:24px;background:var(--paper);padding:30px 26px 26px;
  box-shadow:inset 0 1px 0 rgba(255,255,255,.9),0 1px 2px rgba(11,37,64,.04),0 24px 48px -24px rgba(11,37,64,.28)}
@media (min-width:480px){ .core{padding:36px 36px 32px} }
@keyframes rise{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}

.core .eyebrow{background:var(--navy-100);color:var(--navy-800)}
.core h1{margin:18px 0 6px;font-size:28px;line-height:1.15;letter-spacing:-.02em;font-weight:650;color:var(--navy-900)}
.sub{margin:0 0 22px;color:var(--muted);font-size:15px}

/* notice (server errors) */
.notice{display:flex;gap:12px;align-items:flex-start;margin:0 0 18px;padding:12px 14px;border-radius:14px;background:var(--danger-bg);color:#6f1612;box-shadow:0 0 0 1px var(--danger-hair);font-size:14px}
.notice .ico{color:var(--danger);margin-top:1px}
.notice:focus{outline:3px solid rgba(168,32,26,.35);outline-offset:2px}

/* fields */
.field{margin:0 0 16px}
.field label{display:block;margin:0 0 7px;font-size:13px;font-weight:600;color:var(--navy-900);letter-spacing:.01em}
.control{position:relative;display:flex;align-items:center;border-radius:14px;background:#fff;box-shadow:0 0 0 1px var(--hair-strong);
  transition:box-shadow .25s var(--ease),background-color .25s var(--ease)}
.control:hover{box-shadow:0 0 0 1px rgba(18,59,94,.45)}
.control:focus-within{box-shadow:0 0 0 2px var(--navy-700),0 0 0 6px rgba(27,82,130,.18)}
.control .lead-ico{position:absolute;left:14px;color:#6c7f92;pointer-events:none}
.control input{width:100%;min-width:0;height:50px;padding:0 14px 0 44px;border:0;border-radius:14px;background:transparent;font:inherit;font-size:16px;color:var(--ink);outline:none}
.control input::placeholder{color:#8a9aaa}
.control.has-toggle input{padding-right:52px}
.control[data-invalid="true"]{box-shadow:0 0 0 2px var(--danger)}
.control[data-invalid="true"]:focus-within{box-shadow:0 0 0 2px var(--danger),0 0 0 6px rgba(168,32,26,.16)}
.toggle{position:absolute;right:6px;width:40px;height:40px;border:0;border-radius:11px;background:transparent;color:#5d7186;display:grid;place-items:center;cursor:pointer;
  transition:background-color .25s var(--ease),color .25s var(--ease)}
.toggle:hover{background:var(--navy-100);color:var(--navy-800)}
.toggle:focus-visible{outline:3px solid var(--navy-700);outline-offset:1px}
.toggle .off{display:none}
.toggle.is-on .on{display:none}
.toggle.is-on .off{display:block}
.msg{margin:7px 2px 0;font-size:13px;color:var(--danger)}
.hint{margin:7px 2px 0;font-size:13px;color:var(--muted)}
.caps{display:inline-flex;align-items:center;gap:6px}

/* remember me */
.remember{display:flex;gap:12px;align-items:flex-start;margin:4px 0 22px}
.remember input{appearance:none;-webkit-appearance:none;flex:none;width:24px;height:24px;margin:0;border-radius:7px;background:#fff;box-shadow:0 0 0 1px var(--hair-strong);cursor:pointer;display:grid;place-items:center;
  transition:background-color .25s var(--ease),box-shadow .25s var(--ease)}
.remember input::after{content:"";width:10px;height:6px;border-left:2px solid #fff;border-bottom:2px solid #fff;transform:rotate(-45deg) scale(0);margin-top:-2px;transition:transform .25s var(--ease)}
.remember input:checked{background:var(--navy-800);box-shadow:0 0 0 1px var(--navy-800)}
.remember input:checked::after{transform:rotate(-45deg) scale(1)}
.remember input:focus-visible{outline:3px solid var(--navy-700);outline-offset:2px}
.remember label{font-size:14px;color:var(--ink);cursor:pointer;line-height:1.4}
.remember small{display:block;color:var(--muted);font-size:12.5px;margin-top:2px}

/* primary control: slide-to-sign-in pill (same pill, navy gradient and arrow island as the former button) */
.swipe{--x:0px;--pad:7px;position:relative;width:100%;height:56px;border-radius:999px;overflow:hidden;user-select:none;-webkit-user-select:none;
  background:linear-gradient(180deg,var(--navy-700) 0%,var(--navy-800) 100%);color:#fff;
  box-shadow:inset 0 1px 0 rgba(255,255,255,.22),0 12px 24px -12px rgba(11,37,64,.7);
  transition:box-shadow .25s var(--ease)}
.swipe:focus-within{box-shadow:inset 0 1px 0 rgba(255,255,255,.22),0 0 0 3px #fff,0 0 0 6px var(--navy-700)}
.swipe-fill{position:absolute;inset:0;border-radius:inherit;background:rgba(255,255,255,.14);transform:translateX(calc(var(--x) - 100%));pointer-events:none;transition:transform .45s var(--ease)}
.swipe-label{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;padding:0 58px;font-size:15px;font-weight:600;letter-spacing:.01em;white-space:nowrap;pointer-events:none}
.swipe-end{position:absolute;right:calc(var(--pad) + 10px);top:50%;margin-top:-10px;width:20px;height:20px;color:rgba(255,255,255,.7);pointer-events:none;transition:opacity .25s var(--ease)}
.swipe.is-dragging .swipe-end,.swipe.is-loading .swipe-end{opacity:0}
.handle{position:absolute;left:var(--pad);top:var(--pad);width:42px;height:42px;padding:0;border:0;border-radius:50%;background:#fff;color:var(--navy-800);display:grid;place-items:center;cursor:grab;
  touch-action:pan-y;transform:translateX(var(--x));transition:transform .45s var(--ease),box-shadow .25s var(--ease);
  box-shadow:0 1px 2px rgba(11,37,64,.25),0 6px 14px -6px rgba(11,37,64,.6);font:inherit}
.handle:focus-visible{outline:3px solid #fff;outline-offset:2px}
.handle .spin{display:none;width:20px;height:20px;border-radius:50%;border:2px solid rgba(18,59,94,.25);border-top-color:var(--navy-800);animation:spin .8s cubic-bezier(.45,.05,.55,.95) infinite}
.swipe.is-dragging .handle,.swipe.is-dragging .swipe-fill{transition:none}
.swipe.is-dragging .handle{cursor:grabbing}
.swipe.is-loading{cursor:progress}
.swipe.is-loading .handle{cursor:progress;pointer-events:none}
.swipe.is-loading .handle .arrow{display:none}
.swipe.is-loading .handle .spin{display:block}
@keyframes spin{to{transform:rotate(360deg)}}

.help{margin:20px 0 0;text-align:center;font-size:13px;color:var(--muted)}
.foot-mobile{margin:22px 0 0;text-align:center;font-size:12.5px;color:var(--muted)}
@media (min-width:960px){ .foot-mobile{display:none} }

@media (prefers-reduced-motion:reduce){
  *,*::before,*::after{animation-duration:.001ms!important;animation-iteration-count:1!important;transition-duration:.001ms!important}
}
@media (forced-colors:active){
  .control,.shell,.swipe{outline:1px solid CanvasText}
  .handle{border:2px solid ButtonText}
  .handle:focus-visible,.toggle:focus-visible{outline:3px solid Highlight}
}
</style>
</head>
<body>
<div class="page">

  <!-- brand panel -->
  <aside class="brand" aria-label="<?PHP echo $__h($__inst); ?> Staff Portal">
    <div class="brand-top">
      <span class="logo-plate"><img src="assets/images/logo.png?v2" alt="<?PHP echo $__h($__inst); ?> logo" width="150" height="40"></span>
    </div>
    <div class="brand-body">
      <span class="eyebrow">Staff Portal</span>
      <h2>Everything you need, in one place.</h2>
      <p class="lead">Sign in with your Staff ID to see your attendance, payslips, leave requests and circulars.</p>
      <ul class="features">
        <li><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.2"/><path d="M12 7.5V12l3 2"/></svg>Attendance &amp; schedule</li>
        <li><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3.5h12v17l-3-1.8-3 1.8-3-1.8-3 1.8z"/><path d="M9 8.5h6M9 12h6"/></svg>Payslips</li>
        <li><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5.5" width="16" height="14.5" rx="3"/><path d="M4 10h16M8.5 3.5v4M15.5 3.5v4"/></svg>Leave &amp; permission requests</li>
        <li><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 16.5V11a6 6 0 0 1 12 0v5.5l1.5 1.5h-15z"/><path d="M10 20.5a2.2 2.2 0 0 0 4 0"/></svg>Circulars &amp; notices</li>
      </ul>
    </div>
    <div class="brand-foot">&copy; <?PHP echo $__h($__year); ?> <?PHP echo $__h($__inst); ?></div>
  </aside>

  <!-- form panel -->
  <main class="panel">
    <div class="card-wrap">
      <div class="shell">
        <div class="core">
          <span class="eyebrow"><svg class="ico" viewBox="0 0 24 24" aria-hidden="true" style="width:14px;height:14px"><path d="M12 3.5 5 6v5.5c0 4.2 2.8 7.4 7 9 4.2-1.6 7-4.8 7-9V6z"/><path d="m9.2 12 2 2 3.8-4"/></svg>Secure sign-in</span>
          <h1>Staff Login</h1>
          <p class="sub">Sign in to the <?PHP echo $__h($__inst); ?> Staff Portal.</p>

          <?PHP if ($__error !== '') { ?>
          <div class="notice" id="login-error" role="alert" tabindex="-1">
            <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.6"/><path d="M12 7.8v5M12 16.2h.01"/></svg>
            <div><?PHP echo $__h($__error); ?></div>
          </div>
          <?PHP } ?>

          <form id="login-form" method="post" action="index.php" novalidate autocomplete="on">
            <input type="hidden" name="btnSubmit" value="Sign in">
            <input type="hidden" name="csrf_token" value="<?PHP echo $__h($__csrf); ?>">

            <div class="field">
              <label for="staff-id">Staff ID</label>
              <div class="control" id="staff-id-control">
                <svg class="ico lead-ico" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.6"/><path d="M4.8 20c.6-3.6 3.6-5.6 7.2-5.6s6.6 2 7.2 5.6"/></svg>
                <input id="staff-id" name="username-input" type="text" inputmode="numeric" pattern="[0-9]*" autocomplete="username" autocapitalize="off" autocorrect="off" spellcheck="false" maxlength="20" placeholder="Enter your Staff ID" value="<?PHP echo $__h($__prefill); ?>" aria-required="true" aria-describedby="staff-id-error">
              </div>
              <p class="msg" id="staff-id-error" role="alert" hidden></p>
            </div>

            <div class="field">
              <label for="staff-pin">PIN</label>
              <div class="control has-toggle" id="staff-pin-control">
                <svg class="ico lead-ico" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10.5" width="14" height="9.5" rx="2.5"/><path d="M8.2 10.5V8a3.8 3.8 0 0 1 7.6 0v2.5"/><circle cx="12" cy="15.2" r="1"/></svg>
                <input id="staff-pin" name="password-input" type="password" autocomplete="current-password" autocapitalize="off" autocorrect="off" spellcheck="false" maxlength="64" placeholder="Enter your PIN" aria-required="true" aria-describedby="staff-pin-error caps-hint">
                <button type="button" class="toggle" id="pin-toggle" aria-label="Show PIN" aria-pressed="false" aria-controls="staff-pin">
                  <svg class="ico on" viewBox="0 0 24 24" aria-hidden="true"><path d="M2.8 12s3.4-6.2 9.2-6.2S21.2 12 21.2 12 17.8 18.2 12 18.2 2.8 12 2.8 12z"/><circle cx="12" cy="12" r="2.8"/></svg>
                  <svg class="ico off" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 6a8.6 8.6 0 0 1 1.4-.1c5.8 0 9.2 6.1 9.2 6.1a15 15 0 0 1-3 3.6M6.4 7.5A15.3 15.3 0 0 0 2.8 12s3.4 6.2 9.2 6.2c1.5 0 2.8-.4 4-.9"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                </button>
              </div>
              <p class="msg" id="staff-pin-error" role="alert" hidden></p>
              <p class="hint caps" id="caps-hint" hidden><svg class="ico" viewBox="0 0 24 24" aria-hidden="true" style="width:15px;height:15px"><path d="M12 4.5 5.5 12h3.8v4.5h5.4V12h3.8z"/><path d="M9.3 19.5h5.4"/></svg>Caps Lock is on</p>
            </div>

            <div class="remember">
              <input id="remember-check" name="remember_me" type="checkbox" value="1"<?PHP echo $__remember ? ' checked' : ''; ?> aria-describedby="remember-note">
              <label for="remember-check">Remember my Staff ID on this device<small id="remember-note">Only your Staff ID is remembered. Your PIN is never saved.</small></label>
            </div>

            <div class="swipe" id="swipe">
              <span class="swipe-fill" aria-hidden="true"></span>
              <span class="swipe-label" id="swipe-label" aria-hidden="true">Slide to sign in</span>
              <svg class="ico swipe-end" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13M13 6.5 18.5 12 13 17.5"/></svg>
              <button type="submit" class="handle" id="submit-btn" aria-label="Slide to sign in (or press Enter or Space to sign in)">
                <svg class="ico arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13M13 6.5 18.5 12 13 17.5"/></svg>
                <span class="spin" aria-hidden="true"></span>
              </button>
            </div>
            <span class="sr-only" id="live-status" role="status" aria-live="polite"></span>
          </form>

          <p class="help">Need help signing in? Please contact your administrator.</p>
        </div>
      </div>
      <p class="foot-mobile">&copy; <?PHP echo $__h($__year); ?> <?PHP echo $__h($__inst); ?></p>
    </div>
  </main>
</div>

<script>
(function () {
  'use strict';
  var form = document.getElementById('login-form');
  var id = document.getElementById('staff-id');
  var pin = document.getElementById('staff-pin');
  var toggle = document.getElementById('pin-toggle');
  var btn = document.getElementById('submit-btn');
  var swipe = document.getElementById('swipe');
  var swipeLabel = document.getElementById('swipe-label');
  var idErr = document.getElementById('staff-id-error');
  var pinErr = document.getElementById('staff-pin-error');
  var idBox = document.getElementById('staff-id-control');
  var pinBox = document.getElementById('staff-pin-control');
  var caps = document.getElementById('caps-hint');
  var live = document.getElementById('live-status');
  var errBox = document.getElementById('login-error');
  var busy = false;

  function setError(input, box, wrap, text) {
    if (text) {
      box.textContent = text; box.hidden = false;
      input.setAttribute('aria-invalid', 'true'); wrap.setAttribute('data-invalid', 'true');
    } else {
      box.textContent = ''; box.hidden = true;
      input.removeAttribute('aria-invalid'); wrap.removeAttribute('data-invalid');
    }
  }
  /* slide-to-sign-in: only moves the handle; the sign-in itself is the normal form submit below */
  var LABEL_IDLE = 'Slide to sign in', LABEL_DRAG = 'Release to sign in', LABEL_BUSY = 'Signing in\u2026';
  var THRESHOLD = 0.88;
  var pos = 0, startX = 0, startPos = 0, dragging = false, moved = false, viaSlide = false, noClickUntil = 0;
  function maxPos() { return Math.max(0, swipe.clientWidth - btn.offsetWidth - 14); }
  function setPos(v) { pos = Math.min(Math.max(v, 0), maxPos()); swipe.style.setProperty('--x', pos + 'px'); }
  function setLabel(text) { swipeLabel.textContent = text; }
  function resetState() {
    busy = false; btn.disabled = false; swipe.classList.remove('is-loading', 'is-dragging');
    btn.removeAttribute('aria-busy'); live.textContent = '';
    dragging = false; setPos(0); setLabel(LABEL_IDLE);
  }
  btn.addEventListener('pointerdown', function (e) {
    if (busy || (e.pointerType === 'mouse' && e.button !== 0)) { return; }
    dragging = true; moved = false; startX = e.clientX; startPos = pos;
    try { btn.setPointerCapture(e.pointerId); } catch (x) { /* capture is optional */ }
  });
  btn.addEventListener('pointermove', function (e) {
    if (!dragging) { return; }
    var dx = e.clientX - startX;
    if (!moved && Math.abs(dx) < 4) { return; }
    if (!moved) { moved = true; swipe.classList.add('is-dragging'); setLabel(LABEL_DRAG); }
    setPos(startPos + dx);
  });
  function endDrag(e, cancelled) {
    if (!dragging) { return; }
    dragging = false;
    swipe.classList.remove('is-dragging');
    if (!moved) { return; }                       /* plain tap/click: the native click submits */
    noClickUntil = Date.now() + 400;              /* the click that follows a drag must not submit twice */
    if (!cancelled && maxPos() > 0 && pos / maxPos() >= THRESHOLD) {
      viaSlide = true; btn.click(); viaSlide = false;
    } else { setPos(0); setLabel(LABEL_IDLE); }
  }
  btn.addEventListener('pointerup', function (e) { endDrag(e, false); });
  btn.addEventListener('pointercancel', function (e) { endDrag(e, true); });
  btn.addEventListener('click', function (e) {
    if (!viaSlide && Date.now() < noClickUntil) { e.preventDefault(); }
  });

  function hidePin() {
    pin.type = 'password'; toggle.classList.remove('is-on');
    toggle.setAttribute('aria-pressed', 'false'); toggle.setAttribute('aria-label', 'Show PIN');
  }

  id.addEventListener('input', function () {
    var v = id.value.replace(/\D+/g, '');
    if (v !== id.value) { id.value = v; }
    if (v) { setError(id, idErr, idBox, ''); }
  });
  pin.addEventListener('input', function () { if (pin.value) { setError(pin, pinErr, pinBox, ''); } });

  toggle.addEventListener('click', function () {
    var reveal = pin.type === 'password';
    pin.type = reveal ? 'text' : 'password';
    toggle.classList.toggle('is-on', reveal);
    toggle.setAttribute('aria-pressed', reveal ? 'true' : 'false');
    toggle.setAttribute('aria-label', reveal ? 'Hide PIN' : 'Show PIN');
    pin.focus();
  });

  function capsCheck(e) { if (e.getModifierState) { caps.hidden = !e.getModifierState('CapsLock'); } }
  pin.addEventListener('keydown', capsCheck);
  pin.addEventListener('keyup', capsCheck);
  pin.addEventListener('blur', function () { caps.hidden = true; });

  form.addEventListener('submit', function (e) {
    if (busy) { e.preventDefault(); return; }
    var first = null;
    if (!id.value.trim()) { setError(id, idErr, idBox, 'Enter your Staff ID.'); first = first || id; }
    if (!pin.value) { setError(pin, pinErr, pinBox, 'Enter your PIN.'); first = first || pin; }
    if (first) { e.preventDefault(); resetState(); first.focus(); return; }
    busy = true;
    swipe.classList.add('is-loading'); btn.setAttribute('aria-busy', 'true');
    setPos(maxPos()); setLabel(LABEL_BUSY);
    live.textContent = 'Signing in\u2026';
    window.setTimeout(function () { btn.disabled = true; }, 0);
  });

  /* Back/forward cache: never leave a spinner, a revealed PIN or a stale PIN behind. */
  window.addEventListener('pageshow', function (ev) {
    resetState(); hidePin();
    if (ev.persisted) { pin.value = ''; }
  });

  if (errBox) { errBox.focus(); }
  else { (id.value ? pin : id).focus(); }
}());
</script>
</body>
</html>
