<?PHP
/*
 * Regression test: Shift Master (Monthly Staff Shift Scheduling part 1 - database update 008: att_shift_master, att_shift_scope, one menu row).
 * DISPOSABLE database only (name must end in _test).      php regression/payroll/shift_master_test.php
 *
 * 1  migration: 008 / rollback applied to the test database - tables, engine, collation, indexes, foreign key, the menu row (category of
 *    staff_att_time.php, no rights), re-run safety, rollback removes exactly what 008 added; not-installed behaviour of page and endpoint
 * 2  permissions: no session, staff portal, Limit without right / with right 0 / with right, disabled menu row (strict), Global; CSRF; methods
 * 3-9 create, edit, duplicate codes, invalid times, cross-midnight, break, department / category eligibility, active / inactive rules
 * 10 SQL injection payloads in every parameter; no unparameterised query in the new code
 * 11 suggestions: active employees' current working times only, nothing created
 * 12 audit lines (log_tb) for every write, refusal and failure
 * 13 protection: existing tables unchanged (checksums), leave request 2692, roster 1219 and policy 27 rows unchanged; ends with 008 applied
 *    and both tables empty; test rights and log rows removed.
 * Prints no personal data.
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
require_once $root . '/att_shift_lib.php';
mysqli_set_charset($db, 'utf8mb4');

/* ---------------------------------------------------------------- fixtures / helpers */
$MIG = "$root/database_updates/008_shift_scheduling.sql";
$RB = "$root/database_updates/008_shift_scheduling_rollback.sql";
function run_sql_file($path)
{
    global $db;
    if (!mysqli_multi_query($db, file_get_contents($path))) return mysqli_error($db);
    do { if ($r = mysqli_store_result($db)) mysqli_free_result($r); if (mysqli_errno($db)) return mysqli_error($db); } while (mysqli_more_results($db) && mysqli_next_result($db));
    return mysqli_errno($db) ? mysqli_error($db) : '';
}
function installed() { return (int)one("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('att_shift_master', 'att_shift_scope')"); }
function checksums(array $tabs) { $o = array(); foreach ($tabs as $t) { $r = rowsOf("CHECKSUM TABLE `$t` EXTENDED"); $o[$t] = $r[0]['Checksum'] ?? null; } return $o; }
function menu_hash() { return md5(json_encode(rowsOf("SELECT * FROM basic_admin_menu_tb WHERE NOT (created_by = 'migration-008' AND main_menu_name = 'Shift Scheduling') ORDER BY id"))); }
function menu_row() { $r = rowsOf("SELECT * FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_master.php'"); return $r; }

$TOKEN = bin2hex(random_bytes(32));
$G = array('empusername_login' => 'shift-test-global', 'empuserauth_login' => 'Global', 'empuserid_login' => '0', 'cis_plock_csrf' => $TOKEN);
$UID = array('right' => 99001, 'none' => 99002, 'zero' => 99003);
$L = function ($k) use ($UID, $TOKEN) { return array('empusername_login' => 'shift-test-limit-' . $k, 'empuserauth_login' => 'Limit', 'empuserid_login' => (string)$UID[$k], 'cis_plock_csrf' => $TOKEN); };
$STAFF = array('stclguserid_login' => '1', 'stclgusername_login' => 'shift-test-staff', 'stclgusername_session_id' => '1');

function api($sess, $method, array $params)
{
    $o = array('session' => $sess);
    if ($method === 'POST') $o['post'] = $params; else $o['get'] = $params;
    $raw = app_run('att_shift_master_more.php', $o);
    $j = json_decode($raw, true);
    return is_array($j) ? $j + array('raw' => $raw) : array('ok' => null, 'code' => 'NOT_JSON', 'raw' => substr($raw, 0, 300));
}
$post = function ($sess, $action, array $p = array(), $csrf = true) use ($TOKEN) { $p['action'] = $action; if ($csrf) $p['csrf_token'] = $TOKEN; return api($sess, 'POST', $p); };
$get = function ($sess, $action, array $p = array()) { $p['action'] = $action; return api($sess, 'GET', $p); };
$shift = function (array $over = array()) {
    return $over + array('shift_code' => 'T-' . substr(md5(uniqid('', true)), 0, 6), 'shift_name' => 'Test ' . substr(md5(uniqid('', true)), 0, 8), 'shift_type' => 'GENERAL',
        'start_time' => '09:00', 'end_time' => '17:00', 'break_minutes' => '0', 'display_color' => '');
};
function shift_row($code) { $r = rowsOf("SELECT * FROM att_shift_master WHERE shift_code = '" . esc($code) . "'"); return $r ? $r[0] : null; }
function nshifts() { return (int)one('SELECT COUNT(*) FROM att_shift_master'); }
function scope_rows($id) { return rowsOf('SELECT scope_type, scope_value FROM att_shift_scope WHERE shift_id = ' . (int)$id . ' ORDER BY scope_type, scope_value'); }
$maxLog = (int)one('SELECT COALESCE(MAX(id), 0) FROM log_tb');
function logs_since($id) { return rowsOf('SELECT id, log_page, log_operation, log_status, log_description, log_username FROM log_tb WHERE id > ' . (int)$id . " AND log_username LIKE 'shift-test-%' ORDER BY id"); }
function last_log_id() { return (int)one('SELECT COALESCE(MAX(id), 0) FROM log_tb'); }

// protected existing data
$PROTECT = array('staff_profile_tb', 'staff_designation_tb', 'staff_dept_master', 'staff_desg_master', 'edu_setup_tb', 'staff_att_time', 'staff_att_auth', 'staff_att_working',
    'staff_att_comp', 'staff_att_transport_tb', 'staff_hroster', 'staff_hroster_config', 'staff_special_day_override', 'calendar_tb', 'basic_setup_payroll_tb',
    'staff_payroll_tb', 'staff_payroll_log', 'att_period_lock', 'att_period_lock_log', 'att_defaulter', 'att_defaulter_more', 'att_leave_request', 'att_permission_request',
    'web_account_setup', 'admin_menu_category_tb', 'authentication_tb', 'punchtimedetails_20263');
$sum0 = checksums($PROTECT);
$keep = function () {
    return array(
        '2692' => md5(json_encode(rowsOf('SELECT * FROM att_defaulter WHERE id = 2692 OR request_id = 2692 ORDER BY id')) . json_encode(rowsOf('SELECT * FROM att_defaulter_more WHERE request_id = 2692 ORDER BY id'))),
        '1219' => md5(json_encode(rowsOf('SELECT * FROM staff_hroster_config WHERE id = 1219')) . json_encode(rowsOf('SELECT * FROM staff_hroster WHERE ref_id = 1219 ORDER BY id'))),
        '27' => md5(json_encode(rowsOf('SELECT * FROM basic_setup_payroll_tb WHERE id = 27'))));
};
$keep0 = $keep();
t('0 fixture: request 2692, roster 1219 and policy 27 exist', one('SELECT COUNT(*) FROM att_defaulter WHERE id = 2692') == 1 && one('SELECT COUNT(*) FROM staff_hroster_config WHERE id = 1219') == 1 && one('SELECT COUNT(*) FROM basic_setup_payroll_tb WHERE id = 27') == 1);
t('0 fixture: test user ids are unused', (int)one('SELECT COUNT(*) FROM authentication_tb WHERE user_id IN (' . implode(',', $UID) . ')') === 0 && (int)one('SELECT COUNT(*) FROM web_account_setup WHERE id IN (' . implode(',', $UID) . ')') === 0);
snapshot('authentication_tb', 'user_id IN (' . implode(',', $UID) . ')');
register_shutdown_function(function () use ($maxLog) { restore_all(); q('DELETE FROM log_tb WHERE id > ' . (int)$maxLog . " AND log_username LIKE 'shift-test-%'"); });

/* ================================================================ 1. migration */
if (installed()) { $e = run_sql_file($RB); t('1a start: a previous 008 is rolled back first', $e === '' && installed() === 0, $e); }
$at = rowsOf("SELECT * FROM basic_admin_menu_tb WHERE sub_menu_link = 'staff_att_time.php'");
$m0 = menu_hash();
$maxMenuId = (int)one('SELECT MAX(menu_id) FROM basic_admin_menu_tb');
$maxOrder = (int)one('SELECT MAX(main_menu_order) FROM basic_admin_menu_tb WHERE del = 1 AND category_id = ' . (int)$at[0]['category_id']);
t('1b fixture: exactly one staff_att_time.php menu row (Staff Att.)', count($at) === 1 && (int)$at[0]['menu_enable'] === 1 && (int)$at[0]['del'] === 1);

// not installed: the endpoint and the page say so, Global included
$r = $get($G, 'list');
t('1c not installed: endpoint answers not_installed (Global)', $r['ok'] === false && $r['code'] === 'not_installed', $r);
$r = $post($G, 'create', $shift());
t('1c not installed: create refused (not_installed), nothing written', $r['code'] === 'not_installed', $r);
$html = app_run('att_shift_master.php', array('session' => $G));
t('1c not installed: the page shows the "database update 008" message and no script', strpos($html, 'database update 008 has not been applied') !== false && strpos($html, 'att_shift_master.js') === false, strlen($html));
$r = $get($L('right'), 'list');
t('1c no menu row yet: a Limit account is refused (strict)', $r['code'] === 'denied', $r);

$e = run_sql_file($MIG);
t('1d 008 runs without error', $e === '', $e);
$tabs = rowsOf("SELECT TABLE_NAME, ENGINE, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('att_shift_master', 'att_shift_scope') ORDER BY 1");
t('1d both tables exist, InnoDB, utf8mb4_general_ci', count($tabs) === 2 && $tabs[0]['ENGINE'] === 'InnoDB' && $tabs[1]['ENGINE'] === 'InnoDB' && $tabs[0]['TABLE_COLLATION'] === 'utf8mb4_general_ci' && $tabs[1]['TABLE_COLLATION'] === 'utf8mb4_general_ci', $tabs);
$idx = array(); foreach (rowsOf("SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) c FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('att_shift_master', 'att_shift_scope') GROUP BY 1, 2, 3") as $x) $idx[$x['TABLE_NAME'] . '.' . $x['INDEX_NAME']] = ($x['NON_UNIQUE'] ? '' : 'U:') . $x['c'];
t('1d indexes: unique code, active, times; unique scope, scope value',
    ($idx['att_shift_master.uq_shift_code'] ?? '') === 'U:shift_code' && ($idx['att_shift_master.ix_shift_active'] ?? '') === 'is_active' && ($idx['att_shift_master.ix_shift_times'] ?? '') === 'start_time,end_time,break_minutes'
    && ($idx['att_shift_scope.uq_scope'] ?? '') === 'U:shift_id,scope_type,scope_value' && ($idx['att_shift_scope.ix_scope_value'] ?? '') === 'scope_type,scope_value', $idx);
$fk = rowsOf("SELECT r.CONSTRAINT_NAME, r.REFERENCED_TABLE_NAME, r.DELETE_RULE, k.COLUMN_NAME FROM information_schema.REFERENTIAL_CONSTRAINTS r JOIN information_schema.KEY_COLUMN_USAGE k ON k.CONSTRAINT_SCHEMA = r.CONSTRAINT_SCHEMA AND k.CONSTRAINT_NAME = r.CONSTRAINT_NAME WHERE r.CONSTRAINT_SCHEMA = DATABASE() AND r.TABLE_NAME = 'att_shift_scope'");
t('1d foreign key att_shift_scope.shift_id -> att_shift_master (RESTRICT)', count($fk) === 1 && $fk[0]['REFERENCED_TABLE_NAME'] === 'att_shift_master' && $fk[0]['DELETE_RULE'] === 'RESTRICT' && $fk[0]['COLUMN_NAME'] === 'shift_id', $fk);
$mr = menu_row();
t('1e one menu row: Shift Scheduling > Shift Master in the Staff Att. category, enabled, after the existing main menus, new group number, migration-008',
    count($mr) === 1 && (int)$mr[0]['category_id'] === (int)$at[0]['category_id'] && $mr[0]['main_menu_name'] === 'Shift Scheduling' && $mr[0]['sub_menu_name'] === 'Shift Master'
    && (int)$mr[0]['menu_enable'] === 1 && (int)$mr[0]['del'] === 1 && (int)$mr[0]['main_menu_order'] === $maxOrder + 1 && (int)$mr[0]['menu_id'] === $maxMenuId + 1
    && $mr[0]['created_by'] === 'migration-008' && $mr[0]['menu_icon'] === $at[0]['menu_icon'], $mr);
$MENU = (int)($mr[0]['id'] ?? 0);
t('1e no rights granted and no shift rows created', (int)one("SELECT COUNT(*) FROM authentication_tb WHERE menu_id = $MENU") === 0 && nshifts() === 0 && (int)one('SELECT COUNT(*) FROM att_shift_scope') === 0);
t('1e every other menu row unchanged (staff_att_time.php row included)', menu_hash() === $m0 && json_encode(rowsOf("SELECT * FROM basic_admin_menu_tb WHERE sub_menu_link = 'staff_att_time.php'")) === json_encode($at));
$e = run_sql_file($MIG);
t('1f re-running 008 adds nothing (still one menu row, tables unchanged)', $e === '' && count(menu_row()) === 1 && (int)menu_row()[0]['id'] === $MENU && installed() === 2, $e);
$e = run_sql_file($RB);
t('1g rollback removes the two tables and the menu row; every other menu row unchanged', $e === '' && installed() === 0 && count(menu_row()) === 0 && menu_hash() === $m0, $e);
$e = run_sql_file($RB);
t('1g rollback is safe to re-run', $e === '' && installed() === 0, $e);
$e = run_sql_file($MIG);
$mr = menu_row(); $MENU = (int)($mr[0]['id'] ?? 0);
t('1h 008 applied again for the functional tests', $e === '' && installed() === 2 && $MENU > 0, $e);

/* ================================================================ 2. permissions */
$grant = function ($uid, $auth) use ($MENU) { q("INSERT INTO authentication_tb (user_id, department, menu_id, authentication, created_dt, created_ip, created_by, updated_ip, updated_by, del) VALUES ($uid, 0, $MENU, $auth, NOW(), '', 'shift-test', '', '', 1)"); };
$grant($UID['right'], 1);
$grant($UID['zero'], 0);

$r = api(array(), 'GET', array('action' => 'list'));
t('2a no session: refused (login), nothing else runs', $r['code'] === 'login' && $r['ok'] === false, $r);
$r = api($STAFF, 'POST', array('action' => 'create', 'csrf_token' => $TOKEN) + $shift());
t('2a staff-portal session only: refused (login), nothing written', $r['code'] === 'login' && nshifts() === 0, $r);
$lg = last_log_id();
foreach (array('none' => 'without a right', 'zero' => 'with the right switched off') as $k => $label) {
    $r1 = $get($L($k), 'list');
    $r2 = $post($L($k), 'create', $shift());
    t("2b Limit account $label: read and write refused (denied), nothing written", $r1['code'] === 'denied' && $r2['code'] === 'denied' && nshifts() === 0, array($r1, $r2));
    $page = app_run('att_shift_master.php', array('session' => $L($k)));
    t("2b Limit account $label: the page is refused before any output (redirect)", $page === '', strlen($page));
}
$den = array_filter(logs_since($lg), function ($x) { return $x['log_status'] === 'Denied'; });
t('2b every refusal is logged (Denied, att_shift_master.php)', count($den) === 6 && count(array_filter($den, function ($x) { return $x['log_page'] === 'att_shift_master.php'; })) === 6, count($den));
$r = $get($L('right'), 'list');
t('2c Limit account with the right: allowed', $r['ok'] === true && $r['data']['shifts'] === array(), $r);
$page = app_run('att_shift_master.php', array('session' => $L('right')));
t('2c Limit account with the right: the page opens', strpos($page, '<title>Shift Master</title>') !== false && strpos($page, 'name="csrf_token"') !== false && strpos($page, 'assets/js/att_shift_master.js') !== false, strlen($page));
q("UPDATE basic_admin_menu_tb SET menu_enable = 0 WHERE id = $MENU");
$r1 = $get($L('right'), 'list'); $r2 = $get($G, 'list');
q("UPDATE basic_admin_menu_tb SET menu_enable = 1 WHERE id = $MENU");
t('2d menu row disabled: Limit refused even with the right (strict), Global still allowed', $r1['code'] === 'denied' && $r2['ok'] === true, array($r1, $r2));
$page = app_run('att_shift_master.php', array('session' => $G));
t('2e Global: the page opens with the CSRF field and the script; no PHP error text', strpos($page, '<title>Shift Master</title>') !== false && strpos($page, 'name="csrf_token"') !== false && !preg_match('/(Fatal error|Warning:|Notice:|Uncaught)/', $page), strlen($page));

$lg = last_log_id();
$r = $post($G, 'create', $shift(), false);
t('2f POST without the CSRF token: refused (csrf), nothing written, logged Failed', $r['code'] === 'csrf' && nshifts() === 0 && count(array_filter(logs_since($lg), function ($x) { return $x['log_status'] === 'Failed'; })) === 1, $r);
$r = api($G, 'POST', array('action' => 'create', 'csrf_token' => 'x' . $TOKEN) + $shift());
t('2f wrong CSRF token: refused (csrf)', $r['code'] === 'csrf' && nshifts() === 0, $r);
$r = $get($G, 'create', $shift());
t('2g a write sent with GET: refused (method), nothing written', $r['code'] === 'method' && nshifts() === 0, $r);
$r = $post($G, 'list');
t('2g a read sent with POST: refused (method)', $r['code'] === 'method', $r);
$r = $get($G, 'drop');
t('2g unknown action: refused (invalid)', $r['code'] === 'invalid', $r);

/* ================================================================ 3. create */
$D = array_map('intval', array_column(rowsOf('SELECT id FROM staff_dept_master WHERE del = 1 ORDER BY id LIMIT 3'), 'id'));
$DX = (int)one('SELECT id FROM staff_dept_master WHERE del <> 1 ORDER BY id LIMIT 1');
$C = array_map('intval', array_column(rowsOf("SELECT id FROM edu_setup_tb WHERE del = 1 AND category = 'Category' ORDER BY id LIMIT 2"), 'id'));
$CX = (int)one("SELECT id FROM edu_setup_tb WHERE del = 1 AND category <> 'Category' ORDER BY id LIMIT 1");
$CD = (int)one("SELECT id FROM edu_setup_tb WHERE del <> 1 AND category = 'Category' ORDER BY id LIMIT 1");
t('3 fixture: live / inactive departments and categories found', count($D) === 3 && $DX > 0 && count($C) === 2 && $CX > 0 && $CD > 0);

$lg = last_log_id();
$r = $post($G, 'create', array('shift_code' => ' gen-01 ', 'shift_name' => '  General   shift A ', 'shift_type' => 'general', 'start_time' => '08:30', 'end_time' => '15:30', 'break_minutes' => '30', 'display_color' => '#4a90d9'));
$row = shift_row('GEN-01');
t('3a create: saved with the code in upper case, the name trimmed, the type normalised', $r['ok'] === true && $row && $row['shift_name'] === 'General shift A' && $row['shift_type'] === 'GENERAL', array($r, $row));
t('3a create: times, break, working minutes, colour, active, version 1, author', $row && $row['start_time'] === '08:30:00' && $row['end_time'] === '15:30:00' && (int)$row['break_minutes'] === 30 && (int)$row['work_minutes'] === 390
    && (int)$row['crosses_midnight'] === 0 && $row['display_color'] === '#4A90D9' && (int)$row['is_active'] === 1 && (int)$row['row_version'] === 1 && $row['created_by'] === 'shift-test-global' && $row['created_ip'] === '127.0.0.1', $row);
t('3a create: the answer carries the saved shift', ($r['data']['shift']['id'] ?? 0) == $row['id'] && $r['data']['shift']['span_minutes'] === 420 && $r['data']['shift']['dept_ids'] === array(), $r);
$GEN = (int)$row['id'];
$a = logs_since($lg);
$d = json_decode($a[0]['log_description'] ?? '', true);
t('3b audit: one "Create / Successful" line with the shift values', count($a) === 1 && $a[0]['log_operation'] === 'Create' && $a[0]['log_status'] === 'Successful' && $a[0]['log_page'] === 'att_shift_master.php'
    && ($d['id'] ?? 0) == $GEN && ($d['after']['code'] ?? '') === 'GEN-01' && ($d['after']['start'] ?? '') === '08:30' && ($d['after']['break'] ?? -1) === 30, $a);
$r = $get($G, 'get', array('id' => (string)$GEN));
t('3c get: the shift and its use count (no schedule tables yet: 0)', $r['ok'] === true && $r['data']['shift']['shift_code'] === 'GEN-01' && $r['data']['usage'] === 0, $r);
$r = $get($L('right'), 'list');
t('3c list: Limit account with the right sees the new shift', $r['ok'] === true && count($r['data']['shifts']) === 1 && $r['data']['shifts'][0]['id'] === $GEN, $r);
$r = $post($L('right'), 'create', $shift(array('shift_code' => 'LIM-01', 'start_time' => '07:00', 'end_time' => '15:00')));
t('3d Limit account with the right: may create (author recorded)', $r['ok'] === true && (shift_row('LIM-01')['created_by'] ?? '') === 'shift-test-limit-right', $r);

/* ================================================================ 4. edit */
$lg = last_log_id();
$r = $post($G, 'update', array('id' => (string)$GEN, 'row_version' => '1', 'shift_code' => 'GEN-01', 'shift_name' => 'General shift', 'shift_type' => 'GENERAL', 'start_time' => '08:00', 'end_time' => '16:00', 'break_minutes' => '45', 'display_color' => ''));
$row = shift_row('GEN-01');
t('4a edit: saved, version 2, times / break / working minutes recomputed, editor recorded', $r['ok'] === true && (int)$row['row_version'] === 2 && $row['start_time'] === '08:00:00' && $row['end_time'] === '16:00:00' && (int)$row['work_minutes'] === 435 && $row['display_color'] === '' && $row['updated_by'] === 'shift-test-global' && $row['updated_dt'] !== null, $row);
$a = logs_since($lg); $d = json_decode($a[0]['log_description'] ?? '', true);
t('4b audit: "Update / Successful" with before and after', count($a) === 1 && $a[0]['log_operation'] === 'Update' && ($d['before']['start'] ?? '') === '08:30' && ($d['after']['start'] ?? '') === '08:00' && ($d['before']['version'] ?? 0) === 1 && ($d['after']['version'] ?? 0) === 2, $a);
$lg = last_log_id();
$r = $post($G, 'update', array('id' => (string)$GEN, 'row_version' => '1') + $shift(array('shift_code' => 'GEN-01', 'shift_name' => 'Stale')));
t('4c stale version: refused (conflict), nothing changed, logged Unsuccessful', $r['code'] === 'conflict' && shift_row('GEN-01')['shift_name'] === 'General shift' && (logs_since($lg)[0]['log_status'] ?? '') === 'Unsuccessful', $r);
$r = $post($G, 'update', array('id' => '999999', 'row_version' => '1') + $shift());
t('4d unknown shift: refused (not_found)', $r['code'] === 'not_found', $r);
$r = $post($G, 'update', array('id' => 'abc', 'row_version' => '1') + $shift());
t('4d id that is not a number: refused (invalid)', $r['code'] === 'invalid', $r);
$r = $post($G, 'update', array('id' => (string)$GEN) + $shift(array('shift_code' => 'GEN-01')));
t('4d missing version: refused (invalid)', $r['code'] === 'invalid' && (int)shift_row('GEN-01')['row_version'] === 2, $r);

/* ================================================================ 5. duplicate codes */
$n = nshifts();
foreach (array('GEN-01', 'gen-01', ' Gen-01 ') as $c) {
    $r = $post($G, 'create', $shift(array('shift_code' => $c, 'start_time' => '10:00', 'end_time' => '18:00')));
    t("5a duplicate code '" . trim($c) . "': refused (duplicate_code), nothing written", $r['code'] === 'duplicate_code' && isset($r['errors']['shift_code']) && nshifts() === $n, $r);
}
$lim = shift_row('LIM-01');
$r = $post($G, 'update', array('id' => $lim['id'], 'row_version' => $lim['row_version']) + $shift(array('shift_code' => 'gen-01', 'start_time' => '07:00', 'end_time' => '15:00')));
t('5b renaming another shift to an existing code: refused (duplicate_code)', $r['code'] === 'duplicate_code' && shift_row('LIM-01') !== null, $r);
$r = $post($G, 'set_active', array('id' => $lim['id'], 'row_version' => $lim['row_version'], 'active' => '0'));
$r = $post($G, 'create', $shift(array('shift_code' => 'LIM-01', 'start_time' => '11:00', 'end_time' => '19:00')));
t('5c the code of an INACTIVE shift is still taken', $r['code'] === 'duplicate_code', $r);
// the unique key itself (two requests at the same moment): a second insert of the same code is reported as duplicate_code
q("INSERT INTO att_shift_master (shift_code, shift_name, shift_type, start_time, end_time, created_dt) VALUES ('RACE-1', 'Race', 'GENERAL', '01:00', '02:00', NOW())");
try { cis_shift_exec($db, "INSERT INTO att_shift_master (shift_code, shift_name, shift_type, start_time, end_time, created_dt) VALUES (?, 'Race 2', 'GENERAL', '03:00', '04:00', NOW())", 's', array('race-1')); $k = 'no error'; }
catch (CisShiftError $e) { $k = $e->kind; }
t('5d the database unique key refuses a concurrent duplicate (case-insensitive) and it is reported as duplicate_code', $k === 'duplicate_code', $k);
q("DELETE FROM att_shift_master WHERE shift_code = 'RACE-1'");

/* ================================================================ 6. invalid times */
$n = nshifts();
t('6a surrounding spaces are trimmed (" 09:00 " = 09:00), like codes and names', cis_shift_time(' 09:00 ') === '09:00:00' && cis_shift_time('09:00:00') === '09:00:00');
foreach (array('24:00', '9:00', '09:60', '', 'abc', '09:00:30', '09 :00', ' 09-00', '0900', '-1:00', '09:00am', '٠٩:٠٠') as $bad) {
    $r1 = $post($G, 'create', $shift(array('start_time' => $bad)));
    $r2 = $post($G, 'create', $shift(array('end_time' => $bad)));
    t("6a start / end '" . $bad . "': refused (invalid start_time / end_time)", $r1['code'] === 'invalid' && isset($r1['errors']['start_time']) && $r2['code'] === 'invalid' && isset($r2['errors']['end_time']) && nshifts() === $n, array($r1['errors'] ?? $r1, $r2['errors'] ?? $r2));
}
$r = $post($G, 'create', $shift(array('start_time' => array('09:00'))));
t('6a start sent as a list: refused (invalid)', $r['code'] === 'invalid' && isset($r['errors']['start_time']), $r);
$r = $post($G, 'create', $shift(array('start_time' => '08:00', 'end_time' => '08:00')));
t('6b start = end: refused (24-hour shifts are not supported)', $r['code'] === 'invalid' && isset($r['errors']['end_time']) && nshifts() === $n, $r);
foreach (array('shift_type' => 'DAY', 'shift_name' => '', 'display_color' => 'red') as $f => $v) {
    $r = $post($G, 'create', $shift(array($f => $v)));
    t("6c invalid $f: refused", $r['code'] === 'invalid' && isset($r['errors'][$f]), $r);
}
$r = $post($G, 'create', $shift(array('shift_name' => str_repeat('n', 101))));
t('6c name longer than 100 characters: refused', $r['code'] === 'invalid' && isset($r['errors']['shift_name']), $r);
$r = $post($G, 'create', $shift(array('shift_code' => 'ABCDEFGHIJKLMNOPQRSTU')));
t('6c code longer than 20 characters: refused', $r['code'] === 'invalid' && isset($r['errors']['shift_code']), $r);
$r = $post($G, 'create', $shift(array('shift_code' => 'EDGE-1', 'start_time' => '00:00', 'end_time' => '23:59')));
t('6d 00:00 and 23:59 are valid times (span 1439 minutes, longer-than-12-hours warning)', $r['ok'] === true && $r['data']['shift']['span_minutes'] === 1439 && count($r['warnings']) === 1, $r);

/* ================================================================ 7. cross-midnight */
$r = $post($G, 'create', $shift(array('shift_code' => 'NIGHT-1', 'shift_name' => 'Night shift', 'shift_type' => 'NIGHT', 'start_time' => '22:00', 'end_time' => '06:00', 'break_minutes' => '30')));
$row = shift_row('NIGHT-1');
t('7a Night 22:00-06:00: crosses midnight, span 480, working 450, no warning', $r['ok'] === true && (int)$row['crosses_midnight'] === 1 && (int)$row['work_minutes'] === 450 && $r['data']['shift']['span_minutes'] === 480 && $r['warnings'] === array(), array($r, $row));
$r = $post($G, 'create', $shift(array('shift_code' => 'LATE-1', 'shift_type' => 'NIGHT', 'start_time' => '23:30', 'end_time' => '00:15')));
t('7b 23:30-00:15: crosses midnight, 45 minutes', $r['ok'] === true && $r['data']['shift']['crosses_midnight'] === 1 && $r['data']['shift']['span_minutes'] === 45, $r);
$r = $post($G, 'create', $shift(array('shift_code' => 'NIGHT-2', 'shift_type' => 'NIGHT', 'start_time' => '18:00', 'end_time' => '23:00')));
t('7c a Night shift that does not cross midnight is saved with a warning', $r['ok'] === true && $r['data']['shift']['crosses_midnight'] === 0 && count($r['warnings']) === 1, $r);
$r = $post($G, 'create', $shift(array('shift_code' => 'EVE-1', 'shift_type' => 'EVENING', 'start_time' => '16:00', 'end_time' => '00:30')));
t('7d an Evening shift ending after midnight is saved with a "consider Night" warning', $r['ok'] === true && $r['data']['shift']['crosses_midnight'] === 1 && count($r['warnings']) === 1, $r);
$r1 = $post($G, 'create', $shift(array('shift_code' => 'MOR-1', 'shift_type' => 'MORNING', 'start_time' => '06:00', 'end_time' => '14:00')));
$r2 = $post($G, 'create', $shift(array('shift_code' => 'EVE-2', 'shift_type' => 'EVENING', 'start_time' => '14:00', 'end_time' => '22:00')));
t('7e Morning 06:00-14:00 and Evening 14:00-22:00: neither crosses midnight', $r1['ok'] === true && $r2['ok'] === true && $r1['data']['shift']['crosses_midnight'] === 0 && $r2['data']['shift']['crosses_midnight'] === 0, array($r1, $r2));
$m = array(array('22:00', '06:00', 480, true), array('06:00', '22:00', 960, false), array('00:00', '00:01', 1, false), array('00:01', '00:00', 1439, true), array('12:00', '12:00', 0, true), array('23:59', '00:00', 1, true));
$ok = true; foreach ($m as $x) { $s = cis_shift_time($x[0]); $e = cis_shift_time($x[1]); if (cis_shift_span($s, $e) !== $x[2] || cis_shift_crosses_midnight($s, $e) !== $x[3]) $ok = false; }
t('7f span / cross-midnight arithmetic (library)', $ok);

/* ================================================================ 8. break duration */
$n = nshifts();
foreach (array('480' => 'equal to the span', '500' => 'longer than the span', '-5' => 'negative', 'abc' => 'not a number', '1.5' => 'not whole minutes', '99999' => 'too large') as $b => $label) {
    $r = $post($G, 'create', $shift(array('start_time' => '01:00', 'end_time' => '09:00', 'break_minutes' => (string)$b)));
    t("8a break $label: refused (break_minutes)", $r['code'] === 'invalid' && isset($r['errors']['break_minutes']) && nshifts() === $n, $r);
}
$r = $post($G, 'create', $shift(array('shift_code' => 'BRK-1', 'start_time' => '10:00', 'end_time' => '10:10', 'break_minutes' => '9')));
t('8b break one minute shorter than the span: saved (working 1 minute)', $r['ok'] === true && (int)shift_row('BRK-1')['work_minutes'] === 1, $r);
$r = $post($G, 'create', $shift(array('shift_code' => 'BRK-2', 'start_time' => '10:30', 'end_time' => '18:30', 'break_minutes' => '')));
t('8c empty break = 0', $r['ok'] === true && (int)shift_row('BRK-2')['break_minutes'] === 0 && (int)shift_row('BRK-2')['work_minutes'] === 480, $r);
$r = $post($G, 'create', $shift(array('shift_code' => 'BRK-3', 'start_time' => '21:00', 'end_time' => '05:00', 'break_minutes' => '479', 'shift_type' => 'NIGHT')));
t('8d break across midnight is checked against the overnight span (479 of 480)', $r['ok'] === true && (int)shift_row('BRK-3')['work_minutes'] === 1, $r);

/* ================================================================ 9. department eligibility */
$r = $post($G, 'create', $shift(array('shift_code' => 'DEP-1', 'start_time' => '07:30', 'end_time' => '15:30', 'dept_ids' => array((string)$D[1], (string)$D[0], (string)$D[1]))));
$id = (int)(shift_row('DEP-1')['id'] ?? 0);
$sr = scope_rows($id);
sort($D);
t('9a departments saved once each (sorted), category list empty = all categories', $r['ok'] === true && $sr === array(array('scope_type' => 'DEPT', 'scope_value' => (string)min($D[0], $D[1])), array('scope_type' => 'DEPT', 'scope_value' => (string)max($D[0], $D[1])))
    && $r['data']['shift']['dept_ids'] === array(min($D[0], $D[1]), max($D[0], $D[1])) && $r['data']['shift']['category_ids'] === array(), array($r, $sr));
$n = nshifts();
foreach (array('inactive department' => array((string)$DX), 'unknown department' => array('999999'), 'zero' => array('0'), 'text' => array('x'), 'expression' => array('1 OR 1=1')) as $label => $v) {
    $r = $post($G, 'create', $shift(array('start_time' => '05:00', 'end_time' => '13:00', 'dept_ids' => $v)));
    t("9b $label: refused (dept_ids), nothing written", $r['code'] === 'invalid' && isset($r['errors']['dept_ids']) && nshifts() === $n, $r);
}
$r = $post($G, 'create', $shift(array('start_time' => '05:00', 'end_time' => '13:00', 'dept_ids' => array_map('strval', range(1, 201)))));
t('9b more than 200 departments: refused', $r['code'] === 'invalid' && isset($r['errors']['dept_ids']), $r);
$row = shift_row('DEP-1');
$r = $post($G, 'update', array('id' => $row['id'], 'row_version' => $row['row_version'], 'dept_ids' => array((string)$D[2])) + $shift(array('shift_code' => 'DEP-1', 'shift_name' => $row['shift_name'], 'start_time' => '07:30', 'end_time' => '15:30')));
t('9c editing replaces the department list', $r['ok'] === true && scope_rows($id) === array(array('scope_type' => 'DEPT', 'scope_value' => (string)$D[2])), $r);
$row = shift_row('DEP-1');
$r = $post($G, 'update', array('id' => $row['id'], 'row_version' => $row['row_version']) + $shift(array('shift_code' => 'DEP-1', 'shift_name' => $row['shift_name'], 'start_time' => '07:30', 'end_time' => '15:30')));
t('9d an empty list removes the restriction (every department)', $r['ok'] === true && scope_rows($id) === array(), $r);

/* ================================================================ 10. category eligibility */
$r = $post($G, 'create', $shift(array('shift_code' => 'CAT-1', 'start_time' => '07:45', 'end_time' => '15:45', 'category_ids' => array_map('strval', $C), 'dept_ids' => array((string)$D[0]))));
$id = (int)(shift_row('CAT-1')['id'] ?? 0);
sort($C);
t('10a staff categories and a department saved together', $r['ok'] === true && scope_rows($id) === array(array('scope_type' => 'CATEGORY', 'scope_value' => (string)$C[0]), array('scope_type' => 'CATEGORY', 'scope_value' => (string)$C[1]), array('scope_type' => 'DEPT', 'scope_value' => (string)$D[0])), array($r, scope_rows($id)));
$n = nshifts();
foreach (array('a setup row that is not a staff category' => $CX, 'a deleted staff category' => $CD, 'an unknown id' => 999999) as $label => $v) {
    $r = $post($G, 'create', $shift(array('start_time' => '05:15', 'end_time' => '13:15', 'category_ids' => array((string)$v))));
    t("10b $label: refused (category_ids), nothing written", $r['code'] === 'invalid' && isset($r['errors']['category_ids']) && nshifts() === $n, $r);
}
$r = $get($G, 'options');
t('10c options: the four shift types, live departments and staff categories only', $r['ok'] === true && array_keys($r['data']['types']) === array('GENERAL', 'MORNING', 'EVENING', 'NIGHT')
    && count($r['data']['departments']) === (int)one('SELECT COUNT(*) FROM staff_dept_master WHERE del = 1') && count($r['data']['categories']) === (int)one("SELECT COUNT(*) FROM edu_setup_tb WHERE del = 1 AND category = 'Category'")
    && !isset($r['data']['departments'][$DX]) && !isset($r['data']['categories'][$CX]), array_keys($r['data'] ?? array()));

/* ================================================================ 11. active / inactive */
$r = $post($G, 'create', $shift(array('shift_code' => 'ACT-X', 'shift_name' => 'Active test', 'start_time' => '09:15', 'end_time' => '17:15')));
$x = shift_row('ACT-X');
$n = nshifts();
$r = $post($G, 'create', $shift(array('shift_code' => 'ACT-Y', 'start_time' => '09:15', 'end_time' => '17:15')));
t('11a an equivalent active shift (same start, end, break) is refused and named', $r['code'] === 'duplicate_definition' && strpos($r['message'], 'ACT-X') !== false && nshifts() === $n, $r);
$r = $post($G, 'create', $shift(array('shift_code' => 'ACT-Y', 'start_time' => '09:15', 'end_time' => '17:15', 'break_minutes' => '15')));
t('11b same times with a different break is a different shift', $r['ok'] === true, $r);
$r = $post($G, 'create', $shift(array('shift_code' => 'ACT-N', 'shift_name' => 'ACTIVE TEST', 'start_time' => '09:20', 'end_time' => '17:20')));
t('11c the name of an active shift is refused (case-insensitive)', $r['code'] === 'duplicate_name', $r);
$lg = last_log_id();
$r = $post($G, 'set_active', array('id' => $x['id'], 'row_version' => $x['row_version'], 'active' => '0'));
$x2 = shift_row('ACT-X');
$a = logs_since($lg);
t('11d deactivate: inactive, version +1, logged "Deactivate / Successful"', $r['ok'] === true && (int)$x2['is_active'] === 0 && (int)$x2['row_version'] === (int)$x['row_version'] + 1 && count($a) === 1 && $a[0]['log_operation'] === 'Deactivate', array($r, $a));
$r = $post($G, 'create', $shift(array('shift_code' => 'ACT-Z', 'shift_name' => 'Active test', 'start_time' => '09:15', 'end_time' => '17:15')));
t('11e an inactive shift blocks neither its definition nor its name', $r['ok'] === true, $r);
$lg = last_log_id();
$r = $post($G, 'set_active', array('id' => $x2['id'], 'row_version' => $x2['row_version'], 'active' => '1'));
t('11f re-activating while an equivalent shift is active: refused, stays inactive, logged Unsuccessful', $r['code'] === 'duplicate_definition' && (int)shift_row('ACT-X')['is_active'] === 0 && (logs_since($lg)[0]['log_status'] ?? '') === 'Unsuccessful', $r);
$z = shift_row('ACT-Z');
$post($G, 'set_active', array('id' => $z['id'], 'row_version' => $z['row_version'], 'active' => '0'));
$x2 = shift_row('ACT-X');
$r = $post($G, 'set_active', array('id' => $x2['id'], 'row_version' => $x2['row_version'], 'active' => '1'));
t('11g after the other one is deactivated it can be re-activated', $r['ok'] === true && (int)shift_row('ACT-X')['is_active'] === 1, $r);
$x3 = shift_row('ACT-X');
$lg = last_log_id();
$r = $post($G, 'set_active', array('id' => $x3['id'], 'row_version' => $x3['row_version'], 'active' => '1'));
t('11h activating an active shift changes nothing (no version change, no audit line)', $r['ok'] === true && $r['data']['changed'] === false && (int)shift_row('ACT-X')['row_version'] === (int)$x3['row_version'] && logs_since($lg) === array(), $r);
foreach (array('yes', '2', '') as $v) {
    $r = $post($G, 'set_active', array('id' => $x3['id'], 'row_version' => $x3['row_version'], 'active' => $v));
    t("11i active='$v': refused (invalid)", $r['code'] === 'invalid' && (int)shift_row('ACT-X')['row_version'] === (int)$x3['row_version'], $r);
}
$r = $post($G, 'set_active', array('id' => $x3['id'], 'row_version' => (string)((int)$x3['row_version'] - 1), 'active' => '0'));
t('11j stale version on activate / deactivate: refused (conflict)', $r['code'] === 'conflict' && (int)shift_row('ACT-X')['is_active'] === 1, $r);
$z = shift_row('ACT-Z');
$r = $post($G, 'update', array('id' => $z['id'], 'row_version' => $z['row_version']) + $shift(array('shift_code' => 'ACT-Z', 'shift_name' => 'Inactive edit', 'start_time' => '09:15', 'end_time' => '17:15')));
t('11k an INACTIVE shift may be edited to the times of an active one (activation is checked later)', $r['ok'] === true && (int)shift_row('ACT-Z')['is_active'] === 0, $r);
foreach (array('active' => 1, 'inactive' => 0) as $st => $v) {
    $r = $get($G, 'list', array('status' => $st));
    t("11l list filter '$st' matches the table", $r['ok'] === true && count($r['data']['shifts']) === (int)one("SELECT COUNT(*) FROM att_shift_master WHERE is_active = $v") && count(array_filter($r['data']['shifts'], function ($s) use ($v) { return $s['is_active'] !== $v; })) === 0, count($r['data']['shifts'] ?? array()));
}

/* ================================================================ 12. SQL injection */
$n = nshifts();
$tab0 = (int)one("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()");
$inj = array(
    'shift_code quote'     => array('shift_code' => "X' OR '1'='1"),
    'shift_code stacked'   => array('shift_code' => 'A;DROP TABLE att_shift_master'),
    'shift_type quote'     => array('shift_type' => "GENERAL' OR '1'='1"),
    'start_time union'     => array('start_time' => "09:00' UNION SELECT a_password FROM web_account_setup -- "),
    'break expression'     => array('break_minutes' => '0 OR 1=1'),
    'colour quote'         => array('display_color' => "#FFFFFF'--"),
    'dept stacked'         => array('dept_ids' => array('1); DROP TABLE att_shift_scope; --')),
    'category union'       => array('category_ids' => array('253 UNION SELECT 1')),
);
foreach ($inj as $label => $over) {
    $r = $post($G, 'create', $shift($over));
    t("12a $label: refused (invalid), nothing written", $r['code'] === 'invalid' && nshifts() === $n, $r);
}
$evil = "x'); DROP TABLE att_shift_master; -- \"<script>alert(1)</script>";
$r = $post($G, 'create', $shift(array('shift_code' => 'INJ-1', 'shift_name' => $evil, 'start_time' => '02:00', 'end_time' => '10:00')));
t('12b a name with SQL and HTML characters is stored literally (no effect, both tables still there)', $r['ok'] === true && shift_row('INJ-1')['shift_name'] === $evil && installed() === 2 && nshifts() === $n + 1, $r);
$inj2 = array(
    array('update', array('id' => '1 OR 1=1', 'row_version' => '1')), array('update', array('id' => (string)$GEN, 'row_version' => '1;--')),
    array('set_active', array('id' => "1' OR '1'='1", 'row_version' => '1', 'active' => '0')),
);
foreach ($inj2 as $i => $x) {
    $r = $post($G, $x[0], $x[1] + $shift(array('shift_code' => 'GEN-01')));
    t("12c {$x[0]} with an injected id / version ($i): refused (invalid)", $r['code'] === 'invalid', $r);
}
$r = $get($G, 'get', array('id' => '1 UNION SELECT 1,2,3'));
t('12d get with an injected id: refused (invalid)', $r['code'] === 'invalid', $r);
$r = $get($G, 'suggest', array('ref_date' => "2026-10-28' OR '1'='1"));
t('12d suggest with an injected date: refused (invalid)', $r['code'] === 'invalid', $r);
$r = $get($G, 'list', array('status' => "all' OR '1'='1"));
t('12d list with an injected status: treated as "all"', $r['ok'] === true && count($r['data']['shifts']) === nshifts(), $r['code'] ?? '');
$r = $get($G, "list' OR '1'='1");
t('12d injected action: refused (invalid)', $r['code'] === 'invalid', $r);
t('12e no table was created or dropped by any payload', (int)one("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()") === $tab0 && installed() === 2);
$src = file_get_contents("$root/att_shift_lib.php") . file_get_contents("$root/att_shift_master_more.php") . file_get_contents("$root/att_shift_master.php");
t('12f static: the new code has no mysqli_query() and builds no SQL from request values', strpos($src, 'mysqli_query(') === false && !preg_match('/(SELECT|INSERT|UPDATE|DELETE)[^;]*\$_(GET|POST|REQUEST)/s', $src));
$js = file_get_contents("$root/assets/js/att_shift_master.js");
t('12g static: the page script writes values with textContent only (no innerHTML / insertAdjacentHTML / document.write)', !preg_match('/innerHTML|outerHTML|insertAdjacentHTML|document\.write/', $js));

/* ================================================================ 13. suggestions (read only) */
$REF = '2026-10-28';
$n = nshifts();
$sc = (int)one('SELECT COUNT(*) FROM att_shift_scope');
$r = $get($G, 'suggest', array('ref_date' => $REF));
// independent count: active employees (del=1, not relieved by REF) with a live row covering REF, per time pair
$exp = array();
foreach (rowsOf("SELECT staff_id, from_time, to_time FROM staff_att_time WHERE del = 1 AND from_date <= '$REF' AND to_date >= '$REF'") as $x) {
    if (!ctype_digit((string)$x['staff_id'])) continue;
    $exp[substr($x['from_time'], 0, 5) . '|' . substr($x['to_time'], 0, 5)][(int)$x['staff_id']] = 1;
}
$active = array(); foreach (rowsOf("SELECT id FROM staff_profile_tb WHERE del = 1 AND (releaving_date = '0000-00-00' OR releaving_date IS NULL OR releaving_date > '$REF')") as $x) $active[(int)$x['id']] = 1;
$want = array(); foreach ($exp as $k => $ids) { $c = count(array_intersect_key($ids, $active)); if ($c) $want[$k] = $c; }
$got = array(); foreach ($r['data']['suggestions'] ?? array() as $s) $got[$s['start_time'] . '|' . $s['end_time']] = $s['staff'];
ksort($want); ksort($got);
t('13a suggestions = the time pairs of ACTIVE employees covering the date, with their employee counts', $r['ok'] === true && $got === $want && count($got) > 5, array('got' => count($got), 'want' => count($want)));
$all = array(); foreach ($exp as $k => $ids) if (count($ids)) $all[$k] = 1;
t('13b rows of inactive or deleted profiles are not counted (fixture has such rows)', array_sum(array_map('count', $exp)) > array_sum($want), array(array_sum(array_map('count', $exp)), array_sum($want)));
t('13c nothing is created by suggestions', nshifts() === $n && (int)one('SELECT COUNT(*) FROM att_shift_scope') === $sc);
$top = $r['data']['suggestions'][0] ?? null;
t('13d the most common pair comes first, with a proposed type and validity', $top && $top['staff'] === max($want) && $top['valid'] === 1 && in_array($top['suggested_type'], array('GENERAL', 'MORNING', 'EVENING', 'NIGHT'), true), $top);
$r = $post($G, 'create', $shift(array('shift_code' => 'SUG-1', 'start_time' => $top['start_time'], 'end_time' => $top['end_time'], 'source_note' => 'suggested from current working times')));
$r2 = $get($G, 'suggest', array('ref_date' => $REF));
$hit = null; foreach ($r2['data']['suggestions'] as $s) if ($s['start_time'] === $top['start_time'] && $s['end_time'] === $top['end_time']) $hit = $s;
t('13e once an administrator creates it, the pair shows "already a shift"; the note is kept', $r['ok'] === true && $hit && $hit['exists_as'] === array('SUG-1') && shift_row('SUG-1')['source_note'] === 'suggested from current working times', array($r['code'] ?? '', $hit));
foreach (array('2026-02-30', '28-10-2026', '2026-1-1') as $bad) {
    $r = $get($G, 'suggest', array('ref_date' => $bad));
    t("13f invalid reference date '$bad': refused", $r['code'] === 'invalid', $r);
}
$r = $get($L('none'), 'suggest', array('ref_date' => $REF));
t('13g suggestions need the Shift Master right', $r['code'] === 'denied', $r);

/* ================================================================ 14. audit */
$all = logs_since($maxLog);
$writes = array_filter($all, function ($x) { return in_array($x['log_operation'], array('Create', 'Update', 'Activate', 'Deactivate'), true); });
$okjson = true; $keysok = true;
$allowed = array('id', 'after', 'before', 'code', 'fields', 'reason', 'method', 'action');
foreach ($all as $x) {
    if ($x['log_operation'] === 'View') continue;
    $d = json_decode($x['log_description'], true);
    if (!is_array($d)) { $okjson = false; continue; }
    if (array_diff(array_keys($d), $allowed)) $keysok = false;
}
t('14a every audit line is JSON with shift values / request facts only', $okjson && $keysok, count($all));
t('14b every audit line is on att_shift_master.php with the acting account', count(array_filter($all, function ($x) { return $x['log_page'] !== 'att_shift_master.php' || strpos($x['log_username'], 'shift-test-') !== 0; })) === 0);
$st = array(); foreach ($all as $x) $st[$x['log_status']] = ($st[$x['log_status']] ?? 0) + 1;
t('14c successful, unsuccessful, failed (CSRF) and denied requests are all logged', ($st['Successful'] ?? 0) > 20 && ($st['Unsuccessful'] ?? 0) > 20 && ($st['Failed'] ?? 0) >= 2 && ($st['Denied'] ?? 0) >= 6, $st);
$succ = count(array_filter($writes, function ($x) { return $x['log_status'] === 'Successful' && $x['log_operation'] === 'Create'; }));
t('14d one "Create / Successful" line per created shift', $succ === nshifts(), array($succ, nshifts()));
t('14e no audit line outside this page and the test accounts was written', (int)one('SELECT COUNT(*) FROM log_tb WHERE id > ' . (int)$maxLog . " AND log_username NOT LIKE 'shift-test-%'") === 0);

/* ================================================================ 15. protection and end state */
t('15a existing tables unchanged (checksums of 27 tables: staff, timing, rosters, calendar, policies, payroll, leave, period lock, accounts, menus categories, rights, punches)', checksums($PROTECT) === $sum0 || array_keys(array_diff_assoc(checksums($PROTECT), $sum0)) === array('authentication_tb'), array_keys(array_diff_assoc(checksums($PROTECT), $sum0)));
t('15b leave request 2692, roster 1219 and policy 27 rows unchanged', $keep() === $keep0);
$n = nshifts();
$e = run_sql_file($RB);
t('15c rollback with shift data present: tables and menu row removed, other menu rows unchanged', $e === '' && installed() === 0 && count(menu_row()) === 0 && menu_hash() === $m0 && $n > 10, $e);
$e = run_sql_file($MIG);
t('15d 008 applied again: empty tables, one menu row, no rights', $e === '' && installed() === 2 && nshifts() === 0 && count(menu_row()) === 1 && (int)one('SELECT COUNT(*) FROM authentication_tb WHERE menu_id = ' . (int)menu_row()[0]['id']) === 0, $e);
restore_all();
q('DELETE FROM log_tb WHERE id > ' . (int)$maxLog . " AND log_username LIKE 'shift-test-%'");
t('15e test rights and log lines removed: all 27 tables back to their checksums (rights included), no log line left, request rows unchanged', checksums($PROTECT) === $sum0 && (int)one('SELECT COUNT(*) FROM log_tb WHERE id > ' . (int)$maxLog) === 0 && $keep() === $keep0, array_keys(array_diff_assoc(checksums($PROTECT), $sum0)));

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
