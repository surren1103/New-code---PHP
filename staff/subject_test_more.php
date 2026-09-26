<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$final_result[0]=0;
$final_result[1]="<p class='text-danger'>Please try again....</p>";
if($_SERVER['REQUEST_METHOD']=='POST')
{
    if($_POST['flag']=='1')
    {  
        $question_id=$_POST['question_id'];
        $question_key=$_POST['question_key']; 
        $etxt=explode('___',$_POST['edit_row_id']);
        $edit_row_id=$etxt[0];  
        if($edit_row_id && md5('task_'.$question_id)==$question_key && $etxt[1]==md5('RIT_edit_exam_'.$edit_row_id) && $edit_row_id){ 
            $q_order=$_POST['q_order'];
            $q_question=$_POST['q_question'];
            $q_option=$_POST['q_option'];
            $q_option1=$_POST['q_option1'];
            $q_option2=$_POST['q_option2']; 
            $q_option3=$_POST['q_option3']; 
            $q_option4=$_POST['q_option4'];  
            $edit_row_id=addslashes($edit_row_id);
            $question_id=addslashes($question_id);
            $q_order=addslashes($q_order);
            $q_question=addslashes($q_question);
            $q_option=addslashes($q_option);
            $q_option1=addslashes($q_option1);
            $q_option2=addslashes($q_option2);
            $q_option3=addslashes($q_option3);
            $q_option4=addslashes($q_option4); 
            
            $sql_dt=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT exam_date FROM activity_task_tb WHERE id="'.$edit_row_id.'"')); 
            $exam_date=$sql_dt[0];
            
            $sql_dt=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT from_time FROM activity_time_tb WHERE id=1')); 
            $f_date=strtotime($exam_date.' '.$sql_dt['from_time']); 
            $c_date=strtotime(date('Y-m-d H:i:s'));    
            $edit_flag=1;
            if($c_date<$f_date){ 
    
            if($question_id=='add_new'){ 
               $sql_query="INSERT INTO activity_question_tb( exam_id, q_order, question, answer, option_1, option_2, option_3, option_4, question_type, option_shuffle, c_mark, w_mark,  created_dt, created_ip, created_by) VALUES ('$edit_row_id', '$q_order', '$q_question', '$q_option', '$q_option1', '$q_option2',  '$q_option3', '$q_option4', 'objective', '0', '1', '0', '$a_user_dt', '$a_user_ip', '$a_username') ";
               $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query); 
            }
            else if($question_id){ 
                $sql_query='UPDATE activity_question_tb SET
                q_order= "'.$q_order.'",
                question= "'.$q_question.'",
                answer= "'.$q_option.'",
                option_1= "'.$q_option1.'",
                option_2= "'.$q_option2.'",
                option_3= "'.$q_option3.'",
                option_4= "'.$q_option4.'", 
                updated_dt= "'.$a_user_dt.'",
                updated_ip= "'.$a_user_ip.'",
                updated_by= "'.$a_username.'"
                where id ="'.$question_id.'" AND  exam_id ="'.$edit_row_id.'"';
                $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
            } 
            if($result)
            { 
            $final_result[0]=1;
            $final_result[1]=getQuestionList($edit_row_id); 
            $log_object=array($url_ref,'Update','Successful',$edit_row_id.'--'.$question_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
            insert_log($log_object); 
            }
            }
            else{
                $final_result[0]=0;
                $final_result[1]="<p class='text-danger'>Time Exceed....</p>";  
            }
        }
    } 
    else if($_POST['flag']=='2')
    {  
        $question_id=$_POST['qid'];
        $question_key=$_POST['key'];  
        if(md5('task_'.$question_id)==$question_key){ 
            $sql_question=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  activity_question_tb WHERE del=1 AND id='$question_id'");
            $row_question=mysqli_fetch_array($sql_question); 
            $q_id=$row_question['id'];
            $q_order=$row_question['q_order'];
            $question=$row_question['question'];
            $option_1=$row_question['option_1'];
            $option_2=$row_question['option_2'];
            $option_3=$row_question['option_3'];
            $option_4=$row_question['option_4'];
            $answer=$row_question['answer'];
            if($q_id){
                $final_result[0]=1;
                $final_result[1]=stripslashes($q_order);
                $final_result[2]=stripslashes($question);
                $final_result[3]=stripslashes($option_1);
                $final_result[4]=stripslashes($option_2);
                $final_result[5]=stripslashes($option_3);
                $final_result[6]=stripslashes($option_4);
                $final_result[7]=stripslashes($answer); 
            } 
        } 
    }
    else if($_POST['flag']=='3')
    {  
        $question_id=$_POST['qid'];
        $question_key=$_POST['key']; 
        $etmp=explode('___',$_POST['eid']); 
        $exam_id=addslashes($etmp[0]);
        if(md5('task_'.$question_id)==$question_key  && $etmp[1]==md5('RIT_edit_exam_'.$etmp[0]) && $exam_id &&  $question_key){ 
         $sql_query='UPDATE activity_question_tb SET 
                del= "0", 
                updated_dt= "'.$a_user_dt.'",
                updated_ip= "'.$a_user_ip.'",
                updated_by= "'.$a_username.'"
                where id ="'.$question_id.'" AND  exam_id ="'.$exam_id.'"';
                $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query); 
            if($result)
            { 
            $final_result[0]=1;
            $final_result[1]=getQuestionList($exam_id); 
            $log_object=array($url_ref,'Delete','Successful',$exam_id.'--'.$question_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
            insert_log($log_object); 
            }  
        } 
    }
}
echo json_encode($final_result);

function getQuestionList($exam_id){
    
    $sql_dt=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT exam_date FROM activity_task_tb WHERE id="'.$exam_id.'"')); 
    $exam_date=$sql_dt[0];
    
    $sql_dt=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT from_time FROM activity_time_tb WHERE id=1')); 
    $f_date=strtotime($exam_date.' '.$sql_dt['from_time']); 
    $c_date=strtotime(date('Y-m-d H:i:s'));    
    $edit_flag=1;
    if($c_date>=$f_date)$edit_flag=0;
                
    $question_list_str='<div class="form-group">';
    if($edit_flag==1) 
    $question_list_str.='<div class="col-sm-2"><section class="card">
    <div class="card-body" style="height:200px; padding-top:60px; text-align:center; border:solid 1px #ccc;">
    <button class="btn btn-lg btn-info" type="button" onclick="callQuestion(\'add_new\',\''.md5('task_add_new').'\')"> Add Question </button>
    </div> </section></div> ';
    $sql_question=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  activity_question_tb WHERE del=1 AND exam_id='$exam_id' ORDER BY q_order ASC");
    $counter=1;
    $tquestion=mysqli_num_rows($sql_question);
    mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE activity_task_tb SET total_question= "'.$tquestion.'"  where  id ="'.$exam_id.'"'); 
    while(($row_question=mysqli_fetch_array($sql_question))!=false)
    {
        $q_id=$row_question['id'];
        $q_question=$row_question['question'];
        $q_answer=$row_question['answer'];
        $q_order=$row_question['q_order'];
        $q_question=stripslashes($q_question); 
        $q_answer=stripslashes($q_answer);  
        $question_list_str.='<div class="col-sm-2"><section class="card">
        <div class="card-body"
        style="height:200px; border:solid 1px #ccc; position:relative; overflow:hidden;">  
        <table cellpadding="3"><tr>
        <td valign="top"><p>'.$q_order.')</p></td>
        <td valign="top">'.$q_question.'</td>
        </tr><tr> 
        <td colspan="2">Answer: '.$q_answer.'</td>
        </tr>
        </table> 
        <button class="btn btn-sm btn-info btn-block" style="position: absolute;bottom: 0px;left: 0px;" type="button" onclick="callQuestion(\''.$q_id.'\',\''.md5('task_'.$q_id).'\')">'.($edit_flag==1?'Update Question':'View Question').'</button>
        
        '.($edit_flag==1?'<button style="position: absolute;top: 0px;right: 0px;" type="button" onclick="callQDelete(\''.$q_id.'\',\''.md5('task_'.$q_id).'\')" class="btn btn-xs btn-danger"> <i class="icon-trash "></i> </button>':'').'
        
        </div> </section></div>';
        $counter++;
        if($counter%6==0)$counter.='</div><div class="form-group">';
    }  
    $question_list_str.='</div>';
    
    return $question_list_str;
}
?>  