<?PHP
/*
 * Monthly Staff Shift Scheduling - shared library, part 4: MONTHLY SHIFT ALLOCATION, READ SIDE (tables of database update 010:
 * att_shift_schedule_day, att_shift_schedule_publish). Builds the monthly grid of ONE department and ONE payroll month for the admin
 * Shift Allocation page: who is listed, which of their dates can be allocated, what is saved, what is stale. Nothing here writes.
 * Builds on att_staff_shift_cfg_lib.php (configurations, policies, eligibility; it loads the Shift Master / Groups / Patterns libraries
 * and leave_lock_lib.php), which it only calls.
 *
 * Rules (each one reuses the existing function named; nothing is re-implemented):
 *   - account scope: 'Global' sees every department and employee. Any other account is limited to the staff of its
 *     dept_authentication.dept_staff list when that list is populated (the lookup of the HR dashboard / widgets: active account by
 *     member_id, first row); no row or an empty list = no limit. Listed values that are not staff ids limit to nobody (fail closed);
 *   - payroll month = the payroll month reference (1st of the month, as Payroll Close / the lock use it). Each employee's dates are HIS
 *     OWN period of that month: cis_scfg_policy() (cis_plock_starts_for_staff(), no fallback) + cis_plock_period_range(). A policy that is
 *     unresolved or has payroll_start > 28 gives no period: the employee is read only with the 4C message (CIS_SCFG_UNSAFE_PERIOD);
 *   - Attendance Lock and Payroll Close: cis_plock_check(..., true) on the employee's period (locked, closed, unverified and unresolved
 *     all make the row read only, Global included). No other lock exists;
 *   - an employee is listed when he / she has a designation in the department on a date of the period AND is ROTATIONAL on a date of
 *     the period (cis_scfg_rows() + cis_scfg_on(), the rule of cis_scfg_is_rotational()). Regular employees are never listed; a Regular
 *     employee who still has allocations of this department is reported separately (stale_regular) because those block publication;
 *   - a date can be allocated when it is in the employee's period, he / she is employed (joined_date <= date <= releaving_date), in the
 *     department and Rotational on it, the period is not locked / closed, the calendar is not ambiguous for the date, and no other department
 *     owns the date (a CLEARED row of another department can be claimed);
 *   - holidays follow the APPROVED project precedence (the sources and matching of steps 1 - 2 are those of the attendance engine,
 *     getAttendance_original() in staff_attendance.php):
 *       1. Special Day Override (staff_special_day_override, whole organisation) or an active attendance override (staff_att_override +
 *          config, whole organisation, weekday listed) -> working day;
 *       2. the employee's holiday roster (staff_hroster + config covering the date, the employee's id in the row) -> working day when the
 *          weekday is in the roster days, otherwise a ROSTER holiday; the calendar is not consulted;
 *       3. ONE calendar_tb row (del = 1) whose event name starts with "holiday" (Holiday, Holiday-Govt, Holiday-Weekly, ...) and whose
 *          academic_category is empty or lists the employee's job_category -> CALENDAR holiday;
 *       4. otherwise (no calendar row, a Working or other event, a holiday of other categories only) -> normal working day.
 *     More than one calendar row for the date is ambiguous: the date is NOT allocatable (fail closed). This deliberately differs from the
 *     attendance engine on two kinds of date (no calendar row; Working for other categories only), which attendance counts as holidays.
 *     Day Wise policies (day_type 1) additionally need staff_att_working rows for attendance: a warning only (allocation creates none);
 *   - a saved day (of any department) is STALE when what it was saved against changed: no longer Rotational, another configuration or
 *     group, another payroll month, policy unusable, no longer employed, no longer in the owning department, the shift inactive / not in
 *     the group / not eligible, the group inactive, or a shift on a date that is now a holiday without a note. Stale days block publication;
 *     they are reported, never changed.
 * Time stamps: every DATETIME the Shift Allocation writes into the tables of database update 010 (created / updated / amended / published)
 * is UTC, written with UTC_TIMESTAMP() - independent of the database server's and the session's time zone. The page shows them in
 * Asia/Kolkata with the label IST. Dates (duty_date, payroll_month, "today") are calendar dates of the application's time zone, not instants.
 * att_shift_audit_log is shared with the Shift Master / Groups / Patterns / Configuration screens, which show its changed_dt as server
 * time: its rows keep that convention (NOW()).
 * Read-side errors: CisShiftError('invalid' | 'denied' | 'not_found' | 'not_installed'). Query failures throw (the caller answers 500).
 */
require_once(__DIR__ . '/att_staff_shift_cfg_lib.php');

if (!function_exists('cis_salc_installed')) {

    /* the tables of database update 010 (and 009, which they reference) */
    function cis_salc_installed($db)
    {
        try {
            if (!cis_scfg_installed($db)) return false;
            $r = cis_shift_rows($db, "SELECT COUNT(*) n FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('att_shift_schedule_day', 'att_shift_schedule_publish', 'att_shift_schedule_version', 'att_shift_schedule_snapshot')");
            return (int)$r[0]['n'] === 4;
        } catch (Throwable $e) {
            return false;
        }
    }

    /* ------------------------------------------------------------------ account scope */

    /*
     * Staff the account may see: array('restricted' => false) or array('restricted' => true, 'ids' => staff pks (possibly none)).
     * $auth = empuserauth_login, $member = empusername_login (the login name, web_account_setup.member_id).
     */
    function cis_salc_scope($db, $auth, $member)
    {
        if ((string)$auth === 'Global') return array('restricted' => false, 'ids' => array());
        $r = cis_shift_rows($db, 'SELECT A.dept_staff FROM dept_authentication AS A INNER JOIN web_account_setup AS B ON A.user_id = B.id WHERE A.del = 1 AND B.del = 1 AND B.member_id = ? LIMIT 1', 's', array((string)$member));
        $tokens = array();
        foreach (explode(',', (string)($r[0]['dept_staff'] ?? '')) as $t) { $t = trim($t); if ($t !== '') $tokens[] = $t; }
        if (!$tokens) return array('restricted' => false, 'ids' => array());
        $ids = array();
        foreach ($tokens as $t) if (ctype_digit($t) && (int)$t > 0) $ids[(int)$t] = (int)$t;
        if ($ids) {
            $ok = array();
            foreach (array_chunk(array_values($ids), 500) as $c)
                foreach (cis_shift_rows($db, 'SELECT id FROM staff_profile_tb WHERE id IN (' . cis_shift_in(count($c)) . ')', str_repeat('i', count($c)), $c) as $x) $ok[] = (int)$x['id'];
            $ids = $ok;
        }
        sort($ids);
        return array('restricted' => true, 'ids' => array_values($ids));
    }

    function cis_salc_scope_session($db)
    {
        return cis_salc_scope($db, (string)($_SESSION['empuserauth_login'] ?? ''), (string)($_SESSION['empusername_login'] ?? ''));
    }

    function cis_salc_in_scope(array $scope, $pk) { return !$scope['restricted'] || in_array((int)$pk, $scope['ids'], true); }

    /* ------------------------------------------------------------------ payroll month */

    /* 'YYYY-MM' or 'YYYY-MM-01' -> 'YYYY-MM-01'; anything else -> null */
    function cis_salc_month_ref($v)
    {
        if (!is_string($v) || !preg_match('/^(\d{4})-(\d{2})(?:-01)?$/', trim($v), $m) || (int)$m[2] < 1 || (int)$m[2] > 12 || (int)$m[1] < 2000 || (int)$m[1] > 2099) return null;
        return $m[1] . '-' . $m[2] . '-01';
    }

    /* every date any employee's period of payroll month $ref can have (payroll_start 1 .. 28): 1st of the previous month .. end of $ref */
    function cis_salc_window($ref)
    {
        return array(date('Y-m-d', strtotime($ref . ' -1 month')), date('Y-m-t', strtotime($ref)));
    }

    function cis_salc_dates($from, $to)
    {
        $o = array();
        for ($d = $from; $d <= $to; $d = cis_scfg_add_days($d, 1)) $o[] = $d;
        return $o;
    }

    /* ------------------------------------------------------------------ departments and designations */

    /* designation rows (department, from_date, to_date) of the employees, by staff pk */
    function cis_salc_designations($db, array $pks)
    {
        $o = array();
        foreach (array_chunk(array_values(array_unique(array_map('intval', $pks))), 500) as $c) {
            if (!$c) continue;
            foreach (cis_shift_rows($db, 'SELECT staff_id, department, from_date, to_date FROM staff_designation_tb WHERE del = 1 AND staff_id IN (' . cis_shift_in(count($c)) . ')', str_repeat('i', count($c)), $c) as $r)
                $o[(int)$r['staff_id']][] = $r;
        }
        return $o;
    }

    /* department ids of designation rows $rows on $date: exactly the condition of cis_scfg_depts_on() */
    function cis_salc_depts_on(array $rows, $date)
    {
        $o = array();
        foreach ($rows as $r) {
            $to = $r['to_date'];
            if ((string)$r['from_date'] <= $date && ($to === null || $to === '0000-00-00' || (string)$to >= $date) && ctype_digit(trim((string)$r['department']))) $o[] = (int)trim((string)$r['department']);
        }
        return array_values(array_unique($o));
    }

    /* active (not deleted) employees with a designation in $dept overlapping $from .. $to */
    function cis_salc_dept_staff($db, $dept, $from, $to)
    {
        return array_map('intval', array_column(cis_shift_rows($db, "SELECT DISTINCT D.staff_id FROM staff_designation_tb D JOIN staff_profile_tb P ON P.id = D.staff_id AND P.del = 1
              WHERE D.del = 1 AND D.department = ? AND D.from_date <= ? AND (D.to_date >= ? OR D.to_date = '0000-00-00' OR D.to_date IS NULL) ORDER BY D.staff_id", 'iss', array((int)$dept, $to, $from)), 'staff_id'));
    }

    /*
     * Departments the account may open for payroll month $ref: Global / unrestricted = every live department; restricted = the live
     * departments in which one of its staff has a designation in the month's window. id => name, in the HRMS order.
     */
    function cis_salc_departments($db, array $scope, $ref)
    {
        $all = cis_shift_departments($db);
        if (!$scope['restricted']) return $all;
        if (!$scope['ids']) return array();
        list($from, $to) = cis_salc_window($ref);
        $ids = $scope['ids'];
        $hit = array();
        foreach (array_chunk($ids, 500) as $c)
            foreach (cis_shift_rows($db, "SELECT DISTINCT department FROM staff_designation_tb WHERE del = 1 AND staff_id IN (" . cis_shift_in(count($c)) . ") AND from_date <= ? AND (to_date >= ? OR to_date = '0000-00-00' OR to_date IS NULL)",
                str_repeat('i', count($c)) . 'ss', array_merge($c, array($to, $from))) as $r) $hit[(int)$r['department']] = true;
        return array_filter($all, function ($id) use ($hit) { return isset($hit[$id]); }, ARRAY_FILTER_USE_KEY);
    }

    /* ------------------------------------------------------------------ holidays (attendance precedence) */

    /* everything the holiday state of the dates $from .. $to depends on, read once */
    function cis_salc_holiday_sources($db, $from, $to)
    {
        $cal = array();
        foreach (cis_shift_rows($db, 'SELECT id, academic_date, academic_events, academic_category, comments FROM calendar_tb WHERE del = 1 AND academic_date BETWEEN ? AND ? ORDER BY academic_date, id', 'ss', array($from, $to)) as $r)
            $cal[(string)$r['academic_date']][] = $r;
        $special = array();
        foreach (cis_shift_rows($db, 'SELECT id, override_date, in_time, out_time FROM staff_special_day_override WHERE override_date BETWEEN ? AND ? ORDER BY override_date, id', 'ss', array($from, $to)) as $r)
            if (!isset($special[(string)$r['override_date']])) $special[(string)$r['override_date']] = $r;      // the first row decides, as get_special_day_override()
        $ov = array();
        try {   // attendance skips this check when the table is missing (try / catch around the query); so does this
            $ov = cis_shift_rows($db, 'SELECT A.days, A.from_date af, A.to_date at, B.from_date bf, B.to_date bt FROM staff_att_override AS A INNER JOIN staff_att_override_config AS B ON A.ref_id = B.id
                                       WHERE A.del = 1 AND B.del = 1 AND A.from_date <= ? AND A.to_date >= ? AND B.from_date <= ? AND B.to_date >= ?', 'ssss', array($to, $from, $to, $from));
        } catch (Throwable $e) {
            $ov = array();
        }
        $roster = cis_shift_rows($db, 'SELECT A.staff_id, A.days, A.from_date af, A.to_date at, B.from_date bf, B.to_date bt FROM staff_hroster AS A INNER JOIN staff_hroster_config AS B ON A.ref_id = B.id
                                       WHERE A.del = 1 AND B.del = 1 AND A.from_date <= ? AND A.to_date >= ? AND B.from_date <= ? AND B.to_date >= ?', 'ssss', array($to, $from, $to, $from));
        return array('calendar' => $cal, 'special' => $special, 'override' => $ov, 'roster' => $roster);
    }

    /*
     * Holiday state of $date for employee $pk (staff_profile_tb.job_category $job_cat, the raw value): array(
     *   'state' => WORKING | HOLIDAY | AMBIGUOUS, 'is_holiday' => 0 | 1, 'kind' => '' | ROSTER | CALENDAR,
     *   'source' => SPECIAL_DAY | ATT_OVERRIDE | ROSTER | CALENDAR | NONE, 'label' => text)
     * The approved precedence (see the header). Overrides and roster: the comparisons of getAttendance_original() (weekday names, comma lists
     * without trimming). Calendar categories: the ',,,'-separated academic_category list, each entry compared with the employee's category.
     */
    function cis_salc_holiday(array $src, $pk, $job_cat, $date)
    {
        $day = strtolower(date('l', strtotime($date)));
        $res = function ($state, $kind, $source, $label) { return array('state' => $state, 'is_holiday' => $state === 'HOLIDAY' ? 1 : 0, 'kind' => $kind, 'source' => $source, 'label' => $label); };
        $sp = $src['special'][$date] ?? null;
        if ($sp && $sp['in_time'] !== null && $sp['out_time'] !== null) return $res('WORKING', '', 'SPECIAL_DAY', 'Special day');
        foreach ($src['override'] as $o)
            if ((string)$o['af'] <= $date && (string)$o['at'] >= $date && (string)$o['bf'] <= $date && (string)$o['bt'] >= $date && in_array($day, explode(',', strtolower((string)$o['days'])), true))
                return $res('WORKING', '', 'ATT_OVERRIDE', 'Attendance override');
        $sid = (string)(int)$pk; $mine = false; $days = array();
        foreach ($src['roster'] as $r) {
            if (!((string)$r['af'] <= $date && (string)$r['at'] >= $date && (string)$r['bf'] <= $date && (string)$r['bt'] >= $date)) continue;
            if (!in_array($sid, explode(',', (string)$r['staff_id']), true)) continue;
            $mine = true;
            foreach (explode(',', strtolower((string)$r['days'])) as $x) $days[$x] = true;
        }
        if ($mine) return isset($days[$day]) ? $res('WORKING', '', 'ROSTER', 'Holiday roster: working day') : $res('HOLIDAY', 'ROSTER', 'ROSTER', 'Holiday roster: day off');
        $cal = $src['calendar'][$date] ?? array();
        if (!$cal) return $res('WORKING', '', 'NONE', 'Working day (no calendar entry)');
        if (count($cal) > 1) return $res('AMBIGUOUS', '', 'CALENDAR', 'The calendar has more than one entry for this date');
        $c = $cal[0];
        if (strtolower(substr((string)($c['academic_events'] ?? ''), 0, 7)) !== 'holiday') return $res('WORKING', '', 'CALENDAR', 'Working day');
        $list = trim((string)$c['academic_category']);
        $applies = $list === '' || in_array(trim((string)$job_cat), array_map('trim', explode(',,,', $list)), true);
        if (!$applies) return $res('WORKING', '', 'CALENDAR', 'Working day (the calendar holiday is for other categories)');
        return $res('HOLIDAY', 'CALENDAR', 'CALENDAR', trim((string)$c['academic_events'] . ((string)$c['comments'] !== '' ? ' - ' . $c['comments'] : '')));
    }

    /* ------------------------------------------------------------------ shifts, groups, patterns */

    /* active state, home department and allowed shifts (with their active state and scope) of groups $ids */
    function cis_salc_groups($db, array $ids)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        $o = array();
        if (!$ids) return $o;
        foreach (cis_shift_rows($db, 'SELECT id, group_code, group_name, dept_id, is_active FROM att_shift_group WHERE id IN (' . cis_shift_in(count($ids)) . ')', str_repeat('i', count($ids)), $ids) as $g)
            $o[(int)$g['id']] = array('id' => (int)$g['id'], 'group_code' => (string)$g['group_code'], 'group_name' => (string)$g['group_name'], 'dept_id' => $g['dept_id'] === null ? null : (int)$g['dept_id'],
                'is_active' => (int)$g['is_active'], 'shifts' => array());
        foreach (cis_shift_rows($db, 'SELECT group_id, shift_id FROM att_shift_group_shift WHERE group_id IN (' . cis_shift_in(count($ids)) . ')', str_repeat('i', count($ids)), $ids) as $r)
            if (isset($o[(int)$r['group_id']])) $o[(int)$r['group_id']]['shifts'][] = (int)$r['shift_id'];
        return $o;
    }

    /* shift rows $ids (public form) with their scope */
    function cis_salc_shifts($db, array $ids)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        $o = array();
        if (!$ids) return $o;
        $sc = cis_shift_scopes($db, $ids);
        foreach (cis_shift_rows($db, 'SELECT id, shift_code, shift_name, shift_type, start_time, end_time, break_minutes, crosses_midnight, work_minutes, display_color, is_active FROM att_shift_master WHERE id IN (' . cis_shift_in(count($ids)) . ')', str_repeat('i', count($ids)), $ids) as $s)
            $o[(int)$s['id']] = array('id' => (int)$s['id'], 'shift_code' => (string)$s['shift_code'], 'shift_name' => (string)$s['shift_name'], 'shift_type' => (string)$s['shift_type'],
                'start_time' => substr((string)$s['start_time'], 0, 5), 'end_time' => substr((string)$s['end_time'], 0, 5), 'break_minutes' => (int)$s['break_minutes'],
                'crosses_midnight' => (int)$s['crosses_midnight'], 'work_minutes' => (int)$s['work_minutes'], 'display_color' => (string)$s['display_color'], 'is_active' => (int)$s['is_active'],
                'scope' => $sc[(int)$s['id']] ?? array('DEPT' => array(), 'CATEGORY' => array()));
        return $o;
    }

    /* the pattern day of configuration row $cfg on $date: array(kind SHIFT | WEEKLY_OFF, shift_id) or null (no pattern) */
    function cis_salc_pattern_day(array $cfg, array $patterns, $date)
    {
        if ($cfg['pattern_id'] === null || !isset($patterns[$cfg['pattern_id']]) || $cfg['pattern_anchor'] === '') return null;
        $p = $patterns[$cfg['pattern_id']];
        $n = cis_spat_day_no($cfg['pattern_anchor'], $cfg['pattern_offset_weeks'], $p['cycle_days'], $date);
        $d = $p['days'][$n] ?? null;
        return $d ? array('kind' => (string)$d['day_kind'], 'shift_id' => $d['shift_id'] === null ? null : (int)$d['shift_id']) : null;
    }

    function cis_salc_patterns($db, array $ids)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        $o = array();
        if (!$ids) return $o;
        foreach (cis_shift_rows($db, 'SELECT id, cycle_days FROM att_shift_pattern WHERE id IN (' . cis_shift_in(count($ids)) . ')', str_repeat('i', count($ids)), $ids) as $p) $o[(int)$p['id']] = array('cycle_days' => (int)$p['cycle_days'], 'days' => array());
        foreach (cis_shift_rows($db, 'SELECT pattern_id, day_no, day_kind, shift_id FROM att_shift_pattern_day WHERE pattern_id IN (' . cis_shift_in(count($ids)) . ')', str_repeat('i', count($ids)), $ids) as $d)
            if (isset($o[(int)$d['pattern_id']])) $o[(int)$d['pattern_id']]['days'][(int)$d['day_no']] = $d;
        return $o;
    }

    /* ------------------------------------------------------------------ saved days and publication */

    function cis_salc_saved($db, array $pks, $from, $to)
    {
        $o = array();
        foreach (array_chunk(array_values(array_unique(array_map('intval', $pks))), 500) as $c) {
            if (!$c) continue;
            foreach (cis_shift_rows($db, 'SELECT * FROM att_shift_schedule_day WHERE staff_pk IN (' . cis_shift_in(count($c)) . ') AND duty_date BETWEEN ? AND ? ORDER BY staff_pk, duty_date', str_repeat('i', count($c)) . 'ss', array_merge($c, array($from, $to))) as $r)
                $o[(int)$r['staff_pk']][(string)$r['duty_date']] = $r;
        }
        return $o;
    }

    function cis_salc_saved_public(array $r)
    {
        return array('id' => (int)$r['id'], 'dept_id' => (int)$r['dept_id'], 'day_kind' => (string)$r['day_kind'], 'shift_id' => $r['shift_id'] === null ? null : (int)$r['shift_id'],
            'source' => (string)$r['source'], 'note' => (string)$r['note'], 'payroll_month' => (string)$r['payroll_month'], 'cfg_id' => (int)$r['cfg_id'], 'group_id' => (int)$r['group_id'],
            'row_version' => (int)$r['row_version'], 'updated_by' => (string)($r['updated_by'] !== '' ? $r['updated_by'] : $r['created_by']), 'updated_dt' => (string)($r['updated_dt'] ?? $r['created_dt']));
    }

    /* publication state of department $dept, payroll month $ref: DRAFT when no row exists yet */
    function cis_salc_unit($db, $dept, $ref)
    {
        $r = cis_shift_rows($db, 'SELECT * FROM att_shift_schedule_publish WHERE dept_id = ? AND payroll_month = ?', 'is', array((int)$dept, $ref));
        if (!$r) return array('id' => null, 'status' => 'DRAFT', 'published_version' => 0, 'published_dt' => '', 'published_by' => '', 'row_version' => 0);
        $r = $r[0];
        return array('id' => (int)$r['id'], 'status' => (string)$r['status'], 'published_version' => (int)$r['published_version'], 'published_dt' => (string)($r['published_dt'] ?? ''),
            'published_by' => (string)$r['published_by'], 'row_version' => (int)$r['row_version']);
    }

    /* optimistic-concurrency token of one employee's grid row: the configuration rows and the saved days of the window */
    function cis_salc_state(array $cfg_rows, array $saved)
    {
        $p = array(cis_scfg_state($cfg_rows));
        ksort($saved);
        foreach ($saved as $d => $r) $p[] = $d . ':' . $r['id'] . ':' . $r['row_version'] . ':' . $r['day_kind'] . ':' . $r['dept_id'];
        return md5(implode('|', $p));
    }

    /* ------------------------------------------------------------------ stale saved days */

    /*
     * Why a saved day $r of employee $e no longer matches what it was saved against (empty list = current). $ctx: the employee context built by
     * cis_salc_grid() (cfg rows, designation rows, policy, groups, shifts, holiday). CLEARED days are never stale.
     */
    function cis_salc_stale(array $r, array $e, array $groups, array $shifts, array $hol)
    {
        if ($r['day_kind'] === 'CLEARED') return array();
        $d = (string)$r['duty_date'];
        $why = array();
        $st = $e['staff'];
        if (($st['joined_date'] !== null && $st['joined_date'] > $d) || ($st['releaving_date'] !== null && $st['releaving_date'] < $d)) $why[] = 'not_employed';
        $cfg = cis_scfg_on($e['cfg_rows'], $d);
        if (!$cfg || $cfg['kind'] !== 'ROTATIONAL') $why[] = 'not_rotational';
        else {
            if ((int)$cfg['id'] !== (int)$r['cfg_id']) $why[] = 'cfg_changed';
            if ((int)$cfg['group_id'] !== (int)$r['group_id']) $why[] = 'group_changed';
        }
        if (!$e['policy']['usable']) $why[] = 'period_unresolved';
        elseif (cis_payroll_month_ref_for_date($d, $e['policy']['payroll_start']) !== (string)$r['payroll_month']) $why[] = 'period_changed';
        $depts = cis_salc_depts_on($e['desig'], $d);
        if (!in_array((int)$r['dept_id'], $depts, true)) $why[] = 'owner_dept_left';
        $g = $groups[(int)$r['group_id']] ?? null;
        if (!$g || !$g['is_active']) $why[] = 'group_inactive';
        if ($r['day_kind'] === 'SHIFT') {
            $s = $shifts[(int)$r['shift_id']] ?? null;
            if (!$s || !$s['is_active']) $why[] = 'shift_inactive';
            if (!$g || !in_array((int)$r['shift_id'], $g['shifts'], true)) $why[] = 'shift_not_in_group';
            if ($s && !cis_scfg_eligible($s['scope'], $depts, $e['staff']['job_category'])) $why[] = 'shift_not_eligible';
            if ($hol['is_holiday'] && trim((string)$r['note']) === '') $why[] = 'holiday_note_missing';
        }
        return $why;
    }

    /* ------------------------------------------------------------------ the grid */

    /*
     * The monthly grid of department $dept for payroll month $ref as account $scope sees it on server date $today.
     * $filters: q (code / name contains), group_id, off_day (monday .. sunday: employees with a weekly off on that weekday in their period,
     * saved or from the pattern where nothing is saved). Throws CisShiftError invalid / denied / not_installed.
     */
    function cis_salc_grid($db, array $scope, $dept, $ref, array $filters, $today)
    {
        if (!cis_salc_installed($db)) throw new CisShiftError('not_installed', 'The Shift Allocation tables are not available (database update 010 has not been applied). Please contact the system administrator.');
        $ref = cis_salc_month_ref((string)$ref);
        if ($ref === null) throw new CisShiftError('invalid', 'Choose a payroll month.');
        if (cis_scfg_date((string)$today) === null) throw new CisShiftError('invalid', 'The server date could not be read.');
        $dept = (int)$dept;
        $deps = cis_salc_departments($db, $scope, $ref);
        if (!isset($deps[$dept])) {
            if ($scope['restricted'] && isset(cis_shift_departments($db)[$dept])) throw new CisShiftError('denied', 'You do not have access to this department.');
            throw new CisShiftError('invalid', 'Choose a department.');
        }
        $q = trim((string)($filters['q'] ?? ''));
        $fgroup = (int)($filters['group_id'] ?? 0);
        $offday = strtolower(trim((string)($filters['off_day'] ?? '')));
        if ($offday !== '' && !in_array($offday, array('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'), true)) throw new CisShiftError('invalid', 'Choose a weekday for the off-day filter.');

        list($wf, $wt) = cis_salc_window($ref);
        $pks = cis_salc_dept_staff($db, $dept, $wf, $wt);
        if ($scope['restricted']) $pks = array_values(array_intersect($pks, $scope['ids']));
        $saved_dept = array_map('intval', array_column(cis_shift_rows($db, "SELECT DISTINCT staff_pk FROM att_shift_schedule_day WHERE dept_id = ? AND payroll_month = ? AND day_kind <> 'CLEARED'", 'is', array($dept, $ref)), 'staff_pk'));
        if ($scope['restricted']) $saved_dept = array_values(array_intersect($saved_dept, $scope['ids']));
        $all = array_values(array_unique(array_merge($pks, $saved_dept)));
        $desig = cis_salc_designations($db, $all);
        $saved = cis_salc_saved($db, $all, $wf, $wt);
        $src = cis_salc_holiday_sources($db, $wf, $wt);
        $raw = array();
        foreach (array_chunk($all, 500) as $c) if ($c) foreach (cis_shift_rows($db, 'SELECT id, job_category FROM staff_profile_tb WHERE id IN (' . cis_shift_in(count($c)) . ')', str_repeat('i', count($c)), $c) as $x) $raw[(int)$x['id']] = $x['job_category'];

        // employee contexts
        $ctx = array(); $gids = array(); $sids = array(); $pids = array();
        foreach ($all as $pk) {
            $st = cis_scfg_staff($db, $pk);
            if (!$st) continue;
            $pol = cis_scfg_policy($db, $st);
            $rows = cis_scfg_rows($db, $pk);
            $period = $pol['usable'] ? cis_plock_period_range($ref, $pol['payroll_start']) : null;
            // the period must map back to $ref through the payroll's own date -> month function (fail closed otherwise)
            if ($period && (cis_payroll_month_ref_for_date($period[0], $pol['payroll_start']) !== $ref || cis_payroll_month_ref_for_date($period[1], $pol['payroll_start']) !== $ref)) $period = null;
            foreach ($rows as $r) { if ($r['group_id']) $gids[] = $r['group_id']; if ($r['pattern_id']) $pids[] = $r['pattern_id']; }
            foreach ($saved[$pk] ?? array() as $r) { $gids[] = (int)$r['group_id']; if ($r['shift_id'] !== null) $sids[] = (int)$r['shift_id']; }
            $ctx[$pk] = array('staff' => $st, 'job_raw' => $raw[$pk] ?? null, 'policy' => $pol, 'cfg_rows' => $rows, 'period' => $period, 'desig' => $desig[$pk] ?? array());
        }
        $groups = cis_salc_groups($db, $gids);
        foreach ($groups as $g) $sids = array_merge($sids, $g['shifts']);
        $shifts = cis_salc_shifts($db, $sids);
        $patterns = cis_salc_patterns($db, $pids);

        $rows_out = array(); $stale_regular = array(); $dates = array(); $blockers = 0;
        foreach ($ctx as $pk => $e) {
            $st = $e['staff']; $pol = $e['policy']; $period = $e['period'];
            $span = $period ? cis_salc_dates($period[0], $period[1]) : cis_salc_dates($wf, $wt);
            $rot = false; $inDept = false;
            foreach ($span as $d) {
                $c = cis_scfg_on($e['cfg_rows'], $d);
                if ($c && $c['kind'] === 'ROTATIONAL') $rot = true;
                if (in_array($dept, cis_salc_depts_on($e['desig'], $d), true)) $inDept = true;
            }
            $mine = array();     // this department's saved, non-cleared days of the employee in the window
            foreach ($saved[$pk] ?? array() as $d => $r) if ((int)$r['dept_id'] === $dept && $r['day_kind'] !== 'CLEARED' && (string)$r['payroll_month'] === $ref) $mine[$d] = $r;
            if (!$rot || !$inDept) {
                // not listed (Regular for the whole period, or not in the department); its days saved by this department block publication
                if ($mine) {
                    $list = array(); foreach ($mine as $d => $r) $list[$d] = cis_salc_stale($r, $e, $groups, $shifts, cis_salc_holiday($src, $pk, $e['job_raw'], $d));
                    $stale_regular[] = array('staff_pk' => $pk, 'staff_code' => $st['staff_code'], 'reason' => $rot ? 'not_in_department' : 'not_rotational', 'days' => $list,
                        'state' => cis_salc_state($e['cfg_rows'], $saved[$pk] ?? array()));      // to clear these days (save side)
                    $blockers += count($mine);
                }
                continue;
            }
            // filters (server side)
            if ($q !== '' && stripos($st['staff_code'], $q) === false && stripos($st['staff_name'], $q) === false) continue;
            if ($fgroup) { $hit = false; foreach ($span as $d) { $c = cis_scfg_on($e['cfg_rows'], $d); if ($c && (int)$c['group_id'] === $fgroup) { $hit = true; break; } } if (!$hit) continue; }

            $lock = $period ? cis_plock_check($db, array($pk), array(array($period[0], $period[1])), false, true) : array('ok' => false, 'state' => 'unresolved', 'message' => $pol['problem']);
            $row_reasons = array();
            if (!$pol['usable']) $row_reasons[] = 'period_unsafe';
            elseif (!$period) $row_reasons[] = 'period_inconsistent';
            elseif (!$lock['ok']) $row_reasons[] = 'period_' . $lock['state'];          // period_locked | period_closed | period_unverified | period_unresolved
            $cells = array(); $offs = array();
            // no safe period (unresolved policy, payroll_start > 28): the row only carries its message - no dates are assumed
            foreach ($period ? $span : array() as $d) {
                $dates[$d] = true;
                $cfg = cis_scfg_on($e['cfg_rows'], $d);
                $depts = cis_salc_depts_on($e['desig'], $d);
                $hol = cis_salc_holiday($src, $pk, $e['job_raw'], $d);
                $r = $saved[$pk][$d] ?? null;
                $why = $row_reasons;
                if (($st['joined_date'] !== null && $st['joined_date'] > $d) || ($st['releaving_date'] !== null && $st['releaving_date'] < $d)) $why[] = 'not_employed';
                if (!in_array($dept, $depts, true)) $why[] = 'not_in_department';
                if (!$cfg || $cfg['kind'] !== 'ROTATIONAL') $why[] = 'not_rotational';
                elseif (!isset($groups[$cfg['group_id']]) || !$groups[$cfg['group_id']]['is_active']) $why[] = 'group_inactive';
                if ($hol['state'] === 'AMBIGUOUS') $why[] = 'calendar_ambiguous';
                $owner = null; $claim = 0; $stale = array();
                if ($r) {
                    $owner = (int)$r['dept_id'] === $dept ? 'self' : 'other';
                    if ($owner === 'other' && $r['day_kind'] !== 'CLEARED') $why[] = 'owned_by_other';
                    if ($owner === 'other' && $r['day_kind'] === 'CLEARED') $claim = 1;
                    $stale = cis_salc_stale($r, $e, $groups, $shifts, $hol);
                    if ($owner === 'self' && $stale && (string)$r['payroll_month'] === $ref) $blockers++;
                }
                // allowed shifts on this date (the group of the configuration in effect; active and eligible)
                $allowed = array();
                if ($cfg && $cfg['kind'] === 'ROTATIONAL' && isset($groups[$cfg['group_id']]))
                    foreach ($groups[$cfg['group_id']]['shifts'] as $sid) { $s = $shifts[$sid] ?? null; if ($s && $s['is_active'] && cis_scfg_eligible($s['scope'], $depts, $st['job_category'])) $allowed[] = $sid; }
                $pat = ($cfg && $cfg['kind'] === 'ROTATIONAL') ? cis_salc_pattern_day($cfg, $patterns, $d) : null;
                $kindNow = $r && $r['day_kind'] !== 'CLEARED' ? $r['day_kind'] : ($pat ? $pat['kind'] : '');
                if ($kindNow === 'WEEKLY_OFF') $offs[strtolower(date('l', strtotime($d)))] = true;
                $why = array_values(array_unique($why));
                $cells[$d] = array('date' => $d, 'editable' => $why ? 0 : 1, 'reasons' => $why, 'past' => $d < $today ? 1 : 0, 'holiday' => $hol,
                    'cfg_id' => $cfg ? (int)$cfg['id'] : null, 'group_id' => ($cfg && $cfg['kind'] === 'ROTATIONAL') ? (int)$cfg['group_id'] : null, 'allowed_shift_ids' => $allowed,
                    'pattern' => $pat, 'saved' => $r ? cis_salc_saved_public($r) : null, 'owner' => $owner, 'claimable' => $claim, 'stale' => $stale);
            }
            if ($offday !== '' && empty($offs[$offday])) continue;
            $rows_out[] = array('staff_pk' => $pk, 'staff_code' => $st['staff_code'], 'staff_name' => $st['staff_name'], 'job_category' => $st['job_category'],
                'policy' => array('payroll_start' => $pol['payroll_start'], 'policy_name' => $pol['policy_name'], 'usable' => $pol['usable'] ? 1 : 0, 'problem' => $pol['problem'], 'day_wise' => $pol['day_wise']),
                'period' => $period, 'lock' => array('ok' => $lock['ok'] ? 1 : 0, 'state' => $lock['state'], 'message' => (string)$lock['message']),
                'read_only' => $row_reasons ? 1 : 0, 'row_reasons' => $row_reasons,
                'warnings' => $pol['day_wise'] ? array('day_wise' => 'This employee has a Day Wise attendance policy: attendance counts a working day only with a working-day record (staff_att_working). Shift allocation does not create those records.') : array(),
                'state' => cis_salc_state($e['cfg_rows'], $saved[$pk] ?? array()), 'cells' => $cells);
        }
        usort($rows_out, function ($a, $b) { return strcmp($a['staff_code'], $b['staff_code']) ?: $a['staff_pk'] - $b['staff_pk']; });
        ksort($dates);
        return array('department' => array('id' => $dept, 'name' => $deps[$dept]), 'payroll_month' => $ref, 'month_label' => cis_plock_month_label($ref), 'today' => $today,
            'dates' => array_keys($dates), 'unit' => cis_salc_unit($db, $dept, $ref), 'publish_blockers' => $blockers,
            'rows' => $rows_out, 'stale_regular' => $stale_regular, 'shifts' => array_map(function ($s) { unset($s['scope']); return $s; }, $shifts),
            'groups' => array_map(function ($g) { return array('id' => $g['id'], 'group_code' => $g['group_code'], 'group_name' => $g['group_name'], 'is_active' => $g['is_active']); }, $groups));
    }
}
