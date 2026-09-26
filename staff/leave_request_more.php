<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
include_once('../staff_attendance.php');  
 $request_status=0;
 $final_attendance_status='<div class="alert alert-danger alert-dismissible fade show" role="alert">
<i class="uil uil-exclamation-octagon me-2"></i><strong>Wrong!!</strong>
Invalid Staff ID... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
 if($_SERVER['REQUEST_METHOD']=='POST')
 {
 $flag=$_REQUEST['flag']; 
if($flag==1)
{
  $a_username=$_SESSION['stclgusername_login']; 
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

  $leave=$_POST['leave'];
  $fdate=$_POST['fdate'];
  $tdate=$_POST['tdate'];
  $lsession=$_POST['lsession'];
  $leave_type=$_POST['leave_type'];
  $leave=addslashes($leave);
  $lsession=addslashes($lsession);
  $leave_type=addslashes($leave_type);
  $final_error_msg='';
  if(($fdate=='') || ($leave=='lessone' && $lsession=='') || ($leave=='moreone' && $tdate==''))
  $final_error_msg='Invalid Input...';
  else if($leave=='lessone' &&  $fdate )
  $tdate=$fdate;
  else if($leave=='moreone' && strtotime($tdate)<strtotime($fdate))
  $final_error_msg='Invalid Input...';

    $staff_id=addslashes($staff_id);
    // $staff_img=addslashes($staff_img);
    // $leave=addslashes($leave);
    // $lsession=addslashes($lsession);
    $staff_img=addslashes($staff_img ?? '');
$leave=addslashes($leave ?? '');
$lsession=addslashes($lsession ?? '');
    $fdate=date('Y-m-d',strtotime($fdate));
    $tdate=date('Y-m-d',strtotime($tdate));
    if($lsession=='')
    $lsession='fullday';
    if($final_error_msg=='')
    {
    if($leave=='lessone')
    {
      $sql_lcheck=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT req_date, r_session FROM att_leave_request_more WHERE del=1 AND req_date='$fdate' AND staff_id='$st_id' AND status<=1");
      while(($row_lcheck=mysqli_fetch_array($sql_lcheck)))
      {
      $req_session=$row_lcheck[1];
      if(($lsession!='' && $req_session=='') || ($lsession!='fullday' && $req_session!='fullday' && $req_session!=$lsession))
      $final_error_msg='';
      else
      $final_error_msg='Leave request exist on '.$fdate;
      if($final_error_msg!='')
      break;
    }
    }
    else {
      $sql_lcheck=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT req_date, r_session FROM att_leave_request_more WHERE del=1 AND req_date>='$fdate' AND req_date<='$tdate' AND staff_id='$st_id' AND status<=1");
      while(($row_lcheck=mysqli_fetch_array($sql_lcheck)))
      $req_session.=date('d-m', strtotime($row_lcheck[0])).', ';

      if($req_session)
      $final_error_msg='Leave request exist on '.substr($req_session,0,-2).'.';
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
    
    
    $cl_apply_days=$leave_con['cl_apply_days']+0;
    $el_apply_days=$leave_con['el_apply_days']+0;
    $od_apply_days=$leave_con['od_apply_days']+0;


    ///////////////////Get Remaining CL ML OD/////////////////////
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

       ///////////////////Get Remaining CL ML OD END/////////////////////


    $attendance_details=" <div class='col-xxl-8 col-xl-3'>
   <div class='card '>
   <div class='card-body' >
           <div class='table-responsive'>

    <table class='table table-bordered' >
    <thead>
    <tr class='table-secondary'><th height='30' width='70%'>Date</th><th width='30%'>Leave Type</th><th width='30%'>Lecture Class</th></tr>
    </thead>
    <tbody>";

    ///////////////////Get Working or Holiday/////////////////////
    $att_from_date=strtotime($fdate);
    $att_to_date=strtotime($tdate);
    $att_current_date=date('Y-m-d',$att_from_date);
    $prevatt_date=date('Y-m-d',strtotime($att_current_date.' -1 day'));
     
    $c_datediff   =  floor(($att_from_date - strtotime(date('Y-m-d')) ) / 86400)+0;
   
   
    
    $att_day_array=array();
    $attendance_status=array();
    $has_holiday=0;
    $attendance_status[$prevatt_date]=getAttendanceTime($st_id,$staff_id,$prevatt_date,$late_permission);
    for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
    {
      $att_current_date=date('Y-m-d',$m);
      $att_day_array[]=$att_current_date;
      $attendance_status[$att_current_date]=getAttendanceTime($st_id,$staff_id,$att_current_date,$late_permission);
      if(strtolower($attendance_status[$att_current_date][4])!='w')
      $has_holiday=0;
    }
    $att_current_date=date('Y-m-d',$m);
    $attendance_status[$att_current_date]=getAttendanceTime($st_id,$staff_id,$att_current_date,$late_permission);
    ///////////////////Get Working or Holiday END/////////////////////


    ///////////////////Calculate ML Days/////////////////////
    $el_allowed_date=array();
    $el_allow_flag=0;
    if($leave_type=='Personal'){
     if(sizeof($att_day_array)>=$late_permission['min_el']  && ($available_el>=$late_permission['min_el'] || $available_el==='Unlimited')){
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
  /*  if($leave_type!='OD'){
    if(sizeof($att_day_array)>=$late_permission['min_el']  && ($available_el>=$late_permission['min_el'] || $available_el==='Unlimited')){
    for($d=0;$d<sizeof($att_day_array);$d++)
    {
      $el_allow=1;
      $att_dt=$att_day_array[$d];
      $prev_date=date('Y-m-d',strtotime($att_dt.' -1 day'));
      $cur_date=$att_dt;
      $prev_att_status=strtolower($attendance_status[$prev_date][4]);
      $curr_att_status=strtolower($attendance_status[$cur_date][4]);
      $el_allow_days=array();
      $el_allow_days[]=$cur_date;
      if($prev_att_status!='w' || $curr_att_status!='w')
      $el_allow=0;
      if($el_allow==1)
      for($eld=1;$eld<=($late_permission['min_el']);$eld++)
      {
        $next_date=date('Y-m-d',strtotime($att_dt.' +'.$eld.' day'));
        $next_att_status=strtolower($attendance_status[$next_date][4]);
        if($eld<$late_permission['min_el'])
        $el_allow_days[]=$next_date;
        if($next_att_status!='w')
        {
          $el_allow=0;
          break;
        }
      }
      if($el_allow==1)
      {
        foreach($el_allow_days as $eldate)
        $el_allowed_date[]=$eldate;
      }
    }
    }
  } */

    ///////////////////Calculate Leave Types/////////////////////
    $counter=0;
    $leave_lmt=1;
    if($lsession!='fullday')
    $leave_lmt=0.5;
    $taken_leave=array('LOP'=>0, 'OD' => 0, 'CL' => 0, 'EL' => 0, 'OFF' => 0);
    $alp_array=array( 'CL' =>'CL', 'OD' => 'OD', 'EL' =>'EL', 'LOP' =>'LOP', 'OFF' =>'OFF');
    $leave_type_color=array( 'CL' =>'warning', 'OD' => 'info', 'EL' =>'success', 'LOP' =>'danger', 'OFF' =>'light');
    foreach($att_day_array as $att_dt)
    {
      $cur_date=$att_dt;
      $allow_leave=0;
      $cur_att_status=strtolower($attendance_status[$cur_date][4]);
      if($inc_leave_req_holiday==1 || $cur_att_status=='w'){
      $prev_date=date('Y-m-d',strtotime($att_dt.' -1 day'));
      $next_date=date('Y-m-d',strtotime($att_dt.' +1 day'));
      $prev_att_status=strtolower($attendance_status[$prev_date][4]);
      $next_att_status=strtolower($attendance_status[$next_date][4]);
      $leave_fill='LOP';
      $oflag='';
      if($leave_type=='OD'){
        if(($available_od>=$leave_lmt || $available_od==='Unlimited') && ($inc_od_holiday==1 ||  $cur_att_status=='w') && ($c_datediff>=$od_apply_days) )
        {
          $leave_fill="OD";
          if($available_od!='Unlimited')
          $available_od-=$leave_lmt;
        } 
        $allow_leave=1;
        
      }
      else if($leave_type=='OFF'){
        if(($available_off>=$leave_lmt || $available_off==='Unlimited') && strtolower(date('l',strtotime($att_dt)))!='monday' && ($inc_off_holiday==1 ||  $cur_att_status=='w') && $taken_leave['OFF']<$available_allow_off)
        {
          $leave_fill="OFF";
          if($available_off!='Unlimited')
          $available_off-=$leave_lmt;
        }
        $allow_leave=1;
      }
      else{
        if(($available_el>=$leave_lmt || $available_el==='Unlimited') && $taken_leave['EL']<$late_permission['max_el'] &&
        $el_allow_flag==1 && $taken_leave['CL']==0 &&
        ($inc_el_holiday==1 ||  $cur_att_status=='w') && $c_datediff>=$el_apply_days ){
          $leave_fill="EL";
          if($available_el!='Unlimited')
          $available_el-=$leave_lmt;
            $allow_leave=1;
       }
       else if(($available_cl1>=$leave_lmt || $available_cl1==='Unlimited') && strtolower(date('l',strtotime($att_dt)))!='monday' && $taken_leave['EL']==0 && ($inc_cl_holiday==1 ||  $cur_att_status=='w')  && $taken_leave['CL']<$available_allow_leave && $c_datediff>=$cl_apply_days )
        {
          //CL CHECK PREVIOUS NEXT Day Working else if($prev_att_status=='w' && $cur_att_status=='w' && ($next_att_status=='w' || ( strtolower(date('l',strtotime($att_dt)))=='saturday'  && $prev_att_status=='w')) && ($available_cl1>=$leave_lmt || $available_cl1==='Unlimited') && $taken_leave['EL']==0 )

          $leave_fill="CL";
          if($available_cl1!='Unlimited')
          $available_cl1-=$leave_lmt;
            $allow_leave=1;
        }
        else if( $cur_att_status=='w' || $inc_leave_req_holiday==1)
            $allow_leave=1;

/*else if($prev_att_status=='w' && $next_att_status=='w' && ($available_cl1>=$leave_lmt || $available_cl1==='Unlimited') && $taken_leave['EL']==0 )*/
      }
//echo "^^^^" .$request_id."^^^".$st_id. "^^^" .$cur_date;
   $allocated_period_temp=getAllocatedperiod($request_id, $st_id, $cur_date,$leave_session[$l],$in_dt);
  if($allocated_period_temp && sizeof($leave_dt)>1)
      $allocated_period.='<p>'.date('d-m-Y',strtotime($leave_dt[$l])).'</p>';
      $allocated_period.=$allocated_period_temp;
      }
      if($allow_leave==1){
      $taken_leave[$leave_fill]+=$leave_lmt;
      $attendance_details.="<tr class='table-$leave_type_color[$leave_fill]'>
      <td height='30' nowrap>".date('d-m-Y l',strtotime($cur_date))."
      <input type='hidden' name='leave_dt[]' id='leave_dt[]' value='$cur_date' />
      <input type='hidden' name='leave_session[]' id='leave_session[]' value='$lsession' />
      <input type='hidden' name='att_leave_type[]' id='att_leave_type[]' value='$leave_fill' />
      </td>
      <td>".($alp_array[$leave_fill]?$alp_array[$leave_fill]:$leave_fill)."</td>
      
      <td>$allocated_period</td>
      </tr>";
      $counter++;
      }

    }

    ///////////////////Calculate Leave Types END/////////////////////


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



if($counter>0){
 $final_attendance_status='<div class="col-sm-12 row">'.$attendance_details.'</div>';
    $request_status=1;
}
  else {
    $final_attendance_status='<div class="alert alert-danger alert-dismissible fade show" role="alert">
   <i class="uil uil-exclamation-octagon me-2"></i> <strong>Wrong!!</strong>Please Try Again <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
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
$sql_search="SELECT id, staff_id, staff_name, staff_initial, staff_title,  staff_gender, job_category, att_category FROM staff_profile_tb WHERE del=1 AND  staff_id='$a_username' AND (releaving_date>DATE(NOW()) OR releaving_date='0000-00-00') ";  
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
 
if($staff_title)$staff_title.='. ';
$staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));
$current_date=date("Y-m-d");
$row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  B.name FROM staff_designation_tb AS A INNER JOIN  staff_desg_master AS B ON A.designation=B.id WHERE A.del=1 AND A.is_academic=1 AND A.staff_id='$st_id'  AND A.from_date<='$current_date' AND (A.to_date>='$current_date' OR  A.to_date='0000-00-00') AND B.del=1 ORDER BY A.id ASC"));
$job_designation=$row_cat[0];
if($job_designation=='')
{
$row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  edu_setup_tb WHERE category="Category"  AND id="'.$job_category.'" ORDER BY category_order ASC'));                                                                   $job_designation=$row_cat['category_name'];
}

$leave=$_POST['f_leave'];
$fdate=$_POST['f_fdate'];
$tdate=$_POST['f_tdate'];
$lsession=$_POST['f_lsession'];

$leave_dt=$_POST['leave_dt'];
$leave_session=$_POST['leave_session'];
$att_leave_type=$_POST['att_leave_type'];
$leave_types=$_POST['leave_types'];
if($leave_types=='OD')
$leave_types.=' : '.$_POST['od_types'];

$leave=addslashes($leave);
$lsession=addslashes($lsession);
$leave_types=addslashes($leave_types);
$final_error_msg='';
if(($fdate=='') || ($leave=='lessone' && $lsession=='') || ($leave=='moreone' && $tdate==''))
{
$final_error_msg='<div class="alert alert-danger alert-dismissible fade show" role="alert">
<i class="uil uil-exclamation-octagon me-2"></i>
Please fill all fields...  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
}
else if($leave=='lessone' &&  $fdate )
{
$tdate=$fdate;
}
else if($leave=='moreone' && strtotime($tdate)<strtotime($fdate))
{
$final_error_msg='<div class="alert alert-danger alert-dismissible fade show" role="alert">
<i class="uil uil-exclamation-octagon me-2"></i>Invalid date selection...  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
}
else if(sizeof($leave_dt)==0)
{
$final_error_msg='<div class="alert alert-danger alert-dismissible fade show" role="alert">
<i class="uil uil-exclamation-octagon me-2"></i>Invalid date selection...  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
}


$fdate=date('Y-m-d',strtotime($fdate));
$tdate=date('Y-m-d',strtotime($tdate));
if($final_error_msg=='')
{
if($leave=='lessone')
{
  $sql_lcheck=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT req_date, r_session FROM att_leave_request_more WHERE del=1 AND req_date='$fdate' AND staff_id='$st_id' AND status<=1");
  while(($row_lcheck=mysqli_fetch_array($sql_lcheck)))
  {
  $req_session=$row_lcheck[1];
  if(($lsession!='' && $req_session=='') || ($lsession!='fullday' && $req_session!=$lsession))
  $final_error_msg='';
  else
  $final_error_msg='<div class="alert alert-danger alert-dismissible fade show" role="alert">
 <i class="uil uil-exclamation-octagon me-2"></i> Leave request exist...  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
  if($final_error_msg!='')
  break;
 }
}
else {

if(mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT req_date, r_session FROM att_leave_request_more WHERE del=1 AND req_date>='$fdate' AND req_date<='$tdate' AND staff_id='$st_id' AND status<=1"))>0)
$final_error_msg='<div class="alert alert-danger alert-dismissible fade show" role="alert"> <i class="uil uil-exclamation-octagon me-2"></i>
Leave request exist...  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
}
}



if($final_error_msg=='')
{
 $staff_id=addslashes($staff_id ?? '');
$staff_img=addslashes($staff_img ?? '');
$leave=addslashes($leave ?? '');
$lsession=addslashes($lsession ?? '');

  //include_once("assets/barcode/barcode.inc.php"); 
//  $pre_ref='SAL'.call_rnumber(4);
 // $post_ref=call_rnumber(4);

  $sql_rel1="INSERT INTO att_leave_request(request_id, staff_id, staff_img, leave_for, from_date, to_date, leave_type, req_reference, created_dt, created_ip, created_by) SELECT (request_id+1), '$st_id', '$staff_image', '$leave', '$fdate', '$tdate', '$leave_types', CONCAT('$pre_ref', (id+1) ,'$post_ref'), '$a_user_dt', '$a_user_ip', '$a_username' FROM att_leave_request WHERE del=1  ORDER BY request_id+0 DESC LIMIT 0,1";

  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_rel1);
  if($result)
  {
    $row_request= mysqli_fetch_array( mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, request_id, req_reference FROM att_leave_request WHERE del=1 AND staff_id='".$st_id."' AND staff_img='".$staff_image."'  AND created_dt='".$a_user_dt."' AND created_ip='".$a_user_ip."' AND created_by='".$a_username."' "));
    $ref_id=$row_request[0];
    $receipt_id='LR'.$row_request[1];
    $receipt_ref=$row_request[2];
    $total_leave_type=array();
    $allocated_period='';

    $b_data=$receipt_ref;
    /*if($b_data){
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
    }*/



    $log_object=array('leave_request','Add','Successful',$receipt_id,$a_user_dt,$a_user_ip,$a_user_os,$st_id);
    insert_log($log_object);
    $in_dt=array($a_user_dt, $a_user_ip, $a_username);

    for($l=0;$l<sizeof($leave_dt);$l++)
    {
      $leave_dt[$l]=addslashes($leave_dt[$l]);
      $leave_session[$l]=addslashes($leave_session[$l]);
      $clday=$elday=$odday=$lopday=0;
      $leave_type=$att_leave_type[$l];
      $linc=1;
      if($leave_session[$l]!='fullday')
      $linc=0.5;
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
      $total_leave_type[$leave_type]+=$linc;
      $total_leave_type["total"]+=$linc;
      $sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO att_leave_request_more(request_id, staff_id, req_date, r_session, r_att, m_att, cl_days, el_days, od_days,  lop_days,  off_days, created_dt, created_ip, created_by) VALUES ('$ref_id', '$st_id', '$leave_dt[$l]', '$leave_session[$l]', '$leave_type', '$leave_type', '$clday', '$elday', '$odday', '$lopday', '$offday',   '$a_user_dt', '$a_user_ip', '$a_username')");
      $allocated_period_temp=getAllocatedperiod($ref_id, $st_id, $leave_dt[$l],$leave_session[$l],$in_dt);
      if($allocated_period_temp && sizeof($leave_dt)>1)
      $allocated_period.='<tr><td height="20" colspan="4" class="content3">'.date('d-m-Y',strtotime($leave_dt[$l])).'</td></tr>';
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
}
else {
  $final_attendance_status=$final_error_msg;
  $request_status=2;
}
 }
 }
else if ($flag == 3) { 
    $a_username=$_SESSION['stclgusername_login']; 
    $sql_search="SELECT id, staff_id, staff_name, staff_initial, staff_title,  staff_gender, job_category, att_category FROM staff_profile_tb WHERE del=1 AND  staff_id='$a_username' AND (releaving_date>DATE(NOW()) OR releaving_date='0000-00-00') ";  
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
        if ($staff_title) $staff_title .= '. ';
        $staff_name = trim(addslashes($staff_title . ' ' . $staff_initial . ' ' . $staff_name));
        $current_date = date("Y-m-d");
        $row_cat = mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  B.name FROM staff_designation_tb AS A INNER JOIN  staff_desg_master AS B ON A.designation=B.id WHERE A.del=1 AND A.is_academic=1 AND A.staff_id='$st_id'  AND A.from_date<='$current_date' AND (A.to_date>='$current_date' OR  A.to_date='0000-00-00') AND B.del=1 ORDER BY A.id ASC"));
        $job_designation = $row_cat[0];
        if ($job_designation == '') {
            $row_cat = mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  edu_setup_tb WHERE category="Category"  AND id="' . $job_category . '" ORDER BY category_order ASC'));
            $job_designation = $row_cat['category_name'];
        }
        $req_id = $_POST['id'];
        $final_error_msg = '';
        if ($req_id == '') {
            $final_error_msg = '<div class="alert alert-block alert-danger fade in">
     <button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button> Please try later...  </div>';
        }
        $receipt_print_details = '';
        if ($final_error_msg == '') {
             
            $row_request = mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM att_leave_request WHERE del=1 AND staff_id='" . $st_id . "' AND id='" . $req_id . "'"));
            $ref_id = $row_request['id'];
            $receipt_id = 'LR' . $row_request['request_id'];
            $leave_opt = $row_request['leave_type'];
            $leave_day = $row_request['leave_for'];
            $fdate = $row_request['from_date'];
            $tdate = $row_request['to_date'];
            $receipt_ref = $row_request['req_reference'];
            $allocated_period = ''; 
            if ($ref_id) {
               // include_once("assets/barcode/barcode.inc.php");
                $b_data = $receipt_ref;
                /*if ($b_data) {
                    $bar = new BARCODE();
                    if ($bar == false) {
                        die($bar->error());
                    }
                    $barnumber = $b_data;  // Data
                    $encode = 'CODE128';
                    $bar->setSymblogy($encode);
                    $bar->setHeight(28);  // Height
                    $bar->setScale(2);    // Scale
                    $bar->setHexColor('#230000', '#FFFFFF');  // Font Color && Bg Color
                    $return = $bar->genBarCode($barnumber, 'png', $b_data); //file_type, File Name
                    $barcode_image = "<img src='assets/barcode/img/$b_data.png' class='barcode' />";
                }*/
                $log_object = array('leave_request', 'Print', 'Successful', $receipt_id, $a_user_dt, $a_user_ip, $a_user_os, $st_id);
                insert_log($log_object);
                $in_dt = array($a_user_dt, $a_user_ip, $a_username, 1);
                $sql_query = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM att_leave_request_more WHERE del=1 AND staff_id='" . $st_id . "' AND request_id='" . $ref_id . "' ORDER BY  req_date ASC");
                $tot_row = mysqli_num_rows($sql_query);
                $lsession = '';
                while (($row_days = mysqli_fetch_array($sql_query)) != false) {
                    $leave_dt = $row_days['req_date'];
                    $leave_session = $row_days['r_session'];
                    $r_att = $row_days['r_att'];
                    $a_eatt = $row_days['a_eatt'];
                    $a_cl_days = $row_days['cl_days'];
                    $a_el_days = $row_days['el_days'];
                    $a_od_days = $row_days['od_days'];
                    $a_lop_days = $row_days['lop_days'];
                    $a_off_days = $row_days['off_days'];
                    $linc = 1;
                    if ($leave_session != 'fullday')
                        $linc = 0.5;
                    $lsession = $leave_session;
                    $total_leave_type[$r_att] += $linc;
                    $total_leave_type["total"] += $linc;
                    $allocated_period_temp = getAllocatedperiod($ref_id, $st_id, $leave_dt, $leave_session, $in_dt);
                    if ($allocated_period_temp && $tot_row > 1)
                        $allocated_period .= '<tr><td height="20" colspan="4" class="content3">' . date('d-m-Y', strtotime($leave_dt)) . '</td></tr>';
                    $allocated_period .= $allocated_period_temp;
                }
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

 function getAllocatedperiod($request_id, $st_id, $leave_date,$leave_session,$in_dt)
 {
   $day_text=strtolower(date('l',strtotime($leave_date)));
   $staff_search_string=' AND (A.staff_id="'.$st_id.'" OR A.staff_id LIKE "'.$st_id.',%" OR A.staff_id LIKE "%,'.$st_id.'" OR A.staff_id LIKE "%,'.$st_id.',%")';

   $staff_search_string.=' AND (D.p_days="'.$day_text.'" OR D.p_days LIKE "'.$day_text.',%" OR D.p_days LIKE "%,'.$day_text.'" OR D.p_days LIKE "%,'.$day_text.',%")';
   if($leave_session!='fullday')
   $staff_search_string.=' AND D.session="'.$leave_session.'" ';

   $subject_subcat_array=array();
   $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  subject_master WHERE del=1 AND category='Timetable' ORDER BY category_order ASC");
   while(($row_dept=mysqli_fetch_array($result_dept)))
   {
   $r_department_name=$row_dept['category_name'];
   $r_id=$row_dept['id'];
   $r_department_name=stripslashes($r_department_name);
   $subject_subcat_array[$r_id]=' ('.substr($r_department_name,0,2).')';
   }

$f_details='';
   $sql_subject=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.subject_id), A.course_id, A.academic_year, A.current_year, A.academic_type, A.t_day, A.period, B.subject_id, B.subject_category, B.subject_name, C.course_name, C.degree_short_name, C.department_short_name, D.from_time, D.to_time FROM timetable_tb AS A INNER JOIN  basic_subject_tt_tb AS B ON A.subject_id=B.id INNER JOIN basic_setup_course_tb AS C ON A.course_id=C.id  INNER JOIN period_set_up AS D ON A.current_year=D.academic_year AND A.academic_type=D.academic_type AND A.period=D.period_no AND C.course_name=D.course_name WHERE A.del=1 AND B.del=1 AND C.del=1 AND D.del=1 AND A.from_date!='0000-00-00' AND A.from_date<='$leave_date' AND  (A.to_date>='$leave_date' OR A.to_date='0000-00-00') AND A.t_day='$day_text' $staff_search_string ORDER BY A.period+0 ASC");
   while(($row_subject=mysqli_fetch_array($sql_subject)))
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

     mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO att_leave_task( req_type, req_id, req_date, staff_id, class_name, current_year, subject_id, period, from_time, to_time, created_dt, created_ip, created_by) VALUES ('leave', '$request_id', '$leave_date', '$st_id', '$course_id', '$current_year', '$subject_id', '$period_id', '$subject_ftime', '$subject_ttime', '".$in_dt[0]."', '".$in_dt[1]."', '".$in_dt[2]."' )");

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
   echo $f_details;
   return $f_details;
 }
  function getAllocatedexam($request_id, $st_id, $leave_date,$leave_session,$in_dt)
 {
 //  $day_text=strtolower(date('l',strtotime($leave_date)));
   $staff_search_string=' AND (invigilator="'.$st_id.'" OR invigilator LIKE "'.$st_id.',%" OR invigilator LIKE "%,'.$st_id.'" OR invigilator LIKE "%,'.$st_id.',%")';

//   $staff_search_string.=' AND (D.p_days="'.$day_text.'" OR D.p_days LIKE "'.$day_text.',%" OR D.p_days LIKE "%,'.$day_text.'" OR D.p_days LIKE "%,'.$day_text.',%")';
 //  if($leave_session!='fullday')
//   $staff_search_string.=' AND D.session="'.$leave_session.'" ';

   $subject_subcat_array=array();
   $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  subject_master WHERE del=1 AND category='Timetable' ORDER BY category_order ASC");
   while(($row_dept=mysqli_fetch_array($result_dept)))
   {
   $r_department_name=$row_dept['category_name'];
   $r_id=$row_dept['id'];
   $r_department_name=stripslashes($r_department_name);
   $subject_subcat_array[$r_id]=' ('.substr($r_department_name,0,2).')';
   }

$f_details='';
 //  $sql_subject=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.subject_id), A.course_id, A.academic_year, A.current_year, A.academic_type, A.t_day, A.period, B.subject_id, B.subject_category, B.subject_name, C.course_name, C.degree_short_name, C.department_short_name, D.from_time, D.to_time FROM timetable_tb AS A INNER JOIN  basic_subject_tt_tb AS B ON A.subject_id=B.id INNER JOIN basic_setup_course_tb AS C ON A.course_id=C.id  INNER JOIN period_set_up AS D ON A.current_year=D.academic_year AND A.academic_type=D.academic_type AND A.period=D.period_no AND C.course_name=D.course_name WHERE A.del=1 AND B.del=1 AND C.del=1 AND D.del=1 AND A.from_date!='0000-00-00' AND A.from_date<='$leave_date' AND  (A.to_date>='$leave_date' OR A.to_date='0000-00-00') AND A.t_day='$day_text' $staff_search_string ORDER BY A.period+0 ASC");
   $sql_subject=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(subject_id), course_id, academic_year, current_year, academic_type, exam_session FROM cia_schedule_tb WHERE del=1 AND exam_date!='0000-00-00' AND A.exam_date<='$leave_date' $staff_search_string ORDER BY A.period+0 ASC");
   while(($row_subject=mysqli_fetch_array($sql_subject)))
   {
     $course_id=$row_subject[1];
     $current_year=$row_subject[3];
     $period_id=$row_subject[5];
     $subject_id=$row_subject[0];
//     $subject_category=$row_subject[8];
//     $subject_name=$row_subject[9];
//     $course_name=$row_subject[10];
//     $degree_name=$row_subject[11];
//     $department_name=$row_subject[12];
//     $subject_ftime=$row_subject[13];
//     $subject_ttime=$row_subject[14];
//     $subject_name=stripslashes($subject_name);

     mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO att_leave_task( req_type, req_id, req_date, staff_id, class_name, current_year, subject_id, period, from_time, to_time, created_dt, created_ip, created_by) VALUES ('leave', '$request_id', '$leave_date', '$st_id', '$course_id', '$current_year', '$subject_id', '$period_id', '$subject_ftime', '$subject_ttime', '".$in_dt[0]."', '".$in_dt[1]."', '".$in_dt[2]."' )");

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
   echo $f_details;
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
