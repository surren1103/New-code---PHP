<?PHP
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
include_once('../staff_attendance.php');
require_once(dirname(__FILE__) . '/page_gate.php');
require_once(dirname(__FILE__) . '/../staff_leave_lib.php');
/*
 * Pre-Leave AJAX handler (flag 1 = preview, flag 2 = submit, flag 3 = receipt re-print).
 * All leave rules live in ../staff_leave_lib.php, which the mobile API uses as well:
 *   - preview (flag 1) only CALCULATES: it never writes anything;
 *   - submit (flag 2) takes only the staff member's INTENT (kind, dates, session, reason) and recomputes the leave type of every
 *     date on the server; the hidden per-date fields of the preview form are ignored;
 *   - every request needs the page right, submit also needs the page's CSRF token.
 */
 $request_status=0;
 $final_attendance_status='<div class="alert alert-danger alert-dismissible fade show" role="alert">
<i class="uil uil-exclamation-octagon me-2"></i><strong>Wrong!!</strong>
Invalid Staff ID... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
 if($_SERVER['REQUEST_METHOD']=='POST')
 {
 $flag=$_REQUEST['flag'];
 $db=$GLOBALS["__CIS_MYSQLI"];
 if(!cis_staff_page_allowed('leave_request.php'))
 {
   http_response_code(403);
   echo '2^^^^^'.lr_alert('You do not have permission to apply for leave.');
   exit;
 }
if($flag==1)
{
  $a_username=$_SESSION['stclgusername_login'];
  $staff=cis_leave_staff($db, $a_username);
  if($staff)
  {
  $st_id=$staff['id'];
  $staff_id=$staff['staff_id'];
  $leave=$_POST['leave'];
  $fdate=$_POST['fdate'];
  $tdate=$_POST['tdate'];
  $lsession=$_POST['lsession'];
  $leave_type=$_POST['leave_type'];
  $final_error_msg='';
  $norm=null;
  if(($fdate=='') || ($leave=='lessone' && $lsession=='') || ($leave=='moreone' && $tdate==''))
  $final_error_msg='Invalid Input...';
  else
  {
    $n=cis_leave_normalize(array('kind'=>$leave_type, 'mode'=>$leave, 'from'=>cis_leave_parse_date((string)$fdate,'d-m-Y'), 'to'=>(string)cis_leave_parse_date((string)$tdate,'d-m-Y'), 'session'=>$lsession, 'reason'=>''));
    if(!$n['ok'])
    $final_error_msg='Invalid Input...';
    else
    $norm=$n['norm'];
  }
  if($final_error_msg=='')
  {
    $late_permission=cis_leave_policy($staff);
    $v=cis_leave_validate($staff, $late_permission, $norm, false);
    if(!$v['ok'])
    $final_error_msg=$v['error'];
    else
    {
      $c=cis_leave_find_conflict($db, $st_id, $norm);
      if($c!==null)
      $final_error_msg=$c;
    }
  }

  if($final_error_msg=='')
  {
    $plan=cis_leave_plan($db, $staff, $late_permission, $norm);
    $lsession=$norm['session'];
    $leave_type=$norm['kind'];
    $o_style=$p_style=$off_style=' style="display:none;" ';
    if($leave_type=='OD')
    $o_style='';
    else if($leave_type=='OFF')
    $off_style='';
    else
    $p_style='';
    $available_leave=array('a_od'=>$plan['available']['OD'], 'a_off'=>$plan['available']['OFF'], 'a_el'=>$plan['available']['EL']);
    $available_cl=$plan['available']['CL'];
    $taken_leave=$plan['taken'];
    $total_leave=$plan['total_available'];
    $alp_array=array( 'CL' =>'CL', 'OD' => 'OD', 'EL' =>'EL', 'LOP' =>'LOP', 'OFF' =>'OFF');
    $leave_type_color=array( 'CL' =>'warning', 'OD' => 'info', 'EL' =>'success', 'LOP' =>'danger', 'OFF' =>'light');
    $attendance_details=" <div class='col-xxl-8 col-xl-3'>
   <div class='card '>
   <div class='card-body' >
           <div class='table-responsive'>

    <table class='table table-bordered' >
    <thead>
    <tr class='table-secondary'><th height='30' width='70%'>Date</th><th width='30%'>Leave Type</th><th width='30%'>Lecture Class</th></tr>
    </thead>
    <tbody>";
    foreach($plan['days'] as $pday)
    {
      $cur_date=$pday['date'];
      $leave_fill=$pday['type'];
      $allocated_period='';
      foreach(cis_leave_classes($db, $st_id, $cur_date, $lsession) as $cls)
      $allocated_period.='<div>'.htmlspecialchars($cls['subject']).' <small>'.htmlspecialchars($cls['detail'].' '.$cls['from'].($cls['to']!=''?' - '.$cls['to']:'')).'</small></div>';
      $attendance_details.="<tr class='table-$leave_type_color[$leave_fill]'>
      <td height='30' nowrap>".date('d-m-Y l',strtotime($cur_date))."
      <input type='hidden' name='leave_dt[]' id='leave_dt[]' value='$cur_date' />
      <input type='hidden' name='leave_session[]' id='leave_session[]' value='$lsession' />
      <input type='hidden' name='att_leave_type[]' id='att_leave_type[]' value='$leave_fill' />
      </td>
      <td>".($alp_array[$leave_fill]?$alp_array[$leave_fill]:$leave_fill)."</td>
      
      <td>$allocated_period</td>
      </tr>";
    }
    $attendance_details.="</tbody></table></div></div></div></div>

    <div class='col-xxl-4 col-xl-3'>
   <div class='card '>
   <div class='card-body' >
           <div class='table-responsive'>
    <table class='table table-bordered' >
    <thead>
    <tr class='table-secondary'>
    <th height='30' width='40%'></th>
    <th width='30%'>Available </th>
    <th width='30%'>Taken </th>
    </tr>
    </thead>
    <tbody>
    <tr class='table-info'>
    <td $o_style>OD</td>
    <td $o_style><strong>".$available_leave['a_od']."</strong></td>
    <td $o_style>".($taken_leave['OD']+0)."</td>
    </tr>
    <tr class='table-light'>
    <td $off_style>OFF</td>
    <td $off_style><strong>".$available_leave['a_off']."</strong></td>
    <td $off_style>".($taken_leave['OFF']+0)."</td>
    </tr>
    <tr class='table-warning'>
    <td $p_style>CL</td>
    <td $p_style><strong>".$available_cl."</strong></td>
    <td $p_style>".($taken_leave['CL']+0)."</td>
    </tr>
    <tr class='table-success'>
    <td $p_style>EL</td>
    <td $p_style><strong>".$available_leave['a_el']."</strong></td>
    <td $p_style>".($taken_leave['EL']+0)."</td>
    </tr>
    <tr class='table-danger'>
    <td height='30' >LOP</td><td><strong> -</strong> </td>
    <td >".($taken_leave['LOP']+0)."</td>
    </tr>
    <tr class='table-primary'>
    <td>Total </td><td><strong> $total_leave </strong></td>
    <td>".($taken_leave['LOP'] + $taken_leave['OD'] + $taken_leave['CL'] + $taken_leave['EL'] + $taken_leave['OFF'] + 0)."</td>
    </tr>
    </tbody>
    </table></div></div></div></div>";

    if($plan['ok'] && ($plan['notice']??'')===''){
      $final_attendance_status='<div class="col-sm-12 row">'.$attendance_details.'</div>';
      $request_status=1;
    }
    else {
    $final_attendance_status='<div class="alert alert-danger alert-dismissible fade show" role="alert">
   <i class="uil uil-exclamation-octagon me-2"></i> '.(($plan['notice']??'')!=='' ? htmlspecialchars($plan['notice'], ENT_QUOTES, 'UTF-8') : '<strong>Wrong!!</strong>Please Try Again').' <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
      $request_status=2;
    }
  }
  else {
    $final_attendance_status='<div class="alert alert-danger alert-dismissible fade show" role="alert">
   <i class="uil uil-exclamation-octagon me-2"></i> '.$final_error_msg.' <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    $request_status=2;
  }
  }
}
else if($flag==2)
{
$a_username=$_SESSION['stclgusername_login'];
if(!cis_leave_web_csrf_ok($_POST['csrf_token']))
{
  http_response_code(403);
  echo '2^^^^^'.lr_alert('Your session form has expired. Please reload the page and try again.');
  exit;
}
$staff=cis_leave_staff($db, $a_username);
if($staff)
{
$st_id=$staff['id'];
$staff_id=$staff['staff_id'];
$staff_title=$staff['staff_title'];
$staff_initial=$staff['staff_initial'];
$staff_name=$staff['staff_name'];
$job_category=$staff['job_category'];
if($staff_title)$staff_title.='. ';
$staff_name=trim($staff_title.' '.$staff_initial.' '.$staff_name);
$current_date=date("Y-m-d");
$row_cat=cis_leave_q($db, 'SELECT B.name FROM staff_designation_tb AS A INNER JOIN  staff_desg_master AS B ON A.designation=B.id WHERE A.del=1 AND A.is_academic=1 AND A.staff_id=?  AND A.from_date<=? AND (A.to_date>=? OR  A.to_date="0000-00-00") AND B.del=1 ORDER BY A.id ASC LIMIT 1', 'sss', array((string)$st_id, $current_date, $current_date));
$job_designation=$row_cat ? $row_cat[0]['name'] : '';
if($job_designation=='')
{
$row_cat=cis_leave_q($db, 'SELECT category_name FROM  edu_setup_tb WHERE category="Category"  AND id=? ORDER BY category_order ASC LIMIT 1', 's', array((string)$job_category));
$job_designation=$row_cat ? $row_cat[0]['category_name'] : '';
}

// INTENT only. The per-date fields of the preview form (leave_dt[], leave_session[], att_leave_type[]) are deliberately ignored.
$leave=$_POST['f_leave'];
$fdate=$_POST['f_fdate'];
$tdate=$_POST['f_tdate'];
$lsession=$_POST['f_lsession'];
$final_error_msg='';
$norm=null;
if(($fdate=='') || ($leave=='lessone' && $lsession=='') || ($leave=='moreone' && $_POST['f_tdate']==''))
$final_error_msg=lr_alert('Please fill all fields... ');
else
{
  $n=cis_leave_normalize(array('kind'=>$_POST['leave_types'], 'od_type'=>$_POST['od_types'], 'mode'=>$leave, 'from'=>cis_leave_parse_date((string)$fdate,'d-m-Y'), 'to'=>(string)cis_leave_parse_date((string)$tdate,'d-m-Y'), 'session'=>$lsession, 'reason'=>$_POST['leave_reason']));
  if(!$n['ok'])
  $final_error_msg=lr_alert($n['error']);
  else
  $norm=$n['norm'];
}
if($final_error_msg=='')
{
  $result=cis_leave_submit($db, $staff, cis_leave_policy($staff), $norm, array('ip'=>$a_user_ip, 'user'=>$a_username, 'now'=>$a_user_dt, 'log_session'=>(int)$_SESSION['stclgusername_session_id'], 'agent'=>$a_user_os));
  if(!$result['ok'])
  $final_error_msg=lr_alert($result['code']=='no_days' ? 'Wrong!! Please Try Again' : $result['message']);
}

if($final_error_msg=='')
{
    $ref_id=$result['request_pk'];
    $receipt_id=$result['receipt_id'];
    $receipt_ref=$result['reference'];
    $plan=$result['plan'];
    $lsession=$norm['session'];
    $leave=$norm['mode'];
    $fdate=$norm['from'];
    $tdate=$norm['to'];
    $total_leave_type=$result['totals'];
    $allocated_period=lr_class_rows($result['classes_by_date'], sizeof($plan['days'])>1);
    $barcode_image='';
    $allocated_period_final='<table class="table-bordered" border="0" cellpadding="3" cellspacing="0" width="100%">
    <thead>
    <tr>
    <th height="20" class="name_size" width="40%"><strong>Subject/Description</strong></th>
    <th class="name_size" width="20%"><strong>Time</strong></th>
    <th nowrap class="name_size" width="20%"><strong>Allocated to</strong></th>
    <th class="name_size" width="20%"><strong>Sign</strong></th>
    </tr>
    </thead>
    <tbody>
    '.$allocated_period.'
    <tr><td height="30">&nbsp;</td><td>&nbsp;</td><td></td><td></td></tr>
    <tr><td height="30">&nbsp;</td><td>&nbsp;</td><td></td><td></td></tr>';
    if($total_leave_type["total"]>2)
    $allocated_period_final.='
    <tr><td height="30">&nbsp;</td><td>&nbsp;</td><td></td><td></td></tr>
    <tr><td height="30">&nbsp;</td><td>&nbsp;</td><td></td><td></td></tr>
    <tr><td height="30">&nbsp;</td><td>&nbsp;</td><td></td><td></td></tr>';
    else if($total_leave_type["total"]>1)
    $allocated_period_final.='
    <tr><td height="30">&nbsp;</td><td>&nbsp;</td><td></td><td></td></tr>';
    $allocated_period_final.='</tbody></table>';


    if($total_leave_type["total"]>1)
    $total_leave_type["total"].=' working days';
    else
    $total_leave_type["total"].=' working day';
    $leave_type_str='';
    if($total_leave_type['CL']>0)
    $leave_type_str.='CL: '.$total_leave_type['CL'].', ';
    if($total_leave_type['EL']>0)
    $leave_type_str.='EL: '.$total_leave_type['EL'].', ';
    if($total_leave_type['OD']>0)
    $leave_type_str.='OD: '.$total_leave_type['OD'].', ';
    if($total_leave_type['LOP']>0)
    $leave_type_str.='LOP: '.$total_leave_type['LOP'].', ';
    if($total_leave_type['OFF']>0)
    $leave_type_str.='OFF: '.$total_leave_type['OFF'].', ';

    if($leave=='lessone')
    $leave_msg=" Leave on ".date('d-m-Y l',strtotime($fdate))." ".$lsession.", ".$total_leave_type["total"]." only.";
    else
    $leave_msg=" Leave from ".date('d-m-Y l',strtotime($fdate))." to ".date('d-m-Y l',strtotime($tdate)).", ".$total_leave_type["total"].".";
        $final_attendance_status='<div id="container" style="min-height:400px; height:auto;">
          <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%">
        	<tbody><tr> <td  valign="top"><div id="top">
        	  <table border="0" cellpadding="0" cellspacing="0" width="100%">
          <tbody><tr><td height="92" valign="middle" align="center">
          <p class="company">'.ADMIN_TITLE1.'</p>
          <p class="company1">'.ADMIN_TITLE2.'</p>
          <p class="address">'.nl2br(ADMIN_ADDRESS).'</p></td>
        	  </tr></tbody></table>
        	  </div></td>
        	</tr>
        	<tr><td height="40"align="center" valign="middle" ><p class="receipt">Leave Request</p>
 <p class="name" style="padding:5px;"><strong>'.$receipt_id.'</strong></p></td></tr>
          <tr><td  align="left" valign="middle" ><p class="content3" style="padding:5px;">Generated on '.date('d-m-Y h:i a',strtotime($a_user_dt)).'</p></td></tr>
          <tr> <td  > <p class="name" style="padding:5px;"><strong>'.stripslashes($staff_name).'</strong><br>'.$staff_id.' | '.stripslashes($job_designation).' </p>
          <p class="name" style="padding:5px;">'.$leave_msg.'       </p>   </td>
        	</tr>

        	<tr><td height="30" align="left" valign="top"> <p class="fees_table name">Type of leave: '.substr($leave_type_str,0,-2).'</p></td></tr>
        	<tr><td height="80" align="left" valign="top"> <p class="fees_table name">Reason for applying leave</p></td></tr>
        	<tr><td height="20" align="left" valign="top"> <p class="fees_table name">Task Manage</p></td></tr>
        	<tr> <td >'.$allocated_period_final.'<table border="0" cellpadding="0" cellspacing="0" width="100%" height="60">
          <tbody>
          <tr>
          <td align="left" width="50%" valign="bottom"><p class="content"> </p></td>
            <td align="center" width="50%" valign="bottom"><p class="content">Staff Sign</p></td>
          </tr>
          </tbody></table>

            <table border="0" cellpadding="0" cellspacing="0" width="100%" height="80" class="fees_table">
            <tbody>
            <tr>
            <td align="left"  width="50%"  valign="bottom"><p class="content"> </p></td>
              <td align="center"  width="50%" valign="bottom"><p class="content">Principal Sign</p></td>
            </tr>
            </tbody></table>
            <table border="0" cellpadding="0" cellspacing="0" width="100%" height="100" class="fees_table">
        		<tbody>
        		<tr>
            <td align="left"  width="50%"  valign="bottom"><p class="content"> </p></td>
        		  <td align="center"  width="50%" valign="bottom"><p class="content">Att. Sign</p></td>
        		</tr>
        	  </tbody></table>

 </td>
        	</tr>
          	<tr><td height="30" align="left" >'.$barcode_image.' </td> 	</tr>
        	<tr><td height="30" align="left" valign="bottom" style="bottom-border:dotted 1px #f4f4f4;">
<p class="fees_table name-small"> </p> </td></tr>
<tr><td height="40" align="left" valign="bottom" style="bottom-border:dotted 1px #f4f4f4;"> - </td></tr>
          </tbody></table>
        </div>';
        $request_status=1;
}
else {
  $final_attendance_status=$final_error_msg;
  $request_status=2;
}
 }
 }
else if ($flag == 3) {
    $a_username=$_SESSION['stclgusername_login'];
    $staff=cis_leave_staff($db, $a_username);
    if($staff)
    {
    $st_id=$staff['id'];
    $staff_id=$staff['staff_id'];
    $staff_title=$staff['staff_title'];
    $staff_initial=$staff['staff_initial'];
    $staff_name=$staff['staff_name'];
    $job_category=$staff['job_category'];
        if ($staff_title) $staff_title .= '. ';
        $staff_name = trim($staff_title . ' ' . $staff_initial . ' ' . $staff_name);
        $current_date = date("Y-m-d");
        $row_cat=cis_leave_q($db, 'SELECT B.name FROM staff_designation_tb AS A INNER JOIN  staff_desg_master AS B ON A.designation=B.id WHERE A.del=1 AND A.is_academic=1 AND A.staff_id=?  AND A.from_date<=? AND (A.to_date>=? OR  A.to_date="0000-00-00") AND B.del=1 ORDER BY A.id ASC LIMIT 1', 'sss', array((string)$st_id, $current_date, $current_date));
        $job_designation = $row_cat ? $row_cat[0]['name'] : '';
        if ($job_designation == '') {
            $row_cat=cis_leave_q($db, 'SELECT category_name FROM  edu_setup_tb WHERE category="Category"  AND id=? ORDER BY category_order ASC LIMIT 1', 's', array((string)$job_category));
            $job_designation = $row_cat ? $row_cat[0]['category_name'] : '';
        }
        $req_id = $_POST['id'];
        $final_error_msg = '';
        if ($req_id == '' || !is_numeric($req_id)) {
            $final_error_msg = '<div class="alert alert-block alert-danger fade in">
     <button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button> Please try later...  </div>';
        }
        if ($final_error_msg == '') {
            $loaded = cis_leave_load_request($db, $st_id, $req_id);
            if ($loaded) {
                $row_request = $loaded['request'];
                $ref_id = $row_request['id'];
                $receipt_id = 'LR' . $row_request['request_id'];
                $leave_opt = $row_request['leave_type'];
                $leave_day = $row_request['leave_for'];
                $fdate = $row_request['from_date'];
                $tdate = $row_request['to_date'];
                $receipt_ref = $row_request['req_reference'];
                $log_object = array('leave_request', 'Print', 'Successful', $receipt_id, $a_user_dt, $a_user_ip, $a_user_os, $st_id);
                insert_log($log_object);
                $total_leave_type = array();
                $classes_by_date = array();
                $lsession = '';
                foreach ($loaded['days'] as $row_days) {
                    $r_att = $row_days['r_att'];
                    $linc = ($row_days['r_session'] != 'fullday') ? 0.5 : 1;
                    $lsession = $row_days['r_session'];
                    $total_leave_type[$r_att] += $linc;
                    $total_leave_type["total"] += $linc;
                    $classes_by_date[$row_days['req_date']] = cis_leave_classes($db, $st_id, $row_days['req_date'], $row_days['r_session']);
                }
                $allocated_period = lr_class_rows($classes_by_date, sizeof($loaded['days']) > 1);
                $barcode_image = '';
                $allocated_period_final = '<table class="table-bordered" border="0" cellpadding="3" cellspacing="0" width="100%">
     <thead>
     <tr>
     <th height="20" class="name_size" width="40%"><strong>Subject/Description</strong></th>
     <th class="name_size" width="20%"><strong>Time</strong></th>
     <th nowrap class="name_size" width="20%"><strong>Allocated to</strong></th>
     <th class="name_size" width="20%"><strong>Sign</strong></th>
     </tr>
     </thead>
     <tbody>
     ' . $allocated_period . '
     <tr><td height="30">&nbsp;</td><td>&nbsp;</td><td></td><td></td></tr>
     <tr><td height="30">&nbsp;</td><td>&nbsp;</td><td></td><td></td></tr>';
                if ($total_leave_type["total"] > 2)
                    $allocated_period_final .= '
     <tr><td height="30">&nbsp;</td><td>&nbsp;</td><td></td><td></td></tr>
     <tr><td height="30">&nbsp;</td><td>&nbsp;</td><td></td><td></td></tr>
     <tr><td height="30">&nbsp;</td><td>&nbsp;</td><td></td><td></td></tr>';
                else if ($total_leave_type["total"] > 1)
                    $allocated_period_final .= '
     <tr><td height="30">&nbsp;</td><td>&nbsp;</td><td></td><td></td></tr>';
                $allocated_period_final .= '</tbody></table>';
                if ($total_leave_type["total"] > 1)
                    $total_leave_type["total"] .= ' working days';
                else
                    $total_leave_type["total"] .= ' working day';
                $leave_type_str = '';
                if ($total_leave_type['CL'] > 0)
                    $leave_type_str .= 'CL: ' . $total_leave_type['CL'] . ', ';
                if ($total_leave_type['EL'] > 0)
                    $leave_type_str .= 'EL: ' . $total_leave_type['EL'] . ', ';
                if ($total_leave_type['OD'] > 0)
                    $leave_type_str .= 'OD: ' . $total_leave_type['OD'] . ', ';
                if ($total_leave_type['LOP'] > 0)
                    $leave_type_str .= 'LOP: ' . $total_leave_type['LOP'] . ', ';
                if ($total_leave_type['OFF'] > 0)
                    $leave_type_str .= 'OFF: ' . $total_leave_type['OFF'] . ', ';
                if ($leave_day == 'lessone')
                    $leave_msg = " Leave on " . date('d-m-Y l', strtotime($fdate)) . " " . strtoupper(substr($lsession, 0, 1)) . "N, " . $total_leave_type["total"] . " only.";
                else
                    $leave_msg = " Leave from " . date('d-m-Y l', strtotime($fdate)) . " to " . date('d-m-Y l', strtotime($tdate)) . ", " . $total_leave_type["total"] . ".";
                $final_attendance_status = '<div id="container" style="min-height:400px; height:auto;">
           <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%">
             <tbody><tr> <td  valign="top"><div id="top">
               <table border="0" cellpadding="0" cellspacing="0" width="100%">
           <tbody><tr><td height="92" valign="middle" align="center">
           <p class="company">'.ADMIN_TITLE1.'</p>
           <p class="company1">'.ADMIN_TITLE2.'</p>
           <p class="address">'.nl2br(ADMIN_ADDRESS).'</p></td>
               </tr></tbody></table>
               </div></td>
             </tr>
             <tr><td height="40"align="center" valign="middle" ><p class="receipt">Leave Request</p>
  <p class="name" style="padding:5px;"><strong>' . $receipt_id . '</strong></p></td></tr>
           <tr><td  align="left" valign="middle" ><p class="content3" style="padding:5px;">Generated on ' . date('d-m-Y h:i a', strtotime($a_user_dt)) . '</p></td></tr>
           <tr> <td  > <p class="name" style="padding:5px;"><strong>' . stripslashes($staff_name) . '</strong><br>' . $staff_id . ' | ' . stripslashes($job_designation) . ' </p>
           <p class="name" style="padding:5px;">' . $leave_msg . '       </p>   </td>
             </tr>
             <tr><td height="30" align="left" valign="top"> <p class="fees_table name">Type of leave: ' . substr($leave_type_str, 0, -2) . '</p></td></tr>
             <tr><td height="80" align="left" valign="top"> <p class="fees_table name">Reason for applying leave</p></td></tr>
             <tr><td height="20" align="left" valign="top"> <p class="fees_table name">Task Manage</p></td></tr>
             <tr> <td >' . $allocated_period_final . '<table border="0" cellpadding="0" cellspacing="0" width="100%" height="60">
           <tbody>
           <tr>
           <td align="left" width="50%" valign="bottom"><p class="content"> </p></td>
             <td align="center" width="50%" valign="bottom"><p class="content">Staff Sign</p></td>
           </tr>
           </tbody></table>
             <table border="0" cellpadding="0" cellspacing="0" width="100%" height="80" class="fees_table">
             <tbody>
             <tr>
             <td align="left"  width="50%"  valign="bottom"><p class="content"> </p></td>
               <td align="center"  width="50%" valign="bottom"><p class="content">Principal Sign</p></td>
             </tr>
             </tbody></table>
             <table border="0" cellpadding="0" cellspacing="0" width="100%" height="100" class="fees_table">
                 <tbody>
                 <tr>
             <td align="left"  width="50%"  valign="bottom"><p class="content"> </p></td>
                   <td align="center"  width="50%" valign="bottom"><p class="content">Att. Sign</p></td>
                 </tr>
               </tbody></table>
  </td>
             </tr>
               <tr><td height="30" align="left" >' . $barcode_image . ' </td> 	</tr>
             <tr><td height="30" align="left" valign="bottom" style="bottom-border:dotted 1px #f4f4f4;">
 <p class="fees_table name-small"> </p> </td></tr>
 <tr><td height="40" align="left" valign="bottom" style="bottom-border:dotted 1px #f4f4f4;"> - </td></tr>
           </tbody></table>
         </div>';
                $request_status = 1;
            }
        } else {
            $final_attendance_status = $final_error_msg;
            $request_status = 2;
        }
    }
}


 }
 echo $request_status.'^^^^^'.$final_attendance_status;

/** The red alert box the page has always used. */
 function lr_alert($message)
 {
   return '<div class="alert alert-danger alert-dismissible fade show" role="alert">
<i class="uil uil-exclamation-octagon me-2"></i>
'.htmlspecialchars($message).'  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
 }

/** Receipt rows for the classes that need cover (read from cis_leave_classes(); nothing is written here). */
 function lr_class_rows($classes_by_date, $multi)
 {
   $out='';
   foreach($classes_by_date as $date=>$classes)
   {
     if($classes && $multi)
     $out.='<tr><td height="20" colspan="4" class="content3">'.date('d-m-Y',strtotime($date)).'</td></tr>';
     foreach($classes as $c)
     {
       $to=$c['to']!='' ? (($c['from']!='' ? '-<br>' : '').$c['to']) : '';
       $out.='<tr>
     <td height="25" class="name_size">'.htmlspecialchars($c['subject']).'<br>
     <small>'.htmlspecialchars($c['detail']).'</small></td>
     <td class="name_size" nowrap>'.$c['from'].$to.'</td><td></td><td></td></tr>';
     }
   }
   return $out;
 }
?>
