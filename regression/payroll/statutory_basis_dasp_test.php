<?PHP
/*
 * Regression test: Payroll Setup -> "Statutory Calculation Basis" option "Basic + DA + Spl. Allowance" (stored as BASIC_DASP).
 *
 *   BASIC_DASP = Basic Pay (basic_pay) + DA (d_allowance) + Special Allowance (spl_allowance), each once; HRA / Grade Pay / the rest and the gross are not used.
 *
 * Covers the central helper (getStatutoryCalculationBase / cis_statutory_earned_base), that the other four options keep their behaviour, the stored value fitting the
 * existing VARCHAR(10) column, real Salary Statement processing (PF "If Salary Exceeds", PF percentage, ESI "Maximum Salary for ESI", ESI percentage, LOP share, the
 * Special Allowance component switched off in Payroll Setup, the base stored with the month) and the Payroll Setup page (radio shown, saved, shown again after reopening).
 *
 * Host PHP, DISPOSABLE database only (name must end in _test) which already has database_updates/004 and 005 applied - this test never applies a migration:
 *   php regression/payroll/statutory_basis_dasp_test.php
 * Restores the payroll, salary and policy rows it changes.
 */
require __DIR__ . '/_payroll_test_lib.php';
$M = getenv('SB_MONTH') ?: '2026-09-01';
$SA = getenv('SB_STAFF_A') ?: '10001';
$SB = getenv('SB_STAFF_B') ?: '10002';
$CAT = getenv('SB_CATEGORY') ?: '253';
$GLOBALS['__CIS_MYSQLI'] = $db;
require_once dirname(__DIR__, 2) . '/payroll_statutory_lib.php';

/* ================= 1. the central helper (no database needed) ================= */
$A = array('basic_pay' => 22500, 'd_allowance' => 13500, 'spl_allowance' => 4000, 'total_amount' => 40000);                                   // Case A
$B = array('basic_pay' => 22500, 'd_allowance' => 13500, 'spl_allowance' => 0, 'total_amount' => 36000);                                        // Case B
$C = array('basic_pay' => 22500, 'd_allowance' => 13500, 'spl_allowance' => 4000, 'hra_allowance' => 9000, 'total_amount' => 49000);            // Case C
t('Case A: Basic 22,500 + DA 13,500 + Special 4,000 = 40,000', getStatutoryCalculationBase($A, 'BASIC_DASP') == 40000);
t('Case B: Special Allowance 0 -> 22,500 + 13,500 = 36,000', getStatutoryCalculationBase($B, 'BASIC_DASP') == 36000);
t('Case C: HRA 9,000 present -> still 40,000, not the gross 49,000', getStatutoryCalculationBase($C, 'BASIC_DASP') == 40000 && getStatutoryCalculationBase($C, 'GROSS') == 49000);
t('DA and Special Allowance are each added exactly once (changing either moves the base by exactly that change)',
    getStatutoryCalculationBase(array_merge($C, array('d_allowance' => 14500)), 'BASIC_DASP') == 41000 && getStatutoryCalculationBase(array_merge($C, array('spl_allowance' => 5000)), 'BASIC_DASP') == 41000
    && getStatutoryCalculationBase(array_merge($C, array('basic_pay' => 23500)), 'BASIC_DASP') == 41000);
t('Grade Pay, HRA, Ph.D, Conveyance and the gross total are excluded', getStatutoryCalculationBase(array_merge($C, array('basic_margin' => 99999, 'hra_allowance' => 99999, 'm_allowance' => 99999, 'c_allowance' => 99999, 'total_amount' => 999999)), 'BASIC_DASP') == 40000);
$warn = 0; set_error_handler(function () use (&$warn) { $warn++; return true; });
$miss = array(getStatutoryCalculationBase(array(), 'BASIC_DASP'), getStatutoryCalculationBase(null, 'BASIC_DASP'), getStatutoryCalculationBase(array('basic_pay' => '22500', 'd_allowance' => '', 'spl_allowance' => null), 'BASIC_DASP'),
    getStatutoryCalculationBase(array('basic_pay' => '22500'), 'BASIC_DASP'), getStatutoryCalculationBase(array('basic_pay' => '22500', 'd_allowance' => '13500.50', 'spl_allowance' => '4000'), 'BASIC_DASP'));
restore_error_handler();
t('missing / null / empty DA or Special Allowance counts as 0 and raises no PHP warnings', $miss === array(0.0, 0.0, 22500.0, 22500.0, 40000.5) && $warn === 0, array($miss, $warn));
t('the other four options keep their values on the same salary (Case C): BASIC 22,500, BASIC_DA 36,000, BASIC_SPL 26,500, GROSS 49,000 (default too)',
    getStatutoryCalculationBase($C, 'BASIC') == 22500 && getStatutoryCalculationBase($C, 'BASIC_DA') == 36000 && getStatutoryCalculationBase($C, 'BASIC_SPL') == 26500 && getStatutoryCalculationBase($C, 'GROSS') == 49000 && getStatutoryCalculationBase($C) == 49000);
t('normalisation: BASIC_DASP is accepted case-insensitively; look-alikes and the old values still resolve as before',
    cis_statutory_basis('BASIC_DASP') === 'BASIC_DASP' && cis_statutory_basis(' basic_dasp ') === 'BASIC_DASP' && cis_statutory_basis('BASIC_DA_SPL') === 'GROSS' && cis_statutory_basis('BASIC DASP') === 'GROSS'
    && cis_statutory_basis('BASIC') === 'BASIC' && cis_statutory_basis('BASIC_DA') === 'BASIC_DA' && cis_statutory_basis('BASIC_SPL') === 'BASIC_SPL' && cis_statutory_basis('GROSS') === 'GROSS' && cis_statutory_basis('') === 'GROSS' && cis_statutory_basis(null) === 'GROSS');
t('the stored value fits the existing VARCHAR(10) column (no schema change)', strlen('BASIC_DASP') <= 10 && (string)one("SELECT character_maximum_length FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='basic_setup_payroll_tb' AND column_name='statutory_basis'") >= 10);
$s9 = array('basic_pay' => 22500, 'd_allowance' => 13500, 'spl_allowance' => 4000, 'total_amount' => 40000);
t('earned base follows LOP in the same proportion (gross 40,000, earned 30,000 -> 30,000; gross 49,000, earned 24,500 -> 20,000)', cis_statutory_earned_base($s9, 'BASIC_DASP', 30000) == 30000 && cis_statutory_earned_base($C, 'BASIC_DASP', 49000) == 40000 && cis_statutory_earned_base($C, 'BASIC_DASP', 24500) == 20000
    && cis_statutory_earned_base($C, 'GROSS', 24500) == 24500 && cis_statutory_earned_base($C, 'BASIC_DA', 49000) == 36000 && cis_statutory_earned_base(array('basic_pay' => 0, 'total_amount' => 0), 'BASIC_DASP', 100) == 0);

/* ================= 2. real processing and the Payroll Setup page (disposable database with migrations 004 + 005) ================= */
$sc = cis_spl_columns_exist();
if (!($sc['policy'] && $sc['salary'] && $sc['payroll'] && cis_statutory_columns_exist()['policy'] && cis_statutory_columns_exist()['payroll'])) { echo "SKIP: database_updates/004 and 005 have not been applied to this database - processing and page tests not run\n"; echo "\n$pass passed, $fail failed\n"; exit($fail ? 1 : 0); }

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

function set_policy($basis, $limit, $esiLimit, $splFlag = 1)
{
    global $setupId;
    q("UPDATE basic_setup_payroll_tb SET pf_calculation=1, pf_percentage='12', salary_limit='$limit', pf_amount='3000', esi_calculation=1, esi_limit='$esiLimit', esi_amount='0.75',
        basic_pay=1, basic_margin=1, hra_allowance=1, d_allowance=1, m_allowance=1, c_allowance=1, spl_allowance=" . (int)$splFlag . ", statutory_basis='" . esc($basis) . "' WHERE id='$setupId'");
}
function set_salary($pid, $basic, $da, $spl, $hra)
{
    $gross = $basic + $da + $spl + $hra;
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
    return rowsOf("SELECT total_amount, lop_amount, gross_pay, pf_amount, pf_calculate, esi_amount, esi_calculate, net_pay, statutory_base, spl_allowance, d_allowance FROM staff_payroll_tb WHERE staff_id='$pid' AND payroll_month='$M' AND del=1")[0] ?? array();
}
$pfAt = function ($base, $limit) { return $base >= $limit ? 3000 : round(($base / 100) * 12, 0); };
$esiOf = function ($base) { return round($base * 0.0075, 0); };

/* Case A/C salary on the real statement: Basic 22,500 / DA 13,500 / Special 4,000 / HRA 9,000 -> gross 49,000 (component enabled) */
set_salary($pidA, 22500, 13500, 4000, 9000); set_salary($pidB, 22500, 13500, 4000, 9000);
$r = array();
foreach (array('BASIC', 'BASIC_DA', 'BASIC_SPL', 'BASIC_DASP', 'GROSS') as $mode) { set_policy($mode, 38000, 45000); run(); $r[$mode] = stored($pidA); }
t('processing (Cases A + C): statutory_base BASIC 22,500 / BASIC_DA 36,000 / BASIC_SPL 26,500 / BASIC_DASP 40,000 / GROSS 49,000',
    (float)$r['BASIC']['statutory_base'] == 22500 && (float)$r['BASIC_DA']['statutory_base'] == 36000 && (float)$r['BASIC_SPL']['statutory_base'] == 26500 && (float)$r['BASIC_DASP']['statutory_base'] == 40000 && (float)$r['GROSS']['statutory_base'] == 49000, $r);
t('processing: the gross wages / earning pay are 49,000 in every mode (the basis never changes the salary)', (float)$r['BASIC_DASP']['total_amount'] == 49000 && (float)$r['BASIC_DASP']['gross_pay'] == 49000 && (float)$r['GROSS']['total_amount'] == 49000 && (float)$r['BASIC']['gross_pay'] == 49000);
t('processing: PF limit 38,000 - BASIC_DASP 40,000 reaches it (fixed 3,000), BASIC_DA 36,000 and BASIC_SPL 26,500 pay the percentage',
    (float)$r['BASIC_DASP']['pf_amount'] == 3000 && (float)$r['BASIC_DA']['pf_amount'] == $pfAt(36000, 38000) && (float)$r['BASIC_SPL']['pf_amount'] == $pfAt(26500, 38000) && (float)$r['BASIC']['pf_amount'] == $pfAt(22500, 38000), $r);
set_policy('BASIC_DASP', 38000, 38000); run(); $e1 = stored($pidA); set_policy('BASIC_DA', 38000, 38000); run(); $e2 = stored($pidA);
t('processing: ESI limit 38,000 - BASIC_DASP 40,000 exceeds it (no ESI) while BASIC_DA 36,000 is eligible (ESI on 36,000)', $e1['esi_calculate'] == 2 && (float)$e1['esi_amount'] == 0 && $e2['esi_calculate'] == 1 && (float)$e2['esi_amount'] == $esiOf(36000), array($e1, $e2));
set_policy('BASIC_DASP', 38000, 45000); run(); $e3 = stored($pidA);
t('processing: ESI limit 45,000 - BASIC_DASP is eligible and ESI (0.75%) is on 40,000, not on the gross', $e3['esi_calculate'] == 1 && (float)$e3['esi_amount'] == $esiOf(40000) && (float)$e3['esi_amount'] != $esiOf(49000), $e3);
/* Case B: no Special Allowance amount */
set_salary($pidA, 22500, 13500, 0, 9000); set_policy('BASIC_DASP', 38000, 45000); run(); $b = stored($pidA);
t('processing (Case B): Special Allowance 0 -> base 36,000 (PF percentage, ESI on 36,000)', (float)$b['statutory_base'] == 36000 && (float)$b['pf_amount'] == $pfAt(36000, 38000) && (float)$b['esi_amount'] == $esiOf(36000), $b);
/* the component not enabled in Payroll Setup: it is left out of the gross and of the base, DA stays */
set_salary($pidA, 22500, 13500, 4000, 9000); set_policy('BASIC_DASP', 38000, 45000, 0); run(); $o = stored($pidA);
t('Special Allowance not enabled in Payroll Setup: it is left out (gross 45,000, base 36,000, nothing stored for it)', (float)$o['statutory_base'] == 36000 && (float)$o['total_amount'] == 45000 && (float)$o['spl_allowance'] == 0, $o);
/* LOP: the base follows the earned share (Basic+DA+Special share of the gross, 40,000 / 49,000) */
set_policy('BASIC_DASP', 38000, 45000); run(5); $l = stored($pidA);
t('LOP 5 days: base = earned gross x (40,000 / 49,000), PF/ESI follow it', abs((float)$l['statutory_base'] - round((float)$l['gross_pay'] * 40000 / 49000, 2)) < 0.005 && (float)$l['lop_amount'] > 0
    && (float)$l['pf_amount'] == $pfAt((float)$l['statutory_base'], 38000) && (float)$l['esi_amount'] == $esiOf((float)$l['statutory_base']), $l);
/* existing options and the existing payroll are unaffected when the new option is not selected */
set_policy('GROSS', 25000, 45000); set_salary($pidA, 22500, 13500, 4000, 9000); run(); $g = stored($pidA);
t('not selected: GROSS processing is unchanged (base 49,000 = gross, PF fixed 3,000, ESI on 49,000 is out of the 45,000 limit)', (float)$g['statutory_base'] == 49000 && (float)$g['pf_amount'] == 3000 && $g['esi_calculate'] == 2, $g);

/* Payroll Setup page */
set_policy('GROSS', 25000, 45000);
$p = rowsOf("SELECT * FROM basic_setup_payroll_tb WHERE id='$setupId'")[0];
function setup_post($p, $basis, $submit = true)
{
    $post = array('form_reset' => 'sd' . getmypid() . mt_rand(), 'payroll_type' => $p['id'], 'payroll_title' => $p['payroll_type'], 'staff_id' => (string)$p['staff_id'], 'pf_percentage' => $p['pf_percentage'], 'salary_limit' => $p['salary_limit'],
        'pf_amount' => $p['pf_amount'], 'paryroll_calculation' => '1', 'esi_calculation' => '1', 'esi_limit' => $p['esi_limit'], 'esi_amount' => $p['esi_amount'], 'day_type' => $p['day_type'], 'day_count' => $p['day_count'],
        'payroll_start' => $p['payroll_start'], 'basic_pay' => '1', 'basic_margin' => '1', 'hra_allowance' => '1', 'd_allowance' => '1', 'spl_allowance' => '1', 'm_allowance' => '1', 'c_allowance' => '1');
    if ($basis !== null) $post['statutory_basis'] = $basis;
    if ($submit) $post['Submit'] = 'Update';
    return $post;
}
$html = page('staff_payroll_setup.php', setup_post($p, null, false));
t('setup page: "Basic + DA + Spl. Allowance" radio is shown beside the four existing options, in the order Basic, Basic + DA, Basic + Spl., Basic + DA + Spl., Gross',
    preg_match('#value="BASIC".*?Basic Salary.*?value="BASIC_DA".*?Basic \+ DA .*?value="BASIC_SPL".*?Basic \+ Spl\. Allowance.*?value="BASIC_DASP".*?Basic \+ DA \+ Spl\. Allowance.*?value="GROSS".*?Gross Salary#s', $html) === 1);
t('setup page: an existing GROSS configuration still opens with only Gross Salary selected', preg_match('#value="GROSS"\s+checked#', $html) && !preg_match('#value="(BASIC|BASIC_DA|BASIC_SPL|BASIC_DASP)"\s+checked#', $html));
t('setup page: the help text names the new option', strpos($html, 'Basic + DA + Spl. Allowance, Basic + HRA, or Gross Salary.') !== false);
page('staff_payroll_setup.php', setup_post($p, 'BASIC_DASP'));
$html = page('staff_payroll_setup.php', setup_post($p, null, false));
t('setup page: saving Basic + DA + Spl. Allowance stores BASIC_DASP and reopens with only it selected', one("SELECT statutory_basis FROM basic_setup_payroll_tb WHERE id='$setupId'") === 'BASIC_DASP'
    && preg_match('#value="BASIC_DASP"\s+checked#', $html) && !preg_match('#value="(BASIC|BASIC_DA|BASIC_SPL|GROSS)"\s+checked#', $html));
page('staff_payroll_setup.php', setup_post($p, null));
t('setup page: a save without the field leaves BASIC_DASP unchanged', one("SELECT statutory_basis FROM basic_setup_payroll_tb WHERE id='$setupId'") === 'BASIC_DASP');
page('staff_payroll_setup.php', setup_post($p, 'basic_dasp'));
t('setup page: a lower-case posted value is normalised to BASIC_DASP', one("SELECT statutory_basis FROM basic_setup_payroll_tb WHERE id='$setupId'") === 'BASIC_DASP');
page('staff_payroll_setup.php', setup_post($p, 'BASIC_DA_SPL'));
t('setup page: an invalid or too-long value is stored as GROSS, never truncated into something else', one("SELECT statutory_basis FROM basic_setup_payroll_tb WHERE id='$setupId'") === 'GROSS');
foreach (array('BASIC', 'BASIC_DA', 'BASIC_SPL', 'BASIC_DASP', 'GROSS') as $mode) {
    page('staff_payroll_setup.php', setup_post($p, $mode)); $html = page('staff_payroll_setup.php', setup_post($p, null, false));
    t("setup page: $mode saves and reopens with only it selected", one("SELECT statutory_basis FROM basic_setup_payroll_tb WHERE id='$setupId'") === $mode && preg_match('#value="' . $mode . '"\s+checked#', $html) && substr_count($html, 'name="statutory_basis"') === 6 && preg_match_all('#name="statutory_basis"[^>]*checked#', $html) === 1);
}

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
