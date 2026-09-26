<?PHP 
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);

function staff_attendance($current_date)
{
  $current_date=date('Y-m-d',strtotime($current_date));
  $total_staff_count=0;
  $total_in_count=0;
  $total_out_count=0; 

  $conn=connectDB();
  $attendance_details[1]='
  <div class="col-sm-4 dashboard-container">
    <section class="panel">
        <div class="revenue-head">
            <span>
                <i class="icon-user-following"></i>
            </span>
            <h3>Staff Attendance (Incampus)</h3>
        </div>
  <div class="dashboard-panel"><table width="283" cellpadding="0" cellspacing="0" class="table table-bordered staff_attendance">
  <tr class="td_head_color">
    <th width="40" rowspan="2">Cat.</th>
    <th width="30" rowspan="2" title="Total">#T</th>
    <th width="30" rowspan="2" title="Working" class="att_work_header">#W</th>
    <th colspan="3" class="text-center att_in_header" height="10" >Clock In</th>
    <th colspan="3" class="text-center att_out_header">Clock Out</th>
    </tr>
    <tr class="td_head_color">
    <th width="20" height="10" title="IN" class="att_in_header">I</th>
    <th width="20" title="Late" class="att_in_header">L</th>
    <th width="20" title="Premission" class="att_in_header">P</th>
    <th width="20" title="Out" class="att_out_header">O</th>
    <th width="20" title="Late" class="att_out_header">L</th>
    <th width="20" title="Premission" class="att_out_header">P</th>
    </tr>';

    $attendance_details[2]='
    <div class="col-sm-4 dashboard-container">
      <section class="panel">
          <div class="revenue-head">
              <span>
                  <i class="icon-user-unfollow"></i>
              </span>
              <h3>Staff Leave/Absent</h3>
          </div>
    <div class="dashboard-panel"><table width="283" cellpadding="0" cellspacing="0" class="table table-bordered staff_attendance">
    <tr class="td_head_color">
      <th width="40" rowspan="2">Cat.</th>
      <th width="30" rowspan="2" title="Total">#T</th>
      <th width="30" rowspan="2" title="Working" class="att_work_header">#W</th>
      <th colspan="3" class="text-center att_in_header" height="10" >Clock In</th>
      <th colspan="3" class="text-center att_out_header">Clock Out</th>
      </tr>
      <tr class="td_head_color">
      <th width="20" height="10" title="Not Showing" class="att_in_header">N</th>
      <th width="20" title="Leave" class="att_in_header">L</th>
      <th width="20" title="Waiting for Approval" class="att_in_header">A</th>
      <th width="20" title="Not Showing" class="att_out_header">N</th>
      <th width="20" title="Leave" class="att_out_header">L</th>
      <th width="20" title="Waiting for Approval" class="att_out_header">A</th>
      </tr>';
  $category_wise_att=array();
  $total_att_array=array();
  $sql_staff=mysqlii_query($conn,"SELECT  A.id , A.staff_id, A.att_category, B.category_sname, B.id
  FROM staff_profile_tb AS A
  INNER JOIN edu_setup_tb AS B ON A.job_category = B.id
  WHERE A.del =1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$current_date')
  AND B.category = 'Category'
  AND B.category_name!='hostel'
  AND B.category_name!='Teaching Basic Science'
  AND B.category_name!='RIT Support' ORDER BY B.category_order ASC ");
  while(($row_staff=mysqlii_fetch_array($sql_staff)))
  {
    $st_id=$row_staff[0];
    $staff_id=$row_staff[1];
    $att_category=$row_staff[2];
    $category_name=$row_staff[3];
    $cat_id=$row_staff[4];

    $late_permission=getLPTime($att_category);
    $attendance_status=getAttendance($st_id,$staff_id,$current_date,$late_permission,'actual');

    $category_wise_att[$cat_id]['name']=$category_name;
    $category_wise_att[$cat_id]['total']++;
    $l_apply=0;
    if($attendance_status['s']!='H')
    {
      $category_wise_att[$cat_id]['w']++;
      $row_l=mysqlii_fetch_array(mysqlii_query($conn,"SELECT status,id FROM att_leave_request_more WHERE del=1 AND req_date='$current_date' AND staff_id='$st_id' AND (r_session='fullday' OR r_session='forenoon') AND status<=1"));
      if($row_l[1])
      {
      $category_wise_att[$cat_id]['f_leave']++;
      if($row_l[0]==1)
      $category_wise_att[$cat_id]['f_approve']++;
      $l_apply++;
      }

      $row_l=mysqlii_fetch_array(mysqlii_query($conn,"SELECT status,id FROM att_leave_request_more WHERE del=1 AND req_date='$current_date' AND staff_id='$st_id' AND (r_session='fullday' OR r_session='afternoon') AND status<=1"));
      if($row_l[1])
      {
      $category_wise_att[$cat_id]['a_leave']++;
      if($row_l[0]==1)
      $category_wise_att[$cat_id]['a_approve']++;
      $l_apply++;
      }
      if($l_apply==0)$category_wise_att[$cat_id]['la_total']++;
    }
    if($attendance_status['mt'])$category_wise_att[$cat_id]['in']++;
    if($attendance_status['et'])$category_wise_att[$cat_id]['out']++;
    if($attendance_status['m']=='la')$category_wise_att[$cat_id]['late']++;
    if($attendance_status['m']=='pe')$category_wise_att[$cat_id]['permission']++;
    if($attendance_status['e']=='la')$category_wise_att[$cat_id]['o_late']++;
    if($attendance_status['e']=='pe')$category_wise_att[$cat_id]['o_permission']++;
    if($attendance_status['m']=='a')$category_wise_att[$cat_id]['f_absent']++;
    if($attendance_status['e']=='a')$category_wise_att[$cat_id]['a_absent']++;



  }

  foreach($category_wise_att as $cid => $c_details)
  {
    $total_att_array['total']+=$c_details['total'];
    $total_att_array['la_total']+=$c_details['la_total'];
    $total_att_array['w']+=$c_details['w'];
    $total_att_array['in']+=$c_details['in'];
    $total_att_array['out']+=$c_details['out'];
    $total_att_array['late']+=$c_details['late'];
    $total_att_array['permission']+=$c_details['permission'];
    $total_att_array['o_late']+=$c_details['o_late'];
    $total_att_array['o_permission']+=$c_details['o_permission'];
    $total_att_array['f_approve']+=$c_details['f_approve'];
    $total_att_array['a_approve']+=$c_details['a_approve'];
    $total_att_array['f_leave']+=$c_details['f_leave'];
    $total_att_array['a_leave']+=$c_details['a_leave'];

    $attendance_details[1].='<tr class="td_bottom_border">
    <td nowrap><p class="class_name" > '.$c_details['name'].' </p></td>
    <td style="text-align:right;"><p class="class_name" style="color:#666;"><strong>'.$c_details['total'].'</strong></p></td>
    <td class="att_work_body"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'working\')"><strong>'.$c_details['w'].'</strong></p></td>
    <td class="att_in_body"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'in\')"><strong>'.($c_details['in']+0).'</strong></p></td>
    <td class="att_in_body trans"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'late\')">'.($c_details['late']+0).'</p></td>
    <td class="att_in_body trans"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'permission\')">'.($c_details['permission']+0).'</p></td>
    <td class="att_out_body"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'out\')"><strong>'.($c_details['out']+0).'</strong></p></td>
    <td class="att_out_body trans"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'out late\')">'.($c_details['o_late']+0).'</p></td>
    <td class="att_out_body trans"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'out permission\')">'.($c_details['o_permission']+0).'</p></td>
    </tr>';

    $attendance_details[2].='<tr class="td_bottom_border">
    <td nowrap><p class="class_name" > '.$c_details['name'].' </p></td>
    <td style="text-align:right;"><p class="class_name" style="color:#666;"><strong>'.$c_details['total'].'</strong></p></td>
    <td class="att_work_body"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'working\')"><strong>'.$c_details['w'].'</strong></p></td>
    <td class="att_in_body"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'Forenoon Not Showing\')"><strong>'.($c_details['w']-($c_details['in']+0)+0).'</strong></p></td>
    <td class="att_in_body trans"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'Forenoon Leave\')">'.($c_details['f_leave']+0).'</p></td>
    <td class="att_in_body trans"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'Forenoon Leave Approval\')">'.($c_details['f_approve']+0).'</p></td>
    <td class="att_out_body"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'Afternoon Not Showing\')"><strong>'.($c_details['w']-($c_details['out']+0)+0).'</strong></p></td>
    <td class="att_out_body trans"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'Afternoon Leave\')">'.($c_details['a_leave']+0).'</p></td>
    <td class="att_out_body trans"><p class="class_name cinfo" onclick="callstaffatt(\''.$cid.'\',\''.$current_date.'\',\'Afternoon Leave Approval\')">'.($c_details['a_approve']+0).'</p></td>
    </tr>';

  }
  $attendance_details[1].='<tr class="td_bottom_border" bgcolor="#F4F4F4">
  <td ><p class="class_name"> Total </p></td>
  <td style="text-align:right;"><p class="class_name" style="color:#666;"><strong>'.$total_att_array['total'].'</strong></p></td>
  <td class="att_work_header"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'working\')"><strong>'.$total_att_array['w'].'</strong></p></td>
  <td class="att_in_header ar"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'in\')"><strong>'.($total_att_array['in']+0).'</strong></p></td>
  <td class="att_in_header ar"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'late\')"><strong>'.($total_att_array['late']+0).'</strong></p></td>
  <td class="att_in_header ar"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'permission\')"><strong>'.($total_att_array['permission']+0).'</strong></p></td>
  <td class="att_out_header ar"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'out\')"><strong>'.($total_att_array['out']+0).'</strong></p></td>
  <td class="att_out_header ar"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'out late\')"><strong>'.($total_att_array['o_late']+0).'</strong></p></td>
  <td class="att_out_header ar"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'out permission\')"><strong>'.($total_att_array['o_permission']+0).'</strong></p></td>
  </tr>';


  $attendance_details[2].='<tr class="td_bottom_border" bgcolor="#F4F4F4">
  <td ><p class="class_name"> Total </p></td>
  <td style="text-align:right;"><p class="class_name" style="color:#666;"><strong>'.$total_att_array['total'].'</strong></p></td>
  <td class="att_work_header"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'working\')"><strong>'.$total_att_array['w'].'</strong></p></td>
  <td class="att_in_header ar"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'Forenoon Not Showing\')"><strong>'.($total_att_array['w']-($total_att_array['in']+0)+0).'</strong></p></td>
  <td class="att_in_header ar"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'Forenoon Leave\')"><strong>'.($total_att_array['f_leave']+0).'</strong></p></td>
  <td class="att_in_header ar"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'Forenoon Leave Approval\')"><strong>'.($total_att_array['f_approve']+0).'</strong></p></td>
  <td class="att_out_header ar"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'Afternoon Not Showing\')"><strong>'.($total_att_array['w']-($total_att_array['out']+0)+0).'</strong></p></td>
  <td class="att_out_header ar"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'Afternoon Leave\')"><strong>'.($total_att_array['a_leave']+0).'</strong></p></td>
  <td class="att_out_header ar"><p class="class_name cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'Afternoon Leave Approval\')"><strong>'.($total_att_array['a_approve']+0).'</strong></p></td>
  </tr>';

  $attendance_details[1].=' </table></div></section> </div>';
    $attendance_details[2].=' </table></div></section> </div>';

    $last_atime=mysqlii_fetch_array(mysqlii_query($conn,"SELECT log_timestamp FROM log_tb WHERE log_page='cron' AND log_operation='Sync' ORDER BY log_timestamp DESC LIMIT 0,1"));

  $attendance_details[0]='  <div class="col-sm-4 dashboard-container">
    <section class="panel">
    <div class="revenue-head">
        <span>
            <i class="icon-speedometer"></i>
        </span>
        <h3>Staff Attendance</h3>
    </div>
    <div class="dashboard-panel no-padding">
    <div class="weather-bg">
        <div class="panel-body">
            <div class="row">
                <div class="col-xs-6">
                    Clock In
                    <div class="degree cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'in\')">
                        '.($total_att_array['in']).'
                    </div>
                </div>
                <div class="col-xs-6 border-left">
                  Clock Out
                    <div class="degree cinfo" onclick="callstaffatt(\'\',\''.$current_date.'\',\'out\')">
                        '.($total_att_array['out']).'
                    </div>
                </div>
            </div>
        </div>
    </div>
    <footer class="weather-category">
        <ul>
            <li>
                <span style="font-size:26px; line-height:50px;">of '.($total_att_array['w']+0).' | '.($total_att_array['la_total']+0).'</span>
                <small style="font-size:11px; color:#333; line-height:30px;"> <br> Last sync: '.date('d-m-Y h:i a',strtotime($last_atime[0])).'</small>
            </li>
        </ul>
    </footer>
     </div>
    </section>
  </div>';
return $attendance_details;
}

function getLPTime($att_category)
{
     $conn=connectDB();

  $sql_att_check="SELECT * FROM `basic_setup_payroll_tb` WHERE id=( CASE WHEN (SELECT count(id) FROM `basic_setup_payroll_tb` WHERE id='$att_category' AND del=1) >0 THEN '$att_category' ELSE '1' END)";
  $result_att_check=mysqlii_query($conn,$sql_att_check);
  $late_time='';
  $permission_time='';
  $late_permission=array();
    $row_att_check=mysqlii_fetch_array($result_att_check);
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
    $late_permission['o']=$row_att_check;

  $late_permission['late']=t_to_n($late_time);
  $late_permission['permission']=t_to_n($permission_time);
  mysqlii_close($conn);
  return $late_permission;
}



function getAttendance($sid,$staff_id,$att_date,$late_permission,$att_type='')
{
    $conn=connectDB();
    $attendance_day=strtolower(date('l',strtotime($att_date)));
    $staff_id_like=" AND(A.staff_id='$sid' OR A.staff_id LIKE '$sid,%' OR A.staff_id LIKE '%,$sid' OR A.staff_id LIKE '%,$sid,%') ";
    $attendance_status=array('','','');
    $row_academic_aca=mysqlii_fetch_array(mysqlii_query($conn,"SELECT academic_events, comments FROM  calendar_tb where  academic_date='$att_date'   AND del=1"));
  	$academic_events1 =$row_academic_aca['academic_events'];
  	$academic_comments =$row_academic_aca['comments'];
    $academic_events=strtolower(substr($academic_events1,0,7));
    $academic_events_str='';
    if($academic_events=='holiday')
    {
      $academic_events_tmp=explode('-',$academic_events1);
      $academic_events_str=substr($academic_events_tmp[0],0,1);
      if($academic_events_tmp[1])
      $academic_events_str.=substr($academic_events_tmp[1],0,1);
    }


    $row_t_arrive=mysqlii_fetch_array(mysqlii_query($conn,"SELECT arrival_time FROM  staff_att_transport_tb where attendance_date='$att_date' AND(arrival_staff='$staff_id' OR arrival_staff LIKE '$staff_id,%' OR arrival_staff LIKE '%,$staff_id' OR arrival_staff LIKE '%,$staff_id,%') AND arrival_time!='00:00:00' AND del=1"));
    $row_t_departure=mysqlii_fetch_array(mysqlii_query($conn,"SELECT departure_time FROM  staff_att_transport_tb where attendance_date='$att_date' AND(departure_staff='$staff_id' OR departure_staff LIKE '$staff_id,%' OR departure_staff LIKE '%,$staff_id' OR departure_staff LIKE '%,$staff_id,%') AND departure_time!='00:00:00' AND del=1"));
    $trans_ftime=$trans_ttime='';
    if($row_t_arrive[0] && $row_t_arrive[0]!='00:00:00')
    $trans_ftime=$row_t_arrive[0];
    if($row_t_departure[0] && $row_t_departure[0]!='00:00:00')
    $trans_ttime=$row_t_departure[0];

    // ===== NEW WORKFLOW: SPECIAL DAY OVERRIDE =====
    $override_matched=0;
    $special_day_date = date('Y-m-d', strtotime($att_date));

    @include_once("staff_special_day_override_more.php");
    if(function_exists('get_special_day_override')) {
      $special_day_timing = @get_special_day_override($special_day_date);
      if($special_day_timing && is_array($special_day_timing)) {
        // Special Day Override found - use for ALL staff
        $attendance_status = array('W', $special_day_timing['in_time'], $special_day_timing['out_time']);
        $override_matched = 1;
      }
    }
    // ===== END NEW WORKFLOW =====

    // ===== EXISTING WORKFLOW: STAFF ATTENDANCE OVERRIDE =====
    if($override_matched==0) {
      // If no special day override, check existing overrides
      $sql_ov = mysqlii_query($conn,"SELECT A.from_time, A.to_time, GROUP_CONCAT(A.days SEPARATOR ',') FROM staff_att_override AS A INNER JOIN staff_att_override_config AS B ON A.ref_id=B.id WHERE A.del=1 AND B.del=1 AND A.from_date<='$att_date' AND A.to_date>='$att_date' AND B.from_date<='$att_date' AND B.to_date>='$att_date' GROUP BY A.att_group ORDER BY A.att_group ASC");

      if(mysqlii_num_rows($sql_ov)>0)
    {
      while(($row_ov=mysqlii_fetch_array($sql_ov)))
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
    $hr_row_check=mysqlii_num_rows(mysqlii_query($conn,"SELECT B.id FROM staff_hroster AS A INNER JOIN staff_hroster_config AS B ON A.ref_id=B.id  WHERE A.del=1 $staff_id_like AND B.del=1 AND B.from_date<='$att_date' AND B.to_date>='$att_date'"));
    if($hr_row_check>0)
    {

      $sql_hr=mysqlii_query($conn,"SELECT A.from_time, A.to_time, GROUP_CONCAT(A.days SEPARATOR ',') FROM staff_hroster AS A INNER JOIN staff_hroster_config AS B ON A.ref_id=B.id  WHERE A.del=1 $staff_id_like AND A.from_date<='$att_date' AND A.to_date>='$att_date' AND B.del=1 AND B.from_date<='$att_date' AND B.to_date>='$att_date' GROUP BY A.att_group ORDER BY A.att_group ASC");
      if(mysqlii_num_rows($sql_hr)>0)
      {
        $hstatus=0;
        while(($row_hr=mysqlii_fetch_array($sql_hr)))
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
    else if($academic_events!='holiday') {

      $sql_hr=mysqlii_query($conn,"SELECT A.from_time, A.to_time, GROUP_CONCAT(A.days SEPARATOR ',') FROM staff_att_time AS A WHERE A.del=1 $staff_id_like AND A.from_date<='$att_date' AND A.to_date>='$att_date' GROUP BY A.att_group ORDER BY A.att_group ASC");


      if(mysqlii_num_rows($sql_hr)>0)
      {
        $hstatus=0;
        while(($row_hr=mysqlii_fetch_array($sql_hr)))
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
    } // Close NEW WORKFLOW wrapper: if($override_matched==0) from line 311
    $att_results=array();
    $att_status='';
    $m_flag='';
    $e_flag='';
    $total_days=array('m'=> 0, 'e'=>0);
    $matt_results=array();
    if($attendance_status[0]=='W')
    {
      $att_comp=$att_date;
      $sql_comp=mysqlii_query($conn,"SELECT from_time, to_time, comp_date FROM staff_att_comp WHERE del=1 AND staff_id='$sid' AND att_date='$att_date'");
      if(mysqlii_num_rows($sql_comp)>0)
      {
        $row_comp=mysqlii_fetch_array($sql_comp);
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
    $f_results['cmd']=$academic_comments;
    $f_results['time']=$attendance_status;
    $f_results['swork']=$matt_results;
    $f_results['h_str']=$academic_events_str;

    mysqlii_close($conn);
    return $f_results;
}

function getBiomericAtt($sid,$staff_id,$att_date,$late_permission,$attendance_time)
{
     $conn=connectDB();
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
      
    $sql_att_s1_in=mysqlii_query($conn,"SELECT id,p_date FROM $tbl_name where (tktno='$staff_id' OR tktno='$staff_id1') AND DATE(p_date)='$att_date' ORDER BY p_date ASC LIMIT 0,1");
    $total_s1_in=mysqlii_num_rows($sql_att_s1_in);
    if($total_s1_in>0)
    {
      $row_att=mysqlii_fetch_array($sql_att_s1_in);
      $session1_id=$row_att[0];
      $from_att_punch=$row_att[1];
    }
    if($session1_id)
    {
      $fatt_str=strtotime($from_att_punch)+600;
      $fatt_str=date('Y-m-d H:i:s', $fatt_str);
      $sql_att_s1_out=mysqlii_query($conn,"SELECT p_date FROM $tbl_name where (tktno='$staff_id' OR tktno='$staff_id1') AND id!='$session1_id' AND DATE(p_date)='$att_date' AND p_date>='$fatt_str' ORDER BY p_date DESC LIMIT 0,1");
      $total_s1_out=mysqlii_num_rows($sql_att_s1_out);
      if($total_s1_out>0)
      {
        $row_att=mysqlii_fetch_array($sql_att_s1_out);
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

mysqlii_close($conn);
  return $bio_results;
}

function getManualAtt($sid,$staff_id,$att_date,$total_days)
{
  $m_total_couter=0;
  $e_total_couter=0;
  $m_flag='';
  $e_flag='';
$conn=connectDB();
 /////////////////////////////////Morning Attendance////////////////////////////
  $sql_scal="select * from staff_calendar_tb WHERE del=1 AND from_academic_date<='$att_date' AND to_academic_date>='$att_date' AND (p_time='Morning' OR p_time='Full Day') ORDER BY FIELD(p_time,'Morning','Full Day')";
  $result_scal=mysqlii_query($conn,$sql_scal);
  $staff_calendar_flag=0;
  while(($row_scal = mysqlii_fetch_array($result_scal)))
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
  $result_events=mysqlii_query($conn,$sql_events);
  $row_events=mysqlii_fetch_array($result_events);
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
  $result_scal=mysqlii_query($conn,$sql_scal);
  $staff_calendar_flag=0;
  while(($row_scal = mysqlii_fetch_array($result_scal)))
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
  $result_events=mysqlii_query($conn,$sql_events);
  $row_events=mysqlii_fetch_array($result_events);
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

  mysqlii_close($conn);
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
