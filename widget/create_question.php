<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
$file = file_get_contents('assets/json/uploadconfig.json', true);
$output_config=(array) json_decode($file, true);
$attachment_config=array();
$attachment_config=$output_config['attachment'];
$attachment_config_label = join($attachment_config,", ");
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$edit_row_id='';  
if($_SERVER['REQUEST_METHOD']=='POST')
{
if($_POST['delete']=='Confirm')
{ 
$confirm=$_POST['confirm']; 
$edit_row_id=$_POST['edit_row_id']; 
$sql_query='UPDATE written_exam_question SET 
	del= "0",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$confirm.'"';	 
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
if($result)
{
$report='<br><div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are deleted...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Delete','Successful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Delete','Unsuccessful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

}
else if($_POST['delete_choice']=='Confirm')
{ 
$confirm=$_POST['confirm_c']; 
$edit_row_id=$_POST['edit_row_id'];
$edit_problem_id=$_POST['edit_problem_id']; 
$update_mq_id=$_POST['edit_question_id'];

$sql_query='UPDATE written_mq_choice SET 
	del= "0",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$confirm.'"';	 
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
if($result)
{
$report='<br><div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are deleted...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Delete Choice','Successful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Delete','Unsuccessful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

} 
else if($_POST['Submit']=='SaveMQ')
{ 
$edit_row_id=$_POST['edit_row_id'];
$edit_problem_id=$_POST['edit_problem_id']; 
$update_mq_id=$_POST['edit_question_id'];

$form_reset=$_POST['form_reset'];
if($_SESSION['check_form_submit']!=$form_reset)
{
$_SESSION['check_form_submit']=$form_reset;

$problem_statement=$_POST['problem_statement'];  
$mark_correct=$_POST['mark_correct']; 
$mark_wrong=$_POST['mark_wrong']; 
$problem_tags=$_POST['problem_tags'];  

$problem_tags=addslashes($problem_tags);
$problem_statement=addslashes($problem_statement);  
$mark_correct=addslashes($mark_correct);  
$mark_wrong=addslashes($mark_wrong);   
if($edit_problem_id=='')
{
$cid=date('dmyHis').rand(101,999);
$sql_query="INSERT INTO written_mq( problem_statement, marks_correct, marks_wrong, problem_tags,  created_dt, created_ip, created_by, updated_by) VALUES ('$problem_statement',  '$mark_correct', '$mark_wrong', '$problem_tags',   '$a_user_dt', '$a_user_ip', '$a_username',   '$cid') ";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query); 
$sql_select_id="select id from written_mq where updated_by='$cid' AND created_dt='$a_user_dt' AND created_by='$a_username' AND del=1 ORDER BY id DESC";
$result_select_id=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select_id);
$row_select_id=mysqli_fetch_array($result_select_id);
$edit_problem_id=$row_select_id['id']; 
}
else
{
$sql_query="Update written_mq SET
problem_statement='$problem_statement', 
marks_correct='$mark_correct',  
marks_wrong='$mark_wrong',  
problem_tags='$problem_tags',   
updated_dt='$a_user_dt', 
updated_ip='$a_user_ip', 
updated_by='$a_username'
WHERE id='$edit_problem_id' ";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}
if($edit_problem_id)
{ 
$correct_choice=$_POST['correct_choice']; 
$problem_choice=$_POST['problem_choice']; 
$choice_id=$_POST['choice_id'];  

for($c=0;$c<sizeof($problem_choice);$c++)
{
$correct_choice[$c]=addslashes($correct_choice[$c]);
$problem_choice[$c]=addslashes($problem_choice[$c]); 
if($choice_id[$c]=='')
{
$sql_query="INSERT INTO written_mq_choice( problem_id, correct_answer, 	problem_answer, created_dt, created_ip, created_by) VALUES ('$edit_problem_id', '$correct_choice[$c]', '$problem_choice[$c]', '$a_user_dt', '$a_user_ip', '$a_username') ";
}
else
{
$sql_query="Update written_mq_choice SET 
correct_answer='$correct_choice[$c]',  
problem_answer='$problem_choice[$c]',     
updated_dt='$a_user_dt', 
updated_ip='$a_user_ip', 
updated_by='$a_username'
WHERE id='$choice_id[$c]' ";
}
mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}
}

if($update_mq_id=='')
{
$sql_query="INSERT INTO written_exam_question( job_id, question_type, question_id, marks_correct, marks_wrong,  created_dt, created_ip, created_by) VALUES ('$edit_row_id',  'MQ', '$edit_problem_id', '$mark_correct', '$mark_wrong', '$a_user_dt', '$a_user_ip', '$a_username') ";
mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}
else
{
$sql_query="Update written_exam_question SET 
marks_correct='$mark_correct',  
marks_wrong='$mark_wrong',     
updated_dt='$a_user_dt', 
updated_ip='$a_user_ip', 
updated_by='$a_username'
WHERE id='$update_mq_id' ";
mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}
 
if($result)
{
$report='<br><div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Successful',$edit_problem_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Unsuccessful',$edit_problem_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
} 

}
} 
else if(sizeof($_POST['update_mq'])>0)
{
$update_mq=$_POST['update_mq'];
$edit_row_id=$_POST['edit_row_id']; 
foreach($update_mq as $update_mq_id)
break;
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$update_mq_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}  
else if($_POST['Submit']=='SaveSQ')
{ 
$edit_row_id=$_POST['edit_row_id'];
$edit_problem_id=$_POST['edit_problem_id']; 
$update_sq_id=$_POST['edit_question_id'];
$form_reset=$_POST['form_reset'];
if($_SESSION['check_form_submit']!=$form_reset)
{
$_SESSION['check_form_submit']=$form_reset;
$problem_statement=$_POST['problem_statement'];  
$mark_correct=$_POST['mark_correct']; 
$mark_wrong=$_POST['mark_wrong']; 
$problem_tags=$_POST['problem_tags']; 
$evaluated_by_temp=$_POST['evaluated_by']; 
$evaluated_by=implode(',',$evaluated_by_temp);

$evaluated_by=addslashes($evaluated_by);
$problem_tags=addslashes($problem_tags);
$problem_statement=addslashes($problem_statement);  
$mark_correct=addslashes($mark_correct);  
$mark_wrong=addslashes($mark_wrong);   
if($edit_problem_id=='')
{
$cid=date('dmyHis').rand(101,999);
$sql_query="INSERT INTO written_sq( problem_statement, marks_correct, marks_wrong, problem_tags, evaluated_by, created_dt, created_ip, created_by, updated_by) VALUES ('$problem_statement',  '$mark_correct', '$mark_wrong', '$problem_tags', '$evaluated_by',   '$a_user_dt', '$a_user_ip', '$a_username',   '$cid') ";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query); 
$sql_select_id="select id from written_sq where updated_by='$cid' AND created_dt='$a_user_dt' AND created_by='$a_username' AND del=1 ORDER BY id DESC";
$result_select_id=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select_id);
$row_select_id=mysqli_fetch_array($result_select_id);
$edit_problem_id=$row_select_id['id']; 
}
else
{
$sql_query="Update written_sq SET
problem_statement='$problem_statement', 
marks_correct='$mark_correct',  
marks_wrong='$mark_wrong',  
problem_tags='$problem_tags',  
evaluated_by='$evaluated_by',  
updated_dt='$a_user_dt', 
updated_ip='$a_user_ip', 
updated_by='$a_username'
WHERE id='$edit_problem_id' ";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}
if($update_sq_id=='')
{
$sql_query="INSERT INTO written_exam_question( job_id, question_type, question_id, marks_correct, marks_wrong,  created_dt, created_ip, created_by) VALUES ('$edit_row_id',  'SQ', '$edit_problem_id', '$mark_correct', '$mark_wrong', '$a_user_dt', '$a_user_ip', '$a_username') ";
mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}
else
{
$sql_query="Update written_exam_question SET 
marks_correct='$mark_correct',  
marks_wrong='$mark_wrong',     
updated_dt='$a_user_dt', 
updated_ip='$a_user_ip', 
updated_by='$a_username'
WHERE id='$update_sq_id' ";
mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}
 
if($result)
{
$report='<br><div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Successful',$edit_problem_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Unsuccessful',$edit_problem_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
} 
}
else if(sizeof($_POST['update_sq'])>0)
{
$update_sq=$_POST['update_sq'];
$edit_row_id=$_POST['edit_row_id']; 
foreach($update_sq as $update_sq_id)
break;
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$update_sq_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
} 

else if($_POST['Submit']=='SavePQ')
{ 
$edit_row_id=$_POST['edit_row_id'];
$edit_problem_id=$_POST['edit_problem_id']; 
$update_pq_id=$_POST['edit_question_id'];
$form_reset=$_POST['form_reset'];
if($_SESSION['check_form_submit']!=$form_reset)
{
$_SESSION['check_form_submit']=$form_reset;
$problem_statement=$_POST['problem_statement'];  
$mark_correct=$_POST['mark_correct']; 
$mark_wrong=$_POST['mark_wrong']; 
$problem_tags=$_POST['problem_tags'];
$evaluated_by_temp=$_POST['evaluated_by']; 
$evaluated_by=implode(',',$evaluated_by_temp);

$evaluated_by=addslashes($evaluated_by);
$problem_name=$_POST['problem_name'];  
$problem_explanation=$_POST['problem_explanation']; 
$problem_attachment=$_POST['hd_problem_attachment']; 
$temp_allowed_languages=$_POST['allowed_languages'];  
$allowed_languages=implode(',',$temp_allowed_languages);
  
$problem_tags=addslashes($problem_tags);
$problem_name=addslashes($problem_name);
$problem_explanation=addslashes($problem_explanation);
$problem_statement=addslashes($problem_statement);  
$mark_correct=addslashes($mark_correct);  
$mark_wrong=addslashes($mark_wrong);  
$allowed_languages=addslashes($allowed_languages); 

$upload_flag=1;
$attach_condition1 = $_FILES['problem_attachment']['name'];
/*********************Upload Condition One*********************/
if( $attach_condition1 !="")
{
$path_info = pathinfo($_FILES['problem_attachment']['name']); 
$fileSize = $_FILES['problem_attachment']['size'];
$fileSize= $fileSize/1024;
if($fileSize<10240)
{
if (!in_array(strtolower($path_info['extension']),$attachment_config))
{ 
$upload_flag="0";
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please Upload '.$attachment_config_label.'...</div>';

}else{ 
$fileName = $_FILES['problem_attachment']['name'];  
$removechar = array(" ", "-", "(", ")","[","]");  
$new_file_name=rand('1000','9999').str_replace($removechar,'',$fileName); 
$path= "../download/interview/".$new_file_name;
if(copy($_FILES['problem_attachment']['tmp_name'], $path))
{ 
$attachment =$new_file_name;	
}
else
{
$upload_flag="0";	
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> File upload error try again....</div>';		
}
} 
}
else
{
$upload_flag="0";
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please Upload less than 10 MB file...</div>';
}	
}
else
{
$attachment=$_POST['hd_attachment'];
}

 

if($edit_problem_id=='')
{
$cid=date('dmyHis').rand(101,999);
$sql_query="INSERT INTO written_pq( problem_title, problem_statement, problem_explain, problem_attachment, problem_language, marks_correct, marks_wrong, problem_tags, evaluated_by, created_dt, created_ip, created_by, updated_by) VALUES ('$problem_name', '$problem_statement', '$problem_explanation', '$attachment', '$allowed_languages',  '$mark_correct', '$mark_wrong', '$problem_tags',  '$evaluated_by', '$a_user_dt', '$a_user_ip', '$a_username',   '$cid') ";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query); 
$sql_select_id="select id from written_pq where updated_by='$cid' AND created_dt='$a_user_dt' AND created_by='$a_username' AND del=1 ORDER BY id DESC";
$result_select_id=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select_id);
$row_select_id=mysqli_fetch_array($result_select_id);
$edit_problem_id=$row_select_id['id']; 
}
else
{
$sql_query="Update written_pq SET
problem_title='$problem_name', 
problem_statement='$problem_statement', 
problem_explain='$problem_explanation', 
problem_attachment='$attachment', 
problem_language='$allowed_languages', 
marks_correct='$mark_correct',  
marks_wrong='$mark_wrong',  
problem_tags='$problem_tags', 
evaluated_by ='$evaluated_by', 
updated_dt='$a_user_dt', 
updated_ip='$a_user_ip', 
updated_by='$a_username'
WHERE id='$edit_problem_id' ";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}
if($update_pq_id=='')
{
$sql_query="INSERT INTO written_exam_question( job_id, question_type, question_id, marks_correct, marks_wrong,  created_dt, created_ip, created_by) VALUES ('$edit_row_id',  'PQ', '$edit_problem_id', '$mark_correct', '$mark_wrong', '$a_user_dt', '$a_user_ip', '$a_username') ";
mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}
else
{
$sql_query="Update written_exam_question SET 
marks_correct='$mark_correct',  
marks_wrong='$mark_wrong',     
updated_dt='$a_user_dt', 
updated_ip='$a_user_ip', 
updated_by='$a_username'
WHERE id='$update_pq_id' ";
mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}
 
if($result)
{
$report='<br><div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Successful',$edit_problem_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Unsuccessful',$edit_problem_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
} 
}
}
else if(sizeof($_POST['update_pq'])>0)
{
$update_pq=$_POST['update_pq'];
$edit_row_id=$_POST['edit_row_id']; 
foreach($update_pq as $update_pq_id)
break;
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$update_pq_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
} 
else if($_POST['Submit']=='SaveFQ')
{ 
$edit_row_id=$_POST['edit_row_id'];
$edit_problem_id=$_POST['edit_problem_id']; 
$update_fq_id=$_POST['edit_question_id'];
$form_reset=$_POST['form_reset'];
if($_SESSION['check_form_submit']!=$form_reset)
{
$_SESSION['check_form_submit']=$form_reset;
$problem_statement=$_POST['problem_statement'];  
$mark_correct=$_POST['mark_correct']; 
$mark_wrong=$_POST['mark_wrong']; 
$problem_tags=$_POST['problem_tags'];
$evaluated_by_temp=$_POST['evaluated_by']; 
$evaluated_by=implode(',',$evaluated_by_temp);

$problem_name=$_POST['problem_name'];  
$problem_explanation=$_POST['problem_explanation']; 
$problem_attachment=$_POST['hd_problem_attachment']; 
$temp_allowed_languages=$_POST['allowed_languages'];  
$allowed_languages=implode(',',$temp_allowed_languages);
 
$evaluated_by=addslashes($evaluated_by); 
$problem_tags=addslashes($problem_tags);
$problem_name=addslashes($problem_name);
$problem_explanation=addslashes($problem_explanation);
$problem_statement=addslashes($problem_statement);  
$mark_correct=addslashes($mark_correct);  
$mark_wrong=addslashes($mark_wrong);  
$allowed_languages=addslashes($allowed_languages); 

$upload_flag=1;
$attach_condition1 = $_FILES['problem_attachment']['name'];
/*********************Upload Condition One*********************/
if( $attach_condition1 !="")
{
$path_info = pathinfo($_FILES['problem_attachment']['name']); 
$fileSize = $_FILES['problem_attachment']['size'];
$fileSize= $fileSize/1024;
if($fileSize<10240)
{
if (!in_array(strtolower($path_info['extension']),$attachment_config))
{ 
$upload_flag="0";
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please Upload '.$attachment_config_label.'...</div>';

}else{ 
$fileName = $_FILES['problem_attachment']['name'];  
$removechar = array(" ", "-", "(", ")","[","]");  
$new_file_name=rand('1000','9999').str_replace($removechar,'',$fileName); 
$path= "../download/interview/".$new_file_name;
if(copy($_FILES['problem_attachment']['tmp_name'], $path))
{ 
$attachment =$new_file_name;	
}
else
{
$upload_flag="0";	
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> File upload error try again....</div>';		
}
} 
}
else
{
$upload_flag="0";
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please Upload less than 10 MB file...</div>';
}	
}
else
{
$attachment=$_POST['hd_attachment'];
} 
if($edit_problem_id=='')
{
$cid=date('dmyHis').rand(101,999);
$sql_query="INSERT INTO written_fq( problem_title, problem_statement, problem_explain, problem_attachment, problem_language, marks_correct, marks_wrong, problem_tags, evaluated_by, created_dt, created_ip, created_by, updated_by) VALUES ('$problem_name', '$problem_statement', '$problem_explanation', '$attachment', '$allowed_languages',  '$mark_correct', '$mark_wrong', '$problem_tags', '$evaluated_by',  '$a_user_dt', '$a_user_ip', '$a_username',   '$cid') ";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query); 
$sql_select_id="select id from written_fq where updated_by='$cid' AND created_dt='$a_user_dt' AND created_by='$a_username' AND del=1 ORDER BY id DESC";
$result_select_id=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select_id);
$row_select_id=mysqli_fetch_array($result_select_id);
$edit_problem_id=$row_select_id['id']; 
}
else
{
$sql_query="Update written_fq SET
problem_title='$problem_name', 
problem_statement='$problem_statement', 
problem_explain='$problem_explanation', 
problem_attachment='$attachment', 
problem_language='$allowed_languages', 
marks_correct='$mark_correct',  
marks_wrong='$mark_wrong',  
problem_tags='$problem_tags',  
evaluated_by='$evaluated_by',   
updated_dt='$a_user_dt', 
updated_ip='$a_user_ip', 
updated_by='$a_username'
WHERE id='$edit_problem_id' ";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}
if($update_fq_id=='')
{
$sql_query="INSERT INTO written_exam_question( job_id, question_type, question_id, marks_correct, marks_wrong,  created_dt, created_ip, created_by) VALUES ('$edit_row_id',  'FQ', '$edit_problem_id', '$mark_correct', '$mark_wrong', '$a_user_dt', '$a_user_ip', '$a_username') ";
mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}
else
{
$sql_query="Update written_exam_question SET 
marks_correct='$mark_correct',  
marks_wrong='$mark_wrong',     
updated_dt='$a_user_dt', 
updated_ip='$a_user_ip', 
updated_by='$a_username'
WHERE id='$update_fq_id' ";
mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}
 
if($result)
{
$report='<br><div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Successful',$edit_problem_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Unsuccessful',$edit_problem_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
} 
}
}
else if(sizeof($_POST['update_fq'])>0)
{
$update_fq=$_POST['update_fq'];
$edit_row_id=$_POST['edit_row_id']; 
foreach($update_fq as $update_fq_id)
break;
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$update_fq_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}  
else if($_POST['question_add']!='')
{
$question_add=$_POST['question_add'];
$edit_row_id=$_POST['edit_row_id'];  
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else if(sizeof($_POST['update'])>0)
{
$update=$_POST['update'];
foreach($update as $edit_row_id)
break;
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP  echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['date_range'].$basic_style_details_array['drop_down']; ?>
    <!-- HTML5 shim and Respond.js IE8 support of HTML5 tooltipss and media queries -->
    <!--[if lt IE 9]>
      <script src="js/html5shiv.js"></script>
      <script src="js/respond.min.js"></script>
    <![endif]-->
  </head>

  <body>

  <section id="container" class="">
      <!--header start-->
      <?PHP  require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->      
         <?PHP  require('sidebar.php'); ?>      
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		     <?PHP  echo $breadcrumb_details ;	?>			 
              <div class="row">
	  	 <?PHP 			  
			if($bs_sidebar_details !='')
	  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
	  else
	  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
	   ?>
     <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>
							  
                  <div class="col-lg-12">
				  <section class="panel">
                      <div class="panel-body"> 		 
					  
					  <?PHP  if($edit_row_id=='')
					  { ?> 
					<form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
					<div class="form-group ">
                       <label class="col-sm-1 no-padding-right"> Search</label>
                    <div class="col-sm-5"> 
										  <div class="col-xs-10 no-padding-right no-padding-left" >
										   <input class="form-control " id="search" name="search" type="text" autocomplete="off" value="<?PHP echo $_REQUEST['search']; ?>" onKeyUp="dodacheckalphanum(this)"  />
										   </div>
										   <div class="col-xs-2 no-padding-left"> 
										   <button class="btn btn-md btn-info no-radius"   title="Search" id="searchbtn" name="searchbtn"  value="Search" >&nbsp; <i class=" icon-search"></i> &nbsp; </button>  
										   </div>                                          
                                          </div>
										  
										   <div  class="col-sm-6">
										   <ul class="pagination pagination-sm pull-right">
										   <?PHP
										
										if (ctype_alnum(str_replace(' ','',$_REQUEST['search'])) || ctype_alnum(str_replace(',','',$_REQUEST['search'])) || ctype_alnum(str_replace('-','',$_REQUEST['search'])) || ctype_alnum(str_replace('.','',$_REQUEST['search'])))
										{
										 
										  $search_string=" AND (job_title LIKE '%".addslashes($_REQUEST['search'])."%'  OR job_skill LIKE '%".addslashes($_REQUEST['search'])."%' OR created_by LIKE '%".addslashes($_REQUEST['search'])."%') ";
										  
										   $news_link_details="search=".addslashes($_REQUEST['search'])."&";
										}
										
						 		
										
										 
										
										 $sql_section_region='SELECT * FROM  job_post_tb WHERE del=1 AND job_enable=1  '.$search_string.' ORDER BY id DESC ';
										   $total_pages=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region));
										  $limit=10;
										  $start=0;
										  $page=$_REQUEST['page'];
										  $pagenation_details=call_pagenation($total_pages,$url,$page,$news_link_details,$limit);
										  if($pagenation_details[1])
										  $start=$pagenation_details[1];
	  
										if(($start+$limit)>$total_pages)
										$current_count=$total_pages;
										else
										$current_count=($start+$limit);
										if($total_pages>0)
										echo 'Showing '.($start+1).' to '.($current_count).' of '.$total_pages.' entries'; 
										else
										echo 'Showing 0 to 0 of 0 entries'; 
	                                  ?>  
									  </ul>
                                </div>
										 
										 
										         
                               
                               </div>
					
							  				  
                          <table class="table table-hover" id="sample_1">
                            <thead>
                              <tr> 
                                <th>Title </th>	
								<th class="hidden-phone">Posted </th>
								<th class="hidden-phone">Status </th>		 					
                                <th></th>
                              
                              </tr>
                            </thead>
                            <tbody>
		<?PHP  
											
	  $sql_section='SELECT * FROM  job_post_tb WHERE del=1 AND job_enable=1  '.$search_string.' ORDER BY id DESC LIMIT '.$start.','.$limit;
	 // echo $sql_section;
      $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	   $row_count= mysqli_num_rows($result_section);
	  $counter=0;
	   
	  $priority_array=array('Low','Medium','High');
	  if($row_count>0){
	  while(($row_section=mysqli_fetch_array($result_section))!=false)
	   {			
			$p_id=$row_section['id']; 
			$t_job_ref_no=$row_section['job_ref_no'];
			$job_title=$row_section['job_title']; 
			$job_enable=$row_section['job_enable']; 
			$created_by=$row_section['created_by']; 
			$deleted_option='';
			if($job_enable==1)
			$job_enable='Process';
			else if($job_enable==2)
			$job_enable='Closed';
			else if($job_enable==3)
			$job_enable='Rejected';
			else
			{
			$job_enable='Pending'; 
			}
			if($t_job_ref_no)$t_job_ref_no.=": ";
                    echo '<tr class="odd gradeX">                
                                <td>'.$t_job_ref_no.stripslashes($job_title).'</td> 
								 <td class="hidden-phone">'.stripslashes($created_by).'</td>
								 <td class="hidden-phone">'.$job_enable.'</td>                                
                                <td nowrap>								
								
								<button class="btn btn-sm btn-primary" id="inline_save_'.$counter.'" name="update['.$counter.']"  value="'.$p_id.'" ><i class="icon-pencil"></i></button> 
														  
								</td>                                
                           </tr>';
						   $counter++;
			}
			}else{
			echo '<tr class="odd gradeX"><td colspan="4">No data available</td> </tr>';
			
			}
			?>
                           
                          
                             
                            </tbody>
                          </table>
						  <div class="col-sm-12">
						   <div  class="text-center">
								<?PHP echo  $pagenation_details[0] ?>
                          </div>
						  </div>
						  </form>						  
				      <?PHP 
					  }
					  else
					  {  
					  if($edit_row_id!='')
					  { 
					   $sql_section='SELECT * FROM  job_post_tb WHERE del=1 AND id="'.$edit_row_id.'"';
                       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	                   $row_section=mysqli_fetch_array($result_section); 
					   $t_job_ref_no=$row_section['job_ref_no'];
					   $t_job_title=$row_section['job_title']; 
					   $t_created_by=$row_section['created_by'];  
					   $t_job_ref_no=stripslashes($t_job_ref_no);
					   $t_job_title=stripslashes($t_job_title);  
					   
					   
					    $sql_section='SELECT * FROM  written_exam_setup WHERE del=1 AND 	job_id="'.$edit_row_id.'"';
                       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section); 
	                   $row_section=mysqli_fetch_array($result_section);  
					   $ref_duration=$row_section['duration'];
					   $ref_cutoff_score=$row_section['cutoff_score']; 
					   
					  } 
					  
					  ?>
				   
				   <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" action="#f_status" enctype="multipart/form-data">
								   <input type="hidden" name="edit_row_id" value="<?PHP  echo $edit_row_id ?>" /> 
								   <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
								   
								   <div class="modal fade" id="myModals" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                                  <div class="modal-dialog">
                                      <div class="modal-content">
                                          <div class="modal-header">
                                              <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                                              <h4 class="modal-title">Confirm</h4>
                                          </div>
                                          <div class="modal-body">  Are you sure to delete... </div>
                                          <div class="modal-footer">
                                              <button data-dismiss="modal" class="btn btn-default" type="button">Close</button>
											  <input type="hidden" id="confirm" name="confirm" value=""/> 
                                              <button class="btn btn-warning" type="submit" value="Confirm" name="delete" >Confirm</button>
                                          </div>
                                      </div>
                                  </div>
                              </div>
							  
							       <div class="modal fade" id="myModalc" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                                  <div class="modal-dialog">
                                      <div class="modal-content">
                                          <div class="modal-header">
                                              <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                                              <h4 class="modal-title">Confirm</h4>
                                          </div>
                                          <div class="modal-body">  Are you sure to delete... </div>
                                          <div class="modal-footer">
                                              <button data-dismiss="modal" class="btn btn-default" type="button">Close</button>
											  <input type="hidden" id="confirm_c" name="confirm_c" value=""/> 
                                              <button class="btn btn-warning" type="submit" value="Confirm" name="delete_choice" >Confirm</button>
                                          </div>
                                      </div>
                                  </div>
                              </div>
							  
								 <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.$_REQUEST['page'].'&search='.$_REQUEST['search'] ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div> 
    
	

								  
 
		 
								  <div class="form-group "><div class="col-sm-5">
								  <div class="form-group ">
								  <div class="col-sm-2">Job</div>
								  <label class="col-sm-10"><?PHP echo $t_job_ref_no." : ".$t_job_title ?></label> 
								  </div>
								  <div class="form-group ">
								  <div class="col-sm-2">By</div>
								  <label class="col-sm-4"><?PHP echo $t_created_by ?></label>
								  <div class="col-sm-2">Duration</div>
								  <label class="col-sm-4"><?PHP echo $ref_duration ?></label> </div>
								  <div class="form-group ">
								  <div class="col-sm-2">Cutoff</div>
								  <label class="col-sm-4"><?PHP echo $ref_cutoff_score ?></label>
								  <div class="col-sm-4">Total marks &nbsp;&nbsp;&nbsp;<strong><?PHP 
								   $row_total=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "select SUM(marks_correct) from written_exam_question  where del=1 AND job_id='$edit_row_id'"));
								   echo $row_total[0]+0; ?></strong></div></div>
								  
		<div class="form-group "><div class="col-sm-12"><h4>Multiple Choice Questions </h4></div></div>
		
				<?PHP
 

 
$sql_select_id="select A.id, A.marks_correct, B.id, B.problem_statement from written_exam_question AS A INNER JOIN written_mq AS B ON A.question_id=B.id where A.del=1 AND B.del=1 AND A.job_id='$edit_row_id' AND A.question_type='MQ' ORDER BY A.id ASC";
$result_select_id=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select_id);
$counter=0;
while(($row_select_id=mysqli_fetch_array($result_select_id))!=false)
{
$exam_question_id=$row_select_id[0]; 
$exam_marks=$row_select_id[1]; 
$exam_problem_id=$row_select_id[2]; 
$exam_problem_statement=$row_select_id[3];
$exam_problem_statement=stripslashes($exam_problem_statement);
$exam_problem_statement=strip_tags($exam_problem_statement);
$exam_problem_statement=parseString($exam_problem_statement,35); 
echo '<div class="form-group "><div class="col-sm-8">'.($counter+1).': '.$exam_problem_statement.'</div><div class="col-sm-1">'.$exam_marks.'</div><div class="col-sm-3"><button class="btn btn-xs btn-primary"   name="update_mq[]"  value="'.$exam_question_id.'" ><i class="icon-pencil"></i></button> <a class="btn btn-xs btn-danger padding_8"  id="inline_delete_'.$counter.'" data-toggle="modal" href="#myModals" onClick="document.getElementById(\'confirm\').value=\''.$exam_question_id.'\'"><i class="icon-trash "></i></a>		</div></div>';
 $counter++;
} 
?>

		<div class="form-group "><div class="col-sm-12"><button type="submit" name="question_add" class="btn btn-info" value="addmultiple" ><i class="icon-plus"></i> Add a multiple choice questions </button> </div></div>
		<div class="form-group "><div class="col-sm-12">&nbsp;</div></div>
		
		<div class="form-group "><div class="col-sm-12"><h4>Subjective Questions  </h4></div></div>
<?PHP
 
$sql_select_id="select A.id, A.marks_correct, B.id, B.problem_statement from written_exam_question AS A INNER JOIN written_sq AS B ON A.question_id=B.id where A.del=1 AND B.del=1 AND A.job_id='$edit_row_id' AND A.question_type='SQ' ORDER BY A.id ASC";
$result_select_id=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select_id);
$counter=0;
while(($row_select_id=mysqli_fetch_array($result_select_id))!=false)
{
$exam_question_id=$row_select_id[0]; 
$exam_marks=$row_select_id[1]; 
$exam_problem_id=$row_select_id[2]; 
$exam_problem_statement=$row_select_id[3];
$exam_problem_statement=stripslashes($exam_problem_statement);
$exam_problem_statement=strip_tags($exam_problem_statement);
$exam_problem_statement=parseString($exam_problem_statement,35); 
echo '<div class="form-group "><div class="col-sm-8">'.($counter+1).': '.$exam_problem_statement.'</div><div class="col-sm-1">'.$exam_marks.'</div><div class="col-sm-3"><button class="btn btn-xs btn-primary"   name="update_sq[]"  value="'.$exam_question_id.'" ><i class="icon-pencil"></i></button> <a class="btn btn-xs btn-danger padding_8"  id="inline_delete_'.$counter.'" data-toggle="modal" href="#myModals" onClick="document.getElementById(\'confirm\').value=\''.$exam_question_id.'\'"><i class="icon-trash "></i></a>		</div></div>';
 $counter++;
} 
?>


		<div class="form-group "><div class="col-sm-12"><button type="submit" name="question_add" class="btn btn-info" value="addsubjective" ><i class="icon-plus"></i> Add a subjective questions </button> </div></div>
		<div class="form-group "><div class="col-sm-12">&nbsp;</div></div>
		<div class="form-group "><div class="col-sm-12"><h4>Programming Questions </h4></div></div>
		
		<?PHP
 
$sql_select_id="select A.id, A.marks_correct, B.id, B.problem_title from written_exam_question AS A INNER JOIN written_pq AS B ON A.question_id=B.id where A.del=1 AND B.del=1 AND A.job_id='$edit_row_id' AND A.question_type='PQ' ORDER BY A.id ASC";
$result_select_id=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select_id);
$counter=0;
while(($row_select_id=mysqli_fetch_array($result_select_id))!=false)
{
$exam_question_id=$row_select_id[0]; 
$exam_marks=$row_select_id[1]; 
$exam_problem_id=$row_select_id[2]; 
$exam_problem_statement=$row_select_id[3];
$exam_problem_statement=stripslashes($exam_problem_statement);
$exam_problem_statement=strip_tags($exam_problem_statement);
$exam_problem_statement=parseString($exam_problem_statement,35); 
echo '<div class="form-group "><div class="col-sm-8">'.($counter+1).': '.$exam_problem_statement.'</div><div class="col-sm-1">'.$exam_marks.'</div><div class="col-sm-3"><button class="btn btn-xs btn-primary"   name="update_pq[]"  value="'.$exam_question_id.'" ><i class="icon-pencil"></i></button> <a class="btn btn-xs btn-danger padding_8"  id="inline_delete_'.$counter.'" data-toggle="modal" href="#myModals" onClick="document.getElementById(\'confirm\').value=\''.$exam_question_id.'\'"><i class="icon-trash "></i></a>		</div></div>';
 $counter++;
} 
?>
<div class="form-group "><div class="col-sm-12"><button type="submit" name="question_add" class="btn btn-info" value="addprogram" ><i class="icon-plus"></i> Add a programming questions </button> </div></div>
		<div class="form-group "><div class="col-sm-12">&nbsp;</div></div>
		<div class="form-group "><div class="col-sm-12"><h4>Frontend Questions</h4> </div></div>
		
				<?PHP
 
$sql_select_id="select A.id, A.marks_correct, B.id, B.problem_title from written_exam_question AS A INNER JOIN written_fq AS B ON A.question_id=B.id where A.del=1 AND B.del=1 AND A.job_id='$edit_row_id' AND A.question_type='FQ' ORDER BY A.id ASC";
$result_select_id=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select_id);
$counter=0;
while(($row_select_id=mysqli_fetch_array($result_select_id))!=false)
{
$exam_question_id=$row_select_id[0]; 
$exam_marks=$row_select_id[1]; 
$exam_problem_id=$row_select_id[2]; 
$exam_problem_statement=$row_select_id[3];
$exam_problem_statement=stripslashes($exam_problem_statement);
$exam_problem_statement=strip_tags($exam_problem_statement);
$exam_problem_statement=parseString($exam_problem_statement,35); 
echo '<div class="form-group "><div class="col-sm-8">'.($counter+1).': '.$exam_problem_statement.'</div><div class="col-sm-1">'.$exam_marks.'</div><div class="col-sm-3"><button class="btn btn-xs btn-primary"   name="update_fq[]"  value="'.$exam_question_id.'" ><i class="icon-pencil"></i></button> <a class="btn btn-xs btn-danger padding_8"  id="inline_delete_'.$counter.'" data-toggle="modal" href="#myModals" onClick="document.getElementById(\'confirm\').value=\''.$exam_question_id.'\'"><i class="icon-trash "></i></a>		</div></div>';
 $counter++;
} 
?>

		<div class="form-group "><div class="col-sm-12"><button type="submit" name="question_add" class="btn btn-info" value="addfrontend" ><i class="icon-plus"></i> Add a frontend questions </button> </div></div>
		<div class="form-group "><div class="col-sm-12">&nbsp;</div></div>  
	  </div> 
            
			
			<div class="col-sm-7" style="border-left:solid 2px #333; ">
			<div class="form-group ">
				<?PHP if($question_add=='addmultiple'|| $update_mq_id) {
				
				
$sql_select_id="select A.id, A.marks_correct, B.marks_wrong, B.id, B.problem_statement, B.problem_tags from written_exam_question AS A INNER JOIN written_mq AS B ON A.question_id=B.id where A.del=1 AND B.del=1 AND A.job_id='$edit_row_id' AND A.question_type='MQ' AND A.id='$update_mq_id' ";
$result_select_id=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select_id);
if(mysqli_num_rows($result_select_id)>0)
{
$row_select_id=mysqli_fetch_array($result_select_id);
$ref_question_id=$row_select_id[0]; 
$ref_marks_correct=$row_select_id[1]; 
$ref_marks_wrong=$row_select_id[2]; 
$ref_problem_id=$row_select_id[3]; 
$ref_problem_statement=$row_select_id[4];
$ref_problem_tags=$row_select_id[5];
$ref_problem_statement=stripslashes($ref_problem_statement);  
$ref_problem_tags=stripslashes($ref_problem_tags); 
}
else
{
$ref_marks_correct=1; 
$ref_marks_wrong=0; 
}  ?> 
				<div class="col-sm-12"> 
				<div class="form-group "><div class="col-sm-12"><h4> Multiple Choice Questions</h4></div></div>
				<div class="form-group ">
				<label for="elm2" class="control-label col-sm-12">Problem Statement</label> 
				<div class="col-sm-12">
				<textarea name="problem_statement" id="problem_statement" class="form-control rte-question" ><?PHP  echo  htmlentities($ref_problem_statement, ENT_QUOTES) ?></textarea></div>
				</div> 
				<div class="form-group ">
				<label for="addchoice" class="control-label col-sm-12">Choices<br>
				Enter the choices and mark the radio button corresponding to the correct choice. </label> 
				</div>
				<div class="form-group ">
				<div class="col-sm-12">
				<table class="table table-hover" id="sample_1"> 
				<tbody>  
<?PHP
$sql_select_id="select * from written_mq_choice where del=1 AND problem_id='$ref_problem_id'";
$result_select_id=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select_id);
if(mysqli_num_rows($result_select_id)>0)
{
while(($row_select_id=mysqli_fetch_array($result_select_id))!=false)
{ 
$ref_choice_id=$row_select_id['id']; 
$ref_choice_correct=$row_select_id['correct_answer']; 
$ref_choice_answer=$row_select_id['problem_answer'];  
$ref_choice_correct=stripslashes($ref_choice_correct);  
$ref_choice_answer=stripslashes($ref_choice_answer); 

if($ref_choice_correct==1)$ch='checked'; else $ch='';
echo '<tr class="odd gradeX">                 
				<td> <input type="radio" name="correct_radio[]" value="1" '.$ch.' onClick="call_correct()" />
				      <input type="hidden" name="correct_choice[]" value="'.$ref_choice_correct.'" />
				     <input type="hidden" name="choice_id[]" value="'.$ref_choice_id.'" /></td>  
				<td> <textarea name="problem_choice[]" id="problem_choice[]" class="form-control" >'. htmlentities($ref_choice_answer, ENT_QUOTES).'</textarea></td> 
				<td> 
				<button type="button" name="del_c[]" class="btn btn-danger"  data-toggle="modal" href="#myModalc" onClick="document.getElementById(\'confirm_c\').value=\''.$ref_choice_id.'\'"  ><i class="icon-close"></i> Del </button>
				 </td> 
				</tr>';
}
} 
 else
 {
?>

				<tr class="odd gradeX">                 
				<td> <input type="radio" name="correct_radio[]" value="1" checked="checked" onClick="call_correct()" />
				     <input type="hidden" name="correct_choice[]" value="1" /></td>  
				<td> <textarea name="problem_choice[]" id="problem_choice[]" class="form-control" ></textarea></td> 
				<td>  <button type="button" name="choice_del[]" class="btn btn-danger" value="d1" onClick="call_delete(this.value)" ><i class="icon-close"></i> Del </button>  </td> 
				</tr>
				<tr class="odd gradeX">                 
				<td> <input type="radio" name="correct_radio[]" value="1" onClick="call_correct()"  />
				     <input type="hidden" name="correct_choice[]"   /></td>  
				<td> <textarea name="problem_choice[]" id="problem_choice[]" class="form-control" ></textarea></td> 
				<td> <button type="button" name="choice_del[]" class="btn btn-danger" value="d2" onClick="call_delete(this.value)" ><i class="icon-close"></i> Del </button> </td> 
				</tr>
				<tr class="odd gradeX">                 
				<td> <input type="radio" name="correct_radio[]" value="1" onClick="call_correct()"  />
				     <input type="hidden" name="correct_choice[]"   /></td>  
				<td> <textarea name="problem_choice[]" id="problem_choice[]" class="form-control" ></textarea></td> 
				<td> <button type="button" name="choice_del[]" class="btn btn-danger" value="d3" onClick="call_delete(this.value)" ><i class="icon-close"></i> Del </button> </td> 
				</tr>
	<?PHP } ?>
				</tbody></table>
				</div>			 
				<div class="col-sm-12 text-right"> <a  href="#addchoice" onClick="call_add_rows()"><i class="icon-plus"></i> Add a new choice </a></div>
				<span id="choice_validate"></span>
				<?PHP $last_choice_count=3; ?>
				
				</div>
				<div class="form-group ">
				<label for="elm2" class="control-label col-sm-12">Marks </label> </div>
				<div class="form-group ">
<label for="elm2" class="control-label col-sm-2">Correct </label> 
<div class="col-sm-3">
<input type="text" name="mark_correct" id="mark_correct" class="form-control" value="<?PHP  echo  htmlentities($ref_marks_correct, ENT_QUOTES) ?>" ></div>
<label for="elm2" class="control-label col-sm-2">Wrong </label> 
<div class="col-sm-3">
<input type="text" name="mark_wrong" id="mark_wrong" class="form-control" value="<?PHP  echo  htmlentities($ref_marks_wrong, ENT_QUOTES) ?>" ></div> 
</div>
<div class="form-group ">
<label for="elm2" class="control-label col-sm-2">Tags </label> 
<div class="col-sm-8">
<input type="text" name="problem_tags" id="problem_tags" class="form-control" value="<?PHP  echo  htmlentities($ref_problem_tags, ENT_QUOTES) ?>" ></div> 
</div> 
				<div class="form-group" >
				  <div class="col-sm-offset-2 col-sm-10"><br> 
				  <button class="btn btn-danger" name="Submit" id="SaveMQ" type="submit" value="SaveMQ" onClick="return checkChoice();">Save</button>
				  <input type="hidden" name="edit_problem_id" value="<?PHP  echo $ref_problem_id ?>" />  
                  <input type="hidden" name="edit_question_id" value="<?PHP  echo $ref_question_id ?>" />
				  


				  </div>
			  </div>
				</div>
				<?PHP } else if($question_add=='addsubjective' || $update_sq_id) {
				
				
$sql_select_id="select A.id, A.marks_correct, B.marks_wrong, B.id, B.problem_statement, B.problem_tags, B.evaluated_by from written_exam_question AS A INNER JOIN written_sq AS B ON A.question_id=B.id where A.del=1 AND B.del=1 AND A.job_id='$edit_row_id' AND A.question_type='SQ' AND A.id='$update_sq_id' ";
$result_select_id=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select_id);
if(mysqli_num_rows($result_select_id)>0)
{
$row_select_id=mysqli_fetch_array($result_select_id);
$ref_question_id=$row_select_id[0]; 
$ref_marks_correct=$row_select_id[1]; 
$ref_marks_wrong=$row_select_id[2]; 
$ref_problem_id=$row_select_id[3]; 
$ref_problem_statement=$row_select_id[4];
$ref_problem_tags=$row_select_id[5];
$ref_evaluated_by_temp=$row_select_id[6];
$ref_evaluated_by=array();
$ref_evaluated_by=explode(',',$ref_evaluated_by_temp);
$ref_problem_statement=stripslashes($ref_problem_statement);  
$ref_problem_tags=stripslashes($ref_problem_tags); 
} 
else
{
$ref_marks_correct=1; 
$ref_marks_wrong=0;
$ref_evaluated_by=array(); 
} 
$ref_evaluated_by_flag=1;				
?> 
<div class="col-sm-12"> 
<div class="form-group "><div class="col-sm-12"><h4>Subjective Questions </h4></div></div>
<div class="form-group ">
<label for="elm2" class="control-label col-sm-12">Problem Statement</label> 
<div class="col-sm-12">
<textarea name="problem_statement" id="problem_statement" class="form-control rte-question" ><?PHP  echo  htmlentities($ref_problem_statement, ENT_QUOTES) ?></textarea></div>
</div>  
<div class="form-group ">
<label for="elm2" class="control-label col-sm-12">Marks </label> </div>

<div class="form-group ">
<label for="elm2" class="control-label col-sm-2">Correct </label> 
<div class="col-sm-3">
<input type="text" name="mark_correct" id="mark_correct" class="form-control" value="<?PHP  echo  htmlentities($ref_marks_correct, ENT_QUOTES) ?>" ></div>
<label for="elm2" class="control-label col-sm-2">Wrong </label> 
<div class="col-sm-3">
<input type="text" name="mark_wrong" id="mark_wrong" class="form-control" value="<?PHP  echo  htmlentities($ref_marks_wrong, ENT_QUOTES) ?>" ></div> 
</div>
<div class="form-group ">
<label for="elm2" class="control-label col-sm-2">Evaluated By </label> 
<div class="col-sm-8">
<select class="form-control  input-sm" name="evaluated_by[]" multiple="multiple" id="evaluated_by" >
<option value="">All</option>
<?PHP 
$sql='SELECT id,position  FROM web_positions_setup WHERE del=1 ORDER BY position ASC';
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
while(($row=mysqli_fetch_array($result))!=false)
{
$postion_id=$row[0];
$position=$row[1]; 
echo '<optgroup label="'.stripslashes($position).'">';												
$options='';
$sql_dept='SELECT id, department   FROM web_positions_dept WHERE del=1 AND position="'.$postion_id.'" ORDER BY department ASC';
$result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_dept);

while(($row_dept=mysqli_fetch_array($result_dept))!=false)
{
$d_id=$row_dept['id'];										
$depart=$row_dept['department'];
$depart=stripslashes($depart);	
if(in_array($postion_id.'D'.$d_id,$ref_evaluated_by)==true)											
echo '<option value="'.$postion_id.'D'.$d_id.'" selected>&nbsp;&nbsp;&nbsp;'.stripslashes($position).' ('.$depart.')</option>';
else
echo '<option value="'.$postion_id.'D'.$d_id.'">&nbsp;&nbsp;&nbsp;'.stripslashes($position).' ('.$depart.')</option>';
}													
echo '</optgroup>';											
}
  ?>
</select>
	</div> 
</div> 										
<div class="form-group ">
<label for="elm2" class="control-label col-sm-2">Tags </label> 
<div class="col-sm-8">
<input type="text" name="problem_tags" id="problem_tags" class="form-control" value="<?PHP  echo  htmlentities($ref_problem_tags, ENT_QUOTES) ?>" ></div> 
</div> 

<div class="form-group" >
<div class="col-sm-offset-2 col-sm-10"><br> 
<button class="btn btn-danger" name="Submit" type="submit" value="SaveSQ">Save</button>
<input type="hidden" name="edit_problem_id" value="<?PHP  echo $ref_problem_id ?>" />  
<input type="hidden" name="edit_question_id" value="<?PHP  echo $ref_question_id ?>" />
</div>
</div>

</div>
<?PHP } else if($question_add=='addprogram' || $update_pq_id) {

$sql_select_id="select A.id, A.marks_correct, B.marks_wrong, B.id, B.problem_title, B.problem_statement, B.problem_explain,  B.problem_attachment, B.problem_language, B.problem_tags, B.evaluated_by from written_exam_question AS A INNER JOIN written_pq AS B ON A.question_id=B.id where A.del=1 AND B.del=1 AND A.job_id='$edit_row_id' AND A.question_type='PQ' AND A.id='$update_pq_id' ";
$result_select_id=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select_id);
if(mysqli_num_rows($result_select_id)>0)
{
$row_select_id=mysqli_fetch_array($result_select_id);
$ref_question_id=$row_select_id[0]; 
$ref_marks_correct=$row_select_id[1]; 
$ref_marks_wrong=$row_select_id[2]; 
$ref_problem_id=$row_select_id[3]; 
$ref_problem_title=$row_select_id[4];
$ref_problem_statement=$row_select_id[5];
$ref_problem_explain=$row_select_id[6];
$ref_problem_attachment=$row_select_id[7];
$ref_problem_language=$row_select_id[8];
$ref_problem_tags=$row_select_id[9];
$ref_evaluated_by_temp=$row_select_id[10];
$ref_evaluated_by=array();
$ref_evaluated_by=explode(',',$ref_evaluated_by_temp);
$ref_problem_statement=stripslashes($ref_problem_statement);  
$ref_problem_tags=stripslashes($ref_problem_tags); 
$ref_problem_title=stripslashes($ref_problem_title); 
$ref_problem_explain=stripslashes($ref_problem_explain); 
$ref_problem_language=stripslashes($ref_problem_language);  
$ref_problem_language_arr=explode(',',$ref_problem_language);
}
else
{
$ref_marks_correct=1; 
$ref_marks_wrong=0; 
$ref_evaluated_by=array();
}
$ref_evaluated_by_flag=1;	
 ?>  
				<div class="col-sm-12"> 
				<div class="form-group "><div class="col-sm-12"><h4>Programming Questions</h4></div></div>
				<div class="form-group ">
				<label for="elm2" class="control-label col-sm-12">Problem Name</label> 
				<div class="col-sm-12"> <input type="text" name="problem_name" id="problem_name" class="form-control" value="<?PHP  echo  htmlentities($ref_problem_title, ENT_QUOTES) ?>" > </div>
				</div> 
				
				<div class="form-group ">
				<label for="elm2" class="control-label col-sm-12">Problem Statement</label> 
				<div class="col-sm-12">
				<textarea name="problem_statement" id="problem_statement" class="form-control rte-question" ><?PHP  echo  htmlentities($ref_problem_statement, ENT_QUOTES) ?></textarea></div>
				</div>
				<div class="form-group ">
				<label for="elm2" class="control-label col-sm-12">Sample Explanation  </label> 
				<div class="col-sm-12">
				<textarea name="problem_explanation" id="problem_explanation" class="form-control  rte-question" ><?PHP  echo  htmlentities($ref_problem_explain, ENT_QUOTES) ?></textarea> </div> 
				</div> 
				<div class="form-group ">
				<label for="elm2" class="control-label col-sm-2">Attachment</label> 
				<div class="col-sm-8"> <input type="file" name="problem_attachment" id="problem_attachment" class="form-control" >
				<?PHP if($ref_problem_attachment) { ?><div id="pq_problem_attachment">
					<input  id="hd_problem_attachment" name="hd_problem_attachment" type="hidden" value="<?PHP   echo htmlentities($ref_problem_attachment, ENT_QUOTES) ?>" />
					<span class="help-block">Attachment: <strong><?PHP echo "<a href='../download/events/".$ref_problem_attachment."' target='_blank'>".parseString($ref_problem_attachment,15)."</a>"; ?></strong>  | <a href="#pq_problem_attachment" onClick="document.getElementById('pq_problem_attachment').innerHTML=''"><i class="icon-close"></i> Remove</a></span> </div>  <?PHP } ?>
					<span class="help-block">Support: <?PHP  echo $attachment_config_label ?></span></div>
				</div> 
				
				<div class="form-group ">
				<label for="elm2" class="control-label col-sm-2">Allowed Languages  </label> 
				<div class="col-sm-3">
				<select class="form-control  input-sm" name="allowed_languages[]" multiple="multiple" id="allowed_languages" >
				<option value="">All</option>
				<?PHP 
				$languages=array("C", "C++", "C#", "Clojure", "Go", "Haskell", "Java", "Javascript", "LISP", "Objective-C", "Pascal", "Perl", "PHP", "Python", "Python 3", "Ruby", "Rust", "Scala", "Textfile", "Befunge", "LOLCODE", "Whenever"); 
				foreach($languages as $lang)
				{ 
				if(in_array($lang,$ref_problem_language_arr)==true)
				echo '<option value="'.$lang.'" selected>'.stripslashes($lang).'</option>';
				else
				echo '<option value="'.$lang.'">'.stripslashes($lang).'</option>';
				}
				?>
				</select> </div> 
				</div>
				<div class="form-group ">
				<label for="elm2" class="control-label col-sm-12">Marks </label> </div>
			<div class="form-group ">
			<label for="elm2" class="control-label col-sm-2">Correct </label> 
			<div class="col-sm-3">
			<input type="text" name="mark_correct" id="mark_correct" class="form-control" value="<?PHP  echo  htmlentities($ref_marks_correct, ENT_QUOTES) ?>" ></div>
			<label for="elm2" class="control-label col-sm-2">Wrong </label> 
			<div class="col-sm-3">
			<input type="text" name="mark_wrong" id="mark_wrong" class="form-control" value="<?PHP  echo  htmlentities($ref_marks_wrong, ENT_QUOTES) ?>" ></div> 
			</div>
			<div class="form-group ">
			<label for="elm2" class="control-label col-sm-2">Evaluated By </label> 
			<div class="col-sm-8">
			<select class="form-control  input-sm" name="evaluated_by[]" multiple="multiple" id="evaluated_by" >
			<option value="">All</option>
			<?PHP 
			$sql='SELECT id,position  FROM web_positions_setup WHERE del=1 ORDER BY position ASC';
			$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
			while(($row=mysqli_fetch_array($result))!=false)
			{
			$postion_id=$row[0];
			$position=$row[1]; 
			echo '<optgroup label="'.stripslashes($position).'">';												
			$options='';
			$sql_dept='SELECT id, department   FROM web_positions_dept WHERE del=1 AND position="'.$postion_id.'" ORDER BY department ASC';
			$result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_dept);
			
			while(($row_dept=mysqli_fetch_array($result_dept))!=false)
			{
			$d_id=$row_dept['id'];										
			$depart=$row_dept['department'];
			$depart=stripslashes($depart);	
			if(in_array($postion_id.'D'.$d_id,$ref_evaluated_by)==true)											
			echo '<option value="'.$postion_id.'D'.$d_id.'" selected>&nbsp;&nbsp;&nbsp;'.stripslashes($position).' ('.$depart.')</option>';
			else
			echo '<option value="'.$postion_id.'D'.$d_id.'">&nbsp;&nbsp;&nbsp;'.stripslashes($position).' ('.$depart.')</option>';
			}													
			echo '</optgroup>';											
			}
			  ?>
			</select>
				</div> 
			</div> 	
			<div class="form-group ">
			<label for="elm2" class="control-label col-sm-2">Tags </label> 
			<div class="col-sm-8">
			<input type="text" name="problem_tags" id="problem_tags" class="form-control" value="<?PHP  echo  htmlentities($ref_problem_tags, ENT_QUOTES) ?>" ></div> 
			</div> 
				<div class="form-group" >
				  <div class="col-sm-offset-2 col-sm-10"><br> 
				  <button class="btn btn-danger" name="Submit" type="submit" value="SavePQ">Save</button>
				  <input type="hidden" name="edit_problem_id" value="<?PHP  echo $ref_problem_id ?>" />  
                  <input type="hidden" name="edit_question_id" value="<?PHP  echo $ref_question_id ?>" />
				  </div>
			  </div> 
				</div> 
				
				<?PHP } else if($question_add=='addfrontend' || $update_fq_id) {

 			
				
$sql_select_id="select A.id, A.marks_correct, B.marks_wrong, B.id, B.problem_title, B.problem_statement, B.problem_explain,  B.problem_attachment, B.problem_language, B.problem_tags, B.evaluated_by from written_exam_question AS A INNER JOIN written_fq AS B ON A.question_id=B.id where A.del=1 AND B.del=1 AND A.job_id='$edit_row_id' AND A.question_type='FQ' AND A.id='$update_fq_id' ";
$result_select_id=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select_id);
if(mysqli_num_rows($result_select_id)>0)
{
$row_select_id=mysqli_fetch_array($result_select_id);
$ref_question_id=$row_select_id[0]; 
$ref_marks_correct=$row_select_id[1]; 
$ref_marks_wrong=$row_select_id[2]; 
$ref_problem_id=$row_select_id[3]; 
$ref_problem_title=$row_select_id[4];
$ref_problem_statement=$row_select_id[5];
$ref_problem_explain=$row_select_id[6];
$ref_problem_attachment=$row_select_id[7];
$ref_problem_language=$row_select_id[8];
$ref_problem_tags=$row_select_id[9];
$ref_evaluated_by_temp=$row_select_id[10];
$ref_evaluated_by=array();
$ref_evaluated_by=explode(',',$ref_evaluated_by_temp);
$ref_problem_statement=stripslashes($ref_problem_statement);  
$ref_problem_tags=stripslashes($ref_problem_tags); 
$ref_problem_title=stripslashes($ref_problem_title); 
$ref_problem_explain=stripslashes($ref_problem_explain); 
$ref_problem_language=stripslashes($ref_problem_language);  
$ref_problem_language_arr=explode(',',$ref_problem_language);
}
else
{
$ref_marks_correct=1; 
$ref_marks_wrong=0; 
$ref_evaluated_by=array();
}
$ref_evaluated_by_flag=1;	
 ?>  
				<div class="col-sm-12"> 
				<div class="form-group "><div class="col-sm-12"><h4>Frontend Questions</h4></div></div>
				<div class="form-group ">
				<label for="elm2" class="control-label col-sm-12">Problem Name</label> 
				<div class="col-sm-12"> <input type="text" name="problem_name" id="problem_name" class="form-control" value="<?PHP  echo  htmlentities($ref_problem_title, ENT_QUOTES) ?>" > </div>
				</div> 
				
				<div class="form-group ">
				<label for="elm2" class="control-label col-sm-12">Problem Statement</label> 
				<div class="col-sm-12">
				<textarea name="problem_statement" id="problem_statement" class="form-control rte-question" ><?PHP  echo  htmlentities($ref_problem_statement, ENT_QUOTES) ?></textarea></div>
				</div>
				<div class="form-group ">
				<label for="elm2" class="control-label col-sm-12">Sample Explanation  </label> 
				<div class="col-sm-12">
				<textarea name="problem_explanation" id="problem_explanation" class="form-control  rte-question" ><?PHP  echo  htmlentities($ref_problem_explain, ENT_QUOTES) ?></textarea> </div> 
				</div> 
				<div class="form-group ">
				<label for="elm2" class="control-label col-sm-2">Attachment</label> 
				<div class="col-sm-8"> <input type="file" name="problem_attachment" id="problem_attachment" class="form-control" > 
				<?PHP if($ref_problem_attachment) { ?><div id="fq_problem_attachment">
					<input  id="hd_problem_attachment" name="hd_problem_attachment" type="hidden" value="<?PHP   echo htmlentities($ref_problem_attachment, ENT_QUOTES) ?>" />
					<span class="help-block">Attachment: <strong><?PHP echo "<a href='../download/events/".$ref_problem_attachment."' target='_blank'>".parseString($ref_problem_attachment,15)."</a>"; ?></strong>  | <a onClick="document.getElementById('fq_problem_attachment').innerHTML=''" href="#fq_problem_attachment"><i class="icon-close"></i> Remove</a></span> </div> <?PHP } ?>
					 <span class="help-block">Support: <?PHP  echo $attachment_config_label ?></span></div>
				</div> 
				
				<div class="form-group ">
				<label for="elm2" class="control-label col-sm-2">Allowed Languages  </label> 
				<div class="col-sm-3">
				<select class="form-control  input-sm" name="allowed_languages[]" multiple="multiple" id="allowed_languages" >
				<option value="">All</option>
				<?PHP 
				$languages=array("HTML", "CSS", "Javascript"); 
				foreach($languages as $lang)
				{ 
				if(in_array($lang,$ref_problem_language_arr)==true)
				echo '<option value="'.$lang.'" selected>'.stripslashes($lang).'</option>';
				else
				echo '<option value="'.$lang.'">'.stripslashes($lang).'</option>';
				}
				?>
				</select> </div> 
				</div>
				<div class="form-group ">
				<label for="elm2" class="control-label col-sm-12">Marks </label> </div>
			<div class="form-group ">
			<label for="elm2" class="control-label col-sm-2">Correct </label> 
			<div class="col-sm-3">
			<input type="text" name="mark_correct" id="mark_correct" class="form-control" value="<?PHP  echo  htmlentities($ref_marks_correct, ENT_QUOTES) ?>" ></div>
			<label for="elm2" class="control-label col-sm-2">Wrong </label> 
			<div class="col-sm-3">
			<input type="text" name="mark_wrong" id="mark_wrong" class="form-control" value="<?PHP  echo  htmlentities($ref_marks_wrong, ENT_QUOTES) ?>" ></div> 
			</div>
			<div class="form-group ">
			<label for="elm2" class="control-label col-sm-2">Evaluated By </label> 
			<div class="col-sm-8">
			<select class="form-control  input-sm" name="evaluated_by[]" multiple="multiple" id="evaluated_by" >
			<option value="">All</option>
			<?PHP 
			$sql='SELECT id,position  FROM web_positions_setup WHERE del=1 ORDER BY position ASC';
			$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
			while(($row=mysqli_fetch_array($result))!=false)
			{
			$postion_id=$row[0];
			$position=$row[1]; 
			echo '<optgroup label="'.stripslashes($position).'">';												
			$options='';
			$sql_dept='SELECT id, department   FROM web_positions_dept WHERE del=1 AND position="'.$postion_id.'" ORDER BY department ASC';
			$result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_dept);
			
			while(($row_dept=mysqli_fetch_array($result_dept))!=false)
			{
			$d_id=$row_dept['id'];										
			$depart=$row_dept['department'];
			$depart=stripslashes($depart);	
			if(in_array($postion_id.'D'.$d_id,$ref_evaluated_by)==true)											
			echo '<option value="'.$postion_id.'D'.$d_id.'" selected>&nbsp;&nbsp;&nbsp;'.stripslashes($position).' ('.$depart.')</option>';
			else
			echo '<option value="'.$postion_id.'D'.$d_id.'">&nbsp;&nbsp;&nbsp;'.stripslashes($position).' ('.$depart.')</option>';
			}													
			echo '</optgroup>';											
			}
			  ?>
			</select>
				</div> 
			</div> 	
			<div class="form-group ">
			<label for="elm2" class="control-label col-sm-2">Tags </label> 
			<div class="col-sm-8">
			<input type="text" name="problem_tags" id="problem_tags" class="form-control" value="<?PHP  echo  htmlentities($ref_problem_tags, ENT_QUOTES) ?>" ></div> 
			</div> 
				<div class="form-group" >
				  <div class="col-sm-offset-2 col-sm-10"><br> 
				  <button class="btn btn-danger" name="Submit" type="submit" value="SaveFQ">Save</button>
				  <input type="hidden" name="edit_problem_id" value="<?PHP  echo $ref_problem_id ?>" />  
                  <input type="hidden" name="edit_question_id" value="<?PHP  echo $ref_question_id ?>" />
				  </div>
			  </div> 
				</div> 
				<?PHP } ?>
				 
			</div>
			</div>
			
		  </div>
								  		  
		 
  <?PHP echo $report ?>
								
 
							
							 
									  <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.$_REQUEST['page'].'&search='.$_REQUEST['search'] ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>
								
                                  </form>
                              </div>
							   <?PHP  } ?>
						</div>	 
                  </section>
                  </div>
                
				  </aside>   
							  
              </div>
			  
			  
            
          </section>
      </section>
      <!--main content end-->
  </section>

 
     </section>

   <?PHP  echo $basic_js_details_array['basic'].$basic_js_details_array['advance'].$basic_js_details_array['drop_down'].$basic_js_details_array['date_time_picker'];  ?>
<script type="text/javascript" src="assets/texteditor/texteditor1.min.js"></script>
  
<script type="text/javascript">
$(document).ready(function() {
<?PHP if($ref_evaluated_by_flag==1) { ?>
$("#evaluated_by").dropdownchecklist({firstItemChecksAll: true});
<?PHP } if(sizeof($languages)>0) { ?>
$("#allowed_languages").dropdownchecklist({firstItemChecksAll: true});
<?PHP } ?> 
});

tinymce.init({
    selector: ".rte-question", 
    statusbar: false,
    plugins: [
        "advlist autolink lists link image charmap print preview hr anchor pagebreak",
        "searchreplace wordcount visualblocks visualchars code fullscreen",
        "insertdatetime media nonbreaking save table contextmenu directionality",
        "template paste textcolor colorpicker textpattern"
    ],
    toolbar1: "styleselect | bold italic | alignleft aligncenter alignright alignjustify  bullist numlist | forecolor backcolor  | link image code ",
    toolbar2: "", 
	menubar: false,
    toolbar_items_size: 'small' 
    
});
 
 

var last_choice_count=<?PHP echo $last_choice_count+0 ?> 
//////////////////////////Row Add//////////////////////////
function call_add_rows()
{
          var tbl = document.getElementById('sample_1');
          var lastRow = tbl.rows.length;
		  
		  last_choice_count++;
          var iteration = lastRow;
		  iteration = iteration
          var row = tbl.insertRow(lastRow);
		  row.className='odd gradeX';
		  
		  var cellTwo = row.insertCell(0);	 
	      cellTwo.innerHTML='<input type="radio" name="correct_radio[]" value="1" onclick="call_correct()" /><input type="hidden" name="correct_choice[]"   />';
		 
		  
		  
				     
					 
		   
		  var cellTwo = row.insertCell(1); 
	      var el = document.createElement('textarea'); 
		  el.className = 'form-control';
          el.name = 'problem_choice[]';
		  el.id = 'problem_choice[]'; 
		  cellTwo.appendChild(el);
		   
		  var cellTwo = row.insertCell(2);  
		  cellTwo.innerHTML='<button type="button" name="choice_del[]" class="btn btn-danger" value="d'+last_choice_count+'" onClick="call_delete(this.value)" ><i class="icon-close"></i> Del </button>';
		  
 }
function call_correct()
{
var correct_radio=document.getElementsByName("correct_radio[]");
var correct_choice=document.getElementsByName("correct_choice[]");
for(var i=0;i<correct_choice.length;i++)
{
if(correct_radio[i].checked==true)
correct_choice[i].value='1';
else
correct_choice[i].value='';
}
}
/////////////////////Remove Row////////////////////////////
function call_delete(cid)
{ 
  var tbl = document.getElementById('sample_1'); 
  var lastRow = tbl.rows.length; 
  if(lastRow>2)
  {
   var choice_del=document.getElementsByName("choice_del[]");
   for(var i=0;i<choice_del.length;i++)
   {
    if(choice_del[i].value==cid)
	tbl.deleteRow(i);	 
   }
  }
  else
  {
  alert("Aleast 2 choices are required");
  } 
}

function checkChoice() {
$("#choice_validate").html('');
var correct_choice=document.getElementsByName("correct_choice[]");
for(var i=0;i<correct_choice.length;i++)
{
if(correct_choice[i].value==1)
return true;
}
$("#choice_validate").html('<div class="col-sm-12 text-danger" >Please select correct choice.</div>');
return false;
}
</script>   



  </body>
</html>
