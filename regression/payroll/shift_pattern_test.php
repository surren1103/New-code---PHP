<?PHP
/*
 * Regression test: Rotation Patterns (Monthly Staff Shift Scheduling part 2b - database updates 009 AND 009b must be APPLIED, the 009 and
 * Shift Master tables empty). DISPOSABLE database only (name must end in _test).      php regression/payroll/shift_pattern_test.php
 *
 * Exercises att_shift_pattern_more.php / att_shift_pattern.php (and the Shift Master and Shift Groups endpoints for the shifts and groups it
 * needs) through _app_child.php with Global, Limit and portal sessions:
 *  1 permissions (strict right of att_shift_pattern.php, separate from the Shift Groups right, disabled menu row, CSRF, methods)
 *  2 create / validation / duplicates   3 cycle and day validation   4 group / shift eligibility (and the Shift Groups / Shift Master locks)
 *  5 weekly offs, day numbering, preview   6 edit / version conflicts   7 activate / deactivate (fixture configuration rows)
 *  8 referenced patterns (delete, group change, shorter cycle, usage)   9 lists and history   10 concurrency at database level
 *  11 SQL injection and static checks   12 audit (att_shift_audit_log + log_tb)   13 protection of existing data and end state
 * Staff configurations have no user interface in this part: the rows those cases need are inserted directly and removed again.
 * Ends with every row it created removed: the 009 tables empty, the Shift Master tables empty, test rights and log lines removed.
 * Prints no personal data.
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
require_once $root . '/att_shift_pattern_lib.php';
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
if (!$installed || !$empty0) { echo "\n$pass passed, $fail failed (fixture missing: apply 009 and 009b to an empty Shift Master first)\n"; exit(1); }
$GM = (int)one("SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_group.php' AND del = 1 ORDER BY id LIMIT 1");
$PM = (int)one("SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_pattern.php' AND del = 1 ORDER BY id LIMIT 1");
t('0 fixture: the Rotation Patterns menu row (009b) exists, enabled, under Shift Scheduling, no rights', $PM > 0 && (int)one("SELECT menu_enable FROM basic_admin_menu_tb WHERE id = $PM") === 1
    && one("SELECT main_menu_name FROM basic_admin_menu_tb WHERE id = $PM") === 'Shift Scheduling' && one("SELECT created_by FROM basic_admin_menu_tb WHERE id = $PM") === 'migration-009b'
    && (int)one("SELECT COUNT(*) FROM authentication_tb WHERE menu_id = $PM") === 0);
t('0 fixture: the Shift Groups menu row exists, no rights', $GM > 0 && (int)one("SELECT COUNT(*) FROM authentication_tb WHERE menu_id = $GM") === 0);

$TOKEN = bin2hex(random_bytes(32));
$G = array('empusername_login' => 'shift-test-global', 'empuserauth_login' => 'Global', 'empuserid_login' => '0', 'cis_plock_csrf' => $TOKEN);
$UID = array('right' => 99001, 'none' => 99002, 'zero' => 99003, 'grp' => 99004);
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
$post = function ($sess, $action, array $p = array(), $csrf = true) use ($TOKEN) { $p['action'] = $action; if ($csrf) $p['csrf_token'] = $TOKEN; return apiAt('att_shift_pattern_more.php', $sess, 'POST', $p); };
$get = function ($sess, $action, array $p = array()) { $p['action'] = $action; return apiAt('att_shift_pattern_more.php', $sess, 'GET', $p); };
$shiftPost = function ($action, array $p) use ($G, $TOKEN) { $p['action'] = $action; $p['csrf_token'] = $TOKEN; return apiAt('att_shift_master_more.php', $G, 'POST', $p); };
$groupPost = function ($action, array $p) use ($G, $TOKEN) { $p['action'] = $action; $p['csrf_token'] = $TOKEN; return apiAt('att_shift_group_more.php', $G, 'POST', $p); };
function pat($code) { $r = rowsOf("SELECT * FROM att_shift_pattern WHERE pattern_code = '" . esc($code) . "'"); return $r ? $r[0] : null; }
function grp($code) { $r = rowsOf("SELECT * FROM att_shift_group WHERE group_code = '" . esc($code) . "'"); return $r ? $r[0] : null; }
function shift($code) { $r = rowsOf("SELECT * FROM att_shift_master WHERE shift_code = '" . esc($code) . "'"); return $r ? $r[0] : null; }
/* the stored days of a pattern as 'W' / shift id strings, and their group ids */
function pdays($pid) { return array_map(function ($r) { return $r['day_kind'] === 'WEEKLY_OFF' ? 'W' : (string)$r['shift_id']; }, rowsOf('SELECT day_kind, shift_id FROM att_shift_pattern_day WHERE pattern_id = ' . (int)$pid . ' ORDER BY day_no')); }
function pgroups($pid) { return array_values(array_unique(array_map('intval', array_column(rowsOf('SELECT group_id FROM att_shift_pattern_day WHERE pattern_id = ' . (int)$pid), 'group_id')))); }
$maxLog = (int)one('SELECT COALESCE(MAX(id), 0) FROM log_tb');
function logs_since($id) { return rowsOf('SELECT id, log_page, log_operation, log_status, log_description, log_username FROM log_tb WHERE id > ' . (int)$id . " AND log_username LIKE 'shift-test-%' ORDER BY id"); }
function plogs_since($id) { return array_values(array_filter(logs_since($id), function ($x) { return $x['log_page'] === 'att_shift_pattern.php'; })); }
function last_log() { return (int)one('SELECT COALESCE(MAX(id), 0) FROM log_tb'); }
function audit_since($id) { return rowsOf('SELECT * FROM att_shift_audit_log WHERE id > ' . (int)$id . " AND entity = 'PATTERN' ORDER BY id"); }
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
$FROZEN = array('staff_att_time.php', 'staff_att_time.js', 'staff_attendance.php', 'staff_profile_add.php', 'staff_profile_edit.php', 'staff_profile_edit_more.php',
    'att_shift_lib.php', 'att_shift_master.php', 'att_shift_master_more.php', 'assets/js/att_shift_master.js', 'assets/css/att_shift.css', 'regression/payroll/shift_master_test.php',
    'att_shift_group_lib.php', 'att_shift_group_more.php', 'att_shift_group.php', 'assets/js/att_shift_group.js', 'assets/css/att_shift_group.css', 'regression/payroll/shift_group_test.php',
    'database_updates/008_shift_scheduling.sql', 'database_updates/008_shift_scheduling_rollback.sql', 'database_updates/009_shift_groups.sql', 'database_updates/009_shift_groups_rollback.sql');
t('0 fixture: attendance / profile / staff_att_time files, migrations 008 + 009 and the Phase 3 + 4A files are unchanged (git)', $gitClean($FROZEN));

snapshot('authentication_tb', 'user_id IN (' . implode(',', $UID) . ')');
$audit0 = last_audit();
$cleanup = function () use ($maxLog, $audit0) {
    q('DELETE FROM att_staff_schedule_cfg'); q('DELETE FROM att_shift_pattern_day'); q('DELETE FROM att_shift_pattern'); q('DELETE FROM att_shift_group_shift'); q('DELETE FROM att_shift_group');
    q('DELETE FROM att_shift_audit_log WHERE id > ' . (int)$audit0);
    q("DELETE FROM att_shift_scope WHERE shift_id IN (SELECT id FROM att_shift_master WHERE shift_code LIKE 'PT-%')"); q("DELETE FROM att_shift_master WHERE shift_code LIKE 'PT-%'");
    q('DELETE FROM log_tb WHERE id > ' . (int)$maxLog . " AND log_username LIKE 'shift-test-%'");
};
register_shutdown_function(function () use ($cleanup) { $cleanup(); restore_all(); });
$grant = function ($uid, $menu, $auth) { q("INSERT INTO authentication_tb (user_id, department, menu_id, authentication, created_dt, created_ip, created_by, updated_ip, updated_by, del) VALUES ($uid, 0, $menu, $auth, NOW(), '', 'shift-test', '', '', 1)"); };
$grant($UID['right'], $PM, 1);
$grant($UID['zero'], $PM, 0);
$grant($UID['grp'], $GM, 1);

// shifts (Shift Master endpoint) and groups (Shift Groups endpoint)
$D = array_map('intval', array_column(rowsOf('SELECT id FROM staff_dept_master WHERE del = 1 ORDER BY id LIMIT 2'), 'id'));
$mk = function ($code, $type, $s, $e, $depts = array()) use ($shiftPost) {
    $r = $shiftPost('create', array('shift_code' => $code, 'shift_name' => 'Test ' . $code, 'shift_type' => $type, 'start_time' => $s, 'end_time' => $e, 'break_minutes' => '0', 'dept_ids' => array_map('strval', $depts), 'category_ids' => array()));
    return (int)($r['data']['shift']['id'] ?? 0);
};
$SG = $mk('PT-GEN', 'GENERAL', '08:00', '16:00');
$SM = $mk('PT-MOR', 'MORNING', '06:00', '14:00');
$SE = $mk('PT-EVE', 'EVENING', '14:00', '22:00');
$SN = $mk('PT-NGT', 'NIGHT', '22:00', '06:00');
$SO = $mk('PT-OFF', 'GENERAL', '09:30', '17:30');
$SX = $mk('PT-OUT', 'GENERAL', '10:00', '18:00');
$mkg = function ($code, $name, $shifts) use ($groupPost) {
    $groupPost('create', array('group_code' => $code, 'group_name' => $name));
    $g = grp($code);
    if ($shifts) $groupPost('add_shifts', array('id' => $g['id'], 'row_version' => $g['row_version'], 'shift_ids' => array_map('strval', $shifts)));
    return grp($code);
};
$GA = $mkg('PG-A', 'Ward rotation', array($SG, $SM, $SE, $SN, $SO));
$GB = $mkg('PG-B', 'General only', array($SG));
$GI = $mkg('PG-I', 'Inactive group', array($SG));
$groupPost('set_active', array('id' => $GI['id'], 'row_version' => $GI['row_version'], 'active' => '0'));
$s = shift('PT-OFF'); $shiftPost('set_active', array('id' => (string)$SO, 'row_version' => $s['row_version'], 'active' => '0'));
t('0 fixture: six shifts (PT-OFF inactive; PT-OUT in no group), groups PG-A (5 shifts), PG-B (1), PG-I (inactive) created through their endpoints',
    $SG && $SM && $SE && $SN && $SO && $SX && (int)shift('PT-OFF')['is_active'] === 0 && (int)one("SELECT COUNT(*) FROM att_shift_group_shift WHERE group_id = {$GA['id']}") === 5
    && (int)one("SELECT COUNT(*) FROM att_shift_group_shift WHERE group_id = {$GB['id']}") === 1 && (int)grp('PG-I')['is_active'] === 0);
$A = (string)$GA['id']; $B = (string)$GB['id']; $I = (string)$GI['id'];
$wk = function ($x) { return array($x, $x, $x, $x, $x, 'W', 'W'); };      // Mon-Fri shift, Sat + Sun weekly off
$create = function ($code, $name, $gid, $cycle, array $days) use ($post, $G) { return $post($G, 'create', array('pattern_code' => $code, 'pattern_name' => $name, 'group_id' => $gid, 'cycle_days' => (string)$cycle, 'days' => $days)); };

/* ================================================================ 1. permissions */
$r = apiAt('att_shift_pattern_more.php', array(), 'GET', array('action' => 'list'));
t('1a no session: refused (login)', $r['code'] === 'login', $r);
$r = apiAt('att_shift_pattern_more.php', $STAFF, 'POST', array('action' => 'create', 'csrf_token' => $TOKEN, 'pattern_code' => 'X'));
t('1a staff-portal session only: refused (login), nothing written', $r['code'] === 'login' && nrows('att_shift_pattern') === 0, $r);
$lg = last_log();
foreach (array('none' => 'without a right', 'zero' => 'with the right switched off', 'grp' => 'with only the Shift Groups right') as $k => $label) {
    $r1 = $get($L($k), 'list');
    $r2 = $post($L($k), 'create', array('pattern_code' => 'PX', 'pattern_name' => 'PX', 'group_id' => $A, 'cycle_days' => '7', 'days' => $wk((string)$SG)));
    t("1b Limit account $label: read and write refused (denied), nothing written", $r1['code'] === 'denied' && $r2['code'] === 'denied' && nrows('att_shift_pattern') === 0, array($r1, $r2));
    t("1b Limit account $label: the page is refused before any output (redirect)", app_run('att_shift_pattern.php', array('session' => $L($k))) === '');
}
t('1b every refusal is logged (Denied, att_shift_pattern.php)', count(array_filter(plogs_since($lg), function ($x) { return $x['log_status'] === 'Denied'; })) === 9);
$r = $get($L('grp'), 'list');
$r2 = apiAt('att_shift_group_more.php', $L('grp'), 'GET', array('action' => 'list'));
t('1c the Shift Groups right alone opens the Shift Groups but not the patterns (separate right)', $r['code'] === 'denied' && $r2['ok'] === true, array($r['code'], $r2['ok']));
$r = $get($L('right'), 'list');
t('1d Limit account with the Rotation Patterns right: allowed (no Shift Groups or Shift Master right needed)', $r['ok'] === true && $r['data']['patterns'] === array(), $r);
$r = $get($L('right'), 'options');
t('1d options list every group with its allowed shifts', $r['ok'] === true && count($r['data']['groups']) === 3 && $r['data']['cycles'] === array(7, 14, 21, 28, 35, 42, 49, 56), $r['code'] ?? '');
$page = app_run('att_shift_pattern.php', array('session' => $L('right')));
t('1d Limit account with the right: the page opens with the CSRF field and its script', strpos($page, '<title>Rotation Patterns</title>') !== false && strpos($page, 'name="csrf_token"') !== false && strpos($page, 'assets/js/att_shift_pattern.js') !== false, strlen($page));
q("UPDATE basic_admin_menu_tb SET menu_enable = 0 WHERE id = $PM");
$r1 = $get($L('right'), 'list'); $r2 = $get($G, 'list');
q("UPDATE basic_admin_menu_tb SET menu_enable = 1 WHERE id = $PM");
t('1e menu row disabled: Limit refused even with the right (strict), Global allowed', $r1['code'] === 'denied' && $r2['ok'] === true, array($r1, $r2));
$page = app_run('att_shift_pattern.php', array('session' => $G));
t('1f Global: the page opens; no PHP error text', strpos($page, '<title>Rotation Patterns</title>') !== false && !preg_match('/(Fatal error|Warning:|Notice:|Uncaught)/', $page), strlen($page));
$lg = last_log();
$r = $post($G, 'create', array('pattern_code' => 'PX', 'pattern_name' => 'PX', 'group_id' => $A, 'cycle_days' => '7', 'days' => $wk((string)$SG)), false);
t('1g POST without the CSRF token: refused (csrf), nothing written, logged Failed', $r['code'] === 'csrf' && nrows('att_shift_pattern') === 0 && count(array_filter(plogs_since($lg), function ($x) { return $x['log_status'] === 'Failed'; })) === 1, $r);
$r = apiAt('att_shift_pattern_more.php', $G, 'POST', array('action' => 'create', 'csrf_token' => 'x' . $TOKEN, 'pattern_code' => 'PX', 'pattern_name' => 'PX', 'group_id' => $A, 'cycle_days' => '7', 'days' => $wk((string)$SG)));
t('1g wrong CSRF token: refused (csrf)', $r['code'] === 'csrf' && nrows('att_shift_pattern') === 0, $r);
foreach (array('create', 'update', 'set_active', 'delete') as $w) { $r = $get($G, $w, array('pattern_code' => 'PX')); t("1h '$w' sent with GET: refused (method)", $r['code'] === 'method', $r); }
$r = $post($G, 'list'); t('1h a read sent with POST: refused (method)', $r['code'] === 'method', $r);
$r = $get($G, 'generate'); t('1h unknown action: refused (invalid)', $r['code'] === 'invalid', $r);

/* ================================================================ 2. create, validation, duplicates */
$lg = last_log(); $au = last_audit();
$r = $create(' pt-p1 ', '  Morning   week ', $A, 7, $wk((string)$SM));
$p1 = pat('PT-P1');
t('2a create: code upper case, name trimmed, group, 7-day cycle, active, version 1, author', $r['ok'] === true && $p1 && $p1['pattern_name'] === 'Morning week' && (int)$p1['group_id'] === (int)$A && (int)$p1['cycle_days'] === 7
    && (int)$p1['is_active'] === 1 && (int)$p1['row_version'] === 1 && $p1['created_by'] === 'shift-test-global', array($r, $p1));
t('2b the seven days are stored in order with the group (5 shift days, 2 weekly offs)', pdays($p1['id']) === $wk((string)$SM) && pgroups($p1['id']) === array((int)$A)
    && (int)one("SELECT COUNT(*) FROM att_shift_pattern_day WHERE pattern_id = {$p1['id']} AND day_kind = 'WEEKLY_OFF' AND shift_id IS NULL") === 2, pdays($p1['id']));
$a = audit_since($au); $l = plogs_since($lg);
t('2c audit: one att_shift_audit_log row (PATTERN / CREATE, after = code, group and the days) and one log_tb line (Create / Successful) with the same batch',
    count($a) === 1 && $a[0]['action'] === 'CREATE' && (int)$a[0]['entity_id'] === (int)$p1['id'] && $a[0]['before_json'] === null
    && json_decode($a[0]['after_json'], true)['days'] === array('PT-MOR', 'PT-MOR', 'PT-MOR', 'PT-MOR', 'PT-MOR', 'WO', 'WO') && json_decode($a[0]['after_json'], true)['group'] === 'PG-A'
    && $a[0]['page'] === 'att_shift_pattern.php' && count($l) === 1 && $l[0]['log_operation'] === 'Create' && $l[0]['log_status'] === 'Successful' && (json_decode($l[0]['log_description'], true)['batch'] ?? '') === $a[0]['batch_id'], array($a, $l));
$n = nrows('att_shift_pattern');
foreach (array('PT-P1', 'pt-p1', ' Pt-P1 ') as $c) { $r = $create($c, 'Other ' . md5($c), $A, 7, $wk((string)$SG)); t("2d duplicate code '" . trim($c) . "': refused (duplicate_code)", $r['code'] === 'duplicate_code' && isset($r['errors']['pattern_code']) && nrows('att_shift_pattern') === $n, $r); }
$r = $create('PT-P1B', 'MORNING WEEK', $B, 7, $wk((string)$SG));
t('2e the name of an active pattern is refused (case-insensitive, any group)', $r['code'] === 'duplicate_name' && nrows('att_shift_pattern') === $n, $r);
foreach (array('pattern_code' => array('', 'A B', str_repeat('X', 21), "X'--", '-AB'), 'pattern_name' => array('', str_repeat('n', 101)), 'group_id' => array('', 'x', '0', '1 OR 1=1', '999999')) as $f => $vals)
    foreach ($vals as $v) {
        $p = array('pattern_code' => 'PT-V', 'pattern_name' => 'Valid ' . md5($f . $v), 'group_id' => $A, 'cycle_days' => '7', 'days' => $wk((string)$SG)); $p[$f] = $v;
        $r = $post($G, 'create', $p);
        t("2f invalid $f (" . substr($v, 0, 12) . "): refused with a field error", $r['code'] === 'invalid' && isset($r['errors'][$f]) && nrows('att_shift_pattern') === $n, $r);
    }
$r = $create('PT-PI', 'On an inactive group', $I, 7, $wk((string)$SG));
t('2g a new pattern for an inactive group: refused (inactive_group)', $r['code'] === 'inactive_group' && nrows('att_shift_pattern') === $n, $r);

/* ================================================================ 3. cycle and day validation */
foreach (array('0', '6', '8', '63', '14x', '', '-7', '7.0') as $c) {
    $r = $post($G, 'create', array('pattern_code' => 'PT-C', 'pattern_name' => 'Cycle ' . $c, 'group_id' => $A, 'cycle_days' => $c, 'days' => $wk((string)$SG)));
    t("3a cycle '$c': refused (invalid cycle_days)", $r['code'] === 'invalid' && isset($r['errors']['cycle_days']) && nrows('att_shift_pattern') === $n, $r);
}
$bad = array(
    '6 days for a 7-day cycle' => array_slice($wk((string)$SG), 0, 6),
    '8 days for a 7-day cycle' => array_merge($wk((string)$SG), array('W')),
    'an empty day' => array((string)$SG, '', 'W', 'W', 'W', 'W', 'W'),
    'an unknown kind' => array((string)$SG, 'X', 'W', 'W', 'W', 'W', 'W'),
    'shift id 0' => array((string)$SG, '0', 'W', 'W', 'W', 'W', 'W'),
    'an injected day' => array((string)$SG, '1 OR 1=1', 'W', 'W', 'W', 'W', 'W'),
    'only weekly offs' => array('W', 'W', 'W', 'W', 'W', 'W', 'W'),
    'days as named keys' => array('mon' => (string)$SG, 'tue' => 'W', 'wed' => 'W', 'thu' => 'W', 'fri' => 'W', 'sat' => 'W', 'sun' => 'W'),
    'no list at all' => 'W',
);
foreach ($bad as $label => $days) { $r = $create('PT-D', 'Days ' . md5($label), $A, 7, is_array($days) ? $days : array()); if (!is_array($days)) $r = $post($G, 'create', array('pattern_code' => 'PT-D', 'pattern_name' => 'D', 'group_id' => $A, 'cycle_days' => '7', 'days' => $days));
    t("3b $label: refused (invalid days), nothing written", $r['code'] === 'invalid' && isset($r['errors']['days']) && nrows('att_shift_pattern') === $n && nrows('att_shift_pattern_day') === 7, $r); }
$ok = array();
foreach (array(14, 28, 56) as $c) { $days = array(); for ($w = 0; $w < $c / 7; $w++) $days = array_merge($days, $wk((string)($w % 2 ? $SE : $SM))); $r = $create('PT-W' . $c, 'Cycle of ' . $c, $A, $c, $days); $ok[$c] = $r['ok'] === true && count(pdays(pat('PT-W' . $c)['id'])) === $c; }
t('3c cycles of 2, 4 and 8 weeks are accepted with one stored day per cycle day', $ok === array(14 => true, 28 => true, 56 => true), $ok);
$r = $create('PT-W7X', 'Wrong length', $A, 14, $wk((string)$SG));
t('3d a 14-day cycle with only 7 days: refused (invalid days)', $r['code'] === 'invalid' && isset($r['errors']['days']), $r);
$n = nrows('att_shift_pattern');

/* ================================================================ 4. group and shift eligibility */
$au = last_audit();
$r = $create('PT-E1', 'Evening on B', $B, 7, $wk((string)$SE));
t('4a a shift that is not an allowed shift of the group: refused (not_allowed_shift, names it)', $r['code'] === 'not_allowed_shift' && strpos($r['message'], 'PT-EVE') !== false && strpos($r['message'], 'PG-B') !== false && nrows('att_shift_pattern') === $n, $r);
$r = $create('PT-E2', 'Outside every group', $A, 7, $wk((string)$SX));
t('4b a shift in no group at all: refused (not_allowed_shift)', $r['code'] === 'not_allowed_shift' && nrows('att_shift_pattern') === $n, $r);
$r = $create('PT-E3', 'Unknown shift', $A, 7, $wk('999999'));
t('4c an unknown shift id: refused (not_allowed_shift)', $r['code'] === 'not_allowed_shift' && nrows('att_shift_pattern') === $n, $r);
$r = $create('PT-E4', 'Inactive shift', $A, 7, array((string)$SG, (string)$SO, 'W', 'W', 'W', 'W', 'W'));
t('4d an allowed but INACTIVE shift: refused (inactive_shift, names it)', $r['code'] === 'inactive_shift' && strpos($r['message'], 'PT-OFF') !== false && nrows('att_shift_pattern') === $n, $r);
t('4e refused creations write no history row and no day row', audit_since($au) === array() && nrows('att_shift_pattern_day') === 7 + 14 + 28 + 56);
$r = $create('PT-N1', 'Night and general', $A, 14, array_merge(array((string)$SN, (string)$SN, (string)$SN, 'W', (string)$SG, (string)$SG, 'W'), $wk((string)$SG)));
$pn = pat('PT-N1');
t('4f a 14-day pattern mixing a night shift (crosses midnight), a general shift and weekly offs of the group: accepted', $r['ok'] === true && pdays($pn['id'])[0] === (string)$SN && (int)$r['data']['pattern']['days'][0]['shift']['crosses_midnight'] === 1, $r['code'] ?? '');
$ga = grp('PG-A');
$r = $groupPost('remove_shift', array('id' => $ga['id'], 'row_version' => $ga['row_version'], 'shift_id' => (string)$SN));
t('4g Shift Groups: a shift used by a pattern cannot be removed from the group (in_use, names the pattern)', $r['code'] === 'in_use' && strpos($r['message'], 'PT-N1') !== false, $r);
$s = shift('PT-NGT');
$r = $shiftPost('update', array('id' => $s['id'], 'row_version' => $s['row_version'], 'shift_code' => 'PT-NGT', 'shift_name' => 'Test PT-NGT', 'shift_type' => 'NIGHT', 'start_time' => '21:00', 'end_time' => '05:00', 'break_minutes' => '0'));
t('4h Shift Master: a shift used by a pattern keeps its times (in_use)', $r['code'] === 'in_use' && shift('PT-NGT')['start_time'] === '22:00:00', $r);
t('4i the Shift Master usage count includes the pattern days', cis_shift_usage($db, $SN) === 1 + 3, cis_shift_usage($db, $SN));

/* ================================================================ 5. weekly offs, day numbering, preview */
$r = $get($G, 'get', array('id' => (string)$pn['id']));
$x = $r['data']['pattern'] ?? array();
t('5a get: days with kind and shift, shift days / weekly offs counted, weeks and largest offset', $r['ok'] === true && count($x['days']) === 14 && $x['shift_days'] === 10 && $x['weekly_offs'] === 4 && $x['weeks'] === 2 && $x['max_offset'] === 1
    && $x['days'][3]['day_kind'] === 'WEEKLY_OFF' && $x['days'][3]['shift'] === null && $x['days'][0]['shift']['shift_code'] === 'PT-NGT', $x);
t('5b longest run of working days (cyclic): 5 for Mon-Fri weeks, 7 for a cycle without weekly off, 13 when only one day off in 14',
    cis_spat_longest_run(array('SHIFT', 'SHIFT', 'SHIFT', 'SHIFT', 'SHIFT', 'WEEKLY_OFF', 'WEEKLY_OFF')) === 5 && cis_spat_longest_run(array_fill(0, 7, 'SHIFT')) === 7
    && cis_spat_longest_run(array_merge(array_fill(0, 6, 'SHIFT'), array('WEEKLY_OFF'), array_fill(0, 7, 'SHIFT'))) === 13 && cis_spat_longest_run(array('WEEKLY_OFF', 'SHIFT', 'SHIFT', 'WEEKLY_OFF', 'SHIFT', 'SHIFT', 'SHIFT')) === 3);
t('5c Monday check', cis_spat_is_monday('2026-11-02') && !cis_spat_is_monday('2026-11-03') && !cis_spat_is_monday('2026-02-30') && !cis_spat_is_monday('x'));
$dn = array(cis_spat_day_no('2026-11-02', 0, 7, '2026-11-02'), cis_spat_day_no('2026-11-02', 0, 7, '2026-11-08'), cis_spat_day_no('2026-11-02', 0, 7, '2026-11-09'),
    cis_spat_day_no('2026-11-02', 1, 14, '2026-11-02'), cis_spat_day_no('2026-11-02', 1, 14, '2026-11-09'), cis_spat_day_no('2026-11-02', 0, 14, '2026-11-01'),
    cis_spat_day_no('2026-11-02', 0, 28, '2026-12-01'), cis_spat_day_no('2026-11-02', 7, 56, '2027-01-25'), cis_spat_day_no('2026-11-02', 7, 56, '2026-11-09'), cis_spat_day_no('2026-03-02', 0, 7, '2026-03-30'));
t('5d day numbers: anchor = day 1, Sunday = day 7, next Monday = day 1 again; offset 1 starts on day 8; before the anchor counts backwards; across months and years',
    $dn === array(1, 7, 1, 8, 1, 14, 2, 22, 1, 1), $dn);
$r = $get($G, 'preview', array('id' => (string)$pn['id'], 'anchor' => '2026-11-02', 'offset' => '1', 'from' => '2026-10-31', 'days' => '14'));
$pd = $r['data']['days'] ?? array();
t('5e preview: offset 1 on the anchor Monday shows pattern day 8 (week 2); the Saturday before the anchor is day 6', $r['ok'] === true && count($pd) === 14 && $pd[0]['date'] === '2026-10-31' && $pd[0]['weekday'] === 6
    && $pd[0]['day_no'] === 6 && $pd[2]['date'] === '2026-11-02' && $pd[2]['day_no'] === 8 && $pd[2]['week'] === 2 && $pd[2]['day_kind'] === 'SHIFT' && $pd[2]['shift']['shift_code'] === 'PT-GEN', $pd[2] ?? $r);
$r0 = $get($G, 'preview', array('id' => (string)$pn['id'], 'anchor' => '2026-11-02', 'offset' => '0', 'from' => '2026-11-02', 'days' => '7'));
t('5f preview with offset 0: night shift on the anchor Monday, weekly off on Thursday', ($r0['data']['days'][0]['shift']['shift_code'] ?? '') === 'PT-NGT' && ($r0['data']['days'][3]['day_kind'] ?? '') === 'WEEKLY_OFF', $r0['data']['days'][0] ?? $r0);
foreach (array('not a Monday' => array('anchor' => '2026-11-03', 'offset' => '0'), 'offset above the cycle' => array('anchor' => '2026-11-02', 'offset' => '2'), 'offset 8' => array('anchor' => '2026-11-02', 'offset' => '8'),
    'bad offset' => array('anchor' => '2026-11-02', 'offset' => '-1'), 'bad date' => array('anchor' => '2026-02-30', 'offset' => '0'), 'too many days' => array('anchor' => '2026-11-02', 'offset' => '0', 'days' => '63')) as $label => $p) {
    $r = $get($G, 'preview', $p + array('id' => (string)$pn['id'], 'from' => '2026-11-02', 'days' => '7'));
    t("5g preview with $label: refused (invalid)", $r['code'] === 'invalid', $r);
}
$p56 = pat('PT-W56');
$r = $get($G, 'preview', array('id' => (string)$p56['id'], 'anchor' => '2026-11-02', 'offset' => '7', 'from' => '2026-11-02', 'days' => '7'));
t('5h an 8-week cycle allows week offset 7 (the maximum)', $r['ok'] === true && $r['data']['days'][0]['day_no'] === 50, $r['data']['days'][0] ?? $r);

/* ================================================================ 6. edit, version conflicts */
$p1 = pat('PT-P1'); $lg = last_log(); $au = last_audit();
$r = $post($G, 'update', array('id' => $p1['id'], 'row_version' => '1', 'pattern_code' => 'PT-P1', 'pattern_name' => 'Morning week A', 'group_id' => $A, 'cycle_days' => '7', 'days' => array((string)$SM, (string)$SM, (string)$SG, (string)$SG, (string)$SE, (string)$SE, 'W')));
$p1b = pat('PT-P1');
t('6a edit: name and days saved, days replaced in order, version 2, editor recorded', $r['ok'] === true && $p1b['pattern_name'] === 'Morning week A' && (int)$p1b['row_version'] === 2 && $p1b['updated_by'] === 'shift-test-global'
    && pdays($p1['id']) === array((string)$SM, (string)$SM, (string)$SG, (string)$SG, (string)$SE, (string)$SE, 'W'), array($r, pdays($p1['id'])));
$a = audit_since($au);
t('6b audit: PATTERN / UPDATE with the days before and after, and one log line', count($a) === 1 && $a[0]['action'] === 'UPDATE' && json_decode($a[0]['before_json'], true)['days'][2] === 'PT-MOR'
    && json_decode($a[0]['after_json'], true)['days'][2] === 'PT-GEN' && json_decode($a[0]['after_json'], true)['name'] === 'Morning week A' && count(plogs_since($lg)) === 1, $a);
$au = last_audit(); $days0 = pdays($p1['id']);
$r = $post($G, 'update', array('id' => $p1['id'], 'row_version' => '1', 'pattern_code' => 'PT-P1', 'pattern_name' => 'Stale', 'group_id' => $A, 'cycle_days' => '7', 'days' => $wk((string)$SG)));
t('6c stale version: refused (conflict), name and days unchanged, no history row', $r['code'] === 'conflict' && pat('PT-P1')['pattern_name'] === 'Morning week A' && pdays($p1['id']) === $days0 && audit_since($au) === array(), $r);
$r = $post($G, 'update', array('id' => '999999', 'row_version' => '1', 'pattern_code' => 'PT-X', 'pattern_name' => 'X', 'group_id' => $A, 'cycle_days' => '7', 'days' => $wk((string)$SG)));
t('6d unknown pattern: refused (not_found)', $r['code'] === 'not_found', $r);
foreach (array(array('id' => 'abc', 'row_version' => '1'), array('id' => (string)$p1['id']), array('id' => '1 OR 1=1', 'row_version' => '1')) as $i => $p) { $r = $post($G, 'update', $p + array('pattern_code' => 'PT-P1', 'pattern_name' => 'x')); t("6e incomplete or injected id / version ($i): refused (invalid)", $r['code'] === 'invalid', $r); }
$pn = pat('PT-N1');
$r = $post($G, 'update', array('id' => $pn['id'], 'row_version' => $pn['row_version'], 'pattern_code' => 'pt-p1', 'pattern_name' => 'Night and general', 'group_id' => $A, 'cycle_days' => '14', 'days' => pdays($pn['id'])));
t('6f renaming to another pattern\'s code: refused (duplicate_code)', $r['code'] === 'duplicate_code', $r);
$r = $post($G, 'update', array('id' => $p1['id'], 'row_version' => '2', 'pattern_code' => 'PT-P1', 'pattern_name' => 'Morning week A', 'group_id' => $A, 'cycle_days' => '7', 'days' => array((string)$SO, (string)$SM, (string)$SG, (string)$SG, (string)$SE, (string)$SE, 'W')));
t('6g an edit that assigns an inactive shift: refused (inactive_shift), days unchanged', $r['code'] === 'inactive_shift' && pdays($p1['id']) === $days0, $r);
$r = $post($G, 'update', array('id' => $p1['id'], 'row_version' => '2', 'pattern_code' => 'PT-P1', 'pattern_name' => 'Morning week A', 'group_id' => $B, 'cycle_days' => '14', 'days' => array_merge($wk((string)$SG), $wk((string)$SG))));
$p1b = pat('PT-P1');
t('6h a pattern nobody uses may move to another group and cycle: days replaced and re-linked to the new group', $r['ok'] === true && (int)$p1b['group_id'] === (int)$B && (int)$p1b['cycle_days'] === 14 && pgroups($p1['id']) === array((int)$B) && count(pdays($p1['id'])) === 14, $r);
$r = $post($G, 'update', array('id' => $p1['id'], 'row_version' => $p1b['row_version'], 'pattern_code' => 'PT-P1', 'pattern_name' => 'Morning week A', 'group_id' => $B, 'cycle_days' => '14', 'days' => array_merge($wk((string)$SM), $wk((string)$SG))));
t('6i after the move, a shift of the old group that is not in the new one: refused (not_allowed_shift)', $r['code'] === 'not_allowed_shift' && pdays($p1['id']) === array_merge($wk((string)$SG), $wk((string)$SG)), $r);
$r = $post($G, 'update', array('id' => $p1['id'], 'row_version' => $p1b['row_version'], 'pattern_code' => 'PT-P1', 'pattern_name' => 'Morning week A', 'group_id' => $I, 'cycle_days' => '14', 'days' => array_merge($wk((string)$SG), $wk((string)$SG))));
t('6j editing to an inactive group is allowed only as data (group exists); its allowed shift is valid', $r['ok'] === true && (int)pat('PT-P1')['group_id'] === (int)$I, $r);
$p1b = pat('PT-P1');
$post($G, 'update', array('id' => $p1['id'], 'row_version' => $p1b['row_version'], 'pattern_code' => 'PT-P1', 'pattern_name' => 'Morning week A', 'group_id' => $A, 'cycle_days' => '7', 'days' => $wk((string)$SM)));
t('6k and back to PG-A with a 7-day cycle', (int)pat('PT-P1')['group_id'] === (int)$A && pdays($p1['id']) === $wk((string)$SM));

/* ================================================================ 7. activate / deactivate */
$p28 = pat('PT-W28'); $lg = last_log(); $au = last_audit();
$r = $post($G, 'set_active', array('id' => $p28['id'], 'row_version' => $p28['row_version'], 'active' => '0'));
t('7a deactivate a pattern nobody uses: inactive, version +1, history DEACTIVATE, log line', $r['ok'] === true && (int)pat('PT-W28')['is_active'] === 0 && (int)pat('PT-W28')['row_version'] === (int)$p28['row_version'] + 1
    && count(audit_since($au)) === 1 && audit_since($au)[0]['action'] === 'DEACTIVATE' && (plogs_since($lg)[0]['log_operation'] ?? '') === 'Deactivate', $r);
$r = $create('PT-W28B', 'Cycle of 28', $A, 7, $wk((string)$SG));
t('7b the name of an inactive pattern may be reused', $r['ok'] === true, $r);
$p28 = pat('PT-W28');
$r = $post($G, 'set_active', array('id' => $p28['id'], 'row_version' => $p28['row_version'], 'active' => '1'));
t('7c re-activating while an active pattern has the same name: refused (duplicate_name), stays inactive', $r['code'] === 'duplicate_name' && (int)pat('PT-W28')['is_active'] === 0, $r);
$pb = pat('PT-W28B'); $au = last_audit();
$r = $post($G, 'set_active', array('id' => $pb['id'], 'row_version' => $pb['row_version'], 'active' => '1'));
t('7d activating an active pattern changes nothing (no version change, no history row)', $r['ok'] === true && $r['data']['changed'] === false && (int)pat('PT-W28B')['row_version'] === (int)$pb['row_version'] && audit_since($au) === array(), $r);
foreach (array('yes', '2', '') as $v) { $r = $post($G, 'set_active', array('id' => $pb['id'], 'row_version' => $pb['row_version'], 'active' => $v)); t("7e active='$v': refused (invalid)", $r['code'] === 'invalid', $r); }
// a pattern of the inactive group cannot be activated
$p1b = pat('PT-P1');
$post($G, 'update', array('id' => $p1['id'], 'row_version' => $p1b['row_version'], 'pattern_code' => 'PT-P1', 'pattern_name' => 'Morning week A', 'group_id' => $I, 'cycle_days' => '7', 'days' => $wk((string)$SG)));
$p1b = pat('PT-P1'); $post($G, 'set_active', array('id' => $p1['id'], 'row_version' => $p1b['row_version'], 'active' => '0'));
$p1b = pat('PT-P1');
$r = $post($G, 'set_active', array('id' => $p1['id'], 'row_version' => $p1b['row_version'], 'active' => '1'));
t('7f activating a pattern whose group is inactive: refused (inactive_group)', $r['code'] === 'inactive_group' && (int)pat('PT-P1')['is_active'] === 0, $r);
// a pattern whose shift became inactive in the Shift Master cannot be activated
$pe = pat('PT-W14'); $post($G, 'set_active', array('id' => $pe['id'], 'row_version' => $pe['row_version'], 'active' => '0'));
$s = shift('PT-EVE'); $shiftPost('set_active', array('id' => (string)$SE, 'row_version' => $s['row_version'], 'active' => '0'));
$pe = pat('PT-W14');
$r = $post($G, 'set_active', array('id' => $pe['id'], 'row_version' => $pe['row_version'], 'active' => '1'));
t('7g activating a pattern that uses a shift deactivated in the Shift Master: refused (inactive_shift, names it)', $r['code'] === 'inactive_shift' && strpos($r['message'], 'PT-EVE') !== false && (int)pat('PT-W14')['is_active'] === 0, $r);
$r = $get($G, 'list');
$byc = array(); foreach ($r['data']['patterns'] ?? array() as $p) $byc[$p['pattern_code']] = $p;
t('7h the list flags days that use an inactive shift', ($byc['PT-W14']['inactive_days'] ?? 0) === 5 && ($byc['PT-N1']['inactive_days'] ?? -1) === 0, $byc['PT-W14'] ?? null);
$s = shift('PT-EVE'); $shiftPost('set_active', array('id' => (string)$SE, 'row_version' => $s['row_version'], 'active' => '1'));
$pe = pat('PT-W14'); $r = $post($G, 'set_active', array('id' => $pe['id'], 'row_version' => $pe['row_version'], 'active' => '1'));
t('7i once the shift is active again the pattern can be activated', $r['ok'] === true && (int)pat('PT-W14')['is_active'] === 1, $r);
// fixture configurations (staff configuration has no user interface yet)
$ST = array_map('intval', array_column(rowsOf("SELECT P.id FROM staff_profile_tb P WHERE P.del = 1 AND (P.releaving_date = '0000-00-00' OR P.releaving_date > CURDATE()) ORDER BY P.id LIMIT 4"), 'id'));
t('7j fixture: four active employees', count($ST) === 4);
$cfg = function ($sp, $pid, $gid, $from, $to, $offset = 0) { q("INSERT INTO att_staff_schedule_cfg (staff_pk, schedule_type, shift_group_id, pattern_id, pattern_anchor, pattern_offset_weeks, effective_from, effective_to, created_dt, created_by)
    VALUES ($sp, 'ROTATIONAL', $gid, $pid, '2026-11-02', $offset, '$from', " . ($to === null ? 'NULL' : "'$to'") . ", NOW(), 'shift-test')"); };
$past = date('Y-m-d', strtotime('-60 days')); $pastEnd = date('Y-m-d', strtotime('-30 days')); $future = date('Y-m-d', strtotime('+30 days'));
$pn = pat('PT-N1');
$cfg($ST[3], $pn['id'], $A, $past, $pastEnd);
$r = $post($G, 'set_active', array('id' => $pn['id'], 'row_version' => $pn['row_version'], 'active' => '0'));
t('7k only a past configuration: deactivation allowed', $r['ok'] === true && (int)pat('PT-N1')['is_active'] === 0, $r);
$pn = pat('PT-N1'); $post($G, 'set_active', array('id' => $pn['id'], 'row_version' => $pn['row_version'], 'active' => '1'));
$cfg($ST[0], $pn['id'], $A, $past, null, 1);
$pn = pat('PT-N1'); $au = last_audit();
$r = $post($G, 'set_active', array('id' => $pn['id'], 'row_version' => $pn['row_version'], 'active' => '0'));
t('7l a configuration covering today: deactivation refused (in_use), stays active, no history row', $r['code'] === 'in_use' && (int)pat('PT-N1')['is_active'] === 1 && audit_since($au) === array(), $r);
$p56 = pat('PT-W56');
$cfg($ST[2], $p56['id'], $A, $future, null);
$r = $post($G, 'set_active', array('id' => $p56['id'], 'row_version' => $p56['row_version'], 'active' => '0'));
t('7m a configuration starting in the future: deactivation refused (in_use)', $r['code'] === 'in_use' && (int)pat('PT-W56')['is_active'] === 1, $r);

/* ================================================================ 8. referenced patterns */
$pn = pat('PT-N1'); $au = last_audit();
$r = $post($G, 'delete', array('id' => $pn['id'], 'row_version' => $pn['row_version']));
t('8a delete a pattern that configurations refer to: refused (in_use), pattern and days kept, no history row', $r['code'] === 'in_use' && pat('PT-N1') && count(pdays($pn['id'])) === 14 && audit_since($au) === array(), $r);
$ptmp = pat('PT-W28');     // inactive, never referred to
$cfg($ST[1], $ptmp['id'], $A, $past, $pastEnd);
$r = $post($G, 'delete', array('id' => $ptmp['id'], 'row_version' => $ptmp['row_version']));
t('8b even a past-only reference blocks deletion (in_use)', $r['code'] === 'in_use' && pat('PT-W28'), $r);
q("DELETE FROM att_staff_schedule_cfg WHERE pattern_id = {$ptmp['id']}");
$lg = last_log(); $au = last_audit();
$r = $post($G, 'delete', array('id' => $ptmp['id'], 'row_version' => $ptmp['row_version']));
t('8c delete a pattern nobody refers to: pattern and its 28 days removed', $r['ok'] === true && pat('PT-W28') === null && (int)one("SELECT COUNT(*) FROM att_shift_pattern_day WHERE pattern_id = {$ptmp['id']}") === 0, $r);
$a = audit_since($au);
t('8d audit: PATTERN / DELETE with the days before, nothing after; log line Delete', count($a) === 1 && $a[0]['action'] === 'DELETE' && count(json_decode($a[0]['before_json'], true)['days']) === 28 && $a[0]['after_json'] === null && (plogs_since($lg)[0]['log_operation'] ?? '') === 'Delete', $a);
$r = $get($G, 'history', array('id' => (string)$ptmp['id']));
t('8e the history of a deleted pattern stays readable', $r['ok'] === true && array_column($r['data']['history'], 'action') === array('DELETE', 'DEACTIVATE', 'CREATE'), $r['data']['history'] ?? $r);
$r = $post($G, 'delete', array('id' => $ptmp['id'], 'row_version' => $ptmp['row_version']));
t('8f deleting it again: not_found', $r['code'] === 'not_found', $r);
$pn = pat('PT-N1'); $days0 = pdays($pn['id']);
$r = $post($G, 'update', array('id' => $pn['id'], 'row_version' => $pn['row_version'], 'pattern_code' => 'PT-N1', 'pattern_name' => 'Night and general', 'group_id' => $B, 'cycle_days' => '14', 'days' => array_merge($wk((string)$SG), $wk((string)$SG))));
t('8g the group of a pattern in use cannot change (in_use), days unchanged', $r['code'] === 'in_use' && isset($r['errors']['group_id']) && (int)pat('PT-N1')['group_id'] === (int)$A && pdays($pn['id']) === $days0, $r);
$r = $post($G, 'update', array('id' => $pn['id'], 'row_version' => $pn['row_version'], 'pattern_code' => 'PT-N1', 'pattern_name' => 'Night and general', 'group_id' => $A, 'cycle_days' => '7', 'days' => $wk((string)$SG)));
t('8h a configuration uses week offset 1: the cycle cannot shrink to 1 week (in_use)', $r['code'] === 'in_use' && isset($r['errors']['cycle_days']) && (int)pat('PT-N1')['cycle_days'] === 14, $r);
$r = $post($G, 'update', array('id' => $pn['id'], 'row_version' => $pn['row_version'], 'pattern_code' => 'PT-N1', 'pattern_name' => 'Night and general', 'group_id' => $A, 'cycle_days' => '21', 'days' => array_merge($days0, $wk((string)$SG))));
t('8i the days of a pattern in use may change (and the cycle may grow); the answer says configurations use it', $r['ok'] === true && count(pdays($pn['id'])) === 21 && strpos($r['message'], 'used by') !== false, $r);
$pn = pat('PT-N1');
$r = $get($G, 'usage', array('id' => (string)$pn['id']));
$u = $r['data'] ?? array();
t('8j usage today: the one current employee with anchor and week offset; counts current / future / past', $r['ok'] === true && array_column($u['employees'], 'staff_pk') === array($ST[0]) && $u['employees'][0]['offset_weeks'] === 1
    && $u['employees'][0]['anchor'] === '2026-11-02' && $u['usage'] === array('current' => 1, 'future' => 0, 'past' => 1) && $u['employees'][0]['staff_code'] !== '', array_keys($u));
$r = $get($G, 'usage', array('id' => (string)$pn['id'], 'date' => date('Y-m-d', strtotime('-45 days'))));
$pks = array_column($r['data']['employees'] ?? array(), 'staff_pk'); sort($pks);
$want = array($ST[0], $ST[3]); sort($want);
t('8k usage on a past date: the employees then', $r['ok'] === true && $pks === $want, $pks);
foreach (array('2026-02-30', '03-11-2026', "2026-11-03' OR '1'='1") as $bad) { $r = $get($G, 'usage', array('id' => (string)$pn['id'], 'date' => $bad)); t("8l usage with an invalid date ($bad): refused (invalid)", $r['code'] === 'invalid', $r); }
$r = $get($G, 'usage', array('id' => (string)pat('PT-W56')['id']));
t('8m usage counts a future configuration', $r['data']['usage'] === array('current' => 0, 'future' => 1, 'past' => 0) && $r['data']['future_assignments'] === 1, $r['data'] ?? $r);
$cs = checksums(array('att_staff_schedule_cfg', 'att_shift_pattern', 'att_shift_pattern_day'));
foreach (array('get', 'usage', 'preview', 'list', 'history') as $rd) $get($G, $rd, array('id' => (string)$pn['id'], 'anchor' => '2026-11-02', 'offset' => '0', 'from' => '2026-11-02', 'days' => '7'));
t('8n reads write nothing', checksums(array('att_staff_schedule_cfg', 'att_shift_pattern', 'att_shift_pattern_day')) === $cs);
t('8o the configuration rows were not touched by any pattern change', (int)one("SELECT COUNT(*) FROM att_staff_schedule_cfg WHERE created_by = 'shift-test'") === nrows('att_staff_schedule_cfg'));

/* ================================================================ 9. lists and history */
$r = $get($G, 'list');
$byc = array(); foreach ($r['data']['patterns'] ?? array() as $p) $byc[$p['pattern_code']] = $p;
t('9a list: group, cycle, shift days / weekly offs, usage', ($byc['PT-N1']['group_code'] ?? '') === 'PG-A' && $byc['PT-N1']['cycle_days'] === 21 && $byc['PT-N1']['shift_days'] + $byc['PT-N1']['weekly_offs'] === 21
    && $byc['PT-N1']['usage'] === array('current' => 1, 'future' => 0, 'past' => 1) && $byc['PT-W56']['usage']['future'] === 1, $byc['PT-N1'] ?? null);
foreach (array('active' => 1, 'inactive' => 0) as $st => $v) { $r = $get($G, 'list', array('status' => $st)); t("9b list filter '$st' matches the table", count($r['data']['patterns']) === (int)one("SELECT COUNT(*) FROM att_shift_pattern WHERE is_active = $v") && !array_filter($r['data']['patterns'], function ($p) use ($v) { return $p['is_active'] !== $v; })); }
$r = $get($G, 'list', array('group_id' => $I));
t('9c list filter by group', array_column($r['data']['patterns'], 'pattern_code') === array('PT-P1'), array_column($r['data']['patterns'] ?? array(), 'pattern_code'));
$r = $get($G, 'list', array('group_id' => 'x')); t('9d list with an invalid group filter: refused (invalid)', $r['code'] === 'invalid', $r);
$r = $get($G, 'history', array('id' => (string)$p1['id']));
t('9e history of a pattern: newest first, every recorded change', array_column($r['data']['history'] ?? array(), 'action') === array('DEACTIVATE', 'UPDATE', 'UPDATE', 'UPDATE', 'UPDATE', 'UPDATE', 'CREATE'), array_column($r['data']['history'] ?? array(), 'action'));
$r = $get($G, 'get', array('id' => '999999')); t('9f get of an unknown pattern: not_found', $r['code'] === 'not_found', $r);
$r = apiAt('att_shift_group_more.php', $G, 'GET', array('action' => 'list'));
$gs = array(); foreach ($r['data']['groups'] ?? array() as $g) $gs[$g['group_code']] = $g['patterns'];
t('9g the Shift Groups list counts the patterns of each group', ($gs['PG-A'] ?? -1) === (int)one("SELECT COUNT(*) FROM att_shift_pattern WHERE group_id = $A") && ($gs['PG-I'] ?? -1) === 1, $gs);

/* ================================================================ 10. concurrency at database level */
$pb = pat('PT-W28B');
$r1 = $post($G, 'update', array('id' => $pb['id'], 'row_version' => $pb['row_version'], 'pattern_code' => 'PT-W28B', 'pattern_name' => 'First editor', 'group_id' => $A, 'cycle_days' => '7', 'days' => $wk((string)$SG)));
$r2 = $post($G, 'update', array('id' => $pb['id'], 'row_version' => $pb['row_version'], 'pattern_code' => 'PT-W28B', 'pattern_name' => 'Second editor', 'group_id' => $A, 'cycle_days' => '7', 'days' => $wk((string)$SM)));
t('10a two editors with the same version: the first wins, the second is refused (conflict) and changes nothing', $r1['ok'] === true && $r2['code'] === 'conflict' && pat('PT-W28B')['pattern_name'] === 'First editor' && pdays($pb['id']) === $wk((string)$SG), array($r1['code'], $r2['code']));
try { cis_sgrp_exec($db, "INSERT INTO att_shift_pattern (pattern_code, pattern_name, group_id, cycle_days, created_dt) VALUES (?, 'Race', ?, 7, NOW())", 'si', array('pt-w28b', (int)$A), array(1062 => array('duplicate_code', 'dup'))); $k = 'no error'; } catch (CisShiftError $e) { $k = $e->kind; }
t('10b the database unique key refuses a concurrent duplicate pattern code (case-insensitive)', $k === 'duplicate_code', $k);
try { cis_sgrp_exec($db, "INSERT INTO att_shift_pattern_day (pattern_id, group_id, day_no, day_kind, shift_id) VALUES (?, ?, 1, 'WEEKLY_OFF', NULL)", 'ii', array((int)$pb['id'], (int)$A), array(1062 => array('duplicate_assignment', 'dup'))); $k = 'no error'; } catch (CisShiftError $e) { $k = $e->kind; }
t('10c the database refuses a second row for the same pattern day', $k === 'duplicate_assignment', $k);
try { cis_sgrp_exec($db, "INSERT INTO att_shift_pattern_day (pattern_id, group_id, day_no, day_kind, shift_id) VALUES (?, ?, 8, 'SHIFT', ?)", 'iii', array((int)$pb['id'], (int)$A, $SX), array(1452 => array('not_allowed_shift', 'fk'))); $k = 'no error'; } catch (CisShiftError $e) { $k = $e->kind; }
t('10d the database refuses a pattern day whose shift is not allowed in the group (composite foreign key)', $k === 'not_allowed_shift', $k);
try { cis_sgrp_exec($db, "INSERT INTO att_shift_pattern_day (pattern_id, group_id, day_no, day_kind, shift_id) VALUES (?, ?, 8, 'SHIFT', ?)", 'iii', array((int)$pb['id'], (int)$B, $SG), array(1452 => array('not_allowed_shift', 'fk'))); $k = 'no error'; } catch (CisShiftError $e) { $k = $e->kind; }
t('10e the database refuses a pattern day that names another group than its pattern', $k === 'not_allowed_shift', $k);
t('10f ... and nothing was added by those attempts', count(pdays($pb['id'])) === 7);

/* ================================================================ 11. injection and static checks */
$n = nrows('att_shift_pattern'); $tab0 = (int)one('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()');
$evil = "x'); DROP TABLE att_shift_pattern; -- \"<script>alert(1)</script>";
$r = $create('PT-INJ', $evil, $A, 7, $wk((string)$SG));
t('11a a name with SQL and HTML characters is stored literally (no effect)', $r['ok'] === true && pat('PT-INJ')['pattern_name'] === $evil && nrows('att_shift_pattern') === $n + 1, $r);
foreach (array(array('get', array('id' => '1 UNION SELECT 1')), array('history', array('id' => "1' OR '1'='1")), array('usage', array('id' => '0')), array('list', array('status' => "all' OR 1=1 -- "))) as $x) {
    $r = $get($G, $x[0], $x[1]);
    t("11b {$x[0]} with an injected parameter: refused or ignored", ($x[0] === 'list' && $r['ok'] === true && count($r['data']['patterns']) === nrows('att_shift_pattern')) || $r['code'] === 'invalid', $r['code'] ?? '');
}
$r = $post($G, 'delete', array('id' => '1 OR 1=1', 'row_version' => '1'));
t('11c delete with an injected id: refused (invalid), nothing deleted', $r['code'] === 'invalid' && nrows('att_shift_pattern') === $n + 1, $r);
t('11d no table created or dropped by any payload', (int)one('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()') === $tab0);
$src = file_get_contents("$root/att_shift_pattern_lib.php") . file_get_contents("$root/att_shift_pattern_more.php") . file_get_contents("$root/att_shift_pattern.php");
t('11e static: the new code has no mysqli_query() and builds no SQL from request values', strpos($src, 'mysqli_query(') === false && !preg_match('/(SELECT|INSERT|UPDATE|DELETE)[^;]*\$_(GET|POST|REQUEST)/s', $src));
t('11f static: the page script writes values with textContent only', !preg_match('/innerHTML|outerHTML|insertAdjacentHTML|document\.write/', file_get_contents("$root/assets/js/att_shift_pattern.js")));
$apponly = '';
foreach (array_merge(glob("$root/*.php"), glob("$root/assets/js/*.js")) as $f) $apponly .= file_get_contents($f);
t('11g static: no application source updates or deletes att_shift_audit_log (append-only)', !preg_match('/(UPDATE|DELETE\s+FROM|TRUNCATE|DROP\s+TABLE)\s+`?att_shift_audit_log/i', $apponly));
t('11h static: the pattern code does not write the staff configuration, attendance or timing tables', !preg_match('/(INSERT\s+INTO|UPDATE|DELETE\s+FROM)\s+`?(att_staff_schedule_cfg|staff_att_time|staff_att_|punch|att_leave|staff_payroll)/i', $src));

/* ================================================================ 12. audit completeness */
$a = audit_since($audit0);
$byBatch = array(); foreach ($a as $x) $byBatch[$x['batch_id']][] = $x;
$succ = array_filter(plogs_since($maxLog), function ($x) { return $x['log_status'] === 'Successful' && $x['log_operation'] !== 'View'; });
$matched = 0; foreach ($succ as $x) { $b = json_decode($x['log_description'], true)['batch'] ?? ''; if (isset($byBatch[$b])) $matched++; }
t('12a every successful Rotation Patterns change has exactly one history row and a log_tb line with the same batch', count($succ) === count($a) && $matched === count($succ) && count($byBatch) === count($a), array(count($succ), count($a), $matched));
t('12b history rows: entity PATTERN, action, user, IP, time, page and agent filled; no staff data', $a && !array_filter($a, function ($x) { return $x['changed_by'] === '' || $x['changed_ip'] === '' || $x['changed_dt'] === null || $x['page'] !== 'att_shift_pattern.php' || $x['user_agent'] === '' || $x['staff_pk'] !== null || $x['entity'] !== 'PATTERN'; }));
t('12c every history row of the pattern page is a known action', !array_diff(array_unique(array_column($a, 'action')), array('CREATE', 'UPDATE', 'ACTIVATE', 'DEACTIVATE', 'DELETE')));
$st = array(); foreach (plogs_since($maxLog) as $x) $st[$x['log_status']] = ($st[$x['log_status']] ?? 0) + 1;
$views = count(array_filter(plogs_since($maxLog), function ($x) { return $x['log_operation'] === 'View'; }));
t('12d log_tb: successful (= history rows + page views), unsuccessful, failed (CSRF) and denied requests are all logged', ($st['Successful'] ?? 0) === count($a) + $views && ($st['Unsuccessful'] ?? 0) > 0 && ($st['Failed'] ?? 0) === 2 && ($st['Denied'] ?? 0) >= 10, array($st, 'history' => count($a), 'views' => $views));

/* ================================================================ 13. protection and end state */
$diff = array_keys(array_diff_assoc(checksums($PROTECT), $sum0));
t('13a existing tables unchanged during the test (except the rights and menu rows the test switches and restores)', !array_diff($diff, array('authentication_tb')), $diff);
t('13b leave request 2692, roster 1219 and policy 27 unchanged', $keep() === $keep0);
t('13c attendance / profile / staff_att_time files, migrations 008 + 009 and the Phase 3 + 4A files still unchanged (git)', $gitClean($FROZEN));
$cleanup(); restore_all();
t('13d end: every row the test created is removed (009 and Shift Master tables empty, test log lines gone)', array_sum(array_map('nrows', array_merge($T9, array('att_shift_master', 'att_shift_scope')))) === 0 && (int)one('SELECT COUNT(*) FROM log_tb WHERE id > ' . (int)$maxLog . " AND log_username LIKE 'shift-test-%'") === 0);
t('13e end: all 29 protected tables back to their checksums (rights and menu included)', checksums($PROTECT) === $sum0, array_keys(array_diff_assoc(checksums($PROTECT), $sum0)));

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
