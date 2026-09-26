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

$task_date=$_REQUEST['task_date']; 
if($task_date=='')$task_date=date('d-m-Y'); 
 
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
 
 
$ref_source=$_REQUEST['src'];
$ref_type=$_REQUEST['type'];
$ref_search_type=array( 0 => 'total', 1 => 'today', 2 => 'tomorrow', 3 => 'dtdays', 4 => 'oyday', 5 => 'otday');
$ref_search_label=array( 
'total' => '', 
'today' => ' (Due Today)', 
'tomorrow' => ' (Due Tomorrow)', 
'dtdays' => ' (Due > 2 days)', 
'oyday' => ' (Overdue Yesterday)', 
'otday' => ' (Overdue > 2 days )');
 
$allow_individual_search=0;
$individual_search_type='';
$individual_search_label='';
if($ref_source=='dashboard' && in_array($ref_type,$ref_search_type)==true)
{
$allow_individual_search=1;
$individual_search_type=strtolower($ref_type);
$individual_search_label=$ref_search_label[$individual_search_type];
} 
 
					
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP  echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>
 <style>
 .task_time_status{ font-size:11px; color: #999999;/*560C52;*/}
.main_task_names{font-size:11px; color:#666666; } 
.sub_task_names{font-size:13px; color:#111111;  } 
</style>

  </head>

  <body data-layout="horizontal" data-topbar="dark" >

<!-- <body data-layout="horizontal"> -->

<!-- Begin page -->
<div id="layout-wrapper">

  <!--header start-->
  <?PHP     require('header.php'); ?>
  <!--header end-->
  <!--sidebar start-->
     <!--<?PHP    /* require('sidebar.php'); */?>-->
  <!--sidebar end-->
  <!--main content start-->
 <div class="hori-overlay"></div>



    <!-- ============================================================== -->
    <!-- Start right Content here -->
    <!-- ============================================================== -->
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
		     <?PHP  echo $breadcrumb_details ;	?>			 
              <div class="row">
			  <?PHP 			  
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.'<aside class="profile-info col-lg-9">';
			  else
			  echo '<aside class="profile-info container col-lg-12">';
			   ?>
	  

	  
                  <div class="col-lg-12">
				  <section class="card">
							 
                          <div class="card-body"> 					  
							  
						  <div class="form"> 
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" action="task_assigned.php" >
							 <div class="form-group row col-sm-12 mt-3 ">	  
								 <div class="form-group col-sm-3 mt-3 " id="display_date2"  >
                                          <label for="task_date" class="control-label col-sm-12">Date</label>
                                        
										  <div class="col-sm-12">
	 <input name="task_date" id="task_date" type="text" class="form-control calendar" value="<?PHP echo $task_date ?>" required autocomplete="off"> 
</div></div>
									
   <div class="form-group col-sm-3 mt-3 "><label for="" class="control-label col-sm-12"></label>
 <div class="col-sm-12">   <button class="btn btn-danger" name="Submit" type="submit" value="Go" ><i class="uil uil-process  me-2"></i> Go</button></div>
 </div>
 <?PHP  if($_SERVER['REQUEST_METHOD']=='POST' || $allow_individual_search==1)
				{
				echo ' <div class="form-group col-sm-3 mt-3 "><label for="" class="control-label col-sm-12"></label><div class="col-sm-12"><button type="button" name="print" class="btn btn-info" value="Print" onClick="call_print();" ><i class="uil uil-print"></i> Print</button></div></div> '; 
				}  ?> </div>
                                     
									  
									   <div class="form-group mt-3"  id="f_status">
                                          <div class="col-sm-12" id="print_content">  
										  <?PHP if($task_date && $_POST['Submit']=='Go' || $allow_individual_search==1){ ?>
										 <h4>Work assigned details as on <?PHP echo $task_date.$individual_search_label ?></h4>
						<?PHP echo '<p style="font-size:11px;" class="visible-print">Generate On '.date('d-m-y h:i a').' by '.$a_username.'</p>';  ?>
									 <div class="table-responsive mt-3 mb-3">	  <table class="table table-bordered"  >
                            <thead>
                              <tr class="table-secondary" height="30">
							    <th width="10%" >#</th> 
								<th width="15%" >Staff</th> 
								<th width="25%" >Task</th> 
								<th  width="15%" nowrap="nowrap">Associated</th> 
								<th width="10%" nowrap="nowrap">Dead Line</th>
								<th  width="25%" nowrap="nowrap">Remarks</th> 
                              </tr>
                            </thead>
                            <tbody>
							<?PHP
							
							 $employee_name_list=array();
							 $employee_name_list1=array();	
							$task_date_ref=date('Y-m-d',strtotime($task_date));	
                            $task_date_time_ref=$task_date_ref.' 23:59:59';
                                                                                                                     
							$comm_member_search_str='';				 
							if($email_postion_search_str) {
							$sql_mem="SELECT category_to, designation_to, department_to FROM  t_task_reporting WHERE del=1 $email_postion_search_str";  
							$result_mem=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_mem);												  
							while(($row_mem=mysqli_fetch_array($result_mem))!=false)
							{
							$category_to=$row_mem['category_to'];
							$designation_to=$row_mem['designation_to'];
							$department_to=$row_mem['department_to'];

							$department_to_str=''; 
							if($category_to!='All')
							$comm_member_search_str.='(B.department="'.$department_to.'" AND B.designation="'.$designation_to.'"  AND A.job_category="'.$category_to.'") OR ';
							else
							$comm_member_search_str.='(B.department="'.$department_to.'" AND B.designation="'.$designation_to.'") OR '; 
							}
							}
							if($comm_member_search_str) 
							$comm_member_search_str=' AND (( '.substr($comm_member_search_str,0,-4).' ) OR A.staff_id="'.$a_username.'") '; 
							else 
							$comm_member_search_str=' AND A.staff_id="'.$a_username.'" ';
							if( $allow_individual_search==1)
			                 $comm_member_search_str=' AND A.staff_id="'.$a_username.'" ';
			             	$task_date_ref1=date('Y-m-d');							 
							$sql="SELECT A.staff_id, A.staff_name, A.staff_initial  FROM  staff_profile_tb AS A inner join  staff_designation_tb AS B ON A.id=B.staff_id  WHERE A.del=1  AND B.del=1  AND B.from_date <= '$task_date_ref1' AND ( B.to_date = '0000-00-00' OR B.to_date >= '$task_date_ref1') $comm_member_search_str  ORDER BY A.staff_id ASC";  
							$mResult=memberProfile('', $sql);  
							foreach($mResult as $member_id => $member_name)
							{   
							$employee_name_list[$member_id]=$member_name;
							$employee_name_list1[$member_id]=$member_name;
							}
				//		
			$task_search=" AND start_date<='$task_date_ref'	 AND target_date>='$task_date_ref'  ";  
			$counter=0;
		    $pending_task_details=array(); 
			$pending_onging_task_details=array(); 
            $gSubTask=getSTask();	
		
				
		    $priority_array=array('High' => 'color:#E02700;', 'Medium' => 'color:#F07007;','Low' =>'color:#327393;');	
			$sql_select="SELECT A.id,A.task_name,A.client_id,A.start_date,A.target_date,B.client_name, A.task_id, A.priority, A.created_by FROM t_task_allocation AS A INNER JOIN t_client_master AS B ON A.client_id=B.id WHERE A.del=1 AND B.del=1 AND (A.status='Open' OR (A.status='Onhold' AND (A.closed_date='0000-00-00' OR A.closed_date>'$task_date_ref'))) ORDER BY  A.target_date DESC"; 
		 
			$result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
			while(($row_select=mysqli_fetch_array($result_select))!=false)
			{
			$task_id= $row_select[0];
			$task_name= $row_select[1];
			$client_id= $row_select[2];
		  	$task_start_date=$row_select[3];
	  		$task_target_date=$row_select[4];
			$client_name=$row_select[5]; 
			$job_id= $row_select[6];
	  		$task_priority=$row_select[7];
	  		$created_by=$row_select[8];
			$client_name=stripslashes($client_name);  
			$task_name=stripslashes($task_name); 
			$task_priority='<span style="'.$priority_array[$task_priority].' font-weight:bold;">'.substr($task_priority,0,1).'</span>';
			
			if($task_start_date && $task_start_date!='0000-00-00 00:00:00')
			$task_start_date=date('d-m-Y h:i a',strtotime($task_start_date));
			else 
			$task_start_date='';
			
			if($task_target_date && $task_target_date!='0000-00-00 00:00:00')
			$task_target_date=date('d-m-Y h:i a',strtotime($task_target_date));
			else 
			$task_target_date='';
			
			 if($task_target_date)
			{	  
			if(strtotime($task_target_date) >= strtotime($task_date_ref))
			{
			$days=CalculateRemainingDays($task_target_date,$task_date_ref)+0; 
                         if($days==0)
						 $task_days="<span style='color:#DB860D;'><strong>Last day</strong></span>";
                         else if($days==1)
                         $task_days="<span style='color:#336600;'><strong>".$days." day remain</strong></span>";
                         else
                         $task_days="<span style='color:#336600;'><strong>".$days." days remain</strong></span>";
						 $mttype=1;
						 $mtdays=$days;
			}
			else
			{
			$days=CalculateRemainingDays($task_date_ref,$task_target_date)+0;
                         if($days==1)
			$task_days="<span style='color:#ff0000;'><strong>OD by ".$days." day</strong></span>";
                         else
                        $task_days="<span style='color:#ff0000;'><strong>OD by ".$days." days</strong></span>";
						$mttype=2;
						$mtdays=$days;
			} 
			}

			   
			foreach($employee_name_list as $member_id_ref => $member_name_ref)
		    {
			$task_details_temp=array();					

		    $pending_task_details=array(); 
			$member_search="AND (staff_id='$member_id_ref' OR staff_id LIKE '$member_id_ref,%' OR staff_id LIKE '%,$member_id_ref' OR staff_id LIKE '%,$member_id_ref,%')   "; 
			$member_search_a="AND (A.staff_id='$member_id_ref' OR A.staff_id LIKE '$member_id_ref,%' OR A.staff_id LIKE '%,$member_id_ref' OR A.staff_id LIKE '%,$member_id_ref,%')   ";
			$member_search_b="AND (B.staff_id='$member_id_ref' OR B.staff_id LIKE '$member_id_ref,%' OR B.staff_id LIKE '%,$member_id_ref' OR B.staff_id LIKE '%,$member_id_ref,%')   "; 
			 
			$sub_sql_select="SELECT DISTINCT(A.id), A.sub_task_name, A.sub_task_details, A.start_date, A.target_date, A.sub_task_id, A.staff_id, A.report_type  FROM t_task_sub_allocation AS A inner join t_task_tb AS B ON A.id=B.sub_task_id WHERE A.del=1 AND DATE(A.start_date)<='$task_date_ref' AND B.del=1  AND B.task_date<'$task_date_ref' AND (B.task_status=0 OR (B.task_status=1  AND B.task_approve='NA')) $member_search_a $member_search_b   AND A.task_id='$task_id' ORDER BY A.target_date DESC"; 
			$sub_result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sub_sql_select);
			if(mysqli_num_rows($sub_result_select)>0)
			{
			
			while(($sub_row_select=mysqli_fetch_array($sub_result_select))!=false)
			{
			$sub_task_id= $sub_row_select[0];
			$sub_task_name= $sub_row_select[1];
			$sub_task_details=$sub_row_select[2];			
			$stask_start_date=$sub_row_select[3];
	  		$stask_target_date=$sub_row_select[4]; 
			$sub_job_id=$sub_row_select[5]; 
			$sub_empid=$sub_row_select[6];  
			$sub_report_type=$sub_row_select[7];  
			$sub_task_name=stripslashes($sub_task_name);  
			$sub_task_details=stripslashes($sub_task_details); 
            $allow_stask=1;
            $stask_format=$gSubTask[$sub_report_type]+0;  
                
             if($stask_format>1){
                $ttype_array=array('start_date' => $stask_start_date, 'target_date' => $stask_target_date);
                $allow_stask=checkSTask($stask_format, $task_date_time_ref, $ttype_array);
            } 
                    
            if($allow_stask==1){ 
			
			if($stask_start_date && $stask_start_date!='0000-00-00 00:00:00')
			$stask_start_date=date('d-m-Y h:i a',strtotime($stask_start_date));
			else 
			$stask_start_date=''; 
			if($stask_target_date && $stask_target_date!='0000-00-00 00:00:00')
			$stask_target_date=date('d-m-Y h:i a',strtotime($stask_target_date));
			else 
			$stask_target_date=''; 
			
			if($stask_start_date==$stask_target_date)
			$temp_task_date=date('d-m-Y h:i a',strtotime($stask_start_date));
			else
			$temp_task_date=date('d-m-Y h:i a',strtotime($stask_start_date)).' to '.date('d-m-Y h:i a',strtotime($stask_target_date));
			
			
				$subtask_days='';
			 if($stask_target_date)
			{	  
			if(strtotime($stask_target_date) >= strtotime($task_date_ref))
			{
			$days=CalculateRemainingDays($stask_target_date,$task_date_ref)+0; 
			if($days==0)
			$subtask_days="<span style='color:#DB860D;'><strong>Last day</strong></span>";
                         else if($days==1)
                        $subtask_days="<span style='color:#336600;'><strong>".$days." day remain</strong></span>";
                         else
                        $subtask_days="<span style='color:#336600;'><strong>".$days." days remain</strong></span>";
						$sttype=1;
						$stdays=$days;
			}
			else
			{
			$days=CalculateRemainingDays($task_date_ref,$stask_target_date)+0;
			if($days==1)
			$subtask_days="<span style='color:#ff0000;'><strong>OD by ".$days." day</strong></span>";
                         else
                        $subtask_days="<span style='color:#ff0000;'><strong>OD by ".$days." days</strong></span>";
						$sttype=2;
						$stdays=$days;
			} 
			}
		
			 //AND A.start_date<='$task_date_ref'
			if(mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.id), A.sub_task_name FROM t_task_sub_allocation AS A inner join t_task_tb AS B ON A.id=B.sub_task_id WHERE A.del=1 AND B.del=1  AND B.task_date<'$task_date_ref' AND B.task_status=1  AND (B.task_approve='W' OR B.task_approve='AP') $member_search_a $member_search_b   AND A.task_id='$task_id'  AND B.task_id='$task_id'  AND A.id='$sub_task_id' AND B.sub_task_id='$sub_task_id'"))==0)
			{
			 
			$pending_task_details[]=$task_id.'___'.$sub_task_id;
		
		 if($allow_individual_search==0 || ($allow_individual_search==1 && ($individual_search_type=='total' ||
		  ($individual_search_type=='today' && $stdays==0 && $sttype==1) ||
		  ($individual_search_type=='tomorrow' && $stdays==1 && $sttype==1) ||
		  ($individual_search_type=='dtdays' && $stdays>1 && $sttype==1) ||
		  ($individual_search_type=='oyday' && $stdays==1 && $sttype==2) ||
		  ($individual_search_type=='otday' && $stdays>1 && $sttype==2) 
		 
		  ))) 
			 {
			 
			 $previous_task_history='';
			$sql_task=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM t_task_tb WHERE del=1 AND staff_id='$member_id_ref' AND task_id='$task_id' AND sub_task_id='$sub_task_id' ORDER BY task_date DESC");
			if(mysqli_num_rows($sql_task)>0)
			{
			  $frow_check=mysqli_fetch_array($sql_task);
			  $task_approve=$frow_check['task_approve'];
			  if($task_approve=='NA')
			  $rejcolor="style='color:#FF0000;' title='Task Reject'";
			  else
			  $rejcolor="";
			  
			  $previous_task_history=' | <a data-bs-toggle="modal" data-bs-target="#myModal2"  onclick="call_subtask_details(\''.$member_id_ref.'\',\''.$client_id.'\',\''.$task_id.'\',\''.$sub_task_id.'\')" class="task_details" '.$rejcolor.'> Review history  </a>';
			}
			
			
			 if($sub_task_details)
			 {
			$task_note='<br><a data-bs-toggle="modal" data-bs-target="#myModal2"  onclick="call_subtaskdetails('.$counter.')" class="task_details">Details click here </a>'; 
			$task_note_details.='<textarea   name="subtask_description[]" id="subtask_description_'.$counter.'" style="display:none;" >'.htmlentities($sub_task_details, ENT_QUOTES).'</textarea>';
			$counter++;
            }
			else
			$task_note='';
			$associate_emp_list='';
			$sub_empid_list=explode(',',$sub_empid);
			foreach($sub_empid_list as $semp)
			{
			$semp=trim($semp);
			if($semp)
			{
				if($employee_name_list1[$semp]=='')
				{
				$mResult=memberProfile($semp, '');  
				$employee_name_list1[$semp]=stripslashes($mResult[1]);  
				}
				if($semp!=$member_id_ref)
				$associate_emp_list.=$employee_name_list1[$semp].', '; 			 
			} 				
			}
 
 
				$diff = abs(strtotime($stask_target_date) - strtotime($stask_start_date)); 
				$days = floor(($diff/(60*60*24))); 
				if($days>0)
				$actual_days=($days+1).' days';
				else
				$actual_days='1 day';


                 $tkey=date('Ymd',strtotime($stask_target_date)) ;
				$task_details_temp[$tkey][]='
                                <td >
								 <span class="main_task_names">'.$task_name.'<br></span>
								<span class="sub_task_names"><strong>'.$sub_job_id.' | '.$sub_task_name.'</strong></span><br><span class="task_time_status">'.$client_name.' | '.$task_priority.' | '.$created_by.'<br>'.$temp_task_date.' | '.$actual_days.$previous_task_history.$task_note.'</span>   
								
								</td> 
								<td >'.substr($associate_emp_list,0,-2).'</td> 
								<td >'.$subtask_days.'</td>
								<td >&nbsp;</td>
                              </tr>';
							  
		    }
			
			} 
            }
			} 
			} 
			//AND A.start_date<='$task_date_ref'
			 /*
			 //////////////////////////////////////////////////////////////////////////
			//////////////////////Main Task Details///////////////////////////////////
			//////////////////////////////////////////////////////////////////////////	
			 
			if(mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM t_task_allocation AS A INNER JOIN t_task_tb AS B ON A.id=B.task_id WHERE A.del=1 AND B.del=1 AND A.id='$task_id' AND B.task_id='$task_id' AND B.sub_task_id=''  AND B.task_date<'$task_date_ref' AND (B.task_status=0 OR (B.task_status=1  AND B.task_approve='NA')) $member_search_a  $member_search_b  ORDER BY A.start_date ASC"))>0)
			{	
			//AND A.start_date<='$task_date_ref'
			$ns_sql_select="SELECT A.id FROM t_task_allocation AS A INNER JOIN t_task_tb AS B ON A.id=B.task_id WHERE A.del=1 AND B.del=1 AND A.id='$task_id' AND B.task_id='$task_id' AND B.sub_task_id=''  AND B.task_date<'$task_date_ref' AND B.task_status=1  AND (B.task_approve='W' OR B.task_approve='AP') $member_search_a  $member_search_b  ORDER BY A.start_date ASC"; 			

			$ns_result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $ns_sql_select);
			if(mysqli_num_rows($ns_result_select)==0)
			{
			$pending_task_details[]=$task_id.'___';
		  
		   if($allow_individual_search==0 || ($allow_individual_search==1 && ($individual_search_type=='total' ||
		  ($individual_search_type=='today' && $mtdays==0 && $mttype==1) ||
		  ($individual_search_type=='tomorrow' && $mtdays==1 && $mttype==1) ||
		  ($individual_search_type=='dtdays' && $mtdays>1 && $mttype==1) ||
		  ($individual_search_type=='oyday' && $mtdays==1 && $mttype==2) ||
		  ($individual_search_type=='otday' && $mtdays>1 && $mttype==2)  
		 
		  ))) 
			 {
			 $task_details_temp[0][]='
                                <td >'.$client_name.'</td>
								<td >'.$task_name.'</td>
								<td nowrap>'.$task_start_date.'</td>
								<td nowrap>'.$task_target_date.'</td>
								<td >'.$task_days.'</td>
								<td >&nbsp;</td>
								<td >&nbsp;</td>
								<td >&nbsp;</td>
								<td >&nbsp;</td> 
                              </tr>';
				}
			}
			} 
			//////////////////////////////////////////////////////////////////////////
			//////////////////////Main Task Details///////////////////////////////////
			//////////////////////////////////////////////////////////////////////////	
			*/
			//$sub_sql_select="SELECT * FROM t_task_sub_allocation WHERE del=1 $member_search $task_search AND task_id='$task_id' ORDER BY start_date ASC";
			$sub_sql_select="SELECT * FROM t_task_sub_allocation WHERE del=1 $member_search AND DATE(start_date)<='$task_date_ref'  AND task_id='$task_id' ORDER BY target_date DESC";
			$sub_result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sub_sql_select);
			if(mysqli_num_rows($sub_result_select)>0)
			{
			while(($sub_row_select=mysqli_fetch_array($sub_result_select))!=false)
			{
			$sub_task_id= $sub_row_select['id'];
			$sub_task_name= $sub_row_select['sub_task_name']; 
			$sub_task_details=$sub_row_select['sub_task_details'];
			$stask_start_date=$sub_row_select['start_date'];
	  		$stask_target_date=$sub_row_select['target_date']; 
			$sub_job_id=$sub_row_select['sub_task_id']; 
			$sub_empid=$sub_row_select['staff_id'];
            $sub_report_type=$sub_row_select['report_type'];   
            $allow_stask=1;
                $stask_format=$gSubTask[$sub_report_type]+0; 
           
            if($stask_format>1){
                $ttype_array=array('start_date' => $stask_start_date, 'target_date' => $stask_target_date);
                $allow_stask=checkSTask($stask_format, $task_date_time_ref, $ttype_array);
            }  
            if($allow_stask==1){
			
			if($stask_start_date && $stask_start_date!='0000-00-00 00:00:00')
			$stask_start_date=date('d-m-Y h:i a',strtotime($stask_start_date));
			else 
			$stask_start_date=''; 
			if($stask_target_date && $stask_target_date!='0000-00-00 00:00:00')
			$stask_target_date=date('d-m-Y h:i a',strtotime($stask_target_date));
			else 
			$stask_target_date=''; 

            if($stask_start_date==$stask_target_date)
			$temp_task_date=date('d-m-Y h:i a',strtotime($stask_start_date));
			else
			$temp_task_date=date('d-m-Y h:i a',strtotime($stask_start_date)).' to '.date('d-m-Y h:i a',strtotime($stask_target_date));
		    

			$subtask_days='';
			 if($stask_target_date)
			{	  
			if(strtotime($stask_target_date) >= strtotime($task_date_ref))
			{
			$days=CalculateRemainingDays($stask_target_date,$task_date_ref)+0; 
			if($days==0)
			$subtask_days="<span style='color:#DB860D;'><strong>Last day</strong></span>";
                         else if($days==1)
                        $subtask_days="<span style='color:#336600;'><strong>".$days." day remain</strong></span>";
                         else
                        $subtask_days="<span style='color:#336600;'><strong>".$days." days remain</strong></span>";
						$sttype=1;
						$stdays=$days;
			}
			else
			{
			$days=CalculateRemainingDays($task_date_ref,$stask_target_date)+0;
			if($days==1)
			$subtask_days="<span style='color:#ff0000;'><strong>OD by ".$days." day</strong></span>";
                         else
                        $subtask_days="<span style='color:#ff0000;'><strong>OD by ".$days." days</strong></span>";
						$sttype=2;
						$stdays=$days;
			} 
			}
			
			$sub_task_name=stripslashes($sub_task_name);  
			$sub_task_details=stripslashes($sub_task_details); 
			
		 
			
			if(mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.id), A.sub_task_name FROM t_task_sub_allocation AS A inner join t_task_tb AS B ON A.id=B.sub_task_id WHERE A.del=1 AND B.del=1  AND B.task_date<'$task_date_ref' AND B.task_status=1  AND (B.task_approve='W' OR B.task_approve='AP') $member_search_a $member_search_b   AND A.task_id='$task_id'  AND B.task_id='$task_id'  AND A.id='$sub_task_id' AND B.sub_task_id='$sub_task_id'"))==0)
			{ 
			if(in_array($task_id.'___'.$sub_task_id,$pending_task_details)==false) 
			{
			   if($allow_individual_search==0 || ($allow_individual_search==1 && ($individual_search_type=='total' ||
		  ($individual_search_type=='today' && $stdays==0 && $sttype==1) ||
		  ($individual_search_type=='tomorrow' && $stdays==1 && $sttype==1) ||
		  ($individual_search_type=='dtdays' && $stdays>1 && $sttype==1) ||
		  ($individual_search_type=='oyday' && $stdays==1 && $sttype==2) ||
		  ($individual_search_type=='otday' && $stdays>1 && $sttype==2) 
		 
		  ))) 
			 {
			 
			$previous_task_history='';
			$sql_task=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM t_task_tb WHERE del=1 AND staff_id='$member_id_ref' AND task_id='$task_id' AND sub_task_id='$sub_task_id' ORDER BY task_date DESC");
			if(mysqli_num_rows($sql_task)>0)
			{
			  $frow_check=mysqli_fetch_array($sql_task);
			  $task_approve=$frow_check['task_approve'];
			  if($task_approve=='NA')
			  $rejcolor="style='color:#FF0000;' title='Task Reject'";
			  else
			  $rejcolor="";
			  
			  $previous_task_history='<a data-bs-toggle="modal" data-bs-target="#myModal2"  onclick="call_subtask_details(\''.$member_id_ref.'\',\''.$client_id.'\',\''.$task_id.'\',\''.$sub_task_id.'\')" class="task_details" '.$rejcolor.'> Review history  </a>';
			}
			
			 
			 if($sub_task_details)
			 {
			$task_note='<br><a data-bs-toggle="modal" data-bs-target="#myModal2"  onclick="call_subtaskdetails('.$counter.')" class="task_details">Details click here </a>'; 
			$task_note_details.='<textarea   name="subtask_description[]" id="subtask_description_'.$counter.'" style="display:none;" >'.htmlentities($sub_task_details, ENT_QUOTES).'</textarea>';
			$counter++;
            }
			else
			$task_note='';
			$associate_emp_list='';
			$sub_empid_list=explode(',',$sub_empid);
			foreach($sub_empid_list as $semp)
			{
			$semp=trim($semp);
			if($semp)
			{
				if($employee_name_list1[$semp]=='')
				{
				$row_sql=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT staff_name, staff_initial FROM staff_profile_tb WHERE del=1 AND staff_id="'.$semp.'"'));	    
				$employee_name_list1[$semp]=trim($row_sql[0].' '.$row_sql[1]);
				}
				if($semp!=$member_id_ref)
				$associate_emp_list.=$employee_name_list1[$semp].', '; 			 
			} 				
			}
			$diff = abs(strtotime($stask_target_date) - strtotime($stask_start_date)); 
			$days = floor(($diff/(60*60*24))); 
			if($days>0)
			$actual_days=($days+1).' days';
			else
			$actual_days='1 day';
			 $tkey=date('Ymd',strtotime($stask_target_date)) ;
			 $task_details_temp[$tkey][]='
                              <td >
								 <span class="main_task_names">'.$task_name.'<br></span>
								<span class="sub_task_names"><strong>'.$sub_job_id.' | '.$sub_task_name.'</strong></span><br><span class="task_time_status">'.$client_name.' | '.$task_priority.' | '.$created_by.'<br>'.$temp_task_date.' | '.$actual_days.$previous_task_history.$task_note.'</span>    
								</td> 
								<td >'.substr($associate_emp_list,0,-2).'</td> 
								<td >'.$subtask_days.'</td>
								<td >&nbsp;</td>
                              </tr> ';
				}
			}
			}
            }
			
			}
			}
			 /*
			 //////////////////////////////////////////////////////////////////////////
			//////////////////////Main Task Details///////////////////////////////////
			//////////////////////////////////////////////////////////////////////////	
			else
			{
			$ns_sql_select="SELECT * FROM t_task_allocation WHERE del=1 AND id='$task_id' $member_search $task_search ORDER BY start_date ASC";  
			$ns_result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $ns_sql_select);
			if(mysqli_num_rows($ns_result_select)>0)
			{

			if(mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.id) FROM t_task_allocation AS A inner join t_task_tb AS B ON A.id=B.task_id WHERE A.del=1 AND B.del=1  AND B.task_date<'$task_date_ref' AND B.task_status=1  AND (B.task_approve='W' OR B.task_approve='AP') $member_search_a $member_search_b   AND A.id='$task_id'  AND B.task_id='$task_id'"))==0)
			{ 
			if(in_array($task_id.'___',$pending_task_details)==false) 
			{
			
			 if($allow_individual_search==0 || ($allow_individual_search==1 && ($individual_search_type=='total' ||
		  ($individual_search_type=='today' && $mtdays==0 && $mttype==1) ||
		  ($individual_search_type=='tomorrow' && $mtdays==1 && $mttype==1) ||
		  ($individual_search_type=='dtdays' && $mtdays>1 && $mttype==1) ||
		  ($individual_search_type=='oyday' && $mtdays==1 && $mttype==2) ||
		  ($individual_search_type=='otday' && $mtdays>1 && $mttype==2)  
		 
		  ))) 
			 {
			 $task_details_temp[0][]='
                                <td >'.$client_name.'</td>
								<td >'.$task_name.'</td>
								<td nowrap>'.$task_start_date.'</td>
								<td nowrap>'.$task_target_date.'</td>
								<td >'.$task_days.'</td>
								<td >&nbsp;</td>
								<td >&nbsp;</td>
								<td >&nbsp;</td>
								<td >&nbsp;</td> 
                              </tr>';
			 }
			}
			}
			}
			}
 			//////////////////////////////////////////////////////////////////////////
			//////////////////////Main Task Details///////////////////////////////////
			//////////////////////////////////////////////////////////////////////////	
			*/
			 krsort($task_details_temp);
			 foreach($task_details_temp as $tid =>$ttemp)
			 { 
			 foreach($task_details_temp[$tid] as $taskdetails)
			 {  
			 if(sizeof($pending_onging_task_details[$member_id_ref])==0)
			 $pending_onging_task_details[$member_id_ref][]='<td nowrap>'.$employee_name_list[$member_id_ref].'</td>'.$taskdetails;
			 else			 
			 $pending_onging_task_details[$member_id_ref][]='<td>&nbsp;</td>'.$taskdetails;
			 }
			 }
			 
			}
			 
			
			} 
			$counter=1;
			$final_details='';
			foreach($employee_name_list as $member_id_ref => $mtemp)
		    {
			$bgcolor='bgcolor="#F4F4F4"';
                        $scounter=1;
			foreach($pending_onging_task_details[$member_id_ref] as $member_id_ref)
		    {
			$final_details.='<tr '.$bgcolor.'><td>'.$counter.'.'.str_pad($scounter,2,'0',STR_PAD_LEFT).'</td>'.$member_id_ref;
			$bgcolor='';
			$scounter++;
			}
			if($scounter>1)
			$counter++;
			}
			
			echo $final_details;
			
			
							
							?>
							</tbody>
							</table>
							 </div>
										<?PHP 
										
										} ?>
										  </div>
                                      </div>
								
                                  </form>
								  <?PHP echo $task_note_details ?>
                              </div>

							   <!-- sample modal content -->
   <div id="myModal2" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
      <div class="modal-dialog">
         <div class="modal-content">
             <div class="modal-header">
                 <h5 class="modal-title" id="myModalLabel">Task Details</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"
                                                            aria-label="Close">
        </button>
            </div>
			<div class="modal-body" id="subtask_details_id"> 
			</div>
  <div class="modal-footer">
     <button type="button" class="btn btn-light"  data-bs-dismiss="modal">Close</button>
     <input type="hidden" id="confirm" name="confirm" value=""/> &nbsp; &nbsp;
             <button type="button" class="btn btn-primary " type="submit" value="Confirm" name="delete" >Confirm </button>
            </div>
</div><!-- /.modal-content -->
</div><!-- /.modal-dialog -->
 </div><!-- /.modal -->
						
						  <?PHP  echo $report;  ?> 
						   </div>
                      </section></div>
           
			    
			     
				 </aside>   
							  
             	<!-- last div container-->	 
	
		 </div>
      </div>
      </div>
      <!--main content end-->
  </div>
  
  
  
  
  
            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            <script>document.write(new Date().getFullYear())</script> &copy; <?PHP  echo ADMIN_TITLE ?>.
                        </div>
                   
                    </div>
                </div>
            </footer>
        </div>
        <!-- end main content-->

    </div>
    <!-- END layout-wrapper -->
    <?PHP     echo $basic_theme_details_array['theme']; ?>

   <?PHP  echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'];  ?>
<script type="text/javascript">
$(document).ready(function() { 
$('#task_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0});			
}); 
function call_subtaskdetails(i)
{ 
var tdetails=document.getElementById('subtask_description_'+i).value; 
document.getElementById('subtask_details_id').innerHTML=tdetails; 
}
 function call_print()
{
var content=document.getElementById('print_content').innerHTML;
var pwin=window.open('','print_content',"scrollbars=yes");
pwin.document.open();
pwin.document.write('<html><link href="css/style_print.css" rel="stylesheet"><body onload="window.print()" style="margin:50px;">'+content+'</body></html>');
pwin.document.close(); 
setTimeout(function(){},1000);
}
 function call_subtask_details(empid, client_id, task_id, sub_task_id)
 { 
 
     $.ajax({
		type:"GET",
		url:"task_assigned_more.php?empid="+empid+"&client_id="+client_id+"&task_id="+task_id+"&sub_task_id="+sub_task_id+"&from_date=&to_date=&flag=3",
		cache:false,
		success:function(rsponse)
			{			
			 $("#subtask_details_id").html(rsponse);
			 $('#myModal2').modal('show');	 
			}
		});
 }
</script>
<?PHP 
function CalculateRemainingDays($targetDate,$currentDate)
{
$days=0;
$targetDate=date('Y-m-d',strtotime($targetDate));
$currentDate=date('Y-m-d',strtotime($currentDate)); 
$diff = abs(strtotime($targetDate) - strtotime($currentDate)); 
$days = floor(($diff/(60*60*24))); 
return $days;
}
?>
 
  </body>
</html>