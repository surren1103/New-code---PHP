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
      $active1='class="active"'   ; 
      $active11='active'   ;
      $active2=''   ; 
      $active21=''   ;
      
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
//$budget_status=$_POST['a_status']; 
//$budget_sms=$_POST['budget_sms']; 

$budget_sms = isset($_POST['budget_sms']) ? 1 : 0;
$budget_status = isset($_POST['a_status']) ? 1 : 0;

if($budget_status==1)
$budget_approved_date=date("Y-m-d");

for($i=0;$i<sizeof($budget_title);$i++)
{

$budget_id[$i]=addslashes($budget_id[$i]);
$budget_ramount[$i]=addslashes($budget_ramount[$i]);


$sql_query='UPDATE t_budget SET 
	budget_ramount= "'.$budget_ramount[$i].'",
	budget_rexpenses= "'.$budget_rexpenses.'",
	budget_rtamount= "'.$budget_rtamount.'",
	budget_rrequired= "'.$budget_rrequired.'",
	budget_status= "'.$budget_status.'",
	budget_approved_date= "'.$budget_approved_date.'",
	budget_sms= "'.$budget_sms.'",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$budget_id[$i].'"';	 

$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);

}

if($result)
{
        ////////////////SMS Part///////////////
if($budget_status==1)
{
   $sms_title_allow=array(1 => 'Staff Manage Task');
        $sms_allow=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM sms_config_tb WHERE del=1 AND c_status=1 AND c_title="'.$sms_title_allow[1].'"'))+0;
       
    if($sms_allow>0)
    {
    include_once('sms_sender.php');
 
       	   $sql_towner=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.mobile_1,B.title FROM  staff_profile_tb AS A INNER JOIN tv_academic_event AS B ON A.id=B.e_towner WHERE A.del=1 AND B.del=1 AND B.ref_id="'.$task_id.'"');
                $row_towner=mysqli_fetch_array($sql_towner);
                $towner=$row_towner[0];
                $task_title=$row_towner[1];
    
         $sql_app=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT c_mobile FROM  sms_config_task  WHERE del=1 AND c_status=1 AND c_title="Budget Approved"');
                $row_app=mysqli_fetch_array($sql_app);
                $mobile_no=$row_app[0];
      
      
         if($budget_status=='1')
              $st="Approved";
             
           $sms_mobile_no=$towner.','.$mobile_no;
          // $sms_mobile_no="9894453358";
            $sms_mobile_list=explode(",",$sms_mobile_no);
           $url_added_string='&msgtype=4&dcs=8&ishex=1';
            for($s=0;$s<sizeof($sms_mobile_list); $s++)
           {
          
            $sms_message="Dear Staff, Budget $st for $task_title  -Correspondent";
            $sms_message1=utftotsciihex($sms_message);
            //echo  $sms_message;
         //sendSMS($sms_mobile_list[$s],$sms_message,'');
          sendSMS($sms_mobile_list[$s],$sms_message1,$url_added_string);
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

}else  if($_POST['Submit']=='FinalSave')
{

      $active1=' '   ; 
      $active11=''   ;
      $active2=' class="active"'   ; 
      $active21='active'   ;

$task_id=$_POST['task_id']; 
$budget_fstatus = isset($_POST['a_fstatus']) ? 1 : 0;

if($budget_fstatus==1)
$budget_fapproved_date=date("Y-m-d");


$sql_query='UPDATE t_budget SET 
	budget_fstatus= "'.$budget_fstatus.'",
	budget_fapproved_date= "'.$budget_fapproved_date.'",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where task_allocation_id = "'.$task_id.'"';	 

$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);


if($result)
{
        ////////////////SMS Part///////////////
if($budget_fstatus==1)
{
   $sms_title_allow=array(1 => 'Staff Manage Task');
        $sms_allow=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM sms_config_tb WHERE del=1 AND c_status=1 AND c_title="'.$sms_title_allow[1].'"'))+0;
       
    if($sms_allow>0)
    {
    include_once('sms_sender.php');
 
       	   $sql_towner=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.mobile_1,B.title FROM  staff_profile_tb AS A INNER JOIN tv_academic_event AS B ON A.id=B.e_towner WHERE A.del=1 AND B.del=1 AND B.ref_id="'.$task_id.'"');
                $row_towner=mysqli_fetch_array($sql_towner);
                $towner=$row_towner[0];
                $task_title=$row_towner[1];
    
         $sql_app=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT c_mobile FROM  sms_config_task  WHERE del=1 AND c_status=1 AND c_title="Budget Approved"');
                $row_app=mysqli_fetch_array($sql_app);
                $mobile_no=$row_app[0];
      
      
         if($budget_fstatus=='1')
              $st="Approved";
             
            $sms_mobile_no=$towner.','.$mobile_no;
        //    $sms_mobile_no="9894453358";
            $sms_mobile_list=explode(",",$sms_mobile_no);
           $url_added_string='&msgtype=4&dcs=8&ishex=1';
            for($s=0;$s<sizeof($sms_mobile_list); $s++)
           {
          
            $sms_message="Dear Staff, Revised Final Budget $st for $task_title  -Correspondent";
            $sms_message1=utftotsciihex($sms_message);
            //echo  $sms_message;
         //sendSMS($sms_mobile_list[$s],$sms_message,'');
          sendSMS($sms_mobile_list[$s],$sms_message1,$url_added_string);
            }
             $sql="INSERT INTO sms_message_tb (register_no, mobile_no, message_type, sample_message, created_dt,created_ip, created_by) VALUES ('$sms_staff_id', '$sms_mobile_no', 'Budget Final Approval', '$sms_message', '$a_user_dt', '$a_user_ip', '$a_username')";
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
     $active1='class="active"'   ; 
      $active11='active'   ;
      $active2=''   ; 
      $active21=''   ; 
    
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
 
													
	  $counter=0;	$areschedule_str='';
	  $sql_section='SELECT DISTINCT A.task_allocation_id, B.task_name, A.send_approval,A.send_approval_date, A.budget_income,A.budget_expenses,A.budget_tamount,A.budget_status,A.budget_approved_date,A.rsend_approval,A.rsend_approval_date,A.budget_fstatus,A.budget_fapproved_date FROM  t_budget AS A INNER JOIN t_task_allocation AS B ON A.task_allocation_id=B.id  WHERE A.del=1 AND B.status="Open"  ORDER BY A.send_approval_date ASC ';  
	 
          $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
          $row_count= mysqli_num_rows($result_section);
          if($row_count>0){  
              while(($row_section=mysqli_fetch_array($result_section))!=false)
              {			 
                    
					$atid=$row_section[0];
        			$atitle=$row_section[1];
					$await=$row_section[2];
        		    $await_date=$row_section[3];
        			$abudget_income=$row_section[4];
        			$abudget_expenses=$row_section[5];
        			$abudget_tamount=$row_section[6]; 
        			$abudget_status=$row_section[7]; 
        			$abudget_appdate=$row_section[8]; 
        			$arsend_approval=$row_section[9]; 
        			$arsend_appdate=$row_section[10];
        			$abudget_fstatus=$row_section[11];
        			$abudget_fappdate=$row_section[12];
        			
        			$date_str='';	
        		if($arsend_approval==1 && $abudget_fstatus==1){
        		    $areschedule_str='<span style="background-color:#0f460f;color:white;padding:2px;margin-left:140px;">Final Approved</span>';
        		    $date_str='Final Approved On: '.date('d-m-Y',strtotime($abudget_fappdate));
        		    
        		 }else if($arsend_approval==1 && $abudget_fstatus==0) {        	   
                  $areschedule_str='<span style="background-color:#eeb528;color:white;padding:2px;margin-left:140px;">Rev: Waiting for Approval</span>';
                  $date_str='Waiting From: '.date('d-m-Y',strtotime($arsend_appdate));
        		 }else{
        		
        		if($await==1 && $abudget_status==1){
        		  $areschedule_str='<span style="background-color:green;color:white;padding:2px;margin-left:140px;">Approved</span>';
        		  $date_str='Approved On: '.date('d-m-Y',strtotime($abudget_appdate));
        		    
        		}else if($await==1 && $abudget_status==2){
        		  $areschedule_str='<span style="background-color:red;color:white;padding:2px;margin-left:140px;">Rejected</span>';
        		    $date_str='Rejected On: '.date('d-m-Y',strtotime($abudget_appdate));
        		}else if($await==1 && $abudget_status==0) {        	   
                $areschedule_str='<span style="background-color:#d5d532;color:white;padding:2px;margin-left:140px;">Waiting for Approval</span>';
                $date_str='Waiting From: '.date('d-m-Y',strtotime($await_date));
        		 }
        		}
             
        
        			 
        			echo '<div class="col-sm-3">
                              <section class="panel" >'.$areschedule_str.'
                                  <div class="panel-body" >
                                   <div class="row"> <div class="col-xs-12">
                                    
                                      <div > 
                                      <strong style="font-size:14px;"> '.$atitle.'</strong>
                                      <p>'.$date_str.'</p>                                      
                                      <a  href="task_budget_approved.php?id='.$atid.'" class="btn btn-primary">Budget View</a>
                                      </div>
                                   </div> </div>
                                  </div>           
                              </section>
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
	   <div class="form-group  ">
		 <div class="col-sm-6">  <h2>Expenses </h2>       </div>
	  </div>          							    
<div class="form-group " >
  <div class="col-sm-6" id="bud_tab">
   <ul class="nav nav-tabs" role="tablist">
    <li role="presentation" <?PHP echo $active1 ?>><a  href="#myModalBR" role="tab" data-toggle="tab">Budget Approval</a></li>
	<li role="presentation" <?PHP echo $active2 ?>><a  href="#myModalBF" role="tab" data-toggle="tab" >Budget Final Approval</a></li>
	</ul>
</div> 	   </div>  
<div class="tab-content">

                           <!-- Budget Approval -->
            <div role="tabpanel" class="tab-pane <?PHP echo $active11 ?>"   id="myModalBR" >
			<div class="form ">
  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post">
	  <div class="form-group ">
    							  <div class="col-sm-6"> 
    	 <?PHP 
    	 
    	     	 
    	 
	    
$div_budget='<table class="table table-hover" id="sample_budget">
                            <thead>
                               <tr> 
							 <th style="background-color:#CCC;">#</th>
							 	<th style="background-color:#DDD;" style="width:200px">Title</th>
                                <th style="background-color:#CCC;">Detail</th>
								<th style="background-color:#CCC;">Amount</th>
								<th style="background-color:#CCC;">Revised Amount</th>
                               	<th style="background-color:#DDD;">&nbsp;</th> 
                              </tr>
                            </thead>
                            <tbody>';
 $div_budget_print='<table class="table table-hover">
                            <thead>
                               <tr> 
							 <th style="border-bottom:thin solid #CCC;width:30px;">#</th>
							 	<th style="border-bottom:thin solid #CCC;width:300px;text-align:left;">Title</th>
                                <th style="border-bottom:thin solid #CCC;width:300px;text-align:left;">Detail</th>
								<th style="border-bottom:thin solid #CCC;text-align:right;">Amount</th>
								<th style="border-bottom:thin solid #CCC;text-align:right;" width="80">Revised Amount</th>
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

$budget_arr_str='';
 foreach($budget_array as $ttid => $ttlabel){
if($ttid==$budget_title){
  $budget_arr_str='<input type="hidden" class="form-control " id="budget_title_'.$trId.'" name="budget_title[]" value="'.$ttid.'"/>'.$ttlabel.''  ;   
  $budget_arr_str_print=$ttlabel;
}
 }  
 
 if($budget_ramount==0)$budget_ramount=$budget_amount;
 
                         $div_budget.=' <tr class="odd gradeX">
                                 <td><input class="form-control" name="budget_id[]" id="budget_id_'.$trId.'" type="hidden" value="'.$budget_id.'" >'.($trId+1).'</td>
                                 <td style="width:200px">'.$budget_arr_str.'</td>
                                <td >'.$budget_details.'</td>
                                <td > <input class="form-control" name="budget_amount[]" id="budget_amount_'.$trId.'" type="text" size="10"  required style="text-align:right" value="'.$budget_amount.'"  onblur="call_total_expenses()" readonly></td>
                                 <td > <input class="form-control" name="budget_ramount[]" id="budget_ramount_'.$trId.'" type="text" size="10"  required style="text-align:right" value="'.$budget_ramount.'"  onblur="call_total_rexpenses()"></td>
                              </tr>';
                               
                         $div_budget_print.=' <tr class="odd gradeX">
                                 <td>'.($trId+1).'</td>
                                 <td style="width:200px">'.$budget_arr_str_print.'</td>
                                <td >'.$budget_details.'</td>
                                <td align="right">'.$budget_amount.'</td>
                                 <td align="right">'.$budget_ramount.'</td>
                               
                              </tr>';
                              
                               $trId++;
    
  }    
      
  }
                            
	$div_budget.='</tbody> </table>';
  $div_budget_print.='</tbody></table>';
	  echo $div_budget;
	  ?>

							  </div>
							  </div>		
							  <?PHP 
							   $sql_bud='SELECT * FROM  t_budget WHERE del=1 AND  task_allocation_id ="'.$ta_id.'"  AND send_approval=1'; 
                               $result_bud=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_bud);
                               $row_bud=mysqli_fetch_array($result_bud); 
                                $budget_expenses=$row_bud['budget_expenses'];
                                $budget_income=$row_bud['budget_income'];
                                $budget_tamount=$row_bud['budget_tamount'];
                                $budget_required=$row_bud['budget_required'];
                                $send_approval=$row_bud['send_approval'];
                                $send_approval_date=$row_bud['send_approval_date'];
                                $budget_rrequired=$row_bud['budget_rrequired'];
                                $budget_rexpenses=$row_bud['budget_rexpenses'];
                                $budget_status=$row_bud['budget_status'];
                                $budget_sms=$row_bud['budget_sms'];
                                $budget_rtamount=$row_bud['budget_rtamount'];
                                 $budget_fstatus=$row_bud['budget_fstatus'];
                                
                                if($budget_rexpenses==0)$budget_rexpenses=$budget_expenses; 
                                if($budget_rtamount==0)$budget_rtamount=$budget_tamount; 
?>
							    <div class="form-group " id="div_total_amount" >
    							  <div class="col-sm-6"> 
    							  <table>
    							      <tr><td width="380">Total Expenses</td><td><input id="total_expenses" name="total_expenses" type="text" class="form-control" size="10" style="text-align:right" value="<?PHP echo $budget_expenses; ?>" readonly/></td><td><input id="total_rexpenses" name="total_rexpenses" type="text" class="form-control" size="10" style="text-align:right" value="<?PHP echo $budget_rexpenses; ?>" readonly/></td></tr>
    							      <tr><td >Total Income</td><td><input id="total_income" name="total_income" type="text" class="form-control" size="10" style="text-align:right" value="<?PHP echo $budget_income ?>" readonly /></td>
    							      <td><input id="total_rincome" name="total_rincome" type="text" class="form-control" size="10" style="text-align:right" value="<?PHP echo $budget_income ?>" readonly /></td></tr>
    							      <tr><td >Gain<span id="Pl" style="padding-left:250px"></span></td><td><input id="total_amount" name="total_amount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo $budget_tamount ?>"  readonly /></td>
    							      </td><td><input id="total_ramount" name="total_ramount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo $budget_rtamount ?>"  readonly /></td>
    							      </tr>
    							      <tr><td >Required Advance</td><td><input id="required_amount" name="required_amount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo $budget_required ?>" readonly /></td>
    							      <td><input id="rev_required_amount" name="rev_required_amount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo $budget_rrequired ?>"  /></td></tr>
    							  
    							  
    							  </table>
    							  <?PHP 
    							  $sum_budget=' <table style="border-top:thin solid #CCC;">
    							      <tr><td>Total Expenses</td><td align="right" width="365">'.$budget_expenses.'</td>
    							      <td align="right" width="80">'.$budget_rexpenses.'</td></tr>
    							      <tr><td >Total Income</td><td align="right">'.$budget_income.'</td>
    							      <td align="right">'.$budget_income.'</td></tr>
    							      <tr><td  style="border-top:thin solid #CCC;border-bottom:thin solid #CCC;" >Gain<span id="Pl" style="padding-left:300px"></span></td><td align="right" style="border-top:thin solid #CCC;border-bottom:thin solid #CCC;">'.$budget_tamount.'</td>
    							      <td align="right" style="border-top:thin solid #CCC;border-bottom:thin solid #CCC;">'.$budget_rtamount.'</td></tr>
    							      <tr height="30"><td colspan="2" ></td></tr>
    							      <tr><td >Required Advance</td><td align="right">'.$budget_required.'</td>
    							      <td align="right">'.$budget_rrequired.'</td></tr>
    							  </table>';
    							  ?>
    							  </div></div>
    							    <div class="form-group ">
    							  <?PHP
        
           $c1=$c2=$c3=$s1='';
           if($budget_status=='2')
           {
           $c3=' checked ';
           $print_status='<span style="border: thin solid red;padding: 20px;
color: red;font-size: 25px;box-shadow: 2px 5px red;">Rejected</span>';
           }
           else if($budget_status=='1')
           {
           $c2=' checked ';
           $print_status='<span style="border: thin solid green;padding: 20px;
color: green;font-size: 25px;box-shadow: 2px 5px green; ">Approved</span>';
           }
           else
           {
           $c1=' checked ';
           $print_status='<span style="text-decoration: underline overline dotted #d5d532;border: thin solid #d5d532;padding: 20px;
color: #d5d532;font-size: 25px;box-shadow: 2px 5px #d5d532;">Waiting</span>';
           }
         
         if($budget_sms=='1') $s1=' checked '; else   $s1=''; 
         
          ?>
          <label  class="control-label col-sm-3">
          Status
          </label>
          <div class="col-sm-6">
              <label><input name="a_status" type="checkbox" id="a_status" <?PHP echo $c2 ?>  value="1" /> Approved</label>
              
              </div>
            <div class="col-sm-6" style="display:none">
              <label><input name="aa_status" type="radio" id="aa_status1" <?PHP echo $c1 ?>  value="0" /> OnHold</label>
              <label><input name="aa_status" type="radio" id="aa_status2" <?PHP echo $c2 ?>  value="1" /> Approved</label>
              <label><input name="aa_status" type="radio" id="aa_status3" <?PHP echo $c3 ?>  value="2" /> Rejected</label>
              </div>
              </div>
         <div class="form-group " style="display:none">
               <label  class="control-label col-sm-3">
          Send SMS
          </label>
              <div class="col-sm-6">
              <label><input name="budget_sms" type="checkbox" id="budget_sms" <?PHP echo $s1 ?>  value="1" /> SMS</label>
              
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
 <?PHP echo '<h3> Expenses </h3>'. $div_budget_print.'<br>'.$sum_budget;

 
 ?>

 
 <p><table cellpadding="0" cellspacing="0" border="0" width="100%" style="margin-top:100px" ><tr><td height="100" valign="top"><?PHP echo $print_status ?></td></td><td width="250px"></td><td></td><td></td></tr><tr><td></td></td><td width="150px">Process Owner</td><td width="150px">Principal</td><td>Correspondent Signature</td></tr></table></p> </div>

</div> </div>

								    <div class="form-group" >
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <?PHP if ( $budget_fstatus == 0)
                                              { ?>
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Save">Save & Send</button> <button class="btn btn-danger" name="Submit3" type="button" value="Print" onclick="callPrintContent('div_budget_print','0','idcard_style_id')">Print</button>
                                             <?PHP } ?>
											  <input type="hidden" name="edit_row_id" value="<?PHP  echo $edit_row_id ?>" />
											   <input type="hidden" name="task_id" value="<?PHP  echo $ta_id ?>" />
											  
                                          </div>
                                      </div>
                                  </form>
                              </div>
                              </div>
					<!-- Budget Final Approval -->
			<div role="tabpanel" class="tab-pane <?PHP echo $active21 ?>"   id="myModalBF" >
			<div class="form ">
            <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post">
							  <div class="form-group ">
    							  <div class="col-sm-6"> 
    	 <?PHP 
    	 
 	 
	    
$div_budget_final='<table class="table table-hover" id="sample_budget_final">
                            <thead>
                               <tr> 
							 <th style="background-color:#CCC;">#</th>
							 	<th style="background-color:#DDD;" style="width:200px">Title</th>
                                <th style="background-color:#CCC;">Detail</th>
								<th style="background-color:#CCC;">Amount</th>
								<th style="background-color:#CCC;">Revised Amount</th>
							   <th style="background-color:#CCC;">Revised Final Amount</th>
                               	<th style="background-color:#DDD;">&nbsp;</th> 
                              </tr>
                            </thead>
                            <tbody>';
 $div_budget_print_final='<table class="table table-hover">
                            <thead>
                               <tr> 
							 <th style="border-bottom:thin solid #CCC;width:30px;">#</th>
							 	<th style="border-bottom:thin solid #CCC;width:300px;text-align:left;">Title</th>
                                <th style="border-bottom:thin solid #CCC;width:300px;text-align:left;">Detail</th>
								<th style="border-bottom:thin solid #CCC;text-align:right;">Amount</th>
								<th style="border-bottom:thin solid #CCC;text-align:right;" width="80">Revised Amount</th>
								<th style="border-bottom:thin solid #CCC;text-align:right;" width="80">Revised Final Amount</th>
                              </tr>
                            </thead>
                            <tbody>';
        
        
   $sql_tt=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM t_budget WHERE del=1  AND task_allocation_id='.$ta_id.' AND rsend_approval=1'); 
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
  $fbudget_arr_str=$ttlabel  ;   
  $fbudget_arr_str_print=$ttlabel;
}
 }  
 
 if($budget_ramount==0)$budget_ramount=$budget_amount;
 
                         $div_budget_final.=' <tr class="odd gradeX">
                                 <td><input class="form-control" name="budget_id[]" id="budget_id_'.$trId.'" type="hidden" value="'.$budget_id.'" >'.($trId+1).'</td>
                                 <td style="width:200px">'.$fbudget_arr_str.'</td>
                                <td >'.$budget_details.'</td>
                                <td > <input class="form-control" name="budget_amount[]" id="budget_amount_'.$trId.'" type="text" size="10"  required style="text-align:right" value="'.$budget_amount.'"  onblur="call_total_expenses()" readonly></td>
                                <td > <input class="form-control" name="budget_ramount[]" id="budget_ramount_'.$trId.'" type="text" size="10"  required style="text-align:right" value="'.$budget_ramount.'"  onblur="call_total_rexpenses()" readonly></td>
                                <td > <input class="form-control" name="budget_rramount[]" id="budget_rramount_'.$trId.'" type="text" size="10"  required style="text-align:right" value="'.$budget_rramount.'"  onblur="call_total_rexpenses()" readonly></td>
                              </tr>';
                               
                         $div_budget_print_final.=' <tr class="odd gradeX">
                                 <td>'.($trId+1).'</td>
                                 <td style="width:200px">'.$fbudget_arr_str_print.'</td>
                                <td >'.$budget_details.'</td>
                                <td align="right">'.$budget_amount.'</td>
                                 <td align="right">'.$budget_ramount.'</td>
                               <td align="right">'.$budget_rramount.'</td>
                              </tr>';
                              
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
							   $sql_bud='SELECT* FROM  t_budget WHERE del=1 AND  task_allocation_id ="'.$ta_id.'"  AND rsend_approval=1'; 
                               $result_bud=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_bud);
                               $row_bud=mysqli_fetch_array($result_bud); 
                                $budget_expenses=$row_bud['budget_expenses'];
                                $budget_rexpenses=$row_bud['budget_rexpenses'];
                                $budget_rrexpenses=$row_bud['budget_rrxpenses'];
                                $budget_income=$row_bud['budget_income'];
                                $budget_tamount=$row_bud['budget_tamount'];
                                $budget_rtamount=$row_bud['budget_rtamount'];
                                $budget_rrtamount=$row_bud['budget_rrtamount'];
                                $budget_required=$row_bud['budget_required'];
                                 $budget_rrequired=$row_bud['budget_rrequired'];
                                $budget_rrrequired=$row_bud['budget_rrrequired'];
                                $send_approval=$row_bud['send_approval'];
                                $send_approval_date=$row_bud['send_approval_date'];
                                $rsend_approval=$row_bud['rsend_approval'];
                                $rsend_approval_date=$row_bud['rsend_approval_date'];
                                $budget_status=$row_bud['budget_status'];
                                $budget_fstatus=$row_bud['budget_fstatus'];
                                $budget_sms=$row_bud['budget_sms'];
                                
                                 
                                if($budget_rrexpenses==0)$budget_rrexpenses=$budget_rexpenses; 
                                if($budget_rrtamount==0)$budget_rrtamount=$budget_rtamount; 
?>
							    <div class="form-group " id="div_total_amount" >
    							  <div class="col-sm-6"> 
    							  <table>
    							      <tr><td width="380">Total Expenses</td><td><input id="total_expenses" name="total_expenses" type="text" class="form-control" size="10" style="text-align:right" value="<?PHP echo $budget_expenses; ?>" readonly/></td>
    							      <td><input id="total_rexpenses" name="total_rexpenses" type="text" class="form-control" size="10" style="text-align:right" value="<?PHP echo $budget_rexpenses; ?>" readonly/></td>
    							      <td><input id="total_rrexpenses" name="total_rrexpenses" type="text" class="form-control" size="10" style="text-align:right" value="<?PHP echo $budget_rrexpenses; ?>" readonly/></td>
    							      </tr>
    							      <tr><td >Total Income</td><td><input id="total_income" name="total_income" type="text" class="form-control" size="10" style="text-align:right" value="<?PHP echo $budget_income ?>" readonly /></td>
    							      <td><input id="total_rincome" name="total_rincome" type="text" class="form-control" size="10" style="text-align:right" value="<?PHP echo $budget_income ?>" readonly /></td>
    							       <td><input id="total_rrincome" name="total_rrincome" type="text" class="form-control" size="10" style="text-align:right" value="<?PHP echo $budget_income ?>" readonly /></td>
    							      </tr>
    							      <tr><td >Gain<span id="Pl" style="padding-left:250px"></span></td><td><input id="total_amount" name="total_amount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo $budget_tamount ?>"  readonly /></td>
    							      </td><td><input id="total_ramount" name="total_ramount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo $budget_rtamount ?>"  readonly /></td>
    							      <td><input id="total_rramount" name="total_rramount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo $budget_rrtamount ?>"  readonly /></td>
    							      </tr>
    							      <tr><td >Required Advance</td><td><input id="required_amount" name="required_amount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo $budget_required ?>" readonly /></td>
    							      <td><input id="rev_required_amount" name="rev_required_amount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo $budget_rrequired ?>" readonly /></td>
    							      <td><input id="req_rev_required_amount" name="req_rev_required_amount" type="text" class="form-control" size="10" style="text-align:right"  value="<?PHP echo $budget_rrrequired ?>" readonly /></td></tr>
    							  
    							  
    							  </table>
    							  <?PHP 
    							  $sum_budget_final=' <table style="border-top:thin solid #CCC;">
    							      <tr><td>Total Expenses</td><td align="right" width="365">'.$budget_expenses.'</td>
    							      <td align="right" width="80">'.$budget_rexpenses.'</td>
    							      <td align="right" width="80">'.$budget_rrexpenses.'</td></tr>
    							      <tr><td >Total Income</td><td align="right">'.$budget_income.'</td>
    							      <td align="right">'.$budget_income.'</td><td align="right">'.$budget_income.'</td></tr>
    							      <tr><td  style="border-top:thin solid #CCC;border-bottom:thin solid #CCC;" >Gain<span id="Pl" style="padding-left:300px"></span></td><td align="right" style="border-top:thin solid #CCC;border-bottom:thin solid #CCC;">'.$budget_tamount.'</td>
    							      <td align="right" style="border-top:thin solid #CCC;border-bottom:thin solid #CCC;">'.$budget_rtamount.'</td>
    							      <td align="right" style="border-top:thin solid #CCC;border-bottom:thin solid #CCC;">'.$budget_rrtamount.'</td></tr>
    							      <tr height="30"><td colspan="2" ></td></tr>
    							      <tr><td >Required Advance</td><td align="right">'.$budget_required.'</td>
    							      <td align="right">'.$budget_rrequired.'</td>
    							      <td align="right">'.$budget_rrrequired.'</td></tr>
    							  </table>';
    							  ?>
    							  </div></div>
    							    <div class="form-group ">
    							  <?PHP
        
           $fc1=$fc2=$fc3=$fs1='';
           if($budget_fstatus=='2')
           {
           $fc3=' checked ';
           $print_status_f='<span style="border: thin solid red;padding: 20px;
color: red;font-size: 25px;box-shadow: 2px 5px red;">Rejected</span>';
           }
           else if($budget_fstatus=='1')
           {
           $fc2=' checked ';
           $print_status_f='<span style="border: thin solid green;padding: 20px;
color: green;font-size: 25px;box-shadow: 2px 5px green; ">Approved</span>';
           }
           else
           {
           $fc1=' checked ';
           $print_status_f='<span style="text-decoration: underline overline dotted #d5d532;border: thin solid #d5d532;padding: 20px;
color: #d5d532;font-size: 25px;box-shadow: 2px 5px #d5d532;">Waiting</span>';
           }
         
         if($budget_sms=='1') $fs1=' checked '; else   $fs1=''; 
         
          ?>
          <label  class="control-label col-sm-3">
          Status
          </label>
          <div class="col-sm-6">
              <label><input name="a_fstatus" type="checkbox" id="a_fstatus" <?PHP echo $fc2 ?>  value="1" /> Approved</label>
              
              </div>
            <div class="col-sm-6" style="display:none">
              <label><input name="aa_fstatus" type="radio" id="aa_fstatus1" <?PHP echo $fc1 ?>  value="0" /> OnHold</label>
              <label><input name="aa_fstatus" type="radio" id="aa_fstatus2" <?PHP echo $fc2 ?>  value="1" /> Approved</label>
              <label><input name="aa_fstatus" type="radio" id="aa_fstatus3" <?PHP echo $fc3 ?>  value="2" /> Rejected</label>
              </div>
              </div>
         <div class="form-group " style="display:none">
               <label  class="control-label col-sm-3">
          Send SMS
          </label>
              <div class="col-sm-6">
              <label><input name="budget_sms" type="checkbox" id="budget_sms" <?PHP echo $fs1 ?>  value="1" /> SMS</label>
              
              </div></div>
    							 
    							  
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
 <?PHP echo '<h3> Expenses </h3>'. $div_budget_print_final.'<br>'.$sum_budget_final;

 
 ?>

 
 <p><table cellpadding="0" cellspacing="0" border="0" width="100%" style="margin-top:100px" ><tr><td height="100" valign="top"><?PHP echo $print_status_f ?></td></td><td width="250px"></td><td></td><td></td></tr><tr><td></td></td><td width="150px">Process Owner</td><td width="150px">Principal</td><td>Correspondent Signature</td></tr></table></p> </div>

</div> </div>

								    <div class="form-group" >
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="FinalSave">Save & Send</button> <button class="btn btn-danger" name="Submit3" type="button" value="Print" onclick="callPrintContent('div_budget_print_final','0','idcard_style_final')">Print</button>
                                             
											  <input type="hidden" name="edit_row_id" value="<?PHP  echo $edit_row_id ?>" />
											   <input type="hidden" name="task_id" value="<?PHP  echo $ta_id ?>" />
											  
                                          </div>
                                      </div>
                                  </form>
                              </div>
			</div>
			<!-- Closed Budget Final -->
</div>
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
 
function call_total_rexpenses()
{
          var tbl = document.getElementById('sample_budget');
          var lastRow = tbl.rows.length;
     
          var exp=0;
    for(var i=0; i < (lastRow-1); i++)
    {
        budget_amount=document.getElementById("budget_ramount_"+i).value;
        exp+=Number(budget_amount);
    }
   
   document.getElementById("total_rexpenses").value=exp;
   var income=document.getElementById("total_income").value;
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