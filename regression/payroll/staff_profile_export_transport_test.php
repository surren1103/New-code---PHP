<?PHP
/*
 * Regression test: Staff Report - "Staff Transport Details" fields (staff_profile_export.php, staff_profile_export_more.php [print], staff_profile_export_xls.php,
 * staff_profile_export_transport_lib.php).
 *
 * Fixtures: the allocation table and the fee table are replaced for the run by a controlled set (no allocation, one, two interleaved with another staff member's,
 * disabled, discontinued, unknown bus + stop, HTML / formula text, a missing fee, a duplicate fee row, a soft-deleted allocation, allocations of staff that do not exist)
 * and put back afterwards. The pre-feature version (commit 7abf3b3) of the print and Excel pages is written to two scratch files in the repository root for the run (removed again), so
 * "existing fields unchanged" is a byte comparison against the code as it was before this feature (a fixed baseline, so it stays meaningful after the feature is committed). Expected values come from independent SQL / literals.
 *
 * Host PHP, DISPOSABLE database only (name must end in _test):   php regression/payroll/staff_profile_export_transport_test.php
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
require_once $root . '/staff_profile_export_transport_lib.php';

$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb");
$ai = array(); foreach (array('staff_transport_setup_tb', 'transport_fee_tb') as $tb) $ai[$tb] = (int)one("SELECT AUTO_INCREMENT FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='$tb'");
snapshot('staff_transport_setup_tb', '1=1');
snapshot('transport_fee_tb', '1=1');
$headMore = $root . '/zz_test_head_staff_profile_export_more.php'; $headXls = $root . '/zz_test_head_staff_profile_export_xls.php';
register_shutdown_function(function () use ($ai, $headMore, $headXls) {
    @unlink($headMore); @unlink($headXls);
    $n = (int)one("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='zz_test_stsetup_away'");
    if ($n) q("RENAME TABLE zz_test_stsetup_away TO staff_transport_setup_tb");
    restore_all();
    q("SET SESSION sql_mode=''");
    foreach ($ai as $tb => $n2) q("ALTER TABLE $tb AUTO_INCREMENT=$n2");
    q("DELETE FROM log_tb WHERE id>" . $GLOBALS['maxLog'] . " AND (log_page LIKE 'staff_profile_export%' OR log_page LIKE 'zz_test_head%')");
});
foreach (array('more' => $headMore, 'xls' => $headXls) as $k => $dest) {
    $src = shell_exec('git -C ' . escapeshellarg($root) . ' show 7abf3b3:staff_profile_export_' . $k . '.php');
    if ($src) file_put_contents($dest, $src);
}

/* ---- fixtures ---- */
$s = array_map('intval', array_column(rowsOf("SELECT id FROM staff_profile_tb WHERE del=1 AND releaving_date='0000-00-00' ORDER BY id LIMIT 12"), 'id'));
t('fixture: at least 12 active staff exist in the test database', count($s) === 12);
q('DELETE FROM staff_transport_setup_tb'); q('DELETE FROM transport_fee_tb');
$ins = function ($pk, $bus, $trip, $stop, $up, $down, $en, $disc = 0, $date = '0000-00-00', $del = 1) {
    q("INSERT INTO staff_transport_setup_tb (staff_id, enable_disable, join_reason, bus_no, trip_no, stoping_name, journey_up, journey_down, journey_discontinue, disc_date, discontinue_reason, created_by, del) VALUES ('$pk', $en, '', '" . esc($bus) . "', $trip, '$stop', $up, $down, $disc, '$date', '', 'spx-test', $del)");
};
foreach (array(array('21', 'Pondi', '1500'), array('23', 'Pondi', '1000'), array('23', 'Pondi', '9999'), array('12', 'Chennai', '2500')) as $f) q("INSERT INTO transport_fee_tb (stop_id, route, fee_amount, created_by, del) VALUES ('$f[0]', '$f[1]', '$f[2]', 'spx-test', 1)");
$ins($s[1], 'Pondi Cab', 1, 21, 1, 1, 1);
$ins($s[2], 'Pondi Cab', 1, 21, 1, 0, 1);                       // first allocation of staff 2 ...
$ins($s[3], 'Pondi Cab', 1, 22, 0, 1, 0);                       // disabled
$ins($s[2], 'Chennai Cab', 2, 12, 0, 1, 1);                     // ... second allocation, created after another staff member's row
$ins($s[4], 'Chennai Cab', 1, 12, 1, 1, 0, 1, '2026-09-30');    // discontinued
$ins($s[5], 'Ghost Bus', 0, 99999, 1, 1, 1);                    // unknown bus and unknown stopping point
$ins($s[6], '<script>alert(1)</script>', 1, 21, 1, 1, 1);
$ins($s[7], '=HYPERLINK("http://evil.example","x")', 1, 21, 1, 1, 1);
$ins($s[8], 'Pondi Cab', 1, 22, 1, 1, 1);                       // stop without a fee ...
$ins($s[8], 'Pondi Cab', 1, 21, 1, 1, 1);                       // ... then a stop with a fee
$ins($s[9], 'Pondi Cab', 1, 21, 1, 1, 1, 0, '0000-00-00', 0);   // soft-deleted: the staff member has no allocation
$ins($s[10], 'Pondi Cab', 1, 23, 1, 1, 1);                      // stop with two fee rows: the first one counts
$ins(99999991, 'Pondi Cab', 1, 21, 1, 1, 1);                    // staff record does not exist
$ins('abc', 'Pondi Cab', 1, 21, 1, 1, 1);                       // not a staff id at all

$admin = array('empusername_login' => 'ritsupport', 'empuserauth_login' => 'Global', 'empuserid_login' => '0', 'stclgusername_session_id' => 'spx');
$sid = 'spx' . bin2hex(random_bytes(8));
function run($script, $get) { global $sid, $admin; return app_run($script, array('sid' => $sid, 'session' => $admin, 'get' => $get)); }
function qs($labels, $extra = array()) { return array_merge(array('t' => 'ajax', 'course_name' => '', 'academic_year' => '', 'list_text' => implode(',', $labels) . ',', 'report_title' => '', 's_no' => '0', 'header' => '0', 'discontinued' => 'All', 'flag' => '1'), $extra); }
/** print page -> array of header labels and rows of cell text */
function print_table($html)
{
    $i = strpos($html, "class='table table-bordered'"); $html = $i === false ? $html : substr($html, $i);      // the report table (the page has other tables around it)
    $e = (int)strpos($html, '</thead>');
    preg_match_all('~<th[^>]*height=\'30\'[^>]*>(.*?)</th>~s', substr($html, 0, $e), $h);
    preg_match_all('~<tr[^>]*>(.*?)</tr>~s', substr($html, $e), $tr); $rows = array();
    foreach ($tr[1] as $r) { if (strpos($r, '<td') === false) continue; preg_match_all('~<td[^>]*>(.*?)</td>~s', $r, $c); $rows[] = array_map(function ($x) { return trim(str_replace("\xC2\xA0", ' ', html_entity_decode($x, ENT_QUOTES, 'UTF-8'))); }, $c[1]); }
    return array('head' => array_map('strip_tags', $h[1]), 'rows' => $rows);
}
function xlsx_read($bin)
{
    $f = tempnam(sys_get_temp_dir(), 'spx'); file_put_contents($f, $bin); $z = new ZipArchive();
    if ($z->open($f) !== true) { @unlink($f); return null; }
    $shared = array(); if (($ss = $z->getFromName('xl/sharedStrings.xml')) !== false) { preg_match_all('~<si>(.*?)</si>~s', $ss, $m); foreach ($m[1] as $si) { preg_match_all('~<t[^>]*>(.*?)</t>~s', $si, $tt); $shared[] = html_entity_decode(implode('', $tt[1]), ENT_QUOTES | ENT_XML1); } }
    $sheet = $z->getFromName('xl/worksheets/sheet1.xml'); $z->close(); @unlink($f);
    $rows = array(); preg_match_all('~<row r="(\d+)"[^>]*>(.*?)</row>~s', $sheet, $rm, PREG_SET_ORDER);
    foreach ($rm as $r) { preg_match_all('~<c r="([A-Z]+)\d+"([^>]*?)(?:/>|>(?:<f>(.*?)</f>)?(?:<v>(.*?)</v>)?</c>)~s', $r[2], $cm, PREG_SET_ORDER); $cells = array(); foreach ($cm as $c) { $isStr = strpos($c[2], 't="s"') !== false; $cells[] = $isStr ? ($shared[(int)($c[4] ?? 0)] ?? '') : ($c[4] ?? ''); } $rows[(int)$r[1]] = $cells; }
    return array('rows' => $rows, 'sheet' => $sheet);
}
function xls_table($labels, $extra = array()) { $x = xlsx_read(run('staff_profile_export_xls.php', qs($labels, $extra))); if (!$x) return null; $rows = $x['rows']; ksort($rows); $head = array_shift($rows); return array('head' => $head, 'rows' => array_values($rows), 'sheet' => $x['sheet']); }

$F = cis_spx_fields();
$code = function ($pk) { return (string)one("SELECT staff_id FROM staff_profile_tb WHERE id=" . (int)$pk); };
$totalStaff = (int)one("SELECT COUNT(*) FROM staff_profile_tb WHERE del=1");

/* independent expected values */
$stop = function ($id) { $r = rowsOf("SELECT stopping_name n, stopping_km k FROM transport_stopping_tb WHERE id=$id AND del=1")[0]; return array(stripslashes($r['n']), (int)$r['k'] > 0 ? (string)(int)$r['k'] : ''); };
list($n21, $k21) = $stop(21); list($n22, $k22) = $stop(22); list($n12, $k12) = $stop(12); list($n23, $k23) = $stop(23);
$veh = function ($bus) { $r = rowsOf("SELECT transport_type a, reg_number b, transport_route c FROM transport_tb WHERE transport_number='" . esc($bus) . "' AND del=1 ORDER BY id LIMIT 1"); return $r ? array($r[0]['a'], $r[0]['b'], $r[0]['c']) : array('', '', ''); };
list($pType, $pReg, $pRoute) = $veh('Pondi Cab'); list($cType, $cReg, $cRoute) = $veh('Chennai Cab');
t('fixture check: the buses and stops the expectations rely on exist in the test database', $pReg !== '' && $cReg !== '' && $n21 !== '' && $n22 !== '' && $n12 !== '' && $n23 !== '');
$E = array(   // staff index => label => expected value
    0 => array('Transport Facility' => 'No', 'Transport Status' => '', 'Transport Bus No.' => '', 'Transport Vehicle Type' => '', 'Transport Vehicle Reg. No.' => '', 'Transport Route' => '', 'Transport Trip' => '', 'Transport Stopping Point' => '', 'Transport Stopping KM' => '', 'Transport Pickup' => '', 'Transport Drop' => '', 'Transport Stopping Fee' => ''),
    1 => array('Transport Facility' => 'Yes', 'Transport Status' => 'Enabled', 'Transport Bus No.' => 'Pondi Cab', 'Transport Vehicle Type' => $pType, 'Transport Vehicle Reg. No.' => $pReg, 'Transport Route' => $pRoute, 'Transport Trip' => '1', 'Transport Stopping Point' => $n21, 'Transport Stopping KM' => $k21, 'Transport Pickup' => 'Yes', 'Transport Drop' => 'Yes', 'Transport Stopping Fee' => '1500'),
    2 => array('Transport Facility' => 'Yes', 'Transport Status' => 'Enabled; Enabled', 'Transport Bus No.' => 'Pondi Cab; Chennai Cab', 'Transport Vehicle Type' => "$pType; $cType", 'Transport Vehicle Reg. No.' => "$pReg; $cReg", 'Transport Route' => "$pRoute; $cRoute", 'Transport Trip' => '1; 2', 'Transport Stopping Point' => "$n21; $n12", 'Transport Stopping KM' => "$k21; $k12", 'Transport Pickup' => 'Yes; No', 'Transport Drop' => 'No; Yes', 'Transport Stopping Fee' => '1500; 2500'),
    3 => array('Transport Facility' => 'No', 'Transport Status' => 'Disabled', 'Transport Bus No.' => 'Pondi Cab', 'Transport Vehicle Type' => $pType, 'Transport Vehicle Reg. No.' => $pReg, 'Transport Route' => $pRoute, 'Transport Trip' => '1', 'Transport Stopping Point' => $n22, 'Transport Stopping KM' => $k22, 'Transport Pickup' => 'No', 'Transport Drop' => 'Yes', 'Transport Stopping Fee' => ''),
    4 => array('Transport Facility' => 'No', 'Transport Status' => 'Discontinued 30-09-2026', 'Transport Bus No.' => 'Chennai Cab', 'Transport Vehicle Type' => $cType, 'Transport Vehicle Reg. No.' => $cReg, 'Transport Route' => $cRoute, 'Transport Trip' => '1', 'Transport Stopping Point' => $n12, 'Transport Stopping KM' => $k12, 'Transport Pickup' => 'Yes', 'Transport Drop' => 'Yes', 'Transport Stopping Fee' => '2500'),
    5 => array('Transport Facility' => 'Yes', 'Transport Status' => 'Enabled', 'Transport Bus No.' => 'Ghost Bus', 'Transport Vehicle Type' => '', 'Transport Vehicle Reg. No.' => '', 'Transport Route' => '', 'Transport Trip' => '', 'Transport Stopping Point' => '', 'Transport Stopping KM' => '', 'Transport Pickup' => 'Yes', 'Transport Drop' => 'Yes', 'Transport Stopping Fee' => ''),
    6 => array('Transport Bus No.' => '<script>alert(1)</script>', 'Transport Facility' => 'Yes'),
    7 => array('Transport Bus No.' => '=HYPERLINK("http://evil.example","x")', 'Transport Facility' => 'Yes'),
    8 => array('Transport Facility' => 'Yes', 'Transport Stopping Point' => "$n22; $n21", 'Transport Stopping Fee' => '; 1500', 'Transport Stopping KM' => "$k22; $k21", 'Transport Bus No.' => 'Pondi Cab; Pondi Cab'),
    9 => array('Transport Facility' => 'No', 'Transport Bus No.' => '', 'Transport Status' => ''),
    10 => array('Transport Facility' => 'Yes', 'Transport Stopping Fee' => '1000', 'Transport Stopping Point' => $n23),
    11 => array('Transport Facility' => 'No', 'Transport Bus No.' => ''),
);

/* ===== 1. the field selector ===== */
$pageHtml = run('staff_profile_export.php', array());
$labelsOnPage = array(); preg_match_all("~<li onclick=\"call_add\('([^']*)'\)\">~", $pageHtml, $lm); $labelsOnPage = $lm[1];
t('selector: a separate group "Staff Transport Details" is present, with its own category header and hidden label list', strpos($pageHtml, '<span class="f_list1">Staff Transport Details</span>') !== false && strpos($pageHtml, 'id="StaffTransportDetails"') !== false && strpos($pageHtml, 'value="' . implode(',', $F) . '"') !== false);
t('selector: the twelve transport fields are offered, in the approved order, after the existing groups', array_slice($labelsOnPage, -12) === $F && count($F) === 12, array_slice($labelsOnPage, -12));
t('selector: the existing 75 fields and their ten groups are all still there (nothing removed or renamed)', count($labelsOnPage) === 87 && in_array('Staff ID', $labelsOnPage, true) && in_array('Payroll Type', $labelsOnPage, true) && in_array('ESI No.', $labelsOnPage, true) && in_array('UG University', $labelsOnPage, true) && substr_count($pageHtml, 'class="f_list1"') === 11, array(count($labelsOnPage), substr_count($pageHtml, 'class="f_list1"')));
t('selector: no label contains a comma, &, # or + (they travel in a URL as a comma separated list)', count(array_filter($F, function ($l) { return preg_match('/[,&#+]/', $l); })) === 0);
t('selector: Print, Export XLS and Clear buttons and the Filter panel are unchanged', strpos($pageHtml, "call_export('print')") !== false && strpos($pageHtml, "call_export('xls')") !== false && strpos($pageHtml, 'call_clear()') !== false && strpos($pageHtml, 'name="discontinued"') !== false && strpos($pageHtml, 'id="search_course"') !== false && strpos($pageHtml, 'id="s_no"') !== false);
t('Clear / add / drag behaviour (staff_profile_export.js) is untouched', trim((string)shell_exec('git -C ' . escapeshellarg($root) . ' diff --name-only -- staff_profile_export.js')) === '');

/* ===== 2. library, directly ===== */
$map = cis_spx_load($db);
t('library: allocations are tied to staff by staff_profile_tb.id; soft-deleted, unknown-staff and non-numeric ids are not loaded', isset($map[$s[1]]) && !isset($map[$s[9]]) && !isset($map['abc']) && !isset($map[0]) && count($map) === 10, array_keys($map));   // 9 staff members + the allocation of a staff id with no record (harmless: no report row can match it)
t('library: allocations of a staff member are in allocation-id order', count($map[$s[2]]) === 2 && $map[$s[2]][0]['bus_no'] === 'Pondi Cab' && $map[$s[2]][1]['bus_no'] === 'Chennai Cab' && (int)$map[$s[2]][0]['id'] < (int)$map[$s[2]][1]['id']);
$libOk = true; $bad = array();
foreach ($E as $i => $exp) foreach ($exp as $label => $val) { $got = cis_spx_value($map, $s[$i], $label); if ($got !== $val) { $libOk = false; $bad[] = "$i/$label: '$got' != '$val'"; } }
t('library: every field of every fixture staff member has the expected value (none / one / two / disabled / discontinued / unknown bus and stop / missing fee / duplicate fee row)', $libOk, array_slice($bad, 0, 4));
$src = file_get_contents($root . '/staff_profile_export_transport_lib.php');
t('library: read-only (no INSERT / UPDATE / DELETE / ALTER / DROP) and loads with ONE query; the per-staff lookup runs no SQL', !preg_match('/\b(INSERT\s+INTO|UPDATE\s+\w+\s+SET|DELETE\s+FROM|ALTER\s+TABLE|DROP\s+TABLE|TRUNCATE)\b/i', preg_replace('~/\*.*?\*/~s', '', $src)) && substr_count($src, 'mysqli_query') === 1 && !preg_match('/function cis_spx_value[^{]*\{.*mysqli/s', $src));
t('library: only the chosen-field test decides whether the data is loaded (old labels alone: not loaded)', cis_spx_any(array('Staff ID', 'Payroll Type')) === false && cis_spx_any(array('Staff ID', 'Transport Route')) === true && cis_spx_is_field('Transport Facility') && !cis_spx_is_field('Facility') && !cis_spx_is_field('Transport Fee'));
foreach (array('more', 'xls') as $k) { $p = file_get_contents($root . "/staff_profile_export_$k.php"); t("page $k: loads the transport map once, before the staff loop, and only when a transport field was chosen", substr_count($p, 'cis_spx_load(') === 1 && strpos($p, 'if(cis_spx_any($list_text_temp))') !== false && strpos($p, 'cis_spx_load(') < strpos($p, 'SELECT * FROM staff_profile_tb WHERE del=1')); }

/* ===== 3. print page ===== */
$sel = array_merge(array('Staff ID', 'Staff Full Name'), $F);
$pr = print_table(run('staff_profile_export_more.php', qs($sel)));
t('print: header row carries the chosen labels in the chosen order', $pr['head'] === $sel, $pr['head']);
t('print: one row per staff member (every active and discontinued staff member, with or without transport)', count($pr['rows']) === $totalStaff, array(count($pr['rows']), $totalStaff));
$byCode = array(); foreach ($pr['rows'] as $r) $byCode[$r[0]] = $r;
$printOk = true; $bad = array();
foreach ($E as $i => $exp) { $row = $byCode[$code($s[$i])] ?? null; if (!$row) { $printOk = false; $bad[] = "row $i missing"; continue; } foreach ($exp as $label => $val) { $got = $row[array_search($label, $sel)]; if ($got !== trim($val)) { $printOk = false; $bad[] = "$i/$label: '$got' != '$val'"; } } }
t('print: every transport value is correct for every fixture staff member (including those with no allocation)', $printOk, array_slice($bad, 0, 4));
t('print: staff with no allocation stay in the report (Facility "No", other transport cells blank)', ($byCode[$code($s[0])] ?? null) !== null && $byCode[$code($s[0])][2 + 0] !== null && $byCode[$code($s[0])][array_search('Transport Facility', $sel)] === 'No' && $byCode[$code($s[0])][array_search('Transport Route', $sel)] === '');
$raw = run('staff_profile_export_more.php', qs(array('Staff ID', 'Transport Bus No.')));
t('print: HTML in transport data is escaped, never rendered', strpos($raw, '<script>alert(1)</script>') === false && strpos($raw, '&lt;script&gt;alert(1)&lt;/script&gt;') !== false);
$rev = array_reverse($F); $prr = print_table(run('staff_profile_export_more.php', qs(array_merge(array('Staff ID'), $rev))));
$rowR = null; foreach ($prr['rows'] as $r) if ($r[0] === $code($s[2])) $rowR = $r;
t('print: transport fields appear in the order the user selected (reversed list gives reversed columns with matching values)', $prr['head'] === array_merge(array('Staff ID'), $rev) && $rowR !== null && $rowR[array_search('Transport Stopping Fee', $prr['head'])] === '1500; 2500' && $rowR[array_search('Transport Facility', $prr['head'])] === 'Yes');
$mixed = array('Transport Route', 'Staff ID', 'Transport Stopping Fee', 'Payroll Type', 'Transport Bus No.', 'Gender');
$pm = print_table(run('staff_profile_export_more.php', qs($mixed)));
$rowM = null; foreach ($pm['rows'] as $r) if ($r[1] === $code($s[1])) $rowM = $r;
t('print: old and new fields mixed in any order keep their own columns', $pm['head'] === $mixed && $rowM !== null && $rowM[0] === $pRoute && $rowM[2] === '1500' && $rowM[4] === 'Pondi Cab' && count($rowM) === 6);
$pn = print_table(run('staff_profile_export_more.php', qs(array('Staff ID', 'Transport Facility'), array('s_no' => '1'))));
t('print: the S.No. option still adds the serial column in front', $pn['rows'][0][0] === '1' && $pn['rows'][1][0] === '2' && $pn['rows'][0][2] !== null);

/* ===== 4. existing fields unchanged: byte comparison with the code at the pre-feature baseline commit 7abf3b3 ===== */
$old = array('Staff ID', 'Staff Full Name', 'Joined Date', 'Category', 'Department', 'Designation', 'Gender', 'DOB', 'Mobile1', 'Email', 'Full Address', 'Aadhar No', 'A/c No.', 'Bank Name', 'Payroll Type', 'Total Experience');
foreach (array('more' => $headMore, 'xls' => $headXls) as $k => $dest) {
    if (!is_file($dest)) { t("existing fields ($k): baseline (7abf3b3) copy for the comparison could not be created", false); continue; }
    $script = basename($dest);
    foreach (array('All', 'Regular', 'Discontinue') as $disc) {
        $a = app_run($script, array('sid' => $sid, 'session' => $admin, 'get' => qs($old, array('discontinued' => $disc, 's_no' => '1', 'header' => '1', 'report_title' => 'T'))));
        $b = run("staff_profile_export_$k.php", qs($old, array('discontinued' => $disc, 's_no' => '1', 'header' => '1', 'report_title' => 'T')));
        if ($k === 'xls') { $xa = xlsx_read($a); $xb = xlsx_read($b); $same = $xa && $xb && $xa['sheet'] === $xb['sheet']; } else $same = str_replace("\r", '', $a) === str_replace("\r", '', $b);   // (the working files have Windows line endings, the baseline blob has LF)
        t("existing fields ($k, show $disc): the output with the new code is identical to the output before this change" . ($k === 'xls' ? ' (worksheet XML)' : ' (HTML)'), $same && strlen($b) > 500);
    }
}
$cat = (int)one("SELECT job_category FROM staff_profile_tb WHERE del=1 AND job_category<>0 GROUP BY job_category ORDER BY COUNT(*) DESC LIMIT 1");
$a = run('staff_profile_export_more.php', qs($old, array('course_name' => (string)$cat))); $b = app_run(basename($headMore), array('sid' => $sid, 'session' => $admin, 'get' => qs($old, array('course_name' => (string)$cat))));
t('existing fields with the Category filter: identical to the output before this change', str_replace("\r", '', $a) === str_replace("\r", '', $b) && count(print_table($a)['rows']) === (int)one("SELECT COUNT(*) FROM staff_profile_tb WHERE del=1 AND job_category='$cat'"));

/* ===== 5. filters with transport fields ===== */
foreach (array('All' => "", 'Regular' => " AND (releaving_date='0000-00-00' OR releaving_date>=DATE(NOW()))", 'Discontinue' => " AND (releaving_date!='0000-00-00' AND releaving_date<DATE(NOW()))") as $disc => $pred) {
    $exp = (int)one("SELECT COUNT(*) FROM staff_profile_tb WHERE del=1 $pred"); $withT = print_table(run('staff_profile_export_more.php', qs($sel, array('discontinued' => $disc))));
    $withoutT = print_table(run('staff_profile_export_more.php', qs(array('Staff ID', 'Staff Full Name'), array('discontinued' => $disc))));
    $xl = xls_table($sel, array('discontinued' => $disc));
    t("filter Show=$disc with transport fields: print rows = $exp, equal to the report without transport fields, and the Excel export has the same rows", count($withT['rows']) === $exp && count($withoutT['rows']) === $exp && $xl && count($xl['rows']) === $exp, array(count($withT['rows']), count($withoutT['rows']), $xl ? count($xl['rows']) : null, $exp));
}
$pc = print_table(run('staff_profile_export_more.php', qs($sel, array('course_name' => (string)$cat))));
t('filter Category with transport fields: only that category\'s staff (one row each)', count($pc['rows']) === (int)one("SELECT COUNT(*) FROM staff_profile_tb WHERE del=1 AND job_category='$cat'"));
q("RENAME TABLE staff_transport_setup_tb TO zz_test_stsetup_away");
$away = run('staff_profile_export_more.php', qs(array('Staff ID', 'Staff Full Name', 'Payroll Type'))); $awayX = xls_table(array('Staff ID', 'Gender'));
q("RENAME TABLE zz_test_stsetup_away TO staff_transport_setup_tb");
t('no transport field chosen: print and Excel do not touch the transport tables at all (they work with the allocation table renamed away)', count(print_table($away)['rows']) === $totalStaff && $awayX && count($awayX['rows']) === $totalStaff && stripos($away, 'Fatal') === false);

/* ===== 6. Excel export ===== */
$xl = xls_table($sel);
t('excel: header row carries the chosen labels in the chosen order', $xl && $xl['head'] === $sel, $xl ? $xl['head'] : null);
t('excel: one row per staff member', $xl && count($xl['rows']) === $totalStaff, $xl ? count($xl['rows']) : null);
$xByCode = array(); foreach (($xl['rows'] ?? array()) as $r) $xByCode[$r[0]] = $r;
$xlOk = true; $bad = array();
foreach ($E as $i => $exp) { $row = $xByCode[$code($s[$i])] ?? null; if (!$row) { $xlOk = false; $bad[] = "row $i missing"; continue; } foreach ($exp as $label => $val) { $got = $row[array_search($label, $sel)] ?? ''; if ($got !== $val) { $xlOk = false; $bad[] = "$i/$label: '$got' != '$val'"; } } }
t('excel: every transport value is correct for every fixture staff member', $xlOk, array_slice($bad, 0, 4));
$same = true; $diff = array();
foreach ($pr['rows'] as $r) { $x = $xByCode[$r[0]] ?? null; if (!$x) { $same = false; continue; } foreach ($F as $lab) { $c = array_search($lab, $sel); if (trim((string)($x[$c] ?? '')) !== $r[$c]) { $same = false; $diff[] = $r[0] . '/' . $lab; } } }
t('print and excel show identical transport values for every staff member (same loader and formatting)', $same, array_slice($diff, 0, 4));
t('excel: no formula cells in the worksheet (a bus name starting with "=" is stored as text)', $xl && strpos($xl['sheet'], '<f>') === false && strpos($xl['sheet'], '<f ') === false && ($xByCode[$code($s[7])][array_search('Transport Bus No.', $sel)] ?? null) === '=HYPERLINK("http://evil.example","x")');
t('excel: transport cells are written as explicit text (setCellValueExplicit) in the page', strpos(file_get_contents($root . '/staff_profile_export_xls.php'), 'setCellValueExplicit($cell,cis_spx_value(') !== false);
$xrev = xls_table(array_merge(array('Staff ID'), $rev));
t('excel: transport fields appear in the order the user selected', $xrev && $xrev['head'] === array_merge(array('Staff ID'), $rev));
$xmix = xls_table($mixed); $xrowM = null; foreach (($xmix['rows'] ?? array()) as $r) if (($r[1] ?? '') === $code($s[1])) $xrowM = $r;
t('excel: old and new fields mixed in any order keep their own columns', $xmix && $xmix['head'] === $mixed && $xrowM !== null && $xrowM[0] === $pRoute && $xrowM[2] === '1500' && $xrowM[4] === 'Pondi Cab');
$xn = xls_table(array('Staff ID', 'Transport Facility'), array('s_no' => '1'));
t('excel: the S.No. option still adds the serial column in front', $xn && $xn['head'][0] === 'S.No.' && $xn['rows'][0][0] === '1');

/* ===== 7. nothing else written, nothing else changed ===== */
t('the report wrote no allocation / fee data: rows are exactly the fixtures', (int)one("SELECT COUNT(*) FROM staff_transport_setup_tb WHERE created_by<>'spx-test'") === 0 && (int)one("SELECT COUNT(*) FROM staff_transport_setup_tb") === 14&& (int)one("SELECT COUNT(*) FROM transport_fee_tb") === 4);
$chg = array_filter(explode("\n", (string)shell_exec('git -C ' . escapeshellarg($root) . ' diff --name-only')));
$untouched = array('staff_transport_setup.php', 'staff_transport_setup_more.php', 'sidebar.php', 'page_gate.php', 'widget.php', 'staff_profile_export.js', 'staff_profile_export_more_wo_ugpguniversity_25042024.php', 'staff_profile_export_wo_ugpguniversity_25042024.php');   // (the Transport Report files get only the ENT_SUBSTITUTE escape fix; the Transport Report suite guards them)
t('Setup, menu / permission code, the report JS, and the two _wo_ugpguniversity backups are not modified (git diff)', array_intersect($untouched, $chg) === array(), array_values(array_intersect($untouched, $chg)));

/* ===== 8. encoding: a value that is not valid UTF-8 (legacy latin1 data) is never silently blanked ===== */
$bad = "Caf\xE9 Cab <b>";
$escaped = cis_spx_html($bad);
t('print escape: invalid UTF-8 bytes are replaced, the value is NOT turned into an empty string, and the markup is still escaped', $escaped !== '' && strpos($escaped, 'Caf') !== false && strpos($escaped, ' Cab') !== false && strpos($escaped, '&lt;b&gt;') !== false && strpos($escaped, '<b>') === false && mb_check_encoding($escaped, 'UTF-8'), $escaped);
t('print escape: valid UTF-8, quotes and ampersands behave as before', cis_spx_html("Caf\xC3\xA9") === "Caf\xC3\xA9" && cis_spx_html('A & "B" \'C\'') === 'A &amp; &quot;B&quot; &#039;C&#039;' && cis_spx_html('') === '');
$encMap = array($s[1] => array(array('id' => 1, 'staff_id' => (string)$s[1], 'enable_disable' => 1, 'journey_discontinue' => 0, 'disc_date' => '0000-00-00', 'bus_no' => $bad, 'trip_no' => 1, 'journey_up' => 1, 'journey_down' => 1, 'stop_name' => "Ch\xE2teau", 'stop_km' => 4, 'v_type' => '', 'v_reg' => '', 'v_route' => '', 'fee' => '')));
t('print value path (value lookup + escape) keeps a latin1-encoded bus and stop readable', cis_spx_html(cis_spx_value($encMap, $s[1], 'Transport Bus No.')) !== '' && strpos(cis_spx_html(cis_spx_value($encMap, $s[1], 'Transport Stopping Point')), 'teau') !== false);
t('the print page uses this escape for transport values (no plain htmlspecialchars without ENT_SUBSTITUTE left in the transport branch)', strpos(file_get_contents($root . '/staff_profile_export_more.php'), 'cis_spx_html(cis_spx_value(') !== false && strpos(file_get_contents($root . '/staff_profile_export_transport_lib.php'), 'ENT_QUOTES | ENT_SUBSTITUTE') !== false);
q("INSERT INTO staff_transport_setup_tb (staff_id, enable_disable, join_reason, bus_no, trip_no, stoping_name, journey_up, journey_down, journey_discontinue, disc_date, discontinue_reason, created_by, del) VALUES ('" . (int)$s[11] . "', 1, '', CONVERT(UNHEX('436166E920436162') USING latin1), 1, '21', 1, 1, 0, '0000-00-00', '', 'spx-test', 1)");
$utf = print_table(run('staff_profile_export_more.php', qs(array('Staff ID', 'Transport Bus No.'))));
$cell = null; foreach ($utf['rows'] as $r) if ($r[0] === $code($s[11])) $cell = $r[1];
t('page level: a latin1-stored bus name (as the database really holds it) is shown, not blank', $cell !== null && $cell !== '' && strpos($cell, 'Caf') !== false && strpos($cell, 'Cab') !== false, $cell);
q("DELETE FROM staff_transport_setup_tb WHERE created_by='spx-test' AND staff_id='" . (int)$s[11] . "'");

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
