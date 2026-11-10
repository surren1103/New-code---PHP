<?PHP
/*
 * Shift Allocation - JSON endpoint of the monthly Duty Planning (att_shift_allocation.php). Monthly Staff Shift Scheduling, database
 * updates 012 and 013. Rules: att_staff_shift_lib.php (the same rules as Staff Shift: only ROTATIONAL employees and dates can be planned;
 * Attendance Lock / Payroll Close; never DELETE); this file only parses the request.
 *
 * Access: a logged-in admin with the LIVE right of att_shift_allocation.php, strict (cis_admin_page_allowed(..., true)): while the page has
 * no enabled menu row, or the account no right on it, only 'Global' accounts pass. Refusals are logged (Denied). The account scope (Global:
 * everybody; others: the dept_authentication.dept_staff list when populated) is applied by the library on every request.
 * Reads (GET, ?action=): departments | shifts | grid (the department's Rotational employees x the dates of the payroll period).
 * Writes (POST, action=): plan (the PREVIEW of the changed cells - writes nothing) | save - POST only, with the session CSRF token
 * (cis_plock_csrf_*); a save is one transaction, recorded in att_shift_audit_log (page att_shift_allocation.php) and, as every refused or
 * failed save, in log_tb. Only the grid's cell form (mode = cells) is accepted here.
 * The earlier group-based allocation (att_shift_schedule_day, publication; database updates 010 / 011) is no longer edited: its days are
 * kept and shown read only.
 * Responses: {ok, code, message, data, errors}; HTTP 200 ok, 400 invalid / no change / reason required, 401 login, 403 denied / csrf,
 * 405 method, 409 conflict / period locked, 500 error, 503 database update 012 not applied.
 */
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function cis_salc_respond($http, array $body)
{
    http_response_code($http);
    echo json_encode($body + array('ok' => false, 'code' => '', 'message' => ''), JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    exit;
}

if (empty($_SESSION['empusername_login'])) cis_salc_respond(401, array('code' => 'login', 'message' => 'Please log in again.'));

error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
include('widget.php');
require_once(__DIR__ . '/page_gate.php');
require_once(__DIR__ . '/leave_lock_lib.php');     // the session CSRF token helpers (cis_plock_csrf_*)
require_once(__DIR__ . '/att_staff_shift_lib.php');

$PAGE = 'att_shift_allocation.php';
$db = $GLOBALS['__CIS_MYSQLI'];
$method = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
$src = $method === 'POST' ? $_POST : $_GET;
$action = (isset($src['action']) && is_string($src['action'])) ? $src['action'] : '';
$reads = array('departments', 'shifts', 'grid');
$writes = array('plan', 'save');

if (!cis_admin_page_allowed($PAGE, true)) {
    cis_shift_audit('Access', 'Denied', array('method' => $method, 'action' => substr($action, 0, 20)), $PAGE);
    cis_salc_respond(403, array('code' => 'denied', 'message' => 'You do not have access to the Shift Allocation.'));
}
if (!in_array($action, array_merge($reads, $writes), true)) cis_salc_respond(400, array('code' => 'invalid', 'message' => 'Unknown request.'));
if (in_array($action, $writes, true) && $method !== 'POST') cis_salc_respond(405, array('code' => 'method', 'message' => 'Changes must be sent with POST.'));
if (in_array($action, $reads, true) && $method !== 'GET') cis_salc_respond(405, array('code' => 'method', 'message' => 'Use GET to read.'));
if (!cis_sst_installed($db)) cis_salc_respond(503, array('code' => 'not_installed', 'message' => cis_sst_not_installed()->getMessage()));
if ($method === 'POST' && !cis_plock_csrf_ok()) {
    if ($action === 'save') cis_shift_audit('Save', 'Failed', array('reason' => 'csrf'), $PAGE);
    cis_salc_respond(403, array('code' => 'csrf', 'message' => 'The form has expired. Please reload the page and try again. Nothing was saved.'));
}
if (in_array($action, $writes, true) && ($_POST['mode'] ?? '') !== 'cells') cis_salc_respond(400, array('code' => 'invalid', 'message' => 'Unknown request.'));

$actor = array('user' => substr((string)$_SESSION['empusername_login'], 0, 70), 'ip' => cis_shift_client_ip(), 'ua' => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
$today = date('Y-m-d');
$HTTP = array('invalid' => 400, 'no_change' => 400, 'reason_required' => 400, 'denied' => 403, 'not_found' => 404, 'conflict' => 409, 'period_locked' => 409, 'not_installed' => 503);
$str = function ($k, $max = 100) { return is_string($_GET[$k] ?? null) ? substr($_GET[$k], 0, $max) : ''; };
$id = function ($k) { return (is_string($_GET[$k] ?? null) && preg_match('/^[1-9][0-9]{0,9}$/', $_GET[$k])) ? (int)$_GET[$k] : 0; };

try {
    $scope = cis_salc_scope_session($db);
    switch ($action) {
        case 'departments':
            $d = array(); foreach (cis_sst_departments($db, $scope) as $k => $name) $d[] = array('id' => $k, 'name' => $name);
            cis_salc_respond(200, array('ok' => true, 'data' => array('departments' => $d, 'today' => $today)));
        case 'shifts':           // the active shifts (the choices)
            cis_salc_respond(200, array('ok' => true, 'data' => array('shifts' => (object)cis_sst_shifts_public(cis_sst_shift_map($db, array())))));
        case 'grid':
            cis_salc_respond(200, array('ok' => true, 'data' => cis_sst_grid($db, $scope, $id('dept_id'), $str('payroll_month', 10), $str('q'), $today)));
        case 'plan':
            $in = cis_sst_parse($_POST);
            cis_salc_respond(200, array('ok' => true, 'data' => cis_sst_plan_public(cis_sst_plan($db, $scope, $in, $today))));
        case 'save':
            $r = cis_sst_save($db, $scope, $_POST, $actor, $today, $PAGE);
            cis_shift_audit('Save', 'Successful', array('mode' => 'cells', 'inserted' => $r['inserted'], 'updated' => $r['updated'], 'cleared' => $r['cleared'],
                'employees' => $r['employees'], 'batch' => $r['batch']), $PAGE);
            cis_salc_respond(200, array('ok' => true, 'message' => 'Saved: ' . ($r['inserted'] + $r['updated'] + $r['cleared']) . ' date(s) of ' . $r['employees'] . ' employee(s).', 'data' => $r));
    }
} catch (CisShiftError $e) {
    if ($action === 'save') cis_shift_audit('Save', 'Unsuccessful', array('code' => $e->kind, 'mode' => 'cells'), $PAGE);
    cis_salc_respond($HTTP[$e->kind] ?? 400, array('code' => $e->kind, 'message' => $e->getMessage(), 'errors' => $e->errors));
} catch (Throwable $e) {
    error_log('att_shift_allocation_more: ' . get_class($e) . ' at ' . basename($e->getFile()) . ':' . $e->getLine());
    if ($action === 'save') cis_shift_audit('Save', 'Failed', array('reason' => 'error'), $PAGE);
    cis_salc_respond(500, array('code' => 'error', 'message' => 'The request could not be completed. Please contact the system administrator. Nothing was saved.'));
}
