<?PHP
/*
 * HR dashboard (new, separate from dashboard.php) - metric definitions and data access (READ ONLY: SELECT statements only).
 * NO PAYROLL: no salary or payroll-result table is read. basic_setup_payroll_tb (the attendance policy) is read only for its payroll_start
 * day, to resolve the "Attendance period" date preset.
 *
 * Every summary figure is a count over ONE row set, and the matching detail list filters the SAME row set, so a card and its drill-down
 * always describe the same population. Definitions follow the existing dashboard (dashboard_more.php) and the attendance engine
 * (staff_attendance.php); nothing here changes an attendance, leave, OFF or payroll rule. Open business questions are listed in
 * hrd_open_decisions() and shown on the page instead of being decided in code.
 */
require_once __DIR__ . '/staff_attendance.php';

const HRD_MAX_RANGE_DAYS = 92;
const HRD_PAGE_SIZE = 25;
/* the existing staff attendance widget leaves these job categories out (dashboard_more.php staff_attendance()); its category join has no del filter */
const HRD_ATT_EXCLUDED_CATEGORIES = array('hostel', 'Teaching Basic Science', 'RIT Support');

function hrd_db() { return $GLOBALS['__CIS_MYSQLI']; }

/*
 * Who may open the new dashboard: the existing Dashboard right (dashboard.php), AND - once migration 007 has added the "New Dashboard" menu
 * row - the right on that row as well (cis_admin_page_allowed is permissive for a page with no menu row, so before 007 only the Dashboard
 * right decides). 'Global' accounts pass, as everywhere else. Needs page_gate.php.
 */
function hrd_access_allowed() { return cis_admin_page_allowed('dashboard.php') && cis_admin_page_allowed('hr_dashboard.php'); }

/* Existing pages the dashboard links to, shown only to users who may open them (strict: a page without a menu row is not linked). */
function hrd_related_links()
{
    $pages = array(
        array('staff_leave_approve.php', 'Pre-Leave approvals', 'Approve or reject pending Pre-Leave requests'),
        array('staff_defaulter_approve.php', 'Post-Leave approvals', 'Approve or reject pending Post-Leave requests'),
        array('staff_att_report.php', 'Attendance report', 'Detailed staff attendance by date range'),
        array('staff_attendance_report.php', 'Attendance reports', 'Existing attendance report set'),
        array('available_leave.php', 'Available leave', 'Leave balances and history per staff member'),
        array('staff_holiday_roster.php', 'Holiday roster', 'Rosters that earn OFF'),
        array('dashboard.php', 'Existing dashboard', 'The current dashboard, unchanged'),
    );
    $out = array();
    foreach ($pages as $p) if (is_file(__DIR__ . '/' . $p[0]) && cis_admin_page_allowed($p[0], true)) $out[] = array('href' => $p[0], 'label' => $p[1], 'hint' => $p[2]);
    return $out;
}

/*
 * The staff the logged-in account may see - the rule dashboard.php and its widgets already apply (dashboard_more.php staffAuthentication(),
 * also mobile_api/admin_attendance.php): when the account's dept_authentication row lists staff (dept_staff, comma separated), only those staff
 * are shown, for every access type (Global included); no row or an empty list = no restriction.
 * Returns null (no restriction) or the staff profile ids allowed (possibly none). Same lookup as staffAuthentication() (active account by
 * member_id, first row); each listed value is matched by the database exactly as the widgets match it (id = 'value').
 */
function hrd_scope_ids()
{
    static $memo = array();
    $user = (string)($_SESSION['empusername_login'] ?? '');
    if (array_key_exists($user, $memo)) return $memo[$user];
    $r = hrd_q("SELECT A.dept_staff FROM dept_authentication AS A INNER JOIN web_account_setup AS B ON A.user_id=B.id WHERE A.del=1 AND B.del=1 AND B.member_id=? LIMIT 1", 's', array($user));
    $tokens = array();
    foreach (explode(',', (string)($r[0]['dept_staff'] ?? '')) as $t) { $t = trim($t); if ($t !== '') $tokens[] = $t; }
    if (!$tokens) return $memo[$user] = null;
    $ids = array();
    foreach (array_chunk($tokens, 500) as $chunk)
        foreach (hrd_q('SELECT id FROM staff_profile_tb WHERE id IN (' . implode(',', array_fill(0, count($chunk), '?')) . ')', str_repeat('s', count($chunk)), $chunk) as $x) $ids[(int)$x['id']] = (int)$x['id'];
    return $memo[$user] = array_values($ids);
}

/* SQL condition limiting $col (a staff profile id) to the account's staff scope: '' when unrestricted. Integers only. */
function hrd_scope_sql($col)
{
    $ids = hrd_scope_ids();
    if ($ids === null) return '';
    return $ids ? " AND $col IN (" . implode(',', array_map('intval', $ids)) . ')' : ' AND 1=0';
}

/* prepared SELECT -> rows (assoc). $types/$params as for mysqli_stmt_bind_param. */
function hrd_q($sql, $types = '', $params = array())
{
    $st = mysqli_prepare(hrd_db(), $sql);
    if (!$st) throw new RuntimeException('query could not be prepared');
    if ($types !== '') mysqli_stmt_bind_param($st, $types, ...$params);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $rows = array();
    while ($res && ($r = mysqli_fetch_assoc($res))) $rows[] = $r;
    mysqli_stmt_close($st);
    return $rows;
}
function hrd_one($sql, $types = '', $params = array()) { $r = hrd_q($sql, $types, $params); return $r ? reset($r[0]) : null; }

/* ------------------------------------------------------------------ dates and periods */

function hrd_valid_date($s)
{
    if (!is_string($s) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m)) return null;
    return checkdate((int)$m[2], (int)$m[3], (int)$m[1]) ? $s : null;
}

/* The payroll start day most staff use (basic_setup_payroll_tb.payroll_start of the policies in use); 1 = calendar months. */
function hrd_payroll_start_day()
{
    $r = hrd_q("SELECT p.payroll_start, COUNT(*) n FROM staff_profile_tb s JOIN basic_setup_payroll_tb p ON p.id=s.att_category WHERE s.del=1 AND s.releaving_date='0000-00-00' GROUP BY p.payroll_start ORDER BY n DESC LIMIT 1");
    $d = $r ? (int)$r[0]['payroll_start'] : 1;
    return ($d >= 1 && $d <= 28) ? $d : 1;
}

/* payroll period containing $date: start day S -> S of this/previous month .. S-1 of the next (the rule getAvailableLeave uses) */
function hrd_payroll_period($date, $start_day)
{
    $ts = strtotime($date);
    if ($start_day <= 1) return array(date('Y-m-01', $ts), date('Y-m-t', $ts), date('M Y', $ts));
    $from = ((int)date('j', $ts) >= $start_day) ? date('Y-m-', $ts) . sprintf('%02d', $start_day) : date('Y-m-', strtotime(date('Y-m-01', $ts) . ' -1 month')) . sprintf('%02d', $start_day);
    $to = date('Y-m-d', strtotime($from . ' +1 month -1 day'));
    return array($from, $to, date('M', strtotime($from)) . ' - ' . date('M Y', strtotime($to)));
}

/* preset -> array(from, to, label, as_of). as_of = the day the daily attendance figures describe (the period's last day, not after today). */
function hrd_period($preset, $from = null, $to = null, $today = null)
{
    $today = $today ?: date('Y-m-d');
    switch ($preset) {
        case 'yesterday': $f = $t = date('Y-m-d', strtotime("$today -1 day")); $label = 'Yesterday'; break;
        case 'week': $f = date('Y-m-d', strtotime("$today -" . ((int)date('N', strtotime($today)) - 1) . ' day')); $t = $today; $label = 'This week'; break;
        case 'month': $f = date('Y-m-01', strtotime($today)); $t = $today; $label = 'This month'; break;
        case 'prev_month': $f = date('Y-m-01', strtotime(date('Y-m-01', strtotime($today)) . ' -1 month')); $t = date('Y-m-t', strtotime($f)); $label = 'Previous month'; break;
        case 'period':   // the attendance policy's period (basic_setup_payroll_tb.payroll_start), e.g. 26th - 25th; dates only, no payroll data
            list($f, $t, $pl) = hrd_payroll_period(hrd_valid_date((string)$from) ?: $today, hrd_payroll_start_day());
            $label = 'Attendance period ' . $pl; break;
        case 'custom':
            $f = hrd_valid_date((string)$from); $t = hrd_valid_date((string)$to);
            if (!$f || !$t) throw new InvalidArgumentException('Choose a valid from and to date.');
            if ($t < $f) throw new InvalidArgumentException('The to date cannot be before the from date.');
            if ((strtotime($t) - strtotime($f)) / 86400 + 1 > HRD_MAX_RANGE_DAYS) throw new InvalidArgumentException('Choose at most ' . HRD_MAX_RANGE_DAYS . ' days.');
            $label = date('d M Y', strtotime($f)) . ' - ' . date('d M Y', strtotime($t)); break;
        case 'date':
            $f = $t = hrd_valid_date((string)$from);
            if (!$f) throw new InvalidArgumentException('Choose a valid date.');
            $label = date('D, d M Y', strtotime($f)); break;
        default: $f = $t = $today; $label = 'Today';
    }
    $as_of = ($t > $today) ? $today : $t;
    if ($as_of < $f) $as_of = $f;
    return array('from' => $f, 'to' => $t, 'label' => $label, 'as_of' => $as_of);
}

/* ------------------------------------------------------------------ staff population */

/* Active on $date (the existing dashboards' rule: del=1 and not relieved on/before the date) with category and department. */
function hrd_staff($date, $filters = array())
{
    $sql = "SELECT A.id, A.staff_id, TRIM(CONCAT(A.staff_title, ' ', A.staff_name, ' ', A.staff_initial)) AS name, A.staff_bio_id, A.att_category, A.joined_date,
                   A.job_category AS cat_id, B.category_name AS cat_name, B.category_sname AS cat_sname, B.del AS cat_del,
                   D.department AS dept_id, M.name AS dept_name
            FROM staff_profile_tb A
            LEFT JOIN edu_setup_tb B ON B.id=A.job_category AND B.category='Category'
            LEFT JOIN staff_designation_tb D ON D.staff_id=A.id AND D.del=1 AND (D.to_date='0000-00-00' OR D.to_date>=?)
            LEFT JOIN staff_dept_master M ON M.id=D.department AND M.del=1
            WHERE A.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>?)" . hrd_scope_sql('A.id');
    $types = 'ss'; $params = array($date, $date);
    if (!empty($filters['category'])) { $sql .= ' AND A.job_category=?'; $types .= 'i'; $params[] = (int)$filters['category']; }
    if (!empty($filters['department'])) { $sql .= ' AND D.department=?'; $types .= 'i'; $params[] = (int)$filters['department']; }
    $sql .= ' ORDER BY B.category_order, A.staff_name';
    $out = array();
    foreach (hrd_q($sql, $types, $params) as $r) { if (!isset($out[$r['id']])) $out[$r['id']] = $r; }   // a second open designation row never doubles a person
    return array_values($out);
}

function hrd_in_attendance_scope($s) { return $s['cat_name'] !== null && !in_array($s['cat_name'], HRD_ATT_EXCLUDED_CATEGORIES, true); }

/* ------------------------------------------------------------------ attendance for one day */

/*
 * getLPTime() reads only the policy row (basic_setup_payroll_tb; its second query's result is never used), so within one request the same policy
 * always gives the same array: read it once per policy instead of once per staff member. A failing read is not kept, so it fails again for the
 * next staff member exactly as before.
 */
function hrd_lp_time($policy)
{
    static $memo = array();
    $policy = (string)$policy;
    if (!array_key_exists($policy, $memo)) $memo[$policy] = getLPTime($policy);
    return $memo[$policy];
}

/*
 * The attendance engine's answer for each staff member on $date: getAttendance(id, staff code, date, getLPTime(policy), 'actual') depends on
 * nothing else, so a result is reused for the same id, staff code and policy (a category / department filter reuses the unfiltered day instead
 * of running the engine again). $GLOBALS['__hrd_engine'][$date] may be pre-filled from the session by the API; anything missing or with a
 * different code / policy is computed here. A staff member whose attendance policy makes the engine fail is kept as 'err' (listed, never fatal).
 */
function hrd_engine_results($date, $staff)
{
    if (!isset($GLOBALS['__hrd_engine'][$date]) || !is_array($GLOBALS['__hrd_engine'][$date])) $GLOBALS['__hrd_engine'][$date] = array();
    $have = &$GLOBALS['__hrd_engine'][$date];
    if (function_exists('cis_att_time_prefetch')) cis_att_time_prefetch(true);
    $out = array();
    foreach ($staff as $s) {
        $policy = trim((string)$s['att_category']);
        $sig = (string)$s['staff_id'] . '|' . $policy;
        $k = (int)$s['id'];
        if (!isset($have[$k]) || $have[$k]['sig'] !== $sig) {
            try {
                $a = getAttendance($s['id'], $s['staff_id'], $date, hrd_lp_time($policy), 'actual');
                $have[$k] = array('sig' => $sig, 's' => (string)($a['s'] ?? ''), 'm' => (string)($a['m'] ?? ''), 'e' => (string)($a['e'] ?? ''), 'mt' => (string)($a['mt'] ?? ''), 'et' => (string)($a['et'] ?? ''), 'err' => false);
            } catch (Throwable $e) {
                $have[$k] = array('sig' => $sig, 's' => 'H', 'm' => '', 'e' => '', 'mt' => '', 'et' => '', 'err' => true);
            }
        }
        $out[$k] = $have[$k];
    }
    unset($have);
    return $out;
}

/*
 * One row per staff member in the existing attendance scope (valid category, not hostel / Teaching Basic Science / RIT Support).
 * working = getAttendance()['s'] != 'H' (scheduled working day); in/out = the engine's first / later punch (mt / et);
 * late / permission = the engine's forenoon flags la / pe (afternoon: out_late / out_permission);
 * leave_fn / leave_an = Pre-Leave day rows for the date (att_leave_request_more, status 0 or 1): 'approved' if one is approved, else 'pending';
 * post_leave = a Post-Leave day row (att_defaulter_more, status 0 or 1) exists for the date (shown, not counted as leave - see decisions);
 * raw_punch = any punch for the staff member's biometric ID on the date, also on a non-working day.
 */
function hrd_attendance_rows($date, $filters = array())
{
    $key = 'hrd_att_' . $date . '_' . md5(json_encode($filters));
    if (isset($GLOBALS['__hrd_cache'][$key])) return $GLOBALS['__hrd_cache'][$key];
    $staff = array_values(array_filter(hrd_staff($date, $filters), 'hrd_in_attendance_scope'));
    $ids = array_map(function ($s) { return (int)$s['id']; }, $staff);
    $leave = array(); $post = array();
    if ($ids) {
        $in = implode(',', $ids);   // integers only
        foreach (hrd_q("SELECT staff_id, r_session, MAX(status=1) appr FROM att_leave_request_more WHERE del=1 AND req_date=? AND status<=1 AND staff_id IN ($in) GROUP BY staff_id, r_session", 's', array($date)) as $r) {
            $v = $r['appr'] ? 'approved' : 'pending';
            foreach (($r['r_session'] === 'fullday') ? array('fn', 'an') : (($r['r_session'] === 'forenoon') ? array('fn') : (($r['r_session'] === 'afternoon') ? array('an') : array())) as $half)
                if (($leave[$r['staff_id']][$half] ?? '') !== 'approved') $leave[$r['staff_id']][$half] = $v;
        }
        foreach (hrd_q("SELECT DISTINCT staff_id FROM att_defaulter_more WHERE del=1 AND req_date=? AND status<=1 AND staff_id IN ($in)", 's', array($date)) as $r) $post[$r['staff_id']] = 1;
    }
    $tbl = 'punchtimedetails_' . date('Y', strtotime($date)) . ceil(date('n', strtotime($date)) / 4);
    $punched = array();
    if (hrd_one("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?", 's', array($tbl))) {
        foreach (hrd_q("SELECT DISTINCT tktno FROM `$tbl` WHERE p_date>=? AND p_date<=?", 'ss', array("$date 00:00:00", "$date 23:59:59")) as $r) $punched[strtoupper(trim($r['tktno']))] = 1;
    }
    $engine = hrd_engine_results($date, $staff);
    $rows = array();
    foreach ($staff as $s) {
        $policy = trim((string)$s['att_category']);
        $a = $engine[(int)$s['id']]; $err = $a['err'];
        $bio = strtoupper(trim((string)$s['staff_bio_id']));
        $rows[] = array(
            'id' => (int)$s['id'], 'code' => $s['staff_id'], 'name' => $s['name'], 'cat_id' => (int)$s['cat_id'], 'category' => $s['cat_sname'] ?: $s['cat_name'],
            'dept_id' => (int)$s['dept_id'], 'department' => $s['dept_name'],
            'working' => $a['s'] !== 'H', 'in' => $a['mt'], 'out' => $a['et'],
            'm' => $a['m'], 'e' => $a['e'],
            'leave_fn' => $leave[$s['id']]['fn'] ?? '', 'leave_an' => $leave[$s['id']]['an'] ?? '', 'post_leave' => isset($post[$s['id']]),
            'raw_punch' => $bio !== '' && (isset($punched[$bio]) || isset($punched['0' . $bio])),
            'no_policy' => $policy === '' || $policy === '0', 'no_bio' => $bio === '', 'engine_error' => $err,
        );
    }
    return $GLOBALS['__hrd_cache'][$key] = $rows;
}

/* metric key => array(label, predicate). The summary counts and the detail lists both use these predicates. */
function hrd_attendance_metrics()
{
    return array(
        'scope' => array('Staff in attendance scope', function ($r) { return true; }),
        'working' => array('Scheduled to work', function ($r) { return $r['working']; }),
        'engine_error' => array('Attendance could not be calculated (attendance policy problem)', function ($r) { return $r['engine_error']; }),
        'non_working' => array('Not scheduled (weekly off / holiday)', function ($r) { return !$r['working'] && !$r['engine_error']; }),
        'present' => array('Clocked in', function ($r) { return $r['working'] && $r['in'] !== ''; }),
        'clock_out' => array('Clocked out', function ($r) { return $r['working'] && $r['out'] !== ''; }),
        'late' => array('Late arrival', function ($r) { return $r['working'] && $r['m'] === 'la'; }),
        'permission' => array('Forenoon permission', function ($r) { return $r['working'] && $r['m'] === 'pe'; }),
        'out_late' => array('Afternoon late', function ($r) { return $r['working'] && $r['e'] === 'la'; }),
        'out_permission' => array('Afternoon permission', function ($r) { return $r['working'] && $r['e'] === 'pe'; }),
        'not_showing' => array('No clock-in (scheduled)', function ($r) { return $r['working'] && $r['in'] === ''; }),
        'ns_approved_leave' => array('No clock-in, on approved Pre-Leave', function ($r) { return $r['working'] && $r['in'] === '' && $r['leave_fn'] === 'approved'; }),
        'ns_pending_leave' => array('No clock-in, Pre-Leave pending', function ($r) { return $r['working'] && $r['in'] === '' && $r['leave_fn'] === 'pending'; }),
        'ns_post_leave' => array('No clock-in, Post-Leave filed', function ($r) { return $r['working'] && $r['in'] === '' && $r['leave_fn'] === '' && $r['post_leave']; }),
        'ns_no_request' => array('Absent: no clock-in and no leave request', function ($r) { return $r['working'] && $r['in'] === '' && $r['leave_fn'] === '' && !$r['post_leave']; }),
        'leave_fn' => array('Pre-Leave (forenoon), pending or approved', function ($r) { return $r['working'] && $r['leave_fn'] !== ''; }),
        'leave_fn_approved' => array('Pre-Leave (forenoon), approved', function ($r) { return $r['working'] && $r['leave_fn'] === 'approved'; }),
        'leave_fn_pending' => array('Pre-Leave (forenoon), pending', function ($r) { return $r['working'] && $r['leave_fn'] === 'pending'; }),
        'leave_an' => array('Pre-Leave (afternoon), pending or approved', function ($r) { return $r['working'] && $r['leave_an'] !== ''; }),
        'leave_an_approved' => array('Pre-Leave (afternoon), approved', function ($r) { return $r['working'] && $r['leave_an'] === 'approved'; }),
        'post_leave' => array('Post-Leave filed for the date', function ($r) { return $r['working'] && $r['post_leave']; }),
        'punch_non_working' => array('Punched on a non-working day (not counted as clocked in)', function ($r) { return !$r['working'] && !$r['engine_error'] && $r['raw_punch']; }),
        'no_bio' => array('No biometric ID', function ($r) { return $r['no_bio']; }),
    );
}

function hrd_attendance_summary($date, $filters = array())
{
    $rows = hrd_attendance_rows($date, $filters);
    $out = array('date' => $date, 'counts' => array(), 'by_category' => array(), 'by_department' => array());
    foreach (hrd_attendance_metrics() as $k => $m) $out['counts'][$k] = count(array_filter($rows, $m[1]));
    foreach (array('category' => 'by_category', 'department' => 'by_department') as $col => $bucket) {
        $g = array();
        foreach ($rows as $r) {
            $name = (string)($r[$col] ?? '') !== '' ? $r[$col] : '(none)';
            $g[$name] = $g[$name] ?? array('name' => $name, 'id' => $col === 'category' ? $r['cat_id'] : $r['dept_id'], 'scope' => 0, 'working' => 0, 'present' => 0, 'late' => 0, 'not_showing' => 0, 'leave' => 0);
            $g[$name]['scope']++;
            if ($r['working']) { $g[$name]['working']++; if ($r['in'] !== '') $g[$name]['present']++; else $g[$name]['not_showing']++; if ($r['m'] === 'la') $g[$name]['late']++; if ($r['leave_fn'] !== '') $g[$name]['leave']++; }
        }
        $out[$bucket] = array_values($g);
    }
    return $out;
}

function hrd_attendance_detail($date, $metric, $filters = array(), $page = 1, $search = '')
{
    $metrics = hrd_attendance_metrics();
    if (!isset($metrics[$metric])) throw new InvalidArgumentException('Unknown attendance figure.');
    $rows = array_values(array_filter(hrd_attendance_rows($date, $filters), $metrics[$metric][1]));
    $rows = hrd_search($rows, $search, array('code', 'name', 'category', 'department'));
    $cols = array('code' => 'Staff ID', 'name' => 'Name', 'category' => 'Category', 'department' => 'Department', 'in' => 'Clock in', 'out' => 'Clock out', 'status' => 'Status', 'leave' => 'Pre-Leave (FN / AN)', 'post_leave' => 'Post-Leave');
    $list = array_map(function ($r) {
        return array('code' => $r['code'], 'name' => $r['name'], 'category' => $r['category'], 'department' => $r['department'] ?: '-', 'in' => $r['in'] ?: '-', 'out' => $r['out'] ?: '-',
            'status' => $r['working'] ? (strtoupper($r['m'] ?: '-') . ' / ' . strtoupper($r['e'] ?: '-')) : 'Not scheduled',
            'leave' => ($r['leave_fn'] ?: '-') . ' / ' . ($r['leave_an'] ?: '-'), 'post_leave' => $r['post_leave'] ? 'Yes' : '-');
    }, $rows);
    return hrd_paginate($metrics[$metric][0], "Attendance on " . date('d M Y', strtotime($date)), $cols, $list, $page);
}

/* ------------------------------------------------------------------ leave requests in a period */

/* A request counts in a period when its dates overlap it (from_date <= period end and to_date >= period start). */
function hrd_leave_requests($kind, $from, $to, $filters = array())
{
    if ($kind === 'pre') {
        $sql = "SELECT R.id, R.request_id, R.staff_id AS pk, R.from_date, R.to_date, R.leave_type AS requested, R.status, R.created_dt, S.staff_id AS code, TRIM(CONCAT(S.staff_title,' ',S.staff_name,' ',S.staff_initial)) AS name, S.del AS staff_del, S.job_category AS cat_id
                FROM att_leave_request R LEFT JOIN staff_profile_tb S ON S.id=R.staff_id WHERE R.del=1 AND R.from_date<=? AND R.to_date>=?";
        // one m_att per day row: a full day is two halves of it, a forenoon / afternoon row one half (staff_leave_lib.php stores 0.5 for those)
        $day_tbl = 'att_leave_request_more'; $day_cols = "m_att AS a1, IF(r_session='fullday', m_att, '') AS a2";
    } else {
        $sql = "SELECT R.id, R.request_id, R.staff_id AS pk, R.from_date, R.to_date, CONCAT(R.leave_type, '|', R.leave_stype) AS requested, R.status, R.created_dt, S.staff_id AS code, TRIM(CONCAT(S.staff_title,' ',S.staff_name,' ',S.staff_initial)) AS name, S.del AS staff_del, S.job_category AS cat_id
                FROM att_defaulter R LEFT JOIN staff_profile_tb S ON S.id=R.staff_id WHERE R.del=1 AND R.from_date<=? AND R.to_date>=?";
        $day_tbl = 'att_defaulter_more'; $day_cols = 'm_att AS a1, e_att AS a2';
    }
    $types = 'ss'; $params = array($to, $from);
    $sql .= hrd_scope_sql('S.id');                                     // a scoped account sees only its staff's requests
    if (!empty($filters['category'])) { $sql .= ' AND S.job_category=?'; $types .= 'i'; $params[] = (int)$filters['category']; }
    $reqs = hrd_q($sql . ' ORDER BY R.from_date DESC, R.id DESC', $types, $params);
    if ($reqs) {
        $alloc = array();
        $idl = implode(',', array_map(function ($r) { return (int)$r['id']; }, $reqs));
        foreach (hrd_q("SELECT request_id, $day_cols FROM $day_tbl WHERE del=1 AND request_id IN ($idl)") as $d)
            foreach (array($d['a1'], $d['a2']) as $a) { $a = strtoupper(trim((string)$a)); if ($a !== '') $alloc[$d['request_id']][$a] = ($alloc[$d['request_id']][$a] ?? 0) + 0.5; }
        foreach ($reqs as &$r) { $r['alloc'] = $alloc[$r['id']] ?? array(); $r['requested'] = hrd_requested_label($kind, $r['requested']); }
        unset($r);
    }
    return $reqs;
}

function hrd_requested_label($kind, $raw)
{
    if ($kind === 'pre') { $t = trim((string)$raw); $p = explode(':', $t); return (strtoupper(trim($p[0])) === 'OD') ? 'OD' : ($t === '' ? '(blank)' : $t); }
    list($opt, $stype) = array_pad(explode('|', (string)$raw, 2), 2, '');
    if ($opt === 'la') return 'Late'; if ($opt === 'pe') return 'Permission';
    $p = explode(':', trim($stype)); return (strtoupper(trim($p[0])) === 'OD') ? 'OD' : (trim($stype) === '' ? '(blank)' : trim($stype));
}

function hrd_status_name($s) { return array(0 => 'Pending', 1 => 'Approved', 2 => 'Rejected', 3 => 'Cancelled')[(int)$s] ?? ('Status ' . (int)$s); }

function hrd_leave_summary($from, $to, $filters = array())
{
    $out = array();
    foreach (array('pre', 'post') as $kind) {
        $reqs = hrd_leave_requests($kind, $from, $to, $filters);
        $s = array('requests' => count($reqs), 'by_status' => array('Pending' => 0, 'Approved' => 0, 'Rejected' => 0, 'Cancelled' => 0), 'deleted_staff' => 0, 'by_type' => array(), 'alloc_days' => array(), 'pending_staff' => 0);
        $pend = array();
        foreach ($reqs as $r) {
            $st = hrd_status_name($r['status']); $s['by_status'][$st] = ($s['by_status'][$st] ?? 0) + 1;
            if ((int)$r['staff_del'] !== 1) $s['deleted_staff']++;
            $s['by_type'][$r['requested']][$st] = ($s['by_type'][$r['requested']][$st] ?? 0) + 1;
            if ((int)$r['status'] <= 1) foreach ($r['alloc'] as $a => $days) $s['alloc_days'][$a] = ($s['alloc_days'][$a] ?? 0) + $days;
            if ((int)$r['status'] === 0) $pend[$r['pk']] = 1;
        }
        $s['pending_staff'] = count($pend);
        ksort($s['by_type']); arsort($s['alloc_days']);
        $out[$kind] = $s;
    }
    return $out;
}

function hrd_leave_detail($kind, $status, $from, $to, $filters = array(), $page = 1, $search = '', $type = '')
{
    if (!in_array($kind, array('pre', 'post'), true)) throw new InvalidArgumentException('Unknown request list.');
    $rows = hrd_leave_requests($kind, $from, $to, $filters);
    if ($status !== '' && $status !== 'all') {
        $want = array('pending' => 0, 'approved' => 1, 'rejected' => 2, 'cancelled' => 3)[$status] ?? null;
        if ($want === null) throw new InvalidArgumentException('Unknown status.');
        $rows = array_values(array_filter($rows, function ($r) use ($want) { return (int)$r['status'] === $want; }));
    }
    if ($type !== '') $rows = array_values(array_filter($rows, function ($r) use ($type) { return $r['requested'] === $type; }));
    $rows = hrd_search($rows, $search, array('code', 'name', 'requested'));
    $prefix = ($kind === 'pre') ? 'LR' : 'DR';
    $list = array_map(function ($r) use ($prefix) {
        $al = array(); foreach ($r['alloc'] as $a => $d) $al[] = $a . ' ' . rtrim(rtrim(number_format($d, 1), '0'), '.');
        return array('ref' => $prefix . $r['request_id'], 'code' => $r['code'] ?? '-', 'name' => (string)($r['name'] ?? '') . ((int)$r['staff_del'] !== 1 ? ' (deleted profile)' : ''),
            'dates' => date('d-m-Y', strtotime($r['from_date'])) . ($r['to_date'] !== $r['from_date'] ? ' to ' . date('d-m-Y', strtotime($r['to_date'])) : ''),
            'requested' => $r['requested'], 'allocation' => $al ? implode(', ', $al) : '-', 'status' => hrd_status_name($r['status']));
    }, $rows);
    $cols = array('ref' => 'Request', 'code' => 'Staff ID', 'name' => 'Name', 'dates' => 'Dates', 'requested' => 'Requested', 'allocation' => 'Stored allocation (days)', 'status' => 'Status');
    $title = (($kind === 'pre') ? 'Pre-Leave' : 'Post-Leave') . ' requests' . ($status !== '' && $status !== 'all' ? ' - ' . ucfirst($status) : '') . ($type !== '' ? ' - ' . $type : '');
    $res = hrd_paginate($title, 'Requests overlapping ' . date('d M Y', strtotime($from)) . ' - ' . date('d M Y', strtotime($to)), $cols, $list, $page);
    $res['action'] = array('label' => 'Open the approval page', 'href' => ($kind === 'pre') ? 'staff_leave_approve.php' : 'staff_defaulter_approve.php');
    return $res;
}

/* ------------------------------------------------------------------ OFF balances (engine figures; nothing recalculated differently) */

function hrd_off_rows($date)
{
    $holders = array();
    foreach (hrd_q("SELECT staff_id FROM staff_hroster WHERE del=1 AND off_cal=1 AND total_working>0") as $r) foreach (explode(',', (string)$r['staff_id']) as $id) if ((int)$id > 0) $holders[(int)$id] = 1;
    foreach (hrd_q("SELECT DISTINCT staff_id FROM att_leave_request_more WHERE del=1 AND off_days>0 UNION SELECT DISTINCT staff_id FROM att_defaulter_more WHERE del=1 AND off_days>0") as $r) $holders[(int)$r['staff_id']] = 1;
    $scope = hrd_scope_ids();
    if ($scope !== null) $holders = array_intersect_key($holders, array_flip($scope));
    $rows = array();
    foreach (array_keys($holders) as $pk) {
        $s = hrd_q("SELECT id, staff_id, TRIM(CONCAT(staff_title,' ',staff_name,' ',staff_initial)) name, att_category FROM staff_profile_tb WHERE id=? AND del=1 AND (releaving_date='0000-00-00' OR releaving_date>?)", 'is', array($pk, $date));
        if (!$s) continue;
        $s = $s[0];
        $al = getAvailableLeave($pk, $date, hrd_lp_time($s['att_category']));
        $earned = (float)hrd_one("SELECT COALESCE(SUM(total_working),0) FROM staff_hroster WHERE del=1 AND off_cal=1 AND from_date>='2026-08-21' AND to_date<=? AND (staff_id=? OR staff_id LIKE ? OR staff_id LIKE ? OR staff_id LIKE ?)", 'sssss', array($date, (string)$pk, "%,$pk", "$pk,%", "%,$pk,%"));
        $pending = (float)hrd_one("SELECT COALESCE(SUM(off_days),0) FROM (SELECT off_days FROM att_leave_request_more WHERE del=1 AND staff_id=? AND status=0 UNION ALL SELECT off_days FROM att_defaulter_more WHERE del=1 AND staff_id=? AND status=0) x", 'ss', array((string)$pk, (string)$pk));
        $approved = (float)hrd_one("SELECT COALESCE(SUM(off_days),0) FROM (SELECT off_days FROM att_leave_request_more WHERE del=1 AND staff_id=? AND status=1 UNION ALL SELECT off_days FROM att_defaulter_more WHERE del=1 AND staff_id=? AND status=1) x", 'ss', array((string)$pk, (string)$pk));
        $rows[] = array('code' => $s['staff_id'], 'name' => $s['name'], 'earned' => $earned, 'used_approved' => $approved, 'used_pending' => $pending, 'available' => $al['a_off']);
    }
    return $rows;
}

function hrd_off_summary($date)
{
    $rows = hrd_off_rows($date);
    $t = array('staff' => count($rows), 'earned' => 0, 'used_approved' => 0, 'used_pending' => 0, 'available' => 0);
    foreach ($rows as $r) { foreach (array('earned', 'used_approved', 'used_pending') as $k) $t[$k] += $r[$k]; if ($r['available'] !== 'Unlimited') $t['available'] += (float)$r['available']; }
    $t['date'] = $date;
    return $t;
}

function hrd_off_detail($date, $page = 1, $search = '')
{
    $rows = hrd_search(hrd_off_rows($date), $search, array('code', 'name'));
    $cols = array('code' => 'Staff ID', 'name' => 'Name', 'earned' => 'Earned (roster ended)', 'used_approved' => 'Used - approved', 'used_pending' => 'Used - pending', 'available' => 'Available');
    $res = hrd_paginate('OFF balances', 'As of ' . date('d M Y', strtotime($date)) . '. Available = getAvailableLeave(); pending requests already use OFF.', $cols, $rows, $page);
    return $res;
}

/* ------------------------------------------------------------------ staff data */

function hrd_staff_quality_metrics()
{
    return array(
        'active' => array('Active staff', function ($s) { return true; }),
        'no_category' => array('No valid staff category', function ($s) { return $s['cat_name'] === null || (int)$s['cat_del'] !== 1; }),
        'no_department' => array('No current department', function ($s) { return $s['dept_name'] === null; }),
        'no_bio' => array('No biometric ID', function ($s) { return trim((string)$s['staff_bio_id']) === ''; }),
        'no_policy' => array('No attendance policy', function ($s) { $p = trim((string)$s['att_category']); return $p === '' || $p === '0'; }),
        'joined_later' => array('Joining date after the selected date', function ($s) { return $s['joined_date'] !== '0000-00-00' && $s['joined_date'] > $GLOBALS['__hrd_date']; }),
    );
}

function hrd_staff_summary($date, $filters = array())
{
    $GLOBALS['__hrd_date'] = $date;
    $staff = hrd_staff($date, $filters);
    $out = array('date' => $date, 'counts' => array(), 'by_category' => array(), 'by_department' => array());
    foreach (hrd_staff_quality_metrics() as $k => $m) $out['counts'][$k] = count(array_filter($staff, $m[1]));
    $c = array(); $d = array();
    foreach ($staff as $s) {
        $cn = ($s['cat_name'] !== null && (int)$s['cat_del'] === 1) ? $s['cat_name'] : '(none)'; $c[$cn] = $c[$cn] ?? array('name' => $cn, 'id' => (int)$s['cat_id'], 'count' => 0); $c[$cn]['count']++;
        $dn = $s['dept_name'] ?? '(none)'; $d[$dn] = $d[$dn] ?? array('name' => $dn, 'id' => (int)$s['dept_id'], 'count' => 0); $d[$dn]['count']++;
    }
    usort($d, function ($a, $b) { return $b['count'] - $a['count']; });
    $out['by_category'] = array_values($c); $out['by_department'] = array_values($d);
    return $out;
}

function hrd_staff_detail($date, $metric, $filters = array(), $page = 1, $search = '')
{
    $GLOBALS['__hrd_date'] = $date;
    $metrics = hrd_staff_quality_metrics();
    if (!isset($metrics[$metric])) throw new InvalidArgumentException('Unknown staff figure.');
    $rows = array_values(array_filter(hrd_staff($date, $filters), $metrics[$metric][1]));
    $list = hrd_search(array_map(function ($s) { return array('code' => $s['staff_id'], 'name' => $s['name'], 'category' => $s['cat_name'] ?? '-', 'department' => $s['dept_name'] ?? '-', 'bio' => trim((string)$s['staff_bio_id']) === '' ? 'missing' : 'yes', 'policy' => trim((string)$s['att_category']) === '' ? 'missing' : $s['att_category']); }, $rows), $search, array('code', 'name', 'category', 'department'));
    return hrd_paginate($metrics[$metric][0], 'Active on ' . date('d M Y', strtotime($date)), array('code' => 'Staff ID', 'name' => 'Name', 'category' => 'Category', 'department' => 'Department', 'bio' => 'Biometric ID', 'policy' => 'Attendance policy'), $list, $page);
}

/* ------------------------------------------------------------------ trends (SQL counts; raw biometric punches, not engine statuses) */

function hrd_trends($from, $to)
{
    $days = array(); for ($d = $from; $d <= $to; $d = date('Y-m-d', strtotime("$d +1 day"))) $days[$d] = array('date' => $d, 'punched' => null, 'pre_leave' => 0, 'post_leave' => 0);
    // each day is read from the table the attendance engine reads it from (getBiomericAtt: year + 4-month block); the tables overlap at their
    // edges in the data, so each table is asked only for its own days
    $tables = array(); foreach (array_keys($days) as $d) { $tb = 'punchtimedetails_' . date('Y', strtotime($d)) . ceil(date('n', strtotime($d)) / 4); $tables[$tb][0] = $tables[$tb][0] ?? $d; $tables[$tb][1] = $d; }
    foreach ($tables as $tbl => $span) {
        list($from_t, $to_t) = $span;
        if (!hrd_one("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?", 's', array($tbl))) continue;
        // a staff member's punch carries their biometric ID or '0' + that ID. With an index starting with tktno, the two equality joins (each an
        // index lookup) together give exactly the pairs of the single OR join (same comparisons) - about 40x faster on the local restore. Without
        // such an index the OR join is the quicker of the two, so it is kept for those tables. Both forms return the same counts.
        $tkt_idx = (int)hrd_one("SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name=? AND column_name='tktno' AND seq_in_index=1", 's', array($tbl)) > 0;
        $sc = hrd_scope_sql('S.id');                                   // a scoped account counts only its own staff
        $sql = $tkt_idx
            ? "SELECT d, COUNT(DISTINCT sid) n FROM (
                   SELECT DATE(P.p_date) d, S.id sid FROM staff_profile_tb S JOIN `$tbl` P ON P.tktno=S.staff_bio_id AND P.p_date>=? AND P.p_date<=? WHERE S.del=1 AND TRIM(S.staff_bio_id)<>''$sc
                   UNION ALL
                   SELECT DATE(P.p_date) d, S.id sid FROM staff_profile_tb S JOIN `$tbl` P ON P.tktno=CONCAT('0',S.staff_bio_id) AND P.p_date>=? AND P.p_date<=? WHERE S.del=1 AND TRIM(S.staff_bio_id)<>''$sc
               ) x GROUP BY d"
            : "SELECT DATE(P.p_date) d, COUNT(DISTINCT S.id) n FROM `$tbl` P JOIN staff_profile_tb S ON S.del=1 AND TRIM(S.staff_bio_id)<>'' AND (S.staff_bio_id=P.tktno OR CONCAT('0',S.staff_bio_id)=P.tktno)
               WHERE P.p_date>=? AND P.p_date<=?$sc GROUP BY DATE(P.p_date)";
        $args = $tkt_idx ? array("$from_t 00:00:00", "$to_t 23:59:59", "$from_t 00:00:00", "$to_t 23:59:59") : array("$from_t 00:00:00", "$to_t 23:59:59");
        foreach (hrd_q($sql, str_repeat('s', count($args)), $args) as $r) if (isset($days[$r['d']])) $days[$r['d']]['punched'] = (int)$r['n'];
    }
    $sl = hrd_scope_sql('staff_id');
    foreach (hrd_q("SELECT req_date d, COUNT(DISTINCT staff_id) n FROM att_leave_request_more WHERE del=1 AND status<=1 AND req_date BETWEEN ? AND ?$sl GROUP BY req_date", 'ss', array($from, $to)) as $r) $days[$r['d']]['pre_leave'] = (int)$r['n'];
    foreach (hrd_q("SELECT req_date d, COUNT(DISTINCT staff_id) n FROM att_defaulter_more WHERE del=1 AND status<=1 AND req_date BETWEEN ? AND ?$sl GROUP BY req_date", 'ss', array($from, $to)) as $r) $days[$r['d']]['post_leave'] = (int)$r['n'];
    $coverage = hrd_q("SELECT MIN(req_date) a, MAX(req_date) b FROM att_defaulter_more WHERE del=1")[0];
    return array('daily' => array_values($days), 'coverage' => array('post_leave_from' => $coverage['a'], 'post_leave_to' => $coverage['b']));
}

/* ------------------------------------------------------------------ helpers */

function hrd_search($rows, $search, $cols)
{
    $search = trim((string)$search);
    if ($search === '') return $rows;
    $needle = mb_strtolower(mb_substr($search, 0, 60));
    return array_values(array_filter($rows, function ($r) use ($needle, $cols) { foreach ($cols as $c) if (mb_strpos(mb_strtolower((string)($r[$c] ?? '')), $needle) !== false) return true; return false; }));
}

function hrd_paginate($title, $subtitle, $cols, $rows, $page)
{
    $total = count($rows); $pages = max(1, (int)ceil($total / HRD_PAGE_SIZE)); $page = min(max(1, (int)$page), $pages);
    return array('title' => $title, 'subtitle' => $subtitle, 'columns' => $cols, 'rows' => array_slice($rows, ($page - 1) * HRD_PAGE_SIZE, HRD_PAGE_SIZE), 'total' => $total, 'page' => $page, 'pages' => $pages);
}

function hrd_filter_options()
{
    return array(
        'categories' => hrd_q("SELECT id, category_name name FROM edu_setup_tb WHERE del=1 AND category='Category' ORDER BY category_order"),
        'departments' => hrd_q("SELECT DISTINCT M.id, M.name FROM staff_dept_master M JOIN staff_designation_tb D ON D.department=M.id AND D.del=1 JOIN staff_profile_tb A ON A.id=D.staff_id AND A.del=1 AND A.releaving_date='0000-00-00' WHERE M.del=1 ORDER BY M.name"),
    );
}

/* Business questions the dashboard shows instead of deciding them. */
function hrd_open_decisions()
{
    return array(
        array('topic' => 'Post-Leave in daily leave figures', 'now' => 'Daily leave figures count Pre-Leave only (as the existing dashboard). Post-Leave filed for the date is shown separately.', 'alternative' => 'Count Post-Leave (pending/approved) as leave for the date.', 'changes' => 'Leave, No clock-in breakdown'),
        array('topic' => 'Punches on a non-working day', 'now' => 'Not counted as Clocked in (engine: no punch times on an H day). Shown separately.', 'alternative' => 'Count them as present.', 'changes' => 'Clocked in, Clocked out'),
        array('topic' => 'No clock-in and leave', 'now' => '"No clock-in" includes staff on leave (existing Not Showing). A breakdown shows approved / pending / Post-Leave / no request.', 'alternative' => 'Exclude staff on approved leave from No clock-in.', 'changes' => 'No clock-in'),
        array('topic' => '"Absent"', 'now' => 'Absent is shown as: scheduled, no clock-in and no Pre-Leave or Post-Leave request (pending or approved) for the day. The application had no dashboard definition of absent.', 'alternative' => 'Use the attendance engine status after leave overlays (modifiedAttendance) instead - slower, and pending requests would count differently.', 'changes' => 'Absent'),
        array('topic' => 'Requests of deleted staff profiles', 'now' => 'Counted in request totals (as the approval-page counters) and marked "(deleted profile)" in lists.', 'alternative' => 'Leave them out.', 'changes' => 'Request status counts'),
    );
}
