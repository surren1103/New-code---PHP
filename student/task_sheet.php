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
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
 
 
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
    $academic_oesem_array['U.G']['additional']=$row_c_academic['uga_odd_even_sem'];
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
    AND total_question>0
    AND from_date<="'.$a_user_dt.'"
    AND (to_date>="'.$a_user_dt.'" OR to_date="0000-00-00 00:00:00" ) 
    ';
    $sql_question=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
    $counter=0;
    while(($rows=mysqli_fetch_array($sql_question))!=false)
    { 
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
        $exam_details['subject_name']=stripslashes($t_subject_name);
        $exam_details['unit']=$cid_list_str;
        $exam_details['date']=($rc_from!='0000-00-00 00:00:00'?"From ".date('d-m-Y h:i a',strtotime($rc_from)):'').
        ($rc_to!='0000-00-00 00:00:00'?" to ".date('d-m-Y h:i a',strtotime($rc_to)):'');
        
        $allow_flag=1;
      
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
    	     
    	     $sql_ca=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.question_id, A.cmarks, A.marks, A.answer  FROM  activity_marks_tb AS A INNER JOIN activity_answer_tb AS B ON B.id=A.a_no WHERE A.del=1 AND B.del=1 AND B.exam_id='$exam_id' AND B.register_no='$u_register_no'   ");
    	    $s_marks=array();
    	    $s_correct=0;
    	    while(($row_mark=mysqli_fetch_array($sql_ca))!=false)
            {
                
                $m_qid=$row_mark[0];
                $m_cmark=$row_mark[1];
                $m_mark=$row_mark[2];
                $m_answer=$row_mark[3];
                
                
                $s_marks[$m_qid]['att']=1; 
                $s_marks[$m_qid]['ans']=$m_answer; 
                if($m_cmark==$m_mark){
                    $s_marks[$m_qid]['mark']='c'; 
                    $s_correct++;
                }
                else if($m_mark==""){
                    $s_marks[$m_qid]['mark']='na'; 
                }
                else if($m_cmark!=$m_mark){
                    $s_marks[$m_qid]['mark']='wa'; 
                }  
            } 
    	      $sql_question=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  activity_question_tb WHERE del=1 AND exam_id='$exam_id' ORDER BY q_order ASC");
              $final_question_list=array();
              $qcount=1;
              $answer_input_string='';
              $question_border='';
              while(($row_q1=mysqli_fetch_array($sql_question))!=false)
              {
                $q_id=$row_q1['id'];
                $q_question=$row_q1['question'];
                $q_answer=$row_q1['answer']; 
                $question_type=$row_q1['question_type'];  
                $aoption_1=$row_q1['option_1'];
                $aoption_2=$row_q1['option_2'];
                $aoption_3=$row_q1['option_3'];
                $aoption_4=$row_q1['option_4'];
                $set_cmarks=$row_q1['c_mark'];
                $set_wmarks=$row_q1['w_mark'];
                $q_type=1;
                $oa_ans=$s_marks[$q_id]['ans'];
                   
                
                $q_question=stripslashes($q_question);
            	$q_question=strip_tags($q_question, '<p><img><audio><iframe><video><source><br><sup><sub><strong><i><em><li><ul><ol><span><div><table><tr><td><th><maction><math><menclose><merror><mfenced><mfrac><mglyph><mi><mlabeledtr><mmultiscripts><mn><mo><mover><mpadded><mphantom><mroot><mrow><ms><mspace><msqrt><mstyle><msub><msubsup><msup><mtable><mtd><mtext><mtr><munder><munderover><semantics>'); 
                $q_question=mb_convert_encoding($q_question, 'HTML-ENTITIES', 'UTF-8');
            
            	$answer_string='';  
                $img_ans='<img src="img/icon/none.png" width="40"  />';
                if($question_type=='objective'){ 
                    $wanswer_order_array=array('a' => $aoption_1, 'b' => $aoption_2, 'c' => $aoption_3, 'd' => $aoption_4);
                	$astr='A';
                    $fans_str='';
                    foreach($wanswer_order_array as $wi => $options)
                    {
                    $options=stripslashes($options);
                	$options=strip_tags($options, '<img><audio><iframe><video><source><br><sup><sub><strong><i><em><li><ul><ol><span><div><table><tr><td><th><maction><math><menclose><merror><mfenced><mfrac><mglyph><mi><mlabeledtr><mmultiscripts><mn><mo><mover><mpadded><mphantom><mroot><mrow><ms><mspace><msqrt><mstyle><msub><msubsup><msup><mtable><mtd><mtext><mtr><munder><munderover><semantics>'); 
                	$c1=' background:#fff; color:#333; ';
                	$fans='';
                	
                	
                	if(strtolower($oa_ans)==strtolower($wi))
                	{
                	  if(strtolower($q_answer)==strtolower($oa_ans))
                	  {  
                      	  $img_ans='<img src="img/icon/correct.png" width="40" /> ';
                	  }
                	  else
                	      $img_ans='<img src="img/icon/wrong.png"  width="40"  /> ';
                        
                	  $c1='border:solid 1px #333; background:#333333; color:#FFF; '; 
                	  $fans='background: #DDD; ';
                	  
                	}
                	if(strtolower($q_answer)==strtolower($wi) ){
                        $c1='border:solid 1px #1dae38; background:#1dae38; color:#FFF; '; 
                	  $fans='background: #effff4; ';
                    }
                	
                
                	$fans_str.='
                	<tr>
                	<td height="20" valign="top"  class="answer_label" style="padding:5px 10px 5px 5px; '.$fans.'" >  
                	'.$img_ans1.'
                	<div style="width:15px; height:15px;  line-height:15px; font-weight:bold; text-align:center; ">'.$astr.'.</div> </td>
                	<td valign="top"  class="answer_label" style="padding:5px 10px 5px 5px; '.$fans.'" width="100%"> '.$options.'</td> </tr>
                	';
                	$astr++;
                	}
	
                	$answer_string.='
                	<tr>
                	<td height="20" valign="top"  class="answer_label"><div style="position:relative; width:0px; height:0px; clear:both;">'.$img_ans_old.'</div></td>
                	<td height="20" valign="top" class="border-dleft"><table border="0" cellpadding="3">'.$fans_str.'</table></td>
                	</tr> 
                	';
                	 
                
                
                	}
                else {
                
                		  
                		 
                 
                	  $answer_string='
                  	<tr>
                  	<td valign="top"  class="answer_label"><div style="position:relative; width:0px; height:0px; clear:both;">'.$img_ans_old.'</div></td>
                  	<td valign="top"  class="answer_label border-dleft"> '.$oa_ans.'</td>
                  	</tr>  ';
                	
                		
                	}
                	
                	
                $answer_input_string.='
            	<tr><td>
            	<div class="qt_container">
                        <table width="100%" cellpadding="0" cellspacing="0" border="0" >
                        <tr>
                        <td '.$question_border.' ></td>
                        <td  '.$question_border.' height="10" class="border-dleft"></td></tr>
                        <tr>
                        <td height="20" width="4%" valign="top" align="right" style="position:relative;"><strong style="font-size:20px;"> '.($qcount++).'.</strong>
                        <div style="position:absolute; width:0px; height:0px; clear:both; float:left; padding: 0px;">'.$img_ans.'</div></td>
                        <td width="96%" class="border-dleft" valign="top">
                        <strong> '.$q_question.'</strong></td>
                        </tr>
                        '.$answer_string.'</table>
                        </div>
            	</td></tr>';
               $question_border='style="border-bottom: solid 1px #999;"';
                 
              } 
           
           $answer_input_string='<table width="100%" cellpadding="0" cellspacing="0" border="0" >'.$answer_input_string.'
            <tfoot> <tr> 
            		  <th  height="30" align="right" width="200" class="nobg noborder"><span  id="print_page_no" style="text-align:center;">&nbsp;</span>  </th>
            		  </tr>
            </tfoot></table>';

              
                      
    	     
    	      
    	   $doc_task_title='<title>'.$exam_details['title'].' | '.$exam_details['subject'].'</title>';
    	   $content_panel=' 
    	   
    	   <div class="col-sm-12"> 
    	   <section class="panel">
            <div class="panel-body"> 
        
            <div class="col-sm-12 row"> 
            
            <div class="col-sm-8" >  
            <h3 style="margin:0px;">'.$exam_details['title'].'</h3>
            <h4 style="margin:0px;"><strong>'.$exam_details['subject_name'].'</strong></h4>
            <p class="answersheet_student_name">Topic(s): '.$exam_details['unit'].'</p>
            <p  style="font-size:18px; margin:0px;"><small><b>Date: </b></small>
            '.$exam_details['edate'].'
            <br><small><b>Total Question(s):</b> </small> 
            <b>'.$total_question.' </b><br>
            <small> <b>Correct Answer(s):</b> </small> 
            <b>'.$s_correct.'</b>
            </p> </div>
            </div> 
            <div class="col-sm-12 row"> 
             '.$answer_input_string.'
            </div>
             
            </div>
            </section>
            </div>';
            
     
    	 } 
    	 
    	 
    }   
    
}
    
 
 

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
		<?PHP   echo $basic_style_details_array['basic'].$doc_task_title; ?> 
    <style>
    .shide, .profile-info .header_panel { display:none; } 
    .profile-info { margin-bottom: 20px; padding-left: 0px;}
    .border-dleft { 
   padding-left: 15px;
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
                    <?PHP echo $content_panel ?>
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
