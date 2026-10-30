<?PHP
/*
 * Shared Post-Leave ("defaulter") business logic. Used by the staff web handler (staff/defaulter_request_more.php, submit) and by
 * the mobile API (mobile_api/post_leave_*.php), so the two can never disagree. No HTML and no output here.
 *
 * Post-Leave = a staff member regularises PAST days they were absent / late / on permission. The rules were moved here unchanged
 * from staff/defaulter_request.php (the entry list) and staff/defaulter_request_more.php (flag 1 = calculation, flag 2 = submit).
 * They are NOT the Pre-Leave rules (staff_leave_lib.php): the date window is reversed (days since the entry ended), the caps use a
 * different comparison, OFF has no Monday rule. Only the safe plumbing (prepared statements, staff lookup, class lookup) is shared.
 *
 * Two attendance engines are intentionally kept, exactly as the web uses them:
 *   - the ENTRY LIST scans days with getAttendance() (biometric/manual attendance, per session, with defaulter_apply),
 *   - the PLAN uses getAttendanceTime() for the working-day calendar and getAttendance() only for the Late/Permission session text.
 *
 * Guarantees
 *   - cis_pl_entries(), cis_pl_plan(), cis_pl_find_conflict(), cis_pl_validate() are READ ONLY.
 *   - cis_pl_submit() never trusts anything from the caller except the INTENT (entry_id, leave_apply, kind, od_type, reason):
 *     it rebuilds the eligible entry list, re-runs every rule and recomputes the per-day plan itself.
 *   - Every query is a prepared statement. Tables are MyISAM (no transactions): a named lock serialises submissions and a
 *     compensating clean-up removes exactly the rows a failed submission created.
 *   - $deps (optional, tests only) replaces the attendance/leave-balance/class engines; $ts replaces "now".
 */
require_once __DIR__ . '/staff_leave_lib.php';
require_once __DIR__ . '/leave_lock_lib.php';       // Leave & Permission Lock (payroll-period lock)
require_once __DIR__ . '/leave_off_lib.php';        // OFF: reasons shown to the staff member

const CIS_PL_LOCK = 'cis_post_leave_request';
const CIS_PL_APPLY = array('Unauthorized', 'Others');
const CIS_PL_KINDS = array('Personal', 'OD', 'OFF');
const CIS_PL_TYPES = array('a', 'la', 'pe');                       // the entry types the submit path supports
const CIS_PL_TYPE_LABELS = array('a' => 'Absent', 'la' => 'Late', 'pe' => 'Permission');
const CIS_PL_REASON_MAX = 500;
const CIS_PL_SUBMITS_PER_HOUR = 10;
const CIS_PL_LABELS = array('CL' => 'Casual leave', 'EL' => 'Earned leave', 'OD' => 'On duty', 'OFF' => 'Off', 'LOP' => 'Loss of pay', 'la' => 'Late', 'pe' => 'Permission');

/* ------------------------------------------------------------------ small helpers */

/** The engine a caller may replace in tests; production always gets the real function. */
function cis_pl_dep($deps, $name)
{
    if (isset($deps[$name]) && is_callable($deps[$name])) return $deps[$name];
    switch ($name) {
        case 'attendance': return 'getAttendance';
        case 'attendance_time': return 'getAttendanceTime';
        case 'available': return 'getAvailableLeave';
        case 'classes': return 'cis_leave_classes';
        case 'policy': return 'cis_leave_policy';
    }
    throw new InvalidArgumentException('unknown dependency ' . $name);
}

/** Opaque id of one entry (a state of the server-built list). It is re-derived from the list on every call, never trusted. */
function cis_pl_entry_id($staff_pk, $e)
{
    return substr(hash('sha256', 'pl1|' . (int)$staff_pk . '|' . $e['from_date'] . '|' . $e['from_session'] . '|' . $e['to_date'] . '|' . $e['to_session'] . '|' . $e['type']), 0, 32);
}

/** 'lessone' (same date) or 'moreone', exactly as the web page's hidden leave_day field. */
function cis_pl_mode($e)
{
    return $e['from_date'] === $e['to_date'] ? 'lessone' : 'moreone';
}

/** Entry sessions (FN/AN) -> the request sessions the web handler derives (fullday / forenoon / afternoon). */
function cis_pl_sessions($mode, $fs, $tsess)
{
    $from = 'fullday';
    $to = 'fullday';
    if ($mode === 'lessone') {
        if ($fs === $tsess && $fs !== '') $from = ($fs === 'AN') ? 'afternoon' : (($fs === 'FN') ? 'forenoon' : 'fullday');
    } else {
        if ($fs === 'AN') $from = 'afternoon';
        if ($tsess === 'FN') $to = 'forenoon';
    }
    return array($from, $to);
}

function cis_pl_clean_reason($reason)
{
    return trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', (string)$reason));
}

/* ------------------------------------------------------------------ the entry list (READ ONLY) */

/**
 * The list of absences / late arrivals / permissions the staff member may regularise: staff/defaulter_request.php, unchanged.
 * Returns a list of array(entry_id, from_date, from_session, to_date, to_session, type, state, request_pk) in the web's order.
 * state: 'open' (can be requested) or 'waiting' (a pending request already exists; request_pk is its id). Approved entries are
 * hidden, rejected/cancelled ones are open again - as on the web.
 * Known behaviour kept on purpose: the run still in progress at the end of the scan is never listed.
 */
function cis_pl_entries($db, $staff, $lp, $ts = null, $deps = array())
{
    $ts = $ts ?: time();
    $att = cis_pl_dep($deps, 'attendance');
    $pk = (string)(int)$staff['id'];
    $today = date('Y-m-d', $ts);
    $apply = $lp['defaulter_apply'] + 0;
    $req_month = date('Y-m-d', strtotime('-' . $apply . ' day', $ts));
    if (strtotime($req_month) < strtotime('2016-08-17')) $req_month = '2016-08-17';
    $j = cis_leave_q($db, 'SELECT joined_date FROM staff_profile_tb WHERE id=? LIMIT 1', 'i', array((int)$staff['id']));
    $joined = $j ? (string)$j[0]['joined_date'] : '';
    if ($joined !== '' && $joined !== '0000-00-00' && strtotime($req_month) < strtotime($joined)) $req_month = $joined;

    // leave requests (pending/approved) and permission requests of the scanned range, read once instead of per day
    $leave = array();
    foreach (cis_leave_q($db, 'SELECT req_date, r_session FROM att_leave_request_more WHERE del=1 AND staff_id=? AND status<=1 AND req_date>=? AND req_date<=?', 'sss', array($pk, $req_month, $today)) as $r) {
        if ($r['r_session'] === 'fullday' || $r['r_session'] === 'forenoon') $leave[$r['req_date']]['m'] = 1;
        if ($r['r_session'] === 'fullday' || $r['r_session'] === 'afternoon') $leave[$r['req_date']]['e'] = 1;
    }
    $perm = array();
    foreach (cis_leave_q($db, 'SELECT from_date, to_date FROM att_permission_request WHERE del=1 AND staff_id=? AND status<=1 AND DATE(from_date)>=? AND DATE(from_date)<=? AND DATE(from_date)=DATE(to_date)', 'sss', array($pk, $req_month, $today)) as $r) {
        $perm[date('Y-m-d', strtotime($r['from_date']))][] = $r;
    }

    $previous = '';
    $run = array();
    $runs = array();
    $working = array();
    for ($d = $req_month; $d <= $today; $d = cis_leave_add_days($d, 1)) {
        $a = $att($staff['id'], $staff['staff_id'], $d, $lp);
        $a['m'] = $a['m'] ?? '';
        $a['e'] = $a['e'] ?? '';
        $pflag = array();
        if (!empty($leave[$d]['m'])) {
            $pflag['m'] = 1;
            $a['m'] = 'le';
        }
        if (!empty($leave[$d]['e'])) {
            $pflag['e'] = 1;
            $a['e'] = 'le';
        }
        $dft = $a['time'][1] ?? '';
        $dtt = $a['time'][2] ?? '';
        if ($dft && $dtt) {
            $from_n = t_to_n($dft);
            $to_n = t_to_n($dtt);
            $pst = array();
            foreach ($perm[$d] ?? array() as $pr) {
                $lf = t_to_n(date('H:i:s', strtotime($pr['from_date'])));
                $lt = t_to_n(date('H:i:s', strtotime($pr['to_date'])));
                if ($from_n > 0 && $to_n > 0 && $from_n >= $lf && $to_n <= $lt) {
                    $pst['m'] = 'p';
                    $pst['e'] = 'p';
                } elseif ($from_n > 0 && $from_n >= $lf && $from_n <= $lt) {
                    $pst['m'] = 'p';
                } elseif ($to_n > 0 && $to_n >= $lf && $to_n <= $lt) {
                    $pst['e'] = 'p';
                }
            }
            if (($pflag['m'] ?? 0) != 1 && !empty($pst['m'])) $a['m'] = 'p';
            if (($pflag['e'] ?? 0) != 1 && !empty($pst['e'])) $a['e'] = 'p';
        }
        if (strtolower((string)($a['s'] ?? '')) != 'h') {
            if ($d !== $today) $working[] = strtotime($d);
            if (strtolower((string)$a['m']) == $previous) {
                $run['to'] = array('date' => $d, 'session' => 'FN');
            } else {
                $runs[] = $run;
                $previous = strtolower((string)$a['m']);
                $run = array('from' => array('date' => $d, 'session' => 'FN'), 'type' => $previous, 'to' => array('date' => $d, 'session' => 'FN'));
            }
            if (strtolower((string)$a['e']) == $previous) {
                $run['to'] = array('date' => $d, 'session' => 'AN');
            } else {
                $runs[] = $run;
                $previous = strtolower((string)$a['e']);
                $run = array('from' => array('date' => $d, 'session' => 'AN'), 'type' => $previous, 'to' => array('date' => $d, 'session' => 'AN'));
            }
        }
    }
    $last_working_day = date('Y-m-d', strtotime('-' . ($lp['defaulter_apply']) . ' day', $ts));
    if ($working) {
        rsort($working);
        $idx = (int)$lp['defaulter_apply'] - 1;
        if ($idx >= 0 && !empty($working[$idx])) $last_working_day = date('Y-m-d', $working[$idx]);
    }

    $out = array();
    foreach ($runs as $r) {
        if (count($r) <= 1) continue;
        if (strtotime($r['to']['date']) < strtotime($last_working_day)) continue;
        if (!($r['type'] && $r['type'] != 'p' && $r['type'] != 'le')) continue;
        $dup = cis_leave_q($db, 'SELECT id, status FROM att_defaulter WHERE del=1 AND staff_id=? AND from_date=? AND to_date=? AND f_session=? AND leave_type=? AND status<=1 ORDER BY id ASC LIMIT 1', 'sssss',
            array($pk, $r['from']['date'], $r['to']['date'], $r['from']['session'], $r['type']));
        $e = array('from_date' => $r['from']['date'], 'from_session' => $r['from']['session'], 'to_date' => $r['to']['date'], 'to_session' => $r['to']['session'], 'type' => $r['type']);
        $e['entry_id'] = cis_pl_entry_id($staff['id'], $e);
        if (!$dup) {
            $e['state'] = 'open';
            $e['request_pk'] = null;
        } elseif ((int)$dup[0]['status'] === 0) {
            $e['state'] = 'waiting';
            $e['request_pk'] = (int)$dup[0]['id'];
        } else {
            continue;          // approved: the web hides it
        }
        $out[] = $e;
    }
    return $out;
}

/** One entry (any state) by its opaque id, or null. */
function cis_pl_find_entry($entries, $entry_id)
{
    if (!is_string($entry_id) || !preg_match('/^[0-9a-f]{32}$/', $entry_id)) return null;
    foreach ($entries as $e) if (hash_equals($e['entry_id'], $entry_id)) return $e;
    return null;
}

/* ------------------------------------------------------------------ intent validation (READ ONLY) */

/** The OD kinds the policy offers. Post-Leave submit requires one of them when the kind is OD (the web does too). */
function cis_pl_od_types($lp)
{
    return cis_leave_od_types($lp);
}

/**
 * Validates the user's INTENT for an entry. $raw keys: leave_apply, kind, od_type, reason.
 * $strict (mobile): kind/od_type are rejected for Late/Permission entries and od_type for a non-OD kind.
 * Not strict (web): the web form never sends them for those cases, and the old handler ignored them, so they are dropped.
 * Returns array(ok, error, fields, norm) where norm = array(leave_apply, kind, od_type, reason).
 */
function cis_pl_validate($staff, $lp, $entry, $raw, $strict = true)
{
    $f = array();
    foreach (array('leave_apply', 'kind', 'od_type', 'reason') as $k) {
        if (isset($raw[$k]) && !is_string($raw[$k])) $f[$k] = 'Invalid value.';
    }
    if ($f) return array('ok' => false, 'error' => reset($f), 'fields' => $f, 'norm' => array());
    $apply = (string)($raw['leave_apply'] ?? '');
    $kind = (string)($raw['kind'] ?? '');
    $od = trim((string)($raw['od_type'] ?? ''));
    $reason = cis_pl_clean_reason($raw['reason'] ?? '');
    if (!in_array($apply, CIS_PL_APPLY, true)) $f['leave_apply'] = 'Choose Unauthorized or Others.';
    if (!in_array($entry['type'], CIS_PL_TYPES, true)) $f['entry_id'] = 'This kind of entry cannot be requested here.';
    if (mb_strlen($reason) > CIS_PL_REASON_MAX) $f['reason'] = 'The reason can have at most ' . CIS_PL_REASON_MAX . ' characters.';
    if ($entry['type'] === 'a') {
        if (!in_array($kind, CIS_PL_KINDS, true)) {
            $f['kind'] = 'Choose Personal, OD or OFF.';
        } elseif ($kind === 'OD') {
            $types = cis_pl_od_types($lp);
            if (!$types || !in_array($od, $types, true)) $f['od_type'] = 'Choose what the OD is for.';
        } else {
            if ($od !== '') {
                if ($strict) $f['od_type'] = 'An OD type applies only to OD.';
                $od = '';
            }
        }
    } else {
        if ($strict && ($kind !== '' || $od !== '')) $f[$kind !== '' ? 'kind' : 'od_type'] = 'Not applicable to a Late or Permission entry.';
        $kind = '';
        $od = '';
    }
    if ($f) return array('ok' => false, 'error' => reset($f), 'fields' => $f, 'norm' => array());
    return array('ok' => true, 'error' => null, 'fields' => array(), 'norm' => array('leave_apply' => $apply, 'kind' => $kind, 'od_type' => $od, 'reason' => $reason));
}

/* ------------------------------------------------------------------ duplicates / overlap (READ ONLY) */

/**
 * The web's own clash check (flag 1), for one entry: null when free, otherwise the web's message.
 * Pending (0) and approved (1) Post-Leave requests count. Same literal session rules as the web, including its multi-day form.
 */
function cis_pl_find_conflict($db, $staff_pk, $entry)
{
    $pk = (string)(int)$staff_pk;
    $mode = cis_pl_mode($entry);
    list($from_s, $to_s) = cis_pl_sessions($mode, $entry['from_session'], $entry['to_session']);
    $from = $entry['from_date'];
    $to = $entry['to_date'];
    if ($mode === 'lessone') {
        $rows = cis_leave_q($db, 'SELECT req_date, r_session FROM att_defaulter_more WHERE del=1 AND req_date=? AND staff_id=? AND status<=1', 'ss', array($from, $pk));
        foreach ($rows as $r) {
            $req = (string)$r['r_session'];
            if (($from_s !== '' && $req === '') || ($from_s !== 'fullday' && $req !== 'fullday' && $req !== $from_s)) continue;   // compatible
            return 'Request exist on ' . $from;
        }
        return null;
    }
    $rows = cis_leave_q($db, 'SELECT req_date, r_session FROM att_defaulter_more WHERE del=1 AND (((req_date=? AND r_session=?) OR req_date>?) AND ((req_date=? AND r_session=?) OR req_date<?)) AND staff_id=? AND status<=1 ORDER BY req_date',
        'sssssss', array($from, $from_s, $from, $to, $to_s, $to, $pk));
    if (!$rows) return null;
    $list = array();
    foreach ($rows as $r) $list[] = date('d-m', strtotime($r['req_date']));
    return 'Request exist on ' . implode(', ', $list) . '.';
}

/* ------------------------------------------------------------------ the plan (READ ONLY) */

/**
 * Decides, for every date of the entry, what is recorded. This is the original flag=1 calculation, unchanged.
 * $entry: an entry of cis_pl_entries(). $norm: cis_pl_validate()['norm'].
 * Returns array(ok, error, days[[date, weekday, session, type, session_time]], taken[CL,EL,OD,OFF,LOP,LA,PE,total], available[CL,EL,OD,OFF],
 *               raw_available[a_cl,a_el,a_od,a_off], total_available, kind, leave_opt, fingerprint). Never writes to the database.
 */
function cis_pl_plan($db, $staff, $lp, $entry, $norm, $ts = null, $deps = array())
{
    $ts = $ts ?: time();
    $att_time = cis_pl_dep($deps, 'attendance_time');
    $att = cis_pl_dep($deps, 'attendance');
    $avail = cis_pl_dep($deps, 'available');
    $st_id = $staff['id'];
    $staff_code = $staff['staff_id'];
    $leave_opt = $entry['type'];
    $leave_type = $norm['kind'];
    $fdate = $entry['from_date'];
    $tdate = $entry['to_date'];
    $mode = cis_pl_mode($entry);
    list($from_s, $to_s) = cis_pl_sessions($mode, $entry['from_session'], $entry['to_session']);
    $fail = function ($msg) { return array('ok' => false, 'error' => $msg, 'days' => array()); };

    $con = $lp['o'];
    $inc_cl_holiday = $con['inc_leave_holiday'];
    $inc_od_holiday = $con['inc_od_holiday'];
    $inc_el_holiday = $con['inc_el_holiday'];
    $inc_off_holiday = $con['inc_off_holiday'];
    $inc_req_holiday = $con['inc_lr_holiday'];
    $allow_leave_cap = $con['allow_leave'];
    $allow_off_cap = $con['allow_off'];
    $cl_def = $con['cl_defaulter_days'] + 0;
    $el_def = $con['el_defaulter_days'] + 0;
    $od_def = $con['od_defaulter_days'] + 0;

    $al = $avail($st_id, $fdate, $lp);
    $available_cl = $al['a_cl'];
    $available_el = $al['a_el'];
    $available_od = $al['a_od'];
    $available_off = $al['a_off'];
    $m_total_cl = $al['m_cl'];
    $available_cl1 = $available_cl;
    if ($available_cl != 'Unlimited' && $lp['max_leave'] > 0) {
        $available_cl1 = $lp['max_leave'] - $m_total_cl;
        if ($available_cl < $available_cl1) $available_cl1 = $available_cl;
    }
    $available_cl = $available_cl1;
    $p_total = 0;
    $o_total = 0;
    $off_total = 0;
    if ($available_cl1 != 'Unlimited') $p_total += $available_cl1;
    if ($available_el != 'Unlimited') $p_total += $available_el;
    if ($available_od != 'Unlimited') $o_total += $available_od;
    if ($available_off != 'Unlimited') $off_total += $available_off;
    $total_available = ($leave_type === 'OD') ? $o_total : (($leave_type === 'OFF') ? $off_total : $p_total);

    // working / holiday calendar of the range (getAttendanceTime), and the number of days the entry covers
    $c_datediff = floor((strtotime(date('Y-m-d', $ts)) - strtotime($tdate)) / 86400) + 0;
    $dates = array();
    $status = array();
    $total_no_day = 0;
    for ($d = $fdate; $d <= $tdate; $d = cis_leave_add_days($d, 1)) {
        $dates[] = $d;
        $a = $att_time($st_id, $staff_code, $d, $lp);
        $status[$d] = strtolower((string)$a[4]);
        if ($status[$d] != 'w' || ($inc_req_holiday == 1 && $leave_opt == 'a')) {
            if ($from_s != 'fullday' && $d == $fdate) $total_no_day += 0.5;
            elseif ($to_s != 'fullday' && $d == $tdate && $mode == 'moreone') $total_no_day += 0.5;
            else $total_no_day += 1;
        }
    }

    $taken = array('LOP' => 0, 'OD' => 0, 'CL' => 0, 'EL' => 0, 'OFF' => 0, 'LA' => 0, 'PE' => 0);
    $off_why = array('balance' => 0, 'holiday' => 0, 'cap' => 0);   // why a requested OFF day could not get OFF (shown to the staff member)
    $off_ok = array();
    $off_refused = array();
    $days = array();
    $session_of = function ($d) use ($from_s, $to_s, $fdate, $tdate, $mode) {
        if ($from_s != 'fullday' && $d == $fdate) return array($from_s, 0.5);
        if ($to_s != 'fullday' && $d == $tdate && $mode == 'moreone') return array($to_s, 0.5);
        return array('fullday', 1);
    };

    if ($leave_opt == 'a') {
        $el_allow_flag = 0;
        if ($leave_type == 'Personal') {
            if ($total_no_day >= $lp['min_el'] && ($available_el >= $lp['min_el'] || $available_el === 'Unlimited')) {
                $el_dates = array();
                foreach ($dates as $dt) {
                    if ($status[$dt] == 'w' || $inc_req_holiday == 1) $el_dates[] = $dt;
                }
                if (sizeof($el_dates) >= $lp['min_el']) $el_allow_flag = 1;
                if (sizeof($el_dates) == 3 && strtolower(date('l', strtotime($el_dates[0]))) == 'saturday') $el_allow_flag = 0;
            }
        }
        foreach ($dates as $dt) {
            $cur = $status[$dt];
            list($session, $lmt) = $session_of($dt);
            $allow = 0;
            $fill = 'LOP';
            if ($inc_req_holiday == 1 || $cur == 'w') {
                if ($leave_type == 'OD') {
                    if (($available_od >= $lmt || $available_od === 'Unlimited') && ($inc_od_holiday == 1 || $cur == 'w') && ($c_datediff <= $od_def)) {
                        $fill = 'OD';
                        if ($available_od != 'Unlimited') $available_od -= $lmt;
                    }
                    $allow = 1;
                } elseif ($leave_type == 'OFF') {
                    if (($available_off >= $lmt || $available_off === 'Unlimited') && ($inc_off_holiday == 1 || $cur == 'w') && ($taken['OFF'] + $lmt) <= $allow_off_cap) {
                        $fill = 'OFF';
                        if ($available_off != 'Unlimited') $available_off -= $lmt;
                        $off_ok[] = $dt;
                    } else {
                        if (!($available_off >= $lmt || $available_off === 'Unlimited')) $off_refused[$dt] = 'balance';
                        elseif (!($inc_off_holiday == 1 || $cur == 'w')) $off_refused[$dt] = 'holiday';
                        else $off_refused[$dt] = 'cap';
                        $off_why[$off_refused[$dt]]++;
                    }
                    $allow = 1;
                } else {
                    if (($available_el >= $lmt || $available_el === 'Unlimited') && ($taken['EL'] + $lmt) <= $lp['max_el'] && $el_allow_flag == 1 && $taken['CL'] == 0 && ($inc_el_holiday == 1 || $cur == 'w') && ($c_datediff <= $el_def)) {
                        $fill = 'EL';
                        if ($available_el != 'Unlimited') $available_el -= $lmt;
                        $allow = 1;
                    } elseif (($available_cl1 >= $lmt || $available_cl1 === 'Unlimited') && strtolower(date('l', strtotime($dt))) != 'monday' && $taken['EL'] == 0 && ($inc_cl_holiday == 1 || $cur == 'w') && ($taken['CL'] + $lmt) <= $allow_leave_cap && ($c_datediff <= $cl_def)) {
                        $fill = 'CL';
                        if ($available_cl1 != 'Unlimited') $available_cl1 -= $lmt;
                        $allow = 1;
                    } elseif ($cur == 'w' || $inc_req_holiday == 1) {
                        $allow = 1;
                    }
                }
            }
            if ($allow == 1) {
                $taken[$fill] += $lmt;
                $days[] = array('date' => $dt, 'weekday' => date('l', strtotime($dt)), 'session' => $session, 'type' => $fill, 'session_time' => '');
            }
        }
    } else {
        foreach ($dates as $dt) {
            if ($status[$dt] != 'w') continue;
            list($session, $lmt) = $session_of($dt);
            $a1 = $att($st_id, $staff_code, $dt, $lp);
            $st = '';
            if ($session == 'fullday') $st = 'I: ' . ($a1['mt'] ?? '') . ' O: ' . ($a1['et'] ?? '');
            elseif ($session == 'forenoon') $st = (string)($a1['mt'] ?? '');
            elseif ($session == 'afternoon') $st = (string)($a1['et'] ?? '');
            $taken[strtoupper($leave_opt)] += 1;
            $days[] = array('date' => $dt, 'weekday' => date('l', strtotime($dt)), 'session' => $session, 'type' => $leave_opt, 'session_time' => $st);
        }
    }
    if (!$days) return $fail('There are no days to record for this entry.');

    $taken['total'] = ($leave_opt == 'a') ? ($taken['CL'] + $taken['EL'] + $taken['OD'] + $taken['OFF'] + $taken['LOP']) : ($taken['LA'] + $taken['PE']);
    $fp_days = array();
    foreach ($days as $d) $fp_days[] = array($d['date'], $d['session'], $d['type']);
    return array('ok' => true, 'error' => null, 'leave_opt' => $leave_opt, 'kind' => $leave_type, 'days' => $days, 'taken' => $taken,
        'available' => array('CL' => $available_cl, 'EL' => $al['a_el'], 'OD' => $al['a_od'], 'OFF' => $al['a_off']),
        'raw_available' => array('a_cl' => $al['a_cl'], 'a_el' => $al['a_el'], 'a_od' => $al['a_od'], 'a_off' => $al['a_off']),
        'total_available' => $total_available,
        // OFF requested but some or all days cannot get OFF: the exact reason (submit refuses it - never saved with OFF days turned into LOP)
        'notice' => ($leave_opt == 'a' && $leave_type === 'OFF' && ($taken['OFF'] <= 0 || $off_refused)) ? cis_off_notice($st_id, $fdate, $al['a_off'], $off_why, false, $off_ok, $off_refused, $allow_off_cap) : '',
        'fingerprint' => hash('sha256', json_encode(array($entry['entry_id'], $norm['leave_apply'], $norm['kind'], $norm['od_type'], $fp_days))));
}

/* ------------------------------------------------------------------ submission (the only writer) */

/** More than CIS_PL_SUBMITS_PER_HOUR successful submissions in the last hour for one staff member. */
function cis_pl_rate_limited($db, $staff_pk, $now)
{
    $r = cis_leave_q($db, 'SELECT COUNT(*) AS c FROM staff_log_tb WHERE log_page="defaulter" AND log_operation="Add" AND log_status="Successful" AND log_username=? AND log_timestamp>=?', 'ss', array((string)(int)$staff_pk, date('Y-m-d H:i:s', strtotime($now . ' -1 hour'))));
    return (int)$r[0]['c'] >= CIS_PL_SUBMITS_PER_HOUR;
}

/**
 * Creates the Post-Leave request for one entry. The caller supplies INTENT only: $entry_id and $raw (leave_apply, kind, od_type, reason).
 * $ctx: ip, user (audit name), now (Y-m-d H:i:s), agent, log_session (int), ts (unix time, optional),
 *       permission (optional callable returning bool: re-checks the page right inside the lock), strict (default true).
 * $expect_fingerprint (optional): the plan fingerprint the user confirmed; a different recomputed plan fails with 'plan_changed'.
 * Returns array('ok'=>true, ...) or array('ok'=>false, 'code'=>..., 'message'=>..., 'fields'=>...).
 * Codes: busy, unauthenticated, forbidden, entry_not_found, validation, exists, conflict, no_days, plan_changed, rate_limited, db_error.
 */
function cis_pl_submit($db, $staff_code, $entry_id, $raw, $ctx, $expect_fingerprint = null, $deps = array())
{
    $ts = $ctx['ts'] ?? time();
    $now = $ctx['now'];
    $ip = substr((string)$ctx['ip'], 0, 15);
    $user = substr((string)$ctx['user'], 0, 70);
    $got = false;
    $new_id = 0;
    $pk = '';
    try {
        // 1. named lock: one submission at a time (also covers the request-number allocation)
        $lock = cis_leave_q($db, 'SELECT GET_LOCK("' . CIS_PL_LOCK . '", 10) AS l');
        $got = ((int)$lock[0]['l'] === 1);
        if (!$got) return array('ok' => false, 'code' => 'busy', 'message' => 'The system is busy. Please try again in a moment.');

        // 2. re-authenticate: the staff member must still be active
        $staff = cis_leave_staff($db, $staff_code);
        if (!$staff) return array('ok' => false, 'code' => 'unauthenticated', 'message' => 'This account is no longer active.');
        $pk = (string)(int)$staff['id'];
        // 3. permission, evaluated again inside the lock
        if (isset($ctx['permission']) && is_callable($ctx['permission']) && !call_user_func($ctx['permission'])) {
            return array('ok' => false, 'code' => 'forbidden', 'message' => 'You do not have permission to apply for Post-Leave.');
        }
        $lp = cis_pl_dep($deps, 'policy')($staff);
        // 4-5. rebuild the eligible entries and find the one the caller named
        $entries = cis_pl_entries($db, $staff, $lp, $ts, $deps);
        $entry = cis_pl_find_entry($entries, (string)$entry_id);
        if (!$entry) return array('ok' => false, 'code' => 'entry_not_found', 'message' => 'This entry is not available for a Post-Leave request.', 'fields' => array('entry_id' => 'Not available.'));
        // intent
        $v = cis_pl_validate($staff, $lp, $entry, $raw, $ctx['strict'] ?? true);
        if (!$v['ok']) return array('ok' => false, 'code' => 'validation', 'message' => $v['error'], 'fields' => $v['fields']);
        $norm = $v['norm'];
        // Leave & Permission Lock: the entry's days decide (refused when any falls in a locked payroll period or the lock status / period cannot be verified)
        $lk = cis_plock_check($db, array((int)$staff['id']), array(array($entry['from_date'], $entry['to_date'])), false, true);   // locked or CLOSED payroll period
        if (!$lk['ok']) {
            cis_leave_log_blocked($db, 'defaulter', 'new post-leave request ' . $entry['from_date'] . '..' . $entry['to_date'], $lk['code'], $staff['id'], $ctx);
            return array('ok' => false, 'code' => $lk['code'], 'message' => $lk['message']);
        }
        // 6. duplicate / overlap
        if ($entry['state'] === 'waiting') return array('ok' => false, 'code' => 'exists', 'message' => 'A request for this entry is already waiting for approval.');
        $conflict = cis_pl_find_conflict($db, $staff['id'], $entry);
        if ($conflict !== null) return array('ok' => false, 'code' => 'conflict', 'message' => $conflict);
        // 7-8. re-run the rules and recompute the plan
        $plan = cis_pl_plan($db, $staff, $lp, $entry, $norm, $ts, $deps);
        if (!$plan['ok']) return array('ok' => false, 'code' => 'no_days', 'message' => $plan['error']);
        if (($plan['notice'] ?? '') !== '') return array('ok' => false, 'code' => 'no_off', 'message' => $plan['notice']);   // OFF asked for, none allotted: say why
        // 9. what the user confirmed must still be what the server would record
        if ($expect_fingerprint !== null && !hash_equals((string)$expect_fingerprint, $plan['fingerprint'])) {
            return array('ok' => false, 'code' => 'plan_changed', 'message' => 'The calculation changed since you reviewed it. Please review it again.');
        }
        // the web form also posts the per-day rows it previewed: they are only a confirmation and must equal what the server records
        if (isset($ctx['expect_days'])) {
            $now_days = array();
            foreach ($plan['days'] as $d) $now_days[] = array($d['date'], $d['session'], $d['type']);
            if ($ctx['expect_days'] !== $now_days) return array('ok' => false, 'code' => 'plan_changed', 'message' => 'The calculation changed since you reviewed it. Please review it again.');
        }
        // 10. rate limit
        if (cis_pl_rate_limited($db, $staff['id'], $now)) return array('ok' => false, 'code' => 'rate_limited', 'message' => 'Too many Post-Leave requests in the last hour. Please try again later.');

        // 11. request number: highest existing number + 1 (empty table -> 1); the reference keeps the original format (id of that row + 1)
        $max = cis_leave_q($db, 'SELECT id, request_id FROM att_defaulter WHERE del=1 ORDER BY request_id+0 DESC, id DESC LIMIT 1');
        $request_no = $max ? ((int)$max[0]['request_id'] + 1) : 1;
        $reference = $max ? (string)((int)$max[0]['id'] + 1) : '1';
        $mode = cis_pl_mode($entry);
        $leave_stype = '';
        if ($entry['type'] === 'a') $leave_stype = $norm['kind'] === 'OD' ? 'OD : ' . $norm['od_type'] : $norm['kind'];

        // 12. header (status and comments set explicitly)
        $new_id = cis_leave_x($db, 'INSERT INTO att_defaulter(request_id, staff_id, staff_img, leave_auth, leave_type, leave_stype, leave_for, from_date, to_date, f_session, t_session, status, req_comments, comments, req_reference, created_dt, created_ip, created_by, updated_ip, updated_by) VALUES (?, ?, "", ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, "", ?, ?, ?, ?, "", "")',
            'isssssssssssss' . 's', array($request_no, $pk, $norm['leave_apply'], $entry['type'], $leave_stype, $mode, $entry['from_date'], $entry['to_date'], $entry['from_session'], $entry['to_session'], $norm['reason'], $reference, $now, $ip, $user));
        if ($new_id <= 0) throw new RuntimeException('no insert id');

        $classes_fn = cis_pl_dep($deps, 'classes');
        $classes_total = 0;
        $by_date = array();
        foreach ($plan['days'] as $day) {
            $type = $day['type'];
            $linc = $day['session'] === 'fullday' ? 1 : 0.5;
            $m_att = $e_att = '';
            if ($day['session'] === 'fullday') $m_att = $e_att = $type;
            elseif ($day['session'] === 'forenoon') $m_att = $type;
            elseif ($day['session'] === 'afternoon') $e_att = $type;
            $cl = $el = $od = $lop = $off = 0;
            if ($type === 'CL') $cl = $linc;
            elseif ($type === 'EL') $el = $linc;
            elseif ($type === 'OD') $od = $linc;
            elseif ($type === 'LOP') $lop = $linc;
            elseif ($type === 'OFF') $off = $linc;
            $a_info = substr((string)$day['session_time'], 0, 70);
            // 13. day row
            cis_leave_x($db, 'INSERT INTO att_defaulter_more(request_id, staff_id, req_date, r_session, a_info, a_matt, a_eatt, m_att, e_att, cl_days, el_days, od_days, lop_days, off_days, h_days, comments, status, created_dt, created_ip, created_by, updated_ip, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "0", "", 0, ?, ?, ?, "", "")',
                'issssssssssssssss', array($new_id, $pk, $day['date'], $day['session'], $a_info, $m_att, $e_att, $m_att, $e_att, (string)$cl, (string)$el, (string)$od, (string)$lop, (string)$off, $now, $ip, $user));
            // 14. task (timetable) rows
            $classes = $classes_fn($db, $staff['id'], $day['date'], $day['session']);
            foreach ($classes as $c) {
                cis_leave_x($db, 'INSERT INTO att_leave_task(req_type, req_id, req_date, staff_id, class_name, current_year, subject_id, period, from_time, to_time, allocated_to, comments, from_admin, created_dt, created_ip, created_by, updated_ip, updated_by) VALUES ("defaulter", ?, ?, ?, ?, ?, ?, ?, ?, ?, "", "", 0, ?, ?, ?, "", "")',
                    'ssssssssssss', array((string)$new_id, $day['date'], $pk, (string)$c['course_id'], (string)$c['current_year'], (string)$c['subject_id'], (string)$c['period'], (string)$c['from_raw'], (string)$c['to_raw'], $now, $ip, $user));
                $classes_total++;
            }
            $by_date[$day['date']] = $classes;
        }
        // 15. audit row (same table/columns the staff web portal logs to)
        cis_leave_x($db, 'INSERT INTO staff_log_tb(log_page, log_operation, log_status, log_description, log_timestamp, log_ipaddress, log_os, log_username, log_session) VALUES ("defaulter", "Add", "Successful", ?, ?, ?, ?, ?, ?)',
            'sssssi', array('DR' . $request_no, $now, $ip, substr((string)($ctx['agent'] ?? ''), 0, 500), $pk, (int)($ctx['log_session'] ?? 0)));
        return array('ok' => true, 'request_pk' => $new_id, 'request_id' => $request_no, 'receipt_id' => 'DR' . $request_no, 'reference' => $reference,
            'entry' => $entry, 'norm' => $norm, 'plan' => $plan, 'classes_by_date' => $by_date, 'classes_total' => $classes_total, 'staff' => $staff);
    } catch (Throwable $e) {
        // MyISAM cannot roll back: remove exactly what this call created (and only that)
        if ($new_id > 0) {
            try {
                cis_leave_x($db, 'DELETE FROM att_leave_task WHERE req_type="defaulter" AND req_id=? AND staff_id=?', 'ss', array((string)$new_id, $pk));
                cis_leave_x($db, 'DELETE FROM att_defaulter_more WHERE request_id=? AND staff_id=?', 'is', array($new_id, $pk));
                cis_leave_x($db, 'DELETE FROM att_defaulter WHERE id=? AND staff_id=?', 'is', array($new_id, $pk));
            } catch (Throwable $e2) {
                error_log('cis_pl_submit cleanup failed for request row ' . $new_id);
            }
        }
        error_log('cis_pl_submit: ' . get_class($e) . ': ' . $e->getMessage());
        return array('ok' => false, 'code' => 'db_error', 'message' => 'Could not save the Post-Leave request. Please try again.');
    } finally {
        if ($got) {
            try { cis_leave_q($db, 'SELECT RELEASE_LOCK("' . CIS_PL_LOCK . '") AS r'); } catch (Throwable $e3) { }
        }
    }
}

/** Read-only data of one existing request of this staff member: the header, its day rows and its active task rows. */
function cis_pl_load_request($db, $staff_pk, $request_pk)
{
    $pk = (string)(int)$staff_pk;
    $req = cis_leave_q($db, 'SELECT * FROM att_defaulter WHERE del=1 AND staff_id=? AND id=? LIMIT 1', 'si', array($pk, (int)$request_pk));
    if (!$req) return null;
    $days = cis_leave_q($db, 'SELECT * FROM att_defaulter_more WHERE del=1 AND staff_id=? AND request_id=? ORDER BY req_date ASC', 'si', array($pk, (int)$request_pk));
    $tasks = cis_leave_q($db, 'SELECT * FROM att_leave_task WHERE del=1 AND req_type="defaulter" AND staff_id=? AND req_id=? ORDER BY req_date ASC, period+0 ASC', 'ss', array($pk, (string)(int)$request_pk));
    return array('request' => $req[0], 'days' => $days, 'tasks' => $tasks);
}
