<?PHP
/*
 * Regression test: one CL balance on every screen (fix/cl-balance-consistency).
 *
 *   Balance  = max(0, Opening CL (balance at the end of 25 Oct 2026) + monthly credit x payroll months started after it (credited on the 26th)
 *                      - pending + approved CL dated after 25 Oct 2026)          - unchanged, staff_attendance.php getAvailableLeave()
 *   Figures  = cis_cl_figures(): available (payslip), display (Available CL page, dashboard, mobile), usable (request / approval / report pages,
 *              capped by the monthly maximum). Previously each screen copied its own rule; the payslip subtracted this month's CL a second time.
 *   Opening  = the lowest-id active staff_att_cl row (staff_att_cl is MyISAM: an unordered read follows the physical order, not the id).
 *   yearly_leave is read under its own key and no longer overwritten; Payroll Setup explains a policy whose annual CL is not 12 x the monthly credit.
 *
 * Synthetic employees / policies / openings / leave live in session TEMPORARY tables that shadow the real ones on the application's own
 * connection (as cl_opening_baseline_test.php): nothing persistent is written - CHECKSUM of the real tables before = after is asserted.
 * Includes the three production scenarios supplied for 10044 / 10034 / 10067 (policy 27: monthly credit 0, max 3 per month, 3 per request).
 *
 * Host PHP, DISPOSABLE database only (name must end in _test):   php regression/payroll/cl_balance_consistency_test.php
 */
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
$root = dirname(__DIR__, 2);
$dbName = getenv('DB_NAME') ?: '';
if (!preg_match('/_test$/', $dbName)) { fwrite(STDERR, "refusing to run against '$dbName' (DB_NAME must end in _test)\n"); exit(2); }
chdir($root);
ob_start(); require $root . '/config.php'; ob_end_clean();
require_once $root . '/staff_attendance.php';
require_once $root . '/staff_cl_el_lib.php';
require_once $root . '/cl_policy_lib.php';
date_default_timezone_set('Asia/Kolkata');
$db = $GLOBALS['__CIS_MYSQLI'];
if (mysqli_fetch_row(mysqli_query($db, 'SELECT DATABASE()'))[0] !== $dbName) { fwrite(STDERR, "refusing: connected to another database\n"); exit(2); }

$pass = 0; $fail = 0;
function t($name, $cond, $detail = '') { global $pass, $fail; if ($cond) { $pass++; echo "PASS $name\n"; } else { $fail++; echo "FAIL $name  -> " . (is_string($detail) ? $detail : json_encode($detail)) . "\n"; } }
function q($sql) { $r = mysqli_query($GLOBALS['__CIS_MYSQLI'], $sql); if ($r === false) { fwrite(STDERR, 'SQL error: ' . mysqli_error($GLOBALS['__CIS_MYSQLI']) . " :: $sql\n"); exit(3); } return $r; }
function same($a, $b) { return (is_numeric($a) && is_numeric($b)) ? abs($a - $b) < 0.0001 : (string)$a === (string)$b; }
$REAL = array('basic_setup_payroll_tb', 'staff_profile_tb', 'staff_att_cl', 'att_leave_request_more', 'att_defaulter_more', 'att_leave_request', 'att_defaulter', 'staff_payroll_tb', 'log_tb');
function checksums($t) { $o = array(); foreach ($t as $x) $o[$x] = mysqli_fetch_row(q("CHECKSUM TABLE `$x` EXTENDED"))[1]; return $o; }
$before = checksums($REAL);
$src = function ($f) use ($root) { return file_get_contents("$root/$f"); };

/* ===== 1. one rule, used everywhere (source) ===== */
$capFiles = array('staff_leave_lib.php', 'staff_postleave_lib.php', 'staff/defaulter_request_more.php', 'staff_leave_approve.php', 'staff_defaulter_approve.php',
                  'staff_att_report_more.php', 'teaching_staff_att_report_more.php', 'available_leave_more.php',
                  'staff/staff_leave_approve.php', 'staff/staff_defaulter_approve.php');      // the staff-portal approval pages (menu: staff_leave_approve.php / staff_defaulter_approve.php)
$left = array(); $uses = 0;
foreach ($capFiles as $f) {
    $s = $src($f);
    $live = preg_replace('#^[ \t]*//.*$#m', '', preg_replace('#/\*.*?\*/#s', '', $s));   // commented-out old copies (staff_defaulter_approve.php, available_leave_more.php) do not run
    if (preg_match("/\\\$available_cl1 ?= ?\\\$(late_permission|lp)\\['max_leave'\\] ?- ?\\\$m_total_cl/", $live)) $left[] = $f;
    if (strpos($live, "cis_cl_figures(") !== false && strpos($live, "['usable']") !== false) $uses++;
}
t('1 request, approval and report pages take "usable" CL from the shared cis_cl_figures(); no live copy of the monthly-cap rule is left (' . count($capFiles) . ' files)', !$left && $uses === count($capFiles), $left);
// staff-portal approval pages: one live shared call each, applied to the getAvailableLeave() result that excludes the request being approved,
// and the cis_cl_figures() they call is the root one (staff/staff_attendance.php only includes ../staff_attendance.php)
$stOk = array();
foreach (array('staff/staff_leave_approve.php' => 'array($r_id,\'\')', 'staff/staff_defaulter_approve.php' => 'array(\'\',$r_id)') as $f => $exp) {
    $live = preg_replace('#^[ \t]*//.*$#m', '', preg_replace('#/\*.*?\*/#s', '', $src($f)));
    $stOk[$f] = substr_count($live, "\$available_cl1=cis_cl_figures(\$available_leave, \$late_permission)['usable'];") === 1
             && strpos($live, "\$exp_id=$exp;") !== false && strpos($live, "include_once('staff_attendance.php');") !== false;
}
t('1 staff portal: Leave Approval and Post-Leave Approval each use the shared "usable" CL once, on the balance that excludes the request being approved',
  !in_array(false, $stOk, true) && strpos($src('staff/staff_attendance.php'), "include_once('../staff_attendance.php');") !== false, $stOk);
$dash = $src('staff/dashboard.php'); $mob = $src('mobile_api/staff_leave.php');
t('1 staff dashboard and mobile API take "display" CL from cis_cl_figures(); their own copies of the one-CL-a-month rule are gone',
  strpos($dash, "cis_cl_figures(\$available_leave, \$late_permission)['display']") !== false && strpos($mob, "cis_cl_figures(\$al, \$late_permission)['display']") !== false
  && strpos($dash, "if(\$m_total_cl>=1)") === false && strpos($mob, "(\$al['m_cl'] >= 1) ? 0") === false);
$pay = $src('payroll_attendance_lib.php');
t('1 payslip: ava_cl = cis_cl_balance()[available] (the balance at the end of the payroll month); "available - this month\'s CL" is gone',
  strpos($pay, "\$available_cl1=\$cl_bal['available'];") !== false && strpos($pay, "\$available_cl1=\$available_cl-\$m_total_cl;") === false && strpos($pay, "\$final_att_statement['ava_cl']=\$available_cl1;") !== false);
t('1 the opening is read from the lowest-id active row (ORDER BY id ASC LIMIT 1), as the Available CL page shows it',
  strpos($src('staff_attendance.php'), "FROM staff_att_cl WHERE del=1 AND staff_id='\$st_id' ORDER BY id ASC LIMIT 1") !== false);
$set = $src('staff_payroll_setup.php');
t('1 Payroll Setup labels: Monthly Casual Leave Credit / Annual Casual Leave (reference) / Usable Per Payroll Month / Days Per Request; the per-request label points at allow_leave',
  strpos($set, '>Monthly Casual Leave Credit <') !== false && strpos($set, '>Annual Casual Leave (reference) <') !== false
  && strpos($set, 'Maximum Casual Leave Usable Per Payroll Month') !== false && strpos($set, '<label for="allow_leave" class="control-label col-sm-2">Maximum Casual Leave Days Per Request') !== false
  && strpos($set, 'Annual Casual Leave Entitlement') === false && strpos($set, 'cis_cl_policy_note($ptStr') !== false);
t('1 policy note: 12 a year with a monthly credit of 0 is explained; 12 / 1 and unlimited (-1) need no note',
  strpos(cis_cl_policy_note(array('yearly_leave' => '12', 'minimum_leave' => '0')), 'no CL is added each payroll month') !== false
  && cis_cl_policy_note(array('yearly_leave' => '12', 'minimum_leave' => '1')) === '' && cis_cl_policy_note(array('yearly_leave' => '12', 'minimum_leave' => '-1')) === ''
  && strpos(cis_cl_policy_note(array('yearly_leave' => '10', 'minimum_leave' => '1')), 'not 12 x') !== false);

/* ===== 2. synthetic data on session-only shadow tables ===== */
q("SET SESSION sql_mode=''");
$tmpl = (int)mysqli_fetch_row(q("SELECT MIN(id) FROM staff_profile_tb WHERE del=1"))[0];
q("CREATE TEMPORARY TABLE zz_clbc_emp AS SELECT * FROM staff_profile_tb WHERE id=$tmpl");
q("CREATE TEMPORARY TABLE zz_clbc_pol AS SELECT * FROM basic_setup_payroll_tb WHERE id=27");
foreach (array('basic_setup_payroll_tb', 'staff_profile_tb', 'att_leave_request_more', 'att_defaulter_more') as $s) q("CREATE TEMPORARY TABLE `$s` AS SELECT * FROM `$s` WHERE 0");
q("CREATE TEMPORARY TABLE staff_att_cl ENGINE=MyISAM AS SELECT * FROM staff_att_cl WHERE 0");          // the real table is MyISAM: physical order != id order
$pol = function ($id, $monthly, $max = '3', $allow = '3', $yearly = '12') {
    q("INSERT INTO basic_setup_payroll_tb SELECT * FROM zz_clbc_pol");
    q("UPDATE basic_setup_payroll_tb SET id=$id, payroll_type='CLBC $id', payroll_start='26', academic_start='01-26', minimum_leave='$monthly', yearly_leave='$yearly', max_leave='$max', allow_leave='$allow', del=1 WHERE payroll_type NOT LIKE 'CLBC %'");
};
$pol(27, '0', '3', '3', '12');      // production policy 27 as supplied: monthly credit 0, yearly 12, max 3, allow 3
$pol(93, '1', '3', '3', '12');      // the approved policy: 1 CL per payroll month
$pol(94, '1', '1', '1', '12');      // one CL a month (allow_leave = 1, max_leave = 1): display shows what is left of that day
$emp = function ($pk, $cat, $joined = '2020-01-01') {
    q("INSERT INTO staff_profile_tb SELECT * FROM zz_clbc_emp");
    q("UPDATE staff_profile_tb SET id=$pk, staff_id='CLBC$pk', att_category='$cat', joined_date='$joined', releaving_date='0000-00-00', del=1 WHERE staff_id NOT LIKE 'CLBC%'");
};
$open = function ($rowId, $pk, $value, $del = 1) { q("INSERT INTO staff_att_cl (id, staff_id, comp_cl, comp_el, comp_od, del) VALUES ($rowId, '$pk', '$value', '', '', $del)"); };
$n = 700;
$leave = function ($src, $pk, $date, $cl, $status = 1, $od = '0', $del = 1) use (&$n) {
    $n++; $tb = $src === 'post' ? 'att_defaulter_more' : 'att_leave_request_more';
    q("INSERT INTO $tb (id, request_id, staff_id, req_date, cl_days, el_days, od_days, lop_days, off_days, status, del) VALUES ($n, $n, '$pk', '$date', '$cl', '0', '$od', '0', '0', $status, $del)");
};
$B = function ($pk, $date) { $cat = mysqli_fetch_row(q("SELECT att_category FROM staff_profile_tb WHERE id=$pk"))[0]; return cis_cl_balance($pk, $date, getLPTime($cat)); };
$cl = function ($pk, $date) use ($B) { return $B($pk, $date)['available']; };

// openings 0 / 1 / 2 / 3 on the approved policy
foreach (array(0, 1, 2, 3) as $i => $o) { $emp(9300 + $i, '93'); $open(9300 + $i, 9300 + $i, (string)$o); }
$okO = true; $seen = array();
foreach (array(0, 1, 2, 3) as $i => $o) {
    $v = array($cl(9300 + $i, '2026-10-25'), $cl(9300 + $i, '2026-10-26'), $cl(9300 + $i, '2026-11-25'), $cl(9300 + $i, '2026-11-26'));
    $seen[$o] = $v; if (!(same($v[0], $o) && same($v[1], $o + 1) && same($v[2], $o + 1) && same($v[3], $o + 2))) $okO = false;
}
t('2 opening 0 / 1 / 2 / 3: 25 Oct = opening, 26 Oct = +1, 25 Nov = +1 (no credit before the 26th), 26 Nov = +2', $okO, $seen);
// blank / missing opening
$emp(9310, '93'); $open(9310, 9310, ''); $emp(9311, '93');
t('2 blank opening and missing opening record both count as 0: 26 Oct = 1, 26 Nov = 2',
  same($cl(9310, '2026-10-26'), 1) && same($cl(9311, '2026-10-26'), 1) && same($cl(9310, '2026-11-26'), 2) && same($cl(9311, '2026-11-26'), 2));
// duplicate opening records: the higher id is stored FIRST (physical order) - the lowest id must win
$emp(9312, '93'); $open(9392, 9312, '5'); $open(9391, 9312, '2'); $open(9390, 9312, '9', 0);
$phys = mysqli_fetch_row(q("SELECT comp_cl FROM staff_att_cl WHERE del=1 AND staff_id='9312'"))[0];
$ov = cis_clel_overrides($db, array(9312));
t('2 duplicate openings: an unordered read returns the later-stored row (5) - the case the old query was exposed to', $phys === '5', $phys);
t('2 duplicate openings: calculation and page both use the lowest-id active row (2; deleted row ignored); the page reports 2 records',
  same($cl(9312, '2026-10-25'), 2) && $ov[9312]['comp_cl'] === '2' && (int)$ov[9312]['rows'] === 2, array($cl(9312, '2026-10-25'), $ov[9312] ?? null));
// leave before / after the cutoff, statuses, half day, OD
$emp(9320, '93'); $open(9320, 9320, '3');
$leave('leave', 9320, '2026-10-24', '1');                 // before the cutoff: inside the opening, not deducted again
$leave('leave', 9320, '2026-10-28', '1', 1);              // approved: deducted
$leave('post', 9320, '2026-10-29', '1', 0);               // pending: deducted
$leave('leave', 9320, '2026-10-30', '1', 2);              // rejected: not deducted
$leave('post', 9320, '2026-11-02', '1', 3);               // cancelled: not deducted
$leave('leave', 9320, '2026-11-03', '1', 1, '0', 0);      // deleted row: not deducted
$leave('post', 9320, '2026-11-04', '0.5');                // half day: 0.5
$leave('leave', 9320, '2026-11-05', '0', 1, '1');         // OD: never CL
$b = $B(9320, '2026-11-11');
t('2 leave before the cutoff not deducted twice; approved + pending + half day deducted; rejected, cancelled, deleted and OD not: 3 + 1 - 2.5 = 1.5',
  same($b['available'], 1.5) && same($b['taken'], 2.5) && same($b['opening'], 3) && same($b['credits'], 1), $b);
t('2 OD uses the OD balance, not CL: the OD day appears in the OD figures', same($b['leave']['m_od'], 1), $b['leave']['m_od']);
// joiner after the cutoff
$emp(9330, '93', '2026-11-10'); $leave('leave', 9330, '2026-11-20', '1');
t('2 joined 10 Nov (after the cutoff month): 9 Nov = 0, 10 Nov = 1 - 1 = 0 (CL on 20 Nov), 26 Dec = 2 - 1 = 1; opening not used',
  same($cl(9330, '2026-11-09'), 0) && same($cl(9330, '2026-11-10'), 0) && same($cl(9330, '2026-12-26'), 1) && $B(9330, '2026-12-26')['basis'] === 'joiner');
// payroll-month boundary: CL later in the same payroll month is already counted; next month's is not
$emp(9340, '93'); $open(9340, 9340, '2'); $leave('leave', 9340, '2026-11-25', '1'); $leave('leave', 9340, '2026-11-26', '1');
t('2 payroll boundary: 11 Nov counts 25 Nov CL (same month) but not 26 Nov CL: 2 + 1 - 1 = 2; 26 Nov: 2 + 2 - 2 = 2',
  same($cl(9340, '2026-11-11'), 2) && same($cl(9340, '2026-11-26'), 2) && same($B(9340, '2026-11-11')['used_this_month'], 1));

/* ===== 3. the figures and the screens ===== */
// usable = min(balance, max_leave - CL used this payroll month)
$emp(9350, '93'); $open(9350, 9350, '6'); $leave('leave', 9350, '2026-10-27', '1'); $leave('leave', 9350, '2026-10-28', '1');
$f = $B(9350, '2026-11-11');
t('3 usable this month = min(balance 5, max 3 - used 2 = 1) = 1; available = 5', same($f['available'], 5) && same($f['usable'], 1) && same($f['display'], 5), $f);
// approval pages: the balance without the request being approved (except_id), then "usable" - the same figure the old copied rule gave
$oldCap = function ($al, $lp) { $u = $al['a_cl']; if ($u != 'Unlimited' && $lp['max_leave'] > 0) { $u = $lp['max_leave'] - $al['m_cl']; if ($al['a_cl'] < $u) $u = $al['a_cl']; } return $u; };
$rid = (int)mysqli_fetch_row(q("SELECT request_id FROM att_leave_request_more WHERE staff_id='9350' AND req_date='2026-10-27'"))[0];
$apr = array(); $aprOk = true;
foreach (array('none' => '', 'leave' => array($rid, ''), 'post' => array('', $rid)) as $k => $ex) {
    $lp93 = getLPTime('93'); $al = getAvailableLeave(9350, '2026-10-27', $lp93, '', $ex);
    $apr[$k] = array(cis_cl_figures($al, $lp93)['usable'], $oldCap($al, $lp93));
    if (!same($apr[$k][0], $apr[$k][1])) $aprOk = false;
}
t('3 approval: excluding the request being approved, usable = min(6, 3 - 1) = 2 (nothing excluded, or a Post-Leave id that is not this request: 1); shared figure = the old copied rule in every case',
  $aprOk && same($apr['none'][0], 1) && same($apr['leave'][0], 2) && same($apr['post'][0], 1), $apr);
// one-CL-a-month policy: display = what is left of the one day
$emp(9351, '94'); $open(9351, 9351, '4'); $leave('leave', 9351, '2026-10-27', '0.5');
$g = $B(9351, '2026-11-11');
t('3 one CL a month (allow 1, max 1): display = 1 - 0.5 used = 0.5; available stays 4 + 1 - 0.5 = 4.5', same($g['display'], 0.5) && same($g['available'], 4.5), $g);
// Available CL page = dashboard / mobile (getStaffLeaveBalance) = shared display, for today
$today = date('Y-m-d');
$cmp = array();
foreach (array(9301, 9320, 9350, 9351, 9312) as $pk) {
    $cat = mysqli_fetch_row(q("SELECT att_category FROM staff_profile_tb WHERE id=$pk"))[0];
    $page = cis_clel_available($pk, $cat);
    $dashMob = getStaffLeaveBalance($pk, $today, getLPTime($cat));
    $shared = cis_cl_balance($pk, $today, getLPTime($cat));
    $cmp[$pk] = array($page['cl'], $dashMob['a_cl'], $shared['display']);
}
$cmpOk = true; foreach ($cmp as $v) if (!(same($v[0], $v[1]) && same($v[1], $v[2]))) $cmpOk = false;
t('3 the same employee and date show ONE figure: Available CL page = staff dashboard / mobile API = shared display (5 employees, today)', $cmpOk, $cmp);
// payslip: the figure of the payroll month = the balance at its end; the old figure subtracted the month's CL again
$p = $B(9350, '2026-10-26'); $end = $B(9350, '2026-11-25');
t('3 payslip CL for 26 Oct - 25 Nov = 5 = the balance at 25 Nov (the old payslip showed 5 - 2 = 3)',
  same($p['available'], 5) && same($p['available'], $end['available']) && !same($p['available'] - $p['used_this_month'], $p['available']), array($p['available'], $end['available'], $p['used_this_month']));
// yearly_leave
$lp = getLPTime('27');
t('3 getLPTime: yearly_leave is read under its own key (12) and max_leave keeps the monthly maximum (3)', $lp['yearly_leave'] === '12' && $lp['max_leave'] === '3' && $lp['monthly_leave'] === '0', array($lp['yearly_leave'], $lp['max_leave'], $lp['monthly_leave']));

/* ===== 4. production scenarios (figures supplied from production, policy 27 with monthly credit 0) ===== */
$emp(9544, '27'); $open(9544, 9544, '1'); $leave('leave', 9544, '2026-11-06', '1', 1); $leave('post', 9544, '2026-11-04', '0', 1, '1');
$emp(9534, '27'); $open(9534, 9534, '3');
$emp(9567, '27'); $open(9567, 9567, '1'); $leave('post', 9567, '2026-10-29', '0', 0); $leave('leave', 9567, '2026-11-06', '1', 0);
$sc = function ($pk, $d) use ($B) { return $B($pk, $d)['display']; };
t('4 production policy (credit 0) on 11 Nov: "10044" 1 - 1 = 0 (as displayed in production), "10034" 3, "10067" 1 - 1 pending = 0',
  same($sc(9544, '2026-11-11'), 0) && same($sc(9534, '2026-11-11'), 3) && same($sc(9567, '2026-11-11'), 0), array($sc(9544, '2026-11-11'), $sc(9534, '2026-11-11'), $sc(9567, '2026-11-11')));
t('4 production policy: no credit on 26 Nov either (0 / 3 / 0) - the configuration, not the calculation, withholds the monthly CL',
  same($sc(9544, '2026-11-26'), 0) && same($sc(9534, '2026-11-26'), 3) && same($sc(9567, '2026-11-26'), 0));
q("UPDATE basic_setup_payroll_tb SET minimum_leave='1' WHERE id=27");    // shadow table only: the approved policy
t('4 approved policy (1 CL per payroll month) on 11 Nov: 1 + 1 - 1 = 1 / 3 + 1 = 4 / 1 + 1 - 1 = 1',
  same($sc(9544, '2026-11-11'), 1) && same($sc(9534, '2026-11-11'), 4) && same($sc(9567, '2026-11-11'), 1), array($sc(9544, '2026-11-11'), $sc(9534, '2026-11-11'), $sc(9567, '2026-11-11')));
t('4 approved policy on 26 Nov: 2 / 5 / 2', same($sc(9544, '2026-11-26'), 2) && same($sc(9534, '2026-11-26'), 5) && same($sc(9567, '2026-11-26'), 2));
q("UPDATE att_leave_request_more SET status=2 WHERE staff_id='9567' AND req_date='2026-11-06'");
t('4 "10067": rejecting the pending 6 Nov CL restores it (approved policy, 11 Nov: 2)', same($sc(9567, '2026-11-11'), 2), $sc(9567, '2026-11-11'));

foreach (array('basic_setup_payroll_tb', 'staff_profile_tb', 'staff_att_cl', 'att_leave_request_more', 'att_defaulter_more') as $s) q("DROP TEMPORARY TABLE IF EXISTS `$s`");
q('DROP TEMPORARY TABLE IF EXISTS zz_clbc_emp, zz_clbc_pol');
$after = checksums($REAL);
$ch = array(); foreach ($REAL as $x) if ($before[$x] !== $after[$x]) $ch[] = $x;
t('nothing persistent was written: CHECKSUM of ' . count($REAL) . ' real tables before = after', !$ch, $ch);

echo "\ncl_balance_consistency_test: $pass passed, $fail failed\n";
exit($fail ? 1 : 0);
