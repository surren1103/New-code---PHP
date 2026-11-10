<?PHP
/*
 * Staff Shift (Staff Att. > Shift Scheduling > Staff Shift) - Monthly Staff Shift Scheduling, database updates 012 and 013.
 * Two sections: Staff Shift (department-wise staff list and the shift calendar of ANY employee) and Shift Edit (shift / week off / removal
 * for a date range of selected ROTATIONAL employees; Regular employees are view only and their earlier assignments are kept). The monthly
 * department grid is the Duty Planning of Shift Allocation (att_shift_allocation.php), reached through the common navigation (att_shift_nav.php).
 * The page is a shell: every read and every change goes through att_staff_shift_more.php, whose library (att_staff_shift_lib.php) holds
 * every rule. Attendance, late marks, LOP, payroll and the Individual Calendar do not read these assignments.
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
    cis_shift_audit('Access', 'Denied', array('method' => (string)($_SERVER['REQUEST_METHOD'] ?? '')), CIS_SST_PAGE);
    header('location:welcome.php');
    exit;
}
$db = $GLOBALS['__CIS_MYSQLI'];
$installed = cis_sst_installed($db);
insert_log(array(CIS_SST_PAGE, 'View', 'Successful', '', $a_user_dt, cis_shift_client_ip(), $a_user_os, $a_username));

$today = date('Y-m-d');
$v = @filemtime(__DIR__ . '/assets/js/att_staff_shift.js') . '-' . @filemtime(__DIR__ . '/assets/css/att_staff_shift.css') . '-' . @filemtime(__DIR__ . '/assets/css/att_shift.css');
$e = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
$wd = array(1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 0 => 'Sun');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Staff Shift</title>
  <?PHP echo $basic_style_details_array['basic']; ?>
  <link rel="stylesheet" href="assets/css/att_shift.css?v=<?PHP echo $e($v); ?>">
  <link rel="stylesheet" href="assets/css/att_staff_shift.css?v=<?PHP echo $e($v); ?>">
</head>
<body>
<section id="container">
  <?PHP require('header.php'); ?>
  <?PHP require('sidebar.php'); ?>
  <section id="main-content">
    <section class="wrapper">
      <div class="shm sst" id="sst" data-today="<?PHP echo $e($today); ?>">
        <section class="panel">
          <div class="panel-heading shm-head">
            <h4>Staff Shift</h4>
            <?PHP echo cis_shift_nav(basename(__FILE__)); ?>
          </div>
          <div class="panel-body">
            <nav class="sst-tabs" role="tablist" aria-label="Staff Shift sections">
              <button type="button" class="sst-tab" role="tab" id="t-view" aria-controls="p-view" aria-selected="true">Staff Shift</button>
              <button type="button" class="sst-tab" role="tab" id="t-edit" aria-controls="p-edit" aria-selected="false">Shift Edit</button>
            </nav>
            <?PHP if (!$installed) { ?>
            <div class="alert alert-danger" role="alert">The Staff Shift table is not available (database update 012 has not been applied). Please contact the system administrator.</div>
            <?PHP } ?>
            <form id="sst-form" novalidate onsubmit="return false;"><?PHP echo cis_plock_csrf_field(); ?></form>
            <div class="alert" id="sst-msg" role="status" aria-live="polite" hidden></div>

            <!-- ============================================================ A. Staff Shift -->
            <section class="sst-pane" id="p-view" role="tabpanel" aria-labelledby="t-view">
              <div class="sst-split">
                <aside class="sst-side">
                  <label for="v-dept">Department</label>
                  <select class="form-control input-sm" id="v-dept"><option value="">Choose a department</option></select>
                  <label for="v-q">Search staff</label>
                  <input type="search" class="form-control input-sm" id="v-q" maxlength="100" placeholder="Name or staff ID" autocomplete="off">
                  <div class="sst-listhead"><label class="sst-inline"><input type="checkbox" id="v-all"> Select all</label><span id="v-count"></span></div>
                  <ul class="sst-list" id="v-list" aria-label="Staff"><li class="sst-empty">Choose a department to list its staff.</li></ul>
                  <button type="button" class="btn btn-sm btn-primary sst-btn-block" id="v-to-edit" disabled>Edit shifts of selected staff</button>
                </aside>
                <div class="sst-main">
                  <div class="sst-calhead">
                    <div class="sst-who" id="v-who"><span class="sst-muted">Select a staff member to see the shift calendar.</span></div>
                    <div class="sst-monthnav">
                      <button type="button" class="btn btn-sm btn-default" id="v-prev" aria-label="Previous month" disabled>&lsaquo; Prev</button>
                      <span class="sst-monthlabel" id="v-month" aria-live="polite"></span>
                      <button type="button" class="btn btn-sm btn-default" id="v-next" aria-label="Next month" disabled>Next &rsaquo;</button>
                    </div>
                  </div>
                  <div class="sst-legend" aria-label="Legend">
                    <span class="sst-key sst-k-shift">Shift</span><span class="sst-key sst-k-alloc">Earlier allocation</span><span class="sst-key sst-k-off">Week off</span>
                    <span class="sst-key sst-k-hol">Holiday</span><span class="sst-key sst-k-none">Unassigned</span><span class="sst-key sst-k-na">Not employed</span>
                  </div>
                  <div class="sst-counts" id="v-counts"></div>
                  <div class="sst-cal" id="v-cal" aria-live="polite">
                    <div class="sst-calgrid sst-calwd"><?PHP foreach ($wd as $d) echo '<div>' . $d . '</div>'; ?></div>
                    <div class="sst-calgrid" id="v-days"></div>
                  </div>
                  <p class="help-block sst-note">The attendance working hours (Time Schedule &gt; Att. Time) are shown in grey for information. Attendance, late marks, LOP
                    and payroll are still calculated from them; assignments made here do not change them. Only Rotational employees can be planned (Employee Profile &gt;
                    Shift Configuration); Regular employees are view only.</p>
                </div>
              </div>
            </section>

            <!-- ============================================================ B. Shift Edit -->
            <section class="sst-pane" id="p-edit" role="tabpanel" aria-labelledby="t-edit" hidden>
              <p class="help-block sst-note">Change the shifts of selected Rotational employees for a date range. The monthly duty planning of a whole department is
                in Shift Allocation.</p>
              <!-- B1. selected employees, date range -->
              <div id="e-ind">
                <div class="sst-split">
                  <aside class="sst-side">
                    <label for="i-dept">Department</label>
                    <select class="form-control input-sm" id="i-dept"><option value="">Choose a department</option></select>
                    <label for="i-q">Search staff</label>
                    <input type="search" class="form-control input-sm" id="i-q" maxlength="100" placeholder="Name or staff ID" autocomplete="off">
                    <div class="sst-listhead"><label class="sst-inline"><input type="checkbox" id="i-all"> Select all</label><span id="i-count"></span></div>
                    <ul class="sst-list" id="i-list" aria-label="Staff"><li class="sst-empty">Choose a department to list its staff.</li></ul>
                  </aside>
                  <div class="sst-main">
                    <div class="sst-form">
                      <div class="sst-f"><label for="i-value">Shift</label><select class="form-control input-sm" id="i-value"></select><span class="shm-err" data-for="value"></span></div>
                      <div class="sst-f"><label for="i-from">From</label><input type="date" class="form-control input-sm" id="i-from"><span class="shm-err" data-for="from_date"></span></div>
                      <div class="sst-f"><label for="i-to">To</label><input type="date" class="form-control input-sm" id="i-to"><span class="shm-err" data-for="to_date"></span></div>
                      <div class="sst-f sst-f-wide"><span class="sst-flabel" id="i-wd-l">Apply on</span>
                        <span class="sst-checks" role="group" aria-labelledby="i-wd-l"><?PHP foreach ($wd as $n => $d) echo '<label><input type="checkbox" class="i-wd" value="' . $n . '" checked> ' . $d . '</label>'; ?></span>
                        <span class="shm-err" data-for="weekdays"></span></div>
                      <div class="sst-f sst-f-wide"><label class="sst-inline"><input type="checkbox" id="i-replace"> Replace existing assignments (otherwise dates that already have a shift or week off are kept)</label></div>
                      <span class="shm-err" data-for="staff_ids"></span>
                      <div class="sst-f sst-f-wide"><button type="button" class="btn btn-sm btn-primary" id="i-preview">Preview changes</button></div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- B2. preview and confirmation -->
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
            </section>
            <div class="sst-loading" id="sst-loading" hidden><span class="sst-spinner" aria-hidden="true"></span> Loading…</div>
          </div>
        </section>
      </div>
    </section>
  </section>
</section>
<?PHP echo $basic_js_details_array['basic']; ?>
<?PHP if ($installed) { ?><script src="assets/js/att_staff_shift.js?v=<?PHP echo $e($v); ?>"></script><?PHP } ?>
</body>
</html>
