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
$cl_reset_staged=!empty($_SESSION['cis_clel_reset_staged']); unset($_SESSION['cis_clel_reset_staged']);   // a finished Save / Clear / Reset forgets a staged bulk fill

function cis_clel_json($data,$status=200){ http_response_code($status); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); echo json_encode($data); exit; }
function cis_clel_back($html){
  global $cl_db;
  $_SESSION['cis_clel_flash']=$html;
  // the validated filter (re-read from the hidden fields) and the page number are kept, so the administrator lands where they were
  $q=cis_clel_filter_query(cis_clel_filter($cl_db,$_POST['f_cat'] ?? null,$_POST['f_fs'] ?? null));
  if(isset($_POST['return_page']) && ctype_digit((string)$_POST['return_page']) && (int)$_POST['return_page']>1) $q.='page='.(int)$_POST['return_page'];
  header('Location: '.strtok($_SERVER['REQUEST_URI'],'?').($q!=='' ? '?'.rtrim($q,'&') : '')); exit;
}

/* Filter helpers for the Category / Staff drop-downs (read-only JSON; same page gate as the page itself). */
if($_SERVER['REQUEST_METHOD']=='GET' && (($_GET['staff_list'] ?? '')==='1' || ($_GET['scope_ids'] ?? '')==='1' || ($_GET['bulk_scope'] ?? '')==='1'))
{
  if(($_GET['staff_list'] ?? '')==='1')
  {
    // the OPTIONS of the Staff drop-down: the active employees of the chosen categories, or every active employee when no category is chosen
    // (so a Staff ID can be searched straight away). This is a list to choose from, never a selection.
    $cl_f=cis_clel_filter($cl_db,$_GET['cat'] ?? null,null);
    if($cl_f['error']!=='') cis_clel_json(array('ok'=>false,'error'=>$cl_f['error']),422);
    cis_clel_json(array('ok'=>true,'staff'=>$cl_f['eligible']));
  }
  if(($_GET['bulk_scope'] ?? '')==='1')
  {
    // read-only: the employees (and the current value of ONE opening column) a bulk fill would cover, so Save can protect against stale values
    $cl_col=cis_clel_col_of($_GET['type'] ?? '');
    $cl_bs=$_GET['scope'] ?? '';
    if($cl_col===null) cis_clel_json(array('ok'=>false,'error'=>'Choose CL, EL or OD.'),422);
    if($cl_bs==='filter')
    {
      $cl_f=cis_clel_filter($cl_db,$_GET['cat'] ?? null,$_GET['fs'] ?? null);
      if($cl_f['error']!=='') cis_clel_json(array('ok'=>false,'error'=>$cl_f['error']),422);
      if(!$cl_f['active']) cis_clel_json(array('ok'=>false,'error'=>'No filter is active.'),422);
    }
    elseif($cl_bs==='system') $cl_f=null;
    else cis_clel_json(array('ok'=>false,'error'=>'Choose the scope first.'),422);
    $cl_b=cis_clel_bulk_items($cl_db,$cl_col,$cl_bs,$cl_f);
    if(count($cl_b['ids'])==0) cis_clel_json(array('ok'=>false,'error'=>'No employees match.'),422);
    cis_clel_json(array('ok'=>true,'count'=>count($cl_b['ids']),'with_record'=>$cl_b['with_record'],'without_record'=>$cl_b['without_record'],'total_active'=>cis_clel_active_count($cl_db),'items'=>$cl_b['items']));
  }
  // every employee id the current filter matches ("select all matching the filter"); refuses when no filter is active so it can never mean "everybody"
  $cl_f=cis_clel_filter($cl_db,$_GET['cat'] ?? null,$_GET['fs'] ?? null);
  if($cl_f['error']!=='') cis_clel_json(array('ok'=>false,'error'=>$cl_f['error']),422);
  if(!$cl_f['active']) cis_clel_json(array('ok'=>false,'error'=>'No filter is active.'),422);
  $cl_scope_ids=cis_clel_filter_ids($cl_db,$cl_f);
  cis_clel_json(array('ok'=>true,'ids'=>$cl_scope_ids,'count'=>count($cl_scope_ids)));
}

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $cl_action=$_POST['action'] ?? ((($_POST['Submit'] ?? '')=='Update') ? 'save' : '');
  $cl_ajax=in_array($cl_action,array('preview','preview_reset'),true);

  if(!in_array($cl_action,array('save','preview','clear','preview_reset','reset'),true))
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
    if(!isset(cis_clel_types()[$cl_type])) cis_clel_json(array('ok'=>false,'error'=>'Choose CL, EL or OD.'),422);
    $cl_sc=cis_clel_scope_from_post($cl_db,$_POST,true);             // selected ids (validated, inside the page's filter) or the explicit all-staff operation
    if(!$cl_sc['ok']) cis_clel_json(array('ok'=>false,'error'=>$cl_sc['error']),422);
    $cl_scope=$cl_sc['scope']; $cl_ids=$cl_sc['ids'];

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
    if(($cl_peek['op'] ?? 'clear')!=='clear') cis_clel_back(cis_clel_alert('warn','<strong>Nothing was changed.</strong> This confirmation belongs to a different action. Start again.'));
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
    $_SESSION['cis_clel_reset_sel']=1; $_SESSION['cis_clel_reset_staged']=1;     // the operation ran: the page then forgets the remembered selection so a stale one cannot be cleared again by accident
    cis_clel_back(cis_clel_alert($cl_failc==0 && $cl_res['error']=='' ? 'ok' : 'err',$cl_msg));
  }

  /* ---------------- Reset to Zero, step 1: preview (changes nothing). Selected employees only - never all staff ---------------- */
  if($cl_action=='preview_reset')
  {
    $cl_sc=cis_clel_scope_from_post($cl_db,$_POST,false);
    if(!$cl_sc['ok']) cis_clel_json(array('ok'=>false,'error'=>$cl_sc['error']),422);
    $cl_prev=cis_clel_reset_preview($cl_db,$cl_sc['ids']);
    if(count($cl_prev['snapshot'])==0) cis_clel_json(array('ok'=>false,'error'=>'None of the selected employees has an opening-balance record, so there is nothing to reset. Records are never created by this action.'),422);
    $cl_pf=$cl_sc['filter'] ?? null;
    $cl_token=cis_clel_store_preview('selected',$cl_prev,array('op'=>'reset','filter'=>array('cat'=>$cl_pf ? $cl_pf['cats'] : array(),'fs'=>$cl_pf ? $cl_pf['staff'] : array()),'no_record'=>count($cl_prev['no_record'])));
    $cl_html=''; $cl_shown=0;
    foreach($cl_prev['rows'] as $cl_r)
    {
      if(!$cl_r['will_change']) continue;
      if(++$cl_shown>200) break;
      $cl_f=function($v){ return $v==='' ? '<span class="text-muted">blank</span>' : htmlspecialchars($v,ENT_QUOTES); };
      $cl_html.='<tr><td>'.htmlspecialchars($cl_r['code'],ENT_QUOTES).'</td><td>'.htmlspecialchars($cl_r['name'],ENT_QUOTES).'</td><td class="text-right">'.$cl_f($cl_r['cl']).'</td><td class="text-right">'.$cl_f($cl_r['el']).'</td><td class="text-right">'.$cl_f($cl_r['od']).'</td></tr>';
    }
    $cl_none_html=''; $cl_ni=0;
    foreach($cl_prev['no_record'] as $cl_r)
    {
      if(++$cl_ni>50){ $cl_none_html.='<li>&hellip; and '.(count($cl_prev['no_record'])-50).' more</li>'; break; }
      $cl_none_html.='<li>'.htmlspecialchars($cl_r['code'].' - '.$cl_r['name'],ENT_QUOTES).'</li>';
    }
    cis_clel_json(array('ok'=>true,'token'=>$cl_token,'requested'=>$cl_prev['requested'],'changing'=>$cl_prev['changing'],'unchanged'=>$cl_prev['unchanged'],'no_record'=>count($cl_prev['no_record']),
      'rows_html'=>$cl_html,'rows_shown'=>min($cl_shown,200),'no_record_html'=>$cl_none_html));
  }

  /* ---------------- Reset to Zero, step 2: execute exactly what was previewed ---------------- */
  if($cl_action=='reset')
  {
    $cl_token=$_POST['preview_token'] ?? '';
    $cl_peek=(is_string($cl_token) && is_array($_SESSION['cis_clel_previews'] ?? null)) ? ($_SESSION['cis_clel_previews'][$cl_token] ?? null) : null;
    if(!$cl_peek || ($cl_peek['op'] ?? '')!=='reset') cis_clel_back(cis_clel_alert('warn','<strong>Nothing was changed.</strong> This confirmation has expired, was already used, or belongs to a different action. Choose the employees and press Reset to Zero again.'));
    if(($_POST['confirm_reset'] ?? '')!=='1') cis_clel_back(cis_clel_alert('err','<strong>Nothing was changed.</strong> The reset was not confirmed. Tick the confirmation box in the preview and try again.'));
    $cl_prev=cis_clel_take_preview($cl_token);     // single use
    if(!$cl_prev) cis_clel_back(cis_clel_alert('warn','<strong>Nothing was changed.</strong> This confirmation has expired or was already used.'));

    $cl_snap=$cl_prev['snapshot'];
    // the employees must still be active and, when the preview was filtered, still inside that filter: anybody who is not is reported as failed, never widened or silently dropped
    $cl_all_ok=array_flip(array_map('intval',cis_clel_all_ids($cl_db)));
    $cl_allowed=null;
    $cl_pf=cis_clel_filter($cl_db,$cl_prev['filter']['cat'] ?? array(),$cl_prev['filter']['fs'] ?? array());
    if($cl_pf['error']!=='') cis_clel_back(cis_clel_alert('err','<strong>Nothing was changed.</strong> The filter used for the preview is no longer valid ('.htmlspecialchars($cl_pf['error'],ENT_QUOTES).'). Start again.'));
    if($cl_pf['active']) $cl_allowed=array_flip(cis_clel_filter_ids($cl_db,$cl_pf));
    $cl_pre_failed=array();
    foreach($cl_snap as $cl_pk=>$cl_val)
    {
      if(!isset($cl_all_ok[(int)$cl_pk])){ $cl_pre_failed[(int)$cl_pk]='no longer an active employee'; unset($cl_snap[$cl_pk]); }
    }
    $cl_res=cis_clel_apply_reset($cl_db,$cl_snap,$cl_allowed,$cl_user,$cl_ip,$cl_dt);
    foreach($cl_pre_failed as $cl_pk=>$cl_why){ $cl_res['failed'][$cl_pk]=$cl_why; $cl_res['requested']++; }

    $cl_okc=count($cl_res['reset']); $cl_failc=count($cl_res['failed']); $cl_same=count($cl_res['unchanged']); $cl_nrec=(int)($cl_prev['no_record'] ?? 0);
    insert_log(array($url_ref,'Reset to zero',($cl_failc==0 && $cl_res['error']=='') ? 'Successful' : 'Unsuccessful',cis_clel_reset_audit_text($cl_prev['scope'],$cl_res,array_fill(0,$cl_nrec,1)),$cl_dt,$cl_ip,$cl_os,$cl_user));
    $cl_msg='<strong>'.($cl_failc==0 ? 'Done.' : 'Finished with problems.').'</strong> Opening CL, EL and OD set to <strong>0</strong> for <strong>'.$cl_okc.'</strong> employee(s); '
      .$cl_same.' were already 0; <strong>'.$cl_failc.'</strong> failed; '.$cl_nrec.' without an opening-balance record were not processed (no record was created). Leave requests, attendance and payroll were not touched.';
    if($cl_failc>0)
    {
      $cl_msg.='<ul>';
      $cl_i=0;
      foreach($cl_res['failed'] as $cl_pk=>$cl_why){ if(++$cl_i>20){ $cl_msg.='<li>&hellip; and '.($cl_failc-20).' more (see the audit log)</li>'; break; } $cl_msg.='<li>staff #'.(int)$cl_pk.': '.htmlspecialchars($cl_why,ENT_QUOTES).'</li>'; }
      $cl_msg.='</ul>';
    }
    $_SESSION['cis_clel_reset_sel']=1; $_SESSION['cis_clel_reset_staged']=1;
    cis_clel_back(cis_clel_alert($cl_failc==0 && $cl_res['error']=='' ? 'ok' : 'err',$cl_msg));
  }

  /* ---------------- Save: edit the manual opening balances typed in the table ---------------- */
  if($cl_action=='save')
  {
    $cl_s=$_POST['s_id'] ?? array(); $cl_r=$_POST['r_id'] ?? array();
    $cl_n=array('comp_cl'=>$_POST['comp_cl'] ?? array(),'comp_el'=>$_POST['comp_el'] ?? array(),'comp_od'=>$_POST['comp_od'] ?? array());
    $cl_o=array('comp_cl'=>$_POST['o_cl'] ?? array(),'comp_el'=>$_POST['o_el'] ?? array(),'comp_od'=>$_POST['o_od'] ?? array());
    $cl_saved=array(); $cl_problems=array();
    // a staged bulk fill (employees on other pages): validated first, with the other tables, before the table lock below
    $cl_bp=cis_clel_bulk_parse($cl_db,$_POST['bulk_json'] ?? '',$_POST);
    $cl_bulk=$cl_bp['bulk'];
    if(!$cl_bp['ok']) $cl_problems[]='bulk fill not applied: '.$cl_bp['error'];
    $cl_page_pks=array(); foreach((array)$cl_s as $cl_sv) if(is_string($cl_sv) && ctype_digit($cl_sv)) $cl_page_pks[(int)$cl_sv]=true;
    $cl_bulk_res=null;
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
      if($cl_bulk)
      {
        // employees on the saved page were handled by the loop above (their fields carry the filled value); the rest, one column only, guarded by the prepared old value
        $cl_bulk_res=cis_clel_apply_bulk($cl_db,$cl_bulk,$cl_page_pks,$cl_user,$cl_ip,$cl_dt);
        foreach($cl_bulk_res['saved'] as $cl_bpk=>$cl_bchg) $cl_saved[]=$cl_bpk.':'.$cl_bulk['col'].':'.$cl_bchg.'(bulk)';
        foreach($cl_bulk_res['problems'] as $cl_bpr) $cl_problems[]=$cl_bpr;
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
    if($cl_bulk_res) $cl_msg.=' The bulk fill of <strong>'.htmlspecialchars(strtoupper(substr($cl_bulk['col'],5)),ENT_QUOTES).'</strong> (value '.($cl_bulk['val']==='' ? 'blank' : htmlspecialchars($cl_bulk['val'],ENT_QUOTES)).') stored '.count($cl_bulk_res['saved']).' employee(s) on other pages ('.(int)$cl_bulk_res['created'].' new record(s)); '.(int)$cl_bulk_res['skipped'].' already had that value.';
    if(count($cl_problems)){ $cl_msg.='<ul>'; foreach($cl_problems as $cl_p) $cl_msg.='<li>'.htmlspecialchars($cl_p,ENT_QUOTES).'</li>'; $cl_msg.='</ul>'; }
    $_SESSION['cis_clel_reset_staged']=1;      // whatever was staged has now been saved (or refused): the page starts clean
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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>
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
      .clel-ms-actions { padding:6px 10px; border-bottom:1px solid #e5eaf0; font-size:12px; }
      .clel-ms-actions a { margin-right:12px; white-space:nowrap; }
      .clel-ms-actions a.disabled { color:#a0aab4; pointer-events:none; }
      .clel-ms-count { color:#526273; font-weight:600; display:block; margin-top:2px; }
      #clel_modal .modal-dialog, #clel_reset_modal .modal-dialog, #clel_fill_modal .modal-dialog { margin-top:90px; }   /* below the fixed RIT header */
      #sample_1 .clel-fill-col { font-size:11px; font-weight:400; text-transform:none; }
      #sample_1 input.clel-staged { background-color:#fff8e1 !important; }
      #clel_staged, #clel_fillmsg { margin:0 0 12px; }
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
            <?PHP
            // ---- Category / Staff filter (validated on the server; GET so a filtered view can be reloaded, bookmarked and paged) ----
            $cl_filter=cis_clel_filter($cl_db,$_GET['cat'] ?? null,$_GET['fs'] ?? null);
            $cl_categories=cis_clel_categories($cl_db);
            $cl_system_total=cis_clel_active_count($cl_db);              // the explicit all-staff operation always means the whole system
            $cl_link=cis_clel_filter_query($cl_filter);                 // keeps the filter in the pagination links
            $cl_sig=implode(',',$cl_filter['cats']).'|'.implode(',',$cl_filter['staff']);   // identifies the filter the remembered selection belongs to
            $cl_picked=array_flip($cl_filter['staff'] ?: array_map(function($e){ return $e['id']; },($_GET['fs'] ?? null) ? $cl_filter['eligible'] : array()));
            ?>
            <section class="panel">
              <header class="panel-heading">Filter</header>
              <div class="panel-body">
                <form method="get" class="cmxform form-horizontal tasi-form" id="clel_filter_form" action="<?PHP echo htmlspecialchars(strtok($_SERVER['REQUEST_URI'],'?'),ENT_QUOTES); ?>">
                  <div class="form-group ">
                    <label class="control-label col-sm-2" for="cl_category">Category</label>
                    <div class="col-sm-3">
                      <select name="cat[]" id="cl_category" multiple class="form-control">
                      <?PHP
                      foreach($cl_categories as $cl_cid=>$cl_cname)
                      echo '<option value="'.(int)$cl_cid.'"'.(in_array($cl_cid,$cl_filter['cats'],true) ? ' selected' : '').'>'.htmlspecialchars($cl_cname,ENT_QUOTES).'</option>';
                      ?>
                      </select>
                    </div>
                    <label class="control-label col-sm-1" for="cl_staff">Staff</label>
                    <div class="col-sm-4">
                      <select name="fs[]" id="cl_staff" multiple class="form-control">
                      <?PHP
                      // rebuilt for the chosen categories with the ticked staff kept; the script fills it when the category changes
                      foreach($cl_filter['eligible'] as $cl_e)
                      echo '<option value="'.(int)$cl_e['id'].'"'.(isset($cl_picked[$cl_e['id']]) ? ' selected' : '').'>'.htmlspecialchars($cl_e['code'].' - '.$cl_e['name'],ENT_QUOTES).'</option>';
                      ?>
                      </select>
                      <span class="help-block" id="cl_staff_info" style="margin-bottom:0;">Type a Staff ID or a name to search.</span>
                    </div>
                  </div>
                  <div class="form-group ">
                    <label class="control-label col-sm-2"> </label>
                    <div class="col-sm-8">
                      <button type="submit" class="btn btn-lg btn-danger" id="clel_filter_go">Go</button>
                      <a class="btn btn-lg btn-default" id="clel_filter_reset" href="<?PHP echo htmlspecialchars(strtok($_SERVER['REQUEST_URI'],'?'),ENT_QUOTES); ?>">Reset</a>
                      <span class="help-block" style="display:inline-block; margin:0 0 0 10px;">Blank = every employee, as before. The filter only chooses which employees are listed below.</span>
                    </div>
                  </div>
                </form>
              </div>
            </section>

            <section class="panel">
              <header class="panel-heading">Available CL / EL / OD</header>
                        <div class="panel-body">

            <?PHP
            $total_pages=$cl_filter['error']==='' ? cis_clel_filter_count($cl_db,$cl_filter) : 0;   // employees matching the filter (= every active employee without a filter)
            $limit=CIS_CLEL_PAGE_SIZE;
            $start=0;
            $page=$_REQUEST['page'];
            $pagenation_details=call_pagenation($total_pages,$url,$page,$cl_link,$limit);
            if($pagenation_details[1])
            $start=$pagenation_details[1];
            if(($start+$limit)>$total_pages) $current_count=$total_pages; else $current_count=($start+$limit);
            ?>

            <div class="clel-toolbar">
                <div class="btn-group">
                  <button type="button" class="btn btn-info dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" id="clel_select_menu"><i class="fa fa-check-square-o"></i> Select Staff <span class="caret"></span></button>
                  <ul class="dropdown-menu" role="menu">
                    <li><a href="#" id="clel_sel_page">Select this page (<span id="clel_page_n"><?PHP echo max(0,$current_count-$start); ?></span> employees)</a></li>
                    <?PHP if($cl_filter['active'] && $cl_filter['error']==='' && $total_pages>0) echo '<li><a href="#" id="clel_sel_filter">Select all matching the filter ('.(int)$total_pages.' employees)</a></li>'; ?>
                    <li><a href="#" id="clel_sel_none">Clear selection</a></li>
                    <li class="divider"></li>
                    <li><a href="#" id="clel_sel_all" class="clel-danger">Select ALL staff in the system (<?PHP echo (int)$cl_system_total; ?> employees)<?PHP if($cl_filter['active']) echo ' - the whole system, ignores the filter'; ?></a></li>
                  </ul>
                </div>
                <button type="button" class="btn btn-warning clel-clear" data-type="CL" disabled>Clear CL</button>
                <button type="button" class="btn btn-warning clel-clear" data-type="EL" disabled>Clear EL</button>
                <button type="button" class="btn btn-warning clel-clear" data-type="OD" disabled>Clear OD</button>
                <button type="button" class="btn btn-danger clel-reset" id="clel_reset_btn" disabled title="Stores 0 as the opening CL, EL and OD of the selected employees (existing records only)">Reset to Zero</button>
                <button type="button" class="btn btn-default" id="clel_fill_btn" title="Copy one opening value into the Opening CL, EL or OD fields of many employees (form only - Save stores it)"><i class="fa fa-clone"></i> Bulk fill</button>
                <a class="btn btn-default" href="<?PHP $cl_rq=$cl_link.($page>1 ? 'page='.(int)$page : ''); echo htmlspecialchars(strtok($_SERVER['REQUEST_URI'],'?').($cl_rq!=='' ? '?'.rtrim($cl_rq,'&') : ''),ENT_QUOTES); ?>"><i class="fa fa-refresh"></i> Refresh</a>
            </div>
            <?PHP
            if($cl_filter['error']!=='') echo '<div class="alert alert-danger" id="clel_filterinfo"><strong>Filter not applied.</strong> '.htmlspecialchars($cl_filter['error'],ENT_QUOTES).' Nothing is listed; change the filter or press Reset.</div>';
            elseif($cl_filter['active'])
            {
              $cl_names=array(); foreach($cl_filter['cats'] as $cl_c) $cl_names[]=$cl_categories[$cl_c] ?? '';
              echo '<div class="alert alert-info" id="clel_filterinfo"><strong>Filter on:</strong> '.($cl_names ? 'category '.htmlspecialchars(implode(', ',$cl_names),ENT_QUOTES) : 'staff only')
                .($cl_filter['staff'] ? '; '.count($cl_filter['staff']).' staff chosen' : '').' &mdash; <strong>'.(int)$total_pages.'</strong> employee(s) match.'
                .($cl_filter['ignored']>0 ? ' '.(int)$cl_filter['ignored'].' chosen staff member(s) are not in the chosen category and were left out.' : '').'</div>';
            }
            ?>
            <div id="clel_selinfo" class="alert alert-info" role="status" aria-live="polite">No employee selected.</div>
            <p class="help-block">"Available" is calculated by the leave rules (policy + opening balance - leave taken). <strong>Opening CL</strong> is the employee's actual available CL at the end of <strong><?PHP echo date('d-M-Y',strtotime(CIS_CL_OPENING_DATE)); ?></strong> (after all leave up to that day). The monthly CL of the employee's policy is added automatically on each payroll start day after it, whether or not an opening is entered, and CL dated after it is deducted. A blank Opening CL counts as 0; 0 is an explicit zero. Employees who join after that payroll month need no opening. The other <strong>Opening</strong> columns are the manual opening balances kept in the table; a blank means "none - follow the policy". <strong>Clear</strong> removes only that one manual opening balance for the selected employees. <strong>Reset to Zero</strong> is different: it stores <strong>0</strong> as the opening CL, EL and OD of the selected employees' existing records (selected employees only, never all staff, no record is created). Leave requests, attendance and payroll are never changed.</p>

            <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
              <input type="hidden" name="csrf_token" value="<?PHP echo htmlspecialchars($cl_csrf,ENT_QUOTES); ?>" />
              <input type="hidden" name="action" value="save" />
              <input type="hidden" name="bulk_json" id="clel_bulk_json" value="" />
              <input type="hidden" name="bulk_ack" id="clel_bulk_ack" value="" />
              <input type="hidden" name="return_page" value="<?PHP echo (int)$page; ?>" />
              <?PHP foreach($cl_filter['cats'] as $cl_hc) echo '<input type="hidden" name="f_cat[]" value="'.(int)$cl_hc.'" />'; foreach($cl_filter['staff'] as $cl_hs) echo '<input type="hidden" name="f_fs[]" value="'.(int)$cl_hs.'" />'; ?>

                 <div class="form-group ">
                         <div  class="col-sm-12">
                         <div id="clel_fillmsg" class="alert alert-info" style="display:none;" role="status"></div>
                         <div id="clel_staged" class="alert alert-warning" style="display:none;" role="status"></div>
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
                                  <th nowrap width="8%" title="Manual opening balance (blank = none)">Opening CL <a href="#" class="clel-fill-col" data-col="CL" title="Fill Opening CL for many employees (form only)">Fill</a></th>
                                  <th nowrap width="8%" title="Manual opening balance (blank = none)">Opening EL <a href="#" class="clel-fill-col" data-col="EL" title="Fill Opening EL for many employees (form only)">Fill</a></th>
                                  <th nowrap width="8%" title="Manual opening balance (blank = none)">Opening OD <a href="#" class="clel-fill-col" data-col="OD" title="Fill Opening OD for many employees (form only)">Fill</a></th>
                                </tr>
                              </thead>
                              <tbody>
      <?PHP
  $cl_page_rows=$cl_filter['error']==='' ? cis_clel_filter_rows($cl_db,$cl_filter,$start,$limit) : array();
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
  <td><input name="comp_cl[]" class="form-control" type="text" maxlength="6" value="'.htmlspecialchars($ov['comp_cl'],ENT_QUOTES).'" />'.(($ov['rows'] ?? 1)>1 ? '<span class="clel-dup text-danger" title="This employee has '.(int)$ov['rows'].' active opening-balance records. The first one (shown here) is used; ask HR which value is correct.">'.(int)$ov['rows'].' records</span>' : '').'</td>
  <td><input name="comp_el[]" class="form-control" type="text" maxlength="6" value="'.htmlspecialchars($ov['comp_el'],ENT_QUOTES).'" /></td>
  <td><input name="comp_od[]" class="form-control" type="text" maxlength="6" value="'.htmlspecialchars($ov['comp_od'],ENT_QUOTES).'" /></td>
  </tr>';
  }

  }else{
  echo '<tr class="odd gradeX"><td colspan="11" id="clel_empty">'.($cl_filter['error']!=='' ? 'The filter could not be applied, so no employees are listed.' : ($cl_filter['active'] ? 'No employees match the selected filter. Change the category or staff and press Go, or press Reset.' : 'No data available')).'</td> </tr>';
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
            <?PHP foreach($cl_filter['cats'] as $cl_hc) echo '<input type="hidden" name="f_cat[]" value="'.(int)$cl_hc.'" />'; foreach($cl_filter['staff'] as $cl_hs) echo '<input type="hidden" name="f_fs[]" value="'.(int)$cl_hs.'" />'; ?>
            <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-danger" id="clel_confirm_btn">Confirm</button>
          </form>
        </div>
      </div></div>
    </div>

    <!-- Reset to Zero confirmation: filled by the server-side preview -->
    <div class="modal fade" id="clel_reset_modal" tabindex="-1" role="dialog" aria-labelledby="clel_reset_title">
      <div class="modal-dialog" role="document"><div class="modal-content">
        <div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
          <h4 class="modal-title" id="clel_reset_title">Reset opening balances to zero</h4></div>
        <div class="modal-body">
          <p id="clel_reset_text"></p>
          <div id="clel_reset_rows"><table class="table table-condensed"><thead><tr><th>Staff ID</th><th>Name</th><th class="text-right">Opening CL now</th><th class="text-right">Opening EL now</th><th class="text-right">Opening OD now</th></tr></thead><tbody></tbody></table></div>
          <div id="clel_reset_norec" style="display:none;"><p class="text-warning"><strong>Cannot be processed</strong> (no opening-balance record; none is created):</p><ul id="clel_reset_norec_list"></ul></div>
          <div class="checkbox"><label><input type="checkbox" id="clel_reset_ack" /> I understand this stores <strong>0</strong> as the opening CL, EL and OD of the employees listed above.</label></div>
        </div>
        <div class="modal-footer">
          <form method="post" id="clel_reset_form" style="display:inline;">
            <input type="hidden" name="csrf_token" value="<?PHP echo htmlspecialchars($cl_csrf,ENT_QUOTES); ?>" />
            <input type="hidden" name="action" value="reset" />
            <input type="hidden" name="preview_token" id="clel_reset_token" value="" />
            <input type="hidden" name="confirm_reset" id="clel_reset_confirm" value="" />
            <input type="hidden" name="return_page" value="<?PHP echo (int)$page; ?>" />
            <?PHP foreach($cl_filter['cats'] as $cl_hc) echo '<input type="hidden" name="f_cat[]" value="'.(int)$cl_hc.'" />'; foreach($cl_filter['staff'] as $cl_hs) echo '<input type="hidden" name="f_fs[]" value="'.(int)$cl_hs.'" />'; ?>
            <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-danger" id="clel_reset_confirm_btn" disabled>Reset to zero</button>
          </form>
        </div>
      </div></div>
    </div>

    <!-- Bulk fill: copies ONE value into ONE opening column of the chosen employees. Form fields only; Save stores. -->
    <div class="modal fade" id="clel_fill_modal" tabindex="-1" role="dialog" aria-labelledby="clel_fill_title">
      <div class="modal-dialog" role="document"><div class="modal-content">
        <div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
          <h4 class="modal-title" id="clel_fill_title">Bulk fill an opening balance</h4></div>
        <div class="modal-body">
          <p class="text-muted">This only fills the form fields. <strong>Nothing is stored until you press &ldquo;Save opening balances&rdquo;.</strong> Only the chosen column is filled; the other columns and the calculated Available values are not touched.</p>
          <div class="form-group"><label>Column</label><br />
            <label class="radio-inline"><input type="radio" name="clel_fill_col" value="CL" checked /> Opening CL</label>
            <label class="radio-inline"><input type="radio" name="clel_fill_col" value="EL" /> Opening EL</label>
            <label class="radio-inline"><input type="radio" name="clel_fill_col" value="OD" /> Opening OD</label></div>
          <div class="form-group"><label for="clel_fill_val">Value</label>
            <input type="text" id="clel_fill_val" class="form-control" maxlength="6" autocomplete="off" style="max-width:160px;" />
            <span class="help-block" id="clel_fill_src"></span></div>
          <div class="form-group"><label>Apply to</label>
            <div class="radio"><label><input type="radio" name="clel_fill_scope" value="page" checked /> This page &mdash; <span id="clel_fill_n_page"></span> employees (the rows you see)</label></div>
            <div class="radio" id="clel_fill_filter_row" style="display:none;"><label><input type="radio" name="clel_fill_scope" value="filter" /> All filtered results &mdash; <span id="clel_fill_n_filter"></span> employees on all pages</label></div>
            <div class="radio"><label class="text-danger"><input type="radio" name="clel_fill_scope" value="system" /> The entire system &mdash; <strong><?PHP echo (int)$cl_system_total; ?></strong> active employees (ignores the filter)</label></div>
          </div>
          <div id="clel_fill_info" class="alert alert-info" style="display:none;"></div>
          <div class="checkbox" id="clel_fill_ack_row" style="display:none;"><label><input type="checkbox" id="clel_fill_ack" /> I confirm: fill <span id="clel_fill_ack_col"></span> with <strong id="clel_fill_ack_val"></strong> for <strong>ALL <?PHP echo (int)$cl_system_total; ?></strong> active employees in the system.</label></div>
          <div id="clel_fill_err" class="text-danger" style="display:none;"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
          <button type="button" class="btn btn-info" id="clel_fill_apply">Fill the form fields</button>
        </div>
      </div></div>
    </div>

  <span id="update_script">  </span> <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'] ?>
   <script>
   (function(){
     var CSRF = <?PHP echo json_encode($cl_csrf); ?>, TOTAL = <?PHP echo (int)$cl_system_total; ?>, KEY = 'clel_selection_v1', SIG = <?PHP echo json_encode($cl_sig); ?>, FILTER = <?PHP echo json_encode(array('active'=>($cl_filter['active'] && $cl_filter['error']===''),'cat'=>$cl_filter['cats'],'fs'=>$cl_filter['staff'])); ?>, RESET = <?PHP echo $cl_reset_sel ? 'true' : 'false'; ?>, RESET_STAGED = <?PHP echo $cl_reset_staged ? 'true' : 'false'; ?>;
     // ONE source of truth: sel (employee id -> 1, so an id can never be counted twice) and allMode. Everything on screen is drawn from it by render().
     var sel = {}, allMode = false, busy = false, pendingPhrase = '', notice = '';
     if (!RESET) {
       try {
         var s = JSON.parse(sessionStorage.getItem(KEY) || '{}');
         allMode = s.all === true;
         if (s.ids && typeof s.ids === 'object' && !Array.isArray(s.ids)) { for (var k in s.ids) { if (/^[1-9][0-9]{0,8}$/.test(k) && s.ids[k]) sel[k] = 1; } }
         // a selection belongs to the filter it was made under: a different filter never inherits it (and never turns it into all-staff)
         if ((typeof s.sig === 'string' ? s.sig : '|') !== SIG && (allMode || Object.keys(sel).length)) { sel = {}; allMode = false; notice = 'The filter changed, so the previous selection was cleared.'; }
       } catch (e) {}
     }
     function persist(){ try { sessionStorage.setItem(KEY, JSON.stringify({ids: sel, all: allMode, sig: SIG})); } catch (e) {} }
     function ids(){ return Object.keys(sel); }
     function count(){ return allMode ? TOTAL : ids().length; }
     function pageIds(){ return $('.clel-sel').map(function(){ return this.value; }).get(); }
     function render(){
       var n = count(), boxes = $('.clel-sel');
       boxes.each(function(){ this.checked = allMode || !!sel[this.value]; });                 // rows stay clickable in every mode
       var on = boxes.filter(':checked').length, hdr = document.getElementById('clel_check_page');
       if (hdr) { hdr.checked = boxes.length > 0 && on === boxes.length; hdr.indeterminate = on > 0 && on < boxes.length; }
       $('.clel-clear').prop('disabled', n === 0 || busy);
       $('#clel_reset_btn').prop('disabled', n === 0 || busy || allMode).attr('title', allMode ? 'Reset to Zero works only on employees you select in the table, not on all staff.' : 'Stores 0 as the opening CL, EL and OD of the selected employees (existing records only)');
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
     // every employee the CURRENT FILTER matches (the server builds the list); they become ordinary ticked employees, never all-staff mode
     $('#clel_sel_filter').on('click', function(e){
       e.preventDefault();
       if (!FILTER.active) return;
       $.getJSON(location.pathname, { scope_ids: 1, 'cat[]': FILTER.cat, 'fs[]': FILTER.fs }).done(function(r){
         if (!r.ok || !r.ids) { alert((r && r.error) || 'The matching employees could not be loaded.'); return; }
         allMode = false; sel = {};
         $.each(r.ids, function(i, v){ sel[String(v)] = 1; });
         notice = 'Selected all ' + r.ids.length + ' employees matching the filter.';
         render();
       }).fail(function(x){ var m = 'The matching employees could not be loaded.'; try { m = JSON.parse(x.responseText).error || m; } catch (e) {} alert(m); });
     });

     $('.clel-clear').on('click', function(){
       if (busy || count() === 0 || (!allMode && ids().length === 0)) return;
       var type = $(this).data('type'); busy = true; render();
       var data = { csrf_token: CSRF, action: 'preview', leave_type: type, scope: allMode ? 'all' : 'selected' };
       if (!allMode) data['staff[]'] = ids();
       if (FILTER.active) { data['f_cat[]'] = FILTER.cat; data['f_fs[]'] = FILTER.fs; }   // the server also checks the ticked employees are inside this filter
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
     // ---- Reset to Zero: selected employees only (never all-staff); server preview, explicit confirmation ----
     $('#clel_reset_btn').on('click', function(){
       if (busy || allMode || ids().length === 0) return;
       busy = true; render();
       var data = { csrf_token: CSRF, action: 'preview_reset', scope: 'selected', 'staff[]': ids() };
       if (FILTER.active) { data['f_cat[]'] = FILTER.cat; data['f_fs[]'] = FILTER.fs; }
       $.ajax({ type: 'POST', url: location.pathname, data: data, dataType: 'json' }).done(function(r){
         busy = false; render();
         if (!r.ok) { alert(r.error || 'The request could not be prepared.'); return; }
         $('#clel_reset_title').text('Reset opening balances to zero for ' + r.changing + ' employee(s)?');
         $('#clel_reset_text').html('<strong>' + r.requested + '</strong> employee(s) selected: <strong>' + r.changing + '</strong> will change to 0 / 0 / 0, ' + r.unchanged + ' are already 0, <strong>' + r.no_record + '</strong> cannot be processed. '
           + 'Unlike Clear, this stores an opening balance of <strong>0</strong> (the balance no longer follows the policy start value). Leave applications, attendance and payroll are not changed. The previous values are written to the audit log.');
         $('#clel_reset_rows tbody').html(r.rows_html || '<tr><td colspan="5" class="text-muted">No selected employee needs a change.</td></tr>');
         if (r.rows_shown >= 200 && r.changing > 200) $('#clel_reset_rows tbody').append('<tr><td colspan="5" class="text-muted">&hellip; showing the first 200 of ' + r.changing + '</td></tr>');
         $('#clel_reset_norec_list').html(r.no_record_html || ''); $('#clel_reset_norec').toggle(r.no_record > 0);
         $('#clel_reset_token').val(r.token); $('#clel_reset_ack').prop('checked', false); $('#clel_reset_confirm').val('');
         $('#clel_reset_confirm_btn').prop('disabled', true);
         $('#clel_reset_modal').modal('show');
       }).fail(function(x){ busy = false; render(); var m = 'The request failed.'; try { m = JSON.parse(x.responseText).error || m; } catch (e) {} alert(m); });
     });
     $('#clel_reset_ack').on('change', function(){ $('#clel_reset_confirm_btn').prop('disabled', !this.checked); });
     $('#clel_reset_form').on('submit', function(e){
       if (!$('#clel_reset_ack').prop('checked')) { e.preventDefault(); return; }
       $('#clel_reset_confirm').val('1'); $('#clel_reset_confirm_btn').prop('disabled', true);   // one submission only (the server also accepts each confirmation once)
     });
     $('#signupForm').on('submit', function(){ $('#clel_save').prop('disabled', true); });
     render();

     // ---- Category / Staff filter drop-downs (same multipleSelect component as Reports Month) ----
     var staffTimer = null, STAFF_ALL = $('#cl_staff option').length;
     function staffVals(){ return $('#cl_staff').multipleSelect('getSelects') || []; }
     function visibleStaffValues(){ var v = []; $('#cl_staff + .ms-parent .ms-drop ul > li:not(.ms-select-all) input[type=checkbox]').filter(':visible').each(function(){ v.push(this.value); }); return v; }   // the plugin hides the label of a non-matching item
     function searchText(){ return $.trim($('#cl_staff + .ms-parent .ms-search input').val() || ''); }
     var staffNotice = '';
     function staffInfo(){
       var total = $('#cl_staff option').length, n = staffVals().length, cats = $('#cl_category').val() || [];
       var scope = cats.length ? 'the chosen category' : 'all active staff';
       var t = total === 0 ? 'No staff to list.' : (n === 0 || n === total ? 'All ' + total + ' staff of ' + scope + ' will be listed. (Search by Staff ID or name.)' : n + ' of ' + total + ' staff chosen: only these will be listed.');
       $('#cl_staff_info').text(t + (staffNotice ? ' ' + staffNotice : ''));
       staffActionsRefresh();
     }
     // Select all in the drop-down: three separate, labelled actions (the plugin's own select-all is switched off so it cannot mean different things)
     function staffDecorate(){
       var $drop = $('#cl_staff + .ms-parent .ms-drop');
       if (!$drop.length || $drop.find('.clel-ms-actions').length) return;
       $drop.find('.ms-search').after('<div class="clel-ms-actions"><a href="#" data-act="results">Select all results (<span class="n-res">0</span>)</a><a href="#" data-act="all">Select all <span class="n-all"></span></a><a href="#" data-act="none">Clear</a><span class="clel-ms-count"></span></div>');
       $drop.find('.ms-search input').on('input keyup', function(){
         var inst = $('#cl_staff').data('multipleSelect'); if (inst) inst.filter();      // a pasted search filters too (the plugin only listens to key-up)
         staffActionsRefresh();
       });
     }
     function staffActionsRefresh(){
       var $a = $('#cl_staff + .ms-parent .clel-ms-actions'); if (!$a.length) return;
       var searching = searchText() !== '', res = searching ? visibleStaffValues().length : 0, total = $('#cl_staff option').length;
       $a.find('.n-res').text(res);
       $a.find('[data-act=results]').toggleClass('disabled', !searching || res === 0).attr('title', searching ? 'Add every employee matching the search to the selection' : 'Type a search first: this adds only the employees matching it');
       $a.find('.n-all').text('(' + total + ($('#cl_category').val() && $('#cl_category').val().length ? ' in the category)' : ' staff)'));
       $a.find('[data-act=all]').attr('title', 'Select every employee in this list (the whole category), whatever the search says');
       $a.find('.clel-ms-count').text(staffVals().length + ' selected');
     }
     $(document).on('click', '.clel-ms-actions a', function(e){
       e.preventDefault(); e.stopPropagation();
       if ($(this).hasClass('disabled')) return;
       var act = $(this).data('act'), cur = staffVals(), next;
       if (act === 'results') { var seen = {}; next = []; $.each(cur.concat(visibleStaffValues()), function(i, v){ if (!seen[v]) { seen[v] = 1; next.push(v); } }); }   // unique ids
       else if (act === 'all') { next = $('#cl_staff option').map(function(){ return this.value; }).get(); }
       else { next = []; }
       $('#cl_staff').multipleSelect('setSelects', next);
       staffNotice = ''; staffInfo();
     });
     function staffInit(){
       $('#cl_staff').multipleSelect({ filter: true, selectAll: false, placeholder: 'All staff (none selected)', countSelected: '# of % staff selected', minimumCountSelected: 2, onClose: staffInfo, onOpen: function(){ staffDecorate(); staffActionsRefresh(); } });
       staffDecorate();
     }
     function loadStaff(){
       var cats = $('#cl_category').val() || [];
       var keep = {}; staffVals().forEach(function(v){ keep[v] = 1; });
       var before = staffVals().length;
       $.getJSON(location.pathname, { staff_list: 1, 'cat[]': cats }).done(function(r){
         var s = $('#cl_staff').empty(), kept = 0;
         // staff who are not in the new category list are dropped here: an incompatible choice cannot survive a category change
         $.each(r.staff || [], function(i, e){ var on = !!keep[e.id]; if (on) kept++; s.append($('<option>').val(e.id).text(e.code + ' - ' + e.name).prop('selected', on)); });
         staffNotice = before > kept ? (before - kept) + ' chosen staff were removed because they are not in the chosen category.' : '';
         s.multipleSelect('refresh'); staffDecorate(); staffInfo();
       }).fail(function(){ $('#cl_staff').empty().multipleSelect('refresh'); staffDecorate(); $('#cl_staff_info').text('The staff list could not be loaded. Press Go to list every employee of the chosen category.'); });
     }
     $('#cl_category').multipleSelect({ filter: true, placeholder: 'All categories (none selected)' });
     staffInit();
     staffInfo();
     $('#cl_category').on('change', function(){ clearTimeout(staffTimer); staffTimer = setTimeout(loadStaff, 300); });

     // ---- Bulk fill of one opening column: fills form fields only; Save stores ----
     var COLS = { CL: 'comp_cl', EL: 'comp_el', OD: 'comp_od' }, STAGED_KEY = 'clel_staged_v1', staged = null, lastEdit = {}, scopeCache = {};
     var FILTER_N = <?PHP echo (int)$total_pages; ?>, FILTER_ON = FILTER.active;
     function validAmount(v){ return v === '' || (v.length <= 5 && /^\d{1,3}(\.\d{1,2})?$/.test(v)); }
     function colInputs(type){ return $('input[name="' + COLS[type] + '[]"]'); }
     function pkOfRow($tr){ return $tr.find('input[name="s_id[]"]').val(); }
     function loadStaged(){
       if (RESET_STAGED) { try { sessionStorage.removeItem(STAGED_KEY); } catch (e) {} return; }
       try {
         var s = JSON.parse(sessionStorage.getItem(STAGED_KEY) || 'null');
         if (!s || !s.items || !COLS[s.type]) return;
         if (s.sig !== SIG) { sessionStorage.removeItem(STAGED_KEY); stagedGone = 'The filter changed, so the staged bulk fill was discarded.'; return; }
         staged = s;
       } catch (e) {}
     }
     var stagedGone = '';
     function saveStaged(){ try { if (staged) sessionStorage.setItem(STAGED_KEY, JSON.stringify(staged)); else sessionStorage.removeItem(STAGED_KEY); } catch (e) {} }
     function stagedBanner(){
       var $b = $('#clel_staged');
       if (!staged) { $b.hide().empty(); $('#clel_bulk_json').val(''); $('#clel_bulk_ack').val(''); if (stagedGone) { $b.attr('class', 'alert alert-info').text(stagedGone).show(); } return; }
       $b.attr('class', 'alert alert-warning').html('<strong>Staged bulk fill:</strong> Opening ' + staged.type + ' = <strong>' + (staged.val === '' ? '(blank)' : $('<i>').text(staged.val).html()) + '</strong> for <strong>' + staged.count + '</strong> employee(s) ('
         + (staged.scope === 'system' ? 'the entire system' : 'all filtered results') + '). The fields on this page are filled; employees on other pages are filled when you open them. <strong>Nothing is stored until you press Save opening balances.</strong> '
         + '<a href="#" id="clel_staged_discard" class="btn btn-xs btn-default">Discard bulk fill</a>').show();
       $('#clel_bulk_json').val(JSON.stringify({ col: COLS[staged.type], val: staged.val, scope: staged.scope, total: staged.total, items: staged.items }));
       $('#clel_bulk_ack').val(staged.scope === 'system' ? '1' : '');
     }
     function applyStaged(){
       if (!staged) return;
       var map = {}; $.each(staged.items, function(i, it){ map[String(it[0])] = 1; });
       colInputs(staged.type).each(function(){ var $tr = $(this).closest('tr'); if (map[pkOfRow($tr)]) { $(this).val(staged.val).addClass('clel-staged'); } });
     }
     $(document).on('click', '#clel_staged_discard', function(e){
       e.preventDefault();
       if (!staged) return;
       var col = COLS[staged.type], val = staged.val;
       // put back the value each field had when the page was loaded (only fields still holding the staged value)
       colInputs(staged.type).filter('.clel-staged').each(function(){ if ($(this).val() === val) { var $tr = $(this).closest('tr'); $(this).val($tr.find('input[name="' + col.replace('comp_', 'o_') + '[]"]').val()); } $(this).removeClass('clel-staged'); });
       staged = null; stagedGone = ''; saveStaged(); stagedBanner();
     });
     $(document).on('input', 'input[name="comp_cl[]"], input[name="comp_el[]"], input[name="comp_od[]"]', function(){
       var type = this.name.indexOf('comp_cl') === 0 ? 'CL' : (this.name.indexOf('comp_el') === 0 ? 'EL' : 'OD');
       lastEdit[type] = { val: $.trim(this.value), code: $(this).closest('tr').find('td').eq(2).clone().children().remove().end().text().trim() };
       $(this).removeClass('clel-staged');
     });
     function fillScope(){ return $('input[name=clel_fill_scope]:checked').val(); }
     function fillType(){ return $('input[name=clel_fill_col]:checked').val(); }
     function fillRefresh(){
       var type = fillType(), scope = fillScope(), val = $.trim($('#clel_fill_val').val()), $info = $('#clel_fill_info');
       $('#clel_fill_err').hide();
       $('#clel_fill_ack_row').toggle(scope === 'system');
       $('#clel_fill_ack_col').text('Opening ' + type); $('#clel_fill_ack_val').text(val === '' ? '(blank)' : val);
       $('#clel_fill_apply').prop('disabled', scope === 'system' && !$('#clel_fill_ack').prop('checked'));
       if (scope === 'page') {
         var noRec = $('input[name="r_id[]"]').filter(function(){ return this.value === ''; }).length;
         $info.html('Fills Opening ' + type + ' of the <strong>' + $('.clel-sel').length + '</strong> employees on this page' + (noRec ? '; ' + noRec + ' of them have no opening-balance record yet (Save creates it, as it does when you type a value).' : '.') + (val === '' ? ' A blank value means "no manual balance - follow the policy".' : '')).show();
         return;
       }
       var key = type + '|' + scope;
       var show = function(r){ $info.html('Prepares Opening ' + type + ' = <strong>' + (val === '' ? '(blank)' : val) + '</strong> for <strong>' + r.count + '</strong> employee(s) ' + (scope === 'system' ? 'in the entire system' : 'matching the filter') + ': ' + r.with_record + ' have a record, <strong>' + r.without_record + '</strong> have none (Save creates one for them). Nothing is stored until Save.').show(); };
       if (scopeCache[key]) { show(scopeCache[key]); return; }
       $info.text('Counting...').show();
       $.getJSON(location.pathname, { bulk_scope: 1, type: type, scope: scope, 'cat[]': FILTER.cat, 'fs[]': FILTER.fs }).done(function(r){ if (r.ok) { scopeCache[key] = r; show(r); } else $info.text(r.error || 'The employees could not be counted.').show(); })
         .fail(function(x){ var m = 'The employees could not be counted.'; try { m = JSON.parse(x.responseText).error || m; } catch (e) {} $info.text(m).show(); });
     }
     function fillOpen(type){
       scopeCache = {};
       $('input[name=clel_fill_col][value=' + type + ']').prop('checked', true);
       $('input[name=clel_fill_scope][value=page]').prop('checked', true);
       $('#clel_fill_n_page').text($('.clel-sel').length); $('#clel_fill_n_filter').text(FILTER_N);
       $('#clel_fill_filter_row').toggle(FILTER_ON && FILTER_N > 0);
       $('#clel_fill_ack').prop('checked', false);
       var le = lastEdit[type];
       $('#clel_fill_val').val(le ? le.val : '');
       $('#clel_fill_src').text(le ? 'Taken from the field you last edited (' + le.code + '); change it here if needed. Leave empty to fill with "no manual balance".' : 'Type the value, or edit one employee\'s field first and it is offered here.');
       fillRefresh();
       $('#clel_fill_modal').modal('show');
     }
     $('#clel_fill_btn').on('click', function(){ var t = 'CL'; $.each(lastEdit, function(k){ t = k; }); fillOpen(t); });
     $(document).on('click', '.clel-fill-col', function(e){ e.preventDefault(); fillOpen($(this).data('col')); });
     $('input[name=clel_fill_col], input[name=clel_fill_scope]').on('change', function(){ if (this.name === 'clel_fill_col') { var le = lastEdit[fillType()]; $('#clel_fill_val').val(le ? le.val : $('#clel_fill_val').val()); } fillRefresh(); });
     $('#clel_fill_val').on('input', fillRefresh);
     $('#clel_fill_ack').on('change', fillRefresh);
     $('#clel_fill_apply').on('click', function(){
       var type = fillType(), scope = fillScope(), val = $.trim($('#clel_fill_val').val());
       if (!validAmount(val)) { $('#clel_fill_err').text('Enter a number up to 999.99 with at most 2 decimals, or leave the value empty.').show(); return; }
       if (scope === 'system' && !$('#clel_fill_ack').prop('checked')) { $('#clel_fill_err').text('Confirm the entire-system fill first.').show(); return; }
       if (scope === 'page') {
         var n = 0; colInputs(type).each(function(){ $(this).val(val).addClass('clel-staged'); n++; });
         $('#clel_fillmsg').text('Opening ' + type + ' set to ' + (val === '' ? '(blank)' : val) + ' in ' + n + ' fields on this page. Review them, then press Save opening balances. Nothing is stored yet.').show();
         $('#clel_fill_modal').modal('hide');
         return;
       }
       var $btn = $(this).prop('disabled', true);
       $.getJSON(location.pathname, { bulk_scope: 1, type: type, scope: scope, 'cat[]': FILTER.cat, 'fs[]': FILTER.fs }).done(function(r){
         $btn.prop('disabled', false);
         if (!r.ok) { $('#clel_fill_err').text(r.error || 'The employees could not be loaded.').show(); return; }
         staged = { sig: SIG, type: type, val: val, scope: scope, total: r.total_active, count: r.count, items: r.items };
         stagedGone = ''; saveStaged(); applyStaged(); stagedBanner();
         $('#clel_fillmsg').hide();
         $('#clel_fill_modal').modal('hide');
       }).fail(function(x){ $btn.prop('disabled', false); var m = 'The employees could not be loaded.'; try { m = JSON.parse(x.responseText).error || m; } catch (e) {} $('#clel_fill_err').text(m).show(); });
     });
     loadStaged(); applyStaged(); stagedBanner();
   })();
   </script>

  </body>
</html>
