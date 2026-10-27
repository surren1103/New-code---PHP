<?PHP
/*
 * HR dashboard (new, separate from dashboard.php) - JSON data endpoint (GET only, READ ONLY, NO PAYROLL DATA).
 * Access: hrd_access_allowed() - a logged-in admin with the Dashboard right, and with the New Dashboard right once that menu row exists.
 * Every input is validated here; the page builds the DOM with textContent only.
 */
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
function hrd_fail($code, $msg) { http_response_code($code); echo json_encode(array('ok' => false, 'error' => $msg)); exit; }
if (empty($_SESSION['empusername_login'])) hrd_fail(401, 'Please log in again.');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') hrd_fail(405, 'Only GET is allowed.');

// The batched getAttendance() path (CIS_BATCH_ATTENDANCE) is NOT used: it decides roster days differently from the original engine (the original
// marks a day 'H' when a roster CONFIG covers it but none of the person's roster rows does; the batched path falls back to the normal schedule).
// The dashboard uses the original engine and keeps its results for a day per session (hrd_cached_attendance).
require_once __DIR__ . '/config.php';
date_default_timezone_set(defined('ADMIN_TIME_ZONE') ? ADMIN_TIME_ZONE : 'Asia/Kolkata');
require_once __DIR__ . '/page_gate.php';
require_once __DIR__ . '/hr_dashboard_lib.php';
if (!hrd_access_allowed()) hrd_fail(403, 'You do not have access to the dashboard.');
session_write_close();                       // the attendance figures can take a while: do not block the user's other pages
@set_time_limit(180);                        // one day of attendance runs getAttendance() for every staff member (11-25 s on the local restore)
try { mysqli_query(hrd_db(), 'SET SESSION TRANSACTION READ ONLY'); } catch (Throwable $e) { }

$g = function ($k, $max = 40) { $v = $_GET[$k] ?? ''; return is_string($v) ? mb_substr(trim($v), 0, $max) : ''; };
$action = $g('action');
$filters = array('category' => ctype_digit($g('category')) ? (int)$g('category') : 0, 'department' => ctype_digit($g('department')) ? (int)$g('department') : 0);
$page = ctype_digit($g('page')) ? max(1, (int)$g('page')) : 1;
$search = $g('q', 60);
$preset = in_array($g('preset'), array('today', 'yesterday', 'week', 'month', 'prev_month', 'period', 'custom', 'date'), true) ? $g('preset') : 'today';

/*
 * The attendance engine is the expensive part (one getAttendance() per staff member). Its results for a day are kept per user session, keyed by
 * date only, so every category / department filter reuses them (hrd_engine_results). Cards: today 3 min, past days 30 min. Detail lists use the
 * same snapshot for up to 30 min, so a list always shows the records behind the card the user clicked (no silent recalculation in between).
 * Returns the time the snapshot was computed.
 */
function hrd_cached_attendance($date, $filters, $for_detail = false)
{
    session_start();
    unset($_SESSION['__hrd']);                                                     // the previous per-filter row cache (replaced by this one)
    $hit = $_SESSION['__hrd_eng'][$date] ?? null;
    $ttl = ($for_detail || $date !== date('Y-m-d')) ? 1800 : 180;
    $fresh = $hit && (time() - $hit['t']) < $ttl;
    session_write_close();
    $t = $fresh ? $hit['t'] : time();
    $GLOBALS['__hrd_engine'][$date] = $fresh ? $hit['rows'] : array();
    $n = count($GLOBALS['__hrd_engine'][$date]);
    hrd_attendance_rows($date, $filters);                                          // computes only staff members the snapshot does not hold
    if (!$fresh || count($GLOBALS['__hrd_engine'][$date]) !== $n) {
        session_start();
        foreach (($_SESSION['__hrd_eng'] ?? array()) as $k => $v) if ((time() - $v['t']) > 1800) unset($_SESSION['__hrd_eng'][$k]);
        $_SESSION['__hrd_eng'][$date] = array('t' => $t, 'rows' => $GLOBALS['__hrd_engine'][$date]);
        session_write_close();
    }
    return $t;
}

try {
    $p = hrd_period($preset, $g('from'), $g('to'));          // the whole value is validated (never cut to 10 characters)
    $resp = array('ok' => true, 'period' => $p);
    switch ($action) {
        case 'options':
            $resp['options'] = hrd_filter_options();
            $resp['decisions'] = hrd_open_decisions();
            $resp['period_start_day'] = hrd_payroll_start_day();   // attendance-policy period start day, for date presets only
            break;
        case 'attendance':
            $t = hrd_cached_attendance($p['as_of'], $filters);
            $resp['attendance'] = hrd_attendance_summary($p['as_of'], $filters);
            $resp['attendance']['computed_at'] = date('d-m-Y H:i', $t);
            break;
        case 'summary':
            $resp['leave'] = hrd_leave_summary($p['from'], $p['to'], $filters);
            $resp['staff'] = hrd_staff_summary($p['as_of'], $filters);
            $resp['off'] = hrd_off_summary($p['as_of']);
            break;
        case 'trend':
            $resp['trend'] = hrd_trends($p['from'], $p['to']);
            break;
        case 'detail':
            $section = $g('section');
            if ($section === 'attendance') {
                $t = hrd_cached_attendance($p['as_of'], $filters, true);
                $resp['detail'] = hrd_attendance_detail($p['as_of'], $g('metric'), $filters, $page, $search);
                $resp['detail']['subtitle'] .= ' · figures computed ' . date('d-m-Y H:i', $t);
            }
            elseif ($section === 'leave') $resp['detail'] = hrd_leave_detail($g('kind'), $g('status'), $p['from'], $p['to'], $filters, $page, $search, $g('type', 60));
            elseif ($section === 'staff') $resp['detail'] = hrd_staff_detail($p['as_of'], $g('metric'), $filters, $page, $search);
            elseif ($section === 'off') $resp['detail'] = hrd_off_detail($p['as_of'], $page, $search);
            else hrd_fail(400, 'Unknown section.');
            break;
        default: hrd_fail(400, 'Unknown request.');
    }
    echo json_encode($resp, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
} catch (InvalidArgumentException $e) {
    hrd_fail(400, $e->getMessage());
} catch (Throwable $e) {
    error_log('hr_dashboard_api: ' . $e->getMessage());
    hrd_fail(500, 'The dashboard figures could not be loaded. Please try again.');
}
