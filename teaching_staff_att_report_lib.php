<?PHP
/*
 * Reports Month (teaching_staff_att_report.php): the optional "Staff" filter.
 *
 * How the report picks employees (unchanged): active in the date range (joined on/before the end date, not relieved on/before the start date)
 * AND in one of the chosen categories (staff_profile_tb.job_category). The Staff filter only NARROWS that set:
 *   selected staff = (chosen categories AND date range) AND (ticked employees)
 * so a ticked employee who is not in the chosen categories / date range is left out (and the user is told), never added.
 * Nothing ticked, or every eligible employee ticked ("select all"), means no narrowing: exactly the report as it always was.
 * Submitted ids are strictly validated (digits only; anything else refuses the request) and looked up with prepared statements.
 */

/** category ids from the submitted list: digits only, unique (the old code pasted the raw text into SQL) */
function cis_tsar_category_ids($raw)
{
    $out = array();
    foreach ((array)$raw as $v) {
        $v = trim((string)$v);
        if ($v !== '' && ctype_digit($v) && strlen($v) <= 9) $out[(int)$v] = (int)$v;
    }
    return array_values($out);
}

/** 'dd-mm-yyyy' (or anything strtotime reads, as the report always did) => 'Y-m-d', or null */
function cis_tsar_date($s)
{
    $ts = strtotime((string)$s);
    return $ts ? date('Y-m-d', $ts) : null;
}

/** Employees the report would list for these categories and dates, in staff-id order: array of array('id'=>int,'code'=>string,'name'=>string). */
function cis_tsar_eligible($db, $cats, $from_ymd, $to_ymd)
{
    $cats = cis_tsar_category_ids($cats);
    if (!$cats || !$from_ymd || !$to_ymd) return array();
    $in = implode(',', array_fill(0, count($cats), '?'));
    $sql = "SELECT id, staff_id, staff_title, staff_initial, staff_name FROM staff_profile_tb
             WHERE del=1 AND (joined_date='0000-00-00' OR joined_date<=?) AND (releaving_date='0000-00-00' OR releaving_date>?) AND job_category IN ($in)
             ORDER BY staff_id ASC, id ASC";
    $stmt = mysqli_prepare($db, $sql);
    $types = 'ss' . str_repeat('i', count($cats));
    $params = array_merge(array($to_ymd, $from_ymd), $cats);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $rows = array();
    while ($res && ($x = mysqli_fetch_assoc($res))) {
        $name = trim(trim((string)$x['staff_title']) . ' ' . trim((string)$x['staff_initial']) . ' ' . trim((string)$x['staff_name']));
        $rows[] = array('id' => (int)$x['id'], 'code' => (string)$x['staff_id'], 'name' => $name);
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

/**
 * Submitted staff ids + the eligible employees => array('restrict'=>bool, 'ids'=>int[], 'ignored'=>int, 'error'=>string).
 *   null / empty list                          => restrict=false (the report as before)
 *   not a list, or any non-numeric / absurd id => error (the report is not generated)
 *   ids all inside the eligible set and equal to it (select all) => restrict=false
 *   ids outside the eligible set               => left out, counted in 'ignored'; nothing left => error
 */
function cis_tsar_parse_selection($raw, $eligible)
{
    $none = array('restrict' => false, 'ids' => array(), 'ignored' => 0, 'error' => '');
    if ($raw === null || $raw === '' || $raw === array()) return $none;
    if (!is_array($raw)) return array('restrict' => false, 'ids' => array(), 'ignored' => 0, 'error' => 'The staff selection is not valid.');
    if (count($raw) > 20000) return array('restrict' => false, 'ids' => array(), 'ignored' => 0, 'error' => 'Too many staff in the selection.');
    $want = array();
    foreach ($raw as $v) {
        if (!is_string($v) && !is_int($v)) return array('restrict' => false, 'ids' => array(), 'ignored' => 0, 'error' => 'The staff selection contains an invalid value.');
        $v = trim((string)$v);
        if ($v === '' ) continue;
        if (!ctype_digit($v) || strlen($v) > 9 || (int)$v < 1) return array('restrict' => false, 'ids' => array(), 'ignored' => 0, 'error' => 'The staff selection contains an invalid employee id.');
        $want[(int)$v] = true;
    }
    if (!$want) return $none;
    $elig = array();
    foreach ($eligible as $e) $elig[$e['id']] = true;
    $ids = array(); $ignored = 0;
    foreach ($eligible as $e) if (isset($want[$e['id']])) $ids[] = $e['id'];      // eligible order (staff-id order), no duplicates
    foreach ($want as $id => $_) if (!isset($elig[$id])) $ignored++;
    if (!$ids) return array('restrict' => false, 'ids' => array(), 'ignored' => $ignored, 'error' => 'None of the selected staff belong to the chosen categories and dates.');
    if (count($ids) === count($eligible)) return array('restrict' => false, 'ids' => $ids, 'ignored' => $ignored, 'error' => '');   // everybody ticked = no narrowing
    return array('restrict' => true, 'ids' => $ids, 'ignored' => $ignored, 'error' => '');
}

function cis_tsar_alert($kind, $html)
{
    $cls = $kind === 'warn' ? 'alert alert-warning fade in' : 'alert alert-block alert-danger fade in';
    return '<div class="' . $cls . '"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>' . $html . '</div>';
}
