<?PHP
/*
 * Regression test: the optional CL reset (att_cl_reset, cis_cl_reset_config()) is RETIRED.
 *
 * It was never switched on (the att_cl_reset table was never created in production) and is superseded by the CL opening balance + automatic
 * monthly credit (cis_cl_baseline(), CIS_CL_OPENING_DATE; see cl_opening_baseline_test.php). This test proves the retirement is complete:
 *   - the reset functions, the getAvailableLeave() hooks and the migration file are gone;
 *   - an att_cl_reset table switched ON (session TEMPORARY table, nothing persistent) and the old CIS_CL_RESET_TABLE test seam change nothing.
 *
 * Host PHP, DISPOSABLE database only (name must end in _test):   php regression/payroll/cl_reset_test.php
 */
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
$root = dirname(__DIR__, 2);
$name = getenv('DB_NAME') ?: 'cisapp_notif_test';
if (!preg_match('/_test$/', $name)) { fwrite(STDERR, "refusing to run against $name\n"); exit(2); }
chdir($root);
ob_start(); require $root . '/config.php'; ob_end_clean();
require_once $root . '/staff_attendance.php';
date_default_timezone_set('Asia/Kolkata');
$db = $GLOBALS['__CIS_MYSQLI'];
if (mysqli_fetch_row(mysqli_query($db, 'SELECT DATABASE()'))[0] !== $name) { fwrite(STDERR, "refusing: connected to another database\n"); exit(2); }

$pass = 0; $fail = 0;
function t($n, $c, $d = '') { global $pass, $fail; if ($c) { $pass++; echo "PASS $n\n"; } else { $fail++; echo "FAIL $n  -> " . (is_string($d) ? $d : json_encode($d)) . "\n"; } }
function q($sql) { $r = mysqli_query($GLOBALS['__CIS_MYSQLI'], $sql); if ($r === false) { fwrite(STDERR, 'SQL error: ' . mysqli_error($GLOBALS['__CIS_MYSQLI']) . " :: $sql\n"); exit(3); } return $r; }

$src = file_get_contents($root . '/staff_attendance.php');
t('cis_cl_reset_config() and cis_cl_reset_start() no longer exist', !function_exists('cis_cl_reset_config') && !function_exists('cis_cl_reset_start'));
t('staff_attendance.php no longer reads att_cl_reset, CIS_CL_RESET_TABLE or $cl_reset_*', strpos($src, 'att_cl_reset') === false && strpos($src, 'CIS_CL_RESET_TABLE') === false && strpos($src, '$cl_reset_') === false);
t('the never-applied migration migrations/2026-10-13_att_cl_reset.sql is removed', !is_file($root . '/migrations/2026-10-13_att_cl_reset.sql'));
t('no other application file refers to the CL reset', trim((string)shell_exec('git -C ' . escapeshellarg($root) . ' grep -l -I -E "cis_cl_reset_config|cis_cl_reset_start|att_cl_reset|CIS_CL_RESET_TABLE" -- "*.php" ":!regression" 2>&1')) === '');
t('the payroll-month counter the CL calculation still needs is kept', function_exists('cis_cl_payroll_label') && cis_cl_payroll_label('2026-10-25', '26') + 1 === cis_cl_payroll_label('2026-10-26', '26'));

// a reset table switched ON (session only) and the old test seam must not change any balance
$emps = array(); $r = q("SELECT id, att_category FROM staff_profile_tb WHERE del=1 AND (releaving_date>DATE(NOW()) OR releaving_date='0000-00-00') ORDER BY id LIMIT 60");
while ($x = mysqli_fetch_assoc($r)) $emps[] = $x;
$dates = array('2026-09-20', '2026-10-26', '2026-11-26', '2027-01-26');
$run = function () use ($emps, $dates) { $o = array(); foreach ($emps as $e) foreach ($dates as $d) $o[] = getAvailableLeave($e['id'], $d, getLPTime($e['att_category'])); return $o; };
$before = $run();
q("SET SESSION sql_mode=''");
q("CREATE TEMPORARY TABLE att_cl_reset (id INT AUTO_INCREMENT PRIMARY KEY, effective_date DATE, enabled TINYINT, del INT DEFAULT 1)");
q("CREATE TEMPORARY TABLE zz_test_cl_reset LIKE att_cl_reset");
q("INSERT INTO att_cl_reset (effective_date, enabled, del) VALUES ('2026-10-01', 1, 1)");
q("INSERT INTO zz_test_cl_reset (effective_date, enabled, del) VALUES ('2026-10-01', 1, 1)");
putenv('CIS_CL_RESET_TABLE=zz_test_cl_reset');
$after = $run();
putenv('CIS_CL_RESET_TABLE');
q('DROP TEMPORARY TABLE IF EXISTS att_cl_reset, zz_test_cl_reset');
$diff = 0; foreach ($before as $i => $b) foreach (array('a_cl', 'a_el', 'a_od', 'a_off', 'm_cl') as $f) if ((string)$b[$f] !== (string)$after[$i][$f]) $diff++;
t('an att_cl_reset table switched ON (and the old CIS_CL_RESET_TABLE seam) changes nothing: ' . count($before) . ' balances x 5 figures identical', count($before) > 0 && $diff === 0, $diff);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
