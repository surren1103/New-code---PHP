<?PHP
/*
 * Available CL / EL / OD admin page (staff_cl_el.php): server-side rules.
 *
 * What the data is (read from staff_attendance.php, getAvailableLeave):
 *   staff_att_cl.comp_cl / comp_el / comp_od  = a manually entered OPENING balance (as of the cut-over date inside getAvailableLeave).
 *   The AVAILABLE balance is never stored: getAvailableLeave() calculates it from the policy (monthly accrual / yearly EL / max OD), this opening
 *   balance when one is set, and the leave actually taken (att_leave_request_more / att_defaulter_more, pending + approved only).
 *   A blank comp_x means "no manual override": the balance follows the policy.
 *
 * "Clear CL / EL / OD" = remove that ONE manual opening balance (set comp_x to blank). Nothing else is touched: not the other two columns, not
 * any leave request, attendance or payroll record. The previous value of every cleared employee is written to the audit log, so it can be restored.
 *
 * Safety rules implemented here: explicit scope (selected ids XOR the explicit all-staff operation, an empty list never means "all"),
 * every id validated against the active-staff list, a server-side preview that the execute step must match (single use), values re-checked
 * at execute time (a balance changed by someone else since the preview is skipped and reported), table lock instead of a transaction
 * (staff_att_cl is MyISAM: no transactions), prepared statements, CSRF token.
 */

if (!defined('CIS_CLEL_PAGE_SIZE')) define('CIS_CLEL_PAGE_SIZE', 50);
if (!defined('CIS_CLEL_ALL_PHRASE')) define('CIS_CLEL_ALL_PHRASE', 'CLEAR ALL STAFF');

/** leave type (as shown on the buttons) => column of staff_att_cl */
function cis_clel_types() { return array('CL' => 'comp_cl', 'EL' => 'comp_el', 'OD' => 'comp_od'); }

/* ------------------------------------------------------------------ CSRF */
function cis_clel_csrf_token()
{
    if (empty($_SESSION['cis_clel_csrf']) || !is_string($_SESSION['cis_clel_csrf'])) $_SESSION['cis_clel_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['cis_clel_csrf'];
}
function cis_clel_csrf_ok()
{
    $sent = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($sent) && $sent !== '' && !empty($_SESSION['cis_clel_csrf']) && is_string($_SESSION['cis_clel_csrf']) && hash_equals($_SESSION['cis_clel_csrf'], $sent);
}

/* ------------------------------------------------------------ staff list */
/** Same population as the page has always listed. */
function cis_clel_active_where() { return "del=1 AND (releaving_date > DATE(NOW()) OR releaving_date='0000-00-00')"; }

function cis_clel_active_count($db)
{
    $r = mysqli_query($db, 'SELECT COUNT(*) FROM staff_profile_tb WHERE ' . cis_clel_active_where());
    $x = $r ? mysqli_fetch_row($r) : array(0);
    return (int)$x[0];
}

function cis_clel_all_ids($db)
{
    $ids = array();
    $r = mysqli_query($db, 'SELECT id FROM staff_profile_tb WHERE ' . cis_clel_active_where() . ' ORDER BY staff_id ASC');
    while ($r && ($x = mysqli_fetch_row($r))) $ids[] = (int)$x[0];
    return $ids;
}

/**
 * Submitted staff ids -> array('ok'=>bool, 'ids'=>int[], 'invalid'=>mixed[], 'error'=>string).
 * Not an array / empty / any value that is not a positive integer id of an ACTIVE employee => not ok. Nothing is "fixed up" silently.
 */
function cis_clel_validate_ids($db, $raw)
{
    if (!is_array($raw) || count($raw) === 0) return array('ok' => false, 'ids' => array(), 'invalid' => array(), 'error' => 'No employee selected.');
    if (count($raw) > 5000) return array('ok' => false, 'ids' => array(), 'invalid' => array(), 'error' => 'Too many employees in one request.');
    $ids = array(); $invalid = array();
    foreach ($raw as $v) {
        if ((is_int($v) && $v > 0) || (is_string($v) && ctype_digit($v) && $v !== '' && strlen($v) <= 9 && (int)$v > 0)) $ids[(int)$v] = (int)$v;
        else $invalid[] = is_scalar($v) ? substr((string)$v, 0, 20) : 'non-scalar';
    }
    $ids = array_values($ids);
    if ($invalid) return array('ok' => false, 'ids' => array(), 'invalid' => $invalid, 'error' => 'Invalid employee id in the request.');
    $active = array();
    foreach (array_chunk($ids, 500) as $chunk) {
        $r = mysqli_query($db, 'SELECT id FROM staff_profile_tb WHERE ' . cis_clel_active_where() . ' AND id IN (' . implode(',', $chunk) . ')');
        while ($r && ($x = mysqli_fetch_row($r))) $active[(int)$x[0]] = true;
    }
    foreach ($ids as $id) if (!isset($active[$id])) $invalid[] = $id;
    if ($invalid) return array('ok' => false, 'ids' => array(), 'invalid' => $invalid, 'error' => 'Some employee ids are unknown or no longer active.');
    return array('ok' => true, 'ids' => $ids, 'invalid' => array(), 'error' => '');
}

/* ------------------------------------------------------- Category / Staff filter */
/*
 * Optional filter of the table (the same Category + Staff idea as Reports Month). It only NARROWS the list of employees shown:
 *   shown = active employees AND (in one of the chosen categories, when any) AND (ticked in the Staff filter, when any)
 * No category and no staff = the page exactly as it always was. The filter never creates a clear operation: the Clear buttons act on the
 * employees the administrator ticks in the table (explicit ids, previewed and confirmed) or on the separate explicit all-staff operation.
 * Every id from the browser is validated here: digits only, categories must exist, staff must be active and inside the chosen categories.
 */

/** Categories offered in the filter: the same source and order as Reports Month (categories that have active employees). */
function cis_clel_categories($db)
{
    $out = array();
    $r = mysqli_query($db, "SELECT DISTINCT(B.id), B.category_name FROM staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id WHERE A.del=1 AND (A.releaving_date > DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.category='Category' ORDER BY B.category_order ASC");
    while ($r && ($x = mysqli_fetch_row($r))) $out[(int)$x[0]] = (string)$x[1];
    return $out;
}

/** run a prepared statement (all placeholders typed by $types); returns the buffered result or null */
function cis_clel_run($db, $sql, $types, $params)
{
    $stmt = mysqli_prepare($db, $sql);
    if (!$stmt) return null;
    if ($params) mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    mysqli_stmt_close($stmt);
    return $res ?: null;
}

/** active employees of the chosen categories (all active employees when no category), staff-id order: array of array('id','code','name') */
function cis_clel_eligible($db, $cats)
{
    $sql = 'SELECT id, staff_id, staff_title, staff_initial, staff_name FROM staff_profile_tb WHERE ' . cis_clel_active_where();
    $params = array(); $types = '';
    if ($cats) { $sql .= ' AND job_category IN (' . implode(',', array_fill(0, count($cats), '?')) . ')'; $types = str_repeat('i', count($cats)); $params = array_values($cats); }
    $sql .= ' ORDER BY staff_id ASC, id ASC';
    $res = cis_clel_run($db, $sql, $types, $params);
    $rows = array();
    while ($res && ($x = mysqli_fetch_assoc($res))) {
        $title = trim((string)$x['staff_title']);
        $rows[] = array('id' => (int)$x['id'], 'code' => (string)$x['staff_id'], 'name' => trim(preg_replace('/\s+/', ' ', ($title !== '' ? $title . '.' : '') . ' ' . trim((string)$x['staff_initial']) . ' ' . trim((string)$x['staff_name']))));
    }
    return $rows;
}

/**
 * Raw filter input (category ids, staff ids) => array('active'=>bool, 'cats'=>int[], 'staff'=>int[], 'ignored'=>int, 'error'=>string, 'eligible'=>rows).
 *   'staff' is the restriction (empty = none); ticking every eligible employee is no restriction either.
 *   error => the filter is not usable: the page shows nothing rather than quietly listing everybody.
 */
function cis_clel_filter($db, $rawCat, $rawStaff)
{
    $f = array('active' => false, 'cats' => array(), 'staff' => array(), 'ignored' => 0, 'error' => '', 'eligible' => array());
    $bad = function ($m) use ($f) { $f['active'] = true; $f['error'] = $m; return $f; };
    if ($rawCat !== null && $rawCat !== '' && $rawCat !== array()) {
        if (!is_array($rawCat) || count($rawCat) > 500) return $bad('The category selection is not valid.');
        $known = cis_clel_categories($db);
        $cats = array();
        foreach ($rawCat as $v) {
            if (!is_string($v) && !is_int($v)) return $bad('The category selection is not valid.');
            $v = trim((string)$v);
            if ($v === '') continue;
            if (!ctype_digit($v) || strlen($v) > 9 || !isset($known[(int)$v])) return $bad('The selected category is not valid.');
            $cats[(int)$v] = (int)$v;
        }
        $f['cats'] = array_values($cats);
    }
    $f['eligible'] = cis_clel_eligible($db, $f['cats']);
    $want = array();
    if ($rawStaff !== null && $rawStaff !== '' && $rawStaff !== array()) {
        if (!is_array($rawStaff) || count($rawStaff) > 20000) return $bad('The staff selection is not valid.');
        foreach ($rawStaff as $v) {
            if (!is_string($v) && !is_int($v)) return $bad('The staff selection is not valid.');
            $v = trim((string)$v);
            if ($v === '') continue;
            if (!ctype_digit($v) || strlen($v) > 9 || (int)$v < 1) return $bad('The staff selection contains an invalid employee id.');
            $want[(int)$v] = true;
        }
    }
    $f['active'] = count($f['cats']) > 0;
    if ($want) {
        $ids = array();
        foreach ($f['eligible'] as $e) if (isset($want[$e['id']])) $ids[] = $e['id'];
        $f['ignored'] = count($want) - count($ids);
        if (!$ids) { $f['active'] = true; $f['error'] = 'None of the selected staff belong to the chosen category.'; return $f; }
        if (count($ids) < count($f['eligible'])) { $f['staff'] = $ids; $f['active'] = true; }
    }
    return $f;
}

/** SQL (prepared) for the table / the id list: where-clause, types and params for a validated filter */
function cis_clel_filter_where($f)
{
    $w = cis_clel_active_where(); $types = ''; $params = array();
    if ($f['cats']) { $w .= ' AND job_category IN (' . implode(',', array_fill(0, count($f['cats']), '?')) . ')'; $types .= str_repeat('i', count($f['cats'])); $params = array_merge($params, $f['cats']); }
    if ($f['staff']) { $w .= ' AND id IN (' . implode(',', array_fill(0, count($f['staff']), '?')) . ')'; $types .= str_repeat('i', count($f['staff'])); $params = array_merge($params, $f['staff']); }
    return array($w, $types, $params);
}

function cis_clel_filter_count($db, $f)
{
    list($w, $t, $p) = cis_clel_filter_where($f);
    $res = cis_clel_run($db, 'SELECT COUNT(*) FROM staff_profile_tb WHERE ' . $w, $t, $p);
    $x = $res ? mysqli_fetch_row($res) : array(0);
    return (int)$x[0];
}

function cis_clel_filter_rows($db, $f, $start, $limit)
{
    list($w, $t, $p) = cis_clel_filter_where($f);
    $res = cis_clel_run($db, 'SELECT * FROM staff_profile_tb WHERE ' . $w . ' ORDER BY staff_id ASC LIMIT ' . (int)$start . ',' . (int)$limit, $t, $p);
    $rows = array();
    while ($res && ($x = mysqli_fetch_assoc($res))) $rows[] = $x;
    return $rows;
}

/** every employee id the filter matches (the "select all matching the filter" list), staff-id order */
function cis_clel_filter_ids($db, $f)
{
    list($w, $t, $p) = cis_clel_filter_where($f);
    $res = cis_clel_run($db, 'SELECT id FROM staff_profile_tb WHERE ' . $w . ' ORDER BY staff_id ASC', $t, $p);
    $ids = array();
    while ($res && ($x = mysqli_fetch_row($res))) $ids[] = (int)$x[0];
    return $ids;
}

/** query string (urlencoded, ending in '&' when not empty) that keeps a validated filter across pages / redirects */
function cis_clel_filter_query($f)
{
    $q = array();
    foreach ($f['cats'] as $c) $q[] = 'cat%5B%5D=' . (int)$c;
    foreach ($f['staff'] as $s) $q[] = 'fs%5B%5D=' . (int)$s;
    return $q ? implode('&', $q) . '&' : '';
}

/* ----------------------------------------------------- opening balances */
/** staff pk => array('row_id'=>int|null, 'comp_cl'=>string, 'comp_el'=>string, 'comp_od'=>string, 'rows'=>int); the lowest-id active row wins - the same row
 *  the calculation reads (staff_attendance.php getAvailableLeave, ORDER BY id); 'rows' > 1 means duplicate active records (shown on the page, never merged). */
function cis_clel_overrides($db, $ids)
{
    $out = array();
    foreach (array_chunk(array_map('intval', $ids), 500) as $chunk) {
        if (!$chunk) continue;
        $r = mysqli_query($db, 'SELECT id, staff_id, comp_cl, comp_el, comp_od FROM staff_att_cl WHERE del=1 AND staff_id IN (' . implode(',', $chunk) . ') ORDER BY id ASC');
        while ($r && ($x = mysqli_fetch_assoc($r))) {
            $pk = (int)$x['staff_id'];
            if (!isset($out[$pk])) $out[$pk] = array('row_id' => (int)$x['id'], 'comp_cl' => (string)$x['comp_cl'], 'comp_el' => (string)$x['comp_el'], 'comp_od' => (string)$x['comp_od'], 'rows' => 1);
            else $out[$pk]['rows']++;
        }
    }
    return $out;
}

/** The balance an employee currently has, from the established calculation. Returns array('cl'=>..,'el'=>..,'od'=>..) of display strings; 'n/a' when it cannot be calculated. */
function cis_clel_available($st_id, $att_category, $as_of = null)
{
    $as_of = $as_of ?: date('Y-m-d');
    try {
        $lp = getLPTime($att_category);
        // the same figures the staff dashboard / mobile app show (getStaffLeaveBalance wraps getAvailableLeave); older code only has getAvailableLeave
        $b = function_exists('getStaffLeaveBalance') ? getStaffLeaveBalance($st_id, $as_of, $lp) : getAvailableLeave($st_id, $as_of, $lp);
    } catch (Throwable $e) {
        error_log('[CIS available CL] balance failed for staff ' . (int)$st_id . ': ' . $e->getMessage());
        return array('cl' => 'n/a', 'el' => 'n/a', 'od' => 'n/a');
    }
    $fmt = function ($v) {
        if ($v === 'Unlimited') return 'Unlimited';
        if ($v === null || $v === '' || !is_numeric($v)) return 'n/a';
        return rtrim(rtrim(number_format((float)$v, 2, '.', ''), '0'), '.');
    };
    return array('cl' => $fmt($b['a_cl'] ?? null), 'el' => $fmt($b['a_el'] ?? null), 'od' => $fmt($b['a_od'] ?? null));
}

/* ------------------------------------------------ manual edit (Save) */
/** blank, or a number up to 999.99 (column is varchar(5)) */
function cis_clel_valid_amount($v) { return is_string($v) && ($v === '' || (strlen($v) <= 5 && preg_match('/^\d{1,3}(\.\d{1,2})?$/', $v) === 1)); }

/* ---------------------------------------------------- clear: preview */
/**
 * What clearing $type for $ids would do, right now. Rows: pk, code, name, value (current opening balance or ''), row_id, will_change.
 * 'snapshot' (pk => value) is what the execute step must still find.
 */
function cis_clel_preview($db, $type, $ids)
{
    $types = cis_clel_types();
    if (!isset($types[$type])) return array('ok' => false, 'error' => 'Unknown leave type.');
    $col = $types[$type];
    $ov = cis_clel_overrides($db, $ids);
    $rows = array(); $snapshot = array(); $changing = 0;
    foreach (array_chunk(array_map('intval', $ids), 500) as $chunk) {
        $r = mysqli_query($db, 'SELECT id, staff_id, staff_title, staff_initial, staff_name FROM staff_profile_tb WHERE id IN (' . implode(',', $chunk) . ') ORDER BY staff_id ASC');
        while ($r && ($x = mysqli_fetch_assoc($r))) {
            $pk = (int)$x['id'];
            $val = isset($ov[$pk]) ? $ov[$pk][$col] : '';
            $will = ($val !== '');
            if ($will) $changing++;
            $snapshot[$pk] = $val;
            $rows[] = array('pk' => $pk, 'code' => $x['staff_id'], 'name' => trim($x['staff_title'] . ' ' . $x['staff_initial'] . ' ' . $x['staff_name']), 'value' => $val, 'row_id' => $ov[$pk]['row_id'] ?? null, 'will_change' => $will);
        }
    }
    return array('ok' => true, 'type' => $type, 'column' => $col, 'rows' => $rows, 'snapshot' => $snapshot, 'requested' => count($ids), 'changing' => $changing, 'unchanged' => count($rows) - $changing);
}

/* ------------------------------------------------------------ bulk-fill of an opening-balance column */
/*
 * Bulk-fill copies ONE value into ONE opening-balance column (comp_cl, comp_el or comp_od) of many employees. In the browser it only fills form fields; nothing is
 * written until Save. For employees that are not on the current page the browser stages the fill and Save submits it as one JSON field ("bulk_json"):
 *   {col, val, scope: filter|system, total, items: [[staff pk, value of that column when the fill was prepared], ...]}
 * Save then applies, per employee under the table lock and only for the ONE column: update guarded by the prepared value (a column changed by someone
 * else meanwhile is skipped and reported); an employee without a record gets one (Save already did that for a typed value) only if there still is none.
 */

/** column of an opening-balance leave type ('CL' => 'comp_cl'), or null */
function cis_clel_col_of($type) { $t = cis_clel_types(); return isset($t[$type]) ? $t[$type] : null; }

/**
 * The staged items of a scope: array('ids'=>int[] , 'items'=>[[pk, old], ...], 'with_record'=>n, 'without_record'=>n). Read-only, prepared statements.
 * $filter = a validated filter (cis_clel_filter) for scope 'filter'; scope 'system' = every active employee.
 */
function cis_clel_bulk_items($db, $col, $scope, $filter)
{
    $ids = $scope === 'system' ? cis_clel_all_ids($db) : cis_clel_filter_ids($db, $filter);
    $ov = cis_clel_overrides($db, $ids);
    $items = array(); $with = 0;
    foreach ($ids as $pk) {
        $old = isset($ov[$pk]) ? $ov[$pk][$col] : '';
        if (isset($ov[$pk])) $with++;
        $items[] = array($pk, $old);
    }
    return array('ids' => $ids, 'items' => $items, 'with_record' => $with, 'without_record' => count($ids) - $with);
}

/**
 * Validates the staged bulk-fill submitted with Save. Returns array('ok'=>bool, 'error'=>string, 'bulk'=>array|null).
 * Everything the browser sends is re-checked: column whitelist, value rule, ids positive integers of ACTIVE employees, scope inside the page's filter
 * (filter scope) or the explicit acknowledgement + the exact current employee total (system scope).
 */
function cis_clel_bulk_parse($db, $json, $post)
{
    $fail = function ($m) { return array('ok' => false, 'error' => $m, 'bulk' => null); };
    if (!is_string($json) || $json === '') return array('ok' => true, 'error' => '', 'bulk' => null);
    if (strlen($json) > 400000) return $fail('The bulk fill is too large.');
    $d = json_decode($json, true);
    if (!is_array($d)) return $fail('The bulk fill is not valid.');
    $cols = cis_clel_types();
    if (!is_string($d['col'] ?? null) || !in_array($d['col'], $cols, true)) return $fail('The bulk fill names an unknown column.');
    $val = $d['val'] ?? null;
    if (!is_string($val)) return $fail('The bulk-fill value is not valid.');
    $val = trim($val);
    if (!cis_clel_valid_amount($val)) return $fail('The bulk-fill value is not a number up to 999.99 (or blank).');
    $scope = $d['scope'] ?? '';
    if (!in_array($scope, array('filter', 'system'), true)) return $fail('The bulk fill has no valid scope.');
    $items = $d['items'] ?? null;
    if (!is_array($items) || count($items) === 0 || count($items) > 5000) return $fail('The bulk fill has no employees (or too many).');
    $pairs = array(); $raw = array();
    foreach ($items as $it) {
        if (!is_array($it) || count($it) !== 2) return $fail('The bulk fill contains an invalid entry.');
        list($pk, $old) = array_values($it);
        if (!((is_int($pk) && $pk > 0) || (is_string($pk) && ctype_digit($pk) && strlen($pk) <= 9 && (int)$pk > 0))) return $fail('The bulk fill contains an invalid employee id.');
        if (!is_string($old) || !cis_clel_valid_amount(trim($old))) return $fail('The bulk fill contains an invalid previous value.');
        $pairs[(int)$pk] = trim($old);
        $raw[] = (string)(int)$pk;
    }
    $v = cis_clel_validate_ids($db, array_values(array_unique($raw)));
    if (!$v['ok']) return $fail('The bulk fill names employees that are unknown or no longer active.');
    if ($scope === 'filter') {
        $pf = cis_clel_filter($db, $post['f_cat'] ?? null, $post['f_fs'] ?? null);
        if ($pf['error'] !== '') return $fail('The filter is not valid: ' . $pf['error']);
        if (!$pf['active']) return $fail('The bulk fill was prepared for a filter that is no longer active.');
        $inside = array_flip(cis_clel_filter_ids($db, $pf));
        foreach ($pairs as $pk => $_) if (!isset($inside[$pk])) return $fail('The bulk fill includes employees outside the current filter.');
    } else {
        if (($post['bulk_ack'] ?? '') !== '1') return $fail('Filling the entire system was not confirmed.');
        if ((int)($d['total'] ?? -1) !== cis_clel_active_count($db)) return $fail('The number of active employees changed since the bulk fill was prepared. Prepare it again.');
    }
    return array('ok' => true, 'error' => '', 'bulk' => array('col' => $d['col'], 'val' => $val, 'scope' => $scope, 'pairs' => $pairs));
}

/**
 * Applies a validated bulk fill to the employees that are NOT on the saved page ($skip = pk => true). Call it inside the LOCK TABLES staff_att_cl block
 * (it touches only that table). Returns array('saved'=>[pk=>'old->new'], 'created'=>int, 'skipped'=>int, 'problems'=>string[]).
 */
function cis_clel_apply_bulk($db, $bulk, $skip, $user, $ip, $now)
{
    $col = $bulk['col'];
    $out = array('saved' => array(), 'created' => 0, 'skipped' => 0, 'problems' => array());
    $pks = array();
    foreach ($bulk['pairs'] as $pk => $old) if (!isset($skip[$pk])) $pks[] = $pk;
    if (!$pks) return $out;
    $ov = cis_clel_overrides($db, $pks);
    $upd = mysqli_prepare($db, "UPDATE staff_att_cl SET $col=?, updated_dt=?, updated_ip=?, updated_by=? WHERE id=? AND staff_id=? AND del=1 AND $col=?");
    $ins = mysqli_prepare($db, "INSERT INTO staff_att_cl(staff_id, $col, created_dt, created_ip, created_by, updated_dt, updated_ip, updated_by) VALUES (?,?,?,?,?,?,?,?)");
    foreach ($pks as $pk) {
        $old = $bulk['pairs'][$pk];
        if (isset($ov[$pk])) {
            $cur = $ov[$pk][$col];
            if ($cur === $bulk['val']) { $out['skipped']++; continue; }
            if ($cur !== $old) { $out['problems'][] = 'staff #' . $pk . ': changed by someone else meanwhile - not filled'; continue; }
            $rid = (int)$ov[$pk]['row_id'];
            mysqli_stmt_bind_param($upd, 'ssssiis', $bulk['val'], $now, $ip, $user, $rid, $pk, $old);
            mysqli_stmt_execute($upd);
            if (mysqli_stmt_affected_rows($upd) >= 1) $out['saved'][$pk] = $old . '->' . $bulk['val'];
            else $out['problems'][] = 'staff #' . $pk . ': changed by someone else meanwhile - not filled';
        } else {
            if ($old !== '') { $out['problems'][] = 'staff #' . $pk . ': the record was removed meanwhile - not filled'; continue; }
            if ($bulk['val'] === '') { $out['skipped']++; continue; }       // a blank value for an employee without a record is nothing to store
            mysqli_stmt_bind_param($ins, 'isssssss', $pk, $bulk['val'], $now, $ip, $user, $now, $ip, $user);
            mysqli_stmt_execute($ins);
            $out['saved'][$pk] = 'new->' . $bulk['val'];
            $out['created']++;
        }
    }
    mysqli_stmt_close($upd); mysqli_stmt_close($ins);
    return $out;
}

/* ----------------------------------------------------- scope of an operation */
/**
 * The employees an operation acts on, from the submitted request: array('ok','error','ids','scope','filter').
 *   scope=selected : the ticked ids (empty / missing / invalid / inactive => error, never "all"), and when the page was filtered every ticked employee must be inside that filter
 *   scope=all      : the explicit all-staff operation, only when $allowAll (the server builds the list, never the browser)
 */
function cis_clel_scope_from_post($db, $post, $allowAll = true)
{
    $fail = function ($m) { return array('ok' => false, 'error' => $m, 'ids' => array(), 'scope' => '', 'filter' => null); };
    $scope = $post['scope'] ?? '';
    if ($scope === 'all') {
        if (!$allowAll) return $fail('This action works only on employees you select in the table; it is not available for all staff.');
        $ids = cis_clel_all_ids($db);
        if (count($ids) == 0) return $fail('There are no active employees.');
        return array('ok' => true, 'error' => '', 'ids' => $ids, 'scope' => 'all', 'filter' => null);
    }
    if ($scope === 'selected') {
        $v = cis_clel_validate_ids($db, $post['staff'] ?? null);
        if (!$v['ok']) return $fail($v['error']);
        $pf = cis_clel_filter($db, $post['f_cat'] ?? null, $post['f_fs'] ?? null);
        if ($pf['error'] !== '') return $fail('The filter is not valid: ' . $pf['error']);
        if ($pf['active']) {
            $inside = array_flip(cis_clel_filter_ids($db, $pf));
            foreach ($v['ids'] as $one) if (!isset($inside[$one])) return $fail('Some selected employees are outside the current filter. Reload the page and select again.');
        }
        return array('ok' => true, 'error' => '', 'ids' => $v['ids'], 'scope' => 'selected', 'filter' => $pf);
    }
    return $fail('Choose the employees first.');
}

/* ------------------------------------------------- reset opening balances to zero */
/*
 * "Reset to Zero" stores an explicit 0 in comp_cl, comp_el and comp_od of an employee's EXISTING staff_att_cl record (an opening balance of zero,
 * which is different from Clear, which removes the override so the balance follows the policy). A missing record is never created (that employee
 * is reported as not processed). Only staff_att_cl is written; leave requests, attendance and payroll are never touched.
 */
function cis_clel_zero_triple() { return array('0', '0', '0'); }

/** What a reset would do right now. rows: pk, code, name, cl, el, od, will_change; no_record: employees without a record; snapshot: pk => array(cl, el, od) of the existing records */
function cis_clel_reset_preview($db, $ids)
{
    $ov = cis_clel_overrides($db, $ids);
    $rows = array(); $none = array(); $snapshot = array(); $changing = 0;
    foreach (array_chunk(array_map('intval', $ids), 500) as $chunk) {
        $r = mysqli_query($db, 'SELECT id, staff_id, staff_title, staff_initial, staff_name FROM staff_profile_tb WHERE id IN (' . implode(',', $chunk) . ') ORDER BY staff_id ASC');
        while ($r && ($x = mysqli_fetch_assoc($r))) {
            $pk = (int)$x['id'];
            $name = trim($x['staff_title'] . ' ' . $x['staff_initial'] . ' ' . $x['staff_name']);
            if (!isset($ov[$pk])) { $none[] = array('pk' => $pk, 'code' => $x['staff_id'], 'name' => $name); continue; }
            $t = array($ov[$pk]['comp_cl'], $ov[$pk]['comp_el'], $ov[$pk]['comp_od']);
            $will = ($t !== cis_clel_zero_triple());
            if ($will) $changing++;
            $snapshot[$pk] = $t;
            $rows[] = array('pk' => $pk, 'code' => $x['staff_id'], 'name' => $name, 'cl' => $t[0], 'el' => $t[1], 'od' => $t[2], 'will_change' => $will);
        }
    }
    return array('ok' => true, 'type' => 'ZERO', 'rows' => $rows, 'no_record' => $none, 'snapshot' => $snapshot, 'requested' => count($ids), 'changing' => $changing, 'unchanged' => count($rows) - $changing);
}

/**
 * Applies a previewed reset. Per employee, under a table lock:
 *   - outside the (re-checked) filter / not allowed any more => failed (skipped, never widened)
 *   - record gone                                           => failed (a record is never created here)
 *   - values differ from the preview                        => failed 'changed by someone else since the preview'
 *   - already 0/0/0                                         => unchanged
 *   - otherwise UPDATE ... WHERE id=? AND comp_cl=? AND comp_el=? AND comp_od=? (guarded)
 * A database error stops the run: employees already reset stay reset (MyISAM cannot roll back) and are reported, the rest are reported as failed.
 * $allowed: null (no filter) or array(pk => true) of the employees the filter still contains.
 */
function cis_clel_apply_reset($db, $snapshot, $allowed, $user, $ip, $now)
{
    $res = array('requested' => count($snapshot), 'reset' => array(), 'unchanged' => array(), 'failed' => array(), 'error' => '');
    $pks = array_map('intval', array_keys($snapshot));
    $locked = false;
    try {
        mysqli_query($db, 'LOCK TABLES staff_att_cl WRITE');
        $locked = true;
        $ov = cis_clel_overrides($db, $pks);
        $upd = mysqli_prepare($db, "UPDATE staff_att_cl SET comp_cl='0', comp_el='0', comp_od='0', updated_dt=?, updated_ip=?, updated_by=? WHERE id=? AND staff_id=? AND del=1 AND comp_cl=? AND comp_el=? AND comp_od=?");
        foreach ($pks as $i => $pk) {
            if ($allowed !== null && !isset($allowed[$pk])) { $res['failed'][$pk] = 'outside the filter since the preview - skipped'; continue; }
            if (!isset($ov[$pk])) { $res['failed'][$pk] = 'the record no longer exists (not created)'; continue; }
            $seen = $snapshot[$pk];
            $cur = array($ov[$pk]['comp_cl'], $ov[$pk]['comp_el'], $ov[$pk]['comp_od']);
            if ($cur !== $seen) { $res['failed'][$pk] = 'changed by someone else since the preview (now ' . implode('/', $cur) . ', previewed ' . implode('/', $seen) . ')'; continue; }
            if ($cur === cis_clel_zero_triple()) { $res['unchanged'][] = $pk; continue; }
            try {
                $rid = (int)$ov[$pk]['row_id'];
                mysqli_stmt_bind_param($upd, 'sssiisss', $now, $ip, $user, $rid, $pk, $cur[0], $cur[1], $cur[2]);
                mysqli_stmt_execute($upd);
                if (mysqli_stmt_affected_rows($upd) >= 1) $res['reset'][$pk] = $cur;
                else $res['failed'][$pk] = 'not reset (value changed meanwhile)';
            } catch (Throwable $e) {
                error_log('[CIS available CL] reset failed for staff ' . $pk . ': ' . $e->getMessage());
                $res['error'] = 'Database error while resetting; the run was stopped.';
                $res['failed'][$pk] = 'database error';
                foreach (array_slice($pks, $i + 1) as $rest) $res['failed'][$rest] = 'not processed (run stopped after a database error)';
                break;
            }
        }
        mysqli_stmt_close($upd);
    } catch (Throwable $e) {
        error_log('[CIS available CL] reset aborted: ' . $e->getMessage());
        $res['error'] = 'Database error; nothing further was changed.';
        foreach ($pks as $pk) if (!isset($res['reset'][$pk]) && !in_array($pk, $res['unchanged'], true) && !isset($res['failed'][$pk])) $res['failed'][$pk] = 'not processed (database error)';
    } finally {
        if ($locked) { try { mysqli_query($db, 'UNLOCK TABLES'); } catch (Throwable $e) { /* connection ends the lock anyway */ } }
    }
    return $res;
}

/** audit text: the previous cl/el/od of every reset employee, so each can be restored */
function cis_clel_reset_audit_text($scope, $res, $notCreated)
{
    $done = array(); foreach ($res['reset'] as $pk => $prev) $done[] = $pk . ':' . implode('/', $prev);
    $failed = array(); foreach ($res['failed'] as $pk => $why) $failed[] = $pk . ':' . $why;
    $t = 'Reset to zero scope=' . $scope . ' requested=' . $res['requested'] . ' reset=' . count($res['reset']) . ' unchanged=' . count($res['unchanged']) . ' failed=' . count($res['failed']) . ' no_record_not_created=' . count($notCreated)
        . ' reset_previous_values[staff_pk:cl/el/od]=' . implode(',', $done) . ($failed ? ' failed[staff_pk:reason]=' . implode(' | ', $failed) : '') . ($res['error'] ? ' error=' . $res['error'] : '');
    return substr($t, 0, 60000);
}

/** Single-use preview tokens, kept only in the admin's own session (15 minutes, at most 5 open). $extra: more facts the execute step needs (operation, filter). */
function cis_clel_store_preview($scope, $prev, $extra = array())
{
    $now = time();
    $all = is_array($_SESSION['cis_clel_previews'] ?? null) ? $_SESSION['cis_clel_previews'] : array();
    foreach ($all as $k => $p) if (($p['t'] ?? 0) < $now - 900) unset($all[$k]);
    while (count($all) >= 5) array_shift($all);
    $token = bin2hex(random_bytes(16));
    $all[$token] = array('t' => $now, 'scope' => $scope, 'type' => $prev['type'], 'snapshot' => $prev['snapshot'], 'op' => 'clear') + $extra;
    if (isset($extra['op'])) $all[$token]['op'] = $extra['op'];
    $_SESSION['cis_clel_previews'] = $all;
    return $token;
}
/** Returns the stored preview and removes it (a second use of the same token finds nothing => duplicate submissions do nothing). */
function cis_clel_take_preview($token)
{
    if (!is_string($token) || !preg_match('/^[0-9a-f]{32}$/', $token)) return null;
    $all = is_array($_SESSION['cis_clel_previews'] ?? null) ? $_SESSION['cis_clel_previews'] : array();
    if (!isset($all[$token])) return null;
    $p = $all[$token];
    unset($all[$token]);
    $_SESSION['cis_clel_previews'] = $all;
    return (($p['t'] ?? 0) >= time() - 900) ? $p : null;
}

/* ----------------------------------------------------- clear: execute */
/**
 * Clears ONE column for the employees in $snapshot (pk => value seen in the preview). Per employee, under a table lock:
 *   - no manual value any more            => 'unchanged' (nothing to clear)
 *   - value differs from the preview      => 'failed: changed by someone else since the preview' (left as it is)
 *   - otherwise UPDATE ... WHERE id=? AND comp_x=<previewed value>   (guards against a concurrent change)
 * A database error stops the run: employees already cleared stay cleared (MyISAM cannot roll back) and are reported, the rest are reported as failed.
 */
function cis_clel_apply($db, $type, $snapshot, $user, $ip, $now)
{
    $types = cis_clel_types();
    $res = array('requested' => count($snapshot), 'cleared' => array(), 'unchanged' => array(), 'failed' => array(), 'error' => '');
    if (!isset($types[$type])) { $res['error'] = 'Unknown leave type.'; return $res; }
    $col = $types[$type];
    $pks = array_map('intval', array_keys($snapshot));
    $locked = false;
    try {
        mysqli_query($db, 'LOCK TABLES staff_att_cl WRITE');
        $locked = true;
        $ov = cis_clel_overrides($db, $pks);
        $upd = mysqli_prepare($db, "UPDATE staff_att_cl SET $col='', updated_dt=?, updated_ip=?, updated_by=? WHERE del=1 AND staff_id=? AND $col=?");
        foreach ($pks as $i => $pk) {
            $seen = (string)$snapshot[$pk];
            $cur = isset($ov[$pk]) ? $ov[$pk][$col] : '';
            if ($cur === '' && $seen === '') { $res['unchanged'][] = $pk; continue; }
            if ($cur !== $seen) { $res['failed'][$pk] = 'changed by someone else since the preview (now ' . ($cur === '' ? 'blank' : $cur) . ', previewed ' . ($seen === '' ? 'blank' : $seen) . ')'; continue; }
            try {
                mysqli_stmt_bind_param($upd, 'sssis', $now, $ip, $user, $pk, $cur);
                mysqli_stmt_execute($upd);
                if (mysqli_stmt_affected_rows($upd) >= 1) $res['cleared'][$pk] = $cur;
                else $res['failed'][$pk] = 'not cleared (value changed meanwhile)';
            } catch (Throwable $e) {
                error_log('[CIS available CL] clear failed for staff ' . $pk . ': ' . $e->getMessage());
                $res['error'] = 'Database error while clearing; the run was stopped.';
                $res['failed'][$pk] = 'database error';
                foreach (array_slice($pks, $i + 1) as $rest) $res['failed'][$rest] = 'not processed (run stopped after a database error)';
                break;
            }
        }
        mysqli_stmt_close($upd);
    } catch (Throwable $e) {
        error_log('[CIS available CL] clear aborted: ' . $e->getMessage());
        $res['error'] = 'Database error; nothing further was changed.';
        foreach ($pks as $pk) if (!isset($res['cleared'][$pk]) && !in_array($pk, $res['unchanged'], true) && !isset($res['failed'][$pk])) $res['failed'][$pk] = 'not processed (database error)';
    } finally {
        if ($locked) { try { mysqli_query($db, 'UNLOCK TABLES'); } catch (Throwable $e) { /* connection ends the lock anyway */ } }
    }
    return $res;
}

/** One-line audit text: who/what is added by insert_log itself (user, time, ip, page). Previous values of cleared employees make a restore possible. */
function cis_clel_audit_text($op, $type, $scope, $res)
{
    $cleared = array(); foreach ($res['cleared'] as $pk => $prev) $cleared[] = $pk . ':' . $prev;
    $failed = array(); foreach ($res['failed'] as $pk => $why) $failed[] = $pk . ':' . $why;
    $t = $op . ' type=' . $type . ' scope=' . $scope . ' requested=' . $res['requested'] . ' cleared=' . count($res['cleared']) . ' unchanged=' . count($res['unchanged']) . ' failed=' . count($res['failed'])
        . ' cleared_previous_values[staff_pk:value]=' . implode(',', $cleared) . ($failed ? ' failed[staff_pk:reason]=' . implode(' | ', $failed) : '') . ($res['error'] ? ' error=' . $res['error'] : '');
    return substr($t, 0, 60000);
}

function cis_clel_alert($kind, $html)
{
    $cls = $kind === 'ok' ? 'alert alert-success fade in' : ($kind === 'warn' ? 'alert alert-warning fade in' : 'alert alert-danger fade in');
    return '<div class="' . $cls . '"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>' . $html . '</div>';
}
