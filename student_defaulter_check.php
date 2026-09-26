<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
include_once("config.php");
include_once('student_attendance.php');
date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_dt=date("Y-m-d H:i:s");
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);

$absent_sms_allow=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM sms_config_tb WHERE del=1 AND c_status=1 AND c_title="Student Defaulter Remainder - Absent"'))+0;
$permission_sms_allow=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM sms_config_tb WHERE del=1 AND c_status=1 AND c_title="Student Defaulter Remainder - Permission"'))+0;
$late_sms_allow=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM sms_config_tb WHERE del=1 AND c_status=1 AND c_title="Student Defaulter Remainder - Late"'))+0;
$sms_message_details=array();
if($absent_sms_allow==1 || $permission_sms_allow==1 || $late_sms_allow==1){

$current_date=date('Y-m-d');
$current_date=date('Y-m-d',strtotime($current_date.' +1 day'));
$att_tdate=date('Y-m-d',strtotime($current_date.' -1 day'));
echo $current_date.'<br><br>';

 $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  internship_timetable WHERE del=1 AND  from_date<="'.$att_tdate.'" AND to_date>="'.$att_tdate.'" ORDER BY academic_year ASC');
 $roll_no_str='';
 while(($row_query=mysqli_fetch_array($result_search))!=false)
 {
 $i_course_id=$row_query['course_id'];
 $i_academic_year=$row_query['academic_year'];
 $i_current_year=$row_query['current_year'];
 $i_academic_type=$row_query['academic_type'];
 $i_batch_no=$row_query['batch_no'];
 $i_department=$row_query['department'];
 $i_from_time=$row_query['from_time'];
 $i_to_time=$row_query['to_time'];
 $sql_stu=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT roll_no FROM  basic_subject_batch_tb WHERE del=1 AND  course_id="'.$i_course_id.'" AND academic_year="'.$i_academic_year.'" AND current_year="'.$i_current_year.'" AND academic_type="'.$i_academic_type.'" AND batch_no="'.$i_batch_no.'"'));
 $roll_no_str.=$sql_stu[0].',';
 }
 $roll_no_array=explode(',',$roll_no_str);
 $roll_no_list=array_unique($roll_no_array);
 $register_no_string='';
 foreach($roll_no_list as $rno)
 {
      $rno=trim($rno);
      if($rno)
      $register_no_string.=" register_no='$rno' OR";
 }

if($register_no_string){
$register_no_string=" AND (".substr($register_no_string,0,-2).")";
$sql_search="SELECT register_no,  student_name,  student_initial,  student_title,  student_gender,  course_id,  academic_year, id, mobile_no FROM student_profile_tb  WHERE del=1 AND (releaving_date>'$att_tdate' OR releaving_date='0000-00-00') $register_no_string ";
            $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
            while(($row_search=mysqli_fetch_array($result_search))!=false)
            {
            $staff_id=$row_search[0];
            $staff_name=$row_search[1];
            $staff_initial=$row_search[2];
            $staff_title=$row_search[3];
            $staff_gender=$row_search[4];
            $course_id=$row_search[5];
            $academic_year=$row_search[6];
            $st_id=$row_search[7];
            $staff_mobile=$row_search[8];

            $staff_name=trim(addslashes($staff_initial.' '.$staff_name));

            ////////////////Get Late Permission Time//////////////////////
            $late_permission=getLPTime();
            $row_btch=getIBatch($staff_id);
            if($row_btch['course_id']){


            $defaulter_apply=1;
            $att_from_date=strtotime($current_date.' -1 day');
            $att_to_date=strtotime($current_date);


            $att_current_date=date('Y-m-d',$att_from_date);
            $counter=0;
            $previous_attendance_status='';
            $att_satus='';
            $att_defaulter=array();
            $working_day=array();
            $last_working_day=date('Y-m-d',strtotime('-'.$defaulter_apply.' day'));
            for($m=$att_from_date;$m<$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
            {
              $att_current_date=date('Y-m-d',$m);
              $attendance_status=getIAttendance($st_id,$staff_id,$att_current_date,$row_btch,$late_permission);

            //  echo $att_current_date.":".$attendance_status['m'].' & '.$attendance_status['e'].'<br>';

              $pflag=array();
              $row_l=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM stu_leave_request_more WHERE del=1 AND req_date='$att_current_date' AND student_id='$st_id' AND (r_session='fullday' OR r_session='forenoon') AND status<=1"));
              if($row_l>0)
              {
                $pflag['m']=1;
                $attendance_status['m']='le';
              }
              $row_l=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM stu_leave_request_more WHERE del=1 AND req_date='$att_current_date' AND student_id='$st_id' AND (r_session='fullday' OR r_session='afternoon') AND status<=1"));
              if($row_l>0)
              {
                $pflag['e']=1;
                $attendance_status['e']='le';
              }
              $day_ftime=$attendance_status['it'];
              $day_ttime=$attendance_status['tt'];


              if($day_ftime && $day_ttime)
              {
              $day_from_time=$day_to_time=0;
              if($day_ftime)
              $day_from_time=t_to_s($day_ftime);
              if($day_ttime)
              $day_to_time=t_to_s($day_ttime);
              $permission_att_status=array();
              $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT from_date, to_date, status  FROM stu_permission_request WHERE del=1 AND DATE(from_date)='$att_current_date' AND DATE(to_date)='$att_current_date' AND student_id='$st_id'  AND status<=1");
                if(mysqli_num_rows($sql_l)>0)
                {
                 while(($row_1=mysqli_fetch_array($sql_l))!=false){
                  $l_from_date=$row_1['from_date'];
                  $l_to_date=$row_1['to_date'];
                  $l_f_time=t_to_s(date('H:i:s',strtotime($l_from_date)));
                  $l_t_time=t_to_s(date('H:i:s',strtotime($l_to_date)));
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
                  //$aresult=callDefaulters($st_id,$staff_id,$att_satus,$counter);
                  //$counter=$aresult[0];
                  //$attendance_details.=$aresult[1];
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
                  //$aresult=callDefaulters($st_id,$staff_id,$att_satus,$counter);
                  //$counter=$aresult[0];
                  //$attendance_details.=$aresult[1];
                  $previous_attendance_status=strtolower($attendance_status['e']);
                  $att_satus['from']['date']=$att_current_date;
                  $att_satus['from']['session']='AN';
                  $att_satus['type']=$previous_attendance_status;

                  $att_satus['to']['date']=$att_current_date;
                  $att_satus['to']['session']='AN';
                }
              }

            }
            $att_defaulter[]=$att_satus;
            if(sizeof($working_day)>0){
            rsort($working_day);
            $lpday=$defaulter_apply-1;
            if($lpday>=0)
            $wdate=$working_day[$lpday];
            if($wdate)
            $last_working_day=date('Y-m-d',$wdate);
            }

            $attendance_text='';
            foreach($att_defaulter as $a_satus)
            {
              if(strtotime($a_satus['to']['date'])>=strtotime($last_working_day))
              {
                $aresult=callDefaulters($st_id,$staff_id,$a_satus,$counter);
                $counter=$aresult[0];
                if($aresult[1]['msg'] && $aresult[1]['type']=='Absent' && $absent_sms_allow==1)
                {
                 $attendance_text.=$aresult[1]['msg'];
                }
                else if($aresult[1]['msg'] && $aresult[1]['type']=='Permission' && $permission_sms_allow==1)
                {
                 $attendance_text.=$aresult[1]['msg'];
                }
                else if($aresult[1]['msg'] && $aresult[1]['type']=='Late' && $late_sms_allow==1)
                {
                 $attendance_text.=$aresult[1]['msg'];
                }
              }
            }
            if($attendance_text && $staff_mobile)
            {
                 $sms_message_details['sid'].=$staff_id.',';
                 $sms_message_details['smob'].=$staff_mobile.',';
                 $sms_message="Dear Student, ".$attendance_text." generate defaulter request. -Principal";
                 $sms_message_details['smsg']=$sms_message;
                 echo $staff_id.'  '.$staff_mobile.'  '.$sms_message.'<br>';
            }
            }
            }
       }
}






 function callDefaulters($st_id,$staff_id,$att_satus,$counter)
 {
   $opt_str=array('a'=>'Absent','la'=>'Late','pe'=>'Permission', 'p'=> 'Present');
 if($att_satus['type'] && $att_satus['type']!='p' && $att_satus['type']!='le'){
 $date_label='';
 $fdate=$att_satus['from']['date'];
 $tdate=$att_satus['to']['date'];
 $fsession=$att_satus['from']['session'];
 $tsession=$att_satus['to']['session'];
 $session_label='';
 if($fdate==$tdate)
 {
 $date_label=date('d-m-y',strtotime($fdate));
 if($fsession==$tsession)
 $date_label.=' '.$fsession;
 }
 else if($fdate!=$tdate)
 {
 $fsn=$tsn='';
 if($fsession=='AN') $fsn=' '.$fsession;
 if($tsession=='FN') $asn=' '.$tsession;

 $date_label=date('d-m-y',strtotime($fdate)).$fsn.' to '.date('d-m-y',strtotime($tdate)).$asn;
 }
 $row_request= mysqli_fetch_array( mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, status FROM stu_att_defaulter WHERE del=1 AND student_id='".$st_id."' AND from_date<='".$fdate."'  AND to_date>='".$tdate."' AND f_session='".$fsession."'AND leave_type='".$att_satus['type']."' AND status<=1 "));
 if($row_request[0]==''){
 $result['date']=$date_label;
 $result['session']=$session_label;
 $result['type']=($opt_str[$att_satus['type']]?$opt_str[$att_satus['type']]:$att_satus['type']);
 $result['msg']=$result['type'].' on '.$date_label.$session_label.', ';
 $counter++;
 }
 }
 return array($counter,$result);
 }
