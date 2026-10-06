<?PHP
/*
 * Own attendance for a period (web page: att_report.php). Uses the SAME library functions and counting rules as the web
 * calendar: getAttendance() + modifiedAttendance() per day, LOP overlay from calDefaulterPending(), totals as the page counts them.
 *   (no params)      -> the current payroll cycle, computed exactly as the web page does
 *   ?m1=Y-m-d&m2=Y-m-d -> an explicit period (at most 62 days)
 */
require __DIR__ . '/_bootstrap.php';
$me = api_staff_me();
api_require_staff_page('att_report.php');
api_load_attendance_lib();

$st_id = (int)$me['id'];
$staff_id = $me['staff_id'];
$late_permission = getLPTime($me['att_category']);
$current_date = date('Y-m-d');
if ($late_permission['payroll_start'] == '') $late_permission['payroll_start'] = '01';
$current_day = date('d');
if ($late_permission['payroll_start'] == 1) {
    $cl_month = date('Y-m-d', strtotime(date('Y-m', strtotime($current_date)) . '-' . $late_permission['payroll_start']));
    $cl_month_last = date('Y-m-t', strtotime($cl_month));
} elseif ($current_day >= $late_permission['payroll_start']) {
    $cl_month = date('Y-m-d', strtotime(date('Y-m', strtotime($current_date)) . '-' . $late_permission['payroll_start']));
    $cl_month_last = date('Y-m-d', strtotime($cl_month . ' +1 month -1 day'));
} else {
    $cl_month = date('Y-m-d', strtotime(date('Y-m', strtotime($current_date . ' -1 month')) . '-' . $late_permission['payroll_start']));
    $cl_month_last = date('Y-m-d', strtotime($cl_month . ' +1 month -1 day'));
}
$from = $_GET['m1'] ?? '';
$to = $_GET['m2'] ?? '';
if ($from === '' || $to === '') {
    $from = $cl_month;
    $to = $cl_month_last;
} else {
    if (!api_valid_date($from) || !api_valid_date($to) || $to < $from) api_error(422, 'bad_period', 'Invalid period.');
    if ((strtotime($to) - strtotime($from)) / 86400 > 62) api_error(422, 'period_too_long', 'The period can be at most 62 days.');
}

/** Words for the per-half attendance codes of the web engine. Equal halves give one word; different halves are spelled out. */
function api_attendance_label($m, $e)
{
    $w = array('p' => 'Present', 'la' => 'Late', 'pe' => 'Permission', 'a' => 'Absent', 'le' => 'Leave', 'h' => 'Holiday');
    $f = static function ($c) use ($w) { $c = strtolower((string)$c); return $w[$c] ?? ($c === '' ? '' : strtoupper($c)); };
    $fm = $f($m);
    $fe = $f($e);
    if ($fm === $fe) return $fm;
    return 'Forenoon ' . $fm . ' · Afternoon ' . $fe;
}

$lop_list = array();
if ($late_permission['o']['day_type'] != 1) {
    $lop_list = calDefaulterPending($st_id, $staff_id, $late_permission, $from, $to, 0);
}
$joined = $me['joined_date'];
$relieving = $me['releaving_date'];
$tot = array('late' => 0, 'per' => 0, 'absent' => 0, 'leave' => 0, 'present' => 0, 'total' => 0);
$days = array();
$cur_date = $from;
for ($m = strtotime($from); $m <= strtotime($to); $m = strtotime(date('Y-m-d', strtotime($cur_date . ' +1 day')))) {
    $cur_date = date('Y-m-d', $m);
    if (!(($relieving == '0000-00-00' || strtotime($relieving) >= $m) && ($joined == '0000-00-00' || strtotime($joined) <= $m))) {
        $days[] = array('date' => $cur_date, 'applicable' => false);
        continue;
    }
    $a1 = getAttendance($st_id, $staff_id, $cur_date, $late_permission);
    $a = modifiedAttendance($st_id, $staff_id, $cur_date, $late_permission, $a1, 0);
    $note = '';
    $att_status = $a['s'];
    if (strtolower($a['s']) == 'h') {
        $a['m'] = 'h';
        $a['e'] = 'h';
        $note = $a['cmd'] ? $a['cmd'] : 'Weekly Off';
    }
    $future = strtotime($cur_date) > strtotime($current_date);
    if ($future) {
        $att_status = '';
    } else {
        $lm = in_array($m, $lop_list['m'] ?? []);
        $le = in_array($m, $lop_list['e'] ?? []);
        if ($lm && $le) $a['minfo'] = 'Unauthorized: Ab';
        elseif ($lm) $a['minfo'] = 'Unauthorized: FN: Ab';
        elseif ($le) $a['minfo'] = 'Unauthorized: AN: Ab';
        foreach (array('m' => $lm, 'e' => $le) as $half => $isLop) {
            if ($isLop) {
                $a[$half] = 'a';
                $tot['absent'] += 0.5;
                $tot['total'] += 0.5;
            } else {
                if ($a[$half] == 'la') $tot['late'] += 1;
                elseif ($a[$half] == 'pe') $tot['per'] += 1;
                if ($a[$half] == 'a') $tot['absent'] += 0.5;
                elseif ($a[$half] == 'le') $tot['leave'] += 0.5;
                elseif ($a[$half] != 'h') $tot['present'] += 0.5;
                if ($a[$half] != 'h') $tot['total'] += 0.5;
            }
        }
        $att_status = call_attendance_flag($a['m'], $a['e']);
        if (!empty($a['minfo'])) $note = trim(strip_tags($a['minfo']));
        $tot['per'] += $a['pe'];
    }
    // IN / OUT exactly as the web attendance engine decides them (getAttendance): IN = the first punch of the date, OUT = the latest punch
    // at least 10 minutes after IN. Empty when there is no biometric punch (e.g. manual attendance). The app never recomputes these.
    $in_time = (!$future && !empty($a1['mt'])) ? (string)$a1['mt'] : null;
    $out_time = (!$future && !empty($a1['et'])) ? (string)$a1['et'] : null;
    $days[] = array('date' => $cur_date, 'applicable' => true, 'future' => $future, 'status' => strtoupper(strtolower((string)$att_status)),
        'forenoon' => $future ? null : $a['m'], 'afternoon' => $future ? null : $a['e'], 'holiday' => ($a['m'] == 'h' || $a['e'] == 'h'), 'note' => $note,
        'status_label' => $future ? '' : api_attendance_label($a['m'], $a['e']), 'in' => $in_time, 'out' => $out_time);
}
api_out(array('ok' => true, 'from' => $from, 'to' => $to, 'current_cycle' => array('from' => $cl_month, 'to' => $cl_month_last),
    'days' => $days,
    'totals' => array('working_days' => $tot['total'], 'present' => $tot['present'], 'leave' => $tot['leave'], 'absent' => $tot['absent'], 'late' => $tot['late'], 'permission' => $tot['per']),
    'legend' => array('/' => 'Present forenoon', '\\' => 'Present afternoon', 'A' => 'Absent', 'L' => 'Leave', 'H' => 'Holiday', '-' => 'No record')));
