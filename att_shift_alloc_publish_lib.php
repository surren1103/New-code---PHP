<?PHP
/*
 * Monthly Staff Shift Scheduling - shared library, part 4: MONTHLY SHIFT ALLOCATION, PUBLICATION (att_shift_schedule_publish,
 * att_shift_schedule_version, att_shift_schedule_snapshot; database update 010). Builds on the read side (cis_salc_grid) and the save
 * side (locking reads, history), which it only calls.
 *
 * The unit is ONE department and ONE payroll month: the department's non-cleared days stored under that payroll month (each employee's
 * days lie in his / her own period of the month). States: DRAFT (never published) -> PUBLISHED (version 1) -> AMENDED (changed after a
 * publication; the save sets it) -> PUBLISHED (version 2) -> ...
 *
 * Publish (DRAFT or AMENDED only; one transaction, all or nothing):
 *   - the unit's row_version must equal the one the user loaded (unit_version): a save or another publication in the meantime is a conflict;
 *   - the account must see EVERY employee of the unit (Global; a Limit account whose dept_staff list covers them all) - else denied;
 *   - every day of the unit is checked against the grid built inside the transaction after the locks: the employee is listed (Rotational,
 *     in the department), the date is in his / her own payroll period, nothing makes the date unallocatable (not employed, not Rotational,
 *     group inactive, ambiguous calendar), the day is not stale (configuration / group / payroll month / shift / eligibility / holiday note);
 *     the department has no Regular employee with allocations (stale_regular) and no stale day of the month at all. Any issue blocks
 *     the whole publication (code 'blocked', every issue listed). A locked / closed period refuses it (period_locked) - Global included;
 *   - an empty unit (no shift or weekly off) is not published (code 'empty');
 *   - a republication (AMENDED) needs a reason (the version note); the first publication's reason is optional;
 *   - version number = published_version + 1 under the unit's row lock (and UNIQUE (publish_id, version_no) as a backstop);
 *   - the snapshot copies, per day, the EMPLOYEE'S CODE AND DISPLAY NAME as the profile has them at publication time (database update
 *     011; an employee without code or name blocks the publication), the shift's code, name, type, start / end time, break, cross-midnight
 *     flag, working minutes and colour, the holiday flag and the note - a published version never depends on any other row again, and
 *     nothing of it (employee identity included) is ever read live from the profile when it is shown;
 *   - content hash: md5 of the canonical snapshot (cis_salc_snapshot_hash, the identity included); computed BEFORE the version row is
 *     inserted (version rows can never be updated), then recomputed from the snapshot rows read back - a difference rolls everything back;
 *     cis_salc_published() verifies it on every read (hash_ok);
 *   - the unit becomes PUBLISHED with the new version; history: att_shift_audit_log SCHED_UNIT PUBLISH; the existing locks are checked once
 *     more just before the commit.
 * Versions and snapshots are only ever INSERTED (the database triggers of 010 reject any UPDATE / DELETE). What employees and HODs will see
 * (a later part) is cis_salc_published(): the snapshot of the unit's published_version - unchanged while the unit is AMENDED.
 */
require_once(__DIR__ . '/att_shift_alloc_save_lib.php');

if (!function_exists('cis_salc_publish')) {

    /* the frozen employee identity columns of database update 011 exist (publication needs them) */
    function cis_salc_identity_installed($db)
    {
        $r = cis_shift_rows($db, "SELECT COUNT(*) n FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_shift_schedule_snapshot' AND COLUMN_NAME IN ('employee_code', 'employee_name')");
        return (int)$r[0]['n'] === 2;
    }

    /* the canonical form of snapshot rows (every value a string, ordered by employee and date) and its md5; the frozen identity included */
    function cis_salc_snapshot_canon(array $rows)
    {
        $keys = array('staff_pk', 'employee_code', 'employee_name', 'duty_date', 'day_kind', 'shift_id', 'shift_code', 'shift_name', 'shift_type', 'start_time', 'end_time', 'break_minutes', 'crosses_midnight', 'work_minutes', 'display_color', 'is_holiday', 'note');
        $o = array();
        foreach ($rows as $r) { $x = array(); foreach ($keys as $k) $x[] = $r[$k] === null ? '' : (string)$r[$k]; $o[] = $x; }
        usort($o, function ($a, $b) { return ((int)$a[0] - (int)$b[0]) ?: strcmp($a[3], $b[3]); });
        return $o;
    }

    /* do snapshot rows $rows still give the stored content hash $hash (any changed value - identity, shift data, note - does not) */
    function cis_salc_snapshot_verify($dept, $ref, array $rows, $hash)
    {
        return hash_equals((string)$hash, cis_salc_snapshot_hash($dept, $ref, $rows));
    }

    function cis_salc_snapshot_hash($dept, $ref, array $rows)
    {
        return md5(json_encode(array('dept_id' => (string)(int)$dept, 'payroll_month' => (string)$ref, 'rows' => cis_salc_snapshot_canon($rows)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    function cis_salc_snapshot_cols()
    {
        return 'staff_pk, employee_code, employee_name, duty_date, day_kind, shift_id, shift_code, shift_name, shift_type, start_time, end_time, break_minutes, crosses_midnight, work_minutes, display_color, is_holiday, note';
    }

    /*
     * What is published for department $dept, payroll month $ref: null (never published) or array(unit status, version_no, version_id,
     * content_hash, hash_ok (recomputed from the rows), published_dt, published_by, note, staff_count, day_count, rows). Read only.
     */
    function cis_salc_published($db, $dept, $ref)
    {
        $u = cis_shift_rows($db, 'SELECT id, status, published_version FROM att_shift_schedule_publish WHERE dept_id = ? AND payroll_month = ?', 'is', array((int)$dept, $ref));
        if (!$u || (int)$u[0]['published_version'] < 1) return null;
        $v = cis_shift_rows($db, 'SELECT * FROM att_shift_schedule_version WHERE publish_id = ? AND version_no = ?', 'ii', array((int)$u[0]['id'], (int)$u[0]['published_version']));
        if (!$v) throw new RuntimeException('published version missing');
        $v = $v[0];
        $rows = cis_shift_rows($db, 'SELECT ' . cis_salc_snapshot_cols() . ' FROM att_shift_schedule_snapshot WHERE version_id = ? ORDER BY staff_pk, duty_date', 'i', array((int)$v['id']));
        return array('status' => (string)$u[0]['status'], 'version_no' => (int)$v['version_no'], 'version_id' => (int)$v['id'], 'content_hash' => (string)$v['content_hash'],
            'hash_ok' => cis_salc_snapshot_verify($dept, $ref, $rows, $v['content_hash']) ? 1 : 0, 'published_dt' => (string)$v['published_dt'], 'published_by' => (string)$v['published_by'],
            'note' => (string)$v['note'], 'staff_count' => (int)$v['staff_count'], 'day_count' => (int)$v['day_count'], 'rows' => $rows);
    }

    /*
     * cis_salc_published() as account $scope may see it: a Limit account whose staff list is populated gets only the rows of ITS employees
     * (rows_limited = 1), as the grid lists only them. hash_ok, staff_count and day_count stay those of the whole version (verified on all rows).
     */
    function cis_salc_published_visible($db, array $scope, $dept, $ref)
    {
        $p = cis_salc_published($db, $dept, $ref);
        if (!$p) return $p;
        $p['rows_limited'] = $scope['restricted'] ? 1 : 0;
        if ($scope['restricted']) $p['rows'] = array_values(array_filter($p['rows'], function ($r) use ($scope) { return in_array((int)$r['staff_pk'], $scope['ids'], true); }));
        return $p;
    }

    /* every version of the unit (newest first), without rows */
    function cis_salc_versions($db, $dept, $ref)
    {
        return cis_shift_rows($db, 'SELECT v.id, v.version_no, v.note, v.staff_count, v.day_count, v.content_hash, v.published_dt, v.published_by FROM att_shift_schedule_version v
                                    JOIN att_shift_schedule_publish p ON p.id = v.publish_id WHERE p.dept_id = ? AND p.payroll_month = ? ORDER BY v.version_no DESC', 'is', array((int)$dept, $ref));
    }

    /*
     * Publish the unit (POST: dept_id, payroll_month, unit_version, note) for account $scope as $actor on server date $today. Returns
     * array(version_no, version_id, content_hash, staff_count, day_count, status). Throws CisShiftError: invalid | denied | not_installed |
     * conflict | empty | blocked (errors = every issue) | reason_required | period_locked | no_change (already published, nothing changed).
     */
    function cis_salc_publish($db, array $scope, array $post, array $actor, $today)
    {
        if (!cis_salc_installed($db)) throw new CisShiftError('not_installed', 'The Shift Allocation tables are not available (database update 010 has not been applied). Please contact the system administrator.');
        if (!cis_salc_identity_installed($db)) throw new CisShiftError('not_installed', 'Publication needs database update 011 (frozen employee identity), which has not been applied. Please contact the system administrator. Nothing was published.');
        if (cis_scfg_date((string)$today) === null) throw new CisShiftError('invalid', 'The server date could not be read.');
        $dept = (is_string($post['dept_id'] ?? null) && preg_match('/^[1-9][0-9]{0,9}$/', $post['dept_id'])) ? (int)$post['dept_id'] : null;
        $ref = cis_salc_month_ref(is_string($post['payroll_month'] ?? null) ? $post['payroll_month'] : '');
        $uv = (is_string($post['unit_version'] ?? null) && preg_match('/^[0-9]{1,10}$/', $post['unit_version'])) ? (int)$post['unit_version'] : null;
        $note = cis_shift_text($post['note'] ?? '', 500);
        $err = array();
        if ($dept === null) $err['dept_id'] = 'Choose a department.';
        if ($ref === null) $err['payroll_month'] = 'Choose a payroll month.';
        if ($uv === null) $err['unit_version'] = 'Reload the schedule and try again.';
        if ($note === null) $err['note'] = 'The reason may have at most 500 characters.';
        if ($err) throw new CisShiftError('invalid', 'The request is not valid. Nothing was published.', $err);
        $batch = cis_sgrp_batch();
        mysqli_query($db, 'SET TRANSACTION ISOLATION LEVEL READ COMMITTED');      // the next transaction only
        mysqli_begin_transaction($db);
        try {
            // 1. the unit row first (a save locks it first too: a publication and a save of the unit never interleave)
            $u = cis_salc_lock_rows($db, 'SELECT * FROM att_shift_schedule_publish WHERE dept_id = ? AND payroll_month = ? FOR UPDATE', 'is', array($dept, $ref));
            if (!$u) throw new CisShiftError('empty', 'This department has no shift allocation for this payroll month. Nothing was published.');
            $u = $u[0];
            if ((int)$u['row_version'] !== $uv) throw new CisShiftError('conflict', 'The schedule was changed or published by someone else in the meantime. Reload and try again. Nothing was published.');
            if ($u['status'] === 'PUBLISHED') throw new CisShiftError('no_change', 'Version ' . (int)$u['published_version'] . ' is already published and nothing has changed since. Nothing was published.');
            if ($u['status'] === 'AMENDED' && $note === '') throw new CisShiftError('reason_required', 'The schedule was changed after its publication: enter the reason for the new version. Nothing was published.', array('note' => 'A reason is required.'));
            // 2. the unit's days, the employees' configuration rows (the 4C lock), the shifts, groups and the month's lock row
            $days = cis_salc_lock_rows($db, "SELECT * FROM att_shift_schedule_day WHERE dept_id = ? AND payroll_month = ? ORDER BY staff_pk, duty_date FOR UPDATE", 'is', array($dept, $ref));
            $live = array_values(array_filter($days, function ($r) { return $r['day_kind'] !== 'CLEARED'; }));
            if (!$live) throw new CisShiftError('empty', 'There is no shift or weekly off to publish for this department and payroll month (everything is cleared). Nothing was published.');
            $pks = array_values(array_unique(array_map('intval', array_column($live, 'staff_pk')))); sort($pks);
            if ($scope['restricted'] && array_diff($pks, $scope['ids'])) throw new CisShiftError('denied', 'You can publish only a schedule whose employees are all in your staff list. Nothing was published.');
            foreach ($pks as $pk) cis_salc_lock_rows($db, 'SELECT id FROM att_staff_schedule_cfg WHERE staff_pk = ? ORDER BY effective_from FOR UPDATE', 'i', array($pk));
            $sids = array_values(array_unique(array_filter(array_map(function ($r) { return $r['shift_id'] === null ? 0 : (int)$r['shift_id']; }, $live))));
            $gids = array_values(array_unique(array_map('intval', array_column($live, 'group_id'))));
            if ($gids) cis_salc_lock_rows($db, 'SELECT id FROM att_shift_group WHERE id IN (' . cis_shift_in(count($gids)) . ') LOCK IN SHARE MODE', str_repeat('i', count($gids)), $gids);
            $shift = array();
            if ($sids) foreach (cis_salc_lock_rows($db, 'SELECT * FROM att_shift_master WHERE id IN (' . cis_shift_in(count($sids)) . ') LOCK IN SHARE MODE', str_repeat('i', count($sids)), $sids) as $s) $shift[(int)$s['id']] = $s;
            cis_salc_lock_rows($db, 'SELECT id FROM att_period_lock WHERE lock_month = ? LOCK IN SHARE MODE', 's', array($ref));

            // 3. validation: the grid as the account sees it now
            $grid = cis_salc_grid($db, $scope, $dept, $ref, array(), $today);
            $rows = array(); foreach ($grid['rows'] as $r) $rows[$r['staff_pk']] = $r;
            $stale = array(); foreach ($grid['stale_regular'] as $r) $stale[$r['staff_pk']] = $r;
            $issues = array(); $lockMsg = null;
            foreach ($stale as $pk => $r) $issues["employee.$pk"] = $r['staff_code'] . ': allocations remain for an employee who is not Rotational / not in the department on these dates (' . implode(', ', array_keys($r['days'])) . '). Clear them first.';
            foreach ($live as $d) {
                $pk = (int)$d['staff_pk']; $dt = (string)$d['duty_date']; $key = "$pk|$dt";
                if (isset($stale[$pk])) continue;
                $row = $rows[$pk] ?? null;
                if (!$row) { $issues[$key] = 'The employee is not in this department\'s Shift Allocation for this month.'; continue; }
                if ($row['read_only']) {
                    if (array_intersect(array('period_locked', 'period_closed'), $row['row_reasons'])) { $lockMsg = $row['lock']['message']; continue; }
                    $issues[$key] = $row['policy']['problem'] !== '' ? $row['policy']['problem'] : 'The payroll period of this employee cannot be verified.'; continue;
                }
                $cell = $row['cells'][$dt] ?? null;
                if (!$cell) { $issues[$key] = $row['staff_code'] . ' ' . $dt . ': the date is outside the employee\'s payroll period.'; continue; }
                if ($cell['stale']) { $issues[$key] = $row['staff_code'] . ' ' . $dt . ': the allocation no longer matches (' . implode(', ', $cell['stale']) . '). Correct or clear it.'; continue; }
                if ($cell['reasons']) { $issues[$key] = $row['staff_code'] . ' ' . $dt . ': ' . cis_salc_reason_text($cell['reasons'][0]); continue; }
                if ($d['day_kind'] === 'SHIFT' && !isset($shift[(int)$d['shift_id']])) { $issues[$key] = $row['staff_code'] . ' ' . $dt . ': the shift no longer exists.'; continue; }
            }
            // the employee identity frozen into the snapshot: the profile's code and display name NOW (cis_scfg_staff() -> cis_scfg_display_name(), as the grid shows it)
            $who = array();
            foreach ($pks as $pk) {
                $st = cis_scfg_staff($db, $pk);
                if (!$st || trim($st['staff_code']) === '' || trim($st['staff_name']) === '') { $issues["employee.$pk"] = 'The employee profile has no code or no name: it cannot be frozen into the published schedule.'; continue; }
                $who[$pk] = array('code' => mb_substr(trim($st['staff_code']), 0, 70, 'UTF-8'), 'name' => mb_substr($st['staff_name'], 0, 200, 'UTF-8'));
            }
            if ($lockMsg !== null) throw new CisShiftError('period_locked', $lockMsg . ' Nothing was published.');
            if ($issues) throw new CisShiftError('blocked', count($issues) . ' issue(s) must be resolved before publishing. Nothing was published.', $issues);

            // 4. the snapshot and its hash (computed before the version row, which can never be updated)
            $snap = array();
            foreach ($live as $d) {
                $s = $d['day_kind'] === 'SHIFT' ? $shift[(int)$d['shift_id']] : null;
                $snap[] = array('staff_pk' => (int)$d['staff_pk'], 'employee_code' => $who[(int)$d['staff_pk']]['code'], 'employee_name' => $who[(int)$d['staff_pk']]['name'], 'duty_date' => (string)$d['duty_date'], 'day_kind' => (string)$d['day_kind'], 'shift_id' => $s ? (int)$s['id'] : null,
                    'shift_code' => $s ? (string)$s['shift_code'] : '', 'shift_name' => $s ? (string)$s['shift_name'] : '', 'shift_type' => $s ? (string)$s['shift_type'] : '',
                    'start_time' => $s ? (string)$s['start_time'] : null, 'end_time' => $s ? (string)$s['end_time'] : null, 'break_minutes' => $s ? (int)$s['break_minutes'] : 0,
                    'crosses_midnight' => $s ? (int)$s['crosses_midnight'] : 0, 'work_minutes' => $s ? (int)$s['work_minutes'] : 0, 'display_color' => $s ? (string)$s['display_color'] : '',
                    'is_holiday' => (int)$d['is_holiday'], 'note' => (string)$d['note']);
            }
            $hash = cis_salc_snapshot_hash($dept, $ref, $snap);
            $vno = (int)$u['published_version'] + 1;
            cis_sgrp_exec($db, 'INSERT INTO att_shift_schedule_version (publish_id, version_no, note, staff_count, day_count, content_hash, published_dt, published_by, published_ip, user_agent) VALUES (?, ?, ?, ?, ?, ?, UTC_TIMESTAMP(), ?, ?, ?)',
                'iisiissss', array((int)$u['id'], $vno, $note, count($pks), count($snap), $hash, $actor['user'], $actor['ip'], substr((string)($actor['ua'] ?? ''), 0, 255)),
                array(1062 => array('conflict', 'This version was published by someone else at the same moment. Reload. Nothing was published.')));
            $vid = (int)mysqli_insert_id($db);
            foreach (array_chunk($snap, 200) as $chunk) {
                $ph = array(); $types = ''; $vals = array();
                foreach ($chunk as $x) {
                    // version_id, staff_pk, employee_code, employee_name, duty_date, day_kind, shift_id, shift_code, shift_name, shift_type, start_time, end_time,
                    // break_minutes, crosses_midnight, work_minutes, display_color, is_holiday, note
                    $ph[] = '(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'; $types .= 'iissssisssssiiisis';
                    array_push($vals, $vid, $x['staff_pk'], $x['employee_code'], $x['employee_name'], $x['duty_date'], $x['day_kind'], $x['shift_id'], $x['shift_code'], $x['shift_name'], $x['shift_type'],
                        $x['start_time'], $x['end_time'], $x['break_minutes'], $x['crosses_midnight'], $x['work_minutes'], $x['display_color'], $x['is_holiday'], $x['note']);
                }
                cis_sgrp_exec($db, 'INSERT INTO att_shift_schedule_snapshot (version_id, ' . cis_salc_snapshot_cols() . ') VALUES ' . implode(', ', $ph), $types, $vals,
                    array(4025 => array('invalid', 'A day of the schedule cannot be frozen (incomplete shift data or employee identity). Nothing was published.')));
            }
            $back = cis_shift_rows($db, 'SELECT ' . cis_salc_snapshot_cols() . ' FROM att_shift_schedule_snapshot WHERE version_id = ?', 'i', array($vid));
            if (count($back) !== count($snap) || !cis_salc_snapshot_verify($dept, $ref, $back, $hash)) throw new RuntimeException('snapshot verification failed');

            // 5. the unit: PUBLISHED with the new version
            $k = cis_sgrp_exec($db, "UPDATE att_shift_schedule_publish SET status = 'PUBLISHED', published_version = ?, published_dt = UTC_TIMESTAMP(), published_by = ?, row_version = row_version + 1, updated_dt = UTC_TIMESTAMP(), updated_by = ?, updated_ip = ?
                                     WHERE id = ? AND row_version = ?", 'isssii', array($vno, $actor['user'], $actor['user'], $actor['ip'], (int)$u['id'], $uv));
            if ($k !== 1) throw new CisShiftError('conflict', 'The schedule was changed by someone else in the meantime. Reload and try again. Nothing was published.');
            cis_salc_history($db, $batch, 'SCHED_UNIT', (int)$u['id'], null, 'PUBLISH', array('status' => (string)$u['status'], 'published_version' => (int)$u['published_version']),
                array('status' => 'PUBLISHED', 'published_version' => $vno, 'version_id' => $vid, 'content_hash' => $hash, 'staff_count' => count($pks), 'day_count' => count($snap)), $actor, $note);

            // 6. the existing locks once more, just before the commit
            foreach ($rows as $pk => $r) if (in_array($pk, $pks, true)) {
                $lock = cis_plock_check($db, array($pk), array(array($r['period'][0], $r['period'][1])), false, true);
                if (!$lock['ok']) throw new CisShiftError('period_locked', $lock['message'] . ' Nothing was published.');
            }
            mysqli_commit($db);
        } catch (Throwable $e) {
            try { mysqli_rollback($db); } catch (Throwable $e2) { }
            if (!($e instanceof CisShiftError) && (($e instanceof mysqli_sql_exception && in_array((int)$e->getCode(), array(1205, 1213), true)) || preg_match('/\((1205|1213)\)/', $e->getMessage())))
                throw new CisShiftError('conflict', 'The schedule is being changed or published by someone else at the same moment. Try again. Nothing was published.');
            throw $e;
        }
        return array('version_no' => $vno, 'version_id' => $vid, 'content_hash' => $hash, 'staff_count' => count($pks), 'day_count' => count($snap), 'status' => 'PUBLISHED', 'batch' => $batch);
    }
}
