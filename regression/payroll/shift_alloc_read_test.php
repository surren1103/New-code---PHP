<?PHP
/*
 * Regression test: Monthly Shift Allocation - READ SIDE (att_shift_alloc_lib.php; database updates 008, 009, 009b and 010 must be APPLIED,
 * every shift table empty). DISPOSABLE database only (name must end in _test).
 *      php regression/payroll/shift_alloc_read_test.php
 *
 *  1 account scope (Global, Limit with / without / with invalid dept_staff lists) and departments   2 who is listed (Rotational only;
 *  Regular, other departments and the account scope excluded; filters)   3 each employee's OWN payroll period (start 26, 1; 30 and an
 *  unresolved policy read only with the 4C message; no common period)   4 date eligibility (employment, department, configuration, group)
 *  and allowed shifts   5 Attendance Lock and Payroll Close through the existing functions (lock / unlock with cis_plock_set(), close /
 *  reopen as Payroll Close does it, the existing locked + closed September, Global and Limit alike)   6 holidays: the attendance precedence
 *  (special day > attendance override > holiday roster > calendar with categories), undefined / ambiguous calendar fails closed, and
 *  parity with the attendance engine (getAttendance)   7 ownership across departments (owned, CLEARED and claimable, owner left)
 *  8 stale saved days, publication blockers, Regular employees with allocations   9 Day Wise warning, past dates, state token, unit status
 *  10 read only: no table changes while reading; static checks   11 protection of existing data and end state
 * Every row the test needs is created by the test (codes SAR-*, created_by shift-test) and removed again; existing employees and existing
 * rows are only read. Prints no personal data.
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
require_once $root . '/att_shift_alloc_lib.php';
mysqli_set_charset($db, 'utf8mb4');
q("SET SESSION sql_mode = ''");          // this connection only, as the legacy pages run (fixture rows with zero dates)
date_default_timezone_set('Asia/Kolkata');
$TODAY = date('Y-m-d');
$TAG = 'shift-test';

/* ---------------------------------------------------------------- fixture helpers */
function nrows($t) { return (int)one("SELECT COUNT(*) FROM `$t`"); }
function checksums(array $tabs) { $o = array(); foreach ($tabs as $t) { $r = rowsOf("CHECKSUM TABLE `$t` EXTENDED"); $o[$t] = $r[0]['Checksum'] ?? null; } return $o; }
/* insert one row: given values, every other NOT NULL column without a default gets 0 / '0000-00-00' / '' (the legacy tables' convention) */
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
t('0 fixture: 010 applied (cis_salc_installed), every shift table empty', $installed && $empty0);
if (!$installed || !$empty0) { echo "\n$pass passed, $fail failed (fixture missing: apply 008, 009, 009b and 010 to empty shift tables first)\n"; exit(1); }
t('0 fixture: the four immutability triggers of 010 exist', (int)one("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME LIKE 'trg010%'") === 4);
$gitClean = function ($files) use ($root) { $o = shell_exec('git -C ' . escapeshellarg($root) . ' status --porcelain -- ' . implode(' ', array_map('escapeshellarg', $files))); return trim((string)$o) === ''; };
$FROZEN = array('staff_attendance.php', 'staff_attendance_batch_prefetch.php', 'staff_special_day_override_more.php', 'payroll_period_lib.php', 'payroll_attendance_lib.php', 'leave_lock_lib.php', 'leave_lock.php',
    'payroll_close.php', 'page_gate.php', 'hr_dashboard_lib.php', 'staff_att_time.php', 'staff_att_time_more.php',
    'att_shift_lib.php', 'att_shift_master.php', 'att_shift_master_more.php', 'att_shift_group_lib.php', 'att_shift_group_more.php', 'att_shift_pattern_lib.php', 'att_shift_pattern_more.php',
    'att_staff_shift_cfg_lib.php', 'att_staff_shift_cfg_more.php', 'staff_profile_add.php', 'staff_profile_edit.php', 'staff_profile_edit_more.php',
    'database_updates/008_shift_scheduling.sql', 'database_updates/009_shift_groups.sql', 'database_updates/009b_rotation_patterns_menu.sql');
t('0 fixture: attendance / payroll / lock / access-control files, Phase 3 / 4A / 4B / 4C code and migrations 008-009b are unchanged (git)', $gitClean($FROZEN));

$PROTECT = array('staff_profile_tb', 'staff_designation_tb', 'staff_dept_master', 'edu_setup_tb', 'basic_setup_payroll_tb', 'staff_att_time', 'staff_att_working', 'staff_hroster', 'staff_hroster_config',
    'calendar_tb', 'staff_special_day_override', 'staff_att_override', 'staff_att_override_config', 'att_period_lock', 'att_period_lock_log', 'staff_payroll_log', 'staff_payroll_tb',
    'web_account_setup', 'dept_authentication', 'basic_admin_menu_tb', 'authentication_tb', 'att_leave_request', 'att_permission_request', 'log_tb');
$sum0 = checksums(array_merge($PROTECT, $T10, $TSH));
$maxLog = (int)one('SELECT COALESCE(MAX(id), 0) FROM log_tb');

/* ---------------------------------------------------------------- clean-up (registered first: runs even after a fatal error) */
$FIX = array('staff' => array(), 'dept' => array(), 'pol' => array(), 'acct' => array());
$cleanup = function () use (&$FIX, $TAG) {
    q("DELETE FROM att_shift_schedule_day WHERE created_by = '$TAG'"); q("DELETE FROM att_shift_schedule_publish WHERE created_by = '$TAG'");
    q("DELETE FROM att_staff_schedule_cfg WHERE created_by = '$TAG'"); q("DELETE d FROM att_shift_pattern_day d JOIN att_shift_pattern p ON p.id = d.pattern_id WHERE p.created_by = '$TAG'");
    q("DELETE FROM att_shift_pattern WHERE created_by = '$TAG'"); q("DELETE gs FROM att_shift_group_shift gs JOIN att_shift_group g ON g.id = gs.group_id WHERE g.created_by = '$TAG'");
    q("DELETE FROM att_shift_group WHERE created_by = '$TAG'"); q("DELETE FROM att_shift_scope WHERE created_by = '$TAG'"); q("DELETE FROM att_shift_master WHERE created_by = '$TAG'");
    if ($FIX['staff']) { $l = implode(',', array_map('intval', $FIX['staff'])); q("DELETE FROM staff_designation_tb WHERE staff_id IN ($l)"); q("DELETE FROM staff_profile_tb WHERE id IN ($l) AND created_by = '$TAG'"); }
    q("DELETE FROM staff_att_time WHERE created_by = '$TAG'");
    if ($FIX['dept']) q('DELETE FROM staff_dept_master WHERE id IN (' . implode(',', array_map('intval', $FIX['dept'])) . ") AND created_by = '$TAG'");
    if ($FIX['pol']) q('DELETE FROM basic_setup_payroll_tb WHERE id IN (' . implode(',', array_map('intval', $FIX['pol'])) . ") AND created_by = '$TAG'");
    q("DELETE FROM calendar_tb WHERE created_by = '$TAG'"); q("DELETE FROM staff_special_day_override WHERE created_by = '$TAG'");
    q("DELETE FROM staff_att_override WHERE created_by = '$TAG'"); q("DELETE FROM staff_att_override_config WHERE created_by = '$TAG'");
    q("DELETE FROM staff_hroster WHERE created_by = '$TAG'"); q("DELETE FROM staff_hroster_config WHERE created_by = '$TAG'");
    if ($FIX['acct']) { $l = implode(',', array_map('intval', $FIX['acct'])); q("DELETE FROM dept_authentication WHERE user_id IN ($l) AND created_by = '$TAG'"); q("DELETE FROM web_account_setup WHERE id IN ($l)"); }
    q("DELETE FROM att_period_lock WHERE created_by = '$TAG'"); q("DELETE FROM att_period_lock_log WHERE changed_by = '$TAG'"); q("DELETE FROM staff_payroll_log WHERE generated_by = '$TAG'");
};
register_shutdown_function(function () use ($cleanup) { $cleanup(); });

/* ---------------------------------------------------------------- fixtures */
$REF = '2026-12-01';                                   // the payroll month under test (calendar rows of December are test fixtures)
$P26 = (int)one("SELECT id FROM basic_setup_payroll_tb WHERE del = 1 AND payroll_start = '26' AND day_type <> 1 ORDER BY id LIMIT 1");
$PDW = (int)one("SELECT id FROM basic_setup_payroll_tb WHERE del = 1 AND payroll_start = '26' AND day_type = 1 ORDER BY id LIMIT 1");
$cats = array_map('intval', array_column(rowsOf("SELECT id FROM edu_setup_tb WHERE del = 1 AND category = 'Category' ORDER BY id LIMIT 2"), 'id'));
t('0 fixture: an existing payroll_start 26 policy, an existing Day Wise policy and two staff categories (read only)', $P26 > 0 && $PDW > 0 && count($cats) === 2, array($P26, $PDW, $cats));
list($CAT1, $CAT2) = $cats;
t('0 fixture: no payroll month of the test is locked or closed yet (Dec 2026, Jan 2027)', (int)one("SELECT COUNT(*) FROM att_period_lock WHERE lock_month IN ('2026-12-01', '2027-01-01') AND is_locked = 1") === 0
   && (int)one("SELECT COUNT(*) FROM staff_payroll_log WHERE del = 1 AND payroll_type = 'Salary' AND payroll_month IN ('2026-12-01', '2027-01-01')") === 0);
t('0 fixture: September 2026 is locked AND closed, October 2026 is open (existing rows, read only)', (int)one("SELECT is_locked FROM att_period_lock WHERE lock_month = '2026-09-01'") === 1
   && (int)one("SELECT payroll_complete FROM staff_payroll_log WHERE del = 1 AND payroll_type = 'Salary' AND payroll_month = '2026-09-01'") === 1
   && (int)one("SELECT COUNT(*) FROM att_period_lock WHERE lock_month = '2026-10-01' AND is_locked = 1") === 0 && (int)one("SELECT COUNT(*) FROM staff_payroll_log WHERE del = 1 AND payroll_type = 'Salary' AND payroll_month = '2026-10-01' AND payroll_complete = 1") === 0);
t('0 fixture: the calendar has no December 2026 rows yet (the test adds them)', (int)one("SELECT COUNT(*) FROM calendar_tb WHERE academic_date BETWEEN '2026-12-01' AND '2026-12-31'") === 0);

// temporary test-only policies (payroll_start 1 and 30), copied from the payroll_start 26 policy; only name, start and author differ
$pcols = array_column(rowsOf("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'basic_setup_payroll_tb' AND COLUMN_NAME <> 'id' ORDER BY ORDINAL_POSITION"), 'COLUMN_NAME');
$mkPol = function ($start) use ($pcols, $P26, $db, $TAG, &$FIX) {
    $set = array('payroll_type' => "'" . esc("SAR test policy $start") . "'", 'payroll_start' => "'" . (int)$start . "'", 'day_type' => '0', 'created_by' => "'$TAG'", 'updated_by' => "'$TAG'");
    q('INSERT INTO basic_setup_payroll_tb (`' . implode('`,`', $pcols) . '`) SELECT ' . implode(',', array_map(function ($c) use ($set) { return $set[$c] ?? "`$c`"; }, $pcols)) . " FROM basic_setup_payroll_tb WHERE id = $P26");
    $id = (int)mysqli_insert_id($db); $FIX['pol'][] = $id; return $id;
};
$P1 = $mkPol(1); $P30 = $mkPol(30);
// two test departments
$mkDept = function ($name) use ($TAG, &$FIX) { $id = ins('staff_dept_master', array('name' => $name, 's_name' => 'SAR', 'd_order' => '999', 'created_by' => $TAG, 'del' => 1)); $FIX['dept'][] = $id; return $id; };
$D1 = $mkDept('SAR test department A'); $D2 = $mkDept('SAR test department B');
// test employees: code, policy, category, joined, relieved, designations [dept, from, to]
$mkEmp = function ($code, $pol, $cat, $joined, $rel, array $des) use ($TAG, &$FIX) {
    $pk = ins('staff_profile_tb', array('staff_id' => $code, 'staff_name' => 'Allocation test', 'staff_initial' => 'T', 'att_category' => (string)$pol, 'job_category' => (string)$cat,
        'joined_date' => $joined, 'releaving_date' => $rel, 'created_by' => $TAG, 'del' => 1));
    $FIX['staff'][] = $pk;
    foreach ($des as $d) ins('staff_designation_tb', array('staff_id' => (string)$pk, 'department' => $d[0], 'designation' => 1, 'unit_type' => '', 'from_date' => $d[1], 'to_date' => $d[2], 'is_academic' => 0, 'created_by' => $TAG, 'del' => 1));
    return $pk;
};
$OPEN = '0000-00-00';
$E = array();
$E['A'] = $mkEmp('SAR-A26', $P26, $CAT1, '2020-01-01', $OPEN, array(array($D1, '2020-01-01', $OPEN)));
$E['B'] = $mkEmp('SAR-B01', $P1, $CAT1, '2020-01-01', $OPEN, array(array($D1, '2020-01-01', $OPEN)));
$E['C'] = $mkEmp('SAR-C30', $P30, $CAT1, '2020-01-01', $OPEN, array(array($D1, '2020-01-01', $OPEN)));
$E['U'] = $mkEmp('SAR-UNRES', '', $CAT1, '2020-01-01', $OPEN, array(array($D1, '2020-01-01', $OPEN)));
$E['R'] = $mkEmp('SAR-REG', $P26, $CAT1, '2020-01-01', $OPEN, array(array($D1, '2020-01-01', $OPEN)));
$E['F'] = $mkEmp('SAR-FIX', $P26, $CAT1, '2020-01-01', $OPEN, array(array($D1, '2020-01-01', $OPEN)));
$E['J'] = $mkEmp('SAR-JOIN', $P26, $CAT1, '2026-12-15', $OPEN, array(array($D1, '2026-12-15', $OPEN)));
$E['L'] = $mkEmp('SAR-REL', $P26, $CAT1, '2020-01-01', '2026-12-20', array(array($D1, '2020-01-01', $OPEN)));
$E['M'] = $mkEmp('SAR-MULTI', $P26, $CAT1, '2020-01-01', $OPEN, array(array($D1, '2020-01-01', $OPEN), array($D2, '2020-01-01', $OPEN)));
$E['V'] = $mkEmp('SAR-MOVE', $P26, $CAT1, '2020-01-01', $OPEN, array(array($D1, '2020-01-01', '2026-12-15'), array($D2, '2026-12-16', $OPEN)));
$E['W'] = $mkEmp('SAR-DAYWISE', $PDW, $CAT1, '2020-01-01', $OPEN, array(array($D1, '2020-01-01', $OPEN)));
$E['X'] = $mkEmp('SAR-GROUP2', $P26, $CAT1, '2020-01-01', $OPEN, array(array($D1, '2020-01-01', $OPEN)));
$E['O'] = $mkEmp('SAR-OTHER', $P26, $CAT1, '2020-01-01', $OPEN, array(array($D2, '2020-01-01', $OPEN)));
t('0 fixture: 2 test policies, 2 test departments, 13 test employees', $P1 && $P30 && $D1 && $D2 && count(array_filter($E)) === 13);

// shifts, groups, pattern
$mkShift = function ($code, $from, $to, $work, $cross = 0) use ($TAG) { q("INSERT INTO att_shift_master (shift_code, shift_name, shift_type, start_time, end_time, break_minutes, crosses_midnight, work_minutes, created_dt, created_by)
    VALUES ('$code', 'Allocation test $code', 'GENERAL', '$from', '$to', 0, $cross, $work, NOW(), '$TAG')"); return (int)one("SELECT id FROM att_shift_master WHERE shift_code = '$code'"); };
$S = array('M' => $mkShift('SAR-M', '07:00:00', '15:00:00', 480), 'E' => $mkShift('SAR-E', '14:00:00', '22:00:00', 480), 'N' => $mkShift('SAR-N', '22:00:00', '06:00:00', 480, 1),
           'X' => $mkShift('SAR-X', '09:00:00', '17:00:00', 480), 'SC' => $mkShift('SAR-SC', '10:00:00', '18:00:00', 480), 'G2' => $mkShift('SAR-G2', '08:00:00', '16:00:00', 480));
q("INSERT INTO att_shift_scope (shift_id, scope_type, scope_value, created_dt, created_by) VALUES ({$S['SC']}, 'DEPT', $D2, NOW(), '$TAG')");      // SAR-SC: department B only
$mkGroup = function ($code, array $shifts) use ($TAG) {
    q("INSERT INTO att_shift_group (group_code, group_name, created_dt, created_by) VALUES ('$code', 'Allocation test $code', NOW(), '$TAG')"); $g = (int)one("SELECT id FROM att_shift_group WHERE group_code = '$code'");
    foreach ($shifts as $s) q("INSERT INTO att_shift_group_shift (group_id, shift_id, created_dt, created_by) VALUES ($g, $s, NOW(), '$TAG')");
    return $g;
};
$G1 = $mkGroup('SAR-G1', array($S['M'], $S['E'], $S['N'], $S['X'], $S['SC']));
$G2 = $mkGroup('SAR-G2', array($S['G2']));
q("INSERT INTO att_shift_pattern (pattern_code, pattern_name, group_id, cycle_days, created_dt, created_by) VALUES ('SAR-P1', 'Allocation test week', $G1, 7, NOW(), '$TAG')");
$PAT = (int)one("SELECT id FROM att_shift_pattern WHERE pattern_code = 'SAR-P1'");
for ($i = 1; $i <= 7; $i++) q("INSERT INTO att_shift_pattern_day (pattern_id, group_id, day_no, day_kind, shift_id) VALUES ($PAT, $G1, $i, " . ($i === 7 ? "'WEEKLY_OFF', NULL" : "'SHIFT', {$S['M']}") . ')');   // Mon-Sat SAR-M, Sunday off
// configurations (inserted directly: the 4C rules are tested by the 4C test)
$CFG = array();
$cfg = function ($k, $type, $group, $from, $to = null, $pattern = null, $anchor = null) use ($E, $TAG, &$CFG) {
    q("INSERT INTO att_staff_schedule_cfg (staff_pk, schedule_type, shift_group_id, pattern_id, pattern_anchor, pattern_offset_weeks, effective_from, effective_to, reason, created_dt, created_by)
       VALUES ({$E[$k]}, '$type', " . ($group ? (int)$group : 'NULL') . ', ' . ($pattern ? (int)$pattern : 'NULL') . ', ' . ($anchor ? "'$anchor'" : 'NULL') . ", 0, '$from', " . ($to ? "'$to'" : 'NULL') . ", 'test', NOW(), '$TAG')");
    $id = (int)one("SELECT id FROM att_staff_schedule_cfg WHERE staff_pk = {$E[$k]} AND effective_from = '$from'"); $CFG[$k][] = $id; return $id;
};
foreach (array('A', 'C', 'U', 'J', 'L', 'M', 'V', 'W') as $k) $cfg($k, 'ROTATIONAL', $G1, '2026-08-03');
$cfg('B', 'ROTATIONAL', $G1, '2026-08-03', null, $PAT, '2026-11-30');
$cfg('F', 'ROTATIONAL', $G1, '2026-08-03', '2026-12-10'); $cfg('F', 'FIXED', null, '2026-12-11');
$cfg('X', 'ROTATIONAL', $G1, '2026-08-03', '2026-12-14'); $cfg('X', 'ROTATIONAL', $G2, '2026-12-15');
$cfg('O', 'ROTATIONAL', $G1, '2026-08-03');

// December calendar (test rows): weekdays Working (no categories); Sundays Holiday-Weekly; 25 Holiday-Govt; categories on 10 / 11 / 12 / 24;
// 29 - 31 left undefined; 28 twice (ambiguous)
$calEv = function ($d) use ($CAT1, $CAT2) {
    $n = (int)substr($d, 8, 2); $sun = date('N', strtotime($d)) == 7;
    if ($n === 25) return array('Holiday-Govt', '', 'Christmas');
    if ($sun) return array('Holiday-Weekly', '', 'Sunday');
    if ($n === 10) return array('Holiday', (string)$CAT2, 'Other category only');
    if ($n === 11) return array('Working', (string)$CAT2, 'Other category only');
    if ($n === 12) return array('Working', $CAT2 . ',,,' . $CAT1, 'Both categories');
    if ($n === 24) return array('Holiday', (string)$CAT1, 'Category holiday');
    if ($n === 3) return array('Holiday', $CAT2 . ',,,' . $CAT1, 'Both categories');
    if ($n === 21) return array('Exam', '', 'Neither working nor holiday');
    if ($n === 23) return array('HOLIDAY-Local', '', 'Upper case event name');
    return array('Working', '', '');
};
for ($n = 1; $n <= 28; $n++) { $d = sprintf('2026-12-%02d', $n); $c = $calEv($d);
    ins('calendar_tb', array('academic_date' => $d, 'academic_year' => '2026-2027', 'academic_events' => $c[0], 'academic_category' => $c[1], 'comments' => $c[2], 'created_by' => $TAG, 'del' => 1)); }
ins('calendar_tb', array('academic_date' => '2026-12-28', 'academic_year' => '2026-2027', 'academic_events' => 'Working', 'academic_category' => '', 'comments' => 'duplicate', 'created_by' => $TAG, 'del' => 1));
ins('calendar_tb', array('academic_date' => '2026-12-29', 'academic_year' => '2026-2027', 'academic_events' => 'Working', 'academic_category' => '', 'comments' => 'deleted', 'created_by' => $TAG, 'del' => 0));
// special days 13 (a Sunday) and 17 (in_time / out_time are NOT NULL columns: every row of the date overrides, as get_special_day_override())
foreach (array(array('2026-12-13', '09:00:00', '13:00:00'), array('2026-12-17', '09:00:00', '13:00:00')) as $x)
    ins('staff_special_day_override', array('staff_category' => 0, 'override_date' => $x[0], 'day_name' => strtolower(date('l', strtotime($x[0]))), 'in_time' => $x[1], 'out_time' => $x[2], 'description' => 'SAR test', 'created_by' => $TAG));
// attendance override: Sunday 27 is a working day; a Monday-only row covering Sunday 20 changes nothing
$ovc = ins('staff_att_override_config', array('from_date' => '2026-12-01', 'to_date' => '2026-12-31', 'del' => 1, 'created_by' => $TAG));
ins('staff_att_override', array('ref_id' => $ovc, 'att_group' => 'SAR', 'from_date' => '2026-12-27', 'to_date' => '2026-12-27', 'from_time' => '09:00:00', 'to_time' => '13:00:00', 'days' => 'sunday', 'del' => 1, 'created_by' => $TAG));
ins('staff_att_override', array('ref_id' => $ovc, 'att_group' => 'SAR', 'from_date' => '2026-12-20', 'to_date' => '2026-12-20', 'from_time' => '09:00:00', 'to_time' => '13:00:00', 'days' => 'monday', 'del' => 1, 'created_by' => $TAG));
// holiday roster of B: 14 - 18 December, working Monday - Wednesday; a deleted row (21 - 23) and a row of another id containing B's digits (22) must not count
$hrc = ins('staff_hroster_config', array('from_date' => '2026-12-14', 'to_date' => '2026-12-23', 'created_by' => $TAG, 'del' => 1));
ins('staff_hroster', array('ref_id' => $hrc, 'category' => '', 'staff_id' => '999998,' . $E['B'] . ',999999', 'att_group' => 9901, 'from_date' => '2026-12-14', 'to_date' => '2026-12-18', 'days' => 'monday,tuesday,wednesday', 'from_time' => '09:00:00', 'to_time' => '17:00:00', 'created_by' => $TAG, 'del' => 1));
ins('staff_hroster', array('ref_id' => $hrc, 'category' => '', 'staff_id' => (string)$E['B'], 'att_group' => 9902, 'from_date' => '2026-12-21', 'to_date' => '2026-12-23', 'days' => 'monday', 'from_time' => '09:00:00', 'to_time' => '17:00:00', 'created_by' => $TAG, 'del' => 0));
ins('staff_hroster', array('ref_id' => $hrc, 'category' => '', 'staff_id' => '1' . $E['B'], 'att_group' => 9903, 'from_date' => '2026-12-22', 'to_date' => '2026-12-22', 'days' => 'monday', 'from_time' => '09:00:00', 'to_time' => '17:00:00', 'created_by' => $TAG, 'del' => 1));
// accounts for the scope: Limit with a list (A, B, an invalid token), Limit without a row, Limit with only invalid tokens, Global WITH a list
$mkAcct = function ($member, $list) use ($TAG, &$FIX) {
    $id = ins('web_account_setup', array('member_id' => $member, 'del' => 1)); $FIX['acct'][] = $id;
    if ($list !== null) ins('dept_authentication', array('dept_id' => 0, 'user_id' => $id, 'dept_hod' => '', 'dept_staff' => $list, 'dept_student' => '', 'dept_pg' => '', 'dept_intern' => '', 'course_id' => '', 'created_by' => $TAG, 'del' => 1));
    return $id;
};
$mkAcct('shift-test-sar-limit', $E['A'] . ',' . $E['B'] . ',abc');
$mkAcct('shift-test-sar-norow', null);
$mkAcct('shift-test-sar-bad', 'abc,0, ,x1');
$mkAcct('shift-test-sar-global', (string)$E['O']);
t('0 fixture: calendar, special days, attendance override, holiday roster and accounts created', (int)one("SELECT COUNT(*) FROM calendar_tb WHERE created_by = '$TAG'") === 30 && count($FIX['acct']) === 4);

// saved days (inserted directly: saving is part 4D-3). Owner department, kind, shift, payroll month, cfg / group as saved.
$day = function ($k, $d, $dept, $kind, $shift = null, $month = '2026-12-01', $cfgId = null, $group = null, $hol = 0, $note = '') use ($E, $CFG, $G1, $TAG) {
    $cfgId = $cfgId ?? ($CFG[$k][0] ?? 1); $group = $group ?? $G1;
    q("INSERT INTO att_shift_schedule_day (staff_pk, duty_date, payroll_month, dept_id, cfg_id, group_id, day_kind, shift_id, source, is_holiday, holiday_kind, note, created_dt, created_by)
       VALUES ({$E[$k]}, '$d', '$month', $dept, $cfgId, $group, '$kind', " . ($shift ? (int)$shift : 'NULL') . ", 'MANUAL', $hol, '" . ($hol ? 'CALENDAR' : '') . "', '" . esc($note) . "', NOW(), '$TAG')");
};
$day('A', '2026-12-01', $D1, 'SHIFT', $S['M']);                      // current
$day('A', '2026-12-04', $D1, 'SHIFT', $S['X']);                      // shift deactivated below
$day('A', '2026-12-05', $D1, 'SHIFT', $S['SC']);                     // shift of department B only
$day('A', '2026-12-06', $D1, 'SHIFT', $S['M']);                      // a Sunday (Holiday-Weekly) without a note
$day('A', '2026-12-07', $D1, 'SHIFT', $S['G2']);                     // a shift of another group
$day('A', '2026-12-08', $D1, 'SHIFT', $S['M'], '2027-01-01');        // saved under another payroll month
$day('A', '2026-12-09', $D1, 'WEEKLY_OFF');                          // a Wednesday off (off-day filter)
$day('A', '2026-12-13', $D1, 'SHIFT', $S['M']);                      // a Sunday, but a special day: working, no note needed
$day('A', '2026-12-25', $D1, 'SHIFT', $S['M'], '2026-12-01', null, null, 1, 'Covering the ward');   // holiday with its note
$day('F', '2026-12-12', $D1, 'SHIFT', $S['M']);                      // F is Regular from 11 December
$day('M', '2026-12-02', $D1, 'SHIFT', $S['M']);                      // owned by department A
$day('M', '2026-12-03', $D1, 'CLEARED');                             // cleared by department A: claimable
$day('V', '2026-12-18', $D1, 'SHIFT', $S['M']);                      // V moved to department B on 16 December
$day('X', '2026-12-20', $D1, 'SHIFT', $S['M'], '2026-12-01', $CFG['X'][0], $G1);   // saved before X's new configuration (group 2 from 15 December)
$day('R', '2026-12-03', $D1, 'SHIFT', $S['M'], '2026-12-01', 999999, $G1);         // a Regular employee with an allocation
q("UPDATE att_shift_master SET is_active = 0 WHERE id = {$S['X']}");
t('0 fixture: 15 saved days', (int)one("SELECT COUNT(*) FROM att_shift_schedule_day WHERE created_by = '$TAG'") === 15);

// the attendance engine needs working times for the parity check: every weekday, A and B (test rows)
foreach (array('A', 'B') as $k) q("INSERT INTO staff_att_time (staff_id, att_group, from_date, to_date, days, from_time, to_time, created_ip, created_by, updated_ip, updated_by, del)
    VALUES ('{$E[$k]}', 9901, '2026-11-01', '2026-12-31', 'monday,tuesday,wednesday,thursday,friday,saturday,sunday', '09:00:00', '17:00:00', '', '$TAG', '', '$TAG', 1)");

/* ---------------------------------------------------------------- helpers over the grid */
$GS = cis_salc_scope($db, 'Global', 'shift-test-sar-global');
$LS = cis_salc_scope($db, 'Limit', 'shift-test-sar-limit');
$grid = function (array $scope, $dept, $ref = '2026-12-01', array $f = array(), $today = null) use ($db, $TODAY) { return cis_salc_grid($db, $scope, $dept, $ref, $f, $today ?? $TODAY); };
$err = function (callable $fn) { try { $fn(); return 'none'; } catch (CisShiftError $e) { return $e->kind; } catch (Throwable $e) { return get_class($e) . ': ' . $e->getMessage(); } };
$row = function (array $g, $k) use ($E) { foreach ($g['rows'] as $r) if ($r['staff_pk'] === $E[$k]) return $r; return null; };
$codes = function (array $g) { return array_column($g['rows'], 'staff_code'); };
$cell = function (array $g, $k, $d) use ($row) { $r = $row($g, $k); return $r['cells'][$d] ?? null; };

/* ================================================================ 1. account scope and departments */
t('1a Global with a populated dept_staff list is NOT restricted (Shift Allocation decision D2 / Q1)', $GS === array('restricted' => false, 'ids' => array()), $GS);
$AB = array($E['A'], $E['B']); sort($AB);
t('1b Limit with a list: restricted to the listed staff that exist (invalid token ignored)', $LS === array('restricted' => true, 'ids' => $AB), $LS);
$NS = cis_salc_scope($db, 'Limit', 'shift-test-sar-norow');
t('1c Limit without a dept_authentication row: not restricted', $NS['restricted'] === false, $NS);
$BS = cis_salc_scope($db, 'Limit', 'shift-test-sar-bad');
t('1d Limit whose list holds no staff id: restricted to NOBODY (fail closed)', $BS === array('restricted' => true, 'ids' => array()), $BS);
t('1e an unknown login is not restricted (no dept_authentication row, as the dashboard)', cis_salc_scope($db, 'Limit', 'shift-test-sar-nobody')['restricted'] === false);
$dG = cis_salc_departments($db, $GS, $REF);
t('1f Global: every live department is offered, the two test departments included', count($dG) === (int)one('SELECT COUNT(*) FROM staff_dept_master WHERE del = 1') && isset($dG[$D1]) && isset($dG[$D2]));
$dL = cis_salc_departments($db, $LS, $REF);
t('1g Limit: only the departments of its listed staff (department A)', array_keys($dL) === array($D1), array_keys($dL));
t('1h Limit with no valid staff: no department', cis_salc_departments($db, $BS, $REF) === array());
t('1i Limit opening another department is DENIED (server side)', $err(function () use ($grid, $LS, $D2) { $grid($LS, $D2); }) === 'denied');
t('1j an unknown department / month / weekday is invalid', $err(function () use ($grid, $GS) { $grid($GS, 99999999); }) === 'invalid' && $err(function () use ($grid, $GS, $D1) { $grid($GS, $D1, '2026-13'); }) === 'invalid'
   && $err(function () use ($grid, $GS, $D1) { $grid($GS, $D1, '2026-12', array('off_day' => 'funday')); }) === 'invalid' && $err(function () use ($grid, $GS, $D1) { $grid($GS, $D1, "2026-12' OR 1=1"); }) === 'invalid');
$gL = $grid($LS, $D1);
t('1k Limit grid of department A lists only its staff A and B', $codes($gL) === array('SAR-A26', 'SAR-B01'), $codes($gL));

/* ================================================================ 2. who is listed */
$g = $grid($GS, $D1);
t('2a department A lists the Rotational employees only (Regular R, department-B-only O excluded)', $codes($g) === array('SAR-A26', 'SAR-B01', 'SAR-C30', 'SAR-DAYWISE', 'SAR-FIX', 'SAR-GROUP2', 'SAR-JOIN', 'SAR-MOVE', 'SAR-MULTI', 'SAR-REL', 'SAR-UNRES'), $codes($g));
$g2 = $grid($GS, $D2);
t('2b department B lists M (both departments), V (from 16 December) and O', $codes($g2) === array('SAR-MOVE', 'SAR-MULTI', 'SAR-OTHER'), $codes($g2));
t('2c Regular R (no configuration) is never a grid row, in no department', $row($g, 'R') === null && $row($g2, 'R') === null);
t('2d search filter (code)', $codes($grid($GS, $D1, $REF, array('q' => 'sar-b0'))) === array('SAR-B01'));
t('2e group filter: group 2 -> only X (group 2 from 15 December)', $codes($grid($GS, $D1, $REF, array('group_id' => $G2))) === array('SAR-GROUP2'));
t('2f off-day filter is a FILTER: Wednesday -> A (saved weekly off on 9 December)', $codes($grid($GS, $D1, $REF, array('off_day' => 'wednesday'))) === array('SAR-A26'));
t('2g off-day filter Sunday -> B (the pattern\'s weekly off; nothing saved)', $codes($grid($GS, $D1, $REF, array('off_day' => 'sunday'))) === array('SAR-B01'));
t('2h the off-day filter never adds weekly offs (nothing written; A\'s Sunday 6 December stays its saved shift)', $cell($grid($GS, $D1, $REF, array('off_day' => 'wednesday')), 'A', '2026-12-06')['saved']['day_kind'] === 'SHIFT');

/* ================================================================ 3. payroll periods */
$rA = $row($g, 'A'); $rB = $row($g, 'B'); $rC = $row($g, 'C'); $rU = $row($g, 'U');
t('3a A (payroll_start 26): 26-Nov .. 25-Dec = cis_plock_period_range(Dec, 26)', $rA['period'] === array('2026-11-26', '2026-12-25') && $rA['period'] === cis_plock_period_range($REF, 26), $rA['period']);
t('3b B (payroll_start 1, same department): 1-Dec .. 31-Dec (no common period)', $rB['period'] === array('2026-12-01', '2026-12-31') && $rB['period'] === cis_plock_period_range($REF, 1), $rB['period']);
t('3c each row has exactly the dates of its own period', array_keys($rA['cells']) === cis_salc_dates('2026-11-26', '2026-12-25') && array_keys($rB['cells']) === cis_salc_dates('2026-12-01', '2026-12-31'));
t('3d grid dates = the union of the periods (26-Nov .. 31-Dec)', $g['dates'] === cis_salc_dates('2026-11-26', '2026-12-31'), array(reset($g['dates']), end($g['dates'])));
t('3e every period date maps back to the payroll month through cis_payroll_month_ref_for_date()', count(array_filter(array_keys($rA['cells']), function ($d) { return cis_payroll_month_ref_for_date($d, 26) !== '2026-12-01'; })) === 0
   && count(array_filter(array_keys($rB['cells']), function ($d) { return cis_payroll_month_ref_for_date($d, 1) !== '2026-12-01'; })) === 0);
t('3f C (payroll_start 30): read only, no dates assumed, the exact message', $rC['period'] === null && $rC['read_only'] === 1 && $rC['row_reasons'] === array('period_unsafe') && $rC['cells'] === array()
   && $rC['policy']['problem'] === 'Payroll period cannot be determined safely. Please contact the administrator.', $rC);
t('3g U (no policy): read only, no dates, the unresolved-policy message of 4C', $rU['period'] === null && $rU['read_only'] === 1 && $rU['cells'] === array() && strpos($rU['policy']['problem'], 'missing or invalid') !== false);
t('3h the payroll month label is the Payroll Close label', $g['month_label'] === cis_plock_month_label($REF));
$ps = cis_plock_starts_for_staff($db, array($E['A'], $E['B'], $E['C'], $E['U']));
t('3i the starts come from cis_plock_starts_for_staff() (26, 1, 30; U unresolved)', $ps['starts'][$E['A']] === 26 && $ps['starts'][$E['B']] === 1 && $ps['starts'][$E['C']] === 30 && in_array($E['U'], $ps['unresolved'], true));

/* ================================================================ 4. date eligibility and allowed shifts */
$c = function ($k, $d, $gg = null) use ($cell, $g) { return $cell($gg ?? $g, $k, $d); };
t('4a A on 2 December: editable, no reasons', $c('A', '2026-12-02')['editable'] === 1 && $c('A', '2026-12-02')['reasons'] === array());
t('4b F: Rotational until 10 December, Regular from 11 December (not_rotational)', $c('F', '2026-12-10')['editable'] === 1 && in_array('not_rotational', $c('F', '2026-12-11')['reasons'], true));
t('4c J: joined 15 December -> earlier dates not employed and not in the department', array_intersect(array('not_employed', 'not_in_department'), $c('J', '2026-12-14')['reasons']) === array('not_employed', 'not_in_department') && $c('J', '2026-12-15')['editable'] === 1, $c('J', '2026-12-14')['reasons']);
t('4d L: relieved 20 December -> 20th editable, 21st not employed', $c('L', '2026-12-20')['editable'] === 1 && in_array('not_employed', $c('L', '2026-12-21')['reasons'], true));
t('4e V in department A: in the department until 15 December, not from 16', $c('V', '2026-12-15')['editable'] === 1 && in_array('not_in_department', $c('V', '2026-12-16')['reasons'], true));
t('4f V in department B: not in B until 15 December, editable from 16 (except its 18th, owned by A)', in_array('not_in_department', $cell($g2, 'V', '2026-12-15')['reasons'], true) && $cell($g2, 'V', '2026-12-16')['editable'] === 1);
$al = function ($k, $d, $gg = null) use ($c) { $x = $c($k, $d, $gg); $a = $x['allowed_shift_ids']; sort($a); return $a; };
$sorted = function (array $a) { sort($a); return $a; };
t('4g allowed shifts of A: the active, department-eligible shifts of group 1 (not the inactive SAR-X, not SAR-SC of department B)', $al('A', '2026-12-02') === $sorted(array($S['M'], $S['E'], $S['N'])), $al('A', '2026-12-02'));
t('4h allowed shifts of M (departments A and B): SAR-SC is eligible for M', $al('M', '2026-12-05') === $sorted(array($S['M'], $S['E'], $S['N'], $S['SC'])), $al('M', '2026-12-05'));
t('4i X: group 1 until 14 December, group 2 (SAR-G2) from 15 December', $c('X', '2026-12-14')['group_id'] === $G1 && $c('X', '2026-12-15')['group_id'] === $G2 && $al('X', '2026-12-15') === array($S['G2']));
t('4j B: the pattern day is shown (Monday 7 December SAR-M, Sunday 13 December weekly off) and nothing is saved', $c('B', '2026-12-07')['pattern'] === array('kind' => 'SHIFT', 'shift_id' => $S['M']) && $c('B', '2026-12-13')['pattern'] === array('kind' => 'WEEKLY_OFF', 'shift_id' => null) && $c('B', '2026-12-07')['saved'] === null);

/* ================================================================ 5. Attendance Lock and Payroll Close (existing functions only) */
$allLocked = function (array $gg, $k, $state) use ($row) { $r = $row($gg, $k); if (!$r) return false; foreach ($r['cells'] as $x) if ($x['editable'] || !in_array('period_' . $state, $x['reasons'], true)) return false; return $r['read_only'] === 1 && $r['lock']['state'] === $state; };
t('5a December open: A and B editable', $row($g, 'A')['lock']['ok'] === 1 && $row($g, 'B')['lock']['ok'] === 1);
$r = cis_plock_set($db, '2026-12-01', true, 'SAR test lock', $TAG, '127.0.0.1', 'shift-alloc-read-test');
t('5b fixture: December locked through the existing Attendance Lock function (cis_plock_set)', $r['ok'] && $r['changed']);
$gk = $grid($GS, $D1); $gkL = $grid($LS, $D1);
t('5c locked: every date of A (26-Nov .. 25-Dec) and of B (1 .. 31 Dec) is read only, for Global AND Limit', $allLocked($gk, 'A', 'locked') && $allLocked($gk, 'B', 'locked') && $allLocked($gkL, 'A', 'locked') && $allLocked($gkL, 'B', 'locked'));
t('5d the row shows the existing lock message', strpos($row($gk, 'A')['lock']['message'], 'locked') !== false, $row($gk, 'A')['lock']['message']);
t('5e no unlock action and no lock state of its own: the library only reads cis_plock_check()', !function_exists('cis_salc_unlock') && !function_exists('cis_salc_lock') && strpos(file_get_contents($root . '/att_shift_alloc_lib.php'), 'att_period_lock') === false);
$r = cis_plock_set($db, '2026-12-01', false, 'SAR test unlock', $TAG, '127.0.0.1', 'shift-alloc-read-test');
t('5f unlocked through the existing function: editable again (nothing cached)', $r['ok'] && $r['changed'] && $grid($GS, $D1)['rows'][0]['lock']['ok'] === 1 && $c('A', '2026-12-02', $grid($GS, $D1))['editable'] === 1);
t('5g the lock history of the existing workflow recorded both changes (att_period_lock_log)', (int)one("SELECT COUNT(*) FROM att_period_lock_log WHERE changed_by = '$TAG' AND lock_month = '2026-12-01'") === 2);
q("INSERT INTO staff_payroll_log (payroll_type, payroll_month, payroll_complete, generated_by, generated_on, generated_ip, updated_ip, updated_by, del) VALUES ('Salary', '2026-12-01', 1, '$TAG', NOW(), '', '', '', 1)");
$gc = $grid($GS, $D1); $gcL = $grid($LS, $D1);
t('5h Payroll Close (Salary row Completed): A and B read only (closed), Global AND Limit', $allLocked($gc, 'A', 'closed') && $allLocked($gc, 'B', 'closed') && $allLocked($gcL, 'A', 'closed'));
q("UPDATE staff_payroll_log SET payroll_complete = 0 WHERE generated_by = '$TAG' AND payroll_month = '2026-12-01'");    // what Payroll Close does when the month is reopened
t('5i payroll reopened (as Payroll Close does it): editable again', $row($grid($GS, $D1), 'A')['lock']['ok'] === 1);
cis_plock_set($db, '2027-01-01', true, 'SAR test lock', $TAG, '127.0.0.1', 'shift-alloc-read-test');
t('5j a lock of ANOTHER payroll month (January) does not touch December', $row($grid($GS, $D1), 'A')['lock']['ok'] === 1 && $row($grid($GS, $D1), 'B')['lock']['ok'] === 1);
cis_plock_set($db, '2027-01-01', false, 'SAR test unlock', $TAG, '127.0.0.1', 'shift-alloc-read-test');
$gS = $grid($GS, $D1, '2026-09'); $gO = $grid($GS, $D1, '2026-10');
t('5k the existing locked + closed September: read only, reported as locked (lock checked first)', $allLocked($gS, 'A', 'locked'), $row($gS, 'A')['lock'] ?? null);
t('5l the existing open October: editable (26-Sep .. 25-Oct for A)', $row($gO, 'A')['lock']['ok'] === 1 && $row($gO, 'A')['period'] === array('2026-09-26', '2026-10-25') && $c('A', '2026-10-01', $gO)['editable'] === 1);

/* ================================================================ 6. holidays */
$h = function ($k, $d) use ($c) { $x = $c($k, $d); return $x['holiday']['state'] . '/' . $x['holiday']['kind'] . '/' . $x['holiday']['source']; };
t('6a Working day (calendar, no categories)', $h('B', '2026-12-02') === 'WORKING//CALENDAR', $h('B', '2026-12-02'));
t('6b Holiday-Weekly is a CALENDAR holiday', $h('B', '2026-12-06') === 'HOLIDAY/CALENDAR/CALENDAR' && strpos($c('B', '2026-12-06')['holiday']['label'], 'Holiday-Weekly') === 0, $h('B', '2026-12-06'));
t('6c Holiday-Govt is a CALENDAR holiday (with its comment)', $h('A', '2026-12-25') === 'HOLIDAY/CALENDAR/CALENDAR' && $c('A', '2026-12-25')['holiday']['label'] === 'Holiday-Govt - Christmas');
t('6d Holiday for ANOTHER category only: a working day for this category', $h('B', '2026-12-10') === 'WORKING//CALENDAR');
t('6e Working for ANOTHER category only: a normal working day (approved rule: only a holiday event can make a holiday)', $h('B', '2026-12-11') === 'WORKING//CALENDAR' && $c('B', '2026-12-11')['editable'] === 1);
t('6e2 Holiday listing several categories including this one (3 December): holiday', $h('B', '2026-12-03') === 'HOLIDAY/CALENDAR/CALENDAR' && $h('A', '2026-12-03') === 'HOLIDAY/CALENDAR/CALENDAR');
t('6e3 the event name test is case-insensitive ("HOLIDAY-Local", 23 December, no categories): holiday', $h('B', '2026-12-23') === 'HOLIDAY/CALENDAR/CALENDAR');
t('6e4 an event that is neither Working nor Holiday ("Exam", 21 December): a normal working day', $h('B', '2026-12-21') === 'WORKING//CALENDAR');
t('6e5 empty academic_category: the holiday applies to every category (Holiday-Weekly 6th, Holiday-Govt 25th)', $h('B', '2026-12-06') === 'HOLIDAY/CALENDAR/CALENDAR' && $h('A', '2026-12-25') === 'HOLIDAY/CALENDAR/CALENDAR');
t('6f Working listing both categories: working', $h('B', '2026-12-12') === 'WORKING//CALENDAR');
t('6g Holiday for this category: holiday', $h('B', '2026-12-24') === 'HOLIDAY/CALENDAR/CALENDAR');
t('6h a Special Day Override applies to its own date only (the 24th, between and after the special days, stays a calendar holiday)', $c('B', '2026-12-24')['holiday']['source'] === 'CALENDAR'
   && (int)one("SELECT COUNT(*) FROM staff_special_day_override WHERE created_by = '$TAG'") === 2);
t('6i Special Day Override beats the calendar (Sunday 13 December: working)', $h('B', '2026-12-13') === 'WORKING//SPECIAL_DAY');
t('6j attendance override beats the calendar (Sunday 27 December: working); a non-matching weekday row changes nothing (Sunday 20)', $h('B', '2026-12-27') === 'WORKING//ATT_OVERRIDE' && $h('A', '2026-12-20') === 'HOLIDAY/CALENDAR/CALENDAR');
t('6k holiday roster: Monday-Wednesday 14-16 working (roster)', $h('B', '2026-12-14') === 'WORKING//ROSTER' && $h('B', '2026-12-16') === 'WORKING//ROSTER');
t('6l holiday roster: Friday 18 is a ROSTER holiday (the calendar says Working)', $h('B', '2026-12-18') === 'HOLIDAY/ROSTER/ROSTER');
t('6m the special day beats the roster (Thursday 17: working)', $h('B', '2026-12-17') === 'WORKING//SPECIAL_DAY');
t('6n roster rows outside their own dates, deleted rows and ids that only CONTAIN the employee\'s digits do not count (19, 21-23 follow the calendar)', $h('B', '2026-12-19') === 'WORKING//CALENDAR' && $h('B', '2026-12-21') === 'WORKING//CALENDAR'
   && $h('B', '2026-12-22') === 'WORKING//CALENDAR' && $h('B', '2026-12-23') === 'HOLIDAY/CALENDAR/CALENDAR');
t('6o the roster is the employee\'s own: A (not in the roster) follows the calendar on 18 December', $h('A', '2026-12-18') === 'WORKING//CALENDAR');
t('6p no calendar row (29 - 31 December; the deleted row of the 29th does not count): a normal working day, allocatable', $h('B', '2026-12-29') === 'WORKING//NONE' && $h('B', '2026-12-30') === 'WORKING//NONE' && $h('B', '2026-12-31') === 'WORKING//NONE'
   && $c('B', '2026-12-29')['editable'] === 1 && $c('B', '2026-12-31')['editable'] === 1 && $c('B', '2026-12-30')['reasons'] === array());
$anyUndef = 0; foreach (array($g, $g2) as $gg) foreach ($gg['rows'] as $rr) foreach ($rr['cells'] as $x) if (in_array('calendar_undefined', $x['reasons'], true) || $x['holiday']['state'] === 'UNDEFINED') $anyUndef++;
t('6p2 no cell anywhere carries calendar_undefined / UNDEFINED', $anyUndef === 0, $anyUndef);
t('6q two calendar rows for one date (28 December): AMBIGUOUS, not allocatable (fail closed)', $h('B', '2026-12-28') === 'AMBIGUOUS//CALENDAR' && in_array('calendar_ambiguous', $c('B', '2026-12-28')['reasons'], true) && $c('B', '2026-12-28')['editable'] === 0);
t('6q2 the ambiguous date is not a holiday and is the ONLY calendar reason that blocks (B: exactly one date)', $c('B', '2026-12-28')['holiday']['is_holiday'] === 0
   && count(array_filter($row($g, 'B')['cells'], function ($x) { return in_array('calendar_ambiguous', $x['reasons'], true); })) === 1);
t('6r a holiday alone does not block allocation (the note rule is part of saving)', $c('B', '2026-12-06')['editable'] === 1 && $c('B', '2026-12-18')['editable'] === 1);
// comparison with the attendance engine. The approved project rule differs from getAttendance_original() on purpose for calendar dates that
// attendance counts as not working although no holiday applies: no calendar row, a Working event for other categories only, any other event.
// $attCal = attendance's calendar branch (first row, loose category match) - used only to name the dates where the two may differ.
$attCal = function ($d, $job) {
    $r = rowsOf("SELECT academic_events, academic_category FROM calendar_tb WHERE academic_date = '" . esc($d) . "' AND del = 1");
    if (!$r) return array('H', 'no calendar row');
    $ev = strtolower(substr((string)$r[0]['academic_events'], 0, 7)); $contain = 0;
    if ($r[0]['academic_category']) { if (in_array($job, explode(',,,', $r[0]['academic_category']))) $contain = 1; } else $contain = 1;
    if (($ev === 'working' && $contain === 1) || ($ev === 'holiday' && $contain === 0)) return array('W', '');
    return array('H', $ev === 'working' ? 'working for other categories' : ($ev === 'holiday' ? '' : 'other event'));
};
$par = array(); $seen = array('W' => 0, 'H' => 0); $srcSeen = array(); $expectedDiff = array(); $diffKinds = array();
foreach (array('A' => 'SAR-A26', 'B' => 'SAR-B01') as $k => $code) {
    $pol = (string)one('SELECT att_category FROM staff_profile_tb WHERE id = ' . (int)$E[$k]);
    foreach ($row($g, $k)['cells'] as $d => $x) {
        if ($x['holiday']['state'] === 'AMBIGUOUS') continue;
        $a = json_decode(app_run('staff/att_report.php', array('session' => array(), 'fn' => 'attendance', 'fnargs' => array($E[$k], $code, $d, $pol))), true);
        $w = (($a['time'][0] ?? '') === 'W');
        $seen[$w ? 'W' : 'H']++; $srcSeen[$x['holiday']['state'] . '/' . $x['holiday']['source']] = true;
        if (in_array($x['holiday']['source'], array('CALENDAR', 'NONE'), true)) {
            $ac = $attCal($d, one('SELECT job_category FROM staff_profile_tb WHERE id = ' . (int)$E[$k]));
            if ($ac[0] === 'H' && $x['holiday']['state'] === 'WORKING') { $expectedDiff[] = "$k $d"; $diffKinds[$ac[1]] = ($diffKinds[$ac[1]] ?? 0) + 1; }
        }
        if ($w !== ($x['holiday']['state'] === 'WORKING')) $par[] = "$k $d";
    }
}
ksort($srcSeen); ksort($diffKinds);
t('6s the attendance engine agrees on every date (' . ($seen['W'] + $seen['H']) . ' dates of A and B, 28th skipped) EXCEPT the ' . count($expectedDiff) . ' intended calendar differences of the approved rule',
   $par === $expectedDiff && $seen['W'] + $seen['H'] === 60, array('differ' => $par, 'expected' => $expectedDiff));
t('6s2 the intended differences are exactly: no calendar row (B 29-31), Working for other categories (A and B 11th), other event (A and B 21st)', $expectedDiff === array('A 2026-12-11', 'A 2026-12-21', 'B 2026-12-11', 'B 2026-12-21', 'B 2026-12-29', 'B 2026-12-30', 'B 2026-12-31')
   && $diffKinds === array('no calendar row' => 3, 'other event' => 2, 'working for other categories' => 2), array($expectedDiff, $diffKinds));
t('6t the compared dates cover every precedence step (special day, attendance override, roster working / day off, calendar working / holiday, no calendar row)', array_keys($srcSeen) === array('HOLIDAY/CALENDAR', 'HOLIDAY/ROSTER', 'WORKING/ATT_OVERRIDE', 'WORKING/CALENDAR', 'WORKING/NONE', 'WORKING/ROSTER', 'WORKING/SPECIAL_DAY'), array_keys($srcSeen));

/* ================================================================ 7. ownership */
t('7a department A owns M\'s 2 December: editable for A (owner self)', $c('M', '2026-12-02')['owner'] === 'self' && $c('M', '2026-12-02')['editable'] === 1);
t('7b department B sees M\'s 2 December as owned by another department: read only', $cell($g2, 'M', '2026-12-02')['owner'] === 'other' && in_array('owned_by_other', $cell($g2, 'M', '2026-12-02')['reasons'], true) && $cell($g2, 'M', '2026-12-02')['editable'] === 0);
t('7c a CLEARED day of department A (M, 3 December) is claimable by B: editable, same row (no duplicate)', $cell($g2, 'M', '2026-12-03')['claimable'] === 1 && $cell($g2, 'M', '2026-12-03')['editable'] === 1
   && (int)one("SELECT COUNT(*) FROM att_shift_schedule_day WHERE staff_pk = {$E['M']} AND duty_date = '2026-12-03'") === 1);
t('7d V moved to B on 16 December; A still owns the 18th: A sees it stale (owner_dept_left), B sees it owned by another department', in_array('owner_dept_left', $c('V', '2026-12-18')['stale'], true)
   && in_array('owned_by_other', $cell($g2, 'V', '2026-12-18')['reasons'], true) && $cell($g2, 'V', '2026-12-18')['claimable'] === 0);

/* ================================================================ 8. stale saved days */
$sv = function ($k, $d) use ($c) { return $c($k, $d)['stale']; };
t('8a a current saved day is not stale (A 1 December)', $sv('A', '2026-12-01') === array());
t('8b deactivated shift -> shift_inactive (the cell stays visible, nothing changed)', in_array('shift_inactive', $sv('A', '2026-12-04'), true) && $c('A', '2026-12-04')['saved']['shift_id'] === $S['X']);
t('8c shift not eligible for the department -> shift_not_eligible', $sv('A', '2026-12-05') === array('shift_not_eligible'), $sv('A', '2026-12-05'));
t('8d shift on a date that is now a holiday, without a note -> holiday_note_missing', $sv('A', '2026-12-06') === array('holiday_note_missing'), $sv('A', '2026-12-06'));
t('8e shift of another group -> shift_not_in_group', $sv('A', '2026-12-07') === array('shift_not_in_group'), $sv('A', '2026-12-07'));
t('8f saved under another payroll month -> period_changed', $sv('A', '2026-12-08') === array('period_changed'), $sv('A', '2026-12-08'));
t('8g weekly off, special-day shift without note, holiday shift WITH its note: current', $sv('A', '2026-12-09') === array() && $sv('A', '2026-12-13') === array() && $sv('A', '2026-12-25') === array());
t('8h F Regular from 11 December -> its 12 December allocation: not_rotational', in_array('not_rotational', $sv('F', '2026-12-12'), true));
t('8i X\'s configuration changed (group 2 from 15 December) -> cfg_changed + group_changed', array_values(array_intersect(array('cfg_changed', 'group_changed'), $sv('X', '2026-12-20'))) === array('cfg_changed', 'group_changed'), $sv('X', '2026-12-20'));
t('8j Regular R with an allocation of department A: not a grid row, reported in stale_regular', count($g['stale_regular']) === 1 && $g['stale_regular'][0]['staff_pk'] === $E['R'] && $g['stale_regular'][0]['reason'] === 'not_rotational'
   && in_array('not_rotational', $g['stale_regular'][0]['days']['2026-12-03'], true));
t('8k publication blockers of department A / December: A 4-7 Dec, F 12, V 18, X 20, R 3 = 8 (A 8 Dec belongs to January\'s unit)', $g['publish_blockers'] === 8, $g['publish_blockers']);
t('8l department B / December has no blockers', $g2['publish_blockers'] === 0);
t('8m nothing was written by detecting stale days', (int)one("SELECT COUNT(*) FROM att_shift_schedule_day WHERE created_by = '$TAG'") === 15 && (int)one("SELECT COUNT(*) FROM att_shift_schedule_day WHERE updated_dt IS NOT NULL") === 0);

/* ================================================================ 9. warnings, past dates, state, unit */
t('9a Day Wise employee: the staff_att_working warning', isset($row($g, 'W')['warnings']['day_wise']) && strpos($row($g, 'W')['warnings']['day_wise'], 'staff_att_working') !== false && $row($g, 'A')['warnings'] === array());
$gp = $grid($GS, $D1, $REF, array(), '2026-12-10');
t('9b past dates (before the server date) are flagged, not blocked', $c('A', '2026-12-09', $gp)['past'] === 1 && $c('A', '2026-12-10', $gp)['past'] === 0 && $c('A', '2026-12-09', $gp)['editable'] === 1);
$tok = $row($g, 'A')['state'];
q("UPDATE att_shift_schedule_day SET row_version = row_version + 1 WHERE staff_pk = {$E['A']} AND duty_date = '2026-12-01'");
$tok2 = $row($grid($GS, $D1), 'A')['state'];
q("UPDATE att_shift_schedule_day SET row_version = row_version - 1, updated_dt = NULL WHERE staff_pk = {$E['A']} AND duty_date = '2026-12-01'");
t('9c the state token changes when a saved day changes (and is stable otherwise)', $tok !== $tok2 && $tok === $row($grid($GS, $D1), 'A')['state']);
t('9d unit without a publication row: DRAFT, version 0', $g['unit'] === array('id' => null, 'status' => 'DRAFT', 'published_version' => 0, 'published_dt' => '', 'published_by' => '', 'row_version' => 0));
q("INSERT INTO att_shift_schedule_publish (dept_id, payroll_month, status, published_version, created_dt, created_by) VALUES ($D1, '$REF', 'DRAFT', 0, NOW(), '$TAG')");
t('9e unit with a publication row: its status', $grid($GS, $D1)['unit']['status'] === 'DRAFT' && $grid($GS, $D1)['unit']['id'] > 0 && $grid($GS, $D2)['unit']['id'] === null);

/* ================================================================ 10. read only */
$before = checksums(array_merge($PROTECT, $T10, $TSH));
for ($i = 0; $i < 2; $i++) { $grid($GS, $D1); $grid($GS, $D2); $grid($LS, $D1); $grid($GS, $D1, '2026-09'); $grid($GS, $D1, $REF, array('off_day' => 'sunday', 'q' => 'SAR')); cis_salc_departments($db, $LS, $REF); cis_salc_scope($db, 'Limit', 'shift-test-sar-limit'); }
t('10a reading the grid changes NO table (checksums of every protected and shift table)', checksums(array_merge($PROTECT, $T10, $TSH)) === $before);
$lib = file_get_contents($root . '/att_shift_alloc_lib.php');
$code = preg_replace('#/\*.*?\*/#s', '', $lib);
t('10b static: no INSERT / UPDATE / DELETE / REPLACE / transaction / mysqli_query in the read-side library', !preg_match('/\b(INSERT|UPDATE|DELETE|REPLACE|TRUNCATE|ALTER|DROP)\b/', $code) && !preg_match('/mysqli_query|begin_transaction|mysqli_commit|FOR UPDATE|LOCK IN SHARE/i', $code));
t('10c static: every query is a prepared statement through cis_shift_rows() (no interpolated request values)', substr_count($code, 'cis_shift_rows(') >= 15 && !preg_match('/cis_shift_rows\(\$db, "[^"]*\$(?!c\b)/', $code));
t('10d static: reuses the existing payroll / lock / configuration functions', strpos($code, 'cis_plock_check($db') !== false && strpos($code, 'cis_plock_period_range(') !== false && strpos($code, 'cis_payroll_month_ref_for_date(') !== false
   && strpos($code, 'cis_scfg_policy(') !== false && strpos($code, 'cis_scfg_on(') !== false && strpos($code, 'cis_scfg_rows(') !== false && strpos($code, 'cis_scfg_eligible(') !== false && strpos($code, 'cis_spat_day_no(') !== false);
t('10e static: no hard-coded payroll start day (no literal 25 / 26 in the library code)', !preg_match('/\b2[56]\b/', $code));

/* ================================================================ 11. clean-up and end state */
$cleanup();
t('11a every test row removed (shift tables empty, no test staff / departments / policies / calendar / roster / override / accounts / locks)', array_sum(array_map('nrows', array_merge($T10, $TSH))) === 0
   && (int)one("SELECT COUNT(*) FROM staff_profile_tb WHERE staff_id LIKE 'SAR-%'") === 0 && (int)one("SELECT COUNT(*) FROM calendar_tb WHERE created_by = '$TAG'") === 0
   && (int)one("SELECT COUNT(*) FROM web_account_setup WHERE member_id LIKE 'shift-test-sar-%'") === 0 && (int)one("SELECT COUNT(*) FROM att_period_lock WHERE created_by = '$TAG'") === 0);
$after = checksums(array_merge($PROTECT, $T10, $TSH));
$diff = array(); foreach ($sum0 as $t => $v) if ($after[$t] !== $v) $diff[] = $t;
t('11b every protected table is exactly as before the test (CHECKSUM TABLE), the shift tables included', $diff === array(), $diff);
t('11c the four immutability triggers are untouched', (int)one("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME LIKE 'trg010%'") === 4);
echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
