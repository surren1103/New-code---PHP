<?PHP
/*
 * Regression test: pending / approved / rejected OFF requests - calendars, payroll, OFF balance, approval validation.
 *
 * Fix 1 (staff_attendance.php modifiedAttendance(), staff-facing views): a PENDING OFF request (Pre-Leave or Post-Leave) no longer turns the day
 * into an OFF day (H) - the same rule as the existing pending-OD one. Only an APPROVED OFF shows H; a REJECTED one is ignored (as before).
 * Display only: payroll, the Staff Attendance Report and the OFF balance read approved requests / their own rules and are unchanged.
 * Fix 2 (leave_off_lib.php cis_off_approval_precheck()): saving a request as PENDING with more OFF days than the balance is refused, as approving
 * it already was (a pending OFF day uses the balance). Rejecting is not checked.
 *
 * Fixture (one policy-27 staff member, see _off_fixture.php; everything restored at the end): a Mon-Sat 09:00-17:00 schedule; a calendar for
 * 26 Sep - 25 Oct 2026 with Sundays and Mon 19 Oct as holidays; a holiday roster making Tue 20 Oct a roster OFF day (Wed 21 Oct rostered);
 * 8 OFF earned by a roster ending 3 Sep; punches on every working day except the test days (single-day absences, so no absence runs join):
 *   Wed 07 Post-Leave CL pending  | Fri 09 Post-Leave OD pending   | Mon 12 Post-Leave OFF pending | Wed 14 Post-Leave OFF approved
 *   Fri 16 Post-Leave OFF rejected| Mon 19 public holiday + Post-Leave OFF pending | Tue 20 roster OFF day + Post-Leave OFF pending
 *   Fri 23 Pre-Leave OFF pending
 * Optional: PENDING_OFF_REF_ROOT=<a checkout of the code before the fix> also compares payroll, the report, the OFF balance and both calendars with it.
 * DISPOSABLE database only (the harness refuses any name not ending in _test). Run:   php regression/payroll/pending_off_request_test.php
 */
require __DIR__ . '/_off_fixture.php';
$REF = rtrim((string)getenv('PENDING_OFF_REF_ROOT'), '/\\');
if ($REF !== '' && (!is_file("$REF/regression/payroll/_app_child.php") || !is_file("$REF/staff_attendance.php"))) { fwrite(STDERR, "PENDING_OFF_REF_ROOT is not a code checkout\n"); exit(2); }
if (table_exists('att_period_lock') && (int)one("SELECT COUNT(*) FROM att_period_lock WHERE is_locked=1 AND lock_month BETWEEN '2026-09-01' AND '2026-11-01'") > 0) { fwrite(STDERR, "a Leave & Permission Lock is set for Sep-Nov 2026 in this database; the approval checks cannot run\n"); exit(2); }
if ((string)one("SELECT joined_date FROM staff_profile_tb WHERE id=$P1") > '2026-09-26') { fwrite(STDERR, "fixture staff joined after the period start\n"); exit(2); }

$BIO = '99' . (string)mt_rand(100000, 999999); $PT = 'punchtimedetails_20263';
$F = '2026-09-26'; $T = '2026-10-25';
snapshot($PT, "tktno='$BIO'");
snapshot('staff_payroll_tb', "staff_id='$P1' AND payroll_month='2026-10-01'");
$GLOBALS['seq'] = 951000;
function nseq() { return ++$GLOBALS['seq']; }

/* ---- fixture data */
q("UPDATE staff_profile_tb SET staff_bio_id='$BIO' WHERE id=$P1");
q("UPDATE basic_setup_payroll_tb SET allow_off=10, inc_off_holiday=1 WHERE id=27");
foreach (array('att_leave_request_more', 'att_leave_request', 'att_defaulter_more', 'att_defaulter', 'att_permission_request', 'staff_att_working') as $t) q("DELETE FROM $t WHERE staff_id='$P1'");
q("DELETE FROM staff_att_time WHERE staff_id='$P1'");
foreach (array('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday') as $dn) ins('staff_att_time', array('staff_id' => (string)$P1, 'att_group' => 990001, 'from_date' => '2026-01-01', 'to_date' => '2030-12-31', 'days' => $dn, 'from_time' => '09:00:00', 'to_time' => '17:00:00', 'del' => 1));
q("DELETE FROM calendar_tb WHERE academic_date BETWEEN '$F' AND '$T'");
for ($m = strtotime($F); $m <= strtotime($T); $m = strtotime('+1 day', $m)) {
    $d = date('Y-m-d', $m);
    if ($d === '2026-10-19') ins('calendar_tb', array('academic_date' => $d, 'academic_events' => 'Holiday-Govt', 'comments' => 'Test Public Holiday', 'academic_category' => '', 'del' => 1));
    else if (date('w', $m) == 0) ins('calendar_tb', array('academic_date' => $d, 'academic_events' => 'Holiday-Weekly', 'comments' => 'Sunday', 'academic_category' => '', 'del' => 1));
    else ins('calendar_tb', array('academic_date' => $d, 'academic_events' => 'Working', 'comments' => '', 'academic_category' => '', 'del' => 1));
}
foreach (array('staff_att_comp', 'staff_calendar_tb') as $t) q("DELETE FROM $t WHERE staff_id='$P1'");
q("DELETE FROM staff_att_transport_tb WHERE attendance_date BETWEEN '$F' AND '$T'");
q("DELETE FROM staff_att_override"); q("DELETE FROM staff_att_override_config");
if (table_exists('staff_special_day_override')) q("DELETE FROM staff_special_day_override");
q("DELETE FROM staff_hroster"); q("DELETE FROM staff_hroster_config");
$rc = ins('staff_hroster_config', array('from_date' => '2026-10-20', 'to_date' => '2026-10-21', 'del' => 1));    // roster: Wed 21 rostered, Tue 20 a roster OFF day
ins('staff_hroster', array('ref_id' => $rc, 'category' => 255, 'staff_id' => (string)$P1, 'att_group' => 1, 'from_date' => '2026-10-20', 'to_date' => '2026-10-21', 'days' => 'wednesday', 'from_time' => '09:00:00', 'to_time' => '17:00:00', 'total_working' => 0, 'off_cal' => 0, 'del' => 1));
$rc2 = ins('staff_hroster_config', array('from_date' => '2026-09-01', 'to_date' => '2026-09-03', 'del' => 1));  // earns 8 OFF, usable from 3 Sep
ins('staff_hroster', array('ref_id' => $rc2, 'category' => 255, 'staff_id' => (string)$P1, 'att_group' => 1, 'from_date' => '2026-09-01', 'to_date' => '2026-09-03', 'days' => 'tuesday', 'from_time' => '09:00:00', 'to_time' => '17:00:00', 'total_working' => 8, 'off_cal' => 1, 'del' => 1));
$ABSENT = array('2026-10-07', '2026-10-09', '2026-10-12', '2026-10-14', '2026-10-16', '2026-10-23');
q("DELETE FROM $PT WHERE tktno='$BIO'");
for ($m = strtotime($F); $m <= strtotime($T); $m = strtotime('+1 day', $m)) {
    $d = date('Y-m-d', $m);
    if (date('w', $m) == 0 || in_array($d, array('2026-10-19', '2026-10-20'), true) || in_array($d, $ABSENT, true)) continue;
    foreach (array('08:55:00', '17:05:00') as $k => $tm) q("INSERT INTO $PT (ptid, tktno, hhmm, tmmm, hh_mm, flag, p_date, sno, in_out) VALUES ('" . nseq() . "', '$BIO', '', 'regression-test', '', '19', '$d $tm', 0, '')");
}
function mkdef($date, $type, $status, $dates = null)
{
    global $P1;
    $dates = $dates ?: array($date);
    $stype = array('OFF' => 'OFF', 'CL' => 'Personal', 'OD' => 'OD : Others', 'LOP' => 'Personal');
    $id = ins('att_defaulter', array('request_id' => nseq(), 'staff_id' => (string)$P1, 'staff_img' => '', 'leave_auth' => 'Others', 'leave_type' => 'a', 'leave_stype' => $stype[$type], 'leave_for' => count($dates) > 1 ? 'moreone' : 'lessone', 'from_date' => $dates[0], 'to_date' => end($dates), 'f_session' => 'FN', 't_session' => 'AN', 'status' => $status, 'del' => 1));
    $more = array();
    foreach ($dates as $d) $more[] = ins('att_defaulter_more', array('request_id' => $id, 'staff_id' => (string)$P1, 'req_date' => $d, 'r_session' => 'fullday', 'a_matt' => $type, 'a_eatt' => $type, 'm_att' => $type, 'e_att' => $type,
        'cl_days' => $type === 'CL' ? '1' : '0', 'el_days' => '0', 'od_days' => $type === 'OD' ? '1' : '0', 'lop_days' => $type === 'LOP' ? '1' : '0', 'off_days' => $type === 'OFF' ? '1' : '0', 'h_days' => '0', 'status' => $status, 'del' => 1));
    return array($id, $more);
}
function mkleave($dates, $type, $status)
{
    global $P1;
    $id = ins('att_leave_request', array('request_id' => nseq(), 'staff_id' => (string)$P1, 'staff_img' => '', 'leave_for' => count($dates) > 1 ? 'moreone' : 'lessone', 'from_date' => $dates[0], 'to_date' => end($dates), 'l_session' => 'fullday', 'leave_type' => $type, 'status' => $status, 'del' => 1));
    $more = array();
    foreach ($dates as $d) $more[] = ins('att_leave_request_more', array('request_id' => $id, 'staff_id' => (string)$P1, 'req_date' => $d, 'r_session' => 'fullday', 'r_att' => $type, 'm_att' => $type, 'off_days' => $type === 'OFF' ? '1' : '0', 'lop_days' => $type === 'LOP' ? '1' : '0', 'cl_days' => '0', 'od_days' => '0', 'status' => $status, 'del' => 1));
    return array($id, $more);
}
$REQ = array();
$REQ['07'] = mkdef('2026-10-07', 'CL', 0);
$REQ['09'] = mkdef('2026-10-09', 'OD', 0);
$REQ['12'] = mkdef('2026-10-12', 'OFF', 0);
$REQ['14'] = mkdef('2026-10-14', 'OFF', 1);
$REQ['16'] = mkdef('2026-10-16', 'OFF', 2);
$REQ['19'] = mkdef('2026-10-19', 'OFF', 0);
$REQ['20'] = mkdef('2026-10-20', 'OFF', 0);
$REQ['23'] = mkleave(array('2026-10-23'), 'OFF', 0);
$before_requests = md5(json_encode(array(rowsOf("SELECT id, status, m_att, e_att, off_days FROM att_defaulter_more WHERE staff_id='$P1' ORDER BY id"), rowsOf("SELECT id, status FROM att_defaulter WHERE staff_id='$P1' ORDER BY id"), rowsOf("SELECT id, status, m_att, off_days FROM att_leave_request_more WHERE staff_id='$P1' ORDER BY id"))));

/* ---- helpers: pages of this checkout and (optionally) of the reference checkout */
function child_out($root, $file, $args) { $p = proc_open(array_merge(array(PHP_BINARY, "$root/regression/payroll/$file"), $args), array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes, $root); $o = stream_get_contents($pipes[1]); stream_get_contents($pipes[2]); proc_close($p); return $o; }
function app_in($root, $script, $opts) { return child_out($root, '_app_child.php', array($script, json_encode($opts))); }
$cells = function ($html, $portal) {   // the parser of individual_calendar_punch_display_test.php
    $o = array();
    preg_match_all('#<td class="calendar-day"[^>]*><div[^>]*><p class="day-number">(\d+)\s*</p><p class="event">(.*?)</p>(.*?)</div>(?:<small>(.*?)</small>)?</td>#s', $html, $m, PREG_SET_ORDER);
    foreach ($m as $c) {
        $label = preg_match('#<p class="event_name">(.*?)</p>#s', $c[3], $l) ? trim(html_entity_decode(strip_tags($l[1]))) : '';
        $o[str_pad($c[1], 2, '0', STR_PAD_LEFT)] = array('flag' => trim(strip_tags($c[2])), 'label' => $label);
    }
    return $o;
};
$totals = function ($html, $portal) { $o = array(); foreach (array('Working Days', 'Present', 'Leave', 'Absent') as $k) $o[$k] = preg_match($portal ? '#>' . $k . ': <strong>([\d.]+)</strong>#' : '#>' . $k . '</td>\s*<td[^>]*><strong>([\d.]+)</strong>#', $html, $x) ? (float)$x[1] : null; return $o; };
$calendars = function ($root) use ($C1, $P1, $F, $T, $S_GLOBAL, $cells, $totals) {
    $a = app_in($root, 'individual_calendar.php', array('session' => $S_GLOBAL, 'get' => array('staff_id' => $C1, 'm1' => $F, 'm2' => $T)));
    $p = app_in($root, 'staff/att_report.php', array('session' => staff_session($P1, $C1), 'get' => array('m1' => $F, 'm2' => $T)));
    return array('admin' => $cells($a, false), 'portal' => $cells($p, true), 'admin_tot' => $totals($a, false), 'portal_tot' => $totals($p, true));
};
$payroll = function ($root) use ($P1) {
    child_out($root, '_payroll_test_lib.php', array('page', 'generate_payroll_more.php', json_encode(array('flag' => 1, 's_staff' => $P1, 'pmonth' => strtotime('2026-10-01'), 'id' => 0))));
    $r = rowsOf("SELECT total_days, working_days, a_present, a_leave, a_absent, a_llp, att_statement FROM staff_payroll_tb WHERE del=1 AND staff_id='$P1' AND payroll_month='2026-10-01'");
    if (count($r) !== 1) return null;
    $att = json_decode($r[0]['att_statement'], true); unset($r[0]['att_statement']);
    return array('row' => $r[0], 'att' => $att['att'] ?? array());
};
$report = function ($root) use ($P1, $F, $T, $S_GLOBAL) {
    $j = json_decode(app_in($root, 'staff_att_report_more.php', array('session' => $S_GLOBAL, 'get' => array('fmonth' => (string)strtotime($F), 'tmonth' => (string)strtotime($T), 'rtype' => 'Monthly', 'id' => '0', 's_staff' => (string)$P1, 'flag' => '1'))), true);
    preg_match_all('~<td[^>]*>(.*?)</td>~s', $j[0] ?? '', $m); return array_map(function ($c) { return trim(strip_tags($c)); }, $m[1]);
};
$off_balance = function ($root) use ($P1) {
    $lp = json_decode(app_in($root, 'x', array('session' => array(), 'fn' => 'getLPTime', 'fnargs' => array('27'))), true);
    $a = json_decode(app_in($root, 'x', array('session' => array(), 'fn' => 'getAvailableLeave', 'fnargs' => array($P1, '2026-10-25', $lp))), true);
    return array('a_off' => (float)($a['a_off'] ?? -1), 'm_off' => (float)($a['m_off'] ?? -1));
};
$day = function ($c, $dd) { return ($c[$dd]['flag'] ?? '?') . ' | ' . ($c[$dd]['label'] ?? '?'); };

/* ================= 1. calendars ================= */
$CAL = $calendars($root);
t('fixture: both calendars render the 30 days', count($CAL['admin']) === 30 && count($CAL['portal']) === 30, array(count($CAL['admin']), count($CAL['portal'])));
$want = array(
    '12' => array('A', 'Unauthorized: Ab', 'Post-Leave OFF PENDING: the absent day stays absent (not H)'),
    '14' => array('H', 'Unauthorized: OFF -  (Approved)', 'Post-Leave OFF APPROVED: still H, labelled approved'),
    '16' => array('A', 'Unauthorized: Ab', 'Post-Leave OFF REJECTED: ignored, the unapplied absence shows'),
    '23' => array('A', 'Unauthorized: Ab', 'Pre-Leave OFF PENDING: the absent day stays absent (not H)'),
    '07' => array('L', 'Unauthorized: CL', 'Post-Leave CL pending: unchanged pending-leave display'),
    '09' => array('A', 'Unauthorized: Ab', 'Post-Leave OD pending: unchanged (the existing pending-OD rule)'),
    '13' => array('X', '', 'a normal working day with punches'),
);
foreach ($want as $dd => $w) foreach (array('admin', 'portal') as $pg)
    t("1 $pg calendar $dd Oct - {$w[2]}: {$w[0]}" . ($w[1] !== '' ? " \"{$w[1]}\"" : ''), ($CAL[$pg][$dd]['flag'] ?? '') === $w[0] && ($CAL[$pg][$dd]['label'] ?? '') === $w[1], $day($CAL[$pg], $dd));
foreach (array('19' => 'public holiday', '20' => 'roster OFF day', '18' => 'Sunday') as $dd => $why) foreach (array('admin', 'portal') as $pg)
    t("1 $pg calendar $dd Oct ($why" . ($dd !== '18' ? ' with a pending OFF request' : '') . "): stays H, no OFF label", ($CAL[$pg][$dd]['flag'] ?? '') === 'H' && strpos($CAL[$pg][$dd]['label'] ?? 'OFF', 'OFF') === false, $day($CAL[$pg], $dd));
t('1 admin and staff portal calendars agree on every day (status and label)', array_map(function ($c) { return $c['flag'] . '|' . $c['label']; }, $CAL['admin']) === array_map(function ($c) { return $c['flag'] . '|' . $c['label']; }, $CAL['portal']), array_diff_assoc(array_map(function ($c) { return $c['flag'] . '|' . $c['label']; }, $CAL['admin']), array_map(function ($c) { return $c['flag'] . '|' . $c['label']; }, $CAL['portal'])));
t('1 calendar totals: Absent 4 (09, 12, 16, 23), Leave 1 (07)', $CAL['admin_tot']['Absent'] === 4.0 && $CAL['admin_tot']['Leave'] === 1.0 && $CAL['portal_tot']['Absent'] === 4.0, array($CAL['admin_tot'], $CAL['portal_tot']));

/* ================= 2. payroll, report, OFF balance (unchanged by the display fix) ================= */
$PAY = $payroll($root);
$pw = array('2026-10-07' => 'a', '2026-10-09' => 'a', '2026-10-12' => 'a', '2026-10-14' => 'H', '2026-10-16' => 'a', '2026-10-19' => 'H', '2026-10-20' => 'H', '2026-10-23' => 'a', '2026-10-13' => 'X', '2026-10-18' => 'H');
$bad = array(); foreach ($pw as $d => $w) if (strtoupper((string)($PAY['att'][$d] ?? '?')) !== strtoupper($w)) $bad[$d] = array('payroll' => $PAY['att'][$d] ?? null, 'expected' => $w);
t('2 payroll: approved requests only - pending / rejected OFF days are absent, the approved OFF, the public holiday and the roster OFF day are H', $PAY !== null && !$bad, $bad);
t('2 payroll: 5 absent days, LOP 5 (07, 09, 12, 16, 23)', $PAY !== null && (float)$PAY['row']['a_absent'] === 5.0 && (float)$PAY['row']['a_llp'] === 5.0, $PAY['row'] ?? null);
$REP = $report($root);
$ri = array_flip(array_map(function ($m) { return date('d', $m); }, range(strtotime($F), strtotime($T), 86400)));
t('2 Staff Attendance Report (approved only): 12 Oct absent, 14 Oct (approved OFF) H, 19 Oct (public holiday) H', strtoupper($REP[3 + $ri['12']] ?? '') === 'A' && ($REP[3 + $ri['14']] ?? '') === 'H' && ($REP[3 + $ri['19']] ?? '') === 'H', array_slice($REP, 3, 30));
$BAL = $off_balance($root);
t('2 OFF balance: 8 earned - 5 used (pending 12/19/20/23 Oct + approved 14 Oct; the rejected 16 Oct uses none) = 3', $BAL['a_off'] === 3.0, $BAL);
t('2 the display fix changed no request row (status, day types, OFF days)', md5(json_encode(array(rowsOf("SELECT id, status, m_att, e_att, off_days FROM att_defaulter_more WHERE staff_id='$P1' ORDER BY id"), rowsOf("SELECT id, status FROM att_defaulter WHERE staff_id='$P1' ORDER BY id"), rowsOf("SELECT id, status, m_att, off_days FROM att_leave_request_more WHERE staff_id='$P1' ORDER BY id")))) === $before_requests);

if ($REF !== '') {
    $RCAL = $calendars($REF);
    $chg = array();
    foreach ($RCAL['admin'] as $dd => $c) if ($c !== ($CAL['admin'][$dd] ?? null)) $chg[$dd] = array('before' => $c['flag'] . ' | ' . $c['label'], 'after' => $day($CAL['admin'], $dd));
    ksort($chg);
    echo "INFO calendar days changed by the fix (admin): " . json_encode($chg) . "\n";
    t('ref: before the fix the pending OFF days showed H "Unauthorized: OFF" (12, 19, 20 Oct) and H "OFF" (23 Oct, Pre-Leave)', ($RCAL['admin']['12']['flag'] ?? '') === 'H' && ($RCAL['admin']['12']['label'] ?? '') === 'Unauthorized: OFF' && ($RCAL['admin']['23']['label'] ?? '') === 'OFF', array($day($RCAL['admin'], '12'), $day($RCAL['admin'], '23')));
    t('ref: the calendars changed only on the pending-OFF dates (12, 23 Oct: H -> A; 19, 20 Oct: label only, still H)', array_map('strval', array_keys($chg)) === array('12', '19', '20', '23') && ($chg['19']['before'][0] ?? '') === 'H' && ($CAL['admin']['19']['flag'] ?? '') === 'H' && ($CAL['admin']['20']['flag'] ?? '') === 'H', array_keys($chg));
    t('ref: calendar totals moved by exactly those 2 days (Absent +2, Working Days +2), Present / Leave unchanged', $CAL['admin_tot']['Absent'] === $RCAL['admin_tot']['Absent'] + 2 && $CAL['admin_tot']['Working Days'] === $RCAL['admin_tot']['Working Days'] + 2 && $CAL['admin_tot']['Present'] === $RCAL['admin_tot']['Present'] && $CAL['admin_tot']['Leave'] === $RCAL['admin_tot']['Leave'], array('after' => $CAL['admin_tot'], 'before' => $RCAL['admin_tot']));
    $RPAY = $payroll($REF);
    t('ref: payroll is identical before and after the fix (counts and every day)', $RPAY !== null && $RPAY == $PAY, array('before' => $RPAY['row'] ?? null, 'after' => $PAY['row'] ?? null));
    t('ref: Staff Attendance Report row identical before and after the fix', $report($REF) === $REP);
    t('ref: OFF balance identical before and after the fix', $off_balance($REF) == $BAL, array($off_balance($REF), $BAL));
} else echo "SKIP reference comparison (set PENDING_OFF_REF_ROOT to a checkout of the code before the fix)\n";

/* ================= 3. approval validation ================= */
function post_def2($rid, $more, $status, $types) { $p = array('update' => 'Confirm', 'att_status' => (string)$status, 'l_comments' => 'test', 'rid' => (string)$rid, 'form_reset' => uniq(), 'ref_id' => array_map('strval', $more)); foreach ($more as $i => $m) { $p['att_m_' . $i] = $types[$i]; $p['att_e_' . $i] = $types[$i]; } return $p; }
function post_leave2($rid, $more, $status, $types) { $p = array('update' => 'Confirm', 'att_status' => (string)$status, 'l_comments' => 'test', 'rid' => (string)$rid, 'form_reset' => uniq(), 'ref_id' => array_map('strval', $more)); foreach ($more as $i => $m) { $p['att_m_' . $i] = $types[$i]; $p['ref_day_' . $i] = '1'; } return $p; }
function stt2($table, $id) { return (string)one("SELECT status FROM $table WHERE id=" . (int)$id); }
function offd($table, $rid) { return (float)one("SELECT COALESCE(SUM(off_days),0) FROM $table WHERE request_id=" . (int)$rid); }
$txt = function ($h) { return trim(preg_replace('/\s+/', ' ', strip_tags($h))); };
$DAYS4 = array('2026-11-02', '2026-11-03', '2026-11-04', '2026-11-05');
list($r1, $m1) = mkdef(null, 'LOP', 0, $DAYS4);
$h = run_page('staff_defaulter_approve.php', $S_GLOBAL, post_def2($r1, $m1, 0, array('OFF', 'OFF', 'OFF', 'OFF')));
t('3 admin Post-Leave: saving as PENDING with 4 OFF days (balance 3) is refused - nothing written, exact message', stt2('att_defaulter', $r1) === '0' && offd('att_defaulter_more', $r1) == 0 && (int)one("SELECT COUNT(*) FROM att_defaulter_more WHERE request_id=$r1 AND m_att='LOP'") === 4 && strpos($txt($h), 'Insufficient OFF balance') !== false && strpos($txt($h), 'Wrong!') === false, array(stt2('att_defaulter', $r1), offd('att_defaulter_more', $r1), substr($txt($h), 0, 160)));
t('3 OFF balance unchanged by the refused save (still 3)', $off_balance($root)['a_off'] === 3.0, $off_balance($root));
$h = run_page('staff_defaulter_approve.php', $S_GLOBAL, post_def2($r1, $m1, 0, array('OFF', 'OFF', 'OFF', 'LOP')));
t('3 admin Post-Leave: PENDING with 3 OFF days (= balance) is saved, still pending (nothing approved)', stt2('att_defaulter', $r1) === '0' && offd('att_defaulter_more', $r1) == 3 && strpos($h, 'Success!') !== false, array(stt2('att_defaulter', $r1), offd('att_defaulter_more', $r1)));
t('3 the pending OFF days use the balance (now 0) - pending grants no OFF', $off_balance($root)['a_off'] === 0.0, $off_balance($root));
$h = run_page('staff_defaulter_approve.php', $S_GLOBAL, post_def2($r1, $m1, 1, array('OFF', 'OFF', 'OFF', 'LOP')));
t('3 admin Post-Leave: APPROVING that request (its own days excluded from the check) works as before', stt2('att_defaulter', $r1) === '1' && offd('att_defaulter_more', $r1) == 3 && strpos($h, 'Success!') !== false, array(stt2('att_defaulter', $r1), substr($txt($h), 0, 160)));
list($r2, $m2) = mkdef('2026-11-09', 'LOP', 0);
$h = run_page('staff_defaulter_approve.php', $S_GLOBAL, post_def2($r2, $m2, 1, array('OFF')));
t('3 admin Post-Leave: APPROVING an OFF day with balance 0 is still refused (existing rule)', stt2('att_defaulter', $r2) === '0' && offd('att_defaulter_more', $r2) == 0 && strpos($txt($h), 'Insufficient OFF balance') !== false, stt2('att_defaulter', $r2));
$h = run_page('staff_defaulter_approve.php', $S_GLOBAL, post_def2($r2, $m2, 0, array('OFF')));
t('3 admin Post-Leave: PENDING with 1 OFF day and balance 0 is refused', stt2('att_defaulter', $r2) === '0' && offd('att_defaulter_more', $r2) == 0 && strpos($txt($h), 'Insufficient OFF balance') !== false, stt2('att_defaulter', $r2));
$h = run_page('staff_defaulter_approve.php', $S_GLOBAL, post_def2($r2, $m2, 2, array('OFF')));
t('3 admin Post-Leave: REJECTING is not balance-checked (status 2) and uses no OFF (balance stays 0)', stt2('att_defaulter', $r2) === '2' && $off_balance($root)['a_off'] === 0.0, array(stt2('att_defaulter', $r2), $off_balance($root)));
$h = run_page('staff_defaulter_approve.php', $S_GLOBAL, post_def2($REQ['12'][0], $REQ['12'][1], 0, array('OFF')));
t('3 admin Post-Leave: re-saving an existing valid pending OFF request (12 Oct) as PENDING still works (its own day is excluded from the check)', stt2('att_defaulter', $REQ['12'][0]) === '0' && offd('att_defaulter_more', $REQ['12'][0]) == 1 && strpos($h, 'Success!') !== false, substr($txt($h), 0, 160));
list($r3, $m3) = mkleave(array('2026-11-16', '2026-11-17'), 'LOP', 0);
$h = run_page('staff_leave_approve.php', $S_GLOBAL, post_leave2($r3, $m3, 0, array('OFF', 'OFF')));
t('3 admin Pre-Leave: PENDING with OFF days and balance 0 is refused, nothing written', stt2('att_leave_request', $r3) === '0' && offd('att_leave_request_more', $r3) == 0 && strpos($txt($h), 'Insufficient OFF balance') !== false, array(stt2('att_leave_request', $r3), substr($txt($h), 0, 160)));
$h = run_page('staff_leave_approve.php', $S_GLOBAL, post_leave2($r3, $m3, 0, array('LOP', 'LOP')));
t('3 admin Pre-Leave: PENDING without OFF days is saved as before', stt2('att_leave_request', $r3) === '0' && strpos($h, 'Success!') !== false, substr($txt($h), 0, 160));
list($r4, $m4) = mkdef('2026-11-10', 'LOP', 0);
$h = run_page('staff/staff_defaulter_approve.php', staff_session($P2, $C2), post_def2($r4, $m4, 0, array('OFF')));
t('3 staff-portal Post-Leave approval: PENDING with OFF and balance 0 is refused', stt2('att_defaulter', $r4) === '0' && offd('att_defaulter_more', $r4) == 0 && strpos($txt($h), 'Insufficient OFF balance') !== false, array(stt2('att_defaulter', $r4), substr($txt($h), 0, 160)));
$h = run_page('staff_defaulter_approve.php', $S_GLOBAL, post_def2($r4, $m4, 1, array('LOP')));
t('3 approving a LOP day behaves as before (status 1, no OFF)', stt2('att_defaulter', $r4) === '1' && offd('att_defaulter_more', $r4) == 0 && (int)one("SELECT COUNT(*) FROM att_defaulter_more WHERE request_id=$r4 AND m_att='LOP' AND status=1") === 1, stt2('att_defaulter', $r4));
t('3 the earlier test requests were not approved or rejected by any of this (12 / 19 / 20 / 23 Oct still pending, 14 approved, 16 rejected)', stt2('att_defaulter', $REQ['12'][0]) === '0' && stt2('att_defaulter', $REQ['19'][0]) === '0' && stt2('att_defaulter', $REQ['20'][0]) === '0' && stt2('att_leave_request', $REQ['23'][0]) === '0' && stt2('att_defaulter', $REQ['14'][0]) === '1' && stt2('att_defaulter', $REQ['16'][0]) === '2');
if ($REF !== '') {   // the same PENDING save on the code before the fix: accepted (the gap the fix closes); the row is removed again
    list($r5, $m5) = mkdef('2026-11-11', 'LOP', 0);
    app_in($REF, 'staff_defaulter_approve.php', array('sid' => 'plk' . bin2hex(random_bytes(8)), 'session' => $S_GLOBAL, 'post' => post_def2($r5, $m5, 0, array('OFF'))));
    t('ref: before the fix the same PENDING save with OFF and balance 0 was accepted (OFF day stored)', offd('att_defaulter_more', $r5) == 1 && stt2('att_defaulter', $r5) === '0', offd('att_defaulter_more', $r5));
    q("DELETE FROM att_defaulter_more WHERE request_id=$r5"); q("DELETE FROM att_defaulter WHERE id=$r5");
}

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
