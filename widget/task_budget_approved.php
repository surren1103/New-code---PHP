<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$edit_row_id='';
$ref_t_type='worktype';
$show_budget_task=1;
if($_SERVER['REQUEST_METHOD']=='POST')
{
 if($_POST['Submit']=='Save')
{
$show_budget_task=0;
$task_id=$_POST['task_id']; 
$budget_id=$_POST['budget_id']; 
$budget_title=$_POST['budget_title']; 
$budget_details=$_POST['budget_details']; 
$budget_ramount=$_POST['budget_ramount']; 
$budget_income=$_POST['total_income']; 
$budget_rexpenses=$_POST['total_rexpenses']; 
$budget_rtamount=$_POST['total_ramount']; 
$budget_rrequired=$_POST['rev_required_amount']; 
//$budget_status = isset($_POST['a_status']) ? 1 : 0;

$budget_status=$_POST['a_status'];

if($budget_status==1 || $budget_status==2)
$budget_approved_date=date("Y-m-d");
else
$budget_approved_date="0000-00-00";


$budget_fstatus = isset($_POST['a_fstatus']) ? 1 : 0;
if($budget_fstatus==1){
$budget_fapproved_date=date("Y-m-d");
$sql_query='UPDATE t_budget SET 
	budget_fstatus= "'.$budget_fstatus.'",
	budget_fapproved_date= "'.$budget_fapproved_date.'",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where task_allocation_id = "'.$task_id.'"';	 
//echo $sql_query;
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}else if($budget_status==2 ){
for($i=0;$i<sizeof($budget_title);$i++)
{
$budget_id[$i]=addslashes($budget_id[$i]);
$budget_ramount[$i]=addslashes($budget_ramount[$i]);
$sql_query='UPDATE t_budget SET 
	budget_ramount= "'.$budget_ramount[$i].'",
	budget_rexpenses= "'.$budget_rexpenses.'",
	budget_rtamount= "'.$budget_rtamount.'",
	budget_rrequired= "'.$budget_rrequired.'",
	budget_status= 1,
	budget_approved_date=  "'.$budget_approved_date.'",
	budget_rstatus= 1,
	budget_rapproved_date= "'.$budget_approved_date.'",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$budget_id[$i].'"';	 
//echo $sql_query;
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}
}else if($budget_status==1 ){
 $sql_query='UPDATE t_budget SET 
	budget_status= "'.$budget_status.'",
	budget_approved_date= "'.$budget_approved_date.'",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where task_allocation_id = "'.$task_id.'"';	 
//echo $sql_query;
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);   
    
}else if($budget_status==0 ){
 $sql_query='UPDATE t_budget SET 
	budget_status= "'.$budget_status.'",
	budget_approved_date= "'.$budget_approved_date.'",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where task_allocation_id = "'.$task_id.'"';	 
//echo $sql_query;
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);   
    
}

if($result)
{
        ////////////////SMS Part///////////////
if($budget_status==1 || $budget_fstatus==1)
{
   $sms_title_allow=array(1 => 'Staff Manage Task');
        $sms_allow=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM sms_config_tb WHERE del=1 AND c_status=1 AND c_title="'.$sms_title_allow[1].'"'))+0;
    if($sms_allow>0)
    {
    //include_once('sms_sender.php');
    include_once('whatsapp_api.php');
       	   $sql_towner=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.mobile_1,B.title FROM  staff_profile_tb AS A INNER JOIN tv_academic_event AS B ON A.id=B.e_towner WHERE A.del=1 AND B.del=1 AND B.ref_id="'.$task_id.'"');
                $row_towner=mysqli_fetch_array($sql_towner);
                $towner=$row_towner[0];
                $task_title=$row_towner[1];
         $sql_app=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT c_mobile FROM  sms_config_task  WHERE del=1 AND c_status=1 AND c_title="Budget Approved"');
                $row_app=mysqli_fetch_array($sql_app);
                $mobile_no=$row_app[0];
            if($budget_fstatus =='1')
              $st="Revised Final Budget Approved ";
              else if($budget_status=='2')
              $st="Budget Revised & Approved";
              else if($budget_status=='1')
              $st="Budget Approved ";
              else
               $st="Budget Waiting ";
           $sms_mobile_no=$towner.','.$mobile_no;
          // $sms_mobile_no="9894453358";
            $sms_mobile_list=explode(",",$sms_mobile_no);
           $url_added_string='&msgtype=4&dcs=8&ishex=1';
            for($s=0;$s<sizeof($sms_mobile_list); $s++)
           {
               $sms_mobile_no=$sms_mobile_list[$s];
            //$sms_message="Dear Staff,  $st for $task_title  -Correspondent";
          //  echo  $sms_message;
            //$sms_message1=utftotsciihex($sms_message);
         //sendSMS($sms_mobile_list[$s],$sms_message,'');
         //sendSMS($sms_mobile_list[$s],$sms_message1,$url_added_string);
         $template_id='committee003';
                                   	//$sms_mobile_no='8220200468';
                               $sms_message=array($st,$task_title);  	
			    $obj->sendWhatsappFile($sms_mobile_no,$sms_message,$template_id,'');
         
            }
             $sql="INSERT INTO sms_message_tb (register_no, mobile_no, message_type, sample_message, created_dt,created_ip, created_by) VALUES ('$sms_staff_id', '$sms_mobile_no', 'Budget Approval', '$sms_message', '$a_user_dt', '$a_user_ip', '$a_username')";
           $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
    }
}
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
}
}
else
{
    $ref_task_id=$_REQUEST['id'];
    if($ref_task_id)
    $show_budget_task=0;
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
    .form-control[readonly] {
   background: transparent;
	border: none;
} 
 #bud_tab .nav-tabs > li.active > a, .nav-tabs > li.active > a:hover, .nav-tabs > li.active > a:focus{
 color: #fff ;
background-color: #ce2626; }

.bgt-revised.bgt-hide { display: none; }
td.bgt-revised{ background:#f4f4f4; }
	</style>
	</head>
  <body>
  <section id="container" class=""> 
      <?PHP  require('header.php'); ?>  
         <?PHP  require('sidebar.php'); ?>       
      <section id="main-content">
          <section class=" wrapper">
		     <?PHP  echo $breadcrumb_details ;	?>			 
              <div class="row">
	  	 <?PHP 			  
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.'<aside class="profile-info col-lg-9">';
			  else
			  echo '<aside class="profile-info container col-lg-12">';
			   ?>			  
                  <div class="col-lg-12">
				  <section >
				    <?PHP 
				    if($show_budget_task==1) { ?>
	<div class="row">
	<form class="cmxform form-horizontal tasi-form" id="signupForm" method="post"   >     
	<div class="row">
	  <?PHP	  
			 $sql_section='SELECT * FROM  t_client_master WHERE del=1  ORDER BY client_name ASC';
	$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	$row_count= mysqli_num_rows($result_section);
	$client_details=array();
	while(($row_section=mysqli_fetch_array($result_section))!=false)
	{			
    	$c_id=$row_section['id'];
    	$client_id=$row_section['client_id'];
    	$client_name=$row_section['client_name']; 
        $client_details[$c_id] = $client_name; 
	} 
	  $counter=0;	$areschedule_str='';
	  $sql_section='SELECT DISTINCT A.task_allocation_id, B.task_name, B.client_id , A.send_approval,A.send_approval_date, A.budget_income,A.budget_expenses,A.budget_tamount,A.budget_status,A.budget_approved_date,A.rsend_approval,A.rsend_approval_date,A.budget_fstatus,A.budget_fapproved_date FROM  t_budget AS A INNER JOIN t_task_allocation AS B ON A.task_allocation_id=B.id  WHERE A.del=1 AND B.status="Open" AND A.send_approval  ORDER BY A.send_approval_date ASC ';  
          $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
          $row_count= mysqli_num_rows($result_section);
          if($row_count>0){  
              while(($row_section=mysqli_fetch_array($result_section))!=false)
              {			 
					$atid=$row_section[0];
        			$atitle=$row_section[1];
					$client_id=$row_section[2];
					$await=$row_section[3];
        		    $await_date=$row_section[4];
        			$abudget_income=$row_section[5];
        			$abudget_expenses=$row_section[6];
        			$abudget_tamount=$row_section[7]; 
        			$abudget_status=$row_section[8]; 
        			$abudget_appdate=$row_section[9]; 
        			$arsend_approval=$row_section[10]; 
        			$arsend_appdate=$row_section[11];
        			$abudget_fstatus=$row_section[12];
        			$abudget_fappdate=$row_section[13];
        			$date_str='';	
        		if($arsend_approval==1 && $abudget_fstatus==1){
        		    $areschedule_str='<span class="ft-close-modal" style="background-color:#0f460f;color:white;">Final Approved</span>';
        		    $date_str='<span class="title">Final Approved On</span><span class="value"> '.date('d-m-Y',strtotime($abudget_fappdate)).'</span>';
        		 }else if($arsend_approval==1 && $abudget_fstatus==0) {        	   
                  $areschedule_str='<span class="ft-close-modal" style="background-color:#eeb528;color:white;">Rev: Waiting for Approval</span>';
                  $date_str='<span class="title">Waiting From</span><span class="value"> '.date('d-m-Y',strtotime($arsend_appdate)).'</span>';
        		 }else{
        		if($await==1 && $abudget_status==1){
        		  $areschedule_str='<span class="ft-close-modal" style="background-color:green;color:white;">Approved</span>';
        		  $date_str='<span class="title">Approved On</span><span class="value"> '.date('d-m-Y',strtotime($abudget_appdate)).'</span>';
        		}else if($await==1 && $abudget_status==2){
        		  $areschedule_str='<span class="ft-close-modal" style="background-color:red;color:white;">Rejected</span>';
        		    $date_str='<span class="title">Rejected On</span><span class="value"> '.date('d-m-Y',strtotime($abudget_appdate)).'</span>';
        		}else if($await==1 && $abudget_status==0) {        	   
                $areschedule_str='<span class="ft-close-modal" style="background-color:#d5d532;color:white;">Waiting for Approval</span>';
                $date_str='<span class="title">Waiting From</span><span class="value"> '.date('d-m-Y',strtotime($await_date)).'</span>';
        		 }
        		}
        			echo '<div class="col-sm-3">
        			<div class="ft-mtask">
                        '.$areschedule_str.'
                    <div class="ft-mtask-content"> 
                    <div class="row-wrapper">
                    <p class="mtask-categroy">' . $client_details[$client_id] . '</p>
                    <h2 class="mtask-title"> ' . $atitle . '</h2>
                    </div>
                    <ul class="mtask-details">
                    <li class="mtask-details-item"><span class="title">'.$date_str.'</li>
                    <li class="mtask-details-item"><span class="title"> &nbsp; </span><span class="value"> &nbsp; </span></li> 
                    </ul> 
                        <a  href="task_budget_approved.php?id='.$atid.'" class="btn btn-block btn-primary ft-submit-btn">Budget View</a>
                    </div>
                    </div> 
                          </div>';
			    $counter++;
			    if($counter%4==0) echo '</div><div class="row">';
              }       
          } 
	   ?>
	  </div> 
          </form></div>
					<?PHP } else { ?>
					  <section class="panel"> 
                      <div class="panel-body form-horizontal">
                           <div align="right"><a href="task_budget_approved.php"  class="btn btn-sm btn-default" ><i class="icon-arrow-left"></i> Back</a></div> 
           							    <?PHP 
 $ta_id=$_REQUEST["id"];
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
	<div class="form-group  ">
		 <div class="col-sm-6">  <h2><?PHP echo $task_name ?></h2>       </div>
	  </div>
	  <!----------------Participants & Sponsors--------------->
	   <div class="form-group ">
			<div class="col-sm-12">
			 <h2>1: Income</h2>    </div>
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
	                 $participator_ttamount+=$participator_tamount;
	                 $participator_attamount+=$participator_atamount;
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
							  <div class="col-sm-8"> 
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
							  <div class="col-sm-8">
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
	   <div class="form-group  ">
		 <div class="col-sm-6">  <h2>2:Expenses </h2>       </div>
	  </div>          							    
                           <!-- Budget Approval -->
           <?PHP 
             $sql_tta=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM t_budget WHERE del=1  AND task_allocation_id='.$ta_id.' '); 
          $row_tta=mysqli_fetch_array($sql_tta);
          $dis_send_approval=$row_tta['send_approval'];
          $dis_rsend_approval=$row_tta['rsend_approval'];
          $dis_revis_exp=$row_tta['budget_rexpenses'];
          $bud_st=$row_tta['budget_status'];
           $bud_rst=$row_tta['budget_rstatus'];
          if($dis_rsend_approval==1 && $dis_send_approval==1 )
        { 
            $rev_disp ='readonly'; 
            $rev_final_disp='display:block;visibility:visible';
            $rev_fcheckbox_disp='display:block';
            $rev_checkbox_disp='display:none';
            $rev_rcheckbox_disp='display:none';
        }else if($dis_rsend_approval==0 && $dis_send_approval==1){
             $rev_disp='';  
            $rev_final_disp='display:none;visibility:hidden';
             $rev_fcheckbox_disp='display:none';
            $rev_checkbox_disp='display:block';
             $rev_rcheckbox_disp='display:block';
        }
    if(($participator_attamount>0 || $par_aamount>0) && $dis_rsend_approval>0 && $bud_st==1)
       $col_disp="col-sm-10";
       else if(($participator_attamount>0 || $par_aamount>0) &&  $bud_rst==1)
       $col_disp="col-sm-10";
       else
       $col_disp="col-sm-8";
       ?>
			<div class="form ">
            <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post">
							  <div class="form-group ">
    							  <div class="<?PHP echo $col_disp; ?>"> 
         <?PHP 
         
         $sql_bud='SELECT* FROM  t_budget WHERE del=1 AND  task_allocation_id ="'.$ta_id.'" '; 
         $result_bud=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_bud);
         $row_bud=mysqli_fetch_array($result_bud); 
          $budget_expenses=$row_bud['budget_expenses'];
          $budget_rexpenses=$row_bud['budget_rexpenses'];
          $budget_rrexpenses=$row_bud['budget_rrexpenses'];
          $budget_income=$row_bud['budget_income'];
          $budget_tamount=$row_bud['budget_tamount'];
          $budget_rtamount=$row_bud['budget_rtamount'];
          $budget_rrtamount=$row_bud['budget_rrtamount'];
          $budget_required=$row_bud['budget_required'];
          $budget_required_whom=$row_bud['budget_required_whom'];
          $budget_rrequired=$row_bud['budget_rrequired'];
          $budget_rrrequired=$row_bud['budget_rrrequired'];
          $send_approval=$row_bud['send_approval'];
          $send_approval_date=$row_bud['send_approval_date'];
          $rsend_approval=$row_bud['rsend_approval'];
          $rsend_approval_date=$row_bud['rsend_approval_date'];
          $budget_status=$row_bud['budget_status'];
           $budget_rstatus=$row_bud['budget_rstatus'];
          $budget_fstatus=$row_bud['budget_fstatus'];
          $budget_sms=$row_bud['budget_sms'];
          
          $revised_style="class='bgt-revised bgt-hide'";
          if($budget_rstatus=='1')
          $revised_style="class='bgt-revised' ";




$div_budget_final='<table class="table table-bordered" id="sample_budget">
                            <thead>
                               <tr> 
							 <th rowspan="2" style="background-color:#CCC;">#</th>
							 	<th rowspan="2" style="background-color:#DDD;width:200px">Title</th>
                                <th rowspan="2" style="background-color:#CCC;">Detail</th>
								<th colspan="4" style="background-color:#CCC;text-align:center;">Amount</th>
                              </tr>
                               <tr>
                                 <th style="background-color:#CCC;">Request</th>
                                 <th style="background-color:#CCC;" '.$revised_style.' >Revised</th>';

                                 $div_budget_final.='<th style="background-color:#CCC;'.$rev_final_disp.'" >Final</th>';
                                  if($participator_attamount>0 || $par_aamount>0) 
                                 $div_budget_final.='<th style="background-color:#CCC;" >Actual</th>';
                                $div_budget_final.='</tr>
                            </thead>
                            <tbody>';
 $div_budget_print_final='<table class="table table-bordered">
                            <thead>
                               <tr height="30"> 
							 <th rowspan="2" style="border-bottom:thin solid #CCC;border-top:thin solid #CCC;border-left:thin solid #CCC;border-right:thin solid #CCC;width:30px;">#</th>
							 	<th rowspan="2" style="border-bottom:thin solid #CCC;border-top:thin solid #CCC;border-right:thin solid #CCC;width:300px;text-align:left;">Title</th>
                                <th rowspan="2" style="border-bottom:thin solid #CCC;border-top:thin solid #CCC;border-right:thin solid #CCC;width:300px;text-align:left;">Detail</th>
								<th colspan="4" style="border-bottom:thin solid #CCC;border-top:thin solid #CCC;border-right:thin solid #CCC;text-align:center;">Amount</th>
							  </tr>
                               <tr height="30">
                                 <th style="border-bottom:thin solid #CCC;border-right:thin solid #CCC;text-align:right;">Request</th>';
                                 if($bud_rst==1)
                                 $div_budget_print_final.='<th width="80" style="border-bottom:thin solid #CCC;border-right:thin solid #CCC;text-align:right;"   >Revised</th>';

                                   $div_budget_print_final.=' <th width="80" style="border-bottom:thin solid #CCC;border-right:thin solid #CCC;text-align:right;'.$rev_final_disp.'" >Final</th>';
                                  if($participator_attamount>0 || $par_aamount>0) 
                                 $div_budget_print_final.='<th width="80" style="border-bottom:thin solid #CCC;border-right:thin solid #CCC;text-align:right;" >Actual</th>';
                               $div_budget_print_final.='</tr>
                            </thead>
                            <tbody>';
   $sql_tt=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM t_budget WHERE del=1  AND task_allocation_id='.$ta_id.' '); 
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
$budget_send_approval=$row_tta['send_approval'];
$budget_rsend_approval=$row_tta['rsend_approval'];
$budget_arr_str='';
 foreach($budget_array as $ttid => $ttlabel){
if($ttid==$budget_title){
   $fbudget_arr_str='<input type="hidden" class="form-control " id="budget_title_'.$trId.'" name="budget_title[]" value="'.$ttid.'"/>'.$ttlabel.''  ;   
  $fbudget_arr_str_print=$ttlabel;
}
 }  
 if($budget_ramount==0)$budget_ramount=$budget_amount;
                         $div_budget_final.=' <tr class="odd gradeX">
                                 <td><input class="form-control" name="budget_id[]" id="budget_id_'.$trId.'" type="hidden" value="'.$budget_id.'" >'.($trId+1).'</td>
                                 <td style="width:250px">'.$fbudget_arr_str.'</td>
                                <td  style="width:250px" >'.$budget_details.'</td>
                                <td > <input class="form-control"  id="budget_amount_'.$trId.'" type="text" size="10"  required style="text-align:right" value="'.IND_money_format($budget_amount).'"  onkeyup="call_total_expenses()" readonly></td>
                                <td  '.$revised_style.'> <input class="form-control" name="budget_ramount[]" id="budget_ramount_'.$trId.'" type="text" size="10"  required style="text-align:right" value="'.$budget_ramount.'"  onkeyup="call_total_rexpenses()" '.$rev_disp.' ></td>';
                                 
                                $div_budget_final.=' <td style="'.$rev_final_disp.'"> <input class="form-control" name="budget_rramount[]" id="budget_rramount_'.$trId.'" type="text" size="10"  required style="text-align:right" value="'.$budget_rramount.'"  onkeyup="call_total_rexpenses()" readonly></td>';
                                  if($participator_attamount>0 || $par_aamount>0) 
                                 $div_budget_final.=' <td > <input class="form-control" name="budget_arramount[]" id="budget_arramount_'.$trId.'" type="text" size="10"  required style="text-align:right" value="'.(($budget_rramount>0)?IND_money_format($budget_rramount):IND_money_format($budget_ramount)).'"  onkeyup="call_total_rexpenses()" readonly></td>';
                                 $div_budget_final.='</tr>';
                                 
                         $div_budget_print_final.=' <tr class="odd gradeX" height="30">
                                 <td style="border-bottom:thin solid #CCC;border-right:thin solid #CCC;border-left:thin solid #CCC;">'.($trId+1).'</td>
                                 <td style="width:250px;border-bottom:thin solid #CCC;border-right:thin solid #CCC;">'.$fbudget_arr_str_print.'</td>
                                <td style="width:250px;border-bottom:thin solid #CCC;border-right:thin solid #CCC;">'.$budget_details.'</td>
                                <td align="right" style="border-bottom:thin solid #CCC;border-right:thin solid #CCC;">'.IND_money_format($budget_amount).'</td>';
                                if($bud_rst==1)
                                 $div_budget_print_final.='<td align="right"   style="border-bottom:thin solid #CCC;border-right:thin solid #CCC;" '.$revised_style.'>'.IND_money_format($budget_ramount).'</td>';
                               $div_budget_print_final.='<td align="right" style="border-bottom:thin solid #CCC;border-right:thin solid #CCC;'.$rev_final_disp.'" >'.IND_money_format($budget_rramount).'</td>';
                               if($participator_attamount>0 || $par_aamount>0) 
                              $div_budget_print_final.='<td align="right" style="border-bottom:thin solid #CCC;border-right:thin solid #CCC;">'.(($budget_rramount>0)?IND_money_format($budget_rramount):IND_money_format($budget_ramount)).'</td>';
                              $div_budget_print_final.='</tr>';
                               $trId++;
  }    
  }
	$div_budget_final.='</tbody> </table>';
  $div_budget_print_final.='</tbody></table>';
	  echo $div_budget_final;
	  ?>
							  </div>
							  </div>		
							  <?PHP 
							  
   		
		$budget_income=$income;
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
                                   /*$budget_arrpending=($budget_rrrequired+$budget_aincome)-$budget_rrexpenses; 
                                   $budget_rrpending=($budget_rrrequired+$budget_income)-$budget_rrexpenses;
                                   $budget_rpending=($budget_rrequired+$budget_income)-$budget_rexpenses;
                                   $budget_pending=($budget_income+$budget_required)-$budget_expenses; */
                                   $budget_arrpending=$budget_rrexpenses-$budget_rrrequired; 
                                   $budget_rrpending=$budget_rrexpenses-$budget_rrrequired;
                                   $budget_rpending=$budget_rexpenses-$budget_rrequired;
                                   $budget_pending=$budget_expenses-$budget_required; 
                                   $budget_arrequired=$budget_rrrequired;
                                   $budget_arexpenses=$budget_rrexpenses;
                              }else if($budget_rexpenses>0 )
                              {
                               /*  $budget_arrpending=($budget_rrequired+$budget_aincome)-$budget_rexpenses;
                                  $budget_rpending=($budget_rrequired+$budget_income)-$budget_rexpenses;
                                  $budget_pending=($budget_income+$budget_required)-$budget_expenses; */
                                  $budget_arrpending=$budget_rexpenses-$budget_rrequired;
                                  $budget_rpending=$budget_rexpenses-$budget_rrequired;
                                  $budget_pending=$budget_expenses-$budget_required; 
                                    $budget_arrequired=$budget_rrequired;
                                       $budget_arexpenses=$budget_rexpenses;
                                       $budget_rrexpenses=$budget_rexpenses;
                                        $budget_rrtamount=$budget_income-$budget_rrexpenses;  
                              }else if($budget_expenses>0 )
                              {
                              /*    $budget_arrpending=($budget_required+$budget_aincome)-$budget_expenses;
                                  $budget_pending=($budget_income+$budget_required)-$budget_expenses;*/
                                  $budget_arrpending=$budget_expenses-$budget_required;
                                  $budget_pending=$budget_expenses-$budget_required;
                                  $budget_arrequired=$budget_required;
                                  $budget_arexpenses=$budget_expenses;
                                  $budget_rexpenses=$budget_expenses; 
                                   $budget_rtamount=$budget_income-$budget_rexpenses;
                              }
                               $budget_tamount=$budget_income-$budget_expenses;
      
?>
							    <div class="form-group " id="div_total_amount" >
    							  <div class="<?PHP echo $col_disp; ?>"> 
    							  <table class="table table-bordered">
    							      <tr><td width="550">Total Expenses</td><td><input id="total_expenses" name="total_expenses" type="text" class="form-control" size="10" style="text-align:right" value="<?PHP echo IND_money_format($budget_expenses); ?>" readonly/></td>
    							   <td <?PHP echo $revised_style ?>><input id="total_rexpenses" name="total_rexpenses" type="text" class="form-control" size="10" style="text-align:right" value="<?PHP echo $budget_rexpenses; ?>" readonly/></td>
    							     
    							      <td style="<?PHP echo $rev_final_disp ?>"><input id="total_rrexpenses" name="total_rrexpenses" type="text" class="form-control" size="10" style="text-align:right" value="<?PHP echo $budget_rrexpenses; ?>" readonly/></td>
    							      <?PHP if($participator_attamount>0 || $par_aamount>0) { ?>
    							       <td ><input id="total_arrexpenses" name="total_arrexpenses" type="text" class="form-control" size="10" style="text-align:right" value="<?PHP echo $budget_arexpenses; ?>" readonly/></td>
    							       <?PHP } ?>
    							       </tr>
    							      <tr><td >Total Income(Participants +Sponsors)</td><td><input id="total_income" name="total_income" type="text" class="form-control" size="10" style="text-align:right" value="<?PHP echo IND_money_format($budget_income) ?>" readonly /></td>
    							     <td  <?PHP echo $revised_style ?>><input id="total_rincome" name="total_rincome" type="text" class="form-control" size="10" style="text-align:right" value="<?PHP echo $budget_income ?>" readonly /></td>
    							     
    							       <td style="<?PHP echo $rev_final_disp ?>"><input id="total_rrincome" name="total_rrincome" type="text" class="form-control" size="10" style="text-align:right" value="<?PHP echo $budget_income ?>" readonly /></td>
    							       <?PHP if($participator_attamount>0 || $par_aamount>0) { ?>
    							       <td ><input id="total_arrincome" name="total_arrincome" type="text" class="form-control" size="10" style="text-align:right" value="<?PHP echo $budget_aincome ?>" readonly /></td>
    							      <?PHP } ?>
    							      </tr>
    							      <tr><td >Gain<span id="Pl" style="padding-left:250px"></span></td><td><input id="total_amount" name="total_amount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo IND_money_format($budget_tamount) ?>"  readonly /></td>
    							      </td>
    							      <td  <?PHP echo $revised_style ?>><input id="total_ramount" name="total_ramount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo $budget_rtamount ?>"  readonly /></td>
    							
    							      <td style="<?PHP echo $rev_final_disp ?>"><input id="total_rramount" name="total_rramount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo $budget_rrtamount ?>"  readonly /></td>
    							       <?PHP if($participator_attamount>0 || $par_aamount>0) { ?>
    							      <td ><input id="total_arramount" name="total_arramount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo $budget_artamount ?>"  readonly /></td>
    							       <?PHP } ?>
    							      </tr>
    							      <tr><td >Required Advance</td><td><input id="required_amount" name="required_amount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo IND_money_format($budget_required) ?>" readonly /></td>
    							      <td <?PHP echo $revised_style ?>><input id="rev_required_amount" name="rev_required_amount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo $budget_rrequired ?>" <?PHP echo $rev_disp ?> /></td>
    							    
    							      <td style="<?PHP echo $rev_final_disp ?>"><input id="req_rev_required_amount" name="req_rev_required_amount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo $budget_rrrequired ?>" readonly /></td>
    							    <?PHP if($participator_attamount>0 || $par_aamount>0) { ?>
    							     <td ><input id="areq_rev_required_amount" name="areq_rev_required_amount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo $budget_arrequired ?>" readonly /></td>
    							    <?PHP } ?>
    							  </tr>
    							  <tr><td >Pending Advance</td><td><input id="required_pending" name="required_pending" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo IND_money_format($budget_pending) ?>" readonly /></td>
    							    <td align="right"  <?PHP echo $revised_style ?>><input id="required_rpending" name="required_rpending" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo IND_money_format($budget_rpending) ?>" readonly /></td>
    							   
    							      <td align="right" style="<?PHP echo $rev_final_disp ?>"><input id="required_rrpending" name="required_rrpending" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo IND_money_format($budget_rrpending) ?>" readonly /></td>
    							    <?PHP if($participator_attamount>0 || $par_aamount>0) { ?>
    							     <td align="right" ><input id="required_arrpending" name="required_arrpending" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo IND_money_format($budget_arrpending) ?>" readonly /></td>
    							    <?PHP } ?>
    							  </tr>
    							   <tr><td >Required Whom</td><td colspan="3"><?PHP echo $budget_required_whom ?></td>
    							    <?PHP if($participator_attamount>0 || $par_aamount>0) { ?>
    							     <td >&nbsp;</td>
    							    <?PHP } ?>
    							  </tr>
    							  </table>
    							  <?PHP 
    							  $sum_budget_final='<table style="border-top:thin solid #CCC;">
                                      <tr height="30"><td>Total Expenses</td><td align="right" width="365">'.IND_money_format($budget_expenses).'</td>';
                                       if($bud_rst==1)
                                      $sum_budget_final.='<td align="right" width="80" '.revised_style.'>'.IND_money_format($budget_rexpenses).'</td>';
    							      $sum_budget_final.='<td align="right" width="80" style="'.$rev_final_disp.'">'.IND_money_format($budget_rrexpenses).'</td>';
    							      if($participator_attamount>0 || $par_aamount>0)
    							       $sum_budget_final.='<td align="right" width="80" >'.IND_money_format($budget_arexpenses).'</td>';
    							     $sum_budget_final.='</tr>
                                      <tr><td >Total Income(Participants + Sponsors)</td><td align="right">'.IND_money_format($budget_income).'</td>';
                                      if($bud_rst==1)
                                      $sum_budget_final.='<td align="right" '.revised_style.'>'.IND_money_format($budget_income).'</td>';
    							      $sum_budget_final.='<td align="right" style="'.$rev_final_disp.'">'.IND_money_format($budget_income).'</td>';
    							      if($participator_attamount>0 || $par_aamount>0)
    							       $sum_budget_final.='<td align="right" >'.IND_money_format($budget_aincome).'</td>';
    							      $sum_budget_final.='</tr>
    							      <tr><td  style="border-top:thin solid #CCC;border-bottom:thin solid #CCC;" >Gain<span id="Pl" style="padding-left:300px"></span></td>
                                      <td align="right" style="border-top:thin solid #CCC;border-bottom:thin solid #CCC;">'.IND_money_format($budget_tamount).'</td>';
                                      if($bud_rst==1)
                                      $sum_budget_final.='<td align="right"  '.revised_style.' style="border-top:thin solid #CCC;border-bottom:thin solid #CCC;">'.IND_money_format($budget_rtamount).'</td>';
    							      $sum_budget_final.='<td align="right" style="border-top:thin solid #CCC;border-bottom:thin solid #CCC;'.$rev_final_disp.'">'.IND_money_format($budget_rrtamount).'</td>';
    							      if($participator_attamount>0 || $par_aamount>0)
    							       $sum_budget_final.='<td align="right" style="border-top:thin solid #CCC;border-bottom:thin solid #CCC;">'.IND_money_format($budget_artamount).'</td>';
    							     $sum_budget_final.=' </tr>
    							      <tr height="30"><td colspan="2" ></td></tr>
                                      <tr><td >Required Advance</td><td align="right">'.IND_money_format($budget_required).'</td>';
                                      if($bud_rst==1)
                                      $sum_budget_final.='<td  '.revised_style.' align="right">'.IND_money_format($budget_rrequired).'</td>';
    							      $sum_budget_final.='<td align="right" style="'.$rev_final_disp.'">'.IND_money_format($budget_rrrequired).'</td>';
    							      if($participator_attamount>0 || $par_aamount>0)
    							       $sum_budget_final.='  <td align="right" >'.IND_money_format($budget_arrequired).'</td>';
    							      $sum_budget_final.='</tr>
    							       <tr height="30"><td colspan="2" ></td></tr>
                                      <tr><td >Pending Advance</td><td align="right">'.IND_money_format($budget_pending).'</td>';
                                      if($bud_rst==1)
                                      $sum_budget_final.='<td  '.revised_style.' align="right">'.IND_money_format($budget_rpending).'</td>';
    							      $sum_budget_final.='<td align="right" style="'.$rev_final_disp.'">'.IND_money_format($budget_rrpending).'</td>';
    							      if($participator_attamount>0 || $par_aamount>0)
    							      $sum_budget_final.='<td align="right">'.IND_money_format($budget_arrpending).'</td>';
    							      $sum_budget_final.='</tr>
    							       <tr height="30"><td colspan="2" ></td></tr>
    							      <tr><td >Required Whom</td><td align="right">'.$budget_required_whom.'</td>
    							      <td align="right">&nbsp;</td>
    							      <td  '.revised_style.' align="right" style="'.$rev_final_disp.'">&nbsp;</td>';
    							      if($participator_attamount>0 || $par_aamount>0)
    							     $sum_budget_final.=' <td align="right">&nbsp;</td>';
    							     $sum_budget_final.=' </tr>
    							  </table>';
    							  ?>
    							  </div></div>
    							    <div class="form-group ">
    							  <?PHP
           $fc1=$fc2=$fc3=$fc4=$fc0=''; 
       if($budget_fstatus=='1' && $budget_status=='1' && $budget_rstatus=='1')
           {
           $fc2=' checked ';
           $print_status_f='<span style="border: thin solid green;padding: 20px;
color: green;font-size: 25px;box-shadow: 2px 5px green; ">Final Approved</span>';
           }  else if($budget_fstatus=='0' && $rsend_approval=='0' && $budget_rstatus=='1')
           {
           $fc4=' checked ';
           $print_status_f='<span style="border: thin solid green;padding: 20px;
color: green;font-size: 25px;box-shadow: 2px 5px green; ">Revised & Approved</span>';
           }
            else if($budget_fstatus=='0' && $rsend_approval=='0' && $budget_status=='1')
           {
           $fc3=' checked ';
           $print_status_f='<span style="border: thin solid green;padding: 20px;
color: green;font-size: 25px;box-shadow: 2px 5px green; ">Approved</span>';
           }
           else if($budget_fstatus=='0' && ($rsend_approval=='1' || $send_approval=='1'))
           {
           $fc1=' checked ';
           $print_status_f='<span style="border: thin solid green;padding: 20px;
color: #d5d532;font-size: 25px;box-shadow: 2px 5px green; ">Waiting</span>';
           }
           else
           $fc0 = 'checked';
           
          ?>
          <label  class="control-label col-sm-3">
          Status
          </label>
          <div class="col-sm-6">
                <label  style="<?PHP echo $rev_checkbox_disp ?>"><input name="a_status" type="radio" id="a_status0" <?PHP echo $fc1 ?>  value="0" onclick="callRevised()" /> Pending </label>
                <label  style="<?PHP echo $rev_checkbox_disp ?>"><input name="a_status" type="radio" id="a_status1" <?PHP echo $fc3 ?>  value="1" onclick="callRevised()" /> Approved</label>
                <label  style="<?PHP echo $rev_checkbox_disp ?>"><input name="a_status" type="radio" id="a_rstatus2" <?PHP echo $fc4 ?>  value="2" onclick="callRevised()" /> Revised & Approved</label>
               
               <label  style="<?PHP echo $rev_fcheckbox_disp ?>"><input name="a_fstatus" type="checkbox" id="a_fstatus" <?PHP echo $fc2 ?>  value="1"/> Final Approved</label>
              </div>
              </div>
 <textarea id="idcard_style_final" style="display:none;"><?PHP $style_txt="<link href='css/circular.css?v=2' rel='stylesheet' type='text/css' />"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
  <div class="col-sm-12" id="div_budget_print_final"  style="display:none;">
<div class="container"  style="background: url(files/certificate/letterhead_color_circular.jpg);  background-size:  100%; ">
<div class="pheader" style="height:auto;"> 
<p class="top_content1" style="text-align:center;">Budget Final</p> 
<table width="100%" cellspacing="0" cellpadding="0" border="0" align="center">
<tr> 
<td width="45%" valign="top" align="left" class="top_content1">Ref: BUD/APDCH/<?PHP echo str_pad($ta_id,5,'0',STR_PAD_LEFT) ?> </td>
<td width="45%" valign="top" align="right" class="top_content1"><?PHP echo  date('d.m.Y') ?></td>
</tr>
</table>
<p class="top_heading" style="text-align:center; text-decoration:underline;font-size: 22px!important;"><?PHP echo $task_name ?></br></br></p>
</div>
<div class="pbody" style="height:auto; min-height:500px;font-size: 16px!important;"> 
 <?PHP echo  '<h3>  Expenses </h3>'. $div_budget_print_final.'<br>'.$sum_budget_final;
 ?>
 <p><table cellpadding="0" cellspacing="0" border="0" width="100%" style="margin-top:100px" ><tr><td height="100" valign="top"><?PHP echo $print_status_f ?></td></td><td width="250px"></td><td></td><td></td></tr><tr><td></td></td><td width="150px">Process Owner</td><td width="150px">Principal</td><td>Correspondent Signature</td></tr></table></p> </div>
</div> </div>
								    <div class="form-group" >
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <?PHP if($participator_attamount==0 && $par_aamount==0) { ?>
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Save">Save & Send</button> 
                                            <?PHP } ?>
                                              <button class="btn btn-danger" name="Submit3" type="button" value="Print" onclick="callPrintContent('div_budget_print_final','0','idcard_style_final')">Print</button>
											  <input type="hidden" name="edit_row_id" value="<?PHP  echo $edit_row_id ?>" />
											   <input type="hidden" name="task_id" value="<?PHP  echo $ta_id ?>" />
                                          </div>
                                      </div>
                                  </form>
                              </div>
			<!-- Closed Budget Final -->
							   <?PHP   echo $report ?>
						</div>	 
                  </section>
                  	  <?PHP } ?>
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

function callRevised(){
    console.log($("#a_rstatus2").is(":checked"));
if($("#a_rstatus2").is(":checked")) $(".bgt-revised").css("display","block"); else $(".bgt-revised").css("display","none");
}
function call_total_rexpenses()
{
          var tbl = document.getElementById('sample_budget');
          var lastRow = tbl.rows.length;
          var exp=0;
    for(var i=0; i < (lastRow-2); i++)
    {
        budget_amount=document.getElementById("budget_ramount_"+i).value;
        exp+=Number(budget_amount);
    }
   document.getElementById("total_rexpenses").value=exp;
   var income=document.getElementById("total_income").value;
 income = income.split(',').join('');
   if(income && exp)
   {
   document.getElementById("total_ramount").value=Number(income)-Number(exp);
     if(document.getElementById("total_ramount").value > 0)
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