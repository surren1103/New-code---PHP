<?PHP
/*
 * Authenticated staff photo endpoint - replaces anonymous static access to files/staff_idcard/.
 *
 *   GET /staff_photo.php?f=<id>.png            (direct use)
 *   GET /files/staff_idcard/<id>.png           (Apache rewrites the existing URLs here, so the pages' <img src> and file_exists()
 *                                               checks keep working unchanged)
 *
 * Who: any signed-in, active portal user - admin, staff, student or TV/kiosk. These are exactly the four portals whose pages
 * show photos; no page that shows a photo is reachable anonymously. Photos of deleted staff are never served; of relieved staff
 * only to admin pages (see cis_photo_staff_visible).
 *
 * 401 not signed in | 400 malformed name | 404 no such photo (missing, relieved, not a real PNG/JPEG, symlink) | 405 method.
 * (There is no 403: every active portal identity is allowed; the application has no finer photo rule.)
 */
ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');
require_once __DIR__ . '/photo_lib.php';

function cis_photo_plain($status, $text)
{
    while (ob_get_level() > 0) { @ob_end_clean(); }
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo $text;
    exit;
}

$cis_ph_method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($cis_ph_method !== 'GET' && $cis_ph_method !== 'HEAD') {
    header('Allow: GET, HEAD');
    cis_photo_plain(405, 'Method not allowed.');
}
$cis_ph_who = cis_photo_identity();
if ($cis_ph_who === false) {
    cis_photo_plain(401, 'Sign in required.'); // before anything about the file is revealed
}
$cis_ph_name = cis_photo_request_name();
$cis_ph_parts = cis_photo_parse_name($cis_ph_name);
if ($cis_ph_parts === false) {
    cis_photo_plain(400, 'Invalid request.');
}
if (!cis_photo_staff_visible($cis_ph_parts[0], $cis_ph_who[0] !== 'admin')) {
    cis_photo_plain(404, 'Not found.');
}
$cis_ph_file = cis_photo_locate($cis_ph_name);
if ($cis_ph_file === false) {
    cis_photo_plain(404, 'Not found.');
}
cis_photo_send($cis_ph_file, $cis_ph_method === 'HEAD');
exit;
