<?PHP 
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php'); 
include('taskquestion.php'); 
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
///// cmd by saravanan 19-06-2024//////
///$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
///insert_log($log_object);
 

 
     $sql_search="SELECT * FROM student_profile_tb WHERE del=1 AND register_no='$a_username' ";
     $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
     $row_stu=mysqli_fetch_array($result_search);
     $u_sid=$row_stu['id'];
     $u_admission_no=$row_stu['admission_no'];
     $u_course_id=$row_stu['course_id'];
     $u_uregister_no=$row_stu['uregister_no'];
     $u_register_no=$row_stu['register_no'];
     $u_student_name=$row_stu['student_name'];
     $u_student_initial=$row_stu['student_initial'];
     $u_student_ac_year=$row_stu['academic_year'];
    
     $sql_course='SELECT course_name, degree_name, department_name, course_duration FROM basic_setup_course_tb WHERE id="'.$u_course_id.'" ';
     $result_course=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_course);
     $row_course=mysqli_fetch_array($result_course);
     $bs_course_name=$row_course['course_name'];
     $bs_degree_name=$row_course['degree_name'];
     $bs_department_name=$row_course['department_name'];
     $bs_course_duration=$row_course['course_duration'];
     $bs_degree_name=stripslashes($bs_degree_name).(trim($bs_department_name)?" - ".stripslashes($bs_department_name):"");
     $ua_current_year='';
     $ua_academic_type='';
     $ua_academic_year='';
     
     $ISINTERN=0;
     if($ISINTERN==1)
     {
       $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$u_sid' AND current_year='$bs_course_duration' AND course_id='$u_course_id'");
       $row_ac=mysqli_fetch_array($sql_ac);
       $ua_id =$row_ac['id'];
       $ua_current_year=$row_ac['current_year'];
       $ua_academic_type=strtolower($row_ac['academic_batch']);
       $ua_academic_year=$row_ac['academic_year'];
       if($ua_current_year)
       {
       $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM basic_subject_batch_tb WHERE course_id="'.$u_course_id.'" AND academic_year="'.$ua_academic_year.'" AND current_year="'.$ua_current_year.'" AND academic_type="'.$ua_academic_type.'" AND ( roll_no="'.$u_register_no.'" OR roll_no LIKE "'.$u_register_no.',%" OR roll_no LIKE "%,'.$u_register_no.'" OR roll_no LIKE "%,'.$u_register_no.',%") AND del=1'));
        $ref_student_batch=$sql_batch[0];
        $ref_academic_year=$ua_academic_year;
        $ref_course_name=$bs_course_name;
        $ref_course_id=$u_course_id;
        $semester_name_ref=$ua_current_year;
        $ref_academic_type=$ua_academic_type;
       }
    
     }
     ////////////////////////////For Regular Student/////////////////
     if($ua_current_year=='')
     {
     $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
     $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
     $row_c_academic=mysqli_fetch_array($result_c_academic);
     $academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
     $academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
     $academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year']; 
    $academic_oesem_array['U.G']['regular']=$row_c_academic['ug_odd_even_sem'];
    $academic_oesem_array['U.G']['additional']=$row_c_academic['ug_odd_even_sem'];
    $academic_oesem_array['P.G']['regular']=$row_c_academic['pg_odd_even_sem'];
   /////////////////temp 2023-2024//////////////////////// 
    $temp_acyear=$academic_year_array[$bs_course_name]['regular'];
if($temp_acyear=='2022-2023')  { 
$a_year_temp1=explode('-',$academic_year_array[$bs_course_name]['regular']);
    $a_year_1=$a_year_temp1[0];
    $a_year_2=$a_year_temp1[1];
    //$ac_year=($a_year_1+1).'-'.($a_year_2+1);
    $ac_year=($a_year_1).'-'.($a_year_2);
    
    $ac_year1=($a_year_1+1).'-'.($a_year_2+1);
}
else  
    $ac_year=$academic_year_array[$bs_course_name]['regular'];
    
    
    
    
    // $ac_year=$academic_year_array[$bs_course_name]['regular']; 
     $ac_year_string=" AND academic_year='$ac_year' AND academic_batch='regular' ";
    //  if($bs_course_name=='U.G'){
         
    //   $ac_year_string=" AND ((academic_year='$ac_year' AND academic_batch='regular') OR (academic_year='".$academic_year_array[$bs_course_name]['additional']."' AND academic_batch='additional'))";   
    //  } 
     
     if($bs_course_name=='U.G' && $u_student_ac_year!='2023-2024' ){
                 
              $ac_year_string=" AND ((academic_year='$ac_year' AND academic_batch='regular') OR (academic_year='".$academic_year_array[$bs_course_name]['additional']."' AND academic_batch='additional'))";   
             }
             elseif($bs_course_name=='U.G' && $u_student_ac_year=='2023-2024' ){
               
              $ac_year_string=" AND ((academic_year='$ac_year1' AND academic_batch='regular') OR (academic_year='".$academic_year_array[$bs_course_name]['additional']."' AND academic_batch='additional'))";  
     
             }
     
     $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$u_sid' $ac_year_string AND course_id='$u_course_id' ORDER BY academic_year DESC, academic_batch DESC ");
  // echo "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$u_sid' $ac_year_string AND course_id='$u_course_id' ORDER BY academic_year DESC, academic_batch DESC ";
     
     $row_ac=mysqli_fetch_array($sql_ac);
     $ua_id =$row_ac['id'];
     $ua_current_year=$row_ac['current_year'];
     $ua_academic_type=strtolower($row_ac['academic_type']);
     $ua_academic_batch=strtolower($row_ac['academic_batch']);
     $ac_year=$row_ac['academic_year']; 
     $ref_academic_year=$ac_year;
     $ref_course_name=$bs_course_name;
     $ref_course_id=$u_course_id;
     $ref_current_year=$ua_current_year;
     $ref_academic_type=$ua_academic_batch;
    if($academic_oesem_array[$bs_course_name][$ua_academic_type]!='')
    {
     $ref_semester_no=($ua_current_year-1)+$academic_oesem_array[$bs_course_name][$ua_academic_type];
    }else{
        $ref_semester_no=$ua_current_year;
    }
}
 
$exam_id=$_REQUEST['r'];
$exam_key=$_REQUEST[i];
$allow_flag=0;
$exam_details=array();
$c_date=date('Y-m-d',strtotime($a_user_dt));
$c_date_ext=strtotime($a_user_dt);
$c_date_time=$a_user_dt;
$c_date_fstr=strtotime($a_user_dt.' +23 hour +59 minute');
$c_date_str=strtotime($a_user_dt);
$c_date_tstr=strtotime($a_user_dt.' -6 hour'); 
$d_date_str=strtotime($a_user_dt.' +3 day');
//echo $a_user_dt;
/////////// temp for 2022-2023 ////////////
// if($ref_current_year==3)
// {
// $ref_academic_year='2022-2023';
// $ref_current_year='4';
// $ref_semester_no='4';
// }
//////end///////

      $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM basic_subject_batch_tb WHERE course_id="'.$u_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_semester_no.'" AND academic_type="'.$ref_academic_type.'" AND ( roll_no="'.$u_register_no.'" OR roll_no LIKE "'.$u_register_no.',%" OR roll_no LIKE "%,'.$u_register_no.'" OR roll_no LIKE "%,'.$u_register_no.',%") AND del=1'));
               $student_batch=$sql_batch[0];
               
          //     echo "&&&&".$student_batch;

               $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM basic_subject_batch_tb WHERE course_id="'.$u_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_semester_no.'" AND academic_type="'.$ref_academic_type.'" AND del=1 ORDER BY batch_no+0 DESC LIMIT 0,1'));
               $total_batch_ref=1;
               if($sql_batch[0]>0)
               $total_batch_ref=$sql_batch[0];


               $sub_batch=array();
               $bch_str='A';
               for($bch=1;$bch<=$total_batch_ref;$bch++)
               $sub_batch[$bch]=$bch_str++;





//echo "^^^".$ref_current_year.'&&&'.$ref_academic_year;
/*$sql_dt=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM activity_time_tb WHERE atype=1 AND ayear="'.$ref_current_year.'" ')); 
$t_from_time=$c_date.' '.$sql_dt['from_time'];
$t_to_time=$c_date.' '.$sql_dt['to_time'];
      echo 'SELECT * FROM activity_time_tb WHERE atype=1 AND ayear="'.$ref_current_year.'" ';         
 */
    
    $sql='SELECT * FROM  activity_task_tb WHERE del=1  
    AND course_id="'.$ref_course_id.'"
    AND course_type="'.$ref_academic_type.'"
    AND academic_year="'.$ref_academic_year.'"
    AND current_year="'.$ref_current_year.'"
    AND semester_no="'.$ref_semester_no.'"
    AND exam_date>="'.$c_date.'" 
    
    order BY class_from ASC'; 
//   echo $sql; ////AND class_from<="'.$c_date_time.'" 
    $sql_question=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
    $counter=0;
    $content_panel='<div class="panel-group" >';
    $cin=' in';
    while(($rows=mysqli_fetch_array($sql_question))!=false)
    { 
        $exam_id = $rows['id'];
        $r_exam_name=$rows['exam_name'];
        $r_exam_period=$rows['exam_period'];
        $r_course_id=$rows['course_id'];
        $r_course_type=$rows['course_type'];
        $r_academic_year=$rows['academic_year'];
        $r_current_year=$rows['current_year'];
        $r_semester_no=$rows['semester_no'];
        $r_batch_no=$rows['batch_no'];
        $r_subject_id=$rows['subject_id'];
        $r_chapter_list=explode(',',$rows['chapter_list']);
        $rc_exam_date=$rows['exam_date'];
        $is_active=$rows['is_active']; 
        $total_question=$rows['total_question']; 
        $r_class_info=$rows['class_info'];
        $r_handle_link=$rows['handle_link'];
        $r_material_link1=$rows['material_link1'];
        $r_material_link2=$rows['material_link2'];
        $r_assignment_link=$rows['assignment_link'];
        $r_assignment_info=$rows['assignment_info'];
        $r_created_by=$rows['created_by'];
        
 
      
      
        if($staff_list_array[$r_created_by]==''){
            $sql_staff="SELECT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A  WHERE A.del=1   AND A.staff_id='$r_created_by' ";
             $result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
             while(($row_staff=mysqli_fetch_array($result_staff))!=false)
             {
               $st_id=$row_staff['id'];
               $staff_id=$row_staff['staff_id'];
               $name_title=$row_staff['staff_title'];
               $staff_name=$row_staff['staff_name'];
               $staff_initial=$row_staff['staff_initial'];
               $st_label=stripslashes(trim($name_title.'. '.$staff_initial.' '.$staff_name));
               $staff_list_array[$r_created_by]=$st_label;
             }
        }
         
        $created_by= $staff_list_array[$r_created_by];           
        
        
        $r_cls_from=$rows['class_from'];
        $r_cls_to=$rows['class_to'];
        $r_ass_from=$rows['asmt_from'];
        $r_ass_to=$rows['asmt_to'];
        $rc_from=$rows['from_date'];
        $rc_to=$rows['to_date'];
        
    //    echo $rc_from."&&&".$rc_to;
        
        $r_class_info=stripslashes($r_class_info);
        $r_handle_link=stripslashes($r_handle_link); 
        $r_material_link1=stripslashes($r_material_link1); 
        $r_material_link2=stripslashes($r_material_link2); 
        $r_assignment_link=stripslashes($r_assignment_link);
        $r_assignment_info=stripslashes($r_assignment_info);
     /*   if($t_from_time!=$rc_from || $t_to_time!=$rc_to){
            $rc_from=$t_from_time;
            $rc_to=$t_to_time;
            mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE activity_task_tb SET from_date='".$t_from_time."', to_date='".$t_to_time."' WHERE  id='".$exam_id."' ");
        }*/
                            
                            
        $test_duration=strtotime(($rc_to!='0000-00-00 00:00:00'?$rc_to:date('Y-m-d H:i:s',strtotime("+1 day"))));
        
       $subject_subcat_array=array();
            $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  subject_master WHERE del=1 AND category='Timetable' ORDER BY category_order ASC");
            while(($row_dept=mysqli_fetch_array($result_dept))!=false)
            {
            $r_department_name=$row_dept['category_name'];
            $r_id=$row_dept['id'];
            $r_department_name=stripslashes($r_department_name);
            $subject_subcat_array[$r_id]=$r_department_name;
            }
         
        $sql_sub="SELECT A.subject_id, A.subject_name, B.id, B.subject_id, B.subject_name, B.subject_category, B.s_batch, B.department, B.short_subject_name FROM basic_setup_subject_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.id=B.rid WHERE A.del=1 AND A.academic_year='$r_academic_year' AND A.course_id='$r_course_id' AND A.semester_no='$r_semester_no' AND B.del=1 AND B.id='$r_subject_id'   ORDER BY A.subject_order ASC";
     //   echo $sql_sub;
        $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
        $row_tsection=mysqli_fetch_array($result_sub); 
        $t_subject_id=$row_tsection[3];
        $t_subject_name=$row_tsection[4]; 
        $t_subject_sname=$row_tsection[8];
        $t_batch=$row_tsection[6];
        $t_subject_scat=$row_tsection[5];
        
        
        
        $cid_list='';
        $cid_list_str='';
        foreach($r_chapter_list as $cid){
            $cid_list.= " A.id='$cid' OR";
        }
        if($cid_list){
            $cid_list=" AND (".substr($cid_list,0,-2).")"; 
        	$sqlc="SELECT A.id, A.name, B.id, B.name FROM  basic_subject_chapter AS A INNER JOIN  basic_subject_unit AS B ON A.u_id=B.id WHERE A.del=1 AND B.del=1 AND course_id='$r_course_id' AND academic_year='$r_academic_year' AND current_year='$r_semester_no' AND subject_id='$r_subject_id'  $cid_list  ORDER BY B.u_order ASC, A.c_order ASC";
            $resultc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sqlc); 
            if(mysqli_num_rows($resultc)>0){ 
                $temp_unit_str=array();
                while(($rowc=mysqli_fetch_array($resultc))!=false)
                { 
                    $cpt_id=$rowc[0];
                    $cpt_name=$rowc[1]; 
                    $unt_id=$rowc[2];
                    $unt_name=$rowc[3];   
        			$temp_unit_str[$unt_id]['u']=stripslashes($unt_name);
        			$temp_unit_str[$unt_id]['c'][]=stripslashes($cpt_name); 
                }
                foreach($temp_unit_str as $uid => $udetails){
                    
                    $cid_list_str.='<strong>'.$udetails['u'].': </strong><i>'.implode(', ',$udetails[c]).'</i>';
                }
            }
        }                 
        
        
       
        $exam_details['title']=stripslashes($r_exam_name);
        $exam_details['edate']=date('d-m-Y',strtotime($rc_exam_date));
        
        $exam_details['course']=convertNYear($r_current_year,$ref_course_name).' - '.$bs_degree_name;
        $exam_details['subject']=stripslashes($t_subject_id.' - '.$t_subject_name);
        $exam_details['unit']=$cid_list_str;
        $exam_details['date']=($rc_from!='0000-00-00 00:00:00'?"From ".date('h:i a',strtotime($rc_from)):'').
        ($rc_to!='0000-00-00 00:00:00'?" to ".date('h:i a',strtotime($rc_to)):'');
      //  echo $exam_details['date'];
         $exam_details['ptime']=($r_cls_from!='0000-00-00 00:00:00'?date('h:i a',strtotime($r_cls_from)):'').
        ($r_cls_to!='0000-00-00 00:00:00'?" to ".date('h:i a',strtotime($r_cls_to)):'');
        
        $period_str_details='';
        $bcolor='panel-info';
        $live_str='';
        if(strtotime($r_cls_from)<=$c_date_str && strtotime($r_cls_to)>=$c_date_str){
         $live_str='<span class="btn btn-xs btn-danger">Live</span> ';
         $bcolor='panel-success';
        }
        
        if(strtotime($r_cls_from)<=$c_date_fstr && (strtotime($r_cls_to)-900)>=$c_date_str){
            $period_str_details.='
             <div class="list-group-item">
            <h4 class="list-group-item-heading">Class</h4>
            <div class="list-group-item-text">'.$r_class_info.' </div>
            <div class="list-group-item-text"  >
                    '.
                    ($r_material_link1?'<p> Material Link: <a href="'.$r_material_link1.'" class="btn btn-xs btn-info" target="_blank">Click here</a> </p>':'').
                    ($r_handle_link?'<p>Pre Assessment Link: <a href="'.$r_handle_link.'" class="btn btn-xs btn-success" target="_blank">Click here</a> </p>':'').' 
            </div>
            </div>';
        }
        //$c_date_tstr chnaged to $c_date_str 12-07-2024 
        else if((strtotime($r_cls_to)-600)<=$c_date_str && strtotime($r_cls_to)>=$c_date_str){
            $live_str='<span class="btn btn-xs btn-danger">Live</span> ';
            $bcolor='panel-success';
            $period_str_details.='
             <div class="list-group-item">
            <h4 class="list-group-item-heading">Class</h4>
            <div class="list-group-item-text">'.$r_class_info.' </div>
            <div class="list-group-item-text"  >
                    '.($r_material_link1?'<p> Material Link: <a href="'.$r_material_link1.'" class="btn btn-xs btn-info" target="_blank">Click here</a> </p>':'').
                    ($r_handle_link?'<p>Pre Assessment Link: <a href="'.$r_handle_link.'" class="btn btn-xs btn-success" target="_blank">Click here</a> </p>':'').
                    ($r_material_link2?'<p> Post Assessment Link: <a href="'.$r_material_link2.'" class="btn btn-xs btn-success" target="_blank">Click here</a> </p>':'').' 
            </div>
            </div>';
        }
        else if(strtotime($r_cls_from)<=$d_date_str){
             
            $period_str_details.='
             <div class="list-group-item">
            <h4 class="list-group-item-heading">Class</h4>
            <div class="list-group-item-text">'.$r_class_info.' </div>
            <div class="list-group-item-text"  >
            
                    '.
                    ($r_material_link1?'<p> Material Link: <a href="'.$r_material_link1.'" class="btn btn-xs btn-info" target="_blank">Click here</a> </p>':'').' 
            </div>
            </div>';
        }
        if(strtotime($r_ass_from)<=$c_date && strtotime($r_ass_to)>=$c_date){  
            $period_str_details.='<div class="list-group-item">
            <h4 class="list-group-item-heading">Assignment</h4>
            <div class="list-group-item-text">'.$r_assignment_info.'</div>
            <div class="list-group-item-text"  >
            '.($r_assignment_link?'<p> Assignment Link: <a href="'.$r_assignment_link.'" target="_blank"  class="btn btn-xs btn-info" >Click here</a> </p>':'').' 
            </div>
          </div>';
        }
      //  echo date('d-m-Y',strtotime($c_date))."<br>";
    //  echo (strtotime($rc_from)."--".$c_date."--".strtotime($rc_to)."--".$c_date."--".$total_question>0);
 //   echo $rc_to."%%<br>";
 //   echo $c_date_ext."$$<br>";
        if(strtotime($rc_from)<=$c_date_ext && strtotime($rc_to)>=$c_date_ext && $total_question>0){
        //    echo "hello";
        $sql_attended=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM activity_answer_tb WHERE del=1 AND register_no='$u_register_no' AND exam_id='$exam_id' ")); 
        $f_ans_id=$sql_attended['id']; 
	    $f_a_status=$sql_attended['a_status'];
	    $f_created_dt=$sql_attended['created_dt']; 
	    if($f_ans_id && $f_a_status=='')
    	{
    	  $cduration=strtotime($a_user_dt);
    	  if($cduration>$test_duration)
    	  { 
    	 	 $end_time=date('Y-m-d H:i:s',$a_user_dt);
    	 	 $f_a_status='time out';
    	 	 callCloseExam($f_ans_id,$exam_id,$u_register_no,$end_time,'time out');  
    	  } 
    	 }
    	 
    	 $correct_answered='';
    	 if($f_a_status){
    	     
    	     $sql_ca=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT Distinct(A.question_id) FROM  activity_marks_tb AS A INNER JOIN activity_answer_tb AS B ON B.id=A.a_no WHERE A.del=1 AND B.del=1 AND B.exam_id='$exam_id' AND B.register_no='$u_register_no' AND A.cmarks=A.marks AND A.marks!='' "));
    	   
    	   $correct_answered='<p>Correct Answer(s): <strong>'.($sql_ca+0).'</strong></p>';  
	       $start_btn_str='<a  href="'.ADMIN_PATH.'/student/task_sheet?i='.md5('exam_'.$exam_id).'&r='.$exam_id.'" class="btn btn-xs btn-success"> '.ucwords($f_a_status).' & View Answer </a>';
    	 }
    	 else{
    //	     echo 'i='.md5('exam_'.$exam_id).'&r='.$exam_id.'--'.ADMIN_PATH;
	       $start_btn_str='<a  href="'.ADMIN_PATH.'/student/task?i='.md5('exam_'.$exam_id).'&r='.$exam_id.'" class="btn btn-xs btn-danger"> Start Test  </a>';
    	 }
    	 
    	 $period_str_details.='<div class="list-group-item">
            <h4 class="list-group-item-heading">Test</h4>
            <div class="list-group-item-text">
            <p>Time: '.$exam_details['date'].'  '.$start_btn_str.'</p>
            </div> 
          </div>';
          
    	 
        }
    
    if($t_batch==1 && $r_batch_no==$student_batch && $period_str_details)
      {
         	   $content_panel.=' <div class="panel '.$bcolor.'">
    <div class="panel-heading">
      <h3 class="panel-title">
        <a data-toggle="collapse" data-parent="#accordion" href="#collapse'.$exam_id.'">'.$live_str.' '.$exam_details['edate'].' | 
        Period '.$r_exam_period.' : '.$t_subject_sname.' - '.$subject_subcat_array[$t_subject_scat].' - Batch '.$sub_batch[$r_batch_no].' |  '.$exam_details['title'].'  | '.$exam_details['ptime'].' </a>
      </h3>
    </div>
    <div id="collapse'.$exam_id.'" class="panel-collapse collapse'.$cin.'">
      <div class="panel-body">
        '.($exam_details['unit']?'<h5>Topic: '.$exam_details['unit'].'</h5>':'').'
        '.($created_by?'<h5>Handle by:  '.$created_by.'</h5>':'').'
        
      
      <div class="list-group">
         
          '.$period_str_details.'
        
      </div>

      </div>
    </div>
  </div> ';
        }
    
    if($t_batch==0 && $period_str_details)
      {
         	   $content_panel.=' <div class="panel '.$bcolor.'">
    <div class="panel-heading">
      <h3 class="panel-title">
        <a data-toggle="collapse" data-parent="#accordion" href="#collapse'.$exam_id.'">'.$live_str.' '.$exam_details['edate'].' | 
        Period '.$r_exam_period.' : '.$t_subject_sname.' - '.$subject_subcat_array[$t_subject_scat].' |  '.$exam_details['title'].'  | '.$exam_details['ptime'].' </a>
      </h3>
    </div>
    <div id="collapse'.$exam_id.'" class="panel-collapse collapse'.$cin.'">
      <div class="panel-body">
        '.($exam_details['unit']?'<h5>Topic: '.$exam_details['unit'].'</h5>':'').'
        '.($created_by?'<h5>Handle by:  '.$created_by.'</h5>':'').'
        
      
      <div class="list-group">
         
          '.$period_str_details.'
        
      </div>

      </div>
    </div>
  </div> ';
        }
                               
  /*  <div class="col-sm-4"> <section class="panel">
            <div class="panel-body text-center"> 
            <h4><br>
            <small>'.$exam_details['edate'].'</small></h4>
            <h5><strong>'.$exam_details['course'].'</strong></h5>
            <p><strong>'.$exam_details['subject'].'</strong></p>
            <p></p> 
            <p>'.$exam_details['date'].'</p>
            <p>'.($total_question+0).' Questions</p>
            '.$correct_answered.'
            <div class="col-sm-offset-2 col-sm-8 text-center">
            <br><br>
            '.$start_btn_str.'
            </div>
            </div>
            </section></div>*/
            
      //  $cin='';
        
        
    	 $counter++;

    	 
    }                        
    
 
 

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
		<?PHP   echo $basic_style_details_array['basic']; ?> 
    <style>
    .shide { display:none; } 
    h3.panel-title a {
        font-size: 18px;
        font-weight: bold; 
    }
    .panel-success > .panel-heading { 
    background-color: #98d57f; 
    }
    </style>
  </head>

  <body>

  <section id="container" >

      <!--header start-->
      <?PHP    require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP    require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper"> 
		  <?PHP   echo $breadcrumb_details ?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
                <div class="row">
                    <div class="col-sm-offset-1 col-sm-10">
                    <?PHP echo $content_panel ?>
                    </div>
                </div>

           </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>



   <?PHP 

     echo $basic_js_details_array['basic'];?>
   <script type="text/javascript" src="taskquestion.js?v=2"></script> 

  </body>
</html>
