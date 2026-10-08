<?PHP
/*
 * Statutory calculation basis (Payroll Setup -> "Statutory Calculation Basis").
 *
 * One central place that decides which salary figure the statutory / slab checks use: the PF limit ("If Salary Exceeds"), the PF percentage,
 * the ESI limit ("Maximum Salary for ESI"), the ESI minimum and the ESI percentage (salary_statement.php), and the EPF wages shown by the EPF reports.
 *
 *   GROSS    - the salary as processed today (enabled components - LOP + arrears). This is the default and the behaviour before this setting existed.
 *   BASIC_DA - only the Basic Pay + DA part of that salary.
 *   BASIC    - only the Basic Pay part of that salary.
 * Grade Pay (basic_margin), HRA and every other allowance are never part of BASIC or BASIC_DA.
 *
 * The setting is stored per payroll policy in basic_setup_payroll_tb.statutory_basis. It never changes the employee's gross wages, the salary
 * components or any other payroll figure - it only selects the figure that is compared with the limits and multiplied by the PF/ESI percentages.
 * The figure actually used is stored with every processed month in staff_payroll_tb.statutory_base, so reports of closed months do not change
 * when the setting is changed later.
 */

if (!function_exists('cis_statutory_basis'))
{
    /* Normalises a stored/posted value to 'BASIC', 'BASIC_DA' or 'GROSS' (case-insensitive). Anything else, including NULL / empty / unknown,
     * means the original behaviour: 'GROSS'. */
    function cis_statutory_basis($value)
    {
        $v = strtoupper(trim((string)$value));
        return ($v === 'BASIC' || $v === 'BASIC_DA') ? $v : 'GROSS';
    }
}

if (!function_exists('cis_statutory_columns_exist'))
{
    /* The two columns come from database_updates/004_statutory_calculation_basis.sql. Until it has been applied the code behaves exactly as before. */
    function cis_statutory_columns_exist()
    {
        static $cache = null;
        if ($cache === null)
        {
            $cache = array('policy' => false, 'payroll' => false);
            $db = $GLOBALS["__CIS_MYSQLI"] ?? null;
            if ($db)
            {
                $r = mysqli_query($db, "SHOW COLUMNS FROM basic_setup_payroll_tb LIKE 'statutory_basis'");
                $cache['policy'] = ($r && mysqli_num_rows($r) > 0);
                $r = mysqli_query($db, "SHOW COLUMNS FROM staff_payroll_tb LIKE 'statutory_base'");
                $cache['payroll'] = ($r && mysqli_num_rows($r) > 0);
            }
        }
        return $cache;
    }
}

if (!function_exists('getStatutoryCalculationBase'))
{
    /*
     * The calculation base of an employee's salary for the chosen basis.
     *   $salary: array with 'basic_pay', 'd_allowance' (DA) and the gross 'total_amount' (missing/empty values count as 0).
     *   $basis : 'BASIC', 'BASIC_DA' or 'GROSS' (default).
     * BASIC returns Basic Pay only, BASIC_DA returns Basic Pay + DA, GROSS returns the gross salary. Grade Pay (basic_margin), HRA and the other
     * allowances are never added to BASIC / BASIC_DA. Nothing is rounded here (rounding stays where the PF/ESI amounts are computed).
     */
    function getStatutoryCalculationBase($salary, $basis = 'GROSS')
    {
        $salary = is_array($salary) ? $salary : array();
        $basic = (float)($salary['basic_pay'] ?? 0);
        switch (cis_statutory_basis($basis))
        {
            case 'BASIC':
                return $basic;
            case 'BASIC_DA':
                return $basic + (float)($salary['d_allowance'] ?? 0);
            default:
                return (float)($salary['total_amount'] ?? 0);
        }
    }
}

if (!function_exists('cis_statutory_earned_base'))
{
    /*
     * The base for the month actually payable: $earned_gross is the processed salary (gross - LOP + arrears). For GROSS it is returned unchanged.
     * For BASIC and BASIC_DA the same earned salary is reduced to the Basic (or Basic + DA) share of the gross, so loss of pay and arrears are applied
     * to it in the same proportion as they are applied to the whole salary (no LOP -> exactly Basic, or Basic + DA).
     * Example: Basic 20,000 / DA 5,000 / gross 40,000 and an earned gross of 32,000 -> BASIC 16,000, BASIC_DA 20,000, GROSS 32,000.
     */
    function cis_statutory_earned_base($salary, $basis, $earned_gross)
    {
        $mode = cis_statutory_basis($basis);
        if ($mode === 'GROSS')
            return $earned_gross;
        $gross = getStatutoryCalculationBase($salary, 'GROSS');
        if ($gross <= 0)
            return 0.0;
        $share = getStatutoryCalculationBase($salary, $mode) / $gross;
        return round((float)$earned_gross * $share, 2);
    }
}

if (!function_exists('cis_statutory_base_select'))
{
    /* SQL fragment ", <alias>.statutory_base" for report queries (", ''" before the column exists, so the report falls back to gross pay). */
    function cis_statutory_base_select($alias = 'B')
    {
        return cis_statutory_columns_exist()['payroll'] ? ', ' . $alias . '.statutory_base' : ", ''";
    }
}

if (!function_exists('cis_statutory_report_wages'))
{
    /* EPF wages of a processed row: the stored statutory base when there is one, otherwise the row's gross pay (rows processed before the setting existed). */
    function cis_statutory_report_wages($stored_base, $gross_pay)
    {
        return ($stored_base !== null && trim((string)$stored_base) !== '' && is_numeric($stored_base)) ? (float)$stored_base : (float)$gross_pay;
    }
}
