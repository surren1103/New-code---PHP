<?PHP
session_start();
if(!$_SESSION['myusername_login']){
header("location:logout");
}
ini_set('max_execution_time', 10);
$a_username=$_SESSION['myusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);//////////////Log////////////
include_once('config.php');
include_once('log.php');
date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_dt=date("Y-m-d H:i:s");
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
 $request_status=0;
 $final_attendance_status='<p>Invalid Staff...</p>';
 if($_SERVER['REQUEST_METHOD']=='POST')
 {
$sesarray=array("AN" => "afternoon", "FN" => "forenoon");
$ses_sarray=array("afternoon" => "AN", "forenoon" => "FN", "fullday" => '');
$alp_array=array("a" => "Absent", "la" => "Late", "pe" => 'Permission', "p" => 'Present');
 $flag=$_REQUEST['flag'];
if($flag==1)
{
  $st_id=$_SESSION['current_staffid'];
  $session_id=$_SESSION['current_session'];

  $sql_search="SELECT A.staff_id, A.staff_name, A.staff_initial, A.staff_title, A.staff_gender, A.job_category, B.staff_image, B.created_dt, A.att_category  FROM staff_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id WHERE A.del=1 AND A.id='$st_id' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1 AND B.staff_id='$st_id' AND B.id='$session_id' ";
  $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
  if(mysqli_num_rows($result_search)>0)
  {
  $row_search=mysqli_fetch_array($result_search);
  $staff_id=$row_search[0];
  $staff_name=$row_search[1];
  $staff_initial=$row_search[2];
  $staff_title=$row_search[3];
  $staff_gender=$row_search[4];
  $job_category=$row_search[5];
  $staff_image=$row_search[6];
  $created_dt=$row_search[7];
  $att_category=$row_search[8];


  $leave=$_POST['leave'];  //single or morethan one
  $fdate=$_POST['fdate'];
  $tdate=$_POST['tdate'];
  $fsession=$_POST['fsession'];
  $tsession=$_POST['tsession'];
  $leave_opt=$_POST['leave_opt'];  // a/pe/la
  $leave_type=$_POST['leave_type']; // Persional / OD

  $from_date_session='fullday';
  $to_date_session='fullday';
  if($leave=='lessone')
  {
  if($fsession==$tsession && $fsession)
  $from_date_session=$sesarray[$fsession];
  }
  else
  {
  if($fsession=='AN') $from_date_session=$sesarray[$fsession];
  if($tsession=='FN') $to_date_session=$sesarray[$tsession];
  }


  $leave=addslashes($leave);
  $leave_type=addslashes($leave_type);
  $final_error_msg='';
  if(($fdate=='') || ($leave=='moreone' && $tdate==''))
  $final_error_msg='Invalid Input...';
  else if($leave=='lessone' &&  $fdate )
  $tdate=$fdate;
  else if($leave=='moreone' && strtotime($tdate)<strtotime($fdate))
  $final_error_msg='Invalid Input...';

    $staff_id=addslashes($staff_id);
    $staff_img=addslashes($staff_img);
    $leave=addslashes($leave);
    $fdate=date('Y-m-d',strtotime($fdate));
    $tdate=date('Y-m-d',strtotime($tdate));
    if($final_error_msg=='')
    {
    if($leave=='lessone')
    {
      $sql_lcheck=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT req_date, r_session FROM att_defaulter_more WHERE del=1 AND req_date='$fdate' AND staff_id='$st_id' AND status<=1");
      while(($row_lcheck=mysqli_fetch_array($sql_lcheck))!=false)
      {
      $req_session=$row_lcheck[1];
      if(($from_date_session!='' && $req_session=='') || ($from_date_session!='fullday' && $req_session!='fullday' && $req_session!=$from_date_session))
      $final_error_msg='';
      else
      $final_error_msg='Request exist on '.$fdate;
      if($final_error_msg!='')
      break;
      }
    }
    else {
        $sql_lcheck=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT req_date, r_session FROM att_defaulter_more WHERE del=1 AND (((req_date='$fdate' AND r_session='$from_date_session') OR req_date>'$fdate')  AND ((req_date='$tdate' AND r_session='$to_date_session') OR req_date<'$tdate'))  AND staff_id='$st_id' AND status<=1");
        
      /*$sql_lcheck=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT req_date, r_session FROM att_defaulter_more WHERE del=1 AND ((req_date>='$fdate' AND req_date<='$tdate') OR (req_date='$fdate' AND r_session='$from_date_session')  OR (req_date='$tdate' AND r_session='$to_date_session'))  AND staff_id='$st_id' AND status<=1");*/
      while(($row_lcheck=mysqli_fetch_array($sql_lcheck))!=false)
      $req_session.=date('d-m', strtotime($row_lcheck[0])).', ';

      if($req_session)
      $final_error_msg='Request exist on '.substr($req_session,0,-2).'.';
    }
    }

    if($final_error_msg=='')
    {
    include_once('staff_attendance.php');
    ///////////////////Get Attendance Setup/////////////////////
    $late_permission=getLPTime($att_category);
    $leave_con=$late_permission['o'];
    $available_leave=getAvailableLeave($st_id, $fdate, $late_permission);

    ///////////////////Get Include Holiday/////////////////////
    $inc_cl_holiday=$leave_con['inc_leave_holiday'];
    $inc_od_holiday=$leave_con['inc_od_holiday'];
    $inc_el_holiday=$leave_con['inc_el_holiday'];
    $inc_off_holiday=$leave_con['inc_off_holiday'];
    $inc_leave_req_holiday=$leave_con['inc_lr_holiday'];
    $available_allow_leave=$leave_con['allow_leave'];
    $available_allow_off=$leave_con['allow_off'];

    ///////////////////Get Remaining CL EL OD/////////////////////
    $available_cl=$available_leave['a_cl'];
    $available_el=$available_leave['a_el'];
    $available_od=$available_leave['a_od'];
    $available_off=$available_leave['a_off'];

    $m_total_cl=$available_leave['m_cl'];
    $m_total_el=$available_leave['m_el'];
    $m_total_od=$available_leave['m_od'];
    $m_total_off=$available_leave['m_off'];
    $available_cl1=$available_cl;
    if($available_cl!='Unlimited' && $late_permission['max_leave']>0)
    {
    $available_cl1=$late_permission['max_leave']-$m_total_cl;
    if($available_cl<$available_cl1)
    $available_cl1=$available_cl;
    }
    $available_cl=$available_cl1;


    $p_total_leave=0;
    $o_total_leave=0;
    $off_total_leave=0;
    $total_leave=0;
    if($available_cl1!='Unlimited')
      $p_total_leave+=$available_cl1;
    if($available_el!='Unlimited')
      $p_total_leave+=$available_el;
    if($available_od!='Unlimited')
      $o_total_leave+=$available_od;
    if($available_off!='Unlimited')
      $off_total_leave+=$available_off;


    $o_style=$p_style=$off_style=' style="display:none;" ';
    if($leave_type=='OD'){
    $o_style='';
    $total_leave=$o_total_leave;
    }
    else if($leave_type=='OFF'){
    $off_style='';
    $total_leave=$off_total_leave;
    }
    else{
    $p_style='';
    $total_leave=$p_total_leave;
    }

       ///////////////////Get Remaining CL EL OD END/////////////////////


    $attendance_details="<div  class='col-xs-8' >
    <table class='table table-bordered' >
    <thead>
    <tr><th height='30' width='40%'>Date</th>
    <th width='30%'>Session</th>
    <th width='30%'>Leave Type</th></tr>
    </thead>
    <tbody>";

    ///////////////////Get Working or Holiday/////////////////////
    $att_from_date=strtotime($fdate);
    $att_to_date=strtotime($tdate);
    $att_current_date=date('Y-m-d',$att_from_date);
    $prevatt_date=date('Y-m-d',strtotime($att_current_date.' -1 day'));
    $att_day_array=array();
    $attendance_status=array();
    $total_no_day=0;
    $attendance_status[$prevatt_date]=getAttendanceTime($st_id,$staff_id,$prevatt_date,$late_permission);
    for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
    {
      $att_current_date=date('Y-m-d',$m);
      $att_day_array[]=$att_current_date;
      $attendance_status[$att_current_date]=getAttendanceTime($st_id,$staff_id,$att_current_date,$late_permission);
      if(strtolower($attendance_status[$att_current_date][4])!='w' || ($inc_leave_req_holiday==1 && $leave_opt=='a'))
      {
        if($from_date_session!='fullday' && $att_current_date==$fdate)
          $total_no_day+=0.5;
        else if($to_date_session!='fullday' && $att_current_date==$tdate && $leave=='moreone')
          $total_no_day+=0.5;
        else
          $total_no_day+=1;
      }
    }
    $att_current_date=date('Y-m-d',$m);
    $attendance_status[$att_current_date]=getAttendanceTime($st_id,$staff_id,$att_current_date,$late_permission);
    ///////////////////Get Working or Holiday END/////////////////////
 
    if($leave_opt=='a'){
    ///////////////////Calculate EL Days/////////////////////
    $el_allowed_date=array();
    $el_allow_flag=0;
    if($leave_type=='Personal'){
     if($total_no_day>=$late_permission['min_el']  && ($available_el>=$late_permission['min_el'] || $available_el==='Unlimited')){
     for($d=0;$d<sizeof($att_day_array);$d++)
     {
       $att_dt=$att_day_array[$d];
       $curr_att_status=strtolower($attendance_status[$att_dt][4]);
       if($curr_att_status=='w' || $inc_leave_req_holiday==1)
       $el_allowed_date[]=$att_dt;
     }
     if(sizeof($el_allowed_date)>=$late_permission['min_el'])
     $el_allow_flag=1;
     if(sizeof($el_allowed_date)==3 && strtolower(date('l',strtotime($el_allowed_date[0])))=='saturday')
     $el_allow_flag=0;
   }
 }

    ///////////////////Calculate Leave Types/////////////////////
    $counter=0;
    $taken_leave=array('LOP'=>0, 'OD' => 0, 'CL' => 0, 'EL' => 0, 'OFF' => 0);
    foreach($att_day_array as $att_dt)
    {
      $cur_date=$att_dt;
      $cur_att_status=strtolower($attendance_status[$cur_date][4]);
      $current_session='';
      if($from_date_session!='fullday' && $cur_date==$fdate)
      {
        $current_session=$from_date_session;
          $leave_lmt=0.5;
      }
      else if($to_date_session!='fullday' && $cur_date==$tdate && $leave=='moreone')
      {
          $current_session=$to_date_session;
          $leave_lmt=0.5;
      }
      else
      {
        $current_session='fullday';
        $leave_lmt=1;
      }

      $allow_leave=0;
      if($inc_leave_req_holiday==1 || $cur_att_status=='w'){
      $prev_date=date('Y-m-d',strtotime($att_dt.' -1 day'));
      $next_date=date('Y-m-d',strtotime($att_dt.' +1 day'));
      $prev_att_status=strtolower($attendance_status[$prev_date][4]);
      $next_att_status=strtolower($attendance_status[$next_date][4]);
      $leave_fill='LOP';
      if($leave_type=='OD'){
        if(($available_od>=$leave_lmt || $available_od==='Unlimited') && ($inc_od_holiday==1 ||  $cur_att_status=='w'))
        {
          $leave_fill="OD";
          if($available_od!='Unlimited')
          $available_od-=$leave_lmt;
        }
        $allow_leave=1;
      }
      else if($leave_type=='OFF'){

        if(($available_off>=$leave_lmt || $available_off==='Unlimited') && ($inc_off_holiday==1 ||  $cur_att_status=='w') && ($taken_leave['OFF']+$leave_lmt)<=$available_allow_off)
        {
          $leave_fill="OFF";
          if($available_off!='Unlimited')
          $available_off-=$leave_lmt;
        }
        $allow_leave=1;
      }
      else {
        if(($available_el>=$leave_lmt || $available_el==='Unlimited') && ($taken_leave['EL']+$leave_lmt)<=$late_permission['max_el'] &&
        $el_allow_flag==1 && $taken_leave['CL']==0 &&
        ($inc_el_holiday==1 ||  $cur_att_status=='w')){
          $leave_fill="EL";
          if($available_el!='Unlimited')
          $available_el-=$leave_lmt;
            $allow_leave=1;
       }
       else if(($available_cl1>=$leave_lmt || $available_cl1==='Unlimited') && strtolower(date('l',strtotime($att_dt)))!='monday' && $taken_leave['EL']==0 &&
       ($inc_cl_holiday==1 ||  $cur_att_status=='w')  && ($taken_leave['CL']+$leave_lmt)<=$available_allow_leave )
        {
          //CL CHECK PREVIOUS NEXT Day Working else if($prev_att_status=='w'  && $cur_att_status=='w' && ($next_att_status=='w' || ( strtolower(date('l',strtotime($att_dt)))=='saturday'  && $prev_att_status=='w')) && ($available_cl1>=$leave_lmt || $available_cl1==='Unlimited') && $taken_leave['EL']==0 )
          $leave_fill="CL";
          if($available_cl1!='Unlimited')
          $available_cl1-=$leave_lmt;
            $allow_leave=1;
        }
        else if( $cur_att_status=='w' || $inc_leave_req_holiday==1)
            $allow_leave=1;
/*else if($prev_att_status=='w' && $next_att_status=='w' && ($available_cl1>=$leave_lmt || $available_cl1==='Unlimited') && $taken_leave['EL']==0 )*/
      }
      }
      if($allow_leave==1){
      $taken_leave[$leave_fill]+=$leave_lmt;
      $off_prev_dates[]=$cur_date; $off_prev_types[]=$leave_fill; $off_prev_sess[]=$current_session;   // OFF: checked below, never a silent LOP
      $attendance_details.="<tr>
      <td height='30' nowrap>".date('d-m-Y l',strtotime($cur_date))."
      <input type='hidden' name='leave_dt[]' id='leave_dt[]' value='$cur_date' />
      <input type='hidden' name='leave_session[]' id='leave_session[]' value='$current_session' />
      <input type='hidden' name='att_leave_type[]' id='att_leave_type[]' value='$leave_fill' />
      </td>
      <td>".ucwords($current_session)."</td>
      <td>".($alp_array[$leave_fill]?$alp_array[$leave_fill]:$leave_fill)."</td></tr>";
      $counter++;
      }

    }

    ///////////////////Calculate Leave Types END/////////////////////


    $attendance_details.="</tbody></table></div>

    <div  class='col-xs-3' >
    <table class='table table-bordered' >
    <thead>
    <tr>
    <th height='30' width='40%'></th>
    <th width='30%'>Available </th>
    <th width='30%'>Taken </th>
    </tr>
    </thead>
    <tbody>
    <tr>
    <td $o_style>OD</td>
    <td $o_style><strong>".$available_leave['a_od']."</strong></td>
    <td $o_style>".($taken_leave['OD']+0)."</td>
    </tr>
    <tr>
    <td $off_style>OFF</td>
    <td $off_style><strong>".$available_leave['a_off']."</strong></td>
    <td $off_style>".($taken_leave['OFF']+0)."</td>
    </tr>
    <td $p_style>CL</td>
    <td $p_style><strong>".$available_cl."</strong></td>
    <td $p_style>".($taken_leave['CL']+0)."</td>
    </tr>
    <td $p_style>EL</td>
    <td $p_style><strong>".$available_leave['a_el']."</strong></td>
    <td $p_style>".($taken_leave['EL']+0)."</td>
    </tr>
    <td height='30' >LOP</td><td><strong> -</strong> </td>
    <td >".($taken_leave['LOP']+0)."</td>
    </tr>
    <td>Total </td><td><strong> $total_leave </strong></td>
    <td>".($taken_leave['LOP'] + $taken_leave['OD'] + $taken_leave['CL'] + $taken_leave['EL']  + $taken_leave['OFF'] + 0)."</td>
    </tr>
    </tbody>
    </table></div>
    ";
  }
    else {


      ///////////////////Calculate Leave Types/////////////////////
      $counter=0;
      foreach($att_day_array as $att_dt)
      {
        $cur_date=$att_dt;
        $cur_att_status=strtolower($attendance_status[$cur_date][4]);
        $current_session='';
        if($from_date_session!='fullday' && $cur_date==$fdate)
        {
          $current_session=$from_date_session;
            $leave_lmt=0.5;
        }
        else if($to_date_session!='fullday' && $cur_date==$tdate && $leave=='moreone')
        {
            $current_session=$to_date_session;
            $leave_lmt=0.5;
        }
        else
        {
          $current_session='fullday';
          $leave_lmt=1;
        }

        if($cur_att_status=='w'){
        $attendance_status1=getAttendance($st_id,$staff_id,$cur_date,$late_permission);
        if($current_session=='fullday')
          $session_time="I: ".$attendance_status1['mt']." O: ".$attendance_status1['et'];
        else if($current_session=='forenoon')
          $session_time=$attendance_status1['mt'];
        else if($current_session=='afternoon')
          $session_time=$attendance_status1['et'];

        $attendance_details.="<tr>
        <td height='30' nowrap>".date('d-m-Y l',strtotime($cur_date))."
        <input type='hidden' name='leave_dt[]' id='leave_dt[]' value='$cur_date' />
        <input type='hidden' name='leave_session[]' id='leave_session[]' value='$current_session' />
        <input type='hidden' name='session_time[]' id='session_time[]' value='$session_time' />
        <input type='hidden' name='att_leave_type[]' id='att_leave_type[]' value='$leave_opt' />
        </td>
        <td>".$ses_sarray[$current_session]." ($session_time)</td>
        <td>".($alp_array[$leave_opt]?$alp_array[$leave_opt]:$leave_opt)."</td></tr>";
        $counter++;
        }

      }

      ///////////////////Calculate Leave Types END/////////////////////


      $attendance_details.="</tbody></table></div>";

    }
$off_err='';
if($counter>0){
  require_once(dirname(__FILE__) . '/../leave_off_lib.php');
  $off_err=cis_off_legacy_check($st_id, $fdate, ($leave_opt=='a') ? $leave_type : '', $off_prev_dates ?? array(), $off_prev_types ?? array(), $off_prev_sess ?? array());
}
if($off_err!==''){
    // OFF asked for but not every day can be OFF: say why instead of offering a request with LOP days
    $final_attendance_status='<div class="alert alert-block alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>'.htmlspecialchars($off_err, ENT_QUOTES, 'UTF-8').'</div>';
    $request_status=2;
}
else if($counter>0){
    $final_attendance_status=$attendance_details;
    $request_status=1;
}
else
{
    $final_attendance_status='<div class="alert alert-block alert-danger fade in">
   <button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>Please Try Later</div>';
    $request_status=2;
}


  }
  else {
    $final_attendance_status='<div class="alert alert-block alert-danger fade in">
   <button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>'.$final_error_msg.'</div>';
    $request_status=2;
  }
  }
}
else if($flag==2)
{
$st_id=$_SESSION['current_staffid'];
$session_id=$_SESSION['current_session'];

$sql_search="SELECT A.staff_id, A.staff_name, A.staff_initial, A.staff_title, A.staff_gender, A.job_category, B.staff_image, B.created_dt, A.att_category FROM staff_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id WHERE A.del=1 AND A.id='$st_id' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1 AND B.staff_id='$st_id' AND B.id='$session_id' ";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
if(mysqli_num_rows($result_search)>0)
{
$row_search=mysqli_fetch_array($result_search);
$staff_id=$row_search[0];
$staff_name=$row_search[1];
$staff_initial=$row_search[2];
$staff_title=$row_search[3];
$staff_gender=$row_search[4];
$job_category=$row_search[5];
$staff_image=$row_search[6];
$created_dt=$row_search[7];
$att_category=$row_search[8];
if($staff_title)$staff_title.='. ';
$staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));
$current_date=date("Y-m-d");
$row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  B.name FROM staff_designation_tb AS A INNER JOIN  staff_desg_master AS B ON A.designation=B.id WHERE A.del=1 AND A.is_academic=1 AND A.staff_id='$st_id'  AND A.from_date<='$current_date' AND (A.to_date>='$current_date' OR  A.to_date='0000-00-00') AND B.del=1 ORDER BY A.id ASC"));
$job_designation=$row_cat[0];
if($job_designation=='')
{
$row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  edu_setup_tb WHERE category="Category"  AND id="'.$job_category.'" ORDER BY category_order ASC'));
$job_designation=$row_cat['category_name'];
}


$leave_day=$_POST['leave_day'];  //single or morethan one
$leave_opt=$_POST['leave_opt'];  // a/pe/la
$fdate=$_POST['from_date'];
$tdate=$_POST['to_date'];
$fsession=$_POST['from_session'];
$tsession=$_POST['to_session'];
$leave_types=$_POST['leave_types']; // Persional / OD
$leave_apply=$_POST['leave_apply']; // Auth / Others
$od_types=$_POST['od_types']; //  OD list



$leave_dt=$_POST['leave_dt']; // date list
$leave_session=$_POST['leave_session']; // session list
$session_time=$_POST['session_time']; // time list
$att_leave_type=$_POST['att_leave_type']; // leave type list
$session_time=$_POST['session_time']; // leave type list


$final_error_msg='';

if($leave_day=='' || $leave_opt=='' || $fdate=='' || $tdate=='' || $fsession=='' || $tsession=='')
{

    $final_error_msg='<div class="alert alert-block alert-danger fade in">
    <button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button> Please try later...  </div>';
}
else if($leave_apply=='' || ($leave_opt=='a' && $leave_types=='') || ($leave_opt=='a' && $leave_types=='OD' && $od_types==''))
{
  $final_error_msg='<div class="alert alert-block alert-danger fade in">
  <button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button> Please fill all fields...  </div>';
}
// Leave & Permission Lock: refused when any requested day is in a locked payroll period (or the lock status / period cannot be verified)
if($final_error_msg=='')
{
  require_once(dirname(__FILE__) . '/../leave_lock_lib.php');
  $plock=cis_plock_check($GLOBALS["__CIS_MYSQLI"],array((int)$st_id),array(array($fdate,($tdate!='' ? $tdate : $fdate))),false,true);   // locked or CLOSED payroll period
  if(!$plock['ok'])
  {
    $final_error_msg=cis_plock_alert($plock['message'],$plock['code']);
    cis_plock_log_blocked('post-leave request',$plock);
  }
}
// OFF: an OFF request is saved only when every posted day is OFF and within the OFF balance / per-request cap, and a day posted as OFF is
// refused unless the request itself is OFF (request type and day types are not trusted); otherwise nothing is written
if($final_error_msg=='')
{
  require_once(dirname(__FILE__) . '/../leave_off_lib.php');
  $off_err=cis_off_legacy_check($st_id, $fdate, ($leave_opt=='a') ? $leave_types : '', $leave_dt, $att_leave_type, $leave_session);
  if($off_err!=='')
  $final_error_msg='<div class="alert alert-block alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>'.htmlspecialchars($off_err, ENT_QUOTES, 'UTF-8').'</div>';
}
$receipt_print_details='';
if($final_error_msg=='')
{
$staff_id=addslashes($staff_id);
$staff_img=addslashes($staff_img);
$fdate=addslashes($fdate);
$tdate=addslashes($tdate);
$leave_day=addslashes($leave_day);
$leave_opt=addslashes($leave_opt);
$fsession=addslashes($fsession);
$tsession=addslashes($tsession);
$leave_types=addslashes($leave_types);
$leave_apply=addslashes($leave_apply);
$od_types=addslashes($od_types);




$leave_types='';
if($leave_opt=='a'){
$leave_types=$_POST['leave_types']; // Persional / OD
if($leave_types=='OD')
$leave_types.=' : '.$_POST['od_types']; //  OD list
}

include_once("assets/barcode/barcode.inc.php");
include_once("widget_config.php");
$pre_ref='SAD'.call_rnumber(4);
$post_ref=call_rnumber(4);

  $sql_rel1="INSERT INTO att_defaulter(request_id, staff_id, staff_img, leave_auth, leave_type, leave_stype, leave_for, from_date, to_date, f_session, t_session, req_reference, created_dt, created_ip, created_by) SELECT (request_id+1), '$st_id', '$staff_image', '$leave_apply', '$leave_opt','$leave_types', '$leave_day', '$fdate', '$tdate', '$fsession', '$tsession', CONCAT('$pre_ref', (id+1) ,'$post_ref'), '$a_user_dt', '$a_user_ip', '$a_username' FROM att_defaulter WHERE del=1  ORDER BY request_id+0 DESC LIMIT 0,1";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_rel1);
  if($result)
  {
    $row_request= mysqli_fetch_array( mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, request_id, req_reference FROM att_defaulter WHERE del=1 AND staff_id='".$st_id."' AND staff_img='".$staff_image."'  AND created_dt='".$a_user_dt."' AND created_ip='".$a_user_ip."' AND created_by='".$a_username."' "));
    $ref_id=$row_request[0];
    $receipt_id='DR'.$row_request[1];
    $receipt_ref=$row_request[2];

    $b_data=$receipt_ref;
    if($b_data){
    $bar= new BARCODE();
    if($bar==false)
    {
    die($bar->error());
    }
    $barnumber=$b_data;  // Data
    $encode='CODE128';
    $bar->setSymblogy($encode);
    $bar->setHeight(28);  // Height
    $bar->setScale(2);    // Scale
    $bar->setHexColor('#230000','#FFFFFF');  // Font Color && Bg Color
    $return = $bar->genBarCode($barnumber,'png',$b_data); //file_type, File Name
    $barcode_image="<img src='assets/barcode/img/$b_data.png' class='barcode' />";
    }

    $log_object=array('defaulter','Add','Successful',$receipt_id,$a_user_dt,$a_user_ip,$a_user_os,$st_id);
    insert_log($log_object);

    $total_leave_type=array();
    $allocated_period='';
    $in_dt=array($a_user_dt, $a_user_ip, $a_username,0);
    for($l=0;$l<sizeof($leave_dt);$l++)
    {



      $leave_dt[$l]=addslashes($leave_dt[$l]);
      $leave_session[$l]=addslashes($leave_session[$l]);
      $session_time[$l]=addslashes($session_time[$l]);
      $clday=$elday=$odday=$lopday=$offday=0;
      $leave_type=$att_leave_type[$l];
      $linc=1;
      $m_att=$e_att='';
      if($leave_session[$l]=='fullday')
      {
      $linc=1;
      $m_att=$e_att=$leave_type;
      }
      else if($leave_session[$l]=='forenoon'){
      $linc=0.5;
      $m_att=$leave_type;
      }
      else if($leave_session[$l]=='afternoon'){
      $linc=0.5;
      $e_att=$leave_type;
      }
      if($leave_type=='CL')
      $clday=$linc;
      else if($leave_type=='EL')
      $elday=$linc;
      else if($leave_type=='OD')
      $odday=$linc;
      else if($leave_type=='LOP')
      $lopday=$linc;
      else if($leave_type=='OFF')
      $offday=$linc;
      if($leave_opt=='a'){
      $total_leave_type[$leave_type]+=$linc;
      $total_leave_type["total"]+=$linc;
      }
      else {
        $total_leave_type[strtoupper($leave_opt)]+=1;
        $total_leave_type["total"]+=1;
      }


      $sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO att_defaulter_more(request_id, staff_id, req_date, r_session, a_matt, a_eatt, m_att, e_att, cl_days, el_days, od_days,  lop_days, off_days,  h_days,  a_info, created_dt, created_ip, created_by) VALUES ('$ref_id', '$st_id', '$leave_dt[$l]', '$leave_session[$l]', '$m_att', '$e_att', '$m_att', '$e_att', '$clday', '$elday', '$odday', '$lopday', '$offday', '0', '$session_time[$l]',  '$a_user_dt', '$a_user_ip', '$a_username')");
      $allocated_period_temp=getAllocatedperiod($ref_id, $st_id, $leave_dt[$l],$leave_session[$l],$in_dt);
      if($allocated_period_temp && sizeof($leave_dt)>1)
      $allocated_period.='<tr><td height="20" colspan="4" class="content3">'.date('d-m-Y',strtotime($leave_dt[$l])).'</td></tr>';
      $allocated_period.=$allocated_period_temp;
    }

    $final_allocated_period='<table class="table-bordered" border="0" cellpadding="3" cellspacing="0" width="100%">
    <thead>
    <tr>
    <th height="20" class="name_size" width="40%"><strong>Subject/Description</strong></th>
    <th class="name_size" width="20%"><strong>Time</strong></th>
    <th nowrap class="name_size" width="20%"><strong>Allocated to</strong></th>
    <th class="name_size" width="20%"><strong>Sign</strong></th>
    </tr>
    </thead>
    <tbody> '.$allocated_period.'
    <tr><td height="30">&nbsp;</td><td>&nbsp;</td><td></td><td></td></tr>
    <tr><td height="30">&nbsp;</td><td>&nbsp;</td><td></td><td></td></tr>';
    if($total_leave_type["total"]>2)
    $final_allocated_period.='
    <tr><td height="30">&nbsp;</td><td>&nbsp;</td><td></td><td></td></tr>
    <tr><td height="30">&nbsp;</td><td>&nbsp;</td><td></td><td></td></tr>
    <tr><td height="30">&nbsp;</td><td>&nbsp;</td><td></td><td></td></tr>';
    else if($total_leave_type["total"]>1)
    $final_allocated_period.='
    <tr><td height="30">&nbsp;</td><td>&nbsp;</td><td></td><td></td></tr>';
    $final_allocated_period.='</tbody></table>';

    $lappend='';
    if($leave_opt=='a'){
    if($total_leave_type["total"]>1)
    $total_leave_type["total"].=' working days';
    else
    $total_leave_type["total"].=' working day';
  }
  else {
  if($total_leave_type["total"]>1)
  $total_leave_type["total"].=' sessions';
  else
  $total_leave_type["total"].=' session';
  }
  if($total_leave_type["total"]>1)
  $lappend='s';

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
    if($total_leave_type['PE']>0)
    $leave_type_str.='Permission: '.$total_leave_type['PE'].', ';
    if($total_leave_type['LA']>0)
    $leave_type_str.='Late: '.$total_leave_type['LA'].', ';

    if($leave_day=='lessone')
    $leave_msg=" ".$alp_array[$leave_opt].$lappend." on ".date('d-m-Y l',strtotime($fdate)).($fsession==$tsession && $fsession?' '.$fsession:'').", ".$total_leave_type["total"]." only.";
    else
    {
      $fsn=$tsn='';
      if($fsession=='AN') $fsn=' (AN)';
      if($tsession=='FN') $asn=' (FN)';
      $leave_msg=" ".$alp_array[$leave_opt].$lappend." from ".date('d-m-Y l',strtotime($fdate)).$fsn." to ".date('d-m-Y l',strtotime($tdate)).$asn.", ".$total_leave_type["total"].".";
    }
        $final_attendance_status='<div id="container" style="min-height:400px; height:auto;">
          <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%">
        	<tbody><tr> <td  valign="top"><div id="top">
        	  <table border="0" cellpadding="0" cellspacing="0" width="100%">
          <tbody><tr><td height="92" valign="middle" align="center"><p class="company">RIT </p>
<p class="company1">RIT & Hospital</p>
            <p class="address"> (A Unit of ACMEC Trust)</p>
            <p class="address1"> Kuthambakkam,Chennai, Tamil Nadu - 603319.</p></td>
        	  </tr></tbody></table>
        	  </div></td>
        	</tr>
        	<tr><td height="40"align="center" valign="middle" ><p class="receipt">Defaulter Request</p>
 <p class="name" style="padding:5px;"><strong>'.$receipt_id.'</strong></p></td></tr>
          <tr><td  align="left" valign="middle" ><p class="content3" style="padding:5px;">Generated on '.date('d-m-Y h:i a',strtotime($a_user_dt)).'</p></td></tr>
          <tr> <td  > <p class="name" style="padding:5px;"><strong>'.stripslashes($staff_name).'</strong><br>'.$staff_id.' | '.stripslashes($job_designation).' </p>
          <p class="name" style="padding:5px;">'.$leave_msg.'       </p>   </td>
        	</tr>
        	<tr><td height="30" align="left" valign="top"> <p class="fees_table name">Defaulter Type: '.$leave_apply.'</p></td></tr>
        	<tr><td height="30" align="left" valign="top"> <p class="fees_table name"> '.substr($leave_type_str,0,-2).'</p></td></tr>
        	<tr><td height="80" align="left" valign="top"> <p class="fees_table name">Reason:</p></td></tr>
          <tr><td height="20" align="left" valign="top"> <p class="fees_table name">Task Manage</p></td></tr>
          <tr> <td >'.$final_allocated_period.'<table border="0" cellpadding="0" cellspacing="0" width="100%" height="65">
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
            <td align="center"  width="50%" valign="bottom"><p class="content">'.(substr($staff_id,0,1)==3?'Admin Manager':'HOD').' Sign</p></td>
          </tr>
          </tbody></table>
          <table border="0" cellpadding="0" cellspacing="0" width="100%" height="100" class="fees_table">
          <tbody>
          <tr>
          <td align="left"  width="50%"  valign="bottom"><p class="content">Principal Sign</p></td>
            <td align="center"  width="50%" valign="bottom"><p class="content">Att. Sign</p></td>
          </tr>
          </tbody></table>

 </td>
        	</tr>

            <tr><td height="30" align="left" >'.$barcode_image.' </td> 	</tr>
        	<tr><td height="30" align="left" valign="bottom" style="bottom-border:dotted 1px #f4f4f4;">
<p class="fees_table name-small"> Knowledge coming from experience is more important than knowledge coming from education alone. - Amma</p> </td></tr>
<tr><td height="40" align="left" valign="bottom" style="bottom-border:dotted 1px #f4f4f4;"> - </td></tr>
          </tbody></table>
        </div>';
        $request_status=1;

  }
}
else {
  $final_attendance_status=$final_error_msg;
  $request_status=2;
}

 }


 }
 else if($flag==3)
 {
 $st_id=$_SESSION['current_staffid'];
 $session_id=$_SESSION['current_session'];

 $sql_search="SELECT A.staff_id, A.staff_name, A.staff_initial, A.staff_title, A.staff_gender, A.job_category, B.staff_image, B.created_dt, A.att_category FROM staff_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id WHERE A.del=1 AND A.id='$st_id' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1 AND B.staff_id='$st_id' AND B.id='$session_id' ";
 $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
 if(mysqli_num_rows($result_search)>0)
 {
 $row_search=mysqli_fetch_array($result_search);
 $staff_id=$row_search[0];
 $staff_name=$row_search[1];
 $staff_initial=$row_search[2];
 $staff_title=$row_search[3];
 $staff_gender=$row_search[4];
 $job_category=$row_search[5];
 $staff_image=$row_search[6];
 $created_dt=$row_search[7];
 $att_category=$row_search[8];
 if($staff_title)$staff_title.='. ';
 $staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));
 $current_date=date("Y-m-d");
 $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  B.name FROM staff_designation_tb AS A INNER JOIN  staff_desg_master AS B ON A.designation=B.id WHERE A.del=1 AND A.is_academic=1 AND A.staff_id='$st_id'  AND A.from_date<='$current_date' AND (A.to_date>='$current_date' OR  A.to_date='0000-00-00') AND B.del=1 ORDER BY A.id ASC"));
 $job_designation=$row_cat[0];
 if($job_designation=='')
 {
 $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  edu_setup_tb WHERE category="Category"  AND id="'.$job_category.'" ORDER BY category_order ASC'));
 $job_designation=$row_cat['category_name'];
 }


 $req_id=$_POST['id'];


 $final_error_msg='';
 if($req_id=='')
 {

     $final_error_msg='<div class="alert alert-block alert-danger fade in">
     <button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button> Please try later...  </div>';
 }
 $receipt_print_details='';
 if($final_error_msg=='')
 {


$row_request= mysqli_fetch_array( mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM att_defaulter WHERE del=1 AND staff_id='".$st_id."' AND id='".$req_id."'"));
$ref_id=$row_request['id'];
$receipt_id='DR'.$row_request['request_id'];
$leave_apply=$row_request['leave_auth'];
$leave_opt=$row_request['leave_type'];
$leave_day=$row_request['leave_for'];
$fdate=$row_request['from_date'];
$tdate=$row_request['to_date'];
$fsession=$row_request['f_session'];
$tsession=$row_request['t_session'];
$leave_types=$row_request['leave_stype'];
$receipt_ref=$row_request['req_reference'];

$allocated_period='';

   if($ref_id)
   {
     include_once("assets/barcode/barcode.inc.php");
     $b_data=$receipt_ref;
     if($b_data){
     $bar= new BARCODE();
     if($bar==false)
     {
     die($bar->error());
     }
     $barnumber=$b_data;  // Data
     $encode='CODE128';
     $bar->setSymblogy($encode);
     $bar->setHeight(28);  // Height
     $bar->setScale(2);    // Scale
     $bar->setHexColor('#230000','#FFFFFF');  // Font Color && Bg Color
     $return = $bar->genBarCode($barnumber,'png',$b_data); //file_type, File Name
     $barcode_image="<img src='assets/barcode/img/$b_data.png' class='barcode' />";
     }

     $log_object=array('defaulter','Print','Successful',$receipt_id,$a_user_dt,$a_user_ip,$a_user_os,$st_id);
     insert_log($log_object);

     $in_dt=array($a_user_dt, $a_user_ip, $a_username,1);
     $sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE  att_leave_task SET
     del="0",
     updated_by= "'.$a_username.'",
     updated_ip= "'.$a_user_ip.'",
     updated_dt = "'.$a_user_dt.'"
     where del=1 AND req_type="defaulter" AND req_id ="'.$ref_id.'" AND from_admin=0');

     $sql_query= mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM att_defaulter_more WHERE del=1 AND staff_id='".$st_id."' AND request_id='".$ref_id."' ORDER BY  req_date ASC");
     $tot_row=mysqli_num_rows($sql_query);
     while(($row_days=mysqli_fetch_array($sql_query))!=false)
     {
       $leave_dt=$row_days['req_date'];
       $leave_session=$row_days['r_session'];
       $a_matt=$row_days['a_matt'];
       $a_eatt=$row_days['a_eatt'];

       $a_cl_days=$row_days['cl_days'];
       $a_el_days=$row_days['el_days'];
       $a_od_days=$row_days['od_days'];
       $a_lop_days=$row_days['lop_days'];
       $a_off_days=$row_days['off_days'];

       if($leave_opt=='a'){
       if($a_matt){
       $total_leave_type[$a_matt]+=0.5;
       $total_leave_type["total"]+=0.5;
       }
       if($a_eatt){
       $total_leave_type[$a_eatt]+=0.5;
       $total_leave_type["total"]+=0.5;
       }
       }
       else {
         $total_leave_type[strtoupper($leave_opt)]+=1;
         $total_leave_type["total"]+=1;
       }


       $allocated_period_temp=getAllocatedperiod($ref_id, $st_id, $leave_dt,$leave_session,$in_dt);
       if($allocated_period_temp && $tot_row>1)
       $allocated_period.='<tr><td height="20" colspan="4" class="content3">'.date('d-m-Y',strtotime($leave_dt)).'</td></tr>';
       $allocated_period.=$allocated_period_temp;


     }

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


     $lappend='';
     if($leave_opt=='a'){
     if($total_leave_type["total"]>1)
     $total_leave_type["total"].=' working days';
     else
     $total_leave_type["total"].=' working day';
   }
   else {
   if($total_leave_type["total"]>1)
   $total_leave_type["total"].=' sessions';
   else
   $total_leave_type["total"].=' session';
   }
   if($total_leave_type["total"]>1)
   $lappend='s';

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
     if($total_leave_type['PE']>0)
     $leave_type_str.='Permission: '.$total_leave_type['PE'].', ';
     if($total_leave_type['LA']>0)
     $leave_type_str.='Late: '.$total_leave_type['LA'].', ';

     if($leave_day=='lessone')
     $leave_msg=" ".$alp_array[$leave_opt].$lappend." on ".date('d-m-Y l',strtotime($fdate)).($fsession==$tsession && $fsession?' '.$fsession:'').", ".$total_leave_type["total"]." only.";
     else
     {
       $fsn=$tsn='';
       if($fsession=='AN') $fsn=' (AN)';
       if($tsession=='FN') $asn=' (FN)';
       $leave_msg=" ".$alp_array[$leave_opt].$lappend." from ".date('d-m-Y l',strtotime($fdate)).$fsn." to ".date('d-m-Y l',strtotime($tdate)).$asn.", ".$total_leave_type["total"].".";
     }
         $final_attendance_status='<div id="container" style="min-height:400px; height:auto;">
           <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%">
         	<tbody><tr> <td  valign="top"><div id="top">
         	  <table border="0" cellpadding="0" cellspacing="0" width="100%">
           <tbody><tr><td height="92" valign="middle" align="center"><p class="company">RIT </p>
 <p class="company1">RIT & Hospital</p>
             <p class="address"> (A Unit of ACMEC Trust)</p>
             <p class="address1"> Kuthambakkam,Chennai, Tamil Nadu - 603319.</p></td>
         	  </tr></tbody></table>
         	  </div></td>
         	</tr>
         	<tr><td height="40"align="center" valign="middle" ><p class="receipt">Defaulter Request</p>
  <p class="name" style="padding:5px;"><strong>'.$receipt_id.'</strong></p></td></tr>
           <tr><td  align="left" valign="middle" ><p class="content3" style="padding:5px;">Generated on '.date('d-m-Y h:i a',strtotime($a_user_dt)).'</p></td></tr>
           <tr> <td  > <p class="name" style="padding:5px;"><strong>'.stripslashes($staff_name).'</strong><br>'.$staff_id.' | '.stripslashes($job_designation).' </p>
           <p class="name" style="padding:5px;">'.$leave_msg.'       </p>   </td>
         	</tr>
        	<tr><td height="30" align="left" valign="top"> <p class="fees_table name">Defaulter Type: '.$leave_apply.'</p></td></tr>

         	<tr><td height="30" align="left" valign="top"> <p class="fees_table name">  '.substr($leave_type_str,0,-2).'</p></td></tr>
         	<tr><td height="80" align="left" valign="top"> <p class="fees_table name">Reason:</p></td></tr>

          <tr><td height="20" align="left" valign="top"> <p class="fees_table name">Task Manage</p></td></tr>
        	<tr> <td >
          '.$allocated_period_final.'<table border="0" cellpadding="0" cellspacing="0" width="100%" height="60">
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
              <td align="center"  width="50%" valign="bottom"><p class="content">'.(substr($staff_id,0,1)==3?'Admin Manager':'HOD').' Sign</p></td>
            </tr>
            </tbody></table>
            <table border="0" cellpadding="0" cellspacing="0" width="100%" height="100" class="fees_table">
           <tbody>
           <tr>
            <td align="left"  width="50%"  valign="bottom"><p class="content">Principal Sign</p></td>
             <td align="center"  width="50%" valign="bottom"><p class="content">Att. Sign</p></td>
           </tr>
           </tbody></table>

  </td>
         	</tr>

            <tr><td height="30" align="left" >'.$barcode_image.' </td> 	</tr>
         	<tr><td height="30" align="left" valign="bottom" style="bottom-border:dotted 1px #f4f4f4;">
 <p class="fees_table name-small"> Knowledge coming from experience is more important than knowledge coming from education alone. - Amma</p> </td></tr>
 <tr><td height="40" align="left" valign="bottom" style="bottom-border:dotted 1px #f4f4f4;"> - </td></tr>
           </tbody></table>
         </div>';
         $request_status=1;

   }
 }
 else {
   $final_attendance_status=$final_error_msg;
   $request_status=2;
 }

  }


  }

 }
 echo $request_status.'^^^^^'.$final_attendance_status.'^^^^^'.$receipt_print_details;


 function getAllocatedperiod($request_id, $st_id, $leave_date,$leave_session,$in_dt)
 {
   $day_text=strtolower(date('l',strtotime($leave_date)));
   $staff_search_string=' AND (A.staff_id="'.$st_id.'" OR A.staff_id LIKE "'.$st_id.',%" OR A.staff_id LIKE "%,'.$st_id.'" OR A.staff_id LIKE "%,'.$st_id.',%")';

   $staff_search_string.=' AND (D.p_days="'.$day_text.'" OR D.p_days LIKE "'.$day_text.',%" OR D.p_days LIKE "%,'.$day_text.'" OR D.p_days LIKE "%,'.$day_text.',%")';
   if($leave_session!='fullday')
   $staff_search_string.=' AND D.session="'.$leave_session.'" ';

   $subject_subcat_array=array();
   $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  subject_master WHERE del=1 AND category='Timetable' ORDER BY category_order ASC");
   while(($row_dept=mysqli_fetch_array($result_dept))!=false)
   {
   $r_department_name=$row_dept['category_name'];
   $r_id=$row_dept['id'];
   $r_department_name=stripslashes($r_department_name);
   $subject_subcat_array[$r_id]=' ('.substr($r_department_name,0,2).')';
   }

$f_details='';
   $sql_subject=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.subject_id), A.course_id, A.academic_year, A.current_year, A.academic_type, A.t_day, A.period, B.subject_id, B.subject_category, B.subject_name, C.course_name, C.degree_short_name, C.department_short_name, D.from_time, D.to_time FROM timetable_tb AS A INNER JOIN  basic_subject_tt_tb AS B ON A.subject_id=B.id INNER JOIN basic_setup_course_tb AS C ON A.course_id=C.id  INNER JOIN period_set_up AS D ON A.current_year=D.academic_year AND A.academic_type=D.academic_type AND A.period=D.period_no AND C.course_name=D.course_name WHERE A.del=1 AND B.del=1 AND C.del=1 AND D.del=1 AND A.from_date!='0000-00-00' AND A.from_date<='$leave_date' AND  (A.to_date>='$leave_date' OR A.to_date='0000-00-00') AND A.t_day='$day_text' $staff_search_string ORDER BY A.period+0 ASC");
   while(($row_subject=mysqli_fetch_array($sql_subject))!=false)
   {
     $course_id=$row_subject[1];
     $current_year=$row_subject[3];
     $period_id=$row_subject[6];
     $subject_id=$row_subject[7];
     $subject_category=$row_subject[8];
     $subject_name=$row_subject[9];
     $course_name=$row_subject[10];
     $degree_name=$row_subject[11];
     $department_name=$row_subject[12];
     $subject_ftime=$row_subject[13];
     $subject_ttime=$row_subject[14];
     $subject_name=stripslashes($subject_name);
     $f_task_id='';
     if($in_dt[3]==1)
     {
          $row_task=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM  att_leave_task WHERE del=0 AND req_type='defaulter' AND req_id='$request_id'"));
          $f_task_id=$row_task[0];
     }
     if($f_task_id) {
          mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE  att_leave_task SET
          req_date= "'.$leave_date.'",
          staff_id= "'.$st_id.'",
          class_name= "'.$course_id.'",
          current_year= "'.$current_year.'",
          subject_id= "'.$subject_id.'",
          period= "'.$period_id.'",
          from_time= "'.$subject_ftime.'",
          to_time= "'.$subject_ttime.'",
          del=1,
          updated_by= "'.$in_dt[2].'",
          updated_ip= "'.$in_dt[1].'",
          updated_dt = "'.$in_dt[0].'"
          where id ="'.$f_task_id.'"');
     }
     else
     {
     mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO att_leave_task( req_type, req_id, req_date, staff_id, class_name, current_year, subject_id, period, from_time, to_time, created_dt, created_ip, created_by) VALUES ('defaulter', '$request_id', '$leave_date', '$st_id', '$course_id', '$current_year', '$subject_id', '$period_id', '$subject_ftime', '$subject_ttime', '".$in_dt[0]."', '".$in_dt[1]."', '".$in_dt[2]."' )");
     }

     if(trim($department_name))
     $department_name=' - '.$department_name;
     $acyear=convertNYear($current_year, $course_name);

     if($subject_ftime!='00:00:00' && $subject_ftime)
     {
       $subject_ftime=date('Y-m-d').' '.$subject_ftime;
       $subject_ftime=date('h:i a',strtotime($subject_ftime));
     }
     else {
       $subject_ftime='';
     }

     if($subject_ttime!='00:00:00' && $subject_ttime)
     {
       $subject_ttime=date('Y-m-d').' '.$subject_ttime;
       $subject_ttime=date('h:i a',strtotime($subject_ttime));
       if($subject_ftime)
       $subject_ttime='-<br>'.$subject_ttime;
     }
     else {
       $subject_ttime='';
     }

     $f_details.='<tr>
     <td height="25" class="name_size">'.$subject_name.$subject_subcat_array[$subject_category].'<br>
     <small>'.$acyear.' '.$degree_name.$department_name.'</small></td>
     <td class="name_size" nowrap>'.$subject_ftime.$subject_ttime.'</td><td></td><td></td></tr>';
   }
   return $f_details;
 }
 function convertNYear($year, $ctype='1')
 {
 if(strtolower($ctype)=="u.g")
 $year_label_array=array('','I','II','III','IV','Int.','VI','VII','VIII','IX','X');
 else if(strtolower($ctype)=="p.g")
 $year_label_array=array('','I','II','III','IV','V','VI','VII','VIII','IX','X');
 else
 $year_label_array=array('','I','II','III','IV','V','VI','VII','VIII','IX','X');

 return $year_label_array[$year];
 }
?>
