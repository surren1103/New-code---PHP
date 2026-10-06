<?PHP
/*
 * Post-Leave SUBMIT. POST only, CSRF header, JSON body = the same intent that was previewed + preview_token.
 * The server RECOMPUTES everything itself (staff_postleave_lib.php, shared with the web): the entry list, the clash checks, the rules and
 * the per-day plan. The client's review is only a confirmation: if the recalculated plan differs from the one the user saw the call
 * fails with 409 preview_stale and writes nothing.
 */
define('API_WRITE', true);
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/_post_leave.php';
list($me, $staff, $lp) = ppl_context();
api_require_csrf();
$body = api_json_body();
$raw = ppl_intent_raw($body);
$fingerprint = ppl_consume_token($body['preview_token'] ?? null, $staff['id'], $raw);
$r = cis_pl_submit(api_db(), $me['staff_id'], $raw['entry_id'], $raw,
    array('ip' => $_SERVER['REMOTE_ADDR'] ?? '', 'user' => $me['staff_id'], 'now' => api_now(), 'log_session' => 0, 'agent' => 'mobile-app ' . ($_SERVER['HTTP_USER_AGENT'] ?? ''), 'strict' => true,
        'permission' => function () { return api_staff_can_any(array(PPL_PAGE)); }),
    $fingerprint);
if (!$r['ok']) ppl_send_failure($r);
api_out(array('ok' => true, 'message' => 'Your Post-Leave request has been submitted.',
    'request' => array('id' => $r['request_pk'], 'receipt_id' => $r['receipt_id'], 'reference' => $r['reference'], 'status' => 0, 'status_label' => 'Pending',
        'entry' => ppl_entry_json(array_merge($r['entry'], array('state' => 'waiting', 'request_pk' => $r['request_pk']))), 'leave_apply' => $r['norm']['leave_apply'], 'kind' => $r['norm']['kind'], 'od_type' => $r['norm']['od_type'], 'reason' => $r['norm']['reason']),
    'plan' => ppl_plan_json($r['plan'], $r['classes_by_date']), 'classes_count' => $r['classes_total']));
