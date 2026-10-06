<?PHP
/*
 * Staff PIN change (web page: staff/account_edit.php). POST only, JSON body {old_pin, new_pin, confirm_pin}, header X-CSRF-Token.
 * The business rules are the shared service ../staff_pin_lib.php that the web page also uses.
 * Extra protection for the mobile API: right check (account_edit.php), CSRF token, 4-digit validation, and a limit of
 * 5 wrong current-PIN attempts per staff member per 15 minutes. PINs are never logged.
 */
define('API_WRITE', true);
require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/staff_pin_lib.php';

$me = api_staff_me();
api_require_staff_page('account_edit.php');
api_require_csrf();
$b = api_json_body();

$fields = array();
foreach (array('old_pin' => 'Current PIN', 'new_pin' => 'New PIN', 'confirm_pin' => 'Confirm PIN') as $k => $label) {
    if (!isset($b[$k]) || !is_string($b[$k]) || !preg_match('/^[0-9]{4}$/', $b[$k])) $fields[$k] = $label . ' must be exactly 4 digits.';
}
if ($fields) {
    api_out(array('ok' => false, 'error' => array('code' => 'validation_error', 'message' => reset($fields), 'fields' => $fields)), 422);
}

$recent = api_rows('SELECT COUNT(*) AS c FROM staff_log_tb WHERE log_page="pin_change" AND log_status="Incorrect Password" AND log_username=? AND log_timestamp>=?', 'ss', array((string)$me['staff_id'], date('Y-m-d H:i:s', strtotime(api_now() . ' -15 minutes'))));
if ((int)$recent[0]['c'] >= 5) {
    header('Retry-After: 900');
    api_error(429, 'too_many_attempts', 'Too many incorrect attempts. Try again in 15 minutes.');
}

$r = cis_staff_pin_change(api_db(), (int)$me['id'], $b['old_pin'], $b['new_pin'], $b['confirm_pin'], $_SERVER['REMOTE_ADDR'] ?? '', $me['staff_id']);
switch ($r['code']) {
    case 'ok':
        api_staff_log('pin_change', 'Update', 'Successful', $me['staff_id']);
        api_out(array('ok' => true, 'message' => 'PIN changed. Please sign in again with your new PIN.'));
    case 'incorrect_pin':
        api_staff_log('pin_change', 'Update', 'Incorrect Password', $me['staff_id']);
        api_out(array('ok' => false, 'error' => array('code' => 'incorrect_pin', 'message' => 'The current PIN is incorrect.', 'fields' => array('old_pin' => 'The current PIN is incorrect.'))), 422);
    case 'mismatch':
        api_out(array('ok' => false, 'error' => array('code' => 'validation_error', 'message' => 'New PIN and confirmation do not match.', 'fields' => array('confirm_pin' => 'New PIN and confirmation do not match.'))), 422);
    case 'invalid_format':
        api_out(array('ok' => false, 'error' => array('code' => 'validation_error', 'message' => 'The PIN must be exactly 4 digits.')), 422);
    default:
        error_log('mobile_api pin_change: ' . $r['code']);
        api_error(500, 'server_error', 'Something went wrong. Please try again.');
}
