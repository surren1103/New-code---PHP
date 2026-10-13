<?PHP
/*
 * Staff Transport Report (staff_transport_report.php): filters, queries, Excel export and print view. READ ONLY - nothing here changes data.
 *
 * Where the data lives (verified against the schema and the Staff Transport Setup page):
 *   staff_transport_setup_tb   one row per transport ALLOCATION (a staff member can have several): staff_id = staff_profile_tb.id (the primary key, as text),
 *                              bus_no = transport_tb.transport_number (text), trip_no, stoping_name = transport_stopping_tb.id (as text),
 *                              journey_up = Pickup, journey_down = Drop, enable_disable = allocation enabled, journey_discontinue + disc_date, del
 *   transport_tb               buses (transport_number)             transport_stopping_tb   stopping points (id, stopping_name)
 *   staff_profile_tb           staff (staff_id = Staff ID, names, releaving_date = active / relieved)
 *   staff_designation_tb       current department / designation of a staff member (staff_id = staff_profile_tb.id, from_date / to_date window, may hold several)
 *   edu_setup_tb               names of departments and designations (category_name)
 * Every user value goes through a prepared-statement parameter; dropdown values must exist in the lists built from the database.
 */
if (!defined('CIS_STR_PAGE_SIZE')) define('CIS_STR_PAGE_SIZE', 50);

/** run a prepared SELECT, return all rows */
function cis_str_rows($db, $sql, $types = '', $params = array())
{
    $stmt = mysqli_prepare($db, $sql);
    if (!$stmt) throw new RuntimeException('query could not be prepared');
    if ($params) mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $rows = array();
    while ($res && ($x = mysqli_fetch_assoc($res))) $rows[] = $x;
    mysqli_stmt_close($stmt);
    return $rows;
}

/**
 * Access: the same page right as sidebar.php / cis_admin_page_gate(), but FAIL-CLOSED: a user who is not 'Global' and for whom the page has no enabled
 * menu row is refused (cis_admin_page_gate lets a page with no menu row through). Redirects to welcome.php and stops.
 */
function cis_str_require_access($page)
{
    if (($_SESSION['empuserauth_login'] ?? '') === 'Global') return;
    $db = $GLOBALS["__CIS_MYSQLI"];
    $user = (string)($_SESSION['empuserid_login'] ?? '');
    $ok = false;
    $menus = cis_str_rows($db, "SELECT m2.id FROM basic_admin_menu_tb m2 WHERE m2.del=1 AND m2.menu_enable=1 AND m2.sub_menu_link=? AND m2.main_menu_name IN (SELECT m1.main_menu_name FROM basic_admin_menu_tb m1 WHERE m1.del=1 AND m1.menu_enable=1 AND m1.category_id IN (SELECT id FROM admin_menu_category_tb WHERE del=1))", 's', array($page));
    if ($menus && $user !== '') {
        $ok = true;
        foreach ($menus as $m) {
            $a = cis_str_rows($db, "SELECT authentication FROM authentication_tb WHERE menu_id=? AND del=1 AND user_id=? ORDER BY authentication DESC LIMIT 1", 'is', array((int)$m['id'], $user));
            if (!$a || (int)$a[0]['authentication'] !== 1) { $ok = false; break; }
        }
    }
    if (!$ok) {
        if (headers_sent()) echo '<script>window.location="welcome.php";</script>'; else header('location:welcome.php');
        exit;
    }
}

/** the dropdown lists, built from the database */
function cis_str_options($db, $today)
{
    $buses = array();
    foreach (cis_str_rows($db, "SELECT transport_number AS b FROM transport_tb WHERE del=1 UNION SELECT DISTINCT bus_no FROM staff_transport_setup_tb WHERE del=1 AND bus_no<>'' ORDER BY b") as $r) $buses[$r['b']] = $r['b'];
    $stops = array();
    foreach (cis_str_rows($db, "SELECT id, stopping_name FROM transport_stopping_tb WHERE del=1 ORDER BY stopping_order, stopping_name") as $r) $stops[(string)(int)$r['id']] = stripslashes($r['stopping_name']);
    foreach (cis_str_rows($db, "SELECT DISTINCT t.stoping_name AS s FROM staff_transport_setup_tb t WHERE t.del=1 AND t.stoping_name<>''") as $r) {
        if (ctype_digit((string)$r['s']) && !isset($stops[(string)(int)$r['s']])) $stops[(string)(int)$r['s']] = 'Stopping #' . (int)$r['s'] . ' (not in the stopping list)';
    }
    $trips = array();
    foreach (cis_str_rows($db, "SELECT DISTINCT trip_no FROM staff_transport_setup_tb WHERE del=1 ORDER BY trip_no") as $r) $trips[(string)(int)$r['trip_no']] = (int)$r['trip_no'];
    $dep = array(); $des = array();
    $win = "sd.del=1 AND sd.from_date<=? AND (sd.to_date>=? OR sd.to_date='0000-00-00') AND sd.staff_id IN (SELECT DISTINCT t.staff_id FROM staff_transport_setup_tb t WHERE t.del=1)";
    foreach (cis_str_rows($db, "SELECT DISTINCT e.id, e.category_name FROM staff_designation_tb sd INNER JOIN edu_setup_tb e ON e.id=sd.department WHERE $win ORDER BY e.category_name", 'ss', array($today, $today)) as $r) $dep[(string)(int)$r['id']] = stripslashes($r['category_name']);
    foreach (cis_str_rows($db, "SELECT DISTINCT e.id, e.category_name FROM staff_designation_tb sd INNER JOIN edu_setup_tb e ON e.id=sd.designation WHERE $win ORDER BY e.category_name", 'ss', array($today, $today)) as $r) $des[(string)(int)$r['id']] = stripslashes($r['category_name']);
    return array('buses' => $buses, 'stops' => $stops, 'trips' => $trips, 'departments' => $dep, 'designations' => $des);
}

/**
 * Validate the submitted filters. Returns array('f' => normalised values, 'errors' => list of messages).
 * Free text: length-limited. Dropdowns: must be one of the database lists (or the explicit "none" choice). Anything else is an error and the report lists NOTHING
 * (it never falls back to "everything").
 */
function cis_str_filters($src, $opts)
{
    $f = array('q_id' => '', 'q_name' => '', 'dept' => '', 'desg' => '', 'bus' => '', 'stop' => '', 'trip' => '', 'pickup' => '', 'drop' => '', 'status' => '', 'staff_status' => 'active');
    $err = array();
    $get = function ($k) use ($src, &$err) {
        if (!isset($src[$k])) return '';
        if (!is_string($src[$k])) { $err[] = 'The value of "' . $k . '" is not valid.'; return null; }
        return trim($src[$k]);
    };
    foreach (array('q_id' => 70, 'q_name' => 100) as $k => $max) {
        $v = $get($k);
        if ($v === null) continue;
        if (mb_strlen($v) > $max) { $err[] = 'The ' . ($k === 'q_id' ? 'Staff ID' : 'Staff Name') . ' search is too long.'; continue; }
        if (preg_match('/[\x00-\x1F\x7F]/', $v)) { $err[] = 'The ' . ($k === 'q_id' ? 'Staff ID' : 'Staff Name') . ' search contains invalid characters.'; continue; }
        $f[$k] = $v;
    }
    $listed = function ($k, $label, $list, $allowNone = false) use ($get, &$f, &$err) {
        $v = $get($k);
        if ($v === null || $v === '') return;
        if ($allowNone && $v === '__none__') { $f[$k] = $v; return; }
        if (!isset($list[$v]) && !in_array($v, array_keys($list), true)) { $err[] = 'The selected ' . $label . ' is not valid.'; return; }
        $f[$k] = (string)$v;
    };
    $listed('dept', 'Department', $opts['departments']);
    $listed('desg', 'Designation', $opts['designations']);
    $listed('bus', 'Bus Number', $opts['buses'], true);
    $listed('stop', 'Stopping Point', $opts['stops'], true);
    $listed('trip', 'Trip', $opts['trips']);
    foreach (array('pickup' => 'Pickup', 'drop' => 'Drop', 'status' => 'Allocation status') as $k => $label) {
        $v = $get($k);
        if ($v === null || $v === '') continue;
        if ($v !== '1' && $v !== '0') { $err[] = 'The selected ' . $label . ' is not valid.'; continue; }
        $f[$k] = $v;
    }
    $ss = $get('staff_status');
    if ($ss !== null && $ss !== '') { if (in_array($ss, array('active', 'relieved', 'all'), true)) $f['staff_status'] = $ss; else $err[] = 'The selected Staff status is not valid.'; }
    return array('f' => $f, 'errors' => array_values(array_unique($err)));
}

function cis_str_like($s) { return '%' . str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $s) . '%'; }

/** WHERE clause (placeholders only) for the validated filters: array(sql, types, params) */
function cis_str_where($f, $today)
{
    $w = array("t.del=1"); $types = ''; $params = array();
    if ($f['staff_status'] === 'active') { $w[] = "(p.del=1 AND (p.releaving_date='0000-00-00' OR p.releaving_date>?))"; $types .= 's'; $params[] = $today; }
    elseif ($f['staff_status'] === 'relieved') { $w[] = "(p.del=1 AND p.releaving_date<>'0000-00-00' AND p.releaving_date<=?)"; $types .= 's'; $params[] = $today; }
    else $w[] = "p.del=1";
    if ($f['q_id'] !== '') { $w[] = "p.staff_id LIKE ?"; $types .= 's'; $params[] = cis_str_like($f['q_id']); }
    if ($f['q_name'] !== '') { $w[] = "CONCAT_WS(' ', p.staff_name, p.staff_initial) LIKE ?"; $types .= 's'; $params[] = cis_str_like($f['q_name']); }
    foreach (array('dept' => 'department', 'desg' => 'designation') as $k => $col) {
        if ($f[$k] !== '') { $w[] = "EXISTS (SELECT 1 FROM staff_designation_tb sd WHERE sd.del=1 AND sd.staff_id=p.id AND sd.$col=? AND sd.from_date<=? AND (sd.to_date>=? OR sd.to_date='0000-00-00'))"; $types .= 'iss'; $params[] = (int)$f[$k]; $params[] = $today; $params[] = $today; }
    }
    if ($f['bus'] === '__none__') $w[] = "t.bus_no=''"; elseif ($f['bus'] !== '') { $w[] = "t.bus_no=?"; $types .= 's'; $params[] = $f['bus']; }
    if ($f['stop'] === '__none__') $w[] = "t.stoping_name=''"; elseif ($f['stop'] !== '') { $w[] = "t.stoping_name=?"; $types .= 's'; $params[] = $f['stop']; }
    if ($f['trip'] !== '') { $w[] = "t.trip_no=?"; $types .= 'i'; $params[] = (int)$f['trip']; }
    if ($f['pickup'] !== '') { $w[] = "t.journey_up=?"; $types .= 'i'; $params[] = (int)$f['pickup']; }
    if ($f['drop'] !== '') { $w[] = "t.journey_down=?"; $types .= 'i'; $params[] = (int)$f['drop']; }
    if ($f['status'] !== '') { $w[] = "t.enable_disable=?"; $types .= 'i'; $params[] = (int)$f['status']; }
    return array(implode(' AND ', $w), $types, $params);
}

const CIS_STR_FROM = "FROM staff_transport_setup_tb t INNER JOIN staff_profile_tb p ON p.id=t.staff_id LEFT JOIN transport_stopping_tb ts ON ts.id=t.stoping_name AND ts.del=1";

/** the allocations (one row per allocation); $limit null = all matching rows (export / print) */
function cis_str_data($db, $f, $today, $offset = 0, $limit = null)
{
    list($where, $wt, $wp) = cis_str_where($f, $today);
    $name = function ($col) { return "(SELECT GROUP_CONCAT(DISTINCT e.category_name ORDER BY e.category_name SEPARATOR ', ') FROM staff_designation_tb sd INNER JOIN edu_setup_tb e ON e.id=sd.$col WHERE sd.del=1 AND sd.staff_id=p.id AND sd.from_date<=? AND (sd.to_date>=? OR sd.to_date='0000-00-00'))"; };
    $sql = "SELECT t.id AS alloc_id, p.id AS staff_pk, p.staff_id AS staff_code, p.staff_title, p.staff_name, p.staff_initial, " . $name('department') . " AS departments, " . $name('designation') . " AS designations,
            t.bus_no, t.trip_no, t.stoping_name AS stop_id, ts.stopping_name AS stop_label, t.journey_up, t.journey_down, t.enable_disable, t.journey_discontinue, t.disc_date
            " . CIS_STR_FROM . " WHERE $where ORDER BY p.staff_id ASC, t.id ASC";
    $types = 'ssss' . $wt; $params = array_merge(array($today, $today, $today, $today), $wp);
    if ($limit !== null) { $sql .= ' LIMIT ?,?'; $types .= 'ii'; $params[] = (int)$offset; $params[] = (int)$limit; }
    return cis_str_rows($db, $sql, $types, $params);
}

/** totals over the WHOLE filtered dataset (never only the visible page): allocations and distinct staff are counted separately */
function cis_str_summary($db, $f, $today)
{
    list($where, $wt, $wp) = cis_str_where($f, $today);
    $r = cis_str_rows($db, "SELECT COUNT(*) AS allocations, COUNT(DISTINCT p.id) AS staff, SUM(t.journey_up=1) AS pickup, SUM(t.journey_down=1) AS drops, SUM(t.enable_disable=1) AS enabled, SUM(t.enable_disable<>1) AS disabled, SUM(t.journey_discontinue=1) AS discontinued " . CIS_STR_FROM . " WHERE $where", $wt, $wp)[0];
    $out = array();
    foreach (array('allocations', 'staff', 'pickup', 'drops', 'enabled', 'disabled', 'discontinued') as $k) $out[$k] = (int)$r[$k];
    $out['by_bus'] = cis_str_rows($db, "SELECT t.bus_no AS k, COUNT(*) AS allocations, COUNT(DISTINCT p.id) AS staff " . CIS_STR_FROM . " WHERE $where GROUP BY t.bus_no ORDER BY (t.bus_no=''), t.bus_no", $wt, $wp);
    $out['by_stop'] = cis_str_rows($db, "SELECT t.stoping_name AS k, MAX(ts.stopping_name) AS label, COUNT(*) AS allocations, COUNT(DISTINCT p.id) AS staff " . CIS_STR_FROM . " WHERE $where GROUP BY t.stoping_name ORDER BY (t.stoping_name=''), label, t.stoping_name", $wt, $wp);
    return $out;
}

/** allocations whose staff record no longer exists (they cannot be shown with a name; reported, never silently dropped) */
function cis_str_orphans($db)
{
    return (int)cis_str_rows($db, "SELECT COUNT(*) AS n FROM staff_transport_setup_tb t LEFT JOIN staff_profile_tb p ON p.id=t.staff_id WHERE t.del=1 AND p.id IS NULL")[0]['n'];
}

/** display values of one allocation row (all plain text, escaped by the caller) */
function cis_str_display($r, $opts)
{
    $title = trim((string)$r['staff_title']); if ($title !== '') $title .= '. ';
    $name = stripslashes(trim($title . $r['staff_name'] . ' ' . $r['staff_initial']));
    $stop = $r['stop_id'] === '' ? '' : ($r['stop_label'] !== null && $r['stop_label'] !== '' ? stripslashes($r['stop_label']) : ($opts['stops'][(string)(int)$r['stop_id']] ?? 'Stopping #' . $r['stop_id']));
    $status = (int)$r['enable_disable'] === 1 ? 'Enabled' : 'Disabled';
    if ((int)$r['journey_discontinue'] === 1) $status .= ' (discontinued' . ($r['disc_date'] && $r['disc_date'] !== '0000-00-00' ? ' ' . date('d-m-Y', strtotime($r['disc_date'])) : '') . ')';
    return array('code' => (string)$r['staff_code'], 'name' => $name, 'dept' => (string)$r['departments'], 'desg' => (string)$r['designations'], 'bus' => (string)$r['bus_no'], 'stop' => $stop,
                 'trip' => (int)$r['trip_no'] > 0 ? (string)(int)$r['trip_no'] : '', 'pickup' => (int)$r['journey_up'] === 1 ? 'Yes' : 'No', 'drop' => (int)$r['journey_down'] === 1 ? 'Yes' : 'No', 'status' => $status);
}

/** the applied filters as readable text (for the export and the print view) */
function cis_str_filter_text($f, $opts)
{
    $t = array();
    if ($f['q_id'] !== '') $t[] = 'Staff ID contains "' . $f['q_id'] . '"';
    if ($f['q_name'] !== '') $t[] = 'Staff Name contains "' . $f['q_name'] . '"';
    if ($f['dept'] !== '') $t[] = 'Department: ' . ($opts['departments'][$f['dept']] ?? $f['dept']);
    if ($f['desg'] !== '') $t[] = 'Designation: ' . ($opts['designations'][$f['desg']] ?? $f['desg']);
    if ($f['bus'] !== '') $t[] = 'Bus: ' . ($f['bus'] === '__none__' ? '(no bus)' : $f['bus']);
    if ($f['stop'] !== '') $t[] = 'Stopping: ' . ($f['stop'] === '__none__' ? '(no stopping)' : ($opts['stops'][$f['stop']] ?? $f['stop']));
    if ($f['trip'] !== '') $t[] = 'Trip: ' . ($f['trip'] === '0' ? 'not set' : $f['trip']);
    if ($f['pickup'] !== '') $t[] = 'Pickup: ' . ($f['pickup'] === '1' ? 'Yes' : 'No');
    if ($f['drop'] !== '') $t[] = 'Drop: ' . ($f['drop'] === '1' ? 'Yes' : 'No');
    if ($f['status'] !== '') $t[] = 'Allocation status: ' . ($f['status'] === '1' ? 'Enabled' : 'Disabled');
    $t[] = 'Staff: ' . array('active' => 'active staff', 'relieved' => 'relieved staff', 'all' => 'active and relieved staff')[$f['staff_status']];
    return implode('; ', $t);
}

/** query string (urlencoded) of the validated filters only, for page links, export and print */
function cis_str_query($f, $extra = array())
{
    $q = array();
    foreach ($f as $k => $v) { if ($v !== '' && !($k === 'staff_status' && $v === 'active')) $q[$k] = $v; }
    return http_build_query(array_merge($q, $extra));
}

/** header cells of the report table, in order */
function cis_str_columns() { return array('S.No', 'Staff ID', 'Staff Name', 'Department', 'Designation', 'Bus Number', 'Stopping Point', 'Trip', 'Pickup', 'Drop', 'Transport Allocation Status'); }

/**
 * Excel export (the project's PHPExcel, .xlsx like the other exports) of EVERY matching allocation. Text cells are written as explicit strings, so a value that
 * starts with = + - @ is stored as text and can never run as a formula.
 */
function cis_str_export_xlsx($rows, $opts, $f, $summary, $user, $filename)
{
    require_once dirname(__FILE__) . '/assets/excel/PHPExcel.php';
    $x = new PHPExcel();
    $x->getProperties()->setCreator($user)->setLastModifiedBy($user)->setTitle('Staff Transport Report')->setSubject('Staff Transport Report');
    $s = $x->getActiveSheet();
    $s->setTitle('Staff Transport Report');
    $put = function ($cell, $v) use ($s) { $s->setCellValueExplicit($cell, (string)$v, PHPExcel_Cell_DataType::TYPE_STRING); };
    $put('A1', 'Staff Transport Report');
    $put('A2', 'Generated: ' . date('d-m-Y H:i') . ' by ' . $user);
    $put('A3', 'Filters: ' . cis_str_filter_text($f, $opts));
    $put('A4', 'Allocations: ' . $summary['allocations'] . '   Distinct staff: ' . $summary['staff'] . '   Pickup: ' . $summary['pickup'] . '   Drop: ' . $summary['drops'] . '   Enabled: ' . $summary['enabled'] . '   Disabled: ' . $summary['disabled']);
    $s->getStyle('A1')->getFont()->setBold(true)->setSize(14);
    $cols = cis_str_columns(); $r0 = 6;
    foreach ($cols as $i => $c) { $put(PHPExcel_Cell::stringFromColumnIndex($i) . $r0, $c); $s->getStyle(PHPExcel_Cell::stringFromColumnIndex($i) . $r0)->getFont()->setBold(true); }
    $n = 0;
    foreach ($rows as $r) {
        $d = cis_str_display($r, $opts); $n++; $row = $r0 + $n;
        foreach (array($n, $d['code'], $d['name'], $d['dept'], $d['desg'], $d['bus'], $d['stop'], $d['trip'], $d['pickup'], $d['drop'], $d['status']) as $i => $v) $put(PHPExcel_Cell::stringFromColumnIndex($i) . $row, $v);
    }
    foreach (range(0, count($cols) - 1) as $i) $s->getColumnDimension(PHPExcel_Cell::stringFromColumnIndex($i))->setAutoSize(true);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    PHPExcel_IOFactory::createWriter($x, 'Excel2007')->save('php://output');
}

/** the print view: a standalone landscape page with every matching allocation, no menu / filter controls */
function cis_str_print_html($rows, $opts, $f, $summary, $user)
{
    $h = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
    $o = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Staff Transport Report</title><style>
@page { size: A4 landscape; margin: 10mm; }
body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #222; margin: 12px; }
h1 { font-size: 20px; margin: 0 0 4px; } .meta { margin: 2px 0; color: #444; }
table { border-collapse: collapse; width: 100%; margin-top: 10px; } th, td { border: 1px solid #888; padding: 4px 6px; text-align: left; vertical-align: top; }
th { background: #eee; } thead { display: table-header-group; } tr { page-break-inside: avoid; }
.no-print { margin: 10px 0; } .no-print button { padding: 6px 14px; }
@media print { .no-print { display: none !important; } body { margin: 0; } }
</style></head><body>';
    $o .= '<div class="no-print"><button onclick="window.print()">Print</button> <button onclick="window.close()">Close</button></div>';
    $o .= '<h1>Staff Transport Report</h1>';
    $o .= '<div class="meta"><strong>Filters:</strong> ' . $h(cis_str_filter_text($f, $opts)) . '</div>';
    $o .= '<div class="meta"><strong>Generated:</strong> ' . $h(date('d-m-Y H:i')) . ' by ' . $h($user) . '</div>';
    $o .= '<div class="meta"><strong>Allocations:</strong> ' . (int)$summary['allocations'] . ' &nbsp; <strong>Distinct staff:</strong> ' . (int)$summary['staff'] . ' &nbsp; <strong>Pickup:</strong> ' . (int)$summary['pickup'] . ' &nbsp; <strong>Drop:</strong> ' . (int)$summary['drops'] . ' &nbsp; <strong>Enabled:</strong> ' . (int)$summary['enabled'] . ' &nbsp; <strong>Disabled:</strong> ' . (int)$summary['disabled'] . '</div>';
    $o .= '<table><thead><tr>';
    foreach (cis_str_columns() as $c) $o .= '<th>' . $h($c) . '</th>';
    $o .= '</tr></thead><tbody>';
    $n = 0;
    foreach ($rows as $r) {
        $d = cis_str_display($r, $opts); $n++;
        $o .= '<tr><td>' . $n . '</td>';
        foreach (array('code', 'name', 'dept', 'desg', 'bus', 'stop', 'trip', 'pickup', 'drop', 'status') as $k) $o .= '<td>' . $h($d[$k]) . '</td>';
        $o .= '</tr>';
    }
    if ($n === 0) $o .= '<tr><td colspan="11">No transport allocations match the selected filters.</td></tr>';
    $o .= '</tbody></table></body></html>';
    return $o;
}
