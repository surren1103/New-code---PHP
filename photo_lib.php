<?PHP
/*
 * Shared staff-photo serving library (web: staff_photo.php, mobile: mobile_api/photo.php).
 * All checks live here so the two endpoints cannot drift apart:
 *   identity   cis_photo_identity()            which portal session is signed in (admin | staff | student | tv), active accounts only
 *   name       cis_photo_parse_name()          <id>.png|jpg|jpeg only: letters, digits, _ and -, nothing else
 *   lookup     cis_photo_staff_visible()       the id belongs to a staff record (see the rule there)
 *   file       cis_photo_locate()              inside the photo directory, not a symlink, a regular file, a real PNG/JPEG
 *   response   cis_photo_send()                actual type, length, nosniff, private cache
 * Read only. No database writes.
 */
require_once __DIR__ . '/photo_admin_guard.php'; // cis_photo_dir(), cis_photo_valid_base()

/** @return array|false  array(type, uid) for the first valid signed-in portal identity, else false */
function cis_photo_identity()
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        $sid = $_COOKIE[session_name()] ?? '';
        if (!is_string($sid) || !preg_match('/^[A-Za-z0-9,-]{16,128}$/', $sid)) { return false; }
        if (strtolower((string)ini_get('session.save_handler')) === 'files') {
            $sp = (string)session_save_path();
            if (strpos($sp, ';') !== false) { $sp = substr($sp, strrpos($sp, ';') + 1); }
            if ($sp === '') { $sp = sys_get_temp_dir(); }
            if (!is_file(rtrim($sp, '/\\') . DIRECTORY_SEPARATOR . 'sess_' . $sid)) { return false; } // anonymous: never create a session
        }
        session_start(array('read_and_close' => true));
    }
    require_once __DIR__ . '/config.php';
    $db = $GLOBALS['__CIS_MYSQLI'] ?? null;
    if (!$db) { return false; }
    $one = function ($sql, $types, $params) use ($db) {
        $st = mysqli_prepare($db, $sql);
        if (!$st) { return false; }
        mysqli_stmt_bind_param($st, $types, ...$params);
        mysqli_stmt_execute($st);
        $res = mysqli_stmt_get_result($st);
        $ok = $res && mysqli_num_rows($res) > 0;
        mysqli_stmt_close($st);
        return $ok;
    };
    $today = date('Y-m-d');
    // admin portal (same check as mobile_api api_role)
    if (!empty($_SESSION['empuserid_login']) && !empty($_SESSION['empusername_login'])
        && $one('SELECT id FROM web_account_setup WHERE id=? AND del=1 LIMIT 1', 'i', array((int)$_SESSION['empuserid_login']))) {
        return array('admin', (int)$_SESSION['empuserid_login']);
    }
    // staff portal: still employed
    if (!empty($_SESSION['stclguserid_login']) && !empty($_SESSION['stclgusername_login'])
        && $one('SELECT id FROM staff_profile_tb WHERE id=? AND del=1 AND (releaving_date="0000-00-00" OR releaving_date>?) LIMIT 1', 'is', array((int)$_SESSION['stclguserid_login'], $today))) {
        return array('staff', (int)$_SESSION['stclguserid_login']);
    }
    // Student and TV/app portals: their own pages accept exactly "the portal's login key is set in the session" (a value only that
    // portal's successful login can write server-side), so that is the rule here too. No database lookup on purpose: the student
    // portal reads a different database (SPAYROLL_DB*) and the TV/app portals use their own legacy connection, so a lookup in
    // this application's database could wrongly reject genuine sessions.
    if (!empty($_SESSION['suclguserid_login']) && !empty($_SESSION['suclgusername_login'])) {
        return array('student', (int)$_SESSION['suclguserid_login']);
    }
    if (!empty($_SESSION['tvuserid_login']) && !empty($_SESSION['tvusername_login'])) {
        return array('tv', (int)$_SESSION['tvuserid_login']);
    }
    return false;
}

/**
 * Photo name from a request: the URL path /files/staff_idcard/<name> (Apache rewrites those URLs to staff_photo.php and
 * REQUEST_URI keeps the original), or ?f=<name>. Decoded exactly once.
 * @return string|null
 */
function cis_photo_request_name()
{
    $uri = (string)($_SERVER['REQUEST_URI'] ?? '');
    $path = (string)parse_url($uri, PHP_URL_PATH);
    $prefix = '/files/staff_idcard/';
    if (strncmp($path, $prefix, strlen($prefix)) === 0) {
        return rawurldecode(substr($path, strlen($prefix)));
    }
    $f = $_GET['f'] ?? null;
    return is_string($f) ? $f : null;
}

/** @return array|false array(base, ext) for <base>.png|jpg|jpeg, else false */
function cis_photo_parse_name($name)
{
    if (!is_string($name) || strlen($name) > 60) { return false; }
    if (!preg_match('/^([A-Za-z0-9_-]{1,40})\.(png|jpe?g)$/Di', $name, $m)) { return false; } // no dots, slashes, control chars, NUL, dir parts
    return array($m[1], $m[2]);
}

/**
 * Does a staff record own this photo name?  (the name is the staff id, or the device id after staff_photo_rename.php)
 *   $activeOnly = true : the person must still be employed (staff, student, tv sessions and the mobile API: a relieved or deleted
 *                        person's photo is 404, as the mobile API always did)
 *   $activeOnly = false: admin web pages also show former staff (reports, id cards), so only deleted records are excluded.
 */
function cis_photo_staff_visible($base, $activeOnly)
{
    require_once __DIR__ . '/config.php';
    $db = $GLOBALS['__CIS_MYSQLI'] ?? null;
    if (!$db || !cis_photo_valid_base($base)) { return false; }
    static $hasDevice = null;
    if ($hasDevice === null) {
        $rs = mysqli_query($db, "SHOW COLUMNS FROM staff_profile_tb LIKE 'device_id'");
        $hasDevice = ($rs && mysqli_num_rows($rs) > 0);
    }
    $sql = 'SELECT 1 FROM staff_profile_tb WHERE del=1 AND (staff_id=?' . ($hasDevice ? ' OR device_id=?' : '') . ')'
         . ($activeOnly ? ' AND (releaving_date="0000-00-00" OR releaving_date>?)' : '') . ' LIMIT 1';
    $st = mysqli_prepare($db, $sql);
    if (!$st) { return false; }
    $today = date('Y-m-d');
    if ($hasDevice && $activeOnly) { mysqli_stmt_bind_param($st, 'sss', $base, $base, $today); }
    elseif ($hasDevice)            { mysqli_stmt_bind_param($st, 'ss', $base, $base); }
    elseif ($activeOnly)           { mysqli_stmt_bind_param($st, 'ss', $base, $today); }
    else                           { mysqli_stmt_bind_param($st, 's', $base); }
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $ok = $res && mysqli_num_rows($res) > 0;
    mysqli_stmt_close($st);
    return $ok;
}

/**
 * Locate and validate the photo file.
 * @return array|false array(path, mime, size) or false (missing, symlink, outside the directory, not a real PNG/JPEG)
 */
function cis_photo_locate($name)
{
    $parts = cis_photo_parse_name($name);
    if ($parts === false) { return false; }
    $dir = cis_photo_dir('staff'); // realpath of files/staff_idcard (storage/employee_photos in the container)
    if ($dir === false) { return false; }
    $candidate = $dir . DIRECTORY_SEPARATOR . $name;
    if (is_link($candidate) || !is_file($candidate)) { return false; }       // a link planted in the directory is never followed
    $real = realpath($candidate);
    if ($real === false || dirname($real) !== $dir || !is_readable($real)) { return false; }
    $size = filesize($real);
    if ($size === false || $size < 20 || $size > 10485760) { return false; }
    $info = @getimagesize($real);
    $want = (strtolower($parts[1]) === 'png') ? array(IMAGETYPE_PNG, 'image/png') : array(IMAGETYPE_JPEG, 'image/jpeg');
    $fi = new finfo(FILEINFO_MIME_TYPE);
    if ($info === false || $info[2] !== $want[0] || (string)$fi->file($real) !== $want[1]) { return false; } // HTML/PHP/SVG named .png is not a photo
    // a genuine header is not enough: the file must also end like that format (PNG: IEND chunk; JPEG: end-of-image marker),
    // which rejects truncated/corrupt files without decoding every image on every request
    $fh = @fopen($real, 'rb');
    if ($fh === false) { return false; }
    fseek($fh, -64, SEEK_END);
    $tail = (string)fread($fh, 64);
    fclose($fh);
    if ($want[0] === IMAGETYPE_PNG) {
        $complete = (strpos(substr($tail, -32), 'IEND') !== false);
    } else {
        $complete = (strpos($tail, "\xFF\xD9") !== false);
        if (!$complete && function_exists('imagecreatefromstring') && $info[0] * $info[1] <= 20000000) {
            // a JPEG without a trailing end-of-image marker is unusual but can be genuine: accept it only if it decodes
            @ini_set('memory_limit', '512M');
            $raw = @file_get_contents($real);
            $complete = ($raw !== false && @imagecreatefromstring($raw) !== false);
        }
    }
    if (!$complete) { return false; }
    return array($real, $want[1], $size);
}

/** Send a located photo. Replaces any Content-Type / Cache-Control already set (the mobile bootstrap sets JSON defaults). */
function cis_photo_send($located, $headOnly = false)
{
    list($path, $mime, $size) = $located;
    while (ob_get_level() > 0) { @ob_end_clean(); }
    header_remove('Content-Type');
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . $size);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=3600');
    header('Vary: Cookie');
    header_remove('Pragma');
    header_remove('Expires');
    if (!$headOnly) { readfile($path); }
}
