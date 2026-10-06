<?PHP
/*
 * Shared helpers for the Pre-Leave endpoints (pre_leave_options.php, pre_leave_preview.php, pre_leave_submit.php).
 * All leave rules live in ../staff_leave_lib.php (the same code the staff web handler uses). Nothing here decides a leave type.
 *
 * Preview token: random, server-held (in the caller's PHP session, so it cannot be used from another session), bound to the
 * staff member and to the exact intent + calculated plan that were shown, valid for 10 minutes, usable once.
 */
require_once dirname(__DIR__) . '/staff_leave_lib.php';

const PL_TOKEN_TTL = 600;
const PL_PREVIEWS_PER_HOUR = 60;
const PL_LABELS = array('CL' => 'Casual leave', 'EL' => 'Earned leave', 'OD' => 'On duty', 'OFF' => 'Off', 'LOP' => 'Loss of pay');

/** Signed-in, active staff with the Pre-Leave page right; returns array($me, $staff, $lp). */
function pl_context()
{
    $me = api_staff_me();
    api_require_staff_page('leave_request.php');
    $staff = cis_leave_staff(api_db(), $me['staff_id']);
    if (!$staff) api_error(401, 'unauthenticated', 'This account is no longer active.');
    return array($me, $staff, cis_leave_policy($staff));
}

/** Body (JSON object) -> normalised, validated intent. Sends the 422 itself when the input is not acceptable. */
function pl_intent($body, $staff, $lp)
{
    foreach (array('kind', 'od_type', 'mode', 'from_date', 'to_date', 'session', 'reason') as $k) {
        if (isset($body[$k]) && !is_string($body[$k])) {
            api_out(array('ok' => false, 'error' => array('code' => 'validation_error', 'message' => 'Invalid value for ' . $k . '.', 'fields' => array($k => 'Invalid value.'))), 422);
        }
    }
    $mode = ($body['mode'] ?? '') === 'single' ? 'lessone' : (($body['mode'] ?? '') === 'multi' ? 'moreone' : '');
    $n = cis_leave_normalize(array('kind' => $body['kind'] ?? '', 'od_type' => $body['od_type'] ?? '', 'mode' => $mode, 'from' => $body['from_date'] ?? null, 'to' => $body['to_date'] ?? '', 'session' => $body['session'] ?? '', 'reason' => $body['reason'] ?? ''));
    if (!$n['ok']) pl_fields_error($n['fields']);
    $v = cis_leave_validate($staff, $lp, $n['norm'], true);
    if (!$v['ok']) pl_fields_error($v['fields']);
    return $n['norm'];
}

/** cis_leave_* field names -> the API's field names. */
function pl_fields_error($fields)
{
    $map = array('mode' => 'mode', 'kind' => 'kind', 'od_type' => 'od_type', 'from_date' => 'from_date', 'to_date' => 'to_date', 'session' => 'session', 'reason' => 'reason');
    $out = array();
    foreach ($fields as $k => $msg) $out[$map[$k] ?? $k] = $msg;
    api_out(array('ok' => false, 'error' => array('code' => 'validation_error', 'message' => reset($out), 'fields' => $out)), 422);
}

function pl_intent_hash($norm)
{
    return hash('sha256', json_encode(array($norm['kind'], $norm['od_type'], $norm['mode'], $norm['from'], $norm['to'], $norm['session'], $norm['reason'])));
}

/** At most PL_PREVIEWS_PER_HOUR previews per hour per session (previews never touch the database, so the counter is in the session). */
function pl_preview_rate()
{
    $now = time();
    $hits = array_values(array_filter($_SESSION['pl_prev'] ?? array(), function ($t) use ($now) { return $t > $now - 3600; }));
    if (count($hits) >= PL_PREVIEWS_PER_HOUR) {
        header('Retry-After: 600');
        api_error(429, 'too_many_requests', 'Too many previews. Please wait a few minutes.');
    }
    $hits[] = $now;
    $_SESSION['pl_prev'] = $hits;
}

function pl_issue_token($staff_pk, $norm, $plan)
{
    $token = bin2hex(random_bytes(24));
    $store = $_SESSION['pl_tokens'] ?? array();
    $now = time();
    foreach ($store as $h => $t) if ($t['exp'] < $now - 3600) unset($store[$h]);          // forget old entries (keeps the "used" marker for an hour)
    while (count($store) >= 20) { reset($store); unset($store[key($store)]); }
    $store[hash('sha256', $token)] = array('exp' => $now + PL_TOKEN_TTL, 'pk' => (int)$staff_pk, 'intent' => pl_intent_hash($norm), 'fp' => $plan['fingerprint'], 'used' => false);
    $_SESSION['pl_tokens'] = $store;
    return array($token, $now + PL_TOKEN_TTL);
}

/** Validates and burns the token. Returns the plan fingerprint the user confirmed, or sends the error. */
function pl_consume_token($token, $staff_pk, $norm)
{
    if (!is_string($token) || !preg_match('/^[0-9a-f]{48}$/', $token)) api_error(422, 'preview_required', 'Review the request first.');
    $h = hash('sha256', $token);
    $store = $_SESSION['pl_tokens'] ?? array();
    if (!isset($store[$h])) api_error(409, 'preview_invalid', 'This review is not valid. Review the request again.');
    $t = $store[$h];
    if ($t['used']) api_error(409, 'preview_used', 'This review was already used. Review the request again.');
    if ($t['exp'] < time()) {
        unset($store[$h]);
        $_SESSION['pl_tokens'] = $store;
        api_error(409, 'preview_expired', 'This review expired. Review the request again.');
    }
    $store[$h]['used'] = true;     // single use: burned by ANY attempt (a mismatch below counts as tampering), even if the submit later fails
    $_SESSION['pl_tokens'] = $store;
    if ($t['pk'] !== (int)$staff_pk || !hash_equals($t['intent'], pl_intent_hash($norm))) api_error(409, 'preview_mismatch', 'The request changed after the review. Review it again.');
    return $t['fp'];
}

/** Plan as the API returns it (types are the server's decision). */
function pl_plan_json($plan, $classes_by_date)
{
    $days = array();
    foreach ($plan['days'] as $d) {
        $days[] = array('date' => $d['date'], 'weekday' => $d['weekday'], 'session' => $d['session'], 'leave_type' => $d['type'], 'label' => PL_LABELS[$d['type']] ?? $d['type'],
            'classes' => array_map(function ($c) { return array('subject' => $c['subject'], 'detail' => $c['detail'], 'from' => $c['from'], 'to' => $c['to']); }, $classes_by_date[$d['date']] ?? array()));
    }
    $num = function ($v) { return $v === 'Unlimited' ? 'Unlimited' : (is_numeric($v) ? $v + 0 : $v); };
    return array('days' => $days,
        'taken' => array('CL' => $plan['taken']['CL'] + 0, 'EL' => $plan['taken']['EL'] + 0, 'OD' => $plan['taken']['OD'] + 0, 'OFF' => $plan['taken']['OFF'] + 0, 'LOP' => $plan['taken']['LOP'] + 0,
            'total' => $plan['taken']['CL'] + $plan['taken']['EL'] + $plan['taken']['OD'] + $plan['taken']['OFF'] + $plan['taken']['LOP']),
        'available' => array('CL' => $num($plan['available']['CL']), 'EL' => $num($plan['available']['EL']), 'OD' => $num($plan['available']['OD']), 'OFF' => $num($plan['available']['OFF'])));
}
