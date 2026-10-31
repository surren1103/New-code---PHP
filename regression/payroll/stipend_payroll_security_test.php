<?PHP
/*
 * Stipend payroll generation security - stipend_generate_payroll_more.php - and the salary generator's category stamp (generate_payroll_more.php flag 2).
 * DISPOSABLE test database only (the name must end in _test).
 *
 *  1 direct URL access without a session: redirect to logout, nothing is read or written.
 *  2 permission: only accounts the stipend_generate_payroll.php page allows may generate (strict: while its menu row is disabled only Global accounts);
 *    everybody else is refused - JSON answer, Denied audit entry - whatever other rights they hold. With the menu row enabled the live per-user right decides.
 *  3 SQL injection attempts in ac_year, s_cate, s_staff, pmonth and tmonth are refused (Unsuccessful audit entry, payload not stored raw) and change nothing;
 *    the helpers bind values (a payload is compared / stored literally); neither endpoint builds SQL from request values any more.
 *  4 completed periods: a completed month (its 'Salary' row) refuses flag 1 and 2; a completed category refuses flag 1 for its students and is left out by
 *    flag 2; an unreadable state or a completed row of an unknown type refuses; stored rows are not changed (Closed audit entries).
 *  5 valid generation still works: a valid flag 1 request passes every check (its month calculation needs the student attendance tables; where they exist the
 *    stored month is checked, otherwise that step is reported as SKIP); flag 2 stamps the categories; neither writes an audit entry (as before); both writes
 *    store exactly what the previous INSERT / UPDATE statements stored.
 *  6 generate_payroll_more.php flag 2: an s_cate that is not a list of category ids is refused as a whole and logged; a valid list stamps staff_payroll_log.
 * The generation page, stipend_generate_payroll.php:
 *  7 direct URL access without a session emits nothing; the page has the permission rule of its endpoint (strict: while its menu row is disabled only Global
 *    accounts) - everybody else is refused before any output (Denied audit entry).
 *  8 the form is checked first: SQL injection attempts and other values in the categories, the Register No list and the month are refused (Unsuccessful audit
 *    entry, nothing listed); valid register numbers (also with letters) filter as before; no query is built from a form value.
 *  9 completed periods: a completed month is not offered and a generation request for it is refused; a completed category of the month is left out (its
 *    students are not listed, not sent to the endpoint); an unreadable state offers no month and refuses; all logged (Closed); nothing is written.
 * 10 mixed UG / PG categories: each listed student is sent with the academic year of its own category - the year of its own academic record, which the
 *    endpoint looks up (the page's own script is run with node: the request URLs it sends); with one academic year for all categories nothing changes.
 * 11 the student list is the one the previous queries (verbatim) give, for mixed categories, a Register No filter and single categories.
 * 12 the retired generators - pg_stipend_generate_more.php and the widget/ copies of the PG generator, the stipend generator and the page: login exit before
 *    anything is loaded; every generation request of any account is refused and logged (Denied), nothing is read or written (the PG tables keep their rows).
 *
 * The stipend tables (stipend_payroll_tb, stipend_payroll_log) are not part of the database copies. When missing they are created for the run (structure of
 * pg_stipend_payroll_tb / staff_payroll_log, marked with the table comment 'cis-regression-fixture') and dropped at the end; when they exist their rows are
 * snapshotted and restored. Fixture students (register numbers 99070xx / B907015, academic years 2091-2096, which no record uses) are added for sections
 * 7-11 and the academic years of the page's Category list (the live basic_setup_tb row) set to theirs. Everything else the test changes is snapshotted and
 * restored (also the PG tables, which an unfixed generator would change); its audit entries are removed. Section 10 needs node (otherwise SKIP).
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
require dirname(__DIR__, 2) . '/stipend_payroll_lib.php';   // the helpers, called with the test connection for the binding checks
q("SET SESSION sql_mode = REPLACE(REPLACE(@@SESSION.sql_mode, 'STRICT_TRANS_TABLES', ''), 'STRICT_ALL_TABLES', '')");   // as the application's connection
$tz = one("SELECT time_zone FROM basic_setup_tb WHERE del = 1 LIMIT 1");   // the application time zone (config.php / widget.php): pmonth / tmonth are its midnights
if ($tz) @date_default_timezone_set($tz);
$ROOT = dirname(__DIR__, 2);

/* ---- fixture -------------------------------------------------------------------------------------------------------------------------------------------- */
$FIX = 'cis-regression-fixture';
$CREATED = array();
foreach (array('stipend_payroll_log' => 'staff_payroll_log', 'stipend_payroll_tb' => 'pg_stipend_payroll_tb') as $tb => $like) {
    $cmt = one("SELECT TABLE_COMMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$tb'");
    if ($cmt === $FIX) { q("DROP TABLE `$tb`"); $cmt = null; }   // left by an interrupted run of this test
    if ($cmt === null) {
        if (!one("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$like'")) { fwrite(STDERR, "cannot build the fixture: $like is missing\n"); exit(2); }
        q("CREATE TABLE `$tb` LIKE `$like`");
        if ($tb === 'stipend_payroll_tb') q("ALTER TABLE `$tb` ADD PRIMARY KEY (id), MODIFY id int(8) NOT NULL AUTO_INCREMENT");   // the dump of pg_stipend_payroll_tb has no key
        q("ALTER TABLE `$tb` COMMENT = '$FIX'");
        $CREATED[] = $tb;
    } else {
        snapshot($tb, '1=1');
    }
}
$maxLog = (int)one("SELECT MAX(id) FROM log_tb");   // restore_all() removes this run's audit entries (user lop-test)
$MENU = (int)one("SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = 'stipend_generate_payroll.php' AND del = 1 ORDER BY id LIMIT 1");
if ($MENU) snapshot('basic_admin_menu_tb', "id = $MENU");
register_shutdown_function(function () {
    global $CREATED;
    $has = function ($t) { return (int)one("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$t'") === 1; };
    if ($has('stipend_payroll_log_zz') && !$has('stipend_payroll_log')) q("RENAME TABLE stipend_payroll_log_zz TO stipend_payroll_log");   // a run stopped inside 4i
    restore_all();
    foreach ($CREATED as $tb) { q("DROP TABLE IF EXISTS `{$tb}_zz`"); q("DROP TABLE IF EXISTS `$tb`"); }
});

/* the student: an academic record with a numeric register number and a live profile */
$ST = rowsOf("SELECT A.register_no, B.id AS pk, A.academic_year, A.current_year, C.course_name FROM student_academic_tb A INNER JOIN student_profile_tb B ON B.register_no = A.register_no AND B.del = 1 INNER JOIN basic_setup_course_tb C ON C.id = A.course_id AND C.del = 1 WHERE A.del = 1 AND A.register_no REGEXP '^[0-9]+$' AND A.academic_year REGEXP '^[0-9]{4}(-[0-9]{2,4})?$' AND C.course_name IN ('U.G', 'P.G') ORDER BY A.id LIMIT 1");
if (!$ST) { fwrite(STDERR, "no student academic record to test with\n"); exit(2); }
$ST = $ST[0];
$REG = $ST['register_no']; $PK = $ST['pk']; $AY = $ST['academic_year'];
$CAT = ($ST['course_name'] === 'U.G' ? 'ug' : 'pg') . '_' . (int)$ST['current_year'] . '_' . $AY;          // the student's category
$OTHER = ($ST['course_name'] === 'U.G' ? 'pg' : 'ug') . '_' . ((int)$ST['current_year'] % 3 + 1) . '_' . $AY;  // a category the student is not in

$M_OPEN = '2026-10-01'; $M_DONE = '2026-09-01'; $M_CAT = '2026-08-01'; $M_OTHER = '2026-07-01'; $M_UNK = '2026-06-01'; $M_EQ = '2026-05-01'; $M_PCAT = '2026-04-01';
q("DELETE FROM stipend_payroll_log WHERE payroll_month IN ('$M_OPEN','$M_DONE','$M_CAT','$M_OTHER','$M_UNK','$M_EQ','$M_PCAT')");   // (rows of an existing table come back from the snapshot)
q("DELETE FROM stipend_payroll_tb WHERE payroll_month IN ('$M_OPEN','$M_DONE','$M_CAT','$M_OTHER','$M_UNK','$M_EQ','$M_PCAT')");
$slog = function ($month, $type, $complete, $by = 'fixture') { q("INSERT INTO stipend_payroll_log (payroll_type, payroll_month, payroll_complete, generated_by, generated_on, generated_ip, updated_dt, updated_ip, updated_by) VALUES ('" . esc($type) . "', '$month', $complete, '$by', '2026-01-01 10:00:00', '10.0.0.1', '2026-01-01 10:00:00', '10.0.0.1', '$by')"); };
$slog($M_DONE, 'Salary', 1); $slog($M_DONE, $CAT, 0);
$slog($M_CAT, $CAT, 1); $slog($M_CAT, $OTHER, 0);
$slog($M_OTHER, $OTHER, 1);
$slog($M_UNK, 'legacy-type', 1);
foreach (array($M_DONE, $M_CAT) as $m) q("INSERT INTO stipend_payroll_tb (staff_id, payroll_month, total_days, working_days, a_present, att_statement, created_by) VALUES ('" . esc($PK) . "', '$m', 'SENT', 'SENT', 'SENT', 'sentinel', 'fixture')");

$GLOBAL = array('empusername_login' => 'lop-test', 'empuserauth_login' => 'Global', 'empuserid_login' => '0');
$limit = function ($uid) { return array('empusername_login' => 'lop-test', 'empuserauth_login' => 'Limit', 'empuserid_login' => (string)$uid); };
$gen = function ($sess, $get) { return app_run('stipend_generate_payroll_more.php', array('session' => $sess, 'get' => $get)); };
$f1 = function ($month, $extra = array()) use ($REG, $AY) { return array_merge(array('flag' => '1', 'id' => '0', 's_staff' => $REG, 'ac_year' => $AY, 'pmonth' => (string)strtotime($month), 'tmonth' => (string)strtotime(date('Y-m-t', strtotime($month)))), $extra); };
$f2 = function ($month, $cats, $extra = array()) { return array_merge(array('flag' => '2', 'pmonth' => (string)strtotime($month), 'tmonth' => (string)strtotime(date('Y-m-t', strtotime($month))), 's_cate' => $cats), $extra); };
$J = function ($out) {   // the JSON answer; PHP notices the child displays (display_errors is on there) are skipped
    $j = json_decode(trim(preg_replace('/^\s*(Deprecated|Warning|Notice): .* on line \d+\s*$/m', '', (string)$out)), true);
    return is_array($j) ? $j : array('__raw' => substr((string)$out, 0, 300));
};
$state = function () { return md5(json_encode(array(rowsOf("SELECT * FROM stipend_payroll_tb ORDER BY id"), rowsOf("SELECT * FROM stipend_payroll_log ORDER BY id")))); };
$mark = function () { return (int)one("SELECT MAX(id) FROM log_tb"); };
$logs = function ($since) { return rowsOf("SELECT log_page, log_operation, log_status, log_description FROM log_tb WHERE id > $since AND log_username = 'lop-test' ORDER BY id"); };
$one_log = function ($since, $status, $needle = '') use ($logs) {
    $l = $logs($since);
    return count($l) === 1 && $l[0]['log_page'] === 'stipend_generate_payroll_more.php' && $l[0]['log_operation'] === 'Generate' && $l[0]['log_status'] === $status && ($needle === '' || strpos($l[0]['log_description'], $needle) !== false);
};
$row_of = function ($month) use ($PK) { return rowsOf("SELECT * FROM stipend_payroll_tb WHERE del = 1 AND staff_id = '" . esc($PK) . "' AND payroll_month = '$month'"); };
$log_of = function ($month, $type) { $r = rowsOf("SELECT * FROM stipend_payroll_log WHERE del = 1 AND payroll_month = '$month' AND payroll_type = '" . esc($type) . "'"); return $r ? $r[0] : null; };

/* users: a right on the (disabled) stipend menu, an explicit 0 on it, the Generate Payroll right only, and no right at all */
$uid_of = function ($sql) { $v = one($sql); return $v === null ? null : (string)$v; };
$U_STIP = $MENU ? $uid_of("SELECT user_id FROM authentication_tb WHERE del = 1 AND menu_id = $MENU AND authentication = 1 ORDER BY user_id LIMIT 1") : null;
$U_STIP0 = $MENU ? $uid_of("SELECT user_id FROM authentication_tb WHERE del = 1 AND menu_id = $MENU AND authentication <> 1 AND user_id NOT IN (SELECT user_id FROM authentication_tb WHERE del = 1 AND menu_id = $MENU AND authentication = 1) ORDER BY user_id LIMIT 1") : null;
$GPM = (int)one("SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = 'generate_payroll.php' AND del = 1 AND menu_enable = 1 ORDER BY id LIMIT 1");
$U_GP = $uid_of("SELECT user_id FROM authentication_tb WHERE del = 1 AND menu_id = $GPM AND authentication = 1" . ($MENU ? " AND user_id NOT IN (SELECT user_id FROM authentication_tb WHERE del = 1 AND menu_id = $MENU)" : '') . " ORDER BY user_id LIMIT 1");
$U_NONE = '987654321';

/* ---- 1 direct URL access without a session ------------------------------------------------------------------------------------------------------------- */
$s0 = $state(); $m0 = $mark();
$o1 = $gen(array(), $f1($M_OPEN)); $o2 = $gen(array(), $f2($M_OPEN, $CAT));
t('1a no session (flag 1 and 2): no answer - the endpoint redirects to logout and stops', trim($o1) === '' && trim($o2) === '', array($o1, $o2));
t('1b no session: nothing written, no audit entry', $state() === $s0 && $mark() === $m0);

/* ---- 2 permission ---------------------------------------------------------------------------------------------------------------------------------------- */
t('2a fixture: stipend menu row exists and is disabled; test users found', $MENU > 0 && one("SELECT menu_enable FROM basic_admin_menu_tb WHERE id = $MENU") == 0 && $U_STIP !== null && $U_STIP0 !== null && $U_GP !== null, array($MENU, $U_STIP, $U_STIP0, $U_GP));
foreach (array('a right on the disabled stipend menu' => $U_STIP, 'an explicit 0 on the stipend menu' => $U_STIP0, 'the Generate Payroll right only' => $U_GP, 'no right at all' => $U_NONE) as $who => $uid) {
    $s0 = $state(); $m0 = $mark();
    $r1 = $J($gen($limit($uid), $f1($M_OPEN))); $r2 = $J($gen($limit($uid), $f2($M_OPEN, $CAT)));
    $l = $logs($m0);
    t("2b Limit account with $who: flag 1 and 2 refused (not_authorized)", ($r1[1] ?? '') === 'not_authorized' && ($r2[1] ?? '') === 'not_authorized' && $r2[0] === 0, array($r1, $r2));
    t("2c   ... nothing written; one Denied audit entry per request", $state() === $s0 && count($l) === 2 && $l[0]['log_status'] === 'Denied' && $l[1]['log_status'] === 'Denied' && $l[0]['log_page'] === 'stipend_generate_payroll_more.php' && $l[0]['log_description'] === 'flag 1', $l);
}
t('2d the refusal is a row of the 12-column progress table', strpos($r1[0] ?? '', '<td colspan="12" class="text-danger">Not generated: you do not have the stipend payroll permission.</td>') !== false, $r1);
$r = $J($gen($GLOBAL, $f1($M_OPEN, array('ac_year' => 'bad'))));
t('2e a Global account passes the permission check (the request reaches the input check)', ($r[1] ?? '') === 'invalid_input', $r);
$catOk = (int)one("SELECT COUNT(*) FROM admin_menu_category_tb WHERE del = 1 AND id = (SELECT category_id FROM basic_admin_menu_tb WHERE id = $MENU)");
if ($MENU && $catOk) {
    q("UPDATE basic_admin_menu_tb SET menu_enable = 1 WHERE id = $MENU");
    $ra = $J($gen($limit($U_STIP), $f1($M_OPEN, array('ac_year' => 'bad')))); $rb = $J($gen($limit($U_STIP0), $f1($M_OPEN, array('ac_year' => 'bad'))));
    q("UPDATE basic_admin_menu_tb SET menu_enable = 0 WHERE id = $MENU");
    t('2f with the stipend menu row enabled the live right decides: right = 1 passes, right = 0 refused', ($ra[1] ?? '') === 'invalid_input' && ($rb[1] ?? '') === 'not_authorized', array($ra, $rb));
} else {
    t('2f (stipend menu category not valid in this database: enabled-menu check not applicable)', true);
}

/* ---- 3 SQL injection attempts --------------------------------------------------------------------------------------------------------------------------- */
$inj = array(
    'ac_year OR 1=1'          => $f1($M_OPEN, array('ac_year' => "$AY' OR '1'='1")),
    'ac_year SLEEP'           => $f1($M_OPEN, array('ac_year' => "$AY' AND SLEEP(5) AND '1'='1")),
    'ac_year UNION'           => $f1($M_OPEN, array('ac_year' => "x' UNION SELECT * FROM web_account_setup -- ")),
    's_staff OR 1=1'          => $f1($M_OPEN, array('s_staff' => "$REG' OR '1'='1")),
    's_staff numeric OR'      => $f1($M_OPEN, array('s_staff' => "$REG OR 1=1")),
    's_staff array'           => $f1($M_OPEN, array('s_staff' => array($REG))),
    'pmonth expression'       => $f1($M_OPEN, array('pmonth' => strtotime($M_OPEN) . ' OR 1=1')),
    'tmonth quote'            => $f1($M_OPEN, array('tmonth' => "1' OR '1'='1")),
    'flag 2 s_cate OR'        => $f2($M_OPEN, $CAT . '" OR "1"="1'),
    'flag 2 s_cate DROP'      => $f2($M_OPEN, "$CAT,x\"); DROP TABLE stipend_payroll_log; -- "),
    'flag 2 s_cate Salary'    => $f2($M_DONE, 'Salary'),
    'flag 2 pmonth quote'     => $f2($M_OPEN, $CAT, array('pmonth' => "1' OR '1'='1")),
);
foreach ($inj as $k => $get) {
    $s0 = $state(); $m0 = $mark(); $t0 = microtime(true);
    $r = $J($gen($GLOBAL, $get)); $dt = microtime(true) - $t0;
    $l = $logs($m0);
    t("3a $k: refused (invalid_input), nothing written", ($r[1] ?? '') === 'invalid_input' && $state() === $s0 && $dt < 4, array($r, round($dt, 2)));
    t("3b   ... one Unsuccessful audit entry naming the parameter, payload not stored raw", count($l) === 1 && $l[0]['log_status'] === 'Unsuccessful' && strpos($l[0]['log_description'], 'invalid ') !== false && !preg_match('/[\'"<>;=()]/', $l[0]['log_description']), $l);
}
t('3c the stipend log table still exists', (int)one("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'stipend_payroll_log'") === 1);
/* the helpers bind values: an injected condition is compared literally (an interpolated query would match every completed row / every record) */
$st = cis_stipend_month_state($db, "x' OR '1'='1");
t('3d month state: a payload is compared literally (no completed rows match)', $st['error'] === false && $st['month'] === false && $st['types'] === array(), $st);
t('3e category membership: a payload register number matches nothing', cis_stipend_student_completed($db, "x' OR '1'='1", array($CAT)) === false && cis_stipend_student_completed($db, $REG, array($CAT)) === true);
$n0 = (int)one("SELECT COUNT(*) FROM stipend_payroll_log"); $s0 = md5(json_encode(rowsOf("SELECT * FROM stipend_payroll_log ORDER BY id")));
$payload = $CAT . '" OR "1"="1';
cis_stipend_log_stamp($db, $payload, $M_OPEN, 'lop-test', '2026-10-30 10:00:00', '127.0.0.1');
$new = rowsOf("SELECT payroll_type FROM stipend_payroll_log ORDER BY id DESC LIMIT 1");
t('3f stamp: a payload category is stored literally as one new row, no other row changes', (int)one("SELECT COUNT(*) FROM stipend_payroll_log") === $n0 + 1 && ($new[0]['payroll_type'] ?? '') === $payload && md5(json_encode(rowsOf("SELECT * FROM stipend_payroll_log WHERE payroll_type <> '" . esc($payload) . "' ORDER BY id"))) === $s0, $new);
q("DELETE FROM stipend_payroll_log WHERE payroll_type = '" . esc($payload) . "'");
/* the endpoints no longer build SQL from request values */
$src = (string)file_get_contents("$ROOT/stipend_generate_payroll_more.php");
$gsrc = (string)file_get_contents("$ROOT/generate_payroll_more.php");
$tainted = function ($code, $vars) { $hits = array(); foreach (preg_split('/\R/', $code) as $i => $line) if (preg_match('/mysqli_query\s*\(|\$sql\w*\s*=|\$update_query\s*=/', $line)) foreach ($vars as $v) if (strpos($line, $v) !== false) $hits[] = ($i + 1) . ": $v"; return $hits; };
$h1 = $tainted($src, array('$ac_year', '$s_cate', '$s_student', '$payroll_types', '$fmonth', '$tmonth', '$_REQUEST', '$_GET', '$_POST'));
$h2 = $tainted($gsrc, array('$s_cate', '$payroll_types', '$search_category', '$_REQUEST', '$_GET', '$_POST'));
t('3g stipend endpoint: no query text is built from a request value', $h1 === array(), $h1);
t('3h generate_payroll_more.php: no query text is built from a request value', $h2 === array(), $h2);

/* ---- 4 completed stipend periods ------------------------------------------------------------------------------------------------------------------------ */
$sent = function () use ($M_DONE, $M_CAT, $row_of) { return md5(json_encode(array($row_of($M_DONE), $row_of($M_CAT)))); };
$S_SENT = $sent();
$m0 = $mark(); $s0 = $state();
$r = $J($gen($GLOBAL, $f1($M_DONE)));
t('4a completed month: flag 1 refused (payroll_closed), stored row unchanged', ($r[1] ?? '') === 'payroll_closed' && strpos($r[0], 'is completed') !== false && $state() === $s0 && $sent() === $S_SENT, $r);
t('4b   ... Closed audit entry', $one_log($m0, 'Closed', 'flag 1 ' . $M_DONE . ' student ' . $REG . ' (month completed)'), $logs($m0));
$m0 = $mark();
$r = $J($gen($GLOBAL, $f2($M_DONE, $CAT)));
t('4c completed month: flag 2 refused, nothing stamped, Closed audit entry', ($r[1] ?? '') === 'payroll_closed' && $r[0] === 0 && $state() === $s0 && $one_log($m0, 'Closed', '(month completed)'), array($r, $logs($m0)));
$m0 = $mark();
$r = $J($gen($GLOBAL, $f1($M_CAT)));
t('4d completed category: flag 1 refused for its student, stored row unchanged, Closed audit entry', ($r[1] ?? '') === 'payroll_closed' && strpos($r[0], "category") !== false && $state() === $s0 && $one_log($m0, 'Closed', '(category completed'), array($r, $logs($m0)));
$m0 = $mark(); $before = $log_of($M_CAT, $CAT);
$r = $J($gen($GLOBAL, $f2($M_CAT, "$CAT,$OTHER")));
$after = $log_of($M_CAT, $CAT); $oth = $log_of($M_CAT, $OTHER);
t('4e flag 2 with a completed and an open category: the completed one keeps its stamp, the open one is stamped', ($r[0] ?? null) === 1 && ($r[1] ?? '') === 'payroll_closed' && $after === $before && ($oth['generated_by'] ?? '') === 'lop-test' && (int)$oth['payroll_complete'] === 0, array($r, $after, $oth));
t('4f   ... one Closed audit entry for the completed category', $one_log($m0, 'Closed', 'category ' . $CAT . ' (category completed, not stamped)'), $logs($m0));
$s0 = $state(); $m0 = $mark();
$r = $J($gen($GLOBAL, $f2($M_CAT, $CAT)));
t('4g flag 2 with only completed categories: answer 0, nothing stamped', ($r[0] ?? null) === 0 && ($r[1] ?? '') === 'payroll_closed' && $state() === $s0 && count($logs($m0)) === 1, $r);
$m0 = $mark();
$r = $J($gen($GLOBAL, $f1($M_UNK)));
t('4h a completed row of an unknown type: flag 1 refused (cannot be decided), nothing written', ($r[1] ?? '') === 'payroll_closed' && $row_of($M_UNK) === array() && $state() === $s0 && $one_log($m0, 'Closed', 'undecided'), array($r, $logs($m0)));
q("RENAME TABLE stipend_payroll_log TO stipend_payroll_log_zz");
try {
    $m0 = $mark(); $tb0 = md5(json_encode(rowsOf("SELECT * FROM stipend_payroll_tb ORDER BY id")));
    $ra = $J($gen($GLOBAL, $f1($M_OPEN))); $rb = $J($gen($GLOBAL, $f2($M_OPEN, $CAT)));
    $l = $logs($m0);
    t('4i completion state unreadable: flag 1 and 2 refused, nothing written', ($ra[1] ?? '') === 'payroll_closed' && ($rb[1] ?? '') === 'payroll_closed' && md5(json_encode(rowsOf("SELECT * FROM stipend_payroll_tb ORDER BY id"))) === $tb0, array($ra, $rb));
    t('4j   ... Closed audit entries (status unreadable)', count($l) === 2 && $l[0]['log_status'] === 'Closed' && strpos($l[1]['log_description'], 'status unreadable') !== false, $l);
} finally {
    q("RENAME TABLE stipend_payroll_log_zz TO stipend_payroll_log");
}
t('4k the stored rows of the completed periods are unchanged after all attempts', $sent() === $S_SENT);

/* ---- 5 valid generation ---------------------------------------------------------------------------------------------------------------------------------- */
/* flag 1 calculates the month from the student attendance tables. They are not in the database copies, so there the calculation stops with the same database
   error as before this change (nothing is written); 5a / 5b then check that a valid request passes every new check, and 5h shows that the write stores what
   the previous code stored. With the tables present 5c / 5d check the stored month. */
$ATT_MISSING = array_values(array_filter(array('student_att_tb', 'student_iatt_tb', 'student_pgatt_tb', 'student_pgatt_time', 'student_pgatt_roster'), function ($t) { return !(int)one("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$t'"); }));
$refused = function ($r) { return in_array($r[1] ?? '', array('payroll_closed', 'invalid_input', 'not_authorized'), true); };
$m0 = $mark();
$o = $gen($GLOBAL, $f1($M_OTHER)); $r = $J($o);
t('5a a completed category the student is not in does not block: flag 1 is not refused, no audit entry', !$refused($r) && $logs($m0) === array()
    && ($ATT_MISSING ? (strpos($o, "doesn't exist") !== false && $row_of($M_OTHER) === array()) : count($row_of($M_OTHER)) === 1), array(substr($o, 0, 300)));
$m0 = $mark();
$o = $gen($GLOBAL, $f1($M_OPEN)); $r = $J($o);
t('5b open month: a valid flag 1 request passes every check (not refused, no audit entry)' . ($ATT_MISSING ? ' and reaches the attendance calculation' : ' and answers the student\'s row'), !$refused($r) && $logs($m0) === array()
    && ($ATT_MISSING ? strpos($o, "doesn't exist") !== false : strpos($r[0] ?? '', '<td>' . $REG . '</td>') !== false), array(substr($o, 0, 300)));
if ($ATT_MISSING) {
    echo "SKIP 5c/5d stored month of a real calculation: student attendance tables missing in this database (" . implode(', ', $ATT_MISSING) . ") - see 5h\n";
} else {
    $rows = $row_of($M_OPEN);
    $days = (int)date('t', strtotime($M_OPEN));
    $att = $rows ? json_decode($rows[0]['att_statement'], true) : null;
    t('5c   ... one live row stored with the period, totals and statement', count($rows) === 1 && $rows[0]['p_from_date'] === $M_OPEN && $rows[0]['p_to_date'] === date('Y-m-t', strtotime($M_OPEN)) && (int)$rows[0]['total_days'] === $days
        && $rows[0]['scheduled_days'] === $rows[0]['total_days'] && $rows[0]['a_llp'] === $rows[0]['a_absent'] && $rows[0]['created_by'] === 'lop-test' && is_array($att) && count($att['att'] ?? array()) === $days, $rows ? array_diff_key($rows[0], array('att_statement' => 1)) : $rows);
    $r2 = $J($gen($GLOBAL, $f1($M_OPEN)));
    $rows2 = $row_of($M_OPEN);
    $strip = function ($x) { unset($x['updated_dt'], $x['updated_ip'], $x['updated_by']); return $x; };
    t('5d   ... a second run updates the same row (same id and values, updated_by set)', count($rows2) === 1 && $rows2[0]['id'] === $rows[0]['id'] && $strip($rows2[0]) === $strip($rows[0]) && $rows2[0]['updated_by'] === 'lop-test' && $r2[0] === $r[0], array_diff_assoc($rows2[0] ?? array(), $rows[0] ?? array()));
}
$r = $J($gen($GLOBAL, $f2($M_OPEN, " $CAT , $OTHER ,")));
$a = $log_of($M_OPEN, $CAT); $b = $log_of($M_OPEN, $OTHER);
t('5e open month: flag 2 stamps each listed category (new rows, not completed)', ($r[0] ?? null) === 1 && !isset($r[1]) && ($a['generated_by'] ?? '') === 'lop-test' && ($b['generated_by'] ?? '') === 'lop-test' && (int)$a['payroll_complete'] === 0, array($r, $a, $b));
q("UPDATE stipend_payroll_log SET generated_by = 'earlier', generated_on = '2026-01-01 00:00:00' WHERE id = " . (int)$a['id']);
$r = $J($gen($GLOBAL, $f2($M_OPEN, $CAT)));
$a2 = $log_of($M_OPEN, $CAT);
t('5f   ... stamping again updates the same row', ($r[0] ?? null) === 1 && $a2['id'] === $a['id'] && $a2['generated_by'] === 'lop-test' && $a2['generated_on'] !== '2026-01-01 00:00:00' && (int)one("SELECT COUNT(*) FROM stipend_payroll_log WHERE del = 1 AND payroll_month = '$M_OPEN'") === 2, $a2);
t('5g valid generation writes no audit entry (as before)', $logs($m0) === array(), $logs($m0));
/* 5h-5k the writes store what the previous code stored: its INSERT / UPDATE statements (verbatim from before this change) and the new helpers, run with the
   same values - fractions, a statement with quotes, backslashes, tags and non-ASCII text, the ip widget.php leaves unset (null) - give identical rows */
$EQ = $M_EQ;
$v1 = array('total_days' => 31, 'working_days' => 26.5, 'a_present' => 20.0, 'a_late' => 3, 'a_permission' => 1, 'a_leave' => 2.5, 'a_absent' => 4.5, 'p_from_date' => $EQ, 'p_to_date' => date('Y-m-t', strtotime($EQ)),
            'att_statement' => json_encode(array('att' => array($EQ => 'P'), 'cmd' => array($EQ => "F:La \"q\" 'a' \\ <b>\xc3\xa9</b>"), 'total_days' => 31), true));
$v2 = array_merge($v1, array('working_days' => 25, 'a_present' => 19.5, 'a_absent' => 5, 'att_statement' => json_encode(array('cmd' => array('x' => "it's \\\"")), true)));
$old_tb = function ($pcal_id, $s_id, $payroll_month_ref, $v, $a_username, $a_user_dt, $a_user_ip) use ($db) {
    $total_att_no_of_days = $v['total_days']; $total_att_working_days = $v['working_days']; $total_att_present = $v['a_present']; $total_att_late = $v['a_late'];
    $total_att_permission = $v['a_permission']; $total_leave_count = $v['a_leave']; $total_att_absent = $v['a_absent']; $att_stmt_fdate = $v['p_from_date']; $att_stmt_tdate = $v['p_to_date'];
    $att_stmt_data = addslashes($v['att_statement']);
    if ($pcal_id == '')
        mysqli_query($db, "INSERT INTO stipend_payroll_tb(staff_id, payroll_month, total_days, scheduled_days, working_days, a_present, a_late, a_permission, a_leave, a_absent, a_llp, p_from_date, p_to_date, att_statement, created_dt, created_ip, created_by) VALUES ('$s_id', '$payroll_month_ref', '$total_att_no_of_days', '$total_att_no_of_days', '$total_att_working_days', '$total_att_present', '$total_att_late', '$total_att_permission', '$total_leave_count', '$total_att_absent', '$total_att_absent', '$att_stmt_fdate', '$att_stmt_tdate',  '$att_stmt_data', '$a_user_dt', '$a_user_ip', '$a_username')");
    else
        mysqli_query($db, "UPDATE stipend_payroll_tb SET
        total_days='".$total_att_no_of_days."',
        scheduled_days='".$total_att_no_of_days."',
        working_days='".$total_att_working_days."',
        a_present='".$total_att_present."',
        a_late='".$total_att_late."',
        a_permission='".$total_att_permission."',
        a_leave='".$total_leave_count."',
        a_absent='".$total_att_absent."',
        a_llp='".$total_att_absent."',
        p_from_date='".$att_stmt_fdate."',
        p_to_date='".$att_stmt_tdate."',
        att_statement='".$att_stmt_data."',
        updated_dt='".$a_user_dt."',
        updated_ip='".$a_user_ip."',
        updated_by='".$a_username."'
        WHERE id='".$pcal_id."'");
};
$old_log = function ($pcal_id, $payroll_types, $payroll_month_ref, $a_username, $a_user_dt, $a_user_ip) use ($db) {
    if ($pcal_id == '')
        mysqli_query($db, "INSERT INTO stipend_payroll_log(payroll_type, payroll_month, generated_by, generated_on, generated_ip, updated_dt, updated_ip, updated_by) VALUES ('$payroll_types', '$payroll_month_ref', '$a_username', '$a_user_dt', '$a_user_ip', '$a_user_dt', '$a_user_ip', '$a_username')");
    else
        mysqli_query($db, "UPDATE stipend_payroll_log SET
  generated_by='".$a_username."',
  generated_on='".$a_user_dt."',
  generated_ip='".$a_user_ip."',
  updated_dt='".$a_user_dt."',
  updated_ip='".$a_user_ip."',
  updated_by='".$a_username."'
  WHERE id='".$pcal_id."'");
};
$cmp_tb = function () use ($EQ) { $o = rowsOf("SELECT * FROM stipend_payroll_tb WHERE payroll_month = '$EQ' AND staff_id IN ('eq-old', 'eq-new') ORDER BY staff_id DESC"); foreach ($o as &$x) unset($x['id'], $x['staff_id']); return $o; };
$cmp_log = function () use ($EQ) { $o = rowsOf("SELECT * FROM stipend_payroll_log WHERE payroll_month = '$EQ' AND payroll_type IN ('eq_old', 'eq_new') ORDER BY payroll_type DESC"); foreach ($o as &$x) unset($x['id'], $x['payroll_type']); return $o; };
$old_tb('', 'eq-old', $EQ, $v1, 'lop-test', '2026-10-30 10:00:00', null);
cis_stipend_payroll_save($db, 'eq-new', $EQ, $v1, 'lop-test', '2026-10-30 10:00:00', null);
$c = $cmp_tb();
t('5h stipend_payroll_tb insert: the same row as the previous INSERT (statement JSON stored unchanged)', count($c) === 2 && $c[0] === $c[1] && $c[1]['att_statement'] === $v1['att_statement'] && $c[1]['created_ip'] === '', $c);
$old_tb(one("SELECT id FROM stipend_payroll_tb WHERE staff_id = 'eq-old' AND payroll_month = '$EQ'"), 'eq-old', $EQ, $v2, 'lop-test2', '2026-10-30 11:00:00', null);
cis_stipend_payroll_save($db, 'eq-new', $EQ, $v2, 'lop-test2', '2026-10-30 11:00:00', null);
$c = $cmp_tb();
t('5i stipend_payroll_tb update: the same row as the previous UPDATE', count($c) === 2 && $c[0] === $c[1] && $c[1]['working_days'] === '25' && $c[1]['a_present'] === '19.5' && $c[1]['updated_by'] === 'lop-test2' && $c[1]['att_statement'] === $v2['att_statement'], $c);
$old_log('', 'eq_old', $EQ, 'lop-test', '2026-10-30 10:00:00', null);
cis_stipend_log_stamp($db, 'eq_new', $EQ, 'lop-test', '2026-10-30 10:00:00', null);
$c = $cmp_log();
t('5j stipend_payroll_log insert: the same row as the previous INSERT', count($c) === 2 && $c[0] === $c[1] && $c[1]['generated_by'] === 'lop-test' && $c[1]['payroll_complete'] === '0', $c);
$old_log(one("SELECT id FROM stipend_payroll_log WHERE payroll_type = 'eq_old' AND payroll_month = '$EQ'"), 'eq_old', $EQ, 'lop-test2', '2026-10-30 11:00:00', null);
cis_stipend_log_stamp($db, 'eq_new', $EQ, 'lop-test2', '2026-10-30 11:00:00', null);
$c = $cmp_log();
t('5k stipend_payroll_log update: the same row as the previous UPDATE', count($c) === 2 && $c[0] === $c[1] && $c[1]['generated_on'] === '2026-10-30 11:00:00', $c);

/* ---- 6 generate_payroll_more.php flag 2 (salary) ---------------------------------------------------------------------------------------------------------- */
$SM = one("SELECT payroll_month FROM staff_payroll_log WHERE del = 1 AND payroll_type = 'Salary' AND payroll_complete = 0 AND payroll_month IN (SELECT payroll_month FROM staff_payroll_log WHERE del = 1 AND payroll_type REGEXP '^[0-9]+$') ORDER BY payroll_month DESC LIMIT 1");
t('6a fixture: an open salary month with category rows', $SM !== null, $SM);
snapshot('staff_payroll_log', '1=1');   // the whole table: an injected s_cate (on code without this fix) could re-stamp a row of any month
$sal = function () { return md5(json_encode(rowsOf("SELECT * FROM staff_payroll_log ORDER BY id"))); };
$gp = function ($cats) use ($GLOBAL, $SM) { return app_run('generate_payroll_more.php', array('session' => $GLOBAL, 'get' => array('flag' => '2', 'pmonth' => (string)strtotime($SM), 's_cate' => $cats))); };
$cats = array_column(rowsOf("SELECT payroll_type FROM staff_payroll_log WHERE del = 1 AND payroll_month = '" . esc($SM) . "' AND payroll_type REGEXP '^[0-9]+$' ORDER BY id LIMIT 2"), 'payroll_type');
foreach (array('quote OR' => $cats[0] . '" OR "1"="1', 'second value' => $cats[0] . ',1 OR 1=1', 'Salary' => $cats[0] . ',Salary', 'subquery' => '(SELECT 1)') as $k => $v) {
    $s0 = $sal(); $m0 = $mark();
    $r = $J($gp($v)); $l = $logs($m0);
    t("6b salary flag 2, s_cate $k: refused as a whole, nothing stamped", ($r[1] ?? '') === 'invalid_input' && $r[0] === 0 && $sal() === $s0, $r);
    t("6c   ... one Unsuccessful audit entry, payload not stored raw", count($l) === 1 && $l[0]['log_page'] === 'generate_payroll_more.php' && $l[0]['log_status'] === 'Unsuccessful' && strpos($l[0]['log_description'], 'flag 2 invalid s_cate') === 0 && !preg_match('/[\'"<>;=()]/', $l[0]['log_description']), $l);
}
q("UPDATE staff_payroll_log SET generated_by = 'earlier' WHERE del = 1 AND payroll_month = '" . esc($SM) . "' AND payroll_type IN ('" . implode("','", array_map('esc', $cats)) . "')");
$others = function () use ($SM) { return md5(json_encode(rowsOf("SELECT * FROM staff_payroll_log WHERE payroll_month <> '" . esc($SM) . "' ORDER BY id"))); };
$o0 = $others(); $n0 = (int)one("SELECT COUNT(*) FROM staff_payroll_log"); $m0 = $mark();
$r = $J($gp(implode(' , ', $cats) . ',999999'));
$st = rowsOf("SELECT payroll_type, generated_by, payroll_complete FROM staff_payroll_log WHERE del = 1 AND payroll_month = '" . esc($SM) . "' AND payroll_type IN ('" . implode("','", array_map('esc', $cats)) . "','999999') ORDER BY payroll_type");
t('6d valid category list: existing rows re-stamped, a new category inserted, other months unchanged', ($r[0] ?? null) === 1 && count($st) === count($cats) + 1 && count(array_filter($st, function ($x) { return $x['generated_by'] === 'lop-test' && (int)$x['payroll_complete'] === 0; })) === count($cats) + 1 && (int)one("SELECT COUNT(*) FROM staff_payroll_log") === $n0 + 1 && $others() === $o0, array($r, $st));
t('6e   ... no audit entry for a valid stamp (as before)', $logs($m0) === array(), $logs($m0));

/* ==== the generation page (sections 7-11) ================================================================================================================= */
/* fixture: students of the page's categories and the academic years of its Category list, all of them values no real record uses */
$YUG = '2091-2092'; $YPG = '2093-2094'; $YOTHER = '2095-2096';
$FXW = "register_no LIKE '99070%' OR register_no = 'B907015'";
$BS = (int)one("SELECT id FROM basic_setup_tb WHERE del = 1 AND del = 1 LIMIT 1");   // the page's query: the one live row holds the academic years
$UG_C = one("SELECT id FROM basic_setup_course_tb WHERE course_name='U.G' AND del=1");   // the page's query: its first U.G course
$PG_C = array_column(rowsOf("SELECT id FROM basic_setup_course_tb WHERE course_name = 'P.G' AND del = 1 ORDER BY id LIMIT 2"), 'id');
$fx_ok = $BS > 0 && (int)one("SELECT COUNT(*) FROM basic_setup_tb WHERE del = 1") === 1 && $UG_C !== null && count($PG_C) === 2
    && (int)one("SELECT COUNT(*) FROM student_profile_tb WHERE $FXW") === 0 && (int)one("SELECT COUNT(*) FROM student_academic_tb WHERE $FXW OR academic_year IN ('$YUG', '$YPG', '$YOTHER')") === 0;
t('7.0 fixture: one live basic_setup_tb row, a U.G and two P.G courses; the fixture register numbers and academic years are unused', $fx_ok);
if (!$fx_ok) { echo "\n$pass passed, $fail failed\n"; exit(1); }
$AI = array(); foreach (array('student_profile_tb', 'student_academic_tb') as $t) $AI[$t] = (int)one("SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$t'");
snapshot('student_profile_tb', $FXW); snapshot('student_academic_tb', $FXW); snapshot('basic_setup_tb', "id = $BS");
register_shutdown_function(function () use ($AI) {   // after restore_all() (registered first)
    foreach ($AI as $t => $n) q("ALTER TABLE $t AUTO_INCREMENT = $n");
    // code without the login exit (an unfixed tree) logs the no-session requests of sections 7 and 12 under an empty user name
    q("DELETE FROM log_tb WHERE id > " . (int)$GLOBALS['maxLog'] . " AND log_username = '' AND (log_page LIKE '%stipend_generate%' OR log_page LIKE 'zz_tmp_stip_w_%')");
});
$stu = function ($reg, $course, $year, $ay, $left = '0000-00-00') {
    q("INSERT INTO student_profile_tb (register_no, student_name, student_initial, admission_date, releaving_date, academic_year, course_id, att_category, del) VALUES ('$reg', 'Fixture', '', '2020-06-01', '$left', '$ay', '$course', '', 1)");
    q("INSERT INTO student_academic_tb (register_no, course_id, academic_year, current_year, academic_type, del) VALUES ('$reg', " . (int)$course . ", '$ay', $year, '', 1)");
};
$stu('9907001', $UG_C, 5, $YUG);                 // CRRI (UG year 5) of the UG academic year
$stu('9907002', $UG_C, 5, $YOTHER);              // CRRI of another academic year: in no listed category
$stu('9907003', $UG_C, 5, $YPG);                 // CRRI of the PG academic year (one academic year for all categories, 10d)
$stu('9907011', $PG_C[0], 1, $YPG);              // PG year 1
$stu('9907012', $PG_C[1], 1, $YPG);              // PG year 1, the second P.G course
$stu('9907013', $PG_C[0], 2, $YPG);              // PG year 2
$stu('9907014', $PG_C[0], 1, $YPG, '2026-01-31');   // PG year 1, left before the months generated here: not listed
$stu('B907015', $PG_C[0], 1, $YPG);              // PG year 1, a register number with a letter
q("UPDATE basic_setup_tb SET ug_academic_year = '$YUG', pg_academic_year = '$YPG' WHERE id = $BS");
$C_UG = "ug_5_$YUG"; $C_PG1 = "pg_1_$YPG"; $C_PG2 = "pg_2_$YPG"; $C_PG3 = "pg_3_$YPG";
t('7.1 fixture: the page offers the fixture categories', cis_stipend_page_categories($db) === array($C_UG, $C_PG1, $C_PG2, $C_PG3), cis_stipend_page_categories($db));
$slog($M_PCAT, $C_PG1, 1); $slog($M_PCAT, $C_PG2, 0);   // a month with one completed page category
$PM_OPEN = date('m-Y', strtotime($M_OPEN)); $PM_DONE = date('m-Y', strtotime($M_DONE)); $PM_PCAT = date('m-Y', strtotime($M_PCAT));
$pg = function ($sess, $post = null, $script = 'stipend_generate_payroll.php') { return app_run($script, $post === null ? array('session' => $sess, 'get' => array()) : array('session' => $sess, 'post' => $post)); };
$gp_post = function ($month, $cats, $regs = '') { return array('payroll_month' => $month, 'search_category' => $cats, 'g_staff_list' => $regs, 'Submit' => 'Generate'); };
$inputs = function ($html, $name) { $o = array(); preg_match_all('#<input\b[^>]*>#i', (string)$html, $m); foreach ($m[0] as $tag) if (preg_match('#\bname="' . preg_quote($name, '#') . '"#', $tag) && preg_match('#\bvalue="([^"]*)"#', $tag, $v)) $o[] = html_entity_decode($v[1], ENT_QUOTES); return $o; };
$months = function ($html) { preg_match_all('#<option value = "(\d\d-\d{4})"#', (string)$html, $m); return $m[1]; };
$notes = function ($html) { preg_match_all('#class="alert alert-([a-z]+)">(.*?)</div>#s', (string)$html, $m); return array_map(function ($a, $b) { return "$a: " . html_entity_decode(strip_tags($b), ENT_QUOTES); }, $m[1], $m[2]); };
$has_note = function ($html, $needle) use ($notes) { foreach ($notes($html) as $n) if (strpos($n, $needle) !== false) return true; return false; };
$listed = function ($html) use ($inputs) { return strpos((string)$html, 'name="pmonth"') !== false ? $inputs($html, 's_student[]') : null; };   // null: no generation started
$plogs = function ($since) use ($logs) { return array_values(array_filter($logs($since), function ($l) { return $l['log_page'] === 'stipend_generate_payroll.php'; })); };
$clean_desc = function ($l) { return !preg_match('/[\'"<>;=()]/', $l['log_description']); };

/* ---- 7 the page: direct URL access and permission --------------------------------------------------------------------------------------------------------- */
$s0 = $state(); $m0 = $mark();
$a = $pg(array()); $b = $pg(array(), $gp_post($PM_OPEN, array($C_UG)));
t('7a page, no session (GET and POST): nothing is emitted - redirect to logout, the page stops', $a === '' && $b === '', array(strlen($a), strlen($b)));
t('7b   ... nothing written, no audit entry', $state() === $s0 && $mark() === $m0);
foreach (array('a right on the disabled stipend menu' => $U_STIP, 'an explicit 0 on the stipend menu' => $U_STIP0, 'the Generate Payroll right only' => $U_GP, 'no right at all' => $U_NONE) as $who => $uid) {
    $m0 = $mark();
    $a = $pg($limit($uid)); $b = $pg($limit($uid), $gp_post($PM_OPEN, array($C_UG, $C_PG1)));
    $l = $plogs($m0);
    t("7c Limit account with $who: the page is refused (GET and POST) before any output - redirect to the welcome page", $a === '' && $b === '', array(strlen($a), strlen($b)));
    t("7d   ... one Denied audit entry per request (View / Generate), nothing written", count($l) === 2 && $l[0]['log_status'] === 'Denied' && $l[0]['log_operation'] === 'View' && $l[1]['log_status'] === 'Denied' && $l[1]['log_operation'] === 'Generate' && count($logs($m0)) === 2 && $state() === $s0, $l);
}
$html = $pg($GLOBAL);
t('7e a Global account opens the page: the month list is shown', strpos($html, 'name="payroll_month"') !== false && in_array($PM_OPEN, $months($html), true), array(strlen($html), $notes($html)));
if ($MENU && $catOk) {
    q("UPDATE basic_admin_menu_tb SET menu_enable = 1 WHERE id = $MENU");
    $a = $pg($limit($U_STIP)); $b = $pg($limit($U_STIP0));
    q("UPDATE basic_admin_menu_tb SET menu_enable = 0 WHERE id = $MENU");
    t('7f with the stipend menu row enabled the live right decides: right = 1 opens the page, right = 0 refused', strpos($a, 'name="payroll_month"') !== false && $b === '', array(strlen($a), strlen($b)));
} else {
    t('7f (stipend menu category not valid in this database: enabled-menu check not applicable)', true);
}

/* ---- 8 the page: form checks (SQL injection attempts, register numbers, month) ---------------------------------------------------------------------------- */
$pinj = array(
    'category OR 1=1'        => array('search_category', $gp_post($PM_OPEN, array("$C_PG1\" OR \"1\"=\"1"))),
    'category SLEEP'         => array('search_category', $gp_post($PM_OPEN, array("$C_PG1\" AND SLEEP(5) AND \"1\"=\"1"))),
    'category UNION'         => array('search_category', $gp_post($PM_OPEN, array('pg_1_x" UNION SELECT member_id FROM web_account_setup -- '))),
    'category not offered'   => array('search_category', $gp_post($PM_OPEN, array('pg_1_2001-2002'))),
    'category not a list'    => array('search_category', $gp_post($PM_OPEN, $C_PG1)),
    'category nested list'   => array('search_category', $gp_post($PM_OPEN, array(array($C_PG1)))),
    'register OR 1=1'        => array('g_staff_list', $gp_post($PM_OPEN, array($C_PG1), "9907011' OR '1'='1")),
    'register list breakout' => array('g_staff_list', $gp_post($PM_OPEN, array($C_PG1), "9907011') OR ('1'='1")),
    'register SLEEP'         => array('g_staff_list', $gp_post($PM_OPEN, array($C_PG1), "9907011' AND SLEEP(5) AND '1'='1")),
    'register UNION'         => array('g_staff_list', $gp_post($PM_OPEN, array($C_PG1), "x' UNION SELECT member_id FROM web_account_setup -- ")),
    'register not text'      => array('g_staff_list', $gp_post($PM_OPEN, array($C_PG1), array('9907011'))),
    'register line breaks'   => array('g_staff_list', $gp_post($PM_OPEN, array($C_PG1), "9907011\n9907012")),
    'month quote'            => array('payroll_month', $gp_post("$PM_OPEN' OR '1'='1", array($C_PG1))),
    'month before the list'  => array('payroll_month', $gp_post('01-2017', array($C_PG1))),
    'month in the future'    => array('payroll_month', $gp_post('01-2099', array($C_PG1))),
);
foreach ($pinj as $k => $c) {
    list($param, $post) = $c;
    $s0 = $state(); $m0 = $mark(); $t0 = microtime(true);
    $h = $pg($GLOBAL, $post); $dt = microtime(true) - $t0;
    $l = $plogs($m0);
    t("8a $k: refused (invalid $param), nothing listed, nothing written", $listed($h) === null && $has_note($h, "Not generated: invalid request ($param).") && $state() === $s0 && $dt < 4, array($notes($h), round($dt, 2), strlen($h)));
    t("8b   ... one Unsuccessful audit entry naming the field, payload not stored raw", count($l) === 1 && count($logs($m0)) === 1 && $l[0]['log_status'] === 'Unsuccessful' && strpos($l[0]['log_description'], "invalid $param") === 0 && $clean_desc($l[0]), $l);
}
$m0 = $mark();
$h = $pg($GLOBAL, $gp_post($PM_OPEN, array($C_PG1, $C_PG2), " 9907011 , 9907013,B907015 ,"));
$l = $plogs($m0);
t('8c valid Register No list (spaces, a trailing comma, a letter): accepted, only those students are listed', $listed($h) === array('9907011', 'B907015', '9907013') && count($l) === 1 && $l[0]['log_status'] === 'Successful', array($listed($h), $notes($h), $l));
t('8d   ... the list is shown back escaped in the Register No box', strpos($h, '<textarea name="g_staff_list"  class="form-control"> 9907011 , 9907013,B907015 ,</textarea>') !== false);
$psrc = (string)file_get_contents("$ROOT/stipend_generate_payroll.php");
$ptaint = array(); foreach (preg_split('/\R/', $psrc) as $i => $line) if (!preg_match('#^\s*//#', $line) && preg_match('/mysqli_query\s*\(|mysqli_prepare\s*\(|\$sql\w*\s*=/', $line)) foreach (array('$search_category', '$course_acyear', '$current_year', '$course_name', '$g_staff_list', '$s_stid', '$stf_list', '$student_search_list', '$student_search_str', '$course_id_str', '$payroll_month', '$_POST', '$_REQUEST', '$_GET') as $v) if (strpos($line, $v) !== false) $ptaint[] = ($i + 1) . ": $v";
t('8e page: no query text is built from a form value (the only pieces added to a query are placeholder lists)', $ptaint === array() && preg_match_all("/implode\(' OR ',array_fill\(0,count\(\\\$(student_search_list|course_id_list)\),'A\.(register_no|course_id)=\?'\)\)/", $psrc) === 2, $ptaint);

/* ---- 9 the page: completed periods ------------------------------------------------------------------------------------------------------------------------ */
$s0 = $state(); $S_SENT9 = $sent();
$html = $pg($GLOBAL); $ml = $months($html);
t('9a month list: the completed month is not offered; a month with a completed category is offered and marked; the open month is offered', !in_array($PM_DONE, $ml, true) && in_array($PM_OPEN, $ml, true)
    && strpos($html, '<option value = "' . $PM_PCAT . '" style="background-color:#96CD6D;"') !== false && strpos($html, '<option value = "' . $PM_OPEN . '"   >') !== false, $ml);
$m0 = $mark();
$h = $pg($GLOBAL, $gp_post($PM_DONE, array($C_UG, $C_PG1)));
$l = $plogs($m0);
t('9b generation request for the completed month: refused, nothing listed', $listed($h) === null && $has_note($h, 'is completed'), $notes($h));
t('9c   ... one Closed audit entry (month completed), no Successful entry', count($l) === 1 && $l[0]['log_status'] === 'Closed' && strpos($l[0]['log_description'], $M_DONE . ' categories ') === 0 && strpos($l[0]['log_description'], '(month completed)') !== false, $l);
$m0 = $mark();
$h = $pg($GLOBAL, $gp_post($PM_PCAT, array($C_UG, $C_PG1, $C_PG2)));
$l = $plogs($m0);
t('9d month with a completed category: its students are not listed, the open categories are (and only they are sent to the endpoint)', $listed($h) === array('9907001', '9907013') && $inputs($h, 's_cate') === array("$C_UG,$C_PG2") && $has_note($h, "completed for $C_PG1"), array($listed($h), $inputs($h, 's_cate'), $notes($h)));
t('9e   ... a Closed audit entry for the completed category, then the Successful entry of the generation', count($l) === 2 && $l[0]['log_status'] === 'Closed' && $l[0]['log_description'] === "$M_PCAT categories $C_PG1 (category completed, not listed)" && $l[1]['log_status'] === 'Successful', $l);
$m0 = $mark();
$h = $pg($GLOBAL, $gp_post($PM_PCAT, array($C_PG1)));
$l = $plogs($m0);
t('9f only completed categories: refused, nothing listed; one Closed audit entry', $listed($h) === null && $has_note($h, 'Not generated') && count($l) === 1 && $l[0]['log_status'] === 'Closed', array($notes($h), $l));
q("RENAME TABLE stipend_payroll_log TO stipend_payroll_log_zz");
try {
    $m0 = $mark();
    $a = $pg($GLOBAL); $h = $pg($GLOBAL, $gp_post($PM_OPEN, array($C_UG)));
    $l = $plogs($m0);
    t('9g completion state unreadable: no month is offered, a notice is shown (no error page)', $months($a) === array() && $has_note($a, 'could not be read') && strpos($a, 'name="payroll_month"') !== false && stripos($a, 'Fatal error') === false, array($months($a), $notes($a)));
    t('9h   ... a generation request is refused (nothing listed), Closed audit entry (status unreadable)', $listed($h) === null && $has_note($h, 'could not be read') && count(array_filter($l, function ($x) { return $x['log_status'] === 'Closed' && strpos($x['log_description'], '(status unreadable)') !== false; })) === 1, array($notes($h), $l));
} finally {
    q("RENAME TABLE stipend_payroll_log_zz TO stipend_payroll_log");
}
t('9i the page wrote nothing to the stipend tables; the stored rows of the completed periods are unchanged', $state() === $s0 && $sent() === $S_SENT9);

/* ---- 10 mixed UG / PG categories: each student's academic year --------------------------------------------------------------------------------------------- */
/* generatePayroll() of the page sends one flag 1 request per listed student; the endpoint looks the student's academic record up by the ac_year of that
   request (student_academic_tb: academic_year + register_no). The page's own script is run on its response (node, _stipend_page_js.js). */
$own = function ($ay, $reg) use ($db) {   // the endpoint's academic record lookup (same statement), as a count
    $st = mysqli_prepare($db, "SELECT COUNT(*) FROM student_academic_tb WHERE del=1  AND academic_year=?  AND register_no=?");
    mysqli_stmt_bind_param($st, 'ss', $ay, $reg); mysqli_stmt_execute($st); return (int)mysqli_fetch_row(mysqli_stmt_get_result($st))[0];
};
$NODE = (bool)preg_match('/^v\d+/', trim((string)shell_exec('node --version 2>&1')));
$js = function ($html) use ($ROOT) {
    $f = tempnam(sys_get_temp_dir(), 'sjs'); file_put_contents($f, $html);
    $o = shell_exec('node ' . escapeshellarg("$ROOT/regression/payroll/_stipend_page_js.js") . ' ' . escapeshellarg($f) . ' 2>&1'); unlink($f);
    $j = json_decode((string)$o, true);
    $out = array();
    foreach ((is_array($j) ? ($j['urls'] ?? array()) : array()) as $u) { parse_str((string)parse_url($u, PHP_URL_QUERY), $p); $out[] = $p; }
    return is_array($j) && isset($j['urls']) ? $out : array('error' => substr((string)$o, 0, 300));
};
$h = $pg($GLOBAL, $gp_post($PM_OPEN, array($C_UG, $C_PG1, $C_PG2)));
$L = $listed($h); $Y = $inputs($h, 's_acyear[]');
t('10a mixed UG and PG categories with different academic years: every listed student carries the academic year of its own category', $L === array('9907001', '9907011', '9907012', 'B907015', '9907013') && $Y === array($YUG, $YPG, $YPG, $YPG, $YPG), array($L, $Y));
if ($NODE) {
    $req = $js($h);
    $f1s = array_values(array_filter($req, function ($p) { return ($p['flag'] ?? '') === '1'; }));
    $last = end($req);
    $okreq = count($f1s) === count($L) && ($last['flag'] ?? '') === '2' && ($last['s_cate'] ?? '') === "$C_UG,$C_PG1,$C_PG2";
    $found = array();
    foreach ($f1s as $i => $p) { $okreq = $okreq && $p['s_staff'] === $L[$i] && $p['ac_year'] === $Y[$i] && $p['pmonth'] === (string)strtotime($M_OPEN) && $p['id'] === (string)$i; $found[] = $own($p['ac_year'], $p['s_staff']); }
    t("10b the page's script sends each student with its own category's academic year (one flag 1 request per student, then flag 2)", $okreq, $req);
    t('10c   ... for every request the endpoint finds the student\'s own academic record', $found === array(1, 1, 1, 1, 1), $found);
    t('10d   (the first category\'s year, which the page sent to every student before, finds no record of the PG students)', $own($YUG, '9907011') === 0 && $own($YUG, '9907013') === 0 && $own($YUG, '9907001') === 1);
    $m0 = $mark(); $r = $J($gen($GLOBAL, $f1s[1])); $r0 = $J($gen($GLOBAL, $f1s[0]));
    t('10e   ... the endpoint accepts these requests (a PG and the UG student pass every check: not refused, no audit entry)', !$refused($r) && !$refused($r0) && $logs($m0) === array(), array($r, $r0));
} else {
    echo "SKIP 10b-10e node is not available: the page's script was not run (10a checks the values it reads)\n";
}
q("UPDATE basic_setup_tb SET ug_academic_year = '$YPG' WHERE id = $BS");   // one academic year for every category
$h = $pg($GLOBAL, $gp_post($PM_OPEN, array("ug_5_$YPG", $C_PG1)));
$L2 = $listed($h);
$same = $NODE ? array_values(array_unique(array_column(array_filter($js($h), function ($p) { return ($p['flag'] ?? '') === '1'; }), 'ac_year'))) : array_values(array_unique($inputs($h, 's_acyear[]')));
t('10f one academic year for all categories: every student is sent with that year - the year the page sent to every student before (no change)', $L2 === array('9907003', '9907011', '9907012', 'B907015') && $same === array($YPG), array($L2, $same));
q("UPDATE basic_setup_tb SET ug_academic_year = '$YUG' WHERE id = $BS");
$h = $pg($GLOBAL, $gp_post($PM_OPEN, array($C_PG1, $C_PG2)));
t('10g PG categories only: every student with the PG year (no change)', $listed($h) === array('9907011', '9907012', 'B907015', '9907013') && array_values(array_unique($inputs($h, 's_acyear[]'))) === array($YPG));

/* ---- 11 the student list is the previous one ------------------------------------------------------------------------------------------------------------- */
/* the listing queries of the page before this change, verbatim (built as strings - only valid values are given here), against the page's list */
$old_list = function ($cats, $payroll_month_ref, $g_staff_list) use ($db) {
    $student_search_str = '';
    if ($g_staff_list) {
        foreach (explode(',', $g_staff_list) as $s_stid) { $s_stid = trim($s_stid); if ($s_stid) $student_search_str .= " A.register_no='$s_stid' OR"; }
        if ($student_search_str) $student_search_str = " AND (" . substr($student_search_str, 0, -2) . ")";
    }
    $out = array();
    foreach ($cats as $course) {
        $course_details = explode('_', $course); $course_name = $course_details[0]; $current_year = $course_details[1]; $course_acyear = $course_details[2];
        $sql_sub = null;
        if ($course_name == 'ug') {
            $course_id_res = mysqli_fetch_array(mysqli_query($db, "SELECT id FROM `basic_setup_course_tb` WHERE course_name='U.G' AND del=1"));
            $course_id = $course_id_res[0];
            $sql_sub = 'SELECT A.register_no FROM student_academic_tb AS A INNER JOIN student_profile_tb AS B ON A.register_no=B.register_no WHERE A.del=1 AND B.del=1 AND A.course_id="' . $course_id . '" AND A.academic_year="' . $course_acyear . '"  AND A.current_year="' . $current_year . '" AND (B.releaving_date="0000-00-00" OR B.releaving_date>"' . $payroll_month_ref . '") ' . $student_search_str . '  ORDER BY A.academic_year DESC, A.register_no ASC';
        }
        if ($course_name == 'pg') {
            $course_id_sel = mysqli_query($db, "SELECT id FROM `basic_setup_course_tb` WHERE course_name='P.G' AND del=1");
            $course_id_str = '';
            while (($course_id_res = mysqli_fetch_array($course_id_sel)) != false) $course_id_str .= ' A.course_id="' . $course_id_res[0] . '" OR ';
            if ($course_id_str) $course_id_str = ' AND (' . substr($course_id_str, 0, -3) . ')';
            $sql_sub = 'SELECT A.register_no FROM student_academic_tb AS A INNER JOIN student_profile_tb AS B ON A.register_no=B.register_no WHERE A.del=1 AND B.del=1 AND A.academic_year="' . $course_acyear . '"  AND A.current_year="' . $current_year . '"  ' . $course_id_str . ' AND (B.releaving_date="0000-00-00" OR B.releaving_date>"' . $payroll_month_ref . '") ' . $student_search_str . ' ORDER BY A.academic_year DESC, A.register_no ASC';
        }
        $r = mysqli_query($db, $sql_sub);
        while ($r && ($x = mysqli_fetch_array($r)) != false) $out[] = trim($x[0]);
    }
    return $out;
};
foreach (array(
    'all four categories'          => array(array($C_UG, $C_PG1, $C_PG2, $C_PG3), ''),
    'with a Register No filter'    => array(array($C_UG, $C_PG1, $C_PG2), '9907001, 9907012 ,B907015,9907002'),
    'CRRI only'                    => array(array($C_UG), ''),
    'a category without students'  => array(array($C_PG3), ''),
) as $k => $c) {
    $h = $pg($GLOBAL, $gp_post($PM_OPEN, $c[0], $c[1]));
    $want = $old_list($c[0], $M_OPEN, $c[1]);
    t("11 student list, $k: the same students in the same order as the previous queries", $listed($h) === $want && ($k !== 'a category without students' || $want === array()), array($listed($h), $want));
}

/* ---- 12 the retired generators and the widget/ copies ----------------------------------------------------------------------------------------------------- */
/* widget/ copies run as root-level copies (their include('widget.php') then loads the main widget.php and this database; at their own path widget/config.php
   would connect elsewhere) - the login exit is also checked in the source: it comes before anything is loaded */
snapshot('pg_stipend_payroll_tb', '1=1'); snapshot('pg_stipend_payroll_log', '1=1');   // real (2022) rows: an unfixed generator would change them
$pgstate = function () { $o = array(); foreach (array('pg_stipend_payroll_tb', 'pg_stipend_payroll_log') as $tb) { $r = array_map('json_encode', rowsOf("SELECT * FROM $tb")); sort($r); $o[] = $r; } return md5(json_encode($o)); };
$all = function () use ($state, $pgstate) { return $state() . $pgstate(); };
$tmpc = array();
register_shutdown_function(function () use (&$tmpc) { foreach ($tmpc as $f) @unlink($f); });
$runnable = function ($f) use ($ROOT, &$tmpc) {
    if (strpos($f, 'widget/') !== 0) return $f;
    $c = 'zz_tmp_stip_w_' . basename($f); $tmpc[] = "$ROOT/$c"; copy("$ROOT/$f", "$ROOT/$c"); return $c;
};
$exit_first = function ($f) use ($ROOT) { $s = (string)file_get_contents("$ROOT/$f"); $h = strpos($s, 'header("location:logout");'); $e = strpos($s, 'exit;'); $i = strpos($s, "include('widget.php');"); return $h !== false && $e !== false && $i !== false && $h < $e && $e < $i && trim(substr($s, $h + 26, $e - $h - 26)) === ''; };
$rlogs = function ($since, $f) { return rowsOf("SELECT log_operation, log_status, log_description FROM log_tb WHERE id > $since AND log_page = '" . esc(basename($f)) . "' ORDER BY id"); };   // insert_log() keeps the file name only
$wsfx = function ($f) { return strpos($f, 'widget/') === 0 ? ', widget/ copy' : ''; };
foreach (array('pg_stipend_generate_more.php' => 13, 'widget/pg_stipend_generate_more.php' => 13, 'widget/stipend_generate_payroll_more.php' => 12) as $f => $cols) {
    $run = $runnable($f);
    $call = function ($sess, $get) use ($run) { return app_run($run, array('session' => $sess, 'get' => $get)); };
    $f1r = array('flag' => '1', 'id' => '0', 's_staff' => $REG, 'ac_year' => "$AY' OR '1'='1", 'pmonth' => (string)strtotime($M_OPEN), 'tmonth' => (string)strtotime(date('Y-m-t', strtotime($M_OPEN))));
    $f2r = array('flag' => '2', 'pmonth' => (string)strtotime($M_OPEN), 's_cate' => 'zz_retired_test" OR "1"="1');
    t("12a $f: the login redirect stops the script before anything is loaded", $exit_first($f));
    $s0 = $all(); $m0 = $mark();
    $a = $call(array(), $f1r); $b = $call(array(), $f2r);
    t("12b $f, no session (flag 1 and 2): nothing is emitted, nothing written, no audit entry", $a === '' && $b === '' && $all() === $s0 && $mark() === $m0, array(strlen($a), strlen($b)));
    foreach (array('Global' => $GLOBAL, 'Limit with the stipend right' => $limit($U_STIP)) as $who => $sess) {
        $s0 = $all(); $m0 = $mark(); $t0 = microtime(true);
        $r1 = $J($call($sess, $f1r)); $r2 = $J($call($sess, $f2r)); $r3 = $J($call($sess, array('flag' => '2', 'pmonth' => (string)strtotime($M_OPEN), 's_cate' => 'zz_retired_test')));
        $dt = microtime(true) - $t0;
        $l = $rlogs($m0, $f);
        t("12c $f, $who: flag 1 and 2 refused as retired (also a valid flag 2), nothing written", ($r1[1] ?? '') === 'retired' && ($r2[1] ?? '') === 'retired' && ($r3[1] ?? '') === 'retired' && $r2[0] === 0
            && strpos($r1[0] ?? '', '<td colspan="' . $cols . '" class="text-danger">Not generated: this stipend generator is retired.</td>') !== false && $all() === $s0 && $dt < 6, array($r1, $r2, $r3));
        t("12d   ... one Denied audit entry per request", count($l) === 3 && $l[0]['log_status'] === 'Denied' && $l[0]['log_description'] === 'flag 1 (retired endpoint' . $wsfx($f) . ')' && $l[1]['log_description'] === 'flag 2 (retired endpoint' . $wsfx($f) . ')' && $l[2]['log_status'] === 'Denied' && count($logs($m0)) === 3, $l);
    }
    $m0 = $mark();
    $o = $call($GLOBAL, array());
    t("12e $f, a request without a generation flag: the answer it always gave, no audit entry", trim($o) === '[""]' && $rlogs($m0, $f) === array(), substr($o, 0, 200));
}
$f = 'widget/stipend_generate_payroll.php'; $run = $runnable($f);
t("12f $f: the login redirect stops the page before anything is loaded", $exit_first($f));
$s0 = $all(); $m0 = $mark();
$a = $pg(array(), null, $run); $b = $pg(array(), $gp_post($PM_OPEN, array($C_UG)), $run);
t("12g $f, no session (GET and POST): nothing is emitted, nothing written, no audit entry", $a === '' && $b === '' && $all() === $s0 && $mark() === $m0, array(strlen($a), strlen($b)));
foreach (array('Global' => $GLOBAL, 'Limit with the stipend right' => $limit($U_STIP)) as $who => $sess) {
    $s0 = $all(); $m0 = $mark();
    $a = $pg($sess, null, $run); $b = $pg($sess, $gp_post($PM_OPEN, array("$C_PG1\" OR \"1\"=\"1"), "x' UNION SELECT member_id FROM web_account_setup -- "), $run);
    $l = $rlogs($m0, $f);
    t("12h $f, $who: the retired page answers nothing (redirect to the welcome page), GET and POST, nothing written", $a === '' && $b === '' && $all() === $s0, array(strlen($a), strlen($b)));
    t("12i   ... one Denied audit entry per request (View / Generate)", count($l) === 2 && $l[0]['log_operation'] === 'View' && $l[1]['log_operation'] === 'Generate' && $l[0]['log_status'] === 'Denied' && $l[1]['log_status'] === 'Denied' && $l[0]['log_description'] === 'retired page (widget/ copy)' && count($logs($m0)) === 2, $l);
}

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
