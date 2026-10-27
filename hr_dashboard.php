<?PHP
/*
 * HR dashboard - NEW page, separate from the existing dashboard.php (which is not changed). NO PAYROLL DATA is shown here.
 * The page is a shell: every figure comes from hr_dashboard_api.php (read only), and every card opens a detail list built from the same rows
 * as its count. Metric definitions and open business questions: hr_dashboard_lib.php.
 */
session_start();
if (empty($_SESSION['empusername_login'])) { header('location:logout'); exit; }
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
require('widget.php');
require_once(__DIR__ . '/page_gate.php');
require_once(__DIR__ . '/hr_dashboard_lib.php');
if (!hrd_access_allowed()) { http_response_code(403); echo 'You do not have access to the dashboard.'; exit; }
$hrd_links = hrd_related_links();
$hrd_v = @filemtime(__DIR__ . '/assets/js/hr_dashboard.js') . '-' . @filemtime(__DIR__ . '/assets/css/hr_dashboard.css');
$e = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>New Dashboard</title>
  <?PHP echo $basic_style_details_array['basic']; ?>
  <link rel="stylesheet" href="assets/css/hr_dashboard.css?v=<?PHP echo $e($hrd_v); ?>">
</head>
<body>
<section id="container">
  <?PHP require('header.php'); ?>
  <?PHP require('sidebar.php'); ?>
  <section id="main-content">
    <section class="wrapper">
      <div class="hrd" id="hrd">

        <header class="hrd-head">
          <div>
            <h1 class="hrd-title">New Dashboard</h1>
            <p class="hrd-period" id="hrd-period" aria-live="polite">Loading…</p>
          </div>
          <form class="hrd-filters" id="hrd-filters" onsubmit="return false;">
            <label>Period
              <select id="f-preset">
                <option value="today">Today</option>
                <option value="yesterday">Yesterday</option>
                <option value="date">A single day</option>
                <option value="week">This week</option>
                <option value="month">This month</option>
                <option value="prev_month">Previous month</option>
                <option value="period">Attendance period (policy start day)</option>
                <option value="custom">Custom range</option>
              </select>
            </label>
            <label class="hrd-from">From <input type="date" id="f-from"></label>
            <label class="hrd-to">To <input type="date" id="f-to"></label>
            <label>Category <select id="f-category"><option value="">All</option></select></label>
            <label>Department <select id="f-department"><option value="">All</option></select></label>
            <button type="button" class="hrd-btn" id="f-apply">Apply</button>
          </form>
        </header>

        <div class="hrd-alert" id="hrd-error" role="alert" hidden></div>

        <section class="hrd-section" aria-labelledby="h-summary">
          <h2 id="h-summary">At a glance <small id="att-day"></small></h2>
          <div class="hrd-cards" id="cards-summary"></div>
        </section>

        <section class="hrd-section" aria-labelledby="h-att">
          <h2 id="h-att">Attendance <small>scheduled staff on the selected day</small></h2>
          <div class="hrd-grid">
            <div class="hrd-panel"><h3>No clock-in - leave or absent</h3><div class="hrd-cards hrd-cards--sm" id="cards-ns"></div></div>
            <div class="hrd-panel"><h3>Clock in / out</h3><div class="hrd-cards hrd-cards--sm" id="cards-io"></div></div>
          </div>
          <div class="hrd-panel"><h3>By category</h3><div class="hrd-table-wrap" id="tbl-att-cat"></div></div>
          <div class="hrd-panel"><h3>By department</h3><div class="hrd-table-wrap" id="tbl-att-dept"></div></div>
        </section>

        <section class="hrd-section" aria-labelledby="h-leave">
          <h2 id="h-leave">Leave requests <small>requests whose dates overlap the selected period</small></h2>
          <div class="hrd-grid">
            <div class="hrd-panel"><h3>Pre-Leave</h3><div class="hrd-cards hrd-cards--sm" id="cards-pre"></div><div id="types-pre"></div></div>
            <div class="hrd-panel"><h3>Post-Leave</h3><div class="hrd-cards hrd-cards--sm" id="cards-post"></div><div id="types-post"></div></div>
          </div>
          <div class="hrd-panel"><h3>OFF (compensatory off) <small id="off-day"></small></h3><div class="hrd-cards hrd-cards--sm" id="cards-off"></div></div>
        </section>

        <section class="hrd-section" aria-labelledby="h-staff">
          <h2 id="h-staff">Staff and data quality</h2>
          <div class="hrd-cards hrd-cards--sm" id="cards-staff"></div>
          <div class="hrd-grid">
            <div class="hrd-panel"><h3>By category</h3><div class="hrd-table-wrap" id="tbl-staff-cat"></div></div>
            <div class="hrd-panel"><h3>By department</h3><div class="hrd-table-wrap" id="tbl-staff-dept"></div></div>
          </div>
        </section>

        <section class="hrd-section" aria-labelledby="h-trend">
          <h2 id="h-trend">Trends <small id="trend-note"></small></h2>
          <div class="hrd-panel"><div id="chart-daily" class="hrd-chart" role="img" aria-label="Daily staff with a biometric punch and staff on leave"></div></div>
        </section>

        <?PHP if ($hrd_links) { ?>
        <section class="hrd-section" aria-labelledby="h-links">
          <h2 id="h-links">Related pages</h2>
          <div class="hrd-links">
            <?PHP foreach ($hrd_links as $l) { ?>
            <a class="hrd-linkcard" href="<?PHP echo $e($l['href']); ?>"><strong><?PHP echo $e($l['label']); ?></strong><span><?PHP echo $e($l['hint']); ?></span></a>
            <?PHP } ?>
          </div>
        </section>
        <?PHP } ?>

        <section class="hrd-section" aria-labelledby="h-dec">
          <h2 id="h-dec">Definitions waiting for a decision</h2>
          <div class="hrd-panel"><div class="hrd-table-wrap" id="tbl-decisions"></div></div>
        </section>
      </div>

      <div class="hrd-modal" id="hrd-modal" role="dialog" aria-modal="true" aria-labelledby="m-title" hidden>
        <div class="hrd-modal__box">
          <header class="hrd-modal__head">
            <div><h3 id="m-title"></h3><p id="m-sub"></p></div>
            <button type="button" class="hrd-btn hrd-btn--ghost" id="m-close" aria-label="Close">&times;</button>
          </header>
          <div class="hrd-modal__tools">
            <input type="search" id="m-search" placeholder="Search staff ID, name…" aria-label="Search">
            <span id="m-count"></span>
            <a id="m-action" class="hrd-link" hidden></a>
          </div>
          <div class="hrd-table-wrap" id="m-table"></div>
          <nav class="hrd-pager" id="m-pager" aria-label="Pages"></nav>
        </div>
      </div>
    </section>
  </section>
</section>
<?PHP echo $basic_js_details_array['basic']; /* the shared shell scripts every admin page loads: header menus, session poll, log.js */ ?>
<script src="staff/assets/libs/apexcharts/apexcharts.min.js"></script>
<script src="assets/js/hr_dashboard.js?v=<?PHP echo $e($hrd_v); ?>"></script>
</body>
</html>
