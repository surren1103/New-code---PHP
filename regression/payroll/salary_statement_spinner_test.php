<?PHP
/*
 * Regression test: salary_statement.php must never end mid-page and leave the loader spinning forever.
 *
 * Production symptom (recurring): the Payroll Statement shows its layout and then spins for ever. The page is rendered on the server and its loader (.pageloader) is
 * hidden only by a script in the footer, so any request that dies mid-page (uncaught exception / fatal error) leaves the layout, hidden content and a spinning loader.
 * Cause found: the open-payroll branch concatenated the staff profile's bank account number / bank name into the staff_payroll_tb INSERT and UPDATE unescaped. An account
 * number with an apostrophe (e.g. "'500101...") is a SQL syntax error, which PHP 8.1+ throws (mysqli exception mode), killing the page. Earlier fixes addressed other
 * causes of the same symptom (slow per-employee queries; PHP 8 TypeErrors on varchar amounts).
 *
 * Covers: successful statement; empty result; unexpected input; apostrophe / backslash / quote / injection bank values on the INSERT and the UPDATE path (stored exactly
 * as entered); a forced database failure (explicit message, loader removed, nothing logged but class/line/error number); session expiry; repeated loading; a large result set.
 *
 * DISPOSABLE database only (name must end in _test); payroll rows of the month, the payroll log row and one profile row are snapshotted and restored on exit.
 *     php regression/payroll/salary_statement_spinner_test.php          optional: SSP_PAGE (page file in the repository root, default salary_statement.php) SSP_MONTH (open month, default 2026-08-01) SSP_CATEGORY (small, default 381) SSP_LARGE_CATEGORY (default 253)
 */
$root = dirname(__DIR__, 2);
/* ---- child mode: the page without any login session (session expiry) ---- */
if (PHP_SAPI === 'cli' && ($argv[1] ?? '') === 'noauth') {
    chdir($root);
    $_SERVER = array_merge($_SERVER, array('REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'localhost', 'SERVER_NAME' => 'localhost', 'HTTP_USER_AGENT' => 'ssp-test',
        'REQUEST_URI' => '/salary_statement.php', 'SCRIPT_NAME' => '/salary_statement.php', 'PHP_SELF' => '/salary_statement.php', 'SCRIPT_FILENAME' => "$root/salary_statement.php"));
    ini_set('session.save_path', sys_get_temp_dir()); session_id('sspnoauth' . bin2hex(random_bytes(6)));
    $_POST = json_decode($argv[2], true); $_REQUEST = $_POST;
    include (getenv('SSP_PAGE') ?: 'salary_statement.php'); exit(0);
}
require __DIR__ . '/_payroll_test_lib.php';

$M = getenv('SSP_MONTH') ?: '2026-08-01';
$CAT = getenv('SSP_CATEGORY') ?: '381';
$BIG = getenv('SSP_LARGE_CATEGORY') ?: '253';
$ERRLOG = $root . '/error_log.txt';
function stmt($month, $cats) { return page(getenv('SSP_PAGE') ?: 'salary_statement.php', array('payroll_month' => $month, 'search_category' => (array)$cats, 'row_per_page' => '27', 'Submit' => 'Generate')); }
function complete($h) { return strpos($h, '</html>') !== false && strpos($h, 'id="update_script"') !== false; }  // the footer (which loads the script that removes the loader) was reached
function failed($h) { return strpos($h, 'id="ss_failure"') !== false; }
function data_rows($h) { return preg_match_all('#<td height="25">\d+</td>#', $h); }                        // one per employee row
function stored($m, $cat) { return md5(json_encode(rowsOf("SELECT P.staff_id, P.basic_pay, P.total_amount, P.lop_amount, P.arrear_amount, P.gross_pay, P.pf_amount, P.esi_amount, P.loan_amount, P.other_deduction, P.rental_amount, P.hostel_amount, P.tds_amount, P.prof_tax, P.total_deduction, P.net_pay, P.advance_amount, P.security_deposit, P.transport_deduction, P.sdeposit_refund FROM staff_payroll_tb P JOIN staff_profile_tb A ON A.id=P.staff_id WHERE P.payroll_month='" . esc($m) . "' AND A.job_category='" . esc($cat) . "' AND P.del=1 ORDER BY P.staff_id"))); }

/* self-heal a table left renamed by an earlier interrupted run */
if (one("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='salary_cheque_zzbak'") && !one("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='salary_cheque'")) q("RENAME TABLE salary_cheque_zzbak TO salary_cheque");

$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb"); $maxStaffLog = (int)one("SELECT COALESCE(MAX(id),0) FROM staff_log_tb");
snapshot('staff_payroll_tb', "payroll_month='" . esc($M) . "'");
snapshot('staff_payroll_log', "payroll_month='" . esc($M) . "'");
/* employee for the bank-field cases: active, in the small category, listed in the month, not on the cheque list */
$emp = rowsOf("SELECT A.id, A.b_ac_no, A.b_name FROM staff_profile_tb A WHERE A.del=1 AND A.job_category='" . esc($CAT) . "' AND A.att_category!='' AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$M') AND A.joined_date<'$M' AND NOT EXISTS (SELECT 1 FROM salary_cheque C WHERE C.del=1 AND C.staff_id=A.id AND C.salary_month='" . esc($M) . "') ORDER BY A.id LIMIT 1");
if (!$emp) { fwrite(STDERR, "no suitable employee in category $CAT\n"); exit(2); }
$pid = (int)$emp[0]['id'];
snapshot('staff_profile_tb', "id='$pid'");
register_shutdown_function(function () use ($maxStaffLog) {
    if (one("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='salary_cheque_zzbak'")) @q("RENAME TABLE salary_cheque_zzbak TO salary_cheque");
    restore_all(); q("DELETE FROM staff_log_tb WHERE id>$maxStaffLog");
});
$GLOBALS['maxLog'] = $maxLog;

/* 1. successful statement */
$h = stmt($M, $CAT);
t('1 success: page complete (footer reached), no failure message', complete($h) && !failed($h));
t('1 success: employee rows listed', data_rows($h) >= 1, data_rows($h));

/* 2. empty result */
$h = stmt($M, '99999999');
t('2 empty result: page complete, no failure message, no employee rows', complete($h) && !failed($h) && data_rows($h) === 0);

/* 3. unexpected input: the response ends either with the statement or with an explicit message, never as a truncated page with a spinning loader */
$h1 = stmt('not-a-month', $CAT); $h2 = page('salary_statement.php', array('payroll_month' => $M, 'search_category' => 'x', 'row_per_page' => 'abc', 'Submit' => 'Generate')); $h3 = page('salary_statement.php', array());
$h4 = page('salary_statement.php', array('payroll_month' => $M, 'search_category' => array($CAT), 'row_per_page' => 'abc', 'Submit' => 'Generate'));
t('3 unexpected input (bad month): page complete, no failure message', complete($h1) && !failed($h1));
t('3 unexpected input (empty POST): page complete, no failure message', complete($h3) && !failed($h3));
t('3 unexpected input (category not an array, row_per_page text): explicit message and closed document', failed($h2) && strpos($h2, '</html>') !== false);
t('3 unexpected input (row_per_page text): ends with the statement or an explicit message, document closed', (complete($h4) || failed($h4)) && strpos($h4, '</html>') !== false);

/* 4. bank account / bank name values with SQL-significant characters: stored exactly as entered, INSERT and UPDATE path */
$payloads = array("'500101013078253", 'ab\\', "it's \"quoted\"", "x'); DROP TABLE staff_payroll_tb; --", "x' OR '1'='1", 'plain 12345');
$before_others = (int)one("SELECT COUNT(*) FROM staff_payroll_tb WHERE payroll_month='$M' AND staff_id!='$pid'");
foreach ($payloads as $i => $pl) {
    foreach (array('INSERT', 'UPDATE') as $path) {
        q("UPDATE staff_profile_tb SET b_ac_no='" . esc($pl) . "', b_name='" . esc($pl . ' bank') . "' WHERE id='$pid'");
        if ($path === 'INSERT') q("DELETE FROM staff_payroll_tb WHERE staff_id='$pid' AND payroll_month='$M'");
        else if (!one("SELECT COUNT(*) FROM staff_payroll_tb WHERE staff_id='$pid' AND payroll_month='$M' AND del=1")) { stmt($M, $CAT); }
        $h = stmt($M, $CAT);
        $r = rowsOf("SELECT pay_type, pay_bank FROM staff_payroll_tb WHERE staff_id='$pid' AND payroll_month='$M' AND del=1");
        $ok = count($r) === 1 && $r[0]['pay_type'] === $pl && $r[0]['pay_bank'] === $pl . ' bank';
        t("4 bank value #$i via $path: page complete, stored exactly as entered, one row", complete($h) && !failed($h) && $ok, $r ? array('rows' => count($r), 'pay_type_len' => strlen($r[0]['pay_type']), 'expected_len' => strlen($pl)) : 'no row');
    }
}
t('4 bank values: no other employee row added/removed, payroll table intact', (int)one("SELECT COUNT(*) FROM staff_payroll_tb WHERE payroll_month='$M' AND staff_id!='$pid'") === $before_others && one("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='staff_payroll_tb'") == 1);
q("UPDATE staff_profile_tb SET b_ac_no='" . esc($emp[0]['b_ac_no']) . "', b_name='" . esc($emp[0]['b_name']) . "' WHERE id='$pid'");

/* 5. database failure mid-page: explicit message, loader removed, nothing sensitive logged */
$sz0 = is_file($ERRLOG) ? filesize($ERRLOG) : 0;
q("RENAME TABLE salary_cheque TO salary_cheque_zzbak");
$h = stmt($M, $CAT);
q("RENAME TABLE salary_cheque_zzbak TO salary_cheque");
clearstatcache(); $new = is_file($ERRLOG) ? (string)file_get_contents($ERRLOG, false, null, $sz0) : '';
t('5 database failure: explicit failure message shown', failed($h) && strpos($h, 'could not be completed') !== false);
t('5 database failure: the loader is removed and the content revealed by the page itself', strpos($h, '.pageloader') !== false && strpos($h, 'page_container') !== false && strpos($h, 'style.display="none"') !== false);
t('5 database failure: page document closed, no stack trace / SQL / table name on screen', strpos($h, '</html>') !== false && stripos($h, 'Stack trace') === false && stripos($h, 'salary_cheque') === false && stripos($h, 'SQL syntax') === false && stripos($h, "doesn't exist") === false);
t('5 database failure: logged with class, line and error number only', preg_match('/salary_statement\.php: payroll statement stopped.*mysqli_sql_exception at salary_statement\.php:\d+ \(database error 1146\)/', $new) === 1 && stripos($new, 'salary_cheque') === false);
t('5 database failure: no statement rows / salary figures were printed on the failure page', strpos($h, '<td height="25">') === false && strpos($h, 'Net Pay') === false);
t('5 database failure: nothing reported as success (no "processed"/completed statement table rows after the failure point)', !complete($h));
$h = stmt($M, $CAT);
t('5 recovery: once the table is back the statement completes again', complete($h) && !failed($h));

/* 6. session expiry / not logged in: nothing rendered, nothing written */
$cs0 = rowsOf("CHECKSUM TABLE staff_payroll_tb")[0]['Checksum'];
$p = proc_open(array(PHP_BINARY, __FILE__, 'noauth', json_encode(array('payroll_month' => $M, 'search_category' => array($CAT), 'Submit' => 'Generate'))), array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes, $root);
$o = stream_get_contents($pipes[1]); stream_get_contents($pipes[2]); proc_close($p);
t('6 no session: no statement content rendered (redirect to logout), no failure box', strpos($o, '<table') === false && !failed($o) && strpos($o, 'Payroll') === false);
t('6 no session: payroll table unchanged', rowsOf("CHECKSUM TABLE staff_payroll_tb")[0]['Checksum'] === $cs0);

/* 7. repeated loading: complete every time, stored values identical */
$sig = array(); $allok = true;
for ($i = 0; $i < 3; $i++) { $h = stmt($M, $CAT); $allok = $allok && complete($h) && !failed($h); $sig[] = stored($M, $CAT); }
t('7 repeated loading (3x): complete every time', $allok);
t('7 repeated loading: stored payroll values identical on every run', count(array_unique($sig)) === 1);

/* 8. large result set */
$t0 = microtime(true); $h = stmt($M, $BIG); $el = microtime(true) - $t0;
t("8 large result set (category $BIG): complete, no failure message", complete($h) && !failed($h));
t('8 large result set: more than 100 employee rows, within 120 s', data_rows($h) > 100 && $el < 120, array('rows' => data_rows($h), 'seconds' => round($el, 1)));

/* 9. closed month: statement renders from the stored values, no failure */
$closed = one("SELECT payroll_month FROM staff_payroll_log WHERE del=1 AND payroll_type='Salary' AND payroll_complete=1 ORDER BY payroll_month DESC LIMIT 1");
if ($closed) { $h = stmt($closed, $CAT); t('9 closed month: page complete, no failure message', complete($h) && !failed($h)); }

/* 10. a failure whose own exception text contains the bank value (page copy with ONLY the escaping reverted): neither screen nor log may show the value or the query */
$src = file_get_contents($root . '/salary_statement.php');
$bad = str_replace(array('\'$pay_method_sql\', \'$bank_name_sql\'', '$pay_method_sql.', '$bank_name_sql.'), array('\'$pay_method\', \'$bank_name\'', '$pay_method.', '$bank_name.'), $src, $cnt);
t('10 setup: unescaped test copy built from the current page (3 replacements)', $cnt === 3, $cnt);
if ($cnt === 3) {
    $marker = "'ZZMARK9047261";
    file_put_contents($root . '/zz_ss_handler_tmp.php', $bad);
    q("UPDATE staff_profile_tb SET b_ac_no='" . esc($marker) . "' WHERE id='$pid'");
    $sz0 = is_file($ERRLOG) ? filesize($ERRLOG) : 0;
    $h = page('zz_ss_handler_tmp.php', array('payroll_month' => $M, 'search_category' => array($CAT), 'row_per_page' => '27', 'Submit' => 'Generate'));
    @unlink($root . '/zz_ss_handler_tmp.php');
    clearstatcache(); $new = is_file($ERRLOG) ? (string)file_get_contents($ERRLOG, false, null, $sz0) : '';
    t('10 unescaped copy really fails with a database error (precondition)', failed($h) && strpos($new, 'database error 1064') !== false, substr($new, 0, 200));
    t('10 bank value is not on the failure page, and no SQL / stack trace is shown', strpos($h, 'ZZMARK9047261') === false && stripos($h, 'SQL syntax') === false && stripos($h, 'Stack trace') === false && stripos($h, 'UPDATE staff_payroll_tb') === false && stripos($h, 'INSERT INTO') === false);
    t('10 bank value and query text are not in the error log', strpos($new, 'ZZMARK9047261') === false && stripos($new, 'staff_payroll_tb') === false && stripos($new, 'near ') === false);
    t('10 the loader is still removed', strpos($h, 'style.display="none"') !== false);
    q("UPDATE staff_profile_tb SET b_ac_no='" . esc($emp[0]['b_ac_no']) . "' WHERE id='$pid'");
}

echo "\nsalary_statement_spinner_test: $pass passed, $fail failed\n";
exit($fail ? 1 : 0);
