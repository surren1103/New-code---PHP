<?PHP
/*
 * Regression test: the earlier group-based Monthly Shift Allocation - PROCESS (rotation-pattern prefill and previous-period copy;
 * att_shift_alloc_prefill_lib.php and the PATTERN / COPY source checks of att_shift_alloc_save_lib.php). Since the simplified Duty Planning
 * (database update 013) att_shift_allocation_more.php no longer offers 'process': section 8 checks the library directly and that the
 * endpoint refuses the earlier request.
 * Database updates 008, 009, 009b and 010 APPLIED, every shift table empty. DISPOSABLE database only (name must end in _test).
 *      php regression/payroll/shift_alloc_prefill_test.php
 *
 *  1 pattern prefill: each employee's own period (start 26 and 1 in one department), Monday anchor, week offset, weekly offs, holidays
 *    (attention, not proposed), ambiguous calendar, existing manual / CLEARED / other-department days never touched, no pattern = nothing
 *  2 previous-period copy: each employee's OWN previous period, same weekday 4 or 5 weeks earlier, a locked AND closed source period is read,
 *    CLEARED / missing source days and shifts not allowed now give no proposal, mode 'both'
 *  3 the Off Day filter only filters   4 the preview writes nothing   5 locked / closed target: nothing proposed
 *  6 saving the preview through the 4D-3 save (sources stored, history, no overwrite on a second Process)
 *  7 the save re-checks every PATTERN / COPY value (tampering refused); locked target and concurrency at save time   8 endpoint
 *  9 static checks   10 end state
 * Every row the test needs is created by the test and removed again; existing rows are only read. Prints no personal data.
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
require_once $root . '/att_shift_alloc_prefill_lib.php';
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
        else if (preg_match('/^time/i', $c['Type'])) $x = '00:00:00';
        else $x = '';
        $cols[] = "`$f`"; $v[] = $x === null ? 'NULL' : "'" . esc($x) . "'";
    }
    if (!q("INSERT INTO `$table` (" . implode(',', $cols) . ') VALUES (' . implode(',', $v) . ')')) return 0;
    return (int)mysqli_insert_id($db);
}

$T10 = array('att_shift_schedule_day', 'att_shift_schedule_publish', 'att_shift_schedule_version', 'att_shift_schedule_snapshot');
$TSH = array('att_shift_master', 'att_shift_scope', 'att_shift_group', 'att_shift_group_shift', 'att_shift_pattern', 'att_shift_pattern_day', 'att_staff_schedule_cfg', 'att_shift_audit_log');
$empty0 = cis_salc_installed($db) && array_sum(array_map('nrows', array_merge($T10, $TSH))) === 0;
t('0 fixture: 010 applied, every shift table empty', $empty0);
if (!$empty0) { echo "\n$pass passed, $fail failed (fixture missing)\n"; exit(1); }
t('0 fixture: November / December 2026 are neither locked nor closed; no December calendar rows yet', (int)one("SELECT COUNT(*) FROM att_period_lock WHERE lock_month IN ('2026-11-01', '2026-12-01') AND is_locked = 1") === 0
   && (int)one("SELECT COUNT(*) FROM staff_payroll_log WHERE del = 1 AND payroll_type = 'Salary' AND payroll_month IN ('2026-11-01', '2026-12-01')") === 0 && (int)one("SELECT COUNT(*) FROM calendar_tb WHERE academic_date BETWEEN '2026-12-01' AND '2026-12-31'") === 0);
$PROTECT = array('staff_profile_tb', 'staff_designation_tb', 'staff_dept_master', 'edu_setup_tb', 'basic_setup_payroll_tb', 'staff_att_time', 'staff_att_working', 'staff_hroster', 'staff_hroster_config',
    'calendar_tb', 'staff_special_day_override', 'staff_att_override', 'staff_att_override_config', 'att_period_lock', 'att_period_lock_log', 'staff_payroll_log', 'staff_payroll_tb',
    'web_account_setup', 'dept_authentication', 'basic_admin_menu_tb', 'authentication_tb', 'log_tb');
$sum0 = checksums(array_merge($PROTECT, $T10, $TSH));
$maxLog = (int)one('SELECT COALESCE(MAX(id), 0) FROM log_tb');

$FIX = array('staff' => array(), 'dept' => array(), 'pol' => array());
$cleanup = function () use (&$FIX, $TAG, $maxLog) {
    q('DELETE FROM att_shift_schedule_day'); q('DELETE FROM att_shift_schedule_publish');
    q('DELETE FROM att_staff_schedule_cfg'); q('DELETE FROM att_shift_pattern_day'); q('DELETE FROM att_shift_pattern'); q('DELETE FROM att_shift_group_shift'); q('DELETE FROM att_shift_group');
    q('DELETE FROM att_shift_scope'); q('DELETE FROM att_shift_master'); q('DELETE FROM att_shift_audit_log');
    if ($FIX['staff']) { $l = implode(',', array_map('intval', $FIX['staff'])); q("DELETE FROM staff_designation_tb WHERE staff_id IN ($l)"); q("DELETE FROM staff_profile_tb WHERE id IN ($l) AND created_by = '$TAG'"); }
    if ($FIX['dept']) q('DELETE FROM staff_dept_master WHERE id IN (' . implode(',', array_map('intval', $FIX['dept'])) . ") AND created_by = '$TAG'");
    if ($FIX['pol']) q('DELETE FROM basic_setup_payroll_tb WHERE id IN (' . implode(',', array_map('intval', $FIX['pol'])) . ") AND created_by = '$TAG'");
    q("DELETE FROM calendar_tb WHERE created_by = '$TAG'");
    q("DELETE FROM att_period_lock WHERE created_by = '$TAG'"); q("DELETE FROM att_period_lock_log WHERE changed_by = '$TAG'"); q("DELETE FROM staff_payroll_log WHERE generated_by = '$TAG'");
    q('DELETE FROM log_tb WHERE id > ' . (int)$maxLog . " AND log_username LIKE 'shift-test-%'");
};
register_shutdown_function(function () use ($cleanup) { $cleanup(); });

/* ---------------------------------------------------------------- fixtures */
$REF = '2026-12-01'; $PREV = '2026-11-01';
$P26 = (int)one("SELECT id FROM basic_setup_payroll_tb WHERE del = 1 AND payroll_start = '26' AND day_type <> 1 ORDER BY id LIMIT 1");
$CAT = (int)one("SELECT id FROM edu_setup_tb WHERE del = 1 AND category = 'Category' ORDER BY id LIMIT 1");
$pcols = array_column(rowsOf("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'basic_setup_payroll_tb' AND COLUMN_NAME <> 'id' ORDER BY ORDINAL_POSITION"), 'COLUMN_NAME');
$set = array('payroll_type' => "'SAP test policy 1'", 'payroll_start' => "'1'", 'day_type' => '0', 'created_by' => "'$TAG'", 'updated_by' => "'$TAG'");
q('INSERT INTO basic_setup_payroll_tb (`' . implode('`,`', $pcols) . '`) SELECT ' . implode(',', array_map(function ($c) use ($set) { return $set[$c] ?? "`$c`"; }, $pcols)) . " FROM basic_setup_payroll_tb WHERE id = $P26");
$P1 = (int)mysqli_insert_id($db); $FIX['pol'][] = $P1;
$mkDept = function ($name) use ($TAG, &$FIX) { $id = ins('staff_dept_master', array('name' => $name, 's_name' => 'SAP', 'd_order' => '999', 'created_by' => $TAG, 'del' => 1)); $FIX['dept'][] = $id; return $id; };
$D1 = $mkDept('SAP test department A'); $D2 = $mkDept('SAP test department B');
$mkEmp = function ($code, $pol, array $depts) use ($TAG, $CAT, &$FIX) {
    $pk = ins('staff_profile_tb', array('staff_id' => $code, 'staff_name' => 'Process test', 'staff_initial' => 'T', 'att_category' => (string)$pol, 'job_category' => (string)$CAT, 'joined_date' => '2020-01-01', 'releaving_date' => '0000-00-00', 'created_by' => $TAG, 'del' => 1));
    $FIX['staff'][] = $pk;
    foreach ($depts as $d) ins('staff_designation_tb', array('staff_id' => (string)$pk, 'department' => $d, 'designation' => 1, 'unit_type' => '', 'from_date' => '2020-01-01', 'to_date' => '0000-00-00', 'is_academic' => 0, 'created_by' => $TAG, 'del' => 1));
    return $pk;
};
$E = array('A' => $mkEmp('SAP-A26', $P26, array($D1)), 'A2' => $mkEmp('SAP-A26W', $P26, array($D1)), 'B' => $mkEmp('SAP-B01', $P1, array($D1)), 'N' => $mkEmp('SAP-NOPAT', $P26, array($D1)),
           'M' => $mkEmp('SAP-MULTI', $P26, array($D1, $D2)), 'R' => $mkEmp('SAP-REG', $P26, array($D1)));
$mkShift = function ($code, $from, $to, $cross = 0) use ($TAG) { q("INSERT INTO att_shift_master (shift_code, shift_name, shift_type, start_time, end_time, break_minutes, crosses_midnight, work_minutes, created_dt, created_by)
    VALUES ('$code', 'Process test $code', 'GENERAL', '$from', '$to', 0, $cross, 480, NOW(), '$TAG')"); return (int)one("SELECT id FROM att_shift_master WHERE shift_code = '$code'"); };
$S = array('M' => $mkShift('SAP-M', '07:00:00', '15:00:00'), 'E' => $mkShift('SAP-E', '14:00:00', '22:00:00'), 'N' => $mkShift('SAP-N', '22:00:00', '06:00:00', 1), 'SC' => $mkShift('SAP-SC', '10:00:00', '18:00:00'));
q("INSERT INTO att_shift_scope (shift_id, scope_type, scope_value, created_dt, created_by) VALUES ({$S['SC']}, 'DEPT', $D2, NOW(), '$TAG')");
q("INSERT INTO att_shift_group (group_code, group_name, created_dt, created_by) VALUES ('SAP-G1', 'Process test group', NOW(), '$TAG')"); $G1 = (int)one("SELECT id FROM att_shift_group WHERE group_code = 'SAP-G1'");
foreach ($S as $s) q("INSERT INTO att_shift_group_shift (group_id, shift_id, created_dt, created_by) VALUES ($G1, $s, NOW(), '$TAG')");
// two patterns: 14 days (1-5 SAP-M, 6-7 off, 8-12 SAP-E, 13-14 off) and 7 days (1-5 SAP-E, 6-7 off)
$mkPat = function ($code, $cycle, array $days) use ($TAG, $G1) {
    q("INSERT INTO att_shift_pattern (pattern_code, pattern_name, group_id, cycle_days, created_dt, created_by) VALUES ('$code', 'Process test $code', $G1, $cycle, NOW(), '$TAG')");
    $p = (int)one("SELECT id FROM att_shift_pattern WHERE pattern_code = '$code'");
    foreach ($days as $n => $s) q("INSERT INTO att_shift_pattern_day (pattern_id, group_id, day_no, day_kind, shift_id) VALUES ($p, $G1, $n, " . ($s ? "'SHIFT', $s" : "'WEEKLY_OFF', NULL") . ')');
    return $p;
};
$PD14 = array(); for ($n = 1; $n <= 14; $n++) $PD14[$n] = $n <= 5 ? $S['M'] : ($n >= 8 && $n <= 12 ? $S['E'] : 0);
$PD7 = array(); for ($n = 1; $n <= 7; $n++) $PD7[$n] = $n <= 5 ? $S['E'] : 0;
$PAT14 = $mkPat('SAP-P14', 14, $PD14); $PAT7 = $mkPat('SAP-P7', 7, $PD7);
$cfg = function ($k, $pat, $anchor, $off) use ($E, $G1, $TAG) {
    q("INSERT INTO att_staff_schedule_cfg (staff_pk, schedule_type, shift_group_id, pattern_id, pattern_anchor, pattern_offset_weeks, effective_from, reason, created_dt, created_by)
       VALUES ({$E[$k]}, 'ROTATIONAL', $G1, " . ($pat ? (int)$pat : 'NULL') . ', ' . ($anchor ? "'$anchor'" : 'NULL') . ", $off, '2026-08-03', 'test', NOW(), '$TAG')");
};
$cfg('A', $PAT14, '2026-11-30', 0); $cfg('A2', $PAT14, '2026-11-30', 1); $cfg('B', $PAT7, '2026-11-02', 0); $cfg('N', null, null, 0); $cfg('M', $PAT14, '2026-11-30', 0);
// December calendar: Working; Sundays Holiday-Weekly; 25 Holiday-Govt; 28 twice (ambiguous); 29 - 31 no row
for ($n = 1; $n <= 28; $n++) { $d = sprintf('2026-12-%02d', $n); $sun = date('N', strtotime($d)) == 7;
    $c = $n === 25 ? array('Holiday-Govt', 'Christmas') : ($sun ? array('Holiday-Weekly', 'Sunday') : array('Working', ''));
    ins('calendar_tb', array('academic_date' => $d, 'academic_year' => '2026-2027', 'academic_events' => $c[0], 'academic_category' => '', 'comments' => $c[1], 'created_by' => $TAG, 'del' => 1)); }
ins('calendar_tb', array('academic_date' => '2026-12-28', 'academic_year' => '2026-2027', 'academic_events' => 'Working', 'academic_category' => '', 'comments' => 'duplicate', 'created_by' => $TAG, 'del' => 1));
// existing days: A 2 Dec manual (department A); A 3 Dec CLEARED (A); M 2 Dec of department B; M 4 Dec CLEARED by B
$cfgId = function ($k) use ($E) { return (int)one("SELECT id FROM att_staff_schedule_cfg WHERE staff_pk = {$E[$k]}"); };
$day = function ($k, $d, $month, $dept, $kind, $shift = null) use ($E, $G1, $TAG, $cfgId) {
    q("INSERT INTO att_shift_schedule_day (staff_pk, duty_date, payroll_month, dept_id, cfg_id, group_id, day_kind, shift_id, source, created_dt, created_by)
       VALUES ({$E[$k]}, '$d', '$month', $dept, " . $cfgId($k) . ", $G1, '$kind', " . ($shift ? (int)$shift : 'NULL') . ", 'MANUAL', NOW(), '$TAG')");
};
$day('A', '2026-12-02', $REF, $D1, 'SHIFT', $S['N']); $day('A', '2026-12-03', $REF, $D1, 'CLEARED');
$day('M', '2026-12-02', $REF, $D2, 'SHIFT', $S['M']); $day('M', '2026-12-04', $REF, $D2, 'CLEARED');
// previous periods. A (start 26): 26-Oct .. 25-Nov. B (start 1): 1 .. 30 Nov. N (start 26): 26-Oct .. 25-Nov.
foreach (array(array('2026-10-29', 'SHIFT', 'M'), array('2026-11-02', 'SHIFT', 'E'), array('2026-11-08', 'WEEKLY_OFF', null), array('2026-11-10', 'CLEARED', null),
               array('2026-11-11', 'SHIFT', 'SC'), array('2026-11-20', 'SHIFT', 'N')) as $x) $day('A', $x[0], $PREV, $D1, $x[1], $x[2] ? $S[$x[2]] : null);
$day('B', '2026-11-03', $PREV, $D1, 'SHIFT', $S['M']); $day('B', '2026-11-26', $PREV, $D1, 'SHIFT', $S['E']); $day('B', '2026-11-24', $PREV, $D2, 'SHIFT', $S['M']);    // the 24th by department B
$day('N', '2026-11-03', $PREV, $D1, 'SHIFT', $S['M']);
$NFIX = nrows('att_shift_schedule_day');
// the source month (November) is LOCKED and CLOSED - it may still be read
cis_plock_set($db, $PREV, true, 'SAP source lock', $TAG, '127.0.0.1', 'shift-alloc-prefill-test');
q("INSERT INTO staff_payroll_log (payroll_type, payroll_month, payroll_complete, generated_by, generated_on, generated_ip, updated_ip, updated_by, del) VALUES ('Salary', '$PREV', 1, '$TAG', NOW(), '', '', '', 1)");
t('0 fixture: 6 employees, 4 shifts, 1 group, 2 patterns, configurations, calendar, 14 existing days; November locked AND closed', count(array_filter($E)) === 6 && $PAT14 && $PAT7 && $NFIX === 14
   && cis_plock_check($db, array($E['A']), array(array('2026-11-02', '2026-11-02')), false, true)['state'] === 'locked');

/* ---------------------------------------------------------------- helpers */
$GS = cis_salc_scope($db, 'Global', 'shift-test-global');
$proc = function ($mode, $dept = null, array $f = array()) use ($db, $GS, $D1, $REF, $TODAY) { return cis_salc_process($db, $GS, $dept ?? $D1, $REF, $mode, $f, $TODAY); };
$emp = function (array $p, $k) use ($E) { foreach ($p['employees'] as $e) if ($e['staff_pk'] === $E[$k]) return $e; return null; };
$prop = function (array $p, $k, $d) use ($emp) { $e = $emp($p, $k); foreach ($e['proposals'] ?? array() as $x) if ($x['date'] === $d) return $x; return null; };
$why = function (array $p, $k, $d) use ($emp) { $e = $emp($p, $k); foreach ($e['skipped'] ?? array() as $w => $ds) if (in_array($d, $ds, true)) return $w; foreach ($e['attention'] ?? array() as $x) if ($x['date'] === $d) return 'attention:' . $x['why']; return null; };
$val = function ($x) use ($S) { if (!$x) return null; $n = array_search($x['shift_id'], $S, true); return $x['kind'] === 'SHIFT' ? 'S:' . $n : 'WO'; };
// the expected pattern value, computed here independently: (days from the anchor + 7 x offset) mod cycle
$expect = function ($anchor, $off, array $pd, $d) use ($S) { $n = (int)round((strtotime($d) - strtotime($anchor)) / 86400) + 7 * $off; $i = (($n % count($pd)) + count($pd)) % count($pd) + 1;
    return $pd[$i] ? 'S:' . array_search($pd[$i], $S, true) : 'WO'; };

/* ================================================================ 1. pattern prefill */
$before = checksums(array_merge($PROTECT, $T10, $TSH));
$p = $proc('pattern');
t('1a the department\'s Rotational employees (Regular R excluded); A and B have different periods in the same preview', array_column($p['employees'], 'staff_code') === array('SAP-A26', 'SAP-A26W', 'SAP-B01', 'SAP-MULTI', 'SAP-NOPAT')
   && $emp($p, 'A')['period'] === array('2026-11-26', '2026-12-25') && $emp($p, 'B')['period'] === array('2026-12-01', '2026-12-31'), array_column($p['employees'], 'staff_code'));
$bad = array();
foreach (array('A' => array('2026-11-30', 0, $PD14), 'A2' => array('2026-11-30', 1, $PD14), 'B' => array('2026-11-02', 0, $PD7)) as $k => $x)
    foreach ($emp($p, $k)['proposals'] as $pr) if ($val($pr) !== $expect($x[0], $x[1], $x[2], $pr['date'])) $bad[] = "$k {$pr['date']} " . $val($pr) . ' expected ' . $expect($x[0], $x[1], $x[2], $pr['date']);
t('1b every proposed value is the pattern day of the employee\'s anchor and week offset (computed independently)', $bad === array() && count($emp($p, 'A')['proposals']) > 20 && count($emp($p, 'B')['proposals']) > 20, $bad);
t('1c Monday anchor: A 30-Nov (Mon) = day 1 SAP-M, 26-Nov (Thu, before the anchor) = day 11 SAP-E, Sat 5-Dec weekly off, Mon 7-Dec day 8 SAP-E', $val($prop($p, 'A', '2026-11-30')) === 'S:M' && $val($prop($p, 'A', '2026-11-26')) === 'S:E'
   && $val($prop($p, 'A', '2026-12-05')) === 'WO' && $val($prop($p, 'A', '2026-12-07')) === 'S:E');
t('1d week offset 1: A2 is one week ahead (30-Nov = day 8 SAP-E, 7-Dec = day 1 SAP-M)', $val($prop($p, 'A2', '2026-11-30')) === 'S:E' && $val($prop($p, 'A2', '2026-12-07')) === 'S:M');
t('1e other anchor / cycle: B (7 days from Mon 2-Nov) Tue 1-Dec = day 2 SAP-E, Sat 5-Dec weekly off', $val($prop($p, 'B', '2026-12-01')) === 'S:E' && $val($prop($p, 'B', '2026-12-05')) === 'WO');
t('1f the pattern\'s weekly offs on a holiday are proposed (Sunday 6-Dec: weekly off)', $val($prop($p, 'A', '2026-12-06')) === 'WO' && $prop($p, 'A', '2026-12-06')['holiday'] !== '');
t('1g a pattern SHIFT on a holiday is NOT proposed: listed for the user\'s confirmation and note (A and B, 25-Dec)', $why($p, 'A', '2026-12-25') === 'attention:holiday_note_required' && $why($p, 'B', '2026-12-25') === 'attention:holiday_note_required'
   && strpos($p['changes'], '"2026-12-25"') === false);
t('1h an existing manual allocation is never replaced (A 2-Dec: already_allocated)', $why($p, 'A', '2026-12-02') === 'already_allocated' && $prop($p, 'A', '2026-12-02') === null);
t('1i a CLEARED day is never refilled (A 3-Dec, own department)', $why($p, 'A', '2026-12-03') === 'cleared');
t('1j another department\'s day is never touched (M 2-Dec: owned_by_other) and its CLEARED day is not claimed (M 4-Dec)', $why($p, 'M', '2026-12-02') === 'owned_by_other' && $why($p, 'M', '2026-12-04') === 'cleared');
t('1k ambiguous calendar (B 28-Dec): not proposed; no calendar row (B 29 - 31 Dec): proposed', $why($p, 'B', '2026-12-28') === 'calendar_ambiguous' && $prop($p, 'B', '2026-12-29') !== null && $prop($p, 'B', '2026-12-31') !== null);
t('1l no pattern (N): nothing proposed', $emp($p, 'N')['proposals'] === array() && count($emp($p, 'N')['skipped']['no_pattern'] ?? array()) === 30);
$req = json_decode($p['changes'], true);
t('1m the request to save: one entry per employee with proposals, its state token, every cell marked PATTERN', count($req['employees']) === 4 && count(array_filter($req['employees'], function ($e) { foreach ($e['cells'] as $c) if ($c['source'] !== 'PATTERN') return true; return false; })) === 0
   && $req['employees'][0]['state'] === $emp($p, 'A')['state']);
t('1n summary counts match the lists (attention: the 25-Dec pattern shifts of A, A2, B and M)', $p['summary']['proposed'] === array_sum(array_map(function ($e) { return count($e['proposals']); }, $p['employees'])) && $p['summary']['attention'] === 4 && $p['summary']['employees'] === 4, $p['summary']);

/* ================================================================ 2. previous-period copy */
$c = $proc('previous');
t('2a each employee\'s OWN previous period: A (start 26) 26-Oct .. 25-Nov, B (start 1) 1 .. 30 Nov', $emp($c, 'A')['source_period'] === array('2026-10-26', '2026-11-25') && $emp($c, 'B')['source_period'] === array('2026-11-01', '2026-11-30'));
$cv = function ($k, $d) use ($c, $prop, $val) { $x = $prop($c, $k, $d); return $x ? $val($x) . '<' . $x['copy_from'] : null; };
t('2b same weekday 4 weeks earlier: A 26-Nov (Thu) <- 29-Oct SAP-M; A 30-Nov (Mon) <- 2-Nov SAP-E; A 6-Dec (Sun) <- 8-Nov weekly off', $cv('A', '2026-11-26') === 'S:M<2026-10-29' && $cv('A', '2026-11-30') === 'S:E<2026-11-02' && $cv('A', '2026-12-06') === 'WO<2026-11-08');
t('2c 5 weeks earlier when 4 weeks falls outside the source period: B 31-Dec (Thu) <- 26-Nov SAP-E', $cv('B', '2026-12-31') === 'S:E<2026-11-26');
t('2d A 18-Dec <- 20-Nov SAP-N (4 weeks); A 25-Dec <- 20-Nov (5 weeks) is a holiday shift: attention, not proposed', $cv('A', '2026-12-18') === 'S:N<2026-11-20' && $why($c, 'A', '2026-12-25') === 'attention:holiday_note_required');
t('2e a CLEARED source day gives no proposal (A 8-Dec <- 10-Nov)', $why($c, 'A', '2026-12-08') === 'no_previous_value');
t('2f a source shift not allowed now (SAP-SC: department B only) is not proposed (A 9-Dec <- 11-Nov)', $why($c, 'A', '2026-12-09') === 'shift_not_allowed');
t('2g the employee\'s source day of another department is read (B 22-Dec <- 24-Nov, department B)', $cv('B', '2026-12-22') === 'S:M<2026-11-24');
t('2h the source month is locked AND closed: it is still read (B 1-Dec <- 3-Nov)', $cv('B', '2026-12-01') === 'S:M<2026-11-03' && cis_plock_check($db, array($E['B']), array(array('2026-11-03', '2026-11-03')), false, true)['ok'] === false);
t('2i the source is never another employee\'s: N 1-Dec <- its own 3-Nov', $cv('N', '2026-12-01') === 'S:M<2026-11-03' && count($emp($c, 'N')['proposals']) === 1);
t('2j existing / CLEARED / other-department days are still never touched by the copy', $why($c, 'A', '2026-12-02') === 'already_allocated' && $why($c, 'A', '2026-12-03') === 'cleared' && $why($c, 'M', '2026-12-02') === 'owned_by_other');
t('2k every copied cell carries source COPY and its copy_from date', count(array_filter(json_decode($c['changes'], true)['employees'], function ($e) { foreach ($e['cells'] as $x) if ($x['source'] !== 'COPY' || !$x['copy_from']) return true; return false; })) === 0);
$b = $proc('both');
t('2l mode both: the pattern first (A all PATTERN), the previous period where there is no pattern (N 1-Dec COPY)', $prop($b, 'A', '2026-11-26')['source'] === 'PATTERN' && $prop($b, 'N', '2026-12-01')['source'] === 'COPY'
   && count(array_filter($emp($b, 'A')['proposals'], function ($x) { return $x['source'] !== 'PATTERN'; })) === 0);
t('2m an unknown mode is invalid', (function () use ($proc) { try { $proc('weekly'); return false; } catch (CisShiftError $e) { return $e->kind === 'invalid'; } })());

/* ================================================================ 3. Off Day filter */
$fs = $proc('pattern', null, array('off_day' => 'saturday'));
t('3a Off Day = Saturday: only the employees whose pattern has Saturday off are listed (N has none)', array_column($fs['employees'], 'staff_code') === array('SAP-A26', 'SAP-A26W', 'SAP-B01', 'SAP-MULTI'), array_column($fs['employees'], 'staff_code'));
$wo = 0; $bad = 0; foreach ($fs['employees'] as $e) foreach ($e['proposals'] as $x) { if ($x['kind'] === 'WEEKLY_OFF') $wo++; if ($x['kind'] === 'WEEKLY_OFF' && !in_array(date('N', strtotime($x['date'])), array('6', '7'), true)) $bad++; }
t('3b ... and the proposals are exactly the patterns\': weekly offs only on the pattern\'s Saturdays / Sundays, none added by the filter', $bad === 0 && $fs['changes'] === json_encode(array('employees' => array_values(array_filter(json_decode($p['changes'], true)['employees'], function ($e) use ($E) { return $e['staff_pk'] !== $E['N']; })))));
$fw = $proc('pattern', null, array('off_day' => 'wednesday'));
t('3c Off Day = Wednesday: nobody has a Wednesday off -> nobody listed, nothing proposed (no weekly off is invented)', $fw['employees'] === array() && $fw['summary']['proposed'] === 0);

/* ================================================================ 4. the preview writes nothing */
for ($i = 0; $i < 2; $i++) { $proc('pattern'); $proc('previous'); $proc('both'); $proc('both', $D2); $proc('pattern', null, array('off_day' => 'sunday')); }
t('4a running Process (all modes, both departments, filters) changed NO table', checksums(array_merge($PROTECT, $T10, $TSH)) === $before);
$pfCode = preg_replace('#//[^\n]*#', '', preg_replace('#/\*.*?\*/#s', '', file_get_contents($root . '/att_shift_alloc_prefill_lib.php')));     // code without comments
t('4b the prefill library contains no write statement, no transaction, no locking read and never calls the save', !preg_match('/\b(INSERT|UPDATE|DELETE|REPLACE|TRUNCATE|ALTER|DROP)\b/', $pfCode)
   && !preg_match('/begin_transaction|mysqli_commit|mysqli_query|FOR UPDATE|LOCK IN SHARE|cis_sgrp_exec|cis_salc_save\(|cis_salc_lock_rows/', $pfCode));

/* ================================================================ 5. locked / closed target */
cis_plock_set($db, $REF, true, 'SAP target lock', $TAG, '127.0.0.1', 'shift-alloc-prefill-test');
$pl = $proc('both');
t('5a December locked (existing Attendance Lock): nothing proposed for anybody (period_locked)', $pl['summary']['proposed'] === 0 && $pl['summary']['attention'] === 0 && count($emp($pl, 'A')['skipped']['period_locked'] ?? array()) === 30, $pl['summary']);
cis_plock_set($db, $REF, false, 'SAP target unlock', $TAG, '127.0.0.1', 'shift-alloc-prefill-test');
q("INSERT INTO staff_payroll_log (payroll_type, payroll_month, payroll_complete, generated_by, generated_on, generated_ip, updated_ip, updated_by, del) VALUES ('Salary', '$REF', 1, '$TAG', NOW(), '', '', '', 1)");
$pc = $proc('both');
t('5b December closed (Payroll Close): nothing proposed (period_closed)', $pc['summary']['proposed'] === 0 && count($emp($pc, 'B')['skipped']['period_closed'] ?? array()) === 31);
q("UPDATE staff_payroll_log SET payroll_complete = 0 WHERE generated_by = '$TAG' AND payroll_month = '$REF'");
t('5c reopened / unlocked: proposals again', $proc('both')['summary']['proposed'] === $b['summary']['proposed']);

/* ================================================================ 6. save the preview (the 4D-3 save) */
$ACT = array('user' => 'shift-test-prefill', 'ip' => '127.0.0.1', 'ua' => 'shift-alloc-prefill-test');
$save = function (array $post) use ($db, $GS, $ACT, $TODAY) { try { return array('ok' => true, 'r' => cis_salc_save($db, $GS, $post, $ACT, $TODAY)); } catch (CisShiftError $e) { return array('ok' => false, 'kind' => $e->kind, 'errors' => $e->errors, 'message' => $e->getMessage()); } };
$postOf = function (array $pv, $dept = null) use ($D1) { return array('dept_id' => (string)($dept ?? $D1), 'payroll_month' => '2026-12', 'reason' => '', 'warnings_ack' => json_encode(array_keys($pv['warnings'])), 'changes' => $pv['changes']); };
// 6a concurrency: someone saves one of A2's dates after the preview was made -> the preview is refused as a whole
$pv = $proc('both');
$rx = $save(array('dept_id' => (string)$D1, 'payroll_month' => '2026-12', 'reason' => '', 'warnings_ack' => '[]', 'changes' => json_encode(array('employees' => array(array('staff_pk' => $E['A2'], 'state' => $emp($pv, 'A2')['state'],
    'cells' => array(array('date' => '2026-11-26', 'kind' => 'SHIFT', 'shift_id' => $S['M']))))))));
$n0 = nrows('att_shift_schedule_day');
$r = $save($postOf($pv));
t('6a another save changed A2 after the preview was built: saving the preview is refused (conflict), nothing written', $rx['ok'] && !$r['ok'] && $r['kind'] === 'conflict' && nrows('att_shift_schedule_day') === $n0, $r);
// 6b locked target at save time
$pv = $proc('both');
cis_plock_set($db, $REF, true, 'SAP target lock', $TAG, '127.0.0.1', 'shift-alloc-prefill-test');
$r = $save($postOf($pv));
cis_plock_set($db, $REF, false, 'SAP target unlock', $TAG, '127.0.0.1', 'shift-alloc-prefill-test');
t('6b the month was locked between preview and save: refused (period_locked), nothing written', !$r['ok'] && $r['kind'] === 'period_locked' && nrows('att_shift_schedule_day') === $n0, $r);
// 6c save the preview
$a0 = (int)one('SELECT COALESCE(MAX(id), 0) FROM att_shift_audit_log');
$pv = $proc('both');
$r = $save($postOf($pv));
$ins = $pv['summary']['proposed'];
t('6c saving the preview through the 4D-3 save: every proposal inserted (and nothing else)', $r['ok'] && $r['r']['inserted'] === $ins && $r['r']['updated'] + $r['r']['cleared'] + $r['r']['claimed'] === 0 && nrows('att_shift_schedule_day') === $n0 + $ins, $r);
t('6d the stored sources: PATTERN for pattern days, COPY for N\'s copied day; every new row of department A in December', (int)one("SELECT COUNT(*) FROM att_shift_schedule_day WHERE created_by = 'shift-test-prefill' AND source = 'PATTERN'") === $ins - 1
   && one("SELECT source FROM att_shift_schedule_day WHERE staff_pk = {$E['N']} AND duty_date = '2026-12-01'") === 'COPY'
   && (int)one("SELECT COUNT(*) FROM att_shift_schedule_day WHERE created_by = 'shift-test-prefill' AND (dept_id <> $D1 OR payroll_month <> '$REF')") === 0);
t('6e the existing days are exactly as before (A 2-Dec manual SAP-N, A 3-Dec CLEARED, M 2-Dec / 4-Dec of department B)', one("SELECT CONCAT(day_kind, shift_id, source, dept_id, row_version) FROM att_shift_schedule_day WHERE staff_pk = {$E['A']} AND duty_date = '2026-12-02'") === 'SHIFT' . $S['N'] . 'MANUAL' . $D1 . '1'
   && one("SELECT day_kind FROM att_shift_schedule_day WHERE staff_pk = {$E['A']} AND duty_date = '2026-12-03'") === 'CLEARED' && (int)one("SELECT COUNT(*) FROM att_shift_schedule_day WHERE staff_pk = {$E['M']} AND dept_id = $D2 AND duty_date IN ('2026-12-02', '2026-12-04') AND row_version = 1") === 2);
$h = rowsOf("SELECT entity, staff_pk, after_json FROM att_shift_audit_log WHERE id > $a0 ORDER BY id");
$srcs = array(); foreach ($h as $x) if ($x['entity'] === 'SCHED') foreach (json_decode($x['after_json'], true) as $c2) $srcs[$c2['value']['source'] ?? '?'] = ($srcs[$c2['value']['source'] ?? '?'] ?? 0) + 1;
ksort($srcs);
t('6f history: one SCHED row per employee of the preview, each date with its source (PATTERN / COPY, and copy_from); the unit (DRAFT) exists since 6a', count($h) === count(json_decode($pv['changes'], true)['employees'])
   && count(array_filter($h, function ($x) { return $x['entity'] !== 'SCHED'; })) === 0 && $srcs === array('COPY' => 1, 'PATTERN' => $ins - 1) && strpos(json_encode($h), 'copy_from') !== false
   && one("SELECT status FROM att_shift_schedule_publish WHERE dept_id = $D1 AND payroll_month = '$REF'") === 'DRAFT', array($srcs, count($h)));
$p2 = $proc('both');
t('6g Process again: nothing more to propose for the saved dates (already_allocated); the four holiday shifts still wait for the user', $p2['summary']['proposed'] === 0 && $p2['summary']['attention'] === 4 && $why($p2, 'A', '2026-11-26') === 'already_allocated', $p2['summary']);

/* ================================================================ 7. the save re-checks every PATTERN / COPY value */
$one = function ($k, array $cell) use ($emp, $D1) { global $proc; $pv = $proc('both'); return array('dept_id' => (string)$D1, 'payroll_month' => '2026-12', 'reason' => '', 'warnings_ack' => '[]',
    'changes' => json_encode(array('employees' => array(array('staff_pk' => $GLOBALS['E'][$k], 'state' => $emp($pv, $k)['state'], 'cells' => array($cell)))))); };
$n1 = nrows('att_shift_schedule_day');
$r = $save($one('A', array('date' => '2026-12-26', 'kind' => 'SHIFT', 'shift_id' => $S['M'], 'source' => 'PATTERN')));
t('7a PATTERN outside the employee\'s period (A 26-Dec): refused', !$r['ok'] && $r['kind'] === 'invalid');
q("DELETE FROM att_shift_schedule_day WHERE staff_pk = {$E['B']} AND duty_date = '2026-12-07' AND created_by = 'shift-test-prefill'");     // free one date of B again
$r = $save($one('B', array('date' => '2026-12-07', 'kind' => 'SHIFT', 'shift_id' => $S['M'], 'source' => 'PATTERN')));
t('7b PATTERN with a value that is not the pattern\'s (B 7-Dec SAP-M; the pattern says SAP-E): refused', !$r['ok'] && stripos($r['errors'][$E['B'] . '|2026-12-07'] ?? '', 'not the value of the employee\'s rotation pattern') !== false, $r);
$r = $save($one('B', array('date' => '2026-12-07', 'kind' => 'SHIFT', 'shift_id' => $S['E'], 'source' => 'COPY', 'copy_from' => '2026-11-02')));
t('7c COPY from a date that is not the same weekday 4 / 5 weeks earlier, or has no value: refused', !$r['ok'] && stripos($r['errors'][$E['B'] . '|2026-12-07'] ?? '', 'previous payroll period') !== false, $r);
$r = $save($one('A', array('date' => '2026-12-03', 'kind' => 'SHIFT', 'shift_id' => $S['M'], 'source' => 'PATTERN')));
t('7d PATTERN on a CLEARED day (A 3-Dec): refused (Process never refills a cleared day)', !$r['ok'] && stripos($r['errors'][$E['A'] . '|2026-12-03'] ?? '', 'cannot replace') !== false, $r);
$r = $save($one('A', array('date' => '2026-12-02', 'kind' => 'SHIFT', 'shift_id' => $S['M'], 'source' => 'PATTERN')));
t('7e PATTERN over the manual allocation (A 2-Dec): refused', !$r['ok'] && stripos($r['errors'][$E['A'] . '|2026-12-02'] ?? '', 'cannot replace') !== false, $r);
$r = $save($one('N', array('date' => '2026-12-01', 'kind' => 'SHIFT', 'shift_id' => $S['M'], 'source' => 'COPY', 'copy_from' => '2026-11-03')));
t('7f COPY over a date saved meanwhile (N 1-Dec): refused', !$r['ok'] && stripos($r['errors'][$E['N'] . '|2026-12-01'] ?? '', 'cannot replace') !== false, $r);
foreach (array(array('source' => 'AUTO'), array('source' => 'COPY'), array('source' => 'PATTERN', 'kind' => 'CLEARED', 'shift_id' => null)) as $i => $x) {
    $r = $save($one('B', array_merge(array('date' => '2026-12-07', 'kind' => 'SHIFT', 'shift_id' => $S['E']), $x)));
    t("7g malformed source #$i (" . json_encode($x) . '): invalid', !$r['ok'] && $r['kind'] === 'invalid');
}
$r = $save($one('B', array('date' => '2026-12-07', 'kind' => 'SHIFT', 'shift_id' => $S['E'], 'source' => 'PATTERN')));
t('7h the correct PATTERN value is accepted', $r['ok'] && one("SELECT source FROM att_shift_schedule_day WHERE staff_pk = {$E['B']} AND duty_date = '2026-12-07'") === 'PATTERN', $r);
t('7i nothing was written by the refused requests', nrows('att_shift_schedule_day') === $n1, array(nrows('att_shift_schedule_day'), $n1));

/* ================================================================ 8. endpoint */
$TOKEN = bin2hex(random_bytes(32));
$api = function ($method, array $p) use ($TOKEN) { $o = array('session' => array('empusername_login' => 'shift-test-global', 'empuserauth_login' => 'Global', 'empuserid_login' => '0', 'cis_plock_csrf' => $TOKEN));
    if ($method === 'POST') $o['post'] = $p; else $o['get'] = $p; $j = json_decode(app_run('att_shift_allocation_more.php', $o), true); return is_array($j) ? $j : array('ok' => null); };
$sum8 = checksums($T10);
$pr = cis_salc_process($db, array('restricted' => false, 'ids' => array()), $D2, '2026-12-01', 'both', array(), $TODAY);
t('8a library process: the preview of department B (M only; M\'s department-A days are owned by A)', array_column($pr['employees'], 'staff_code') === array('SAP-MULTI')
   && count($pr['employees'][0]['skipped']['owned_by_other'] ?? array()) > 0, $pr['summary'] ?? $pr);
t('8b ... and it wrote nothing', checksums($T10) === $sum8);
$r = $api('GET', array('action' => 'process', 'dept_id' => (string)$D2, 'payroll_month' => '2026-12', 'mode' => 'both'));
t('8c the endpoint no longer offers the earlier process request (retired): refused, nothing written', ($r['code'] ?? '') === 'invalid' && checksums($T10) === $sum8, $r);
$k = ''; try { cis_salc_process($db, array('restricted' => false, 'ids' => array()), $D2, '2026-12-01', 'x', array(), $TODAY); } catch (CisShiftError $e) { $k = $e->kind; }
t('8d unknown mode: invalid', $k === 'invalid', $k);

/* ================================================================ 9. static checks */
$sv = preg_replace('#/\*.*?\*/#s', '', file_get_contents($root . '/att_shift_alloc_save_lib.php'));
t('9a the save re-derives PATTERN (pattern of the cell) and COPY (cis_salc_copy_date + the saved source day) and refuses any existing row', strpos($sv, "\$cell['pattern']['kind'] !== \$c['kind']") !== false && strpos($sv, 'cis_salc_copy_date($d, $prev) === $c[\'copy_from\']') !== false
   && strpos($sv, "if (\$saved) { \$err[\$key] = 'This date already has an allocation") !== false);
t('9b no hard-coded payroll start day and no calendar-month assumption in the prefill library', !preg_match('/\b2[56]\b/', preg_replace('#/\*.*?\*/#s', '', file_get_contents($root . '/att_shift_alloc_prefill_lib.php'))) && strpos(file_get_contents($root . '/att_shift_alloc_prefill_lib.php'), 'cis_plock_period_range(') !== false);

/* ================================================================ 10. end state */
$cleanup();
$after = checksums(array_merge($PROTECT, $T10, $TSH));
$d = array(); foreach ($sum0 as $tb => $v) if ($after[$tb] !== $v) $d[] = $tb;
t('10a every test row removed; every protected and shift table exactly as before (CHECKSUM TABLE)', $d === array() && array_sum(array_map('nrows', array_merge($T10, $TSH))) === 0, $d);
t('10b the four immutability triggers are untouched; no version / snapshot written', (int)one("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME LIKE 'trg010%'") === 4);
echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
