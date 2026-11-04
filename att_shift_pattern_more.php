<?PHP
/*
 * Rotation Patterns - JSON endpoint of att_shift_pattern.php (Monthly Staff Shift Scheduling, tables of database update 009, menu row of
 * update 009b). Rules: att_shift_pattern_lib.php.
 *
 * Access: a logged-in admin with the LIVE right of att_shift_pattern.php, strict (cis_admin_page_allowed(..., true)): while the page has no
 * enabled menu row only 'Global' accounts pass. Refusals are logged (Denied).
 * Reads (GET, ?action=): options | list | get | usage | preview | history. Writes (POST, action=): create | update | set_active | delete -
 * POST only, with the session CSRF token (cis_plock_csrf_*), each one transaction with a row-version check; every write is recorded in
 * att_shift_audit_log and, as every refused or failed write, in log_tb.
 * Responses: {ok, code, message, data, errors}; HTTP 200 ok, 400 invalid, 401 login, 403 denied / csrf, 404 not found, 405 method,
 * 409 duplicate / conflict / in use / not allowed / inactive, 500 error, 503 database update 009 not applied.
 */
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function cis_spat_respond($http, array $body)
{
    http_response_code($http);
    echo json_encode($body + array('ok' => false, 'code' => '', 'message' => ''), JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    exit;
}

if (empty($_SESSION['empusername_login'])) cis_spat_respond(401, array('code' => 'login', 'message' => 'Please log in again.'));

error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
include('widget.php');
require_once(__DIR__ . '/page_gate.php');
require_once(__DIR__ . '/leave_lock_lib.php');     // the session CSRF token helpers (cis_plock_csrf_*)
require_once(__DIR__ . '/att_shift_pattern_lib.php');

$PAGE = 'att_shift_pattern.php';
$db = $GLOBALS['__CIS_MYSQLI'];
$method = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
$src = $method === 'POST' ? $_POST : $_GET;
$action = (isset($src['action']) && is_string($src['action'])) ? $src['action'] : '';
$reads = array('options', 'list', 'get', 'usage', 'preview', 'history');
$writes = array('create', 'update', 'set_active', 'delete');
$OP = array('create' => 'Create', 'update' => 'Update', 'set_active' => 'Activate', 'delete' => 'Delete');

if (!cis_admin_page_allowed($PAGE, true)) {
    cis_shift_audit('Access', 'Denied', array('method' => $method, 'action' => substr($action, 0, 20)), $PAGE);
    cis_spat_respond(403, array('code' => 'denied', 'message' => 'You do not have access to the Rotation Patterns.'));
}
if (!in_array($action, array_merge($reads, $writes), true)) cis_spat_respond(400, array('code' => 'invalid', 'message' => 'Unknown request.'));
if (in_array($action, $writes, true) && $method !== 'POST') cis_spat_respond(405, array('code' => 'method', 'message' => 'Changes must be sent with POST.'));
if (in_array($action, $reads, true) && $method !== 'GET') cis_spat_respond(405, array('code' => 'method', 'message' => 'Use GET to read.'));
if (!cis_spat_installed($db)) cis_spat_respond(503, array('code' => 'not_installed', 'message' => 'The Rotation Pattern tables are not available (database update 009 has not been applied). Please contact the system administrator.'));
if ($method === 'POST' && !cis_plock_csrf_ok()) {
    cis_shift_audit($OP[$action], 'Failed', array('reason' => 'csrf'), $PAGE);
    cis_spat_respond(403, array('code' => 'csrf', 'message' => 'The form has expired. Please reload the page and try again. Nothing was saved.'));
}

$actor = array('user' => substr((string)$_SESSION['empusername_login'], 0, 70), 'ip' => cis_shift_client_ip(), 'ua' => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
$int = function ($v) { return (is_string($v) && preg_match('/^[1-9][0-9]{0,9}$/', $v)) ? (int)$v : null; };
$date = function ($v) { return (is_string($v) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1])) ? $v : null; };
$fields = function (array $p) { $o = array(); foreach (array('pattern_code', 'pattern_name', 'group_id', 'cycle_days', 'days') as $k) $o[$k] = $p[$k] ?? null; return $o; };
$today = date('Y-m-d');
$id = null;

try {
    switch ($action) {
        case 'options':
            cis_spat_respond(200, array('ok' => true, 'data' => array('groups' => cis_spat_groups($db), 'cycles' => cis_spat_cycles(), 'types' => cis_shift_types(), 'today' => $today)));
        case 'list':
            $st = (isset($_GET['status']) && in_array($_GET['status'], array('all', 'active', 'inactive'), true)) ? $_GET['status'] : 'all';
            $gid = (isset($_GET['group_id']) && $_GET['group_id'] !== '') ? $int($_GET['group_id']) : 0;
            if ($gid === null) cis_spat_respond(400, array('code' => 'invalid', 'message' => 'Unknown shift group.'));
            cis_spat_respond(200, array('ok' => true, 'data' => array('patterns' => cis_spat_list($db, $st, $gid, $today), 'today' => $today)));
        case 'history':
            $id = $int($_GET['id'] ?? null);
            if ($id === null) cis_spat_respond(400, array('code' => 'invalid', 'message' => 'Unknown rotation pattern.'));
            cis_spat_respond(200, array('ok' => true, 'data' => array('history' => cis_spat_history_list($db, $id))));
        case 'get':
        case 'usage':
        case 'preview':
            $id = $int($_GET['id'] ?? null);
            if ($id === null) cis_spat_respond(400, array('code' => 'invalid', 'message' => 'Unknown rotation pattern.'));
            $p = cis_spat_get($db, $id, $today);
            if (!$p) cis_spat_respond(404, array('code' => 'not_found', 'message' => 'The rotation pattern does not exist.'));
            if ($action === 'get') cis_spat_respond(200, array('ok' => true, 'data' => array('pattern' => $p)));
            if ($action === 'usage') {
                $on = (isset($_GET['date']) && $_GET['date'] !== '') ? $date($_GET['date']) : $today;
                if ($on === null) cis_spat_respond(400, array('code' => 'invalid', 'message' => 'Enter the date as YYYY-MM-DD.'));
                cis_spat_respond(200, array('ok' => true, 'data' => cis_spat_usage($db, $id, $on) + array('pattern_code' => $p['pattern_code'], 'usage' => $p['usage'])));
            }
            $anchor = $date($_GET['anchor'] ?? null); $from = $date($_GET['from'] ?? null);
            $off = (isset($_GET['offset']) && is_string($_GET['offset']) && preg_match('/^[0-9]$/', $_GET['offset'])) ? (int)$_GET['offset'] : null;
            $n = (isset($_GET['days']) && is_string($_GET['days']) && preg_match('/^[0-9]{1,2}$/', $_GET['days'])) ? (int)$_GET['days'] : null;
            if ($anchor === null || $from === null || $off === null || $n === null || $n < 7 || $n > 62)
                cis_spat_respond(400, array('code' => 'invalid', 'message' => 'Enter an anchor Monday, a week offset, a start date and 7 to 62 days.'));
            cis_spat_respond(200, array('ok' => true, 'data' => cis_spat_preview($db, $id, $anchor, $off, $from, $n, $today)));

        case 'create':
            $r = cis_spat_create($db, $fields($_POST), $actor, $today);
            cis_shift_audit('Create', 'Successful', array('id' => $r['pattern']['id'], 'batch' => $r['batch'], 'after' => cis_spat_view($r['pattern'])), $PAGE);
            cis_spat_respond(200, array('ok' => true, 'message' => 'Rotation pattern ' . $r['pattern']['pattern_code'] . ' was created.', 'data' => array('pattern' => $r['pattern'])));
        default:
            $id = $int($_POST['id'] ?? null);
            $ver = $int($_POST['row_version'] ?? null);
            if ($id === null || $ver === null) {
                cis_shift_audit($OP[$action], 'Unsuccessful', array('code' => 'invalid', 'reason' => 'id or row_version'), $PAGE);
                cis_spat_respond(400, array('code' => 'invalid', 'message' => 'The request is not complete. Reload the page and try again. Nothing was saved.'));
            }
            if ($action === 'update') {
                $r = cis_spat_update($db, $id, $ver, $fields($_POST), $actor, $today);
                cis_shift_audit('Update', 'Successful', array('id' => $id, 'batch' => $r['batch'], 'before' => cis_spat_view($r['before']), 'after' => cis_spat_view($r['pattern'])), $PAGE);
                $u = $r['pattern']['usage'];
                cis_spat_respond(200, array('ok' => true, 'message' => 'Rotation pattern ' . $r['pattern']['pattern_code'] . ' was saved.' . ($u['current'] + $u['future'] ? ' It is used by ' . ($u['current'] + $u['future']) . ' current or future staff configuration(s): their unscheduled dates follow the new days.' : ''), 'data' => array('pattern' => $r['pattern'])));
            }
            if ($action === 'set_active') {
                $want = $_POST['active'] ?? null;
                if ($want !== '0' && $want !== '1') {
                    cis_shift_audit('Activate', 'Unsuccessful', array('id' => $id, 'code' => 'invalid', 'reason' => 'active'), $PAGE);
                    cis_spat_respond(400, array('code' => 'invalid', 'message' => 'The request is not complete. Nothing was saved.'));
                }
                $r = cis_spat_set_active($db, $id, $ver, $want === '1', $today, $actor);
                if ($r['changed']) cis_shift_audit($want === '1' ? 'Activate' : 'Deactivate', 'Successful', array('id' => $id, 'batch' => $r['batch'], 'before' => cis_spat_view($r['before']), 'after' => cis_spat_view($r['pattern'])), $PAGE);
                cis_spat_respond(200, array('ok' => true, 'message' => 'Rotation pattern ' . $r['pattern']['pattern_code'] . ($r['pattern']['is_active'] ? ' is active.' : ' is inactive.'), 'data' => array('pattern' => $r['pattern'], 'changed' => $r['changed'])));
            }
            $r = cis_spat_delete($db, $id, $ver, $actor, $today);
            cis_shift_audit('Delete', 'Successful', array('id' => $id, 'batch' => $r['batch'], 'before' => cis_spat_view($r['before'])), $PAGE);
            cis_spat_respond(200, array('ok' => true, 'message' => 'Rotation pattern ' . $r['before']['pattern_code'] . ' was deleted.', 'data' => array('deleted' => $id)));
    }
} catch (CisShiftError $e) {
    $http = array('invalid' => 400, 'not_found' => 404, 'duplicate_code' => 409, 'duplicate_name' => 409, 'conflict' => 409, 'in_use' => 409, 'inactive_shift' => 409, 'not_allowed_shift' => 409, 'inactive_group' => 409);
    if (in_array($action, $writes, true)) {
        $op = $action === 'set_active' ? ((($_POST['active'] ?? '') === '1') ? 'Activate' : 'Deactivate') : $OP[$action];
        cis_shift_audit($op, 'Unsuccessful', array('id' => $id, 'code' => $e->kind, 'fields' => array_keys($e->errors)), $PAGE);
    }
    cis_spat_respond($http[$e->kind] ?? 400, array('code' => $e->kind, 'message' => $e->getMessage(), 'errors' => $e->errors));
} catch (Throwable $e) {
    error_log('att_shift_pattern_more.php: ' . get_class($e) . ' ' . $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine());
    if (in_array($action, $writes, true)) cis_shift_audit($OP[$action], 'Unsuccessful', array('id' => $id, 'code' => 'error'), $PAGE);
    cis_spat_respond(500, array('code' => 'error', 'message' => 'The request could not be completed. Nothing was saved. Please try again or contact the system administrator.'));
}
