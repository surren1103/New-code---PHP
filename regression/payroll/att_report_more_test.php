<?PHP
/*
 * Regression test: teaching_staff_att_report_more.php (one employee of the Staff Attendance "Reports Month" report).
 *
 * The report page asks this endpoint once per employee, one after the other. A single PHP fatal error (HTTP 500) stops the whole report at that
 * employee ("125 of 288 Generated..."). Known cause: getAvailableLeave() threw "Unsupported operand types: string - null" for an employee with an
 * opening-balance row (staff_att_cl) who joined less than a year before the period, when the policy's yearly EL is blank.
 *
 * Checks: the endpoint answers valid JSON with a report row for that employee (Overall and Monthly), also for the blank-yearly-EL employee;
 * it is read-only (repeating it, which the page's Retry does, changes no attendance / leave / payroll table).
 * Host PHP, DISPOSABLE database only (name must end in _test):   php regression/payroll/att_report_more_test.php
 */
require __DIR__ . '/_payroll_test_lib.php';

$crash = (int)(getenv('ARM_STAFF_BLANK_EL') ?: one("SELECT id FROM staff_profile_tb WHERE staff_id='10201' AND del=1"));   // opening-balance row, joined < 1 year ago
$normal = (int)(getenv('ARM_STAFF_OK') ?: one("SELECT id FROM staff_profile_tb WHERE staff_id='10001' AND del=1"));
if (!$crash || !$normal) { fwrite(STDERR, "test employees not found\n"); exit(2); }
$cat = (string)one("SELECT att_category FROM staff_profile_tb WHERE id=$crash");
$yel = one("SELECT yearly_el FROM basic_setup_payroll_tb WHERE id='$cat'");
$f = strtotime('2026-08-26'); $t = strtotime('2026-09-25');
$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb");
register_shutdown_function(function () { global $maxLog; q("DELETE FROM log_tb WHERE id>$maxLog AND log_username='lop-test'"); });

function row($pk, $rtype, $id = 0) { global $f, $t; $out = page('teaching_staff_att_report_more.php', array('fmonth' => $f, 'tmonth' => $t, 'rtype' => $rtype, 'id' => $id, 's_staff' => $pk, 'flag' => 1)); return array($out, json_decode($out, true)); }
function tables() { $o = array(); foreach (array('staff_payroll_tb', 'att_leave_request', 'att_leave_request_more', 'att_defaulter', 'att_defaulter_more', 'att_permission_request', 'staff_att_cl', 'staff_att_transport_tb') as $tb) $o[$tb] = one("SELECT CONCAT(COUNT(*),'/',COALESCE(SUM(CRC32(CONCAT_WS('|',id,del))),0)) FROM $tb"); return $o; }

t('fixture: the employee really is the blank-yearly-EL case (policy yearly EL is blank, opening-balance row exists, joined < 1 year before the period)',
    trim((string)$yel) === '' && (int)one("SELECT COUNT(*) FROM staff_att_cl WHERE staff_id=$crash") > 0 && strtotime((string)one("SELECT joined_date FROM staff_profile_tb WHERE id=$crash")) > strtotime('2025-08-26'),
    array($yel));

$before = tables();
foreach (array('Overall', 'Monthly') as $rt) {
    foreach (array('normal employee' => $normal, 'blank yearly EL employee' => $crash) as $label => $pk) {
        list($raw, $j) = row($pk, $rt, 7);
        t("$rt, $label: valid JSON and a report row (no fatal error)", is_array($j) && isset($j[0]) && strpos($j[0], '<tr>') !== false && stripos($raw, 'Fatal error') === false, substr(strip_tags($raw), 0, 200));
        t("$rt, $label: the row carries the request's entry number (id+1 = 8) and the employee's code", is_array($j) && preg_match('~<td>8</td>\s*<td>' . preg_quote(one("SELECT staff_id FROM staff_profile_tb WHERE id=$pk"), '~') . '</td>~', $j[0] ?? '') === 1);
    }
}
list($again) = row($crash, 'Overall', 7);
list($again2) = row($crash, 'Overall', 7);
t('repeating the same request (the page\'s Retry) gives the identical row and writes nothing to attendance / leave / payroll tables', $again === $again2 && tables() === $before, array(tables(), $before));
list($none, $jn) = row('abc', 'Overall');
t('a non-numeric employee id is refused with an empty row, not an error', is_array($jn) && ($jn[0] ?? 'x') === '');

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
