<?PHP
/*
 * Shift Allocation (Staff Att. > Shift Scheduling > Shift Allocation) - the monthly DUTY PLANNING of Rotational employees. Monthly Staff
 * Shift Scheduling, database updates 012 and 013.
 *   1. selection: Department, Month, Year, Off Day, Previous Month Shift, Employee ID / name - Process, Cancel, Close;
 *   2. schedule: the department's Rotational employees (rows) x the dates of the payroll period (columns), a Shift Master shift or WEEKOFF
 *      per cell; Process pre-fills only empty dates (Off Day as WEEKOFF, optionally the previous month's shift of the same weekday);
 *      Save shows a preview of every change and saves only after confirmation - Save, Cancel, Close.
 * The page is a shell: every read and every change goes through att_shift_allocation_more.php, whose library (att_staff_shift_lib.php)
 * holds every rule (Rotational dates only, account scope, payroll periods, Attendance Lock / Payroll Close, concurrency, history). The
 * assignments are the ones Staff Shift shows. Attendance, late marks, LOP, leave and payroll do not read them.
 * The earlier group-based allocation (database updates 010 / 011) is kept as history and shown read only.
 *
 * Access: the LIVE right of this page, strict - while the page has no enabled menu row only 'Global' accounts may open it.
 */
session_start();
if (empty($_SESSION['empusername_login'])) { header('location:logout'); exit; }
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
include('widget.php');
require_once(__DIR__ . '/page_gate.php');
require_once(__DIR__ . '/leave_lock_lib.php');     // cis_plock_csrf_field()
require_once(__DIR__ . '/att_staff_shift_lib.php');
require_once(__DIR__ . '/att_shift_nav.php');

if (!cis_admin_page_allowed(basename(__FILE__), true)) {
    cis_shift_audit('Access', 'Denied', array('method' => (string)($_SERVER['REQUEST_METHOD'] ?? '')), 'att_shift_allocation.php');
    header('location:welcome.php');
    exit;
}
$db = $GLOBALS['__CIS_MYSQLI'];
$installed = cis_sst_installed($db);
$simple = $installed && cis_scfg_simple_installed($db);
insert_log(array('att_shift_allocation.php', 'View', 'Successful', '', $a_user_dt, cis_shift_client_ip(), $a_user_os, $a_username));

// the payroll month shown first: the one today belongs to under the organisation's payroll start (26th - 25th); the user can choose any other
$today = date('Y-m-d');
$ref = date('Y-m-01');
$ps = null;
try {
    $ps = cis_sst_org_start($db);
    if ($ps !== null) $ref = cis_payroll_month_ref_for_date($today, $ps);
} catch (Throwable $e) {
    $ref = date('Y-m-01');
}
$v = @filemtime(__DIR__ . '/assets/js/att_shift_allocation.js') . '-' . @filemtime(__DIR__ . '/assets/css/att_shift_allocation.css') . '-' . @filemtime(__DIR__ . '/assets/css/att_staff_shift.css') . '-' . @filemtime(__DIR__ . '/assets/css/att_shift.css');
$e = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
$months = array('January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December');
$y0 = (int)date('Y');
$ord = function ($n) { return $n . (($n % 100 >= 11 && $n % 100 <= 13) ? 'th' : (array(1 => 'st', 2 => 'nd', 3 => 'rd')[$n % 10] ?? 'th')); };
$period = $ps === null ? 'the calendar month' : ($ps === 1 ? 'the calendar month' : 'the ' . $ord($ps) . ' of a month to the ' . $ord($ps - 1) . ' of the next');
$days = array('' => 'None', '1' => 'Monday', '2' => 'Tuesday', '3' => 'Wednesday', '4' => 'Thursday', '5' => 'Friday', '6' => 'Saturday', '0' => 'Sunday');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Shift Allocation</title>
  <?PHP echo $basic_style_details_array['basic']; ?>
  <link rel="stylesheet" href="assets/css/att_shift.css?v=<?PHP echo $e($v); ?>">
  <link rel="stylesheet" href="assets/css/att_staff_shift.css?v=<?PHP echo $e($v); ?>">
  <link rel="stylesheet" href="assets/css/att_shift_allocation.css?v=<?PHP echo $e($v); ?>">
</head>
<body>
<section id="container">
  <?PHP require('header.php'); ?>
  <?PHP require('sidebar.php'); ?>
  <section id="main-content">
    <section class="wrapper">
      <div class="shm sst sal" id="sal" data-today="<?PHP echo $e($today); ?>" data-month="<?PHP echo $e(substr($ref, 0, 7)); ?>">
        <section class="panel">
          <div class="panel-heading shm-head">
            <h4>Shift Allocation</h4>
            <?PHP echo cis_shift_nav(basename(__FILE__)); ?>
          </div>
          <div class="panel-body">
            <?PHP if (!$installed) { ?>
            <div class="alert alert-danger" role="alert">The Staff Shift table is not available (database update 012 has not been applied). Please contact the system administrator.</div>
            <?PHP } elseif (!$simple) { ?>
            <div class="alert alert-warning" role="alert">Database update 013 has not been applied: employees can only be made Rotational after it is applied. Please contact the system administrator.</div>
            <?PHP } ?>
            <form id="sal-form" novalidate onsubmit="return false;"><?PHP echo cis_plock_csrf_field(); ?></form>
            <div class="alert" id="sst-msg" role="status" aria-live="polite" hidden></div>

            <!-- ============================================================ 1. selection -->
            <section id="sa-select" aria-labelledby="sa-select-title">
              <h5 class="sal-title" id="sa-select-title">Monthly duty planning</h5>
              <div class="sst-form sst-dform">
                <div class="sst-f"><label for="d-dept">Department</label><select class="form-control input-sm" id="d-dept"><option value="">Choose a department</option></select><span class="shm-err" data-for="dept"></span></div>
                <div class="sst-f"><label for="d-month">Month</label><select class="form-control input-sm" id="d-month"><?PHP foreach ($months as $i => $m) echo '<option value="' . sprintf('%02d', $i + 1) . '">' . $e($m) . '</option>'; ?></select></div>
                <div class="sst-f"><label for="d-year">Year</label><select class="form-control input-sm" id="d-year"><?PHP for ($y = $y0 - 2; $y <= $y0 + 1; $y++) echo '<option>' . $y . '</option>'; ?></select></div>
                <div class="sst-f"><label for="d-off">Off Day</label><select class="form-control input-sm" id="d-off"><?PHP foreach ($days as $k => $d) echo '<option value="' . $k . '">' . $d . '</option>'; ?></select></div>
                <div class="sst-f"><label for="d-q">Employee ID / Name</label><input type="search" class="form-control input-sm" id="d-q" maxlength="100" placeholder="All Rotational employees" autocomplete="off"></div>
                <div class="sst-f"><span class="sst-flabel">&nbsp;</span><label class="sst-inline"><input type="checkbox" id="d-prev"> Previous Month Shift</label></div>
                <div class="sst-f sst-f-wide sal-actions">
                  <button type="button" class="btn btn-sm btn-primary" id="d-process"<?PHP echo $installed ? '' : ' disabled'; ?>>Process</button>
                  <button type="button" class="btn btn-sm btn-default" id="d-reset">Cancel</button>
                  <button type="button" class="btn btn-sm btn-default" id="d-exit">Close</button>
                </div>
              </div>
              <p class="help-block sst-note">Only employees whose Shift Configuration (Employee Profile) is <b>Rotational</b> are planned here; Regular employees follow the
                existing college attendance working hours. The dates follow the payroll period (<span id="d-period"><?PHP echo $e($period); ?></span>). Process fills only empty dates that can be
                changed: the Off Day as WEEKOFF and, when ticked, the shift of the same weekday in the previous month. Nothing is saved until you press Save and confirm.</p>
            </section>

            <!-- ============================================================ 2. schedule -->
            <section id="sa-sched" aria-labelledby="d-title" hidden>
              <div class="sal-schedhead">
                <h5 class="sal-title" id="d-title"></h5>
                <span class="sst-muted" id="d-sub"></span>
              </div>
              <div class="sst-gridbar" id="d-bar">
                <span class="sst-applybox"><label for="d-apply">Fill with</label><select class="form-control input-sm" id="d-apply"></select>
                  <span class="sst-muted">then press &#10003; on a row or a date to fill it</span></span>
                <span class="sst-pending" id="d-pending"></span>
              </div>
              <div class="sst-legend sal-legend" aria-label="Legend">
                <span class="sst-key sst-k-off">WEEKOFF</span><span class="sst-key sst-k-hol">Holiday</span>
                <span class="sst-key sal-k-ro">Cannot be changed (Regular, locked, not employed)</span><span class="sst-key sst-k-alloc">Earlier allocation</span>
                <span class="sst-key sal-k-dirty">Unsaved change</span>
              </div>
              <div class="sst-gridwrap" id="d-wrap"></div>
              <div class="sst-foot" id="d-foot">
                <button type="button" class="btn btn-sm btn-success" id="d-save" disabled>Save</button>
                <button type="button" class="btn btn-sm btn-default" id="d-cancel">Cancel</button>
                <button type="button" class="btn btn-sm btn-default" id="d-close">Close</button>
              </div>
            </section>

            <!-- ============================================================ 3. preview and confirmation -->
            <section class="sst-preview" id="e-preview" hidden aria-labelledby="pv-title">
              <h5 id="pv-title">Review the changes before saving</h5>
              <p class="sst-pvsum" id="pv-sum"></p>
              <div class="table-responsive"><table class="table table-bordered table-condensed shm-table sst-pvtable" id="pv-table">
                <thead><tr><th>Employee</th><th>Date</th><th>Current</th><th>New</th><th>Result</th></tr></thead>
                <tbody></tbody>
              </table></div>
              <div class="sst-f sst-f-wide" id="pv-reason-box" hidden>
                <label for="pv-reason">Reason (required: dates before today are changed)</label>
                <input type="text" class="form-control input-sm" id="pv-reason" maxlength="500"><span class="shm-err" data-for="reason"></span>
              </div>
              <div class="sst-foot">
                <button type="button" class="btn btn-sm btn-success" id="pv-confirm">Confirm and save</button>
                <button type="button" class="btn btn-sm btn-default" id="pv-back">Back</button>
              </div>
            </section>
            <div class="sst-loading" id="sst-loading" hidden><span class="sst-spinner" aria-hidden="true"></span> Loading…</div>
          </div>
        </section>
      </div>
    </section>
  </section>
</section>
<?PHP echo $basic_js_details_array['basic']; ?>
<?PHP if ($installed) { ?><script src="assets/js/att_shift_allocation.js?v=<?PHP echo $e($v); ?>"></script><?PHP } ?>
</body>
</html>
