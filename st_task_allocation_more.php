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

 
$memresult=memberString($email_postion_search_str, $a_username, date('Y-m-d'));
$member_name_filter_str=$memresult[0];
$member_name_filter_str1=$memresult[1];

if($_SERVER['REQUEST_METHOD']=='GET')
{
$client_id=$_GET['client_id'];
$ref_task_id=$_GET['task_id'];
$flag=$_GET['flag'];
if($flag==1){
					
	$task='<select name="task_id_ref" id="task_id_ref" class="form-control" required onchange="CallTaskDetails()">
	<option value="Add_New_Task" style="background-color:#FFFFFF;">Add New Task</option>';
	if($client_id && is_numeric($client_id)){									
	  $sql_section='SELECT id,task_name,status FROM  t_task_allocation WHERE del=1 AND client_id="'.$client_id.'" AND status="Open" '.$member_name_filter_str.' ORDER BY start_date ASC '; 
      $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	  $row_count= mysqli_num_rows($result_section);
	  $counter=0;
		  while(($row_section=mysqli_fetch_array($result_section))!=false)
	   {			
			$task_sid=$row_section['id'];
			$task_title=$row_section['task_name'];
			$task_status=$row_section['status'];
			if($task_status=='Open') 
			$bgcolor="style='background-color:#BDFDC2;'";
			else 
			$bgcolor="style='background-color:#FFFFFF;'";
			$task.='<option '.$bgcolor.' value='.$task_sid.' >'.$task_title.'</option>';
			$counter++;
	   }
		}	
		$task.='</select> ';
echo  $counter."^^^^^".$task;
 



}else if($flag==2)
{	 
if($ref_task_id=='Add_New_Task' || (!is_numeric($ref_task_id) && $ref_task_id) || $ref_task_id=='')
{
$sql_query="SELECT task_id  FROM t_task_allocation WHERE del=1 ORDER BY substr(task_id,3)+0 DESC LIMIT 0,1"; 
$results=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
$rows=mysqli_fetch_array($results);
$task_id=$rows[0];
$task_id=substr($task_id,2);
$task_id++; 
if($task_id==0)$task_id=1;

 
$task_id=JOB_ID.str_pad($task_id,2,'0',STR_PAD_LEFT);

$employee_assign_details=array();
$employee_details='<select name="staff_id[]" id="staff_id" multiple="multiple" class="form-control" required onchange="call_assign_employee(\'\')" > ';					    
$sql_section='SELECT * FROM  staff_profile_tb WHERE del=1  '.$member_name_filter_str1.' ORDER BY staff_id ASC';	
$mResult=memberProfile('', $sql_section);  
foreach($mResult as $member_id => $member_name)
{			 
	$employee_details.=" <option value='$member_id'>$member_name</option>";
	$employee_assign_details[]=$member_id."___".$member_name;
}   
$employee_details.='</select><textarea id="hd_employee_list" style="display:none;">'.htmlentities(implode('_____',$employee_assign_details), ENT_QUOTES).'</teatarea>';
    
$task_type_str=''; 
$task_rtype_str='';
$sql_tt=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, title, t_type  FROM  t_task_type WHERE del=1 ORDER BY t_order ASC'); 
while(($row_tt=mysqli_fetch_array($sql_tt))!=false)
{			
$tt_id=$row_tt['id']; 
$tt_title=$row_tt['title']; 
$tt_type=$row_tt['t_type'];
if($tt_type=='worktype')
$task_type_str.='<option value="'.$tt_id.'">'.$tt_title.'</option>';
else if($tt_type=='report')
$task_rtype_str.='<option value="'.$tt_id.'">'.$tt_title.'</option>';   
}
    
$sub_task_details.='<table class="table table-hover" id="sample_1">
                            <thead>
                               <tr> 
							 <th style="background-color:#CCC;">#</th>
                                <th style="background-color:#CCC;">Sub Task  & Description</th>
								<th style="background-color:#CCC;">&nbsp;</th>
                                <th style="background-color:#DDD;">Start Date</th>
								<th style="background-color:#EEE;">Target Date</th> 
								<th style="background-color:#DDD;">Type</th>  
								<th style="background-color:#DDD;">Report</th> 
								<th style="background-color:#DDD;">Assign To</th> 
                               	<th style="background-color:#DDD;">&nbsp;</th> 
                              </tr>
                            </thead>
                            <tbody>
                              <tr class="odd gradeX">
                                 <td><input class="form-control" name="sub_task_id[]" id="sub_task_id[]" type="hidden" value="'.$task_id.'A" ><span id="sub_task_id_0">'.$task_id.'A</span></td>
                                <td> <input class="form-control" name="sub_task[]" id="sub_task_0" type="text" size="50"  required  ></td>
								<td><a data-toggle="modal" href="#myModal2"  style="color:#0000CC; text-decoration:underline;" onclick="call_subtaskdetails(0)">Details</a>
								<textarea   id="subtask_description_0" name="subtask_description[]" style="display:none;" ></textarea> </td>
                                <td><input name="from_date[]" id="from_date_0" type="text" class="form-control dtcalendar" onChange="changedaterange(\'0\',\'from\')" required   autocomplete="off"></td>
								<td><input name="to_date[]" id="to_date_0" type="text" class="form-control dtcalendar" onChange="changedaterange(\'0\',\'to\')" required  autocomplete="off" ></td>
                                
                                <td><select class="form-control " id="stask_type_0" name="stask_type[]" style="width:80px;">'.$task_type_str.'</select></td>
                                
                                <td><select class="form-control " id="stask_report_0" name="stask_report[]" style="width:80px;">'.$task_rtype_str.'</select></td>
                                
								<td id="assign_0"><select name="emp_assign_0[]" id="emp_assign_0"  multiple="multiple"   class="form-control"></select></td>
                                <td><input name="button" id="button_1" type="button" class="btn btn-info" onClick="call_add_rows()" value="+" /></td>
                              </tr>
                            
							  </tbody>
							  </table>';
							  
echo "^^^^^".$task_id."^^^^^".date('d-m-Y')." 09:00^^^^^".date('d-m-Y')." 16:00^^^^^High^^^^^".$employee_details."^^^^^".$sub_task_details."^^^^^";
}
else
{ 
 
	   $create_updated_details='';
	   $sql_section='SELECT id, task_name, task_id, start_date, target_date, priority, staff_id, created_dt, created_by FROM  t_task_allocation WHERE del=1 AND id="'.$ref_task_id.'" '; 
       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	   $row_section=mysqli_fetch_array($result_section); 
	   $task_name=$row_section['task_name'];
	   $task_id=$row_section['task_id'];
	   $task_start_date=$row_section['start_date'];
	   $task_target_date=$row_section['target_date'];
	   $task_priority=$row_section['priority'];
	   $staff_id=$row_section['staff_id'];
	   
	   $t_created_dt=$row_section['created_dt'];
	   $t_created_by=$row_section['created_by'];
	   
	    if($task_start_date && $task_start_date!='0000-00-00 00:00:00')
	  	$task_start_date=date('d-m-Y H:i',strtotime($task_start_date));
		else 
		$task_start_date='';
		
		if($task_target_date && $task_target_date!='0000-00-00 00:00:00')
	  	$task_target_date=date('d-m-Y H:i',strtotime($task_target_date));
		else 
		$task_target_date='';
		 
		$task_name=addslashes($task_name);
		$task_id=addslashes($task_id); 
		$task_priority=addslashes($task_priority);	
		$emp_list=explode(',',$staff_id);
		
$employee_assign_details=array();
$employee_list_details=array();
$employee_details='<select name="staff_id[]" id="staff_id" multiple="multiple" class="form-control" required onchange="call_assign_employee(\'\')" > ';					  
$sql_section='SELECT * FROM  staff_profile_tb WHERE del=1  '.$member_name_filter_str1.' ORDER BY staff_id ASC';	
$mResult=memberProfile('', $sql_section);  
foreach($mResult as $member_id => $member_name)
{			 
	if(in_array($member_id,$emp_list)==true)
	{
	$employee_details.=" <option value='$member_id' selected>$member_name</option>";
	$employee_list_details[$member_id]=$member_name;
	}
	else
	$employee_details.=" <option value='$member_id'>$member_name</option>";
	$employee_assign_details[]=$member_id."___".$member_name;
}   
$employee_details.='</select>'; 
$assign_employee_list=array();	
if($mResult[$t_created_by]=='')
{
$mResult1=memberProfile($t_created_by, '');  
$mResult[$t_created_by]=$mResult1[1]?$mResult1[1]:$t_created_by; 
}
$create_updated_details='<strong style="color:#111;">'.$task_id.' :</strong><br>
Created on '.date('d-m-y h:i a',strtotime($t_created_dt)).' by '.$mResult[$t_created_by].'<br>';
$uresult=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT log_timestamp, log_username FROM log_tb WHERE (log_page="st_task_allocation.php" OR log_page="st_task_allocation")  AND log_operation="Update"  AND log_status="Successful" AND log_description="'.$ref_task_id.'" AND del=1 ORDER BY log_timestamp ASC');
while(($urow=mysqli_fetch_array($uresult))!=false)
{
$t_updated_dt=$urow[0];
$t_updated_by=$urow[1];
if($mResult[$t_updated_by]=='')
{
$mResult1=memberProfile($t_updated_by, '');  
$mResult[$t_updated_by]=$mResult1[1]?$mResult1[1]:$t_updated_by; 
}
$create_updated_details.='
Updated on '.date('d-m-y h:i a',strtotime($t_updated_dt)).' by '.$mResult[$t_updated_by].'<br>';
}
 
 
    
$task_type_str=''; 
$task_rtype_str='';
$task_type_array=array();
$task_rtype_array=array();
$sql_tt=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, title, t_type  FROM  t_task_type WHERE del=1 ORDER BY t_order ASC'); 
while(($row_tt=mysqli_fetch_array($sql_tt))!=false)
{			
$tt_id=$row_tt['id']; 
$tt_title=$row_tt['title']; 
$tt_type=$row_tt['t_type'];
if($tt_type=='worktype'){
$task_type_str.='<option value="'.$tt_id.'">'.$tt_title.'</option>';
$task_type_array[$tt_id]=$tt_title;
}
else if($tt_type=='report'){
$task_rtype_str.='<option value="'.$tt_id.'">'.$tt_title.'</option>';
$task_rtype_array[$tt_id]=$tt_title;
}  
}
          
		
		$div_sub='<table class="table table-hover" id="sample_1">
                            <thead>
                               <tr> 
							    <th style="background-color:#CCC;">#</th>
                                <th style="background-color:#CCC;">Sub Task  & Description</th>
								<th style="background-color:#CCC;">&nbsp;</th>
                                <th style="background-color:#DDD;">Start Date</th>
								<th style="background-color:#EEE;">Target Date</th> 
								<th style="background-color:#DDD;">Type</th> 
								<th style="background-color:#DDD;">Report</th> 
								<th style="background-color:#DDD;">Assign To</th> 
                               	<th style="background-color:#DDD;">&nbsp;</th> 
                              </tr>
                            </thead>
                            <tbody>';
	 $subtask_created=array();					
	 $sql_section='SELECT id,task_id,sub_task_name,start_date,target_date, staff_id,sub_task_id,sub_task_details, created_dt, created_by, task_type, report_type FROM t_task_sub_allocation WHERE del=1 AND task_id="'.$ref_task_id.'" ORDER BY id ASC '; 
      $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	  $row_count= mysqli_num_rows($result_section);
	  $counter=0;
	  if( $row_count>0){
		  while(($row_section=mysqli_fetch_array($result_section))!=false)
	   {
	        $sub_id=$row_section['id'];
			 $sub_tid=$row_section['task_id'];
			$sub_task_name=$row_section['sub_task_name'];
			$sub_start_date=$row_section['start_date'];
			$sub_end_date=$row_section['target_date'];
	        $sub_staff_id=$row_section['staff_id'];
	        $sub_task_id=$row_section['sub_task_id'];
	        $sub_task_details=$row_section['sub_task_details'];
            $sub_task_type=$row_section['task_type'];
            $sub_report_type=$row_section['report_type'];
		    $t_created_dt=$row_section['created_dt'];
		    $t_created_by=$row_section['created_by'];
			$sub_task_details=stripslashes($sub_task_details);
			if($sub_start_date && $sub_start_date!='0000-00-00 00:00:00')
			$sub_start_date=date('d-m-Y H:i',strtotime($sub_start_date));
			else 
			$sub_start_date='';
			
			if($sub_end_date && $sub_end_date!='0000-00-00 00:00:00')
			$sub_end_date=date('d-m-Y H:i',strtotime($sub_end_date));
			else 
			$sub_end_date='';
		 	
			$sub_task_name=addslashes($sub_task_name); 
			$sub_employee_list=array();
			$sub_employee_list=explode(',',$sub_staff_id);
			
			
			if($mResult[$t_created_by]=='')
			{
			$mResult1=memberProfile($t_created_by, '');  
			$mResult[$t_created_by]=$mResult1[1]?$mResult1[1]:$t_created_by; 
			}
			$create_updated_details.='<strong style="color:#111;">'.$sub_task_id.' :</strong><br> 
			Created on '.date('d-m-y h:i a',strtotime($t_created_dt)).' by '.$mResult[$t_created_by].'<br>';
			$uresult=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT log_timestamp, log_username FROM log_tb WHERE (log_page="st_task_allocation.php" OR log_page="st_task_allocation") AND log_operation="ST Update"  AND log_status="Successful" AND log_description="'.$sub_id.'" AND del=1 ORDER BY log_timestamp ASC');
			while(($urow=mysqli_fetch_array($uresult))!=false)
			{
			$t_updated_dt=$urow[0];
			$t_updated_by=$urow[1];
			if($mResult[$t_updated_by]=='')
			{
			$mResult1=memberProfile($t_updated_by, '');  
			$mResult[$t_updated_by]=$mResult1[1]?$mResult1[1]:$t_updated_by; 
			}
			$create_updated_details.='
			Updated on '.date('d-m-y h:i a',strtotime($t_updated_dt)).' by '.$mResult[$t_updated_by].'<br>';
			}


$sub_assign_emp=array();			
$sql_temp=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(staff_id) FROM t_task_tb WHERE del=1 AND task_id='$ref_task_id' AND sub_task_id='$sub_id'");
while(($row_temp=mysqli_fetch_array($sql_temp))!=false)
{
$sub_assign_emp[]=$row_temp[0];
}		
			
$sub_employee_details='<select name="emp_assign_'.$counter.'[]" id="emp_assign_'.$counter.'"  multiple="multiple"   class="form-control" onchange="call_assign_check('.$counter.')">';					  
foreach($employee_list_details as $emp_id => $emp_name)
{			 
	if(in_array($emp_id,$sub_employee_list)==true) 
	{
	$sub_employee_details.=" <option value='$emp_id' selected>$emp_name</option>"; 
	$assign_employee_list[]=$emp_id;
	}
	else
	$sub_employee_details.=" <option value='$emp_id'>$emp_name</option>"; 
}   
$sub_employee_details.='</select>'; 
$subassigndetails.='<input type="hidden" name="hd_emp_assign[]" id="hd_emp_assign_'.$counter.'" value="'.implode(',',$sub_assign_emp).'" />';
$btn='';
if($row_count==($counter+1))
$btn='<input name="button" id="button_'.($counter+1).'" type="button" class="btn btn-info" onClick="call_add_rows()" value="+" />';
              

$task_type_str1='';
foreach($task_type_array as $fid => $fname){
if($sub_task_type==$fid)
$task_type_str1.='<option value="'.$fid.'" selected>'.$fname.'</option>';
else
$task_type_str1.='<option value="'.$fid.'">'.$fname.'</option>';
}
              
$task_rtype_str1='';
foreach($task_rtype_array as $fid => $fname){
if($sub_report_type==$fid)
$task_rtype_str1.='<option value="'.$fid.'" selected>'.$fname.'</option>';
else
$task_rtype_str1.='<option value="'.$fid.'">'.$fname.'</option>';
}

$div_sub.='<tr class="odd gradeX"> 
 <td><input class="form-control" name="sub_task_id[]" id="sub_task_id[]" type="hidden" value="'.$sub_task_id.'" ><span id="sub_task_id_'.$counter.'">'.$sub_task_id.'</span></td>
<td> <input class="form-control" name="sub_task[]" id="sub_task_'.$counter.'" type="text" size="50"  value="'.$sub_task_name.'" > <input class="form-control" name="sub_taskid[]" id="sub_taskid_'.$counter.'" type="hidden" size="50" maxlength="100" value="'.$sub_id.'"  ></td>
<td><a data-toggle="modal" href="#myModal2"   style="color:#0000CC; text-decoration:underline;" onclick="call_subtaskdetails('.$counter.')">Details</a>
<textarea   name="subtask_description[]" id="subtask_description_'.$counter.'" style="display:none;" >'.htmlentities($sub_task_details, ENT_QUOTES).'</textarea></td>
<td><input name="from_date[]" id="from_date_'.$counter.'" type="text" class="form-control dtcalendar" onChange="changedaterange(\''.$counter.'\',\'from\')"   autocomplete="off" value="'.$sub_start_date.'"></td>
<td><input name="to_date[]" id="to_date_'.$counter.'" type="text" class="form-control dtcalendar" onChange="changedaterange(\''.$counter.'\',\'to\')"  autocomplete="off" value="'.$sub_end_date.'" ></td>
<td><select class="form-control " id="stask_type_'.$counter.'" name="stask_type[]" style="width:80px;">'.$task_type_str1.'</select></td>
<td><select class="form-control " id="stask_report_0" name="stask_report[]" style="width:80px;">'.$task_rtype_str1.'</select></td>
<td id="assign_'.$counter.'">'.$sub_employee_details.'</td>
<td>'.$btn.'</td>
</tr>';
					$counter++;		  
	  } }
	  else
	  {
	  $div_sub.=' <tr class="odd gradeX"> 
	   <td><input class="form-control" name="sub_task_id[]" id="sub_task_id[]" type="hidden" value="'.$task_id.'A" ><span id="sub_task_id_0">'.$task_id.'A</span></td>
	   <td><input class="form-control" name="sub_task[]" id="sub_task_0" type="text" size="50"  ></td>
								<td><a data-toggle="modal" href="#myModal2"  style="color:#0000CC; text-decoration:underline;" onclick="call_subtaskdetails(0)">Details</a>
								<textarea   id="subtask_description_0" name="subtask_description[]" style="display:none;" ></textarea></td>
                                <td><input name="from_date[]" id="from_date_0" type="text" class="form-control dtcalendar" onChange="changedaterange(\'0\',\'from\')"   autocomplete="off"></td>
								<td><input name="to_date[]" id="to_date_0" type="text" class="form-control dtcalendar" onChange="changedaterange(\'0\',\'to\')"  autocomplete="off" ></td>
                                <td><select class="form-control " id="stask_type_0" name="stask_type[]" style="width:80px;">'.$task_type_str.'</select></td>
                                <td><select class="form-control " id="stask_report_0" name="stask_report[]" style="width:80px;">'.$task_rtype_str.'</select></td>
								<td id="assign_0"><select name="emp_assign_0[]" id="emp_assign_0"  multiple="multiple"   class="form-control"></select></td>
                                <td><input name="button" id="button_1" type="button" class="btn btn-info" onClick="call_add_rows()" value="+" /></td>
                              </tr>';
	  }  
	  if(sizeof($assign_employee_list)>1)
	  $assign_employee_list=array_unique($assign_employee_list); 
	  
$sub_assign_emp=array();			
$sql_temp=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(staff_id) FROM t_task_tb WHERE del=1 AND task_id='$ref_task_id' ");
while(($row_temp=mysqli_fetch_array($sql_temp))!=false)
{
$sub_assign_emp[]=$row_temp[0];
}	
     
	  $div_sub.='</tbody>
	  </table><input type="hidden" id="hd_employee_list" name="hd_employee_list" value="'.implode(',',$sub_assign_emp).'" />'.$subassigndetails.'
	  </div>';
if($create_updated_details)
$create_updated_details='<header class="panel-heading"> Log </header> <div style="padding: 15px; font-size: 11px; color:#999;">'.$create_updated_details.'</div>';
echo $task_name."^^^^^".$task_id."^^^^^".$task_start_date."^^^^^".$task_target_date."^^^^^".$task_priority."^^^^^".$employee_details."^^^^^".$div_sub."^^^^^".$create_updated_details;
}
}
else if($flag==3)
{
$emplist_temp=$_REQUEST['emplist'];
$sdt=$_REQUEST['sdt'];
$tdt=$_REQUEST['tdt'];
$emplist=explode(',',$emplist_temp);
if($sdt)$sdt=date('Y-m-d H:i:s',strtotime($sdt));
if($tdt)$tdt=date('Y-m-d H:i:s',strtotime($tdt));
$available='<header class="panel-heading">  Availability </header> <div class="list-group"> <div class="col-sm-12">  ';
if($sdt && $tdt && sizeof($emplist)>0 && $emplist_temp)
{
$available.='<table class="table table-hover" >
<thead><tr>
<th>Employee</th>
<th class="text-center">Committed</th>
</tr>
</thead><tbody>';
foreach($emplist as $emp_id)
{
if($emp_id)
{
$mResult=memberProfile($emp_id, ''); 
$member_id=$mResult[0];
$member_name=$mResult[1];
$member_name=stripslashes($member_name);
$employee_search=' AND (A.staff_id="'.$member_id.'" OR A.staff_id LIKE "'.$member_id.',%" OR A.staff_id LIKE "%,'.$member_id.'" OR A.staff_id LIKE "%,'.$member_id.',%" )'; 
$not_employee_search=' AND B.staff_id!="'.$member_id.'" AND B.staff_id NOT LIKE "'.$member_id.',%" AND B.staff_id NOT LIKE "%,'.$member_id.'" AND B.staff_id NOT LIKE "%,'.$member_id.',%" ';
$sql_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.id FROM t_task_sub_allocation AS A WHERE A.del=1 AND ((A.start_date<="'.$sdt.'" AND A.target_date>="'.$tdt.'") OR (A.start_date>="'.$sdt.'" AND A.target_date<="'.$tdt.'") OR (A.start_date>="'.$sdt.'" AND A.target_date>="'.$tdt.'"))  AND A.start_date !="0000-00-00"  AND A.target_date !="0000-00-00" '.$employee_search); 
$subtask_count=mysqli_num_rows($sql_check);
/*
//////////////////////////////////////////////////////////////////////////
//////////////////////Main Task Details///////////////////////////////////
//////////////////////////////////////////////////////////////////////////	
$sql_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT Distinct(A.id) FROM t_task_allocation AS A INNER JOIN t_task_sub_allocation AS B ON A.id=B.task_id  WHERE A.del=1 AND B.del=1 AND ((A.start_date>="'.$sdt.'" AND A.start_date<="'.$tdt.'") OR (A.target_date>="'.$sdt.'" AND A.target_date<="'.$tdt.'")) AND A.start_date !="0000-00-00"  AND A.target_date !="0000-00-00" '.$employee_search.$not_employee_search); 
$maintask_count=mysqli_num_rows($sql_check);
$total_task=$subtask_count+$maintask_count+0;
//////////////////////////////////////////////////////////////////////////
//////////////////////Main Task Details///////////////////////////////////
//////////////////////////////////////////////////////////////////////////	
*/
$total_task=$subtask_count+0;
if($total_task>0) 
$available.='<tr><td>'.$member_name.'</td><td style="color:#ff0000; text-align:center; font-weight:bold; font-size:16px;">'.$total_task.' </td></tr>'; 
else
$available.='<tr><td >'.$member_name.'</td><td style="color:#336600; text-align:center; font-weight:bold; font-size:16px;">0</td></tr>'; 								
}
}
$available.='</tbody></table>';
}
$available.='</div></div>';
echo $available;
}
}

?>