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

/* ----------------------------------------------------- opening balances */
/** staff pk => array('row_id'=>int|null, 'comp_cl'=>string, 'comp_el'=>string, 'comp_od'=>string); first active row wins (the calculation reads the first). */
function cis_clel_overrides($db, $ids)
{
    $out = array();
    foreach (array_chunk(array_map('intval', $ids), 500) as $chunk) {
        if (!$chunk) continue;
        $r = mysqli_query($db, 'SELECT id, staff_id, comp_cl, comp_el, comp_od FROM staff_att_cl WHERE del=1 AND staff_id IN (' . implode(',', $chunk) . ') ORDER BY id ASC');
        while ($r && ($x = mysqli_fetch_assoc($r))) {
            $pk = (int)$x['staff_id'];
            if (!isset($out[$pk])) $out[$pk] = array('row_id' => (int)$x['id'], 'comp_cl' => (string)$x['comp_cl'], 'comp_el' => (string)$x['comp_el'], 'comp_od' => (string)$x['comp_od']);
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

/** Single-use preview tokens, kept only in the admin's own session (15 minutes, at most 5 open). */
function cis_clel_store_preview($scope, $prev)
{
    $now = time();
    $all = is_array($_SESSION['cis_clel_previews'] ?? null) ? $_SESSION['cis_clel_previews'] : array();
    foreach ($all as $k => $p) if (($p['t'] ?? 0) < $now - 900) unset($all[$k]);
    while (count($all) >= 5) array_shift($all);
    $token = bin2hex(random_bytes(16));
    $all[$token] = array('t' => $now, 'scope' => $scope, 'type' => $prev['type'], 'snapshot' => $prev['snapshot']);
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
