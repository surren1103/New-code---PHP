<?PHP
/*
 * Shared guard for the two staff-photo WRITE endpoints (photoupload.php, staff_photo_rename.php).
 *
 * cis_photo_require_admin($page) answers JSON and exits unless the request carries an existing, active
 * admin session that has the same right the admin pages use for $page:
 *   401 no session / not an admin session   403 admin without the page right   (nothing is written before this passes)
 * Same rule as page_gate.php / mobile_api api_admin_can(): Global accounts pass; otherwise every enabled
 * menu row for the page needs authentication=1; a page with no enabled menu row is not gated (page_gate.php
 * "never denies more"). An anonymous request does not create a session: only an existing session file is opened,
 * read-only.
 */
function cis_photo_json_stop($status, $payload)
{
    while (ob_get_level() > 0) { @ob_end_clean(); }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload);
    exit;
}

function cis_photo_require_admin($page)
{
    ini_set('display_errors', '0');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');

    $sid = $_COOKIE[session_name()] ?? '';
    if (!is_string($sid) || !preg_match('/^[A-Za-z0-9,-]{16,128}$/', $sid)) {
        cis_photo_json_stop(401, array(0, 'Sign in required.'));
    }
    if (strtolower((string)ini_get('session.save_handler')) === 'files') {
        $sp = (string)session_save_path();
        if (strpos($sp, ';') !== false) { $sp = substr($sp, strrpos($sp, ';') + 1); }
        if ($sp === '') { $sp = sys_get_temp_dir(); }
        if (!is_file(rtrim($sp, '/\\') . DIRECTORY_SEPARATOR . 'sess_' . $sid)) {
            cis_photo_json_stop(401, array(0, 'Sign in required.'));
        }
    }
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start(array('read_and_close' => true));
    }
    $uid = (int)($_SESSION['empuserid_login'] ?? 0);
    $auth = (string)($_SESSION['empuserauth_login'] ?? '');
    if ($uid <= 0 || empty($_SESSION['empusername_login'])) {
        cis_photo_json_stop(401, array(0, 'Sign in required.')); // no session, or a staff/student/tv session
    }

    require_once __DIR__ . '/config.php';
    $db = $GLOBALS['__CIS_MYSQLI'] ?? null;
    if (!$db) { cis_photo_json_stop(500, array(0, 'Service unavailable.')); }

    $q = function ($sql, $types, $params) use ($db) {
        $st = mysqli_prepare($db, $sql);
        if (!$st) { return false; }
        mysqli_stmt_bind_param($st, $types, ...$params);
        mysqli_stmt_execute($st);
        $res = mysqli_stmt_get_result($st);
        $rows = array();
        while ($res && ($r = mysqli_fetch_assoc($res))) { $rows[] = $r; }
        mysqli_stmt_close($st);
        return $rows;
    };

    $acct = $q('SELECT id FROM web_account_setup WHERE id=? AND del=1 LIMIT 1', 'i', array($uid));
    if (!$acct) { cis_photo_json_stop(401, array(0, 'Sign in required.')); } // removed account: treated as signed out
    if ($auth === 'Global') { return; }

    $menus = $q('SELECT id FROM basic_admin_menu_tb WHERE del=1 AND menu_enable=1 AND sub_menu_link=?', 's', array($page));
    if ($menus === false) { cis_photo_json_stop(500, array(0, 'Service unavailable.')); }
    foreach ($menus as $m) {
        $row = $q('SELECT authentication FROM authentication_tb WHERE menu_id=? AND del=1 AND user_id=? ORDER BY authentication DESC LIMIT 1', 'ii', array((int)$m['id'], $uid));
        if (!$row || (int)$row[0]['authentication'] !== 1) {
            cis_photo_json_stop(403, array(0, 'Not allowed.'));
        }
    }
}

/** Real path of the photo directory (files/staff_idcard -> storage/employee_photos in the container), or false. */
function cis_photo_dir($which = 'staff')
{
    $rel = ($which === 'student') ? 'student_idcard' : 'staff_idcard';
    $p = realpath(__DIR__ . '/files/' . $rel);
    return ($p !== false && is_dir($p)) ? $p : false;
}

/** A photo base name: letters, digits, _ and - only, 1-40 chars. No dots, slashes, backslashes, control chars. */
function cis_photo_valid_base($s)
{
    return is_string($s) && preg_match('/^[A-Za-z0-9_-]{1,40}$/D', $s) === 1;
}
