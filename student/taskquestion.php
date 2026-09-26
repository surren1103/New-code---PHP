<?PHP 
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include_once('widget.php');  
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_dt=date("Y-m-d H:i:s");
$current_dt=date('Y-m-d'); 
$str1=ADMIN_PATH.'/student/task';
$str2=$_SERVER["HTTP_REFERER"];
$str2_tmp=explode('?',$str2);
$str2=$str2_tmp[0];
$str2=str_replace('https://','http://',$str2);
$str1=str_replace('https://','http://',$str1);
$str1=str_replace('http://www.','',$str1);
$str1=str_replace('http://','',$str1);
$str2=str_replace('http://www.','',$str2);
$str2=str_replace('http://','',$str2);
$responser_string[0]=0;
$is_empty=1; 
if($str1==$str2)
{
$flag=$_GET['flag']; 
$row_count=0;
$edit_row_id=$_REQUEST['id'];
$is_empty=0;
$user_answer=$_REQUEST['answer'];
$flag=$_REQUEST['flag'];
$checksum=$_REQUEST['checksum'];
$exam_id=$_REQUEST['e_exam'];
$answer_id=$_REQUEST['e_student']; 
$e_regno=$_REQUEST['e_regno'];
$checksum_ref=md5('exam_____'.$e_regno.'_____'.$exam_id.'_____'.$answer_id);
 
 
if($checksum_ref==$checksum)
{
if($_SERVER['REQUEST_METHOD']=="POST" && ($_POST['Save']=='Save' || $_POST['Save']=='SaveComplete'))
{
    $qid=$_POST['qid'];
    $qorder=$_POST['qorder'];
    $problem_answer=$_POST['problem_answer'];

 
    $a_marking=$_POST['a_marking'];
    $a_textbox=$_POST['a_textbox'];
    $a_data=$_POST['a_data'];
    $ab_src=$_POST['b_src'];
   

    /*$f_marking=array();
    for($i=0;$i<sizeof($a_marking);$i++)
    {
    if($a_data[$i]) 
    {
    $filteredData=substr($a_data[$i], strpos($a_data[$i], ",")+1); 
    $unencodedData=base64_decode($filteredData);
    $fname=$a_username.'_'.$answer_id.'_'.$qid.'_'.$i.'_'.date('ymdHis').'.png';
	$file_name='admin/written_sheet/'.$exam_id.'/online/'.$fname;
    $fp = fopen( $file_name, 'wb' );
    fwrite( $fp, $unencodedData);
    fclose( $fp );
    $bgimg='';
    if($ab_src[$i])
    $bgimg='_____'.$ab_src[$i];
    
     $f_marking[0][]=$fname.$bgimg; 
     $f_marking[1][]=addslashes($a_marking[$i]);
     $f_marking[2][]=$a_textbox[$i];
       
    }
    } */
      

    if(is_numeric($qid) && $qid>0 && is_numeric($qorder) && $qorder>0)
    {
      $fresult=getExamDetails($e_regno, $exam_id, $answer_id, $qorder, $a_user_dt, $qid, $problem_answer, $f_marking, 'save');
      if($_POST['Save']=='SaveComplete')
      {
        $fresult=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE activity_answer_tb SET a_status = "completed", updated_by = "'.$a_username.'", updated_ip = "'.$a_user_ip.'", updated_dt = "'.$a_user_dt.'"
        where id = "'.$answer_id.'"  AND exam_id = "'.$exam_id.'"  AND register_no = "'.$e_regno.'"  AND del=1 AND a_status=""');   
        if($fresult)
        $responser_string[0]=1;
       header("location:index");
      }
      else{
      if($fresult[0]==1)
        $fresult=getExamDetails($e_regno, $exam_id, $answer_id, ($qorder+1), $a_user_dt, '', '', '', 'view');
      else
        $fresult=getExamDetails($e_regno, $exam_id, $answer_id, $qorder, $a_user_dt, '', '', '', 'view');

      $responser_string[0]=$fresult[0];
      $responser_string[1]=$fresult[1];
      $responser_string[2]=$fresult[2];
      $responser_string[3]=$fresult[3];
      $responser_string[4]=$fresult[4];
      $responser_string[5]=$fresult[5];
      }
    }
}
else {
  if($flag==1 && is_numeric($edit_row_id) && $edit_row_id>0)
  {
    $fresult=getExamDetails( $e_regno, $exam_id, $answer_id, $edit_row_id, $a_user_dt, '', '', '', 'view');
    $responser_string[0]=$fresult[0];
    $responser_string[1]=$fresult[1];
    $responser_string[2]=$fresult[2];
    $responser_string[3]=$fresult[3];
    $responser_string[4]=$fresult[4];
    $responser_string[5]=$fresult[5];
  }
  else if($flag==2)
    {
       $fresult=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE activity_answer_tb SET a_status = "completed", updated_by = "'.$a_username.'", updated_ip = "'.$a_user_ip.'", updated_dt = "'.$a_user_dt.'"
       where id = "'.$answer_id.'"  AND exam_id = "'.$exam_id.'"  AND register_no = "'.$e_regno.'"  AND del=1 AND a_status=""'); 
      if($fresult)
      $responser_string[0]=1;
    }
}
echo json_encode($responser_string);
}

}
if($is_empty==1)
echo "";


function callCloseExam($ans_id, $exam_id, $a_username, $a_user_dt, $option)
{
  $a_user_ip=$_SERVER['REMOTE_ADDR'];
  mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE activity_answer_tb SET a_status = "'.$option.'", updated_by = "'.$a_username.'", updated_ip = "'.$a_user_ip.'", updated_dt = "'.$a_user_dt.'"
  where id = "'.$ans_id.'"  AND exam_id = "'.$exam_id.'"  AND register_no = "'.$a_username.'"  AND del=1 AND a_status=""');
}

function getExamDetails($reg_no, $exam_id, $answer_id, $current_question, $a_user_dt, $qid, $problem_answer, $a_marking, $s_option)
{
  $a_user_ip=$_SERVER['REMOTE_ADDR'];
  $answer_input_string='';
  $answer_output_status=0;
  $question_no_details='';

  $query_marks='SELECT * FROM  activity_task_tb WHERE del=1 
  AND id="'.$exam_id.'" 
  AND is_active=1
  AND from_date<="'.$a_user_dt.'"
  AND (to_date>="'.$a_user_dt.'" OR to_date="0000-00-00 00:00:00" )';

  /*$query_marks="SELECT A.allocate_id, A.exam_id, A.class_name, A.exam_date, A.template_id, B.question_count, B.wans_type, B.set_count, B.total_marks, B.duration, A.paint_ltext, A.paint_itext, B.a_template, A.i_mark, A.in_mark  FROM s_exam_setup_tb AS A INNER JOIN board_template_tb AS B ON A.template_id=B.id WHERE A.id='$exam_id' AND A.del=1 AND B.del=1 AND A.exam_date<='$a_user_dt' AND A.exam_to_date>='$a_user_dt'";*/
  $result_marks=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_marks);
  if(mysqli_num_rows($result_marks)>0)
  {
  $rows_marks = mysqli_fetch_array($result_marks); 
  $ref_total_question=$rows_marks['total_question']; 
  $rc_from=$rows_marks['from_date'];
  $rc_to=$rows_marks['to_date']; 
  $test_duration=strtotime(($rc_to!='0000-00-00 00:00:00'?$rc_to:date('Y-m-d H:i:s',strtotime("+1 day")))); 

 

  $pervious_button_str='<button type="button" onclick="getQuestion('.($current_question-1).')" class="btn btn-lg btn-primary btn-eactive prev_btn"> <i class="icon-arrow-left"></i> </button>';
  $next_button_str='<button type="button" onclick="getQuestion('.($current_question+1).')" class="btn btn-lg btn-primary btn-eactive next_btn"> <i class="icon-arrow-right"></i> </button>';
  $completed_btn='';
  $final_next_btn_str=$final_prev_btn_str='';
  if($s_option!='save')
  {
  if($current_question<1)
  {
    $current_question=1;
    $pervious_button_str='';
    $next_button_str='<button type="button" onclick="getQuestion('.($current_question+1).')" class="btn  btn-lg btn-primary btn-eactive next_btn"> <i class="icon-arrow-right"></i><br><span>Next</span> </button>';
  }
  else if($current_question>$ref_total_question)
  {
    $current_question=$ref_total_question;
    $next_button_str='';
    $completed_btn='<button type="button" onclick="openModal()" class="btn btn_epaint btn-lg btn-danger btn-cactive"  id="btn_completed"  > Save & Completed </button>';
  }
  else if($current_question==$ref_total_question)
  {
    $next_button_str='';
    $completed_btn='<button type="button" onclick="openModal()" class="btn btn_epaint btn-lg btn-danger btn-cactive"  id="btn_completed"   > Save & Completed </button>';
  }
  if($current_question==1)
    $pervious_button_str='';
    
  $np_btn_str= $pervious_button_str .' '. $next_button_str ;
  
    $final_next_btn_str=$next_button_str;
    $final_prev_btn_str=$pervious_button_str;
  }


  $row_check=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM activity_answer_tb WHERE exam_id="'.$exam_id.'" AND register_no="'.$reg_no.'"   AND del=1'));
  $f_ans_id=$row_check['id'];
  $f_ans_sheet=$row_check['a_status'];
  $f_created_dt=$row_check['created_dt']; 
  $cduration=strtotime($a_user_dt);
  $remaining_duration=$test_duration-$cduration;
  if($answer_id==$f_ans_id)
  {
        if($f_ans_sheet!='')
        {
            ///////////////Time Out//////////////
            if($f_ans_sheet=='time out')
            $answer_output_status='timeout';
            else if($f_ans_sheet=='completed')
            $answer_output_status='completed';
        }
        else if($cduration>$test_duration)
        {
            $remaining_duration=0;
            ///////////////Time Out//////////////
            $answer_output_status='timeout';
            if($f_ans_sheet=='')
            {
            $end_time=strtotime($f_created_dt)+$test_duration; 
            callCloseExam($f_ans_id,$exam_id,$reg_no,$a_user_dt,'time out');  
            }
        }
        else{
         
        $result_q1=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  activity_question_tb WHERE del=1 AND exam_id='$exam_id' ORDER BY q_order ASC LIMIT ".($current_question-1)." ,1");  
        $row_q1=mysqli_fetch_array($result_q1); 
        $set_qid=$row_q1['id'];
        $question=$row_q1['question'];
        $answer=$row_q1['answer'];  
        $question_type=$row_q1['question_type'];  
        $aoption_1=$row_q1['option_1'];
        $aoption_2=$row_q1['option_2'];
        $aoption_3=$row_q1['option_3'];
        $aoption_4=$row_q1['option_4'];
        $set_cmarks=$row_q1['c_mark'];
        $set_wmarks=$row_q1['w_mark'];
        $q_type=1;

       
        $row_ans=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, answer,text_ans FROM activity_marks_tb WHERE a_no="'.$f_ans_id.'" AND question_id="'.$set_qid.'" AND del=1'));
        $oa_id=$row_ans['id'];
        $oa_ans=$row_ans['answer']; 
        $oa_text_ans=$row_ans['text_ans'];
        $oa_ans=stripslashes($oa_ans);
        $oa_text_ans=stripslashes($oa_text_ans);
      
        if($s_option=='save'){
           $oa_ans=$problem_answer;
           $oa_correction=implode('^^^^^',$a_marking[0]);
           $oa_paint_ans=implode('^^^^^',$a_marking[1]);
           $oa_text_ans=implode('^^^^^',$a_marking[2]);  
        } 
        
        $question=stripslashes($question);
        $question=strip_tags($question, '<p><img><audio><iframe><video><source><br><sup><sub><strong><i><em><li><ul><ol><span><div><table><tr><td><th>'); 
        $answer_input_string='
        <input type="hidden" name="qid" id="qid" value="'.$set_qid.'" />
        <input type="hidden" name="qorder" id="qorder" value="'.$current_question.'" />
        ';
        
        $toolbox_undo_redo='';
        $question_details='<div class="form-group q_title">
        <div class="col-xs-1" style="text-align:right!important; font-size:18px; font-weight:bold;width: 40px !important; padding: 0px; line-height: 35px;"> '.$current_question.'. </div >
        <div class="col-xs-8"> 
        '.$question.'</div>
        <div class="col-xs-3 text-right no-padding" style="display:none;">
        <button type="button" onclick="submitAnswer(1)" class="btn btn-lg btn-danger btn_epaint btn-cactive">'.($completed_btn?'Save':'Save & Next <i class="icon-arrow-right"></i>').' </button> 
          '.$completed_btn.'
          </div>
          </div>
        ';
        
        //////////////////For Academic Exam Start//////////////////////////
         
        $correct_answer=0; 
        if($q_type==1)
        {
        if($question_type=='objective'){ 
        $wanswer_order_array=array('a' => $aoption_1, 'b' => $aoption_2, 'c' => $aoption_3, 'd' => $aoption_4);
        $answer_options=array();
        $question_details.='<div class="form-group "><div class="col-xs-8"></div></div>';
        $objcount="A";
        foreach($wanswer_order_array as $wi => $options)
        {
        $options=stripslashes($options);
        $options=strip_tags($options, '<img><audio><iframe><video><source><br><sup><sub><strong><i><em><li><ul><ol><span><div><table><tr><td><th>'); 

        $optionstag='';
        if((strstr($options,'<audio')==true) || (strstr($options,'<iframe')==true) || (strstr($options,'<video')==true)){
            $optionstag=$options;
            $options='';
        }
 

        $c1='';
        $cactive='';
        if($oa_ans==$wi)
        {
          if($wi==strtolower($answer))
            $correct_answer=1;
          else if($oa_ans)
            $correct_answer=-1;
            $c1=' checked ';
            $cactive=' active';
        }
        
        

        $question_details.='
        <div class="form-group ">  
         <div class="col-xs-1" style="text-align:right!important; font-size:18px; font-weight:bold;width: 40px !important; padding: 0px; line-height: 35px;"></div>
        <div class="col-xs-10 ansOpt'.$cactive.'" id="aAns_'.$wi.'">
        <label class="col-xs-1 no-padding swidth" >'.($objcount++).'.<input type="radio" onclick="anSelected(\''.$wi.'\')" class="btn-radio pull-right" name="problem_answer" id="opt_'.$wi.'" value="'.$wi.'" '.$c1.'/><span></span></label>
        <label  for="opt_'.$wi.'" class="col-xs-11 no-padding">'.$options.'</label>'.$optionstag.'
        </div>
        </div> ';
        }
        }
        else {
            $correct_answer=2;
            
            if($ans_tlimit>0){ $mxlen='maxlength="'.$ans_tlimit.'"'; $ans_width=' style="width: '.(($ans_tlimit*10)+30).'px" '; }
            $valStr='';
            if($ans_dtype=='alphanumeric')$valStr=' onkeyup="docheckalphanum(this)" ';
            else if($ans_dtype=='alpha')$valStr=' onkeyup="docheckalpha(this)" ';
            else if($ans_dtype=='number')$valStr=' onkeyup="dochecknumeric(this)" ';
            else if($ans_dtype=='float')$valStr=' onkeyup="docheckfloat(this)" ';
             
            if($ans_itype=='textbox'){
            if($s_option=='save')
            {
               $answer_check=strip_tags($answer);
               $canswer_check=$oa_ans;
               if($ans_tcase=='casesensitive')
               $answer_check=$answer_check;
               else if($ans_tcase=='upper')
               $answer_check=strtoupper(strtolower($answer_check));
               else if($ans_tcase=='lower')
               $answer_check=strtolower($answer_check);
               else {
               $answer_check=strtolower($answer_check);
               $canswer_check=strtolower($canswer_check);
               }
               
               if($canswer_check==$answer_check && $canswer_check!='' && $answer_check!=''){
                   $correct_answer=1;
               }
               else if($canswer_check)
               $correct_answer=-1;
            }
            $f_input_box='<input type="text" name="problem_answer" class="form-control problem_answer iBox" autofocus  value="'.$oa_ans.'" '.$mxlen.$valStr.$ans_width.' autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" />';
          }
          else 
           $f_input_box='<textarea name="problem_answer" class="form-control problem_answer" id="pa_textarea"  rows="3" autofocus '.$mxlen.$valStr.' autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" >'.$oa_ans.'</textarea>';
          
          $question_details.='
          <div class="form-group "> 
          <div class="col-xs-1" style="text-align:right!important; font-size:18px; font-weight:bold;width: 40px !important; padding: 0px; line-height: 35px;"></div>
          <div class="col-xs-11"><br>
          '.$f_input_box.'
          </div>
          </div> ';
          //if(trim(strip_tags($answer))==trim(strip_tags($oa_ans)) && strlen(trim(strip_tags($answer)))>0)
            
        }
        }
        else
        {
          $question_details.='<input type="hidden" name="problem_answer" value="'.$oa_ans.'">';
        } 
        if($s_option=='save' && $qid==$set_qid)
        { 
            $fmark='';
            if($correct_answer==1)
            $fmark=$set_cmarks;
            else if($correct_answer==-1){ 
                $fmark=-1 * ($set_wmarks+0);
            } 
            $oa_ans=addslashes($oa_ans); 
            $oa_text_ans=addslashes($oa_text_ans);
            $answer_output_status=0;
            $ans_ref='';
              
            if($oa_id)
            {
              $query = 'UPDATE activity_marks_tb SET
              a_no = "'.$f_ans_id.'",
              question_id = "'.$set_qid.'",
              answer = "'.$oa_ans.'",
              cmarks = "'.$set_cmarks.'",
              marks = "'.$fmark.'", 
              text_ans = "'.$oa_text_ans.'",   
              updated_by = "'.$reg_no.'",
              updated_ip = "'.$a_user_ip.'",
              updated_dt = "'.$a_user_dt.'"
              where
              id = "'.$oa_id.'"';
              $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query);
            }
            else {
              $query ="INSERT INTO activity_marks_tb (a_no, question_id, answer, cmarks, marks, text_ans, created_dt, created_ip, created_by)
              value ('$f_ans_id', '$set_qid', '$oa_ans', '$set_cmarks', '$fmark', '$oa_text_ans', '$a_user_dt', '$a_user_ip', '$reg_no')"; 
              $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query);
            }
            if($result)
            {
              $answer_output_status=1; 
              $attend_flag='answer';
              if($oa_ans=='') $attend_flag='not_answer';  
              mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO student_log_tb( log_page, log_operation, log_status, log_description, log_timestamp, log_ipaddress,  log_username ) VALUES ( 'taskquestion.php','$attend_flag','$f_ans_id','$current_question','$a_user_dt','$a_user_ip','$reg_no')");
            }

        }
        else if($s_option!='save' && $answer_input_string)
        {
          $answer_output_status=1;
          
          
          if($question_details){
              
              $answer_input_string='<span id="question_inner_window">
          <div class="form"> 
          
          <div class="form-group ePaint"><div class="col-xs-2 tbox-container"><div class="toolBox"></div></div><div class="col-xs-9 ans_panel">'.$final_next_btn_str.$final_prev_btn_str.$question_details.$answer_input_string.'</div></div>
          
          
          
          
          <div class="form-group"  >
             <div class="col-xs-1"></div> <div class="col-sm-6">
              '.$np_btn_str1.' 
              <button type="button" onclick="submitAnswer(1)" class="btn btn-lg btn-danger btn_epaint btn-cactive">'.($completed_btn?'Save':'Save & Next <i class="icon-arrow-right"></i>').' </button> 
          '.$completed_btn.'
            </div>
           </div> </div>';
           
              
          }
          else{
          
          $answer_input_string='<span id="question_inner_window">
          <div class="form"> 
          '.$final_next_btn_str.$final_prev_btn_str.$question_details.$answer_input_string.'
          
          
          <div class="form-group" style="display:none;" >
             <div class="col-xs-1"></div> <div class="col-sm-6">
              '.$np_btn_str.' 
              <button type="button" onclick="submitAnswer(1)" class="btn btn-lg btn-danger btn-cactive"> Save & Next <i class="icon-arrow-right"></i>  </button> </div>
           </div> </div>';
          }
           
          /* $save_button_str='  '.$np_btn_str.'  
          <button type="button" onclick="submitAnswer(1)" class="btn btn-lg btn-danger btn_epaint btn-cactive">'.($completed_btn?'Save':'Save & Next <i class="icon-arrow-right"></i>').' </button> 
          '.$completed_btn;*/
          $save_button_str='';
          
      mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO student_log_tb(  log_page, log_operation, log_status, log_description, log_timestamp, log_ipaddress,  log_username ) VALUES ( 'taskquestion.php','view','$f_ans_id','$current_question','$a_user_dt','$a_user_ip','$reg_no')");

        
        
        $question_no_details=getQuestionNo($f_ans_id,$ref_total_question,$current_question);

        }

        }
  }
  }
  $res=array($answer_output_status,$answer_input_string,$save_button_str,$question_no_details[0],$question_no_details[1],$remaining_duration);
  return $res;
}
function getQuestionNo($f_ans_id,$ref_total_question,$current_question)
{
  $log_view_list=array();
  $sql_ans=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT  log_operation, log_description FROM student_log_tb WHERE  log_page="taskquestion.php" AND log_status="'.$f_ans_id.'" ORDER BY log_timestamp DESC,  FIELD(log_operation, "not_answer","answer","view"),  log_description ASC'); 
  while(($row_ans=mysqli_fetch_array($sql_ans))!=false)
  { 
      if($log_view_list[$row_ans[1]]=='' || $log_view_list[$row_ans[1]]=='view')
    $log_view_list[$row_ans[1]]=$row_ans[0];
  } 

  $question_no_list='';//'<h4 >Questions</h4>';
  $stat_count=array();
  $marks_order_array=array();
  $prev_marks='';
  for($i=1;$i<=$ref_total_question;$i++)
  {
    $class_name='';
    if($log_view_list[$i]=='answer'){
      $stat_count['a']++;
      $stat_count['v']++;
      $class_name='answered';
    }
    else if($log_view_list[$i]=='not_answer'){
      $stat_count['na']++;
      $stat_count['v']++;
      $class_name='notanswered';
    }
    else if($log_view_list[$i]=='view'){
      $stat_count['v']++;
      $class_name='viewed';
    } 
    else
      $stat_count['nv']++;
    $liactive='';
    if($current_question==$i){
        $liactive='class="active"';
        $class_name='current';
    }
    if($prev_marks!=$marks_order_array[($i-1)]){
     // $question_no_list.='<button type="button"   class="btn btn_qno btn-white btn-mlabel">'.$marks_order_array[($i-1)].' M: </button>';  
      $prev_marks=$marks_order_array[($i-1)];
    }
    $question_no_list.='<li role="presentation" '.$liactive.'><button type="button" onclick="getQuestion('.$i.')" name="qlabel[]"  class="btn btn_qno btn-white '.$class_name.'">'.$i.'</button></li>';
  }

 
  //<div class="question_no_label" >Q<small><br>No(s)</small></div>
   
  $question_no_list=' 
  <div class="question_no_list" ><ul class="nav nav-tabs" role="tablist">'.$question_no_list.'</ul></div>
   ';
   
   
   $question_note_list=' <div class="question_no_note"> 
  <table border="0" cellpadding="0" cellspacing="0" width="100%" class="table table-bordered" >
  <tr style="background:#373B30; color:#FFF;"> 
  <td align="left" width="80%">Total Question</td>
  <td align="right" width="20%">'.($ref_total_question+0).'</td>
  </tr>  
  <tr style="background:#C16E19; color:#FFF;"> 
  <td align="left" nowrap>Current Q.Number</td>
  <td align="right">'.$current_question.'</td>
  </tr>
  <tr style="background:#97BA4D; color:#FFF;"> 
  <td align="left" nowrap>Viewed</td>
  <td align="right">'.($stat_count['v']+0).'</td>
  </tr>
  <tr style="background:#133C13; color:#FFF;"> 
  <td align="left">Answered</td>
  <td align="right" >'.($stat_count['a']+0).'</td>
  </tr>
  <tr style="background:#1E891F; color:#FFF;"> 
  <td align="left" >Not Answered</td>
  <td align="right" >'.($stat_count['na']+0).'</td>
  </tr>
  <tr style="background:#FFF; color:#000;"> 
  <td align="left" nowrap>Not Viewed</td>
  <td align="right">'.($stat_count['nv']+0).'</td>
  </tr>
   </table>
   </div> ';


  return array($question_no_list,$question_note_list);
}

 
 
 
?>