<?PHP
/*
 * Payroll-period helpers for resigned staff (used by salary_statement.php and generate_payroll.php).
 *
 * A payroll month M ("payroll_month_ref", the 1st of the month) covers a payroll PERIOD that starts on the payroll type's
 * payroll_start day: the 1st of M when payroll_start is 1, otherwise payroll_start of the PREVIOUS month (payroll_start 26:
 * the September payroll covers 26-Aug .. 25-Sep). This is the same formula the statement uses for its LOP adjustments and
 * the attendance generator uses for its attendance window.
 *
 * Who is part of a payroll month (staff_profile_tb.releaving_date, the "Resignation Date"):
 *   - no resignation date (0000-00-00): always;
 *   - payroll_start > 1: from the period start, i.e. releaving_date >= period start (somebody who left on 26-Aug worked a day of
 *     the September period and is paid for it; August's payroll already ended on 25-Aug);
 *   - payroll_start 1 (and staff whose payroll type is unknown): unchanged, releaving_date > first day of the month.
 */
if (!function_exists('cis_payroll_period_start')) {
    function cis_payroll_period_start($payroll_month_ref, $payroll_start)
    {
        $ps = (int)$payroll_start;
        if ($ps < 1) $ps = 1;
        if ($ps == 1)
            return date('Y-m-d', strtotime(date('Y-m', strtotime($payroll_month_ref)) . '-' . $ps));
        return date('Y-m-d', strtotime(date('Y-m', strtotime($payroll_month_ref . ' -1 month')) . '-' . $ps));
    }
}

if (!function_exists('cis_resign_eligible_sql')) {
    /*
     * SQL conditions on staff_profile_tb (alias $alias) for one payroll month:
     *   'eligible' - staff who are part of the month (no resignation, or resignation inside / after the period)
     *   'excluded' - exactly the complement among staff that have a resignation date (resigned before the period)
     * Both are built from the same rule so the employee list and the clean-up of old payroll rows always agree.
     * $inclusive_month = true is for range reports whose first month is given (staff relieved ON that day are kept, as those
     * reports always did) - it only changes the payroll_start 1 / unknown-type branch; the payroll_start > 1 rule is the same.
     */
    function cis_resign_eligible_sql($payroll_month_ref, $alias = 'A', $inclusive_month = false)
    {
        $a = $alias;
        $groups = array();
        $all = array();
        $res = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, payroll_start FROM basic_setup_payroll_tb WHERE del=1");
        while ($res && ($r = mysqli_fetch_array($res)) != false) {
            if ((int)$r['payroll_start'] > 1) {
                $groups[cis_payroll_period_start($payroll_month_ref, $r['payroll_start'])][] = (int)$r['id'];
                $all[] = (int)$r['id'];
            }
        }
        $incl = array("$a.releaving_date='0000-00-00'");
        $excl = array();
        foreach ($groups as $period_start => $ids) {
            $list = "'" . implode("','", $ids) . "'";
            $incl[] = "($a.att_category IN ($list) AND $a.releaving_date>='$period_start')";
            $excl[] = "($a.att_category IN ($list) AND $a.releaving_date<'$period_start')";
        }
        $others = count($all) ? "($a.att_category IS NULL OR $a.att_category NOT IN ('" . implode("','", $all) . "'))" : "1=1";
        $gt = $inclusive_month ? '>=' : '>';
        $le = $inclusive_month ? '<' : '<=';
        $incl[] = "($others AND $a.releaving_date$gt'$payroll_month_ref')";
        $excl[] = "($others AND $a.releaving_date$le'$payroll_month_ref')";
        return array(
            'eligible' => '(' . implode(' OR ', $incl) . ')',
            'excluded' => "($a.releaving_date<>'0000-00-00' AND (" . implode(' OR ', $excl) . "))",
        );
    }
}
