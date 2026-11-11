<?PHP
/*
 * Casual Leave policy settings (Payroll Setup -> "Casual Leave Regulations"), as the balance calculation in staff_attendance.php uses them:
 *   minimum_leave - Monthly Casual Leave Credit: added to the CL balance on the payroll start day of every payroll month after the opening date.
 *   yearly_leave  - Annual Casual Leave: for reference only, 12 x the monthly credit; it never adds CL by itself.
 *   max_leave     - Maximum CL usable in one payroll month (leave requests).
 *   allow_leave   - Maximum CL days in one request.
 * No database access; safe to include anywhere.
 */
if (!function_exists('cis_cl_policy_note'))
{
    /* Check of a policy's CL settings (a basic_setup_payroll_tb row). Returns '' when the annual figure is 12 x the monthly credit, otherwise a
     * sentence for HR. Unlimited CL (-1) and blank / non-numeric values are not judged. */
    function cis_cl_policy_note($row)
    {
        $m = trim((string)($row['minimum_leave'] ?? ''));
        $y = trim((string)($row['yearly_leave'] ?? ''));
        if ($m === '-1' || !is_numeric($m) || !is_numeric($y)) return '';
        if (abs((float)$y - 12 * (float)$m) < 0.001) return '';
        if ((float)$m <= 0)
            return 'The Monthly Casual Leave Credit is ' . ($m + 0) . ': no CL is added each payroll month, so employees keep only their opening balance. The Annual Casual Leave (' . ($y + 0) . ') does not add CL by itself.';
        return 'The Annual Casual Leave (' . ($y + 0) . ') is not 12 x the Monthly Casual Leave Credit (' . ($m + 0) . '). The balance adds ' . ($m + 0) . ' CL each payroll month (' . (12 * (float)$m) . ' a year).';
    }
}
