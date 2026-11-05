<?PHP
/*
 * Regression test: Monthly Shift Allocation - PUBLICATION (att_shift_alloc_publish_lib.php; actions publish / published of
 * att_shift_allocation_more.php). Database updates 008, 009, 009b and 010 APPLIED, every shift table empty. DISPOSABLE database only.
 *      php regression/payroll/shift_alloc_publish_test.php
 *
 *  1 empty schedule refused   2 first publication of a DRAFT: version 1, frozen snapshot (shift data copied), content hash, unit
 *  PUBLISHED, history; concurrency token; account scope; nothing to republish   3 the database triggers reject every UPDATE / DELETE of
 *  versions and snapshots   4 amendment: the published snapshot stays what is visible until republication; republication = version 2,
 *  version 1 byte-identical   5 blockers: stale configuration, holiday without note, stale_regular, owner left, ambiguous calendar (nothing
 *  published)   6 Attendance Lock and Payroll Close (Global included)   7 a failure inside the transaction leaves no partial version /
 *  snapshot   8 two simultaneous publications: exactly one version   9 endpoint   10 static checks   11 end state   12 frozen employee
 *  identity (011)   13 one display name for grid / snapshot / published schedule; UTC time stamps whatever the session time zone
 * Clean-up: versions and snapshots can never be deleted (that is the point); the test removes them with the documented 010 rollback (with its
 * explicit data-loss confirmation, only after checking that every row of the 010 tables is the test's) and applies 010 again. Prints no
 * personal data.
 *
 * Child mode (section 8): php shift_alloc_publish_test.php child <json> - one cis_salc_publish() in its own process and connection, with PHP's
 * default mysqli error reporting (as the application runs); prints the result as JSON.
 */
$root = dirname(__DIR__, 2);
if (PHP_SAPI === 'cli' && ($argv[1] ?? '') === 'child' && realpath($argv[0]) === realpath(__FILE__)) {
    if (!preg_match('/_test$/', (string)getenv('DB_NAME'))) { fwrite(STDERR, "refusing\n"); exit(2); }
    require_once $root . '/att_shift_alloc_publish_lib.php';
    $a = json_decode($argv[2], true);
    $db = mysqli_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), getenv('DB_NAME'), (int)getenv('DB_PORT'));
    mysqli_set_charset($db, 'utf8mb4');
    mysqli_query($db, 'SET SESSION innodb_lock_wait_timeout = 10');
    while (microtime(true) < $a['start']) usleep(2000);
    try { $r = cis_salc_publish($db, array('restricted' => false, 'ids' => array()), $a['post'], array('user' => 'shift-test-child-' . $a['n'], 'ip' => '127.0.0.1', 'ua' => 'child'), $a['today']);
          echo json_encode(array('ok' => true, 'version_no' => $r['version_no'])); }
    catch (CisShiftError $e) { echo json_encode(array('ok' => false, 'kind' => $e->kind)); }
    catch (Throwable $e) { echo json_encode(array('ok' => false, 'kind' => 'EXCEPTION ' . get_class($e) . ' ' . $e->getMessage())); }
    exit(0);
}

require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
require_once $root . '/att_shift_alloc_publish_lib.php';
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
/* run an SQL file in ONE session ($prefix first), every statement; returns '' or the first error */
function run_sql_file($file, $prefix = '')
{
    global $db;
    $sql = ($prefix !== '' ? $prefix . "\n" : '') . file_get_contents($file);
    if (!mysqli_multi_query($db, $sql)) return mysqli_errno($db) . ' ' . mysqli_error($db);
    do { if ($r = mysqli_store_result($db)) mysqli_free_result($r); } while (mysqli_more_results($db) && mysqli_next_result($db));
    return mysqli_errno($db) ? mysqli_errno($db) . ' ' . mysqli_error($db) : '';
}
$menuOther = function () { return md5(json_encode(rowsOf("SELECT * FROM basic_admin_menu_tb WHERE created_by NOT IN ('migration-008', 'migration-009', 'migration-009b', 'migration-010') ORDER BY id"))); };

$T10 = array('att_shift_schedule_day', 'att_shift_schedule_publish', 'att_shift_schedule_version', 'att_shift_schedule_snapshot');
$TSH = array('att_shift_master', 'att_shift_scope', 'att_shift_group', 'att_shift_group_shift', 'att_shift_pattern', 'att_shift_pattern_day', 'att_staff_schedule_cfg', 'att_shift_audit_log');
$empty0 = cis_salc_installed($db) && array_sum(array_map('nrows', array_merge($T10, $TSH))) === 0;
t('0 fixture: 010 applied, every shift table empty', $empty0);
if (!$empty0) { echo "\n$pass passed, $fail failed (fixture missing)\n"; exit(1); }
t('0 fixture: December 2026 neither locked nor closed; no December calendar rows yet', (int)one("SELECT COUNT(*) FROM att_period_lock WHERE lock_month = '2026-12-01' AND is_locked = 1") === 0
   && (int)one("SELECT COUNT(*) FROM staff_payroll_log WHERE del = 1 AND payroll_type = 'Salary' AND payroll_month = '2026-12-01'") === 0 && (int)one("SELECT COUNT(*) FROM calendar_tb WHERE academic_date BETWEEN '2026-12-01' AND '2026-12-31'") === 0);
$PROTECT = array('staff_profile_tb', 'staff_designation_tb', 'staff_dept_master', 'edu_setup_tb', 'basic_setup_payroll_tb', 'staff_att_time', 'staff_att_working', 'staff_hroster', 'staff_hroster_config',
    'calendar_tb', 'staff_special_day_override', 'staff_att_override', 'staff_att_override_config', 'att_period_lock', 'att_period_lock_log', 'staff_payroll_log', 'staff_payroll_tb',
    'web_account_setup', 'dept_authentication', 'authentication_tb', 'log_tb');
$sum0 = checksums(array_merge($PROTECT, $TSH)); $menu0 = $menuOther();
$maxLog = (int)one('SELECT COALESCE(MAX(id), 0) FROM log_tb');
$ROLLBACK = $root . '/database_updates/010_shift_allocation_rollback.sql'; $APPLY = $root . '/database_updates/010_shift_allocation.sql';
$RB011 = $root . '/database_updates/011_shift_snapshot_identity_rollback.sql'; $AP011 = $root . '/database_updates/011_shift_snapshot_identity.sql';
t('0 fixture: database update 011 (frozen employee identity) is applied', cis_salc_identity_installed($db));

$FIX = array('staff' => array(), 'dept' => array(), 'pol' => array(), 'acct' => array());
$cleanup = function () use (&$FIX, $TAG, $maxLog, $ROLLBACK, $APPLY, $RB011, $AP011) {
    // the 010 tables: everything in them is the test's (they were empty before; checked) - versions / snapshots go only with the rollbacks
    // (011 first, then 010, each with its own explicit confirmation), after which 010 and 011 are applied again
    $foreign = (int)one("SELECT COUNT(*) FROM att_shift_schedule_version WHERE published_by NOT LIKE 'shift-test%'") + (int)one("SELECT COUNT(*) FROM att_shift_schedule_publish WHERE created_by NOT LIKE 'shift-test%'");
    if ($foreign === 0 && (int)one('SELECT COUNT(*) FROM att_shift_schedule_version') > 0) {
        $e0 = run_sql_file($RB011, "SET @cis_011_drop_identity = 'DROP FROZEN EMPLOYEE IDENTITY';");
        $e1 = run_sql_file($ROLLBACK, "SET @cis_010_drop_data = 'DROP SHIFT ALLOCATION DATA';"); $e2 = run_sql_file($APPLY); $e3 = run_sql_file($AP011);
        if ($e0 !== '' || $e1 !== '' || $e2 !== '' || $e3 !== '') echo "CLEAN-UP: 011 / 010 rollback / apply failed: $e0 | $e1 | $e2 | $e3\n";
    } elseif ($foreign === 0) { q('DELETE FROM att_shift_schedule_day'); q('DELETE FROM att_shift_schedule_publish'); }
    q('DELETE FROM att_staff_schedule_cfg'); q('DELETE FROM att_shift_group_shift'); q('DELETE FROM att_shift_group'); q('DELETE FROM att_shift_scope'); q('DELETE FROM att_shift_master'); q('DELETE FROM att_shift_audit_log');
    if ($FIX['staff']) { $l = implode(',', array_map('intval', $FIX['staff'])); q("DELETE FROM staff_designation_tb WHERE staff_id IN ($l)"); q("DELETE FROM staff_profile_tb WHERE id IN ($l) AND created_by = '$TAG'"); }
    if ($FIX['dept']) q('DELETE FROM staff_dept_master WHERE id IN (' . implode(',', array_map('intval', $FIX['dept'])) . ") AND created_by = '$TAG'");
    if ($FIX['pol']) q('DELETE FROM basic_setup_payroll_tb WHERE id IN (' . implode(',', array_map('intval', $FIX['pol'])) . ") AND created_by = '$TAG'");
    if ($FIX['acct']) { $l = implode(',', array_map('intval', $FIX['acct'])); q("DELETE FROM dept_authentication WHERE user_id IN ($l) AND created_by = '$TAG'"); q("DELETE FROM web_account_setup WHERE id IN ($l)"); }
    q("DELETE FROM calendar_tb WHERE created_by = '$TAG'");
    q("DELETE FROM att_period_lock WHERE created_by = '$TAG'"); q("DELETE FROM att_period_lock_log WHERE changed_by = '$TAG'"); q("DELETE FROM staff_payroll_log WHERE generated_by = '$TAG'");
    q('DELETE FROM log_tb WHERE id > ' . (int)$maxLog . " AND log_username LIKE 'shift-test-%'");
};
$done = false;
register_shutdown_function(function () use ($cleanup, &$done) { if (!$done) $cleanup(); });

/* ---------------------------------------------------------------- fixtures */
$REF = '2026-12-01';
$P26 = (int)one("SELECT id FROM basic_setup_payroll_tb WHERE del = 1 AND payroll_start = '26' AND day_type <> 1 ORDER BY id LIMIT 1");
$CAT = (int)one("SELECT id FROM edu_setup_tb WHERE del = 1 AND category = 'Category' ORDER BY id LIMIT 1");
$pcols = array_column(rowsOf("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'basic_setup_payroll_tb' AND COLUMN_NAME <> 'id' ORDER BY ORDINAL_POSITION"), 'COLUMN_NAME');
$set = array('payroll_type' => "'SPB test policy 1'", 'payroll_start' => "'1'", 'day_type' => '0', 'created_by' => "'$TAG'", 'updated_by' => "'$TAG'");
q('INSERT INTO basic_setup_payroll_tb (`' . implode('`,`', $pcols) . '`) SELECT ' . implode(',', array_map(function ($c) use ($set) { return $set[$c] ?? "`$c`"; }, $pcols)) . " FROM basic_setup_payroll_tb WHERE id = $P26");
$P1 = (int)mysqli_insert_id($db); $FIX['pol'][] = $P1;
$mkDept = function ($name) use ($TAG, &$FIX) { $id = ins('staff_dept_master', array('name' => $name, 's_name' => 'SPB', 'd_order' => '999', 'created_by' => $TAG, 'del' => 1)); $FIX['dept'][] = $id; return $id; };
$D1 = $mkDept('SPB test department A'); $D2 = $mkDept('SPB test department B');
$mkEmp = function ($code, $pol, array $depts) use ($TAG, $CAT, &$FIX) {
    $pk = ins('staff_profile_tb', array('staff_id' => $code, 'staff_name' => 'Publication test', 'staff_initial' => 'T', 'att_category' => (string)$pol, 'job_category' => (string)$CAT, 'joined_date' => '2020-01-01', 'releaving_date' => '0000-00-00', 'created_by' => $TAG, 'del' => 1));
    $FIX['staff'][] = $pk;
    foreach ($depts as $d) ins('staff_designation_tb', array('staff_id' => (string)$pk, 'department' => $d, 'designation' => 1, 'unit_type' => '', 'from_date' => '2020-01-01', 'to_date' => '0000-00-00', 'is_academic' => 0, 'created_by' => $TAG, 'del' => 1));
    return $pk;
};
$E = array('A' => $mkEmp('SPB-A26', $P26, array($D1)), 'B' => $mkEmp('SPB-B01', $P1, array($D1)), 'M' => $mkEmp('SPB-MULTI', $P26, array($D1, $D2)), 'R' => $mkEmp('SPB-REG', $P26, array($D1)));
$mkShift = function ($code, $from, $to, $cross = 0) use ($TAG) { q("INSERT INTO att_shift_master (shift_code, shift_name, shift_type, start_time, end_time, break_minutes, crosses_midnight, work_minutes, display_color, created_dt, created_by)
    VALUES ('$code', 'Publication test $code', 'GENERAL', '$from', '$to', 30, $cross, 450, '#336699', NOW(), '$TAG')"); return (int)one("SELECT id FROM att_shift_master WHERE shift_code = '$code'"); };
$S = array('M' => $mkShift('SPB-M', '07:00:00', '15:00:00'), 'E' => $mkShift('SPB-E', '14:00:00', '22:00:00'), 'N' => $mkShift('SPB-N', '22:00:00', '06:00:00', 1));
q("INSERT INTO att_shift_group (group_code, group_name, created_dt, created_by) VALUES ('SPB-G1', 'Publication test group', NOW(), '$TAG')"); $G1 = (int)one("SELECT id FROM att_shift_group WHERE group_code = 'SPB-G1'");
foreach ($S as $s) q("INSERT INTO att_shift_group_shift (group_id, shift_id, created_dt, created_by) VALUES ($G1, $s, NOW(), '$TAG')");
foreach (array('A', 'B', 'M') as $k) q("INSERT INTO att_staff_schedule_cfg (staff_pk, schedule_type, shift_group_id, effective_from, reason, created_dt, created_by) VALUES ({$E[$k]}, 'ROTATIONAL', $G1, '2026-08-03', 'test', NOW(), '$TAG')");
for ($n = 1; $n <= 31; $n++) { $d = sprintf('2026-12-%02d', $n); $sun = date('N', strtotime($d)) == 7;
    $c = $n === 25 ? array('Holiday-Govt', 'Christmas') : ($sun ? array('Holiday-Weekly', 'Sunday') : array('Working', ''));
    ins('calendar_tb', array('academic_date' => $d, 'academic_year' => '2026-2027', 'academic_events' => $c[0], 'academic_category' => '', 'comments' => $c[1], 'created_by' => $TAG, 'del' => 1)); }
$acct = ins('web_account_setup', array('member_id' => 'shift-test-spb-limit', 'del' => 1)); $FIX['acct'][] = $acct;
ins('dept_authentication', array('dept_id' => 0, 'user_id' => $acct, 'dept_hod' => '', 'dept_staff' => $E['A'] . ',' . $E['B'], 'dept_student' => '', 'dept_pg' => '', 'dept_intern' => '', 'course_id' => '', 'created_by' => $TAG, 'del' => 1));
t('0 fixture: policies, 2 departments, 4 employees, 3 shifts, a group, configurations, December calendar, a Limit account', $P1 && $D1 && $D2 && count(array_filter($E)) === 4 && count(array_filter($S)) === 3 && $acct);

/* ---------------------------------------------------------------- helpers */
$GS = cis_salc_scope($db, 'Global', 'shift-test-global'); $LS = cis_salc_scope($db, 'Limit', 'shift-test-spb-limit');
$ACT = array('user' => 'shift-test-publisher', 'ip' => '127.0.0.1', 'ua' => 'shift-alloc-publish-test');
$state = function ($k, $dept = null) use ($db, $GS, $D1, $REF, $TODAY, $E) { $g = cis_salc_grid($db, $GS, $dept ?? $D1, $REF, array(), $TODAY);
    foreach ($g['rows'] as $r) if ($r['staff_pk'] === $E[$k]) return $r['state']; foreach ($g['stale_regular'] as $r) if ($r['staff_pk'] === $E[$k]) return $r['state']; return null; };
$save = function (array $cells, $reason = '', $dept = null) use ($db, $GS, $D1, $ACT, $TODAY, $E, $S, $state) {
    $emps = array(); foreach ($cells as $k => $list) { $cs = array(); foreach ($list as $c) $cs[] = array('date' => $c[0], 'kind' => $c[1], 'shift_id' => $c[2] ? $S[$c[2]] : null, 'note' => $c[3] ?? '', 'holiday_confirm' => $c[4] ?? 0);
        $emps[] = array('staff_pk' => $E[$k], 'state' => $state($k, $dept), 'cells' => $cs); }
    try { return cis_salc_save($db, $GS, array('dept_id' => (string)($dept ?? $D1), 'payroll_month' => '2026-12', 'reason' => $reason, 'warnings_ack' => '[]', 'changes' => json_encode(array('employees' => $emps))), $ACT, $TODAY); }
    catch (CisShiftError $e) { return array('error' => $e->kind, 'errors' => $e->errors, 'message' => $e->getMessage()); }
};
$unit = function ($dept = null) use ($db, $D1, $REF) { return cis_salc_unit($db, $dept ?? $D1, $REF); };
$publish = function (array $over = array(), $scope = null, $dept = null) use ($db, $GS, $D1, $ACT, $TODAY, $unit) {
    $post = array_merge(array('dept_id' => (string)($dept ?? $D1), 'payroll_month' => '2026-12', 'unit_version' => (string)$unit($dept)['row_version'], 'note' => ''), $over);
    try { return array('ok' => true) + cis_salc_publish($db, $scope ?? $GS, $post, $ACT, $TODAY); } catch (CisShiftError $e) { return array('ok' => false, 'kind' => $e->kind, 'errors' => $e->errors, 'message' => $e->getMessage()); }
};
$fp = function ($vid) { return md5(json_encode(array(rowsOf("SELECT * FROM att_shift_schedule_version WHERE id = " . (int)$vid), rowsOf("SELECT * FROM att_shift_schedule_snapshot WHERE version_id = " . (int)$vid . ' ORDER BY id')))); };
$counts = function () { return nrows('att_shift_schedule_version') . '/' . nrows('att_shift_schedule_snapshot'); };

/* ================================================================ 1. empty */
$r = $publish(array('unit_version' => '0'));
t('1a nothing allocated (no unit): empty, nothing published', !$r['ok'] && $r['kind'] === 'empty' && $counts() === '0/0', $r);
$x = $save(array('A' => array(array('2026-12-01', 'SHIFT', 'M'))));
$x2 = $save(array('A' => array(array('2026-12-01', 'CLEARED', null))));
$r = $publish();
t('1b a unit whose days are all CLEARED: empty, nothing published', isset($x['inserted']) && isset($x2['cleared']) && !$r['ok'] && $r['kind'] === 'empty' && $counts() === '0/0', $r);

/* ================================================================ 2. first publication */
$x = $save(array('A' => array(array('2026-12-01', 'SHIFT', 'M'), array('2026-12-02', 'SHIFT', 'M'), array('2026-12-03', 'SHIFT', 'E'), array('2026-12-06', 'SHIFT', 'N', 'Night cover', 1), array('2026-12-13', 'WEEKLY_OFF', null)),
                  'B' => array(array('2026-12-07', 'SHIFT', 'E'), array('2026-12-08', 'WEEKLY_OFF', null)), 'M' => array(array('2026-12-02', 'SHIFT', 'E'))));
t('2 fixture: the department\'s December schedule saved (A 4 shifts incl. a holiday night shift with its note, a weekly off; B; M) as DRAFT', isset($x['inserted']) && $unit()['status'] === 'DRAFT', $x);
$r = $publish(array('unit_version' => (string)($unit()['row_version'] - 1)));
t('2a an outdated unit version (the schedule changed since it was loaded): conflict, nothing published', !$r['ok'] && $r['kind'] === 'conflict' && $counts() === '0/0', $r);
$r = $publish(array(), $LS);
t('2b a Limit account that does not see every employee of the unit (M): denied', !$r['ok'] && $r['kind'] === 'denied' && $counts() === '0/0', $r);
$a0 = (int)one('SELECT COALESCE(MAX(id), 0) FROM att_shift_audit_log');
$uv0 = $unit()['row_version'];
$r1 = $publish(array('note' => 'December roster'));
$v1 = rowsOf("SELECT * FROM att_shift_schedule_version WHERE id = " . (int)($r1['version_id'] ?? 0))[0] ?? array();
t('2c first publication: version 1, 3 employees, 8 days', $r1['ok'] && $r1['version_no'] === 1 && $r1['staff_count'] === 3 && $r1['day_count'] === 8 && (int)$v1['version_no'] === 1 && $v1['note'] === 'December roster' && $v1['published_by'] === 'shift-test-publisher', $r1);
$snap = rowsOf("SELECT * FROM att_shift_schedule_snapshot WHERE version_id = " . (int)$r1['version_id'] . " ORDER BY staff_pk, duty_date");
$n6 = null; foreach ($snap as $s) if ((int)$s['staff_pk'] === $E['A'] && $s['duty_date'] === '2026-12-06') $n6 = $s;
t('2d the snapshot copies the shift: code, name, type, times, break, cross-midnight, working minutes, colour; the holiday flag and note', $n6 && $n6['shift_code'] === 'SPB-N' && $n6['shift_name'] === 'Publication test SPB-N' && $n6['shift_type'] === 'GENERAL'
   && $n6['start_time'] === '22:00:00' && $n6['end_time'] === '06:00:00' && (int)$n6['break_minutes'] === 30 && (int)$n6['crosses_midnight'] === 1 && (int)$n6['work_minutes'] === 450 && $n6['display_color'] === '#336699'
   && (int)$n6['is_holiday'] === 1 && $n6['note'] === 'Night cover', $n6);
t('2d2 every snapshot row freezes the employee\'s code and display name from the profile at publication time (A: SPB-A26 / "Publication test T")', $n6['employee_code'] === 'SPB-A26' && $n6['employee_name'] === 'Publication test T'
   && count(array_filter($snap, function ($s) { return $s['employee_code'] === '' || $s['employee_name'] === ''; })) === 0 && count(array_unique(array_column($snap, 'employee_code'))) === 3, $n6);
t('2e weekly offs are frozen without a shift; CLEARED days are not in the snapshot (A 1-Dec was cleared, then re-saved: it is in; nothing CLEARED in the unit)', count($snap) === 8
   && count(array_filter($snap, function ($s) { return $s['day_kind'] === 'WEEKLY_OFF' && $s['shift_id'] === null && $s['start_time'] === null; })) === 2);
t('2f content hash = md5 of the canonical snapshot (recomputed from the stored rows)', $v1['content_hash'] === cis_salc_snapshot_hash($D1, $REF, rowsOf('SELECT ' . cis_salc_snapshot_cols() . " FROM att_shift_schedule_snapshot WHERE version_id = " . (int)$r1['version_id'])) && strlen($v1['content_hash']) === 32);
$u = rowsOf("SELECT * FROM att_shift_schedule_publish WHERE dept_id = $D1 AND payroll_month = '$REF'")[0];
t('2g the unit: PUBLISHED, published_version 1, published by / at, row_version + 1', $u['status'] === 'PUBLISHED' && (int)$u['published_version'] === 1 && $u['published_by'] === 'shift-test-publisher' && $u['published_dt'] !== null && (int)$u['row_version'] === $uv0 + 1, $u);
$h = rowsOf("SELECT * FROM att_shift_audit_log WHERE id > $a0");
t('2h history: one SCHED_UNIT PUBLISH row (DRAFT v0 -> PUBLISHED v1, version id, hash, counts, the reason)', count($h) === 1 && $h[0]['entity'] === 'SCHED_UNIT' && $h[0]['action'] === 'PUBLISH' && $h[0]['reason'] === 'December roster'
   && json_decode($h[0]['before_json'], true) === array('status' => 'DRAFT', 'published_version' => 0) && json_decode($h[0]['after_json'], true)['content_hash'] === $v1['content_hash']);
$pub = cis_salc_published($db, $D1, $REF);
t('2i what employees / HODs will see: version 1, its 8 rows, hash verified', $pub['version_no'] === 1 && count($pub['rows']) === 8 && $pub['hash_ok'] === 1 && $pub['status'] === 'PUBLISHED');
$r = $publish();
t('2j publishing again without a change: no_change, no version 2', !$r['ok'] && $r['kind'] === 'no_change' && $counts() === '1/8', $r);
$FP1 = $fp($r1['version_id']);

/* ================================================================ 3. immutability (database triggers) */
$rej = function ($sql) { $r = q('START TRANSACTION'); $ok = mysqli_query($GLOBALS['db'], $sql); $no = mysqli_errno($GLOBALS['db']); q('ROLLBACK'); return $ok === false && $no === 1644; };
$vid = (int)$r1['version_id'];
t('3a UPDATE of the version (note / hash / number) rejected by the trigger', $rej("UPDATE att_shift_schedule_version SET note = 'x' WHERE id = $vid") && $rej("UPDATE att_shift_schedule_version SET content_hash = MD5('x') WHERE id = $vid") && $rej("UPDATE att_shift_schedule_version SET version_no = 9 WHERE id = $vid"));
t('3b DELETE of the version rejected', $rej("DELETE FROM att_shift_schedule_version WHERE id = $vid"));
t('3c UPDATE / DELETE of snapshot rows rejected (one row, all rows, a REPLACE)', $rej("UPDATE att_shift_schedule_snapshot SET shift_code = 'X' WHERE version_id = $vid") && $rej("DELETE FROM att_shift_schedule_snapshot WHERE version_id = $vid LIMIT 1")
   && $rej("DELETE FROM att_shift_schedule_snapshot") && $rej("REPLACE INTO att_shift_schedule_snapshot (version_id, staff_pk, employee_code, employee_name, duty_date, day_kind) SELECT version_id, staff_pk, employee_code, employee_name, duty_date, 'WEEKLY_OFF' FROM att_shift_schedule_snapshot WHERE version_id = $vid AND day_kind = 'WEEKLY_OFF' LIMIT 1"));
t('3d version 1 unchanged after the attempts', $fp($vid) === $FP1);

/* ================================================================ 4. amendment and republication */
$x = $save(array('A' => array(array('2026-12-02', 'SHIFT', 'E'))));
t('4a a change of the PUBLISHED schedule needs a reason (save side)', ($x['error'] ?? '') === 'reason_required');
$x = $save(array('A' => array(array('2026-12-02', 'SHIFT', 'E'))), 'Swap with a colleague');
t('4b with the reason: saved; the unit is AMENDED', isset($x['updated']) && $unit()['status'] === 'AMENDED');
q("UPDATE att_shift_master SET shift_name = 'Renamed early shift' WHERE id = {$S['M']}");                       // a later rename (allowed by the Shift Master)
$pub = cis_salc_published($db, $D1, $REF);
$a2 = null; foreach ($pub['rows'] as $s) if ((int)$s['staff_pk'] === $E['A'] && $s['duty_date'] === '2026-12-02') $a2 = $s;
t('4c while AMENDED, employees / HODs still get version 1: A 2-Dec is still SPB-M with its OLD name, version 1 byte-identical', $pub['version_no'] === 1 && $pub['status'] === 'AMENDED' && $a2['shift_code'] === 'SPB-M'
   && $a2['shift_name'] === 'Publication test SPB-M' && $pub['hash_ok'] === 1 && $fp($vid) === $FP1);
$r = $publish();
t('4d republication without a reason: reason_required, nothing published', !$r['ok'] && $r['kind'] === 'reason_required' && $counts() === '1/8', $r);
$r2 = $publish(array('note' => 'Swap on 2 December'));
$v2 = rowsOf("SELECT * FROM att_shift_schedule_version WHERE id = " . (int)($r2['version_id'] ?? 0))[0] ?? array();
t('4e republication: version 2 (its own snapshot, new hash, the reason); version 1 byte-identical', $r2['ok'] && $r2['version_no'] === 2 && $v2['note'] === 'Swap on 2 December' && $v2['content_hash'] !== $v1['content_hash'] && $fp($vid) === $FP1 && $counts() === '2/16', $r2);
$pub = cis_salc_published($db, $D1, $REF);
$a2 = null; $m1 = null; foreach ($pub['rows'] as $s) { if ((int)$s['staff_pk'] === $E['A'] && $s['duty_date'] === '2026-12-02') $a2 = $s; if ((int)$s['staff_pk'] === $E['A'] && $s['duty_date'] === '2026-12-01') $m1 = $s; }
t('4f now employees / HODs get version 2: A 2-Dec SPB-E; the renamed shift is frozen with its new name in version 2 only', $pub['version_no'] === 2 && $a2['shift_code'] === 'SPB-E' && $m1['shift_name'] === 'Renamed early shift' && $pub['hash_ok'] === 1 && $pub['status'] === 'PUBLISHED');
t('4g every version is kept (2, 1)', array_column(cis_salc_versions($db, $D1, $REF), 'version_no') === array(2, 1) || array_map('intval', array_column(cis_salc_versions($db, $D1, $REF), 'version_no')) === array(2, 1));
$FP2 = $fp($r2['version_id']);

/* ================================================================ 5. blockers (nothing published) */
$blocked = function ($label, $code) use ($publish, $counts, $unit) { $c0 = $counts(); $u0 = $unit(); $r = $publish(array('note' => 'try'));
    $hit = !$r['ok'] && $r['kind'] === 'blocked' && $code !== null && strpos(json_encode($r['errors']), $code) !== false;
    t($label, $hit && $counts() === $c0 && $unit() === $u0, $r); };
$x = $save(array('B' => array(array('2026-12-09', 'SHIFT', 'E'))), 'more cover');               // AMENDED again
t('5 fixture: the schedule changed again (AMENDED)', $unit()['status'] === 'AMENDED');
q("UPDATE att_shift_master SET is_active = 0 WHERE id = {$S['N']}");
$blocked('5a a day whose shift became inactive (stale): blocked, the issue listed, nothing published', 'shift_inactive');
q("UPDATE att_shift_master SET is_active = 1 WHERE id = {$S['N']}");
q("UPDATE calendar_tb SET academic_events = 'Holiday', comments = 'New holiday' WHERE academic_date = '2026-12-01' AND created_by = '$TAG'");
$blocked('5b a shift on a date that became a holiday, without a note: blocked', 'holiday_note_missing');
q("UPDATE calendar_tb SET academic_events = 'Working', comments = '' WHERE academic_date = '2026-12-01' AND created_by = '$TAG'");
q("INSERT INTO att_shift_schedule_day (staff_pk, duty_date, payroll_month, dept_id, cfg_id, group_id, day_kind, shift_id, source, created_dt, created_by) VALUES ({$E['R']}, '2026-12-03', '$REF', $D1, 999999, $G1, 'SHIFT', {$S['M']}, 'MANUAL', NOW(), '$TAG')");
$blocked('5c a Regular employee with an allocation of the department (stale_regular): blocked', 'employee.' . $E['R']);
$x = $save(array('R' => array(array('2026-12-03', 'CLEARED', null))), 'clean up');
q("UPDATE staff_designation_tb SET to_date = '2026-12-01' WHERE staff_id = '{$E['M']}' AND department = $D1");
$blocked('5d the employee left the department that owns the day (owner_dept_left): blocked', 'owner_dept_left');
q("UPDATE staff_designation_tb SET to_date = '0000-00-00' WHERE staff_id = '{$E['M']}' AND department = $D1");
ins('calendar_tb', array('academic_date' => '2026-12-03', 'academic_year' => '2026-2027', 'academic_events' => 'Working', 'academic_category' => '', 'comments' => 'duplicate', 'created_by' => $TAG, 'del' => 1));
$blocked('5e two calendar rows for an allocated date: blocked (calendar must be corrected)', 'more than one entry');
q("DELETE FROM calendar_tb WHERE academic_date = '2026-12-03' AND comments = 'duplicate' AND created_by = '$TAG'");
t('5f versions 1 and 2 untouched by the refusals', $fp($vid) === $FP1 && $fp($r2['version_id']) === $FP2);

/* ================================================================ 6. Attendance Lock and Payroll Close */
cis_plock_set($db, $REF, true, 'SPB test lock', $TAG, '127.0.0.1', 'shift-alloc-publish-test');
$c0 = $counts(); $r = $publish(array('note' => 'locked try'));
t('6a December locked (existing Attendance Lock): refused for Global (period_locked), nothing published', !$r['ok'] && $r['kind'] === 'period_locked' && stripos($r['message'], 'locked') !== false && $counts() === $c0, $r);
cis_plock_set($db, $REF, false, 'SPB test unlock', $TAG, '127.0.0.1', 'shift-alloc-publish-test');
q("INSERT INTO staff_payroll_log (payroll_type, payroll_month, payroll_complete, generated_by, generated_on, generated_ip, updated_ip, updated_by, del) VALUES ('Salary', '$REF', 1, '$TAG', NOW(), '', '', '', 1)");
$r = $publish(array('note' => 'closed try'));
t('6b December closed (Payroll Close): refused (period_locked, closed message), nothing published', !$r['ok'] && $r['kind'] === 'period_locked' && stripos($r['message'], 'closed') !== false && $counts() === $c0, $r);
q("UPDATE staff_payroll_log SET payroll_complete = 0 WHERE generated_by = '$TAG' AND payroll_month = '$REF'");

/* ================================================================ 7. a failure inside the transaction rolls everything back */
$u0 = $unit(); $c0 = $counts(); $a1 = (int)one('SELECT COALESCE(MAX(id), 0) FROM att_shift_audit_log');
q("UPDATE att_shift_master SET shift_code = '' WHERE id = {$S['E']}");          // a snapshot row would break ck_snap_kind AFTER the version row was inserted
$r = $publish(array('note' => 'will fail'));
q("UPDATE att_shift_master SET shift_code = 'SPB-E' WHERE id = {$S['E']}");
t('7a the snapshot insert fails after the version row was written: the whole publication is rolled back (no version 3, no snapshot rows, unit unchanged, no history)', !$r['ok'] && $counts() === $c0 && $unit() === $u0
   && (int)one("SELECT COUNT(*) FROM att_shift_schedule_version WHERE version_no = 3") === 0 && (int)one('SELECT COALESCE(MAX(id), 0) FROM att_shift_audit_log') === $a1, array($r, $counts()));

/* ================================================================ 8. two simultaneous publications */
$child = function (array $arg) use ($env) {
    $envv = array('DB_HOST' => $env['DB_HOST'], 'DB_USER' => $env['DB_USER'], 'DB_PASSWORD' => $env['DB_PASSWORD'], 'DB_NAME' => $env['DB_NAME'], 'DB_PORT' => (string)(getenv('DB_PORT') ?: 3306), 'SystemRoot' => (string)getenv('SystemRoot'), 'PATH' => (string)getenv('PATH'));
    $p = proc_open(array(PHP_BINARY, __FILE__, 'child', json_encode($arg)), array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes, dirname(__FILE__), $envv);
    return array($p, $pipes);
};
$arg = array('today' => $TODAY, 'start' => microtime(true) + 1.0, 'post' => array('dept_id' => (string)$D1, 'payroll_month' => '2026-12', 'unit_version' => (string)$unit()['row_version'], 'note' => 'simultaneous'));
$ps = array(); foreach (array(1, 2) as $n) $ps[] = $child($arg + array('n' => $n));
$out = array(); foreach ($ps as $x) { $out[] = json_decode(stream_get_contents($x[1][1]), true); stream_get_contents($x[1][2]); proc_close($x[0]); }
$kinds = array_map(function ($o) { return !empty($o['ok']) ? 'ok:v' . $o['version_no'] : ($o['kind'] ?? '?'); }, $out); sort($kinds);
echo '   simultaneous publications: ' . implode(' + ', $kinds) . "\n";
t('8a two simultaneous publications of the same unit: exactly one creates version 3, the other is refused (conflict); no duplicate version', $kinds === array('conflict', 'ok:v3') && (int)one('SELECT COUNT(*) FROM att_shift_schedule_version WHERE version_no = 3') === 1
   && $unit()['published_version'] === 3 && $unit()['status'] === 'PUBLISHED', $out);
t('8b version numbers are 1, 2, 3 without gaps; each version has its own snapshot; 1 and 2 byte-identical', array_map('intval', array_column(rowsOf('SELECT version_no FROM att_shift_schedule_version ORDER BY version_no'), 'version_no')) === array(1, 2, 3)
   && $fp($vid) === $FP1 && $fp($r2['version_id']) === $FP2 && cis_salc_published($db, $D1, $REF)['hash_ok'] === 1);

/* ================================================================ 9. endpoint */
$TOKEN = bin2hex(random_bytes(32));
$api = function ($method, array $p) use ($TOKEN) { $o = array('session' => array('empusername_login' => 'shift-test-global', 'empuserauth_login' => 'Global', 'empuserid_login' => '0', 'cis_plock_csrf' => $TOKEN));
    if ($method === 'POST') $o['post'] = $p; else $o['get'] = $p; $j = json_decode(app_run('att_shift_allocation_more.php', $o), true); return is_array($j) ? $j : array('ok' => null); };
$x = $save(array('M' => array(array('2026-12-03', 'SHIFT', 'M'))), 'endpoint test');
$c0 = $counts();
$r = $api('GET', array('action' => 'publish', 'dept_id' => (string)$D1, 'payroll_month' => '2026-12'));
t('9a publish over GET: 405', ($r['code'] ?? '') === 'method');
$r = $api('POST', array('action' => 'publish', 'dept_id' => (string)$D1, 'payroll_month' => '2026-12', 'unit_version' => (string)$unit()['row_version'], 'note' => 'x', 'csrf_token' => 'wrong'));
t('9b publish without the right CSRF token: 403 csrf, nothing published', ($r['code'] ?? '') === 'csrf' && $counts() === $c0);
$r = $api('POST', array('action' => 'publish', 'dept_id' => (string)$D1, 'payroll_month' => '2026-12', 'unit_version' => (string)$unit()['row_version'], 'note' => 'Endpoint publication', 'csrf_token' => $TOKEN));
t('9c publish over POST with CSRF: version 4', ($r['ok'] ?? false) === true && $r['data']['version_no'] === 4, $r);
$r = $api('GET', array('action' => 'published', 'dept_id' => (string)$D1, 'payroll_month' => '2026-12'));
t('9d published (GET): version 4 with its rows, 4 versions listed', ($r['ok'] ?? false) === true && $r['data']['published']['version_no'] === 4 && count($r['data']['versions']) === 4 && $r['data']['published']['hash_ok'] === 1, $r['data']['unit'] ?? $r);
t('9e log_tb: one Publish Successful line and the refused (CSRF) publication as Publish Failed', (int)one("SELECT COUNT(*) FROM log_tb WHERE id > $maxLog AND log_page = 'att_shift_allocation.php' AND log_operation = 'Publish' AND log_status = 'Successful'") === 1
   && (int)one("SELECT COUNT(*) FROM log_tb WHERE id > $maxLog AND log_page = 'att_shift_allocation.php' AND log_operation = 'Publish' AND log_status = 'Failed'") === 1);

/* ================================================================ 10. static checks */
$code = preg_replace('#//[^\n]*#', '', preg_replace('#/\*.*?\*/#s', '', file_get_contents($root . '/att_shift_alloc_publish_lib.php')));
t('10a publication never UPDATEs / DELETEs a version or snapshot (only INSERT); never writes a lock / payroll table', !preg_match('/(UPDATE|DELETE FROM)\s+att_shift_schedule_(version|snapshot)/', $code) && !preg_match('/\bDELETE\b/', $code)
   && !preg_match('/(INSERT|UPDATE)[^;]*(att_period_lock|staff_payroll_log)/', $code));
t('10b one transaction: the unit row locked first, the existing lock check before commit, rollback on any error', strpos($code, 'mysqli_begin_transaction') < strpos($code, 'att_shift_schedule_publish WHERE dept_id = ? AND payroll_month = ? FOR UPDATE')
   && strpos($code, 'cis_plock_check(') < strpos($code, 'mysqli_commit') && strpos($code, 'mysqli_rollback') !== false);
t('10c the four immutability triggers are intact', (int)one("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME LIKE 'trg010%'") === 4);
preg_match('/function cis_salc_published\(.*?\r?\n    }\r?\n/s', file_get_contents($root . '/att_shift_alloc_publish_lib.php'), $pm);
t('10d showing a published version never reads the employee identity live: cis_salc_published() does not touch the staff profile', ($pm[0] ?? '') !== '' && stripos($pm[0], 'staff_profile') === false && stripos($pm[0], 'cis_scfg_staff') === false);

/* ================================================================ 12. frozen employee identity (database update 011) */
$pa = function ($vid, $k) use ($E) { $o = array(); foreach (rowsOf("SELECT employee_code, employee_name FROM att_shift_schedule_snapshot WHERE version_id = " . (int)$vid . " AND staff_pk = " . (int)$E[$k]) as $x) $o[$x['employee_code'] . '|' . $x['employee_name']] = true; return array_keys($o); };
$p4 = cis_salc_published($db, $D1, $REF); $V4 = $p4['version_id']; $FP4 = $fp($V4);
t('12a version 4 holds A\'s identity at its publication: SPB-A26 / Publication test T', $pa($V4, 'A') === array('SPB-A26|Publication test T'));
q("UPDATE staff_profile_tb SET staff_name = 'Renamed person' WHERE id = {$E['A']} AND created_by = '$TAG'");
$p = cis_salc_published($db, $D1, $REF); $ax = array(); foreach ($p['rows'] as $x) if ((int)$x['staff_pk'] === $E['A']) $ax[$x['employee_code'] . '|' . $x['employee_name']] = true;
t('12b the profile NAME changed after publication: the published version still shows the old name, byte-identical, hash verified', array_keys($ax) === array('SPB-A26|Publication test T') && $fp($V4) === $FP4 && $p['hash_ok'] === 1);
q("UPDATE staff_profile_tb SET staff_id = 'SPB-A26X' WHERE id = {$E['A']} AND created_by = '$TAG'");
$p = cis_salc_published($db, $D1, $REF); $ax = array(); foreach ($p['rows'] as $x) if ((int)$x['staff_pk'] === $E['A']) $ax[$x['employee_code'] . '|' . $x['employee_name']] = true;
t('12c the profile CODE changed after publication: the published version still shows the old code, byte-identical, hash verified', array_keys($ax) === array('SPB-A26|Publication test T') && $fp($V4) === $FP4 && $p['hash_ok'] === 1
   && $fp($vid) === $FP1 && $fp($r2['version_id']) === $FP2);
$x = $save(array('A' => array(array('2026-12-04', 'SHIFT', 'M'))), 'Identity test amendment');
$r5 = $publish(array('note' => 'After the profile changes'));
t('12d amendment + republication: version 5 freezes the NEW identity (SPB-A26X / Renamed person T); versions 1, 2 and 4 byte-identical', (isset($x['updated']) || isset($x['inserted']))
   && $r5['ok'] && $pa($r5['version_id'], 'A') === array('SPB-A26X|Renamed person T') && $fp($V4) === $FP4 && $fp($vid) === $FP1 && $fp($r2['version_id']) === $FP2, array($x, $r5));
t('12d2 version 5 is what is shown now; version 4 still answers with the old identity', cis_salc_published($db, $D1, $REF)['version_no'] === 5 && $pa($V4, 'A') === array('SPB-A26|Publication test T'));
$rows5 = rowsOf('SELECT ' . cis_salc_snapshot_cols() . ' FROM att_shift_schedule_snapshot WHERE version_id = ' . (int)$r5['version_id']);
$h5 = one('SELECT content_hash FROM att_shift_schedule_version WHERE id = ' . (int)$r5['version_id']);
$alt = function (array $rows, $k, $v) { $rows[0][$k] = $v; return $rows; };
t('12e the content hash includes the identity: changing only employee_name or only employee_code of one row changes the hash', cis_salc_snapshot_verify($D1, $REF, $rows5, $h5)
   && cis_salc_snapshot_hash($D1, $REF, $alt($rows5, 'employee_name', 'Someone else')) !== $h5 && cis_salc_snapshot_hash($D1, $REF, $alt($rows5, 'employee_code', 'X1')) !== $h5);
t('12f hash verification detects tampering: a changed identity, shift time, note or a missing row fails cis_salc_snapshot_verify()', !cis_salc_snapshot_verify($D1, $REF, $alt($rows5, 'employee_name', 'Someone else'), $h5)
   && !cis_salc_snapshot_verify($D1, $REF, $alt($rows5, 'employee_code', 'X1'), $h5) && !cis_salc_snapshot_verify($D1, $REF, $alt($rows5, 'start_time', '06:59:00'), $h5)
   && !cis_salc_snapshot_verify($D1, $REF, $alt($rows5, 'note', 'edited'), $h5) && !cis_salc_snapshot_verify($D1, $REF, array_slice($rows5, 1), $h5) && !cis_salc_snapshot_verify($D2, $REF, $rows5, $h5));
$v5 = (int)$r5['version_id'];
t('12g the triggers reject changing the frozen identity (UPDATE employee_name / employee_code) and deleting the rows', $rej("UPDATE att_shift_schedule_snapshot SET employee_name = 'x' WHERE version_id = $v5") && $rej("UPDATE att_shift_schedule_snapshot SET employee_code = 'x' WHERE version_id = $v5")
   && $rej("DELETE FROM att_shift_schedule_snapshot WHERE version_id = $v5") && $pa($v5, 'A') === array('SPB-A26X|Renamed person T'));
q("UPDATE staff_profile_tb SET staff_title = '', staff_name = '', staff_initial = '' WHERE id = {$E['B']} AND created_by = '$TAG'");      // no display name at all (title. name initial)
$x = $save(array('B' => array(array('2026-12-10', 'WEEKLY_OFF', null))), 'Identity missing test');
$c0 = $counts(); $u0 = $unit();
$r = $publish(array('note' => 'Should be blocked'));
t('12h an employee without a name in the profile blocks the publication (nothing frozen with an empty identity)', !$r['ok'] && $r['kind'] === 'blocked' && strpos(json_encode($r['errors']), 'no code or no name') !== false && $counts() === $c0 && $unit() === $u0, $r);
q("UPDATE staff_profile_tb SET staff_name = 'Publication test', staff_initial = 'T' WHERE id = {$E['B']} AND created_by = '$TAG'");
$r = $publish(array('note' => 'Name restored'));
t('12i name restored: publication works again (version 6)', $r['ok'] && $r['version_no'] === 6, $r);

/* ================================================================ 13. one display name (grid = snapshot = published) and UTC time stamps */
$dn = array(array('Ms', 'Test Staff 01', 'A', 'Ms. Test Staff 01 A'), array(' Ms ', ' Anna ', ' K ', 'Ms. Anna K'), array('Dr.', 'Ravi', '', 'Dr. Ravi'), array('Mr..', 'X', 'Y', 'Mr. X Y'),
    array('', 'Anna', 'K', 'Anna K'), array('', 'Anna', '', 'Anna'), array('Ms', '', 'K', 'Ms. K'), array('Ms', '', '', 'Ms.'), array('', '', 'K', 'K'), array('', '', '', ''), array('.', ' ', '', ''), array(null, 'Anna', null, 'Anna'));
$bad = array(); foreach ($dn as $c) if (cis_scfg_display_name($c[0], $c[1], $c[2]) !== $c[3]) $bad[] = array($c, cis_scfg_display_name($c[0], $c[1], $c[2]));
t('13a cis_scfg_display_name(): "Title. Name Initial" - one space after the title\'s single full stop, trimmed parts, missing parts left out with their separator', !$bad, $bad);
q("UPDATE staff_profile_tb SET staff_title = 'Ms', staff_name = 'Publication test', staff_initial = 'T' WHERE id = {$E['A']} AND created_by = '$TAG'");
q("UPDATE staff_profile_tb SET staff_title = 'Dr.', staff_name = 'Publication test', staff_initial = '' WHERE id = {$E['B']} AND created_by = '$TAG'");
q("UPDATE staff_profile_tb SET staff_title = '', staff_name = 'Multi', staff_initial = '' WHERE id = {$E['M']} AND created_by = '$TAG'");
$WANT = array('A' => 'Ms. Publication test T', 'B' => 'Dr. Publication test', 'M' => 'Multi');
t('13b cis_scfg_staff() composes the name with that function (title + name + initial; title + name; name only)', cis_scfg_staff($db, $E['A'])['staff_name'] === $WANT['A'] && cis_scfg_staff($db, $E['B'])['staff_name'] === $WANT['B'] && cis_scfg_staff($db, $E['M'])['staff_name'] === $WANT['M']);
// the database session in a different time zone than UTC: what is stored must not depend on it
$tz0 = one('SELECT @@session.time_zone'); q("SET SESSION time_zone = '+05:30'");
$x = $save(array('A' => array(array('2026-12-05', 'SHIFT', 'E')), 'B' => array(array('2026-12-11', 'WEEKLY_OFF', null)), 'M' => array(array('2026-12-03', 'SHIFT', 'E'))), 'Name format test');
$u7a = rowsOf("SELECT amended_dt, updated_dt, TIMESTAMPDIFF(SECOND, amended_dt, UTC_TIMESTAMP()) lag_utc, TIMESTAMPDIFF(SECOND, amended_dt, NOW()) lag_now FROM att_shift_schedule_publish WHERE dept_id = $D1 AND payroll_month = '$REF'")[0];
$d7 = rowsOf("SELECT TIMESTAMPDIFF(SECOND, COALESCE(updated_dt, created_dt), UTC_TIMESTAMP()) lag FROM att_shift_schedule_day WHERE staff_pk = {$E['A']} AND duty_date = '2026-12-05'")[0] ?? array('lag' => 99999);
$r7 = $publish(array('note' => 'Name format'));
$v7 = rowsOf('SELECT published_dt, TIMESTAMPDIFF(SECOND, published_dt, UTC_TIMESTAMP()) lag_utc, TIMESTAMPDIFF(SECOND, published_dt, NOW()) lag_now FROM att_shift_schedule_version WHERE id = ' . (int)($r7['version_id'] ?? 0))[0] ?? array();
$u7 = rowsOf("SELECT published_dt FROM att_shift_schedule_publish WHERE dept_id = $D1 AND payroll_month = '$REF'")[0];
$g7 = cis_salc_grid($db, $GS, $D1, $REF, array(), $TODAY); $p7 = cis_salc_published($db, $D1, $REF);
q("SET SESSION time_zone = '" . esc($tz0) . "'");
$same = array();
foreach ($WANT as $k => $w) {
    $grid = null; foreach ($g7['rows'] as $r) if ($r['staff_pk'] === $E[$k]) $grid = $r['staff_name'];
    $snapN = array_values(array_unique(array_column(rowsOf("SELECT employee_name FROM att_shift_schedule_snapshot WHERE version_id = " . (int)($r7['version_id'] ?? 0) . " AND staff_pk = {$E[$k]}"), 'employee_name')));
    $pubN = array(); foreach ($p7['rows'] as $r) if ((int)$r['staff_pk'] === $E[$k]) $pubN[$r['employee_name']] = true;
    $same[$k] = array($grid, $snapN, array_keys($pubN));
    if (!($grid === $w && $snapN === array($w) && array_keys($pubN) === array($w))) $same[$k][] = 'MISMATCH';
}
t('13c version 7: the grid, the frozen snapshot and the published schedule show the identical name for each employee ("Ms. Publication test T", "Dr. Publication test", "Multi")',
    isset($x['inserted']) || isset($x['updated']) ? ($r7['ok'] && $p7['version_no'] === 7 && !array_filter($same, function ($s) { return in_array('MISMATCH', $s, true); })) : false, array($x, $r7['kind'] ?? '', $same));
t('13d versions 1, 2 and 4 still byte-identical (their identity and time stamps untouched)', $fp($vid) === $FP1 && $fp($r2['version_id']) === $FP2 && $fp($V4) === $FP4);
t('13e with the database session at +05:30: published_dt of the version is UTC (within 2 min of UTC_TIMESTAMP(), 5 h 30 min behind the session\'s NOW())',
    $v7 && abs((int)$v7['lag_utc']) < 120 && abs((int)$v7['lag_now'] - 19800) < 120, $v7);
t('13f the unit\'s published_dt equals the version\'s; amended_dt and the saved day\'s time stamp are UTC as well', $u7['published_dt'] === $v7['published_dt']
    && abs((int)$u7a['lag_utc']) < 120 && abs((int)$u7a['lag_now'] - 19800) < 120 && abs((int)$d7['lag']) < 120, array($u7, $u7a, $d7));
t('13g the session time zone is restored', one('SELECT @@session.time_zone') === $tz0);
$pg = cis_salc_published_visible($db, $GS, $D1, $REF); $pl = cis_salc_published_visible($db, $LS, $D1, $REF);
$who = function ($p) { return array_values(array_unique(array_map('intval', array_column($p['rows'], 'staff_pk')))); };
$inL = array($E['A'], $E['B']); sort($inL);
t('13i what a Limit account may read of the published schedule: only its own employees\' rows (A, B - not M); Global: every row; the version\'s hash check and counts unchanged',
    $pg['rows_limited'] === 0 && in_array($E['M'], $who($pg), true) && count($pg['rows']) === $pg['day_count']
    && $pl['rows_limited'] === 1 && ($w = $who($pl)) && (sort($w) || true) && $w === $inL && $pl['hash_ok'] === 1 && $pl['day_count'] === $pg['day_count'] && $pl['version_no'] === $pg['version_no'], array($who($pg), $who($pl)));
t('13j static: the endpoint\'s published action reads through cis_salc_published_visible() with the account scope', strpos(file_get_contents($root . '/att_shift_allocation_more.php'), "'published' => cis_salc_published_visible(\$db, \$scope, \$dept, \$ref)") !== false);
$code = preg_replace('#//[^\n]*#', '', preg_replace('#/\*.*?\*/#s', '', file_get_contents($root . '/att_shift_alloc_publish_lib.php') . file_get_contents($root . '/att_shift_alloc_save_lib.php')));
t('13h static: the 010 tables are written with UTC_TIMESTAMP() only; NOW() remains only in the shared audit-log row', substr_count($code, 'NOW()') === 1 && strpos($code, "?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)") !== false && substr_count($code, 'UTC_TIMESTAMP()') === 9);

/* ================================================================ 11. clean-up and end state */
$cleanup(); $done = true;
$after = checksums(array_merge($PROTECT, $TSH));
$d = array(); foreach ($sum0 as $tb => $v) if ($after[$tb] !== $v) $d[] = $tb;
t('11a 011 and 010 rolled back WITH their confirmations and applied again: tables, the identity columns, 4 triggers and the menu row are back; the 010 tables are empty', cis_salc_installed($db) && cis_salc_identity_installed($db) && array_sum(array_map('nrows', $T10)) === 0
   && (int)one("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME LIKE 'trg010%'") === 4
   && (int)one("SELECT COUNT(*) FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_allocation.php' AND created_by = 'migration-010'") === 1);
t('11b every protected and shift table exactly as before; the original menu rows unchanged; no rights on the re-created menu row', $d === array() && $menuOther() === $menu0 && array_sum(array_map('nrows', $TSH)) === 0
   && (int)one("SELECT COUNT(*) FROM authentication_tb WHERE menu_id IN (SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_allocation.php')") === 0, $d);
echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
