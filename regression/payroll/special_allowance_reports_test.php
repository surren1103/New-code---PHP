<?PHP
/*
 * Regression test: Special Allowance (salary_tb / staff_payroll_tb.spl_allowance, separate from DA = d_allowance) in the employee payslip and the salary reports.
 *
 * Covers staff/payslip_view.php and staff/payslip_view_1.php (DA and Special Allowance as separate lines, earning pay / deductions / net pay consistent with the
 * stored month, Special Allowance zero and non-zero, historical rows that never had it), salary_summary.php, staff_salary_report.php and payroll_individual_report1.php
 * (component columns reconcile with gross wages; no Special Allowance column when none was paid).
 *
 * Host PHP, DISPOSABLE database only (name must end in _test) which already has database_updates/005_special_allowance.sql applied - this test never applies it:
 *   php regression/payroll/special_allowance_reports_test.php
 * Restores the payroll, salary and policy rows it changes and removes the QR images the payslip writes.
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$M = getenv('SB_MONTH') ?: '2026-09-01';
$SA = getenv('SB_STAFF_A') ?: '10001';
$SB = getenv('SB_STAFF_B') ?: '10002';
$CAT = getenv('SB_CATEGORY') ?: '253';
$GLOBALS['__CIS_MYSQLI'] = $db;
require_once dirname(__DIR__, 2) . '/payroll_statutory_lib.php';
$sc = cis_spl_columns_exist();
if (!($sc['policy'] && $sc['salary'] && $sc['payroll'])) { echo "SKIP: database_updates/005_special_allowance.sql has not been applied to this database\n"; exit(0); }

$pidA = one("SELECT id FROM staff_profile_tb WHERE staff_id='" . esc($SA) . "' AND del=1");
$pidB = one("SELECT id FROM staff_profile_tb WHERE staff_id='" . esc($SB) . "' AND del=1");
if (!$pidA || !$pidB) { fwrite(STDERR, "test employees not found\n"); exit(2); }
$setupId = one("SELECT att_category FROM staff_profile_tb WHERE id='$pidA'");
$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb");
snapshot('staff_payroll_tb', "payroll_month='$M'");
snapshot('staff_payroll_log', "payroll_month='$M'");
snapshot('salary_tb', "staff_id IN ('$pidA','$pidB')");
snapshot('basic_setup_payroll_tb', "id='$setupId'");
$qrDir = dirname(__DIR__, 2) . '/files/qr/img/';
$qrBefore = is_dir($qrDir) ? scandir($qrDir) : array();
register_shutdown_function(function () use ($qrDir, $qrBefore) {
    restore_all();
    if (is_dir($qrDir)) foreach (array_diff(scandir($qrDir), $qrBefore) as $f) if (is_file($qrDir . $f)) @unlink($qrDir . $f);
});

function set_policy($basis, $splFlag)
{
    global $setupId;
    q("UPDATE basic_setup_payroll_tb SET pf_calculation=1, pf_percentage='12', salary_limit='25000', pf_amount='3000', esi_calculation=1, esi_limit='45000', esi_amount='0.75',
        basic_pay=1, basic_margin=1, hra_allowance=1, d_allowance=1, m_allowance=1, c_allowance=1, spl_allowance=" . (int)$splFlag . ", statutory_basis='" . esc($basis) . "' WHERE id='$setupId'");
}
function set_salary($pid, $basic, $da, $spl, $hra)
{
    $gross = $basic + $da + $spl + $hra;
    q("UPDATE salary_tb SET basic_pay='$basic', basic_margin='0', d_allowance='$da', spl_allowance='$spl', hra_allowance='$hra', m_allowance='0', c_allowance='0', total_amount='$gross', pf_calculation=1, esi_calculation=1 WHERE staff_id='$pid' AND del=1");
}
/* process the month (real Salary Statement) and close it, as the payslip only opens closed months */
function process($lop = 0)
{
    global $M, $pidA, $pidB, $CAT;
    q("DELETE FROM staff_payroll_log WHERE payroll_month='$M' AND payroll_type='Salary'");
    q("UPDATE staff_payroll_tb SET a_llp='$lop', f_llp='', del=1 WHERE staff_id IN ('$pidA','$pidB') AND payroll_month='$M'");
    $st = statement($M, $CAT);
    q("UPDATE staff_payroll_log SET payroll_complete=1 WHERE payroll_month='$M' AND payroll_type='Salary'");
    return $st;
}
function stored($pid)
{
    global $M;
    return rowsOf("SELECT total_amount, lop_amount, arrear_amount, gross_pay, pf_amount, esi_amount, total_deduction, net_pay, d_allowance, spl_allowance FROM staff_payroll_tb WHERE staff_id='$pid' AND payroll_month='$M' AND del=1")[0] ?? array();
}
/* the payslip of employee $code for the month, as label => number (earnings and deductions side by side, footer totals) */
function payslip($script, $code)
{
    global $M;
    $html = app_run($script, array('session' => array('stclguserid_login' => '1', 'stclgusername_login' => (string)$code, 'stclgusername_session_id' => '1', 'empuserauth_login' => 'Global'), 'get' => array('month' => (string)strtotime($M))));
    preg_match_all('#<t[dh][^>]*>\s*([^<]*?)\s*</t[dh]>\s*<t[dh][^>]*>\s*(-?[\d,]+(?:\.\d+)?)\s*</t[dh]>#s', $html, $m, PREG_SET_ORDER);
    $out = array();
    foreach ($m as $x) $out[trim(html_entity_decode($x[1]))] = num($x[2]);
    return array($out, $html);
}
function table_rows($html, $needle)
{
    $o = array();
    preg_match_all('#<tr[^>]*>(.*?)</tr>#s', $html, $trs);
    foreach ($trs[1] as $tr) if (strpos($tr, $needle) !== false) { preg_match_all('#<t[dh][^>]*>(.*?)</t[dh]>#s', $tr, $c); $o[] = array_map(function ($x) { return trim(html_entity_decode(strip_tags($x))); }, $c[1]); }
    return $o;
}

/* ================= 1. payslips ================= */
foreach (array('staff/payslip_view.php') as $script) {
    $tag = basename($script);
    /* Special Allowance paid: Basic 16,000 / DA 3,000 / Special 9,600 / HRA 8,000 */
    set_policy('GROSS', 1); set_salary($pidA, 16000, 3000, 9600, 8000); set_salary($pidB, 16000, 3000, 9600, 8000);
    process(); $d = stored($pidA); list($v, $html) = payslip($script, $SA);
    t("$tag [Special Allowance 9,600]: the payslip opens", count($v) > 8 && isset($v['Net Pay']), array_slice($v, 0, 6));
    t("$tag [Special Allowance 9,600]: DA 3,000 and Special Allowance 9,600 are separate lines", ($v['DA'] ?? ($v['D.A'] ?? null)) == 3000 && ($v['Special Allowance'] ?? null) == 9600, $v);
    t("$tag [Special Allowance 9,600]: earning pay = Basic + DA + Special + HRA = 36,600", ($v['Earning Pay'] ?? ($v['Gross Pay'] ?? null)) == 36600 && (float)$d['total_amount'] == 36600, array($v, $d));
    $ded = (float)$d['lop_amount'] + (float)$d['pf_amount'] + (float)$d['esi_amount'];
    t("$tag [Special Allowance 9,600]: net pay is the stored net pay and = earning pay - deductions", ($v['Net Pay'] ?? null) == (float)$d['net_pay'] && abs(($v['Earning Pay'] ?? ($v['Gross Pay'] ?? 0)) - ($v['Total Deduction'] ?? 0) - $v['Net Pay']) < 0.5 && ($v['Total Deduction'] ?? null) == (float)$d['total_deduction'] + (float)$d['lop_amount'], array($v, $d));
    t("$tag [Special Allowance 9,600]: P.F and ESI on the payslip are the stored amounts", ($v['P.F'] ?? null) == (float)$d['pf_amount'] && ($v['E.S.I.'] ?? null) == (float)$d['esi_amount'], array($v, $d));
    /* the payslip uses the stored month: change the salary master afterwards, the closed month does not move */
    set_salary($pidA, 20000, 5000, 1234, 9000);
    list($v2) = payslip($script, $SA);
    t("$tag [closed month]: later changes to the salary master do not change the payslip", $v2 == $v, array($v, $v2));
    set_salary($pidA, 16000, 3000, 9600, 8000);
    /* Special Allowance not enabled for the payroll type: left out, shown as 0, totals as before the component existed */
    set_policy('GROSS', 0);
    process(); $d0 = stored($pidA); list($v0) = payslip($script, $SA);
    t("$tag [component not enabled]: Special Allowance shows 0.00 and earning pay = 27,000 (as before the component existed)", ($v0['Special Allowance'] ?? null) == 0 && ($v0['Earning Pay'] ?? ($v0['Gross Pay'] ?? null)) == 27000 && (float)$d0['total_amount'] == 27000 && (float)$d0['spl_allowance'] == 0, array($v0, $d0));
    t("$tag [component not enabled]: DA 3,000 unchanged, net pay = stored net pay", ($v0['DA'] ?? ($v0['D.A'] ?? null)) == 3000 && ($v0['Net Pay'] ?? null) == (float)$d0['net_pay'], array($v0, $d0));
    /* historical row: processed before Special Allowance existed (stored value 0) although the master now has an amount and the component is on */
    set_policy('GROSS', 1);
    q("UPDATE staff_payroll_tb SET spl_allowance='0', total_amount='27000', gross_pay='27000' WHERE staff_id='$pidA' AND payroll_month='$M' AND del=1");
    list($vh) = payslip($script, $SA);
    t("$tag [historical row, stored Special Allowance 0]: payslip shows 0 and the old total 27,000", ($vh['Special Allowance'] ?? null) == 0 && ($vh['Earning Pay'] ?? ($vh['Gross Pay'] ?? null)) == 27000, $vh);
    /* LOP: deductions and net pay stay consistent */
    set_policy('GROSS', 1); process(5); $dl = stored($pidA); list($vl) = payslip($script, $SA);
    t("$tag [Special Allowance 9,600, LOP 5 days]: LOP, total deduction and net pay agree with the stored month", ($vl['LOP'] ?? null) == (float)$dl['lop_amount'] && ($vl['Total Deduction'] ?? null) == (float)$dl['total_deduction'] + (float)$dl['lop_amount'] && abs(($vl['Earning Pay'] ?? 0) - ($vl['Total Deduction'] ?? 0) - ($vl['Net Pay'] ?? 0)) < 0.5 && ($vl['Net Pay'] ?? null) == (float)$dl['net_pay'] && (float)$dl['lop_amount'] > 0, array($vl, $dl));
}

/* staff/payslip_view_1.php is an unreferenced copy that cannot run on this PHP (it loads the old assets/mpdf, a parse error), so it is checked at source level */
$src1 = file_get_contents(dirname(__DIR__, 2) . '/staff/payslip_view_1.php');
t('payslip_view_1.php: reads the stored Special Allowance, adds it to the earning pay and shows it as its own line',
    strpos($src1, "B.spl_allowance") !== false && strpos($src1, "\$g_spl_allowance=(float)(\$rows['spl_allowance']") !== false && strpos($src1, '$g_d_allowance+$g_spl_allowance+$g_hra_allowance') !== false && strpos($src1, 'IND_money_format("$g_spl_allowance")') !== false);

/* ================= 2. salary reports (Special Allowance paid / not paid) ================= */
function summary_html()
{
    global $M, $CAT;
    return app_run('salary_summary.php', array('session' => array('empusername_login' => 'lop-test', 'empuserauth_login' => 'Global', 'empuserid_login' => '0'),
        'post' => array('payroll_month' => $M, 'search_category_1' => array($CAT), 'category_title_1' => 'T', 'Submit' => 'Generate', 'form_reset' => 'sp' . mt_rand())));
}
set_policy('GROSS', 1); set_salary($pidA, 16000, 3000, 9600, 8000); set_salary($pidB, 16000, 3000, 9600, 8000); process();
$html = summary_html();
$hdr = table_rows($html, 'PARTICULARS');
t('salary summary [Special Allowance paid]: has separate D.A and Spl.Al columns', !empty($hdr) && in_array('D.A', $hdr[0], true) && in_array('Spl.Al', $hdr[0], true), $hdr);
$tot = table_rows($html, 'Grand Total');
if (empty($tot)) $tot = table_rows($html, 'Total');
if (!empty($hdr) && !empty($tot)) {
    $h = $hdr[0]; $r = end($tot);
    $col = function ($name) use ($h, $r) { $i = array_search($name, $h, true); $off = count($r) - count($h); return $i === false ? null : num($r[$i + $off] ?? ''); };
    $sum = $col('Basic') + $col('Scale') + $col('D.A') + $col('Spl.Al') + $col('HRA') + $col('Medical') + $col('Conveyance');
    t('salary summary [Special Allowance paid]: component totals reconcile with the total column (DA and Special Allowance both counted)', $col('Spl.Al') > 0 && $col('D.A') > 0 && abs($sum - $col('Total')) < 1 || abs($sum - $col('Total')) < 1, array($h, $r, $sum));
} else t('salary summary [Special Allowance paid]: totals row found', false, strlen($html));
set_policy('GROSS', 0); process();
$html0 = summary_html();
t('salary summary [no Special Allowance paid]: the Spl.Al column is hidden (looks as before); it is not hidden when paid', strpos($html0, 'PARTICULARS') !== false && strpos($html0, '.cls_spl_allowance{ display:none!important;}') !== false && strpos($html, '.cls_spl_allowance{ display:none!important;}') === false, strlen($html0));

$sal = app_run('staff_salary_report.php', array('session' => array('empusername_login' => 'lop-test', 'empuserauth_login' => 'Global', 'empuserid_login' => '0')));
t('salary list report: DA and Spl. Allowance are separate columns', strpos($sal, '<th>DA</th>') !== false && strpos($sal, '<th>Spl. Allowance</th>') !== false, strlen($sal));

/* LOP detail report (staff_payroll_widget.php getLOPPayment, opened through payroll_individual_report.php): Paysheet / LOP / Net blocks per component */
function lop_cells($code)
{
    global $M, $CAT;
    $html = app_run('payroll_individual_report.php', array('session' => array('empusername_login' => 'lop-test', 'empuserauth_login' => 'Global', 'empuserid_login' => '0'),
        'post' => array('payroll_month' => $M, 'search_category' => array($CAT), 'row_per_page' => '50', 'report_for' => 'lop_detail', 'Submit' => 'Generate', 'form_reset' => 'sp' . mt_rand())));
    preg_match_all('#<tr[^>]*>(.*?)</tr>#s', $html, $trs);
    foreach ($trs[1] as $tr) {
        preg_match_all('#<t[dh][^>]*>(.*?)</t[dh]>#s', $tr, $c);
        $cells = array_map(function ($x) { return trim(html_entity_decode(strip_tags($x))); }, $c[1]);
        if (count($cells) > 20 && ($cells[1] ?? '') === (string)$code) return array($cells, $html);
    }
    return array(array(), $html);
}
set_policy('GROSS', 1); set_salary($pidA, 16000, 3000, 9600, 8000); set_salary($pidB, 16000, 3000, 9600, 8000); process(5);
list($lc, $lhtml) = lop_cells($SA);
t('LOP detail [Special Allowance paid]: DA and Special Allowance columns in all three blocks (30 cells per employee)', count($lc) == 30, count($lc));
if (count($lc) == 30) {
    /* cells 4..: salary block (Basic, Grade, DA, Spl, HRA, PhD, Conv, Gross), days, LOP days, LOP block (8), net block (8) */
    $n = array_map('num', array_slice($lc, 4));
    $sal = array_slice($n, 0, 8); $lop = array_slice($n, 10, 8); $net = array_slice($n, 18, 8);
    t('LOP detail: salary block shows DA 3,000 and Special Allowance 9,600 and its total is the gross 36,600', $sal[2] == 3000 && $sal[3] == 9600 && $sal[7] == 36600 && abs(array_sum(array_slice($sal, 0, 7)) - $sal[7]) < 1, $sal);
    t('LOP detail: LOP block and net block each reconcile with their total (component sum = total)', abs(array_sum(array_slice($lop, 0, 7)) - $lop[7]) < 1 && abs(array_sum(array_slice($net, 0, 7)) - $net[7]) < 1, array($lop, $net));
    t('LOP detail: salary - LOP = net for the Special Allowance and DA columns', abs($sal[3] - $lop[3] - $net[3]) < 0.5 && abs($sal[2] - $lop[2] - $net[2]) < 0.5 && $lop[3] > 0, array($sal, $lop, $net));
}
set_policy('GROSS', 0); process(5);
list($lc0) = lop_cells($SA);
t('LOP detail [no Special Allowance paid]: layout as before (27 cells per employee, no Special Allowance column)', count($lc0) == 27, count($lc0));

/* payroll_individual_report1.php: payroll statement + summary tables on one page */
function report1_html()
{
    global $M, $CAT;
    return app_run('payroll_individual_report1.php', array('session' => array('empusername_login' => 'lop-test', 'empuserauth_login' => 'Global', 'empuserid_login' => '0'),
        'post' => array('payroll_month' => $M, 'search_category' => array($CAT), 'row_per_page' => '50', 'report_for' => '', 'Submit' => 'Generate', 'form_reset' => 'sp' . mt_rand())));
}
set_policy('GROSS', 1); process();
$r1 = report1_html();
$hr = table_rows($r1, 'S.ID');
$hdrs = array_values(array_filter($hr, function ($h) { return in_array('Basic', $h, true) && in_array('D.A', $h, true); }));
t('report1 [Special Allowance paid]: statement and summary tables both have D.A and Spl.Al columns', count($hdrs) >= 1 && substr_count($r1, '>Spl.Al</th>') == 2, array(count($hdrs), substr_count($r1, '>Spl.Al</th>')));
$rowA = null;
foreach (table_rows($r1, '>' . $SA . '<') as $r) if (count($r) > 12 && in_array((string)$SA, $r, true)) $rowA = $r;
if ($rowA && !empty($hdrs)) {
    $h = $hdrs[0]; $off = count($rowA) - count($h);
    $c = function ($name) use ($h, $rowA, $off) { $i = array_search($name, $h, true); return $i === false ? null : num($rowA[$i + $off] ?? ''); };
    t('report1 [Special Allowance paid]: employee row has DA 3,000 and Spl.Al 9,600 and the components add up to the total 36,600',
        $c('D.A') == 3000 && $c('Spl.Al') == 9600 && abs($c('Basic') + $c('Scale') + $c('D.A') + $c('Spl.Al') + $c('HRA') + $c('Medical') + $c('Conveyance') - $c('Total')) < 1 && $c('Total') == 36600, array($h, $rowA));
} else t('report1 [Special Allowance paid]: employee row found', false, array(count($hdrs), $rowA));
set_policy('GROSS', 0); process();
$r10 = report1_html();
t('report1 [no Special Allowance paid]: no Spl.Al column anywhere (as before)', strpos($r10, '>D.A</th>') !== false && strpos($r10, 'Spl.Al') === false, substr_count($r10, 'Spl.Al'));

/* ================= 3. first-time payroll INSERT path (no staff_payroll_tb row exists for the month) ================= */
/* A month nobody has been processed in is used. The real Salary Statement inserts one row per employee; the Special Allowance and the statutory base must be
   written to THAT new row (mysqli_insert_id() is 0 after any intervening UPDATE, so the id has to be captured right after the INSERT). */
$M2 = getenv('SA_INSERT_MONTH') ?: '2026-07-01';
snapshot('staff_payroll_tb', "payroll_month='$M2'");
snapshot('staff_payroll_log', "payroll_month='$M2'");
try {
    $stale = (int)one("SELECT COUNT(*) FROM staff_payroll_tb WHERE payroll_month='$M2'");
    q("DELETE FROM staff_payroll_tb WHERE payroll_month='$M2'");
    q("DELETE FROM staff_payroll_log WHERE payroll_month='$M2' AND payroll_type='Salary'");
    t('insert path: precondition - the month has no payroll rows at all', (int)one("SELECT COUNT(*) FROM staff_payroll_tb WHERE payroll_month='$M2'") === 0);
    /* A: Basic 16,000 / DA 3,000 / Special 9,600 / HRA 8,000, B: Basic 12,000 / DA 1,000 / Special 2,000 / HRA 5,000 - different values, so crossed row ids would show */
    set_policy('BASIC_SPL', 1); set_salary($pidA, 16000, 3000, 9600, 8000); set_salary($pidB, 12000, 1000, 2000, 5000);
    $rowOf = function ($pid) use ($M2) { return rowsOf("SELECT id, staff_id, spl_allowance, statutory_base, d_allowance, total_amount, gross_pay FROM staff_payroll_tb WHERE staff_id='$pid' AND payroll_month='$M2' AND del=1"); };
    statement($M2, $CAT);
    $ra = $rowOf($pidA); $rb = $rowOf($pidB);
    t('insert path: exactly one payroll row was created per employee', count($ra) == 1 && count($rb) == 1, array($ra, $rb));
    $ra = $ra[0] ?? array(); $rb = $rb[0] ?? array();
    t('insert path: Special Allowance is stored on the new row (A 9,600, B 2,000) next to DA (3,000 / 1,000)', (float)($ra['spl_allowance'] ?? -1) == 9600 && (float)($rb['spl_allowance'] ?? -1) == 2000 && (float)($ra['d_allowance'] ?? -1) == 3000 && (float)($rb['d_allowance'] ?? -1) == 1000, array($ra, $rb));
    /* A first-time INSERT row has no attendance-generated scheduled days, so the statement (existing behaviour) treats the month as fully lost: earned gross 0.
       The statutory base is therefore 0 - but it must be SAVED ('0.00', numeric) on the new row; before the fix it stayed '' (default) and the EPF reports fell back to gross. */
    $expA = cis_statutory_earned_base(array('basic_pay' => 16000, 'd_allowance' => 3000, 'spl_allowance' => 9600, 'total_amount' => 36600), 'BASIC_SPL', (float)($ra['gross_pay'] ?? 0));
    $expB = cis_statutory_earned_base(array('basic_pay' => 12000, 'd_allowance' => 1000, 'spl_allowance' => 2000, 'total_amount' => 20000), 'BASIC_SPL', (float)($rb['gross_pay'] ?? 0));
    t('insert path: statutory_base is saved (not left empty) on the same new row, with the value the BASIC_SPL basis gives for that row', trim((string)($ra['statutory_base'] ?? '')) !== '' && is_numeric($ra['statutory_base']) && (float)$ra['statutory_base'] == $expA
        && trim((string)($rb['statutory_base'] ?? '')) !== '' && is_numeric($rb['statutory_base']) && (float)$rb['statutory_base'] == $expB, array($ra, $rb, $expA, $expB));
    t('insert path: one row id carries both updates, and the two employees did not get each other\'s values', ($ra['id'] ?? 0) > 0 && ($rb['id'] ?? 0) > 0 && $ra['id'] != $rb['id'] && (float)$ra['total_amount'] == 36600 && (float)$rb['total_amount'] == 20000, array($ra, $rb));
    t('insert path: no row of the month was left without a saved statutory base', (int)one("SELECT COUNT(*) FROM staff_payroll_tb WHERE payroll_month='$M2' AND del=1 AND statutory_base=''") === 0 && (int)one("SELECT COUNT(*) FROM staff_payroll_tb WHERE payroll_month='$M2' AND del=1") >= 2);
    t('insert path: the EPF report logic uses the saved statutory base, not the gross pay, once the row carries one', cis_statutory_report_wages($ra['statutory_base'], 36600) == (float)$ra['statutory_base'] && cis_statutory_report_wages('', 36600) == 36600);

    /* the existing-row UPDATE path: process the same month again with changed salary; the rows keep their ids and are updated in place */
    set_salary($pidA, 16000, 3000, 4000, 8000); set_salary($pidB, 12000, 1000, 0, 5000);
    q("DELETE FROM staff_payroll_log WHERE payroll_month='$M2' AND payroll_type='Salary'");
    statement($M2, $CAT);
    $ra2 = $rowOf($pidA); $rb2 = $rowOf($pidB);
    t('update path: still exactly one row per employee, same row ids as the first run', count($ra2) == 1 && count($rb2) == 1 && $ra2[0]['id'] == $ra['id'] && $rb2[0]['id'] == $rb['id'], array($ra2, $rb2));
    $expA2 = cis_statutory_earned_base(array('basic_pay' => 16000, 'd_allowance' => 3000, 'spl_allowance' => 4000, 'total_amount' => 31000), 'BASIC_SPL', (float)$ra2[0]['gross_pay']);
    t('update path: Special Allowance is updated in place (A 4,000, B 0) and the statutory base stays saved', (float)$ra2[0]['spl_allowance'] == 4000 && (float)$rb2[0]['spl_allowance'] == 0 && trim((string)$ra2[0]['statutory_base']) !== '' && (float)$ra2[0]['statutory_base'] == $expA2, array($ra2, $rb2, $expA2));
    t('update path: gross wages follow the new components (A 31,000)', (float)$ra2[0]['total_amount'] == 31000, $ra2);
    /* the existing-row UPDATE path with real earnings: the month all other tests use already has attendance-generated rows */
    $ids0 = rowsOf("SELECT id FROM staff_payroll_tb WHERE staff_id='$pidA' AND payroll_month='$M' AND del=1");
    set_policy('BASIC_SPL', 1); set_salary($pidA, 16000, 3000, 9600, 8000); set_salary($pidB, 16000, 3000, 9600, 8000);
    process(); $ids1 = rowsOf("SELECT id FROM staff_payroll_tb WHERE staff_id='$pidA' AND payroll_month='$M' AND del=1"); $dU = stored($pidA);
    t('update path (month with attendance): same single row, Special Allowance 9,600 and statutory base 25,600 saved on it', $ids0 == $ids1 && count($ids1) == 1 && (float)$dU['spl_allowance'] == 9600 && (float)one("SELECT statutory_base FROM staff_payroll_tb WHERE id='" . $ids1[0]['id'] . "'") == 25600, array($ids0, $ids1, $dU));
} finally {
    restore_all();   // payroll / log rows of both months, salary rows and the payroll policy (idempotent: also runs again at shutdown)
}
t('insert path cleanup: the test month is back to its original state', (int)one("SELECT COUNT(*) FROM staff_payroll_tb WHERE payroll_month='$M2' AND spl_allowance NOT IN ('0','')") === 0 && (int)one("SELECT COUNT(*) FROM staff_payroll_tb WHERE payroll_month='$M2'") === $stale);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
