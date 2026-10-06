<?PHP
/*
 * Own leave information, read-only.
 *   balance   : the leave available figures the staff dashboard shows (getAvailableLeave + the same dashboard adjustment)
 *   requests  : own pre-leave, post-leave and permission requests (web pages leave_request / defaulter_request /
 *               permission_request / cancel_request); status codes as the web shows them: 0 Pending, 1 Approved, 2 Rejected, 3 Cancelled
 * No request can be created, changed or cancelled here (those need the web forms and their approval rules).
 */
require __DIR__ . '/_bootstrap.php';
$me = api_staff_me();
api_require_staff_page(array('cancel_request.php', 'leave_request.php', 'defaulter_request.php', 'permission_request.php'));
api_load_attendance_lib();

$st_id = (int)$me['id'];
$late_permission = getLPTime($me['att_category']);
$today = date('Y-m-d');
$labels = array(0 => 'Pending', 1 => 'Approved', 2 => 'Rejected', 3 => 'Cancelled');

// ---- balance (same figures and adjustment as staff/dashboard.php)
$al = getAvailableLeave($st_id, $today, $late_permission);
$a_cl = $al['a_cl']; $a_el = $al['a_el']; $a_od = $al['a_od']; $a_off = $al['a_off'];
if ($late_permission['o']['allow_leave'] == 1 && $late_permission['o']['max_leave'] == 1 && $a_cl != 'Unlimited') {
    $a_cl = ($al['m_cl'] >= 1) ? 0 : 1 - $al['m_cl'];
}
$total = 0;
foreach (array($a_cl, $a_el, $a_od, $a_off) as $v) if ($v != 'Unlimited') $total += $v;
$num = function ($v) { return $v === 'Unlimited' ? 'Unlimited' : (is_numeric($v) ? $v + 0 : $v); };

// ---- requests: upcoming plus the last 60 days
$since = date('Y-m-d', strtotime('-60 days'));
$out = array('leave' => array(), 'post_leave' => array(), 'permission' => array());
foreach (api_rows('SELECT id, request_id, from_date, to_date, leave_type, status, comments, reason_for FROM att_leave_request WHERE del=1 AND staff_id=? AND to_date>=? ORDER BY from_date DESC, id DESC LIMIT 60', 'is', array($st_id, $since)) as $r) {
    $dates = array();
    foreach (api_rows('SELECT req_date, r_session, r_att, m_att FROM att_leave_request_more WHERE del=1 AND request_id=? ORDER BY req_date ASC', 'i', array((int)$r['id'])) as $d) {
        $dates[] = array('date' => $d['req_date'], 'session' => $d['r_session'], 'requested' => $d['r_att'], 'granted' => ((int)$r['status'] === 1) ? $d['m_att'] : null);
    }
    $out['leave'][] = array('ref' => 'LR' . $r['request_id'], 'type' => $r['leave_type'], 'from' => $r['from_date'], 'to' => $r['to_date'], 'status' => (int)$r['status'], 'status_label' => $labels[(int)$r['status']] ?? 'Unknown', 'comments' => trim((string)$r['comments']), 'reason' => trim((string)$r['reason_for']), 'dates' => $dates);
}
// post-leave ("defaulter") requests: the staff member regularises past absent / late / permission days. Type words are the web page's own (a = Absent, la = Late, pe = Permission).
$pl_kind = array('a' => 'Absent', 'la' => 'Late', 'pe' => 'Permission');
foreach (api_rows('SELECT id, request_id, leave_type, leave_stype, from_date, to_date, f_session, t_session, status, comments, req_comments FROM att_defaulter WHERE del=1 AND staff_id=? AND to_date>=? ORDER BY from_date DESC, id DESC LIMIT 60', 'is', array($st_id, $since)) as $r) {
    $dates = array();
    foreach (api_rows('SELECT req_date, r_session, m_att, e_att FROM att_defaulter_more WHERE del=1 AND request_id=? AND staff_id=? ORDER BY req_date ASC', 'ii', array((int)$r['id'], $st_id)) as $d) {
        $applied = ($d['r_session'] === 'afternoon') ? $d['e_att'] : $d['m_att'];
        $dates[] = array('date' => $d['req_date'], 'session' => $d['r_session'], 'requested' => trim((string)$applied), 'granted' => null);
    }
    $kind = $pl_kind[strtolower(trim((string)$r['leave_type']))] ?? trim((string)$r['leave_type']);
    $stype = trim((string)$r['leave_stype']);
    $out['post_leave'][] = array('ref' => 'PL' . $r['request_id'], 'type' => trim($kind . ($stype !== '' ? ' - ' . $stype : '')), 'from' => $r['from_date'], 'to' => $r['to_date'], 'from_session' => $r['f_session'], 'to_session' => $r['t_session'], 'status' => (int)$r['status'], 'status_label' => $labels[(int)$r['status']] ?? 'Unknown', 'comments' => trim((string)$r['comments']), 'reason' => trim((string)$r['req_comments']), 'dates' => $dates);
}
foreach (api_rows('SELECT request_id, from_date, to_date, p_type, status, comments FROM att_permission_request WHERE del=1 AND staff_id=? AND DATE(to_date)>=? ORDER BY from_date DESC, id DESC LIMIT 60', 'is', array($st_id, $since)) as $r) {
    $out['permission'][] = array('ref' => 'PR' . $r['request_id'], 'type' => $r['p_type'], 'from' => $r['from_date'], 'to' => $r['to_date'], 'status' => (int)$r['status'], 'status_label' => $labels[(int)$r['status']] ?? 'Unknown', 'comments' => trim((string)$r['comments']));
}
api_out(array('ok' => true, 'as_of' => $today,
    'balance' => array('casual' => $num($a_cl), 'earned' => $num($a_el), 'on_duty' => $num($a_od), 'off' => $num($a_off), 'total' => $total),
    'requests' => $out));
