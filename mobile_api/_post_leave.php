<?PHP
/*
 * Shared helpers for the Post-Leave endpoints (post_leave_options.php, post_leave_preview.php, post_leave_submit.php).
 * All rules live in ../staff_postleave_lib.php (the same code the staff web handler submits through). Nothing here decides anything.
 *
 * Preview token: random, held in the caller's PHP session (cannot be used from another session), bound to the staff member and to
 * the exact intent + calculated plan that were shown, valid for 10 minutes, usable once. Session keys differ from Pre-Leave's
 * (ppl_tokens / ppl_prev) so the two modules never share a counter or a token.
 */
require_once dirname(__DIR__) . '/staff_postleave_lib.php';

const PPL_TOKEN_TTL = 600;
const PPL_PREVIEWS_PER_HOUR = 60;
const PPL_PAGE = 'defaulter_request.php';

/** Signed-in, active staff with the Post-Leave page right; returns array($me, $staff, $lp). */
function ppl_context()
{
    $me = api_staff_me();
    api_require_staff_page(PPL_PAGE);
    $staff = cis_leave_staff(api_db(), $me['staff_id']);
    if (!$staff) api_error(401, 'unauthenticated', 'This account is no longer active.');
    return array($me, $staff, cis_leave_policy($staff));
}

function ppl_fields_error($fields)
{
    api_out(array('ok' => false, 'error' => array('code' => 'validation_error', 'message' => reset($fields), 'fields' => $fields)), 422);
}

/** Body (JSON object) -> the intent fields as strings, or the 422. Business validation happens in the library. */
function ppl_intent_raw($body)
{
    $out = array();
    foreach (array('entry_id', 'leave_apply', 'kind', 'od_type', 'reason') as $k) {
        if (isset($body[$k]) && !is_string($body[$k])) ppl_fields_error(array($k => 'Invalid value.'));
        $out[$k] = (string)($body[$k] ?? '');
    }
    return $out;
}

function ppl_intent_hash($raw)
{
    return hash('sha256', json_encode(array($raw['entry_id'], $raw['leave_apply'], $raw['kind'], trim($raw['od_type']), cis_pl_clean_reason($raw['reason']))));
}

/** At most PPL_PREVIEWS_PER_HOUR previews per hour per session (previews never touch the database, so the counter is in the session). */
function ppl_preview_rate()
{
    $now = time();
    $hits = array_values(array_filter($_SESSION['ppl_prev'] ?? array(), function ($t) use ($now) { return $t > $now - 3600; }));
    if (count($hits) >= PPL_PREVIEWS_PER_HOUR) {
        header('Retry-After: 600');
        api_error(429, 'too_many_requests', 'Too many previews. Please wait a few minutes.');
    }
    $hits[] = $now;
    $_SESSION['ppl_prev'] = $hits;
}

function ppl_issue_token($staff_pk, $raw, $plan)
{
    $token = bin2hex(random_bytes(24));
    $store = $_SESSION['ppl_tokens'] ?? array();
    $now = time();
    foreach ($store as $h => $t) if ($t['exp'] < $now - 3600) unset($store[$h]);
    while (count($store) >= 20) { reset($store); unset($store[key($store)]); }
    $store[hash('sha256', $token)] = array('exp' => $now + PPL_TOKEN_TTL, 'pk' => (int)$staff_pk, 'intent' => ppl_intent_hash($raw), 'fp' => $plan['fingerprint'], 'used' => false);
    $_SESSION['ppl_tokens'] = $store;
    return array($token, $now + PPL_TOKEN_TTL);
}

/** Validates and burns the token. Returns the plan fingerprint the user confirmed, or sends the error. */
function ppl_consume_token($token, $staff_pk, $raw)
{
    if (!is_string($token) || !preg_match('/^[0-9a-f]{48}$/', $token)) api_error(422, 'preview_required', 'Review the request first.');
    $h = hash('sha256', $token);
    $store = $_SESSION['ppl_tokens'] ?? array();
    if (!isset($store[$h])) api_error(409, 'preview_invalid', 'This review is not valid. Review the request again.');
    $t = $store[$h];
    if ($t['used']) api_error(409, 'preview_used', 'This review was already used. Review the request again.');
    if ($t['exp'] < time()) {
        unset($store[$h]);
        $_SESSION['ppl_tokens'] = $store;
        api_error(409, 'preview_expired', 'This review expired. Review the request again.');
    }
    $store[$h]['used'] = true;     // single use: burned by ANY attempt (a mismatch below counts as tampering), even if the submit later fails
    $_SESSION['ppl_tokens'] = $store;
    if ($t['pk'] !== (int)$staff_pk || !hash_equals($t['intent'], ppl_intent_hash($raw))) api_error(409, 'preview_mismatch', 'The request changed after the review. Review it again.');
    return $t['fp'];
}

/** The kinds the policy offers for an Absent entry. OD is offered only when the policy defines at least one OD type (the web's submit needs one). */
function ppl_kinds($lp)
{
    $k = array(array('value' => 'Personal', 'label' => 'Personal leave'));
    if (cis_pl_od_types($lp)) $k[] = array('value' => 'OD', 'label' => 'On duty (OD)');
    $k[] = array('value' => 'OFF', 'label' => 'Off');
    return $k;
}

function ppl_entry_json($e)
{
    $sess = array('FN' => 'Forenoon', 'AN' => 'Afternoon');
    return array('entry_id' => $e['entry_id'], 'type' => $e['type'], 'type_label' => CIS_PL_TYPE_LABELS[$e['type']] ?? $e['type'],
        'from_date' => $e['from_date'], 'from_session' => $e['from_session'], 'to_date' => $e['to_date'], 'to_session' => $e['to_session'],
        'label' => date('d-m-Y', strtotime($e['from_date'])) . ' ' . $sess[$e['from_session']] . ($e['from_date'] === $e['to_date'] && $e['from_session'] === $e['to_session'] ? '' : ' to ' . date('d-m-Y', strtotime($e['to_date'])) . ' ' . ($sess[$e['to_session']] ?? '')),
        'state' => $e['state'], 'can_request' => $e['state'] === 'open' && in_array($e['type'], CIS_PL_TYPES, true), 'request_id' => $e['request_pk']);
}

/** Plan as the API returns it (types are the server's decision). */
function ppl_plan_json($plan, $classes_by_date)
{
    $num = function ($v) { return $v === 'Unlimited' ? 'Unlimited' : (is_numeric($v) ? $v + 0 : $v); };
    $days = array();
    foreach ($plan['days'] as $d) {
        $days[] = array('date' => $d['date'], 'weekday' => $d['weekday'], 'session' => $d['session'], 'leave_type' => $d['type'], 'label' => CIS_PL_LABELS[$d['type']] ?? $d['type'],
            'session_time' => $d['session_time'],
            'classes' => array_map(function ($c) { return array('subject' => $c['subject'], 'detail' => $c['detail'], 'from' => $c['from'], 'to' => $c['to']); }, $classes_by_date[$d['date']] ?? array()));
    }
    $t = $plan['taken'];
    return array('days' => $days,
        'taken' => array('CL' => $t['CL'] + 0, 'EL' => $t['EL'] + 0, 'OD' => $t['OD'] + 0, 'OFF' => $t['OFF'] + 0, 'LOP' => $t['LOP'] + 0, 'LATE' => $t['LA'] + 0, 'PERMISSION' => $t['PE'] + 0, 'total' => $t['total'] + 0),
        'available' => array('CL' => $num($plan['available']['CL']), 'EL' => $num($plan['available']['EL']), 'OD' => $num($plan['available']['OD']), 'OFF' => $num($plan['available']['OFF'])));
}

/** cis_pl_submit() failure -> the HTTP answer. */
function ppl_send_failure($r)
{
    switch ($r['code']) {
        case 'validation':
            ppl_fields_error($r['fields'] ?? array('entry_id' => $r['message']));
        case 'entry_not_found':
            ppl_fields_error($r['fields'] ?? array('entry_id' => $r['message']));
        case 'exists':
        case 'conflict':
            api_error(409, 'request_exists', $r['message']);
        case 'no_days':
            api_error(422, 'no_days', 'No days can be recorded for this entry.');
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
        case 'unauthenticated':
            api_error(401, 'unauthenticated', $r['message']);
        case 'forbidden':
            api_error(403, 'forbidden', $r['message']);
        default:
            api_error(500, 'server_error', 'Something went wrong. Please try again.');
    }
}
