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

$from_date=$_REQUEST['from_date'];
$to_date=$_REQUEST['to_date'];
$task_status=$_REQUEST['task_status'];
if($from_date=='')$from_date=date('d-m-Y');
if($to_date=='')$to_date=date('d-m-Y');
 
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
 
 
 
 $memresult=memberString($email_postion_search_str, $a_username, date('Y-m-d'));
$member_name_filter_str=$memresult[0];
$member_name_filter_str1=$memresult[1];
					
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP  echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>
 
  </head>

  <body>

  <section id="container" class="">
      <!--header start-->
      <?PHP  require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->      
         <?PHP  require('sidebar.php'); ?>      
      <!--sidebar end-->
      <!--main content start-->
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
				  <section class="panel">
							 
                          <div class="panel-body"> 					  
							  
						  <div class="form"> 
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post">
								  
								 <div class="form-group " id="display_date2"  >
                                          <label for="from_date" class="control-label col-sm-1">From</label>
                                        
										  <div class="col-sm-2">
	 <input name="from_date" id="from_date" type="text" class="form-control calendar" value="<?PHP echo $from_date ?>" required autocomplete="off"> 
</div>
										  <label for="to_date" class="control-label col-sm-1" >To</label>
<div class="col-sm-2">
	 <input name="to_date" id="to_date" type="text" class="form-control calendar" required autocomplete="off"  value="<?PHP echo $to_date ?>" >   </div> 
	 
	 <div class="col-sm-2"  > 
				<select class="form-control  input-sm" name="task_status[]" id="task_status" multiple="multiple" > 
				<?PHP 
				 $task_status_list=array( "Completed", "Cancelled", "Onhold" );	 
				    $task_status_search=''; 
				    $task_status_label='';
					foreach($task_status_list as  $tstatus)
					{  
					if(in_array($tstatus,$task_status)==true)
					{
					echo '<option value="'.$tstatus.'" selected>'.stripslashes($tstatus).'</option>'; 
				    $task_status_search.=' status="'.$tstatus.'" OR';
				    $task_status_label.=$tstatus.', ';
					
					}
					else
					echo '<option value="'.$tstatus.'">'.stripslashes($tstatus).'</option>';
					}
												  
					if($task_status_search)
					{
					  $task_status_search='AND ('.substr($task_status_search,0,-2).') ';
					  $task_status_label=substr($task_status_label,0,-2);
					}	
else  	$task_status_label=implode(', ', $task_status_list);				  
			 
				
				?>
				</select>
				</div>
				
  
 <div class="col-sm-1">  <button class="btn btn-danger" name="Submit" type="submit" value="Go" >Go</button> </div><?PHP  if($_SERVER['REQUEST_METHOD']=='POST')
				{
				echo '<div class="col-sm-1"><button type="button" name="print" class="btn btn-info" value="Print" onClick="call_print();" ><i class="icon-print"></i> Print</button></div> '; 
				}  ?> 
                  </div>
				  
				   <div class="form-group"  id="f_status">
                      <div class="col-sm-12" id="print_content">  
					  <?PHP if($_POST['Submit']=='Go'){ 
					    if($from_date) 
						{
						$search_string.=" AND closed_date>='".date('Y-m-d',strtotime($from_date))."'";
						$date_search_label=" from ".$from_date; 
						}
						if($to_date) 
						{ 
						$search_string.=" AND closed_date<='".date('Y-m-d',strtotime($to_date))."'";
						$date_search_label.=" to ".$to_date;
						} 
						?>
						<h4><?PHP echo  $task_status_label ?> task <?PHP echo $date_search_label ?></h4>
						<?PHP echo '<p style="font-size:11px;" class="visible-print">Generate On '.date('d-m-y h:i a').' by '.$a_username.'</p>';  ?>
						 <table class="table table-bordered"  >
                            <thead>
                              <tr>
							    <th >#</th>  
                                <th >Client</th>
								<th nowrap>Job ID</th>
								<th >Task</th>
								<th nowrap="nowrap" title="Start Date">S.Date</th>
								<th nowrap="nowrap" title="Target Date">T.Date</th>
								<th >Status</th>
								<th nowrap="nowrap" title="Completion Date">C.Date</th> 
								<th nowrap>Remarks 1</th>
								<th nowrap>Remarks 2</th> 
                              </tr>
                            </thead>
                            <tbody>
							<?PHP
			$counter=0; 
			
			$sql_select="SELECT * FROM t_task_allocation WHERE del=1 AND status!='Open' $task_status_search $search_string $member_name_filter_str ORDER BY start_date ASC";
			$result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
			while(($row_select=mysqli_fetch_array($result_select))!=false)
			{
			$task_id= $row_select['id'];
			$task_name= $row_select['task_name'];
			$client_id= $row_select['client_id'];
			$job_id= $row_select['task_id'];
		  	$task_start_date=$row_select['start_date'];
	  		$task_target_date=$row_select['target_date'];
			$task_status=$row_select['status'];
			$task_closed_date=$row_select['closed_date'];
			$task_remarks=$row_select['remarks']; 
			$task_name=stripslashes($task_name);
			$task_remarks=stripslashes($task_remarks);
			
			if($task_start_date && $task_start_date!='0000-00-00 00:00:00')
			$task_start_date=date('d-m-Y',strtotime($task_start_date));
			else 
			$task_start_date='';
			
			if($task_target_date && $task_target_date!='0000-00-00 00:00:00')
			$task_target_date=date('d-m-Y',strtotime($task_target_date));
			else 
			$task_target_date='';
			
			if($task_closed_date && $task_closed_date!='0000-00-00')
			$task_closed_date=date('d-m-Y',strtotime($task_closed_date));
			else 
			$task_closed_date='';
			$task_days='';
			if($task_target_date && $task_closed_date && strtotime($task_target_date)==strtotime($task_closed_date))
			{
			$task_days="<span style='color:#009900;'>TC</span>";
			}
			else if($task_target_date && $task_closed_date && strtotime($task_target_date) > strtotime($task_closed_date))
			{
			$days=CalculateRemainingDays($task_closed_date,$task_target_date)+0; 
			if($days==1)
			$task_days="<span style='color:#009900;'>EC by ".$days." day</span>";
			 else
			$task_days="<span style='color:#009900;'>EC by ".$days." days</span>";
			}
			else if($task_target_date)
			{	 
			if(strtotime($task_target_date) >= strtotime($task_closed_date))
			{
			 $days=CalculateRemainingDays($task_target_date,$task_closed_date)+0; 
			 if($days==0)
			 $task_days="<span style='color:#DB860D;'><strong>Last day</strong></span>";
			 else if($days==1)
			 $task_days="<span style='color:#336600;'><strong>".$days." day remain</strong></span>";
			 else
			 $task_days="<span style='color:#336600;'>".$days." days remain</span>";
			}
			else
			{
			 $days=CalculateRemainingDays($task_closed_date,$task_target_date)+0;
			 if($days==1)
			 $task_days="<span style='color:#ff0000;'><strong>OD by ".$days." day</strong></span>";
             else
			 $task_days="<span style='color:#ff0000;'>OD by ".$days." days</span>";
			} 
			}
			$sql_client=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  t_client_master WHERE del=1 AND id="'.$client_id.'"');
			$row_client=mysqli_fetch_array($sql_client); 
			$client_name=$row_client['client_name'];
			$client_name=stripslashes($client_name); 
			
			if(strtolower($task_status)=='completed')
			$task_status='Comp';
			else if(strtolower($task_status)=='cancelled')
			$task_status='Cancel';
 
		    echo '<tr>
				    <td >'.($counter+1).'</td>  
                    <td >'.$client_name.'</td>
					<td >'.$job_id.'</td>
					<td >'.$task_name.'</td>
					<td >'.$task_start_date.'</td>
					<td >'.$task_target_date.'</td>
					<td class="text-center" style="font-size:18px;">'.$task_status.'</td>
					<td >'.$task_closed_date.'</td>
					<td >'.$task_days.'</td>
					<td >'.$task_remarks.'</td> 
                  </tr>';
			 
			$counter++;
			} 
		  
			
			
							
							?>
							</tbody>
							</table>
							
										<?PHP 
										 } ?>
										  </div>
                                      </div>
								
                                  </form>
                              </div>
						  <?PHP  echo $report ?> 
						   </div>
                      </section></div>
           
			    
			     
				 </aside>   
							  
              </div>
			  
			  
            
          </section>
      </section>
      <!--main content end-->
  </section>

   <?PHP  echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'].$basic_js_details_array['drop_down'];  ?>
<script type="text/javascript">
 
 
$(document).ready(function() { 
$('#task_status').multipleSelect({ filter: true }); 
$('#from_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0, 
endDate: "<?PHP echo date('d-m-Y') ?>"});
 $('#to_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0, startDate: "<?PHP echo date('d-m-Y') ?>"}); 
			
$('#from_date').change(function() {var fdt=$('#from_date').val();if(fdt){$('#to_date').datepicker('remove');$('#to_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1, autoclose: 1, todayHighlight: 1, startView: 0, startDate: fdt });}});
$('#to_date').change(function() {var fdt=$('#to_date').val();if(fdt){$('#from_date').datepicker('remove');$('#from_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0, endDate: fdt });}});
});
 
  function call_print()
{
var content=document.getElementById('print_content').innerHTML;
var pwin=window.open('','print_content',"scrollbars=yes");
pwin.document.open();
pwin.document.write('<html><link href="css/style_print.css" rel="stylesheet"><body onload="window.print()" style="margin:50px;">'+content+'</body></html>');
pwin.document.close(); 
setTimeout(function(){},1000);
}
  
</script>
<?PHP 
function CalculateRemainingDays($targetDate,$currentDate)
{
$days=0;
$diff = abs(strtotime($targetDate) - strtotime($currentDate));  
$days = floor(($diff/(60*60*24))); 
return $days;
}
?>
 
  </body>
</html>