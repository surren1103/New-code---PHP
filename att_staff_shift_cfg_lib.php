<?PHP
/*
 * Monthly Staff Shift Scheduling - shared library, part 3: an EMPLOYEE'S SHIFT CONFIGURATION (Employee Profile > Shift Configuration;
 * table att_staff_schedule_cfg of database update 009).
 * Builds on att_shift_lib.php (Shift Master), att_shift_group_lib.php (Shift Groups), att_shift_pattern_lib.php (Rotation Patterns) and
 * leave_lock_lib.php (payroll periods and locks), which it only calls.
 *
 * An employee is either REGULAR or ROTATIONAL on a date:
 *   REGULAR     the existing hospital duty timing (Att. Time, staff_att_time) - no shift group, no pattern, no monthly allocation.
 *               This is every employee WITHOUT a configuration row (the default: nobody is converted, no row is created for anybody), and
 *               an explicit schedule_type FIXED row (no group, no pattern) that ends a rotation from its effective date.
 *   ROTATIONAL  schedule_type ROTATIONAL + an active shift group (+ optionally a rotation pattern, Monday anchor and week offset): the
 *               employee appears in the monthly Shift Allocation (later part) for the dates the row covers.
 * Nothing here reads or writes staff_att_time, attendance, leave or payroll: Regular employees keep their attendance timing unchanged, and
 * the configuration never changes how attendance is counted.
 *
 * Rules (enforced here; the endpoint and the add-profile hook only parse the request):
 *   - the employee is active and has a resolvable attendance policy (cis_plock_starts_for_staff); a policy whose payroll_start is above 28
 *     cannot be placed in payroll periods safely and is refused (read only);
 *   - the effective date E lies in the employee's OWN payroll periods: from the start of the current period to the end of the third period
 *     after it (cis_payroll_month_ref_for_date / cis_plock_period_range), not before joining, and no date from E on is in a locked or
 *     closed payroll month (cis_plock_check(..., true) - Global accounts included);
 *   - a new row starts after every existing row; the row that covers E is ended on E - 1; one row per employee and start date (key);
 *   - REGULAR from E is saved only while the employee is ROTATIONAL on E (otherwise the employee is already Regular: refused, no row);
 *   - ROTATIONAL: an active group (its home department, if any, is one of the employee's departments on E); optionally an active pattern of
 *     that group whose shifts are all active and eligible for the employee's department(s) and category (else the group needs at least one
 *     eligible active shift); a Monday anchor; a week offset 0 .. cis_spat_max_offset(cycle); a Day Wise attendance policy (day_type = 1)
 *     needs an explicit acknowledgement;
 *   - only the LATEST row may be cancelled, only while it starts after today, with a reason; the row it ended is reopened.
 * Every change is one transaction: the referenced group / pattern / shift rows are read with shared locks first, then the employee's rows
 * are locked (FOR UPDATE) and compared with the state token the user loaded (optimistic concurrency). History: att_shift_audit_log
 * (entity CFG, with staff_pk) in the same transaction; log_tb lines are written by the callers (cis_shift_audit).
 */
require_once(__DIR__ . '/att_shift_pattern_lib.php');
require_once(__DIR__ . '/leave_lock_lib.php');

if (!function_exists('cis_scfg_installed')) {

    /* a policy whose payroll_start is above 28: the existing period functions cannot place every month safely - nothing is assumed */
    define('CIS_SCFG_UNSAFE_PERIOD', 'Payroll period cannot be determined safely. Please contact the administrator.');

    /* the tables of database update 009 */
    function cis_scfg_installed($db)
    {
        try {
            return cis_spat_installed($db);
        } catch (Throwable $e) {
            return false;
        }
    }

    function cis_scfg_history($db, $batch, $cfg_id, $staff_pk, $action, $before, $after, array $actor, $reason, $page)
    {
        $enc = function ($v) { return $v === null ? null : json_encode($v, JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR); };
        cis_sgrp_exec($db, 'INSERT INTO att_shift_audit_log (batch_id, entity, entity_id, staff_pk, action, before_json, after_json, reason, page, changed_by, changed_ip, changed_dt, user_agent)
                            VALUES (?, \'CFG\', ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)',
            'siissssssss', array($batch, (int)$cfg_id, (int)$staff_pk, $action, $enc($before), $enc($after), substr((string)$reason, 0, 500), $page, $actor['user'], $actor['ip'], substr((string)($actor['ua'] ?? ''), 0, 255)));
    }

    function cis_scfg_date($v)
    {
        return (is_string($v) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1])) ? $v : null;
    }

    function cis_scfg_add_days($ymd, $n) { return (new DateTimeImmutable($ymd . ' 00:00:00', new DateTimeZone('UTC')))->modify(($n >= 0 ? '+' : '') . (int)$n . ' day')->format('Y-m-d'); }

    /* the Monday on or before $ymd */
    function cis_scfg_monday($ymd) { $d = new DateTimeImmutable($ymd . ' 00:00:00', new DateTimeZone('UTC')); return $d->modify('-' . ((int)$d->format('N') - 1) . ' day')->format('Y-m-d'); }

    /* ------------------------------------------------------------------ the employee */

    /*
     * THE display name of an employee for shift scheduling: "Title. Name Initial" ("Ms. Anna K"). Each part is trimmed; an empty part is left
     * out with its separator; a title gets exactly one full stop ("Dr." stays "Dr."). The Shift Allocation grid and the frozen identity of a
     * published snapshot (database update 011) both come from this function (through cis_scfg_staff()); a published schedule shows the frozen value.
     */
    function cis_scfg_display_name($title, $name, $initial)
    {
        $t = trim((string)$title); $n = trim((string)$name); $i = trim((string)$initial);
        $parts = array();
        if ($t !== '') $parts[] = rtrim($t, '.') !== '' ? rtrim($t, '.') . '.' : '';
        if ($n !== '') $parts[] = $n;
        if ($i !== '') $parts[] = $i;
        return implode(' ', array_filter($parts, 'strlen'));
    }

    /* id, code, name, policy, category, joining / relieving dates of an active (not deleted) employee, or null. No other personal data. */
    function cis_scfg_staff($db, $pk)
    {
        $r = cis_shift_rows($db, 'SELECT id, staff_id, staff_title, staff_name, staff_initial, att_category, job_category, joined_date, releaving_date FROM staff_profile_tb WHERE id = ? AND del = 1', 'i', array((int)$pk));
        if (!$r) return null;
        $r = $r[0];
        $name = cis_scfg_display_name($r['staff_title'], $r['staff_name'], $r['staff_initial']);
        $join = cis_plock_date($r['joined_date']); $rel = cis_plock_date($r['releaving_date']);
        return array('id' => (int)$r['id'], 'staff_code' => (string)$r['staff_id'], 'staff_name' => $name, 'att_category' => trim((string)$r['att_category']),
            'job_category' => ctype_digit(trim((string)$r['job_category'])) ? (int)trim((string)$r['job_category']) : 0, 'joined_date' => $join, 'releaving_date' => $rel);
    }

    /*
     * The employee's attendance policy as the payroll and the locks see it: payroll_start through cis_plock_starts_for_staff() (no fallback),
     * the policy name and its day_type (1 = Day Wise). 'usable' = false when unresolved or payroll_start > 28 (no safe period arithmetic).
     */
    function cis_scfg_policy($db, array $staff)
    {
        $s = cis_plock_starts_for_staff($db, array($staff['id']));
        $ps = $s['starts'][$staff['id']] ?? null;
        $name = ''; $day_wise = 0;
        if (ctype_digit($staff['att_category'])) {
            $p = cis_shift_rows($db, 'SELECT payroll_type, day_type FROM basic_setup_payroll_tb WHERE id = ? AND del = 1', 'i', array((int)$staff['att_category']));
            if ($p) { $name = (string)$p[0]['payroll_type']; $day_wise = (int)$p[0]['day_type'] === 1 ? 1 : 0; }
        }
        $usable = $ps !== null && $ps <= 28;
        return array('payroll_start' => $ps, 'policy_name' => $name, 'day_wise' => $day_wise, 'usable' => $usable,
            'problem' => $ps === null ? 'The attendance policy of this employee is missing or invalid, so no payroll period can be determined. A Rotational configuration needs a valid attendance (payroll) policy: assign it through the existing attendance-policy workflow first, then set Rotational here. Regular needs no configuration.'
                : ($ps > 28 ? CIS_SCFG_UNSAFE_PERIOD : ''));
    }

    /* the employee's own payroll periods: current one (containing $today) and the allowed window (current .. current + 3) */
    function cis_scfg_window($ps, $today)
    {
        $ref = cis_payroll_month_ref_for_date($today, $ps);
        $cur = cis_plock_period_range($ref, $ps);
        $last = cis_plock_period_range(date('Y-m-d', strtotime($ref . ' +3 month')), $ps);
        return array('payroll_start' => $ps, 'current' => $cur, 'from' => $cur[0], 'to' => $last[1]);
    }

    /* department ids of the employee's designations on $date (as Shift Groups members uses them) */
    function cis_scfg_depts_on($db, $pk, $date)
    {
        $o = array();
        foreach (cis_shift_rows($db, "SELECT DISTINCT department FROM staff_designation_tb WHERE staff_id = ? AND del = 1 AND from_date <= ?
                                      AND (to_date >= ? OR to_date = '0000-00-00' OR to_date IS NULL)", 'iss', array((int)$pk, $date, $date)) as $r)
            if (ctype_digit(trim((string)$r['department']))) $o[] = (int)trim((string)$r['department']);
        return array_values(array_unique($o));
    }

    /* is a shift with scope rows $scope eligible for departments $depts and category $cat (empty scope = everybody) */
    function cis_scfg_eligible(array $scope, array $depts, $cat)
    {
        if ($scope['DEPT'] && !array_intersect($scope['DEPT'], $depts)) return false;
        if ($scope['CATEGORY'] && !in_array((int)$cat, $scope['CATEGORY'], true)) return false;
        return true;
    }

    /*
     * The employee's configuration rows (oldest first) with the codes of what they refer to. $lock: lock the employee's rows (and the gaps of
     * the (staff_pk, effective_from) key, so no row can be added concurrently) with a locking read of the configuration table ALONE - always
     * the latest committed rows, and no lock on the group / pattern rows; the codes are looked up afterwards.
     */
    function cis_scfg_rows($db, $pk, $lock = false)
    {
        $rows = cis_shift_rows($db, 'SELECT * FROM att_staff_schedule_cfg WHERE staff_pk = ? ORDER BY effective_from' . ($lock ? ' FOR UPDATE' : ''), 'i', array((int)$pk));
        $look = function ($sql, $ids) use ($db) { $ids = array_values(array_unique(array_filter($ids))); $o = array(); if (!$ids) return $o; foreach (cis_shift_rows($db, $sql . ' WHERE id IN (' . cis_shift_in(count($ids)) . ')', str_repeat('i', count($ids)), array_map('intval', $ids)) as $r) $o[(int)$r['id']] = $r; return $o; };
        $g = $look('SELECT id, group_code, group_name FROM att_shift_group', array_column($rows, 'shift_group_id'));
        $p = $look('SELECT id, pattern_code, pattern_name, cycle_days FROM att_shift_pattern', array_column($rows, 'pattern_id'));
        $out = array();
        foreach ($rows as $r) $out[] = cis_scfg_public($r + ($g[(int)$r['shift_group_id']] ?? array()) + ($p[(int)$r['pattern_id']] ?? array()));
        return $out;
    }

    /* REGULAR for a FIXED row (ends a rotation), ROTATIONAL otherwise */
    function cis_scfg_kind(array $r) { return $r['schedule_type'] === 'ROTATIONAL' ? 'ROTATIONAL' : 'REGULAR'; }

    function cis_scfg_public(array $r)
    {
        return array('id' => (int)$r['id'], 'kind' => cis_scfg_kind($r), 'effective_from' => (string)$r['effective_from'], 'effective_to' => (string)($r['effective_to'] ?? ''),
            'group_id' => $r['shift_group_id'] === null ? null : (int)$r['shift_group_id'], 'group_code' => (string)($r['group_code'] ?? ''), 'group_name' => (string)($r['group_name'] ?? ''),
            'pattern_id' => $r['pattern_id'] === null ? null : (int)$r['pattern_id'], 'pattern_code' => (string)($r['pattern_code'] ?? ''), 'pattern_name' => (string)($r['pattern_name'] ?? ''),
            'pattern_anchor' => (string)($r['pattern_anchor'] ?? ''), 'pattern_offset_weeks' => (int)$r['pattern_offset_weeks'], 'reason' => (string)$r['reason'],
            'row_version' => (int)$r['row_version'], 'created_dt' => (string)$r['created_dt'], 'created_by' => (string)$r['created_by']);
    }

    /* optimistic-concurrency token over the employee's rows (ids, versions, ends) */
    function cis_scfg_state(array $rows)
    {
        $p = array(); foreach ($rows as $r) $p[] = $r['id'] . ':' . $r['row_version'] . ':' . $r['effective_to'];
        return md5(implode('|', $p));
    }

    function cis_scfg_view(array $r)
    {
        return array('kind' => $r['kind'], 'from' => $r['effective_from'], 'to' => $r['effective_to'], 'group' => $r['group_code'], 'pattern' => $r['pattern_code'],
            'anchor' => $r['pattern_anchor'], 'offset' => $r['pattern_offset_weeks'], 'version' => $r['row_version']);
    }

    /* the row that applies on $date, or null (= Regular, no row) */
    function cis_scfg_on(array $rows, $date)
    {
        $cur = null; foreach ($rows as $r) if ($r['effective_from'] <= $date && ($r['effective_to'] === '' || $r['effective_to'] >= $date)) $cur = $r;
        return $cur;
    }

    /* is the employee ROTATIONAL on $date (the employees the monthly Shift Allocation will list for that date); Regular = false */
    function cis_scfg_is_rotational($db, $pk, $date)
    {
        $r = cis_scfg_on(cis_scfg_rows($db, $pk), $date);
        return $r !== null && $r['kind'] === 'ROTATIONAL';
    }

    /* the staff_att_time rows that apply on $date (read only: the Regular timing, shown next to the configuration; attendance uses them) */
    function cis_scfg_att_time($db, $pk, $date)
    {
        $sid = (string)(int)$pk;
        $out = array();
        foreach (cis_shift_rows($db, "SELECT att_group, from_time, to_time, GROUP_CONCAT(days ORDER BY id SEPARATOR ', ') days FROM staff_att_time WHERE del = 1
                                      AND (staff_id = ? OR staff_id LIKE CONCAT(?, ',%') OR staff_id LIKE CONCAT('%,', ?) OR staff_id LIKE CONCAT('%,', ?, ',%'))
                                      AND from_date <= ? AND to_date >= ? GROUP BY att_group, from_time, to_time ORDER BY att_group", 'ssssss', array($sid, $sid, $sid, $sid, $date, $date)) as $r)
            $out[] = array('from_time' => substr((string)$r['from_time'], 0, 5), 'to_time' => substr((string)$r['to_time'], 0, 5), 'days' => (string)$r['days']);
        return $out;
    }

    /*
     * What can be chosen for a ROTATIONAL configuration of an employee with departments $depts, category $cat on date $date: the active
     * groups (home-department fit, number of their active shifts available to the employee) and their active patterns (eligible when every
     * shift day is). Read only.
     */
    function cis_scfg_options($db, array $depts, $cat, $date)
    {
        $dn = cis_shift_departments($db);
        $active = array_map('intval', array_column(cis_shift_rows($db, 'SELECT id FROM att_shift_master WHERE is_active = 1'), 'id'));
        $sc = cis_shift_scopes($db, $active);
        $elig = array(); foreach ($active as $i) $elig[$i] = cis_scfg_eligible($sc[$i], $depts, $cat);
        $groups = array();
        foreach (cis_shift_rows($db, 'SELECT * FROM att_shift_group WHERE is_active = 1 ORDER BY group_code') as $g) {
            $ids = array_map('intval', array_column(cis_shift_rows($db, 'SELECT s.shift_id FROM att_shift_group_shift s JOIN att_shift_master m ON m.id = s.shift_id WHERE s.group_id = ? AND m.is_active = 1', 'i', array((int)$g['id'])), 'shift_id'));
            $ok = array_values(array_filter($ids, function ($i) use ($elig) { return !empty($elig[$i]); }));
            $home = $g['dept_id'] === null || in_array((int)$g['dept_id'], $depts, true);
            $pats = array();
            foreach (cis_shift_rows($db, 'SELECT * FROM att_shift_pattern WHERE group_id = ? AND is_active = 1 ORDER BY pattern_code', 'i', array((int)$g['id'])) as $p) {
                $bad = cis_shift_rows($db, 'SELECT COUNT(*) n FROM att_shift_pattern_day d JOIN att_shift_master m ON m.id = d.shift_id WHERE d.pattern_id = ? AND (m.is_active = 0 OR d.shift_id NOT IN (' . ($ok ? implode(',', $ok) : '0') . '))', 'i', array((int)$p['id']));
                $pats[] = array('id' => (int)$p['id'], 'pattern_code' => (string)$p['pattern_code'], 'pattern_name' => (string)$p['pattern_name'], 'cycle_days' => (int)$p['cycle_days'],
                    'max_offset' => cis_spat_max_offset($p['cycle_days']), 'eligible' => (int)$bad[0]['n'] === 0 ? 1 : 0);
            }
            $groups[] = array('id' => (int)$g['id'], 'group_code' => (string)$g['group_code'], 'group_name' => (string)$g['group_name'], 'dept_name' => $g['dept_id'] === null ? '' : ($dn[(int)$g['dept_id']] ?? ''),
                'home_ok' => $home ? 1 : 0, 'shifts' => count($ids), 'eligible_shifts' => count($ok), 'patterns' => $pats);
        }
        return array('date' => $date, 'departments' => array_map(function ($d) use ($dn) { return $dn[$d] ?? ('#' . $d); }, $depts), 'groups' => $groups);
    }

    /* everything the panel shows for an existing employee (read only) */
    function cis_scfg_get($db, $pk, $today)
    {
        $st = cis_scfg_staff($db, $pk);
        if (!$st) return null;
        $pol = cis_scfg_policy($db, $st);
        $rows = cis_scfg_rows($db, $pk);
        $cur = cis_scfg_on($rows, $today);
        $win = $pol['usable'] ? cis_scfg_window($pol['payroll_start'], $today) : null;
        $last = $rows ? $rows[count($rows) - 1] : null;
        $relieved = $st['releaving_date'] !== null && $st['releaving_date'] <= $today;
        return array('staff' => array('id' => $st['id'], 'staff_code' => $st['staff_code'], 'staff_name' => $st['staff_name'], 'joined_date' => (string)$st['joined_date']),
            'policy' => $pol, 'window' => $win, 'editable' => $pol['usable'] && !$relieved, 'relieved' => $relieved ? 1 : 0,
            'rows' => $rows, 'current' => $cur, 'today_kind' => ($cur && $cur['kind'] === 'ROTATIONAL') ? 'ROTATIONAL' : 'REGULAR',
            'state' => cis_scfg_state($rows), 'att_time' => cis_scfg_att_time($db, $pk, $today),
            'cancellable_id' => ($last && $last['effective_from'] > $today) ? $last['id'] : null, 'today' => $today);
    }

    /* ------------------------------------------------------------------ validation */

    /*
     * Parse and check a request for employee $st on $today. $in: type (REGULAR | ROTATIONAL), effective_from, group_id, pattern_id, anchor,
     * offset, day_wise_ack, reason. Reads referenced rows with shared locks when $lock. Throws CisShiftError.
     */
    function cis_scfg_validate($db, array $st, array $pol, array $in, $today, $lock)
    {
        if (!$pol['usable']) throw new CisShiftError('period_unresolved', $pol['problem'] . ' Nothing was saved.');
        $err = array();
        $type = is_string($in['type'] ?? null) ? strtoupper(trim($in['type'])) : '';
        if (!in_array($type, array('REGULAR', 'ROTATIONAL'), true)) $err['type'] = 'Choose Regular or Rotational.';
        $e = cis_scfg_date($in['effective_from'] ?? null);
        if ($e === null) $err['effective_from'] = 'Enter the effective date as YYYY-MM-DD.';
        $reason = cis_shift_text($in['reason'] ?? '', 255);
        if ($reason === null) $err['reason'] = 'The reason can have at most 255 characters.';
        $id = function ($k) use ($in) { $v = $in[$k] ?? ''; if (is_int($v)) $v = (string)$v; return (is_string($v) && preg_match('/^[1-9][0-9]{0,9}$/', $v)) ? (int)$v : null; };
        $d = array('type' => $type, 'effective_from' => $e, 'reason' => (string)$reason, 'group_id' => null, 'pattern_id' => null, 'anchor' => null, 'offset' => 0);
        if ($type === 'ROTATIONAL') {
            $d['group_id'] = $id('group_id'); if ($d['group_id'] === null) $err['group_id'] = 'Choose the shift group.';
            $pv = $in['pattern_id'] ?? '';
            if ($pv !== '' && $pv !== null) { $d['pattern_id'] = $id('pattern_id'); if ($d['pattern_id'] === null) $err['pattern_id'] = 'Choose a rotation pattern or none.'; }
        }
        if ($err) throw new CisShiftError('invalid', 'Please correct the highlighted fields. Nothing was saved.', $err);
        // dates: the employee's own payroll periods, joining, relieving
        $win = cis_scfg_window($pol['payroll_start'], $today);
        if ($e < $win['from'] || $e > $win['to'])
            throw new CisShiftError('invalid', 'The effective date must lie between ' . date('d-m-Y', strtotime($win['from'])) . ' (start of the current payroll period of this employee) and ' . date('d-m-Y', strtotime($win['to'])) . '. Nothing was saved.',
                array('effective_from' => 'Allowed: ' . date('d-m-Y', strtotime($win['from'])) . ' to ' . date('d-m-Y', strtotime($win['to'])) . '.'));
        if ($st['joined_date'] !== null && $e < $st['joined_date']) throw new CisShiftError('invalid', 'The effective date is before the joining date (' . date('d-m-Y', strtotime($st['joined_date'])) . '). Nothing was saved.', array('effective_from' => 'Not before the joining date.'));
        if ($st['releaving_date'] !== null && $e >= $st['releaving_date']) throw new CisShiftError('invalid', 'The employee leaves on ' . date('d-m-Y', strtotime($st['releaving_date'])) . ': no new configuration from that date. Nothing was saved.', array('effective_from' => 'On or after the relieving date.'));
        if ($type !== 'ROTATIONAL') return $d;
        if ($pol['day_wise'] && ($in['day_wise_ack'] ?? '') !== '1')
            throw new CisShiftError('day_wise_ack', 'The attendance policy of this employee (' . $pol['policy_name'] . ') uses Day Wise attendance: shift timings do not change how attendance is counted. Tick the acknowledgement to save. Nothing was saved.', array('day_wise_ack' => 'Acknowledge the Day Wise attendance policy.'));
        $depts = cis_scfg_depts_on($db, $st['id'], $e);
        $sh = $lock ? ' LOCK IN SHARE MODE' : '';
        $g = cis_shift_rows($db, 'SELECT * FROM att_shift_group WHERE id = ?' . $sh, 'i', array($d['group_id']));
        if (!$g) throw new CisShiftError('invalid', 'The shift group does not exist. Nothing was saved.', array('group_id' => 'Unknown group.'));
        if ((int)$g[0]['is_active'] !== 1) throw new CisShiftError('inactive_group', 'Shift group ' . $g[0]['group_code'] . ' is inactive. Nothing was saved.', array('group_id' => 'Inactive group.'));
        if ($g[0]['dept_id'] !== null && !in_array((int)$g[0]['dept_id'], $depts, true))
            throw new CisShiftError('ineligible', 'Shift group ' . $g[0]['group_code'] . ' belongs to another department than this employee\'s on ' . date('d-m-Y', strtotime($e)) . '. Nothing was saved.', array('group_id' => 'Not this employee\'s department.'));
        $gs = cis_shift_rows($db, 'SELECT s.shift_id, m.is_active FROM att_shift_group_shift s JOIN att_shift_master m ON m.id = s.shift_id WHERE s.group_id = ?' . $sh, 'i', array($d['group_id']));
        $sc = cis_shift_scopes($db, array_map('intval', array_column($gs, 'shift_id')));
        $ok = array(); foreach ($gs as $x) if ((int)$x['is_active'] === 1 && cis_scfg_eligible($sc[(int)$x['shift_id']], $depts, $st['job_category'])) $ok[] = (int)$x['shift_id'];
        $d['group_code'] = $g[0]['group_code'];
        if ($d['pattern_id'] !== null) {
            $p = cis_shift_rows($db, 'SELECT * FROM att_shift_pattern WHERE id = ?' . $sh, 'i', array($d['pattern_id']));
            if (!$p) throw new CisShiftError('invalid', 'The rotation pattern does not exist. Nothing was saved.', array('pattern_id' => 'Unknown pattern.'));
            if ((int)$p[0]['group_id'] !== $d['group_id']) throw new CisShiftError('pattern_mismatch', 'Rotation pattern ' . $p[0]['pattern_code'] . ' belongs to another shift group. Nothing was saved.', array('pattern_id' => 'Not a pattern of this group.'));
            if ((int)$p[0]['is_active'] !== 1) throw new CisShiftError('inactive_pattern', 'Rotation pattern ' . $p[0]['pattern_code'] . ' is inactive. Nothing was saved.', array('pattern_id' => 'Inactive pattern.'));
            $bad = array_values(array_unique(array_column(cis_shift_rows($db, 'SELECT m.shift_code FROM att_shift_pattern_day d JOIN att_shift_master m ON m.id = d.shift_id WHERE d.pattern_id = ? AND (m.is_active = 0 OR d.shift_id NOT IN (' . ($ok ? implode(',', $ok) : '0') . ')) ORDER BY m.shift_code', 'i', array($d['pattern_id'])), 'shift_code')));
            if ($bad) throw new CisShiftError('ineligible', 'Rotation pattern ' . $p[0]['pattern_code'] . ' uses shifts that are inactive or not available to this employee: ' . implode(', ', $bad) . '. Nothing was saved.', array('pattern_id' => 'Uses: ' . implode(', ', $bad) . '.'));
            $anchor = cis_scfg_date($in['anchor'] ?? null) ?? (($in['anchor'] ?? '') === '' ? cis_scfg_monday($e) : null);
            if ($anchor === null || !cis_spat_is_monday($anchor)) throw new CisShiftError('invalid', 'The pattern anchor must be a Monday. Nothing was saved.', array('anchor' => 'Choose a Monday.'));
            $ov = $in['offset'] ?? ''; if (is_int($ov)) $ov = (string)$ov; if ($ov === '' || $ov === null) $ov = '0';   // no offset given = start on pattern day 1
            $max = cis_spat_max_offset($p[0]['cycle_days']);
            if (!is_string($ov) || !preg_match('/^[0-9]$/', $ov) || (int)$ov > $max) throw new CisShiftError('invalid', 'The week offset must be between 0 and ' . $max . ' for a ' . intdiv((int)$p[0]['cycle_days'], 7) . '-week pattern. Nothing was saved.', array('offset' => '0 to ' . $max . '.'));
            $d['anchor'] = $anchor; $d['offset'] = (int)$ov; $d['pattern_code'] = $p[0]['pattern_code'];
        } elseif (!$ok) {
            throw new CisShiftError('ineligible', 'Shift group ' . $g[0]['group_code'] . ' has no active shift available to this employee. Nothing was saved.', array('group_id' => 'No shift available to this employee.'));
        }
        return $d;
    }

    /* ------------------------------------------------------------------ writes */

    /*
     * Save a new configuration for employee $pk from its effective date. $state: the token the user loaded (null = a new employee: no rows may
     * exist). REGULAR is stored as a FIXED row (no group, no pattern) and only ends a rotation. Returns array('row' => new public row,
     * 'ended' => public row or null, 'batch'). $page: the profile page (history / log).
     */
    function cis_scfg_save($db, $pk, $state, array $in, array $actor, $today, $page)
    {
        $st = cis_scfg_staff($db, $pk);
        if (!$st) throw new CisShiftError('not_found', 'The employee does not exist.');
        $pol = cis_scfg_policy($db, $st);
        $batch = cis_sgrp_batch();
        mysqli_begin_transaction($db);
        try {
            $d = cis_scfg_validate($db, $st, $pol, $in, $today, true);             // referenced rows first (shared locks), then the employee's rows
            $rows = cis_scfg_rows($db, $pk, true);
            if (($state === null && $rows) || ($state !== null && $state !== cis_scfg_state($rows)))
                throw new CisShiftError('conflict', 'The shift configuration of this employee was changed by someone else in the meantime. Reload and try again. Nothing was saved.');
            $e = $d['effective_from'];
            $later = array_values(array_filter($rows, function ($r) use ($e) { return $r['effective_from'] >= $e; }));
            if ($later) throw new CisShiftError('overlap', 'A configuration already starts on ' . date('d-m-Y', strtotime($later[0]['effective_from'])) . ': a new one must start after it (or cancel that one first). Nothing was saved.', array('effective_from' => 'Must be after ' . date('d-m-Y', strtotime($later[count($later) - 1]['effective_from'])) . '.'));
            $cover = cis_scfg_on($rows, $e);
            if ($d['type'] === 'REGULAR' && (!$cover || $cover['kind'] === 'REGULAR'))
                throw new CisShiftError('no_change', 'The employee is already Regular on ' . date('d-m-Y', strtotime($e)) . ' (existing hospital duty timing, Att. Time): no configuration is needed. Nothing was saved.', array('type' => 'Already Regular.'));
            if ($cover && $cover['kind'] === 'ROTATIONAL' && $d['type'] === 'ROTATIONAL' && $cover['group_id'] === $d['group_id'] && $cover['pattern_id'] === $d['pattern_id']
                && $cover['pattern_anchor'] === (string)$d['anchor'] && $cover['pattern_offset_weeks'] === $d['offset'])
                throw new CisShiftError('no_change', 'This is already the employee\'s configuration on ' . date('d-m-Y', strtotime($e)) . '. Nothing was saved.');
            $lock = cis_plock_check($db, array($pk), array(array($e, CIS_PLOCK_OPEN_END)), false, true);
            if (!$lock['ok']) throw new CisShiftError('period_locked', $lock['message'], array('effective_from' => 'Locked or closed payroll period.'));
            $ended = null;
            if ($cover) {
                cis_sgrp_exec($db, 'UPDATE att_staff_schedule_cfg SET effective_to = ?, row_version = row_version + 1, updated_dt = NOW(), updated_by = ?, updated_ip = ? WHERE id = ?',
                    'sssi', array(cis_scfg_add_days($e, -1), $actor['user'], $actor['ip'], $cover['id']));
            }
            cis_sgrp_exec($db, 'INSERT INTO att_staff_schedule_cfg (staff_pk, schedule_type, shift_group_id, pattern_id, pattern_anchor, pattern_offset_weeks, effective_from, effective_to, reason,
                                row_version, created_dt, created_by, created_ip, updated_by, updated_ip) VALUES (?, ?, ?, ?, ?, ?, ?, NULL, ?, 1, NOW(), ?, ?, \'\', \'\')',
                'isiisissss', array((int)$pk, $d['type'] === 'ROTATIONAL' ? 'ROTATIONAL' : 'FIXED', $d['group_id'], $d['pattern_id'], $d['anchor'], $d['offset'], $e, $d['reason'], $actor['user'], $actor['ip']),
                array(1062 => array('overlap', 'A configuration starting on this date was saved by someone else in the meantime. Reload and try again. Nothing was saved.'),
                      1452 => array('invalid', 'A chosen group or pattern no longer exists. Reload and try again. Nothing was saved.')));
            $nid = (int)mysqli_insert_id($db);
            $after = cis_scfg_rows($db, $pk);
            $new = null; foreach ($after as $r) { if ($r['id'] === $nid) $new = $r; if ($cover && $r['id'] === $cover['id']) $ended = $r; }
            if ($cover) cis_scfg_history($db, $batch, $cover['id'], $pk, 'END', cis_scfg_view($cover), cis_scfg_view($ended), $actor, $d['reason'], $page);
            cis_scfg_history($db, $batch, $nid, $pk, 'CREATE', null, cis_scfg_view($new), $actor, $d['reason'], $page);
            mysqli_commit($db);
        } catch (Throwable $e2) {
            mysqli_rollback($db);
            throw $e2;
        }
        return array('row' => $new, 'ended' => $ended, 'batch' => $batch);
    }

    /* Cancel the employee's LATEST configuration while it starts after today (reason required); the row it ended is reopened. */
    function cis_scfg_cancel($db, $pk, $cfg_id, $state, $reason, array $actor, $today, $page)
    {
        $reason = cis_shift_text($reason, 255);
        if ($reason === null || $reason === '') throw new CisShiftError('invalid', 'Enter the reason for cancelling this configuration. Nothing was changed.', array('cancel_reason' => 'A reason is required.'));
        $st = cis_scfg_staff($db, $pk);
        if (!$st) throw new CisShiftError('not_found', 'The employee does not exist.');
        $pol = cis_scfg_policy($db, $st);
        if (!$pol['usable']) throw new CisShiftError('period_unresolved', $pol['problem'] . ' Nothing was changed.');
        $batch = cis_sgrp_batch();
        mysqli_begin_transaction($db);
        try {
            $rows = cis_scfg_rows($db, $pk, true);
            if ($state !== cis_scfg_state($rows)) throw new CisShiftError('conflict', 'The shift configuration of this employee was changed by someone else in the meantime. Reload and try again. Nothing was changed.');
            $last = $rows ? $rows[count($rows) - 1] : null;
            if (!$last || $last['id'] !== (int)$cfg_id) throw new CisShiftError('not_cancellable', 'Only the latest configuration of the employee can be cancelled. Nothing was changed.');
            if ($last['effective_from'] <= $today) throw new CisShiftError('not_cancellable', 'This configuration has already started (' . date('d-m-Y', strtotime($last['effective_from'])) . '): change it with a new configuration instead. Nothing was changed.');
            $lock = cis_plock_check($db, array($pk), array(array($last['effective_from'], CIS_PLOCK_OPEN_END)), false, true);
            if (!$lock['ok']) throw new CisShiftError('period_locked', $lock['message']);
            $prev = count($rows) > 1 ? $rows[count($rows) - 2] : null;
            $reopen = $prev && $prev['effective_to'] === cis_scfg_add_days($last['effective_from'], -1);
            cis_sgrp_exec($db, 'DELETE FROM att_staff_schedule_cfg WHERE id = ?', 'i', array($last['id']));
            if ($reopen) cis_sgrp_exec($db, 'UPDATE att_staff_schedule_cfg SET effective_to = ?, row_version = row_version + 1, updated_dt = NOW(), updated_by = ?, updated_ip = ? WHERE id = ?',
                'sssi', array($last['effective_to'] === '' ? null : $last['effective_to'], $actor['user'], $actor['ip'], $prev['id']));
            cis_scfg_history($db, $batch, $last['id'], $pk, 'CANCEL', cis_scfg_view($last), null, $actor, $reason, $page);
            if ($reopen) { $p2 = null; foreach (cis_scfg_rows($db, $pk) as $r) if ($r['id'] === $prev['id']) $p2 = $r; cis_scfg_history($db, $batch, $prev['id'], $pk, 'REOPEN', cis_scfg_view($prev), cis_scfg_view($p2), $actor, $reason, $page); }
            mysqli_commit($db);
        } catch (Throwable $e) {
            mysqli_rollback($db);
            throw $e;
        }
        return array('cancelled' => $last, 'reopened' => $reopen ? $prev['id'] : null, 'batch' => $batch);
    }

    /* the latest history rows of an employee's configuration */
    function cis_scfg_history_list($db, $pk, $limit = 50)
    {
        $out = array();
        foreach (cis_shift_rows($db, "SELECT entity_id, action, before_json, after_json, reason, changed_by, changed_dt FROM att_shift_audit_log WHERE entity = 'CFG' AND staff_pk = ? ORDER BY id DESC LIMIT " . (int)$limit, 'i', array((int)$pk)) as $r)
            $out[] = array('cfg_id' => (int)$r['entity_id'], 'action' => $r['action'], 'before' => json_decode((string)$r['before_json'], true), 'after' => json_decode((string)$r['after_json'], true), 'reason' => (string)$r['reason'], 'changed_by' => $r['changed_by'], 'changed_dt' => $r['changed_dt']);
        return $out;
    }

    /* ------------------------------------------------------------------ the add-profile integration */

    /*
     * Called by staff_profile_add.php AFTER the employee row (and its designation) was created successfully. $post: the posted shcfg_* fields.
     * Regular (the default) creates NO row. Never throws and never touches the employee record: returns array('status' => 'none' | 'saved' |
     * 'failed', 'message' => text).
     */
    function cis_scfg_after_add($db, $pk, array $post, array $actor, $today)
    {
        $type = is_string($post['shcfg_type'] ?? null) ? strtoupper(trim($post['shcfg_type'])) : '';
        if ($type !== 'ROTATIONAL') return array('status' => 'none', 'message' => '');
        $page = 'staff_profile_add.php';
        try {
            if (!cis_scfg_installed($db)) throw new CisShiftError('not_installed', 'The shift configuration tables are not available (database update 009 has not been applied).');
            if (!cis_admin_page_allowed($page, true)) throw new CisShiftError('denied', 'You do not have the right to set shift configurations.');
            if (!cis_plock_csrf_ok()) throw new CisShiftError('csrf', 'The form had expired.');
            $in = array('type' => 'ROTATIONAL');
            foreach (array('effective_from', 'group_id', 'pattern_id', 'anchor', 'offset', 'day_wise_ack', 'reason') as $k) $in[$k] = $post['shcfg_' . $k] ?? '';
            $r = cis_scfg_save($db, $pk, null, $in, $actor, $today, $page);
            cis_shift_audit('Shift configuration', 'Successful', array('staff_pk' => (int)$pk, 'batch' => $r['batch'], 'after' => cis_scfg_view($r['row'])), $page);
            return array('status' => 'saved', 'message' => 'Shift configuration saved: ' . cis_scfg_label($r['row']) . ' from ' . date('d-m-Y', strtotime($r['row']['effective_from'])) . '.');
        } catch (Throwable $e) {
            $code = $e instanceof CisShiftError ? $e->kind : 'error';
            if (!($e instanceof CisShiftError)) error_log('cis_scfg_after_add: ' . get_class($e) . ' ' . $e->getMessage());
            cis_shift_audit('Shift configuration', $code === 'csrf' ? 'Failed' : 'Unsuccessful', array('staff_pk' => (int)$pk, 'code' => $code), $page);
            $msg = $e instanceof CisShiftError ? $e->getMessage() : 'The shift configuration could not be saved.';
            if ($code === 'period_unresolved' && strpos($msg, CIS_SCFG_UNSAFE_PERIOD) !== false)     // payroll_start above 28: the required message, nothing assumed
                return array('status' => 'failed', 'message' => 'The employee was added as Regular, but the Rotational configuration was NOT saved: ' . CIS_SCFG_UNSAFE_PERIOD);
            if ($code === 'period_unresolved')     // the policy is set through the existing workflow, not here: say so, then where to finish
                return array('status' => 'failed', 'message' => 'The employee was added as Regular, but the Rotational configuration was NOT saved: this employee has no valid attendance (payroll) policy, so no payroll period can be determined. Assign a valid attendance policy through the existing attendance-policy workflow first, then set Rotational in Edit Profile > Shift Configuration.');
            return array('status' => 'failed', 'message' => 'The employee was added as Regular, but the Rotational configuration was NOT saved: ' . str_replace(' Nothing was saved.', '', $msg) . ' Complete it in Edit Profile > Shift Configuration.');
        }
    }

    function cis_scfg_label(array $r)
    {
        if ($r['kind'] === 'ROTATIONAL') return 'Rotational, group ' . $r['group_code'] . ($r['pattern_code'] !== '' ? ', pattern ' . $r['pattern_code'] . ' (anchor ' . date('d-m-Y', strtotime($r['pattern_anchor'])) . ', week offset ' . $r['pattern_offset_weeks'] . ')' : ', no pattern');
        return 'Regular (existing hospital duty timing, Att. Time)';
    }

    /* the panel for a profile page; never breaks the page (any problem shows a short note instead) */
    function cis_scfg_profile_panel($mode, $pk)
    {
        try {
            return cis_scfg_panel($mode, (int)$pk, cis_scfg_installed($GLOBALS['__CIS_MYSQLI']));
        } catch (Throwable $e) {
            error_log('cis_scfg_profile_panel: ' . get_class($e) . ' ' . $e->getMessage());
            return '<div class="col-sm-6 student_container"><section class="panel"><header class="panel-heading">Shift Configuration</header><div class="panel-body"><p class="text-muted">Shift configuration could not be loaded.</p></div></section></div>';
        }
    }

    /*
     * The panel's HTML (static parts only; the script fills it). Two shift types only: Regular (existing hospital duty timing) and Rotational.
     * $mode 'add': inputs are named shcfg_* and posted with the profile form, the CSRF field is included, Regular is preselected (no row);
     * 'edit': inputs have NO name (the legacy Update never sends them) and the panel saves through its own endpoint.
     */
    function cis_scfg_panel($mode, $pk, $installed)
    {
        $e = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
        $n = function ($k) use ($mode) { return $mode === 'add' ? ' name="shcfg_' . $k . '"' : ''; };
        $h = '<div class="col-sm-6 student_container scfg-wrap"><section class="panel scfg" id="scfg" data-mode="' . $e($mode) . '" data-staff="' . (int)$pk . '" data-csrf="' . $e(cis_plock_csrf_token()) . '">'
           . '<header class="panel-heading">Shift Configuration</header><div class="panel-body">';
        if (!$installed) return $h . '<p class="text-muted">Shift configuration is not available yet (database update 009 has not been applied).</p></div></section></div>';
        $h .= '<div class="alert scfg-msg" role="status" aria-live="polite" hidden></div>'
           . '<div class="scfg-current" data-part="current"></div>'
           . ($mode === 'add' ? cis_plock_csrf_field() : '')
           . '<div class="scfg-form" data-part="form">'
           . '<div class="scfg-row"><label class="scfg-label" for="scfg-type">Shift type</label><select class="form-control input-sm" id="scfg-type"' . $n('type') . '>'
           . ($mode === 'edit' ? '<option value="">Choose…</option>' : '')
           . '<option value="REGULAR"' . ($mode === 'add' ? ' selected' : '') . '>Regular - existing hospital duty timing (Att. Time)</option>'
           . '<option value="ROTATIONAL">Rotational - Shift Group and Rotation Pattern</option>'
           . '</select><span class="scfg-err" data-for="type"></span></div>'
           . '<div class="scfg-row" data-show="' . ($mode === 'add' ? 'ROTATIONAL' : 'ANY') . '"><label class="scfg-label" for="scfg-from">Effective from</label><input type="date" class="form-control input-sm" id="scfg-from"' . $n('effective_from') . '><span class="scfg-err" data-for="effective_from"></span><span class="help-block scfg-window" data-part="window"></span></div>'
           . '<div class="scfg-row" data-show="ROTATIONAL"><label class="scfg-label" for="scfg-group">Shift group</label><select class="form-control input-sm" id="scfg-group"' . $n('group_id') . '></select><span class="scfg-err" data-for="group_id"></span></div>'
           . '<div class="scfg-row" data-show="ROTATIONAL"><label class="scfg-label" for="scfg-pattern">Rotation pattern</label><select class="form-control input-sm" id="scfg-pattern"' . $n('pattern_id') . '></select><span class="scfg-err" data-for="pattern_id"></span></div>'
           . '<div class="scfg-row scfg-inline" data-show="PATTERN"><label class="scfg-label" for="scfg-anchor">Anchor Monday</label><input type="date" class="form-control input-sm" id="scfg-anchor"' . $n('anchor') . '><span class="scfg-err" data-for="anchor"></span>'
           . '<label class="scfg-label" for="scfg-offset">Week offset</label><select class="form-control input-sm" id="scfg-offset"' . $n('offset') . '></select><span class="scfg-err" data-for="offset"></span></div>'
           . '<div class="scfg-row" data-show="' . ($mode === 'add' ? 'ROTATIONAL' : 'ANY') . '"><label class="scfg-label" for="scfg-reason">Reason / note</label><input class="form-control input-sm" id="scfg-reason" maxlength="255"' . $n('reason') . '><span class="scfg-err" data-for="reason"></span></div>'
           . '<div class="scfg-row scfg-daywise" data-part="daywise" hidden><label><input type="checkbox" id="scfg-ack" value="1"' . $n('day_wise_ack') . '> <span data-part="daywise-text"></span></label><span class="scfg-err" data-for="day_wise_ack"></span></div>'
           . '<p class="help-block scfg-note" data-part="regular-note">Regular: the employee keeps the existing hospital duty timing (Att. Time) - nothing else to set.</p>'
           . '<p class="help-block scfg-note">Shift configuration is for scheduling only: attendance, late marks, LOP, leave and payroll keep using the attendance timing (Att. Time).</p>'
           . ($mode === 'edit' ? '<button type="button" class="btn btn-sm scfg-btn-save" data-act="save">Save shift configuration</button>' : '')
           . '</div>'
           . ($mode === 'edit' ? '<div class="scfg-history" data-part="rows"></div>' : '')
           . '</div></section></div>';
        return $h;
    }
}
