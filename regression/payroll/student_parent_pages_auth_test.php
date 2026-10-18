<?PHP
/*
 * Regression test: login exit of the parent pages student_profile_editnew.php and student_profile_temp_export.php (security batch 9).
 *
 * Bug covered: both pages redirected requests without an admin session to "logout" but did not exit, so the page - and for student_profile_editnew.php
 * a POST search / the "Update" handler - ran for requests without a session.
 * Expected now: no session / expired / staff-portal / student-portal session -> nothing emitted (GET and POST, including a synthetic Update POST that
 * must not change student_profile_tb); a Global administrator -> the same page as the committed file. No page gate: neither page has an enabled menu
 * row (see the batch-9 report). Optional HTTP part (no session): AUTH_TEST_BASE_URL=http://127.0.0.1:8090.
 * Prints no personal data. DISPOSABLE database only.   php regression/payroll/student_parent_pages_auth_test.php
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb");   // audit rows written during this run by its synthetic users are removed at the end
register_shutdown_function(function () { q("DELETE FROM log_tb WHERE id>" . (int)$GLOBALS['maxLog'] . " AND log_username LIKE 'auth-test-%'"); });
$stu = rowsOf("SELECT id, register_no FROM student_profile_tb WHERE del=1 AND register_no!='' ORDER BY id LIMIT 1")[0] ?? null;
t('fixture: a student exists', $stu !== null);
if (!$stu) { echo "\n$pass passed, $fail failed\n"; exit(1); }
$chk = rowsOf("CHECKSUM TABLE student_profile_tb")[0]['Checksum'];
$PAGES = array(
    'student_profile_editnew.php' => array(
        'GET page'               => array('GET', array()),
        'POST search'            => array('POST', array('search_by' => 'rollno', 'search_input' => (string)$stu['register_no'], 'student_id' => (string)$stu['id'], 'form_reset' => 'zz' . mt_rand())),
        'POST Update (synthetic)'=> array('POST', array('Submit' => 'Update', 'roll_no' => 'ZZ-SYNTHETIC-ROLL', 'student_id' => (string)$stu['id'], 'student_name' => 'ZZ Synthetic', 'form_reset' => 'zz' . mt_rand())),
    ),
    'student_profile_temp_export.php' => array(
        'GET page'               => array('GET', array()),
        'POST'                   => array('POST', array('x' => '1')),
    ),
);
$denied = array(
    'no session'                                => array(),
    'expired session (admin variables cleared)' => array('empusername_login' => '', 'empuserauth_login' => '', 'empuserid_login' => ''),
    'staff-portal session only'                 => array('stclguserid_login' => '1', 'stclgusername_login' => 'auth-test-staff', 'stclgusername_session_id' => '1'),
    'student-portal session only'               => array('suclgusername_login' => 'auth-test-student', 'suclguserid_login' => (string)$stu['id']),
);
$G = array('empusername_login' => 'auth-test-global', 'empuserauth_login' => 'Global', 'empuserid_login' => '0');
$norm = function ($o) {
    $o = preg_replace('/name="form_reset" value="[0-9]*"/', 'name="form_reset" value="*"', str_replace(array("\r", 'zz_tmp_parent_head_', 'zz_tmp_parent_cur_'), '', $o));
    // also masked: the per-file cache-buster (?v=<file timestamp>, different for the temporary committed copy)
    return preg_replace(array('/(\.php)([:(])\d+/', '/on line (<b>)?\d+/', '/value="\d{6,}"/', '/\?[a-z_]+=\d{9,}/'), array('$1$2N', 'on line N', 'value="N"', '?v=N'), $o);
};
$heads = array();
register_shutdown_function(function () use (&$heads, $root) { foreach ($heads as $h) @unlink("$root/$h"); });
foreach ($PAGES as $page => $cases) {
    $H = 'zz_tmp_parent_head_' . $page; $heads[] = $H;
    // allowed output: two temporary copies (current / committed) under the same session - the sidebar marks the current page by its file name
    $C = 'zz_tmp_parent_cur_' . $page; $heads[] = $C; copy("$root/$page", "$root/$C");
    file_put_contents("$root/$H", shell_exec('git -C ' . escapeshellarg($root) . ' show HEAD:' . $page));
    foreach ($cases as $cl => $c) {
        list($method, $params) = $c;
        foreach ($denied as $label => $s) {
            $out = app_run($page, array('session' => $s, $method === 'POST' ? 'post' : 'get' => $params));
            t("$page [$label, $cl]: denied - nothing is emitted", $out === '', array('bytes' => strlen($out)));
        }
        if (strpos($cl, 'Update') !== false) continue;   // the Update handler is never run with an allowed session here (no writes)
        $out = app_run($C, array('session' => $G, $method === 'POST' ? 'post' : 'get' => $params));
        $ref = app_run($H, array('session' => $G, $method === 'POST' ? 'post' : 'get' => $params));
        $same = $norm($out) === $norm($ref);
        if (!$same) {   // dropdowns filled without a stable ORDER BY: compare as a set of HTML tags (same content, order ignored)
            $tags = function ($x) use ($norm) { $t = explode('<', $norm($x)); sort($t); return md5(implode('<', $t)); };
            $same = $tags($out) === $tags($ref);
            echo "INFO $page [$cl]: byte order differs from the committed page - compared as a set of HTML tags: " . json_encode($same) . "\n";
        }
        t("$page [Global, $cl]: page renders, same as the committed file", strlen($out) > 1000 && $same, array(strlen($out), strlen($ref)));
    }
}
t('student_profile_tb unchanged by the denied synthetic Update POSTs', rowsOf("CHECKSUM TABLE student_profile_tb")[0]['Checksum'] === $chk);

$base = getenv('AUTH_TEST_BASE_URL');
if ($base && preg_match('#^http://(127\.0\.0\.1|localhost):\d+$#', $base)) {
    foreach (array_keys($PAGES) as $page) foreach (array('GET', 'POST') as $method) {
        $ctx = stream_context_create(array('http' => array('method' => $method, 'header' => "Connection: close\r\n" . ($method === 'POST' ? "Content-Type: application/x-www-form-urlencoded\r\n" : ''), 'content' => $method === 'POST' ? 'search_by=rollno&search_input=zz' : '', 'follow_location' => 0, 'ignore_errors' => true, 'timeout' => 60)));
        $body = @file_get_contents("$base/$page", false, $ctx);
        $h = isset($http_response_header) ? $http_response_header : array();
        $status = isset($h[0]) && preg_match('#\s(\d{3})\s#', $h[0], $mm) ? (int)$mm[1] : 0;
        $loc = ''; foreach ($h as $line) if (stripos($line, 'Location:') === 0) $loc = trim(substr($line, 9));
        t("HTTP $method $page [no session]: 302 to logout with an empty body", $status === 302 && $loc === 'logout' && (string)$body === '', array('status' => $status, 'location' => $loc, 'bytes' => strlen((string)$body)));
    }
} else echo "INFO HTTP part skipped (AUTH_TEST_BASE_URL not set)\n";

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
