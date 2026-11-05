<?PHP
/*
 * Monthly Staff Shift Scheduling - shared library.
 * This release part: SHIFT MASTER (tables att_shift_master, att_shift_scope; database update 008).
 *
 * What a shift is: a named working time (start, end, unpaid break) of one of four types (General / Morning / Evening / Night). An end time at or
 * before the start time means the shift ends on the NEXT day (cross-midnight; a shift belongs to the date it starts). Start = end is not a
 * shift (24-hour shifts are not supported). The span is 1..1439 minutes; the break must be shorter than the span.
 *
 * Eligibility (att_shift_scope): no rows = every department and every staff category. DEPT rows (staff_dept_master.id) restrict the department,
 * CATEGORY rows (edu_setup_tb.id with category='Category', the staff_profile_tb.job_category values) restrict the category; with both, both apply.
 * Eligibility is stored here and used by the scheduling screens of later release parts; nothing in attendance or payroll reads these tables.
 *
 * Rules enforced here (the endpoint only parses the request):
 *   - code: 1-20 characters A-Z 0-9 _ - (stored upper case), unique (case-insensitive) among ALL shifts, active or not;
 *   - name: 1-100 characters, unique among ACTIVE shifts;
 *   - no two ACTIVE shifts with the same start, end and break ("equivalent shift already exists");
 *   - a shift that is referenced by a schedule (later release parts) keeps its times and break; a new shift must be created instead;
 *   - shifts are never deleted: they are deactivated;
 *   - every change is a transaction on the two InnoDB tables, guarded by row_version (optimistic concurrency).
 * No shift is ever created automatically. cis_shift_suggestions() only READS the current working times of active employees (staff_att_time).
 */

if (!function_exists('cis_shift_types')) {

    class CisShiftError extends RuntimeException
    {
        public $kind;      // invalid | duplicate_code | duplicate_definition | duplicate_name | conflict | not_found | in_use | not_installed
        public $errors;    // field => message
        public function __construct($kind, $message, array $errors = array())
        {
            parent::__construct($message);
            $this->kind = $kind;
            $this->errors = $errors;
        }
    }

    function cis_shift_types()
    {
        return array('GENERAL' => 'General Shift', 'MORNING' => 'Morning Shift', 'EVENING' => 'Evening Shift', 'NIGHT' => 'Night Shift');
    }

    /* ------------------------------------------------------------------ values */

    /* 'HH:MM' (or 'HH:MM:00') -> 'HH:MM:00'; anything else -> null */
    function cis_shift_time($v)
    {
        if (!is_string($v)) return null;
        if (!preg_match('/^([01][0-9]|2[0-3]):([0-5][0-9])(?::00)?$/', trim($v), $m)) return null;
        return $m[1] . ':' . $m[2] . ':00';
    }

    function cis_shift_minutes($t) { return (int)substr($t, 0, 2) * 60 + (int)substr($t, 3, 2); }

    /* minutes from start to end, the end on the next day when it is not later than the start; 0 = start equals end (invalid) */
    function cis_shift_span($start, $end) { return (cis_shift_minutes($end) - cis_shift_minutes($start) + 1440) % 1440; }

    function cis_shift_crosses_midnight($start, $end) { return cis_shift_minutes($end) <= cis_shift_minutes($start); }

    /* a single-line text: control characters removed, white space collapsed; null if not a string or longer than $max characters */
    function cis_shift_text($v, $max)
    {
        if (!is_string($v)) return null;
        $v = trim(preg_replace('/\s+/u', ' ', preg_replace('/[\x00-\x1F\x7F]/', ' ', $v)) ?? '');
        return mb_strlen($v, 'UTF-8') > $max ? null : $v;
    }

    /* list of positive integer ids (digits only), de-duplicated; null if any element is not one or there are more than $max */
    function cis_shift_ids($v, $max = 200)
    {
        if ($v === null || $v === '') return array();
        if (!is_array($v)) return null;
        $out = array();
        foreach ($v as $x) {
            if (is_int($x)) $x = (string)$x;
            if (!is_string($x) || !preg_match('/^[1-9][0-9]{0,9}$/', $x)) return null;
            $out[(int)$x] = (int)$x;
        }
        return count($out) > $max ? null : array_values($out);
    }

    /* ------------------------------------------------------------------ database */

    /*
     * rows of a prepared statement ($types: mysqli bind types, one per param). A failed read is never an empty result: the server can report
     * an error (e.g. the lock wait timeout of a FOR UPDATE / LOCK IN SHARE MODE read) when the rows are fetched, so a failed fetch is checked
     * too. Lock wait timeout (1205) / deadlock (1213): CisShiftError 'conflict' (another change of the same rows at the same moment; the
     * caller's transaction is rolled back by its own error handling). Any other failure: RuntimeException('query failed'), as before.
     */
    function cis_shift_rows($db, $sql, $types = '', array $params = array())
    {
        $st = mysqli_prepare($db, $sql);
        if (!$st) throw new RuntimeException('prepare failed');
        if ($types !== '') mysqli_stmt_bind_param($st, $types, ...$params);
        $errno = 0; $res = false;
        try {
            if (!mysqli_stmt_execute($st)) $errno = (int)mysqli_stmt_errno($st) ?: -1;
            else { $res = mysqli_stmt_get_result($st); if ($res === false) $errno = (int)mysqli_stmt_errno($st); }
        } catch (mysqli_sql_exception $e) {
            $errno = (int)$e->getCode() ?: -1;
        }
        if ($errno !== 0) {
            mysqli_stmt_close($st);
            if ($errno === 1205 || $errno === 1213) throw new CisShiftError('conflict', 'The same data is being changed by someone else at this moment. Please try again. Nothing was changed.');
            throw new RuntimeException('query failed');
        }
        $out = array();
        if ($res !== false) while (($r = mysqli_fetch_assoc($res))) $out[] = $r;      // no result set and no error: array(), as before
        mysqli_stmt_close($st);
        return $out;
    }

    /* affected rows of a prepared write; a duplicate key is reported as such (errno 1062) */
    function cis_shift_exec($db, $sql, $types = '', array $params = array())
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
            if ((int)$errno === 1062) throw new CisShiftError('duplicate_code', 'A shift with this code already exists.', array('shift_code' => 'This code is already used by another shift.'));
            throw new RuntimeException('write failed (' . (int)$errno . ')');
        }
        return $n;
    }

    function cis_shift_in($n) { return implode(',', array_fill(0, $n, '?')); }

    /* both Shift Master tables exist (database update 008 applied) */
    function cis_shift_installed($db)
    {
        try {
            $r = cis_shift_rows($db, "SELECT COUNT(*) n FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('att_shift_master', 'att_shift_scope')");
            return (int)$r[0]['n'] === 2;
        } catch (Throwable $e) {
            return false;
        }
    }

    /*
     * Number of schedule rows that use the shift. The tables that can refer to a shift belong to later release parts; a table that does not
     * exist yet counts as no use. (A used shift keeps its times and break.)
     */
    function cis_shift_usage($db, $id)
    {
        $n = 0;
        foreach (array('att_shift_schedule_day', 'att_shift_pattern_day', 'att_shift_group_shift') as $t) {
            $e = cis_shift_rows($db, 'SELECT COUNT(*) n FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', 's', array($t));
            if ((int)$e[0]['n'] === 0) continue;
            $c = cis_shift_rows($db, "SELECT COUNT(*) n FROM `$t` WHERE shift_id = ?", 'i', array((int)$id));
            $n += (int)$c[0]['n'];
        }
        return $n;
    }

    /* live departments and staff categories offered for eligibility (id => name) */
    function cis_shift_departments($db)
    {
        $o = array();
        foreach (cis_shift_rows($db, 'SELECT id, name FROM staff_dept_master WHERE del = 1 ORDER BY d_order + 0, name') as $r) $o[(int)$r['id']] = (string)$r['name'];
        return $o;
    }

    function cis_shift_categories($db)
    {
        $o = array();
        foreach (cis_shift_rows($db, "SELECT id, category_name FROM edu_setup_tb WHERE del = 1 AND category = 'Category' ORDER BY category_order + 0, category_name") as $r) $o[(int)$r['id']] = (string)$r['category_name'];
        return $o;
    }

    function cis_shift_row_public(array $r, array $depts, array $cats)
    {
        $span = cis_shift_span($r['start_time'], $r['end_time']);
        return array(
            'id' => (int)$r['id'], 'shift_code' => (string)$r['shift_code'], 'shift_name' => (string)$r['shift_name'], 'shift_type' => (string)$r['shift_type'],
            'start_time' => substr($r['start_time'], 0, 5), 'end_time' => substr($r['end_time'], 0, 5), 'break_minutes' => (int)$r['break_minutes'],
            'crosses_midnight' => (int)$r['crosses_midnight'], 'span_minutes' => $span, 'work_minutes' => (int)$r['work_minutes'],
            'display_color' => (string)$r['display_color'], 'is_active' => (int)$r['is_active'], 'source_note' => (string)$r['source_note'],
            'row_version' => (int)$r['row_version'],
            'dept_ids' => $depts, 'category_ids' => $cats,
            'created_dt' => (string)$r['created_dt'], 'created_by' => (string)$r['created_by'],
            'updated_dt' => (string)($r['updated_dt'] ?? ''), 'updated_by' => (string)$r['updated_by'],
        );
    }

    function cis_shift_scopes($db, array $ids)
    {
        $o = array();
        foreach ($ids as $id) $o[(int)$id] = array('DEPT' => array(), 'CATEGORY' => array());
        if (!$ids) return $o;
        foreach (cis_shift_rows($db, 'SELECT shift_id, scope_type, scope_value FROM att_shift_scope WHERE shift_id IN (' . cis_shift_in(count($ids)) . ') ORDER BY scope_type, scope_value', str_repeat('i', count($ids)), array_map('intval', $ids)) as $s)
            if (isset($o[(int)$s['shift_id']][$s['scope_type']])) $o[(int)$s['shift_id']][$s['scope_type']][] = (int)$s['scope_value'];
        return $o;
    }

    function cis_shift_get($db, $id)
    {
        $r = cis_shift_rows($db, 'SELECT * FROM att_shift_master WHERE id = ?', 'i', array((int)$id));
        if (!$r) return null;
        $s = cis_shift_scopes($db, array((int)$id));
        return cis_shift_row_public($r[0], $s[(int)$id]['DEPT'], $s[(int)$id]['CATEGORY']);
    }

    /* $status: 'all' | 'active' | 'inactive' */
    function cis_shift_list($db, $status = 'all')
    {
        $w = $status === 'active' ? ' WHERE is_active = 1' : ($status === 'inactive' ? ' WHERE is_active = 0' : '');
        $rows = cis_shift_rows($db, 'SELECT * FROM att_shift_master' . $w . ' ORDER BY is_active DESC, start_time, shift_code');
        $s = cis_shift_scopes($db, array_map(function ($r) { return (int)$r['id']; }, $rows));
        $out = array();
        foreach ($rows as $r) $out[] = cis_shift_row_public($r, $s[(int)$r['id']]['DEPT'], $s[(int)$r['id']]['CATEGORY']);
        return $out;
    }

    /* ------------------------------------------------------------------ validation */

    /*
     * Validates a create / edit request. $in: shift_code, shift_name, shift_type, start_time, end_time, break_minutes, display_color, dept_ids,
     * category_ids (raw request values). $self_id: the shift being edited (0 = new). $will_be_active: whether the saved shift is active.
     * Returns array('data' => clean values, 'warnings' => list) or throws CisShiftError('invalid' | 'duplicate_*', ..., field => message).
     */
    function cis_shift_validate($db, array $in, $self_id = 0, $will_be_active = true)
    {
        $err = array();
        $warn = array();
        $d = array();

        $code = is_string($in['shift_code'] ?? null) ? strtoupper(trim($in['shift_code'])) : null;
        if ($code === null || !preg_match('/^[A-Z0-9][A-Z0-9_-]{0,19}$/', $code)) $err['shift_code'] = 'Enter a code of 1 to 20 characters: letters, digits, - and _ (starting with a letter or digit).';
        $d['shift_code'] = (string)$code;

        $name = cis_shift_text($in['shift_name'] ?? null, 100);
        if ($name === null || $name === '') $err['shift_name'] = 'Enter a shift name of 1 to 100 characters.';
        $d['shift_name'] = (string)$name;

        $type = is_string($in['shift_type'] ?? null) ? strtoupper(trim($in['shift_type'])) : '';
        if (!isset(cis_shift_types()[$type])) $err['shift_type'] = 'Choose General, Morning, Evening or Night.';
        $d['shift_type'] = $type;

        $start = cis_shift_time($in['start_time'] ?? null);
        $end = cis_shift_time($in['end_time'] ?? null);
        if ($start === null) $err['start_time'] = 'Enter the start time as HH:MM (00:00 to 23:59).';
        if ($end === null) $err['end_time'] = 'Enter the end time as HH:MM (00:00 to 23:59).';
        $span = 0;
        if ($start !== null && $end !== null) {
            $span = cis_shift_span($start, $end);
            if ($span === 0) $err['end_time'] = 'The end time must differ from the start time (24-hour shifts are not supported).';
        }
        $d['start_time'] = (string)$start;
        $d['end_time'] = (string)$end;

        $b = $in['break_minutes'] ?? '0';
        if (is_int($b)) $b = (string)$b;
        if ($b === '') $b = '0';
        if (!is_string($b) || !preg_match('/^[0-9]{1,4}$/', $b)) { $err['break_minutes'] = 'Enter the break in whole minutes (0 or more).'; $b = '0'; }
        $b = (int)$b;
        if (!isset($err['break_minutes']) && $span > 0 && $b >= $span) $err['break_minutes'] = 'The break must be shorter than the shift (' . $span . ' minutes).';
        $d['break_minutes'] = $b;

        $d['crosses_midnight'] = ($start !== null && $end !== null && $span > 0 && cis_shift_crosses_midnight($start, $end)) ? 1 : 0;
        $d['work_minutes'] = ($span > 0 && $b < $span) ? $span - $b : 0;

        $color = is_string($in['display_color'] ?? '') ? trim((string)($in['display_color'] ?? '')) : null;
        if ($color === null || ($color !== '' && !preg_match('/^#[0-9A-Fa-f]{6}$/', $color))) $err['display_color'] = 'Choose a colour (#RRGGBB) or leave it empty.';
        $d['display_color'] = $color === null ? '' : strtoupper($color);

        $dept = cis_shift_ids($in['dept_ids'] ?? array());
        $cat = cis_shift_ids($in['category_ids'] ?? array());
        if ($dept === null) { $err['dept_ids'] = 'The department list is not valid.'; $dept = array(); }
        if ($cat === null) { $err['category_ids'] = 'The category list is not valid.'; $cat = array(); }
        if ($dept) {
            $ok = array_map(function ($r) { return (int)$r['id']; }, cis_shift_rows($db, 'SELECT id FROM staff_dept_master WHERE del = 1 AND id IN (' . cis_shift_in(count($dept)) . ')', str_repeat('i', count($dept)), $dept));
            if (array_diff($dept, $ok)) $err['dept_ids'] = 'One or more departments do not exist or are no longer active.';
        }
        if ($cat) {
            $ok = array_map(function ($r) { return (int)$r['id']; }, cis_shift_rows($db, "SELECT id FROM edu_setup_tb WHERE del = 1 AND category = 'Category' AND id IN (" . cis_shift_in(count($cat)) . ')', str_repeat('i', count($cat)), $cat));
            if (array_diff($cat, $ok)) $err['category_ids'] = 'One or more staff categories do not exist or are no longer active.';
        }
        sort($dept);
        sort($cat);
        $d['dept_ids'] = $dept;
        $d['category_ids'] = $cat;

        if ($err) throw new CisShiftError('invalid', 'Please correct the highlighted fields. Nothing was saved.', $err);

        // database rules
        $self_id = (int)$self_id;
        if (cis_shift_rows($db, 'SELECT id FROM att_shift_master WHERE shift_code = ? AND id <> ?', 'si', array($code, $self_id)))
            throw new CisShiftError('duplicate_code', 'A shift with this code already exists. Nothing was saved.', array('shift_code' => 'This code is already used by another shift (active or inactive).'));
        if ($will_be_active) {
            $same = cis_shift_rows($db, 'SELECT shift_code FROM att_shift_master WHERE is_active = 1 AND id <> ? AND start_time = ? AND end_time = ? AND break_minutes = ? LIMIT 1', 'issi', array($self_id, $start, $end, $b));
            if ($same) throw new CisShiftError('duplicate_definition', 'An equivalent active shift already exists: ' . $same[0]['shift_code'] . ' (same start, end and break). Nothing was saved.',
                array('start_time' => 'Same times and break as active shift ' . $same[0]['shift_code'] . '.'));
            $same = cis_shift_rows($db, 'SELECT shift_code FROM att_shift_master WHERE is_active = 1 AND id <> ? AND shift_name = ? LIMIT 1', 'is', array($self_id, $name));
            if ($same) throw new CisShiftError('duplicate_name', 'An active shift with this name already exists: ' . $same[0]['shift_code'] . '. Nothing was saved.', array('shift_name' => 'This name is used by active shift ' . $same[0]['shift_code'] . '.'));
        }

        if ($type === 'NIGHT' && !$d['crosses_midnight']) $warn[] = 'This Night shift does not cross midnight.';
        if ($type !== 'NIGHT' && $d['crosses_midnight']) $warn[] = 'This shift ends on the next day; consider the Night type.';
        if ($span > 720) $warn[] = 'This shift is longer than 12 hours.';
        return array('data' => $d, 'warnings' => $warn);
    }

    /* ------------------------------------------------------------------ writes */

    function cis_shift_write_scopes($db, $id, array $d, array $actor)
    {
        cis_shift_exec($db, 'DELETE FROM att_shift_scope WHERE shift_id = ?', 'i', array((int)$id));
        foreach (array('DEPT' => $d['dept_ids'], 'CATEGORY' => $d['category_ids']) as $type => $vals)
            foreach ($vals as $v)
                cis_shift_exec($db, 'INSERT INTO att_shift_scope (shift_id, scope_type, scope_value, created_dt, created_by, created_ip) VALUES (?, ?, ?, NOW(), ?, ?)',
                    'isiss', array((int)$id, $type, (int)$v, $actor['user'], $actor['ip']));
    }

    /* $actor: array('user' => ..., 'ip' => ...). Returns the new shift (public form). */
    function cis_shift_create($db, array $in, array $actor, $source_note = '')
    {
        $v = cis_shift_validate($db, $in, 0, true);
        $d = $v['data'];
        $note = cis_shift_text($source_note, 255);
        mysqli_begin_transaction($db);
        try {
            cis_shift_exec($db, 'INSERT INTO att_shift_master (shift_code, shift_name, shift_type, start_time, end_time, break_minutes, crosses_midnight, work_minutes, display_color, is_active, source_note, row_version, created_dt, created_by, created_ip, updated_by, updated_ip)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, 1, NOW(), ?, ?, \'\', \'\')',
                'sssssiiissss', array($d['shift_code'], $d['shift_name'], $d['shift_type'], $d['start_time'], $d['end_time'], $d['break_minutes'], $d['crosses_midnight'], $d['work_minutes'], $d['display_color'], (string)$note, $actor['user'], $actor['ip']));
            $id = (int)mysqli_insert_id($db);
            cis_shift_write_scopes($db, $id, $d, $actor);
            mysqli_commit($db);
        } catch (Throwable $e) {
            mysqli_rollback($db);
            throw $e;
        }
        return array('shift' => cis_shift_get($db, $id), 'warnings' => $v['warnings']);
    }

    /* the row, locked for the rest of the transaction; checks existence and the expected version */
    function cis_shift_lock_row($db, $id, $expected_version)
    {
        $r = cis_shift_rows($db, 'SELECT * FROM att_shift_master WHERE id = ? FOR UPDATE', 'i', array((int)$id));
        if (!$r) throw new CisShiftError('not_found', 'The shift does not exist.');
        if ((int)$r[0]['row_version'] !== (int)$expected_version)
            throw new CisShiftError('conflict', 'This shift was changed by someone else in the meantime. Reload the list and try again. Nothing was saved.');
        return $r[0];
    }

    /* Returns array('before' => shift, 'shift' => shift, 'warnings' => list) */
    function cis_shift_update($db, $id, $expected_version, array $in, array $actor)
    {
        mysqli_begin_transaction($db);
        try {
            $row = cis_shift_lock_row($db, $id, $expected_version);
            $before = cis_shift_get($db, $id);
            $v = cis_shift_validate($db, $in, (int)$id, (int)$row['is_active'] === 1);
            $d = $v['data'];
            $times_changed = $d['start_time'] !== $row['start_time'] || $d['end_time'] !== $row['end_time'] || (int)$d['break_minutes'] !== (int)$row['break_minutes'];
            if ($times_changed && cis_shift_usage($db, $id) > 0)
                throw new CisShiftError('in_use', 'This shift is used in schedules: its times and break cannot change. Create a new shift instead. Nothing was saved.',
                    array('start_time' => 'Times are locked because the shift is in use.'));
            cis_shift_exec($db, 'UPDATE att_shift_master SET shift_code = ?, shift_name = ?, shift_type = ?, start_time = ?, end_time = ?, break_minutes = ?, crosses_midnight = ?, work_minutes = ?,
                                 display_color = ?, row_version = row_version + 1, updated_dt = NOW(), updated_by = ?, updated_ip = ? WHERE id = ?',
                'sssssiiisssi', array($d['shift_code'], $d['shift_name'], $d['shift_type'], $d['start_time'], $d['end_time'], $d['break_minutes'], $d['crosses_midnight'], $d['work_minutes'], $d['display_color'], $actor['user'], $actor['ip'], (int)$id));
            cis_shift_write_scopes($db, $id, $d, $actor);
            mysqli_commit($db);
        } catch (Throwable $e) {
            mysqli_rollback($db);
            throw $e;
        }
        return array('before' => $before, 'shift' => cis_shift_get($db, $id), 'warnings' => $v['warnings']);
    }

    /* Activate / deactivate. Activating applies the active-only rules again (equivalent definition, name). Returns array('before', 'shift', 'changed') */
    function cis_shift_set_active($db, $id, $expected_version, $active, array $actor)
    {
        $active = $active ? 1 : 0;
        mysqli_begin_transaction($db);
        try {
            $row = cis_shift_lock_row($db, $id, $expected_version);
            $before = cis_shift_get($db, $id);
            if ((int)$row['is_active'] === $active) { mysqli_commit($db); return array('before' => $before, 'shift' => $before, 'changed' => false); }
            if ($active) {
                $same = cis_shift_rows($db, 'SELECT shift_code FROM att_shift_master WHERE is_active = 1 AND id <> ? AND start_time = ? AND end_time = ? AND break_minutes = ? LIMIT 1', 'issi', array((int)$id, $row['start_time'], $row['end_time'], (int)$row['break_minutes']));
                if ($same) throw new CisShiftError('duplicate_definition', 'An equivalent active shift already exists: ' . $same[0]['shift_code'] . ' (same start, end and break). The shift stays inactive.');
                $same = cis_shift_rows($db, 'SELECT shift_code FROM att_shift_master WHERE is_active = 1 AND id <> ? AND shift_name = ? LIMIT 1', 'is', array((int)$id, $row['shift_name']));
                if ($same) throw new CisShiftError('duplicate_name', 'An active shift with this name already exists: ' . $same[0]['shift_code'] . '. The shift stays inactive.');
            }
            cis_shift_exec($db, 'UPDATE att_shift_master SET is_active = ?, row_version = row_version + 1, updated_dt = NOW(), updated_by = ?, updated_ip = ? WHERE id = ?',
                'issi', array($active, $actor['user'], $actor['ip'], (int)$id));
            mysqli_commit($db);
        } catch (Throwable $e) {
            mysqli_rollback($db);
            throw $e;
        }
        return array('before' => $before, 'shift' => cis_shift_get($db, $id), 'changed' => true);
    }

    /* ------------------------------------------------------------------ suggestions (read only) */

    /*
     * The distinct working times (start, end) of ACTIVE employees on $ref_date, from their live staff_att_time rows covering that date.
     * Active = staff_profile_tb.del = 1 and not relieved on or before $ref_date. Rows of profiles that no longer exist are not counted (the join).
     * Each pair: number of employees and rows, span, cross-midnight, a proposed type, warnings, and the active shift that already has these
     * times (exists_as). Nothing is written.
     */
    function cis_shift_suggestions($db, $ref_date)
    {
        $rows = cis_shift_rows($db, "SELECT A.from_time, A.to_time, COUNT(DISTINCT P.id) staff, COUNT(*) n
              FROM staff_att_time A
              JOIN staff_profile_tb P ON P.id = A.staff_id
             WHERE A.del = 1 AND A.staff_id REGEXP '^[0-9]+$'
               AND A.from_date <= ? AND A.to_date >= ?
               AND P.del = 1 AND (P.releaving_date = '0000-00-00' OR P.releaving_date IS NULL OR P.releaving_date > ?)
             GROUP BY A.from_time, A.to_time
             ORDER BY staff DESC, A.from_time, A.to_time", 'sss', array($ref_date, $ref_date, $ref_date));
        $existing = array();
        foreach (cis_shift_rows($db, 'SELECT shift_code, start_time, end_time FROM att_shift_master WHERE is_active = 1 ORDER BY shift_code') as $s)
            $existing[$s['start_time'] . '|' . $s['end_time']][] = $s['shift_code'];
        $out = array();
        foreach ($rows as $r) {
            $s = cis_shift_time(substr((string)$r['from_time'], 0, 5));
            $e = cis_shift_time(substr((string)$r['to_time'], 0, 5));
            $valid = ($s !== null && $e !== null && substr((string)$r['from_time'], 6) === '00' && substr((string)$r['to_time'], 6) === '00');
            $span = $valid ? cis_shift_span($s, $e) : 0;
            $warn = array();
            if (!$valid) $warn[] = 'Not a whole-minute time.';
            elseif ($span === 0) { $valid = false; $warn[] = 'Start and end are the same.'; }
            $cross = $valid && cis_shift_crosses_midnight($s, $e);
            if ($valid && $span > 720) $warn[] = 'Longer than 12 hours - please check.';
            $type = 'GENERAL';
            if ($cross) $type = 'NIGHT';
            elseif ($valid && cis_shift_minutes($s) < 420) $type = 'MORNING';
            elseif ($valid && cis_shift_minutes($s) >= 840) $type = 'EVENING';
            $out[] = array('start_time' => substr((string)$r['from_time'], 0, 5), 'end_time' => substr((string)$r['to_time'], 0, 5), 'staff' => (int)$r['staff'], 'rows' => (int)$r['n'],
                'span_minutes' => $span, 'crosses_midnight' => $cross ? 1 : 0, 'suggested_type' => $type, 'valid' => $valid ? 1 : 0, 'warnings' => $warn,
                'exists_as' => $valid ? ($existing[$s . '|' . $e] ?? array()) : array());
        }
        return $out;
    }

    /* ------------------------------------------------------------------ audit */

    /*
     * One line in the normal activity log (log_tb, via insert_log) per request that changes something, is refused or fails.
     * $detail is stored as JSON (shift values only - no staff data). Never throws.
     */
    function cis_shift_audit($operation, $status, array $detail, $page = 'att_shift_master.php')
    {
        if (!function_exists('insert_log')) return;
        try {
            $json = json_encode($detail, JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
            if (strlen($json) > 60000) $json = substr($json, 0, 60000);
            $g = $GLOBALS;
            insert_log(array($page, $operation, $status, $json, $g['a_user_dt'] ?? date('Y-m-d H:i:s'), cis_shift_client_ip(), substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500), (string)($_SESSION['empusername_login'] ?? '')));
        } catch (Throwable $e) {
        }
    }

    function cis_shift_client_ip()
    {
        $ip = (string)($GLOBALS['a_user_ip'] ?? '');
        if ($ip === '') $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        return substr($ip, 0, 45);
    }

    /* the values of a shift that the audit line keeps (before / after) */
    function cis_shift_audit_view($s)
    {
        if (!$s) return null;
        return array('code' => $s['shift_code'], 'name' => $s['shift_name'], 'type' => $s['shift_type'], 'start' => $s['start_time'], 'end' => $s['end_time'],
            'break' => $s['break_minutes'], 'crosses_midnight' => $s['crosses_midnight'], 'active' => $s['is_active'], 'dept_ids' => $s['dept_ids'],
            'category_ids' => $s['category_ids'], 'color' => $s['display_color'], 'version' => $s['row_version']);
    }
}
