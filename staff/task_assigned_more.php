<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
include('task_config.php');
$a_username=$_SESSION['stclgusername_login']; 
$email_postion_search_str=getMemberCurrent($a_username); 
$last_msg_id=$_GET['last_msg_id'];
$flag=$_GET['flag'];
if($flag==1 || $flag==2)
{
$memresult=memberString($email_postion_search_str, $a_username, date('Y-m-d'));
$member_name_filter_str=$memresult[0];
$member_name_filter_str1=$memresult[1];
if($flag==1)
{
if($_REQUEST['d_month'] && is_string($_REQUEST['d_month']))
$ref_doc_month=$_REQUEST['d_month'];
if($_REQUEST['d_year'] && is_numeric($_REQUEST['d_year']))
$ref_doc_year=$_REQUEST['d_year'];
if($_REQUEST['sclient'] && is_numeric($_REQUEST['sclient']))
$ref_sclient=$_REQUEST['sclient'];
if($ref_doc_month!='' && $ref_doc_year!='')
{ 
$ref_search_string=' AND EXTRACT( YEAR FROM A.start_date ) =  "'.$ref_doc_year.'" and MONTHNAME( A.start_date ) = "'.$ref_doc_month.'" ';
}
else if($ref_sclient)
{
$news_link_details="&sclient=$ref_sclient";
$ref_search_string=' AND  A.client_id =  "'.$ref_sclient.'"';
}


if($last_msg_id=='')
$last_msg_id=0;
else
$last_msg_id++;
$color_array=array('red', 'green', 'blue', 'purple', 'light-green');	
$sql='SELECT A.id, A.task_id, A.task_name, A.client_id, A.priority, A.start_date, A.target_date, A.status, A.created_dt, A.created_by, A.updated_dt, A.updated_by, A.updated_ip, B.client_name, A.staff_id  FROM t_task_allocation AS A INNER JOIN t_client_master AS B ON A.client_id=B.id WHERE A.del=1 AND (A.status="Open" OR A.status="Onhold") '.$ref_search_string.str_replace('created_by=', 'A.created_by=',$member_name_filter_str).' ORDER BY B.client_name ASC, A.target_date ASC, FIELD(A.priority, "High","Medium","Low") LIMIT '.$last_msg_id.',12';
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
$counter=$last_msg_id;
$created_by_array=array();
while(($row=mysqli_fetch_array($result))!=false)
{
$e_id=$row[0];	
$task_id=$row[1];
$task_name=$row[2];									
$client_id=$row[3];
$priority=$row[4];
$start_date=$row[5];
$target_date=$row[6];
$status=$row[7]; 
$created_dt=$row[8];
$created_by=$row[9];
$updated_dt=$row[10];
$updated_by=$row[11];
$updated_ip=$row[12];		
$client_name=$row[13];
$staff_id=$row[14];	
if($created_by_array[$created_by]=='')
{
$mResult1=memberProfile($created_by, '');  
$created_by_array[$created_by]=$mResult1[1]?$mResult1[1]:$created_by;
}
$created_by=$created_by_array[$created_by];
			 			
//////////////////////SUB TASK ONLY/////////////////////////////////
$staff_id='';
$emp_sub_job_list=array(); 
$sub_job_list='';
$sql_check2="SELECT staff_id, sub_task_id, sub_task_name  FROM t_task_sub_allocation WHERE del=1 AND task_id='".$e_id."' ORDER BY id ASC"; 
$result_check2=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_check2);
while(($rows_cat = mysqli_fetch_array($result_check2))!=false)
{
$staff_id.=$rows_cat[0].',';

$t_empid=$rows_cat[0];
$sub_task_id=$rows_cat[1];
$sub_task_name=$rows_cat[2];
$sub_job_list.=$sub_task_id.' : '.stripslashes($sub_task_name).'<br>';
$temp_sj_id=str_replace($task_id,'',$sub_task_id);
$employee_list_temp=array();
$employee_list_temp=explode(',',$t_empid);
foreach($employee_list_temp as $teid)
$emp_sub_job_list[$teid].= $temp_sj_id.','; 
}
//////////////////////SUB TASK ONLY/////////////////////////////////
			  
if($created_dt!='0000-00-00 00:00:00' && $created_dt)
$created_dt=date('d-m-Y',strtotime($created_dt));
else
$created_dt=''; 
$created_dt_display=date('d F Y',strtotime($created_dt));

$employee_list=array();
$employee_list=explode(',',$staff_id);
$employee_search_str='';
foreach($employee_list as $eid)
$employee_search_str.=" staff_id='$eid' OR";
if($employee_search_str)$employee_search_str=" AND (".substr($employee_search_str,0,-2).")";
			
			

if($priority=="High")
$priority_display='<span style="color:#E02700;" >'.substr($priority,0,1).'</span>';
else if($priority=="Medium")
$priority_display='<span style="color:#F07007;" >'.substr($priority,0,1).'</span>';
else
$priority_display='<span style="color:#327393;" >'.substr($priority,0,1).'</span>';

if($start_date==$target_date)
$temp_task_date=date('d-m-Y',strtotime($start_date));
else
$temp_task_date=date('d-m-Y',strtotime($start_date)).' to '.date('d-m-Y',strtotime($target_date));
$diff = abs(strtotime($target_date) - strtotime($start_date)); 
$days = floor(($diff/(60*60*24))); 
if($days>0)
$temp_task_date.=' | '.($days+1).' days';
else
$temp_task_date.=' | 1 day';

   
$st_staff_id="";
if($employee_search_str)
{
$sql_check3="SELECT * FROM staff_profile_tb WHERE del=1 $employee_search_str ORDER BY staff_id ASC";	
$mResult=memberProfile('', $sql_check3);  
foreach($mResult as $task_staff_id => $task_employee_name)
{    
$sql_check4="SELECT id FROM t_task_sub_allocation WHERE del=1 AND task_id='".$e_id."' AND (staff_id='$task_staff_id' OR staff_id LIKE '$task_staff_id,%' OR staff_id LIKE '%,$task_staff_id' OR staff_id LIKE '%,$task_staff_id,%') ";  
$total_subtask=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_check4))+0;  

$sql_check4="SELECT DISTINCT B.sub_task_id FROM t_task_tb AS B INNER JOIN   staff_profile_tb AS A ON A.staff_id = B.staff_id WHERE B.del=1 AND  A.del=1 AND B.task_id='$e_id' AND B.staff_id='$task_staff_id' AND B.task_status=1 AND (B.task_approve='W' OR  B.task_approve='AP')";  
$completed_subtask=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_check4))+0;	

$sql_check4="SELECT DISTINCT B.sub_task_id FROM t_task_tb AS B INNER JOIN   staff_profile_tb AS A ON A.staff_id = B.staff_id WHERE B.del=1 AND  A.del=1 AND B.task_id='$e_id' AND B.staff_id='$task_staff_id' AND B.task_status=1 AND B.task_approve='AP'";  
$approved_subtask=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_check4))+0; 

if($total_subtask<=$completed_subtask)
$completed_task_status='<span class="tc-status"  style="background-color:#AEFFAE;" title="Task Completed">&nbsp;C&nbsp;</span>&nbsp;';
else if($completed_subtask>0)
$completed_task_status='<span class="tc-status"  style="background-color:#FCC89C;" title="Task Partial Completed">&nbsp;P&nbsp;</span>&nbsp;';
else
$completed_task_status='<span class="tc-status"  style="background-color:#FF9595;" title="Yet Not Started">&nbsp;P&nbsp;</span>&nbsp;';

if($total_subtask<=$approved_subtask)
$completed_task_status.='<span class="tc-status"  style="background-color:#AEFFAE; border-radius:50%;" title="Task Approved">&nbsp;C&nbsp;</span>';
else if($approved_subtask>0 && $completed_subtask>$approved_subtask)
$completed_task_status.='<span class="tc-status"  style="background-color:#FCC89C; border-radius:50%;" title="Task Partial Approved">&nbsp;P&nbsp;</span>';
else
$completed_task_status.='<span class="tc-status"  style="background-color:#FF9595; border-radius:50%;" title="Yet Not Started">&nbsp;P&nbsp;</span>';

if($emp_sub_job_list[$task_staff_id])
$emp_sub_job_list[$task_staff_id]=' | '.substr($emp_sub_job_list[$task_staff_id],0,-1);
$st_staff_id.=$completed_task_status.'&nbsp; '.$task_employee_name.' <span class="task-status"> | '.$total_subtask.' | '.$completed_subtask.' | '.$approved_subtask.$emp_sub_job_list[$task_staff_id].'</span><br>'; 
} 
}
$status_main='';		      
if($status=="Open")
$status_main='<span  style="background-color: #AEFFAE;
border-color: #AEFFAE;font-size: 10px;color: #000; padding:2px;">'.$status.'</span>';
else  if($status=='Onhold')  
$status_main='<span  style="background-color: #FF9595;
border-color: #FF9595;font-size: 10px;color: #000; padding:2px;">'.$status.'</span>';
              
			

echo '
<div class="col-sm-12 books_details" id="'.$counter.'" > 
<a href="'.$url.'?id='.$e_id.''.$news_link_details.'" >
 <table class="table table-bordered">
							  <tr>
							  <td width="7%">'.($counter+1).'</td>  
							  <td width="30%"><span class="main_task_name">'.stripslashes($client_name).'</span><br>
							  <span class="task-status">'.$task_id.' : '.$task_name.'
							  <br>'.$temp_task_date.' | '.$priority_display.' | '.$created_by.' '.$status_main.'<br>'.substr($sub_job_list,0,-4).'</span></td>
                              <td width="30%" class="asso-emp">'.substr($st_staff_id,0,-4).'</td>  
							  <td width="10%"><a href="'.$url.'?id='.$e_id.''.$news_link_details.'" class="btn btn-sm btn-primary" ><i class="icon-pencil " ></i></a></td>
							  </tr>
							  </table>  
</a> 
</div>
';
$counter++;
}
}
else if($flag==2)
{
$approve_id=$_GET['approve_id'];
$tstatus=$_GET['tstatus'];
$task_remarks=$_GET['task_remarks']; 
$task_remarks=addslashes($task_remarks);
if(is_numeric($approve_id) && $approve_id && $tstatus)
{
$sql_query='UPDATE t_task_tb SET 
task_approve= "'.$tstatus.'", 
task_remarks= "'.$task_remarks.'", 
updated_by= "'.$a_username.'",
updated_ip= "'.$a_user_ip.'", 
updated_dt = "'.$a_user_dt.'" 
where id ="'.$approve_id.'"'; 
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
if($result)
{
$log_object=array($url_ref,'ST Review','Successful',$approve_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
if($result)
echo $tstatus.'^^^^^'.$task_remarks;
else
echo '';



}
}
if($flag==3)
{
 
$empid=$_GET['empid'];
$client_id=$_GET['client_id'];
$task_id=$_GET['task_id'];
$sub_task_id=$_GET['sub_task_id']; 
$empid=addslashes($empid);
$client_id=addslashes($client_id);
$task_id=addslashes($task_id);
$s_sub_task_id=addslashes($sub_task_id);
 
 
if($client_id)
{
$sql_client=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  t_client_master WHERE del=1 AND id="'.$client_id.'"');
$row_client=mysqli_fetch_array($sql_client); 
$client_name=$row_client['client_name'];
$client_name=stripslashes($client_name); 
}			
if($task_id && $s_sub_task_id)
{
$sql_task='SELECT A.task_name, A.task_id, B.sub_task_name, B.sub_task_id FROM  t_task_allocation AS A INNER JOIN t_task_sub_allocation AS B ON A.id=B.task_id WHERE A.del=1 AND A.id="'.$task_id.'" AND B.del=1 AND B.id="'.$sub_task_id.'" '; 
$result_task=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_task);
$row_task=mysqli_fetch_array($result_task); 
$task_name=$row_task[0];
$job_id=$row_task[1]; 
$sub_task_name=$row_task[2];
$sub_job_id=$row_task[3];
$task_name=stripslashes($task_name);  
$sub_task_name=stripslashes($sub_task_name); 
}
 
$final_results=' 
<p><strong>Task:</strong> '.$job_id.' : '.$task_name.'</p>
<p><strong>Sub Task:</strong> '.$sub_job_id.' : '.$sub_task_name.'</p> 
<p><strong>Client:</strong> '.$client_name.'</p> 
';
							
$emp_name_array=array();  
if($empid)
$s_empid_search=' AND staff_id="'.$empid.'" ';
$sql_task='SELECT * FROM  t_task_tb WHERE del=1  AND task_id="'.$task_id.'"  AND sub_task_id="'.$s_sub_task_id.'" AND client_id="'.$client_id.'"  '.$s_empid_search.'  ORDER BY  task_date ASC, created_dt ASC'; 
$result_task=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_task);
$counter=0;
while(($row_task=mysqli_fetch_array($result_task))!=false)
{
$task_date=$row_task['task_date'];
$sub_task_id=$row_task['sub_task_id'];
$task_details=$row_task['task_details'];
$no_hours=$row_task['no_hours'];
$task_client=$row_task['client_id'];
$task_status=$row_task['task_status'];
$task_approve=$row_task['task_approve'];
$task_remarks=$row_task['task_remarks']; 
$staff_id=$row_task['staff_id'];
if($task_date && $task_date!='0000-00-00')
$task_date='On <strong>'.date('d M Y',strtotime($task_date)).'</strong> ';
else
$task_date='';
$task_details=$task_details?stripslashes($task_details):'-';  
$task_remarks=$task_remarks?' | <strong>Remarks:</strong> '.stripslashes($task_remarks):'';  
 
 
$approve_status='';

$task_time='';
if(is_numeric($task_id))
{
if($task_status==1)
{
$task_status=' | Status: <strong>C</strong>';
if($task_approve=='AP')
$approve_status=' | Approve: <strong>A</strong>';
else if($task_approve=='NA')
$approve_status=' | Approve: <strong>R</strong>';
}
else
$task_status=' | Status: <strong>P</strong>';
}
else
$task_status='';
 
if(WORKING_COMMENTS==1) 
{
$task_status_details=$task_details.'<p style="font-size:10px; margin:0px; padding:0px; line-height:12px;">'.((WORKING_HOURS==1)?('W.Time: <strong>'.substr($no_hours,0,-3).'</strong>'.$task_status):substr($task_status,2)).$approve_status.$task_remarks.' </P>';
}
else
{
$task_status_details=substr($task_status,2).'<p style="font-size:10px; margin:0px; padding:0px; line-height:12px;">'.((WORKING_HOURS==1)?'W.Time: <strong>'.substr($no_hours,0,-3).'</strong>':'').$approve_status.$task_remarks.' </P>';
}
 

if($emp_name_array[$staff_id]==''){ 
$mResult=memberProfile($staff_id, '');  
$emp_name_array[$staff_id]=stripslashes($mResult[1]); 
}
if($counter%2==0)
$fcolor='background-color:#F4F4F4;';
else
$fcolor='';
$final_results.='<div style="padding: 3px 5px; '.$fcolor.'"><p style="margin:0px; font-size:12px;">'.$task_date.' by <strong>'.$emp_name_array[$staff_id].'</strong> : '.' '.$task_status_details.'</p></div>';
$counter++;							  
}
echo $final_results; 
}									 				
?>