<?PHP
/*
 * Staff directory for administrators (read-only). Permission: the web "Staff Report" or "Edit Profile" right.
 * Returns name, staff id, current designation/department, category and a photo flag. No contact details, no pay/bank/identity data.
 *   ?q=text  search name / staff id (min 2 chars)   ?page=N (30 per page)
 */
require __DIR__ . '/_bootstrap.php';
$role = api_role();
if ($role !== 'admin') api_error($role === null ? 401 : 403, $role === null ? 'unauthenticated' : 'forbidden', 'Administrators only.');
if (!api_admin_can('staff_profile_export.php') && !api_admin_can('staff_profile_edit.php')) api_error(403, 'forbidden', 'You do not have access to the staff directory.');
$today = substr(api_now(), 0, 10);
$page = api_page();
$q = trim((string)($_GET['q'] ?? ''));
$per = 30;
$where = 'p.del=1 AND (p.releaving_date="0000-00-00" OR p.releaving_date>?)';
$types = 's'; $params = array($today);
if ($q !== '') {
    if (mb_strlen($q) < 2) api_error(422, 'query_too_short', 'Enter at least 2 characters.');
    $like = '%' . addcslashes(mb_substr($q, 0, 60), '%_\\') . '%';
    $where .= ' AND (p.staff_name LIKE ? OR p.staff_id LIKE ?)';
    $types .= 'ss'; $params[] = $like; $params[] = $like;
}
$dept = array(); foreach (api_rows('SELECT id, name FROM staff_dept_master WHERE del=1') as $r) $dept[(int)$r['id']] = stripslashes($r['name']);
$desg = array(); foreach (api_rows('SELECT id, name FROM staff_desg_master WHERE del=1') as $r) $desg[(int)$r['id']] = stripslashes($r['name']);
$rows = api_rows("SELECT p.id, p.staff_id, p.staff_title, p.staff_name, p.staff_initial, e.category_name,
        (SELECT d.department FROM staff_designation_tb d WHERE d.del=1 AND d.staff_id=p.id AND (d.to_date='0000-00-00' OR d.to_date>?) ORDER BY d.is_academic DESC, d.id ASC LIMIT 1) AS dept_id,
        (SELECT d.designation FROM staff_designation_tb d WHERE d.del=1 AND d.staff_id=p.id AND (d.to_date='0000-00-00' OR d.to_date>?) ORDER BY d.is_academic DESC, d.id ASC LIMIT 1) AS desg_id
     FROM staff_profile_tb p LEFT JOIN edu_setup_tb e ON e.id=p.job_category AND e.category='Category'
     WHERE $where ORDER BY p.staff_name ASC, p.id ASC LIMIT " . ($per + 1) . ' OFFSET ' . ($page * $per), 'ss' . $types, array_merge(array($today, $today), $params));
$more = count($rows) > $per;
$rows = array_slice($rows, 0, $per);
$out = array();
foreach ($rows as $r) {
    $out[] = array('pid' => (int)$r['id'], 'staff_id' => $r['staff_id'],
        'name' => trim(trim($r['staff_title']) . ' ' . trim($r['staff_name']) . ' ' . trim($r['staff_initial'])),
        'designation' => $desg[(int)$r['desg_id']] ?? '', 'department' => $dept[(int)$r['dept_id']] ?? '', 'category' => $r['category_name'],
        'has_photo' => is_file(dirname(__DIR__) . '/files/staff_idcard/' . basename((string)$r['staff_id']) . '.png'));
}
api_out(array('ok' => true, 'page' => $page, 'has_more' => $more, 'staff' => $out));
