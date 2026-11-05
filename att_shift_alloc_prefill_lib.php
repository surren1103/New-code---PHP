<?PHP
/*
 * Monthly Staff Shift Scheduling - shared library, part 4: MONTHLY SHIFT ALLOCATION, PROCESS (pattern prefill and previous-period copy).
 * READ ONLY: builds a PREVIEW of proposed allocations for one department and one payroll month; nothing is written here. The user saves
 * the preview through the save side (att_shift_alloc_save_lib.php, cis_salc_save()), which re-checks every cell, the source of every
 * proposed value, the concurrency tokens, the warnings, the locks and writes the history.
 *
 * Rules:
 *   - the employees are the grid's (cis_salc_grid(): Rotational, in the department, the account scope, the search / group / Off Day
 *     filters - the Off Day filter only SELECTS employees, it never proposes a weekly off);
 *   - a value is proposed only for a date that has NO allocation row at all: an existing allocation of this department (manual or not),
 *     a CLEARED day (of any department) and another department's day are never replaced, cleared or claimed by Process;
 *   - a value is proposed only where the grid says the date can be allocated (own period, employed, in the department, Rotational,
 *     not locked / closed, calendar not ambiguous);
 *   - PATTERN: the pattern day of the employee's configuration in effect on the date (its Monday anchor and week offset, cis_spat_day_no()):
 *     a shift of the pattern or its weekly off. No pattern = no proposal;
 *   - COPY (Previous Period Shift): the employee's OWN previous payroll period (cis_plock_period_range() of the previous payroll month with
 *     the employee's payroll_start - never a calendar month, never another employee's period); each target date takes the date exactly
 *     4 weeks earlier when it lies in that period, otherwise exactly 5 weeks earlier (the same weekday); that day's saved SHIFT or WEEKLY_OFF
 *     (a CLEARED or missing day gives no proposal). The source period may be locked or closed (it is only read);
 *   - mode 'both': the pattern first, the previous period for the dates the pattern leaves open;
 *   - a proposed shift must be one of the date's allowed shifts NOW (active, in the employee's current group, eligible); otherwise the date
 *     is reported (shift_not_allowed) and not proposed;
 *   - a proposed SHIFT on a holiday needs the user's confirmation and note: it is listed under "attention", not in the request to save;
 *   - the warnings of the resulting schedules (rest < 8 h, 7 days in a row, > 12 h) are computed for the preview with cis_salc_warnings().
 */
require_once(__DIR__ . '/att_shift_alloc_lib.php');
require_once(__DIR__ . '/att_shift_alloc_save_lib.php');        // cis_salc_warnings() (the save computes the same warnings); nothing is saved here

if (!function_exists('cis_salc_process')) {

    /* the employee's own previous payroll period of payroll month $ref (array(from, to)) */
    function cis_salc_prev_period($ps, $ref)
    {
        return cis_plock_period_range(date('Y-m-01', strtotime($ref . ' -1 month')), $ps);
    }

    /* the date of the previous period that $date copies: 4 weeks earlier if inside $prev, else 5 weeks earlier if inside, else null */
    function cis_salc_copy_date($date, array $prev)
    {
        foreach (array(-28, -35) as $o) { $s = cis_scfg_add_days($date, $o); if ($s >= $prev[0] && $s <= $prev[1]) return $s; }
        return null;
    }

    /*
     * The value employee $pk had on $src (any department; SHIFT or WEEKLY_OFF): array(kind, shift_id, dept_id) or null. $saved: the employee's
     * saved rows by date (cis_salc_saved()).
     */
    function cis_salc_copy_value(array $saved, $src)
    {
        $r = $saved[$src] ?? null;
        if (!$r || !in_array($r['day_kind'], array('SHIFT', 'WEEKLY_OFF'), true)) return null;
        return array('kind' => (string)$r['day_kind'], 'shift_id' => $r['shift_id'] === null ? null : (int)$r['shift_id'], 'dept_id' => (int)$r['dept_id']);
    }

    function cis_salc_modes() { return array('pattern', 'previous', 'both'); }

    /*
     * Preview of Process for department $dept, payroll month $ref, $mode (pattern | previous | both), grid filters $filters, as account $scope
     * sees it on server date $today. Returns array(mode, payroll_month, employees => list, changes => the JSON request for cis_salc_save(),
     * warnings => code => message, summary). Throws CisShiftError like cis_salc_grid() (invalid / denied / not_installed).
     */
    function cis_salc_process($db, array $scope, $dept, $ref, $mode, array $filters, $today)
    {
        if (!in_array($mode, cis_salc_modes(), true)) throw new CisShiftError('invalid', 'Choose what Process fills in: the rotation pattern, the previous period, or both.');
        $grid = cis_salc_grid($db, $scope, $dept, $ref, $filters, $today);
        $ref = $grid['payroll_month'];
        // the employees' previous periods and their saved days there (read only; a locked / closed source period is fine)
        $prev = array(); $from = null; $to = null;
        foreach ($grid['rows'] as $r) {
            if (!$r['period'] || $r['read_only'] || $mode === 'pattern') continue;
            $p = cis_salc_prev_period($r['policy']['payroll_start'], $ref);
            $prev[$r['staff_pk']] = $p;
            $from = $from === null || $p[0] < $from ? $p[0] : $from; $to = $to === null || $p[1] > $to ? $p[1] : $to;
        }
        $src = $prev ? cis_salc_saved($db, array_keys($prev), $from, $to) : array();

        $emps = array(); $plan = array(); $codes = array(); $req = array(); $sum = array('proposed' => 0, 'attention' => 0, 'skipped' => 0, 'employees' => 0);
        foreach ($grid['rows'] as $r) {
            $pk = $r['staff_pk']; $codes[$pk] = $r['staff_code'];
            $e = array('staff_pk' => $pk, 'staff_code' => $r['staff_code'], 'staff_name' => $r['staff_name'], 'state' => $r['state'], 'period' => $r['period'],
                'source_period' => $prev[$pk] ?? null, 'read_only' => $r['read_only'], 'row_reasons' => $r['row_reasons'], 'proposals' => array(), 'attention' => array(), 'skipped' => array());
            foreach ($r['cells'] as $d => $c) {
                $skip = function ($why) use (&$e, $d) { $e['skipped'][$why][] = $d; };
                if ($r['read_only']) { $skip($r['row_reasons'][0] ?? 'read_only'); continue; }      // locked / closed / unsafe period: the reason of the whole row
                if ($c['saved']) { $skip($c['saved']['day_kind'] === 'CLEARED' ? 'cleared' : ($c['owner'] === 'self' ? 'already_allocated' : 'owned_by_other')); continue; }
                if (!$c['editable']) { $skip($c['reasons'][0] ?? 'not_editable'); continue; }
                $v = null; $source = null; $copyFrom = null;
                if (($mode === 'pattern' || $mode === 'both') && $c['pattern']) { $v = $c['pattern']; $source = 'PATTERN'; }
                if (!$v && ($mode === 'previous' || $mode === 'both') && isset($prev[$pk])) {
                    $s = cis_salc_copy_date($d, $prev[$pk]);
                    $cv = $s ? cis_salc_copy_value($src[$pk] ?? array(), $s) : null;
                    if ($cv) { $v = array('kind' => $cv['kind'], 'shift_id' => $cv['shift_id']); $source = 'COPY'; $copyFrom = $s; }
                }
                if (!$v) { $skip($mode === 'pattern' ? 'no_pattern' : ($mode === 'previous' ? 'no_previous_value' : 'no_pattern_or_previous_value')); continue; }
                if ($v['kind'] === 'SHIFT' && !in_array($v['shift_id'], $c['allowed_shift_ids'], true)) { $skip('shift_not_allowed'); continue; }
                $p = array('date' => $d, 'kind' => $v['kind'], 'shift_id' => $v['shift_id'], 'source' => $source, 'copy_from' => $copyFrom, 'holiday' => $c['holiday']['is_holiday'] ? $c['holiday']['label'] : '');
                if ($v['kind'] === 'SHIFT' && $c['holiday']['is_holiday']) { $e['attention'][] = $p + array('why' => 'holiday_note_required'); continue; }   // the user confirms + notes
                $e['proposals'][] = $p;
                $plan[$pk][$d] = $v['kind'] === 'SHIFT' ? $v['shift_id'] : 0;
            }
            $sum['proposed'] += count($e['proposals']); $sum['attention'] += count($e['attention']);
            foreach ($e['skipped'] as $x) $sum['skipped'] += count($x);
            if ($e['proposals']) {
                $sum['employees']++;
                $req[] = array('staff_pk' => $pk, 'state' => $r['state'], 'cells' => array_map(function ($p) {
                    return array('date' => $p['date'], 'kind' => $p['kind'], 'shift_id' => $p['shift_id'], 'source' => $p['source'], 'copy_from' => $p['copy_from']); }, $e['proposals']));
            }
            $emps[] = $e;
        }
        // warnings of the resulting schedules (the stored shift days around, any department), exactly as the save computes them
        $around = array(); $sids = array();
        if ($plan) {
            list($wf, $wt) = cis_salc_window($ref);
            foreach (array_chunk(array_keys($plan), 500) as $c)
                foreach (cis_shift_rows($db, "SELECT staff_pk, duty_date, shift_id FROM att_shift_schedule_day WHERE staff_pk IN (" . cis_shift_in(count($c)) . ") AND day_kind = 'SHIFT' AND duty_date BETWEEN ? AND ?",
                    str_repeat('i', count($c)) . 'ss', array_merge($c, array(cis_scfg_add_days($wf, -7), cis_scfg_add_days($wt, 7)))) as $x) { $around[(int)$x['staff_pk']][(string)$x['duty_date']] = (int)$x['shift_id']; $sids[] = (int)$x['shift_id']; }
            foreach ($plan as $m) foreach ($m as $s) if ($s) $sids[] = $s;
        }
        $warn = array(); foreach (cis_salc_warnings($plan, $around, cis_salc_shifts($db, $sids), $codes) as $code => $w) $warn[$code] = $w[3];
        return array('mode' => $mode, 'department' => $grid['department'], 'payroll_month' => $ref, 'month_label' => $grid['month_label'], 'today' => $today, 'employees' => $emps,
            'changes' => json_encode(array('employees' => $req)), 'warnings' => $warn, 'summary' => $sum);
    }
}
