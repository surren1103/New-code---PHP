<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$a_username=$_SESSION['stclgusername_login']; 
if($_SERVER['REQUEST_METHOD']=='POST')
{
/*** F5 ****/
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
/*** F5 ****/

}//f5
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

/*
 * Staff dashboard notices (announcement_tb). Read-only. Only PUBLISHED rows that are active
 * right now are loaded, at most 3, most important first. "Now" is the Asia/Kolkata time
 * (application time zone) bound as a parameter - never the database server's NOW().
 * Never fatal: on any error the dashboard renders as before and nothing is shown.
 * No per-user read tracking: an active notice stays visible until it expires.
 */
if (!function_exists('cis_dash_ann_link')) {
    /* Same rules as the admin form: https://host/... or a relative staff page. Returns array(href, external) or null. */
    function cis_dash_ann_link($url)
    {
        $url = trim((string)$url);
        if ($url === '' || strlen($url) > 500 || preg_match('/[\x00-\x20\x7f<>"\'`\\\\]/', $url)) {
            return null;
        }
        if (preg_match('/^https:\/\//i', $url)) {
            $p = parse_url($url);
            if ($p === false || empty($p['host']) || isset($p['user']) || isset($p['pass']) || !preg_match('/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/i', $p['host'])) {
                return null;
            }
            return array($url, true);
        }
        if (preg_match('/^[a-z0-9_]+\.php(\?[A-Za-z0-9_=&%.\-]*)?$/', $url)) {
            return array($url, false);
        }
        return null;
    }
}
$cis_staff_announcements = array();
try {
    $cis_ann_tzname = (defined('ADMIN_TIME_ZONE') && ADMIN_TIME_ZONE) ? ADMIN_TIME_ZONE : 'Asia/Kolkata';
    try { $cis_ann_tz = new DateTimeZone($cis_ann_tzname); } catch (Exception $cis_ann_tze) { $cis_ann_tz = new DateTimeZone('Asia/Kolkata'); }
    $cis_ann_now = (new DateTime('now', $cis_ann_tz))->format('Y-m-d H:i:s');
    $cis_ann_stmt = mysqli_prepare($GLOBALS['__CIS_MYSQLI'],
        "SELECT id, title, message, priority, link_url, link_label, attachment_path, attachment_type, attachment_name, target_audience, start_dt, expiry_dt
           FROM announcement_tb
          WHERE del = 1
            AND status = 1
            AND target_audience IN ('staff', 'both')
            AND start_dt <= ?
            AND expiry_dt >= ?
          ORDER BY priority DESC, start_dt DESC, id DESC
          LIMIT 3");
    mysqli_stmt_bind_param($cis_ann_stmt, 'ss', $cis_ann_now, $cis_ann_now);
    mysqli_stmt_execute($cis_ann_stmt);
    $cis_ann_result = mysqli_stmt_get_result($cis_ann_stmt);
    while ($cis_ann_result && ($cis_ann_row = mysqli_fetch_assoc($cis_ann_result)) !== null) {
        $cis_staff_announcements[] = $cis_ann_row;
    }
    mysqli_stmt_close($cis_ann_stmt);
} catch (Throwable $cis_ann_e) {
    error_log('[CIS staff notices] ' . $cis_ann_e->getMessage());
    $cis_staff_announcements = array();
}
/* Only URGENT notices open as a pop-up; everything else is just in the Notices card. */
$cis_urgent_announcements = array();
foreach ($cis_staff_announcements as $cis_ann_pick) {
    if ((int)$cis_ann_pick['priority'] === 2) { $cis_urgent_announcements[] = $cis_ann_pick; }
}
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
		<?PHP    echo $basic_style_details_array['basic']; ?>
    <style>
    .shide{ display:none; }
    .table thead > tr > th { background: none; border-bottom: 1px; }
    .lr_title{font-size:18px; color:#fff; text-align:left; padding:10px 10px; border-bottom: dotted 1px #F4F4F4; background-color:#D2259F;}
    .leave_request{ border-bottom: dotted 1px #F4F4F4; margin: 0px; padding:8px 10px; }
    .leave_request_id{ font-size:16px; font-weight:bold; padding:0px; margin:0px; }
    .leave_request_status{ font-size:14px; padding:0px; margin:0px; }.title .value{ font-size:18px;  line-height:28px; }
    </style>
  </head>

  <body data-layout="horizontal" data-topbar="dark" >

    <!-- <body data-layout="horizontal"> -->

    <!-- Begin page -->
    <div id="layout-wrapper">

      <!--header start-->
      <?PHP     require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <!--<?PHP    /* require('sidebar.php'); */?>-->
      <!--sidebar end-->
      <!--main content start-->
     <div class="hori-overlay"></div>
        <!-- ============================================================== -->
        <!-- Start right Content here -->
        <!-- ============================================================== -->
        <div class="main-content">
            <div class="page-content">
                <div class="container-fluid">
		 <div class="col-sm-12" >                
     <!-- <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >-->
		   <!--<?PHP   echo $breadcrumb_details ?>-->
     <!--</form>-->
     </div>
     <aside class="profile-info  col-lg-12 page_container">
     <div class="row">
<?PHP echo   $pageloader ?>
<?PHP
$__fallback = "data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 36 36%27%3E%3Crect width=%2736%27 height=%2736%27 fill=%27%23e7eff7%27/%3E%3Ccircle cx=%2718%27 cy=%2714%27 r=%276%27 fill=%27%23123b5e%27 fill-opacity=%27.55%27/%3E%3Cpath d=%27M6 33c1.5-6 6.5-9 12-9s10.5 3 12 9z%27 fill=%27%23123b5e%27 fill-opacity=%27.55%27/%3E%3C/svg%3E";
$__hour = (int)date('G');
$__greet = ($__hour < 12) ? 'Good morning' : (($__hour < 17) ? 'Good afternoon' : 'Good evening');
?>
<div class="col-12">
  <section class="portal-welcome" aria-labelledby="portal-welcome-title">
    <div class="portal-welcome__who">
      <img class="portal-avatar" src="<?PHP echo htmlspecialchars((string)$staff_photo_link, ENT_QUOTES); ?>" alt="" width="56" height="56" onerror="this.onerror=null;this.src='<?PHP echo $__fallback; ?>'">
      <div>
        <span class="portal-eyebrow">Staff Portal</span>
        <h2 id="portal-welcome-title"><?PHP echo $__greet; ?>, <?PHP echo htmlspecialchars((string)$bs_client_name, ENT_QUOTES); ?></h2>
        <p class="portal-welcome__meta">Staff ID <?PHP echo htmlspecialchars((string)$a_username, ENT_QUOTES); ?> &middot; <?PHP echo date('l, d F Y'); ?></p>
      </div>
    </div>
  </section>
</div>
<?PHP if (!empty($cis_staff_announcements)) {
$cis_prio_meta = array(0 => array('Normal', 'normal'), 1 => array('Important', 'important'), 2 => array('Urgent', 'urgent'));
$cis_fmt = function ($ts) { $x = strtotime((string)$ts); return $x ? date('d M Y, h:i A', $x) : ''; };
?>
<div class="col-12">
  <section class="portal-notices" aria-labelledby="portal-notices-title">
    <div class="portal-notices__head">
      <h3 id="portal-notices-title" class="portal-notices__title">Notices</h3>
      <span class="portal-notices__count"><?PHP echo count($cis_staff_announcements); ?></span>
    </div>
    <ul class="portal-notices__list">
<?PHP foreach ($cis_staff_announcements as $cis_n) {
    $cis_np = isset($cis_prio_meta[(int)$cis_n['priority']]) ? $cis_prio_meta[(int)$cis_n['priority']] : $cis_prio_meta[0];
    $cis_nmsg = trim((string)$cis_n['message']);
    $cis_nprev = mb_strimwidth($cis_nmsg, 0, 220, '...', 'UTF-8');
    $cis_nlink = cis_dash_ann_link($cis_n['link_url']);
    $cis_nlabel = trim((string)$cis_n['link_label']) !== '' ? (string)$cis_n['link_label'] : 'Open';
    $cis_napath = (string)$cis_n['attachment_path'];
    $cis_nattach = ($cis_napath !== '' && strpos($cis_napath, '/') === false && strpos($cis_napath, '\\') === false && strpos($cis_napath, '..') === false)
        ? '../files/announcement/' . rawurlencode($cis_napath) : '';
?>
      <li class="portal-notice portal-notice--<?PHP echo $cis_np[1]; ?>">
        <div class="portal-notice__main">
          <div class="portal-notice__top">
            <span class="portal-pill portal-pill--<?PHP echo $cis_np[1]; ?>"><?PHP echo $cis_np[0]; ?></span>
            <h4 class="portal-notice__name"><?PHP echo htmlspecialchars((string)$cis_n['title'], ENT_QUOTES, 'UTF-8'); ?></h4>
          </div>
          <p class="portal-notice__msg"><?PHP echo nl2br(htmlspecialchars($cis_nprev, ENT_QUOTES, 'UTF-8')); ?></p>
<?PHP if ($cis_nprev !== $cis_nmsg) { ?>
          <details class="portal-notice__more"><summary>Read full notice</summary><p><?PHP echo nl2br(htmlspecialchars($cis_nmsg, ENT_QUOTES, 'UTF-8')); ?></p></details>
<?PHP } ?>
          <p class="portal-notice__meta">Posted <?PHP echo htmlspecialchars($cis_fmt($cis_n['start_dt']), ENT_QUOTES, 'UTF-8'); ?> &middot; Until <?PHP echo htmlspecialchars($cis_fmt($cis_n['expiry_dt']), ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
<?PHP if ($cis_nlink || $cis_nattach !== '') { ?>
        <div class="portal-notice__actions">
<?PHP if ($cis_nlink) { ?>
          <a class="portal-notice__btn" href="<?PHP echo htmlspecialchars($cis_nlink[0], ENT_QUOTES, 'UTF-8'); ?>"<?PHP echo $cis_nlink[1] ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><span><?PHP echo htmlspecialchars($cis_nlabel, ENT_QUOTES, 'UTF-8'); ?></span><svg class="portal-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13M13 6.5 18.5 12 13 17.5"/></svg></a>
<?PHP } ?>
<?PHP if ($cis_nattach !== '') { ?>
          <a class="portal-notice__btn portal-notice__btn--ghost" href="<?PHP echo htmlspecialchars($cis_nattach, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer"><span>Attachment</span></a>
<?PHP } ?>
        </div>
<?PHP } ?>
      </li>
<?PHP } ?>
    </ul>
  </section>
</div>
<?PHP } ?>

	
		  		  	   <!-- Popup message-->
<div class="col-12">   <div class="row">
                                <div class="card" style="background-color:transparent !important;box-shadow:none!important;border:none!important;--bs-card-spacer-y: -0.75rem;"><!--card-->
                                   
                                    <div class="card-body" style="background-color:transparent !important;box-shadow:none!important;"><!--card-body-->
                                        <div class="d-flex flex-wrap gap-1">
                                            <?PHP if(!empty($allowed_links['leave_request.php'])){ ?><a  href="leave_request.php" class="btn btn-primary-subtle col-sm-1 dashboard-width "><button type="button" class="btn"><i class="uil uil-file-edit-alt dashboard-icon" ></i><br>
                                           <span class="dashboard-text">  Pre-Leave</span></button></a><?PHP } ?>
                                          <?PHP if(!empty($allowed_links['defaulter_request.php'])){ ?><a   href="defaulter_request.php" class="btn btn-lg btn-success-subtle  col-sm-1 dashboard-width">  <button type="button" class="btn"><i class="uil uil-file-exclamation-alt dashboard-icon" ></i>
                                            <br>
                                          <span class="dashboard-text"> Post-Leave
                                          </span>  </button></a><?PHP } ?>
                                            
                                            <?PHP if(!empty($allowed_links['cancel_request.php'])){ ?><a   href="cancel_request.php" class="btn btn-warning-subtle col-sm-1 dashboard-width"><button type="button" class="btn"><i class="uil uil-file-lanscape-slash dashboard-icon" ></i><br>
                                           <span class="dashboard-text"> Cancel Leave</span>
                                           </button></a><?PHP } ?>
                                           <?PHP if(!empty($allowed_links['att_report.php'])){ ?><a   href="att_report.php" class="btn btn-info-subtle col-sm-1 dashboard-width"><button type="button" class="btn"><i class="uil uil-bag-alt dashboard-icon" ></i><br>
                                            <span class="dashboard-text"> Att. Summary</span></button></a><?PHP } ?>
                                             <?PHP if(!empty($allowed_links['att_schedule.php'])){ ?><a   href="att_schedule.php" class="btn btn-info-subtle col-sm-1 dashboard-width"><button type="button" class="btn"><i class="uil uil-whatsapp dashboard-icon" ></i><br>
                                            <span class="dashboard-text"> Schedule</span></button></a><?PHP } ?>
                                            <?PHP if(!empty($allowed_links['payslip.php'])){ ?><a   href="payslip.php" class="btn btn-purple-subtle col-sm-1 dashboard-width"><button type="button" class="btn"><i class="uil uil-file-check-alt  dashboard-icon" ></i><br>
                                            <span class="dashboard-text"> Payslip
                                            </span></button></a><?PHP } ?>
                                            <a  style="width:100px;display:none;" href="att_report.php" class="btn btn-danger-subtle col-sm-1 dashboard-width"><button type="button" class="btn" ><i class="uil uil-calender dashboard-icon" ></i><br>
                                            <span class="dashboard-text"> Calendar</span></button></a>
                                            <?PHP if(!empty($allowed_links['circular.php'])){ ?><a   href="circular.php" class="btn btn-secondary-subtle col-sm-1 dashboard-width"><button type="button" class="btn"><i class="uil uil-newspaper dashboard-icon" ></i><br>
                                            <span class="dashboard-text"> Circular</span></button></a><?PHP } ?>
                                             <?PHP if(!empty($allowed_links['profile_update.php'])){ ?><a   href="profile_update.php" class="btn btn-warning-subtle col-sm-1 dashboard-width"><button type="button" class="btn"><i class="uil uil-user dashboard-icon" ></i><br>
                                            <span class="dashboard-text"> Profile</span></button></a><?PHP } ?>
                                             <?PHP if(!empty($allowed_links['account_edit.php'])){ ?><a   href="account_edit.php" class="btn btn-primary-subtle col-sm-1 dashboard-width"><button type="button" class="btn"><i class="uil uil-padlock dashboard-icon" ></i><br>
                                            <span class="dashboard-text"> Password</span></button></a><?PHP } ?>
                                             <a  style="width:100px;display:none;" href="help.php" class="btn btn-purple-subtle col-sm-1 dashboard-width"><button type="button" class="btn"><i class="uil uil-html3-alt  dashboard-icon" ></i><br>
                                            <span class="dashboard-text"> Policies</span></button></a>
                                            
                                            <a  style="width:100px;display:none;" href="logout.php" class="btn btn-danger-subtle col-sm-1"><button type="button" class="btn"><i class="uil uil-sign-out-alt  dashboard-icon" ></i><br>
                                            <span class="dashboard-text"> Logout</span></button></a> 
                                        </div>
                                    </div><!-- end card body -->
                                </div><!-- end card -->
                                </div></div>
<div class="card">
		      <div class="card-body">
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-12 page_container row">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container row">';
			  
			   $sql_search="SELECT id, staff_id, staff_name, staff_initial, staff_title,  staff_gender, job_category, att_category FROM staff_profile_tb WHERE del=1 AND  staff_id='$a_username' AND (releaving_date>DATE(NOW()) OR releaving_date='0000-00-00')   ";  
              $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
              if(mysqli_num_rows($result_search)>0)
              {
              $row_search=mysqli_fetch_array($result_search);
              $st_id=$row_search[0];
              $staff_id=$row_search[1];
              $staff_name=$row_search[2];
              $staff_initial=$row_search[3];
              $staff_title=$row_search[4];
              $staff_gender=$row_search[5];
              $job_category=$row_search[6];
              $att_category=$row_search[7];
              $staff_image='';
              $created_dt=$a_user_dt;
              include_once('../staff_attendance.php');
              ///////////////////Get Attendance Setup/////////////////////
              $leave_ava_month=date('Y-m-d');
              $late_permission=getLPTime($att_category);
              $available_leave=getAvailableLeave($st_id, $leave_ava_month, $late_permission);

  
   $lp_month=$late_permission['payroll_start'];
    if($lp_month=='')
    $lp_month='01';

    ///////////////////Get Remaining CL ML OD/////////////////////
    $available_cl=$available_leave['a_cl'];
    $available_el=$available_leave['a_el'];
   
    $available_od=$available_leave['a_od'];
    $available_off=$available_leave['a_off'];

    $m_total_cl=$available_leave['m_cl'];
    $m_total_el=$available_leave['m_el'];
    $m_total_od=$available_leave['m_od'];

    
    /*$available_cl1=$available_cl;
    if($available_cl!='Unlimited' && $available_cl>0)
    {
    $available_cl1=$available_cl-$m_total_cl;
    if($available_cl1<0)
    $available_cl1=0;
    }
    $available_cl=$available_cl1;*/
    
    if($late_permission['o']['allow_leave']==1 && $late_permission['o']['max_leave']==1 && $available_cl!='Unlimited'){
        if($m_total_cl>=1)
        $available_cl=0;
        else
        $available_cl=1-$m_total_cl;
    }
    
    $total_leave=0;
    if($available_cl!='Unlimited')
      $total_leave+=$available_cl;
    if($available_el!='Unlimited')
      $total_leave+=$available_el;
    if($available_od!='Unlimited')
      $total_leave+=$available_od;
    if($available_off!='Unlimited')
      $total_leave+=$available_off;
if($late_permission['payroll_start']=='01')
$att_month_label=date('M Y',strtotime($leave_ava_month));
else
{
if(date('d',strtotime($leave_ava_month))>=$lp_month)
$att_month_label=date('M',strtotime($leave_ava_month)).' - '.date('M Y',strtotime($leave_ava_month." +1 month "));
else
$att_month_label=date('M',strtotime($leave_ava_month." -1 month ")).' - '.date('M Y',strtotime($leave_ava_month));
}
$permission_count=$late_permission['min_permission']+0;
$late_count=$late_permission['min_late']+0;



   echo '
       <div class="col-xxl-3 col-xl-3">
        <div class="card bg-primary text-white-50">
          <div class="card-header bg-primary text-white">
            <h4 class="my-0 text-white">Leave Available<span class="value">    '. $att_month_label.' </span></h4>
           </div><!-- end card header -->
         <div class="card-body" style="height: 424px;">
           <div class="table-responsive">
            <div style="color:#f1e1e1; text-align:center"><span  style=";font-size:18px;">Total Leave</span><br><span style="font-size:32px;font-weight:bold;">'.$total_leave.'</span>
           <span style="font-size:18px;">Days</span>
           </div>
           
            <table class="table  mb-0 mb-0 text-white">
                <thead style="display:none">
                   <tr  >
                   <th class="bg-primary text-white">Types of Leave</th>
                   <th class="bg-primary text-white">Available Days</th>
                    </tr>
                </thead>
            <tbody>
              <tr >
                <td class="bg-primary text-white">On Duty</td>
                <td class="bg-primary text-white text-end"><span style="font-weight:bold;">'.$available_od.'</span></td>
              </tr>
              <tr>
                <td class="bg-primary text-white">Causal Leave</td>
                <td class="bg-primary text-white text-end"><span style="font-weight:bold;">'.$available_cl.'</span></td>
              </tr>
              <tr>
                <td class="bg-primary text-white">Earned Leave</td>
                <td class="bg-primary text-white text-end"><span style="font-weight:bold;">'.$available_el.'</span></td>
             </tr>
             <tr>
               <td class="bg-primary text-white" >OFF</td>
               <td class="bg-primary text-white text-end"><span style="font-weight:bold;">'.$available_off.'</span></td>
             </tr>
             <tr style="display:none">
               <td class="bg-primary text-white">Total Leave</td>
               <td class="bg-primary text-white text-end"><span style="font-weight:bold;">'.$total_leave.'</span></td>
             </tr>
            
           </tbody><!-- end table -->
         </table><!-- end table -->
          <span style="font-size:11px;">
               * Computer Generated as on '.date("d M y, h:i a").'
             </span>

          </div><!-- end table responsive -->
</div><!-- end card body -->
</div><!-- end card -->
</div>';

$postleave_request_status='';
$od_request_status='';

          $status_string=array(
            '0'=>'<span style="color:#FD9000; display:inline;">Pending</span>',
            '1' => '<span style="color:#337100; display:inline;">Approved</span>',
            '2' => '<span style="color:#D20000; display:inline;">Rejected</span>',
            '3' => '<span style="color:#FD00D5; display:inline;">Cancelled</span>');
             $status_string_class=array(
            '0'=>'table-warning',
            '1' =>'table-success',
            '2' =>'table-danger',
            '3' =>'table-light');
          $request_sdate= date('Y-m-d',strtotime(' -'.$late_permission['leave_apply'].' day'));
          ///////////////////////Leave Request///////////////////////
          $sql_fee="SELECT * FROM 	att_leave_request  where del=1 AND staff_id='$st_id' AND status<'4'  ORDER BY created_dt DESC LIMIT 0,5";
          $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
          if(mysqli_num_rows($result_fee)>0)
          {
            // $leave_request_status.='<p class="lr_title">Pre Leave Request</p>';
            while(( $row_fee=mysqli_fetch_array($result_fee)))
            {
              $r_id=$row_fee['id'];
              $request_id=$row_fee['request_id'];
              $from_date=$row_fee['from_date'];
              $to_date=$row_fee['to_date'];
              $leave_type=$row_fee['leave_type'];
              $l_comments=$row_fee['comments'];
              $l_status=$row_fee['status'];
              $req_session='';
              $leave_date_string='';
              $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM att_leave_request_more WHERE del=1 AND request_id='$r_id' ");
              while(($row_leave=mysqli_fetch_array($sql_leave)))
              {
                $req_date=$row_leave['req_date'];
                $r_session=$row_leave['r_session'];
                $r_att=$row_leave['r_att'];
                $m_att=$row_leave['m_att'];
                
                $leave_date_string.=date('d M',strtotime($req_date)).(strtolower($r_session)!='fullday'?' ('.ucwords(substr($r_session,0,1)).')':'')." : ".(($r_att==$m_att || $l_status!=1)? $r_att.', ' : '<del>'.$r_att.'</del> '.$m_att.', ');
              }
              if($leave_date_string)
              $leave_date_string=substr($leave_date_string,0,-2);
              
              $leave_type_check=substr($leave_type,0,2);
            //   echo $leave_type_check."<br>";
            
                if($leave_type_check!="OD")
                {
                   $leave_request_status.='<div class="heading leave_request" >
                  <p class="leave_request_id" >LR'.$request_id.(trim($leave_type)?' | '.$leave_type:'').'</p>
                  <p class="leave_request_status">  '.$status_string[$l_status].' '.$leave_date_string.(trim($l_comments)?'<br>'.$l_comments:'').'</p>
                  </div>
                  '; 
                }
                else
                {
                    $od_request_status.='<div class="heading leave_request" >
                  <p class="leave_request_id" >LR'.$request_id.(trim($leave_type)?' | '.$leave_type:'').'</p>
                  <p class="leave_request_status">  '.$status_string[$l_status].' '.$leave_date_string.(trim($l_comments)?'<br>'.$l_comments:'').'</p>
                  </div>
                  '; 
                }
              
           }
          }

          ///////////////////////Permission Request///////////////////////
          $sql_fee="SELECT * FROM att_permission_request  where del=1 AND staff_id='$st_id' AND status<'4' ORDER BY created_dt DESC LIMIT 0,5";
          $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
          if(mysqli_num_rows($result_fee)>0)
          {
            // $leave_request_statusp.='<p class="lr_title">Permission Request</p>';
            while(( $row_fee=mysqli_fetch_array($result_fee)))
            {
              $r_id=$row_fee['id'];
              $request_id=$row_fee['request_id'];
              $from_date=$row_fee['from_date'];
              $to_date=$row_fee['to_date'];
              $leave_type=$row_fee['p_type'];
              $l_comments=$row_fee['comments'];
              $l_status=$row_fee['status'];


              $date_str=date('d M',strtotime($from_date)).' : '.
              date('h:i a',strtotime($from_date)).' to '.date('h:i a',strtotime($to_date));



              $leave_request_statusp.='<div class="heading leave_request" >
              <p class="leave_request_id" >PR'.$request_id.' | '.$leave_type.'</p>
              <p class="leave_request_status">  '.$status_string[$l_status].' '.$date_str.(trim($l_comments)?'<br>'.$l_comments:'').'</p>
              </div>
              ';
           }
          }

          ///////////////////////Defaulter Request///////////////////////
          $leave_type_array=array('a'=>'Absent', 'la' => 'Late', 'pe' => 'Permission', 'p' => 'Present');
          $sql_fee="SELECT * FROM 	att_defaulter  where del=1 AND staff_id='$st_id' ORDER BY created_dt DESC LIMIT 0,5";
          $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
          if(mysqli_num_rows($result_fee)>0)
          {
            // $leave_request_status.='<p class="lr_title">Defaulter Request</p>';
            while(( $row_fee=mysqli_fetch_array($result_fee)))
            {
              $r_id=$row_fee['id'];
              $request_id=$row_fee['request_id'];
              $from_date=$row_fee['from_date'];
              $to_date=$row_fee['to_date'];
              $leave_type=$row_fee['leave_type'];
              $leave_stype=$row_fee['leave_stype'];
              $l_comments=$row_fee['comments'];
              $l_status=$row_fee['status'];
              $fsession=$row_fee['f_session'];
              $tsession=$row_fee['t_session'];
              $req_session='';
              $date_str='';
              $fsn=$tsn='';



              $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM att_defaulter_more WHERE del=1 AND request_id='$r_id' ORDER BY req_date ASC");
              $leave_date_string='';
              while(($row_leave=mysqli_fetch_array($sql_leave)))
              {
                $req_date=$row_leave['req_date'];
                $r_session=$row_leave['r_session'];
                $r_a_matt=$row_leave['a_matt'];
                $r_a_eatt=$row_leave['a_eatt'];
                $r_m_att=$row_leave['m_att'];
                $r_e_att=$row_leave['e_att'];
                $r_a_info=$row_leave['a_info'];
                $ref_id=$row_leave['id'];

                if($leave_type_array[$r_m_att])
                $r_m_att=$leave_type_array[$r_m_att];
                if($leave_type_array[$r_e_att])
                $r_e_att=$leave_type_array[$r_e_att];
                if($leave_type_array[$r_a_matt])
                $r_a_matt=$leave_type_array[$r_a_matt];
                if($leave_type_array[$r_a_eatt])
                $r_a_eatt=$leave_type_array[$r_a_eatt];

                $leave_date_tmp=($r_a_matt).(($r_a_matt!=$r_a_eatt && ($r_a_eatt))? (($r_a_matt)?" & ":"").($r_a_eatt):"");
                $leave_date_tmp1=($r_m_att).(($r_m_att!=$r_e_att && ($r_e_att))? (($r_m_att)?" & ":"").($r_e_att):"");
                $fdtmp='';
                if($leave_date_tmp==$leave_date_tmp1 || $l_status!=1)
                $fdtmp=$leave_date_tmp1;
                else
                $fdtmp='<del>'.$leave_date_tmp.'</del> '.$leave_date_tmp1;

                if($leave_date_tmp1!="OD")
                {
                   $leave_date_string.=date('d M',strtotime($req_date)).(strtolower($r_session)!='fullday'?' ('.ucwords(substr($r_session,0,1)).')':'')." : ".$fdtmp.", ";  
                }
                else
                {
                    $leave_date_string1=date('d M',strtotime($req_date)).(strtolower($r_session)!='fullday'?' ('.ucwords(substr($r_session,0,1)).')':'')." : ".$fdtmp.", ";
                    $od_request_status.='<div class="heading leave_request" >
                      <p class="leave_request_id" >DR'.$request_id.' | '.$leave_type_array[$leave_type].' '.($leave_stype?' | '.$leave_stype:'').'</p>
                      <p class="leave_request_status">   '.$status_string[$l_status].' '.$leave_date_string1.(trim($l_comments)?'<br>'.$l_comments:'').'</p>
                      </div>
                      '; 
                }
                

              }
              if($leave_date_string)
              $leave_date_string=substr($leave_date_string,0,-2);
              
            //   echo $leave_date_string."hi";

                if($leave_type!="pe")
                {
                    if($leave_date_string!="")
                    {
                       $postleave_request_status.='<div class="heading leave_request" >
                      <p class="leave_request_id" >DR'.$request_id.' | '.$leave_type_array[$leave_type].' '.($leave_stype?' | '.$leave_stype:'').'</p>
                      <p class="leave_request_status">   '.$status_string[$l_status].' '.$leave_date_string.(trim($l_comments)?'<br>'.$l_comments:'').'</p>
                      </div>
                      '; 
                    }
                }
                else
                {
                    
                        $leave_request_statusp.='<div class="heading leave_request" >
                      <p class="leave_request_id" >DR'.$request_id.' | '.$leave_type_array[$leave_type].' '.($leave_stype?' | '.$leave_stype:'').'</p>
                      <p class="leave_request_status">   '.$status_string[$l_status].' '.$leave_date_string.(trim($l_comments)?'<br>'.$l_comments:'').'</p>
                      </div>
                      '; 
                    
                    
                }
              
           }
          }
          
          
          echo ' 
              <div class="col-xxl-3 col-xl-3">
   <div class="card  border border-success" >
    <div class="card-header  bg-transparent border-success">
      <h4 class="my-0 text-success">Pre-Leave</h4>
    </div><!-- end card header -->
   <div class="card-body" style="height: 424px;
  overflow-y: scroll;">
    <div class="table-responsive">
    <table class="table mb-0">
   <tbody>
    '.$leave_request_status.'
  </tbody><!-- end tbody -->
  </table><!-- end table -->
   
 </div><!-- end table responsive -->
</div><!-- end card body -->
</div><!-- end card -->
</div> 
          
  <div class="col-xxl-3 col-xl-3">
   <div class="card  border border-warning" >
    <div class="card-header   bg-transparent border-warning">
      <h4 class="my-0 text-warning">Post-Leave</h4>
    </div><!-- end card header -->
   <div class="card-body" style="height: 424px;
  overflow-y: scroll;">
    <div class="table-responsive">
    <table class="table mb-0">
   <tbody>
    '.$postleave_request_status.'
  </tbody><!-- end tbody -->
  </table><!-- end table -->
   
 </div><!-- end table responsive -->
</div><!-- end card body -->
</div><!-- end card -->
</div>   
      <div class="col-xxl-3 col-xl-3">
   <div class="card border border-info">
    <div class="card-header bg-transparent border-info">
      <h4 class="my-0 text-info">OD & Permission </h4>
    </div><!-- end card header -->
   <div class="card-body" style="height: 424px;
  overflow-y: scroll;" >
    <div class="table-responsive" >
    <table class="table mb-0">
   <tbody>'.$leave_request_statusp.'
    '.$od_request_status.'
  </tbody><!-- end tbody -->
  </table><!-- end table -->
   
 </div><!-- end table responsive -->
</div><!-- end card body -->
</div><!-- end card -->
</div> 
   ';                       
                            
                           
                      
              }
              $result_cat=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, category_name  FROM  subject_master WHERE del=1 ");
               while(($row_cat=mysqli_fetch_array($result_cat))!=false)
               {
               $tr_department_name=$row_cat['category_name'];
               $tr_id=$row_cat['id'];
               $tr_department_name=stripslashes($tr_department_name);
               $subject_category_array[$tr_id]=$tr_department_name;
               }
              
              $batchstr=array('1' => 'A','2' => 'B','3' => 'C','4' => 'D','5' => 'E','6' => 'F','7' => 'G','8' => 'H','9' => 'I','10' => 'J','11' => 'K','12' => 'L','1,2' => 'A,B','3,4' => 'C,D','1,3' => 'A,C','2,4' => 'B,D'); 
              
              
              $event_name='';
              $today_date=date('Y-m-d');
           
                      
                               
                            ?>
                             

                                 <?PHP
                                 $sql_exam='SELECT DISTINCT(B.short_subject_name),A.exam_name,A.subject_id,A.current_year,A.exam_date,B.subject_category,A.batch_no,A.academic_type,A.exam_session FROM  cia_schedule_tb AS A INNER JOIN basic_subject_marks_tb AS B ON A.subject_id=B.subject_id WHERE A.del=1 AND B.del=1 AND A.exam_date>="'.$today_date.'" AND (A.invigilator="'.$st_id.'" OR A.invigilator LIKE "%,'.$st_id.'" OR A.invigilator LIKE "'.$st_id.',%" OR A.invigilator LIKE "%,'.$st_id.',%")  ORDER BY A.exam_date ASC';
                           //   echo $sql_exam;
                               $result_exam=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_exam);
                               if($row_exam){
                               echo '<div class="col-sm-12"> <div class="col-xxl-12 col-xl-12">
   <div class="card  border border-success">
    <div class="card-header  bg-transparent border-success">
      <h4 class="my-0 text-success">
          Exam Schedule
       </h4>
    </div><!-- end card header -->
   <div class="card-body" style="overflow-y: scroll;">
           <div class="table-responsive">';
                               while(($row_exam=mysqli_fetch_array($result_exam)))
                               {
                                   
                                $e_sub_name=$row_exam['0'];  
                                $event_name=$row_exam['1'];
                                $event_description=$row_exam['2'];
                                $exam_year=$row_exam['3'];
                                $event_from_date=$row_exam['4'];
                                $e_sub_cate=$row_exam['5'];
                                $e_sub_bat=$row_exam['6'];
                                $e_academic_type=$row_exam['7'];
                                $e_exam_session=$row_exam['8'];
                                
                                $event_from_date=date('d-m-Y',strtotime($event_from_date));
                              
                                if($subject_category_array[$e_sub_cate]=='Theory'){$batch_str=' ';}
                                else
                                {$batch_str=': Batch - '.$batchstr[$e_sub_bat].' ';}
                                
                                $sql_dept="SELECT A.exam_name,B.session_fn,B.session_an FROM  cia_exam_name AS A INNER JOIN cia_setup AS B ON B.exam_name=A.id WHERE A.del=1 AND B.del=1 AND B.id='$event_name' ORDER BY exam_order ASC";
         $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_dept);
         while(($row_dept=mysqli_fetch_array($result_dept))!=false)
         {
         $r_e_name=$row_dept['0'];
         $r_session_fn=$row_dept['1'];
         $r_session_an=$row_dept['2'];
         
         $ex_sub_bat=explode(',', $e_sub_bat);

           if(trim(strtolower($e_exam_session))=='an')
           $exam_session=$r_session_an;
           else
           $exam_session=$r_session_fn;

                                echo '<div class="card-body" style="overflow-y: auto; padding:20px;">
                                    
                                    <h4 style="font-size:20px; font-weight:bold;">'.stripslashes(utf8_decode($r_e_name)).'</h4>
                                    <div class="leave_request_id"> <p >'.$exam_year.' Year : '.ucfirst($e_academic_type).' '.$batch_str.' : '.$subject_category_array[$e_sub_cate].' : '.$e_sub_name.'</p>
                                    <p style="font-size: 13px;font-style: italic;">on '.stripslashes($event_from_date).' Time : '.$exam_session.'</p></div>
                                </div>';
         }
                               }
    $sql_exam='SELECT DISTINCT(B.short_subject_name),A.exam_name,A.subject_id,A.current_year,A.exam_date,B.subject_category,A.batch_no,A.academic_type,A.exam_session FROM  cia_schedule_the_tb AS A INNER JOIN basic_subject_marks_tb AS B ON A.subject_id=B.subject_id WHERE A.del=1 AND B.del=1  AND (A.evaluator="'.$st_id.'" OR A.evaluator LIKE "%,'.$st_id.'" OR A.evaluator LIKE "'.$st_id.',%" OR A.evaluator LIKE "%,'.$st_id.',%")  ORDER BY A.pap_eva_frm ASC';
                          //    echo $sql_exam;
                               $result_exam=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_exam);
                               while(($row_exam=mysqli_fetch_array($result_exam)))
                               {
                                   
                                $e_sub_name=$row_exam['0'];  
                                $event_name=$row_exam['1'];
                                $event_description=$row_exam['2'];
                                $exam_year=$row_exam['3'];
                                $event_from_date=$row_exam['4'];
                                $e_sub_cate=$row_exam['5'];
                                $e_sub_bat=$row_exam['6'];
                                $e_academic_type=$row_exam['7'];
                                $e_exam_session=$row_exam['8'];
                                
                                $event_from_date=date('d-m-Y',strtotime($event_from_date));
                              
                                if($subject_category_array[$e_sub_cate]=='Theory'){$batch_str=' ';}
                                else
                                {$batch_str=': Batch - '.$batchstr[$e_sub_bat].' ';}
                                
                                $sql_dept="SELECT A.exam_name,B.session_fn,B.session_an FROM  cia_exam_name AS A INNER JOIN cia_setup AS B ON B.exam_name=A.id WHERE A.del=1 AND B.del=1 AND B.id='$event_name' ORDER BY exam_order ASC";
         $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_dept);
         while(($row_dept=mysqli_fetch_array($result_dept))!=false)
         {
         $r_e_name=$row_dept['0'];
         $r_session_fn=$row_dept['1'];
         $r_session_an=$row_dept['2'];
         
         $ex_sub_bat=explode(',', $e_sub_bat);

           if(trim(strtolower($e_exam_session))=='an')
           $exam_session=$r_session_an;
           else
           $exam_session=$r_session_fn;

                                echo '<div class="card-body" style="overflow-y: auto; padding:20px;">
                                    
                                    <h4 style="font-size:20px; font-weight:bold;">'.stripslashes(utf8_decode($r_e_name)).'</h4>
                                    <div class="leave_request_id"> <p >'.$exam_year.' Year : '.ucfirst($e_academic_type).' '.$batch_str.' : '.$subject_category_array[$e_sub_cate].' : '.$e_sub_name.'</p>
                                    <p style="font-size: 13px;font-style: italic;">on '.stripslashes($event_from_date).' Time : '.$exam_session.'</p></div>
                                </div>';
         }
                               }
                               
                               
                                        
                 echo '</div><!-- end table responsive -->
</div><!-- end card body -->
</div><!-- end card -->
</div>
                     
               </div>';
               
                     }
                     ?>
                     
			   <!-- Popup message-->

        

                               <?PHP 
                               
                               
                               $sql_chapter = 'SELECT * FROM  circular_tb WHERE del=1 AND (a_for!="student") AND c_status=1 AND to_date >="'.$today_date.'" ORDER BY c_date DESC';
                    $result_chapter = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_chapter);
                    if (mysqli_num_rows($result_chapter) > 0) {
                    ?>
                            <section class="card">
                         <div class="card-body progress-panel">
                             <div class="task-progress">
                                 <h1>Circular</h1>
                             </div>
                             <div class="task-option">
                             </div>
                         </div>
                         <table class="table table-hover personal-task">
                             <tbody>
                                        <?PHP

                                        while (($row_chapter = mysqli_fetch_array($result_chapter)) != false) {
                                            $event_id = $row_chapter['id'];
                                            $event_title = $row_chapter['title'];
                                            $event_stitle = $row_chapter['s_title'];
                                            $event_from_date = $row_chapter['c_date'];
                                            $event_stitle=stripslashes(utf8_decode($event_stitle)) ;
                                           
	                                        $event_id=$event_id.'___'.md5($event_id.'__stu_cur');
                                            $event_from_date = date('d-m-Y', strtotime($event_from_date));
                                            echo '
                                <tr>
                                    <td>
                                    <h4 style="margin-bottom:0px;"><a href="circular.php?id='.$event_id.'">' . stripslashes(utf8_decode($event_title)).'</a>'.($event_stitle?'<small><br>'.$event_stitle.'</small>':''). '  </h4>
                                    <div style="font-size:11px;">on ' . stripslashes($event_from_date) . '</div>
                                    <a href="circular.php?id='.$event_id.'">Read More</a>
                                     </td>
                                        <td> </td>
                                </tr>
                                ';
                                        }
                                        ?> </tbody>
                         </table>
                     </section>

                        <?PHP
                    }
                    
                               $sql_chapter='SELECT title, description, from_date FROM  staff_announcement WHERE del=1  AND (a_for="all" or a_for="staff") AND from_date<="'.$today_date.'" AND to_date>="'.$today_date.'" ORDER BY from_date DESC, id ASC';
                               $result_chapter=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_chapter);
                               if(mysqli_num_rows($result_chapter)>0)
                               {
                            ?>
                            <div class="col-xxl-12 col-xl-12">
   <div class="card  border border-success">
    <div class="card-header  bg-transparent border-success">
      <h4 class="my-0 text-success">
          Announcements
       </h4>
    </div><!-- end card header -->
   <div class="card-body" style="height: 400px;
  overflow-y: scroll;">
           <div class="table-responsive">
                         <table class="table table-hover personal-task">
                             <tbody>
                                 <?PHP
                                 
                               while(($row_chapter=mysqli_fetch_array($result_chapter)))
                               {
                                $event_title=$row_chapter['title'];
                                $event_description=$row_chapter['description'];
                                $event_from_date=$row_chapter['from_date'];
                                $event_from_date=date('d-m-Y',strtotime($event_from_date));

                                echo '
                                <tr>
                                    <td>
                                    <h4>'.stripslashes(utf8_decode($event_title)).'</h4>
                                    <div style="font-size:11px;">on '.stripslashes($event_from_date).'</div>
                                    '.stripslashes($event_description).'

                                    </td>
                                        <td> </td>
                                </tr>

                                ';
                               }
                               ?>
                               
                                 </tbody>
                         </table>
                                   </div><!-- end table responsive -->
</div><!-- end card body -->
</div><!-- end card -->
</div>
                     
               
                     
                     <?PHP
                               }
                               
                        

                               ?>




</div></div>
                           

</div>
                      </aside>
				<!-- last div container-->	 
	
		 </div>
      </div>
      </div>
      <!--main content end-->
  
  
  
  
  
  
            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            <script>document.write(new Date().getFullYear())</script> &copy; <?PHP  echo ADMIN_TITLE ?>.
                        </div>
                   
                    </div>
                </div>
            </footer>
        
        <!-- end main content-->

    </div>
    <!-- END layout-wrapper -->
    <?PHP     echo $basic_theme_details_array['theme']; ?>
<span id="update_script">  </span>
 <script src="js/jquery.js"></script>


   <?PHP    echo $basic_js_details_array['basic'];?>

<?PHP if (!empty($cis_urgent_announcements)) { ?>
<!-- Urgent-only popup (announcement_tb, Bootstrap 5 modal - no new JS dependency) -->
<div class="modal fade" id="cisAnnouncementModal" tabindex="-1" aria-labelledby="cisAnnouncementModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="cisAnnouncementModalLabel">Urgent notice</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
<?PHP
$cis_ann_count = count($cis_urgent_announcements);
for ($cis_ann_i = 0; $cis_ann_i < $cis_ann_count; $cis_ann_i++) {
    $cis_ann = $cis_urgent_announcements[$cis_ann_i];
    $cis_ann_title = htmlspecialchars($cis_ann['title'], ENT_QUOTES, 'UTF-8');
    $cis_ann_message = nl2br(htmlspecialchars($cis_ann['message'], ENT_QUOTES, 'UTF-8'));
    $cis_ann_display = ($cis_ann_i === 0) ? '' : ' style="display:none;"';
?>
        <div class="cis-announcement-item"<?PHP echo $cis_ann_display; ?> data-cis-ann-index="<?PHP echo $cis_ann_i; ?>">
          <h6><?PHP echo $cis_ann_title; ?></h6>
          <p><?PHP echo $cis_ann_message; ?></p>
<?PHP
    $cis_ann_link = cis_dash_ann_link($cis_ann['link_url']);
    if ($cis_ann_link) {
        $cis_ann_link_label = trim((string)$cis_ann['link_label']) !== '' ? (string)$cis_ann['link_label'] : 'Open';
?>
          <p><a class="btn btn-sm btn-primary" href="<?PHP echo htmlspecialchars($cis_ann_link[0], ENT_QUOTES, 'UTF-8'); ?>"<?PHP echo $cis_ann_link[1] ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?PHP echo htmlspecialchars($cis_ann_link_label, ENT_QUOTES, 'UTF-8'); ?></a></p>
<?PHP } ?>
<?PHP
    // attachment_path is only ever the randomized filename Phase 8B's
    // upload handler generated (no path separators, no user input) -
    // rebuilt into a path under files/announcement/ only, never trusted
    // as a full path from anywhere else.
    $cis_ann_attach_path = $cis_ann['attachment_path'];
    if ($cis_ann_attach_path
        && strpos($cis_ann_attach_path, '/') === false
        && strpos($cis_ann_attach_path, '\\') === false
        && strpos($cis_ann_attach_path, '..') === false) {
        $cis_ann_attach_url = '../files/announcement/' . rawurlencode($cis_ann_attach_path);
        $cis_ann_attach_name = htmlspecialchars((string)$cis_ann['attachment_name'], ENT_QUOTES, 'UTF-8');
        if ($cis_ann['attachment_type'] === 'image') {
?>
          <div class="cis-announcement-attachment">
            <img src="<?PHP echo $cis_ann_attach_url; ?>" alt="<?PHP echo $cis_ann_attach_name; ?>" style="max-width:100%;max-height:300px;display:block;margin-top:10px;">
          </div>
<?PHP
        } elseif ($cis_ann['attachment_type'] === 'pdf') {
?>
          <div class="cis-announcement-attachment" style="margin-top:10px;">
            <span>&#128196; <?PHP echo $cis_ann_attach_name; ?></span>
            <a href="<?PHP echo $cis_ann_attach_url; ?>" target="_blank" rel="noopener" class="btn btn-sm btn-primary" style="margin-left:8px;">View PDF</a>
          </div>
<?PHP
        }
    }
?>
        </div>
<?PHP } ?>
      </div>
      <div class="modal-footer">
<?PHP if ($cis_ann_count > 1) { ?>
        <div class="cis-announcement-nav" style="margin-right:auto;">
          <button type="button" class="btn btn-sm btn-outline-secondary" id="cisAnnPrev">Previous</button>
          <span id="cisAnnPosition">1 / <?PHP echo $cis_ann_count; ?></span>
          <button type="button" class="btn btn-sm btn-outline-secondary" id="cisAnnNext">Next</button>
        </div>
<?PHP } ?>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var modalEl = document.getElementById('cisAnnouncementModal');
    if (!modalEl || typeof bootstrap === 'undefined') { return; }
    var items = modalEl.querySelectorAll('.cis-announcement-item');
    var current = 0;
    var posEl = document.getElementById('cisAnnPosition');
    function showItem(idx) {
        for (var i = 0; i < items.length; i++) {
            items[i].style.display = (i === idx) ? '' : 'none';
        }
        if (posEl) { posEl.textContent = (idx + 1) + ' / ' + items.length; }
    }
    var prevBtn = document.getElementById('cisAnnPrev');
    var nextBtn = document.getElementById('cisAnnNext');
    if (prevBtn) {
        prevBtn.addEventListener('click', function () {
            current = (current - 1 + items.length) % items.length;
            showItem(current);
        });
    }
    if (nextBtn) {
        nextBtn.addEventListener('click', function () {
            current = (current + 1) % items.length;
            showItem(current);
        });
    }
    var seenKey = 'cisUrgentSeen:<?PHP
$cis_seen_ids = array();
foreach ($cis_urgent_announcements as $cis_u) { $cis_seen_ids[] = (int)$cis_u['id'] . '@' . preg_replace('/[^0-9]/', '', (string)$cis_u['expiry_dt']) . 'p' . (int)$cis_u['priority']; }
echo implode(',', $cis_seen_ids);
?>';
    try {
        if (window.sessionStorage.getItem(seenKey)) { return; } /* already shown in this browser session */
        window.sessionStorage.setItem(seenKey, '1');
    } catch (e) { /* storage blocked: show it */ }
    var cisAnnouncementModalInstance = new bootstrap.Modal(modalEl);
    cisAnnouncementModalInstance.show();
});
</script>
<?PHP } ?>

  </body>
</html>
