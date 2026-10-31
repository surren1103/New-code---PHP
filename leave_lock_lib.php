<?PHP
/*
 * Leave & Permission Lock (payroll-period lock for staff leave, permission and staff attendance transactions).
 *
 * WHAT IS LOCKED: a payroll period. It is identified exactly like Payroll Close does: by the payroll month (the 1st of the month, the
 * key of staff_payroll_log.payroll_month / staff_payroll_tb.payroll_month). The dates behind that month depend on the employee's
 * attendance policy (basic_setup_payroll_tb.payroll_start): payroll_start 1 = the calendar month, payroll_start 26 = 26th of the previous
 * month .. 25th of the month. The mapping date -> payroll month is cis_payroll_month_ref_for_date() (payroll_attendance_lib.php) and the
 * period start is cis_payroll_period_start() (payroll_period_lib.php): the same functions the payroll uses.
 *
 * INDEPENDENT OF PAYROLL CLOSE: own tables (att_period_lock, att_period_lock_log). Nothing here reads or writes staff_payroll_log, and
 * closing payroll does not lock leave. Only existing approved/pending/cancelled records are NEVER touched by locking or unlocking.
 *
 * ENFORCEMENT: every transaction that creates or changes a staff leave / permission / attendance record calls cis_plock_check() (or a
 * helper below) BEFORE it writes. A request is blocked if ANY affected date falls in a locked period.
 *
 * FAIL CLOSED: if the lock table is missing, the lock status cannot be read, or the employee's period cannot be resolved (no usable
 * attendance policy), the write is refused with an administrative message. Reading/viewing is never blocked.
 *
 * CLOSED PAYROLL (opt-in, $closed_payroll): a payroll month whose 'Salary' row in staff_payroll_log is marked Completed (payroll_complete=1, set and
 * reopened only through Payroll Close) is closed. The request-creation handlers, every status change of the approval handlers (approve, reject,
 * back to pending / un-approve) and the staff cancel handlers also refuse a request touching a closed month, even when the month has no lock.
 * The roster / calendar / schedule guards keep the lock-only rule.
 *
 * Result of every check: array('ok' => bool, 'state' => 'ok'|'locked'|'closed'|'unverified'|'unresolved', 'code' => '', 'message' => '', 'month' => '', 'period' => array(from, to))
 */
require_once(dirname(__FILE__) . '/payroll_period_lib.php');        // cis_payroll_period_start()
require_once(dirname(__FILE__) . '/payroll_attendance_lib.php');    // cis_payroll_month_ref_for_date()

if (!defined('CIS_PLOCK_OPEN_END')) define('CIS_PLOCK_OPEN_END', '2099-12-31');   // end date to pass for an open-ended range (to_date 0000-00-00 / blank)

/* ------------------------------------------------------------------ messages */

if (!function_exists('cis_plock_month_label')) {
    /* The month label exactly as Payroll Close shows it (ATT_MONTH_SHOW). */
    function cis_plock_month_label($ref)
    {
        if (defined('ATT_MONTH_SHOW') && ATT_MONTH_SHOW == '1') return date('F Y', strtotime($ref));
        $l = date('F', strtotime($ref . ' -1 month')) . ' - ' . date('F Y', strtotime($ref));
        if (date('m', strtotime($ref)) == '01') $l = date('M y', strtotime($ref . ' -1 month')) . ' - ' . date('F Y', strtotime($ref));
        return $l;
    }
}

if (!function_exists('cis_plock_period_range')) {
    /* array(first day, last day) of payroll month $ref for a policy starting on $ps (the same arithmetic as cis_payroll_attendance_refresh()). */
    function cis_plock_period_range($ref, $ps)
    {
        $start = cis_payroll_period_start($ref, $ps);
        return array($start, date('Y-m-d', strtotime($start . ' +1 month -1 day')));
    }
}

if (!function_exists('cis_plock_result')) {
    function cis_plock_result($state, $month = '', $ps = 0)
    {
        if ($state === 'ok') return array('ok' => true, 'state' => 'ok', 'code' => '', 'message' => '', 'month' => '', 'period' => array());
        $period = array();
        if ($state === 'locked') {
            $code = 'period_locked';
            $label = cis_plock_month_label($month);
            $msg = 'The payroll period ' . $label;
            if ($ps > 0) {
                $period = cis_plock_period_range($month, $ps);
                $msg .= ' (' . date('d-m-Y', strtotime($period[0])) . ' to ' . date('d-m-Y', strtotime($period[1])) . ')';
            }
            $msg .= ' is locked. Leave, permission and attendance changes that affect it are not allowed. Please contact HR or the system administrator.';
        } elseif ($state === 'closed') {
            $code = 'payroll_closed';
            $msg = 'The payroll period ' . cis_plock_month_label($month);
            if ($ps > 0) {
                $period = cis_plock_period_range($month, $ps);
                $msg .= ' (' . date('d-m-Y', strtotime($period[0])) . ' to ' . date('d-m-Y', strtotime($period[1])) . ')';
            }
            $msg .= ' is closed: its payroll is marked Completed in Payroll Close. New requests and any status change (approval, rejection, back to pending, cancellation) that affect it are not allowed. It can be changed only after it is reopened in Payroll Close.';
        } elseif ($state === 'unresolved') {
            $code = 'period_unresolved';
            $msg = 'The payroll period for this employee could not be determined (the attendance policy is missing or invalid), so this change was not saved. Please contact the system administrator.';
        } else {
            $state = 'unverified';
            $code = 'period_lock_unverified';
            $msg = 'The leave lock status could not be verified, so this change was not saved. Please contact the system administrator.';
        }
        return array('ok' => false, 'state' => $state, 'code' => $code, 'message' => $msg, 'month' => $month, 'period' => $period);
    }
}

if (!function_exists('cis_plock_alert')) {
    /* HTML alert for the web pages (message is escaped). $code: the check's code - a closed payroll period is titled as such. */
    function cis_plock_alert($message, $code = '')
    {
        return '<div class="alert alert-danger" role="alert"><strong>' . ($code === 'payroll_closed' ? 'Period closed.' : 'Locked.') . '</strong> ' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</div>';
    }
}

if (!function_exists('cis_plock_log_blocked')) {
    /* Audit line in the normal activity log for a refused transaction (web pages only; never throws). */
    function cis_plock_log_blocked($what, $check, $page = '')
    {
        if (!function_exists('insert_log')) return;
        $g = $GLOBALS;
        try {
            insert_log(array($page !== '' ? $page : (isset($g['url_ref']) ? $g['url_ref'] : basename((string)($_SERVER['SCRIPT_NAME'] ?? ''))), 'Blocked', 'Locked',
                substr($what . ' : ' . ($check['code'] ?? ''), 0, 250), $g['a_user_dt'] ?? date('Y-m-d H:i:s'), $g['a_user_ip'] ?? '', $g['a_user_os'] ?? '', $g['a_username'] ?? ''));
        } catch (Throwable $e) {
        }
    }
}

/* -------------------------------------------------------------------- check */

if (!function_exists('cis_plock_date')) {
    /* Y-m-d of a date / datetime value, or null for blank, 0000-00-00 and anything that is not a date. */
    function cis_plock_date($v)
    {
        if (!is_string($v) && !is_int($v)) return null;
        $v = trim((string)$v);
        if ($v === '' || strpos($v, '0000-00-00') === 0) return null;
        $t = strtotime($v);
        return $t === false ? null : date('Y-m-d', $t);
    }
}

if (!function_exists('cis_plock_starts_for_staff')) {
    /*
     * payroll_start of each employee's OWN active attendance policy. No fallback to another policy: an employee whose policy is blank, unknown
     * or inactive cannot be placed in a payroll period. Returns array('starts' => array(staff pk => int), 'unresolved' => array(staff pk)).
     */
    function cis_plock_starts_for_staff($db, array $staff_pks)
    {
        $ids = array();
        foreach ($staff_pks as $p) { $i = (int)$p; if ($i > 0) $ids[$i] = $i; }
        $out = array('starts' => array(), 'unresolved' => array());
        if (!$ids) return $out;
        $cat = array();
        $res = mysqli_query($db, 'SELECT id, att_category FROM staff_profile_tb WHERE id IN (' . implode(',', $ids) . ')');
        if (!$res) throw new RuntimeException('staff lookup failed');
        while (($r = mysqli_fetch_assoc($res))) $cat[(int)$r['id']] = trim((string)$r['att_category']);
        $pol = array();
        $res = mysqli_query($db, 'SELECT id, payroll_start FROM basic_setup_payroll_tb WHERE del=1');
        if (!$res) throw new RuntimeException('policy lookup failed');
        while (($r = mysqli_fetch_assoc($res))) $pol[(int)$r['id']] = trim((string)$r['payroll_start']);
        foreach ($ids as $id) {
            $c = $cat[$id] ?? null;
            if ($c === null || $c === '' || !ctype_digit($c) || !isset($pol[(int)$c])) { $out['unresolved'][] = $id; continue; }
            $ps = $pol[(int)$c];
            if ($ps === '') $ps = '1';                                   // blank = 1, as in payroll_attendance_lib.php
            if (!ctype_digit($ps) || (int)$ps < 1 || (int)$ps > 31) { $out['unresolved'][] = $id; continue; }
            $out['starts'][$id] = (int)$ps;
        }
        return $out;
    }
}

if (!function_exists('cis_plock_org_starts')) {
    /* Every distinct payroll_start of the active attendance policies (for organisation-wide settings). Empty array = cannot be resolved. */
    function cis_plock_org_starts($db)
    {
        $res = mysqli_query($db, 'SELECT payroll_start FROM basic_setup_payroll_tb WHERE del=1');
        if (!$res) throw new RuntimeException('policy lookup failed');
        $set = array();
        while (($r = mysqli_fetch_assoc($res))) {
            $ps = trim((string)$r['payroll_start']);
            if ($ps === '') $ps = '1';
            if (ctype_digit($ps) && (int)$ps >= 1 && (int)$ps <= 31) $set[(int)$ps] = (int)$ps;
        }
        return array_values($set);
    }
}

if (!function_exists('cis_plock_check')) {
    /*
     * Is any date of $spans in a locked payroll period?
     *   $staff_pks: staff_profile_tb.id of every employee the change affects (each is mapped through ITS OWN policy's payroll_start);
     *   $spans:     list of array(from, to) dates (Y-m-d, or any date string; use CIS_PLOCK_OPEN_END for an open-ended range);
     *   $org_wide:  true for a setting that applies to everybody (no employee list): every payroll_start in use is checked.
     *   $closed_payroll: true = ALSO refuse a date in a closed payroll month ('closed'; a locked month is still reported as 'locked' first);
     *                    'only' = check closed payroll months only (display helpers); false (default) = the lock alone, as before.
     * No employees and not org-wide = nothing is affected = ok. Never throws: any problem is reported as 'unverified' (fail closed).
     */
    function cis_plock_check($db, array $staff_pks, array $spans, $org_wide = false, $closed_payroll = false)
    {
        $want_lock = ($closed_payroll !== 'only');
        $want_closed = ($closed_payroll === true || $closed_payroll === 'only');
        try {
            if (!$db) return cis_plock_result('unverified');
            $norm = array();
            foreach ($spans as $sp) {
                $f = cis_plock_date($sp[0] ?? null);
                $t = cis_plock_date($sp[1] ?? null);
                if ($f === null && $t === null) return cis_plock_result('unverified');   // the dates of the change cannot be established
                if ($f === null) $f = $t;
                if ($t === null) $t = $f;
                if ($t < $f) { $x = $f; $f = $t; $t = $x; }
                $norm[] = array($f, $t);
            }
            if (!$norm) return cis_plock_result('unverified');
            $starts = array();
            if ($staff_pks) {
                $s = cis_plock_starts_for_staff($db, $staff_pks);
                if ($s['unresolved']) return cis_plock_result('unresolved');
                $starts = array_values(array_unique($s['starts']));
            } elseif ($org_wide) {
                $starts = cis_plock_org_starts($db);
                if (!$starts) return cis_plock_result('unresolved');
            } else {
                return cis_plock_result('ok');
            }
            if (!$starts) return cis_plock_result('unresolved');
            foreach ($starts as $ps) {
                foreach ($norm as $sp) {
                    $a = cis_payroll_month_ref_for_date($sp[0], $ps);
                    $b = cis_payroll_month_ref_for_date($sp[1], $ps);
                    if ($want_lock) {
                        $res = mysqli_query($db, "SELECT lock_month FROM att_period_lock WHERE is_locked=1 AND lock_month>='$a' AND lock_month<='$b' ORDER BY lock_month LIMIT 1");
                        if (!$res) return cis_plock_result('unverified');                 // includes a missing table
                        $row = mysqli_fetch_assoc($res);
                        if ($row) return cis_plock_result('locked', $row['lock_month'], $ps);
                    }
                    if ($want_closed) {                                                    // Payroll Close: the month's 'Salary' row marked Completed
                        $res = mysqli_query($db, "SELECT payroll_month FROM staff_payroll_log WHERE del=1 AND payroll_type='Salary' AND payroll_complete=1 AND payroll_month>='$a' AND payroll_month<='$b' ORDER BY payroll_month LIMIT 1");
                        if (!$res) return cis_plock_result('unverified');
                        $row = mysqli_fetch_assoc($res);
                        if ($row) return cis_plock_result('closed', date('Y-m-d', strtotime($row['payroll_month'])), $ps);
                    }
                }
            }
            return cis_plock_result('ok');
        } catch (Throwable $e) {
            return cis_plock_result('unverified');
        }
    }
}

if (!function_exists('cis_plock_request')) {
    /*
     * The stored request decides, never the posted data: dates and employee are read from the request row.
     * $kind: 'leave' (att_leave_request), 'defaulter' (att_defaulter, post-leave), 'permission' (att_permission_request).
     * A request that does not exist has nothing to protect (the caller's own "not found" handling applies).
     * $only_staff > 0 restricts the lookup to that employee's own request (cancel pages): somebody else's id counts as "not found".
     * $closed_payroll: as in cis_plock_check() - the approval and cancel pages pass true (any status change).
     */
    function cis_plock_request($db, $kind, $id, $only_staff = 0, $closed_payroll = false)
    {
        $tables = array('leave' => 'att_leave_request', 'defaulter' => 'att_defaulter', 'permission' => 'att_permission_request');
        if (!isset($tables[$kind])) return cis_plock_result('unverified');
        $id = (int)$id;
        if ($id < 1) return cis_plock_result('ok');
        try {
            $own = ((int)$only_staff > 0) ? " AND staff_id='" . (int)$only_staff . "'" : '';
            $res = mysqli_query($db, 'SELECT staff_id, from_date, to_date FROM ' . $tables[$kind] . ' WHERE id=' . $id . $own . ' LIMIT 1');
            if (!$res) return cis_plock_result('unverified');
            $row = mysqli_fetch_assoc($res);
            if (!$row) return cis_plock_result('ok');
            return cis_plock_check($db, array((int)$row['staff_id']), array(array($row['from_date'], $row['to_date'])), false, $closed_payroll);
        } catch (Throwable $e) {
            return cis_plock_result('unverified');
        }
    }
}

if (!function_exists('cis_plock_closed_note')) {
    /*
     * Approval lists (display only - the handlers' own check decides): the "Period Closed" message when ANY date of the request (its staff member,
     * $from .. $to) is in a closed payroll month, else ''. An unverifiable state shows nothing here; the server check still refuses it.
     */
    function cis_plock_closed_note($db, $staff_pk, $from, $to)
    {
        $r = cis_plock_check($db, array((int)$staff_pk), array(array($from, $to)), false, 'only');
        return ($r['state'] === 'closed') ? $r['message'] : '';
    }
    /* the indicator next to the request number (inline style: the admin pages use Bootstrap 3, the staff portal Bootstrap 5) */
    function cis_plock_closed_badge($note)
    {
        if ($note === '') return '';
        return ' <span class="cis-period-closed" style="display:inline-block;background:#c9302c;color:#fff;font-size:11px;font-weight:bold;padding:1px 6px;border-radius:3px;white-space:nowrap;" title="'
            . htmlspecialchars($note, ENT_QUOTES, 'UTF-8') . '">Period Closed</span>';
    }
    /* the line under the Status choices of an approval form: the status cannot be changed */
    function cis_plock_closed_form_note($note)
    {
        if ($note === '') return '';
        return '<div class="text-danger cis-period-closed-note" style="margin-top:4px;"><strong>Period Closed.</strong> ' . htmlspecialchars($note, ENT_QUOTES, 'UTF-8') . '</div>';
    }
    /* attribute for one Status choice of an approval form: in a closed period every choice but the current one is disabled ($checked: ' checked ' or '') */
    function cis_plock_closed_choice($note, $checked)
    {
        return ($note !== '' && trim((string)$checked) === '') ? ' disabled' : '';
    }
    /* cancel lists: a disabled Cancel button in place of the active one */
    function cis_plock_closed_cancel($note)
    {
        return '<button type="button" class="btn btn-lg btn-block btn-secondary" disabled title="' . htmlspecialchars($note, ENT_QUOTES, 'UTF-8') . '"> Cancel </button>';
    }
}

if (!function_exists('cis_plock_staff_ids_from_csv')) {
    /* staff_profile_tb.id values out of a comma separated list ("12,15,20"). */
    function cis_plock_staff_ids_from_csv($csv)
    {
        $o = array();
        foreach (explode(',', (string)$csv) as $p) { $p = trim($p); if ($p !== '' && ctype_digit($p)) $o[] = (int)$p; }
        return $o;
    }
}

if (!function_exists('cis_plock_codes_to_pks')) {
    /* staff_profile_tb.id of every employee code in a comma separated list of staff codes (unknown codes are not employees and are ignored). */
    function cis_plock_codes_to_pks($db, $csv)
    {
        $in = array();
        foreach (explode(',', (string)$csv) as $c) {
            $c = trim($c);
            if ($c !== '') $in["'" . mysqli_real_escape_string($db, $c) . "'"] = 1;
        }
        if (!$in) return array();
        $res = mysqli_query($db, 'SELECT id FROM staff_profile_tb WHERE staff_id IN (' . implode(',', array_keys($in)) . ')');
        if (!$res) throw new RuntimeException('staff lookup failed');
        $out = array();
        while (($r = mysqli_fetch_assoc($res))) $out[(int)$r['id']] = (int)$r['id'];
        return array_values($out);
    }
}

if (!function_exists('cis_plock_dated_rows')) {
    /*
     * A dated, per-employee setting (manual attendance, holiday roster, ...) being added, changed or deleted. Checks the NEW values and, for an
     * existing row ($table + $id), the values it has TODAY too: moving or deleting a row that covers a locked period changes that period as much
     * as creating one. Both are checked against the union of the new and the old employees.
     *   $new_from/$new_to: the new dates (blank for a delete); $new_staff: the new employees (array of staff ids, already resolved);
     *   $old: array('table' => ..., 'id' => ..., 'from' => column, 'to' => column, 'staff' => column, 'staff_is_code' => bool) or null.
     */
    function cis_plock_dated_rows($db, $new_from, $new_to, array $new_staff, $old = null, $org_wide = false)
    {
        try {
            $spans = array();
            if (cis_plock_date($new_from) !== null || cis_plock_date($new_to) !== null) $spans[] = array($new_from, $new_to);
            $staff = $new_staff;
            if ($old && (int)$old['id'] > 0) {
                $res = mysqli_query($db, 'SELECT ' . $old['from'] . ' AS f, ' . $old['to'] . ' AS t, ' . $old['staff'] . ' AS s FROM ' . $old['table'] . ' WHERE id=' . (int)$old['id'] . ' LIMIT 1');
                if (!$res) return cis_plock_result('unverified');
                if (($row = mysqli_fetch_assoc($res))) {
                    $spans[] = array($row['f'], $row['t']);
                    $staff = array_merge($staff, !empty($old['staff_is_code']) ? cis_plock_codes_to_pks($db, $row['s']) : cis_plock_staff_ids_from_csv($row['s']));
                }
            }
            return cis_plock_check($db, array_values(array_unique($staff)), $spans, $org_wide);
        } catch (Throwable $e) {
            return cis_plock_result('unverified');
        }
    }
}

/* -------------------------------------------------------------------- page guards
 * One function per attendance-related admin page. Each reads the posted form itself, adds the dates / employees the stored rows being
 * replaced or deleted have TODAY, and returns a cis_plock_check() result ('ok' when the request is not a write, or writes nothing).
 */

if (!function_exists('cis_plock_post_array')) {
    function cis_plock_post_array($key)
    {
        $v = $_POST[$key] ?? array();
        if (is_array($v)) return $v;
        return ($v === '' || $v === null) ? array() : array($v);
    }

    /* array(from, to) for a dated range; a blank / 0000-00-00 end is open-ended; null when no date is given at all. */
    function cis_plock_span($from, $to)
    {
        $f = cis_plock_date(is_scalar($from) ? $from : null);
        $t = cis_plock_date(is_scalar($to) ? $to : null);
        if ($f === null && $t === null) return null;
        if ($f === null) return array($t, $t);
        if ($t === null) return array($f, CIS_PLOCK_OPEN_END);
        return array($f, $t);
    }

    function cis_plock_rows($db, $sql)
    {
        $res = mysqli_query($db, $sql);
        if (!$res) throw new RuntimeException('lookup failed');
        $o = array();
        while (($r = mysqli_fetch_assoc($res))) $o[] = $r;
        return $o;
    }

    function cis_plock_ids($values)
    {
        $o = array();
        foreach ((array)$values as $v) foreach (explode(',', (string)$v) as $p) { $p = trim($p); if ($p !== '' && ctype_digit($p) && (int)$p > 0) $o[(int)$p] = (int)$p; }
        return array_values($o);
    }

    function cis_plock_post_is($key, $val) { return (($_POST[$key] ?? '') === $val); }
}

if (!function_exists('cis_plock_guard_compensation')) {
    /* staff_compensation.php (staff_att_comp: one employee, comp_date / att_date pairs) */
    function cis_plock_guard_compensation($db)
    {
        $del = cis_plock_post_is('delete', 'Confirm');
        if (!$del && !cis_plock_post_is('Submit', 'Update')) return cis_plock_result('ok');
        try {
            $st = (int)($_POST['st_id'] ?? 0);
            if ($st < 1) return cis_plock_result('ok');                       // the page saves nothing without an employee
            $spans = array();
            $ids = $del ? cis_plock_ids($_POST['confirm'] ?? '') : cis_plock_ids(cis_plock_post_array('g_id'));
            if (!$del) {
                foreach (array('comp_date', 'att_date') as $k) foreach (cis_plock_post_array($k) as $d) { $s = cis_plock_span($d, $d); if ($s) $spans[] = $s; }
            }
            if ($ids) {
                foreach (cis_plock_rows($db, "SELECT comp_date, att_date FROM staff_att_comp WHERE staff_id='$st' AND id IN (" . implode(',', $ids) . ')') as $r) {
                    foreach (array('comp_date', 'att_date') as $k) { $s = cis_plock_span($r[$k], $r[$k]); if ($s) $spans[] = $s; }
                }
            }
            return $spans ? cis_plock_check($db, array($st), $spans) : cis_plock_result('ok');
        } catch (Throwable $e) {
            return cis_plock_result('unverified');
        }
    }
}

if (!function_exists('cis_plock_guard_override')) {
    /* staff_att_override.php: the override applies to EVERYONE, so every payroll_start in use is checked; the config window, the posted rows
       and the stored rows of that config all count. */
    function cis_plock_guard_override($db)
    {
        $del = cis_plock_post_is('delete', 'Confirm');
        if (!$del && !cis_plock_post_is('Submit', 'Update')) return cis_plock_result('ok');
        try {
            $spans = array();
            $ref = (string)($_POST['override_date'] ?? '');
            $ref_id = ctype_digit($ref) ? (int)$ref : 0;
            if ($ref_id > 0) {
                foreach (cis_plock_rows($db, "SELECT from_date, to_date FROM staff_att_override_config WHERE id=$ref_id") as $r) { $s = cis_plock_span($r['from_date'], $r['to_date']); if ($s) $spans[] = $s; }
                $grp = $del ? " AND att_group='" . mysqli_real_escape_string($db, (string)($_POST['confirm'] ?? '')) . "'" : '';
                foreach (cis_plock_rows($db, "SELECT from_date, to_date FROM staff_att_override WHERE ref_id=$ref_id AND del=1" . $grp) as $r) { $s = cis_plock_span($r['from_date'], $r['to_date']); if ($s) $spans[] = $s; }
            }
            if (!$del) {
                $s = cis_plock_span($_POST['ov_from_date'] ?? '', $_POST['ov_to_date'] ?? ''); if ($s) $spans[] = $s;
                $f = cis_plock_post_array('from_date'); $t = cis_plock_post_array('to_date');
                for ($i = 0; $i < max(count($f), count($t)); $i++) { $s = cis_plock_span($f[$i] ?? '', $t[$i] ?? ''); if ($s) $spans[] = $s; }
            }
            return $spans ? cis_plock_check($db, array(), $spans, true) : cis_plock_result('ok');
        } catch (Throwable $e) {
            return cis_plock_result('unverified');
        }
    }
}

if (!function_exists('cis_plock_guard_roster')) {
    /* staff_holiday_roster.php (staff_hroster: groups of employees, staff_id = comma separated staff ids) */
    function cis_plock_guard_roster($db)
    {
        $del = cis_plock_post_is('delete', 'Confirm');
        if (!$del && !cis_plock_post_is('Submit', 'Update')) return cis_plock_result('ok');
        try {
            $spans = array();
            $staff = array();
            $ref = (string)($_POST['academic_date'] ?? '');
            $ref_id = ctype_digit($ref) ? (int)$ref : 0;
            if ($ref_id > 0) {
                foreach (cis_plock_rows($db, "SELECT from_date, to_date FROM staff_hroster_config WHERE id=$ref_id") as $r) { $s = cis_plock_span($r['from_date'], $r['to_date']); if ($s) $spans[] = $s; }
                $grp = $del ? " AND att_group='" . mysqli_real_escape_string($db, (string)($_POST['confirm'] ?? '')) . "'" : '';
                foreach (cis_plock_rows($db, "SELECT from_date, to_date, staff_id FROM staff_hroster WHERE ref_id=$ref_id AND del=1" . $grp) as $r) {
                    $s = cis_plock_span($r['from_date'], $r['to_date']); if ($s) $spans[] = $s;
                    $staff = array_merge($staff, cis_plock_staff_ids_from_csv($r['staff_id']));
                }
            }
            if (!$del) {
                $s = cis_plock_span($_POST['h_from_date'] ?? '', $_POST['h_to_date'] ?? ''); if ($s) $spans[] = $s;
                $f = cis_plock_post_array('from_date'); $t = cis_plock_post_array('to_date');
                for ($i = 0; $i < max(count($f), count($t)); $i++) { $s = cis_plock_span($f[$i] ?? '', $t[$i] ?? ''); if ($s) $spans[] = $s; }
                foreach ($_POST as $k => $v) if (preg_match('/^staff_id_\d+$/', $k)) $staff = array_merge($staff, cis_plock_ids($v));
            }
            $staff = array_values(array_unique($staff));
            return ($spans && $staff) ? cis_plock_check($db, $staff, $spans) : cis_plock_result('ok');
        } catch (Throwable $e) {
            return cis_plock_result('unverified');
        }
    }
}

if (!function_exists('cis_plock_guard_transport')) {
    /* staff_att_transport.php (one date, staff codes per vehicle leg) */
    function cis_plock_guard_transport($db)
    {
        if (!cis_plock_post_is('Submit', 'Update')) return cis_plock_result('ok');
        try {
            $day = cis_plock_date($_POST['attendance_date'] ?? '');
            if ($day === null) return cis_plock_result('ok');                // the page saves nothing without a date
            $spans = array(array($day, $day));
            $codes = array();
            foreach (array('arrival_staff', 'departure_staff') as $k) foreach (cis_plock_post_array($k) as $v) $codes[] = (string)$v;
            $ids = cis_plock_ids(cis_plock_post_array('staff_tran_id'));
            if ($ids) {
                foreach (cis_plock_rows($db, 'SELECT attendance_date, arrival_staff, departure_staff FROM staff_att_transport_tb WHERE id IN (' . implode(',', $ids) . ')') as $r) {
                    $s = cis_plock_span($r['attendance_date'], $r['attendance_date']); if ($s) $spans[] = $s;
                    $codes[] = (string)$r['arrival_staff']; $codes[] = (string)$r['departure_staff'];
                }
            }
            return cis_plock_check($db, cis_plock_codes_to_pks($db, implode(',', $codes)), $spans);
        } catch (Throwable $e) {
            return cis_plock_result('unverified');
        }
    }
}

if (!function_exists('cis_plock_guard_att_time')) {
    /* staff_att_time.php (staff_att_time: one employee, groups of working-time rows with a date range). The attendance POLICY that page also
       sets (staff_profile_tb.att_category) has no date range and is not covered here. */
    function cis_plock_guard_att_time($db)
    {
        $del = cis_plock_post_is('delete', 'Confirm');
        if (!$del && !cis_plock_post_is('Submit', 'Update')) return cis_plock_result('ok');
        try {
            $st = (int)($_POST['st_id'] ?? 0);
            if ($st < 1) return cis_plock_result('ok');
            $spans = array();
            $groups = $del ? array((string)($_POST['confirm'] ?? '')) : array_map('strval', cis_plock_post_array('group_id'));
            $groups = array_values(array_filter($groups, function ($g) { return $g !== ''; }));
            if ($groups) {
                $in = implode(',', array_map(function ($g) use ($db) { return "'" . mysqli_real_escape_string($db, $g) . "'"; }, $groups));
                foreach (cis_plock_rows($db, "SELECT from_date, to_date FROM staff_att_time WHERE staff_id='$st' AND att_group IN ($in) AND del=1") as $r) { $s = cis_plock_span($r['from_date'], $r['to_date']); if ($s) $spans[] = $s; }
            }
            if (!$del) {
                $f = cis_plock_post_array('from_date'); $t = cis_plock_post_array('to_date');
                for ($i = 0; $i < max(count($f), count($t)); $i++) { $s = cis_plock_span($f[$i] ?? '', $t[$i] ?? ''); if ($s) $spans[] = $s; }
            }
            return $spans ? cis_plock_check($db, array($st), $spans) : cis_plock_result('ok');
        } catch (Throwable $e) {
            return cis_plock_result('unverified');
        }
    }
}

if (!function_exists('cis_plock_guard_calendar')) {
    /* staff_academic_calendar.php (calendar_tb: organisation-wide working days / holidays). The page re-posts every date of the month, so only
       rows that are NEW or CHANGED count (an unchanged row in a locked period does not block a change elsewhere in the month). */
    function cis_plock_guard_calendar($db)
    {
        if (!cis_plock_post_is('Submit', 'Update')) return cis_plock_result('ok');
        try {
            $dates = cis_plock_post_array('a_date'); $events = cis_plock_post_array('a_events'); $comments = cis_plock_post_array('a_comment'); $ids = cis_plock_post_array('a_id');
            $stored = array();
            $idlist = cis_plock_ids($ids);
            if ($idlist) foreach (cis_plock_rows($db, 'SELECT id, academic_date, academic_events, academic_category, comments FROM calendar_tb WHERE id IN (' . implode(',', $idlist) . ')') as $r) $stored[(int)$r['id']] = $r;
            $spans = array();
            for ($i = 0; $i < count($dates); $i++) {
                $d = trim((string)$dates[$i]);
                if ($d === '') continue;                                      // the page skips blank rows
                $e = trim((string)($events[$i] ?? '')); if ($e === '') $e = '-';
                $cat = implode(',,,', (array)($_POST['a_ctype_' . $i] ?? array()));
                $c = (string)($comments[$i] ?? '');
                $id = trim((string)($ids[$i] ?? ''));
                $new_day = cis_plock_date($d);
                if ($id !== '' && ctype_digit($id) && isset($stored[(int)$id])) {
                    $o = $stored[(int)$id];
                    $same = ($new_day !== null && $new_day === cis_plock_date($o['academic_date'])) && $e === (string)$o['academic_events'] && $cat === (string)$o['academic_category'] && $c === (string)$o['comments'];
                    if ($same) continue;
                    $s = cis_plock_span($o['academic_date'], $o['academic_date']); if ($s) $spans[] = $s;
                }
                $s = cis_plock_span($d, $d);
                if ($s) $spans[] = $s; else return cis_plock_result('unverified');   // a changed row whose date cannot be read
            }
            return $spans ? cis_plock_check($db, array(), $spans, true) : cis_plock_result('ok');
        } catch (Throwable $e) {
            return cis_plock_result('unverified');
        }
    }
}

if (!function_exists('cis_plock_guard_special_day')) {
    /* staff_special_day_override.php (staff_special_day_override: working times for ONE date, per staff category). The categories are not
       resolved to individual employees: like the other organisation-wide settings every payroll_start in use is checked. */
    function cis_plock_guard_special_day($db)
    {
        $del = cis_plock_post_is('delete', 'Confirm');
        if (!$del && !cis_plock_post_is('Submit', 'Save')) return cis_plock_result('ok');
        try {
            $spans = array();
            $id = $del ? (int)($_POST['delete_override_id'] ?? 0) : ((isset($_POST['override_id']) && ctype_digit((string)$_POST['override_id'])) ? (int)$_POST['override_id'] : 0);
            if ($id > 0) {
                foreach (cis_plock_rows($db, "SELECT override_date FROM staff_special_day_override WHERE id=$id") as $r) { $s = cis_plock_span($r['override_date'], $r['override_date']); if ($s) $spans[] = $s; }
            }
            if (!$del) { $s = cis_plock_span($_POST['override_date'] ?? '', $_POST['override_date'] ?? ''); if ($s) $spans[] = $s; }
            return $spans ? cis_plock_check($db, array(), $spans, true) : cis_plock_result('ok');
        } catch (Throwable $e) {
            return cis_plock_result('unverified');
        }
    }
}

if (!function_exists('cis_plock_guard_schedule')) {
    /* staff/att_schedule.php and hostel/att_schedule.php (staff_att_working: the employee's own working days between two timestamps) */
    function cis_plock_guard_schedule($db, $st_pk)
    {
        if (!cis_plock_post_is('Submit', 'Save')) return cis_plock_result('ok');
        $f = $_POST['sch_from_date'] ?? ''; $t = $_POST['sch_to_date'] ?? '';
        if (!is_numeric($f) || !is_numeric($t)) return cis_plock_result('unverified');
        return cis_plock_check($db, array((int)$st_pk), array(array(date('Y-m-d', (int)$f), date('Y-m-d', (int)$t))));
    }
}

/* ------------------------------------------------------------ administration */

if (!function_exists('cis_plock_user_may_manage')) {
    /*
     * Who may lock / unlock: EXACTLY who may use Payroll Close, evaluated live on every request (Global account, or an enabled right on every
     * menu row of payroll_close.php). Fails closed: if payroll_close.php has no menu row nobody but Global may manage the lock.
     */
    function cis_plock_user_may_manage()
    {
        if (($_SESSION['empuserauth_login'] ?? '') === 'Global') return true;
        if (empty($_SESSION['empusername_login'])) return false;
        if (!function_exists('cis_admin_page_allowed')) require_once(dirname(__FILE__) . '/page_gate.php');
        return cis_admin_page_allowed('payroll_close.php', true);
    }
}

if (!function_exists('cis_plock_csrf_token')) {
    function cis_plock_csrf_token()
    {
        if (empty($_SESSION['cis_plock_csrf']) || !is_string($_SESSION['cis_plock_csrf'])) $_SESSION['cis_plock_csrf'] = bin2hex(random_bytes(32));
        return $_SESSION['cis_plock_csrf'];
    }
    function cis_plock_csrf_field()
    {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(cis_plock_csrf_token(), ENT_QUOTES, 'UTF-8') . '" />';
    }
    function cis_plock_csrf_ok()
    {
        $posted = $_POST['csrf_token'] ?? '';
        return is_string($posted) && $posted !== '' && !empty($_SESSION['cis_plock_csrf']) && is_string($_SESSION['cis_plock_csrf']) && hash_equals($_SESSION['cis_plock_csrf'], $posted);
    }
}

if (!function_exists('cis_plock_month_choices')) {
    /*
     * The months that can be locked: the Payroll Close list (Salary rows of staff_payroll_log) PLUS the current and the next payroll month of every
     * payroll_start in use (so a period can be locked before payroll is generated) PLUS every month that already has a lock row.
     * Returns payroll month refs (YYYY-MM-01), newest first.
     */
    function cis_plock_month_choices($db)
    {
        $refs = array();
        $res = mysqli_query($db, "SELECT DISTINCT payroll_month FROM staff_payroll_log WHERE del=1 AND payroll_type='Salary'");
        if (!$res) throw new RuntimeException('payroll month lookup failed');
        while (($r = mysqli_fetch_assoc($res))) { $d = cis_plock_date($r['payroll_month']); if ($d) $refs[date('Y-m-01', strtotime($d))] = 1; }
        $starts = cis_plock_org_starts($db);
        if (!$starts) $starts = array(1);
        foreach ($starts as $ps) {
            $cur = cis_payroll_month_ref_for_date(date('Y-m-d'), $ps);
            $refs[$cur] = 1;
            $refs[date('Y-m-d', strtotime($cur . ' +1 month'))] = 1;
        }
        $res = mysqli_query($db, 'SELECT lock_month FROM att_period_lock');
        if (!$res) throw new RuntimeException('lock table not readable');
        while (($r = mysqli_fetch_assoc($res))) { $d = cis_plock_date($r['lock_month']); if ($d) $refs[date('Y-m-01', strtotime($d))] = 1; }
        $out = array_keys($refs);
        rsort($out);
        return $out;
    }
}

if (!function_exists('cis_plock_state')) {
    /* array('is_locked' => 0|1, 'updated_by' => '', 'updated_dt' => '', 'lock_reason' => '') of one payroll month (not locked when it has no row). */
    function cis_plock_state($db, $ref)
    {
        $stmt = mysqli_prepare($db, 'SELECT is_locked, updated_by, updated_dt, lock_reason FROM att_period_lock WHERE lock_month=?');
        mysqli_stmt_bind_param($stmt, 's', $ref);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
        return $row ? array('is_locked' => (int)$row['is_locked'], 'updated_by' => $row['updated_by'], 'updated_dt' => $row['updated_dt'], 'lock_reason' => $row['lock_reason'])
                    : array('is_locked' => 0, 'updated_by' => '', 'updated_dt' => '', 'lock_reason' => '');
    }
}

if (!function_exists('cis_plock_set')) {
    /*
     * Lock or unlock one payroll month. One row per month (UNIQUE lock_month); a real change is written to att_period_lock_log in the same
     * transaction. Returns array('ok' => bool, 'changed' => bool, 'message' => string). The caller has already checked permission, CSRF, the
     * month against cis_plock_month_choices() and (for unlock) the reason.
     */
    function cis_plock_set($db, $ref, $lock, $reason, $by, $ip, $ua)
    {
        $new = $lock ? 1 : 0;
        $now = date('Y-m-d H:i:s');
        $reason = (string)$reason;
        $by = substr((string)$by, 0, 70);
        $ip = substr((string)$ip, 0, 45);
        $ua = substr((string)$ua, 0, 255);
        try {
            mysqli_begin_transaction($db);
            $stmt = mysqli_prepare($db, 'SELECT is_locked FROM att_period_lock WHERE lock_month=? FOR UPDATE');
            mysqli_stmt_bind_param($stmt, 's', $ref);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $row = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
            $old = $row ? (int)$row['is_locked'] : 0;
            if ($old === $new) { mysqli_rollback($db); return array('ok' => true, 'changed' => false, 'message' => 'No change made - the period was already ' . ($new ? 'locked' : 'open') . '.'); }
            $stmt = mysqli_prepare($db, 'INSERT INTO att_period_lock (lock_month, is_locked, lock_reason, created_dt, created_by, created_ip, updated_dt, updated_by, updated_ip) VALUES (?,?,?,?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE is_locked=VALUES(is_locked), lock_reason=VALUES(lock_reason), updated_dt=VALUES(updated_dt), updated_by=VALUES(updated_by), updated_ip=VALUES(updated_ip)');
            mysqli_stmt_bind_param($stmt, 'sisssssss', $ref, $new, $reason, $now, $by, $ip, $now, $by, $ip);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $action = $new ? 'LOCK' : 'UNLOCK';
            $stmt = mysqli_prepare($db, 'INSERT INTO att_period_lock_log (lock_month, action, old_locked, new_locked, reason, changed_by, changed_ip, changed_dt, user_agent) VALUES (?,?,?,?,?,?,?,?,?)');
            mysqli_stmt_bind_param($stmt, 'ssiisssss', $ref, $action, $old, $new, $reason, $by, $ip, $now, $ua);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            mysqli_commit($db);
            return array('ok' => true, 'changed' => true, 'message' => 'The payroll period ' . cis_plock_month_label($ref) . ' is now ' . ($new ? 'locked' : 'unlocked') . '.');
        } catch (Throwable $e) {
            try { mysqli_rollback($db); } catch (Throwable $e2) { }
            error_log('leave_lock: ' . get_class($e) . ' at ' . basename($e->getFile()) . ':' . $e->getLine());
            return array('ok' => false, 'changed' => false, 'message' => 'The change could not be saved. Please contact the system administrator.');
        }
    }
}
