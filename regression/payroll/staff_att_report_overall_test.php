<?PHP
/*
 * Regression test: staff_att_report_more.php, Overall report, must return a report for employees that have no pending LOP days.
 *
 * Bug reproduced here before the fix: calDefaulterPending() returns an array that has the 'm' / 'e' keys only when LOP days exist, so for a normal employee
 * $lop_list['m'] is null and the Overall branch's in_array($m, $lop_list['m']) throws "TypeError: in_array(): Argument #2 ($haystack) must be of type array, null
 * given" on PHP 8 (PHP 7 only warned and treated it as "not in the list"). The Daily branch of the same file and both branches of the teaching endpoint already use
 * `?? []`. Expected behaviour: "not in the list" - the report is produced and the Overall month cells are present.
 *
 * Also checks that the employee data the report reads is not modified (read-only endpoint) and that the teaching endpoint's Overall report still works.
 * Employees are chosen BY DATA, not by position: two WITHOUT pending LOP days (the crash case) and two WITH pending LOP days (calDefaulterPending() has the 'm'/'e' keys). For the
 * employees WITH LOP days the committed (HEAD) endpoint does not crash, so the fixed endpoint's complete output must be IDENTICAL to HEAD's - the fix must not change a report that worked.
 *
 * Host PHP, DISPOSABLE database only (name must end in _test):   php regression/payroll/staff_att_report_overall_test.php
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$sess = array('empusername_login' => 'x', 'empuserauth_login' => 'Global', 'empuserid_login' => '0');
foreach (array('DB_HOST' => $env['DB_HOST'], 'DB_NAME' => $env['DB_NAME'], 'DB_USER' => $env['DB_USER'], 'DB_PASSWORD' => $env['DB_PASSWORD'], 'DB_PORT' => getenv('DB_PORT') ?: '3306') as $k => $v) { putenv("$k=$v"); $_ENV[$k] = $v; }
$_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SERVER['HTTP_USER_AGENT'] = 'overall-test'; $_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['HTTP_HOST'] = 'localhost';
$root = dirname(__DIR__, 2);
chdir($root);
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
require_once $root . '/config.php';
if (!defined('CACHE_REFRESH')) define('CACHE_REFRESH', '1');
require_once $root . '/staff_attendance.php';
$withLop = $noLop = array();
foreach (rowsOf("SELECT id, staff_id, att_category FROM staff_profile_tb WHERE del=1 AND att_category!='' AND staff_bio_id!='' AND (releaving_date='0000-00-00' OR releaving_date>'2026-09-01') ORDER BY id LIMIT 80") as $r) {
    if (count($withLop) >= 2 && count($noLop) >= 2) break;
    $res = calDefaulterPending($r['id'], $r['staff_id'], getLPTime($r['att_category']), '2026-08-26', '2026-09-25', 1);   // the same range the report requests below
    if (!empty($res['m']) || !empty($res['e'])) { if (count($withLop) < 2) $withLop[] = $r['id']; } else { if (count($noLop) < 2) $noLop[] = $r['id']; }
}
t('fixtures: employees WITHOUT pending LOP days exist (the PHP 8 crash case)', count($noLop) >= 1, count($noLop));
t('fixtures: employees WITH pending LOP days exist (keys m/e present)', count($withLop) >= 1, count($withLop));
$ids = array_merge($noLop, $withLop);
$mid = strtotime('2026-09-10');
$before = array();
foreach ($ids as $id) $before[$id] = md5(json_encode(rowsOf("SELECT * FROM staff_profile_tb WHERE id='" . (int)$id . "'")));
function report($ep, $id, $mid, $type = 'Overall')
{
    global $sess;
    return app_run($ep, array('session' => $sess, 'get' => array('fmonth' => (string)strtotime('-15 days', $mid), 'tmonth' => (string)strtotime('+15 days', $mid), 'rtype' => $type, 'id' => '0', 's_staff' => (string)$id, 'flag' => '1')));
}
function lf_json($o) { $j = json_decode($o, true); if ($j === null) return $o; array_walk_recursive($j, function (&$v) { if (is_string($v)) $v = str_replace("", '', $v); }); return json_encode($j); }
$headCopy = 'zz_tmp_head_staff_att_report_more.php';
$headSrc = shell_exec('git -C ' . escapeshellarg($root) . ' show HEAD:staff_att_report_more.php');
t('the committed (HEAD) staff endpoint can be read for the comparison', is_string($headSrc) && strlen($headSrc) > 1000);
file_put_contents("$root/$headCopy", $headSrc);
register_shutdown_function(function () use ($root, $headCopy) { @unlink("$root/$headCopy"); });
foreach ($ids as $i => $id) {
    $o = report('staff_att_report_more.php', $id, $mid);
    $j = json_decode($o, true);
    t("staff endpoint, Overall, employee " . ($i + 1) . ": no PHP fatal error", strpos($o, 'Fatal error') === false && strpos($o, 'Uncaught') === false, substr(preg_replace('~C:\\\\[^ ]+~', '<path>', $o), 0, 160));
    t("staff endpoint, Overall, employee " . ($i + 1) . ": a report row with the Overall month cells is returned", is_array($j) && isset($j[0]) && is_string($j[0]) && preg_match('#<small>/\d#', $j[0]) === 1, is_array($j) ? 'json without month cells' : 'not json');
    $d = report('staff_att_report_more.php', $id, $mid, 'Daily');
    t("staff endpoint, Daily, employee " . ($i + 1) . ": still returns a report (unchanged path)", is_array(json_decode($d, true)) && strpos($d, 'Fatal error') === false);
    if (in_array($id, $withLop, true)) {
        $h = report($headCopy, $id, $mid);
        t("staff endpoint, Overall, employee " . ($i + 1) . " (WITH LOP days): output identical to the committed code (the fix changes nothing where it did not crash)", strpos($h, 'Fatal error') === false && lf_json($h) === lf_json($o),   // (git show returns LF text, the working tree file is CRLF: only the line endings inside the HTML string differ)
             strlen($h) . ' vs ' . strlen($o));
    }
    $tt = report('teaching_staff_att_report_more.php', $id, $mid);
    t("teaching endpoint, Overall, employee " . ($i + 1) . ": still returns a report", is_array(json_decode($tt, true)) && strpos($tt, 'Fatal error') === false);
}
$changed = array();
foreach ($ids as $id) if ($before[$id] !== md5(json_encode(rowsOf("SELECT * FROM staff_profile_tb WHERE id='" . (int)$id . "'")))) $changed[] = 'employee row changed';
t('the report requests did not modify the employee rows', !$changed, $changed);
echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
