<?PHP
/*
 * Shift Allocation - JSON endpoint (Monthly Staff Shift Scheduling, database update 010). Rules: att_shift_alloc_lib.php (read side) and
 * att_shift_alloc_save_lib.php (save side); this file only parses the request.
 *
 * Access: a logged-in admin with the LIVE right of att_shift_allocation.php, strict (cis_admin_page_allowed(..., true)): while the page has
 * no enabled menu row, or the account no right on it, only 'Global' accounts pass. Refusals are logged (Denied). The account scope
 * (Global: everything; others: the dept_authentication.dept_staff list when populated) is applied by the libraries on every request.
 * Reads (GET, ?action=): departments | grid | process (the PREVIEW of the rotation-pattern prefill / previous-period copy - writes nothing)
 * | published (the published snapshot and every version). Writes (POST, action=): save | publish (att_shift_alloc_publish_lib.php) - POST only,
 * with the session CSRF token (cis_plock_csrf_*), one
 * transaction; every save is recorded in att_shift_audit_log and, as every refused or failed save, in log_tb.
 * Responses: {ok, code, message, data, errors}; HTTP 200 ok, 400 invalid / no change / reason required, 401 login, 403 denied / csrf,
 * 405 method, 409 conflict / period locked or closed / warnings to confirm, 500 error, 503 database update 010 not applied.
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
require_once(__DIR__ . '/att_shift_alloc_save_lib.php');
require_once(__DIR__ . '/att_shift_alloc_publish_lib.php');

$PAGE = 'att_shift_allocation.php';
$db = $GLOBALS['__CIS_MYSQLI'];
$method = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
$src = $method === 'POST' ? $_POST : $_GET;
$action = (isset($src['action']) && is_string($src['action'])) ? $src['action'] : '';
$reads = array('departments', 'grid', 'process', 'published');
$writes = array('save', 'publish');

if (!cis_admin_page_allowed($PAGE, true)) {
    cis_shift_audit('Access', 'Denied', array('method' => $method, 'action' => substr($action, 0, 20)), $PAGE);
    cis_salc_respond(403, array('code' => 'denied', 'message' => 'You do not have access to the Shift Allocation.'));
}
if (!in_array($action, array_merge($reads, $writes), true)) cis_salc_respond(400, array('code' => 'invalid', 'message' => 'Unknown request.'));
if (in_array($action, $writes, true) && $method !== 'POST') cis_salc_respond(405, array('code' => 'method', 'message' => 'Changes must be sent with POST.'));
if (in_array($action, $reads, true) && $method !== 'GET') cis_salc_respond(405, array('code' => 'method', 'message' => 'Use GET to read.'));
if (!cis_salc_installed($db)) cis_salc_respond(503, array('code' => 'not_installed', 'message' => 'The Shift Allocation tables are not available (database update 010 has not been applied). Please contact the system administrator.'));
if ($method === 'POST' && !cis_plock_csrf_ok()) {
    cis_shift_audit($action === 'publish' ? 'Publish' : 'Save', 'Failed', array('reason' => 'csrf'), $PAGE);
    cis_salc_respond(403, array('code' => 'csrf', 'message' => 'The form has expired. Please reload the page and try again. Nothing was saved.'));
}

$actor = array('user' => substr((string)$_SESSION['empusername_login'], 0, 70), 'ip' => cis_shift_client_ip(), 'ua' => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
$today = date('Y-m-d');
$HTTP = array('invalid' => 400, 'no_change' => 400, 'reason_required' => 400, 'denied' => 403, 'not_found' => 404, 'conflict' => 409, 'period_locked' => 409, 'warnings' => 409, 'empty' => 409, 'blocked' => 409, 'not_installed' => 503);

try {
    $scope = cis_salc_scope_session($db);
    switch ($action) {
        case 'departments':
            $ref = cis_salc_month_ref(is_string($_GET['payroll_month'] ?? null) ? $_GET['payroll_month'] : '');
            if ($ref === null) cis_salc_respond(400, array('code' => 'invalid', 'message' => 'Choose a payroll month.'));
            $d = array(); foreach (cis_salc_departments($db, $scope, $ref) as $id => $name) $d[] = array('id' => $id, 'name' => $name);
            cis_salc_respond(200, array('ok' => true, 'data' => array('departments' => $d, 'payroll_month' => $ref, 'today' => $today)));
        case 'grid':
            $dept = (is_string($_GET['dept_id'] ?? null) && preg_match('/^[1-9][0-9]{0,9}$/', $_GET['dept_id'])) ? (int)$_GET['dept_id'] : 0;
            $f = array('q' => is_string($_GET['q'] ?? null) ? substr($_GET['q'], 0, 100) : '', 'group_id' => (is_string($_GET['group_id'] ?? null) && ctype_digit($_GET['group_id'])) ? (int)$_GET['group_id'] : 0,
                'off_day' => is_string($_GET['off_day'] ?? null) ? $_GET['off_day'] : '');
            cis_salc_respond(200, array('ok' => true, 'data' => cis_salc_grid($db, $scope, $dept, is_string($_GET['payroll_month'] ?? null) ? $_GET['payroll_month'] : '', $f, $today)));
        case 'process':          // a PREVIEW only (nothing is written): the user saves it with action=save
            $dept = (is_string($_GET['dept_id'] ?? null) && preg_match('/^[1-9][0-9]{0,9}$/', $_GET['dept_id'])) ? (int)$_GET['dept_id'] : 0;
            $f = array('q' => is_string($_GET['q'] ?? null) ? substr($_GET['q'], 0, 100) : '', 'group_id' => (is_string($_GET['group_id'] ?? null) && ctype_digit($_GET['group_id'])) ? (int)$_GET['group_id'] : 0,
                'off_day' => is_string($_GET['off_day'] ?? null) ? $_GET['off_day'] : '');
            $mode = is_string($_GET['mode'] ?? null) ? $_GET['mode'] : '';
            cis_salc_respond(200, array('ok' => true, 'data' => cis_salc_process($db, $scope, $dept, is_string($_GET['payroll_month'] ?? null) ? $_GET['payroll_month'] : '', $mode, $f, $today)));
        case 'save':
            $r = cis_salc_save($db, $scope, $_POST, $actor, $today);
            cis_shift_audit('Save', 'Successful', array('dept_id' => (int)($_POST['dept_id'] ?? 0), 'payroll_month' => (string)($_POST['payroll_month'] ?? ''), 'inserted' => $r['inserted'], 'updated' => $r['updated'],
                'cleared' => $r['cleared'], 'claimed' => $r['claimed'], 'unit' => $r['unit']['status'], 'batch' => $r['batch']), $PAGE);
            cis_salc_respond(200, array('ok' => true, 'message' => 'Saved.', 'data' => $r));
        case 'published':        // what is published (the snapshot employees / HODs will see) and every version - read only
            $dept = (is_string($_GET['dept_id'] ?? null) && preg_match('/^[1-9][0-9]{0,9}$/', $_GET['dept_id'])) ? (int)$_GET['dept_id'] : 0;
            $ref = cis_salc_month_ref(is_string($_GET['payroll_month'] ?? null) ? $_GET['payroll_month'] : '');
            if ($ref === null || !isset(cis_salc_departments($db, $scope, $ref)[$dept])) cis_salc_respond(400, array('code' => 'invalid', 'message' => 'Choose a department and a payroll month.'));
            cis_salc_respond(200, array('ok' => true, 'data' => array('unit' => cis_salc_unit($db, $dept, $ref), 'published' => cis_salc_published_visible($db, $scope, $dept, $ref), 'versions' => cis_salc_versions($db, $dept, $ref))));
        case 'publish':
            $r = cis_salc_publish($db, $scope, $_POST, $actor, $today);
            cis_shift_audit('Publish', 'Successful', array('dept_id' => (int)($_POST['dept_id'] ?? 0), 'payroll_month' => (string)($_POST['payroll_month'] ?? ''), 'version' => $r['version_no'],
                'content_hash' => $r['content_hash'], 'days' => $r['day_count'], 'batch' => $r['batch']), $PAGE);
            cis_salc_respond(200, array('ok' => true, 'message' => 'Version ' . $r['version_no'] . ' published.', 'data' => $r));
    }
} catch (CisShiftError $e) {
    if (in_array($action, $writes, true)) cis_shift_audit($action === 'publish' ? 'Publish' : 'Save', 'Unsuccessful', array('code' => $e->kind, 'dept_id' => (int)($_POST['dept_id'] ?? 0), 'payroll_month' => substr((string)($_POST['payroll_month'] ?? ''), 0, 10), 'errors' => count($e->errors)), $PAGE);
    cis_salc_respond($HTTP[$e->kind] ?? 400, array('code' => $e->kind, 'message' => $e->getMessage(), 'errors' => $e->errors));
} catch (Throwable $e) {
    error_log('att_shift_allocation_more: ' . get_class($e) . ' at ' . basename($e->getFile()) . ':' . $e->getLine());
    if (in_array($action, $writes, true)) cis_shift_audit($action === 'publish' ? 'Publish' : 'Save', 'Failed', array('reason' => 'error'), $PAGE);
    cis_salc_respond(500, array('code' => 'error', 'message' => 'The request could not be completed. Please contact the system administrator. Nothing was saved.'));
}
