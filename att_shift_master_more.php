<?PHP
/*
 * Shift Master - JSON endpoint of att_shift_master.php (Monthly Staff Shift Scheduling, database update 008).
 *
 * Access: a logged-in admin with the LIVE right of att_shift_master.php, strict (cis_admin_page_allowed(..., true)): while the page has no
 * enabled menu row only 'Global' accounts pass. Refusals are logged (Denied).
 * Reads (GET, ?action=): options | list | get | suggest. Writes (POST, action=): create | update | set_active - POST only, with the session
 * CSRF token (cis_plock_csrf_*), each one transaction; every write and every refused write is logged (log_tb, JSON detail).
 * The parameter is "action" (not "flag": log.php reacts to flag=1 on every GET).
 * Responses: {ok, code, message, data, errors, warnings}; HTTP 200 ok, 400 invalid, 401 login, 403 denied / csrf, 404 not found,
 * 405 method, 409 duplicate / conflict / in use, 500 error, 503 database update 008 not applied.
 */
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function cis_shift_respond($http, array $body)
{
    http_response_code($http);
    echo json_encode($body + array('ok' => false, 'code' => '', 'message' => ''), JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    exit;
}

if (empty($_SESSION['empusername_login'])) cis_shift_respond(401, array('code' => 'login', 'message' => 'Please log in again.'));

error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
include('widget.php');
require_once(__DIR__ . '/page_gate.php');
require_once(__DIR__ . '/leave_lock_lib.php');     // the session CSRF token helpers (cis_plock_csrf_*)
require_once(__DIR__ . '/att_shift_lib.php');

$PAGE = 'att_shift_master.php';
$db = $GLOBALS['__CIS_MYSQLI'];
$method = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
$src = $method === 'POST' ? $_POST : $_GET;
$action = (isset($src['action']) && is_string($src['action'])) ? $src['action'] : '';
$reads = array('options', 'list', 'get', 'suggest');
$writes = array('create', 'update', 'set_active');

if (!cis_admin_page_allowed($PAGE, true)) {
    cis_shift_audit('Access', 'Denied', array('method' => $method, 'action' => substr($action, 0, 20)));
    cis_shift_respond(403, array('code' => 'denied', 'message' => 'You do not have access to the Shift Master.'));
}
if (!in_array($action, array_merge($reads, $writes), true)) cis_shift_respond(400, array('code' => 'invalid', 'message' => 'Unknown request.'));
if (in_array($action, $writes, true) && $method !== 'POST') cis_shift_respond(405, array('code' => 'method', 'message' => 'Changes must be sent with POST.'));
if (in_array($action, $reads, true) && $method !== 'GET') cis_shift_respond(405, array('code' => 'method', 'message' => 'Use GET to read.'));
if (!cis_shift_installed($db)) cis_shift_respond(503, array('code' => 'not_installed', 'message' => 'The Shift Master tables are not available (database update 008 has not been applied). Please contact the system administrator.'));

$OP = array('create' => 'Create', 'update' => 'Update', 'set_active' => 'Activate');
if ($method === 'POST' && !cis_plock_csrf_ok()) {
    cis_shift_audit($OP[$action], 'Failed', array('reason' => 'csrf'));
    cis_shift_respond(403, array('code' => 'csrf', 'message' => 'The form has expired. Please reload the page and try again. Nothing was saved.'));
}

$actor = array('user' => substr((string)$_SESSION['empusername_login'], 0, 70), 'ip' => cis_shift_client_ip());
$int = function ($v) { return (is_string($v) && preg_match('/^[1-9][0-9]{0,9}$/', $v)) ? (int)$v : null; };
$fields = function (array $p) {
    $o = array();
    foreach (array('shift_code', 'shift_name', 'shift_type', 'start_time', 'end_time', 'break_minutes', 'display_color', 'dept_ids', 'category_ids') as $k) $o[$k] = $p[$k] ?? null;
    if ($o['display_color'] === null) $o['display_color'] = '';
    return $o;
};
$id = null;

try {
    switch ($action) {
        case 'options':
            cis_shift_respond(200, array('ok' => true, 'data' => array('types' => cis_shift_types(), 'departments' => cis_shift_departments($db), 'categories' => cis_shift_categories($db))));
        case 'list':
            $st = (isset($_GET['status']) && in_array($_GET['status'], array('all', 'active', 'inactive'), true)) ? $_GET['status'] : 'all';
            cis_shift_respond(200, array('ok' => true, 'data' => array('shifts' => cis_shift_list($db, $st))));
        case 'get':
            $id = $int($_GET['id'] ?? null);
            if ($id === null) cis_shift_respond(400, array('code' => 'invalid', 'message' => 'Unknown shift.'));
            $s = cis_shift_get($db, $id);
            if (!$s) cis_shift_respond(404, array('code' => 'not_found', 'message' => 'The shift does not exist.'));
            cis_shift_respond(200, array('ok' => true, 'data' => array('shift' => $s, 'usage' => cis_shift_usage($db, $id))));
        case 'suggest':
            $ref = (isset($_GET['ref_date']) && is_string($_GET['ref_date']) && $_GET['ref_date'] !== '') ? $_GET['ref_date'] : date('Y-m-d');
            if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $ref, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) cis_shift_respond(400, array('code' => 'invalid', 'message' => 'Enter the reference date as YYYY-MM-DD.'));
            cis_shift_respond(200, array('ok' => true, 'data' => array('ref_date' => $ref, 'suggestions' => cis_shift_suggestions($db, $ref))));

        case 'create':
            $r = cis_shift_create($db, $fields($_POST), $actor, is_string($_POST['source_note'] ?? null) ? $_POST['source_note'] : '');
            cis_shift_audit('Create', 'Successful', array('id' => $r['shift']['id'], 'after' => cis_shift_audit_view($r['shift'])));
            cis_shift_respond(200, array('ok' => true, 'message' => 'Shift ' . $r['shift']['shift_code'] . ' was created.', 'data' => array('shift' => $r['shift']), 'warnings' => $r['warnings']));
        case 'update':
        case 'set_active':
            $id = $int($_POST['id'] ?? null);
            $ver = $int($_POST['row_version'] ?? null);
            if ($id === null || $ver === null) {
                cis_shift_audit($OP[$action], 'Unsuccessful', array('code' => 'invalid', 'reason' => 'id or row_version'));
                cis_shift_respond(400, array('code' => 'invalid', 'message' => 'The request is not complete. Reload the page and try again. Nothing was saved.'));
            }
            if ($action === 'update') {
                $r = cis_shift_update($db, $id, $ver, $fields($_POST), $actor);
                cis_shift_audit('Update', 'Successful', array('id' => $id, 'before' => cis_shift_audit_view($r['before']), 'after' => cis_shift_audit_view($r['shift'])));
                cis_shift_respond(200, array('ok' => true, 'message' => 'Shift ' . $r['shift']['shift_code'] . ' was saved.', 'data' => array('shift' => $r['shift']), 'warnings' => $r['warnings']));
            }
            $want = $_POST['active'] ?? null;
            if ($want !== '0' && $want !== '1') {
                cis_shift_audit('Activate', 'Unsuccessful', array('id' => $id, 'code' => 'invalid', 'reason' => 'active'));
                cis_shift_respond(400, array('code' => 'invalid', 'message' => 'The request is not complete. Nothing was saved.'));
            }
            $r = cis_shift_set_active($db, $id, $ver, $want === '1', $actor);
            if ($r['changed']) cis_shift_audit($want === '1' ? 'Activate' : 'Deactivate', 'Successful', array('id' => $id, 'before' => cis_shift_audit_view($r['before']), 'after' => cis_shift_audit_view($r['shift'])));
            cis_shift_respond(200, array('ok' => true, 'message' => 'Shift ' . $r['shift']['shift_code'] . ($r['shift']['is_active'] ? ' is active.' : ' is inactive.'), 'data' => array('shift' => $r['shift'], 'changed' => $r['changed'])));
    }
} catch (CisShiftError $e) {
    $http = array('invalid' => 400, 'not_found' => 404, 'duplicate_code' => 409, 'duplicate_definition' => 409, 'duplicate_name' => 409, 'conflict' => 409, 'in_use' => 409);
    if (in_array($action, $writes, true)) {
        $op = $action === 'set_active' ? ((($_POST['active'] ?? '') === '1') ? 'Activate' : 'Deactivate') : $OP[$action];
        cis_shift_audit($op, 'Unsuccessful', array('id' => $id, 'code' => $e->kind, 'fields' => array_keys($e->errors)));
    }
    cis_shift_respond($http[$e->kind] ?? 400, array('code' => $e->kind, 'message' => $e->getMessage(), 'errors' => $e->errors));
} catch (Throwable $e) {
    error_log('att_shift_master_more.php: ' . get_class($e) . ' ' . $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine());
    if (in_array($action, $writes, true)) cis_shift_audit($OP[$action], 'Unsuccessful', array('id' => $id, 'code' => 'error'));
    cis_shift_respond(500, array('code' => 'error', 'message' => 'The request could not be completed. Nothing was saved. Please try again or contact the system administrator.'));
}
