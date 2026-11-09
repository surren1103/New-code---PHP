<?PHP
/*
 * Regression test: rollback safety of database update 012 (012_staff_shift_rollback.sql). Needs 008 - 010 and 012 APPLIED and an EMPTY
 * att_staff_shift_day. DISPOSABLE database only (name must end in _test).
 *      php regression/payroll/staff_shift_rollback_test.php
 *
 * The rollback must never remove Staff Shift data that was not confirmed, whatever the client does after an error. The file is run in
 * three ways in one session:
 *   continue  every statement, errors ignored        (interactive SOURCE, mariadb --force, GUI clients that continue after an error)
 *   stop      statement by statement, stop at error  (batch mode: mariadb <db> < file; phpMyAdmin)
 *   multi     one mysqli_multi_query                  (how the other shift tests run SQL files; stops at the first error)
 *  1 fixture   2 populated table, no confirmation: refused in every mode, nothing changed   3 populated: values left in the session by an
 *  earlier run, a wrong confirmation word: refused   4 a row added between the guard and the drop: the table and the menu row are kept
 *  5 empty table: removed in every mode (table and menu row only), 012 applied again   6 re-running after a completed rollback is harmless
 *  7 populated with the confirmation: removed, the confirmation is cleared   8 end state (012 applied, table empty, other rows unchanged)
 * The test row (created_by shift-test) is removed again; existing rows are only read.
 */
require __DIR__ . '/_payroll_test_lib.php';
$root = dirname(__DIR__, 2);
mysqli_set_charset($db, 'utf8mb4');
q("SET SESSION sql_mode = ''");
$RB = "$root/database_updates/012_staff_shift_rollback.sql";
$AP = "$root/database_updates/012_staff_shift.sql";
$CONFIRM = "SET @cis_012_drop_data = 'DROP STAFF SHIFT DATA';";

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
/* run the rollback ($prefix first) in mode continue | stop | multi; $hook(statement) runs after each statement. Returns errors and messages */
function run_rb($mode, $prefix = '', $hook = null)
{
    global $db, $RB;
    $sql = ($prefix !== '' ? $prefix . "\n" : '') . file_get_contents($RB);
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
        if ($hook) $hook($st);
    }
    return array('errors' => $errs, 'messages' => $msgs);
}
function apply012() { global $db, $AP; if (!mysqli_multi_query($db, file_get_contents($AP))) return false; do { if ($r = mysqli_store_result($db)) mysqli_free_result($r); } while (mysqli_more_results($db) && mysqli_next_result($db)); return mysqli_errno($db) === 0; }
function has_table() { return (int)one("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_shift_day'") === 1; }
function menu012() { return one("SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_staff_shift.php' AND created_by = 'migration-012' AND del = 1"); }
function sum($t) { $r = rowsOf("CHECKSUM TABLE `$t` EXTENDED"); return $r[0]['Checksum'] ?? null; }
/* every menu row except 012's, and the 012 row without its id / creation time */
function menu_other() { return md5(json_encode(rowsOf("SELECT * FROM basic_admin_menu_tb WHERE NOT (sub_menu_link = 'att_staff_shift.php' AND created_by = 'migration-012') ORDER BY id"))); }
function menu012_shape() { return rowsOf("SELECT category_id, menu_id, menu_icon, main_menu_name, main_menu_order, sub_menu_name, sub_menu_order, menu_enable, del FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_staff_shift.php'"); }
function add_row() { return q("INSERT INTO att_staff_shift_day (staff_pk, duty_date, day_kind, shift_id, note, created_dt, created_by) VALUES (0, '2099-01-01', 'WEEKLY_OFF', NULL, 'rollback test', UTC_TIMESTAMP(), 'shift-test')"); }
function nrow() { return has_table() ? (int)one('SELECT COUNT(*) FROM att_staff_shift_day') : -1; }

/* ---- 1 fixture ---- */
$ok0 = has_table() && menu012() !== null && nrow() === 0;
t('1 fixture: 012 applied, att_staff_shift_day empty, one Staff Shift menu row', $ok0);
if (!$ok0) { echo "\n$pass passed, $fail failed (fixture missing: apply 008, 009, 009b, 010 and 012 with an empty att_staff_shift_day)\n"; exit(1); }
$static = implode(";\n", sql_statements(file_get_contents($RB))) . ';';     // the statements only, comments removed
t('1 static: the drop and the menu delete are conditional statements, no unconditional DROP / DELETE',
    preg_match_all('/^\s*DROP\s/mi', $static) === 0 && preg_match('/^DELETE FROM `basic_admin_menu_tb` WHERE .* AND @ok012 AND @t012 = 0;$/m', $static) === 1
    && strpos($static, "'DROP TABLE IF EXISTS `att_staff_shift_day`', 'DO 0'") !== false && substr_count($static, "'DROP STAFF SHIFT DATA'") === 1);
$shape0 = menu012_shape(); $other0 = menu_other(); $auth0 = sum('authentication_tb'); $audit0 = (int)one('SELECT COUNT(*) FROM att_shift_audit_log');
$unchanged_rest = function () use ($other0, $auth0, $audit0) { return menu_other() === $other0 && sum('authentication_tb') === $auth0 && (int)one('SELECT COUNT(*) FROM att_shift_audit_log') === $audit0; };

/* ---- 2 populated, no confirmation ---- */
add_row(); $id0 = menu012(); $data0 = sum('att_staff_shift_day');
foreach (array('continue', 'stop', 'multi') as $m) {
    $r = run_rb($m);
    $refusedMsg = (bool)preg_grep('/^rollback 012 REFUSED: 1 rows/', $r['messages']);
    t("2 [$m] populated, no confirmation: refused with the guard error (1242) and the message", $r['errors'] === array(1242) && $refusedMsg, $r);
    t("2 [$m] the table, its row and the menu row are kept; other menu rows, rights and the audit log unchanged",
        has_table() && nrow() === 1 && sum('att_staff_shift_day') === $data0 && menu012() === $id0 && $unchanged_rest());
    if ($m === 'continue') t('2 [continue] the statements after the error ran and reported that nothing was changed', in_array('rollback 012: nothing was changed', $r['messages'], true), $r['messages']);
}

/* ---- 3 stale session values, wrong confirmation word ---- */
$r = run_rb('continue', "SET @n012 = 0, @ok012 = 1, @t012 = 0, @d012 = 'DROP TABLE IF EXISTS `att_staff_shift_day`';");
t('3 values left in the session by an earlier run are not reused: refused, nothing changed', $r['errors'] === array(1242) && nrow() === 1 && menu012() === $id0 && $unchanged_rest(), $r);
foreach (array('drop staff shift data', 'DROP STAFF SHIFT DATA ', 'DROP SHIFT ALLOCATION DATA') as $w) {
    $r = run_rb('continue', "SET @cis_012_drop_data = '$w';");
    t("3 a confirmation that is not exactly the text ('$w'): refused, nothing changed", $r['errors'] === array(1242) && nrow() === 1 && menu012() === $id0 && $unchanged_rest(), $r);
}
foreach (array('continue', 'multi') as $m) {
    $r = run_rb($m, "SET @cis_012_drop_data = NULL;");
    t("3 [$m] a cleared confirmation: refused, nothing changed", $r['errors'] === array(1242) && nrow() === 1 && menu012() === $id0, $r);
}

/* ---- 4 a row added after the guard allowed the run ---- */
q("DELETE FROM att_staff_shift_day WHERE created_by = 'shift-test'");
$r = run_rb('continue', '', function ($st) { if (strpos($st, 'SET @stop012') === 0) add_row(); });
t('4 empty at the guard, a row added before the drop: the table, the row and the menu row are kept', $r['errors'] === array() && has_table() && nrow() === 1 && menu012() === $id0 && $unchanged_rest(), $r);
q("DELETE FROM att_staff_shift_day WHERE created_by = 'shift-test'");

/* ---- 5 empty table: removed in every mode ---- */
foreach (array('continue', 'stop', 'multi') as $m) {
    $r = run_rb($m);
    t("5 [$m] empty table: allowed, no error", $r['errors'] === array() && (bool)preg_grep('/^rollback 012: allowed \(0 rows/', $r['messages']) && in_array('rollback 012: done (table and menu row removed)', $r['messages'], true), $r);
    t("5 [$m] the table and the Staff Shift menu row are removed; other menu rows, rights and the audit log unchanged",
        !has_table() && (int)one("SELECT COUNT(*) FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_staff_shift.php'") === 0 && $unchanged_rest());
    if ($m === 'continue') {
        /* ---- 6 re-run after a completed rollback ---- */
        $r = run_rb('continue');
        t('6 re-running after a completed rollback: no error, nothing changed', $r['errors'] === array() && !has_table() && $unchanged_rest(), $r);
    }
    t("5 [$m] 012 applies again: table, empty, the same menu row (new id)", apply012() && has_table() && nrow() === 0 && menu012() !== null && menu012_shape() === $shape0 && $unchanged_rest());
}

/* ---- 7 populated with the confirmation ---- */
foreach (array('continue', 'multi') as $m) {
    add_row();
    $r = run_rb($m, $CONFIRM);
    t("7 [$m] populated with the confirmation: removed", $r['errors'] === array() && !has_table() && (int)one("SELECT COUNT(*) FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_staff_shift.php'") === 0 && $unchanged_rest(), $r);
    t("7 [$m] the confirmation is cleared at the end", one('SELECT @cis_012_drop_data') === null);
    t("7 [$m] 012 applies again", apply012() && has_table() && nrow() === 0 && menu012_shape() === $shape0);
    add_row();
    $r = run_rb($m);
    t("7 [$m] the next run in the same session without a new confirmation is refused", $r['errors'] === array(1242) && nrow() === 1 && menu012() !== null, $r);
    q("DELETE FROM att_staff_shift_day WHERE created_by = 'shift-test'");
}

/* ---- 8 end state ---- */
t('8 end state: 012 applied, att_staff_shift_day empty, one Staff Shift menu row of the same shape, other rows unchanged',
    has_table() && nrow() === 0 && menu012() !== null && menu012_shape() === $shape0 && $unchanged_rest());
t('8 no test row left', has_table() && (int)one("SELECT COUNT(*) FROM att_staff_shift_day WHERE created_by = 'shift-test'") === 0);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
