<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs
if(!defined('CACHE_REFRESH')) define('CACHE_REFRESH','1');
include_once('staff_attendance.php');   // getAvailableLeave() - the one calculation of the available balance
require_once(dirname(__FILE__) . '/staff_cl_el_lib.php');

$cl_db=$GLOBALS["__CIS_MYSQLI"];
$cl_dt=(string)($a_user_dt ?? date('Y-m-d H:i:s')); $cl_ip=(string)($a_user_ip ?? ''); $cl_os=(string)($a_user_os ?? ''); $cl_user=(string)($a_username ?? '');   // never null: insert_log() would print a deprecation notice into the JSON reply
$cl_csrf=cis_clel_csrf_token();
$report='';
if(!empty($_SESSION['cis_clel_flash'])){ $report=$_SESSION['cis_clel_flash']; unset($_SESSION['cis_clel_flash']); }
$cl_reset_sel=!empty($_SESSION['cis_clel_reset_sel']); unset($_SESSION['cis_clel_reset_sel']);

function cis_clel_json($data,$status=200){ http_response_code($status); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); echo json_encode($data); exit; }
function cis_clel_back($html){ $_SESSION['cis_clel_flash']=$html; header('Location: '.strtok($_SERVER['REQUEST_URI'],'?').(isset($_POST['return_page']) && ctype_digit((string)$_POST['return_page']) && (int)$_POST['return_page']>1 ? '?page='.(int)$_POST['return_page'] : '')); exit; }

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $cl_action=$_POST['action'] ?? ((($_POST['Submit'] ?? '')=='Update') ? 'save' : '');
  $cl_ajax=in_array($cl_action,array('preview'),true);

  if(!in_array($cl_action,array('save','preview','clear'),true))
  {
    cis_clel_back(cis_clel_alert('err','<strong>Oops!</strong> Unknown request. Nothing was changed.'));
  }
  if(!cis_clel_csrf_ok())
  {
    insert_log(array($url_ref,$cl_action,'Unsuccessful','CSRF token missing or invalid',$cl_dt,$cl_ip,$cl_os,$cl_user));
    if($cl_ajax) cis_clel_json(array('ok'=>false,'error'=>'The security token is missing or expired. Reload the page and try again.'),403);
    cis_clel_back(cis_clel_alert('err','<strong>Oops!</strong> The security token is missing or expired. Reload the page and try again. Nothing was changed.'));
  }

  /* ---------------- Clear CL / EL / OD, step 1: preview (changes nothing) ---------------- */
  if($cl_action=='preview')
  {
    $cl_type=$_POST['leave_type'] ?? '';
    $cl_scope=$_POST['scope'] ?? '';
    if(!isset(cis_clel_types()[$cl_type])) cis_clel_json(array('ok'=>false,'error'=>'Choose CL, EL or OD.'),422);
    if($cl_scope=='all')
    {
      $cl_ids=cis_clel_all_ids($cl_db);       // the explicit all-staff operation: the server builds the list, never the browser
      if(count($cl_ids)==0) cis_clel_json(array('ok'=>false,'error'=>'There are no active employees.'),422);
    }
    elseif($cl_scope=='selected')
    {
      $cl_v=cis_clel_validate_ids($cl_db,$_POST['staff'] ?? null);   // missing / empty list is an error, never "all"
      if(!$cl_v['ok']) cis_clel_json(array('ok'=>false,'error'=>$cl_v['error']),422);
      $cl_ids=$cl_v['ids'];
    }
    else cis_clel_json(array('ok'=>false,'error'=>'Choose the employees first.'),422);

    $cl_prev=cis_clel_preview($cl_db,$cl_type,$cl_ids);
    if(!$cl_prev['ok']) cis_clel_json(array('ok'=>false,'error'=>$cl_prev['error']),422);
    $cl_token=cis_clel_store_preview($cl_scope,$cl_prev);
    $cl_html='';
    $cl_shown=0;
    foreach($cl_prev['rows'] as $cl_r)
    {
      if(!$cl_r['will_change']) continue;
      if(++$cl_shown>200) break;
      $cl_html.='<tr><td>'.htmlspecialchars($cl_r['code'],ENT_QUOTES).'</td><td>'.htmlspecialchars($cl_r['name'],ENT_QUOTES).'</td><td class="text-right">'.htmlspecialchars($cl_r['value'],ENT_QUOTES).'</td><td class="text-right">blank</td></tr>';
    }
    cis_clel_json(array('ok'=>true,'token'=>$cl_token,'type'=>$cl_type,'scope'=>$cl_scope,'requested'=>$cl_prev['requested'],'changing'=>$cl_prev['changing'],'unchanged'=>$cl_prev['unchanged'],
      'rows_html'=>$cl_html,'rows_shown'=>min($cl_shown,200),'phrase'=>($cl_scope=='all' ? CIS_CLEL_ALL_PHRASE : '')));
  }

  /* ---------------- Clear CL / EL / OD, step 2: execute exactly what was previewed ---------------- */
  if($cl_action=='clear')
  {
    $cl_token=$_POST['preview_token'] ?? '';
    $cl_peek=(is_string($cl_token) && is_array($_SESSION['cis_clel_previews'] ?? null)) ? ($_SESSION['cis_clel_previews'][$cl_token] ?? null) : null;
    if(!$cl_peek) cis_clel_back(cis_clel_alert('warn','<strong>Nothing was changed.</strong> This confirmation has expired or was already used. Choose the employees and the leave type again.'));
    if(($cl_peek['scope'] ?? '')=='all' && (($_POST['confirm_all'] ?? '')!==CIS_CLEL_ALL_PHRASE))
      cis_clel_back(cis_clel_alert('err','<strong>Nothing was changed.</strong> The all-staff confirmation text was not entered correctly.'));
    $cl_prev=cis_clel_take_preview($cl_token);     // single use: a second submit of the same confirmation finds nothing
    if(!$cl_prev) cis_clel_back(cis_clel_alert('warn','<strong>Nothing was changed.</strong> This confirmation has expired or was already used.'));

    // the employees must still be active; anybody who is not is reported as failed, never silently dropped or included
    $cl_snap=$cl_prev['snapshot'];
    $cl_chk=cis_clel_validate_ids($cl_db,array_map('strval',array_keys($cl_snap)));
    $cl_inactive=array();
    if(!$cl_chk['ok'])
    {
      $cl_ok=array_flip(array_map('strval',cis_clel_all_ids($cl_db)));
      foreach($cl_snap as $cl_pk=>$cl_val){ if(!isset($cl_ok[(string)$cl_pk])){ $cl_inactive[$cl_pk]='no longer an active employee'; unset($cl_snap[$cl_pk]); } }
    }
    $cl_res=cis_clel_apply($cl_db,$cl_prev['type'],$cl_snap,$cl_user,$cl_ip,$cl_dt);
    foreach($cl_inactive as $cl_pk=>$cl_why){ $cl_res['failed'][$cl_pk]=$cl_why; $cl_res['requested']++; }

    $cl_okc=count($cl_res['cleared']); $cl_failc=count($cl_res['failed']); $cl_same=count($cl_res['unchanged']);
    insert_log(array($url_ref,'Clear '.$cl_prev['type'],($cl_failc==0 && $cl_res['error']=='') ? 'Successful' : 'Unsuccessful',cis_clel_audit_text('clear',$cl_prev['type'],$cl_prev['scope'],$cl_res),$cl_dt,$cl_ip,$cl_os,$cl_user));
    $cl_msg='<strong>'.($cl_failc==0 ? 'Done.' : 'Finished with problems.').'</strong> Manual '.htmlspecialchars($cl_prev['type']).' opening balance removed for <strong>'.$cl_okc.'</strong> employee(s); '
      .$cl_same.' had none to remove; <strong>'.$cl_failc.'</strong> failed. Leave requests, attendance and payroll were not touched; the balances shown now follow the policy calculation.';
    if($cl_failc>0)
    {
      $cl_msg.='<ul>';
      $cl_i=0;
      foreach($cl_res['failed'] as $cl_pk=>$cl_why){ if(++$cl_i>20){ $cl_msg.='<li>… and '.($cl_failc-20).' more (see the audit log)</li>'; break; } $cl_msg.='<li>staff #'.(int)$cl_pk.': '.htmlspecialchars($cl_why,ENT_QUOTES).'</li>'; }
      $cl_msg.='</ul>';
    }
    $_SESSION['cis_clel_reset_sel']=1;     // the operation ran: the page then forgets the remembered selection so a stale one cannot be cleared again by accident
    cis_clel_back(cis_clel_alert($cl_failc==0 && $cl_res['error']=='' ? 'ok' : 'err',$cl_msg));
  }

  /* ---------------- Save: edit the manual opening balances typed in the table ---------------- */
  if($cl_action=='save')
  {
    $cl_s=$_POST['s_id'] ?? array(); $cl_r=$_POST['r_id'] ?? array();
    $cl_n=array('comp_cl'=>$_POST['comp_cl'] ?? array(),'comp_el'=>$_POST['comp_el'] ?? array(),'comp_od'=>$_POST['comp_od'] ?? array());
    $cl_o=array('comp_cl'=>$_POST['o_cl'] ?? array(),'comp_el'=>$_POST['o_el'] ?? array(),'comp_od'=>$_POST['o_od'] ?? array());
    $cl_saved=array(); $cl_problems=array();
    $cl_locked=false;
    try
    {
      mysqli_query($cl_db,'LOCK TABLES staff_att_cl WRITE');
      $cl_locked=true;
      for($i=0;$i<count($cl_s);$i++)
      {
        $pk=(is_string($cl_s[$i]) && ctype_digit($cl_s[$i])) ? (int)$cl_s[$i] : 0;
        if($pk<1) continue;
        $new=array(); $old=array(); $bad=false; $changed=false;
        foreach($cl_n as $col=>$arr)
        {
          $new[$col]=trim((string)($arr[$i] ?? '')); $old[$col]=trim((string)($cl_o[$col][$i] ?? ''));
          if(!cis_clel_valid_amount($new[$col])) $bad=true;
          if($new[$col]!==$old[$col]) $changed=true;
        }
        if($bad){ $cl_problems[]='staff #'.$pk.': a value is not a number up to 999.99 - not saved'; continue; }
        if(!$changed) continue;                                  // only rows the administrator really edited are written
        $cur=cis_clel_overrides($cl_db,array($pk))[$pk] ?? null;
        if($cur)
        {
          $stmt=mysqli_prepare($cl_db,'UPDATE staff_att_cl SET comp_cl=?, comp_el=?, comp_od=?, updated_dt=?, updated_ip=?, updated_by=? WHERE id=? AND staff_id=? AND del=1 AND comp_cl=? AND comp_el=? AND comp_od=?');
          mysqli_stmt_bind_param($stmt,'ssssssiisss',$new['comp_cl'],$new['comp_el'],$new['comp_od'],$cl_dt,$cl_ip,$cl_user,$cur['row_id'],$pk,$old['comp_cl'],$old['comp_el'],$old['comp_od']);
          mysqli_stmt_execute($stmt);
          $ok=(mysqli_stmt_affected_rows($stmt)>=1);
          mysqli_stmt_close($stmt);
          if($ok) $cl_saved[]=$pk.':'.implode('/',$old).'->'.implode('/',$new); else $cl_problems[]='staff #'.$pk.': changed by someone else meanwhile - not saved, reload and edit again';
        }
        else
        {
          if($old['comp_cl']!=='' || $old['comp_el']!=='' || $old['comp_od']!==''){ $cl_problems[]='staff #'.$pk.': the record was removed meanwhile - not saved'; continue; }
          $stmt=mysqli_prepare($cl_db,'INSERT INTO staff_att_cl(staff_id, comp_cl, comp_el, comp_od, created_dt, created_ip, created_by, updated_dt, updated_ip, updated_by) VALUES (?,?,?,?,?,?,?,?,?,?)');
          mysqli_stmt_bind_param($stmt,'isssssssss',$pk,$new['comp_cl'],$new['comp_el'],$new['comp_od'],$cl_dt,$cl_ip,$cl_user,$cl_dt,$cl_ip,$cl_user);
          mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt);
          $cl_saved[]=$pk.':new->'.implode('/',$new);
        }
      }
    }
    catch(Throwable $e)
    {
      error_log('[CIS available CL] save failed: '.$e->getMessage());
      $cl_problems[]='database error - the remaining rows were not saved';
    }
    finally { if($cl_locked){ try{ mysqli_query($cl_db,'UNLOCK TABLES'); }catch(Throwable $e){} } }
    insert_log(array($url_ref,'Update',count($cl_problems)==0 ? 'Successful' : 'Unsuccessful','saved[staff_pk:old(cl/el/od)->new]='.implode(', ',$cl_saved).(count($cl_problems) ? ' problems='.implode(' | ',$cl_problems) : ''),$cl_dt,$cl_ip,$cl_os,$cl_user));
    $cl_msg='<strong>'.(count($cl_problems)==0 ? 'Success!' : 'Saved with problems.').'</strong> '.count($cl_saved).' row(s) saved.';
    if(count($cl_problems)){ $cl_msg.='<ul>'; foreach($cl_problems as $cl_p) $cl_msg.='<li>'.htmlspecialchars($cl_p,ENT_QUOTES).'</li>'; $cl_msg.='</ul>'; }
    cis_clel_back(cis_clel_alert(count($cl_problems)==0 ? 'ok' : 'err',$cl_msg));
  }
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$cl_dt,$cl_ip,$cl_os,$cl_user);
insert_log($log_object);
}

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>
    <style>
      /* only spacing / layout; colours, borders, buttons and table styles come from the shared RIT theme (erp-modern.css) */
      .clel-toolbar { display:flex; flex-wrap:wrap; align-items:center; gap:8px; margin-bottom:12px; }
      .clel-toolbar .btn, .clel-toolbar .btn-group { margin:0; }
      .clel-toolbar .dropdown-menu > li > a.clel-danger { color:#a94442; font-weight:600; }
      #clel_selinfo { margin:0 0 12px; padding:9px 14px; min-height:40px; }
      .clel-tablewrap { overflow-x:auto; max-width:100%; border:0; }
      #sample_1 { min-width:760px; }
      .clel-meta { text-align:right; margin:0 0 6px; }
      .clel-selcell { cursor:pointer; width:34px; }
      .clel-selcell input { cursor:pointer; }
      #sample_1 > tbody > tr > td, #sample_1 > thead > tr > th { vertical-align:middle; }
      #sample_1 > thead > tr > th { white-space:normal; }
      #sample_1 input.form-control { min-width:52px; height:32px; padding:4px 8px; }
      .clel-bal { white-space:nowrap; font-weight:600; }
      .clel-na { color:#a94442; font-weight:400; }
      #clel_modal_rows { max-height:260px; overflow:auto; }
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
           <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>
                    <div class="col-lg-12">
            <section class="panel">
              <header class="panel-heading">Available CL / EL / OD</header>
                        <div class="panel-body">

            <?PHP
            $sql_section_region="SELECT id FROM staff_profile_tb WHERE ".cis_clel_active_where();
            $total_pages=mysqli_num_rows(mysqli_query($cl_db, $sql_section_region));
            $limit=CIS_CLEL_PAGE_SIZE;
            $start=0;
            $page=$_REQUEST['page'];
            $pagenation_details=call_pagenation($total_pages,$url,$page,$news_link_details,$limit);
            if($pagenation_details[1])
            $start=$pagenation_details[1];
            if(($start+$limit)>$total_pages) $current_count=$total_pages; else $current_count=($start+$limit);
            ?>

            <div class="clel-toolbar">
                <div class="btn-group">
                  <button type="button" class="btn btn-info dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" id="clel_select_menu"><i class="fa fa-check-square-o"></i> Select Staff <span class="caret"></span></button>
                  <ul class="dropdown-menu" role="menu">
                    <li><a href="#" id="clel_sel_page">Select this page (<span id="clel_page_n"><?PHP echo max(0,$current_count-$start); ?></span> employees)</a></li>
                    <li><a href="#" id="clel_sel_none">Clear selection</a></li>
                    <li class="divider"></li>
                    <li><a href="#" id="clel_sel_all" class="clel-danger">Select ALL staff in the system (<?PHP echo (int)$total_pages; ?> employees)</a></li>
                  </ul>
                </div>
                <button type="button" class="btn btn-warning clel-clear" data-type="CL" disabled>Clear CL</button>
                <button type="button" class="btn btn-warning clel-clear" data-type="EL" disabled>Clear EL</button>
                <button type="button" class="btn btn-warning clel-clear" data-type="OD" disabled>Clear OD</button>
                <a class="btn btn-default" href="<?PHP echo htmlspecialchars(strtok($_SERVER['REQUEST_URI'],'?').($page>1 ? '?page='.(int)$page : ''),ENT_QUOTES); ?>"><i class="fa fa-refresh"></i> Refresh</a>
            </div>
            <div id="clel_selinfo" class="alert alert-info" role="status" aria-live="polite">No employee selected.</div>
            <p class="help-block">"Available" is calculated by the leave rules (policy + opening balance - leave taken). The <strong>Opening</strong> columns are the manual opening balances kept in the table; a blank means "none - follow the policy". <strong>Clear</strong> removes only that one manual opening balance for the selected employees; leave requests, attendance and payroll are never changed.</p>

            <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
              <input type="hidden" name="csrf_token" value="<?PHP echo htmlspecialchars($cl_csrf,ENT_QUOTES); ?>" />
              <input type="hidden" name="action" value="save" />
              <input type="hidden" name="return_page" value="<?PHP echo (int)$page; ?>" />

                 <div class="form-group ">
                         <div  class="col-sm-12">
                         <div class="clel-meta text-muted">
                         <?PHP
                      if($total_pages>0)
                      echo 'Showing '.($start+1).' to '.($current_count).' of '.$total_pages.' entries';
                      else
                      echo 'Showing 0 to 0 of 0 entries';
                                      ?>
                      </div>
                                  </div>
                                 </div>

    <div class="form-group ">
                               <div class="col-sm-12">
                            <div class="table-responsive clel-tablewrap">
                            <table class="table table-hover" id="sample_1">
                              <thead>
                                <tr>
                                  <th nowrap width="3%"><input type="checkbox" id="clel_check_page" title="Select / unselect every employee on this page" aria-label="Select every employee on this page" /></th>
                                  <th nowrap width="4%">#</th>
                                  <th nowrap width="9%">Staff ID </th>
                                  <th nowrap width="25%">Staff Name </th>
                                  <th nowrap width="9%">Date of Joining  </th>
                                  <th nowrap width="8%">Available CL</th>
                                  <th nowrap width="8%">Available EL</th>
                                  <th nowrap width="8%">Available OD</th>
                                  <th nowrap width="8%" title="Manual opening balance (blank = none)">Opening CL</th>
                                  <th nowrap width="8%" title="Manual opening balance (blank = none)">Opening EL</th>
                                  <th nowrap width="8%" title="Manual opening balance (blank = none)">Opening OD</th>
                                </tr>
                              </thead>
                              <tbody>
      <?PHP
  $sql_section_region='SELECT * FROM staff_profile_tb WHERE '.cis_clel_active_where().' ORDER BY staff_id ASC LIMIT '.(int)$start.','.(int)$limit;
  $result_section_region=mysqli_query($cl_db, $sql_section_region);
  $cl_page_rows=array();
  while(($cl_row=mysqli_fetch_assoc($result_section_region))!=false) $cl_page_rows[]=$cl_row;
  $row_count=count($cl_page_rows);
  if($row_count>0){
  // one query for the opening balances of the whole page (was one query per row)
  $cl_overrides=cis_clel_overrides($cl_db,array_map(function($r){ return (int)$r['id']; },$cl_page_rows));
  $counter=$start;
  foreach($cl_page_rows as $row_section_region)
  {
  $s_id=$row_section_region['id'];
  $staff_id=$row_section_region['staff_id'];
  $staff_name=$row_section_region['staff_name'];
  $staff_initial=$row_section_region['staff_initial'];
  $staff_title=$row_section_region['staff_title'];
  $joined_date=$row_section_region['joined_date'];

  if($joined_date!='0000-00-00' && $joined_date)
  $joined_date=date('d-m-Y',strtotime($joined_date));
  else
  $joined_date='';

  if($staff_title)$staff_title.='. ';
  $staff_name=trim($staff_title.' '.$staff_initial.' '.$staff_name);

  $ov=$cl_overrides[(int)$s_id] ?? array('row_id'=>'','comp_cl'=>'','comp_el'=>'','comp_od'=>'');
  $avail=cis_clel_available($s_id,$row_section_region['att_category']);
  $cell=function($v){ return $v==='n/a' ? '<span class="clel-na" title="The balance could not be calculated for this employee">n/a</span>' : htmlspecialchars($v,ENT_QUOTES); };

  echo '<tr class="odd gradeX" >
  <td class="clel-selcell"><input type="checkbox" class="clel-sel" value="'.(int)$s_id.'" aria-label="Select '.htmlspecialchars($staff_id,ENT_QUOTES).'" /></td>
  <td>'.(++$counter).'</td>
  <td>'.htmlspecialchars($staff_id,ENT_QUOTES).'
  <input name="s_id[]" type="hidden" value="'.(int)$s_id.'" />
  <input name="r_id[]" type="hidden" value="'.htmlspecialchars((string)$ov['row_id'],ENT_QUOTES).'" />
  <input name="o_cl[]" type="hidden" value="'.htmlspecialchars($ov['comp_cl'],ENT_QUOTES).'" />
  <input name="o_el[]" type="hidden" value="'.htmlspecialchars($ov['comp_el'],ENT_QUOTES).'" />
  <input name="o_od[]" type="hidden" value="'.htmlspecialchars($ov['comp_od'],ENT_QUOTES).'" /></td>
  <td>'.htmlspecialchars($staff_name,ENT_QUOTES).'</td>
  <td>'.htmlspecialchars($joined_date,ENT_QUOTES).'</td>
  <td class="clel-bal">'.$cell($avail['cl']).'</td>
  <td class="clel-bal">'.$cell($avail['el']).'</td>
  <td class="clel-bal">'.$cell($avail['od']).'</td>
  <td><input name="comp_cl[]" class="form-control" type="text" maxlength="6" value="'.htmlspecialchars($ov['comp_cl'],ENT_QUOTES).'" /></td>
  <td><input name="comp_el[]" class="form-control" type="text" maxlength="6" value="'.htmlspecialchars($ov['comp_el'],ENT_QUOTES).'" /></td>
  <td><input name="comp_od[]" class="form-control" type="text" maxlength="6" value="'.htmlspecialchars($ov['comp_od'],ENT_QUOTES).'" /></td>
  </tr>';
  }

  }else{
  echo '<tr class="odd gradeX"><td colspan="11">No data available</td> </tr>';
  }
  ?>



                              </tbody>
                            </table>
                            </div>
                          </div>
                          </div>
                          <div class="form-group ">
                        <div class="col-sm-offset-2 col-sm-10 padding-tb15">
                              <button class="btn btn-lg btn-danger" id="clel_save" name="Submit" type="submit" value="Update">Save opening balances</button>
                        </div>  </div>
                 <div class="col-sm-12">
                 <div  class="text-center">
                  <?PHP echo  $pagenation_details[0] ?>
                            </div>
                </div>
                </form>
              </div>
                    </section>
                    </div>
                  </aside>


                </div>



            </section>
        </section>
        <!--main content end-->
    </section>

    <!-- Clear confirmation: filled by the server-side preview -->
    <div class="modal fade" id="clel_modal" tabindex="-1" role="dialog" aria-labelledby="clel_modal_title">
      <div class="modal-dialog" role="document"><div class="modal-content">
        <div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
          <h4 class="modal-title" id="clel_modal_title">Clear</h4></div>
        <div class="modal-body">
          <p id="clel_modal_text"></p>
          <div id="clel_modal_rows"><table class="table table-condensed"><thead><tr><th>Staff ID</th><th>Name</th><th class="text-right">Opening now</th><th class="text-right">After</th></tr></thead><tbody></tbody></table></div>
          <div id="clel_modal_all" style="display:none;"><p class="text-danger"><strong>This is a system-wide operation.</strong> Type <code><?PHP echo CIS_CLEL_ALL_PHRASE; ?></code> to confirm:</p>
            <input type="text" id="clel_all_text" class="form-control" autocomplete="off" /></div>
        </div>
        <div class="modal-footer">
          <form method="post" id="clel_clear_form" style="display:inline;">
            <input type="hidden" name="csrf_token" value="<?PHP echo htmlspecialchars($cl_csrf,ENT_QUOTES); ?>" />
            <input type="hidden" name="action" value="clear" />
            <input type="hidden" name="preview_token" id="clel_token" value="" />
            <input type="hidden" name="confirm_all" id="clel_confirm_all" value="" />
            <input type="hidden" name="return_page" value="<?PHP echo (int)$page; ?>" />
            <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-danger" id="clel_confirm_btn">Confirm</button>
          </form>
        </div>
      </div></div>
    </div>

  <span id="update_script">  </span> <?PHP   echo $basic_js_details_array['basic'] ?>
   <script>
   (function(){
     var CSRF = <?PHP echo json_encode($cl_csrf); ?>, TOTAL = <?PHP echo (int)$total_pages; ?>, KEY = 'clel_selection_v1', RESET = <?PHP echo $cl_reset_sel ? 'true' : 'false'; ?>;
     // ONE source of truth: sel (employee id -> 1, so an id can never be counted twice) and allMode. Everything on screen is drawn from it by render().
     var sel = {}, allMode = false, busy = false, pendingPhrase = '', notice = '';
     if (!RESET) {
       try {
         var s = JSON.parse(sessionStorage.getItem(KEY) || '{}');
         allMode = s.all === true;
         if (s.ids && typeof s.ids === 'object' && !Array.isArray(s.ids)) { for (var k in s.ids) { if (/^[1-9][0-9]{0,8}$/.test(k) && s.ids[k]) sel[k] = 1; } }
       } catch (e) {}
     }
     function persist(){ try { sessionStorage.setItem(KEY, JSON.stringify({ids: sel, all: allMode})); } catch (e) {} }
     function ids(){ return Object.keys(sel); }
     function count(){ return allMode ? TOTAL : ids().length; }
     function pageIds(){ return $('.clel-sel').map(function(){ return this.value; }).get(); }
     function render(){
       var n = count(), boxes = $('.clel-sel');
       boxes.each(function(){ this.checked = allMode || !!sel[this.value]; });                 // rows stay clickable in every mode
       var on = boxes.filter(':checked').length, hdr = document.getElementById('clel_check_page');
       if (hdr) { hdr.checked = boxes.length > 0 && on === boxes.length; hdr.indeterminate = on > 0 && on < boxes.length; }
       $('.clel-clear').prop('disabled', n === 0 || busy);
       var box = $('#clel_selinfo'), html;
       if (allMode) {
         box.attr('class', 'alert alert-danger');
         html = '<span class="label label-danger">ALL STAFF</span> All <strong>' + TOTAL + '</strong> employees in the system are selected (not only this page). Clicking a row, Select this page or Clear selection ends all-staff mode.';
       } else {
         box.attr('class', 'alert ' + (n === 0 ? 'alert-info' : 'alert-success'));
         html = n === 0 ? 'No employee selected.' : '<strong>' + n + '</strong> employee(s) selected' + (on !== n ? ' (' + on + ' on this page, ' + (n - on) + ' on other pages)' : '') + '.';
       }
       box.html(html + (notice ? ' <em>' + notice + '</em>' : ''));
       persist();
     }
     // leaving all-staff mode never expands or guesses: the individual selection starts empty, and the page says so
     function leaveAll(){ if (allMode) { allMode = false; sel = {}; notice = 'All-staff mode ended; individual selection started.'; return true; } notice = ''; return false; }
     $(document).on('change', '.clel-sel', function(){
       if (!leaveAll()) { if (this.checked) sel[this.value] = 1; else delete sel[this.value]; }
       else if (this.checked) sel[this.value] = 1;
       render();
     });
     $(document).on('click', 'td.clel-selcell', function(e){ if (e.target.tagName !== 'INPUT') $(this).find('.clel-sel').trigger('click'); });   // the whole cell is a click target
     $('#clel_check_page').on('change', function(){
       var on = this.checked, wasAll = leaveAll();
       if (!wasAll || on) { $.each(pageIds(), function(i, v){ if (on) sel[v] = 1; else delete sel[v]; }); }
       render();
     });
     $('#clel_sel_page').on('click', function(e){ e.preventDefault(); leaveAll(); $.each(pageIds(), function(i, v){ sel[v] = 1; }); render(); });
     $('#clel_sel_all').on('click', function(e){ e.preventDefault(); sel = {}; allMode = true; notice = ''; render(); });
     $('#clel_sel_none').on('click', function(e){ e.preventDefault(); sel = {}; allMode = false; notice = ''; render(); });

     $('.clel-clear').on('click', function(){
       if (busy || count() === 0 || (!allMode && ids().length === 0)) return;
       var type = $(this).data('type'); busy = true; render();
       var data = { csrf_token: CSRF, action: 'preview', leave_type: type, scope: allMode ? 'all' : 'selected' };
       if (!allMode) data['staff[]'] = ids();
       $.ajax({ type: 'POST', url: location.pathname, data: data, dataType: 'json' }).done(function(r){
         busy = false; render();
         if (!r.ok) { alert(r.error || 'The request could not be prepared.'); return; }
         $('#clel_modal_title').text('Clear ' + r.type + ' for ' + r.requested + ' selected employee(s)?');
         $('#clel_modal_text').html('This removes the <strong>manual ' + r.type + ' opening balance</strong> of <strong>' + r.changing + '</strong> of the ' + r.requested + ' employee(s) ('
           + r.unchanged + ' have none, so nothing changes for them). Their balance then follows the normal policy calculation. <strong>Leave applications, attendance records and leave history are not changed</strong> and the other two leave types are not touched. '
           + 'The previous values are written to the audit log.');
         $('#clel_modal_rows tbody').html(r.rows_html || '<tr><td colspan="4" class="text-muted">No selected employee has a manual ' + r.type + ' opening balance.</td></tr>');
         if (r.rows_shown >= 200 && r.changing > 200) $('#clel_modal_rows tbody').append('<tr><td colspan="4" class="text-muted">… showing the first 200 of ' + r.changing + '</td></tr>');
         $('#clel_token').val(r.token); pendingPhrase = r.phrase || '';
         $('#clel_modal_all').toggle(!!pendingPhrase); $('#clel_all_text').val(''); $('#clel_confirm_all').val('');
         $('#clel_confirm_btn').prop('disabled', false);
         $('#clel_modal').modal('show');
       }).fail(function(x){ busy = false; render(); var m = 'The request failed.'; try { m = JSON.parse(x.responseText).error || m; } catch (e) {} alert(m); });
     });
     $('#clel_clear_form').on('submit', function(e){
       if (pendingPhrase) { if ($('#clel_all_text').val() !== pendingPhrase) { e.preventDefault(); alert('Type ' + pendingPhrase + ' exactly to confirm the all-staff operation.'); return; } $('#clel_confirm_all').val($('#clel_all_text').val()); }
       $('#clel_confirm_btn').prop('disabled', true);   // one submission only (the server also accepts each confirmation once)
     });
     $('#signupForm').on('submit', function(){ $('#clel_save').prop('disabled', true); });
     render();
   })();
   </script>

  </body>
</html>
