<?PHP
/*
 * Regression test: the common navigation of the five Shift Scheduling pages (att_shift_nav.php: Shift Master, Shift Groups, Rotation Patterns,
 * Shift Allocation, Staff Shift). Database updates 008, 009, 009b, 010, 011 and 012 APPLIED. DISPOSABLE database only (name must end in _test).
 *      php regression/payroll/shift_nav_test.php
 *
 *  0 fixture: the five menu rows exist and are enabled; test user ids unused
 *  1 Global: every page opens with the bar - five links in the fixed order, exactly one aria-current="page", on the page itself; no PHP error text
 *  2 Limit: a right on one page only - only that page's link (the current page stays visible), no other page's link anywhere in the HTML;
 *    rights on three pages - exactly those three in order; a right switched off or a disabled menu row (strict) hides the link, Global still sees it
 *  3 the function: page identified only by the argument (request values ignored), an unknown page gives no bar, a Limit account without any right
 *    still sees its current page
 *  4 static: every page requires att_shift_nav.php and echoes cis_shift_nav(basename(__FILE__)) once; no page keeps its own bar; the old .sal-nav
 *    styles are gone; the component escapes its output and reads no request value; php -l on the component and the five pages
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
$TITLE = $PAGES;
function checksums(array $tabs) { $o = array(); foreach ($tabs as $t) { $r = rowsOf("CHECKSUM TABLE `$t` EXTENDED"); $o[$t] = $r[0]['Checksum'] ?? null; } return $o; }
// the links of the bar, in order: [href, label, current?]
function nav_links($html)
{
    if (!preg_match_all('#<nav class="shn-nav" aria-label="Shift scheduling">(.*?)</nav>#s', $html, $m) || count($m[1]) !== 1) return null;
    preg_match_all('#<a class="btn btn-sm (shn-on|shn-link)" href="([^"]*)"( aria-current="page")?>([^<]*)</a>#', $m[1][0], $a, PREG_SET_ORDER);
    $o = array(); foreach ($a as $x) $o[] = array($x[2], $x[4], $x[1] === 'shn-on' && $x[3] !== '');
    return $o;
}
function no_php_error($html) { return !preg_match('/(Fatal error|Parse error|Warning:|Notice:|Deprecated:|Uncaught)/', $html); }

$MENU = array();
foreach ($PAGES as $p => $l) $MENU[$p] = (int)one("SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = '" . esc($p) . "' AND del = 1 ORDER BY id LIMIT 1");
t('0 fixture: the five Shift Scheduling menu rows exist, enabled, under Shift Scheduling', count(array_filter($MENU)) === 5
    && (int)one('SELECT COUNT(*) FROM basic_admin_menu_tb WHERE id IN (' . implode(',', $MENU) . ") AND menu_enable = 1 AND main_menu_name = 'Shift Scheduling'") === 5, $MENU);
$UID = array('master' => 99041, 'group' => 99042, 'pattern' => 99043, 'alloc' => 99044, 'staff' => 99045, 'three' => 99046, 'all' => 99047, 'off' => 99048, 'none' => 99049);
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
$THREE = array('att_shift_master.php', 'att_shift_pattern.php', 'att_shift_allocation.php');
foreach ($THREE as $p) $grant($UID['three'], $p);
foreach ($PAGES as $p => $l) $grant($UID['all'], $p);
foreach ($PAGES as $p => $l) $grant($UID['off'], $p, $p === 'att_shift_group.php' ? 0 : 1);
$isPage = function ($html, $p) use ($TITLE) { return strpos($html, '<title>' . $TITLE[$p] . '</title>') !== false; };
$expect = function (array $pages, $current) use ($PAGES) { $o = array(); foreach ($PAGES as $p => $l) if (in_array($p, $pages, true)) $o[] = array($p, $l, $p === $current); return $o; };

/* ================================================================ 1. Global */
foreach ($PAGES as $p => $l) {
    $h = app_run($p, array('session' => $G));
    $n = nav_links($h);
    t("1a Global $p: the page opens inside the header / sidebar, no PHP error text", $isPage($h, $p) && strpos($h, 'id="main-content"') !== false && no_php_error($h), strlen($h));
    t("1b Global $p: the bar has the five links in order Shift Master, Shift Groups, Rotation Patterns, Shift Allocation, Staff Shift", $n !== null
        && array_map(function ($x) { return array($x[0], $x[1]); }, $n) === array_map(null, array_keys($PAGES), array_values($PAGES)), $n);
    t("1c Global $p: exactly one aria-current=\"page\" in the HTML, on the link of the page itself", substr_count($h, 'aria-current="page"') === 1 && $n === $expect(array_keys($PAGES), $p), $n);
    t("1d Global $p: the bar sits in the panel heading, directly after the page heading", strpos($h, '<h4>' . $l . '</h4>' . "\r\n" . '            <nav class="shn-nav"') !== false
        || strpos($h, '<h4>' . $l . '</h4>' . "\n" . '            <nav class="shn-nav"') !== false);
}
$h = app_run('att_staff_shift.php', array('session' => $G));
$tabs = preg_match('#<nav class="sst-tabs"[^>]*>(.*?)</nav>#s', $h, $m) ? $m[1] : null;
t('1e Staff Shift: its own Staff Shift / Shift Edit tabs are kept, the duplicate Shift Master tab is gone (Shift Master only in the common bar)',
    $tabs !== null && strpos($tabs, 'id="t-view"') !== false && strpos($tabs, 'id="t-edit"') !== false && substr_count($tabs, 'class="sst-tab"') === 2
    && strpos($tabs, 'att_shift_master.php') === false && strpos($tabs, 'Shift Master') === false);

/* ================================================================ 2. Limit accounts */
foreach ($ONE as $k => $p) {
    $h = app_run($p, array('session' => $L($k)));
    $others = array_diff(array_keys($PAGES), array($p));
    t("2a Limit with only the $p right: the page opens; the bar shows only its own (current) link", $isPage($h, $p) && no_php_error($h) && nav_links($h) === $expect(array($p), $p), nav_links($h));
    t("2b Limit with only the $p right: no other Shift Scheduling page is linked anywhere in the HTML",
        !array_filter($others, function ($o) use ($h) { return strpos($h, 'href="' . $o . '"') !== false; }));
}
foreach ($THREE as $p) {
    $h = app_run($p, array('session' => $L('three')));
    t("2c Limit with rights on Shift Master, Rotation Patterns, Shift Allocation, on $p: exactly those three in order, the current one marked",
        $isPage($h, $p) && nav_links($h) === $expect($THREE, $p) && substr_count($h, 'aria-current="page"') === 1
        && strpos($h, 'href="att_shift_group.php"') === false && strpos($h, 'href="att_staff_shift.php"') === false, nav_links($h));
}
foreach ($PAGES as $p => $l) {
    $h = app_run($p, array('session' => $L('all')));
    t("2d Limit with all five rights, on $p: all five links, the current one marked", nav_links($h) === $expect(array_keys($PAGES), $p), nav_links($h));
}
$h = app_run('att_shift_master.php', array('session' => $L('off')));
t('2e Limit whose Shift Groups right is switched off (authentication 0): no Shift Groups link, the other four shown',
    nav_links($h) === $expect(array_diff(array_keys($PAGES), array('att_shift_group.php')), 'att_shift_master.php') && strpos($h, 'href="att_shift_group.php"') === false, nav_links($h));
q("UPDATE basic_admin_menu_tb SET menu_enable = 0 WHERE id = {$MENU['att_staff_shift.php']}");
$hl = app_run('att_shift_master.php', array('session' => $L('all'))); $hg = app_run('att_shift_master.php', array('session' => $G));
q("UPDATE basic_admin_menu_tb SET menu_enable = 1 WHERE id = {$MENU['att_staff_shift.php']}");
t('2f Staff Shift menu row disabled: Limit (even with the right) gets no Staff Shift link (strict, as the page itself refuses); Global still does',
    nav_links($hl) === $expect(array_diff(array_keys($PAGES), array('att_staff_shift.php')), 'att_shift_master.php') && nav_links($hg) === $expect(array_keys($PAGES), 'att_shift_master.php'),
    array(nav_links($hl), nav_links($hg)));
$h = app_run('att_shift_master.php', array('session' => $L('alloc')));
t('2g access unchanged: a Limit account without the page right is still refused before any output', $h === '');

/* ================================================================ 3. the function */
$h = app_run('att_shift_group.php', array('session' => $G, 'get' => array('page' => 'att_shift_master.php', 'current' => 'att_shift_master.php', 'nav' => '"><script>')));
t('3a request values do not change the current page (Shift Groups stays current; nothing of the request is echoed)',
    nav_links($h) === $expect(array_keys($PAGES), 'att_shift_group.php') && strpos($h, '"><script>') === false, nav_links($h));
require_once $root . '/att_shift_nav.php';
$GLOBALS['__CIS_MYSQLI'] = $db;
$_SESSION = array('empuserauth_login' => 'Global', 'empuserid_login' => '0');
t('3b an unknown page (not one of the five, or a path) gives no bar', cis_shift_nav('welcome.php') === '' && cis_shift_nav('') === '' && cis_shift_nav('../att_shift_master.php') === ''
    && cis_shift_nav('ATT_SHIFT_MASTER.PHP') === '' && cis_shift_nav(null) === '');
t('3c Global, called directly: the same five links for every page', count(array_filter(array_keys($PAGES), function ($p) use ($expect, $PAGES) { return nav_links(cis_shift_nav($p)) === $expect(array_keys($PAGES), $p); })) === 5);
$_SESSION = array('empuserauth_login' => 'Limit', 'empuserid_login' => (string)$UID['none']);
t('3d Limit without any right, called directly: only the current page is shown (it is never hidden)', nav_links(cis_shift_nav('att_shift_pattern.php')) === $expect(array('att_shift_pattern.php'), 'att_shift_pattern.php'));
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
    t("4b $p: keeps no bar of its own (no sal-nav markup, no aria-current, no hard-coded link to another Shift Scheduling page)", strpos($s, 'sal-nav') === false && strpos($s, 'aria-current') === false
        && !array_filter(array_keys($PAGES), function ($o) use ($s) { return strpos($s, 'href="' . $o . '"') !== false; }));
}
t('4c the old .sal-nav styles are removed; the bar styles are in att_shift.css (active #1f5f99, wraps)', strpos(file_get_contents("$root/assets/css/att_shift_allocation.css"), 'sal-nav') === false
    && preg_match('/\.shn-nav \{[^}]*flex-wrap: wrap/', $css = file_get_contents("$root/assets/css/att_shift.css")) && preg_match('/\.shm \.btn\.shn-on \{[^}]*#1f5f99/', $css));
t('4d the component escapes every value it writes and reads no request value', substr_count($NAVCODE, '$e(') === 4 && strpos($NAVCODE, 'htmlspecialchars(') !== false
    && !preg_match('/\$_(GET|POST|REQUEST|COOKIE|SERVER|FILES)|getenv\(|mysqli_query\(/', $NAVCODE));
t('4e the component decides with the strict page rule only (cis_admin_page_allowed($page, true))', substr_count($NAVCODE, 'cis_admin_page_allowed(') === 1 && strpos($NAVCODE, 'cis_admin_page_allowed($page, true)') !== false);
$lint = array();
foreach (array_merge(array('att_shift_nav.php'), array_keys($PAGES)) as $f) {
    $out = array(); $rc = 0;
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg("$root/$f") . ' 2>&1', $out, $rc);
    if ($rc !== 0 || strpos(implode("\n", $out), 'No syntax errors detected') === false) $lint[$f] = implode(' ', $out);
}
t('4f php -l (' . PHP_VERSION . '): no syntax errors in att_shift_nav.php and the five pages', !$lint, $lint);

/* ================================================================ 5. protection */
$cleanup();
t('5a every test right and log line removed', (int)one('SELECT COUNT(*) FROM authentication_tb WHERE user_id IN (' . implode(',', $UID) . ')') === 0
    && (int)one('SELECT COUNT(*) FROM log_tb WHERE id > ' . (int)$maxLog . " AND log_username LIKE 'shift-nav-test-%'") === 0);
$sum1 = checksums($PROTECT);
t('5b menu, rights and shift tables unchanged (checksums)', $sum0 === $sum1, array_keys(array_diff_assoc($sum1, $sum0)));

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
