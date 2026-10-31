<?PHP
/*
 * Regression test: staff_att_report_more.php (one employee of the Staff Attendance Report; "Monthly" = one cell per day, "Over All" = one cell per month).
 *
 * Defects fixed:
 * - Monthly: the rule "not scheduled, the calendar does not call the day a holiday and it is not a Sunday -> Present" read the weekday of $ma, the
 *   Over All loop's variable, which is not set in the Monthly branch. date('l', null) is TODAY's weekday, so an unscheduled Sunday whose calendar entry
 *   is not a holiday (e.g. a calendar "Working" Sunday, or a Sunday with no calendar entry) was counted as Present and as a working day whenever the
 *   report was run on a Monday-Saturday. It now tests the day itself.
 * - Over All: every day of a month was evaluated as the month's start date (getAttendance, modifiedAttendance and the LOP lists read the outer loop's
 *   date), and a range starting after the 1st (a payroll period 26..25) stopped after its first month, so the row had fewer cells than the header.
 * - The unapplied-absence (LOP) overlay of calDefaulterPending() was applied for day_type=1 policies as well; payroll, both calendars, the mobile API and
 *   the teaching endpoint apply it only when day_type != 1.
 * Unchanged on purpose: the report's own rule above (payroll does not have it), and everything else the Monthly branch shows.
 *
 * Checks: Over All has one cell per calendar month and the same summary as Monthly; Monthly differs from the endpoint as it was BEFORE this fix only on the
 * unscheduled Sundays described above (and, for day_type=1, on the overlay dates), with the totals moving by exactly those days; the Present rule for an
 * unscheduled Monday-Saturday is kept; the absent count equals the payroll calculation's for the same period; the report writes nothing.
 * The payroll calculation (generate_payroll_more.php, flag=1) runs in the DISPOSABLE database for 4 employees and their rows are restored afterwards.
 * Host PHP, DISPOSABLE database only (name must end in _test):   php regression/payroll/staff_att_report_dates_test.php
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
$sess = array('empusername_login' => 'lop-test', 'empuserauth_login' => 'Global', 'empuserid_login' => '0');
$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb");

// Reference = the endpoint as it was before this fix: the parent of the newest commit whose diff adds or removes the fix's "$m is this branch's day"
// comment. While the fix is not committed yet there is no such commit and the reference is HEAD. (Comparing with HEAD alone stops working once the fix
// is committed: both sides are then the fixed code.)
$fixRev = trim((string)shell_exec('git -C ' . escapeshellarg($root) . ' log -1 --format=%H -G ' . escapeshellarg("is this branch.s day") . ' -- staff_att_report_more.php'));
$refRev = $fixRev !== '' ? "$fixRev^" : 'HEAD';
echo "INFO reference endpoint: staff_att_report_more.php at " . ($fixRev !== '' ? substr($fixRev, 0, 7) . '^ (before the fix commit)' : 'HEAD (fix not committed yet)') . "\n";
$headCopy = 'zz_tmp_head_staff_att_report_more.php';
$headSrc = shell_exec('git -C ' . escapeshellarg($root) . ' show ' . escapeshellarg("$refRev:staff_att_report_more.php"));
t('the endpoint before the fix can be read for the comparison (and does not contain the fix)', is_string($headSrc) && strlen($headSrc) > 1000 && strpos($headSrc, "is this branch's day") === false);
file_put_contents("$root/$headCopy", $headSrc);
register_shutdown_function(function () use ($root, $headCopy) { @unlink("$root/$headCopy"); });

/* one report row as cells: [0] counter, [1] staff code, [2] name (never printed), then the day / month cells, then 15 summary cells */
function cells($ep, $pk, $f, $t, $rt)
{
    global $sess;
    $o = json_decode(app_run($ep, array('session' => $sess, 'get' => array('fmonth' => (string)strtotime($f), 'tmonth' => (string)strtotime($t), 'rtype' => $rt, 'id' => '0', 's_staff' => (string)$pk, 'flag' => '1'))), true);
    preg_match_all('~<td[^>]*>(.*?)</td>~s', $o[0] ?? '', $m);
    return array_map(function ($c) { return trim(strip_tags(str_replace('<small', ' <small', $c))); }, $m[1]);
}
const SUM_N = 15;   // AvOD AvCL AvEL T.D W.D Pr OD CL EL Le WO Ab La Pe %
function summary($c) { $s = array_slice($c, -SUM_N); return array('T.D' => $s[3] ?? null, 'W.D' => $s[4] ?? null, 'Pr' => $s[5] ?? null, 'OD' => $s[6] ?? null, 'CL' => $s[7] ?? null, 'EL' => $s[8] ?? null, 'Le' => $s[9] ?? null, 'WO' => $s[10] ?? null, 'Ab' => $s[11] ?? null, 'La' => $s[12] ?? null, 'Pe' => $s[13] ?? null, '%' => $s[14] ?? null); }
function days($c, $f, $t) { $o = array(); $i = 3; for ($m = strtotime($f); $m <= strtotime($t); $m = strtotime('+1 day', $m)) $o[date('Y-m-d', $m)] = isset($c[$i]) ? strtoupper($c[$i++]) : null; return $o; }   // the report prints 'a' / 'X' / 'H' ... (upper-cased here)
function months_between($f, $t) { return ((int)date('Y', strtotime($t)) - (int)date('Y', strtotime($f))) * 12 + (int)date('n', strtotime($t)) - (int)date('n', strtotime($f)) + 1; }
$LP = array();
function lp($cat) { global $LP; if (!isset($LP[$cat])) $LP[$cat] = json_decode(app_run('staff_att_report_more.php', array('session' => array(), 'fn' => 'getLPTime', 'fnargs' => array($cat))), true); return $LP[$cat]; }
function engine($e, $d) { return json_decode(app_run('staff_att_report_more.php', array('session' => array(), 'fn' => 'attendance', 'fnargs' => array($e['id'], $e['staff_id'], $d, $e['att_category']))), true); }
function lop_days($e, $f, $t) { $l = json_decode(app_run('staff_att_report_more.php', array('session' => array(), 'fn' => 'calDefaulterPending', 'fnargs' => array($e['id'], $e['staff_id'], lp($e['att_category']), $f, $t, 1))), true); $o = array(); foreach (array('m', 'e') as $k) foreach (($l[$k] ?? array()) as $ts) $o[date('Y-m-d', $ts)] = true; return $o; }
function cal_event($d) { $r = rowsOf("SELECT academic_events FROM calendar_tb WHERE academic_date='$d' AND del=1"); return strtolower(substr((string)($r[0]['academic_events'] ?? ''), 0, 7)); }   // the report's own query: first row, no category filter
function tables() { $o = array(); foreach (array('punchtimedetails_20262' => 'id,tktno,p_date,flag', 'punchtimedetails_20263' => 'id,tktno,p_date,flag', 'att_leave_request_more' => 'id,del', 'att_defaulter' => 'id,del', 'att_defaulter_more' => 'id,del', 'att_permission_request' => 'id,del', 'staff_payroll_tb' => 'id,del,a_absent,updated_dt', 'staff_hroster' => 'id,del', 'staff_att_cl' => 'id,del') as $tb => $cols) $o[$tb] = one("SELECT CONCAT(COUNT(*),'/',COALESCE(SUM(CRC32(CONCAT_WS('|',$cols))),0)) FROM $tb"); return $o; }

/* ---- fixtures, chosen by data: day-wise policy (27) employees with punches in Sep / Oct 2026, and day_type=1 (policy 28) employees */
$p27 = rowsOf("SELECT DISTINCT p.id, p.staff_id, p.att_category FROM staff_profile_tb p JOIN punchtimedetails_20263 t ON (t.tktno=p.staff_bio_id OR t.tktno=CONCAT('0',p.staff_bio_id)) WHERE p.del=1 AND p.att_category='27' AND p.staff_bio_id<>'' AND p.job_category IN (253,255) AND p.releaving_date='0000-00-00' AND (p.joined_date='0000-00-00' OR p.joined_date<='2026-07-15') AND t.p_date>='2026-10-05' AND t.p_date<'2026-10-10' ORDER BY p.id LIMIT 4");
$p28 = rowsOf("SELECT p.id, p.staff_id, p.att_category FROM staff_profile_tb p WHERE p.del=1 AND p.att_category='28' AND p.staff_bio_id<>'' AND p.releaving_date='0000-00-00' AND (p.joined_date='0000-00-00' OR p.joined_date<='2026-07-15') ORDER BY p.id LIMIT 2");
t('fixtures: day-wise (policy 27) employees with punches exist', count($p27) >= 3, count($p27));
t('fixtures: policy 27 is day-wise and policy 28 is day_type=1', (string)(lp('27')['o']['day_type'] ?? '') !== '1' && (string)(lp('28')['o']['day_type'] ?? '') === '1');
$before = tables();

/* ---- Over All: one cell per calendar month, same summary as Monthly, month cells add up to Pr / W.D */
foreach (array('single month' => array('2026-08-01', '2026-08-31'), 'payroll period across two months' => array('2026-08-26', '2026-09-25'), 'payroll period Sep-Oct' => array('2026-09-26', '2026-10-16'), 'mid month' => array('2026-09-10', '2026-09-20'), 'three months' => array('2026-07-15', '2026-09-10'), 'one day (first day of a range)' => array('2026-08-26', '2026-08-26'), 'one day (last day of a range)' => array('2026-09-25', '2026-09-25')) as $label => $rg) {
    $okCells = $okSum = $okAdd = true; $detail = array();
    foreach (array_merge(array_slice($p27, 0, 3), array_slice($p28, 0, 1)) as $e) {
        $o = cells('staff_att_report_more.php', $e['id'], $rg[0], $rg[1], 'Overall'); $m = cells('staff_att_report_more.php', $e['id'], $rg[0], $rg[1], 'Monthly');
        $mc = count($o) - 3 - SUM_N;
        if ($mc !== months_between($rg[0], $rg[1])) { $okCells = false; $detail[] = "#{$e['id']} cells $mc"; }
        if (summary($o) != summary($m)) { $okSum = false; $detail[] = array("#{$e['id']}", summary($o), summary($m)); }
        $pr = 0; $wd = 0; foreach (array_slice($o, 3, max(0, $mc)) as $cell) { $x = explode('/', $cell); $pr += (float)$x[0]; $wd += (float)($x[1] ?? 0); }
        if (abs($pr - (float)summary($o)['Pr']) > 1e-9 || abs($wd - (float)summary($o)['W.D']) > 1e-9) { $okAdd = false; $detail[] = "#{$e['id']} cells add to $pr/$wd, summary " . summary($o)['Pr'] . '/' . summary($o)['W.D']; }
    }
    t("Over All, $label: one cell per calendar month (matches the page header)", $okCells, $detail);
    t("Over All, $label: summary columns (T.D W.D Pr OD CL EL Le WO Ab La Pe %) equal Monthly for the same employees and dates", $okSum, $detail);
    t("Over All, $label: the month cells add up to the Pr and W.D columns", $okAdd, $detail);
}

/* ---- Monthly, day-wise policy: only the unscheduled Sundays change, whatever weekday the report runs on */
$F = '2026-09-26'; $T = '2026-10-16';
$today_sunday = strtolower(date('l')) === 'sunday';
$flips = 0; $kept = 0; $bad = array(); $badTot = array(); $sundayPresent = array();
foreach ($p27 as $e) {
    $N = cells('staff_att_report_more.php', $e['id'], $F, $T, 'Monthly'); $H = cells($headCopy, $e['id'], $F, $T, 'Monthly');
    $nd = days($N, $F, $T); $hd = days($H, $F, $T); $lop = lop_days($e, $F, $T);
    $flipped = 0;
    foreach ($nd as $d => $cell) {
        $wd = strtolower(date('l', strtotime($d)));
        $unsched = null;
        if ($wd === 'sunday' || $cell !== $hd[$d]) { $a = engine($e, $d); $unsched = strtolower((string)($a['s'] ?? '')) === 'h'; }
        $isFlip = $wd === 'sunday' && $unsched && cal_event($d) !== 'holiday' && !isset($lop[$d]);
        if ($wd === 'sunday' && $unsched && !isset($lop[$d]) && $cell !== 'H') $sundayPresent[] = array("#{$e['id']}", $d, $cell);
        if ($isFlip) {
            $flipped++;
            if ($cell !== 'H' || $hd[$d] !== ($today_sunday ? 'H' : 'X')) $bad[] = array("#{$e['id']}", $d, 'new' => $cell, 'head' => $hd[$d]);
        } else if ($cell !== $hd[$d]) $bad[] = array("#{$e['id']}", $d, 'new' => $cell, 'head' => $hd[$d], 'not an unscheduled non-holiday Sunday');
    }
    $flips += $flipped;
    $sn = summary($N); $sh = summary($H); $k = $today_sunday ? 0 : $flipped;
    if ($sn['T.D'] !== $sh['T.D'] || $sn['Ab'] !== $sh['Ab'] || (float)$sn['Pr'] !== (float)$sh['Pr'] - $k || (float)$sn['W.D'] !== (float)$sh['W.D'] - $k || (float)$sn['WO'] !== (float)$sh['WO'] + $k)
        $badTot[] = array("#{$e['id']}", 'flipped' => $flipped, 'new' => $sn, 'head' => $sh);
}
t("fixture: unscheduled Sundays whose calendar entry is not a holiday exist in $F..$T (calendar \"Working\" Sundays)", $flips >= 1, $flips);
t('Monthly: every unscheduled Sunday outside an absence run is a weekly off (H), never Present', !$sundayPresent, $sundayPresent);
t('Monthly: the cells differ from the endpoint before the fix only on those Sundays (H now; before: X unless run on a Sunday)', !$bad, $bad);
t('Monthly: the totals move by exactly those days (Pr and W.D down, WO up; T.D and Ab unchanged)', !$badTot, $badTot);

/* the report's own Present rule for an unscheduled Monday-Saturday is unchanged (fixture: day-wise employees without a schedule row for Monday 5 Oct 2026) */
$RD = '2026-10-05';
$rule = array();
if (cal_event($RD) !== 'holiday')
    foreach (rowsOf("SELECT p.id, p.staff_id, p.att_category FROM staff_profile_tb p WHERE p.del=1 AND p.att_category='27' AND p.releaving_date='0000-00-00' AND p.staff_bio_id<>'' AND NOT EXISTS (SELECT 1 FROM staff_att_time T WHERE T.del=1 AND T.staff_id=p.id AND T.days='monday' AND T.from_date<='$RD' AND T.to_date>='$RD') ORDER BY p.id LIMIT 3") as $e)
        if (strtolower((string)(engine($e, $RD)['s'] ?? '')) === 'h' && !lop_days($e, $F, $T)) $rule[] = $e;
if ($rule) {
    $okRule = true; $det = array();
    foreach ($rule as $e) { $n = days(cells('staff_att_report_more.php', $e['id'], $F, $T, 'Monthly'), $F, $T)[$RD]; $h = days(cells($headCopy, $e['id'], $F, $T, 'Monthly'), $F, $T)[$RD]; if ($n !== 'X' || $h !== 'X') { $okRule = false; $det[] = array("#{$e['id']}", $RD, 'new' => $n, 'head' => $h); } }
    t('Monthly: an unscheduled Monday-Saturday that the calendar does not mark as a holiday still counts as Present, as before (' . count($rule) . ' employee(s))', $okRule, $det);
} else echo "SKIP the unscheduled Monday-Saturday rule (no unscheduled day-wise employee on $RD in this database)\n";

/* ---- day_type=1: no LOP overlay (as payroll and the calendars) */
$PP = array();   // payroll period of a policy, the way payroll_attendance_lib.php derives it for payroll month 2026-09-01
foreach (array('27', '28') as $cat) { $ps = lp($cat)['payroll_start'] ?: '01'; $s = ('01' >= $ps) ? date('Y-m-d', strtotime("2026-09-$ps")) : date('Y-m-d', strtotime("2026-08-$ps")); $PP[$cat] = array($s, date('Y-m-d', strtotime("$s +1 month -1 day"))); }
$ov = 0; $badOv = array();
foreach ($p28 as $e) {
    list($f, $t) = $PP['28'];
    $lop = lop_days($e, $f, $t);
    $nd = days(cells('staff_att_report_more.php', $e['id'], $f, $t, 'Monthly'), $f, $t); $hd = days(cells($headCopy, $e['id'], $f, $t, 'Monthly'), $f, $t);
    foreach ($lop as $d => $x) {
        $a = engine($e, $d); if (strtolower((string)($a['s'] ?? '')) !== 'h') continue;   // a day off inside an unapplied absence run
        $ov++;
        if ($nd[$d] === 'A' || $hd[$d] !== 'A') $badOv[] = array("#{$e['id']}", $d, 'new' => $nd[$d], 'head' => $hd[$d]);
    }
}
t('fixture: day_type=1 employees have days off inside unapplied absence runs', $ov >= 1, $ov);
t('day_type=1: a day off inside an absence run is no longer marked absent (before the fix: A)', !$badOv, $badOv);

$after = tables();
t('the report requests wrote nothing (punch, request, payroll, roster, leave balance tables unchanged)', $before === $after, array($before, $after));

/* ---- consistency with payroll: absent days of the payroll period (payroll month 2026-09-01) */
$pay = array_merge(array_slice($p27, 0, 2), $p28);
snapshot('staff_payroll_tb', "payroll_month='2026-09-01' AND staff_id IN ('" . implode("','", array_column($pay, 'id')) . "')");
snapshot('staff_payroll_log', "payroll_type='Salary' AND payroll_month='2026-09-01'");
register_shutdown_function('restore_all');
// generate_payroll_more.php refuses a month marked Completed in Payroll Close: the month is reopened for this check (restored below)
q("UPDATE staff_payroll_log SET payroll_complete=0 WHERE payroll_type='Salary' AND payroll_month='2026-09-01'");
$badPay = array();
foreach ($pay as $e) {
    list($f, $t) = $PP[$e['att_category']];
    page('generate_payroll_more.php', array('flag' => 1, 's_staff' => $e['id'], 'pmonth' => strtotime('2026-09-01'), 'id' => 0));   // writes this employee's snapshot row
    $pr = rowsOf("SELECT total_days, a_absent, p_from_date, p_to_date FROM staff_payroll_tb WHERE del=1 AND staff_id='" . (int)$e['id'] . "' AND payroll_month='2026-09-01'");
    $rep = summary(cells('staff_att_report_more.php', $e['id'], $f, $t, 'Monthly'));
    if (count($pr) !== 1 || $pr[0]['p_from_date'] !== $f || $pr[0]['p_to_date'] !== $t || (float)$pr[0]['a_absent'] !== (float)$rep['Ab'] || (float)$pr[0]['total_days'] !== (float)$rep['T.D'])
        $badPay[] = array("#{$e['id']}", 'policy' => $e['att_category'], 'payroll' => $pr, 'report T.D/Ab' => array($rep['T.D'], $rep['Ab']), 'period' => array($f, $t));
    if ($e['att_category'] === '28' && count($pr) === 1) $headPay28[] = (float)summary(cells($headCopy, $e['id'], $f, $t, 'Monthly'))['Ab'] > (float)$pr[0]['a_absent'];
}
t('report vs payroll calculation, same period: total days and absent days are equal (day-wise and day_type=1 employees)', !$badPay, $badPay);
t('day_type=1: the endpoint before the fix counted more absent days than payroll for the same period (the overlay payroll does not apply)', !empty($headPay28) && !in_array(false, $headPay28, true), $headPay28 ?? null);
restore_all();
$sorted = function ($rows) { usort($rows, function ($a, $b) { return (int)$a['id'] - (int)$b['id']; }); return md5(json_encode($rows)); };
t('the payroll rows of the fixture employees are restored', $sorted(rowsOf("SELECT * FROM staff_payroll_tb WHERE " . $SNAP[0][1])) === $sorted($SNAP[0][2]));

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
