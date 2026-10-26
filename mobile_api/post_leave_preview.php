<?PHP
/*
 * Post-Leave PREVIEW: the server calculates what would be recorded for every date of one entry and which classes are affected.
 * READ ONLY: nothing is written to the database (no request, day, task, number or audit rows). POST only, CSRF header, JSON body:
 * entry_id, leave_apply, kind, od_type, reason - the user's intent only. The response carries a short-lived single-use token that the
 * submit call must present.
 */
define('API_WRITE', true);
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/_post_leave.php';
list($me, $staff, $lp) = ppl_context();
api_require_csrf();
$body = api_json_body();
ppl_preview_rate();
$raw = ppl_intent_raw($body);
$db = api_db();
$entry = cis_pl_find_entry(cis_pl_entries($db, $staff, $lp), $raw['entry_id']);
if (!$entry) ppl_fields_error(array('entry_id' => 'This entry is not available for a Post-Leave request.'));
$v = cis_pl_validate($staff, $lp, $entry, $raw, true);
if (!$v['ok']) ppl_fields_error($v['fields']);
if ($entry['state'] === 'waiting') api_error(409, 'request_exists', 'A request for this entry is already waiting for approval.');
$conflict = cis_pl_find_conflict($db, $staff['id'], $entry);
if ($conflict !== null) api_error(409, 'request_exists', $conflict);
$plan = cis_pl_plan($db, $staff, $lp, $entry, $v['norm']);
if (!$plan['ok']) api_error(422, 'no_days', 'No days can be recorded for this entry.');
if (($plan['notice'] ?? '') !== '') api_error(422, 'no_off', $plan['notice']);
$classes = array();
foreach ($plan['days'] as $d) $classes[$d['date']] = cis_leave_classes($db, $staff['id'], $d['date'], $d['session']);
list($token, $expires) = ppl_issue_token($staff['id'], $raw, $plan);
api_out(array('ok' => true,
    'request' => array('entry' => ppl_entry_json($entry), 'leave_apply' => $v['norm']['leave_apply'], 'kind' => $v['norm']['kind'], 'od_type' => $v['norm']['od_type'], 'reason' => $v['norm']['reason']),
    'plan' => ppl_plan_json($plan, $classes), 'can_submit' => true, 'preview_token' => $token, 'expires_in' => $expires - time()));
