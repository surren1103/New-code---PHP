<?PHP
/*
 * Shared Pre-Leave business logic. Used by BOTH the staff web handler (staff/leave_request_more.php) and the mobile API
 * (mobile_api/pre_leave_*.php), so the two can never disagree. No HTML and no output here.
 *
 * The leave rules (which of CL / EL / OD / OFF / LOP applies to each date) were moved here unchanged from the original
 * staff/leave_request_more.php (flag=1) and still rely on the policy/balance/calendar functions of staff_attendance.php.
 *
 * Key guarantees
 *   - cis_leave_plan() and cis_leave_classes() are READ ONLY (no INSERT/UPDATE/DELETE, no request numbers).
 *   - cis_leave_submit() never trusts per-date leave types from a caller: it recomputes the plan itself.
 *   - Every query is a prepared statement. Tables are MyISAM in production, so a named lock serialises submissions and a
 *     compensating clean-up removes anything a failed submission created.
 */
require_once __DIR__ . '/staff_attendance.php';
require_once __DIR__ . '/leave_lock_lib.php';       // Leave & Permission Lock (payroll-period lock)
require_once __DIR__ . '/leave_off_lib.php';        // OFF: reasons shown to the staff member and the approval-time balance check

const CIS_LEAVE_KINDS = array('Personal', 'OD', 'OFF');
const CIS_LEAVE_SESSIONS = array('fullday', 'forenoon', 'afternoon');
const CIS_LEAVE_REASON_MAX = 500;
const CIS_LEAVE_SUBMITS_PER_HOUR = 10;

/* ------------------------------------------------------------------ small helpers */

function cis_leave_q($db, $sql, $types = '', $params = array())
{
    $stmt = mysqli_prepare($db, $sql);
    if (!$stmt) throw new RuntimeException('prepare failed');
    if ($types !== '') mysqli_stmt_bind_param($stmt, $types, ...$params);
    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        throw new RuntimeException('execute failed');
    }
    $res = mysqli_stmt_get_result($stmt);
    $rows = array();
    while ($res && ($r = mysqli_fetch_assoc($res))) $rows[] = $r;
    mysqli_stmt_close($stmt);
    return $rows;
}

/** INSERT/UPDATE/DELETE with prepared parameters; returns the insert id (0 for non-inserts). Throws on failure. */
/* audit row for a submission refused by the Leave & Permission Lock / Payroll Close: log_operation Blocked, log_status Locked and the check's code,
   as the web pages' cis_plock_log_blocked() writes it. Best effort - the refusal stands even if the row cannot be written. */
function cis_leave_log_blocked($db, $page, $what, $code, $staff_pk, $ctx)
{
    try {
        cis_leave_x($db, 'INSERT INTO staff_log_tb(log_page, log_operation, log_status, log_description, log_timestamp, log_ipaddress, log_os, log_username, log_session) VALUES (?, "Blocked", "Locked", ?, ?, ?, ?, ?, ?)',
            'ssssssi', array($page, substr($what . ' : ' . $code, 0, 250), (string)$ctx['now'], substr((string)$ctx['ip'], 0, 15), substr((string)($ctx['agent'] ?? ''), 0, 500), (string)(int)$staff_pk, (int)($ctx['log_session'] ?? 0)));
    } catch (Throwable $e) {
    }
}

function cis_leave_x($db, $sql, $types = '', $params = array())
{
    $stmt = mysqli_prepare($db, $sql);
    if (!$stmt) throw new RuntimeException('prepare failed');
    if ($types !== '') mysqli_stmt_bind_param($stmt, $types, ...$params);
    $ok = mysqli_stmt_execute($stmt);
    $id = mysqli_stmt_insert_id($stmt);
    mysqli_stmt_close($stmt);
    if (!$ok) throw new RuntimeException('execute failed');
    return $id;
}

function cis_leave_parse_date($s, $fmt = 'Y-m-d')
{
    if (!is_string($s) || $s === '') return null;
    $d = DateTime::createFromFormat('!' . $fmt, $s);
    return ($d && $d->format($fmt) === $s) ? $d->format('Y-m-d') : null;
}

function cis_leave_add_days($ymd, $n)
{
    return date('Y-m-d', strtotime($ymd . ' ' . ($n >= 0 ? '+' : '') . $n . ' day'));
}

/* ------------------------------------------------------------------ web CSRF (state-changing web requests) */

function cis_leave_web_csrf_token()
{
    if (empty($_SESSION['cis_leave_csrf']) || !is_string($_SESSION['cis_leave_csrf'])) {
        $_SESSION['cis_leave_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['cis_leave_csrf'];
}

function cis_leave_web_csrf_ok($sent)
{
    $have = $_SESSION['cis_leave_csrf'] ?? '';
    return is_string($sent) && $sent !== '' && is_string($have) && $have !== '' && hash_equals($have, $sent);
}

/* ------------------------------------------------------------------ staff / policy / calendar */

/** The active staff member for a staff id (same lookup the web handler used three times). Null when not active. */
function cis_leave_staff($db, $staff_code)
{
    $rows = cis_leave_q($db, 'SELECT id, staff_id, staff_name, staff_initial, staff_title, staff_gender, job_category, att_category FROM staff_profile_tb WHERE del=1 AND staff_id=? AND (releaving_date>DATE(NOW()) OR releaving_date="0000-00-00") LIMIT 1', 's', array((string)$staff_code));
    return $rows ? $rows[0] : null;
}

function cis_leave_policy($staff)
{
    return getLPTime($staff['att_category']);
}

/** True when the staff member works on that date (the calendar/schedule rule the web date picker uses). */
function cis_leave_is_working($staff, $lp, $ymd)
{
    $a = getAttendanceTime($staff['id'], $staff['staff_id'], $ymd, $lp);
    return strtolower((string)$a[4]) === 'w';
}

/**
 * Date limits that the web page used to enforce only in the browser (leave_request.php).
 * Returns today, lr_start (first selectable day: tomorrow once the evening session has started), end (last selectable day),
 * end_from (last selectable first day of a multi-day request) and morning_hidden (forenoon unavailable for today).
 */
function cis_leave_bounds($staff, $lp, $ts = null)
{
    $ts = $ts ?: time();
    $today = date('Y-m-d', $ts);
    $att = getAttendanceTime($staff['id'], $staff['staff_id'], $today, $lp);
    $ctime = t_to_n(date('H:i:s', $ts));
    $lr_start = $today;
    if ($att[2] < $ctime) $lr_start = cis_leave_add_days($today, 1);
    $morning_hidden = ($today === $lr_start && $att[0] <= $ctime) ? 1 : 0;
    $days = (int)$lp['leave_apply'];
    return array('today' => $today, 'lr_start' => $lr_start, 'end' => cis_leave_add_days($lr_start, $days), 'end_from' => cis_leave_add_days($lr_start, $days - 1), 'morning_hidden' => $morning_hidden, 'leave_apply_days' => $days);
}

/**
 * Non-working dates inside the selectable window plus the first selectable working dates (the data the web date picker is
 * built from). This walks the whole window, so it is used for page/option building, not for per-request validation.
 */
function cis_leave_calendar($staff, $lp, $bounds, $ts = null)
{
    $ts = $ts ?: time();
    $today = date('Y-m-d', $ts);
    $holidays = array();
    $start_aday = '';
    $start_nday = '';
    for ($d = $bounds['lr_start']; $d <= $bounds['end']; $d = cis_leave_add_days($d, 1)) {
        if (!cis_leave_is_working($staff, $lp, $d)) {
            $holidays[] = $d;
        } elseif ($start_aday === '') {
            $start_aday = $d;
            if ($start_nday === '' && $d !== $today) $start_nday = $d;
        }
    }
    if ($start_aday === '') $start_aday = $bounds['lr_start'];
    if ($start_nday === '') $start_nday = cis_leave_add_days($today, 1);
    return array('holidays' => $holidays, 'start_aday' => $start_aday, 'start_nday' => $start_nday);
}

/* ------------------------------------------------------------------ input validation */

/**
 * Normalises the user's INTENT. $raw keys: kind, od_type, mode ('lessone'|'moreone'), from (Y-m-d), to (Y-m-d|''), session, reason.
 * Returns array('ok'=>bool, 'error'=>string|null, 'fields'=>array, 'norm'=>array). The caller converts its own date format first.
 */
function cis_leave_normalize($raw)
{
    $fields = array();
    $kind = (string)($raw['kind'] ?? '');
    if (!in_array($kind, CIS_LEAVE_KINDS, true)) $fields['kind'] = 'Choose the type of leave.';
    $mode = (string)($raw['mode'] ?? '');
    if ($mode !== 'lessone' && $mode !== 'moreone') $fields['mode'] = 'Choose one day or more than one day.';
    $from = $raw['from'] ?? null;
    if (!is_string($from) || cis_leave_parse_date($from) === null) $fields['from_date'] = 'Choose a valid date.';
    $to = (string)($raw['to'] ?? '');
    $session = (string)($raw['session'] ?? '');
    if ($mode === 'lessone') {
        if ($session === '') $session = 'fullday';
        if (!in_array($session, CIS_LEAVE_SESSIONS, true)) $fields['session'] = 'Choose full day, forenoon or afternoon.';
        $to = is_string($from) ? $from : '';
    } elseif ($mode === 'moreone') {
        $session = 'fullday';
        if (cis_leave_parse_date($to) === null) $fields['to_date'] = 'Choose a valid end date.';
        elseif (!isset($fields['from_date']) && $to < $from) $fields['to_date'] = 'The end date cannot be before the start date.';
    }
    $reason = $raw['reason'] ?? '';
    if (!is_string($reason)) {
        $fields['reason'] = 'The reason must be text.';
        $reason = '';
    } else {
        $reason = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $reason));
        if (mb_strlen($reason) > CIS_LEAVE_REASON_MAX) $fields['reason'] = 'The reason can have at most ' . CIS_LEAVE_REASON_MAX . ' characters.';
    }
    $od_type = trim((string)($raw['od_type'] ?? ''));
    if ($fields) return array('ok' => false, 'error' => reset($fields), 'fields' => $fields, 'norm' => array());
    return array('ok' => true, 'error' => null, 'fields' => array(), 'norm' => array('kind' => $kind, 'mode' => $mode, 'from' => $from, 'to' => $to, 'session' => $session, 'reason' => $reason, 'od_type' => $kind === 'OD' ? $od_type : ''));
}

/** The OD kinds the staff member's policy defines (empty list = none). */
function cis_leave_od_types($lp)
{
    $list = array();
    foreach (explode(',', (string)$lp['od_type']) as $t) {
        $t = trim($t);
        if ($t !== '') $list[] = $t;
    }
    return $list;
}

/**
 * Server-side form rules (F2): OD kind, the selectable date window, working days and the forenoon cut-off.
 * $check_od is false only for the legacy web preview, which has no OD-type field yet.
 */
function cis_leave_validate($staff, $lp, $norm, $check_od = true, $ts = null)
{
    $fields = array();
    if ($norm['kind'] === 'OD' && $check_od) {
        $types = cis_leave_od_types($lp);
        if ($types && !in_array($norm['od_type'], $types, true)) $fields['od_type'] = 'Choose what the OD is for.';
        if (!$types && $norm['od_type'] !== '') $fields['od_type'] = 'This OD type is not available.';
    }
    $b = cis_leave_bounds($staff, $lp, $ts);
    $from = $norm['from'];
    $to = $norm['to'];
    $fmt = function ($d) { return date('d-m-Y', strtotime($d)); };
    if ($norm['mode'] === 'lessone') {
        if ($from < $b['lr_start'] || $from > $b['end']) $fields['from_date'] = 'The date must be between ' . $fmt($b['lr_start']) . ' and ' . $fmt($b['end']) . '.';
        elseif (!cis_leave_is_working($staff, $lp, $from)) $fields['from_date'] = 'The selected date is not a working day.';
        elseif ($norm['session'] === 'forenoon' && $from === $b['today'] && $b['morning_hidden']) $fields['session'] = 'Forenoon is not available for today.';
    } else {
        $first = $b['lr_start'];
        if ($first <= $b['today']) $first = cis_leave_add_days($b['today'], 1); // a multi-day request cannot start today
        if ($from < $first || $from > $b['end_from']) $fields['from_date'] = 'The start date must be between ' . $fmt($first) . ' and ' . $fmt($b['end_from']) . '.';
        elseif (!cis_leave_is_working($staff, $lp, $from)) $fields['from_date'] = 'The start date is not a working day.';
        if ($to > $b['end']) $fields['to_date'] = 'The end date can be at most ' . $fmt($b['end']) . '.';
        elseif (!isset($fields['from_date']) && !cis_leave_is_working($staff, $lp, $to)) $fields['to_date'] = 'The end date is not a working day.';
    }
    if ($fields) return array('ok' => false, 'error' => reset($fields), 'fields' => $fields);
    return array('ok' => true, 'error' => null, 'fields' => array());
}

/**
 * One rule for preview AND submit (F3): returns null when there is no clash, otherwise the web's own message.
 * Pending (0) and approved (1) requests count. A half-day request may sit next to a request for the OTHER half of the same day.
 */
function cis_leave_find_conflict($db, $staff_pk, $norm)
{
    $pk = (string)(int)$staff_pk;
    if ($norm['mode'] === 'lessone') {
        $rows = cis_leave_q($db, 'SELECT req_date, r_session FROM att_leave_request_more WHERE del=1 AND req_date=? AND staff_id=? AND status<=1', 'ss', array($norm['from'], $pk));
        foreach ($rows as $r) {
            $req = (string)$r['r_session'];
            $session = $norm['session'];
            $compatible = ($session !== '' && $req === '') || ($session !== 'fullday' && $req !== 'fullday' && $req !== $session);
            if (!$compatible) return 'Leave request exist on ' . $norm['from'];
        }
        return null;
    }
    $rows = cis_leave_q($db, 'SELECT req_date FROM att_leave_request_more WHERE del=1 AND req_date>=? AND req_date<=? AND staff_id=? AND status<=1 ORDER BY req_date', 'sss', array($norm['from'], $norm['to'], $pk));
    if (!$rows) return null;
    $list = array();
    foreach ($rows as $r) $list[] = date('d-m', strtotime($r['req_date']));
    return 'Leave request exist on ' . implode(', ', $list) . '.';
}

/* ------------------------------------------------------------------ the plan (READ ONLY) */

/**
 * Decides, for every date of the request, which leave type applies. This is the original flag=1 calculation, unchanged.
 * Returns array('ok'=>bool, 'error'=>string|null, 'days'=>[[date, weekday, session, type]], 'taken'=>[...], 'available'=>[...],
 *               'total_available'=>number|string, 'kind'=>string). Never writes to the database.
 */
function cis_leave_plan($db, $staff, $lp, $norm, $ts = null)
{
    $ts = $ts ?: time();
    $st_id = $staff['id'];
    $staff_id = $staff['staff_id'];
    $leave_type = $norm['kind'];
    $lsession = $norm['session'];
    $fdate = $norm['from'];
    $tdate = $norm['to'];

    $leave_con = $lp['o'];
    $available_leave = getAvailableLeave($st_id, $fdate, $lp);

    $inc_cl_holiday = $leave_con['inc_leave_holiday'];
    $inc_od_holiday = $leave_con['inc_od_holiday'];
    $inc_el_holiday = $leave_con['inc_el_holiday'];
    $inc_off_holiday = $leave_con['inc_off_holiday'];
    $inc_leave_req_holiday = $leave_con['inc_lr_holiday'];
    $available_allow_leave = $leave_con['allow_leave'];
    $available_allow_off = $leave_con['allow_off'];
    $cl_apply_days = $leave_con['cl_apply_days'] + 0;
    $el_apply_days = $leave_con['el_apply_days'] + 0;
    $od_apply_days = $leave_con['od_apply_days'] + 0;

    $available_cl = $available_leave['a_cl'];
    $available_el = $available_leave['a_el'];
    $available_od = $available_leave['a_od'];
    $available_off = $available_leave['a_off'];
    $m_total_cl = $available_leave['m_cl'];
    $available_cl1 = $available_cl;
    if ($available_cl != 'Unlimited' && $lp['max_leave'] > 0) {
        $available_cl1 = $lp['max_leave'] - $m_total_cl;
        if ($available_cl < $available_cl1) $available_cl1 = $available_cl;
    }
    $available_cl = $available_cl1;

    $p_total_leave = 0;
    $o_total_leave = 0;
    $off_total_leave = 0;
    if ($available_cl1 != 'Unlimited') $p_total_leave += $available_cl1;
    if ($available_el != 'Unlimited') $p_total_leave += $available_el;
    if ($available_od != 'Unlimited') $o_total_leave += $available_od;
    if ($available_off != 'Unlimited') $off_total_leave += $available_off;
    if ($leave_type == 'OD') $total_leave = $o_total_leave;
    elseif ($leave_type == 'OFF') $total_leave = $off_total_leave;
    else $total_leave = $p_total_leave;

    // dates of the request and the working/holiday state of each
    $att_day_array = array();
    $attendance_status = array();
    $c_datediff = floor((strtotime($fdate) - strtotime(date('Y-m-d', $ts))) / 86400) + 0;
    for ($d = $fdate; $d <= $tdate; $d = cis_leave_add_days($d, 1)) {
        $att_day_array[] = $d;
        $attendance_status[$d] = getAttendanceTime($st_id, $staff_id, $d, $lp);
    }

    // EL needs a long enough run of eligible days
    $el_allowed_date = array();
    $el_allow_flag = 0;
    if ($leave_type == 'Personal') {
        if (sizeof($att_day_array) >= $lp['min_el'] && ($available_el >= $lp['min_el'] || $available_el === 'Unlimited')) {
            for ($d = 0; $d < sizeof($att_day_array); $d++) {
                $att_dt = $att_day_array[$d];
                $curr_att_status = strtolower($attendance_status[$att_dt][4]);
                if ($curr_att_status == 'w' || $inc_leave_req_holiday == 1) $el_allowed_date[] = $att_dt;
            }
            if (sizeof($el_allowed_date) >= $lp['min_el']) $el_allow_flag = 1;
            if (sizeof($el_allowed_date) == 3 && strtolower(date('l', strtotime($el_allowed_date[0]))) == 'saturday') $el_allow_flag = 0;
        }
    }

    $leave_lmt = ($lsession != 'fullday') ? 0.5 : 1;
    $taken_leave = array('LOP' => 0, 'OD' => 0, 'CL' => 0, 'EL' => 0, 'OFF' => 0);
    $off_why = array('balance' => 0, 'holiday' => 0, 'cap' => 0);   // why a requested OFF day could not get OFF (shown to the staff member)
    $off_ok = array();
    $off_refused = array();
    $days = array();
    foreach ($att_day_array as $att_dt) {
        $allow_leave = 0;
        $leave_fill = 'LOP';
        $cur_att_status = strtolower($attendance_status[$att_dt][4]);
        if ($inc_leave_req_holiday == 1 || $cur_att_status == 'w') {
            if ($leave_type == 'OD') {
                if (($available_od >= $leave_lmt || $available_od === 'Unlimited') && ($inc_od_holiday == 1 || $cur_att_status == 'w') && ($c_datediff >= $od_apply_days)) {
                    $leave_fill = 'OD';
                    if ($available_od != 'Unlimited') $available_od -= $leave_lmt;
                }
                $allow_leave = 1;
            } elseif ($leave_type == 'OFF') {
                if (($available_off >= $leave_lmt || $available_off === 'Unlimited') && ($inc_off_holiday == 1 || $cur_att_status == 'w') && $taken_leave['OFF'] < $available_allow_off) {
                    $leave_fill = 'OFF';
                    if ($available_off != 'Unlimited') $available_off -= $leave_lmt;
                    $off_ok[] = $att_dt;
                } else {
                    if (!($available_off >= $leave_lmt || $available_off === 'Unlimited')) $off_refused[$att_dt] = 'balance';
                    elseif (!($inc_off_holiday == 1 || $cur_att_status == 'w')) $off_refused[$att_dt] = 'holiday';
                    else $off_refused[$att_dt] = 'cap';
                    $off_why[$off_refused[$att_dt]]++;
                }
                $allow_leave = 1;
            } else {
                if (($available_el >= $leave_lmt || $available_el === 'Unlimited') && $taken_leave['EL'] < $lp['max_el'] &&
                    $el_allow_flag == 1 && $taken_leave['CL'] == 0 &&
                    ($inc_el_holiday == 1 || $cur_att_status == 'w') && $c_datediff >= $el_apply_days) {
                    $leave_fill = 'EL';
                    if ($available_el != 'Unlimited') $available_el -= $leave_lmt;
                    $allow_leave = 1;
                } elseif (($available_cl1 >= $leave_lmt || $available_cl1 === 'Unlimited') && strtolower(date('l', strtotime($att_dt))) != 'monday' && $taken_leave['EL'] == 0 && ($inc_cl_holiday == 1 || $cur_att_status == 'w') && $taken_leave['CL'] < $available_allow_leave && $c_datediff >= $cl_apply_days) {
                    $leave_fill = 'CL';
                    if ($available_cl1 != 'Unlimited') $available_cl1 -= $leave_lmt;
                    $allow_leave = 1;
                } elseif ($cur_att_status == 'w' || $inc_leave_req_holiday == 1) {
                    $allow_leave = 1;
                }
            }
        }
        if ($allow_leave == 1) {
            $taken_leave[$leave_fill] += $leave_lmt;
            $days[] = array('date' => $att_dt, 'weekday' => date('l', strtotime($att_dt)), 'session' => $lsession, 'type' => $leave_fill);
        }
    }

    $out = array(
        'ok' => sizeof($days) > 0,
        'error' => sizeof($days) > 0 ? null : 'Wrong!!Please Try Again',
        'kind' => $leave_type,
        'days' => $days,
        'taken' => $taken_leave,
        'available' => array('OD' => $available_leave['a_od'], 'OFF' => $available_leave['a_off'], 'CL' => $available_cl, 'EL' => $available_leave['a_el']),
        'total_available' => $total_leave,
        // OFF requested but some or all days cannot get OFF: the exact reason. Such a request is refused at submit (never saved with OFF days
        // turned into LOP); the preview still lists the days with the type they would get.
        'notice' => ($leave_type == 'OFF' && sizeof($days) > 0 && ($taken_leave['OFF'] <= 0 || $off_refused)) ? cis_off_notice($st_id, $fdate, $available_leave['a_off'], $off_why, true, $off_ok, $off_refused, $available_allow_off) : '',
    );
    $out['fingerprint'] = hash('sha256', json_encode(array($norm['kind'], $norm['mode'], $norm['from'], $norm['to'], $norm['session'], $days)));
    return $out;
}

/**
 * Classes of the staff member that fall on a leave date (READ ONLY; the task rows are written by cis_leave_submit only).
 * Returns a list of array(subject, detail, from, to, course_id, current_year, subject_id, period, from_raw, to_raw).
 */
function cis_leave_classes($db, $staff_pk, $date, $session)
{
    $pk = (string)(int)$staff_pk;
    $day = strtolower(date('l', strtotime($date)));
    $sql = 'SELECT DISTINCT(A.subject_id), A.course_id, A.academic_year, A.current_year, A.academic_type, A.t_day, A.period, B.subject_id, B.subject_category, B.subject_name, C.course_name, C.degree_short_name, C.department_short_name, D.from_time, D.to_time
        FROM timetable_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.subject_id=B.id INNER JOIN basic_setup_course_tb AS C ON A.course_id=C.id
        INNER JOIN period_set_up AS D ON A.current_year=D.academic_year AND A.academic_type=D.academic_type AND A.period=D.period_no AND C.course_name=D.course_name
        WHERE A.del=1 AND B.del=1 AND C.del=1 AND D.del=1 AND A.from_date!="0000-00-00" AND A.from_date<=? AND (A.to_date>=? OR A.to_date="0000-00-00") AND A.t_day=?
        AND (A.staff_id=? OR A.staff_id LIKE ? OR A.staff_id LIKE ? OR A.staff_id LIKE ?)
        AND (D.p_days=? OR D.p_days LIKE ? OR D.p_days LIKE ? OR D.p_days LIKE ?)';
    $types = 'sssssssssss';
    $params = array($date, $date, $day, $pk, $pk . ',%', '%,' . $pk, '%,' . $pk . ',%', $day, $day . ',%', '%,' . $day, '%,' . $day . ',%');
    if ($session != 'fullday') {
        $sql .= ' AND D.session=?';
        $types .= 's';
        $params[] = $session;
    }
    $sql .= ' ORDER BY A.period+0 ASC';
    $cats = array();
    foreach (cis_leave_q($db, 'SELECT id, category_name FROM subject_master WHERE del=1 AND category="Timetable" ORDER BY category_order ASC') as $r) {
        $cats[(int)$r['id']] = ' (' . substr(stripslashes($r['category_name']), 0, 2) . ')';
    }
    $years = array('', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X');
    $ugyears = array('', 'I', 'II', 'III', 'IV', 'Int.', 'VI', 'VII', 'VIII', 'IX', 'X');
    $out = array();
    foreach (cis_leave_q($db, $sql, $types, $params) as $r) {
        $dept = trim((string)$r['department_short_name']);
        $detail_years = strtolower((string)$r['course_name']) == 'u.g' ? $ugyears : $years;
        $fmt = function ($t) {
            if ($t === '00:00:00' || !$t) return '';
            return date('h:i a', strtotime(date('Y-m-d') . ' ' . $t));
        };
        $out[] = array(
            'subject' => stripslashes((string)$r['subject_name']) . ($cats[(int)$r['subject_category']] ?? ''),
            'detail' => trim(($detail_years[(int)$r['current_year']] ?? '') . ' ' . $r['degree_short_name'] . ($dept !== '' ? ' - ' . $dept : '')),
            'from' => $fmt($r['from_time']), 'to' => $fmt($r['to_time']),
            'course_id' => $r['course_id'], 'current_year' => $r['current_year'], 'subject_id' => $r['subject_id'], 'period' => $r['period'],
            'from_raw' => $r['from_time'], 'to_raw' => $r['to_time'],
        );
    }
    return $out;
}

/* ------------------------------------------------------------------ submission (the only writer) */

/** More than CIS_LEAVE_SUBMITS_PER_HOUR successful submissions in an hour for one staff member. */
function cis_leave_rate_limited($db, $staff_pk, $now)
{
    $r = cis_leave_q($db, 'SELECT COUNT(*) AS c FROM staff_log_tb WHERE log_page="leave_request" AND log_operation="Add" AND log_status="Successful" AND log_username=? AND log_timestamp>=?', 'ss', array((string)(int)$staff_pk, date('Y-m-d H:i:s', strtotime($now . ' -1 hour'))));
    return (int)$r[0]['c'] >= CIS_LEAVE_SUBMITS_PER_HOUR;
}

/**
 * Creates the leave request. The caller supplies INTENT only ($norm from cis_leave_normalize); the plan is recomputed here.
 * $ctx: ip, user (audit name), now (Y-m-d H:i:s), log_session (int), ts (unix time, optional).
 * $expect_fingerprint (optional): the plan fingerprint the user confirmed; a different recomputed plan fails with 'plan_changed'.
 * Returns array('ok'=>true, ...) or array('ok'=>false, 'code'=>..., 'message'=>..., 'fields'=>...).
 * Codes: validation, conflict, no_days, plan_changed, rate_limited, busy, db_error.
 */
function cis_leave_submit($db, $staff, $lp, $norm, $ctx, $expect_fingerprint = null)
{
    $ts = $ctx['ts'] ?? time();
    $now = $ctx['now'];
    $ip = substr((string)$ctx['ip'], 0, 15);
    $user = substr((string)$ctx['user'], 0, 70);
    $got = false;
    $new_id = 0;
    try {
        $lock = cis_leave_q($db, 'SELECT GET_LOCK("cis_leave_request", 10) AS l');
        $got = ((int)$lock[0]['l'] === 1);
        if (!$got) return array('ok' => false, 'code' => 'busy', 'message' => 'The system is busy. Please try again in a moment.');

        $v = cis_leave_validate($staff, $lp, $norm, true, $ts);
        if (!$v['ok']) return array('ok' => false, 'code' => 'validation', 'message' => $v['error'], 'fields' => $v['fields']);
        // Leave & Permission Lock and Payroll Close: a request touching a locked or a CLOSED payroll period is refused; so is one whose lock status / period cannot be verified
        $lk = cis_plock_check($db, array((int)$staff['id']), array(array($norm['from'], $norm['to'])), false, true);
        if (!$lk['ok']) {
            cis_leave_log_blocked($db, 'leave_request', 'new leave request ' . $norm['from'] . '..' . $norm['to'], $lk['code'], $staff['id'], $ctx);
            return array('ok' => false, 'code' => $lk['code'], 'message' => $lk['message']);
        }
        $conflict = cis_leave_find_conflict($db, $staff['id'], $norm);
        if ($conflict !== null) return array('ok' => false, 'code' => 'conflict', 'message' => $conflict);
        if (cis_leave_rate_limited($db, $staff['id'], $now)) return array('ok' => false, 'code' => 'rate_limited', 'message' => 'Too many leave requests in the last hour. Please try again later.');
        $plan = cis_leave_plan($db, $staff, $lp, $norm, $ts);
        if (!$plan['ok']) return array('ok' => false, 'code' => 'no_days', 'message' => $plan['error']);
        if (($plan['notice'] ?? '') !== '') return array('ok' => false, 'code' => 'no_off', 'message' => $plan['notice']);   // OFF asked for, none allotted: say why instead of saving an all-LOP "OFF" request
        if ($expect_fingerprint !== null && !hash_equals((string)$expect_fingerprint, $plan['fingerprint'])) {
            return array('ok' => false, 'code' => 'plan_changed', 'message' => 'The leave calculation changed since you reviewed it. Please review it again.');
        }

        // request number: highest existing number + 1 (empty table -> 1); reference keeps the original format (id of that row + 1)
        $max = cis_leave_q($db, 'SELECT id, request_id FROM att_leave_request ORDER BY request_id+0 DESC, id DESC LIMIT 1');
        $request_no = $max ? ((int)$max[0]['request_id'] + 1) : 1;
        $reference = $max ? (string)((int)$max[0]['id'] + 1) : '1';
        $leave_types = $norm['kind'] === 'OD' ? 'OD : ' . $norm['od_type'] : $norm['kind'];
        $pk = (string)(int)$staff['id'];

        $new_id = cis_leave_x($db, 'INSERT INTO att_leave_request(request_id, staff_id, staff_img, leave_for, from_date, to_date, l_session, leave_type, status, reason_for, comments, req_comments, req_reference, created_dt, created_ip, created_by, updated_ip, updated_by) VALUES (?, ?, "", ?, ?, ?, "", ?, 0, ?, "", "", ?, ?, ?, ?, "", "")',
            'isssssssss' . 's', array($request_no, $pk, $norm['mode'], $norm['from'], $norm['to'], $leave_types, $norm['reason'], $reference, $now, $ip, $user));
        if ($new_id <= 0) throw new RuntimeException('no insert id');

        $classes_total = 0;
        $by_date = array();
        $totals = array('total' => 0);
        foreach ($plan['days'] as $day) {
            $inc = $day['session'] != 'fullday' ? 0.5 : 1;
            $cl = $el = $od = $lop = $off = 0;
            switch ($day['type']) {
                case 'CL': $cl = $inc; break;
                case 'EL': $el = $inc; break;
                case 'OD': $od = $inc; break;
                case 'LOP': $lop = $inc; break;
                case 'OFF': $off = $inc; break;
            }
            $totals[$day['type']] = ($totals[$day['type']] ?? 0) + $inc;
            $totals['total'] += $inc;
            cis_leave_x($db, 'INSERT INTO att_leave_request_more(request_id, staff_id, req_date, r_session, r_att, m_att, cl_days, el_days, od_days, lop_days, off_days, status, created_dt, created_ip, created_by, updated_ip, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, "", "")',
                'isssssssssssss', array($new_id, $pk, $day['date'], $day['session'], $day['type'], $day['type'], (string)$cl, (string)$el, (string)$od, (string)$lop, (string)$off, $now, $ip, $user));
            $classes = cis_leave_classes($db, $staff['id'], $day['date'], $day['session']);
            foreach ($classes as $c) {
                cis_leave_x($db, 'INSERT INTO att_leave_task(req_type, req_id, req_date, staff_id, class_name, current_year, subject_id, period, from_time, to_time, allocated_to, comments, from_admin, created_dt, created_ip, created_by, updated_ip, updated_by) VALUES ("leave", ?, ?, ?, ?, ?, ?, ?, ?, ?, "", "", 0, ?, ?, ?, "", "")',
                    'ssssssssssss', array((string)$new_id, $day['date'], $pk, (string)$c['course_id'], (string)$c['current_year'], (string)$c['subject_id'], (string)$c['period'], (string)$c['from_raw'], (string)$c['to_raw'], $now, $ip, $user));
                $classes_total++;
            }
            $by_date[$day['date']] = $classes;
        }
        // audit row (same table/columns the staff web portal logs to)
        cis_leave_x($db, 'INSERT INTO staff_log_tb(log_page, log_operation, log_status, log_description, log_timestamp, log_ipaddress, log_os, log_username, log_session) VALUES ("leave_request", "Add", "Successful", ?, ?, ?, ?, ?, ?)',
            'sssssi', array('LR' . $request_no, $now, $ip, substr((string)($ctx['agent'] ?? ''), 0, 500), $pk, (int)($ctx['log_session'] ?? 0)));
        return array('ok' => true, 'request_pk' => $new_id, 'request_id' => $request_no, 'receipt_id' => 'LR' . $request_no, 'reference' => $reference,
            'plan' => $plan, 'totals' => $totals, 'classes_by_date' => $by_date, 'classes_total' => $classes_total);
    } catch (Throwable $e) {
        // MyISAM cannot roll back: remove exactly what this call created
        if ($new_id > 0) {
            try {
                cis_leave_x($db, 'DELETE FROM att_leave_task WHERE req_type="leave" AND req_id=?', 's', array((string)$new_id));
                cis_leave_x($db, 'DELETE FROM att_leave_request_more WHERE request_id=?', 'i', array($new_id));
                cis_leave_x($db, 'DELETE FROM att_leave_request WHERE id=?', 'i', array($new_id));
            } catch (Throwable $e2) {
                error_log('cis_leave_submit cleanup failed for request row ' . $new_id);
            }
        }
        error_log('cis_leave_submit: ' . get_class($e) . ': ' . $e->getMessage());
        return array('ok' => false, 'code' => 'db_error', 'message' => 'Could not save the leave request. Please try again.');
    } finally {
        if ($got) {
            try { cis_leave_q($db, 'SELECT RELEASE_LOCK("cis_leave_request") AS r'); } catch (Throwable $e3) { }
        }
    }
}

/** Read-only data for re-printing an existing request (flag=3): the request, its days and the stored class rows. */
function cis_leave_load_request($db, $staff_pk, $request_pk)
{
    $pk = (string)(int)$staff_pk;
    $req = cis_leave_q($db, 'SELECT * FROM att_leave_request WHERE del=1 AND staff_id=? AND id=? LIMIT 1', 'si', array($pk, (int)$request_pk));
    if (!$req) return null;
    $days = cis_leave_q($db, 'SELECT * FROM att_leave_request_more WHERE del=1 AND staff_id=? AND request_id=? ORDER BY req_date ASC', 'si', array($pk, (int)$request_pk));
    return array('request' => $req[0], 'days' => $days);
}
