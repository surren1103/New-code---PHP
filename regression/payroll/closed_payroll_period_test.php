<?PHP
/*
 * Regression test: CLOSED payroll periods (Payroll Close: the month's 'Salary' row in staff_payroll_log marked Completed).
 *
 * Rule: for a date in a closed payroll month staff cannot raise a new Pre-Leave / Post-Leave (any kind: Personal, OFF, OD ...) or Permission
 * request, and nobody can change the status of a request that touches it - approve, reject, save as pending, un-approve, cancel - even when the
 * month has no Leave & Permission Lock. A request spanning a closed and an open month is refused as a whole. Pending requests stay listed, marked
 * "Period Closed", with every status choice but the current one disabled (and no active Cancel button); the server check is what decides.
 * generate_payroll_more.php refuses to regenerate a closed month (after it is reopened in Payroll Close it generates again) and, like the
 * generate_payroll.php page, only runs for users who hold the Generate Payroll right. Nothing is written when an operation is refused.
 * The Leave & Permission Lock keeps working exactly as before (it is checked first).
 *
 * Months (policy payroll_start 26): Sep 2026 (26 Aug - 25 Sep) closed, Oct 2026 open; Nov 2026 open and Dec 2026 (26 Nov - 25 Dec) closed for the
 * future-dated Pre-Leave / Permission submissions. One policy-27 staff member (see _off_fixture.php) with a Mon-Sat schedule, a controlled calendar
 * and punches on every working day except the test absences. DISPOSABLE database only; every row it touches is restored.
 * Run:   php regression/payroll/closed_payroll_period_test.php
 */
require __DIR__ . '/_off_fixture.php';
require_once $root . '/config.php'; require_once $root . '/staff_attendance.php'; require_once $root . '/staff_leave_lib.php'; require_once $root . '/staff_postleave_lib.php';
date_default_timezone_set('Asia/Kolkata');
$DB = $GLOBALS['__CIS_MYSQLI'];
foreach (array('att_period_lock', 'att_period_lock_log') as $t) snapshot($t, '1=1');
$CM = '2026-09-01'; $OM = '2026-10-01'; $NOV = '2026-11-01'; $DEC = '2026-12-01';
$ps = cis_plock_starts_for_staff($db, array($P1))['starts'][$P1] ?? 0;
if ($ps !== 26) { fwrite(STDERR, "this test needs the fixture staff's policy to start its payroll period on the 26th (found $ps)\n"); exit(2); }
$BIO = '98' . (string)mt_rand(100000, 999999);
foreach (array('punchtimedetails_20262', 'punchtimedetails_20263') as $pt) snapshot($pt, "tktno='$BIO'");
snapshot('staff_payroll_tb', "staff_id='$P1' AND payroll_month IN ('$CM','$OM','$NOV','$DEC')");
$GLOBALS['seq'] = 973000;
function nseq() { return ++$GLOBALS['seq']; }

/* ---- fixture: schedule, calendar, punches, payroll months */
q("UPDATE staff_profile_tb SET staff_bio_id='$BIO' WHERE id=$P1");
foreach (array('att_leave_request_more', 'att_leave_request', 'att_defaulter_more', 'att_defaulter', 'att_permission_request', 'staff_att_working') as $t) q("DELETE FROM $t WHERE staff_id='$P1'");
q("DELETE FROM staff_att_time WHERE staff_id='$P1'");
foreach (array('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday') as $dn) ins('staff_att_time', array('staff_id' => (string)$P1, 'att_group' => 990002, 'from_date' => '2026-01-01', 'to_date' => '2030-12-31', 'days' => $dn, 'from_time' => '09:00:00', 'to_time' => '17:00:00', 'del' => 1));
q("DELETE FROM calendar_tb WHERE academic_date BETWEEN '2026-08-15' AND '2026-12-31'");
for ($m = strtotime('2026-08-15'); $m <= strtotime('2026-12-31'); $m = strtotime('+1 day', $m))
    ins('calendar_tb', array('academic_date' => date('Y-m-d', $m), 'academic_events' => date('w', $m) == 0 ? 'Holiday-Weekly' : 'Working', 'comments' => date('w', $m) == 0 ? 'Sunday' : '', 'academic_category' => '', 'del' => 1));
foreach (array('staff_att_comp', 'staff_calendar_tb') as $t) q("DELETE FROM $t WHERE staff_id='$P1'");
q("DELETE FROM staff_att_override"); q("DELETE FROM staff_att_override_config"); q("DELETE FROM staff_hroster"); q("DELETE FROM staff_hroster_config");
if (table_exists('staff_special_day_override')) q("DELETE FROM staff_special_day_override");
q("DELETE FROM staff_att_transport_tb WHERE attendance_date BETWEEN '2026-08-15' AND '2026-12-31'");
$ABSENT = array('2026-09-15', '2026-09-24', '2026-09-25', '2026-09-26', '2026-09-28', '2026-10-01');
for ($m = strtotime('2026-08-15'); $m <= strtotime('2026-10-28'); $m = strtotime('+1 day', $m)) {
    $d = date('Y-m-d', $m);
    if (date('w', $m) == 0 || in_array($d, $ABSENT, true)) continue;
    $pt = 'punchtimedetails_' . date('Y', $m) . ceil(date('m', $m) / 4);
    foreach (array('08:55:00', '17:05:00') as $tm) q("INSERT INTO $pt (ptid, tktno, hhmm, tmmm, hh_mm, flag, p_date, sno, in_out) VALUES ('" . nseq() . "', '$BIO', '', 'regression-test', '', '19', '$d $tm', 0, '')");
}
q("DELETE FROM att_period_lock WHERE lock_month IN ('$CM','$OM','$NOV','$DEC')");
$LOG = array();
foreach (array($CM, $OM, $NOV, $DEC) as $mo) {
    if (!one("SELECT COUNT(*) FROM staff_payroll_log WHERE del=1 AND payroll_type='Salary' AND payroll_month='$mo'")) ins('staff_payroll_log', array('payroll_type' => 'Salary', 'payroll_month' => $mo, 'payroll_complete' => 0, 'del' => 1));
    $LOG[$mo] = (int)one("SELECT id FROM staff_payroll_log WHERE del=1 AND payroll_type='Salary' AND payroll_month='$mo' ORDER BY id LIMIT 1");
    q("UPDATE staff_payroll_log SET payroll_complete=0 WHERE del=1 AND payroll_type='Salary' AND payroll_month='$mo'");
}
page('generate_payroll_more.php', array('flag' => 1, 's_staff' => $P1, 'pmonth' => strtotime($CM), 'id' => 0));   // the stored snapshot of September, generated while open
t('fixture: the September payroll snapshot exists', (int)one("SELECT COUNT(*) FROM staff_payroll_tb WHERE del=1 AND staff_id='$P1' AND payroll_month='$CM'") === 1);
$close = function ($mo, $complete) use ($S_GLOBAL, $LOG) { $p = array('Submit' => 'Update', 'payroll_month' => (string)$LOG[$mo]); if ($complete) $p['payroll_complete'] = '1'; return run_page('payroll_close.php', $S_GLOBAL, $p); };
$nClose = (int)one("SELECT COUNT(*) FROM log_tb WHERE log_operation='Close'");
$h = $close($CM, true); $close($DEC, true);
t('fixture: September and December are closed through Payroll Close (the authorised page, audited as Close)', one("SELECT payroll_complete FROM staff_payroll_log WHERE id={$LOG[$CM]}") == '1' && one("SELECT payroll_complete FROM staff_payroll_log WHERE id={$LOG[$DEC]}") == '1' && (int)one("SELECT COUNT(*) FROM log_tb WHERE log_operation='Close'") === $nClose + 2, strip_tags(substr($h, 0, 120)));
// two future payroll months relative to TODAY (the permission page and the cancel lists only take future dates): $FX closed, $FO open
$FX = date('Y-m-01', strtotime(date('Y-m-01') . ' +2 month')); $FO = date('Y-m-01', strtotime($FX . ' +2 month'));
foreach (array($FX => 1, $FO => 0) as $mo => $complete) {
    if (!one("SELECT COUNT(*) FROM staff_payroll_log WHERE del=1 AND payroll_type='Salary' AND payroll_month='$mo'")) ins('staff_payroll_log', array('payroll_type' => 'Salary', 'payroll_month' => $mo, 'payroll_complete' => 0, 'del' => 1));
    q("UPDATE staff_payroll_log SET payroll_complete=$complete WHERE del=1 AND payroll_type='Salary' AND payroll_month='$mo'");   // restored by the fixture
}
$dFX = date('Y-m-10', strtotime($FX)); $dFO = date('Y-m-10', strtotime($FO));   // the 10th lies inside the month's period (26th .. 25th)
$payrow = function () use ($P1, $CM) { return md5(json_encode(rowsOf("SELECT * FROM staff_payroll_tb WHERE staff_id='$P1' AND payroll_month='$CM' ORDER BY id"))); };
$PAYROW0 = $payrow();
$staff = cis_leave_staff($DB, $C1); $lp = cis_leave_policy($staff);

/* ---- the shared check */
$c = cis_plock_check($DB, array($P1), array(array('2026-09-10', '2026-09-10')), false, true);
t('check: a date in a closed month -> payroll_closed, the message names the period and Payroll Close', $c['ok'] === false && $c['code'] === 'payroll_closed' && strpos($c['message'], '26-08-2026 to 25-09-2026') !== false && strpos($c['message'], 'reopened in Payroll Close') !== false, $c);
t('check: the same date with the lock-only rule (cancel / reject / roster callers) -> ok, unchanged', cis_plock_check($DB, array($P1), array(array('2026-09-10', '2026-09-10')))['ok'] === true);
t('check: an open month -> ok', cis_plock_check($DB, array($P1), array(array('2026-10-10', '2026-10-10')), false, true)['ok'] === true);
t('check: a span from the closed into the open month -> payroll_closed', cis_plock_check($DB, array($P1), array(array('2026-09-24', '2026-09-28')), false, true)['code'] === 'payroll_closed');

$ALERT = 'role="alert"><strong>Period closed.</strong>';   // the refusal alert (the lists' own "Period Closed." notes also contain the message text)

/* ================= 1. new requests ================= */
function cp_cnt($t) { global $P1; return (int)one("SELECT COUNT(*) FROM $t WHERE staff_id='$P1'"); }
$ctx = function ($ts) { return array('ip' => '127.0.0.1', 'user' => 'closed-test', 'now' => date('Y-m-d H:i:s', $ts), 'ts' => $ts, 'log_session' => 0, 'agent' => 'closed-test'); };
// Post-Leave (the library the staff web page and the mobile API both submit through)
$TS = time();
$ents = array(); foreach (cis_pl_entries($DB, $staff, $lp, $TS) as $e) if (($e['type'] ?? '') === 'a') $ents[$e['from_date']] = $e;
t('fixture: the absences are offered as Post-Leave entries (15 Sep; 24-28 Sep; 01 Oct)', isset($ents['2026-09-15'], $ents['2026-09-24'], $ents['2026-10-01']) && $ents['2026-09-24']['to_date'] === '2026-09-28', array_map(function ($e) { return $e['from_date'] . '..' . $e['to_date']; }, array_values($ents)));
$raw = function ($kind) { return array('leave_apply' => 'Others', 'kind' => $kind, 'od_type' => '', 'reason' => 'closed test'); };
$bl = cp_blocked('payroll_closed', 'staff_log_tb');
foreach (array('Personal' => '2026-09-15', 'OFF' => '2026-09-15', 'Personal ' => '2026-09-24') as $kind => $d) {
    $n0 = cp_cnt('att_defaulter'); $n1 = cp_cnt('att_defaulter_more');
    $r = cis_pl_submit($DB, $C1, $ents[$d]['entry_id'], $raw(trim($kind)), $ctx($TS));
    t('1 Post-Leave ' . trim($kind) . ' for ' . $ents[$d]['from_date'] . '..' . $ents[$d]['to_date'] . ($d === '2026-09-24' ? ' (closed + open month)' : ' (closed month)') . ': refused payroll_closed, no row inserted',
      $r['ok'] === false && $r['code'] === 'payroll_closed' && strpos($r['message'], 'is closed') !== false && cp_cnt('att_defaulter') === $n0 && cp_cnt('att_defaulter_more') === $n1, $r);
}
t('1 each refused Post-Leave submission is in the audit log (staff_log_tb, Blocked / payroll_closed)', cp_blocked('payroll_closed', 'staff_log_tb') === $bl + 3, cp_blocked('payroll_closed', 'staff_log_tb') - $bl);
$r = cis_pl_submit($DB, $C1, $ents['2026-10-01']['entry_id'], $raw('Personal'), $ctx($TS));
t('1 Post-Leave for 01 Oct (open month): accepted', $r['ok'] === true, $r);
// Pre-Leave (future dates; "now" set just before the closed December period so the dates are inside the application window)
$TSP = strtotime('2026-11-20 08:00:00');
$norm = function ($kind, $from, $to = null) { $n = cis_leave_normalize(array('kind' => $kind, 'mode' => $to ? 'moreone' : 'lessone', 'from' => $from, 'to' => $to ?: '', 'session' => 'fullday', 'reason' => 'closed test')); return $n['norm']; };
$bl = cp_blocked('payroll_closed', 'staff_log_tb');
foreach (array(array('Personal', '2026-12-08', null, 'closed month'), array('OFF', '2026-12-08', null, 'closed month, OFF'), array('Personal', '2026-11-24', '2026-11-27', 'open + closed month')) as $x) {
    $n0 = cp_cnt('att_leave_request'); $n1 = cp_cnt('att_leave_request_more');
    $r = cis_leave_submit($DB, $staff, $lp, $norm($x[0], $x[1], $x[2]), $ctx($TSP));
    t("1 Pre-Leave {$x[0]} {$x[1]}" . ($x[2] ? "..{$x[2]}" : '') . " ({$x[3]}): refused payroll_closed, no row inserted", $r['ok'] === false && $r['code'] === 'payroll_closed' && cp_cnt('att_leave_request') === $n0 && cp_cnt('att_leave_request_more') === $n1, $r);
}
t('1 each refused Pre-Leave submission is in the audit log (staff_log_tb, Blocked / payroll_closed)', cp_blocked('payroll_closed', 'staff_log_tb') === $bl + 3, cp_blocked('payroll_closed', 'staff_log_tb') - $bl);
$r = cis_leave_submit($DB, $staff, $lp, $norm('Personal', '2026-11-23'), $ctx($TSP));
t('1 Pre-Leave 23 Nov (open month): accepted', $r['ok'] === true, $r);
// Permission (staff web handler; the mobile API has no permission endpoint)
$perm = function ($date) use ($P1, $C1) { return run_page('staff/permission_request_more.php', staff_session($P1, $C1), array('flag' => '1', 'fdate' => $date, 'ftime' => '10:00', 'ttime' => '11:00', 'permission_type' => 'Personal')); };
$n0 = cp_cnt('att_permission_request'); $h = $perm($dFX);
t("1 Permission on $dFX (closed month): refused with \"Period closed\", no row inserted", strpos($h, 'Period closed.') !== false && strpos($h, $ALERT) !== false && cp_cnt('att_permission_request') === $n0, strip_tags(substr($h, 0, 200)));
$h = $perm($dFO);
t("1 Permission on $dFO (open month): saved", cp_cnt('att_permission_request') === $n0 + 1, strip_tags(substr($h, 0, 200)));
// every other creation handler and endpoint is wired to the same check (static: they need their own portals / app tokens to run)
$src = function ($f) use ($root) { return (string)@file_get_contents("$root/$f"); };
$wired = array(); foreach (array('attendance/defaulter_more.php', 'hostel/defaulter_more.php', 'hostel/defaulter_more_old.php', 'hostel/leave_request_more.php', 'hostel/permission_slip_more.php', 'staff/leave_request_more_01.php', 'staff/staff_leave_request_more.php', 'student/leave_request_more.php', 'staff/permission_request_more.php') as $f)
    if (!preg_match('/cis_plock_check\(\$GLOBALS\["__CIS_MYSQLI"\],array\(\(int\)\$st_id\),array\(array\([^\r\n]*\)\),false,true\);/', $src($f))) $wired[] = $f;
t('1 legacy and alternate submission pages (attendance, hostel, student, old staff pages) refuse closed months with the same check', !$wired, $wired);
t('1 the mobile Pre-Leave / Post-Leave submit endpoints answer payroll_closed as 409 (the libraries refuse it)', strpos($src('mobile_api/pre_leave_submit.php'), "case 'payroll_closed':") !== false && strpos($src('mobile_api/_post_leave.php'), "case 'payroll_closed':") !== false);
t('1 the staff web Post-Leave page shows the payroll_closed message', strpos($src('staff/defaulter_request_more.php'), "case 'payroll_closed':") !== false);

/* ================= 2. approvals ================= */
function cp_mkdef($dates, $type, $status)
{
    global $P1;
    $stype = array('OFF' => 'OFF', 'CL' => 'Personal', 'OD' => 'OD : Others', 'LOP' => 'Personal');
    $id = ins('att_defaulter', array('request_id' => nseq(), 'staff_id' => (string)$P1, 'staff_img' => '', 'leave_auth' => 'Others', 'leave_type' => 'a', 'leave_stype' => $stype[$type], 'leave_for' => count($dates) > 1 ? 'moreone' : 'lessone', 'from_date' => $dates[0], 'to_date' => end($dates), 'f_session' => 'FN', 't_session' => 'AN', 'status' => $status, 'del' => 1));
    $more = array();
    foreach ($dates as $d) $more[] = ins('att_defaulter_more', array('request_id' => $id, 'staff_id' => (string)$P1, 'req_date' => $d, 'r_session' => 'fullday', 'a_matt' => $type, 'a_eatt' => $type, 'm_att' => $type, 'e_att' => $type,
        'cl_days' => $type === 'CL' ? '1' : '0', 'el_days' => '0', 'od_days' => $type === 'OD' ? '1' : '0', 'lop_days' => $type === 'LOP' ? '1' : '0', 'off_days' => $type === 'OFF' ? '1' : '0', 'h_days' => '0', 'status' => $status, 'del' => 1));
    return array('kind' => 'defaulter', 'id' => $id, 'more' => $more, 'type' => $type, 'pfx' => 'DR');
}
function cp_mkleave($dates, $type, $status)
{
    global $P1;
    $id = ins('att_leave_request', array('request_id' => nseq(), 'staff_id' => (string)$P1, 'staff_img' => '', 'leave_for' => count($dates) > 1 ? 'moreone' : 'lessone', 'from_date' => $dates[0], 'to_date' => end($dates), 'l_session' => 'fullday', 'leave_type' => $type, 'status' => $status, 'del' => 1));
    $more = array();
    foreach ($dates as $d) $more[] = ins('att_leave_request_more', array('request_id' => $id, 'staff_id' => (string)$P1, 'req_date' => $d, 'r_session' => 'fullday', 'r_att' => $type, 'm_att' => $type, 'off_days' => $type === 'OFF' ? '1' : '0', 'lop_days' => '0', 'cl_days' => $type === 'CL' ? '1' : '0', 'od_days' => $type === 'OD' ? '1' : '0', 'status' => $status, 'del' => 1));
    return array('kind' => 'leave', 'id' => $id, 'more' => $more, 'type' => $type, 'pfx' => 'LR');
}
function cp_mkperm($date, $status)
{
    global $P1;
    $id = ins('att_permission_request', array('request_id' => nseq(), 'staff_id' => (string)$P1, 'from_date' => "$date 10:00:00", 'to_date' => "$date 11:00:00", 'p_type' => 'Personal', 'status' => $status, 'del' => 1));
    return array('kind' => 'permission', 'id' => $id, 'more' => array(), 'type' => 'PE', 'pfx' => 'LR');
}
$PAGE =array('defaulter' => 'staff_defaulter_approve.php', 'leave' => 'staff_leave_approve.php', 'permission' => 'staff_permission_approve.php');
$TBL = array('defaulter' => array('att_defaulter', 'att_defaulter_more'), 'leave' => array('att_leave_request', 'att_leave_request_more'), 'permission' => array('att_permission_request', null));
function cp_post($r, $status)
{
    $p = array('update' => 'Confirm', 'att_status' => (string)$status, 'l_comments' => 'closed test', 'rid' => (string)$r['id'], 'form_reset' => uniq());
    if ($r['kind'] === 'permission') return $p;
    $p['ref_id'] = array_map('strval', $r['more']);
    foreach ($r['more'] as $i => $m) { $p['att_m_' . $i] = $r['type']; if ($r['kind'] === 'defaulter') $p['att_e_' . $i] = $r['type']; else $p['ref_day_' . $i] = '1'; }
    return $p;
}
function cp_state($r) { global $TBL; list($h, $m) = $TBL[$r['kind']]; return json_encode(array(rowsOf("SELECT status, comments FROM $h WHERE id=" . (int)$r['id']), $m ? rowsOf("SELECT status, m_att FROM $m WHERE request_id=" . (int)$r['id'] . " ORDER BY id") : array())); }
function cp_st($r) { global $TBL; return (string)one("SELECT status FROM {$TBL[$r['kind']][0]} WHERE id=" . (int)$r['id']); }
// refusals logged as Blocked: the admin pages write log_tb, the staff portal staff_log_tb, the hostel portal att_log_tb (each portal's insert_log())
function cp_blocked($code, $tb = 'log_tb') { return (int)one("SELECT COUNT(*) FROM $tb WHERE log_operation='Blocked' AND log_status='Locked' AND log_description LIKE '%$code%'"); }
$R = array('pre CL' => cp_mkleave(array('2026-09-10'), 'CL', 0), 'pre OD' => cp_mkleave(array('2026-09-12'), 'OD', 0), 'post OFF' => cp_mkdef(array('2026-09-11'), 'OFF', 0), 'post OD' => cp_mkdef(array('2026-09-14'), 'OD', 0), 'permission' => cp_mkperm('2026-09-16', 0));
$APPROVED = cp_mkdef(array('2026-09-17'), 'CL', 1); $REJECTED = cp_mkdef(array('2026-09-18'), 'LOP', 2);
$SPAN = cp_mkdef(array('2026-09-23', '2026-09-24', '2026-09-25', '2026-09-26'), 'LOP', 0);
$OPEN = array('post LOP' => cp_mkdef(array('2026-10-06'), 'LOP', 0), 'pre CL' => cp_mkleave(array('2026-10-07'), 'CL', 0), 'permission' => cp_mkperm('2026-10-08', 0));
$all_closed = array_merge($R, array('approved' => $APPROVED, 'rejected' => $REJECTED, 'spanning' => $SPAN));
$S0 = array(); foreach ($all_closed as $k => $r) $S0[$k] = cp_state($r);

// display-only: rendering the lists (with their "Period Closed" indicators) must not change any request, attendance, payroll or leave / OFF balance figure
function cp_data()
{
    global $P1, $C1;
    $lpt = getLPTime('27'); $o = array();
    foreach (array('att_leave_request', 'att_leave_request_more', 'att_defaulter', 'att_defaulter_more', 'att_permission_request', 'att_leave_task', 'staff_payroll_tb') as $t) $o[$t] = rowsOf("SELECT * FROM $t WHERE staff_id='$P1' ORDER BY id");
    $o['payroll_log'] = rowsOf("SELECT * FROM staff_payroll_log ORDER BY id");
    foreach (array('2026-09-10', '2026-09-11', '2026-09-14', '2026-09-17', '2026-09-18', '2026-10-06') as $d) foreach (array(0, 1) as $rt) { $a = modifiedAttendance($P1, $C1, $d, $lpt, getAttendance($P1, $C1, $d, $lpt), $rt); $o["att $d $rt"] = $a['m'] . '/' . $a['e']; }
    $o['balance'] = getAvailableLeave($P1, '2026-10-20', $lpt);
    return md5(json_encode($o));
}
$DATA0 = cp_data();
// 2a. lists: still listed, "Period Closed" on closed-month requests only, every status choice but the current one disabled in their form
function cp_req_no($r) { global $TBL; return (string)one("SELECT request_id FROM {$TBL[$r['kind']][0]} WHERE id=" . (int)$r['id']); }
function cp_row($html, $r) { $no = preg_quote(cp_req_no($r), '#'); return preg_match('#<tr\s*>\s*<td height="35">' . $r['pfx'] . $no . '(.*?)</tr>#s', $html, $m) ? $m[0] : null; }
function cp_form($html, $r) {   // the hidden approval form of that request (htmlentities-encoded in a textarea)
    preg_match_all('#<textarea id="approve_count_\d+" style="display:none;">(.*?)</textarea>#s', $html, $m);
    foreach ($m[1] as $enc) { $f = html_entity_decode($enc, ENT_QUOTES); if (preg_match('#(DR|PR|LR)' . preg_quote(cp_req_no($r), '#') . '\b#', $f)) return $f; }
    return null;
}
function cp_choice_disabled($form, $n) { return (bool)preg_match('#id="att_status' . $n . '" value="' . ($n - 1) . '"[^>]*disabled#', (string)$form); }   // 1 Pending, 2 Approved, 3 Rejected
function cp_disabled($form) { return cp_choice_disabled($form, 2) && cp_choice_disabled($form, 3) && !cp_choice_disabled($form, 1); }   // a pending request: only Pending (current) usable
function cp_none_disabled($form) { return $form !== null && !cp_choice_disabled($form, 1) && !cp_choice_disabled($form, 2) && !cp_choice_disabled($form, 3); }
foreach (array('defaulter' => array('post OFF', 'post OD', 'spanning'), 'leave' => array('pre CL', 'pre OD'), 'permission' => array('permission')) as $kind => $keys) {
    $h = run_page($PAGE[$kind], $S_GLOBAL, null, array('a_status' => '0'));
    foreach ($keys as $k) {
        $r = $all_closed[$k]; $row = cp_row($h, $r); $form = cp_form($h, $r);
        t("2a {$PAGE[$kind]}: the pending $k request (closed month) is listed, marked Period Closed, Approved and Rejected disabled with the reason", $row !== null && strpos($row, 'Period Closed</span>') !== false && cp_disabled($form) && strpos((string)$form, 'Period Closed.</strong>') !== false, array('row' => $row !== null, 'badge' => $row !== null && strpos($row, 'Period Closed') !== false, 'disabled' => cp_disabled($form)));
    }
    $ok = $kind === 'defaulter' ? $OPEN['post LOP'] : ($kind === 'leave' ? $OPEN['pre CL'] : $OPEN['permission']);
    $row = cp_row($h, $ok); $form = cp_form($h, $ok);
    t("2a {$PAGE[$kind]}: an open-month request is listed without the indicator, every status choice usable", $row !== null && strpos($row, 'Period Closed') === false && cp_none_disabled($form), array($row !== null, $form !== null));
}
$h = run_page('staff_defaulter_approve.php', $S_GLOBAL, null, array('a_status' => '1')); $form = cp_form($h, $APPROVED);
t('2a an APPROVED closed-month request: listed, marked Period Closed, Pending and Rejected disabled (Approved, its current status, stays shown)',
  ($row = cp_row($h, $APPROVED)) !== null && strpos($row, 'Period Closed</span>') !== false && cp_choice_disabled($form, 1) && cp_choice_disabled($form, 3) && !cp_choice_disabled($form, 2), $form !== null);
foreach (array('staff/staff_defaulter_approve.php' => 'post OD', 'staff/staff_leave_approve.php' => 'pre CL') as $pg => $k) {
    $h = run_page($pg, staff_session($P2, $C2), null, array('a_status' => '0'));
    $row = cp_row($h, $R[$k]);
    t("2a $pg (staff-portal approver): the closed-month request is listed and marked Period Closed", $row !== null && strpos($row, 'Period Closed') !== false && cp_disabled(cp_form($h, $R[$k])), $row !== null);
}

t('2a the lists are display-only: rendering them (admin and staff portal) changed no request, attendance, payroll or leave / OFF balance figure', cp_data() === $DATA0);
// 2b. approve attempts (direct POSTs: the UI disables the choice, the server must refuse it anyway)
foreach ($R as $k => $r) {
    $b = cp_blocked('payroll_closed');
    $h = run_page($PAGE[$r['kind']], $S_GLOBAL, cp_post($r, 1));
    t("2b admin APPROVE of the pending $k request (closed month, attendance NOT locked): refused \"Period closed\", nothing written, logged as Blocked",
      strpos($h, 'Period closed.') !== false && cp_state($r) === $S0[$k] && cp_blocked('payroll_closed') === $b + 1, array(cp_st($r), cp_blocked('payroll_closed') - $b));
}
$h = run_page('staff_defaulter_approve.php', $S_GLOBAL, cp_post($SPAN, 1));
t('2b APPROVE of a request spanning the closed and the open month: refused as a whole', strpos($h, $ALERT) !== false && cp_state($SPAN) === $S0['spanning']);
$h = run_page('staff_defaulter_approve.php', $S_GLOBAL, cp_post($APPROVED, 1));
t('2b re-approving an already APPROVED request of the closed month: refused, unchanged', strpos($h, $ALERT) !== false && cp_state($APPROVED) === $S0['approved']);
$h = run_page('staff_defaulter_approve.php', $S_GLOBAL, cp_post($REJECTED, 1));
t('2b approving a REJECTED request of the closed month: refused, stays rejected', strpos($h, $ALERT) !== false && cp_state($REJECTED) === $S0['rejected']);
foreach (array('staff/staff_defaulter_approve.php' => 'post OD', 'staff/staff_leave_approve.php' => 'pre CL', 'staff/staff_leave_approve_v1.php' => 'pre OD', 'staff/staff_leave_approve_v2.php' => 'pre OD', 'staff/staff_leave_request.php' => 'pre CL') as $pg => $k) {
    $h = run_page($pg, staff_session($P2, $C2), cp_post($R[$k], 1));
    t("2b $pg: APPROVE of the closed-month $k request is refused, unchanged", strpos($h, $ALERT) !== false && cp_state($R[$k]) === $S0[$k], cp_st($R[$k]));
}
$h = cp_app('staff_defaulter_approve.php', array(), cp_post($R['post OFF'], 1));
t('2b an approval POST without a session writes nothing', cp_state($R['post OFF']) === $S0['post OFF']);
// 2c. every other status change of a closed-month request is refused as well: reject, save as pending, un-approve, reopen a rejected one
$changes = array(
    array('staff_leave_approve.php', 'pre CL', 2, 'REJECTING the pending'), array('staff_defaulter_approve.php', 'post OFF', 2, 'REJECTING the pending'),
    array('staff_permission_approve.php', 'permission', 2, 'REJECTING the pending'), array('staff_defaulter_approve.php', 'post OD', 0, 'saving as PENDING (comments only) the pending'),
    array('staff_defaulter_approve.php', 'approved', 0, 'UN-APPROVING (back to pending) the approved'), array('staff_defaulter_approve.php', 'approved', 2, 'UN-APPROVING (to rejected) the approved'),
    array('staff_defaulter_approve.php', 'rejected', 0, 'reopening (back to pending) the rejected'), array('staff_defaulter_approve.php', 'spanning', 2, 'REJECTING the closed + open month'),
);
foreach ($changes as $c) {
    list($pg, $k, $st, $what) = $c; $b = cp_blocked('payroll_closed');
    $h = run_page($pg, $S_GLOBAL, cp_post($all_closed[$k], $st));
    t("2c admin $what $k request (closed month, NOT locked): refused \"Period closed\", nothing written, logged as Blocked", strpos($h, $ALERT) !== false && cp_state($all_closed[$k]) === $S0[$k] && cp_blocked('payroll_closed') === $b + 1, array(cp_st($all_closed[$k]), cp_blocked('payroll_closed') - $b));
}
foreach (array(array('staff/staff_defaulter_approve.php', 'post OD', 2), array('staff/staff_leave_approve.php', 'pre CL', 2), array('staff/staff_leave_approve_v1.php', 'pre OD', 2), array('staff/staff_leave_approve_v2.php', 'pre OD', 0), array('staff/staff_leave_request.php', 'pre CL', 0)) as $c) {
    list($pg, $k, $st) = $c;
    $h = run_page($pg, staff_session($P2, $C2), cp_post($R[$k], $st));
    t("2c $pg: " . ($st === 2 ? 'REJECTING' : 'saving as PENDING') . " the closed-month $k request is refused, unchanged", strpos($h, $ALERT) !== false && cp_state($R[$k]) === $S0[$k], cp_st($R[$k]));
}
// 2d. the Leave & Permission Lock still works as before and is reported first
set_lock($CM, true);
$h = run_page('staff_defaulter_approve.php', $S_GLOBAL, cp_post($R['post OD'], 2));
t('2d attendance-locked AND closed month: even rejecting is refused, with the lock message ("is locked")', strpos($h, 'is locked') !== false && cp_st($R['post OD']) === '0', cp_st($R['post OD']));
$h = run_page('staff_defaulter_approve.php', $S_GLOBAL, cp_post($R['post OFF'], 1));
t('2d ... and approving is refused with the lock message as well', strpos($h, 'is locked') !== false && cp_state($R['post OFF']) === $S0['post OFF']);
set_lock($CM, false);
// 2e. open-month requests are approved normally
foreach ($OPEN as $k => $r) {
    $h = run_page($PAGE[$r['kind']], $S_GLOBAL, cp_post($r, 1));
    t("2e admin APPROVE of the $k request in the open month works (status 1)", cp_st($r) === '1' && strpos($h, $ALERT) === false, cp_st($r));
}
$h = run_page($PAGE['defaulter'], $S_GLOBAL, cp_post($OPEN['post LOP'], 0));
t('2e UN-APPROVING (back to pending) the approved open-month post LOP request works (status 0)', cp_st($OPEN['post LOP']) === '0' && strpos($h, $ALERT) === false, cp_st($OPEN['post LOP']));
$h = run_page($PAGE['leave'], $S_GLOBAL, cp_post($OPEN['pre CL'], 2));
t('2e REJECTING the approved open-month pre CL request works (status 2)', cp_st($OPEN['pre CL']) === '2' && strpos($h, $ALERT) === false, cp_st($OPEN['pre CL']));
// a direct POST cannot reach a closed-month request through an open-month one: the day rows it posts must belong to the request that was checked
foreach (array('staff_defaulter_approve.php' => $S_GLOBAL, 'staff/staff_defaulter_approve.php' => staff_session($P2, $C2)) as $pg => $sess) {
    $p = cp_post($OPEN['post LOP'], 0); $p['ref_id'] = array((string)$R['post OFF']['more'][0]); $p['att_m_0'] = 'CL'; $p['att_e_0'] = 'CL';
    run_page($pg, $sess, $p);
    t("2e $pg: an open-month request posted with a CLOSED-month request's day row id cannot change that day row", cp_state($R['post OFF']) === $S0['post OFF'], cp_state($R['post OFF']));
}
// 2f. nothing about the closed month changed
$diff = array(); foreach ($all_closed as $k => $r) if (cp_state($r) !== $S0[$k]) $diff[] = $k;
t('2f every closed-month request is exactly as it was after all the attempts (pending ones still pending, kept for review)', !$diff, $diff);
t('2f the stored payroll snapshot of the closed month is unchanged', $payrow() === $PAYROW0);

// 2g. cancellation (staff portal and hostel portal): a request in a closed month cannot be cancelled; one in an open month still can
snapshot('admin_staff_authentication_tb', "staff_id='$P1'");
$maxAttLog = (int)one("SELECT COALESCE(MAX(id),0) FROM att_log_tb");
register_shutdown_function(function () use ($maxAttLog) { q("DELETE FROM att_log_tb WHERE id>$maxAttLog"); });   // the hostel portal's audit rows (the fixture cleans log_tb / staff_log_tb)
foreach (rowsOf("SELECT id FROM basic_st_admin_menu_ui_tb WHERE menu_enable=1 AND sub_menu_link='cancel_request.php'") as $m) ins('admin_staff_authentication_tb', array('staff_id' => (string)$P1, 'menu_id' => $m['id'], 'authentication' => 1, 'del' => 1));
$CX = array('leave' => cp_mkleave(array($dFX), 'CL', 0), 'permission' => cp_mkperm($dFX, 0));
$CO = array('leave' => cp_mkleave(array($dFO), 'CL', 0), 'permission' => cp_mkperm(date('Y-m-11', strtotime($FO)), 0));
$CS0 = array(); foreach ($CX as $k => $r) $CS0[$k] = cp_state($r);
$cancel = function ($pg, $sess, $r) { return run_page($pg, $sess, $r['kind'] === 'leave' ? array('ldelete' => 'Confirm', 'lconfirm' => (string)$r['id']) : array('pdelete' => 'Confirm', 'pconfirm' => (string)$r['id'])); };
$crow = function ($html, $r) { $pfx = $r['kind'] === 'leave' ? 'LR' : 'PR'; return preg_match('#<tr>\s*<td height="35"><strong>' . $pfx . preg_quote(cp_req_no($r), '#') . '\b.*?</tr>#s', $html, $m) ? $m[0] : null; };
$SS = staff_session($P1, $C1); $SH = array('myusername_login' => $C1, 'current_staffid' => (string)$P1, 'current_session' => '1', 'myusername_session_id' => '1');   // as a hostel login sets it (its audit insert needs the session id)
$DATA1 = cp_data();
$h = run_page('staff/cancel_request.php', $SS);
t('2g the cancel list is display-only: rendering it changed no request, attendance, payroll or leave / OFF balance figure', cp_data() === $DATA1);
foreach ($CX as $k => $r) { $row = $crow($h, $r);
    t("2g staff/cancel_request.php lists the closed-month $k request, marked Period Closed, its Cancel button disabled", $row !== null && strpos($row, 'Period Closed</span>') !== false && strpos($row, 'btn-secondary" disabled') !== false && strpos($row, 'data-bs-target') === false, $row !== null); }
$row = $crow($h, $CO['leave']);
t('2g ... an open-month request is listed with its normal Cancel button', $row !== null && strpos($row, 'Period Closed') === false && strpos($row, 'data-bs-target="#myModal2"') !== false, $row !== null);
foreach (array('staff/cancel_request.php' => array($SS, 'staff_log_tb'), 'hostel/cancel_request.php' => array($SH, 'att_log_tb')) as $pg => $x) foreach ($CX as $k => $r) {
    list($sess, $ltb) = $x; $b = cp_blocked('payroll_closed', $ltb); $h = $cancel($pg, $sess, $r);
    t("2g $pg: cancelling the closed-month $k request is refused \"Period closed\", nothing written, logged as Blocked ($ltb)", strpos($h, $ALERT) !== false && cp_state($r) === $CS0[$k] && cp_blocked('payroll_closed', $ltb) === $b + 1, array(cp_st($r), cp_blocked('payroll_closed', $ltb) - $b, strpos($h, $ALERT) !== false));
}
$cancel('staff/cancel_request.php', $SS, $CO['leave']);
t('2g staff/cancel_request.php: an open-month Pre-Leave is still cancelled (status 3)', cp_st($CO['leave']) === '3', cp_st($CO['leave']));
$cancel('hostel/cancel_request.php', $SH, $CO['permission']);
t('2g hostel/cancel_request.php: an open-month Permission is still cancelled (status 3)', cp_st($CO['permission']) === '3', cp_st($CO['permission']));

/* ================= 3. payroll generation ================= */
$gen = function ($flag, $mo) use ($P1) { return page('generate_payroll_more.php', $flag == 1 ? array('flag' => 1, 's_staff' => $P1, 'pmonth' => strtotime($mo), 'id' => 0) : array('flag' => 2, 's_cate' => '255', 'pmonth' => strtotime($mo))); };
$catlog = function ($mo) { return md5(json_encode(rowsOf("SELECT id, generated_by, generated_on, updated_dt FROM staff_payroll_log WHERE del=1 AND payroll_month='$mo' AND payroll_type<>'Salary' ORDER BY id"))); };
$nGen = (int)one("SELECT COUNT(*) FROM log_tb WHERE log_operation='Generate' AND log_status='Closed'");
$c0 = $catlog($CM);
$o = $gen(1, $CM);
t('3 generator flag=1 for the CLOSED month (a direct call, bypassing the page that hides it): refused, the snapshot is unchanged', strpos($o, 'payroll_closed') !== false && strpos($o, 'Not generated') !== false && $payrow() === $PAYROW0, substr($o, 0, 160));
$o2 = $gen(2, $CM);
t('3 generator flag=2 for the closed month: refused, the generation stamps on staff_payroll_log are unchanged', strpos($o2, 'payroll_closed') !== false && $catlog($CM) === $c0, substr($o2, 0, 120));
t('3 both refusals are in the audit log (Generate / Closed)', (int)one("SELECT COUNT(*) FROM log_tb WHERE log_operation='Generate' AND log_status='Closed'") === $nGen + 2);
$o = page('generate_payroll_more.php', array('flag' => 1, 's_staff' => $P1, 'pmonth' => strtotime($OM), 'id' => 0));
t('3 generator flag=1 for an OPEN month still generates (a report row is returned, nothing refused)', strpos($o, 'payroll_closed') === false && strpos($o, '<tr>') !== false && (int)one("SELECT COUNT(*) FROM staff_payroll_tb WHERE del=1 AND staff_id='$P1' AND payroll_month='$OM'") === 1, substr($o, 0, 120));
$h = $close($CM, false);
t('3 reopening the month through Payroll Close (the authorised workflow) clears Completed', one("SELECT payroll_complete FROM staff_payroll_log WHERE id={$LOG[$CM]}") == '0', strip_tags(substr($h, 0, 120)));
$before = one("SELECT CONCAT(a_present,'/',a_absent,'/',a_leave) FROM staff_payroll_tb WHERE del=1 AND staff_id='$P1' AND payroll_month='$CM'");
$o = $gen(1, $CM);
t('3 after reopening the month generates again (the snapshot is recalculated from the live attendance)', strpos($o, 'payroll_closed') === false && strpos($o, '<tr>') !== false, array('before' => $before, 'after' => one("SELECT CONCAT(a_present,'/',a_absent,'/',a_leave) FROM staff_payroll_tb WHERE del=1 AND staff_id='$P1' AND payroll_month='$CM'")));
$close($CM, true);
$PAYROW1 = $payrow();
$o = $gen(1, $CM);
t('3 closed again: refused again, snapshot unchanged', strpos($o, 'payroll_closed') !== false && $payrow() === $PAYROW1);
$o = cp_app('generate_payroll_more.php', array(), array('flag' => 1, 's_staff' => $P1, 'pmonth' => strtotime($OM), 'id' => 0), true);
t('3 the generator without a session does nothing (login check unchanged)', strpos((string)$o, '<tr>') === false);

// 3b. who may generate: the Generate Payroll right (the same live rule as the generate_payroll.php page; Global always)
$GP_MENU = (int)one("SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link='generate_payroll.php' AND del=1 AND menu_enable=1 ORDER BY id LIMIT 1");
$G_RIGHT = (string)one("SELECT user_id FROM authentication_tb WHERE menu_id=$GP_MENU AND authentication=1 AND del=1 ORDER BY user_id LIMIT 1");
$G_ZERO = (string)one("SELECT a.user_id FROM authentication_tb a WHERE a.menu_id=$GP_MENU AND a.del=1 AND a.authentication=0 AND NOT EXISTS (SELECT 1 FROM authentication_tb b WHERE b.menu_id=$GP_MENU AND b.user_id=a.user_id AND b.del=1 AND b.authentication=1) ORDER BY a.user_id LIMIT 1");
if ($GP_MENU < 1 || $G_RIGHT === '' || $G_ZERO === '') t('3b fixture: the Generate Payroll menu row and users with and without the right exist', false, array($GP_MENU, $G_RIGHT, $G_ZERO));
else {
    $snapOpen = function () use ($P1, $OM) { return md5(json_encode(rowsOf("SELECT * FROM staff_payroll_tb WHERE staff_id='$P1' AND payroll_month='$OM' ORDER BY id"))); };
    $nDen = (int)one("SELECT COUNT(*) FROM log_tb WHERE log_operation='Generate' AND log_status='Denied'");
    $o0 = $snapOpen(); $c0 = $catlog($OM);
    $args1 = array('flag' => 1, 's_staff' => $P1, 'pmonth' => strtotime($OM), 'id' => 0);
    $o = cp_app('generate_payroll_more.php', admin_session($G_ZERO, 'gen-noright'), $args1, true);
    t('3b a user WITHOUT the Generate Payroll right (explicit 0): generator flag=1 refused (not_authorized), nothing calculated or written', strpos($o, 'not_authorized') !== false && strpos($o, 'Generate Payroll permission') !== false && $snapOpen() === $o0, substr($o, 0, 160));
    $o = cp_app('generate_payroll_more.php', admin_session($G_ZERO, 'gen-noright'), array('flag' => 2, 's_cate' => '255', 'pmonth' => strtotime($OM)), true);
    t('3b ... flag=2 refused as well, the generation stamps on staff_payroll_log unchanged', strpos($o, 'not_authorized') !== false && $catlog($OM) === $c0, substr($o, 0, 120));
    $o = cp_app('generate_payroll_more.php', admin_session(999999, 'gen-norow'), $args1, true);
    t('3b a user with no right row at all: refused, nothing written', strpos($o, 'not_authorized') !== false && $snapOpen() === $o0, substr($o, 0, 120));
    t('3b the three refusals are in the audit log (Generate / Denied)', (int)one("SELECT COUNT(*) FROM log_tb WHERE log_operation='Generate' AND log_status='Denied'") === $nDen + 3);
    $o = cp_app('generate_payroll_more.php', admin_session($G_RIGHT, 'gen-right'), $args1, true);
    t('3b a user WITH the Generate Payroll right generates an open month', strpos($o, 'not_authorized') === false && strpos($o, 'payroll_closed') === false && strpos($o, '<tr>') !== false, substr($o, 0, 120));
    $o = cp_app('generate_payroll_more.php', admin_session($G_RIGHT, 'gen-right'), array('flag' => 1, 's_staff' => $P1, 'pmonth' => strtotime($CM), 'id' => 0), true);
    t('3b ... and is still refused for the closed month (payroll_closed), the snapshot unchanged', strpos($o, 'payroll_closed') !== false && $payrow() === $PAYROW1, substr($o, 0, 120));
    $hp = cp_app('generate_payroll.php', admin_session($G_ZERO, 'gen-noright'), array(), true);
    $hr = cp_app('generate_payroll.php', admin_session($G_RIGHT, 'gen-right'), array(), true);
    t('3b the generate_payroll.php page itself is gated: without the right it renders nothing, with it the page renders', strpos($hp, 'generatePayroll') === false && strpos($hr, 'generatePayroll') !== false, array(strlen($hp), strlen($hr)));
}

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);

/* a page of this checkout with an explicit session (empty = not signed in); $get=true sends the parameters as GET */
function cp_app($script, $session, $params, $get = false)
{
    return app_run($script, array('sid' => 'cpt' . bin2hex(random_bytes(8)), 'session' => $session, ($get ? 'get' : 'post') => $params));
}
