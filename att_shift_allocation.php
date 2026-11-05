<?PHP
/*
 * Shift Allocation (Staff Att. > Shift Scheduling > Shift Allocation) - Monthly Staff Shift Scheduling, database updates 010 and 011.
 * The monthly employee-by-date grid of ONE department and ONE payroll month: manual allocation (shift, weekly off, clear), Process (rotation
 * pattern / previous period PREVIEW, then saved like any change), and publication (draft / published / amended, versions).
 * The page is a shell: every read and every change goes through att_shift_allocation_more.php, whose libraries hold every rule (account
 * scope, each employee's own payroll period, Attendance Lock / Payroll Close, ownership, holidays, warnings, concurrency, immutable versions).
 * Nothing here decides what may be saved or published. Duty Planning is a separate module and is not touched.
 *
 * Access: the LIVE right of this page, strict - while the page has no enabled menu row only 'Global' accounts may open it.
 */
session_start();
if (empty($_SESSION['empusername_login'])) { header('location:logout'); exit; }
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
include('widget.php');
require_once(__DIR__ . '/page_gate.php');
require_once(__DIR__ . '/leave_lock_lib.php');     // cis_plock_csrf_field()
require_once(__DIR__ . '/att_shift_alloc_publish_lib.php');

if (!cis_admin_page_allowed(basename(__FILE__), true)) {
    cis_shift_audit('Access', 'Denied', array('method' => (string)($_SERVER['REQUEST_METHOD'] ?? '')), 'att_shift_allocation.php');
    header('location:welcome.php');
    exit;
}
$db = $GLOBALS['__CIS_MYSQLI'];
$installed = cis_salc_installed($db);
$identity = false;
try { $identity = $installed && cis_salc_identity_installed($db); } catch (Throwable $e) { $identity = false; }
$canMaster = cis_admin_page_allowed('att_shift_master.php', true);
insert_log(array('att_shift_allocation.php', 'View', 'Successful', '', $a_user_dt, cis_shift_client_ip(), $a_user_os, $a_username));

// the payroll month shown first: the one today belongs to under the organisation's (first usable) payroll start; the user can choose any other
$today = date('Y-m-d');
$ref = date('Y-m-01');
try {
    $starts = array_values(array_filter(cis_plock_org_starts($db), function ($s) { return $s <= 28; }));
    sort($starts);
    if ($starts) $ref = cis_payroll_month_ref_for_date($today, $starts[0]);
} catch (Throwable $e) {
    $ref = date('Y-m-01');
}
$v = @filemtime(__DIR__ . '/assets/js/att_shift_allocation.js') . '-' . @filemtime(__DIR__ . '/assets/css/att_shift_allocation.css') . '-' . @filemtime(__DIR__ . '/assets/css/att_shift.css');
$e = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
$months = array('January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December');
$y0 = (int)date('Y');
$days = array('monday' => 'Monday', 'tuesday' => 'Tuesday', 'wednesday' => 'Wednesday', 'thursday' => 'Thursday', 'friday' => 'Friday', 'saturday' => 'Saturday', 'sunday' => 'Sunday');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Shift Allocation</title>
  <?PHP echo $basic_style_details_array['basic']; ?>
  <link rel="stylesheet" href="assets/css/att_shift.css?v=<?PHP echo $e($v); ?>">
  <link rel="stylesheet" href="assets/css/att_shift_allocation.css?v=<?PHP echo $e($v); ?>">
</head>
<body>
<section id="container">
  <?PHP require('header.php'); ?>
  <?PHP require('sidebar.php'); ?>
  <section id="main-content">
    <section class="wrapper">
      <div class="shm sal" id="sal" data-month="<?PHP echo $e(substr($ref, 0, 7)); ?>" data-today="<?PHP echo $e($today); ?>">
        <section class="panel">
          <div class="panel-heading shm-head">
            <h4>Shift Allocation</h4>
            <nav class="sal-nav" aria-label="Shift scheduling">
              <a class="btn btn-sm sal-nav-on" href="att_shift_allocation.php" aria-current="page">Shift Allocation</a>
              <?PHP if ($canMaster) { ?><a class="btn btn-sm sal-nav-link" href="att_shift_master.php">Shift Master</a><?PHP } ?>
            </nav>
          </div>
          <div class="panel-body">
            <?PHP if (!$installed) { ?>
            <div class="alert alert-danger" role="alert">The Shift Allocation tables are not available (database update 010 has not been applied). Please contact the system administrator.</div>
            <?PHP } elseif (!$identity) { ?>
            <div class="alert alert-warning" role="alert">Publication is not available: database update 011 (frozen employee identity) has not been applied. Allocations can be prepared and saved. Please contact the system administrator.</div>
            <?PHP } ?>
            <form class="sal-filters" id="sal-filters" novalidate onsubmit="return false;">
              <?PHP echo cis_plock_csrf_field(); ?>
              <div class="sal-f sal-f-dept">
                <label for="f-dept">Department</label>
                <select class="form-control input-sm" id="f-dept"><option value="">Choose a department</option></select>
              </div>
              <div class="sal-f sal-f-month">
                <label for="f-month">Payroll month</label>
                <span class="sal-pair">
                  <select class="form-control input-sm" id="f-month"><?PHP foreach ($months as $i => $m) echo '<option value="' . sprintf('%02d', $i + 1) . '">' . $e($m) . '</option>'; ?></select>
                  <select class="form-control input-sm" id="f-year" aria-label="Payroll year"><?PHP for ($y = $y0 - 2; $y <= $y0 + 1; $y++) echo '<option>' . $y . '</option>'; ?></select>
                </span>
              </div>
              <div class="sal-f sal-f-q">
                <label for="f-q">Employee</label>
                <input type="search" class="form-control input-sm" id="f-q" maxlength="100" placeholder="Name or code" autocomplete="off">
              </div>
              <div class="sal-f">
                <label for="f-group">Shift Group</label>
                <select class="form-control input-sm" id="f-group"><option value="">All groups</option></select>
              </div>
              <div class="sal-f">
                <label for="f-off">Off Day</label>
                <select class="form-control input-sm" id="f-off" aria-describedby="f-off-help"><option value="">Any day</option><?PHP foreach ($days as $k => $d) echo '<option value="' . $k . '">' . $d . '</option>'; ?></select>
              </div>
              <div class="sal-f sal-f-proc">
                <span class="sal-flabel" id="f-fill-label">Process fills from</span>
                <span class="sal-checks" role="group" aria-labelledby="f-fill-label">
                  <label><input type="checkbox" id="f-pattern" checked> Rotation pattern</label>
                  <label><input type="checkbox" id="f-prev"> Previous Period Shift</label>
                </span>
              </div>
              <div class="sal-f sal-f-btn">
                <button type="button" class="btn btn-sm sal-btn-process" id="b-process" disabled>Process</button>
              </div>
            </form>
            <p class="help-block sal-help" id="f-off-help">Off Day only lists the employees who have a weekly off on that weekday; it never allocates a weekly off.
              Process only proposes values for empty dates and saves nothing until you press Save.</p>

            <div class="sal-status" id="sal-status" hidden>
              <span class="sal-unit" id="s-title"></span>
              <span class="sal-badge" id="s-badge"></span>
              <span class="sal-sline" id="s-version"></span>
              <span class="sal-sline" id="s-last"></span>
              <span class="sal-sbtns">
                <button type="button" class="btn btn-sm sal-btn-plain" id="b-versions">Versions</button>
                <button type="button" class="btn btn-sm sal-btn-publish" id="b-publish"<?PHP echo $identity ? '' : ' disabled title="Database update 011 has not been applied."'; ?>>Publish</button>
              </span>
            </div>
            <div class="alert" id="sal-msg" role="status" aria-live="polite" hidden></div>
            <div id="sal-notices"></div>

            <section class="sal-box" id="sal-proc" hidden aria-labelledby="p-title">
              <div class="sal-box-head"><h5 id="p-title">Process preview</h5><button type="button" class="btn btn-link btn-sm" id="p-close">Discard preview</button></div>
              <p class="sal-proc-sum" id="p-sum"></p>
              <div id="p-warn"></div>
              <div class="table-responsive"><table class="table table-bordered table-condensed shm-table sal-ptable" id="p-table">
                <thead><tr><th>Employee</th><th>Proposed</th><th>Needs your decision</th><th>Skipped</th></tr></thead>
                <tbody></tbody>
              </table></div>
              <div class="sal-box-foot">
                <button type="button" class="btn btn-sm sal-btn-apply" id="p-apply">Add proposals to the grid</button>
                <span class="help-block">Proposals are added as unsaved changes. Dates you already changed are kept. Nothing is saved until you press Save.</span>
              </div>
            </section>

            <section class="sal-box" id="sal-vers" hidden aria-labelledby="v-title">
              <div class="sal-box-head"><h5 id="v-title">Published versions</h5><button type="button" class="btn btn-link btn-sm" id="v-close">Close</button></div>
              <p class="sal-vinfo" id="v-info"></p>
              <div class="table-responsive"><table class="table table-bordered table-condensed shm-table" id="v-table">
                <thead><tr><th>Version</th><th>Published</th><th>By</th><th>Employees</th><th>Days</th><th>Note</th></tr></thead>
                <tbody></tbody>
              </table></div>
              <p class="help-block">Published versions never change. Employees and HODs will see only the published version, with the employee names and codes frozen at publication.</p>
            </section>

            <div class="sal-gridwrap" id="sal-gridwrap" tabindex="0" aria-label="Shift allocation grid (scrolls sideways)">
              <table class="sal-grid" id="sal-grid" aria-describedby="sal-legend"><thead></thead><tbody><tr><td class="shm-empty"><?PHP echo $installed ? 'Choose a department.' : 'Not available.'; ?></td></tr></tbody></table>
            </div>

            <ul class="sal-legend" id="sal-legend" aria-label="Legend">
              <li><span class="sal-key sal-k-shift">M1</span> Shift (start - end)</li>
              <li><span class="sal-key sal-k-wo">WEEKOFF</span> Weekly off</li>
              <li><span class="sal-key sal-k-hol">H</span> Holiday</li>
              <li><span class="sal-key sal-k-we"></span> Weekend</li>
              <li><span class="sal-key sal-k-past"></span> Past date (reason needed)</li>
              <li><span class="sal-key sal-k-ro"></span> Cannot be changed</li>
              <li><span class="sal-key sal-k-lock">&#128274;</span> Period locked / closed</li>
              <li><span class="sal-key sal-k-other">Other</span> Another department</li>
              <li><span class="sal-key sal-k-clr">Cleared</span> Cleared</li>
              <li><span class="sal-key sal-k-stale">!</span> No longer matches the configuration</li>
              <li><span class="sal-key sal-k-pend"></span> Unsaved change</li>
              <li><span class="sal-key sal-k-out"></span> Outside the employee's payroll period</li>
            </ul>

            <div class="sal-actions" id="sal-actions">
              <div class="sal-reason" id="a-reason-wrap" hidden>
                <label for="a-reason" id="a-reason-label">Reason for the change</label>
                <textarea class="form-control input-sm" id="a-reason" rows="2" maxlength="500"></textarea>
                <span class="shm-err" id="a-reason-err"></span>
              </div>
              <div class="sal-abtns">
                <span class="sal-pending" id="a-pending" aria-live="polite">No unsaved changes.</span>
                <button type="button" class="btn sal-btn-save" id="b-save" disabled>Save</button>
                <button type="button" class="btn sal-btn-cancel" id="b-cancel" disabled>Cancel</button>
                <button type="button" class="btn sal-btn-plain" id="b-close">Close</button>
              </div>
            </div>
          </div>
        </section>
      </div>
    </section>
  </section>
</section>

<dialog class="sal-dlg" id="d-cell" aria-labelledby="c-title">
  <form method="dialog" id="c-form" novalidate>
    <h5 id="c-title"></h5>
    <dl class="sal-facts" id="c-facts"></dl>
    <div class="sal-dmsg" id="c-ro" hidden></div>
    <fieldset id="c-choices">
      <legend>Allocation</legend>
      <div class="sal-opts" id="c-opts"></div>
    </fieldset>
    <label class="sal-claim" id="c-claim-wrap" hidden><input type="checkbox" id="c-claim"> <span id="c-claim-text"></span></label>
    <label class="sal-claim" id="c-hol-wrap" hidden><input type="checkbox" id="c-hol"> <span id="c-hol-text"></span></label>
    <div class="sal-note" id="c-note-wrap">
      <label for="c-note" id="c-note-label">Note</label>
      <input class="form-control input-sm" id="c-note" maxlength="255" autocomplete="off">
    </div>
    <span class="shm-err" id="c-err" role="alert"></span>
    <div class="sal-dbtns">
      <button type="button" class="btn btn-sm sal-btn-save" id="c-ok">Apply</button>
      <button type="button" class="btn btn-sm sal-btn-plain" id="c-cancel">Cancel</button>
    </div>
  </form>
</dialog>

<dialog class="sal-dlg" id="d-warn" aria-labelledby="w-title">
  <form method="dialog" novalidate>
    <h5 id="w-title">Confirm the warnings</h5>
    <p>The changes create these situations. Tick each one to confirm it and save anyway, or go back and change the allocation.</p>
    <ul class="sal-wlist" id="w-list"></ul>
    <div class="sal-dbtns">
      <button type="button" class="btn btn-sm sal-btn-save" id="w-ok" disabled>Confirm and save</button>
      <button type="button" class="btn btn-sm sal-btn-plain" id="w-cancel">Back</button>
    </div>
  </form>
</dialog>

<dialog class="sal-dlg" id="d-pub" aria-labelledby="u-title">
  <form method="dialog" novalidate>
    <h5 id="u-title">Publish</h5>
    <dl class="sal-facts" id="u-facts"></dl>
    <div class="sal-dmsg" id="u-block" hidden></div>
    <label for="u-note" id="u-note-label">Note</label>
    <textarea class="form-control input-sm" id="u-note" rows="2" maxlength="500"></textarea>
    <span class="shm-err" id="u-err" role="alert"></span>
    <ul class="sal-wlist" id="u-issues" hidden></ul>
    <div class="sal-dbtns">
      <button type="button" class="btn btn-sm sal-btn-publish" id="u-ok">Publish</button>
      <button type="button" class="btn btn-sm sal-btn-plain" id="u-cancel">Cancel</button>
    </div>
  </form>
</dialog>
<?PHP echo $basic_js_details_array['basic']; ?>
<?PHP if ($installed) { ?><script src="assets/js/att_shift_allocation.js?v=<?PHP echo $e($v); ?>"></script><?PHP } ?>
</body>
</html>
