<?PHP
/*
 * Regression test: staff_award() in staff_careers_profile_edit_more.php (and its widget/ copy) - security batch 8.
 *
 * Bug covered: staff_award() called mysqli_num_rows($rsult_search) - an undefined variable (typo of $result_search). PHP 8 throws a TypeError, so every
 * search or profile request that found a staff member stopped with a fatal error; under PHP 7 the awards were silently never listed.
 * Expected now: a staff member with awards -> one row per award (hidden aw_id + escaped year / title / notes); without awards -> the single empty input row;
 * searches render their result buttons; unexpected input (non-numeric sid, markup in award text) -> no fatal error, award text HTML-escaped.
 *
 * Synthetic data only: two staff rows in a synthetic category and two award rows, snapshotted (journalled) and removed by restore_all() in the shutdown
 * handler, AUTO_INCREMENT reset. Prints no personal data. DISPOSABLE database only.   php regression/payroll/staff_careers_award_test.php
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
$TC = 'zz-careers-award-test';
$G = array('empusername_login' => 'auth-test-global', 'empuserauth_login' => 'Global', 'empuserid_login' => '0');
function cnt($sql, $params = array()) { global $db; $r = mysqli_execute_query($db, $sql, $params); $x = $r ? mysqli_fetch_row($r) : null; return $x ? (int)$x[0] : -1; }
t('fixture: the synthetic category is unused', cnt("SELECT COUNT(*) FROM staff_profile_tb WHERE job_category=?", array($TC)) === 0);

$ai = array();
foreach (array('staff_profile_tb', 'staff_award_tb') as $tb) {
    $ai[$tb] = (int)one("SELECT AUTO_INCREMENT FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='$tb'");
    echo "INFO $tb checksum before: " . rowsOf("CHECKSUM TABLE $tb")[0]['Checksum'] . "\n";
}
$maxStaff = (int)one("SELECT COALESCE(MAX(id),0) FROM staff_profile_tb");
snapshot('staff_profile_tb', "job_category='$TC'");
snapshot('staff_award_tb', "created_by='auth-test-award'");
register_shutdown_function(function () use ($ai) { restore_all(); foreach ($ai as $tb => $v) q("ALTER TABLE $tb AUTO_INCREMENT=$v"); });

function synthetic_row($table, $vals)
{
    $cols = array(); $v = array();
    foreach (rowsOf("SHOW COLUMNS FROM $table") as $c) {
        if (strpos($c['Extra'], 'auto_increment') !== false) continue;
        $f = $c['Field'];
        if (array_key_exists($f, $vals)) $x = $vals[$f];
        else if ($c['Default'] !== null || $c['Null'] === 'YES') continue;
        else if (preg_match('/int|decimal|float|double/i', $c['Type'])) $x = 0;
        else if (preg_match('/^date/i', $c['Type'])) $x = '0000-00-00';
        else $x = '';
        $cols[] = "`$f`"; $v[] = "'" . esc($x) . "'";
    }
    q("INSERT INTO $table (" . implode(',', $cols) . ") VALUES (" . implode(',', $v) . ")");
    return isset($vals['id']) ? (int)$vals['id'] : (int)one("SELECT LAST_INSERT_ID()");
}
$s1 = synthetic_row('staff_profile_tb', array('job_category' => $TC, 'del' => 1, 'staff_id' => 'ZZAW-001', 'staff_name' => 'Award Person', 'releaving_date' => '0000-00-00'));
$s2 = synthetic_row('staff_profile_tb', array('job_category' => $TC, 'del' => 1, 'staff_id' => 'ZZAW-002', 'staff_name' => 'Noaward Person', 'releaving_date' => '0000-00-00'));
$awMax = (int)one("SELECT COALESCE(MAX(id),0) FROM staff_award_tb");   // staff_award_tb.id has no AUTO_INCREMENT: explicit synthetic ids
$a1 = synthetic_row('staff_award_tb', array('id' => $awMax + 1, 'staff_id' => (string)$s1, 'award_year' => 2021, 'award_title' => 'Best Teacher', 'award_notes' => 'Synthetic note', 'created_by' => 'auth-test-award', 'del' => 1));
$a2 = synthetic_row('staff_award_tb', array('id' => $awMax + 2, 'staff_id' => (string)$s1, 'award_year' => 2022, 'award_title' => '<b>Bold</b> "Q" & \'A\'', 'award_notes' => '', 'created_by' => 'auth-test-award', 'del' => 1));
t('fixture: two synthetic staff rows and two synthetic awards inserted', $s1 > $maxStaff && $s2 > $s1 && $a1 > 0 && $a2 > $a1, array('synthetic ids' => array($maxStaff, $s1, $s2, $a1, $a2)));

function fatal($o) { return stripos($o, 'Fatal error') !== false || stripos($o, 'Uncaught') !== false; }
function aw_ids($o) { preg_match_all('#name="aw_id\[\]" id="aw_id\[\]" type="hidden" value="(\d+)"#', $o, $m); return array_map('intval', $m[1]); }
function empty_award_row($o) { return (bool)preg_match('#<input name="aw_year\[\]" id="aw_year\[\]" class="form-control" type="text" size="3" maxlength="4" /></td>#', $o); }
function buttons($o) { return preg_match_all('/ id="st_[^"]*" class="btn_result"/', $o); }

foreach (array('staff_careers_profile_edit_more.php' => 'main', 'widget/staff_careers_profile_edit_more.php' => 'widget/') as $file => $which) {
    // the widget/ copy loads widget/config.php when run from widget/ (no database here): run a root-level copy so it uses the disposable database
    $EP = $file;
    if ($which === 'widget/') { $EP = 'zz_tmp_award_widget_copy.php'; copy("$root/$file", "$root/$EP"); register_shutdown_function(function () use ($root, $EP) { @unlink("$root/$EP"); }); }
    $o = app_run($EP, array('session' => $G, 'get' => array('flag' => '4', 'sid' => (string)$s1)));
    t("$which: profile of a staff member with 2 awards - no fatal error", !fatal($o) && strlen($o) > 1000, array('bytes' => strlen($o)));
    t("$which: one award row per award (hidden ids = the 2 synthetic award ids, in id order)", aw_ids($o) === array($a1, $a2), array('ids' => count(aw_ids($o))));
    t("$which: award values shown (year, title)", strpos($o, 'value="2021"') !== false && strpos($o, 'value="Best Teacher"') !== false);
    t("$which: award text with markup / quotes is HTML-escaped in the input value", strpos($o, '<b>Bold</b>') === false && strpos($o, 'value="&lt;b&gt;Bold&lt;/b&gt; &quot;Q&quot; &amp; &#039;A&#039;"') !== false);
    t("$which: no empty placeholder row when awards exist", !empty_award_row($o));
    $o = app_run($EP, array('session' => $G, 'get' => array('flag' => '4', 'sid' => (string)$s2)));
    t("$which: profile of a staff member without awards - no fatal error, the single empty award row", !fatal($o) && aw_ids($o) === array() && empty_award_row($o));
    $o = app_run($EP, array('session' => $G, 'get' => array('flag' => '2', 'search_str' => 'ZZAW-001')));
    t("$which: staff-id search finds the synthetic staff member and renders 1 result button (crashed before)", !fatal($o) && buttons($o) === 1, array('buttons' => buttons($o)));
    $o = app_run($EP, array('session' => $G, 'get' => array('flag' => '1', 'search_str' => 'Award Person')));
    t("$which: name search renders its result button(s) without a fatal error", !fatal($o) && buttons($o) === cnt("SELECT COUNT(*) FROM staff_profile_tb WHERE del=1 AND staff_name LIKE ?", array('%Award Person%')));
    foreach (array('abc', '', '99999999') as $sid) {
        $o = app_run($EP, array('session' => $G, 'get' => array('flag' => '4', 'sid' => $sid)));
        t("$which: profile with synthetic sid " . json_encode($sid) . " - no fatal error", !fatal($o), array('bytes' => strlen($o)));
    }
}
$h = 'zz_tmp_award_head.php'; file_put_contents("$root/$h", shell_exec('git -C ' . escapeshellarg($root) . ' show HEAD:staff_careers_profile_edit_more.php'));
$o = app_run($h, array('session' => $G, 'get' => array('flag' => '4', 'sid' => (string)$s1))); @unlink("$root/$h");
echo 'INFO committed endpoint, same request: staff_award() TypeError=' . json_encode(strpos($o, 'staff_award()') !== false && strpos($o, 'TypeError') !== false) . "\n";

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
