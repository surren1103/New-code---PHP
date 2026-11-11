<?PHP
/*
 * Statutory calculation basis (Payroll Setup -> "Statutory Calculation Basis").
 *
 * One central place that decides which salary figure the statutory / slab checks use: the PF limit ("If Salary Exceeds"), the PF percentage,
 * the ESI limit ("Maximum Salary for ESI"), the ESI minimum and the ESI percentage (salary_statement.php), and the wages shown by the EPF and ESI reports.
 *
 *   GROSS    - the salary as processed today (enabled components - LOP + arrears). This is the default and the behaviour before this setting existed.
 *   BASIC_DA - only the Basic Pay + DA part of that salary.
 *   BASIC    - only the Basic Pay part of that salary.
 *   BASIC_SPL - only the Basic Pay + Special Allowance part of that salary (salary_tb.spl_allowance; a component separate from DA).
 *   BASIC_DASP - the Basic Pay + DA + Special Allowance part of that salary (each added once; HRA, Grade Pay and the rest are never part of it).
 *                The stored value is 10 characters because basic_setup_payroll_tb.statutory_basis is VARCHAR(10); a longer value would be truncated and read back as GROSS.
 *   BASIC_HRA - the Basic Pay + HRA part of that salary (salary_tb.hra_allowance; DA, Special Allowance, Grade Pay and the rest are never part of it).
 * DA is salary_tb.d_allowance and counts for BASIC_DA and BASIC_DASP. HRA counts only for BASIC_HRA. Grade Pay (basic_margin) and every other allowance are
 * never part of BASIC, BASIC_DA, BASIC_SPL, BASIC_DASP or BASIC_HRA.
 *
 * The setting is stored per payroll policy in basic_setup_payroll_tb.statutory_basis. It never changes the employee's gross wages, the salary
 * components or any other payroll figure - it only selects the figure that is compared with the limits and multiplied by the PF/ESI percentages.
 * The figure actually used is stored with every processed month in staff_payroll_tb.statutory_base, so reports of closed months do not change
 * when the setting is changed later.
 */

if (!function_exists('cis_statutory_basis'))
{
    /* Normalises a stored/posted value to 'BASIC', 'BASIC_DA', 'BASIC_SPL', 'BASIC_DASP', 'BASIC_HRA' or 'GROSS' (case-insensitive). Anything else, including NULL / empty / unknown,
     * means the original behaviour: 'GROSS'. */
    function cis_statutory_basis($value)
    {
        $v = strtoupper(trim((string)$value));
        return ($v === 'BASIC' || $v === 'BASIC_DA' || $v === 'BASIC_SPL' || $v === 'BASIC_DASP' || $v === 'BASIC_HRA') ? $v : 'GROSS';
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

if (!function_exists('cis_spl_columns_exist'))
{
    /* The Special Allowance columns come from database_updates/005_special_allowance.sql. Until it has been applied the component does not exist:
     * it is not shown, not saved and counts as 0, and everything else behaves as before. */
    function cis_spl_columns_exist()
    {
        static $cache = null;
        if ($cache === null)
        {
            $cache = array('policy' => false, 'salary' => false, 'payroll' => false);
            $db = $GLOBALS["__CIS_MYSQLI"] ?? null;
            if ($db)
            {
                foreach (array('policy' => 'basic_setup_payroll_tb', 'salary' => 'salary_tb', 'payroll' => 'staff_payroll_tb') as $k => $table)
                {
                    $r = mysqli_query($db, "SHOW COLUMNS FROM $table LIKE 'spl_allowance'");
                    $cache[$k] = ($r && mysqli_num_rows($r) > 0);
                }
            }
        }
        return $cache;
    }
}

if (!function_exists('cis_spl_month_has'))
{
    /* True when any Special Allowance was paid in the processed payroll month ('Y-m-d' first of month; null = the month asked last). The salary reports only add their Special
     * Allowance column then, so reports of months without it look exactly as before. */
    function cis_spl_month_has($month)
    {
        static $cache = array();
        static $last = '';
        if ($month === null)            // footers: the month of the header that was just built
            $month = $last;
        $month = (string)$month;
        $last = $month;
        if (!isset($cache[$month]))
        {
            $cache[$month] = false;
            $db = $GLOBALS["__CIS_MYSQLI"] ?? null;
            if ($db && $month !== '' && cis_spl_columns_exist()['payroll'])
            {
                $r = mysqli_query($db, "SELECT 1 FROM staff_payroll_tb WHERE del=1 AND payroll_month='" . mysqli_real_escape_string($db, $month) . "' AND spl_allowance NOT IN ('0','') LIMIT 1");
                $cache[$month] = ($r && mysqli_num_rows($r) > 0);
            }
        }
        return $cache[$month];
    }
}

if (!function_exists('cis_spl_stored_map'))
{
    /* Special Allowance of the processed month by employee (staff_profile_tb.id => amount). Empty before database_updates/005. */
    function cis_spl_stored_map($month)
    {
        $map = array();
        $db = $GLOBALS["__CIS_MYSQLI"] ?? null;
        if ($db && cis_spl_columns_exist()['payroll'])
        {
            $r = mysqli_query($db, "SELECT staff_id, spl_allowance FROM staff_payroll_tb WHERE del=1 AND payroll_month='" . mysqli_real_escape_string($db, (string)$month) . "'");
            while ($r && ($row = mysqli_fetch_assoc($r)))
                $map[$row['staff_id']] = (float)$row['spl_allowance'];
        }
        return $map;
    }
}

if (!function_exists('cis_spl_group_sum'))
{
    /* Sum of the Special Allowance of the processed month for a report group; $filter_sql is the report's own category / order fragment. */
    function cis_spl_group_sum($month, $search_category_ref, $staff_order_str = '')
    {
        $db = $GLOBALS["__CIS_MYSQLI"] ?? null;
        if (!$db || !cis_spl_columns_exist()['payroll'])
            return 0.0;
        $r = mysqli_query($db, "SELECT SUM(B.spl_allowance) FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref  AND B.payroll_month='" . mysqli_real_escape_string($db, (string)$month) . "'  $staff_order_str ");
        $row = $r ? mysqli_fetch_row($r) : null;
        return (float)($row[0] ?? 0);
    }
}

if (!function_exists('getStatutoryCalculationBase'))
{
    /*
     * The calculation base of an employee's salary for the chosen basis.
     *   $salary: array with 'basic_pay', 'd_allowance' (DA), 'spl_allowance' (Special Allowance), 'hra_allowance' (HRA) and the gross 'total_amount' (missing/empty values count as 0).
     *   $basis : 'BASIC', 'BASIC_DA', 'BASIC_SPL', 'BASIC_DASP', 'BASIC_HRA' or 'GROSS' (default).
     * BASIC returns Basic Pay only, BASIC_DA returns Basic Pay + DA, BASIC_SPL returns Basic Pay + Special Allowance (spl_allowance, never DA), BASIC_HRA returns Basic Pay + HRA
     * (hra_allowance, never DA or Special Allowance), GROSS returns the gross salary. Grade Pay (basic_margin) and the other allowances are never added; HRA only for BASIC_HRA.
     * Nothing is rounded here (rounding stays where the PF/ESI amounts are computed).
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
            case 'BASIC_SPL':
                return $basic + (float)($salary['spl_allowance'] ?? 0);
            case 'BASIC_DASP':
                return $basic + (float)($salary['d_allowance'] ?? 0) + (float)($salary['spl_allowance'] ?? 0);
            case 'BASIC_HRA':
                return $basic + (float)($salary['hra_allowance'] ?? 0);
            default:
                return (float)($salary['total_amount'] ?? 0);
        }
    }
}

if (!function_exists('cis_statutory_earned_base'))
{
    /*
     * The base for the month actually payable: $earned_gross is the processed salary (gross - LOP + arrears). For GROSS it is returned unchanged.
     * For BASIC, BASIC_DA, BASIC_SPL, BASIC_DASP and BASIC_HRA the same earned salary is reduced to the Basic (or Basic + DA, ...) share of the gross, so loss of pay and arrears are applied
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
    /* EPF / ESI wages of a processed row: the stored statutory base when there is one, otherwise the row's gross pay (rows processed before the setting existed). */
    function cis_statutory_report_wages($stored_base, $gross_pay)
    {
        return ($stored_base !== null && trim((string)$stored_base) !== '' && is_numeric($stored_base)) ? (float)$stored_base : (float)$gross_pay;
    }
}
