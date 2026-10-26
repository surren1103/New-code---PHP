<?PHP
/*
 * OFF (compensatory off) rules shared by the leave / post-leave request plans and the four approval pages.
 *
 * What an OFF day is, in this application (read from staff_attendance.php, getAvailableLeave):
 *   - OFF is EARNED by a holiday-roster entry (staff_hroster, off_cal=1; total_working = days worked) and is credited ONLY once that roster
 *     period has ended: the credit counts when staff_hroster.to_date <= the "as of" date (the first date of the request).
 *   - OFF is USED by att_leave_request_more / att_defaulter_more rows whose off_days > 0 (pending and approved rows both count).
 * Nothing in this file changes how a balance is calculated; it only (a) explains in words why a requested OFF day was not given and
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

/* Why an OFF request got no OFF day (plan level). $why = array('balance'=>n, 'holiday'=>n, 'cap'=>n) counted per date. */
if (!function_exists('cis_off_notice')) {
    function cis_off_notice($st_id, $as_of, $available, $why, $pre_leave)
    {
        $reasons = array();
        if (!empty($why['balance'])) {
            $m = 'OFF balance is ' . cis_off_fmt($available) . ' as of ' . date('d-m-Y', strtotime($as_of));
            $next = cis_off_next_credit_date($st_id, $as_of);
            if ($next !== '') $m .= '; OFF earned in a holiday roster ending on ' . date('d-m-Y', strtotime($next)) . ' can be used only for dates on or after that day';
            $reasons[] = $m;
        }
        if (!empty($why['holiday'])) $reasons[] = 'OFF cannot be applied for a holiday under your attendance policy';
        if (!empty($why['cap'])) $reasons[] = 'your attendance policy does not allow more OFF days in one request';
        if (!$reasons) $reasons[] = 'no OFF day could be allotted for the selected date(s)';
        return 'OFF cannot be applied: ' . implode('; ', $reasons) . '.';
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
 * when it is APPROVED, the OFF days chosen must not exceed the OFF balance (balance as of the request's first date, the request's own days excluded).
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
        if ($status !== '1') return '';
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
