<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$edit_row_id='';
$ref_t_type='worktype';

if($_SERVER['REQUEST_METHOD']=='POST')
{
   
if($_POST['Submit']=='Save')
{
     $active1='class="active"'   ; 
      $active11='active'   ;
      $active2=''   ; 
      $active21=''   ;
      
$task_id=$_POST['task_id']; 
$budget_id=$_POST['budget_id']; 
$budget_title=$_POST['budget_title']; 
$budget_details=$_POST['budget_details']; 
$budget_amount=$_POST['budget_amount']; 
$budget_income=$_POST['total_income']; 
$budget_expenses=$_POST['total_expenses']; 
$budget_tamount=$_POST['total_amount']; 
$budget_required=$_POST['required_amount']; 
$budget_required_whom=$_POST['required_whom']; 
for($i=0;$i<sizeof($budget_title);$i++)
{

$budget_id[$i]=addslashes($budget_id[$i]);
$budget_title[$i]=addslashes($budget_title[$i]); 
$budget_details[$i]=addslashes($budget_details[$i]);
$budget_amount[$i]=addslashes($budget_amount[$i]);

if($task_id && $budget_id[$i]=='')
{
$sql_query="INSERT INTO t_budget(task_allocation_id, budget_title, budget_details, budget_amount,budget_expenses, budget_income,budget_tamount,budget_required,budget_required_whom,created_dt, created_ip, created_by) VALUES ( '$task_id', '$budget_title[$i]', '$budget_details[$i]', '$budget_amount[$i]', '$budget_expenses', '$budget_income', '$budget_tamount', '$budget_required', '$budget_required_whom', '$a_user_dt', '$a_user_ip', '$a_username') ";
}
else if(is_numeric($budget_id[$i]) && $budget_id[$i])
{

$sql_query='UPDATE t_budget SET 
	budget_title= "'.$budget_title[$i].'",
	budget_details= "'.$budget_details[$i].'",
	budget_amount= "'.$budget_amount[$i].'",
	budget_expenses= "'.$budget_expenses.'",
	budget_income= "'.$budget_income.'",
	budget_tamount= "'.$budget_tamount.'",
	budget_required= "'.$budget_required.'",
	budget_required_whom= "'.$budget_required_whom.'",
	del=1,
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$budget_id[$i].'"';	 
	

}

$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);

}

if($result)
{
    $sql_query2='UPDATE t_budget SET 
	send_approval=0,
	send_approval_date="0000-00-00",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where task_allocation_id = "'.$task_id.'"';
	$result2=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query2);
	
$report='<br><div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,$opt,'Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<br><div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

}else if($_POST['Submit']=='Send'){
  
 $task_id=$_POST['task_id'];
 $send_approval_date=date('Y-m-d');
 
$budget_expenses=$_POST['total_expenses']; 
$budget_required=$_POST['required_amount']; 

 $sql_query='UPDATE t_budget SET 
	send_approval=1,
	send_approval_date="'.$send_approval_date.'",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where task_allocation_id = "'.$task_id.'"';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);  
  
  if($result){
    $sms_title_allow=array(1 => 'Staff Manage Task');
    $sms_allow=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM sms_config_tb WHERE del=1 AND c_status=1 AND c_title="'.$sms_title_allow[1].'"'))+0;
      
    if($sms_allow>0)
    {
    //include_once('sms_sender.php');
    include_once('whatsapp_api.php');
      $sql_towner=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.mobile_1,B.title,A.staff_name,A.staff_id,A.staff_initial,A.staff_title FROM  staff_profile_tb AS A INNER JOIN tv_academic_event AS B ON A.id=B.e_towner WHERE A.del=1 AND B.del=1 AND B.ref_id="'.$task_id.'"');
                $row_towner=mysqli_fetch_array($sql_towner);
                $towner=$row_towner[0];
                $task_title=$row_towner[1];
                $owner_name=$row_towner[2];
                 $owner_id=$row_towner[3];
                 $owner_initial=$row_towner[4];
                 $owner_title=$row_towner[5];
                 
                 $req_person=$owner_id.'-'.$owner_title.' '.$owner_initial.' '.$owner_name;
 
       	 $sql_app=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT c_mobile FROM  sms_config_task  WHERE del=1 AND c_status=1 AND  c_title="Correspondent"');
                $row_app=mysqli_fetch_array($sql_app);
                $mobile_no=$row_app[0];
      
        
            
            $sms_mobile_no=$mobile_no;
            $sms_mobile_list=explode(",",$sms_mobile_no);
          $url_added_string='&msgtype=4&dcs=8&ishex=1';
            for($s=0;$s<sizeof($sms_mobile_list); $s++)
           {
           // $sms_mobile_no="9894453358";
            //$sms_message="Dear Sir, Budget Proposal,$task_title requested by  $req_person, Total amount:$budget_expenses Required advance:$budget_required";
            //$sms_message1=utftotsciihex($sms_message);
             $template_id='committeebudjetcorres';
             //$sms_mobile_no='8220200468';
             $sms_mobile_no=$sms_mobile_list[$s];
             $sms_message=array($task_title,$req_person,$budget_expenses,$budget_required);  	
			 $obj->sendWhatsappFile($sms_mobile_no,$sms_message,$template_id,'');
        //sendSMS($sms_mobile_list[$s],$sms_message1,$url_added_string);
         // sendSMS($sms_mobile_list[$s],$sms_message,'');
            }
             $sql="INSERT INTO sms_message_tb (register_no, mobile_no, message_type, sample_message, created_dt,created_ip, created_by) VALUES ('$sms_staff_id', '$sms_mobile_no', 'Budget Approval', '$sms_message', '$a_user_dt', '$a_user_ip', '$a_username')";
            $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
  
    } 
      $active1='class="active"'   ; 
      $active11='active'   ;
      $active2=''   ; 
      $active21=''   ;  
         
   $report='<br><div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are send to Correspondent...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,$opt,'Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);     
  }
    

}else if($_POST['Submit']=='RSave'){
      $active1=' '   ; 
      $active11=''   ;
      $active2=' class="active"'   ; 
      $active21='active'   ;
      
$task_id=$_POST['task_id']; 
$budget_rid=$_POST['budget_rid']; 
$budget_rtitle=$_POST['budget_rtitle']; 
$budget_rramount=$_POST['budget_rramount']; 
$budget_rrexpenses=$_POST['total_rrexpenses']; 
$budget_rrtamount=$_POST['total_rramount']; 
$budget_rrrequired=$_POST['req_rev_required_amount']; 

for($i=0;$i<sizeof($budget_rtitle);$i++)
{
$budget_rid[$i]=addslashes($budget_rid[$i]);
$budget_rramount[$i]=addslashes($budget_rramount[$i]);

$sql_query='UPDATE t_budget SET 
	budget_rramount= "'.$budget_rramount[$i].'",
	budget_rrexpenses= "'.$budget_rrexpenses.'",
	budget_rrtamount= "'.$budget_rrtamount.'",
	budget_rrrequired= "'.$budget_rrrequired.'",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$budget_rid[$i].'"';	 

$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
if($result){
     $sql_query2='UPDATE t_budget SET 
	rsend_approval=0,
	rsend_approval_date="0000-00-00",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where task_allocation_id = "'.$task_id.'"';
	$result2=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query2); 
    

 
$report='<br><div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,$opt,'Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}else{
   $report='<br><div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object); 
}
}
}else if($_POST['Submit']=='RSend'){
   
 $task_id=$_POST['task_id'];
 $rsend_approval_date=date('Y-m-d');
 
$budget_rrexpenses=$_POST['total_rrexpenses']; 
$budget_rrrequired=$_POST['req_rev_required_amount']; 

 $sql_query='UPDATE t_budget SET 
	rsend_approval=1,
	rsend_approval_date="'.$rsend_approval_date.'",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where task_allocation_id = "'.$task_id.'"';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);  
  
  if($result){
    $sms_title_allow=array(1 => 'Staff Manage Task');
    $sms_allow=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM sms_config_tb WHERE del=1 AND c_status=1 AND c_title="'.$sms_title_allow[1].'"'))+0;
      
    if($sms_allow>0)
    {
    //include_once('sms_sender.php');
    include_once('whatsapp_api.php');
      $sql_towner=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.mobile_1,B.title,A.staff_name,A.staff_id FROM  staff_profile_tb AS A INNER JOIN tv_academic_event AS B ON A.id=B.e_towner WHERE A.del=1 AND B.del=1 AND B.ref_id="'.$task_id.'"');
                $row_towner=mysqli_fetch_array($sql_towner);
                $towner=$row_towner[0];
                $task_title=$row_towner[1];
                $owner_name=$row_towner[2];
                 $owner_id=$row_towner[3];
 
       	 $sql_app=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT c_mobile FROM  sms_config_task  WHERE del=1 AND c_status=1 AND  c_title="Correspondent"');
                $row_app=mysqli_fetch_array($sql_app);
                $mobile_no=$row_app[0];
      
            $url_added_string='&msgtype=4&dcs=8&ishex=1';
            $sms_mobile_no=$mobile_no;
            $sms_mobile_list=explode(",",$sms_mobile_no);

            for($s=0;$s<sizeof($sms_mobile_list); $s++)
           {
            $sms_mobile_no=$sms_mobile_list[$s];
            //$sms_message="Dear Sir, Revised Budget Proposal,$task_title requested by  $owner_id - $owner_name, Total Revised amount:$budget_rrexpenses Required advance:$budget_rrrequired";
            //$sms_message1=utftotsciihex($sms_message);
           //sendSMS($sms_mobile_list[$s],$sms_message1,$url_added_string);
         // sendSMS($sms_mobile_list[$s],$sms_message,'');
         $template_id='committee006';
             //$sms_mobile_no='8220200468';
             $sms_message=array($task_title,$owner_id - $owner_name,$budget_rrexpenses,$budget_rrrequired);  	
			 $obj->sendWhatsappFile($sms_mobile_no,$sms_message,$template_id,'');
            }
             $sql="INSERT INTO sms_message_tb (register_no, mobile_no, message_type, sample_message, created_dt,created_ip, created_by) VALUES ('$sms_staff_id', '$sms_mobile_no', 'Budget Final Approval', '$sms_message', '$a_user_dt', '$a_user_ip', '$a_username')";
            $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
  
    } 
    
      $active1=' '   ; 
      $active11=''   ;
      $active2=' class="active"'   ; 
      $active21='active'   ;
     
      
        $report='<br><div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are send to Correspondent...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,$opt,'Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);  
      
  }  
}  
    
}
else
{
      $sql_bs='SELECT rsend_approval,budget_rexpenses FROM  t_budget WHERE del=1 AND task_allocation_id="'.$_REQUEST["id"] .'" '; 
       $result_bs=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_bs);
	   $row_bs=mysqli_fetch_array($result_bs); 
	   $bud_s=$row_bs[0]; 
	   $bud_r=$row_bs[1]; 
	   
	/*  if($bud_s==0 && $bud_r>0 ){
	  $active1=''   ; 
      $active11=''   ;
      $active2='class="active"'  ; 
      $active21='active'  ;  
	  }else{
	   $active1='class="active"'   ; 
      $active11='active'   ;
      $active2=''   ; 
      $active21=''   ;    
	  }*/
	  
	  
	  
	  
	  if($bud_s==0){
      $active1='class="active"'   ; 
      $active11='active'   ;
      $active2=''   ; 
      $active21=''   ;
	   }else{
	  $active1=''   ; 
      $active11=''   ;
      $active2='class="active"'  ; 
      $active21='active'  ;   
	   }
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
	<?PHP  echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>
	<style>
	     /************ Tab **********/
  #bud_tab .nav > li { padding:5px;}
  #bud_tab .nav > li > a{
      padding:7px;color: #000;
      background-color: #eee;
  }
   #bud_tab .nav > li > a:hover, .nav > li > a:focus {
    text-decoration: none;
    background-color: #c5b9bd;
}
  
 #bud_tab .nav-tabs > li.active > a, .nav-tabs > li.active > a:hover, .nav-tabs > li.active > a:focus{
 color: #fff ;
background-color: #ce2626; }
	</style>
  </head>
  <body>
  <section id="container" class=""> 
      <?PHP  require('header.php'); ?>  
         <?PHP  require('sidebar.php'); ?>       
      <section id="main-content">
          <section class=" wrapper">
		     <?PHP  /* echo $breadcrumb_details ;*/	?>			 
     <div class="row">
	  	 <?PHP 			  
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.'<aside class="profile-info col-lg-9">';
			  else
			  echo '<aside class="profile-info container col-lg-12">';
			   ?>			  
                  <div class="col-lg-12">
				  <section class="panel">
                      <div class="panel-body"> 	
                      
                      
                      <?PHP
                     $result_q= mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT e_category,title FROM tv_academic_event WHERE del=1 AND ref_id="'.$_REQUEST["id"] .'"');
                $row_q=mysqli_fetch_array($result_q);
                $cid=$row_q[0];
                $ctitle=$row_q[1];
                $current_date='Y-m-d';
                $result_d= mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT to_date FROM tv_academic_event WHERE del=1 AND ref_id="'.$_REQUEST["id"] .'"  AND to_date >=$current_date');
                $row_d=mysqli_fetch_array($result_d);    
                 $to_date=$row_d[0]; 
                 $c_to_date1 = strtotime(date('Y-m-d', strtotime($to_date)));
                 $c_to_date2 = strtotime(date('Y-m-d'));
                      ?>
                      <div align="right"><a href="st_task_allocation_approved.php"  class="btn btn-sm btn-default" ><i class="icon-arrow-left"></i> Home Manage Task</a>&nbsp;&nbsp;<a href="st_task_allocation_approved.php?id=<?PHP echo $_REQUEST["id"] ?>&c=<?PHP echo $cid ?>"  class="btn btn-sm btn-default" ><i class="icon-arrow-left"></i> Back</a></div>
		<div class="form form-horizontal">
             <div class="form-group ">
			<div class="col-sm-12">
			 <h2>1: Income of <?PHP echo $ctitle ?> </h2>    </div>
		</div>
							    <?PHP 
							       $ta_id=$_REQUEST["id"];
							     /*  $sql_sum='SELECT SUM(participator_amount) FROM  t_task_allocation_participator WHERE del=1 AND  participator_registration="1" AND t_task_allocation_id ="'.$ta_id.'"'; 
                                   $result_sum=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sum);
                            	   $row_sum=mysqli_fetch_array($result_sum); 
                            	   $income=$row_sum[0];*/
                            	   
                 $income=0;           	   
               $sql_sum='SELECT participator_count,participator_amount,participator_acount,participator_aamount FROM  t_task_allocation_participator WHERE del=1  AND t_task_allocation_id ="'.$ta_id.'"';              	   
               $result_sum=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sum);
               $participator_tamount=$participator_ttamount=$participator_atamount=$participator_attamount=0;
               while(($row_sum=mysqli_fetch_array($result_sum))!=false)
	                 {
			         $participator_count=$row_sum['participator_count'];
	                 $participator_amount=$row_sum['participator_amount'];
	                 $participator_acount=$row_sum['participator_acount'];
	                 $participator_aamount=$row_sum['participator_aamount'];
	                 $participator_tamount=$participator_amount * $participator_count;
	                 $participator_atamount=$participator_aamount * $participator_acount;
	                 $participator_ttamount += $participator_tamount;
	                 $participator_attamount += $participator_atamount;
	               
	               }
	             
	               	 $sql_par='SELECT id,t_task_allocation_id,organization_id,organ_name,organ_logo,organ_amount,organ_aamount,  created_dt, created_by FROM t_task_allocation_organization WHERE del=1 AND  t_task_allocation_id="'.$ta_id.'" ORDER BY id ASC '; 
      $result_par=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_par);
	  $row_count_par= mysqli_num_rows($result_par);
	  $counter_par=$par_ttamount=$par_amount=$par_aamount=0;
	  if( $row_count_par>0){
		  while(($row_par=mysqli_fetch_array($result_par))!=false)
	   {
	        $par_amount+=$row_par['organ_amount'];
	        $par_aamount+=$row_par['organ_aamount'];
	   }
	  }
	               $income=$participator_ttamount+$par_amount;
	               $aincome=$participator_attamount+$par_aamount;
							    ?>
							
							  <div class="form-group ">
							  <div class="col-sm-6"> 
                              
     <?PHP   
     /*************************Participate *************************/
	  
$participator_str='';
$participator_array=array();
$sql_p=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, title FROM  t_participator_setup WHERE del=1 ORDER BY t_order ASC'); 
while(($row_p=mysqli_fetch_array($sql_p))!=false)
{			
$pp_id=$row_p['id']; 
$pp_title=$row_p['title']; 
$participator_str.='<option value="'.$pp_id.'">'.$pp_title.'</option>';
$participator_array[$pp_id]=$pp_title;
}

	  
$budget_str='';
$budget_array=array();
$sql_b=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, title FROM  t_budget_expenses WHERE del=1 ORDER BY t_order ASC'); 
while(($row_b=mysqli_fetch_array($sql_b))!=false)
{			
$bb_id=$row_b['id']; 
$bb_title=$row_b['title']; 
$budget_str.='<option value="'.$bb_id.'">'.$bb_title.'</option>';
$budget_array[$bb_id]=$bb_title;
}

	
   $sql_section='SELECT id, task_name FROM  t_task_allocation WHERE del=1 AND id="'.$ta_id.'" '; 
       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	   $row_section=mysqli_fetch_array($result_section); 
	   $task_name=$row_section['task_name'];
	   
	   
	   
	$div_participate='<h3 style="border-bottom:thin solid #CCC;text-align:left;">1.1: Participants</h3><table class="table table-bordered" id="sample_participate" >
		     <thead>
		 	<tr> 
							    <th rowspan="2" style="background-color:#CCC;">#</th>
                                <th rowspan="2" style="background-color:#DDD;">Participants</th>
								<th rowspan="2" style="background-color:#DDD;">Details (Nos. X Per Person) </th> 
								<th  colspan="2" style="background-color:#DDD;text-align:center" >  Amount (Rs.)</th>
							   </tr>
			<tr>
			  <th style="background-color:#DDD;width:100px;" >Planned</th>';
			if($participator_attamount>0 )   
			 	$div_participate.='<th style="background-color:#DDD;width:100px;" >Actual </th>';
			 	
				$div_participate.='</tr></thead><tbody>';
     	$div_participate_print='<h3 style="border-bottom:thin solid #CCC;text-align:left;">1.1: Participants</h3><table class="table table-bordered" >
		     <thead>
		   	<tr> 
							    <th rowspan="2" style="border-bottom:thin solid #CCC;width:30px;text-align:left;">#</th>
                                <th rowspan="2" style="border-bottom:thin solid #CCC;width:300px;text-align:left;">Participants</th>
								<th rowspan="2" style="border-bottom:thin solid #CCC;width:400px;text-align:left;">Details (Nos. X Per Person) </th> 
								<th colspan="2" style="border-bottom:thin solid #CCC;text-align:center;" >Amount (Rs.)</th>
							 </tr>
		   	<tr>
		   	  <th style="border-bottom:thin solid #CCC;text-align:left;width:100px;" >Planned </th>';
		   	  if($participator_attamount>0)
		   	$div_participate_print.='<th style="border-bottom:thin solid #CCC;text-align:left;width:100px;" >Actual</th>';
		   	$div_participate_print.='</tr>
                            </thead>
                            <tbody>';         
					
	 $sql_part='SELECT * FROM t_task_allocation_participator WHERE del=1  AND t_task_allocation_id ="'.$ta_id.'" ORDER BY id ASC '; 

      $result_part=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_part);
	  $row_count_part= mysqli_num_rows($result_part);
	  $counter_t=0;
	  $participator_tamount =$participator_atamount =0;
	  if( $row_count_part>0){
		  while(($row_part=mysqli_fetch_array($result_part))!=false)
	   {
	        $part_id=$row_part['id'];
		    $part_tid=$row_part['t_task_allocation_id'];
			$participator_id=$row_part['participator_id'];
			$participator_member=$row_part['participator_member'];
			$participator_count=$row_part['participator_count'];
	        $participator_registration=$row_part['participator_registration'];
	        $participator_amount=$row_part['participator_amount'];
	        $participator_acount=$row_part['participator_acount'];
	        $participator_aregistration=$row_part['participator_aregistration'];
	        $participator_aamount=$row_part['participator_aamount'];
	        $participator_created_dt=$row_part['created_dt'];
		    $participator_created_by=$row_part['created_by'];

   
$participator_str1='';
foreach($participator_array as $pid => $ptitle){
if($participator_id==$pid)
$participator_str1.=$ptitle;
else
$participator_str1.='';
}	
$participator_tamount =$participator_amount * $participator_count;
$participator_atamount =$participator_aamount * $participator_acount;
$div_participate.='<tr class="odd gradeX"> 
<td>'.($counter_t+1).'</td>
<td>'.$participator_str1.'</td>
<td>'.$participator_member.' (P:'.$participator_count .'X'.$participator_amount .', A:'.$participator_acount .'X'.$participator_aamount .') </td>
<td align="right">'.IND_money_format($participator_tamount).'</td>';
if($participator_attamount>0)  
$div_participate.='<td align="right">'.IND_money_format($participator_atamount).'</td>';

$div_participate.='</tr>';

$div_participate_print.='<tr class="odd gradeX"> 
<td>'.($counter_t+1).'</td>
<td>'.$participator_str1.'</td>
<td>'.$participator_member.' (P:'.$participator_count .'X'.$participator_amount .', A:'.$participator_acount .'X'.$participator_aamount .') </td>
<td align="right">'.IND_money_format($participator_tamount).'</td>';
if($participator_attamount>0)  
$div_participate_print.='<td align="right">'.IND_money_format($participator_atamount).'</td>';
$div_participate_print.='</tr>';
					$counter_t++;		  
	  }
	  } 
$div_participate.='<tr class="odd gradeX"> 
<td></td>
<td></td>
<td>Total: </td>
<td align="right">'. ($participator_ttamount?IND_money_format($participator_ttamount):0).'</td>';
  if($participator_attamount>0)
$div_participate.='<td align="right">'.($participator_attamount?IND_money_format($participator_attamount):0).'</td>';
$div_participate.='</tr>';
$div_participate_print.='<tr class="odd gradeX"> 
<td  style="border-top:thin solid #CCC; border-bottom:thin solid #CCC;"></td>
<td style="border-top:thin solid #CCC; border-bottom:thin solid #CCC;"></td>
<td style="border-top:thin solid #CCC; border-bottom:thin solid #CCC;">Total:</td>
<td style="border-top:thin solid #CCC; border-bottom:thin solid #CCC;" align="right">'.($participator_ttamount?IND_money_format($participator_ttamount):0).'</td>';
if($participator_attamount>0)
$div_participate_print.='<td style="border-top:thin solid #CCC; border-bottom:thin solid #CCC;" align="right">'.($participator_attamount?IND_money_format($participator_attamount):0).'</td>';
$div_participate_print.='</tr>';
	  
	  $div_participate.='</tbody> </table>';
	 $div_participate_print.='</tbody> </table>';
	 echo $div_participate;
	   ?>
	  </div></div>  
	 
<div class="form-group ">
							  <div class="col-sm-6">
							      <?PHP
	  /*************************partners list *************************/
	  
$partners_str='';
$partners_array=array();
$sql_ps=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, title FROM  t_organization_setup WHERE del=1 ORDER BY t_order ASC'); 
while(($row_ps=mysqli_fetch_array($sql_ps))!=false)
{			
$ps_id=$row_ps['id']; 
$ps_title=$row_ps['title']; 
$partners_str.='<option value="'.$ps_id.'">'.$ps_title.'</option>';
$partners_array[$ps_id]=$ps_title;
}
	
		$div_partners='<h3 style="border-bottom:thin solid #CCC;text-align:left;">1.2: Partners / Sponsors </h3>
<table class="table table-bordered" id="sample_partners">
 <thead>
 <tr>
    <th rowspan="2" style="border-bottom: 1px solid #CCC;width:30px;text-align:left;">#</th>
    <th rowspan="2" style="border-bottom: 1px solid #CCC;width:300px;text-align:left;">Partners/Sponsors</th>
    <th rowspan="2" style="border-bottom: 1px solid #CCC;width:400px;text-align:left;">Name</th>
    <th colspan="2" style="border-bottom: 1px solid #CCC;text-align:center" > Amount (Rs.) </th>
    </tr>
 <tr>
   <th style="border-bottom: 1px solid #CCC;width:100px;" >Planned</th>';
  if($par_aamount>0) 
   $div_partners.='<th style="border-bottom: 1px solid #CCC;width:100px;" >Actual </th>';
   $div_partners.='</tr>
            
                            </thead>
                            <tbody>';
					
	 $sql_partners='SELECT id,t_task_allocation_id,organization_id,organ_name,organ_logo,organ_amount,organ_aamount,  created_dt, created_by FROM t_task_allocation_organization WHERE del=1 AND  t_task_allocation_id="'.$ta_id.'" ORDER BY id ASC '; 
      $result_partners=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_partners);
	  $row_count_partners= mysqli_num_rows($result_partners);
	  $counter_partners=$partners_ttamount=$partners_attamount=0;
	  if( $row_count_partners>0){
		  while(($row_partners=mysqli_fetch_array($result_partners))!=false)
	   {
	        $partners_id=$row_partners['id'];
		    $partners_tid=$row_partners['t_task_allocation_id'];
			$partners_id=$row_partners['organization_id'];
			$partners_name=$row_partners['organ_name'];
			$partners_logo=$row_partners['organ_logo'];
			$partners_amount=$row_partners['organ_amount'];
			$partners_aamount=$row_partners['organ_aamount'];
	        $partners_created_dt=$row_partners['created_dt'];
		    $partners_created_by=$row_partners['created_by'];
		    
   $partners_ttamount+=$partners_amount;
   $partners_attamount+=$partners_aamount;
$partners_str1='';
foreach($partners_array as $oid => $otitle){
if($partners_id==$oid)
$partners_str1.=$otitle;

}	

$div_partners.='<tr class="odd gradeX"> 
 <td>'.($counter_partners+1).'</td>
<td>'.$partners_str1.'</td>
<td >'.$partners_name.'</td>
<td align="right" >'.IND_money_format($partners_amount).'</td>';
   if($par_aamount>0) 
 $div_partners.='<td align="right" >'.IND_money_format($partners_aamount).'</td>';
 $div_partners.='</tr>';
					$counter_partners++;		  
	  }
	  }
 $div_partners.='<tr class="odd gradeX"> 
 <td style="border-top:thin solid #CCC; border-bottom:thin solid #CCC;"></td>
<td style="border-top:thin solid #CCC; border-bottom:thin solid #CCC;"></td>
<td style="border-top:thin solid #CCC; border-bottom:thin solid #CCC;">Total:</td>
<td align="right" style="border-top:thin solid #CCC; border-bottom:thin solid #CCC;">'.($partners_ttamount?IND_money_format($partners_ttamount):0).'</td>';
if($par_aamount>0) 
   $div_partners.='<td align="right" style="border-top:thin solid #CCC; border-bottom:thin solid #CCC;">'.($partners_attamount?IND_money_format($partners_attamount):0).'</td>';
   $div_partners.='</tr></tbody></table>';
	   // $income+=$partners_ttamount;
	    if( $row_count_partners>0)
		echo $div_partners;
		
		?></div></div>
		<?PHP
	   $sql_bs='SELECT rsend_approval,budget_rexpenses,budget_status,budget_rstatus FROM  t_budget WHERE del=1 AND task_allocation_id="'.$ta_id.'" '; 
       $result_bs=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_bs);
	   $row_bs=mysqli_fetch_array($result_bs); 
	   $bud_s=$row_bs[0]; 
	   $revis_exp=$row_bs[1];
	  
	   $bud_st=$row_bs[2];
	   $bud_rst=$row_bs[3];
							    ?>
							    
							    
<div class="form-group " >
  <div class="col-sm-6" id="bud_tab">
   <ul class="nav nav-tabs" role="tablist">
      <?PHP if($bud_s==0){ ?>
    <li role="presentation" <?PHP echo $active1 ?>><a  href="#myModalBR" role="tab" data-toggle="tab">Budget Request</a></li>
    <?PHP} ?>
    <?PHP //if($bud_rst==1 ){
     if(($bud_rst==1) || ($c_to_date2 > $c_to_date1) ){?>
	<li role="presentation" <?PHP echo $active2 ?>><a  href="#myModalBF" role="tab" data-toggle="tab" >Budget Final</a></li>
 <?PHP} ?>
	</ul>
</div> 	   </div>					    
<div class="tab-content">
	<div role="tabpanel" class="tab-pane <?PHP echo $active11 ?>"   id="myModalBR" >	
	<div class="form">
	    <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post">
						    
	   <div class="form-group ">
		 <div class="col-sm-6">  <h2>2: Expenses </h2>       </div>
	  </div>
	 <div class="form-group ">
     <div class="col-sm-6"> 
    	 <?PHP 
    	 
    	     	 
    	 
	    
$div_budget='<table class="table table-bordered" id="sample_budget" style="width:700px">
                            <thead>
                               <tr> 
							 <th style="background-color:#CCC;">#</th>
							 	<th style="background-color:#DDD;width:200px">Title</th>
                                <th style="background-color:#CCC;">Detail</th>
								<th style="background-color:#CCC;" nowrap>Amount (Rs.) </th>
							</tr>
                            </thead>
                            <tbody>';
 $div_budget_print='<table class="table table-bordered" >
                            <thead>
                               <tr height="30"> 
							 <th style="border-top:thin solid #CCC;border-left:thin solid #CCC;border-bottom:thin solid #CCC;border-right:thin solid #CCC;width:30px;">#</th>
							 	<th style="border-top:thin solid #CCC;border-right:thin solid #CCC;border-bottom:thin solid #CCC;width:300px;text-align:left;">Title</th>
                                <th style="border-top:thin solid #CCC;border-right:thin solid #CCC;border-bottom:thin solid #CCC;width:400px;text-align:left;">Detail</th>
								<th style="border-top:thin solid #CCC;border-right:thin solid #CCC;border-bottom:thin solid #CCC;text-align:right;" nowrap>Amount (Rs.) </th>';
								if($revis_exp>0) 
								 $div_budget_print.='<th style="border-top:thin solid #CCC;border-right:thin solid #CCC;border-bottom:thin solid #CCC;text-align:right;" nowrap>Revised <br>Amount (Rs.) </th>';	
								if($participator_attamount>0 || $par_aamount>0)  
								 $div_budget_print.='<th style="border-top:thin solid #CCC;border-right:thin solid #CCC;border-bottom:thin solid #CCC;text-align:center;" nowrap>Actual <br> Amount(Rs.) </th>';
                               $div_budget_print.='</tr>
                            </thead>
                            <tbody>';
        
        
   $sql_tt=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM t_budget WHERE del=1  AND task_allocation_id='.$ta_id.''); 
   $result_count_tt=mysqli_num_rows($sql_tt);
     if($result_count_tt > 0)
  {

 $trId=0;
 $trows=mysqli_num_rows($sql_tt);
while(($row_tt=mysqli_fetch_array($sql_tt))!=false)
{
$budget_id=$row_tt['id']; 
$budget_title=$row_tt['budget_title']; 
$budget_details=$row_tt['budget_details'];
$budget_amount=$row_tt['budget_amount'];
$budget_ramount=$row_tt['budget_ramount'];

$budget_arr_str='';
 foreach($budget_array as $ttid => $ttlabel){
if($ttid==$budget_title){
  $budget_arr_str='<input type="hidden" class="form-control " id="budget_title_'.$trId.'" name="budget_title[]" value="'.$ttid.'"/>'.$ttlabel.''  ;   
  $budget_arr_str_print=$ttlabel;
}
 }  
 
 
                       $div_budget.=' <tr class="odd gradeX">
                                 <td><input class="form-control" name="budget_id[]" id="budget_id_'.$trId.'" type="hidden" value="'.$budget_id.'" >'.($trId+1).'</td>
                                 <td style="width:200px">'.$budget_arr_str.'</td>
                                <td > <input class="form-control" name="budget_details[]" id="budget_details_'.$trId.'" type="text" size="50"  required value="'.$budget_details.'" ></td>
                                <td > <input class="form-control" name="budget_amount[]" id="budget_amount_'.$trId.'" type="text" size="10"  required style="text-align:right" value="'.$budget_amount.'"  onkeyup="call_total_expenses()"></td>';
                               if($bud_st==0)
                                $div_budget.='<td>'.($trows==($trId+1)?'<input name="button" id="button_'.($trId+1).'" type="button" class="btn btn-info" onClick="call_add_rows()" value="+" />':'').'</td>';
                              $div_budget.='</tr>';
                               
                         $div_budget_print.=' <tr class="odd gradeX" height="30">
                                 <td style="border-bottom:1px solid #999999;border-left:1px solid #999999;border-right:1px solid #999999;" >'.($trId+1).'</td>
                                 <td style="border-bottom:1px solid #999999;border-right:1px solid #999999;width:200px">'.$budget_arr_str_print.'</td>
                                <td style="border-bottom:1px solid #999999;border-right:1px solid #999999;">'.$budget_details.'</td>
                                <td style="border-bottom:1px solid #999999;border-right:1px solid #999999;width:100px;" align="right" >'.IND_money_format($budget_amount).'</td>';
                               if($revis_exp>0)
                              $div_budget_print.='<td style="border-bottom:1px solid #999999;border-right:1px solid #999999;width:100px;" align="right">'.IND_money_format($budget_ramount).'</td>'; 
                              if($participator_attamount>0 || $par_aamount>0)  
                               $div_budget_print.='<td style="border-bottom:1px solid #999999;border-right:1px solid #999999;width:100px;" align="right">'.(($revis_exp>0)?IND_money_format($budget_ramount):IND_money_format($budget_amount)).'</td>'; 
                               $div_budget_print.=' </tr>';
                              
                               $trId++;
    
  }    
      
  }else{
                            
 $sql_tt=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM t_budget_expenses WHERE del=1  ORDER BY t_order ASC '); 
 $result_count_tt=mysqli_num_rows($sql_tt);
 $trId=0;
 $trows=mysqli_num_rows($sql_tt);
while(($row_tt=mysqli_fetch_array($sql_tt))!=false)
{			
$tt_id=$row_tt['id']; 
$tt_type=$row_tt['title']; 
$budget_arr_str='';
 foreach($budget_array as $ttid => $ttlabel){
if($ttid==$tt_id)
  $budget_arr_str='<input type="hidden" class="form-control " id="budget_title_'.$trId.'" name="budget_title[]" value="'.$ttid.'"/>'.$tt_type.''  ;      
 }
                           $div_budget.='<tr class="odd gradeX">
                                 <td>'.($trId+1).'</td>
                                <td style="width:200px">'.$budget_arr_str.'</td>
                                <td> <input class="form-control" name="budget_details[]" id="budget_details_'.$trId.'" type="text" size="50"  required  ></td>
                                <td> <input class="form-control" name="budget_amount[]" id="budget_amount_'.$trId.'" type="text" size="10"  required style="text-align:right" onkeyup="call_total_expenses()"></td>
                                <td>'.($trows==($trId+1)?'<input name="button" id="button_'.($trId+1).'" type="button" class="btn btn-info" onClick="call_add_rows()" value="+" />':'').'</td>
                              </tr>';
                             
                              $trId++;
                            
}  
}

                            
	$div_budget.='</tbody> </table>';

  
  $sql_bud='SELECT budget_expenses,budget_rexpenses,budget_income,budget_tamount,budget_required,budget_rrequired,budget_required_whom,send_approval,send_approval_date,budget_status,budget_approved_date,budget_rstatus,budget_rapproved_date,rsend_approval,budget_rrexpenses,budget_fstatus,budget_fapproved_date FROM  t_budget WHERE del=1 AND  task_allocation_id ="'.$ta_id.'"'; 
                               $result_bud=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_bud);
                               $row_bud=mysqli_fetch_array($result_bud); 
                                $budget_expenses=$row_bud['budget_expenses'];
                                $budget_rexpenses=$row_bud['budget_rexpenses'];
                                $budget_income=$row_bud['budget_income'];
                                $budget_tamount=$row_bud['budget_tamount'];
                                $budget_required=$row_bud['budget_required'];
                                 $budget_rrequired=$row_bud['budget_rrequired'];
                                $budget_required_whom=$row_bud['budget_required_whom'];
                                $send_approval=$row_bud['send_approval'];
                                $send_approval_date=$row_bud['send_approval_date'];
                                $budget_status=$row_bud['budget_status'];
                                $budget_approved_date=$row_bud['budget_approved_date'];
                                 $rsend_approval=$row_bud['rsend_approval'];
                                 $budget_rrexpenses=$row_bud['budget_rrexpenses'];
                                 $budget_fstatus=$row_bud['budget_fstatus'];
                                   $budget_fapproved_date=$row_bud['budget_fapproved_date'];
                                    $budget_rstatus=$row_bud['budget_rstatus'];
                                   $budget_rapproved_date=$row_bud['budget_rapproved_date'];
                               
                                $budget_tamount=$budget_rtamount=0;  
                                $budget_tamount=$income-$budget_expenses;
                                
                                $budget_rtamount=$income-$budget_rexpenses;
                                
                                if($participator_attamount>0 && $par_aamount>0) {
                                    $budget_aincome=  $participator_attamount+$par_aamount;
                                  if($budget_rexpenses>0)
                                  $budget_atamount=($participator_attamount+$par_aamount)-$budget_rexpenses;  
                                  else
                                  $budget_atamount=($participator_attamount+$par_aamount)-$budget_expenses;
                                }else if($participator_attamount>0 && $par_aamount==0) {
                                 $budget_aincome=  $participator_attamount+$par_amount;
                                 if($budget_rexpenses>0)
                                 $budget_atamount=($participator_attamount+$par_amount)-$budget_rexpenses;
                                 else
                                 $budget_atamount=($participator_attamount+$par_amount)-$budget_expenses;
                                }
                                 else if($participator_attamount==0 && $par_aamount>0) {
                                 $budget_aincome=  $participator_ttamount+$par_aamount;
                                  if($budget_rexpenses>0)
                                  $budget_atamount=($participator_ttamount+$par_aamount)-$budget_rexpenses;
                                  else  
                                  $budget_atamount=($participator_ttamount+$par_aamount)-$budget_expenses;   
                                 }
                                 
                             if($budget_rexpenses>0 )
                              {
                                 /*$budget_arrpending=($budget_rrequired+$budget_aincome)-$budget_rexpenses;
                                  $budget_rpending=($budget_rrequired+$budget_income)-$budget_rexpenses;
                                  $budget_pending=($budget_income+$budget_required)-$budget_expenses; */
                                   $budget_arrpending=$budget_rexpenses-$budget_rrequired;
                                  $budget_rpending=$budget_rexpenses-$budget_rrequired;
                                  $budget_pending=$budget_expenses-$budget_required;
                              }else if($budget_expenses>0 )
                              {
                                 /* $budget_arrpending=($budget_required+$budget_aincome)-$budget_expenses;
                                  $budget_pending=($budget_income+$budget_required)-$budget_expenses;*/ 
                                  $budget_arrpending=$budget_expenses-$budget_required;
                                  $budget_pending=$budget_expenses-$budget_required;
                              }
  
    $div_budget_print.='     <tr class="odd gradeX" height="30">
                                 <td style="border-bottom:1px solid #999999;border-left:1px solid #999999;" ></td>
                                 <td style="border-bottom:1px solid #999999;width:200px"></td>
                                <td style="border-bottom:1px solid #999999;border-right:1px solid #999999;font-weight:bold;">Total Expenses</td>
                                <td style="border-bottom:1px solid #999999;border-right:1px solid #999999;width:100px;font-weight:bold;" align="right" >'.IND_money_format($budget_expenses).'</td>';
                                 if($revis_exp>0)
                                 $div_budget_print.='<td style="border-bottom:1px solid #999999;border-right:1px solid #999999;width:100px;font-weight:bold;" align="right">'.IND_money_format($budget_rexpenses).'</td>'; 
                                if($participator_attamount>0 || $par_aamount>0)  
                                $div_budget_print.='<td style="border-bottom:1px solid #999999;border-right:1px solid #999999;width:100px;font-weight:bold;" align="right">'.(($revis_exp>0)?IND_money_format($budget_rexpenses):IND_money_format($budget_expenses)).'</td>'; 
                                $div_budget_print.=' </tr>
                                 <tr class="odd gradeX" height="30">
                                 <td style="border-bottom:1px solid #999999;border-left:1px solid #999999;" ></td>
                                 <td style="border-bottom:1px solid #999999;width:200px"></td>
                                <td style="border-bottom:1px solid #999999;border-right:1px solid #999999;font-weight:bold;">Total Income (Participants+Sponsors)</td>
                                <td style="border-bottom:1px solid #999999;border-right:1px solid #999999;width:100px;font-weight:bold;" align="right" >'.IND_money_format($income).'</td>';
                                 if($revis_exp>0)
                                 $div_budget_print.='<td style="border-bottom:1px solid #999999;border-right:1px solid #999999;width:100px;font-weight:bold;" align="right">'.IND_money_format($income).'</td>'; 
                                if($participator_attamount>0 || $par_aamount>0)  
                                $div_budget_print.='<td style="border-bottom:1px solid #999999;border-right:1px solid #999999;width:100px;font-weight:bold;" align="right">'.IND_money_format($aincome).'</td>'; 
                                $div_budget_print.=' </tr>
                                <tr class="odd gradeX" height="30">
                                 <td style="border-bottom:1px solid #999999;border-left:1px solid #999999;" ></td>
                                 <td style="border-bottom:1px solid #999999;width:200px"></td>
                                <td style="border-bottom:1px solid #999999;border-right:1px solid #999999;font-weight:bold;">Gain</td>
                                <td style="border-bottom:1px solid #999999;border-right:1px solid #999999;width:100px;font-weight:bold;" align="right" >'.IND_money_format($budget_tamount).'</td>';
                                 if($revis_exp>0)
                                 $div_budget_print.='<td style="border-bottom:1px solid #999999;border-right:1px solid #999999;width:100px;font-weight:bold;" align="right">'.IND_money_format($budget_rtamount).'</td>'; 
                                if($participator_attamount>0 || $par_aamount>0)  
                                $div_budget_print.='<td style="border-bottom:1px solid #999999;border-right:1px solid #999999;width:100px;font-weight:bold;" align="right">'.IND_money_format($budget_atamount).'</td>'; 
                                $div_budget_print.=' </tr>
                                <tr class="odd gradeX" height="30">
                                 <td style="border-bottom:1px solid #999999;border-left:1px solid #999999;" ></td>
                                 <td style="border-bottom:1px solid #999999;width:200px"></td>
                                <td style="border-bottom:1px solid #999999;border-right:1px solid #999999;font-weight:bold;">Required Advance</td>
                                <td style="border-bottom:1px solid #999999;border-right:1px solid #999999;width:100px;font-weight:bold;" align="right" >'.IND_money_format($budget_required).'</td>';
                                 if($revis_exp>0)
                                 $div_budget_print.='<td style="border-bottom:1px solid #999999;border-right:1px solid #999999;width:100px;font-weight:bold;" align="right">'.IND_money_format($budget_rrequired).'</td>'; 
                                if($participator_attamount>0 || $par_aamount>0)  
                                $div_budget_print.='<td style="border-bottom:1px solid #999999;border-right:1px solid #999999;width:100px;font-weight:bold;" align="right">'.($budget_rrequired?IND_money_format($budget_rrequired):IND_money_format($budget_required)).'</td>'; 
                                $div_budget_print.=' </tr>
                                <tr class="odd gradeX" height="30">
                                 <td style="border-bottom:1px solid #999999;border-left:1px solid #999999;;" ></td>
                                 <td style="border-bottom:1px solid #999999;width:200px"></td>
                                <td style="border-bottom:1px solid #999999;border-right:1px solid #999999;font-weight:bold;">Pending Advance</td>
                                <td style="border-bottom:1px solid #999999;border-right:1px solid #999999;width:100px;font-weight:bold;" align="right" >'.IND_money_format($budget_pending).'</td>';
                                 if($revis_exp>0)
                                 $div_budget_print.='<td style="border-bottom:1px solid #999999;border-right:1px solid #999999;width:100px;font-weight:bold;" align="right">'.IND_money_format($budget_rpending).'</td>'; 
                                if($participator_attamount>0 || $par_aamount>0)  
                                $div_budget_print.='<td style="border-bottom:1px solid #999999;border-right:1px solid #999999;width:100px;font-weight:bold;" align="right">'.IND_money_format($budget_arrpending).'</td>'; 
                                $div_budget_print.=' </tr>
                                <tr class="odd gradeX" height="30">
                                 <td style="border-bottom:1px solid #999999;border-left:1px solid #999999;" ></td>
                                 <td style="border-bottom:1px solid #999999;width:200px"></td>
                                <td style="border-bottom:1px solid #999999;font-weight:bold;">Required Whom: '.$budget_required_whom.'</td>
                                <td style="border-bottom:1px solid #999999;width:100px;font-weight:bold;" align="right" ></td>';
                                 if($revis_exp>0)
                                 $div_budget_print.='<td style="border-bottom:1px solid #999999;border-right:1px solid #999999;width:100px;font-weight:bold;" align="right"></td>'; 
                                if($participator_attamount>0 || $par_aamount>0)  
                                $div_budget_print.='<td style="border-bottom:1px solid #999999;border-right:1px solid #999999;width:100px;font-weight:bold;" align="right"></td>'; 
                                $div_budget_print.=' </tr>';
  
  
  
  
  
  
    $div_budget_print.='</tbody></table>';
    if($revis_exp>0 && $bud_st==1)
    echo $div_budget_print;
    else
	  echo $div_budget;
	  ?>

							  </div>
							  </div>		
							  <?PHP 
							   
?>
<div class="form-group " id="div_total_amount" >
    							  <div class="col-sm-6"> 
    						 <?PHP 
    						 $sum_budget_disp='<table  class="table table-bordered">
    							      <tr><td width="450">Total: </td><td width="110"><input id="total_expenses1"  type="text" class="form-control" size="10" style="text-align:right" value="'.$budget_expenses.'" readonly/></td><td></td></tr></table></div></div>
							    <div class="form-group " id="div_total_amount" >
    							  <div class="col-sm-6"> 
    							  <table style="width:700px;margin-top:50px;" class="table table-bordered">
    							      <tr><td width="450">Total Expenses</td><td width="110"><input id="total_expenses" name="total_expenses" type="text" class="form-control" size="10" style="text-align:right" value="'.$budget_expenses.'" readonly/></td><td></td></tr>
    							      <tr><td width="450">Total Income(Participants+Sponsors)</td><td><input id="total_income" name="total_income" type="text" class="form-control" size="10" style="text-align:right" value="'.$income.'" readonly /></td><td></td></tr>
    							      <tr><td width="450">Gain<span id="Pl" style="padding-left:300px"></span></td><td><input id="total_amount" name="total_amount" type="text" class="form-control" size="10" style="text-align:right"  value="'.$budget_tamount.'"  readonly /></td><td></td></tr>
    							      <tr><td width="450">Required Advance</td><td><input id="required_amount" name="required_amount" type="text" class="form-control" size="10" style="text-align:right"  value="'.$budget_required.'"  /></td><td></td></tr>
    							  <tr><td width="450">Required Whom</td><td colspan="2"><input id="required_whom" name="required_whom" type="text" class="form-control" size="20"  value="'.$budget_required_whom .'"  /></td></tr>
    							  
    							  </table>';
    							 
    						
    							   if($revis_exp>0 && $bud_st==1) 
    							    echo $sum_budget;
    							    else
    							    echo $sum_budget_disp;
    							  ?>
    							  </div></div>
    							 
    							  
 <textarea id="idcard_style_id" style="display:none;"><?PHP $style_txt="<link href='css/circular.css?v=2' rel='stylesheet' type='text/css' />"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
         
   
  <div class="col-sm-12" id="div_budget_print"  style="display:none;">
       
<div class="container"  style="background: url(files/certificate/letterhead_color_circular.jpg);  background-size:  100%; ">
<div class="pheader" style="height:auto;"> 
<p class="top_content1" style="text-align:center;">Budget</p> 
<table width="100%" cellspacing="0" cellpadding="0" border="0" align="center">
<tr> 
<td width="45%" valign="top" align="left" class="top_content1">Ref: BUD/APDCH/<?PHP echo str_pad($ta_id,5,'0',STR_PAD_LEFT) ?> </td>
<td width="45%" valign="top" align="right" class="top_content1"><?PHP echo  date('d.m.Y') ?></td>
</tr>
</table>

<p class="top_heading" style="text-align:center; text-decoration:underline;font-size: 22px!important;"><?PHP echo $task_name ?></br></br></p>
</div>
<div class="pbody" style="height:auto; min-height:500px;font-size: 16px!important;"> 
 <?PHP echo '<h3> 2: Expenses </h3>'. $div_budget_print.'<br>'.$sum_budget;

 
 ?>

 
 <p><table cellpadding="0" cellspacing="0" border="0" width="100%" style="margin-top:150px" ><tr><td width="250px">Process Owner</td><td>Principal</td></tr></table></p> </div>

</div> </div>

								    <div class="form-group">
                                          <div class="col-sm-offset-2 col-sm-10">
                                            <?PHP if($budget_status==0 && $budget_rstatus==0 && (	$participator_attamount==0 && $par_aamount==0))
                                              { ?>
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Save">Save & Draft</button>
                                              <?PHP if($send_approval==0  && (	$participator_attamount==0 && $par_aamount==0)){ ?>
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Send">Send to Approval</button>
                                              <?PHP } else { ?>
                                               <button class="btn btn-default" name="Submit2" type="button" value="Wait">Waiting for Approval</button>
                                               <?PHP }   ?>
                                              <?PHP }else{
                                                  if($budget_status==2)
                                                  {
                                                echo '<span style="background-color:red;color:white;padding:2px;margin-left:140px;">Rejected</span> On '.date('d-m-Y',strtotime($budget_approved_date));
                                                  }else if($budget_status==1 && $budget_fstatus==1 && $budget_rrexpenses !=0)
                                                  {
                                                       echo '<span style="background-color:green;color:white;padding:2px;margin-left:140px;"> Approved Final Budget</span> On '.date('d-m-Y',strtotime($budget_fapproved_date)) .' ';
                                                  }else if($budget_status==1 && $budget_fstatus==0 && $rsend_approval==1 && $budget_rrexpenses !=0)
                                                  {
                                                       echo '<span style="background-color:green;color:white;padding:2px;margin-left:140px;">Revised Waiting for Budget Final</span>';
                                                  }else if($budget_status==0 && $budget_rstatus==1 && $budget_fstatus==0 && $rsend_approval==0 && $budget_rexpenses !=0)
                                                  {
                                                       echo '<span style="background-color:green;color:white;padding:2px;margin-left:140px;">Revised Budget</span> On '.date('d-m-Y',strtotime($budget_rapproved_date)) .' 	<a data-toggle="modal" href="#myModalBudDetails"  style="color:#0000CC; " ><i class="icon-arrow-right"></i>&nbsp;&nbsp;View Details</a>';
                                                  }else if($budget_status==1 && $budget_fstatus==0 && $rsend_approval==0 && $budget_rrexpenses ==0){
                                                       echo '<span style="background-color:green;color:white;padding:2px;margin-left:140px;">Approved</span> On '.date('d-m-Y',strtotime($budget_approved_date)) .' 	<a data-toggle="modal" href="#myModalBudDetails"  style="color:#0000CC; " ><i class="icon-arrow-right"></i>&nbsp;&nbsp;View Details</a>';
                                                  }
                                              
                                              } 
                                              
                                              ?><button class="btn btn-danger" name="Submit3" type="button" value="Print" onclick="callPrintContent('div_budget_print','0','idcard_style_id')">Print</button>
											  <input type="hidden" name="edit_row_id" value="<?PHP  echo $edit_row_id ?>" />
											   <input type="hidden" name="task_id" value="<?PHP  echo $ta_id ?>" />
											  
                                          </div>
                                      </div>
                      
                                      		<div class="modal fade" id="myModalBudDetails" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                                  <div class="modal-dialog">
                                      <div class="modal-content">
                                          <div class="modal-header">
                                              <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
            <h4 class="modal-title">Budget Details</h4>
                                          </div>
            <div class="modal-body">
                             
							    <?PHP 
							       $ta_id=$ta_id;
$budget_str='';
$budget_array=array();
$sql_b=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, title FROM  t_budget_expenses WHERE del=1 ORDER BY t_order ASC'); 
while(($row_b=mysqli_fetch_array($sql_b))!=false)
{			
$bb_id=$row_b['id']; 
$bb_title=$row_b['title']; 
$budget_str.='<option value="'.$bb_id.'">'.$bb_title.'</option>';
$budget_array[$bb_id]=$bb_title;
}
	
	
   $sql_section='SELECT id, task_name FROM  t_task_allocation WHERE del=1 AND id="'.$ta_id.'" '; 
       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	   $row_section=mysqli_fetch_array($result_section); 
	   $task_name=$row_section['task_name'];
	?>
	   <div class="form-group ">
		 <div class="col-sm-6">  <h2>2: Expenses </h2>       </div>
	  </div>
							
    	 <?PHP 

 $div_budget_print='<table class="table table-bordered">
                            <thead>
                               <tr height="30"> 
							 <th rowspan="2" style="border-top:thin solid #CCC;border-left:thin solid #CCC;border-bottom:thin solid #CCC;width:30px;border-right:thin solid #CCC;">#</th>
							 	<th rowspan="2" style="border-top:thin solid #CCC;border-right:thin solid #CCC;border-bottom:thin solid #CCC;width:300px;text-align:left;">Title</th>
                                <th rowspan="2" style="border-top:thin solid #CCC;border-right:thin solid #CCC;border-bottom:thin solid #CCC;width:300px;text-align:left;">Detail</th>
								<th colspan="2" style="border-top:thin solid #CCC;border-right:thin solid #CCC;border-bottom:thin solid #CCC;text-align:center;"> Amount  (Rs.)</th>
							  </tr>
                               <tr>
                                 <th style="border-top:thin solid #CCC;border-right:thin solid #CCC;border-bottom:thin solid #CCC;text-align:right;">Request</th>';
                                  if($revis_exp>0)
                                  $div_budget_print.='<th width="80" style="border-top:thin solid #CCC;border-right:thin solid #CCC;border-bottom:thin solid #CCC;text-align:right;">Revised</th>';
                                 if($participator_attamount>0 || $par_aamount>0) 
                                  $div_budget_print.='<th width="80" style="border-top:thin solid #CCC;border-right:thin solid #CCC;border-bottom:thin solid #CCC;text-align:right;">Actual</th>';
                                $div_budget_print.='</tr>
                            </thead>
                            <tbody>';
        
        
   $sql_tt=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM t_budget WHERE del=1  AND task_allocation_id='.$ta_id.' AND send_approval=1'); 
   $result_count_tt=mysqli_num_rows($sql_tt);
     if($result_count_tt > 0)
  {

 $trId=0;
 $trows=mysqli_num_rows($sql_tt);
while(($row_tt=mysqli_fetch_array($sql_tt))!=false)
{
$budget_id=$row_tt['id']; 
$budget_title=$row_tt['budget_title']; 
$budget_details=$row_tt['budget_details'];
$budget_amount=$row_tt['budget_amount'];
$budget_ramount=$row_tt['budget_ramount'];

$budget_arr_str='';
 foreach($budget_array as $ttid => $ttlabel){
if($ttid==$budget_title){
   
  $budget_arr_str_print=$ttlabel;
}
 }        
                         $div_budget_print.=' <tr class="odd gradeX" height="30">
                                 <td style="border-bottom:thin solid #CCC;border-right:thin solid #CCC;border-left:thin solid #CCC;">'.($trId+1).'</td>
                                 <td style="width:200px;border-bottom:thin solid #CCC;border-right:thin solid #CCC;">'.$budget_arr_str_print.'</td>
                                <td style="border-bottom:thin solid #CCC;border-right:thin solid #CCC;">'.$budget_details.'</td>
                                <td style="border-bottom:thin solid #CCC;border-right:thin solid #CCC;" align="right">'.IND_money_format($budget_amount).'</td>';
                                 if($revis_exp>0)
                                  $div_budget_print.='<td style="border-bottom:thin solid #CCC;border-right:thin solid #CCC;" align="right">'.IND_money_format($budget_ramount).'</td>';
                                 if($participator_attamount>0 || $par_aamount>0) 
                                 $div_budget_print.='<td style="border-bottom:thin solid #CCC;border-right:thin solid #CCC;" align="right">'.(($revis_exp>0)?IND_money_format($budget_ramount):IND_money_format($budget_amount)).'</td>'; 
                              $div_budget_print.='</tr>';
                              
                               $trId++;
    
  }    
      
  }
  
  $sql_bud='SELECT budget_expenses,budget_income,budget_tamount,budget_required,budget_required_whom,send_approval,send_approval_date,budget_rexpenses,budget_rrequired,budget_status,budget_rtamount FROM  t_budget WHERE del=1 AND  task_allocation_id ="'.$ta_id.'"  AND send_approval=1'; 
                               $result_bud=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_bud);
                               $row_bud=mysqli_fetch_array($result_bud); 
                                $budget_expenses=$row_bud['budget_expenses'];
                                $budget_income=$row_bud['budget_income'];
                                $budget_tamount=$row_bud['budget_tamount'];
                                $budget_required=$row_bud['budget_required'];
                                $budget_required_whom=$row_bud['budget_required_whom'];
                                $send_approval=$row_bud['send_approval'];
                                $send_approval_date=$row_bud['send_approval_date'];
                                $budget_rrequired=$row_bud['budget_rrequired'];
                                $budget_rexpenses=$row_bud['budget_rexpenses'];
                                $budget_status=$row_bud['budget_status'];
                                 $budget_rtamount=$row_bud['budget_rtamount'];
                                 
                                $budget_tamount=$budget_rtamount=0;
                               /* $budget_tamount=$income-$budget_expenses;
                                $budget_rtamount=$income-$budget_rexpenses;*/
                                
                                if($participator_attamount>0 && $par_aamount>0) {
                                    $budget_aincome=  $participator_attamount+$par_aamount;
                                  if($budget_rexpenses>0)
                                  $budget_atamount=($participator_attamount+$par_aamount)-$budget_rexpenses;  
                                  else
                                  $budget_atamount=($participator_attamount+$par_aamount)-$budget_expenses;
                                }else if($participator_attamount>0 && $par_aamount==0) {
                                 $budget_aincome=  $participator_attamount+$par_amount;
                                 if($budget_rexpenses>0)
                                 $budget_atamount=($participator_attamount+$par_amount)-$budget_rexpenses;
                                 else
                                 $budget_atamount=($participator_attamount+$par_amount)-$budget_expenses;
                                }
                                 else if($participator_attamount==0 && $par_aamount>0) {
                                 $budget_aincome=  $participator_ttamount+$par_aamount;
                                  if($budget_rexpenses>0)
                                  $budget_atamount=($participator_ttamount+$par_aamount)-$budget_rexpenses;
                                  else  
                                  $budget_atamount=($participator_ttamount+$par_aamount)-$budget_expenses;   
                                 }
                                 
                             if($budget_rexpenses>0 )
                              {
                                /* $budget_arrpending=($budget_rrequired+$budget_aincome)-$budget_rexpenses;
                                  $budget_rpending=($budget_rrequired+$budget_income)-$budget_rexpenses;
                                  $budget_pending=($budget_income+$budget_required)-$budget_expenses; */
                                  $budget_arrpending=$budget_rexpenses-$budget_rrequired;
                                  $budget_rpending=$budget_rexpenses-$budget_rrequired;
                                  $budget_pending=$budget_expenses-$budget_required;
                                   $budget_rtamount=$budget_income-$budget_rexpenses;
                              }else if($budget_expenses>0 )
                              {
                                 /* $budget_arrpending=($budget_required+$budget_aincome)-$budget_expenses;
                                  $budget_pending=($budget_income+$budget_required)-$budget_expenses; */
                                  $budget_arrpending=$budget_expenses-$budget_required;
                                  $budget_pending=$budget_expenses-$budget_required; 
                              }
           $budget_tamount=$budget_income-$budget_expenses;
        
                         $div_budget_print.=' <tr class="odd gradeX" height="30">
                                 <td style="border-top:thin solid #CCC;border-left:thin solid #CCC;"></td>
                                 <td style="width:200px;border-top:thin solid #CCC;"></td>
                                 <td style="border-top:thin solid #CCC;border-right:thin solid #CCC;">Total Expenses</td>
                                 <td style="border-top:thin solid #CCC;border-right:thin solid #CCC;" align="right">'.IND_money_format($budget_expenses).'</td>';
                                  if($revis_exp>0)
                                 $div_budget_print.='<td style="border-top:thin solid #CCC;border-right:thin solid #CCC;" align="right">'.IND_money_format($budget_rexpenses).'</td>';
                                  if($participator_attamount>0 || $par_aamount>0) 
                                 $div_budget_print.='<td style="border-top:thin solid #CCC;border-right:thin solid #CCC;" align="right">'.(($revis_exp>0)?IND_money_format($budget_rexpenses):IND_money_format($budget_expenses)).'</td>';
                                 $div_budget_print.='</tr>
                                 <tr class="odd gradeX" height"30">
                                 <td style="border-top:thin solid #CCC;border-left:thin solid #CCC;"></td>
                                 <td style="border-top:thin solid #CCC;width:200px"></td>
                                 <td style="border-top:thin solid #CCC;border-right:thin solid #CCC;">Total Income (Particpants & Sponsors)</td>
                                 <td style="border-top:thin solid #CCC;border-right:thin solid #CCC;" align="right">'.IND_money_format($budget_income).'</td>';
                                  if($revis_exp>0)
                                 $div_budget_print.='<td style="border-top:thin solid #CCC;border-right:thin solid #CCC;" align="right">'.IND_money_format($budget_income).'</td>';
                                  if($participator_attamount>0 || $par_aamount>0) 
                                   $div_budget_print.='<td style="border-top:thin solid #CCC;border-right:thin solid #CCC;" align="right">'.IND_money_format($budget_aincome).'</td>';
                                $div_budget_print.=' </tr>
                                 <tr class="odd gradeX" height"30">
                                 <td style="border-top:thin solid #CCC;border-left:thin solid #CCC;"></td>
                                 <td style="border-top:thin solid #CCC;width:200px"></td>
                                 <td style="border-top:thin solid #CCC;border-right:thin solid #CCC;">Gain</td>
                                 <td style="border-top:thin solid #CCC;border-right:thin solid #CCC;" align="right">'.IND_money_format($budget_tamount).'</td>';
                                  if($revis_exp>0)
                                 $div_budget_print.='<td style="border-top:thin solid #CCC;border-right:thin solid #CCC;" align="right">'.IND_money_format($budget_rtamount).'</td>';
                                  if($participator_attamount>0 || $par_aamount>0) 
                                   $div_budget_print.='<td style="border-top:thin solid #CCC;border-right:thin solid #CCC;" align="right">'.IND_money_format($budget_atamount).'</td>';
                                $div_budget_print.=' </tr>
                                 <tr class="odd gradeX" height"30">
                                 <td style="border-top:thin solid #CCC;border-left:thin solid #CCC;"></td>
                                 <td style="border-top:thin solid #CCC;width:200px"></td>
                                 <td style="border-top:thin solid #CCC;border-right:thin solid #CCC;">Required Advance</td>
                                 <td style="border-top:thin solid #CCC;border-right:thin solid #CCC;" align="right">'.IND_money_format($budget_required).'</td>';
                                  if($revis_exp>0)
                                 $div_budget_print.='<td style="border-top:thin solid #CCC;border-right:thin solid #CCC;" align="right">'.IND_money_format($budget_rrequired).'</td>';
                                  if($participator_attamount>0 || $par_aamount>0) 
                                   $div_budget_print.='<td style="border-top:thin solid #CCC;border-right:thin solid #CCC;" align="right">'.(($budget_rrequired>0)?IND_money_format($budget_rrequired):IND_money_format($budget_required)).'</td>';
                                 $div_budget_print.='</tr>
                                  <tr class="odd gradeX" height"30">
                                 <td style="border-top:thin solid #CCC;border-left:thin solid #CCC;"></td>
                                 <td style="border-top:thin solid #CCC;width:200px"></td>
                                 <td style="border-top:thin solid #CCC;border-right:thin solid #CCC;">Pending Advance</td>
                                 <td style="border-top:thin solid #CCC;border-right:thin solid #CCC;" align="right">'.IND_money_format($budget_pending).'</td>';
                                  if($revis_exp>0)
                                 $div_budget_print.='<td style="border-top:thin solid #CCC;border-right:thin solid #CCC;" align="right">'.IND_money_format($budget_rpending).'</td>';
                                  if($participator_attamount>0 || $par_aamount>0) 
                                   $div_budget_print.='<td style="border-top:thin solid #CCC;border-right:thin solid #CCC;" align="right">'.IND_money_format($budget_arrpending).'</td>';
                                 $div_budget_print.='</tr>
                                 <tr class="odd gradeX" height"30">
                                 <td style="border-top:thin solid #CCC;"></td>
                                 <td style="border-top:thin solid #CCC;width:200px"></td>
                                 <td style="border-top:thin solid #CCC;" colspan="2">Required Whom: '.$budget_required_whom.'</td>';
                                  if($revis_exp>0)
                                 $div_budget_print.='<td style="border-top:thin solid #CCC;" align="right"></td>';
                                  if($participator_attamount>0 || $par_aamount>0) 
                                  $div_budget_print.=' <td style="border-top:thin solid #CCC;border-right:thin solid #CCC;" align="right"></td>';
                                 $div_budget_print.='</tr>';                
                        
  
  $div_budget_print.='</tbody></table>';
	 
	  ?>

    							  <?PHP
           $c1=$c2=$c3='';
           if($budget_status=='2')
           {
           $c3=' checked ';
           $print_status='<span style="border: thin solid red;padding: 10px;
color: red;font-size: 25px;box-shadow: 2px 5px red;">Rejected</span>';
           }
           else if($budget_status=='1' || $budget_rstatus=='1')
           {
           $c2=' checked ';
           $print_status='<span style="border: thin solid green;padding: 10px;
color: green;font-size: 25px;box-shadow: 2px 5px green; ">Approved</span>';
           }
           else
           {
           $c1=' checked ';
           $print_status='<span style="text-decoration: underline overline dotted #d5d532;border: thin solid #d5d532;padding: 10px;
color: #d5d532;font-size: 25px;box-shadow: 2px 5px #d5d532;">Waiting</span>';
           }
         
          ?>
        


 <?PHP echo $div_budget_print.'<br>'.$print_status; ?>


    </div>
                                     
                                      </div>
                                  </div>
                              </div>
		
		
		  </form>
		</div>
			</div>
			
			
			
			
			
			<!-- Closed Budget Request -->
			
		        <!-- Open Budget Final -->     
	<div role="tabpanel" class="tab-pane <?PHP echo $active21 ?>"  id="myModalBF"  >
	    
   <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" id="requestForm" method="post">
   <?PHP 
							      $ta_id=$ta_id;
$budget_str='';
$budget_array=array();
$sql_b=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, title FROM  t_budget_expenses WHERE del=1 ORDER BY t_order ASC'); 
while(($row_b=mysqli_fetch_array($sql_b))!=false)
{			
$bb_id=$row_b['id']; 
$bb_title=$row_b['title']; 
$budget_str.='<option value="'.$bb_id.'">'.$bb_title.'</option>';
$budget_array[$bb_id]=$bb_title;
}
	
	
   $sql_section='SELECT id, task_name FROM  t_task_allocation WHERE del=1 AND id="'.$ta_id.'" '; 
       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	   $row_section=mysqli_fetch_array($result_section); 
	   $task_name=$row_section['task_name'];
	?>

	   <div class="form-group ">
		 <div class="col-sm-6">  <h2>2: Expenses </h2>       </div>
	  </div>
							  <div class="form-group ">
    							  <div class="col-sm-8"> 
    	 <?PHP 
    	 
    	     	 
    	 
	    
$div_budget='<table class="table table-bordered" id="sample_budget_final">
                            <thead>
                               <tr> 
							 <th rowspan="2" style="background-color:#CCC;">#</th>
							 	<th rowspan="2" style="background-color:#DDD;width:200px">Title</th>
                                <th rowspan="2" style="background-color:#CCC;">Detail</th>
								<th colspan="4" style="background-color:#CCC;text-align:center">Amount  (Rs.)</th>
							
                              </tr>
                               <tr>
                                 <th style="background-color:#CCC;">Request</th>';
                                  if($revis_exp>0)
                                 $div_budget.='<th style="background-color:#CCC;">Revised </th>';
                                $div_budget.=' <th style="background-color:#CCC;">Final</th>';
                               	if($participator_attamount>0 || $par_aamount>0)  
                                $div_budget.='<th style="background-color:#CCC;">Actual</th>';  
                              $div_budget.=' </tr>
                            </thead>
                            <tbody>';
 $div_budget_print_final='<table class="table table-bordered">
                            <thead>
                               <tr height="30"> 
							 <th rowspan="2" style="border-left:thin solid #CCC;border-bottom:thin solid #CCC;border-top:thin solid #CCC;border-right:thin solid #CCC;width:30px;">#</th>
							 	<th rowspan="2" style="border-bottom:thin solid #CCC;border-top:thin solid #CCC;border-right:thin solid #CCC;width:300px;">Title</th>
                                <th rowspan="2" style="border-bottom:thin solid #CCC;border-top:thin solid #CCC;border-right:thin solid #CCC;width:300px;">Detail</th>
								<th colspan="4" style="border-bottom:thin solid #CCC;border-top:thin solid #CCC;border-right:thin solid #CCC;">Amount  (Rs.)</th>
							  </tr>
                               <tr height="30">
                                 <th style="border-bottom:thin solid #CCC;border-right:thin solid #CCC;">Request</th>';
                                  if($revis_exp>0)
                                  $div_budget_print_final.= '<th style="border-bottom:thin solid #CCC;border-right:thin solid #CCC;width:100px;">Revised</th>';
                                  $div_budget_print_final.= '<th width="80" style="border-bottom:thin solid #CCC;border-right:thin solid #CCC;width:100px;">Final </th>';
                                 if($participator_attamount>0 || $par_aamount>0) 
                                 $div_budget_print_final.= '<th width="80" style="border-bottom:thin solid #CCC;border-right:thin solid #CCC;width:100px;">Actual </th>';
                                $div_budget_print_final.='</tr>
                            </thead>
                            <tbody>';
        
        
   $sql_tt=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM t_budget WHERE del=1  AND task_allocation_id='.$ta_id.' AND send_approval=1'); 
   $result_count_tt=mysqli_num_rows($sql_tt);
     if($result_count_tt > 0)
  {

 $trId=0;
 $trows=mysqli_num_rows($sql_tt);
while(($row_tt=mysqli_fetch_array($sql_tt))!=false)
{
$budget_id=$row_tt['id']; 
$budget_title=$row_tt['budget_title']; 
$budget_details=$row_tt['budget_details'];
$budget_amount=$row_tt['budget_amount'];
$budget_ramount=$row_tt['budget_ramount'];
$budget_rramount=$row_tt['budget_rramount'];

$budget_arr_str='';
 foreach($budget_array as $ttid => $ttlabel){
if($ttid==$budget_title){
  $budget_arr_str='<input type="hidden" class="form-control " id="budget_rtitle_'.$trId.'" name="budget_rtitle[]" value="'.$ttid.'"/>'.$ttlabel.''  ;   
  $budget_arr_str_print=$ttlabel;
}
 }  
 
 if($budget_rramount==0 && $budget_ramount>0)
 $budget_rramount=$budget_ramount;
 else if($budget_ramount==0 && $budget_amount>0)
 $budget_rramount=$budget_amount;
 else
 $budget_rramount=$budget_rramount;
 

                         $div_budget.=' <tr class="odd gradeX">
                                 <td><input class="form-control" name="budget_rid[]" id="budget_rid_'.$trId.'" type="hidden" value="'.$budget_id.'" >'.($trId+1).'</td>
                                 <td style="width:200px">'.$budget_arr_str.'</td>
                                <td >'.$budget_details.'</td>
                                <td > <input class="form-control" name="budget_amount[]" id="budget_amount_'.$trId.'" type="text" size="10"  required style="text-align:right" value="'.$budget_amount.'"  onkeyup="call_total_expenses()" readonly></td>';
                                 if($revis_exp>0)
                                 $div_budget.='<td > <input class="form-control" name="budget_ramount[]" id="budget_ramount_'.$trId.'" type="text" size="10"  required style="text-align:right" value="'.$budget_ramount.'"  onkeyup="call_total_rexpenses()" readonly></td>';
                                  $div_budget.='<td > <input class="form-control" name="budget_rramount[]" id="budget_rramount_'.$trId.'" type="text" size="10"  required style="text-align:right" value="'.$budget_rramount.'"  onkeyup="call_total_rrexpenses()"></td>';
                                   	if($participator_attamount>0 || $par_aamount>0)  
                                    $div_budget.='<td  align="right">'.$budget_rramount.'</td>';
                             $div_budget.=' </tr>';
                               
                         $div_budget_print_final.=' <tr class="odd gradeX" height="30">
                                 <td style="border-left:thin solid #CCC;border-bottom:thin solid #CCC;border-right:thin solid #CCC;width:30px;">'.($trId+1).'</td>
                                 <td style="width:200px;border-bottom:thin solid #CCC;border-right:thin solid #CCC;">'.$budget_arr_str_print.'</td>
                                <td style="border-bottom:thin solid #CCC;border-right:thin solid #CCC;">'.$budget_details.'</td>
                                <td align="right" style="border-bottom:thin solid #CCC;border-right:thin solid #CCC;">'.IND_money_format($budget_amount).'</td>';
                                 if($revis_exp>0)
                                $div_budget_print_final.='<td align="right" style="border-bottom:thin solid #CCC;border-right:thin solid #CCC;">'.IND_money_format($budget_ramount).'</td>';
                                $div_budget_print_final.='<td align="right" style="border-bottom:thin solid #CCC;border-right:thin solid #CCC;">'.IND_money_format($budget_rramount).'</td>';
                              	if($participator_attamount>0 || $par_aamount>0)  
                                    $div_budget_print_final.=' <td style="border-bottom:thin solid #CCC;border-right:thin solid #CCC;" align="right">'.IND_money_format($budget_rramount).'</td>';
                              $div_budget_print_final.='</tr>';
                              
                               $trId++;
    
  }    
      
  }
                            
	$div_budget.='</tbody> </table>';
 
	  echo $div_budget;
	  ?>

							  </div>
							  </div>		
							  <?PHP 
							   $sql_bud='SELECT budget_expenses,budget_income,budget_tamount,budget_required,budget_required_whom,send_approval,send_approval_date,budget_rexpenses,budget_rrequired,budget_fstatus,budget_rtamount,budget_sms,budget_rrexpenses,budget_rrrequired,budget_rrtamount,rsend_approval,rsend_approval_date,budget_fapproved_date FROM  t_budget WHERE del=1 AND  task_allocation_id ="'.$ta_id.'" '; 
                               $result_bud=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_bud);
                               $row_bud=mysqli_fetch_array($result_bud); 
                                $budget_expenses=$row_bud['budget_expenses'];
                                $budget_income=$row_bud['budget_income'];
                                $budget_tamount=$row_bud['budget_tamount'];
                                $budget_required=$row_bud['budget_required'];
                                $budget_required_whom=$row_bud['budget_required_whom'];
                                $send_approval=$row_bud['send_approval'];
                                $send_approval_date=$row_bud['send_approval_date'];
                                 $budget_rexpenses=$row_bud['budget_rexpenses'];
                                $budget_rrequired=$row_bud['budget_rrequired'];
                                $budget_fstatus=$row_bud['budget_fstatus'];
                                $budget_rtamount=$row_bud['budget_rtamount'];
                                $budget_sms=$row_bud['budget_sms'];
                                
                               $budget_rrexpenses=$row_bud['budget_rrexpenses'];
                               $budget_rrrequired=$row_bud['budget_rrrequired'];
                               $budget_rrtamount=$row_bud['budget_rrtamount'];
                               $rsend_approval=$row_bud['rsend_approval'];
                               $rsend_approval_date=$row_bud['rsend_approval_date'];
                               $budget_fapproved_date=$row_bud['budget_fapproved_date'];
                                 
                                
                                if($budget_rrexpenses==0 && $budget_rexpenses>0)
                                $budget_rrexpenses=$budget_rexpenses; 
                                else if($budget_rexpenses==0 && $budget_expenses>0)
                                $budget_rrexpenses=$budget_expenses;
                                else 
                                $budget_rrexpenses=$budget_rrexpenses;
                                
                                if($budget_rrtamount==0 && $budget_rtamount>0)
                                $budget_rrtamount=$budget_rtamount; 
                                else if($budget_rtamount==0 && $budget_tamount>0)
                                $budget_rrtamount=$budget_tamount;
                                else 
                                $budget_rrtamount=$budget_rrtamount;
                                
                         $budget_income=$budget_tamount=$budget_rtamount=$budget_rrtamount=$budget_pending=$budget_rpending=$budget_rrpending=$budget_artamount=0;   
                             
                             
                             $budget_income=$income;
                             
                            $budget_tamount=$budget_income-$budget_expenses;
                            $budget_rtamount=$budget_income-$budget_rexpenses;
                            $budget_rrtamount=$budget_income-$budget_rrexpenses;
                           //  $budget_arrtamount=$budget_aincome-$budget_rrexpenses;
                             
                               if($participator_attamount>0 && $par_aamount>0){
                                  $budget_aincome=  $participator_attamount+$par_aamount;
                                  if($budget_rrexpenses>0)
                                  $budget_artamount=($participator_attamount+$par_aamount)-$budget_rrexpenses;  
                                  else if($budget_rexpenses>0)
                                  $budget_artamount=($participator_attamount+$par_aamount)-$budget_rexpenses;  
                                  else
                                  $budget_artamount=($participator_attamount+$par_aamount)-$budget_expenses;
                                }else if($participator_attamount>0 && $par_aamount==0){
                                  $budget_aincome=  $participator_attamount+$par_amount;
                                   if($budget_rrexpenses>0)
                                  $budget_artamount=($participator_attamount+$par_amount)-$budget_rrexpenses;  
                                  else if($budget_rexpenses>0)
                                 $budget_artamount=($participator_attamount+$par_amount)-$budget_rexpenses;
                                 else
                                  $budget_artamount=($participator_attamount+$par_amount)-$budget_expenses;
                                }
                                else if($participator_attamount==0 && $par_aamount>0){
                                  $budget_aincome=  $participator_ttamount+$par_aamount;
                                   if($budget_rrexpenses>0)
                                  $budget_artamount=($participator_ttamount+$par_aamount)-$budget_rrexpenses;  
                                  else  if($budget_rexpenses>0)
                                  $budget_artamount=($participator_ttamount+$par_aamount)-$budget_rexpenses;
                                  else
                                   $budget_artamount=($participator_ttamount+$par_aamount)-$budget_expenses;
                                }
                               
                               if($budget_rrexpenses>0 ){
                                 /*  $budget_arrpending=($budget_rrrequired+$budget_aincome)-$budget_rrexpenses; 
                                    $budget_rrpending=($budget_rrrequired+$budget_income)-$budget_rrexpenses;
                                    $budget_rpending=($budget_rrequired+$budget_income)-$budget_rexpenses;
                                     $budget_pending=($budget_income+$budget_required)-$budget_expenses; */
                                     $budget_arrpending=$budget_rrexpenses-$budget_rrrequired; 
                                    $budget_rrpending=$budget_rrexpenses-$budget_rrrequired;
                                    $budget_rpending=$budget_rexpenses-$budget_rrequired;
                                     $budget_pending=$budget_expenses-$budget_required; 
                              }else if($budget_rexpenses>0 )
                              {
                                 /*$budget_arrpending=($budget_rrequired+$budget_aincome)-$budget_rexpenses;
                                  $budget_rpending=($budget_rrequired+$budget_income)-$budget_rexpenses;
                                   $budget_pending=($budget_income+$budget_required)-$budget_expenses; */
                                    $budget_arrpending=$budget_rexpenses-$budget_rrequired;
                                  $budget_rpending=$budget_rexpenses-$budget_rrequired;
                                   $budget_pending=$budget_expenses-$budget_required; 
                              }else if($budget_expenses>0 )
                              {
                                  /*$budget_arrpending=($budget_required+$budget_aincome)-$budget_expenses;
                                  $budget_pending=($budget_income+$budget_required)-$budget_expenses;*/
                                  $budget_arrpending=$budget_expenses-$budget_required;
                                  $budget_pending=$budget_expenses-$budget_required; 
                              }
                               
                             
                        /*     if($participator_attamount>0 && $par_aamount>0)
                             $budget_aincome=$aincome;
                             else if($participator_attamount>0 && $par_aamount==0)
                             $budget_aincome=$participator_attamount+$par_amount;
                             else if($participator_attamount==0 && $par_aamount>0)
                             $budget_aincome=$participator_ttamount+$par_aamount;
                             
                             
                          
                             
                           $budget_pending=($budget_income+$budget_required)-$budget_expenses;
                          $budget_rpending=($budget_income+$budget_rrequired)-$budget_rexpenses;
                          $budget_rrpending=($budget_income+$budget_rrrequired)-$budget_rrexpenses;
                          $budget_arrpending=($budget_aincome+$budget_rrrequired)-$budget_rrexpenses;*/
                        ?>
							    <div class="form-group " id="div_total_amount" >
    							  <div class="col-sm-8"> 
    							 <table cellspacing="5" width="800px" class="table table-bordered">
    							      <tr>
    							      <td width="620" >Total Expenses</td>
   							          <td width="100"><input id="total_expenses" name="total_expenses" type="text" class="form-control" size="10" style="text-align:right" value="<?PHP echo $budget_expenses; ?>" readonly/></td>
   							         <?PHP  if($revis_exp>0){  ?>
   							          <td width="100"><input id="total_rexpenses" name="total_rexpenses" type="text" class="form-control" size="10" style="text-align:right" value="<?PHP echo $budget_rexpenses; ?>" readonly/>
   							          </td>
   							           <?PHP } ?> 
   							          <td width="100"><input id="total_rrexpenses" name="total_rrexpenses" type="text" class="form-control" size="10" style="text-align:right" value="<?PHP echo $budget_rrexpenses; ?>" readonly/></td>
   							        <?PHP 	if($participator_attamount>0 || $par_aamount>0){  ?>
   							          <td width="100"  align="right"><?PHP echo $budget_rrexpenses; ?></td>
   							          <?PHP } ?> 
   							          </tr>
    							     
    							      <tr>
    							        <td >Total Income (Particpants & Sponsors)</td>
    							        <td><input id="total_income" name="total_income" type="text" class="form-control" size="10" style="text-align:right" value="<?PHP echo $budget_income ?>" readonly /></td>
    							       <?PHP  if($revis_exp>0){  ?>
    							      <td><input id="total_rincome" name="total_rincome" type="text" class="form-control" size="10" style="text-align:right" value="<?PHP echo $budget_income ?>" readonly /></td>
    							        <?PHP } ?> 
    							      <td><input id="total_rrincome" name="total_rrincome" type="text" class="form-control" size="10" style="text-align:right" value="<?PHP echo $budget_income ?>" readonly /></td>
    							       <?PHP 	if($participator_attamount>0 || $par_aamount>0){  ?>
    							       <td  align="right"><?PHP echo $budget_aincome ?></td>
    							       <?PHP } ?>
    							       </tr>
    							      <tr>
    							        <td >Gain<span id="Pl"></span></td>
    							        <td><input id="total_amount" name="total_amount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo $budget_tamount ?>"  readonly /></td>
    							        <?PHP  if($revis_exp>0){  ?>
    							       <td><input id="total_ramount" name="total_ramount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo $budget_rtamount ?>"  readonly /></td>
    							       <?PHP } ?>
    							      <td><input id="total_rramount" name="total_rramount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo $budget_rrtamount ?>"  readonly /></td>
    							        <?PHP 	if($participator_attamount>0 || $par_aamount>0){  ?>
    							       <td align="right"><?PHP echo $budget_artamount ?></td>
    							       <?PHP } ?>
    							       </tr>
    							      <tr>
    							      <td >Advanced Amount</td>
    							      <td><input id="required_amount" name="required_amount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo $budget_required ?>" readonly /></td>
    							        <?PHP  if($revis_exp>0){  ?>
    							      <td><input id="rev_required_amount" name="rev_required_amount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo $budget_rrequired ?>" readonly /></td>
    							      <?PHP } ?>
    							      <td><input id="req_rev_required_amount" name="req_rev_required_amount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo $budget_rrrequired ?>"  /></td>
    							      <?PHP 	if($participator_attamount>0 || $par_aamount>0){  ?>
    							      <td  align="right"><?PHP echo $budget_rrrequired ?></td>
    							      <?PHP } ?>
    							      </tr>
    							      <tr>
    							      <td >Pending Amount</td>
    							      <td><input id="pending_amount" name="pending_amount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo $budget_pending ?>" readonly /></td>
    							      <?PHP  if($revis_exp>0){  ?>
    							      <td><input id="rev_pending_amount" name="rev_pending_amount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo $budget_rpending ?>" readonly /></td>
    							       <?PHP } ?>
    							      <td><input id="req_rev_pending_amount" name="req_rev_pending_amount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo $budget_rrpending ?>"  /></td>
    							       <?PHP 	if($participator_attamount>0 || $par_aamount>0){  ?>
    							      <td  align="right"><?PHP echo $budget_arrpending ?></td>
    							     <?PHP } ?>
    							      </tr>
    							      <tr>
    							      <td >Required Whom</td>
    							      <td><?PHP echo $budget_required_whom ?></td>
    							      <?PHP  if($revis_exp>0){  ?>
    							      <td></td>
    							       <?PHP } ?>
    							      <td></td>
    							       <?PHP 	if($participator_attamount>0 || $par_aamount>0){  ?>
    							      <td></td>
    							      <?PHP } ?>
    							      </tr>
    							  </table>
    							  <?PHP 
    							  
    							   $div_budget_print_final.=' 
    							   <tr class="odd gradeX" height="30">
                                  <td  style="border-left:thin solid #CCC;border-bottom:thin solid #CCC;"></td>
                                  <td  style="border-bottom:thin solid #CCC;"></td>
                                  <td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;">Total Expenses</td>
                                  <td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;" align="right">'.IND_money_format($budget_expenses).'</td>';
                                   if($revis_exp>0)
                                   $div_budget_print_final.='<td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;" align="right">'.IND_money_format($budget_rexpenses).'</td>';
                                   $div_budget_print_final.='<td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;" align="right">'.IND_money_format($budget_rrexpenses).'</td>';
                                  	if($participator_attamount>0 || $par_aamount>0)
                                   $div_budget_print_final.='<td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;" align="right">'.IND_money_format($budget_rrexpenses).'</td>';
                                   $div_budget_print_final.='</tr>
                                   <tr class="odd gradeX" height="30">
                                  <td  style="border-left:thin solid #CCC;border-bottom:thin solid #CCC;"></td>
                                  <td  style="border-bottom:thin solid #CCC;"></td>
                                  <td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;">Total Income (Particpants & Sponsors)</td>
                                  <td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;" align="right">'.IND_money_format($budget_income).'</td>';
                                   if($revis_exp>0)
                                   $div_budget_print_final.='<td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;" align="right">'.IND_money_format($budget_income).'</td>';
                                   $div_budget_print_final.='<td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;" align="right">'.IND_money_format($budget_income).'</td>';
                                  	if($participator_attamount>0 || $par_aamount>0)
                                   $div_budget_print_final.='<td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;" align="right">'.IND_money_format($budget_aincome).'</td>';
                                   $div_budget_print_final.=' </tr>
                                  <tr class="odd gradeX" height="30">
                                  <td  style="border-left:thin solid #CCC;border-bottom:thin solid #CCC;"></td>
                                  <td  style="border-bottom:thin solid #CCC;"></td>
                                  <td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;">Gain/Loss</td>
                                  <td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;" align="right">'.IND_money_format($budget_tamount).'</td>';
                                   if($revis_exp>0)
                                   $div_budget_print_final.='<td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;" align="right">'.IND_money_format($budget_rtamount).'</td>';
                                   $div_budget_print_final.='<td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;" align="right">'.IND_money_format($budget_rrtamount).'</td>';
                                  if($participator_attamount>0 || $par_aamount>0)
                                   $div_budget_print_final.='<td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;" align="right">'.IND_money_format($budget_artamount).'</td>';
                                   $div_budget_print_final.='</tr>
                                   <tr class="odd gradeX" height="30">
                                  <td  style="border-left:thin solid #CCC;border-bottom:thin solid #CCC;"></td>
                                  <td  style="border-bottom:thin solid #CCC;"></td>
                                  <td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;">Advanced  Amount</td>
                                  <td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;" align="right">'.IND_money_format($budget_required).'</td>';
                                    if($revis_exp>0)
                                  $div_budget_print_final.='<td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;" align="right">'.IND_money_format($budget_rrequired).'</td>';
                                  $div_budget_print_final.='<td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;" align="right">'.IND_money_format($budget_rrrequired).'</td>';
                                  if($participator_attamount>0 || $par_aamount>0)
                                   $div_budget_print_final.=' <td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;" align="right">'.IND_money_format($budget_rrrequired).'</td>';
                                 
                                   $div_budget_print_final.='</tr>
                                   <tr class="odd gradeX" height="30">
                                  <td  style="border-left:thin solid #CCC;border-bottom:thin solid #CCC;"></td>
                                  <td  style="border-bottom:thin solid #CCC;"></td>
                                  <td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;">Pending Amount</td>
                                  <td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;" align="right">'.IND_money_format($budget_pending).'</td>';
                                   if($revis_exp>0)
                                  $div_budget_print_final.=' <td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;" align="right">'.IND_money_format($budget_rpending).'</td>';
                                   $div_budget_print_final.='<td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;" align="right">'.IND_money_format($budget_rrpending).'</td>';
                                  if($participator_attamount>0 || $par_aamount>0)
                                   $div_budget_print_final.='<td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;" align="right">'.IND_money_format($budget_arrpending).'</td>';
                                 $div_budget_print_final.=' </tr>
                                   <tr class="odd gradeX" height="30">
                                  <td  style="border-left:thin solid #CCC;border-bottom:thin solid #CCC;"></td>
                                  <td  style="border-bottom:thin solid #CCC;"></td>
                                  <td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;">Required Whom</td>
                                  <td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;" colspan="3" >'.$budget_required_whom.'</td>';
                                  if($participator_attamount>0 || $par_aamount>0)
                                   $div_budget_print_final.='<td  style="border-right:thin solid #CCC;border-bottom:thin solid #CCC;" align="right"></td>';
                                  
                                  $div_budget_print_final.='</tr>';
                              
    							  /*$sum_budget_final=' <table style="border-top:thin solid #CCC;">
    							      <tr><td>Total Expenses</td><td align="right" width="65">'.number_format($budget_expenses).'</td>
    							      <td align="right" width="80">'.number_format($budget_rexpenses).'</td>
    							      <td align="right" width="80">'.number_format($budget_rrexpenses).'</td></tr>
    							      <tr><td >Total Income (Particpants & Sponsors)</td><td align="right">'.number_format($budget_income).'</td>
    							      <td align="right">'.number_format($budget_income).'</td> <td align="right">'.number_format($budget_income).'</td></tr>
    							      <tr><td  style="border-top:thin solid #CCC;border-bottom:thin solid #CCC;" >Gain<span id="Pl" style="padding-left:300px"></span></td>
    							      <td align="right" style="border-top:thin solid #CCC;border-bottom:thin solid #CCC;">'.number_format($budget_tamount).'</td>
    							      <td align="right" style="border-top:thin solid #CCC;border-bottom:thin solid #CCC;">'.number_format($budget_rtamount).'</td>
    							       <td align="right" style="border-top:thin solid #CCC;border-bottom:thin solid #CCC;">'.number_format($budget_rrtamount).'</td></tr>
    							      <tr height="30"><td colspan="2" ></td></tr>
    							      <tr><td > Advanced & Pending Amount</td><td align="right">'.number_format($budget_required).'</td>
    							      <td align="right">'.number_format($budget_rrequired).'</td>
    							       <td align="right">'.number_format($budget_rrrequired).'</td></tr>
    							  </table>';*/
    							  
    							   $div_budget_print_final.='</tbody></table>';
    							  ?>
    							  
    							      							   
    							  <?PHP
           $fc1=$fc2=$fc3='';
           if($budget_fstatus=='2')
           {
          
           $print_status_final='<span style="border: thin solid red;padding: 10px;
color: red;font-size: 25px;box-shadow: 2px 5px red;">Rejected</span>';
           }
           else if($budget_fstatus=='1')
           {
           $print_status_final='<span style="border: thin solid green;padding: 10px;
color: green;font-size: 25px;box-shadow: 2px 5px green; ">Approved</span>';
           }
           else
           {
           $print_status_final='<span style="text-decoration: underline overline dotted #d5d532;border: thin solid #d5d532;padding: 10px;
color: #d5d532;font-size: 25px;box-shadow: 2px 5px #d5d532;">Waiting</span>';
           }
         
          ?>
          
    							  </div></div>
    						
    							  
 <textarea id="budget_print_final_id" style="display:none;"><?PHP $style_txt="<link href='css/circular.css?v=2' rel='stylesheet' type='text/css' />"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
         
   
  <div class="col-sm-12" id="div_budget_print_final"  style="display:none;">
       
<div class="container"  style="background: url(files/certificate/letterhead_color_circular.jpg);  background-size:  100%; ">
<div class="pheader" style="height:auto;"> 
<p class="top_content1" style="text-align:center;">Budget</p> 
<table width="100%" cellspacing="0" cellpadding="0" border="0" align="center">
<tr> 
<td width="45%" valign="top" align="left" class="top_content1">Ref: BUD/APDCH/<?PHP echo str_pad($ta_id,5,'0',STR_PAD_LEFT) ?> </td>
<td width="45%" valign="top" align="right" class="top_content1"><?PHP echo  date('d.m.Y') ?></td>
</tr>
</table>

<p class="top_heading" style="text-align:center; text-decoration:underline;font-size: 22px!important;"><?PHP echo $task_name ?></br></br></p>
</div>
<div class="pbody" style="height:auto; min-height:500px;font-size: 16px!important;"> 
 <?PHP echo '<h3> 2: Expenses </h3>'. $div_budget_print_final.'<br>'.$sum_budget_final;

 
 ?>

 
 <p><table cellpadding="0" cellspacing="0" border="0" width="100%" style="margin-top:100px" ><tr><td height="100" valign="top"><?PHP echo $print_status_final ?></td></td><td width="250px"></td><td></td><td></td></tr><tr><td></td></td><td width="150px">Process Owner</td><td width="150px">Principal</td><td>Correspondent Signature</td></tr></table></p> </div>

</div> </div>
	    <div class="form-group">
                                          <div class="col-sm-offset-2 col-sm-10">
                                            <?PHP if($budget_fstatus==0 )
                                              { ?>
                                              <button class="btn btn-danger" name="Submit" type="submit" value="RSave">Save & Draft</button>
                                              <?PHP if($rsend_approval==0 ){ ?>
                                              <button class="btn btn-danger" name="Submit" type="submit" value="RSend">Send to Approval</button>
                                              <?PHP } else { ?>
                                               <button class="btn btn-default" name="Submit2" type="button" value="RWait">Waiting for Approval</button>
                                               <?PHP }   ?>
                                              
                                              <?PHP }else{
                                                  if($budget_fstatus==2)
                                                  {
                                         echo '<span style="background-color:red;color:white;padding:2px;margin-left:140px;">Rejected</span> On '.date('d-m-Y',strtotime($budget_fapproved_date));
                                                  }else if($budget_fstatus==1)
                                                  {
                                                       echo '<span style="background-color:green;color:white;padding:2px;margin-left:140px;">Approved</span> On '.date('d-m-Y',strtotime($budget_fapproved_date)) .' 	<a data-toggle="modal" href="#myModalBudFinalDetails"  style="color:#0000CC; " ><i class="icon-arrow-right"></i>&nbsp;&nbsp;View Details</a>';
                                                  }
                                              
                                              } 
                                              ?>
                                              <button class="btn btn-danger" name="Submit3" type="button" value="RPrint" onclick="callPrintContent('div_budget_print_final','0','budget_print_final_id')">Print</button>
											  <input type="hidden" name="edit_row_id" value="<?PHP  echo $edit_row_id ?>" />
											   <input type="hidden" name="task_id" value="<?PHP  echo $ta_id ?>" />
											  
                                          </div>
                                      </div>
                                      
                                      
                   	<div class="modal fade" id="myModalBudFinalDetails" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                                  <div class="modal-dialog">
                                      <div class="modal-content">
                                          <div class="modal-header">
                                              <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                                              <h4 class="modal-title">Budget Final Details</h4>
                                          </div>
            <div class="modal-body">
                             
							    <?PHP 
							       $ta_id=$ta_id;
$budget_str='';
$budget_array=array();
$sql_b=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, title FROM  t_budget_expenses WHERE del=1 ORDER BY t_order ASC'); 
while(($row_b=mysqli_fetch_array($sql_b))!=false)
{			
$bb_id=$row_b['id']; 
$bb_title=$row_b['title']; 
$budget_str.='<option value="'.$bb_id.'">'.$bb_title.'</option>';
$budget_array[$bb_id]=$bb_title;
}
	
	
   $sql_section='SELECT id, task_name FROM  t_task_allocation WHERE del=1 AND id="'.$ta_id.'" '; 
       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	   $row_section=mysqli_fetch_array($result_section); 
	   $task_name=$row_section['task_name'];
	?>
	   <div class="form-group ">
		 <div class="col-sm-6">  <h2>2: Expenses </h2>       </div>
	  </div>
							
    	 <?PHP 

 $div_budget_fprint='<table class="table table-bordered">
                            <thead>
                               <tr height="30"> 
							 <th rowspan="2" style="border-bottom:thin solid #CCC;width:30px;">#</th>
							 	<th rowspan="2" style="border-bottom:thin solid #CCC;width:300px;text-align:left;">Title</th>
                                <th rowspan="2" style="border-bottom:thin solid #CCC;width:300px;text-align:left;">Detail</th>
								<th colspan="3" style="border-bottom:thin solid #CCC;text-align:center;">Amount</th>
							  </tr>
                               <tr height="30">
                                 <th style="border-bottom:thin solid #CCC;text-align:right;">Request</th>
                                 <th width="80" style="border-bottom:thin solid #CCC;text-align:right;">Revised</th>
                                 <th width="80" style="border-bottom:thin solid #CCC;text-align:right;">Final</th>
                               </tr>
                            </thead>
                            <tbody>';
        
        
   $sql_tt=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM t_budget WHERE del=1  AND task_allocation_id='.$ta_id.' AND send_approval=1'); 
   $result_count_tt=mysqli_num_rows($sql_tt);
     if($result_count_tt > 0)
  {

 $trId=0;
 $trows=mysqli_num_rows($sql_tt);
while(($row_tt=mysqli_fetch_array($sql_tt))!=false)
{
$budget_id=$row_tt['id']; 
$budget_title=$row_tt['budget_title']; 
$budget_details=$row_tt['budget_details'];
$budget_amount=$row_tt['budget_amount'];
$budget_ramount=$row_tt['budget_ramount'];
$budget_rramount=$row_tt['budget_rramount'];
$budget_arr_str='';
 foreach($budget_array as $ttid => $ttlabel){
if($ttid==$budget_title){
   
  $budget_arr_str_print=$ttlabel;
}
 }        
                         $div_budget_fprint.=' <tr class="odd gradeX">
                                 <td>'.($trId+1).'</td>
                                 <td style="width:200px">'.$budget_arr_str_print.'</td>
                                <td >'.$budget_details.'</td>
                                <td align="right">'.IND_money_format($budget_amount).'</td>
                                 <td align="right">'.IND_money_format($budget_ramount).'</td>
                                  <td align="right">'.IND_money_format($budget_rramount).'</td>
                               
                              </tr>';
                              
                               $trId++;
    
  }    
      
  }
  
  $div_budget_fprint.='</tbody></table>';
	 
	  ?>

									
							  <?PHP 
							   $sql_bud='SELECT * FROM  t_budget WHERE del=1 AND  task_allocation_id ="'.$ta_id.'"  AND rsend_approval=1'; 
                               $result_bud=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_bud);
                               $row_bud=mysqli_fetch_array($result_bud); 
                                $budget_expenses=$row_bud['budget_expenses'];
                                $budget_income=$row_bud['budget_income'];
                                $budget_tamount=$row_bud['budget_tamount'];
                                $budget_required=$row_bud['budget_required'];
                                $budget_required_whom=$row_bud['budget_required_whom'];
                                $budget_rrequired=$row_bud['budget_rrequired'];
                                $budget_rexpenses=$row_bud['budget_rexpenses'];
                                $budget_rrexpenses=$row_bud['budget_rrexpenses'];
                                 $budget_fstatus=$row_bud['budget_fstatus'];
                                 $budget_rtamount=$row_bud['budget_rtamount'];
                                 $budget_rrtamount=$row_bud['budget_rrtamount'];
                                 $budget_rrrequired=$row_bud['budget_rrrequired'];
?>                              
							  
    							  <?PHP 
    					 $budget_income=$budget_tamount=$budget_rtamount=$budget_rrtamount=0;   
                            $budget_income=$income;
                            $budget_tamount=$budget_income-$budget_expenses;
                            $budget_rtamount=$budget_income-$budget_rexpenses;
                            $budget_rrtamount=$budget_income-$budget_rrexpenses;		  
    							  $sum_fbudget=' <table style="border-top:thin solid #CCC;">
    							      <tr><td>Total Expenses</td><td align="right" width="65">'.IND_money_format($budget_expenses).'</td>
    							      <td align="right" width="80">'.IND_money_format($budget_rexpenses).'</td>
    							      <td align="right" width="80">'.IND_money_format($budget_rrexpenses).'</td></tr>
    							      <tr><td >Total Income (Particpants & Sponsors)</td><td align="right">'.IND_money_format($budget_income).'</td>
    							      <td align="right">'.IND_money_format($budget_income).'</td>
    							      <td align="right">'.IND_money_format($budget_income).'</td></tr>
    							      <tr><td  style="border-top:thin solid #CCC;border-bottom:thin solid #CCC;" >Gain<span id="Pl" style="padding-left:300px"></span></td><td align="right" style="border-top:thin solid #CCC;border-bottom:thin solid #CCC;">'.IND_money_format($budget_tamount).'</td>
    							      <td align="right" style="border-top:thin solid #CCC;border-bottom:thin solid #CCC;">'.IND_money_format($budget_rtamount).'</td>
    							      <td align="right" style="border-top:thin solid #CCC;border-bottom:thin solid #CCC;">'.IND_money_format($budget_rrtamount).'</td></tr>
    							      <tr height="30"><td colspan="2" ></td></tr>
    							      <tr><td >Required Advance</td><td align="right">'.IND_money_format($budget_required).'</td>
    							      <td align="right">'.IND_money_format($budget_rrequired).'</td>
    							      <td align="right">'.IND_money_format($budget_rrrequired).'</td></tr>
    							      <tr><td >Required Whom</td><td >'.$budget_required_whom.'</td>
    							      <td align="right"></td>
    							      <td align="right"></td></tr>
    							  </table>';
    							  ?>
    							  
    							   
    							  <?PHP
         
           if($budget_fstatus=='2')
           {
           $print_fstatus='<span style="border: thin solid red;padding: 10px;
color: red;font-size: 25px;box-shadow: 2px 5px red;">Rejected</span>';
           }
           else if($budget_fstatus=='1')
           {
           $print_fstatus='<span style="border: thin solid green;padding: 10px;
color: green;font-size: 25px;box-shadow: 2px 5px green; ">Approved</span>';
           }
           else
           {
           $print_fstatus='<span style="text-decoration: underline overline dotted #d5d532;border: thin solid #d5d532;padding: 10px;
color: #d5d532;font-size: 25px;box-shadow: 2px 5px #d5d532;">Waiting</span>';
           }
         
          ?>
        


 <?PHP echo $div_budget_fprint.'<br>'.$sum_fbudget.'<br>'.$print_fstatus; ?>


    </div>
                                     
                                      </div>
                                  </div>
                              </div>                   
                                      
                                      
                                      
                                      
                                      
                                  </form>
                              </div> 
	    
	     
	</div>
	
		<!-- Closed Budget Final -->
	</div>
                                
                              </div>
                              
							   <?PHP   echo $report ?>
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
<textarea id="budget_str_ref" style="display:none;"><?PHP echo htmlentities($budget_str, ENT_QUOTES); ?></textarea>
<textarea id="format_str_ref" style="display:none;"><?PHP echo htmlentities($m_name_str, ENT_QUOTES); ?></textarea>
  <?PHP  echo $basic_js_details_array['basic'].$basic_js_details_array['advance'];?>

<script> 
//////////////////////////Row Add//////////////////////////
function call_add_rows()
{
 var tbl = document.getElementById('sample_budget');
          var lastRow = tbl.rows.length; 
          var iteration = lastRow;
          var row = tbl.insertRow(lastRow);
		  row.className='odd gradeX';
		  var i=iteration-1;	
		  var cellTwo = row.insertCell(0);
		  cellTwo.innerHTML='<input class="form-control" name="budget_id[]" id="budget_id_'+i+'" type="hidden">'+iteration+'';
		  
		   var cellTwo = row.insertCell(1);
          cellTwo.innerHTML='<select class="form-control " id="budget_title_'+i+'" name="budget_title[]" style="width:200px;"> '+document.getElementById('budget_str_ref').value+'</select>';
    
	      var cellTwo = row.insertCell(2);
		  cellTwo.innerHTML='<input name="budget_details[]" id="budget_details_'+i+'" class="form-control"  type="text" size="50" maxlength="100"  >';
		 
		  var cellTwo = row.insertCell(3);
		  cellTwo.innerHTML='<input name="budget_amount[]" id="budget_amount_'+i+'" class="form-control"  type="text" size="10"  style="text-align:right" onkeyup="call_total_expenses()" >';
		  
		   var cellTwo = row.insertCell(4);	
	      var el = document.createElement('span');
		  el.innerHTML = '<input name="button" id="button_'+iteration+'" type="button" class="btn btn-info" onClick="call_add_rows()" value="+" />';
		  cellTwo.appendChild(el);
	     
	      var btnid='button_'+(iteration-1);
		  document.getElementById(btnid).style.display='none';
}
/////////////////////Remove Row////////////////////////////
function call_remove_rows()
{ 
	var tbl = document.getElementById('sample_budget'); 
	var lastRow = tbl.rows.length;
	var lastRow_count=parseInt(lastRow-2);
	var r=confirm("Confirm to remove last row!");
	if (r==true)
	{
	if (lastRow > 2) tbl.deleteRow(lastRow - 1);	 
	}
}  
function call_total_expenses()
{
          var tbl = document.getElementById('sample_budget');
          var lastRow = tbl.rows.length;
     
          var exp=0;
    for(var i=0; i < (lastRow-1); i++)
    {
        budget_amount=document.getElementById("budget_amount_"+i).value;
        exp+=Number(budget_amount);
    }
   
   document.getElementById("total_expenses").value=exp;
   document.getElementById("total_expenses1").value=exp;
   var income=document.getElementById("total_income").value;
  
   if(income && exp)
   {
   document.getElementById("total_amount").value=Number(income)-Number(exp);
     if(document.getElementById("total_amount").value > 0)
     {
      document.getElementById("Pl").innerHTML ="Profit";
      
     }
     else
     {
        document.getElementById("Pl").innerHTML ="Non-Profit";
       
     }
   }
   
   
   
}

function call_total_rrexpenses()
{
          var tbl = document.getElementById('sample_budget_final');
          var lastRow = tbl.rows.length;
     
          var exp=0;
    for(var i=0; i < (lastRow-2); i++)
    {
        budget_amount=document.getElementById("budget_rramount_"+i).value;
        exp+=Number(budget_amount);
    }
   
   document.getElementById("total_rrexpenses").value=exp;
   var income=document.getElementById("total_income").value;
    income = income.split(',').join('');
   if(income && exp)
   {
   document.getElementById("total_rramount").value=Number(income)-Number(exp);
     if(document.getElementById("total_rramount").value > 0)
     {
      document.getElementById("Pl").innerHTML ="Profit";
      
     }
     else
     {
        document.getElementById("Pl").innerHTML ="Non-Profit";
       
     }
   }
   
   
   
}
</script>	 
  </body>
</html>