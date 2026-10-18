<?PHP
/*
 * Regression test: authentication, authorisation and the sid parameter of staff_salary_setup_more.php (AJAX endpoint and include of staff_salary_setup.php).
 *
 * Bug covered: the endpoint redirected requests without an admin session to "logout" but did not exit, applied no page permission, and put the request
 * value sid into its staff_profile_tb query unescaped. A request without a session therefore received the employee directory (flags 1-3) or an employee's
 * salary form with bank account, IFSC, PAN, PF/UAN and ESI (flag 4).
 * Expected now: no session / expired session / staff-portal or student-portal session only -> nothing emitted; non-Global administrator without the
 * staff_salary_setup.php permission (or with it set to 0) -> nothing emitted (cis_admin_page_gate redirects to welcome.php and exits); Global administrator and
 * non-Global administrator with the permission -> the same output as the committed endpoint (git show HEAD) for valid input; a non-numeric sid -> "No details
 * found" without a query error; the parent page still renders the salary form through its include of the endpoint.
 *
 * Temporary rows: authentication_tb rows for synthetic administrator ids 99991-99993 (unused), snapshotted (journalled) and removed by restore_all() in the
 * shutdown handler, AUTO_INCREMENT reset, audit rows written under this test's user names removed. Optional HTTP part: AUTH_TEST_BASE_URL=http://127.0.0.1:8090.
 * DISPOSABLE database only (name must end in _test). Prints no employee data.   php regression/payroll/staff_salary_endpoint_auth_test.php
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
$EP = 'staff_salary_setup_more.php'; $PAGE = 'staff_salary_setup.php';

$menuId = (int)one("SELECT id FROM basic_admin_menu_tb WHERE del=1 AND menu_enable=1 AND sub_menu_link='$PAGE' ORDER BY id LIMIT 1");
t('fixture: the salary-setup page has an enabled admin menu row (the gate can apply)', $menuId > 0);
$emp = rowsOf("SELECT id, staff_id, staff_name, job_category FROM staff_profile_tb WHERE del=1 AND staff_name!='' AND b_ac_no!='' AND (releaving_date='0000-00-00' OR releaving_date>DATE(NOW())) ORDER BY id LIMIT 1")[0] ?? null;
t('fixture: an active employee with a bank account number exists', $emp !== null);
if (!$emp || !$menuId) { echo "\n$pass passed, $fail failed\n"; exit(1); }
/* markers that must never appear in a denied response; compared in memory only, never printed */
$markers = array_values(array_filter(array((string)$emp['staff_id'], trim((string)$emp['staff_name'])), function ($x) { return strlen($x) >= 3; }));
$fieldNames = array('name="b_ac_no"', 'name="b_ifsc"', 'name="pan_no"', 'name="pf_uan"', 'name="esi_no"', 'name="pf_ac_no"', 'name="b_ac_name"', 'basic_pay');

$U_OK = 99991; $U_NONE = 99992; $U_ZERO = 99993;
t('fixture: the synthetic administrator ids are unused', (int)one("SELECT COUNT(*) FROM authentication_tb WHERE user_id IN ($U_OK,$U_NONE,$U_ZERO)") === 0);
$ai = (int)one("SELECT AUTO_INCREMENT FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='authentication_tb'");
$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb");
echo "INFO authentication_tb checksum before the temporary rows: " . rowsOf("CHECKSUM TABLE authentication_tb")[0]['Checksum'] . "\n";
snapshot('authentication_tb', "user_id IN ($U_OK,$U_NONE,$U_ZERO)");
register_shutdown_function(function () use ($ai) {
    restore_all();
    q("ALTER TABLE authentication_tb AUTO_INCREMENT=$ai");
    q("DELETE FROM log_tb WHERE id>" . (int)$GLOBALS['maxLog'] . " AND log_username LIKE 'auth-test-%'");
});
q("INSERT INTO authentication_tb (user_id, department, menu_id, authentication, created_ip, created_by, updated_ip, updated_by, del) VALUES ($U_OK, 0, $menuId, 1, '127.0.0.1', 'auth-test', '', '', 1)");
q("INSERT INTO authentication_tb (user_id, department, menu_id, authentication, created_ip, created_by, updated_ip, updated_by, del) VALUES ($U_ZERO, 0, $menuId, 0, '127.0.0.1', 'auth-test', '', '', 1)");

/* the four flags and their inputs (search inputs are the fixture's own values, used only inside the requests) */
$cases = array(
    'flag 1 (name search)'     => array('flag' => '1', 'search_str' => substr(trim((string)$emp['staff_name']), 0, 4)),
    'flag 2 (staff id search)' => array('flag' => '2', 'search_str' => (string)$emp['staff_id']),
    'flag 3 (category search)' => array('flag' => '3', 'search_str' => (string)$emp['job_category']),
    'flag 4 (salary form)'     => array('flag' => '4', 'sid' => (string)$emp['id']),
);
function run_ep($ep, $session, $params, $method = 'GET')
{
    $o = array('session' => $session);
    if ($method === 'POST') $o['post'] = $params; else $o['get'] = $params;
    return app_run($ep, $o);
}
function leaks($out)
{
    global $markers, $fieldNames;
    $why = array();
    foreach ($fieldNames as $f) if (stripos($out, $f) !== false) { $why[] = 'salary/bank/ID field'; break; }
    foreach ($markers as $m) if (strpos($out, $m) !== false) { $why[] = 'employee identifier'; break; }
    if (preg_match('/<(table|tr|td|input|option)\b/i', $out)) $why[] = 'HTML data elements';
    return $why;
}
$denied = array(
    'no session'                                => array(),
    'expired session (admin variables cleared)' => array('empusername_login' => '', 'empuserauth_login' => '', 'empuserid_login' => ''),
    'staff-portal session only'                 => array('stclguserid_login' => (string)$emp['id'], 'stclgusername_login' => (string)$emp['staff_id'], 'stclgusername_session_id' => '1'),
    'student-portal session only'               => array('suclgusername_login' => 'auth-test-student', 'suclguserid_login' => '1'),
    'non-Global administrator WITHOUT the permission'     => array('empusername_login' => 'auth-test-none', 'empuserauth_login' => 'Staff', 'empuserid_login' => (string)$U_NONE),
    'non-Global administrator with the permission set to 0' => array('empusername_login' => 'auth-test-zero', 'empuserauth_login' => 'Staff', 'empuserid_login' => (string)$U_ZERO),
);
$allowed = array(
    'Global administrator'                          => array('empusername_login' => 'auth-test-global', 'empuserauth_login' => 'Global', 'empuserid_login' => '0'),
    'non-Global administrator WITH the permission'  => array('empusername_login' => 'auth-test-ok', 'empuserauth_login' => 'Staff', 'empuserid_login' => (string)$U_OK),
);

/* ---- denied: every flag, GET and POST (the endpoint handles GET only; POST must not emit anything either) ---- */
foreach ($denied as $label => $s) foreach ($cases as $cl => $params) foreach (array('GET', 'POST') as $method) {
    $out = run_ep($EP, $s, $params, $method);
    $why = leaks($out);
    t("[$label, $method, $cl]: denied - nothing is emitted", trim($out) === '' && !$why, array('bytes' => strlen($out), 'found' => $why));
}

/* ---- allowed: same output as the committed endpoint for valid input ---- */
$headCopy = 'zz_tmp_auth_head_' . $EP;
file_put_contents("$root/$headCopy", shell_exec('git -C ' . escapeshellarg($root) . ' show HEAD:' . $EP));
register_shutdown_function(function () use ($root, $headCopy) { @unlink("$root/$headCopy"); });
// form_reset is date('His').rand() on every request (double-submit token) - the only per-request value in the output, so it is masked before comparing
$norm = function ($o) { return preg_replace('/name="form_reset" value="[0-9]*"/', 'name="form_reset" value="*"', str_replace("\r", '', $o)); };
foreach ($allowed as $label => $s) foreach ($cases as $cl => $params) {
    $out = run_ep($EP, $s, $params, 'GET');
    t("[$label, GET, $cl]: a non-empty response without PHP errors", trim($out) !== '' && stripos($out, 'Fatal error') === false && stripos($out, 'Warning:') === false, array('bytes' => strlen($out)));
    if ($cl === 'flag 4 (salary form)') t("[$label, GET, $cl]: the salary form with the bank-account field is returned", stripos($out, 'name="b_ac_no"') !== false);
    $ref = run_ep($headCopy, array('empusername_login' => 'auth-test-global', 'empuserauth_login' => 'Global', 'empuserid_login' => '0'), $params, 'GET');
    t("[$label, GET, $cl]: output identical to the committed endpoint (git show HEAD, Global session)", $norm($out) === $norm($ref), array(strlen($out), strlen($ref)));
    $p = run_ep($EP, $s, $params, 'POST');
    t("[$label, POST, $cl]: POST is not handled by the endpoint (empty response, as before)", trim($p) === '', array('bytes' => strlen($p)));
}

/* ---- the sid parameter ---- */
$g = $allowed['Global administrator'];
foreach (array('abc', '12abc', '', '-1') as $sid) {
    $out = run_ep($EP, $g, array('flag' => '4', 'sid' => $sid), 'GET');
    $exp = (int)$sid > 0 && (int)one("SELECT COUNT(*) FROM staff_profile_tb WHERE del=1 AND id=" . (int)$sid) > 0;
    t("flag 4 with synthetic sid '" . $sid . "': " . ($exp ? 'treated as the integer id' : '"No details found", no query error'),
      $exp ? stripos($out, 'name="b_ac_no"') !== false : (strpos($out, 'No details found') !== false && stripos($out, 'error') === false && !leaks(str_replace("<p class='wrong'>No details found...</p>", '', $out))), array('bytes' => strlen($out)));
}

/* ---- search text of flags 1-3 is bound (final batch): quotes and SQL-like text are matched as text only, no SQL error ---- */
$active = "del=1 AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW()))";
foreach (array('single quote' => "zz'q", 'double quote' => 'zz"q', 'quote then OR-clause' => 'zz" OR "1"="1', 'single quote then OR-clause' => "zz' OR '1'='1", 'backslash' => 'zz\\', 'apostrophe only' => "'") as $label => $v) {
    foreach (array('1' => array('staff_name LIKE ?', "%$v%"), '2' => array('staff_id=?', $v), '3' => array('job_category LIKE ?', "%$v%")) as $flag => $c) {
        $out = run_ep($EP, $g, array('flag' => $flag, 'search_str' => $v), 'GET');
        $r = mysqli_execute_query($db, "SELECT COUNT(*) FROM staff_profile_tb WHERE $active AND {$c[0]}", array($c[1])); $exp = $r ? (int)mysqli_fetch_row($r)[0] : -1;
        $got = preg_match_all('/ id="st_[^"]*" class="btn_result/', $out);
        t("flag $flag search [$label]: matched as text only ($exp result(s)), no SQL error", $got === $exp && stripos($out, 'error in your SQL') === false && stripos($out, 'Fatal error') === false, array('results' => $got));
    }
}

/* ---- the parent page still works through its include (POST search + selected employee, no save fields) ---- */
$parent = app_run($PAGE, array('session' => $g, 'post' => array('search_by' => 'staff_id', 'search_input' => (string)$emp['staff_id'], 'st_id' => (string)$emp['id'], 'form_reset' => 'auth' . mt_rand())));
t('parent staff_salary_setup.php (Global): renders the selected salary form through its include of the endpoint, no PHP fatal', stripos($parent, 'name="b_ac_no"') !== false && stripos($parent, 'Fatal error') === false, array('bytes' => strlen($parent)));
$parentDenied = app_run($PAGE, array('session' => $denied['non-Global administrator WITHOUT the permission'], 'post' => array('search_by' => 'staff_id', 'search_input' => (string)$emp['staff_id'], 'st_id' => (string)$emp['id'], 'form_reset' => 'auth' . mt_rand())));
t('parent staff_salary_setup.php (non-Global, no permission): nothing emitted (its own gate)', trim($parentDenied) === '' && !leaks($parentDenied), array('bytes' => strlen($parentDenied)));

/* ---- optional HTTP part (no session) ---- */
$base = getenv('AUTH_TEST_BASE_URL');
if ($base && preg_match('#^http://(127\.0\.0\.1|localhost):\d+$#', $base)) {
    foreach ($cases as $cl => $params) foreach (array('GET', 'POST') as $method) foreach (array(false, true) as $ajax) {
        $q = http_build_query($params);
        $hdr = "Connection: close\r\n" . ($ajax ? "X-Requested-With: XMLHttpRequest\r\n" : '') . ($method === 'POST' ? "Content-Type: application/x-www-form-urlencoded\r\n" : '');
        $ctx = stream_context_create(array('http' => array('method' => $method, 'header' => $hdr, 'content' => $method === 'POST' ? $q : '', 'follow_location' => 0, 'ignore_errors' => true, 'timeout' => 30)));
        $body = @file_get_contents("$base/$EP" . ($method === 'GET' ? "?$q" : ''), false, $ctx);
        $h = isset($http_response_header) ? $http_response_header : array();
        $status = isset($h[0]) && preg_match('#\s(\d{3})\s#', $h[0], $mm) ? (int)$mm[1] : 0;
        $loc = ''; foreach ($h as $line) if (stripos($line, 'Location:') === 0) $loc = trim(substr($line, 9));
        t("HTTP $method [$cl, " . ($ajax ? 'AJAX' : 'direct') . ", no session]: 302 to logout with an empty body", $status === 302 && $loc === 'logout' && (string)$body === '' && !leaks((string)$body), array('status' => $status, 'location' => $loc, 'bytes' => strlen((string)$body)));
    }
} else echo "INFO HTTP part skipped (AUTH_TEST_BASE_URL not set)\n";

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
