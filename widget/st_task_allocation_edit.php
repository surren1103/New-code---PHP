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

$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
$a_user_ip ="";
$a_user_os=""; 
$url_ref="st_task_allocation_edit.php";
$currentDate = date("Y-m-d");
///////////////Update Log////////////////
/*$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);*/

if($_SERVER['REQUEST_METHOD']=='POST')
{
 if($_POST['Submit']=='Save')
{
$employee=$_SESSION['empusername_login'];


$closed_status=$_POST['closed_status'];
$completed_date=$_POST['completed_date'];
$remarks=$_POST['remarks']; 
$hd_status=$_POST['hd_status']; 
$remarks=addslashes($remarks); 
if($completed_date)
$completed_date=date('Y-m-d',strtotime($completed_date));
$edit_row_id=$_POST['edit_row_id']; 
if($closed_status=='Open')
{
$completed_date='0000-00-00';
$remarks='';
}
 

 

$sql_query="Update t_task_allocation SET  
status='$closed_status',
closed_date='$completed_date',
remarks='$remarks',
updated_dt='$a_user_dt', 
updated_ip='$a_user_ip', 
updated_by='$a_username'
WHERE id='$edit_row_id' ";

$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
 
if($result)
{
if($hd_status!=$closed_status)
{
if($closed_status=='Open')
$completed_date=date('Y-m-d'); 
$sql="INSERT INTO t_task_allocation_status( task_id, status, closed_date, remarks, created_dt, created_ip, created_by) VALUES ( '$edit_row_id',  '$closed_status', '$completed_date', '$remarks',   '$a_user_dt', '$a_user_ip', '$a_username')"; 
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
}

$report3='<br><div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Successful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report3='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,$opt,'Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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
$return_date=date('d-m-Y');	
$depart_date=date('d-m-Y');




}
else
{ 

$return_date=date('d-m-Y');	
$depart_date=date('d-m-Y');
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

if($_SERVER['REQUEST_METHOD']=='POST')
$ref_doc_search=$_POST['search']; 
else
{
if($_REQUEST['d_month'] && is_string($_REQUEST['d_month']))
$ref_doc_month=$_REQUEST['d_month'];
if($_REQUEST['d_year'] && is_numeric($_REQUEST['d_year']))
$ref_doc_year=$_REQUEST['d_year'];
$ref_search_support=$_REQUEST['search_support'];
if($_REQUEST['sclient'] && is_numeric($_REQUEST['sclient']))
$ref_sclient=$_REQUEST['sclient'];


}
$memresult=memberString($email_postion_search_str, $a_username, date('Y-m-d'));
$member_name_filter_str=$memresult[0];
$member_name_filter_str1=$memresult[1];

function CalculateTaskDays($task_start_date,$task_target_date,$task_date_ref)
{
 		
$days=0;
$diff=0;
if($task_start_date && $task_start_date!='0000-00-00')
$task_start_date=date('d-m-Y',strtotime($task_start_date));
else $task_start_date='';
if($task_target_date && $task_target_date!='0000-00-00')
$task_target_date=date('d-m-Y',strtotime($task_target_date));
else  $task_target_date=''; 

 


if($task_target_date)
{	  
if(strtotime($task_target_date) >= strtotime($task_date_ref))
{ 
$diff = abs(strtotime($task_target_date) - strtotime($task_date_ref)); 
$days = floor(($diff/(60*60*24))); 
if($days>1)	$sstr='s';	else $sstr='';
if($days==0)
$task_days="<span style='color:#DB860D; white-space:nowrap; font-size:10px;'>Last day</span>";
else
$task_days="<span style='color:#008000; white-space:nowrap; font-size:10px;'>".$days." day".$sstr." remain</span>";
}
else
{ 
$diff = abs(strtotime($task_date_ref) - strtotime($task_target_date)); 
$days = floor(($diff/(60*60*24))); 
if($days>1)	$sstr='s';	else $sstr='';
$task_days="<span style='color:#ff0000; white-space:nowrap; font-size:10px;'>OD by ".$days." day".$sstr."</span>";
} 
} 
return $task_days;
}

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP  echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>
<link href="assets/texteditor/rte_style.css" rel="stylesheet">
 <style>.table {margin-bottom:0px; table-layout: fixed;  }
.table td { overflow:ellipsis; }
.main_task_name{font-size:12px; font-weight:bold; color:#666666; } 
.task_time_status{ font-size:12px; color: #333;}
tr.even { background:#F4F4F4 } 
.task-status{font-size:11px; color:#666666; }  
.tc-status{ color:#000; font-size:10px;  padding:2px; margin:2px; border-radius: 25%;}
.asso-emp{ line-height: 21px!important; font-size: 12px; }
</style>  </head> 
  <body> 
  <section id="container" class="">
      <!--header start-->
      <?PHP   require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->      
         <?PHP   require('sidebar.php'); ?>      
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		     <?PHP   echo $breadcrumb_details ;	?>			 
              <div class="row">
	  
	 		<?PHP 			  
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.'<aside class="profile-info col-lg-9">';
			  else
			  echo '<aside class="profile-info col-lg-12">';
			   ?>
		<aside class="profile-info col-lg-9">
		 
			   
                  <div class="col-lg-12">
				  
		<?PHP  if(($_REQUEST['id']!='' || $edit_row_id!='') && $ref_doc_search=='' )
		  {
		 
			if($_REQUEST['id'])	
		    $edit_row_id=$_REQUEST['id'];
			
		   $sql='SELECT *  FROM t_task_allocation WHERE del=1  AND id="'.$edit_row_id.'"   '.$member_name_filter_str;
		  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
		  $counter=0;
		  if(mysqli_num_rows($result)>0)
		  {
		   $row=mysqli_fetch_array($result);
		   $e_id=$row['id'];	
		   $task_id=$row['task_id'];
		   $task_name=$row['task_name'];									
		   $sclient_id=$row['client_id'];
		   $priority=$row['priority'];
		   $start_date=$row['start_date'];
		   $target_date=$row['target_date'];
		   $status=$row['status'];	
		   $staff_id=$row['staff_id'];	
		   
		   	//////////////////////SUB TASK ONLY/////////////////////////////////
		    $staff_id=''; 
			$sql_check2="SELECT staff_id FROM t_task_sub_allocation WHERE del=1 AND task_id='".$e_id."' ORDER BY id ASC"; 
		    $result_check2=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_check2);
		    $rows_cat = mysqli_fetch_array($result_check2);
			$staff_id.=$rows_cat[0].',';
			//////////////////////SUB TASK ONLY/////////////////////////////////
			
		 
		 
		   $task_staff_id=explode(',',$staff_id);
		   $task_staff_id=array_unique($task_staff_id);
		   
		   $closed_date=$row['closed_date'];
		   $task_remarks=$row['remarks'];
		   	  
		   $created_dt=$row['created_dt'];
	       $created_by=$row['created_by'];
           $updated_dt=$row['updated_dt'];
           $updated_by=$row['updated_by'];
           $updated_ip=$row['updated_ip'];	
		   
		    if($status=="Open") 
			{
			$closed_date='';
		    $task_remarks='';
			}
			
				  	  
		   if($created_dt!='0000-00-00 00:00:00' && $created_dt)
		   $created_dt=date('d-m-Y',strtotime($created_dt));
		   else
		   $created_dt='';
		   
		   if($start_date!='0000-00-00 00:00:00' && $start_date)
		   $start_date=date('d-m-Y h:i a',strtotime($start_date));
		   else
		   $start_date='';
		   
		   if($target_date!='0000-00-00 00:00:00' && $target_date)
		   $target_date=date('d-m-Y h:i a',strtotime($target_date));
		   else
		   $target_date='';
		   
		   	if($closed_date!='0000-00-00' && $closed_date)
		   $closed_date=date('d-m-Y',strtotime($closed_date));
		   else
		   $closed_date='';
		   $task_remarks=stripslashes($task_remarks);
		   
		   
		     $sql_client='SELECT client_name,client_id  FROM t_client_master WHERE del=1  AND id="'.$sclient_id.'" '.$bs_postion_search_string.' ';
		     $result_client=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_client);
		     $row_client=mysqli_fetch_array($result_client);
			 $client_name=$row_client['client_name'];
			 $client_id=$row_client['client_id'];
			 
			 
			 $created_dt_display=date('d F Y',strtotime($created_dt));
			 
			 if($priority=="High")
			 $priority_display='<span style="color:#E02700;font-weight:bold" >'.$priority.'</span>';
			 else if($priority=="Medium")
			 $priority_display='<span style="color:#F07007;font-weight:bold" >'.$priority.'</span>';
			 else
			 $priority_display='<span style="color:#327393;font-weight:bold" >'.$priority.'</span>';
		 
			   if($status=="Open")
			 $status_display='<span  style="background-color: #AEFFAE;
border-color: #AEFFAE;font-size: 11px;color: #000; padding:2px;">'.$status.'</span>';
			 else 
			 $status_display='<span  style="background-color: #FF9595;
border-color: #FF9595;font-size: 11px;color: #000; padding:2px;">'.$status.'</span>';
			
		   
		   $mResult1=memberProfile($created_by, '');  
           $created_by=$mResult1[1]?$mResult1[1]:$created_by;
           $mResult1=memberProfile($updated_by, '');  
           $updated_by=$mResult1[1]?$mResult1[1]:$updated_by;
			
		    $updated_details='';
                  if($updated_dt && $updated_dt!='0000-00-00 00:00:00' && $updated_ip)
                  $updated_details=" | Last modified: <strong>".date('d-m-Y h:i:s a',strtotime($updated_dt))."</strong> by <strong>".$updated_by."</strong>";
		   
	
	

		  ?>    
			  <section class="panel">
                         
                          <div class="panel-body bio-graph-info">
						   <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP  echo $url ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>
								  
                              <h1><?PHP  echo   $task_id.'-'.$task_name ?> <sup><sup><?PHP echo $status_display ?></sup></sup></h1>
                              	  
                             
                              <div class="row">
						
                                  <div class="col-sm-12">
                                      <span><?PHP   echo  '<strong>'.$client_name.'</strong> by <strong>'.$created_by.'</strong> | '.$priority_display.' |  Created date: <strong>'.$created_dt.'</strong>'.$updated_details; ?></span>

                                  </div>
				
							 </div>
							
								
							
							
							  <div class="row">							
							  <div class="panel-body">							  
							    Start Date: <?PHP  echo stripslashes($start_date) ?>		  Target Date:  <?PHP  echo stripslashes($target_date) ?>				     
								</div>						
							
							
							  </div>
						
							  <div class="row">
							  <header class="panel-heading" >
                              No. of days left to complete the work: <?PHP  
							  
if($target_date && $closed_date && strtotime($target_date)==strtotime($closed_date))
{
$days="<span style='color:#009900;'><strong>TC</strong></span>";
}
else if($target_date && $closed_date && strtotime($target_date) > strtotime($closed_date))
{
$days=CalculateRemainingDays($closed_date,$target_date)+0; 
if($days==1)
$days="<span style='color:#009900;'>EC by ".$days." day</span>";
else
$days="<span style='color:#009900;'>EC by ".$days." days</span>"; 
}
else if($target_date)
{	
  /***************Caluculate remaining days****************/
if($closed_date)
$currentDate=$closed_date; 
if(strtotime($target_date) >= strtotime($currentDate))
{
$days=CalculateRemainingDays($target_date,$currentDate)+0;
if($days==0)
$days="<span style='color:#DB860D;'><strong>Last day</strong></span>";
else if($days==1)
$days="<span style='color:#336600;'><strong>".$days." day remain</strong></span>";
else 
$days="<span style='color:#336600;'><strong>".$days." days remain</strong></span>";
}
else
{
$days=CalculateRemainingDays($currentDate,$target_date)+0;
if($days==1)
$task_days="<span style='color:#ff0000;'><strong>OD by ".$days." day</strong></span>";
else
$days="<span style='color:#ff0000;'><strong>OD by ".$days." days</strong></span>";
}
}
  echo $days; ?>


                          </header>
							  <div class="panel-body"> <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post"    > 
							  
							  
					<?PHP if ($status=="Completed" || $status=="Cancelled") {   
								  $overall_task_details_text=' <header class="panel-heading" > Status:  '.$status.'</header>
								     <header class="panel-heading" > Date:  '.$closed_date.'</header>
								    <header class="panel-heading" > Remarks:  '.$task_remarks.'</header>';
									
						 	  }
							  else
							  { 
							  $ck1=$ck2=$ck3=$ck4='';
							  $pshidden='style="display:none;"';
							   if($status=="Cancelled") 
							   {$ck4="checked";$pshidden='';}
							   else if($status=="Completed") 
							   {$ck3="checked";$pshidden='';}
							   else  if($status=="Onhold") 
							   {$ck2="checked";$pshidden='';}
							   else 
							   $ck1="checked";
							  
							          $overall_task_details='<div class="form-group">
                                      <label class="control-label col-sm-2" for="inputSuccess">Status</label>
                                      <div class="col-sm-8"> 
									  
									  <label title="Open"> <input type="radio" name="closed_status" id="closed_status0"  value="Open" '.$ck1.' onclick="call_pstatus()"> Open</label>
									  <label title="Onhold"> <input type="radio" name="closed_status" id="closed_status1"  value="Onhold" '.$ck2.' onclick="call_pstatus()"> Onhold</label>
									  <label title="Completed"> <input type="radio" name="closed_status" id="closed_status2"  value="Completed" '.$ck3.' onclick="call_pstatus()"> Completed</label>
                                     <label title="Cancelled"> <input type="radio" name="closed_status" id="closed_status3"  value="Cancelled" '.$ck4.' onclick="call_pstatus()"> Cancelled</label>
                                      </div>
                                  </div>
 
									  <div class="form-group project-status" '.$pshidden.'>
                                          <label class="control-label col-sm-2" for="attachment">Date </label>
                                      <div class="col-sm-2">                         
                                             <input name="completed_date" id="completed_date" type="text" class="form-control calendar close_datepicker" value="'.$closed_date.'"  required autocomplete="off">
                                          </div>
                                      </div>
									   
							        <div class="form-group project-status" '.$pshidden.'>
                                          <label class="control-label col-sm-2" for="attachment">Remarks </label>
                                      <div class="col-sm-5">                         
                                              <textarea name="remarks"   id="remarks" class="form-control" >'.htmlentities($task_remarks, ENT_QUOTES).'</textarea>
                                          </div>
                                      </div>
									    
									  <div class="form-group">
                                          <div class="col-sm-offset-3 col-sm-3">
                                              <button class="btn btn-danger btn-lg btn-block" id="submit_button" name="Submit" type="submit" value="Save">Save</button>
                    						<input type="hidden" name="edit_row_id" id="edit_row_id" value="'.$e_id.'" /> 
											<input type="hidden" name="hd_status" id="hd_status"  value="'.$status.'" />
                                          </div>
                                      </div> 
									 <p class="text-danger"><strong>Note:</strong>  Once task updated, should not rollback.</p>'; 
									  
								  } ?> 
									 
							    <h3>Task Details</h3>
							  <div class="form-group">
                                          <div class="col-sm-12">
									  <table class="table table-bordered"  >
                            <thead>
                              <tr>  
                                <th width="150" >Task/Subtask</th>   
                                <th width="120">Staff</th>
				                <th width="180">No. of Hours</th> 
				                <th width="80">Status</th>  
				                <th width="100">Approved</th> 
				                <th width="100">Remarks</th> 
				                <th width="90">&nbsp;</th> 
                              </tr>
                            </thead>
                            <tbody>
							 
									   <?PHP 
			$counter=0;	
			$member_name_list=array();		
			$task_member_name_list=array();	
			/*
			//////////////////////////////////////////////////////////////////////////
			//////////////////////Main Task Details///////////////////////////////////
			//////////////////////////////////////////////////////////////////////////			    
			$ns_sql_select="SELECT B.staff_id , SEC_TO_TIME( SUM( TIME_TO_SEC(B.no_hours))) FROM t_task_allocation AS A INNER JOIN t_task_tb AS B ON A.id=B.task_id WHERE A.del=1 AND B.del=1 AND A.id='$e_id' AND B.task_id='$e_id' AND B.sub_task_id=''   GROUP BY B.staff_id ORDER BY B.staff_id ASC"; 			
			$ns_result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $ns_sql_select);
			if(mysqli_num_rows($ns_result_select)>0)
			{
			while(($row_select=mysqli_fetch_array($ns_result_select))!=false)
			{
			 $emp_id= $row_select[0];
			 $no_hours= $row_select[1];
			 $task_status_details='';
			 $task_approve_id='';
			 $task_member_name_list['t']=$emp_id;
			 $sql_comp=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id,task_approve FROM t_task_tb WHERE del=1 AND task_id='$e_id' AND sub_task_id='' AND staff_id='$emp_id' AND  task_status=1 AND task_approve!='NA'");
			 $sql_tcomp=mysqli_num_rows($sql_comp);
			if($sql_tcomp==1)
			 {
			 $status="C";
			 $status_title="Completed";
			 $bgcolor="bgcolor='#009900'";
			 $row_comp=mysqli_fetch_array($sql_comp); 
			 $approve_id=$row_comp['id'];
			 $task_approve=$row_comp['task_approve'];
			 if($overall_task_details_text=='')
			 {
			 if($task_approve!='AP')
			 {  
				 $task_status_details='
				<input type="radio" name="task_status['.$counter.']" id="task_status0_'.$counter.'" value="AP" checked> A
				<input type="radio" name="task_status['.$counter.']" id="task_status1_'.$counter.'" value="NA"> R 
				';
				 $task_approve_id='<button class="btn btn-danger" name="Submit" type="button" value="Save" onclick="call_approve('.$approve_id.','.$counter.')" >Update</button>';
				 $task_status_tile='';
			}
			else
			{
			  $task_status_details='A';
			  $task_status_tile='Approved';
			}
			}
			 }
			 else
			 {
			 $status="P";
			  $status_title="Pending";
			  $bgcolor="bgcolor='#FF0404'";
			 }
			 if($member_name_list[$emp_id]=='')
			 {
			 $sql_mem=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT staff_name FROM staff_profile_tb WHERE del=1 AND staff_id="'.$emp_id.'"');	
			 $row_mem=mysqli_fetch_array($sql_mem); 
			 $member_name=$row_mem['staff_name']; 
			 $member_name_list[$emp_id]=$member_name;
			 } 
			 
			 
			 echo '<tr class="odd gradeX"> 
			 <td>'.($counter+1).' </td>
			 <td nowrap>'.$member_name_list[$emp_id].' </td>
			 <td>'.$task_name.'</td>
			 <td >'.substr($no_hours,0,-3).'</td>
			 <td '.$bgcolor.' style="color:#fff; font-size:16px; padding: 4px 0px;" id="task_approve_id0_'.$counter.'" title="'.$status_title.'" class="text-center">'.$status.'</td>
			 <td nowrap id="task_approve_id1_'.$counter.'" title="'.$task_status_tile.'" class="text-center">'.$task_status_details.'</td>
			 <td id="task_approve_id2_'.$counter.'">'.$task_approve_id.'</td>
			 </tr>'; 
			 $counter++;
			}
			
			}			
			//////////////////////////////////////////////////////////////////////////
			//////////////////////Main Task Details///////////////////////////////////
			//////////////////////////////////////////////////////////////////////////	
			*/
			 				    
			
			
			 $sql_section='SELECT id, sub_task_name, sub_task_id, staff_id, start_date, target_date FROM  t_task_sub_allocation WHERE del=1 AND task_id="'.$e_id.'" ORDER BY  sub_task_id ASC '; 
		$subtaskcounter=1;	 
      $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section); 
	  if( mysqli_num_rows($result_section)>0){
	   while(($row_section=mysqli_fetch_array($result_section))!=false)
	   {
	        $sub_id=$row_section['id']; 
			$sub_task_name=$row_section['sub_task_name']; 
			$sub_task_id=$row_section['sub_task_id'];
	        $sub_staff_id=$row_section['staff_id'];   
			 $stask_start_date=$row_section['start_date'];
	  		 $stask_target_date=$row_section['target_date'];  
			 $task_current_date=date('Y-m-d'); 
			$sub_task_name=stripslashes($sub_task_name); 
			 
			 
			if($stask_start_date==$stask_target_date)
			$actual_days=date('d-m-Y h:i a',strtotime($stask_start_date));
			else
			$actual_days=date('d-m-Y h:i a',strtotime($stask_start_date)).' to '.date('d-m-Y h:i a',strtotime($stask_target_date));
			 
			$diff = abs(strtotime($stask_target_date) - strtotime($stask_start_date)); 
			$days = floor(($diff/(60*60*24))); 
			if($days>0)
			$actual_days.=' | <span style="white-space:nowrap;">'.($days+1).' days</span>';
			else
			$actual_days.=' | <span style="white-space:nowrap;">1 day</span>';
			$emp_task_status_title='<strong>'.$sub_task_id.'</strong><span class="task_time_status"><br>'.$sub_task_name.'<br><span style="color: #560C52;">'.$actual_days.'</span> |  <a href="#"  onclick="call_subtask_details(\'\',\''.$sclient_id.'\',\''.$e_id.'\',\''.$sub_id.'\')"  >Details</a> </span>';
            $emp_task_status_details='';
		 
			$sub_employee_list=array();
			$sub_employee_list=explode(',',$sub_staff_id); 
			$emp_counter=0; 
			if($subtaskcounter%2==0)
			$subtask_rows='even';
			else
			$subtask_rows='odd';
			
			for($i=0;$i<sizeof($sub_employee_list);$i++)
			{
			$empid=$sub_employee_list[$i];
			if($empid)
			 {
		  	   // $task_member_name_list[$sub_id]=$empid;
				if($member_name_list[$empid]=='')
				{
				$mResult=memberProfile($empid, '');  
				$member_name_list[$empid]=stripslashes($mResult[1]);  
				} 
				
				if($emp_task_status_details!='')
				$emp_task_status_details.='<tr class="'.$subtask_rows.' gradeX">'; 
			$task_current_date=date('Y-m-d');  
			$ns_sql_select="SELECT B.staff_id , B.sub_task_id, A.sub_task_id, A.sub_task_name,  SEC_TO_TIME( SUM( TIME_TO_SEC(B.no_hours))), B.client_id FROM t_task_sub_allocation AS A INNER JOIN t_task_tb AS B ON A.id=B.sub_task_id WHERE A.del=1 AND B.del=1 AND A.task_id='$e_id' AND A.id='$sub_id' AND B.task_id='$e_id' AND B.sub_task_id='$sub_id' AND B.staff_id='$empid' GROUP BY B.staff_id, B.sub_task_id  ORDER BY B.sub_task_id ASC, B.staff_id ASC"; 		
			$ns_result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $ns_sql_select);
			if(mysqli_num_rows($ns_result_select)>0)
			{
			while(($row_select=mysqli_fetch_array($ns_result_select))!=false)
			{
			 $emp_id= $row_select[0];
			 $sub_task_id= $row_select[1];
			 $sub_job_id= $row_select[2];
			 $sub_task_name= $row_select[3]; 
			 $no_hours= $row_select[4]; 
			 $sclient_id= $row_select[5]; 
			 $task_status_details='';
			 $task_approve_id='';
		     $task_remarks_details='';
			  $sql_comp=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id,task_date,task_approve, task_remarks FROM t_task_tb WHERE del=1 AND task_id='$e_id' AND sub_task_id='$sub_task_id' AND staff_id='$emp_id' AND task_status=1 AND task_approve!='NA'");
			 $sql_tcomp=mysqli_num_rows($sql_comp);
			 if($sql_tcomp==1)
			 {
			 $status="C";
			  $status_title="Completed";
			 $bgcolor="bgcolor='#AEFFAE'";
			 $row_comp=mysqli_fetch_array($sql_comp);
			 $approve_id=$row_comp['id'];
			 $task_current_date=$row_comp['task_date'];
			 $task_approve=$row_comp['task_approve'];
			 $task_remarks=$row_comp['task_remarks'];
			 $task_remarks_details=stripslashes($task_remarks);
			 if($overall_task_details_text=='')
			 {
			 if($task_approve!='AP')
			 {  
				 $task_status_details='
				<input type="radio" name="task_status['.$counter.']" id="task_status0_'.$counter.'" value="AP" checked> A
				<input type="radio" name="task_status['.$counter.']" id="task_status1_'.$counter.'" value="NA"> R 
				';
				 $task_remarks_details='<input type="text" name="task_remarks" id="task_remarks_'.$counter.'"  class="form-control  input-sm">';
				 $task_approve_id='<button class="btn btn-danger" name="Submit" type="button" value="Save" onclick="call_approve('.$approve_id.','.$counter.')" >Update</button>';
			  $task_status_tile='';
			}
			 else
			 {
			  $task_status_details='A';
			  $task_status_tile='Approved';
			 }
			 }
			 }
			 else
			 {
 $sql_comp=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id,task_approve,task_remarks FROM t_task_tb WHERE del=1 AND task_id='$e_id' AND sub_task_id='$sub_task_id' AND staff_id='$emp_id' AND task_status=1 AND task_approve='NA'");
			 $sql_tcomp=mysqli_num_rows($sql_comp);
			 if($sql_tcomp>0)
			 {
			  $row_comp=mysqli_fetch_array($sql_comp);
			 $task_remarks=$row_comp['task_remarks'];
			 $task_remarks_details=stripslashes($task_remarks);
			  $status="R";
			  $status_title="Reject";
			  $bgcolor="bgcolor='#FF9595'";
			 }
			 else
			 {
			  $status="P";
			  $status_title="Pending";
			  $bgcolor="bgcolor='#FF9595'";
			 }
			 }
			 
			 $emp_task_status_details.=' 
			 <td nowrap>'.$member_name_list[$emp_id].' </td> 
			 <td style=" font-size:12px;">'. ((WORKING_HOURS==1)?(substr($no_hours,0,-3).' | '):'') . CalculateTaskDays($stask_start_date,$stask_target_date,$task_current_date).' 
			 |  <a href="#"  onclick="call_subtask_details(\''.$emp_id.'\',\''.$sclient_id.'\',\''.$e_id.'\',\''.$sub_task_id.'\')"  >Details</a></td> 
			 <td '.$bgcolor.' style="color:#000; font-size:16px; padding: 4px 0px;" id="task_approve_id0_'.$counter.'" title="'.$status_title.'" class="text-center">'.$status.'</td>
			 <td nowrap id="task_approve_id1_'.$counter.'" title="'.$task_status_tile.'" class="text-center">'.$task_status_details.'</td>
			 <td id="task_approve_id2_'.$counter.'">'.$task_remarks_details.'</td> 
			  <td id="task_approve_id3_'.$counter.'">'.$task_approve_id.'</td> 
			 </tr>'; 
			 $counter++;
			}
			
			}
			else
			{ 
				 $emp_task_status_details.='  
				 <td nowrap>'.$member_name_list[$empid].' </td> 
				 <td style=" font-size:12px;">'. ((WORKING_HOURS==1)?(' 00:00 | '):'') . CalculateTaskDays($stask_start_date,$stask_target_date,$task_current_date).'</td> 
				 <td bgcolor="#FF9595" style="color:#000; font-size:16px; padding: 4px 0px;" title="Yet not start" class="text-center" >P</td>
				 <td nowrap >&nbsp;</td>
				 <td >&nbsp;</td> 
				 <td >&nbsp;</td> 
				 </tr>'; 
				  
			 }
			 $emp_counter++;
			 }  
		    } 
			if($emp_counter>1)
			$rspan='rowspan="'.$emp_counter.'"';
			else
			$rspan=''; 
		    if($emp_task_status_details)
			{
			echo '<tr class="'.$subtask_rows.' gradeX"><td '.$rspan.'>'.$emp_task_status_title.'</td>'.$emp_task_status_details;
			$subtaskcounter++;
			}
	  } 
	  
	  }
	  
			/*			
			//////////////////////////////////////////////////////////////////////////
			//////////////////////Main Task Details///////////////////////////////////
			//////////////////////////////////////////////////////////////////////////
			for($i=0;$i<sizeof($task_staff_id);$i++)
			{
			 $empid=$task_staff_id[$i];
			 if($empid && $member_name_list[$empid]=='')
			 {
				if($member_name_list[$empid]=='')
				{
				$sql_mem=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT staff_name FROM staff_profile_tb WHERE del=1 AND staff_id="'.$empid.'"');	
				$row_mem=mysqli_fetch_array($sql_mem); 
				$member_name=$row_mem['staff_name']; 
				$member_name_list[$empid]=$member_name;
				} 
				 echo '<tr class="odd gradeX"> 
				 <td>'.($counter+1).' </td>
				 <td nowrap>'.$member_name_list[$empid].' </td>
				 <td>'.$task_name.'</td> 
				 <td >00:00</td> 
				 <td bgcolor="#FF0404" style="color:#fff; font-size:18px;" title="Pending" class="text-center" >P</td>
				 <td nowrap >&nbsp;</td>
				 <td >&nbsp;</td> 
				 </tr>'; 
				 $counter++;
			 }
			 
			}
			//////////////////////////////////////////////////////////////////////////
			//////////////////////Main Task Details///////////////////////////////////
			//////////////////////////////////////////////////////////////////////////	
			*/
			 	
			
			
			
			?>
			</tbody>
			</table>
			</div></div>
			
							  
						
								<?PHP	echo  $overall_task_details_text.$overall_task_details; ?>
									  </form>
								</div>
								
							  </div>
							  
							  <div class="modal fade" id="myModal3" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                                  <div class="modal-dialog">
                                      <div class="modal-content">
                                          <div class="modal-header">
                                              <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                                              <h4 class="modal-title">Task Details</h4>
                                          </div>
                                          <div class="modal-body" id="subtask_details_id"> 
                                          </div>
                                          <div class="modal-footer">
                                              
                                          </div>
                                      </div>
                                  </div>
                              </div>
							  
							  
							
							 <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP  echo $url ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div> 
							  
                          </div>
                      </section>
					    
		 <?PHP  
		 }
		 else
		 {

		  ?>
		  <section class="panel">
                         
                          <div class="panel-body bio-graph-info">
						   <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP  echo $url ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>
		  
		  <br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Invalid links....</div>
		  
		  <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP  echo $url ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div> 
							  
                          </div>
                      </section>
		  
		  <?PHP 
		 }
		 
		  
		  
		  
		  
		  }
		
		  else
		{ ?>
		   
		   <div class="row">
           <section class="panel">      
                               

							<?PHP 
							
							
							echo  '<div class="col-sm-12"> <p></p>
                              <table class="table table-bordered"><thead>
							  <tr>
							  <th width="7%">#</th> 
							  <th width="30%">Task Name</th>
                              <th width="30%">Employee</th>   
							  <th width="10%">&nbsp;</th>
							  </tr></thead>
							  </table> 
                          </div>';
						  
						  
							if($ref_doc_month!='' && $ref_doc_year!='')
							{
							$news_link_details="&d_month=$ref_doc_month&d_year=$ref_doc_year";
							$ref_search_string=' AND EXTRACT( YEAR FROM A.start_date ) =  "'.$ref_doc_year.'" and MONTHNAME( A.start_date ) = "'.$ref_doc_month.'" ';
							}
							else if($ref_sclient)
							{
							$news_link_details="&sclient=$ref_sclient";
							$ref_search_string=' AND  A.client_id =  "'.$ref_sclient.'"';
							}
	           
							
							if($a_username=="IGRAPIX")
							$staff_id_q='';
							else
							$staff_id_q=' AND employee_name="'.$staff_id.'"';//
							
							 $individual_roll='allow';  
							 $color_array=array('red', 'green', 'blue', 'purple', 'light-green');								  
				 
		 $sql='SELECT A.id, A.task_id, A.task_name, A.client_id, A.priority, A.start_date, A.target_date, A.status, A.created_dt, A.created_by, A.updated_dt, A.updated_by, A.updated_ip, B.client_name, A.staff_id  FROM t_task_allocation AS A INNER JOIN t_client_master AS B ON A.client_id=B.id WHERE A.del=1  AND (A.status="Open" OR A.status="Onhold") '.$ref_search_string.str_replace('created_by=', 'A.created_by=',$member_name_filter_str).' ORDER BY B.client_name ASC, A.target_date ASC,   FIELD(A.priority, "High","Medium","Low") LIMIT 0,12'; 
		  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
		  $counter=0;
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
			$employee_list=array();
			$employee_list=explode(',',$staff_id);
			$employee_list=array_unique($employee_list);
			$employee_search_str='';
			foreach($employee_list as $eid)
			{
				if($eid)
				$employee_search_str.=" staff_id='$eid' OR";
			}
			if($employee_search_str)$employee_search_str=" AND (".substr($employee_search_str,0,-2).")";
			
		   
		     
		   
		 /*  $sql_check2="SELECT * FROM t_task_sub_allocation WHERE del=1 AND task_id='".$task_id."' ORDER BY id DESC LIMIT 1 "; 
		   $result_check2=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_check2);
		   $rows_cat = mysqli_fetch_array($result_check2);
			$remarks_status=$rows_cat['status'];	*/
		
	
			 $created_dt_display=date('d F Y',strtotime($created_dt));
			 
			 if($priority=="High")
			 $priority_display='<span style="color:#E02700;" >'.substr($priority,0,1).'</span>';
			 else if($priority=="Medium")
			 $priority_display='<span style="color:#F07007;" >'.substr($priority,0,1).'</span>';
			 else
			 $priority_display='<span style="color:#327393;" >'.substr($priority,0,1).'</span>';
			 
			 

			if($start_date==$target_date)
			$temp_task_date=date('d-m-Y h:i a',strtotime($start_date));
			else
			$temp_task_date=date('d-m-Y h:i a',strtotime($start_date)).' to '.date('d-m-Y h:i a',strtotime($target_date));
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
									  <div class="col-sm-12 books_details" id="'.$counter.'"> 
							  <a href="'.$url.'?id='.$e_id.''.$news_link_details.'" >
                              <table class="table table-bordered">
							  <tr>
							  <td width="7%">'.($counter+1).'</td>  
							  <td width="30%"><span class="main_task_name">'.stripslashes($client_name).'</span><br>
							  <span class="task-status">'.$task_id.' : '.$task_name.'
							  <br>'.$temp_task_date.' | '.$priority_display.' | '.$created_by.' '.$status_main.'
							   <br>'.substr($sub_job_list,0,-4).'</span></td>
                              <td width="30%" class="asso-emp">'.substr($st_staff_id,0,-4).'</td>    
							  <td width="10%"><a href="'.$url.'?id='.$e_id.''.$news_link_details.'" class="btn btn-sm btn-primary" ><i class="icon-pencil " ></i></a></td>
							  </tr>
							  </table> 
							  </a> 
                          </div>
						   
						  '; 
							  $counter++; 
							}	

							?>  
						     	
                                 
<div id="last_msg_loader" class="text-center" style="clear:both;"><?PHP if($counter>11) echo '<a class="btn btn-success" onClick="last_msg_funtion()">Click to view more ...</a>'; ?></div>
                                  <div class="clearfix">&nbsp;</div>
                             
                 </section> 
              </div>
			  		   
          <?PHP  
		  } ?>  
		  
		   </div>
                
				 </aside>   
				 
				 
				 <aside  class="col-lg-3">
	 
		<section class="panel">
                          <header class="panel-heading">
                              Clients <a class='task-status' href='<?PHP echo $url ?>'>(View All)</a> 
                          </header>
                          <div class="list-group">
	<?PHP	
  
$counter = 1;
$sql_client='SELECT  A.client_id, B.client_name, COUNT(A.task_id)  FROM t_task_allocation AS A INNER JOIN t_client_master AS B ON A.client_id=B.id WHERE A.del=1  AND (A.status="Open" OR A.status="Onhold") '.str_replace('created_by=', 'A.created_by=',$member_name_filter_str).' GROUP BY A.client_id ORDER BY B.client_name ASC '; 
$result_client=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_client); 
while(($row_client=mysqli_fetch_array($result_client))!=false)
{
	$a_client_id = $row_client[0];	
	$a_client_name = $row_client[1];
	$a_task_id = $row_client[2];
 	
  echo "<a class='list-group-item task-status' href='$url?sclient=$a_client_id'>$a_client_name ($a_task_id)</a>";
		
		
		
 
}



?>
                          </div>
                      </section>
	
		   <section class="panel">
                          <header class="panel-heading">
                              Archives <a  class='task-status' href='<?PHP echo $url ?>'>(View All)</a> 
                          </header>
                          <div class="list-group">
	<?PHP					  
$month_names = array('',"January","February","March","April","May","June","July","August","September","October","November","December");

$query_year='SELECT DISTINCT  EXTRACT(YEAR FROM start_date) AS newsyear FROM t_task_allocation  WHERE del=1   AND (status="Open" OR status="Onhold")  '.$member_name_filter_str.' ORDER BY start_date DESC';
$result_year=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_year);
$counter = 1;
while(($rows_year = mysqli_fetch_array($result_year)) != false)
{
	$events_year = $rows_year[0];	
	$query_month="SELECT DISTINCT  MONTH( start_date ) AS newsmonth FROM t_task_allocation  Where del=1  AND (status='Open' OR status='Onhold')  AND YEAR(start_date)='$events_year'  $member_name_filter_str ORDER BY start_date DESC" ;
	$result_month=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_month);
	$counter_month = 0;
	$month_details='';
	while(($rows_month = mysqli_fetch_array($result_month)) != false)
	{
		$events_month = $rows_month[0];
		$query_count="SELECT * FROM t_task_allocation  Where del=1  AND (status='Open' OR status='Onhold') AND YEAR(start_date)='$events_year' AND MONTH(start_date)='$events_month' $member_name_filter_str  ORDER BY start_date DESC" ;
		$result_count=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_count);		
		$row_count=mysqli_num_rows($result_count);
		$counter_month+=$row_count;		
		$month_details.="<a class='list-group-item' href='$url?d_month=$month_names[$events_month]&d_year=$events_year'>&nbsp;&nbsp;$month_names[$events_month] $events_year ($row_count)</a>";
		
		
		
		
		
	}
	echo "<a class='list-group-item' href='#'><strong>$events_year ($counter_month)</strong></a>$month_details";
	$counter++;
}

?>
                          </div>
                      </section>
		   
					  
		    </aside>
			
			 </aside>
							  
              </div>
			  
			  
            
          </section>
      </section>
      <!--main content end-->
  </section>

   <?PHP  echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'].$basic_js_details_array['date_range'].$basic_js_details_array['advance']; ?>

<script>
$(document).ready(function() {
$(document).unbind('keypress', 'ctrl+s',function (evt){return false;});
$(document).bind('keydown', function(event) {
    if (event.ctrlKey || event.metaKey) {
        switch (String.fromCharCode(event.which).toLowerCase()) { 
		case 's':
            $('#submit_button').click();
			return false;
            break;
        }
    }
});
});

 function call_subtask_details(empid, client_id, task_id, sub_task_id)
 { 
     $.ajax({
		type:"GET",
		url:"st_task_allocation_edit_more.php?empid="+empid+"&client_id="+client_id+"&task_id="+task_id+"&sub_task_id="+sub_task_id+"&from_date=&to_date=&flag=3",
		cache:false,
		success:function(rsponse)
			{			
			 $("#subtask_details_id").html(rsponse);
			 $('#myModal3').modal('show');	 
			}
		});
 }
 

function call_pstatus(){
if(document.getElementById('closed_status0').checked==true)
$('.project-status').css('display','none');
else
$('.project-status').css('display','block');
} 
 $(document).ready(function() { 
$('.close_datepicker').datepicker({ format: "dd-mm-yyyy", autoclose: true<?PHP if($start_date) echo ', startDate:"'.date('d-m-Y',strtotime($start_date)).'"'; echo ', endDate:"'.date('d-m-Y').'" '; ?> });
 }); 
 function call_approve(approve_id,counter)
 {
 var toption=document.getElementsByName("task_status["+counter+"]");
 var task_remarks=document.getElementById("task_remarks_"+counter).value;
 var tstatus='';
 for(var i=0;i<toption.length;i++)
 {
 if(toption[i].checked==true)
 {
 tstatus=toption[i].value;
 break;
 }
 } 
 if(tstatus)
 {
  $.ajax({
		type:"GET",
		url:"st_task_allocation_edit_more.php?approve_id="+approve_id+"&tstatus="+tstatus+"&task_remarks="+encodeURIComponent(task_remarks)+"&flag=2<?PHP echo $news_link_details ?>",
		cache:false,
		success:function(rsponse)
			{	
			var array_return = rsponse.split( "^^^^^" ); 		
			 if(array_return[0]=='NA')
			 { 
			 $("#task_approve_id0_"+counter).html('P');
			 $("#task_approve_id0_"+counter).css('background-color','#FF0404');
			 $("#task_approve_id1_"+counter).html('R');
			 $("#task_approve_id2_"+counter).html(array_return[1]); 
			 $("#task_approve_id3_"+counter).html(''); 
			 }
			 else
			 {
                         $("#task_approve_id0_"+counter).html('C');
			 $("#task_approve_id1_"+counter).html('A');
			 $("#task_approve_id2_"+counter).html(array_return[1]);
			 $("#task_approve_id3_"+counter).html('');
			 }
			 
			}
		});
 }
 }
<?PHP  if($individual_roll=='allow') { ?>

			
		function last_msg_funtion() 
		{ 
		var ID=$(".books_details:last").attr("id");

		if(ID)
		{
		/*if(ID%11==0)
		$('#last_msg_loader').html('<img src="img/loading.gif" width="25">');*/
                
		$.ajax({
		type:"GET",
		url:"st_task_allocation_edit_more.php?last_msg_id="+ID+"&flag=1<?PHP echo $news_link_details ?>",
		cache:false,
		success:function(rsponse)
			{			
			 $(".books_details:last").after(rsponse);
                         if(rsponse)
			 $('#last_msg_loader').html('<a href="#" onclick="last_msg_funtion()">Loading ...</a>');	
                         else $('#last_msg_loader').html('');	
			}
		});
		}
	
		
		};  
		$(document).ready(function(){
		$(window).scroll(function(){
			if  ($(window).scrollTop() == $(document).height() - $(window).height()){
			   last_msg_funtion();
			}
		}); 
		
	});

<?PHP  } ?>
</script>
<?PHP
function CalculateRemainingDays($targetDate,$currentDate)
{
$days=0;
$diff = abs(strtotime($targetDate) - strtotime($currentDate)); 
$days = floor(($diff/(60*60*24))); 
return $days;
}
function CalculateWarningDate($targetDate,$before_date)
{
$warningDate =0;
$timestamp = strtotime($targetDate);
$warning_days = $before_date;
$seconds_diff = $warning_days * 24 * 3600; // taking 60 (days) * 24 (hours) * 3600 (seconds)
$warning_timestamp = $timestamp - $seconds_diff;
$warningDate = date('Y-m-d', $warning_timestamp); 
return $warningDate ;
}

?>
  </body>
</html>