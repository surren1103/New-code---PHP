<?PHP
/*
 * Monthly Staff Shift Scheduling - shared library, part 4: MONTHLY SHIFT ALLOCATION, SAVE SIDE (att_shift_schedule_day and the
 * department / payroll-month row of att_shift_schedule_publish; database update 010). Kept apart from the read side
 * (att_shift_alloc_lib.php, which never writes) and used by att_shift_allocation_more.php.
 *
 * ONE save = one department, one payroll month, any number of employees and dates, ALL OR NOTHING:
 *   - every requested cell is checked against the grid the read side builds for the account INSIDE the transaction, after the rows are
 *     locked (cis_salc_grid(): scope, Rotational, employment, department, own payroll period, Attendance Lock / Payroll Close, ambiguous
 *     calendar, ownership); a refused cell refuses the whole request and nothing is written;
 *   - SHIFT: one of the cell's allowed shifts (active, in the group of the configuration in effect on the date, eligible for the
 *     employee's department(s) and category). WEEKLY_OFF: no shift. CLEARED: removes this department's allocation (the row is kept:
 *     day_kind CLEARED; there is no DELETE). Clearing is also allowed on days that became stale (not Rotational, left the department, ...)
 *     and on the days of a now-Regular employee (stale_regular) - but never in a locked / closed period;
 *   - a CLEARED day of another department is claimed by saving a SHIFT / WEEKLY_OFF on it (the same row changes department: no duplicate);
 *     a day another department still allocates is refused;
 *   - a SHIFT on a holiday (roster or calendar, the approved precedence) needs holiday_confirm = 1 and a note;
 *   - a change of a date before the server date, and every change of a PUBLISHED or AMENDED unit, needs the request reason; a change of a
 *     PUBLISHED unit makes it AMENDED (the published version stays what employees see until it is republished - later part);
 *   - source of a value: MANUAL (default), or PATTERN / COPY from Process (att_shift_alloc_prefill_lib.php). A PATTERN / COPY value is
 *     re-derived here (the pattern day of the configuration in effect; the employee's value of the same weekday 4 or 5 weeks earlier in
 *     his / her own previous payroll period, cis_salc_copy_date()) and may only fill a date with NO allocation row: Process never
 *     replaces, clears or claims anything. The source is stored (att_shift_schedule_day.source) and in the history;
 *   - warnings (shown before saving, saved only when every one is acknowledged in warnings_ack): less than 8 hours between two shifts,
 *     seven or more consecutive shift days, a shift longer than 12 hours;
 *   - concurrency: the state token of every employee (cis_salc_state: configuration rows + saved days) must equal the one the user loaded;
 *     each update also checks the row_version it read. Another administrator's change in the meantime refuses the save (conflict).
 * Transaction (READ COMMITTED: every plain read sees the latest committed rows): the unit row FOR UPDATE -> each employee's configuration rows
 * (the locking read of cis_scfg_rows(.., true), the 4C lock order) and saved days of the window FOR UPDATE -> the referenced groups, allowed-shift links and
 * shifts LOCK IN SHARE MODE -> the payroll month's att_period_lock row LOCK IN SHARE MODE (a concurrent lock / unlock waits) -> the grid ->
 * writes -> audit (att_shift_audit_log, entity SCHED per employee, SCHED_UNIT for the unit) -> cis_plock_check() again -> commit.
 * Attendance Lock and Payroll Close are only READ (cis_plock_check(..., true)); nothing here locks, unlocks or closes anything.
 */
require_once(__DIR__ . '/att_shift_alloc_lib.php');
require_once(__DIR__ . '/att_shift_alloc_prefill_lib.php');     // Process: the values a PATTERN / COPY cell is checked against

if (!function_exists('cis_salc_save')) {

    define('CIS_SALC_PAGE', 'att_shift_allocation.php');

    /* one att_shift_audit_log row; changed_dt = server time (NOW()), the convention of that table shared with the 4A - 4C screens */
    function cis_salc_history($db, $batch, $entity, $entity_id, $staff_pk, $action, $before, $after, array $actor, $reason)
    {
        $enc = function ($v) { return $v === null ? null : json_encode($v, JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR); };
        cis_sgrp_exec($db, 'INSERT INTO att_shift_audit_log (batch_id, entity, entity_id, staff_pk, action, before_json, after_json, reason, page, changed_by, changed_ip, changed_dt, user_agent)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)',
            'ssiissssssss', array($batch, $entity, $entity_id === null ? null : (int)$entity_id, $staff_pk === null ? null : (int)$staff_pk, $action, $enc($before), $enc($after),
                substr((string)$reason, 0, 500), CIS_SALC_PAGE, $actor['user'], $actor['ip'], substr((string)($actor['ua'] ?? ''), 0, 255)));
    }

    /*
     * A locking read (FOR UPDATE / LOCK IN SHARE MODE). Unlike cis_shift_rows() it reads the error code from the statement before closing it:
     * a lock wait timeout (1205) or deadlock (1213) - another save, a configuration change or a lock / unlock at the same moment - is a
     * conflict ("try again"), whatever the client's error-reporting mode.
     */
    function cis_salc_lock_rows($db, $sql, $types, array $params)
    {
        $errno = 0; $out = array();
        try {
            $st = mysqli_prepare($db, $sql);
            if (!$st) throw new RuntimeException('prepare failed');
            if ($types !== '') mysqli_stmt_bind_param($st, $types, ...$params);
            if (mysqli_stmt_execute($st)) {
                // the server reports a lock wait timeout of a prepared locking read when the result is FETCHED: get_result() is false then
                $res = mysqli_stmt_get_result($st);
                if ($res === false) $errno = (int)mysqli_stmt_errno($st) ?: -1;
                else while (($r = mysqli_fetch_assoc($res))) $out[] = $r;
            } else $errno = (int)mysqli_stmt_errno($st) ?: -1;
            mysqli_stmt_close($st);
        } catch (mysqli_sql_exception $e) {
            $errno = (int)$e->getCode();
        }
        if (in_array($errno, array(1205, 1213), true)) throw new CisShiftError('conflict', 'The allocation is being changed by someone else at the same moment. Try again. Nothing was saved.');
        if ($errno) throw new RuntimeException('locking read failed (' . $errno . ')');
        return $out;
    }

    /* ------------------------------------------------------------------ request */

    /*
     * $post: dept_id, payroll_month, reason, warnings_ack (JSON list of warning codes), changes (JSON):
     *   {"employees": [{"staff_pk": 12, "state": "<token>", "cells": [{"date": "2026-12-02", "kind": "SHIFT|WEEKLY_OFF|CLEARED",
     *     "shift_id": 5, "note": "", "holiday_confirm": 1}]}]}
     * Returns the parsed request; throws CisShiftError('invalid') with field errors.
     */
    function cis_salc_parse(array $post)
    {
        $err = array();
        $dept = (isset($post['dept_id']) && is_string($post['dept_id']) && preg_match('/^[1-9][0-9]{0,9}$/', $post['dept_id'])) ? (int)$post['dept_id'] : null;
        if ($dept === null) $err['dept_id'] = 'Choose a department.';
        $ref = cis_salc_month_ref(is_string($post['payroll_month'] ?? null) ? $post['payroll_month'] : '');
        if ($ref === null) $err['payroll_month'] = 'Choose a payroll month.';
        $reason = cis_shift_text($post['reason'] ?? '', 500);
        if ($reason === null) $err['reason'] = 'The reason may have at most 500 characters.';
        $ack = array();
        $a = json_decode(is_string($post['warnings_ack'] ?? null) ? $post['warnings_ack'] : '[]', true);
        if (!is_array($a) || count($a) > 2000) $err['warnings_ack'] = 'Invalid acknowledgement.';
        else foreach ($a as $c) { if (!is_string($c) || !preg_match('/^(rest|run|long):[0-9]{1,10}:\d{4}-\d{2}-\d{2}$/', $c)) { $err['warnings_ack'] = 'Invalid acknowledgement.'; break; } $ack[$c] = true; }
        $ch = json_decode(is_string($post['changes'] ?? null) ? $post['changes'] : '', true);
        $emps = array(); $total = 0;
        if (!is_array($ch) || !isset($ch['employees']) || !is_array($ch['employees']) || !$ch['employees']) $err['changes'] = 'Nothing to save.';
        elseif (count($ch['employees']) > 500) $err['changes'] = 'Too many employees in one save.';
        else foreach ($ch['employees'] as $i => $e) {
            $pk = (is_array($e) && isset($e['staff_pk']) && (is_int($e['staff_pk']) || (is_string($e['staff_pk']) && ctype_digit($e['staff_pk']))) && (int)$e['staff_pk'] > 0) ? (int)$e['staff_pk'] : null;
            $state = (is_array($e) && is_string($e['state'] ?? null) && preg_match('/^[0-9a-f]{32}$/', $e['state'])) ? $e['state'] : null;
            if ($pk === null || $state === null || !is_array($e['cells'] ?? null) || !$e['cells'] || count($e['cells']) > 62) { $err["employee.$i"] = 'Invalid employee entry.'; continue; }
            if (isset($emps[$pk])) { $err["employee.$pk"] = 'The employee is listed twice.'; continue; }
            $cells = array();
            foreach ($e['cells'] as $c) {
                $d = is_array($c) && is_string($c['date'] ?? null) ? cis_scfg_date($c['date']) : null;
                $k = is_array($c) && is_string($c['kind'] ?? null) ? $c['kind'] : '';
                $key = "$pk|" . ($d ?? '?');
                if ($d === null) { $err[$key] = 'Invalid date.'; continue; }
                if (isset($cells[$d])) { $err[$key] = 'The date is listed twice.'; continue; }
                if (!in_array($k, array('SHIFT', 'WEEKLY_OFF', 'CLEARED'), true)) { $err[$key] = 'Invalid allocation (shift, weekly off or clear).'; continue; }
                $sid = $c['shift_id'] ?? null;
                $sid = ($sid === null || $sid === '') ? null : ((is_int($sid) || (is_string($sid) && ctype_digit($sid))) && (int)$sid > 0 ? (int)$sid : -1);
                if ($sid === -1) { $err[$key] = 'Invalid shift.'; continue; }
                if ($k === 'SHIFT' && $sid === null) { $err[$key] = 'Choose a shift.'; continue; }
                if ($k !== 'SHIFT' && $sid !== null) { $err[$key] = 'A weekly off or a clear has no shift.'; continue; }
                $note = cis_shift_text($c['note'] ?? '', 255);
                if ($note === null) { $err[$key] = 'The note may have at most 255 characters.'; continue; }
                // where the value comes from: typed by the user (MANUAL, the default), the rotation pattern or the previous period (Process)
                $src = (is_string($c['source'] ?? null) && $c['source'] !== '') ? $c['source'] : 'MANUAL';
                if (!in_array($src, array('MANUAL', 'PATTERN', 'COPY'), true)) { $err[$key] = 'Invalid source.'; continue; }
                $from = ($src === 'COPY' && is_string($c['copy_from'] ?? null)) ? cis_scfg_date($c['copy_from']) : null;
                if ($src === 'COPY' && $from === null) { $err[$key] = 'A copied value needs the date it is copied from.'; continue; }
                if ($src !== 'MANUAL' && $k === 'CLEARED') { $err[$key] = 'Process never clears a date.'; continue; }
                $cells[$d] = array('date' => $d, 'kind' => $k, 'shift_id' => $sid, 'note' => $note, 'confirm' => (($c['holiday_confirm'] ?? 0) === 1 || ($c['holiday_confirm'] ?? '') === '1') ? 1 : 0,
                    'source' => $src, 'copy_from' => $from);
                $total++;
            }
            $emps[$pk] = array('staff_pk' => $pk, 'state' => $state, 'cells' => $cells);
        }
        if ($total > 5000) $err['changes'] = 'Too many dates in one save.';
        if ($err) throw new CisShiftError('invalid', 'The request is not valid. Nothing was saved.', $err);
        ksort($emps);                                                        // one lock order for every request
        return array('dept_id' => $dept, 'payroll_month' => $ref, 'reason' => $reason, 'ack' => $ack, 'employees' => $emps);
    }

    /* ------------------------------------------------------------------ warnings */

    /*
     * Warnings of the resulting schedules: $plan[pk][date] = shift id or 0 (weekly off / cleared) for the changed dates; $saved[pk][date] =
     * shift id or 0 for the stored days around them (any department). Returns code => array(type, staff_pk, date, message).
     */
    function cis_salc_warnings(array $plan, array $saved, array $shifts, array $codes)
    {
        $w = array();
        $mins = function ($t) { return (int)substr($t, 0, 2) * 60 + (int)substr($t, 3, 2); };
        foreach ($plan as $pk => $changed) {
            $day = $saved[$pk] ?? array();
            foreach ($changed as $d => $sid) $day[$d] = $sid;
            $at = function ($d) use ($day) { return $day[$d] ?? 0; };
            foreach ($changed as $d => $sid) {
                if (!$sid || !isset($shifts[$sid])) continue;
                $s = $shifts[$sid]; $span = cis_shift_span($s['start_time'] . ':00', $s['end_time'] . ':00');
                if ($span > 720) $w["long:$pk:$d"] = array('long', $pk, $d, ($codes[$pk] ?? '#' . $pk) . ', ' . date('d-m-Y', strtotime($d)) . ': shift ' . $s['shift_code'] . ' lasts ' . intdiv($span, 60) . ' h ' . ($span % 60) . ' min (more than 12 hours).');
                foreach (array(-1, 0) as $o) {                               // the pair (d-1, d) and (d, d+1)
                    $a = cis_scfg_add_days($d, $o); $b = cis_scfg_add_days($a, 1);
                    $x = $at($a); $y = $at($b);
                    if (!$x || !$y || !isset($shifts[$x]) || !isset($shifts[$y])) continue;
                    $endA = $mins($shifts[$x]['start_time']) + cis_shift_span($shifts[$x]['start_time'] . ':00', $shifts[$x]['end_time'] . ':00');
                    $rest = 1440 + $mins($shifts[$y]['start_time']) - $endA;
                    if ($rest < 480) $w["rest:$pk:$a"] = array('rest', $pk, $a, ($codes[$pk] ?? '#' . $pk) . ': only ' . intdiv(max($rest, 0), 60) . ' h ' . (max($rest, 0) % 60) . ' min between the shifts of '
                        . date('d-m-Y', strtotime($a)) . ' and ' . date('d-m-Y', strtotime($b)) . ' (less than 8 hours).');
                }
                $s0 = $d; while ($at(cis_scfg_add_days($s0, -1))) $s0 = cis_scfg_add_days($s0, -1);
                $e0 = $d; while ($at(cis_scfg_add_days($e0, 1))) $e0 = cis_scfg_add_days($e0, 1);
                $n = (int)((strtotime($e0) - strtotime($s0)) / 86400) + 1;
                if ($n >= 7) $w["run:$pk:$s0"] = array('run', $pk, $s0, ($codes[$pk] ?? '#' . $pk) . ': ' . $n . ' consecutive working days (' . date('d-m-Y', strtotime($s0)) . ' - ' . date('d-m-Y', strtotime($e0)) . ').');
            }
        }
        ksort($w);
        return $w;
    }

    /* ------------------------------------------------------------------ save */

    /*
     * Save $post (see cis_salc_parse) for account $scope as $actor (user, ip, ua) on server date $today. Returns array(inserted, updated,
     * cleared, claimed, unchanged, unit, batch). Throws CisShiftError: invalid | denied | not_installed | conflict | period_locked |
     * reason_required | warnings (errors = the warnings to acknowledge) | no_change.
     */
    function cis_salc_save($db, array $scope, array $post, array $actor, $today)
    {
        if (!cis_salc_installed($db)) throw new CisShiftError('not_installed', 'The Shift Allocation tables are not available (database update 010 has not been applied). Please contact the system administrator.');
        if (cis_scfg_date((string)$today) === null) throw new CisShiftError('invalid', 'The server date could not be read.');
        $in = cis_salc_parse($post);
        $dept = $in['dept_id']; $ref = $in['payroll_month'];
        list($wf, $wt) = cis_salc_window($ref);
        $batch = cis_sgrp_batch();
        mysqli_query($db, 'SET TRANSACTION ISOLATION LEVEL READ COMMITTED');      // the next transaction only
        mysqli_begin_transaction($db);
        try {
            // 1. locks, in one order: unit -> each employee (configuration, saved days) -> referenced groups / shifts -> the month's lock row
            $unit = cis_salc_lock_rows($db, 'SELECT * FROM att_shift_schedule_publish WHERE dept_id = ? AND payroll_month = ? FOR UPDATE', 'is', array($dept, $ref));
            $unit = $unit ? $unit[0] : null;
            $gids = array(); $sids = array();
            foreach ($in['employees'] as $pk => $e) {
                // the employee's configuration rows: the same locking read as cis_scfg_rows($db, $pk, true) of the 4C screen (same lock order)
                cis_salc_lock_rows($db, 'SELECT id FROM att_staff_schedule_cfg WHERE staff_pk = ? ORDER BY effective_from FOR UPDATE', 'i', array($pk));
                foreach (cis_scfg_rows($db, $pk) as $r) if ($r['group_id']) $gids[$r['group_id']] = $r['group_id'];
                foreach (cis_salc_lock_rows($db, 'SELECT group_id, shift_id FROM att_shift_schedule_day WHERE staff_pk = ? AND duty_date BETWEEN ? AND ? FOR UPDATE', 'iss', array($pk, $wf, $wt)) as $r) {
                    $gids[(int)$r['group_id']] = (int)$r['group_id']; if ($r['shift_id'] !== null) $sids[(int)$r['shift_id']] = (int)$r['shift_id'];
                }
                foreach ($e['cells'] as $c) if ($c['shift_id']) $sids[$c['shift_id']] = $c['shift_id'];
            }
            if ($gids) {
                $g = array_values($gids);
                cis_salc_lock_rows($db, 'SELECT id FROM att_shift_group WHERE id IN (' . cis_shift_in(count($g)) . ') LOCK IN SHARE MODE', str_repeat('i', count($g)), $g);
                foreach (cis_salc_lock_rows($db, 'SELECT shift_id FROM att_shift_group_shift WHERE group_id IN (' . cis_shift_in(count($g)) . ') LOCK IN SHARE MODE', str_repeat('i', count($g)), $g) as $r) $sids[(int)$r['shift_id']] = (int)$r['shift_id'];
            }
            if ($sids) { $s = array_values($sids); cis_salc_lock_rows($db, 'SELECT id FROM att_shift_master WHERE id IN (' . cis_shift_in(count($s)) . ') LOCK IN SHARE MODE', str_repeat('i', count($s)), $s); }
            cis_salc_lock_rows($db, 'SELECT id FROM att_period_lock WHERE lock_month = ? LOCK IN SHARE MODE', 's', array($ref));

            // 2. the grid as the account sees it now (denied / invalid department or month are thrown here)
            $grid = cis_salc_grid($db, $scope, $dept, $ref, array(), $today);
            $rows = array(); foreach ($grid['rows'] as $r) $rows[$r['staff_pk']] = $r;
            $stale = array(); foreach ($grid['stale_regular'] as $r) $stale[$r['staff_pk']] = $r;
            $status = $unit ? (string)$unit['status'] : 'DRAFT';
            $published = in_array($status, array('PUBLISHED', 'AMENDED'), true);

            // 3. every cell
            $err = array(); $ops = array(); $codes = array(); $past = false; $plan = array();
            foreach ($in['employees'] as $pk => $e) {
                $row = $rows[$pk] ?? null; $sr = $stale[$pk] ?? null;
                if (!$row && !$sr) {
                    $err["employee.$pk"] = cis_salc_in_scope($scope, $pk) ? 'This employee is not in the department\'s Shift Allocation for this payroll month (Regular, not in the department, or no allocation). Nothing was saved.'
                        : 'You do not have access to this employee. Nothing was saved.';
                    continue;
                }
                $token = $row ? $row['state'] : $sr['state'];
                if ($e['state'] !== $token) throw new CisShiftError('conflict', 'The allocation of ' . ($row ? $row['staff_code'] : $sr['staff_code']) . ' (or the employee\'s shift configuration) was changed by someone else in the meantime. Reload and try again. Nothing was saved.');
                $codes[$pk] = $row ? $row['staff_code'] : $sr['staff_code'];
                if ($row && $row['read_only']) {
                    $msg = $row['lock']['message'] !== '' ? $row['lock']['message'] : ($row['policy']['problem'] !== '' ? $row['policy']['problem'] : 'The payroll period of this employee cannot be changed.');
                    foreach ($e['cells'] as $d => $c) $err["$pk|$d"] = $msg;
                    if (in_array('period_locked', $row['row_reasons'], true) || in_array('period_closed', $row['row_reasons'], true)) throw new CisShiftError('period_locked', $msg . ' Nothing was saved.', $err);
                    continue;
                }
                foreach ($e['cells'] as $d => $c) {
                    $key = "$pk|$d";
                    $cell = $row['cells'][$d] ?? null;
                    $saved = $cell ? $cell['saved'] : null;
                    if ($sr) {                                               // a Regular employee's leftover days: clearing only
                        $saved = null;
                        foreach (cis_salc_saved($db, array($pk), $d, $d)[$pk] ?? array() as $x) $saved = cis_salc_saved_public($x) + array('day_kind' => $x['day_kind']);
                        if ($c['kind'] !== 'CLEARED' || !isset($sr['days'][$d])) { $err[$key] = 'This employee is not Rotational: the allocation can only be cleared.'; continue; }
                    } elseif (!$cell) { $err[$key] = 'The date is outside the employee\'s payroll period (' . date('d-m-Y', strtotime($row['period'][0])) . ' - ' . date('d-m-Y', strtotime($row['period'][1])) . ').'; continue; }
                    if ($d < $today) $past = true;
                    if ($c['kind'] === 'CLEARED') {
                        if (!$saved || $saved['day_kind'] === 'CLEARED') { if (!$saved) $err[$key] = 'There is no allocation to clear.'; continue; }      // already cleared: no change
                        if ((int)$saved['dept_id'] !== $dept) { $err[$key] = 'Another department allocated this date; only that department can clear it.'; continue; }
                        $ops[] = array('op' => 'clear', 'pk' => $pk, 'date' => $d, 'saved' => $saved);
                        $plan[$pk][$d] = 0;
                        continue;
                    }
                    if (!$cell['editable']) { $err[$key] = cis_salc_reason_text($cell['reasons'][0] ?? 'not_editable'); continue; }
                    if ($c['kind'] === 'SHIFT' && !in_array($c['shift_id'], $cell['allowed_shift_ids'], true)) { $err[$key] = 'This shift cannot be allocated to the employee on this date (not active, not in the employee\'s shift group, or not available for the department / category).'; continue; }
                    $hol = $cell['holiday'];
                    if ($c['kind'] === 'SHIFT' && $hol['is_holiday']) {
                        if (!$c['confirm']) { $err[$key] = 'This date is a holiday (' . $hol['label'] . '): confirm the allocation.'; continue; }
                        if ($c['note'] === '') { $err[$key] = 'This date is a holiday (' . $hol['label'] . '): a note is required.'; continue; }
                    }
                    // a value from Process (PATTERN / COPY) is re-derived here: it must still be what the pattern / the previous period gives, and it
                    // may only fill a date that has no allocation row at all (never replaces, clears or claims anything)
                    if ($c['source'] !== 'MANUAL') {
                        if ($saved) { $err[$key] = 'This date already has an allocation (or a cleared one): a value from Process cannot replace it.'; continue; }
                        if ($c['source'] === 'PATTERN' && (!$cell['pattern'] || $cell['pattern']['kind'] !== $c['kind'] || $cell['pattern']['shift_id'] !== $c['shift_id'])) {
                            $err[$key] = 'This is not the value of the employee\'s rotation pattern on this date. Run Process again.'; continue; }
                        if ($c['source'] === 'COPY') {
                            $prev = cis_salc_prev_period($row['policy']['payroll_start'], $ref);
                            $cv = cis_salc_copy_date($d, $prev) === $c['copy_from'] ? cis_salc_copy_value(cis_salc_saved($db, array($pk), $c['copy_from'], $c['copy_from'])[$pk] ?? array(), $c['copy_from']) : null;
                            if (!$cv || $cv['kind'] !== $c['kind'] || $cv['shift_id'] !== $c['shift_id']) { $err[$key] = 'This is not the employee\'s value of the same weekday in the previous payroll period. Run Process again.'; continue; }
                        }
                    }
                    $new = array('day_kind' => $c['kind'], 'shift_id' => $c['kind'] === 'SHIFT' ? $c['shift_id'] : null, 'note' => $c['note'], 'cfg_id' => $cell['cfg_id'], 'group_id' => $cell['group_id'],
                        'is_holiday' => $hol['is_holiday'] ? 1 : 0, 'holiday_kind' => $hol['is_holiday'] ? $hol['kind'] : '', 'payroll_month' => cis_payroll_month_ref_for_date($d, $row['policy']['payroll_start']),
                        'source' => $c['source'], 'copy_from' => $c['copy_from']);
                    if ($saved && $saved['day_kind'] !== 'CLEARED' && !$cell['stale'] && $saved['day_kind'] === $new['day_kind'] && $saved['shift_id'] === $new['shift_id'] && $saved['note'] === $new['note']
                        && $saved['cfg_id'] === $new['cfg_id'] && $saved['group_id'] === $new['group_id'] && $saved['payroll_month'] === $new['payroll_month'] && (int)$saved['dept_id'] === $dept) continue;   // no change
                    $ops[] = array('op' => !$saved ? 'insert' : ((int)$saved['dept_id'] !== $dept ? 'claim' : 'update'), 'pk' => $pk, 'date' => $d, 'saved' => $saved, 'new' => $new);
                    $plan[$pk][$d] = $new['shift_id'] ?: 0;
                }
            }
            if ($err) throw new CisShiftError('invalid', count($err) . ' of the requested change(s) cannot be saved. Nothing was saved.', $err);
            if (!$ops) throw new CisShiftError('no_change', 'Nothing has changed. Nothing was saved.');
            if (($past || $published) && $in['reason'] === '')
                throw new CisShiftError('reason_required', ($published ? 'The schedule of this department and month is already published: a reason is required for every change.' : 'A reason is required to change dates before today.') . ' Nothing was saved.', array('reason' => 'A reason is required.'));

            // 4. warnings of the resulting schedules (the stored days around the changes, any department)
            $around = array();
            foreach (array_chunk(array_keys($plan), 500) as $c)
                foreach (cis_shift_rows($db, "SELECT staff_pk, duty_date, shift_id FROM att_shift_schedule_day WHERE staff_pk IN (" . cis_shift_in(count($c)) . ") AND day_kind = 'SHIFT' AND duty_date BETWEEN ? AND ?",
                    str_repeat('i', count($c)) . 'ss', array_merge($c, array(cis_scfg_add_days($wf, -7), cis_scfg_add_days($wt, 7)))) as $r) $around[(int)$r['staff_pk']][(string)$r['duty_date']] = (int)$r['shift_id'];
            $ids = array_values($sids); foreach ($around as $m) foreach ($m as $x) $ids[] = $x;
            $allS = cis_salc_shifts($db, $ids);
            $warn = cis_salc_warnings($plan, $around, $allS, $codes);
            $open = array_diff_key($warn, $in['ack']);
            if ($open) {
                $list = array(); foreach ($open as $code => $x) $list[$code] = $x[3];
                throw new CisShiftError('warnings', count($open) . ' warning(s) must be confirmed before saving. Nothing was saved.', $list);
            }

            // 5. the unit: DRAFT on the first save; a change after publication makes it AMENDED
            if (!$unit) {
                cis_sgrp_exec($db, "INSERT INTO att_shift_schedule_publish (dept_id, payroll_month, status, published_version, row_version, created_dt, created_by, created_ip, updated_by, updated_ip) VALUES (?, ?, 'DRAFT', 0, 1, UTC_TIMESTAMP(), ?, ?, '', '')",
                    'isss', array($dept, $ref, $actor['user'], $actor['ip']), array(1062 => array('conflict', 'This department\'s schedule was started by someone else in the meantime. Reload and try again. Nothing was saved.')));
                $uid = (int)mysqli_insert_id($db);
                cis_salc_history($db, $batch, 'SCHED_UNIT', $uid, null, 'CREATE', null, array('dept_id' => $dept, 'payroll_month' => $ref, 'status' => 'DRAFT'), $actor, $in['reason']);
            } else {
                $uid = (int)$unit['id'];
                if ($published) {
                    cis_sgrp_exec($db, "UPDATE att_shift_schedule_publish SET status = 'AMENDED', amended_dt = UTC_TIMESTAMP(), amended_by = ?, amend_reason = ?, row_version = row_version + 1, updated_dt = UTC_TIMESTAMP(), updated_by = ?, updated_ip = ? WHERE id = ? AND row_version = ?",
                        'ssssii', array($actor['user'], $in['reason'], $actor['user'], $actor['ip'], $uid, (int)$unit['row_version']));
                    cis_salc_history($db, $batch, 'SCHED_UNIT', $uid, null, 'AMEND', array('status' => $status, 'published_version' => (int)$unit['published_version']),
                        array('status' => 'AMENDED', 'published_version' => (int)$unit['published_version']), $actor, $in['reason']);
                }
            }

            // 6. the days (never a DELETE: clearing keeps the row as CLEARED)
            $n = array('insert' => 0, 'update' => 0, 'clear' => 0, 'claim' => 0); $hist = array();
            $conflict = array(1062 => array('conflict', 'A date was allocated by someone else in the meantime. Reload and try again. Nothing was saved.'),
                              1452 => array('invalid', 'A shift or group no longer exists. Reload and try again. Nothing was saved.'),
                              4025 => array('invalid', 'An allocation is not consistent (shift, holiday note or payroll month). Nothing was saved.'));
            foreach ($ops as $o) {
                $pk = $o['pk']; $d = $o['date']; $s = $o['saved'];
                if ($o['op'] === 'insert') {
                    $x = $o['new'];
                    cis_sgrp_exec($db, "INSERT INTO att_shift_schedule_day (staff_pk, duty_date, payroll_month, dept_id, cfg_id, group_id, day_kind, shift_id, source, is_holiday, holiday_kind, note, row_version, created_dt, created_by, created_ip, updated_by, updated_ip)
                                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, UTC_TIMESTAMP(), ?, ?, '', '')",
                        'sssiiisisissss', array($pk, $d, $x['payroll_month'], $dept, $x['cfg_id'], $x['group_id'], $x['day_kind'], $x['shift_id'], $x['source'], $x['is_holiday'], $x['holiday_kind'], $x['note'], $actor['user'], $actor['ip']), $conflict);
                } elseif ($o['op'] === 'clear') {
                    $k = cis_sgrp_exec($db, "UPDATE att_shift_schedule_day SET day_kind = 'CLEARED', shift_id = NULL, source = 'MANUAL', row_version = row_version + 1, updated_dt = UTC_TIMESTAMP(), updated_by = ?, updated_ip = ?
                                             WHERE id = ? AND row_version = ? AND dept_id = ?", 'ssiii', array($actor['user'], $actor['ip'], $s['id'], $s['row_version'], $dept), $conflict);
                    if ($k !== 1) throw new CisShiftError('conflict', 'A date was changed by someone else in the meantime. Reload and try again. Nothing was saved.');
                } else {
                    $x = $o['new'];
                    $k = cis_sgrp_exec($db, "UPDATE att_shift_schedule_day SET payroll_month = ?, dept_id = ?, cfg_id = ?, group_id = ?, day_kind = ?, shift_id = ?, source = 'MANUAL', is_holiday = ?, holiday_kind = ?, note = ?,
                                             row_version = row_version + 1, updated_dt = UTC_TIMESTAMP(), updated_by = ?, updated_ip = ? WHERE id = ? AND row_version = ?",
                        'siiisiissssii', array($x['payroll_month'], $dept, $x['cfg_id'], $x['group_id'], $x['day_kind'], $x['shift_id'], $x['is_holiday'], $x['holiday_kind'], $x['note'], $actor['user'], $actor['ip'], $s['id'], $s['row_version']), $conflict);
                    if ($k !== 1) throw new CisShiftError('conflict', 'A date was changed by someone else in the meantime. Reload and try again. Nothing was saved.');
                }
                $n[$o['op']]++;
                $view = function ($v) { return $v ? array('kind' => $v['day_kind'], 'shift_id' => $v['shift_id'], 'note' => $v['note'], 'dept_id' => $v['dept_id'] ?? null, 'cfg_id' => $v['cfg_id'], 'group_id' => $v['group_id'],
                    'payroll_month' => $v['payroll_month'], 'version' => $v['row_version'] ?? null, 'source' => $v['source'] ?? null) + (isset($v['copy_from']) && $v['copy_from'] ? array('copy_from' => $v['copy_from']) : array()) : null; };
                $ver = $s ? (int)$s['row_version'] + 1 : 1;                 // the version the row has now
                $hist[$pk][] = array('date' => $d, 'op' => $o['op'], 'before' => $view($s),
                    'after' => $o['op'] === 'clear' ? array('kind' => 'CLEARED', 'version' => $ver) : $view($o['new'] + array('dept_id' => $dept, 'row_version' => $ver)));
            }

            // 7. history: one row per employee (before / after of every changed date)
            foreach ($hist as $pk => $h) {
                $ids = array_column(cis_salc_saved($db, array($pk), $wf, $wt)[$pk] ?? array(), 'id', 'duty_date');
                foreach ($h as $i => $x) $h[$i]['day_id'] = isset($ids[$x['date']]) ? (int)$ids[$x['date']] : null;
                cis_salc_history($db, $batch, 'SCHED', $uid, $pk, 'SAVE', array_map(function ($x) { return array('date' => $x['date'], 'value' => $x['before']); }, $h),
                    array_map(function ($x) { return array('date' => $x['date'], 'op' => $x['op'], 'day_id' => $x['day_id'], 'value' => $x['after']); }, $h), $actor, $in['reason']);
            }

            // 8. the existing locks once more, just before the commit (Payroll Close is MyISAM and cannot be row-locked)
            foreach ($plan as $pk => $dates) {
                $ds = array_keys($dates); sort($ds);
                $lock = cis_plock_check($db, array($pk), array(array($ds[0], $ds[count($ds) - 1])), false, true);
                if (!$lock['ok']) throw new CisShiftError('period_locked', $lock['message'] . ' Nothing was saved.');
            }
            mysqli_commit($db);
        } catch (Throwable $e) {
            try { mysqli_rollback($db); } catch (Throwable $e2) { }
            // a write that waited too long / deadlocked (cis_sgrp_exec reports the code in its message): nothing was saved
            $busy = ($e instanceof mysqli_sql_exception && in_array((int)$e->getCode(), array(1205, 1213), true))
                || (!($e instanceof CisShiftError) && preg_match('/\((1205|1213)\)/', $e->getMessage()));
            if ($busy) throw new CisShiftError('conflict', 'The allocation is being changed by someone else at the same moment. Try again. Nothing was saved.');
            throw $e;
        }
        $unitNow = cis_salc_unit($db, $dept, $ref);
        return array('inserted' => $n['insert'], 'updated' => $n['update'], 'cleared' => $n['clear'], 'claimed' => $n['claim'], 'unit' => $unitNow, 'batch' => $batch, 'warnings_confirmed' => array_keys($warn));
    }

    /* the user-facing text of a read-side reason code */
    function cis_salc_reason_text($code)
    {
        $t = array(
            'period_unsafe' => CIS_SCFG_UNSAFE_PERIOD, 'period_inconsistent' => CIS_SCFG_UNSAFE_PERIOD,
            'period_locked' => 'The payroll period is locked.', 'period_closed' => 'The payroll period is closed.', 'period_unverified' => 'The lock status of the payroll period cannot be verified.',
            'period_unresolved' => 'The payroll period of this employee cannot be determined.', 'not_employed' => 'The employee is not employed on this date.',
            'not_in_department' => 'The employee is not in this department on this date.', 'not_rotational' => 'The employee is not Rotational on this date (Regular).',
            'group_inactive' => 'The employee\'s shift group is inactive.', 'calendar_ambiguous' => 'The calendar has more than one entry for this date: correct the calendar first.',
            'owned_by_other' => 'Another department allocated this date; that department must clear it first.');
        return $t[$code] ?? 'This date cannot be allocated.';
    }
}
