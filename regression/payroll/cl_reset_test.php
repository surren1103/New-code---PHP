<?PHP
/*
 * Regression test: the optional CL reset (att_cl_reset + cis_cl_reset_config() / getAvailableLeave() in staff_attendance.php).
 *
 * OFF (no table, no row, disabled, unreadable): every balance - CL, EL, OD, OFF and the monthly figures - is IDENTICAL to the pre-change code
 *   (the baseline is the last commit before this change, read with `git show`, run in a child process).
 * ON: Available CL = max(0, Opening CL (blank = 0) + monthly CL x payroll months STARTED after the reset month - CL taken from the reset month start);
 *   an opening entered before the reset month is ignored until it starts; EL / OD / OFF never change.
 *
 * The real table att_cl_reset is NEVER created here: the migration file is only checked as text, and a COPY of its DDL under the scratch name
 * zz_test_cl_reset is created in the DISPOSABLE test database (the code accepts a zz_test_* table name through CIS_CL_RESET_TABLE for exactly this).
 *
 * Host PHP, DISPOSABLE database only (name must end in _test):   php regression/payroll/cl_reset_test.php
 * Restores every row (and counter) it touches; drops the scratch table.
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
const CLR_BASE_REF = 'c3f948e';          // the commit just before the CL reset change (the old behaviour)
const CLR_SCRATCH = 'zz_test_cl_reset';

$A = (int)one("SELECT id FROM staff_profile_tb WHERE staff_id='10001' AND del=1");   // no opening-balance row
$B = (int)one("SELECT id FROM staff_profile_tb WHERE staff_id='10024' AND del=1");   // opening-balance row (5/8/5)
$C = (int)one("SELECT id FROM staff_profile_tb WHERE staff_id='10201' AND del=1");   // opening-balance row (4/4/4)
if (!$A || !$B || !$C) { fwrite(STDERR, "test employees not found\n"); exit(2); }
$ids = "$A,$B,$C";
$cat = (string)one("SELECT att_category FROM staff_profile_tb WHERE id=$A");
$code = array($A => '10001', $B => '10024', $C => '10201');
$ai = array();
foreach (array('att_leave_request', 'att_leave_request_more', 'att_defaulter', 'att_defaulter_more', 'staff_att_cl') as $tb) $ai[$tb] = (int)one("SELECT AUTO_INCREMENT FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='$tb'");
foreach (array('att_leave_request', 'att_leave_request_more', 'att_defaulter', 'att_defaulter_more') as $tb) snapshot($tb, "staff_id IN ($ids)");
snapshot('staff_att_cl', '1=1');
snapshot('staff_profile_tb', "id IN ($ids)");
snapshot('basic_setup_payroll_tb', "id='$cat'");
$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb");
register_shutdown_function(function () use ($ai) {
    @q('DROP TABLE IF EXISTS ' . CLR_SCRATCH);
    restore_all();
    q("SET SESSION sql_mode=''");
    foreach ($ai as $tb => $n) q("ALTER TABLE $tb AUTO_INCREMENT=$n");
    q("DELETE FROM log_tb WHERE id>" . $GLOBALS['maxLog']);
});

/* ---- the application's own code, in this process ---- */
foreach (array('DB_HOST' => $env['DB_HOST'], 'DB_NAME' => $env['DB_NAME'], 'DB_USER' => $env['DB_USER'], 'DB_PASSWORD' => $env['DB_PASSWORD'], 'DB_PORT' => getenv('DB_PORT') ?: '3306') as $k => $v) { putenv("$k=$v"); $_ENV[$k] = $v; }
putenv('CIS_CL_RESET_TABLE=' . CLR_SCRATCH);                       // children (dashboard, mobile API) inherit it
$_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SERVER['HTTP_USER_AGENT'] = 'clreset-test'; $_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['HTTP_HOST'] = 'localhost';
chdir($root);
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
require_once $root . '/config.php';
if (!defined('CACHE_REFRESH')) define('CACHE_REFRESH', '1');
require_once $root . '/staff_attendance.php';
require_once $root . '/staff_cl_el_lib.php';
require_once $root . '/staff_leave_lib.php';
$app = $GLOBALS['__CIS_MYSQLI'];
function strict($on) { mysqli_report($on ? (MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT) : MYSQLI_REPORT_OFF); }
strict(false);
$GLOBALS['db'] = $db;

/* ---- fixtures and helpers ---- */
$mig = file_get_contents($root . '/migrations/2026-10-13_att_cl_reset.sql');
$ddl = '';
if (preg_match('/CREATE TABLE IF NOT EXISTS `att_cl_reset` \(.*?\) ENGINE=MyISAM[^;]*;/s', $mig, $m)) $ddl = $m[0];
$restLines = array_filter(explode("\n", str_replace($ddl, '', $mig)), function ($l) { return trim($l) !== '' && strpos(ltrim($l), '--') !== 0; });
t('migration: the file contains exactly one executable statement (the CREATE TABLE); the switching examples are comments only', $ddl !== '' && count($restLines) === 0, array_values($restLines));
t('migration: it creates only att_cl_reset, has effective_date, enabled and del, and writes nothing else', strpos($ddl, '`effective_date` date NOT NULL') !== false && strpos($ddl, '`enabled` tinyint(1) NOT NULL DEFAULT 0') !== false && strpos($ddl, '`del`') !== false && !preg_match('/\b(INSERT|UPDATE|DELETE|ALTER|DROP|TRUNCATE)\b/i', $ddl));
t('migration: the REAL table att_cl_reset does not exist in this test database (the migration was not applied)', one("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='att_cl_reset'") == 0);
q('DROP TABLE IF EXISTS ' . CLR_SCRATCH);
q(str_replace('`att_cl_reset`', '`' . CLR_SCRATCH . '`', $ddl));
t('migration: a copy of the DDL under a scratch name is valid on this MariaDB', one("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='" . CLR_SCRATCH . "'") == 1);

function setcfg($date, $enabled = 1, $del = 1) { q('DELETE FROM ' . CLR_SCRATCH); if ($date !== null) q('INSERT INTO ' . CLR_SCRATCH . " (effective_date, enabled, created_by, updated_by, del) VALUES ('$date', $enabled, 'test', 'test', $del)"); cis_cl_reset_config(true); }
function mk($ps = '26', $acad = '01-26', $monthly = '1', $max_od = '5') { return array('academic_start' => $acad, 'payroll_start' => $ps, 'monthly_leave' => $monthly, 'max_od' => $max_od, 'yearly_el' => '7'); }
function av($pk, $asof, $lp = null, $exc = '') { global $cat; strict(true); try { $r = getAvailableLeave($pk, $asof, $lp ?? mk(), '', $exc); } finally { strict(false); } return $r; }
function cl($pk, $asof, $lp = null) { return av($pk, $asof, $lp)['a_cl']; }
function same($a, $b) { return (is_string($a) || is_string($b)) && ($a === 'Unlimited' || $b === 'Unlimited') ? $a === $b : abs((float)$a - (float)$b) < 0.0001; }
function setcomp($pk, $comp) { q("DELETE FROM staff_att_cl WHERE staff_id='$pk'"); if ($comp !== null) q("INSERT INTO staff_att_cl (staff_id, comp_cl, comp_el, comp_od, updated_dt) VALUES ('$pk', '$comp', '', '', NOW())"); }
function add_leave($table, $pk, $date, $cl, $status, $session = 'fullday', $el = '0', $od = '0', $lop = '0')
{
    $pk = (int)$pk;
    if ($table == 'leave') {
        q("INSERT INTO att_leave_request (request_id, staff_id, leave_for, from_date, to_date, l_session, leave_type, status, created_by, del) VALUES (9000, '$pk', 'Self', '$date', '$date', '$session', 'Personal', $status, 'clr-test', 1)");
        $rid = (int)mysqli_insert_id($GLOBALS['db']);
        q("INSERT INTO att_leave_request_more (request_id, staff_id, req_date, r_session, r_att, m_att, cl_days, el_days, od_days, lop_days, off_days, status, created_by, del) VALUES ($rid, '$pk', '$date', '$session', 'CL', 'CL', '$cl', '$el', '$od', '$lop', '0', $status, 'clr-test', 1)");
    } else {
        q("INSERT INTO att_defaulter (request_id, staff_id, leave_type, leave_stype, from_date, to_date, f_session, t_session, status, created_by, del) VALUES (9000, '$pk', 'a', 'Personal', '$date', '$date', '$session', '$session', $status, 'clr-test', 1)");
        $rid = (int)mysqli_insert_id($GLOBALS['db']);
        q("INSERT INTO att_defaulter_more (request_id, staff_id, req_date, r_session, m_att, e_att, cl_days, el_days, od_days, lop_days, off_days, status, created_by, del) VALUES ($rid, '$pk', '$date', '$session', 'CL', 'CL', '$cl', '$el', '$od', '$lop', '0', $status, 'clr-test', 1)");
    }
    return $rid;
}
function wipe($pk) { q("DELETE FROM att_leave_request_more WHERE staff_id='$pk'"); q("DELETE FROM att_leave_request WHERE staff_id='$pk'"); q("DELETE FROM att_defaulter_more WHERE staff_id='$pk'"); q("DELETE FROM att_defaulter WHERE staff_id='$pk'"); }
foreach (array($A, $B, $C) as $pk) wipe($pk);
setcomp($A, null);
q("UPDATE staff_profile_tb SET joined_date='2025-01-01' WHERE id=$A");
$E0 = '2026-10-12';          // configured reset date: inside the payroll month 26 Sep - 25 Oct, so the reset month starts 26 Sep 2026 (payroll start 26)

/* ===== 1. helpers: alignment of the effective date to a policy's payroll month ===== */
t('alignment: payroll start 26 -> the reset month starts 26 Sep 2026', cis_cl_reset_start($E0, '26') === '2026-09-26');
t('alignment: payroll start 1 -> 1 Oct, 15 -> 15 Sep, blank -> 1 Oct', cis_cl_reset_start($E0, '1') === '2026-10-01' && cis_cl_reset_start($E0, '15') === '2026-09-15' && cis_cl_reset_start($E0, '') === '2026-10-01');
t('alignment: the reset date on the payroll start day itself belongs to that month', cis_cl_reset_start('2026-10-26', '26') === '2026-10-26' && cis_cl_reset_start('2026-10-25', '26') === '2026-09-26');
t('alignment: month index follows the payroll month, not the calendar month', cis_cl_payroll_label('2026-10-12', '26') === 2026 * 12 + 9 && cis_cl_payroll_label('2026-10-26', '26') === 2026 * 12 + 10 && cis_cl_payroll_label('2026-10-12', '1') === 2026 * 12 + 10 && cis_cl_payroll_label('2026-10-12', '31') === 2026 * 12 + 9);

/* ===== 2. configuration: absent / disabled / unreadable = old behaviour ===== */
$probe = array(array($A, '2026-10-12'), array($B, '2026-10-12'), array($C, '2026-10-26'), array($A, '2026-07-31'), array($B, '2027-01-26'));
setcfg(null);
$off = array(); foreach ($probe as $p) $off[] = av($p[0], $p[1]);
t('config: an empty table = reset off (the same numbers as with no table)', cis_cl_reset_config() === null);
putenv('CIS_CL_RESET_TABLE=zz_test_table_that_does_not_exist'); cis_cl_reset_config(true);
$miss = array(); foreach ($probe as $p) $miss[] = av($p[0], $p[1]);
t('config: a MISSING table (exceptions on, as in production) = reset off, no error, identical balances', cis_cl_reset_config() === null && $miss == $off);
strict(false); cis_cl_reset_config(true);
t('config: a missing table with mysqli exceptions off = reset off too', cis_cl_reset_config() === null);
putenv('CIS_CL_RESET_TABLE=att_cl_reset'); cis_cl_reset_config(true);
t('config: a table name that is not a zz_test_* scratch name is ignored: the real name att_cl_reset is read (absent here = off)', cis_cl_reset_config() === null);
putenv('CIS_CL_RESET_TABLE=users; DROP TABLE x'); cis_cl_reset_config(true);
t('config: a malicious table name is ignored (falls back to att_cl_reset)', cis_cl_reset_config() === null);
putenv('CIS_CL_RESET_TABLE=' . CLR_SCRATCH);
setcfg($E0, 0);
t('config: enabled=0 = reset off, identical balances', cis_cl_reset_config() === null && array_map(function ($p) { return av($p[0], $p[1]); }, $probe) == $off);
setcfg($E0, 1, 0);
t('config: a row with del=0 is ignored', cis_cl_reset_config() === null);
q('DELETE FROM ' . CLR_SCRATCH); q('INSERT INTO ' . CLR_SCRATCH . " (effective_date, enabled, created_by, updated_by) VALUES ('$E0', 1, 't', 't')"); q('INSERT INTO ' . CLR_SCRATCH . " (effective_date, enabled, created_by, updated_by) VALUES ('$E0', 0, 't', 't')"); cis_cl_reset_config(true);
t('config: the NEWEST row decides (a later disabled row switches it off)', cis_cl_reset_config() === null);
q('INSERT INTO ' . CLR_SCRATCH . " (effective_date, enabled, created_by, updated_by) VALUES ('$E0', 1, 't', 't')"); cis_cl_reset_config(true);
t('config: a newer enabled row switches it on', cis_cl_reset_config() === array('date' => $E0));
q("SET SESSION sql_mode=''"); q('DELETE FROM ' . CLR_SCRATCH); q('INSERT INTO ' . CLR_SCRATCH . " (effective_date, enabled, created_by, updated_by) VALUES ('0000-00-00', 1, 't', 't')"); cis_cl_reset_config(true);
t('config: a zero / impossible date never switches it on', cis_cl_reset_config() === null);

/* ===== 3. zero at the reset, opening, monthly accrual ===== */
setcomp($A, null); setcfg($E0, 1);
$z = array('2026-10-12' => 0, '2026-09-26' => 0, '2026-10-25' => 0, '2026-10-26' => 1, '2026-11-25' => 1, '2026-11-26' => 2, '2026-12-26' => 3, '2027-01-25' => 3);
foreach ($z as $d => $exp) t("reset ON, blank opening, as of $d: Available CL = $exp (zero at the reset month, +1 at each next payroll month start)", same(cl($A, $d), $exp), cl($A, $d));
setcfg(null); $old = cl($A, '2026-09-25'); setcfg($E0, 1);
t('before the reset month the old formula still applies (as of 25 Sep 2026)', same(cl($A, '2026-09-25'), $old) && same($old, 8), array(cl($A, '2026-09-25'), $old));
setcomp($A, '5');
foreach (array('2026-10-12' => 5, '2026-10-25' => 5, '2026-10-26' => 6, '2026-11-26' => 7) as $d => $exp) t("opening 5, as of $d: Available CL = $exp", same(cl($A, $d), $exp), cl($A, $d));
t('an opening entered ahead of the reset does NOT change balances before the reset month (as of 25 Sep: same as with a blank opening)', same(cl($A, '2026-09-25'), 8), cl($A, '2026-09-25'));
setcfg(null);
t('(for contrast) with the reset OFF the same opening 5 feeds the old formula', !same(cl($A, '2026-09-25'), 8), cl($A, '2026-09-25'));
setcfg($E0, 1);
foreach (array('0' => 0, '2.5' => 2.5, '12' => 12, 'abc' => 0, '' => 0) as $o => $exp) { setcomp($A, (string)$o); t("opening '" . $o . "' -> Available CL " . $exp . ' on the reset month', same(cl($A, '2026-10-12'), $exp), cl($A, '2026-10-12')); }
setcomp($A, '5');

/* ===== 4. CL taken before / on / after the reset month; statuses; half days; post-leave ===== */
$days = function () use ($A) { return cl($A, '2026-10-12'); };
add_leave('leave', $A, '2026-09-20', '1', 1); add_leave('leave', $A, '2026-09-25', '1', 1);
t('CL taken BEFORE the reset month (20 and 25 Sep) is not deducted: the opening counts only from the reset month', same($days(), 5), $days());
$r1 = add_leave('leave', $A, '2026-09-26', '1', 1);
t('CL taken ON the first day of the reset month (26 Sep) is deducted', same($days(), 4), $days());
$r2 = add_leave('leave', $A, '2026-10-01', '1', 0);
t('a PENDING CL day is deducted', same($days(), 3), $days());
add_leave('leave', $A, '2026-10-02', '1', 2); add_leave('leave', $A, '2026-10-03', '1', 3);
t('REJECTED and CANCELLED CL days are not deducted', same($days(), 3), $days());
add_leave('leave', $A, '2026-10-05', '0.5', 1, 'forenoon');
t('a half day (0.5) is deducted as 0.5', same($days(), 2.5), $days());
add_leave('post', $A, '2026-10-06', '1', 1);
t('an approved post-leave (att_defaulter) CL day is deducted', same($days(), 1.5), $days());
add_leave('post', $A, '2026-10-07', '1', 2);
t('a rejected post-leave day is not deducted', same($days(), 1.5), $days());
add_leave('leave', $A, '2026-10-26', '1', 1);
t('leave dated after the end of the payroll month is not counted yet (as of 12 Oct)', same($days(), 1.5), $days());
t('... but it is counted once that month is reached (as of 26 Oct: 5 + 1 - 4.5 = 1.5)', same(cl($A, '2026-10-26'), 1.5), cl($A, '2026-10-26'));
q("UPDATE att_leave_request_more SET status=3 WHERE request_id=$r2"); q("UPDATE att_leave_request SET status=3 WHERE id=$r2");
t('cancelling a pending request returns its day', same($days(), 2.5), $days());
for ($i = 0; $i < 12; $i++) add_leave('leave', $A, date('Y-m-d', strtotime("2026-10-08 +$i day")), '1', 1);
t('more leave than the balance leaves 0, never negative', same($days(), 0) && $days() >= 0, $days());
wipe($A);

/* ===== 5. EL and OD (and OFF) are not touched ===== */
add_leave('leave', $A, '2026-03-05', '0', 1, 'fullday', '0', '2'); add_leave('leave', $A, '2026-03-06', '0', 1, 'fullday', '1', '0');
setcfg(null); $e0 = av($A, '2026-10-12'); setcfg($E0, 1); $e1 = av($A, '2026-10-12');
t('EL, OD, OFF and every monthly figure are identical with the reset ON and OFF (leave taken in March counts for OD from the academic start, for EL too)', same($e1['a_el'], $e0['a_el']) && same($e1['a_od'], $e0['a_od']) && same($e1['a_off'], $e0['a_off']) && same($e1['m_el'], $e0['m_el']) && same($e1['m_od'], $e0['m_od']) && same($e1['m_off'], $e0['m_off']) && same($e1['m_cl'], $e0['m_cl']), array($e0, $e1));
t('OD of 5 minus the 2 days taken in March = 3 (a reset that moved OD to the reset month would show 5)', same($e1['a_od'], 3), $e1);
t('EL of 7 minus the 1 day taken in March = 6', same($e1['a_el'], 6), $e1);
wipe($A);

/* ===== 6. payroll start days 1, 15, 26, 31 ===== */
setcomp($A, null); setcfg($E0, 1);
$grid = array(
    '1'  => array('2026-10-12' => 0, '2026-10-31' => 0, '2026-11-01' => 1, '2026-12-01' => 2),
    '15' => array('2026-10-12' => 0, '2026-10-14' => 0, '2026-10-15' => 1, '2026-11-15' => 2),
    '26' => array('2026-10-12' => 0, '2026-10-25' => 0, '2026-10-26' => 1, '2026-11-26' => 2),
    '31' => array('2026-10-12' => 0, '2026-10-30' => 0, '2026-10-31' => 1, '2026-11-12' => 1, '2026-12-12' => 2),
);
foreach ($grid as $ps => $cases) foreach ($cases as $d => $exp) t("payroll start $ps, blank opening, as of $d: Available CL = $exp", same(cl($A, $d, mk($ps, '01-26')), $exp), cl($A, $d, mk($ps, '01-26')));
setcomp($A, '4');
t('payroll start 15 with opening 4: 4 on the reset month, 5 from 15 Oct', same(cl($A, '2026-10-12', mk('15', '01-26')), 4) && same(cl($A, '2026-10-15', mk('15', '01-26')), 5));
add_leave('leave', $A, '2026-09-14', '1', 1); add_leave('leave', $A, '2026-09-15', '1', 1);
t('payroll start 15: leave on 14 Sep (before the reset month 15 Sep) is ignored, on 15 Sep is deducted', same(cl($A, '2026-10-12', mk('15', '01-26')), 3), cl($A, '2026-10-12', mk('15', '01-26')));
wipe($A); setcomp($A, null);

/* ===== 7. late joiners and the academic year ===== */
setcfg($E0, 1);
foreach (array('2026-03-10' => 'on', '2026-09-10' => 'on', '2026-10-05' => 'off') as $join => $mode) {
    q("UPDATE staff_profile_tb SET joined_date='$join' WHERE id=$A");
    setcomp($A, '3'); setcfg($E0, 1); $on = cl($A, '2026-10-12'); setcfg(null); $offv = cl($A, '2026-10-12'); setcfg($E0, 1);
    if ($mode === 'on') t("joined $join (accrual starts on or before the reset month): the reset applies - opening 3 shows as 3", same($on, 3), array($on, $offv));
    else t("joined $join (accrual starts AFTER the reset month): the old formula is kept - same value as with the reset off", same($on, $offv), array($on, $offv));
}
q("UPDATE staff_profile_tb SET joined_date='2025-01-01' WHERE id=$A");
setcomp($A, '3'); setcfg($E0, 1);
t('academic year: the day before the new year starts the reset still applies (25 Jan 2027: 3 + 3 months = 6)', same(cl($A, '2027-01-25'), 6), cl($A, '2027-01-25'));
$ay_on = cl($A, '2027-01-26'); $ay_el = av($A, '2027-01-26'); setcfg(null); $ay_off = cl($A, '2027-01-26'); setcfg($E0, 1);
t('academic year: from the new academic year (26 Jan 2027) the old formula takes over again (reset ON equals reset OFF)', same($ay_on, $ay_off), array($ay_on, $ay_off));
setcomp($A, null);

/* ===== 8. unlimited policy ===== */
setcfg($E0, 1);
t('unlimited CL policy (-1): Unlimited, as before', cl($A, '2026-10-12', mk('26', '01-26', '-1')) === 'Unlimited' && cl($B, '2026-10-26', mk('26', '01-26', '-1')) === 'Unlimited');
t('monthly CL 0 with the reset ON: only the opening counts', (function () use ($A) { setcomp($A, '2'); $r = same(cl($A, '2026-12-26', mk('26', '01-26', '0')), 2); setcomp($A, null); return $r; })());
t('fractional monthly CL (0.5): +0.5 at each payroll month start', same(cl($A, '2026-11-26', mk('26', '01-26', '0.5')), 1.0));

/* ===== 9. OLD vs NEW for every active employee (baseline = the commit before the change, run in a child process) ===== */
$gitOk = false; $baseSrc = '';
$ref = CLR_BASE_REF;
$o = (string)shell_exec('git -C ' . escapeshellarg($root) . " show $ref:staff_attendance.php 2>&1");
if (strpos($o, 'function getAvailableLeave') !== false && strpos($o, 'cis_cl_reset_config') === false) { $gitOk = true; $baseSrc = $o; }
if (!$gitOk) echo "SKIP old-vs-new comparison: the baseline commit $ref is not available through git here\n";
else {
    $tmp = sys_get_temp_dir() . '/clr_base_' . bin2hex(random_bytes(4)); mkdir($tmp);
    file_put_contents("$tmp/staff_attendance.php", $baseSrc);
    foreach (array('igCache.php', 'staff_attendance_batch_prefetch.php', 'staff_special_day_override_more.php') as $f) if (is_file("$root/$f")) copy("$root/$f", "$tmp/$f");
    file_put_contents("$tmp/child.php", '<?php
$o = json_decode(file_get_contents($argv[1]), true);
chdir($o["dir"]);
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
$GLOBALS["__CIS_MYSQLI"] = mysqli_connect($o["db"][0], $o["db"][1], $o["db"][2], $o["db"][3], (int)$o["db"][4]);
include $o["dir"] . "/staff_attendance.php";
$out = array();
foreach ($o["jobs"] as $j) $out[] = getAvailableLeave($j[0], $j[1], $j[2]);
echo json_encode($out);
');
    $run_old = function ($jobs) use ($tmp, $env) {
        file_put_contents("$tmp/jobs.json", json_encode(array('dir' => $tmp, 'db' => array($env['DB_HOST'], $env['DB_USER'], $env['DB_PASSWORD'], $env['DB_NAME'], getenv('DB_PORT') ?: '3306'), 'jobs' => $jobs)));
        $p = proc_open(array(PHP_BINARY, "$tmp/child.php", "$tmp/jobs.json"), array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes, $tmp);
        $out = stream_get_contents($pipes[1]); stream_get_contents($pipes[2]); proc_close($p);
        return json_decode($out, true);
    };
    $run_new = function ($jobs) { $o = array(); foreach ($jobs as $j) { strict(true); try { $o[] = getAvailableLeave($j[0], $j[1], $j[2]); } finally { strict(false); } } return $o; };
    $fields = array('a_cl', 'a_el', 'a_od', 'a_off', 'm_cl', 'm_el', 'm_od', 'm_off');
    $diff = function ($old, $new, $only = null) use ($fields) { $bad = 0; $first = null; foreach ($old as $i => $r) foreach ($only ?? $fields as $f) { if (!same($r[$f], $new[$i][$f])) { $bad++; $first = $first ?? array($i, $f, $r[$f], $new[$i][$f]); } } return array($bad, $first); };

    $allEmps = array_map(function ($r) { return (int)$r['id']; }, rowsOf("SELECT id FROM staff_profile_tb WHERE del=1 AND (releaving_date>DATE(NOW()) OR releaving_date='0000-00-00') ORDER BY id"));
    $nAct = count($allEmps);
    // some real-looking variety: opening rows, leave of every status, half days, post-leave
    setcomp($A, null); setcomp($B, '5'); setcomp($C, '4');
    add_leave('leave', $B, '2026-09-30', '1', 1); add_leave('leave', $B, '2026-10-08', '0.5', 0, 'forenoon'); add_leave('post', $C, '2026-10-01', '1', 1); add_leave('leave', $C, '2026-02-10', '1', 3);
    $dates = array('2026-07-31', '2026-08-26', '2026-09-25', '2026-09-26', '2026-10-12', '2026-10-26', '2027-01-25', '2027-01-26');
    $jobs = array(); foreach ($allEmps as $pk) foreach ($dates as $d) $jobs[] = array($pk, $d, mk());
    $old = $run_old($jobs);
    foreach (array('absent' => null, 'disabled' => array('2026-10-12', 0)) as $label => $cfgv) {
        if ($cfgv === null) setcfg(null); else setcfg($cfgv[0], $cfgv[1]);
        $new = $run_new($jobs); list($bad, $first) = $diff($old, $new);
        t("OLD vs NEW, reset $label: all $nAct active employees x " . count($dates) . " dates (" . count($jobs) . " balances: CL, EL, OD, OFF and the monthly figures) are IDENTICAL", is_array($old) && count($old) === count($jobs) && $bad === 0, array($bad, $first));
    }
    // matrix of policies for a sample (inactive)
    $sample = array_slice($allEmps, 0, 25); $sample = array_unique(array_merge($sample, array($A, $B, $C)));
    $pols = array(mk('26', '01-26', '1'), mk('1', '04-01', '1'), mk('15', '06-15', '1.5'), mk('31', '01-01', '1'), mk('26', '08-26', '2'), mk('', '', '1'), mk('26', '01-26', '-1'), mk('10', '09-10', '0.5'));
    $jobs2 = array(); foreach ($pols as $lp) foreach ($sample as $pk) foreach ($dates as $d) $jobs2[] = array($pk, $d, $lp);
    $old2 = $run_old($jobs2); setcfg(null); $new2 = $run_new($jobs2); list($bad2, $f2) = $diff($old2, $new2);
    t('OLD vs NEW, reset off: ' . count($jobs2) . ' balances over 8 policies (payroll starts 1/10/15/26/31/blank, academic starts, 0.5 / 1 / 1.5 / 2 monthly, unlimited) are IDENTICAL', count($old2) === count($jobs2) && $bad2 === 0, array($bad2, $f2));
    // reset ON: only CL may differ; EL, OD, OFF and the monthly figures never
    setcfg($E0, 1);
    $new_on = $run_new($jobs); list($bad_other, $f_other) = $diff($old, $new_on, array('a_el', 'a_od', 'a_off', 'm_cl', 'm_el', 'm_od', 'm_off'));
    t('OLD vs NEW, reset ON: for all employees and dates EL, OD, OFF and every monthly figure are still IDENTICAL (only Available CL may change)', $bad_other === 0, array($bad_other, $f_other));
    $new_on2 = $run_new($jobs2); list($bad_other2, $f_other2) = $diff($old2, $new_on2, array('a_el', 'a_od', 'a_off', 'm_cl', 'm_el', 'm_od', 'm_off'));
    t('OLD vs NEW, reset ON, policy matrix: EL, OD, OFF and the monthly figures identical', $bad_other2 === 0, array($bad_other2, $f_other2));
    // the differences, for the report
    $idx = array_flip(array_map(function ($j) { return $j[0] . '|' . $j[1]; }, $jobs));
    $changed = 0; $oldNonzero = 0; $newZero = 0; $dist = array();
    foreach ($allEmps as $pk) { $k = $idx[$pk . '|2026-10-12']; $o1 = $old[$k]['a_cl']; $n1 = $new_on[$k]['a_cl']; if (!same($o1, $n1)) $changed++; if ($o1 > 0) $oldNonzero++; if (same($n1, 0)) $newZero++; $dist[(string)$o1] = ($dist[(string)$o1] ?? 0) + 1; }
    ksort($dist);
    echo "INFO difference summary as of 2026-10-12, reset effective $E0 (reset month starts 2026-09-26), policy payroll start 26 / monthly 1, blank openings except two fixtures:\n";
    echo "INFO   active employees compared: $nAct;   old Available CL > 0 for: $oldNonzero;   new Available CL = 0 for: $newZero;   changed: $changed\n";
    echo "INFO   old Available CL distribution (value: employees): " . json_encode($dist) . "\n";
    t('difference summary: with the reset ON and blank openings the reset month shows 0 for everyone except the fixtures that have an opening', $newZero >= $nAct - 2 && $changed >= $nAct - 3, array($newZero, $changed, $nAct));
    wipe($B); wipe($C);
    foreach (glob("$tmp/*") as $f) @unlink($f); @rmdir($tmp);
}

/* ===== 10. every caller of getAvailableLeave() sees the same balance ===== */
setcomp($A, '5'); setcomp($B, null); setcfg($E0, 1);
$today_asof = '2026-10-12';
$direct = av($A, $today_asof, getLPTime($cat));
$viaBalance = getStaffLeaveBalance($A, $today_asof, getLPTime($cat));
t('dashboard / mobile entry point getStaffLeaveBalance() = getAvailableLeave() CL (policy without the 1-per-month adjustment)', same($viaBalance['a_cl'], $direct['a_cl']), array($viaBalance['a_cl'], $direct['a_cl']));
$adm = cis_clel_available($A, $cat, $today_asof);
t('admin Available CL page (cis_clel_available) shows the same number', same($adm['cl'], $direct['a_cl']), array($adm, $direct['a_cl']));
function web_cl($pk) { global $code; $html = app_run('staff/dashboard.php', array('session' => array('stclguserid_login' => (string)$pk, 'stclgusername_login' => (string)$code[$pk], 'stclgusername_session_id' => '1', 'empuserauth_login' => 'Global'))); return preg_match('#Causal Leave</td>\s*<td[^>]*>\s*<span[^>]*>\s*([^<]*?)\s*</span>#s', $html, $m) ? trim($m[1]) : null; }
function mob_cl($pk) { global $code; $j = json_decode(app_run('mobile_api/staff_leave.php', array('session' => array('stclguserid_login' => (string)$pk, 'stclgusername_login' => (string)$code[$pk], 'stclgusername_session_id' => '1', 'empuserauth_login' => 'Global'))), true); return $j['balance']['casual'] ?? null; }
$today = (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
$expect_today = av($A, $today, getLPTime($cat))['a_cl'];
$w = web_cl($A); $mo = mob_cl($A);
t("reset ON: web dashboard, mobile API and the function agree on today's CL ($expect_today)", $w !== null && $mo !== null && same($w, $expect_today) && same($mo, $expect_today), array($w, $mo, $expect_today));
setcfg(null);
$expect_off = av($A, $today, getLPTime($cat))['a_cl']; $w = web_cl($A); $mo = mob_cl($A);
t("reset switched OFF again: web dashboard, mobile API and the function agree on the old figure ($expect_off) immediately", same($w, $expect_off) && same($mo, $expect_off), array($w, $mo, $expect_off));
setcfg($E0, 1);

/* leave planning (web and mobile use cis_leave_plan) and approval */
$staffRow = cis_leave_staff($db, '10001');
$lpReal = getLPTime($cat);
$TS = strtotime('2026-10-04 12:00:00');
function plan_types($from, $to, $mode = 'moreone')
{
    global $db, $staffRow, $lpReal, $TS;
    $n = cis_leave_normalize(array('kind' => 'Personal', 'mode' => $mode, 'from' => $from, 'to' => $to, 'session' => 'fullday', 'reason' => 't'));
    strict(true); try { $p = cis_leave_plan($db, $staffRow, $lpReal, $n['norm'], $TS); } finally { strict(false); }
    return array_column($p['days'], 'type');
}
setcomp($A, null); setcfg($E0, 1);
t('planning: with the reset ON and a blank opening a new one-day CL request becomes LOP (balance 0)', plan_types('2026-10-14', '', 'lessone') === array('LOP'), plan_types('2026-10-14', '', 'lessone'));
setcomp($A, '1'); setcfg($E0, 1);
t('planning: with opening 1 the first day is CL and the second LOP', plan_types('2026-10-14', '2026-10-15') === array('CL', 'LOP'), plan_types('2026-10-14', '2026-10-15'));
setcomp($A, '5');
t('planning: with opening 5 both days are CL', plan_types('2026-10-14', '2026-10-15') === array('CL', 'CL'), plan_types('2026-10-14', '2026-10-15'));
t('planning: a request in the NEXT payroll month gets that month\'s credit too (opening 1: 28 and 29 Oct both CL = 1 + 1)', (function () { setcomp($GLOBALS['A'], '1'); return plan_types('2026-10-28', '2026-10-29') === array('CL', 'CL'); })(), plan_types('2026-10-28', '2026-10-29'));
setcfg(null); setcomp($A, null);
t('planning with the reset OFF is the old behaviour (policy balance allows CL)', plan_types('2026-10-14', '2026-10-15') === array('CL', 'CL'), plan_types('2026-10-14', '2026-10-15'));
setcfg($E0, 1); setcomp($A, '5');
$rid = add_leave('leave', $A, '2026-10-14', '1', 0);
$with_req = cl($A, '2026-10-14'); $without_req = av($A, '2026-10-14', null, array($rid, ''))['a_cl'];
t('approval: the request being approved is left out of the balance (CL 5 = opening, so CL stays an option); counted it would be 4', same($with_req, 4) && same($without_req, 5), array($with_req, $without_req));
setcomp($A, null);
$without_req0 = av($A, '2026-10-14', null, array($rid, ''))['a_cl'];
t('approval: with a blank opening the approver sees 0, so the approval page offers no CL (it offers CL only when the balance covers the day) and the day can only be approved as LOP / EL / OD', same($without_req0, 0) && !($without_req0 >= 1), $without_req0);
wipe($A);

/* writes: none of the above wrote leave rows; no other code mentions the reset */
t('no leave, attendance or payroll rows were created by the balance functions', (int)one("SELECT COUNT(*) FROM att_leave_request_more WHERE staff_id='$A' OR staff_id='$B' OR staff_id='$C'") === 0);
$mentions = array();
foreach (glob($root . '/*.php') as $f) { $b = basename($f); if (in_array($b, array('staff_attendance.php'), true)) continue; if (strpos(file_get_contents($f), 'cis_cl_reset') !== false || strpos(file_get_contents($f), 'att_cl_reset') !== false) $mentions[] = $b; }
foreach (glob($root . '/{mobile_api,staff,attendance,hostel,student}/*.php', GLOB_BRACE) as $f) if (strpos(file_get_contents($f), 'cis_cl_reset') !== false || strpos(file_get_contents($f), 'att_cl_reset') !== false) $mentions[] = basename(dirname($f)) . '/' . basename($f);
t('only staff_attendance.php knows about the reset: no payroll, LOP, approval, dashboard or mobile file was changed to use it', $mentions === array(), $mentions);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
