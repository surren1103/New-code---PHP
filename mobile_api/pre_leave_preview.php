<?PHP
/*
 * Pre-Leave PREVIEW: the server calculates which leave type applies to every date and which classes are affected.
 * READ ONLY: nothing is written to the database (no request, day, task, number or audit rows). POST only, CSRF header, JSON body.
 * The response carries a short-lived single-use token that the submit call must present.
 */
define('API_WRITE', true);
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/_pre_leave.php';
list($me, $staff, $lp) = pl_context();
api_require_csrf();
$body = api_json_body();
pl_preview_rate();
$norm = pl_intent($body, $staff, $lp);
$conflict = cis_leave_find_conflict(api_db(), $staff['id'], $norm);
if ($conflict !== null) api_error(409, 'request_exists', $conflict);
$plan = cis_leave_plan(api_db(), $staff, $lp, $norm);
if (!$plan['ok']) api_error(422, 'no_days', 'No leave can be applied for the selected dates. Please choose other dates.');
if (($plan['notice'] ?? '') !== '') api_error(422, 'no_off', $plan['notice']);
$classes = array();
foreach ($plan['days'] as $d) $classes[$d['date']] = cis_leave_classes(api_db(), $staff['id'], $d['date'], $d['session']);
list($token, $expires) = pl_issue_token($staff['id'], $norm, $plan);
$out = pl_plan_json($plan, $classes);
api_out(array('ok' => true, 'request' => array('kind' => $norm['kind'], 'od_type' => $norm['od_type'], 'mode' => $norm['mode'] === 'lessone' ? 'single' : 'multi', 'from_date' => $norm['from'], 'to_date' => $norm['to'], 'session' => $norm['session'], 'reason' => $norm['reason']),
    'plan' => $out, 'can_submit' => true, 'preview_token' => $token, 'expires_in' => $expires - time()));
