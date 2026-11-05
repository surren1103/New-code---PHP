<?PHP
/*
 * Regression test: Monthly Shift Allocation - the PAGE (att_shift_allocation.php and its script / stylesheet; Phase 4D-6). Database updates
 * 008, 009, 009b, 010 and 011 APPLIED. DISPOSABLE database only (name must end in _test).      php regression/payroll/shift_alloc_page_test.php
 *
 * Runs the page through _app_child.php with Global, Limit and portal sessions:
 *  1 access: no session, staff-portal session, Limit without / with the right switched off / with only the Shift Master right (refused before
 *    any output, logged Denied); Limit with the right; disabled menu row (strict); Global
 *  2 the shell: title, the existing header / sidebar, CSRF field, filters, Save / Cancel / Close, the top-right navigation (Shift Master only
 *    for an account that may open it), the script and stylesheet; no employee data and no PHP error text in the HTML
 *  3 static checks: the script talks only to att_shift_allocation_more.php with its six actions, sends the CSRF token, writes text with
 *    textContent only, never decides a lock / period itself; the page reads nothing from the request and writes nothing but its View log line
 *  4 protection: existing tables unchanged; every test right and log line removed
 * Prints no personal data.
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
require_once $root . '/att_shift_alloc_publish_lib.php';
mysqli_set_charset($db, 'utf8mb4');
date_default_timezone_set('Asia/Kolkata');

function checksums(array $tabs) { $o = array(); foreach ($tabs as $t) { $r = rowsOf("CHECKSUM TABLE `$t` EXTENDED"); $o[$t] = $r[0]['Checksum'] ?? null; } return $o; }
$AM = (int)one("SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_allocation.php' AND del = 1 ORDER BY id LIMIT 1");
$MM = (int)one("SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_master.php' AND del = 1 ORDER BY id LIMIT 1");
t('0 fixture: 010 and 011 applied', cis_salc_installed($db) && cis_salc_identity_installed($db));
t('0 fixture: the Shift Allocation menu row (010) exists, enabled, under Shift Scheduling, no rights', $AM > 0 && (int)one("SELECT menu_enable FROM basic_admin_menu_tb WHERE id = $AM") === 1
    && one("SELECT main_menu_name FROM basic_admin_menu_tb WHERE id = $AM") === 'Shift Scheduling' && one("SELECT created_by FROM basic_admin_menu_tb WHERE id = $AM") === 'migration-010'
    && (int)one("SELECT COUNT(*) FROM authentication_tb WHERE menu_id = $AM") === 0);
t('0 fixture: the Shift Master menu row exists, no rights', $MM > 0 && (int)one("SELECT COUNT(*) FROM authentication_tb WHERE menu_id = $MM") === 0);
$UID = array('right' => 99021, 'none' => 99022, 'zero' => 99023, 'master' => 99024, 'both' => 99025);
t('0 fixture: test user ids are unused', (int)one('SELECT COUNT(*) FROM authentication_tb WHERE user_id IN (' . implode(',', $UID) . ')') === 0);
$TOKEN = bin2hex(random_bytes(32));
$G = array('empusername_login' => 'shift-test-global', 'empuserauth_login' => 'Global', 'empuserid_login' => '0', 'cis_plock_csrf' => $TOKEN);
$L = function ($k) use ($UID, $TOKEN) { return array('empusername_login' => 'shift-test-limit-' . $k, 'empuserauth_login' => 'Limit', 'empuserid_login' => (string)$UID[$k], 'cis_plock_csrf' => $TOKEN); };
$STAFF = array('stclguserid_login' => '1', 'stclgusername_login' => 'shift-test-staff', 'stclgusername_session_id' => '1');

$PROTECT = array('staff_profile_tb', 'staff_designation_tb', 'staff_dept_master', 'calendar_tb', 'basic_setup_payroll_tb', 'staff_payroll_log', 'att_period_lock', 'staff_att_time', 'staff_att_working',
    'att_shift_master', 'att_shift_group', 'att_shift_group_shift', 'att_shift_pattern', 'att_shift_pattern_day', 'att_staff_schedule_cfg', 'att_shift_audit_log',
    'att_shift_schedule_day', 'att_shift_schedule_publish', 'att_shift_schedule_version', 'att_shift_schedule_snapshot', 'web_account_setup', 'admin_menu_category_tb', 'basic_admin_menu_tb', 'authentication_tb');
$sum0 = checksums($PROTECT);
$maxLog = (int)one('SELECT COALESCE(MAX(id), 0) FROM log_tb');
function plogs_since($id) { return rowsOf('SELECT log_page, log_operation, log_status, log_username FROM log_tb WHERE id > ' . (int)$id . " AND log_username LIKE 'shift-test-%' AND log_page = 'att_shift_allocation.php' ORDER BY id"); }
snapshot('authentication_tb', 'user_id IN (' . implode(',', $UID) . ')');
$cleanup = function () use ($maxLog, $UID) {
    q('DELETE FROM authentication_tb WHERE user_id IN (' . implode(',', $UID) . ") AND created_by = 'shift-test'");
    q('DELETE FROM log_tb WHERE id > ' . (int)$maxLog . " AND log_username LIKE 'shift-test-%'");
};
register_shutdown_function(function () use ($cleanup) { $cleanup(); restore_all(); });
$grant = function ($uid, $menu, $auth) { q("INSERT INTO authentication_tb (user_id, department, menu_id, authentication, created_dt, created_ip, created_by, updated_ip, updated_by, del) VALUES ($uid, 0, $menu, $auth, NOW(), '', 'shift-test', '', '', 1)"); };
$grant($UID['right'], $AM, 1);
$grant($UID['zero'], $AM, 0);
$grant($UID['master'], $MM, 1);
$grant($UID['both'], $AM, 1); $grant($UID['both'], $MM, 1);
$PAGE = 'att_shift_allocation.php';
$isPage = function ($html) { return strpos($html, '<title>Shift Allocation</title>') !== false; };

/* ================================================================ 1. access */
t('1a no session: the page is refused before any output (redirect)', app_run($PAGE, array()) === '');
t('1a staff-portal session only: refused before any output', app_run($PAGE, array('session' => $STAFF)) === '');
$lg = (int)one('SELECT COALESCE(MAX(id), 0) FROM log_tb');
foreach (array('none' => 'without a right', 'zero' => 'with the right switched off', 'master' => 'with only the Shift Master right') as $k => $label)
    t("1b Limit account $label: refused before any output (redirect)", app_run($PAGE, array('session' => $L($k))) === '');
t('1b every refusal is logged (Denied, att_shift_allocation.php)', count(array_filter(plogs_since($lg), function ($x) { return $x['log_status'] === 'Denied'; })) === 3, plogs_since($lg));
$p = app_run($PAGE, array('session' => $L('right')));
t('1c Limit account with the right: the page opens', $isPage($p), strlen($p));
q("UPDATE basic_admin_menu_tb SET menu_enable = 0 WHERE id = $AM");
$p1 = app_run($PAGE, array('session' => $L('right'))); $p2 = app_run($PAGE, array('session' => $G));
q("UPDATE basic_admin_menu_tb SET menu_enable = 1 WHERE id = $AM");
t('1d menu row disabled: Limit refused even with the right (strict), Global allowed', $p1 === '' && $isPage($p2), array(strlen($p1), strlen($p2)));

/* ================================================================ 2. the shell */
$g = app_run($PAGE, array('session' => $G));
t('2a Global: the page opens inside the HRMS header / sidebar, no PHP error text', $isPage($g) && strpos($g, 'id="main-content"') !== false && strpos($g, 'id="sidebar"') !== false
    && !preg_match('/(Fatal error|Warning:|Notice:|Deprecated:|Uncaught)/', $g), strlen($g));
t('2b the session CSRF field is in the page (the token of the session)', strpos($g, 'name="csrf_token" value="' . $TOKEN . '"') !== false);
t('2c filters: Department, payroll month + year, Employee search, Shift Group, Off Day, Rotation pattern / Previous Period Shift and Process',
    count(array_filter(array('id="f-dept"', 'id="f-month"', 'id="f-year"', 'id="f-q"', 'id="f-group"', 'id="f-off"', 'id="f-pattern"', 'id="f-prev"', 'id="b-process"', 'Previous Period Shift'), function ($s) use ($g) { return strpos($g, $s) !== false; })) === 10);
t('2d below the grid: Save, Cancel, Close; publication: Versions and Publish', strpos($g, 'id="b-save"') && strpos($g, 'id="b-cancel"') && strpos($g, 'id="b-close"') && strpos($g, 'id="b-versions"') && strpos($g, 'id="b-publish"'));
t('2e the Off Day filter is described as a filter that never allocates weekly offs', strpos($g, 'it never allocates a weekly off') !== false);
t('2f Global: top-right navigation Shift Allocation (current) and Shift Master', preg_match('#<a class="btn btn-sm sal-nav-on" href="att_shift_allocation.php" aria-current="page">Shift Allocation</a>#', $g) && strpos($g, 'href="att_shift_master.php">Shift Master</a>') !== false);
$lr = app_run($PAGE, array('session' => $L('right'))); $lb = app_run($PAGE, array('session' => $L('both')));
t('2g Limit with only the Shift Allocation right: no Shift Master link (it could not open it); with both rights: the link is shown',
    $isPage($lr) && strpos($lr, 'att_shift_master.php') === false && strpos($lb, 'href="att_shift_master.php">Shift Master</a>') !== false);
t('2h the script and stylesheet are loaded (cache-busted)', preg_match('#assets/js/att_shift_allocation\.js\?v=[0-9-]+#', $g) && preg_match('#assets/css/att_shift_allocation\.css\?v=[0-9-]+#', $g));
t('2i no "update 010 / 011 not applied" message when both are applied', strpos($g, 'database update 010 has not been applied') === false && strpos($g, 'database update 011') === false);
$codes = array_column(rowsOf("SELECT staff_id FROM staff_profile_tb WHERE del = 1 AND staff_id <> '' ORDER BY id LIMIT 200"), 'staff_id');
$leak = array_filter($codes, function ($c) use ($g) { return strlen($c) > 3 && strpos($g, '>' . $c . '<') !== false; });
t('2j the page is a shell: no employee code is rendered into the HTML (everything comes from the endpoint)', !$leak, count($leak));
t('2k the dialogs (cell, warnings, publish) are in the page; Duty Planning is not mentioned or linked', strpos($g, 'id="d-cell"') && strpos($g, 'id="d-warn"') && strpos($g, 'id="d-pub"') && stripos($g, 'duty_planning') === false);

/* ================================================================ 3. static checks */
$js = file_get_contents("$root/assets/js/att_shift_allocation.js");
$php = file_get_contents("$root/att_shift_allocation.php");
t('3a the script calls only att_shift_allocation_more.php', preg_match_all('/[\'"]([a-z0-9_]+\.php)/', $js, $m) && array_values(array_unique(array_diff($m[1], array('welcome.php')))) === array('att_shift_allocation_more.php'), array_unique($m[1]));
preg_match_all("/action: '([a-z]+)'/", $js, $a);
t('3b the script uses exactly the six endpoint actions (departments, grid, process, published, save, publish)', ($x = array_values(array_unique($a[1]))) && !array_diff($x, array('departments', 'grid', 'process', 'published', 'save', 'publish')) && count($x) === 6, $a[1]);
t('3c every POST carries the CSRF token (one post() helper appends it)', substr_count($js, "method: 'POST'") === 0 && preg_match("/function post\(fields\)[^\n]*fd\.append\('csrf_token', csrf\(\)\)/", $js) && preg_match_all("/request\('POST'/", $js) === 1);
t('3d the script writes values with textContent only (no innerHTML / outerHTML / insertAdjacentHTML / document.write / eval)', !preg_match('/innerHTML|outerHTML|insertAdjacentHTML|document\.write|eval\(|new Function/', $js));
t('3e the script decides no lock, period or holiday itself (no lock / payroll endpoints, no date arithmetic on periods)', !preg_match('/leave_lock|payroll_start\s*[+\-]|att_period_lock|staff_payroll/', $js));
t('3f the page builds no SQL and reads no request value except through the libraries', strpos($php, 'mysqli_query(') === false && !preg_match('/\$_(GET|POST|REQUEST)/', $php) && !preg_match('/\b(INSERT|UPDATE|DELETE)\s/', $php));
t('3g the page gate is the strict live right of this page; refusals are logged before the redirect', preg_match("/if \(!cis_admin_page_allowed\(basename\(__FILE__\), true\)\) \{\s*cis_shift_audit\('Access', 'Denied'/", $php) === 1);
t('3h Process values are sent with their source (PATTERN / COPY + copy_from); manual values as MANUAL', strpos($js, "source: c.source, copy_from: c.copy_from || null") !== false && strpos($js, "source: 'MANUAL'") !== false);
t('3i a SHIFT on a holiday is sent with holiday_confirm and needs a note; a claim needs the explicit tick', strpos($js, 'holiday_confirm: p.confirm') !== false && strpos($js, "A note is required for a shift on a holiday.") !== false && strpos($js, "Tick the box to claim this date") !== false);
t('3k every time stamp is shown through ist() (stored UTC + 05:30, labelled IST); no other date-time formatter', preg_match('/function ist\(s\) \{.*?Date\.UTC\(.*?\+ 330 \* 60000\).*?\' IST\'/s', $js) === 1
    && preg_match_all('/ist\((u|p|v|c\.saved)\.(published_dt|updated_dt)\)/', $js) === 5 && strpos($js, 'dmyt(') === false && !preg_match('/toLocale(Date|Time)?String|getHours\(|getDate\(/', $js));
t('3j warnings are only sent as acknowledged after the user ticked every one', strpos($js, "ul.querySelector('input:not(:checked)')") !== false && strpos($js, 'save(had.concat(keys))') !== false);

/* ================================================================ 4. protection and end state */
$v = plogs_since($maxLog);
t('4a the page logs only View (Successful) and Denied lines', !array_filter($v, function ($x) { return !(($x['log_operation'] === 'View' && $x['log_status'] === 'Successful') || $x['log_status'] === 'Denied'); }), $v);
$diff = array_keys(array_diff_assoc(checksums($PROTECT), $sum0));
t('4b existing tables unchanged during the test (except the rights and the menu row the test switches and restores)', !array_diff($diff, array('authentication_tb', 'basic_admin_menu_tb')), $diff);
$cleanup(); restore_all();
t('4c end: test rights and log lines removed; all protected tables back to their checksums', checksums($PROTECT) === $sum0 && (int)one('SELECT COUNT(*) FROM log_tb WHERE id > ' . (int)$maxLog . " AND log_username LIKE 'shift-test-%'") === 0,
    array_keys(array_diff_assoc(checksums($PROTECT), $sum0)));

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
