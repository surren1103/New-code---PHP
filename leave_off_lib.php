<?PHP
/*
 * OFF (compensatory off) rules shared by the leave / post-leave request plans and the four approval pages.
 *
 * What an OFF day is, in this application (read from staff_attendance.php, getAvailableLeave):
 *   - OFF is EARNED by a holiday-roster entry (staff_hroster, off_cal=1; total_working = days worked) and is credited ONLY once that roster
 *     period has ended: the credit counts when staff_hroster.to_date <= the "as of" date (the first date of the request).
 *   - OFF is USED by att_leave_request_more / att_defaulter_more rows whose off_days > 0 (pending and approved rows both count).
 * Nothing in this file changes how a balance is calculated; it (a) explains in words why requested OFF days cannot be given and
 * (b) checks, before an approval is saved, that the approver does not give more OFF than the staff member has.
 */

if (!function_exists('cis_off_fmt')) {
    function cis_off_fmt($v)
    {
        if ($v === 'Unlimited') return 'Unlimited';
        $f = (float)$v;
        return rtrim(rtrim(number_format($f, 1, '.', ''), '0'), '.');
    }
}

/* The first day after $as_of on which a roster that has not ended yet credits OFF to the staff member ('' = none). */
if (!function_exists('cis_off_next_credit_date')) {
    function cis_off_next_credit_date($st_id, $as_of)
    {
        $pk = (int)$st_id;
        $as = date('Y-m-d', strtotime($as_of));
        $r = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT MIN(to_date) FROM staff_hroster WHERE del=1 AND off_cal=1 AND total_working>0 AND from_date>='2026-08-21' AND to_date>'$as' AND (staff_id='$pk' OR staff_id LIKE '%,$pk' OR staff_id LIKE '$pk,%' OR staff_id LIKE '%,$pk,%')");
        $x = $r ? mysqli_fetch_row($r) : null;
        return ($x && $x[0]) ? $x[0] : '';
    }
}

/*
 * Why an OFF request cannot be saved as requested (plan level). An OFF request is saved only when EVERY requested day gets OFF: a day is
 * never turned into LOP silently. $why = array('balance'=>n, 'holiday'=>n, 'cap'=>n) counted per date; $ok / $refused = the dates that
 * could / could not get OFF ($refused: date => 'balance' | 'holiday' | 'cap'); $cap = the policy's OFF days per request (allow_off).
 */
if (!function_exists('cis_off_notice')) {
    function cis_off_notice($st_id, $as_of, $available, $why, $pre_leave, $ok = array(), $refused = array(), $cap = null)
    {
        $reasons = array();
        if (!empty($why['balance'])) {
            $m = 'OFF balance is ' . cis_off_fmt($available) . ' as of ' . date('d-m-Y', strtotime($as_of));
            $next = cis_off_next_credit_date($st_id, $as_of);
            if ($next !== '') $m .= '; OFF earned in a holiday roster ending on ' . date('d-m-Y', strtotime($next)) . ' can be used only for dates on or after that day';
            $reasons[] = $m;
        }
        if (!empty($why['holiday'])) $reasons[] = 'OFF cannot be applied for a holiday under your attendance policy';
        if (!empty($why['cap'])) $reasons[] = 'your attendance policy allows at most ' . cis_off_fmt($cap) . ' OFF day(s) in one request';
        if (!$reasons) $reasons[] = 'no OFF day could be allotted for the selected date(s)';
        $msg = 'OFF cannot be applied: ' . implode('; ', $reasons) . '.';
        if ($ok && $refused) {
            $fmt = function ($d) { return date('d-m-Y', strtotime($d)); };
            $msg .= ' OFF is possible for ' . implode(', ', array_map($fmt, $ok)) . ' but not for ' . implode(', ', array_map($fmt, array_keys($refused)))
                . '. Nothing was saved: apply for OFF only for the eligible date(s), or choose another leave type for the others.';
        }
        return $msg;
    }
}

/*
 * For the request pages that still build their own per-day types (legacy staff / hostel / student pages): an OFF request may be saved only
 * when EVERY day is OFF, the OFF days fit the balance as of the first date and the policy's OFF-per-request cap (allow_off).
 * $dates / $types / $sessions are the page's per-day lists (session '' or 'fullday' = 1 day, otherwise 0.5). Returns '' or the message.
 */
if (!function_exists('cis_off_legacy_guard')) {
    function cis_off_legacy_guard($st_id, $from_date, $dates, $types, $sessions)
    {
        $pk = (int)$st_id;
        $types = array_values((array)$types);
        if (!$types) return 'OFF cannot be applied: no day was selected.';
        $r = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT att_category FROM staff_profile_tb WHERE id=$pk LIMIT 1");
        $row = $r ? mysqli_fetch_row($r) : null;
        if (!$row) return 'OFF cannot be applied: the staff record was not found.';
        include_once(dirname(__FILE__) . '/staff_attendance.php');
        $lp = getLPTime($row[0]);
        $as_of = date('Y-m-d', strtotime($from_date));
        $al = getAvailableLeave($pk, $as_of, $lp);
        $avail = $al['a_off'];
        $cap = $lp['o']['allow_off'];
        $dates = array_values((array)$dates);
        $sessions = array_values((array)$sessions);
        $ok = array();
        $refused = array();
        $off_total = 0.0;
        $all_total = 0.0;
        foreach ($types as $i => $t) {
            $d = (isset($dates[$i]) && trim((string)$dates[$i]) !== '') ? date('Y-m-d', strtotime($dates[$i])) : $as_of;
            $lmt = (isset($sessions[$i]) && $sessions[$i] !== '' && $sessions[$i] !== 'fullday') ? 0.5 : 1;
            $all_total += $lmt;
            if (strtoupper(trim((string)$t)) === 'OFF') { $off_total += $lmt; $ok[] = $d; }
            else $refused[$d] = 'other';
        }
        $why = array('balance' => 0, 'holiday' => 0, 'cap' => 0);
        if ($avail !== 'Unlimited' && $all_total > (float)$avail + 0.0001) $why['balance'] = 1;
        elseif ((float)$cap > 0 && $all_total > (float)$cap + 0.0001) $why['cap'] = 1;
        if (!$refused && !$why['balance'] && !$why['cap']) return '';
        return cis_off_notice($pk, $as_of, $avail, $why, true, $ok, $refused, $cap);
    }
}

/*
 * Entry point for the legacy request pages, on preview AND before any write. $kind = the request type the page received (any case);
 * $dates / $types / $sessions = the per-day lists. Nothing here is trusted:
 *   - not an OFF request and no day typed OFF        -> '' (not an OFF case; the page's own rules apply unchanged)
 *   - any day typed OFF but the request is not OFF   -> refused (OFF days only come from an OFF request)
 *   - OFF request                                    -> the lists must be arrays of the same length with valid dates and sessions, then
 *                                                       cis_off_legacy_guard(): every day OFF, within balance / roster-end / cap.
 */
if (!function_exists('cis_off_legacy_check')) {
    function cis_off_legacy_check($st_id, $from_date, $kind, $dates, $types, $sessions)
    {
        $is_off = function ($v) { return is_scalar($v) && strtoupper(trim((string)$v)) === 'OFF'; };
        $off_request = $is_off($kind);
        $off_day = false;
        foreach ((is_array($types) ? $types : array($types)) as $t) if ($is_off($t)) { $off_day = true; break; }
        if (!$off_request && !$off_day) return '';
        if (!$off_request) return 'OFF days can only be applied for in an OFF request. Nothing was saved.';
        if (!is_array($types) || !is_array($dates) || !is_array($sessions) || !$types
            || count($types) !== count($dates) || count($types) !== count($sessions)) return 'OFF cannot be applied: the request details are incomplete. Nothing was saved.';
        $dates = array_values($dates); $types = array_values($types); $sessions = array_values($sessions);
        foreach ($dates as $i => $d) {
            if (!is_scalar($d) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', trim((string)$d), $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1]))
                return 'OFF cannot be applied: a requested date is not valid. Nothing was saved.';
            $s = $sessions[$i] ?? '';
            if (!is_scalar($s) || !in_array((string)$s, array('', 'fullday', 'forenoon', 'afternoon'), true))
                return 'OFF cannot be applied: a requested session is not valid. Nothing was saved.';
            if (!is_scalar($types[$i] ?? null)) return 'OFF cannot be applied: the request details are incomplete. Nothing was saved.';
        }
        return cis_off_legacy_guard($st_id, $from_date, array_values($dates), array_values($types), array_values($sessions));
    }
}

/* ------------------------------------------------------------------ approval pages */

if (!function_exists('cis_off_alert')) {
    function cis_off_alert($message, $staff_portal = false)
    {
        $m = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        if ($staff_portal) return '<div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="uil uil-exclamation-octagon me-2"></i><strong>Not saved.</strong> ' . $m . '</div>';
        return '<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Not saved.</strong> ' . $m . '</div>';
    }
}

/* OFF days the approver chose, counted exactly like the approval pages store them (post-leave: 0.5 per OFF half; leave: ref_day_i of an OFF row). */
if (!function_exists('cis_off_requested')) {
    function cis_off_requested($kind, $post)
    {
        $n = is_array($post['ref_id'] ?? null) ? count($post['ref_id']) : 0;
        $total = 0.0;
        for ($i = 0; $i < $n; $i++) {
            if ($kind === 'defaulter') {
                if (strtolower((string)($post['att_m_' . $i] ?? '')) === 'off') $total += 0.5;
                if (strtolower((string)($post['att_e_' . $i] ?? '')) === 'off') $total += 0.5;
            } elseif (strtolower((string)($post['att_m_' . $i] ?? '')) === 'off') {
                $total += (float)($post['ref_day_' . $i] ?? 0);
            }
        }
        return $total;
    }
}

/*
 * Checks an approve / reject POST BEFORE anything is written. Returns '' when it may proceed, else the message to show.
 * $kind: 'leave' (att_leave_request) or 'defaulter' (att_defaulter, Post-Leave / SMR).
 * Rules: a valid request id; a status of Pending / Approved / Rejected; the request exists and is not cancelled;
 * when it is saved as APPROVED or PENDING, the OFF days chosen must not exceed the OFF balance (balance as of the request's first date, the request's
 * own days excluded) - a pending OFF day already uses the balance (getAvailableLeave counts status<=1). A REJECTED save is not checked (it uses none).
 * Personal leave / OD / LOP / CL / EL choices are not checked here (unchanged).
 */
if (!function_exists('cis_off_approval_precheck')) {
    function cis_off_approval_precheck($kind, $post)
    {
        $db = $GLOBALS["__CIS_MYSQLI"];
        $table = ($kind === 'defaulter') ? 'att_defaulter' : 'att_leave_request';
        $label = ($kind === 'defaulter') ? 'post-leave' : 'leave';
        $rid = trim((string)($post['rid'] ?? ''));
        if ($rid === '' || !ctype_digit($rid) || (int)$rid < 1) return 'The ' . $label . ' request id is missing or invalid. Please reload the page and select the request again.';
        $status = (string)($post['att_status'] ?? '');
        if (!in_array($status, array('0', '1', '2'), true)) return 'Choose Pending, Approved or Rejected before confirming.';
        $rid = (int)$rid;
        $r = mysqli_query($db, "SELECT A.status, A.from_date, A.staff_id, B.att_category FROM $table AS A LEFT JOIN staff_profile_tb AS B ON B.id=A.staff_id WHERE A.id=$rid AND A.del=1");
        $row = $r ? mysqli_fetch_assoc($r) : null;
        if (!$row) return 'This ' . $label . ' request was not found (it may have been deleted). Please reload the page.';
        if ((string)$row['status'] === '3') return 'This ' . $label . ' request was cancelled by the staff member and can no longer be approved or rejected.';
        // a REJECTED request made active again must not overlap another active (pending/approved) request of the same staff member
        if ((string)$row['status'] === '2' && $status !== '2') {
            $more = ($kind === 'defaulter') ? 'att_defaulter_more' : 'att_leave_request_more';
            $pk = (int)$row['staff_id'];
            $clash = array();
            foreach (array('att_leave_request_more' => ($kind === 'leave') ? $rid : 0, 'att_defaulter_more' => ($kind === 'defaulter') ? $rid : 0) as $other => $self) {
                $r2 = mysqli_query($db, "SELECT DISTINCT b.req_date FROM $more a JOIN $other b ON b.staff_id=a.staff_id AND b.req_date=a.req_date AND b.del=1 AND b.status<=1 AND b.request_id<>$self"
                    . " AND (a.r_session='fullday' OR b.r_session='fullday' OR a.r_session=b.r_session) WHERE a.request_id=$rid AND a.del=1 AND a.staff_id='$pk' ORDER BY b.req_date");
                while ($r2 && ($x = mysqli_fetch_row($r2))) $clash[$x[0]] = date('d-m-Y', strtotime($x[0]));
            }
            if ($clash) return 'This ' . $label . ' request was rejected and another active request now covers ' . implode(', ', $clash) . '. Reject or cancel that request first.';
        }
        if ($status === '2') return '';
        $requested = cis_off_requested($kind, $post);
        if ($requested <= 0) return '';
        include_once(dirname(__FILE__) . '/staff_attendance.php');
        $as_of = date('Y-m-d', strtotime($row['from_date']));
        $al = getAvailableLeave($row['staff_id'], $as_of, getLPTime($row['att_category']), '', ($kind === 'defaulter') ? array('', $rid) : array($rid, ''));
        $avail = $al['a_off'];
        if ($avail === 'Unlimited' || $requested <= (float)$avail + 0.0001) return '';
        $m = 'Insufficient OFF balance: ' . cis_off_fmt($requested) . ' OFF day(s) were selected but only ' . cis_off_fmt($avail) . ' are available as of ' . date('d-m-Y', strtotime($as_of)) . '.';
        $next = cis_off_next_credit_date($row['staff_id'], $as_of);
        if ($next !== '') $m .= ' OFF earned in a holiday roster ending on ' . date('d-m-Y', strtotime($next)) . ' counts only for dates on or after that day.';
        return $m . ' Choose LOP (or another leave type) for the remaining days.';
    }
}
