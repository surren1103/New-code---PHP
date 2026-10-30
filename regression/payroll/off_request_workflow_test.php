<?PHP
/*
 * Regression test: OFF requests - Pre-Leave / Post-Leave submission, the approval pages, balances.
 *
 * Covers: OFF pre-leave submit; the reasons OFF is refused (before the roster that earns it ends); OFF post-leave submit;
 * the OFF request in the approval list and its OFF choice; approve / reject; insufficient balance on approval (server side, nothing written);
 * invalid / missing / cancelled requests (specific message, never the generic "Wrong!"); double approval never deducts twice;
 * Personal leave / OD / LOP approvals unchanged; Available / Taken after approval.
 *
 * DISPOSABLE database only (see _off_fixture.php). Run:   php regression/payroll/off_request_workflow_test.php
 */
require __DIR__ . '/_off_fixture.php';
$GLOBALS['seq'] = 940000;
function nseq() { return ++$GLOBALS['seq']; }
foreach (array('staff_hroster', 'basic_setup_payroll_tb', 'att_leave_request_more', 'att_leave_request', 'att_defaulter_more', 'att_defaulter', 'att_leave_task', 'staff_calendar_tb') as $tb) snapshot($tb, $tb === 'basic_setup_payroll_tb' || $tb === 'staff_hroster' || $tb === 'staff_calendar_tb' ? '1=1' : "staff_id IN ($both)");
require_once $root . '/config.php'; require_once $root . '/staff_attendance.php'; require_once $root . '/staff_leave_lib.php'; require_once $root . '/staff_postleave_lib.php'; require_once $root . '/leave_off_lib.php';
date_default_timezone_set('Asia/Kolkata');
$DB = $GLOBALS['__CIS_MYSQLI'];
$TS = strtotime('2026-10-26 12:00:00');                   // "today" for the submit functions (a Monday)

/* policy: OFF allowed (2 per request), holidays count; roster earns 5 OFF days, ending 2026-10-25 */
q("UPDATE basic_setup_payroll_tb SET allow_off=2, inc_off_holiday=1 WHERE id=27");
q("DELETE FROM staff_hroster");
foreach (array('sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday') as $i => $dn) ins('staff_hroster', array('ref_id' => 9001, 'category' => 255, 'staff_id' => (string)$P1, 'att_group' => 1, 'from_date' => '2026-10-21', 'to_date' => '2026-10-25', 'days' => $dn, 'total_working' => ($i == 1 || $i == 2) ? 0 : 1, 'off_cal' => 1, 'del' => 1));
q("DELETE FROM att_leave_request_more WHERE staff_id='$P1'"); q("DELETE FROM att_leave_request WHERE staff_id='$P1'"); q("DELETE FROM att_defaulter_more WHERE staff_id='$P1'"); q("DELETE FROM att_defaulter WHERE staff_id='$P1'");
$staff = cis_leave_staff($DB, $C1); $lp = cis_leave_policy($staff);
function off_avail($asof = '2026-10-27') { global $P1, $lp; $a = getAvailableLeave($P1, $asof, $lp); return array($a['a_off'], $a['m_off']); }
function ctx($n) { return array('ip' => '127.0.0.1', 'user' => 'off-test', 'now' => '2026-10-26 12:00:00', 'log_session' => 0, 'ts' => $GLOBALS['TS']); }
function norm($kind, $from, $to = null) { $n = cis_leave_normalize(array('kind' => $kind, 'mode' => $to ? 'moreone' : 'lessone', 'from' => $from, 'to' => $to ?: '', 'session' => 'fullday', 'reason' => 'off test')); return $n['norm']; }
function cnt($table, $where) { return (int)one("SELECT COUNT(*) FROM $table WHERE $where"); }
function reqs($pk) { return cnt('att_leave_request', "staff_id='$pk' AND del=1"); }

t('fixture: OFF earned by the roster = 5 as of 27-Oct, 0 as of 20-Oct', off_avail('2026-10-27')[0] == 5 && off_avail('2026-10-20')[0] == 0, array(off_avail('2026-10-27'), off_avail('2026-10-20')));

/* ---------------------------------------------------------------- 1. Pre-Leave */
$p = cis_leave_plan($DB, $staff, $lp, norm('OFF', '2026-10-27'), $TS);
t('1 pre-leave plan: OFF on a Tuesday after the roster = OFF, no notice', $p['ok'] && array_column($p['days'], 'type') === array('OFF') && $p['notice'] === '', array($p['days'], $p['notice']));
$before = reqs($P1);
$r = cis_leave_submit($DB, $staff, $lp, norm('OFF', '2026-10-27'), ctx(1));
t('1 pre-leave submit: OFF request accepted', $r['ok'] === true, $r);
$rid1 = (int)one("SELECT id FROM att_leave_request WHERE staff_id='$P1' ORDER BY id DESC LIMIT 1");
t('1 pre-leave: stored with leave_type OFF, one detail row, OFF counted, nothing counted as LOP', one("SELECT leave_type FROM att_leave_request WHERE id=$rid1") === 'OFF' && cnt('att_leave_request_more', "request_id=$rid1 AND off_days=1 AND lop_days=0 AND m_att='OFF'") === 1, rowsOf("SELECT leave_type FROM att_leave_request WHERE id=$rid1"));
t('1 pre-leave: a PENDING OFF request already uses 1 of the 5 (Available 4, Taken 1)', off_avail('2026-10-28') == array(4, 1), off_avail('2026-10-28'));
$r = cis_leave_submit($DB, $staff, $lp, norm('OFF', '2026-10-27'), ctx(1));
t('1 pre-leave: the same OFF day again is refused as a duplicate (no second row, no second deduction)', $r['ok'] === false && reqs($P1) == $before + 1 && off_avail('2026-10-28') == array(4, 1), $r);
$p = cis_leave_plan($DB, $staff, $lp, norm('OFF', '2026-11-02'), $TS);                  // a Monday: no Monday restriction for OFF (same as Post-Leave)
t('1 pre-leave plan: OFF on a Monday is allotted as OFF (no Monday restriction), no notice', $p['notice'] === '' && array_column($p['days'], 'type') === array('OFF'), array($p['days'], $p['notice']));
$p = cis_leave_plan($DB, $staff, $lp, norm('Personal', '2026-11-02'), $TS);
t('1 pre-leave plan: the Monday rule for CL is unchanged (Personal on a Monday is not CL)', !in_array('CL', array_column($p['days'], 'type')), $p['days']);
$p = cis_leave_plan($DB, $staff, $lp, norm('OFF', '2026-10-20'), $TS);
t('1 pre-leave plan: OFF before the roster that earns it ends -> reason names the balance and the first usable date', $p['notice'] !== '' && strpos($p['notice'], 'OFF balance is 0') !== false, $p['notice']);
$p = cis_leave_plan($DB, $staff, $lp, norm('OFF', '2026-10-26'), $TS);
t('1 pre-leave plan: Personal leave is not affected by the OFF notice (CL kind has no notice)', cis_leave_plan($DB, $staff, $lp, norm('Personal', '2026-10-28'), $TS)['notice'] === '');

/* ---------------------------------------------------------------- 2. Post-Leave */
$ent = null;
foreach (cis_pl_entries($DB, $staff, $lp, $TS) as $e) { if (($e['type'] ?? '') === 'a') { $ent = $e; break; } }
if ($ent === null) { echo "NOTE: no absent Post-Leave entry for the fixture staff in this database; the live Post-Leave submit checks are skipped\n"; }
else {
    $nrm = array('leave_apply' => 'Others', 'kind' => 'OFF', 'od_type' => '', 'reason' => 'off test');
    $pn = cis_pl_plan($DB, $staff, $lp, $ent, array_merge(array('ok' => true), $nrm, array('norm' => $nrm))['norm'], $TS);
    t('2 post-leave plan builds for an OFF kind (ok or a clear error, never an exception)', is_array($pn) && array_key_exists('ok', $pn), $pn);
}

/* ---------------------------------------------------------------- 3. approval pages */
function mk_off_leave($pk, $dates, $status = 0, $types = null)
{
    $id = ins('att_leave_request', array('request_id' => nseq(), 'staff_id' => (string)$pk, 'staff_img' => '', 'leave_for' => count($dates) > 1 ? 'moreone' : 'lessone', 'from_date' => $dates[0], 'to_date' => end($dates), 'l_session' => 'fullday', 'leave_type' => 'OFF', 'status' => $status, 'del' => 1));
    $more = array();
    foreach ($dates as $i => $d) { $ty = $types ? $types[$i] : 'OFF'; $more[] = ins('att_leave_request_more', array('request_id' => $id, 'staff_id' => (string)$pk, 'req_date' => $d, 'r_session' => 'fullday', 'r_att' => $ty, 'm_att' => $ty, 'off_days' => $ty === 'OFF' ? '1' : '0', 'lop_days' => $ty === 'LOP' ? '1' : '0', 'cl_days' => $ty === 'CL' ? '1' : '0', 'od_days' => $ty === 'OD' ? '1' : '0', 'status' => $status, 'del' => 1)); }
    return array($id, $more);
}
function mk_off_def($pk, $dates, $status = 0, $types = null)
{
    $id = ins('att_defaulter', array('request_id' => nseq(), 'staff_id' => (string)$pk, 'staff_img' => '', 'leave_auth' => 'Others', 'leave_type' => 'a', 'leave_stype' => 'OFF', 'leave_for' => count($dates) > 1 ? 'moreone' : 'lessone', 'from_date' => $dates[0], 'to_date' => end($dates), 'f_session' => 'fullday', 't_session' => 'fullday', 'status' => $status, 'del' => 1));
    $more = array();
    foreach ($dates as $i => $d) { $ty = $types ? $types[$i] : 'OFF'; $more[] = ins('att_defaulter_more', array('request_id' => $id, 'staff_id' => (string)$pk, 'req_date' => $d, 'r_session' => 'fullday', 'm_att' => $ty, 'e_att' => $ty, 'a_matt' => 'a', 'a_eatt' => 'a', 'el_days' => '0', 'h_days' => '0', 'off_days' => $ty === 'OFF' ? '1' : '0', 'lop_days' => $ty === 'LOP' ? '1' : '0', 'cl_days' => $ty === 'CL' ? '1' : '0', 'od_days' => $ty === 'OD' ? '1' : '0', 'status' => $status, 'del' => 1)); }
    return array($id, $more);
}
function post_leave($rid, $more, $status, $types) { $p = array('update' => 'Confirm', 'att_status' => (string)$status, 'l_comments' => 'test', 'rid' => (string)$rid, 'form_reset' => uniq(), 'ref_id' => array_map('strval', $more)); foreach ($more as $i => $m) { $p['att_m_' . $i] = $types[$i]; $p['ref_day_' . $i] = '1'; } return $p; }
function post_def($rid, $more, $status, $types) { $p = array('update' => 'Confirm', 'att_status' => (string)$status, 'l_comments' => 'test', 'rid' => (string)$rid, 'form_reset' => uniq(), 'ref_id' => array_map('strval', $more)); foreach ($more as $i => $m) { $p['att_m_' . $i] = $types[$i]; $p['att_e_' . $i] = $types[$i]; } return $p; }
function stt($table, $id) { return (string)one("SELECT status FROM $table WHERE id=" . (int)$id); }
q("DELETE FROM att_leave_request_more WHERE staff_id='$P1'"); q("DELETE FROM att_leave_request WHERE staff_id='$P1'");
$G = $S_GLOBAL;

foreach (array(
    array('admin pre-leave', 'staff_leave_approve.php', 'leave', 'att_leave_request', 'att_leave_request_more', 'mk_off_leave', 'post_leave', $G),
    array('admin post-leave', 'staff_defaulter_approve.php', 'defaulter', 'att_defaulter', 'att_defaulter_more', 'mk_off_def', 'post_def', $G),
    array('staff-portal pre-leave', 'staff/staff_leave_approve.php', 'leave', 'att_leave_request', 'att_leave_request_more', 'mk_off_leave', 'post_leave', staff_session($P2, $C2)),
    array('staff-portal post-leave', 'staff/staff_defaulter_approve.php', 'defaulter', 'att_defaulter', 'att_defaulter_more', 'mk_off_def', 'post_def', staff_session($P2, $C2)),
) as $cfg) {
    list($label, $script, $kind, $tbl, $more_tbl, $mk, $mkpost, $sess) = $cfg;
    q("DELETE FROM att_leave_request_more WHERE staff_id='$P1'"); q("DELETE FROM att_leave_request WHERE staff_id='$P1'"); q("DELETE FROM att_defaulter_more WHERE staff_id='$P1'"); q("DELETE FROM att_defaulter WHERE staff_id='$P1'");
    // the OFF request appears in the pending list of its approval page
    list($id, $more) = $mk($P1, array('2026-10-27', '2026-10-28'), 0);
    $h = run_page($script, $sess, null, array('a_status' => '0'));
    t("3 $label: the pending OFF request is listed and its OFF choice is offered", strpos($h, 'value=&quot;OFF&quot;') !== false, strlen($h));
    t("3 $label: before approval 2 OFF days are Taken (pending counts), Available 3", off_avail('2026-10-28') == array(3, 2), off_avail('2026-10-28'));
    // approve
    $h = run_page($script, $sess, $mkpost($id, $more, 1, array('OFF', 'OFF')));
    t("3 $label: APPROVE OFF -> status 1, both rows OFF with off_days", stt($tbl, $id) === '1' && cnt($more_tbl, "request_id=$id AND status=1 AND off_days=1 AND m_att='OFF'") === 2 && strpos($h, 'Success!') !== false, array(stt($tbl, $id), strip_tags(substr($h, 0, 300))));
    t("3 $label: after approval Available 3 / Taken 2 (counted once)", off_avail('2026-10-28') == array(3, 2), off_avail('2026-10-28'));
    $h = run_page($script, $sess, $mkpost($id, $more, 1, array('OFF', 'OFF')));
    t("3 $label: approving it AGAIN does not deduct again (still Available 3 / Taken 2)", off_avail('2026-10-28') == array(3, 2), off_avail('2026-10-28'));
    // reject
    list($id2, $more2) = $mk($P1, array('2026-10-29'), 0);
    run_page($script, $sess, $mkpost($id2, $more2, 2, array('OFF')));
    t("3 $label: REJECT OFF -> status 2 and the OFF day is given back (Available stays 3 / Taken 2)", stt($tbl, $id2) === '2' && off_avail('2026-10-28') == array(3, 2), array(stt($tbl, $id2), off_avail('2026-10-28')));
    // insufficient balance on approval: ask for 4 OFF days while only 3 remain
    list($id3, $more3) = $mk($P1, array('2026-10-30', '2026-10-31', '2026-11-01', '2026-11-03'), 0, array('LOP', 'LOP', 'LOP', 'LOP'));
    $h = run_page($script, $sess, $mkpost($id3, $more3, 1, array('OFF', 'OFF', 'OFF', 'OFF')));
    $txt = trim(preg_replace('/\s+/', ' ', strip_tags($h)));
    t("3 $label: APPROVE with more OFF than the balance is refused: unchanged, exact message, not \"Wrong!\"", stt($tbl, $id3) === '0' && cnt($more_tbl, "request_id=$id3 AND off_days>0") === 0 && strpos($txt, 'Insufficient OFF balance') !== false && strpos($txt, 'Wrong!') === false, array(stt($tbl, $id3), substr($txt, 0, 200)));
    $h = run_page($script, $sess, $mkpost($id3, $more3, 1, array('OFF', 'OFF', 'OFF', 'LOP')));
    t("3 $label: within the balance (3 OFF + 1 LOP) it is approved", stt($tbl, $id3) === '1' && cnt($more_tbl, "request_id=$id3 AND off_days=1") === 3, array(stt($tbl, $id3)));
    t("3 $label: all 5 OFF are now used (Available 0 / Taken 5)", off_avail('2026-11-04') == array(0, 5), off_avail('2026-11-04'));
    // invalid / missing / cancelled
    foreach (array('empty request id' => array('rid' => ''), 'non-numeric request id' => array('rid' => 'DR12'), 'missing status' => array('att_status' => ''), 'unknown request' => array('rid' => '99999999')) as $name => $chg) {
        list($idx, $mx) = $mk($P1, array('2026-12-01'), 0);
        $pp = $mkpost($idx, $mx, 1, array('LOP')); foreach ($chg as $k => $v) $pp[$k] = $v; if ($name === 'missing status') unset($pp['att_status']);
        $h = run_page($script, $sess, $pp); $txt = trim(preg_replace('/\s+/', ' ', strip_tags($h)));
        t("3 $label: $name -> specific message, nothing saved, no generic \"Wrong!\"", stt($tbl, $idx) === '0' && strpos($txt, 'Wrong!') === false && strpos($txt, 'Not saved.') !== false, substr($txt, 0, 160));
        q("DELETE FROM $more_tbl WHERE request_id=$idx"); q("DELETE FROM $tbl WHERE id=$idx");
    }
    list($idc, $mc) = $mk($P1, array('2026-12-02'), 3);
    $h = run_page($script, $sess, $mkpost($idc, $mc, 1, array('LOP')));
    t("3 $label: a CANCELLED request cannot be approved (stays cancelled, message says so)", stt($tbl, $idc) === '3' && strpos($h, 'cancelled') !== false, stt($tbl, $idc));
    // other categories unchanged
    foreach (array('LOP' => array('lop_days'), 'CL' => array('cl_days'), 'OD' => array('od_days')) as $ty => $col) {
        list($idp, $mp) = $mk($P1, array('2026-12-03'), 0, array('LOP'));
        run_page($script, $sess, $mkpost($idp, $mp, 1, array($ty)));
        t("3 $label: approving a $ty day behaves as before (status 1, " . $col[0] . "=" . ($kind === 'leave' ? '1' : '0.5+0.5') . ", no OFF)", stt($tbl, $idp) === '1' && cnt($more_tbl, "request_id=$idp AND off_days=0 AND m_att='$ty'") === 1, rowsOf("SELECT m_att,off_days,cl_days,od_days,lop_days FROM $more_tbl WHERE request_id=$idp"));
        q("DELETE FROM $more_tbl WHERE request_id=$idp"); q("DELETE FROM $tbl WHERE id=$idp");
    }
}

/* ---------------------------------------------------------------- 4. Post-Leave submit (live, OFF) */
q("DELETE FROM att_leave_request_more WHERE staff_id='$P1'"); q("DELETE FROM att_leave_request WHERE staff_id='$P1'"); q("DELETE FROM att_defaulter_more WHERE staff_id='$P1'"); q("DELETE FROM att_defaulter WHERE staff_id='$P1'");
// an absence outside a closed payroll period (Payroll Close refuses those first: closed_payroll_period_test.php)
$ents = array_values(array_filter(cis_pl_entries($DB, $staff, $lp, $TS), function ($e) use ($DB, $P1) { return ($e['type'] ?? '') === 'a' && cis_plock_check($DB, array($P1), array(array($e['from_date'], $e['to_date'])), false, 'only')['ok']; }));
if (!$ents) { echo "NOTE: no absent Post-Leave entry in an open payroll period for the fixture staff; the live Post-Leave OFF submit is skipped\n"; }
else {
    $e = $ents[0]; $d = $e['from_date']; $raw = array('leave_apply' => 'Others', 'kind' => 'OFF', 'od_type' => '', 'reason' => 'off test');
    $dctx = array('ip' => '127.0.0.1', 'user' => 'off-test', 'now' => '2026-10-26 12:00:00', 'ts' => $TS, 'log_session' => 1, 'agent' => 'off-test');
    q("UPDATE basic_setup_payroll_tb SET allow_off=31 WHERE id=27"); q("UPDATE staff_hroster SET total_working=10");   // enough OFF and no cap, so every day of the entry can be OFF
    // (a) OFF earned by a roster that ENDED before the entry date: accepted as OFF
    q("UPDATE staff_hroster SET from_date='" . date('Y-m-d', strtotime("$d -6 day")) . "', to_date='" . date('Y-m-d', strtotime("$d -1 day")) . "'");
    $n0 = cnt('att_defaulter', "staff_id='$P1'");
    $r = cis_pl_submit($DB, $C1, $e['entry_id'], $raw, $dctx);
    $sid = (int)one("SELECT id FROM att_defaulter WHERE staff_id='$P1' ORDER BY id DESC LIMIT 1");
    t('4 post-leave: OFF accepted when the roster that earns it ended before the date', $r['ok'] === true && cnt('att_defaulter', "staff_id='$P1'") === $n0 + 1, $r);
    t('4 post-leave: stored as leave_stype OFF with the OFF day counted', one("SELECT leave_stype FROM att_defaulter WHERE id=$sid") === 'OFF' && cnt('att_defaulter_more', "request_id=$sid AND (off_days+0)>0") >= 1, rowsOf("SELECT m_att,e_att,off_days,lop_days FROM att_defaulter_more WHERE request_id=$sid"));
    $r = cis_pl_submit($DB, $C1, $e['entry_id'], $raw, $dctx);
    t('4 post-leave: submitting the same entry again is refused (no duplicate, no second deduction)', $r['ok'] === false && cnt('att_defaulter', "staff_id='$P1'") === $n0 + 1, $r);
    // (b) the roster ends AFTER the date: refused with the reason, nothing saved
    q("DELETE FROM att_defaulter_more WHERE staff_id='$P1'"); q("DELETE FROM att_defaulter WHERE staff_id='$P1'");
    q("UPDATE staff_hroster SET from_date='" . date('Y-m-d', strtotime("$d +1 day")) . "', to_date='" . date('Y-m-d', strtotime("$d +5 day")) . "'");
    $r = cis_pl_submit($DB, $C1, $e['entry_id'], $raw, $dctx);
    t('4 post-leave: OFF before the roster that earns it ends is refused with the exact reason, nothing saved', $r['ok'] === false && $r['code'] === 'no_off' && strpos($r['message'], 'OFF balance is 0') !== false && cnt('att_defaulter', "staff_id='$P1'") === 0, $r);
    // (c) Personal kind on the same entry is unaffected by the OFF rule
    $r = cis_pl_submit($DB, $C1, $e['entry_id'], array('leave_apply' => 'Others', 'kind' => 'Personal', 'od_type' => '', 'reason' => 'off test'), $dctx);
    t('4 post-leave: a Personal request for the same entry still works (CL/EL/LOP rules unchanged)', $r['ok'] === true, $r);
}

/* ---------------------------------------------------------------- 5. no silent OFF -> LOP; one OFF cannot be used twice */
$clearAll = function () use ($P1) { foreach (array('att_leave_request_more', 'att_leave_request', 'att_defaulter_more', 'att_defaulter') as $t) q("DELETE FROM $t WHERE staff_id='$P1'"); };
$clearAll();
q("UPDATE basic_setup_payroll_tb SET allow_off=2, inc_off_holiday=1 WHERE id=27");
q("DELETE FROM staff_hroster");
foreach (array('sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday') as $i => $dn) ins('staff_hroster', array('ref_id' => 9001, 'category' => 255, 'staff_id' => (string)$P1, 'att_group' => 1, 'from_date' => '2026-10-21', 'to_date' => '2026-10-25', 'days' => $dn, 'total_working' => ($i == 1 || $i == 2) ? 0 : 1, 'off_cal' => 1, 'del' => 1));
// partial eligibility: 3 working days, the policy allows 2 OFF per request
$p = cis_leave_plan($DB, $staff, $lp, norm('OFF', '2026-10-27', '2026-10-29'), $TS);
t('5 pre-leave plan: 3 OFF days with a cap of 2 -> notice names the eligible and the refused dates', strpos($p['notice'], 'OFF is possible for 27-10-2026, 28-10-2026 but not for 29-10-2026') !== false && strpos($p['notice'], 'at most 2') !== false, $p['notice']);
$n0 = reqs($P1); $r = cis_leave_submit($DB, $staff, $lp, norm('OFF', '2026-10-27', '2026-10-29'), ctx(1));
t('5 pre-leave submit: partial OFF is refused (no_off), nothing saved - no day silently becomes LOP', $r['ok'] === false && $r['code'] === 'no_off' && reqs($P1) == $n0, $r);
$r = cis_leave_submit($DB, $staff, $lp, norm('OFF', '2026-10-27', '2026-10-28'), ctx(1));
$rid5 = (int)one("SELECT id FROM att_leave_request WHERE staff_id='$P1' ORDER BY id DESC LIMIT 1");
t('5 pre-leave submit: the 2 eligible days alone are accepted, every saved day is OFF', $r['ok'] === true && cnt('att_leave_request_more', "request_id=$rid5 AND m_att='OFF' AND off_days=1") === 2 && cnt('att_leave_request_more', "request_id=$rid5 AND m_att<>'OFF'") === 0, $r);
$p = cis_leave_plan($DB, $staff, $lp, norm('OFF', '2026-10-24', '2026-10-27'), $TS);
t('5 pre-leave plan: a range starting before the roster ends -> refused with the balance and the first usable date', strpos($p['notice'], 'OFF balance is 0 as of 24-10-2026') !== false && strpos($p['notice'], '25-10-2026') !== false, $p['notice']);
// the same earned OFF cannot be used twice (later payroll month first, then an earlier date)
$clearAll();
mk_off_leave($P1, array('2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04', '2026-12-05'), 1);
t('5 balance: 5 OFF approved in December use the 5 earned - available as of 27-Oct is 0, not 5', off_avail('2026-10-27')[0] == 0, off_avail('2026-10-27'));
list($idx, $mx) = mk_off_leave($P1, array('2026-10-28'), 0);
$h = run_page('staff_leave_approve.php', $S_GLOBAL, post_leave($idx, $mx, 1, array('OFF')));
t('5 approval: an OFF on 28-Oct after all OFF is used in December is refused (Insufficient OFF balance)', stt('att_leave_request', $idx) === '0' && strpos($h, 'Insufficient OFF balance') !== false, stt('att_leave_request', $idx));
// rejected / cancelled requests do not use OFF; re-activating a rejected request over an active one is refused
$clearAll();
list($ra, $ma) = mk_off_def($P1, array('2026-11-05'), 2);
mk_off_def($P1, array('2026-11-05'), 0, array('CL'));
t('5 balance: a rejected OFF request does not use OFF (available 5)', off_avail('2026-11-05')[0] == 5, off_avail('2026-11-05'));
$h = run_page('staff_defaulter_approve.php', $S_GLOBAL, post_def($ra, $ma, 1, array('OFF')));
t('5 approval: re-approving a REJECTED OFF request while another active request covers the date is refused', stt('att_defaulter', $ra) === '2' && strpos($h, 'another active request now covers 05-11-2026') !== false, stt('att_defaulter', $ra));
$clearAll();
list($ca, $cm) = mk_off_leave($P1, array('2026-11-06'), 3);
t('5 balance: a cancelled OFF request does not use OFF (available 5)', off_avail('2026-11-06')[0] == 5, off_avail('2026-11-06'));
// approval screens show what was requested
$clearAll();
list($ia, $ma2) = mk_off_def($P1, array('2026-11-04'), 0, array('LOP'));
foreach (array('staff_defaulter_approve.php' => $S_GLOBAL, 'staff/staff_defaulter_approve.php' => staff_session($P2, $C2)) as $pg => $ss) {
    $h = run_page($pg, $ss, null, array('a_status' => '0'));
    t("5 $pg: the list shows the requested type (Requested: OFF) next to the stored LOP day", strpos($h, 'Requested: <strong>OFF</strong>') !== false, strlen($h));
}
// attendance: an approved OFF day is a holiday half in the staff view and payroll; a rejected one is not
$clearAll();
list($ok1, ) = mk_off_leave($P1, array('2026-11-04'), 1);
$base = getAttendance($P1, $C1, '2026-11-04', $lp);
$v0 = modifiedAttendance($P1, $C1, '2026-11-04', $lp, $base, 0); $v1 = modifiedAttendance($P1, $C1, '2026-11-04', $lp, $base, 1);
t('5 attendance: an approved OFF day is H in the staff view and in payroll alike', $v0['m'] === 'h' && $v0['e'] === 'h' && $v1['m'] === 'h' && $v1['e'] === 'h', array($v0['m'], $v0['e'], $v1['m'], $v1['e']));
q("UPDATE att_leave_request_more SET status=2 WHERE request_id=$ok1");
$v0 = modifiedAttendance($P1, $C1, '2026-11-04', $lp, $base, 0);
t('5 attendance: a rejected OFF day is not shown as OFF', $v0['m'] !== 'h' && $v0['e'] !== 'h', array($v0['m'], $v0['e']));
// mobile and web entry points use the same refusal
$src = function ($f) use ($root) { return file_get_contents($root . '/' . $f); };
t('5 mobile: both previews refuse with 422 no_off when the plan has an OFF notice', strpos($src('mobile_api/pre_leave_preview.php'), "api_error(422, 'no_off', \$plan['notice'])") !== false && strpos($src('mobile_api/post_leave_preview.php'), "api_error(422, 'no_off', \$plan['notice'])") !== false);
t('5 mobile: both submits map no_off to 422 with the message', strpos($src('mobile_api/pre_leave_submit.php'), "case 'no_off'") !== false && strpos($src('mobile_api/_post_leave.php'), "case 'no_off'") !== false);
t('5 mobile history: staff_leave.php reports the requested type (leave_stype)', strpos($src('mobile_api/staff_leave.php'), 'leave_stype') !== false);
t('5 web post-leave preview: shows the OFF reason instead of offering LOP days', strpos($src('staff/defaulter_request_more.php'), "\$leave_type=='OFF' && (\$off_refused || !\$off_ok)") !== false);
$clearAll();
echo "\nPASS=$pass FAIL=$fail\n"; exit($fail ? 1 : 0);
