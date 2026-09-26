<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
if($_SERVER['REQUEST_METHOD']=='POST')
{
if($_POST['Submit']=='Save')
{
$member_label=$_POST['member_label'];
$miscellaneous=$_POST['miscellaneous'];
$working_hour=$_POST['working_hour'];
$working_comments=$_POST['working_comments'];
$working_inout=$_POST['working_inout'];

$member_label=addslashes($member_label);
$miscellaneous=addslashes($miscellaneous);
$working_hour=addslashes($working_hour);
$working_comments=addslashes($working_comments);
$working_inout=addslashes($working_inout);

 
$sql_query='UPDATE t_project_setup SET
member_name= "'.$member_label.'", 
miscellaneous= "'.$miscellaneous.'",  
working_hour= "'.$working_hour.'", 
working_comments= "'.$working_comments.'", 
working_inout= "'.$working_inout.'",  
updated_by= "'.$a_username.'",
updated_ip= "'.$a_user_ip.'", 
updated_dt = "'.$a_user_dt.'" 
where id ="1"'; 
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);

$group_id=$member_label.'-'.$miscellaneous.'-'.$working_hour.'-'.$working_comments.'-'.$working_inout;
 
if($result)
{
$report='<br><div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Successful',$group_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Unsuccessful',$group_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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



						
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP  echo $basic_style_details_array['basic']; ?>
    
    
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
		  <?PHP  echo $breadcrumb_details ?>	
              <div class="row">
			 <?PHP 			  
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.'<aside class="profile-info col-lg-9">';
			  else
			  echo '<aside class="profile-info container col-lg-12">';
			   ?>
							  
                  <div class="col-lg-12"><section class="panel">
                          
							 
                          <div class="panel-body"> 					  
							  
						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" action="#f_status">
								 
								    <?PHP 
											  $sql='SELECT * FROM t_project_setup WHERE id=1';
												$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
												$row=mysqli_fetch_array($result);
												$s_member_name=$row['member_name'];
												$s_miscellaneous=$row['miscellaneous'];
												$s_working_hour=$row['working_hour'];
												$s_working_comments=$row['working_comments'];
												$s_working_inout=$row['working_inout'];
												$s_daily_attendance=$row['daily_attendance'];
												 
												 $selval[$s_member_name]='selected';
								   ?>
											  
											  
								  <div class="form-group "  >
                                          <label for="member_label" class="control-label col-sm-2">Name Label <span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                            <select class="form-control  input-sm" name="member_label" >
                                               <option value="1" <?PHP echo $selval[1] ?>>Employee ID</option>
                                               <option value="2" <?PHP echo $selval[2] ?>>Name</option>
                                               <option value="3" <?PHP echo $selval[3] ?>>Employee ID & Name</option> 
                                            </select>
											</div>
											
                                    </div>
									
									 <div class="form-group ">
									  <label for="working_inout" class="control-label col-sm-2">IN & OUT TIME <span class="text-danger" >*</span></label>
									  <div class="col-sm-5">
									   <label class="label_check" for="working_inout">
									   <input name="working_inout" id="working_inout" value="1" type="checkbox" <?PHP if($s_working_inout==1) echo 'checked'; ?>> Yes 
									   </label>  
										</div> 
                                    </div>
									
									 <div class="form-group ">
									  <label for="working_hour" class="control-label col-sm-2">Working Time <span class="text-danger" >*</span></label>
									  <div class="col-sm-5">
									   <label class="label_check" for="working_hour">
									   <input name="working_hour" id="working_hour" value="1" type="checkbox" <?PHP if($s_working_hour==1) echo 'checked'; ?>> Yes 
									   </label>  
										</div> 
                                    </div>
									
									 <div class="form-group ">
									  <label for="working_comments" class="control-label col-sm-2">Remarks <span class="text-danger" >*</span></label>
									  <div class="col-sm-5">
									   <label class="label_check" for="miscellaneous">
									   <input name="working_comments" id="working_comments" value="1" type="checkbox" <?PHP if($s_working_comments==1) echo 'checked'; ?>> Yes 
									   </label>  
										</div> 
                                    </div>
									
									 <div class="form-group ">
									  <label for="miscellaneous" class="control-label col-sm-2">Miscellaneous <span class="text-danger" >*</span></label>
									  <div class="col-sm-5">
									   <label class="label_check" for="miscellaneous">
									   <input name="miscellaneous" id="miscellaneous" value="1" type="checkbox" <?PHP if($s_miscellaneous==1) echo 'checked'; ?>> Yes 
									   </label>  
										</div> 
                                    </div>
									 
									 
									 
								   <div class="form-group">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Save">Save</button> 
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

   <?PHP  echo $basic_js_details_array['basic']; ?>
 


  </body>
</html>
