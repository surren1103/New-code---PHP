<?PHP
/*
 * Regression test: Employee Shift Configuration (Monthly Staff Shift Scheduling part 3, simplified by database update 013 - database updates
 * 008 - 013 must be APPLIED, the shift tables empty). DISPOSABLE database only (name must end in _test).
 *      php regression/payroll/staff_shift_cfg_test.php
 *
 * Two shift types only: REGULAR (the existing college attendance working hours, Att. Time / staff_att_time - no row, or a FIXED row that
 * ends a rotation) and ROTATIONAL (eligible for rotational duty planning; no shift group, no rotation pattern since 013 - a group / pattern
 * in the request is ignored; rows saved earlier with a group stay valid and keep their protection in Shift Groups / Rotation Patterns).
 * Exercises att_staff_shift_cfg_more.php, the Shift Configuration panel of staff_profile_edit.php and the add-profile integration of
 * staff_profile_add.php (the real legacy add and update requests) through _app_child.php, plus the Shift Master / Shift Groups / Rotation
 * Patterns endpoints for the fixtures and the cross-part locks:
 *  1 permissions (strict profile rights, disabled menu row, CSRF, methods)   2 Regular is the default; redundant Regular refused; Rotational
 *  3 Rotational without group: group / pattern input ignored, redundant Rotational refused; Rotational -> Regular keeps planned duties
 *  4 timeline Regular -> Rotational -> Regular -> Rotational, overlap, no change, cancellation   5 the employee's own payroll periods: window, locked and closed months (Global included), unresolved
 *  policy   6 Day Wise acknowledgement   7 optimistic concurrency   8 allocation eligibility (only Rotational employees, per date)
 *  9 Shift Groups / Rotation Patterns still refuse changes that would break an earlier configuration with a group   10 New Profile: Regular by default (no row);
 *  Rotational saved after the employee; a failed configuration never undoes the employee   11 Edit Profile: Update Profile never touches
 *  the configuration; the panel offers exactly Regular / Rotational and its inputs have no name   12 injection and static checks
 *  13 audit (att_shift_audit_log + log_tb)   14 protection of existing data and end state
 * Existing employees are only READ (their configuration rows are created by the test and removed); the employees the legacy add page
 * creates are removed again with every row the profile pages wrote for them. Prints no personal data.
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
require_once $root . '/att_staff_shift_cfg_lib.php';
mysqli_set_charset($db, 'utf8mb4');
date_default_timezone_set('Asia/Kolkata');
$TODAY = date('Y-m-d');

/* ---------------------------------------------------------------- fixtures / helpers */
$T9 = array('att_shift_group', 'att_shift_group_shift', 'att_shift_pattern', 'att_shift_pattern_day', 'att_staff_schedule_cfg', 'att_shift_audit_log');
function nrows($t) { return (int)one("SELECT COUNT(*) FROM `$t`"); }
function checksums(array $tabs) { $o = array(); foreach ($tabs as $t) { $r = rowsOf("CHECKSUM TABLE `$t` EXTENDED"); $o[$t] = $r[0]['Checksum'] ?? null; } return $o; }
$installed = (int)one("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('" . implode("','", $T9) . "')") === 6;
$noRegCol = (int)one("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_schedule_cfg' AND COLUMN_NAME = 'regular_shift_id'") === 0;
$empty0 = $installed && array_sum(array_map('nrows', array_merge($T9, array('att_shift_master', 'att_shift_scope')))) === 0;
t('0 fixture: 009 applied (no regular-shift column), all shift tables empty', $installed && $noRegCol && $empty0);
if (!$installed || !$empty0) { echo "\n$pass passed, $fail failed (fixture missing: apply 009 and 009b to an empty Shift Master first)\n"; exit(1); }
$ck = one("SELECT CHECK_CLAUSE FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_schedule_cfg' AND CONSTRAINT_NAME = 'ck_cfg_kind'");
$ckOld = (int)one("SELECT COUNT(*) FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_schedule_cfg' AND CONSTRAINT_NAME = 'ck_cfg_type'");
t('0 fixture: 013 applied - ck_cfg_kind allows the FIXED row that ends a rotation and a Rotational row without group; 009\'s ck_cfg_type is gone', strpos((string)$ck, "'FIXED'") !== false && strpos((string)$ck, '`shift_group_id` is null') !== false
    && strpos((string)$ck, '`pattern_id` is null or `shift_group_id` is not null') !== false && $ckOld === 0 && cis_scfg_simple_installed($db), $ck);
$SSD = (int)one("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_shift_day'") === 1;
t('0 fixture: 012 applied (att_staff_shift_day, empty)', $SSD && nrows('att_staff_shift_day') === 0);
$ME = (int)one("SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = 'staff_profile_edit.php' AND del = 1 ORDER BY id LIMIT 1");
$MA = (int)one("SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = 'staff_profile_add.php' AND del = 1 ORDER BY id LIMIT 1");
t('0 fixture: the Edit Profile and New Profile menu rows exist and are enabled', $ME > 0 && $MA > 0 && (int)one("SELECT menu_enable FROM basic_admin_menu_tb WHERE id = $ME") === 1 && (int)one("SELECT menu_enable FROM basic_admin_menu_tb WHERE id = $MA") === 1);

$TOKEN = bin2hex(random_bytes(32));
$G = array('empusername_login' => 'shift-test-global', 'empuserauth_login' => 'Global', 'empuserid_login' => '0', 'cis_plock_csrf' => $TOKEN);
$UID = array('edit' => 99001, 'none' => 99002, 'zero' => 99003, 'add' => 99004);
$L = function ($k) use ($UID, $TOKEN) { return array('empusername_login' => 'shift-test-limit-' . $k, 'empuserauth_login' => 'Limit', 'empuserid_login' => (string)$UID[$k], 'cis_plock_csrf' => $TOKEN); };
t('0 fixture: test user ids are unused', (int)one('SELECT COUNT(*) FROM authentication_tb WHERE user_id IN (' . implode(',', $UID) . ')') === 0);
function apiAt($script, $sess, $method, array $params)
{
    $o = array('session' => $sess);
    if ($method === 'POST') $o['post'] = $params; else $o['get'] = $params;
    $raw = app_run($script, $o);
    $j = json_decode($raw, true);
    return is_array($j) ? $j + array('raw' => $raw) : array('ok' => null, 'code' => 'NOT_JSON', 'raw' => substr($raw, 0, 300));
}
$API = 'att_staff_shift_cfg_more.php';
$post = function ($sess, $action, array $p = array(), $csrf = true) use ($TOKEN, $API) { $p['action'] = $action; if ($csrf) $p['csrf_token'] = $TOKEN; return apiAt($API, $sess, 'POST', $p); };
$get = function ($sess, $action, array $p = array()) use ($API) { $p['action'] = $action; return apiAt($API, $sess, 'GET', $p); };
$sm = function ($action, array $p) use ($G, $TOKEN) { $p['action'] = $action; $p['csrf_token'] = $TOKEN; return apiAt('att_shift_master_more.php', $G, 'POST', $p); };
$gp = function ($action, array $p) use ($G, $TOKEN) { $p['action'] = $action; $p['csrf_token'] = $TOKEN; return apiAt('att_shift_group_more.php', $G, 'POST', $p); };
$pp = function ($action, array $p) use ($G, $TOKEN) { $p['action'] = $action; $p['csrf_token'] = $TOKEN; return apiAt('att_shift_pattern_more.php', $G, 'POST', $p); };
function shift($code) { $r = rowsOf("SELECT * FROM att_shift_master WHERE shift_code = '" . esc($code) . "'"); return $r ? $r[0] : null; }
function grp($code) { $r = rowsOf("SELECT * FROM att_shift_group WHERE group_code = '" . esc($code) . "'"); return $r ? $r[0] : null; }
function pat($code) { $r = rowsOf("SELECT * FROM att_shift_pattern WHERE pattern_code = '" . esc($code) . "'"); return $r ? $r[0] : null; }
function cfgs($pk) { return rowsOf('SELECT * FROM att_staff_schedule_cfg WHERE staff_pk = ' . (int)$pk . ' ORDER BY effective_from'); }
$maxLog = (int)one('SELECT COALESCE(MAX(id), 0) FROM log_tb');
function logs_since($id) { return rowsOf('SELECT id, log_page, log_operation, log_status, log_description, log_username FROM log_tb WHERE id > ' . (int)$id . " AND log_username LIKE 'shift-test-%' ORDER BY id"); }
function clogs_since($id) { return array_values(array_filter(logs_since($id), function ($x) { return in_array($x['log_page'], array('staff_profile_edit.php', 'staff_profile_add.php'), true) && strpos($x['log_operation'], 'hift configuration') !== false; })); }
function last_log() { return (int)one('SELECT COALESCE(MAX(id), 0) FROM log_tb'); }
function audit_since($id) { return rowsOf('SELECT * FROM att_shift_audit_log WHERE id > ' . (int)$id . " AND entity = 'CFG' ORDER BY id"); }
function last_audit() { return (int)one('SELECT COALESCE(MAX(id), 0) FROM att_shift_audit_log'); }

$PROTECT = array('staff_profile_tb', 'staff_designation_tb', 'staff_education_tb', 'staff_experience_tb', 'staff_ecurricular_tb', 'staff_award_tb', 'staff_dept_master', 'edu_setup_tb',
    'staff_att_time', 'staff_att_auth', 'staff_att_working', 'staff_hroster', 'staff_hroster_config', 'calendar_tb', 'basic_setup_payroll_tb', 'staff_payroll_tb', 'staff_payroll_log', 'salary_tb',
    'att_period_lock', 'att_period_lock_log', 'att_defaulter', 'att_leave_request', 'att_permission_request', 'web_account_setup', 'basic_admin_menu_tb', 'authentication_tb', 'punchtimedetails_20263');
$sum0 = checksums($PROTECT);
$gitClean = function ($files) use ($root) { $o = shell_exec('git -C ' . escapeshellarg($root) . ' status --porcelain -- ' . implode(' ', array_map('escapeshellarg', $files))); return trim((string)$o) === ''; };
$FROZEN = array('staff_att_time.php', 'staff_att_time_more.php', 'staff_att_time.js', 'staff_attendance.php', 'payroll_period_lib.php', 'payroll_attendance_lib.php', 'leave_lock_lib.php',
    'att_shift_lib.php', 'att_shift_master.php', 'att_shift_master_more.php', 'att_shift_group_lib.php', 'att_shift_group_more.php', 'att_shift_pattern_lib.php', 'att_shift_pattern_more.php',
    'database_updates/008_shift_scheduling.sql', 'database_updates/009_shift_groups.sql', 'database_updates/009b_rotation_patterns_menu.sql');
t('0 fixture: attendance / payroll / period / staff_att_time files, migrations 008-009b and the Phase 3 + 4A + 4B code are unchanged (git)', $gitClean($FROZEN));

snapshot('authentication_tb', 'user_id IN (' . implode(',', $UID) . ')');
$audit0 = last_audit();
$NEWCODES = array('CTN-ROT', 'CTN-BAD', 'CTN-REG', 'CTN-CSRF', 'CTN-NOPOL', 'CTN-NOPOLR', 'CTN-P1', 'CTN-P1R', 'CTN-P26', 'CTN-P30', 'CTN-P30R');
$TESTPOL = 'CT test policy';          // temporary test-only payroll policies (payroll_start 1 and 30), created_by shift-test, removed by the clean-up
$cleanup = function () use ($maxLog, $audit0, $NEWCODES) {
    q("DELETE FROM att_staff_shift_day WHERE created_by = 'shift-test'"); q('DELETE FROM att_staff_schedule_cfg'); q('DELETE FROM att_shift_pattern_day'); q('DELETE FROM att_shift_pattern'); q('DELETE FROM att_shift_group_shift'); q('DELETE FROM att_shift_group');
    q('DELETE FROM att_shift_audit_log WHERE id > ' . (int)$audit0);
    q("DELETE FROM att_shift_scope WHERE shift_id IN (SELECT id FROM att_shift_master WHERE shift_code LIKE 'CT-%')"); q("DELETE FROM att_shift_master WHERE shift_code LIKE 'CT-%'");
    $in = "'" . implode("','", $NEWCODES) . "'";
    $ids = array_map('intval', array_column(rowsOf("SELECT id FROM staff_profile_tb WHERE staff_id IN ($in)"), 'id'));
    if ($ids) { $l = implode(',', $ids); foreach (array('staff_designation_tb', 'staff_education_tb', 'staff_experience_tb', 'staff_ecurricular_tb', 'staff_award_tb') as $t) q("DELETE FROM $t WHERE staff_id IN ($l)"); q("DELETE FROM staff_profile_tb WHERE id IN ($l)"); }
    q("DELETE FROM att_period_lock WHERE created_by = 'shift-test'"); q("DELETE FROM staff_payroll_log WHERE generated_by = 'shift-test'");
    q("DELETE FROM basic_setup_payroll_tb WHERE created_by = 'shift-test' AND payroll_type LIKE 'CT test policy%'");
    q('DELETE FROM log_tb WHERE id > ' . (int)$maxLog . " AND log_username LIKE 'shift-test-%'");
};
register_shutdown_function(function () use ($cleanup) { $cleanup(); restore_all(); });
$grant = function ($uid, $menu, $auth) { q("INSERT INTO authentication_tb (user_id, department, menu_id, authentication, created_dt, created_ip, created_by, updated_ip, updated_by, del) VALUES ($uid, 0, $menu, $auth, NOW(), '', 'shift-test', '', '', 1)"); };
$grant($UID['edit'], $ME, 1); $grant($UID['zero'], $ME, 0); $grant($UID['add'], $MA, 1);

// two existing employees (READ only): one on a normal policy, one on a Day Wise policy; each with one current department, a category, joined before the current period
$pickEmp = function ($dayWise) use ($TODAY) {
    return rowsOf("SELECT P.id, P.att_category pol, P.job_category cat, (SELECT D.department FROM staff_designation_tb D WHERE D.staff_id = P.id AND D.del = 1 AND D.from_date <= '$TODAY' AND (D.to_date >= '$TODAY' OR D.to_date = '0000-00-00' OR D.to_date IS NULL) LIMIT 1) dept
        FROM staff_profile_tb P JOIN basic_setup_payroll_tb B ON B.id = P.att_category AND B.del = 1 AND B.day_type " . ($dayWise ? '= 1' : '<> 1') . "
        WHERE P.del = 1 AND (P.releaving_date = '0000-00-00' OR P.releaving_date > '$TODAY') AND P.joined_date > '1990-01-01' AND P.joined_date < DATE_SUB('$TODAY', INTERVAL 60 DAY) AND P.job_category REGEXP '^[0-9]+$'
          AND (SELECT COUNT(DISTINCT D.department) FROM staff_designation_tb D WHERE D.staff_id = P.id AND D.del = 1 AND D.from_date <= DATE_SUB('$TODAY', INTERVAL 60 DAY) AND (D.to_date = '0000-00-00' OR D.to_date IS NULL)) = 1
        ORDER BY P.id LIMIT 1");
};
$e1 = $pickEmp(false); $e2 = $pickEmp(true);
t('0 fixture: an employee on a normal policy and one on a Day Wise policy (one current department, a category, joined before the window)', $e1 && $e2);
if (!$e1 || !$e2) { echo "\n$pass passed, $fail failed (no fixture employees)\n"; exit(1); }
$E1 = (int)$e1[0]['id']; $E2 = (int)$e2[0]['id']; $D = (int)$e1[0]['dept']; $C = (int)$e1[0]['cat'];
$DX = (int)one("SELECT id FROM staff_dept_master WHERE del = 1 AND id <> $D AND id <> " . (int)$e2[0]['dept'] . " ORDER BY id LIMIT 1");
$CX = (int)one("SELECT id FROM edu_setup_tb WHERE del = 1 AND category = 'Category' AND id <> $C AND id <> " . (int)$e2[0]['cat'] . " ORDER BY id LIMIT 1");
$PS1 = cis_plock_starts_for_staff($db, array($E1))['starts'][$E1] ?? null;
$W = cis_scfg_window($PS1, $TODAY);
$REF = cis_payroll_month_ref_for_date($TODAY, $PS1);
$P = function ($k) use ($REF, $PS1) { return cis_plock_period_range(date('Y-m-d', strtotime($REF . " +$k month")), $PS1); };   // the k-th payroll period from now
t('0 fixture: the employee\'s own payroll periods resolve through the existing functions (window = current .. current + 3)', $PS1 !== null && $W['from'] === $P(0)[0] && $W['to'] === $P(3)[1] && $W['from'] <= $TODAY, array($PS1, $W));
t('0 fixture: the two employees have no configuration (Regular)', !cfgs($E1) && !cfgs($E2));
// shifts (Shift Master endpoint): distinct times (equivalent active shifts are refused there)
$mk = function ($code, $type, $s, $e, $depts = array(), $cats = array()) use ($sm) { $r = $sm('create', array('shift_code' => $code, 'shift_name' => 'Test ' . $code, 'shift_type' => $type, 'start_time' => $s, 'end_time' => $e, 'break_minutes' => '0', 'dept_ids' => array_map('strval', $depts), 'category_ids' => array_map('strval', $cats))); return (int)($r['data']['shift']['id'] ?? 0); };
$S_GEN = $mk('CT-GEN', 'GENERAL', '09:00', '18:00'); $S_D1 = $mk('CT-D1', 'MORNING', '07:00', '15:00', array($D)); $S_D2 = $mk('CT-D2', 'MORNING', '06:30', '14:30', array($DX));
$S_CAT = $mk('CT-CAT', 'EVENING', '13:00', '21:00', array(), array($CX)); $S_NGT = $mk('CT-NGT', 'NIGHT', '21:30', '06:30');
$mkg = function ($code, $dept, $ids) use ($gp) { $gp('create', array('group_code' => $code, 'group_name' => 'Test ' . $code, 'dept_id' => $dept ? (string)$dept : '')); $g = grp($code); if ($ids) $gp('add_shifts', array('id' => $g['id'], 'row_version' => $g['row_version'], 'shift_ids' => array_map('strval', $ids))); return grp($code); };
$GA = $mkg('CG-A', 0, array($S_GEN, $S_D1, $S_NGT)); $GH = $mkg('CG-H', $DX, array($S_GEN)); $GB = $mkg('CG-B', 0, array($S_D2, $S_CAT)); $GC = $mkg('CG-C', 0, array($S_GEN, $S_D2)); $GI = $mkg('CG-I', 0, array($S_GEN));
$gp('set_active', array('id' => $GI['id'], 'row_version' => $GI['row_version'], 'active' => '0'));
$days14 = array_map('strval', array($S_GEN, $S_GEN, $S_D1, $S_D1, $S_NGT, 'W', 'W', $S_NGT, $S_NGT, $S_GEN, $S_GEN, $S_GEN, 'W', 'W'));
$pp('create', array('pattern_code' => 'CP-A', 'pattern_name' => 'Test CP-A', 'group_id' => (string)$GA['id'], 'cycle_days' => '14', 'days' => $days14));
$pp('create', array('pattern_code' => 'CP-OFF', 'pattern_name' => 'Test CP-OFF', 'group_id' => (string)$GA['id'], 'cycle_days' => '7', 'days' => array_map('strval', array($S_GEN, $S_GEN, $S_GEN, $S_GEN, $S_GEN, 'W', 'W'))));
$pp('create', array('pattern_code' => 'CP-C', 'pattern_name' => 'Test CP-C', 'group_id' => (string)$GC['id'], 'cycle_days' => '7', 'days' => array_map('strval', array($S_D2, $S_GEN, $S_GEN, $S_GEN, $S_GEN, 'W', 'W'))));
$po = pat('CP-OFF'); $pp('set_active', array('id' => $po['id'], 'row_version' => $po['row_version'], 'active' => '0'));
t('0 fixture: shifts, groups and patterns created through their endpoints', $S_GEN && $S_D1 && $S_D2 && $S_CAT && $S_NGT && $GA && $GH && $GB && $GC && (int)grp('CG-I')['is_active'] === 0 && pat('CP-A') && (int)pat('CP-OFF')['is_active'] === 0 && pat('CP-C') && $DX && $CX);
$PA = (int)pat('CP-A')['id']; $POFF = (int)pat('CP-OFF')['id']; $PC = (int)pat('CP-C')['id'];
$state = function ($pk) use ($get, $G) { $r = $get($G, 'get', array('staff_pk' => (string)$pk)); return $r['data']['state'] ?? ''; };
$save = function ($pk, array $f, $sess = null, $st = null) use ($post, $G, $state) { return $post($sess ?: $G, 'save', $f + array('staff_pk' => (string)$pk, 'state' => $st ?? $state($pk))); };
$add = function ($ymd, $n) { return cis_scfg_add_days($ymd, $n); };
$E_CUR = $W['from'];                                       // start of the current payroll period (today or earlier)
$E_N1 = $P(1)[0]; $E_N2 = $P(2)[0]; $E_N3 = $P(3)[0];
$rotA = function ($from, array $extra = array()) { return $extra + array('type' => 'ROTATIONAL', 'effective_from' => $from); };
$reg = function ($from) { return array('type' => 'REGULAR', 'effective_from' => $from); };

/* ================================================================ 1. permissions */
$r = apiAt($API, array(), 'GET', array('action' => 'get', 'staff_pk' => (string)$E1)); t('1a no session: refused (login)', $r['code'] === 'login', $r);
$lg = last_log();
foreach (array('none' => 'without a right', 'zero' => 'with the right switched off', 'add' => 'with only the New Profile right') as $k => $label) {
    $r1 = $get($L($k), 'get', array('staff_pk' => (string)$E1));
    $r2 = $save($E1, $rotA($E_CUR), $L($k), 'x');
    t("1b Limit account $label: read and write refused (denied), nothing written", $r1['code'] === 'denied' && $r2['code'] === 'denied' && !cfgs($E1), array($r1['code'], $r2['code']));
}
t('1b the refusals are logged (Denied)', count(array_filter(logs_since($lg), function ($x) { return $x['log_status'] === 'Denied'; })) === 6);
$r = $get($L('add'), 'options_new', array('dept_id' => (string)$D, 'category_id' => (string)$C, 'policy_id' => (string)$e1[0]['pol']));
$r2 = $get($L('edit'), 'options_new', array('dept_id' => (string)$D));
t('1c options for a new employee need the New Profile right (Edit Profile alone is refused)', $r['ok'] === true && $r2['code'] === 'denied', array($r['code'] ?? '', $r2['code']));
$r = $get($L('edit'), 'get', array('staff_pk' => (string)$E1));
t('1d Limit account with the Edit Profile right: allowed', $r['ok'] === true && $r['data']['rows'] === array() && $r['data']['editable'] === true, $r['code'] ?? '');
q("UPDATE basic_admin_menu_tb SET menu_enable = 0 WHERE id = $ME");
$r1 = $get($L('edit'), 'get', array('staff_pk' => (string)$E1)); $r2 = $get($G, 'get', array('staff_pk' => (string)$E1));
q("UPDATE basic_admin_menu_tb SET menu_enable = 1 WHERE id = $ME");
t('1e Edit Profile menu row disabled: Limit refused (strict), Global allowed', $r1['code'] === 'denied' && $r2['ok'] === true, array($r1['code'], $r2['ok']));
$lg = last_log();
$r = apiAt($API, $G, 'POST', $rotA($E_CUR) + array('action' => 'save', 'csrf_token' => 'x' . $TOKEN, 'staff_pk' => (string)$E1, 'state' => $state($E1)));
$r2 = $post($G, 'save', $rotA($E_CUR) + array('staff_pk' => (string)$E1, 'state' => $state($E1)), false);
t('1f wrong or missing CSRF token: refused (csrf), nothing written, logged Failed', $r['code'] === 'csrf' && $r2['code'] === 'csrf' && !cfgs($E1) && count(array_filter(logs_since($lg), function ($x) { return $x['log_status'] === 'Failed'; })) === 2, array($r['code'], $r2['code']));
foreach (array('save', 'cancel') as $w) { $r = $get($G, $w, array('staff_pk' => (string)$E1)); t("1g '$w' sent with GET: refused (method)", $r['code'] === 'method', $r); }
$r = $post($G, 'get', array('staff_pk' => (string)$E1)); t('1g a read sent with POST: refused (method)', $r['code'] === 'method', $r);
$r = $get($G, 'convert_all'); t('1g unknown action: refused (invalid)', $r['code'] === 'invalid', $r);
$r = $get($G, 'get', array('staff_pk' => '999999')); t('1h unknown employee: not_found', $r['code'] === 'not_found', $r);

/* ================================================================ 2. Regular by default, Rotational */
$g = $get($G, 'get', array('staff_pk' => (string)$E1));
t('2a an employee without configuration is Regular today (attendance timing shown read-only, no row)', ($g['data']['today_kind'] ?? '') === 'REGULAR' && $g['data']['current'] === null && $g['data']['rows'] === array() && is_array($g['data']['att_time']), $g['data']['today_kind'] ?? $g);
$lg = last_log();
$r = $save($E1, $reg($E_CUR));
t('2b Regular for an employee who is already Regular: refused (no_change), no row written', $r['code'] === 'no_change' && !cfgs($E1) && strpos($r['message'], 'already Regular') !== false, $r['code'] ?? $r);
t('2c the refusal is logged (Unsuccessful)', (clogs_since($lg)[0]['log_status'] ?? '') === 'Unsuccessful');
$r = $get($G, 'options', array('staff_pk' => (string)$E1, 'date' => $E_CUR));
$gs = array(); foreach ($r['data']['groups'] ?? array() as $x) $gs[$x['group_code']] = $x;
t('2d options: active groups only, with the shifts available to the employee and the home-department fit; no Shift Master list for Regular', !isset($r['data']['regular']) && isset($gs['CG-A'], $gs['CG-H'], $gs['CG-B']) && !isset($gs['CG-I'])
    && $gs['CG-A']['eligible_shifts'] === 3 && $gs['CG-H']['home_ok'] === 0 && $gs['CG-B']['eligible_shifts'] === 0, array_map(function ($x) { return array($x['eligible_shifts'], $x['home_ok']); }, $gs));
$au = last_audit(); $lg = last_log();
$r = $save($E1, $rotA($E_CUR, array('reason' => 'Lab rotation')));
$c = cfgs($E1);
t('2e Regular -> Rotational: a ROTATIONAL row from the effective date, open-ended, NO group, no pattern, version 1, author, reason', $r['ok'] === true && count($c) === 1 && $c[0]['schedule_type'] === 'ROTATIONAL' && $c[0]['shift_group_id'] === null
    && $c[0]['pattern_id'] === null && $c[0]['effective_from'] === $E_CUR && $c[0]['effective_to'] === null && (int)$c[0]['row_version'] === 1 && $c[0]['created_by'] === 'shift-test-global' && $c[0]['reason'] === 'Lab rotation', array($r['code'] ?? '', $c));
$a = audit_since($au); $l = clogs_since($lg);
t('2f audit: one CFG / CREATE row with the employee, after = the configuration; one log_tb line with the same batch', count($a) === 1 && $a[0]['action'] === 'CREATE' && (int)$a[0]['staff_pk'] === $E1 && (int)$a[0]['entity_id'] === (int)$c[0]['id']
    && (json_decode($a[0]['after_json'], true)['kind'] ?? '') === 'ROTATIONAL' && (json_decode($a[0]['after_json'], true)['group'] ?? 'x') === '' && $a[0]['page'] === 'staff_profile_edit.php'
    && count($l) === 1 && $l[0]['log_status'] === 'Successful' && (json_decode($l[0]['log_description'], true)['batch'] ?? '') === $a[0]['batch_id'], array($a, $l));
$g = $get($G, 'get', array('staff_pk' => (string)$E1));
t('2h get: Rotational is available (013 applied); the message names the new shift type', ($g['data']['rotational_ready'] ?? 0) === 1 && strpos($r['message'] ?? '', 'Rotational (eligible for rotational duty planning)') !== false, $r['message'] ?? '');
t('2g get: today Rotational, history row, state token', ($g['data']['today_kind'] ?? '') === 'ROTATIONAL' && ($g['data']['current']['kind'] ?? '') === 'ROTATIONAL' && count($g['data']['rows']) === 1 && strlen($g['data']['state']) === 32, $g['data']['current'] ?? $g);

/* ================================================================ 3. Rotational without group; Rotational -> Regular keeps planned duties */
$st1 = $state($E1);
$cases = array(
    'a shift group and a rotation pattern' => array('group_id' => (string)$GA['id'], 'pattern_id' => (string)$PA, 'anchor' => cis_scfg_monday($E_N1), 'offset' => '1'),
    'an inactive group' => array('group_id' => (string)$GI['id']),
    'an injected group id' => array('group_id' => '1 OR 1=1', 'pattern_id' => "1'--"),
);
foreach ($cases as $label => $x) { $r = $save($E1, $rotA($E_N1, $x), null, $st1); t("3a Rotational again with $label: the group / pattern input is ignored - refused as already Rotational (no_change), nothing changed", $r['code'] === 'no_change' && strpos($r['message'], 'already Rotational') !== false && count(cfgs($E1)) === 1 && cfgs($E1)[0]['shift_group_id'] === null, $r['code'] ?? $r); }
// planned duties of the Rotational period (Staff Shift / Duty Planning rows) from E_N1 on: they must survive the change to Regular
$SH = (int)one("SELECT id FROM att_shift_master WHERE shift_code = 'CT-GEN'");
foreach (array(0, 1, 2) as $k) q("INSERT INTO att_staff_shift_day (staff_pk, duty_date, day_kind, shift_id, created_dt, created_by) VALUES ($E1, '" . $add($E_N1, $k) . "', " . ($k === 2 ? "'WEEKLY_OFF', NULL" : "'SHIFT', $SH") . ", UTC_TIMESTAMP(), 'shift-test')");
q("INSERT INTO att_staff_shift_day (staff_pk, duty_date, day_kind, shift_id, created_dt, created_by) VALUES ($E1, '" . $add($E_N1, 3) . "', 'CLEARED', NULL, UTC_TIMESTAMP(), 'shift-test')");
$ssd0 = checksums(array('att_staff_shift_day'));
$au = last_audit();
$r = $save($E1, $reg($E_N1) + array('reason' => 'Back to college hours'), null, $st1);
$c = cfgs($E1);
t('3b Rotational -> Regular from the next period: the rotation ends the day before; a FIXED row (no group, no pattern) from the date', $r['ok'] === true && count($c) === 2 && $c[0]['effective_to'] === $add($E_N1, -1)
    && $c[1]['schedule_type'] === 'FIXED' && $c[1]['shift_group_id'] === null && $c[1]['pattern_id'] === null, array($r['code'] ?? '', $c));
t('3c the planned duties from that date are NOT deleted or changed (3 kept, the CLEARED row not counted); the message says so', checksums(array('att_staff_shift_day')) === $ssd0
    && (int)one("SELECT COUNT(*) FROM att_staff_shift_day WHERE staff_pk = $E1") === 4 && strpos($r['message'] ?? '', '3 planned duty date(s) from that date are kept as history (not deleted)') !== false, $r['message'] ?? '');
$a = audit_since($au);
t('3d audit: END (before and after) and CREATE in one batch', count($a) === 2 && $a[0]['action'] === 'END' && $a[1]['action'] === 'CREATE' && $a[0]['batch_id'] === $a[1]['batch_id'] && (json_decode($a[0]['after_json'], true)['to'] ?? '') === $add($E_N1, -1), $a);
q("DELETE FROM att_staff_shift_day WHERE created_by = 'shift-test'");

/* ================================================================ 4. timeline */
$st2 = $state($E1);
$r = $save($E1, $rotA($E_N1), null, $st2);
t('4a a second configuration on the same start date: refused (overlap)', $r['code'] === 'overlap' && count(cfgs($E1)) === 2, $r['code'] ?? $r);
$r = $save($E1, $reg($add($E_N1, -3)), null, $st2);
t('4b a configuration before the latest one: refused (overlap)', $r['code'] === 'overlap', $r['code'] ?? $r);
$r = $save($E1, $reg($add($E_N1, 7)), null, $st2);
t('4c Regular again from a later date while already Regular: refused (no_change)', $r['code'] === 'no_change' && count(cfgs($E1)) === 2, $r['code'] ?? $r);
$r = $post($G, 'cancel', array('staff_pk' => (string)$E1, 'state' => $st2, 'cfg_id' => (string)cfgs($E1)[1]['id'], 'reason' => ''));
t('4d cancelling without a reason: refused (invalid)', $r['code'] === 'invalid' && count(cfgs($E1)) === 2, $r['code'] ?? $r);
$r = $post($G, 'cancel', array('staff_pk' => (string)$E1, 'state' => $st2, 'cfg_id' => (string)cfgs($E1)[0]['id'], 'reason' => 'x'));
t('4e cancelling a configuration that is not the latest: refused (not_cancellable)', $r['code'] === 'not_cancellable', $r['code'] ?? $r);
$au = last_audit();
$r = $post($G, 'cancel', array('staff_pk' => (string)$E1, 'state' => $st2, 'cfg_id' => (string)cfgs($E1)[1]['id'], 'reason' => 'Rota still needed'));
$c = cfgs($E1);
t('4f cancel the latest (future) configuration with a reason: removed; the previous row is reopened (open-ended again)', $r['ok'] === true && count($c) === 1 && $c[0]['effective_to'] === null && $c[0]['pattern_id'] === null, array($r['code'] ?? '', $c));
$a = audit_since($au);
t('4g audit: CANCEL (with the reason) and REOPEN in one batch', count($a) === 2 && $a[0]['action'] === 'CANCEL' && $a[0]['reason'] === 'Rota still needed' && $a[1]['action'] === 'REOPEN' && $a[0]['batch_id'] === $a[1]['batch_id'], $a);
$r = $post($G, 'cancel', array('staff_pk' => (string)$E1, 'state' => $state($E1), 'cfg_id' => (string)$c[0]['id'], 'reason' => 'x'));
t('4h a configuration that already started cannot be cancelled (not_cancellable)', $r['code'] === 'not_cancellable', $r['code'] ?? $r);
$au = last_audit();
$r = $save($E1, $reg($E_N2) + array('reason' => 'Back to day duty'));
$c = cfgs($E1);
t('4i Rotational -> Regular: an explicit FIXED row (no group, no pattern) from the date; the rotation ends the day before', $r['ok'] === true && count($c) === 2 && $c[0]['effective_to'] === $add($E_N2, -1) && $c[1]['schedule_type'] === 'FIXED'
    && $c[1]['shift_group_id'] === null && $c[1]['pattern_id'] === null && $c[1]['effective_to'] === null && $c[1]['reason'] === 'Back to day duty', array($r['code'] ?? '', $c));
$a = audit_since($au);
t('4j audit of the change to Regular: END + CREATE, the new row shown as Regular', count($a) === 2 && (json_decode($a[1]['after_json'], true)['kind'] ?? '') === 'REGULAR' && $a[0]['batch_id'] === $a[1]['batch_id'], $a);
t('4k the message and history call it Regular (existing college attendance working hours)', strpos($r['message'] ?? '', 'Regular (existing college attendance working hours') !== false && ($r['data']['rows'][1]['kind'] ?? '') === 'REGULAR', $r['message'] ?? '');
$r = $save($E1, $reg($add($E_N2, 7)));
t('4l Regular again while already Regular: refused (no_change), no row', $r['code'] === 'no_change' && count(cfgs($E1)) === 2, $r['code'] ?? $r);
$r = $save($E2, $reg($E_CUR));
t('4m Regular for an employee without configuration: refused (no_change), no row', $r['code'] === 'no_change' && !cfgs($E2), $r['code'] ?? $r);
$r = $save($E1, $rotA($E_N3));
$c = cfgs($E1);
t('4n Regular -> Rotational again: Regular -> Rotational -> Regular -> Rotational, every change effective-dated', $r['ok'] === true && count($c) === 3 && $c[1]['effective_to'] === $add($E_N3, -1) && $c[2]['schedule_type'] === 'ROTATIONAL' && $c[2]['effective_from'] === $E_N3, array($r['code'] ?? '', $c));
$r = $save($E1, array('type' => 'FIXED', 'effective_from' => $add($E_N3, 7))); t('4o a third type (FIXED / Time Schedule) is not accepted (invalid)', $r['code'] === 'invalid' && count(cfgs($E1)) === 3, $r['code'] ?? $r);
foreach (array('2026-02-30', '03-11-2026', '') as $bad) { $r = $save($E1, $rotA($bad)); t("4p invalid effective date ($bad): refused (invalid)", $r['code'] === 'invalid', $r['code'] ?? $r); }

/* ================================================================ 5. payroll periods and locks */
$r = $save($E1, $rotA($add($W['from'], -1)));
t('5a a date before the current payroll period of the employee: refused (invalid, names the window)', $r['code'] === 'invalid' && strpos($r['message'], date('d-m-Y', strtotime($W['from']))) !== false, $r['code'] ?? $r);
$r = $save($E1, $rotA($add($W['to'], 1)));
t('5b a date after the third following period: refused (invalid)', $r['code'] === 'invalid', $r['code'] ?? $r);
$lockMonth = date('Y-m-d', strtotime($REF . ' +3 month'));
q("INSERT INTO att_period_lock (lock_month, is_locked, lock_reason, created_dt, created_by, created_ip, updated_dt, updated_by, updated_ip) VALUES ('$lockMonth', 1, 'test', NOW(), 'shift-test', '', NOW(), '', '')");
$r1 = $save($E1, $reg($add($E_N3, 7)));
$r2 = $save($E1, $reg($add($E_N3, 8)));
t('5c a locked payroll month: changes refused for Global too (period_locked)', $r1['code'] === 'period_locked' && $r2['code'] === 'period_locked' && count(cfgs($E1)) === 3 && strpos($r1['message'], 'locked') !== false, array($r1['code'] ?? '', $r2['code'] ?? ''));
q("DELETE FROM att_period_lock WHERE created_by = 'shift-test'");
$closedMonth = date('Y-m-d', strtotime($REF . ' +3 month'));
q("INSERT INTO staff_payroll_log (payroll_type, payroll_month, payroll_complete, generated_by, generated_on, generated_ip, updated_ip, updated_by, del) VALUES ('Salary', '$closedMonth', 1, 'shift-test', NOW(), '', '', '', 1)");
$r = $save($E1, $reg($add($E_N3, 7)));
t('5d a closed payroll month (Payroll Close): refused for Global too (period_locked, "closed")', $r['code'] === 'period_locked' && strpos($r['message'], 'closed') !== false && count(cfgs($E1)) === 3, $r['code'] ?? $r);
q("DELETE FROM staff_payroll_log WHERE generated_by = 'shift-test'");
$r = $save($E1, $reg($add($E_N3, 7)));
$c = cfgs($E1);
t('5e once open again the same request is saved (a FIXED row; the rotation ends the day before)', $r['ok'] === true && count($c) === 4 && $c[3]['schedule_type'] === 'FIXED' && $c[2]['effective_to'] === $add($E_N3, 6), array($r['code'] ?? '', $c[3] ?? null));
try { cis_scfg_validate($db, cis_scfg_staff($db, $E1), array('usable' => false, 'problem' => 'The attendance policy starts its payroll period on day 30: periods cannot be determined safely for every month.') + cis_scfg_policy($db, cis_scfg_staff($db, $E1)), array('type' => 'ROTATIONAL'), $TODAY, false); $k = 'no error'; } catch (CisShiftError $e) { $k = $e->kind; }
t('5f a policy that cannot be placed in periods (payroll_start above 28 / unresolved): refused (period_unresolved)', $k === 'period_unresolved', $k);
$pol = cis_scfg_policy($db, cis_scfg_staff($db, $E1));
t('5g the policy is read through cis_plock_starts_for_staff (no own period arithmetic, no fixed start day)', $pol['payroll_start'] === $PS1 && $pol['usable'] === true && strpos(file_get_contents("$root/att_staff_shift_cfg_lib.php"), "'26'") === false && !preg_match('/payroll_start\s*[=!<>]=?\s*26/', file_get_contents("$root/att_staff_shift_cfg_lib.php")));

/* ================================================================ 6. Day Wise */
$r = $save($E2, $rotA($E_CUR));
t('6a Day Wise policy: Rotational without the acknowledgement is refused (day_wise_ack), nothing written', $r['code'] === 'day_wise_ack' && isset($r['errors']['day_wise_ack']) && !cfgs($E2), $r['code'] ?? $r);
$r = $save($E2, $rotA($E_CUR, array('day_wise_ack' => '1')));
t('6b with the acknowledgement it is saved', $r['ok'] === true && count(cfgs($E2)) === 1, $r['code'] ?? $r);
$g = $get($G, 'get', array('staff_pk' => (string)$E2));
t('6c get reports the Day Wise policy', ($g['data']['policy']['day_wise'] ?? 0) === 1, $g['data']['policy'] ?? null);
$r = $save($E2, $reg($E_N1));
t('6d returning to Regular needs no acknowledgement', $r['ok'] === true && count(cfgs($E2)) === 2 && cfgs($E2)[1]['schedule_type'] === 'FIXED', $r['code'] ?? $r);

/* ================================================================ 7. concurrency */
$st = $state($E1);
$r1 = $save($E1, $rotA($add($E_N3, 14)), null, $st);
$r2 = $save($E1, $reg($add($E_N3, 21)), null, $st);
t('7a two editors with the same state: the first is saved, the second refused (conflict) and changes nothing', $r1['ok'] === true && $r2['code'] === 'conflict' && count(cfgs($E1)) === 5, array($r1['code'] ?? '', $r2['code'] ?? ''));
$r = $save($E1, $rotA($add($E_N3, 21)), null, str_repeat('0', 32));
t('7b a stale or forged state token: refused (conflict)', $r['code'] === 'conflict', $r['code'] ?? $r);
$r = $post($G, 'save', $rotA($add($E_N3, 21)) + array('staff_pk' => (string)$E1));
t('7c no state token: refused (invalid)', $r['code'] === 'invalid', $r['code'] ?? $r);
try { cis_sgrp_exec($db, "INSERT INTO att_staff_schedule_cfg (staff_pk, schedule_type, effective_from, created_dt) VALUES (?, 'FIXED', ?, NOW())", 'is', array($E1, $E_CUR), array(1062 => array('overlap', 'dup'))); $k = 'no error'; } catch (CisShiftError $e) { $k = $e->kind; }
t('7d the database refuses a second row for the same employee and start date', $k === 'overlap', $k);

/* ================================================================ 8. allocation eligibility (who the monthly Shift Allocation will list) */
// E1 timeline: Rotational E_CUR .. E_N2-1 | Regular E_N2 .. E_N3-1 | Rotational E_N3 .. +6 | Regular +7 .. +13 | Rotational from +14
$probe = array($add($E_CUR, -1) => false, $E_CUR => true, $add($E_N2, -1) => true, $E_N2 => false, $add($E_N3, -1) => false, $E_N3 => true, $add($E_N3, 6) => true, $add($E_N3, 7) => false, $add($E_N3, 14) => true);
$got = array(); foreach ($probe as $d => $want) $got[$d] = cis_scfg_is_rotational($db, $E1, $d);
t('8a only the dates of Rotational rows make the employee Rotational; before, between and after them the employee is Regular', $got === $probe, $got);
$noCfg = (int)one('SELECT id FROM staff_profile_tb WHERE del = 1 AND id NOT IN (' . $E1 . ',' . $E2 . ') ORDER BY id LIMIT 1');
t('8b an employee without any configuration row is never Rotational (never listed in Shift Allocation)', cis_scfg_is_rotational($db, $noCfg, $TODAY) === false && cis_scfg_is_rotational($db, $noCfg, $E_N3) === false);
t('8c an employee back on Regular (FIXED row) is not Rotational on those dates', cis_scfg_is_rotational($db, $E2, $E_N1) === false && cis_scfg_is_rotational($db, $E2, $E_CUR) === true);
t('8d the Shift Master usage of a shift is unchanged by configurations (Phase 3 untouched: no configuration column refers to a shift)', cis_shift_usage($db, $S_GEN) === (int)one("SELECT COUNT(*) FROM att_shift_group_shift WHERE shift_id = $S_GEN") + (int)one("SELECT COUNT(*) FROM att_shift_pattern_day WHERE shift_id = $S_GEN"));

/* ================================================================ 9. Shift Groups / Rotation Patterns (earlier configurations with a group) */
$E3 = (int)one('SELECT id FROM staff_profile_tb WHERE del = 1 AND id NOT IN (' . $E1 . ',' . $E2 . ') ORDER BY id LIMIT 1');
q("INSERT INTO att_staff_schedule_cfg (staff_pk, schedule_type, shift_group_id, pattern_id, pattern_anchor, pattern_offset_weeks, effective_from, reason, created_dt, created_by) VALUES ($E3, 'ROTATIONAL', {$GA['id']}, $PA, '" . cis_scfg_monday($E_N1) . "', 0, '$E_N1', 'saved before 013', NOW(), 'shift-test')");
$g3 = $get($G, 'get', array('staff_pk' => (string)$E3));
t('9 an earlier configuration with group and pattern stays valid and counts as Rotational (shown as Rotational, no group fields)', count(cfgs($E3)) === 1 && cis_scfg_is_rotational($db, $E3, $E_N1) === true
    && ($g3['data']['rows'][0]['kind'] ?? '') === 'ROTATIONAL', $g3['data']['rows'] ?? $g3);
$g = grp('CG-A');
$r = $gp('set_active', array('id' => $g['id'], 'row_version' => $g['row_version'], 'active' => '0'));
t('9a Shift Groups: a group used by a current or future Rotational configuration cannot be deactivated (in_use)', $r['code'] === 'in_use' && (int)grp('CG-A')['is_active'] === 1, $r['code'] ?? $r);
$p = pat('CP-A');
$r = $pp('set_active', array('id' => $p['id'], 'row_version' => $p['row_version'], 'active' => '0'));
t('9b Rotation Patterns: a pattern used by a future configuration cannot be deactivated (in_use)', $r['code'] === 'in_use', $r['code'] ?? $r);
$r = $pp('update', array('id' => $p['id'], 'row_version' => $p['row_version'], 'pattern_code' => 'CP-A', 'pattern_name' => 'Test CP-A', 'group_id' => (string)$GC['id'], 'cycle_days' => '14', 'days' => array_map('strval', array_fill(0, 14, $S_GEN))));
t('9c Rotation Patterns: the group of a pattern in use cannot change (in_use)', $r['code'] === 'in_use', $r['code'] ?? $r);
q("DELETE FROM att_staff_schedule_cfg WHERE staff_pk = $E3 AND created_by = 'shift-test'");
$st = $state($E1); $last = cfgs($E1)[4] ?? array('id' => 0);
$r = $post($G, 'cancel', array('staff_pk' => (string)$E1, 'state' => $st, 'cfg_id' => (string)$last['id'], 'reason' => 'stay on the rota'));
t('9d cancelling a future return to Rotational reopens the Regular row', $r['ok'] === true && count(cfgs($E1)) === 4 && cfgs($E1)[3]['effective_to'] === null && cfgs($E1)[3]['schedule_type'] === 'FIXED', $r['code'] ?? $r);

/* ================================================================ 10. New Profile */
$formN = 0;
$addEmp = function ($code, $policy, array $cfg, $csrf = true) use ($G, $TOKEN, $D, $C, $TODAY, &$formN) {
    $p = array('Submit' => 'Submit', 'form_reset' => 'ct' . (++$formN) . bin2hex(random_bytes(4)), 'staff_id' => $code, 'staff_title' => 'Mr', 'staff_name' => 'Shift Test ' . $code, 'staff_initial' => 'T', 'staff_gender' => 'Male',
        'joined_date' => $TODAY, 'subject_specialization' => (string)$D, 'designation' => 'Test', 'job_category' => (string)$C, 'job_type' => 'Full Time', 'attendance' => (string)$policy,
        'e_course_name' => array(), 'ex_institution' => array(), 'extra_curricular_type' => array()) + $cfg;
    $p['csrf_token'] = $csrf ? $TOKEN : 'wrong';
    $html = app_run('staff_profile_add.php', array('session' => $G + array('check_form_submit' => ''), 'post' => $p));
    $pk = (int)one("SELECT id FROM staff_profile_tb WHERE staff_id = '" . esc($code) . "' AND del = 1");
    preg_match('/scfg-add-result">([^<]*)</', $html, $m);
    return array('pk' => $pk, 'html' => $html, 'msg' => html_entity_decode($m[1] ?? '', ENT_QUOTES), 'success' => strpos($html, 'Added Successfully') !== false);
};
$rotNew = array('shcfg_type' => 'ROTATIONAL', 'shcfg_effective_from' => $TODAY, 'shcfg_group_id' => (string)$GA['id'], 'shcfg_reason' => 'New joiner on the rota');     // the group is ignored
$a3 = $addEmp('CTN-REG', $e1[0]['pol'], array('shcfg_type' => 'REGULAR', 'shcfg_group_id' => (string)$GA['id']));
t('10a New Profile with Regular (the default): the employee is created, NO configuration row, no message', $a3['success'] && $a3['pk'] > 0 && !cfgs($a3['pk']) && $a3['msg'] === '', array($a3['pk'], $a3['msg']));
$a6 = $addEmp('CTN-NOPOLR', '', array('shcfg_type' => 'REGULAR'));
t('10b Regular needs no attendance policy: created, no row, no message', $a6['success'] && $a6['pk'] > 0 && !cfgs($a6['pk']) && $a6['msg'] === '', array($a6['pk'], $a6['msg']));
$au = last_audit();
$a1 = $addEmp('CTN-ROT', $e1[0]['pol'], $rotNew);
$c = $a1['pk'] ? cfgs($a1['pk']) : array();
t('10c New Profile with Rotational: the employee is created AND the Rotational configuration (no group) saved from the joining date', $a1['success'] && $a1['pk'] > 0 && count($c) === 1 && $c[0]['schedule_type'] === 'ROTATIONAL' && $c[0]['shift_group_id'] === null && $c[0]['effective_from'] === $TODAY && strpos($a1['msg'], 'Shift configuration saved: Rotational') !== false, array($a1['pk'], $a1['msg'], $c));
$a = audit_since($au);
t('10d its history row names the New Profile page', count($a) === 1 && $a[0]['page'] === 'staff_profile_add.php' && (int)$a[0]['staff_pk'] === $a1['pk'], $a);
$a2 = $addEmp('CTN-BAD', $e1[0]['pol'], array('shcfg_effective_from' => '2026-02-30') + $rotNew);
t('10e an invalid Rotational configuration (invalid effective date): the employee IS created as Regular, no row, a clear message pointing to Edit Profile', $a2['success'] && $a2['pk'] > 0 && !cfgs($a2['pk']) && strpos($a2['msg'], 'was NOT saved') !== false && strpos($a2['msg'], 'Edit Profile') !== false && strpos($a2['msg'], 'Regular') !== false, array($a2['pk'], $a2['msg']));
$a4 = $addEmp('CTN-CSRF', $e1[0]['pol'], $rotNew, false);
t('10f wrong CSRF token: the employee is created (legacy form unchanged), the configuration is refused and reported', $a4['success'] && $a4['pk'] > 0 && !cfgs($a4['pk']) && strpos($a4['msg'], 'expired') !== false, array($a4['pk'], $a4['msg']));
$a5 = $addEmp('CTN-NOPOL', '', $rotNew);
t('10g Rotational without an attendance policy: the employee is created as Regular, the configuration refused; the message says to assign a valid policy through the existing workflow first, then set Rotational in Edit Profile',
    $a5['success'] && $a5['pk'] > 0 && !cfgs($a5['pk']) && strpos($a5['msg'], 'payroll period') !== false && strpos($a5['msg'], 'existing attendance-policy workflow') !== false && strpos($a5['msg'], 'Edit Profile') !== false, array($a5['pk'], $a5['msg']));
$g = $get($G, 'get', array('staff_pk' => (string)$a5['pk']));
t('10h get for that employee: Regular today, not editable, with the reason', $g['ok'] === true && $g['data']['today_kind'] === 'REGULAR' && $g['data']['editable'] === false && $g['data']['policy']['usable'] === false, $g['data']['policy'] ?? $g);
$page = app_run('staff_profile_add.php', array('session' => $G));
$p0 = strpos($page, 'id="scfg"'); $addPanel = $p0 !== false ? substr($page, $p0, 6000) : '';
preg_match_all('/<option value="([A-Z]*)"[^>]*>([^<]*)</', substr($addPanel, 0, strpos($addPanel, '</select>') ?: 0), $mo);
t('10i the New Profile panel offers exactly Regular (preselected) and Rotational, named shcfg_* inputs, the CSRF field and its script; no Shift Master shift list; no PHP error',
    $mo[1] === array('REGULAR', 'ROTATIONAL') && strpos($addPanel, '<option value="REGULAR" selected>Regular – Existing college attendance working hours') !== false && strpos($addPanel, 'scfg-group') === false && strpos($addPanel, 'scfg-pattern') === false && strpos($addPanel, 'name="shcfg_type"') !== false
    && strpos($page, 'name="csrf_token"') !== false && strpos($page, 'att_staff_shift_cfg.js') !== false && strpos($addPanel, 'scfg-shift') === false && !preg_match('/(Fatal error|Uncaught|Parse error)/', $page), $mo[1]);

/* ================================================================ 11. Edit Profile */
$cs = checksums(array('att_staff_schedule_cfg', 'att_shift_audit_log'));
$up = array('Submit' => 'Update', 'form_reset' => 'ctu' . bin2hex(random_bytes(4)), 'st_id' => (string)$a1['pk'], 'staff_id' => 'CTN-ROT', 'staff_title' => 'Mr', 'staff_name' => 'Shift Test CTN-ROT edited', 'staff_initial' => 'T',
    'joined_date' => $TODAY, 'e_course_name' => array(), 'ex_institution' => array(), 'aw_year' => array(), 'extra_curricular_type' => array(), 'search_by' => 'staff_id', 'search_input' => 'CTN-ROT');
$html = app_run('staff_profile_edit.php', array('session' => $G + array('check_form_submit' => ''), 'post' => $up));
t('11a Update Profile on an employee with a configuration: the profile is saved, the configuration and its history are byte-identical', one("SELECT staff_name FROM staff_profile_tb WHERE id = {$a1['pk']}") === 'Shift Test CTN-ROT edited'
    && checksums(array('att_staff_schedule_cfg', 'att_shift_audit_log')) === $cs && !preg_match('/(Fatal error|Uncaught)/', $html), strlen($html));
$html = app_run('staff_profile_edit.php', array('session' => $G + array('check_form_submit' => ''), 'post' => array('search_by' => 'staff_id', 'search_input' => 'CTN-ROT', 'st_id' => (string)$a1['pk'], 'form_reset' => 'cts' . bin2hex(random_bytes(4)))));
$p0 = strpos($html, 'id="scfg"'); $p1 = $p0 !== false ? strpos($html, 'Personal 1', $p0) : false;
$panel = ($p0 !== false && $p1 !== false) ? substr($html, $p0, $p1 - $p0) : '';
t('11b Edit Profile shows the panel after Job Details for the employee, with its script and CSS', $panel !== '' && strpos($html, 'data-staff="' . $a1['pk'] . '"') !== false && strpos($html, 'att_staff_shift_cfg.js') !== false && strpos($html, 'att_staff_shift_cfg.css') !== false
    && strpos($html, 'Job Details') < $p0, strlen($panel));
preg_match_all('/<option value="([A-Z]*)"[^>]*>([^<]*)</', substr($panel, 0, strpos($panel, '</select>') ?: 0), $mo);
t('11c the Edit Profile panel offers exactly Regular and Rotational (after "Choose"), no third type, no Shift Master shift list, no group or pattern field', $mo[1] === array('', 'REGULAR', 'ROTATIONAL')
    && $mo[2][1] === 'Regular – Existing college attendance working hours' && $mo[2][2] === 'Rotational – Eligible for rotational duty planning' && stripos($panel, 'Shift group') === false && stripos($panel, 'Rotation pattern') === false
    && strpos($panel, 'Duties already planned from the effective date are kept (not deleted)') !== false && stripos($panel, 'Fixed') === false && stripos($panel, 'Time Schedule') === false && strpos($panel, 'scfg-shift') === false, $mo[2]);
t('11d the panel\'s inputs have NO name attribute (Update Profile never posts them) and no CSRF field (the token is a data attribute)', $panel !== '' && !preg_match('/\sname="/', $panel) && strpos($panel, 'data-csrf="') !== false, preg_match_all('/\sname="([^"]+)"/', $panel, $mm) ? $mm[1] : array());

/* ================================================================ 12. injection and static checks */
$tab0 = (int)one('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()');
$evil = "x'); DROP TABLE att_staff_schedule_cfg; -- <script>";
$r = $save($E2, $rotA($E_N2, array('day_wise_ack' => '1', 'reason' => $evil)));
t('12a a reason with SQL and HTML characters is stored literally', $r['ok'] === true && cfgs($E2)[2]['reason'] === $evil, $r['code'] ?? $r);
foreach (array(array('get', array('staff_pk' => '1 OR 1=1')), array('options', array('staff_pk' => (string)$E1, 'date' => "2026-11-03' OR '1'='1")), array('history', array('staff_pk' => "1'--"))) as $x) { $r = $get($G, $x[0], $x[1]); t("12b {$x[0]} with an injected parameter: refused (invalid)", $r['code'] === 'invalid', $r['code'] ?? $r); }
t('12c no table created or dropped by any payload', (int)one('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()') === $tab0);
$src = file_get_contents("$root/att_staff_shift_cfg_lib.php") . file_get_contents("$root/att_staff_shift_cfg_more.php");
t('12d static: the new code has no mysqli_query() and builds no SQL from request values', strpos($src, 'mysqli_query(') === false && !preg_match('/(SELECT|INSERT|UPDATE|DELETE)[^;]*\$_(GET|POST|REQUEST)/s', $src));
t('12e static: the panel script writes values with textContent only', !preg_match('/innerHTML|outerHTML|insertAdjacentHTML|document\.write/', file_get_contents("$root/assets/js/att_staff_shift_cfg.js")));
t('12f static: the configuration code never writes staff_att_time, attendance, leave or payroll tables, nor the staff profile', !preg_match('/(INSERT\s+INTO|UPDATE|DELETE\s+FROM)\s+`?(staff_att_|staff_profile_tb|staff_designation|att_leave|att_defaulter|att_permission|staff_payroll|salary|punch|basic_setup_payroll|att_period_lock)/i', $src));
$all4c = $src . file_get_contents("$root/assets/js/att_staff_shift_cfg.js") . file_get_contents("$root/assets/css/att_staff_shift_cfg.css") . file_get_contents("$root/staff_profile_add.php") . file_get_contents("$root/staff_profile_edit.php") . file_get_contents("$root/staff_profile_edit_more.php");
t('12g static: no reference to a regular-shift column or the dropped 010_regular_shift migration; no hospital wording in the Shift Configuration code', stripos($all4c, 'regular_shift') === false && !is_file("$root/database_updates/010_regular_shift.sql")
    && stripos($src . file_get_contents("$root/assets/js/att_staff_shift_cfg.js"), 'hospital') === false);
$h = $get($G, 'history', array('staff_pk' => (string)$E1));
$mine = array_filter(audit_since($audit0), function ($x) use ($E1) { return (int)$x['staff_pk'] === $E1; });
t('12h history: newest first, every recorded change of the employee', ($h['data']['history'][0]['action'] ?? '') === 'REOPEN' && count($h['data']['history']) === count($mine), count($h['data']['history'] ?? array()));

/* ================================================================ 13. audit completeness */
$a = audit_since($audit0);
$byBatch = array(); foreach ($a as $x) $byBatch[$x['batch_id']][] = $x;
$succ = array_filter(clogs_since($maxLog), function ($x) { return $x['log_status'] === 'Successful'; });
$matched = 0; foreach ($succ as $x) { $b = json_decode($x['log_description'], true)['batch'] ?? ''; if (isset($byBatch[$b])) $matched++; }
t('13a every successful configuration change has its history row(s) and exactly one log_tb line with the same batch', count($succ) === count($byBatch) && $matched === count($succ), array(count($succ), count($byBatch), $matched));
t('13b history rows: entity CFG, the employee, action, user, IP, time, page and agent filled', $a && !array_filter($a, function ($x) { return $x['entity'] !== 'CFG' || !$x['staff_pk'] || $x['changed_by'] === '' || $x['changed_ip'] === '' || $x['user_agent'] === '' || !in_array($x['page'], array('staff_profile_edit.php', 'staff_profile_add.php'), true) || !in_array($x['action'], array('CREATE', 'END', 'CANCEL', 'REOPEN'), true); }));
$st = array(); foreach (clogs_since($maxLog) as $x) $st[$x['log_status']] = ($st[$x['log_status']] ?? 0) + 1;
t('13c log_tb: unsuccessful and failed (CSRF) configuration requests are logged too', ($st['Unsuccessful'] ?? 0) > 10 && ($st['Failed'] ?? 0) >= 3, $st);

/* ================================================================ 15. the same employee-specific payroll policy for Regular and Rotational */
// two temporary test-only policies, copied from the fixture employee's policy with only name, payroll_start, day_type and author changed
$cols = array_column(rowsOf("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'basic_setup_payroll_tb' AND COLUMN_NAME <> 'id' ORDER BY ORDINAL_POSITION"), 'COLUMN_NAME');
$mkPol = function ($start) use ($cols, $e1, $db, $TESTPOL) {
    $set = array('payroll_type' => "'" . esc("$TESTPOL $start") . "'", 'payroll_start' => "'" . (int)$start . "'", 'day_type' => '0', 'created_by' => "'shift-test'", 'updated_by' => "'shift-test'");
    $sel = array_map(function ($c) use ($set) { return $set[$c] ?? "`$c`"; }, $cols);
    q('INSERT INTO basic_setup_payroll_tb (`' . implode('`,`', $cols) . '`) SELECT ' . implode(',', $sel) . ' FROM basic_setup_payroll_tb WHERE id = ' . (int)$e1[0]['pol']);
    return (int)mysqli_insert_id($db);
};
$POL1 = $mkPol(1); $POL30 = $mkPol(30);
t('15a fixture: two temporary test-only policies (payroll_start 1 and 30) created in the test database, marked shift-test', $POL1 > 0 && $POL30 > 0 && (int)one("SELECT COUNT(*) FROM basic_setup_payroll_tb WHERE created_by = 'shift-test' AND payroll_type LIKE 'CT test policy%'") === 2
    && one("SELECT payroll_start FROM basic_setup_payroll_tb WHERE id = $POL1") === '1' && one("SELECT payroll_start FROM basic_setup_payroll_tb WHERE id = $POL30") === '30', array($POL1, $POL30));
// test-created employees only (same department and category), Regular by default or Rotational
$p1 = $addEmp('CTN-P1', $POL1, array('shcfg_type' => 'REGULAR'));
$p26 = $addEmp('CTN-P26', $e1[0]['pol'], array('shcfg_type' => 'REGULAR'));
$p1r = $addEmp('CTN-P1R', $POL1, $rotNew);
$p30 = $addEmp('CTN-P30', $POL30, array('shcfg_type' => 'REGULAR'));
$p30r = $addEmp('CTN-P30R', $POL30, $rotNew);
t('15b fixture: five test employees created through New Profile (policies 1, 26, 1, 30, 30)', $p1['pk'] && $p26['pk'] && $p1r['pk'] && $p30['pk'] && $p30r['pk']);
$starts = cis_plock_starts_for_staff($db, array($p1['pk'], $p26['pk'], $p1r['pk'], $p30['pk']))['starts'];
t('15c each employee\'s payroll_start comes from ITS OWN policy through cis_plock_starts_for_staff (1, 26, 1, 30)', ($starts[$p1['pk']] ?? 0) === 1 && ($starts[$p26['pk']] ?? 0) === $PS1 && ($starts[$p1r['pk']] ?? 0) === 1 && ($starts[$p30['pk']] ?? 0) === 30, $starts);
$gw = function ($pk) use ($get, $G) { return $get($G, 'get', array('staff_pk' => (string)$pk))['data'] ?? array(); };
$w1 = $gw($p1['pk']); $w26 = $gw($p26['pk']); $w1r = $gw($p1r['pk']);
$cal = array(date('Y-m-01', strtotime($TODAY)), date('Y-m-t', strtotime($TODAY)));
t('15d payroll_start 1: the employee\'s current period is the calendar month (from the existing functions)', ($w1['window']['current'] ?? null) === $cal && $w1['window']['current'] === cis_plock_period_range(cis_payroll_month_ref_for_date($TODAY, 1), 1), $w1['window'] ?? null);
t('15e the same department, another policy: a different period for the other employee (its own start day), never a common period', ($w26['window']['current'] ?? null) === cis_plock_period_range(cis_payroll_month_ref_for_date($TODAY, $PS1), $PS1)
    && $w26['window']['current'] !== $w1['window']['current'], array($w1['window']['current'] ?? null, $w26['window']['current'] ?? null));
t('15f Regular and Rotational employees on the same policy get the same period and window (shift type does not change the policy)', ($w1['today_kind'] ?? '') === 'REGULAR' && ($w1r['today_kind'] ?? '') === 'ROTATIONAL' && $w1['window'] === $w1r['window'], array($w1['window'] ?? null, $w1r['window'] ?? null));
$c = cfgs($p1r['pk']);
t('15g a Rotational employee on policy 1 was saved from its own window (the joining date inside the current calendar month)', count($c) === 1 && $c[0]['effective_from'] === $TODAY && $TODAY >= $w1r['window']['from'], $c);
$r1 = $save($p1['pk'], $rotA($add($w1['window']['from'], -1)));
$r2 = $save($p1['pk'], $rotA($add($w1['window']['to'], 1)));
$r3 = $save($p1['pk'], $rotA(date('Y-m-01', strtotime($cal[0] . ' +1 month'))));
t('15h policy 1: a date before its calendar-month window or after it is refused; the first day of the next calendar month is accepted', $r1['code'] === 'invalid' && $r2['code'] === 'invalid' && $r3['ok'] === true, array($r1['code'] ?? '', $r2['code'] ?? '', $r3['code'] ?? ''));
// locks follow each employee's own policy: lock the payroll month two months ahead (policy 1: that calendar month; policy 26: 26th .. 25th)
$lm = date('Y-m-01', strtotime($cal[0] . ' +2 month'));
q("INSERT INTO att_period_lock (lock_month, is_locked, lock_reason, created_dt, created_by, created_ip, updated_dt, updated_by, updated_ip) VALUES ('$lm', 1, 'test', NOW(), 'shift-test', '', NOW(), '', '')");
$per1 = cis_plock_period_range($lm, 1); $per26 = cis_plock_period_range($lm, $PS1);
$r1 = $save($p1['pk'], $reg($per1[0]));
$r2 = $save($p26['pk'], $rotA($per26[0]));
q("DELETE FROM att_period_lock WHERE created_by = 'shift-test'");
t('15i a locked payroll month is refused for each employee on the first day of ITS OWN period of that month (policy 1 and policy 26)', $r1['code'] === 'period_locked' && $r2['code'] === 'period_locked' && $per1[0] !== $per26[0], array($r1['code'] ?? '', $r2['code'] ?? '', $per1, $per26));
$w30 = $gw($p30['pk']);
t('15j payroll_start 30: no period is assumed - not editable, no window, the required message', ($w30['policy']['usable'] ?? true) === false && $w30['window'] === null && $w30['editable'] === false && ($w30['policy']['problem'] ?? '') === CIS_SCFG_UNSAFE_PERIOD
    && CIS_SCFG_UNSAFE_PERIOD === 'Payroll period cannot be determined safely. Please contact the administrator.', $w30['policy'] ?? $w30);
$r = $save($p30['pk'], $rotA($TODAY));
t('15k payroll_start 30: saving is refused with the required message, nothing written', $r['code'] === 'period_unresolved' && strpos($r['message'], 'Payroll period cannot be determined safely. Please contact the administrator.') === 0 && !cfgs($p30['pk']), $r['message'] ?? $r);
t('15l payroll_start 30 on New Profile: the employee is created as Regular, the Rotational configuration refused with the required message', $p30r['success'] && !cfgs($p30r['pk'])
    && $p30r['msg'] === 'The employee was added as Regular, but the Rotational configuration was NOT saved: Payroll period cannot be determined safely. Please contact the administrator.', $p30r['msg']);
$o = $get($L('add'), 'options_new', array('dept_id' => (string)$D, 'category_id' => (string)$C, 'policy_id' => (string)$POL30));
$o1 = $get($L('add'), 'options_new', array('dept_id' => (string)$D, 'category_id' => (string)$C, 'policy_id' => (string)$POL1));
t('15m New Profile options: policy 30 shows the required message and no window; policy 1 shows its calendar-month window', ($o['data']['policy']['problem'] ?? '') === CIS_SCFG_UNSAFE_PERIOD && $o['data']['window'] === null
    && ($o1['data']['window']['current'] ?? null) === $cal, array($o['data']['policy'] ?? null, $o1['data']['window'] ?? null));
t('15n Regular employees keep their policy and get no configuration row (policies 26 and 30)', !cfgs($p26['pk']) && !cfgs($p30['pk']) && cis_scfg_is_rotational($db, $p26['pk'], $TODAY) === false, array(count(cfgs($p26['pk'])), count(cfgs($p30['pk']))));
t('15o allocation eligibility does not depend on the policy: the policy-1 Rotational employee is Rotational today, the policy-1 Regular one only from its Rotational date', cis_scfg_is_rotational($db, $p1r['pk'], $TODAY) === true
    && cis_scfg_is_rotational($db, $p1['pk'], $TODAY) === false && cis_scfg_is_rotational($db, $p1['pk'], date('Y-m-01', strtotime($cal[0] . ' +1 month'))) === true);

/* ================================================================ 14. protection and end state */
$others = (int)one('SELECT COUNT(*) FROM att_staff_schedule_cfg WHERE staff_pk NOT IN (' . implode(',', array($E1, $E2)) . ") AND staff_pk NOT IN (SELECT id FROM staff_profile_tb WHERE staff_id LIKE 'CTN-%')");
t('14a no other employee got a configuration row (nobody is converted automatically; Regular creates no row)', $others === 0, $others);
$cleanup(); restore_all();
t('14b end: every row the test created is removed (shift tables empty, test employees and their profile rows gone, test log lines gone)', array_sum(array_map('nrows', array_merge($T9, array('att_shift_master', 'att_shift_scope')))) === 0
    && (int)one("SELECT COUNT(*) FROM staff_profile_tb WHERE staff_id LIKE 'CTN-%'") === 0 && (int)one('SELECT COUNT(*) FROM log_tb WHERE id > ' . (int)$maxLog . " AND log_username LIKE 'shift-test-%'") === 0);
t('14c end: every protected table is back to its checksum (staff_att_time, profiles, payroll, locks, rights and menu included)', checksums($PROTECT) === $sum0, array_keys(array_diff_assoc(checksums($PROTECT), $sum0)));
t('14d attendance / payroll / period / staff_att_time files, migrations 008-009b and the Phase 3 + 4A + 4B code still unchanged (git)', $gitClean($FROZEN));

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
