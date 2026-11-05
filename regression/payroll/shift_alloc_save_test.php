<?PHP
/*
 * Regression test: Monthly Shift Allocation - SAVE SIDE (att_shift_alloc_save_lib.php, att_shift_allocation_more.php; database updates
 * 008, 009, 009b and 010 must be APPLIED, every shift table empty). DISPOSABLE database only (name must end in _test).
 *      php regression/payroll/shift_alloc_save_test.php
 *
 *  1 endpoint: login, strict page right, methods, CSRF, unknown action, account scope   2 save / update / weekly off / no change, unit
 *  DRAFT, audit and log_tb   3 all or nothing   4 validation (period, employment, Rotational, group, shift active / in group / eligible,
 *  unsafe policy, malformed requests)   5 holidays (confirmation + note; working days need none; ambiguous calendar blocked)   6 past dates
 *  need a reason   7 Attendance Lock and Payroll Close (existing functions, Global included)   8 ownership: clear (CLEARED, no delete),
 *  claim (same row), owned by another department   9 stale days: clearing a Regular employee's days, re-saving a stale day
 *  10 warnings (rest < 8 h, 7 consecutive days, > 12 h) need acknowledgement   11 concurrency: stale token, a locked row (second
 *  connection), nothing saved   12 published unit -> reason + AMENDED   13 audit history   14 static checks   15 end state
 * Every row the test needs is created by the test and removed again; existing rows are only read. Prints no personal data.
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
require_once $root . '/att_shift_alloc_save_lib.php';
mysqli_set_charset($db, 'utf8mb4');
q("SET SESSION sql_mode = ''");          // this connection only, as the legacy pages run (fixture rows with zero dates)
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
        else if (preg_match('/^time/i', $c['Type'])) $x = '00:00:00';
        else $x = '';
        $cols[] = "`$f`"; $v[] = $x === null ? 'NULL' : "'" . esc($x) . "'";
    }
    if (!q("INSERT INTO `$table` (" . implode(',', $cols) . ') VALUES (' . implode(',', $v) . ')')) return 0;
    return (int)mysqli_insert_id($db);
}

$T10 = array('att_shift_schedule_day', 'att_shift_schedule_publish', 'att_shift_schedule_version', 'att_shift_schedule_snapshot');
$TSH = array('att_shift_master', 'att_shift_scope', 'att_shift_group', 'att_shift_group_shift', 'att_shift_pattern', 'att_shift_pattern_day', 'att_staff_schedule_cfg', 'att_shift_audit_log');
$installed = cis_salc_installed($db);
$empty0 = $installed && array_sum(array_map('nrows', array_merge($T10, $TSH))) === 0;
t('0 fixture: 010 applied, every shift table empty', $installed && $empty0);
if (!$installed || !$empty0) { echo "\n$pass passed, $fail failed (fixture missing: apply 008, 009, 009b and 010 to empty shift tables first)\n"; exit(1); }
t('0 fixture: the four immutability triggers of 010 exist', (int)one("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME LIKE 'trg010%'") === 4);
$gitClean = function ($files) use ($root) { $o = shell_exec('git -C ' . escapeshellarg($root) . ' status --porcelain -- ' . implode(' ', array_map('escapeshellarg', $files))); return trim((string)$o) === ''; };
$FROZEN = array('staff_attendance.php', 'staff_attendance_batch_prefetch.php', 'payroll_period_lib.php', 'payroll_attendance_lib.php', 'leave_lock_lib.php', 'leave_lock.php', 'payroll_close.php', 'page_gate.php',
    'att_shift_lib.php', 'att_shift_master_more.php', 'att_shift_group_lib.php', 'att_shift_group_more.php', 'att_shift_pattern_lib.php', 'att_shift_pattern_more.php', 'att_staff_shift_cfg_lib.php', 'att_staff_shift_cfg_more.php',
    'database_updates/008_shift_scheduling.sql', 'database_updates/009_shift_groups.sql', 'database_updates/009b_rotation_patterns_menu.sql');
t('0 fixture: attendance / payroll / lock / access-control files, Phase 3 / 4A / 4B / 4C code and migrations 008-009b are unchanged (git)', $gitClean($FROZEN));
$MENU = (int)one("SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_allocation.php' AND created_by = 'migration-010' AND del = 1 AND menu_enable = 1");
t('0 fixture: the Shift Allocation menu row of 010 exists, enabled, with no rights', $MENU > 0 && (int)one("SELECT COUNT(*) FROM authentication_tb WHERE menu_id = $MENU") === 0);
t('0 fixture: December 2026 / January 2027 are neither locked nor closed; no December calendar rows yet', (int)one("SELECT COUNT(*) FROM att_period_lock WHERE lock_month IN ('2026-12-01', '2027-01-01') AND is_locked = 1") === 0
   && (int)one("SELECT COUNT(*) FROM staff_payroll_log WHERE del = 1 AND payroll_type = 'Salary' AND payroll_month IN ('2026-12-01', '2027-01-01')") === 0 && (int)one("SELECT COUNT(*) FROM calendar_tb WHERE academic_date BETWEEN '2026-12-01' AND '2026-12-31'") === 0);

$PROTECT = array('staff_profile_tb', 'staff_designation_tb', 'staff_dept_master', 'edu_setup_tb', 'basic_setup_payroll_tb', 'staff_att_time', 'staff_att_working', 'staff_hroster', 'staff_hroster_config',
    'calendar_tb', 'staff_special_day_override', 'staff_att_override', 'staff_att_override_config', 'att_period_lock', 'att_period_lock_log', 'staff_payroll_log', 'staff_payroll_tb',
    'web_account_setup', 'dept_authentication', 'basic_admin_menu_tb', 'authentication_tb', 'att_leave_request', 'att_permission_request', 'log_tb');
$sum0 = checksums(array_merge($PROTECT, $T10, $TSH));
$maxLog = (int)one('SELECT COALESCE(MAX(id), 0) FROM log_tb');

/* ---------------------------------------------------------------- clean-up (registered first) */
$FIX = array('staff' => array(), 'dept' => array(), 'pol' => array(), 'acct' => array());
$cleanup = function () use (&$FIX, $TAG, $maxLog) {
    // the shift tables were empty before the test (checked above): everything in them is the test's. Versions / snapshots are never written.
    q('DELETE FROM att_shift_schedule_day'); q('DELETE FROM att_shift_schedule_publish');
    q('DELETE FROM att_staff_schedule_cfg'); q('DELETE FROM att_shift_pattern_day'); q('DELETE FROM att_shift_pattern'); q('DELETE FROM att_shift_group_shift'); q('DELETE FROM att_shift_group');
    q('DELETE FROM att_shift_scope'); q('DELETE FROM att_shift_master'); q('DELETE FROM att_shift_audit_log');
    if ($FIX['staff']) { $l = implode(',', array_map('intval', $FIX['staff'])); q("DELETE FROM staff_designation_tb WHERE staff_id IN ($l)"); q("DELETE FROM staff_profile_tb WHERE id IN ($l) AND created_by = '$TAG'"); }
    if ($FIX['dept']) q('DELETE FROM staff_dept_master WHERE id IN (' . implode(',', array_map('intval', $FIX['dept'])) . ") AND created_by = '$TAG'");
    if ($FIX['pol']) q('DELETE FROM basic_setup_payroll_tb WHERE id IN (' . implode(',', array_map('intval', $FIX['pol'])) . ") AND created_by = '$TAG'");
    q("DELETE FROM calendar_tb WHERE created_by = '$TAG'");
    if ($FIX['acct']) { $l = implode(',', array_map('intval', $FIX['acct'])); q("DELETE FROM dept_authentication WHERE user_id IN ($l) AND created_by = '$TAG'"); q("DELETE FROM authentication_tb WHERE user_id IN ($l) AND created_by = '$TAG'"); q("DELETE FROM web_account_setup WHERE id IN ($l)"); }
    q("DELETE FROM att_period_lock WHERE created_by = '$TAG'"); q("DELETE FROM att_period_lock_log WHERE changed_by = '$TAG'"); q("DELETE FROM staff_payroll_log WHERE generated_by = '$TAG'");
    q('DELETE FROM log_tb WHERE id > ' . (int)$maxLog . " AND log_username LIKE 'shift-test-%'");
};
$db2 = null;                             // the second connection of section 11: its locks are released before the clean-up, whatever happens
register_shutdown_function(function () use ($cleanup, &$db2) { if ($db2) { @mysqli_rollback($db2); @mysqli_close($db2); $db2 = null; } $cleanup(); });

/* ---------------------------------------------------------------- fixtures */
$REF = '2026-12-01';
$P26 = (int)one("SELECT id FROM basic_setup_payroll_tb WHERE del = 1 AND payroll_start = '26' AND day_type <> 1 ORDER BY id LIMIT 1");
$cats = array_map('intval', array_column(rowsOf("SELECT id FROM edu_setup_tb WHERE del = 1 AND category = 'Category' ORDER BY id LIMIT 2"), 'id'));
list($CAT1, $CAT2) = $cats;
$pcols = array_column(rowsOf("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'basic_setup_payroll_tb' AND COLUMN_NAME <> 'id' ORDER BY ORDINAL_POSITION"), 'COLUMN_NAME');
$mkPol = function ($start) use ($pcols, $P26, $db, $TAG, &$FIX) {
    $set = array('payroll_type' => "'" . esc("SAS test policy $start") . "'", 'payroll_start' => "'" . (int)$start . "'", 'day_type' => '0', 'created_by' => "'$TAG'", 'updated_by' => "'$TAG'");
    q('INSERT INTO basic_setup_payroll_tb (`' . implode('`,`', $pcols) . '`) SELECT ' . implode(',', array_map(function ($c) use ($set) { return $set[$c] ?? "`$c`"; }, $pcols)) . " FROM basic_setup_payroll_tb WHERE id = $P26");
    $id = (int)mysqli_insert_id($db); $FIX['pol'][] = $id; return $id;
};
$P1 = $mkPol(1); $P30 = $mkPol(30);
$mkDept = function ($name) use ($TAG, &$FIX) { $id = ins('staff_dept_master', array('name' => $name, 's_name' => 'SAS', 'd_order' => '999', 'created_by' => $TAG, 'del' => 1)); $FIX['dept'][] = $id; return $id; };
$D1 = $mkDept('SAS test department A'); $D2 = $mkDept('SAS test department B');
$mkEmp = function ($code, $pol, $joined, array $des) use ($TAG, $CAT1, &$FIX) {
    $pk = ins('staff_profile_tb', array('staff_id' => $code, 'staff_name' => 'Allocation save test', 'staff_initial' => 'T', 'att_category' => (string)$pol, 'job_category' => (string)$CAT1,
        'joined_date' => $joined, 'releaving_date' => '0000-00-00', 'created_by' => $TAG, 'del' => 1));
    $FIX['staff'][] = $pk;
    foreach ($des as $d) ins('staff_designation_tb', array('staff_id' => (string)$pk, 'department' => $d[0], 'designation' => 1, 'unit_type' => '', 'from_date' => $d[1], 'to_date' => $d[2], 'is_academic' => 0, 'created_by' => $TAG, 'del' => 1));
    return $pk;
};
$OPEN = '0000-00-00'; $E = array();
$E['A'] = $mkEmp('SAS-A26', $P26, '2020-01-01', array(array($D1, '2020-01-01', $OPEN)));
$E['B'] = $mkEmp('SAS-B01', $P1, '2020-01-01', array(array($D1, '2020-01-01', $OPEN)));
$E['C'] = $mkEmp('SAS-C30', $P30, '2020-01-01', array(array($D1, '2020-01-01', $OPEN)));
$E['M'] = $mkEmp('SAS-MULTI', $P26, '2020-01-01', array(array($D1, '2020-01-01', $OPEN), array($D2, '2020-01-01', $OPEN)));
$E['F'] = $mkEmp('SAS-FIX', $P26, '2020-01-01', array(array($D1, '2020-01-01', $OPEN)));
$E['J'] = $mkEmp('SAS-JOIN', $P26, '2026-12-15', array(array($D1, '2026-12-15', $OPEN)));
$E['R'] = $mkEmp('SAS-REG', $P26, '2020-01-01', array(array($D1, '2020-01-01', $OPEN)));
$E['O'] = $mkEmp('SAS-OTHER', $P26, '2020-01-01', array(array($D2, '2020-01-01', $OPEN)));
$mkShift = function ($code, $from, $to, $cross = 0) use ($TAG) { q("INSERT INTO att_shift_master (shift_code, shift_name, shift_type, start_time, end_time, break_minutes, crosses_midnight, work_minutes, created_dt, created_by)
    VALUES ('$code', 'Save test $code', 'GENERAL', '$from', '$to', 0, $cross, 480, NOW(), '$TAG')"); return (int)one("SELECT id FROM att_shift_master WHERE shift_code = '$code'"); };
$S = array('M' => $mkShift('SAS-M', '07:00:00', '15:00:00'), 'E' => $mkShift('SAS-E', '14:00:00', '22:00:00'), 'N' => $mkShift('SAS-N', '22:00:00', '06:00:00', 1),
           'LG' => $mkShift('SAS-LG', '06:00:00', '20:00:00'), 'X' => $mkShift('SAS-X', '09:00:00', '17:00:00'), 'SC' => $mkShift('SAS-SC', '10:00:00', '18:00:00'), 'G2' => $mkShift('SAS-G2', '08:00:00', '16:00:00'));
q("INSERT INTO att_shift_scope (shift_id, scope_type, scope_value, created_dt, created_by) VALUES ({$S['SC']}, 'DEPT', $D2, NOW(), '$TAG')");
$mkGroup = function ($code, array $shifts) use ($TAG) {
    q("INSERT INTO att_shift_group (group_code, group_name, created_dt, created_by) VALUES ('$code', 'Save test $code', NOW(), '$TAG')"); $g = (int)one("SELECT id FROM att_shift_group WHERE group_code = '$code'");
    foreach ($shifts as $s) q("INSERT INTO att_shift_group_shift (group_id, shift_id, created_dt, created_by) VALUES ($g, $s, NOW(), '$TAG')");
    return $g;
};
$G1 = $mkGroup('SAS-G1', array($S['M'], $S['E'], $S['N'], $S['LG'], $S['X'], $S['SC'])); $G2 = $mkGroup('SAS-G2', array($S['G2']));
$cfg = function ($k, $type, $group, $from, $to = null) use ($E, $TAG) {
    q("INSERT INTO att_staff_schedule_cfg (staff_pk, schedule_type, shift_group_id, effective_from, effective_to, reason, created_dt, created_by) VALUES ({$E[$k]}, '$type', " . ($group ? (int)$group : 'NULL') . ", '$from', " . ($to ? "'$to'" : 'NULL') . ", 'test', NOW(), '$TAG')");
    return (int)one("SELECT id FROM att_staff_schedule_cfg WHERE staff_pk = {$E[$k]} AND effective_from = '$from'");
};
foreach (array('A', 'B', 'C', 'M', 'J', 'O') as $k) $cfg($k, 'ROTATIONAL', $G1, '2026-08-03');
$cfg('F', 'ROTATIONAL', $G1, '2026-08-03', '2026-12-10'); $cfg('F', 'FIXED', null, '2026-12-11');
// December calendar: Working; Sundays Holiday-Weekly; 25 Holiday-Govt; 24 Holiday of another category; 28 twice; 29 - 31 no row
for ($n = 1; $n <= 28; $n++) { $d = sprintf('2026-12-%02d', $n); $sun = date('N', strtotime($d)) == 7;
    $c = $n === 25 ? array('Holiday-Govt', '', 'Christmas') : ($sun ? array('Holiday-Weekly', '', 'Sunday') : ($n === 24 ? array('Holiday', (string)$CAT2, 'Other category') : array('Working', '', '')));
    ins('calendar_tb', array('academic_date' => $d, 'academic_year' => '2026-2027', 'academic_events' => $c[0], 'academic_category' => $c[1], 'comments' => $c[2], 'created_by' => $TAG, 'del' => 1)); }
ins('calendar_tb', array('academic_date' => '2026-12-28', 'academic_year' => '2026-2027', 'academic_events' => 'Working', 'academic_category' => '', 'comments' => 'duplicate', 'created_by' => $TAG, 'del' => 1));
// accounts: Limit WITH the right (list A, B, M), Limit WITHOUT the right
$mkAcct = function ($member, $list, $right) use ($TAG, $MENU, &$FIX) {
    $id = ins('web_account_setup', array('member_id' => $member, 'del' => 1)); $FIX['acct'][] = $id;
    ins('dept_authentication', array('dept_id' => 0, 'user_id' => $id, 'dept_hod' => '', 'dept_staff' => $list, 'dept_student' => '', 'dept_pg' => '', 'dept_intern' => '', 'course_id' => '', 'created_by' => $TAG, 'del' => 1));
    if ($right) q("INSERT INTO authentication_tb (user_id, department, menu_id, authentication, created_dt, created_ip, created_by, updated_ip, updated_by, del) VALUES ($id, 0, $MENU, 1, NOW(), '', '$TAG', '', '', 1)");
    return $id;
};
$UL = $mkAcct('shift-test-sas-limit', $E['A'] . ',' . $E['B'] . ',' . $E['M'], true);
$UN = $mkAcct('shift-test-sas-noright', (string)$E['A'], false);
// R (Regular) has an old allocation of department A; F has one on a date it is now Regular
q("INSERT INTO att_shift_schedule_day (staff_pk, duty_date, payroll_month, dept_id, cfg_id, group_id, day_kind, shift_id, source, created_dt, created_by) VALUES ({$E['R']}, '2026-12-03', '$REF', $D1, 999999, $G1, 'SHIFT', {$S['M']}, 'MANUAL', NOW(), '$TAG')");
q("INSERT INTO att_shift_schedule_day (staff_pk, duty_date, payroll_month, dept_id, cfg_id, group_id, day_kind, shift_id, source, created_dt, created_by) SELECT {$E['F']}, '2026-12-12', '$REF', $D1, id, $G1, 'SHIFT', {$S['M']}, 'MANUAL', NOW(), '$TAG' FROM att_staff_schedule_cfg WHERE staff_pk = {$E['F']} AND schedule_type = 'ROTATIONAL'");
t('0 fixture: policies, departments, 8 employees, shifts, groups, configurations, calendar, accounts, 2 leftover allocations', $P1 && $P30 && $D1 && $D2 && count(array_filter($E)) === 8 && $UL && $UN && nrows('att_shift_schedule_day') === 2);

/* ---------------------------------------------------------------- helpers */
$TOKEN = bin2hex(random_bytes(32));
$GSESS = array('empusername_login' => 'shift-test-global', 'empuserauth_login' => 'Global', 'empuserid_login' => '0', 'cis_plock_csrf' => $TOKEN);
$LSESS = array('empusername_login' => 'shift-test-sas-limit', 'empuserauth_login' => 'Limit', 'empuserid_login' => (string)$UL, 'cis_plock_csrf' => $TOKEN);
$NSESS = array('empusername_login' => 'shift-test-sas-noright', 'empuserauth_login' => 'Limit', 'empuserid_login' => (string)$UN, 'cis_plock_csrf' => $TOKEN);
$GS = cis_salc_scope($db, 'Global', 'shift-test-global'); $LS = cis_salc_scope($db, 'Limit', 'shift-test-sas-limit');
$api = function ($sess, $method, array $p) { $o = array('session' => $sess); if ($method === 'POST') $o['post'] = $p; else $o['get'] = $p; $raw = app_run('att_shift_allocation_more.php', $o); $j = json_decode($raw, true);
    return is_array($j) ? $j : array('ok' => null, 'code' => 'NOT_JSON', 'raw' => substr($raw, 0, 300)); };
$grid = function ($scope, $dept, $today = null) use ($db, $REF, $TODAY) { return cis_salc_grid($db, $scope, $dept, $REF, array(), $today ?? $TODAY); };
$state = function ($scope, $dept, $k) use ($grid, $E) { $g = $grid($scope, $dept); foreach ($g['rows'] as $r) if ($r['staff_pk'] === $E[$k]) return $r['state']; foreach ($g['stale_regular'] as $r) if ($r['staff_pk'] === $E[$k]) return $r['state']; return str_repeat('0', 32); };
// $cells: k => list of [date, kind, shift key or null, note, confirm]
$post = function ($scope, $dept, array $cells, array $opt = array()) use ($E, $S, $state) {
    $emps = array();
    foreach ($cells as $k => $list) {
        $cs = array(); foreach ($list as $c) $cs[] = array('date' => $c[0], 'kind' => $c[1], 'shift_id' => $c[2] === null ? null : ($S[$c[2]] ?? $c[2]), 'note' => $c[3] ?? '', 'holiday_confirm' => $c[4] ?? 0);
        $emps[] = array('staff_pk' => $E[$k] ?? $k, 'state' => $opt['state'][$k] ?? $state($scope, $dept, $k), 'cells' => $cs);
    }
    return array('dept_id' => (string)$dept, 'payroll_month' => '2026-12', 'reason' => $opt['reason'] ?? '', 'warnings_ack' => json_encode($opt['ack'] ?? array()), 'changes' => json_encode(array('employees' => $emps)));
};
$ACT = array('user' => 'shift-test-lib', 'ip' => '127.0.0.1', 'ua' => 'shift-alloc-save-test');
$save = function ($scope, $dept, array $cells, array $opt = array(), $today = null) use ($db, $post, $ACT, $TODAY) {
    $p = $opt['post'] ?? $post($scope, $dept, $cells, $opt);
    try { return array('ok' => true, 'kind' => 'ok', 'r' => cis_salc_save($db, $scope, $p, $ACT, $today ?? $TODAY), 'errors' => array()); }
    catch (CisShiftError $e) { return array('ok' => false, 'kind' => $e->kind, 'message' => $e->getMessage(), 'errors' => $e->errors); }
};
$day = function ($k, $d) use ($E) { $r = rowsOf("SELECT * FROM att_shift_schedule_day WHERE staff_pk = " . (int)($E[$k] ?? $k) . " AND duty_date = '$d'"); return $r ? $r[0] : null; };
$days = function () { return (int)one('SELECT COUNT(*) FROM att_shift_schedule_day'); };
$audit = function () { return (int)one('SELECT COALESCE(MAX(id), 0) FROM att_shift_audit_log'); };
$errHas = function (array $res, $k, $d, $text) use ($E) { $m = $res['errors'][($E[$k] ?? $k) . "|$d"] ?? ''; return $m !== '' && stripos($m, $text) !== false; };

/* ================================================================ 1. endpoint */
$r = $api(array(), 'GET', array('action' => 'grid'));
t('1a not logged in: 401 login', ($r['code'] ?? '') === 'login', $r);
$r = $api($NSESS, 'GET', array('action' => 'departments', 'payroll_month' => '2026-12'));
t('1b Limit account WITHOUT the Shift Allocation right: denied (strict live page right)', ($r['code'] ?? '') === 'denied', $r);
t('1c the refusal is logged (log_tb Denied)', (int)one("SELECT COUNT(*) FROM log_tb WHERE id > $maxLog AND log_page = 'att_shift_allocation.php' AND log_status = 'Denied' AND log_username = 'shift-test-sas-noright'") >= 1);
$r = $api($GSESS, 'GET', array('action' => 'save'));
t('1d save over GET: 405 method', ($r['code'] ?? '') === 'method', $r);
$r = $api($GSESS, 'POST', array('action' => 'grid', 'csrf_token' => $TOKEN));
t('1e grid over POST: 405 method', ($r['code'] ?? '') === 'method', $r);
$r = $api($GSESS, 'GET', array('action' => 'drop'));
t('1f unknown action: 400 invalid', ($r['code'] ?? '') === 'invalid', $r);
$p = $post($GS, $D1, array('A' => array(array('2026-12-02', 'SHIFT', 'M'))));
$r = $api($GSESS, 'POST', $p + array('action' => 'save', 'csrf_token' => 'wrong'));
t('1g save with a wrong CSRF token: 403 csrf, nothing saved, logged Failed', ($r['code'] ?? '') === 'csrf' && $days() === 2 && (int)one("SELECT COUNT(*) FROM log_tb WHERE id > $maxLog AND log_page = 'att_shift_allocation.php' AND log_status = 'Failed'") >= 1, $r);
$r = $api($GSESS, 'POST', $p + array('action' => 'save'));
t('1h save without a CSRF token: 403 csrf', ($r['code'] ?? '') === 'csrf', $r);
$r = $api($GSESS, 'GET', array('action' => 'grid', 'dept_id' => (string)$D1, 'payroll_month' => '2026-12'));
t('1i Global grid over the endpoint: department A, its Rotational employees', ($r['ok'] ?? false) === true && array_column($r['data']['rows'], 'staff_code') === array('SAS-A26', 'SAS-B01', 'SAS-C30', 'SAS-FIX', 'SAS-JOIN', 'SAS-MULTI'), array_column($r['data']['rows'] ?? array(), 'staff_code'));
$r = $api($LSESS, 'GET', array('action' => 'grid', 'dept_id' => (string)$D2, 'payroll_month' => '2026-12'));
t('1j Limit (right granted) grid of department B: only its listed M (O excluded)', ($r['ok'] ?? false) === true && array_column($r['data']['rows'], 'staff_code') === array('SAS-MULTI'), $r['data']['rows'] ?? $r);
$r = $api($LSESS, 'POST', $post($LS, $D2, array('O' => array(array('2026-12-02', 'SHIFT', 'M'))), array('state' => array('O' => str_repeat('a', 32)))) + array('action' => 'save', 'csrf_token' => $TOKEN));
t('1k Limit saving an employee outside its list: refused (no access), nothing saved', ($r['code'] ?? '') === 'invalid' && stripos(json_encode($r['errors'] ?? array()), 'do not have access') !== false && $days() === 2, $r);

/* ================================================================ 2. save, update, weekly off, no change */
$a0 = $audit();
$r = $api($GSESS, 'POST', $post($GS, $D1, array('A' => array(array('2026-12-02', 'SHIFT', 'M')))) + array('action' => 'save', 'csrf_token' => $TOKEN));
$x = $day('A', '2026-12-02');
t('2a endpoint save (Global): 200, one day inserted', ($r['ok'] ?? false) === true && $r['data']['inserted'] === 1 && $days() === 3, $r);
t('2b the row: SHIFT SAS-M, department A, payroll month Dec, the configuration and group in effect, MANUAL, version 1, saved by the session user', $x && $x['day_kind'] === 'SHIFT' && (int)$x['shift_id'] === $S['M']
   && (int)$x['dept_id'] === $D1 && $x['payroll_month'] === $REF && (int)$x['group_id'] === $G1 && (int)$x['cfg_id'] === (int)one("SELECT id FROM att_staff_schedule_cfg WHERE staff_pk = {$E['A']}") && $x['source'] === 'MANUAL'
   && (int)$x['row_version'] === 1 && $x['created_by'] === 'shift-test-global' && (int)$x['is_holiday'] === 0, $x);
$u = rowsOf("SELECT * FROM att_shift_schedule_publish WHERE dept_id = $D1 AND payroll_month = '$REF'");
t('2c the department / month unit was created as DRAFT (version 0)', count($u) === 1 && $u[0]['status'] === 'DRAFT' && (int)$u[0]['published_version'] === 0 && $r['data']['unit']['status'] === 'DRAFT');
$h = rowsOf("SELECT * FROM att_shift_audit_log WHERE id > $a0 ORDER BY id");
t('2d history: SCHED_UNIT CREATE + SCHED SAVE (staff, after = the new day with its row id), same batch, page and user', count($h) === 2 && $h[0]['entity'] === 'SCHED_UNIT' && $h[0]['action'] === 'CREATE'
   && $h[1]['entity'] === 'SCHED' && $h[1]['action'] === 'SAVE' && (int)$h[1]['staff_pk'] === $E['A'] && $h[0]['batch_id'] === $h[1]['batch_id'] && $h[1]['page'] === 'att_shift_allocation.php' && $h[1]['changed_by'] === 'shift-test-global'
   && (json_decode($h[1]['after_json'], true)[0]['day_id'] ?? 0) == $x['id'] && (json_decode($h[1]['after_json'], true)[0]['value']['version'] ?? 0) === 1
   && ($hb0 = json_decode($h[1]['before_json'], true)) && array_key_exists('value', $hb0[0]) && $hb0[0]['value'] === null, $h);
t('2e log_tb: one Save Successful line', (int)one("SELECT COUNT(*) FROM log_tb WHERE id > $maxLog AND log_page = 'att_shift_allocation.php' AND log_operation = 'Save' AND log_status = 'Successful'") === 1);
$tokOld = $state($GS, $D1, 'A');
$r = $save($GS, $D1, array('A' => array(array('2026-12-02', 'SHIFT', 'E'))));
$x2 = $day('A', '2026-12-02');
t('2f update the same date (SAS-E): same row, version 2, updated_by set', $r['ok'] && $r['r']['updated'] === 1 && $x2['id'] === $x['id'] && (int)$x2['shift_id'] === $S['E'] && (int)$x2['row_version'] === 2 && $x2['updated_by'] === 'shift-test-lib', $r);
$hb = json_decode(one("SELECT before_json FROM att_shift_audit_log WHERE entity = 'SCHED' ORDER BY id DESC LIMIT 1"), true);
t('2g history of the update: before = SAS-M version 1', ($hb[0]['value']['shift_id'] ?? 0) === $S['M'] && ($hb[0]['value']['version'] ?? 0) === 1, $hb);
$r = $save($GS, $D1, array('A' => array(array('2026-12-09', 'WEEKLY_OFF', null))));
t('2h weekly off saved (no shift)', $r['ok'] && $day('A', '2026-12-09')['day_kind'] === 'WEEKLY_OFF' && $day('A', '2026-12-09')['shift_id'] === null);
$a1 = $audit();
$r = $save($GS, $D1, array('A' => array(array('2026-12-02', 'SHIFT', 'E'), array('2026-12-09', 'WEEKLY_OFF', null))));
t('2i the same values again: no_change, nothing written (no history row)', !$r['ok'] && $r['kind'] === 'no_change' && $audit() === $a1 && (int)$day('A', '2026-12-02')['row_version'] === 2, $r);
$r = $save($GS, $D1, array('A' => array(array('2026-12-03', 'SHIFT', 'M'))), array('state' => array('A' => $tokOld)));
t('2j a request built on an OLD state token: conflict, nothing saved', !$r['ok'] && $r['kind'] === 'conflict' && $day('A', '2026-12-03') === null, $r);

/* ================================================================ 3. all or nothing */
$n0 = $days(); $a2 = $audit();
$r = $save($GS, $D1, array('A' => array(array('2026-12-10', 'SHIFT', 'M'), array('2026-12-26', 'SHIFT', 'M')), 'B' => array(array('2026-12-10', 'SHIFT', 'M'))));
t('3a one cell outside the period (A 26 December) refuses the WHOLE request: no row for A 10th nor B 10th, no history', !$r['ok'] && $r['kind'] === 'invalid' && $errHas($r, 'A', '2026-12-26', 'outside the employee\'s payroll period')
   && $days() === $n0 && $audit() === $a2 && count($r['errors']) === 1, $r);

/* ================================================================ 4. validation */
$v = function ($k, $d, $kind, $shift, $text, $dept = null, $scope = null) use ($save, $errHas, $GS, $D1) { $r = $save($scope ?? $GS, $dept ?? $D1, array($k => array(array($d, $kind, $shift)))); return !$r['ok'] && $r['kind'] === 'invalid' && $errHas($r, $k, $d, $text); };
$n0 = $days();
t('4a a shift of another group (SAS-G2) is refused', $v('A', '2026-12-10', 'SHIFT', 'G2', 'cannot be allocated'));
q("UPDATE att_shift_master SET is_active = 0 WHERE id = {$S['X']}");
t('4b an inactive shift (SAS-X) is refused', $v('A', '2026-12-10', 'SHIFT', 'X', 'cannot be allocated'));
t('4c a shift of department B only (SAS-SC) is refused for A', $v('A', '2026-12-10', 'SHIFT', 'SC', 'cannot be allocated'));
$r = $save($GS, $D1, array('M' => array(array('2026-12-10', 'SHIFT', 'SC'))));
t('4d ... and accepted for M (departments A and B)', $r['ok'] && (int)$day('M', '2026-12-10')['shift_id'] === $S['SC'], $r);
t('4e F is Regular from 11 December: refused', $v('F', '2026-12-11', 'SHIFT', 'M', 'not Rotational'));
t('4f J joined on 15 December: 14 December refused', $v('J', '2026-12-14', 'SHIFT', 'M', 'not employed'));
$r = $save($GS, $D1, array('C' => array(array('2026-12-10', 'SHIFT', 'M'))));
t('4g C (payroll_start 30): refused with the exact message', !$r['ok'] && $r['kind'] === 'invalid' && ($r['errors'][$E['C'] . '|2026-12-10'] ?? '') === 'Payroll period cannot be determined safely. Please contact the administrator.', $r);
t('4h R (Regular, leftover allocation): a shift is refused - clearing only', $v('R', '2026-12-04', 'SHIFT', 'M', 'can only be cleared'));
$r = $save($GS, $D1, array('O' => array(array('2026-12-10', 'SHIFT', 'M'))));
t('4i an employee who is not in the department (O): refused', !$r['ok'] && stripos($r['errors']['employee.' . $E['O']] ?? '', 'not in the department') !== false, $r);
$badCells = array(
    array('date' => '2026-13-01', 'kind' => 'SHIFT', 'shift_id' => $S['M']),                                   // not a date
    array('date' => '2026-12-11', 'kind' => 'LEAVE'),                                                         // unknown kind
    array('date' => '2026-12-12', 'kind' => 'SHIFT'),                                                         // shift missing
    array('date' => '2026-12-14', 'kind' => 'WEEKLY_OFF', 'shift_id' => $S['M']),                             // weekly off with a shift
    array('date' => '2026-12-15', 'kind' => 'SHIFT', 'shift_id' => '1 OR 1=1'),                               // not an id
    array('date' => '2026-12-16', 'kind' => 'SHIFT', 'shift_id' => $S['M'], 'note' => str_repeat('x', 256)),  // note too long
    array('date' => '2026-12-17', 'kind' => 'SHIFT', 'shift_id' => $S['M']),
    array('date' => '2026-12-17', 'kind' => 'SHIFT', 'shift_id' => $S['E']));                                 // the same date twice
$badPost = array('dept_id' => (string)$D1, 'payroll_month' => '2026-12',
    'changes' => json_encode(array('employees' => array(array('staff_pk' => $E['A'], 'state' => $state($GS, $D1, 'A'), 'cells' => $badCells)))));
$r = $save($GS, $D1, array(), array('post' => $badPost));
$ek = array_keys($r['errors']); sort($ek);
t('4j malformed cells (bad date, kind, missing / extra / injected shift, long note, duplicate date) are each refused; nothing saved', !$r['ok'] && $r['kind'] === 'invalid' && count($r['errors']) === 7 && $days() === $n0 + 1, $r['errors']);
foreach (array(array('dept_id' => 'x'), array('payroll_month' => "2026-12' OR 1"), array('changes' => '{"employees":[]}'), array('changes' => 'not json'), array('warnings_ack' => '["drop table"]')) as $i => $bad) {
    $p = $post($GS, $D1, array('A' => array(array('2026-12-10', 'SHIFT', 'M')))); $r = $save($GS, $D1, array(), array('post' => array_merge($p, $bad)));
    t("4k malformed request #$i (" . key($bad) . '): invalid, nothing saved', !$r['ok'] && $r['kind'] === 'invalid' && $days() === $n0 + 1, $r);
}
$r = $save($GS, $D1, array('A' => array(array('2026-12-10', 'SHIFT', 'M'))), array('state' => array('A' => 'abc')));
t('4l a malformed state token: invalid', !$r['ok'] && $r['kind'] === 'invalid');
$r = $save($LS, $D2, array('A' => array(array('2026-12-10', 'SHIFT', 'M'))));
t('4m Limit account, employee in its list but not in department B: refused', !$r['ok'] && $r['kind'] === 'invalid');
$r = $save(cis_salc_scope($db, 'Limit', 'shift-test-sas-noright'), $D2, array('M' => array(array('2026-12-10', 'SHIFT', 'M'))), array('state' => array('M' => str_repeat('b', 32))));
t('4n a Limit scope without department B in its list: denied (server side)', !$r['ok'] && $r['kind'] === 'denied', $r);

/* ================================================================ 5. holidays */
$r = $save($GS, $D1, array('A' => array(array('2026-12-06', 'SHIFT', 'M'))));
t('5a a shift on Sunday 6 (Holiday-Weekly) without confirmation: refused', !$r['ok'] && $errHas($r, 'A', '2026-12-06', 'confirm the allocation'), $r);
$r = $save($GS, $D1, array('A' => array(array('2026-12-06', 'SHIFT', 'M', '', 1))));
t('5b confirmed but without a note: refused', !$r['ok'] && $errHas($r, 'A', '2026-12-06', 'a note is required'), $r);
$r = $save($GS, $D1, array('A' => array(array('2026-12-06', 'SHIFT', 'M', '  Covering   the ward ', 1))));
$x = $day('A', '2026-12-06');
t('5c confirmed with a note: saved as a CALENDAR holiday with the note (white space normalised)', $r['ok'] && (int)$x['is_holiday'] === 1 && $x['holiday_kind'] === 'CALENDAR' && $x['note'] === 'Covering the ward', $x);
$r = $save($GS, $D1, array('A' => array(array('2026-12-13', 'WEEKLY_OFF', null))));
t('5d a weekly off on a holiday needs no note', $r['ok'] && (int)$day('A', '2026-12-13')['is_holiday'] === 1 && $day('A', '2026-12-13')['note'] === '');
$r = $save($GS, $D1, array('A' => array(array('2026-12-24', 'SHIFT', 'M'))));
t('5e a holiday of another category (24th) is a working day: no confirmation, is_holiday 0', $r['ok'] && (int)$day('A', '2026-12-24')['is_holiday'] === 0, $r);
$r = $save($GS, $D1, array('B' => array(array('2026-12-29', 'SHIFT', 'M'))));
t('5f no calendar row (B 29th): a working day, saved without confirmation', $r['ok'] && (int)$day('B', '2026-12-29')['is_holiday'] === 0, $r);
$r = $save($GS, $D1, array('B' => array(array('2026-12-28', 'SHIFT', 'M'))));
t('5g two calendar rows (28th): refused (correct the calendar first)', !$r['ok'] && $errHas($r, 'B', '2026-12-28', 'more than one entry'), $r);

/* ================================================================ 6. past dates */
$P = '2026-12-12';     // the server date as the library receives it
$r = $save($GS, $D1, array('A' => array(array('2026-12-08', 'SHIFT', 'M'))), array(), $P);
t('6a a date before the server date without a reason: reason_required, nothing saved', !$r['ok'] && $r['kind'] === 'reason_required' && $day('A', '2026-12-08') === null, $r);
$r = $save($GS, $D1, array('A' => array(array('2026-12-08', 'SHIFT', 'M'))), array('reason' => 'Late roster correction'), $P);
t('6b with a reason: saved; the reason is in the history', $r['ok'] && $day('A', '2026-12-08') && one("SELECT reason FROM att_shift_audit_log WHERE entity = 'SCHED' ORDER BY id DESC LIMIT 1") === 'Late roster correction', $r);
$r = $save($GS, $D1, array('A' => array(array('2026-12-08', 'CLEARED', null))), array(), $P);
t('6c clearing a past date also needs the reason', !$r['ok'] && $r['kind'] === 'reason_required' && $day('A', '2026-12-08')['day_kind'] === 'SHIFT', $r);
$r = $save($GS, $D1, array('A' => array(array('2026-12-14', 'SHIFT', 'M'))), array(), $P);
t('6d a date from the server date on needs no reason', $r['ok'], $r);

/* ================================================================ 7. Attendance Lock and Payroll Close */
$n0 = $days(); $a3 = $audit();
cis_plock_set($db, $REF, true, 'SAS test lock', $TAG, '127.0.0.1', 'shift-alloc-save-test');
$r = $api($GSESS, 'POST', $post($GS, $D1, array('A' => array(array('2026-12-15', 'SHIFT', 'M')))) + array('action' => 'save', 'csrf_token' => $TOKEN));
t('7a December locked (existing cis_plock_set): Global save refused, 409 period_locked, nothing saved', ($r['code'] ?? '') === 'period_locked' && stripos($r['message'], 'locked') !== false && $days() === $n0 && $audit() === $a3, $r);
$r = $api($LSESS, 'POST', $post($LS, $D1, array('B' => array(array('2026-12-15', 'SHIFT', 'M')))) + array('action' => 'save', 'csrf_token' => $TOKEN));
t('7b ... and for the Limit account', ($r['code'] ?? '') === 'period_locked', $r);
$r = $save($GS, $D1, array('A' => array(array('2026-12-14', 'CLEARED', null))));
t('7c clearing in a locked period is refused too', !$r['ok'] && $r['kind'] === 'period_locked' && $day('A', '2026-12-14')['day_kind'] === 'SHIFT', $r);
$r = $save($GS, $D1, array('R' => array(array('2026-12-03', 'CLEARED', null))));
t('7d clearing a Regular employee\'s leftover day in a locked period is refused (lock re-checked before commit)', !$r['ok'] && $r['kind'] === 'period_locked' && $day('R', '2026-12-03')['day_kind'] === 'SHIFT' && $audit() === $a3, $r);
cis_plock_set($db, $REF, false, 'SAS test unlock', $TAG, '127.0.0.1', 'shift-alloc-save-test');
$r = $save($GS, $D1, array('A' => array(array('2026-12-15', 'SHIFT', 'M'))));
t('7e unlocked through the existing function: the same save succeeds', $r['ok'], $r);
q("INSERT INTO staff_payroll_log (payroll_type, payroll_month, payroll_complete, generated_by, generated_on, generated_ip, updated_ip, updated_by, del) VALUES ('Salary', '$REF', 1, '$TAG', NOW(), '', '', '', 1)");
$r = $save($GS, $D1, array('A' => array(array('2026-12-16', 'SHIFT', 'M'))));
t('7f Payroll Close (Completed): refused (closed), nothing saved', !$r['ok'] && $r['kind'] === 'period_locked' && stripos($r['message'], 'closed') !== false && $day('A', '2026-12-16') === null, $r);
q("UPDATE staff_payroll_log SET payroll_complete = 0 WHERE generated_by = '$TAG' AND payroll_month = '$REF'");
$r = $save($GS, $D1, array('A' => array(array('2026-12-16', 'SHIFT', 'M'))));
t('7g payroll reopened (as Payroll Close does it): saved', $r['ok'], $r);
t('7h the lock history shows only the existing workflow\'s two changes; Shift Allocation added no lock row', (int)one("SELECT COUNT(*) FROM att_period_lock_log WHERE changed_by = '$TAG'") === 2 && (int)one("SELECT COUNT(*) FROM att_period_lock WHERE lock_month = '$REF'") === 1);

/* ================================================================ 8. ownership */
$r = $save($GS, $D1, array('M' => array(array('2026-12-02', 'SHIFT', 'M'))));
$m0 = $day('M', '2026-12-02');
t('8a department A allocates M on 2 December', $r['ok'] && (int)$m0['dept_id'] === $D1);
$r = $save($GS, $D2, array('M' => array(array('2026-12-02', 'SHIFT', 'E'))));
t('8b department B cannot allocate it (owned by A)', !$r['ok'] && $errHas($r, 'M', '2026-12-02', 'Another department'), $r);
$r = $save($GS, $D2, array('M' => array(array('2026-12-02', 'CLEARED', null))));
t('8c department B cannot clear it either', !$r['ok'] && $errHas($r, 'M', '2026-12-02', 'only that department can clear'), $r);
$r = $save($GS, $D1, array('M' => array(array('2026-12-02', 'CLEARED', null))));
$m1 = $day('M', '2026-12-02');
t('8d department A clears it: the SAME row is kept as CLEARED (no delete), version + 1', $r['ok'] && $r['r']['cleared'] === 1 && $m1['id'] === $m0['id'] && $m1['day_kind'] === 'CLEARED' && $m1['shift_id'] === null && (int)$m1['row_version'] === (int)$m0['row_version'] + 1, $m1);
$r = $save($GS, $D1, array('M' => array(array('2026-12-02', 'CLEARED', null))));
t('8e clearing an already cleared day: no change', !$r['ok'] && $r['kind'] === 'no_change');
$r = $save($GS, $D2, array('M' => array(array('2026-12-02', 'SHIFT', 'E'))));
$m2 = $day('M', '2026-12-02');
t('8f department B claims the cleared day: the same row (no duplicate) now belongs to B', $r['ok'] && $r['r']['claimed'] === 1 && $m2['id'] === $m0['id'] && (int)$m2['dept_id'] === $D2 && (int)$m2['shift_id'] === $S['E']
   && (int)one("SELECT COUNT(*) FROM att_shift_schedule_day WHERE staff_pk = {$E['M']} AND duty_date = '2026-12-02'") === 1, $m2);
$r = $save($GS, $D1, array('M' => array(array('2026-12-02', 'SHIFT', 'M'))));
t('8g now department A cannot allocate it', !$r['ok'] && $errHas($r, 'M', '2026-12-02', 'Another department'), $r);
t('8h department B\'s unit was created by its first save', (int)one("SELECT COUNT(*) FROM att_shift_schedule_publish WHERE dept_id = $D2 AND payroll_month = '$REF' AND status = 'DRAFT'") === 1);

/* ================================================================ 9. stale days */
$r = $save($GS, $D1, array('R' => array(array('2026-12-03', 'CLEARED', null))));
t('9a a Regular employee\'s leftover day (stale_regular) can be cleared by its department', $r['ok'] && $day('R', '2026-12-03')['day_kind'] === 'CLEARED', $r);
$r = $save($GS, $D1, array('R' => array(array('2026-12-04', 'CLEARED', null))));
t('9b ... but only the days it has (nothing to clear on the 4th)', !$r['ok']);
$r = $save($GS, $D1, array('F' => array(array('2026-12-12', 'CLEARED', null))));
t('9c a stale day of a listed employee (F, Regular from 11 December) can be cleared', $r['ok'] && $day('F', '2026-12-12')['day_kind'] === 'CLEARED', $r);
q("UPDATE att_shift_master SET is_active = 1 WHERE id = {$S['X']}");
$r = $save($GS, $D1, array('A' => array(array('2026-12-04', 'SHIFT', 'X'))));
q("UPDATE att_shift_master SET is_active = 0 WHERE id = {$S['X']}");
$st = function () use ($grid, $GS, $D1, $E) { foreach ($grid($GS, $D1)['rows'] as $rr) if ($rr['staff_pk'] === $E['A']) return $rr['cells']['2026-12-04']['stale']; return null; };
t('9d fixture: A 4 December saved with SAS-X, then SAS-X deactivated -> the day is stale (shift_inactive)', $r['ok'] && in_array('shift_inactive', $st(), true));
$r = $save($GS, $D1, array('A' => array(array('2026-12-04', 'SHIFT', 'X'))));
t('9e re-saving the stale value is refused (SAS-X is no longer allowed)', !$r['ok'] && $errHas($r, 'A', '2026-12-04', 'cannot be allocated'));
$r = $save($GS, $D1, array('A' => array(array('2026-12-04', 'SHIFT', 'M'))));
t('9f saving a valid shift on the stale day fixes it (not stale any more)', $r['ok'] && $st() === array() && (int)$day('A', '2026-12-04')['shift_id'] === $S['M'], $r);

/* ================================================================ 10. warnings */
$n0 = $days();
$r = $save($GS, $D1, array('A' => array(array('2026-12-17', 'SHIFT', 'N'), array('2026-12-18', 'SHIFT', 'M'))));
$code = 'rest:' . $E['A'] . ':2026-12-17';
t('10a night shift 17th (until 06:00) then 07:00 on the 18th: warning (1 h rest), nothing saved until confirmed', !$r['ok'] && $r['kind'] === 'warnings' && isset($r['errors'][$code]) && stripos($r['errors'][$code], 'less than 8 hours') !== false && $days() === $n0, $r);
$r = $save($GS, $D1, array('A' => array(array('2026-12-17', 'SHIFT', 'N'), array('2026-12-18', 'SHIFT', 'M'))), array('ack' => array($code)));
t('10b confirmed: saved', $r['ok'] && $day('A', '2026-12-18') !== null && in_array($code, $r['r']['warnings_confirmed'], true), $r);
$r = $save($GS, $D1, array('A' => array(array('2026-12-19', 'SHIFT', 'LG'))));
t('10c a 14-hour shift: warning (more than 12 hours)', !$r['ok'] && $r['kind'] === 'warnings' && isset($r['errors']['long:' . $E['A'] . ':2026-12-19']), $r);
$cells7 = array(); foreach (array('2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04', '2026-12-05', '2026-12-07') as $d) $cells7[] = array($d, 'SHIFT', 'M');
$cells7[] = array('2026-12-06', 'SHIFT', 'M', 'Covering', 1);
$r = $save($GS, $D1, array('B' => $cells7));
$rc = 'run:' . $E['B'] . ':2026-12-01';
t('10d seven consecutive shift days (B 1 - 7 December): warning', !$r['ok'] && $r['kind'] === 'warnings' && isset($r['errors'][$rc]) && stripos($r['errors'][$rc], '7 consecutive') !== false, $r);
$r = $save($GS, $D1, array('B' => $cells7, 'A' => array(array('2026-12-19', 'SHIFT', 'LG'))), array('ack' => array($rc)));
t('10e acknowledging ONE warning is not enough when another remains (nothing saved)', !$r['ok'] && $r['kind'] === 'warnings' && count($r['errors']) === 1 && isset($r['errors']['long:' . $E['A'] . ':2026-12-19']) && $day('B', '2026-12-01') === null, $r);
$r = $save($GS, $D1, array('B' => $cells7), array('ack' => array($rc)));
t('10f acknowledged: the seven days are saved', $r['ok'] && (int)one("SELECT COUNT(*) FROM att_shift_schedule_day WHERE staff_pk = {$E['B']} AND duty_date BETWEEN '2026-12-01' AND '2026-12-07'") === 7, $r);

/* ================================================================ 11. concurrency (a second connection) */
$db2 = mysqli_connect($env['DB_HOST'], $env['DB_USER'], $env['DB_PASSWORD'], $env['DB_NAME'], (int)(getenv('DB_PORT') ?: 3306));
t('11 fixture: a second connection to the same test database', $db2 && mysqli_fetch_row(mysqli_query($db2, 'SELECT DATABASE()'))[0] === $env['DB_NAME']);
$tok = $state($GS, $D1, 'A');
mysqli_query($db2, "UPDATE att_shift_schedule_day SET note = 'changed elsewhere', row_version = row_version + 1 WHERE staff_pk = {$E['A']} AND duty_date = '2026-12-14'");
$r = $save($GS, $D1, array('A' => array(array('2026-12-20', 'WEEKLY_OFF', null))), array('state' => array('A' => $tok)));
t('11a another administrator changed one of A\'s days after the grid was loaded: conflict, nothing saved', !$r['ok'] && $r['kind'] === 'conflict' && $day('A', '2026-12-20') === null, $r);
q('SET SESSION innodb_lock_wait_timeout = 2');
mysqli_begin_transaction($db2);
mysqli_query($db2, "SELECT id FROM att_staff_schedule_cfg WHERE staff_pk = {$E['A']} FOR UPDATE");     // e.g. the 4C configuration screen saving A
$n0 = $days(); $a4 = $audit();
$r = $save($GS, $D1, array('A' => array(array('2026-12-20', 'WEEKLY_OFF', null))));
t('11b A\'s configuration is being changed at the same moment (row locked): the save waits, then reports a conflict; nothing saved', !$r['ok'] && $r['kind'] === 'conflict' && $days() === $n0 && $audit() === $a4, $r);
mysqli_rollback($db2);
mysqli_begin_transaction($db2);
mysqli_query($db2, "SELECT id FROM att_period_lock WHERE lock_month = '$REF' FOR UPDATE");                  // cis_plock_set() holds this lock while it locks / unlocks
$r = $save($GS, $D1, array('A' => array(array('2026-12-20', 'WEEKLY_OFF', null))));
t('11c a lock / unlock of the month in progress (its row locked): the save waits and does not pass it', !$r['ok'] && $r['kind'] === 'conflict' && $day('A', '2026-12-20') === null, $r);
mysqli_rollback($db2);
q('SET SESSION innodb_lock_wait_timeout = 50');
$r = $save($GS, $D1, array('A' => array(array('2026-12-20', 'WEEKLY_OFF', null))));
t('11d after the other transactions end: the save succeeds', $r['ok'], $r);
mysqli_close($db2); $db2 = null;

/* ================================================================ 12. published unit */
q("UPDATE att_shift_schedule_publish SET status = 'PUBLISHED', published_version = 1, published_dt = NOW(), published_by = 'shift-test-fixture' WHERE dept_id = $D2 AND payroll_month = '$REF'");   // (publishing is a later part)
$r = $save($GS, $D2, array('M' => array(array('2026-12-05', 'SHIFT', 'E'))));
t('12a a change of a PUBLISHED unit without a reason: reason_required, nothing saved', !$r['ok'] && $r['kind'] === 'reason_required' && $day('M', '2026-12-05') === null, $r);
$r = $save($GS, $D2, array('M' => array(array('2026-12-05', 'SHIFT', 'E'))), array('reason' => 'Swap requested by the ward'));
$u = rowsOf("SELECT * FROM att_shift_schedule_publish WHERE dept_id = $D2 AND payroll_month = '$REF'")[0];
t('12b with a reason: saved; the unit is AMENDED (published version kept, amended by / reason set)', $r['ok'] && $u['status'] === 'AMENDED' && (int)$u['published_version'] === 1 && $u['amended_by'] === 'shift-test-lib' && $u['amend_reason'] === 'Swap requested by the ward', $u);
t('12c history: SCHED_UNIT AMEND (PUBLISHED -> AMENDED)', one("SELECT CONCAT(action, ':', JSON_VALUE(before_json, '$.status'), '>', JSON_VALUE(after_json, '$.status')) FROM att_shift_audit_log WHERE entity = 'SCHED_UNIT' ORDER BY id DESC LIMIT 1") === 'AMEND:PUBLISHED>AMENDED');
$r = $save($GS, $D2, array('M' => array(array('2026-12-07', 'SHIFT', 'E'))));
t('12d the AMENDED unit still requires a reason for every change', !$r['ok'] && $r['kind'] === 'reason_required', $r);
t('12e no version or snapshot row was written (publishing is a later part)', nrows('att_shift_schedule_version') === 0 && nrows('att_shift_schedule_snapshot') === 0);

/* ================================================================ 13. audit */
$hist = rowsOf("SELECT entity, action, staff_pk, before_json, after_json, page, batch_id FROM att_shift_audit_log ORDER BY id");
$bad = array_filter($hist, function ($h) { return !in_array($h['entity'], array('SCHED', 'SCHED_UNIT'), true) || $h['page'] !== 'att_shift_allocation.php' || json_decode($h['after_json'], true) === null; });
t('13a every history row is SCHED / SCHED_UNIT of att_shift_allocation.php with readable after values', $hist && !$bad, array_values($bad));
t('13b one SCHED row per employee per successful save (refused saves wrote none)', (int)one("SELECT COUNT(*) FROM att_shift_audit_log WHERE entity = 'SCHED'") === (int)one("SELECT COUNT(DISTINCT batch_id, staff_pk) FROM att_shift_audit_log WHERE entity = 'SCHED'"));
$clr = rowsOf("SELECT after_json FROM att_shift_audit_log WHERE entity = 'SCHED' AND staff_pk = {$E['M']} AND after_json LIKE '%\"op\":\"clear\"%'");
t('13c the clear of M 2 December is recorded (op clear, the day id)', count($clr) === 1 && (json_decode($clr[0]['after_json'], true)[0]['day_id'] ?? 0) == $m0['id']);
t('13d log_tb has Successful and Unsuccessful Save lines of the endpoint', (int)one("SELECT COUNT(*) FROM log_tb WHERE id > $maxLog AND log_page = 'att_shift_allocation.php' AND log_operation = 'Save' AND log_status = 'Successful'") >= 1
   && (int)one("SELECT COUNT(*) FROM log_tb WHERE id > $maxLog AND log_page = 'att_shift_allocation.php' AND log_operation = 'Save' AND log_status = 'Unsuccessful'") >= 1);

/* ================================================================ 14. static checks */
$strip = function ($f) use ($root) { return preg_replace('#//[^\n]*#', '', preg_replace('#/\*.*?\*/#s', '', (string)file_get_contents("$root/$f"))); };    // code without comments
$lib = $strip('att_shift_alloc_save_lib.php'); $ep = $strip('att_shift_allocation_more.php'); $rl = $strip('att_shift_alloc_lib.php');
t('14a save side: no DELETE statement at all; nothing writes versions / snapshots; no lock table is written', !preg_match('/\bDELETE\b/', $lib) && strpos($lib, 'att_shift_schedule_version') === false && strpos($lib, 'att_shift_schedule_snapshot') === false
   && !preg_match('/(INSERT|UPDATE)[^;]*att_period_lock/', $lib) && !preg_match('/(INSERT|UPDATE)[^;]*staff_payroll_log/', $lib));
t('14b save side: one transaction with row locks, the existing lock check, prepared statements only', strpos($lib, 'mysqli_begin_transaction') !== false && strpos($lib, 'mysqli_commit') !== false && strpos($lib, 'mysqli_rollback') !== false
   && substr_count($lib, 'FOR UPDATE') >= 2 && substr_count($lib, 'LOCK IN SHARE MODE') >= 3 && substr_count($lib, 'cis_plock_check(') >= 1 && !preg_match('/cis_(shift_rows|sgrp_exec)\(\$db, "[^"]*\$[a-z]/', $lib));
t('14c endpoint: strict page right, POST only, CSRF before any write, account scope from the session', strpos($ep, "cis_admin_page_allowed(\$PAGE, true)") !== false && strpos($ep, 'cis_plock_csrf_ok()') !== false
   && strpos($ep, "\$method !== 'POST'") !== false && strpos($ep, 'cis_salc_scope_session($db)') !== false && strpos($ep, 'cis_salc_save(') > strpos($ep, 'cis_plock_csrf_ok()'));
t('14e every locking read goes through cis_salc_lock_rows(), which treats a failed result fetch (a lock wait timeout of a prepared statement) as an error, not as "no rows"',
   strpos($lib, '$res === false') !== false && !preg_match('/cis_shift_rows\([^;]*(FOR UPDATE|LOCK IN SHARE MODE)/', $lib) && substr_count($lib, 'cis_salc_lock_rows($db,') >= 7);
t('14d the read side still never writes', !preg_match('/\b(INSERT|UPDATE|DELETE|REPLACE|TRUNCATE|ALTER|DROP)\b/', $rl) && !preg_match('/mysqli_query|begin_transaction|FOR UPDATE|LOCK IN SHARE/i', $rl));

/* ================================================================ 15. clean-up and end state */
$cleanup();
t('15a every test row removed', array_sum(array_map('nrows', array_merge($T10, $TSH))) === 0 && (int)one("SELECT COUNT(*) FROM staff_profile_tb WHERE staff_id LIKE 'SAS-%'") === 0
   && (int)one("SELECT COUNT(*) FROM calendar_tb WHERE created_by = '$TAG'") === 0 && (int)one("SELECT COUNT(*) FROM authentication_tb WHERE created_by = '$TAG'") === 0 && (int)one("SELECT COUNT(*) FROM att_period_lock WHERE created_by = '$TAG'") === 0);
$after = checksums(array_merge($PROTECT, $T10, $TSH));
$diff = array(); foreach ($sum0 as $t => $v) if ($after[$t] !== $v) $diff[] = $t;
t('15b every protected table is exactly as before the test (CHECKSUM TABLE), the shift tables included', $diff === array(), $diff);
t('15c the four immutability triggers are untouched', (int)one("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME LIKE 'trg010%'") === 4);
echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
