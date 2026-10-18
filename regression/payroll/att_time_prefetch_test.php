<?PHP
/*
 * Regression test: cis_att_time_rows() (staff_attendance.php) - the per-request staff_att_time fetch used by the two single-employee attendance report
 * endpoints - must return exactly what the per-day SQL it replaces returns:
 *
 *   SELECT A.from_time, A.to_time, GROUP_CONCAT(A.days SEPARATOR ',') FROM staff_att_time AS A
 *   WHERE A.del=1 AND (A.staff_id='X' OR LIKE 'X,%' OR LIKE '%,X' OR LIKE '%,X,%') AND A.from_date<='D' AND A.to_date>='D' GROUP BY A.att_group ORDER BY A.att_group ASC
 *
 * Compared for every employee that has staff_att_time rows, on dates chosen to hit the boundaries (the day before / on / after every from_date and to_date, zero dates,
 * far past and far future), including a synthetic comma-separated staff_id row, a deleted row, and a group whose rows disagree on the times (must fall back).
 * Row order of the days list may differ (the application only tests membership), so the days are compared as sets.
 *
 * Host PHP, DISPOSABLE database only (name must end in _test):   php regression/payroll/att_time_prefetch_test.php
 * The synthetic rows are inserted with staff ids that do not exist and removed again (also on failure).
 */
require __DIR__ . '/_payroll_test_lib.php';
$GLOBALS['__CIS_MYSQLI'] = $db;
define('CIS_BATCH_ATTENDANCE', 0);
require_once dirname(__DIR__, 2) . '/staff_attendance.php';

function like_of($sid) { return " AND(A.staff_id='$sid' OR A.staff_id LIKE '$sid,%' OR A.staff_id LIKE '%,$sid' OR A.staff_id LIKE '%,$sid,%') "; }
function sql_rows($sid, $d)
{
    $r = mysqli_query($GLOBALS['__CIS_MYSQLI'], "SELECT A.from_time, A.to_time, GROUP_CONCAT(A.days SEPARATOR ',') FROM staff_att_time AS A WHERE A.del=1 " . like_of($sid) . " AND A.from_date<='$d' AND A.to_date>='$d' GROUP BY A.att_group ORDER BY A.att_group ASC");
    $o = array(); while ($r && ($x = mysqli_fetch_row($r))) { $days = explode(',', $x[2]); sort($days); $o[] = array($x[0], $x[1], $days); } return $o;
}
function pre_rows($sid, $d)
{
    $r = cis_att_time_rows($sid, $d, like_of($sid));
    if ($r === null) return null;
    $o = array(); foreach ($r as $x) { $days = explode(',', $x[2]); sort($days); $o[] = array($x[0], $x[1], $days); } return $o;
}
t('switch is off by default: the helper returns null so the original per-day query runs (other callers unchanged)', cis_att_time_prefetch() === false && cis_att_time_rows('1', '2026-09-01', like_of('1')) === null);

/* synthetic rows */
snapshot('staff_att_time', "staff_id IN ('990001','990002','990003','990004','990005','990007','7,990006','990006,8','990006')");
register_shutdown_function(function () { restore_all(); q("DELETE FROM staff_att_time WHERE staff_id IN ('990001','990002','990003','990004','990005','990007','7,990006','990006,8','990006','8,990006,9')"); });
q("DELETE FROM staff_att_time WHERE staff_id IN ('990001','990002','990003','990004','990005','990007','7,990006','990006,8','990006','8,990006,9')");
/* the audit columns (created_ip, created_by, updated_ip, updated_by) are NOT NULL without a default: they must be given under STRICT_TRANS_TABLES (production's SQL mode) */
$ins = function ($sid, $g, $fd, $td, $days, $ft = '09:00:00', $tt = '17:00:00', $del = 1) { q("INSERT INTO staff_att_time (staff_id, att_group, from_date, to_date, days, from_time, to_time, created_ip, created_by, updated_ip, updated_by, del) VALUES ('$sid', $g, '$fd', '$td', '$days', '$ft', '$tt', '', 'test', '', 'test', $del)"); };
$ins('990001', 1, '2026-09-01', '2026-09-30', 'monday,tuesday,wednesday');
$ins('990001', 1, '2026-09-01', '2026-09-30', 'thursday,friday');                    // same group, same times: days are concatenated
$ins('990001', 2, '2026-09-10', '2026-09-20', 'saturday', '10:00:00', '14:00:00');      // second group, ordered after group 1
$ins('990002', 5, '2026-01-01', '2026-12-31', 'monday', '08:00:00', '16:00:00', 0);     // deleted row: never returned
$ins('990003', 1, '0000-00-00', '2026-09-30', 'monday');                                // zero from_date
$ins('990004', 1, '2026-09-01', '0000-00-00', 'monday');                                // zero to_date: never matches
$ins('990005', 3, '2026-09-01', '2026-09-30', 'monday', '09:00:00', '17:00:00');
$ins('990005', 3, '2026-09-01', '2026-09-30', 'tuesday', '09:30:00', '17:30:00');       // same group, different times: ambiguous original -> must fall back (null)
$ins('990007', 1, '2026-09-01', '2026-09-30', 'monday');                                // exact duplicate rows: GROUP_CONCAT repeats the day, the prefetch must too
$ins('990007', 1, '2026-09-01', '2026-09-30', 'monday');
$ins('990006', 1, '2026-09-01', '2026-09-30', 'monday');
$ins('7,990006', 2, '2026-09-01', '2026-09-30', 'tuesday', '08:00:00', '12:00:00');      // comma-separated staff ids: matched by the database predicate
$ins('990006,8', 3, '2026-09-01', '2026-09-30', 'wednesday', '07:00:00', '11:00:00');
$ins('8,990006,9', 4, '2026-09-01', '2026-09-30', 'friday', '06:00:00', '10:00:00');

cis_att_time_prefetch(true);
$bad = array(); $cmp = 0; $fallback = 0;
$dates = function ($staffRows) {
    $d = array('0000-00-00', '1970-01-01', '2026-09-15', '2099-12-31');
    foreach ($staffRows as $r) foreach (array($r[0], $r[1]) as $x) { if ($x && $x !== '0000-00-00') foreach (array(-1, 0, 1) as $k) $d[] = date('Y-m-d', strtotime("$x $k day")); }
    return array_values(array_unique($d));
};
/* every real employee with rows + the synthetic ones */
$sids = array_column(rowsOf("SELECT DISTINCT staff_id sid FROM staff_att_time WHERE staff_id NOT LIKE '%,%' AND staff_id NOT LIKE '9900%'"), 'sid');
$sids = array_merge($sids, array('990001', '990002', '990003', '990004', '990006', '7', '8', '9'));
foreach ($sids as $sid) {
    $rows = rowsOf("SELECT from_date, to_date FROM staff_att_time WHERE staff_id='" . esc($sid) . "' OR staff_id LIKE '" . esc($sid) . ",%' OR staff_id LIKE '%," . esc($sid) . "' OR staff_id LIKE '%," . esc($sid) . ",%'");
    $rows = array_map('array_values', $rows);
    foreach ($dates($rows) as $d) {
        $cmp++;
        $a = sql_rows($sid, $d); $b = pre_rows($sid, $d);
        if ($b === null) { $fallback++; continue; }
        if ($a !== $b) { if (count($bad) < 5) $bad[] = array($sid, $d, $a, $b); }
    }
}
t("prefetch result == per-day SQL result for $cmp (employee, date) pairs ($fallback fell back to the SQL)", !$bad, $bad);
t('exact duplicate rows in one group give the same result as the per-day SQL (days repeated)', pre_rows('990007', '2026-09-15') === sql_rows('990007', '2026-09-15') && pre_rows('990007', '2026-09-15') !== null && count(pre_rows('990007', '2026-09-15')[0][2]) === 2);
t('NULL cannot occur: every column the query reads is NOT NULL in this schema', (int)one("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='staff_att_time' AND column_name IN ('staff_id','att_group','from_date','to_date','days','from_time','to_time','del') AND is_nullable='YES'") === 0);
t('ambiguous group (same att_group, different times) falls back to the original query', pre_rows('990005', '2026-09-15') === null);
t('same group concatenates days, groups come out in ascending att_group order', pre_rows('990001', '2026-09-15') === array(array('09:00:00', '17:00:00', array('friday', 'monday', 'thursday', 'tuesday', 'wednesday')), array('10:00:00', '14:00:00', array('saturday'))));
t('deleted rows never match; zero to_date never matches; zero from_date matches', pre_rows('990002', '2026-06-01') === array() && pre_rows('990004', '2026-09-15') === array() && pre_rows('990003', '2026-09-15') !== array());
t('comma-separated staff ids (first, middle, last position) are matched', count(pre_rows('990006', '2026-09-15')) === 4);
t('an invalid or non-canonical date uses the original query', cis_att_time_rows('990001', '2026-9-1', like_of('990001')) === null && cis_att_time_rows('990001', '2026-02-30', like_of('990001')) === null && cis_att_time_rows('990001', '', like_of('990001')) === null);
cis_att_time_prefetch(false);
t('switched off again: returns null', cis_att_time_rows('990001', '2026-09-15', like_of('990001')) === null);
echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
