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
$flag=$_GET['flag']; 
if($flag==1)
{ 
$empid=$_GET['empid'];
$client_id=$_GET['client_id'];
$task_id=$_GET['task_id'];
$from_date=$_GET['from_date'];
$to_date=$_GET['to_date'];
$empid=addslashes($empid);
$client_id=addslashes($client_id);
$task_id=addslashes($task_id);
if($from_date) 
{
$search_string.=" AND task_date>='".date('Y-m-d',strtotime($from_date))."'";
$date_search_label=" <strong>From:</strong> ".$from_date; 
}
if($to_date) 
{ 
$search_string.=" AND task_date<='".date('Y-m-d',strtotime($to_date))."'";
$date_search_label.=" <strong>To:</strong> ".$to_date;
} 
$client_name='';
$task_name=''; 
if($client_id)
{
$sql_client=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  t_client_master WHERE del=1 AND id="'.$client_id.'"');
$row_client=mysqli_fetch_array($sql_client); 
$client_name=$row_client['client_name'];
$client_name=stripslashes($client_name); 
}			
if($task_id)
{
$sql_task='SELECT task_name FROM  t_task_allocation WHERE del=1 AND id="'.$task_id.'" '; 
$result_task=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_task);
$row_task=mysqli_fetch_array($result_task); 
$task_name=$row_task['task_name'];
if($task_name)
$task_name=stripslashes($task_name);
else
$task_name=stripslashes($task_id);
}
if($date_search_label)$date_search_label='<p>'.trim($date_search_label).'</p>';
if($client_name)$client_name='<p><strong>Client:</strong> '.$client_name.'</p>';

if($empid){
 $sql_emp=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT staff_name FROM staff_profile_tb WHERE del=1 AND staff_id="'.$empid.'"'); 
 $row_emp=mysqli_fetch_array($sql_emp); 
 $member_name=$row_emp[0];
 $member_name=stripslashes($member_name);
}

$final_results='<p><strong>Staff:</strong> '.$member_name.'</p>'.$client_name.'<p><strong>Task:</strong> '.$task_name.'</p>
'.$date_search_label.'
  <table class="table table-bordered"  >
                            <thead>
                              <tr>
							    <th >#</th> 
								<th >Date</th> 
								<th >Subtask / Remarks</th>
								<th >No. of Hours</th>
								<th >Status</th>
								<th >Aproved</th> 
                              </tr>
                            </thead>
                            <tbody>';
							
$sub_task_name_array=array();
$client_search='';
if($client_id>0) $client_search=' AND client_id="'.$client_id.'" ';
$sql_task='SELECT * FROM  t_task_tb WHERE del=1 AND staff_id="'.$empid.'" AND task_id="'.$task_id.'" AND client_id="'.$client_id.'"  '.$search_string.' ORDER BY  task_date ASC, sub_task_id ASC'; 

$result_task=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_task);
$counter=1;
while(($row_task=mysqli_fetch_array($result_task))!=false)
{
$task_date=$row_task['task_date'];
$sub_task_id=$row_task['sub_task_id'];
$task_details=$row_task['task_details'];
$no_hours=$row_task['no_hours'];
$task_client=$row_task['client_id'];
$task_status=$row_task['task_status'];
$task_approve=$row_task['task_approve'];
if($task_date && $task_date!='0000-00-00')
$task_date=date('d-m-Y',strtotime($task_date));
else
$task_date='';
$task_details=stripslashes($task_details);  
 
$sub_task_name='';
if($sub_task_id && is_numeric($task_id))
{
if($sub_task_name_array[$sub_task_id]=='')
{ 
$sql_stask=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT sub_task_name FROM  t_task_sub_allocation WHERE del=1 AND id="'.$sub_task_id.'" ');
$row_stask= mysqli_fetch_array($sql_stask);
$sub_task_name=$row_stask[0];
$sub_task_name=stripslashes($sub_task_name);
$sub_task_name_array[$sub_task_id]=$sub_task_name;
} 
$sub_task_name=$sub_task_name_array[$sub_task_id];
}
else if($sub_task_id)
{
if($sub_task_name_array[$sub_task_id]=='')
{ 
$sql_stask=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT title FROM  t_project_misc WHERE del=1 AND id="'.$sub_task_id.'" ');
$row_stask= mysqli_fetch_array($sql_stask);
$sub_task_name=$row_stask[0];
$sub_task_name=stripslashes($sub_task_name);
$sub_task_name_array[$sub_task_id]=$sub_task_name;
} 
$sub_task_name=$sub_task_name_array[$sub_task_id];
}
else
{ 
$sub_task_name='';//$task_name;
}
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
{
$task_status='';
if($task_client>0)
{
$sql_client=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  t_client_master WHERE del=1 AND id="'.$task_client.'"');
$row_client=mysqli_fetch_array($sql_client); 
$client_name=$row_client['client_name'];
$m_client_name=' - '.stripslashes($client_name); 
}
}
if($sub_task_name && $task_details)
$sub_task_name='<strong>'.$sub_task_name.'</strong> - '.$task_details;
else if($sub_task_name=='' && $task_details)
$sub_task_name=$task_details;
else if($sub_task_name)
$sub_task_name='<strong>'.$sub_task_name.'</strong>';
if($sub_task_name=='')
$sub_task_name='-';
$final_results.='<tr>
			<td >'.$counter.'</td> 
			<td >'.$task_date.'</td> 
			<td >'.$sub_task_name.'</td>
			<td >'.substr($no_hours,0,-3).'</td>
			<td class="text-center" style="font-size:18px;">'.substr($task_status,0,1).'</td>
			<td class="text-center" style="font-size:18px;">'.substr($approve_status,0,1).'</td> 
		  </tr>';
$counter++;							  
}

$final_results.='</tbody></table>';
echo $final_results;


							  
							   

}
 
	
									 				
?>