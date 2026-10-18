<?PHP
/*
 * Regression test: login exit (and, where the page has its own enabled admin menu row, the page gate) of the 20 highest-ranked files of the batch-9
 * no-exit inventory (affidavits, payroll / stipend reports, payslips, staff/student add pages, ...).
 *
 * Bug covered: the files redirected requests without a session to "logout" but did not exit, so the page ran for anyone.
 * Expected now: no session / a session of another portal -> nothing emitted (GET and POST); for the four gated pages a non-Global administrator without
 * the page's permission (or with it set to 0) -> nothing emitted; an allowed session (GET only, so no form handler runs) -> the same page as the committed
 * file. Optional HTTP part (no session): AUTH_TEST_BASE_URL=http://127.0.0.1:8090.
 * Temporary rows: authentication_tb rows for synthetic administrator ids 99991-99993 (snapshotted, removed at shutdown, AUTO_INCREMENT reset); audit rows of
 * the synthetic users removed. Prints no personal data. DISPOSABLE database only.   php regression/payroll/high_risk_pages_auth_test.php
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
$FILES = array(   // file => session key of its portal
    'staff_affidavit_TNMGRMU_v1.php' => 'empusername_login', 'staff_affidavit_aicte.php' => 'empusername_login', 'staff_affidavit_annauniv.php' => 'empusername_login',
    'staff_affidavit_dci.php' => 'empusername_login', 'staff_affidavit_dci_v1.php' => 'empusername_login', 'payroll_individual_report_excel_report.php' => 'empusername_login',
    'staff/affidavit_DCI.php' => 'stclgusername_login', 'staff/affidavit_TNMGRMU.php' => 'stclgusername_login', 'staff_profile_edit_more_v3.php' => 'empusername_login',
    'stipend_payroll_report.php' => 'empusername_login', 'student_profile_add.php' => 'empusername_login', 'bs/event_setup.php' => 'bsusername_login',
    'inventory_add.php' => 'empusername_login', 'payroll_monthly_report.php' => 'empusername_login', 'pg_stipend_generate_more.php' => 'empusername_login',
    'staff/payslip_view.php' => 'stclgusername_login', 'staff/payslip_view_1.php' => 'stclgusername_login', 'staff_tnmgr_report.php' => 'empusername_login',
    'stipend_deduction_add.php' => 'empusername_login', 'student_profile_temp_add.php' => 'empusername_login',
);
// inventory_add.php already calls the gate, but its menu row (365) has category_id 0, so the gate does not enforce it (menu data, reported) - not listed
$GATED = array('staff_affidavit_aicte.php', 'staff_affidavit_annauniv.php', 'payroll_monthly_report.php', 'staff_tnmgr_report.php');
$ALLOWED = array(   // synthetic allowed session per portal (ids that match no real record)
    'empusername_login'   => array('empusername_login' => 'auth-test-global', 'empuserauth_login' => 'Global', 'empuserid_login' => '0'),
    'stclgusername_login' => array('stclgusername_login' => 'auth-test-staff', 'stclguserid_login' => '99999991', 'stclgusername_session_id' => '1'),
    'bsusername_login'    => array('bsusername_login' => 'auth-test-bs', 'bsuserid_login' => '99999991'),
);
$OTHER = array(   // sessions of the other portals only
    'no session' => array(),
    'admin variables cleared' => array('empusername_login' => '', 'empuserauth_login' => '', 'empuserid_login' => ''),
    'staff-portal session only' => array('stclgusername_login' => 'auth-test-staff', 'stclguserid_login' => '99999991', 'stclgusername_session_id' => '1'),
    'student-portal session only' => array('suclgusername_login' => 'auth-test-student', 'suclguserid_login' => '99999991'),
    'admin session only' => $ALLOWED['empusername_login'],
);
$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb"); $maxStaffLog = (int)one("SELECT COALESCE(MAX(id),0) FROM staff_log_tb");
$U_OK = 99991; $U_NONE = 99992; $U_ZERO = 99993;
t('fixture: the synthetic administrator ids are unused', (int)one("SELECT COUNT(*) FROM authentication_tb WHERE user_id IN ($U_OK,$U_NONE,$U_ZERO)") === 0);
$ai = (int)one("SELECT AUTO_INCREMENT FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='authentication_tb'");
snapshot('authentication_tb', "user_id IN ($U_OK,$U_NONE,$U_ZERO)");
register_shutdown_function(function () use ($ai) {
    restore_all(); q("ALTER TABLE authentication_tb AUTO_INCREMENT=$ai");
    q("DELETE FROM log_tb WHERE id>" . (int)$GLOBALS['maxLog'] . " AND (log_username LIKE 'auth-test-%' OR log_username='')");
    q("DELETE FROM staff_log_tb WHERE id>" . (int)$GLOBALS['maxStaffLog']);   // staff-portal pages (payslip_view, ...) write their own audit table, with a value derived from the session
});
foreach ($GATED as $pg) {
    $mid = (int)one("SELECT id FROM basic_admin_menu_tb WHERE del=1 AND menu_enable=1 AND sub_menu_link='" . esc($pg) . "' ORDER BY id LIMIT 1");
    t("fixture: $pg has an enabled menu row", $mid > 0);
    q("INSERT INTO authentication_tb (user_id, department, menu_id, authentication, created_ip, created_by, updated_ip, updated_by, del) VALUES ($U_OK, 0, $mid, 1, '127.0.0.1', 'auth-test', '', '', 1)");
    q("INSERT INTO authentication_tb (user_id, department, menu_id, authentication, created_ip, created_by, updated_ip, updated_by, del) VALUES ($U_ZERO, 0, $mid, 0, '127.0.0.1', 'auth-test', '', '', 1)");
}
$norm = function ($o) {
    if (substr($o, 0, 2) === 'PK') {   // an .xlsx: compare the sheet and shared strings (the zip metadata carries a creation timestamp)
        $tmp = tempnam(sys_get_temp_dir(), 'hr'); file_put_contents($tmp, $o); $z = new ZipArchive(); $x = '';
        if ($z->open($tmp) === true) { $x = (string)$z->getFromName('xl/worksheets/sheet1.xml') . (string)$z->getFromName('xl/sharedStrings.xml'); $z->close(); }
        unlink($tmp); return 'xlsx:' . md5($x);
    }
    $o = preg_replace('/name="form_reset" value="[0-9]*"/', 'name="form_reset" value="*"', str_replace("\r", '', $o));
    $o = preg_replace('#zz_tmp_hr_(head|cur)_#', '', $o);
    return preg_replace(array('/(\.php)([:(])\d+/', '/on line (<b>)?\d+/', '/\?[a-z_]+=\d{9,}/', '/value="\d{8,}"/', '/\b\d{2}:\d{2}:\d{2}\b/'), array('$1$2N', 'on line N', '?x=N', 'value="N"', 'HH:MM:SS'), $o);
};
$tmps = array();
register_shutdown_function(function () use (&$tmps) { foreach ($tmps as $t) @unlink($t); });
foreach ($FILES as $f => $key) {
    $dir = dirname($f) === '.' ? '' : dirname($f) . '/';
    $H = $dir . 'zz_tmp_hr_head_' . basename($f); $tmps[] = "$root/$H";
    file_put_contents("$root/$H", shell_exec('git -C ' . escapeshellarg($root) . ' show HEAD:' . $f));
    // allowed output is compared between two temporary copies (current / committed) run under the same session: the sidebar marks the current page by
    // its file name, and menu items depend on the session's permissions
    $C = $dir . 'zz_tmp_hr_cur_' . basename($f); $tmps[] = "$root/$C"; copy("$root/$f", "$root/$C");
    foreach ($OTHER as $label => $s) {
        if (isset($s[$key]) && $s[$key] !== '') continue;   // that is this file's own portal - allowed, tested below
        foreach (array('GET', 'POST') as $method) {
            $out = app_run($f, array('session' => $s, $method === 'POST' ? 'post' : 'get' => array('flag' => '1', 'x' => 'zz')));
            t("$f [$label, $method]: denied - nothing is emitted", $out === '', array('bytes' => strlen($out)));
        }
    }
    if (in_array($f, $GATED, true)) foreach (array('WITHOUT the permission' => $U_NONE, 'with the permission set to 0' => $U_ZERO) as $label => $uid) {
        $out = app_run($f, array('session' => array('empusername_login' => 'auth-test-nogate', 'empuserauth_login' => 'Staff', 'empuserid_login' => (string)$uid), 'get' => array()));
        t("$f [non-Global administrator $label]: denied by the page gate - nothing is emitted", $out === '', array('bytes' => strlen($out)));
    }
    $sessions = array('allowed ' . $key => $ALLOWED[$key]);
    if (in_array($f, $GATED, true)) $sessions['non-Global administrator WITH the permission'] = array('empusername_login' => 'auth-test-ok', 'empuserauth_login' => 'Staff', 'empuserid_login' => (string)$U_OK);
    foreach ($sessions as $label => $s) {
        $out = app_run($C, array('session' => $s, 'get' => array())); $ref = app_run($H, array('session' => $s, 'get' => array()));
        $same = $norm($out) === $norm($ref);
        if (!$same) {
            // some pages fill dropdowns from the database without a stable ORDER BY, so the committed page differs from itself between two runs;
            // only then the pages are compared as sets of HTML tags (same content, order ignored)
            // (several of these pages are not deterministic: two runs of the committed file can differ only in the order of such results)
            $tags = function ($x) use ($norm) { $t = explode('<', $norm($x)); sort($t); return md5(implode('<', $t)); };
            $same = $tags($out) === $tags($ref);
            echo "INFO $f [$label]: byte order differs from the committed page - compared as a set of HTML tags (same content, order ignored): " . json_encode($same) . "\n";
        }
        t("$f [$label, GET]: same page as the committed file", ($out !== '' || $ref === '') && $same, array(strlen($out), strlen($ref)));
    }
}
$base = getenv('AUTH_TEST_BASE_URL');
if ($base && preg_match('#^http://(127\.0\.0\.1|localhost):\d+$#', $base)) {
    foreach (array_keys($FILES) as $f) foreach (array('GET', 'POST') as $method) {
        $ctx = stream_context_create(array('http' => array('method' => $method, 'header' => "Connection: close\r\n" . ($method === 'POST' ? "Content-Type: application/x-www-form-urlencoded\r\n" : ''), 'content' => $method === 'POST' ? 'flag=1&x=zz' : '', 'follow_location' => 0, 'ignore_errors' => true, 'timeout' => 60)));
        $body = @file_get_contents("$base/$f" . ($method === 'GET' ? '?flag=1' : ''), false, $ctx);
        $h = isset($http_response_header) ? $http_response_header : array();
        $status = isset($h[0]) && preg_match('#\s(\d{3})\s#', $h[0], $mm) ? (int)$mm[1] : 0;
        $loc = ''; foreach ($h as $line) if (stripos($line, 'Location:') === 0) $loc = trim(substr($line, 9));
        // bs/.htaccess redirects every plain-HTTP request to HTTPS before PHP runs: then the body is Apache's own redirect page, the PHP exit is covered in-process
        $apacheHttps = $status === 302 && strpos($loc, 'https://') === 0 && strpos((string)$body, 'The document has moved') !== false && !preg_match('/<(form|table|input|select)/i', (string)$body);
        t("HTTP $method $f [no session]: redirect with an empty body" . ($apacheHttps ? ' (Apache HTTPS redirect of the sub-app)' : ''), $status === 302 && $loc !== '' && ((string)$body === '' || $apacheHttps), array('status' => $status, 'location' => $loc, 'bytes' => strlen((string)$body)));
    }
} else echo "INFO HTTP part skipped (AUTH_TEST_BASE_URL not set)\n";
echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
