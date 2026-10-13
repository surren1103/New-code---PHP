<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/staff_transport_report_lib.php');
cis_str_require_access(basename(__FILE__));      // page right, refused when the page has no menu entry (fail-closed); everything below is read-only

$str_db=$GLOBALS["__CIS_MYSQLI"];
$str_today=date('Y-m-d');
$str_opts=cis_str_options($str_db,$str_today);
$str_parsed=cis_str_filters($_GET,$str_opts);
$str_f=$str_parsed['f'];
$str_errors=$str_parsed['errors'];
$str_user=(string)$a_username;
$str_log=function($op,$text) use ($url_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username){ insert_log(array($url_ref,$op,'Successful',addslashes($text),(string)$a_user_dt,(string)$a_user_ip,(string)$a_user_os,(string)$a_username)); };

/* ---- Excel export and print view: every matching allocation, same filters, same access ---- */
$str_mode=(($_GET['export'] ?? '')==='xls') ? 'export' : ((($_GET['print'] ?? '')==='1') ? 'print' : '');
if($str_mode!=='')
{
  if($str_errors) { header('HTTP/1.1 400 Bad Request'); echo 'The filters are not valid: '.htmlspecialchars(implode(' ',$str_errors),ENT_QUOTES); exit; }
  $str_rows=cis_str_data($str_db,$str_f,$str_today);
  $str_sum=cis_str_summary($str_db,$str_f,$str_today);
  $str_log($str_mode==='export' ? 'Export' : 'Print',cis_str_filter_text($str_f,$str_opts).' => '.count($str_rows).' allocation(s)');
  if($str_mode==='export')
  {
    cis_str_export_xlsx($str_rows,$str_opts,$str_f,$str_sum,$str_user,'staff_transport_report_'.date('Ymd_His').'.xlsx');
    exit;
  }
  header('Content-Type: text/html; charset=utf-8');
  echo cis_str_print_html($str_rows,$str_opts,$str_f,$str_sum,$str_user);
  exit;
}

/* ---- the page ---- */
$str_page=(isset($_GET['page']) && is_string($_GET['page']) && ctype_digit($_GET['page']) && (int)$_GET['page']>0) ? (int)$_GET['page'] : 1;
$str_summary=array('allocations'=>0,'staff'=>0,'pickup'=>0,'drops'=>0,'enabled'=>0,'disabled'=>0,'discontinued'=>0,'by_bus'=>array(),'by_stop'=>array());
$str_rows=array(); $str_pager=''; $str_start=0;
if(!$str_errors)
{
  $str_summary=cis_str_summary($str_db,$str_f,$str_today);
  $str_link=cis_str_query($str_f);
  $str_pagenation=call_pagenation($str_summary['allocations'],basename(__FILE__),$str_page,($str_link!=='' ? $str_link.'&' : ''),CIS_STR_PAGE_SIZE);
  $str_start=(int)$str_pagenation[1];
  $str_pager=$str_pagenation[0];
  $str_rows=cis_str_data($str_db,$str_f,$str_today,$str_start,CIS_STR_PAGE_SIZE);
}
$str_orphans=cis_str_orphans($str_db);
$str_h=function($v){ return htmlspecialchars((string)$v,ENT_QUOTES | ENT_SUBSTITUTE,'UTF-8'); };
$str_sel=function($cur,$val){ return (string)$cur===(string)$val ? ' selected' : ''; };
$str_log('View',cis_str_filter_text($str_f,$str_opts));
$str_qs=cis_str_query($str_f);
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic']; ?>
    <style>
      .str-cards { display:flex; flex-wrap:wrap; gap:12px; margin:0 0 16px; }
      .str-card { flex:1 1 150px; border:1px solid #E5EAF0; border-radius:8px; padding:12px 14px; background:#fff; }
      .str-card .n { font-size:24px; font-weight:700; line-height:1.2; } .str-card .l { color:#718096; font-size:12px; }
      .str-actions .btn { margin:0 6px 6px 0; }
      #str_table th, #str_table td { vertical-align:middle; }
      .str-break { display:inline-block; vertical-align:top; margin:0 24px 12px 0; }
      .str-break table { min-width:260px; }
    </style>
  </head>
  <body>
    <section id="container" class="">
        <!--header start-->
        <?PHP   require('header.php'); ?>
        <!--header end-->
        <!--sidebar start-->
           <?PHP   require('sidebar.php'); ?>
        <!--sidebar end-->
        <!--main content start-->
        <section id="main-content">
            <section class=" wrapper">
           <?PHP   echo $breadcrumb_details ;	?>
                <div class="row">
          <?PHP
          if($bs_sidebar_details !='')
          echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
          else
          echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
           ?>
           <div class="col-lg-12">
            <section class="panel">
              <header class="panel-heading">Staff Transport Report</header>
              <div class="panel-body">
                <form method="get" class="cmxform form-horizontal tasi-form" id="str_filter_form" action="<?PHP echo $str_h(basename(__FILE__)); ?>">
                  <div class="form-group">
                    <label class="control-label col-sm-2" for="q_id">Staff ID</label>
                    <div class="col-sm-3"><input type="text" class="form-control" name="q_id" id="q_id" maxlength="70" value="<?PHP echo $str_h($str_f['q_id']); ?>" /></div>
                    <label class="control-label col-sm-2" for="q_name">Staff Name</label>
                    <div class="col-sm-3"><input type="text" class="form-control" name="q_name" id="q_name" maxlength="100" value="<?PHP echo $str_h($str_f['q_name']); ?>" /></div>
                  </div>
                  <div class="form-group">
                    <label class="control-label col-sm-2" for="dept">Department</label>
                    <div class="col-sm-3"><select name="dept" id="dept" class="form-control"><option value="">All</option>
                      <?PHP foreach($str_opts['departments'] as $k=>$v) echo '<option value="'.$str_h($k).'"'.$str_sel($str_f['dept'],$k).'>'.$str_h($v).'</option>'; ?></select></div>
                    <label class="control-label col-sm-2" for="desg">Designation</label>
                    <div class="col-sm-3"><select name="desg" id="desg" class="form-control"><option value="">All</option>
                      <?PHP foreach($str_opts['designations'] as $k=>$v) echo '<option value="'.$str_h($k).'"'.$str_sel($str_f['desg'],$k).'>'.$str_h($v).'</option>'; ?></select></div>
                  </div>
                  <div class="form-group">
                    <label class="control-label col-sm-2" for="bus">Bus Number</label>
                    <div class="col-sm-3"><select name="bus" id="bus" class="form-control"><option value="">All</option><option value="__none__"<?PHP echo $str_sel($str_f['bus'],'__none__'); ?>>(No bus assigned)</option>
                      <?PHP foreach($str_opts['buses'] as $k=>$v) echo '<option value="'.$str_h($k).'"'.$str_sel($str_f['bus'],$k).'>'.$str_h($v).'</option>'; ?></select></div>
                    <label class="control-label col-sm-2" for="stop">Stopping Point</label>
                    <div class="col-sm-3"><select name="stop" id="stop" class="form-control"><option value="">All</option><option value="__none__"<?PHP echo $str_sel($str_f['stop'],'__none__'); ?>>(No stopping assigned)</option>
                      <?PHP foreach($str_opts['stops'] as $k=>$v) echo '<option value="'.$str_h($k).'"'.$str_sel($str_f['stop'],$k).'>'.$str_h($v).'</option>'; ?></select></div>
                  </div>
                  <div class="form-group">
                    <label class="control-label col-sm-2" for="trip">Trip</label>
                    <div class="col-sm-3"><select name="trip" id="trip" class="form-control"><option value="">All</option>
                      <?PHP foreach($str_opts['trips'] as $k=>$v) echo '<option value="'.$str_h($k).'"'.$str_sel($str_f['trip'],$k).'>'.($v>0 ? $str_h($v) : 'Not set').'</option>'; ?></select></div>
                    <label class="control-label col-sm-2" for="status">Allocation status</label>
                    <div class="col-sm-3"><select name="status" id="status" class="form-control"><option value="">All</option><option value="1"<?PHP echo $str_sel($str_f['status'],'1'); ?>>Enabled</option><option value="0"<?PHP echo $str_sel($str_f['status'],'0'); ?>>Disabled</option></select></div>
                  </div>
                  <div class="form-group">
                    <label class="control-label col-sm-2" for="pickup">Pickup</label>
                    <div class="col-sm-3"><select name="pickup" id="pickup" class="form-control"><option value="">All</option><option value="1"<?PHP echo $str_sel($str_f['pickup'],'1'); ?>>Yes</option><option value="0"<?PHP echo $str_sel($str_f['pickup'],'0'); ?>>No</option></select></div>
                    <label class="control-label col-sm-2" for="drop">Drop</label>
                    <div class="col-sm-3"><select name="drop" id="drop" class="form-control"><option value="">All</option><option value="1"<?PHP echo $str_sel($str_f['drop'],'1'); ?>>Yes</option><option value="0"<?PHP echo $str_sel($str_f['drop'],'0'); ?>>No</option></select></div>
                  </div>
                  <div class="form-group">
                    <label class="control-label col-sm-2" for="staff_status">Staff</label>
                    <div class="col-sm-3"><select name="staff_status" id="staff_status" class="form-control"><option value="active"<?PHP echo $str_sel($str_f['staff_status'],'active'); ?>>Active staff</option><option value="relieved"<?PHP echo $str_sel($str_f['staff_status'],'relieved'); ?>>Relieved staff</option><option value="all"<?PHP echo $str_sel($str_f['staff_status'],'all'); ?>>Active and relieved</option></select></div>
                    <div class="col-sm-5 str-actions">
                      <button type="submit" class="btn btn-danger" id="str_apply">Apply Filter</button>
                      <a class="btn btn-default" id="str_clear" href="<?PHP echo $str_h(basename(__FILE__)); ?>">Clear Filters</a>
                      <a class="btn btn-info<?PHP echo $str_errors ? ' disabled' : ''; ?>" id="str_export" href="<?PHP echo $str_h(basename(__FILE__).'?'.cis_str_query($str_f,array('export'=>'xls'))); ?>"><i class="fa fa-file-excel-o"></i> Export XLS</a>
                      <a class="btn btn-info<?PHP echo $str_errors ? ' disabled' : ''; ?>" id="str_print" target="_blank" rel="noopener" href="<?PHP echo $str_h(basename(__FILE__).'?'.cis_str_query($str_f,array('print'=>'1'))); ?>"><i class="fa fa-print"></i> Print</a>
                    </div>
                  </div>
                </form>
              </div>
            </section>

            <?PHP if($str_errors) { echo '<div class="alert alert-danger" id="str_errors"><strong>The report was not run.</strong> '.$str_h(implode(' ',$str_errors)).' Choose a value from the lists, or press Clear Filters.</div>'; } ?>

            <section class="panel">
              <header class="panel-heading">Summary <small class="text-muted">- <?PHP echo $str_h(cis_str_filter_text($str_f,$str_opts)); ?></small></header>
              <div class="panel-body">
                <div class="str-cards" id="str_summary">
                  <div class="str-card"><div class="n" id="s_alloc"><?PHP echo (int)$str_summary['allocations']; ?></div><div class="l">Transport allocations</div></div>
                  <div class="str-card"><div class="n" id="s_staff"><?PHP echo (int)$str_summary['staff']; ?></div><div class="l">Distinct staff members</div></div>
                  <div class="str-card"><div class="n" id="s_pickup"><?PHP echo (int)$str_summary['pickup']; ?></div><div class="l">Pickup allocations</div></div>
                  <div class="str-card"><div class="n" id="s_drop"><?PHP echo (int)$str_summary['drops']; ?></div><div class="l">Drop allocations</div></div>
                  <div class="str-card"><div class="n" id="s_enabled"><?PHP echo (int)$str_summary['enabled']; ?></div><div class="l">Enabled allocations</div></div>
                  <div class="str-card"><div class="n" id="s_disabled"><?PHP echo (int)$str_summary['disabled']; ?></div><div class="l">Disabled allocations</div></div>
                </div>
                <p class="help-block">Counts are for the whole filtered result, not only this page. A staff member with two allocations counts twice in <em>allocations</em> and once in <em>distinct staff</em>. Pickup / Drop are counted from the allocation's own Pickup / Drop setting.<?PHP if((int)$str_summary['discontinued']>0) echo ' '.(int)$str_summary['discontinued'].' allocation(s) are marked discontinued.'; ?></p>
                <?PHP if(!$str_errors && $str_summary['allocations']>0) { ?>
                <div id="str_breakdown">
                  <div class="str-break"><strong>By bus</strong><table class="table table-condensed table-bordered"><thead><tr><th>Bus</th><th>Allocations</th><th>Staff</th></tr></thead><tbody>
                    <?PHP foreach($str_summary['by_bus'] as $b) echo '<tr><td>'.($b['k']!=='' ? $str_h($b['k']) : '<span class="text-muted">(no bus)</span>').'</td><td>'.(int)$b['allocations'].'</td><td>'.(int)$b['staff'].'</td></tr>'; ?></tbody></table></div>
                  <div class="str-break"><strong>By stopping point</strong><table class="table table-condensed table-bordered"><thead><tr><th>Stopping</th><th>Allocations</th><th>Staff</th></tr></thead><tbody>
                    <?PHP foreach($str_summary['by_stop'] as $b) echo '<tr><td>'.($b['k']!=='' ? $str_h($b['label']!==null && $b['label']!=='' ? stripslashes($b['label']) : ($str_opts['stops'][(string)(int)$b['k']] ?? 'Stopping #'.$b['k'])) : '<span class="text-muted">(no stopping)</span>').'</td><td>'.(int)$b['allocations'].'</td><td>'.(int)$b['staff'].'</td></tr>'; ?></tbody></table></div>
                </div>
                <?PHP } ?>
              </div>
            </section>

            <section class="panel">
              <header class="panel-heading">Transport allocations</header>
              <div class="panel-body">
                <div class="table-responsive">
                  <table class="table table-hover table-bordered" id="str_table">
                    <thead><tr><?PHP foreach(cis_str_columns() as $c) echo '<th>'.$str_h($c).'</th>'; ?></tr></thead>
                    <tbody>
                    <?PHP
                    $str_n=$str_start;
                    foreach($str_rows as $str_r)
                    {
                      $d=cis_str_display($str_r,$str_opts);
                      echo '<tr><td>'.(++$str_n).'</td>';
                      foreach(array('code','name','dept','desg','bus','stop','trip','pickup','drop','status') as $k) echo '<td>'.$str_h($d[$k]).'</td>';
                      echo '</tr>';
                    }
                    if(count($str_rows)==0)
                    echo '<tr id="str_empty"><td colspan="11" class="text-center text-muted">'.($str_errors ? 'No data: the filters are not valid.' : 'No transport allocations match the selected filters.').'</td></tr>';
                    ?>
                    </tbody>
                  </table>
                </div>
                <?PHP if($str_summary['allocations']>0) echo '<div class="text-muted">Showing '.($str_start+1).' to '.($str_start+count($str_rows)).' of '.(int)$str_summary['allocations'].' allocation(s)</div>'; ?>
                <div class="text-center"><?PHP echo $str_pager; ?></div>
                <?PHP if($str_orphans>0) echo '<p class="help-block" id="str_orphans">'.(int)$str_orphans.' transport allocation(s) belong to a staff record that no longer exists and are not listed.</p>'; ?>
              </div>
            </section>
           </div>
                  </aside>
                </div>
            </section>
        </section>
        <!--main content end-->
    </section>
  <span id="update_script">  </span> <?PHP   echo $basic_js_details_array['basic'] ?>
  </body>
</html>
