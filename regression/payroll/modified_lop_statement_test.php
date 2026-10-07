<?PHP
/*
 * Regression test: a Modified LOP saved in payroll_modified_lop.php must reach salary_statement.php.
 *
 * Bug (introduced 2026-10-02, commit 8e480f8): salary_statement.php showed the STORED staff_payroll_tb values as soon as the
 * attendance rows existed, so a Modified LOP (staff_payroll_tb.f_llp) saved afterwards never changed LOP / Earning Pay / Net Pay.
 * Open payrolls (payroll_complete!=1) must be recalculated on every view; only closed payrolls show the frozen values.
 *
 * Runs on the host against a DISPOSABLE database (the name must end in _test) - NOT part of the Jenkins image suite, which has no DB:
 *     php regression/payroll/modified_lop_statement_test.php
 * Optional environment: DB_HOST DB_NAME DB_USER DB_PASSWORD  LOPT_MONTH LOPT_OTHER_MONTH LOPT_STAFF_A LOPT_STAFF_B LOPT_CATEGORY
 * It drives the REAL pages in child processes (as a Global admin), changes payroll rows of two employees, and restores the
 * staff_payroll_tb / staff_payroll_log rows of the two months and removes the log_tb rows it caused when it finishes.
 */
$root = dirname(__DIR__, 2);
$env = array(
    'DB_HOST' => getenv('DB_HOST') ?: '127.0.0.1', 'DB_NAME' => getenv('DB_NAME') ?: 'cisapp_notif_test',
    'DB_USER' => getenv('DB_USER') ?: 'root', 'DB_PASSWORD' => getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '',
);

/* ---- child mode: run one admin page in-process and print its HTML ---- */
if (($argv[1] ?? '') === 'page') {
    chdir($root);
    foreach ($env as $k => $v) { putenv("$k=$v"); $_ENV[$k] = $v; }
    $page = $argv[2]; $post = json_decode($argv[3] ?? '{}', true);
    $_SERVER = array_merge($_SERVER, array('REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'localhost', 'SERVER_NAME' => 'localhost',
        'HTTP_USER_AGENT' => 'lop-regression', 'REQUEST_URI' => '/' . $page, 'SCRIPT_NAME' => '/' . $page, 'PHP_SELF' => '/' . $page, 'SCRIPT_FILENAME' => "$root/$page"));
    ini_set('session.save_path', sys_get_temp_dir());
    error_reporting(0);
    session_start();
    $_SESSION['empusername_login'] = 'lop-test'; $_SESSION['empuserauth_login'] = 'Global'; $_SESSION['empuserid_login'] = '0';
    $_POST = $post; $_REQUEST = $post;
    include $page;
    exit(0);
}

/* ---- parent mode ---- */
if (!preg_match('/_test$/', $env['DB_NAME'])) { fwrite(STDERR, "refusing to run against {$env['DB_NAME']}\n"); exit(2); }
$db = mysqli_connect($env['DB_HOST'], $env['DB_USER'], $env['DB_PASSWORD'], $env['DB_NAME']);
if (!$db) { fwrite(STDERR, "cannot connect\n"); exit(2); }
mysqli_report(MYSQLI_REPORT_OFF);
$M  = getenv('LOPT_MONTH') ?: '2026-09-01';
$M2 = getenv('LOPT_OTHER_MONTH') ?: '2026-07-01';
$SA = getenv('LOPT_STAFF_A') ?: '10036';
$SB = getenv('LOPT_STAFF_B') ?: '10277';
$CAT = getenv('LOPT_CATEGORY') ?: '253';

$pass = 0; $fail = 0;
function t($name, $cond, $detail = '') { global $pass, $fail; if ($cond) { $pass++; echo "PASS $name\n"; } else { $fail++; echo "FAIL $name  -> " . (is_string($detail) ? $detail : json_encode($detail)) . "\n"; } }
function q($sql) { global $db; $r = mysqli_query($db, $sql); if ($r === false) { fwrite(STDERR, "SQL error: " . mysqli_error($db) . "\n"); } return $r; }
function one($sql) { $r = q($sql); $x = $r ? mysqli_fetch_row($r) : null; return $x ? $x[0] : null; }
function rowsOf($sql) { $r = q($sql); $o = array(); while ($r && ($x = mysqli_fetch_assoc($r))) $o[] = $x; return $o; }
function page($page, $post) { global $root, $argv; $cmd = array(PHP_BINARY, __FILE__, 'page', $page, json_encode($post));
    $p = proc_open($cmd, array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes, $root); $out = stream_get_contents($pipes[1]); stream_get_contents($pipes[2]); proc_close($p); return $out; }
function num($s) { return (float)str_replace(',', '', trim($s)); }
/* the statement row of one employee as header => number */
function statement_row($html, $sid)
{
    $hdr = null;
    if (preg_match_all('#<thead.*?</thead>#s', $html, $th)) foreach ($th[0] as $h) { preg_match_all('#<th[^>]*>(.*?)</th>#s', $h, $c); if (count($c[1]) > 10) { $hdr = array_map(function ($x) { return trim(strip_tags($x)); }, $c[1]); break; } }
    if (!$hdr) return null;
    preg_match_all('#<tr[^>]*>.*?</tr>#s', $html, $trs);
    foreach ($trs[0] as $tr) {
        preg_match_all('#<td[^>]*>(.*?)</td>#s', $tr, $c);
        $cells = array_map(function ($x) { return html_entity_decode(trim(strip_tags($x))); }, $c[1]);
        if (in_array($sid, $cells, true)) { $o = array(); foreach ($cells as $i => $v) if (isset($hdr[$i])) $o[$hdr[$i]] = $v; return $o; }
    }
    return null;
}
function statement($month, $cat) { return page('salary_statement.php', array('payroll_month' => $month, 'search_category' => array($cat), 'row_per_page' => '27', 'Submit' => 'Generate')); }
function view($html, $sid) { $r = statement_row($html, $sid); if (!$r) return null; $o = array(); foreach (array('Gross Wages', 'LOP', 'AR', 'Earning Pay', 'T.Deduction', 'Advance', 'Net Pay') as $k) $o[$k] = num($r[$k] ?? '0'); return $o; }
$formN = 0;
function save_modified_lop($month, $cat, $staffProfileId, $payId, $old, $new)
{
    global $formN; $formN++;
    $html = page('payroll_modified_lop.php', array('Submit' => 'Submit', 'form_reset' => 'lopt-' . getmypid() . '-' . $formN, 'salary_month' => $month,
        'payroll_month' => date('n-Y', strtotime($month)), 'search_category' => $cat, 'staff_id' => array($staffProfileId), 'pay_id' => array($payId), 't_llp' => array($old), 'f_llp' => array($new)));
    return strpos($html, 'row(s) updated') !== false;
}

/* ---- identities and snapshot ---- */
$pidA = one("SELECT id FROM staff_profile_tb WHERE staff_id='" . mysqli_real_escape_string($db, $SA) . "' AND del=1");
$pidB = one("SELECT id FROM staff_profile_tb WHERE staff_id='" . mysqli_real_escape_string($db, $SB) . "' AND del=1");
if (!$pidA || !$pidB) { fwrite(STDERR, "test employees $SA/$SB not found\n"); exit(2); }
$months = "'" . $M . "','" . $M2 . "'";
$snapPay = rowsOf("SELECT * FROM staff_payroll_tb WHERE payroll_month IN ($months)");
$snapLog = rowsOf("SELECT * FROM staff_payroll_log WHERE payroll_month IN ($months)");
$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb");
function restore()
{
    global $db, $months, $snapPay, $snapLog, $maxLog;
    foreach (array(array('staff_payroll_tb', $snapPay), array('staff_payroll_log', $snapLog)) as $set) {
        q("DELETE FROM {$set[0]} WHERE payroll_month IN ($months)");
        foreach ($set[1] as $r) {
            $cols = array(); $vals = array();
            foreach ($r as $k => $v) { $cols[] = "`$k`"; $vals[] = $v === null ? 'NULL' : "'" . mysqli_real_escape_string($db, $v) . "'"; }
            q("INSERT INTO {$set[0]} (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ")");
        }
    }
    q("DELETE FROM log_tb WHERE id>$maxLog AND log_username='lop-test'");
}
register_shutdown_function('restore');

function setrow($month, $pid, $a, $f) { q("UPDATE staff_payroll_tb SET a_llp='$a', f_llp='$f', del=1 WHERE staff_id='$pid' AND payroll_month='$month'"); }
function payrow($month, $pid) { return rowsOf("SELECT id,a_llp,f_llp,scheduled_days,total_amount,lop_amount,net_pay FROM staff_payroll_tb WHERE staff_id='$pid' AND payroll_month='$month'")[0] ?? null; }
function expected_lop($gross, $sched, $lopDays) { return $lopDays >= $sched ? $gross : round($lopDays * ($gross / $sched), 0); }

/* Both months are OPEN; employee A has an original LOP of 3 days, employee B 1.5 days, nobody has a Modified LOP. */
q("DELETE FROM staff_payroll_log WHERE payroll_month IN ($months) AND payroll_type='Salary'");
foreach (array($M, $M2) as $m) { setrow($m, $pidA, '3', ''); setrow($m, $pidB, '1.5', ''); }

/* 1. baseline: no Modified LOP -> original LOP is used */
$s0 = view(statement($M, $CAT), $SA); $b0 = view(statement($M, $CAT), $SB); $o0 = view(statement($M2, $CAT), $SA);
t('baseline statement rows found', $s0 && $b0 && $o0, array($s0, $b0, $o0));
$pr = payrow($M, $pidA); $gross = (float)$pr['total_amount']; $sched = (float)$pr['scheduled_days'];
t('baseline gross wages are non-zero (test data usable)', $gross > 0 && $sched > 0, $pr);
t('baseline LOP = original LOP (3 days)', $s0['LOP'] == expected_lop($gross, $sched, 3), array($s0['LOP'], expected_lop($gross, $sched, 3)));

/* 2. Modified LOP = 2 saved through the real page */
$pr = payrow($M, $pidA);
t('Modified LOP page reports the update', save_modified_lop($M, $CAT, $pidA, $pr['id'], '', '2'));
t('Modified LOP stored in f_llp for employee A, month M only', payrow($M, $pidA)['f_llp'] === '2' && payrow($M, $pidB)['f_llp'] === '' && payrow($M2, $pidA)['f_llp'] === '');
$s2 = view(statement($M, $CAT), $SA);
t('statement LOP uses Modified LOP (2 days), not original (3) and not 3+2', $s2['LOP'] == expected_lop($gross, $sched, 2) && $s2['LOP'] != $s0['LOP'], array($s2['LOP'], expected_lop($gross, $sched, 2)));
t('Earning Pay = Gross Wages - LOP + AR', abs($s2['Earning Pay'] - ($s2['Gross Wages'] - $s2['LOP'] + $s2['AR'])) < 1, $s2);
t('Net Pay = Earning Pay + Advance - T.Deduction', abs($s2['Net Pay'] - ($s2['Earning Pay'] + $s2['Advance'] - $s2['T.Deduction'])) < 1, $s2);
t('Net Pay changed with the LOP deduction', $s2['Net Pay'] > $s0['Net Pay'], array($s0['Net Pay'], $s2['Net Pay']));
t('stored lop_amount / net_pay were recalculated too', (float)payrow($M, $pidA)['lop_amount'] == $s2['LOP'] && (float)payrow($M, $pidA)['net_pay'] == $s2['Net Pay'], payrow($M, $pidA));

/* 3. identity and month isolation */
$b2 = view(statement($M, $CAT), $SB); $o2 = view(statement($M2, $CAT), $SA);
t('employee B (no Modified LOP) is unchanged', $b2 == $b0, array($b0, $b2));
t('same employee, other month is unchanged', $o2 == $o0, array($o0, $o2));

/* 4. Modified LOP = 1, then explicit 0 (0 is a real value and replaces the original 3), then cleared (back to original) */
$pr = payrow($M, $pidA);
t('save Modified LOP = 1', save_modified_lop($M, $CAT, $pidA, $pr['id'], '2', '1'));
$s1 = view(statement($M, $CAT), $SA);
t('statement LOP uses Modified LOP = 1', $s1['LOP'] == expected_lop($gross, $sched, 1), array($s1['LOP'], expected_lop($gross, $sched, 1)));
t('save Modified LOP = 0', save_modified_lop($M, $CAT, $pidA, $pr['id'], '1', '0'));
$sz = view(statement($M, $CAT), $SA);
t('Modified LOP = 0 removes the LOP deduction', $sz['LOP'] == 0 && $sz['Net Pay'] > $s1['Net Pay'], $sz);
t('clear Modified LOP', save_modified_lop($M, $CAT, $pidA, $pr['id'], '0', ''));
$sc = view(statement($M, $CAT), $SA);
t('cleared Modified LOP falls back to the original LOP', $sc['LOP'] == $s0['LOP'] && $sc['Net Pay'] == $s0['Net Pay'], array($s0, $sc));

/* 5. a CLOSED payroll keeps showing its frozen stored values */
q("UPDATE staff_payroll_log SET payroll_complete=1 WHERE payroll_month='$M' AND payroll_type='Salary'");
$frozen = view(statement($M, $CAT), $SA);
q("UPDATE staff_payroll_tb SET f_llp='2' WHERE staff_id='$pidA' AND payroll_month='$M'");
$frozen2 = view(statement($M, $CAT), $SA);
t('closed payroll shows the stored values (no recalculation)', $frozen && $frozen2 == $frozen, array($frozen, $frozen2));

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
