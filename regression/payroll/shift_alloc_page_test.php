<?PHP
/*
 * Regression test: Shift Allocation - the monthly DUTY PLANNING page (att_shift_allocation.php and its script / stylesheet). Database
 * updates 008 - 013 APPLIED. DISPOSABLE database only (name must end in _test).      php regression/payroll/shift_alloc_page_test.php
 *
 * Runs the page through _app_child.php with Global, Limit and portal sessions:
 *  1 access: no session, staff-portal session, Limit without / with the right switched off / with only the Shift Master right (refused before
 *    any output, logged Denied); Limit with the right; disabled menu row (strict); Global
 *  2 the shell: title, the existing header / sidebar, CSRF field, the selection (Department, Month, Year, Off Day, Previous Month Shift,
 *    Employee ID / Name, Process / Cancel / Close), the schedule (heading, legend, horizontal scroll, Save / Cancel / Close), the preview
 *    and confirmation, the common navigation (Shift Allocation and Staff Shift; Shift Master only for an account that may open it - Global
 *    once 013 switched its menu row off), the payroll period wording; no employee data, no hospital wording, no PHP error text
 *  3 static checks: the script talks only to att_shift_allocation_more.php with its five actions, sends the CSRF token, writes text with
 *    textContent only, confirms before saving, never decides a lock / period itself; the page reads nothing from the request
 *  4 protection: existing tables unchanged; every test right and log line removed
 * Prints no personal data.
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
require_once $root . '/att_staff_shift_lib.php';
mysqli_set_charset($db, 'utf8mb4');
date_default_timezone_set('Asia/Kolkata');

function checksums(array $tabs) { $o = array(); foreach ($tabs as $t) { $r = rowsOf("CHECKSUM TABLE `$t` EXTENDED"); $o[$t] = $r[0]['Checksum'] ?? null; } return $o; }
$AM = (int)one("SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_allocation.php' AND del = 1 ORDER BY id LIMIT 1");
$MM = (int)one("SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_master.php' AND del = 1 ORDER BY id LIMIT 1");
t('0 fixture: 012 and 013 applied', cis_sst_installed($db) && cis_scfg_simple_installed($db));
t('0 fixture: the Shift Allocation menu row exists, enabled, under Shift Scheduling, no rights', $AM > 0 && (int)one("SELECT menu_enable FROM basic_admin_menu_tb WHERE id = $AM") === 1
    && one("SELECT main_menu_name FROM basic_admin_menu_tb WHERE id = $AM") === 'Shift Scheduling' && (int)one("SELECT COUNT(*) FROM authentication_tb WHERE menu_id = $AM") === 0);
t('0 fixture: the Shift Master menu row exists, switched off by 013, no rights', $MM > 0 && (int)one("SELECT menu_enable FROM basic_admin_menu_tb WHERE id = $MM") === 0
    && one("SELECT updated_by FROM basic_admin_menu_tb WHERE id = $MM") === 'migration-013' && (int)one("SELECT COUNT(*) FROM authentication_tb WHERE menu_id = $MM") === 0);
$UID = array('right' => 99021, 'none' => 99022, 'zero' => 99023, 'master' => 99024, 'both' => 99025);
t('0 fixture: test user ids are unused', (int)one('SELECT COUNT(*) FROM authentication_tb WHERE user_id IN (' . implode(',', $UID) . ')') === 0);
$TOKEN = bin2hex(random_bytes(32));
$G = array('empusername_login' => 'shift-test-global', 'empuserauth_login' => 'Global', 'empuserid_login' => '0', 'cis_plock_csrf' => $TOKEN);
$L = function ($k) use ($UID, $TOKEN) { return array('empusername_login' => 'shift-test-limit-' . $k, 'empuserauth_login' => 'Limit', 'empuserid_login' => (string)$UID[$k], 'cis_plock_csrf' => $TOKEN); };
$STAFF = array('stclguserid_login' => '1', 'stclgusername_login' => 'shift-test-staff', 'stclgusername_session_id' => '1');

$PROTECT = array('staff_profile_tb', 'staff_designation_tb', 'staff_dept_master', 'calendar_tb', 'basic_setup_payroll_tb', 'staff_payroll_log', 'att_period_lock', 'staff_att_time', 'staff_att_working',
    'att_shift_master', 'att_shift_group', 'att_shift_group_shift', 'att_shift_pattern', 'att_shift_pattern_day', 'att_staff_schedule_cfg', 'att_shift_audit_log',
    'att_shift_schedule_day', 'att_shift_schedule_publish', 'att_shift_schedule_version', 'att_shift_schedule_snapshot', 'att_staff_shift_day', 'web_account_setup', 'admin_menu_category_tb', 'basic_admin_menu_tb', 'authentication_tb');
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
$want = array('id="d-dept"', 'id="d-month"', 'id="d-year"', 'id="d-off"', 'id="d-prev"', 'Previous Month Shift', 'id="d-q"', 'Employee ID / Name', '>Process</button>', 'id="d-reset"', 'id="d-exit"');
t('2c selection: Department, Month, Year, Off Day, Previous Month Shift, Employee ID / Name; Process, Cancel, Close', !array_filter($want, function ($x) use ($g) { return strpos($g, $x) === false; }),
    array_values(array_filter($want, function ($x) use ($g) { return strpos($g, $x) === false; })));
t('2c no sub-department, Shift Group or Rotation Pattern filter', stripos($g, 'Sub Department') === false && strpos($g, 'f-group') === false && stripos($g, 'Rotation pattern') === false && stripos($g, 'Shift Group') === false);
t('2d schedule: heading, legend with WEEKOFF, horizontal-scroll wrapper, Save / Cancel / Close', strpos($g, 'id="d-title"') && strpos($g, '>WEEKOFF</span>') && strpos($g, 'class="sst-gridwrap" id="d-wrap"')
    && strpos($g, 'id="d-save"') && strpos($g, 'id="d-cancel"') && strpos($g, 'id="d-close"'));
t('2e the preview and its confirmation (reason box for past dates)', strpos($g, 'id="e-preview"') && strpos($g, 'id="pv-confirm"') && strpos($g, 'id="pv-reason"'));
t('2f only Rotational employees are planned; the dates follow the payroll period of the organisation (from its policy, not a fixed day)', strpos($g, 'is <b>Rotational</b> are planned here') !== false
    && preg_match('#id="d-period">(the calendar month|the \d+(st|nd|rd|th) of a month to the \d+(st|nd|rd|th) of the next)</span>#', $g) === 1);
$ps = cis_sst_org_start($db);
t('2f the payroll period text matches the organisation\'s payroll start', $ps === null || $ps === 1 || strpos($g, 'the ' . $ps . 'th of a month') !== false || strpos($g, 'the ' . $ps . 'st of a month') !== false, $ps);
t('2g Global: the common navigation - Shift Allocation (current), Staff Shift and the Shift Master link; no Shift Groups / Rotation Patterns',
    preg_match('#<a class="btn btn-sm shn-on" href="att_shift_allocation.php" aria-current="page">Shift Allocation</a>#', $g) && strpos($g, 'href="att_staff_shift.php">Staff Shift</a>') !== false
    && strpos($g, 'shn-tool" href="att_shift_master.php">Shift Master</a>') !== false && strpos($g, 'att_shift_group.php') === false && strpos($g, 'att_shift_pattern.php') === false);
$lr = app_run($PAGE, array('session' => $L('right'))); $lb = app_run($PAGE, array('session' => $L('both')));
t('2h Limit accounts: no Shift Master link, even with a Shift Master right (its menu row is switched off by 013: only Global may open it)',
    $isPage($lr) && strpos($lr, 'att_shift_master.php') === false && $isPage($lb) && strpos($lb, 'att_shift_master.php') === false);
t('2i the script and the three stylesheets are loaded (cache-busted)', preg_match('#assets/js/att_shift_allocation\.js\?v=[0-9-]+#', $g) && preg_match('#assets/css/att_shift_allocation\.css\?v=[0-9-]+#', $g)
    && preg_match('#assets/css/att_staff_shift\.css\?v=[0-9-]+#', $g) && preg_match('#assets/css/att_shift\.css\?v=[0-9-]+#', $g));
t('2j no "update not applied" message when 012 and 013 are applied', strpos($g, 'database update 012 has not been applied') === false && strpos($g, 'Database update 013 has not been applied') === false);
$codes = array_column(rowsOf("SELECT staff_id FROM staff_profile_tb WHERE del = 1 AND staff_id <> '' ORDER BY id LIMIT 200"), 'staff_id');
$leak = array_filter($codes, function ($c) use ($g) { return strlen($c) > 3 && strpos($g, '>' . $c . '<') !== false; });
t('2k the page is a shell: no employee code is rendered into the HTML (everything comes from the endpoint)', !$leak, count($leak));
$body = substr($g, strpos($g, 'id="sal"'));
t('2l no hospital wording and no earlier publication controls (Versions / Publish)', stripos($body, 'hospital') === false && stripos($body, 'ward') === false && strpos($g, 'b-publish') === false && strpos($g, 'b-versions') === false);

/* ================================================================ 3. static checks */
$js = file_get_contents("$root/assets/js/att_shift_allocation.js");
$php = file_get_contents("$root/att_shift_allocation.php");
t('3a the script calls only att_shift_allocation_more.php (and welcome.php for Close)', preg_match_all('/[\'"]([a-z0-9_]+\.php)/', $js, $m) && array_values(array_unique(array_diff($m[1], array('welcome.php')))) === array('att_shift_allocation_more.php'), array_unique($m[1]));
preg_match_all("/action: '([a-z]+)'/", $js, $a);
$acts = array_values(array_unique($a[1])); sort($acts);
t('3b the script uses exactly the endpoint actions departments, shifts, grid, plan, save', $acts === array('departments', 'grid', 'plan', 'save', 'shifts'), $acts);
t('3c every POST carries the CSRF token (the request helper appends it); saves send the cells only', preg_match("/else \{ var fd = new FormData\(\); fd\.append\('csrf_token', csrf\(\)\)/", $js) === 1 && strpos($js, "mode: 'cells'") !== false && strpos($js, "mode: 'range'") === false);
t('3d the script writes values with textContent only (no innerHTML / outerHTML / insertAdjacentHTML / document.write / eval)', !preg_match('/innerHTML|outerHTML|insertAdjacentHTML|document\.write|eval\(|new Function/', $js));
t('3e the script decides no lock, period or Rotational status itself (only shows what the server allows)', !preg_match('/leave_lock|payroll_start\s*[+\-]|att_period_lock|staff_payroll|schedule_cfg/', $js) && strpos($js, "if (!+c.editable)") !== false);
t('3f save: preview first, then an explicit confirmation; unsaved changes are guarded on Cancel, Close and leaving the page', strpos($js, "window.confirm('Save ' + plan.counts.change") !== false
    && strpos($js, "window.confirm('Discard all unsaved changes in the schedule?')") !== false && strpos($js, "window.confirm('The schedule has unsaved changes. Close without saving?')") !== false && strpos($js, "'beforeunload'") !== false);
t('3g Process fills only empty, changeable dates (Off Day as WEEKOFF, previous month\'s shift of the same weekday)', strpos($js, "if (!+c.editable || c.value || grid.pending[cellKey(row.staff_pk, c.date)] !== undefined) return;") !== false
    && strpos($js, "if (off !== '' && wday(c.date) === +off) v = 'OFF';") !== false);
t('3h every cell offers "-", WEEKOFF and the active Shift Master shifts', strpos($js, "shiftOptions(sel, [['', '-'], ['OFF', 'WEEKOFF']]") !== false && strpos($js, "+s.is_active === 1") !== false);
t('3i the page builds no SQL and reads no request value', strpos($php, 'mysqli_query(') === false && !preg_match('/\$_(GET|POST|REQUEST)/', $php) && !preg_match('/\b(INSERT|UPDATE|DELETE)\s/', $php));
t('3j the page gate is the strict live right of this page; refusals are logged before the redirect', preg_match("/if \(!cis_admin_page_allowed\(basename\(__FILE__\), true\)\) \{\s*cis_shift_audit\('Access', 'Denied'/", $php) === 1);
$css = file_get_contents("$root/assets/css/att_staff_shift.css");
t('3k the schedule scrolls horizontally with sticky employee names and date headers', strpos($css, '.sst-gridwrap { overflow: auto;') !== false && strpos($css, '.sst-grid .sst-emp { position: sticky; left: 0;') !== false
    && strpos($css, '.sst-grid thead th { position: sticky; top: 0;') !== false);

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
