<?PHP
/*
 * Shift Groups - JSON endpoint of att_shift_group.php (Monthly Staff Shift Scheduling, database update 009). Rules: att_shift_group_lib.php.
 *
 * Access: a logged-in admin with the LIVE right of att_shift_group.php, strict (cis_admin_page_allowed(..., true)): while the page has no
 * enabled menu row only 'Global' accounts pass. Refusals are logged (Denied).
 * Reads (GET, ?action=): options | list | get | members | history. Writes (POST, action=): create | update | set_active | add_shifts |
 * remove_shift - POST only, with the session CSRF token (cis_plock_csrf_*), each one transaction with a row-version check; every write is
 * recorded in att_shift_audit_log and, as every refused or failed write, in log_tb.
 * Responses: {ok, code, message, data, errors}; HTTP 200 ok, 400 invalid, 401 login, 403 denied / csrf, 404 not found, 405 method,
 * 409 duplicate / conflict / in use / not eligible, 500 error, 503 database update 009 not applied.
 */
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function cis_sgrp_respond($http, array $body)
{
    http_response_code($http);
    echo json_encode($body + array('ok' => false, 'code' => '', 'message' => ''), JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    exit;
}

if (empty($_SESSION['empusername_login'])) cis_sgrp_respond(401, array('code' => 'login', 'message' => 'Please log in again.'));

error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
include('widget.php');
require_once(__DIR__ . '/page_gate.php');
require_once(__DIR__ . '/leave_lock_lib.php');     // the session CSRF token helpers (cis_plock_csrf_*)
require_once(__DIR__ . '/att_shift_group_lib.php');

$PAGE = 'att_shift_group.php';
$db = $GLOBALS['__CIS_MYSQLI'];
$method = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
$src = $method === 'POST' ? $_POST : $_GET;
$action = (isset($src['action']) && is_string($src['action'])) ? $src['action'] : '';
$reads = array('options', 'list', 'get', 'members', 'history');
$writes = array('create', 'update', 'set_active', 'add_shifts', 'remove_shift');
$OP = array('create' => 'Create', 'update' => 'Update', 'set_active' => 'Activate', 'add_shifts' => 'Add shift', 'remove_shift' => 'Remove shift');

if (!cis_admin_page_allowed($PAGE, true)) {
    cis_shift_audit('Access', 'Denied', array('method' => $method, 'action' => substr($action, 0, 20)), $PAGE);
    cis_sgrp_respond(403, array('code' => 'denied', 'message' => 'You do not have access to the Shift Groups.'));
}
if (!in_array($action, array_merge($reads, $writes), true)) cis_sgrp_respond(400, array('code' => 'invalid', 'message' => 'Unknown request.'));
if (in_array($action, $writes, true) && $method !== 'POST') cis_sgrp_respond(405, array('code' => 'method', 'message' => 'Changes must be sent with POST.'));
if (in_array($action, $reads, true) && $method !== 'GET') cis_sgrp_respond(405, array('code' => 'method', 'message' => 'Use GET to read.'));
if (!cis_sgrp_installed($db)) cis_sgrp_respond(503, array('code' => 'not_installed', 'message' => 'The Shift Groups tables are not available (database update 009 has not been applied). Please contact the system administrator.'));
if ($method === 'POST' && !cis_plock_csrf_ok()) {
    cis_shift_audit($OP[$action], 'Failed', array('reason' => 'csrf'), $PAGE);
    cis_sgrp_respond(403, array('code' => 'csrf', 'message' => 'The form has expired. Please reload the page and try again. Nothing was saved.'));
}

$actor = array('user' => substr((string)$_SESSION['empusername_login'], 0, 70), 'ip' => cis_shift_client_ip(), 'ua' => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
$int = function ($v) { return (is_string($v) && preg_match('/^[1-9][0-9]{0,9}$/', $v)) ? (int)$v : null; };
$date = function ($v) { return (is_string($v) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1])) ? $v : null; };
$fields = function (array $p) { $o = array(); foreach (array('group_code', 'group_name', 'dept_id', 'description') as $k) $o[$k] = $p[$k] ?? null; if ($o['description'] === null) $o['description'] = ''; if ($o['dept_id'] === null) $o['dept_id'] = ''; return $o; };
$today = date('Y-m-d');
$id = null;

try {
    switch ($action) {
        case 'options':
            cis_sgrp_respond(200, array('ok' => true, 'data' => array('departments' => cis_shift_departments($db), 'categories' => cis_shift_categories($db), 'types' => cis_shift_types(), 'today' => $today)));
        case 'list':
            $st = (isset($_GET['status']) && in_array($_GET['status'], array('all', 'active', 'inactive'), true)) ? $_GET['status'] : 'all';
            cis_sgrp_respond(200, array('ok' => true, 'data' => array('groups' => cis_sgrp_list($db, $st, $today), 'today' => $today)));
        case 'get':
        case 'members':
        case 'history':
            $id = $int($_GET['id'] ?? null);
            if ($id === null) cis_sgrp_respond(400, array('code' => 'invalid', 'message' => 'Unknown shift group.'));
            $g = cis_sgrp_get($db, $id);
            if (!$g) cis_sgrp_respond(404, array('code' => 'not_found', 'message' => 'The shift group does not exist.'));
            if ($action === 'get') cis_sgrp_respond(200, array('ok' => true, 'data' => array('group' => $g)));
            if ($action === 'history') cis_sgrp_respond(200, array('ok' => true, 'data' => array('history' => cis_sgrp_history_list($db, $id))));
            $on = (isset($_GET['date']) && $_GET['date'] !== '') ? $date($_GET['date']) : $today;
            if ($on === null) cis_sgrp_respond(400, array('code' => 'invalid', 'message' => 'Enter the date as YYYY-MM-DD.'));
            cis_sgrp_respond(200, array('ok' => true, 'data' => cis_sgrp_members($db, $id, $on) + array('group_code' => $g['group_code'])));

        case 'create':
            $r = cis_sgrp_create($db, $fields($_POST), $actor);
            cis_shift_audit('Create', 'Successful', array('id' => $r['group']['id'], 'batch' => $r['batch'], 'after' => cis_sgrp_view($r['group'])), $PAGE);
            cis_sgrp_respond(200, array('ok' => true, 'message' => 'Shift group ' . $r['group']['group_code'] . ' was created.', 'data' => array('group' => $r['group'])));
        default:
            $id = $int($_POST['id'] ?? null);
            $ver = $int($_POST['row_version'] ?? null);
            if ($id === null || $ver === null) {
                cis_shift_audit($OP[$action], 'Unsuccessful', array('code' => 'invalid', 'reason' => 'id or row_version'), $PAGE);
                cis_sgrp_respond(400, array('code' => 'invalid', 'message' => 'The request is not complete. Reload the page and try again. Nothing was saved.'));
            }
            if ($action === 'update') {
                $r = cis_sgrp_update($db, $id, $ver, $fields($_POST), $actor);
                cis_shift_audit('Update', 'Successful', array('id' => $id, 'batch' => $r['batch'], 'before' => cis_sgrp_view($r['before']), 'after' => cis_sgrp_view($r['group'])), $PAGE);
                cis_sgrp_respond(200, array('ok' => true, 'message' => 'Shift group ' . $r['group']['group_code'] . ' was saved.', 'data' => array('group' => $r['group'])));
            }
            if ($action === 'set_active') {
                $want = $_POST['active'] ?? null;
                if ($want !== '0' && $want !== '1') {
                    cis_shift_audit('Activate', 'Unsuccessful', array('id' => $id, 'code' => 'invalid', 'reason' => 'active'), $PAGE);
                    cis_sgrp_respond(400, array('code' => 'invalid', 'message' => 'The request is not complete. Nothing was saved.'));
                }
                $r = cis_sgrp_set_active($db, $id, $ver, $want === '1', $today, $actor);
                if ($r['changed']) cis_shift_audit($want === '1' ? 'Activate' : 'Deactivate', 'Successful', array('id' => $id, 'batch' => $r['batch'], 'before' => cis_sgrp_view($r['before']), 'after' => cis_sgrp_view($r['group'])), $PAGE);
                cis_sgrp_respond(200, array('ok' => true, 'message' => 'Shift group ' . $r['group']['group_code'] . ($r['group']['is_active'] ? ' is active.' : ' is inactive.'), 'data' => array('group' => $r['group'], 'changed' => $r['changed'])));
            }
            if ($action === 'add_shifts') {
                $ids = cis_shift_ids($_POST['shift_ids'] ?? null, 100);
                if ($ids === null) {
                    cis_shift_audit('Add shift', 'Unsuccessful', array('id' => $id, 'code' => 'invalid', 'reason' => 'shift_ids'), $PAGE);
                    cis_sgrp_respond(400, array('code' => 'invalid', 'message' => 'The shift list is not valid. Nothing was saved.', 'errors' => array('shift_ids' => 'Choose shifts from the list.')));
                }
                $r = cis_sgrp_add_shifts($db, $id, $ver, $ids, $actor);
                cis_shift_audit('Add shift', 'Successful', array('id' => $id, 'batch' => $r['batch'], 'added' => $r['added']), $PAGE);
                cis_sgrp_respond(200, array('ok' => true, 'message' => 'Added to ' . $r['group']['group_code'] . ': ' . implode(', ', $r['added']) . '.', 'data' => array('group' => $r['group'])));
            }
            $sid = $int($_POST['shift_id'] ?? null);
            if ($sid === null) {
                cis_shift_audit('Remove shift', 'Unsuccessful', array('id' => $id, 'code' => 'invalid', 'reason' => 'shift_id'), $PAGE);
                cis_sgrp_respond(400, array('code' => 'invalid', 'message' => 'The request is not complete. Nothing was changed.'));
            }
            $r = cis_sgrp_remove_shift($db, $id, $ver, $sid, $actor);
            cis_shift_audit('Remove shift', 'Successful', array('id' => $id, 'batch' => $r['batch'], 'removed' => $r['removed']), $PAGE);
            cis_sgrp_respond(200, array('ok' => true, 'message' => 'Removed ' . $r['removed'] . ' from ' . $r['group']['group_code'] . '.', 'data' => array('group' => $r['group'])));
    }
} catch (CisShiftError $e) {
    $http = array('invalid' => 400, 'not_found' => 404, 'duplicate_code' => 409, 'duplicate_name' => 409, 'duplicate_assignment' => 409, 'conflict' => 409, 'in_use' => 409, 'inactive_shift' => 409, 'ineligible_dept' => 409);
    if (in_array($action, $writes, true)) {
        $op = $action === 'set_active' ? ((($_POST['active'] ?? '') === '1') ? 'Activate' : 'Deactivate') : $OP[$action];
        cis_shift_audit($op, 'Unsuccessful', array('id' => $id, 'code' => $e->kind, 'fields' => array_keys($e->errors)), $PAGE);
    }
    cis_sgrp_respond($http[$e->kind] ?? 400, array('code' => $e->kind, 'message' => $e->getMessage(), 'errors' => $e->errors));
} catch (Throwable $e) {
    error_log('att_shift_group_more.php: ' . get_class($e) . ' ' . $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine());
    if (in_array($action, $writes, true)) cis_shift_audit($OP[$action], 'Unsuccessful', array('id' => $id, 'code' => 'error'), $PAGE);
    cis_sgrp_respond(500, array('code' => 'error', 'message' => 'The request could not be completed. Nothing was saved. Please try again or contact the system administrator.'));
}
