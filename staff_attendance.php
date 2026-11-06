<?PHP 
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
//ini_set('max_execution_time', 30);
//include_once('config.php');
//date_default_timezone_set(ADMIN_TIME_ZONE);
include_once('igCache.php');
function getLPTime($att_category)
{
  $sql_att_check="SELECT * FROM `basic_setup_payroll_tb` WHERE id=( CASE WHEN (SELECT count(id) FROM `basic_setup_payroll_tb` WHERE id='$att_category' AND del=1) >0 THEN '$att_category' ELSE '1' END)";
  $result_att_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_att_check);
  $late_time='';
  $permission_time='';
  $late_permission=array();
  //if(mysqli_num_rows($result_att_check)>0)
  //{
    $row_att_check=mysqli_fetch_array($result_att_check);
    $permission_time=$row_att_check['permission_time'];
    $late_time=$row_att_check['late_time'];
    $ps_id=$row_att_check['id'];
    $late_permission['pyid']=$row_att_check['id'];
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
    $late_permission['academic_start']=$row_att_check['academic_start'];
    $late_permission['payroll_start']=$row_att_check['payroll_start'];
    $late_permission['min_permission']=$row_att_check['minimum_permission'];
    $late_permission['min_late']=$row_att_check['minimum_late'];
    $late_permission['o']=$row_att_check;
 /* }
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
    $late_permission['academic_start']=$row_att_check['academic_start'];
    $late_permission['payroll_start']=$row_att_check['payroll_start'];
    $late_permission['min_permission']=$row_att_check['minimum_permission'];
    $late_permission['min_late']=$row_att_check['minimum_late'];
  }*/
  
  $sql_aatt_check="SELECT grace_time, from_date, to_date FROM `basic_setup_payroll_graceperiod` WHERE id='$ps_id' ";
  $result_aatt_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_aatt_check);
  $late_permission['grace']=($row_att_check['grace_time']*60);
  $late_permission['gfdate']=$row_att_check['from_date'];
  $late_permission['gtdate']=$row_att_check['to_date'];
  
  $late_permission['late']=t_to_n($late_time);
  $late_permission['permission']=t_to_n($permission_time);

  return $late_permission;
}
function getAttendanceTime($sid,$staff_id,$att_date,$late_permission)
{
    
    
    if(!$att_date)$att_date=date('Y-m-d');
    $schedule_type=$late_permission['o']['day_type'];
    $schedule_working=1;
    if($schedule_type==1){
        $sql_check=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM staff_att_working WHERE del=1 AND att_date='$att_date' AND staff_id='$sid'"));
        if($sql_check==0)$schedule_working=0;
    }
    $attendance_day=strtolower(date('l',strtotime($att_date)));
    $staff_id_like=" AND(A.staff_id='$sid' OR A.staff_id LIKE '$sid,%' OR A.staff_id LIKE '%,$sid' OR A.staff_id LIKE '%,$sid,%') ";
    $attendance_status=array('','','');
    $row_academic_aca=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT academic_events, academic_category FROM  calendar_tb where  academic_date='$att_date'   AND del=1"));
  	$academic_events =$row_academic_aca['academic_events'];
  	$academic_category =$row_academic_aca['academic_category'];
    // $academic_events=strtolower(substr($academic_events,0,7)); 
    $academic_events=strtolower(substr($academic_events ?? '',0,7));
    $category_contain=0;
    if($academic_category){
      $sql_staff=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT job_category FROM staff_profile_tb WHERE  id='$sid' ")); 
        $academic_category_array=explode(',,,',$academic_category);
        if(in_array($sql_staff[0],$academic_category_array)==true)
        $category_contain=1;
    }
    else 
        $category_contain=1;
 


    $row_t_arrive=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT arrival_time FROM  staff_att_transport_tb where attendance_date='$att_date' AND(arrival_staff='$staff_id' OR arrival_staff LIKE '$staff_id,%' OR arrival_staff LIKE '%,$staff_id' OR arrival_staff LIKE '%,$staff_id,%') AND arrival_time!='00:00:00' AND del=1"));
    $row_t_departure=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT departure_time FROM  staff_att_transport_tb where attendance_date='$att_date' AND(departure_staff='$staff_id' OR departure_staff LIKE '$staff_id,%' OR departure_staff LIKE '%,$staff_id' OR departure_staff LIKE '%,$staff_id,%') AND departure_time!='00:00:00' AND del=1"));
    $trans_ftime=$trans_ttime='';
    if($row_t_arrive[0] && $row_t_arrive[0]!='00:00:00')
    $trans_ftime=$row_t_arrive[0];
    if($row_t_departure[0] && $row_t_departure[0]!='00:00:00')
    $trans_ttime=$row_t_departure[0];



    $hr_row_check=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT B.id FROM staff_hroster AS A INNER JOIN staff_hroster_config AS B ON A.ref_id=B.id  WHERE A.del=1  $staff_id_like AND B.del=1 AND B.from_date<='$att_date' AND B.to_date>='$att_date'"));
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
            if($trans_ftime) $from_time=$trans_ftime;
            if($trans_ttime) $to_time=$trans_ttime;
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
    //else  if($academic_events!='holiday' && $schedule_working==1) 
    else if((($academic_events=='working' && $category_contain==1) || ($academic_events=='holiday' && $category_contain==0))  && $schedule_working==1) {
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
            if($trans_ftime) $from_time=$trans_ftime;
            if($trans_ttime) $to_time=$trans_ttime;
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

/*
 * Optional CL reset (table att_cl_reset: effective_date + enabled; see migrations/2026-10-13_att_cl_reset.sql).
 *
 * OFF (no table, no row, enabled=0, unreadable): getAvailableLeave() behaves exactly as it always did.
 * ON: from the payroll month that contains effective_date (aligned to each policy's payroll_start) the CL balance cycle restarts:
 *     Available CL = max(0, Opening CL (staff_att_cl.comp_cl, blank = 0)
 *                          + monthly CL x payroll months STARTED after the reset month
 *                          - CL taken (pending + approved) dated from the reset month start)
 *   Opening CL is the balance for the reset payroll month, that month's credit included. It is counted before any leave dated from the reset month.
 *   Before the reset month, comp_cl is ignored (an opening entered ahead of time cannot change today's balances) and the old formula applies.
 *   EL and OD are never touched; unlimited-CL policies, employees whose accrual starts after the reset month, and any date once a newer academic year has started
 *   keep the old formula.
 */
function cis_cl_reset_config($refresh = false)
{
    static $cfg = false;
    if ($cfg !== false && !$refresh) return $cfg;
    $cfg = null;
    $tbl = getenv('CIS_CL_RESET_TABLE');                                  // test seam only: accepted solely for scratch tables named zz_test_*
    if (!is_string($tbl) || !preg_match('/^zz_test_[a-z0-9_]{1,40}$/', $tbl)) $tbl = 'att_cl_reset';
    try {
        $r = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT effective_date, enabled FROM `$tbl` WHERE del=1 ORDER BY id DESC LIMIT 1");
        $row = $r ? mysqli_fetch_assoc($r) : null;
        if ($row && (int)$row['enabled'] === 1 && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string)$row['effective_date'], $dm) && checkdate((int)$dm[2], (int)$dm[3], (int)$dm[1]))
            $cfg = array('date' => $row['effective_date']);        // a real calendar date (0000-00-00 and impossible dates never switch it on)
    } catch (Throwable $e) {
        $cfg = null;                                                        // no table / no access = reset off
    }
    return $cfg;
}

/** Index (year*12+month) of the payroll month that contains $date, counted exactly like getAvailableLeave() counts it. */
function cis_cl_payroll_label($date, $payroll_start)
{
    $ps = trim((string)$payroll_start); if ($ps === '') $ps = '01';
    if (date('d', strtotime($date)) >= $ps) $ym = date('Y-m', strtotime($date));
    else $ym = date('Y-m', strtotime($date . ' -1 month'));
    return ((int)substr($ym, 0, 4)) * 12 + (int)substr($ym, 5, 2);
}

/** First day of the payroll month that contains $date (the same formula getAvailableLeave() uses for $cl_month). */
function cis_cl_reset_start($date, $payroll_start)
{
    $ps = trim((string)$payroll_start); if ($ps === '') $ps = '01';
    if (date('d', strtotime($date)) >= $ps) $m = date('Y-m', strtotime($date)) . '-' . $ps;
    else $m = date('Y-m', strtotime($date . ' -1 month')) . '-' . $ps;
    return date('Y-m-d', strtotime($m));
}

/*
 * CL opening balance + automatic monthly credit. staff_att_cl.comp_cl is the employee's actual available CL at the end of CIS_CL_OPENING_DATE
 * (optional: the monthly credit never depends on it). From the payroll month that contains that date (each policy's own payroll_start):
 *   'opening' / 'blank_opening' / 'invalid_opening' (joined on or before the opening payroll month):
 *       Available CL = max(0, Opening CL (blank or not a number = 0) + monthly CL (minimum_leave) x payroll months STARTED after the opening date
 *                             - CL taken (pending + approved) dated after the opening date)
 *   'joiner'  (CL accrual starts after the opening payroll month; no opening applies, an entered one is ignored):
 *       Available CL = max(0, monthly CL x payroll months from the first accrual month - CL taken from the joining day)
 *       First accrual month = the payroll month starting on payroll_start of the joining calendar month, its credit available from the
 *       joining day (the existing joining rule of getAvailableLeave).
 *   'legacy'  the existing calculation, unchanged: dates before the opening payroll month and unlimited CL (-1). comp_cl is never used by it.
 * The credit of a payroll month is available from its first day (the 26th for payroll_start 26) and is counted, not stored: it cannot be doubled.
 * No year-start reset (credits continue across academic years). The policy is read live: a policy change applies to every month after the
 * opening date. Nothing is written.
 */
if (!defined('CIS_CL_OPENING_DATE')) define('CIS_CL_OPENING_DATE', '2026-10-25');
function cis_cl_baseline($as_of, $joined, $late_permission, $opening)
{
    $legacy = array('basis' => 'legacy');
    if (trim((string)$late_permission['monthly_leave']) === '-1') return $legacy;
    $ps = trim((string)$late_permission['payroll_start']); if ($ps === '') $ps = '01';
    $as_of = date('Y-m-d', strtotime($as_of));
    $l_base = cis_cl_payroll_label(CIS_CL_OPENING_DATE, $ps);
    $l_now = cis_cl_payroll_label($as_of, $ps);
    if ($l_now < $l_base) return $legacy;
    $j = ($joined && $joined !== '0000-00-00') ? date('Y-m-d', strtotime($joined)) : '';
    $l_first = $j !== '' ? cis_cl_payroll_label(date('Y-m-d', strtotime(date('Y-m', strtotime($j)) . '-' . $ps)), $ps) : $l_base;
    if ($l_first > $l_base) {
        if ($l_now >= $l_first) $credits = $l_now - $l_first + 1;
        else $credits = (strtotime($as_of) >= strtotime($j)) ? 1 : 0;      // joined before payroll_start: the first month's credit from the joining day
        return array('basis' => 'joiner', 'opening' => 0, 'credits' => $credits, 'from' => $j, 'opening_ignored' => trim((string)$opening) !== '');
    }
    $o = trim((string)$opening);
    $basis = $o === '' ? 'blank_opening' : (is_numeric($o) ? 'opening' : 'invalid_opening');    // blank / invalid = 0: the monthly credit still applies
    return array('basis' => $basis, 'opening' => $basis === 'opening' ? (float)$o : 0, 'credits' => $l_now - $l_base, 'after' => CIS_CL_OPENING_DATE);
}

function getAvailableLeave($st_id, $cl_month, $late_permission, $except_date='', $except_id='')
{
    // A blank numeric value in the payroll policy (e.g. yearly EL left empty) means 0, as it did on PHP 7. On PHP 8 an empty string in the
    // arithmetic below throws a TypeError, which blanked the staff dashboard / mobile balance for every employee with an opening-balance row.
    foreach(array('monthly_leave','max_od','yearly_el') as $lp_numeric_key)
    {
        if(!isset($late_permission[$lp_numeric_key]) || trim((string)$late_permission[$lp_numeric_key])==='')
        $late_permission[$lp_numeric_key]='0';
    }
    //if($st_id=='70')$cl_month='2018-01-30';
  ////////////////Current date Split////////
  $current_month=date('m',strtotime($cl_month));
  $current_year=date('Y',strtotime($cl_month));
  $current_day=date('d',strtotime($cl_month));
  $current_date=$cl_month;

  ////////////////Validate academic or monthly date////////
  if($late_permission['academic_start']=='')
  $late_permission['academic_start']='01-01';
  if($late_permission['payroll_start']=='')
  $late_permission['payroll_start']='01';


  /////////////////////Calculate Monthly from to date////////////////
  //$cl_month=date('Y-m',strtotime($cl_month)).'-01';
  //$cl_month_last=date('Y-m-t',strtotime($cl_month));
  if($current_day>=$late_permission['payroll_start'])
  {
  $cl_month=date('Y-m',strtotime($cl_month)).'-'.$late_permission['payroll_start'];
  $cl_month=date('Y-m-d',strtotime($cl_month));
  $cl_month_last=date('Y-m-d',strtotime($cl_month." +1 month -1 day"));
  }
  else {
  $cl_month=date('Y-m',strtotime($cl_month." -1 month")).'-'.$late_permission['payroll_start'];
  $cl_month=date('Y-m-d',strtotime($cl_month));
  $cl_month_last=date('Y-m-d',strtotime($cl_month." +1 month -1 day"));
  }


  /////////////////////get join date////////////////
  $sql_search="SELECT joined_date FROM staff_profile_tb WHERE del=1 AND id='$st_id' ";
  $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
  $row_search=mysqli_fetch_array($result_search);
  $joined_date=$row_search[0];
  $joined_raw=$joined_date;   // as stored (the lines below move it to the accrual start)
  if($joined_date=='0000-00-00')
  $joined_date='2026-08-01';
  else
  $joined_date=date('Y-m-d',strtotime($joined_date));

  /////////////////////Calculate Academic Start date////////////////
  $academic_start_tmp=date('Y-m-d',strtotime($current_year.'-'.$late_permission['academic_start']));
  if(strtotime($current_date)>=strtotime($academic_start_tmp))
  $academic_start=$academic_start_tmp;
  else
  $academic_start=date('Y-m-d',strtotime($academic_start_tmp."-1 year"));

  $academic_stop=date('Y-m-d',strtotime($academic_start."+1 year -1 day"));
  
  $ad_cl=0;
  
  ///////////Adjust Academic Start date based on joined date////////////////
  if(strtotime($joined_date)>strtotime($academic_start))
  {
    $academic_start=$joined_date=date('Y-m',strtotime($joined_date)).'-'.date('d',strtotime($academic_start));  
    
    $ad_cl=1;
  }

  ///////////Optional CL reset (att_cl_reset). Inactive = nothing below differs from the old behaviour///////////
  $cl_reset_start='';       // first day of the reset payroll month when the new CL cycle applies to this call
  $cl_reset_pending=false;  // reset configured, but its payroll month has not started yet at this as-of date
  $cl_reset_cfg=cis_cl_reset_config();
  if($cl_reset_cfg)
  {
    $cl_reset_label=cis_cl_payroll_label($cl_reset_cfg['date'],$late_permission['payroll_start']);
    $cl_reset_e=cis_cl_reset_start($cl_reset_cfg['date'],$late_permission['payroll_start']);
    if(cis_cl_payroll_label($current_date,$late_permission['payroll_start'])<$cl_reset_label)
    $cl_reset_pending=true;
    else if(strtotime($academic_start)<=strtotime($cl_reset_e) && $late_permission['monthly_leave']!='-1')
    $cl_reset_start=$cl_reset_e;
  }
  
  


  //echo '<span style="display:none;">'.$joined_date.'::'.$current_date.': '.$academic_start.', '.$cl_month.', '.$cl_month_last.'<br><br></span>';
  ///////////////Calculate Available EL/////////////////////
  $current_date1=date("Y-m-d");//
  $f_join_year=date('Y',strtotime($joined_date));
  $el_diff['y']=0;
  if($current_year>$f_join_year)
  {
  $date1 = new DateTime($current_date1);
  $date2 = new DateTime($joined_date);
  $interval = $date1->diff($date2);
  $el_diff['y']=$interval->y;
  
  
  }
//     if($late_permission['yearly_el']!='-1') //carry forward condition removed on 19-03-2025  based on new policy
//   $available_el=$el_diff['y'] * $late_permission['yearly_el'];

// new el policy per year 7el no carry forward
  if($late_permission['yearly_el']!='-1' && $el_diff['y'] >= 1){
    $available_el=$late_permission['yearly_el'];
  }
  else if($el_diff['y']==0)
  {
      
  }
  else
  $available_el='Unlimited';
  //$result.= "difference " . $el_diff['y'] ."   EL: ".$available_el;
//   echo "difference " . $el_diff['y'] ."   EL: ".$available_el;



  ///////////////Calculate Available CL & OD/////////////////////
  $date1 = new DateTime($cl_month_last);
  $date2 = new DateTime($academic_start);
  $interval = $date1->diff($date2);
  if(date('Y-m',strtotime($cl_month_last))==date('Y-m',strtotime($academic_start)))
  {
      $m_value=$interval->m;
      $m_value=$m_value>0?$m_value:1;
     $cl_diff['m']=($interval->y*12) +$m_value ; // $cl_diff['m']=($interval->y*12) + $interval->m +1; 
  }
  
  else
  {
      if($interval->m ==1)
      {
         $cl_diff['m']=($interval->y*12) + $interval->m+1 ; 
      }
      else
      {
          if($interval->d>0)
          {
          $cl_diff['m']=($interval->y*12) + $interval->m+1 ;
          }
          else
          {
            $cl_diff['m']=($interval->y*12) + $interval->m;  
          }
      }
     
  }
  

//   echo $cl_diff['m'];
// print_r($interval);
// echo $cl_month_last."-".$academic_start;
  
  
  if($late_permission['monthly_leave']!='-1')
  $available_cl=$cl_diff['m'] * $late_permission['monthly_leave'];
  else
  $available_cl='Unlimited';
  if($late_permission['max_od']!='-1')
  $available_od= $late_permission['max_od'];
  else
  $available_od='Unlimited';
  
  $mleave= $late_permission['monthly_leave'];
//   var_dump($date1);
//   var_dump($interval);
//   echo "<span style='display:block;'><br> EL:$cl_month_last.$academic_start.$mleave  CL: ".$available_cl.', OD: '.$total_od.'</span>';
    
    // return $date1."-".$date2."-".$interval;
    

  //$result.='<br>'.$ac_close.'--'.$cl_month;
  //$result.="<br>   difference " .   $cl_diff['m']."  CL: ".$available_cl.', OD: '.$available_od;
  //echo '<span style="display:none;"><br>   difference ' .$cl_month.'--'. $cl_month_last.' == '.$el_diff['y'].' -- '. $interval->m .' -- '.  $cl_diff['m']."  CL: ".$available_cl.', OD: '.$available_od.'</span>';




  ///////////////Get Available EL, CL & OD upto defined date date/////////////////////
  $available_break='2026-08-'.$late_permission['payroll_start'];
  $available_break_el='2025-01-'.$late_permission['payroll_start'];
  $available_break=date('Y-m-d',strtotime($available_break."-1 day"));

  $sql_lr=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT comp_cl, comp_el, comp_od   FROM staff_att_cl WHERE del=1 AND staff_id='$st_id' "));
  ///////////Check Available modified  EL UP to 07-2016////////////////////
  $m_available_cl=$sql_lr[0];
  if($cl_reset_pending) $m_available_cl='';   // CL reset configured but not started: an opening entered ahead of time must not change today's balance

  ///////////CL opening-balance baseline (cis_cl_baseline): comp_cl is the opening of CIS_CL_OPENING_DATE and is used only there///////////
  $cl_base=cis_cl_baseline($current_date,$joined_raw,$late_permission,is_array($sql_lr) ? $sql_lr[0] : '');   // no staff_att_cl record = blank
  $m_available_cl='';                         // never the old 25 Aug adjustment below, never the CL reset opening
  if($cl_base['basis']!=='legacy')
  {
    $cl_reset_start='';                       // the baseline supersedes the optional CL reset for this call
    $cl_reset_pending=false;
  }

  $m_available_el=$sql_lr[1];
 
  $m_available_od=$sql_lr[2];
 
  if($late_permission['yearly_el']!='-1' && $m_available_el!='')
  {
  /*$m_el_current_month=date('m',strtotime($available_break));
  $m_el_current_year=date('Y',strtotime($available_break));
  $m_el_cl_month=date('Y-m',strtotime($available_break)).'-01';
  $m_el_aclose=date('m',strtotime($joined_date));
  $m_el_ac_close='-'.$aclose.'-01';
  if($m_el_current_month>=$m_el_aclose)
  $m_el_ac_close=$m_el_current_year.$m_el_ac_close;
  else
  $m_el_ac_close=($m_el_current_year-1).$m_el_ac_close;*/
  $date1 = new DateTime($available_break_el);
  $date2 = new DateTime($joined_date);
  $interval = $date1->diff($date2);

  $el_diff['y']=$interval->y;

  if($el_diff['y']>=1)
  //$m_el_available_el=$late_permission['yearly_el'] - $m_available_el;
$m_el_available_el = (float)$late_permission['yearly_el'] - (float)$m_available_el;
  if($m_el_available_el<=$available_el)
  $available_el=(float)$available_el-(float)$m_el_available_el;
 }


  ///////////Check Available modified CL & OD////////////////////
  if(strtotime($academic_start)<=strtotime($available_break))
  {
   
    if($late_permission['monthly_leave']!='-1' && $m_available_cl!='' && $cl_reset_start==='')   // (with the CL reset in effect the opening is used by the reset formula below)
    {
      $date1 = new DateTime($available_break);
      $date2 = new DateTime($academic_start);
      $interval = $date1->diff($date2);
      $available_cl=(((($cl_diff['m']) - (($interval->y*12) +  ($interval->m+1)))) * $late_permission['monthly_leave'])+$m_available_cl;
     
      //$result.='<br>'.$ac_close.'--'.$available_break;
      //$result.="<br>   difference " . $interval->m .':('.($cl_diff['m']).' - '.($interval->m+1).'*'.$late_permission['monthly_leave'].')+'.$m_available_cl;

    }
    if($late_permission['max_od']!='-1' && $m_available_od!='')
    {
      $available_od=$m_available_od;
    }
  }
  //$result.="<br> EL: $available_el CL: ".$available_cl.', OD: '.$available_od;
  //echo "<span style='display:none;'><br> EL: $available_el CL: ".$available_cl.', OD: '.$available_od.'</span>';







    if($except_date)
    $except_date=" AND req_date!='$except_date_from' ";
    else
    $except_date="";
    $leave_except_id="";
    $defaulter_except_id="";
    if($except_id[0])
    $leave_except_id=" AND request_id!='".$except_id[0]."' ";
    if($except_id[1])
    $defaulter_except_id=" AND request_id!='".$except_id[1]."' ";




    /*********El Calculated**************/
    if($available_el!='Unlimited'){
   // $sql_lr=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  sum(el_days) FROM att_leave_request_more WHERE del=1  AND req_date<='$cl_month_last'  AND staff_id='$st_id' AND status<=1 $except_date $leave_except_id"));
   $sql_lr=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  sum(el_days) FROM att_leave_request_more WHERE del=1   AND req_date>='$academic_start' AND req_date<='$cl_month_last'  AND staff_id='$st_id' AND status<=1 $except_date $leave_except_id"));
  
    //$sql_df=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT sum(el_days) FROM att_defaulter_more WHERE del=1  AND req_date<='$cl_month_last'  AND staff_id='$st_id' AND status<=1 $except_date $defaulter_except_id"));
    $sql_df=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT sum(el_days) FROM att_defaulter_more WHERE del=1  AND req_date>='$academic_start' AND req_date<='$cl_month_last'  AND staff_id='$st_id' AND status<=1 $except_date $defaulter_except_id"));
     
    $total_el=$sql_lr[0]+$sql_df[0]+0;
    //$available_el=$available_el-$total_el;
    $available_el = (float)$available_el - (float)$total_el;

    }

    /**********Off Calculated***********/
    if(strtotime($current_date)<strtotime($cl_month_last))
    $lr_date=$current_date;
    else
    $lr_date=$cl_month_last;
    $sql_df=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT sum(total_working) FROM staff_hroster WHERE del=1 AND from_date>='2026-08-21' AND off_cal=1 AND  to_date<='$lr_date' AND (staff_id='$st_id' OR staff_id LIKE '%,$st_id' OR staff_id LIKE '$st_id,%' OR staff_id LIKE '%,$st_id,%') "));
    $available_off=$sql_df[0];

    // OFF already used: every pending/approved OFF day, whatever its date. (Counting only days up to the end of this payroll month let an OFF
    // used in a LATER month be spent again on an earlier date.) The earned side above is unchanged.
    $sql_lr=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  sum(off_days) FROM att_leave_request_more WHERE del=1  AND staff_id='$st_id' AND status<=1 $except_date $leave_except_id"));
    $sql_df=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT sum(off_days) FROM att_defaulter_more WHERE del=1  AND staff_id='$st_id' AND status<=1 $except_date $defaulter_except_id"));
    $total_off=$sql_lr[0]+$sql_df[0]+0;
    $available_off=$available_off-$total_off;


  if($cl_reset_start!=='')
  {
    // new CL cycle: opening (blank = 0) + monthly CL for each payroll month STARTED after the reset month; CL taken is counted from the reset month start below
    $cl_reset_months=cis_cl_payroll_label($current_date,$late_permission['payroll_start'])-$cl_reset_label;
    $cl_reset_opening=is_numeric($m_available_cl)?(float)$m_available_cl:0;
    $available_cl=$cl_reset_opening+$cl_reset_months*(float)$late_permission['monthly_leave'];
  }
  if($cl_base['basis']!=='legacy')
  $available_cl=$cl_base['opening']+$cl_base['credits']*(float)$late_permission['monthly_leave'];
  $sql_lr=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT sum(cl_days), sum(od_days) FROM att_leave_request_more WHERE del=1 AND req_date>='$academic_start' AND req_date<='$cl_month_last' AND staff_id='$st_id' AND status<=1 $except_date $leave_except_id"));
  $sql_df=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT sum(cl_days), sum(od_days) FROM att_defaulter_more WHERE del=1 AND req_date>='$academic_start' AND req_date<='$cl_month_last' AND staff_id='$st_id' AND status<=1 $except_date $defaulter_except_id"));
  
  
  
  $total_cl=$sql_lr[0]+$sql_df[0]+0;
  $total_od=$sql_lr[1]+$sql_df[1]+0;     // OD keeps counting from the academic start whatever the CL reset does
  if($cl_reset_start!=='')
  {
    // CL only: pending + approved days dated from the reset month start (half days count as they are stored)
    $sql_lr_reset=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT sum(cl_days) FROM att_leave_request_more WHERE del=1 AND req_date>='$cl_reset_start' AND req_date<='$cl_month_last' AND staff_id='$st_id' AND status<=1 $except_date $leave_except_id"));
    $sql_df_reset=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT sum(cl_days) FROM att_defaulter_more WHERE del=1 AND req_date>='$cl_reset_start' AND req_date<='$cl_month_last' AND staff_id='$st_id' AND status<=1 $except_date $defaulter_except_id"));
    $total_cl=$sql_lr_reset[0]+$sql_df_reset[0]+0;
  }
  if($cl_base['basis']!=='legacy')
  {
    // CL only: pending + approved days the opening does not contain - dated after the opening date (a later joiner: from the joining day)
    $cl_from_sql=$cl_base['basis']==='joiner' ? "req_date>='".$cl_base['from']."'" : "req_date>'".$cl_base['after']."'";
    $sql_lr_base=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT sum(cl_days) FROM att_leave_request_more WHERE del=1 AND $cl_from_sql AND req_date<='$cl_month_last' AND staff_id='$st_id' AND status<=1 $except_date $leave_except_id"));
    $sql_df_base=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT sum(cl_days) FROM att_defaulter_more WHERE del=1 AND $cl_from_sql AND req_date<='$cl_month_last' AND staff_id='$st_id' AND status<=1 $except_date $defaulter_except_id"));
    $total_cl=$sql_lr_base[0]+$sql_df_base[0]+0;
  }
  if($available_cl!='Unlimited')
  $available_cl=$available_cl-$total_cl;
  if($available_od!='Unlimited')
  $available_od=$available_od-$total_od;
  
// echo "SELECT sum(cl_days), sum(od_days) FROM att_leave_request_more WHERE del=1 AND req_date>='$academic_start' AND req_date<='$cl_month_last' AND staff_id='$st_id' AND status<=1 $except_date $leave_except_id";



  $sql_lr=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT sum(cl_days), sum(el_days), sum(od_days), sum(off_days) FROM att_leave_request_more WHERE del=1 AND req_date>='$cl_month' AND req_date<='$cl_month_last' AND staff_id='$st_id' AND status<=1 $except_date $leave_except_id"));
  $sql_df=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT sum(cl_days), sum(el_days), sum(od_days), sum(off_days) FROM att_defaulter_more WHERE del=1 AND req_date>='$cl_month' AND req_date<='$cl_month_last' AND staff_id='$st_id' AND status<=1 $except_date $defaulter_except_id"));
  $m_total_cl=$sql_lr[0]+$sql_df[0]+0;
  $m_total_el=$sql_lr[1]+$sql_df[1]+0;
  $m_total_od=$sql_lr[2]+$sql_df[2]+0;
  $m_total_off=$sql_lr[3]+$sql_df[3]+0;



  if($available_cl<0)  $available_cl=0;
  if($available_el<0)  $available_el=0;
  if($available_od<0)  $available_od=0;
  if($available_off<0)  $available_off=0;

  $leave_details['a_cl']=$available_cl;
  $leave_details['a_el']=$available_el;
  $leave_details['a_od']=$available_od;
  $leave_details['a_off']=$available_off;

  $leave_details['m_cl']=$m_total_cl;
  $leave_details['m_el']=$m_total_el;
  $leave_details['m_od']=$m_total_od;
  $leave_details['m_off']=$m_total_off;
  $leave_details['cl_basis']=$cl_base['basis'];   // 'opening' | 'blank_opening' | 'invalid_opening' | 'joiner' | 'legacy' (legacy = the existing calculation)
//  $leave_details['temp']=$result;

  return $leave_details;
}


/*
 * The leave balance the Staff Portal dashboard and the Staff mobile API show - ONE calculation for both.
 * getAvailableLeave() is the only place the balance is computed (opening balance from staff_att_cl + monthly accrual - pending/approved leave,
 * status <= 1; rejected/cancelled leave never counts). This only adds the dashboard rule that used to be copied into
 * staff/dashboard.php and mobile_api/staff_leave.php: when the policy allows at most one CL a month (allow_leave=1, max_leave=1) the CL shown is
 * what is left of that one day. 'Unlimited' stays 'Unlimited' and is left out of the total.
 */
function getStaffLeaveBalance($st_id, $as_of, $late_permission)
{
    $al = getAvailableLeave($st_id, $as_of, $late_permission);
    $a_cl = $al['a_cl'];
    if($late_permission['o']['allow_leave']==1 && $late_permission['o']['max_leave']==1 && $a_cl!='Unlimited')
    {
        if($al['m_cl']>=1)
        $a_cl=0;
        else
        $a_cl=1-$al['m_cl'];
    }
    $total=0;
    foreach(array($a_cl,$al['a_el'],$al['a_od'],$al['a_off']) as $part)
    {
        if($part!='Unlimited')
        $total+=$part;
    }
    return array('a_cl'=>$a_cl,'a_el'=>$al['a_el'],'a_od'=>$al['a_od'],'a_off'=>$al['a_off'],
                 'm_cl'=>$al['m_cl'],'m_el'=>$al['m_el'],'m_od'=>$al['m_od'],'m_off'=>$al['m_off'],'total'=>$total);
}

/*
 * CIS_BATCH_ATTENDANCE feature flag.
 * 0 (default) = getAttendance() behaves exactly as the original
 *   per-staff-query implementation (getAttendance_original()).
 * 1 = getAttendance() prefetches date-level data once per att_date
 *   (cached in a static array for the lifetime of the request) and
 *   serves subsequent calls for the same date from that cache,
 *   eliminating the N+1 query pattern. Output is identical either way.
 * Callers are unaffected either way - no signature change.
 */
if (!defined('CIS_BATCH_ATTENDANCE')) {
    $__cis_batch_att_env = getenv('CIS_BATCH_ATTENDANCE');
    define('CIS_BATCH_ATTENDANCE', ($__cis_batch_att_env === '1') ? 1 : 0);
}

require_once __DIR__ . '/staff_attendance_batch_prefetch.php';

/*
 * Request-scoped memo of getAttendance(), OFF unless a caller turns it on with cis_attendance_memo(true) (only the Staff Attendance report endpoint,
 * teaching_staff_att_report_more.php, does). getAttendance() only reads, so within one request the same (employee, date, type, policy) always gives
 * the same answer, and that report asks for the same days twice (calDefaulterPending() and its day loop). Only a complete array result is kept;
 * exceptions are not caught here, so a failure is never cached. Nothing outlives the request (plain PHP static) and callers get a copy of the array.
 */
function cis_attendance_memo($set = null)
{
    static $on = false;
    if ($set !== null) $on = (bool)$set;
    return $on;
}

/*
 * Request-scoped fetch of an employee's staff_att_time rows (OFF unless a caller turns it on with cis_att_time_prefetch(true); only the two single-employee
 * attendance report endpoints do). getAttendance_original() asks the same table for the same employee once per DAY of the report, with only the date changing.
 * With the switch on, the employee's rows are read ONCE per request with the same del / staff-id predicate (so comma-separated ids, LIKE matching and collation are
 * still decided by the database) and the per-day conditions (from_date<=D AND to_date>=D, GROUP BY att_group ORDER BY att_group, GROUP_CONCAT(days)) are applied
 * here. Returns the same rows the per-day query returns: array(from_time, to_time, days) per att_group, ascending. Returns null (= run the original per-day
 * query) when the switch is off, the date is not a plain valid Y-m-d date, the prefetch failed, or the rows of one group disagree on from_time/to_time
 * (the original query would then pick an arbitrary row's times). Nothing outlives the request.
 */
function cis_att_time_prefetch($set = null)
{
    static $on = false;
    if ($set !== null) $on = (bool)$set;
    return $on;
}

function cis_att_time_rows($sid, $att_date, $staff_id_like)
{
    if (!cis_att_time_prefetch()) return null;
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string)$att_date, $dm) || !checkdate((int)$dm[2], (int)$dm[3], (int)$dm[1])) return null;
    static $cache = array();
    $key = $sid . '|' . $staff_id_like;
    if (!isset($cache[$key]))
    {
        $q = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.att_group, A.from_time, A.to_time, A.days, A.from_date, A.to_date FROM staff_att_time AS A WHERE A.del=1 $staff_id_like ORDER BY A.id ASC");
        if (!$q) return null;
        $rows = array();
        while (($r = mysqli_fetch_row($q)) !== null && $r !== false) $rows[] = $r;
        $cache[$key] = $rows;
    }
    $groups = array();
    foreach ($cache[$key] as $r)
    {
        if (!($r[4] <= $att_date && $r[5] >= $att_date)) continue;            // from_date<='D' AND to_date>='D' (Y-m-d strings order like the dates)
        $g = (int)$r[0];
        if (!isset($groups[$g])) $groups[$g] = array($r[1], $r[2], $r[3]);
        else
        {
            if ($groups[$g][0] !== $r[1] || $groups[$g][1] !== $r[2]) return null;   // ambiguous original result: let the database decide
            $groups[$g][2] .= ',' . $r[3];
        }
    }
    ksort($groups);
    return array_values($groups);
}

function getAttendance($sid,$staff_id,$att_date,$late_permission,$att_type='')
{
    if (cis_attendance_memo())
    {
        static $memo = array();
        $memo_key = $sid.'|'.$staff_id.'|'.$att_date.'|'.$att_type.'|'.md5(serialize($late_permission));
        if (isset($memo[$memo_key])) return $memo[$memo_key];
        $memo_result = getAttendance_uncached($sid,$staff_id,$att_date,$late_permission,$att_type);
        if (is_array($memo_result) && isset($memo_result['time'])) $memo[$memo_key] = $memo_result;
        return $memo_result;
    }
    return getAttendance_uncached($sid,$staff_id,$att_date,$late_permission,$att_type);
}

function getAttendance_uncached($sid,$staff_id,$att_date,$late_permission,$att_type='')
{
    if (!CIS_BATCH_ATTENDANCE) {
        return getAttendance_original($sid,$staff_id,$att_date,$late_permission,$att_type);
    }

    static $prefetch_cache = array();
    $prefetch_key = $att_date;
    if (!isset($prefetch_cache[$prefetch_key])) {
        $prefetch_cache[$prefetch_key] = cis_batch_prefetch_for_date($att_date);
    }

    return getAttendance_batched($sid,$staff_id,$att_date,$late_permission,$att_type,$prefetch_cache[$prefetch_key]);
}

function getAttendance_original($sid,$staff_id,$att_date,$late_permission,$att_type='')
{

    $igCache= new igCache;
    $cache_id=md5('pre_'.date('Ymd',strtotime($att_date)).'_'.$att_type);
    $cache_staff=$sid;
    $cache_date=strtotime(date('Y-m',strtotime($att_date)).'-01');
    $cache_data=array();
    $f_results=isset($cache_data[1]) ? $cache_data[1] : array();
    $change_flag=1;// $change_flag=0;
    /*$staff_id1=ltrim(substr($staff_id,1),'0');
    if(date('Y-m-d',strtotime($att_date))==date('Y-m-d') && $staff_id1<10)
    $change_flag=1;*/
  
    
    if(!$cache_data[0] || CACHE_REFRESH==1 || $change_flag==1)
    {
    
     $schedule_type=$late_permission['o']['day_type'];
    $schedule_working=1;
    if($schedule_type==1){
        $sql_check=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM staff_att_working WHERE del=1 AND att_date='$att_date' AND staff_id='$sid'"));
        if($sql_check==0)$schedule_working=0; 
    }
        
    $attendance_day=strtolower(date('l',strtotime($att_date)));
    $staff_id_like=" AND(A.staff_id='$sid' OR A.staff_id LIKE '$sid,%' OR A.staff_id LIKE '%,$sid' OR A.staff_id LIKE '%,$sid,%') ";
    $attendance_status=array('','','');
    $row_academic_aca=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT academic_events, comments, academic_category FROM  calendar_tb where  academic_date='$att_date'   AND del=1"));
  	$academic_events1 =$row_academic_aca['academic_events'];
  	$academic_comments =$row_academic_aca['comments']; 
  	$academic_category =$row_academic_aca['academic_category'];
    //$academic_events=strtolower(substr($academic_events1,0,7)); 
    $academic_events = strtolower(substr($academic_events1 ?? '', 0, 7));
    $category_contain=0;
    if($academic_category){
      $sql_staff=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT job_category FROM staff_profile_tb WHERE  id='$sid' ")); 
        $academic_category_array=explode(',,,',$academic_category);
        if(in_array($sql_staff[0],$academic_category_array)==true)
        $category_contain=1;
    }
    else 
        $category_contain=1;
        
         
    $academic_events_str='';
    if($academic_events=='holiday' && $category_contain==1)  
    {
      $academic_events_tmp=explode('-',$academic_events1);
      $academic_events_str=substr($academic_events_tmp[0],0,1);
      if($academic_events_tmp[1])
      $academic_events_str.=substr($academic_events_tmp[1],0,1);
    }


 

    $row_t_arrive=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT arrival_time FROM  staff_att_transport_tb where attendance_date='$att_date' AND(arrival_staff='$staff_id' OR arrival_staff LIKE '$staff_id,%' OR arrival_staff LIKE '%,$staff_id' OR arrival_staff LIKE '%,$staff_id,%') AND arrival_time!='00:00:00' AND del=1"));
    $row_t_departure=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT departure_time FROM  staff_att_transport_tb where attendance_date='$att_date' AND(departure_staff='$staff_id' OR departure_staff LIKE '$staff_id,%' OR departure_staff LIKE '%,$staff_id' OR departure_staff LIKE '%,$staff_id,%') AND departure_time!='00:00:00' AND del=1"));
    $trans_ftime=$trans_ttime='';
    if($row_t_arrive[0] && $row_t_arrive[0]!='00:00:00')
    $trans_ftime=$row_t_arrive[0];
    if($row_t_departure[0] && $row_t_departure[0]!='00:00:00')
    $trans_ttime=$row_t_departure[0];

    // ===== SPECIAL DAY OVERRIDE ENABLED - Active Integration =====
    $override_matched=0;
    @include_once("staff_special_day_override_more.php");
    if(function_exists('get_special_day_override')) {
      $special_day_timing = @get_special_day_override(date('Y-m-d', strtotime($att_date)));
      if($special_day_timing && isset($special_day_timing['in_time']) && isset($special_day_timing['out_time'])) {
        $attendance_status = array('W', $special_day_timing['in_time'], $special_day_timing['out_time']);
        $override_matched = 1;
      }
    }
    // ===== END SPECIAL DAY OVERRIDE =====

    if($override_matched==0) {
    try {
      $sql_ov = @mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.from_time, A.to_time, GROUP_CONCAT(A.days SEPARATOR ',') FROM staff_att_override AS A INNER JOIN staff_att_override_config AS B ON A.ref_id=B.id WHERE A.del=1 AND B.del=1 AND A.from_date<='$att_date' AND A.to_date>='$att_date' AND B.from_date<='$att_date' AND B.to_date>='$att_date' GROUP BY A.att_group ORDER BY A.att_group ASC");
      if($sql_ov && @mysqli_num_rows($sql_ov)>0)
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
    } catch (Exception $e) {
      // Table may not exist - skip this check
    }
    }
    if($override_matched==0)
    {
    // The day follows the holiday roster only when one of the person's own roster rows covers it (A.from_date..A.to_date), as the
    // roster times query below and the OFF credit (getAvailableLeave) already require. Checking only the roster window (B) made every
    // window day outside the person's rows "not scheduled" - e.g. a roster narrowed to 21-25 Oct inside a 26 Sep-25 Oct window
    // turned 26 Sep-20 Oct into days off instead of the person's normal schedule.
    $hr_row_check=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT B.id FROM staff_hroster AS A INNER JOIN staff_hroster_config AS B ON A.ref_id=B.id  WHERE A.del=1 $staff_id_like AND A.from_date<='$att_date' AND A.to_date>='$att_date' AND B.del=1 AND B.from_date<='$att_date' AND B.to_date>='$att_date'"));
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
            if($trans_ftime) $from_time=$trans_ftime;
            if($trans_ttime) $to_time=$trans_ttime;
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
    //else if($academic_events!='holiday' && $schedule_working==1) 
    else if((($academic_events=='working' && $category_contain==1) || ($academic_events=='holiday' && $category_contain==0))  && $schedule_working==1)
    {

      $hr_prefetched=cis_att_time_rows($sid,$att_date,$staff_id_like);   // null = the original per-day query (default); see cis_att_time_prefetch()
      if($hr_prefetched===null)
      $sql_hr=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.from_time, A.to_time, GROUP_CONCAT(A.days SEPARATOR ',') FROM staff_att_time AS A WHERE A.del=1 $staff_id_like AND A.from_date<='$att_date' AND A.to_date>='$att_date' GROUP BY A.att_group ORDER BY A.att_group ASC");


      if($hr_prefetched!==null ? count($hr_prefetched)>0 : mysqli_num_rows($sql_hr)>0)
      {
        $hstatus=0;
        while(($row_hr=($hr_prefetched!==null ? array_shift($hr_prefetched) : mysqli_fetch_array($sql_hr)))!=false)
        {
          $from_time=$row_hr[0];
          $to_time=$row_hr[1];
          $att_day_temp=$row_hr[2];
          $att_day_list=explode(',',strtolower($att_day_temp));
          if(in_array($attendance_day,$att_day_list)==true)
          {
            if($trans_ftime) $from_time=$trans_ftime;
            if($trans_ttime) $to_time=$trans_ttime;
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
    $matt_results=array();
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
        if($trans_ftime) $from_time=$trans_ftime;
        if($trans_ttime) $to_time=$trans_ttime;
        $attendance_status=array('W',$from_time,$to_time);
      }
      $att_results=getBiomericAtt($sid,$staff_id,$att_comp,$late_permission,$attendance_status);
      $m_flag=$att_results['m'];
      $e_flag=$att_results['e'];
      $total_days['m']=0.5;
      $total_days['e']=0.5;
      $matt_results=$total_days;
      $matt_results['tc']=$total_days['m']+$total_days['e'];
    }

    if(strtolower($att_type)!='actual'){
    $matt_results=array();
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
    $f_results['mpu']=$att_results['mpu'];
    $f_results['epu']=$att_results['epu'];
    $f_results['cmd']=$academic_comments;
    $f_results['time']=$attendance_status;
    $f_results['frmtime']=$from_time;
    $f_results['totime']=$to_time;
    $f_results['swork']=$matt_results;
    $f_results['h_str']=$academic_events_str;
    
    // $igCache->setkey($cache_staff, $cache_date, $cache_id,$f_results,$cache_data[0]);
    }
    if (!isset($f_results['s'])) $f_results['s'] = '';
    if (!isset($f_results['m'])) $f_results['m'] = '';
    if (!isset($f_results['e'])) $f_results['e'] = '';
    if (!isset($f_results['mt'])) $f_results['mt'] = '';
    if (!isset($f_results['et'])) $f_results['et'] = '';
    return $f_results;
}

function getBiomericAtt($sid,$staff_id,$att_date,$late_permission,$attendance_time)
{
  $mor_start_att_time=$attendance_time[1];
  $eve_end_att_time=$attendance_time[2];
  $mor_start_att_str=t_to_n($attendance_time[1]);
  $eve_end_att_str=t_to_n($attendance_time[2]);
  $total_att_str=$eve_end_att_str-$mor_start_att_str;

  $bio_id='';
  $sql_bio=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT staff_bio_id FROM staff_profile_tb WHERE id='$sid' LIMIT 1"));
  if($sql_bio[0]) $bio_id=$sql_bio[0];

  $staff_id1='0'.$staff_id;
  $bio_id1='0'.$bio_id;
  $m_flag='';
  $e_flag='';
  $bio_results['mt']='';
  $bio_results['et']='';
  $bio_results['mpu']='';
  $bio_results['epu']='';
  if($total_att_str>0)
  {
    $half_att_str=$total_att_str/2;
    $mor_end_att_str=$eve_start_att_str=$eve_end_att_str-$half_att_str;

    $m_start_date_time=$att_date.' '.$mor_start_att_time;
    //$e_start_date_time=$att_date.' '.n_to_t($eve_start_att_str);
  //  $e_end_date_time=$att_date.' '.$eve_end_att_time;

    $from_att_punch='';
    $to_att_punch='';
    $from_att_punch_flag='';
    $to_att_punch_flag='';
    $session1_id='';
    $tbl_name='punchtimedetails_'.date('Y',strtotime($att_date)).ceil(date('m',strtotime($att_date))/4);
    $sql_att_s1_in=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id,p_date,flag FROM $tbl_name where (tktno='$bio_id' OR tktno='$bio_id1') AND p_date LIKE '$att_date%' ORDER BY p_date ASC LIMIT 0,1");
    $total_s1_in=mysqli_num_rows($sql_att_s1_in);
    if($total_s1_in>0)
    {
      $row_att=mysqli_fetch_array($sql_att_s1_in);
      $session1_id=$row_att[0];
      $from_att_punch=$row_att[1];
      $from_att_punch_flag=$row_att[2];
    }
    if($session1_id)
    {
      $fatt_str=strtotime($from_att_punch)+600;
      $fatt_str=date('Y-m-d H:i:s', $fatt_str);
    $sql_att_s1_out=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT p_date,flag FROM $tbl_name where (tktno='$bio_id' OR tktno='$bio_id1') AND id!='$session1_id' AND p_date LIKE '$att_date%' AND p_date>='$fatt_str' ORDER BY p_date DESC LIMIT 0,1");
      $total_s1_out=mysqli_num_rows($sql_att_s1_out);
      if($total_s1_out>0)
      {
        $row_att=mysqli_fetch_array($sql_att_s1_out);
        $to_att_punch=$row_att[0];
        $to_att_punch_flag=$row_att[1];
      }
    }
    $grace_time=0;$ffdate=date('Y-m-d',strtotime($from_att_punch));
    $pyid=$late_permission['pyid'];
    $sql_grace="SELECT grace_time FROM basic_setup_payroll_graceperiod WHERE del=1 AND from_date<='$ffdate' AND to_date>='$ffdate' AND (`payroll_id` LIKE '$pyid,%' OR `payroll_id` LIKE '%,$pyid,%' OR `payroll_id` LIKE '%,$pyid' OR `payroll_id` = '$pyid' ) order by from_date DESC";
    $result_grace = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_grace);
    $rows_grace = mysqli_fetch_array($result_grace);
    $grace_time=$rows_grace['grace_time']*60;
    
    
    $mor_start_att_str=$mor_start_att_str+$grace_time;

  if($from_att_punch && $to_att_punch)
    {
    $from_att_punch_str=t_to_n(date('H:i:s',strtotime($from_att_punch)));
    $to_att_punch_str=t_to_n(date('H:i:s',strtotime($to_att_punch)));
    
  ////  echo  $from_att_punch_str.' && '.$mor_start_att_str.'<br>';
    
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
  if($from_att_punch){
  $bio_results['mt']=date('h:i a',strtotime($from_att_punch));
  $bio_results['mpu']=$from_att_punch_flag;
  }
  if($to_att_punch){
  $bio_results['et']=date('h:i a',strtotime($to_att_punch));
  $bio_results['epu']=$to_att_punch_flag;
  }
  //n_to_t($from_att_punch_str).'__'.$mor_start_att_time.'--'.n_to_t($to_att_punch_str).'__'.$eve_end_att_time;

// $result[0]=$attendance_time[1].'__'. $attendance_time[2].'__'.$total_att_str."--".$from_att_punch.'__'.$to_att_punch." SELECT p_date FROM $tbl_name where (tktno='$staff_id' OR tktno='$staff_id1') AND DATE(p_date)='$att_date' AND (flag='Admin Block' OR flag='Clinical Block' OR flag='adm off' OR flag='Admin Office') ORDER BY p_date ASC";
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
  $m_flag='pe';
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

function call_attendance_flag($m_flag,$e_flag)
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
        $flag= 'l';
        break;
    case 'pe':
    $flag= '/';
    break;
    case 'la':
        $flag ='/';
        break;
    case 'H':
        $flag ='h';
        break;
    case 'h':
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
        $flag.= 'l';
        break;
    case 'pe':
        $flag.= '\\';
        break;
    case 'la':
        $flag.="\\";
        break;
    case 'H':
        $flag.='h';
        break;
    case 'h':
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
    else if($flag=='ll')
    $flag='l';
    else if($flag=='lala')
    $flag='la';
    else if($flag=='pp')
    $flag='p';
    else if($flag=='hh')
    $flag='h';
    else if($flag=='--')
    $flag='-';

    return $flag;
}


function modifiedAttendance($st_id,$staff_id,$att_current_date,$late_permission,$attendance_status1,$rtype=0)
{
    
    $igCache= new igCache;
    $cache_id=md5('post_'.date('Ymd',strtotime($att_current_date)).'_'.$rtype);
    $cache_staff=$st_id;
    $cache_date=strtotime(date('Y-m',strtotime($att_current_date)).'-01');
    // $cache_data=$igCache->getkey($cache_staff, $cache_date, $cache_id);  cache get remove
    $final_attendance_status=$cache_data[1]; 
    
     
       
    $change_flag=1;// $change_flag=0;
   /* $staff_id1=ltrim(substr($staff_id,1),'0');
    if(date('Y-m-d',strtotime($att_current_date))==date('Y-m-d') && $staff_id1<10)
    $change_flag=1; */
  
    if(!$cache_data[0] || CACHE_REFRESH==1 || $change_flag==1)
    {
        
  $color_flag=array(
    'a_a' => '#61A300', 'a_p' => '#E73400',
    'le_a' => '#61A300', 'le_p' => '#FE9700',
    'p_a' => '#61A300', 'p_p' => '#FE9700',
    'h_a' => '#61A300', 'h_p' => '#E73400',
    'la_a' => '#230BBF', 'la_p' => '#3341FF',
    'pe_a' => '#AD2589', 'pe_p' => '#D2259F'
  );
  $leave_type_list=array('a' => 'Ab', 'la' => 'La', 'pe'=>'Pe', 'p' =>'Pr', 'le' =>'Le', 'cl' =>'CL', 'od' => 'OD', 'el' =>'EL', 'lop' =>'LOP', 'off' =>'OFF', 'h' =>'H');
  $status_search=' AND status <=1';
  if($rtype==1)
  $status_search=' AND status =1';
  // The staff-facing views ($rtype 0) also list requests that are still PENDING. An On-Duty (OD) request is read as Present ('p') and an OFF request
  // as a day off ('h'), so a pending OD or OFF would turn an absent day into Present / an OFF day before anybody approved it. Only an APPROVED OD or
  // OFF may overlay the day; leave / LOP keep their existing (pending-coloured) display. Admin reports and payroll ($rtype 1) already read approved
  // requests only.
  $status_search_od=$status_search;
  $status_search_od_df=$status_search;
  if($rtype!=1)
  {
    $status_search_od.=" AND (status=1 OR LOWER(COALESCE(m_att,'')) NOT IN ('od','off'))";
    $status_search_od_df.=" AND (status=1 OR (LOWER(COALESCE(m_att,'')) NOT IN ('od','off') AND LOWER(COALESCE(e_att,'')) NOT IN ('od','off')))";
  }

  $lp_details=array();
  if( strtolower($attendance_status1['m'])=='la')
  {
  $lp_details['m'][0]='la';
  $lp_details['m'][1]="la_p";
  $lp_details['m'][2]="Unauthorized";
  $lp_details['m'][3]=$attendance_status1['mt'];
  }
  else if( strtolower($attendance_status1['m'])=='pe')
  {
  $lp_details['m'][0]='pe';
  $lp_details['m'][1]="pe_p";
  $lp_details['m'][2]="Unauthorized";
  $lp_details['m'][3]=$attendance_status1['mt'];
  }
  else if( strtolower($attendance_status1['m'])=='a' )
  {
  $lp_details['m'][0]='a';
  $lp_details['m'][1]="a_p";
  $lp_details['m'][2]="Unauthorized";
  $lp_details['m'][3]="";
  }
  if( strtolower($attendance_status1['e'])=='la')
  {
  $lp_details['e'][0]='la';
  $lp_details['e'][1]="la_p";
  $lp_details['e'][2]="Unauthorized";
  $lp_details['e'][3]=$attendance_status1['et'];
  }
  else if( strtolower($attendance_status1['e'])=='pe')
  {
  $lp_details['e'][0]='pe';
  $lp_details['e'][1]="pe_p";
  $lp_details['e'][2]="Unauthorized";
  $lp_details['e'][3]=$attendance_status1['et'];
  }
  else if( strtolower($attendance_status1['e'])=='a' )
  {
  $lp_details['e'][0]='a';
  $lp_details['e'][1]="a_p";
  $lp_details['e'][2]="Unauthorized";
  $lp_details['e'][3]="";
  }
  $att_actual['m']=$attendance_status1['m'];
  $att_actual['e']=$attendance_status1['e'];


  $leave_att_status=array();
  $defaulter_att_status=array();
  $permission_att_status=array();
 // echo $att_current_date." : ";
  $day_ftime=$attendance_status1['time'][1];
  $day_ttime=$attendance_status1['time'][2];
  $matt_results=array();
  $day_from_time=$day_to_time=0;
  if($day_ftime)
  $day_from_time=t_to_n($day_ftime);
  if($day_ttime)
  $day_to_time=t_to_n($day_ttime);
  ///////////////////////Get Leave Applied Details////////////////////////
  $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT r_session, m_att, status  FROM att_leave_request_more WHERE del=1 AND req_date='$att_current_date' AND staff_id='$st_id' AND (r_session='fullday' OR r_session='forenoon') $status_search_od");
  if(mysqli_num_rows($sql_l)>0)
  {
  $row_1=mysqli_fetch_array($sql_l);
  $l_r_session=$row_1['r_session'];
  $leave_opt=$row_1['m_att'];
  $leave_status=$row_1['status'];
  if(strtolower($leave_opt)=='lop')
  $lopt='a';
  else if(strtolower($leave_opt)=='od')
  $lopt='p';
  else if(strtolower($leave_opt)=='off')
  $lopt='h';
  else
  $lopt='le';
  $lstus='p';
  if($leave_status=='1')
  $lstus='a';

  if($l_r_session=='fullday')
  {
    $leave_att_status['m']=$lopt;
    $leave_att_status['e']=$lopt;

    $leave_att_status['ms'][0]=strtolower($leave_opt);
    $leave_att_status['ms'][1]=$lopt.'_'.$lstus;
    $leave_att_status['ms'][2]="";
    $leave_att_status['ms'][3]="";
    $leave_att_status['es'][0]=strtolower($leave_opt);
    $leave_att_status['es'][1]=$lopt.'_'.$lstus;
    $leave_att_status['es'][2]="";
    $leave_att_status['es'][3]="";
  }
  else if($l_r_session=='forenoon')
  {
    $leave_att_status['m']=$lopt;
    $leave_att_status['ms'][0]=strtolower($leave_opt);
    $leave_att_status['ms'][1]=$lopt.'_'.$lstus;
    $leave_att_status['ms'][2]="";
    $leave_att_status['ms'][3]="";
  }
  }
  $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT r_session, m_att, status  FROM att_leave_request_more WHERE del=1 AND req_date='$att_current_date' AND staff_id='$st_id' AND (r_session='fullday' OR r_session='afternoon') $status_search_od");
  if(mysqli_num_rows($sql_l)>0)
  {
  $row_1=mysqli_fetch_array($sql_l);
  $l_r_session=$row_1['r_session'];
  $leave_opt=$row_1['m_att'];
  $leave_status=$row_1['status'];
  if(strtolower($leave_opt)=='lop')
  $lopt='a';
  else if(strtolower($leave_opt)=='od')
  $lopt='p';
  else if(strtolower($leave_opt)=='off')
  $lopt='h';
  else
  $lopt='le';
  $lstus='p';
  if($leave_status=='1')
  $lstus='a';

  if($l_r_session=='fullday')
  {
    if($leave_att_status['m']=='')
    {
    $leave_att_status['m']=$lopt;
    $leave_att_status['ms'][0]=strtolower($leave_opt);
    $leave_att_status['ms'][1]=$lopt.'_'.$lstus;
    $leave_att_status['ms'][2]="";
    $leave_att_status['ms'][3]="";
    }
    if($leave_att_status['e']=='')
    {
    $leave_att_status['e']=$lopt;
    $leave_att_status['es'][0]=strtolower($leave_opt);
    $leave_att_status['es'][1]=$lopt.'_'.$lstus;
    $leave_att_status['es'][2]="";
    $leave_att_status['es'][3]="";
    }
  }
  else if($l_r_session=='afternoon' && $leave_att_status['e']=='')
  {
    $leave_att_status['e']=$lopt;
    $leave_att_status['es'][0]=strtolower($leave_opt);
    $leave_att_status['es'][1]=$lopt.'_'.$lstus;
    $leave_att_status['es'][2]="";
    $leave_att_status['es'][3]="";
  }
  }
  ///////////////////////Get Defaulter Applied Details////////////////////////
  $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT r_session, m_att, e_att, status  FROM att_defaulter_more WHERE del=1 AND req_date='$att_current_date' AND staff_id='$st_id' AND (r_session='fullday' OR r_session='forenoon') $status_search_od_df");
  if(mysqli_num_rows($sql_l)>0)
  {

  $row_1=mysqli_fetch_array($sql_l);
  $l_r_session=$row_1['r_session'];
  $leave_opt=$row_1['m_att'];
  $leave_opt1=$row_1['e_att'];
  $leave_status=$row_1['status'];
  $lptime=$lptime1='';
  if(strtolower($leave_opt)=='lop')
  $mopt='a';
  else if(strtolower($leave_opt)=='od')
  $mopt='p';
  else if(strtolower($leave_opt)=='off')
  $mopt='h';
  else if(strtolower($leave_opt)=='h')
  $mopt='h';
  else if(strtolower($leave_opt)=='cl' || strtolower($leave_opt)=='el')
  $mopt='le';
  else
  {
  $mopt=$leave_opt;
  $lptime=$attendance_status1['mt'];
  }
  if(strtolower($leave_opt1)=='lop')
  $eopt='a';
  else if(strtolower($leave_opt1)=='od')
  $eopt='p';
  else if(strtolower($leave_opt1)=='off')
  $eopt='h';
  else if(strtolower($leave_opt1)=='h')
  $eopt='h';
  else if(strtolower($leave_opt1)=='cl' || strtolower($leave_opt1)=='el')
  $eopt='le';
  else
  {
  $eopt=$leave_opt1;
  $lptime1=$attendance_status1['et'];
  }
  $lstus='p';
  if($leave_status=='1')
  $lstus='a';


  if($l_r_session=='fullday')
  {
    $defaulter_att_status['m']=$mopt;
    $defaulter_att_status['e']=$eopt;

    $defaulter_att_status['ms'][0]=strtolower($leave_opt);
    $defaulter_att_status['ms'][1]=$mopt.'_'.$lstus;
    $defaulter_att_status['ms'][2]="Unauthorized";
    $defaulter_att_status['ms'][3]=$lptime;
    $defaulter_att_status['es'][0]=strtolower($leave_opt1);
    $defaulter_att_status['es'][1]=$eopt.'_'.$lstus;
    $defaulter_att_status['es'][2]="Unauthorized";
    $defaulter_att_status['es'][3]=$lptime1;
  }
  else if($l_r_session=='forenoon')
  {
    $defaulter_att_status['m']=$mopt;

    $defaulter_att_status['ms'][0]=strtolower($leave_opt);
    $defaulter_att_status['ms'][1]=$mopt.'_'.$lstus;
    $defaulter_att_status['ms'][2]="Unauthorized";
    $defaulter_att_status['ms'][3]=$lptime;
  }
  }
  $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT r_session, m_att, e_att, status  FROM att_defaulter_more WHERE del=1 AND req_date='$att_current_date' AND staff_id='$st_id' AND (r_session='fullday' OR r_session='afternoon') $status_search_od_df");
  if(mysqli_num_rows($sql_l)>0)
  {
  $row_1=mysqli_fetch_array($sql_l);
  $l_r_session=$row_1['r_session'];
  $leave_opt=$row_1['m_att'];
  $leave_opt1=$row_1['e_att'];
  $leave_status=$row_1['status'];
  $lptime=$lptime1='';
  if(strtolower($leave_opt)=='lop')
  $mopt='a';
  else if(strtolower($leave_opt)=='od')
  $mopt='p';
  else if(strtolower($leave_opt)=='off')
  $mopt='h';
  else if(strtolower($leave_opt)=='h')
  $mopt='h';
  else if(strtolower($leave_opt)=='cl' || strtolower($leave_opt)=='el')
  $mopt='le';
  else{
  $mopt=$leave_opt;
  $lptime=$attendance_status1['mt'];
  }
  if(strtolower($leave_opt1)=='lop')
  $eopt='a';
  else if(strtolower($leave_opt1)=='od')
  $eopt='p';
  else if(strtolower($leave_opt1)=='off')
  $eopt='h';
  else if(strtolower($leave_opt1)=='h')
  $eopt='h';
  else if(strtolower($leave_opt1)=='cl' || strtolower($leave_opt1)=='el')
  $eopt='le';
  else
  {
  $eopt=$leave_opt1;
  $lptime1=$attendance_status1['et'];
  }
  $lstus='p';
  if($leave_status=='1')
  $lstus='a';




  if($l_r_session=='fullday')
  {
    if($defaulter_att_status['m']=='')
    {
      $defaulter_att_status['m']=$mopt;
      $defaulter_att_status['ms'][0]=strtolower($leave_opt);
      $defaulter_att_status['ms'][1]=$mopt.'_'.$lstus;
      $defaulter_att_status['ms'][2]="Unauthorized";
      $defaulter_att_status['ms'][3]=$lptime;
    }
    if($defaulter_att_status['e']=='')
    {
    $defaulter_att_status['e']=$eopt;

    $defaulter_att_status['es'][0]=strtolower($leave_opt1);
    $defaulter_att_status['es'][1]=$eopt.'_'.$lstus;
    $defaulter_att_status['es'][2]="Unauthorized";
    $defaulter_att_status['es'][3]=$lptime1;
    }
  }
  else if($l_r_session=='afternoon')
  {
    if($defaulter_att_status['e']=='')
    {
    $defaulter_att_status['e']=$eopt;

    $defaulter_att_status['es'][0]=strtolower($leave_opt1);
    $defaulter_att_status['es'][1]=$eopt.'_'.$lstus;
    $defaulter_att_status['es'][2]="Unauthorized";
    $defaulter_att_status['es'][3]=$lptime1;
    }
  }
  }
  ///////////////////////Get Permission Applied Details////////////////////////
  $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT from_date, to_date, status  FROM att_permission_request WHERE del=1 AND DATE(from_date)='$att_current_date' AND DATE(to_date)='$att_current_date' AND staff_id='$st_id'  $status_search");
  if(mysqli_num_rows($sql_l)>0)
  {
   while(($row_1=mysqli_fetch_array($sql_l))!=false){
    $l_from_date=$row_1['from_date'];
    $l_to_date=$row_1['to_date'];
    $leave_status=$row_1['status'];
    $l_f_time=t_to_n(date('H:i:s',strtotime($l_from_date)));
    $l_t_time=t_to_n(date('H:i:s',strtotime($l_to_date)));
    $date_str=date('h:i a',strtotime($l_from_date)).' to '.date('h:i a',strtotime($l_to_date));
    $lstus='p';
    if($leave_status=='1')
    $lstus='a';
    if($leave_status==1)
    $status_txt='Approved';
    else
    $status_txt='Applied';

    if($day_from_time>0 && $day_to_time>0 && $day_from_time>=$l_f_time && $day_to_time<=$l_t_time)
    {
      $permission_att_status['f']=1;
      $permission_att_status['m']='p';
      $permission_att_status['e']='p';

      $permission_att_status['ms'][0]='pe';
      $permission_att_status['ms'][1]='p_'.$lstus;
      $permission_att_status['ms'][2]="";
      $permission_att_status['ms'][3]=$date_str;

      $permission_att_status['es'][0]='pe';
      $permission_att_status['es'][1]='p_'.$lstus;
      $permission_att_status['es'][2]="";
      $permission_att_status['es'][3]=$date_str;
    }
    else if($day_from_time>0 && $day_from_time>=$l_f_time && $day_from_time<=$l_t_time)
    {
      $permission_att_status['m']='pe';

      $permission_att_status['ms'][0]='pe';
      $permission_att_status['ms'][1]='pe_'.$lstus;
      $permission_att_status['ms'][2]="";
      $permission_att_status['ms'][3]=$date_str;
    }
    else if($day_to_time>0 && $day_to_time>=$l_f_time && $day_to_time<=$l_t_time)
    {
      $permission_att_status['e']='pe';

      $permission_att_status['es'][0]='pe';
      $permission_att_status['es'][1]='pe_'.$lstus;
      $permission_att_status['es'][2]="";
      $permission_att_status['es'][3]=$date_str;
    }
    else if($permission_att_status['f']!=1) {
      $permission_att_status['i']+=1;
      $at_clr=$color_flag['pe_'.$lstus];
      $permission_att_status['gs'].='<span style="color:'.$at_clr.'">Authorized: Pe '.$date_str.' ('.$status_txt.')</span>, ';
      $permission_att_status['gs1'].='Pe, ';
    }
  }
  }


 // print_r($attendance_status1); echo '<br>';
  //print_r($leave_att_status); echo '<br>';
  //print_r($defaulter_att_status); echo '<br>';
  $attendance_status1['pe']=($permission_att_status['f']+$permission_att_status['i']+0);
  if($leave_att_status['m'])
  {
    $attendance_status1['m']=$leave_att_status['m'];
    $matt_results['m']=0.5;
    $lp_details['m']=$leave_att_status['ms'];
    $attendance_status1['msrc']='lr';
  }
  else {
    if($defaulter_att_status['m']){
      $matt_results['m']=0.5;
      $attendance_status1['m']=$defaulter_att_status['m'];
      $lp_details['m']=$defaulter_att_status['ms'];
      $attendance_status1['msrc']='dr';
    }
    if($attendance_status1['m']!='p' && $attendance_status1['m']!='le' && $permission_att_status['m'])
    {
      $matt_results['m']=0.5;
      $attendance_status1['m']=$permission_att_status['m'];
      $lp_details['m']=$permission_att_status['ms'];
      $attendance_status1['msrc']='pr';
    }

  }
  if($leave_att_status['e'])
  {
     $matt_results['e']=0.5;
     $attendance_status1['e']=$leave_att_status['e'];
     $lp_details['e']=$leave_att_status['es'];
     $attendance_status1['esrc']='lr';
  }
  else {
    if($defaulter_att_status['e'])
    {
        $matt_results['e']=0.5;
        $attendance_status1['e']=$defaulter_att_status['e'];
        $lp_details['e']=$defaulter_att_status['es'];
        $attendance_status1['esrc']='dr';
    }
    if($attendance_status1['e']!='p' && $attendance_status1['e']!='le' && $permission_att_status['e'])
    {
        $matt_results['e']=0.5;
        $attendance_status1['e']=$permission_att_status['e'];
        $lp_details['e']=$permission_att_status['es'];
        $attendance_status1['esrc']='pr';
    }
  }
  $att_total=0;
  if($attendance_status1['m']!='h')
  $att_total+=$matt_results['m'];
  if($attendance_status1['e']!='h')
  $att_total+=$matt_results['e'];
  if($attendance_status1['m']=='h' && $attendance_status1['e']=='h')
     $attendance_status1['total']=0;
  else if($att_total>0)
  {
     $attendance_status1['total']=$att_total;
     $attendance_status1['s']='W';
  }
  $att_info=$permission_att_status['gs'];
  $att_info1=$permission_att_status['gs1'];
  $leave_opt_info=array();
  if($lp_details['m'][0]==$lp_details['e'][0] &&
     $lp_details['m'][1]==$lp_details['e'][1] &&
     $lp_details['m'][2]==$lp_details['e'][2] &&
     $lp_details['m'][3]==$lp_details['e'][3] &&
     $lp_details['m'][0]){
  $at_clr=$color_flag[$lp_details['m'][1]];
  $at_lvopt=$leave_type_list[$lp_details['m'][0]];
  if(substr($lp_details['m'][1],-1)=='a')
  $lp_details['m'][3].=' (Approved)';
  $att_info.='<span style="color:'.$at_clr.'">'.($lp_details['m'][2]?$lp_details['m'][2].': ':'').$at_lvopt.($lp_details['m'][3]?' - '.$lp_details['m'][3]:'').'</span>, ';
  $att_info1.=$at_lvopt.', ';
  $leave_opt_info['m']=$lp_details['m'][0];
  $leave_opt_info['e']=$lp_details['m'][0];
  }
  else {
    if($lp_details['m'][0]){
   $at_clr=$color_flag[$lp_details['m'][1]];
   $at_lvopt=$leave_type_list[$lp_details['m'][0]];
   if(substr($lp_details['m'][1],-1)=='a')
   $lp_details['m'][3].=' (Approved)';
   $att_info.='<span style="color:'.$at_clr.'">'.($lp_details['m'][2]?$lp_details['m'][2].': ':'').'FN: '.$at_lvopt.($lp_details['m'][3]?' - '.$lp_details['m'][3]:'').'</span>, ';
   $att_info1.="FN:".$at_lvopt.', ';
   $leave_opt_info['m']=$lp_details['m'][0];
   }
     if($lp_details['e'][0]){
    $at_clr=$color_flag[$lp_details['e'][1]];
    $at_lvopt=$leave_type_list[$lp_details['e'][0]];
    if(substr($lp_details['e'][1],-1)=='a')
    $lp_details['e'][3].=' (Approved)';
    $att_info.='<span style="color:'.$at_clr.'">'.($lp_details['e'][2]?$lp_details['e'][2].': ':'').'AN: '.$at_lvopt.($lp_details['e'][3]?' - '.$lp_details['e'][3]:'').'</span>, ';
    $att_info1.="AN:".$at_lvopt.', ';
    $leave_opt_info['e']=$lp_details['e'][0];
    }
  }
  if($att_info)
  {
  $att_info=substr($att_info,0,-2);
  $att_info1=substr($att_info1,0,-2);
  $attendance_status1['minfo']=$att_info;
  $attendance_status1['msinfo']=$att_info1;
  }
  $attendance_status1['attopt']=$leave_opt_info;
$final_attendance_status=$attendance_status1; 
//$igCache->setkey($cache_staff, $cache_date, $cache_id,$attendance_status1,$cache_data[0]);
 
    }

 // print_r($attendance_status1); echo '<br><br>';

  return $final_attendance_status;

}

function calDefaulterPending($st_id,$staff_id,$late_permission,$from_date,$to_date,$astatus=1){
           $att_from_date=strtotime($from_date.'-10 day');
           $att_to_date=strtotime($to_date);
           $att_current_date=date('Y-m-d',$att_from_date);
           $counter=0;
           $previous_attendance_status='';
           $att_satus=array();
           $att_defaulter=array();
           $working_day=array();
           $lop_day=array();
           if($astatus==1)
           $status_string=" AND status=1 ";
           else
           $status_string=" AND status<=1 ";

           $last_working_day=date('Y-m-d',$att_from_date);
           for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
           {
             $att_current_date=date('Y-m-d',$m);
             $attendance_status=getAttendance($st_id,$staff_id,$att_current_date,$late_permission);

             $pflag=array();
             $row_l=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM att_leave_request_more WHERE del=1 AND req_date='$att_current_date' AND staff_id='$st_id' AND (r_session='fullday' OR r_session='forenoon') $status_string"));
             if($row_l>0)
             {
               $pflag['m']=1;
               $attendance_status['m']='le';
             }
             $row_l=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM att_leave_request_more WHERE del=1 AND req_date='$att_current_date' AND staff_id='$st_id' AND (r_session='fullday' OR r_session='afternoon') $status_string"));
             if($row_l>0)
             {
               $pflag['e']=1;
               $attendance_status['e']='le';
             }
             $day_ftime=$attendance_status['time'][1];
             $day_ttime=$attendance_status['time'][2];
             if($day_ftime && $day_ttime)
             {
             $day_from_time=$day_to_time=0;
             if($day_ftime)
             $day_from_time=t_to_n($day_ftime);
             if($day_ttime)
             $day_to_time=t_to_n($day_ttime);
             $permission_att_status=array();
               $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT from_date, to_date, status  FROM att_permission_request WHERE del=1 AND DATE(from_date)='$att_current_date' AND DATE(to_date)='$att_current_date' AND staff_id='$st_id' $status_string");
               if(mysqli_num_rows($sql_l)>0)
               {
                while(($row_1=mysqli_fetch_array($sql_l))!=false){
                 $l_from_date=$row_1['from_date'];
                 $l_to_date=$row_1['to_date'];
                 $l_f_time=t_to_n(date('H:i:s',strtotime($l_from_date)));
                 $l_t_time=t_to_n(date('H:i:s',strtotime($l_to_date)));
                 if($day_from_time>0 && $day_to_time>0 && $day_from_time>=$l_f_time && $day_to_time<=$l_t_time)
                 {
                   $permission_att_status['m']='p';
                   $permission_att_status['e']='p';
                 }
                 else if($day_from_time>0 && $day_from_time>=$l_f_time && $day_from_time<=$l_t_time)
                 {
                   $permission_att_status['m']='p';
                 }
                 else if($day_to_time>0 && $day_to_time>=$l_f_time && $day_to_time<=$l_t_time)
                 {
                   $permission_att_status['e']='p';
                 }
               }
               }
               if($pflag['m']!=1 && $permission_att_status['m'])
               $attendance_status['m']='p';
               if($pflag['e']!=1 && $permission_att_status['e'])
               $attendance_status['e']='p';
             }

             if(strtolower($attendance_status['s'])!='h')
             {
               if($att_to_date!=$m)
               $working_day[]=$m;

               if(strtolower($attendance_status['m'])==$previous_attendance_status)
               {
               $att_satus['to']['date']=$att_current_date;
               $att_satus['to']['session']='FN';
               }
               else {
                 $att_defaulter[]=$att_satus;
                 $previous_attendance_status=strtolower($attendance_status['m']);
                 $att_satus['from']['date']=$att_current_date;
                 $att_satus['from']['session']='FN';
                 $att_satus['type']=$previous_attendance_status;

                 $att_satus['to']['date']=$att_current_date;
                 $att_satus['to']['session']='FN';
               }
               if(strtolower($attendance_status['e'])==$previous_attendance_status)
               {
               $att_satus['to']['date']=$att_current_date;
               $att_satus['to']['session']='AN';
               }
               else {
                 $att_defaulter[]=$att_satus;
                 $previous_attendance_status=strtolower($attendance_status['e']);
                 $att_satus['from']['date']=$att_current_date;
                 $att_satus['from']['session']='AN';
                 $att_satus['type']=$previous_attendance_status;

                 $att_satus['to']['date']=$att_current_date;
                 $att_satus['to']['session']='AN';
               }
             }

           }
           if(sizeof($working_day)>0){
               $att_defaulter[]=$att_satus;
           rsort($working_day);
           $lpday=$late_permission['defaulter_apply']-1;
           if($lpday>=0)
           $wdate=$working_day[$lpday];
           if($wdate)
           $last_working_day=date('Y-m-d',$wdate);
           }
            // return $att_defaulter;
           foreach($att_defaulter as $a_satus)
           {if(sizeof($a_satus)>1)
             {
             if(strtotime($a_satus['to']['date'])>=strtotime($last_working_day))
             {
               if($a_satus['type']=='a'){
               $de_fdate=$a_satus['from']['date'];
               $de_tdate=$a_satus['to']['date'];
               $de_fsession=$a_satus['from']['session'];
               $de_tsession=$a_satus['to']['session'];
               $row_request= mysqli_fetch_array( mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, status FROM att_defaulter WHERE del=1 AND staff_id='".$st_id."' AND from_date='".$de_fdate."'  AND to_date='".$de_tdate."' AND f_session='".$de_fsession."'AND leave_type='".$a_satus['type']."' $status_string "));
               if($row_request[0]==''){

                 $de_from_date=strtotime($de_fdate);
                 $de_to_date=strtotime($de_tdate);
                 $de_current_date=date('Y-m-d',$de_from_date);
                 for($m=$de_from_date;$m<=$de_to_date;$m=strtotime(date('Y-m-d',strtotime($de_current_date.' +1 day'))))
                 {
                   $de_current_date=date('Y-m-d',$m);
                   if($m==$de_from_date && $de_fsession=='FN')
                   {
                     $lop_day['m'][]=$m;
                     $lop_day['e'][]=$m;
                   }
                   else if($m==$de_from_date && $de_fsession=='AN')
                   {
                     $lop_day['e'][]=$m;
                   }
                   else if($m==$de_to_date && $de_tsession=='FN')
                   {
                     $lop_day['m'][]=$m;
                   }
                   else if($m==$de_to_date && $de_tsession=='AN')
                   {
                     $lop_day['m'][]=$m;
                     $lop_day['e'][]=$m;
                   }
                   else if($m!=$de_from_date && $m!=$de_to_date)
                   {
                   $lop_day['m'][]=$m;
                   $lop_day['e'][]=$m;
                   }
                 }
               }
               }
               }
             }
           }
            // return $att_defaulter;
           return $lop_day;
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
        $flag ='la';
        break;
    case 'H':
        $flag ='h';
        break;
    case 'h':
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
        $flag.="la";
        break;
    case 'H':
        $flag.='h';
        break;
    case 'h':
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
    else if($flag=='lala')
    $flag='la';
    else if($flag=='pp')
    $flag='p';
    else if($flag=='hh')
    $flag='h';
    else if($flag=='--')
    $flag='-';

    return $flag;
}
 ?>