<?PHP
/*
 * Monthly Staff Shift Scheduling - shared library, part 5: STAFF SHIFT and DUTY PLANNING (table att_staff_shift_day of database update 012;
 * pages att_staff_shift.php - the Staff Shift calendar of one employee and Shift Edit by individual (date range) - and att_shift_allocation.php
 * - Shift Allocation, the monthly Duty Planning grid of a department's Rotational employees).
 * Builds on att_shift_alloc_lib.php (account scope, departments, holidays) and the libraries it loads (Shift Master, configurations,
 * payroll periods and locks), which are not changed.
 *
 * Rules
 *   - any ACTIVE Shift Master shift, a weekly off, or nothing (CLEARED) can be assigned to an active employee the account may see (Global:
 *     everybody; Limit: the dept_authentication.dept_staff list when populated - cis_salc_scope()) on a date the employee is ROTATIONAL
 *     (Employee Profile > Shift Configuration, att_staff_schedule_cfg). Every employee can be viewed;
 *   - a date is NOT editable when: the employee is not Rotational on it (Regular: the existing college attendance working hours apply; an
 *     assignment saved earlier is kept as history, read only); the employee is not employed on it; the employee's payroll period cannot be
 *     determined safely (CIS_SCFG_UNSAFE_PERIOD); the period is locked (Attendance Lock) or closed (Payroll Close) or its state cannot be
 *     verified - cis_plock_check(..., true), Global included; the date has a day of the earlier group-based Shift Allocation (010, not
 *     CLEARED) - kept as history, read only;
 *   - what a date shows: earlier Shift Allocation day (010) > Staff Shift / Duty Planning assignment > holiday (attendance precedence,
 *     cis_salc_holiday) > unassigned.
 *     The Regular duty timing (Staff Working Time, staff_att_time) is shown for information only;
 *   - a change is planned first (nothing written) and saved only with the plan's token: whatever changed in the meantime makes the save a
 *     conflict. Existing assignments are kept unless "replace" is asked (the Duty Planning grid always replaces the cells the user changed);
 *     dates of other employees and other dates are never touched. Rows are never deleted: removing an assignment makes it CLEARED;
 *   - a reason is required when a changed date is before the server date; every change is written to att_shift_audit_log (before / after,
 *     with the page it was made on) and log_tb (by the endpoint).
 * Nothing in attendance, late marks, LOP, leave, payroll or the Individual Calendar reads att_staff_shift_day.
 * KNOWN LIMITATION: the Shift Master's "in use" check (cis_shift_usage(), att_shift_lib.php - frozen Phase 3 code, not changed) does not
 * count att_staff_shift_day, so a shift's start / end time and break can still be edited after it was assigned here; the assignments then
 * show the new times. A referenced shift cannot be deleted (foreign key). To be addressed separately (docs/staff-shift-module.md).
 * Time stamps: created_dt / updated_dt are UTC (UTC_TIMESTAMP()), as in the tables of 010; att_shift_audit_log keeps its server-time convention.
 */
require_once(__DIR__ . '/att_shift_alloc_save_lib.php');

if (!function_exists('cis_sst_installed')) {

    define('CIS_SST_PAGE', 'att_staff_shift.php');
    define('CIS_SST_MAX_STAFF', 200);
    define('CIS_SST_MAX_DAYS', 62);

    /* the table of database update 012 (and 008 - 010, which the page builds on) */
    function cis_sst_installed($db)
    {
        try {
            if (!cis_salc_installed($db)) return false;
            $r = cis_shift_rows($db, "SELECT COUNT(*) n FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_shift_day'");
            return (int)$r[0]['n'] === 1;
        } catch (Throwable $e) {
            return false;
        }
    }

    function cis_sst_not_installed() { return new CisShiftError('not_installed', 'The Staff Shift table is not available (database update 012 has not been applied). Please contact the system administrator.'); }

    /* ------------------------------------------------------------------ months and periods */

    /* the organisation's (first usable) payroll start, null when no policy has a start of 1 .. 28 */
    function cis_sst_org_start($db)
    {
        $s = array_values(array_filter(cis_plock_org_starts($db), function ($x) { return $x >= 1 && $x <= 28; }));
        sort($s);
        return $s ? (int)$s[0] : null;
    }

    /* the dates of the department grid of payroll month $ref: the organisation's payroll period, else the calendar month */
    function cis_sst_grid_range($db, $ref)
    {
        $ps = cis_sst_org_start($db);
        if ($ps === null) return array(date('Y-m-01', strtotime($ref)), date('Y-m-t', strtotime($ref)), null);
        $p = cis_plock_period_range($ref, $ps);
        return array($p[0], $p[1], $ps);
    }

    /* 'YYYY-MM' (or 'YYYY-MM-01') -> array(first, last day of that calendar month); null when invalid */
    function cis_sst_month($v)
    {
        $ref = cis_salc_month_ref((string)$v);
        return $ref === null ? null : array($ref, date('Y-m-t', strtotime($ref)));
    }

    /* ------------------------------------------------------------------ staff */

    function cis_sst_departments($db, array $scope) { return cis_salc_departments($db, $scope, date('Y-m-01')); }

    /*
     * Employees with a designation in department $dept overlapping $from .. $to, not relieved before $from, visible to the account.
     * $q: code or name contains. Returns a list of staff_pk, staff_code, staff_name, designation (latest in the department), rotational (1 when
     * Rotational on at least one date of $from .. $to), sorted by code. $rotational_only: only those employees (Duty Planning).
     */
    function cis_sst_staff($db, array $scope, $dept, $from, $to, $q = '', $rotational_only = false)
    {
        $deps = cis_sst_departments($db, $scope);
        $dept = (int)$dept;
        if (!isset($deps[$dept])) {
            if ($scope['restricted'] && isset(cis_shift_departments($db)[$dept])) throw new CisShiftError('denied', 'You do not have access to this department.');
            throw new CisShiftError('invalid', 'Choose a department.');
        }
        $rows = cis_shift_rows($db, "SELECT P.id, P.staff_id, P.staff_title, P.staff_name, P.staff_initial, D.from_date, G.name desg
              FROM staff_designation_tb D JOIN staff_profile_tb P ON P.id = D.staff_id AND P.del = 1 LEFT JOIN staff_desg_master G ON G.id = D.designation
             WHERE D.del = 1 AND D.department = ? AND D.from_date <= ? AND (D.to_date >= ? OR D.to_date = '0000-00-00' OR D.to_date IS NULL)
               AND (P.releaving_date = '0000-00-00' OR P.releaving_date IS NULL OR P.releaving_date >= ?)
             ORDER BY P.id, D.from_date DESC", 'isss', array($dept, $to, $from, $from));
        $q = trim((string)$q); $out = array();
        foreach ($rows as $r) {
            $pk = (int)$r['id'];
            if (isset($out[$pk]) || !cis_salc_in_scope($scope, $pk)) continue;
            $name = cis_scfg_display_name($r['staff_title'], $r['staff_name'], $r['staff_initial']);
            if ($q !== '' && stripos((string)$r['staff_id'], $q) === false && stripos($name, $q) === false) continue;
            $out[$pk] = array('staff_pk' => $pk, 'staff_code' => (string)$r['staff_id'], 'staff_name' => $name, 'designation' => trim((string)$r['desg']), 'department' => $deps[$dept]);
        }
        $rot = cis_sst_rotational($db, array_keys($out), $from, $to);
        foreach ($out as $pk => $r) {
            $out[$pk]['rotational'] = isset($rot[$pk]) ? 1 : 0;
            if ($rotational_only && !isset($rot[$pk])) unset($out[$pk]);
        }
        $out = array_values($out);
        usort($out, function ($a, $b) { return strcmp($a['staff_code'], $b['staff_code']) ?: $a['staff_pk'] - $b['staff_pk']; });
        return $out;
    }

    /*
     * The Rotational periods of employees $pks overlapping $from .. $to: pk => list of array(from, to) ('' = open end); employees without one
     * are left out (Regular). $lock: read with a shared lock inside the caller's transaction, so a configuration cannot change before the commit.
     */
    function cis_sst_rotational($db, array $pks, $from, $to, $lock = false)
    {
        $pks = array_values(array_unique(array_map('intval', $pks)));
        $out = array();
        foreach (array_chunk($pks, 500) as $c) {
            $sql = "SELECT staff_pk, effective_from, effective_to FROM att_staff_schedule_cfg WHERE schedule_type = 'ROTATIONAL' AND staff_pk IN (" . cis_shift_in(count($c)) . ")
                       AND effective_from <= ? AND (effective_to IS NULL OR effective_to >= ?) ORDER BY staff_pk, effective_from";
            $args = array_merge($c, array($to, $from));
            $rows = $lock ? cis_salc_lock_rows($db, $sql . ' LOCK IN SHARE MODE', str_repeat('i', count($c)) . 'ss', $args) : cis_shift_rows($db, $sql, str_repeat('i', count($c)) . 'ss', $args);
            foreach ($rows as $r) $out[(int)$r['staff_pk']][] = array((string)$r['effective_from'], (string)($r['effective_to'] ?? ''));
        }
        return $out;
    }

    /* is date $d inside one of the periods of cis_sst_rotational() */
    function cis_sst_is_rotational_on(array $periods, $d)
    {
        foreach ($periods as $p) if ($p[0] <= $d && ($p[1] === '' || $p[1] >= $d)) return true;
        return false;
    }

    /* ------------------------------------------------------------------ shifts */

    /* the active shifts (the choices) and the shifts $ids (what saved days show), public form without scope rows: id => shift */
    function cis_sst_shift_map($db, array $ids)
    {
        $o = array();
        foreach (cis_shift_list($db, 'active') as $s) $o[$s['id']] = $s;
        $missing = array_values(array_diff(array_unique(array_map('intval', $ids)), array_keys($o)));
        foreach (cis_salc_shifts($db, $missing) as $id => $s) $o[(int)$id] = $s;
        foreach ($o as $id => $s) {
            $sc = $s['scope'] ?? array('DEPT' => $s['dept_ids'] ?? array(), 'CATEGORY' => $s['category_ids'] ?? array());
            $o[$id] = array('id' => (int)$s['id'], 'shift_code' => $s['shift_code'], 'shift_name' => $s['shift_name'], 'shift_type' => $s['shift_type'],
                'start_time' => $s['start_time'], 'end_time' => $s['end_time'], 'break_minutes' => (int)$s['break_minutes'], 'crosses_midnight' => (int)$s['crosses_midnight'],
                'display_color' => $s['display_color'], 'is_active' => (int)$s['is_active'], 'scope' => $sc);
        }
        return $o;
    }

    function cis_sst_shifts_public(array $map) { return array_map(function ($s) { unset($s['scope']); return $s; }, $map); }

    /* ------------------------------------------------------------------ days */

    /*
     * The state of every date $from .. $to of employees $pks (active, not deleted) on server date $today:
     * pk => array('staff' => cis_scfg_staff() form, 'policy' => ..., 'cells' => date => cell). A cell:
     *   date, holiday (cis_salc_holiday), alloc (Shift Allocation day: kind, shift_id, dept_id) | null, value (Staff Shift assignment, not
     *   CLEARED: kind, shift_id, note, version, updated) | null, row (the stored row incl. CLEARED: id, version) | null, regular (Staff Working
     *   Time of that weekday: list of from - to), status SHIFT | WEEKLY_OFF | HOLIDAY | UNASSIGNED | NOT_EMPLOYED, source ALLOCATION |
     *   STAFF_SHIFT | '', shift_id, rotational 0 | 1 (the employee is Rotational on that date), editable 0 | 1, reasons, past 0 | 1.
     * $lock = true: the stored Staff Shift rows are read with FOR UPDATE and the Rotational configurations with a shared lock (inside the
     * caller's transaction).
     */
    function cis_sst_days($db, array $pks, $from, $to, $today, $lock = false)
    {
        $pks = array_values(array_unique(array_map('intval', $pks)));
        $out = array();
        if (!$pks) return $out;
        $dates = cis_salc_dates($from, $to);
        $staff = array();
        foreach (array_chunk($pks, 500) as $c)
            foreach (cis_shift_rows($db, 'SELECT id, job_category FROM staff_profile_tb WHERE del = 1 AND id IN (' . cis_shift_in(count($c)) . ')', str_repeat('i', count($c)), $c) as $r) {
                $st = cis_scfg_staff($db, (int)$r['id']);
                if ($st) $staff[(int)$r['id']] = $st + array('job_raw' => $r['job_category']);
            }
        $have = array_keys($staff);
        if (!$have) return $out;
        $in = cis_shift_in(count($have)); $ti = str_repeat('i', count($have));
        $alloc = array(); $mine = array(); $att = array();
        foreach (cis_shift_rows($db, "SELECT staff_pk, duty_date, day_kind, shift_id, dept_id FROM att_shift_schedule_day WHERE staff_pk IN ($in) AND duty_date BETWEEN ? AND ? AND day_kind <> 'CLEARED'", $ti . 'ss', array_merge($have, array($from, $to))) as $r)
            $alloc[(int)$r['staff_pk']][(string)$r['duty_date']] = array('kind' => $r['day_kind'], 'shift_id' => $r['shift_id'] === null ? null : (int)$r['shift_id'], 'dept_id' => (int)$r['dept_id']);
        $sql = "SELECT id, staff_pk, duty_date, day_kind, shift_id, note, row_version, created_dt, created_by, updated_dt, updated_by FROM att_staff_shift_day WHERE staff_pk IN ($in) AND duty_date BETWEEN ? AND ? ORDER BY staff_pk, duty_date";
        $rows = $lock ? cis_salc_lock_rows($db, $sql . ' FOR UPDATE', $ti . 'ss', array_merge($have, array($from, $to))) : cis_shift_rows($db, $sql, $ti . 'ss', array_merge($have, array($from, $to)));
        foreach ($rows as $r) $mine[(int)$r['staff_pk']][(string)$r['duty_date']] = $r;
        $set = array_flip(array_map('strval', $have));
        foreach (cis_shift_rows($db, 'SELECT staff_id, days, from_date, to_date, from_time, to_time FROM staff_att_time WHERE del = 1 AND from_date <= ? AND to_date >= ?', 'ss', array($to, $from)) as $r)
            foreach (explode(',', (string)$r['staff_id']) as $sid)
                if (isset($set[$sid])) $att[(int)$sid][] = $r;
        $src = cis_salc_holiday_sources($db, $from, $to);
        $rot = cis_sst_rotational($db, $have, $from, $to, $lock);

        foreach ($staff as $pk => $st) {
            $pol = cis_scfg_policy($db, $st);
            $locks = array();      // payroll month => cis_plock_check() result of the employee's period
            $cells = array();
            foreach ($dates as $d) {
                $why = array();
                $employed = !(($st['joined_date'] !== null && $st['joined_date'] > $d) || ($st['releaving_date'] !== null && $st['releaving_date'] < $d));
                if (!$employed) $why[] = 'not_employed';
                $is_rot = cis_sst_is_rotational_on($rot[$pk] ?? array(), $d);
                if ($employed && !$is_rot) $why[] = 'not_rotational';
                if (!$pol['usable']) $why[] = 'period_unsafe';
                else {
                    $ref = cis_payroll_month_ref_for_date($d, $pol['payroll_start']);
                    if (!isset($locks[$ref])) {
                        $p = cis_plock_period_range($ref, $pol['payroll_start']);
                        $locks[$ref] = cis_plock_check($db, array($pk), array($p), false, true);
                    }
                    if (!$locks[$ref]['ok']) $why[] = 'period_' . $locks[$ref]['state'];
                }
                $a = $alloc[$pk][$d] ?? null;
                if ($a) $why[] = 'allocation';
                $hol = cis_salc_holiday($src, $pk, $st['job_raw'], $d);
                $row = $mine[$pk][$d] ?? null;
                $val = ($row && $row['day_kind'] !== 'CLEARED') ? array('kind' => $row['day_kind'], 'shift_id' => $row['shift_id'] === null ? null : (int)$row['shift_id'], 'note' => (string)$row['note'],
                    'version' => (int)$row['row_version'], 'updated_by' => (string)($row['updated_by'] !== '' ? $row['updated_by'] : $row['created_by']), 'updated_dt' => (string)($row['updated_dt'] ?? $row['created_dt'])) : null;
                $wd = strtolower(date('l', strtotime($d)));
                $reg = array();
                foreach ($att[$pk] ?? array() as $t)
                    if ((string)$t['from_date'] <= $d && (string)$t['to_date'] >= $d && strtolower(trim((string)$t['days'])) === $wd) $reg[] = substr((string)$t['from_time'], 0, 5) . '-' . substr((string)$t['to_time'], 0, 5);
                $eff = $a ?: $val;
                $status = !$employed ? 'NOT_EMPLOYED' : ($eff ? $eff['kind'] : ($hol['is_holiday'] ? 'HOLIDAY' : 'UNASSIGNED'));
                $cells[$d] = array('date' => $d, 'holiday' => $hol, 'alloc' => $a, 'value' => $val, 'row' => $row ? array('id' => (int)$row['id'], 'version' => (int)$row['row_version']) : null,
                    'regular' => array_values(array_unique($reg)), 'status' => $status, 'source' => $a ? 'ALLOCATION' : ($val ? 'STAFF_SHIFT' : ''),
                    'shift_id' => $eff && $eff['kind'] === 'SHIFT' ? $eff['shift_id'] : null, 'rotational' => $is_rot ? 1 : 0, 'editable' => $why ? 0 : 1, 'reasons' => array_values(array_unique($why)), 'past' => $d < $today ? 1 : 0);
            }
            $out[$pk] = array('staff' => $st, 'policy' => $pol, 'cells' => $cells);
        }
        return $out;
    }

    /* the shift ids a set of days shows */
    function cis_sst_day_shift_ids(array $days)
    {
        $ids = array();
        foreach ($days as $e) foreach ($e['cells'] as $c) { if ($c['shift_id']) $ids[] = $c['shift_id']; if ($c['value'] && $c['value']['shift_id']) $ids[] = $c['value']['shift_id']; }
        return array_values(array_unique($ids));
    }

    /* a cell in the form the page receives */
    function cis_sst_cell_public(array $c)
    {
        unset($c['row']);
        $c['holiday'] = array('state' => $c['holiday']['state'], 'is_holiday' => $c['holiday']['is_holiday'], 'label' => $c['holiday']['label']);
        return $c;
    }

    /* the user-facing text of a reason code */
    function cis_sst_reason_text($code)
    {
        $t = array('not_employed' => 'The employee is not employed on this date.', 'period_unsafe' => CIS_SCFG_UNSAFE_PERIOD,
            'not_rotational' => 'The employee is Regular on this date (existing college attendance working hours): only Rotational employees can be planned.',
            'period_locked' => 'The payroll period is locked (Attendance Lock).', 'period_closed' => 'The payroll period is closed (Payroll Close).',
            'period_unverified' => 'The lock status of the payroll period cannot be verified.', 'period_unresolved' => 'The payroll period of this employee cannot be determined.',
            'allocation' => 'This date has an entry of the earlier group-based Shift Allocation, kept as history; it cannot be changed here.', 'not_found' => 'The employee is not active or not available.');
        return $t[$code] ?? 'This date cannot be changed.';
    }

    /* ------------------------------------------------------------------ reads for the page */

    /* the calendar month $month ('YYYY-MM') of employee $pk */
    function cis_sst_calendar($db, array $scope, $pk, $month, $today)
    {
        if (!cis_sst_installed($db)) throw cis_sst_not_installed();
        $m = cis_sst_month($month);
        if ($m === null) throw new CisShiftError('invalid', 'Choose a month.');
        $pk = (int)$pk;
        if ($pk <= 0 || !cis_scfg_staff($db, $pk)) throw new CisShiftError('not_found', 'The employee was not found or is not active.');
        if (!cis_salc_in_scope($scope, $pk)) throw new CisShiftError('denied', 'You do not have access to this employee.');
        $days = cis_sst_days($db, array($pk), $m[0], $m[1], $today);
        $e = $days[$pk];
        $count = array('SHIFT' => 0, 'WEEKLY_OFF' => 0, 'HOLIDAY' => 0, 'UNASSIGNED' => 0, 'NOT_EMPLOYED' => 0);
        foreach ($e['cells'] as $c) $count[$c['status']]++;
        $deps = cis_shift_departments($db); $dn = array();
        foreach (cis_scfg_depts_on($db, $pk, min(max($today, $m[0]), $m[1])) as $d) if (isset($deps[$d])) $dn[] = $deps[$d];
        $map = cis_sst_shift_map($db, cis_sst_day_shift_ids($days));
        return array('staff' => array('staff_pk' => $pk, 'staff_code' => $e['staff']['staff_code'], 'staff_name' => $e['staff']['staff_name'], 'departments' => $dn,
                'policy' => $e['policy']['policy_name'], 'rotational' => cis_scfg_is_rotational($db, $pk, $today) ? 1 : 0),
            'month' => substr($m[0], 0, 7), 'from' => $m[0], 'to' => $m[1], 'today' => $today, 'counts' => $count,
            'cells' => array_values(array_map('cis_sst_cell_public', $e['cells'])), 'shifts' => cis_sst_shifts_public($map), 'departments' => $deps);
    }

    /*
     * The Duty Planning grid of payroll month $ref: the department's employees who are Rotational on at least one date of the organisation's
     * payroll period x the dates of that period (dates on which an employee is not Rotational are read only).
     */
    function cis_sst_grid($db, array $scope, $dept, $ref, $q, $today)
    {
        if (!cis_sst_installed($db)) throw cis_sst_not_installed();
        $ref = cis_salc_month_ref((string)$ref);
        if ($ref === null) throw new CisShiftError('invalid', 'Choose a month and year.');
        list($from, $to, $ps) = cis_sst_grid_range($db, $ref);
        $list = cis_sst_staff($db, $scope, $dept, $from, $to, $q, true);
        if (count($list) > CIS_SST_MAX_STAFF) throw new CisShiftError('invalid', 'The department has more than ' . CIS_SST_MAX_STAFF . ' Rotational employees: narrow the list with the employee search.');
        $days = cis_sst_days($db, array_column($list, 'staff_pk'), $from, $to, $today);
        $rows = array();
        foreach ($list as $s) {
            $e = $days[$s['staff_pk']] ?? null;
            if (!$e) continue;
            $rows[] = $s + array('cells' => array_values(array_map(function ($c) {
                return array('date' => $c['date'], 'status' => $c['status'], 'source' => $c['source'], 'shift_id' => $c['shift_id'], 'value' => $c['value'], 'alloc' => $c['alloc'], 'rotational' => $c['rotational'],
                    'holiday' => $c['holiday']['is_holiday'] ? $c['holiday']['label'] : '', 'regular' => $c['regular'], 'editable' => $c['editable'], 'reasons' => $c['reasons'], 'past' => $c['past']);
            }, $e['cells'])));
        }
        $map = cis_sst_shift_map($db, cis_sst_day_shift_ids($days));
        return array('department' => array('id' => (int)$dept, 'name' => cis_sst_departments($db, $scope)[(int)$dept]), 'payroll_month' => $ref,
            'month_label' => date('F Y', strtotime($ref)), 'payroll_start' => $ps, 'from' => $from, 'to' => $to, 'dates' => cis_salc_dates($from, $to), 'today' => $today,
            'rows' => $rows, 'shifts' => cis_sst_shifts_public($map));
    }

    /* ------------------------------------------------------------------ plan and save */

    /*
     * The request of a change: array('cells' => list of array(staff_pk, date, kind SHIFT | WEEKLY_OFF | CLEARED, shift_id), 'replace' => bool,
     * 'reason' => text, 'token' => text, 'from', 'to'). Two forms:
     *   mode = range: staff_ids[] (1 .. 200), from_date, to_date (at most 62 days), weekdays[] (0 = Sunday .. 6; none = every day),
     *                 value (a shift id | OFF | CLEAR), replace (1 = existing assignments are replaced; otherwise they are kept)
     *   mode = cells: cells = JSON list of {staff_pk, date, value} (the department grid: the cells the user changed; always replaces)
     */
    function cis_sst_parse(array $post)
    {
        $val = function ($v) {
            $v = is_string($v) || is_int($v) ? trim((string)$v) : '';
            if ($v === 'OFF') return array('WEEKLY_OFF', null);
            if ($v === 'CLEAR') return array('CLEARED', null);
            if (preg_match('/^[1-9][0-9]{0,9}$/', $v)) return array('SHIFT', (int)$v);
            return null;
        };
        $mode = (string)($post['mode'] ?? '');
        $cells = array(); $err = array();
        if ($mode === 'range') {
            $ids = cis_shift_ids($post['staff_ids'] ?? null, CIS_SST_MAX_STAFF);
            if (!$ids) $err['staff_ids'] = 'Select at least one employee (at most ' . CIS_SST_MAX_STAFF . ').';
            $f = cis_scfg_date((string)($post['from_date'] ?? '')); $t = cis_scfg_date((string)($post['to_date'] ?? ''));
            if ($f === null) $err['from_date'] = 'Enter the start date.';
            if ($t === null) $err['to_date'] = 'Enter the end date.';
            elseif ($f !== null && $t < $f) $err['to_date'] = 'The end date must not be before the start date.';
            elseif ($f !== null && count(cis_salc_dates($f, $t)) > CIS_SST_MAX_DAYS) $err['to_date'] = 'At most ' . CIS_SST_MAX_DAYS . ' days can be changed at once.';
            $wds = array();
            foreach ((array)($post['weekdays'] ?? array()) as $w) { if (!is_string($w) || !preg_match('/^[0-6]$/', $w)) { $err['weekdays'] = 'Invalid weekday.'; break; } $wds[(int)$w] = true; }
            $v = $val($post['value'] ?? '');
            if ($v === null) $err['value'] = 'Choose a shift, Week off or Remove assignment.';
            if ($err) throw new CisShiftError('invalid', 'Please correct the marked fields. Nothing was saved.', $err);
            foreach (cis_salc_dates($f, $t) as $d) {
                if ($wds && !isset($wds[(int)date('w', strtotime($d))])) continue;
                foreach ($ids as $pk) $cells[] = array('staff_pk' => (int)$pk, 'date' => $d, 'kind' => $v[0], 'shift_id' => $v[1]);
            }
            if (!$cells) throw new CisShiftError('invalid', 'No date of the range falls on the selected weekdays. Nothing was saved.', array('weekdays' => 'No date of the range falls on these weekdays.'));
            $replace = (string)($post['replace'] ?? '') === '1';
        } elseif ($mode === 'cells') {
            $list = json_decode(is_string($post['cells'] ?? null) ? $post['cells'] : '', true);
            if (!is_array($list) || !$list) throw new CisShiftError('no_change', 'There are no changes to save.');
            if (count($list) > CIS_SST_MAX_STAFF * CIS_SST_MAX_DAYS) throw new CisShiftError('invalid', 'Too many changes at once. Nothing was saved.');
            $seen = array();
            foreach ($list as $c) {
                $pk = is_array($c) && isset($c['staff_pk']) && preg_match('/^[1-9][0-9]{0,9}$/', (string)$c['staff_pk']) ? (int)$c['staff_pk'] : 0;
                $d = is_array($c) ? cis_scfg_date((string)($c['date'] ?? '')) : null;
                $v = is_array($c) ? $val($c['value'] ?? '') : null;
                if (!$pk || $d === null || $v === null) throw new CisShiftError('invalid', 'A change is not valid. Reload the page and try again. Nothing was saved.');
                if (isset($seen["$pk|$d"])) throw new CisShiftError('invalid', 'A date was sent twice. Reload the page and try again. Nothing was saved.');
                $seen["$pk|$d"] = true;
                $cells[] = array('staff_pk' => $pk, 'date' => $d, 'kind' => $v[0], 'shift_id' => $v[1]);
            }
            if (count(array_unique(array_column($cells, 'staff_pk'))) > CIS_SST_MAX_STAFF) throw new CisShiftError('invalid', 'At most ' . CIS_SST_MAX_STAFF . ' employees can be changed at once. Nothing was saved.');
            $ds = array_column($cells, 'date');
            if (count(cis_salc_dates(min($ds), max($ds))) > CIS_SST_MAX_DAYS) throw new CisShiftError('invalid', 'At most ' . CIS_SST_MAX_DAYS . ' days can be changed at once. Nothing was saved.');
            $replace = true;
        } else {
            throw new CisShiftError('invalid', 'Unknown request.');
        }
        $reason = cis_shift_text($post['reason'] ?? '', 500);
        if ($reason === null) throw new CisShiftError('invalid', 'The reason is too long (at most 500 characters).', array('reason' => 'At most 500 characters.'));
        $ds = array_column($cells, 'date');
        return array('cells' => $cells, 'replace' => $replace, 'reason' => $reason, 'token' => is_string($post['token'] ?? null) ? $post['token'] : '', 'from' => min($ds), 'to' => max($ds));
    }

    /*
     * What request $in would change, as account $scope sees it now (nothing is written). Every requested cell gets a status:
     *   change (insert | update | clear), same (already so), kept (an existing assignment, replace not asked), skipped (+ reason code).
     * A shift that is not active is refused (invalid). Warnings (informational, shown before confirming): holiday, past, not_eligible.
     */
    function cis_sst_plan($db, array $scope, array $in, $today, $lock = false)
    {
        $pks = array_values(array_unique(array_column($in['cells'], 'staff_pk')));
        foreach ($pks as $pk) if (!cis_salc_in_scope($scope, $pk)) throw new CisShiftError('denied', 'You do not have access to one of the selected employees. Nothing was saved.');
        $days = cis_sst_days($db, $pks, $in['from'], $in['to'], $today, $lock);
        $want = array(); foreach ($in['cells'] as $c) if ($c['shift_id']) $want[] = $c['shift_id'];
        $map = cis_sst_shift_map($db, array_merge($want, cis_sst_day_shift_ids($days)));
        foreach (array_unique($want) as $sid) if (!isset($map[$sid]) || !$map[$sid]['is_active']) throw new CisShiftError('invalid', 'The chosen shift is not active in the Shift Master. Nothing was saved.', array('value' => 'Choose an active shift.'));
        $emps = array(); $n = array('change' => 0, 'same' => 0, 'kept' => 0, 'skipped' => 0); $past = false; $sig = array();
        $depts = array();
        foreach ($in['cells'] as $c) {
            $pk = $c['staff_pk']; $d = $c['date']; $e = $days[$pk] ?? null; $cell = $e['cells'][$d] ?? null;
            $item = array('date' => $d, 'before' => null, 'after' => array('kind' => $c['kind'], 'shift_id' => $c['shift_id']), 'status' => '', 'op' => '', 'reasons' => array(), 'warnings' => array());
            if (!$e) { $item['status'] = 'skipped'; $item['reasons'] = array('not_found'); }
            else {
                $cur = $cell['value'];
                $item['before'] = $cur ? array('kind' => $cur['kind'], 'shift_id' => $cur['shift_id']) : null;
                $item['shown'] = array('status' => $cell['status'], 'source' => $cell['source'], 'shift_id' => $cell['shift_id']);
                if (!$cell['editable']) { $item['status'] = 'skipped'; $item['reasons'] = $cell['reasons']; }
                elseif ($c['kind'] === 'CLEARED' ? $cur === null : ($cur && $cur['kind'] === $c['kind'] && $cur['shift_id'] === $c['shift_id'])) $item['status'] = 'same';
                elseif ($cur && !$in['replace']) $item['status'] = 'kept';
                else {
                    $item['status'] = 'change';
                    $item['op'] = $c['kind'] === 'CLEARED' ? 'clear' : ($cell['row'] ? 'update' : 'insert');
                    $item['row'] = $cell['row'];
                    if ($cell['past']) { $item['warnings'][] = 'past'; $past = true; }
                    if ($c['kind'] === 'SHIFT' && $cell['holiday']['is_holiday']) $item['warnings'][] = 'holiday';
                    if ($c['kind'] === 'SHIFT') {
                        if (!isset($depts[$pk][$d])) $depts[$pk][$d] = cis_scfg_depts_on($db, $pk, $d);
                        if (!cis_scfg_eligible($map[$c['shift_id']]['scope'], $depts[$pk][$d], $e['staff']['job_category'])) $item['warnings'][] = 'not_eligible';
                    }
                    $sig[] = array($pk, $d, $cell['row'] ? $cell['row']['version'] : 0, $c['kind'], $c['shift_id']);
                }
            }
            $n[$item['status']]++;
            if (!isset($emps[$pk])) $emps[$pk] = array('staff_pk' => $pk, 'staff_code' => $e ? $e['staff']['staff_code'] : '', 'staff_name' => $e ? $e['staff']['staff_name'] : '', 'items' => array());
            $emps[$pk]['items'][] = $item;
        }
        usort($sig, function ($a, $b) { return $a[0] - $b[0] ?: strcmp($a[1], $b[1]); });
        return array('employees' => array_values($emps), 'counts' => $n, 'needs_reason' => $past ? 1 : 0, 'replace' => $in['replace'] ? 1 : 0,
            'token' => hash('sha256', json_encode($sig)), 'shifts' => cis_sst_shifts_public($map));
    }

    /* the plan as the page receives it (no row ids) */
    function cis_sst_plan_public(array $p)
    {
        foreach ($p['employees'] as $i => $e) foreach ($e['items'] as $j => $x) { unset($p['employees'][$i]['items'][$j]['row']); }
        return $p;
    }

    /* one att_shift_audit_log row of page $page (changed_dt = server time, the convention of that table) */
    function cis_sst_history($db, $batch, $staff_pk, $before, $after, array $actor, $reason, $page = CIS_SST_PAGE)
    {
        $enc = function ($v) { return json_encode($v, JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR); };
        cis_sgrp_exec($db, 'INSERT INTO att_shift_audit_log (batch_id, entity, entity_id, staff_pk, action, before_json, after_json, reason, page, changed_by, changed_ip, changed_dt, user_agent)
                            VALUES (?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)',
            'ssissssssss', array($batch, 'STAFF_SHIFT', (int)$staff_pk, 'SAVE', $enc($before), $enc($after), substr((string)$reason, 0, 500), $page, $actor['user'], $actor['ip'],
                substr((string)($actor['ua'] ?? ''), 0, 255)));
    }

    /*
     * Save request $post (cis_sst_parse) planned earlier with token $post['token']: one transaction; the stored rows of the employees and dates
     * are locked, the plan is made again and must have the same token (otherwise: conflict, nothing saved). Returns counts and the batch id.
     * $page: the page the change was made on (Staff Shift or Shift Allocation), recorded in the history.
     */
    function cis_sst_save($db, array $scope, array $post, array $actor, $today, $page = CIS_SST_PAGE)
    {
        if (!cis_sst_installed($db)) throw cis_sst_not_installed();
        if (cis_scfg_date((string)$today) === null) throw new CisShiftError('invalid', 'The server date could not be read.');
        $in = cis_sst_parse($post);
        $batch = cis_sgrp_batch();
        mysqli_query($db, 'SET TRANSACTION ISOLATION LEVEL READ COMMITTED');      // the next transaction only
        mysqli_begin_transaction($db);
        try {
            $want = array_values(array_unique(array_filter(array_column($in['cells'], 'shift_id'))));
            if ($want) cis_salc_lock_rows($db, 'SELECT id FROM att_shift_master WHERE id IN (' . cis_shift_in(count($want)) . ') LOCK IN SHARE MODE', str_repeat('i', count($want)), $want);
            $plan = cis_sst_plan($db, $scope, $in, $today, true);
            if (!hash_equals($plan['token'], (string)$in['token'])) throw new CisShiftError('conflict', 'The shifts of these employees changed after the preview was shown. Check the preview again and confirm. Nothing was saved.');
            if ($plan['counts']['change'] === 0) throw new CisShiftError('no_change', 'Nothing to change: every date is already so, kept or cannot be changed.');
            if ($plan['needs_reason'] && $in['reason'] === '') throw new CisShiftError('reason_required', 'A reason is required to change dates before today. Nothing was saved.', array('reason' => 'Enter a reason.'));
            $note = substr($in['reason'], 0, 255);
            $n = array('insert' => 0, 'update' => 0, 'clear' => 0);
            $conflict = array(1062 => array('conflict', 'A date was assigned by someone else in the meantime. Check the preview again. Nothing was saved.'),
                              1452 => array('invalid', 'A shift no longer exists. Reload and try again. Nothing was saved.'),
                              4025 => array('invalid', 'An assignment is not consistent. Nothing was saved.'));
            foreach ($plan['employees'] as $e) {
                $before = array(); $after = array(); $refs = array();
                foreach ($e['items'] as $x) {
                    if ($x['status'] !== 'change') continue;
                    $a = $x['after'];
                    if ($x['op'] === 'insert') {
                        cis_sgrp_exec($db, "INSERT INTO att_staff_shift_day (staff_pk, duty_date, day_kind, shift_id, note, row_version, created_dt, created_by, created_ip, updated_by, updated_ip)
                                            VALUES (?, ?, ?, ?, ?, 1, UTC_TIMESTAMP(), ?, ?, '', '')", 'issssss', array($e['staff_pk'], $x['date'], $a['kind'], $a['shift_id'], $note, $actor['user'], $actor['ip']), $conflict);
                    } else {
                        $k = cis_sgrp_exec($db, 'UPDATE att_staff_shift_day SET day_kind = ?, shift_id = ?, note = ?, row_version = row_version + 1, updated_dt = UTC_TIMESTAMP(), updated_by = ?, updated_ip = ?
                                                 WHERE id = ? AND row_version = ?', 'sisssii', array($a['kind'], $a['shift_id'], $note, $actor['user'], $actor['ip'], $x['row']['id'], $x['row']['version']), $conflict);
                        if ($k !== 1) throw new CisShiftError('conflict', 'A date was changed by someone else in the meantime. Check the preview again. Nothing was saved.');
                    }
                    $n[$x['op']]++;
                    $before[] = array('date' => $x['date'], 'value' => $x['before']);
                    $after[] = array('date' => $x['date'], 'op' => $x['op'], 'value' => $a);
                    $refs[] = $x['date'];
                }
                if (!$after) continue;
                cis_sst_history($db, $batch, $e['staff_pk'], $before, $after, $actor, $in['reason'], $page);
                // the existing locks once more, just before the commit, for each payroll period of the changed dates (Payroll Close is MyISAM)
                $st = cis_scfg_staff($db, $e['staff_pk']); $pol = $st ? cis_scfg_policy($db, $st) : array('usable' => false);
                if (!$pol['usable']) throw new CisShiftError('period_locked', CIS_SCFG_UNSAFE_PERIOD . ' Nothing was saved.');
                $per = array(); foreach ($refs as $d) $per[cis_payroll_month_ref_for_date($d, $pol['payroll_start'])][] = $d;
                foreach ($per as $ds) {
                    $lock = cis_plock_check($db, array($e['staff_pk']), array(array(min($ds), max($ds))), false, true);
                    if (!$lock['ok']) throw new CisShiftError('period_locked', $lock['message'] . ' Nothing was saved.');
                }
            }
            mysqli_commit($db);
        } catch (Throwable $e) {
            try { mysqli_rollback($db); } catch (Throwable $e2) { }
            $busy = ($e instanceof mysqli_sql_exception && in_array((int)$e->getCode(), array(1205, 1213), true))
                || (!($e instanceof CisShiftError) && preg_match('/\((1205|1213)\)/', $e->getMessage()));
            if ($busy) throw new CisShiftError('conflict', 'The shifts are being changed by someone else at the same moment. Try again. Nothing was saved.');
            throw $e;
        }
        return array('inserted' => $n['insert'], 'updated' => $n['update'], 'cleared' => $n['clear'], 'employees' => count(array_filter($plan['employees'], function ($e) {
            foreach ($e['items'] as $x) if ($x['status'] === 'change') return true; return false; })), 'batch' => $batch);
    }
}
