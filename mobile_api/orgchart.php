<?PHP
/*
 * Organization chart for the mobile apps, built from the same tables as the web chart
 * (web_positions_level / web_positions_dlevel; node key = "<department id>___<designation id>",
 * level_head = the parent's node key). Loaded lazily:
 *   (none)                 -> root nodes
 *   ?parent=KEY            -> children of one node
 *   ?members=KEY&page=N    -> employees holding that department/designation (50 per page)
 *   ?q=text                -> matching nodes (department / designation) and employees
 *   ?issues=1              -> data-quality report (admin with org-chart permission only)
 * Staff get name / designation / department / photo only. Admins additionally get the staff id.
 */
require __DIR__ . '/_bootstrap.php';
$role = api_require_login();
if ($role === 'admin' && !api_admin_can('org_structure.php')) api_error(403, 'forbidden', 'You do not have access to the organization chart.');
$is_admin = ($role === 'admin');
$now = api_now();
$today = substr($now, 0, 10);
const PAGE_SIZE = 50;

function key_ok($k) { return is_string($k) && preg_match('/^\d{1,9}___\d{1,9}$/', $k); }

$dept = array(); foreach (api_rows('SELECT id, name FROM staff_dept_master WHERE del=1') as $r) $dept[(int)$r['id']] = stripslashes($r['name']);
$desg = array(); foreach (api_rows('SELECT id, name FROM staff_desg_master WHERE del=1') as $r) $desg[(int)$r['id']] = stripslashes($r['name']);

/** All active nodes: key => array(level_order, head). Duplicates keep the first (lowest level) and are reported by ?issues. */
$nodes = array(); $dups = array();
foreach (api_rows('SELECT d.level_desc, d.level_head, l.level_order FROM web_positions_dlevel d INNER JOIN web_positions_level l ON l.id=d.level_id WHERE d.del=1 AND l.del=1 ORDER BY l.level_order ASC, d.id ASC') as $r) {
    $k = $r['level_desc'];
    if (!key_ok($k)) continue;
    if (isset($nodes[$k])) { $dups[$k][] = $r['level_head']; continue; }
    $nodes[$k] = array('head' => $r['level_head'], 'order' => (int)$r['level_order']);
}

function member_where_sql() { return 'A.del=1 AND B.del=1 AND B.is_academic=1 AND (A.releaving_date="0000-00-00" OR A.releaving_date>?) AND B.from_date<=? AND (B.to_date>=? OR B.to_date="0000-00-00")'; }

function count_members($k, $today)
{
    list($d, $g) = array_map('intval', explode('___', $k));
    $r = api_rows('SELECT COUNT(DISTINCT A.id) AS c FROM staff_profile_tb A INNER JOIN staff_designation_tb B ON A.id=B.staff_id WHERE ' . member_where_sql() . ' AND B.department=? AND B.designation=?', 'sssii', array($today, $today, $today, $d, $g));
    return (int)$r[0]['c'];
}

function node_json($k, $nodes, $dept, $desg, $today)
{
    list($d, $g) = array_map('intval', explode('___', $k));
    $kids = 0;
    foreach ($nodes as $nk => $n) if ($n['head'] === $k && $nk !== $k) $kids++;
    return array('key' => $k, 'department' => $dept[$d] ?? ('Department ' . $d), 'designation' => $desg[$g] ?? ('Designation ' . $g),
        'level' => $nodes[$k]['order'], 'child_count' => $kids, 'member_count' => count_members($k, $today));
}

function member_json($r, $dept, $desg, $is_admin)
{
    $o = array('pid' => (int)$r['id'],
        'name' => trim(trim($r['staff_title']) . ' ' . trim($r['staff_name']) . ' ' . trim($r['staff_initial'])),
        'designation' => $desg[(int)$r['designation']] ?? '', 'department' => $dept[(int)$r['department']] ?? '',
        'has_photo' => is_file(dirname(__DIR__) . '/files/staff_idcard/' . basename((string)$r['staff_id']) . '.png'));
    if ($is_admin) $o['staff_id'] = $r['staff_id'];
    return $o;
}

if (isset($_GET['issues'])) {
    if (!$is_admin) api_error(403, 'forbidden', 'Administrators only.');
    $issues = array('orphan_parent' => array(), 'duplicate_node' => array(), 'cycle' => array(), 'unknown_department_or_designation' => array(), 'self_parent' => array());
    foreach ($nodes as $k => $n) {
        list($d, $g) = array_map('intval', explode('___', $k));
        if (!isset($dept[$d]) || !isset($desg[$g])) $issues['unknown_department_or_designation'][] = $k;
        if ($n['head'] === $k) $issues['self_parent'][] = $k;
        elseif ($n['head'] !== '' && !isset($nodes[$n['head']])) $issues['orphan_parent'][] = array('node' => $k, 'missing_parent' => $n['head']);
        $seen = array($k => true); $cur = $n['head'];
        while ($cur !== '' && isset($nodes[$cur])) { if (isset($seen[$cur])) { $issues['cycle'][] = $k; break; } $seen[$cur] = true; $cur = $nodes[$cur]['head']; }
    }
    foreach ($dups as $k => $heads) $issues['duplicate_node'][] = array('node' => $k, 'extra_rows' => count($heads));
    api_out(array('ok' => true, 'node_count' => count($nodes), 'issues' => $issues));
}

if (isset($_GET['members'])) {
    $k = $_GET['members'];
    if (!key_ok($k) || !isset($nodes[$k])) api_error(404, 'not_found', 'Unknown node.');
    list($d, $g) = array_map('intval', explode('___', $k));
    $page = api_page();
    $rows = api_rows('SELECT DISTINCT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial, B.department, B.designation FROM staff_profile_tb A INNER JOIN staff_designation_tb B ON A.id=B.staff_id WHERE ' . member_where_sql() . ' AND B.department=? AND B.designation=? ORDER BY A.staff_name ASC, A.id ASC LIMIT ' . (PAGE_SIZE + 1) . ' OFFSET ' . ($page * PAGE_SIZE), 'sssii', array($today, $today, $today, $d, $g));
    $more = count($rows) > PAGE_SIZE;
    $rows = array_slice($rows, 0, PAGE_SIZE);
    $out = array(); foreach ($rows as $r) $out[] = member_json($r, $dept, $desg, $is_admin);
    api_out(array('ok' => true, 'node' => $k, 'page' => $page, 'has_more' => $more, 'members' => $out));
}

if (isset($_GET['q'])) {
    $q = trim((string)$_GET['q']);
    if (mb_strlen($q) < 2) api_error(422, 'query_too_short', 'Enter at least 2 characters.');
    $q = mb_substr($q, 0, 60);
    $ql = mb_strtolower($q);
    $hit = array();
    foreach ($nodes as $k => $n) {
        list($d, $g) = array_map('intval', explode('___', $k));
        if (mb_stripos($dept[$d] ?? '', $ql) !== false || mb_stripos($desg[$g] ?? '', $ql) !== false) { $hit[] = node_json($k, $nodes, $dept, $desg, $today); if (count($hit) >= 20) break; }
    }
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $rows = api_rows('SELECT DISTINCT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial, B.department, B.designation FROM staff_profile_tb A INNER JOIN staff_designation_tb B ON A.id=B.staff_id WHERE ' . member_where_sql() . ' AND A.staff_name LIKE ? ORDER BY A.staff_name ASC LIMIT 20', 'ssss', array($today, $today, $today, $like));
    $emps = array(); foreach ($rows as $r) $emps[] = member_json($r, $dept, $desg, $is_admin);
    api_out(array('ok' => true, 'nodes' => $hit, 'members' => $emps));
}

if (isset($_GET['parent'])) {
    $p = $_GET['parent'];
    if (!key_ok($p) || !isset($nodes[$p])) api_error(404, 'not_found', 'Unknown node.');
    $kids = array();
    foreach ($nodes as $k => $n) if ($n['head'] === $p && $k !== $p) $kids[] = node_json($k, $nodes, $dept, $desg, $today);
    api_out(array('ok' => true, 'parent' => $p, 'children' => $kids));
}

// roots: nodes without a parent. Nodes whose parent is missing are NOT silently promoted (see ?issues=1).
$roots = array();
foreach ($nodes as $k => $n) if ($n['head'] === '') $roots[] = node_json($k, $nodes, $dept, $desg, $today);
api_out(array('ok' => true, 'organization' => (string)($GLOBALS['bs_institution_name'] ?? ''), 'configured' => count($nodes) > 0, 'roots' => $roots));
