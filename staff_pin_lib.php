<?PHP
/*
 * Shared staff PIN-change business logic. Used by BOTH staff/account_edit.php (web) and mobile_api/pin_change.php (mobile),
 * so the two can never disagree.
 *
 * Rules (taken from the original staff/account_edit.php):
 *   - new PIN and its confirmation must both be numeric and exactly 4 characters;
 *   - the old PIN must equal the stored staff_profile_tb.a_pin;
 *   - new PIN and confirmation must be equal;
 *   - on success a_pin, pin_change_date, updated_ip and updated_by are updated (the PIN is stored as the web login expects it).
 * Differences from the original, deliberately safer: prepared statements, and a strict (timing-safe) comparison of the old PIN.
 *
 * Returns array('ok' => bool, 'code' => 'ok' | 'invalid_format' | 'incorrect_pin' | 'mismatch' | 'not_found' | 'db_error').
 * 'incorrect_pin' is returned for a wrong old PIN; 'mismatch' only when the old PIN was right but the confirmation differs
 * (the web page shows the same "Incorrect Password" message for both, as before).
 */
if (!function_exists('cis_staff_pin_change')) {
    function cis_staff_pin_change($db, $staff_pk, $old, $new, $confirm, $ip, $by)
    {
        $old = (string)$old;
        $new = (string)$new;
        $confirm = (string)$confirm;
        if (!(is_numeric($new) && strlen($new) == 4 && is_numeric($confirm) && strlen($confirm) == 4)) {
            return array('ok' => false, 'code' => 'invalid_format');
        }
        $stmt = mysqli_prepare($db, 'SELECT a_pin FROM staff_profile_tb WHERE id=? AND del=1 LIMIT 1');
        if (!$stmt) return array('ok' => false, 'code' => 'db_error');
        $id = (int)$staff_pk;
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
        if (!$row) return array('ok' => false, 'code' => 'not_found');
        if (!hash_equals((string)$row['a_pin'], $old)) return array('ok' => false, 'code' => 'incorrect_pin');
        if ($new !== $confirm) return array('ok' => false, 'code' => 'mismatch');

        $now = date('Y-m-d H:i:s');
        $ip = substr((string)$ip, 0, 15);
        $by = substr((string)$by, 0, 70);
        $up = mysqli_prepare($db, 'UPDATE staff_profile_tb SET a_pin=?, pin_change_date=?, updated_ip=?, updated_by=? WHERE id=? AND del=1');
        if (!$up) return array('ok' => false, 'code' => 'db_error');
        mysqli_stmt_bind_param($up, 'ssssi', $new, $now, $ip, $by, $id);
        $ok = mysqli_stmt_execute($up);
        mysqli_stmt_close($up);
        return $ok ? array('ok' => true, 'code' => 'ok') : array('ok' => false, 'code' => 'db_error');
    }
}
