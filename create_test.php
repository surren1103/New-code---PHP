<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$edit_row_id=''; 
if($_SERVER['REQUEST_METHOD']=='POST')
{
if($_POST['delete']=='Confirm')
{
$confirm=$_POST['confirm']; 
$sql_query='UPDATE job_post_tb SET 
	del= "0",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$confirm.'"';	 
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
if($result)
{
$report='<br><div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are deleted...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Delete','Successful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<br><div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Delete','Unsuccessful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

							  

}
else if($_POST['Submit']=='Save')
{

$edit_test_id=$_POST['edit_test_id']; 
$test_enable=$_POST['test_enable'];
$duration_hour=$_POST['duration_hour'];
$from_date=$_POST['from_date'];
$to_date=$_POST['to_date'];
$cutoff_score=$_POST['cutoff_score'];
$random_shuffle=$_POST['random_shuffle'];
$instructions=$_POST['instructions'];
$edit_row_id=$_POST['edit_row_id'];
 
if($duration_hour)
$duration_hour.=':00';

$instructions=addslashes($instructions); 
if($from_date)
$from_date = date("Y-m-d H:i:s",strtotime ($from_date));
if($to_date)
$to_date = date("Y-m-d H:i:s",strtotime ($to_date)); 
if($edit_test_id=='')
{
$sql_query="INSERT INTO written_exam_setup( job_id, description, from_date, to_date, duration, cutoff_score, shuffling, w_enable, created_dt, created_ip, created_by) VALUES ('$edit_row_id','$instructions', '$from_date', '$to_date', '$duration_hour', '$cutoff_score', '$random_shuffle',   '$test_enable',  '$a_user_dt', '$a_user_ip', '$a_username') ";
}
else
{
$sql_query="Update written_exam_setup SET
description='$instructions', 
from_date='$from_date',  
to_date='$to_date',  
duration='$duration_hour',  
cutoff_score='$cutoff_score',  
shuffling='$random_shuffle',      
w_enable='$test_enable',  
updated_dt='$a_user_dt', 
updated_ip='$a_user_ip', 
updated_by='$a_username'
WHERE id='$edit_test_id' ";  
}
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
 
if($result)
{
$report='<br><div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Successful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<br><div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Unsuccessful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
} 
} 
else if(sizeof($_POST['update'])>0)
{
$update=$_POST['update'];
foreach($update as $edit_row_id)
break;
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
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
else
{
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
	<?PHP  echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['date_range'].$basic_style_details_array['drop_down'].$basic_style_details_array['time_picker']; ?> 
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
	  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
	  else
	  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
	   ?>
     <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>
							  
                  <div class="col-lg-12">
				  <section class="panel">
                      <div class="panel-body"> 		 
					  
					  <?PHP  if($edit_row_id=='')
					  { ?> 
					<form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
					<div class="form-group ">
                       <label class="col-sm-1 no-padding-right"> Search</label>
                    <div class="col-sm-5"> 
										  <div class="col-xs-10 no-padding-right no-padding-left" >
										   <input class="form-control " id="search" name="search" type="text" autocomplete="off" value="<?PHP echo $_REQUEST['search']; ?>" onKeyUp="dodacheckalphanum(this)"  />
										   </div>
										   <div class="col-xs-2 no-padding-left"> 
										   <button class="btn btn-md btn-info no-radius"   title="Search" id="searchbtn" name="searchbtn"  value="Search" >&nbsp; <i class=" icon-search"></i> &nbsp; </button>  
										   </div>                                          
                                          </div>
										  
										   <div  class="col-sm-6">
										   <ul class="pagination pagination-sm pull-right">
										   <?PHP
										
										if (ctype_alnum(str_replace(' ','',$_REQUEST['search'])) || ctype_alnum(str_replace(',','',$_REQUEST['search'])) || ctype_alnum(str_replace('-','',$_REQUEST['search'])) || ctype_alnum(str_replace('.','',$_REQUEST['search'])))
										{
										 
										  $search_string=" AND (job_title LIKE '%".addslashes($_REQUEST['search'])."%'  OR job_skill LIKE '%".addslashes($_REQUEST['search'])."%' OR created_by LIKE '%".addslashes($_REQUEST['search'])."%') ";
										  
										   $news_link_details="search=".addslashes($_REQUEST['search'])."&";
										}
										
							 		
										
										
										 
										
										 $sql_section_region='SELECT * FROM  job_post_tb WHERE del=1 AND job_enable=1  '.$search_string.' ORDER BY id DESC ';
										   $total_pages=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region));
										  $limit=10;
										  $start=0;
										  $page=$_REQUEST['page'];
										  $pagenation_details=call_pagenation($total_pages,$url,$page,$news_link_details,$limit);
										  if($pagenation_details[1])
										  $start=$pagenation_details[1];
	  
										if(($start+$limit)>$total_pages)
										$current_count=$total_pages;
										else
										$current_count=($start+$limit);
										if($total_pages>0)
										echo 'Showing '.($start+1).' to '.($current_count).' of '.$total_pages.' entries'; 
										else
										echo 'Showing 0 to 0 of 0 entries'; 
	                                  ?>  
									  </ul>
                                </div>
										 
										 
										         
                               
                               </div>
					<div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                                  <div class="modal-dialog">
                                      <div class="modal-content">
                                          <div class="modal-header">
                                              <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                                              <h4 class="modal-title">Confirm</h4>
                                          </div>
                                          <div class="modal-body">

                                              Are you sure to delete...

                                          </div>
                                          <div class="modal-footer">
                                              <button data-dismiss="modal" class="btn btn-default" type="button">Close</button>
											  <input type="hidden" id="confirm" name="confirm" value=""/> 
                                              <button class="btn btn-warning" type="submit" value="Confirm" name="delete" >Confirm</button>
                                          </div>
                                      </div>
                                  </div>
                              </div>
							  				  
                          <table class="table table-hover" id="sample_1">
                            <thead>
                              <tr> 
                                <th>Title </th>	
								<th class="hidden-phone">Posted </th>
								<th class="hidden-phone">Status </th>		 					
                                <th></th>
                              
                              </tr>
                            </thead>
                            <tbody>
		<?PHP  
											
	  $sql_section='SELECT * FROM  job_post_tb WHERE del=1 AND job_enable=1  '.$search_string.' ORDER BY id DESC LIMIT '.$start.','.$limit;
	 // echo $sql_section;
      $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	   $row_count= mysqli_num_rows($result_section);
	  $counter=0;
	   
	  $priority_array=array('Low','Medium','High');
	  if($row_count>0){
	  while(($row_section=mysqli_fetch_array($result_section))!=false)
	   {			
			$p_id=$row_section['id']; 
			$t_job_ref_no=$row_section['job_ref_no'];
			$job_title=$row_section['job_title']; 
			$job_enable=$row_section['job_enable']; 
			$created_by=$row_section['created_by']; 
			$deleted_option='';
			if($job_enable==1)
			$job_enable='Process';
			else if($job_enable==2)
			$job_enable='Closed';
			else if($job_enable==3)
			$job_enable='Rejected';
			else
			{
			$job_enable='Pending'; 
			}
			if($t_job_ref_no)$t_job_ref_no.=": ";
                    echo '<tr class="odd gradeX">                
                                <td>'.$t_job_ref_no.stripslashes($job_title).'</td> 
								 <td class="hidden-phone">'.stripslashes($created_by).'</td>
								 <td class="hidden-phone">'.$job_enable.'</td>                                
                                <td nowrap>								
								
								<button class="btn btn-sm btn-primary" id="inline_save_'.$counter.'" name="update['.$counter.']"  value="'.$p_id.'" ><i class="icon-pencil"></i></button> 
														  
								</td>                                
                           </tr>';
						   $counter++;
			}
			}else{
			echo '<tr class="odd gradeX"><td colspan="4">No data available</td> </tr>';
			
			}
			?>
                           
                          
                             
                            </tbody>
                          </table>
						  <div class="col-sm-12">
						   <div  class="text-center">
								<?PHP echo  $pagenation_details[0] ?>
                          </div>
						  </div>
						  </form>						  
				      <?PHP 
					  }
					  else
					  { 
					  
					  if($edit_row_id!='')
					  { 
					   $sql_section='SELECT * FROM  job_post_tb WHERE del=1 AND id="'.$edit_row_id.'"';
                       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	                   $row_section=mysqli_fetch_array($result_section); 
					   $t_job_ref_no=$row_section['job_ref_no'];
					   $t_job_title=$row_section['job_title']; 
					    $t_created_by=$row_section['created_by']; 
					   
					   $t_job_ref_no=stripslashes($t_job_ref_no);
					   $t_job_title=stripslashes($t_job_title); 
		 
					   
					   $sql_section='SELECT * FROM  written_exam_setup WHERE del=1 AND 	job_id="'.$edit_row_id.'"';
                       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
					   $c1='checked';
					   $c2='';
					   if(mysqli_num_rows($result_section)>0)
					   {
	                   $row_section=mysqli_fetch_array($result_section); 
					   $edit_written_id=$row_section['id'];
					   $ref_description=$row_section['description']; 
					   $ref_from_date=$row_section['from_date']; 
					   $ref_to_date=$row_section['to_date'];
					   $ref_duration=$row_section['duration'];
					   $ref_cutoff_score=$row_section['cutoff_score'];
					   $ref_shuffling=$row_section['shuffling'];
					   $ref_w_enable=$row_section['w_enable'];
					    
						if($ref_shuffling!=1){
						$c1=''; $c2='checked'; }
					   $ref_description=stripslashes($ref_description);
					   if($ref_w_enable==1)
					   $ref_w_enable='checked'; 
					   else
					   $ref_w_enable='';
					   $ref_duration=substr($ref_duration,0,5);
					   
					   if($ref_from_date!='0000-00-00 00:00:00' && $ref_from_date)
					   $ref_from_date=date('d-m-Y H:i',strtotime($ref_from_date));
					   else
					   $ref_from_date='';
					   
					   if($ref_to_date!='0000-00-00 00:00:00' && $ref_to_date)
					   $ref_to_date=date('d-m-Y H:i',strtotime($ref_to_date));
					   else
					   $ref_to_date='';
					   }
					  }
					  
					  
					  ?>
				   
				   <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" action="#f_status" enctype="multipart/form-data">
								 <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.$_REQUEST['page'].'&search='.$_REQUEST['search'] ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div> 
    
	
<div class="form-group "><div class="col-sm-2">Job</div><label class="col-sm-6"><?PHP echo $t_job_ref_no." : ".$t_job_title ?></label> <div class="col-sm-1">By</div><label class="col-sm-2"><?PHP echo $t_created_by ?></label></div>
								  
 
		 
								  
								  <div class="form-group">
                                      <label class="control-label col-sm-2" for="inputSuccess">
Test Access</label>
                                      <div class="col-sm-8">
									  <label  for="reg_req1" style="float:left; padding-right:15px;">
									  <input type="checkbox" name="test_enable" id="test_enable"  value="1"  <?PHP  echo $ref_w_enable ?> > 
									  Yes</label>  </div>
                                  </div>
								  
								  <div class="form-group">
														  <label class="control-label col-sm-2" for="from_date">Duration (HH:MM)<span class="text-danger" >*</span></label> 
														  <div class="col-sm-2" >  
														 
																 <input id="duration_hour"  name="duration_hour" type="text" maxlength="5" class="form-control datetimepicker" autocomplete="off" required placeholder="HH:MM" value="<?PHP echo $ref_duration ?>" > 
														  </div>
													  
													  </div>
													  
								       <div class="form-group">
														  <label class="control-label col-sm-2" for="from_date">From Date<span class="text-danger" >*</span></label> <div class="col-sm-2"> <input id="from_date"   name="from_date" type="text" size="16"  maxlength="20" class="form-control dtcalendar" autocomplete="off" required  value="<?PHP echo $ref_from_date ?>" >
														
														  </div>
														  <label class="control-label col-sm-1" for="to_date">To<span style="color:#FFF;">-</span>Date<span class="text-danger" >*</span></label> <div class="col-sm-2"> <input id="to_date"   name="to_date" type="text" size="16"  maxlength="20" class="form-control dtcalendar" autocomplete="off" required  value="<?PHP echo $ref_to_date ?>" >
														
														  </div>
															
													  </div>
													  
													  
								  <div class="form-group">
								<label class="control-label col-sm-2" for="from_date">Set cut-off score <span class="text-danger" >*</span></label>   <div class="col-sm-2" >    <input id="cutoff_score"  name="cutoff_score" type="text" maxlength="5" class="form-control" autocomplete="off" required  value="<?PHP echo $ref_cutoff_score ?>" >   </div>
								 </div>
								  <div class="form-group">
								<label class="control-label col-sm-2" for="from_date">
								  Random question shuffling</label>  
								   <div class="col-sm-3 radios">
									  <label class="label_radio" for="random_shuffle1" style="float:left; padding-right:15px;">
									  <input type="radio" name="random_shuffle" id="random_shuffle1"  value="1"  <?PHP  echo $c1 ?> >Yes</label>
                                      <label class="label_radio" for="random_shuffle2" style="float:left; padding-right:15px;">
									  <input type="radio" name="random_shuffle" id="random_shuffle2"  value="0" onClick= <?PHP  echo $c2 ?>>No</label>
                                      </div>
									   <div class="col-sm-5 note">Every candidate will see the questions in a randomly shuffled order </div>
								 </div>
 <div class="form-group ">
                                          <label for="elm2" class="control-label col-sm-2">Instructions</label>
                                          <div class="col-sm-10">
                                               <textarea name="instructions" id="elm2" class="form-control" ><?PHP  echo  htmlentities($ref_description, ENT_QUOTES) ?></textarea>
                                          </div>
                                      </div>
								  		  <div class="form-group"  id="f_status">
	  <div class="col-sm-offset-2 col-sm-10"><br>

	  <button class="btn btn-danger" name="Submit" type="submit" value="Save">Save</button>
	  <input type="hidden" name="edit_test_id" value="<?PHP  echo $edit_written_id ?>" /> 
	  <input type="hidden" name="edit_row_id" value="<?PHP  echo $edit_row_id ?>" /> 
	  </div>
  </div>		  
		 
  <?PHP echo $report ?>
								
 
							
							 
									  <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.$_REQUEST['page'].'&search='.$_REQUEST['search'] ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>
								
                                  </form>
                              </div>
							   <?PHP  } ?>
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

   <?PHP  echo $basic_js_details_array['basic'].$basic_js_details_array['advance'].$basic_js_details_array['date_time_picker'].$basic_js_details_array['time_picker'].$basic_js_details_array['text_editor'];  ?>
<script>
$(function() {

 $('#from_date').datetimepicker({
  	format: "DD-MM-YYYY HH:mm"});
    $('#to_date').datetimepicker({
  	format: "DD-MM-YYYY HH:mm",
        useCurrent: false
    });
    $("#from_date").on("dp.change", function (e) {
        $('#to_date').data("DateTimePicker").minDate(e.date);
    });
    $("#to_date").on("dp.change", function (e) {
        $('#from_date').data("DateTimePicker").maxDate(e.date);
    });



 });

 $(function() {
   $('#duration_hour').timepicker();
  });
  
/*$(document).ready(function() {


    $('#from_date').datetimepicker({
	format: "dd-mm-yyyy hh:ii",
         weekStart: 1,
        todayBtn:  1,
		autoclose: 1,
		todayHighlight: 1,
		startView: 2,
		forceParse: 0
    });	
	$('#to_date').datetimepicker({
	format: "dd-mm-yyyy hh:ii",
         weekStart: 1,
        todayBtn:  1,
		autoclose: 1,
		todayHighlight: 1,
		startView: 2,
		forceParse: 0
    });	
	$('#from_date').change(function(){
	if($('#from_date').val())
	{
	$('#to_date').datetimepicker('remove');
	$('#to_date').datetimepicker({
	format: "dd-mm-yyyy hh:ii",
         weekStart: 1,
        todayBtn:  1,
		autoclose: 1,
		todayHighlight: 1,
		startView: 2,
		forceParse: 0,
		startDate: "'"+$('#from_date').val()+"'",
    });
	}	
	});	
	$('#to_date').change(function(){
	if($('#to_date').val())
	{
	$('#from_date').datetimepicker('remove');
	$('#from_date').datetimepicker({
	format: "dd-mm-yyyy hh:ii",
         weekStart: 1,
        todayBtn:  1,
		autoclose: 1,
		todayHighlight: 1,
		startView: 2,
		forceParse: 0,
		endDate: "'"+$('#to_date').val()+"'",
    });
	}	
	});	
 });
 */
</script>
   
   



  </body>
</html>
