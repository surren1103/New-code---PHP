<?PHP
/*
 * Regression test: Payroll Setup -> "Statutory Calculation Basis" (BASIC_DA | GROSS).
 *
 * Covers the central helper (getStatutoryCalculationBase / cis_statutory_earned_base), the real Salary Statement processing (PF "If Salary Exceeds",
 * PF percentage, ESI "Maximum Salary for ESI", ESI percentage), that gross wages / LOP / the other amounts do not move, the figure stored with the month,
 * the EPF report wages, and the Payroll Setup page (radio shown, saved, shown again after reopening).
 * Expected values use the EXISTING rules of salary_statement.php (PF = fixed amount at/above the limit else percentage, ESI only at/below the limit), applied
 * to the chosen base.
 *
 * Host PHP, DISPOSABLE database only (name must end in _test):   php regression/payroll/statutory_basis_test.php
 * Applies database_updates/004_statutory_calculation_basis.sql to that database if it has not been applied yet (the columns are kept afterwards).
 * Restores the payroll, salary and policy rows it changes and removes the log_tb rows it caused.
 */
require __DIR__ . '/_payroll_test_lib.php';
$M = getenv('SB_MONTH') ?: '2026-09-01';
$SA = getenv('SB_STAFF_A') ?: '10001';
$SB = getenv('SB_STAFF_B') ?: '10002';
$CAT = getenv('SB_CATEGORY') ?: '253';

/* the database update (idempotent here: only when a column is missing). Done BEFORE the helper library is loaded, which caches whether the columns exist. */
q("SET SESSION sql_mode=''");
if (!one("SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='basic_setup_payroll_tb' AND column_name='statutory_basis'"))
    q("ALTER TABLE basic_setup_payroll_tb ADD COLUMN statutory_basis VARCHAR(10) NOT NULL DEFAULT 'GROSS'");
if (!one("SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='staff_payroll_tb' AND column_name='statutory_base'"))
    q("ALTER TABLE staff_payroll_tb ADD COLUMN statutory_base VARCHAR(12) NOT NULL DEFAULT ''");
$GLOBALS['__CIS_MYSQLI'] = $db;                       // for the helper library (SHOW COLUMNS)
require_once dirname(__DIR__, 2) . '/payroll_statutory_lib.php';
$pidA = one("SELECT id FROM staff_profile_tb WHERE staff_id='" . esc($SA) . "' AND del=1");
$pidB = one("SELECT id FROM staff_profile_tb WHERE staff_id='" . esc($SB) . "' AND del=1");
if (!$pidA || !$pidB) { fwrite(STDERR, "test employees not found\n"); exit(2); }
$setupId = one("SELECT att_category FROM staff_profile_tb WHERE id='$pidA'");
$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb");
snapshot('staff_payroll_tb', "payroll_month='$M'");
snapshot('staff_payroll_log', "payroll_month='$M'");
snapshot('salary_tb', "staff_id IN ('$pidA','$pidB')");
snapshot('basic_setup_payroll_tb', "id='$setupId'");
register_shutdown_function('restore_all');

/* ================= 1. the central helper ================= */
t('helper: basis normalisation (unknown / empty / null / lower case)', cis_statutory_basis('BASIC_DA') === 'BASIC_DA' && cis_statutory_basis('basic_da') === 'BASIC_DA' && cis_statutory_basis('GROSS') === 'GROSS'
    && cis_statutory_basis('') === 'GROSS' && cis_statutory_basis(null) === 'GROSS' && cis_statutory_basis('x') === 'GROSS');
$s1 = array('basic_pay' => 20000, 'd_allowance' => 12000, 'total_amount' => 40000);   // Basic 20,000 + DA 12,000 + HRA 8,000
$s2 = array('basic_pay' => 20000, 'd_allowance' => 0, 'total_amount' => 40000);       // Basic 20,000 + DA 0 + HRA 20,000
t('helper TEST 1: BASIC_DA base = 32,000, GROSS base = 40,000', getStatutoryCalculationBase($s1, 'BASIC_DA') == 32000 && getStatutoryCalculationBase($s1, 'GROSS') == 40000);
t('helper TEST 2: BASIC_DA base = 20,000, GROSS base = 40,000', getStatutoryCalculationBase($s2, 'BASIC_DA') == 20000 && getStatutoryCalculationBase($s2, 'GROSS') == 40000);
t('helper: default basis is GROSS; missing / null / empty DA is safe', getStatutoryCalculationBase($s1) == 40000 && getStatutoryCalculationBase(array('basic_pay' => '20000', 'total_amount' => '40000'), 'BASIC_DA') == 20000
    && getStatutoryCalculationBase(array('basic_pay' => 5, 'd_allowance' => null, 'total_amount' => 9), 'BASIC_DA') == 5 && getStatutoryCalculationBase(array(), 'BASIC_DA') == 0 && getStatutoryCalculationBase(null) == 0);
t('helper: GROSS returns the earned salary untouched (original behaviour)', cis_statutory_earned_base($s1, 'GROSS', 36123.5) === 36123.5);
t('helper: BASIC_DA with no LOP = Basic + DA; with LOP/arrears it follows the same proportion', cis_statutory_earned_base($s1, 'BASIC_DA', 40000) == 32000 && cis_statutory_earned_base($s1, 'BASIC_DA', 30000) == 24000
    && cis_statutory_earned_base(array('basic_pay' => 0, 'd_allowance' => 0, 'total_amount' => 0), 'BASIC_DA', 100) == 0);
t('helper: EPF report wages = stored base, else gross pay for older rows', cis_statutory_report_wages('32000.00', 40000) == 32000 && cis_statutory_report_wages('', 40000) == 40000 && cis_statutory_report_wages(null, 40000) == 40000
    && cis_statutory_report_wages('0.00', 40000) == 0);

/* ================= 2. real payroll processing ================= */
function set_policy($basis, $limit, $esiLimit)
{
    global $setupId;
    q("UPDATE basic_setup_payroll_tb SET pf_calculation=1, pf_percentage='12', salary_limit='$limit', pf_amount='3000', esi_calculation=1, esi_limit='$esiLimit', esi_amount='0.75',
        basic_pay=1, basic_margin=1, hra_allowance=1, d_allowance=1, m_allowance=1, c_allowance=1, statutory_basis='" . esc($basis) . "' WHERE id='$setupId'");
}
function set_salary($pid, $basic, $da, $hra)
{
    $gross = $basic + $da + $hra;
    q("UPDATE salary_tb SET basic_pay='$basic', basic_margin='0', d_allowance='$da', hra_allowance='$hra', m_allowance='0', c_allowance='0', total_amount='$gross', pf_calculation=1, esi_calculation=1 WHERE staff_id='$pid' AND del=1");
}
function run($lop = 0)
{
    global $M, $pidA, $pidB, $CAT;
    q("DELETE FROM staff_payroll_log WHERE payroll_month='$M' AND payroll_type='Salary'");
    q("UPDATE staff_payroll_tb SET a_llp='$lop', f_llp='', del=1 WHERE staff_id IN ('$pidA','$pidB') AND payroll_month='$M'");
    return statement($M, $CAT);
}
function stored($pid)
{
    global $M;
    return rowsOf("SELECT total_amount, lop_amount, arrear_amount, gross_pay, pf_amount, pf_calculate, esi_amount, esi_calculate, net_pay, total_deduction, statutory_base, scheduled_days FROM staff_payroll_tb WHERE staff_id='$pid' AND payroll_month='$M' AND del=1")[0] ?? array();
}
$LIMIT = 25000; $ESILIM = 45000;
$pf = function ($base) use ($LIMIT) { return $base >= $LIMIT ? 3000 : round(($base / 100) * 12, 0); };

foreach (array('TEST 1 (Basic 20,000 / DA 12,000 / HRA 8,000)' => array(20000, 12000, 8000, 32000), 'TEST 2 (Basic 20,000 / DA 0 / HRA 20,000)' => array(20000, 0, 20000, 20000)) as $label => $c) {
    list($b, $da, $hra, $baseDa) = $c;
    set_salary($pidA, $b, $da, $hra); set_salary($pidB, $b, $da, $hra);
    set_policy('GROSS', $LIMIT, $ESILIM); $st = run(); $g = stored($pidA); $stG = $st[$SA] ?? array();
    set_policy('BASIC_DA', $LIMIT, $ESILIM); $st = run(); $d = stored($pidA); $stD = $st[$SA] ?? array();
    t("$label GROSS: calculation base = gross 40,000, PF/ESI from it", (float)$g['statutory_base'] == 40000 && (float)$g['pf_amount'] == $pf(40000) && (float)$g['esi_amount'] == round(40000 * 0.0075, 0) && $g['esi_calculate'] == 1, $g);
    t("$label BASIC_DA: calculation base = $baseDa", (float)$d['statutory_base'] == $baseDa, $d);
    t("$label BASIC_DA: PF (limit 25,000 / 12%) is computed on the base", (float)$d['pf_amount'] == $pf($baseDa), array($d['pf_amount'], $pf($baseDa)));
    t("$label BASIC_DA: ESI (0.75%) is computed on the base", (float)$d['esi_amount'] == round($baseDa * 0.0075, 0) && $d['esi_calculate'] == 1, array($d['esi_amount'], round($baseDa * 0.0075, 0)));
    t("$label: actual gross wages are 40,000 in BOTH modes (components/gross never change)", (float)$g['total_amount'] == 40000 && (float)$d['total_amount'] == 40000 && (float)$g['gross_pay'] == 40000 && (float)$d['gross_pay'] == 40000, array($g, $d));
    t("$label: LOP and arrears are identical in both modes", $g['lop_amount'] == $d['lop_amount'] && $g['arrear_amount'] == $d['arrear_amount']);
    t("$label: only PF/ESI move; net pay differs exactly by that difference", round((float)$d['net_pay'] - (float)$g['net_pay'], 2) == round(((float)$g['pf_amount'] + (float)$g['esi_amount']) - ((float)$d['pf_amount'] + (float)$d['esi_amount']), 2)
        && round((float)$g['total_deduction'] - (float)$d['total_deduction'], 2) == round(((float)$g['pf_amount'] + (float)$g['esi_amount']) - ((float)$d['pf_amount'] + (float)$d['esi_amount']), 2), array($g, $d));
    t("$label: Salary Statement (what the user sees) shows the same PF/ESI as were stored", ($stG['P.F'] ?? null) == (float)$g['pf_amount'] && ($stD['P.F'] ?? null) == (float)$d['pf_amount'] && ($stG['ESI'] ?? null) == (float)$g['esi_amount'] && ($stD['ESI'] ?? null) == (float)$d['esi_amount'], array($stG, $stD));
}

/* ESI slab ("Maximum Salary for ESI" 35,000): gross 40,000 exceeds it, Basic+DA 32,000 does not */
set_salary($pidA, 20000, 12000, 8000); set_salary($pidB, 20000, 12000, 8000);
set_policy('GROSS', $LIMIT, 35000); run(); $g = stored($pidA);
set_policy('BASIC_DA', $LIMIT, 35000); run(); $d = stored($pidA);
t('ESI limit 35,000: GROSS 40,000 is above it -> no ESI (esi_calculate 2)', (float)$g['esi_amount'] == 0 && $g['esi_calculate'] == 2, $g);
t('ESI limit 35,000: BASIC_DA 32,000 is within it -> ESI on 32,000', (float)$d['esi_amount'] == 240 && $d['esi_calculate'] == 1, $d);

/* with loss of pay: the base follows the same LOP proportion (5 LOP days) */
set_policy('GROSS', $LIMIT, $ESILIM); run(5); $g = stored($pidA);
set_policy('BASIC_DA', $LIMIT, $ESILIM); run(5); $d = stored($pidA);
$earned = 40000 - expected_lop(40000, (float)$d['scheduled_days'], 5);
t('LOP 5 days: LOP amount and earned gross are the same in both modes', (float)$g['lop_amount'] == (float)$d['lop_amount'] && (float)$g['gross_pay'] == $earned && (float)$d['gross_pay'] == $earned, array($g, $d, $earned));
t('LOP 5 days: GROSS base = earned gross; BASIC_DA base = 80% of it (Basic+DA share)', (float)$g['statutory_base'] == $earned && abs((float)$d['statutory_base'] - round($earned * 0.8, 2)) < 0.005, array($g['statutory_base'], $d['statutory_base'], $earned));
t('LOP 5 days: BASIC_DA PF/ESI follow that base', (float)$d['pf_amount'] == $pf(round($earned * 0.8, 2)) && (float)$d['esi_amount'] == round(round($earned * 0.8, 2) * 0.0075, 0), array($d['pf_amount'], $d['esi_amount']));

/* default / backward compatibility */
set_policy('GROSS', $LIMIT, $ESILIM); q("UPDATE basic_setup_payroll_tb SET statutory_basis='' WHERE id='$setupId'"); run(); $e = stored($pidA);
t('empty/unknown setting behaves as GROSS (the behaviour before this feature)', (float)$e['statutory_base'] == 40000 && (float)$e['pf_amount'] == $pf(40000) && (float)$e['esi_amount'] == 300, $e);
$defOk = one("SELECT column_default FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='basic_setup_payroll_tb' AND column_name='statutory_basis'");
t("the column default is 'GROSS' (existing policies keep today's behaviour)", trim($defOk, "'") === 'GROSS', $defOk);

/* stored month does not move when the setting changes afterwards (closed months stay as they were) */
set_policy('BASIC_DA', $LIMIT, $ESILIM); run(); $before = stored($pidA);
q("UPDATE basic_setup_payroll_tb SET statutory_basis='GROSS' WHERE id='$setupId'");
t('changing the setting later does not touch an already processed month', stored($pidA) == $before && (float)$before['statutory_base'] == 32000);

/* ================= 3. EPF report ================= */
$row = rowsOf("SELECT DISTINCT(A.id), A.staff_id, A.staff_title, A.staff_name, A.staff_initial, A.att_category, A.pf_uan, A.joined_date,  B.designation, B.gross_pay,  B.pf_amount, A.pf_ac_no" . cis_statutory_base_select('B') . " FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE B.del=1 AND B.payroll_month='$M' AND B.pf_amount>0 AND A.id='$pidA'");
$vals = $row ? array_values($row[0]) : array();
t('EPF report query returns the stored base as column 13', count($vals) == 13 && (float)$vals[12] == 32000, $vals);
t('EPF report wages: BASIC_DA month -> 32,000 (capped at the PF limit later), not the 40,000 gross', cis_statutory_report_wages($vals[12] ?? '', $vals[9] ?? 0) == 32000);
q("UPDATE staff_payroll_tb SET statutory_base='' WHERE id IN (SELECT id FROM (SELECT id FROM staff_payroll_tb WHERE staff_id='$pidA' AND payroll_month='$M') x)");
$row = rowsOf("SELECT B.gross_pay" . cis_statutory_base_select('B') . " FROM staff_payroll_tb AS B WHERE B.staff_id='$pidA' AND B.payroll_month='$M' AND B.del=1");
t('EPF report wages: a month processed before the setting existed (empty base) falls back to gross pay', cis_statutory_report_wages($row[0]['statutory_base'] ?? '', $row[0]['gross_pay'] ?? 0) == 40000);

/* ================= 4. Payroll Setup page ================= */
set_policy('GROSS', $LIMIT, $ESILIM);
$p = rowsOf("SELECT * FROM basic_setup_payroll_tb WHERE id='$setupId'")[0];
function setup_post($p, $basis, $submit = true)
{
    $post = array('form_reset' => 'sb' . getmypid() . mt_rand(), 'payroll_type' => $p['id'], 'payroll_title' => $p['payroll_type'], 'staff_id' => (string)$p['staff_id'], 'pf_percentage' => $p['pf_percentage'], 'salary_limit' => $p['salary_limit'],
        'pf_amount' => $p['pf_amount'], 'paryroll_calculation' => '1', 'esi_calculation' => '1', 'esi_limit' => $p['esi_limit'], 'esi_amount' => $p['esi_amount'], 'day_type' => $p['day_type'], 'day_count' => $p['day_count'],
        'payroll_start' => $p['payroll_start'], 'basic_pay' => '1', 'basic_margin' => '1', 'hra_allowance' => '1', 'd_allowance' => '1', 'm_allowance' => '1', 'c_allowance' => '1');
    if ($basis !== null) $post['statutory_basis'] = $basis;
    if ($submit) $post['Submit'] = 'Update';
    return $post;
}
$html = page('staff_payroll_setup.php', setup_post($p, null, false));
t('setup page shows the "Statutory Calculation Basis" options and the help text', strpos($html, 'Statutory Calculation Basis') !== false && strpos($html, 'Basic + DA') !== false && strpos($html, 'Gross Salary') !== false
    && strpos($html, 'Select whether statutory/slab-based salary limits should be calculated using Basic + DA or Gross Salary.') !== false);
t('setup page: GROSS is selected for a GROSS policy (and BASIC_DA is not)', preg_match('#value="GROSS"\s+checked#', $html) && !preg_match('#value="BASIC_DA"\s+checked#', $html));
page('staff_payroll_setup.php', setup_post($p, 'BASIC_DA'));
t('setup page: saving Basic + DA stores BASIC_DA on the policy', one("SELECT statutory_basis FROM basic_setup_payroll_tb WHERE id='$setupId'") === 'BASIC_DA');
$html = page('staff_payroll_setup.php', setup_post($p, null, false));
t('setup page: reopening shows Basic + DA selected', preg_match('#value="BASIC_DA"\s+checked#', $html) && !preg_match('#value="GROSS"\s+checked#', $html));
t('setup page: the other fields were saved too (PF limit / ESI limit unchanged)', one("SELECT CONCAT(salary_limit,'/',esi_limit,'/',pf_percentage) FROM basic_setup_payroll_tb WHERE id='$setupId'") === "{$p['salary_limit']}/{$p['esi_limit']}/{$p['pf_percentage']}");
page('staff_payroll_setup.php', setup_post($p, null));
t('setup page: a save that does not carry the field leaves the stored basis unchanged', one("SELECT statutory_basis FROM basic_setup_payroll_tb WHERE id='$setupId'") === 'BASIC_DA');
page('staff_payroll_setup.php', setup_post($p, 'GROSS'));
t('setup page: saving Gross Salary stores GROSS', one("SELECT statutory_basis FROM basic_setup_payroll_tb WHERE id='$setupId'") === 'GROSS');
page('staff_payroll_setup.php', setup_post($p, 'junk'));
t('setup page: an invalid posted value is stored as GROSS (never anything else)', one("SELECT statutory_basis FROM basic_setup_payroll_tb WHERE id='$setupId'") === 'GROSS');

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
