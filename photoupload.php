<?PHP
/*
 * Photo upload endpoint (staff_photo_upload.php -> ut=staff, student_internship_photo.php -> ut=student).
 *
 * POST photoupload.php?ut=staff|student&ow=0|1&ufilename=<name>.png|jpg|jpeg   body: data URL (base64)
 *
 * Response (unchanged contract): JSON [1] stored, [0] "already exists" (not overwritten); rejected requests answer
 * HTTP 400/401/403/405/413 with [0,"reason"].
 *
 * The browser only supplies a file NAME and the bytes. The destination is built here: <base>.<ext>, where base is
 * letters/digits/_/- (same character stripping as before: space - ( ) [ ]) and, for staff, must be an existing staff id
 * (or device id); ext is png/jpg/jpeg and must match the real image type. The target must resolve inside the photo
 * directory and must not be a symlink. Nothing else can be written here (no scripts, html, svg, subdirectories).
 */
require_once __DIR__ . '/photo_admin_guard.php';

$cis_up_ut = (string)($_GET['ut'] ?? '');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    cis_photo_json_stop(405, array(0, 'POST only.'));
}
if ($cis_up_ut !== 'staff' && $cis_up_ut !== 'student') {
    // 'document' (files/documents) had no caller and shares none of the image rules: not accepted here
    cis_photo_json_stop(400, array(0, 'Unsupported upload type.'));
}
// same right the page that calls this endpoint needs (student_internship_photo.php has no enabled menu row -> any admin, as for the page)
cis_photo_require_admin($cis_up_ut === 'staff' ? 'staff_photo_upload.php' : 'student_internship_photo.php');

$cis_up_ow = (($_GET['ow'] ?? '') === '1');
$cis_up_len = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
if ($cis_up_len > 14000000) { cis_photo_json_stop(413, array(0, 'File too large.')); }

/* ---- file name: strip what the old code stripped, then accept only <base>.<png|jpg|jpeg> */
$cis_up_name = $_GET['ufilename'] ?? '';
if (!is_string($cis_up_name)) { cis_photo_json_stop(400, array(0, 'Invalid file name.')); }
$cis_up_name = str_replace(array(' ', '-', '(', ')', '[', ']'), '', $cis_up_name);
if (!preg_match('/^([A-Za-z0-9_]{1,40})\.(png|jpe?g)$/Di', $cis_up_name, $cis_up_m)) {
    cis_photo_json_stop(400, array(0, 'Only <id>.png or <id>.jpg files are accepted.'));
}
$cis_up_base = $cis_up_m[1];
$cis_up_ext = $cis_up_m[2];             // kept exactly as sent (pages look for .png and .JPG)
$cis_up_ext_l = strtolower($cis_up_ext);
if (!cis_photo_valid_base($cis_up_base)) { cis_photo_json_stop(400, array(0, 'Invalid file name.')); }

/* ---- staff: the base must be a real staff id (or device id) */
if ($cis_up_ut === 'staff') {
    $cis_up_db = $GLOBALS['__CIS_MYSQLI'];
    $cis_up_has_dev = false;
    $cis_up_rs = mysqli_query($cis_up_db, "SHOW COLUMNS FROM staff_profile_tb LIKE 'device_id'");
    if ($cis_up_rs && mysqli_num_rows($cis_up_rs) > 0) { $cis_up_has_dev = true; }
    $cis_up_sql = 'SELECT 1 FROM staff_profile_tb WHERE staff_id=?' . ($cis_up_has_dev ? ' OR device_id=?' : '') . ' LIMIT 1';
    $cis_up_st = mysqli_prepare($cis_up_db, $cis_up_sql);
    if ($cis_up_has_dev) { mysqli_stmt_bind_param($cis_up_st, 'ss', $cis_up_base, $cis_up_base); }
    else { mysqli_stmt_bind_param($cis_up_st, 's', $cis_up_base); }
    mysqli_stmt_execute($cis_up_st);
    $cis_up_known = mysqli_stmt_get_result($cis_up_st);
    if (!$cis_up_known || mysqli_num_rows($cis_up_known) === 0) {
        cis_photo_json_stop(400, array(0, 'Unknown staff id.'));
    }
    mysqli_stmt_close($cis_up_st);
}

/* ---- bytes: data URL -> strict base64 -> must really be a PNG/JPEG matching the extension */
$cis_up_raw = file_get_contents('php://input');
$cis_up_comma = is_string($cis_up_raw) ? strpos($cis_up_raw, ',') : false;
if ($cis_up_comma === false) { cis_photo_json_stop(400, array(0, 'Invalid upload.')); }
$cis_up_bin = base64_decode(substr($cis_up_raw, $cis_up_comma + 1), true);
unset($cis_up_raw);
if ($cis_up_bin === false || $cis_up_bin === '' || strlen($cis_up_bin) > 10485760) {
    cis_photo_json_stop(400, array(0, 'Invalid or too large image.'));
}
$cis_up_info = @getimagesizefromstring($cis_up_bin);
$cis_up_fi = new finfo(FILEINFO_MIME_TYPE);
$cis_up_mime = (string)$cis_up_fi->buffer($cis_up_bin);
$cis_up_want = ($cis_up_ext_l === 'png') ? array(IMAGETYPE_PNG, 'image/png') : array(IMAGETYPE_JPEG, 'image/jpeg');
if ($cis_up_info === false || $cis_up_info[2] !== $cis_up_want[0] || $cis_up_mime !== $cis_up_want[1]
    || $cis_up_info[0] < 1 || $cis_up_info[1] < 1 || $cis_up_info[0] > 12000 || $cis_up_info[1] > 12000) {
    cis_photo_json_stop(400, array(0, 'The file is not a valid ' . strtoupper($cis_up_ext_l) . ' image.'));
}
// the header can be genuine while the rest is not (truncated / corrupt / appended data): decode the whole image
if ($cis_up_info[0] * $cis_up_info[1] > 20000000) { cis_photo_json_stop(400, array(0, 'Image dimensions are too large.')); }
@ini_set('memory_limit', '512M');
$cis_up_img = function_exists('imagecreatefromstring') ? @imagecreatefromstring($cis_up_bin) : false;
if ($cis_up_img === false) {
    cis_photo_json_stop(400, array(0, 'The file is not a valid ' . strtoupper($cis_up_ext_l) . ' image.'));
}
unset($cis_up_img);

/* ---- destination: inside the photo directory, never through a symlink */
$cis_up_dir = cis_photo_dir($cis_up_ut);
if ($cis_up_dir === false) { cis_photo_json_stop(500, array(0, 'Storage unavailable.')); }
$cis_up_dest = $cis_up_dir . DIRECTORY_SEPARATOR . $cis_up_base . '.' . $cis_up_ext;
if (dirname($cis_up_dest) !== $cis_up_dir) { cis_photo_json_stop(400, array(0, 'Invalid file name.')); }
if (is_link($cis_up_dest) || (file_exists($cis_up_dest) && !is_file($cis_up_dest))) {
    cis_photo_json_stop(400, array(0, 'Invalid file name.'));
}

$cis_up_count = 0;
if (!file_exists($cis_up_dest)) {
    $fp = @fopen($cis_up_dest, 'xb'); // exclusive create: cannot follow a link planted in between
    if ($fp !== false) {
        $ok = (fwrite($fp, $cis_up_bin) === strlen($cis_up_bin));
        fclose($fp);
        if ($ok) { @chmod($cis_up_dest, 0644); $cis_up_count = 1; } else { @unlink($cis_up_dest); }
    }
} elseif ($cis_up_ow) {
    $tmp = $cis_up_dir . DIRECTORY_SEPARATOR . '.upload_' . bin2hex(random_bytes(8)) . '.tmp';
    if (@file_put_contents($tmp, $cis_up_bin, LOCK_EX) === strlen($cis_up_bin)) {
        @chmod($tmp, 0644);
        if (@rename($tmp, $cis_up_dest)) { $cis_up_count = 1; } else { @unlink($tmp); }
    } else {
        @unlink($tmp);
    }
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
echo json_encode(array($cis_up_count));
