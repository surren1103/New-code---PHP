<?PHP
require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/photo_lib.php'; // shared name / path / image validation and response headers
$role = api_require_login();
if ($role === 'admin' && !api_admin_can('org_structure.php')) api_error(403, 'forbidden', 'Not allowed.');
$pid = (int)($_GET['pid'] ?? 0);
if ($pid <= 0) api_error(404, 'not_found', 'No photo.');
$r = api_rows('SELECT staff_id FROM staff_profile_tb WHERE id=? AND del=1 AND (releaving_date="0000-00-00" OR releaving_date>?) LIMIT 1', 'is', array($pid, substr(api_now(), 0, 10)));
$located = $r ? cis_photo_locate(basename((string)$r[0]['staff_id']) . '.png') : false;
if ($located === false) api_error(404, 'not_found', 'No photo.');
cis_photo_send($located);
