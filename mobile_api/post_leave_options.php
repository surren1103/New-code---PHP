<?PHP
/*
 * Form data for the native Post-Leave screen: which absences / late arrivals / permissions the staff member may regularise, and what
 * they may choose. Read only (GET). The entry list is built by the same code the web page uses (staff_postleave_lib.php); the server
 * re-derives it on preview and submit, so an entry_id is only a pointer into that list.
 */
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/_post_leave.php';
list($me, $staff, $lp) = ppl_context();
$ts = time();
$days = (int)($lp['defaulter_apply'] + 0);
$entries = array();
foreach (cis_pl_entries(api_db(), $staff, $lp, $ts) as $e) $entries[] = ppl_entry_json($e);
api_out(array('ok' => true, 'today' => date('Y-m-d', $ts), 'server_time' => api_now(),
    'window' => array('days' => $days, 'earliest' => date('Y-m-d', strtotime('-' . $days . ' day', $ts))),
    'entries' => $entries,
    'applications' => array(array('value' => 'Unauthorized', 'label' => 'Unauthorized'), array('value' => 'Others', 'label' => 'Others')),
    'kinds' => ppl_kinds($lp),
    'od_types' => cis_pl_od_types($lp),
    'reason_max_length' => CIS_PL_REASON_MAX));
