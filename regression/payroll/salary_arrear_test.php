<?PHP
/*
 * Regression test: Salary Arrear add (salary_arrear_add.php) and edit (salary_arrear_edit.php) must really persist.
 *
 * Bugs covered:
 *  - add used "INSERT ... SELECT receipt_id+1 ... FROM salary_arrear WHERE del=1 ... LIMIT 1": with no active arrear yet the SELECT
 *    returned no row, nothing was inserted, yet mysqli_query() was true and the page said "Success!".
 *  - edit said "Success!" for an id that does not exist (UPDATE matching no row also returns true).
 *  - no server-side validation: blank staff / non-numeric amount created junk rows; characters latin1 cannot hold (rupee sign)
 *    were silently stored as "?".
 *
 * Host PHP, DISPOSABLE database only (name must end in _test):   php regression/payroll/salary_arrear_test.php
 * Restores the table (and its auto-increment counter) it touches.
 */
require __DIR__ . '/_payroll_test_lib.php';

$ai = (int)one("SELECT AUTO_INCREMENT FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='salary_arrear'");
snapshot('salary_arrear', '1=1');
register_shutdown_function(function () use ($ai) {
    restore_all();
    q("SET SESSION sql_mode=''");
    q("ALTER TABLE salary_arrear AUTO_INCREMENT=$ai");
});

$staff = (int)one("SELECT id FROM staff_profile_tb WHERE del=1 ORDER BY id LIMIT 1");
$type  = (int)one("SELECT id FROM edu_setup_tb WHERE category='Salary Arrear' AND del=1 ORDER BY category_order LIMIT 1");
$type2 = (int)one("SELECT id FROM edu_setup_tb WHERE category='Salary Arrear' AND del=1 AND id<>$type ORDER BY category_order LIMIT 1");
t('fixture: a staff and two arrear types exist', $staff > 0 && $type > 0 && $type2 > 0, array($staff, $type, $type2));
$n = 0;
function add_post($over = array()) { global $staff, $type, $n; $n++; return array_merge(array('Submit' => 'Update', 'form_reset' => 'arr-add-' . getmypid() . '-' . $n, 'staff_id' => (string)$staff, 'arrear_type' => (string)$type,
    'arrear_amount' => '1500', 'arrear_from' => '09-2026', 'arrear_reason' => 'regression add'), $over); }
function edit_post($id, $over = array()) { global $staff, $type, $n; $n++; return array_merge(array('Submit' => 'Save', 'form_reset' => 'arr-edit-' . getmypid() . '-' . $n, 'edit_row_id' => (string)$id, 'staff_id' => (string)$staff,
    'arrear_type' => (string)$type, 'arrear_amount' => '1500', 'arrear_from' => '09-2026', 'arrear_reason' => 'regression edit'), $over); }
$cnt = function () { return (int)one("SELECT COUNT(*) FROM salary_arrear"); };

// ---- ADD on an empty table: the original silent no-op ----
q("DELETE FROM salary_arrear");
$html = page('salary_arrear_add.php', add_post(array('arrear_reason' => 'first ever')));
$rows = rowsOf("SELECT * FROM salary_arrear");
t('add on an empty table: success is shown AND a row exists', strpos($html, 'Success!') !== false && count($rows) == 1, array(strpos($html, 'Success!') !== false, count($rows)));
t('add on an empty table: receipt number starts at 1', count($rows) == 1 && (int)$rows[0]['receipt_id'] == 1, $rows);

// ---- ADD with existing rows ----
q("INSERT INTO salary_arrear(receipt_id,staff_id,a_type,a_amount,a_deduct_from,a_reason,a_status,r_amount,r_form_month,r_to_month,r_m_total,r_m_amount,r_close_amount,r_approved,r_attach,created_ip,created_by,updated_ip,updated_by,del)
  VALUES (7,'$staff','$type','111','2026-01-01','existing arrear',0,'','0000-00-00','0000-00-00',0,'','','','','','seed','','',1),
         (9,'$staff','$type','222','2026-02-01','deleted arrear',0,'','0000-00-00','0000-00-00',0,'','','','','','seed','','',0)");
$others = rowsOf("SELECT * FROM salary_arrear ORDER BY id");
$before = $cnt();
$html = page('salary_arrear_add.php', add_post(array('arrear_amount' => '2500', 'arrear_type' => (string)$type2, 'arrear_reason' => "O'Neil arrear \"quoted\"")));
$new = rowsOf("SELECT * FROM salary_arrear WHERE a_amount='2500'");
t('add: exactly one new row and success is shown', $cnt() == $before + 1 && count($new) == 1 && strpos($html, 'Success!') !== false, array($cnt() - $before, count($new)));
$r = $new[0] ?? array();
t('add: values stored (staff, type, amount, detection month 1st, reason with quotes, open)', ($r['staff_id'] ?? '') == $staff && ($r['a_type'] ?? '') == $type2 && ($r['a_amount'] ?? '') == '2500' && ($r['a_deduct_from'] ?? '') == '2026-09-01'
    && ($r['a_reason'] ?? '') === "O'Neil arrear \"quoted\"" && ($r['a_status'] ?? '') == '0' && ($r['del'] ?? '') == '1' && ($r['created_by'] ?? '') == 'lop-test', $r);
t('add: receipt number = highest ACTIVE receipt + 1 (deleted row 9 ignored, as before)', ($r['receipt_id'] ?? 0) == 8, $r['receipt_id'] ?? null);
$id = (int)($r['id'] ?? 0);

// ---- EDIT ----
$cntBefore = $cnt();
$html = page('salary_arrear_edit.php', edit_post($id, array('arrear_amount' => '3750', 'arrear_type' => (string)$type, 'arrear_from' => '10-2026', 'arrear_reason' => 'edited reason', 'a_close' => '1',
    'release_amount' => '1000', 'release_from' => '11-2026', 'release_approved' => 'approver')));
$e = rowsOf("SELECT * FROM salary_arrear WHERE id=$id");
t('edit: success shown, same row id, no duplicate row', strpos($html, 'Success!') !== false && count($e) == 1 && $cnt() == $cntBefore, array($cnt(), $cntBefore));
$e = $e[0] ?? array();
t('edit: updated amount, type, month, reason stored', ($e['a_amount'] ?? '') == '3750' && ($e['a_type'] ?? '') == $type && ($e['a_deduct_from'] ?? '') == '2026-10-01' && ($e['a_reason'] ?? '') == 'edited reason', $e);
t('edit: release fields stored (3 monthly releases of 1000, last 750... = ceil(3750/1000)=4 months)', ($e['a_status'] ?? '') == '1' && ($e['r_amount'] ?? '') == '1000' && ($e['r_form_month'] ?? '') == '2026-11-01'
    && ($e['r_m_total'] ?? '') == '4' && ($e['r_to_month'] ?? '') == '2027-02-01' && ($e['r_close_amount'] ?? '') == '750' && ($e['r_approved'] ?? '') == 'approver', $e);
t('edit: receipt number and creator are untouched, updater recorded', ($e['receipt_id'] ?? '') == '8' && ($e['created_by'] ?? '') == 'lop-test' && ($e['updated_by'] ?? '') == 'lop-test', $e);
$html = page('salary_arrear_edit.php', array('form_reset' => 'arr-open-' . getmypid(), 'update' => array('0' => (string)$id)));
t('edit: reopening the arrear shows the saved values', strpos($html, 'value="3750"') !== false && strpos($html, 'edited reason') !== false && strpos($html, 'value="10-2026"') !== false, strlen($html));
$html = page('salary_arrear_edit.php', edit_post($id, array('arrear_amount' => '3750', 'arrear_reason' => 'edited reason', 'arrear_from' => '10-2026')));
t('edit: saving an unchanged/unreleased form still succeeds (no false failure)', strpos($html, 'Success!') !== false && one("SELECT a_status FROM salary_arrear WHERE id=$id") == '0', strlen($html));

// ---- invalid / missing data ----
$before = $cnt();
foreach (array('no staff' => array('staff_id' => ''), 'no type' => array('arrear_type' => ''), 'empty amount' => array('arrear_amount' => ''), 'non-numeric amount' => array('arrear_amount' => 'abc'),
    'character latin1 cannot store' => array('arrear_reason' => "\xE2\x82\xB9 arrear")) as $label => $over) {
    $html = page('salary_arrear_add.php', add_post($over));
    t("add rejected ($label): no row created and no success message", $cnt() == $before && strpos($html, 'Success!') === false && strpos($html, 'Wrong!') !== false, array($cnt() - $before));
}
$snap = rowsOf("SELECT * FROM salary_arrear WHERE id=$id");
$html = page('salary_arrear_edit.php', edit_post($id, array('arrear_amount' => 'abc')));
t('edit rejected (non-numeric amount): row unchanged and no success message', strpos($html, 'Success!') === false && rowsOf("SELECT * FROM salary_arrear WHERE id=$id") == $snap);
$html = page('salary_arrear_edit.php', edit_post($id, array('arrear_reason' => "\xE2\x82\xB9 arrear")));
t('edit rejected (character latin1 cannot store): row unchanged', strpos($html, 'Success!') === false && rowsOf("SELECT * FROM salary_arrear WHERE id=$id") == $snap);
$html = page('salary_arrear_edit.php', edit_post(999999, array('arrear_reason' => 'ghost')));
t('edit of an unknown id: not reported as success, nothing created', strpos($html, 'Success!') === false && $cnt() == $before, array($cnt() - $before));

// ---- regression: other rows untouched ----
$after = rowsOf("SELECT * FROM salary_arrear WHERE id IN (" . implode(',', array_map(function ($o) { return (int)$o['id']; }, $others)) . ") ORDER BY id");
t('pre-existing arrear rows (active and deleted) are unchanged', $after == $others, $after);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
