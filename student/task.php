<?PHP 
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php'); 
include('taskquestion.php'); 
$final_exam_submit='';
$final_exam_start='';
if($_SERVER['REQUEST_METHOD']=='POST')
{
	if($_POST['start_exam']!='')
	{
			$final_exam_submit=addslashes($_POST['start_exam']);
			$final_exam_start=addslashes($_POST['start_exam']);


      ///////////////Update Log////////////////
      $log_object=array($url_ref,'Approve & Start','Successful',$final_exam_start,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
      insert_log($log_object);

	}
	else if($_POST['exam_submit']!='')
	{
		$final_exam_submit=addslashes($_POST['exam_submit']);

    ///////////////Update Log////////////////
    $log_object=array($url_ref,'View Exam','Successful',$final_exam_submit,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
    insert_log($log_object);

	}
	if(!is_numeric($final_exam_submit))
	{
		$final_exam_submit=$final_exam_start='';
	}
}
else {
  $bs_post_data = print_r($_REQUEST, true);
  $bs_post_data =addslashes($bs_post_data);
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
}

 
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
     $ac_year=$academic_year_array[$bs_course_name]['regular']; 
     $ac_year_string=" AND academic_year='$ac_year' AND academic_batch='regular' ";
     if($bs_course_name=='U.G'){
      $ac_year_string=" AND ((academic_year='$ac_year' AND academic_batch='regular') OR (academic_year='".$academic_year_array[$bs_course_name]['additional']."' AND academic_batch='additional'))";   
     } 
     $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$u_sid' $ac_year_string AND course_id='$u_course_id' ORDER BY academic_year DESC, academic_batch DESC ");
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
     $ref_semester_no=($ua_current_year-1)+$academic_oesem_array[$bs_course_name][$ua_academic_type];
     }
 
$exam_id=$_REQUEST['r'];
$exam_key=$_REQUEST[i];
$allow_flag=0;
$exam_details=array();
if($exam_key==md5('exam_'.$exam_id)){
    
    $sql='SELECT * FROM  activity_task_tb WHERE del=1 
    AND id="'.$exam_id.'"
    AND course_id="'.$ref_course_id.'"
    AND course_type="'.$ref_academic_type.'"
    AND academic_year="'.$ref_academic_year.'"
    AND current_year="'.$ref_current_year.'"
    AND semester_no="'.$ref_semester_no.'"
    AND is_active=1
    AND from_date<="'.$a_user_dt.'"
    AND (to_date>="'.$a_user_dt.'" OR to_date="0000-00-00 00:00:00" ) 
    ';
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
    if(mysqli_num_rows($result)==1){
        $rows=mysqli_fetch_array($result);
        $exam_id = $rows['id'];
        $r_exam_name=$rows['exam_name'];
        $r_exam_date=$rows['exam_date'];
        $r_course_id=$rows['course_id'];
        $r_course_type=$rows['course_type'];
        $r_academic_year=$rows['academic_year'];
        $r_current_year=$rows['current_year'];
        $r_semester_no=$rows['semester_no'];
        $r_subject_id=$rows['subject_id'];
        $r_chapter_list=explode(',',$rows['chapter_list']);
        $rc_from=$rows['from_date'];
        $rc_to=$rows['to_date'];
        $is_active=$rows['is_active']; 
        $total_question=$rows['total_question']; 
        $test_duration=strtotime(($rc_to!='0000-00-00 00:00:00'?$rc_to:date('Y-m-d H:i:s',strtotime("+1 day"))));
        
       
         
        $sql_sub="SELECT A.subject_id, A.subject_name, B.id, B.subject_id, B.subject_name, B.subject_category, B.s_batch, B.department FROM basic_setup_subject_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.id=B.rid WHERE A.del=1 AND A.academic_year='$r_academic_year' AND A.course_id='$r_course_id' AND A.semester_no='$r_semester_no' AND B.del=1 AND B.id='$r_subject_id' ORDER BY A.subject_order ASC";
        $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
        $row_tsection=mysqli_fetch_array($result_sub); 
        $t_subject_id=$row_tsection[3];
        $t_subject_name=$row_tsection[4]; 
        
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
        $exam_details['edate']=date('d-m-Y',strtotime($r_exam_date));
        $exam_details['course']=convertNYear($r_current_year,$ref_course_name).' - '.$bs_degree_name;
        $exam_details['subject']=stripslashes($t_subject_id.' - '.$t_subject_name);
        $exam_details['unit']=$cid_list_str;
        $exam_details['date']=($rc_from!='0000-00-00 00:00:00'?"From ".date('d-m-Y h:i a',strtotime($rc_from)):'').
        ($rc_to!='0000-00-00 00:00:00'?" to ".date('d-m-Y h:i a',strtotime($rc_to)):'');
        
        $allow_flag=1;
      
        $sql_attended=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM activity_answer_tb WHERE del=1 AND register_no='$u_register_no' AND exam_id='$exam_id' ")); 
        $f_ans_id=$sql_attended['id']; 
	    $f_a_status=$sql_attended['a_status'];
	    $f_created_dt=$sql_attended['created_dt'];
	    $start_btn_str='<button type="submit" name="start_exam" value="'.$exam_id.'" class="btn btn-lg btn-danger"> Start  </button>';
	    
	    if($f_ans_id && $f_a_status=='')
    	{
    	  $cduration=strtotime($a_user_dt);
    	  if($cduration>$test_duration)
    	  { 
    	 	 $end_time=date('Y-m-d H:i:s',$a_user_dt);
    	 	 callCloseExam($f_ans_id,$exam_id,$u_register_no,$end_time,'time out'); 
    		 $start_btn_str='<button type="submit" name="completed" value="completed" class="btn btn-lg btn-danger"> Time Out </button>';
    	  }
    	  else {
    			$final_exam_id_ref=$exam_id;
    			$final_answer_id_ref=$f_ans_id;
    			$test_duration_ref=$test_duration;
    			//$total_question_ref=$ref_total_question;
    	  }
    	 } 
    	 else if($f_ans_id=='' && $final_exam_start)
    	 { 
     		 $sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO activity_answer_tb(exam_id,  register_no,  created_dt, created_ip, created_by) VALUES
     		 (  '$exam_id', '$u_register_no',  '$a_user_dt', '$a_user_ip', '$a_username')");
    
    		 $row_check=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM activity_answer_tb WHERE exam_id="'.$exam_id.'" AND register_no="'.$u_register_no.'"    AND del=1'));
    		 $f_ans_id=$row_check['id'];  
    		 if($f_ans_id){
     			$final_exam_id_ref=$exam_id;
     			$final_answer_id_ref=$f_ans_id;
    			$test_duration_ref=$test_duration; 
    		 }
    	 }
    	 
    	
    	  
	     if($final_answer_id_ref==""){
	         if($f_a_status!=""){
    	      
            $content_panel='<section class="panel">
            <div class="panel-body text-center"> 
            <h4>'.$exam_details['title'].'<br>
            <small>'.$exam_details['edate'].'</small></h4>
            <h5><strong>'.$exam_details['course'].'</strong></h5>
            <p><strong>'.$exam_details['subject'].'</strong></p>
            <p>'.$exam_details['unit'].'</p> 
            <p>'.$exam_details['date'].'</p>
            <p>'.($total_question+0).' Questions</p>
            <div class="col-sm-offset-2 col-sm-8 text-center">
            <br><br>
            <button type="button" name="completed_exam" value="completed" class="btn btn-lg btn-danger"> Completed </button>
            </div>
            </div>
            </section>';
            
    	 }
    	 else{
            $content_panel='<section class="panel">
            <div class="panel-body text-center"> 
            <h4>'.$exam_details['title'].'<br>
            <small>'.$exam_details['edate'].'</small></h4>
            <h5><strong>'.$exam_details['course'].'</strong></h5>
            <p><strong>'.$exam_details['subject'].'</strong></p>
            <p>'.$exam_details['unit'].'</p> 
            <p>'.$exam_details['date'].'</p>
            <p>'.($total_question+0).' Questions</p>
            <div class="col-sm-offset-2 col-sm-8 text-center">
            <br><br>
            '.$start_btn_str.'
            </div>
            </div>
            </section>';
    	 }
	    }
	    else{
	        
	     
	        /*
	        
          <tr> 
          <td align="left" nowrap>Duration</td>
          <td align="right" nowrap><strong style="font-size:12px;">'.$duration_string.'</strong></td>
          </tr>
          <tr> 
          <td align="left" nowrap>T.Marks</td>
          <td align="right" nowrap><strong>'.$total_marks.'</strong></td>
          </tr>
          '.$marks_str.'
          */
          
	          $final_report=' 
             <table border="0" cellpadding="0" cellspacing="0" width="100%" class="table table-bordered" >
          <tr> 
          <td align="left" colspan="2"><h4 style="margin: 0px;font-size: 20px;">'.$u_student_name.'</h4><strong>'.$u_register_no.'</strong> | 
          '.$exam_details['course'].'</td> 
          </tr>
              <tr bgcolor="#CCC"> 
          <td align="left" colspan="2"><h5>'.$exam_details['subject'].'</h5></td> 
          </tr>
              <tr> 
          <td align="left" colspan="2">'.$exam_details['title'].'</td> 
          </tr>
          
          <tr> 
          <td align="left" width="70%" nowrap>Date</td>
          <td align="right" width="30%" nowrap><strong>'.$exam_details['edate'].'</strong></td>
          </tr><tr> 
          <td align="left" width="70%" nowrap>T.Question</td>
          <td align="right" width="30%" nowrap><strong>'.($total_question+0).'</strong></td>
          </tr>
          </table><p>
          	 <small><strong>Note:</strong> After saving all answer, click "Save & Completed" button.</small> </p>';
    	 
	    }
    }                        
    
}
if($allow_flag==0){
    header("location:task_board.php");
}

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?PHP echo $exam_details['title'] ?></title>
		<?PHP   echo $basic_style_details_array['basic']; ?> 
		<link href="css/task.css?v=4" rel="stylesheet">
    <style>
    .shide, .profile-info .header_panel{ display:none; } 
    .profile-info { margin-bottom: 20px; padding-left: 0px;}
    .wrapper {  padding: 0px 0px 0px 15px; margin: 0px; }
    #main-content{ margin:0px;} body { background:#FFF; }
    </style>
  </head>

  <body>

  <section id="container" >

      <!--header start-->
      <?PHP   //require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP  // require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper"> 
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
			   
<form id="form1" name="form1" method="post" class="cmxform form-horizontal tasi-form" >
			    <?PHP 
	if($u_register_no && $final_exam_id_ref && $final_answer_id_ref)
    {
      
      $test_completed_ref=0;
      $input_str=trim(md5('exam_____'.$u_register_no.'_____'.$final_exam_id_ref.'_____'.$final_answer_id_ref));
      $fresult=getExamDetails($u_register_no, $final_exam_id_ref, $final_answer_id_ref, 1 ,$a_user_dt, '', '', '', 'view');
      $fstr=$fstr1=$fstr2=$fstr3='';
      if($fresult[0]==1)
      {
      $fstr=$fresult[1];
      $fstr1=$fresult[2];
      $fstr2=$fresult[3];
      $fstr3=$fresult[4];
      $exec_script='';
      }
      else if($fresult[0]==0)
        $exec_script='invalid();';
      else if($fresult[0]=='timeout')
          $exec_script='timeout();';
      else if($fresult[0]=='completed')
            $exec_script='completed();';
            
          


      echo '
      <input type="hidden" value="'.$input_str.'" name="checksum" id="checksum">
      <input type="hidden" value="'.$u_register_no.'" name="e_regno" id="e_regno">
      <input type="hidden" value="'.$final_exam_id_ref.'" name="e_exam" id="e_exam">
      <input type="hidden" value="'.$final_answer_id_ref.'" name="e_student" id="e_student">

  
      
       
      <section class="panel">
      <div class="panel-body ans_container" >
      <div class="row" style="background: #696969;"><a href="task_board.php" class="close_btn"><i class="icon-arrow-left"></i></a>
      <div class="col-sm-2 exam_timer" >
      <button type="button" class="btn btn-lg" id="test-time-left" > 00:00  </button> 
      </div>
      <div class="col-sm-10 no-padding" id="question_no_list" >
      '.$fstr2.'
      </div>
      <div class=" text-right" id="next_prev_button" >
      '.$fstr1.' 
      </div> 
      </div> 
      <div class="row">
      <div class="col-sm-12" id="submit_status"></div>
      <div class="col-sm-10"> 
      <div id="question_window"> 
      '.$fstr.'
      </div>
      </div>
      <div class="col-sm-2" id="right_panel"> 
      <div class="row">
      <div class="col-sm-12" id="question_attend_status"> 
        '.$fstr3.'
      </div>
      <div class="col-sm-12" > 
      '.$final_report.'
      </div>
      </div>
      </div>
      </div>
      </div>
 
      </section> 
      
   

       ';
    }
    else  echo $content_panel;
			    ?>


<div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
<div class="modal-dialog">
<div class="modal-content">
<div class="modal-header">
<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
<h4 class="modal-title">Confirm</h4>
</div>
<div class="modal-body">
Are you sure to Completed this task...
</div>
<div class="modal-footer">
<button data-dismiss="modal" class="btn btn-md btn-default" type="button">Close</button>
<button class="btn btn-md btn-danger" type="button" onclick="submitAnswer(2)" value="Confirm" name="delete" >Confirm</button>
</div>
</div>
</div>
</div>

</form>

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
