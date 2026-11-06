<?PHP
/*
 * Regression test: CL opening balance + automatic monthly credit (cis_cl_baseline() / getAvailableLeave() in staff_attendance.php,
 * CIS_CL_OPENING_DATE = 2026-10-25).
 *
 *   Available CL = max(0, Opening CL (comp_cl = actual balance at the end of 25 Oct 2026; blank or not a number = 0)
 *                         + monthly CL (minimum_leave) x payroll months started after 25 Oct 2026 - pending + approved CL dated after it)
 *   Employees joining after the opening payroll month: from their first accrual month, CL taken from the joining day.
 *   The monthly credit never depends on the opening; an explicitly entered 0 is an opening of zero.
 *
 * Part 1 - the required cases on SYNTHETIC employees / policies / openings / leave held in session TEMPORARY tables that shadow the real ones on
 *          the application's own connection: nothing persistent is written; CHECKSUM of the real tables before = after is asserted.
 * Part 2 - OLD vs NEW for every active employee of the test database (old = BASE_REF, run in a child process, read-only session):
 *          EL, OD, OFF and the monthly figures never change; before the opening payroll month CL never changes for an employee without an
 *          opening; from it on, how far each group moves is reported.
 *
 * Host PHP, DISPOSABLE database only (name must end in _test):   php regression/payroll/cl_opening_baseline_test.php
 */
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
$root = dirname(__DIR__, 2);
const BASE_REF = '60e6caa';                 // the last commit before the baseline change (the old behaviour)
$env = array('DB_HOST' => getenv('DB_HOST') ?: '127.0.0.1', 'DB_NAME' => getenv('DB_NAME') ?: 'cisapp_notif_test', 'DB_USER' => getenv('DB_USER') ?: 'root',
             'DB_PASSWORD' => getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '', 'DB_PORT' => getenv('DB_PORT') ?: '3306');
if (!preg_match('/_test$/', $env['DB_NAME'])) { fwrite(STDERR, "refusing to run against {$env['DB_NAME']}\n"); exit(2); }
chdir($root);
ob_start(); require $root . '/config.php'; ob_end_clean();
require_once $root . '/staff_attendance.php';
date_default_timezone_set('Asia/Kolkata');
$db = $GLOBALS['__CIS_MYSQLI'];
if (mysqli_fetch_row(mysqli_query($db, 'SELECT DATABASE()'))[0] !== $env['DB_NAME']) { fwrite(STDERR, "refusing: connected to another database\n"); exit(2); }

$pass = 0; $fail = 0;
function t($name, $cond, $detail = '') { global $pass, $fail; if ($cond) { $pass++; echo "PASS $name\n"; } else { $fail++; echo "FAIL $name  -> " . (is_string($detail) ? $detail : json_encode($detail)) . "\n"; } }
function q($sql) { $r = mysqli_query($GLOBALS['__CIS_MYSQLI'], $sql); if ($r === false) { fwrite(STDERR, 'SQL error: ' . mysqli_error($GLOBALS['__CIS_MYSQLI']) . " :: $sql\n"); exit(3); } return $r; }
function same($a, $b) { return (is_numeric($a) && is_numeric($b)) ? abs($a - $b) < 0.0001 : (string)$a === (string)$b; }
$REAL = array('basic_setup_payroll_tb', 'staff_profile_tb', 'staff_att_cl', 'att_leave_request_more', 'att_defaulter_more', 'att_leave_request', 'att_defaulter', 'log_tb');
function checksums($t) { $o = array(); foreach ($t as $x) $o[$x] = mysqli_fetch_row(q("CHECKSUM TABLE `$x` EXTENDED"))[1]; return $o; }
$before = checksums($REAL);

t('the opening date is 25 Oct 2026', CIS_CL_OPENING_DATE === '2026-10-25', CIS_CL_OPENING_DATE);

/* ===== Part 2 first (real tables, nothing shadowed yet): OLD vs NEW for every active employee ===== */
$baseSrc = (string)shell_exec('git -C ' . escapeshellarg($root) . ' show ' . BASE_REF . ':staff_attendance.php 2>&1');
if (strpos($baseSrc, 'function getAvailableLeave') === false || strpos($baseSrc, 'cis_cl_baseline') !== false) {
    echo "SKIP old-vs-new comparison: the baseline commit " . BASE_REF . " is not available through git here\n";
} else {
    $tmp = sys_get_temp_dir() . '/clob_base_' . bin2hex(random_bytes(4)); mkdir($tmp);
    file_put_contents("$tmp/staff_attendance.php", $baseSrc);
    foreach (array('igCache.php', 'staff_attendance_batch_prefetch.php', 'staff_special_day_override_more.php') as $f) if (is_file("$root/$f")) copy("$root/$f", "$tmp/$f");
    file_put_contents("$tmp/child.php", '<?php
$o = json_decode(file_get_contents($argv[1]), true);
chdir($o["dir"]);
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
$GLOBALS["__CIS_MYSQLI"] = mysqli_connect($o["db"][0], $o["db"][1], $o["db"][2], $o["db"][3], (int)$o["db"][4]);
mysqli_query($GLOBALS["__CIS_MYSQLI"], "SET SESSION TRANSACTION READ ONLY");
include $o["dir"] . "/staff_attendance.php";
$out = array();
foreach ($o["jobs"] as $j) $out[] = getAvailableLeave($j[0], $j[1], getLPTime($j[2]));
echo json_encode($out);
');
    $emps = array(); $r = q("SELECT p.id, p.staff_id, p.att_category, p.joined_date, c.comp_cl FROM staff_profile_tb p LEFT JOIN staff_att_cl c ON c.staff_id=p.id AND c.del=1 WHERE p.del=1 AND (p.releaving_date>DATE(NOW()) OR p.releaving_date='0000-00-00') ORDER BY p.id");
    while ($x = mysqli_fetch_assoc($r)) $emps[] = $x;
    $dates = array('2026-08-26', '2026-09-25', '2026-09-26', '2026-10-25', '2026-10-26', '2026-11-06', '2026-11-25', '2026-11-26', '2026-12-26', '2027-01-26', '2027-03-10');
    $jobs = array(); foreach ($emps as $e) foreach ($dates as $d) $jobs[] = array((int)$e['id'], $d, $e['att_category']);
    file_put_contents("$tmp/jobs.json", json_encode(array('dir' => $tmp, 'db' => array($env['DB_HOST'], $env['DB_USER'], $env['DB_PASSWORD'], $env['DB_NAME'], $env['DB_PORT']), 'jobs' => $jobs)));
    $p = proc_open(array(PHP_BINARY, "$tmp/child.php", "$tmp/jobs.json"), array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes, $tmp);
    $old = json_decode(stream_get_contents($pipes[1]), true); stream_get_contents($pipes[2]); proc_close($p);
    array_map('unlink', glob("$tmp/*")); rmdir($tmp);
    $new = array(); foreach ($jobs as $j) $new[] = getAvailableLeave($j[0], $j[1], getLPTime($j[2]));
    $other = 0; $nBlank = 0; $blankDiff = 0; $first = null; $grp = array(); $joinerEmps = array();
    foreach ($jobs as $i => $j) {
        foreach (array('a_el', 'a_od', 'a_off', 'm_cl', 'm_el', 'm_od', 'm_off') as $f) if (!same($old[$i][$f], $new[$i][$f])) { $other++; $first = $first ?? array($j, $f, $old[$i][$f], $new[$i][$f]); }
        $e = $emps[intdiv($i, count($dates))];
        $b = $new[$i]['cl_basis'];
        $moved = !same($old[$i]['a_cl'], $new[$i]['a_cl']);
        if ($b === 'legacy') {
            if (trim((string)$e['comp_cl']) === '') { $nBlank++; if ($moved) { $blankDiff++; $first = $first ?? array($j, 'a_cl', $old[$i]['a_cl'], $new[$i]['a_cl']); } }
            continue;
        }
        if ($b === 'joiner') $joinerEmps[$e['staff_id']] = $e['joined_date'];
        $k = $b === 'joiner' ? 'joiner (all dates)' : $b . ' ' . $j[1];
        $grp[$k]['n'] = ($grp[$k]['n'] ?? 0) + 1;
        if ($moved) { $grp[$k]['moved'] = ($grp[$k]['moved'] ?? 0) + 1; $grp[$k]['sum'] = ($grp[$k]['sum'] ?? 0) + ($new[$i]['a_cl'] - $old[$i]['a_cl']); }
    }
    $okOld = is_array($old) && count($old) === count($jobs);
    t('OLD vs NEW: EL, OD, OFF and the monthly CL/EL/OD/OFF figures are IDENTICAL for all ' . count($emps) . ' active employees x ' . count($dates) . ' dates', $okOld && $other === 0, $first);
    t("OLD vs NEW: before the opening payroll month (26 Aug, 25 Sep) CL is IDENTICAL for every employee without an opening ($nBlank balances)", $okOld && $nBlank > 0 && $blankDiff === 0, $first);
    echo "INFO joiners after the opening payroll month: " . json_encode($joinerEmps) . "\n";
    ksort($grp); foreach ($grp as $k => $v) printf("INFO %-30s balances=%4d changed=%4d average change of the changed=%+.2f\n", $k, $v['n'], $v['moved'] ?? 0, ($v['moved'] ?? 0) ? $v['sum'] / $v['moved'] : 0);
}

/* ===== Part 1: synthetic cases on session-only shadow tables ===== */
q("SET SESSION sql_mode=''");                                                  // session only: synthetic rows may omit unrelated columns
$tmpl = (int)mysqli_fetch_row(q("SELECT MIN(id) FROM staff_profile_tb WHERE del=1"))[0];
q("CREATE TEMPORARY TABLE zz_clob_emp AS SELECT * FROM staff_profile_tb WHERE id=$tmpl");    // templates, copied before any shadow exists
q("CREATE TEMPORARY TABLE zz_clob_pol AS SELECT * FROM basic_setup_payroll_tb WHERE id=27");
$SHADOW = array('basic_setup_payroll_tb', 'staff_profile_tb', 'staff_att_cl', 'att_leave_request_more', 'att_defaulter_more');
foreach ($SHADOW as $s) q("CREATE TEMPORARY TABLE `$s` AS SELECT * FROM `$s` WHERE 0");
$pol = function ($id, $ps, $acad, $monthly) {
    q("INSERT INTO basic_setup_payroll_tb SELECT * FROM zz_clob_pol");
    q("UPDATE basic_setup_payroll_tb SET id=$id, payroll_type='CL test $id', payroll_start='$ps', academic_start='$acad', minimum_leave='$monthly', max_leave='3', allow_leave='3', del=1 WHERE payroll_type NOT LIKE 'CL test %'");
};
$pol(27, '26', '01-26', '1');      // Academic Policy as in production
$pol(28, '26', '01-26', '0');      // No Punch as in production
$pol(91, '01', '01-01', '1');      // test only: payroll month = calendar month
$pol(92, '26', '01-26', '-1');     // test only: unlimited CL
$emp = function ($pk, $cat, $joined, $opening = null) {
    q("INSERT INTO staff_profile_tb SELECT * FROM zz_clob_emp");
    q("UPDATE staff_profile_tb SET id=$pk, staff_id='CLOB$pk', att_category='$cat', joined_date='$joined', releaving_date='0000-00-00', del=1 WHERE staff_id NOT LIKE 'CLOB%'");
    if ($opening !== null) q("INSERT INTO staff_att_cl (id, staff_id, comp_cl, comp_el, comp_od, del) VALUES ($pk, '$pk', '$opening', '', '', 1)");
};
$leaveN = 500;
$leave = function ($src, $pk, $date, $cl, $status = 1) use (&$leaveN) {
    $leaveN++; $tb = $src === 'post' ? 'att_defaulter_more' : 'att_leave_request_more';
    q("INSERT INTO $tb (id, request_id, staff_id, req_date, cl_days, el_days, od_days, lop_days, off_days, status, del) VALUES ($leaveN, $leaveN, '$pk', '$date', '$cl', '0', '0', '0', '0', $status, 1)");
    return $leaveN;
};
$bal = function ($pk, $date, $except = '') {
    $cat = mysqli_fetch_row(q("SELECT att_category FROM staff_profile_tb WHERE id=$pk"))[0];
    $a = getAvailableLeave($pk, $date, getLPTime($cat), '', $except);
    return array(is_numeric($a['a_cl']) ? $a['a_cl'] + 0 : $a['a_cl'], $a['cl_basis'], $a);
};
$cl = function ($pk, $date, $except = '') use ($bal) { return $bal($pk, $date, $except)[0]; };

$emp(9101, '27', '2020-01-01', '3');                                   // opening 3, no leave
$emp(9102, '27', '2020-01-01', '3');                                   // opening 3 with leave (added as the dates pass)
$emp(9103, '28', '2020-01-01', '3');                                   // No Punch with an opening
$emp(9104, '27', '2020-01-01');                                        // no opening record
$emp(9105, '27', '2020-01-01', '');                                    // blank opening
$emp(9106, '27', '2020-01-01', '3'); $leave('leave', 9106, '2026-10-28', '0.5'); $leave('post', 9106, '2026-11-28', '0.5');   // half days
$emp(9107, '27', '2020-01-01', '3');
  $leave('leave', 9107, '2026-10-25', '1');                            //   dated ON the opening date: inside the opening, never deducted again
  $leave('leave', 9107, '2026-10-26', '1', 0);                         //   pending: deducted
  $leave('leave', 9107, '2026-10-27', '1', 2);                         //   rejected: not deducted
  $leave('leave', 9107, '2026-10-30', '1', 3);                         //   cancelled: not deducted
  $rqL = $leave('leave', 9107, '2026-11-02', '1');                     //   approved leave request (excluded while it is being edited)
  $rqD = $leave('post', 9107, '2026-11-03', '1');                      //   approved post-leave request
$emp(9108, '27', '2020-01-01', '3');                                   // policy change
$emp(9109, '91', '2020-01-01', '3'); $leave('leave', 9109, '2026-10-28', '0.5');   // calendar-month policy
$emp(9110, '92', '2020-01-01', '3');                                   // unlimited CL
$emp(9111, '27', '2026-11-10');                                        // joined before the 26th, after the opening month
$emp(9112, '27', '2026-11-28');                                        // joined after the 26th
$emp(9113, '27', '2026-10-03');                                        // joined inside the opening payroll month (26 Sep - 25 Oct), before the 26th
$emp(9114, '27', '2026-11-10', '5'); $leave('leave', 9114, '2026-11-15', '1');     // later joiner with an opening typed in (ignored) and leave
$emp(9115, '27', '2026-09-28', '2');                                   // joined in the opening payroll month after the 26th -> uses the opening
$emp(9116, '28', '2020-01-01');                                        // No Punch without opening
$emp(9117, '27', '2020-01-01', '0');                                   // explicit zero opening
$emp(9118, '27', '2020-01-01', '0'); $leave('leave', 9118, '2026-10-24', '1');     // explicit zero + leave inside the opening
$emp(9119, '27', '2020-01-01', '3');                                   // opening 3, 1 CL availed on 5 Nov (added after 26 Oct)
$emp(9120, '27', '2020-01-01', 'abc');                                 // invalid opening value
$emp(9121, '27', '2020-01-01'); $leave('leave', 9121, '2026-10-20', '1'); $leave('leave', 9121, '2026-11-05', '0.5');   // no opening, leave before and after 25 Oct
$emp(9122, '27', '2026-11-10', '');                                    // later joiner with a blank opening

// ---- blank opening: the monthly credit never depends on it
$errs = array();
set_error_handler(function ($no, $str, $file, $line) use (&$errs) { $errs[] = array($no, $str, basename($file), $line); return true; });
$f1 = $bal(9104, '2026-11-26'); $f2 = $bal(9105, '2026-11-26');
restore_error_handler();
$src = file($root . '/staff_attendance.php');
$fnFrom = 0; $fnTo = 0; foreach ($src as $i => $l) { if (strpos($l, 'function cis_cl_baseline(') !== false) $fnFrom = $i + 1; if ($fnFrom && !$fnTo && $i >= $fnFrom && rtrim($l) === '}') $fnTo = $i + 1; }
$mine = array_values(array_filter($errs, function ($e) use ($src, $fnFrom, $fnTo) { return $e[2] === 'staff_attendance.php' && (strpos($src[$e[3] - 1] ?? '', 'cl_base') !== false || ($e[3] >= $fnFrom && $e[3] <= $fnTo)); }));
t('blank opening + 26 Oct = 1 CL (October credit)', same($cl(9105, '2026-10-26'), 1), $bal(9105, '2026-10-26'));
t('blank opening + 26 Nov = 2 CL (October + November credits)', same($cl(9105, '2026-11-26'), 2), $cl(9105, '2026-11-26'));
t('blank opening: 25 Oct = 0 and 25 Nov = 1 (no credit before its 26th)', same($cl(9105, '2026-10-25'), 0) && same($cl(9105, '2026-11-25'), 1), array($cl(9105, '2026-10-25'), $cl(9105, '2026-11-25')));
t('blank opening does not disable accrual: blank and no record both count as 0 (basis "blank_opening"), 26 Nov = 2, nothing written',
  $f1[1] === 'blank_opening' && $f2[1] === 'blank_opening' && same($f1[0], 2) && same($f2[0], 2)
  && (int)mysqli_fetch_row(q("SELECT COUNT(*) FROM staff_att_cl WHERE staff_id IN ('9104','9105') AND TRIM(comp_cl)<>''"))[0] === 0, array($f1[0], $f2[0]));
t('blank opening / no opening record: no PHP warning or notice from the new code, no SQL error', count($mine) === 0 && mysqli_errno($db) === 0, $mine);
t('blank opening: leave on or before 25 Oct not deducted, after it deducted (0.5 on 5 Nov): 26 Nov = 0 + 2 - 0.5 = 1.5', same($cl(9121, '2026-11-26'), 1.5), $cl(9121, '2026-11-26'));
t('invalid opening value ("abc") counts as 0 and the credit continues: 26 Nov = 2, basis "invalid_opening"', same($cl(9120, '2026-11-26'), 2) && $bal(9120, '2026-11-26')[1] === 'invalid_opening', $bal(9120, '2026-11-26')[1]);
t('explicit zero opening is an opening of zero: 25 Oct = 0, 26 Oct = 1, 26 Nov = 2, basis "opening"',
  same($cl(9117, '2026-10-25'), 0) && same($cl(9117, '2026-10-26'), 1) && same($cl(9117, '2026-11-26'), 2) && $bal(9117, '2026-10-26')[1] === 'opening');
t('explicit zero: leave dated before the opening date is inside the opening (not deducted): 26 Oct = 0 + 1 = 1', same($cl(9118, '2026-10-26'), 1), $cl(9118, '2026-10-26'));
// ---- opening 3: first and second credit, boundaries
t('opening 3 on 25 Oct = 3 (opening only)', same($cl(9101, '2026-10-25'), 3), $bal(9101, '2026-10-25'));
t('opening 3 inside the opening payroll month (1 Oct): opening only (3)', same($cl(9101, '2026-10-01'), 3), $cl(9101, '2026-10-01'));
t('opening 3 + 26 Oct = 4 CL', same($cl(9101, '2026-10-26'), 4), $cl(9101, '2026-10-26'));
t('opening 3 + 25 Nov = 4 CL (no November credit yet)', same($cl(9101, '2026-11-25'), 4), $cl(9101, '2026-11-25'));
t('opening 3 + 26 Nov = 5 CL', same($cl(9101, '2026-11-26'), 5), $cl(9101, '2026-11-26'));
t('26 Dec / 26 Jan 2027: 6 / 7 - every payroll boundary, no reset at the academic year start (01-26)', same($cl(9101, '2026-12-26'), 6) && same($cl(9101, '2027-01-26'), 7), array($cl(9101, '2026-12-26'), $cl(9101, '2027-01-26')));
$leave('leave', 9119, '2026-11-05', '1');                              // availed after 26 Oct
t('opening 3 + 26 Nov - 1 CL availed (5 Nov) = 4 CL', same($cl(9119, '2026-11-26'), 4), $cl(9119, '2026-11-26'));
// ---- 6 Nov / 26 Nov with CL availed
$leave('leave', 9102, '2026-11-02', '1');                              // applied after 26 Oct
t('6 Nov: opening + October credit - CL availed (3 + 1 - 1 = 3)', same($cl(9102, '2026-11-06'), 3), $cl(9102, '2026-11-06'));
$leave('post', 9102, '2026-12-01', '1');                               // post-leave, applied after 26 Nov
t('26 Nov: opening + October and November credits - CL availed (3 + 2 - 2 = 3)', same($cl(9102, '2026-11-26'), 3), $cl(9102, '2026-11-26'));
t('leave dated later in the current payroll month is already deducted (existing rule): 30 Nov = 3', same($cl(9102, '2026-11-30'), 3), $cl(9102, '2026-11-30'));
// ---- status rules, the opening-date edge and the edit exclusions
t('leave ON 25 Oct is in the opening (not deducted); pending 26 Oct deducted; rejected / cancelled not; approved 2 + 3 Nov deducted: 3 + 2 - 3 = 2 on 26 Nov',
  same($cl(9107, '2026-11-26'), 2), $cl(9107, '2026-11-26'));
t('edit exclusion: the leave request being edited is left out (3)', same($cl(9107, '2026-11-26', array($rqL, '')), 3), $cl(9107, '2026-11-26', array($rqL, '')));
t('edit exclusion: the post-leave request being edited is left out (3)', same($cl(9107, '2026-11-26', array('', $rqD)), 3), $cl(9107, '2026-11-26', array('', $rqD)));
// ---- repeated calculation
$g = array(); for ($i = 0; $i < 5; $i++) $g[] = $cl(9101, '2026-11-26'); for ($i = 0; $i < 3; $i++) $g[] = $cl(9105, '2026-11-26') + 3;
t('repeated calculations do not duplicate credits: opening 3 on 26 Nov = 5 every time (5x); blank = 2 every time (3x)', count(array_unique($g)) === 1 && same($g[0], 5), $g);
// ---- half days
t('half day: 3 + 1 - 0.5 (28 Oct) = 3.5 on 26 Oct; 3 + 2 - 0.5 - 0.5 (28 Nov) = 4 on 26 Nov', same($cl(9106, '2026-10-26'), 3.5) && same($cl(9106, '2026-11-26'), 4), array($cl(9106, '2026-10-26'), $cl(9106, '2026-11-26')));
// ---- No Punch
t('No Punch (monthly 0): zero monthly accrual - opening 3 stays 3 on 25 Oct, 26 Oct, 26 Nov and 26 Jan', same($cl(9103, '2026-10-25'), 3) && same($cl(9103, '2026-10-26'), 3) && same($cl(9103, '2026-11-26'), 3) && same($cl(9103, '2027-01-26'), 3));
t('No Punch with a blank opening: 0 on 26 Oct and 26 Nov (yearly_leave 12 never generates credits)', same($cl(9116, '2026-10-26'), 0) && same($cl(9116, '2026-11-26'), 0), $cl(9116, '2026-11-26'));
// ---- unlimited
t('unlimited CL (-1) keeps its existing behaviour: "Unlimited" (also with an opening entered)', $cl(9110, '2026-11-26') === 'Unlimited' && $bal(9110, '2026-11-26')[1] === 'legacy', $cl(9110, '2026-11-26'));
// ---- joining date
t('joined 10 Nov (after the opening month): 9 Nov = 0 (not yet employed)', same($cl(9111, '2026-11-09'), 0), $bal(9111, '2026-11-09'));
t('joined 10 Nov: 10 Nov = 1, 26 Nov = 1, 26 Dec = 2 (existing rule: the first month credit from the joining day, then each 26th)',
  same($cl(9111, '2026-11-10'), 1) && same($cl(9111, '2026-11-26'), 1) && same($cl(9111, '2026-12-26'), 2), array($cl(9111, '2026-11-10'), $cl(9111, '2026-11-26'), $cl(9111, '2026-12-26')));
t('joined 28 Nov (after the 26th): 28 Nov = 1, 25 Dec = 1, 26 Dec = 2', same($cl(9112, '2026-11-28'), 1) && same($cl(9112, '2026-12-25'), 1) && same($cl(9112, '2026-12-26'), 2));
t('joined 3 Oct (inside the opening month, before the 26th): a joiner - 6 Oct = 1, 26 Oct = 1, 26 Nov = 2, basis "joiner"',
  same($cl(9113, '2026-10-06'), 1) && same($cl(9113, '2026-10-26'), 1) && same($cl(9113, '2026-11-26'), 2) && $bal(9113, '2026-10-26')[1] === 'joiner');
t('a later joiner\'s typed opening (5) is ignored; their CL from the joining day is deducted: 26 Nov = 1 - 1 = 0', same($cl(9114, '2026-11-26'), 0), $bal(9114, '2026-11-26'));
t('a later joiner with a blank opening: same as without (10 Nov = 1, 26 Dec = 2)', same($cl(9122, '2026-11-10'), 1) && same($cl(9122, '2026-12-26'), 2));
t('joined 28 Sep (opening payroll month, after the 26th): uses the opening 2 -> 26 Oct = 3', same($cl(9115, '2026-10-26'), 3) && $bal(9115, '2026-10-26')[1] === 'opening');
// ---- different payroll start dates
t('payroll_start 01: the opening month is 1-31 Oct; leave 28 Oct is after the opening date: 31 Oct = 3 - 0.5 = 2.5', same($cl(9109, '2026-10-31'), 2.5), $cl(9109, '2026-10-31'));
t('payroll_start 01: no credit on 26 Oct (2.5), first credit on 1 Nov (3.5)', same($cl(9109, '2026-10-26'), 2.5) && same($cl(9109, '2026-11-01'), 3.5), array($cl(9109, '2026-10-26'), $cl(9109, '2026-11-01')));
t('payroll_start 26 at the same dates: 31 Oct = 4, 1 Nov = 4', same($cl(9101, '2026-10-31'), 4) && same($cl(9101, '2026-11-01'), 4));
// ---- before the opening payroll month; EL / OD / OFF
$b1 = $bal(9101, '2026-09-20'); $b2 = $bal(9104, '2026-09-20');
t('before the opening payroll month (20 Sep) the previous calculation applies and comp_cl is ignored (same as an employee without opening)', $b1[1] === 'legacy' && same($b1[0], $b2[0]), array($b1[0], $b2[0]));
t('EL / OD / OFF of an employee with an opening = those of one without (comp_cl only feeds CL)',
  same($b1[2]['a_el'], $b2[2]['a_el']) && same($b1[2]['a_od'], $b2[2]['a_od']) && same($b1[2]['a_off'], $b2[2]['a_off']));
// ---- policy change
$k1 = $cl(9108, '2026-11-26');
q("UPDATE staff_profile_tb SET att_category='28' WHERE id=9108");
$k2 = $cl(9108, '2026-11-26'); $k0 = $cl(9108, '2026-10-25');
q("UPDATE staff_profile_tb SET att_category='27' WHERE id=9108");
t('policy change never touches the opening (balance on 25 Oct stays 3 under the new policy)', same($k0, 3), $k0);
echo "KNOWN policy change IS applied to every payroll month after the opening date (27 -> 28 on 26 Nov: $k1 -> $k2). The HRMS keeps no policy history,\n"
   . "      so months between the opening date and the change cannot be kept at the old rate without a new history table (needs approval).\n";
// ---- web + mobile use the same function
$sb = getStaffLeaveBalance(9102, '2026-11-26', getLPTime('27'));
t('staff dashboard / mobile figure (getStaffLeaveBalance) = getAvailableLeave (3 on 26 Nov)', same($sb['a_cl'], 3) && same($sb['a_cl'], $cl(9102, '2026-11-26')), $sb);

foreach ($SHADOW as $s) q("DROP TEMPORARY TABLE IF EXISTS `$s`");
q('DROP TEMPORARY TABLE IF EXISTS zz_clob_emp, zz_clob_pol');
$after = checksums($REAL);
$ch = array(); foreach ($REAL as $x) if ($before[$x] !== $after[$x]) $ch[] = $x;
t('nothing persistent was written: CHECKSUM of ' . count($REAL) . ' real tables before = after', !$ch, $ch);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
