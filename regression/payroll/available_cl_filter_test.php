<?PHP
/*
 * Regression test: the Category / Staff filter of the Available CL / EL / OD page (staff_cl_el.php + staff_cl_el_lib.php).
 *
 * The filter only NARROWS the employees listed (active AND chosen categories AND chosen staff). No filter = the page as before (same rows, same order,
 * same 50-per-page paging). The filter never starts a clear operation: Clear still acts on explicitly ticked employees (previewed, confirmed) or on the
 * separate explicit all-staff operation, and when the page is filtered the server also refuses ticked employees outside that filter.
 *
 * Host PHP, DISPOSABLE database only (name must end in _test):   php regression/payroll/available_cl_filter_test.php
 * One employee's CL opening balance is cleared and put back (the clear stays inside the previewed scope); nothing else is written.
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';

$A = (int)one("SELECT id FROM staff_profile_tb WHERE staff_id='10024' AND del=1");   // opening-balance row (5/8/5)
$B = (int)one("SELECT id FROM staff_profile_tb WHERE staff_id='10201' AND del=1");   // opening-balance row (4/4/4)
if (!$A || !$B) { fwrite(STDERR, "test employees not found\n"); exit(2); }
$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb");
snapshot('staff_att_cl', '1=1');
register_shutdown_function(function () { restore_all(); q("DELETE FROM log_tb WHERE log_page LIKE 'staff_cl_el%' AND id>" . $GLOBALS['maxLog']); });

foreach (array('DB_HOST' => $env['DB_HOST'], 'DB_NAME' => $env['DB_NAME'], 'DB_USER' => $env['DB_USER'], 'DB_PASSWORD' => $env['DB_PASSWORD'], 'DB_PORT' => getenv('DB_PORT') ?: '3306') as $k => $v) { putenv("$k=$v"); $_ENV[$k] = $v; }
$_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SERVER['HTTP_USER_AGENT'] = 'clel-filter-test'; $_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['HTTP_HOST'] = 'localhost';
chdir(dirname(__DIR__, 2));
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
require_once dirname(__DIR__, 2) . '/config.php';
if (!defined('CACHE_REFRESH')) define('CACHE_REFRESH', '1');
require_once dirname(__DIR__, 2) . '/staff_attendance.php';
require_once dirname(__DIR__, 2) . '/staff_cl_el_lib.php';
$app = $GLOBALS['__CIS_MYSQLI'];
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$sid = 'clelf' . bin2hex(random_bytes(8));
$token = bin2hex(random_bytes(16));
$admin = array('empusername_login' => 'ritsupport', 'empuserauth_login' => 'Global', 'empuserid_login' => '0', 'stclgusername_session_id' => 'clelf', 'cis_clel_csrf' => $token);
function pg($post = null, $get = null, $session = null) { global $sid, $admin; $o = array('sid' => $sid, 'session' => $session ?? $admin); if ($post) $o['post'] = $post; if ($get) $o['get'] = $get; return app_run('staff_cl_el.php', $o); }
function js($out) { $j = json_decode(trim($out), true); return is_array($j) ? $j : array('_raw' => substr($out, 0, 200)); }
function rows_on($html) { preg_match_all('~class="clel-sel" value="(\d+)"~', $html, $m); return array_map('intval', $m[1]); }
function shown_of($html) { return preg_match('~Showing (\d+) to (\d+) of (\d+) entries~', $html, $m) ? array((int)$m[1], (int)$m[2], (int)$m[3]) : null; }
function ids_of($sql) { return array_map('intval', array_column(rowsOf($sql), 'id')); }
$ACT = "del=1 AND (releaving_date > DATE(NOW()) OR releaving_date='0000-00-00')";
$tk = array('csrf_token' => $token);
$c1 = 253; $c2 = 255;

/* ---- 1. no filter: the page as before ---- */
$all = ids_of("SELECT id FROM staff_profile_tb WHERE $ACT ORDER BY staff_id ASC");
$h = pg();
t('no filter: the first page lists the same 50 employees in the same order as before', rows_on($h) === array_slice($all, 0, 50), array(count(rows_on($h))));
t('no filter: "Showing 1 to 50 of N" counts every active employee', shown_of($h) === array(1, 50, count($all)), shown_of($h));
$h2 = pg(null, array('page' => '2'));
t('no filter: page 2 is the next 50', rows_on($h2) === array_slice($all, 50, 50));
t('no filter: no "Filter on" note and no error', strpos($h, 'clel_filterinfo') === false);
t('no filter: the all-staff menu entry names every active employee and does not mention a filter', strpos($h, 'id="clel_sel_all" class="clel-danger">Select ALL staff in the system (' . count($all) . ' employees)</a>') !== false && strpos($h, 'id="clel_sel_filter"') === false);
t('no filter: the three Clear buttons start disabled, as before', substr_count($h, 'class="btn btn-warning clel-clear"') === 3);

/* ---- 2. category list and staff list ---- */
$cats = cis_clel_categories($app);
$expectCats = rowsOf("SELECT DISTINCT(B.id) id FROM staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id WHERE A.del=1 AND (A.releaving_date > DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.category='Category'");
t('categories: same source as Reports Month (categories with active staff)', count($cats) === count($expectCats) && isset($cats[$c1]) && isset($cats[$c2]), array_keys($cats));
preg_match('~<select name="cat\[\]" id="cl_category".*?</select>~s', $h, $m);
t('categories: every one is an option of the Category drop-down', substr_count($m[0] ?? '', '<option') === count($cats));
t('page: the Filter panel has Category and Staff side by side (same markup as Reports Month) and Go / Reset', preg_match('~name="cat\[\]" id="cl_category".*?</select>.*?Staff</label>.*?name="fs\[\]" id="cl_staff" multiple~s', $h) === 1 && strpos($h, 'id="clel_filter_go"') !== false && strpos($h, 'id="clel_filter_reset"') !== false);
$optsAll = substr_count(substr($h, strpos($h, 'id="cl_staff"')), '<option value=');
t('page: before a category is chosen the Staff list holds every active employee (a Staff ID can be searched straight away), with a search hint', $optsAll === count($all) && strpos($h, 'Type a Staff ID or a name to search.') !== false, $optsAll);
preg_match('~<option value="(\d+)">([^ ]+) - ([^<]+)</option>~', substr($h, strpos($h, 'id="cl_staff"')), $mo);
t('page: each Staff option shows Staff ID and name; its value is the database id, not the Staff ID', $mo && $mo[1] !== $mo[2] && (string)one('SELECT staff_id FROM staff_profile_tb WHERE id=' . (int)$mo[1]) === $mo[2], $mo);
$base1 = ids_of("SELECT id FROM staff_profile_tb WHERE $ACT AND job_category=$c1 ORDER BY staff_id ASC");
$base2 = ids_of("SELECT id FROM staff_profile_tb WHERE $ACT AND job_category=$c2 ORDER BY staff_id ASC");
$j = js(pg(null, array('staff_list' => '1', 'cat' => array((string)$c1))));
t('staff list: the active employees of the chosen category, staff-id order, with code and name', ($j['ok'] ?? false) && array_column($j['staff'], 'id') === $base1 && isset($j['staff'][0]['code'], $j['staff'][0]['name']));
$j = js(pg(null, array('staff_list' => '1', 'cat' => array((string)$c1, (string)$c2))));
t('staff list: two categories give both', ($j['ok'] ?? false) && count($j['staff']) === count($base1) + count($base2));
foreach (array('no category' => array('staff_list' => '1'), 'empty list' => array('staff_list' => '1', 'cat' => array())) as $label => $g) {
    $j = js(pg(null, $g));
    t("staff list: $label lists every active employee as OPTIONS to choose from (never a selection), each with Staff ID and name", ($j['ok'] ?? false) && array_column($j['staff'], 'id') === $all && isset($j['staff'][0]['code'], $j['staff'][0]['name']) && (string)$j['staff'][0]['code'] !== (string)$j['staff'][0]['id'], count($j['staff'] ?? array()));
}
foreach (array('text' => 'abc', 'sql' => '253 OR 1=1', 'unknown id' => '999999', 'negative' => '-1') as $label => $bad) {
    $r = pg(null, array('staff_list' => '1', 'cat' => array($bad)));
    $j = js($r);
    t("staff list: category '$label' is refused (422 style error), no staff returned", ($j['ok'] ?? true) === false && !isset($j['staff']), $j);
}
$j = js(pg(null, array('staff_list' => '1', 'cat' => 'x')));
t('staff list: a category that is not a list is refused', ($j['ok'] ?? true) === false);

/* ---- 3. category filtering and paging ---- */
$h = pg(null, array('cat' => array((string)$c1)));
t('category filter: only that category\'s employees, in the usual order, first 50', rows_on($h) === array_slice($base1, 0, 50), array(count(rows_on($h))));
t('category filter: "Showing 1 to 50 of N" counts only the category', shown_of($h) === array(1, min(50, count($base1)), count($base1)), shown_of($h));
t('category filter: a note states the filter and the match count', strpos($h, 'Filter on:') !== false && strpos($h, '<strong>' . count($base1) . '</strong> employee(s) match') !== false);
t('category filter: the category stays selected in the Category drop-down and the Staff drop-down lists its staff', preg_match('~<option value="' . $c1 . '" selected>~', $h) === 1 && substr_count(substr($h, strpos($h, 'id="cl_staff"')), '<option value=') >= count($base1));
$q = 'cat%5B%5D=' . $c1;
t('paging: the page links carry the filter', strpos($h, "staff_cl_el.php?{$q}&page=2") !== false || strpos($h, "?{$q}&page=2") !== false, substr($h, strpos($h, "pagination"), 160));
$h2 = pg(null, array('cat' => array((string)$c1), 'page' => '2'));
t('paging: page 2 of the filtered list is the next 50 of that category only', rows_on($h2) === array_slice($base1, 50, 50) && shown_of($h2)[2] === count($base1));
$last = (int)ceil(count($base1) / 50);
$hl = pg(null, array('cat' => array((string)$c1), 'page' => (string)$last));
t('paging: the last filtered page holds the remainder', rows_on($hl) === array_slice($base1, ($last - 1) * 50, 50));
$h = pg(null, array('cat' => array((string)$c1, (string)$c2)));
t('two categories: both categories\' employees', shown_of($h)[2] === count($base1) + count($base2));
t('category filter: the all-staff menu entry still counts the WHOLE system and says it ignores the filter', strpos($h, 'Select ALL staff in the system (' . count($all) . ' employees) - the whole system, ignores the filter') !== false);
t('category filter: a "select all matching the filter" entry names the filtered total (separate from all-staff)', strpos($h, 'id="clel_sel_filter"') !== false && strpos($h, 'Select all matching the filter (' . (count($base1) + count($base2)) . ' employees)') !== false);
$h = pg(null, array('cat' => array('999999')));
t('unknown category: not applied, nothing listed, clear message', strpos($h, 'Filter not applied') !== false && rows_on($h) === array() && strpos($h, 'The filter could not be applied') !== false);

/* ---- 4. staff filtering ---- */
$sA = $base1[3]; $sB = $base1[10]; $sC = $base1[17];
$h = pg(null, array('cat' => array((string)$c1), 'fs' => array((string)$sA)));
t('one staff chosen: one row, and it is that employee', rows_on($h) === array($sA) && shown_of($h) === array(1, 1, 1), array(rows_on($h), shown_of($h)));
$h = pg(null, array('cat' => array((string)$c1), 'fs' => array((string)$sC, (string)$sA, (string)$sB)));
t('several staff chosen: those rows only, in staff-id order (not click order)', rows_on($h) === array_values(array_filter($base1, function ($i) use ($sA, $sB, $sC) { return in_array($i, array($sA, $sB, $sC), true); })) && count(rows_on($h)) === 3);
t('several staff chosen: the chosen staff stay ticked in the Staff drop-down', preg_match('~<option value="' . $sA . '" selected>~', $h) === 1 && preg_match('~<option value="' . $sC . '" selected>~', $h) === 1);
$h = pg(null, array('cat' => array((string)$c1), 'fs' => array_map('strval', $base1)));
t('select all in the Staff drop-down = the whole category (same as no staff filter)', rows_on($h) === array_slice($base1, 0, 50) && shown_of($h)[2] === count($base1));
$h = pg(null, array('cat' => array((string)$c1), 'fs' => array((string)$sA, (string)$base2[0])));
t('staff outside the chosen category are left out and the page says so', rows_on($h) === array($sA) && strpos($h, 'not in the chosen category and were left out') !== false);
$h = pg(null, array('cat' => array((string)$c1), 'fs' => array((string)$base2[0])));
t('only staff of another category chosen: nothing listed, clear message (not everybody)', rows_on($h) === array() && strpos($h, 'None of the selected staff belong to the chosen category') !== false);
$inactive = (int)one("SELECT id FROM staff_profile_tb WHERE NOT ($ACT) ORDER BY id LIMIT 1");
if ($inactive) {
    $h = pg(null, array('cat' => array((string)$c1), 'fs' => array((string)$inactive)));
    t('an inactive employee id in the Staff filter lists nothing', rows_on($h) === array());
}
foreach (array('text id' => array('abc'), 'sql text' => array('1 OR 1=1'), 'negative' => array('-3'), 'decimal' => array('1.5'), 'mixed' => array((string)$sA, 'zz'), 'nested' => array(array('1'))) as $label => $bad) {
    $h = pg(null, array('cat' => array((string)$c1), 'fs' => $bad));
    t("invalid staff ids ($label): filter refused, no rows, no fallback to everybody", strpos($h, 'Filter not applied') !== false && rows_on($h) === array(), count(rows_on($h)));
}
$h = pg(null, array('cat' => array((string)$c1), 'fs' => 'all'));
t('invalid staff ids (not a list): refused', strpos($h, 'Filter not applied') !== false && rows_on($h) === array());
$h = pg(null, array('fs' => array((string)$sA, (string)$base2[0])));
t('staff without a category: only those employees (subject to being active)', rows_on($h) === array_values(array_filter($all, function ($i) use ($sA, $base2) { return $i === $sA || $i === $base2[0]; })));

/* ---- 5. rows show the right balances ---- */
$pol = mysqli_fetch_assoc(mysqli_query($app, "SELECT att_category FROM staff_profile_tb WHERE id=$A"));
$av = cis_clel_available($A, $pol['att_category']);
$catA = (int)one("SELECT job_category FROM staff_profile_tb WHERE id=$A");
$h = pg(null, array('cat' => array((string)$catA), 'fs' => array((string)$A)));
preg_match('~<tr class="odd gradeX" >\s*<td class="clel-selcell"><input type="checkbox" class="clel-sel" value="' . $A . '"[^>]*/>.*?</tr>~s', $h, $row);
t('filtered row: the same Available CL / EL / OD and Opening values as the unfiltered page', isset($row[0]) && strpos($row[0], '<td class="clel-bal">' . $av['cl'] . '</td>') !== false && strpos($row[0], '<td class="clel-bal">' . $av['el'] . '</td>') !== false && strpos($row[0], '<td class="clel-bal">' . $av['od'] . '</td>') !== false && strpos($row[0], 'value="5"') !== false, $row[0] ?? null);

/* ---- 6. select all matching the filter (server list) ---- */
$j = js(pg(null, array('scope_ids' => '1', 'cat' => array((string)$c1))));
t('scope ids: every employee of the filter (all pages), staff-id order', ($j['ok'] ?? false) && $j['ids'] === $base1 && $j['count'] === count($base1));
$j = js(pg(null, array('scope_ids' => '1', 'cat' => array((string)$c1), 'fs' => array((string)$sA, (string)$sB))));
t('scope ids: category + staff filter', ($j['ok'] ?? false) && $j['ids'] === array_values(array_filter($base1, function ($i) use ($sA, $sB) { return $i === $sA || $i === $sB; })));
$j = js(pg(null, array('scope_ids' => '1')));
t('scope ids: with no filter it refuses (it can never mean everybody)', ($j['ok'] ?? true) === false);
foreach (array('bad category' => array('scope_ids' => '1', 'cat' => array('x')), 'bad staff' => array('scope_ids' => '1', 'cat' => array((string)$c1), 'fs' => array('x'))) as $label => $g) {
    $j = js(pg(null, $g));
    t("scope ids: $label is refused", ($j['ok'] ?? true) === false && !isset($j['ids']), $j);
}

/* ---- 7. clear stays inside the previewed scope; the filter never widens it ---- */
$before = rowsOf('SELECT id, staff_id, comp_cl, comp_el, comp_od FROM staff_att_cl ORDER BY id');
$rP = js(pg(array_merge($tk, array('action' => 'preview', 'leave_type' => 'CL', 'scope' => 'selected', 'staff' => array((string)$A), 'f_cat' => array((string)$catA), 'f_fs' => array((string)$A)))));
t('preview inside the filter works: one employee, exact count', ($rP['ok'] ?? false) && $rP['requested'] === 1 && !empty($rP['token']), $rP);
$inside = ids_of("SELECT id FROM staff_profile_tb WHERE $ACT AND job_category<>$catA ORDER BY id LIMIT 1");
$rO = js(pg(array_merge($tk, array('action' => 'preview', 'leave_type' => 'CL', 'scope' => 'selected', 'staff' => array((string)$A, (string)$inside[0]), 'f_cat' => array((string)$catA)))));
t('preview: a ticked employee outside the page\'s category filter is refused, nothing prepared', ($rO['ok'] ?? true) === false && stripos($rO['error'] ?? '', 'outside the current filter') !== false && empty($rO['token']), $rO);
$rO = js(pg(array_merge($tk, array('action' => 'preview', 'leave_type' => 'CL', 'scope' => 'selected', 'staff' => array((string)$A), 'f_cat' => array((string)$catA), 'f_fs' => array((string)$B)))));
t('preview: a ticked employee outside the page\'s staff filter is refused', ($rO['ok'] ?? true) === false, $rO);
$rO = js(pg(array_merge($tk, array('action' => 'preview', 'leave_type' => 'CL', 'scope' => 'selected', 'staff' => array((string)$A), 'f_cat' => array('abc')))));
t('preview: an invalid filter is refused (never treated as no filter)', ($rO['ok'] ?? true) === false, $rO);
$rO = js(pg(array_merge($tk, array('action' => 'preview', 'leave_type' => 'CL', 'scope' => 'selected', 'staff' => array(), 'f_cat' => array((string)$catA)))));
t('preview: an empty selection is refused even with a filter (a filter is not a selection)', ($rO['ok'] ?? true) === false && stripos($rO['error'] ?? '', 'No employee selected') !== false, $rO);
$rO = js(pg(array_merge($tk, array('action' => 'preview', 'leave_type' => 'CL', 'scope' => 'selected', 'staff' => array('abc'), 'f_cat' => array((string)$catA)))));
t('preview: an invalid staff id is refused', ($rO['ok'] ?? true) === false);
$rO = js(pg(array('action' => 'preview', 'leave_type' => 'CL', 'scope' => 'selected', 'staff' => array((string)$A), 'f_cat' => array((string)$catA))));
t('csrf: preview without a token is refused (filter fields do not bypass it)', ($rO['ok'] ?? true) === false && stripos($rO['error'] ?? '', 'security token') !== false, $rO);
$rN = js(pg(array_merge($tk, array('action' => 'preview', 'leave_type' => 'CL', 'scope' => 'selected', 'staff' => array((string)$A, (string)$B)))));
t('no filter fields: the existing preview behaviour is unchanged', ($rN['ok'] ?? false) && $rN['requested'] === 2, $rN);
t('previews wrote nothing', rowsOf('SELECT id, staff_id, comp_cl, comp_el, comp_od FROM staff_att_cl ORDER BY id') == $before);
// execute the in-filter preview: only that employee's CL changes
pg(array_merge($tk, array('action' => 'clear', 'preview_token' => $rP['token'], 'return_page' => '1', 'f_cat' => array((string)$catA))));
$after = rowsOf('SELECT id, staff_id, comp_cl, comp_el, comp_od FROM staff_att_cl ORDER BY id');
$changed = array();
foreach ($after as $i => $r) if ($r != $before[$i]) $changed[] = $r['staff_id'] . ':' . $before[$i]['comp_cl'] . '->' . $r['comp_cl'];
t('clear: exactly the previewed employee changed, only comp_cl (EL and OD and every other employee untouched)', count($changed) === 1 && strpos($changed[0], $A . ':') === 0 && (function ($a, $b) use ($A) { foreach ($b as $i => $r) if ((int)$r['staff_id'] === $A) return $r['comp_el'] === $a[$i]['comp_el'] && $r['comp_od'] === $a[$i]['comp_od'] && $r['comp_cl'] === ''; return false; })($before, $after), $changed);
$again = pg(array_merge($tk, array('action' => 'clear', 'preview_token' => $rP['token'], 'return_page' => '1')));
t('clear: the confirmation is single-use (second submit changes nothing)', rowsOf('SELECT id, staff_id, comp_cl, comp_el, comp_od FROM staff_att_cl ORDER BY id') == $after);
$rAll = js(pg(array_merge($tk, array('action' => 'preview', 'leave_type' => 'CL', 'scope' => 'all', 'f_cat' => array((string)$catA)))));
t('all-staff stays separate: it still needs the typed phrase and ignores the filter fields (whole system)', ($rAll['ok'] ?? false) && $rAll['phrase'] === 'CLEAR ALL STAFF' && $rAll['requested'] === count($all), array($rAll['phrase'] ?? null, $rAll['requested'] ?? null));
pg(array_merge($tk, array('action' => 'clear', 'preview_token' => $rAll['token'], 'confirm_all' => 'clear all staff', 'return_page' => '1')));
t('all-staff: a wrong confirmation phrase changes nothing', rowsOf('SELECT id, staff_id, comp_cl, comp_el, comp_od FROM staff_att_cl ORDER BY id') == $after);

/* ---- 9. Reset to Zero respects the filter scope ---- */
snapshot('staff_profile_tb', "id=$A");
q("UPDATE staff_att_cl SET comp_cl='5', comp_el='8', comp_od='5' WHERE staff_id=$A");
q("UPDATE staff_att_cl SET comp_cl='4', comp_el='4', comp_od='4' WHERE staff_id=$B");
$catB = (int)one("SELECT job_category FROM staff_profile_tb WHERE id=$B");
$vals = function ($pk) { return one("SELECT CONCAT_WS('/',comp_cl,comp_el,comp_od) FROM staff_att_cl WHERE staff_id=$pk AND del=1 ORDER BY id LIMIT 1"); };
$rz = function ($staff, $extra = array()) use ($tk) { return js(pg(array_merge($tk, array('action' => 'preview_reset', 'scope' => 'selected', 'staff' => $staff), $extra))); };
$r = $rz(array((string)$A), array('f_cat' => array((string)$catA)));
t('reset preview inside the filter works for the ticked employee only', ($r['ok'] ?? false) && $r['requested'] === 1 && $r['changing'] === 1 && !empty($r['token']), $r);
if ($catB !== $catA) {
    $r2 = $rz(array((string)$A, (string)$B), array('f_cat' => array((string)$catA)));
    t('reset preview: a ticked employee outside the page\'s category filter is refused, nothing prepared', ($r2['ok'] ?? true) === false && stripos($r2['error'] ?? '', 'outside the current filter') !== false && empty($r2['token']), $r2);
}
$r3 = $rz(array((string)$A), array('f_cat' => array((string)$catA), 'f_fs' => array((string)$B)));
t('reset preview: a ticked employee outside the page\'s staff filter is refused', ($r3['ok'] ?? true) === false, $r3);
$r3 = $rz(array((string)$A), array('f_cat' => array('abc')));
t('reset preview: an invalid filter is refused (never treated as "no filter")', ($r3['ok'] ?? true) === false, $r3);
$r3 = $rz(array(), array('f_cat' => array((string)$catA)));
t('reset preview: an empty selection is refused even with a filter (a filter is not a selection)', ($r3['ok'] ?? true) === false && stripos($r3['error'] ?? '', 'No employee selected') !== false, $r3);
$r3 = js(pg(array_merge($tk, array('action' => 'preview_reset', 'scope' => 'all', 'f_cat' => array((string)$catA)))));
t('reset: a filter never turns it into an all-staff operation (all scope refused)', ($r3['ok'] ?? true) === false && empty($r3['token']), $r3);
t('reset previews wrote nothing', $vals($A) === '5/8/5' && $vals($B) === '4/4/4');
pg(array_merge($tk, array('action' => 'reset', 'preview_token' => $r['token'], 'confirm_reset' => '1', 'return_page' => '1', 'f_cat' => array((string)$catA))));
t('reset inside the filter: only the previewed employee became 0/0/0; an employee outside the filter is untouched', $vals($A) === '0/0/0' && $vals($B) === '4/4/4', array($vals($A), $vals($B)));

// the employee leaves the filter AFTER the preview: skipped and reported, never widened
q("UPDATE staff_att_cl SET comp_cl='5', comp_el='8', comp_od='5' WHERE staff_id=$A");
$r = $rz(array((string)$A), array('f_cat' => array((string)$catA)));
$otherCat = (int)one("SELECT job_category FROM staff_profile_tb WHERE $ACT AND job_category<>$catA LIMIT 1");
q("UPDATE staff_profile_tb SET job_category=$otherCat WHERE id=$A");
$out = pg(array_merge($tk, array('action' => 'reset', 'preview_token' => $r['token'], 'confirm_reset' => '1', 'return_page' => '1', 'f_cat' => array((string)$catA))));
$out = pg();
q("UPDATE staff_profile_tb SET job_category=$catA WHERE id=$A");
t('filter changed after the preview: the employee who left the filter is skipped (values unchanged) and nobody else is touched', $vals($A) === '5/8/5' && $vals($B) === '4/4/4', array($vals($A), $vals($B)));
t('filter changed after the preview: the report says it was skipped as outside the filter', strpos($out, 'outside the filter since the preview') !== false && strpos($out, '<strong>1</strong> failed') !== false, substr(strip_tags($out), 0, 300));
$log = one("SELECT log_description FROM log_tb WHERE log_page LIKE 'staff_cl_el%' AND log_operation='Reset to zero' ORDER BY id DESC LIMIT 1");
t('filter changed after the preview: the audit row records the skip', strpos($log, 'outside the filter since the preview') !== false && strpos($log, 'reset=0') !== false, $log);

/* ---- 8. unauthorised access ---- */
$nobody = array('empusername_login' => 'nobody', 'empuserauth_login' => 'Staff', 'empuserid_login' => '999999', 'stclgusername_session_id' => 'clelf');
$un = pg(null, array('staff_list' => '1', 'cat' => array((string)$c1)), $nobody);
$un2 = pg(null, array('scope_ids' => '1', 'cat' => array((string)$c1)), $nobody);
$un3 = pg(null, array('cat' => array((string)$c1)), $nobody);
t('unauthorised: an administrator without the right gets no staff list, no id list and no page', strpos($un, '"staff"') === false && strpos($un2, '"ids"') === false && rows_on($un3) === array() && strpos($un3, 'cl_category') === false);
$anon = array('sid' => 'clelfanon' . bin2hex(random_bytes(4)), 'session' => array(), 'get' => array('staff_list' => '1', 'cat' => array((string)$c1)));
t('unauthorised: not signed in => no staff list', strpos(app_run('staff_cl_el.php', $anon), '"staff"') === false);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
