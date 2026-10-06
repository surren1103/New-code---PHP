<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_staff_page_gate(basename(__FILE__)); // deny before any POST/write below runs
include('task_config.php');
$a_username=$_SESSION['stclgusername_login'];
$email_postion_search_str=getMemberCurrent($a_username);

if($_SERVER['REQUEST_METHOD']=='POST')
{
$form_reset=$_POST['form_reset'];
if($_SESSION['check_form_submit']!=$form_reset)
{
$_SESSION['check_form_submit']=$form_reset;
if($_POST['Submit']=='Save')
{ 
$member_id=$_POST['member_id'];
$task_date=$_POST['task_date'];
$tid=$_POST['tid'];
$task_id=$_POST['task_id'];
$sub_task_id=$_POST['sub_task_id'];
$task_hour =$_POST['task_hour'];
$task_minutes=$_POST['task_minutes'];
$task_name =$_POST['task_name'];
$task_status =$_POST['task_status'];
$client_id =$_POST['client_id'];
$att_status =$_POST['att_status'];
$attendance_id=$_POST['attendance_id'];
$in_hour =$_POST['in_hour'];
$in_minutes=$_POST['in_minutes'];
$out_hour =$_POST['out_hour'];
$out_minutes=$_POST['out_minutes'];
if($att_status==1)
{
if(is_numeric($in_hour))
$in_hour=str_pad(addslashes($in_hour),2,"0",STR_PAD_LEFT);
else
$in_hour='00';
if(is_numeric($in_minutes))
$in_minutes=str_pad(addslashes($in_minutes),2,"0",STR_PAD_LEFT);
else
$in_minutes='00';
 
$in_time=$in_hour.":".$in_minutes.":00";

if(is_numeric($out_hour))
$out_hour=str_pad(addslashes($out_hour),2,"0",STR_PAD_LEFT);
else
$out_hour='00';
if(is_numeric($out_minutes))
$out_minutes=str_pad(addslashes($out_minutes),2,"0",STR_PAD_LEFT);
else
$out_minutes='00'; 
$out_time=$out_hour.":".$out_minutes.":00";
}else{
$in_time="00:00:00";
$out_time="00:00:00";
}
 
$member_id=addslashes($member_id);
if($task_date)
{
$task_date=date('Y-m-d',strtotime($task_date));

if($attendance_id=='')
{
  
if(WORKING_INOUT==1) {  		
$result1=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO t_task_att(staff_id, att_date, attendance, in_time, out_time, created_dt, created_ip, created_by) VALUES ('$member_id', '$task_date', '$att_status', '$in_time', '$out_time',   '$a_user_dt', '$a_user_ip', '$a_username')");
}
else
{ 
$result1=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO t_task_att(staff_id, att_date, attendance,  created_dt, created_ip, created_by) VALUES ('$member_id', '$task_date', '$att_status',   '$a_user_dt', '$a_user_ip', '$a_username')");
}
}
else
{
if(WORKING_INOUT==1) {  
$result1=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE t_task_att SET attendance= "'.$att_status.'",in_time= "'.$in_time.'",out_time= "'.$out_time.'", updated_by= "'.$a_username.'", updated_ip= "'.$a_user_ip.'", updated_dt = "'.$a_user_dt.'" where del=1  AND  id ="'.$attendance_id.'"');
}
else
{ 
$result1=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE t_task_att SET attendance= "'.$att_status.'",  updated_by= "'.$a_username.'", updated_ip= "'.$a_user_ip.'", updated_dt = "'.$a_user_dt.'" where del=1  AND  id ="'.$attendance_id.'"');
}

}
}
/*mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE t_task_tb SET del= "0",  updated_by= "'.$a_username.'", updated_ip= "'.$a_user_ip.'", updated_dt = "'.$a_user_dt.'" where del=1 AND  task_date ="'.$task_date.'" AND  staff_id ="'.$member_id.'"');*/
for($i=0;$i<sizeof($task_id);$i++)
{
$task_id[$i]=addslashes($task_id[$i]);
$sub_task_id[$i]=addslashes($sub_task_id[$i]);
$task_name[$i]=addslashes($task_name[$i]);
$time_check=$task_hour[$i].$task_minutes[$i];
if(is_numeric($task_hour[$i]))
$task_hour[$i]=str_pad(addslashes($task_hour[$i]),2,"0",STR_PAD_LEFT);
else
$task_hour[$i]='00';
if(is_numeric($task_minutes[$i]))
$task_minutes[$i]=str_pad(addslashes($task_minutes[$i]),2,"0",STR_PAD_LEFT);
else
$task_minutes[$i]='00';
 

$ttimt=$task_hour[$i].":".$task_minutes[$i].":00";

if($tid[$i]=="")
{
if(($task_id[$i]=='Miscellaneous' && $sub_task_id[$i]!='') || ($task_id[$i]!='Miscellaneous'))
{ 
$temp_col_name='';
$temp_col_value='';
if(WORKING_HOURS==1) 
{
$temp_col_name=" no_hours, ";
$temp_col_value=" '$ttimt', ";
}
if(WORKING_COMMENTS==1) 
{
$temp_col_name.="  task_details, ";
$temp_col_value.=" '$task_name[$i]', ";
}

if($time_check!='' || trim($task_name[$i])!='' || $task_status[$i]==1 || $temp_col_name=='')
{


$sql_query="INSERT INTO t_task_tb(staff_id, task_date, client_id, task_id, sub_task_id, task_status, $temp_col_name created_dt, created_ip, created_by) VALUES ('$member_id', '$task_date',  '$client_id[$i]',   '$task_id[$i]', '$sub_task_id[$i]',    '$task_status[$i]', $temp_col_value '$a_user_dt', '$a_user_ip', '$a_username') "; 
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}

}
}else if($tid[$i]){


$temp_col_name='' ;
if(WORKING_HOURS==1) 
{
$temp_col_name='
no_hours= "'.$ttimt.'",'; 
}
if(WORKING_COMMENTS==1) 
{
$temp_col_name.='
task_details= "'.$task_name[$i].'", '; 
}

$sql_query='UPDATE t_task_tb SET
client_id= "'.$client_id[$i].'", 
sub_task_id= "'.$sub_task_id[$i].'", 
'.$temp_col_name.'
task_status= "'.$task_status[$i].'",  
del=1,
updated_by= "'.$a_username.'",
updated_ip= "'.$a_user_ip.'", 
updated_dt = "'.$a_user_dt.'" 
where id ="'.$tid[$i].'"'; 
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}
}
if($result || $result1)
{
$report='<br><div class="alert alert-success alert-dismissible fade show" role="alert"><i class="uil uil-user-check  me-2"></i><strong>Success!</strong> Your details are updated... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
///////////////Update Log////////////////
$log_object=array($url_ref,$opt,'Successful',$task_date,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,$opt,'Unsuccessful',$task_date,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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


function CalculateRemainingDays($task_start_date,$task_target_date,$task_date_ref)
{
$days=0;
$diff=0;
if($task_start_date && $task_start_date!='0000-00-00 00:00:00')
$task_start_date=date('d-m-Y',strtotime($task_start_date));
else $task_start_date='';
if($task_target_date && $task_target_date!='0000-00-00 00:00:00')
$task_target_date=date('d-m-Y',strtotime($task_target_date));
else  $task_target_date=''; 

$diff = abs(strtotime($task_target_date) - strtotime($task_start_date)); 
$days = floor(($diff/(60*60*24))); 
if($days>0)
$actual_days=($days+1).' days';
else
$actual_days='1 day';


if($task_target_date)
{	  
if(strtotime($task_target_date) >= strtotime($task_date_ref))
{ 
$diff = abs(strtotime($task_target_date) - strtotime($task_date_ref)); 
$days = floor(($diff/(60*60*24))); 
if($days>1)	$sstr='s';	else $sstr='';
if($days==0)
$task_days="<span style='color:#F8C581; white-space:nowrap;'>Last day</span>";
else
$task_days="<span style='color:#88FF88; white-space:nowrap;'>".$days." day".$sstr." remain</span>";
}
else
{ 
$diff = abs(strtotime($task_date_ref) - strtotime($task_target_date)); 
$days = floor(($diff/(60*60*24))); 
if($days>1)	$sstr='s';	else $sstr='';
$task_days="<span style='color:#FF3737; white-space:nowrap;'>OD by ".$days." day".$sstr."</span>";
} 
} 
return $actual_days.' | '.$task_days;
}
 
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP  echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>
    <style>.datetimepicker th.prev, .datetimepicker th.switch, .datetimepicker th.next{	visibility:hidden!important; height:0px; margin:0px; padding:0px; font-size:0px; }
.input-group input{width:60px!important}
.t_status{font-weight: normal; padding: 0px 5px;}
table{  table-layout: fixed;  }
table td {height:45px;}
.task-name{min-width:250px;}
.task_details{ text-decoration:underline;}
.task_details:hover{text-decoration:none;}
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
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post"  enctype="multipart/form-data">
								  
							<?PHP
							
							 $member_id_ref=$_POST['member_id'];
	                         $task_date_ref=$_POST['task_date'];
						 	 if($task_date_ref=='')
							 $task_date_ref=date('d-m-Y');
							 $task_date_ref1=date('Y-m-d',strtotime($task_date_ref)); 
                             $task_date_time_ref=$task_date_ref1.' '.date('H:i:s');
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
							 
							
							$sql="SELECT A.staff_id, A.staff_name, A.staff_initial  FROM  staff_profile_tb AS A inner join  staff_designation_tb AS B ON A.id=B.staff_id  WHERE A.del=1  AND B.del=1  AND B.from_date <= '$task_date_ref1' AND ( B.to_date = '0000-00-00' OR B.to_date >= '$task_date_ref1') $comm_member_search_str  ORDER BY A.staff_id ASC"; 
						 
						 
							$mResult=memberProfile('', $sql);   
							if(sizeof($mResult)==1 || sizeof($mResult)==0)
							{
							 echo '<input name="member_id" id="member_id" type="hidden" value="'.$a_username.'">';
							 $member_id_ref=$a_username;
							 $page_edit_options=0;
							}  
							else
							{
							 $page_edit_options=1;
							?>	   
							  
						  <div class="form-group mt-3 ">
								  <label for="news_title" class="control-label col-sm-2">Employee<span class="text-danger" >*</span></label>                                  <div class="col-sm-3"> 
						  <select class="form-select  input-sm" name="member_id" id="member_id" onChange="this.form.submit()" >
							  <option value="">--Select--</option>
							   <?PHP   
								foreach($mResult as $member_id => $member_name) 
								{			 
								
								if($member_id==$member_id_ref)
								echo '<option value="'.$member_id.'" selected>'.stripslashes($member_name).'</option>';
								else
								echo '<option value="'.$member_id.'">'.stripslashes($member_name).'</option>';
								
								} 
							  ?>
							</select>
						  </div>
						  </div>	
								<?PHP } ?>
								  <div class="form-group mt-3 ">
                                          <label for="news_title" class="control-label col-sm-2">Date <span class="text-danger" >*</span></label>                                  <div class="col-sm-2"> 
										  <input class="form-control input-sm calendar" name="task_date" id="task_date" readonly value="<?PHP echo $task_date_ref ?>" onChange="this.form.submit()" > 
                                          </div>
                                  </div>									  
 
     <?PHP if($member_id_ref && $task_date_ref && strtotime(date('d-m-Y'))>=strtotime($task_date_ref) && (strtotime('-70 days')<=strtotime($task_date_ref) || $page_edit_options==1) ){ 
	 $task_date_ref=date('Y-m-d',strtotime($task_date_ref));
	$sql_att="SELECT id, attendance,in_time,out_time FROM t_task_att WHERE del=1 AND  att_date='$task_date_ref' AND  staff_id='$member_id_ref'";  
	$result_att=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_att); 
	$c1=$c2=$att_id=$att_hidden='';
	$att_status_label='Present';
	if(mysqli_num_rows($result_att)>0)
	{
	$row_att=mysqli_fetch_array($result_att); 
	$attendance_id= $row_att[0];
	$attendance= $row_att[1];
	$in_time= $row_att[2];
	$out_time= $row_att[3];
	
	$ih=$im=$oh=$oh='';
	
			if($in_time)
			{
			$in_time_temp=explode(':',$in_time);
			$ih=$in_time_temp[0];
			$im=$in_time_temp[1];
			}
			if($out_time)
			{
			$out_time_temp=explode(':',$out_time);
			$oh=$out_time_temp[0];
			$om=$out_time_temp[1];
			}
	if($attendance==0)
	{
	$c2='checked';
	$att_hidden=' style="display:none;"';
	$att_status_label='Absent';
	}
	else
	$c1='checked';
	}
	else
	$c1='checked';
     $att_status_hidden='';
	 if($page_edit_options==1 || $attendance_id=='' || $attendance==1)	
	 $att_status_label='';
	 else 
	 $att_status_hidden=' style="display:none;" ';
	 
	 
 
							////////////////Working IN OUT Start/////////////////////
						?>   
	 
	  <div class="form-group mt-3" <?PHP 	if(WORKING_INOUT!=1) echo 'style="display:none;"'; ?> >
                                          <label for="news_title" class="control-label col-sm-2">Attendance <span class="text-danger" >*</span></label>                                  <div class="col-sm-2" <?PHP echo $att_status_hidden ?>> 
									
			<label class="t_status" title="Present"><input class="form-check-input" type="radio" name="att_status" id="att_status1" Value="1" <?PHP echo $c1 ?> onClick="call_attendance()"> Present</label>
			<label class="t_status" title="Absent"><input class="form-check-input" type="radio" name="att_status" id="att_status2" Value="0" <?PHP echo $c2 ?> onClick="call_attendance()"> Absent</label>
			<input type="hidden" name="attendance_id" value="<?PHP echo $attendance_id ?>" />
                                          </div>
										   <div class="col-sm-2"><?PHP echo $att_status_label ?></div>
										   
                                  </div> 
							<div  id="task-entry" <?PHP echo $att_hidden ?>>
							<?PHP 
							////////////////Working IN OUT Start/////////////////////
							if(WORKING_INOUT==1) { ?>
							
							 <div class="form-group mt-3" >	
						  
                                          <label for="news_title" class="control-label col-sm-2" style="padding-top: 0px;">Time IN<br> <span style="font-size:10px;">(24 Hrs)</span></label>    
								<div class="col-sm-1" style="margin-right: 50px;"><div  class="input-group " style="width: 100px;">
			<input class="form-control valid" name="in_hour" id="in_hour" placeholder="HH" type="text" maxlength="2" value="<?PHP echo $ih?>" onKeyUp="validatenumber(this)"><span style="padding: 6px 2px 5px;" class="input-group-addon">:</span><input class="form-control valid"  name="in_minutes" id="in_minutes" placeholder="MM"  type="text" maxlength="2" value="<?PHP echo $im?>" onKeyUp="validatenumber(this)">
            </div>	</div>     <label for="news_title" class="control-label col-sm-1" style="padding-right:0px; padding-top: 0px;">Time OUT<br> <span style="font-size:10px;">(24 Hrs)</span></label>    
								<div class="col-sm-2" style="padding-left:0px;"><div  class="input-group " style="width: 100px;">
			<input class="form-control valid" name="out_hour" id="out_hour" placeholder="HH" type="text" maxlength="2" value="<?PHP echo $oh?>" onKeyUp="validatenumber(this)">
			<span style="padding: 6px 2px 5px;" class="input-group-addon">:</span>
			<input class="form-control valid"  name="out_minutes" id="out_minutes" placeholder="MM"  type="text" maxlength="2" value="<?PHP echo $om?>" onKeyUp="validatenumber(this)">
            </div></div>	<?PHP }
			////////////////Working IN OUT End/////////////////////
			 ?>	     		  	
								                    </div>        
									 <div class="form-group mt-3 ">
									 <div class="col-sm-10"  >
									   <div class="table-responsive"><table class="table table-bordered"  >
                            <thead>
                              <tr> 
                                <th width="350" style="background-color:#CCCCCC;">Task</th>
               <?PHP if(WORKING_HOURS==1) echo'<th width="150" nowrap style="background-color:#DDDDDD;" class="working_time">No. of Hours</th>'; ?>  
				<th width="200" style="background-color:#EEEEEE;">Status</th> 
				<?PHP if(WORKING_COMMENTS==1) echo'<th width="300" style="background-color:#EEEEEE;" class="working_comments">Remarks</th>'; ?>
				  
                              </tr>
                            </thead>
                            <tbody>
				<?PHP	
            $gSubTask=getSTask();
    
			$tcolspan=2;
			if(WORKING_HOURS==1)
			$tcolspan++;
			if(WORKING_COMMENTS==1)
			$tcolspan++;
			
			$member_search="AND (staff_id='$member_id_ref' OR staff_id LIKE '$member_id_ref,%' OR staff_id LIKE '%,$member_id_ref' OR staff_id LIKE '%,$member_id_ref,%')   "; 
			
			$member_search_a="AND (A.staff_id='$member_id_ref' OR A.staff_id LIKE '$member_id_ref,%' OR A.staff_id LIKE '%,$member_id_ref' OR A.staff_id LIKE '%,$member_id_ref,%')   ";
			$member_search_b="AND (B.staff_id='$member_id_ref' OR B.staff_id LIKE '$member_id_ref,%' OR B.staff_id LIKE '%,$member_id_ref' OR B.staff_id LIKE '%,$member_id_ref,%')   "; 
			//AND start_date<='$task_date_ref'
			$task_search="  AND target_date>='$task_date_ref'  ";  
			$counter=0;
		    $pending_task_details=array();
			$task_note_details='';
		 $task_created_by='';
		 if($a_username!=$member_id_ref && strtolower($a_username)!='igrapix')
	          $task_created_by=' AND A.created_by="'.$a_username.'" ';
		$priority_array=array('High' => 'color:#E02700;', 'Medium' => 'color:#F07007;','Low' =>'color:#327393;');
            $employee_name_list1=array();
    
            
    

			//$sql_select="SELECT * FROM t_task_allocation WHERE del=1 AND status='Open' $member_search ORDER BY FIELD(priority, 'High','Medium','Low'), target_date ASC"; 
            $previous_client_name='';
$sql_select="SELECT A.id,A.task_name,A.client_id,A.start_date,A.target_date,B.client_name, A.priority, A.created_by FROM t_task_allocation AS A INNER JOIN t_client_master AS B ON A.client_id=B.id WHERE A.del=1 AND B.del=1 AND (A.status='Open' OR (A.status='Onhold' AND (A.closed_date='0000-00-00' OR A.closed_date>'$task_date_ref'))) AND DATE(A.start_date)<='$task_date_ref' $member_search_a $task_created_by ORDER BY B.client_name ASC, FIELD(A.priority, 'High','Medium','Low')"; 
 			
			$result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
			while(($row_select=mysqli_fetch_array($result_select))!=false)
			{
			$task_id= $row_select[0];
			$task_name= $row_select[1];
			$client_id= $row_select[2];
		  	$task_start_date=$row_select[3];
	  		$task_target_date=$row_select[4];
	  		$task_priority=$row_select[6];
	  		$created_by=$row_select[7];
			$task_name=stripslashes($task_name); 
			if($mResult[$created_by]=='')
			{
			$mResult1=memberProfile($created_by, '');  
			$mResult[$created_by]=$mResult1[1]?$mResult1[1]:$created_by;
			}
			$created_by=$mResult[$created_by];

			$task_priority='<span style="'.$priority_array[$task_priority].' font-weight:bold;">'.substr($task_priority,0,1).'</span>';
			
			
			/*$sql_client=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  t_client_master WHERE del=1 AND id="'.$client_id.'"');
			$row_client=mysqli_fetch_array($sql_client); */
			$client_name=$row_select[5];
			$client_name=stripslashes($client_name); 
			
			$task_details_list='';  
			$sub_sql_select="SELECT DISTINCT(A.id), A.sub_task_name, A.sub_task_details, A.start_date, A.target_date, A.sub_task_id, A.report_type, A.staff_id FROM t_task_sub_allocation AS A inner join t_task_tb AS B ON A.id=B.sub_task_id WHERE A.del=1 AND DATE(A.start_date)<='$task_date_ref' AND B.del=1  AND B.task_date<'$task_date_ref' AND (B.task_status=0 OR (B.task_status=1  AND B.task_approve='NA')) $member_search_a $member_search_b   AND A.task_id='$task_id' ORDER BY A.target_date ASC";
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
			$sub_report_type=$sub_row_select[6]; 
            $sub_empid=$sub_row_select[7];
			$sub_task_name=stripslashes($sub_task_name);  
			$sub_task_details=stripslashes($sub_task_details);  
            $allow_stask=1;
            $stask_format=$gSubTask[$sub_report_type]+0;   
            if($stask_format>1){
                $ttype_array=array('start_date' => $stask_start_date, 'target_date' => $stask_target_date);
                $allow_stask=checkSTask($stask_format, $task_date_time_ref, $ttype_array);
            }       
            if($allow_stask==1){
		 
			if(mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.id), A.sub_task_name FROM t_task_sub_allocation AS A inner join t_task_tb AS B ON A.id=B.sub_task_id WHERE A.del=1 AND DATE(A.start_date)<='$task_date_ref'  AND B.del=1  AND B.task_date<'$task_date_ref' AND B.task_status=1  AND (B.task_approve='W' OR B.task_approve='AP') $member_search_a $member_search_b   AND A.task_id='$task_id'  AND B.task_id='$task_id'  AND A.id='$sub_task_id' AND B.sub_task_id='$sub_task_id'"))==0)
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
			  
			  $previous_task_history='<a data-bs-toggle="modal" data-bs-target="#myModal2"  onclick="call_subtask_details(\''.$member_id_ref.'\',\''.$client_id.'\',\''.$task_id.'\',\''.$sub_task_id.'\')" class="task_details" '.$rejcolor.'> Details  </a>';
			}
			
			
			$sql_task=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM t_task_tb WHERE del=1 AND staff_id='$member_id_ref' AND task_id='$task_id' AND sub_task_id='$sub_task_id' AND task_date='$task_date_ref' ");
			$row_task=mysqli_fetch_array($sql_task);
			$tid=$row_task['id'];
			$no_hours=$row_task['no_hours'];
			$task_status=$row_task['task_status'];
			$task_details=$row_task['task_details'];
			$task_details=stripslashes($task_details);
			$hh=$mm='';
			if($no_hours)
			{
			$no_hours_temp=explode(':',$no_hours);
			$hh=$no_hours_temp[0];
			$mm=$no_hours_temp[1];
			} 
			$pending_task_details[]=$task_id.'___'.$sub_task_id;
			$status_text='';
			if($task_status==1)
			{
			$task_status_details='
			<label class="t_status" title="Completed"><input class="form-check-input" type="radio" name="task_status['.$counter.']" id="task_status['.$counter.']" Value="1" checked> C</label>
			<label class="t_status" title="Pending"><input class="form-check-input" type="radio" name="task_status['.$counter.']" id="task_status['.$counter.']" Value="0"> P</label>';
			$status_text='Completed';
			}
			else
			{
			$task_status_details='
			<label class="t_status" title="Completed"><input class="form-check-input" type="radio" name="task_status['.$counter.']" id="task_status['.$counter.']" Value="1"> C</label>
			<label class="t_status" title="Pending"><input class="form-check-input" type="radio" name="task_status['.$counter.']" id="task_status['.$counter.']" Value="0" checked> P</label>';
			$status_text='Pending';
			}
			 
			 if($sub_task_details)
			 {
			$task_note='<br><a data-bs-toggle="modal" data-bs-target="#myModal2"  onclick="call_subtaskdetails('.$counter.')" class="task_details"> Details click here </a>';
			$sub_task_details='<h4><strong>'.$sub_job_id.'</strong> - '.$task_name.'<br>'.$sub_task_name.'</h4>'.$sub_task_details;
			$task_note_details.='
<textarea   name="subtask_description[]" id="subtask_description_'.$counter.'" style="display:none;" >'.htmlentities($sub_task_details, ENT_QUOTES).'</textarea>';
            }
			else
			$task_note='';
			
			if(mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM t_task_tb WHERE del=1 AND staff_id='$member_id_ref' AND task_id='$task_id' AND sub_task_id='$sub_task_id' AND task_date>'$task_date_ref' "))>0)
			{
			  $style_hidden="style='display:none;'";
			  $style_hidden1="style='display:none;'";
			  if($no_hours)
			  $working_hr_text=substr($no_hours,0,-3); 
			  else $working_hr_text='-';
			  $status_remarks=$task_details;
			  if($page_edit_options==1)
			  {
			  $working_hr_text='';
			  $style_hidden1='';
			  $status_remarks='';
			  }
			}
			else
			{
			  $style_hidden1='';
			  $style_hidden="";
			  $status_text='';
			  $working_hr_text='';
			  $status_remarks='';
			}
            if($stask_start_date==$stask_target_date)
			$temp_task_date=date('d-m-Y h:i a',strtotime($stask_start_date));
			else
			$temp_task_date=date('d-m-Y h:i a',strtotime($stask_start_date)).' to '.date('d-m-Y h:i a',strtotime($stask_target_date));
                
                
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
                if($associate_emp_list)
                $associate_emp_list='<br><span class="task_time_status">Associated: '.substr($associate_emp_list,0,-2).'</span>';
                
                
                
                
			
			$task_details_list.='<tr class="odd gradeX"> 
			<td><span class="main_task_names">'.$task_name.' | '.$task_priority.' | '.$created_by.'<br></span><span class="sub_task_names"><strong>'.$sub_job_id.' | '.$sub_task_name.'</strong></span>'.$associate_emp_list.'<br><span class="task_time_status">'.$temp_task_date.' | '.CalculateRemainingDays($stask_start_date,$stask_target_date,$task_date_ref).$task_note.'</span>   
			<input name="tid[]" id="tid[]" type="hidden" value="'.$tid.'"  >
			<input name="task_id[]" id="task_id[]" type="hidden" value="'.$task_id.'"  >
			<input name="client_id[]" id="client_id[]" type="hidden" value="'.$client_id.'"  > 
			<input name="sub_task_id[]" id="sub_task_id[]" type="hidden" value="'.$sub_task_id.'"  ></td>
			'.((WORKING_HOURS==1)?'<td class="working_time"><div class="input-group m-bot15" '.$style_hidden1.'>
			<input class="form-control valid" name="task_hour[]" id="task_hour[]" placeholder="HH" type="text" value="'.$hh.'"  maxlength="2" onKeyUp="validatenumber(this)"> <span style="padding: 6px 2px 5px;" class="input-group-addon">:</span>
			<input class="form-control valid"  name="task_minutes[]" id="task_minutes[]" placeholder="MM"  type="text" value="'.$mm.'"  maxlength="2" onKeyUp="validatenumber(this)"> </div>'.$working_hr_text.'</td>':'').'
			<td nowrap><span '.$style_hidden.'>'.$task_status_details.'</span> '.$status_text.$previous_task_history.'</td>
			'.((WORKING_COMMENTS==1)?'<td  class="working_comments"><textarea name="task_name[]" id="task_name[]"  class="form-control task-name"   autocomplete="off" '.$style_hidden1.'>'.htmlentities($task_details, ENT_QUOTES).'</textarea>'.$status_remarks.'</td> ':'').'
			</tr>';
			$counter++;
			} 
            }
			} 
			}
			 // AND A.start_date<='$task_date_ref'
			 /*
			 //////////////////////////////////////////////////////////////////////////
			//////////////////////Main Task Details///////////////////////////////////
			//////////////////////////////////////////////////////////////////////////	
			 
			if(mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM t_task_allocation AS A INNER JOIN t_task_tb AS B ON A.id=B.task_id WHERE A.del=1 AND B.del=1 AND A.id='$task_id' AND B.task_id='$task_id' AND B.sub_task_id='' AND B.task_date<'$task_date_ref' AND (B.task_status=0 OR (B.task_status=1  AND B.task_approve='NA')) $member_search_a  $member_search_b  ORDER BY A.target_date ASC"))>0)
			{	
			//AND A.start_date<='$task_date_ref' 
			$ns_sql_select="SELECT A.id FROM t_task_allocation AS A INNER JOIN t_task_tb AS B ON A.id=B.task_id WHERE A.del=1 AND B.del=1 AND A.id='$task_id' AND B.task_id='$task_id' AND B.sub_task_id='' AND B.task_date<'$task_date_ref' AND B.task_status=1  AND (B.task_approve='W' OR B.task_approve='AP') $member_search_a  $member_search_b  ORDER BY A.start_date ASC"; 			
			$ns_result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $ns_sql_select);
			if(mysqli_num_rows($ns_result_select)==0)
			{
			$pending_task_details[]=$task_id.'___';
			$sql_task=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM t_task_tb WHERE del=1 AND staff_id='$member_id_ref' AND task_id='$task_id' AND sub_task_id='' AND task_date='$task_date_ref' ");
			$row_task=mysqli_fetch_array($sql_task);
			$tid=$row_task['id'];
			$no_hours=$row_task['no_hours'];
			$task_status=$row_task['task_status'];
			$task_details=$row_task['task_details'];
			$task_details=stripslashes($task_details);
			$hh=$mm='';
			if($no_hours)
			{
			$no_hours_temp=explode(':',$no_hours);
			$hh=$no_hours_temp[0];
			$mm=$no_hours_temp[1];
			}
			$status_text='';
			if($task_status==1)
			{
			$task_status_details='
			<label class="t_status" title="Completed"><input type="radio" name="task_status['.$counter.']" id="task_status['.$counter.']" Value="1" checked> C</label>
			<label class="t_status" title="Pending"><input type="radio" name="task_status['.$counter.']" id="task_status['.$counter.']" Value="0"> P</label>';
			$status_text='Completed';
			}
			else
			{
			$task_status_details='
			<label class="t_status" title="Completed"><input type="radio" name="task_status['.$counter.']" id="task_status['.$counter.']" Value="1"> C</label>
			<label class="t_status" title="Pending"><input type="radio" name="task_status['.$counter.']" id="task_status['.$counter.']" Value="0" checked> P</label>';
			$status_text='Pending';
			}
			
			if(mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM t_task_tb WHERE del=1 AND staff_id='$member_id_ref' AND task_id='$task_id' AND sub_task_id='' AND task_date>'$task_date_ref' "))>0)
			{
			  $style_hidden="style='display:none;'";
			  $style_hidden1="style='display:none;'";
			  if($no_hours)
			  $working_hr_text=substr($no_hours,0,-3); 
			  else $working_hr_text='-';
			  $status_remarks=$task_details;
			  if($page_edit_options==1)
			  {
			  $working_hr_text='';
			  $style_hidden1='';
			  $status_remarks='';
			  }
			}
			else
			{
			  $style_hidden1='';
			  $style_hidden="";
			  $status_text='';
			  $working_hr_text='';
			}
			
			
			$task_details_list.='<tr class="odd gradeX"> 
			<td>'.$task_name.' '.CalculateRemainingDays($task_start_date,$task_target_date,$task_date_ref).' 
			<input name="tid[]" id="tid[]" type="hidden" value="'.$tid.'"  >
			<input name="task_id[]" id="task_id[]" type="hidden" value="'.$task_id.'"  >
			<input name="client_id[]" id="client_id[]" type="hidden" value="'.$client_id.'"  > 
			<input name="sub_task_id[]" id="sub_task_id[]" type="hidden" ></td>
			<td><div class="input-group m-bot15" '.$style_hidden1.'>
			<input class="form-control valid" name="task_hour[]" id="task_hour[]" placeholder="HH" type="text" value="'.$hh.'"  maxlength="2" onKeyUp="validatenumber(this)">
			<span style="padding: 6px 2px 5px;" class="input-group-addon">:</span>
			<input class="form-control valid"  name="task_minutes[]" id="task_minutes[]" placeholder="MM"  type="text" value="'.$mm.'"  maxlength="2" onKeyUp="validatenumber(this)">
            </div>'.$working_hr_text.'</td>

			<td nowrap><span '.$style_hidden.'>'.$task_status_details.'</span> '.$status_text.'</td>
			<td><input name="task_name[]" id="task_name[]" type="text" class="form-control task-name"  value="'.htmlentities($task_details, ENT_QUOTES).'"   autocomplete="off" '.$style_hidden1.'>'.$status_remarks.'</td> 
			</tr>';
			$counter++;
			}
			}
			//////////////////////////////////////////////////////////////////////////
			//////////////////////Main Task Details///////////////////////////////////
			//////////////////////////////////////////////////////////////////////////	
			*/
			
			//$sub_sql_select="SELECT * FROM t_task_sub_allocation WHERE del=1 $member_search $task_search AND task_id='$task_id' ORDER BY start_date ASC";
			$sub_sql_select="SELECT * FROM t_task_sub_allocation WHERE del=1 AND DATE(start_date)<='$task_date_ref' $member_search   AND task_id='$task_id' ORDER BY target_date ASC";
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
            $sub_report_type=$sub_row_select['report_type']; 
            $sub_empid=$sub_row_select['staff_id'];  
            $allow_stask=1;
            $stask_format=$gSubTask[$sub_report_type]+0; 
            if($stask_format>1){
                $ttype_array=array('start_date' => $stask_start_date, 'target_date' => $stask_target_date);
                $allow_stask=checkSTask($stask_format, $task_date_time_ref, $ttype_array);
            }  
            if($allow_stask==1){
			
			$sub_task_name=stripslashes($sub_task_name);  
			$sub_task_details=stripslashes($sub_task_details); 
			
			if(mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.id), A.sub_task_name FROM t_task_sub_allocation AS A inner join t_task_tb AS B ON A.id=B.sub_task_id WHERE A.del=1 AND B.del=1  AND DATE(B.task_date)<'$task_date_ref' AND B.task_status=1  AND (B.task_approve='W' OR B.task_approve='AP') $member_search_a $member_search_b   AND A.task_id='$task_id'  AND B.task_id='$task_id'  AND A.id='$sub_task_id' AND B.sub_task_id='$sub_task_id'"))==0)
			{ 
			if(in_array($task_id.'___'.$sub_task_id,$pending_task_details)==false) 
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
			  
			  $previous_task_history='<a data-bs-toggle="modal" data-bs-target="#myModal2"  onclick="call_subtask_details(\''.$member_id_ref.'\',\''.$client_id.'\',\''.$task_id.'\',\''.$sub_task_id.'\')" class="task_details" '.$rejcolor.'> Details  </a>';
			}
			
			$sql_task=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM t_task_tb WHERE del=1 AND staff_id='$member_id_ref' AND task_id='$task_id' AND sub_task_id='$sub_task_id' AND task_date='$task_date_ref' ");
			$row_task=mysqli_fetch_array($sql_task);
			$tid=$row_task['id'];
			$no_hours=$row_task['no_hours'];
			$task_status=$row_task['task_status']; 	
			$task_details=$row_task['task_details'];
			$task_details=stripslashes($task_details);
		
			$hh=$mm='';
			if($no_hours)
			{
			$no_hours_temp=explode(':',$no_hours);
			$hh=$no_hours_temp[0];
			$mm=$no_hours_temp[1];
			}
			$status_text='';			
			if($task_status==1)
			{
			$task_status_details='
			<label class="t_status" title="Completed"><input class="form-check-input" type="radio" name="task_status['.$counter.']" id="task_status['.$counter.']" Value="1" checked> C</label>
			<label class="t_status" title="Pending"><input class="form-check-input" type="radio" name="task_status['.$counter.']" id="task_status['.$counter.']" Value="0"> P</label>';			
			$status_text='Completed';
			}
			else
			{
			$task_status_details='
			<label class="t_status" title="Completed"><input class="form-check-input" type="radio" name="task_status['.$counter.']" id="task_status['.$counter.']" Value="1"> C</label>
			<label class="t_status" title="Pending"><input class="form-check-input" type="radio" name="task_status['.$counter.']" id="task_status['.$counter.']" Value="0" checked> P</label>';
			$status_text='Pending';
			}
			
			if($sub_task_details)
			 {
			$task_note='<br><a data-bs-toggle="modal" data-bs-target="#myModal2"  onclick="call_subtaskdetails('.$counter.')" class="task_details">Details click here </a>';
			$sub_task_details='<h4><strong>'.$sub_job_id.'</strong> - '.$task_name.'<br>'.$sub_task_name.'</h4>'.$sub_task_details;
			$task_note_details.='
<textarea   name="subtask_description[]" id="subtask_description_'.$counter.'" style="display:none;" >'.htmlentities($sub_task_details, ENT_QUOTES).'</textarea>';
            }
			else
			$task_note='';
			
			if(mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM t_task_tb WHERE del=1 AND staff_id='$member_id_ref' AND task_id='$task_id' AND sub_task_id='$sub_task_id' AND task_date>'$task_date_ref' "))>0)
			{
			  $style_hidden="style='display:none;'"; 
			  $style_hidden1="style='display:none;'";
			  if($no_hours)
			  $working_hr_text=substr($no_hours,0,-3); 
			  else $working_hr_text='-';
			  $status_remarks=$task_details;
			  if($page_edit_options==1)
			  {
			  $working_hr_text='';
			  $style_hidden1='';
			  $status_remarks='';
			  }
			}
			else
			{
			  $style_hidden1='';
			  $style_hidden="";
			  $status_text='';
			  $working_hr_text='';
			  $status_remarks='';
			}
			if($stask_start_date==$stask_target_date)
			$temp_task_date=date('d-m-Y h:i a',strtotime($stask_start_date));
			else
			$temp_task_date=date('d-m-Y h:i a',strtotime($stask_start_date)).' to '.date('d-m-Y h:i a',strtotime($stask_target_date));
                
                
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
                if($associate_emp_list)
                $associate_emp_list='<br><span class="task_time_status">Associated: '.substr($associate_emp_list,0,-2).'</span>';
			
			
			$task_details_list.='<tr class="odd gradeX"> 
			<td><span class="main_task_names">'.$task_name.' | '.$task_priority.' | '.$created_by.' <br></span><span class="sub_task_names"><strong>'.$sub_job_id.' | '.$sub_task_name.'</strong></span>'.$associate_emp_list.'<br><span class="task_time_status">'.$temp_task_date.' | '.CalculateRemainingDays($stask_start_date,$stask_target_date,$task_date_ref).$task_note.'</span>  
			<input name="tid[]" id="tid[]" type="hidden" value="'.$tid.'"  >
			<input name="task_id[]" id="task_id[]" type="hidden" value="'.$task_id.'"  >
			<input name="client_id[]" id="client_id[]" type="hidden" value="'.$client_id.'"  > 
			<input name="sub_task_id[]" id="sub_task_id[]" type="hidden" value="'.$sub_task_id.'"  ></td>
			'.((WORKING_HOURS==1)?'<td class="working_time"><div class="input-group m-bot15" '.$style_hidden1.'>
			<input class="form-control valid" name="task_hour[]" id="task_hour[]" placeholder="HH" type="text" value="'.$hh.'"  maxlength="2" onKeyUp="validatenumber(this)">
			<span style="padding: 6px 2px 5px;" class="input-group-addon">:</span>
			<input class="form-control valid"  name="task_minutes[]" id="task_minutes[]" placeholder="MM"  type="text" value="'.$mm.'"  maxlength="2" onKeyUp="validatenumber(this)">
            </div>'.$working_hr_text.'</td>':'').'
			<td nowrap><span '.$style_hidden.'>'.$task_status_details.'</span> '.$status_text.$previous_task_history.'</td>
			'.((WORKING_COMMENTS==1)?'<td  class="working_comments"><textarea name="task_name[]" id="task_name[]" class="form-control task-name" autocomplete="off" '.$style_hidden1.'>'.htmlentities($task_details, ENT_QUOTES).'</textarea>'.$status_remarks.'</td>':'').' 
			</tr>';
			$counter++;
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
			$ns_sql_select="SELECT * FROM t_task_allocation WHERE del=1 AND id='$task_id' $member_search $task_search ORDER BY target_date ASC";  
			$ns_result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $ns_sql_select);
			if(mysqli_num_rows($ns_result_select)>0)
			{
			
			if(mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.id) FROM t_task_allocation AS A inner join t_task_tb AS B ON A.id=B.task_id WHERE A.del=1 AND B.del=1  AND B.task_date<'$task_date_ref' AND B.task_status=1  AND (B.task_approve='W' OR B.task_approve='AP') $member_search_a $member_search_b   AND A.id='$task_id'  AND B.task_id='$task_id'"))==0)
			{ 
			if(in_array($task_id.'___',$pending_task_details)==false) 
			{
			$sql_task=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM t_task_tb WHERE del=1 AND staff_id='$member_id_ref' AND task_id='$task_id' AND sub_task_id='' AND task_date='$task_date_ref' ");
			$row_task=mysqli_fetch_array($sql_task);
			$tid=$row_task['id'];
			$no_hours=$row_task['no_hours'];
			$task_status=$row_task['task_status'];
			$task_details=$row_task['task_details'];
			$task_details=stripslashes($task_details);
			$hh=$mm='';
			if($no_hours)
			{
			$no_hours_temp=explode(':',$no_hours);
			$hh=$no_hours_temp[0];
			$mm=$no_hours_temp[1];
			}
			$status_text='';			
			if($task_status==1)
			{
			$task_status_details='
			<label class="t_status" title="Completed"><input type="radio" name="task_status['.$counter.']" id="task_status['.$counter.']" Value="1" checked> C</label>
			<label class="t_status" title="Pending"><input type="radio" name="task_status['.$counter.']" id="task_status['.$counter.']" Value="0"> P</label>';
			$status_text='Completed';
			}
			else
			{
			$task_status_details='
			<label class="t_status" title="Completed"><input type="radio" name="task_status['.$counter.']" id="task_status['.$counter.']" Value="1"> C</label>
			<label class="t_status" title="Pending"><input type="radio" name="task_status['.$counter.']" id="task_status['.$counter.']" Value="0" checked> P</label>';
			$status_text='Pending';
			}
			
			if(mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM t_task_tb WHERE del=1 AND staff_id='$member_id_ref' AND task_id='$task_id' AND sub_task_id='' AND task_date>'$task_date_ref' "))>0)
			{
			  $style_hidden="style='display:none;'";
			  $style_hidden1="style='display:none;'";
			  if($no_hours)
			  $working_hr_text=substr($no_hours,0,-3); 
			  else $working_hr_text='-';
			  $status_remarks=$task_details;
			  if($page_edit_options==1)
			  {
			  $working_hr_text='';
			  $style_hidden1='';
			  $status_remarks='';
			  }
			}
			else
			{
			  $style_hidden1='';
			  $style_hidden="";
			  $status_text='';
			  $working_hr_text='';
			  $status_remarks='';
			}
			
			$task_details_list.='<tr class="odd gradeX"> 
			<td>'.$task_name.'  '.CalculateRemainingDays($task_start_date,$task_target_date,$task_date_ref).'  
			<input name="tid[]" id="tid[]" type="hidden" value="'.$tid.'"  >
			<input name="task_id[]" id="task_id[]" type="hidden" value="'.$task_id.'"  >
			<input name="client_id[]" id="client_id[]" type="hidden" value="'.$client_id.'"  > 
			<input name="sub_task_id[]" id="sub_task_id[]" type="hidden" ></td>
			<td><div class="input-group m-bot15" '.$style_hidden1.'>
			<input class="form-control valid" name="task_hour[]" id="task_hour[]" placeholder="HH" type="text" value="'.$hh.'"  maxlength="2" onKeyUp="validatenumber(this)">
			<span style="padding: 6px 2px 5px;" class="input-group-addon">:</span>
			<input class="form-control valid"  name="task_minutes[]" id="task_minutes[]" placeholder="MM"  type="text" value="'.$mm.'"  maxlength="2" onKeyUp="validatenumber(this)">
            </div>'.$working_hr_text.'</td>
			<td nowrap><span '.$style_hidden.'>'.$task_status_details.'</span> '.$status_text.'</td>
			<td><input name="task_name[]" id="task_name[]" type="text" class="form-control task-name"  value="'.htmlentities($task_details, ENT_QUOTES).'"   autocomplete="off" '.$style_hidden1.'>'.$status_remarks.'</td> 
			</tr>';
			$counter++;
			}
			}
			}
			}//////////////////////////////////////////////////////////////////////////
			//////////////////////Main Task Details///////////////////////////////////
			//////////////////////////////////////////////////////////////////////////	
			*/
			
			
			if($task_details_list)
			{
			if($previous_client_name!=$client_name)
			{
			$previous_client_name=$client_name;
			echo '<tr class="odd gradeX"> <td colspan="'.$tcolspan.'" style="font-size: 14px; height:30px; " bgcolor="#DDD"><strong>'.$client_name.'</strong></td></tr>';
			}
			echo $task_details_list;
			}
			}

if($counter==0)
{
echo '<tr> <td width="60%">-</td> '.((WORKING_HOURS==1)?'<td width="10%" nowrap="nowrap">-</td>':'').'   <td width="15%" nowrap="nowrap">-</td>  '.((WORKING_COMMENTS==1)?' <td width="15%" nowrap="nowrap" class="working_comments">-</td>':'').'   </tr>';
}
    $submit_btn_check=$counter;
							?>
                          
                           <?PHP 
						   ////////////////Working MISCELLANEOUS Start/////////////////////
						    if(MISCELLANEOUS==1) { ?>  
						 $submit_btn_check++;
				  
							<tr> 
                          <td colspan="<?PHP echo $tcolspan ?>" style="padding: 0px;">  
						
							  <table class="table table-bordered"  id="sample_1" style="margin: 0px;">
                            <thead>
                              <tr style="background-color:#DDD;"> 
                                <th width="350" style="font-size: 18px; height:30px;">MISCELLANEOUS</th>
                                 <?PHP if(WORKING_HOURS==1) echo'<th width="150" nowrap="nowrap" class="working_time"><span style="visibility:hidden;">No. of Hours</span></th>'; ?>  
				<th width="200" nowrap="nowrap"> <span style="visibility:hidden;">Completed </span></th> 
                                <?PHP if(WORKING_COMMENTS==1) echo' <th width="300" nowrap="nowrap"  class="working_comments"><span style="visibility:hidden;">Completed Pending </span></th> '; ?>
                              </tr>
                            </thead>
                            <tbody>
							<?PHP
							$miscellaneous_array=array();
							$miscellaneous_details_ref='';							
							$miscellaneous_array_ref='';
							$sql_chapter='SELECT id, title, c_disable FROM  t_project_misc WHERE del=1 ORDER BY title ASC';
							$result_chapter=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_chapter); 
							while(($row_chapter=mysqli_fetch_array($result_chapter))!=false)
							{			
							$mid=$row_chapter['id']; 
							$mtitle=$row_chapter['title'];
							$c_disable=$row_chapter['c_disable'];
							$miscellaneous_array[$mid]=stripslashes($mtitle);
							$miscellaneous_details_ref.='<option value="'.$mid.'">'.$mtitle.'</option>';
							if($c_disable==1)
							$miscellaneous_array_ref.="'$mid', "; 
							}
							if($miscellaneous_array_ref)
							$miscellaneous_array_ref=substr($miscellaneous_array_ref,0,-2);
							
							$client_name_array=array();
							$client_name_details_ref=''; 
							$sql_client='SELECT * FROM  t_client_master WHERE del=1  ORDER BY client_name ASC';
							$result_client=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_client); 
							while(($row_client=mysqli_fetch_array($result_client))!=false)
							{			
							$c_id=$row_client['id']; 
							$client_name=$row_client['client_name']; 
							$client_name_array[$c_id]=stripslashes($client_name);
							$client_name_details_ref.='<option value="'.$c_id.'">'.$client_name.'</option>';
							} 
							
							$sql_task=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM t_task_tb WHERE del=1 AND staff_id='$member_id_ref' AND task_id='Miscellaneous'  AND task_date='$task_date_ref' ORDER BY id ASC ");
							if(mysqli_num_rows($sql_task)>0)
							{
							while(($row_task=mysqli_fetch_array($sql_task))!=false)
							{
								$tid=$row_task['id'];
								$sub_task_id=$row_task['sub_task_id'];
								$no_hours=$row_task['no_hours'];
								$task_details=$row_task['task_details'];
								$mclient_id=$row_task['client_id'];
								$task_details=stripslashes($task_details);
								$hh=$mm='';
								if($no_hours)
								{
								$no_hours_temp=explode(':',$no_hours);
								$hh=$no_hours_temp[0];
								$mm=$no_hours_temp[1];
								}
								$miscellaneous_details='';
								foreach($miscellaneous_array as $mid=>$mname)
								{
								if($sub_task_id==$mid)
								$miscellaneous_details.='<option value="'.$mid.'" selected>'.$mname.'</option>';
								else
								$miscellaneous_details.='<option value="'.$mid.'">'.$mname.'</option>';
								}
								
								$client_details='';
								foreach($client_name_array as $cid=>$cname)
								{
								if($mclient_id==$cid)
								$client_details.='<option value="'.$cid.'" selected>'.$cname.'</option>';
								else
								$client_details.='<option value="'.$cid.'">'.$cname.'</option>';
								}
			
								echo '<tr class="odd gradeX"> 
                          <td> 
						  <input name="task_id[]" id="task_id[]" type="hidden" value="Miscellaneous"  > 
						  <input name="tid[]" id="tid[]" type="hidden" value="'.$tid.'"  >
						  <select name="sub_task_id[]" id="sub_task_id[]"  class="form-select" onchange="callSubtask()" >
						  <option value="">-SELECT ONE-</option>'.$miscellaneous_details.'</select> </td>
                        '.((WORKING_HOURS==1)?'<td class="working_time"><div class="input-group m-bot15">
						<input class="form-control valid" name="task_hour[]" id="task_hour[]" placeholder="HH" type="text" value="'.$hh.'"  maxlength="2" onKeyUp="validatenumber(this)">
						<span style="padding: 6px 2px 5px;" class="input-group-addon">:</span>
						<input class="form-control valid"  name="task_minutes[]" id="task_minutes[]" placeholder="MM"  type="text" value="'.$mm.'"  maxlength="2" onKeyUp="validatenumber(this)">
						</div> </td>':'').' 
						<td> <select name="client_id[]" id="client_id[]"  class="form-select" onchange="callSubtask()" >
						  <option value="">-SELECT CATEGORY-</option>'.$client_details.'</select> </td>
						 '.((WORKING_COMMENTS==1)?' <td class="working_comments"><textarea name="task_name[]" id="task_name[]" class="form-control task-name"     autocomplete="off">'.htmlentities($task_details, ENT_QUOTES).'</textarea></td> ':'').' 
						  </tr> ';
						  
	 
		
		
							}
							}
							else
							{ 
							?>
			            <tr class="odd gradeX"> 
                          <td> 
						  <input name="task_id[]" id="task_id[]" type="hidden" value="Miscellaneous"  >
						  <select name="sub_task_id[]" id="sub_task_id[]"  class="form-select"  onchange="callSubtask()" ><option value="">-SELECT ONE-</option><?PHP echo $miscellaneous_details_ref ?></select></td>
                           <?PHP if(WORKING_HOURS==1) echo'<td class="working_time"><div class="input-group m-bot15">
			<input class="form-control valid" name="task_hour[]" id="task_hour[]" placeholder="HH" type="text" maxlength="2" onKeyUp="validatenumber(this)">
			<span style="padding: 6px 2px 5px;" class="input-group-addon">:</span>
			<input class="form-control valid"  name="task_minutes[]" id="task_minutes[]" placeholder="MM"  type="text" maxlength="2" onKeyUp="validatenumber(this)">
            </div> </td>'; ?>
			<td><select name="client_id[]" id="client_id[]"  class="form-select" onChange="callSubtask()" ><option value="">-SELECT CATEGORY-</option><?PHP echo $client_name_details_ref ?></select></td>
						  <?PHP if(WORKING_COMMENTS==1) echo' <td class="working_comments"><textarea name="task_name[]" id="task_name[]" class="form-control task-name"  autocomplete="off"></textarea></td> '; ?>
						  </tr> 
						  
						    
								
								
						  <?PHP } ?>
							  </tbody>
							  </table>
							  
							  </td></tr>
							   
							<?PHP }    ////////////////Working MISCELLANEOUS End///////////////////// ?>   
							 <tr><td class="text-right"><?PHP if(WORKING_INOUT==1 || WORKING_HOURS==1) echo 'Total No.of Hours'; ?></td>
							 <td id="total_working_hour" style="text-align:center;font-size:22px;font-weight:bold;<?PHP if(WORKING_HOURS!=1) echo 'display:none'; ?>" > </td>
							 <td id="total_office_hour" style="text-align:center;font-size:22px;font-weight:bold;<?PHP if(WORKING_INOUT!=1) echo 'display:none'; ?>"> </td>
							 <td align="right">   <?PHP 
							    ////////////////Working MISCELLANEOUS Start/////////////////////
								if(MISCELLANEOUS==1) { ?>  
								<input name="button" id="button_1" type="button" class="btn btn-info" onClick="call_add_rows()" value="+ Add New" />
								<?PHP }
								   ////////////////Working MISCELLANEOUS End/////////////////////
								    ?>   </td></tr> 
							   
							 
							    </tbody>
							  </table></div>
							  </div>
									 </div>	
									 
									  </div>
									 <div class="form-group mt-3"  id="f_status">
                                          <div class="col-sm-offset-3 col-sm-3">
                                              
                                              <?PHP if($submit_btn_check>0) { ?>
                                              <button class="btn btn-danger btn-lg btn-block" name="Submit" id="submit_button" type="submit" value="Save" ><i class="uil uil-database  me-2"></i> Submit</button>
                                              <?PHP } ?>
											 <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                                          </div> 
                                      </div>	
		<?PHP } ?>						   
								
                                  </form>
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
							   
						  <?PHP 
						   echo $task_note_details;
						   echo $report; ?>
						   </div>
                      </section></div>
                
				</aside>    
							  
           
			  
			  
<textarea id="miscellaneous_details_ref"  style="display:none;"><?PHP echo htmlentities($miscellaneous_details_ref, ENT_QUOTES) ?></textarea>
<textarea id="client_name_details_ref"  style="display:none;"><?PHP echo htmlentities($client_name_details_ref, ENT_QUOTES) ?></textarea>
 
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

<?PHP  echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'].$basic_js_details_array['date_time_picker'].$basic_js_details_array['drop_down'];  ?>
<script>  
$(document).ready(function() {
    
<?PHP if($page_edit_options==1) echo "$('#member_id').multipleSelect({filter: true, single: true});"; ?>

    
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
$(document).ready(function(){ 
  $('.task-name').hover(function(){ 
 $(this).attr('title',$(this).val()) 
  }); 
}); 

$(document).ready(function() { 
 $('#task_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0 <?PHP 
 if($page_edit_options==0) echo ', startDate: "'.date('d-m-Y', strtotime('-30 days')).'"' ?>, endDate: "<?PHP echo date('d-m-Y') ?>" });  
$('input.valid').on('keyup change', function(){ 
    calltotalWH();
	calltotalOH();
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
			 $('#myModal2').modal('show');	 
			}
		});
 }
 
function call_attendance()
{
if(document.getElementById('att_status1').checked==true)
document.getElementById('task-entry').style.display='block';
else
document.getElementById('task-entry').style.display='none'; 
}
								  

function callSubtask()
{
var counter=<?PHP echo $counter ?>;
var miscellaneous=new Array(<?PHP echo $miscellaneous_array_ref ?>);
var sub_task_id=document.getElementsByName('sub_task_id[]');
var client_id=document.getElementsByName('client_id[]');
for(var s=counter;s<sub_task_id.length;s++)
{
	if(miscellaneous.indexOf(sub_task_id[s].value)>=0)
	client_id[s].value='';
}
						 
}
						 
function calltotalWH()
{
<?PHP 
////////////////Working WORKING_HOURS Start/////////////////////
if(WORKING_HOURS==1) { ?> 
var task_hour=document.getElementsByName('task_hour[]');
var task_minutes=document.getElementsByName('task_minutes[]');
var total_hours=0, total_minutes=0, temp=0;
for(var t=0;t<task_hour.length;t++)
{
temp=task_hour[t].value;
if(temp && !isNaN(temp))
total_hours+=parseInt(temp);
}
for(var t=0;t<task_minutes.length;t++)
{
temp=task_minutes[t].value;
if(temp && !isNaN(temp))
total_minutes+=parseInt(temp);
}
total_hours=total_hours+Math.floor(total_minutes/60);
total_minutes=total_minutes%60; 
if(total_hours<10)
total_hours='0'+total_hours.toString();
else
total_hours=total_hours.toString()
if(total_minutes<10)
total_minutes='0'+total_minutes.toString();
else
total_minutes=total_minutes.toString()
document.getElementById('total_working_hour').innerHTML=total_hours+':'+total_minutes;
<?PHP } 
else echo 'return "";'; 
////////////////Working WORKING_HOURS End/////////////////////
?>
}
function calltotalOH()
{
<?PHP 
////////////////Working WORKING_INOUT Start/////////////////////
if(WORKING_INOUT==1) { ?> 

var in_hour=document.getElementById('in_hour').value;
var in_minutes=document.getElementById('in_minutes').value;
var out_hour=document.getElementById('out_hour').value;
var out_minutes=document.getElementById('out_minutes').value;
 

 
var total_hours=0, total_minutes=0, from_time=0, to_time=0, temp=0;
if(in_hour && !isNaN(in_hour))
from_time+=parseInt(in_hour)*60;
if(in_minutes && !isNaN(in_minutes))
from_time+=parseInt(in_minutes);

if(out_hour && !isNaN(out_hour))
to_time+=parseInt(out_hour)*60;
if(out_minutes && !isNaN(out_minutes))
to_time+=parseInt(out_minutes);
if(to_time>from_time)
{
temp=to_time-from_time;
total_hours=Math.floor(temp/60);
total_minutes=temp%60; 
}
if(total_hours<10)
total_hours='0'+total_hours.toString();
else
total_hours=total_hours.toString()
if(total_minutes<10)
total_minutes='0'+total_minutes.toString();
else
total_minutes=total_minutes.toString()
document.getElementById('total_office_hour').innerHTML=total_hours+':'+total_minutes;
<?PHP } 
else echo 'return "";'; 
////////////////Working WORKING_INOUT End/////////////////////
?>
}
<?PHP   ////////////////Working MISCELLANEOUS Start/////////////////////
if(MISCELLANEOUS==1) { ?>
function call_add_rows()
{
          var tbl = document.getElementById('sample_1');
          var lastRow = tbl.rows.length; 
          var iteration = lastRow;
          var row = tbl.insertRow(lastRow);
		  row.className='odd gradeX';
		  var i=	iteration-1;	
		  
		      		
		 var rowcount=0;					 
		  var cellTwo = row.insertCell(rowcount);	
		  cellTwo.innerHTML='<input name="task_id[]" id="task_id[]" type="hidden" value="Miscellaneous"  ><select name="sub_task_id[]" id="sub_task_id[]"  class="misfocus_'+i+' form-control" onchange="callSubtask()" ><option value="">-SELECT ONE-</option>'+document.getElementById('miscellaneous_details_ref').value+'</select>'; 
		  rowcount++;
		   <?PHP if(WORKING_HOURS==1){ ?>
		  var cellTwo = row.insertCell(rowcount);	
		   cellTwo.className="working_time"
		  cellTwo.innerHTML='<div class="input-group m-bot15"><input class="form-control valid" name="task_hour[]" id="task_hour[]" placeholder="HH" type="text" maxlength="2" onKeyUp="validatenumber(this); calltotalWH();"><span style="padding: 6px 2px 5px;" class="input-group-addon">:</span><input class="form-control valid"  name="task_minutes[]" id="task_minutes[]" placeholder="MM"  type="text"  maxlength="2" onKeyUp="validatenumber(this); calltotalWH();"></div>';
		   rowcount++;
		   <?PHP } ?>
		   
          var cellTwo = row.insertCell(rowcount);	 
	      cellTwo.innerHTML='<select name="client_id[]" id="client_id[]"  class="form-select" onchange="callSubtask()" ><option value="">-SELECT CATEGORY-</option>'+document.getElementById('client_name_details_ref').value+'</select>';
		   rowcount++;
		   <?PHP if(WORKING_COMMENTS==1){ ?> 
          var cellTwo = row.insertCell(rowcount);	
		   cellTwo.className="working_comments" 
	      cellTwo.innerHTML='<textarea name="task_name[]" id="task_name[]" class="form-control task-name"  autocomplete="off"></textarea>'; 
		   rowcount++;
		    <?PHP } ?>
$(".misfocus_"+i).focus();

 }
<?PHP } 
   ////////////////Working MISCELLANEOUS End/////////////////////
   ?>
function call_subtaskdetails(i)
{ 
var tdetails=document.getElementById('subtask_description_'+i).value; 
document.getElementById('subtask_details_id').innerHTML=tdetails; 
}
 <?PHP if($member_id_ref) echo 'calltotalWH(); calltotalOH();'; ?> 
 
</script>
  </body>
</html>