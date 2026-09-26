<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include_once('config.php');
date_default_timezone_set(ADMIN_TIME_ZONE);
function getLPTime($att_category)
{
  $sql_att_check="SELECT * FROM basic_setup_payroll_tb WHERE del=1 AND id='$att_category'";
  $result_att_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_att_check);
  $late_time='';
  $permission_time='';
  $late_permission=array();
  if(mysqli_num_rows($result_att_check)>0)
  {
    $row_att_check=mysqli_fetch_array($result_att_check);
    $permission_time=$row_att_check['permission_time'];
    $late_time=$row_att_check['late_time'];
    $late_permission['max_leave']=$row_att_check['yearly_leave'];
    $late_permission['monthly_leave']=$row_att_check['minimum_leave'];
    $late_permission['max_leave']=$row_att_check['max_leave'];
    $late_permission['max_od']=$row_att_check['max_od'];
    $late_permission['yearly_el']=$row_att_check['yearly_el'];
    $late_permission['max_el']=$row_att_check['max_el'];
    $late_permission['min_el']=$row_att_check['min_el'];
    $late_permission['od_type']=$row_att_check['od_type'];
    $late_permission['leave_apply']=$row_att_check['leave_apply_days'];
    $late_permission['defaulter_apply']=$row_att_check['defaulter_apply'];
  }
  else {
    $sql_att_check="SELECT * FROM basic_setup_payroll_tb WHERE del=1 AND id='1'";
    $result_att_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_att_check);
    $row_att_check=mysqli_fetch_array($result_att_check);
    $permission_time=$row_att_check['permission_time'];
    $late_time=$row_att_check['late_time'];
    $late_permission['max_leave']=$row_att_check['yearly_leave'];
    $late_permission['monthly_leave']=$row_att_check['minimum_leave'];
    $late_permission['max_leave']=$row_att_check['max_leave'];
    $late_permission['max_od']=$row_att_check['max_od'];
    $late_permission['yearly_el']=$row_att_check['yearly_el'];
    $late_permission['max_el']=$row_att_check['max_el'];
    $late_permission['min_el']=$row_att_check['min_el'];
    $late_permission['od_type']=$row_att_check['od_type'];
    $late_permission['leave_apply']=$row_att_check['leave_apply_days'];
    $late_permission['defaulter_apply']=$row_att_check['defaulter_apply'];
  }
  $late_permission['late']=t_to_n($late_time);
  $late_permission['permission']=t_to_n($permission_time);

  return $late_permission;
}
function getAttendanceTime($sid,$att_date)
{
    if(!$att_date)$att_date=date('Y-m-d');
    $attendance_day=strtolower(date('l',strtotime($att_date)));
    $staff_id_like=" AND(A.staff_id='$sid' OR A.staff_id LIKE '$sid,%' OR A.staff_id LIKE '%,$sid' OR A.staff_id LIKE '%,$sid,%') ";
    $attendance_status=array('','','');
    $row_academic_aca=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT academic_events FROM  calendar_tb where  academic_date='$att_date'   AND del=1"));
  	$academic_events =$row_academic_aca['academic_events'];
    $academic_events=strtolower(substr($academic_events,0,7));

    $sql_ov = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.from_time, A.to_time, GROUP_CONCAT(A.days SEPARATOR ',') FROM staff_att_override AS A INNER JOIN staff_att_override_config AS B ON A.ref_id=B.id WHERE A.del=1 AND B.del=1 AND A.from_date<='$att_date' AND A.to_date>='$att_date' AND B.from_date<='$att_date' AND B.to_date>='$att_date' GROUP BY A.att_group ORDER BY A.att_group ASC");
    $override_matched=0;
    if(mysqli_num_rows($sql_ov)>0)
    {
      while(($row_ov=mysqli_fetch_array($sql_ov))!=false)
      {
        $ov_day_list=explode(',',strtolower($row_ov[2]));
        if(in_array($attendance_day,$ov_day_list)==true)
        {
          $attendance_status=array('W',$row_ov[0],$row_ov[1]);
          $override_matched=1;
        }
      }
    }
    if($override_matched==0)
    {
    $hr_row_check=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT B.id FROM staff_hroster AS A INNER JOIN staff_hroster_config AS B ON A.ref_id=B.id  WHERE A.del=1 $staff_id_like AND B.del=1 AND B.from_date<='$att_date' AND B.to_date>='$att_date'"));
    if($hr_row_check>0)
    {
      $sql_hr=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.from_time, A.to_time, GROUP_CONCAT(A.days SEPARATOR ',') FROM staff_hroster AS A INNER JOIN staff_hroster_config AS B ON A.ref_id=B.id  WHERE A.del=1 $staff_id_like AND A.from_date<='$att_date' AND A.to_date>='$att_date' AND B.del=1 AND B.from_date<='$att_date' AND B.to_date>='$att_date' GROUP BY A.att_group ORDER BY A.att_group ASC");
      if(mysqli_num_rows($sql_hr)>0)
      {
        $hstatus=0;
        while(($row_hr=mysqli_fetch_array($sql_hr))!=false)
        {
          $from_time=$row_hr[0];
          $to_time=$row_hr[1];
          $att_day_temp=$row_hr[2];
          $att_day_list=explode(',',strtolower($att_day_temp));
          if(in_array($attendance_day,$att_day_list)==true)
          {
            $attendance_status=array('W',$from_time,$to_time);
            $hstatus=1;
          }
        }
        if($hstatus==0)
          $attendance_status[0]='H';
      }
    else
      $attendance_status[0]='H';
    }
    else if($academic_events!='holiday') {
      $sql_hr=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.from_time, A.to_time, GROUP_CONCAT(A.days SEPARATOR ',') FROM staff_att_time AS A WHERE A.del=1 $staff_id_like AND A.from_date<='$att_date' AND A.to_date>='$att_date' GROUP BY A.att_group ORDER BY A.att_group ASC");
      if(mysqli_num_rows($sql_hr)>0)
      {
        $hstatus=0;
        while(($row_hr=mysqli_fetch_array($sql_hr))!=false)
        {
          $from_time=$row_hr[0];
          $to_time=$row_hr[1];
          $att_day_temp=$row_hr[2];
          $att_day_list=explode(',',strtolower($att_day_temp));
          if(in_array($attendance_day,$att_day_list)==true)
          {
            $attendance_status=array('W',$from_time,$to_time);
            $hstatus=1;
          }
        }
        if($hstatus==0)
          $attendance_status[0]='H';
      }
    else
      $attendance_status[0]='H';
    }
  else
    $attendance_status[0]='H';
    }

 if($attendance_status[0]=='H')
 {
    $sql_comp=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT from_time, to_time, comp_date FROM staff_att_comp WHERE del=1 AND staff_id='$sid' AND att_date='$att_date'");
    if(mysqli_num_rows($sql_comp)>0)
    {
      $row_comp=mysqli_fetch_array($sql_comp);
      $from_time=$row_comp[0];
      $to_time=$row_comp[1];
      $att_comp=$row_comp[2];
      $attendance_status=array('W',$from_time,$to_time);
    }
}
$mor_start_att_str=t_to_n('09:00:00');
$mor_end_att_str=t_to_n('12:30:00');
$eve_start_att_str=t_to_n('13:00:00');
$eve_end_att_str=t_to_n('16:00:00');
if($attendance_status[0]=='W')
{
  $mor_start_att_time=$attendance_status[1];
  $eve_end_att_time=$attendance_status[2];
  $mor_start_att_str=t_to_n($attendance_status[1]);
  $eve_end_att_str=t_to_n($attendance_status[2]);
  $total_att_str=$eve_end_att_str-$mor_start_att_str;
  if($total_att_str>0)
  {
    $half_att_str=$total_att_str/2;
    $mor_end_att_str=$eve_start_att_str=$eve_end_att_str-$half_att_str;
  }
}
$fresult=array($mor_start_att_str,$mor_end_att_str,$eve_start_att_str,$eve_end_att_str,$attendance_status[0]);
return $fresult;
}

function getAvailableLeave($st_id, $cl_month, $late_permission, $except_date='')
{
  $current_month=date('m',strtotime($cl_month));
  $current_year=date('Y',strtotime($cl_month));
  $cl_month=date('Y-m',strtotime($cl_month)).'-01';
  $cl_month_last=date('Y-m-t',strtotime($cl_month));
  $available_break='2016-07-10';

  $sql_search="SELECT joined_date FROM staff_profile_tb WHERE del=1 AND id='$st_id' ";
  $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
  $row_search=mysqli_fetch_array($result_search);
  $joined_date=$row_search[0];
  if($joined_date=='0000-00-00')
  $joined_date='2016-01-01';
  else
  $joined_date=date('Y-m',strtotime($joined_date)).'-01';

  $aclose=date('m',strtotime($joined_date));
  $ac_close='-'.$aclose.'-01';
  if($current_month>=$aclose)
  $ac_close=$current_year.$ac_close;
  else
  $ac_close=($current_year-1).$ac_close;

  //$result.=$ac_close.'--'.$joined_date.'<br>';
  $date1 = new DateTime($ac_close);
  $date2 = new DateTime($joined_date);
  $interval = $date1->diff($date2);
  $el_diff['y']=$interval->y;
  if($late_permission['yearly_el']!='-1')
  $available_el=$interval->y * $late_permission['yearly_el'];
  else
  $available_el='Unlimited';
  //$result.= "difference " . $el_diff['y'] ."   EL: ".$available_el;


  $date1 = new DateTime($cl_month);
  $date2 = new DateTime($ac_close);
  $interval = $date1->diff($date2);
  $cl_diff['m']=$interval->m;
  if($late_permission['monthly_leave']!='-1')
  $available_cl=($cl_diff['m']+1) * $late_permission['monthly_leave'];
  else
  $available_cl='Unlimited';
  if($late_permission['max_od']!='-1')
  $available_od= $late_permission['max_od'];
  else
  $available_od='Unlimited';
  //$result.='<br>'.$ac_close.'--'.$cl_month;
  //$result.="<br>   difference " .   $cl_diff['m']."  CL: ".$available_cl.', OD: '.$available_od;



  $sql_lr=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT comp_cl, comp_el, comp_od   FROM staff_att_cl WHERE del=1 AND staff_id='$st_id' "));
    ///////////Check Available modified  EL UP to 07-2016////////////////////
    $m_available_cl=$sql_lr[0];
    $m_available_el=$sql_lr[1];
    $m_available_od=$sql_lr[2];

  if($late_permission['yearly_el']!='-1')
  {
  $m_el_current_month=date('m',strtotime($available_break));
  $m_el_current_year=date('Y',strtotime($available_break));
  $m_el_cl_month=date('Y-m',strtotime($available_break)).'-01';
  $m_el_aclose=date('m',strtotime($joined_date));
  $m_el_ac_close='-'.$aclose.'-01';
  if($m_el_current_month>=$m_el_aclose)
  $m_el_ac_close=$m_el_current_year.$m_el_ac_close;
  else
  $m_el_ac_close=($m_el_current_year-1).$m_el_ac_close;
  $date1 = new DateTime($m_el_ac_close);
  $date2 = new DateTime($joined_date);
  $interval = $date1->diff($date2);
  $el_diff['y']=$interval->y;
  $m_el_available_el=($interval->y * $late_permission['yearly_el'])-$m_available_el;
  if($m_el_available_el<=$available_el)
  $available_el=$available_el-$m_el_available_el;
 }


  ///////////Check Available modified CL & OD////////////////////
  if(strtotime($ac_close)<=strtotime($available_break))
  {
    if($late_permission['monthly_leave']!='-1')
    {
      $date1 = new DateTime($available_break);
      $date2 = new DateTime($ac_close);
      $interval = $date1->diff($date2);
      $available_cl=(((($cl_diff['m']+1) - ($interval->m+1))) * $late_permission['monthly_leave'])+$m_available_cl;
      //$result.='<br>'.$ac_close.'--'.$available_break;
      //$result.="<br>   difference " . $interval->m .':('.($cl_diff['m']+1).' - '.($interval->m+1).'*'.$late_permission['monthly_leave'].')+'.$m_available_cl;

    }
    if($late_permission['max_od']!='-1')
    {
      $available_od=$m_available_od;
    }
  }
  //$result.="<br> EL: $available_el CL: ".$available_cl.', OD: '.$available_od;



  /*********El Calculated**************/
  if($available_el!='Unlimited'){
  $sql_lr=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  sum(el_days) FROM att_leave_request_more WHERE del=1 AND req_date<='$cl_month_last' AND staff_id='$st_id' AND status<=1"));
  $sql_df=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT sum(el_days) FROM att_defaulter_more WHERE del=1 AND req_date<='$cl_month_last' AND staff_id='$st_id' AND status<=1"));
  $total_el=$sql_lr[1]+$sql_df[1]+0;
  $available_el=$available_el-$total_el;
  }


  $sql_lr=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT sum(cl_days), sum(od_days) FROM att_leave_request_more WHERE del=1 AND req_date>='$ac_close' AND req_date<='$cl_month_last' AND staff_id='$st_id' AND status<=1"));
  $sql_df=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT sum(cl_days), sum(od_days) FROM att_defaulter_more WHERE del=1 AND req_date>='$ac_close' AND req_date<='$cl_month_last' AND staff_id='$st_id' AND status<=1"));
  $total_cl=$sql_lr[0]+$sql_df[0]+0;
  $total_od=$sql_lr[1]+$sql_df[1]+0;
  if($available_cl!='Unlimited')
  $available_cl=$available_cl-$total_cl;
  if($available_od!='Unlimited')
  $available_od=$available_od-$total_od;
  //$result.="<br> EL: $total_el CL: ".$total_cl.', OD: '.$total_od;

  if($except_date)
    $except_date=" AND req_date!='$except_date' ";
  else
    $except_date="";

  $sql_lr=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT sum(cl_days), sum(el_days), sum(od_days) FROM att_leave_request_more WHERE del=1 AND month(req_date)='".$current_month."' AND Year(req_date)='".$current_year."' AND staff_id='$st_id' AND status<=1 $except_date"));
  $sql_df=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT sum(cl_days), sum(el_days), sum(od_days) FROM att_defaulter_more WHERE del=1 AND month(req_date)='".$current_month."' AND Year(req_date)='".$current_year."' AND staff_id='$st_id' AND status<=1 $except_date"));
  $m_total_cl=$sql_lr[0]+$sql_df[0]+0;
  $m_total_el=$sql_lr[1]+$sql_df[1]+0;
  $m_total_od=$sql_lr[2]+$sql_df[2]+0;

  $leave_details['a_cl']=$available_cl;
  $leave_details['a_el']=$available_el;
  $leave_details['a_od']=$available_od;

  $leave_details['m_cl']=$m_total_cl;
  $leave_details['m_el']=$m_total_el;
  $leave_details['m_od']=$m_total_od;
//  $leave_details['temp']=$result;

  return $leave_details;
}


function getAttendance($sid,$staff_id,$att_date,$late_permission,$att_type='')
{
    $attendance_day=strtolower(date('l',strtotime($att_date)));
    $staff_id_like=" AND(A.staff_id='$sid' OR A.staff_id LIKE '$sid,%' OR A.staff_id LIKE '%,$sid' OR A.staff_id LIKE '%,$sid,%') ";
    $attendance_status=array('','','');
    $row_academic_aca=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT academic_events FROM  calendar_tb where  academic_date='$att_date'   AND del=1"));
  	$academic_events =$row_academic_aca['academic_events'];
    $academic_events=strtolower(substr($academic_events,0,7));

    $sql_ov = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.from_time, A.to_time, GROUP_CONCAT(A.days SEPARATOR ',') FROM staff_att_override AS A INNER JOIN staff_att_override_config AS B ON A.ref_id=B.id WHERE A.del=1 AND B.del=1 AND A.from_date<='$att_date' AND A.to_date>='$att_date' AND B.from_date<='$att_date' AND B.to_date>='$att_date' GROUP BY A.att_group ORDER BY A.att_group ASC");
    $override_matched=0;
    if(mysqli_num_rows($sql_ov)>0)
    {
      while(($row_ov=mysqli_fetch_array($sql_ov))!=false)
      {
        $ov_day_list=explode(',',strtolower($row_ov[2]));
        if(in_array($attendance_day,$ov_day_list)==true)
        {
          $attendance_status=array('W',$row_ov[0],$row_ov[1]);
          $override_matched=1;
        }
      }
    }
    if($override_matched==0)
    {
    $hr_row_check=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT B.id FROM staff_hroster AS A INNER JOIN staff_hroster_config AS B ON A.ref_id=B.id  WHERE A.del=1 $staff_id_like AND B.del=1 AND B.from_date<='$att_date' AND B.to_date>='$att_date'"));
    if($hr_row_check>0)
    {
      $sql_hr=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.from_time, A.to_time, GROUP_CONCAT(A.days SEPARATOR ',') FROM staff_hroster AS A INNER JOIN staff_hroster_config AS B ON A.ref_id=B.id  WHERE A.del=1 $staff_id_like AND A.from_date<='$att_date' AND A.to_date>='$att_date' AND B.del=1 AND B.from_date<='$att_date' AND B.to_date>='$att_date' GROUP BY A.att_group ORDER BY A.att_group ASC");
      if(mysqli_num_rows($sql_hr)>0)
      {
        $hstatus=0;
        while(($row_hr=mysqli_fetch_array($sql_hr))!=false)
        {
          $from_time=$row_hr[0];
          $to_time=$row_hr[1];
          $att_day_temp=$row_hr[2];
          $att_day_list=explode(',',strtolower($att_day_temp));
          if(in_array($attendance_day,$att_day_list)==true)
          {
            $attendance_status=array('W',$from_time,$to_time);
            $hstatus=1;
          }
        }
        if($hstatus==0)
          $attendance_status[0]='H';
      }
    else
      $attendance_status[0]='H';
    }
    else if($academic_events!='holiday') {
      $sql_hr=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.from_time, A.to_time, GROUP_CONCAT(A.days SEPARATOR ',') FROM staff_att_time AS A WHERE A.del=1 $staff_id_like AND A.from_date<='$att_date' AND A.to_date>='$att_date' GROUP BY A.att_group ORDER BY A.att_group ASC");
      if(mysqli_num_rows($sql_hr)>0)
      {
        $hstatus=0;
        while(($row_hr=mysqli_fetch_array($sql_hr))!=false)
        {
          $from_time=$row_hr[0];
          $to_time=$row_hr[1];
          $att_day_temp=$row_hr[2];
          $att_day_list=explode(',',strtolower($att_day_temp));
          if(in_array($attendance_day,$att_day_list)==true)
          {
            $attendance_status=array('W',$from_time,$to_time);
            $hstatus=1;
          }
        }
        if($hstatus==0)
          $attendance_status[0]='H';
      }
    else
      $attendance_status[0]='H';
    }
  else
    $attendance_status[0]='H';
    }
    $att_results=array();
    $att_status='';
    $m_flag='';
    $e_flag='';
    $total_days=array('m'=> 0, 'e'=>0);
    if($attendance_status[0]=='W')
    {
      $att_comp=$att_date;
      $sql_comp=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT from_time, to_time, comp_date FROM staff_att_comp WHERE del=1 AND staff_id='$sid' AND att_date='$att_date'");
      if(mysqli_num_rows($sql_comp)>0)
      {
        $row_comp=mysqli_fetch_array($sql_comp);
        $from_time=$row_comp[0];
        $to_time=$row_comp[1];
        $att_comp=$row_comp[2];
        $attendance_status=array('W',$from_time,$to_time);
      }

      $att_results=getBiomericAtt($sid,$staff_id,$att_comp,$late_permission,$attendance_status);
      $m_flag=$att_results['m'];
      $e_flag=$att_results['e'];
      $total_days['m']=0.5;
      $total_days['e']=0.5;
 
    }
    $matt_results=array();
    if(strtolower($att_type)!='actual'){
    $matt_results=getManualAtt($sid,$staff_id,$att_date,$total_days);
    if($matt_results['m'])
    $m_flag=$matt_results['m'];
    if($matt_results['e'])
    $e_flag=$matt_results['e'];
    }
    if($m_flag!='' || $e_flag!='')
    $att_status=call_attendance_report($m_flag,$e_flag);
    else
    $att_status=$attendance_status[0];

    $f_results['s']=$att_status;
    $f_results['m']=$m_flag;
    $f_results['e']=$e_flag;
    $f_results['total']=$matt_results['tc'];
    $f_results['mt']=$att_results['mt'];
    $f_results['et']=$att_results['et'];
    return $f_results;
}

function getBiomericAtt($sid,$staff_id,$att_date,$late_permission,$attendance_time)
{
  $mor_start_att_time=$attendance_time[1];
  $eve_end_att_time=$attendance_time[2];
  $mor_start_att_str=t_to_n($attendance_time[1]);
  $eve_end_att_str=t_to_n($attendance_time[2]);
  $total_att_str=$eve_end_att_str-$mor_start_att_str;
  $staff_id1='0'.$staff_id;
  $m_flag='';
  $e_flag='';
  $bio_results['mt']='';
  $bio_results['et']='';
  if($total_att_str>0)
  {
    $half_att_str=$total_att_str/2;
    $mor_end_att_str=$eve_start_att_str=$eve_end_att_str-$half_att_str;

    $m_start_date_time=$att_date.' '.$mor_start_att_time;
    //$e_start_date_time=$att_date.' '.n_to_t($eve_start_att_str);
  //  $e_end_date_time=$att_date.' '.$eve_end_att_time;

    $from_att_punch='';
    $to_att_punch='';
    $session1_id='';

    $tbl_name='punchtimedetails_'.date('Y',strtotime($att_date)).ceil(date('m',strtotime($att_date))/4);
    $sql_att_s1_in=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id,p_date FROM	$tbl_name where (tktno='$staff_id' OR tktno='$staff_id1') AND DATE(p_date)='$att_date' ORDER BY p_date ASC LIMIT 0,1");
 
    $total_s1_in=mysqli_num_rows($sql_att_s1_in);
    if($total_s1_in>0)
    {
      $row_att=mysqli_fetch_array($sql_att_s1_in);
      $session1_id=$row_att[0];
      $from_att_punch=$row_att[1];
    }
    if($session1_id)
    {
      $fatt_str=strtotime($from_att_punch)+600;
      $fatt_str=date('Y-m-d H:i:s', $fatt_str);
      $sql_att_s1_out=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT p_date FROM	$tbl_name where (tktno='$staff_id' OR tktno='$staff_id1') AND id!='$session1_id' AND DATE(p_date)='$att_date' AND p_date>='$fatt_str' ORDER BY p_date DESC LIMIT 0,1");
      $total_s1_out=mysqli_num_rows($sql_att_s1_out);
      if($total_s1_out>0)
      {
        $row_att=mysqli_fetch_array($sql_att_s1_out);
        $to_att_punch=$row_att[0];
      }
    }

  if($from_att_punch && $to_att_punch)
    {
    $from_att_punch_str=t_to_n(date('H:i:s',strtotime($from_att_punch)));
    $to_att_punch_str=t_to_n(date('H:i:s',strtotime($to_att_punch)));
    if($from_att_punch_str<=$mor_start_att_str)
      $m_flag='p';
    else if($from_att_punch_str<=($mor_start_att_str+$late_permission['late']))
      $m_flag='la';
    else if($from_att_punch_str<=($mor_start_att_str+$late_permission['permission']))
      $m_flag='pe';

    if($from_att_punch_str<=$eve_start_att_str && $to_att_punch_str >= $eve_end_att_str )
    $e_flag='p';
    else if($from_att_punch_str<=$eve_start_att_str && ($to_att_punch_str >= $eve_end_att_str-$late_permission['late']))
    $e_flag='la';
    else if($from_att_punch_str<=$eve_start_att_str && ($to_att_punch_str >= $eve_end_att_str-$late_permission['permission']))
    $e_flag='pe';

  }
  else if($from_att_punch)
  {
    $from_att_punch_str=t_to_n(date('H:i:s',strtotime($from_att_punch)));
    if($from_att_punch_str<=$mor_start_att_str)
      $m_flag='p';
    else if($from_att_punch_str<=($mor_start_att_str+$late_permission['late']))
      $m_flag='la';
    else if($from_att_punch_str<=($mor_start_att_str+$late_permission['permission']))
      $m_flag='pe';
  }
  }
  if($m_flag=='')
    $m_flag='a';
  if($e_flag=='')
    $e_flag='a';

  $bio_results['m']=$m_flag;
  $bio_results['e']=$e_flag;
  $bio_results['t']=$total_couter;
  if($from_att_punch)
  $bio_results['mt']=date('h:i a',strtotime($from_att_punch));
  if($to_att_punch)
  $bio_results['et']=date('h:i a',strtotime($to_att_punch));
  //n_to_t($from_att_punch_str).'__'.$mor_start_att_time.'--'.n_to_t($to_att_punch_str).'__'.$eve_end_att_time;

// $result[0]=$attendance_time[1].'__'. $attendance_time[2].'__'.$total_att_str."--".$from_att_punch.'__'.$to_att_punch." SELECT p_date FROM	$tbl_name where (tktno='$staff_id' OR tktno='$staff_id1') AND DATE(p_date)='$att_date' ORDER BY p_date ASC";
  return $bio_results;
}

function getManualAtt($sid,$staff_id,$att_date,$total_days)
{
  $m_total_couter=0;
  $e_total_couter=0;
  $m_flag='';
  $e_flag='';

 /////////////////////////////////Morning Attendance////////////////////////////
  $sql_scal="select * from staff_calendar_tb WHERE del=1 AND from_academic_date<='$att_date' AND to_academic_date>='$att_date' AND (p_time='Morning' OR p_time='Full Day') ORDER BY FIELD(p_time,'Morning','Full Day')";
  $result_scal=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_scal);
  $staff_calendar_flag=0;
  while(($row_scal = mysqli_fetch_array($result_scal))!=false)
  {
  $scal_events=$row_scal['academic_events'];
  $scal_comments=$row_scal['comments'];
  $scal_time=$row_scal['p_time'];
  $scal_id=$row_scal['staff_id'];
  $scal_ftime=$row_scal['from_time'];
  $scal_ttime=$row_scal['to_time'];
  $scal_category=$row_scal['staff_category'];
  $scal_events=stripslashes($scal_events);
  $scal_comments=stripslashes($scal_comments);
  $scal_staff_array=array();
  $scal_staff_array=explode(',',$scal_id);
  if(in_array($staff_id,$scal_staff_array))
  {
  $sql_events="SELECT * FROM  basic_event_tb WHERE  del=1 AND event_name='$scal_events' ORDER BY id";
  $result_events=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_events);
  $row_events=mysqli_fetch_array($result_events);
  $r_event_option=$row_events['event_option'];
  $event_option_array=array("Present","Late","Permission","Absent","Holiday");
  if($r_event_option=='Holiday')
  {
    $m_flag='H';
    $m_total_couter+=-0.5;
  }
  else if($r_event_option=='Present')
  {
  $m_flag='p';
  $m_total_couter+=0.5;
  }
  else if($r_event_option=='Late')
  {
  $m_flag='la';
  $m_total_couter+=0.5;
  }
  else if($r_event_option=='Permission')
  {
  $m_flag='p e';
  $m_total_couter+=0.5;
  }
  else if($r_event_option=='Absent')
  {
  $m_flag='a';
  $m_total_couter+=0.5;
  }
  $staff_calendar_flag=1;
  }
  if($staff_calendar_flag==1)
  break;
  }
  if($m_total_couter<0 && $total_days['m']>0)
  $total_days['m']=0;
  else if(($total_days['m']=='' || $total_days['m']==0) && $m_total_couter>0)
  $total_days['m']=$m_total_couter;

  /////////////////////////////////Afternoon Attendance////////////////////////////

  $sql_scal="select * from staff_calendar_tb WHERE del=1 AND from_academic_date<='$att_date' AND to_academic_date>='$att_date' AND (p_time='Evening' OR p_time='Full Day') ORDER BY FIELD(p_time,'Evening','Full Day')";
  $result_scal=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_scal);
  $staff_calendar_flag=0;
  while(($row_scal = mysqli_fetch_array($result_scal))!=false)
  {
  $scal_events=$row_scal['academic_events'];
  $scal_comments=$row_scal['comments'];
  $scal_time=$row_scal['p_time'];
  $scal_id=$row_scal['staff_id'];
  $scal_ftime=$row_scal['from_time'];
  $scal_ttime=$row_scal['to_time'];
  $scal_category=$row_scal['staff_category'];
  $scal_events=stripslashes($scal_events);
  $scal_comments=stripslashes($scal_comments);
  $scal_staff_array=array();
  $scal_staff_array=explode(',',$scal_id);
  if(in_array($staff_id,$scal_staff_array))
  {
  $sql_events="SELECT * FROM  basic_event_tb WHERE  del=1 AND event_name='$scal_events' ORDER BY id";
  $result_events=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_events);
  $row_events=mysqli_fetch_array($result_events);
  $r_event_option=$row_events['event_option'];
  $event_option_array=array("Present","Late","Permission","Absent","Holiday");
  if($r_event_option=='Holiday')
  {
    $e_flag='H';
    $e_total_couter+=-0.5;
  }
  else if($r_event_option=='Present')
  {
  $e_flag='p';
  $e_total_couter+=0.5;
  }
  else if($r_event_option=='Late')
  {
  $e_flag='la';
  $e_total_couter+=0.5;
  }
  else if($r_event_option=='Permission')
  {
  $e_flag='pe';
  $e_total_couter+=0.5;
  }
  else if($r_event_option=='Absent')
  {
  $e_flag='a';
  $e_total_couter+=0.5;
  }
  $staff_calendar_flag=1;
  }
  if($staff_calendar_flag==1)
  break;
  }

  if($e_total_couter<0 && $total_days['e']>0)
  $total_days['e']=0;
  else if(($total_days['e']=='' || $total_days['e']==0) && $e_total_couter>0)
  $total_days['e']=$e_total_couter;

  $manual_results['m']=$m_flag;
  $manual_results['e']=$e_flag;
  $manual_results['tc']=$total_days['m']+$total_days['e'];
  return $manual_results;
}

function t_to_n($time)
{
  $time_array=explode(':',$time);
  return ($time_array[0]*60*60)+($time_array[1]*60)+($time_array[2])+0;
}

function n_to_t($diff)
{
  $hours=0;
  $mins=0;
  $seconds=0;
  if($diff>0)
  {
  $hours   = floor($diff/ (60*60));
  $mins  = floor(($diff - $hours*60*60)/ 60);
  $seconds = floor(($diff - $hours*60*60 - $mins*60));
  }
  $hours=str_pad($hours,2,'0',STR_PAD_LEFT);
  $mins=str_pad($mins,2,'0',STR_PAD_LEFT);
  $seconds=str_pad($seconds,2,'0',STR_PAD_LEFT);
  return $hours.':'.$mins.':'.$seconds;
}
function call_attendance_report($m_flag,$e_flag)
    {

    $flag=$m_flag.'-'.$e_flag;


    switch ($m_flag) {
    case 'p':
        $flag= '/';
        break;
    case 'a':
        $flag= 'a';
        break;
    case 'le':
        $flag= 'le';
        break;
    case 'pe':
    $flag= 'p';
    break;
    case 'la':
        $flag ='l';
        break;
    case 'H':
        $flag ='h';
        break;
    case '':
        $flag ='-';
        break;
    }
    switch ($e_flag) {
    case 'p':
        $flag.= "\\";
        break;
    case 'a':
        $flag.= 'a';
        break;
    case 'le':
        $flag.= 'le';
        break;
    case 'pe':
        $flag.= 'p';
        break;
    case 'la':
        $flag.="l";
        break;
    case 'H':
        $flag.='h';
        break;
    case '':
        $flag.='-';
        break;
    }
    if($flag=='/\\')
    $flag='X';
    else if($flag=='aa')
    $flag='a';
    else if($flag=='lele')
    $flag='le';
    else if($flag=='ll')
    $flag='l';
    else if($flag=='pp')
    $flag='p';
    else if($flag=='hh')
    $flag='h';
    else if($flag=='--')
    $flag='-';

    return $flag;
}
 ?>
