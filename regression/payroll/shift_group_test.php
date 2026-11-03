<?PHP
/*
 * Regression test: Shift Groups and allowed shifts (Monthly Staff Shift Scheduling part 2a - database update 009 must be APPLIED, its tables
 * empty). DISPOSABLE database only (name must end in _test).      php regression/payroll/shift_group_test.php
 *
 * Exercises att_shift_group_more.php / att_shift_group.php (and the Shift Master endpoint for the shifts it needs) through _app_child.php with
 * Global, Limit and portal sessions:
 *  1 permissions (strict right of att_shift_group.php, disabled menu row, CSRF, methods)   2 create / validation / duplicates
 *  3 edit / conflicts   4 allowed shifts: active only, home-department eligibility, duplicates, all-or-nothing, home-department change
 *  5 Shift Master timing lock while a shift is in a group   6 removal refused while a pattern uses the shift (fixture pattern rows)
 *  7 activate / deactivate, refused with current or future staff assignments (fixture configuration rows)   8 members (read only)
 *  9 lists and history   10 SQL injection and static checks   11 audit (att_shift_audit_log + log_tb)   12 protection of existing data
 * Patterns and staff configurations have no user interface in this part: the rows those cases need are inserted directly and removed again.
 * Ends with every row it created removed: the 009 tables empty, the Shift Master tables empty, test rights and log lines removed.
 * Prints no personal data.
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
require_once $root . '/att_shift_group_lib.php';
mysqli_set_charset($db, 'utf8mb4');
date_default_timezone_set('Asia/Kolkata');
$TODAY = date('Y-m-d');

/* ---------------------------------------------------------------- fixtures / helpers */
$T9 = array('att_shift_group', 'att_shift_group_shift', 'att_shift_pattern', 'att_shift_pattern_day', 'att_staff_schedule_cfg', 'att_shift_audit_log');
function nrows($t) { return (int)one("SELECT COUNT(*) FROM `$t`"); }
function checksums(array $tabs) { $o = array(); foreach ($tabs as $t) { $r = rowsOf("CHECKSUM TABLE `$t` EXTENDED"); $o[$t] = $r[0]['Checksum'] ?? null; } return $o; }
$installed = (int)one("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('" . implode("','", array_merge($T9, array('att_shift_master', 'att_shift_scope'))) . "')") === 8;
$empty0 = $installed && array_sum(array_map('nrows', array_merge($T9, array('att_shift_master', 'att_shift_scope')))) === 0;
t('0 fixture: 008 and 009 applied, all their tables empty', $installed && $empty0);
if (!$installed || !$empty0) { echo "\n$pass passed, $fail failed (fixture missing: apply 009 to an empty Shift Master first)\n"; exit(1); }
$GM = (int)one("SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_group.php' AND del = 1 ORDER BY id LIMIT 1");
t('0 fixture: the Shift Groups menu row exists, enabled, no rights', $GM > 0 && (int)one("SELECT menu_enable FROM basic_admin_menu_tb WHERE id = $GM") === 1 && (int)one("SELECT COUNT(*) FROM authentication_tb WHERE menu_id = $GM") === 0);

$TOKEN = bin2hex(random_bytes(32));
$G = array('empusername_login' => 'shift-test-global', 'empuserauth_login' => 'Global', 'empuserid_login' => '0', 'cis_plock_csrf' => $TOKEN);
$UID = array('right' => 99001, 'none' => 99002, 'zero' => 99003);
$L = function ($k) use ($UID, $TOKEN) { return array('empusername_login' => 'shift-test-limit-' . $k, 'empuserauth_login' => 'Limit', 'empuserid_login' => (string)$UID[$k], 'cis_plock_csrf' => $TOKEN); };
$STAFF = array('stclguserid_login' => '1', 'stclgusername_login' => 'shift-test-staff', 'stclgusername_session_id' => '1');
t('0 fixture: test user ids are unused', (int)one('SELECT COUNT(*) FROM authentication_tb WHERE user_id IN (' . implode(',', $UID) . ')') === 0);
function apiAt($script, $sess, $method, array $params)
{
    $o = array('session' => $sess);
    if ($method === 'POST') $o['post'] = $params; else $o['get'] = $params;
    $raw = app_run($script, $o);
    $j = json_decode($raw, true);
    return is_array($j) ? $j + array('raw' => $raw) : array('ok' => null, 'code' => 'NOT_JSON', 'raw' => substr($raw, 0, 300));
}
$post = function ($sess, $action, array $p = array(), $csrf = true) use ($TOKEN) { $p['action'] = $action; if ($csrf) $p['csrf_token'] = $TOKEN; return apiAt('att_shift_group_more.php', $sess, 'POST', $p); };
$get = function ($sess, $action, array $p = array()) { $p['action'] = $action; return apiAt('att_shift_group_more.php', $sess, 'GET', $p); };
$shiftPost = function ($action, array $p) use ($G, $TOKEN) { $p['action'] = $action; $p['csrf_token'] = $TOKEN; return apiAt('att_shift_master_more.php', $G, 'POST', $p); };
function grp($code) { $r = rowsOf("SELECT * FROM att_shift_group WHERE group_code = '" . esc($code) . "'"); return $r ? $r[0] : null; }
function shift($code) { $r = rowsOf("SELECT * FROM att_shift_master WHERE shift_code = '" . esc($code) . "'"); return $r ? $r[0] : null; }
function links($gid) { return array_map('intval', array_column(rowsOf('SELECT shift_id FROM att_shift_group_shift WHERE group_id = ' . (int)$gid . ' ORDER BY shift_id'), 'shift_id')); }
$maxLog = (int)one('SELECT COALESCE(MAX(id), 0) FROM log_tb');
function logs_since($id) { return rowsOf('SELECT id, log_page, log_operation, log_status, log_description, log_username FROM log_tb WHERE id > ' . (int)$id . " AND log_username LIKE 'shift-test-%' ORDER BY id"); }
function last_log() { return (int)one('SELECT COALESCE(MAX(id), 0) FROM log_tb'); }
function audit_since($id) { return rowsOf('SELECT * FROM att_shift_audit_log WHERE id > ' . (int)$id . ' ORDER BY id'); }
function last_audit() { return (int)one('SELECT COALESCE(MAX(id), 0) FROM att_shift_audit_log'); }

$PROTECT = array('staff_profile_tb', 'staff_designation_tb', 'staff_dept_master', 'staff_desg_master', 'edu_setup_tb', 'staff_att_time', 'staff_att_auth', 'staff_att_working',
    'staff_att_comp', 'staff_att_transport_tb', 'staff_hroster', 'staff_hroster_config', 'staff_special_day_override', 'calendar_tb', 'basic_setup_payroll_tb',
    'staff_payroll_tb', 'staff_payroll_log', 'salary_tb', 'att_period_lock', 'att_period_lock_log', 'att_defaulter', 'att_defaulter_more', 'att_leave_request', 'att_permission_request',
    'web_account_setup', 'admin_menu_category_tb', 'basic_admin_menu_tb', 'authentication_tb', 'punchtimedetails_20263');
$sum0 = checksums($PROTECT);
$keep = function () {
    return md5(json_encode(rowsOf('SELECT * FROM att_defaulter WHERE id = 2692 OR request_id = 2692 ORDER BY id')) . json_encode(rowsOf('SELECT * FROM att_defaulter_more WHERE request_id = 2692 ORDER BY id'))
        . json_encode(rowsOf('SELECT * FROM staff_hroster_config WHERE id = 1219')) . json_encode(rowsOf('SELECT * FROM staff_hroster WHERE ref_id = 1219 ORDER BY id')) . json_encode(rowsOf('SELECT * FROM basic_setup_payroll_tb WHERE id = 27')));
};
$keep0 = $keep();
$gitClean = function ($files) use ($root) { $o = shell_exec('git -C ' . escapeshellarg($root) . ' status --porcelain -- ' . implode(' ', array_map('escapeshellarg', $files))); return trim((string)$o) === ''; };
$FROZEN = array('staff_att_time.php', 'staff_att_time.js', 'att_shift_lib.php', 'att_shift_master.php', 'att_shift_master_more.php', 'assets/js/att_shift_master.js', 'assets/css/att_shift.css',
    'database_updates/008_shift_scheduling.sql', 'database_updates/008_shift_scheduling_rollback.sql', 'regression/payroll/shift_master_test.php');
t('0 fixture: staff_att_time.php / .js, migration 008 and the Phase 3 files are unchanged (git)', $gitClean($FROZEN));

snapshot('authentication_tb', 'user_id IN (' . implode(',', $UID) . ')');
$audit0 = last_audit();
$cleanup = function () use ($maxLog, $audit0) {
    q('DELETE FROM att_staff_schedule_cfg'); q('DELETE FROM att_shift_pattern_day'); q('DELETE FROM att_shift_pattern'); q('DELETE FROM att_shift_group_shift'); q('DELETE FROM att_shift_group');
    q('DELETE FROM att_shift_audit_log WHERE id > ' . (int)$audit0);
    q("DELETE FROM att_shift_scope WHERE shift_id IN (SELECT id FROM att_shift_master WHERE shift_code LIKE 'GT-%')"); q("DELETE FROM att_shift_master WHERE shift_code LIKE 'GT-%'");
    q('DELETE FROM log_tb WHERE id > ' . (int)$maxLog . " AND log_username LIKE 'shift-test-%'");
};
register_shutdown_function(function () use ($cleanup) { $cleanup(); restore_all(); });
$grant = function ($uid, $auth) use ($GM) { q("INSERT INTO authentication_tb (user_id, department, menu_id, authentication, created_dt, created_ip, created_by, updated_ip, updated_by, del) VALUES ($uid, 0, $GM, $auth, NOW(), '', 'shift-test', '', '', 1)"); };
$grant($UID['right'], 1);
$grant($UID['zero'], 0);

// departments, categories and shifts (created through the Shift Master endpoint)
$D = array_map('intval', array_column(rowsOf('SELECT id FROM staff_dept_master WHERE del = 1 ORDER BY id LIMIT 3'), 'id'));
$DX = (int)one('SELECT id FROM staff_dept_master WHERE del <> 1 ORDER BY id LIMIT 1');
$C = array_map('intval', array_column(rowsOf("SELECT id FROM edu_setup_tb WHERE del = 1 AND category = 'Category' ORDER BY id LIMIT 2"), 'id'));
$mk = function ($code, $type, $s, $e, $depts = array(), $cats = array()) use ($shiftPost) {
    $r = $shiftPost('create', array('shift_code' => $code, 'shift_name' => 'Test ' . $code, 'shift_type' => $type, 'start_time' => $s, 'end_time' => $e, 'break_minutes' => '0', 'dept_ids' => array_map('strval', $depts), 'category_ids' => array_map('strval', $cats)));
    return (int)($r['data']['shift']['id'] ?? 0);
};
$S1 = $mk('GT-GEN', 'GENERAL', '08:00', '16:00');
$S2 = $mk('GT-D1', 'MORNING', '06:00', '14:00', array($D[0]));
$S3 = $mk('GT-D2', 'NIGHT', '22:00', '06:00', array($D[1]));
$S4 = $mk('GT-C1', 'EVENING', '14:00', '22:00', array(), array($C[0]));
$S5 = $mk('GT-OFF', 'GENERAL', '09:30', '17:30');
$s5 = shift('GT-OFF');
$shiftPost('set_active', array('id' => (string)$S5, 'row_version' => $s5['row_version'], 'active' => '0'));
t('0 fixture: five test shifts created through the Shift Master (one inactive), departments and categories found', $S1 && $S2 && $S3 && $S4 && $S5 && (int)shift('GT-OFF')['is_active'] === 0 && count($D) === 3 && $DX > 0 && count($C) === 2);

/* ================================================================ 1. permissions */
$r = apiAt('att_shift_group_more.php', array(), 'GET', array('action' => 'list'));
t('1a no session: refused (login)', $r['code'] === 'login', $r);
$r = apiAt('att_shift_group_more.php', $STAFF, 'POST', array('action' => 'create', 'csrf_token' => $TOKEN, 'group_code' => 'X', 'group_name' => 'X'));
t('1a staff-portal session only: refused (login), nothing written', $r['code'] === 'login' && nrows('att_shift_group') === 0, $r);
$lg = last_log();
foreach (array('none' => 'without a right', 'zero' => 'with the right switched off') as $k => $label) {
    $r1 = $get($L($k), 'list');
    $r2 = $post($L($k), 'create', array('group_code' => 'GX', 'group_name' => 'GX'));
    t("1b Limit account $label: read and write refused (denied), nothing written", $r1['code'] === 'denied' && $r2['code'] === 'denied' && nrows('att_shift_group') === 0, array($r1, $r2));
    t("1b Limit account $label: the page is refused before any output (redirect)", app_run('att_shift_group.php', array('session' => $L($k))) === '');
}
t('1b every refusal is logged (Denied, att_shift_group.php)', count(array_filter(logs_since($lg), function ($x) { return $x['log_status'] === 'Denied' && $x['log_page'] === 'att_shift_group.php'; })) === 6);
$r = $get($L('right'), 'list');
t('1c Limit account with the Shift Groups right: allowed (no Shift Master right needed)', $r['ok'] === true && $r['data']['groups'] === array(), $r);
$page = app_run('att_shift_group.php', array('session' => $L('right')));
t('1c Limit account with the right: the page opens with the CSRF field and its script', strpos($page, '<title>Shift Groups</title>') !== false && strpos($page, 'name="csrf_token"') !== false && strpos($page, 'assets/js/att_shift_group.js') !== false, strlen($page));
q("UPDATE basic_admin_menu_tb SET menu_enable = 0 WHERE id = $GM");
$r1 = $get($L('right'), 'list'); $r2 = $get($G, 'list');
q("UPDATE basic_admin_menu_tb SET menu_enable = 1 WHERE id = $GM");
t('1d menu row disabled: Limit refused even with the right (strict), Global allowed', $r1['code'] === 'denied' && $r2['ok'] === true, array($r1, $r2));
$page = app_run('att_shift_group.php', array('session' => $G));
t('1e Global: the page opens; no PHP error text', strpos($page, '<title>Shift Groups</title>') !== false && !preg_match('/(Fatal error|Warning:|Notice:|Uncaught)/', $page), strlen($page));
$lg = last_log();
$r = $post($G, 'create', array('group_code' => 'GX', 'group_name' => 'GX'), false);
t('1f POST without the CSRF token: refused (csrf), nothing written, logged Failed', $r['code'] === 'csrf' && nrows('att_shift_group') === 0 && count(array_filter(logs_since($lg), function ($x) { return $x['log_status'] === 'Failed'; })) === 1, $r);
$r = apiAt('att_shift_group_more.php', $G, 'POST', array('action' => 'create', 'csrf_token' => 'x' . $TOKEN, 'group_code' => 'GX', 'group_name' => 'GX'));
t('1f wrong CSRF token: refused (csrf)', $r['code'] === 'csrf' && nrows('att_shift_group') === 0, $r);
foreach (array('create', 'update', 'set_active', 'add_shifts', 'remove_shift') as $w) { $r = $get($G, $w, array('group_code' => 'GX')); t("1g '$w' sent with GET: refused (method)", $r['code'] === 'method', $r); }
$r = $post($G, 'list'); t('1g a read sent with POST: refused (method)', $r['code'] === 'method', $r);
$r = $get($G, 'patterns'); t('1g unknown action: refused (invalid)', $r['code'] === 'invalid', $r);

/* ================================================================ 2. create, validation, duplicates */
$lg = last_log(); $au = last_audit();
$r = $post($G, 'create', array('group_code' => ' gt-g1 ', 'group_name' => '  Ward   rotation ', 'description' => 'Test group'));
$g1 = grp('GT-G1');
t('2a create: code upper case, name trimmed, no home department, active, version 1, author', $r['ok'] === true && $g1 && $g1['group_name'] === 'Ward rotation' && $g1['dept_id'] === null && (int)$g1['is_active'] === 1 && (int)$g1['row_version'] === 1 && $g1['created_by'] === 'shift-test-global', array($r, $g1));
$a = audit_since($au); $l = logs_since($lg);
t('2b audit: one att_shift_audit_log row (GROUP / CREATE, after = the group) and one log_tb line (Create / Successful) with the same batch',
    count($a) === 1 && $a[0]['entity'] === 'GROUP' && $a[0]['action'] === 'CREATE' && (int)$a[0]['entity_id'] === (int)$g1['id'] && $a[0]['before_json'] === null && (json_decode($a[0]['after_json'], true)['code'] ?? '') === 'GT-G1'
    && $a[0]['changed_by'] === 'shift-test-global' && $a[0]['page'] === 'att_shift_group.php' && count($l) === 1 && $l[0]['log_operation'] === 'Create' && $l[0]['log_status'] === 'Successful' && (json_decode($l[0]['log_description'], true)['batch'] ?? '') === $a[0]['batch_id'], array($a, $l));
$n = nrows('att_shift_group');
foreach (array('GT-G1', 'gt-g1', ' Gt-G1 ') as $c) { $r = $post($G, 'create', array('group_code' => $c, 'group_name' => 'Other ' . md5($c))); t("2c duplicate code '" . trim($c) . "': refused (duplicate_code)", $r['code'] === 'duplicate_code' && isset($r['errors']['group_code']) && nrows('att_shift_group') === $n, $r); }
$r = $post($G, 'create', array('group_code' => 'GT-G1B', 'group_name' => 'WARD ROTATION'));
t('2d the name of an active group is refused (case-insensitive)', $r['code'] === 'duplicate_name' && nrows('att_shift_group') === $n, $r);
foreach (array('group_code' => array('', 'A B', str_repeat('X', 21), "X'--", '-AB'), 'group_name' => array('', str_repeat('n', 101)), 'dept_id' => array((string)$DX, '999999', 'x', '1 OR 1=1'), 'description' => array(str_repeat('d', 256))) as $f => $vals)
    foreach ($vals as $v) { $p = array('group_code' => 'GT-V', 'group_name' => 'Valid ' . md5($f . $v)); $p[$f] = $v; $r = $post($G, 'create', $p); t("2e invalid $f (" . substr($v, 0, 12) . "): refused with a field error", $r['code'] === 'invalid' && isset($r['errors'][$f]) && nrows('att_shift_group') === $n, $r); }
$r = $post($G, 'create', array('group_code' => 'GT-G2', 'group_name' => 'Department one rotation', 'dept_id' => (string)$D[0]));
$g2 = grp('GT-G2');
t('2f create with a home department', $r['ok'] === true && (int)$g2['dept_id'] === $D[0] && $r['data']['group']['dept_name'] !== '', $r);
q("INSERT INTO att_shift_group (group_code, group_name, created_dt) VALUES ('GT-RACE', 'Race', NOW())");
try { cis_sgrp_exec($db, "INSERT INTO att_shift_group (group_code, group_name, created_dt) VALUES (?, 'Race 2', NOW())", 's', array('gt-race'), array(1062 => array('duplicate_code', 'dup'))); $k = 'no error'; } catch (CisShiftError $e) { $k = $e->kind; }
t('2g the database unique key refuses a concurrent duplicate code (case-insensitive) and it is reported as duplicate_code', $k === 'duplicate_code', $k);
q("DELETE FROM att_shift_group WHERE group_code = 'GT-RACE'");

/* ================================================================ 3. edit, conflicts */
$lg = last_log(); $au = last_audit();
$r = $post($G, 'update', array('id' => $g1['id'], 'row_version' => '1', 'group_code' => 'GT-G1', 'group_name' => 'Ward rotation A', 'dept_id' => '', 'description' => 'Edited'));
$g1b = grp('GT-G1');
t('3a edit: saved, version 2, editor recorded', $r['ok'] === true && $g1b['group_name'] === 'Ward rotation A' && $g1b['description'] === 'Edited' && (int)$g1b['row_version'] === 2 && $g1b['updated_by'] === 'shift-test-global', $r);
$a = audit_since($au);
t('3b audit: GROUP / UPDATE with before and after', count($a) === 1 && $a[0]['action'] === 'UPDATE' && (json_decode($a[0]['before_json'], true)['name'] ?? '') === 'Ward rotation' && (json_decode($a[0]['after_json'], true)['name'] ?? '') === 'Ward rotation A' && count(logs_since($lg)) === 1, $a);
$au = last_audit();
$r = $post($G, 'update', array('id' => $g1['id'], 'row_version' => '1', 'group_code' => 'GT-G1', 'group_name' => 'Stale'));
t('3c stale version: refused (conflict), nothing changed, no history row', $r['code'] === 'conflict' && grp('GT-G1')['group_name'] === 'Ward rotation A' && audit_since($au) === array(), $r);
$r = $post($G, 'update', array('id' => '999999', 'row_version' => '1', 'group_code' => 'GT-X', 'group_name' => 'X'));
t('3d unknown group: refused (not_found)', $r['code'] === 'not_found', $r);
foreach (array(array('id' => 'abc', 'row_version' => '1'), array('id' => (string)$g1['id']), array('id' => '1 OR 1=1', 'row_version' => '1')) as $i => $p) { $r = $post($G, 'update', $p + array('group_code' => 'GT-G1', 'group_name' => 'x')); t("3e incomplete or injected id / version ($i): refused (invalid)", $r['code'] === 'invalid', $r); }
$r = $post($G, 'update', array('id' => $g2['id'], 'row_version' => $g2['row_version'], 'group_code' => 'gt-g1', 'group_name' => 'Department one rotation', 'dept_id' => (string)$D[0]));
t('3f renaming to another group\'s code: refused (duplicate_code)', $r['code'] === 'duplicate_code', $r);

/* ================================================================ 4. allowed shifts */
$g1 = grp('GT-G1'); $au = last_audit(); $lg = last_log();
$r = $post($G, 'add_shifts', array('id' => $g1['id'], 'row_version' => $g1['row_version'], 'shift_ids' => array((string)$S1, (string)$S4)));
$g1b = grp('GT-G1');
t('4a add two active shifts to a group without home department: both in the list, group version +1', $r['ok'] === true && links($g1['id']) === array($S1, $S4) && (int)$g1b['row_version'] === (int)$g1['row_version'] + 1, $r);
$a = audit_since($au);
t('4b audit: GROUPSHIFT / ADD_SHIFT with the list before and after', count($a) === 1 && $a[0]['entity'] === 'GROUPSHIFT' && $a[0]['action'] === 'ADD_SHIFT' && json_decode($a[0]['before_json'], true)['shifts'] === array()
    && json_decode($a[0]['after_json'], true)['added'] === array('GT-GEN', 'GT-C1') && count(logs_since($lg)) === 1 && logs_since($lg)[0]['log_operation'] === 'Add shift', $a);
t('4c the answer lists the allowed shifts with their category eligibility', count($r['data']['group']['allowed']) === 2 && in_array($C[0], $r['data']['group']['allowed'][array_search('GT-C1', array_column($r['data']['group']['allowed'], 'shift_code'))]['category_ids'], true), $r['data']['group']['allowed'] ?? null);
$g1 = grp('GT-G1'); $au = last_audit();
$cases = array(
    'the same shift again' => array(array($S1), 'duplicate_assignment'),
    'an inactive shift' => array(array($S5), 'inactive_shift'),
    'an unknown shift' => array(array(999999), 'invalid'),
);
foreach ($cases as $label => $c) {
    $r = $post($G, 'add_shifts', array('id' => $g1['id'], 'row_version' => $g1['row_version'], 'shift_ids' => array_map('strval', $c[0])));
    t("4d adding $label: refused ({$c[1]}), list and version unchanged", $r['code'] === $c[1] && links($g1['id']) === array($S1, $S4) && (int)grp('GT-G1')['row_version'] === (int)$g1['row_version'], $r);
}
foreach (array(array(), array('x'), array('1 OR 1=1'), 'abc') as $i => $v) { $r = $post($G, 'add_shifts', array('id' => $g1['id'], 'row_version' => $g1['row_version'], 'shift_ids' => $v)); t("4e empty / invalid / injected shift list ($i): refused (invalid)", $r['code'] === 'invalid' && links($g1['id']) === array($S1, $S4), $r); }
t('4f refused additions write no history row', audit_since($au) === array());
$g2 = grp('GT-G2');
$r = $post($G, 'add_shifts', array('id' => $g2['id'], 'row_version' => $g2['row_version'], 'shift_ids' => array((string)$S2, (string)$S1)));
t('4g home department D1: a shift limited to D1 and a shift for every department are accepted', $r['ok'] === true && links($g2['id']) === array($S1, $S2), $r);
$g2 = grp('GT-G2');
$r = $post($G, 'add_shifts', array('id' => $g2['id'], 'row_version' => $g2['row_version'], 'shift_ids' => array((string)$S3)));
t('4h home department D1: a shift limited to D2 is refused (ineligible_dept)', $r['code'] === 'ineligible_dept' && links($g2['id']) === array($S1, $S2), $r);
$r = $post($G, 'add_shifts', array('id' => $g2['id'], 'row_version' => $g2['row_version'], 'shift_ids' => array((string)$S4, (string)$S3)));
t('4i all or nothing: one eligible and one ineligible shift -> neither is added', $r['code'] === 'ineligible_dept' && links($g2['id']) === array($S1, $S2), $r);
$r = $get($G, 'get', array('id' => (string)$g2['id']));
$av = array(); foreach ($r['data']['group']['available'] as $s) $av[$s['shift_code']] = $s['eligible_for_home_dept'];
t('4j "available" lists the active shifts not yet in the group, marking the ineligible ones (no inactive shift offered)', isset($av['GT-D2'], $av['GT-C1']) && $av['GT-D2'] === 0 && $av['GT-C1'] === 1 && !isset($av['GT-OFF']) && !isset($av['GT-GEN']), $av);
$r = $post($G, 'update', array('id' => $g2['id'], 'row_version' => $g2['row_version'], 'group_code' => 'GT-G2', 'group_name' => 'Department one rotation', 'dept_id' => (string)$D[1]));
t('4k changing the home department to one an allowed shift is not available to: refused (ineligible_dept, names the shift)', $r['code'] === 'ineligible_dept' && strpos($r['message'], 'GT-D1') !== false && (int)grp('GT-G2')['dept_id'] === $D[0], $r);
$r = $post($G, 'update', array('id' => $g2['id'], 'row_version' => $g2['row_version'], 'group_code' => 'GT-G2', 'group_name' => 'Department one rotation', 'dept_id' => ''));
t('4l removing the home department is always allowed', $r['ok'] === true && grp('GT-G2')['dept_id'] === null, $r);
$g2 = grp('GT-G2');
$r = $post($G, 'add_shifts', array('id' => $g2['id'], 'row_version' => (string)((int)$g2['row_version'] - 1), 'shift_ids' => array((string)$S3)));
t('4m stale group version on add: refused (conflict)', $r['code'] === 'conflict' && links($g2['id']) === array($S1, $S2), $r);
try { cis_sgrp_exec($db, 'INSERT INTO att_shift_group_shift (group_id, shift_id, created_dt) VALUES (?, ?, NOW())', 'ii', array((int)$g2['id'], $S1), array(1062 => array('duplicate_assignment', 'dup'))); $k = 'no error'; } catch (CisShiftError $e) { $k = $e->kind; }
t('4n the database unique key refuses a concurrent duplicate group-shift row', $k === 'duplicate_assignment', $k);

/* ================================================================ 5. Shift Master timing lock */
$s1 = shift('GT-GEN');
$r = $shiftPost('update', array('id' => $s1['id'], 'row_version' => $s1['row_version'], 'shift_code' => 'GT-GEN', 'shift_name' => 'Test GT-GEN', 'shift_type' => 'GENERAL', 'start_time' => '07:30', 'end_time' => '15:30', 'break_minutes' => '0'));
t('5a a shift in a group: the Shift Master refuses to change its times (in_use)', $r['code'] === 'in_use' && shift('GT-GEN')['start_time'] === '08:00:00', $r);
$r = $shiftPost('update', array('id' => $s1['id'], 'row_version' => $s1['row_version'], 'shift_code' => 'GT-GEN', 'shift_name' => 'Renamed GT-GEN', 'shift_type' => 'GENERAL', 'start_time' => '08:00', 'end_time' => '16:00', 'break_minutes' => '0'));
t('5b its name can still be changed', $r['ok'] === true && shift('GT-GEN')['shift_name'] === 'Renamed GT-GEN', $r);
$r = $get($G, 'get', array('id' => (string)$g1['id']));
t('5c usage of the shift counted by the Shift Master (one row per group)', cis_shift_usage($db, $S1) === 2 && cis_shift_usage($db, $S3) === 0, array(cis_shift_usage($db, $S1), cis_shift_usage($db, $S3)));

/* ================================================================ 6. removal */
$g1 = grp('GT-G1'); $au = last_audit(); $lg = last_log();
$r = $post($G, 'remove_shift', array('id' => $g1['id'], 'row_version' => $g1['row_version'], 'shift_id' => (string)$S4));
t('6a remove a shift no pattern uses: removed, group version +1', $r['ok'] === true && links($g1['id']) === array($S1) && (int)grp('GT-G1')['row_version'] === (int)$g1['row_version'] + 1, $r);
$a = audit_since($au);
t('6b audit: GROUPSHIFT / REMOVE_SHIFT, and a log_tb line', count($a) === 1 && $a[0]['action'] === 'REMOVE_SHIFT' && (json_decode($a[0]['after_json'], true)['removed'] ?? '') === 'GT-C1' && count(logs_since($lg)) === 1, $a);
$s4 = shift('GT-C1');
$r = $shiftPost('update', array('id' => $s4['id'], 'row_version' => $s4['row_version'], 'shift_code' => 'GT-C1', 'shift_name' => 'Test GT-C1', 'shift_type' => 'EVENING', 'start_time' => '14:30', 'end_time' => '22:30', 'break_minutes' => '0', 'category_ids' => array((string)$C[0])));
t('6c once in no group any more, the shift\'s times can change again', $r['ok'] === true && shift('GT-C1')['start_time'] === '14:30:00', $r);
$g1 = grp('GT-G1');
$r = $post($G, 'remove_shift', array('id' => $g1['id'], 'row_version' => $g1['row_version'], 'shift_id' => (string)$S4));
t('6d removing a shift that is not in the group: refused (not_found)', $r['code'] === 'not_found', $r);
// fixture: a rotation pattern of GT-G1 whose day 1 uses GT-GEN (patterns have no user interface yet)
q("INSERT INTO att_shift_pattern (pattern_code, pattern_name, group_id, cycle_days, created_dt) VALUES ('GT-P1', 'Test pattern', {$g1['id']}, 7, NOW())");
$P1 = (int)one("SELECT id FROM att_shift_pattern WHERE pattern_code = 'GT-P1'");
q("INSERT INTO att_shift_pattern_day (pattern_id, group_id, day_no, day_kind, shift_id) VALUES ($P1, {$g1['id']}, 1, 'SHIFT', $S1)");
for ($d = 2; $d <= 7; $d++) q("INSERT INTO att_shift_pattern_day (pattern_id, group_id, day_no, day_kind, shift_id) VALUES ($P1, {$g1['id']}, $d, 'WEEKLY_OFF', NULL)");
$au = last_audit(); $lg = last_log();
$r = $post($G, 'remove_shift', array('id' => $g1['id'], 'row_version' => $g1['row_version'], 'shift_id' => (string)$S1));
t('6e removing a shift a pattern uses: refused (in_use, names the pattern), still in the list', $r['code'] === 'in_use' && strpos($r['message'], 'GT-P1') !== false && links($g1['id']) === array($S1), $r);
t('6f the refusal writes no history row; log_tb has an Unsuccessful line', audit_since($au) === array() && (logs_since($lg)[0]['log_status'] ?? '') === 'Unsuccessful');
$r = $get($G, 'get', array('id' => (string)$g1['id']));
t('6g the group detail shows the pattern use of the shift', ($r['data']['group']['allowed'][0]['pattern_days'] ?? 0) === 1, $r['data']['group']['allowed'] ?? null);
q("DELETE FROM att_shift_pattern_day WHERE pattern_id = $P1"); q("DELETE FROM att_shift_pattern WHERE id = $P1");

/* ================================================================ 7. activate / deactivate */
$g2 = grp('GT-G2'); $au = last_audit(); $lg = last_log();
$r = $post($G, 'set_active', array('id' => $g2['id'], 'row_version' => $g2['row_version'], 'active' => '0'));
t('7a deactivate a group nobody is assigned to: inactive, version +1, history DEACTIVATE, log line', $r['ok'] === true && (int)grp('GT-G2')['is_active'] === 0 && count(audit_since($au)) === 1 && audit_since($au)[0]['action'] === 'DEACTIVATE' && logs_since($lg)[0]['log_operation'] === 'Deactivate', $r);
$r = $post($G, 'create', array('group_code' => 'GT-G3', 'group_name' => 'Department one rotation'));
t('7b the name of an inactive group may be reused', $r['ok'] === true, $r);
$g2 = grp('GT-G2');
$r = $post($G, 'set_active', array('id' => $g2['id'], 'row_version' => $g2['row_version'], 'active' => '1'));
t('7c re-activating while an active group has the same name: refused (duplicate_name), stays inactive', $r['code'] === 'duplicate_name' && (int)grp('GT-G2')['is_active'] === 0, $r);
$g3 = grp('GT-G3'); $au = last_audit();
$r = $post($G, 'set_active', array('id' => $g3['id'], 'row_version' => $g3['row_version'], 'active' => '1'));
t('7d activating an active group changes nothing (no version change, no history row)', $r['ok'] === true && $r['data']['changed'] === false && (int)grp('GT-G3')['row_version'] === (int)$g3['row_version'] && audit_since($au) === array(), $r);
foreach (array('yes', '2', '') as $v) { $r = $post($G, 'set_active', array('id' => $g3['id'], 'row_version' => $g3['row_version'], 'active' => $v)); t("7e active='$v': refused (invalid)", $r['code'] === 'invalid', $r); }
// fixture configurations for GT-G1 (staff configuration has no user interface yet): two employees now, one later, one in the past
$ST = array_map('intval', array_column(rowsOf("SELECT P.id FROM staff_profile_tb P WHERE P.del = 1 AND (P.releaving_date = '0000-00-00' OR P.releaving_date > CURDATE())
    AND EXISTS (SELECT 1 FROM staff_designation_tb D WHERE D.staff_id = P.id AND D.del = 1 AND D.from_date <= CURDATE() AND (D.to_date >= CURDATE() OR D.to_date = '0000-00-00')) ORDER BY P.id LIMIT 4"), 'id'));
t('7f fixture: four active employees with a current department', count($ST) === 4);
$g1 = grp('GT-G1');
$cfg = function ($sp, $from, $to) use ($g1) { q("INSERT INTO att_staff_schedule_cfg (staff_pk, schedule_type, shift_group_id, effective_from, effective_to, created_dt, created_by) VALUES ($sp, 'ROTATIONAL', {$g1['id']}, '$from', " . ($to === null ? 'NULL' : "'$to'") . ", NOW(), 'shift-test')"); };
$past = date('Y-m-d', strtotime('-60 days')); $pastEnd = date('Y-m-d', strtotime('-30 days')); $future = date('Y-m-d', strtotime('+30 days'));
$cfg($ST[3], $past, $pastEnd);
$r = $post($G, 'set_active', array('id' => $g1['id'], 'row_version' => $g1['row_version'], 'active' => '0'));
t('7g only a past assignment: deactivation allowed', $r['ok'] === true && (int)grp('GT-G1')['is_active'] === 0, $r);
$g1 = grp('GT-G1');
$r = $post($G, 'set_active', array('id' => $g1['id'], 'row_version' => $g1['row_version'], 'active' => '1'));
t('7h and re-activated', $r['ok'] === true && (int)grp('GT-G1')['is_active'] === 1, $r);
$cfg($ST[0], $past, null);
$g1 = grp('GT-G1'); $au = last_audit();
$r = $post($G, 'set_active', array('id' => $g1['id'], 'row_version' => $g1['row_version'], 'active' => '0'));
t('7i an assignment covering today: deactivation refused (in_use), group stays active, no history row', $r['code'] === 'in_use' && (int)grp('GT-G1')['is_active'] === 1 && audit_since($au) === array(), $r);
q("DELETE FROM att_staff_schedule_cfg WHERE staff_pk = {$ST[0]}");
$cfg($ST[2], $future, null);
$r = $post($G, 'set_active', array('id' => $g1['id'], 'row_version' => $g1['row_version'], 'active' => '0'));
t('7j an assignment starting in the future: deactivation refused (in_use)', $r['code'] === 'in_use' && (int)grp('GT-G1')['is_active'] === 1, $r);
$cfg($ST[0], $past, null); $cfg($ST[1], $TODAY, null);

/* ================================================================ 8. members (read only) */
$c0 = nrows('att_staff_schedule_cfg'); $cs = checksums(array('att_staff_schedule_cfg', 'att_shift_group'));
$r = $get($G, 'members', array('id' => (string)$g1['id']));
$pks = array_column($r['data']['members'] ?? array(), 'staff_pk'); sort($pks);
t('8a members today: exactly the two employees assigned today (not the past or future ones), with one assignment starting later', $r['ok'] === true && $pks === array($ST[0], $ST[1]) && $r['data']['future_assignments'] === 1 && $r['data']['date'] === $TODAY, array($pks, $r['data']['future_assignments'] ?? null));
$m = $r['data']['members'][0] ?? array();
t('8b each member has staff code, name, department(s) on the date, dates and pattern flag', $m && $m['staff_code'] !== '' && $m['staff_name'] !== '' && count($m['departments']) >= 1 && $m['effective_to'] === '' && $m['has_pattern'] === 0, array_keys($m));
$r = $get($G, 'members', array('id' => (string)$g1['id'], 'date' => date('Y-m-d', strtotime('-45 days'))));
$pks = array_column($r['data']['members'] ?? array(), 'staff_pk'); sort($pks);
t('8c members on a past date: the employees assigned then', $r['ok'] === true && $pks === array_values(array_unique(array($ST[0], $ST[3]))), $pks);
foreach (array('2026-02-30', '03-11-2026', "2026-11-03' OR '1'='1") as $bad) { $r = $get($G, 'members', array('id' => (string)$g1['id'], 'date' => $bad)); t("8d members with an invalid date ($bad): refused (invalid)", $r['code'] === 'invalid', $r); }
t('8e listing members writes nothing', nrows('att_staff_schedule_cfg') === $c0 && checksums(array('att_staff_schedule_cfg', 'att_shift_group')) === $cs);
$r = $get($L('none'), 'members', array('id' => (string)$g1['id']));
t('8f members need the Shift Groups right', $r['code'] === 'denied', $r);

/* ================================================================ 9. lists and history */
$s1 = shift('GT-GEN');
$shiftPost('set_active', array('id' => (string)$S1, 'row_version' => $s1['row_version'], 'active' => '0'));
$r = $get($G, 'list');
$byc = array(); foreach ($r['data']['groups'] ?? array() as $g) $byc[$g['group_code']] = $g;
t('9a list: allowed shifts, inactive allowed shifts flagged, members today, future assignments, patterns',
    $byc['GT-G1']['shifts'] === 1 && $byc['GT-G1']['inactive_shifts'] === 1 && $byc['GT-G1']['members_today'] === 2 && $byc['GT-G1']['future_assignments'] === 1 && $byc['GT-G1']['patterns'] === 0 && $byc['GT-G2']['shifts'] === 2, $byc['GT-G1'] ?? null);
$s1 = shift('GT-GEN');
$shiftPost('set_active', array('id' => (string)$S1, 'row_version' => $s1['row_version'], 'active' => '1'));
foreach (array('active' => 1, 'inactive' => 0) as $st => $v) { $r = $get($G, 'list', array('status' => $st)); t("9b list filter '$st' matches the table", count($r['data']['groups']) === (int)one("SELECT COUNT(*) FROM att_shift_group WHERE is_active = $v") && !array_filter($r['data']['groups'], function ($g) use ($v) { return $g['is_active'] !== $v; })); }
$r = $get($G, 'history', array('id' => (string)$g1['id']));
$acts = array_column($r['data']['history'] ?? array(), 'action');
t('9c history of a group: newest first, every recorded change', $r['ok'] === true && $acts === array('ACTIVATE', 'DEACTIVATE', 'REMOVE_SHIFT', 'ADD_SHIFT', 'UPDATE', 'CREATE'), $acts);
$r = $get($G, 'get', array('id' => '999999')); t('9d get of an unknown group: not_found', $r['code'] === 'not_found', $r);

/* ================================================================ 10. injection and static checks */
$n = nrows('att_shift_group'); $tab0 = (int)one('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()');
$evil = "x'); DROP TABLE att_shift_group; -- \"<script>alert(1)</script>";
$r = $post($G, 'create', array('group_code' => 'GT-INJ', 'group_name' => $evil, 'description' => $evil));
t('10a a name and description with SQL and HTML characters are stored literally (no effect)', $r['ok'] === true && grp('GT-INJ')['group_name'] === $evil && grp('GT-INJ')['description'] === $evil && nrows('att_shift_group') === $n + 1, $r);
foreach (array(array('get', array('id' => '1 UNION SELECT 1')), array('history', array('id' => "1' OR '1'='1")), array('list', array('status' => "all' OR 1=1 -- "))) as $x) {
    $r = $get($G, $x[0], $x[1]);
    t("10b {$x[0]} with an injected parameter: refused or ignored", ($x[0] === 'list' && $r['ok'] === true && count($r['data']['groups']) === nrows('att_shift_group')) || $r['code'] === 'invalid', $r['code'] ?? '');
}
$r = $post($G, 'remove_shift', array('id' => $g1['id'], 'row_version' => grp('GT-G1')['row_version'], 'shift_id' => '1 OR 1=1'));
t('10c remove_shift with an injected shift id: refused (invalid)', $r['code'] === 'invalid' && links($g1['id']) === array($S1), $r);
t('10d no table created or dropped by any payload', (int)one('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()') === $tab0);
$src = file_get_contents("$root/att_shift_group_lib.php") . file_get_contents("$root/att_shift_group_more.php") . file_get_contents("$root/att_shift_group.php");
t('10e static: the new code has no mysqli_query() and builds no SQL from request values', strpos($src, 'mysqli_query(') === false && !preg_match('/(SELECT|INSERT|UPDATE|DELETE)[^;]*\$_(GET|POST|REQUEST)/s', $src));
t('10f static: the page script writes values with textContent only', !preg_match('/innerHTML|outerHTML|insertAdjacentHTML|document\.write/', file_get_contents("$root/assets/js/att_shift_group.js")));
$apponly = '';
foreach (array_merge(glob("$root/*.php"), glob("$root/assets/js/*.js")) as $f) $apponly .= file_get_contents($f);
t('10g static: no application source updates or deletes att_shift_audit_log (append-only)', !preg_match('/(UPDATE|DELETE\s+FROM|TRUNCATE|DROP\s+TABLE)\s+`?att_shift_audit_log/i', $apponly));

/* ================================================================ 11. audit completeness */
$a = audit_since($audit0);
$byBatch = array(); foreach ($a as $x) $byBatch[$x['batch_id']][] = $x;
$succ = array_filter(logs_since($maxLog), function ($x) { return $x['log_page'] === 'att_shift_group.php' && $x['log_status'] === 'Successful' && $x['log_operation'] !== 'View'; });
$matched = 0; foreach ($succ as $x) { $b = json_decode($x['log_description'], true)['batch'] ?? ''; if (isset($byBatch[$b])) $matched++; }
t('11a every successful Shift Groups change has exactly one history row and a log_tb line with the same batch', count($succ) === count($a) && $matched === count($succ) && count($byBatch) === count($a), array(count($succ), count($a), $matched));
t('11b history rows: entity, action, user, IP, time, page and agent filled; no staff data', !array_filter($a, function ($x) { return $x['changed_by'] === '' || $x['changed_ip'] === '' || $x['changed_dt'] === null || $x['page'] !== 'att_shift_group.php' || $x['user_agent'] === '' || $x['staff_pk'] !== null || !in_array($x['entity'], array('GROUP', 'GROUPSHIFT'), true); }));
$st = array(); foreach (logs_since($maxLog) as $x) if ($x['log_page'] === 'att_shift_group.php') $st[$x['log_status']] = ($st[$x['log_status']] ?? 0) + 1;
$views = count(array_filter(logs_since($maxLog), function ($x) { return $x['log_page'] === 'att_shift_group.php' && $x['log_operation'] === 'View'; }));
t('11c log_tb: successful (= history rows + page views), unsuccessful, failed (CSRF) and denied requests are all logged', ($st['Successful'] ?? 0) === count($a) + $views && ($st['Unsuccessful'] ?? 0) > 0 && ($st['Failed'] ?? 0) === 2 && ($st['Denied'] ?? 0) >= 7, array($st, 'history' => count($a), 'views' => $views));

/* ================================================================ 12. protection and end state */
$diff = array_keys(array_diff_assoc(checksums($PROTECT), $sum0));
t('12a existing tables unchanged during the test (except the rights and menu rows the test switches and restores)', !array_diff($diff, array('authentication_tb')), $diff);
t('12b leave request 2692, roster 1219 and policy 27 unchanged', $keep() === $keep0);
t('12c staff_att_time.php / .js, migration 008 and the Phase 3 files still unchanged (git)', $gitClean($FROZEN));
$cleanup(); restore_all();
t('12d end: every row the test created is removed (009 and Shift Master tables empty, test log lines gone)', array_sum(array_map('nrows', array_merge($T9, array('att_shift_master', 'att_shift_scope')))) === 0 && (int)one('SELECT COUNT(*) FROM log_tb WHERE id > ' . (int)$maxLog . " AND log_username LIKE 'shift-test-%'") === 0);
t('12e end: all 29 protected tables back to their checksums (rights and menu included)', checksums($PROTECT) === $sum0, array_keys(array_diff_assoc(checksums($PROTECT), $sum0)));

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
