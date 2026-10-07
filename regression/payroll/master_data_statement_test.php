<?PHP
/*
 * Regression test: master-data changes must flow into an OPEN payroll's Salary Statement, and a CLOSED payroll must stay frozen.
 * Covers: original LOP, Payroll Setup (basic_setup_payroll_tb), salary components (salary_tb), resignation (staff_profile_tb.releaving_date,
 * the "Resignation Date" of the staff profile), joining date, employee isolation, month isolation, stored (downstream) values and closed payroll.
 * Expected values come from the EXISTING rules in salary_statement.php (no new formula): LOP days = a_llp (+ the days from the resignation date to the
 * end of the payroll period when the date falls inside it), LOP deduction = round(days * gross / scheduled days), PF = fixed amount at or above the salary
 * limit else percentage of Earning Pay, and an employee whose resignation date is before the payroll period start (26-Aug for payroll_start 26) is not part of that month.
 *
 * Host PHP, DISPOSABLE database only (name must end in _test):   php regression/payroll/master_data_statement_test.php
 * Optional environment: DB_HOST DB_NAME DB_USER DB_PASSWORD  MDT_MONTH MDT_OTHER_MONTH MDT_STAFF_A MDT_STAFF_B MDT_CATEGORY
 * It restores the payroll, profile, salary and setup rows it changes and removes the log_tb rows it caused.
 */
require __DIR__ . '/_payroll_test_lib.php';

$M = getenv('MDT_MONTH') ?: '2026-09-01';
$M2 = getenv('MDT_OTHER_MONTH') ?: '2026-07-01';
$SA = getenv('MDT_STAFF_A') ?: '10001';
$SB = getenv('MDT_STAFF_B') ?: '10002';
$CAT = getenv('MDT_CATEGORY') ?: '253';

$pidA = one("SELECT id FROM staff_profile_tb WHERE staff_id='" . esc($SA) . "' AND del=1");
$pidB = one("SELECT id FROM staff_profile_tb WHERE staff_id='" . esc($SB) . "' AND del=1");
if (!$pidA || !$pidB) { fwrite(STDERR, "test employees not found\n"); exit(2); }
$setupId = one("SELECT att_category FROM staff_profile_tb WHERE id='$pidA'");
$months = "'$M','$M2'";
$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb");
snapshot('staff_payroll_tb', "payroll_month IN ($months)");
snapshot('staff_payroll_log', "payroll_month IN ($months)");
snapshot('staff_profile_tb', "id IN ('$pidA','$pidB')");
snapshot('salary_tb', "staff_id IN ('$pidA','$pidB')");
snapshot('basic_setup_payroll_tb', "id='$setupId'");
register_shutdown_function('restore_all');

$setup = rowsOf("SELECT * FROM basic_setup_payroll_tb WHERE id='$setupId'")[0];
$pstart = (int)$setup['payroll_start'];
t('test data: payroll type uses day counting by days (day_type != 1) and a fixed pay start day', $setup['day_type'] != '1' && $pstart > 1, array($setup['day_type'], $pstart));

/* period end of a payroll month, exactly as salary_statement.php builds it */
function period_end($month, $pstart) { $start = date('Y-m', strtotime($month . ' -1 month')) . '-' . $pstart; return date('Y-m-d', strtotime(date('Y-m-d', strtotime($start)) . ' +1 month -1 day')); }
function reset_state()
{
    global $M, $M2, $pidA, $pidB, $months;
    restore_all();
    q("DELETE FROM staff_payroll_log WHERE payroll_month IN ($months) AND payroll_type='Salary'");
    foreach (array($M, $M2) as $m) q("UPDATE staff_payroll_tb SET a_llp='2', f_llp='', del=1 WHERE staff_id IN ('$pidA','$pidB') AND payroll_month='$m'");
}
function st($month) { global $CAT; return statement($month, $CAT); }
function pay($month, $pid) { return rowsOf("SELECT id,del,a_llp,f_llp,scheduled_days,total_amount,lop_amount,pf_amount,net_pay FROM staff_payroll_tb WHERE staff_id='$pid' AND payroll_month='$month' ORDER BY id")[0] ?? null; }
function same_except($a, $b, $skip) { foreach ($skip as $s) { unset($a[$s], $b[$s]); } return $a == $b; }

/* ===== 1. baseline: original LOP ===== */
reset_state();
$base = st($M); $baseJul = st($M2);
$a0 = $base[$SA] ?? null; $b0 = $base[$SB] ?? null;
t('baseline rows found for A and B in both months', $a0 && $b0 && isset($baseJul[$SA]), array_keys($base));
$prA = pay($M, $pidA); $gross = (float)$prA['total_amount']; $sched = (float)$prA['scheduled_days'];
t('baseline LOP = original LOP (a_llp 2)', $a0['LOP'] == expected_lop($gross, $sched, 2), array($a0['LOP'], expected_lop($gross, $sched, 2)));
t('baseline PF is the fixed PF amount (salary at/above the PF limit)', $a0['P.F'] == (float)$setup['pf_amount'] && $b0['P.F'] == (float)$setup['pf_amount'], array($a0['P.F'], $setup['pf_amount']));

/* ===== 2. Payroll Setup (global to the payroll type) ===== */
reset_state(); q("UPDATE basic_setup_payroll_tb SET pf_amount='1500' WHERE id='$setupId'");
$s = st($M);
t('Payroll Setup: PF amount change reaches PF of both employees using that payroll type', $s[$SA]['P.F'] == 1500 && $s[$SB]['P.F'] == 1500, array($s[$SA]['P.F'], $s[$SB]['P.F']));
t('Payroll Setup: Net Pay follows the PF change', abs($s[$SA]['Net Pay'] - ($a0['Net Pay'] + 300)) < 1, array($a0['Net Pay'], $s[$SA]['Net Pay']));
t('Payroll Setup: the stored staff_payroll_tb.pf_amount is refreshed (downstream reports)', (float)pay($M, $pidA)['pf_amount'] == 1500);

reset_state(); q("UPDATE basic_setup_payroll_tb SET pf_percentage='10', salary_limit='100000000' WHERE id='$setupId'");
$s = st($M);
t('Payroll Setup: PF percentage applies below the PF salary limit', $s[$SA]['P.F'] == round($s[$SA]['Earning Pay'] * 10 / 100) && $s[$SB]['P.F'] == round($s[$SB]['Earning Pay'] * 10 / 100), array($s[$SA]['P.F'], $s[$SA]['Earning Pay']));

reset_state(); q("UPDATE basic_setup_payroll_tb SET pf_calculation='0' WHERE id='$setupId'");
$s = st($M);
t('Payroll Setup: PF switched off removes PF', $s[$SA]['P.F'] == 0 && $s[$SB]['P.F'] == 0, $s[$SA]['P.F']);

reset_state(); q("UPDATE basic_setup_payroll_tb SET hra_allowance='0' WHERE id='$setupId'");
$s = st($M);
$hra = (float)one("SELECT hra_allowance FROM salary_tb WHERE staff_id='$pidA' AND del=1 AND from_date<='$M' AND (to_date>='$M' OR to_date='0000-00-00') ORDER BY id DESC LIMIT 1");
t('Payroll Setup: salary component switched off (HRA) leaves gross wages without it', $s[$SA]['HRA'] == 0 && abs($s[$SA]['Gross Wages'] - ($a0['Gross Wages'] - $hra)) < 1, array($hra, $a0['Gross Wages'], $s[$SA]['Gross Wages']));

/* ===== 3. Salary setup (salary_tb) ===== */
reset_state();
$salId = one("SELECT id FROM salary_tb WHERE staff_id='$pidA' AND del=1 AND from_date<='$M' AND (to_date>='$M' OR to_date='0000-00-00') ORDER BY id DESC LIMIT 1");
q("UPDATE salary_tb SET hra_allowance=hra_allowance+1000 WHERE id='$salId'");
$s = st($M);
t('Salary setup: HRA +1000 raises HRA and gross wages of that employee by exactly 1000', $s[$SA]['HRA'] == $a0['HRA'] + 1000 && $s[$SA]['Gross Wages'] == $a0['Gross Wages'] + 1000, array($a0['HRA'], $s[$SA]['HRA']));
t('Salary setup: the other employee is unchanged', same_except($s[$SB], $b0, array()), array($b0, $s[$SB]));

/* ===== 4. Resignation date (staff_profile_tb.releaving_date) ===== */
$pend = period_end($M, $pstart);
function lop_with_resignation($rel, $a, $gross, $sched, $pend)
{
    $days = $a;
    if ($rel < $pend) $days += (new DateTime($pend))->diff(new DateTime($rel))->days;   // existing rule: days after the resignation date up to the period end
    return expected_lop($gross, $sched, $days);
}
foreach (array('2026-09-02', '2026-09-10', '2026-09-24', $pend, '2026-09-30', '2026-10-15') as $rel) {
    reset_state(); q("UPDATE staff_profile_tb SET releaving_date='$rel' WHERE id='$pidA'");
    $s = st($M);
    t("resignation $rel: listed, LOP follows the existing rule", isset($s[$SA]) && $s[$SA]['LOP'] == lop_with_resignation($rel, 2, $gross, $sched, $pend), array($s[$SA]['LOP'] ?? null, lop_with_resignation($rel, 2, $gross, $sched, $pend)));
    t("resignation $rel: other employee unchanged", same_except($s[$SB], $b0, array()), array($b0, $s[$SB]));
    $jul = st($M2);
    t("resignation $rel: same employee in another month unchanged", $jul[$SA] == $baseJul[$SA], array_diff_assoc($jul[$SA], $baseJul[$SA]) + array('was' => array_diff_assoc($baseJul[$SA], $jul[$SA])));
    t("resignation $rel: stored lop_amount / net_pay refreshed", isset($s[$SA]) && abs((float)pay($M, $pidA)['lop_amount'] - $s[$SA]['LOP']) < 1 && abs((float)pay($M, $pidA)['net_pay'] - $s[$SA]['Net Pay']) < 0.1, array(pay($M, $pidA), $s[$SA]));
}
foreach (array('2026-08-25', '2026-08-15') as $rel) {     // before the payroll period start (payroll_start 26: 26-Aug): not part of that month's payroll; 26-Aug..01-Sep are covered by resignation_period_statement_test.php
    reset_state(); q("UPDATE staff_profile_tb SET releaving_date='$rel' WHERE id='$pidA'");
    $s = st($M);
    t("resignation $rel: not listed in the statement and its payroll row is hidden (no stale stored amount stays visible)", !isset($s[$SA]) && pay($M, $pidA)['del'] == '0', array(isset($s[$SA]), pay($M, $pidA)['del']));
    t("resignation $rel: other employee unchanged", same_except($s[$SB], $b0, array()));
    q("UPDATE staff_profile_tb SET releaving_date='0000-00-00' WHERE id='$pidA'");     // the date is corrected / cleared
    $s = st($M);
    t("resignation $rel then cleared: back to the original payroll with the original attendance (row restored, not an empty row)", $s[$SA] == $a0 && pay($M, $pidA)['del'] == '1' && pay($M, $pidA)['a_llp'] == '2', array($s[$SA] ?? null, $a0, pay($M, $pidA)));
    t("resignation $rel then cleared: no duplicate payroll row for the month", (int)one("SELECT COUNT(*) FROM staff_payroll_tb WHERE staff_id='$pidA' AND payroll_month='$M'") == 1);
}
/* payroll_start 26: the September period is 26-Aug .. 25-Sep, so a resignation on 26-Aug or 01-Sep is INSIDE it (the employee is listed and paid
   for the days worked); 15-Aug and 25-Aug (above) are before it. payroll_start 1 is tested separately in resignation_period_statement_test.php. */
foreach (array('2026-08-26', '2026-09-01') as $rel) {
    reset_state(); q("UPDATE staff_profile_tb SET releaving_date='$rel' WHERE id='$pidA'");
    $s = st($M);
    t("resignation $rel (inside the period): listed and the payroll row stays visible", isset($s[$SA]) && pay($M, $pidA)['del'] == '1', array(isset($s[$SA]), pay($M, $pidA)));
    t("resignation $rel (inside the period): other employee unchanged", same_except($s[$SB], $b0, array()));
}
reset_state(); q("UPDATE staff_profile_tb SET releaving_date='2026-09-10' WHERE id='$pidA'");
st($M); q("UPDATE staff_profile_tb SET releaving_date='2026-09-20' WHERE id='$pidA'");
$s = st($M);
t('resignation date changed 09-10 -> 09-20: LOP follows the new date', $s[$SA]['LOP'] == lop_with_resignation('2026-09-20', 2, $gross, $sched, $pend), $s[$SA]['LOP']);

/* ===== 5. joining date and employee isolation (a mid-period joiner must not change anybody else) ===== */
reset_state(); $allBase = st($M);
$joiner = ''; $keys = array_keys($allBase);                         /* the first listed employee with LOP below gross (so a joining adjustment shows) and a next row: its value used to leak into that row */
foreach ($keys as $i => $k) { if ($i < count($keys) - 1 && $allBase[$k]['LOP'] + 1 < $allBase[$k]['Gross Wages']) { $joiner = (string)$k; break; } }
$pidJ = one("SELECT id FROM staff_profile_tb WHERE staff_id='" . esc($joiner) . "' AND del=1");
snapshot('staff_profile_tb', "id='$pidJ'");
q("UPDATE staff_profile_tb SET joined_date='2026-09-10' WHERE id='$pidJ'");
$s = st($M);
$others_ok = true; $bad = array();
foreach ($allBase as $sid => $row) { if ((string)$sid === $joiner) continue; if ($s[$sid] != $row) { $others_ok = false; $bad[] = $sid; } }
t('joining date inside the period changes that employee (joining adjustment)', $s[$joiner]['LOP'] > $allBase[$joiner]['LOP'], array($allBase[$joiner]['LOP'], $s[$joiner]['LOP']));
t('joining date of one employee changes NO other employee (no value carried over to the next row)', $others_ok, $bad);

/* ===== 6. Modified LOP still replaces the original ===== */
reset_state(); q("UPDATE staff_payroll_tb SET f_llp='0' WHERE id='" . pay($M, $pidA)['id'] . "'");
$s = st($M);
t('Modified LOP 0 is an explicit zero (not "empty") and replaces the original LOP', $s[$SA]['LOP'] == 0, $s[$SA]['LOP']);
reset_state(); q("UPDATE staff_payroll_tb SET f_llp='1' WHERE id='" . pay($M, $pidA)['id'] . "'");
$s = st($M);
t('Modified LOP 1 replaces the original (2), not added to it', $s[$SA]['LOP'] == expected_lop($gross, $sched, 1) && same_except($s[$SB], $b0, array()), $s[$SA]['LOP']);

/* ===== 7. CLOSED payroll stays frozen whatever changes ===== */
reset_state(); st($M);
q("UPDATE staff_payroll_log SET payroll_complete=1 WHERE payroll_month='$M' AND payroll_type='Salary'");
$frozen = st($M); $frozenDb = array(pay($M, $pidA), pay($M, $pidB));
q("UPDATE basic_setup_payroll_tb SET pf_amount='1500', hra_allowance='0' WHERE id='$setupId'");
q("UPDATE salary_tb SET hra_allowance=hra_allowance+1000 WHERE id='$salId'");
q("UPDATE staff_payroll_tb SET f_llp='1' WHERE staff_id='$pidA' AND payroll_month='$M'");
q("UPDATE staff_profile_tb SET releaving_date='2026-09-10' WHERE id='$pidA'");
$after = st($M);
t('closed payroll: statement unchanged after Payroll Setup, salary, Modified LOP and resignation changes', $frozen[$SA] == $after[$SA] && $frozen[$SB] == $after[$SB], array($frozen[$SA], $after[$SA]));
$afterDb = array(pay($M, $pidA), pay($M, $pidB)); $afterDb[0]['f_llp'] = $frozenDb[0]['f_llp'];
t('closed payroll: nothing is written to the stored payroll rows by viewing it', $afterDb == $frozenDb, array($frozenDb, $afterDb));
q("UPDATE staff_profile_tb SET releaving_date='2026-08-15' WHERE id='$pidA'");
$after = st($M);
t('closed payroll: an employee whose resignation date now precedes the month is still shown and not hidden', isset($after[$SA]) && pay($M, $pidA)['del'] == '1', pay($M, $pidA));

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
