<?PHP
/*
 * Pre-Leave SUBMIT. POST only, CSRF header, JSON body = the same intent that was previewed + preview_token.
 * The server RECOMPUTES the plan itself (staff_leave_lib.php, shared with the web); the client's review is only a confirmation:
 * if the recalculated plan differs from the one the user saw the call fails with 409 preview_stale and writes nothing.
 */
define('API_WRITE', true);
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/_pre_leave.php';
list($me, $staff, $lp) = pl_context();
api_require_csrf();
$body = api_json_body();
$norm = pl_intent($body, $staff, $lp);
$fingerprint = pl_consume_token($body['preview_token'] ?? null, $staff['id'], $norm);
$r = cis_leave_submit(api_db(), $staff, $lp, $norm, array('ip' => $_SERVER['REMOTE_ADDR'] ?? '', 'user' => $me['staff_id'], 'now' => api_now(), 'log_session' => 0, 'agent' => 'mobile-app ' . ($_SERVER['HTTP_USER_AGENT'] ?? '')), $fingerprint);
if (!$r['ok']) {
    switch ($r['code']) {
        case 'validation':
            pl_fields_error($r['fields'] ?? array('from_date' => $r['message']));
        case 'conflict':
            api_error(409, 'request_exists', $r['message']);
        case 'no_days':
            api_error(422, 'no_days', 'No leave can be applied for the selected dates. Please choose other dates.');
        case 'no_off':
            api_error(422, 'no_off', $r['message']);
        case 'plan_changed':
            api_error(409, 'preview_stale', $r['message']);
        case 'rate_limited':
            header('Retry-After: 3600');
            api_error(429, 'too_many_requests', $r['message']);
        case 'busy':
            header('Retry-After: 2');
            api_error(503, 'busy', $r['message']);
        case 'period_locked':
        case 'payroll_closed':
        case 'period_unresolved':
            api_error(409, $r['code'], $r['message']);
        case 'period_lock_unverified':
            api_error(503, $r['code'], $r['message']);
        default:
            api_error(500, 'server_error', 'Something went wrong. Please try again.');
    }
}
$out = pl_plan_json($r['plan'], $r['classes_by_date']);
api_out(array('ok' => true, 'message' => 'Your Pre-Leave request has been submitted.',
    'request' => array('id' => $r['request_pk'], 'receipt_id' => $r['receipt_id'], 'reference' => $r['reference'], 'status' => 0, 'status_label' => 'Pending',
        'kind' => $norm['kind'], 'mode' => $norm['mode'] === 'lessone' ? 'single' : 'multi', 'from_date' => $norm['from'], 'to_date' => $norm['to'], 'reason' => $norm['reason']),
    'plan' => $out, 'classes_count' => $r['classes_total']));
