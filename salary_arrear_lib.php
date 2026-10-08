<?PHP
/*
 * Server-side validation shared by salary_arrear_add.php and salary_arrear_edit.php.
 * Returns '' when the submission may be stored, otherwise a short message for the user.
 * The browser "required" attributes are not enough: a direct POST (or a stale form) used to insert blank/non-numeric rows.
 */
function cis_arrear_validate($staff_id, $arrear_type, $arrear_amount, $arrear_reason)
{
    if (trim((string)$staff_id) === '' || !ctype_digit((string)$staff_id))
        return 'Please select the staff.';
    if (trim((string)$arrear_type) === '' || !ctype_digit((string)$arrear_type))
        return 'Please select the arrear type.';
    if (trim((string)$arrear_amount) === '' || !is_numeric($arrear_amount))
        return 'Please enter a valid arrear amount.';
    // salary_arrear is a latin1 table and the app runs without strict mode, so a character latin1 cannot hold
    // (e.g. the rupee sign) would silently be stored as "?". Refuse it instead of saving damaged text.
    $reason = (string)$arrear_reason;
    if ($reason !== '' && function_exists('mb_convert_encoding')
        && mb_convert_encoding(mb_convert_encoding($reason, 'Windows-1252', 'UTF-8'), 'UTF-8', 'Windows-1252') !== $reason)
        return 'The reason contains a character that cannot be stored (for example the rupee sign). Please write it as text, e.g. "Rs.".';
    return '';
}
