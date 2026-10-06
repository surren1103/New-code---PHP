<?PHP
/*
 * Authenticated download of staff documents (storage/staff_documents) - replaces the anonymous
 * direct URL files/staff_documents/<name>.
 *
 *   GET staff_document_download.php?f=<path of the document inside staff_documents>
 *
 * Authentication: the existing admin PHP session ($_SESSION['empuserid_login'] / ['empusername_login']);
 * the account must still be active. A staff-portal session is authenticated but is not an admin -> 403.
 * Authorization: same menu-permission model the admin pages use (page_gate.php / sidebar.php /
 * mobile_api api_admin_can): Global accounts pass; otherwise the account needs authentication=1 on at
 * least one of the pages that show staff documents. There is no per-document ownership rule in the
 * application today, so access is exactly as broad as those pages.
 *
 * Status: 401 not signed in | 403 signed in but not allowed | 400 malformed request | 404 no such document
 *         | 405 method. The order is deliberate: nothing about a file is revealed before authorization.
 * Read only. No database writes. The file path is built only from the validated relative name and must
 * resolve (realpath) to a regular file inside the documents directory.
 */
ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');
ini_set('zlib.output_compression', '0');

function cis_doc_stop($status, $text)
{
    while (ob_get_level() > 0) { @ob_end_clean(); }
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo $text;
    exit;
}

$cis_doc_method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($cis_doc_method !== 'GET' && $cis_doc_method !== 'HEAD') {
    header('Allow: GET, HEAD');
    cis_doc_stop(405, 'Method not allowed.');
}

/* ---- 1. authentication. An anonymous request must not create a PHP session: only open a session that already exists. */
$cis_doc_sid = $_COOKIE[session_name()] ?? '';
if (!is_string($cis_doc_sid) || !preg_match('/^[A-Za-z0-9,-]{16,128}$/', $cis_doc_sid)) {
    cis_doc_stop(401, 'Sign in required.');
}
if (strtolower((string)ini_get('session.save_handler')) === 'files') {
    $cis_doc_sp = (string)session_save_path();
    if (strpos($cis_doc_sp, ';') !== false) { $cis_doc_sp = substr($cis_doc_sp, strrpos($cis_doc_sp, ';') + 1); }
    if ($cis_doc_sp === '') { $cis_doc_sp = sys_get_temp_dir(); }
    if (!is_file(rtrim($cis_doc_sp, '/\\') . DIRECTORY_SEPARATOR . 'sess_' . $cis_doc_sid)) {
        cis_doc_stop(401, 'Sign in required.');
    }
}
session_start(array('read_and_close' => true)); // read-only: releases the session lock straight away, writes nothing

$cis_doc_uid = (int)($_SESSION['empuserid_login'] ?? 0);
$cis_doc_is_admin = ($cis_doc_uid > 0 && !empty($_SESSION['empusername_login']));
$cis_doc_is_staff = (!empty($_SESSION['stclguserid_login']) && !empty($_SESSION['stclgusername_login']));
$cis_doc_auth = (string)($_SESSION['empuserauth_login'] ?? '');
if (!$cis_doc_is_admin && !$cis_doc_is_staff) {
    cis_doc_stop(401, 'Sign in required.');
}
if (!$cis_doc_is_admin) {
    cis_doc_stop(403, 'Not allowed.'); // a staff-portal account is signed in, but staff documents are an admin function
}

require_once __DIR__ . '/config.php';
$cis_doc_db = $GLOBALS['__CIS_MYSQLI'] ?? null;
if (!$cis_doc_db) {
    cis_doc_stop(500, 'Service unavailable.');
}

function cis_doc_rows($db, $sql, $types, $params)
{
    $stmt = mysqli_prepare($db, $sql);
    if (!$stmt) { return array(); }
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $rows = array();
    while ($res && ($r = mysqli_fetch_assoc($res))) { $rows[] = $r; }
    mysqli_stmt_close($stmt);
    return $rows;
}

// the account must still exist and be active (same check as mobile_api api_role())
if (!cis_doc_rows($cis_doc_db, 'SELECT id FROM web_account_setup WHERE id=? AND del=1 LIMIT 1', 'i', array($cis_doc_uid))) {
    cis_doc_stop(401, 'Sign in required.');
}

/* ---- 2. authorization (same rule as page_gate.php / api_admin_can, evaluated for the pages that show documents) */
function cis_doc_page_allowed($db, $uid, $page)
{
    $menus = cis_doc_rows($db, 'SELECT id FROM basic_admin_menu_tb WHERE del=1 AND menu_enable=1 AND sub_menu_link=?', 's', array($page));
    if (!$menus) { return false; } // not a permission-controlled page: fail closed
    foreach ($menus as $m) {
        $row = cis_doc_rows($db, 'SELECT authentication FROM authentication_tb WHERE menu_id=? AND del=1 AND user_id=? ORDER BY authentication DESC LIMIT 1', 'ii', array((int)$m['id'], $uid));
        if (!$row || (int)$row[0]['authentication'] !== 1) { return false; }
    }
    return true;
}
$cis_doc_allowed = ($cis_doc_auth === 'Global');
if (!$cis_doc_allowed) {
    foreach (array('staff_attachments.php', 'staff_profile_edit.php', 'staff_designation_edit.php', 'staff_attach_print.php') as $cis_doc_page) {
        if (cis_doc_page_allowed($cis_doc_db, $cis_doc_uid, $cis_doc_page)) { $cis_doc_allowed = true; break; }
    }
}
if (!$cis_doc_allowed) {
    cis_doc_stop(403, 'Not allowed.');
}

/* ---- 3. the requested name: a relative path inside staff_documents, validated before it touches the filesystem */
$cis_doc_f = $_GET['f'] ?? '';
if (!is_string($cis_doc_f) || $cis_doc_f === '' || strlen($cis_doc_f) > 255
    || !preg_match('//u', $cis_doc_f)                   // valid UTF-8
    || preg_match('/[\x00-\x1f\x7f\\\\]/', $cis_doc_f)  // control characters, NUL, backslash (Windows separators)
    || $cis_doc_f[0] === '/') {                         // absolute path
    cis_doc_stop(400, 'Invalid request.');
}
$cis_doc_segments = explode('/', $cis_doc_f);
if (count($cis_doc_segments) > 6) { cis_doc_stop(400, 'Invalid request.'); }
foreach ($cis_doc_segments as $cis_doc_seg) {
    // no empty segments (//), no . or .., no hidden names (.htaccess ...), no trailing dot/space tricks
    if ($cis_doc_seg === '' || $cis_doc_seg[0] === '.' || preg_match('/[. ]$/', $cis_doc_seg)) { cis_doc_stop(400, 'Invalid request.'); }
}
$cis_doc_types = array(
    'pdf'  => array('application/pdf', true),
    'jpg'  => array('image/jpeg', true),
    'jpeg' => array('image/jpeg', true),
    'png'  => array('image/png', true),
    'gif'  => array('image/gif', true),
    'doc'  => array('application/msword', false),
    'docx' => array('application/vnd.openxmlformats-officedocument.wordprocessingml.document', false),
);
$cis_doc_base = $cis_doc_segments[count($cis_doc_segments) - 1];
$cis_doc_ext = strtolower((string)pathinfo($cis_doc_base, PATHINFO_EXTENSION));
if (!isset($cis_doc_types[$cis_doc_ext])) { cis_doc_stop(400, 'Invalid request.'); } // the same types the uploaders accept

/* ---- 4. resolve inside the documents directory only */
$cis_doc_root = false;
foreach (array(__DIR__ . '/storage/staff_documents', __DIR__ . '/files/staff_documents') as $cis_doc_cand) {
    $cis_doc_root = realpath($cis_doc_cand);
    if ($cis_doc_root !== false && is_dir($cis_doc_root)) { break; }
    $cis_doc_root = false;
}
if ($cis_doc_root === false) { cis_doc_stop(404, 'Document not found.'); }
$cis_doc_path = realpath($cis_doc_root . DIRECTORY_SEPARATOR . $cis_doc_f);
if ($cis_doc_path === false
    || strpos($cis_doc_path, $cis_doc_root . DIRECTORY_SEPARATOR) !== 0   // a symlink or path trick leading outside the directory
    || !is_file($cis_doc_path) || !is_readable($cis_doc_path)) {
    cis_doc_stop(404, 'Document not found.');
}

/* ---- 5. send it */
$cis_doc_size = filesize($cis_doc_path);
list($cis_doc_mime, $cis_doc_inline) = $cis_doc_types[$cis_doc_ext];
if ($cis_doc_inline) {
    // pdf / images are shown in the browser, as before - but only if the bytes really are that type
    $cis_doc_fi = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
    $cis_doc_real = $cis_doc_fi ? (string)finfo_file($cis_doc_fi, $cis_doc_path) : '';
    if ($cis_doc_real !== $cis_doc_mime) { $cis_doc_mime = 'application/octet-stream'; $cis_doc_inline = false; }
}
$cis_doc_name = preg_replace('/[^A-Za-z0-9._ ()\[\]-]/', '_', $cis_doc_base);
while (ob_get_level() > 0) { @ob_end_clean(); }
header('Content-Type: ' . $cis_doc_mime);
header('Content-Length: ' . $cis_doc_size);
header('Content-Disposition: ' . ($cis_doc_inline ? 'inline' : 'attachment') . '; filename="' . $cis_doc_name . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-cache');
header('Accept-Ranges: none');
if ($cis_doc_method === 'GET') {
    readfile($cis_doc_path);
}
exit;
