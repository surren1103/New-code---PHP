<?PHP
/*
 * General circulars for staff (web page circular.php): published, started, not yet ended, audience all/staff.
 * Read-only: the web page's "mark as read" is a write and is not done here; the read flag shown is the web's own.
 */
require __DIR__ . '/_bootstrap.php';
$me = api_staff_me();
api_require_staff_page('circular.php');
$now = api_now();
$rows = api_rows('SELECT id, title, s_title, c_date, to_date, c_attach FROM circular_tb WHERE del=1 AND c_date<=? AND DATE(to_date)>=DATE(?) AND (a_for="all" OR a_for="staff") AND c_status=1 ORDER BY c_date DESC LIMIT 50', 'ss', array($now, $now));
$out = array();
foreach ($rows as $r) {
    $read = api_rows('SELECT id FROM circular_read_tb WHERE del=1 AND circular_id=? AND staff_id=? AND circular_from="general" LIMIT 1', 'is', array((int)$r['id'], (string)$me['staff_id']));
    $title = trim((trim((string)$r['s_title']) !== '' ? stripslashes($r['s_title']) . ' - ' : '') . stripslashes((string)$r['title']));
    $out[] = array('id' => (int)$r['id'], 'title' => $title, 'from' => $r['c_date'], 'until' => $r['to_date'], 'read' => count($read) > 0, 'has_attachment' => trim((string)$r['c_attach']) !== '');
}
api_out(array('ok' => true, 'circulars' => $out, 'note' => 'Open the HRMS web portal to read the full circular.'));
