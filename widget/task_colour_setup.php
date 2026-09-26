<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
if($_SERVER['REQUEST_METHOD']=='POST')
{
if($_POST['Submit_Status']=='Save')
{
$status_color_1=$_POST['status_color_1'];
$status_color_2=$_POST['status_color_2'];
$status_color_3=$_POST['status_color_3'];


$status_color_1=addslashes($status_color_1);
$status_color_2=addslashes($status_color_2);
$status_color_3=addslashes($status_color_3);

 
$sql_query='UPDATE t_project_setup SET
status_color_1= "'.$status_color_1.'", 
status_color_2= "'.$status_color_2.'", 
status_color_3= "'.$status_color_3.'",  
updated_by= "'.$a_username.'",
updated_ip= "'.$a_user_ip.'", 
updated_dt = "'.$a_user_dt.'" 
where id ="1"'; 
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);

$group_id=$status_color_1.'-'.$status_color_2.'-'.$status_color_3;
 
if($result)
{
$report0='<br><div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Successful',$group_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report0='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Unsuccessful',$group_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}							  
}else if($_POST['Submit_AStatus']=='Save')
{
$astatus_color_1=$_POST['astatus_color_1'];
$astatus_color_2=$_POST['astatus_color_2'];
$astatus_color_3=$_POST['astatus_color_3'];


$astatus_color_1=addslashes($astatus_color_1);
$astatus_color_2=addslashes($astatus_color_2);
$astatus_color_3=addslashes($astatus_color_3);

 
$sql_query='UPDATE t_project_setup SET
astatus_color_1= "'.$astatus_color_1.'", 
astatus_color_2= "'.$astatus_color_2.'", 
astatus_color_3= "'.$astatus_color_3.'",  
updated_by= "'.$a_username.'",
updated_ip= "'.$a_user_ip.'", 
updated_dt = "'.$a_user_dt.'" 
where id ="1"'; 
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);

$group_id=$astatus_color_1.'-'.$astatus_color_2.'-'.$astatus_color_3;
 
if($result)
{
$report1='<br><div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Successful',$group_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report1='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Unsuccessful',$group_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}							  
}else if($_POST['Submit_OStatus']=='Save')
{
$ostatus_color_1=$_POST['ostatus_color_1'];
$ostatus_color_2=$_POST['ostatus_color_2'];
$ostatus_color_3=$_POST['ostatus_color_3'];
$ostatus_color_4=$_POST['ostatus_color_4'];

$ostatus_color_1=addslashes($ostatus_color_1);
$ostatus_color_2=addslashes($ostatus_color_2);
$ostatus_color_3=addslashes($ostatus_color_3);
$ostatus_color_4=addslashes($ostatus_color_4);
 
$sql_query='UPDATE t_project_setup SET
ostatus_color_1= "'.$ostatus_color_1.'", 
ostatus_color_2= "'.$ostatus_color_2.'", 
ostatus_color_3= "'.$ostatus_color_3.'", 
ostatus_color_4= "'.$ostatus_color_4.'", 
updated_by= "'.$a_username.'",
updated_ip= "'.$a_user_ip.'", 
updated_dt = "'.$a_user_dt.'" 
where id ="1"'; 
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);

$group_id=$ostatus_color_1.'-'.$ostatus_color_2.'-'.$ostatus_color_3.'-'.$ostatus_color_4;
 
if($result)
{
$report2='<br><div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Successful',$group_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report2='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Unsuccessful',$group_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}							  
}else if($_POST['Submit_PStatus']=='Save')
{
$pstatus_color_1=$_POST['pstatus_color_1'];
$pstatus_color_2=$_POST['pstatus_color_2'];
$pstatus_color_3=$_POST['pstatus_color_3'];

$pstatus_color_1=addslashes($pstatus_color_1);
$pstatus_color_2=addslashes($pstatus_color_2);
$pstatus_color_3=addslashes($pstatus_color_3);

 
$sql_query='UPDATE t_project_setup SET
pstatus_color_1= "'.$pstatus_color_1.'", 
pstatus_color_2= "'.$pstatus_color_2.'", 
pstatus_color_3= "'.$pstatus_color_3.'", 
updated_by= "'.$a_username.'",
updated_ip= "'.$a_user_ip.'", 
updated_dt = "'.$a_user_dt.'" 
where id ="1"'; 
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);

$group_id=$pstatus_color_1.'-'.$pstatus_color_2.'-'.$pstatus_color_3;
 
if($result)
{
$report3='<br><div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Successful',$group_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report3='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Unsuccessful',$group_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}							  
}else if($_POST['Submit_DStatus']=='Save')
{
$dstatus_color_1=$_POST['dstatus_color_1'];
$dstatus_color_2=$_POST['dstatus_color_2'];
$dstatus_color_3=$_POST['dstatus_color_3'];

$dstatus_color_1=addslashes($dstatus_color_1);
$dstatus_color_2=addslashes($dstatus_color_2);
$dstatus_color_3=addslashes($dstatus_color_3);

 
$sql_query='UPDATE t_project_setup SET
dstatus_color_1= "'.$dstatus_color_1.'", 
dstatus_color_2= "'.$dstatus_color_2.'", 
dstatus_color_3= "'.$dstatus_color_3.'", 
updated_by= "'.$a_username.'",
updated_ip= "'.$a_user_ip.'", 
updated_dt = "'.$a_user_dt.'" 
where id ="1"'; 
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);

$group_id=$dstatus_color_1.'-'.$dstatus_color_2.'-'.$dstatus_color_3;
 
if($result)
{
$report4='<br><div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Successful',$group_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report4='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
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
   <script type="text/javascript" src="assets/jscolor/jscolor.js"></script>
 
    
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
							  
                  <div class="col-lg-6">
				  <section class="panel">
                           <div class="panel-info" id="f_status1">
                              <div class="panel-heading"> Task Status </div>
							</div>
							 
                          <div class="panel-body"> 					  
							  
						  <div class="form" id="f_status0">
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" action="#f_status0">
								  
								    <?PHP 
											  $sql='SELECT status_color_1,status_color_2,status_color_3 FROM t_project_setup WHERE id=1';
												$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
												$row=mysqli_fetch_array($result);
												$s_status_color_1=$row['status_color_1'];
												$s_status_color_2=$row['status_color_2'];
												$s_status_color_3=$row['status_color_3'];												
												
								   ?>
										  
								  <div class="form-group "  >
                                          <label for="status_color_1" class="control-label col-sm-3">Completed<span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                            <input name="status_color_1" type="text" class="color" id="status_color_1" size="5" value="<?PHP echo $s_status_color_1?>" />
											</div>
											
                                    </div>
									<div class="form-group "  >
                                          <label for="status_color_2" class="control-label col-sm-3"> Yet Not Started<span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                            <input name="status_color_2" type="text" class="color" id="status_color_2" size="5" value="<?PHP echo $s_status_color_2?>" />
									  </div>
											
                                    </div>
									 
									<div class="form-group "  >
                                          <label for="status_color_3" class="control-label col-sm-3">Partial Completed<span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                            <input name="status_color_3" type="text" class="color" id="status_color_3" size="5" value="<?PHP echo $s_status_color_3?>" />
											</div>
											
                                    </div>
									 
								   <div class="form-group">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit_Status" type="submit" value="Save">Save</button> 
                                          </div>
                                    </div>
								
                                  </form>
                            </div>
						  	 <?PHP  echo $report0 ?>
				    </div>
                      </section></div>
                <div class="col-lg-6">
				  <section class="panel">
                           <div class="panel-info" id="f_status1">
                              <div class="panel-heading"> Approved Status </div>
							</div>
							 
                          <div class="panel-body"> 					  
							  
						  <div class="form" id="f_status1">
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" action="#f_status1">
								  
								    <?PHP 
											  $sql='SELECT astatus_color_1,astatus_color_2,astatus_color_3 FROM t_project_setup WHERE id=1';
												$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
												$row=mysqli_fetch_array($result);
												$s_astatus_color_1=$row['astatus_color_1'];
												$s_astatus_color_2=$row['astatus_color_2'];
												$s_astatus_color_3=$row['astatus_color_3'];												
												
								   ?>
										  
								  <div class="form-group "  >
                                          <label for="astatus_color_1" class="control-label col-sm-3">Approved<span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                            <input name="astatus_color_1" type="text" class="color" id="astatus_color_1" size="5" value="<?PHP echo $s_astatus_color_1?>" />
									</div>
											
                                    </div>
									<div class="form-group "  >
                                          <label for="astatus_color_2" class="control-label col-sm-3"> Yet Not Started<span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                            <input name="astatus_color_2" type="text" class="color" id="astatus_color_2" size="5" value="<?PHP echo $s_astatus_color_2?>" />
									  </div>
											
                                    </div>
									 
									<div class="form-group "  >
                                          <label for="astatus_color_3" class="control-label col-sm-3">Partial Approved <span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                            <input name="astatus_color_3" type="text" class="color" id="astatus_color_3" size="5" value="<?PHP echo $s_astatus_color_3?>" />
									  </div>
											
                                    </div>
									 
								   <div class="form-group">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit_AStatus" type="submit" value="Save">Save</button> 
                                          </div>
                                    </div>
								
                                  </form>
                            </div>
						  	 <?PHP  echo $report1 ?>
				    </div>
                      </section></div>
					  <div class="col-lg-6">
				  <section class="panel">
                           <div class="panel-info" id="f_status1">
                              <div class="panel-heading"> Open/Closed Status </div>
							</div>
							 
                          <div class="panel-body"> 					  
							  
						  <div class="form" id="f_status2">
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" action="#f_status2">
								  
								    <?PHP 
											  $sql='SELECT ostatus_color_1,ostatus_color_2,ostatus_color_3,ostatus_color_4 FROM t_project_setup WHERE id=1';
												$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
												$row=mysqli_fetch_array($result);
												$s_ostatus_color_1=$row['ostatus_color_1'];
												$s_ostatus_color_2=$row['ostatus_color_2'];
												$s_ostatus_color_3=$row['ostatus_color_3'];	
												$s_ostatus_color_4=$row['ostatus_color_4'];												
												
								   ?>
										  
								  <div class="form-group "  >
                                          <label for="ostatus_color_1" class="control-label col-sm-3">Open<span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                            <input name="ostatus_color_1" type="text" class="color" id="ostatus_color_1" size="5" value="<?PHP echo $s_ostatus_color_1?>" />
									</div>
											
                                    </div>
									<div class="form-group "  >
                                          <label for="ostatus_color_2" class="control-label col-sm-3"> Onhold<span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                            <input name="ostatus_color_2" type="text" class="color" id="ostatus_color_2" size="5" value="<?PHP echo $s_ostatus_color_2?>" />
									  </div>
											
                                    </div>
									 
									<div class="form-group "  >
                                          <label for="ostatus_color_3" class="control-label col-sm-3">Completed <span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                            <input name="ostatus_color_3" type="text" class="color" id="ostatus_color_3" size="5" value="<?PHP echo $s_ostatus_color_3?>" />
									  </div>
											
                                    </div>
									<div class="form-group "  >
                                          <label for="ostatus_color_4" class="control-label col-sm-3">Cancelled <span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                            <input name="ostatus_color_4" type="text" class="color" id="ostatus_color_4" size="5" value="<?PHP echo $s_ostatus_color_4?>" />
									  </div>
											
                                    </div> 
								   <div class="form-group">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit_OStatus" type="submit" value="Save">Save</button> 
                                          </div>
                                    </div>
								
                                  </form>
                            </div>
						  	 <?PHP  echo $report2 ?>
				    </div>
                      </section></div>
					  <div class="col-lg-6">
				  <section class="panel">
                           <div class="panel-info" id="f_status3">
                              <div class="panel-heading"> Priority </div>
							</div>
							 
                          <div class="panel-body"> 					  
							  
						  <div class="form" id="f_status3">
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" action="#f_status3">
								  
								    <?PHP 
											  $sql='SELECT pstatus_color_1,pstatus_color_2,pstatus_color_3 FROM t_project_setup WHERE id=1';
												$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
												$row=mysqli_fetch_array($result);
												$s_pstatus_color_1=$row['pstatus_color_1'];
												$s_pstatus_color_2=$row['pstatus_color_2'];
												$s_pstatus_color_3=$row['pstatus_color_3'];												
												
								   ?>
										  
								  <div class="form-group "  >
                                          <label for="pstatus_color_1" class="control-label col-sm-3">High<span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                            <input name="pstatus_color_1" type="text" class="color" id="pstatus_color_1" size="5" value="<?PHP echo $s_pstatus_color_1?>" />
											</div>
											
                                    </div>
									<div class="form-group "  >
                                          <label for="pstatus_color_2" class="control-label col-sm-3"> Medium<span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                            <input name="pstatus_color_2" type="text" class="color" id="pstatus_color_2" size="5" value="<?PHP echo $s_pstatus_color_2?>" />
									  </div>
											
                                    </div>
									 
									<div class="form-group "  >
                                          <label for="pstatus_color_3" class="control-label col-sm-3">Low<span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                            <input name="pstatus_color_3" type="text" class="color" id="pstatus_color_3" size="5" value="<?PHP echo $s_pstatus_color_3?>" />
											</div>
											
                                    </div>
									 
								   <div class="form-group">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit_PStatus" type="submit" value="Save">Save</button> 
                                          </div>
                                    </div>
								
                                  </form>
                            </div>
						  	 <?PHP  echo $report3 ?>
				    </div>
                      </section></div>
					  <div class="col-lg-6">
				  <section class="panel">
                           <div class="panel-info" id="f_status4">
                              <div class="panel-heading"> Day Status </div>
							</div>
							 
                          <div class="panel-body"> 					  
							  
						  <div class="form" id="f_status4">
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" action="#f_status4">
								  
								    <?PHP 
											  $sql='SELECT dstatus_color_1,dstatus_color_2,dstatus_color_3 FROM t_project_setup WHERE id=1';
												$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
												$row=mysqli_fetch_array($result);
												$s_dstatus_color_1=$row['dstatus_color_1'];
												$s_dstatus_color_2=$row['dstatus_color_2'];
												$s_dstatus_color_3=$row['dstatus_color_3'];												
												
								   ?>
										  
								  <div class="form-group "  >
                                          <label for="dstatus_color_1" class="control-label col-sm-3">Last Day<span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                            <input name="dstatus_color_1" type="text" class="color" id="dstatus_color_1" size="5" value="<?PHP echo $s_dstatus_color_1?>" />
											</div>
											
                                    </div>
									
									 
									<div class="form-group "  >
                                          <label for="dstatus_color_2" class="control-label col-sm-3">Remain Days<span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                            <input name="dstatus_color_2" type="text" class="color" id="dstatus_color_2" size="5" value="<?PHP echo $s_dstatus_color_2?>" />
											</div>
											
                                    </div>
									<div class="form-group "  >
                                          <label for="dstatus_color_3" class="control-label col-sm-3"> Over Due<span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                            <input name="dstatus_color_3" type="text" class="color" id="dstatus_color_3" size="5" value="<?PHP echo $s_dstatus_color_3?>" />
									  </div>
											
                                    </div>
									 
								   <div class="form-group">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit_DStatus" type="submit" value="Save">Save</button> 
                                          </div>
                                    </div>
								
                                  </form>
                            </div>
						  	 <?PHP  echo $report4 ?>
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
