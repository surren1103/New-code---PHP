<?PHP
/*
 * Own payslip MONTHS only (web page payslip.php lists the completed salary months with a download link).
 * Amounts are deliberately not returned: the web download (payslip_view.php) stays the only place that shows pay details.
 */
require __DIR__ . '/_bootstrap.php';
$me = api_staff_me();
api_require_staff_page('payslip.php');
$rows = api_rows('SELECT A.payroll_month FROM staff_payroll_log AS A INNER JOIN staff_payroll_tb AS B ON A.payroll_month=B.payroll_month WHERE A.del=1 AND A.payroll_type="Salary" AND A.payroll_complete=1 AND B.del=1 AND B.total_amount>0 AND B.staff_id=? ORDER BY A.payroll_month DESC LIMIT 36', 'i', array((int)$me['id']));
$out = array();
foreach ($rows as $r) {
    $ts = strtotime($r['payroll_month']);
    if ($ts) $out[] = array('month' => date('Y-m-d', $ts), 'label' => date('F Y', $ts));
}
api_out(array('ok' => true, 'payslips' => $out, 'note' => 'Open the HRMS web portal to view or download a payslip.'));
