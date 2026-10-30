<?PHP
/*
 * Regression test: a PENDING leave / on-duty request must not turn an employee into Present, and a PENDING OFF request must not show as an
 * approved day off (approved business rule, fix/pending-off-requests: only an APPROVED OD or OFF overlays the day in the staff-facing views).
 *
 * Bug: staff_attendance.php::modifiedAttendance() reads an On-Duty (OD) request as Present ('p'). In its default mode ($rtype 0, used by the staff
 * portal calendar, the dashboards and the mobile attendance view) it includes requests with status <= 1, i.e. PENDING ones as well. So the moment
 * an employee raised an OD request, the day showed - and was counted - as Present before anybody approved it. Payroll and the admin reports
 * ($rtype 1) read approved requests only and were never affected.
 *
 * Covers: the bug reproduced on an unfixed copy of the engine (so the test would notice a regression); pending / approved / rejected / cancelled
 * for leave (CL, EL, LOP, OD, OFF) in both request families (pre-leave, post-leave), both modes, on an ABSENT day and on a PUNCHED (present) day; permission
 * requests; half-day sessions; payroll's own call still approved-only; the mobile attendance totals.
 *
 * DISPOSABLE database only. Run:   php regression/payroll/pending_od_attendance_test.php
 */
require __DIR__ . '/_off_fixture.php';   // the shared Leave & Permission Lock fixture of origin/main (the lock tests' original fixture)
chdir($root);
require_once $root . '/config.php';
require_once $root . '/staff_attendance.php';
date_default_timezone_set('Asia/Kolkata');

/* a fixture employee with an absent day and a punched day in the last 70 days (found with the approved-only mode) */
$fx = null;
foreach (rowsOf("SELECT id, staff_id, att_category FROM staff_profile_tb WHERE del=1 AND releaving_date='0000-00-00' AND att_category='27' ORDER BY id LIMIT 60") as $s) {
    $lp = getLPTime($s['att_category']); $abs = $pre = null;
    for ($i = 3; $i < 70 && (!$abs || !$pre); $i++) {
        $d = date('Y-m-d', strtotime("-$i day")); if ((int)date('N', strtotime($d)) >= 6) continue;
        $a = modifiedAttendance($s['id'], $s['staff_id'], $d, $lp, getAttendance($s['id'], $s['staff_id'], $d, $lp), 1);
        if ($a['m'] === 'a' && $a['e'] === 'a' && !$abs) $abs = $d;
        if ($a['m'] === 'p' && $a['e'] === 'p' && !$pre) $pre = $d;
    }
    if ($abs && $pre) { $fx = array('pk' => (int)$s['id'], 'code' => $s['staff_id'], 'cat' => $s['att_category'], 'abs' => $abs, 'pre' => $pre); break; }
}
if (!$fx) { t('A0 a fixture employee with an absent day and a punched day was found', false, 'none among 60 employees'); echo "\npending_od_attendance_test: $pass passed, $fail failed\n"; exit(1); }
$PK = $fx['pk']; $CODE = $fx['code']; $LP = getLPTime($fx['cat']);
foreach (array('att_leave_request', 'att_leave_request_more', 'att_defaulter', 'att_defaulter_more', 'att_permission_request') as $tb) snapshot($tb, "staff_id='$PK'");

function clear_requests() { global $PK; foreach (array('att_leave_request_more', 'att_leave_request', 'att_defaulter_more', 'att_defaulter', 'att_permission_request') as $tb) q("DELETE FROM $tb WHERE staff_id='$PK'"); }
function put($family, $day, $kind, $status)
{
    global $PK;
    $cl = $kind === 'CL' ? 1 : 0; $el = $kind === 'EL' ? 1 : 0; $od = $kind === 'OD' ? 1 : 0; $lop = $kind === 'LOP' ? 1 : 0; $off = $kind === 'OFF' ? 1 : 0;
    if ($family === 'pre') {
        $id = ins('att_leave_request', array('request_id' => 940001, 'staff_id' => (string)$PK, 'staff_img' => '', 'leave_for' => 'single', 'from_date' => $day, 'to_date' => $day, 'l_session' => 'fullday', 'leave_type' => 'Personal', 'status' => $status, 'del' => 1));
        ins('att_leave_request_more', array('request_id' => $id, 'staff_id' => (string)$PK, 'req_date' => $day, 'r_session' => 'fullday', 'r_att' => $kind, 'm_att' => $kind, 'cl_days' => (string)$cl, 'el_days' => (string)$el, 'od_days' => (string)$od, 'lop_days' => (string)$lop, 'off_days' => (string)$off, 'status' => $status, 'del' => 1));
    } else {
        $id = ins('att_defaulter', array('request_id' => 940002, 'staff_id' => (string)$PK, 'staff_img' => '', 'leave_auth' => 'Others', 'leave_type' => 'Personal', 'leave_stype' => 'a', 'leave_for' => 'single', 'from_date' => $day, 'to_date' => $day, 'f_session' => 'fullday', 't_session' => 'fullday', 'status' => $status, 'del' => 1));
        ins('att_defaulter_more', array('request_id' => $id, 'staff_id' => (string)$PK, 'req_date' => $day, 'r_session' => 'fullday', 'a_matt' => $kind, 'a_eatt' => $kind, 'm_att' => $kind, 'e_att' => $kind, 'cl_days' => (string)$cl, 'el_days' => (string)$el, 'od_days' => (string)$od, 'lop_days' => (string)$lop, 'off_days' => (string)$off, 'status' => $status, 'del' => 1));
    }
}
function day_att($day, $rtype) { global $PK, $CODE, $LP; $a = modifiedAttendance($PK, $CODE, $day, $LP, getAttendance($PK, $CODE, $day, $LP), $rtype); return $a['m'] . '/' . $a['e']; }
/* expected day code for a request of $kind in $status, in mode $rtype, on a day whose own result is $base */
function expected($kind, $status, $rtype, $base)
{
    if ($status >= 2) return "$base/$base";                                   // rejected / cancelled: back to the attendance engine's own result
    $m = array('CL' => 'le', 'EL' => 'le', 'LOP' => 'a', 'OD' => 'p', 'OFF' => 'h');
    if ($status === 1) return $m[$kind] . '/' . $m[$kind];                    // approved: the approved attendance
    if ($rtype === 1) return "$base/$base";                                   // pending, payroll / admin reports: ignored until approved
    if ($kind === 'OD' || $kind === 'OFF') return "$base/$base";              // pending OD / OFF, staff-facing views: must NOT look approved (OD Present, OFF a day off)
    return $m[$kind] . '/' . $m[$kind];                                       // pending leave / LOP: shown with the pending colour as before (not Present)
}

/* ============================================================ A. the bug on an unfixed copy of the engine, and the fix */
$unfixed = file_get_contents($root . '/staff_attendance.php');
$unfixed = preg_replace('/\s*\$status_search_od=\$status_search;\s*\$status_search_od_df=\$status_search;\s*if\(\$rtype!=1\)\s*\{.*??
\s*\}?
/s', "
", $unfixed, 1, $removed);   // undo the fix: remove the OD-aware filters ...
$unfixed = str_replace(array('$status_search_od_df', '$status_search_od'), '$status_search', $unfixed);                                        // ... so the overlay queries use the plain filter again
if ($removed !== 1) { fwrite(STDERR, "cannot build the unfixed copy of the engine
"); exit(2); }
$unfixed_file = $root . '/zz_staff_attendance_unfixed.php'; file_put_contents($unfixed_file, $unfixed);
register_shutdown_function(function () use ($unfixed_file) { @unlink($unfixed_file); });
function probe($engine, $day, $rtype)
{
    global $PK, $CODE, $root, $fx;
    $code = 'chdir(' . var_export($root, true) . '); require ' . var_export($root . '/config.php', true) . '; require ' . var_export($engine, true) . '; date_default_timezone_set("Asia/Kolkata");'
          . '$lp=getLPTime(' . var_export($fx['cat'], true) . '); $a=modifiedAttendance(' . (int)$PK . ',' . var_export($CODE, true) . ',' . var_export($day, true) . ',$lp,getAttendance(' . (int)$PK . ',' . var_export($CODE, true) . ',' . var_export($day, true) . ',$lp),' . (int)$rtype . '); echo $a["m"]."/".$a["e"];';
    $p = proc_open(array(PHP_BINARY, '-d', 'display_errors=0', '-r', $code), array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes, $root);
    $o = stream_get_contents($pipes[1]); stream_get_contents($pipes[2]); proc_close($p); return trim($o);
}
clear_requests(); put('pre', $fx['abs'], 'OD', 0);
t('A1 REPRODUCTION (unfixed engine): a PENDING OD request makes the ABSENT day Present in the staff-facing mode', probe($unfixed_file, $fx['abs'], 0) === 'p/p', probe($unfixed_file, $fx['abs'], 0));
t('A2 FIXED engine: the same pending OD request leaves the absent day Absent', probe($root . '/staff_attendance.php', $fx['abs'], 0) === 'a/a', probe($root . '/staff_attendance.php', $fx['abs'], 0));
clear_requests(); put('def', $fx['abs'], 'OD', 0);
t('A3 REPRODUCTION (unfixed engine): a PENDING post-leave OD request also made the absent day Present', probe($unfixed_file, $fx['abs'], 0) === 'p/p');
t('A4 FIXED engine: ... and no longer does', probe($root . '/staff_attendance.php', $fx['abs'], 0) === 'a/a');
clear_requests();

/* ============================================================ B. every kind x status, both families, both modes, absent and punched day */
$bad = array(); $n = 0;
foreach (array('abs' => 'a', 'pre' => 'p') as $dayKey => $base) {
    $day = $fx[$dayKey];
    foreach (array('pre', 'def') as $family) foreach (array('CL', 'EL', 'LOP', 'OD', 'OFF') as $kind) foreach (array(0, 1, 2, 3) as $status) foreach (array(0, 1) as $rtype) {
        clear_requests(); put($family, $day, $kind, $status);
        $got = day_att($day, $rtype); $exp = expected($kind, $status, $rtype, $base); $n++;
        if ($got !== $exp) $bad[] = "$dayKey $family $kind status$status rtype$rtype: got $got expected $exp";
    }
}
clear_requests();
t("B1 all $n combinations (absent/punched day x pre-leave/post-leave x CL,EL,LOP,OD,OFF x pending/approved/rejected/cancelled x both modes) give the documented result", !$bad, array_slice($bad, 0, 6));
$pendingPresent = 0;
foreach (array('pre', 'def') as $family) foreach (array('CL', 'EL', 'LOP', 'OD', 'OFF') as $kind) { clear_requests(); put($family, $fx['abs'], $kind, 0); if (day_att($fx['abs'], 0) === 'p/p' || day_att($fx['abs'], 1) === 'p/p') $pendingPresent++; }
clear_requests();
t('B2 NO pending request of any kind turns an absent day into Present (either mode)', $pendingPresent === 0, $pendingPresent);
clear_requests(); put('pre', $fx['pre'], 'OD', 0);
t('B3 a legitimate punch is preserved: a pending OD on a punched day stays Present because of the punch', day_att($fx['pre'], 0) === 'p/p' && day_att($fx['pre'], 1) === 'p/p');
put('pre', $fx['pre'], 'OD', 2);
t('B4 ... and a rejected OD on a punched day does not disturb it', day_att($fx['pre'], 0) === 'p/p');
clear_requests();

/* ============================================================ C. cancelled / rejected leave leaves no stale status (the whole life cycle of one request) */
put('pre', $fx['abs'], 'OD', 0); $life = array(day_att($fx['abs'], 0));
$hid = (int)one("SELECT id FROM att_leave_request WHERE staff_id='$PK' ORDER BY id DESC LIMIT 1");
foreach (array(1, 3) as $to) { q("UPDATE att_leave_request SET status=$to WHERE id=$hid"); q("UPDATE att_leave_request_more SET status=$to WHERE request_id=$hid"); $life[] = day_att($fx['abs'], 0); }
t('C1 OD life cycle on an absent day: pending Absent -> approved Present -> cancelled Absent again (no stale Present)', $life === array('a/a', 'p/p', 'a/a'), $life);
clear_requests();

/* ============================================================ D. permission requests never mark Present */
$perm_bad = array();
foreach (array('abs' => 'a', 'pre' => 'p') as $dayKey => $base) foreach (array(0, 1, 2, 3) as $status) foreach (array(0, 1) as $rtype) {
    clear_requests();
    ins('att_permission_request', array('request_id' => 940003, 'staff_id' => (string)$PK, 'staff_img' => '', 'from_date' => $fx[$dayKey] . ' 10:00:00', 'to_date' => $fx[$dayKey] . ' 11:00:00', 'p_type' => 'Personal', 'status' => $status, 'del' => 1));
    if (day_att($fx[$dayKey], $rtype) !== "$base/$base") $perm_bad[] = "$dayKey status$status rtype$rtype: " . day_att($fx[$dayKey], $rtype);
}
clear_requests();
t('D1 a permission request (any status, either mode, absent or punched day) never changes the Present / Absent result', !$perm_bad, $perm_bad);

/* ============================================================ E. half-day: only the requested half is affected */
clear_requests();
$id = ins('att_leave_request', array('request_id' => 940004, 'staff_id' => (string)$PK, 'staff_img' => '', 'leave_for' => 'single', 'from_date' => $fx['abs'], 'to_date' => $fx['abs'], 'l_session' => 'forenoon', 'leave_type' => 'OD', 'status' => 0, 'del' => 1));
ins('att_leave_request_more', array('request_id' => $id, 'staff_id' => (string)$PK, 'req_date' => $fx['abs'], 'r_session' => 'forenoon', 'r_att' => 'OD', 'm_att' => 'OD', 'od_days' => '0.5', 'status' => 0, 'del' => 1));
t('E1 a pending forenoon OD does not make either half of an absent day Present', day_att($fx['abs'], 0) === 'a/a');
q("UPDATE att_leave_request_more SET status=1 WHERE request_id=$id"); q("UPDATE att_leave_request SET status=1 WHERE id=$id");
t('E2 once approved, only the forenoon becomes Present (the afternoon stays Absent)', day_att($fx['abs'], 0) === 'p/a', day_att($fx['abs'], 0));
clear_requests();

/* ============================================================ F. payroll and the mobile view */
t('F1 payroll attendance still reads approved requests only (modifiedAttendance(..., 1) in payroll_attendance_lib.php)', preg_match('/modifiedAttendance\([^;]*,\s*1\s*\)\s*;/', file_get_contents($root . '/payroll_attendance_lib.php')) === 1);
$mobile = function () use ($fx, $PK, $CODE) { $from = date('Y-m-d', strtotime($fx['abs'] . ' -1 day')); $to = date('Y-m-d', strtotime($fx['abs'] . ' +1 day'));
    $sess = array('stclguserid_login' => (string)$PK, 'stclgusername_login' => (string)$CODE, 'stclgusername_session_id' => '1', 'empuserauth_login' => 'Global', 'empuserid_login' => '0', 'empusername_login' => 'plock-mobile');
    $j = json_decode(app_run('mobile_api/staff_attendance.php', array('sid' => 'plkma' . bin2hex(random_bytes(6)), 'session' => $sess, 'get' => array('from' => $from, 'to' => $to))), true);
    $d = null; foreach (($j['days'] ?? array()) as $x) if ($x['date'] === $fx['abs']) $d = $x; return array($j, $d); };
clear_requests(); list($j0, $d0) = $mobile();
put('pre', $fx['abs'], 'OD', 0); list($j1, $d1) = $mobile();
// Staff-facing views run the LOP / weekly-off rule with pending requests included (calDefaulterPending(..., 0)) by design, so a neighbouring weekly-off day can read
// differently while a request is pending (display only, never Present; payroll / admin use approved only). So assert the requested day and the Present total.
t('F2 mobile attendance view: a pending OD request leaves that day Absent (both halves) and does NOT raise the Present total', $d0 && $d1 && $d1['forenoon'] === 'a' && $d1['afternoon'] === 'a' && $d1['status'] === $d0['status'] && $j1['totals']['present'] <= $j0['totals']['present']);
t('F3 payroll attendance calls calDefaulterPending with the approved-only flag (1)', preg_match('/calDefaulterPending\([^;]*,\s*1\s*\)\s*;/', file_get_contents($root . '/payroll_attendance_lib.php')) === 1);
clear_requests();

echo "\npending_od_attendance_test: $pass passed, $fail failed\n";
exit($fail ? 1 : 0);
