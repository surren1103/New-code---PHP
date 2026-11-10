<?PHP
/*
 * Regression test: the common navigation of the Shift Scheduling pages (att_shift_nav.php) and the sidebar after database update 013:
 * Shift Allocation and Staff Shift, plus a separate Shift Master link (maintaining shift timings) for accounts that may open it. Shift Groups
 * and Rotation Patterns are never linked. Database updates 008 - 013 APPLIED. DISPOSABLE database only (name must end in _test).
 *      php regression/payroll/shift_nav_test.php
 *
 *  0 fixture: the five menu rows exist; Shift Allocation and Staff Shift enabled; Shift Master, Shift Groups and Rotation Patterns switched off
 *    by 013 (rows kept); test user ids unused
 *  1 Global: every page opens with the bar - Shift Allocation, Staff Shift, then the Shift Master link; on Shift Groups / Rotation Patterns
 *    (reachable by address only) the page itself is shown as current; exactly one aria-current="page"; the sidebar lists only Shift
 *    Allocation and Staff Shift under Shift Scheduling
 *  2 Limit: rights on one / both pages; a right switched off or a disabled menu row (strict) hides the link; no Shift Master link even with a
 *    Shift Master right (its menu row is off: only Global may open it); Shift Master, Shift Groups and Rotation Patterns refuse Limit accounts
 *  3 the function: page identified only by the argument (request values ignored), an unknown page gives no bar, a Limit account without any
 *    right still sees its current page
 *  4 static: every page requires att_shift_nav.php and echoes cis_shift_nav(basename(__FILE__)) once; no page keeps its own bar; the component
 *    escapes its output and reads no request value; php -l on the component and the five pages
 *  5 protection: menu and rights tables unchanged; every test right and log line removed
 * Prints no personal data.
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
mysqli_set_charset($db, 'utf8mb4');
date_default_timezone_set('Asia/Kolkata');

$PAGES = array('att_shift_master.php' => 'Shift Master', 'att_shift_group.php' => 'Shift Groups', 'att_shift_pattern.php' => 'Rotation Patterns',
    'att_shift_allocation.php' => 'Shift Allocation', 'att_staff_shift.php' => 'Staff Shift');
$MAIN = array('att_shift_allocation.php', 'att_staff_shift.php');
$OFF = array('att_shift_master.php', 'att_shift_group.php', 'att_shift_pattern.php');
function checksums(array $tabs) { $o = array(); foreach ($tabs as $t) { $r = rowsOf("CHECKSUM TABLE `$t` EXTENDED"); $o[$t] = $r[0]['Checksum'] ?? null; } return $o; }
// the links of the bar, in order: [href, label, current?, tool?]
function nav_links($html)
{
    if (!preg_match_all('#<nav class="shn-nav" aria-label="Shift scheduling">(.*?)</nav>#s', $html, $m) || count($m[1]) !== 1) return null;
    preg_match_all('#<a class="btn btn-sm (shn-on|shn-link)( shn-tool)?" href="([^"]*)"( aria-current="page")?>([^<]*)</a>#', $m[1][0], $a, PREG_SET_ORDER);
    $o = array(); foreach ($a as $x) $o[] = array($x[3], $x[5], $x[1] === 'shn-on' && $x[4] !== '', $x[2] !== '');
    return $o;
}
function no_php_error($html) { return !preg_match('/(Fatal error|Parse error|Warning:|Notice:|Deprecated:|Uncaught)/', $html); }
// the expected bar: the main pages the account may open, the current Shift Groups / Rotation Patterns page, the Shift Master link (tool)
$expect = function (array $allowed, $current) use ($PAGES, $MAIN) {
    $o = array();
    foreach ($MAIN as $p) if ($p === $current || in_array($p, $allowed, true)) $o[] = array($p, $PAGES[$p], $p === $current, false);
    if (in_array($current, array('att_shift_group.php', 'att_shift_pattern.php'), true)) $o[] = array($current, $PAGES[$current], true, false);
    if ($current === 'att_shift_master.php' || in_array('att_shift_master.php', $allowed, true)) $o[] = array('att_shift_master.php', 'Shift Master', $current === 'att_shift_master.php', true);
    return $o;
};

$MENU = array();
foreach ($PAGES as $p => $l) $MENU[$p] = (int)one("SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = '" . esc($p) . "' AND del = 1 ORDER BY id LIMIT 1");
t('0 fixture: the five Shift Scheduling menu rows exist under Shift Scheduling (none deleted)', count(array_filter($MENU)) === 5
    && (int)one('SELECT COUNT(*) FROM basic_admin_menu_tb WHERE id IN (' . implode(',', $MENU) . ") AND main_menu_name = 'Shift Scheduling'") === 5, $MENU);
t('0 fixture: 013 applied - Shift Allocation and Staff Shift enabled; Shift Master, Shift Groups and Rotation Patterns switched off by migration-013',
    (int)one('SELECT COUNT(*) FROM basic_admin_menu_tb WHERE id IN (' . $MENU['att_shift_allocation.php'] . ',' . $MENU['att_staff_shift.php'] . ') AND menu_enable = 1') === 2
    && (int)one('SELECT COUNT(*) FROM basic_admin_menu_tb WHERE id IN (' . implode(',', array_map(function ($p) use ($MENU) { return $MENU[$p]; }, $OFF)) . ") AND menu_enable = 0 AND updated_by = 'migration-013'") === 3);
$UID = array('master' => 99041, 'group' => 99042, 'pattern' => 99043, 'alloc' => 99044, 'staff' => 99045, 'both' => 99046, 'all' => 99047, 'off' => 99048, 'none' => 99049);
t('0 fixture: test user ids are unused', (int)one('SELECT COUNT(*) FROM authentication_tb WHERE user_id IN (' . implode(',', $UID) . ')') === 0);
$TOKEN = bin2hex(random_bytes(32));
$G = array('empusername_login' => 'shift-nav-test-global', 'empuserauth_login' => 'Global', 'empuserid_login' => '0', 'cis_plock_csrf' => $TOKEN);
$L = function ($k) use ($UID, $TOKEN) { return array('empusername_login' => 'shift-nav-test-' . $k, 'empuserauth_login' => 'Limit', 'empuserid_login' => (string)$UID[$k], 'cis_plock_csrf' => $TOKEN); };

$PROTECT = array('basic_admin_menu_tb', 'authentication_tb', 'admin_menu_category_tb', 'att_shift_master', 'att_shift_group', 'att_shift_pattern', 'att_staff_schedule_cfg',
    'att_shift_schedule_day', 'att_staff_shift_day', 'att_shift_audit_log', 'staff_att_time', 'staff_profile_tb');
$maxLog = (int)one('SELECT COALESCE(MAX(id), 0) FROM log_tb');
snapshot('authentication_tb', 'user_id IN (' . implode(',', $UID) . ')');
snapshot('basic_admin_menu_tb', 'id IN (' . implode(',', $MENU) . ')');
$sum0 = checksums($PROTECT);
$cleanup = function () use ($maxLog, $UID) {
    q('DELETE FROM authentication_tb WHERE user_id IN (' . implode(',', $UID) . ") AND created_by = 'shift-nav-test'");
    q('DELETE FROM log_tb WHERE id > ' . (int)$maxLog . " AND log_username LIKE 'shift-nav-test-%'");
};
register_shutdown_function(function () use ($cleanup) { $cleanup(); restore_all(); });
$grant = function ($uid, $page, $auth = 1) use ($MENU) { q("INSERT INTO authentication_tb (user_id, department, menu_id, authentication, created_dt, created_ip, created_by, updated_ip, updated_by, del) VALUES ($uid, 0, {$MENU[$page]}, $auth, NOW(), '', 'shift-nav-test', '', '', 1)"); };
$ONE = array('master' => 'att_shift_master.php', 'group' => 'att_shift_group.php', 'pattern' => 'att_shift_pattern.php', 'alloc' => 'att_shift_allocation.php', 'staff' => 'att_staff_shift.php');
foreach ($ONE as $k => $p) $grant($UID[$k], $p);
foreach ($MAIN as $p) $grant($UID['both'], $p);
foreach ($PAGES as $p => $l) $grant($UID['all'], $p);
foreach ($MAIN as $p) $grant($UID['off'], $p, $p === 'att_staff_shift.php' ? 0 : 1);
$isPage = function ($html, $p) use ($PAGES) { return strpos($html, '<title>' . $PAGES[$p] . '</title>') !== false; };

/* ================================================================ 1. Global */
foreach ($PAGES as $p => $l) {
    $h = app_run($p, array('session' => $G));
    $n = nav_links($h);
    t("1a Global $p: the page opens inside the header / sidebar, no PHP error text", $isPage($h, $p) && strpos($h, 'id="main-content"') !== false && no_php_error($h), strlen($h));
    t("1b Global $p: the bar - Shift Allocation, Staff Shift" . (in_array($p, array('att_shift_group.php', 'att_shift_pattern.php'), true) ? ", $l (current)" : '') . ', then the Shift Master link; exactly one aria-current',
        $n === $expect(array_keys($PAGES), $p) && substr_count($h, 'aria-current="page"') === 1, $n);
    t("1c Global $p: the bar sits in the panel heading, directly after the page heading", strpos($h, '<h4>' . $l . '</h4>' . "\r\n" . '            <nav class="shn-nav"') !== false
        || strpos($h, '<h4>' . $l . '</h4>' . "\n" . '            <nav class="shn-nav"') !== false);
    if (!in_array($p, array('att_shift_group.php', 'att_shift_pattern.php'), true))
        t("1d Global $p: Shift Groups and Rotation Patterns are not linked", strpos($h, 'href="att_shift_group.php"') === false && strpos($h, 'href="att_shift_pattern.php"') === false);
}
$h = app_run('att_staff_shift.php', array('session' => $G));
$side = preg_match('#<aside class="erp-sidebar-wrap".*?</aside>#s', $h, $m) ? $m[0] : '';
$subs = array_column(rowsOf("SELECT sub_menu_link FROM basic_admin_menu_tb WHERE main_menu_name = 'Shift Scheduling' AND del = 1 AND menu_enable = 1 ORDER BY sub_menu_order"), 'sub_menu_link');     // what sidebar.php lists
t('1e the sidebar: "Shift Scheduling" opens Shift Allocation; its menu has only Shift Allocation and Staff Shift (Shift Master, Shift Groups, Rotation Patterns hidden)',
    preg_match('#<a href="att_shift_allocation\.php" class="">\s*<i class=""></i>\s*<span>Shift Scheduling</span></a>#', $side) === 1 && $subs === array('att_shift_allocation.php', 'att_staff_shift.php')
    && strpos($side, 'att_shift_master.php') === false && strpos($side, 'att_shift_group.php') === false && strpos($side, 'att_shift_pattern.php') === false, $subs);
$tabs = preg_match('#<nav class="sst-tabs"[^>]*>(.*?)</nav>#s', $h, $m) ? $m[1] : null;
t('1f Staff Shift: its own Staff Shift / Shift Edit tabs are kept', $tabs !== null && strpos($tabs, 'id="t-view"') !== false && strpos($tabs, 'id="t-edit"') !== false && substr_count($tabs, 'class="sst-tab"') === 2);

/* ================================================================ 2. Limit accounts */
foreach (array('alloc', 'staff') as $k) {
    $p = $ONE[$k];
    $h = app_run($p, array('session' => $L($k)));
    t("2a Limit with only the $p right: the page opens; the bar shows only its own (current) link", $isPage($h, $p) && no_php_error($h) && nav_links($h) === $expect(array($p), $p), nav_links($h));
    t("2b Limit with only the $p right: no other Shift Scheduling page is linked anywhere in the HTML",
        !array_filter(array_diff(array_keys($PAGES), array($p)), function ($o) use ($h) { return strpos($h, 'href="' . $o . '"') !== false; }));
}
foreach ($MAIN as $p) {
    $h = app_run($p, array('session' => $L('both')));
    t("2c Limit with both rights, on $p: Shift Allocation and Staff Shift, the current one marked, no Shift Master link", nav_links($h) === $expect($MAIN, $p) && strpos($h, 'att_shift_master.php') === false, nav_links($h));
    $h = app_run($p, array('session' => $L('all')));
    t("2d Limit with all five rights, on $p: still no Shift Master link (its menu row is off: only Global may open it)", nav_links($h) === $expect($MAIN, $p) && strpos($h, 'att_shift_master.php') === false, nav_links($h));
}
foreach ($OFF as $p) {
    $h = app_run($p, array('session' => $L('all')));
    t("2e $p with its menu row off: a Limit account is refused before any output, even with the right (strict)", $h === '', strlen($h));
}
$h = app_run('att_shift_allocation.php', array('session' => $L('off')));
t('2f Limit whose Staff Shift right is switched off (authentication 0): no Staff Shift link', nav_links($h) === $expect(array('att_shift_allocation.php'), 'att_shift_allocation.php') && strpos($h, 'href="att_staff_shift.php"') === false, nav_links($h));
q("UPDATE basic_admin_menu_tb SET menu_enable = 0 WHERE id = {$MENU['att_staff_shift.php']}");
$hl = app_run('att_shift_allocation.php', array('session' => $L('both'))); $hg = app_run('att_shift_allocation.php', array('session' => $G));
q("UPDATE basic_admin_menu_tb SET menu_enable = 1 WHERE id = {$MENU['att_staff_shift.php']}");
t('2g Staff Shift menu row disabled: Limit (even with the right) gets no Staff Shift link (strict, as the page itself refuses); Global still does',
    nav_links($hl) === $expect(array('att_shift_allocation.php'), 'att_shift_allocation.php') && nav_links($hg) === $expect(array_keys($PAGES), 'att_shift_allocation.php'), array(nav_links($hl), nav_links($hg)));
$h = app_run('att_staff_shift.php', array('session' => $L('alloc')));
t('2h access unchanged: a Limit account without the page right is still refused before any output', $h === '');

/* ================================================================ 3. the function */
$h = app_run('att_shift_group.php', array('session' => $G, 'get' => array('page' => 'att_shift_master.php', 'current' => 'att_shift_master.php', 'nav' => '"><script>')));
t('3a request values do not change the current page (Shift Groups stays current; nothing of the request is echoed)',
    nav_links($h) === $expect(array_keys($PAGES), 'att_shift_group.php') && strpos($h, '"><script>') === false, nav_links($h));
require_once $root . '/att_shift_nav.php';
$GLOBALS['__CIS_MYSQLI'] = $db;
$_SESSION = array('empuserauth_login' => 'Global', 'empuserid_login' => '0');
t('3b an unknown page (not one of the five, or a path) gives no bar', cis_shift_nav('welcome.php') === '' && cis_shift_nav('') === '' && cis_shift_nav('../att_shift_master.php') === ''
    && cis_shift_nav('ATT_SHIFT_MASTER.PHP') === '' && cis_shift_nav(null) === '');
t('3c Global, called directly: the expected bar for every page', count(array_filter(array_keys($PAGES), function ($p) use ($expect, $PAGES) { return nav_links(cis_shift_nav($p)) === $expect(array_keys($PAGES), $p); })) === 5);
$_SESSION = array('empuserauth_login' => 'Limit', 'empuserid_login' => (string)$UID['none']);
t('3d Limit without any right, called directly: only the current page is shown (it is never hidden)', nav_links(cis_shift_nav('att_staff_shift.php')) === $expect(array(), 'att_staff_shift.php')
    && nav_links(cis_shift_nav('att_shift_pattern.php')) === $expect(array(), 'att_shift_pattern.php'));
$_SESSION = array();

/* ================================================================ 4. static */
$NAVSRC = file_get_contents("$root/att_shift_nav.php");
$NAVCODE = '';     // the component without its comments
foreach (token_get_all($NAVSRC) as $tk) if (!is_array($tk) || !in_array($tk[0], array(T_COMMENT, T_DOC_COMMENT), true)) $NAVCODE .= is_array($tk) ? $tk[1] : $tk;
foreach ($PAGES as $p => $l) {
    $s = file_get_contents("$root/$p");
    t("4a $p: requires att_shift_nav.php after page_gate.php and echoes cis_shift_nav(basename(__FILE__)) exactly once",
        preg_match("#require_once\\(__DIR__ \\. '/page_gate\\.php'\\);.*require_once\\(__DIR__ \\. '/att_shift_nav\\.php'\\);.*cis_admin_page_allowed\\(basename\\(__FILE__\\), true\\)#s", $s) === 1
        && substr_count($s, '<?PHP echo cis_shift_nav(basename(__FILE__)); ?>') === 1 && substr_count($s, 'cis_shift_nav(') === 1);
    t("4b $p: keeps no bar of its own (no aria-current, no hard-coded link to Shift Master, Shift Groups or Rotation Patterns)", strpos($s, 'sal-nav') === false && strpos($s, 'aria-current') === false
        && !array_filter($OFF, function ($o) use ($s) { return strpos($s, 'href="' . $o . '"') !== false; }));
}
t('4c the bar styles are in att_shift.css (active #1f5f99, wraps; the Shift Master link on the right)', preg_match('/\.shn-nav \{[^}]*flex-wrap: wrap/', $css = file_get_contents("$root/assets/css/att_shift.css"))
    && preg_match('/\.shm \.btn\.shn-on \{[^}]*#1f5f99/', $css) && strpos($css, '.shm .btn.shn-tool { margin-left: auto; }') !== false);
t('4d the component escapes every value it writes and reads no request value', substr_count($NAVCODE, '$e(') === 4 && strpos($NAVCODE, 'htmlspecialchars(') !== false
    && !preg_match('/\$_(GET|POST|REQUEST|COOKIE|SERVER|FILES)|getenv\(|mysqli_query\(/', $NAVCODE));
t('4e the component decides with the strict page rule only (cis_admin_page_allowed($page, true))', substr_count($NAVCODE, 'cis_admin_page_allowed(') === 1 && strpos($NAVCODE, 'cis_admin_page_allowed($page, true)') !== false);
t('4f Shift Groups and Rotation Patterns are only ever shown as the current page (never as a link to follow)', preg_match('/if \(isset\(\$legacy\[\$current\]\)\) \$out \.= \$link\(\$current, \$legacy\[\$current\], \'\'\);/', $NAVCODE) === 1);
$lint = array();
foreach (array_merge(array('att_shift_nav.php'), array_keys($PAGES)) as $f) {
    $out = array(); $rc = 0;
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg("$root/$f") . ' 2>&1', $out, $rc);
    if ($rc !== 0 || strpos(implode("\n", $out), 'No syntax errors detected') === false) $lint[$f] = implode(' ', $out);
}
t('4g php -l (' . PHP_VERSION . '): no syntax errors in att_shift_nav.php and the five pages', !$lint, $lint);

/* ================================================================ 5. protection */
$cleanup();
t('5a every test right and log line removed', (int)one('SELECT COUNT(*) FROM authentication_tb WHERE user_id IN (' . implode(',', $UID) . ')') === 0
    && (int)one('SELECT COUNT(*) FROM log_tb WHERE id > ' . (int)$maxLog . " AND log_username LIKE 'shift-nav-test-%'") === 0);
$sum1 = checksums($PROTECT);
t('5b menu, rights and shift tables unchanged (checksums)', $sum0 === $sum1, array_keys(array_diff_assoc($sum1, $sum0)));

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
