<?PHP 
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
//include_once('config.php');
//date_default_timezone_set(ADMIN_TIME_ZONE);
function getLPTime()
{
  $sql_cat='SELECT * FROM basic_setup_stuatt WHERE id="1" ';
  $late_permission = mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat));
  return $late_permission;
}
function getIBatch($s_student)
{
  $sql_btch=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT course_id, academic_year, current_year, academic_type,	batch_no FROM basic_subject_batch_tb WHERE del=1 AND (roll_no='$s_student' OR roll_no LIKE '$s_student,%' OR roll_no LIKE '%,$s_student' OR roll_no LIKE '%,$s_student,%') AND current_year='5' ORDER BY academic_year DESC LIMIT 0,1");
  //echo "SELECT course_id, academic_year, current_year, academic_type,	batch_no FROM basic_subject_batch_tb WHERE del=1 AND (roll_no='$s_student' OR roll_no LIKE '$s_student,%' OR roll_no LIKE '%,$s_student' OR roll_no LIKE '%,$s_student,%') AND current_year='5' ORDER BY academic_year DESC LIMIT 0,1";
  $row_btch=mysqli_fetch_array($sql_btch);
  return $row_btch;
}
function getDepartment($s_id,$reg_no,$course_id,$course_name,$att_date)
{
 
    $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND id=1';
    $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
    $row_c_academic=mysqli_fetch_array($result_c_academic);
    if($course_name=='P.G')
        $ac_year_string=" AND academic_year='".$row_c_academic['pg_academic_year']."' AND academic_batch='regular' "; 
    else{
    $ac_year_string=" AND ((academic_year='".$row_c_academic['ug_academic_year']."' AND academic_batch='regular') OR (academic_year='".$row_c_academic['uga_academic_year']."' AND academic_batch='additional'))"; 
    }
   

    $row_academic=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE s_id='$s_id' ".$ac_year_string." ORDER BY academic_year DESC, academic_batch DESC"));
    $academic_year=$row_academic['academic_year'];
    $current_year=$row_academic['current_year'];
    $academic_type=$row_academic['academic_batch'];


    $result[0]=$current_year;
    $result[1]=$academic_type;
    if($current_year==5)
    {
      $sql_btch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT batch_no FROM basic_subject_batch_tb WHERE del=1 AND course_id='$course_id' AND academic_year='$academic_year' AND current_year='$current_year' AND academic_type='$academic_type' AND (roll_no='$reg_no' OR roll_no LIKE '$reg_no,%' OR roll_no LIKE '%,$reg_no' OR roll_no LIKE '%,$reg_no,%') AND current_year='5' LIMIT 0,1"));
      $batch_no=$sql_btch[0];
      $sql_query=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.department, B.category_name FROM  internship_timetable AS A INNER JOIN master_setup AS B ON A.department=B.id WHERE A.del=1 AND B.del=1 AND A.course_id="'.$course_id.'" AND A.academic_year="'.$academic_year.'" AND A.current_year="'.$current_year.'" AND A.academic_type="'.$academic_type.'" AND A.batch_no="'.$batch_no.'" AND  A.from_date<="'.$att_date.'" AND A.to_date>="'.$att_date.'" '));
      $result[2]=$sql_query[1];
    }
    return $result;
}

function getIAttendance($s_id,$s_student,$att_current_date,$row_btch,$late_permission)
{
  $b_course_id=$row_btch['course_id'];
  $b_academic_year=$row_btch['academic_year'];
  $b_current_year=$row_btch['current_year'];
  $b_academic_type=$row_btch['academic_type'];
  $b_batch_no=$row_btch['batch_no'];
  
  $tbl_name='punchtimedetails_'.date('Y',strtotime($att_current_date)).ceil(date('m',strtotime($att_current_date))/4);

  $l_permission_time=t_to_m($late_permission['permission_time']);
  $l_late_time=t_to_m($late_permission['late_time']);
  $l_sat_time=$late_permission['sat_time'];

  $row_academic_aca=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT academic_events, comments, course_type FROM  academic_calender_tb where  academic_date='$att_current_date'   AND del=1"));
  $academic_events =$row_academic_aca['academic_events'];
  $academic_comments =$row_academic_aca['comments'];
  $academic_class_list=$row_academic_aca['course_type'];
  $academic_class_array=explode(',,,',$academic_class_list);
  $class_contain=0;
  if($academic_class_list=='' || in_array("Int",$academic_class_array)==true)
  $class_contain=1;
  $academic_events=strtolower(substr($academic_events,0,7));
  $attendance_status=array();
  if(($academic_events=='working' && $class_contain==1) || ($academic_events=='holiday' && $class_contain==0)) {
   
  $sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  internship_timetable WHERE del=1 AND course_id="'.$b_course_id.'" AND academic_year="'.$b_academic_year.'" AND current_year="'.$b_current_year.'" AND academic_type="'.$b_academic_type.'" AND batch_no="'.$b_batch_no.'" AND  from_date<="'.$att_current_date.'" AND to_date>="'.$att_current_date.'" '); 
 //echo 'SELECT * FROM  internship_timetable WHERE del=1 AND course_id="'.$b_course_id.'" AND academic_year="'.$b_academic_year.'" AND current_year="'.$b_current_year.'" AND academic_type="'.$b_academic_type.'" AND batch_no="'.$b_batch_no.'" AND  from_date<="'.$att_current_date.'" AND to_date>="'.$att_current_date.'" ';
  }
  else{
     
   $sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT department, from_time, to_time, room_no  FROM internship_att_roster WHERE del=1   AND  from_date<='$att_current_date' AND to_date>='$att_current_date' AND (student_list='$s_student' OR student_list LIKE '$s_student,%' OR student_list LIKE '%,$s_student' OR student_list LIKE '%,$s_student,%')  ");  
  //echo "SELECT department, from_time, to_time, room_no  FROM internship_att_roster WHERE del=1   AND  from_date<='$att_current_date' AND to_date>='$att_current_date' AND (student_list='$s_student' OR student_list LIKE '$s_student,%' OR student_list LIKE '%,$s_student' OR student_list LIKE '%,$s_student,%')  ";

  }
  
  if(mysqli_num_rows($sql_query)>0){  
      
  $intern_in=0;
  $intern_out=0;
  $attendance_status['m']='a';
  $attendance_status['e']='a';
  while(($row_query=mysqli_fetch_array($sql_query))!=false)
  {
    $i_department=$row_query['department'];
    $i_from_time=$row_query['from_time'];
    $i_to_time=$row_query['to_time'];
    $i_room_no=$row_query['room_no'];
    $attendance_status['dept']=$i_department;


    if(strtolower(date('l',strtotime($att_current_date)))=='saturday')
    $i_to_time=$l_sat_time;
    
    
    $sql_att_in=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT att_absent, att_present FROM student_iatt_tb WHERE del=1 AND academic_date='$att_current_date' AND  att_period='in'"));
    //echo "SELECT att_absent, att_present FROM student_iatt_tb WHERE del=1 AND academic_date='$att_current_date' AND  att_period='in'";
    $sql_att_out=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT att_absent, att_present FROM student_iatt_tb WHERE del=1 AND academic_date='$att_current_date' AND  att_period='out'"));
    $in_absent_list=explode(',',strtolower($sql_att_in[0])); 
    $in_present_list=explode(',',strtolower($sql_att_in[1]));   	
    
    $out_absent_list=explode(',',strtolower($sql_att_out[0])); 
    $out_present_list=explode(',',strtolower($sql_att_out[1])); 
    $creg=strtolower($s_student); 
    if(in_array($creg,$in_present_list)==true){
      $attendance_status['m']='p';
      $intern_in=1;   
    }
    else if(in_array($creg,$in_absent_list)==true){
      $attendance_status['m']='a';
      $intern_in=1;   
    }  
    
    
    if(in_array($creg,$out_present_list)==true){
      $attendance_status['e']='p';
      $intern_out=1;   
    }
    else if(in_array($creg,$out_absent_list)==true){
      $attendance_status['e']='a';
      $intern_out=1;   
    } 
     
 

    if($room_no_array[$i_room_no]=='' && $i_room_no)
    {
    $row_room=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT machine_id, room_name from rooms_tb where del=1 AND id='$i_room_no'"));
    $machine_id=$row_room[0];
    $room_name=$row_room[1];
    $machine_array_string='';
    if($machine_id)
    {
      $machine_id_list=explode(',',$machine_id);
      foreach($machine_id_list as $mid)
      {
        $mid=trim($mid);
        if($mid)
        $machine_array_string.=" flag='$mid' OR";
      }
    }
    if($room_name)
    {
      $machine_id_list=explode(',',$room_name);
      foreach($machine_id_list as $mid)
      {
        $mid=trim($mid);
        if($mid)
        $machine_array_string.=" flag='$mid' OR";
      }
    }
    if($machine_array_string)
    {
      $machine_array_string=" AND ( ".substr($machine_array_string,0,-2)." )";
      $room_no_array[$i_room_no]=$machine_array_string;
    }
    }
    $machine_id=$room_no_array[$i_room_no];
    if($machine_id)
    {
    $i_ftime=$att_current_date.' '.$i_from_time;
    $i_ttime=$att_current_date.' '.$i_to_time;

    $f_present_time=strtotime($i_ftime);
    $f_late_time=strtotime($i_ftime." +".$l_late_time." minutes");
    $f_permission_time=strtotime($i_ftime." +".$l_permission_time." minutes");

    $t_present_time=strtotime($i_ttime);
    $t_late_time=strtotime($i_ttime." -".$l_late_time." minutes");
    $t_permission_time=strtotime($i_ttime." -".$l_permission_time." minutes");

    $intern_in_from=date('Y-m-d H:i:s',$f_permission_time);
    $intern_in_to=date('Y-m-d H:i:s',$t_permission_time);


    $attendance_status['it']=date('H:i:s',$f_present_time);
    $attendance_status['tt']=date('H:i:s',$t_present_time);

    if($intern_in==0){
    $intern_in_sql=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT p_date  FROM $tbl_name WHERE DATE(p_date)='$att_current_date' AND p_date<='$intern_in_from' AND tktno='$s_student' $machine_id "));
    $itime=strtotime($intern_in_sql[0]);
    if($intern_in_sql[0] && $itime>0)
    {
        if($itime<=$f_present_time)
        $attendance_status['m']='p';
        else if($itime<=$f_late_time)
        $attendance_status['m']='la';
        else if($itime<=$f_permission_time)
        $attendance_status['m']='pe';
        $attendance_status['st'].="F:".date('h:i a',strtotime($intern_in_sql[0])).", ";
        $attendance_status['mt']=date('h:i a',strtotime($intern_in_sql[0]));
    }
    }
    if($intern_out==0){
    $intern_out_sql=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT p_date  FROM $tbl_name WHERE  DATE(p_date)='$att_current_date' AND p_date>='$intern_in_to' AND tktno='$s_student' $machine_id "));
    $otime=strtotime($intern_out_sql[0]);
    if($intern_out_sql[0] && $otime>0)
    {
        if($otime>=$t_present_time)
        $attendance_status['e']='p';
        else if($otime>=$t_late_time)
        $attendance_status['e']='la';
        else if($otime>=$t_permission_time)
        $attendance_status['e']='pe';
        $attendance_status['st'].="A:".date('h:i a',strtotime($intern_out_sql[0]));
        $attendance_status['et']=date('h:i a',strtotime($intern_out_sql[0]));
    }
    }
    }
  }
  }
  else {
    $attendance_status['m']='h';
    $attendance_status['e']='h';
    $attendance_status['cmd']=$academic_comments;
  }
  return $attendance_status;
}



function getPGAttendance($s_id,$s_student,$att_current_date,$row_btch,$late_permission)
{
  $b_course_id=$row_btch['course_id'];
  $b_academic_year=$row_btch['academic_year'];
  $b_current_year=$row_btch['current_year'];
  $b_academic_type=$row_btch['academic_type'];
  $b_batch_no=$row_btch['batch_no']; 
  $tbl_name='punchtimedetails_'.date('Y',strtotime($att_current_date)).ceil(date('m',strtotime($att_current_date))/4);
  $period_day=date('l',strtotime($att_current_date));
     
  $l_permission_time=t_to_m($late_permission['permission_time']);
  $l_late_time=t_to_m($late_permission['late_time']);
  $l_sat_time=$late_permission['sat_time'];

  $row_academic_aca=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT academic_events, comments, course_type FROM  academic_calender_tb where  academic_date='$att_current_date'   AND del=1"));
  $academic_events =$row_academic_aca['academic_events'];
  $academic_comments =$row_academic_aca['comments'];
  $academic_class_list=$row_academic_aca['course_type'];
  $academic_class_array=explode(',,,',$academic_class_list);
  $class_contain=0;
  if($academic_class_list=='' || in_array("P.G",$academic_class_array)==true)
  $class_contain=1;
  $academic_events=strtolower(substr($academic_events,0,7));
  $attendance_status=array();
  if(($academic_events=='working' && $class_contain==1) || ($academic_events=='holiday' && $class_contain==0)) {
      
  $sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT from_time, to_time, room_no  FROM student_pgatt_time WHERE del=1  AND  course_id='$b_course_id' AND  academic_year='$b_academic_year' AND  current_year='$b_current_year' AND  academic_type='regular' AND  days='$period_day' AND  from_date<='$att_current_date' AND to_date>='$att_current_date' GROUP BY att_group ORDER BY att_group ASC"); 
  }
  else{
   $sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT from_time, to_time, room_no  FROM student_pgatt_roster WHERE del=1   AND  from_date<='$att_current_date' AND to_date>='$att_current_date' AND (student_list='$s_student' OR student_list LIKE '$s_student,%' OR student_list LIKE '%,$s_student' OR student_list LIKE '%,$s_student,%')  ");   
  }
  if(mysqli_num_rows($sql_query)>0){    
  $intern_in=0;
  $intern_out=0;
  $attendance_status['m']='a';
  $attendance_status['e']='a';
  while(($row_query=mysqli_fetch_array($sql_query))!=false)
  {
   
    $i_from_time=$row_query['from_time'];
    $i_to_time=$row_query['to_time'];
    $i_room_no=$row_query['room_no']; 

  
    $sql_att_in=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT att_absent, att_present FROM student_pgatt_tb WHERE del=1 AND academic_date='$att_current_date' AND  att_period='in'"));
    $sql_att_out=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT att_absent, att_present FROM student_pgatt_tb WHERE del=1 AND academic_date='$att_current_date' AND  att_period='out'"));
    $in_absent_list=explode(',',strtolower($sql_att_in[0])); 
    $in_present_list=explode(',',strtolower($sql_att_in[1]));   	
    
    $out_absent_list=explode(',',strtolower($sql_att_out[0])); 
    $out_present_list=explode(',',strtolower($sql_att_out[1])); 
    $creg=strtolower($s_student); 
    if(in_array($creg,$in_present_list)==true){
      $attendance_status['m']='p';
      $intern_in=1;   
    }
    else if(in_array($creg,$in_absent_list)==true){
      $attendance_status['m']='a';
      $intern_in=1;   
    }  
    
    
    if(in_array($creg,$out_present_list)==true){
      $attendance_status['e']='p';
      $intern_out=1;   
    }
    else if(in_array($creg,$out_absent_list)==true){
      $attendance_status['e']='a';
      $intern_out=1;   
    } 
     
 

    if($room_no_array[$i_room_no]=='' && $i_room_no)
    {
    $row_room=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT machine_id, room_name from rooms_tb where del=1 AND id='$i_room_no'"));
    $machine_id=$row_room[0];
    $room_name=$row_room[1];
    $machine_array_string='';
    if($machine_id)
    {
      $machine_id_list=explode(',',$machine_id);
      foreach($machine_id_list as $mid)
      {
        $mid=trim($mid);
        if($mid)
        $machine_array_string.=" flag='$mid' OR";
      }
    }
    if($room_name)
    {
      $machine_id_list=explode(',',$room_name);
      foreach($machine_id_list as $mid)
      {
        $mid=trim($mid);
        if($mid)
        $machine_array_string.=" flag='$mid' OR";
      }
    }
    if($machine_array_string)
    {
      $machine_array_string=" AND ( ".substr($machine_array_string,0,-2)." )";
      $room_no_array[$i_room_no]=$machine_array_string;
    }
    }
    $machine_id=$room_no_array[$i_room_no];
    if($machine_id)
    {
    $i_ftime=$att_current_date.' '.$i_from_time;
    $i_ttime=$att_current_date.' '.$i_to_time;

    $f_present_time=strtotime($i_ftime);
    $f_late_time=strtotime($i_ftime." +".$l_late_time." minutes");
    $f_permission_time=strtotime($i_ftime." +".$l_permission_time." minutes");

    $t_present_time=strtotime($i_ttime);
    $t_late_time=strtotime($i_ttime." -".$l_late_time." minutes");
    $t_permission_time=strtotime($i_ttime." -".$l_permission_time." minutes");

    $intern_in_from=date('Y-m-d H:i:s',$f_permission_time);
    $intern_in_to=date('Y-m-d H:i:s',$t_permission_time);


    $attendance_status['it']=date('H:i:s',$f_present_time);
    $attendance_status['tt']=date('H:i:s',$t_present_time);

    if($intern_in==0){
    $intern_in_sql=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT p_date  FROM $tbl_name WHERE DATE(p_date)='$att_current_date' AND p_date<='$intern_in_from' AND tktno='$s_student' $machine_id "));
    $itime=strtotime($intern_in_sql[0]);
    if($intern_in_sql[0] && $itime>0)
    {
        if($itime<=$f_present_time)
        $attendance_status['m']='p';
        else if($itime<=$f_late_time)
        $attendance_status['m']='la';
        else if($itime<=$f_permission_time)
        $attendance_status['m']='pe';
        $attendance_status['st'].="F:".date('h:i a',strtotime($intern_in_sql[0])).", ";
        $attendance_status['mt']=date('h:i a',strtotime($intern_in_sql[0]));
    }
    }
    if($intern_out==0){
    $intern_out_sql=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT p_date  FROM $tbl_name WHERE  DATE(p_date)='$att_current_date' AND p_date>='$intern_in_to' AND tktno='$s_student' $machine_id "));
    $otime=strtotime($intern_out_sql[0]);
    if($intern_out_sql[0] && $otime>0)
    {
        if($otime>=$t_present_time)
        $attendance_status['e']='p';
        else if($otime>=$t_late_time)
        $attendance_status['e']='la';
        else if($otime>=$t_permission_time)
        $attendance_status['e']='pe';
        $attendance_status['st'].="A:".date('h:i a',strtotime($intern_out_sql[0]));
        $attendance_status['et']=date('h:i a',strtotime($intern_out_sql[0]));
    }
    }
    }
  }
  }
  else {
    $attendance_status['m']='h';
    $attendance_status['e']='h';
    $attendance_status['cmd']=$academic_comments;
  }
  return $attendance_status;
}
function getPGStAttendance($s_id,$s_student,$att_current_date,$late_permission)
{
  $b_course_id=$row_btch['course_id'];
  $b_academic_year=$row_btch['academic_year'];
  $b_current_year=$row_btch['current_year'];
  $b_academic_type=$row_btch['academic_type'];
  $b_batch_no=$row_btch['batch_no']; 
  $tbl_name='punchtimedetails_'.date('Y',strtotime($att_current_date)).ceil(date('m',strtotime($att_current_date))/4);
  $period_day=date('l',strtotime($att_current_date));
     
  $l_permission_time=t_to_m($late_permission['permission_time']);
  $l_late_time=t_to_m($late_permission['late_time']);
  $l_sat_time=$late_permission['sat_time'];

  $row_academic_aca=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT academic_events, comments, course_type FROM  academic_calender_tb where  academic_date='$att_current_date'   AND del=1"));
  $academic_events =$row_academic_aca['academic_events'];
  $academic_comments =$row_academic_aca['comments'];
  $academic_class_list=$row_academic_aca['course_type'];
  $academic_class_array=explode(',,,',$academic_class_list);
  $class_contain=0;
  if($academic_class_list=='' || in_array("P.G",$academic_class_array)==true)
  $class_contain=1;
  $academic_events=strtolower(substr($academic_events,0,7));
  $attendance_status=array();
  if(($academic_events=='working' && $class_contain==1) || ($academic_events=='holiday' && $class_contain==0)) {
      
  $sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT from_time, to_time, room_no  FROM student_pgatt_time WHERE del=1  AND  course_id='$b_course_id' AND  academic_year='$b_academic_year' AND  current_year='$b_current_year' AND  academic_type='regular' AND  days='$period_day' AND  from_date<='$att_current_date' AND to_date>='$att_current_date' GROUP BY att_group ORDER BY att_group ASC"); 
  }
  else{
   $sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT from_time, to_time, room_no  FROM student_pgatt_roster WHERE del=1   AND  from_date<='$att_current_date' AND to_date>='$att_current_date' AND (student_list='$s_student' OR student_list LIKE '$s_student,%' OR student_list LIKE '%,$s_student' OR student_list LIKE '%,$s_student,%')  ");   
  }
  if(mysqli_num_rows($sql_query)>0){    
  $intern_in=0;
  $intern_out=0;
  $attendance_status['m']='a';
  $attendance_status['e']='a';
  while(($row_query=mysqli_fetch_array($sql_query))!=false)
  {
   
    $i_from_time=$row_query['from_time'];
    $i_to_time=$row_query['to_time'];
    $i_room_no=$row_query['room_no']; 

  
    $sql_att_in=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT att_absent, att_present FROM student_pgatt_tb WHERE del=1 AND academic_date='$att_current_date' AND  att_period='in'"));
    $sql_att_out=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT att_absent, att_present FROM student_pgatt_tb WHERE del=1 AND academic_date='$att_current_date' AND  att_period='out'"));
    $in_absent_list=explode(',',strtolower($sql_att_in[0])); 
    $in_present_list=explode(',',strtolower($sql_att_in[1]));   	
    
    $out_absent_list=explode(',',strtolower($sql_att_out[0])); 
    $out_present_list=explode(',',strtolower($sql_att_out[1])); 
    $creg=strtolower($s_student); 
    if(in_array($creg,$in_present_list)==true){
      $attendance_status['m']='p';
      $intern_in=1;   
    }
    else if(in_array($creg,$in_absent_list)==true){
      $attendance_status['m']='a';
      $intern_in=1;   
    }  
    
    
    if(in_array($creg,$out_present_list)==true){
      $attendance_status['e']='p';
      $intern_out=1;   
    }
    else if(in_array($creg,$out_absent_list)==true){
      $attendance_status['e']='a';
      $intern_out=1;   
    } 
     
 

    if($room_no_array[$i_room_no]=='' && $i_room_no)
    {
    $row_room=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT machine_id, room_name from rooms_tb where del=1 AND id='$i_room_no'"));
    $machine_id=$row_room[0];
    $room_name=$row_room[1];
    $machine_array_string='';
    if($machine_id)
    {
      $machine_id_list=explode(',',$machine_id);
      foreach($machine_id_list as $mid)
      {
        $mid=trim($mid);
        if($mid)
        $machine_array_string.=" flag='$mid' OR";
      }
    }
    if($room_name)
    {
      $machine_id_list=explode(',',$room_name);
      foreach($machine_id_list as $mid)
      {
        $mid=trim($mid);
        if($mid)
        $machine_array_string.=" flag='$mid' OR";
      }
    }
    if($machine_array_string)
    {
      $machine_array_string=" AND ( ".substr($machine_array_string,0,-2)." )";
      $room_no_array[$i_room_no]=$machine_array_string;
    }
    }
    $machine_id=$room_no_array[$i_room_no];
    if($machine_id)
    {
    $i_ftime=$att_current_date.' '.$i_from_time;
    $i_ttime=$att_current_date.' '.$i_to_time;

    $f_present_time=strtotime($i_ftime);
    $f_late_time=strtotime($i_ftime." +".$l_late_time." minutes");
    $f_permission_time=strtotime($i_ftime." +".$l_permission_time." minutes");

    $t_present_time=strtotime($i_ttime);
    $t_late_time=strtotime($i_ttime." -".$l_late_time." minutes");
    $t_permission_time=strtotime($i_ttime." -".$l_permission_time." minutes");

    $intern_in_from=date('Y-m-d H:i:s',$f_permission_time);
    $intern_in_to=date('Y-m-d H:i:s',$t_permission_time);


    $attendance_status['it']=date('H:i:s',$f_present_time);
    $attendance_status['tt']=date('H:i:s',$t_present_time);

    if($intern_in==0){
    $intern_in_sql=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT p_date  FROM $tbl_name WHERE DATE(p_date)='$att_current_date' AND p_date<='$intern_in_from' AND tktno='$s_student' $machine_id "));
    $itime=strtotime($intern_in_sql[0]);
    if($intern_in_sql[0] && $itime>0)
    {
        if($itime<=$f_present_time)
        $attendance_status['m']='p';
        else if($itime<=$f_late_time)
        $attendance_status['m']='la';
        else if($itime<=$f_permission_time)
        $attendance_status['m']='pe';
        $attendance_status['st'].="F:".date('h:i a',strtotime($intern_in_sql[0])).", ";
        $attendance_status['mt']=date('h:i a',strtotime($intern_in_sql[0]));
    }
    }
    if($intern_out==0){
    $intern_out_sql=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT p_date  FROM $tbl_name WHERE  DATE(p_date)='$att_current_date' AND p_date>='$intern_in_to' AND tktno='$s_student' $machine_id "));
    $otime=strtotime($intern_out_sql[0]);
    if($intern_out_sql[0] && $otime>0)
    {
        if($otime>=$t_present_time)
        $attendance_status['e']='p';
        else if($otime>=$t_late_time)
        $attendance_status['e']='la';
        else if($otime>=$t_permission_time)
        $attendance_status['e']='pe';
        $attendance_status['st'].="A:".date('h:i a',strtotime($intern_out_sql[0]));
        $attendance_status['et']=date('h:i a',strtotime($intern_out_sql[0]));
    }
    }
    }
  }
  }
  else {
    $attendance_status['m']='h';
    $attendance_status['e']='h';
    $attendance_status['cmd']=$academic_comments;
  }
  return $attendance_status;
}

function modifiedAttendance($st_id,$staff_id,$att_current_date,$row_btch,$late_permission,$attendance_status1,$rtype=0)
{
  $color_flag=array(
    'a_a' => '#61A300', 'a_p' => '#E73400',
    'le_a' => '#61A300', 'le_p' => '#FE9700',
    'p_a' => '#61A300', 'p_p' => '#FE9700',
    'h_a' => '#61A300', 'h_p' => '#E73400',
    'la_a' => '#230BBF', 'la_p' => '#3341FF',
    'pe_a' => '#AD2589', 'pe_p' => '#D2259F'
  );
  $leave_type_list=array('a' => 'Ab','ab' => 'Ab', 'la' => 'La', 'pe'=>'Pe', 'p' =>'Pr', 'le' =>'Le', 'cl' =>'CL', 'od' => 'OD', 'el' =>'EL', 'lop' =>'LOP', 'off' =>'OFF', 'h' =>'H');
  $status_search=' AND status <=1';
  if($rtype==1)
  $status_search=' AND status =1';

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
  $day_ftime=$attendance_status1['it'];
  $day_ttime=$attendance_status1['tt'];
  $matt_results=array();
  $day_from_time=$day_to_time=0;
  if($day_ftime)
  $day_from_time=t_to_s($day_ftime);
  if($day_ttime)
  $day_to_time=t_to_s($day_ttime);
  ///////////////////////Get Leave Applied Details////////////////////////
  $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT r_session, m_att, status  FROM stu_leave_request_more WHERE del=1 AND req_date='$att_current_date' AND student_id='$st_id' AND (r_session='fullday' OR r_session='forenoon') $status_search");
  if(mysqli_num_rows($sql_l)>0)
  {
  $row_1=mysqli_fetch_array($sql_l);
  $l_r_session=$row_1['r_session'];
  $leave_opt=$row_1['m_att'];
  $leave_status=$row_1['status'];
  if(strtolower($leave_opt)=='od')
  $lopt='p';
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
  $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT r_session, m_att, status  FROM stu_leave_request_more WHERE del=1 AND req_date='$att_current_date' AND student_id='$st_id' AND (r_session='fullday' OR r_session='afternoon') $status_search");
  if(mysqli_num_rows($sql_l)>0)
  {
  $row_1=mysqli_fetch_array($sql_l);
  $l_r_session=$row_1['r_session'];
  $leave_opt=$row_1['m_att'];
  $leave_status=$row_1['status'];
  if(strtolower($leave_opt)=='od')
  $lopt='p';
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
  $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT r_session, m_att, e_att, status  FROM stu_att_defaulter_more WHERE del=1 AND req_date='$att_current_date' AND student_id='$st_id' AND (r_session='fullday' OR r_session='forenoon') $status_search");
  if(mysqli_num_rows($sql_l)>0)
  {

  $row_1=mysqli_fetch_array($sql_l);
  $l_r_session=$row_1['r_session'];
  $leave_opt=$row_1['m_att'];
  $leave_opt1=$row_1['e_att'];
  $leave_status=$row_1['status'];
  $lptime=$lptime1='';
  if(strtolower($leave_opt)=='ab')
  $mopt='a';
  else if(strtolower($leave_opt)=='od')
  $mopt='p';
  else
  {
  $mopt=$leave_opt;
  $lptime=$attendance_status1['mt'];
  }
  if(strtolower($leave_opt1)=='ab')
  $eopt='a';
  else if(strtolower($leave_opt1)=='od')
  $eopt='p';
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
  $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT r_session, m_att, e_att, status  FROM stu_att_defaulter_more WHERE del=1 AND req_date='$att_current_date' AND student_id='$st_id' AND (r_session='fullday' OR r_session='afternoon') $status_search");
  if(mysqli_num_rows($sql_l)>0)
  {
  $row_1=mysqli_fetch_array($sql_l);
  $l_r_session=$row_1['r_session'];
  $leave_opt=$row_1['m_att'];
  $leave_opt1=$row_1['e_att'];
  $leave_status=$row_1['status'];
  $lptime=$lptime1='';
  if(strtolower($leave_opt)=='ab')
  $mopt='a';
  else if(strtolower($leave_opt)=='od')
  $mopt='p';
  else{
  $mopt=$leave_opt;
  $lptime=$attendance_status1['mt'];
  }
  if(strtolower($leave_opt1)=='ab')
  $eopt='a';
  else if(strtolower($leave_opt1)=='od')
  $eopt='p';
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
  $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT from_date, to_date, status  FROM stu_permission_request WHERE del=1 AND DATE(from_date)='$att_current_date' AND DATE(to_date)='$att_current_date' AND student_id='$st_id'  $status_search");
  if(mysqli_num_rows($sql_l)>0)
  {
   while(($row_1=mysqli_fetch_array($sql_l))!=false){
    $l_from_date=$row_1['from_date'];
    $l_to_date=$row_1['to_date'];
    $leave_status=$row_1['status'];
    $l_f_time=t_to_s(date('H:i:s',strtotime($l_from_date)));
    $l_t_time=t_to_s(date('H:i:s',strtotime($l_to_date)));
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
  }
  else {
    if($defaulter_att_status['m']){
      $matt_results['m']=0.5;
      $attendance_status1['m']=$defaulter_att_status['m'];
      $lp_details['m']=$defaulter_att_status['ms'];
    }
    if($attendance_status1['m']!='p' && $attendance_status1['m']!='le' && $permission_att_status['m'])
    {
      $matt_results['m']=0.5;
      $attendance_status1['m']=$permission_att_status['m'];
      $lp_details['m']=$permission_att_status['ms'];
    }

  }
  if($leave_att_status['e'])
  {
     $matt_results['e']=0.5;
     $attendance_status1['e']=$leave_att_status['e'];
     $lp_details['e']=$leave_att_status['es'];
  }
  else {
    if($defaulter_att_status['e'])
    {
        $matt_results['e']=0.5;
        $attendance_status1['e']=$defaulter_att_status['e'];
        $lp_details['e']=$defaulter_att_status['es'];
    }
    if($attendance_status1['e']!='p' && $attendance_status1['e']!='le' && $permission_att_status['e'])
    {
        $matt_results['e']=0.5;
        $attendance_status1['e']=$permission_att_status['e'];
        $lp_details['e']=$permission_att_status['es'];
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



 // print_r($attendance_status1); echo '<br><br>';

  return $attendance_status1;

}

function calDefaulterPending($st_id,$staff_id,$late_permission,$from_date,$to_date,$astatus=1){
           $att_from_date=strtotime($from_date);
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
          // echo "LW".$last_working_day;
           for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
           {
             $att_current_date=date('Y-m-d',$m);
             $attendance_status=getPGSTAttendance($st_id,$staff_id,$att_current_date,$late_permission);

             $pflag=array();
             $row_l=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM stu_leave_request_more WHERE del=1 AND req_date='$att_current_date' AND student_id='$st_id' AND (r_session='fullday' OR r_session='forenoon') $status_string"));
             if($row_l>0)
             {
               $pflag['m']=1;
               $attendance_status['m']='le';
             }
             $row_l=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM stu_leave_request_more WHERE del=1 AND req_date='$att_current_date' AND student_id='$st_id' AND (r_session='fullday' OR r_session='afternoon') $status_string"));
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
               $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT from_date, to_date, status  FROM stu_permission_request WHERE del=1 AND DATE(from_date)='$att_current_date' AND DATE(to_date)='$att_current_date' AND student_id='$st_id' $status_string");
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
               $row_request= mysqli_fetch_array( mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, status FROM stu_att_defaulter WHERE del=1 AND staff_id='".$st_id."' AND from_date='".$de_fdate."'  AND to_date='".$de_tdate."' AND f_session='".$de_fsession."'AND leave_type='".$a_satus['type']."' $status_string "));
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
           return $lop_day;
 } 

function getRAttendance($s_id,$s_student,$att_current_date,$row_btch,$subject_search_str,$late_permission,$ref_input,$ref_course_name)
{
  $b_course_id=$row_btch['course_id'];
  $b_academic_year=$row_btch['academic_year'];
  $b_current_year=$row_btch['current_year'];
  $b_academic_type=$row_btch['academic_type'];
  $b_batch_no=$row_btch['batch_no'];
  $b_course_name=$course_name=$ref_course_name;
  $tbl_name='punchtimedetails_'.date('Y',strtotime($att_current_date)).ceil(date('m',strtotime($att_current_date))/4);


  $sql_section='SELECT * FROM  period_set_up WHERE course_name="'.$course_name.'" AND  academic_year="'.$b_current_year.'" AND  academic_type="'.$b_academic_type.'" AND from_time!="00:00:00" AND to_time!="00:00:00"  AND del!=0 ORDER BY p_days ASC, p_order ASC';


  $l_permission_time=t_to_m($late_permission['permission_time']);
  $l_late_time=t_to_m($late_permission['late_time']);
  $l_sat_time=$late_permission['sat_time'];
  $att_current_day=strtolower(date('l',strtotime($att_current_date)));

  $row_academic_aca=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT academic_events, comments, course_type FROM  academic_calender_tb where  academic_date='$att_current_date'   AND del=1"));
  $academic_events =$row_academic_aca['academic_events'];
  $academic_comments =$row_academic_aca['comments'];
  $academic_class_list=$row_academic_aca['course_type'];
  $academic_class_array=explode(',,,',$academic_class_list);
  $class_contain=0;
  if($academic_class_list=='' || in_array($course_name,$academic_class_array)==true)
  $class_contain=1;
  $academic_events=strtolower(substr($academic_events,0,7));
  $attendance_status=array();
  $attendance_status['s']="-";
  $attendance_status['p']=0;
  $attendance_status['a']=0;
  $attendance_status['t']=0;
  if(($academic_events=='working' && $class_contain==1) || ($academic_events=='holiday' && $class_contain==0)) {

    $f_attendance=array();
    //echo "SELECT r_session, m_att, status  FROM stu_leave_request_more WHERE del=1 AND req_date='$att_current_date' AND student_id='$s_id' AND (r_session='fullday' OR r_session='forenoon') AND status =1<br>";
    $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT r_session, m_att, status  FROM stu_leave_request_more WHERE del=1 AND req_date='$att_current_date' AND student_id='$s_id' AND (r_session='fullday' OR r_session='forenoon') AND status =1"); 
    if(mysqli_num_rows($sql_l)>0)
    {
    $row_1=mysqli_fetch_array($sql_l);
    $ases=$row_1['r_session'];
    $f_attendance[$ases]=$row_1['m_att']; 
    }


    $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT r_session, m_att, status  FROM stu_leave_request_more WHERE del=1 AND req_date='$att_current_date' AND student_id='$s_id' AND (r_session='fullday' OR r_session='afternoon') AND status =1"); 
    if(mysqli_num_rows($sql_l)>0)
    {
    $row_1=mysqli_fetch_array($sql_l); 
    $ases=$row_1['r_session'];
    $f_attendance[$ases]=$row_1['m_att']; 
    }
    
    $f_info='';
    if($f_attendance['fullday'] || $f_attendance['forenoon']==$f_attendance['afternoon']){ 
          $f_info=ucwords(($f_attendance['fullday']?$f_attendance['fullday']:$f_attendance['forenoon'])).', ';
    }
    else
    {
        if($f_attendance['forenoon'])
        $f_info.='F:'.ucwords($f_attendance['forenoon']).', ';
        if($f_attendance['afternoon'])
        $f_info.='A:'.ucwords($f_attendance['afternoon']).', ';
    } 
    $f_info=substr($f_info,0,-2);
      

    $prd_str='';
    $prd_str_arr=array();
    $sql_tsub=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(subject_id), period FROM timetable_tb WHERE del=1 AND course_id='$b_course_id' AND academic_year='$b_academic_year' AND current_year='$b_current_year' AND academic_type='$b_academic_type' AND from_date<='$att_current_date' AND to_date>='$att_current_date' AND t_day='$att_current_day' AND subject_id!='' AND period!='' $subject_search_str ORDER BY period ASC");
 //   echo "SELECT DISTINCT(subject_id), period FROM timetable_tb WHERE del=1 AND course_id='$b_course_id' AND academic_year='$b_academic_year' AND current_year='$b_current_year' AND academic_type='$b_academic_type' AND from_date<='$att_current_date' AND to_date>='$att_current_date' AND t_day='$att_current_day' AND subject_id!='' AND period!='' $subject_search_str ORDER BY period ASC<br><br>";
  $prd_count=0;
  $m_flag=array();
    while(($row_query=mysqli_fetch_array($sql_tsub))!=false)
    {
      $subject_id=$row_query[0];
      $period=$row_query[1];
      $machine_id=$ref_input['sub'][$subject_id];
      $a_from_time=$ref_input['prd'][$att_current_day][$period]['f'];
      $a_to_time=$ref_input['prd'][$att_current_day][$period]['t'];
      $a_session=$ref_input['prd'][$att_current_day][$period]['s'];
      $sub_cat=$ref_input['subcat'][$subject_id];
      //$prd_str.=$att_current_day.":".$period.":".$a_from_time.", ";
     
      if($f_attendance['fullday']){
          $f_leave_app=strtolower($f_attendance['fullday']); 
      }  
      else if($b_course_name=='P.G' && $prd_count==0){
        $f_leave_app=strtolower($f_attendance['forenoon']); 
      }    
      else if($b_course_name=='P.G' && $prd_count==1){ 
        $f_leave_app=strtolower($f_attendance['afternoon']); 
      }  
      if($f_attendance[$a_session] && $f_leave_app==''){
        $f_leave_app=strtolower($f_attendance[$a_session]); 
      }  
      

      if($f_leave_app){ 
        if($b_course_name=='P.G'){
         if($prd_count<2)
         {
          if($f_leave_app=='le')
          {
            $m_flag[$prd_count]='le';
            $attendance_status['le']+=0.5;  
          }
          else
          {
            $m_flag[$prd_count]='p';
            $attendance_status['p']+=0.5;   
          }
            $attendance_status['t']+=0.5; 
         }
        }
        else{ 
          if($f_leave_app=='le')
          {
            $prd_str.="l";
            $prd_str_arr[$period][$subject_id]='l';
            $attendance_status['le']++;
          }
          else
          {
            $prd_str.="X";
            $prd_str_arr[$period][$subject_id]='X';
            $attendance_status['p']++;  
          } 
          $attendance_status['t']++;
        } 
        $attendance_status['i']=$f_info;
      }  
      else
      {
      $sql_att_check="SELECT att_absent, att_present FROM student_att_tb WHERE
  del=1 AND
  academic_date='$att_current_date' AND
  academic_year ='$b_academic_year' AND
  academic_type='$b_academic_type' AND
  course_id ='".$b_course_id."'  AND
  current_year = '".$b_current_year."' AND
  att_period='$period'";
  $result_att_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_att_check);
  $row_att_check=mysqli_fetch_array($result_att_check);
  $f_present_list=explode(',',strtolower($row_att_check['att_present']));
    if(in_array(strtolower($s_student),$f_present_list)==true)
    {
      if($b_course_name=='P.G'){
       if($prd_count<2)
       {
        $m_flag[$prd_count]='p';
        $attendance_status['p']+=0.5; 
        $attendance_status['t']+=0.5; 
       }
      }
      else{
      $prd_str.="X";
      $prd_str_arr[$period][$subject_id]='X';
      $attendance_status['p']++; 
      $attendance_status['t']++;
      }  
    }
    else{

      


        
      if($machine_id && $a_from_time && $a_to_time)
      {
        $a_from_time=$att_current_date.' '.$a_from_time;
        $a_to_time=$att_current_date.' '.$a_to_time;
        $a_from_time=date('Y-m-d H:i:s',strtotime($a_from_time." -10 minutes"));
        $a_to_time=date('Y-m-d H:i:s',strtotime($a_to_time));
        $exam_id='';
        if($sub_cat=='e-learning'){ 
          $in_sql=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id  FROM activity_task_tb WHERE 
          exam_date='$att_current_date' AND
          academic_year ='$b_academic_year' AND
          course_type ='$b_academic_type' AND 
          course_id ='$b_course_id'  AND
          current_year = '$b_current_year' AND
          exam_period='$period' AND
          subject_id='$subject_id'
          ")); 
          $exam_id=$in_sql[0];
        } 
        if($exam_id)
          $in_sql=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM activity_answer_tb WHERE del=1 AND register_no='$s_student' AND exam_id='$exam_id' ")); 
        else 
        $in_sql=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT p_date  FROM $tbl_name WHERE p_date>='$a_from_time' AND p_date<='$a_to_time' AND tktno='$s_student' $machine_id ")); 
     if($b_course_name=='P.G'){
       if($prd_count<2)
       { 
        if($in_sql>0)
        {
          $m_flag[$prd_count]='p';
          $attendance_status['p']+=0.5;
        }
        else
        { 
          $m_flag[$prd_count]='a';
          $attendance_status['a']+=0.5;
        }
        $attendance_status['t']+=0.5;  
       }
      }
      else{
      if($in_sql>0)
      {
        $prd_str.="X";
        $prd_str_arr[$period][$subject_id]='X';
        $attendance_status['p']++;
      }
      else
      {
        $prd_str.="a";
        $prd_str_arr[$period][$subject_id]='a';
        $attendance_status['a']++;
      }
      $attendance_status['t']++;
      }  
      }
    }
    }
    $prd_count++;
    }
  
  if($b_course_name=='P.G') 
  $attendance_status['s']=call_attendance_flag($m_flag[0],$m_flag[1]);
   
    if($prd_str)
    {
    $attendance_status['s']=$prd_str;
    $attendance_status['sa']=$prd_str_arr;
    }

  }
  else {
    $attendance_status['s']='h';
  }

  return $attendance_status;

}

function getClassRoomNo($i_room_no)
{

  $row_room=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT machine_id, room_name from rooms_tb where del=1 AND id='$i_room_no'"));
  $machine_id=$row_room[0];
  $room_name=$row_room[1];
  $machine_array_string='';
  if($machine_id)
  {
    $machine_id_list=explode(',',$machine_id);
    foreach($machine_id_list as $mid)
    {
      $mid=trim($mid);
      if($mid)
      $machine_array_string.=" flag='$mid' OR";
    }
  }
  if($room_name)
  {
    $machine_id_list=explode(',',$room_name);
    foreach($machine_id_list as $mid)
    {
      $mid=trim($mid);
      if($mid)
      $machine_array_string.=" flag='$mid' OR";
    }
  }
  if($machine_array_string)
  {
    $machine_array_string=" AND ( ".substr($machine_array_string,0,-2)." )";
  }
  return $machine_array_string;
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



function t_to_s($time)
{
  $time_array=explode(':',$time);
  return ($time_array[0]*60*60)+($time_array[1]*60)+($time_array[2])+0;
}
function t_to_m($time)
{
  $time_array=explode(':',$time);
  return (($time_array[0]*60)+$time_array[1])+0;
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
