<?PHP
/*
 * Regression test: cis_shift_rows() (att_shift_lib.php) never reports a failed read - a lock wait timeout or deadlock of a locking read
 * (FOR UPDATE / LOCK IN SHARE MODE) - as an empty result. Database updates 008, 009, 009b and 010 APPLIED, every shift table empty.
 * DISPOSABLE database only (name must end in _test).      php regression/payroll/shift_rows_lock_test.php
 *
 *  1 normal reads unchanged (rows, empty result, information_schema, uncontended locking reads), with mysqli error reporting OFF and STRICT
 *  2 a second connection holds the row: FOR UPDATE / LOCK IN SHARE MODE time out -> CisShiftError 'conflict' (never array()), both modes;
 *    a deadlock victim -> 'conflict'; the connection stays usable
 *  3 the callers: Shift Master update, Shift Group deactivation (counts the configurations FOR UPDATE), 4C configuration save and cancel -
 *    each refuses with 'conflict' and changes nothing
 *  4 real concurrent configuration saves (two processes, the application's own error mode): exactly one wins, the other is refused, one row
 *  5 nothing changed by the refused operations   6 static checks   7 end state
 * Every row the test needs is created by the test and removed again. Prints no personal data.
 *
 * Child mode (used by section 4): php shift_rows_lock_test.php child <json> - one cis_scfg_save() in its own process and connection, with
 * PHP's default mysqli error reporting (as the application runs: config.php does not change it); prints the result as JSON.
 */
$root = dirname(__DIR__, 2);
if (PHP_SAPI === 'cli' && ($argv[1] ?? '') === 'child' && realpath($argv[0]) === realpath(__FILE__)) {
    if (!preg_match('/_test$/', (string)getenv('DB_NAME'))) { fwrite(STDERR, "refusing\n"); exit(2); }
    require_once $root . '/att_staff_shift_cfg_lib.php';
    $a = json_decode($argv[2], true);
    $db = mysqli_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), getenv('DB_NAME'), (int)getenv('DB_PORT'));
    mysqli_set_charset($db, 'utf8mb4');
    mysqli_query($db, "SET SESSION innodb_lock_wait_timeout = " . (int)$a['timeout']);
    while (microtime(true) < $a['start']) usleep(2000);                                  // both children start together
    try { $r = cis_scfg_save($db, $a['pk'], $a['state'], $a['in'], array('user' => 'shift-test-child-' . $a['n'], 'ip' => '127.0.0.1', 'ua' => 'child'), $a['today'], 'staff_profile_edit.php');
          echo json_encode(array('ok' => true, 'id' => $r['row']['id'])); }
    catch (CisShiftError $e) { echo json_encode(array('ok' => false, 'kind' => $e->kind, 'message' => $e->getMessage())); }
    catch (Throwable $e) { echo json_encode(array('ok' => false, 'kind' => 'EXCEPTION ' . get_class($e), 'message' => $e->getMessage())); }
    exit(0);
}

require __DIR__ . '/_payroll_test_lib.php';
require_once $root . '/att_staff_shift_cfg_lib.php';
mysqli_set_charset($db, 'utf8mb4');
q("SET SESSION sql_mode = ''");
date_default_timezone_set('Asia/Kolkata');
$TODAY = date('Y-m-d');
$TAG = 'shift-test';

function nrows($t) { return (int)one("SELECT COUNT(*) FROM `$t`"); }
function checksums(array $tabs) { $o = array(); foreach ($tabs as $t) { $r = rowsOf("CHECKSUM TABLE `$t` EXTENDED"); $o[$t] = $r[0]['Checksum'] ?? null; } return $o; }
function ins($table, array $vals)
{
    global $db;
    $cols = array(); $v = array();
    foreach (rowsOf("SHOW COLUMNS FROM `$table`") as $c) {
        if (strpos($c['Extra'], 'auto_increment') !== false) continue;
        $f = $c['Field'];
        if (array_key_exists($f, $vals)) $x = $vals[$f];
        else if ($c['Default'] !== null || $c['Null'] === 'YES') continue;
        else if (preg_match('/int|decimal|float|double/i', $c['Type'])) $x = 0;
        else if (preg_match('/^(date|datetime|timestamp)/i', $c['Type'])) $x = '0000-00-00';
        else $x = '';
        $cols[] = "`$f`"; $v[] = $x === null ? 'NULL' : "'" . esc($x) . "'";
    }
    if (!q("INSERT INTO `$table` (" . implode(',', $cols) . ') VALUES (' . implode(',', $v) . ')')) return 0;
    return (int)mysqli_insert_id($db);
}
$conn = function () use ($env) { $c = mysqli_connect($env['DB_HOST'], $env['DB_USER'], $env['DB_PASSWORD'], $env['DB_NAME'], (int)(getenv('DB_PORT') ?: 3306)); mysqli_set_charset($c, 'utf8mb4'); return $c; };
// run $fn and describe the outcome: 'rows:N' | 'conflict' | other error kind / class
$try = function (callable $fn) { try { $r = $fn(); return is_array($r) ? 'rows:' . count($r) : 'value'; } catch (CisShiftError $e) { return $e->kind; } catch (Throwable $e) { return get_class($e) . ':' . $e->getCode() . ':' . $e->getMessage(); } };

$TSH = array('att_shift_master', 'att_shift_scope', 'att_shift_group', 'att_shift_group_shift', 'att_shift_pattern', 'att_shift_pattern_day', 'att_staff_schedule_cfg', 'att_shift_audit_log',
    'att_shift_schedule_day', 'att_shift_schedule_publish', 'att_shift_schedule_version', 'att_shift_schedule_snapshot');
$empty0 = cis_scfg_installed($db) && array_sum(array_map('nrows', $TSH)) === 0;
t('0 fixture: shift tables installed and empty', $empty0);
if (!$empty0) { echo "\n$pass passed, $fail failed (fixture missing)\n"; exit(1); }
$PROTECT = array('staff_profile_tb', 'staff_designation_tb', 'staff_dept_master', 'basic_setup_payroll_tb', 'att_period_lock', 'att_period_lock_log', 'staff_payroll_log', 'log_tb');
$sum0 = checksums(array_merge($PROTECT, $TSH));
$gitOnly = trim((string)shell_exec('git -C ' . escapeshellarg($root) . ' status --porcelain -- att_shift_group_lib.php att_shift_pattern_lib.php att_staff_shift_cfg_lib.php att_shift_master_more.php att_shift_group_more.php att_shift_pattern_more.php att_staff_shift_cfg_more.php staff_attendance.php leave_lock_lib.php payroll_period_lib.php payroll_attendance_lib.php database_updates/008_shift_scheduling.sql database_updates/009_shift_groups.sql'));
t('0 fixture: the callers (4A / 4B / 4C), attendance / payroll / lock files and migrations are unchanged (git); only att_shift_lib.php may differ', $gitOnly === '', $gitOnly);

/* ---------------------------------------------------------------- fixtures and clean-up */
$FIX = array('staff' => array(), 'dept' => 0);
$C2 = null; $C3 = null;
$cleanup = function () use (&$FIX, $TAG, &$C2, &$C3) {
    foreach (array(&$C2, &$C3) as &$c) if ($c) { @mysqli_rollback($c); @mysqli_close($c); $c = null; }
    q('DELETE FROM att_shift_audit_log'); q('DELETE FROM att_staff_schedule_cfg'); q('DELETE FROM att_shift_group_shift'); q('DELETE FROM att_shift_group'); q('DELETE FROM att_shift_master');
    if ($FIX['staff']) { $l = implode(',', array_map('intval', $FIX['staff'])); q("DELETE FROM staff_designation_tb WHERE staff_id IN ($l)"); q("DELETE FROM staff_profile_tb WHERE id IN ($l) AND created_by = '$TAG'"); }
    if ($FIX['dept']) q('DELETE FROM staff_dept_master WHERE id = ' . (int)$FIX['dept'] . " AND created_by = '$TAG'");
};
register_shutdown_function(function () use ($cleanup) { mysqli_report(MYSQLI_REPORT_OFF); $cleanup(); });
$P26 = (int)one("SELECT id FROM basic_setup_payroll_tb WHERE del = 1 AND payroll_start = '26' AND day_type <> 1 ORDER BY id LIMIT 1");
$CAT = (int)one("SELECT id FROM edu_setup_tb WHERE del = 1 AND category = 'Category' ORDER BY id LIMIT 1");
$FIX['dept'] = $D = ins('staff_dept_master', array('name' => 'SRL test department', 's_name' => 'SRL', 'd_order' => '999', 'created_by' => $TAG, 'del' => 1));
$emp = function ($code) use ($P26, $CAT, $D, $TAG, &$FIX) {
    $pk = ins('staff_profile_tb', array('staff_id' => $code, 'staff_name' => 'Lock test', 'staff_initial' => 'T', 'att_category' => (string)$P26, 'job_category' => (string)$CAT, 'joined_date' => '2020-01-01', 'releaving_date' => '0000-00-00', 'created_by' => $TAG, 'del' => 1));
    ins('staff_designation_tb', array('staff_id' => (string)$pk, 'department' => $D, 'designation' => 1, 'unit_type' => '', 'from_date' => '2020-01-01', 'to_date' => '0000-00-00', 'is_academic' => 0, 'created_by' => $TAG, 'del' => 1));
    $FIX['staff'][] = $pk; return $pk;
};
$E1 = $emp('SRL-E1'); $E2 = $emp('SRL-E2');
q("INSERT INTO att_shift_master (shift_code, shift_name, start_time, end_time, work_minutes, created_dt, created_by) VALUES ('SRL-A', 'Lock test A', '07:00:00', '15:00:00', 480, NOW(), '$TAG'), ('SRL-B', 'Lock test B', '14:00:00', '22:00:00', 480, NOW(), '$TAG')");
$SA = (int)one("SELECT id FROM att_shift_master WHERE shift_code = 'SRL-A'"); $SB = (int)one("SELECT id FROM att_shift_master WHERE shift_code = 'SRL-B'");
q("INSERT INTO att_shift_group (group_code, group_name, created_dt, created_by) VALUES ('SRL-G', 'Lock test group', NOW(), '$TAG')"); $G = (int)one("SELECT id FROM att_shift_group WHERE group_code = 'SRL-G'");
q("INSERT INTO att_shift_group_shift (group_id, shift_id, created_dt, created_by) VALUES ($G, $SA, NOW(), '$TAG'), ($G, $SB, NOW(), '$TAG')");
foreach (array($E1, $E2) as $pk) q("INSERT INTO att_staff_schedule_cfg (staff_pk, schedule_type, shift_group_id, effective_from, reason, created_dt, created_by) VALUES ($pk, 'ROTATIONAL', $G, '2026-08-03', 'test', NOW(), '$TAG')");
t('0 fixture: department, 2 employees (payroll_start 26), 2 shifts, a group with both, a Rotational configuration each', $D && $E1 && $E2 && $SA && $SB && $G && nrows('att_staff_schedule_cfg') === 2);

$C1 = $conn(); $C2 = $conn(); $C3 = $conn();
mysqli_query($C1, 'SET SESSION innodb_lock_wait_timeout = 1');
$MODES = array('OFF' => MYSQLI_REPORT_OFF, 'STRICT' => MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/* ================================================================ 1. normal reads */
foreach ($MODES as $mn => $mode) {
    mysqli_report($mode);
    $r = cis_shift_rows($C1, 'SELECT id, shift_code FROM att_shift_master WHERE id IN (?, ?) ORDER BY id', 'ii', array($SA, $SB));
    $ok1 = $r === array(array('id' => $SA, 'shift_code' => 'SRL-A'), array('id' => $SB, 'shift_code' => 'SRL-B'));
    $ok2 = cis_shift_rows($C1, 'SELECT id FROM att_shift_master WHERE id = ?', 'i', array(999999999)) === array();
    $ok3 = (int)cis_shift_rows($C1, "SELECT COUNT(*) n FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_shift_master'")[0]['n'] === 1;
    mysqli_begin_transaction($C1);
    $ok4 = count(cis_shift_rows($C1, 'SELECT id FROM att_shift_master WHERE id = ? FOR UPDATE', 'i', array($SA))) === 1 && count(cis_shift_rows($C1, 'SELECT id FROM att_shift_group WHERE id = ? LOCK IN SHARE MODE', 'i', array($G))) === 1
        && cis_shift_rows($C1, 'SELECT id FROM att_staff_schedule_cfg WHERE staff_pk = ? FOR UPDATE', 'i', array(999999999)) === array();
    mysqli_rollback($C1);
    mysqli_report(MYSQLI_REPORT_OFF);
    t("1a [$mn] rows as before: a list of associative rows, typed values, in order", $ok1, $r);
    t("1b [$mn] no matching row: array()", $ok2);
    t("1c [$mn] information_schema read", $ok3);
    t("1d [$mn] uncontended FOR UPDATE / LOCK IN SHARE MODE reads return their rows (and array() when none match)", $ok4);
}

/* ================================================================ 2. a second connection holds the lock */
foreach ($MODES as $mn => $mode) {
    mysqli_begin_transaction($C2);
    mysqli_query($C2, "SELECT id FROM att_shift_master WHERE id = $SA FOR UPDATE");
    mysqli_report($mode);
    mysqli_begin_transaction($C1); $t0 = microtime(true);
    $o1 = $try(function () use ($C1, $SA) { return cis_shift_rows($C1, 'SELECT * FROM att_shift_master WHERE id = ? FOR UPDATE', 'i', array($SA)); });
    $w1 = microtime(true) - $t0;
    $o2 = $try(function () use ($C1, $SA) { return cis_shift_rows($C1, 'SELECT * FROM att_shift_master WHERE id = ? LOCK IN SHARE MODE', 'i', array($SA)); });
    $o3 = $try(function () use ($C1, $SA) { return cis_shift_rows($C1, 'SELECT COUNT(*) n FROM att_shift_master WHERE id = ? FOR UPDATE', 'i', array($SA)); });
    $o4 = $try(function () use ($C1, $SA) { return cis_shift_rows($C1, 'SELECT * FROM att_shift_master WHERE id = ?', 'i', array($SA)); });     // a plain read never waits
    mysqli_rollback($C1);
    mysqli_report(MYSQLI_REPORT_OFF);
    mysqli_rollback($C2);
    t("2a [$mn] FOR UPDATE on a row another connection holds: waits for the lock timeout, then 'conflict' (not an empty result)", $o1 === 'conflict' && $w1 >= 0.9, array($o1, round($w1, 1)));
    t("2b [$mn] LOCK IN SHARE MODE on it: 'conflict'", $o2 === 'conflict', $o2);
    t("2c [$mn] a locking COUNT(*) on it: 'conflict' (not rows:0, which a caller would read as \"none\")", $o3 === 'conflict', $o3);
    t("2d [$mn] a plain read of the same row is not blocked and returns it", $o4 === 'rows:1', $o4);
}
mysqli_report(MYSQLI_REPORT_OFF);
// the case that returned an EMPTY result: a locking read through a secondary index (the server reports the timeout while the rows are fetched)
foreach ($MODES as $mn => $mode) {
    mysqli_begin_transaction($C2); mysqli_query($C2, "SELECT id FROM att_staff_schedule_cfg WHERE staff_pk = $E2 FOR UPDATE");
    mysqli_report($mode); mysqli_begin_transaction($C1);
    $o5 = $try(function () use ($C1, $E2) { return cis_shift_rows($C1, 'SELECT * FROM att_staff_schedule_cfg WHERE staff_pk = ? ORDER BY effective_from FOR UPDATE', 'i', array($E2)); });
    $o6 = $try(function () use ($C1, $G) { return cis_shift_rows($C1, 'SELECT COUNT(*) n FROM att_staff_schedule_cfg WHERE shift_group_id = ? FOR UPDATE', 'i', array($G)); });
    mysqli_rollback($C1); mysqli_report(MYSQLI_REPORT_OFF); mysqli_rollback($C2);
    t("2h [$mn] locking reads through an index (the employee's configuration rows; a COUNT of a group's rows) on a locked row: 'conflict', never rows:0", $o5 === 'conflict' && $o6 === 'conflict', array($o5, $o6));
}
t('2e after the timeouts the connection works normally (rollback done, next read fine)', count(cis_shift_rows($C1, 'SELECT id FROM att_shift_master WHERE id = ?', 'i', array($SA))) === 1);
// deadlock: C2 modifies A (heavier transaction), C1 locks B; C2 then waits for B (async); C1 asks for A -> deadlock, C1 is the victim
mysqli_begin_transaction($C2); mysqli_begin_transaction($C1);
mysqli_query($C2, "UPDATE att_shift_master SET source_note = 'deadlock probe' WHERE id = $SA");
$okB = count(cis_shift_rows($C1, 'SELECT id FROM att_shift_master WHERE id = ? FOR UPDATE', 'i', array($SB))) === 1;
mysqli_query($C2, "SELECT id FROM att_shift_master WHERE id = $SB FOR UPDATE", MYSQLI_ASYNC);
usleep(300000);
$od = $try(function () use ($C1, $SA) { return cis_shift_rows($C1, 'SELECT id FROM att_shift_master WHERE id = ? FOR UPDATE', 'i', array($SA)); });
mysqli_rollback($C1);
$links = $errs = $rej = array($C2); mysqli_poll($links, $errs, $rej, 5); $ar = mysqli_reap_async_query($C2);
mysqli_rollback($C2);
t('2f a deadlock victim gets \'conflict\' (the other transaction continues)', $okB && $od === 'conflict' && $ar !== false, array($od));
t('2g the deadlock probe changed nothing (rolled back)', one("SELECT source_note FROM att_shift_master WHERE id = $SA") === '');

/* ================================================================ 3. the callers */
$sum3 = checksums($TSH);
$audit0 = (int)one('SELECT COALESCE(MAX(id), 0) FROM att_shift_audit_log');
$actor = array('user' => 'shift-test-lock', 'ip' => '127.0.0.1', 'ua' => 'shift-rows-lock-test');
// 3a Shift Master: update while another connection holds the shift row
mysqli_begin_transaction($C2); mysqli_query($C2, "SELECT id FROM att_shift_master WHERE id = $SA FOR UPDATE");
$s = rowsOf("SELECT * FROM att_shift_master WHERE id = $SA")[0];
$o = $try(function () use ($C1, $SA, $s, $actor) { return cis_shift_update($C1, $SA, (int)$s['row_version'], array('shift_code' => 'SRL-A', 'shift_name' => 'Lock test A renamed', 'shift_type' => 'GENERAL',
    'start_time' => '07:00', 'end_time' => '15:00', 'break_minutes' => '0', 'display_color' => ''), $actor); });
mysqli_rollback($C2);
t('3a Shift Master update while the shift row is locked elsewhere: \'conflict\' (before the fix: a generic "query failed" error)', $o === 'conflict', $o);
// 3b Shift Group deactivation: it counts the group's current configurations FOR UPDATE; another connection holds one of them
mysqli_begin_transaction($C2); mysqli_query($C2, "SELECT id FROM att_staff_schedule_cfg WHERE staff_pk = $E2 FOR UPDATE");
$gv = (int)one("SELECT row_version FROM att_shift_group WHERE id = $G");
$o = $try(function () use ($C1, $G, $gv, $TODAY, $actor) { return cis_sgrp_set_active($C1, $G, $gv, false, $TODAY, $actor); });
mysqli_rollback($C2);
t('3b Shift Group deactivation while an assignment is locked elsewhere: \'conflict\', the group stays active (before the fix: deactivated although assigned)', $o === 'conflict' && (int)one("SELECT is_active FROM att_shift_group WHERE id = $G") === 1, array($o, one("SELECT is_active FROM att_shift_group WHERE id = $G")));
$o = $try(function () use ($C1, $G, $gv, $TODAY, $actor) { return cis_sgrp_set_active($C1, $G, $gv, false, $TODAY, $actor); });
t('3c without the other connection the same deactivation is refused for the right reason (in_use: 2 assignments)', $o === 'in_use', $o);
// 3d 4C configuration save while another connection holds the employee's configuration rows
$state = cis_scfg_state(cis_scfg_rows($db, $E1));
$in = array('type' => 'REGULAR', 'effective_from' => cis_plock_period_range(cis_payroll_month_ref_for_date(cis_scfg_add_days($TODAY, 31), 26), 26)[0], 'reason' => 'lock test');   // ends the rotation next period
mysqli_begin_transaction($C2); mysqli_query($C2, "SELECT id FROM att_staff_schedule_cfg WHERE staff_pk = $E1 FOR UPDATE");
$o = $try(function () use ($C1, $E1, $state, $in, $TODAY) { return cis_scfg_save($C1, $E1, $state, $in, array('user' => 'shift-test-lock', 'ip' => '127.0.0.1', 'ua' => 't'), $TODAY, 'staff_profile_edit.php'); });
mysqli_rollback($C2);
t('3d 4C configuration save while the employee\'s rows are locked elsewhere: \'conflict\', no row added', $o === 'conflict' && (int)one("SELECT COUNT(*) FROM att_staff_schedule_cfg WHERE staff_pk = $E1") === 1, $o);
// 3e 4C cancel while locked: create a future row first (no contention), then try to cancel it while locked
$r = cis_scfg_save($C1, $E1, $state, $in, $actor, $TODAY, 'staff_profile_edit.php');
$state2 = cis_scfg_state(cis_scfg_rows($db, $E1));
mysqli_begin_transaction($C2); mysqli_query($C2, "SELECT id FROM att_staff_schedule_cfg WHERE staff_pk = $E1 FOR UPDATE");
$o = $try(function () use ($C1, $E1, $r, $state2, $TODAY) { return cis_scfg_cancel($C1, $E1, $r['row']['id'], $state2, 'lock test cancel', array('user' => 'shift-test-lock', 'ip' => '127.0.0.1', 'ua' => 't'), $TODAY, 'staff_profile_edit.php'); });
mysqli_rollback($C2);
t('3e 4C cancel while the rows are locked elsewhere: \'conflict\', the row stays', $o === 'conflict' && (int)one("SELECT COUNT(*) FROM att_staff_schedule_cfg WHERE id = " . (int)$r['row']['id']) === 1, $o);
$o = $try(function () use ($C1, $E1, $r, $state2, $TODAY, $actor) { return cis_scfg_cancel($C1, $E1, $r['row']['id'], $state2, 'lock test cancel', $actor, $TODAY, 'staff_profile_edit.php'); });
t('3f the same cancel without contention succeeds (normal behaviour unchanged)', strpos($o, 'rows:') === 0 && (int)one("SELECT COUNT(*) FROM att_staff_schedule_cfg WHERE staff_pk = $E1") === 1, $o);

/* ================================================================ 4. real concurrent configuration saves */
$child = function (array $arg) use ($env) {
    $envv = array('DB_HOST' => $env['DB_HOST'], 'DB_USER' => $env['DB_USER'], 'DB_PASSWORD' => $env['DB_PASSWORD'], 'DB_NAME' => $env['DB_NAME'], 'DB_PORT' => (string)(getenv('DB_PORT') ?: 3306), 'SystemRoot' => (string)getenv('SystemRoot'), 'PATH' => (string)getenv('PATH'));
    $p = proc_open(array(PHP_BINARY, __FILE__, 'child', json_encode($arg)), array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes, dirname(__FILE__), $envv);
    return array($p, $pipes);
};
$rounds = array(); $okRows = true;
for ($k = 0; $k < 3; $k++) {
    $st = cis_scfg_state(cis_scfg_rows($db, $E1));
    $e = cis_plock_period_range(cis_payroll_month_ref_for_date(cis_scfg_add_days($TODAY, 31 * ($k + 1)), 26), 26)[0];
    $before = (int)one("SELECT COUNT(*) FROM att_staff_schedule_cfg WHERE staff_pk = $E1");
    $arg = array('pk' => $E1, 'state' => $st, 'today' => $TODAY, 'timeout' => 5, 'start' => microtime(true) + 1.0,
        'in' => array('type' => $k % 2 ? 'ROTATIONAL' : 'REGULAR', 'effective_from' => $e, 'group_id' => (string)$G, 'reason' => "concurrency round $k"));
    $ps = array(); foreach (array(1, 2) as $n) $ps[] = $child($arg + array('n' => $n));
    $out = array(); foreach ($ps as $x) { $out[] = json_decode(stream_get_contents($x[1][1]), true); stream_get_contents($x[1][2]); proc_close($x[0]); }
    $wins = count(array_filter($out, function ($o) { return !empty($o['ok']); }));
    $kinds = array_values(array_map(function ($o) { return $o['ok'] ?? false ? 'ok' : ($o['kind'] ?? '?'); }, $out)); sort($kinds);
    $after = (int)one("SELECT COUNT(*) FROM att_staff_schedule_cfg WHERE staff_pk = $E1");
    $rounds[] = "round $k (" . $arg['in']['type'] . " from $e): " . implode(' + ', $kinds) . ", rows $before -> $after";
    if (!($wins === 1 && $after === $before + 1 && count(array_intersect($kinds, array('conflict', 'overlap'))) === 1)) $okRows = false;
}
foreach ($rounds as $x) echo "   $x\n";
t('4a two simultaneous saves of the same configuration (3 rounds, application error mode): exactly one wins, the other is refused (conflict / overlap), exactly one row added', $okRows, $rounds);
$tl = rowsOf("SELECT effective_from, effective_to, schedule_type FROM att_staff_schedule_cfg WHERE staff_pk = $E1 ORDER BY effective_from");
$gap = true; for ($i = 1; $i < count($tl); $i++) if ($tl[$i - 1]['effective_to'] !== cis_scfg_add_days($tl[$i]['effective_from'], -1)) $gap = false;
t('4b the resulting timeline is consistent (each row ends the day before the next starts; only the last is open)', $gap && $tl[count($tl) - 1]['effective_to'] === null, $tl);
t('4c history: exactly the winners\' rows (END + CREATE per round), nothing from the refused saves', (int)one("SELECT COUNT(*) FROM att_shift_audit_log WHERE entity = 'CFG' AND changed_by LIKE 'shift-test-child-%'") === 6, (int)one("SELECT COUNT(*) FROM att_shift_audit_log WHERE entity = 'CFG' AND changed_by LIKE 'shift-test-child-%'"));

/* ================================================================ 5. nothing changed by the refused operations */
$sum5 = checksums(array('att_shift_master', 'att_shift_group', 'att_shift_group_shift'));
t('5a the refused Shift Master update, group deactivation and configuration save / cancel left shifts and groups exactly as before', $sum5 === array_intersect_key($sum3, $sum5));
t('5b history of section 3: only the successful save (END + CREATE) and cancel (CANCEL + REOPEN) of 3e / 3f - no row from a refused operation',
   array_column(rowsOf("SELECT action FROM att_shift_audit_log WHERE id > $audit0 AND changed_by = 'shift-test-lock' ORDER BY id"), 'action') === array('END', 'CREATE', 'CANCEL', 'REOPEN'),
   rowsOf("SELECT entity, action, changed_by FROM att_shift_audit_log WHERE id > $audit0 AND changed_by = 'shift-test-lock'"));

/* ================================================================ 6. static checks */
$src = (string)file_get_contents($root . '/att_shift_lib.php');
preg_match('/function cis_shift_rows\(.*?\r?\n    }\r?\n/s', $src, $m, PREG_OFFSET_CAPTURE); $fn = $m[0][0] ?? '';      // LF or CRLF checkout
t('6a cis_shift_rows(): a false result fetch is an error (with the statement\'s error code), lock timeout / deadlock -> CisShiftError conflict', strpos($fn, '$res === false') !== false && strpos($fn, 'mysqli_stmt_errno($st)') !== false
   && preg_match('/1205.*1213|1213.*1205/', $fn) && strpos($fn, "new CisShiftError('conflict'") !== false && strpos($fn, 'while ($res &&') === false, $fn);
// against 10651cc (the commit before the cis_shift_rows() fix), committed or not: the old lines and the current lines of every hunk lie
// inside cis_shift_rows() (its comment block included), and the added lines carry the correction
$base = '10651cc';
$known = trim((string)shell_exec('git -C ' . escapeshellarg($root) . ' cat-file -t ' . $base . ' 2>&1')) === 'commit';
$hunks = $known ? (string)shell_exec('git -C ' . escapeshellarg($root) . ' diff -U0 ' . $base . ' -- att_shift_lib.php') : '';
preg_match_all('/^@@ -(\d+)(?:,(\d+))? \+(\d+)(?:,(\d+))? @@/m', $hunks, $hm, PREG_SET_ORDER);
$fnFrom = isset($m[0][1]) ? substr_count(substr($src, 0, $m[0][1]), "\n") + 1 : 0; $fnTo = $fnFrom + substr_count($fn, "\n") - 1;
$lines = preg_split('/\r?\n/', $src);
while ($fnFrom > 1 && preg_match('#^\s*(/\*|\*)#', $lines[$fnFrom - 2])) $fnFrom--;      // the comment block right above the function
$outside = array_filter($hm, function ($h) use ($fnFrom, $fnTo) { $n = $h[4] ?? '1'; $n = $n === '' ? 1 : (int)$n;
    return (int)$h[1] < 80 || (int)$h[1] > 110 || ($n > 0 && ((int)$h[3] < $fnFrom || (int)$h[3] + $n - 1 > $fnTo)); });
preg_match_all('/^\+(?!\+\+).*$/m', $hunks, $added); $added = implode("\n", $added[0]);
t('6b att_shift_lib.php vs ' . $base . ': only cis_shift_rows() changed (every changed line is inside the function) and the change is the lock-wait correction',
   $known && count($hm) > 0 && count($outside) === 0 && $fnFrom > 0 && strpos($added, '1205') !== false && strpos($added, '1213') !== false && strpos($added, "new CisShiftError('conflict'") !== false,
   array($known, $fnFrom, $fnTo, array_map(function ($h) { return $h[0]; }, $hm)));

/* ================================================================ 7. clean-up and end state */
mysqli_close($C1); $cleanup();
$after = checksums(array_merge($PROTECT, $TSH));
$d = array(); foreach ($sum0 as $tb => $v) if ($after[$tb] !== $v) $d[] = $tb;
t('7a every test row removed; every protected and shift table exactly as before (CHECKSUM TABLE)', $d === array() && array_sum(array_map('nrows', $TSH)) === 0, $d);
t('7b the four immutability triggers are untouched', (int)one("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME LIKE 'trg010%'") === 4);
echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
