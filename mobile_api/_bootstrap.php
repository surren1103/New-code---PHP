<?PHP
/*
 * Read-only JSON API for the RIT Staff / RIT Admin mobile apps.
 *
 * Authentication is NOT implemented here. The apps sign in through the existing web login
 * forms (staff/index.php, index.php) and carry the resulting PHP session cookie; every
 * endpoint below authorises from that session ($_SESSION identity keys) and, for admin
 * pages, from the existing menu-permission tables (authentication_tb). Nothing is written.
 */
ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');
$__https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
session_set_cookie_params(array('lifetime' => 0, 'path' => '/', 'secure' => $__https, 'httponly' => true, 'samesite' => 'Lax'));
session_start();
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
require_once dirname(__DIR__) . '/config.php';
if (defined('ADMIN_TIME_ZONE') && ADMIN_TIME_ZONE) { @date_default_timezone_set(ADMIN_TIME_ZONE); }

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function api_out($data, $status = 200)
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function api_error($status, $code, $message)
{
    api_out(array('ok' => false, 'error' => array('code' => $code, 'message' => $message)), $status);
}

// Read endpoints accept GET only. A write endpoint opts in with define('API_WRITE', true) before requiring this file and then accepts POST only.
$__method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (defined('API_WRITE') ? $__method !== 'POST' : $__method !== 'GET') {
    header('Allow: ' . (defined('API_WRITE') ? 'POST' : 'GET'));
    api_error(405, 'method_not_allowed', defined('API_WRITE') ? 'This endpoint only accepts POST.' : 'This endpoint is read-only.');
}

// Any uncaught error (SQL failure, TypeError, ...) becomes a generic JSON 500; details go to the server log only.
set_exception_handler(function ($e) {
    error_log('mobile_api: ' . get_class($e) . ': ' . $e->getMessage());
    api_error(500, 'server_error', 'Something went wrong. Please try again.');
});

/** Page number from the query string, bounded so OFFSET arithmetic cannot overflow. */
function api_page()
{
    return min(100000, max(0, (int)($_GET['page'] ?? 0)));
}

function api_db() { return $GLOBALS['__CIS_MYSQLI']; }

/**
 * 'staff' | 'admin' | null. Staff and admin identities never coexist in one session (login clears the other).
 * The account must still be active (staff: not deleted / not relieved; admin: not deleted); otherwise the session is treated as
 * signed out, so a relieved or removed account loses API access immediately even if its session cookie is still alive.
 */
function api_role()
{
    static $role = false;
    if ($role !== false) return $role;
    $role = null;
    if (!empty($_SESSION['stclguserid_login']) && !empty($_SESSION['stclgusername_login'])) {
        $ok = api_rows('SELECT id FROM staff_profile_tb WHERE id=? AND del=1 AND (releaving_date="0000-00-00" OR releaving_date>DATE(?)) LIMIT 1', 'is', array((int)$_SESSION['stclguserid_login'], api_now()));
        $role = $ok ? 'staff' : null;
    } elseif (!empty($_SESSION['empuserid_login']) && !empty($_SESSION['empusername_login'])) {
        $ok = api_rows('SELECT id FROM web_account_setup WHERE id=? AND del=1 LIMIT 1', 'i', array((int)$_SESSION['empuserid_login']));
        $role = $ok ? 'admin' : null;
    }
    return $role;
}

function api_require_login()
{
    $r = api_role();
    if ($r === null) api_error(401, 'unauthenticated', 'Sign in required.');
    return $r;
}

function api_now()
{
    $tz = (defined('ADMIN_TIME_ZONE') && ADMIN_TIME_ZONE) ? ADMIN_TIME_ZONE : 'Asia/Kolkata';
    try { $z = new DateTimeZone($tz); } catch (Exception $e) { $z = new DateTimeZone('Asia/Kolkata'); }
    return (new DateTime('now', $z))->format('Y-m-d H:i:s');
}

function api_rows($sql, $types = '', $params = array())
{
    $stmt = mysqli_prepare(api_db(), $sql);
    if ($types !== '') mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $rows = array();
    while ($res && ($r = mysqli_fetch_assoc($res))) $rows[] = $r;
    mysqli_stmt_close($stmt);
    return $rows;
}

/** Same rule as page_gate.php: Global passes; otherwise every menu row for the page needs authentication=1. Unknown page => denied (fail closed). */
function api_admin_can($page)
{
    if (api_role() !== 'admin') return false;
    if (($_SESSION['empuserauth_login'] ?? '') === 'Global') return true;
    $uid = (int)($_SESSION['empuserid_login'] ?? 0);
    $menus = api_rows('SELECT id FROM basic_admin_menu_tb WHERE del=1 AND menu_enable=1 AND sub_menu_link=?', 's', array($page));
    if (!$uid || !$menus) return false;
    foreach ($menus as $m) {
        $row = api_rows('SELECT authentication FROM authentication_tb WHERE menu_id=? AND del=1 AND user_id=? ORDER BY authentication DESC LIMIT 1', 'ii', array((int)$m['id'], $uid));
        if (!$row || (int)$row[0]['authentication'] !== 1) return false;
    }
    return true;
}

/** https:// or relative staff-page links only; anything else is dropped. */
function api_safe_link($url)
{
    $url = trim((string)$url);
    if ($url === '' || strlen($url) > 500 || preg_match('/[\x00-\x20\x7f<>"\'`\\\\]/', $url)) return null;
    if (preg_match('/^https:\/\//i', $url)) {
        $p = parse_url($url);
        if ($p === false || empty($p['host']) || isset($p['user']) || isset($p['pass']) || !preg_match('/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/i', $p['host'])) return null;
        return $url;
    }
    if (preg_match('/^[a-z0-9_]+\.php(\?[A-Za-z0-9_=&%.\-]*)?$/', $url)) return $url;
    return null;
}

/* ------------------------------------------------------------------ staff helpers */

/** The signed-in staff member's profile row (active only) or a 401. Never selects salary / bank / identity / password columns. */
function api_staff_me()
{
    if (api_role() === null) api_error(401, 'unauthenticated', 'Sign in required.');
    if (api_role() !== 'staff') api_error(403, 'forbidden', 'This is only available to staff accounts.');
    $rows = api_rows('SELECT id, staff_id, staff_title, staff_name, staff_initial, att_category, job_category, joined_date, releaving_date FROM staff_profile_tb WHERE id=? AND del=1 AND (releaving_date="0000-00-00" OR releaving_date>DATE(?)) LIMIT 1', 'is', array((int)$_SESSION['stclguserid_login'], api_now()));
    if (!$rows) api_error(401, 'unauthenticated', 'This account is no longer active.');
    return $rows[0];
}

/**
 * Same rule as staff/page_gate.php: Global passes; otherwise every enabled menu row for the page needs
 * admin_staff_authentication_tb authentication=1 for this staff member. A page with no menu row is denied (fail closed).
 */
function api_staff_can($page)
{
    if (api_role() !== 'staff') return false;
    if (($_SESSION['empuserauth_login'] ?? '') === 'Global') return true;
    $sid = (int)($_SESSION['stclguserid_login'] ?? 0);
    $menus = api_rows('SELECT id FROM basic_st_admin_menu_ui_tb WHERE menu_enable=1 AND del<>0 AND sub_menu_link=?', 's', array($page));
    if (!$sid || !$menus) return false;
    foreach ($menus as $m) {
        $row = api_rows('SELECT authentication FROM admin_staff_authentication_tb WHERE menu_id=? AND del=1 AND staff_id=? ORDER BY authentication DESC LIMIT 1', 'ii', array((int)$m['id'], $sid));
        if (!$row || (int)$row[0]['authentication'] !== 1) return false;
    }
    return true;
}

/** Staff may use a module when ANY of its web pages is permitted. */
function api_staff_can_any($pages)
{
    foreach ($pages as $p) if (api_staff_can($p)) return true;
    return false;
}

function api_require_staff_page($pages)
{
    api_staff_me();
    if (!api_staff_can_any((array)$pages)) api_error(403, 'forbidden', 'You do not have access to this module.');
}

/** Loads the legacy attendance library (the same functions the web pages call). */
function api_load_attendance_lib()
{
    require_once dirname(__DIR__) . '/staff_attendance.php';
}

function api_valid_date($d)
{
    $x = DateTime::createFromFormat('!Y-m-d', (string)$d);
    return $x && $x->format('Y-m-d') === $d;
}


/* ------------------------------------------------------------------ write-endpoint helpers */

/** Per-session CSRF token. The app reads it from csrf.php (GET) and must send it back in the X-CSRF-Token header of every POST. */
function api_csrf_token()
{
    if (empty($_SESSION['mobile_csrf']) || !is_string($_SESSION['mobile_csrf'])) {
        $_SESSION['mobile_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['mobile_csrf'];
}

function api_require_csrf()
{
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $have = $_SESSION['mobile_csrf'] ?? '';
    if (!is_string($sent) || $sent === '' || !is_string($have) || $have === '' || !hash_equals($have, $sent)) {
        api_error(403, 'csrf_failed', 'Security token missing or expired. Reload and try again.');
    }
}

/** Decoded JSON object body (max 16 KB, Content-Type application/json). */
function api_json_body()
{
    $ct = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
    if (strpos($ct, 'application/json') !== 0) api_error(415, 'unsupported_media_type', 'Send application/json.');
    $raw = file_get_contents('php://input', false, null, 0, 16385);
    if ($raw === false || strlen($raw) > 16384) api_error(413, 'payload_too_large', 'Request too large.');
    $d = json_decode($raw, true);
    if (!is_array($d)) api_error(422, 'validation_error', 'Request body must be a JSON object.');
    return $d;
}

/** Audit entry in staff_log_tb (same table and columns the staff web portal logs to). Never put a PIN or password in $status. */
function api_staff_log($page, $operation, $status, $staff_code)
{
    $stmt = mysqli_prepare(api_db(), 'INSERT INTO staff_log_tb(log_page, log_operation, log_status, log_description, log_timestamp, log_ipaddress, log_os, log_username, log_session) VALUES (?,?,?,"",?,?,?,?,0)');
    if (!$stmt) return;
    $now = api_now();
    $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 15);
    $ua = substr('mobile-app ' . (string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500);
    $code = (string)$staff_code;
    mysqli_stmt_bind_param($stmt, 'sssssss', $page, $operation, $status, $now, $ip, $ua, $code);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}
