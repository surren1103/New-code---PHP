<?PHP
/*
 * Regression test: authentication and authorisation of the two attendance report AJAX endpoints
 *   teaching_staff_att_report_more.php  (page permission: teaching_staff_att_report.php)
 *   staff_att_report_more.php           (page permission: staff_att_report.php)
 *
 * Bug covered: the endpoints redirected requests without an admin session to "logout" but did not exit, so the script went on and the response carried the
 * report row (employee name and attendance) next to the 302. They also applied no page permission, so any signed-in administrator could fetch any report.
 * Expected now: no session / expired session / staff-portal or student-portal session only -> nothing emitted (redirect); non-Global administrator without the
 * report page's permission -> nothing emitted (cis_admin_page_gate redirects to welcome.php and exits); Global administrator and non-Global administrator with
 * the permission -> the report, unchanged (compared with the committed endpoint output from `git show HEAD`). Exception: staff_att_report_more.php
 * "Overall", whose output the Over All date fix changes on purpose (staff_att_report_dates_test.php) - there its summary must equal the Daily report's.
 *
 * In-process part: the endpoints run as child PHP processes with injected sessions (as the other suites do). Optional HTTP part: set AUTH_TEST_BASE_URL
 * (e.g. http://127.0.0.1:8090) to also check status, Location header and empty body over HTTP, with and without X-Requested-With: XMLHttpRequest.
 * Temporary permission rows: authentication_tb rows for three synthetic administrator ids (99991-99993, unused in the data); snapshotted (journalled) and
 * removed by restore_all() in the shutdown handler, AUTO_INCREMENT reset, audit rows written under this test's user names removed.
 * DISPOSABLE database only (name must end in _test). Prints no employee data.   php regression/payroll/att_report_endpoint_auth_test.php
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
$tz = one("SELECT time_zone FROM basic_setup_tb WHERE del=1 LIMIT 1"); if ($tz) date_default_timezone_set($tz);

$EP = array('teaching_staff_att_report_more.php' => 'teaching_staff_att_report.php', 'staff_att_report_more.php' => 'staff_att_report.php');
$menu = array();
foreach ($EP as $ep => $page) $menu[$page] = (int)one("SELECT id FROM basic_admin_menu_tb WHERE del=1 AND menu_enable=1 AND sub_menu_link='" . esc($page) . "' ORDER BY id LIMIT 1");
t('fixture: both report pages have an enabled admin menu row (the gate can apply)', $menu['teaching_staff_att_report.php'] > 0 && $menu['staff_att_report.php'] > 0, $menu);

/* fixture employee (internal id) and markers that must never appear in a denied response; compared in memory only, never printed */
$emp = rowsOf("SELECT id, staff_id, staff_name FROM staff_profile_tb WHERE del=1 AND att_category!='' AND staff_bio_id!='' AND staff_name!='' ORDER BY id LIMIT 1")[0];
$markers = array_filter(array((string)$emp['staff_id'], trim((string)$emp['staff_name'])), function ($x) { return strlen($x) >= 3; });

/* temporary permission rows */
$U_OK = 99991; $U_NONE = 99992; $U_ZERO = 99993;
t('fixture: the synthetic administrator ids are unused', (int)one("SELECT COUNT(*) FROM authentication_tb WHERE user_id IN ($U_OK,$U_NONE,$U_ZERO)") === 0);
$ai = (int)one("SELECT AUTO_INCREMENT FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='authentication_tb'");
$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb");
$csBefore = rowsOf("CHECKSUM TABLE authentication_tb")[0]['Checksum'];
snapshot('authentication_tb', "user_id IN ($U_OK,$U_NONE,$U_ZERO)");
register_shutdown_function(function () use ($ai) {
    restore_all();
    q("ALTER TABLE authentication_tb AUTO_INCREMENT=$ai");
    q("DELETE FROM log_tb WHERE id>" . (int)$GLOBALS['maxLog'] . " AND log_username LIKE 'auth-test-%'");
});
foreach ($menu as $page => $mid) {
    q("INSERT INTO authentication_tb (user_id, department, menu_id, authentication, created_ip, created_by, updated_ip, updated_by, del) VALUES ($U_OK, 0, $mid, 1, '127.0.0.1', 'auth-test', '', '', 1)");
    q("INSERT INTO authentication_tb (user_id, department, menu_id, authentication, created_ip, created_by, updated_ip, updated_by, del) VALUES ($U_ZERO, 0, $mid, 0, '127.0.0.1', 'auth-test', '', '', 1)");
}

function params($mode)
{
    global $emp;
    $mid = strtotime('2026-09-10');
    return array('fmonth' => (string)strtotime('2026-09-01'), 'tmonth' => (string)strtotime('2026-09-07'), 'rtype' => $mode, 'id' => '0', 's_staff' => (string)$emp['id'], 'flag' => '1');
}
function run_ep($ep, $session, $mode, $method = 'GET')
{
    $p = params($mode);
    $o = array('session' => $session);
    if ($method === 'POST') $o['post'] = $p; else $o['get'] = $p;
    return app_run($ep, $o);
}
function leaks($out)
{
    global $markers;
    $why = array();
    if (strpos($out, '<td') !== false) $why[] = 'table cells';
    if (preg_match('/^\s*\[\s*"/', $out)) $why[] = 'JSON report row';
    if (stripos($out, 'name="b_ac_no"') !== false || stripos($out, 'pan_no') !== false) $why[] = 'sensitive form field';
    foreach ($markers as $m) if (strpos($out, $m) !== false) { $why[] = 'employee identifier'; break; }
    return $why;
}
function report_row($out) { $p = strpos($out, '["'); $j = $p === false ? null : json_decode(substr($out, $p), true); return (is_array($j) && isset($j[0]) && is_string($j[0]) && strpos($j[0], '<td') !== false) ? str_replace("\r", '', $j[0]) : null; }

$sessions = array(
    'no session'                                  => array(),
    'expired session (admin variables cleared)'   => array('empusername_login' => '', 'empuserauth_login' => '', 'empuserid_login' => ''),
    'staff-portal session only'                   => array('stclguserid_login' => (string)$emp['id'], 'stclgusername_login' => (string)$emp['staff_id'], 'stclgusername_session_id' => '1'),
    'student-portal session only'                 => array('suclgusername_login' => 'auth-test-student', 'suclguserid_login' => '1'),
    'non-Global administrator WITHOUT the report permission' => array('empusername_login' => 'auth-test-none', 'empuserauth_login' => 'Staff', 'empuserid_login' => (string)$U_NONE),
    'non-Global administrator with the permission set to 0'  => array('empusername_login' => 'auth-test-zero', 'empuserauth_login' => 'Staff', 'empuserid_login' => (string)$U_ZERO),
);
$allowed = array(
    'Global administrator'                               => array('empusername_login' => 'auth-test-global', 'empuserauth_login' => 'Global', 'empuserid_login' => '0'),
    'non-Global administrator WITH the report permission' => array('empusername_login' => 'auth-test-ok', 'empuserauth_login' => 'Staff', 'empuserid_login' => (string)$U_OK),
);

/* ---- denied cases (in-process) ---- */
foreach ($EP as $ep => $page) foreach ($sessions as $label => $s) foreach (array('Daily', 'Overall') as $mode) foreach (array('GET', 'POST') as $method) {
    $t0 = microtime(true); $out = run_ep($ep, $s, $mode, $method); $ms = (microtime(true) - $t0) * 1000;
    $why = leaks($out);
    t("$ep [$label, $method, $mode]: denied - nothing is emitted (no report row, no employee data, no JSON, no sensitive field)", trim($out) === '' && !$why, array('bytes' => strlen($out), 'found' => $why));
}

/* ---- allowed cases: the report is produced and equals the committed endpoint's output ---- */
$head = array();
foreach ($EP as $ep => $page) {
    $src = shell_exec('git -C ' . escapeshellarg($root) . ' show HEAD:' . $ep);
    $copy = 'zz_tmp_auth_head_' . $ep; file_put_contents("$root/$copy", $src); $head[$ep] = $copy;
}
register_shutdown_function(function () use ($head, $root) { foreach ($head as $c) @unlink("$root/$c"); });
foreach ($EP as $ep => $page) foreach ($allowed as $label => $s) foreach (array('Daily', 'Overall') as $mode) foreach (array('GET', 'POST') as $method) {
    $out = run_ep($ep, $s, $mode, $method); $row = report_row($out);
    t("$ep [$label, $method, $mode]: the report row is returned", $row !== null, array('bytes' => strlen($out)));
    if ($label === 'Global administrator' && $ep === 'staff_att_report_more.php' && $mode === 'Overall') {
        $sum = function ($r) { preg_match_all('~<td[^>]*>(.*?)</td>~s', (string)$r, $m); return array_slice(array_map(function ($c) { return trim(strip_tags($c)); }, $m[1]), -12); };   // T.D W.D Pr OD CL EL Le WO Ab La Pe %
        $daily = report_row(run_ep($ep, $s, 'Daily', $method));
        t("$ep [Global, $method, Overall]: summary columns equal the Daily report's (Overall output changed on purpose by the Over All date fix)", $row !== null && $daily !== null && $sum($row) === $sum($daily), array($sum($row), $sum($daily)));
    }
    else if ($label === 'Global administrator') {
        $ref = report_row(run_ep($head[$ep], $s, $mode, $method));
        if ($ref === null) echo "INFO $ep [$mode, $method]: the committed endpoint returns no report row for this case (it ends in the PHP 8 fatal fixed in the working tree); output comparison not possible\n";
        else t("$ep [Global, $method, $mode]: output identical to the committed endpoint (git show HEAD)", $row === $ref, array(strlen((string)$row), strlen($ref)));
    }
}

/* ---- the permission rows did not leak into the non-test data and are removed at exit (verified by the caller with CHECKSUM TABLE) ---- */
echo "INFO authentication_tb checksum before the temporary rows: $csBefore\n";

/* ---- optional HTTP part ---- */
$base = getenv('AUTH_TEST_BASE_URL');
if ($base) {
    if (!preg_match('#^http://(127\.0\.0\.1|localhost):\d+$#', $base)) { t('HTTP base URL must be a local address', false, $base); }
    else foreach ($EP as $ep => $page) foreach (array('Daily', 'Overall') as $mode) foreach (array('GET', 'POST') as $method) foreach (array(false, true) as $ajax) {
        $p = http_build_query(params($mode));
        $hdr = "Connection: close\r\n" . ($ajax ? "X-Requested-With: XMLHttpRequest\r\n" : '') . ($method === 'POST' ? "Content-Type: application/x-www-form-urlencoded\r\n" : '');
        $ctx = stream_context_create(array('http' => array('method' => $method, 'header' => $hdr, 'content' => $method === 'POST' ? $p : '', 'follow_location' => 0, 'ignore_errors' => true, 'timeout' => 30)));
        $body = @file_get_contents("$base/$ep" . ($method === 'GET' ? "?$p" : ''), false, $ctx);
        $h = isset($http_response_header) ? $http_response_header : array();
        $status = isset($h[0]) && preg_match('#\s(\d{3})\s#', $h[0], $mm) ? (int)$mm[1] : 0;
        $loc = ''; foreach ($h as $line) if (stripos($line, 'Location:') === 0) $loc = trim(substr($line, 9));
        $why = leaks((string)$body);
        t("HTTP $method $ep [$mode, " . ($ajax ? 'AJAX' : 'direct') . ", no session]: 302 to logout with an empty body", $status === 302 && $loc === 'logout' && (string)$body === '' && !$why, array('status' => $status, 'location' => $loc, 'bytes' => strlen((string)$body), 'found' => $why));
    }
} else echo "INFO HTTP part skipped (AUTH_TEST_BASE_URL not set)\n";

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
