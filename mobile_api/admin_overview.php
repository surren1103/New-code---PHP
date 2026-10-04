<?PHP
/*
 * Administrator overview (web page dashboard.php). Plain counts from the same tables the web uses; no business rule is applied
 * beyond "active" = not deleted and not yet relieved.
 */
require __DIR__ . '/_bootstrap.php';
if (api_role() !== 'admin') api_error(api_role() === null ? 401 : 403, api_role() === null ? 'unauthenticated' : 'forbidden', 'Administrators only.');
if (!api_admin_can('dashboard.php')) api_error(403, 'forbidden', 'You do not have access to the overview.');
$now = api_now();
$today = substr($now, 0, 10);
$one = function ($sql, $types = '', $params = array()) { $r = api_rows($sql, $types, $params); return (int)array_values($r[0])[0]; };

$staff = $one('SELECT COUNT(*) FROM staff_profile_tb WHERE del=1 AND (releaving_date="0000-00-00" OR releaving_date>?)', 's', array($today));
$cats = array();
foreach (api_rows('SELECT e.category_name AS name, COUNT(*) AS c FROM staff_profile_tb p INNER JOIN edu_setup_tb e ON e.id=p.job_category AND e.category="Category" WHERE p.del=1 AND (p.releaving_date="0000-00-00" OR p.releaving_date>?) GROUP BY e.id, e.category_name ORDER BY c DESC LIMIT 12', 's', array($today)) as $r) {
    $cats[] = array('name' => $r['name'], 'count' => (int)$r['c']);
}
$ann = $one('SELECT COUNT(*) FROM announcement_tb WHERE del=1 AND status=1 AND start_dt<=? AND expiry_dt>=?', 'ss', array($now, $now));
$pending = array(
    'leave_requests' => $one('SELECT COUNT(*) FROM att_leave_request WHERE del=1 AND status=0 AND to_date>=?', 's', array($today)),
    'post_leave_requests' => $one('SELECT COUNT(*) FROM att_defaulter WHERE del=1 AND status=0 AND to_date>=?', 's', array($today)),
    'permission_requests' => $one('SELECT COUNT(*) FROM att_permission_request WHERE del=1 AND status=0 AND DATE(to_date)>=?', 's', array($today)),
);
api_out(array('ok' => true, 'as_of' => $now, 'active_staff' => $staff, 'staff_by_category' => $cats, 'active_announcements' => $ann, 'pending' => $pending,
    'note' => 'Approvals are handled in the web portal.'));
