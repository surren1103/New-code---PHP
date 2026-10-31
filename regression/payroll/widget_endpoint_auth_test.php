<?PHP
/*
 * Regression test: login exit of the widget/ copies of the remediated endpoints (security batch 7; the stipend payroll generator, retired: a Global request
 * is refused instead of compared with the committed copy).
 *
 * widget/ is a separate legacy copy of the application (its own widget.php / config.php, not linked from the main application or its menus) that is
 * still reachable over HTTP. Its copies of the remediated endpoints redirected requests without an admin session to "logout" without exiting.
 * Only the login exit was added (no page gate: widget/ has no page_gate.php and its database / menu context cannot be established - reported separately).
 *
 * Run in-process from the repository root, each copy's include('widget.php') resolves to the main widget.php (the disposable test database), so the copy's
 * code runs against a working database. Expected: no session / expired / staff-portal / student-portal session -> nothing emitted, GET and POST; a Global
 * administrator -> the same output as the committed copy (git show HEAD:widget/...), the .xlsx copy a valid workbook with the same cell texts.
 * Prints no personal data. DISPOSABLE database only.   php regression/payroll/widget_endpoint_auth_test.php
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb");
register_shutdown_function(function () { q("DELETE FROM log_tb WHERE id>" . (int)$GLOBALS['maxLog'] . " AND (log_username LIKE 'auth-test-%' OR log_username='')"); });
$emp = rowsOf("SELECT id, staff_id, job_category FROM staff_profile_tb WHERE del=1 AND staff_id!='' ORDER BY id LIMIT 1")[0] ?? null;
t('fixture: an employee exists', $emp !== null);
if (!$emp) { echo "\n$pass passed, $fail failed\n"; exit(1); }
$exp = array('t' => 'ajax', 'flag' => '1', 'course_name' => (string)$emp['job_category'], 'academic_year' => '', 'list_text' => 'Department,Designation,', 'report_title' => 'x', 's_no' => '1', 'header' => '1', 'discontinued' => '');
$EPS = array(
    'staff_salary_setup_more.php'          => array(array('flag' => '2', 'search_str' => (string)$emp['staff_id']), array('flag' => '4', 'sid' => (string)$emp['id'])),
    'staff_profile_edit_more.php'          => array(array('flag' => '2', 'search_str' => (string)$emp['staff_id']), array('flag' => '4', 'sid' => (string)$emp['id'])),
    'staff_careers_profile_edit_more.php'  => array(array('flag' => '4', 'sid' => (string)$emp['id'])),
    'staff_profile_export_more.php'        => array($exp),
    'staff_profile_export_xls.php'         => array(array_merge($exp, array('list_text' => 'Staff ID,Gender,'))),
    'student_profile_edit_more.php'        => array(array('flag' => '1', 'search_str' => 'zz-none'), array('flag' => '3', 'sid' => '1')),
    'student_profile_temp_edit_more.php'   => array(array('flag' => '3', 'sid' => '1')),
    'alumni_profile_edit_more.php'         => array(array('flag' => '6', 'search_str' => 'a'), array('flag' => '3', 'sid' => '1')),
    'student_profile_temp_export_more.php' => array(array('t' => 'ajax', 'flag' => '1', 'course_name' => 'All---All', 'search_by' => 'year', 'academic_year' => 'All___', 'list_text' => 'Name,', 'report_title' => 'x', 's_no' => '1', 'header' => '1', 'discontinued' => '')),
    // the stipend generator writes: its requests here do nothing even when they run (no register number / no categories), so the committed copy never writes
    'stipend_generate_payroll_more.php'    => array(array('flag' => '1', 's_staff' => 'zz-none', 'pmonth' => '0'), array('flag' => '2', 'pmonth' => '0', 's_cate' => '')),
);
$denied = array(
    'no session'                                => array(),
    'expired session (admin variables cleared)' => array('empusername_login' => '', 'empuserauth_login' => '', 'empuserid_login' => ''),
    'staff-portal session only'                 => array('stclguserid_login' => '1', 'stclgusername_login' => 'auth-test-staff', 'stclgusername_session_id' => '1'),
    'student-portal session only'               => array('suclgusername_login' => 'auth-test-student', 'suclguserid_login' => '1'),
);
$G = array('empusername_login' => 'auth-test-global', 'empuserauth_login' => 'Global', 'empuserid_login' => '0');
$norm = function ($o) {
    $o = preg_replace('/name="form_reset" value="[0-9]*"/', 'name="form_reset" value="*"', str_replace(array("\r", 'zz_tmp_wgt_head_', 'zz_tmp_wgt_cur_'), '', $o));
    $o = preg_replace(array('/(\.php)([:(])\d+/', '/on line (<b>)?\d+/', '#widget/#'), array('$1$2N', 'on line N', ''), $o);
    preg_match_all('#<tr\b.*?</tr>#s', $o, $m);   // export row order is not deterministic (ORDER BY FIELD ties) - compare rows as a set without the serial cell
    $rows = array_map(function ($r) { return preg_replace("#^(<tr\b[^>]*>\s*)<td[^>]*>\s*\d+\s*</td>#", '$1', $r); }, $m[0]); sort($rows);
    return preg_replace('#<tr\b.*?</tr>#s', '', $o) . "\n" . implode("\n", $rows);
};
function missing_table($o) { return (bool)preg_match("/Table '([^']+)' doesn't exist/", $o); }
function xtexts($bin)
{
    if (substr($bin, 0, 2) !== 'PK') return null;
    $tmp = tempnam(sys_get_temp_dir(), 'xt'); file_put_contents($tmp, $bin);
    $z = new ZipArchive(); $z->open($tmp); $s = (string)$z->getFromName('xl/sharedStrings.xml'); $sh = (string)$z->getFromName('xl/worksheets/sheet1.xml'); $z->close(); unlink($tmp);
    preg_match_all('#<si>(.*?)</si>#s', $s, $m); $t = $m[1]; sort($t);
    return array(md5(implode("\n", $t)), preg_match_all('#<row #', $sh));
}
$heads = array();
register_shutdown_function(function () use (&$heads, $root) { foreach ($heads as $h) @unlink("$root/$h"); });
/* The harness runs a script from its own directory, so widget/<file> loads widget/widget.php -> widget/config.php, whose database (localhost) does not
   exist here. Denials are therefore checked twice: at the real widget/ path (the exit happens before widget.php is loaded) and as a root-level copy of
   the current file, which loads the main widget.php and the disposable database - the case where the copy's own database connects. The authorised
   output is compared the same way: root-level copies of the current and of the committed file, both against the disposable database. */
foreach ($EPS as $f => $cases) {
    $EP = "widget/$f";
    $H = 'zz_tmp_wgt_head_' . $f; $heads[] = $H;
    file_put_contents("$root/$H", shell_exec('git -C ' . escapeshellarg($root) . ' show HEAD:widget/' . $f));
    $C = 'zz_tmp_wgt_cur_' . $f; $heads[] = $C;
    copy("$root/widget/$f", "$root/$C");
    foreach ($cases as $p) {
        $cl = 'flag ' . $p['flag'];
        foreach ($denied as $label => $s) foreach (array('GET', 'POST') as $method) {
            $w = $method === 'POST' ? 'post' : 'get';
            $out = app_run($EP, array('session' => $s, $w => $p));
            t("$EP [$label, $method, $cl]: denied at widget/ - nothing is emitted", $out === '', array('bytes' => strlen($out)));
            $out = app_run($C, array('session' => $s, $w => $p));
            t("$EP [$label, $method, $cl]: denied with a working database - nothing is emitted", $out === '', array('bytes' => strlen($out), 'xlsx' => substr($out, 0, 2) === 'PK'));
        }
        $lg0 = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb");
        $out = app_run($C, array('session' => $G, 'get' => $p)); $lg1 = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb"); $ref = app_run($H, array('session' => $G, 'get' => $p));
        if ($f === 'stipend_generate_payroll_more.php') {
            // retired (fix/stipend-payroll-security: the copy had no permission check and built its SQL from the request): every generation request is
            // refused and logged, nothing is read or written - the details are in stipend_payroll_security_test.php (section 12)
            $r = json_decode(trim($out), true);
            // (the entries of the current copy's run only: once committed, the committed copy is the retired one as well)
            $lg = rowsOf("SELECT log_status, log_description FROM log_tb WHERE id>$lg0 AND id<=$lg1 AND log_page='stipend_generate_payroll_more.php' AND log_username='auth-test-global'");
            t("$EP [Global, $cl]: retired - refused ('retired') with one Denied audit entry", is_array($r) && ($r[1] ?? '') === 'retired' && count($lg) === 1 && $lg[0]['log_status'] === 'Denied' && $lg[0]['log_description'] === $cl . ' (retired endpoint, widget/ copy)', array(substr($out, 0, 200), $lg));
        } else if ($f === 'staff_profile_export_xls.php') {
            $a = xtexts($out); $b = xtexts($ref);
            t("$EP [Global, $cl]: valid .xlsx with the same rows and cell texts as the committed copy", $a !== null && $a === $b, array($a ? $a[1] : null, $b ? $b[1] : null));
        } else if ($f === 'staff_careers_profile_edit_more.php' && strpos($ref, 'staff_award()') !== false && strpos($ref, 'TypeError') !== false) {
            // batch 8 fixed the staff_award() typo: the committed copy stops with a TypeError, the current copy renders the profile with its award section
            t("$EP [Global, $cl]: renders without the committed copy's staff_award() TypeError (award section present)", stripos($out, 'Fatal error') === false && strpos($out, 'name="aw_year[]"') !== false, array(strlen($out), strlen($ref)));
        } else {
            $same = $norm($out) === $norm($ref) || (missing_table($out) && missing_table($ref));
            t("$EP [Global, $cl]: same output as the committed copy" . (missing_table($out) ? ' (both stop on a table missing from this database)' : ''), trim($out) !== '' && $same, array(strlen($out), strlen($ref)));
        }
    }
}
/* ---- optional HTTP part (no session): AUTH_TEST_BASE_URL=http://127.0.0.1:8090 ----
   note: in the local container widget/config.php cannot connect either, so an empty 302 alone does not prove the exit; the container error log is checked
   separately (no widget/config.php error for these requests means the script stopped before widget.php) */
$base = getenv('AUTH_TEST_BASE_URL');
if ($base && preg_match('#^http://(127\.0\.0\.1|localhost):\d+$#', $base)) {
    foreach ($EPS as $f => $cases) foreach ($cases as $p) foreach (array('GET', 'POST') as $method) {
        $qs = http_build_query($p);
        $hdr = "Connection: close\r\nX-Requested-With: XMLHttpRequest\r\n" . ($method === 'POST' ? "Content-Type: application/x-www-form-urlencoded\r\n" : '');
        $ctx = stream_context_create(array('http' => array('method' => $method, 'header' => $hdr, 'content' => $method === 'POST' ? $qs : '', 'follow_location' => 0, 'ignore_errors' => true, 'timeout' => 60)));
        $body = @file_get_contents("$base/widget/$f" . ($method === 'GET' ? "?$qs" : ''), false, $ctx);
        $h = isset($http_response_header) ? $http_response_header : array();
        $status = isset($h[0]) && preg_match('#\s(\d{3})\s#', $h[0], $mm) ? (int)$mm[1] : 0;
        $loc = ''; foreach ($h as $line) if (stripos($line, 'Location:') === 0) $loc = trim(substr($line, 9));
        t("HTTP $method widget/$f [flag {$p['flag']}, no session]: 302 to logout with an empty body", $status === 302 && $loc === 'logout' && (string)$body === '', array('status' => $status, 'location' => $loc, 'bytes' => strlen((string)$body)));
    }
} else echo "INFO HTTP part skipped (AUTH_TEST_BASE_URL not set)\n";

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
