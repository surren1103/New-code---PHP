<?PHP
/*
 * Regression test: Payroll Setup -> "Statutory Calculation Basis" option "Basic + HRA" (stored as BASIC_HRA).
 *
 *   BASIC_HRA = Basic Pay (basic_pay) + HRA (hra_allowance); DA, Special Allowance, Grade Pay, the other allowances and the gross are not used.
 *
 * Covers the central helper (getStatutoryCalculationBase / cis_statutory_earned_base) with the ten agreed cases, that the five existing options keep their behaviour,
 * the stored value fitting the existing VARCHAR(10) column, real Salary Statement processing (PF "If Salary Exceeds", PF percentage, ESI "Maximum Salary for ESI",
 * ESI percentage, LOP share, HRA switched off in Payroll Setup, decimal amounts, the base stored with the month), GROSS against BASIC_HRA (PF and ESI both follow
 * the configured basis), the ESI report showing the wage figure ESI was calculated on, and the Payroll Setup page (radio shown, saved, shown again after reopening,
 * other policies untouched).
 *
 * Host PHP, DISPOSABLE database only (name must end in _test) which already has database_updates/004 and 005 applied - this test never applies a migration:
 *   php regression/payroll/statutory_basis_hra_test.php
 * Restores the payroll, salary and policy rows it changes.
 */
/* child mode: runs the ESI Excel export (a GET page) with a Global session and every PHP error written to STDERR; the .xlsx goes to STDOUT */
if (PHP_SAPI === 'cli' && ($argv[1] ?? '') === 'excel') {
    $root = dirname(__DIR__, 2);
    chdir($root);
    $_SERVER = array_merge($_SERVER, array('REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'localhost', 'SERVER_NAME' => 'localhost', 'HTTP_USER_AGENT' => 'hra-regression',
        'REQUEST_URI' => '/payroll_individual_report_excel_report.php', 'SCRIPT_NAME' => '/payroll_individual_report_excel_report.php', 'PHP_SELF' => '/payroll_individual_report_excel_report.php', 'SCRIPT_FILENAME' => "$root/payroll_individual_report_excel_report.php"));
    ini_set('session.save_path', sys_get_temp_dir());
    error_reporting(E_ALL);
    set_error_handler(function ($no, $str, $file, $line) { fwrite(STDERR, "PHPERR $no $str " . basename($file) . ":$line\n"); return true; });
    register_shutdown_function(function () { $e = error_get_last(); if ($e && in_array($e['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR), true)) fwrite(STDERR, "FATAL {$e['message']} " . basename($e['file']) . ":{$e['line']}\n"); });
    session_start();
    $_SESSION['empusername_login'] = 'hra-test'; $_SESSION['empuserauth_login'] = 'Global'; $_SESSION['empuserid_login'] = '0';
    $_GET = json_decode($argv[2], true); $_REQUEST = $_GET;
    include 'payroll_individual_report_excel_report.php';
    exit(0);
}
require __DIR__ . '/_payroll_test_lib.php';
$M = getenv('SB_MONTH') ?: '2026-09-01';
$SA = getenv('SB_STAFF_A') ?: '10001';
$SB = getenv('SB_STAFF_B') ?: '10002';
$CAT = getenv('SB_CATEGORY') ?: '253';
$GLOBALS['__CIS_MYSQLI'] = $db;
require_once dirname(__DIR__, 2) . '/payroll_statutory_lib.php';

/* ================= 1. the central helper (no database needed) ================= */
$S = array('basic_pay' => 15000, 'd_allowance' => 2000, 'hra_allowance' => 5000, 'spl_allowance' => 3000, 'total_amount' => 25000);
t('Case 1: Basic 15,000 + HRA 5,000 = 20,000 (DA 2,000 and Special 3,000 excluded)', getStatutoryCalculationBase($S, 'BASIC_HRA') == 20000);
t('Case 2: HRA 0 -> 15,000', getStatutoryCalculationBase(array('basic_pay' => 15000, 'hra_allowance' => 0, 'total_amount' => 15000), 'BASIC_HRA') == 15000);
$warn = 0; set_error_handler(function () use (&$warn) { $warn++; return true; });
$miss = array(getStatutoryCalculationBase(array('basic_pay' => 15000, 'hra_allowance' => null), 'BASIC_HRA'), getStatutoryCalculationBase(array('basic_pay' => '15000', 'hra_allowance' => ''), 'BASIC_HRA'),
    getStatutoryCalculationBase(array('basic_pay' => '15000'), 'BASIC_HRA'), getStatutoryCalculationBase(array(), 'BASIC_HRA'), getStatutoryCalculationBase(null, 'BASIC_HRA'));
restore_error_handler();
t('Case 3: HRA NULL / empty / missing counts as 0 like the other components (15,000) and raises no PHP warnings', $miss === array(15000.0, 15000.0, 15000.0, 0.0, 0.0) && $warn === 0, array($miss, $warn));
$dec = getStatutoryCalculationBase(array('basic_pay' => '15500.50', 'hra_allowance' => '4250.75', 'd_allowance' => '2000', 'spl_allowance' => '3000'), 'BASIC_HRA');
t('Case 4: decimals 15,500.50 + 4,250.75 = 19,751.25', abs($dec - 19751.25) < 0.0001, $dec);
t('Case 5: existing Basic + DA on the same salary = 17,000 (HRA not added)', getStatutoryCalculationBase($S, 'BASIC_DA') == 17000);
t('Case 6: existing Basic + Spl. Allowance = 18,000', getStatutoryCalculationBase($S, 'BASIC_SPL') == 18000);
t('Case 7: existing Basic + DA + Spl. Allowance = 20,000 (HRA not added)', getStatutoryCalculationBase($S, 'BASIC_DASP') == 20000);
t('Case 8: Gross Salary = 25,000 (also the default)', getStatutoryCalculationBase($S, 'GROSS') == 25000 && getStatutoryCalculationBase($S) == 25000);
t('Case 10: Basic Salary = 15,000; the existing options never use HRA (changing HRA moves only BASIC_HRA and GROSS)',
    getStatutoryCalculationBase($S, 'BASIC') == 15000
    && getStatutoryCalculationBase(array_merge($S, array('hra_allowance' => 9000, 'total_amount' => 29000)), 'BASIC') == 15000
    && getStatutoryCalculationBase(array_merge($S, array('hra_allowance' => 9000, 'total_amount' => 29000)), 'BASIC_DA') == 17000
    && getStatutoryCalculationBase(array_merge($S, array('hra_allowance' => 9000, 'total_amount' => 29000)), 'BASIC_SPL') == 18000
    && getStatutoryCalculationBase(array_merge($S, array('hra_allowance' => 9000, 'total_amount' => 29000)), 'BASIC_DASP') == 20000
    && getStatutoryCalculationBase(array_merge($S, array('hra_allowance' => 9000, 'total_amount' => 29000)), 'BASIC_HRA') == 24000);
t('BASIC_HRA ignores DA, Special Allowance, Grade Pay, Ph.D, Conveyance and the gross total',
    getStatutoryCalculationBase(array_merge($S, array('d_allowance' => 99999, 'spl_allowance' => 99999, 'basic_margin' => 99999, 'm_allowance' => 99999, 'c_allowance' => 99999, 'total_amount' => 999999)), 'BASIC_HRA') == 20000);
t('normalisation: BASIC_HRA accepted case-insensitively and trimmed; look-alikes are GROSS; the old values resolve as before',
    cis_statutory_basis('BASIC_HRA') === 'BASIC_HRA' && cis_statutory_basis(' basic_hra ') === 'BASIC_HRA' && cis_statutory_basis('BASIC HRA') === 'GROSS' && cis_statutory_basis('BASIC_HRA_DA') === 'GROSS' && cis_statutory_basis('HRA') === 'GROSS'
    && cis_statutory_basis('BASIC') === 'BASIC' && cis_statutory_basis('BASIC_DA') === 'BASIC_DA' && cis_statutory_basis('BASIC_SPL') === 'BASIC_SPL' && cis_statutory_basis('BASIC_DASP') === 'BASIC_DASP'
    && cis_statutory_basis('GROSS') === 'GROSS' && cis_statutory_basis('') === 'GROSS' && cis_statutory_basis(null) === 'GROSS');
t('the stored value fits the existing VARCHAR(10) column (no schema change)', strlen('BASIC_HRA') <= 10 && (string)one("SELECT character_maximum_length FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='basic_setup_payroll_tb' AND column_name='statutory_basis'") >= 10);
t('earned base follows LOP in the same proportion (gross 25,000: earned 25,000 -> 20,000, earned 12,500 -> 10,000); GROSS unchanged; zero gross gives 0',
    cis_statutory_earned_base($S, 'BASIC_HRA', 25000) == 20000 && cis_statutory_earned_base($S, 'BASIC_HRA', 12500) == 10000 && cis_statutory_earned_base($S, 'GROSS', 12500) == 12500
    && cis_statutory_earned_base(array('basic_pay' => 0, 'total_amount' => 0), 'BASIC_HRA', 100) == 0);

/* ================= 2. real processing and the Payroll Setup page (disposable database with migrations 004 + 005) ================= */
$sc = cis_spl_columns_exist();
if (!($sc['policy'] && $sc['salary'] && $sc['payroll'] && cis_statutory_columns_exist()['policy'] && cis_statutory_columns_exist()['payroll'])) { echo "SKIP: database_updates/004 and 005 have not been applied to this database - processing and page tests not run\n"; echo "\n$pass passed, $fail failed\n"; exit($fail ? 1 : 0); }

$pidA = one("SELECT id FROM staff_profile_tb WHERE staff_id='" . esc($SA) . "' AND del=1");
$pidB = one("SELECT id FROM staff_profile_tb WHERE staff_id='" . esc($SB) . "' AND del=1");
if (!$pidA || !$pidB) { fwrite(STDERR, "test employees not found\n"); exit(2); }
$setupId = one("SELECT att_category FROM staff_profile_tb WHERE id='$pidA'");
snapshot('staff_payroll_tb', "payroll_month='$M'");
snapshot('staff_payroll_log', "payroll_month='$M'");
snapshot('salary_tb', "staff_id IN ('$pidA','$pidB')");
snapshot('basic_setup_payroll_tb', "id='$setupId'");
register_shutdown_function('restore_all');
$otherPolicies = one("SELECT MD5(GROUP_CONCAT(CONCAT_WS('|', id, statutory_basis, pf_percentage, salary_limit, esi_limit, esi_amount, hra_allowance) ORDER BY id)) FROM basic_setup_payroll_tb WHERE id<>'$setupId'");

function set_policy($basis, $limit, $esiLimit, $hraFlag = 1)
{
    global $setupId;
    q("UPDATE basic_setup_payroll_tb SET pf_calculation=1, pf_percentage='12', salary_limit='$limit', pf_amount='3000', esi_calculation=1, esi_limit='$esiLimit', esi_amount='0.75',
        basic_pay=1, basic_margin=1, hra_allowance=" . (int)$hraFlag . ", d_allowance=1, m_allowance=1, c_allowance=1, spl_allowance=1, statutory_basis='" . esc($basis) . "' WHERE id='$setupId'");
}
function set_salary($pid, $basic, $da, $spl, $hra)
{
    $gross = (float)$basic + (float)$da + (float)$spl + (float)$hra;
    q("UPDATE salary_tb SET basic_pay='$basic', basic_margin='0', d_allowance='$da', spl_allowance='$spl', hra_allowance='$hra', m_allowance='0', c_allowance='0', total_amount='$gross', pf_calculation=1, esi_calculation=1 WHERE staff_id='$pid' AND del=1");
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
    return rowsOf("SELECT total_amount, lop_amount, gross_pay, pf_amount, pf_calculate, esi_amount, esi_calculate, net_pay, statutory_base, hra_allowance, d_allowance, spl_allowance FROM staff_payroll_tb WHERE staff_id='$pid' AND payroll_month='$M' AND del=1")[0] ?? array();
}
$pfAt = function ($base, $limit) { return $base >= $limit ? 3000 : round(($base / 100) * 12, 0); };
$esiOf = function ($base) { return round($base * 0.0075, 0); };

/* HRA_ONLY=excel_basic: only the ESI Excel export for the BASIC option (a quick independent check of the export; same snapshot / restore as the full run) */
if (getenv('HRA_ONLY') === 'excel_basic') {
    $esiEr = (float)one("SELECT esi_er FROM basic_pfesi_setup WHERE del=1 AND from_month<='$M' AND to_month>='$M' ORDER BY from_month DESC");
    set_salary($pidA, 15000, 2000, 3000, 5000); set_salary($pidB, 15000, 2000, 3000, 5000);
    set_policy('BASIC', 19000, 30000); run(); $s = stored($pidA);
    t('BASIC processing: base 15,000, ESI ' . $esiOf(15000) . ' (eligible), gross 25,000', (float)$s['statutory_base'] == 15000 && $s['esi_calculate'] == 1 && (float)$s['esi_amount'] == $esiOf(15000) && (float)$s['gross_pay'] == 25000, $s);
    $x = excel_esi($M, $CAT, $SA);
    echo "info: exit code {$x['rc']}, timeout " . ($x['timeout'] ? 'yes' : 'no') . ", {$x['seconds']} s, .xlsx signature at byte " . var_export($x['pk_at'], true) . ", fatal " . ($x['fatal'] ? 'yes' : 'no') . ", PHP notices/warnings {$x['warnings']}\n";
    echo "info: header F-I: " . json_encode(array_intersect_key((array)$x['header'], array_flip(array('F', 'G', 'H', 'I')))) . "; row F-I: " . json_encode($x['row']) . "; esi_er $esiEr\n";
    $kinds = array(); foreach (explode("\n", $x['err']) as $ln) if (preg_match('/^PHPERR (\d+) (.*)$/', $ln, $m)) { $k = $m[1] . ' ' . $m[2]; $kinds[$k] = ($kinds[$k] ?? 0) + 1; }
    foreach ($kinds as $k => $c) echo "notice x$c: $k\n";
    t('Excel (BASIC): the child exits with code 0 within the timeout and writes a valid .xlsx with no PHP fatal error', $x['rc'] === 0 && !$x['timeout'] && $x['pk_at'] !== false && !$x['fatal'] && $x['row'] !== null, array('rc' => $x['rc'], 'timeout' => $x['timeout'], 'pk_at' => $x['pk_at'], 'err' => substr($x['err'], 0, 2000)));
    t('Excel (BASIC): wages 15,000, employee ESI = stored ESI, employer ESI = esi_er% of 15,000, total = both, column "Wages(RS)"',
        $x['row'] !== null && $x['row']['F'] == 15000 && $x['row']['G'] == (float)$s['esi_amount'] && $x['row']['H'] == round(15000 / 100 * $esiEr, 0) && $x['row']['I'] == $x['row']['G'] + $x['row']['H'] && ($x['header']['F'] ?? null) === 'Wages(RS)', $x['row']);
    echo "\n$pass passed, $fail failed\n";
    exit($fail ? 1 : 0);
}

/* the agreed example on the real statement: Basic 15,000 / DA 2,000 / HRA 5,000 / Special 3,000 -> gross 25,000 */
set_salary($pidA, 15000, 2000, 3000, 5000); set_salary($pidB, 15000, 2000, 3000, 5000);
$r = array();
foreach (array('BASIC', 'BASIC_DA', 'BASIC_SPL', 'BASIC_DASP', 'BASIC_HRA', 'GROSS') as $mode) { set_policy($mode, 19000, 30000); run(); $r[$mode] = stored($pidA); }
t('processing: statutory_base BASIC 15,000 / BASIC_DA 17,000 / BASIC_SPL 18,000 / BASIC_DASP 20,000 / BASIC_HRA 20,000 / GROSS 25,000',
    (float)$r['BASIC']['statutory_base'] == 15000 && (float)$r['BASIC_DA']['statutory_base'] == 17000 && (float)$r['BASIC_SPL']['statutory_base'] == 18000
    && (float)$r['BASIC_DASP']['statutory_base'] == 20000 && (float)$r['BASIC_HRA']['statutory_base'] == 20000 && (float)$r['GROSS']['statutory_base'] == 25000, $r);
t('processing: the gross wages are 25,000 in every mode and the HRA paid is 5,000 (the basis never changes the salary)',
    (float)$r['BASIC_HRA']['total_amount'] == 25000 && (float)$r['BASIC_HRA']['gross_pay'] == 25000 && (float)$r['BASIC_HRA']['hra_allowance'] == 5000 && (float)$r['GROSS']['gross_pay'] == 25000 && (float)$r['BASIC']['gross_pay'] == 25000, $r);
t('processing: PF limit 19,000 - BASIC_HRA 20,000 reaches it (fixed 3,000), BASIC_DA 17,000 / BASIC_SPL 18,000 / BASIC 15,000 pay 12%',
    (float)$r['BASIC_HRA']['pf_amount'] == 3000 && (float)$r['BASIC_DA']['pf_amount'] == $pfAt(17000, 19000) && (float)$r['BASIC_SPL']['pf_amount'] == $pfAt(18000, 19000) && (float)$r['BASIC']['pf_amount'] == $pfAt(15000, 19000), $r);
set_policy('BASIC_HRA', 25000, 30000); run(); $p1 = stored($pidA);
t('processing: PF below the limit - 12% of 20,000 = 2,400 (not of the gross 25,000)', (float)$p1['pf_amount'] == 2400 && $p1['pf_calculate'] == 1, $p1);
set_policy('BASIC_HRA', 25000, 19000); run(); $e1 = stored($pidA); set_policy('BASIC_DA', 25000, 19000); run(); $e2 = stored($pidA);
t('processing: ESI limit 19,000 - BASIC_HRA 20,000 exceeds it (no ESI) while BASIC_DA 17,000 is eligible (ESI on 17,000)', $e1['esi_calculate'] == 2 && (float)$e1['esi_amount'] == 0 && $e2['esi_calculate'] == 1 && (float)$e2['esi_amount'] == $esiOf(17000), array($e1, $e2));
set_policy('BASIC_HRA', 25000, 21000); run(); $e3 = stored($pidA); set_policy('GROSS', 25000, 21000); run(); $e4 = stored($pidA);
t('processing: ESI limit 21,000 - BASIC_HRA is eligible with ESI (0.75%) on 20,000; GROSS 25,000 is above the limit', $e3['esi_calculate'] == 1 && (float)$e3['esi_amount'] == $esiOf(20000) && $e4['esi_calculate'] == 2 && (float)$e4['esi_amount'] == 0, array($e3, $e4));
/* an employee without HRA */
set_salary($pidA, 15000, 2000, 3000, 0); set_policy('BASIC_HRA', 25000, 30000); run(); $n = stored($pidA);
t('processing: employee without HRA -> base 15,000 (PF 1,800, ESI on 15,000)', (float)$n['statutory_base'] == 15000 && (float)$n['pf_amount'] == 1800 && (float)$n['esi_amount'] == $esiOf(15000), $n);
/* HRA switched off in Payroll Setup: left out of the gross and of the base, as DA / Special Allowance are when switched off */
set_salary($pidA, 15000, 2000, 3000, 5000); set_policy('BASIC_HRA', 25000, 30000, 0); run(); $o = stored($pidA);
t('HRA not enabled in Payroll Setup: it is left out (gross 20,000, base 15,000, HRA stored 0)', (float)$o['statutory_base'] == 15000 && (float)$o['total_amount'] == 20000 && (float)$o['hra_allowance'] == 0, $o);
/* decimals on the real statement */
set_salary($pidA, '15500.50', '2000', '3000', '4250.75'); set_policy('BASIC_HRA', 25000, 30000); run(); $d = stored($pidA);
t('processing: decimal salary 15,500.50 + HRA 4,250.75 -> base 19,751.25, PF 12% rounded as before (2,370)', abs((float)$d['statutory_base'] - 19751.25) < 0.005 && (float)$d['pf_amount'] == round(19751.25 * 0.12, 0), $d);
/* LOP: the base follows the earned share (Basic + HRA share of the gross, 20,000 / 25,000) */
set_salary($pidA, 15000, 2000, 3000, 5000); set_policy('BASIC_HRA', 25000, 30000); run(5); $l = stored($pidA);
t('LOP 5 days: base = earned gross x (20,000 / 25,000), PF/ESI follow it', abs((float)$l['statutory_base'] - round((float)$l['gross_pay'] * 20000 / 25000, 2)) < 0.005 && (float)$l['lop_amount'] > 0
    && (float)$l['pf_amount'] == $pfAt((float)$l['statutory_base'], 25000) && (float)$l['esi_amount'] == $esiOf((float)$l['statutory_base']), $l);

/* PF and ESI both follow the configured basis: GROSS and BASIC_HRA policies on the same salary (PF limit 25,000, ESI limit 30,000) */
$pe = array();
foreach (array('GROSS' => 0, 'BASIC_HRA' => 0) as $k => $lopDays) { set_policy($k, 25000, 30000); run($lopDays); $pe[$k] = stored($pidA); }
t('GROSS policy: PF and ESI on the gross 25,000 (PF reaches the limit -> fixed 3,000; ESI 0.75% of 25,000)', (float)$pe['GROSS']['statutory_base'] == 25000 && (float)$pe['GROSS']['pf_amount'] == 3000 && $pe['GROSS']['esi_calculate'] == 1 && (float)$pe['GROSS']['esi_amount'] == $esiOf(25000), $pe['GROSS']);
t('BASIC_HRA policy: PF and ESI on Basic + HRA 20,000 (PF 12% = 2,400; ESI 0.75% of 20,000); the gross stays 25,000',
    (float)$pe['BASIC_HRA']['statutory_base'] == 20000 && (float)$pe['BASIC_HRA']['pf_amount'] == 2400 && $pe['BASIC_HRA']['esi_calculate'] == 1 && (float)$pe['BASIC_HRA']['esi_amount'] == $esiOf(20000) && (float)$pe['BASIC_HRA']['gross_pay'] == 25000, $pe['BASIC_HRA']);
t('net pay differs between GROSS and BASIC_HRA by exactly the PF + ESI difference',
    round((float)$pe['BASIC_HRA']['net_pay'] - (float)$pe['GROSS']['net_pay'], 2) == round(((float)$pe['GROSS']['pf_amount'] + (float)$pe['GROSS']['esi_amount']) - ((float)$pe['BASIC_HRA']['pf_amount'] + (float)$pe['BASIC_HRA']['esi_amount']), 2), $pe);
/* the ESI report (Payroll Individual Report -> ESI) shows the wage figure ESI was calculated on: the stored statutory base (gross pay for GROSS) */
$esiEr = (float)one("SELECT esi_er FROM basic_pfesi_setup WHERE del=1 AND from_month<='$M' AND to_month>='$M' ORDER BY from_month DESC");
function esi_report_row($month, $cat, $sid)
{
    $rep = page('payroll_individual_report.php', array('payroll_month' => $month, 'search_category' => array($cat), 'report_for' => 'esi', 'row_per_page' => '1000', 'copy_type' => 'Default Copy', 'Submit' => 'Generate'));
    $cells = array();
    preg_match_all('#<tr[^>]*>(.*?)</tr>#s', $rep, $trs);
    foreach ($trs[1] as $tr) if (strpos($tr, '>' . $sid . '<') !== false) { preg_match_all('#<t[dh][^>]*>(.*?)</t[dh]>#s', $tr, $c); $cells = array_map(function ($x) { return (float)str_replace(',', '', trim(html_entity_decode(strip_tags($x)))); }, $c[1]); }
    return $cells;
}
set_policy('BASIC_HRA', 25000, 30000); run(); $er = stored($pidA); $cells = esi_report_row($M, $CAT, $SA);
t('ESI report (BASIC_HRA): wages = the stored base 20,000 (not the gross 25,000), employee share = the stored ESI on it, employer share = esi_er% of the same 20,000',
    count($cells) >= 10 && $cells[6] == (float)$er['statutory_base'] && $cells[6] == 20000 && $cells[7] == (float)$er['esi_amount'] && $cells[7] == $esiOf(20000) && $cells[8] == round(20000 / 100 * $esiEr, 0), array($cells, $er, $esiEr));
set_policy('GROSS', 25000, 30000); run(); $eg = stored($pidA); $cells = esi_report_row($M, $CAT, $SA);
t('ESI report (GROSS): wages = gross pay 25,000 as before, employee share = the stored ESI, employer share = esi_er% of 25,000',
    count($cells) >= 10 && $cells[6] == (float)$eg['gross_pay'] && $cells[6] == 25000 && $cells[7] == (float)$eg['esi_amount'] && $cells[8] == round(25000 / 100 * $esiEr, 0), array($cells, $eg, $esiEr));
t('ESI report: a month processed before the setting existed (empty statutory_base) still shows its gross pay', cis_statutory_report_wages('', 25000) == 25000 && cis_statutory_report_wages(null, 25000) == 25000);

/* the ESI Excel export (Payroll Individual Report -> ESI -> Export XLS = payroll_individual_report_excel_report.php?flag=3), parsed from the real .xlsx.
   The child writes stdout and stderr to temporary files, not pipes: with pipes a full stderr buffer (one line per legacy PHP notice) blocks the child while the parent
   is still reading stdout, and both wait forever. The child is waited for up to HRA_EXCEL_TIMEOUT seconds (default 120) and killed with its process tree after that. */
function excel_esi($month, $cat, $sid)
{
    $get = array('t' => 'ajax', 'title' => 'esi', 'payroll_month' => $month, 'print_setup' => '', 'transfer_ref' => '', 'search_category' => " AND ( A.job_category='$cat' )", 'flag' => '3');
    $limit = (int)(getenv('HRA_EXCEL_TIMEOUT') ?: 120);
    $outF = tempnam(sys_get_temp_dir(), 'hraout'); $errF = tempnam(sys_get_temp_dir(), 'hraerr');
    $res = array('rc' => -1, 'timeout' => false, 'seconds' => 0.0, 'pk_at' => false, 'fatal' => false, 'warnings' => 0, 'err' => '', 'header' => null, 'row' => null);
    $out = '';
    try {
        $start = microtime(true);
        $p = proc_open(array(PHP_BINARY, __FILE__, 'excel', json_encode($get)), array(1 => array('file', $outF, 'w'), 2 => array('file', $errF, 'w')), $pipes, dirname(__DIR__, 2));
        if (!is_resource($p)) { $res['err'] = 'proc_open failed'; return $res; }
        $st = proc_get_status($p);
        while ($st['running'] && microtime(true) - $start < $limit) { usleep(200000); $st = proc_get_status($p); }
        if ($st['running']) {
            $res['timeout'] = true;
            if (DIRECTORY_SEPARATOR === '\\') exec('taskkill /T /F /PID ' . (int)$st['pid'] . ' 2>NUL'); else proc_terminate($p, 9);
            proc_close($p);
        } else {
            $rc = $st['exitcode'];                      // proc_close() returns -1 once proc_get_status() has seen the exit
            proc_close($p);
            $res['rc'] = $rc;
        }
        $res['seconds'] = round(microtime(true) - $start, 1);
        $out = (string)@file_get_contents($outF); $err = (string)@file_get_contents($errF);
        $res['err'] = $err;
        $res['pk_at'] = strpos($out, "PK\x03\x04");
        $res['fatal'] = (bool)preg_match('/^(FATAL|PHPERR (1|4|16|64|256) )|Uncaught/m', $err);
        $res['warnings'] = substr_count($err, 'PHPERR ');
    } finally {
        foreach (array($outF, $errF) as $f) for ($i = 0; $i < 10 && is_file($f) && !@unlink($f); $i++) usleep(100000);
    }
    if ($res['timeout'] || $res['pk_at'] === false) return $res;
    $tmp = tempnam(sys_get_temp_dir(), 'hra'); $f = $tmp . '.xlsx'; file_put_contents($f, substr($out, $res['pk_at'])); @unlink($tmp);
    $z = new ZipArchive();
    if ($z->open($f) !== true) { @unlink($f); return $res; }
    $shared = array();
    if (($ss = $z->getFromName('xl/sharedStrings.xml')) !== false) foreach (simplexml_load_string($ss)->si as $si) $shared[] = isset($si->t) ? (string)$si->t : (string)implode('', array_map('strval', $si->xpath('.//*[local-name()="t"]')));
    $grid = array();
    foreach (simplexml_load_string($z->getFromName('xl/worksheets/sheet1.xml'))->sheetData->row as $row)
        foreach ($row->c as $c) { $t = (string)$c['t']; $v = $t === 's' ? $shared[(int)$c->v] : ($t === 'inlineStr' ? (string)$c->is->t : (string)$c->v); preg_match('/^([A-Z]+)(\d+)$/', (string)$c['r'], $m); $grid[(int)$m[2]][$m[1]] = $v; }
    $z->close(); @unlink($f);
    $res['header'] = $grid[1] ?? null;
    foreach ($grid as $n => $cells) if ($n > 1 && trim($cells['A'] ?? '') === (string)$sid) $res['row'] = array_map(function ($x) { return (float)str_replace(',', '', trim($x)); }, array('F' => $cells['F'] ?? '', 'G' => $cells['G'] ?? '', 'H' => $cells['H'] ?? '', 'I' => $cells['I'] ?? ''));
    return $res;
}

/* all six options on the agreed example (Basic 15,000 / DA 2,000 / HRA 5,000 / Special 3,000, gross 25,000), PF limit 19,000, ESI limit 30,000:
   processing, the on-screen ESI report and the ESI Excel export must all use the same base for PF, employee ESI and employer ESI */
$expect = array('BASIC' => 15000, 'BASIC_DA' => 17000, 'BASIC_SPL' => 18000, 'BASIC_DASP' => 20000, 'BASIC_HRA' => 20000, 'GROSS' => 25000);
set_salary($pidA, 15000, 2000, 3000, 5000); set_salary($pidB, 15000, 2000, 3000, 5000);
foreach ($expect as $mode => $base) {
    set_policy($mode, 19000, 30000); run(); $s = stored($pidA);
    t("six options [$mode]: base $base, PF " . $pfAt($base, 19000) . ", ESI " . $esiOf($base) . " (eligible), gross 25,000 unchanged",
        (float)$s['statutory_base'] == $base && (float)$s['pf_amount'] == $pfAt($base, 19000) && $s['esi_calculate'] == 1 && (float)$s['esi_amount'] == $esiOf($base) && (float)$s['gross_pay'] == 25000 && (float)$s['total_amount'] == 25000, $s);
    $sc = esi_report_row($M, $CAT, $SA);
    t("six options [$mode]: on-screen ESI report - wages $base, employee = stored ESI, employer = esi_er% of $base", count($sc) >= 10 && $sc[6] == $base && $sc[7] == (float)$s['esi_amount'] && $sc[8] == round($base / 100 * $esiEr, 0) && $sc[9] == $sc[7] + $sc[8], $sc);
    $x = excel_esi($M, $CAT, $SA);
    t("six options [$mode]: Excel ESI export - valid .xlsx, no PHP fatal error, wages $base, employee = stored ESI, employer = esi_er% of $base, total = both",
        $x['rc'] === 0 && $x['pk_at'] !== false && !$x['fatal'] && $x['row'] !== null && $x['row']['F'] == $base && $x['row']['G'] == (float)$s['esi_amount'] && $x['row']['H'] == round($base / 100 * $esiEr, 0) && $x['row']['I'] == $x['row']['G'] + $x['row']['H'],
        array('rc' => $x['rc'], 'timeout' => $x['timeout'], 'seconds' => $x['seconds'], 'pk_at' => $x['pk_at'], 'fatal' => $x['fatal'], 'row' => $x['row'], 'err' => substr($x['err'], 0, 2000)));
}
t('Excel ESI export: the wage column is labelled "Wages(RS)" (it shows the figure ESI was calculated on, like the EPF export)', ($x['header']['F'] ?? null) === 'Wages(RS)', $x['header']);
t('on-screen ESI report: the wage column is labelled "Wages (Rs)"', strpos(page('payroll_individual_report.php', array('payroll_month' => $M, 'search_category' => array($CAT), 'report_for' => 'esi', 'row_per_page' => '1000', 'copy_type' => 'Default Copy', 'Submit' => 'Generate')), 'Wages<br>(Rs)</th>') !== false);
echo "info: Excel export PHP notices/warnings (legacy code, not fatal) in the last run: {$x['warnings']}\n";

/* Payroll Setup page */
set_policy('GROSS', 25000, 30000);
$p = rowsOf("SELECT * FROM basic_setup_payroll_tb WHERE id='$setupId'")[0];
function setup_post($p, $basis, $submit = true)
{
    $post = array('form_reset' => 'sh' . getmypid() . mt_rand(), 'payroll_type' => $p['id'], 'payroll_title' => $p['payroll_type'], 'staff_id' => (string)$p['staff_id'], 'pf_percentage' => $p['pf_percentage'], 'salary_limit' => $p['salary_limit'],
        'pf_amount' => $p['pf_amount'], 'paryroll_calculation' => '1', 'esi_calculation' => '1', 'esi_limit' => $p['esi_limit'], 'esi_amount' => $p['esi_amount'], 'day_type' => $p['day_type'], 'day_count' => $p['day_count'],
        'payroll_start' => $p['payroll_start'], 'basic_pay' => '1', 'basic_margin' => '1', 'hra_allowance' => '1', 'd_allowance' => '1', 'spl_allowance' => '1', 'm_allowance' => '1', 'c_allowance' => '1');
    if ($basis !== null) $post['statutory_basis'] = $basis;
    if ($submit) $post['Submit'] = 'Update';
    return $post;
}
$html = page('staff_payroll_setup.php', setup_post($p, null, false));
t('setup page: "Basic + HRA" radio is shown in the order Basic, Basic + DA, Basic + Spl., Basic + DA + Spl., Basic + HRA, Gross',
    preg_match('#value="BASIC".*?Basic Salary.*?value="BASIC_DA".*?Basic \+ DA .*?value="BASIC_SPL".*?Basic \+ Spl\. Allowance.*?value="BASIC_DASP".*?Basic \+ DA \+ Spl\. Allowance.*?value="BASIC_HRA".*?Basic \+ HRA.*?value="GROSS".*?Gross Salary#s', $html) === 1);
t('setup page: the new radio has the same markup as the existing ones', preg_match('#<label> <input name="statutory_basis" type="radio" value="BASIC_HRA"\s*/> Basic \+ HRA </label> &nbsp;&nbsp;&nbsp;#', $html) === 1);
t('setup page: an existing GROSS configuration still opens with only Gross Salary selected', preg_match('#value="GROSS"\s+checked#', $html) && !preg_match('#value="(BASIC|BASIC_DA|BASIC_SPL|BASIC_DASP|BASIC_HRA)"\s+checked#', $html));
t('setup page: the help text names the new option', strpos($html, 'Basic + DA + Spl. Allowance, Basic + HRA, or Gross Salary.') !== false);
page('staff_payroll_setup.php', setup_post($p, 'BASIC_HRA'));
$html = page('staff_payroll_setup.php', setup_post($p, null, false));
t('Case 9: saving Basic + HRA stores BASIC_HRA and reopens with only it selected', one("SELECT statutory_basis FROM basic_setup_payroll_tb WHERE id='$setupId'") === 'BASIC_HRA'
    && preg_match('#value="BASIC_HRA"\s+checked#', $html) && !preg_match('#value="(BASIC|BASIC_DA|BASIC_SPL|BASIC_DASP|GROSS)"\s+checked#', $html));
page('staff_payroll_setup.php', setup_post($p, null));
t('setup page: a save without the field leaves BASIC_HRA unchanged (no default overwrites it)', one("SELECT statutory_basis FROM basic_setup_payroll_tb WHERE id='$setupId'") === 'BASIC_HRA');
page('staff_payroll_setup.php', setup_post($p, 'basic_hra'));
t('setup page: a lower-case posted value is normalised to BASIC_HRA', one("SELECT statutory_basis FROM basic_setup_payroll_tb WHERE id='$setupId'") === 'BASIC_HRA');
page('staff_payroll_setup.php', setup_post($p, 'BASIC_HRA_X'));
t('setup page: an invalid value is stored as GROSS (server-side validation)', one("SELECT statutory_basis FROM basic_setup_payroll_tb WHERE id='$setupId'") === 'GROSS');
foreach (array('BASIC', 'BASIC_DA', 'BASIC_SPL', 'BASIC_DASP', 'BASIC_HRA', 'GROSS', 'BASIC_HRA') as $mode) {
    page('staff_payroll_setup.php', setup_post($p, $mode)); $html = page('staff_payroll_setup.php', setup_post($p, null, false));
    t("setup page: switching to $mode saves and reopens with only it selected", one("SELECT statutory_basis FROM basic_setup_payroll_tb WHERE id='$setupId'") === $mode && preg_match('#value="' . $mode . '"\s+checked#', $html)
        && substr_count($html, 'name="statutory_basis"') === 6 && preg_match_all('#name="statutory_basis"[^>]*checked#', $html) === 1);
}
t('setup page: the other payroll policies are unchanged by these saves', one("SELECT MD5(GROUP_CONCAT(CONCAT_WS('|', id, statutory_basis, pf_percentage, salary_limit, esi_limit, esi_amount, hra_allowance) ORDER BY id)) FROM basic_setup_payroll_tb WHERE id<>'$setupId'") === $otherPolicies);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
