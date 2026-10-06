<?PHP
/*
 * Maintenance tool: rename each staff photo <STAFF_ID>.png to <DEVICE_ID>.png (staff_profile_tb.device_id).
 *
 * Needs an admin session with the staff photo management right (staff_photo_upload.php, the same right that
 * guards photo uploads). GET shows a confirmation button; the rename only runs on POST.
 * Safe by construction: ids must be letters/digits/_/-; the device id must be non-empty and different from the staff id;
 * both files must be regular files directly inside the photo directory (no symlinks); an existing destination is never
 * overwritten. Prints counts only.
 */
require_once __DIR__ . '/photo_admin_guard.php';
cis_photo_require_admin('staff_photo_upload.php');

$cis_rn_method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($cis_rn_method !== 'POST') {
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    echo '<!doctype html><meta charset="utf-8"><title>Rename staff photos</title>'
       . '<p>Rename every staff photo from <b>STAFF_ID.png</b> to <b>DEVICE_ID.png</b>?</p>'
       . '<form method="post"><button type="submit" name="confirm" value="1">Rename photos</button></form>';
    exit;
}
if (($_POST['confirm'] ?? '') !== '1') {
    cis_photo_json_stop(400, array(0, 'Not confirmed.'));
}

$cis_rn_dir = cis_photo_dir('staff');
if ($cis_rn_dir === false) { cis_photo_json_stop(500, array(0, 'Storage unavailable.')); }
$cis_rn_db = $GLOBALS['__CIS_MYSQLI'];
$cis_rn_res = mysqli_query($cis_rn_db, 'SELECT * FROM staff_profile_tb WHERE del=1');
$cis_rn = array('renamed' => 0, 'skipped_no_device_id' => 0, 'skipped_invalid_id' => 0, 'skipped_no_photo' => 0, 'skipped_destination_exists' => 0, 'failed' => 0);
while ($cis_rn_res && ($cis_rn_row = mysqli_fetch_assoc($cis_rn_res))) {
    $sid = strtoupper(strtolower((string)($cis_rn_row['staff_id'] ?? '')));
    $did = strtoupper(strtolower(trim((string)($cis_rn_row['device_id'] ?? ''))));
    if ($did === '') { $cis_rn['skipped_no_device_id']++; continue; }
    if (!cis_photo_valid_base($sid) || !cis_photo_valid_base($did)) { $cis_rn['skipped_invalid_id']++; continue; }
    if ($sid === $did) { $cis_rn['skipped_no_device_id']++; continue; }
    $src = $cis_rn_dir . DIRECTORY_SEPARATOR . $sid . '.png';
    $dst = $cis_rn_dir . DIRECTORY_SEPARATOR . $did . '.png';
    if (is_link($src) || !is_file($src)) { $cis_rn['skipped_no_photo']++; continue; }
    if (file_exists($dst) || is_link($dst)) { $cis_rn['skipped_destination_exists']++; continue; }
    if (dirname($src) !== $cis_rn_dir || dirname($dst) !== $cis_rn_dir) { $cis_rn['skipped_invalid_id']++; continue; }
    if (@rename($src, $dst)) { $cis_rn['renamed']++; } else { $cis_rn['failed']++; }
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode($cis_rn);
