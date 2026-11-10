<?PHP
/*
 * Regression test: Staff Shift and the Duty Planning of Shift Allocation (att_staff_shift_lib.php, att_staff_shift_more.php,
 * att_shift_allocation_more.php; database updates 008 - 013 must be APPLIED, every shift table empty). DISPOSABLE database only (name must
 * end in _test). Only ROTATIONAL employees and dates can be planned: the test employees are made Rotational by the test (configuration rows
 * without group, as since 013), except a Regular one (view only) and one who changes from Rotational to Regular in the month.
 *      php regression/payroll/staff_shift_test.php
 *
 *  1 installation, static checks (nothing in attendance / payroll / the Individual Calendar reads att_staff_shift_day)   2 department-wise
 *  staff list (designation overlap, relieved staff, search, account scope)   3 the calendar of one employee (unassigned, holiday, Regular
 *  timing, not employed, unsafe period)   4 plan by individual (date range, weekdays): nothing written   5 save with the plan's token, audit
 *  6 existing assignments kept unless replace; replace; clear keeps the row; re-assign reuses it   7 stale token = conflict, nothing saved
 *  8 inactive shift refused; warnings (holiday, not eligible)   9 earlier Shift Allocation days, Attendance Lock / Payroll Close, past dates
 *  and the reason   10 Duty Planning grid (Rotational employees only) and cell changes; other employees untouched   11 the endpoints (access,
 *  method, CSRF; Staff Shift: date range only; Shift Allocation: grid cells only, history page)   12 the Shift Master counts assignments as
 *  use   13 Regular employees: view only, earlier assignments kept   14 protection of existing data and end state
 * Every row the test needs is created by the test (codes SST-*, created_by shift-test) and removed again; existing rows are only read.
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
require_once $root . '/att_staff_shift_lib.php';
mysqli_set_charset($db, 'utf8mb4');
q("SET SESSION sql_mode = ''");
date_default_timezone_set('Asia/Kolkata');
$TODAY = date('Y-m-d');
$TAG = 'shift-test';
$GLOBALS['__CIS_MYSQLI'] = $db;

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
function err(callable $f) { try { $f(); return null; } catch (CisShiftError $e) { return $e; } }

$TSH = array('att_shift_master', 'att_shift_scope', 'att_shift_group', 'att_shift_group_shift', 'att_shift_pattern', 'att_shift_pattern_day', 'att_staff_schedule_cfg', 'att_shift_audit_log',
    'att_shift_schedule_day', 'att_shift_schedule_publish', 'att_shift_schedule_version', 'att_shift_schedule_snapshot', 'att_staff_shift_day');
$installed = cis_sst_installed($db);
t('1 installed: 008 - 010, 012 and 013 applied (cis_sst_installed, cis_scfg_simple_installed), every shift table empty', $installed && cis_scfg_simple_installed($db) && array_sum(array_map('nrows', $TSH)) === 0);
if (!$installed || !cis_scfg_simple_installed($db) || array_sum(array_map('nrows', $TSH)) !== 0) { echo "\n$pass passed, $fail failed (fixture missing: apply 008 - 013 to empty shift tables first)\n"; exit(1); }
t('1 the 012 table: one row per employee and date, shift foreign key, kind check', (int)one("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_shift_day' AND INDEX_NAME = 'uq_ssd_staff_day'") === 2
    && (int)one("SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'fk012_ssd_shift' AND DELETE_RULE = 'RESTRICT'") === 1
    && (int)one("SELECT COUNT(*) FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'ck_ssd_kind'") === 1);
$readers = trim((string)shell_exec('git -C ' . escapeshellarg($root) . ' grep -l -I "att_staff_shift_day" -- "*.php" "*.js" ":!regression" 2>&1'));
$readers = array_values(array_diff(preg_split('/\s+/', $readers, -1, PREG_SPLIT_NO_EMPTY), array('att_staff_shift_lib.php', 'att_staff_shift_cfg_lib.php')));      // + the Shift Configuration panel: count of kept duties
$untracked = trim((string)shell_exec('git -C ' . escapeshellarg($root) . ' ls-files --others --exclude-standard -- "*.php" 2>&1'));
$uReaders = array(); foreach (preg_split('/\s+/', $untracked, -1, PREG_SPLIT_NO_EMPTY) as $f) if (strpos($f, 'regression/') !== 0 && !in_array($f, array('att_staff_shift_lib.php'), true) && strpos((string)@file_get_contents("$root/$f"), 'att_staff_shift_day') !== false) $uReaders[] = $f;
t('1 static: only the Staff Shift library (and the Shift Configuration panel, read only) use att_staff_shift_day - no attendance, payroll, calendar or Shift Master file', !$readers && !$uReaders, array($readers, $uReaders));
$FROZEN = array('staff_attendance.php', 'payroll_attendance_lib.php', 'leave_lock_lib.php', 'individual_calendar.php', 'staff_att_time.php', 'att_shift_alloc_lib.php', 'att_shift_alloc_save_lib.php',
    'att_shift_allocation.php', 'att_shift_allocation_more.php', 'att_shift_master.php', 'att_shift_master_more.php', 'att_shift_lib.php', 'att_staff_shift_cfg_lib.php', 'page_gate.php');
t('1 static: attendance, Individual Calendar, Shift Allocation and Shift Master page files unchanged (git)', trim((string)shell_exec('git -C ' . escapeshellarg($root) . ' status --porcelain -- ' . implode(' ', array_map('escapeshellarg', $FROZEN)))) === '');

$PROTECT = array('staff_profile_tb', 'staff_designation_tb', 'staff_dept_master', 'basic_setup_payroll_tb', 'staff_att_time', 'staff_att_working', 'calendar_tb', 'att_period_lock',
    'staff_payroll_log', 'staff_payroll_tb', 'basic_admin_menu_tb', 'authentication_tb', 'web_account_setup', 'dept_authentication', 'att_leave_request', 'att_permission_request');
$sum0 = checksums(array_merge($PROTECT, $TSH));
$maxLog = (int)one('SELECT COALESCE(MAX(id), 0) FROM log_tb');

/* ---------------------------------------------------------------- clean-up (registered first: runs even after a fatal error) */
$FIX = array('staff' => array(), 'dept' => array());
$cleanup = function () use (&$FIX, $TAG, $maxLog) {
    q("DELETE FROM att_staff_shift_day WHERE created_by = '$TAG'");
    q("DELETE FROM att_shift_schedule_day WHERE created_by = '$TAG'"); q("DELETE FROM att_staff_schedule_cfg WHERE created_by = '$TAG'");
    q("DELETE gs FROM att_shift_group_shift gs JOIN att_shift_group g ON g.id = gs.group_id WHERE g.created_by = '$TAG'"); q("DELETE FROM att_shift_group WHERE created_by = '$TAG'");
    q("DELETE FROM att_shift_scope WHERE created_by = '$TAG'"); q("DELETE FROM att_shift_master WHERE created_by = '$TAG'");
    q("DELETE FROM att_shift_audit_log WHERE changed_by = '$TAG'");
    if ($FIX['staff']) { $l = implode(',', array_map('intval', $FIX['staff'])); q("DELETE FROM staff_designation_tb WHERE staff_id IN ($l)"); q("DELETE FROM staff_profile_tb WHERE id IN ($l) AND created_by = '$TAG'"); }
    q("DELETE FROM staff_att_time WHERE created_by = '$TAG'"); q("DELETE FROM calendar_tb WHERE created_by = '$TAG'");
    if ($FIX['dept']) q('DELETE FROM staff_dept_master WHERE id IN (' . implode(',', array_map('intval', $FIX['dept'])) . ") AND created_by = '$TAG'");
};
register_shutdown_function(function () use ($cleanup) { $cleanup(); });

/* ---------------------------------------------------------------- fixtures */
$P26 = (int)one("SELECT id FROM basic_setup_payroll_tb WHERE del = 1 AND payroll_start = '26' AND day_type <> 1 ORDER BY id LIMIT 1");
$cats = array_map('intval', array_column(rowsOf("SELECT id FROM edu_setup_tb WHERE del = 1 AND category = 'Category' ORDER BY id LIMIT 1"), 'id'));
t('0 fixture: an existing payroll_start 26 policy and a staff category (read only)', $P26 > 0 && count($cats) === 1);
t('0 fixture: September 2026 locked AND closed, October 2026 and January 2027 open (existing rows, read only)', (int)one("SELECT is_locked FROM att_period_lock WHERE lock_month = '2026-09-01'") === 1
   && (int)one("SELECT payroll_complete FROM staff_payroll_log WHERE del = 1 AND payroll_type = 'Salary' AND payroll_month = '2026-09-01'") === 1
   && (int)one("SELECT COUNT(*) FROM att_period_lock WHERE lock_month IN ('2026-10-01', '2027-01-01') AND is_locked = 1") === 0
   && (int)one("SELECT COUNT(*) FROM staff_payroll_log WHERE del = 1 AND payroll_type = 'Salary' AND payroll_month IN ('2026-10-01', '2027-01-01') AND payroll_complete = 1") === 0);
t('0 fixture: no calendar rows in January 2027 yet (the test adds one)', (int)one("SELECT COUNT(*) FROM calendar_tb WHERE academic_date BETWEEN '2027-01-01' AND '2027-01-31'") === 0);
$CAT = $cats[0];
$mkDept = function ($name) use ($TAG, &$FIX) { $id = ins('staff_dept_master', array('name' => $name, 's_name' => 'SST', 'd_order' => '999', 'created_by' => $TAG, 'del' => 1)); $FIX['dept'][] = $id; return $id; };
$D1 = $mkDept('SST test department A'); $D2 = $mkDept('SST test department B');
$OPEN = '0000-00-00';
$mkEmp = function ($code, $pol, $joined, $rel, array $des) use ($TAG, $CAT, &$FIX) {
    $pk = ins('staff_profile_tb', array('staff_id' => $code, 'staff_name' => 'Staff shift test', 'staff_initial' => 'T', 'att_category' => (string)$pol, 'job_category' => (string)$CAT,
        'joined_date' => $joined, 'releaving_date' => $rel, 'created_by' => $TAG, 'del' => 1));
    $FIX['staff'][] = $pk;
    foreach ($des as $d) ins('staff_designation_tb', array('staff_id' => (string)$pk, 'department' => $d[0], 'designation' => 1, 'unit_type' => '', 'from_date' => $d[1], 'to_date' => $d[2], 'is_academic' => 0, 'created_by' => $TAG, 'del' => 1));
    return $pk;
};
$E = array(
    'A' => $mkEmp('SST-A', $P26, '2020-01-01', $OPEN, array(array($D1, '2020-01-01', $OPEN))),
    'B' => $mkEmp('SST-B', $P26, '2020-01-01', $OPEN, array(array($D1, '2020-01-01', $OPEN))),
    'J' => $mkEmp('SST-JOIN', $P26, '2027-01-10', $OPEN, array(array($D1, '2027-01-10', $OPEN))),
    'L' => $mkEmp('SST-REL', $P26, '2020-01-01', '2027-01-05', array(array($D1, '2020-01-01', $OPEN))),
    'R' => $mkEmp('SST-GONE', $P26, '2020-01-01', '2026-06-30', array(array($D1, '2020-01-01', $OPEN))),
    'U' => $mkEmp('SST-UNRES', '', '2020-01-01', $OPEN, array(array($D1, '2020-01-01', $OPEN))),
    'O' => $mkEmp('SST-OTHER', $P26, '2020-01-01', $OPEN, array(array($D2, '2020-01-01', $OPEN))),
    'G' => $mkEmp('SST-REGULAR', $P26, '2020-01-01', $OPEN, array(array($D2, '2020-01-01', $OPEN))),
    'T' => $mkEmp('SST-TOREG', $P26, '2020-01-01', $OPEN, array(array($D2, '2020-01-01', $OPEN))),
);
// Rotational from 2020 (rows without group, as since 013) for every employee except G (Regular: no row); T is Rotational until 15 Jan 2027, Regular from 16 Jan
foreach (array('A', 'B', 'J', 'L', 'R', 'U', 'O', 'T') as $k)
    q("INSERT INTO att_staff_schedule_cfg (staff_pk, schedule_type, effective_from, effective_to, created_dt, created_by) VALUES ({$E[$k]}, 'ROTATIONAL', '2020-01-01', " . ($k === 'T' ? "'2027-01-15'" : 'NULL') . ", NOW(), '$TAG')");
q("INSERT INTO att_staff_schedule_cfg (staff_pk, schedule_type, effective_from, created_dt, created_by) VALUES ({$E['T']}, 'FIXED', '2027-01-16', NOW(), '$TAG')");
$mkShift = function ($code, $from, $to, $work, $cross = 0, $active = 1) use ($TAG) { q("INSERT INTO att_shift_master (shift_code, shift_name, shift_type, start_time, end_time, break_minutes, crosses_midnight, work_minutes, is_active, created_dt, created_by)
    VALUES ('$code', 'Staff shift test $code', '" . ($cross ? 'NIGHT' : 'GENERAL') . "', '$from', '$to', 0, $cross, $work, $active, NOW(), '$TAG')"); return (int)one("SELECT id FROM att_shift_master WHERE shift_code = '$code'"); };
$S = array('G' => $mkShift('SST-G', '09:00:00', '17:00:00', 480), 'N' => $mkShift('SST-N', '20:00:00', '08:00:00', 720, 1), 'X' => $mkShift('SST-X', '10:00:00', '18:00:00', 480, 0, 0),
           'B2' => $mkShift('SST-B2', '07:00:00', '15:00:00', 480));
q("INSERT INTO att_shift_scope (shift_id, scope_type, scope_value, created_dt, created_by) VALUES ({$S['B2']}, 'DEPT', $D2, NOW(), '$TAG')");      // SST-B2: department B only
ins('staff_att_time', array('staff_id' => (string)$E['A'], 'att_group' => 99901, 'from_date' => '2026-01-01', 'to_date' => '2027-12-31', 'days' => 'monday', 'from_time' => '08:30:00', 'to_time' => '16:30:00', 'created_by' => $TAG, 'del' => 1));
ins('calendar_tb', array('academic_date' => '2027-01-14', 'academic_year' => '2026-2027', 'academic_events' => 'Holiday', 'academic_category' => '', 'comments' => 'SST test', 'created_by' => $TAG, 'del' => 1));
t('0 fixture: 2 departments, 9 employees (7 Rotational, 1 Regular, 1 Rotational -> Regular on 16 Jan 2027), 4 shifts (one inactive, one for department B only)', count(array_filter($E)) === 9 && count(array_filter($S)) === 4
    && (int)one("SELECT COUNT(*) FROM att_staff_schedule_cfg WHERE created_by = '$TAG' AND shift_group_id IS NULL") === 9);

$G = array('restricted' => false, 'ids' => array());
$actor = array('user' => $TAG, 'ip' => '127.0.0.1', 'ua' => 'staff-shift-test');
$rowsOfStaff = function ($k) use ($E) { return rowsOf("SELECT duty_date, day_kind, shift_id, row_version, note FROM att_staff_shift_day WHERE staff_pk = {$E[$k]} ORDER BY duty_date"); };
$planOf = function (array $post, $scope = null) use ($db, $G, $TODAY) { return cis_sst_plan($db, $scope ?: $G, cis_sst_parse($post), $TODAY); };
$saveOf = function (array $post, $scope = null) use ($db, $G, $TODAY, $actor, $planOf) { $p = $planOf($post, $scope); return cis_sst_save($db, $scope ?: $G, $post + array('token' => $p['token']), $actor, $TODAY); };
$item = function ($plan, $pk, $d) { foreach ($plan['employees'] as $e) if ($e['staff_pk'] === $pk) foreach ($e['items'] as $x) if ($x['date'] === $d) return $x; return null; };

/* ---------------------------------------------------------------- 2 staff list */
$l = cis_sst_staff($db, $G, $D1, '2027-01-01', '2027-01-31');
$codes = array_column($l, 'staff_code');
t('2 department A, January 2027: A, B, the joiner, the employee relieved on 5 Jan and the unresolved-policy employee; not the one relieved in 2026, not department B', $codes === array('SST-A', 'SST-B', 'SST-JOIN', 'SST-REL', 'SST-UNRES'), $codes);
t('2 a row carries ID, name, designation, department and the Rotational flag', $l[0]['staff_name'] === 'Staff shift test T' && $l[0]['department'] === 'SST test department A' && array_key_exists('designation', $l[0]) && $l[0]['rotational'] === 1);
t('2 search by code or name', array_column(cis_sst_staff($db, $G, $D1, '2027-01-01', '2027-01-31', 'join'), 'staff_code') === array('SST-JOIN'));
$lim = array('restricted' => true, 'ids' => array($E['A']));
t('2 a Limit account sees only its staff', array_column(cis_sst_staff($db, $lim, $D1, '2027-01-01', '2027-01-31'), 'staff_code') === array('SST-A'));
$x = err(function () use ($db, $lim, $D2) { cis_sst_staff($db, $lim, $D2, '2027-01-01', '2027-01-31'); });
t('2 a department without the account\'s staff is denied', $x && $x->kind === 'denied');

/* ---------------------------------------------------------------- 3 calendar */
$c = cis_sst_calendar($db, $G, $E['A'], '2027-01', $TODAY);
$cell = function ($c, $d) { foreach ($c['cells'] as $x) if ($x['date'] === $d) return $x; return null; };
t('3 the calendar month has 31 dates, all unassigned except the holiday', count($c['cells']) === 31 && $c['counts']['UNASSIGNED'] === 30 && $c['counts']['HOLIDAY'] === 1 && $cell($c, '2027-01-14')['status'] === 'HOLIDAY');
t('3 the Regular timing (Att. Time) is shown on its weekday only', $cell($c, '2027-01-04')['regular'] === array('08:30-16:30') && $cell($c, '2027-01-05')['regular'] === array());
t('3 open future dates can be changed', $cell($c, '2027-01-04')['editable'] === 1 && $cell($c, '2027-01-04')['past'] === 0);
$cj = cis_sst_calendar($db, $G, $E['J'], '2027-01', $TODAY);
t('3 before joining: not employed, cannot be changed', $cell($cj, '2027-01-09')['status'] === 'NOT_EMPLOYED' && $cell($cj, '2027-01-09')['editable'] === 0 && $cell($cj, '2027-01-10')['editable'] === 1);
$cu = cis_sst_calendar($db, $G, $E['U'], '2027-01', $TODAY);
t('3 an employee without a usable policy: every date read only (unsafe period)', $cell($cu, '2027-01-04')['editable'] === 0 && in_array('period_unsafe', $cell($cu, '2027-01-04')['reasons'], true));
$x = err(function () use ($db, $lim, $E, $TODAY) { cis_sst_calendar($db, $lim, $E['B'], '2027-01', $TODAY); });
t('3 a Limit account cannot open another employee\'s calendar', $x && $x->kind === 'denied');

/* ---------------------------------------------------------------- 4 / 5 plan and save by individual */
$sum = checksums(array('att_staff_shift_day', 'att_shift_audit_log'));
$rng = array('mode' => 'range', 'staff_ids' => array((string)$E['A'], (string)$E['B']), 'from_date' => '2027-01-04', 'to_date' => '2027-01-10', 'weekdays' => array('1', '2', '3', '4', '5'), 'value' => (string)$S['G']);
$p = $planOf($rng);
t('4 plan: 2 employees x Mon-Fri = 10 changes (weekend not requested), nothing written', $p['counts'] === array('change' => 10, 'same' => 0, 'kept' => 0, 'skipped' => 0) && checksums(array('att_staff_shift_day', 'att_shift_audit_log')) === $sum, $p['counts']);
t('4 plan shows the current value (unassigned) and the new one', $item($p, $E['A'], '2027-01-04')['before'] === null && $item($p, $E['A'], '2027-01-04')['after'] === array('kind' => 'SHIFT', 'shift_id' => $S['G']));
$x = err(function () use ($db, $G, $rng, $actor, $TODAY) { cis_sst_save($db, $G, $rng + array('token' => 'x'), $actor, $TODAY); });
t('5 a save without the plan\'s token is a conflict; nothing saved', $x && $x->kind === 'conflict' && nrows('att_staff_shift_day') === 0);
$r = $saveOf($rng);
t('5 save: 10 inserted', $r['inserted'] === 10 && $r['updated'] === 0 && nrows('att_staff_shift_day') === 10);
t('5 audit: one att_shift_audit_log row per employee (STAFF_SHIFT, before / after, the page)', (int)one("SELECT COUNT(*) FROM att_shift_audit_log WHERE entity = 'STAFF_SHIFT' AND page = 'att_staff_shift.php' AND batch_id = '" . esc($r['batch']) . "'") === 2);
$c = cis_sst_calendar($db, $G, $E['A'], '2027-01', $TODAY);
t('5 the calendar shows the shift (Staff Shift source); counts', $cell($c, '2027-01-04')['status'] === 'SHIFT' && $cell($c, '2027-01-04')['shift_id'] === $S['G'] && $cell($c, '2027-01-04')['source'] === 'STAFF_SHIFT' && $c['counts']['SHIFT'] === 5);

/* ---------------------------------------------------------------- 6 kept / replace / clear */
$wk = array('mode' => 'range', 'staff_ids' => array((string)$E['A'], (string)$E['B']), 'from_date' => '2027-01-04', 'to_date' => '2027-01-10', 'value' => 'OFF');
$p = $planOf($wk);
t('6 without replace: the 10 assigned dates are kept, only the 4 weekend dates change', $p['counts']['kept'] === 10 && $p['counts']['change'] === 4, $p['counts']);
$r = $saveOf($wk);
t('6 saved: 4 week offs inserted; the shifts are unchanged', $r['inserted'] === 4 && (int)one("SELECT COUNT(*) FROM att_staff_shift_day WHERE day_kind = 'SHIFT'") === 10 && (int)one("SELECT COUNT(*) FROM att_staff_shift_day WHERE day_kind = 'WEEKLY_OFF'") === 4);
$bBefore = $rowsOfStaff('B');
$r = $saveOf(array('mode' => 'range', 'staff_ids' => array((string)$E['A']), 'from_date' => '2027-01-05', 'to_date' => '2027-01-05', 'value' => (string)$S['N'], 'replace' => '1'));
$a5 = rowsOf("SELECT day_kind, shift_id, row_version FROM att_staff_shift_day WHERE staff_pk = {$E['A']} AND duty_date = '2027-01-05'")[0];
t('6 replace: the night shift replaces the day shift (update, version 2)', $r['updated'] === 1 && $a5['shift_id'] == $S['N'] && (int)$a5['row_version'] === 2);
t('6 another employee\'s dates are untouched', $rowsOfStaff('B') === $bBefore);
$r = $saveOf(array('mode' => 'range', 'staff_ids' => array((string)$E['A']), 'from_date' => '2027-01-05', 'to_date' => '2027-01-05', 'value' => 'CLEAR', 'replace' => '1'));
$a5 = rowsOf("SELECT day_kind, shift_id, row_version FROM att_staff_shift_day WHERE staff_pk = {$E['A']} AND duty_date = '2027-01-05'");
t('6 remove: the row is kept as CLEARED (never deleted) and the date shows unassigned', $r['cleared'] === 1 && count($a5) === 1 && $a5[0]['day_kind'] === 'CLEARED' && $a5[0]['shift_id'] === null
    && $cell(cis_sst_calendar($db, $G, $E['A'], '2027-01', $TODAY), '2027-01-05')['status'] === 'UNASSIGNED');
$p = $planOf(array('mode' => 'range', 'staff_ids' => array((string)$E['A']), 'from_date' => '2027-01-05', 'to_date' => '2027-01-05', 'value' => 'CLEAR', 'replace' => '1'));
t('6 removing an unassigned date again: already so (nothing to save)', $p['counts']['same'] === 1 && $p['counts']['change'] === 0);
$r = $saveOf(array('mode' => 'range', 'staff_ids' => array((string)$E['A']), 'from_date' => '2027-01-05', 'to_date' => '2027-01-05', 'value' => (string)$S['G']));
t('6 assigning a cleared date reuses the same row (no duplicate)', $r['updated'] === 1 && (int)one("SELECT COUNT(*) FROM att_staff_shift_day WHERE staff_pk = {$E['A']} AND duty_date = '2027-01-05'") === 1);

/* ---------------------------------------------------------------- 7 stale plan */
$req = array('mode' => 'range', 'staff_ids' => array((string)$E['B']), 'from_date' => '2027-01-04', 'to_date' => '2027-01-04', 'value' => (string)$S['N'], 'replace' => '1');
$old = $planOf($req);
$saveOf(array('mode' => 'range', 'staff_ids' => array((string)$E['B']), 'from_date' => '2027-01-04', 'to_date' => '2027-01-04', 'value' => 'OFF', 'replace' => '1'));     // someone else changes it
$sum = checksums(array('att_staff_shift_day'));
$x = err(function () use ($db, $G, $req, $old, $actor, $TODAY) { cis_sst_save($db, $G, $req + array('token' => $old['token']), $actor, $TODAY); });
t('7 a plan made before another change is refused (conflict), nothing saved', $x && $x->kind === 'conflict' && checksums(array('att_staff_shift_day')) === $sum);

/* ---------------------------------------------------------------- 8 shift checks and warnings */
$x = err(function () use ($planOf, $E, $S) { $planOf(array('mode' => 'range', 'staff_ids' => array((string)$E['A']), 'from_date' => '2027-01-11', 'to_date' => '2027-01-11', 'value' => (string)$S['X'])); });
t('8 an inactive shift is refused', $x && $x->kind === 'invalid');
$x = err(function () use ($planOf, $E) { $planOf(array('mode' => 'range', 'staff_ids' => array((string)$E['A']), 'from_date' => '2027-01-11', 'to_date' => '2027-01-11', 'value' => '999999')); });
t('8 an unknown shift is refused', $x && $x->kind === 'invalid');
$x = err(function () use ($planOf, $E, $S) { $planOf(array('mode' => 'range', 'staff_ids' => array((string)$E['A']), 'from_date' => '2027-01-11', 'to_date' => '2027-03-31', 'value' => (string)$S['G'])); });
t('8 more than 62 days at once is refused', $x && $x->kind === 'invalid' && isset($x->errors['to_date']));
$p = $planOf(array('mode' => 'range', 'staff_ids' => array((string)$E['A']), 'from_date' => '2027-01-14', 'to_date' => '2027-01-14', 'value' => (string)$S['B2']));
t('8 warnings: a shift on a holiday, a shift outside its departments (allowed: any active shift)', $item($p, $E['A'], '2027-01-14')['status'] === 'change'
    && in_array('holiday', $item($p, $E['A'], '2027-01-14')['warnings'], true) && in_array('not_eligible', $item($p, $E['A'], '2027-01-14')['warnings'], true));
$p = $planOf(array('mode' => 'range', 'staff_ids' => array((string)$E['J']), 'from_date' => '2027-01-08', 'to_date' => '2027-01-11', 'value' => (string)$S['G']));
t('8 the joiner: dates before joining skipped (not employed), later dates change', $p['counts']['skipped'] === 2 && $p['counts']['change'] === 2 && $item($p, $E['J'], '2027-01-08')['reasons'] === array('not_employed'));

/* ---------------------------------------------------------------- 9 allocation, locks, past dates */
q("INSERT INTO att_shift_group (group_code, group_name, created_dt, created_by) VALUES ('SST-G1', 'Staff shift test group', NOW(), '$TAG')"); $GR = (int)one("SELECT id FROM att_shift_group WHERE group_code = 'SST-G1'");
q("INSERT INTO att_shift_group_shift (group_id, shift_id, created_dt, created_by) VALUES ($GR, {$S['G']}, NOW(), '$TAG')");
q("INSERT INTO att_shift_schedule_day (staff_pk, duty_date, payroll_month, dept_id, cfg_id, group_id, day_kind, shift_id, source, created_dt, created_by) VALUES ({$E['B']}, '2027-01-12', '2027-01-01', $D1, 1, $GR, 'SHIFT', {$S['G']}, 'MANUAL', UTC_TIMESTAMP(), '$TAG')");
$cb = $cell(cis_sst_calendar($db, $G, $E['B'], '2027-01', $TODAY), '2027-01-12');
t('9 an earlier Shift Allocation day (010) is shown (source ALLOCATION), kept as history and cannot be changed', $cb['source'] === 'ALLOCATION' && $cb['status'] === 'SHIFT' && $cb['editable'] === 0 && $cb['reasons'] === array('allocation'));
$p = $planOf(array('mode' => 'range', 'staff_ids' => array((string)$E['B']), 'from_date' => '2027-01-12', 'to_date' => '2027-01-12', 'value' => 'OFF', 'replace' => '1'));
t('9 plan: the allocation day is skipped', $p['counts']['skipped'] === 1 && $item($p, $E['B'], '2027-01-12')['reasons'] === array('allocation'));
$p = $planOf(array('mode' => 'range', 'staff_ids' => array((string)$E['A']), 'from_date' => '2026-09-10', 'to_date' => '2026-09-10', 'value' => (string)$S['G']));
$rz = $item($p, $E['A'], '2026-09-10')['reasons'];
t('9 a date of the locked and closed September period is skipped (Attendance Lock / Payroll Close)', $p['counts']['skipped'] === 1 && (in_array('period_locked', $rz, true) || in_array('period_closed', $rz, true)), $rz);
$past = array('mode' => 'range', 'staff_ids' => array((string)$E['A']), 'from_date' => '2026-10-20', 'to_date' => '2026-10-20', 'value' => (string)$S['G']);
$p = $planOf($past);
t('9 a past date of an open period: will change, with the "past" warning and a reason required', $TODAY > '2026-10-20' ? ($p['counts']['change'] === 1 && $p['needs_reason'] === 1 && in_array('past', $item($p, $E['A'], '2026-10-20')['warnings'], true)) : true);
$x = err(function () use ($db, $G, $past, $p, $actor, $TODAY) { cis_sst_save($db, $G, $past + array('token' => $p['token']), $actor, $TODAY); });
t('9 without a reason the past date is not saved', $TODAY > '2026-10-20' ? ($x && $x->kind === 'reason_required') : true);
$r = cis_sst_save($db, $G, $past + array('token' => $p['token'], 'reason' => 'Duty swap approved by HOD'), $actor, $TODAY);
t('9 with a reason it is saved; the reason is kept on the row and in the history', $r['inserted'] === 1 && one("SELECT note FROM att_staff_shift_day WHERE staff_pk = {$E['A']} AND duty_date = '2026-10-20'") === 'Duty swap approved by HOD'
    && (int)one("SELECT COUNT(*) FROM att_shift_audit_log WHERE batch_id = '" . esc($r['batch']) . "' AND reason = 'Duty swap approved by HOD'") === 1);

/* ---------------------------------------------------------------- 10 department grid and cell changes */
$g = cis_sst_grid($db, $G, $D1, '2027-01', '', $TODAY);
list($gf, $gt) = cis_sst_grid_range($db, '2027-01-01');
t('10 grid: the payroll period of January 2027 as dates, one row per Rotational employee of the department', $g['from'] === $gf && $g['to'] === $gt && count($g['dates']) === count(cis_salc_dates($gf, $gt))
    && array_column($g['rows'], 'staff_code') === array('SST-A', 'SST-B', 'SST-JOIN', 'SST-REL', 'SST-UNRES') && count($g['rows'][0]['cells']) === count($g['dates']), array($g['from'], $g['to']));
$aBefore = $rowsOfStaff('A'); $jBefore = $rowsOfStaff('J');
$cells = array('mode' => 'cells', 'cells' => json_encode(array(array('staff_pk' => $E['B'], 'date' => '2027-01-06', 'value' => 'OFF'), array('staff_pk' => $E['B'], 'date' => '2027-01-07', 'value' => 'CLEAR'),
    array('staff_pk' => $E['B'], 'date' => '2027-01-12', 'value' => (string)$S['N']), array('staff_pk' => $E['B'], 'date' => '2027-01-20', 'value' => (string)$S['N']))));
$p = $planOf($cells);
t('10 cell changes always replace: 3 change, the allocation day is skipped', $p['counts']['change'] === 3 && $p['counts']['skipped'] === 1, $p['counts']);
$r = $saveOf($cells);
t('10 saved exactly the changed cells of that employee', $r['inserted'] === 1 && $r['updated'] === 1 && $r['cleared'] === 1 && $rowsOfStaff('A') === $aBefore && $rowsOfStaff('J') === $jBefore);
$x = err(function () use ($planOf, $E) { $planOf(array('mode' => 'cells', 'cells' => json_encode(array(array('staff_pk' => $E['B'], 'date' => '2027-01-06', 'value' => 'OFF'), array('staff_pk' => $E['B'], 'date' => '2027-01-06', 'value' => 'CLEAR'))))); });
t('10 a date sent twice is refused', $x && $x->kind === 'invalid');
$x = err(function () use ($planOf, $E, $lim) { $planOf(array('mode' => 'cells', 'cells' => json_encode(array(array('staff_pk' => $E['B'], 'date' => '2027-01-06', 'value' => 'OFF')))), $lim); });
t('10 a Limit account cannot change an employee outside its list', $x && $x->kind === 'denied');

/* ---------------------------------------------------------------- 11 endpoint */
$EP = 'att_staff_shift_more.php';
$global = array('empusername_login' => $TAG, 'empuserauth_login' => 'Global', 'empuserid_login' => '0', 'cis_plock_csrf' => str_repeat('a', 64));
$j = json_decode(app_run($EP, array('session' => $global, 'get' => array('action' => 'departments'))), true);
t('11 endpoint: departments for a Global account', is_array($j) && $j['ok'] === true && in_array('SST test department A', array_column($j['data']['departments'], 'name'), true));
$j = json_decode(app_run($EP, array('session' => $global, 'get' => array('action' => 'shifts'))), true);
t('11 endpoint: the active shifts only', is_array($j) && $j['ok'] === true && isset($j['data']['shifts'][$S['G']]) && !isset($j['data']['shifts'][$S['X']]));
$j = json_decode(app_run($EP, array('session' => $global, 'get' => array('action' => 'grid', 'dept_id' => (string)$D1, 'payroll_month' => '2027-01'))), true);
t('11 Staff Shift endpoint: the department grid is no longer offered here (Shift Allocation)', is_array($j) && $j['code'] === 'invalid');
$j = json_decode(app_run($EP, array('session' => $global, 'post' => array('action' => 'plan', 'mode' => 'cells', 'cells' => json_encode(array(array('staff_pk' => $E['A'], 'date' => '2027-01-21', 'value' => 'OFF'))), 'csrf_token' => str_repeat('a', 64)))), true);
t('11 Staff Shift endpoint: grid cell changes are refused (date range only)', is_array($j) && $j['code'] === 'invalid');
$j = json_decode(app_run($EP, array('session' => $global, 'get' => array('action' => 'save'))), true);
t('11 endpoint: a save sent with GET is refused (method)', is_array($j) && $j['code'] === 'method');
$n0 = nrows('att_staff_shift_day');
$j = json_decode(app_run($EP, array('session' => $global, 'post' => array('action' => 'save', 'mode' => 'range', 'csrf_token' => 'wrong'))), true);
t('11 endpoint: a POST with a wrong CSRF token is refused, nothing saved', is_array($j) && $j['code'] === 'csrf' && nrows('att_staff_shift_day') === $n0);
$post = array('action' => 'plan', 'mode' => 'range', 'staff_ids' => array((string)$E['A']), 'from_date' => '2027-01-18', 'to_date' => '2027-01-19', 'value' => (string)$S['G'], 'csrf_token' => str_repeat('a', 64));
$j = json_decode(app_run($EP, array('session' => $global, 'post' => $post)), true);
t('11 endpoint: plan (writes nothing)', is_array($j) && $j['ok'] === true && $j['data']['counts']['change'] === 2 && nrows('att_staff_shift_day') === $n0);
$j = json_decode(app_run($EP, array('session' => $global, 'post' => array('action' => 'save', 'token' => $j['data']['token']) + $post)), true);
t('11 endpoint: save with the plan\'s token', is_array($j) && $j['ok'] === true && nrows('att_staff_shift_day') === $n0 + 2, $j);
$j = json_decode(app_run($EP, array('session' => array('empusername_login' => 'sst-nobody', 'empuserauth_login' => 'Limit', 'empuserid_login' => '0'), 'get' => array('action' => 'departments'))), true);
t('11 endpoint: an account without the page right is denied', is_array($j) && $j['code'] === 'denied');
$j = json_decode(app_run($EP, array('session' => array(), 'get' => array('action' => 'departments'))), true);
t('11 endpoint: no login', is_array($j) && $j['code'] === 'login');
// Shift Allocation (Duty Planning) endpoint
$AP = 'att_shift_allocation_more.php';
$j = json_decode(app_run($AP, array('session' => $global, 'get' => array('action' => 'grid', 'dept_id' => (string)$D1, 'payroll_month' => '2027-01'))), true);
t('11 Shift Allocation endpoint: the Duty Planning grid (5 Rotational employees of department A)', is_array($j) && $j['ok'] === true && count($j['data']['rows']) === 5 && $j['data']['month_label'] === 'January 2027', $j['code'] ?? $j);
$n0 = nrows('att_staff_shift_day');
$cp = array('action' => 'plan', 'mode' => 'cells', 'cells' => json_encode(array(array('staff_pk' => $E['A'], 'date' => '2027-01-21', 'value' => 'OFF'), array('staff_pk' => $E['B'], 'date' => '2027-01-21', 'value' => (string)$S['G']))), 'csrf_token' => str_repeat('a', 64));
$j = json_decode(app_run($AP, array('session' => $global, 'post' => $cp)), true);
t('11 Shift Allocation endpoint: plan of the changed cells (writes nothing)', is_array($j) && $j['ok'] === true && $j['data']['counts']['change'] === 2 && nrows('att_staff_shift_day') === $n0, $j);
$j = json_decode(app_run($AP, array('session' => $global, 'post' => array('action' => 'save', 'token' => $j['data']['token']) + $cp)), true);
t('11 Shift Allocation endpoint: save with the plan\'s token; the history names the Shift Allocation page', is_array($j) && $j['ok'] === true && nrows('att_staff_shift_day') === $n0 + 2
    && (int)one("SELECT COUNT(*) FROM att_shift_audit_log WHERE entity = 'STAFF_SHIFT' AND page = 'att_shift_allocation.php' AND batch_id = '" . esc($j['data']['batch'] ?? '') . "'") === 2, $j);
$j = json_decode(app_run($AP, array('session' => $global, 'post' => array('action' => 'plan', 'mode' => 'range', 'staff_ids' => array((string)$E['A']), 'from_date' => '2027-01-22', 'to_date' => '2027-01-22', 'value' => 'OFF', 'csrf_token' => str_repeat('a', 64)))), true);
t('11 Shift Allocation endpoint: a date-range request is refused (grid cells only)', is_array($j) && $j['code'] === 'invalid');
$j = json_decode(app_run($AP, array('session' => $global, 'post' => array('action' => 'save', 'mode' => 'cells', 'csrf_token' => 'wrong'))), true);
t('11 Shift Allocation endpoint: a wrong CSRF token is refused', is_array($j) && $j['code'] === 'csrf');
$j = json_decode(app_run($AP, array('session' => $global, 'get' => array('action' => 'publish'))), true);
t('11 Shift Allocation endpoint: the earlier publication actions are gone (unknown request)', is_array($j) && $j['code'] === 'invalid');
$j = json_decode(app_run($AP, array('session' => array('empusername_login' => 'sst-nobody', 'empuserauth_login' => 'Limit', 'empuserid_login' => '0'), 'get' => array('action' => 'departments'))), true);
t('11 Shift Allocation endpoint: an account without the page right is denied', is_array($j) && $j['code'] === 'denied');

/* ---------------------------------------------------------------- 12 Shift Master (unchanged: att_shift_lib.php stays as committed) */
t('12 the Shift Master use count is unchanged: Staff Shift assignments are not counted (a shift\'s times can still be edited - open decision)',
    (int)one("SELECT COUNT(*) FROM att_staff_shift_day WHERE shift_id = {$S['N']}") > 0 && cis_shift_usage($db, $S['N']) === 0);
mysqli_query($db, "DELETE FROM att_shift_master WHERE id = {$S['N']}");      // expected to fail (errno 1451)
t('12 a shift used by an assignment cannot be deleted (foreign key RESTRICT)', (int)one("SELECT COUNT(*) FROM att_shift_master WHERE id = {$S['N']}") === 1);

/* ---------------------------------------------------------------- 13 Regular employees: view only, earlier assignments kept */
// an assignment of G saved while it was possible (kept as history) and T's planned duties after its change to Regular
q("INSERT INTO att_staff_shift_day (staff_pk, duty_date, day_kind, shift_id, created_dt, created_by) VALUES ({$E['G']}, '2027-01-18', 'SHIFT', {$S['G']}, UTC_TIMESTAMP(), '$TAG')");
q("INSERT INTO att_staff_shift_day (staff_pk, duty_date, day_kind, shift_id, created_dt, created_by) VALUES ({$E['T']}, '2027-01-20', 'SHIFT', {$S['G']}, UTC_TIMESTAMP(), '$TAG')");
$keep = checksums(array('att_staff_shift_day'));
$l2 = cis_sst_staff($db, $G, $D2, '2027-01-01', '2027-01-31');
$fl = array(); foreach ($l2 as $x) $fl[$x['staff_code']] = $x['rotational'];
t('13 Staff Shift lists every employee with the Rotational flag (the Regular one included)', $fl === array('SST-OTHER' => 1, 'SST-REGULAR' => 0, 'SST-TOREG' => 1), $fl);
t('13 the Duty Planning list leaves the Regular employee out', array_column(cis_sst_staff($db, $G, $D2, '2027-01-01', '2027-01-31', '', true), 'staff_code') === array('SST-OTHER', 'SST-TOREG'));
$cg = cis_sst_calendar($db, $G, $E['G'], '2027-01', $TODAY);
t('13 a Regular employee can be viewed: the kept assignment is shown, every date is read only (not_rotational)', $cell($cg, '2027-01-18')['status'] === 'SHIFT' && $cell($cg, '2027-01-18')['editable'] === 0
    && in_array('not_rotational', $cell($cg, '2027-01-18')['reasons'], true) && $cell($cg, '2027-01-19')['editable'] === 0 && $cg['staff']['rotational'] === 0);
$p = $planOf(array('mode' => 'range', 'staff_ids' => array((string)$E['G']), 'from_date' => '2027-01-18', 'to_date' => '2027-01-19', 'value' => 'CLEAR', 'replace' => '1'));
t('13 a change for a Regular employee is skipped (not_rotational), even a removal', $p['counts']['skipped'] === 2 && $p['counts']['change'] === 0 && $item($p, $E['G'], '2027-01-18')['reasons'] === array('not_rotational'));
$x = err(function () use ($db, $G, $p, $actor, $TODAY, $E) { cis_sst_save($db, $G, array('mode' => 'range', 'staff_ids' => array((string)$E['G']), 'from_date' => '2027-01-18', 'to_date' => '2027-01-19', 'value' => 'CLEAR', 'replace' => '1', 'token' => $p['token']), $actor, $TODAY); });
t('13 saving it changes nothing (no change)', $x && $x->kind === 'no_change' && checksums(array('att_staff_shift_day')) === $keep);
$g2 = cis_sst_grid($db, $G, $D2, '2027-01', '', $TODAY);
$rowT = null; foreach ($g2['rows'] as $rw) if ($rw['staff_code'] === 'SST-TOREG') $rowT = $rw;
$cT = array(); foreach ($rowT['cells'] ?? array() as $x) $cT[$x['date']] = $x;
t('13 Rotational -> Regular in the month: the employee stays in the grid; dates up to 15 Jan editable, from 16 Jan read only (not_rotational) with the kept duty shown',
    array_column($g2['rows'], 'staff_code') === array('SST-OTHER', 'SST-TOREG') && $cT['2027-01-15']['editable'] === 1 && $cT['2027-01-16']['editable'] === 0
    && $cT['2027-01-20']['status'] === 'SHIFT' && $cT['2027-01-20']['reasons'] === array('not_rotational') && $cT['2027-01-15']['rotational'] === 1 && $cT['2027-01-16']['rotational'] === 0);
$cells = array('mode' => 'cells', 'cells' => json_encode(array(array('staff_pk' => $E['T'], 'date' => '2027-01-15', 'value' => 'OFF'), array('staff_pk' => $E['T'], 'date' => '2027-01-20', 'value' => 'CLEAR'))));
$p = $planOf($cells);
t('13 grid cells: the Rotational date changes, the Regular date is skipped', $p['counts']['change'] === 1 && $p['counts']['skipped'] === 1 && $item($p, $E['T'], '2027-01-20')['reasons'] === array('not_rotational'));
$r = $saveOf($cells);
t('13 saved only the Rotational date; the kept duty is unchanged', $r['inserted'] === 1 && one("SELECT day_kind FROM att_staff_shift_day WHERE staff_pk = {$E['T']} AND duty_date = '2027-01-20'") === 'SHIFT'
    && (int)one("SELECT row_version FROM att_staff_shift_day WHERE staff_pk = {$E['T']} AND duty_date = '2027-01-20'") === 1);
$x = err(function () use ($db, $G, $TODAY) { cis_sst_grid($db, $G, 999999, '2027-01', '', $TODAY); });
t('13 an unknown department is refused', $x && $x->kind === 'invalid');

/* ---------------------------------------------------------------- 14 end state */
$cleanup();
$sum1 = checksums(array_merge($PROTECT, $TSH));
$diff = array(); foreach ($sum0 as $k => $v) if ($sum1[$k] !== $v) $diff[] = $k;
t('14 after clean-up every protected and shift table is exactly as before (checksums)', !$diff, $diff);
t('14 every shift table is empty again', array_sum(array_map('nrows', $TSH)) === 0);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
