<?PHP
/*
 * Monthly Staff Shift Scheduling - shared library, part 2b: ROTATION PATTERNS (tables of database update 009; menu row: update 009b).
 * Builds on att_shift_lib.php (Shift Master) and att_shift_group_lib.php (Shift Groups), which are not changed.
 *
 * A rotation pattern is a cycle of whole weeks (7, 14 ... 56 days) that belongs to exactly one shift group. Day 1 is a Monday; every day is
 * either a SHIFT (one of the group's allowed shifts) or a WEEKLY_OFF. Employees are given a pattern with an anchor Monday and a week offset
 * (0 .. cycle weeks - 1, at most 7) on their staff configuration (att_staff_schedule_cfg, a later part); cis_spat_day_no() maps a date to the
 * pattern day. Rules enforced here (the endpoint only parses the request):
 *   - code: 1-20 characters A-Z 0-9 _ - (stored upper case), unique among ALL patterns (database key, case-insensitive);
 *   - name: 1-100 characters, unique among ACTIVE patterns; the group must exist (and be active to create a pattern or activate one);
 *   - every cycle day has exactly one valid assignment; a shift must be in the group's allowed shifts and ACTIVE; at least one shift day;
 *   - the group of a pattern cannot change once a staff configuration row refers to the pattern; the cycle cannot become shorter than the
 *     week offset of a configuration that uses it;
 *   - deactivation is refused while a configuration row uses the pattern today or later; deletion is refused once any configuration row
 *     (past, current or future) refers to it (also the database: composite foreign key, RESTRICT);
 *   - every change is a transaction that locks the pattern row (SELECT ... FOR UPDATE) and checks its row_version; the group row and its
 *     allowed-shift rows are read with shared locks, so a shift cannot leave the group while a pattern day is being saved with it.
 * Changing the days of a pattern in use changes only the proposals for dates not yet scheduled (a later part); nothing is saved per date here.
 * Audit: every successful change is written to att_shift_audit_log (entity PATTERN, before / after, same transaction) and, as every refused
 * or failed request, to log_tb (cis_shift_audit). Nothing in attendance, leave or payroll reads these tables.
 */
require_once(__DIR__ . '/att_shift_group_lib.php');

if (!function_exists('cis_spat_installed')) {

    define('CIS_SPAT_PAGE', 'att_shift_pattern.php');

    function cis_spat_installed($db) { return cis_sgrp_installed($db); }

    function cis_spat_cycles() { return array(7, 14, 21, 28, 35, 42, 49, 56); }

    /* the largest week offset a cycle of $cycle_days allows (0 .. weeks - 1, never more than 7) */
    function cis_spat_max_offset($cycle_days) { return min(7, intdiv((int)$cycle_days, 7) - 1); }

    function cis_spat_is_monday($ymd)
    {
        if (!is_string($ymd) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $ymd, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) return false;
        return (int)(new DateTimeImmutable($ymd . ' 00:00:00', new DateTimeZone('UTC')))->format('N') === 1;
    }

    /* day number (1 .. $cycle_days) of $date for a pattern anchored on the Monday $anchor with a week offset; dates before the anchor too */
    function cis_spat_day_no($anchor, $offset_weeks, $cycle_days, $date)
    {
        $utc = new DateTimeZone('UTC');
        $days = intdiv((new DateTimeImmutable($date . ' 00:00:00', $utc))->getTimestamp() - (new DateTimeImmutable($anchor . ' 00:00:00', $utc))->getTimestamp(), 86400);
        $i = ($days + 7 * (int)$offset_weeks) % (int)$cycle_days;
        if ($i < 0) $i += (int)$cycle_days;
        return $i + 1;
    }

    /* the longest run of consecutive shift days, the cycle repeating (cycle length when there is no weekly off at all) */
    function cis_spat_longest_run(array $kinds)
    {
        $n = count($kinds);
        if (!$n) return 0;
        if (!in_array('WEEKLY_OFF', $kinds, true)) return $n;
        $best = 0; $run = 0;
        for ($i = 0; $i < 2 * $n; $i++) { if ($kinds[$i % $n] === 'SHIFT') { $run++; if ($run > $best) $best = $run; } else $run = 0; }
        return min($best, $n);
    }

    /* one append-only history row (inside the caller's transaction) */
    function cis_spat_history($db, $batch, $entity_id, $action, $before, $after, array $actor, $reason = '')
    {
        $enc = function ($v) { return $v === null ? null : json_encode($v, JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR); };
        cis_sgrp_exec($db, 'INSERT INTO att_shift_audit_log (batch_id, entity, entity_id, staff_pk, action, before_json, after_json, reason, page, changed_by, changed_ip, changed_dt, user_agent)
                            VALUES (?, \'PATTERN\', ?, NULL, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)',
            'sissssssss', array($batch, (int)$entity_id, $action, $enc($before), $enc($after), (string)$reason, CIS_SPAT_PAGE, $actor['user'], $actor['ip'], substr((string)($actor['ua'] ?? ''), 0, 255)));
    }

    /* ------------------------------------------------------------------ reads */

    /* every group (active first) with its allowed shifts, for the pattern form */
    function cis_spat_groups($db)
    {
        $depts = cis_shift_departments($db);
        $out = array();
        foreach (cis_shift_rows($db, 'SELECT * FROM att_shift_group ORDER BY is_active DESC, group_code') as $g) {
            $p = cis_sgrp_public($g, $depts);
            $p['shifts'] = array();
            $out[(int)$g['id']] = $p;
        }
        foreach (cis_shift_rows($db, 'SELECT s.group_id, m.* FROM att_shift_group_shift s JOIN att_shift_master m ON m.id = s.shift_id ORDER BY m.start_time, m.shift_code') as $m)
            if (isset($out[(int)$m['group_id']])) $out[(int)$m['group_id']]['shifts'][] = cis_spat_shift_public($m);
        return array_values($out);
    }

    function cis_spat_shift_public(array $m)
    {
        return array('id' => (int)$m['id'], 'shift_code' => (string)$m['shift_code'], 'shift_name' => (string)$m['shift_name'], 'shift_type' => (string)$m['shift_type'],
            'start_time' => substr((string)$m['start_time'], 0, 5), 'end_time' => substr((string)$m['end_time'], 0, 5), 'crosses_midnight' => (int)$m['crosses_midnight'],
            'work_minutes' => (int)$m['work_minutes'], 'display_color' => (string)$m['display_color'], 'is_active' => (int)$m['is_active']);
    }

    function cis_spat_public(array $r)
    {
        return array(
            'id' => (int)$r['id'], 'pattern_code' => (string)$r['pattern_code'], 'pattern_name' => (string)$r['pattern_name'], 'group_id' => (int)$r['group_id'],
            'group_code' => (string)($r['group_code'] ?? ''), 'group_name' => (string)($r['group_name'] ?? ''), 'group_active' => (int)($r['group_active'] ?? 0),
            'cycle_days' => (int)$r['cycle_days'], 'weeks' => intdiv((int)$r['cycle_days'], 7), 'max_offset' => cis_spat_max_offset($r['cycle_days']),
            'is_active' => (int)$r['is_active'], 'row_version' => (int)$r['row_version'],
            'created_dt' => (string)$r['created_dt'], 'created_by' => (string)$r['created_by'], 'updated_dt' => (string)($r['updated_dt'] ?? ''), 'updated_by' => (string)$r['updated_by'],
        );
    }

    /* the days of a pattern in order, with the shift of each shift day */
    function cis_spat_days($db, $id)
    {
        $out = array();
        foreach (cis_shift_rows($db, 'SELECT d.day_no, d.day_kind, m.* FROM att_shift_pattern_day d LEFT JOIN att_shift_master m ON m.id = d.shift_id WHERE d.pattern_id = ? ORDER BY d.day_no', 'i', array((int)$id)) as $r)
            $out[] = array('day_no' => (int)$r['day_no'], 'day_kind' => (string)$r['day_kind'], 'shift' => $r['day_kind'] === 'SHIFT' ? cis_spat_shift_public($r) : null);
        return $out;
    }

    /* configuration rows that use each pattern: today, later, only before today */
    function cis_spat_usage_counts($db, $today)
    {
        $o = array();
        foreach (cis_shift_rows($db, "SELECT pattern_id,
                    SUM(effective_from <= ? AND (effective_to IS NULL OR effective_to >= ?)) cur, SUM(effective_from > ?) fut, SUM(effective_to IS NOT NULL AND effective_to < ?) past
                  FROM att_staff_schedule_cfg WHERE pattern_id IS NOT NULL GROUP BY pattern_id", 'ssss', array($today, $today, $today, $today)) as $r)
            $o[(int)$r['pattern_id']] = array('current' => (int)$r['cur'], 'future' => (int)$r['fut'], 'past' => (int)$r['past']);
        return $o;
    }

    /* $status: 'all' | 'active' | 'inactive'; $group_id 0 = every group */
    function cis_spat_list($db, $status, $group_id, $today)
    {
        $w = array(); $types = ''; $p = array();
        if ($status === 'active') $w[] = 'p.is_active = 1'; elseif ($status === 'inactive') $w[] = 'p.is_active = 0';
        if ($group_id) { $w[] = 'p.group_id = ?'; $types .= 'i'; $p[] = (int)$group_id; }
        $rows = cis_shift_rows($db, 'SELECT p.*, g.group_code, g.group_name, g.is_active group_active,
                (SELECT COUNT(*) FROM att_shift_pattern_day d WHERE d.pattern_id = p.id AND d.day_kind = \'SHIFT\') shift_days,
                (SELECT COUNT(*) FROM att_shift_pattern_day d JOIN att_shift_master m ON m.id = d.shift_id WHERE d.pattern_id = p.id AND m.is_active = 0) inactive_days
              FROM att_shift_pattern p JOIN att_shift_group g ON g.id = p.group_id' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY p.is_active DESC, p.pattern_code', $types, $p);
        $use = cis_spat_usage_counts($db, $today);
        $out = array();
        foreach ($rows as $r) {
            $x = cis_spat_public($r);
            $x['shift_days'] = (int)$r['shift_days']; $x['weekly_offs'] = (int)$r['cycle_days'] - (int)$r['shift_days']; $x['inactive_days'] = (int)$r['inactive_days'];
            $x['usage'] = $use[(int)$r['id']] ?? array('current' => 0, 'future' => 0, 'past' => 0);
            $out[] = $x;
        }
        return $out;
    }

    function cis_spat_get($db, $id, $today)
    {
        $r = cis_shift_rows($db, 'SELECT p.*, g.group_code, g.group_name, g.is_active group_active FROM att_shift_pattern p JOIN att_shift_group g ON g.id = p.group_id WHERE p.id = ?', 'i', array((int)$id));
        if (!$r) return null;
        $p = cis_spat_public($r[0]);
        $p['days'] = cis_spat_days($db, $id);
        $kinds = array_column($p['days'], 'day_kind');
        $p['shift_days'] = count(array_keys($kinds, 'SHIFT', true)); $p['weekly_offs'] = count($kinds) - $p['shift_days'];
        $p['longest_run'] = cis_spat_longest_run($kinds);
        $p['inactive_days'] = count(array_filter($p['days'], function ($d) { return $d['shift'] && !$d['shift']['is_active']; }));
        $use = cis_spat_usage_counts($db, $today);
        $p['usage'] = $use[(int)$id] ?? array('current' => 0, 'future' => 0, 'past' => 0);
        return $p;
    }

    /* employees whose configuration uses the pattern on $date (read only), with their week offset; and how many start later */
    function cis_spat_usage($db, $id, $date)
    {
        $rows = cis_shift_rows($db, "SELECT c.staff_pk, c.effective_from, c.effective_to, c.pattern_anchor, c.pattern_offset_weeks, P.staff_id, P.staff_title, P.staff_name, P.staff_initial
              FROM att_staff_schedule_cfg c LEFT JOIN staff_profile_tb P ON P.id = c.staff_pk
             WHERE c.pattern_id = ? AND c.effective_from <= ? AND (c.effective_to IS NULL OR c.effective_to >= ?) ORDER BY P.staff_id, c.staff_pk", 'iss', array((int)$id, $date, $date));
        $out = array();
        foreach ($rows as $r) {
            $name = trim(trim((string)$r['staff_title']) !== '' ? $r['staff_title'] . '. ' : '') . trim((string)$r['staff_name'] . ' ' . (string)$r['staff_initial']);
            $out[] = array('staff_pk' => (int)$r['staff_pk'], 'staff_code' => (string)$r['staff_id'], 'staff_name' => trim($name), 'effective_from' => (string)$r['effective_from'],
                'effective_to' => (string)($r['effective_to'] ?? ''), 'anchor' => (string)$r['pattern_anchor'], 'offset_weeks' => (int)$r['pattern_offset_weeks']);
        }
        $future = cis_shift_rows($db, 'SELECT COUNT(*) n FROM att_staff_schedule_cfg WHERE pattern_id = ? AND effective_from > ?', 'is', array((int)$id, $date));
        return array('date' => $date, 'employees' => $out, 'future_assignments' => (int)$future[0]['n']);
    }

    /*
     * The pattern laid out on $n dates from $from for an employee anchored on Monday $anchor with week offset $offset (read only).
     * Throws CisShiftError('invalid') for an anchor that is not a Monday or an offset the cycle does not allow.
     */
    function cis_spat_preview($db, $id, $anchor, $offset, $from, $n, $today)
    {
        $p = cis_spat_get($db, $id, $today);
        if (!$p) return null;
        $err = array();
        if (!cis_spat_is_monday($anchor)) $err['anchor'] = 'The anchor date must be a Monday.';
        if ($offset < 0 || $offset > $p['max_offset']) $err['offset'] = 'The week offset must be between 0 and ' . $p['max_offset'] . ' for a ' . $p['weeks'] . '-week cycle.';
        if ($err) throw new CisShiftError('invalid', 'Please correct the preview settings.', $err);
        $byNo = array(); foreach ($p['days'] as $d) $byNo[$d['day_no']] = $d;
        $out = array();
        $dt = new DateTimeImmutable($from . ' 00:00:00', new DateTimeZone('UTC'));
        for ($i = 0; $i < $n; $i++) {
            $ymd = $dt->modify("+$i day")->format('Y-m-d');
            $no = cis_spat_day_no($anchor, $offset, $p['cycle_days'], $ymd);
            $d = $byNo[$no] ?? array('day_kind' => '', 'shift' => null);
            $out[] = array('date' => $ymd, 'weekday' => (int)$dt->modify("+$i day")->format('N'), 'week' => intdiv($no - 1, 7) + 1, 'day_no' => $no, 'day_kind' => $d['day_kind'], 'shift' => $d['shift']);
        }
        return array('pattern' => array('id' => $p['id'], 'pattern_code' => $p['pattern_code'], 'cycle_days' => $p['cycle_days']), 'anchor' => $anchor, 'offset' => $offset, 'days' => $out);
    }

    /* ------------------------------------------------------------------ validation */

    /*
     * create / edit fields. $in['days']: one entry per cycle day, 'W' (weekly off) or a shift id. Returns the cleaned values with
     * 'days' => list of array(day_no, kind, shift_id) and 'group' (the group row). Throws CisShiftError: invalid | duplicate_code |
     * duplicate_name | not_found (group) | not_allowed_shift | inactive_shift. Shifts and group are read with shared locks ($lock).
     */
    function cis_spat_validate($db, array $in, $self_id = 0, $will_be_active = true, $lock = false)
    {
        $err = array();
        $d = array();
        $code = is_string($in['pattern_code'] ?? null) ? strtoupper(trim($in['pattern_code'])) : null;
        if ($code === null || !preg_match('/^[A-Z0-9][A-Z0-9_-]{0,19}$/', $code)) $err['pattern_code'] = 'Enter a code of 1 to 20 characters: letters, digits, - and _ (starting with a letter or digit).';
        $d['pattern_code'] = (string)$code;
        $name = cis_shift_text($in['pattern_name'] ?? null, 100);
        if ($name === null || $name === '') $err['pattern_name'] = 'Enter a pattern name of 1 to 100 characters.';
        $d['pattern_name'] = (string)$name;
        $gid = $in['group_id'] ?? null;
        if (is_int($gid)) $gid = (string)$gid;
        if (!is_string($gid) || !preg_match('/^[1-9][0-9]{0,9}$/', $gid)) { $err['group_id'] = 'Choose a shift group.'; $gid = 0; }
        $d['group_id'] = (int)$gid;
        $cyc = $in['cycle_days'] ?? null;
        if (is_int($cyc)) $cyc = (string)$cyc;
        if (!is_string($cyc) || !preg_match('/^[0-9]{1,2}$/', $cyc) || !in_array((int)$cyc, cis_spat_cycles(), true)) { $err['cycle_days'] = 'Choose a cycle of 1 to 8 whole weeks (7, 14, 21, 28, 35, 42, 49 or 56 days).'; $cyc = 0; }
        $d['cycle_days'] = (int)$cyc;
        $raw = $in['days'] ?? null;
        $days = array();
        if (!is_array($raw) || ($d['cycle_days'] && count($raw) !== $d['cycle_days']) || array_keys($raw) !== range(0, max(0, count($raw) - 1))) $err['days'] = 'Every day of the cycle needs a shift or a weekly off.';
        else {
            foreach (array_values($raw) as $i => $v) {
                if (is_int($v)) $v = (string)$v;
                if ($v === 'W') $days[] = array($i + 1, 'WEEKLY_OFF', null);
                elseif (is_string($v) && preg_match('/^[1-9][0-9]{0,9}$/', $v)) $days[] = array($i + 1, 'SHIFT', (int)$v);
                else { $err['days'] = 'Day ' . ($i + 1) . ' has no valid assignment: choose a shift or a weekly off.'; break; }
            }
            if (!isset($err['days']) && $days && !in_array('SHIFT', array_column($days, 1), true)) $err['days'] = 'A pattern needs at least one shift day.';
        }
        if ($err) throw new CisShiftError('invalid', 'Please correct the highlighted fields. Nothing was saved.', $err);
        $d['days'] = $days;
        $sh = $lock ? ' LOCK IN SHARE MODE' : '';
        $g = cis_shift_rows($db, 'SELECT * FROM att_shift_group WHERE id = ?' . $sh, 'i', array($d['group_id']));
        if (!$g) throw new CisShiftError('invalid', 'The shift group does not exist. Nothing was saved.', array('group_id' => 'The shift group does not exist.'));
        $d['group'] = $g[0];
        $ids = array_values(array_unique(array_filter(array_column($days, 2))));
        $allowed = array();
        foreach (cis_shift_rows($db, 'SELECT s.shift_id, m.shift_code, m.is_active FROM att_shift_group_shift s JOIN att_shift_master m ON m.id = s.shift_id WHERE s.group_id = ?' . $sh, 'i', array($d['group_id'])) as $r) $allowed[(int)$r['shift_id']] = $r;
        if ($lock && $ids) cis_shift_rows($db, 'SELECT id FROM att_shift_master WHERE id IN (' . cis_shift_in(count($ids)) . ') LOCK IN SHARE MODE', str_repeat('i', count($ids)), $ids);
        $notIn = array(); $off = array();
        foreach ($ids as $sid) {
            if (!isset($allowed[$sid])) $notIn[] = $sid;
            elseif ((int)$allowed[$sid]['is_active'] !== 1) $off[] = $allowed[$sid]['shift_code'];
        }
        if ($notIn) {
            $codes = array_column(cis_shift_rows($db, 'SELECT shift_code FROM att_shift_master WHERE id IN (' . cis_shift_in(count($notIn)) . ') ORDER BY shift_code', str_repeat('i', count($notIn)), $notIn), 'shift_code');
            $txt = $codes ? implode(', ', $codes) . ' ' . (count($codes) > 1 ? 'are' : 'is') . ' not an allowed shift of group ' . $g[0]['group_code'] : 'A chosen shift does not exist';
            throw new CisShiftError('not_allowed_shift', $txt . '. Nothing was saved.', array('days' => $txt . '.'));
        }
        if ($off) throw new CisShiftError('inactive_shift', 'Inactive shifts cannot be assigned: ' . implode(', ', $off) . '. Choose another shift or a weekly off. Nothing was saved.', array('days' => 'Inactive: ' . implode(', ', $off) . '.'));
        if (cis_shift_rows($db, 'SELECT id FROM att_shift_pattern WHERE pattern_code = ? AND id <> ?', 'si', array($code, (int)$self_id)))
            throw new CisShiftError('duplicate_code', 'A rotation pattern with this code already exists. Nothing was saved.', array('pattern_code' => 'This code is already used by another pattern (active or inactive).'));
        if ($will_be_active) {
            $same = cis_shift_rows($db, 'SELECT pattern_code FROM att_shift_pattern WHERE is_active = 1 AND id <> ? AND pattern_name = ? LIMIT 1', 'is', array((int)$self_id, $name));
            if ($same) throw new CisShiftError('duplicate_name', 'An active rotation pattern with this name already exists: ' . $same[0]['pattern_code'] . '. Nothing was saved.', array('pattern_name' => 'This name is used by active pattern ' . $same[0]['pattern_code'] . '.'));
        }
        return $d;
    }

    /* the pattern row, locked for the rest of the transaction; existence and expected version */
    function cis_spat_lock($db, $id, $expected_version)
    {
        $r = cis_shift_rows($db, 'SELECT * FROM att_shift_pattern WHERE id = ? FOR UPDATE', 'i', array((int)$id));
        if (!$r) throw new CisShiftError('not_found', 'The rotation pattern does not exist.');
        if ((int)$r[0]['row_version'] !== (int)$expected_version)
            throw new CisShiftError('conflict', 'This rotation pattern was changed by someone else in the meantime. Reload and try again. Nothing was saved.');
        return $r[0];
    }

    /* the audit view: codes instead of ids, days as shift codes / 'WO' */
    function cis_spat_view($p)
    {
        if (!$p) return null;
        return array('code' => $p['pattern_code'], 'name' => $p['pattern_name'], 'group' => $p['group_code'], 'group_id' => $p['group_id'], 'cycle_days' => $p['cycle_days'],
            'days' => array_map(function ($d) { return $d['day_kind'] === 'SHIFT' ? $d['shift']['shift_code'] : 'WO'; }, $p['days']), 'active' => $p['is_active'], 'version' => $p['row_version']);
    }

    function cis_spat_write_days($db, $id, $group_id, array $days)
    {
        foreach ($days as $x)
            cis_sgrp_exec($db, 'INSERT INTO att_shift_pattern_day (pattern_id, group_id, day_no, day_kind, shift_id) VALUES (?, ?, ?, ?, ?)', 'iiisi', array((int)$id, (int)$group_id, $x[0], $x[1], $x[2]),
                array(1452 => array('not_allowed_shift', 'A chosen shift was removed from the group in the meantime. Reload and try again. Nothing was saved.', array('days' => 'A shift is no longer allowed in the group.'))));
    }

    /* ------------------------------------------------------------------ writes */

    /* $actor: array('user', 'ip', 'ua'). The group must be active. Returns array('pattern' => public row, 'batch' => id) */
    function cis_spat_create($db, array $in, array $actor, $today)
    {
        $batch = cis_sgrp_batch();
        mysqli_begin_transaction($db);
        try {
            $d = cis_spat_validate($db, $in, 0, true, true);
            if ((int)$d['group']['is_active'] !== 1) throw new CisShiftError('inactive_group', 'Shift group ' . $d['group']['group_code'] . ' is inactive: a new pattern needs an active group. Nothing was saved.', array('group_id' => 'This group is inactive.'));
            cis_sgrp_exec($db, 'INSERT INTO att_shift_pattern (pattern_code, pattern_name, group_id, cycle_days, is_active, row_version, created_dt, created_by, created_ip, updated_by, updated_ip)
                                VALUES (?, ?, ?, ?, 1, 1, NOW(), ?, ?, \'\', \'\')',
                'ssiiss', array($d['pattern_code'], $d['pattern_name'], $d['group_id'], $d['cycle_days'], $actor['user'], $actor['ip']),
                array(1062 => array('duplicate_code', 'A rotation pattern with this code already exists. Nothing was saved.', array('pattern_code' => 'This code is already used by another pattern.')),
                      1452 => array('invalid', 'The shift group no longer exists. Nothing was saved.', array('group_id' => 'The shift group does not exist.'))));
            $id = (int)mysqli_insert_id($db);
            cis_spat_write_days($db, $id, $d['group_id'], $d['days']);
            $p = cis_spat_get($db, $id, $today);
            cis_spat_history($db, $batch, $id, 'CREATE', null, cis_spat_view($p), $actor);
            mysqli_commit($db);
        } catch (Throwable $e) {
            mysqli_rollback($db);
            throw $e;
        }
        return array('pattern' => $p, 'batch' => $batch);
    }

    /*
     * Edit code, name, group, cycle and days (the days are replaced). The group cannot change once a configuration row refers to the pattern;
     * the cycle cannot be shortened below a configuration's week offset. Returns array('before', 'pattern', 'batch').
     */
    function cis_spat_update($db, $id, $expected_version, array $in, array $actor, $today)
    {
        $batch = cis_sgrp_batch();
        mysqli_begin_transaction($db);
        try {
            $row = cis_spat_lock($db, $id, $expected_version);
            $before = cis_spat_get($db, $id, $today);
            $d = cis_spat_validate($db, $in, (int)$id, (int)$row['is_active'] === 1, true);
            if ($d['group_id'] !== (int)$row['group_id']) {
                $n = cis_shift_rows($db, 'SELECT COUNT(*) n FROM att_staff_schedule_cfg WHERE pattern_id = ? FOR UPDATE', 'i', array((int)$id));
                if ((int)$n[0]['n'] > 0) throw new CisShiftError('in_use', 'This pattern is used by ' . (int)$n[0]['n'] . ' staff configuration row(s): its shift group cannot change. Create a new pattern for the other group instead. Nothing was saved.', array('group_id' => 'The pattern is in use: the group cannot change.'));
            }
            if ($d['cycle_days'] < (int)$row['cycle_days']) {
                $mx = cis_shift_rows($db, 'SELECT COALESCE(MAX(pattern_offset_weeks), -1) m FROM att_staff_schedule_cfg WHERE pattern_id = ? FOR UPDATE', 'i', array((int)$id));
                if ((int)$mx[0]['m'] > cis_spat_max_offset($d['cycle_days']))
                    throw new CisShiftError('in_use', 'A staff configuration uses this pattern with a week offset of ' . (int)$mx[0]['m'] . ': the cycle cannot be shorter than ' . ((int)$mx[0]['m'] + 1) . ' weeks. Nothing was saved.', array('cycle_days' => 'Used with week offset ' . (int)$mx[0]['m'] . '.'));
            }
            cis_sgrp_exec($db, 'DELETE FROM att_shift_pattern_day WHERE pattern_id = ?', 'i', array((int)$id));
            cis_sgrp_exec($db, 'UPDATE att_shift_pattern SET pattern_code = ?, pattern_name = ?, group_id = ?, cycle_days = ?, row_version = row_version + 1, updated_dt = NOW(), updated_by = ?, updated_ip = ? WHERE id = ?',
                'ssiissi', array($d['pattern_code'], $d['pattern_name'], $d['group_id'], $d['cycle_days'], $actor['user'], $actor['ip'], (int)$id),
                array(1062 => array('duplicate_code', 'A rotation pattern with this code already exists. Nothing was saved.', array('pattern_code' => 'This code is already used by another pattern.')),
                      1451 => array('in_use', 'This pattern is used by a staff configuration: its shift group cannot change. Nothing was saved.', array('group_id' => 'The pattern is in use.'))));
            cis_spat_write_days($db, $id, $d['group_id'], $d['days']);
            $after = cis_spat_get($db, $id, $today);
            cis_spat_history($db, $batch, $id, 'UPDATE', cis_spat_view($before), cis_spat_view($after), $actor);
            mysqli_commit($db);
        } catch (Throwable $e) {
            mysqli_rollback($db);
            throw $e;
        }
        return array('before' => $before, 'pattern' => $after, 'batch' => $batch);
    }

    /*
     * Activate / deactivate. Deactivating is refused while a configuration row uses the pattern today or later; activating needs an active
     * group, active shifts on every shift day and applies the active-name rule. Returns array('before', 'pattern', 'changed', 'batch').
     */
    function cis_spat_set_active($db, $id, $expected_version, $active, $today, array $actor)
    {
        $active = $active ? 1 : 0;
        $batch = cis_sgrp_batch();
        mysqli_begin_transaction($db);
        try {
            $row = cis_spat_lock($db, $id, $expected_version);
            $before = cis_spat_get($db, $id, $today);
            if ((int)$row['is_active'] === $active) { mysqli_commit($db); return array('before' => $before, 'pattern' => $before, 'changed' => false, 'batch' => $batch); }
            if (!$active) {
                $n = cis_shift_rows($db, 'SELECT COUNT(*) n FROM att_staff_schedule_cfg WHERE pattern_id = ? AND (effective_to IS NULL OR effective_to >= ?) FOR UPDATE', 'is', array((int)$id, $today));
                if ((int)$n[0]['n'] > 0) throw new CisShiftError('in_use', 'This rotation pattern is used by employees today or later (' . (int)$n[0]['n'] . ' configuration row(s)). End or change those assignments first. The pattern stays active.');
            } else {
                $g = cis_shift_rows($db, 'SELECT group_code, is_active FROM att_shift_group WHERE id = ? LOCK IN SHARE MODE', 'i', array((int)$row['group_id']));
                if ((int)$g[0]['is_active'] !== 1) throw new CisShiftError('inactive_group', 'Shift group ' . $g[0]['group_code'] . ' is inactive: activate the group first. The pattern stays inactive.');
                $off = array_values(array_unique(array_column(cis_shift_rows($db, 'SELECT m.shift_code FROM att_shift_pattern_day d JOIN att_shift_master m ON m.id = d.shift_id WHERE d.pattern_id = ? AND m.is_active = 0 ORDER BY m.shift_code LOCK IN SHARE MODE', 'i', array((int)$id)), 'shift_code')));
                if ($off) throw new CisShiftError('inactive_shift', 'The pattern uses inactive shifts: ' . implode(', ', $off) . '. Change those days first. The pattern stays inactive.');
                $same = cis_shift_rows($db, 'SELECT pattern_code FROM att_shift_pattern WHERE is_active = 1 AND id <> ? AND pattern_name = ? LIMIT 1', 'is', array((int)$id, $row['pattern_name']));
                if ($same) throw new CisShiftError('duplicate_name', 'An active rotation pattern with this name already exists: ' . $same[0]['pattern_code'] . '. The pattern stays inactive.');
            }
            cis_sgrp_exec($db, 'UPDATE att_shift_pattern SET is_active = ?, row_version = row_version + 1, updated_dt = NOW(), updated_by = ?, updated_ip = ? WHERE id = ?',
                'issi', array($active, $actor['user'], $actor['ip'], (int)$id));
            $after = cis_spat_get($db, $id, $today);
            cis_spat_history($db, $batch, $id, $active ? 'ACTIVATE' : 'DEACTIVATE', cis_spat_view($before), cis_spat_view($after), $actor);
            mysqli_commit($db);
        } catch (Throwable $e) {
            mysqli_rollback($db);
            throw $e;
        }
        return array('before' => $before, 'pattern' => $after, 'changed' => true, 'batch' => $batch);
    }

    /* Delete a pattern no configuration row has ever referred to (its history rows stay). Returns array('before', 'batch'). */
    function cis_spat_delete($db, $id, $expected_version, array $actor, $today)
    {
        $batch = cis_sgrp_batch();
        mysqli_begin_transaction($db);
        try {
            cis_spat_lock($db, $id, $expected_version);
            $before = cis_spat_get($db, $id, $today);
            $n = cis_shift_rows($db, 'SELECT COUNT(*) n FROM att_staff_schedule_cfg WHERE pattern_id = ? FOR UPDATE', 'i', array((int)$id));
            if ((int)$n[0]['n'] > 0) throw new CisShiftError('in_use', 'This rotation pattern is referred to by ' . (int)$n[0]['n'] . ' staff configuration row(s) (past, current or future) and cannot be deleted. Deactivate it instead once nobody uses it any more. Nothing was deleted.');
            cis_sgrp_exec($db, 'DELETE FROM att_shift_pattern_day WHERE pattern_id = ?', 'i', array((int)$id));
            cis_sgrp_exec($db, 'DELETE FROM att_shift_pattern WHERE id = ?', 'i', array((int)$id),
                array(1451 => array('in_use', 'This rotation pattern is referred to by a staff configuration and cannot be deleted. Nothing was deleted.')));
            cis_spat_history($db, $batch, $id, 'DELETE', cis_spat_view($before), null, $actor);
            mysqli_commit($db);
        } catch (Throwable $e) {
            mysqli_rollback($db);
            throw $e;
        }
        return array('before' => $before, 'batch' => $batch);
    }

    /* the latest history rows of a pattern (also after it was deleted) */
    function cis_spat_history_list($db, $id, $limit = 50)
    {
        $out = array();
        foreach (cis_shift_rows($db, "SELECT action, before_json, after_json, changed_by, changed_dt FROM att_shift_audit_log WHERE entity = 'PATTERN' AND entity_id = ? ORDER BY id DESC LIMIT " . (int)$limit, 'i', array((int)$id)) as $r)
            $out[] = array('action' => $r['action'], 'before' => json_decode((string)$r['before_json'], true), 'after' => json_decode((string)$r['after_json'], true), 'changed_by' => $r['changed_by'], 'changed_dt' => $r['changed_dt']);
        return $out;
    }
}
