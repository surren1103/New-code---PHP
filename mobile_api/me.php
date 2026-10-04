<?PHP
require __DIR__ . '/_bootstrap.php';
$role = api_require_login();
if ($role === 'staff') {
    $rows = api_rows('SELECT id, staff_id, staff_title, staff_name, staff_initial FROM staff_profile_tb WHERE id=? AND del=1 AND (releaving_date="0000-00-00" OR releaving_date>DATE(?)) LIMIT 1', 'is', array((int)$_SESSION['stclguserid_login'], api_now()));
    if (!$rows) api_error(401, 'unauthenticated', 'This account is no longer active.');
    $r = $rows[0];
    $pages = array();
    $ui = api_rows('SELECT DISTINCT m.sub_menu_link AS link FROM basic_st_admin_menu_ui_tb m INNER JOIN admin_staff_authentication_tb a ON a.menu_id=m.id WHERE m.del=1 AND a.del=1 AND a.authentication=1 AND a.staff_id=?', 'i', array((int)$r['id']));
    foreach ($ui as $u) if ($u['link'] !== '') $pages[] = $u['link'];
    api_out(array('ok' => true, 'role' => 'staff', 'staff_id' => $r['staff_id'],
        'name' => trim($r['staff_title'] . ' ' . $r['staff_name'] . ' ' . $r['staff_initial']),
        'modules' => array('announcements' => true, 'org_chart' => true, 'profile' => true),
        'web_pages' => array_values(array_unique($pages))));
}
$rows = api_rows('SELECT id, member_id, member_name, access_type FROM web_account_setup WHERE id=? AND del=1 LIMIT 1', 'i', array((int)$_SESSION['empuserid_login']));
if (!$rows) api_error(401, 'unauthenticated', 'This account is no longer active.');
$r = $rows[0];
api_out(array('ok' => true, 'role' => 'admin', 'username' => $r['member_id'], 'name' => $r['member_name'],
    'is_global' => ($r['access_type'] === 'Global'),
    'modules' => array(
        'announcements' => api_admin_can('hrms_announcement_edit.php'),
        'org_chart' => api_admin_can('org_structure.php'),
    )));
