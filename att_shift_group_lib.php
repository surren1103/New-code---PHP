<?PHP
/*
 * Monthly Staff Shift Scheduling - shared library, part 2: SHIFT GROUPS and their ALLOWED SHIFTS (database update 009).
 * Builds on att_shift_lib.php (Shift Master: values, prepared statements, departments / categories, log_tb audit), which is not changed.
 *
 * A shift group collects the shifts its Rotational employees may work. Rules enforced here (the endpoint only parses the request):
 *   - code: 1-20 characters A-Z 0-9 _ - (stored upper case), unique among ALL groups (database key, case-insensitive);
 *   - name: 1-100 characters, unique among ACTIVE groups; optional home department (a live staff_dept_master row); description <= 255;
 *   - allowed shifts: only ACTIVE Shift Master entries; with a home department, a shift that is limited to departments must include it;
 *     changing the home department is refused while an allowed shift would no longer be eligible; one row per group and shift (database key);
 *   - a shift cannot be removed from a group while a rotation pattern of the group uses it (checked here, and by the database: composite FK);
 *   - a group cannot be deactivated while a staff configuration row assigns it today or later (att_staff_schedule_cfg);
 *   - every change is a transaction that locks the group row (SELECT ... FOR UPDATE) and checks its row_version; adding or removing an
 *     allowed shift also increments the group's row_version, so two people can never change one group's shift list at the same time.
 * Category eligibility of a shift is shown with each allowed shift; it is enforced for each EMPLOYEE when one is assigned (later part).
 * A shift in a group is "in use" for the Shift Master (att_shift_lib.php cis_shift_usage): its times and break can no longer change.
 * Audit: every successful change is written to att_shift_audit_log (before / after, in the same transaction) and, as every refused or failed
 * request, to log_tb (cis_shift_audit). Nothing in attendance or payroll reads these tables.
 */
require_once(__DIR__ . '/att_shift_lib.php');

if (!function_exists('cis_sgrp_installed')) {

    define('CIS_SGRP_PAGE', 'att_shift_group.php');

    /* the six tables of database update 009 exist */
    function cis_sgrp_installed($db)
    {
        try {
            $r = cis_shift_rows($db, "SELECT COUNT(*) n FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN
                ('att_shift_group', 'att_shift_group_shift', 'att_shift_pattern', 'att_shift_pattern_day', 'att_staff_schedule_cfg', 'att_shift_audit_log')");
            return (int)$r[0]['n'] === 6 && cis_shift_installed($db);
        } catch (Throwable $e) {
            return false;
        }
    }

    /* a prepared write; duplicate key (1062) and foreign-key refusals (1451 / 1452) are reported as CisShiftError of the given kinds */
    function cis_sgrp_exec($db, $sql, $types, array $params, array $on = array())
    {
        try {
            $st = mysqli_prepare($db, $sql);
            if (!$st) throw new RuntimeException('prepare failed');
            if ($types !== '') mysqli_stmt_bind_param($st, $types, ...$params);
            $ok = mysqli_stmt_execute($st);
            $errno = mysqli_stmt_errno($st);
            $n = mysqli_stmt_affected_rows($st);
            mysqli_stmt_close($st);
        } catch (mysqli_sql_exception $e) {
            $ok = false;
            $errno = $e->getCode();
        }
        if (!$ok) {
            if (isset($on[(int)$errno])) throw new CisShiftError($on[(int)$errno][0], $on[(int)$errno][1], $on[(int)$errno][2] ?? array());
            throw new RuntimeException('write failed (' . (int)$errno . ')');
        }
        return $n;
    }

    function cis_sgrp_batch() { return bin2hex(random_bytes(16)); }

    /* one append-only history row (inside the caller's transaction) */
    function cis_sgrp_history($db, $batch, $entity, $entity_id, $action, $before, $after, array $actor, $reason = '')
    {
        $enc = function ($v) { return $v === null ? null : json_encode($v, JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR); };
        cis_sgrp_exec($db, 'INSERT INTO att_shift_audit_log (batch_id, entity, entity_id, staff_pk, action, before_json, after_json, reason, page, changed_by, changed_ip, changed_dt, user_agent)
                            VALUES (?, ?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)',
            'ssissssssss', array($batch, $entity, (int)$entity_id, $action, $enc($before), $enc($after), (string)$reason, CIS_SGRP_PAGE, $actor['user'], $actor['ip'], substr((string)($actor['ua'] ?? ''), 0, 255)));
    }

    /* ------------------------------------------------------------------ reads */

    /* department scope ids of each shift (empty = every department) */
    function cis_sgrp_shift_scopes($db, array $shift_ids)
    {
        return cis_shift_scopes($db, array_values(array_unique(array_map('intval', $shift_ids))));
    }

    /* is the shift (scope rows $scope) eligible for home department $dept (0 / null = no home department: always) */
    function cis_sgrp_dept_ok(array $scope, $dept)
    {
        return !$dept || !$scope['DEPT'] || in_array((int)$dept, $scope['DEPT'], true);
    }

    function cis_sgrp_public(array $r, array $depts)
    {
        return array(
            'id' => (int)$r['id'], 'group_code' => (string)$r['group_code'], 'group_name' => (string)$r['group_name'],
            'dept_id' => $r['dept_id'] === null ? null : (int)$r['dept_id'], 'dept_name' => $r['dept_id'] === null ? '' : ($depts[(int)$r['dept_id']] ?? ('#' . (int)$r['dept_id'])),
            'description' => (string)$r['description'], 'is_active' => (int)$r['is_active'], 'row_version' => (int)$r['row_version'],
            'created_dt' => (string)$r['created_dt'], 'created_by' => (string)$r['created_by'], 'updated_dt' => (string)($r['updated_dt'] ?? ''), 'updated_by' => (string)$r['updated_by'],
        );
    }

    /* $status: 'all' | 'active' | 'inactive'; $today (Y-m-d) for the member counts */
    function cis_sgrp_list($db, $status, $today)
    {
        $w = $status === 'active' ? ' WHERE g.is_active = 1' : ($status === 'inactive' ? ' WHERE g.is_active = 0' : '');
        $rows = cis_shift_rows($db, "SELECT g.*,
                (SELECT COUNT(*) FROM att_shift_group_shift s WHERE s.group_id = g.id) shifts,
                (SELECT COUNT(*) FROM att_shift_group_shift s JOIN att_shift_master m ON m.id = s.shift_id WHERE s.group_id = g.id AND m.is_active = 0) inactive_shifts,
                (SELECT COUNT(*) FROM att_shift_pattern p WHERE p.group_id = g.id) patterns,
                (SELECT COUNT(DISTINCT c.staff_pk) FROM att_staff_schedule_cfg c WHERE c.shift_group_id = g.id AND c.schedule_type = 'ROTATIONAL'
                    AND c.effective_from <= ? AND (c.effective_to IS NULL OR c.effective_to >= ?)) members_today,
                (SELECT COUNT(*) FROM att_staff_schedule_cfg c WHERE c.shift_group_id = g.id AND c.schedule_type = 'ROTATIONAL' AND c.effective_from > ?) future_assignments
              FROM att_shift_group g$w ORDER BY g.is_active DESC, g.group_code", 'sss', array($today, $today, $today));
        $depts = cis_shift_departments($db);
        $out = array();
        foreach ($rows as $r) {
            $p = cis_sgrp_public($r, $depts);
            foreach (array('shifts', 'inactive_shifts', 'patterns', 'members_today', 'future_assignments') as $k) $p[$k] = (int)$r[$k];
            $out[] = $p;
        }
        return $out;
    }

    /* the group, its allowed shifts (with their eligibility and pattern use) and the active shifts that could still be added */
    function cis_sgrp_get($db, $id)
    {
        $r = cis_shift_rows($db, 'SELECT * FROM att_shift_group WHERE id = ?', 'i', array((int)$id));
        if (!$r) return null;
        $depts = cis_shift_departments($db);
        $g = cis_sgrp_public($r[0], $depts);
        $allowed = cis_shift_rows($db, 'SELECT m.*, s.created_dt added_dt, s.created_by added_by,
                (SELECT COUNT(*) FROM att_shift_pattern_day d WHERE d.group_id = s.group_id AND d.shift_id = s.shift_id) pattern_days
              FROM att_shift_group_shift s JOIN att_shift_master m ON m.id = s.shift_id WHERE s.group_id = ? ORDER BY m.start_time, m.shift_code', 'i', array((int)$id));
        $others = cis_shift_rows($db, 'SELECT m.* FROM att_shift_master m WHERE m.is_active = 1 AND NOT EXISTS (SELECT 1 FROM att_shift_group_shift s WHERE s.group_id = ? AND s.shift_id = m.id) ORDER BY m.start_time, m.shift_code', 'i', array((int)$id));
        $sc = cis_sgrp_shift_scopes($db, array_merge(array_column($allowed, 'id'), array_column($others, 'id')));
        $pub = function ($m) use ($sc, $g) {
            $s = cis_shift_row_public($m, $sc[(int)$m['id']]['DEPT'] ?? array(), $sc[(int)$m['id']]['CATEGORY'] ?? array());
            $s['eligible_for_home_dept'] = cis_sgrp_dept_ok($sc[(int)$m['id']] ?? array('DEPT' => array()), $g['dept_id']) ? 1 : 0;
            return $s;
        };
        $g['allowed'] = array();
        foreach ($allowed as $m) { $s = $pub($m); $s['pattern_days'] = (int)$m['pattern_days']; $s['added_dt'] = (string)$m['added_dt']; $s['added_by'] = (string)$m['added_by']; $g['allowed'][] = $s; }
        $g['available'] = array_map($pub, $others);
        return $g;
    }

    /*
     * Members on $date: employees whose ROTATIONAL configuration row assigns this group on that date (read only), with their staff code,
     * name and current department on that date. Also the number of assignments that start after $date.
     */
    function cis_sgrp_members($db, $id, $date)
    {
        $rows = cis_shift_rows($db, "SELECT c.staff_pk, c.effective_from, c.effective_to, c.pattern_id, P.staff_id, P.staff_title, P.staff_name, P.staff_initial,
                (SELECT GROUP_CONCAT(DISTINCT D.department ORDER BY D.department) FROM staff_designation_tb D WHERE D.staff_id = c.staff_pk AND D.del = 1
                    AND D.from_date <= ? AND (D.to_date >= ? OR D.to_date = '0000-00-00' OR D.to_date IS NULL)) depts
              FROM att_staff_schedule_cfg c LEFT JOIN staff_profile_tb P ON P.id = c.staff_pk
             WHERE c.shift_group_id = ? AND c.schedule_type = 'ROTATIONAL' AND c.effective_from <= ? AND (c.effective_to IS NULL OR c.effective_to >= ?)
             ORDER BY P.staff_id, c.staff_pk", 'ssiss', array($date, $date, (int)$id, $date, $date));
        $dn = cis_shift_departments($db);
        $out = array();
        foreach ($rows as $r) {
            $name = trim(trim((string)$r['staff_title']) !== '' ? $r['staff_title'] . '. ' : '') . trim((string)$r['staff_name'] . ' ' . (string)$r['staff_initial']);
            $d = array();
            foreach (array_filter(explode(',', (string)$r['depts'])) as $x) $d[] = $dn[(int)$x] ?? ('#' . (int)$x);
            $out[] = array('staff_pk' => (int)$r['staff_pk'], 'staff_code' => (string)$r['staff_id'], 'staff_name' => trim($name), 'departments' => $d,
                'effective_from' => (string)$r['effective_from'], 'effective_to' => (string)($r['effective_to'] ?? ''), 'has_pattern' => $r['pattern_id'] !== null ? 1 : 0);
        }
        $future = cis_shift_rows($db, "SELECT COUNT(*) n FROM att_staff_schedule_cfg WHERE shift_group_id = ? AND schedule_type = 'ROTATIONAL' AND effective_from > ?", 'is', array((int)$id, $date));
        return array('date' => $date, 'members' => $out, 'future_assignments' => (int)$future[0]['n']);
    }

    /* ------------------------------------------------------------------ validation */

    /* create / edit fields; throws CisShiftError('invalid' | 'duplicate_code' | 'duplicate_name') */
    function cis_sgrp_validate($db, array $in, $self_id = 0, $will_be_active = true)
    {
        $err = array();
        $d = array();
        $code = is_string($in['group_code'] ?? null) ? strtoupper(trim($in['group_code'])) : null;
        if ($code === null || !preg_match('/^[A-Z0-9][A-Z0-9_-]{0,19}$/', $code)) $err['group_code'] = 'Enter a code of 1 to 20 characters: letters, digits, - and _ (starting with a letter or digit).';
        $d['group_code'] = (string)$code;
        $name = cis_shift_text($in['group_name'] ?? null, 100);
        if ($name === null || $name === '') $err['group_name'] = 'Enter a group name of 1 to 100 characters.';
        $d['group_name'] = (string)$name;
        $desc = cis_shift_text($in['description'] ?? '', 255);
        if ($desc === null) $err['description'] = 'The description can have at most 255 characters.';
        $d['description'] = (string)$desc;
        $dept = $in['dept_id'] ?? '';
        if (is_int($dept)) $dept = (string)$dept;
        if ($dept === '' || $dept === null || $dept === '0') $d['dept_id'] = null;
        elseif (!is_string($dept) || !preg_match('/^[1-9][0-9]{0,9}$/', $dept)) { $err['dept_id'] = 'Choose a department or leave it empty.'; $d['dept_id'] = null; }
        else {
            $ok = cis_shift_rows($db, 'SELECT id FROM staff_dept_master WHERE id = ? AND del = 1', 'i', array((int)$dept));
            if (!$ok) $err['dept_id'] = 'The department does not exist or is no longer active.';
            $d['dept_id'] = (int)$dept;
        }
        if ($err) throw new CisShiftError('invalid', 'Please correct the highlighted fields. Nothing was saved.', $err);
        if (cis_shift_rows($db, 'SELECT id FROM att_shift_group WHERE group_code = ? AND id <> ?', 'si', array($code, (int)$self_id)))
            throw new CisShiftError('duplicate_code', 'A shift group with this code already exists. Nothing was saved.', array('group_code' => 'This code is already used by another group (active or inactive).'));
        if ($will_be_active) {
            $same = cis_shift_rows($db, 'SELECT group_code FROM att_shift_group WHERE is_active = 1 AND id <> ? AND group_name = ? LIMIT 1', 'is', array((int)$self_id, $name));
            if ($same) throw new CisShiftError('duplicate_name', 'An active shift group with this name already exists: ' . $same[0]['group_code'] . '. Nothing was saved.', array('group_name' => 'This name is used by active group ' . $same[0]['group_code'] . '.'));
        }
        return $d;
    }

    /* the group row, locked for the rest of the transaction; existence and expected version */
    function cis_sgrp_lock($db, $id, $expected_version)
    {
        $r = cis_shift_rows($db, 'SELECT * FROM att_shift_group WHERE id = ? FOR UPDATE', 'i', array((int)$id));
        if (!$r) throw new CisShiftError('not_found', 'The shift group does not exist.');
        if ((int)$r[0]['row_version'] !== (int)$expected_version)
            throw new CisShiftError('conflict', 'This shift group was changed by someone else in the meantime. Reload and try again. Nothing was saved.');
        return $r[0];
    }

    function cis_sgrp_view($g)
    {
        if (!$g) return null;
        return array('code' => $g['group_code'], 'name' => $g['group_name'], 'dept_id' => $g['dept_id'], 'description' => $g['description'], 'active' => $g['is_active'], 'version' => $g['row_version']);
    }

    /* ------------------------------------------------------------------ writes */

    /* $actor: array('user', 'ip', 'ua'). Returns array('group' => public row, 'batch' => id) */
    function cis_sgrp_create($db, array $in, array $actor)
    {
        $d = cis_sgrp_validate($db, $in, 0, true);
        $batch = cis_sgrp_batch();
        mysqli_begin_transaction($db);
        try {
            cis_sgrp_exec($db, 'INSERT INTO att_shift_group (group_code, group_name, dept_id, description, is_active, row_version, created_dt, created_by, created_ip, updated_by, updated_ip)
                                VALUES (?, ?, ?, ?, 1, 1, NOW(), ?, ?, \'\', \'\')',
                'ssisss', array($d['group_code'], $d['group_name'], $d['dept_id'], $d['description'], $actor['user'], $actor['ip']),
                array(1062 => array('duplicate_code', 'A shift group with this code already exists. Nothing was saved.', array('group_code' => 'This code is already used by another group.'))));
            $id = (int)mysqli_insert_id($db);
            $g = cis_sgrp_get($db, $id);
            cis_sgrp_history($db, $batch, 'GROUP', $id, 'CREATE', null, cis_sgrp_view($g), $actor);
            mysqli_commit($db);
        } catch (Throwable $e) {
            mysqli_rollback($db);
            throw $e;
        }
        return array('group' => cis_sgrp_get($db, $id), 'batch' => $batch);
    }

    /* edit code, name, home department, description. A new home department must keep every allowed shift eligible. */
    function cis_sgrp_update($db, $id, $expected_version, array $in, array $actor)
    {
        $batch = cis_sgrp_batch();
        mysqli_begin_transaction($db);
        try {
            $row = cis_sgrp_lock($db, $id, $expected_version);
            $before = cis_sgrp_get($db, $id);
            $d = cis_sgrp_validate($db, $in, (int)$id, (int)$row['is_active'] === 1);
            if ($d['dept_id'] !== null && $d['dept_id'] !== ($row['dept_id'] === null ? null : (int)$row['dept_id'])) {
                $bad = array();
                $sc = cis_sgrp_shift_scopes($db, array_column($before['allowed'], 'id'));
                foreach ($before['allowed'] as $s) if (!cis_sgrp_dept_ok($sc[$s['id']], $d['dept_id'])) $bad[] = $s['shift_code'];
                if ($bad) throw new CisShiftError('ineligible_dept', 'These allowed shifts are not available to the new home department: ' . implode(', ', $bad) . '. Remove them first or choose another department. Nothing was saved.',
                    array('dept_id' => 'Not eligible for: ' . implode(', ', $bad) . '.'));
            }
            cis_sgrp_exec($db, 'UPDATE att_shift_group SET group_code = ?, group_name = ?, dept_id = ?, description = ?, row_version = row_version + 1, updated_dt = NOW(), updated_by = ?, updated_ip = ? WHERE id = ?',
                'ssisssi', array($d['group_code'], $d['group_name'], $d['dept_id'], $d['description'], $actor['user'], $actor['ip'], (int)$id),
                array(1062 => array('duplicate_code', 'A shift group with this code already exists. Nothing was saved.', array('group_code' => 'This code is already used by another group.'))));
            $after = cis_sgrp_get($db, $id);
            cis_sgrp_history($db, $batch, 'GROUP', $id, 'UPDATE', cis_sgrp_view($before), cis_sgrp_view($after), $actor);
            mysqli_commit($db);
        } catch (Throwable $e) {
            mysqli_rollback($db);
            throw $e;
        }
        return array('before' => $before, 'group' => $after, 'batch' => $batch);
    }

    /*
     * Activate / deactivate. Deactivating is refused while a configuration row assigns the group today ($today) or later; activating applies
     * the active-name rule again. Returns array('before', 'group', 'changed', 'batch').
     */
    function cis_sgrp_set_active($db, $id, $expected_version, $active, $today, array $actor)
    {
        $active = $active ? 1 : 0;
        $batch = cis_sgrp_batch();
        mysqli_begin_transaction($db);
        try {
            $row = cis_sgrp_lock($db, $id, $expected_version);
            $before = cis_sgrp_get($db, $id);
            if ((int)$row['is_active'] === $active) { mysqli_commit($db); return array('before' => $before, 'group' => $before, 'changed' => false, 'batch' => $batch); }
            if (!$active) {
                $n = cis_shift_rows($db, 'SELECT COUNT(*) n FROM att_staff_schedule_cfg WHERE shift_group_id = ? AND (effective_to IS NULL OR effective_to >= ?) FOR UPDATE', 'is', array((int)$id, $today));
                if ((int)$n[0]['n'] > 0) throw new CisShiftError('in_use', 'This shift group is assigned to employees today or later (' . (int)$n[0]['n'] . ' configuration row(s)). End those assignments first. The group stays active.');
            } else {
                $same = cis_shift_rows($db, 'SELECT group_code FROM att_shift_group WHERE is_active = 1 AND id <> ? AND group_name = ? LIMIT 1', 'is', array((int)$id, $row['group_name']));
                if ($same) throw new CisShiftError('duplicate_name', 'An active shift group with this name already exists: ' . $same[0]['group_code'] . '. The group stays inactive.');
            }
            cis_sgrp_exec($db, 'UPDATE att_shift_group SET is_active = ?, row_version = row_version + 1, updated_dt = NOW(), updated_by = ?, updated_ip = ? WHERE id = ?',
                'issi', array($active, $actor['user'], $actor['ip'], (int)$id));
            $after = cis_sgrp_get($db, $id);
            cis_sgrp_history($db, $batch, 'GROUP', $id, $active ? 'ACTIVATE' : 'DEACTIVATE', cis_sgrp_view($before), cis_sgrp_view($after), $actor);
            mysqli_commit($db);
        } catch (Throwable $e) {
            mysqli_rollback($db);
            throw $e;
        }
        return array('before' => $before, 'group' => $after, 'changed' => true, 'batch' => $batch);
    }

    /*
     * Add active, eligible shifts to the group's allowed list (all or nothing). Refused: inactive or unknown shift, a shift not eligible for
     * the home department, a shift already in the list. Returns array('group', 'added' => codes, 'batch').
     */
    function cis_sgrp_add_shifts($db, $id, $expected_version, array $shift_ids, array $actor)
    {
        if (!$shift_ids) throw new CisShiftError('invalid', 'Choose at least one shift to add. Nothing was saved.', array('shift_ids' => 'Choose at least one shift.'));
        $batch = cis_sgrp_batch();
        mysqli_begin_transaction($db);
        try {
            $row = cis_sgrp_lock($db, $id, $expected_version);
            $shifts = cis_shift_rows($db, 'SELECT id, shift_code, is_active FROM att_shift_master WHERE id IN (' . cis_shift_in(count($shift_ids)) . ') FOR UPDATE', str_repeat('i', count($shift_ids)), $shift_ids);
            $byId = array(); foreach ($shifts as $s) $byId[(int)$s['id']] = $s;
            $err = array();
            $sc = cis_sgrp_shift_scopes($db, array_keys($byId));
            $have = array_map('intval', array_column(cis_shift_rows($db, 'SELECT shift_id FROM att_shift_group_shift WHERE group_id = ?', 'i', array((int)$id)), 'shift_id'));
            foreach ($shift_ids as $sid) {
                if (!isset($byId[$sid])) { $err[] = array('unknown', '#' . $sid); continue; }
                $code = $byId[$sid]['shift_code'];
                if ((int)$byId[$sid]['is_active'] !== 1) $err[] = array('inactive_shift', $code);
                elseif (in_array($sid, $have, true)) $err[] = array('duplicate_assignment', $code);
                elseif (!cis_sgrp_dept_ok($sc[$sid], $row['dept_id'])) $err[] = array('ineligible_dept', $code);
            }
            if ($err) {
                $kinds = array_values(array_unique(array_column($err, 0)));
                $txt = array('unknown' => 'do not exist', 'inactive_shift' => 'are inactive', 'duplicate_assignment' => 'are already in this group', 'ineligible_dept' => 'are not available to the group\'s home department');
                $parts = array(); foreach ($kinds as $k) $parts[] = implode(', ', array_column(array_filter($err, function ($e) use ($k) { return $e[0] === $k; }), 1)) . ' ' . $txt[$k];
                throw new CisShiftError(count($kinds) === 1 && $kinds[0] !== 'unknown' ? $kinds[0] : 'invalid', 'These shifts cannot be added: ' . implode('; ', $parts) . '. Nothing was saved.', array('shift_ids' => implode('; ', $parts)));
            }
            $before = cis_sgrp_get($db, $id);
            $added = array();
            foreach ($shift_ids as $sid) {
                cis_sgrp_exec($db, 'INSERT INTO att_shift_group_shift (group_id, shift_id, created_dt, created_by, created_ip) VALUES (?, ?, NOW(), ?, ?)', 'iiss', array((int)$id, (int)$sid, $actor['user'], $actor['ip']),
                    array(1062 => array('duplicate_assignment', 'A shift was added to this group by someone else in the meantime. Reload and try again. Nothing was saved.'),
                          1452 => array('invalid', 'A shift no longer exists. Reload and try again. Nothing was saved.')));
                $added[] = $byId[$sid]['shift_code'];
            }
            cis_sgrp_exec($db, 'UPDATE att_shift_group SET row_version = row_version + 1, updated_dt = NOW(), updated_by = ?, updated_ip = ? WHERE id = ?', 'ssi', array($actor['user'], $actor['ip'], (int)$id));
            $after = cis_sgrp_get($db, $id);
            cis_sgrp_history($db, $batch, 'GROUPSHIFT', $id, 'ADD_SHIFT', array('group' => $before['group_code'], 'shifts' => array_column($before['allowed'], 'shift_code')),
                array('group' => $after['group_code'], 'shifts' => array_column($after['allowed'], 'shift_code'), 'added' => $added), $actor);
            mysqli_commit($db);
        } catch (Throwable $e) {
            mysqli_rollback($db);
            throw $e;
        }
        return array('group' => $after, 'added' => $added, 'batch' => $batch);
    }

    /* Remove one shift from the allowed list; refused while a rotation pattern of the group uses it. Returns array('group', 'removed', 'batch'). */
    function cis_sgrp_remove_shift($db, $id, $expected_version, $shift_id, array $actor)
    {
        $batch = cis_sgrp_batch();
        mysqli_begin_transaction($db);
        try {
            cis_sgrp_lock($db, $id, $expected_version);
            $link = cis_shift_rows($db, 'SELECT s.id, m.shift_code FROM att_shift_group_shift s JOIN att_shift_master m ON m.id = s.shift_id WHERE s.group_id = ? AND s.shift_id = ? FOR UPDATE', 'ii', array((int)$id, (int)$shift_id));
            if (!$link) throw new CisShiftError('not_found', 'This shift is not in the group (it may have been removed in the meantime). Nothing was changed.');
            $code = $link[0]['shift_code'];
            $use = cis_shift_rows($db, 'SELECT COUNT(*) n, COUNT(DISTINCT d.pattern_id) p, GROUP_CONCAT(DISTINCT p.pattern_code ORDER BY p.pattern_code) codes
                                          FROM att_shift_pattern_day d JOIN att_shift_pattern p ON p.id = d.pattern_id WHERE d.group_id = ? AND d.shift_id = ?', 'ii', array((int)$id, (int)$shift_id));
            if ((int)$use[0]['n'] > 0) throw new CisShiftError('in_use', 'Shift ' . $code . ' is used by rotation pattern(s) ' . $use[0]['codes'] . ' of this group and cannot be removed. Change those patterns first. Nothing was changed.');
            $before = cis_sgrp_get($db, $id);
            cis_sgrp_exec($db, 'DELETE FROM att_shift_group_shift WHERE group_id = ? AND shift_id = ?', 'ii', array((int)$id, (int)$shift_id),
                array(1451 => array('in_use', 'Shift ' . $code . ' is used by a rotation pattern of this group and cannot be removed. Nothing was changed.')));
            cis_sgrp_exec($db, 'UPDATE att_shift_group SET row_version = row_version + 1, updated_dt = NOW(), updated_by = ?, updated_ip = ? WHERE id = ?', 'ssi', array($actor['user'], $actor['ip'], (int)$id));
            $after = cis_sgrp_get($db, $id);
            cis_sgrp_history($db, $batch, 'GROUPSHIFT', $id, 'REMOVE_SHIFT', array('group' => $before['group_code'], 'shifts' => array_column($before['allowed'], 'shift_code')),
                array('group' => $after['group_code'], 'shifts' => array_column($after['allowed'], 'shift_code'), 'removed' => $code), $actor);
            mysqli_commit($db);
        } catch (Throwable $e) {
            mysqli_rollback($db);
            throw $e;
        }
        return array('group' => $after, 'removed' => $code, 'batch' => $batch);
    }

    /* the latest history rows of a group (and its allowed-shift changes) */
    function cis_sgrp_history_list($db, $id, $limit = 50)
    {
        $out = array();
        foreach (cis_shift_rows($db, "SELECT entity, action, before_json, after_json, reason, changed_by, changed_dt FROM att_shift_audit_log WHERE entity IN ('GROUP', 'GROUPSHIFT') AND entity_id = ? ORDER BY id DESC LIMIT " . (int)$limit, 'i', array((int)$id)) as $r)
            $out[] = array('entity' => $r['entity'], 'action' => $r['action'], 'before' => json_decode((string)$r['before_json'], true), 'after' => json_decode((string)$r['after_json'], true), 'changed_by' => $r['changed_by'], 'changed_dt' => $r['changed_dt']);
        return $out;
    }
}
