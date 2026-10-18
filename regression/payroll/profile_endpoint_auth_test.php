<?PHP
/*
 * Regression test: authentication, authorisation and request-derived SQL of the staff / student / alumni profile AJAX endpoints (security batch 2):
 * staff_profile_edit_more.php, staff_profile_export_more.php, staff_careers_profile_edit_more.php, alumni_profile_edit_more.php,
 * student_profile_edit_more.php, student_profile_temp_edit_more.php, student_profile_temp_export_more.php.
 *
 * Bug covered: each endpoint redirected requests without an admin session to "logout" but did not exit, so a request without a session received staff /
 * student / alumni profile data; the sid lookups put the request value into the query unescaped, and the export filters (course_name, academic_year, a_year)
 * were placed in quoted SQL literals unescaped.
 * Expected now: no session / expired session / staff-portal or student-portal session only -> nothing emitted, for every flag, GET and POST.
 * Page permission (cis_admin_page_gate) - parent pages verified from the code:
 *   staff_profile_edit_more.php -> staff_profile_edit.php, staff_profile_export_more.php -> staff_profile_export.php (enabled menus: a non-Global administrator
 *   without the permission, or with it set to 0, gets nothing);
 *   student_profile_edit_more.php -> student_profile_editnew.php, student_profile_temp_export_more.php -> student_profile_temp_export.php (no enabled menu row:
 *   the gate lets every administrator through until a menu row is enabled - asserted here as the current behaviour, reported as an open item);
 *   staff_careers_profile_edit_more.php, alumni_profile_edit_more.php, student_profile_temp_edit_more.php: no page calls them (parent pages are empty stubs /
 *   never trigger the request), so no gate - authentication only.
 * Allowed sessions get the same output as the committed endpoint (git show HEAD) for valid input; synthetic invalid sids and quoted filter values produce no
 * SQL error; the parent pages still render through their include.
 *
 * Temporary rows: authentication_tb rows for synthetic administrator ids 99991-99993 (unused), snapshotted (journalled) and removed by restore_all() in the
 * shutdown handler, AUTO_INCREMENT reset, audit rows written under this test's user names removed. Optional HTTP part: AUTH_TEST_BASE_URL=http://127.0.0.1:8090.
 * DISPOSABLE database only (name must end in _test). Prints no personal data.   php regression/payroll/profile_endpoint_auth_test.php
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);

function active_menu($page) { return (int)one("SELECT id FROM basic_admin_menu_tb WHERE del=1 AND menu_enable=1 AND sub_menu_link='" . esc($page) . "' ORDER BY id LIMIT 1"); }
$mEdit = active_menu('staff_profile_edit.php'); $mExport = active_menu('staff_profile_export.php');
t('fixture: staff_profile_edit.php and staff_profile_export.php have enabled admin menu rows (the gate applies)', $mEdit > 0 && $mExport > 0);
t('fixture: student_profile_editnew.php / student_profile_temp_export.php have no enabled menu row (gate currently lets administrators through)', active_menu('student_profile_editnew.php') === 0 && active_menu('student_profile_temp_export.php') === 0);
$emp = rowsOf("SELECT id, staff_id, staff_name, job_category FROM staff_profile_tb WHERE del=1 AND staff_name!='' AND staff_id!='' AND (releaving_date='0000-00-00' OR releaving_date>DATE(NOW())) ORDER BY id LIMIT 1")[0] ?? null;
$stu = rowsOf("SELECT id, register_no, student_name FROM student_profile_tb WHERE del=1 AND register_no!='' AND student_name!='' ORDER BY id LIMIT 1")[0] ?? null;
$alu = rowsOf("SELECT id, alumni_regno, alumni_name FROM alumni_tb WHERE del=1 AND alumni_regno!='' AND alumni_name!='' ORDER BY id LIMIT 1")[0] ?? null;
t('fixture: an active employee, a student and an alumni record exist', $emp && $stu && $alu);
if (!$emp || !$stu || !$alu || !$mEdit || !$mExport) { echo "\n$pass passed, $fail failed\n"; exit(1); }
/* markers that must never appear in a denied response; compared in memory only, never printed */
$markers = array_values(array_filter(array_map(function ($x) { return trim((string)$x); },
    array($emp['staff_id'], $emp['staff_name'], $stu['register_no'], $stu['student_name'], $alu['alumni_regno'], $alu['alumni_name'])), function ($x) { return strlen($x) >= 3; }));

$U_OK = 99991; $U_NONE = 99992; $U_ZERO = 99993;
t('fixture: the synthetic administrator ids are unused', (int)one("SELECT COUNT(*) FROM authentication_tb WHERE user_id IN ($U_OK,$U_NONE,$U_ZERO)") === 0);
$ai = (int)one("SELECT AUTO_INCREMENT FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='authentication_tb'");
$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb");
echo "INFO authentication_tb checksum before the temporary rows: " . rowsOf("CHECKSUM TABLE authentication_tb")[0]['Checksum'] . "\n";
snapshot('authentication_tb', "user_id IN ($U_OK,$U_NONE,$U_ZERO)");
register_shutdown_function(function () use ($ai) {
    restore_all();
    q("ALTER TABLE authentication_tb AUTO_INCREMENT=$ai");
    // audit rows of this run: its synthetic users, and (against the committed endpoints) the rows staff_profile_export_more.php wrote for requests without a session
    q("DELETE FROM log_tb WHERE id>" . (int)$GLOBALS['maxLog'] . " AND (log_username LIKE 'auth-test-%' OR (log_username='' AND log_page LIKE '%staff_profile_export_more.php%'))");
});
foreach (array($mEdit, $mExport) as $m) {
    q("INSERT INTO authentication_tb (user_id, department, menu_id, authentication, created_ip, created_by, updated_ip, updated_by, del) VALUES ($U_OK, 0, $m, 1, '127.0.0.1', 'auth-test', '', '', 1)");
    q("INSERT INTO authentication_tb (user_id, department, menu_id, authentication, created_ip, created_by, updated_ip, updated_by, del) VALUES ($U_ZERO, 0, $m, 0, '127.0.0.1', 'auth-test', '', '', 1)");
}

/* endpoints: request cases (inputs are the fixtures' own values, used only inside the requests), whether the gate enforces, sid flag */
$staffCases = array(
    'flag 1 (name search)'     => array('flag' => '1', 'search_str' => substr(trim((string)$emp['staff_name']), 0, 4)),
    'flag 2 (staff id search)' => array('flag' => '2', 'search_str' => (string)$emp['staff_id']),
    'flag 3 (category search)' => array('flag' => '3', 'search_str' => (string)$emp['job_category']),
    'flag 4 (profile form)'    => array('flag' => '4', 'sid' => (string)$emp['id']),
);
$EPS = array(
    'staff_profile_edit_more.php' => array('enforced' => true, 'sidFlag' => '4', 'cases' => $staffCases),
    'staff_careers_profile_edit_more.php' => array('enforced' => false, 'sidFlag' => '4', 'cases' => $staffCases),
    'staff_profile_export_more.php' => array('enforced' => true, 'sidFlag' => null, 'cases' => array(
        'flag 1 (export, category)' => array('t' => 'ajax', 'flag' => '1', 'course_name' => (string)$emp['job_category'], 'academic_year' => '', 'list_text' => 'Department,Designation,Category,', 'report_title' => 'auth test', 's_no' => '1', 'header' => '1', 'discontinued' => 'Regular'),
        'flag 1 (export, all)'      => array('t' => 'ajax', 'flag' => '1', 'course_name' => '', 'academic_year' => '', 'list_text' => 'Department,Designation,', 'report_title' => 'auth test', 's_no' => '1', 'header' => '1', 'discontinued' => ''),
    )),
    'student_profile_edit_more.php' => array('enforced' => false, 'sidFlag' => '3', 'cases' => array(
        'flag 1 (register no search)' => array('flag' => '1', 'search_str' => (string)$stu['register_no']),
        'flag 3 (profile form)'       => array('flag' => '3', 'sid' => (string)$stu['id']),
    )),
    'student_profile_temp_edit_more.php' => array('enforced' => false, 'sidFlag' => '3', 'cases' => array(
        'flag 1 (register no search)' => array('flag' => '1', 'search_str' => (string)$stu['register_no']),
        'flag 3 (profile form)'       => array('flag' => '3', 'sid' => '1'),
    )),
    'alumni_profile_edit_more.php' => array('enforced' => false, 'sidFlag' => '3', 'cases' => array(
        'flag 1 (register no search)' => array('flag' => '1', 'search_str' => (string)$alu['alumni_regno']),
        'flag 3 (profile form)'       => array('flag' => '3', 'sid' => (string)$alu['id']),
        'flag 4 (course list)'        => array('flag' => '4', 'a_year' => '2020', 'course_name' => 'B.E'),
    )),
    'student_profile_temp_export_more.php' => array('enforced' => false, 'sidFlag' => null, 'cases' => array(
        'flag 1 (export, all)' => array('t' => 'ajax', 'flag' => '1', 'course_name' => 'All---All', 'search_by' => 'year', 'academic_year' => 'All___', 'list_text' => 'Register No,Name,', 'report_title' => 'auth test', 's_no' => '1', 'header' => '1', 'discontinued' => ''),
    )),
);
function run_ep($ep, $session, $params, $method = 'GET')
{
    $o = array('session' => $session);
    if ($method === 'POST') $o['post'] = $params; else $o['get'] = $params;
    return app_run($ep, $o);
}
function leaks($out)
{
    global $markers;
    $why = array();
    foreach ($markers as $m) if (strpos($out, $m) !== false) { $why[] = 'personal identifier'; break; }
    if (preg_match('/<(table|tr|td|input|option|button)\b/i', $out)) $why[] = 'HTML data elements';
    return $why;
}
function sql_error($out) { return (bool)preg_match('/(Fatal error|You have an error in your SQL|mysqli_sql_exception|Uncaught|Warning:)/i', $out); }
/* masked before comparing with the committed copy: the per-request form_reset token, and the copy's file name / line numbers inside PHP error text
   (this disposable database lacks some tables - student_certificate, student_profile_temp_tb - so both versions can stop with the same error) */
$norm = function ($o) {
    $o = preg_replace('/name="form_reset" value="[0-9]*"/', 'name="form_reset" value="*"', str_replace(array("\r", 'zz_tmp_auth_head_'), '', $o));
    return preg_replace(array('/(\.php)([:(])\d+/', '/on line (<b>)?\d+/'), array('$1$2N', 'on line N'), $o);
};
/* staff_profile_export_more.php orders by FIELD(id, staff_order list): staff not in the list tie, so their row order (and serial numbers) can change between
   two runs of the committed endpoint itself - its output is compared as the sorted set of rows without the serial-number cell, plus the text outside rows */
$normRows = function ($o) use (&$norm) {
    $o = $norm($o);
    preg_match_all('#<tr\b.*?</tr>#s', $o, $m);
    $rows = array_map(function ($r) { return preg_replace("#^(<tr\b[^>]*>\s*)<td[^>]*>\s*\d+\s*</td>#", '$1', $r); }, $m[0]);
    sort($rows);
    return preg_replace('#<tr\b.*?</tr>#s', '', $o) . "\n" . implode("\n", $rows);
};
function missing_table($out) { return (bool)preg_match("/Table '[^']+' doesn't exist/", $out); }
function fatal_other($out) { return stripos($out, 'Fatal error') !== false && !missing_table($out); }

$G = array('empusername_login' => 'auth-test-global', 'empuserauth_login' => 'Global', 'empuserid_login' => '0');
$noSession = array(
    'no session'                                => array(),
    'expired session (admin variables cleared)' => array('empusername_login' => '', 'empuserauth_login' => '', 'empuserid_login' => ''),
    'staff-portal session only'                 => array('stclguserid_login' => (string)$emp['id'], 'stclgusername_login' => (string)$emp['staff_id'], 'stclgusername_session_id' => '1'),
    'student-portal session only'               => array('suclgusername_login' => 'auth-test-student', 'suclguserid_login' => (string)$stu['id']),
);
$noPerm = array(
    'non-Global administrator WITHOUT the permission'       => array('empusername_login' => 'auth-test-none', 'empuserauth_login' => 'Staff', 'empuserid_login' => (string)$U_NONE),
    'non-Global administrator with the permission set to 0' => array('empusername_login' => 'auth-test-zero', 'empuserauth_login' => 'Staff', 'empuserid_login' => (string)$U_ZERO),
);
$allowed = array('Global administrator' => $G,
    'non-Global administrator WITH the permission' => array('empusername_login' => 'auth-test-ok', 'empuserauth_login' => 'Staff', 'empuserid_login' => (string)$U_OK));

$heads = array();
register_shutdown_function(function () use (&$heads, $root) { foreach ($heads as $h) @unlink("$root/$h"); });
foreach ($EPS as $EP => $cfg) {
    $head = 'zz_tmp_auth_head_' . $EP; $heads[] = $head;
    file_put_contents("$root/$head", shell_exec('git -C ' . escapeshellarg($root) . ' show HEAD:' . $EP));
    $ref = function ($params) use ($head, $G) { return run_ep($head, $G, $params, 'GET'); };
    /* equal output; when both versions stop on the same table missing from this database, only the stack-trace frame differs (mysqli_prepare vs mysqli_query) */
    $same = function ($x, $y) use ($EP, $norm, $normRows) {
        $f = $EP === 'staff_profile_export_more.php' ? $normRows : $norm;
        if ($f($x) === $f($y)) return true;
        // batch 8 fixed staff_award() in staff_careers_profile_edit_more.php: where the committed copy stops with its TypeError, the current output must
        // render (no fatal error) instead of matching it
        if ($EP === 'staff_careers_profile_edit_more.php' && strpos($y, 'staff_award()') !== false && strpos($y, 'TypeError') !== false)
            return stripos($x, 'Fatal error') === false && strlen($x) > strlen($y);
        return preg_match("/Table '([^']+)' doesn't exist/", $x, $mx) && preg_match("/Table '([^']+)' doesn't exist/", $y, $my) && $mx[1] === $my[1];
    };

    /* ---- denied: no admin session, every case, GET and POST ---- */
    foreach ($noSession as $label => $s) foreach ($cfg['cases'] as $cl => $params) foreach (array('GET', 'POST') as $method) {
        $out = run_ep($EP, $s, $params, $method);
        t("$EP [$label, $method, $cl]: denied - nothing is emitted", trim($out) === '' && !leaks($out), array('bytes' => strlen($out), 'found' => leaks($out)));
    }
    /* ---- administrators without the page permission ---- */
    foreach ($noPerm as $label => $s) foreach ($cfg['cases'] as $cl => $params) {
        $out = run_ep($EP, $s, $params, 'GET');
        if ($cfg['enforced']) t("$EP [$label, GET, $cl]: denied by the page gate - nothing is emitted", trim($out) === '' && !leaks($out), array('bytes' => strlen($out), 'found' => leaks($out)));
        else t("$EP [$label, GET, $cl]: NOT gated (no enabled parent menu / no parent page) - unchanged output, open item", $same($out, $ref($params)), array('bytes' => strlen($out)));
    }
    /* ---- allowed: same output as the committed endpoint for valid input ---- */
    foreach ($allowed as $label => $s) foreach ($cfg['cases'] as $cl => $params) {
        $out = run_ep($EP, $s, $params, 'GET'); $r = $ref($params);
        t("$EP [$label, GET, $cl]: output identical to the committed endpoint (git show HEAD, Global session)", $same($out, $r), array(strlen($out), strlen($r)));
        if (!sql_error($r)) t("$EP [$label, GET, $cl]: no PHP / SQL error", !sql_error($out), array('bytes' => strlen($out)));
        else echo "INFO $EP [$cl]: the committed endpoint already fails in this database (e.g. missing table) - only output equality is asserted\n";
    }
    /* ---- synthetic invalid sids: integer semantics, no SQL error ---- */
    if ($cfg['sidFlag'] !== null) foreach (array('abc', '12abc', '', '-1', "1'", '99999999') as $sid) {
        $p = array('flag' => $cfg['sidFlag'], 'sid' => $sid);
        $out = run_ep($EP, $G, $p, 'GET'); $intRef = $ref(array('flag' => $cfg['sidFlag'], 'sid' => (string)(int)$sid));
        t("$EP flag {$cfg['sidFlag']} with synthetic sid " . json_encode($sid) . ": same as the integer id " . (int)$sid . ", no SQL error",
          $same($out, $intRef) && (sql_error($intRef) || !sql_error($out)), array('bytes' => strlen($out)));
    }
}
/* ---- quoted filter values in the export / course queries: escaped, no SQL error ---- */
foreach (array(
    'staff_profile_export_more.php'        => array('t' => 'ajax', 'flag' => '1', 'course_name' => "x'y", 'academic_year' => "2020'", 'list_text' => 'Department,Subject Handling,', 'report_title' => 'auth test', 's_no' => '1', 'header' => '1', 'discontinued' => ''),
    'student_profile_temp_export_more.php' => array('t' => 'ajax', 'flag' => '1', 'course_name' => "x'y---All", 'search_by' => 'year', 'academic_year' => "1'___regular", 'list_text' => 'Name,', 'report_title' => 'auth test', 's_no' => '1', 'header' => '1', 'discontinued' => ''),
    'alumni_profile_edit_more.php'         => array('flag' => '4', 'a_year' => "2020'", 'course_name' => "x'y"),
) as $EP => $params) {
    $out = run_ep($EP, $G, $params, 'GET');
    t("$EP (Global) with synthetic quoted filter values: no SQL syntax error", stripos($out, 'error in your SQL') === false && !fatal_other($out), array('bytes' => strlen($out)));
    if (missing_table($out)) echo "INFO $EP: stops on a table missing from this disposable database (same as the committed endpoint)\n";
}

/* ---- parent pages still work through their include (POST search, no Update) ---- */
$fr = function () { return 'auth' . mt_rand(); };
$pp = array('search_by' => 'staff_id', 'search_input' => (string)$emp['staff_id'], 'st_id' => (string)$emp['id']);
$parent = app_run('staff_profile_edit.php', array('session' => $G, 'post' => $pp + array('form_reset' => $fr())));
t('parent staff_profile_edit.php (Global): renders the selected profile through its include of the endpoint, no PHP fatal', strpos($parent, 'name="staff_name"') !== false && stripos($parent, 'Fatal error') === false, array('bytes' => strlen($parent)));
$parentOk = app_run('staff_profile_edit.php', array('session' => $allowed['non-Global administrator WITH the permission'], 'post' => $pp + array('form_reset' => $fr())));
t('parent staff_profile_edit.php (non-Global WITH permission): renders through the include (the endpoint gate passes)', strpos($parentOk, 'name="staff_name"') !== false && stripos($parentOk, 'Fatal error') === false, array('bytes' => strlen($parentOk)));
$parentNo = app_run('staff_profile_edit.php', array('session' => $noPerm['non-Global administrator WITHOUT the permission'], 'post' => $pp + array('form_reset' => $fr())));
t('parent staff_profile_edit.php (non-Global, no permission): nothing emitted (its own gate)', trim($parentNo) === '' && !leaks($parentNo), array('bytes' => strlen($parentNo)));
$sp = array('search_by' => 'rollno', 'search_input' => (string)$stu['register_no'], 'student_id' => (string)$stu['id']);
$sParent = app_run('student_profile_editnew.php', array('session' => $G, 'post' => $sp + array('form_reset' => $fr())));
t('parent student_profile_editnew.php (Global): renders through its include of the endpoint, no PHP fatal other than a table missing from this database', strlen($sParent) > 1000 && !fatal_other($sParent), array('bytes' => strlen($sParent), 'missing_table' => missing_table($sParent)));
foreach (array('staff_profile_export.php', 'student_profile_temp_export.php') as $pg) {
    $o = app_run($pg, array('session' => $G));
    t("parent $pg (Global): page renders, no PHP fatal other than a table missing from this database", strlen($o) > 1000 && !fatal_other($o), array('bytes' => strlen($o), 'missing_table' => missing_table($o)));
}

/* ---- optional HTTP part (no session) ---- */
$base = getenv('AUTH_TEST_BASE_URL');
if ($base && preg_match('#^http://(127\.0\.0\.1|localhost):\d+$#', $base)) {
    foreach ($EPS as $EP => $cfg) foreach ($cfg['cases'] as $cl => $params) foreach (array('GET', 'POST') as $method) {
        $q = http_build_query($params);
        $hdr = "Connection: close\r\nX-Requested-With: XMLHttpRequest\r\n" . ($method === 'POST' ? "Content-Type: application/x-www-form-urlencoded\r\n" : '');
        $ctx = stream_context_create(array('http' => array('method' => $method, 'header' => $hdr, 'content' => $method === 'POST' ? $q : '', 'follow_location' => 0, 'ignore_errors' => true, 'timeout' => 30)));
        $body = @file_get_contents("$base/$EP" . ($method === 'GET' ? "?$q" : ''), false, $ctx);
        $h = isset($http_response_header) ? $http_response_header : array();
        $status = isset($h[0]) && preg_match('#\s(\d{3})\s#', $h[0], $mm) ? (int)$mm[1] : 0;
        $loc = ''; foreach ($h as $line) if (stripos($line, 'Location:') === 0) $loc = trim(substr($line, 9));
        t("HTTP $method $EP [$cl, no session]: 302 to logout with an empty body", $status === 302 && $loc === 'logout' && (string)$body === '', array('status' => $status, 'location' => $loc, 'bytes' => strlen((string)$body)));
    }
} else echo "INFO HTTP part skipped (AUTH_TEST_BASE_URL not set)\n";

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
