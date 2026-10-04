<?PHP
require __DIR__ . '/_bootstrap.php';
$role = api_require_login();
if ($role === 'admin' && !api_admin_can('hrms_announcement_edit.php')) api_error(403, 'forbidden', 'You do not have access to announcements.');
$now = api_now();
$audience = ($role === 'staff') ? " AND target_audience IN ('staff','both')" : '';
$rows = api_rows("SELECT id, title, message, priority, link_url, link_label, attachment_name, start_dt, expiry_dt FROM announcement_tb
    WHERE del=1 AND status=1 AND start_dt<=? AND expiry_dt>=?$audience
    ORDER BY priority DESC, start_dt DESC, id DESC LIMIT 20", 'ss', array($now, $now));
$names = array(0 => 'normal', 1 => 'important', 2 => 'urgent');
$out = array();
foreach ($rows as $r) {
    $out[] = array('id' => (int)$r['id'], 'title' => $r['title'], 'message' => $r['message'],
        'priority' => $names[(int)$r['priority']] ?? 'normal',
        'link_url' => api_safe_link($r['link_url']), 'link_label' => $r['link_label'],
        'has_attachment' => ($r['attachment_name'] !== null && $r['attachment_name'] !== ''),
        'posted' => $r['start_dt'], 'expires' => $r['expiry_dt']);
}
api_out(array('ok' => true, 'server_time' => $now, 'timezone' => 'Asia/Kolkata', 'announcements' => $out));
