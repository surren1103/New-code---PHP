<?PHP
session_start();
if (!$_SESSION['empusername_login']) {
    header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include_once('widget.php');
include_once('task_config.php');
$a_username = $_SESSION['empusername_login'];
if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $flag = $_GET['flag'];
    if ($flag > 0) {
        //Sub task Hide ///$email_postion_search_str = getMemberCurrent($a_username);
        //Sub task Hide ///$memresult = memberString($email_postion_search_str, $a_username, date('Y-m-d'));
        //Sub task Hide ///$member_name_filter_str = $memresult[0];
        //Sub task Hide ///$member_name_filter_str1 = $memresult[1];
        
        
        $email_postion_search_str = getMemberCurrent($a_username);
        $memresult = memberString($email_postion_search_str, $a_username, date('Y-m-d'));
        $member_name_filter_str = $memresult[0];
        $member_name_filter_str1 = $memresult[1];
        $client_id = $_GET['client_id'];
        $ref_task_id = $_GET['task_id'];
        if ($flag == 1) {
            //	$task='<select name="task_id_ref" id="task_id_ref" class="form-control" required onchange="CallTaskDetails()">
            //	<option value="" style="background-color:#FFFFFF;">Select Task</option>';
            if ($client_id && is_numeric($client_id)) {
                $counter = 0;
                $sql_section = 'SELECT id,title,reschedule_date FROM  tv_academic_event WHERE del=1 AND e_category="' . $client_id . '" AND e_status="1" AND e_task="1" AND ref_id=0 ORDER BY event_date ASC ';
                // echo $sql_section;
                $result_section = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                $row_count = mysqli_num_rows($result_section);
                if ($row_count > 0) {
                    //$task.='<optgroup label="Approved Task">';   
                    while (($row_section = mysqli_fetch_array($result_section)) != false) {
                        $task_sid = $row_section['id'];
                        $task_title = $row_section['title'];
                        $areschedule_date = $row_section['reschedule_date'];
                        if ($areschedule_date !='0000-00-00') {
                            $sql_reschedule = 'SELECT IF(A.from_date >=B.from_date, "Post","Pre") as Result FROM tv_academic_event AS A INNER JOIN tv_academic_event_log AS B ON A.id=B.tv_academic_event_id  WHERE A.del=1 AND  A.id=' . $task_sid . '';
                            $result_reschedule = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_reschedule);
                            $row_reschedule = mysqli_fetch_array($result_reschedule);
                            $areschedule_prepost = $row_reschedule[0];
                            $areschedule_str = '<span style="background-color:red;color:white;padding:2px;margin-left:20px;">' . $areschedule_prepost . '-Reschedule</span>';
                        }
                        $task .= '<input type="hidden"  name="task_id_ref" id="task_id_ref"  value="a_' . $task_sid . '" />' . $task_title . ' ' . $areschedule_str;
                        $counter++;
                    }
                    //$task.='</optgroup>';     
                }
                $sql_section = 'SELECT id,task_name,status FROM  t_task_allocation WHERE del=1 AND client_id="' . $client_id . '" AND status="Open" ' . $member_name_filter_str . ' ORDER BY start_date ASC ';
                $result_section = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                $row_count = mysqli_num_rows($result_section);
                if ($row_count > 0) {
                    //  $task.='<optgroup label="Ongoing Task">';   
                    while (($row_section = mysqli_fetch_array($result_section)) != false) {
                        $task_sid = $row_section['id'];
                        $task_title = $row_section['task_name'];
                        $task_status = $row_section['status'];
                        if ($task_status == 'Open')
                            $bgcolor = "style='background-color:#BDFDC2;'";
                        else
                            $bgcolor = "style='background-color:#FFFFFF;'";
                        $sql_reschedule2 = 'SELECT reschedule_date FROM tv_academic_event WHERE del=1 AND ref_id=' . $task_sid . ' ';
                        $result_reschedule2 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_reschedule2);
                        $row_reschedule2 = mysqli_fetch_array($result_reschedule2);
                        $areschedule_date2 = $row_reschedule2['reschedule_date'];
                        $areschedule_str = '';
                        if ($areschedule_date2 !='0000-00-00') {
                            $sql_reschedule = 'SELECT IF(A.from_date >=B.from_date, "Post","Pre") as Result FROM tv_academic_event AS A INNER JOIN tv_academic_event_log AS B ON A.id=B.tv_academic_event_id  WHERE A.del=1 AND  A.ref_id=' . $task_sid . ' ';
                            $result_reschedule = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_reschedule);
                            $row_reschedule = mysqli_fetch_array($result_reschedule);
                            $areschedule_prepost = $row_reschedule[0];
                            $areschedule_str = '<span style="background-color:red;color:white;padding:2px;margin-left:20px;">' . $areschedule_prepost . '-Reschedule</span>';
                        }
                        $task .= '<input type="hidden"  name="task_id_ref" id="task_id_ref"   ' . $bgcolor . ' value="' . $task_sid . '" />' . $task_title . ' ' . $areschedule_str;
                        $counter++;
                    }
                    //  $task.='</optgroup>';     
                }
            }
            //	$task.='</select> ';
            echo  $counter . "^^^^^" . $task;
        } else if ($flag == 2) {
            $get_task = getTaskDetails($client_id, $ref_task_id, $member_name_filter_str, $member_name_filter_str1);
            echo json_encode($get_task);
        } else if ($flag == 3) {
            $emplist_temp = $_REQUEST['emplist'];
            $sdt = $_REQUEST['sdt'];
            $tdt = $_REQUEST['tdt'];
            $emplist = explode(',', $emplist_temp);
            if ($sdt) $sdt = date('Y-m-d H:i:s', strtotime($sdt));
            if ($tdt) $tdt = date('Y-m-d H:i:s', strtotime($tdt));
            $available = '<header class="panel-heading">  Availability </header> <div class="list-group"> <div class="col-sm-12">  ';
            if ($sdt && $tdt && sizeof($emplist) > 0 && $emplist_temp) {
                $available .= '<table class="table table-hover" >
<thead><tr>
<th>Employee</th>
<th class="text-center">Committed</th>
</tr>
</thead><tbody>';
                foreach ($emplist as $emp_id) {
                    if ($emp_id) {
                        $mResult = memberProfile($emp_id, '');
                        $member_id = $mResult[0];
                        $member_name = $mResult[1];
                        $member_name = stripslashes($member_name);
                        $employee_search = ' AND (A.staff_id="' . $member_id . '" OR A.staff_id LIKE "' . $member_id . ',%" OR A.staff_id LIKE "%,' . $member_id . '" OR A.staff_id LIKE "%,' . $member_id . ',%" )';
                        $not_employee_search = ' AND B.staff_id!="' . $member_id . '" AND B.staff_id NOT LIKE "' . $member_id . ',%" AND B.staff_id NOT LIKE "%,' . $member_id . '" AND B.staff_id NOT LIKE "%,' . $member_id . ',%" ';
                        $sql_check = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.id FROM t_task_sub_allocation AS A WHERE A.del=1 AND ((A.start_date<="' . $sdt . '" AND A.target_date>="' . $tdt . '") OR (A.start_date>="' . $sdt . '" AND A.target_date<="' . $tdt . '") OR (A.start_date>="' . $sdt . '" AND A.target_date>="' . $tdt . '"))  AND A.start_date !="0000-00-00"  AND A.target_date !="0000-00-00" ' . $employee_search);
                        $subtask_count = mysqli_num_rows($sql_check);
                        /*
//////////////////////////////////////////////////////////////////////////
//////////////////////Main Task Details///////////////////////////////////
//////////////////////////////////////////////////////////////////////////	
$sql_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT Distinct(A.id) FROM t_task_allocation AS A INNER JOIN t_task_sub_allocation AS B ON A.id=B.task_id  WHERE A.del=1 AND B.del=1 AND ((A.start_date>="'.$sdt.'" AND A.start_date<="'.$tdt.'") OR (A.target_date>="'.$sdt.'" AND A.target_date<="'.$tdt.'")) AND A.start_date !="0000-00-00"  AND A.target_date !="0000-00-00" '.$employee_search.$not_employee_search); 
$maintask_count=mysqli_num_rows($sql_check);
$total_task=$subtask_count+$maintask_count+0;
//////////////////////////////////////////////////////////////////////////
//////////////////////Main Task Details///////////////////////////////////
//////////////////////////////////////////////////////////////////////////	
*/
                        $total_task = $subtask_count + 0;
                        if ($total_task > 0)
                            $available .= '<tr><td>' . $member_name . '</td><td style="color:#ff0000; text-align:center; font-weight:bold; font-size:16px;">' . $total_task . ' </td></tr>';
                        else
                            $available .= '<tr><td >' . $member_name . '</td><td style="color:#336600; text-align:center; font-weight:bold; font-size:16px;">0</td></tr>';
                    }
                }
                $available .= '</tbody></table>';
            }
            $available .= '</div></div>';
            echo $available;
        }
        else if($flag==4){ 
            $clist = $_REQUEST['clist'];
            $catt = $_REQUEST['catt'];
            $cdate = $_REQUEST['cdate'];
            $ftask_attendance=staffAttendance($clist, $catt, $cdate); 
            echo $ftask_attendance;
        }
        else if($flag==5){ 
            $fresult="Message Send...";
            if($ref_task_id && is_numeric($ref_task_id)){
                
                $sql_search="SELECT * FROM staff_profile_tb WHERE del=1   ORDER BY staff_id ASC";
                $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search); 
                $comm_staff_mobile_array=array();
                while(($row_search=mysqli_fetch_array($result_search))!=false)
                {
                    $st_id=$row_search['id'];
                    $staff_id=$row_search['staff_id'];
                    $staff_name=$row_search['staff_name'];
                    $staff_initial=$row_search['staff_initial'];
                    $staff_title=$row_search['staff_title'];
                    $staff_mobile=$row_search['mobile_1']; 
                    $comm_staff_mobile_array[$st_id]=$staff_mobile; 
                }

                
                $sql_section = 'SELECT * FROM  t_task_allocation WHERE del=1 AND id="' . $ref_task_id . '" ';
                $result_section = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                $row_section = mysqli_fetch_array($result_section);
                $t_ref_id = $row_section['ref_id'];
                $task_name = $row_section['task_name'];
                $task_id = $row_section['task_id'];
                $task_start_date = $row_section['start_date'];
                $task_target_date = $row_section['target_date'];
                $ftask_committee = $row_section['t_committee'];
                
                $sql_ref = mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT e_department,event_date,from_date,to_date,e_ilocation,e_olocation,e_towner,e_type FROM tv_academic_event WHERE id="' . $t_ref_id . '"  AND del=1'));
                $fe_department = $sql_ref['e_department']; 
                $f_e_ilocation = $sql_ref['e_ilocation'];
                $f_e_olocation = $sql_ref['e_olocation']; 
                $f_e_from_date= $sql_ref['from_date']; 
                $f_e_to_date = $sql_ref['to_date']; 
                
                 
                $sql_ltype = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Event Location"  AND del!=0 AND id="' . $f_e_ilocation . '"');
                $row_ltype = mysqli_fetch_array($sql_ltype);
                $ltype_name = $row_ltype['category_name'];
                $venue = $ltype_name . ' ' . $f_e_olocation;
                
                $task_name=stripslashes($task_name);
                $venue=stripslashes($venue);
                $rc_from_date=date('d-m-y',strtotime($f_e_from_date));
                $rc_to_date=date('d-m-y',strtotime($f_e_to_date));
                $event_date_str='';
                if($rc_from_date!=$rc_to_date){
                    if($f_e_from_date!='0000-00-00 00:00:00' && $f_e_from_date) 
                    $event_date_str=date('d M Y h:i a',strtotime($f_e_from_date));
                    if($f_e_to_date!='0000-00-00 00:00:00' && $f_e_to_date) 
                    $event_date_str.=($event_date_str?' - ':'').date('d M Y h:i a',strtotime($f_e_to_date)); 
                }else{
                    if($f_e_from_date!='0000-00-00 00:00:00' && $f_e_from_date) 
                    $event_date_str=date('d M Y h:i a',strtotime($f_e_from_date)); 
                    if($f_e_to_date!='0000-00-00 00:00:00' && $f_e_to_date) 
                    $event_date_str.=($event_date_str?' - ':'').date('h:i a',strtotime($f_e_to_date)); 
                }
                
/*$sms_message="Dear Staff, This is to inform that the ".$task_name." will be held on ".$event_date_str." at ".$venue.". 
All the members have to attend the same. For more details, pl login to your staff portal. -APDCH-CIS";*/
$template_id='committee001';
//$sms_message='Dear Staff, This is to inform that the "'.$task_name.'" will be held on "'.$event_date_str.'" at "'.$venue.'".All the members have to attend the same. For more details, pl login to your staff portal. -APDCH';
                
                $comm_task_date=date('Y-m-d',strtotime($task_target_date));    
                $committee_list=explode(',',$fe_department);
                $dcommittee_list=explode(',',$ftask_committee);   
                $com_str='';
                $fmobile_list=array();
                foreach($committee_list as $cid){ 
                    if(substr($cid,0,2)=='c_' ) 
                        $com_str.=" committee_id='".substr($cid,2)."' OR";    
                } 
                if($com_str){
                    $com_str= " AND (".substr($com_str,0,-2).") "; 
                    $sql_search="SELECT * FROM t_committee_member WHERE del=1   AND from_date<='$comm_task_date' AND 
                    (to_date>='$comm_task_date' OR  to_date='0000-00-00') $com_str  ORDER BY committee_id ASC, s_order ASC";  
                    $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search); 
                    if(mysqli_num_rows($result_search)>0){  
                        while(($row_search=mysqli_fetch_array($result_search))!=false)
                        {
                             $e_id=$row_search['id'];
                             $e_committee_id=$row_search['committee_id'];
                             $e_staff_id=$row_search['staff_id'];
                             $e_designation=$row_search['designation']; 
                             $e_sorder=$row_search['s_order'];
                             if($comm_staff_mobile_array[$e_staff_id])
                             $fmobile_list[]=$comm_staff_mobile_array[$e_staff_id];   
                        }
                    } 
                } 
                $com_str1=array();
                foreach($dcommittee_list as $cid){
                    if($cid){ 
                        if($comm_staff_mobile_array[$cid])
                        $fmobile_list[]=$comm_staff_mobile_array[$cid];  
                    } 
                } 
                if(sizeof($fmobile_list)>0){
                    //include_once('sms_sender.php');
                    include_once('whatsapp_api.php');
                   // $sms_message1=utftotsciihex($sms_message);
                  //$sms_message1=$sms_message;
                    foreach($fmobile_list as $sms_mobile_no){
                       //$sms_report= sendSMS($mobile_no,$sms_message1,$template_id,"&msgtype=4&dcs=8&ishex=1");
                       //$sms_mobile_no='8220200468';
             $sms_message=array($task_name,$event_date_str,$venue);
                       $sms_report=$obj->sendWhatsappFile($sms_mobile_no,$sms_message,$template_id,''); 
                    } 
                    $sent_number_list=implode(', ',$fmobile_list);
                    $sms_message=addslashes($sms_message);
                    $sql="INSERT INTO sms_message_tb ( mobile_no, message_type, sample_message,sms_report,template_id, created_dt,created_ip, created_by) VALUES 
                      ( '$sent_number_list', 'Meeting SMS', '$sms_message', '$sms_report','$template_id','$a_user_dt', '$a_user_ip', '$a_username')";
                    $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
                    $fresult="SMS Send to ".sizeof($fmobile_list)." mobile(s)...";
                }
                
            }
            echo $fresult;
        }
    }
}
function getTaskDetails($client_id, $ref_task_id, $member_name_filter_str, $member_name_filter_str1)
{
    $f_sevent_list=str_replace(' ','_',strtolower("Participants,Sponsors,Budget,To-Do List,Circular,Chief Guest,Agenda,Meeting Agenda,Minutes of Meeting,Media Content,Gallery,Resources,Status,Event Logo,Attendance"));
    if ($ref_task_id == 'Add_New_Task' || (!is_numeric($ref_task_id) && $ref_task_id) || $ref_task_id == '' || substr($ref_task_id, 0, 2) == 'a_') {
        $f_task_name = '';
        $f_task_from_date = date('d-m-Y') . " 09:00";
        $f_task_to_date = date('d-m-Y') . " 16:00";
        $staff_id_search = ''; 
       
        if (substr($ref_task_id, 0, 2) == 'a_') {
            $tid = substr($ref_task_id, 2);
            $sql_ref = mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  tv_academic_event WHERE id="' . $tid . '"  AND del=1 '));
            $f_task_name = $sql_ref['title'];
            $fe_department = explode(',', $sql_ref['e_department']);
            if ($sql_ref['from_date'] && $sql_ref['from_date'] !='0000-00-00 00:00:00')
                $f_task_from_date = date('d-m-Y H:i', strtotime($sql_ref['from_date']));
            if ($sql_ref['to_date'] && $sql_ref['to_date'] !='0000-00-00 00:00:00')
                $f_task_to_date = date('d-m-Y H:i', strtotime($sql_ref['to_date']));
            if ($sql_ref['approved_date'] && $sql_ref['approved_date'] !='0000-00-00 00:00:00')
                $f_task_approved_date = date('d-m-Y H:i', strtotime($sql_ref['approved_date']));
            $f_event_date = $sql_ref['event_date'];
            $f_from_date = $sql_ref['from_date'];
            $f_to_date = $sql_ref['to_date'];
            $f_e_ilocation = $sql_ref['e_ilocation'];
            $f_e_olocation = $sql_ref['e_olocation'];
            $f_e_towner = $sql_ref['e_towner'];
            $f_e_type = $sql_ref['e_type'];
            $e_department = explode(',', $sql_ref['e_department']);
            
            $sql_ltype = mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT sub_category FROM  master_setup WHERE category="Event Type"  AND del=1 AND id="' . $f_e_type . '"')); 
            $f_sevent_list = str_replace(' ','_',strtolower( $sql_ltype['sub_category']));
            
            $sql_ltype = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Event Location"  AND del!=0 AND id="' . $f_e_ilocation . '"');
            $row_ltype = mysqli_fetch_array($sql_ltype);
            $ltype_name = $row_ltype['category_name'];
            $venue = $ltype_name . ' ' . $f_e_olocation;
            $st_list = getDeptStaff($e_department);
            $process_owner = '';
            foreach ($st_list['array'] as $cid => $cname) {
                if ($cid == $f_e_towner)
                    $process_owner = $cname;
            }
            $f_event_date = date('d-m-Y', strtotime($f_event_date));
            $r_from_date = date('d-m-Y H:i', strtotime($sql_ref['approved_date']));
            $r_to_date = date('d-m-Y H:i', strtotime($f_to_date));
            $date_str = '';
            $c_from_date = date('d-m-y', strtotime($f_from_date));
            $c_to_date = date('d-m-y', strtotime($f_to_date));
            $c_to_date1 = strtotime(date('Y-m-d', strtotime($f_to_date)));
            $c_to_date2 = strtotime(date('Y-m-d'));
            
            if ($c_from_date !=$c_to_date) {
                if ($f_from_date !='0000-00-00 00:00:00' && $f_from_date)
                    $date_str = date('d-m-Y h:i a', strtotime($f_from_date));
                if ($f_to_date !='0000-00-00 00:00:00' && $f_to_date)
                    $date_str .= ($date_str ? ' - ' : '') . date('d-m-y h:i a', strtotime($f_to_date));
            } else {
                if ($f_from_date !='0000-00-00 00:00:00' && $f_from_date)
                    $date_str = date('d-m-Y h:i a', strtotime($f_from_date));
                if ($f_to_date !='0000-00-00 00:00:00' && $f_to_date)
                    $date_str .= ($date_str ? ' - ' : '') . date('h:i a', strtotime($f_to_date));
            }
            $f_event_date = $date_str;
            $dept_search = '';
            foreach ($fe_department as $dept_id) {
                $dept_id = trim($dept_id);
                if ($dept_id) {
                    $dept_search .= " department='$dept_id' OR";
                }
            }
        }
        $to_dtstr = date('Y-m-d', strtotime($f_task_from_date));
        if ($dept_search) {
            $dept_search = " AND (" . substr($dept_search, 0, -2) . ")";
            $sql_stf = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(staff_id) FROM staff_designation_tb WHERE del=1 AND from_date<='$to_dtstr' AND 
            (to_date>='$to_dtstr' OR  to_date='0000-00-00') $dept_search ORDER BY from_date DESC");
            while (($row_stf = mysqli_fetch_array($sql_stf)) != false) {
                $staff_id_search .= " id='" . $row_stf[0] . "' OR";
            }
            if ($staff_id_search)
                $staff_id_search = " AND (" . substr($staff_id_search, 0, -2) . ")";
        }
        $sql_query = "SELECT task_id,task_name  FROM t_task_allocation WHERE del=1 ORDER BY substr(task_id,3)+0 DESC LIMIT 0,1";
        $results = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
        $rows = mysqli_fetch_array($results);
        $task_id = $rows[0];
        $task_title = $rows[1];
        $task_id = substr($task_id, 2);
        $task_id++;
        if ($task_id == 0) $task_id = 1;
        $task_id = JOB_ID . str_pad($task_id, 2, '0', STR_PAD_LEFT);
        $employee_assign_details = array();
        $employee_details = '<select name="staff_id[]" id="staff_id" multiple="multiple" class="form-control" required onchange="call_assign_employee(\'\')" > ';
        //Sub task Hide ///$sql_section = 'SELECT * FROM  staff_profile_tb WHERE del=1  ' . $member_name_filter_str1 . $staff_id_search . ' AND (releaving_date > DATE(NOW()) OR releaving_date="0000-00-00")  ORDER BY staff_id ASC';
        //Sub task Hide ///$mResult = memberProfile('', $sql_section);
      $sql_section = 'SELECT * FROM  staff_profile_tb WHERE del=1  ' . $member_name_filter_str1 . $staff_id_search . ' AND (releaving_date > DATE(NOW()) OR releaving_date="0000-00-00")  ORDER BY staff_id ASC';
      $mResult = memberProfile('', $sql_section);
        foreach ($mResult as $member_id => $member_name) {
            $employee_details .= " <option value='$member_id'>$member_name</option>";
            $employee_assign_details[] = $member_id . "___" . $member_name;
        }
        $employee_details .= '</select><textarea id="hd_employee_list" style="display:none;">' . htmlentities(implode('_____', $employee_assign_details), ENT_QUOTES) . '</textarea>';
        $task_type_str = '';
        $task_rtype_str = '';
        $task_type_array = array();
        $sql_tt = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, title, t_type  FROM  t_task_type WHERE del=1 ORDER BY t_order ASC');
        while (($row_tt = mysqli_fetch_array($sql_tt)) != false) {
            $tt_id = $row_tt['id'];
            $tt_title = $row_tt['title'];
            $tt_type = $row_tt['t_type'];
            if ($tt_type == 'worktype') {
                $task_type_str .= '<option value="' . $tt_id . '">' . $tt_title . '</option>';
                $task_type_array[$tt_id] = $tt_title;
            } else if ($tt_type == 'report') {
                $task_rtype_str .= '<option value="' . $tt_id . '">' . $tt_title . '</option>';
            }
        }
        $sub_task_details .= '<table class="table table-hover" id="sample_1">
                            <thead>
                               <tr> 
							 <th style="background-color:#CCC;">#</th>
							 	<th style="background-color:#DDD;">Task Type</th>
                                <th style="background-color:#CCC;display:none">Sub Task  & Description</th>
								<th style="background-color:#CCC;">&nbsp;</th>
                                <th style="background-color:#DDD;">Start Date</th>
								<th style="background-color:#EEE;">Target Date</th> 
								<th style="background-color:#DDD;">Report</th> 
								<th style="background-color:#DDD;">Assign To</th>
								<th style="background-color:#DDD;">Send SMS</th>
								<th style="background-color:#DDD;">Participant</th> 
                               	<th style="background-color:#DDD;">&nbsp;</th> 
                              </tr>
                            </thead>
                            <tbody>';
        $sql_tt = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM t_client_master_type WHERE del=1  AND task_category_id = "' . $client_id . '" ');
        $result_count_tt = mysqli_num_rows($sql_tt);
        if ($result_count_tt > 0) {
            $tId = 'A';
            $trId = 0;
            $trows = mysqli_num_rows($sql_tt);
            while (($row_tt = mysqli_fetch_array($sql_tt)) != false) {
                $tt_id = $row_tt['id'];
                $tt_type = $row_tt['task_type_id'];
                $task_type_arr_str = '';
                foreach ($task_type_array as $ttid => $ttlabel) {
                    // $task_type_arr_str.='<option value="'.$ttid.'" '.($ttid==$tt_type?'selected':'').'>'.$ttlabel.'</option>';
                    if ($ttid == $tt_type)
                        $task_type_arr_str = '<input type="hidden" class="form-control " id="stask_type_' . $trId . '" name="stask_type[]" value="' . $ttid . '"/>' . $ttlabel . '';
                }
                $sub_task_details .= '<tr class="odd gradeX">
                                 <td><input class="form-control" name="sub_task_id[]" id="sub_task_id[]" type="hidden" value="' . $task_id . $tId . '" ><span id="sub_task_id_' . $trId . '">' . $task_id . $tId . '</span></td>
                                <td>' . $task_type_arr_str . '</td>
                                <td style="display:none"> <input class="form-control" name="sub_task[]" id="sub_task_' . $trId . '" type="text" size="50"  required  ></td>
								<td><a data-toggle="modal" href="#myModal2"  style="color:#0000CC; text-decoration:underline;" onclick="call_subtaskdetails(' . $trId . ')">Details</a>
								<textarea   id="subtask_description_' . $trId . '" name="subtask_description[]" style="display:none;" ></textarea> </td>
                                <td><input name="from_date[]" id="from_date_' . $trId . '" type="text" class="form-control dtcalendar" value="' . $r_from_date . '" onChange="changedaterange(\'' . $trId . '\',\'from\')" required   autocomplete="off"></td>
								<td><input name="to_date[]" id="to_date_' . $trId . '" type="text" class="form-control dtcalendar" value="' . $r_to_date . '" onChange="changedaterange(\'' . $trId . '\',\'to\')" required  autocomplete="off" ></td>
                                <td><select class="form-control " id="stask_report_' . $trId . '" name="stask_report[]" style="width:80px;">' . $task_rtype_str . '</select></td>
								<td id="assign_' . $trId . '"><select name="emp_assign_' . $trId . '[]" id="emp_assign_' . $trId . '"  multiple="multiple"   class="form-control"></select></td>
								<td id="sms_' . $trId . '"><input type="checkbox"  name="sms[]" id="sms_' . $trId . '"  value="1"   class="form-control"></select></td>
									<td id="part_' . $trId . '"><select name="emp_part_' . $trId . '[]" id="emp_part_' . $trId . '"  multiple="multiple"   class="form-control"></select></td>
                                <td>' . ($trows == ($trId + 1) ? '<input name="button" id="button_' . ($trId + 1) . '" type="button" class="btn btn-info" onClick="call_add_rows()" value="+" />' : '') . '</td>
                              </tr>';
                $tId++;
                $trId++;
            }
        } else {
            $sub_task_details .= ' <tr class="odd gradeX">
                                 <td><input class="form-control" name="sub_task_id[]" id="sub_task_id[]" type="hidden" value="' . $task_id . 'A" ><span id="sub_task_id_0">' . $task_id . 'A</span></td>
                                <td><select class="form-control " id="stask_type_0" name="stask_type[]" style="width:80px;">' . $task_type_str . '</select></td>
                                <td style="display:none"> <input class="form-control" name="sub_task[]" id="sub_task_0" type="text" size="50"  required  ></td>
								<td><a data-toggle="modal" href="#myModal2"  style="color:#0000CC; text-decoration:underline;" onclick="call_subtaskdetails(0)">Details</a>
								<textarea   id="subtask_description_0" name="subtask_description[]" style="display:none;" ></textarea> </td>
                                <td><input name="from_date[]" id="from_date_0" type="text" class="form-control dtcalendar" onChange="changedaterange(\'0\',\'from\')" required   autocomplete="off"></td>
								<td><input name="to_date[]" id="to_date_0" type="text" class="form-control dtcalendar" onChange="changedaterange(\'0\',\'to\')" required  autocomplete="off" ></td>
                                <td><select class="form-control " id="stask_report_0" name="stask_report[]" style="width:80px;">' . $task_rtype_str . '</select></td>
								<td id="assign_0"><select name="emp_assign_0[]" id="emp_assign_0"  multiple="multiple"   class="form-control"></select></td>
								<td id="sms_0"><input type="checkbox"  name="sms[]" id="sms_0"  value="1"   class="form-control"></select></td>
									<td id="part_0"><select name="emp_part_0[]" id="emp_part_0"  multiple="multiple"   class="form-control"></select></td>
                                <td><input name="button" id="button_1" type="button" class="btn btn-info" onClick="call_add_rows()" value="+" /></td>
                              </tr>';
        }
        $sub_task_details .= '</tbody>
							  </table>';
        $agenda_details = '<table class="table table-hover" id="sample_agenda">
                            <thead>
                               <tr> 
							 <th style="background-color:#CCC;">#</th>
							 	<th style="background-color:#DDD;">Date</th>
                                <th style="background-color:#DDD;display:none;">Duration</th>
								<th style="background-color:#EEE;">Title</th> 
								<th style="background-color:#DDD;">Whom</th> 
                               	<th style="background-color:#DDD;">&nbsp;</th> 
                              </tr>
                            </thead>
                            <tbody><tr class="odd gradeX"> 
	   <td><input class="form-control" name="agenda_id[]" id="agenda_id_0" type="hidden" >1</td>
       <td><input name="agenda_date[]" id="agenda_date_0" type="text" class="form-control dtcalendar agenda_date" value="' . $f_task_from_date . '"  style="width:170px;" autocomplete="off"></td>
	   <td style="display:none;"><input class="form-control" name="agenda_duration[]" id="agenda_duration_0" type="text"  style="width:80px;" ></td>
       <td ><input class="form-control" name="agenda_title[]" id="agenda_title_0" type="text"  ></td>
       <td ><input class="form-control" name="agenda_whom[]" id="agenda_whom_0" type="text" ></td>
       <td><input name="button" id="agenda_button_1" type="button" class="btn btn-info" onClick="call_agenda_add_rows()" value="+" /></td>
       </tr></tbody></table>';
       
        $mm_agenda_details = '<div class="form-group"> <label for="minutes_meeting" class="control-label col-sm-8">Agenda </label> </div>
           <div class="form-group"><div class="col-sm-10"> <table class="table table-hover" id="sample_mm_agenda">
                            <thead>
                               <tr> 
							 <th style="background-color:#CCC;">#</th> 
								<th style="background-color:#EEE;">Title</th>  
                               	<th style="background-color:#DDD;">&nbsp;</th> 
                              </tr>
                            </thead>
                            <tbody><tr class="odd gradeX"> 
	   <td><input class="form-control" name="mm_agenda_id[]" id="mm_agenda_id_0" type="hidden" >1</td>
        <td ><input class="form-control" name="mm_agenda_title[]" id="mm_agenda_title_0" type="text"  ></td> 
       <td><input name="button" id="mm_agenda_button_1" type="button" class="btn btn-info" onClick="call_mm_agenda_add_rows()" value="+" /></td>
       </tr></tbody></table></div></div>';
       
        $participator_str = '';
        $sql_p = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, title  FROM  t_participator_setup WHERE del=1 ORDER BY t_order ASC');
        while (($row_pp = mysqli_fetch_array($sql_p)) != false) {
            $pp_id = $row_pp['id'];
            $pp_title = $row_pp['title'];
            $participator_str .= '<option value="' . $pp_id . '">' . $pp_title . '</option>';
        }
        $part_details = '	   <table class="table table-hover" id="sample_participate">
                            <thead>
                             <tr>
    <th rowspan="2" style="background-color:#CCC;">#</th>
    <th rowspan="2" style="background-color:#DDD;">Participators</th>
    <th rowspan="2" style="background-color:#CCC;">Member</th>
    <th colspan="3" style="background-color:#DDD;text-align:center;">Planned</th>';
    $aflag=0;
    if($c_to_date2 > $c_to_date1 ){
        $aflag=1;
    $part_details .= '<th colspan="3" style="background-color:#CCC;text-align:center;">Actual</th>';
    }
    $part_details .= '<th rowspan="2" style="background-color:#DDD;">&nbsp;</th>
  </tr>
                             <tr>
                               <th style="background-color:#DDD;"> Nos.</th>
                               <th style="background-color:#EEE;"> Registration</th>
                               <th style="background-color:#EEE;">Amount</th>';
                               if($c_to_date2 > $c_to_date1 ){
                                $part_details .= '<th style="background-color:#DDD;"> Nos.</th>
                               <th style="background-color:#EEE;">Registration</th>
                               <th style="background-color:#EEE;">Amount</th>';
                               }
                              $part_details .= '</tr>
                            </thead>
                            <tbody><tr class="odd gradeX"> 
	   <td><input class="form-control" name="part_id[]" id="part_id_0" type="hidden" >1</td>
       <td><select class="form-control " id="part_participator_0" name="part_participator[]" >"' . $participator_str . '"</select></td>
	   <td><input class="form-control" name="part_member[]" id="part_member_0" type="text" ></td>
       <td ><input class="form-control" name="part_member_count[]" id="part_member_count_0" type="text"   style="width:80px;"></td>
       <td ><input class="form-control" name="part_register[0]" id="part_register_0" type="checkbox" value="1"   onclick="CalPartAmount(0)" ></td>
        <td ><input class="form-control" name="part_amount[0]" id="part_amount_0" type="text" style="width:80px;" disabled></td>';
        if($c_to_date2 > $c_to_date1 ){
          $part_details .= '<td ><input class="form-control" name="part_member_acount[]" id="part_member_acount_0" type="text"   style="width:80px;"></td>
       <td ><input class="form-control" name="part_aregister[0]" id="part_aregister_0" type="checkbox" value="1"   onclick="CalPartAAmount(0)" ></td>
       <td ><input class="form-control" name="part_aamount[0]" id="part_aamount_0" type="text" style="width:80px;" disabled></td>';
        }
          $part_details .= '<td><input name="button" id="part_button_1" type="button" class="btn btn-info" onClick="call_part_add_rows('.$aflag.')" value="+" /></td>
       </tr></tbody></table>';
        $organization_str = '';
        $sql_o = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, title  FROM  t_organization_setup WHERE del=1 ORDER BY t_order ASC');
        while (($row_oo = mysqli_fetch_array($sql_o)) != false) {
            $oo_id = $row_oo['id'];
            $oo_title = $row_oo['title'];
            $organization_str .= '<option value="' . $oo_id . '">' . $oo_title . '</option>';
        }
        $organ_details = ' <table class="table table-hover" id="sample_organization">
                            <thead>
                                <tr>
    <th rowspan="2" style="background-color:#CCC;">#</th>
    <th rowspan="2" style="background-color:#DDD;">Partners/Sponsors</th>
    <th rowspan="2" style="background-color:#CCC;">Name</th>
    <th rowspan="2" style="background-color:#DDD;">Logo</th>
    <th rowspan="2" style="background-color:#DDD;">&nbsp;</th>
    ';
    $aflag=0;
    if($c_to_date2 > $c_to_date1 ){
        $aflag=1;
    $organ_details .= '<th colspan="2" style="background-color:#CCC;text-align:center;">Sponsored </th>
                            <th rowspan="2" style="background-color:#DDD;">&nbsp;</th>
  </tr>
                                <tr>
                                  <th style="background-color:#CCC;">Planned</th>
                                  <th style="background-color:#DDD;">Actual</th>
                                </tr>';
    }
    else{
        $organ_details .='<th   style="background-color:#CCC;text-align:center;">Sponsored </th>
                            <th rowspan="2" style="background-color:#DDD;">&nbsp;</th>
  </tr>
                                <tr>
                                  <th style="background-color:#CCC;">Planned</th> 
                                </tr>';
    }
               $organ_details .='</thead>
                            <tbody><tr class="odd gradeX"> 
	    <td><input class="form-control" name="organ_id[]" id="organ_id_0" type="hidden" >1</td>
        <td><select class="form-control " id="organ_organization_0" name="organ_organization[]" >"' . $organization_str . '"</select></td>
	    <td><input class="form-control" name="organ_name[]" id="organ_name_0" type="text" ></td>
	    <td ><input class="form-control single_upload" name="tattach" id="organ_logo_0" type="file"  >
        <span id="progress_organ_logo_0"></span></td>
        <td id="panel_organ_logo_0"></td> 
        <td><input class="form-control" name="organ_amount[]" id="organ_amount_0" type="text" style="width:80px" ></td>';
        if($c_to_date2 > $c_to_date1 ){
        $organ_details .= '<td><input class="form-control" name="organ_aamount[]" id="organ_aamount_0" type="text" style="width:80px"></td>';
        }
        $organ_details .= '<td><input name="button" id="organ_button_1" type="button" class="btn btn-info" onClick="call_organ_add_rows('.$aflag.')" value="+" /></td>
        </tr></tbody></table>';
        $photo_details = '<table class="table table-hover" id="sample_photo">
                            <thead>
                               <tr> 
							 <th style="background-color:#CCC;">#</th>
                                <th style="background-color:#DDD;">Title</th>
								<th style="background-color:#DDD;">Pictures</th>
                               	<th style="background-color:#DDD;">&nbsp;</th> 
                              </tr>
                            </thead>
                            <tbody><tr class="odd gradeX"> 
	    <td><input class="form-control" name="photo_id[]" id="photo_id_0" type="hidden" >1</td>
	    <td><input class="form-control" name="photo_title[]" id="photo_title_0" type="text" ></td>
         <td ><input class="form-control multi_upload" name="tattach" id="photo_pictures_0" type="file" multiple="true" >
           <span id="progress_photo_pictures_0"></span></td>
           <td id="panel_photo_pictures_0"></td> 
        <td><input name="button" id="photo_button_1" type="button" class="btn btn-info" onClick="call_photo_add_rows()" value="+" /></td>
        </tr></tbody></table>';
        
        $letter_details = '<table class="table table-hover" id="task_letter">
                                <thead>
                                    <tr>
                                        <th style="background-color:#CCC;">#</th>
                                        <th style="background-color:#CCC;">Title</th>
                                        <th style="background-color:#DDD;">Responsibility</th> 
                                    </tr>
                                </thead>
                                <tbody>';
                                    $sel_opt=array("Pooja & Decoration", "Seating Arrangement", "Food & Snacks", "Transport", "Information Technology", "Electrician");
            $lcounter=0;
            foreach($sel_opt as $sel_label){
            $letter_details .='<tr class="odd gradeX">
                <td rowspan="2" valign="top">'.($lcounter+1).'</td>
                <td> 
                    <input class="form-control" name="letter_title[]" id="letter_title_'.$lcounter.'" type="text" readonly value="'.$sel_label.'"  >
                </td> 
                <td><input class="form-control" name="letter_responsibility[]" id="letter_responsibility_'.$lcounter.'" type="text" ></td>  
            </tr>
            <tr>
                 <td colspan="2"><textarea name="letter_description[]" id="letter_description_'.$lcounter.'" style="height:100px;" class="form-control " ></textarea></td>
            </tr>'; 
            $lcounter++;
            } 
                                $letter_details.='</tbody>
                            </table>
                            <input name="button"  type="button" class="btn btn-info pull-right" onClick="call_letter_add_rows()" value="+" />';
                            
                            
                            $chief_guest_details='<table class="table table-hover" id="sample_cheif_guest">
                                <thead>
                                    <tr>
                                        <th style="background-color:#CCC;">#</th>
                                        <th style="background-color:#DDD;">Name</th>
                                        <th style="background-color:#CCC;">Designation</th>
                                        <th style="background-color:#DDD;">Organisation</th>
                                        <th style="background-color:#EEE;">Mobile</th>
                                        <th style="background-color:#EEE;">Email</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr class="odd gradeX">
                                        <td rowspan="2">1</td>
                                        <td><input name="cg_name[]" id="cg_name_0" type="text" class="form-control" placeholder="Name"></td>
                                        <td><input class="form-control" name="cg_designation[]" id="cg_designation_0" type="text" placeholder="Designation"></td>
                                        <td><input class="form-control" name="cg_organisation[]" id="cg_organisation_0" type="text" placeholder="Organisation"></td>
                                        <td><input class="form-control" name="cg_mobile[]" id="cg_mobile_0" type="text" placeholder="Mobile"></td>
                                        <td><input class="form-control" name="cg_email[]" id="cg_email_0" type="text" placeholder="Email"></td>
                                    </tr>
                                    <tr>
                                         <td colspan="2"><input class="form-control" name="cg_subject[]" id="cg_subject_0" type="text" placeholder="Subject/Title"></td>
                                         <td colspan="2"><textarea name="cg_about[]" id="cg_about_0" style="height:80px;" class="form-control" placeholder="About Chief Guest"></textarea></td>
                                         <td ><input class="form-control single_upload" name="tattach" id="cg_photo_0" type="file">
                                         <span id="progress_cg_photo_0"></span> 
                                         <span id="panel_cg_photo_0"> </span></td>
                                    </tr>
                                    
                                </tbody>
                            </table>
                            <input name="button"  type="button" class="btn btn-info pull-right" onClick="call_cg_add_rows()" value="+" />';
                            
        $sql_section = 'SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
        $result_section = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
        while (($row_section = mysqli_fetch_array($result_section)) != false) {
            $c_id = $row_section['id'];
            $category_name = $row_section['name'];
            $category_name = stripslashes($category_name);
            $dept_type_list[$c_id] = $category_name;
            $circular_copyto_list .= '<option value="' . $c_id . '">' . htmlentities($category_name, ENT_QUOTES) . '</option>';
        }
        $commitee_str = '';
        foreach ($fe_department as $deptid) {
            if ($dept_type_list[$deptid])
                $commitee_str .= $dept_type_list[$deptid] . ', ';
        }
        $commitee_str = substr($commitee_str, 0, -2);
        $circular_details = 'This is to inform that the <strong>' . $task_title . '</strong> will be held on ' . $f_event_date . ' at ' . $venue . '. All the  ' . $commitee_str . ' members have to attend the event. ';
       if($circular_agenda==1)
        $circular_details .= '<h4>Agenda</h4> ';
        $circular_notes = '';
        $circular_agenda = 0;
        $circular_copyto = ' <select name="copyto_dept[]" id="copyto_dept" class="form-control multiple" multiple>"' . $circular_copyto_list . '"</select> ';
        $minutes_meeting = '';
        $web_content = '';
        $web_gallery_li = '';
        $web_facebook = '';
        $web_twitter = '';
        $web_instagram = '';
        $web_youtube = '';
        $div_circular_print = '';
        $t1 = '';
      
        $fresult = array(
            $f_task_name, $task_id, $f_task_from_date, $f_task_to_date, "High", $employee_details, $sub_task_details, $t1, $t1, $f_event_date, 
            $f_task_approved_date, $agenda_details, $part_details, $circular_details, $circular_notes, $circular_copyto, $div_circular_print, $process_owner, $venue, $minutes_meeting, 
            $web_content, $web_gallery_li, $web_facebook, $web_twitter, $web_instagram, $web_youtube, $organ_details, $photo_details, $letter_details, $chief_guest_details,
            $t1, $circular_agenda, "Open", "", "","", "","","", "", "", $f_sevent_list,$mm_agenda_details,""
        );
        
        return $fresult;
    } else {
        $create_updated_details = '';
        $sql_section = 'SELECT * FROM  t_task_allocation WHERE del=1 AND id="' . $ref_task_id . '" ';
        $result_section = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
        $row_section = mysqli_fetch_array($result_section);
        $task_name = $row_section['task_name'];
        $task_id = $row_section['task_id'];
        $task_start_date = $row_section['start_date'];
        $task_target_date = $row_section['target_date'];
        $task_priority = $row_section['priority'];
        $staff_id = $row_section['staff_id'];
        $task_agenda = $row_section['agenda'];
        $task_approved_date = $row_section['approved_date'];
        $circular_agenda = $row_section['circular_agenda'];
        $circular_notes = $row_section['circular_notes'];
        $circular_copyto = $row_section['circular_copyto'];
        $t_created_dt = $row_section['created_dt'];
        $t_created_by = $row_section['created_by'];
        $t_ref_id = $row_section['ref_id'];
        $minutes_meeting = $row_section['minutes_meeting'];
        $minutes_attach = $row_section['minutes_attach'];
        $event_logo = $row_section['event_logo'];
        $event_moto = $row_section['event_moto'];
        $event_invitation = $row_section['event_invitation'];
        $f_task_email = $row_section['t_email'];
        
        
        $ftask_status = $row_section['status'];
        $ftask_closed_date= $row_section['closed_date'];
        $ftask_remarks = $row_section['remarks'];
        $ftask_committee = $row_section['t_committee'];
        $ftask_attendees = $row_section['t_attendees'];
        $ftask_cattendees = '';
        
        $p_task = mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT minutes_meeting, start_date FROM  t_task_allocation WHERE del=1 AND task_name="' . $task_name . '" AND  id!="'.$ref_task_id.'" AND start_date<"'.$task_start_date.'"  ORDER BY start_date DESC LIMIT 0,1'));
        $p_minutes_meeting =$p_task[0]; 
        $p_minutes_meeting_dt=(($p_task[1]!='0000-00-00' && $p_task[1])?' ('.date('d-m-Y',strtotime($p_task[1])).') ': '');
         
                
        $circular_copyto_list = explode(',', $circular_copyto);
        if($ftask_closed_date && $ftask_closed_date!="0000-00-00")$ftask_closed_date=date("d-m-Y",strtotime($ftask_closed_date)); else $ftask_closed_date='';
   
 $event_logo_gallery='';
                if (trim($event_logo) !='') {
             $event_logo_gallery = '
                     <div id="event_logo_link" class="attach_img" >
                     <input type="hidden" name="hd_event_logo" value="' . $event_logo . '" /> 
                     <span class="a_remove" onclick="callRemoveWGI(\'event_logo_link\')"><i class="icon-remove"></i></span>
                     <img src="files/task_document/' . $event_logo . '"  />
                     </div>';
                }
 $event_invitation_gallery='';
                if (trim($event_invitation) !='') {
             $event_invitation_gallery = '
                     <div id="event_invitation_link" class="attach_img" >
                     <input type="hidden" name="hd_event_invitation" value="' . $event_invitation . '" /> 
                     <span class="a_remove" onclick="callRemoveWGI(\'event_invitation_link\')"><i class="icon-remove"></i></span>
                     <img src="files/task_document/' . $event_invitation . '"  />
                     </div>';
                }



        //$minutes_meeting=htmlentities($minutes_meeting, ENT_QUOTES);
        $minutes_attach_str='';
         $web_gallery_list = explode(',', $minutes_attach);
         $image_array=array("jpg", "jpeg", "png", "gif" );
        for ($w = 0; $w < sizeof($web_gallery_list); $w++) {
            if(trim($web_gallery_list[$w])){
                $fname=$web_gallery_list[$w];
                $furl='files/task_document/'.$fname;
                $fnamelist=explode('.',$fname); 
                $imgPreview=strtolower($fnamelist[sizeof($fnamelist)-1]);
                $iurl=$furl;
                if(in_array($imgPreview,$image_array)==false)
                $iurl="img/icon/attachment.png";
                
            $minutes_attach_str .= '
                <div id="mm_att_' . $w . '" class="attach_img">
                <span class="a_remove" onclick="callRemoveWGI(\'mm_att_' . $w . '\')"><i class="icon-remove"></i></span>
                <input type="hidden" name="hd_mattach[]" value="' . $fname . '" />
                <a href="' . $furl . '" target="_blank"><img src="' . $iurl . '"   border="0" /> </a> 
                </div>';
            }
        }
        
        
        
        $sql_media = 'SELECT * FROM  t_task_allocation_media WHERE del=1 AND t_task_allocation_id="' . $ref_task_id . '" ';
        $result_media = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_media);
        $row_media = mysqli_fetch_array($result_media);
        $web_content = $row_media['web_content'];
        $web_gallery = $row_media['web_gallery'];
        $web_facebook = $row_media['web_facebook'];
        $web_twitter = $row_media['web_twitter'];
        $web_instagram = $row_media['web_instagram'];
        $web_youtube = $row_media['web_youtube'];
        
        // $web_content=htmlentities($web_content, ENT_QUOTES);
        $web_gallery_lis = explode(',', $web_gallery);
        for ($w = 0; $w < sizeof($web_gallery_lis); $w++) {
            $web_gallery_li .= '
     <div id="web_gal_' . $w . '" style="float:left;width:150px;">
     <input type="hidden" name="wg_hd_img[]" value="' . $web_gallery_lis[$w] . '" />
     ' . (trim($web_gallery_lis[$w]) ? '<img src="https://www.apdch.edu.in/download/task/' . $web_gallery_lis[$w] . '" style="margin:5px;" width="120px" height="120px"  border="0" />' : '') . '
     <button  type="button" class="btn btn-xs" onclick="callRemoveWGI(\'web_gal_' . $w . '\')">Remove</button>
     </div>';
        }
        $count_copy_to_str = '';
        $copy_to_str = '<ol>';
        $circular_copyto_details = '<select name="copyto_dept[]" id="copyto_dept" class="form-control multiple" multiple>';
        $sql_section = 'SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
        $result_section = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
        while (($row_section = mysqli_fetch_array($result_section)) != false) {
            $c_id = $row_section['id'];
            $category_name = $row_section['name'];
            $category_name = stripslashes($category_name);
            $dept_type_list[$c_id] = $category_name;
            if (in_array($c_id, $circular_copyto_list) == true) {
                $circular_copyto_details .= '<option value="' . $c_id . '" selected>' . htmlentities($category_name, ENT_QUOTES) . '</option>';
                $copy_to_str .= '<li>' . $category_name . '</li>';
                $count_copy_to_str = 1;
            } else
                $circular_copyto_details .= '<option value="' . $c_id . '" >' . htmlentities($category_name, ENT_QUOTES) . '</option>';
        }
        $circular_copyto_details .= '</select>';
        $copy_to_str .= '</ol>';
        if ($task_start_date && $task_start_date !='0000-00-00 00:00:00')
            $task_start_date = date('d-m-Y H:i', strtotime($task_start_date));
        else
            $task_start_date = '';
        if ($task_target_date && $task_target_date !='0000-00-00 00:00:00')
            $task_target_date = date('d-m-Y H:i', strtotime($task_target_date));
        else
            $task_target_date = '';
        if ($task_approved_date && $task_approved_date !='0000-00-00 00:00:00')
            $task_approved_date = date('d-m-Y H:i', strtotime($task_approved_date));
        else
            $task_approved_date = '';
        $task_name = addslashes($task_name);
        $task_id = addslashes($task_id);
        $task_priority = addslashes($task_priority);
        $f_task_email = addslashes($f_task_email);
        $task_agenda = addslashes($task_agenda);
        $emp_list = explode(',', $staff_id);
        $employee_assign_details = array();
        $employee_list_details = array();
        $employee_part_details = array();
        $employee_part_list_details = array();
        $staff_id_search = '';
        $sql_ref = mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT e_department,event_date,from_date,to_date,e_ilocation,e_olocation,e_towner,e_type FROM  tv_academic_event WHERE id="' . $t_ref_id . '"  AND del=1'));
        $fe_department = explode(',', $sql_ref['e_department']);
        $ftask_cattendees = $sql_ref['e_department'];
        $f_event_date = $sql_ref['event_date'];
        $f_from_date = $sql_ref['from_date'];
        $f_to_date = $sql_ref['to_date'];
        $f_e_ilocation = $sql_ref['e_ilocation'];
        $f_e_olocation = $sql_ref['e_olocation'];
        $f_e_towner = $sql_ref['e_towner'];
        $f_e_type = $sql_ref['e_type'];
        $st_list = getDeptStaff($fe_department);
        
        $sql_ltype = mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT sub_category FROM  master_setup WHERE category="Event Type"  AND del=1 AND id="' . $f_e_type . '"')); 
        $f_sevent_list = str_replace(' ','_',strtolower( $sql_ltype['sub_category']));
            
        $process_owner = '';
        foreach ($st_list['array'] as $cid => $cname) {
            if ($cid == $f_e_towner)
                $process_owner = $cname;
        }
        $sql_ltype = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Event Location"  AND del!=0 AND id="' . $f_e_ilocation . '"');
        $row_ltype = mysqli_fetch_array($sql_ltype);
        $ltype_name = $row_ltype['category_name'];
        $venue = $ltype_name . ' ' . $f_e_olocation;
        $commitee_str = '';
        foreach ($fe_department as $deptid) {
            if ($dept_type_list[$deptid])
                $commitee_str .= $dept_type_list[$deptid] . ', ';
        }
        $commitee_str = substr($commitee_str, 0, -2);
        if ($f_event_date && $f_event_date !='0000-00-00')
            $f_event_date = date('d-m-Y', strtotime($f_event_date));
        else
            $f_event_date = '';
        $date_str = '';
        $c_from_date = date('d-m-y', strtotime($f_from_date));
        $c_to_date = date('d-m-y', strtotime($f_to_date));
        $c_to_date1 = strtotime(date('Y-m-d', strtotime($f_to_date)));
        $c_to_date2 = strtotime(date('Y-m-d'));
        
        $agenda_program_date = date('d-m-Y H:i', strtotime($f_from_date));
        if ($c_from_date !=$c_to_date) {
            if ($f_from_date !='0000-00-00 00:00:00' && $f_from_date)
                $date_str = date('d-m-Y h:i a', strtotime($f_from_date));
            if ($f_to_date !='0000-00-00 00:00:00' && $f_to_date)
                $date_str .= ($date_str ? ' - ' : '') . date('d-m-y h:i a', strtotime($f_to_date));
        } else {
            if ($f_from_date !='0000-00-00 00:00:00' && $f_from_date)
                $date_str = date('d-m-Y h:i a', strtotime($f_from_date));
            if ($f_to_date !='0000-00-00 00:00:00' && $f_to_date)
                $date_str .= ($date_str ? ' - ' : '') . date('h:i a', strtotime($f_to_date));
        }
        $f_event_date = $date_str;
        $dept_search = '';
	    $committee_search='';
        foreach ($fe_department as $dept_id) {
            $dept_id = trim($dept_id);
            if ($dept_id) {
			    if(substr($dept_id,0,2)=='c_')
					$committee_search.=" committee_id='".substr($dept_id,2)."' OR";
			    else
                    $dept_search .= " department='$dept_id' OR";
            }
        }
        $to_dtstr = date('Y-m-d');
        $staff_id_search='';
        if ($task_target_date)
            $to_dtstr = date('Y-m-d', strtotime($task_target_date));
        if ($dept_search) {
            $dept_search = " AND (" . substr($dept_search, 0, -2) . ")";
            $sql_stf = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(staff_id) FROM staff_designation_tb WHERE del=1 AND from_date<='$to_dtstr' AND (to_date>='$to_dtstr' OR  to_date='0000-00-00') $dept_search ORDER BY from_date DESC");
            while (($row_stf = mysqli_fetch_array($sql_stf)) != false) {
                $staff_id_search .= " id='" . $row_stf[0] . "' OR";
            }
            
        } 
        if($committee_search){
					$committee_search=" AND (".substr($committee_search,0,-2).")"; 
					 
					$sql_stf=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  staff_id  FROM t_committee_member WHERE del=1 AND from_date<='$to_dtstr' AND 
					(to_date>='$to_dtstr' OR  to_date='0000-00-00') $committee_search ORDER BY s_order ASC");
					while(($row_stf=mysqli_fetch_array($sql_stf))!=false)
					{
							$staff_id_search.=" id='".$row_stf[0]."' OR";
					}
					
			}
			
			  
        
			if ($staff_id_search)
                $staff_id_search = " AND (" . substr($staff_id_search, 0, -2) . ")";    
		
        $employee_details = '<select name="staff_id[]" id="staff_id" multiple="multiple" class="form-control" required onchange="call_assign_employee(\'\')" > ';
        //Sub task Hide ///$sql_section = 'SELECT * FROM  staff_profile_tb WHERE del=1  ' . $member_name_filter_str1 . $staff_id_search . ' AND (releaving_date > DATE(NOW()) OR releaving_date="0000-00-00")  ORDER BY staff_id ASC';
        //Sub task Hide ///$mResult = memberProfile('', $sql_section);
        $sql_section = 'SELECT * FROM  staff_profile_tb WHERE del=1  ' . $member_name_filter_str1 . $staff_id_search . ' AND (releaving_date > DATE(NOW()) OR releaving_date="0000-00-00")  ORDER BY staff_id ASC'; 
        $mResult = memberProfile('', $sql_section);
      
        foreach ($mResult as $member_id => $member_name) {
            if (in_array($member_id, $emp_list) == true) {
                $employee_details .= " <option value='$member_id' selected>$member_name</option>";
                $employee_list_details[$member_id] = $member_name;
            } else
                $employee_details .= " <option value='$member_id'>$member_name</option>";
            $employee_assign_details[] = $member_id . "___" . $member_name;
        }
        $employee_details .= '</select><textarea id="hd_employee_list" style="display:none;">' . htmlentities(implode('_____', $employee_assign_details), ENT_QUOTES) . '</textarea>';
        $assign_employee_list = array();
        if ($mResult[$t_created_by] == '') {
            $mResult1 = memberProfile($t_created_by, '');
            $mResult[$t_created_by] = $mResult1[1] ? $mResult1[1] : $t_created_by;
        }
        /*$create_updated_details = '<strong style="color:#111;">' . $task_id . ' :</strong><br>
Created on ' . date('d-m-y h:i a', strtotime($t_created_dt)) . ' by ' . $mResult[$t_created_by] . '<br>';
        $uresult = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT log_timestamp, log_username FROM log_tb WHERE (log_page="st_task_allocation.php" OR log_page="st_task_allocation")  AND log_operation="Update"  AND log_status="Successful" AND log_description="' . $ref_task_id . '" AND del=1 ORDER BY log_timestamp ASC');
        while (($urow = mysqli_fetch_array($uresult)) != false) {
            $t_updated_dt = $urow[0];
            $t_updated_by = $urow[1];
            if ($mResult[$t_updated_by] == '') {
                $mResult1 = memberProfile($t_updated_by, '');
                $mResult[$t_updated_by] = $mResult1[1] ? $mResult1[1] : $t_updated_by;
            }
            $create_updated_details .= '
Updated on ' . date('d-m-y h:i a', strtotime($t_updated_dt)) . ' by ' . $mResult[$t_updated_by] . '<br>';
        }*/
        $task_type_str = '';
        $task_rtype_str = '';
        $task_type_array = array();
        $task_rtype_array = array();
        $sql_tt = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, title, t_type  FROM  t_task_type WHERE del=1 ORDER BY t_order ASC');
        while (($row_tt = mysqli_fetch_array($sql_tt)) != false) {
            $tt_id = $row_tt['id'];
            $tt_title = $row_tt['title'];
            $tt_type = $row_tt['t_type'];
            if ($tt_type == 'worktype') {
                $task_type_str .= '<option value="' . $tt_id . '">' . $tt_title . '</option>';
                $task_type_array[$tt_id] = $tt_title;
            } else if ($tt_type == 'report') {
                $task_rtype_str .= '<option value="' . $tt_id . '">' . $tt_title . '</option>';
                $task_rtype_array[$tt_id] = $tt_title;
            }
        }
        $div_sub = '<table class="table table-hover" id="sample_1">
                            <thead>
                               <tr> 
							    <th style="background-color:#CCC;">#</th>
							    <th style="background-color:#DDD;">Task Type</th> 
                                <th style="background-color:#CCC;display:none">Sub Task  & Description</th>
								<th style="background-color:#CCC;">&nbsp;</th>
                                <th style="background-color:#DDD;">Start Date</th>
								<th style="background-color:#EEE;">Target Date</th>
								<th style="background-color:#DDD;">Report</th> 
								<th style="background-color:#DDD;">Assign To</th> 
								<th style="background-color:#DDD;">Send SMS</th> 
									<th style="background-color:#DDD;">Participant</th> 
                               	<th style="background-color:#DDD;">&nbsp;</th> 
                              </tr>
                            </thead>
                            <tbody>';
        $subtask_created = array();
        $sql_section = 'SELECT id,task_id,sub_task_name,start_date,target_date, staff_id,sub_task_id,sub_task_details, created_dt, created_by, task_type, report_type,staff_participant FROM t_task_sub_allocation WHERE del=1 AND task_id="' . $ref_task_id . '" ORDER BY id ASC ';
        $result_section = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
        $row_count = mysqli_num_rows($result_section);
        $counter = 0;
        if ($row_count > 0) {
            while (($row_section = mysqli_fetch_array($result_section)) != false) {
                $sub_id = $row_section['id'];
                $sub_tid = $row_section['task_id'];
                $sub_task_name = $row_section['sub_task_name'];
                $sub_start_date = $row_section['start_date'];
                $sub_end_date = $row_section['target_date'];
                $sub_staff_id = $row_section['staff_id'];
                $sub_staff_part = $row_section['staff_participant'];
                $sub_task_id = $row_section['sub_task_id'];
                $sub_task_details = $row_section['sub_task_details'];
                $sub_task_type = $row_section['task_type'];
                $sub_report_type = $row_section['report_type'];
                $t_created_dt = $row_section['created_dt'];
                $t_created_by = $row_section['created_by'];
                $sub_task_details = stripslashes($sub_task_details);
                if ($sub_start_date && $sub_start_date !='0000-00-00 00:00:00')
                    $sub_start_date = date('d-m-Y H:i', strtotime($sub_start_date));
                else
                    $sub_start_date = '';
                if ($sub_end_date && $sub_end_date !='0000-00-00 00:00:00')
                    $sub_end_date = date('d-m-Y H:i', strtotime($sub_end_date));
                else
                    $sub_end_date = '';
                $sub_task_name = addslashes($sub_task_name);
                $sub_employee_list = array();
                $sub_employee_list = explode(',', $sub_staff_id);
                $sub_employee_part_list = array();
                $sub_employee_part_list = explode(',', $sub_staff_part);
                if ($mResult[$t_created_by] == '') {
                    $mResult1 = memberProfile($t_created_by, '');
                    $mResult[$t_created_by] = $mResult1[1] ? $mResult1[1] : $t_created_by;
                }
               /* $create_updated_details .= '<strong style="color:#111;">' . $sub_task_id . ' :</strong><br> 
			Created on ' . date('d-m-y h:i a', strtotime($t_created_dt)) . ' by ' . $mResult[$t_created_by] . '<br>';
                $uresult = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT log_timestamp, log_username FROM log_tb WHERE (log_page="st_task_allocation.php" OR log_page="st_task_allocation") AND log_operation="ST Update"  AND log_status="Successful" AND log_description="' . $sub_id . '" AND del=1 ORDER BY log_timestamp ASC');
                while (($urow = mysqli_fetch_array($uresult)) != false) {
                    $t_updated_dt = $urow[0];
                    $t_updated_by = $urow[1];
                    if ($mResult[$t_updated_by] == '') {
                        $mResult1 = memberProfile($t_updated_by, '');
                        $mResult[$t_updated_by] = $mResult1[1] ? $mResult1[1] : $t_updated_by;
                    }
                    $create_updated_details .= '
			Updated on ' . date('d-m-y h:i a', strtotime($t_updated_dt)) . ' by ' . $mResult[$t_updated_by] . '<br>';
                }*/
                $sub_assign_emp = array();
                $sql_temp = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(staff_id) FROM t_task_tb WHERE del=1 AND task_id='$ref_task_id' AND sub_task_id='$sub_id'");
                while (($row_temp = mysqli_fetch_array($sql_temp)) != false) {
                    $sub_assign_emp[] = $row_temp[0];
                }
                $sub_employee_details = '<select name="emp_assign_' . $counter . '[]" id="emp_assign_' . $counter . '"  multiple="multiple"   class="form-control" onchange="call_assign_check(' . $counter . ')">';
                foreach ($employee_list_details as $emp_id => $emp_name) {
                    if (in_array($emp_id, $sub_employee_list) == true) {
                        $sub_employee_details .= " <option value='$emp_id' selected>$emp_name</option>";
                        $assign_employee_list[] = $emp_id;
                    } else
                        $sub_employee_details .= " <option value='$emp_id'>$emp_name</option>";
                }
                $sub_employee_details .= '</select>';
                $subassigndetails .= '<input type="hidden" name="hd_emp_assign[]" id="hd_emp_assign_' . $counter . '" value="' . implode(',', $sub_assign_emp) . '" />';
                $sub_employee_part_details = '<select name="emp_part_' . $counter . '[]" id="emp_part_' . $counter . '"  multiple="multiple"   class="form-control" onchange="call_part_check(' . $counter . ')">';
                foreach ($employee_list_details as $emp_id => $emp_name) {
                    if (in_array($emp_id, $sub_employee_part_list) == true) {
                        $sub_employee_part_details .= " <option value='$emp_id' selected>$emp_name</option>";
                        $part_employee_list[] = $emp_id;
                    } else
                        $sub_employee_part_details .= " <option value='$emp_id'>$emp_name</option>";
                }
                $sub_employee_part_details .= '</select>';
                $subpartdetails .= '<input type="hidden" name="hd_emp_part[]" id="hd_emp_part_' . $counter . '" value="' . implode(',', $sub_part_emp) . '" />';
                $btn = '';
                if ($row_count == ($counter + 1))
                    $btn = '<input name="button" id="button_' . ($counter + 1) . '" type="button" class="btn btn-info" onClick="call_add_rows()" value="+" />';
                $task_type_str1 = '';
                foreach ($task_type_array as $fid => $fname) {
                    if ($sub_task_type == $fid)
                        $task_type_str1 = '<input type="hidden" id="stask_type_' . $counter . '" name="stask_type[]"  value="' . $fid . '" />' . $fname . '';
                    /*else
$task_type_str1.='<option value="'.$fid.'">'.$fname.'</option>';*/
                }
                $task_rtype_str1 = '';
                foreach ($task_rtype_array as $fid => $fname) {
                    if ($sub_report_type == $fid)
                        $task_rtype_str1 .= '<option value="' . $fid . '" selected>' . $fname . '</option>';
                    else
                        $task_rtype_str1 .= '<option value="' . $fid . '">' . $fname . '</option>';
                }
                $div_sub .= '<tr class="odd gradeX"> 
 <td><input class="form-control" name="sub_task_id[]" id="sub_task_id_' . $counter . '" type="hidden" value="' . $sub_task_id . '" ><span id="sub_task_id_' . $counter . '">' . $sub_task_id . '</span></td>
 <td>' . $task_type_str1 . '<input class="form-control" name="sub_taskid[]" id="sub_taskid_' . $counter . '" type="hidden" size="50" maxlength="100" value="' . $sub_id . '"  ></td>
<td style="display:none"> <input class="form-control" name="sub_task[]" id="sub_task_' . $counter . '" type="text" size="50"  value="' . $sub_task_name . '" > </td>
<td><a data-toggle="modal" href="#myModal2"   style="color:#0000CC; text-decoration:underline;" onclick="call_subtaskdetails(' . $counter . ')">Details</a>
<textarea   name="subtask_description[]" id="subtask_description_' . $counter . '" style="display:none;" >' . htmlentities($sub_task_details, ENT_QUOTES) . '</textarea></td>
<td><input name="from_date[]" id="from_date_' . $counter . '" type="text" class="form-control dtcalendar" onChange="changedaterange(\'' . $counter . '\',\'from\')"   autocomplete="off" value="' . $sub_start_date . '"></td>
<td><input name="to_date[]" id="to_date_' . $counter . '" type="text" class="form-control dtcalendar" onChange="changedaterange(\'' . $counter . '\',\'to\')"  autocomplete="off" value="' . $sub_end_date . '" ></td>
<td><select class="form-control " id="stask_report_' . $counter . '" name="stask_report[]" style="width:80px;">' . $task_rtype_str1 . '</select></td>
<td id="assign_' . $counter . '">' . $sub_employee_details . '</td>
<td id="sms_' . $counter . '"><input class="form-control" name="sms[]" id="sms_' . $counter . '" type="checkbox" value="1" ></td>
<td id="part_' . $counter . '">' . $sub_employee_part_details . '</td>
<td>' . $btn . '</td>
</tr>';
                $counter++;
            }
        } else {
            $div_sub .= ' <tr class="odd gradeX"> 
	   <td><input class="form-control" name="sub_task_id[]" id="sub_task_id_0" type="hidden" value="' . $task_id . 'A" ><span id="sub_task_id_0">' . $task_id . 'A</span></td>
	     <td><select class="form-control " id="stask_type_0" name="stask_type[]" style="width:80px;">' . $task_type_str . '</select></td>
	   <td style="display:none"><input class="form-control" name="sub_task[]" id="sub_task_0" type="text" size="50"  ></td>
								<td><a data-toggle="modal" href="#myModal2"  style="color:#0000CC; text-decoration:underline;" onclick="call_subtaskdetails(0)">Details</a>
								<textarea   id="subtask_description_0" name="subtask_description[]" style="display:none;" ></textarea></td>
                                <td><input name="from_date[]" id="from_date_0" type="text" class="form-control dtcalendar" onChange="changedaterange(\'0\',\'from\')"   autocomplete="off"></td>
								<td><input name="to_date[]" id="to_date_0" type="text" class="form-control dtcalendar" onChange="changedaterange(\'0\',\'to\')"  autocomplete="off" ></td>
                                <td><select class="form-control " id="stask_report_0" name="stask_report[]" style="width:80px;">' . $task_rtype_str . '</select></td>
								<td id="assign_0"><select name="emp_assign_0[]" id="emp_assign_0"  multiple="multiple"   class="form-control"></select></td>
								<td id="sms_' . $counter . '"><input class="form-control" name="sms[]" id="sms_0" type="checkbox" value="1" ></td>
								<td id="part_0"><select name="emp_part_0[]" id="emp_part_0"  multiple="multiple"   class="form-control"></select></td>
                                <td><input name="button" id="button_1" type="button" class="btn btn-info" onClick="call_add_rows()" value="+" /></td>
                              </tr>';
        }
        if (sizeof($assign_employee_list) > 1)
            $assign_employee_list = array_unique($assign_employee_list);
        if (sizeof($part_employee_list) > 1)
            $part_employee_list = array_unique($part_employee_list);
        $sub_assign_emp = array();
        $sql_temp = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(staff_id) FROM t_task_tb WHERE del=1 AND task_id='$ref_task_id' ");
        while (($row_temp = mysqli_fetch_array($sql_temp)) != false) {
            $sub_assign_emp[] = $row_temp[0];
        }
        $div_sub .= '</tbody>
	  </table><input type="hidden" id="hd_employee_list" name="hd_employee_list" value="' . implode(',', $sub_assign_emp) . '" />' . $subassigndetails . '
	  ';
        /*************************Agenda *************************/
        $div_circular_agenda1 = '<table style="font-family: Arial, Helvetica, sans-serif;font-size: 12px;line-height: 25px;" id="sample_cagenda">
                            <thead>
                               <tr> 
							    <th style="border-bottom: 1px solid #CCC;width:30px;">#</th>
                                <th style="border-bottom: 1px solid #CCC;width:150px;text-align:left;"> Date</th>
								<th style="border-bottom: 1px solid #CCC;width:30px;text-align:left;display:none;" >Duration</th> 
								<th style="border-bottom: 1px solid #CCC;width:250px;text-align:left;">Title</th> 
								<th style="border-bottom: 1px solid #CCC;width:20px;text-align:left;">Whom</th>
								<th style="border-bottom: 1px solid #CCC;">&nbsp;</th> 
                              </tr>
                            </thead>
                            <tbody>';
        $div_agenda = '<table class="table table-hover" id="sample_agenda">
                            <thead>
                               <tr> 
							    <th style="background-color:#CCC;">#</th>
                                <th style="background-color:#DDD;"> Date</th>
								<th style="background-color:#DDD;display:none;">Duration</th> 
								<th style="background-color:#DDD;">Title</th> 
								<th style="background-color:#DDD;">Whom</th>
								<th style="background-color:#DDD;">&nbsp;</th> 
                              </tr>
                            </thead>
                            <tbody>';
        $sql_agenda = 'SELECT id,t_task_allocation_id,agenda_date,agenda_duration,agenda_title, agenda_whom, created_dt, created_by FROM t_task_allocation_agenda WHERE del=1 AND  t_task_allocation_id="' . $ref_task_id . '" ORDER BY id ASC ';
        // $div_agenda.=$sql_agenda;
        $result_agenda = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_agenda);
        $row_count_agenda = mysqli_num_rows($result_agenda);
        $counter = 0;
        if ($row_count_agenda > 0) {
            while (($row_agenda = mysqli_fetch_array($result_agenda)) != false) {
                $agenda_id = $row_agenda['id'];
                $agenda_tid = $row_agenda['t_task_allocation_id'];
                $agenda_date = $row_agenda['agenda_date'];
                $agenda_duration = $row_agenda['agenda_duration'];
                $agenda_title = $row_agenda['agenda_title'];
                $agenda_whom = $row_agenda['agenda_whom'];
                $agenda_created_dt = $row_agenda['created_dt'];
                $agenda_created_by = $row_agenda['created_by'];
                if ($agenda_date && $agenda_date !='0000-00-00 00:00:00')
                    $agenda_date = date('d-m-Y H:i', strtotime($agenda_date));
                else
                    $agenda_date = '';
                $btn = '';
                if ($row_count_agenda == ($counter + 1))
                    $btn = '<input name="button" id="agenda_button_' . ($counter + 1) . '" type="button" class="btn btn-info" onClick="call_agenda_add_rows()" value="+" />';
                $div_agenda .= '<tr class="odd gradeX"> 
 <td><input class="form-control" name="agenda_id[]" id="agenda_id_' . $counter . '" type="hidden" value="' . $agenda_id . '" >' . ($counter + 1) . '</td>
<td><input name="agenda_date[]" id="agenda_date_' . $counter . '" type="text" class="form-control dtcalendar agenda_date"  autocomplete="off" value="' . $agenda_date . '" style="width:170px;"></td>
<td style="display:none;"><input class="form-control" name="agenda_duration[]" id="agenda_duration_' . $counter . '" type="text" value="' . $agenda_duration . '" style="width:80px;"></td>
<td><input class="form-control" name="agenda_title[]" id="agenda_title_' . $counter . '" type="text" value="' . $agenda_title . '" ></td>
<td><input class="form-control" name="agenda_whom[]" id="agenda_whom_' . $counter . '" type="text" value="' . $agenda_whom . '" ></td>
<td>' . $btn . '</td>
</tr>';
                $div_circular_agenda1 .= '<tr class="odd gradeX"> 
 <td>' . ($counter + 1) . '</td>
<td>' . $agenda_date . '</td>
<td style="display:none;">' . $agenda_duration . '</td>
<td nowrap>' . $agenda_title . '</td>
<td nowrap>' . $agenda_whom . '</td>
</tr>';
                $counter++;
            }
        } else {
            $div_agenda .= ' <tr class="odd gradeX"> 
	   <td><input class="form-control" name="agenda_id[]" id="agenda_id_0" type="hidden" >1</td>
       <td><input name="agenda_date[]" id="agenda_date_0" type="text" class="form-control dtcalendar agenda_date"  value="' . $agenda_program_date . '"  autocomplete="off" style="width:170px;"></td>
	   <td style="display:none;"><input class="form-control" name="agenda_duration[]" id="agenda_duration_0" type="text" style="width:80px;"></td>
       <td ><input class="form-control" name="agenda_title[]" id="agenda_title_0" type="text"  ></td>
       <td ><input class="form-control" name="agenda_whom[]" id="agenda_whom_0" type="text" ></td>
       <td><input name="button" id="agenda_button_1" type="button" class="btn btn-info" onClick="call_agenda_add_rows()" value="+" /></td>
       </tr>';
        }
        $div_agenda .= '</tbody>
	  </table>';
        $div_circular_agenda1 .= '</tbody> </table>';
        
        
        /*************************MM Agenda *************************/
        $div_circular_agenda = '<table style="font-family: Arial, Helvetica, sans-serif;font-size: 12px;line-height: 25px;" id="sample_cagenda">
                            <thead>
                               <tr> 
							    <th style="border-bottom: 1px solid #CCC;width:30px;">#</th> 
								<th style="border-bottom: 1px solid #CCC;width:95%;text-align:left;">Title</th>  
								<th style="border-bottom: 1px solid #CCC;width:4%;">&nbsp;</th> 
                              </tr>
                            </thead>
                            <tbody>';
           $mm_agenda_details = '<div class="form-group"> <label for="minutes_meeting" class="control-label col-sm-8">Agenda </label> </div>
           <div class="form-group"><div class="col-sm-10"> <table class="table table-hover" id="sample_mm_agenda">
                            <thead>
                               <tr> 
							 <th style="background-color:#CCC;">#</th> 
								<th style="background-color:#EEE;">Title</th>  
                               	<th style="background-color:#DDD;">&nbsp;</th> 
                              </tr>
                            </thead>
                            <tbody>';
        $sql_agenda = 'SELECT id, agenda_title  FROM t_task_allocation_mmagenda WHERE del=1 AND  t_task_allocation_id="' . $ref_task_id . '" ORDER BY id ASC ';
        // $div_agenda.=$sql_agenda;
        $result_agenda = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_agenda);
        $row_count_agenda = mysqli_num_rows($result_agenda);
        $counter = 0;
        if ($row_count_agenda > 0) {
            while (($row_agenda = mysqli_fetch_array($result_agenda)) != false) {
                $agenda_id = $row_agenda['id']; 
                $agenda_title = $row_agenda['agenda_title']; 
                
                $btn = '';
                if ($row_count_agenda == ($counter + 1))
                    $btn = '<input name="button" id="mm_agenda_button_' . ($counter + 1) . '" type="button" class="btn btn-info" onClick="call_mm_agenda_add_rows()" value="+" />';
                $mm_agenda_details .= '<tr class="odd gradeX"> 
                    <td><input class="form-control" name="mm_agenda_id[]" id="mm_agenda_id_' . $counter . '" type="hidden" value="' . $agenda_id . '" >' . ($counter + 1) . '</td>
                    <td><input class="form-control" name="mm_agenda_title[]" id="mm_agenda_title_' . $counter . '" type="text" value="' . $agenda_title . '" ></td>
                    <td>' . $btn . '</td>
                    </tr>';
              $div_circular_agenda .= '<tr class="odd gradeX"> 
                     <td valign="top">' . ($counter + 1) . '</td> 
                    <td >' . $agenda_title . '</td> 
                    </tr>';
                $counter++;
            }
        } else {
            $mm_agenda_details .= ' <tr class="odd gradeX"> 
	   <td><input class="form-control" name="mm_agenda_id[]" id="mm_agenda_id_0" type="hidden" >1</td>
       <td ><input class="form-control" name="mm_agenda_title[]" id="mm_agenda_title_0" type="text"  ></td> 
       <td><input name="button" id="mm_agenda_button_1" type="button" class="btn btn-info" onClick="call_mm_agenda_add_rows()" value="+" /></td>
       </tr>';
        }     
        
        $mm_agenda_details .= '</table></div></div>';
        $div_circular_agenda .= '</tbody> </table>';
           
                             
        /*************************Participate *************************/
        $participator_str = '';
        $participator_array = array();
        $sql_p = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, title FROM  t_participator_setup WHERE del=1 ORDER BY t_order ASC');
        while (($row_p = mysqli_fetch_array($sql_p)) != false) {
            $pp_id = $row_p['id'];
            $pp_title = $row_p['title'];
            $participator_str .= '<option value="' . $pp_id . '">' . $pp_title . '</option>';
            $participator_array[$pp_id] = $pp_title;
        }
        $div_part = '	   <table class="table table-hover" id="sample_participate">
                            <thead>
                             <tr>
    <th rowspan="2" style="background-color:#CCC;">#</th>
    <th rowspan="2" style="background-color:#DDD;">Participators</th>
    <th rowspan="2" style="background-color:#CCC;">Member</th>
    <th colspan="3" style="background-color:#DDD;text-align:center;">Planned</th>';
 $aflag=0;
     if($c_to_date2 > $c_to_date1 ){
    $div_part .= '<th colspan="3" style="background-color:#CCC;text-align:center;">Actual</th>';
    $aflag=1;
     }
    $div_part .= '<th rowspan="2" style="background-color:#DDD;">&nbsp;</th>
  </tr>
                             <tr>
                               <th style="background-color:#DDD;"> Nos.</th>
                               <th style="background-color:#EEE;"> Registration</th>
                               <th style="background-color:#EEE;">Amount</th>';
                               if($c_to_date2 > $c_to_date1 ){
                                $div_part .= '<th style="background-color:#DDD;"> Nos.</th>
                               <th style="background-color:#EEE;">Registration</th>
                               <th style="background-color:#EEE;">Amount</th>';
                               }
                              $div_part .= '</tr>
                            </thead>
                            <tbody>';
        $sql_part = 'SELECT id,t_task_allocation_id,participator_id,participator_member,participator_count, participator_registration, participator_amount,participator_acount, participator_aregistration, participator_aamount,created_dt, created_by FROM t_task_allocation_participator WHERE del=1 AND  t_task_allocation_id="' . $ref_task_id . '" ORDER BY id ASC ';
        // $div_agenda.=$sql_agenda;
        $result_part = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_part);
        $row_count_part = mysqli_num_rows($result_part);
        $counter = 0;
        if ($row_count_part > 0) {
            while (($row_part = mysqli_fetch_array($result_part)) != false) {
                $part_id = $row_part['id'];
                $part_tid = $row_part['t_task_allocation_id'];
                $participator_id = $row_part['participator_id'];
                $participator_member = $row_part['participator_member'];
                $participator_count = $row_part['participator_count'];
                $participator_registration = $row_part['participator_registration'];
                $participator_amount = $row_part['participator_amount'];
                $participator_acount = $row_part['participator_acount'];
                $participator_aregistration = $row_part['participator_aregistration'];
                $participator_aamount = $row_part['participator_aamount'];
                $participator_created_dt = $row_part['created_dt'];
                $participator_created_by = $row_part['created_by'];
                $participator_str1 = '';
                foreach ($participator_array as $pid => $ptitle) {
                    if ($participator_id == $pid)
                        $participator_str1 .= '<option value="' . $pid . '" selected>' . $ptitle . '</option>';
                    else
                        $participator_str1 .= '<option value="' . $pid . '">' . $ptitle . '</option>';
                }
                $c1 = $c2 = '';
                if ($participator_registration == 1) {
                    $c1 = 'checked';
                    $c2 = '';
                } else {
                    $c1 = '';
                    $c2 = 'disabled';
                }
                $c3 = $c4 = '';
                if ($participator_aregistration == 1) {
                    $c3 = 'checked';
                    $c4 = '';
                } else {
                    $c3 = '';
                    $c4 = 'disabled';
                }
                $btn = '';
                if ($row_count_part == ($counter + 1))
                    $btn = '<input name="button" id="part_button_' . ($counter + 1) . '" type="button" class="btn btn-info" onClick="call_part_add_rows('.$aflag.')" value="+" />';
                $div_part .= '<tr class="odd gradeX"> 
 <td><input class="form-control" name="part_id[]" id="part_id_' . $counter . '" type="hidden" value="' . $part_id . '" >' . ($counter + 1) . '</td>
<td><select class="form-control " id="part_participator_' . $counter . '" name="part_participator[]" >' . $participator_str1 . '</select></td>
<td ><input class="form-control" name="part_member[]" id="part_member_' . $counter . '" type="text" value="' . $participator_member . '" ></td>
<td><input class="form-control" name="part_member_count[]" id="part_member_count_' . $counter . '" type="text" value="' . $participator_count . '"   style="width:80px;"></td>
<td><input class="form-control" name="part_register[' . $counter . ']" id="part_register_' . $counter . '" type="checkbox" ' . $c1 . ' onclick="CalPartAmount(' . $counter . ')" ></td>
<td><input class="form-control" name="part_amount[' . $counter . ']" id="part_amount_' . $counter . '" type="text" ' . $c2 . ' value="' . $participator_amount . '" style="width:80px;"></td>';
 if($c_to_date2 > $c_to_date1 ){
 $div_part .= '<td><input class="form-control" name="part_member_acount[]" id="part_member_acount_' . $counter . '" type="text" value="' . $participator_acount . '"   style="width:80px;"></td>
<td><input class="form-control" name="part_aregister[' . $counter . ']" id="part_aregister_' . $counter . '" type="checkbox" ' . $c3 . ' onclick="CalPartAAmount(' . $counter . ')" ></td>
<td><input class="form-control" name="part_aamount[' . $counter . ']" id="part_aamount_' . $counter . '" type="text" ' . $c4 . ' value="' . $participator_aamount . '" style="width:80px;"></td>';
}
$div_part .= '<td>' . $btn . '</td>
</tr>';
                $counter++;
            }
        } else {
            $div_part .= ' <tr class="odd gradeX">
	   <td><input class="form-control" name="part_id[]" id="part_id_0" type="hidden" >1</td>
       <td><select name="part_participator[]" id="part_participator_0" class="form-control">' . $participator_str . '</select></td>
	   <td><input class="form-control" name="part_member[]" id="part_member_0" type="text" ></td>
       <td ><input class="form-control" name="part_member_count[]" id="part_member_count_0" type="text"  style="width:80px;" ></td>
       <td ><input class="form-control" name="part_register[0]" id="part_register_0" type="checkbox"  onclick="CalPartAmount(0)"></td>
        <td ><input class="form-control" name="part_amount[0]" id="part_amount_0" type="text" style="width:80px;" disabled ></td>';
         if($c_to_date2 > $c_to_date1 ){
         $div_part .= '<td ><input class="form-control" name="part_member_acount[]" id="part_member_acount_0" type="text"  style="width:80px;" ></td>
       <td ><input class="form-control" name="part_aregister[0]" id="part_aregister_0" type="checkbox"  onclick="CalPartAAmount(0)"></td>
        <td ><input class="form-control" name="part_aamount[0]" id="part_aamount_0" type="text" style="width:80px;" disabled ></td>';
         }
       $div_part .= '<td><input name="button" id="part_button_1" type="button" class="btn btn-info" onClick="call_part_add_rows('.$aflag.')" value="+" /></td>
       </tr>';
        }
        $div_part .= '</tbody>
	  </table>';
        /*************************Organization *************************/
        $organization_str = '';
        $organization_array = array();
        $sql_o = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, title FROM  t_organization_setup WHERE del=1 ORDER BY t_order ASC');
        while (($row_o = mysqli_fetch_array($sql_o)) != false) {
            $oo_id = $row_o['id'];
            $oo_title = $row_o['title'];
            $organization_str .= '<option value="' . $oo_id . '">' . $oo_title . '</option>';
            $organization_array[$oo_id] = $oo_title;
        }
        $div_organ = ' <table class="table table-hover" id="sample_organization">
                            <thead>
                                <tr>
    <th rowspan="2" style="background-color:#CCC;">#</th>
    <th rowspan="2" style="background-color:#DDD;">Partners/Sponsors</th>
    <th rowspan="2" style="background-color:#CCC;">Name</th>
    <th rowspan="2" style="background-color:#DDD;">Logo</th>
    <th rowspan="2" style="background-color:#DDD;">&nbsp;</th> ';
    $aflag=0;
    if($c_to_date2 > $c_to_date1 ){
        $aflag=1;
    $div_organ .= '<th colspan="2" style="background-color:#CCC;text-align:center;">Sponsored </th>
                            <th rowspan="2" style="background-color:#DDD;">&nbsp;</th>
  </tr>
                                <tr>
                                  <th style="background-color:#CCC;">Planned</th>
                                  <th style="background-color:#DDD;">Actual</th>
                                </tr>';
    }
    else{
        $div_organ .='<th   style="background-color:#CCC;text-align:center;">Sponsored </th> 
  </tr>
                                <tr>
                                  <th style="background-color:#CCC;">Planned</th> 
                                </tr>';
    }
               $div_organ .='
                            </thead>
                            <tbody>';
                            
        $sql_organ = 'SELECT id,t_task_allocation_id,organization_id,organ_name,organ_logo,organ_amount,organ_aamount,  created_dt, created_by FROM t_task_allocation_organization WHERE del=1 AND  t_task_allocation_id="' . $ref_task_id . '" ORDER BY id ASC ';
        $result_organ = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_organ);
        $row_count_organ = mysqli_num_rows($result_organ);
        $counter_organ = 0;
        if ($row_count_organ > 0) {
            while (($row_organ = mysqli_fetch_array($result_organ)) != false) {
                $organ_id = $row_organ['id'];
                $organ_tid = $row_organ['t_task_allocation_id'];
                $organization_id = $row_organ['organization_id'];
                $organ_name = $row_organ['organ_name'];
                $organ_logo = $row_organ['organ_logo'];
                $organ_amount = $row_organ['organ_amount'];
                $organ_aamount = $row_organ['organ_aamount'];
                $organ_created_dt = $row_organ['created_dt'];
                $organ_created_by = $row_organ['created_by'];
                $organ_gallery='';
                if (trim($organ_logo) !='') {
                $organ_gallery = '
                     <div id="organ_link_' . $counter_organ . '" class="attach_img" >
                     <input type="hidden" name="hd_organ_logo_' . $counter_organ . '" value="' . $organ_logo . '" /> 
                     <span class="a_remove" onclick="callRemoveWGI(\'organ_link_' . $counter_organ . '\')"><i class="icon-remove"></i></span>
                     <img src="files/task_document/' . $organ_logo . '"  />
                     </div>';
                }
                $organization_str1 = '';
                foreach ($organization_array as $oid => $otitle) {
                    if ($organization_id == $oid)
                        $organization_str1 .= '<option value="' . $oid . '" selected>' . $otitle . '</option>';
                    else
                        $organization_str1 .= '<option value="' . $oid . '">' . $otitle . '</option>';
                }
                $btn = '';
                if ($row_count_organ == ($counter_organ + 1))
                    $btn = '<input name="button" id="organ_button_' . ($counter_organ + 1) . '" type="button" class="btn btn-info" onClick="call_organ_add_rows('.$aflag.')" value="+" />';
                $div_organ .= '<tr class="odd gradeX"> 
 <td><input class="form-control" name="organ_id[]" id="organ_id_' . $counter_organ . '" type="hidden" value="' . $organ_id . '" >' . ($counter_organ + 1) . '</td>
<td><select class="form-control " id="organ_organization_' . $counter_organ . '" name="organ_organization[]" >' . $organization_str1 . '</select></td>
<td ><input class="form-control" name="organ_name[]" id="organ_name_' . $counter_organ . '" type="text" value="' . $organ_name . '" ></td>
<td><input class="form-control single_upload" name="tattach" id="organ_logo_' . $counter_organ . '" type="file" value="' . $organ_logo . '"  >
<span id="progress_organ_logo_' . $counter_organ . '"></span></td>
<td id="panel_organ_logo_' . $counter_organ . '">' . $organ_gallery . '</td>  
<td ><input class="form-control" name="organ_amount[]" id="organ_amount_' . $counter_organ . '" type="text" value="' . $organ_amount . '" style="width:80px"></td>';
if($c_to_date2 > $c_to_date1 ){
$div_organ .= '<td ><input class="form-control" name="organ_aamount[]" id="organ_aamount_' . $counter_organ . '" type="text" value="' . $organ_aamount . '" style="width:80px"></td>';
}
$div_organ .= '<td>' . $btn . '</td>
</tr>';
                $counter_organ++;
            }
        } else {
            $div_organ .= ' <tr class="odd gradeX">
	   <td><input class="form-control" name="organ_id[]" id="organ_id_0" type="hidden" >1</td>
       <td><select name="organ_organization[]" id="organ_organization_0" class="form-control">' . $organization_str . '</select></td>
	   <td><input class="form-control" name="organ_name[]" id="organ_name_0" type="text" ></td>
       <td ><input class="form-control single_upload" name="tattach" id="organ_logo_0" type="file"   >
        <span id="progress_organ_logo_0"></span></td>
        <td id="panel_organ_logo_0"></td> 
        <td><input class="form-control" name="organ_amount[]" id="organ_amount_0" type="text" style="width:80px"></td>
	   ';
	   
if($c_to_date2 > $c_to_date1 ){
$div_organ .= '<td><input class="form-control" name="organ_aamount[]" id="organ_aamount_0" type="text" style="width:80px"></td>';
 
}
       $div_organ .= '<td><input name="button" id="organ_button_1" type="button" class="btn btn-info" onClick="call_organ_add_rows('.$aflag.')" value="+" /></td>
       </tr>';
        }
        $div_organ .= '</tbody>
	  </table>';
        /*************************Photo Gallery *************************/
        $div_photo = '<table class="table table-hover" id="sample_photo">
                            <thead>
                               <tr> 
							    <th style="background-color:#CCC;">#</th>
								<th style="background-color:#DDD;">Title</th> 
								<th style="background-color:#DDD;">Pictures</th> 
								<th style="background-color:#DDD;">&nbsp;</th> 
									<th style="background-color:#DDD;">&nbsp;</th> 
                              </tr>
                            </thead>
                            <tbody>';
        $sql_photo = 'SELECT id,t_task_allocation_id,photo_title,photo_pictures,  created_dt, created_by FROM t_task_allocation_photo WHERE del=1 AND  t_task_allocation_id="' . $ref_task_id . '" ORDER BY id ASC ';
        $result_photo = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_photo);
        $row_count_photo = mysqli_num_rows($result_photo);
        $counter_photo = 0;
        if ($row_count_photo > 0) {
            while (($row_photo = mysqli_fetch_array($result_photo)) != false) {
                $photo_id = $row_photo['id'];
                $photo_tid = $row_photo['t_task_allocation_id'];
                $photo_title = $row_photo['photo_title'];
                $photo_pictures = $row_photo['photo_pictures'];
                $photo_created_dt = $row_photo['created_dt'];
                $photo_created_by = $row_photo['created_by'];
                $photo_pictures_li = '';
                if ($photo_pictures !="") {
                    $photo_pictures_lis = explode(',', $photo_pictures);
                    for ($w = 0; $w < sizeof($photo_pictures_lis); $w++) {
                        $photo_pictures_li .= '
     <div id="photo_gal_' . $photo_id . '_' . $w . '" class="attach_img" >
     <input type="hidden" name="hd_photo_pictures_' . $counter_photo . '[]" value="' . $photo_pictures_lis[$w] . '" /> 
     <span class="a_remove" onclick="callRemoveWGI(\'photo_gal_' . $photo_id . '_' . $w . '\')"><i class="icon-remove"></i></span> 
     ' . (trim($photo_pictures_lis[$w]) ? '<img src="files/task_document/' . $photo_pictures_lis[$w] . '" />' : '') . '
     
     </div>';
                    }
                }
                /*
 $photo_gallery='
     <div id="photo_link_'.$counter_photo.'" style="float:left;width:120px;">
     <input type="hidden" name="photo_hd_img['.$counter_photo.']" value="'.$photo_pictures.'" />';
     if($photo_pictures!=''){
     $photo_gallery.=' <img src="https://www.apdch.edu.in/download/task/'.$photo_pictures.'" style="margin:5px;" width="100px" height="100px"  border="0" /><button  type="button" class="btn btn-xs" onclick="callRemoveWGI(\'photo_link_'.$counter_photo.'\')">Remove</button>';
	   }
     $photo_gallery.=' </div>';
     */
                $btn = '';
                if ($row_count_photo == ($counter_photo + 1))
                    $btn = '<input name="button" id="photo_button_' . ($counter_photo + 1) . '" type="button" class="btn btn-info" onClick="call_photo_add_rows()" value="+" />';
                $div_photo .= '<tr class="odd gradeX"> 
 <td><input class="form-control" name="photo_id[]" id="photo_id_' . $counter_photo . '" type="hidden" value="' . $photo_id . '" >' . ($counter_photo + 1) . '</td>
<td ><input class="form-control" name="photo_title[]" id="photo_title_' . $counter_photo . '" type="text" value="' . $photo_title . '" ></td>
<td><input class="form-control multi_upload" name="tattach" id="photo_pictures_' . $counter_photo . '" type="file"    multiple="true" >
<span id="progress_photo_pictures_' . $counter_photo . '"></span></td>
<td id="panel_photo_pictures_' . $counter_photo . '">' . $photo_pictures_li . '</td>
<td>' . $btn . '</td>
</tr>';
                $counter_photo++;
            }
        } else {
            $div_photo .= ' <tr class="odd gradeX">
	   <td><input class="form-control" name="photo_id[]" id="photo_id_0" type="hidden" >1</td>
	   <td><input class="form-control" name="photo_title[]" id="photo_title_0" type="text" ></td>
       <td ><input class="form-control multi_upload" name="tattach" id="photo_pictures_0" type="file"   multiple="true" >
       <span id="progress_photo_pictures_0"></span></td>
       <td id="panel_photo_pictures_0"></td>
       <td><input name="button" id="photo_button_1" type="button" class="btn btn-info" onClick="call_photo_add_rows()" value="+" /></td>
       </tr>';
        }
        $div_photo .= '</tbody>
	  </table>';
	  
	  $letter_details='<table class="table table-hover" id="task_letter">
                                <thead>
                                    <tr>
                                        <th style="background-color:#CCC;">#</th>
                                        <th style="background-color:#CCC;">Title</th>
                                        <th style="background-color:#DDD;">Responsibilty</th> 
                                    </tr>
                                </thead>
                                <tbody>';
        $sql_photo = 'SELECT * FROM t_task_allocation_letter WHERE del=1 AND  t_task_allocation_id="' . $ref_task_id . '" ORDER BY id ASC ';
        $result_photo = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_photo);
        $row_count_photo = mysqli_num_rows($result_photo);
            $sel_opt=array("Pooja & Decoration", "Seating Arrangement", "Food & Snacks", "Transport", "Information Technology", "Electrician");
        if($row_count_photo>0){ 
            $lcount=0;
            while (($row_photo = mysqli_fetch_array($result_photo)) != false) {
                $letter_id = $row_photo['id'];
                $letter_title = $row_photo['letter_title'];
                $letter_incharge = $row_photo['letter_incharge'];
                $letter_description = $row_photo['letter_description'];
                $letter_id=stripslashes($letter_id);
                $letter_title=stripslashes($letter_title);
                $letter_incharge=stripslashes($letter_incharge);
                $letter_description=stripslashes($letter_description);
                
                /*$sel_title='';
                $sel_flag=0;
                $letter_title_ref='';
                $letter_title_style='style="display:none;"';
                foreach($sel_opt as $sel_txt){
                    if($sel_txt==$letter_title){
                     $sel_flag=1;
                     $sel_title.=' <option value="'.$sel_txt.'" selected>'.$sel_txt.'</option>';
                    }
                    else
                     $sel_title.=' <option value="'.$sel_txt.'">'.$sel_txt.'</option>';
                }
                if($sel_flag==0 && $letter_title){
                    $sel_title.=' <option value="Other" selected>Other</option>';
                    $letter_title_ref=$letter_title;
                    $letter_title_style='';
                }
                else
                    $sel_title.=' <option value="Other">Other</option>'; */
                    
                    
                    $letter_title_style='';
                    if(in_array($letter_title,$sel_opt)==true)$letter_title_style='readonly';
                
                $letter_details .= '<tr class="odd gradeX">
                <td rowspan="2" valign="top">'.($lcount+1).'</td>
                <td> 
                    <input class="form-control" name="letter_title[]" id="letter_title_'.$lcount.'" type="text" value="'.$letter_title.'" '.$letter_title_style.' >
                    <input name="letter_id[]" id="letter_id_'.$lcount.'" type="hidden" value="'.$letter_id.'">
                </td> 
                <td><input class="form-control" name="letter_responsibility[]" id="letter_responsibility_'.$lcount.'" type="text" value="'.$letter_incharge.'"></td>  
            </tr>
            <tr>
                 <td colspan="2"><textarea name="letter_description[]" id="letter_description_'.$lcount.'" style="height:150px;" class="form-control d_textarea" >'.$letter_description.'</textarea></td>
            </tr>';
                 
            $lcount++;
 
            }
        
        } else {
             
            $lcounter=0;
            foreach($sel_opt as $sel_label){
            $letter_details .='<tr class="odd gradeX">
                <td rowspan="2" valign="top">'.($lcounter+1).'</td>
                <td> 
                    <input class="form-control" name="letter_title[]" id="letter_title_'.$lcounter.'" type="text" readonly value="'.$sel_label.'"  >
                </td> 
                <td><input class="form-control" name="letter_responsibility[]" id="letter_responsibility_'.$lcounter.'" type="text" ></td>  
            </tr>
            <tr>
                 <td colspan="2"><textarea name="letter_description[]" id="letter_description_'.$lcounter.'" style="height:100px;" class="form-control " ></textarea></td>
            </tr>'; 
            $lcounter++;
            } 
        }
                                
	  $letter_details.='</tbody>
                            </table><input name="button"  type="button" class="btn btn-info pull-right" onClick="call_letter_add_rows()" value="+" />';
                            
          
        /*********************Chief Guest***********************/       
            $chief_guest_details='<table class="table table-hover" id="sample_cheif_guest">
                <thead>
                    <tr>
                        <th style="background-color:#CCC;">#</th>
                        <th style="background-color:#DDD;">Name</th>
                        <th style="background-color:#CCC;">Designation</th>
                        <th style="background-color:#DDD;">Organisation</th>
                        <th style="background-color:#EEE;">Mobile</th>
                        <th style="background-color:#EEE;">Email</th>
                    </tr>
                </thead>
                <tbody>
                ';
        $sql_photo = 'SELECT * FROM t_task_allocation_cguest WHERE del=1 AND  t_task_allocation_id="' . $ref_task_id . '" ORDER BY id ASC ';
        $result_photo = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_photo);
        $row_count_photo = mysqli_num_rows($result_photo);
        $counter_cg = 0;
        if ($row_count_photo > 0) {
            while (($row_photo = mysqli_fetch_array($result_photo)) != false) {
                $cg_id = $row_photo['id'];
                $cg_name = $row_photo['name'];
                $cg_designation = $row_photo['designation'];
                $cg_organisation = $row_photo['organisation'];
                $cg_mobile = $row_photo['mobile'];
                $cg_email = $row_photo['email'];
                
                $cg_title = $row_photo['title'];
                $cg_about = $row_photo['about'];
                $cg_photo = $row_photo['photo'];
               
                $cg_id=addslashes($cg_id);
                $cg_name=addslashes($cg_name);
                $cg_designation=addslashes($cg_designation);
                $cg_organisation=addslashes($cg_organisation);
                $cg_mobile=addslashes($cg_mobile);
                $cg_email=addslashes($cg_email);
                $cg_title=addslashes($cg_title);
                $cg_about=addslashes($cg_about);
                $cg_photo=addslashes($cg_photo);
                
                $cg_gallery='';
                if (trim($cg_photo) !='') {
                $cg_gallery = '
                     <div id="cg_photo_link_' . $counter_cg . '" class="attach_img" >
                     <input type="hidden" name="hd_cg_photo_' . $counter_cg . '" value="' . $cg_photo . '" /> 
                     <span class="a_remove" onclick="callRemoveWGI(\'cg_photo_link_' . $counter_cg . '\')"><i class="icon-remove"></i></span>
                     <img src="files/task_document/' . $cg_photo . '"  />
                     </div>';
                }
                
 	 	 	 	 	 	 	  

                 $chief_guest_details .= '
                 <tr class="odd gradeX">
                        <td rowspan="2">'.($counter_cg+1).'</td>
                        <td><input name="cg_id[]" id="cg_id_'.$counter_cg.'" type="hidden"   value="' . $cg_id . '">
                        <input name="cg_name[]" id="cg_name_'.$counter_cg.'" type="text" class="form-control" placeholder="Name" value="' . $cg_name . '"></td>
                        <td><input class="form-control" name="cg_designation[]" id="cg_designation_'.$counter_cg.'" type="text" placeholder="Designation" value="' . $cg_designation . '"></td>
                        <td><input class="form-control" name="cg_organisation[]" id="cg_organisation_'.$counter_cg.'" type="text" placeholder="Organisation" value="' . $cg_organisation . '"></td>
                        <td><input class="form-control" name="cg_mobile[]" id="cg_mobile_'.$counter_cg.'" type="text" placeholder="Mobile" value="' . $cg_mobile . '"></td>
                        <td><input class="form-control" name="cg_email[]" id="cg_email_'.$counter_cg.'" type="text" placeholder="Email" value="' . $cg_email . '"></td>
                    </tr>
                    <tr>
                         <td colspan="2"><input class="form-control" name="cg_subject[]" id="cg_subject_'.$counter_cg.'" type="text" placeholder="Subject/Title" value="' . $cg_title . '"></td>
                         <td colspan="2"><textarea name="cg_about[]" id="cg_about_'.$counter_cg.'" style="height:80px;" class="form-control" placeholder="About Chief Guest">' . $cg_about . '</textarea></td>
                         <td ><input class="form-control single_upload" name="tattach" id="cg_photo_'.$counter_cg.'" type="file">
                         <span id="progress_cg_photo_' . $counter_cg . '"></span> 
                         <span id="panel_cg_photo_' . $counter_cg . '">' . $cg_gallery . '</span>  </td>
                    </tr>';
                $counter_cg++;
            }
        } else {
            $chief_guest_details .= '<tr class="odd gradeX">
                        <td rowspan="2">1</td>
                        <td><input name="cg_name[]" id="cg_name_0" type="text" class="form-control" placeholder="Name"></td>
                        <td><input class="form-control" name="cg_designation[]" id="cg_designation_0" type="text" placeholder="Designation"></td>
                        <td><input class="form-control" name="cg_organisation[]" id="cg_organisation_0" type="text" placeholder="Organisation"></td>
                        <td><input class="form-control" name="cg_mobile[]" id="cg_mobile_0" type="text" placeholder="Mobile"></td>
                        <td><input class="form-control" name="cg_email[]" id="cg_email_0" type="text" placeholder="Email"></td>
                    </tr>
                    <tr>
                         <td colspan="2"><input class="form-control" name="cg_subject[]" id="cg_subject_0" type="text" placeholder="Subject/Title"></td>
                         <td colspan="2"><textarea name="cg_about[]" id="cg_about_0" style="height:80px;" class="form-control" placeholder="About Chief Guest"></textarea></td>
                         <td ><input class="form-control single_upload" name="tattach" id="cg_photo_0" type="file">
                         <span id="progress_cg_photo_0"></span> 
                         <span id="panel_cg_photo_0"> </span>  
                         </td>
                    </tr>';
        }
        $chief_guest_details .= '
        
                    
                    
                </tbody>
            </table>
            <input name="button"  type="button" class="btn btn-info pull-right" onClick="call_cg_add_rows()" value="+" />';
                            
        /*********************Circular***********************/
        $circular_details = '<p>This is to inform that the <strong>' . $task_name . '</strong> will be held on ' . $f_event_date . ' at ' . $venue . '. All the  ' . $commitee_str . ' members have to attend the same.</p> ';
        if ($row_count_agenda > 0 && $circular_agenda==1)
            $circular_details .= '<p style="font-size:16px;font-weight:bold; text-decoration:underline;">Agenda</p> <p>' . $div_circular_agenda . '</p>';
        /*         
    $scount=1;
    $talign='center';
    $row_width=100;
    $signature_row='';
    if($scount>0){ 
    $row_width=floor(100/$scount);
    if($scount==1)$talign='right';
        $sql_sign=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT name, attach FROM  circular_setup WHERE del=1 AND id="4"')); 
        $copyto=$sql_sign['name']; 
        $attach=$sql_sign['attach']; 
        $signature_row.='<td align="'.$talign.'" width="'.$row_width.'">
        '.($attach?'<img src="files/certificate/sign/'.$attach.'" class="asignimg" />':'').'
        <p class="asign">'.$copyto.'</p>
        </td>';
    }
    if($signature_row){*/
        $signature_row = '<table cellpadding="0" cellspacing="0" border="0" width="100%" style="margin-top:150px" ><tr><td width="250px">Member Secratary</td><td>Chairperson</td></tr></table>';
        //  }          
        $div_circular_print = '<div class="container"  style="background: url(files/certificate/letterhead_color_circular.jpg);  background-size:  100%; ">
<div class="pheader" style="height:auto;"> 
<p class="top_content1" style="text-align:center;">Circular</p> 
<table width="100%" cellspacing="0" cellpadding="0" border="0" align="center">
<tbody> 
<td width="45%" valign="top" align="left" class="top_content1">Ref: TCIR/APDCH/' . ($csfrom ? $csfrom . '/' : '') . str_pad($ref_task_id, 5, '0', STR_PAD_LEFT) . '</td>
<td width="45%" valign="top" align="right" class="top_content1">' . date('d.m.Y') . '</td>
</tr>
</table>
<p class="top_heading" style="text-align:center; text-decoration:underline;font-size: 22px!important;">' . $task_name . '</br></br></p>
</div>
<div class="pbody" style="height:auto; min-height:500px;font-size: 16px!important;"> 
 ' . $circular_details . '
 ' . ($circular_notes ? '<p>Notes: ' . $circular_notes . '</p><br>' : '') . '
 ' . ($count_copy_to_str ? '<p>Copy To:<br> ' . $copy_to_str . '</p><br>' : '') . '
 <p>' . $signature_row . '</p>
 <p><small>Note: This is Computer generated circular no need of signature.</small></p></div>
</div>  ';
        if ($create_updated_details)
            $create_updated_details = '<header class="panel-heading"> Log </header> <div style="padding: 15px; font-size: 11px; color:#999;">' . $create_updated_details . '</div>';
        $committee_attendance=committeeAttendance($ftask_cattendees, $ftask_attendees, $task_target_date);
        $ftask_attendance=staffAttendance($ftask_committee, $ftask_attendees, $task_target_date); 
        
        
         $div_circular_agenda  = 
         ($p_minutes_meeting? '
         <div class="form-group"> <label for="minutes_meeting" class="control-label col-sm-8">Rrview Meeting '.$p_minutes_meeting_dt.'</label> </div>
           <div class="form-group"><div class="col-sm-12">' . $p_minutes_meeting .'</div></div>':'' ).
         ($div_circular_agenda? '
         <div class="form-group"> <label for="minutes_meeting" class="control-label col-sm-8">Agenda </label> </div>
           <div class="form-group"><div class="col-sm-12">' . $div_circular_agenda .'</div></div>':'');
         
        $fresult = array(
            $task_name, 
            $task_id, 
            $task_start_date, 
            $task_target_date, 
            $task_priority, 
            $employee_details, 
            $div_sub, 
            $create_updated_details, 
            $task_agenda, 
            $f_event_date, 
            $task_start_date, 
            $div_agenda, 
            $div_part, 
            $circular_details, 
            $circular_notes, 
            $circular_copyto_details, 
            $div_circular_print, 
            $process_owner, 
            $venue, 
            $minutes_meeting, 
            $web_content, 
            $web_gallery_li, 
            $web_facebook, 
            $web_twitter, 
            $web_instagram, 
            $web_youtube, 
            $div_organ, 
            $div_photo, 
            $letter_details, 
            $chief_guest_details, 
            $ftask_status, 
            $ftask_closed_date, 
            $ftask_remarks,
            $event_logo_gallery,
            $event_moto,
            $circular_agenda, 
            $ftask_committee, 
            $committee_attendance, 
            $ftask_attendance, 
            $div_circular_agenda, 
            $f_task_email, 
            $f_sevent_list,
            $mm_agenda_details,
            $minutes_attach_str,
            $certificate_download,
            $event_invitation_gallery);
        
        return $fresult;
    }
}
function committeeAttendance($committee, $attendees, $task_date){ 
    $fcommittee_details='';
    if($committee){
       
        $task_date=date('Y-m-d',strtotime($task_date));                
        $committee_list=explode(',',$committee);           
        $attendees_list=explode(',',$attendees);
        $com_str='';
        foreach($committee_list as $cid){
            if(substr($cid,0,2)=='c_')
            $com_str.=" committee_id='".substr($cid,2)."' OR";
        } 
        if($com_str){
            $com_str= " AND (".substr($com_str,0,-2).") "; 
            $sql_section='SELECT * FROM  master_setup WHERE category="Committee Designation"  AND del=1 ORDER BY category_order ASC';
            $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section); 
            $designation_array=array();
            while(($row_section=mysqli_fetch_array($result_section))!=false)
            {
                $s_id=$row_section['id'];
                $category_name=$row_section['category_name'];
                $category_name=stripslashes($category_name); 
                $designation_array[$s_id]=$category_name;
            }
            
            $sql_search="SELECT * FROM staff_profile_tb WHERE del=1   ORDER BY staff_id ASC";
            $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search); 
            $staff_name_array=array();
            while(($row_search=mysqli_fetch_array($result_search))!=false)
            {
                $st_id=$row_search['id'];
                $staff_id=$row_search['staff_id'];
                $staff_name=$row_search['staff_name'];
                $staff_initial=$row_search['staff_initial'];
                $staff_title=$row_search['staff_title'];
                
                $st_id=stripslashes($st_id);
                $staff_id=stripslashes($staff_id);
                $staff_name=stripslashes($staff_name);
                $staff_initial=stripslashes($staff_initial);
                $staff_title=stripslashes($staff_title);
                $staff_name='<strong>'.$staff_id.'</strong> - '.trim($staff_title.' '.$staff_name.' '.$staff_initial);  
                $staff_name_array[$st_id]=$staff_name; 
            }
            
            $sql='SELECT * FROM  t_committee WHERE del=1 ORDER BY title ASC';
            $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql); 
            $committee_list=array();
            while(($rows=mysqli_fetch_array($result))!=false)
            {
                $p_id = $rows['id'];
                $p_title= $rows['title']; 
                $p_title=stripslashes($p_title); 
                $committee_list[$p_id]=$p_title;
            }
            
            
            $sql_search="SELECT * FROM t_committee_member WHERE del=1  $com_str AND from_date<='$task_date' AND (to_date>='$task_date' OR to_date='0000-00-00') 
            ORDER BY committee_id ASC, s_order ASC"; 
            $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
            $p_committee_id='';
            $fcommittee_details='<table class="table table-bordered"><tr>';
            $scount=0;
            while(($row_search=mysqli_fetch_array($result_search))!=false)
            {
                 $e_id=$row_search['id'];
                 $e_committee_id=$row_search['committee_id'];
                 $e_staff_id=$row_search['staff_id'];
                 $e_designation=$row_search['designation']; 
                 $e_sorder=$row_search['s_order'];
                 
                 if($p_committee_id=='' || $p_committee_id!=$e_committee_id){
                     $p_committee_id=$e_committee_id;
                     $fcommittee_details.='</tr>
                     <tr><td colspan="3">  
                     <h4>'.$committee_list[$e_committee_id].'</h4>
                     </td></tr>';
                     $scount=0;
                 }
                 $scount++;
                 $staff_name=$staff_name_array[$e_staff_id]; 
                 $staff_designation=$designation_array[$e_designation];
                         
                 $fcommittee_details.='<td>
                 <label>
                    <input type="checkbox" name="att_staff[]" value="c_'.$e_id.'" '.(in_array('c_'.$e_id,$attendees_list)==true?'checked':'').' /> 
                      '.$staff_name.' ('.$staff_designation.')
                 </label>
                 </td>';
                 
                 
                 if($scount%3==0){
                     $fcommittee_details.='</tr>
                     <tr>';
                 }
            }
            $fcommittee_details.='</tr></table>';
                                  
        
        }
    }   
    return $fcommittee_details;
}


function departmentAttendance($committee, $attendees, $task_date){ 
    $fcommittee_details='';
    if($committee){
       
        $task_date=date('Y-m-d',strtotime($task_date));                
        $committee_list=explode(',',$committee);           
        $attendees_list=explode(',',$attendees);
        $dept_search='';
        foreach($committee_list as $cid){
            $dept_search.=" department='$cid' OR";
        } 
        if($dept_search){
            $dept_search= " AND (".substr($dept_search,0,-2).") ";
               
            $sql_search="SELECT * FROM staff_profile_tb WHERE del=1    ORDER BY staff_id ASC";
            $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search); 
            $staff_name_array=array();
            while(($row_search=mysqli_fetch_array($result_search))!=false)
            {
                $st_id=$row_search['id'];
                $staff_id=$row_search['staff_id'];
                $staff_name=$row_search['staff_name'];
                $staff_initial=$row_search['staff_initial'];
                $staff_title=$row_search['staff_title'];
                
                $st_id=stripslashes($st_id);
                $staff_id=stripslashes($staff_id);
                $staff_name=stripslashes($staff_name);
                $staff_initial=stripslashes($staff_initial);
                $staff_title=stripslashes($staff_title);
                $staff_name='<strong>'.$staff_id.'</strong> - '.trim($staff_title.' '.$staff_name.' '.$staff_initial);  
                $staff_name_array[$st_id]=$staff_name; 
            }
            
            $sql='SELECT * FROM  staff_dept_master WHERE del=1 ORDER BY name ASC';
            $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql); 
            $committee_list=array();
            while(($rows=mysqli_fetch_array($result))!=false)
            {
                $p_id = $rows['id'];
                $p_title= $rows['name']; 
                $p_title=stripslashes($p_title); 
                $committee_list[$p_id]=$p_title;
            }
            
             
             
            $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(staff_id),  department  FROM staff_designation_tb WHERE del=1 AND from_date<='$task_date' AND (to_date>='$task_date' OR  to_date='0000-00-00') $dept_search ORDER BY department ASC, from_date ASC");
            $p_committee_id='';
            $fcommittee_details='<table class="table table-bordered"><tr>';
            $scount=0;
            while(($row_search=mysqli_fetch_array($result_search))!=false)
            {
                 $e_id=$row_search['staff_id'];
                 $e_department=$row_search['department']; 
                 $staff_name=$staff_name_array[$e_id]; 
                 if($staff_name){
                 if($p_committee_id=='' || $p_committee_id!=$e_department){
                     $p_committee_id=$e_department;
                     $fcommittee_details.='</tr>
                     <tr><td colspan="3">  
                     <h4>'.$committee_list[$e_department].'</h4>
                     </td></tr>';
                     $scount=0;
                 }
                 $scount++; 
                         
                 $fcommittee_details.='<td>
                 <label>
                    <input type="checkbox" name="att_staff[]" value="'.$e_id.'" '.(in_array($e_id,$attendees_list)==true?'checked':'').' /> 
                      '.$staff_name.'  
                 </label>
                 </td>';
                 
                 
                 if($scount%3==0){
                     $fcommittee_details.='</tr>
                     <tr>';
                 }
                 }
            }
            $fcommittee_details.='</tr></table>';
                                  
        
        }
    }   
    return $fcommittee_details;
}

function staffAttendance($committee, $attendees, $task_date){ 
    $fcommittee_details='';
    if($committee){
       
        $task_date=date('Y-m-d',strtotime($task_date));                
        $committee_list=explode(',',$committee);           
        $attendees_list=explode(',',$attendees);
        $dept_search='';
        foreach($committee_list as $cid){
            $dept_search.=" id='$cid' OR";
        } 
        if($dept_search){
            $dept_search= " AND (".substr($dept_search,0,-2).") ";
               
            $sql_search="SELECT * FROM staff_profile_tb WHERE del=1 $dept_search   ORDER BY staff_id ASC";
            $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search); 
            $fcommittee_details='<table class="table table-bordered"> <tr><td colspan="3">  
                     <h4>Staff</h4>
                     </td></tr><tr>';
            $scount=0;
            while(($row_search=mysqli_fetch_array($result_search))!=false)
            {
                $st_id=$row_search['id'];
                $staff_id=$row_search['staff_id'];
                $staff_name=$row_search['staff_name'];
                $staff_initial=$row_search['staff_initial'];
                $staff_title=$row_search['staff_title'];
                
                $st_id=stripslashes($st_id);
                $staff_id=stripslashes($staff_id);
                $staff_name=stripslashes($staff_name);
                $staff_initial=stripslashes($staff_initial);
                $staff_title=stripslashes($staff_title);
                $staff_name='<strong>'.$staff_id.'</strong> - '.trim($staff_title.' '.$staff_name.' '.$staff_initial);  
               
                
                 $scount++; 
                         
                 $fcommittee_details.='<td>
                 <label>
                    <input type="checkbox" name="att_staff[]" value="'.$st_id.'" '.(in_array($st_id,$attendees_list)==true?'checked':'').' /> 
                      '.$staff_name.'  
                 </label>
                 </td>';
                 
                 
                 if($scount%3==0){
                     $fcommittee_details.='</tr>
                     <tr>';
                 }
                 
            }
             
              
            $fcommittee_details.='</tr></table>';
                                  
        
        }
    }   
    return $fcommittee_details;
}
function getDeptStaff($dpt_list)
{
    $staff_id_array = array();
    $staff_mobile_array = array();
    $staff_id_str = '';
    $dept_search = '';
    foreach ($dpt_list as $dept_id) {
        $dept_id = trim($dept_id);
        if ($dept_id) {
            $dept_search .= " department='$dept_id' OR";
        }
    }
    $to_dtstr = date('Y-m-d');
    if ($dept_search) {
        $dept_search = " AND (" . substr($dept_search, 0, -2) . ")";
        $sql_stf = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(staff_id) FROM staff_designation_tb WHERE del=1 AND from_date<='$to_dtstr' AND 
					(to_date>='$to_dtstr' OR  to_date='0000-00-00') $dept_search ORDER BY from_date DESC");
        while (($row_stf = mysqli_fetch_array($sql_stf)) != false) {
            $staff_id_search .= " id='" . $row_stf[0] . "' OR";
        }
        if ($staff_id_search) {
            $staff_id_search = " AND (" . substr($staff_id_search, 0, -2) . ")";
            $result_staff = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, staff_id, staff_title, staff_initial, staff_name,mobile_1 FROM  staff_profile_tb WHERE del=1 AND (releaving_date > DATE(NOW()) OR releaving_date="0000-00-00")  ' . $staff_id_search . '  ORDER BY staff_id ASC');
            while (($row_staff = mysqli_fetch_array($result_staff)) != false) {
                $st_id = $row_staff[0];
                $st_name = $row_staff[1] . ' - ' . stripslashes(trim($row_staff[2] . ' ' . $row_staff[3] . ' ' . $row_staff[4]));
                $st_mobile = $row_staff[5];
                $staff_id_str .= "<option value='$st_id'>$st_name</option>";
                $staff_id_array[$st_id] = $st_name;
                $staff_mobile_array[$st_id] = $st_mobile;
            }
        }
    }
    return array('array' => $staff_id_array, 'list' => $staff_id_str, 'mobile' => $staff_mobile_array);
}

?>