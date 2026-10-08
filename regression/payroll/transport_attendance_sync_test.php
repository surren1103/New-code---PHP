<?PHP
/*
 * Regression test: Staff Transport Attendance (staff_att_transport.php) <-> attendance. When a transport arrival/departure time is added, changed or
 * removed, the attendance derived from it (Present / Late / Permission, permission count, LOP) must follow - everywhere, for that employee and that date.
 *
 * Findings behind the fix: the live engine (getAttendance -> Staff Portal calendar, dashboard, mobile API) reads staff_att_transport_tb on every call, so it
 * always follows the saved time. The STORED payroll attendance snapshot (staff_payroll_tb a_present/a_late/a_permission/a_absent/a_llp + att_statement,
 * read by the salary statement, payroll reports and payslips) is written only by the payroll generator, so it stayed stale after a transport change.
 * The fix refreshes that snapshot (same code as the generator: payroll_attendance_lib.php) for the affected employee and payroll month only.
 *
 * Employee under test: pk 1802 (code 40013, policy 27 "Academic Policy": schedule 08:00-17:00, late 10 min, permission 60 min, 2 free permissions a
 * month, then 0.5 LOP each), date 2026-08-28 (payroll month 2026-09-01). Punches are 08:30 in / 17:05 out; 26 and 27 Aug carry the same punches.
 *
 * Host PHP, DISPOSABLE database only (name must end in _test):   php regression/payroll/transport_attendance_sync_test.php
 * The transport rows are saved through the real page (staff_att_transport.php), the snapshot is generated with the real endpoint
 * (generate_payroll_more.php), the live result is the real getAttendance. Restores every row it touches.
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';

$PK = 1802; $CODE = '40013'; $OTHER = 1501;
$DATE = '2026-08-28'; $PMONTH = '2026-09-01'; $BIO = '999001'; $PT = 'punchtimedetails_20262';
if (one("SELECT staff_id FROM staff_profile_tb WHERE id=$PK") !== $CODE) { fwrite(STDERR, "test employee not found\n"); exit(2); }
$cat = (string)one("SELECT att_category FROM staff_profile_tb WHERE id=$PK");
$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb");
$aiT = (int)one("SELECT AUTO_INCREMENT FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='staff_att_transport_tb'");
$aiP = (int)one("SELECT AUTO_INCREMENT FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='$PT'");
snapshot('staff_att_transport_tb', "attendance_date='$DATE'");
snapshot('staff_profile_tb', "id=$PK");
snapshot($PT, "tktno='$BIO'");
snapshot('staff_payroll_tb', "staff_id IN ($PK,$OTHER) AND payroll_month='$PMONTH'");
snapshot('staff_payroll_log', "payroll_month='$PMONTH' AND payroll_type='Salary'");
register_shutdown_function(function () use ($aiT, $aiP, $PT) {
    restore_all();
    q("SET SESSION sql_mode=''");
    q("ALTER TABLE staff_att_transport_tb AUTO_INCREMENT=$aiT");
    q("ALTER TABLE $PT AUTO_INCREMENT=$aiP");
});

/* ---- helpers ---- */
function punch($date, $in, $out) { global $PT, $BIO; q("DELETE FROM $PT WHERE tktno='$BIO' AND p_date LIKE '$date%'"); if ($in) q("INSERT INTO $PT (ptid,tktno,hhmm,tmmm,hh_mm,flag,p_date,sno,in_out) VALUES ('t','$BIO','','','','1','$date $in',1,'I')"); if ($out) q("INSERT INTO $PT (ptid,tktno,hhmm,tmmm,hh_mm,flag,p_date,sno,in_out) VALUES ('t','$BIO','','','','1','$date $out',2,'O')"); }
function generate() { global $PK, $PMONTH; return page('generate_payroll_more.php', array('flag' => 1, 's_staff' => $PK, 'pmonth' => strtotime($PMONTH), 'id' => 0)); }
function snap($pk = null) { global $PK, $PMONTH; $pk = $pk ?: $PK; $r = rowsOf("SELECT * FROM staff_payroll_tb WHERE staff_id=$pk AND payroll_month='$PMONTH' AND del=1"); return $r ? $r[0] : null; }
function live($date = null) { global $PK, $CODE, $DATE, $cat; return json_decode(app_run('x', array('fn' => 'attendance', 'fnargs' => array($PK, $CODE, $date ?: $DATE, $cat))), true); }
/* save one vehicle through the real transport page (same POST the form sends) */
function save_transport($arrTime, $arrStaff, $depTime = '00:00:00', $depStaff = '')
{
    global $DATE;
    static $n = 0;
    $id = one("SELECT id FROM staff_att_transport_tb WHERE attendance_date='$DATE' AND transport_number='1' AND del=1");
    return page('staff_att_transport.php', array('Submit' => 'Update', 'form_reset' => 'tok' . (++$n) . mt_rand(), 'staff_tran_id' => array($id ?: ''), 'transport_number' => array('1'),
        'attendance_date' => date('d-m-Y', strtotime($DATE)), 'arrival_time' => array($arrTime), 'arrival_driver' => array('0'), 'arrival_staff' => array($arrStaff),
        'departure_time' => array($depTime), 'departure_driver' => array('0'), 'departure_staff' => array($depStaff)));
}
function nrows() { global $DATE; return (int)one("SELECT COUNT(*) FROM staff_att_transport_tb WHERE attendance_date='$DATE'"); }
function d($a, $b) { return round((float)$a - (float)$b, 2); }
/* the snapshot delta of every attendance figure against a baseline row */
function delta($s, $b) { return array('present' => d($s['a_present'], $b['a_present']), 'late' => d($s['a_late'], $b['a_late']), 'perm' => d($s['a_permission'], $b['a_permission']), 'absent' => d($s['a_absent'], $b['a_absent']), 'lop' => d($s['a_llp'], $b['a_llp'])); }

/* ---- fixture: biometric id, punches, no transport, an open generated payroll ---- */
q("UPDATE staff_profile_tb SET staff_bio_id='$BIO' WHERE id=$PK");
foreach (array('2026-08-26', '2026-08-27', $DATE) as $dt) punch($dt, '08:30:00', '17:05:00');
q("DELETE FROM staff_att_transport_tb WHERE attendance_date='$DATE'");
q("UPDATE staff_payroll_log SET payroll_complete=0 WHERE payroll_month='$PMONTH' AND payroll_type='Salary'");
if (!one("SELECT COUNT(*) FROM staff_payroll_log WHERE payroll_month='$PMONTH' AND payroll_type='Salary'")) { fwrite(STDERR, "no Salary payroll log row for $PMONTH\n"); exit(2); }

/* ================= Scenario 0: no transport -> schedule 08:00 -> punch 08:30 is a Permission; 26/27 too ================= */
generate();
$base = snap();
$lv = live();
t('S0 no transport: portal (live) shows Permission for the 08:30 punch against the 08:00 schedule', $lv['m'] === 'pe' && $lv['time'][1] === '08:00:00', $lv);
t('S0 baseline snapshot generated for the employee (3 punched days: 3 permissions)', $base && (float)$base['a_permission'] === 3.0, $base);

/* ================= Scenario 1: Present -> Late / Permission ================= */
/* 1a. the transport time is first entered as 08:45: 08:30 is on time, 28 Aug turns Present */
$out = save_transport('08:45:00', $CODE);
$s = snap(); $lv = live(); $dl = delta($s, $base);
t('S1 initial transport 08:45 saved (one row for the date)', nrows() === 1);
t('S1 initial transport: calculation uses the transport time as the in-time (portal live: Present)', $lv['m'] === 'p' && $lv['time'][1] === '08:45:00', $lv);
t('S1 initial transport: the snapshot is recalculated at once - permission 3 -> 2, no LOP for permission', $dl['perm'] === -1.0 && $dl['present'] === 0.0 && (float)$s['a_permission'] === 2.0, array($dl, $s['a_permission']));
t('S1 initial transport: permission LOP removed (2 permissions are within the 2 free ones)', $dl['lop'] === -0.5, $dl);
t('S1 the page tells the user the payroll attendance was recalculated', strpos($out, 'Payroll attendance recalculated for: ' . $CODE) !== false);
$p45 = snap();

/* 1b. the time is modified to 08:20 (bus arrival 08:20): the 08:30 punch is now 10 min late -> Late */
save_transport('08:20:00', $CODE);
$s = snap(); $lv = live(); $dl = delta($s, $p45);
t('S1 transport modified to 08:20: portal (live) shows Late', $lv['m'] === 'la' && $lv['time'][1] === '08:20:00', $lv);
t('S1 transport modified to 08:20: stored late count +1 (Present -> Late)', $dl['late'] === 1.0, $dl);
t('S1 transport modified to 08:20: the day is still worked (present unchanged), no permission change, no LOP change', $dl['present'] === 0.0 && $dl['perm'] === 0.0 && $dl['lop'] === 0.0 && $dl['absent'] === 0.0, $dl);
t('S1 att_statement JSON follows (late_days)', json_decode($s['att_statement'], true)['late_days'] == $s['a_late'], $s['att_statement']);

/* 1c. the time is modified to 08:00: the 08:30 punch is 30 min late -> Permission (3rd of the month: 1 over the free 2 -> 0.5 LOP) */
save_transport('08:00:00', $CODE);
$s = snap(); $lv = live(); $dl = delta($s, $p45);
t('S1 transport modified to 08:00: portal (live) shows Permission', $lv['m'] === 'pe', $lv);
t('S1 transport modified to 08:00: stored permission count +1 (Present -> Permission)', $dl['perm'] === 1.0 && $dl['late'] === 0.0, $dl);
t('S1 permission balance: 3rd permission of the month costs 0.5 LOP', $dl['lop'] === 0.5, $dl);
$pperm = snap();

/* ================= Scenario 2: Late / Permission -> Present (reverse update) ================= */
save_transport('08:45:00', $CODE);
$s = snap(); $lv = live();
t('S2 reverse update to 08:45: portal (live) shows Present again', $lv['m'] === 'p', $lv);
t('S2 reverse update: stored permission/late/LOP are back to the Present figures', d($s['a_permission'], $p45['a_permission']) === 0.0 && d($s['a_late'], $p45['a_late']) === 0.0 && d($s['a_llp'], $p45['a_llp']) === 0.0 && d($s['a_present'], $p45['a_present']) === 0.0, array($s, $p45));
t('S2 reverse update: permission count dropped by 1 against the Permission state', d($pperm['a_permission'], $s['a_permission']) === 1.0, array($pperm['a_permission'], $s['a_permission']));

/* ================= Scenario 3: Absent / missing transport ================= */
/* 3a. the transport is cleared (time 00:00 = no transport): attendance falls back to the schedule -> Permission again, snapshot follows */
save_transport('00:00:00', $CODE);
$s = snap(); $lv = live();
t('S3 transport cleared (00:00): portal (live) falls back to the schedule 08:00 and shows Permission', $lv['m'] === 'pe' && $lv['time'][1] === '08:00:00', $lv);
t('S3 transport cleared: snapshot equals the no-transport baseline again', d($s['a_permission'], $base['a_permission']) === 0.0 && d($s['a_llp'], $base['a_llp']) === 0.0 && d($s['a_late'], $base['a_late']) === 0.0, array($s, $base));
/* 3b. added later (employee added to the vehicle list after the row existed) */
save_transport('08:45:00', '');
$s0 = snap();
t('S3 vehicle saved without the employee: no effect on the employee', d($s0['a_permission'], $base['a_permission']) === 0.0 && live()['m'] === 'pe', array($s0['a_permission'], live()['m']));
save_transport('08:45:00', $CODE);
$s = snap();
t('S3 employee added to the vehicle later: recalculated to Present', live()['m'] === 'p' && d($s['a_permission'], $base['a_permission']) === -1.0, array(live()['m'], $s['a_permission']));
/* 3c. deleted (employee removed from the vehicle): back to the schedule */
save_transport('08:45:00', '');
$s = snap();
t('S3 employee removed from the vehicle: back to Permission against the schedule', live()['m'] === 'pe' && d($s['a_permission'], $base['a_permission']) === 0.0 && d($s['a_llp'], $base['a_llp']) === 0.0, array(live()['m'], $s['a_permission']));
/* 3d. a day with no punch stays Absent whatever the transport says (absence is never created or hidden by a transport edit) */
$ab0 = snap();
punch($DATE, '', '');
generate();
$abBase = snap();
save_transport('08:45:00', $CODE);
$s = snap();
t('S3 no punch that day: Absent, and a transport time does not turn it into Present', live()['m'] === 'a' && live()['e'] === 'a', live());
t('S3 no punch that day: stored absent/present figures unchanged by the transport save', d($s['a_absent'], $abBase['a_absent']) === 0.0 && d($s['a_present'], $abBase['a_present']) === 0.0, array($s, $abBase));
punch($DATE, '08:30:00', '17:05:00');

/* ================= Isolation, safety ================= */
generate();
save_transport('08:45:00', $CODE);
$o1 = snap($OTHER);
save_transport('08:20:00', $CODE);
$o2 = snap($OTHER);
t('Isolation: another employee\'s snapshot is untouched (including updated_dt)', $o1 == $o2, array($o1, $o2));
$other_dates = rowsOf("SELECT id, payroll_month, a_present, a_late, a_permission FROM staff_payroll_tb WHERE staff_id=$PK AND payroll_month<>'$PMONTH' ORDER BY id");
save_transport('08:00:00', $CODE);
t('Isolation: the same employee\'s other payroll months are untouched', $other_dates == rowsOf("SELECT id, payroll_month, a_present, a_late, a_permission FROM staff_payroll_tb WHERE staff_id=$PK AND payroll_month<>'$PMONTH' ORDER BY id"));

$before = snap();
q("UPDATE staff_payroll_log SET payroll_complete=1 WHERE payroll_month='$PMONTH' AND payroll_type='Salary'");
$out = save_transport('08:45:00', $CODE);
$after = snap();
t('Closed payroll: the closed month is not recalculated (snapshot unchanged)', $before == $after && strpos($out, 'Payroll attendance recalculated') === false, array($before['a_permission'], $after['a_permission']));
t('Closed payroll: the transport time itself is still saved and the portal (live) reflects it', one("SELECT arrival_time FROM staff_att_transport_tb WHERE attendance_date='$DATE' AND transport_number='1'") === '08:45:00' && live()['m'] === 'p');
q("UPDATE staff_payroll_log SET payroll_complete=0 WHERE payroll_month='$PMONTH' AND payroll_type='Salary'");

save_transport('08:20:00', $CODE);
t('Unchanged save: re-saving the same values does not recalculate anyone', strpos(save_transport('08:20:00', $CODE), 'Payroll attendance recalculated') === false);

q("DELETE FROM staff_payroll_tb WHERE staff_id=$PK AND payroll_month='$PMONTH'");
save_transport('08:20:00', $CODE);
t('Not generated yet: nothing is created by a transport save (the generator will use the live time)', snap() === null);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
