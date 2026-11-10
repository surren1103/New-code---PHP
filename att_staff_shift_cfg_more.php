<?PHP
/*
 * Shift Configuration of an employee - JSON endpoint of the Shift Configuration panel on Edit Profile (staff_profile_edit.php) and of the
 * option lists on New Profile (staff_profile_add.php). Monthly Staff Shift Scheduling, database update 009. Rules:
 * att_staff_shift_cfg_lib.php.
 *
 * Access: a logged-in admin with the LIVE right of the profile page, strict (cis_admin_page_allowed(..., true)):
 *   get | options | history | save | cancel   - an existing employee: Edit Profile (staff_profile_edit.php)
 *   options_new                               - an employee being created: New Profile (staff_profile_add.php)
 * Refusals are logged (Denied). Writes (save, cancel) are POST only with the session CSRF token (cis_plock_csrf_*); each is one transaction
 * with an optimistic state check and is recorded in att_shift_audit_log and, as every refused or failed write, in log_tb.
 * Responses: {ok, code, message, data, errors}; HTTP 200 ok, 400 invalid, 401 login, 403 denied / csrf, 404 not found, 405 method,
 * 409 conflict / overlap / locked / not eligible / acknowledgement needed, 500 error, 503 database update 009 not applied.
 */
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function cis_scfg_respond($http, array $body)
{
    http_response_code($http);
    echo json_encode($body + array('ok' => false, 'code' => '', 'message' => ''), JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    exit;
}

if (empty($_SESSION['empusername_login'])) cis_scfg_respond(401, array('code' => 'login', 'message' => 'Please log in again.'));

error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
include('widget.php');
require_once(__DIR__ . '/page_gate.php');
require_once(__DIR__ . '/att_staff_shift_cfg_lib.php');

$db = $GLOBALS['__CIS_MYSQLI'];
$method = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
$src = $method === 'POST' ? $_POST : $_GET;
$action = (isset($src['action']) && is_string($src['action'])) ? $src['action'] : '';
$reads = array('get', 'options', 'options_new', 'history');
$writes = array('save', 'cancel');
$OP = array('save' => 'Shift configuration', 'cancel' => 'Cancel shift configuration');
$PAGE = $action === 'options_new' ? 'staff_profile_add.php' : 'staff_profile_edit.php';

if (!cis_admin_page_allowed($PAGE, true)) {
    cis_shift_audit('Access', 'Denied', array('method' => $method, 'action' => substr($action, 0, 20), 'what' => 'shift configuration'), $PAGE);
    cis_scfg_respond(403, array('code' => 'denied', 'message' => 'You do not have access to employee shift configurations.'));
}
if (!in_array($action, array_merge($reads, $writes), true)) cis_scfg_respond(400, array('code' => 'invalid', 'message' => 'Unknown request.'));
if (in_array($action, $writes, true) && $method !== 'POST') cis_scfg_respond(405, array('code' => 'method', 'message' => 'Changes must be sent with POST.'));
if (in_array($action, $reads, true) && $method !== 'GET') cis_scfg_respond(405, array('code' => 'method', 'message' => 'Use GET to read.'));
if (!cis_scfg_installed($db)) cis_scfg_respond(503, array('code' => 'not_installed', 'message' => 'Shift configuration is not available (database update 009 has not been applied). Please contact the system administrator.'));
if ($method === 'POST' && !cis_plock_csrf_ok()) {
    cis_shift_audit($OP[$action], 'Failed', array('reason' => 'csrf'), $PAGE);
    cis_scfg_respond(403, array('code' => 'csrf', 'message' => 'The form has expired. Please reload the page and try again. Nothing was saved.'));
}

$actor = array('user' => substr((string)$_SESSION['empusername_login'], 0, 70), 'ip' => cis_shift_client_ip(), 'ua' => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
$int = function ($v) { return (is_string($v) && preg_match('/^[1-9][0-9]{0,9}$/', $v)) ? (int)$v : null; };
$today = date('Y-m-d');
$pk = null;

try {
    if ($action === 'options_new') {
        // an employee being created: department, category and policy as chosen on the form (nothing is stored). The employee has no id yet,
        // so cis_plock_starts_for_staff() (which takes employee ids) cannot be called: the chosen policy row is read with the SAME rules
        // (blank = 1, 1..31 valid, no fallback) only to SHOW the window; the period itself comes from the existing functions
        // (cis_scfg_window), and the save after the employee exists uses cis_plock_starts_for_staff().
        $dept = $int($_GET['dept_id'] ?? null); $cat = $int($_GET['category_id'] ?? null); $pol = $int($_GET['policy_id'] ?? null);
        $date = cis_scfg_date($_GET['date'] ?? '') ?? $today;
        $p = array('payroll_start' => null, 'policy_name' => '', 'day_wise' => 0, 'usable' => false, 'problem' => 'Choose the attendance policy first.');
        if ($pol !== null) {
            $r = cis_shift_rows($db, 'SELECT payroll_type, payroll_start, day_type FROM basic_setup_payroll_tb WHERE id = ? AND del = 1', 'i', array($pol));
            if ($r) {
                $ps = trim((string)$r[0]['payroll_start']); if ($ps === '') $ps = '1';
                $ps = ctype_digit($ps) && (int)$ps >= 1 && (int)$ps <= 31 ? (int)$ps : null;
                $p = array('payroll_start' => $ps, 'policy_name' => (string)$r[0]['payroll_type'], 'day_wise' => (int)$r[0]['day_type'] === 1 ? 1 : 0, 'usable' => $ps !== null && $ps <= 28,
                    'problem' => $ps === null ? 'The attendance policy is invalid.' : ($ps > 28 ? CIS_SCFG_UNSAFE_PERIOD : ''));
            }
        }
        $data = cis_scfg_options($db, $dept !== null ? array($dept) : array(), $cat ?? 0, $date) + array('policy' => $p, 'window' => $p['usable'] ? cis_scfg_window($p['payroll_start'], $today) : null, 'today' => $today);
        cis_scfg_respond(200, array('ok' => true, 'data' => $data));
    }
    $pk = $int($src['staff_pk'] ?? null);
    if ($pk === null) cis_scfg_respond(400, array('code' => 'invalid', 'message' => 'Unknown employee.'));
    $st = cis_scfg_staff($db, $pk);
    if (!$st) cis_scfg_respond(404, array('code' => 'not_found', 'message' => 'The employee does not exist.'));
    switch ($action) {
        case 'get':
            cis_scfg_respond(200, array('ok' => true, 'data' => cis_scfg_get($db, $pk, $today)));
        case 'history':
            cis_scfg_respond(200, array('ok' => true, 'data' => array('history' => cis_scfg_history_list($db, $pk))));
        case 'options':
            $date = (isset($_GET['date']) && $_GET['date'] !== '') ? cis_scfg_date($_GET['date']) : $today;
            if ($date === null) cis_scfg_respond(400, array('code' => 'invalid', 'message' => 'Enter the date as YYYY-MM-DD.'));
            cis_scfg_respond(200, array('ok' => true, 'data' => cis_scfg_options($db, cis_scfg_depts_on($db, $pk, $date), $st['job_category'], $date)));
        case 'save':
            $state = (isset($_POST['state']) && is_string($_POST['state']) && preg_match('/^[0-9a-f]{32}$/', $_POST['state'])) ? $_POST['state'] : null;
            if ($state === null) {
                cis_shift_audit($OP['save'], 'Unsuccessful', array('staff_pk' => $pk, 'code' => 'invalid', 'reason' => 'state'), $PAGE);
                cis_scfg_respond(400, array('code' => 'invalid', 'message' => 'The request is not complete. Reload the page and try again. Nothing was saved.'));
            }
            $in = array(); foreach (array('type', 'effective_from', 'group_id', 'pattern_id', 'anchor', 'offset', 'day_wise_ack', 'reason') as $k) $in[$k] = $_POST[$k] ?? '';
            $r = cis_scfg_save($db, $pk, $state, $in, $actor, $today, $PAGE);
            cis_shift_audit($OP['save'], 'Successful', array('staff_pk' => $pk, 'batch' => $r['batch'], 'after' => cis_scfg_view($r['row']), 'ended' => $r['ended'] ? cis_scfg_view($r['ended']) : null), $PAGE);
            $kept = $r['row']['kind'] === 'REGULAR' ? cis_scfg_planned_from($db, $pk, $r['row']['effective_from']) : 0;   // never deleted: kept, read only
            cis_scfg_respond(200, array('ok' => true, 'message' => 'Shift configuration saved: ' . cis_scfg_label($r['row']) . ' from ' . date('d-m-Y', strtotime($r['row']['effective_from'])) . '.'
                . ($kept ? ' ' . $kept . ' planned duty date(s) from that date are kept as history (not deleted) and can no longer be changed.' : ''), 'data' => cis_scfg_get($db, $pk, $today)));
        default:   // cancel
            $state = (isset($_POST['state']) && is_string($_POST['state']) && preg_match('/^[0-9a-f]{32}$/', $_POST['state'])) ? $_POST['state'] : null;
            $cid = $int($_POST['cfg_id'] ?? null);
            if ($state === null || $cid === null) {
                cis_shift_audit($OP['cancel'], 'Unsuccessful', array('staff_pk' => $pk, 'code' => 'invalid', 'reason' => 'state or cfg_id'), $PAGE);
                cis_scfg_respond(400, array('code' => 'invalid', 'message' => 'The request is not complete. Reload the page and try again. Nothing was changed.'));
            }
            $r = cis_scfg_cancel($db, $pk, $cid, $state, $_POST['reason'] ?? null, $actor, $today, $PAGE);
            cis_shift_audit($OP['cancel'], 'Successful', array('staff_pk' => $pk, 'batch' => $r['batch'], 'cancelled' => cis_scfg_view($r['cancelled']), 'reopened' => $r['reopened']), $PAGE);
            cis_scfg_respond(200, array('ok' => true, 'message' => 'The configuration from ' . date('d-m-Y', strtotime($r['cancelled']['effective_from'])) . ' was cancelled.', 'data' => cis_scfg_get($db, $pk, $today)));
    }
} catch (CisShiftError $e) {
    $http = array('invalid' => 400, 'not_found' => 404, 'not_installed' => 503, 'conflict' => 409, 'overlap' => 409, 'no_change' => 409, 'period_locked' => 409, 'period_unresolved' => 409, 'inactive_shift' => 409,
        'inactive_group' => 409, 'inactive_pattern' => 409, 'pattern_mismatch' => 409, 'ineligible' => 409, 'day_wise_ack' => 409, 'not_cancellable' => 409);
    if (in_array($action, $writes, true)) cis_shift_audit($OP[$action], 'Unsuccessful', array('staff_pk' => $pk, 'code' => $e->kind, 'fields' => array_keys($e->errors)), $PAGE);
    cis_scfg_respond($http[$e->kind] ?? 400, array('code' => $e->kind, 'message' => $e->getMessage(), 'errors' => $e->errors));
} catch (Throwable $e) {
    error_log('att_staff_shift_cfg_more.php: ' . get_class($e) . ' ' . $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine());
    if (in_array($action, $writes, true)) cis_shift_audit($OP[$action], 'Unsuccessful', array('staff_pk' => $pk, 'code' => 'error'), $PAGE);
    cis_scfg_respond(500, array('code' => 'error', 'message' => 'The request could not be completed. Nothing was saved. Please try again or contact the system administrator.'));
}
