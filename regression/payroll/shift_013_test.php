<?PHP
/*
 * Regression test: database update 013 (013_simplify_shift_scheduling.sql and its rollback). Needs 008 - 012 and 013 APPLIED and every
 * shift table empty. DISPOSABLE database only (name must end in _test).
 *      php regression/payroll/shift_013_test.php
 *
 * Each file is run in three ways (as staff_shift_rollback_test.php does for 012):
 *   continue  every statement, errors ignored        (interactive SOURCE, mariadb --force, GUI clients that continue after an error)
 *   stop      statement by statement, stop at error  (batch mode: mariadb <db> < file; phpMyAdmin)
 *   multi     one mysqli_multi_query
 *  1 fixture and static checks   2 a Rotational row without group (possible only with 013): the rollback refuses in every mode, nothing changed
 *  3 without such rows: the rollback restores ck_cfg_type and switches on exactly the menu rows 013 switched off; data unchanged; re-run harmless
 *  4 while 013 is rolled back: Rotational cannot be saved (not_installed), the Shift Allocation page says so, the Shift Configuration panel
 *    offers Rotational disabled   5 013 applied in every mode: ck_cfg_kind, menu rows off, data unchanged; re-run harmless; a menu row an
 *    administrator had switched off before is left alone by the rollback   6 013 refuses while 012 is not applied   7 end state
 * The test rows (created_by shift-test) are removed again; existing rows are only read.
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
mysqli_set_charset($db, 'utf8mb4');
q("SET SESSION sql_mode = ''");
date_default_timezone_set('Asia/Kolkata');
$UP = "$root/database_updates/013_simplify_shift_scheduling.sql";
$RB = "$root/database_updates/013_simplify_shift_scheduling_rollback.sql";

/* the statements of an SQL file: comments removed, split at ';' outside quotes */
function sql_statements($sql)
{
    $out = array(); $cur = ''; $n = strlen($sql); $quote = '';
    for ($i = 0; $i < $n; $i++) {
        $c = $sql[$i];
        if ($quote !== '') {
            $cur .= $c;
            if ($c === '\\' && $quote !== '`' && $i + 1 < $n) { $cur .= $sql[++$i]; continue; }
            if ($c === $quote) $quote = '';
            continue;
        }
        if ($c === '-' && substr($sql, $i, 3) === '-- ') { while ($i < $n && $sql[$i] !== "\n") $i++; $cur .= "\n"; continue; }
        if ($c === "'" || $c === '"' || $c === '`') { $quote = $c; $cur .= $c; continue; }
        if ($c === ';') { if (trim($cur) !== '') $out[] = trim($cur); $cur = ''; continue; }
        $cur .= $c;
    }
    if (trim($cur) !== '') $out[] = trim($cur);
    return $out;
}
/* run SQL file $file in mode continue | stop | multi. Returns errors and messages */
function run_sql($file, $mode)
{
    global $db;
    $sql = file_get_contents($file);
    $errs = array(); $msgs = array();
    if ($mode === 'multi') {
        if (mysqli_multi_query($db, $sql)) {
            do { if ($r = mysqli_store_result($db)) { while ($x = mysqli_fetch_row($r)) $msgs[] = (string)$x[0]; mysqli_free_result($r); } } while (mysqli_more_results($db) && mysqli_next_result($db));
        }
        if (mysqli_errno($db)) $errs[] = mysqli_errno($db);
        return array('errors' => $errs, 'messages' => $msgs);
    }
    foreach (sql_statements($sql) as $st) {
        $r = mysqli_query($db, $st);
        if ($r === false) { $errs[] = mysqli_errno($db); if ($mode === 'stop') break; }
        else if ($r instanceof mysqli_result) { while ($x = mysqli_fetch_row($r)) $msgs[] = (string)$x[0]; mysqli_free_result($r); }
    }
    return array('errors' => $errs, 'messages' => $msgs);
}
function has_ck($name) { return (int)one("SELECT COUNT(*) FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_schedule_cfg' AND CONSTRAINT_NAME = '$name'") === 1; }
function menu_state() { $o = array(); foreach (rowsOf("SELECT sub_menu_link, menu_enable, updated_by FROM basic_admin_menu_tb WHERE main_menu_name = 'Shift Scheduling' AND del = 1 ORDER BY sub_menu_order") as $r) $o[$r['sub_menu_link']] = array((int)$r['menu_enable'], $r['updated_by']); return $o; }
function sum($t) { $r = rowsOf("CHECKSUM TABLE `$t` EXTENDED"); return $r[0]['Checksum'] ?? null; }
/* every menu row outside Shift Scheduling, rights, and the shift data tables */
function rest() { return md5(json_encode(array(rowsOf("SELECT * FROM basic_admin_menu_tb WHERE main_menu_name <> 'Shift Scheduling' ORDER BY id"), sum('authentication_tb'), sum('att_shift_schedule_day'), sum('att_staff_shift_day'), sum('att_shift_audit_log')))); }
function is013() { return has_ck('ck_cfg_kind') && !has_ck('ck_cfg_type'); }
function is_old() { return has_ck('ck_cfg_type') && !has_ck('ck_cfg_kind'); }
$OFF = array('att_shift_master.php', 'att_shift_group.php', 'att_shift_pattern.php');
$ON = array('att_shift_allocation.php', 'att_staff_shift.php');
$menu013 = function () use ($OFF, $ON) { $m = menu_state(); foreach ($OFF as $p) if (($m[$p] ?? null) !== array(0, 'migration-013')) return false; foreach ($ON as $p) if (($m[$p][0] ?? 0) !== 1) return false; return true; };
$menuOld = function () use ($OFF, $ON) { $m = menu_state(); foreach (array_merge($OFF, $ON) as $p) if (($m[$p][0] ?? 0) !== 1) return false; foreach ($OFF as $p) if ($m[$p][1] !== 'migration-013-rollback') return false; return true; };
$cleanup = function () { q("DELETE FROM att_staff_schedule_cfg WHERE created_by = 'shift-test'"); };
register_shutdown_function(function () use ($cleanup) { $cleanup(); });

/* ---- 1 fixture ---- */
$ok0 = is013() && $menu013() && (int)one('SELECT COUNT(*) FROM att_staff_schedule_cfg') === 0 && (int)one('SELECT COUNT(*) FROM att_staff_shift_day') === 0;
t('1 fixture: 013 applied (ck_cfg_kind, menu rows off), att_staff_schedule_cfg and att_staff_shift_day empty', $ok0, menu_state());
if (!$ok0) { echo "\n$pass passed, $fail failed (fixture missing: apply 008 - 013 to empty shift tables)\n"; exit(1); }
$up = implode(";\n", sql_statements(file_get_contents($UP))) . ';';
$rb = implode(";\n", sql_statements(file_get_contents($RB))) . ';';
t('1 static: 013 creates, drops and deletes nothing (no CREATE / DROP TABLE / DELETE / TRUNCATE; only the check constraint and menu_enable change)',
    !preg_match('/\b(CREATE\s+TABLE|DROP\s+TABLE|DELETE\s+FROM|TRUNCATE|ADD\s+COLUMN|DROP\s+COLUMN|MODIFY|CHANGE\s+COLUMN)\b/i', $up . $rb)
    && preg_match_all('/^UPDATE `basic_admin_menu_tb`/m', $up) === 1 && preg_match('/SET `menu_enable` = 0, .*`updated_by` = \'migration-013\'/s', $up) === 1);
t('1 static: the rollback switches on only the rows marked by 013 and only after the old constraint is back', preg_match("/WHERE `updated_by` = 'migration-013' AND `menu_enable` = 0 AND `del` = 1 AND @ok013 AND @o013 = 1;/", $rb) === 1);
t('1 static: the new constraint is added before the old one is dropped (the table is never without a type check)', strpos($up, 'ADD CONSTRAINT `ck_cfg_kind`') < strpos($up, 'DROP CONSTRAINT `ck_cfg_type`')
    && strpos($rb, 'ADD CONSTRAINT `ck_cfg_type`') < strpos($rb, 'DROP CONSTRAINT `ck_cfg_kind`'));
$rest0 = rest();
$staff = (int)one('SELECT id FROM staff_profile_tb WHERE del = 1 ORDER BY id LIMIT 1');

/* ---- 2 a Rotational row without group: the rollback refuses ---- */
q("INSERT INTO att_staff_schedule_cfg (staff_pk, schedule_type, effective_from, reason, created_dt, created_by) VALUES ($staff, 'ROTATIONAL', '2099-01-04', '013 test', NOW(), 'shift-test')");
t('2 with 013 a Rotational row without group is accepted by the database', (int)one("SELECT COUNT(*) FROM att_staff_schedule_cfg WHERE created_by = 'shift-test' AND shift_group_id IS NULL") === 1);
$q0 = (int)one("SELECT COUNT(*) FROM att_staff_schedule_cfg WHERE created_by = 'shift-test'");
foreach (array('continue', 'stop', 'multi') as $m) {
    $r = run_sql($RB, $m);
    t("2 [$m] rollback with a Rotational row without group: refused with the guard error (1242) and the message", $r['errors'] === array(1242) && (bool)preg_grep('/^rollback 013 REFUSED: 1 Rotational configuration/', $r['messages']), $r);
    t("2 [$m] nothing changed: ck_cfg_kind kept, menu rows still off, the row kept", is013() && $menu013() && (int)one("SELECT COUNT(*) FROM att_staff_schedule_cfg WHERE created_by = 'shift-test'") === $q0 && rest() === $rest0, menu_state());
}
q("DELETE FROM att_staff_schedule_cfg WHERE created_by = 'shift-test'");
$x = mysqli_query($db, "INSERT INTO att_staff_schedule_cfg (staff_pk, schedule_type, pattern_id, pattern_anchor, effective_from, created_dt, created_by) VALUES ($staff, 'ROTATIONAL', 1, '2099-01-05', '2099-01-04', NOW(), 'shift-test')");
t('2 a rotation pattern still needs its group (ck_cfg_kind refuses a pattern without group)', $x === false && mysqli_errno($db) === 4025 && (int)one("SELECT COUNT(*) FROM att_staff_schedule_cfg WHERE created_by = 'shift-test'") === 0);

/* ---- 3 rollback allowed ---- */
$r = run_sql($RB, 'stop');
t('3 [stop] without such rows: allowed, no error, done', $r['errors'] === array() && in_array('rollback 013: done (ck_cfg_type restored, menu rows switched on again)', $r['messages'], true), $r);
t('3 ck_cfg_type is back, ck_cfg_kind gone; the three menu rows switched on again (marked migration-013-rollback); nothing else changed', is_old() && $menuOld() && rest() === $rest0, menu_state());
$r = run_sql($RB, 'continue');
t('3 re-running the rollback: harmless (no error, nothing else changed)', $r['errors'] === array() && is_old() && $menuOld() && rest() === $rest0, $r);
$x = mysqli_query($db, "INSERT INTO att_staff_schedule_cfg (staff_pk, schedule_type, effective_from, created_dt, created_by) VALUES ($staff, 'ROTATIONAL', '2099-01-04', NOW(), 'shift-test')");
t('3 without 013 the database refuses a Rotational row without group again (ck_cfg_type)', $x === false && mysqli_errno($db) === 4025);

/* ---- 4 the application while 013 is not applied ---- */
require_once $root . '/att_staff_shift_cfg_lib.php';
$GLOBALS['__CIS_MYSQLI'] = $db;
t('4 cis_scfg_simple_installed() reports 013 missing', cis_scfg_simple_installed($db) === false);
$TOKEN = bin2hex(random_bytes(32));
$G = array('empusername_login' => 'shift-test-global', 'empuserauth_login' => 'Global', 'empuserid_login' => '0', 'cis_plock_csrf' => $TOKEN);
$emp = rowsOf("SELECT P.id FROM staff_profile_tb P JOIN basic_setup_payroll_tb B ON B.id = P.att_category AND B.del = 1 AND B.day_type <> 1 AND B.payroll_start REGEXP '^[0-9]+$' AND B.payroll_start + 0 BETWEEN 1 AND 28
    WHERE P.del = 1 AND (P.releaving_date = '0000-00-00' OR P.releaving_date IS NULL OR P.releaving_date > CURDATE()) AND P.joined_date > '1990-01-01' AND P.joined_date < DATE_SUB(CURDATE(), INTERVAL 60 DAY) ORDER BY P.id LIMIT 1");
$E = (int)($emp[0]['id'] ?? 0);
$maxLog = (int)one('SELECT COALESCE(MAX(id), 0) FROM log_tb');
$g = json_decode(app_run('att_staff_shift_cfg_more.php', array('session' => $G, 'get' => array('action' => 'get', 'staff_pk' => (string)$E))), true);
$r = json_decode(app_run('att_staff_shift_cfg_more.php', array('session' => $G, 'post' => array('action' => 'save', 'staff_pk' => (string)$E, 'state' => $g['data']['state'] ?? '', 'type' => 'ROTATIONAL',
    'effective_from' => $g['data']['window']['from'] ?? '', 'csrf_token' => $TOKEN))), true);
t('4 Shift Configuration: Rotational is refused with a clear message (not_installed, 503), nothing written; get reports rotational_ready 0', $E > 0 && ($g['data']['rotational_ready'] ?? 1) === 0
    && ($r['code'] ?? '') === 'not_installed' && strpos($r['message'] ?? '', 'database update 013 has not been applied') !== false && (int)one('SELECT COUNT(*) FROM att_staff_schedule_cfg') === 0, array($g['data']['rotational_ready'] ?? null, $r));
$h = app_run('att_shift_allocation.php', array('session' => $G));
t('4 the Shift Allocation page opens and says that 013 has not been applied', strpos($h, '<title>Shift Allocation</title>') !== false && strpos($h, 'Database update 013 has not been applied') !== false);
q('DELETE FROM log_tb WHERE id > ' . $maxLog . " AND log_username LIKE 'shift-test-%'");

/* ---- 5 apply 013 in every mode ---- */
foreach (array('stop', 'continue', 'multi') as $i => $m) {
    if ($i > 0) { $r = run_sql($RB, 'stop'); t("5 [$m] (rolled back again first)", $r['errors'] === array() && is_old()); }
    $r = run_sql($UP, $m);
    t("5 [$m] 013: allowed, no error, done", $r['errors'] === array() && in_array('migration 013: allowed', $r['messages'], true) && (bool)preg_grep('/^migration 013: done \(ck_cfg_kind present: 1, ck_cfg_type present: 0, menu rows switched off by 013: 3\)/', $r['messages']), $r);
    t("5 [$m] ck_cfg_kind replaces ck_cfg_type; Shift Master / Shift Groups / Rotation Patterns off (marked), Shift Allocation / Staff Shift on; nothing else changed", is013() && $menu013() && rest() === $rest0, menu_state());
}
$r = run_sql($UP, 'continue');
t('5 re-running 013: harmless (no error, nothing else changed)', $r['errors'] === array() && is013() && $menu013() && rest() === $rest0, $r);
// a menu row an administrator had switched off before 013 is not switched on by the rollback
$r = run_sql($RB, 'stop');
q("UPDATE basic_admin_menu_tb SET menu_enable = 0, updated_by = 'admin-test' WHERE sub_menu_link = 'att_shift_pattern.php' AND main_menu_name = 'Shift Scheduling'");
run_sql($UP, 'stop');
$m1 = menu_state();
run_sql($RB, 'stop');
$m2 = menu_state();
t('5 a row already off before 013 is not marked by 013 and stays off after the rollback (only 013\'s own changes are undone)', $m1['att_shift_pattern.php'] === array(0, 'admin-test') && $m2['att_shift_pattern.php'] === array(0, 'admin-test')
    && $m2['att_shift_master.php'][0] === 1 && $m2['att_shift_group.php'][0] === 1, array($m1, $m2));
q("UPDATE basic_admin_menu_tb SET menu_enable = 1, updated_by = 'migration-013-rollback' WHERE sub_menu_link = 'att_shift_pattern.php' AND main_menu_name = 'Shift Scheduling'");
run_sql($UP, 'stop');
t('5 013 applied again', is013() && $menu013());

/* ---- 6 013 refuses without 012 ---- */
$t012 = "$root/database_updates/012_staff_shift_rollback.sql";
$r = run_sql($t012, 'stop');
$gone = (int)one("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_shift_day'") === 0;
run_sql($RB, 'stop');
$before = menu_state();
foreach (array('stop', 'multi') as $m) {
    $r = run_sql($UP, $m);
    t("6 [$m] 013 without 012: refused with the guard error (1242) and the message, nothing changed", $gone && $r['errors'] === array(1242) && (bool)preg_grep('/^migration 013 REFUSED/', $r['messages']) && is_old() && menu_state() === $before, $r);
}
$r = run_sql("$root/database_updates/012_staff_shift.sql", 'multi');
$r2 = run_sql($UP, 'stop');
t('6 012 and 013 applied again', $r['errors'] === array() && $r2['errors'] === array() && is013() && $menu013(), array($r, $r2));

/* ---- 7 end state ---- */
$cleanup();
t('7 end state: 013 applied, no test row left, the configuration and Staff Shift tables empty', is013() && $menu013() && (int)one('SELECT COUNT(*) FROM att_staff_schedule_cfg') === 0
    && (int)one('SELECT COUNT(*) FROM att_staff_shift_day') === 0);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
