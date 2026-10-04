<?PHP
/* Own profile summary (web page: profile_update.php). Never returns salary, bank, PAN/Aadhaar/identity numbers, addresses, PIN or password. */
require __DIR__ . '/_bootstrap.php';
$me = api_staff_me();
api_require_staff_page('profile_update.php');
$today = substr(api_now(), 0, 10);

$p = api_rows('SELECT staff_id, staff_title, staff_name, staff_initial, staff_gender, staff_dob, joined_date, email_id, mobile_1, job_category FROM staff_profile_tb WHERE id=? AND del=1 LIMIT 1', 'i', array((int)$me['id']));
$p = $p[0];
$cat = api_rows('SELECT category_name FROM edu_setup_tb WHERE category="Category" AND id=? AND del=1 LIMIT 1', 'i', array((int)$p['job_category']));
$dept = array(); foreach (api_rows('SELECT id, name FROM staff_dept_master WHERE del=1') as $r) $dept[(int)$r['id']] = stripslashes($r['name']);
$desg = array(); foreach (api_rows('SELECT id, name FROM staff_desg_master WHERE del=1') as $r) $desg[(int)$r['id']] = stripslashes($r['name']);
$assign = array();
foreach (api_rows('SELECT department, designation, from_date FROM staff_designation_tb WHERE del=1 AND staff_id=? AND (to_date="0000-00-00" OR to_date>?) ORDER BY id ASC', 'is', array((int)$me['id'], $today)) as $r) {
    $assign[] = array('department' => $dept[(int)$r['department']] ?? '', 'designation' => $desg[(int)$r['designation']] ?? '', 'since' => $r['from_date'] === '0000-00-00' ? null : $r['from_date']);
}
$nz = function ($d) { return ($d === '0000-00-00' || $d === '' || $d === null) ? null : $d; };
api_out(array('ok' => true, 'profile' => array(
    'staff_id' => $p['staff_id'],
    'name' => trim(trim($p['staff_title']) . ' ' . trim($p['staff_name']) . ' ' . trim($p['staff_initial'])),
    'gender' => $p['staff_gender'],
    'date_of_birth' => $nz($p['staff_dob']),
    'joined' => $nz($p['joined_date']),
    'email' => $p['email_id'],
    'mobile' => $p['mobile_1'],
    'category' => $cat ? $cat[0]['category_name'] : null,
    'assignments' => $assign,
    'has_photo' => is_file(dirname(__DIR__) . '/files/staff_idcard/' . basename((string)$p['staff_id']) . '.png'),
)));
