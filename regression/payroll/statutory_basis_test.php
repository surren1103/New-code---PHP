<?PHP
/*
 * Regression test: Payroll Setup -> "Statutory Calculation Basis" (BASIC | BASIC_DA | BASIC_SPL | GROSS).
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

/* ---- BASIC (Basic Pay only) and the three-way helper ---- */
$s5 = array('basic_pay' => 20000, 'basic_margin' => 4000, 'd_allowance' => 5000, 'hra_allowance' => 15000, 'm_allowance' => 1000, 'c_allowance' => 500, 'total_amount' => 45500);
t('helper: basis normalisation of the three options (case-insensitive, trimmed)', cis_statutory_basis('BASIC') === 'BASIC' && cis_statutory_basis('basic') === 'BASIC' && cis_statutory_basis(' Basic ') === 'BASIC'
    && cis_statutory_basis('BASIC_DA') === 'BASIC_DA' && cis_statutory_basis('basic_da') === 'BASIC_DA' && cis_statutory_basis('GROSS') === 'GROSS' && cis_statutory_basis('gross') === 'GROSS');
t('helper: empty / NULL / invalid basis defaults to GROSS', cis_statutory_basis('') === 'GROSS' && cis_statutory_basis(null) === 'GROSS' && cis_statutory_basis('INVALID') === 'GROSS' && cis_statutory_basis('BASIC DA') === 'GROSS'
    && cis_statutory_basis('BASIC-DA') === 'GROSS' && cis_statutory_basis('BASICDA') === 'GROSS' && cis_statutory_basis(0) === 'GROSS' && cis_statutory_basis(false) === 'GROSS' && cis_statutory_basis(array()) === 'GROSS');
t('helper: BASIC returns Basic Pay only', getStatutoryCalculationBase($s5, 'BASIC') == 20000 && getStatutoryCalculationBase($s1, 'BASIC') == 20000 && getStatutoryCalculationBase($s2, 'BASIC') == 20000);
t('helper: BASIC ignores DA', getStatutoryCalculationBase(array('basic_pay' => 20000, 'd_allowance' => 5000, 'total_amount' => 25000), 'BASIC') == getStatutoryCalculationBase(array('basic_pay' => 20000, 'd_allowance' => 0, 'total_amount' => 20000), 'BASIC'));
t('helper: BASIC and BASIC_DA ignore Grade Pay (basic_margin)', getStatutoryCalculationBase(array_merge($s5, array('basic_margin' => 99999)), 'BASIC') == 20000 && getStatutoryCalculationBase(array_merge($s5, array('basic_margin' => 99999)), 'BASIC_DA') == 25000
    && getStatutoryCalculationBase(array_merge($s5, array('basic_margin' => 0)), 'BASIC_DA') == 25000);
t('helper: BASIC ignores HRA, medical/conveyance and every other allowance', getStatutoryCalculationBase(array_merge($s5, array('hra_allowance' => 1, 'm_allowance' => 9999, 'c_allowance' => 9999)), 'BASIC') == 20000);
t('helper: BASIC_DA returns Basic + DA only (example 20,000 + 5,000 = 25,000)', getStatutoryCalculationBase($s5, 'BASIC_DA') == 25000);
t('helper: GROSS returns the gross salary', getStatutoryCalculationBase($s5, 'GROSS') == 45500 && getStatutoryCalculationBase($s5) == 45500);
$warn = 0; set_error_handler(function () use (&$warn) { $warn++; return true; });
$miss = array(getStatutoryCalculationBase(array(), 'BASIC'), getStatutoryCalculationBase(array('basic_pay' => null), 'BASIC'), getStatutoryCalculationBase(array('d_allowance' => 5), 'BASIC_DA'), getStatutoryCalculationBase(null, 'BASIC'),
    getStatutoryCalculationBase(array('basic_pay' => '', 'd_allowance' => ''), 'BASIC_DA'), getStatutoryCalculationBase(array(), 'GROSS'), getStatutoryCalculationBase(array('basic_pay' => '20000', 'd_allowance' => '5000.50'), 'BASIC_DA'));
restore_error_handler();
t('helper: missing / null / empty salary fields count as 0 and raise no PHP warnings or notices', $miss === array(0.0, 0.0, 5.0, 0.0, 0.0, 0.0, 25000.5) && $warn === 0, array($miss, $warn));
$s6 = array('basic_pay' => 20000, 'd_allowance' => 5000, 'total_amount' => 40000);
t('helper (example 20,000 / 5,000 / gross 40,000), no LOP: BASIC 20,000, BASIC_DA 25,000, GROSS 40,000',
    cis_statutory_earned_base($s6, 'BASIC', 40000) == 20000 && cis_statutory_earned_base($s6, 'BASIC_DA', 40000) == 25000 && cis_statutory_earned_base($s6, 'GROSS', 40000) == 40000);
t('helper, earned gross 32,000 (LOP): BASIC 16,000, BASIC_DA 20,000, GROSS 32,000',
    cis_statutory_earned_base($s6, 'BASIC', 32000) == 16000 && cis_statutory_earned_base($s6, 'BASIC_DA', 32000) == 20000 && cis_statutory_earned_base($s6, 'GROSS', 32000) == 32000);
t('helper: unknown basis behaves as GROSS for the earned base too; zero gross gives 0 for BASIC', cis_statutory_earned_base($s6, 'oops', 32000) == 32000 && cis_statutory_earned_base($s6, null, 32000) == 32000
    && cis_statutory_earned_base(array('basic_pay' => 0, 'total_amount' => 0), 'BASIC', 100) == 0);

/* ================= 2. real payroll processing ================= */
function set_policy($basis, $limit, $esiLimit)
{
    global $setupId;
    q("UPDATE basic_setup_payroll_tb SET pf_calculation=1, pf_percentage='12', salary_limit='$limit', pf_amount='3000', esi_calculation=1, esi_limit='$esiLimit', esi_amount='0.75',
        basic_pay=1, basic_margin=1, hra_allowance=1, d_allowance=1, m_allowance=1, c_allowance=1, statutory_basis='" . esc($basis) . "' WHERE id='$setupId'");
}
function set_salary($pid, $basic, $da, $hra, $margin = 0)
{
    $gross = $basic + $da + $hra + $margin;
    q("UPDATE salary_tb SET basic_pay='$basic', basic_margin='$margin', d_allowance='$da', hra_allowance='$hra', m_allowance='0', c_allowance='0', total_amount='$gross', pf_calculation=1, esi_calculation=1 WHERE staff_id='$pid' AND del=1");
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

/* ===== the three modes on the example structure: Basic 20,000 / DA 5,000 / HRA 15,000 / gross 40,000 ===== */
set_salary($pidA, 20000, 5000, 15000); set_salary($pidB, 20000, 5000, 15000);
$res = array(); $stm = array();
foreach (array('BASIC', 'BASIC_DA', 'GROSS') as $mode) { set_policy($mode, $LIMIT, $ESILIM); $stm[$mode] = run(); $res[$mode] = stored($pidA); }
$esi = function ($base) { return round((($base / 100) * 0.75), 0); };
t('BASIC (no LOP): statutory_base stored = Basic Pay 20,000', (float)$res['BASIC']['statutory_base'] == 20000, $res['BASIC']);
t('BASIC_DA (no LOP): statutory_base stored = Basic + DA 25,000', (float)$res['BASIC_DA']['statutory_base'] == 25000, $res['BASIC_DA']);
t('GROSS (no LOP): statutory_base stored = gross 40,000', (float)$res['GROSS']['statutory_base'] == 40000, $res['GROSS']);
t('BASIC (no LOP): PF is the percentage of 20,000 (below the 25,000 limit) and ESI is on 20,000', (float)$res['BASIC']['pf_amount'] == $pf(20000) && (float)$res['BASIC']['pf_amount'] == 2400 && (float)$res['BASIC']['esi_amount'] == $esi(20000) && $res['BASIC']['esi_calculate'] == 1, $res['BASIC']);
t('BASIC_DA (no LOP): 25,000 reaches the PF limit -> the fixed PF amount, ESI on 25,000', (float)$res['BASIC_DA']['pf_amount'] == 3000 && (float)$res['BASIC_DA']['esi_amount'] == $esi(25000) && $res['BASIC_DA']['esi_calculate'] == 1, $res['BASIC_DA']);
t('GROSS (no LOP): fixed PF amount and ESI on 40,000 (unchanged behaviour)', (float)$res['GROSS']['pf_amount'] == 3000 && (float)$res['GROSS']['esi_amount'] == $esi(40000) && $res['GROSS']['esi_calculate'] == 1, $res['GROSS']);
t('actual gross salary / earning pay / LOP / arrears are identical in all three modes (40,000)', (float)$res['BASIC']['total_amount'] == 40000 && (float)$res['BASIC_DA']['total_amount'] == 40000 && (float)$res['GROSS']['total_amount'] == 40000
    && (float)$res['BASIC']['gross_pay'] == 40000 && (float)$res['BASIC_DA']['gross_pay'] == 40000 && (float)$res['GROSS']['gross_pay'] == 40000
    && $res['BASIC']['lop_amount'] == $res['GROSS']['lop_amount'] && $res['BASIC_DA']['lop_amount'] == $res['GROSS']['lop_amount'] && $res['BASIC']['arrear_amount'] == $res['GROSS']['arrear_amount'], $res);
$ded = function ($r) { return (float)$r['pf_amount'] + (float)$r['esi_amount']; };
t('only PF/ESI differ between the modes: net pay moves by exactly the PF+ESI difference', round((float)$res['BASIC']['net_pay'] - (float)$res['GROSS']['net_pay'], 2) == round($ded($res['GROSS']) - $ded($res['BASIC']), 2)
    && round((float)$res['BASIC_DA']['net_pay'] - (float)$res['GROSS']['net_pay'], 2) == round($ded($res['GROSS']) - $ded($res['BASIC_DA']), 2), $res);
t('Salary Statement shows the same PF/ESI as stored, in each of the three modes', ($stm['BASIC'][$SA]['P.F'] ?? null) == (float)$res['BASIC']['pf_amount'] && ($stm['BASIC'][$SA]['ESI'] ?? null) == (float)$res['BASIC']['esi_amount']
    && ($stm['BASIC_DA'][$SA]['P.F'] ?? null) == (float)$res['BASIC_DA']['pf_amount'] && ($stm['GROSS'][$SA]['ESI'] ?? null) == (float)$res['GROSS']['esi_amount'], array($stm['BASIC'][$SA] ?? null, $stm['BASIC_DA'][$SA] ?? null));
/* the ESI slab ("Maximum Salary for ESI" 22,000): BASIC 20,000 is inside it, BASIC_DA 25,000 and GROSS 40,000 are not */
$slab = array();
foreach (array('BASIC', 'BASIC_DA', 'GROSS') as $mode) { set_policy($mode, $LIMIT, 22000); run(); $slab[$mode] = stored($pidA); }
t('ESI limit 22,000: BASIC (20,000) is eligible, BASIC_DA (25,000) and GROSS (40,000) are not', $slab['BASIC']['esi_calculate'] == 1 && (float)$slab['BASIC']['esi_amount'] == $esi(20000) && $slab['BASIC_DA']['esi_calculate'] == 2 && (float)$slab['BASIC_DA']['esi_amount'] == 0
    && $slab['GROSS']['esi_calculate'] == 2 && (float)$slab['GROSS']['esi_amount'] == 0, $slab);
/* PF limit 22,000: BASIC 20,000 is below it (percentage), BASIC_DA 25,000 and GROSS reach it (fixed amount) */
$pfs = array();
foreach (array('BASIC', 'BASIC_DA', 'GROSS') as $mode) { set_policy($mode, 22000, $ESILIM); run(); $pfs[$mode] = stored($pidA); }
t('PF limit 22,000: BASIC pays 12% of 20,000; BASIC_DA and GROSS reach the limit and pay the fixed amount', (float)$pfs['BASIC']['pf_amount'] == 2400 && (float)$pfs['BASIC_DA']['pf_amount'] == 3000 && (float)$pfs['GROSS']['pf_amount'] == 3000, $pfs);
/* Grade Pay (basic_margin), HRA and the other allowances are never part of BASIC / BASIC_DA, but they are part of the gross */
set_salary($pidA, 20000, 5000, 15000, 4000); set_salary($pidB, 20000, 5000, 15000, 4000);
$gp = array();
foreach (array('BASIC', 'BASIC_DA', 'GROSS') as $mode) { set_policy($mode, $LIMIT, $ESILIM); run(); $gp[$mode] = stored($pidA); }
t('Grade Pay 4,000 present: BASIC base stays 20,000 and BASIC_DA base stays 25,000 (Grade Pay is not included), GROSS base is 44,000',
    (float)$gp['BASIC']['statutory_base'] == 20000 && (float)$gp['BASIC_DA']['statutory_base'] == 25000 && (float)$gp['GROSS']['statutory_base'] == 44000 && (float)$gp['GROSS']['total_amount'] == 44000 && (float)$gp['BASIC']['total_amount'] == 44000, $gp);
set_salary($pidA, 20000, 5000, 15000); set_salary($pidB, 20000, 5000, 15000);
/* with loss of pay (5 LOP days): every mode follows the same earned proportion */
$lp = array();
foreach (array('BASIC', 'BASIC_DA', 'GROSS') as $mode) { set_policy($mode, $LIMIT, $ESILIM); run(5); $lp[$mode] = stored($pidA); }
$earned = 40000 - expected_lop(40000, (float)$lp['GROSS']['scheduled_days'], 5);
t('LOP 5 days: LOP and earned gross are identical in all three modes', (float)$lp['BASIC']['gross_pay'] == $earned && (float)$lp['BASIC_DA']['gross_pay'] == $earned && (float)$lp['GROSS']['gross_pay'] == $earned
    && $lp['BASIC']['lop_amount'] == $lp['GROSS']['lop_amount'] && $lp['BASIC_DA']['lop_amount'] == $lp['GROSS']['lop_amount'], $lp);
t('LOP 5 days: BASIC base = 20,000/40,000 of the earned gross, BASIC_DA = 25,000/40,000, GROSS = the earned gross', abs((float)$lp['BASIC']['statutory_base'] - round($earned * 20000 / 40000, 2)) < 0.005
    && abs((float)$lp['BASIC_DA']['statutory_base'] - round($earned * 25000 / 40000, 2)) < 0.005 && (float)$lp['GROSS']['statutory_base'] == $earned, array($earned, $lp['BASIC']['statutory_base'], $lp['BASIC_DA']['statutory_base'], $lp['GROSS']['statutory_base']));
t('LOP 5 days: PF / ESI of BASIC and BASIC_DA are computed on those earned bases', (float)$lp['BASIC']['pf_amount'] == $pf((float)$lp['BASIC']['statutory_base']) && (float)$lp['BASIC']['esi_amount'] == $esi((float)$lp['BASIC']['statutory_base'])
    && (float)$lp['BASIC_DA']['pf_amount'] == $pf((float)$lp['BASIC_DA']['statutory_base']) && (float)$lp['BASIC_DA']['esi_amount'] == $esi((float)$lp['BASIC_DA']['statutory_base']), $lp);
/* the stored figure is what the EPF report uses; older months (empty base) fall back to gross pay */
t('EPF report wages: a BASIC month reports the stored Basic base, not the gross', cis_statutory_report_wages($lp['BASIC']['statutory_base'], $lp['BASIC']['gross_pay']) == (float)$lp['BASIC']['statutory_base'] && (float)$lp['BASIC']['statutory_base'] < (float)$lp['BASIC']['gross_pay']);
t('EPF report wages: a historical row with an empty statutory_base falls back to gross_pay (no rewrite of old months)', cis_statutory_report_wages('', $lp['BASIC']['gross_pay']) == (float)$lp['BASIC']['gross_pay'] && cis_statutory_report_wages(null, 12345) == 12345);
set_salary($pidA, 20000, 12000, 8000); set_salary($pidB, 20000, 12000, 8000);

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
t('setup page shows the "Statutory Calculation Basis" options (Basic Salary, Basic + DA, Gross Salary) and the help text', strpos($html, 'Statutory Calculation Basis') !== false && strpos($html, 'Basic Salary') !== false && strpos($html, 'Basic + DA') !== false && strpos($html, 'Gross Salary') !== false
    && strpos($html, 'Select whether statutory/slab-based salary limits should be calculated using Basic Salary, Basic + DA, Basic + Spl. Allowance, Basic + DA + Spl. Allowance, Basic + HRA, or Gross Salary.') !== false
    && preg_match('#value="BASIC"#', $html) && preg_match('#value="BASIC_DA"#', $html) && preg_match('#value="GROSS"#', $html));
t('setup page: the three options are shown in the order Basic Salary, Basic + DA, Gross Salary', preg_match('#value="BASIC".*?Basic Salary.*?value="BASIC_DA".*?Basic \+ DA.*?value="GROSS".*?Gross Salary#s', $html) === 1);
t('setup page: GROSS is selected for a GROSS policy (and BASIC_DA is not)', preg_match('#value="GROSS"\s+checked#', $html) && !preg_match('#value="BASIC_DA"\s+checked#', $html) && !preg_match('#value="BASIC"\s+checked#', $html));
q("UPDATE basic_setup_payroll_tb SET statutory_basis='' WHERE id='$setupId'");
$html = page('staff_payroll_setup.php', setup_post($p, null, false));
t('setup page: an existing policy with an empty / unknown stored value opens with Gross Salary selected', preg_match('#value="GROSS"\s+checked#', $html) && !preg_match('#value="BASIC"\s+checked#', $html) && !preg_match('#value="BASIC_DA"\s+checked#', $html));
q("UPDATE basic_setup_payroll_tb SET statutory_basis='GROSS' WHERE id='$setupId'");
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

/* BASIC through the page: save, reopen, survive an unrelated save, invalid input */
page('staff_payroll_setup.php', setup_post($p, 'BASIC'));
t('setup page: saving Basic Salary stores BASIC on the policy', one("SELECT statutory_basis FROM basic_setup_payroll_tb WHERE id='$setupId'") === 'BASIC');
$html = page('staff_payroll_setup.php', setup_post($p, null, false));
t('setup page: reopening shows Basic Salary selected (and only that)', preg_match('#value="BASIC"\s+checked#', $html) && !preg_match('#value="BASIC_DA"\s+checked#', $html) && !preg_match('#value="GROSS"\s+checked#', $html));
page('staff_payroll_setup.php', setup_post($p, null));
t('setup page: a save without the field leaves BASIC unchanged (an unrelated save never resets it to GROSS)', one("SELECT statutory_basis FROM basic_setup_payroll_tb WHERE id='$setupId'") === 'BASIC');
page('staff_payroll_setup.php', setup_post($p, 'junk'));
t('setup page: an invalid value saved over BASIC becomes GROSS (never stored as typed)', one("SELECT statutory_basis FROM basic_setup_payroll_tb WHERE id='$setupId'") === 'GROSS');
page('staff_payroll_setup.php', setup_post($p, 'basic_da'));
t('setup page: a lower-case posted value is normalised (stored as BASIC_DA)', one("SELECT statutory_basis FROM basic_setup_payroll_tb WHERE id='$setupId'") === 'BASIC_DA');
page('staff_payroll_setup.php', setup_post($p, 'BASIC'));
page('staff_payroll_setup.php', setup_post($p, 'BASIC_DA'));
$html = page('staff_payroll_setup.php', setup_post($p, null, false));
t('setup page: switching BASIC -> Basic + DA is saved and reopens as Basic + DA', one("SELECT statutory_basis FROM basic_setup_payroll_tb WHERE id='$setupId'") === 'BASIC_DA' && preg_match('#value="BASIC_DA"\s+checked#', $html));
page('staff_payroll_setup.php', setup_post($p, 'GROSS'));
$html = page('staff_payroll_setup.php', setup_post($p, null, false));
t('setup page: switching back to Gross Salary is saved and reopens as Gross Salary', one("SELECT statutory_basis FROM basic_setup_payroll_tb WHERE id='$setupId'") === 'GROSS' && preg_match('#value="GROSS"\s+checked#', $html));
t('the stored values never exceed the VARCHAR(10) column (no new migration needed)', max(strlen('BASIC'), strlen('BASIC_DA'), strlen('GROSS')) <= 10);

/* ================= 4. BASIC_SPL (Basic Pay + Special Allowance; salary_tb.spl_allowance, separate from DA = d_allowance) ================= */
/* 4a. the central helper (no database needed): Basic 16,000 / DA 3,000 / Special Allowance 9,600 */
$s7 = array('basic_pay' => 16000, 'basic_margin' => 4000, 'd_allowance' => 3000, 'spl_allowance' => 9600, 'hra_allowance' => 8000, 'm_allowance' => 1000, 'c_allowance' => 500, 'total_amount' => 42100);
t('BASIC_SPL helper: normalised case-insensitively; look-alikes are GROSS', cis_statutory_basis('BASIC_SPL') === 'BASIC_SPL' && cis_statutory_basis(' basic_spl ') === 'BASIC_SPL' && cis_statutory_basis('BASIC SPL') === 'GROSS' && cis_statutory_basis('BASICSPL') === 'GROSS');
t('helper bases (Basic 16,000 / DA 3,000 / Special 9,600): BASIC 16,000, BASIC_DA 19,000, BASIC_SPL 25,600, GROSS = gross salary',
    getStatutoryCalculationBase($s7, 'BASIC') == 16000 && getStatutoryCalculationBase($s7, 'BASIC_DA') == 19000 && getStatutoryCalculationBase($s7, 'BASIC_SPL') == 25600 && getStatutoryCalculationBase($s7, 'GROSS') == 42100 && getStatutoryCalculationBase($s7) == 42100);
t('BASIC_DA uses DA only (Special Allowance changes do not move it) and BASIC_SPL uses Special Allowance only (DA changes do not move it)',
    getStatutoryCalculationBase(array_merge($s7, array('spl_allowance' => 1)), 'BASIC_DA') == 19000 && getStatutoryCalculationBase(array_merge($s7, array('d_allowance' => 1)), 'BASIC_SPL') == 25600
    && getStatutoryCalculationBase(array_merge($s7, array('d_allowance' => 0)), 'BASIC_SPL') == 25600 && getStatutoryCalculationBase(array_merge($s7, array('spl_allowance' => 0)), 'BASIC_DA') == 19000);
t('BASIC_SPL helper: Grade Pay, HRA, Ph.D, Conveyance, DA and gross are excluded', getStatutoryCalculationBase(array_merge($s7, array('basic_margin' => 99999, 'hra_allowance' => 99999, 'm_allowance' => 99999, 'c_allowance' => 99999, 'd_allowance' => 99999, 'total_amount' => 999999)), 'BASIC_SPL') == 25600);
$warn = 0; set_error_handler(function () use (&$warn) { $warn++; return true; });
$miss = array(getStatutoryCalculationBase(array(), 'BASIC_SPL'), getStatutoryCalculationBase(array('basic_pay' => '16000', 'spl_allowance' => ''), 'BASIC_SPL'), getStatutoryCalculationBase(array('basic_pay' => '16000'), 'BASIC_SPL'), getStatutoryCalculationBase(null, 'BASIC_SPL'),
    getStatutoryCalculationBase(array('basic_pay' => '16000', 'd_allowance' => '3000', 'spl_allowance' => '9600.50'), 'BASIC_SPL'));
restore_error_handler();
t('BASIC_SPL helper: missing / null / empty Special Allowance counts as 0 and raises no PHP warnings', $miss === array(0.0, 16000.0, 16000.0, 0.0, 25600.5) && $warn === 0, array($miss, $warn));
$s8 = array('basic_pay' => 16000, 'd_allowance' => 3000, 'spl_allowance' => 9600, 'total_amount' => 36600);
t('BASIC_SPL helper: earned base follows LOP in the same proportion (gross 36,600: no LOP 25,600; earned 18,300 -> 12,800)', cis_statutory_earned_base($s8, 'BASIC_SPL', 36600) == 25600 && cis_statutory_earned_base($s8, 'BASIC_SPL', 18300) == 12800
    && cis_statutory_earned_base($s8, 'BASIC_DA', 36600) == 19000 && cis_statutory_earned_base($s8, 'BASIC', 36600) == 16000 && cis_statutory_earned_base($s8, 'GROSS', 36600) == 36600);

/* 4b. real processing, setup pages and saving: needs database_updates/005_special_allowance.sql. This test does NOT apply it; until it has been applied
   to the disposable *_test database (after review) that part is reported as skipped and only the "columns missing" behaviour is checked. */
$sc = cis_spl_columns_exist();
if (!($sc['policy'] && $sc['salary'] && $sc['payroll'])) {
    echo "SKIP BASIC_SPL processing / setup page / salary save tests: database_updates/005_special_allowance.sql has not been applied to this database\n";
    /* the application must behave exactly as before when the columns are missing */
    set_policy('GROSS', $LIMIT, $ESILIM); set_salary($pidA, 20000, 5000, 8000, 4000); set_salary($pidB, 20000, 5000, 8000, 4000); run(); $d = stored($pidA);
    t('without the 005 columns: payroll processing is unchanged (GROSS base = gross 37,000)', (float)$d['statutory_base'] == 37000 && (float)$d['total_amount'] == 37000, $d);
    set_policy('BASIC_SPL', $LIMIT, $ESILIM); run(); $d = stored($pidA);
    t('without the 005 columns: BASIC_SPL counts Special Allowance as 0 (base = Basic Pay 20,000), never DA', (float)$d['statutory_base'] == 20000, $d);
    $html = page('staff_payroll_setup.php', setup_post($p, null, false));
    t('without the 005 columns: Payroll Setup shows no Special Allowance checkbox but the BASIC_SPL radio is there', strpos($html, 'name="spl_allowance"') === false && strpos($html, 'value="BASIC_SPL"') !== false);
} else {
    function set_spl_flag($f) { global $setupId; q("UPDATE basic_setup_payroll_tb SET spl_allowance=" . (int)$f . " WHERE id='$setupId'"); }
    function set_salary_spl($pid, $basic, $da, $spl, $hra, $margin = 0)
    {
        $gross = $basic + $da + $spl + $hra + $margin;
        q("UPDATE salary_tb SET basic_pay='$basic', basic_margin='$margin', d_allowance='$da', spl_allowance='$spl', hra_allowance='$hra', m_allowance='0', c_allowance='0', total_amount='$gross', pf_calculation=1, esi_calculation=1 WHERE staff_id='$pid' AND del=1");
    }
    function splstored($pid) { global $M; return (float)one("SELECT spl_allowance FROM staff_payroll_tb WHERE staff_id='$pid' AND payroll_month='$M' AND del=1"); }
    $esi = function ($b) { return round($b * 0.0075, 0); };
    /* Basic 16,000 / DA 3,000 / Special 9,600 / HRA 8,000: component enabled -> gross 36,600; not enabled -> 27,000 */
    set_salary_spl($pidA, 16000, 3000, 9600, 8000); set_salary_spl($pidB, 16000, 3000, 9600, 8000);
    $r1 = array();
    foreach (array('BASIC', 'BASIC_DA', 'BASIC_SPL', 'GROSS') as $mode) { set_policy($mode, $LIMIT, $ESILIM); set_spl_flag(1); $st = run(); $r1[$mode] = stored($pidA); $r1[$mode . '_st'] = $st[$SA] ?? array(); $r1[$mode . '_spl'] = splstored($pidA); }
    t('Special Allowance enabled: bases are BASIC 16,000 / BASIC_DA 19,000 / BASIC_SPL 25,600 / GROSS 36,600 (gross includes the component)',
        (float)$r1['BASIC']['statutory_base'] == 16000 && (float)$r1['BASIC_DA']['statutory_base'] == 19000 && (float)$r1['BASIC_SPL']['statutory_base'] == 25600 && (float)$r1['GROSS']['statutory_base'] == 36600 && (float)$r1['GROSS']['total_amount'] == 36600, $r1);
    t('Special Allowance enabled: PF and ESI follow each base (PF limit 25,000 / 12%, ESI 0.75%)',
        (float)$r1['BASIC']['pf_amount'] == $pf(16000) && (float)$r1['BASIC_DA']['pf_amount'] == $pf(19000) && (float)$r1['BASIC_SPL']['pf_amount'] == 3000 && (float)$r1['GROSS']['pf_amount'] == 3000
        && (float)$r1['BASIC']['esi_amount'] == $esi(16000) && (float)$r1['BASIC_DA']['esi_amount'] == $esi(19000) && (float)$r1['BASIC_SPL']['esi_amount'] == $esi(25600) && (float)$r1['GROSS']['esi_amount'] == $esi(36600), $r1);
    t('the gross wages are the same in all four modes (the basis never changes the salary itself)', (float)$r1['BASIC']['total_amount'] == 36600 && (float)$r1['BASIC_DA']['total_amount'] == 36600 && (float)$r1['BASIC_SPL']['total_amount'] == 36600 && (float)$r1['BASIC']['gross_pay'] == (float)$r1['GROSS']['gross_pay'], $r1);
    t('the statement shows DA 3,000 and Special Allowance 9,600 in their own columns, and the month stores 9,600', ($r1['BASIC_SPL_st']['DA'] ?? null) == 3000 && ($r1['BASIC_SPL_st']['Spl. Al'] ?? null) == 9600 && $r1['BASIC_SPL_spl'] == 9600, $r1['BASIC_SPL_st']);
    $stc = statement($M, $CAT);
    t('a processed month reopens with DA 3,000 and Special Allowance 9,600', ($stc[$SA]['DA'] ?? null) == 3000 && ($stc[$SA]['Spl. Al'] ?? null) == 9600, $stc[$SA] ?? array());
    /* component not enabled in Payroll Setup: left out of the gross and out of BASIC_SPL */
    $r0 = array();
    foreach (array('BASIC', 'BASIC_DA', 'BASIC_SPL', 'GROSS') as $mode) { set_policy($mode, $LIMIT, $ESILIM); set_spl_flag(0); $st = run(); $r0[$mode] = stored($pidA); $r0[$mode . '_st'] = $st[$SA] ?? array(); $r0[$mode . '_spl'] = splstored($pidA); }
    t('Special Allowance not enabled: gross is 27,000 (as before the component existed); BASIC / BASIC_DA / GROSS bases are 16,000 / 19,000 / 27,000',
        (float)$r0['GROSS']['total_amount'] == 27000 && (float)$r0['BASIC']['statutory_base'] == 16000 && (float)$r0['BASIC_DA']['statutory_base'] == 19000 && (float)$r0['GROSS']['statutory_base'] == 27000, $r0);
    t('Special Allowance not enabled: BASIC_SPL base is Basic only (16,000), nothing is stored for the component and the statement shows 0', (float)$r0['BASIC_SPL']['statutory_base'] == 16000 && $r0['BASIC_SPL_spl'] == 0 && ($r0['BASIC_SPL_st']['Spl. Al'] ?? 0) == 0, $r0['BASIC_SPL']);
    /* thresholds */
    set_spl_flag(1);
    set_policy('BASIC_SPL', $LIMIT, 22000); run(); $d = stored($pidA);
    t('ESI limit 22,000: BASIC_SPL 25,600 exceeds it -> no ESI', $d['esi_calculate'] == 2 && (float)$d['esi_amount'] == 0, $d);
    set_policy('BASIC_DA', $LIMIT, 22000); run(); $d = stored($pidA);
    t('ESI limit 22,000: BASIC_DA 19,000 is within it -> ESI on 19,000', $d['esi_calculate'] == 1 && (float)$d['esi_amount'] == $esi(19000), $d);
    set_policy('BASIC_SPL', 20000, $ESILIM); run(); $d1 = stored($pidA); set_policy('BASIC_DA', 20000, $ESILIM); run(); $d2 = stored($pidA);
    t('PF limit 20,000: BASIC_SPL 25,600 reaches it (fixed 3,000), BASIC_DA 19,000 does not (12% of 19,000)', (float)$d1['pf_amount'] == 3000 && (float)$d2['pf_amount'] == round(19000 * 0.12, 0), array($d1['pf_amount'], $d2['pf_amount']));
    set_policy('BASIC_SPL', $LIMIT, $ESILIM); run(5); $d = stored($pidA);
    t('LOP 5 days: BASIC_SPL base = Basic + Special share (25,600 / 36,600) of the earned gross', abs((float)$d['statutory_base'] - round((float)$d['gross_pay'] * 25600 / 36600, 2)) < 0.005, $d);
    /* Payroll Setup page: Special Allowance component checkbox + basis radio */
    set_spl_flag(0);
    $post = setup_post($p, 'BASIC_SPL'); $post['spl_allowance'] = '1'; page('staff_payroll_setup.php', $post);
    $html = page('staff_payroll_setup.php', setup_post($p, null, false));
    t('setup page: ticking Special Allowance saves the flag and reopens ticked; the basis stays BASIC_SPL',
        one("SELECT spl_allowance FROM basic_setup_payroll_tb WHERE id='$setupId'") == 1 && preg_match('#name="spl_allowance"[^>]*checked#', $html) && one("SELECT statutory_basis FROM basic_setup_payroll_tb WHERE id='$setupId'") === 'BASIC_SPL');
    page('staff_payroll_setup.php', setup_post($p, 'BASIC_SPL'));
    $html = page('staff_payroll_setup.php', setup_post($p, null, false));
    t('setup page: saving without the box ticked clears the flag (component hidden) and reopens unticked', one("SELECT spl_allowance FROM basic_setup_payroll_tb WHERE id='$setupId'") == 0 && !preg_match('#name="spl_allowance"[^>]*checked#', $html) && strpos($html, 'name="spl_allowance"') !== false);
    /* salary entry: save and reload; DA and Special Allowance are separate values */
    $sid = (int)one("SELECT id FROM salary_tb WHERE staff_id='$pidA' AND del=1 ORDER BY id DESC LIMIT 1");
    q("UPDATE salary_tb SET spl_allowance='0', d_allowance='0' WHERE id='$sid'");
    page('staff_salary_setup.php', array('form_reset' => 'sp' . getmypid() . mt_rand(), 'Submit' => 'Update', 'st_id' => $pidA, 'g_id' => array($sid),
        'from_date' => array(date('m-Y', strtotime(one("SELECT from_date FROM salary_tb WHERE id='$sid'")))), 'to_date' => array(''), 'basic_pay' => array('16000'), 'basic_margin' => array('0'), 'd_allowance' => array('3000'),
        'spl_allowance' => array('9600'), 'hra_allowance' => array('8000'), 'm_allowance' => array('0'), 'c_allowance' => array('0'), 'total_amount' => array('36600'), 'pf_calculation' => array(0 => '1'), 'esi_calculation' => array(0 => '1')));
    $sv = rowsOf("SELECT basic_pay, d_allowance, spl_allowance FROM salary_tb WHERE id='$sid'")[0] ?? array();
    t('salary entry: Special Allowance 9,600 is saved in its own column and DA 3,000 stays in d_allowance', ($sv['spl_allowance'] ?? null) == '9600' && ($sv['d_allowance'] ?? null) == '3000' && ($sv['basic_pay'] ?? null) == '16000', $sv);
    /* the four options still round-trip through the setup page */
    foreach (array('BASIC', 'BASIC_DA', 'BASIC_SPL', 'GROSS') as $mode) {
        page('staff_payroll_setup.php', setup_post($p, $mode)); $html = page('staff_payroll_setup.php', setup_post($p, null, false));
        t("setup page: $mode saves and reopens with only it selected", one("SELECT statutory_basis FROM basic_setup_payroll_tb WHERE id='$setupId'") === $mode && preg_match('#value="' . $mode . '"\s+checked#', $html));
    }
}
t('BASIC_SPL fits the VARCHAR(10) column (no change needed for the basis itself)', strlen('BASIC_SPL') <= 10);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
