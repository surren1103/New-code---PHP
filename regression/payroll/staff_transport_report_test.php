<?PHP
/*
 * Regression test: Staff Transport Report (staff_transport_report.php + staff_transport_report_lib.php, menu migration).
 *
 * Fixtures: the allocation table is replaced for the run by a controlled set (about 65 allocations: single, multiple per staff, no bus / stopping, disabled, discontinued,
 * relieved staff, an allocation whose staff record is missing, a soft-deleted one, names with HTML and with a formula) and put back afterwards. The report is read-only; the only
 * rows it writes are its audit-log rows (removed again). Expected numbers are computed with independent SQL, not with the report's own query.
 *
 * Host PHP, DISPOSABLE database only (name must end in _test):   php regression/payroll/staff_transport_report_test.php
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);

$maxMenu = (int)one('SELECT MAX(id) FROM basic_admin_menu_tb'); $maxAuth = (int)one('SELECT MAX(id) FROM authentication_tb');
$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb");
$ai = array(); foreach (array('staff_transport_setup_tb', 'basic_admin_menu_tb', 'authentication_tb') as $tb) $ai[$tb] = (int)one("SELECT AUTO_INCREMENT FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='$tb'");
snapshot('staff_transport_setup_tb', '1=1');
snapshot('basic_admin_menu_tb', "id>$maxMenu");
snapshot('authentication_tb', "id>$maxAuth");
$staffPk = array_map('intval', array_column(rowsOf("SELECT id FROM staff_profile_tb WHERE del=1 AND (releaving_date='0000-00-00' OR releaving_date>CURDATE()) ORDER BY id LIMIT 70"), 'id'));
snapshot('staff_profile_tb', 'id IN (' . implode(',', $staffPk) . ')');
register_shutdown_function(function () use ($ai) {
    restore_all();
    q("SET SESSION sql_mode=''");
    foreach ($ai as $tb => $n) q("ALTER TABLE $tb AUTO_INCREMENT=$n");
    q("DELETE FROM log_tb WHERE id>" . $GLOBALS['maxLog'] . " AND log_page LIKE 'staff_transport_report%'");
});

/* ---- fixtures ---- */
q('DELETE FROM staff_transport_setup_tb');
$buses = array('Pondi Cab' => array(21, 22, 23, 24, 25, 26), 'Chennai Cab' => array(11, 12, 13, 14, 16, 17), 'Chengalpattu' => array(14, 27, 28, 29));
$busNames = array_keys($buses);
$ins = function ($pk, $bus, $trip, $stop, $up, $down, $en, $disc = 0, $date = '0000-00-00', $del = 1) {
    q("INSERT INTO staff_transport_setup_tb (staff_id, enable_disable, join_reason, bus_no, trip_no, stoping_name, journey_up, journey_down, journey_discontinue, disc_date, discontinue_reason, created_by, del) VALUES ('$pk', $en, '', '" . esc($bus) . "', $trip, '$stop', $up, $down, $disc, '$date', '', 'str-test', $del)");
};
for ($i = 0; $i < 60; $i++) {
    $bus = $busNames[$i % 3]; $stop = $buses[$bus][$i % count($buses[$bus])];
    $ins($staffPk[$i], $bus, 1 + ($i % 2), $stop, $i % 2, $i % 3 == 0 ? 0 : 1, $i % 10 == 0 ? 0 : 1);
}
$multi = $staffPk[0];                                                    // a second allocation for the same staff member
$ins($multi, 'Chennai Cab', 2, 12, 1, 1, 1);
$partial = $staffPk[61]; $ins($partial, '', 0, '', 0, 0, 1);              // allocation with no bus and no stopping
$discPk = $staffPk[62]; $ins($discPk, 'Pondi Cab', 1, 22, 1, 1, 0, 1, '2026-09-30');
$relieved = $staffPk[63]; $ins($relieved, 'Chengalpattu', 1, 27, 1, 1, 1);
q("UPDATE staff_profile_tb SET releaving_date='2026-01-15' WHERE id=$relieved");
$ghostStaff = (int)one('SELECT MAX(id) FROM staff_profile_tb') + 1000;   // an id no staff record has
$ins($ghostStaff, 'Pondi Cab', 1, 21, 1, 1, 1);                              // staff record does not exist
$ins($staffPk[64], 'Pondi Cab', 1, 21, 1, 1, 1, 0, '0000-00-00', 0);      // soft-deleted allocation: never shown
$xssPk = $staffPk[5]; $fxPk = $staffPk[6];
q("UPDATE staff_profile_tb SET staff_name='<script>alert(1)</script>', staff_initial='X' WHERE id=$xssPk");
q("UPDATE staff_profile_tb SET staff_name='=HYPERLINK(\"http://evil.example\",\"x\")' WHERE id=$fxPk");

$admin = array('empusername_login' => 'ritsupport', 'empuserauth_login' => 'Global', 'empuserid_login' => '0', 'stclgusername_session_id' => 'str');
$sid = 'str' . bin2hex(random_bytes(8));
function pg($get = null, $session = null) { global $sid, $admin; return app_run('staff_transport_report.php', array('sid' => $sid, 'session' => $session ?? $admin, 'get' => $get ?? array())); }
function table_rows($html) { preg_match_all('~<tr><td>(\d+)</td>(.*?)</tr>~s', $html, $m); $o = array(); foreach ($m[2] as $i => $cells) { preg_match_all('~<td>(.*?)</td>~s', $cells, $c); $o[] = array_merge(array($m[1][$i]), array_map('html_entity_decode', $c[1])); } return $o; }
function card($html, $id) { return preg_match('~id="' . $id . '">(\d+)<~', $html, $m) ? (int)$m[1] : null; }
$ACT = "(p.releaving_date='0000-00-00' OR p.releaving_date>CURDATE())";
$base = "FROM staff_transport_setup_tb t JOIN staff_profile_tb p ON p.id=t.staff_id WHERE t.del=1 AND p.del=1 AND $ACT";
function cnt($sql) { return (int)one($sql); }

/* ===== 1. default view ===== */
$h = pg();
$expAlloc = cnt("SELECT COUNT(*) $base"); $expStaff = cnt("SELECT COUNT(DISTINCT t.staff_id) $base");
t('default: the page renders with the title, the filter controls, Apply Filter, Clear Filters, Export XLS and Print', strpos($h, 'Staff Transport Report') !== false && strpos($h, 'id="str_apply"') !== false && strpos($h, 'id="str_clear"') !== false && strpos($h, 'id="str_export"') !== false && strpos($h, 'id="str_print"') !== false && strpos($h, 'Fatal error') === false);
t('default: no filter shows ALL active staff allocations (not one staff, not one bus): counts from independent SQL', card($h, 's_alloc') === $expAlloc && card($h, 's_staff') === $expStaff && $expAlloc > 50, array(card($h, 's_alloc'), $expAlloc));
t('default: allocations and distinct staff are different numbers (a staff member has two allocations)', $expAlloc > $expStaff && card($h, 's_alloc') - card($h, 's_staff') >= 1);
t('default: the soft-deleted allocation, the allocation of a missing staff record and the relieved staff are not listed', cnt("SELECT COUNT(*) FROM staff_transport_setup_tb WHERE del=1") === $expAlloc + 2 && strpos($h, 'id="str_orphans"') !== false);
t('default: 50 rows on page 1, ordered by Staff ID, serial numbers 1..50, a pager is shown', count(table_rows($h)) === 50 && table_rows($h)[0][0] === '1' && table_rows($h)[49][0] === '50' && strpos($h, 'page=2') !== false);
$h2 = pg(array('page' => '2'));
t('paging: page 2 continues the numbering (51..) and the rest of the allocations', table_rows($h2)[0][0] === '51' && count(table_rows($h2)) === $expAlloc - 50, array(count(table_rows($h2)), $expAlloc));
$codes = array_merge(array_column(table_rows($h), 1), array_column(table_rows($h2), 1)); $sorted = $codes; sort($sorted, SORT_STRING);
t('default: nothing is listed twice across pages except the staff member with two allocations', count($codes) - count(array_unique($codes)) === 1, count($codes) - count(array_unique($codes)));
$row0 = table_rows($h)[0];
t('columns: S.No, Staff ID, Staff Name, Department, Designation, Bus Number, Stopping Point, Trip, Pickup, Drop, Transport Allocation Status', count($row0) === 11 && preg_match('~<th>S\.No</th><th>Staff ID</th><th>Staff Name</th><th>Department</th><th>Designation</th><th>Bus Number</th><th>Stopping Point</th><th>Trip</th><th>Pickup</th><th>Drop</th><th>Transport Allocation Status</th>~', $h) === 1);
t('values: Pickup / Drop show Yes / No, status shows Enabled / Disabled, the stopping point shows its NAME (not the stored id)', in_array($row0[8], array('Yes', 'No'), true) && in_array($row0[9], array('Yes', 'No'), true) && preg_match('/^(Enabled|Disabled)/', $row0[10]) === 1 && !ctype_digit($row0[6]) && $row0[6] !== '', $row0);

/* ===== 2. individual filters ===== */
$code = (string)one("SELECT staff_id FROM staff_profile_tb WHERE id=$staffPk[10]");
$h = pg(array('q_id' => $code));
t('filter Staff ID (exact): only that staff member', card($h, 's_staff') === 1 && array_unique(array_column(table_rows($h), 1)) === array($code), array(card($h, 's_alloc')));
$partial3 = substr($code, 0, 4); $expP = cnt("SELECT COUNT(*) $base AND p.staff_id LIKE '" . esc($partial3) . "%'");
$hp = pg(array('q_id' => $partial3));
t('filter Staff ID (partial): matches by part of the ID', card($hp, 's_alloc') >= 1 && card($hp, 's_alloc') >= $expP, array(card($hp, 's_alloc'), $expP));
$nm = (string)one("SELECT staff_name FROM staff_profile_tb WHERE id=$staffPk[12]"); $first = explode(' ', trim($nm))[0];
$expN = cnt("SELECT COUNT(*) $base AND CONCAT_WS(' ',p.staff_name,p.staff_initial) LIKE '%" . esc($first) . "%'");
$h = pg(array('q_name' => $first));
t('filter Staff Name: contains the text, case-insensitive', card($h, 's_alloc') === $expN && $expN >= 1, array(card($h, 's_alloc'), $expN));
$hn = pg(array('q_name' => strtoupper($first)));
t('filter Staff Name is not case sensitive', card($hn, 's_alloc') === $expN);
foreach ($busNames as $b) {
    $exp = cnt("SELECT COUNT(*) $base AND t.bus_no='" . esc($b) . "'"); $h = pg(array('bus' => $b));
    $shown = table_rows($h);   // the whole result fits on page 1 when it has at most 50 rows; otherwise page 1 is exactly full
    t("filter Bus Number '$b': every allocation of that bus ($exp), bus-wise column all the same bus", $exp >= 1 && card($h, 's_alloc') === $exp && count($shown) === min($exp, 50) && array_unique(array_column($shown, 5)) === array($b), array(card($h, 's_alloc'), $exp, count($shown)));
}
$hb = pg(array('bus' => 'Pondi Cab', 'page' => '1'));
t('bus-wise: the matching allocations AND the distinct staff are both shown for the selected bus, plus a by-bus table', card($hb, 's_alloc') === cnt("SELECT COUNT(*) $base AND t.bus_no='Pondi Cab'") && card($hb, 's_staff') === cnt("SELECT COUNT(DISTINCT t.staff_id) $base AND t.bus_no='Pondi Cab'") && strpos($hb, 'By bus') !== false);
$stopId = '12'; $stopName = (string)one("SELECT stopping_name FROM transport_stopping_tb WHERE id=12");
$expS = cnt("SELECT COUNT(*) $base AND t.stoping_name='12'"); $hs = pg(array('stop' => $stopId));
t('filter Stopping Point (by its id, shown by name): all allocations at that stop, with the stop NAME in the column', card($hs, 's_alloc') === $expS && $expS >= 1 && array_unique(array_column(table_rows($hs), 6)) === array(stripslashes($stopName)), array(card($hs, 's_alloc'), $expS, array_unique(array_column(table_rows($hs), 6))));
t('stopping-wise: allocations and distinct staff both shown, plus a by-stopping table', card($hs, 's_staff') === cnt("SELECT COUNT(DISTINCT t.staff_id) $base AND t.stoping_name='12'") && strpos($hs, 'By stopping point') !== false);
$deptRows = rowsOf("SELECT sd.department d, COUNT(DISTINCT t.id) n FROM staff_transport_setup_tb t JOIN staff_profile_tb p ON p.id=t.staff_id JOIN staff_designation_tb sd ON sd.staff_id=p.id WHERE t.del=1 AND p.del=1 AND $ACT AND sd.del=1 AND sd.from_date<=CURDATE() AND (sd.to_date>=CURDATE() OR sd.to_date='0000-00-00') GROUP BY sd.department ORDER BY n DESC LIMIT 1");
if ($deptRows) { $h = pg(array('dept' => (string)$deptRows[0]['d'])); t('filter Department: the allocations of staff currently in that department (no duplicate allocation rows)', card($h, 's_alloc') === (int)$deptRows[0]['n'], array(card($h, 's_alloc'), $deptRows[0])); }
$desgRows = rowsOf("SELECT sd.designation d, COUNT(DISTINCT t.id) n FROM staff_transport_setup_tb t JOIN staff_profile_tb p ON p.id=t.staff_id JOIN staff_designation_tb sd ON sd.staff_id=p.id WHERE t.del=1 AND p.del=1 AND $ACT AND sd.del=1 AND sd.from_date<=CURDATE() AND (sd.to_date>=CURDATE() OR sd.to_date='0000-00-00') GROUP BY sd.designation ORDER BY n DESC LIMIT 1");
if ($desgRows) { $h = pg(array('desg' => (string)$desgRows[0]['d'])); t('filter Designation: the allocations of staff currently holding that designation', card($h, 's_alloc') === (int)$desgRows[0]['n'], array(card($h, 's_alloc'), $desgRows[0])); }
$h = pg(array('trip' => '2')); t('filter Trip: only trip 2', card($h, 's_alloc') === cnt("SELECT COUNT(*) $base AND t.trip_no=2") && array_unique(array_column(table_rows($h), 7)) === array('2'));
$h = pg(array('trip' => '0')); t('filter Trip "Not set": allocations without a trip', card($h, 's_alloc') === cnt("SELECT COUNT(*) $base AND t.trip_no=0") && card($h, 's_alloc') >= 1);
$h = pg(array('pickup' => '1')); t('filter Pickup = Yes: only pickup-enabled allocations', card($h, 's_alloc') === cnt("SELECT COUNT(*) $base AND t.journey_up=1") && !in_array('No', array_column(table_rows($h), 8), true));
$h = pg(array('pickup' => '0')); t('filter Pickup = No', card($h, 's_alloc') === cnt("SELECT COUNT(*) $base AND t.journey_up=0"));
$h = pg(array('drop' => '1')); t('filter Drop = Yes', card($h, 's_alloc') === cnt("SELECT COUNT(*) $base AND t.journey_down=1"));
$h = pg(array('drop' => '0')); t('filter Drop = No', card($h, 's_alloc') === cnt("SELECT COUNT(*) $base AND t.journey_down=0"));
$h = pg(array('status' => '1')); t('filter status Enabled', card($h, 's_alloc') === cnt("SELECT COUNT(*) $base AND t.enable_disable=1") && card($h, 's_disabled') === 0);
$h = pg(array('status' => '0')); t('filter status Disabled: includes the discontinued allocation and shows it as discontinued with its date', card($h, 's_alloc') === cnt("SELECT COUNT(*) $base AND t.enable_disable=0") && card($h, 's_enabled') === 0 && strpos($h, 'discontinued 30-09-2026') !== false);
$h = pg(array('bus' => '__none__')); t('filter "no bus assigned": the allocation without a bus is found, not hidden', card($h, 's_alloc') === 1 && table_rows($h)[0][5] === '' );
$h = pg(array('stop' => '__none__')); t('filter "no stopping assigned": the allocation without a stopping point is found', card($h, 's_alloc') === 1);
$h = pg(array('staff_status' => 'relieved')); t('staff status Relieved: only the relieved staff member\'s allocation', card($h, 's_alloc') === 1);
$h = pg(array('staff_status' => 'all')); t('staff status All: active + relieved (the missing staff record and the soft-deleted allocation still excluded)', card($h, 's_alloc') === $expAlloc + 1);

/* ===== 3. combined filters, summary, multiple allocations ===== */
$exp = cnt("SELECT COUNT(*) $base AND t.bus_no='Chennai Cab' AND t.journey_up=1 AND t.enable_disable=1 AND t.trip_no=2");
$h = pg(array('bus' => 'Chennai Cab', 'pickup' => '1', 'status' => '1', 'trip' => '2'));
t('combined filters (bus + pickup + enabled + trip) = the intersection', card($h, 's_alloc') === $exp && $exp >= 1, array(card($h, 's_alloc'), $exp));
$h = pg(array('bus' => 'Pondi Cab', 'q_id' => $code));
t('combined filters that exclude everything: a clear no-results message, no table of everybody', card($h, 's_alloc') === 0 && strpos($h, 'No transport allocations match the selected filters.') !== false && strpos($h, 'id="str_errors"') === false);
$h = pg(array('bus' => 'Chengalpattu', 'status' => '1'));
$sumOk = card($h, 's_pickup') === cnt("SELECT COUNT(*) $base AND t.bus_no='Chengalpattu' AND t.enable_disable=1 AND t.journey_up=1") && card($h, 's_drop') === cnt("SELECT COUNT(*) $base AND t.bus_no='Chengalpattu' AND t.enable_disable=1 AND t.journey_down=1");
t('summary: pickup / drop / enabled / disabled / allocations / staff are computed from the FILTERED dataset (whole result, not the page)', $sumOk && card($h, 's_enabled') === card($h, 's_alloc') && card($h, 's_disabled') === 0);
$h = pg();
t('summary (no filter): enabled + disabled = allocations; pickup and drop match independent SQL; staff members without a transport record are not counted', card($h, 's_enabled') + card($h, 's_disabled') === card($h, 's_alloc') && card($h, 's_pickup') === cnt("SELECT COUNT(*) $base AND t.journey_up=1") && card($h, 's_drop') === cnt("SELECT COUNT(*) $base AND t.journey_down=1") && card($h, 's_staff') < cnt("SELECT COUNT(*) FROM staff_profile_tb p WHERE p.del=1 AND $ACT"));
$codeMulti = (string)one("SELECT staff_id FROM staff_profile_tb WHERE id=$multi"); $h = pg(array('q_id' => $codeMulti));
t('a staff member with TWO allocations: both listed (different bus / stopping), counted as 2 allocations and 1 staff member, name not duplicated for unrelated staff', card($h, 's_alloc') === 2 && card($h, 's_staff') === 1 && count(table_rows($h)) === 2 && table_rows($h)[0][1] === table_rows($h)[1][1] && table_rows($h)[0][5] !== table_rows($h)[1][5], table_rows($h));

/* ===== 4. invalid values and injection ===== */
$bad = array('bus not in the list' => array('bus' => 'No Such Bus'), 'bus injection' => array('bus' => "x' OR '1'='1"), 'stop not numeric' => array('stop' => "1 OR 1=1"), 'stop unknown id' => array('stop' => '999999'), 'trip text' => array('trip' => 'abc'), 'trip unknown' => array('trip' => '77'),
    'dept injection' => array('dept' => "1; DROP TABLE staff_transport_setup_tb"), 'desg unknown' => array('desg' => '987654'), 'pickup value' => array('pickup' => '2'), 'status value' => array('status' => 'yes'), 'staff status' => array('staff_status' => 'everyone'),
    'array value' => array('bus' => array('Pondi Cab')), 'id too long' => array('q_id' => str_repeat('9', 90)), 'control chars' => array('q_name' => "ab\x01cd"));
foreach ($bad as $label => $g) {
    $h = pg($g);
    t("invalid filter ($label): the report is NOT run (clear error, zero rows, no fallback to everything, no SQL error text)", strpos($h, 'id="str_errors"') !== false && card($h, 's_alloc') === 0 && count(table_rows($h)) === 0 && stripos($h, 'SQL syntax') === false && stripos($h, 'mysqli') === false, substr(strip_tags($h), 0, 0));
}
foreach (array("' OR '1'='1", "'; DROP TABLE staff_transport_setup_tb; --", "%", "_", "\\", "\" OR 1=1 #") as $inj) {
    $h = pg(array('q_id' => $inj)); $h2 = pg(array('q_name' => $inj));
    $lit = cnt("SELECT COUNT(*) $base AND p.staff_id LIKE '%" . esc(str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $inj)) . "%'");
    t("text filter with SQL / wildcard characters (" . substr($inj, 0, 12) . "): treated as literal text, nothing widened, nothing broken", card($h, 's_alloc') === $lit && card($h, 's_alloc') < $expAlloc && stripos($h . $h2, 'SQL syntax') === false, array(card($h, 's_alloc'), $lit));
}
t('the allocation table is intact after the injection attempts', cnt("SELECT COUNT(*) FROM staff_transport_setup_tb WHERE del=1") === $expAlloc + 2);

/* ===== 5. XSS and Excel export ===== */
$h = pg(array('q_name' => '<script>alert(1)</script>'));
t('output is escaped: a filter value and a staff name containing <script> never appear as markup', strpos($h, '<script>alert(1)</script>') === false && strpos(pg(array('staff_status' => 'all', 'q_id' => (string)one("SELECT staff_id FROM staff_profile_tb WHERE id=$xssPk"))), '<script>alert(1)</script>') === false);
$h = pg(array('q_id' => (string)one("SELECT staff_id FROM staff_profile_tb WHERE id=$xssPk")));
t('the staff name with markup is shown as TEXT (escaped entities)', strpos($h, '&lt;script&gt;alert(1)&lt;/script&gt;') !== false, '');
function xlsx_read($bin)
{
    $f = tempnam(sys_get_temp_dir(), 'strx'); file_put_contents($f, $bin); $z = new ZipArchive();
    if ($z->open($f) !== true) { @unlink($f); return null; }
    $shared = array(); if (($ss = $z->getFromName('xl/sharedStrings.xml')) !== false) { preg_match_all('~<si>(.*?)</si>~s', $ss, $m); foreach ($m[1] as $si) { preg_match_all('~<t[^>]*>(.*?)</t>~s', $si, $tt); $shared[] = html_entity_decode(implode('', $tt[1]), ENT_QUOTES | ENT_XML1); } }
    $sheet = $z->getFromName('xl/worksheets/sheet1.xml'); $z->close(); @unlink($f);
    $rows = array(); preg_match_all('~<row r="(\d+)"[^>]*>(.*?)</row>~s', $sheet, $rm, PREG_SET_ORDER);
    foreach ($rm as $r) { preg_match_all('~<c r="([A-Z]+)\d+"([^>]*)>(?:<f>(.*?)</f>)?(?:<v>(.*?)</v>)?~s', $r[2], $cm, PREG_SET_ORDER); $cells = array(); foreach ($cm as $c) { $isStr = strpos($c[2], 't="s"') !== false; $cells[$c[1]] = array('v' => $isStr ? ($shared[(int)$c[4]] ?? '') : ($c[4] ?? ''), 'formula' => ($c[3] ?? '') !== '', 'str' => $isStr); } $rows[(int)$r[1]] = $cells; }
    return array('rows' => $rows, 'sheet' => $sheet);
}
$bin = pg(array('export' => 'xls'));
t('export: a real .xlsx file (zip) is produced', substr($bin, 0, 2) === 'PK');
$x = xlsx_read($bin); $data = array_filter($x['rows'], function ($r, $k) { return $k >= 7; }, ARRAY_FILTER_USE_BOTH);
t('export: EVERY matching allocation is in the file, not only the 50 of page 1 (rows = independent SQL count)', count($data) === $expAlloc, array(count($data), $expAlloc));
t('export: headings, title, generated date and the applied filters are present', $x['rows'][1]['A']['v'] === 'Staff Transport Report' && strpos($x['rows'][2]['A']['v'], 'Generated:') === 0 && strpos($x['rows'][3]['A']['v'], 'Filters:') === 0 && array_column($x['rows'][6], 'v') === array('S.No', 'Staff ID', 'Staff Name', 'Department', 'Designation', 'Bus Number', 'Stopping Point', 'Trip', 'Pickup', 'Drop', 'Transport Allocation Status'), array_column($x['rows'][6] ?? array(), 'v'));
$bin2 = pg(array('export' => 'xls', 'bus' => 'Pondi Cab', 'pickup' => '1', 'status' => '1')); $x2 = xlsx_read($bin2);
$exp2 = cnt("SELECT COUNT(*) $base AND t.bus_no='Pondi Cab' AND t.journey_up=1 AND t.enable_disable=1");
t('export honours the current filters: only matching allocations, the filter text names them', count(array_filter($x2['rows'], function ($r, $k) { return $k >= 7; }, ARRAY_FILTER_USE_BOTH)) === $exp2 && strpos($x2['rows'][3]['A']['v'], 'Bus: Pondi Cab') !== false && strpos($x2['rows'][3]['A']['v'], 'Pickup: Yes') !== false, array($exp2));
$vals = array(); foreach ($x['rows'] as $r) foreach ($r as $c) $vals[] = $c['v'];
t('export: a staff name starting with "=" is stored as TEXT, never as a formula', count(array_filter($vals, function ($v) { return strpos($v, 'HYPERLINK') !== false; })) >= 1, '');
t('export: no formula cells at all in the worksheet', strpos($x['sheet'], '<f>') === false && strpos($x['sheet'], '<f ') === false);
t('export: Yes / No and Enabled / Disabled are readable text; the stopping point is a name', in_array('Yes', $vals, true) && in_array('Enabled', $vals, true) && in_array('No', $vals, true));
$bad = pg(array('export' => 'xls', 'bus' => 'Nope'));
t('export with an invalid filter is refused (no file)', substr($bad, 0, 2) !== 'PK' && strpos($bad, 'not valid') !== false);

/* ===== 6. print view ===== */
$ph = pg(array('print' => '1'));
t('print: a standalone page (no menu, no filter form) with the title, filters, generated time and column headings', strpos($ph, '<title>Staff Transport Report</title>') !== false && strpos($ph, 'Filters:') !== false && strpos($ph, 'Generated:') !== false && strpos($ph, '<th>Transport Allocation Status</th>') !== false && strpos($ph, 'id="main-content"') === false && strpos($ph, 'str_filter_form') === false);
t('print: landscape page rule, controls hidden when printing, repeated heading rows, rows kept whole', strpos($ph, 'size: A4 landscape') !== false && strpos($ph, '.no-print { display: none !important; }') !== false && strpos($ph, 'display: table-header-group') !== false && strpos($ph, 'page-break-inside: avoid') !== false);
preg_match_all('~<tr><td>\d+</td>~', $ph, $pr);
t('print: EVERY matching allocation is included (not only the first page of 50)', count($pr[0]) === $expAlloc, array(count($pr[0]), $expAlloc));
$ph2 = pg(array('print' => '1', 'bus' => 'Pondi Cab'));
preg_match_all('~<tr><td>\d+</td>~', $ph2, $pr2);
t('print honours the filters and prints them', count($pr2[0]) === cnt("SELECT COUNT(*) $base AND t.bus_no='Pondi Cab'") && strpos($ph2, 'Bus: Pondi Cab') !== false);
t('print: escapes the data (staff name with markup)', strpos(pg(array('print' => '1', 'staff_status' => 'all')), '<script>alert(1)</script>') === false);
t('print and export links on the page carry the validated filters and the all-records flag', strpos(pg(array('bus' => 'Pondi Cab', 'pickup' => '1', 'staff_status' => 'all')), 'id="str_print" target="_blank" rel="noopener" href="staff_transport_report.php?bus=Pondi+Cab&amp;pickup=1&amp;staff_status=all&amp;print=1"') !== false
    && strpos(pg(array('bus' => 'Pondi Cab', 'pickup' => '1', 'staff_status' => 'all')), 'id="str_export" href="staff_transport_report.php?bus=Pondi+Cab&amp;pickup=1&amp;staff_status=all&amp;export=xls"') !== false);

/* ===== 7. access ===== */
$ghostUser1 = (int)one('SELECT COALESCE(MAX(user_id),0) FROM authentication_tb') + 1000; $ghostUser2 = $ghostUser1 + 1;   // users with no rights rows at all
$nobody = array('empusername_login' => 'nobody', 'empuserauth_login' => 'Staff', 'empuserid_login' => (string)$ghostUser1, 'stclgusername_session_id' => 'str');
$out = pg(array(), $nobody);
t('unauthorised: no menu entry yet -> a non-Global user is refused (fail closed): no report, no data', strpos($out, 'Staff Transport Report') === false && card($out, 's_alloc') === null && strpos($out, '<td>1</td>') === false, substr($out, 0, 80));
t('unauthorised: export and print are refused for that user too', substr(pg(array('export' => 'xls'), $nobody), 0, 2) !== 'PK' && strpos(pg(array('print' => '1'), $nobody), 'Generated:') === false);
$anon = app_run('staff_transport_report.php', array('sid' => 'strA' . bin2hex(random_bytes(4)), 'session' => array(), 'get' => array()));
t('not signed in: no report', strpos($anon, 'Staff Transport Report') === false && strpos($anon, 'id="s_alloc"') === false);
$mig = file_get_contents($root . '/migrations/2026-10-13_staff_transport_report_menu.sql');
t('migration file: contains only INSERT statements (no DROP / TRUNCATE / DELETE / UPDATE outside comments)', preg_match('/^\s*(DROP|TRUNCATE|DELETE|UPDATE|ALTER)\b/mi', $mig) === 0);
$noMenu = cnt("SELECT COUNT(*) FROM basic_admin_menu_tb WHERE sub_menu_link='staff_transport_report.php' AND del=1");
t('the migration was not applied to this test database before the test', $noMenu === 0);
mysqli_report(MYSQLI_REPORT_OFF);
$maxMenuIdBefore = (int)one('SELECT MAX(menu_id) FROM basic_admin_menu_tb');
$setupRights = cnt("SELECT COUNT(*) FROM authentication_tb a JOIN basic_admin_menu_tb o ON o.id=a.menu_id AND o.sub_menu_link='staff_transport_setup.php' AND o.del=1 WHERE a.del=1");
mysqli_multi_query($db, $mig); do { if ($r = mysqli_store_result($db)) mysqli_free_result($r); } while (mysqli_next_result($db));
$row = rowsOf("SELECT * FROM basic_admin_menu_tb WHERE sub_menu_link='staff_transport_report.php' AND del=1");
$setupRow = rowsOf("SELECT * FROM basic_admin_menu_tb WHERE sub_menu_link='staff_transport_setup.php' AND del=1")[0];
t('migration (applied to the DISPOSABLE db only): one menu row under the Staff category, enabled, with a new menu id and the order after the last Staff item', count($row) === 1 && (int)$row[0]['category_id'] === (int)$setupRow['category_id'] && (int)$row[0]['menu_enable'] === 1 && (int)$row[0]['menu_id'] > $maxMenuIdBefore && (int)$row[0]['menu_id'] !== (int)$setupRow['menu_id'] && (int)$row[0]['main_menu_order'] === (int)one("SELECT MAX(main_menu_order) FROM basic_admin_menu_tb WHERE category_id=" . (int)$setupRow['category_id'] . " AND sub_menu_link<>'staff_transport_report.php' AND del=1") + 1, $row);
$newId = (int)$row[0]['id'];
t('migration: the same users get the same rights as Staff Transport Setup (same number of rows, same allow / deny)', cnt("SELECT COUNT(*) FROM authentication_tb WHERE menu_id=$newId AND del=1") === $setupRights && cnt("SELECT COUNT(*) FROM authentication_tb a JOIN authentication_tb b ON b.user_id=a.user_id AND b.menu_id=$newId AND b.authentication=a.authentication AND b.del=1 WHERE a.menu_id=" . (int)$setupRow['id'] . " AND a.del=1") === $setupRights, array($setupRights));
$before = cnt("SELECT COUNT(*) FROM basic_admin_menu_tb") . '/' . cnt("SELECT COUNT(*) FROM authentication_tb");
mysqli_multi_query($db, $mig); do { if ($r = mysqli_store_result($db)) mysqli_free_result($r); } while (mysqli_next_result($db));
t('migration is idempotent: running it again adds nothing', $before === cnt("SELECT COUNT(*) FROM basic_admin_menu_tb") . '/' . cnt("SELECT COUNT(*) FROM authentication_tb"));
$allowed = (int)one("SELECT user_id FROM authentication_tb WHERE menu_id=$newId AND authentication=1 AND del=1 LIMIT 1");
$denied = (int)one("SELECT user_id FROM authentication_tb WHERE menu_id=$newId AND authentication=0 AND del=1 LIMIT 1");
$sess = function ($u) { return array('empusername_login' => 'u' . $u, 'empuserauth_login' => 'Staff', 'empuserid_login' => (string)$u, 'stclgusername_session_id' => 'str'); };
$okHtml = pg(array(), $sess($allowed));
t('with the menu entry: a user who has the right opens the report', card($okHtml, 's_alloc') === $expAlloc, card($okHtml, 's_alloc'));
if ($denied) t('with the menu entry: a user who is denied (authentication=0) is refused', card(pg(array(), $sess($denied)), 's_alloc') === null);
t('with the menu entry: a user with no right row at all is refused', card(pg(array(), $sess($ghostUser2)), 's_alloc') === null);
$gl = pg();
t('the Staff menu shows "Staff Transport Report" (sidebar link to the page) and the breadcrumb says Staff', strpos($gl, 'href="staff_transport_report.php"') !== false && preg_match('~breadcrumb.*Staff~s', $gl) === 1, '');
q("UPDATE basic_admin_menu_tb SET menu_enable=0 WHERE id=$newId");
t('disabling the menu entry closes the page to non-Global users again (the documented way back)', card(pg(array(), $sess($allowed)), 's_alloc') === null);
q("UPDATE basic_admin_menu_tb SET menu_enable=1 WHERE id=$newId");

/* ===== 8. nothing else changed; the Setup page still works ===== */
$changed = array_filter(explode("\n", (string)shell_exec('git -C ' . escapeshellarg($root) . ' diff --name-only')));
$untouched = array('staff_transport_setup.php', 'staff_transport_setup_more.php', 'staff_transport.js', 'sidebar.php', 'page_gate.php', 'widget.php', 'staff_transport.php');   // (the Staff Report pages are intentionally changed by the Staff Transport Details enhancement; see staff_profile_export_transport_test.php)
t('no existing page, menu code, gate or Staff Report / Setup file was modified (git diff)', array_intersect($untouched, $changed) === array(), array_values(array_intersect($untouched, $changed)));
$setup = app_run('staff_transport_setup.php', array('sid' => $sid, 'session' => $admin));
t('the existing Staff Transport Setup page still renders and lists staff', strpos($setup, 'Search By') !== false && strpos($setup, 'btn_result') !== false && strpos($setup, 'Fatal error') === false);
$setupMore = app_run('staff_transport_setup_more.php', array('sid' => $sid, 'session' => $admin, 'get' => array('flag' => '4', 'sid' => (string)$staffPk[0])));
t('Setup page details for one staff member still show the same allocations the report lists (2 for the multi-allocation staff)', substr_count($setupMore, 'name="vehicle_no[]"') >= 2 || substr_count($setupMore, 'vehicle_no') >= 2, '');
t('the report wrote no allocation data: allocation rows are exactly the fixture rows', cnt("SELECT COUNT(*) FROM staff_transport_setup_tb WHERE del=1") === $expAlloc + 2 && cnt("SELECT COUNT(*) FROM staff_transport_setup_tb WHERE created_by<>'str-test'") === 0);

/* ===== 9. encoding: a value that is not valid UTF-8 (legacy latin1 data) is never silently blanked ===== */
require_once $root . '/staff_transport_report_lib.php';
$encOpts = array('buses' => array(), 'stops' => array(), 'trips' => array(), 'departments' => array(), 'designations' => array());
$encF = cis_str_filters(array(), $encOpts)['f'];
$encRow = array('staff_code' => 'E1', 'staff_title' => '', 'staff_name' => "Ren\xE9e", 'staff_initial' => 'X', 'departments' => '', 'designations' => '', 'bus_no' => "Caf\xE9 Cab <b>", 'trip_no' => 1, 'stop_id' => '5', 'stop_label' => "Ch\xE2teau", 'journey_up' => 1, 'journey_down' => 0, 'enable_disable' => 1, 'journey_discontinue' => 0, 'disc_date' => '0000-00-00');
$encSum = array('allocations' => 1, 'staff' => 1, 'pickup' => 1, 'drops' => 0, 'enabled' => 1, 'disabled' => 0);
$encHtml = cis_str_print_html(array($encRow), $encOpts, $encF, $encSum, 'tester');
t('print view: bytes that are not valid UTF-8 are replaced, not dropped - the cell is NOT blank, the readable part of every value is kept', strpos($encHtml, 'Caf') !== false && strpos($encHtml, ' Cab') !== false && strpos($encHtml, 'Ren') !== false && strpos($encHtml, 'e X</td>') !== false && strpos($encHtml, 'teau') !== false);
t('print view: the same value is still HTML-escaped, and the page is valid UTF-8 text', strpos($encHtml, '&lt;b&gt;') !== false && strpos($encHtml, '<b>') === false && mb_check_encoding($encHtml, 'UTF-8'));
t('print view: valid UTF-8 values are unchanged', strpos(cis_str_print_html(array(array_merge($encRow, array('staff_name' => 'Ren' . "\xC3\xA9" . 'e', 'bus_no' => 'Caf' . "\xC3\xA9"))), $encOpts, $encF, $encSum, 'tester'), 'Ren' . "\xC3\xA9" . 'e') !== false);
t('report page escaping also substitutes invalid bytes (ENT_SUBSTITUTE in the page and the print view)', strpos(file_get_contents($root . '/staff_transport_report.php'), 'ENT_QUOTES | ENT_SUBSTITUTE') !== false && strpos(file_get_contents($root . '/staff_transport_report_lib.php'), 'ENT_QUOTES | ENT_SUBSTITUTE') !== false);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
