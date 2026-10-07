<?PHP
/*
 * Regression test: a resignation date (staff_profile_tb.releaving_date) decides who is part of a payroll month by the PAYROLL PERIOD,
 * not by the calendar month, when the payroll type's payroll_start is not 1 (payroll_start 26: the September payroll covers
 * 26-Aug .. 25-Sep). Somebody who left between 26-Aug and 1-Sep worked part of that period and must be listed and paid for those days.
 *
 * Expected values come from the EXISTING rules (nothing new is invented here):
 *   listed        = no resignation, or releaving_date >= period start (payroll_start > 1); releaving_date > 1st of the month otherwise
 *   LOP days      = a_llp + days from the resignation date to the period end (only when the date is inside the period, day_type != 1,
 *                   and no Modified LOP f_llp has been entered)
 *   LOP deduction = round(LOP days * gross / scheduled_days), gross when LOP days >= scheduled_days
 *
 * Host PHP, DISPOSABLE database only (name must end in _test):   php regression/payroll/resignation_period_statement_test.php
 * Optional environment: DB_HOST DB_NAME DB_USER DB_PASSWORD  RPT_MONTH RPT_STAFF_A RPT_STAFF_B RPT_CATEGORY
 * Restores every row it changes.
 */
require __DIR__ . '/_payroll_test_lib.php';

$M = getenv('RPT_MONTH') ?: '2026-09-01';
$SA = getenv('RPT_STAFF_A') ?: '10001';
$SB = getenv('RPT_STAFF_B') ?: '10002';
$CAT = getenv('RPT_CATEGORY') ?: '253';

$pidA = one("SELECT id FROM staff_profile_tb WHERE staff_id='" . esc($SA) . "' AND del=1");
$pidB = one("SELECT id FROM staff_profile_tb WHERE staff_id='" . esc($SB) . "' AND del=1");
if (!$pidA || !$pidB) { fwrite(STDERR, "test employees not found\n"); exit(2); }
$setupId = one("SELECT att_category FROM staff_profile_tb WHERE id='$pidA'");
$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb");
snapshot('staff_payroll_tb', "payroll_month='$M'");
snapshot('staff_payroll_log', "payroll_month='$M'");
snapshot('staff_profile_tb', "id IN ('$pidA','$pidB')");
snapshot('basic_setup_payroll_tb', "id='$setupId'");
register_shutdown_function('restore_all');

$setup = rowsOf("SELECT * FROM basic_setup_payroll_tb WHERE id='$setupId'")[0];
$pstart = (int)$setup['payroll_start'];
t('test data: payroll_start is 26 (a period that starts in the previous month) and day_type is not 1', $pstart == 26 && $setup['day_type'] != '1', array($pstart, $setup['day_type']));
$PS = '2026-08-26'; $PE = '2026-09-25';

function reset_state()
{
    global $M, $pidA, $pidB;
    restore_all();
    q("DELETE FROM staff_payroll_log WHERE payroll_month='$M' AND payroll_type='Salary'");
    q("UPDATE staff_payroll_tb SET a_llp='0', f_llp='', del=1 WHERE staff_id IN ('$pidA','$pidB') AND payroll_month='$M'");
}
function st() { global $M, $CAT; return statement($M, $CAT); }
function payrows($pid) { global $M; return rowsOf("SELECT id,del,a_llp,f_llp,scheduled_days,total_amount,lop_amount,join_releave FROM staff_payroll_tb WHERE staff_id='$pid' AND payroll_month='$M' ORDER BY id"); }
function days_after($rel, $end) { return (new DateTime($end))->diff(new DateTime($rel))->days; }

reset_state();
$base = st();
$gross = (float)payrows($pidA)[0]['total_amount']; $sched = (float)payrows($pidA)[0]['scheduled_days'];
t('baseline: employee A and B listed, no deduction', isset($base[$SA]) && isset($base[$SB]) && $base[$SA]['LOP'] == 0, $base[$SA] ?? null);
t('baseline: gross wages and scheduled days are usable', $gross > 0 && $sched == 31, array($gross, $sched));

/* ---- matrix: payroll_start 26, September ---- */
$dates = array('0000-00-00', '2026-08-15', '2026-08-25', '2026-08-26', '2026-08-27', '2026-08-28', '2026-08-29', '2026-08-30', '2026-08-31',
               '2026-09-01', '2026-09-03', '2026-09-09', '2026-09-15', '2026-09-25', '2026-09-30', '2026-10-15');
foreach ($dates as $rel) {
    reset_state();
    q("UPDATE staff_profile_tb SET releaving_date='$rel' WHERE id='$pidA'");
    $s = st();
    $listed = ($rel == '0000-00-00' || $rel >= $PS);
    $rows = payrows($pidA);
    t("releaving $rel: " . ($listed ? 'listed' : 'not listed'), isset($s[$SA]) === $listed, array(isset($s[$SA]), $listed));
    if ($listed) {
        $days = ($rel != '0000-00-00' && $rel < $PE) ? days_after($rel, $PE) : 0;
        $exp = expected_lop($gross, $sched, $days);
        t("releaving $rel: existing deduction rule applies ($days LOP days)", isset($s[$SA]) && $s[$SA]['LOP'] == $exp, array($s[$SA]['LOP'] ?? null, $exp));
        t("releaving $rel: Earning Pay = gross - LOP and Net Pay follows", isset($s[$SA]) && abs($s[$SA]['Earning Pay'] - ($gross - $exp)) < 1 && abs($s[$SA]['Net Pay'] - ($s[$SA]['Earning Pay'] + $s[$SA]['Advance'] - $s[$SA]['T.Deduction'])) < 1, $s[$SA] ?? null);
        t("releaving $rel: one live payroll row, join_releave stored = $days", count($rows) == 1 && $rows[0]['del'] == '1' && (float)$rows[0]['join_releave'] == $days, $rows);
    } else {
        t("releaving $rel: payroll row hidden, not deleted", count($rows) == 1 && $rows[0]['del'] == '0', $rows);
    }
    t("releaving $rel: employee B unchanged", $s[$SB] == $base[$SB], array($base[$SB], $s[$SB] ?? null));
}

/* ---- the 9-day case ---- */
reset_state();
q("UPDATE staff_profile_tb SET releaving_date='2026-09-03' WHERE id='$pidA'");
$s = st(); $r = payrows($pidA)[0];
t('9-day case (left 03-Sep, worked 26-Aug..03-Sep): listed, 22 LOP days, 9 paid days', isset($s[$SA]) && (float)$r['scheduled_days'] == 31 && (float)$r['join_releave'] == 22 && $s[$SA]['LOP'] == expected_lop($gross, $sched, 22), array($s[$SA] ?? null, $r));
t('9-day case: paid for 9 of 31 days', abs($s[$SA]['Earning Pay'] - round($gross * 9 / 31)) < 2, array($s[$SA]['Earning Pay'], round($gross * 9 / 31)));

/* ---- Modified LOP still overrides the automatic resignation adjustment (unchanged behaviour) ---- */
reset_state();
q("UPDATE staff_profile_tb SET releaving_date='2026-09-01' WHERE id='$pidA'");
q("UPDATE staff_payroll_tb SET f_llp='0' WHERE staff_id='$pidA' AND payroll_month='$M'");
$s = st();
t('resignation 01-Sep with Modified LOP 0: listed and Modified LOP overrides (no resignation deduction)', isset($s[$SA]) && $s[$SA]['LOP'] == 0, $s[$SA] ?? null);

/* ---- a hidden row (resigned before the period) comes back when the date is corrected into the period ---- */
reset_state();
q("UPDATE staff_payroll_tb SET a_llp='2' WHERE staff_id='$pidA' AND payroll_month='$M'");
q("UPDATE staff_profile_tb SET releaving_date='2026-08-15' WHERE id='$pidA'");
st();
q("UPDATE staff_profile_tb SET releaving_date='2026-08-27' WHERE id='$pidA'");
$s = st(); $rows = payrows($pidA);
t('hidden row restored when the date moves into the period (attendance kept, one row)', isset($s[$SA]) && count($rows) == 1 && $rows[0]['del'] == '1' && $rows[0]['a_llp'] == '2' && abs($s[$SA]['LOP'] - expected_lop($gross, $sched, 2 + days_after('2026-08-27', $PE))) < 1, array($rows, $s[$SA] ?? null));

/* ---- payroll_start 1: the calendar month stays the period and the old boundary is unchanged ---- */
foreach (array(array('2026-09-01', false), array('2026-09-02', true), array('2026-08-31', false)) as $c) {
    reset_state();
    q("UPDATE basic_setup_payroll_tb SET payroll_start='1' WHERE id='$setupId'");
    q("UPDATE staff_profile_tb SET releaving_date='{$c[0]}' WHERE id='$pidA'");
    $s = st();
    t("payroll_start 1, releaving {$c[0]}: " . ($c[1] ? 'listed' : 'not listed') . ' (calendar month rule unchanged)', isset($s[$SA]) === $c[1], isset($s[$SA]));
}

/* ---- attendance generation lists the same employees ---- */
reset_state();
foreach (array(array('2026-08-15', false), array('2026-08-26', true), array('2026-09-01', true), array('2026-09-15', true)) as $c) {
    q("UPDATE staff_profile_tb SET releaving_date='{$c[0]}' WHERE id='$pidA'");
    $html = page('generate_payroll.php', array('payroll_month' => date('m-Y', strtotime($M)), 'search_category' => array($CAT), 'Submit' => 'Generate', 'g_staff_list' => $SA));
    $has = strpos($html, 'name="s_staff[]" value="' . $pidA . '"') !== false;
    t("attendance generation lists the employee: releaving {$c[0]} -> " . ($c[1] ? 'yes' : 'no'), $has === $c[1], $has);
}

/* ---- a CLOSED payroll stays frozen whatever the resignation date does ---- */
reset_state(); st();
q("UPDATE staff_payroll_log SET payroll_complete=1 WHERE payroll_month='$M' AND payroll_type='Salary'");
$frozen = st(); $frozenDb = payrows($pidA);
q("UPDATE staff_profile_tb SET releaving_date='2026-09-03' WHERE id='$pidA'");
$after = st();
t('closed payroll: statement unchanged after a resignation date is entered', $frozen[$SA] == $after[$SA], array($frozen[$SA], $after[$SA]));
t('closed payroll: stored rows untouched', payrows($pidA) == $frozenDb, array($frozenDb, payrows($pidA)));


/* ---- downstream payroll pages use the SAME period rule: an employee that is in the Salary Statement is in the entry / listing pages ---- */
function has_staff($html, $sid) { return preg_match('/(?<![0-9])' . preg_quote($sid, '/') . '(?![0-9])/', $html) === 1; }
$entry_pages = array('staff_tds_add.php', 'staff_deduction_add.php', 'staff_lop_deduction.php', 'staff_cheque_add.php', 'staff_professional_tax.php');
foreach (array(array('2026-08-25', false), array('2026-08-26', true), array('2026-08-28', true), array('2026-09-01', true), array('2026-09-03', true),
               array('2026-09-09', true), array('2026-09-15', true), array('2026-09-25', true), array('2026-10-15', true)) as $c) {
    reset_state();
    q("UPDATE staff_profile_tb SET releaving_date='{$c[0]}' WHERE id='$pidA'");
    q("UPDATE staff_payroll_tb SET a_llp='0' WHERE payroll_month='$M'");
    q("UPDATE staff_payroll_tb SET a_llp='3' WHERE staff_id='$pidA' AND payroll_month='$M'");   // the Modified LOP page lists (150 per page) only staff with an attendance LOP: keep A the only one
    $lines = array();
    foreach ($entry_pages as $pg)
        $lines[$pg] = has_staff(page($pg, array('payroll_month' => date('m-Y', strtotime($M)), 'search_category' => $CAT, 'Submit' => 'Go')), $SA);
    $lines['payroll_modified_lop.php'] = has_staff(page('payroll_modified_lop.php', array('payroll_month' => date('n-Y', strtotime($M)), 'search_category' => $CAT, 'Submit' => 'Go')), $SA);
    foreach ($lines as $pg => $has)
        t("$pg lists the employee: releaving {$c[0]} -> " . ($c[1] ? 'yes' : 'no'), $has === $c[1], $has);
}
/* payroll_start 1: the calendar month is the period and the old boundary is unchanged on the entry pages too */
foreach (array(array('2026-09-01', false), array('2026-09-02', true)) as $c) {
    reset_state();
    q("UPDATE basic_setup_payroll_tb SET payroll_start='1' WHERE id='$setupId'");
    q("UPDATE staff_profile_tb SET releaving_date='{$c[0]}' WHERE id='$pidA'");
    $has = has_staff(page('staff_tds_add.php', array('payroll_month' => date('m-Y', strtotime($M)), 'search_category' => $CAT, 'Submit' => 'Go')), $SA);
    t("payroll_start 1, staff_tds_add.php, releaving {$c[0]}: " . ($c[1] ? 'listed' : 'not listed') . ' (unchanged)', $has === $c[1], $has);
}

/* ---- the shared helper: the range-report variant keeps the inclusive first month and does not change the payroll_start > 1 rule ---- */
require_once dirname(__DIR__, 2) . '/payroll_period_lib.php';
$GLOBALS['__CIS_MYSQLI'] = $db;
function elig($rel, $inclusive, $alias = 'staff_profile_tb') { global $pidA, $M; q("UPDATE staff_profile_tb SET releaving_date='$rel' WHERE id='$pidA'"); $e = cis_resign_eligible_sql($M, $alias, $inclusive); return (int)one("SELECT COUNT(*) FROM staff_profile_tb WHERE id='$pidA' AND " . $e['eligible']); }
function excl($rel) { global $pidA, $M; q("UPDATE staff_profile_tb SET releaving_date='$rel' WHERE id='$pidA'"); $e = cis_resign_eligible_sql($M, 'staff_profile_tb', false); return (int)one("SELECT COUNT(*) FROM staff_profile_tb WHERE id='$pidA' AND " . $e['excluded']); }
reset_state();
t('helper: period start 26-Aug for payroll_start 26 and 01-Sep for payroll_start 1', cis_payroll_period_start($M, 26) == '2026-08-26' && cis_payroll_period_start($M, 1) == '2026-09-01');
t('helper: January and a leap-year March start in the previous month', cis_payroll_period_start('2026-01-01', 26) == '2025-12-26' && cis_payroll_period_start('2024-03-01', 26) == '2024-02-26');
$ok = true; $why = array();
foreach (array('0000-00-00', '2026-08-15', '2026-08-25', '2026-08-26', '2026-09-01', '2026-09-25', '2026-10-15') as $rel) {
    $e1 = elig($rel, false); $e2 = elig($rel, true); $x = excl($rel);
    if ($e1 != $e2 || ($rel != '0000-00-00' && $e1 + $x != 1) || ($rel == '0000-00-00' && ($e1 != 1 || $x != 0))) { $ok = false; $why[] = array($rel, $e1, $e2, $x); }
}
t('helper: payroll_start 26: eligible and excluded are exact complements, inclusive flag changes nothing', $ok, $why);
q("UPDATE basic_setup_payroll_tb SET payroll_start='1' WHERE id='$setupId'");
t('helper: payroll_start 1, 01-Sep: not eligible by default, eligible for range reports (inclusive)', elig('2026-09-01', false) == 0 && elig('2026-09-01', true) == 1);
t('helper: payroll_start 1, 31-Aug: not eligible either way', elig('2026-08-31', false) == 0 && elig('2026-08-31', true) == 0);

/* ---- static consistency: no payroll-period page still filters resigned staff by the calendar month ---- */
$root = dirname(__DIR__, 2);
$period_pages = array('salary_statement.php', 'generate_payroll.php', 'payroll_group_report.php', 'payroll_individual_report.php', 'payroll_individual_report1.php',
    'payroll_individual_report_excel_report.php', 'payroll_pdf_widget.php', 'salary_summary.php', 'payroll_modified_lop.php', 'staff_payroll_widget.php',
    'staff_cheque_add.php', 'staff_deduction_add.php', 'staff_lop_deduction.php', 'staff_tds_add.php', 'staff_professional_tax.php', 'staff_tax_report.php', 'staff_tax_report_v1.php');
$bad = array();
foreach ($period_pages as $pg) {
    $src = '';
    foreach (token_get_all(file_get_contents("$root/$pg")) as $tok)            // code only: commented-out old queries do not count
        if (!is_array($tok)) $src .= $tok; elseif ($tok[0] != T_COMMENT && $tok[0] != T_DOC_COMMENT) $src .= $tok[1];
    if (preg_match('/releaving_date\s*>=?\s*\'\$(payroll_month_ref|tmp_pmonth_ref|payroll_month_from)\'/', $src)) $bad[] = "$pg still has the calendar-month filter";
    if (strpos($src, 'cis_resign_eligible_sql') === false) $bad[] = "$pg does not use payroll_period_lib.php";
}
t('static: every payroll-period page uses the shared period rule', !$bad, $bad);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
