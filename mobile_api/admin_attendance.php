<?PHP
/*
 * Daily staff attendance for administrators (web page staff_daily_attendance.php), read-only.
 *   ?date=Y-m-d (default today)  ?type=Teaching|NON Teaching|All (default Teaching)  ?page=N (25 per page)
 * Same staff selection as the web page (edu_setup_tb categories, relieving date, the administrator's department restriction from
 * dept_authentication, staff_order ordering) and the same getAttendance() library the web uses. Values are the punch-based
 * morning/evening status; leave/LOP adjustments shown in the web calendar are not applied here.
 */
require __DIR__ . '/_bootstrap.php';
$role = api_role();
if ($role !== 'admin') api_error($role === null ? 401 : 403, $role === null ? 'unauthenticated' : 'forbidden', 'Administrators only.');
if (!api_admin_can('staff_daily_attendance.php')) api_error(403, 'forbidden', 'You do not have access to daily attendance.');
api_load_attendance_lib();

$date = $_GET['date'] ?? date('Y-m-d');
if (!api_valid_date($date)) api_error(422, 'bad_date', 'Invalid date.');
$type = $_GET['type'] ?? 'Teaching';
if (!in_array($type, array('Teaching', 'NON Teaching', 'All'), true)) api_error(422, 'bad_type', 'Invalid staff type.');
$page = api_page();
$per = 25;

if ($type === 'All') $ref = 'AND (sub_category="Teaching" OR sub_category="Non Teaching")';
elseif ($type === 'NON Teaching') $ref = 'AND (sub_category="Non Teaching" OR category="Administration")';
else $ref = 'AND sub_category="Teaching" AND category_name!="Administration"';
$cat_ids = array();
foreach (api_rows('SELECT id FROM edu_setup_tb WHERE category="Category" AND del!=0 ' . $ref . ' ORDER BY category_order ASC') as $r) $cat_ids[] = (int)$r['id'];
if (!$cat_ids) api_out(array('ok' => true, 'date' => $date, 'page' => $page, 'has_more' => false, 'staff' => array()));

// the administrator's own department restriction (web: staffAuthentication())
$restrict = array();
$da = api_rows('SELECT A.dept_staff FROM dept_authentication AS A INNER JOIN web_account_setup AS B ON A.user_id=B.id WHERE A.del=1 AND B.del=1 AND B.id=?', 'i', array((int)$_SESSION['empuserid_login']));
if ($da) foreach (explode(',', (string)$da[0]['dept_staff']) as $s) { $s = (int)trim($s); if ($s > 0) $restrict[] = $s; }

$where = 'A.del=1 AND (A.releaving_date="0000-00-00" OR A.releaving_date>?) AND A.job_category IN (' . implode(',', $cat_ids) . ') AND A.job_category<>271';
if ($restrict) $where .= ' AND A.id IN (' . implode(',', $restrict) . ')';
$so = api_rows('SELECT GROUP_CONCAT(s_order SEPARATOR ", ") AS o FROM staff_order');
$order_list = trim((string)($so[0]['o'] ?? ''));
if (substr($order_list, -1) === ',') $order_list = substr($order_list, 0, -1);
$order = (preg_match('/^[0-9, ]+$/', $order_list) && $order_list !== '') ? " ORDER BY FIELD(A.id, $order_list)" : ' ORDER BY A.staff_id ASC';

$dept = array(); foreach (api_rows('SELECT id, name FROM staff_dept_master WHERE del=1') as $r) $dept[(int)$r['id']] = stripslashes($r['name']);
$desg = array(); foreach (api_rows('SELECT id, name FROM staff_desg_master WHERE del=1') as $r) $desg[(int)$r['id']] = stripslashes($r['name']);
$rows = api_rows("SELECT A.id, A.staff_id, A.att_category, A.staff_title, A.staff_name, A.staff_initial,
        (SELECT d.department FROM staff_designation_tb d WHERE d.del=1 AND d.staff_id=A.id AND d.is_academic=1 ORDER BY d.id DESC LIMIT 1) AS dept_id,
        (SELECT d.designation FROM staff_designation_tb d WHERE d.del=1 AND d.staff_id=A.id AND d.is_academic=1 ORDER BY d.id DESC LIMIT 1) AS desg_id
    FROM staff_profile_tb A WHERE $where $order LIMIT " . ($per + 1) . ' OFFSET ' . ($page * $per), 's', array($date));
$more = count($rows) > $per;
$rows = array_slice($rows, 0, $per);
$out = array();
foreach ($rows as $r) {
    $att = getAttendance((int)$r['id'], $r['staff_id'], $date, getLPTime($r['att_category']), 'actual');
    $out[] = array('staff_id' => $r['staff_id'],
        'name' => trim(trim($r['staff_title']) . ' ' . trim($r['staff_name']) . ' ' . trim($r['staff_initial'])),
        'designation' => $desg[(int)$r['desg_id']] ?? '', 'department' => $dept[(int)$r['dept_id']] ?? '',
        'in' => trim((string)($att['mt'] ?? '')) ?: null, 'out' => trim((string)($att['et'] ?? '')) ?: null,
        'forenoon' => $att['m'] ?? '', 'afternoon' => $att['e'] ?? '', 'status' => strtoupper((string)call_attendance_flag($att['m'] ?? '', $att['e'] ?? '')));
}
api_out(array('ok' => true, 'date' => $date, 'type' => $type, 'page' => $page, 'has_more' => $more, 'restricted_to_assigned_staff' => count($restrict) > 0, 'staff' => $out));
