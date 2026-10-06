<?PHP
/*
 * Form data for the native Pre-Leave screen: what the staff member may choose. Read only (GET). Everything is derived from the
 * same policy/calendar code the web page uses (staff_leave_lib.php); the server re-checks all of it on preview and submit.
 */
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/_pre_leave.php';
list($me, $staff, $lp) = pl_context();
$b = cis_leave_bounds($staff, $lp);
// the whole-window holiday scan is the slow part: keep the answer for the signed-in session for 10 minutes
$cache = $_SESSION['pl_calendar'] ?? null;
if (!$cache || $cache['for'] !== $b['lr_start'] . '|' . $b['end'] || $cache['at'] < time() - 600) {
    $cal = cis_leave_calendar($staff, $lp, $b);
    $cache = array('for' => $b['lr_start'] . '|' . $b['end'], 'at' => time(), 'cal' => $cal);
    $_SESSION['pl_calendar'] = $cache;
}
$cal = $cache['cal'];
$first_multi = $b['lr_start'] <= $b['today'] ? cis_leave_add_days($b['today'], 1) : $b['lr_start'];
api_out(array('ok' => true, 'today' => $b['today'], 'server_time' => api_now(),
    'kinds' => array(array('value' => 'Personal', 'label' => 'Personal leave'), array('value' => 'OD', 'label' => 'On duty (OD)'), array('value' => 'OFF', 'label' => 'Off')),
    'od_types' => cis_leave_od_types($lp),
    'modes' => array(array('value' => 'single', 'label' => 'One day (full or half)'), array('value' => 'multi', 'label' => 'More than one day')),
    'sessions' => array(array('value' => 'fullday', 'label' => 'Full day'), array('value' => 'forenoon', 'label' => 'Forenoon'), array('value' => 'afternoon', 'label' => 'Afternoon')),
    'window' => array('single_first' => $b['lr_start'], 'single_last' => $b['end'], 'multi_first' => $first_multi, 'multi_last_start' => $b['end_from'], 'multi_last_end' => $b['end']),
    'non_working_dates' => $cal['holidays'],
    'forenoon_not_available_today' => (bool)($b['morning_hidden'] && $b['lr_start'] === $b['today']),
    'reason_max_length' => CIS_LEAVE_REASON_MAX));
