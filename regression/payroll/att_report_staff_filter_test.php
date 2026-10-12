<?PHP
/*
 * Regression test: the optional "Staff" filter of the Reports Month page (teaching_staff_att_report.php + teaching_staff_att_report_lib.php).
 *
 * The report lists the employees active in the date range and in the chosen categories (unchanged). The Staff filter only narrows that set.
 * Checked on the real page (POST "Generate" as the browser sends it): no selection / cleared selection / everybody ticked = exactly the old list in the
 * old order; one or several ticked staff = only those; ticked staff outside the chosen category or dates are left out and reported; invalid ids refuse the
 * request; categories and dates still filter; the JSON staff list used by the drop-down; unauthorised access.
 *
 * Host PHP, DISPOSABLE database only (name must end in _test):   php regression/payroll/att_report_staff_filter_test.php
 * Read-only apart from the audit-log rows the page writes (removed again).
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';

$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb");
register_shutdown_function(function () { global $maxLog; q("DELETE FROM log_tb WHERE id>$maxLog AND log_page LIKE 'teaching_staff_att_report%'"); });

$sid = 'tsar' . bin2hex(random_bytes(8));
$admin = array('empusername_login' => 'ritsupport', 'empuserauth_login' => 'Global', 'empuserid_login' => '0', 'stclgusername_session_id' => 'tsar');
function pg($post = null, $get = null, $session = null) { global $sid, $admin; $o = array('sid' => $sid, 'session' => $session ?? $admin); if ($post) $o['post'] = $post; if ($get) $o['get'] = $get; return app_run('teaching_staff_att_report.php', $o); }
function listed($html) { preg_match_all('~name="s_staff\[\]" value="(\d+)"~', $html, $m); return array_map('intval', $m[1]); }
function gen($cats, $from, $to, $staff = null, $type = 'Monthly') { $p = array('search_category' => $cats, 'report_type' => $type, 'from_date' => $from, 'to_date' => $to, 'Submit' => 'Generate'); if ($staff !== null) $p['search_staff'] = $staff; return pg($p); }
/* the report's own rule, written out here as it was before the filter existed (same SQL, same order) */
function original_list($cats, $from, $to) { $in = implode(' OR ', array_map(function ($c) { return 'job_category="' . (int)$c . '"'; }, $cats)); return array_map('intval', array_column(rowsOf("SELECT id FROM staff_profile_tb WHERE del=1 AND (joined_date ='0000-00-00' OR joined_date<='" . date('Y-m-d', strtotime($to)) . "') AND (releaving_date ='0000-00-00' OR releaving_date>'" . date('Y-m-d', strtotime($from)) . "') AND ( $in ) "), 'id')); }

$F = '26-08-2026'; $T = '25-09-2026';
$c1 = 253; $c2 = 255;                                                 // RIT - Academic, RIT - Non Academic in the test data
$base = original_list(array($c1), $F, $T);
t('fixture: the Academic category has employees in the period', count($base) > 20, count($base));
$staffA = $base[3]; $staffB = $base[10]; $staffC = $base[17];
$other = original_list(array($c2), $F, $T)[0];                        // an employee of the OTHER category

/* ---- no selection: the report as before ---- */
$html = gen(array((string)$c1), $F, $T);
t('no selection: exactly the old employee list, in the old order', listed($html) === $base, array(count(listed($html)), count($base)));
t('no selection: no staff note in the heading and no error', strpos($html, 'Selected staff') === false && strpos($html, 'Not generated') === false);
t('no selection: an empty selection list gives the same', listed(gen(array((string)$c1), $F, $T, array())) === $base);
t('no selection: a blank value in the list gives the same', listed(gen(array((string)$c1), $F, $T, array(''))) === $base);
$two = original_list(array($c1, $c2), $F, $T);
t('no selection, two categories: the old list (both categories)', listed(gen(array((string)$c1, (string)$c2), $F, $T)) === $two);
t('no selection: Over All gives the same employees as Monthly', listed(gen(array((string)$c1), $F, $T, null, 'Overall')) === $base);

/* ---- select staff ---- */
$one = listed(gen(array((string)$c1), $F, $T, array((string)$staffA)));
t('one employee selected: the report lists only that employee', $one === array($staffA), $one);
$many = listed(gen(array((string)$c1), $F, $T, array((string)$staffC, (string)$staffA, (string)$staffB)));
t('several employees selected: only those, in the report\'s staff order (not in click order)', $many === array_values(array_filter($base, function ($i) use ($staffA, $staffB, $staffC) { return in_array($i, array($staffA, $staffB, $staffC), true); })) && count($many) === 3, $many);
$html = gen(array((string)$c1), $F, $T, array((string)$staffA, (string)$staffB));
t('selected staff are named in the report heading', strpos($html, 'Selected staff: 2') !== false);
t('selected staff stay ticked in the drop-down after Generate (and the list is rebuilt for the category)', preg_match('~<option value="' . $staffA . '" selected>~', $html) === 1 && preg_match('~<option value="' . $staffB . '" selected>~', $html) === 1 && preg_match('~<option value="' . $staffC . '">~', $html) === 1);
t('select all: ticking every eligible employee gives the whole old list (same as no selection)', listed(gen(array((string)$c1), $F, $T, array_map('strval', $base))) === $base);
t('select all: no staff note in the heading', strpos(gen(array((string)$c1), $F, $T, array_map('strval', $base)), 'Selected staff') === false);
t('large selection: 250 ticked employees are not cut off at a page', count(listed(gen(array((string)$c1), $F, $T, array_map('strval', array_slice($base, 0, 250))))) === min(250, count($base)));
t('duplicate ids in the selection are counted once', listed(gen(array((string)$c1), $F, $T, array((string)$staffA, (string)$staffA, (string)$staffA))) === array($staffA));

/* ---- interaction with category and dates ---- */
$html = gen(array((string)$c1), $F, $T, array((string)$staffA, (string)$other));
t('category filter: a ticked employee of another category is left out and the user is told', listed($html) === array($staffA) && strpos($html, 'left out') !== false);
$html = gen(array((string)$c1), $F, $T, array((string)$other));
t('category filter: only employees of another category ticked => not generated, clear message, no employee list', listed($html) === array() && strpos($html, 'None of the selected staff belong to the chosen categories and dates') !== false);
t('category filter: with both categories chosen the other-category employee is included', listed(gen(array((string)$c1, (string)$c2), $F, $T, array((string)$staffA, (string)$other))) === array_values(array_intersect($two, array($staffA, $other))));
$late = (int)one("SELECT id FROM staff_profile_tb WHERE del=1 AND job_category=$c1 AND releaving_date='0000-00-00' AND joined_date>'2026-01-01' AND joined_date<='2026-09-25' ORDER BY id LIMIT 1");
if ($late) {
    $html = gen(array((string)$c1), '01-01-2025', '31-01-2025', array((string)$late));
    t('date filter: an employee who joined after the chosen period is not eligible (not generated)', listed($html) === array() && strpos($html, 'None of the selected staff') !== false);
}
t('date filter: the same employee is listed once the period covers the join date', !$late || listed(gen(array((string)$c1), $F, '31-12-2026', array((string)$late))) === array($late));
$expDates = original_list(array($c1), '10-09-2026', '20-09-2026');
t('date filter: a different period without selection still follows the old rule', listed(gen(array((string)$c1), '10-09-2026', '20-09-2026')) === $expDates);

/* ---- invalid input ---- */
foreach (array('text id' => array('abc'), 'sql text' => array("1 OR 1=1"), 'negative' => array('-3'), 'decimal' => array('1.5'), 'mixed good and bad' => array((string)$staffA, 'zz'), 'nested' => array(array('1'))) as $label => $bad) {
    $html = gen(array((string)$c1), $F, $T, $bad);
    t("invalid ids ($label): refused, no employee list, nothing generated", listed($html) === array() && strpos($html, 'Not generated') !== false, substr(strip_tags($html), 0, 0));
}
$html = pg(array('search_category' => array((string)$c1), 'report_type' => 'Monthly', 'from_date' => $F, 'to_date' => $T, 'Submit' => 'Generate', 'search_staff' => 'all'));
t('invalid ids (not a list): refused', listed($html) === array() && strpos($html, 'Not generated') !== false);
t('category value that is not a number matches nothing (as before) and cannot widen the list', listed(gen(array('253" OR 1=1 -- '), $F, $T)) === array());

/* ---- the staff list behind the drop-down ---- */
$j = json_decode(trim(pg(null, array('staff_list' => '1', 'cat' => array((string)$c1), 'from' => $F, 'to' => $T))), true);
t('staff list (JSON): the same employees the report lists, in staff-id order, with code and name', ($j['ok'] ?? false) && array_column($j['staff'], 'id') === array_map('intval', array_column(rowsOf("SELECT id FROM staff_profile_tb WHERE id IN (" . implode(',', $base) . ") ORDER BY staff_id ASC, id ASC"), 'id')) && isset($j['staff'][0]['code']) && isset($j['staff'][0]['name']));
$j2 = json_decode(trim(pg(null, array('staff_list' => '1', 'cat' => array((string)$c1, (string)$c2), 'from' => $F, 'to' => $T))), true);
t('staff list (JSON): two categories give both', count($j2['staff']) === count($two));
foreach (array('no category' => array('staff_list' => '1', 'from' => $F, 'to' => $T), 'no dates' => array('staff_list' => '1', 'cat' => array((string)$c1)), 'bad category' => array('staff_list' => '1', 'cat' => array('x'), 'from' => $F, 'to' => $T)) as $label => $g) {
    $jj = json_decode(trim(pg(null, $g)), true);
    t("staff list (JSON): $label gives an empty list, not everybody", ($jj['ok'] ?? false) && $jj['staff'] === array(), $jj);
}

/* ---- authorisation ---- */
$nobody = array('empusername_login' => 'nobody', 'empuserauth_login' => 'Staff', 'empuserid_login' => '999999', 'stclgusername_session_id' => 'tsar');
$un = pg(null, array('staff_list' => '1', 'cat' => array((string)$c1), 'from' => $F, 'to' => $T), $nobody);
t('unauthorised: an administrator without the right gets neither the page nor the staff list', strpos($un, '"staff"') === false && strpos($un, 'Reports Month') === false && strpos($un, 'search_staff') === false, substr($un, 0, 100));
$un2 = gen(array((string)$c1), $F, $T);
$un3 = app_run('teaching_staff_att_report.php', array('sid' => 'tsaranon' . bin2hex(random_bytes(4)), 'session' => array(), 'get' => array('staff_list' => '1', 'cat' => array((string)$c1), 'from' => $F, 'to' => $T)));
t('unauthorised: not signed in => no staff list', strpos($un3, '"staff"') === false);

/* ---- the Staff control is on the page, beside Category ---- */
$page = pg();
t('page: the Staff drop-down sits right after Category in the Filter panel', preg_match('~name="search_category\[\]".*?</select>.*?Staff\s*</label>.*?name="search_staff\[\]" id="search_staff" multiple~s', $page) === 1);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
