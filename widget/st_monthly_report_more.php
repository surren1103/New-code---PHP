<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php'); 
include('task_config.php');
$a_username=$_SESSION['empusername_login'];
$email_postion_search_str=getMemberCurrent($a_username);
$flag=$_GET['flag']; 
if($flag==1)
{ 
$empid=$_GET['empid'];
$task_date=$_GET['task_date']; 
$billed=$_GET['billed']; 
$empid=addslashes($empid);
$task_date=addslashes($task_date); 
$billed=addslashes($billed); 
if($task_date) 
{
$search_string.=" AND task_date='".date('Y-m-d',$task_date)."'";
$date_search_label=" <strong>Date:</strong> ".date('d M Y',$task_date); 
}
if($billed==1)
{
$search_string.='AND client_id!=0';
$date_search_label.='<br><strong>Type:</strong> Billed';
}
else if($billed==2)
{
$search_string.='AND client_id=0'; 
$date_search_label.='<br><strong>Type:</strong> Unbilled';
}
						 
 
$client_name_array=array();  
if($empid){
     $sql_emp=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT staff_name FROM staff_profile_tb WHERE del=1 AND staff_id="'.$empid.'"'); 
 $row_emp=mysqli_fetch_array($sql_emp); 
 $member_name=$row_emp[0];
 $member_name=stripslashes($member_name);
  
} 
$final_results='<p><strong>Employee:</strong> '.$member_name.'</p> 
<p>'.$date_search_label.'</p>
<table class="table table-bordered"  >
                            <thead>
                              <tr>
							    <th >#</th> 
								<th >Date</th>  
								<th >Task'.((WORKING_COMMENTS==1)?'/<br>Remarks':'').'</th>
								'.((WORKING_HOURS==1)?'<th >No. of Hours</th>':'').'
								<th >Status</th>
								<th >Aproved</th> 
                              </tr>
                            </thead>
                            <tbody>';
							
$sub_task_name_array=array();
 
$sql_task='SELECT * FROM  t_task_tb WHERE del=1 AND staff_id="'.$empid.'" '.$search_string.'  ORDER BY client_id ASC, sub_task_id ASC'; 
 
$result_task=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_task);
$counter=1;
while(($row_task=mysqli_fetch_array($result_task))!=false)
{
$task_date=$row_task['task_date'];
$sub_task_id=$row_task['sub_task_id'];
$task_id=$row_task['task_id'];
$task_details=$row_task['task_details'];
$no_hours=$row_task['no_hours'];
$task_client=$row_task['client_id'];
$task_status=$row_task['task_status'];
$task_approve=$row_task['task_approve'];
$task_remarks=$row_task['task_remarks'];
$task_remarks=$task_remarks?'<br><strong>Remarks:</strong> '.stripslashes($task_remarks):'';  
if($task_date && $task_date!='0000-00-00')
$task_date=date('d-m-Y',strtotime($task_date));
else
$task_date='';
$task_details=stripslashes($task_details);  
 
$sub_task_name='';
if($client_name_array[$task_client]=='')
{
$sql_client=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  t_client_master WHERE del=1 AND id="'.$task_client.'"');
$row_client=mysqli_fetch_array($sql_client); 
$client_name=$row_client['client_name'];
$client_name=stripslashes($client_name); 
$client_name_array[$task_client]=$client_name;
}
$client_name_label='';
if($client_name_array[$task_client])
$client_name_label='<br><span style="font-size:10px;"><strong>C:</strong>'.$client_name_array[$task_client].'</span>';
 
if($sub_task_id && is_numeric($task_id))
{ 
$sql_stask=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.sub_task_name, A.sub_task_id, B.task_id, B.task_name  FROM  t_task_sub_allocation AS A INNER JOIN t_task_tb AS B ON A.task_id=B.id  WHERE A.del=1 AND A.id="'.$sub_task_id.'" ');
if(mysqli_num_rows($sql_stask)>0)
{
$row_stask= mysqli_fetch_array($sql_stask);
$sub_task_name=$row_stask[0];
$sub_job_id=$row_stask[1];

$main_job_id=$row_stask[2];
$main_job_name=$row_stask[3];
$client_id=$row_stask[4];
$sub_task_name=stripslashes($sub_task_name);  
$sub_task_name='<span style="font-size:10px;"><strong>'.$main_job_id.':</strong> '.$main_job_name.'</span><br><strong>'.$sub_job_id.': '.$sub_task_name.'</strong>';
} 
}
else if($sub_task_id)
{ 
$sql_stask=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT title FROM  t_project_misc WHERE del=1 AND id="'.$sub_task_id.'" ');
if(mysqli_num_rows($sql_stask)>0)
{
$row_stask= mysqli_fetch_array($sql_stask);
$sub_task_name=$row_stask[0];
$sub_task_name=stripslashes($sub_task_name);
$sub_task_name='<strong>'.$sub_task_name.'</strong>';
}
}
$sub_task_name.=$client_name_label;
$approve_status='';
if(is_numeric($task_id))
{
if($task_status==1)
{
$task_status='Completed';
if($task_approve=='AP')
$approve_status='Approved';
else if($task_approve=='NA')
$approve_status='Rejected';
}
else
$task_status='Pending';
}
else 
$task_status='';  

if($sub_task_name && $task_details && WORKING_COMMENTS==1)
$sub_task_name=$sub_task_name.'<br>'.$task_details;
else if($sub_task_name=='' && $task_details && WORKING_COMMENTS==1)
$sub_task_name=$task_details;
else if($sub_task_name)
$sub_task_name=$sub_task_name;
if($sub_task_name=='')
$sub_task_name='-';
if($task_client==0)
$bg_color="bgcolor='#FEE2E8'";
else
$bg_color="";

$final_results.='<tr '.$bg_color.'>
			<td >'.$counter.'</td> 
			<td >'.$task_date.'</td> 
			<td >'.$sub_task_name.'</td>
			'.((WORKING_HOURS==1)?'<td >'.substr($no_hours,0,-3).'</td>':'').'			
			<td class="text-center" style="font-size:18px;">'.substr($task_status,0,1).'</td>
			<td class="text-center"><span  style="font-size:18px;">'.substr($approve_status,0,1).'</span>'.$task_remarks.'</td> 
		  </tr>';
$counter++;							  
}

$final_results.='</tbody></table>';
echo $final_results;


							  
							   

}
 
	
									 				
?>