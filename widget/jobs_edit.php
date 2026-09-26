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
$edit_row_id=$_POST['edit_row_id'];
$vacancy=$_POST['vacancy'];
$job_title=$_POST['job_title'];
$job_skill=$_POST['job_skill'];
$exp_year_web=$_POST['exp_year_web'];
$job_skill_web=$_POST['job_skill_web'];
$exp_year=$_POST['exp_year'];
$job_description=$_POST['job_description']; 
$job_qualification=$_POST['job_qualification'];
$percentage=$_POST['percentage'];
$location=$_POST['location'];
$max_skills=$_POST['max_skills'];

$job_for_temp=$_POST['job_for']; 
$job_details=$_POST['job_details']; 
$job_for=implode(',',$job_for_temp);
$job_for=addslashes($job_for);
$job_details=addslashes($job_details);

 
$vacancy=addslashes($vacancy);
$job_title=addslashes($job_title);
$job_skill=addslashes($job_skill);
$exp_year_web=addslashes($exp_year_web);
$job_skill_web=addslashes($job_skill_web);
$exp_year=addslashes($exp_year);
$job_description=addslashes($job_description);
$job_qualification=addslashes($job_qualification);

$percentage=addslashes($percentage);
$location=addslashes($location);
$max_skills=addslashes($max_skills);



$sql_query="Update job_post_tb SET
job_title='$job_title', 
job_skill='$job_skill',  
exp_year='$exp_year', 
job_description='$job_description', 
job_qualification='$job_qualification', 
percentage='$percentage', 
location='$location', 
vacancy='$vacancy', 
max_skills='$max_skills', 
job_skill_web='$job_skill_web', 
exp_year_web='$exp_year_web',
updated_dt='$a_user_dt', 
updated_ip='$a_user_ip', 
updated_by='$a_username'
WHERE id='$edit_row_id' "; 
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
else if(sizeof($_POST['reopen'])>0)
{
$update=$_POST['reopen'];
foreach($update as $reopen_id)
{
$sql="INSERT INTO job_post_tb (job_title, job_type, job_sub_type, job_skill, exp_year, job_description, job_qualification, percentage, location, vacancy, max_skills, job_skill_web, exp_year_web,  created_dt, created_ip, created_by) SELECT job_title, job_type, job_sub_type, job_skill, exp_year, job_description, job_qualification, percentage, location, vacancy, max_skills, job_skill_web, exp_year_web, '$a_user_dt', '$a_username', '$a_user_ip'  FROM job_post_tb WHERE  id='$reopen_id'"; 
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
if($result)
{
$report='<br><div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Reopen','Successful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<br><div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Reopen','Unsuccessful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
break;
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
	<?PHP  echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['date_range'].$basic_style_details_array['drop_down']; ?>
    <!-- HTML5 shim and Respond.js IE8 support of HTML5 tooltipss and media queries -->
    <!--[if lt IE 9]>
      <script src="js/html5shiv.js"></script>
      <script src="js/respond.min.js"></script>
    <![endif]-->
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
					<form class="cmxform form-horizontal tasi-form" id="signupForm" method="post">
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
										 
										  $search_string=" AND (job_title LIKE '%".addslashes($_REQUEST['search'])."%'  OR job_skill LIKE '%".addslashes($_REQUEST['search'])."%') ";
										  
										   $news_link_details="search=".addslashes($_REQUEST['search'])."&";
										}
										
							if(mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id from web_account_postion where position='1' AND del=1 AND member_id='$a_username'"))==0)
							$search_string.=" AND created_by='$a_username' ";
										
										
										
										 
										
										 $sql_section_region='SELECT * FROM  job_post_tb WHERE del=1  '.$search_string.' ORDER BY job_enable ASC';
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
							    <th>Request ID </th>	
								 <th>Job ID </th>	
                                <th>Title </th>	
								<th class="hidden-phone">Status </th>		 					
                                <th></th>
                              
                              </tr>
                            </thead>
                            <tbody>
		<?PHP  
											
	  $sql_section='SELECT * FROM  job_post_tb WHERE del=1  '.$search_string.' ORDER BY job_enable ASC LIMIT '.$start.','.$limit;
	 // echo $sql_section;
      $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	   $row_count= mysqli_num_rows($result_section);
	  $counter=0;
	   
	  $priority_array=array('Low','Medium','High');
	  if($row_count>0){
	  while(($row_section=mysqli_fetch_array($result_section))!=false)
	   {			
			$p_id=$row_section['id']; 
			$job_title=$row_section['job_title']; 
			$job_enable=$row_section['job_enable']; 
			$job_ref_no=$row_section['job_ref_no']; 
			$deleted_option='';
			$job_reopen='';
			if($job_enable==1)
			$job_enable='Process';
			else if($job_enable==2)
			{
			$job_enable='Closed';
			$job_reopen='<button class="btn btn-sm btn-info" id="reopen_'.$counter.'" name="reopen['.$counter.']"  value="'.$p_id.'" ><i class="icon-loop"></i> Reopen</button>';
			}
			else if($job_enable==3)
			$job_enable='Rejected';
			else
			{
			$job_enable='Pending';
			$deleted_option='<a class="btn btn-sm btn-danger padding_8"  id="inline_delete_'.$counter.'" data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$p_id.'\'"><i class="icon-trash "></i></a>	';
			}
			
				 
		
                    echo '<tr class="odd gradeX"> 
					            <td>APJ'.str_pad($p_id,3,'0',STR_PAD_LEFT).'</td>
								<td>'.stripslashes($job_ref_no).'</td>                
                                <td>'.stripslashes($job_title).'</td> 
								 <td class="hidden-phone">'.$job_enable.'</td>                                
                                <td nowrap>								
								
								<button class="btn btn-sm btn-primary" id="inline_save_'.$counter.'" name="update['.$counter.']"  value="'.$p_id.'" ><i class="icon-pencil"></i></button>
								'.$job_reopen.$deleted_option.'
														  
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
					  
					   $sql_section='SELECT * FROM  job_post_tb WHERE del=1 AND id="'.$edit_row_id.'"  ORDER BY id ASC';
                       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	                   $row_section=mysqli_fetch_array($result_section); 
					   $t_job_title=$row_section['job_title'];
					   $t_job_skill=$row_section['job_skill'];  
					   $t_exp_year=$row_section['exp_year'];
					   $t_job_description=$row_section['job_description'];
					   $t_job_qualification=$row_section['job_qualification'];
					   $t_percentage=$row_section['percentage'];
					   $t_location=$row_section['location'];
						
						$t_vacancy=$row_section['vacancy'];
						$t_max_skills=$row_section['max_skills']; 
						$t_job_skill_web=$row_section['job_skill_web'];
						$t_exp_year_web=$row_section['exp_year_web']; 
						$job_enable=$row_section['job_enable']; 
						$temp_job_type=$row_section['job_type']; 
						$t_job_sub_type=$row_section['job_sub_type']; 
			 
					   
					    $temp_job_type=stripslashes($temp_job_type);
						$t_job_type=explode(',',$temp_job_type);
						$t_job_sub_type=stripslashes($t_job_sub_type); 
					   $t_job_title=stripslashes($t_job_title);
					   $t_job_skill=stripslashes($t_job_skill);  
					   $t_exp_year=stripslashes($t_exp_year);
					   $t_job_description=stripslashes($t_job_description);
					   $t_job_qualification=stripslashes($t_job_qualification);
					   $t_percentage=stripslashes($t_percentage);
					   $t_location=stripslashes($t_location);
					   $t_vacancy=stripslashes($t_vacancy);
					   $t_max_skills=stripslashes($t_max_skills); 
					   $t_job_skill_web=stripslashes($t_job_skill_web);
					   $t_exp_year_web=stripslashes($t_exp_year_web); 
					   
				 
			 
					   
					  
					  }
					  
					  
					  ?>
				   
				   <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post"  enctype="multipart/form-data">
								 <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.$_REQUEST['page'].'&search='.$_REQUEST['search'] ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>
								  
							<?PHP	if($job_enable==0){  ?>
						
<div class="form-group ">
 <label for="username" class="control-label col-sm-2">Request ID </label>
 <div class="col-sm-5"><?PHP echo 'APJ'.str_pad($edit_row_id,3,'0',STR_PAD_LEFT); ?></div>
</div>
	
	<div class="form-group ">
 <label for="username" class="control-label col-sm-2">Job for <span class="text-danger">*</span> </label>
 <div class="col-sm-2 no-padding-right">
 <input type="checkbox" name="job_for[]" value="Product" required <?PHP if(in_array('Product',$t_job_type)==true) echo "checked"; ?>> Teaching 
 <input type="checkbox" name="job_for[]" value="Project" required <?PHP if(in_array('Project',$t_job_type)==true) echo "checked"; ?>> Non-Teaching</div>
 <div class="col-sm-3"><input name="job_details" type="text" id="job_details"   class="form-control" required value="<?PHP echo $t_job_sub_type ?>" /></div>
</div>


 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Job Title <span class="text-danger">*</span> </label>
 <div class="col-sm-5"><input name="job_title" type="text" id="job_title" maxlength="155" class="form-control" required value="<?PHP echo $t_job_title ?>" /></div>
</div>
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Skills Required<span class="text-danger">*</span></label>
 <div class="col-sm-5"><input name="job_skill_web" type="text" id="job_skill_web" maxlength="250" class="form-control" required value="<?PHP echo $t_job_skill_web ?>" /></div>
      </div>
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Open Positions<span class="text-danger">*</span></label>
 <div class="col-sm-1 no-padding-right"><input name="vacancy" type="text" id="vacancy" maxlength="5" onKeyUp="validatephone(this)" class="form-control" required value="<?PHP echo $t_vacancy ?>" /></div>
  </div>
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Experience<span class="text-danger">*</span> </label>
 <div class="col-sm-1 no-padding-right"><input name="exp_year_web" type="text" id="exp_year_web" maxlength="10"  class="form-control" required value="<?PHP echo $t_exp_year_web ?>" /></div>
 <div class="col-sm-1">(months)</div> 
    </div>
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Job Description<span class="text-danger">*</span></label>
 <div class="col-sm-8"><textarea name="job_description" id="elm2" class="form-control" required ><?PHP echo $t_job_description ?></textarea></div>
    </div> 
<h4>Filter Key Words </h4> 
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Qualification<span class="text-danger">*</span></label>
 <div class="col-sm-5"><textarea name="job_qualification" id="job_qualification" class="form-control"  required ><?PHP echo $t_job_qualification ?></textarea></div>
    </div>
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Skills<span class="text-danger">*</span></label>
 <div class="col-sm-5"><input name="job_skill" type="text" id="job_skill"  maxlength="250" class="form-control" required value="<?PHP echo $t_job_skill ?>"  /></div> 
    </div>
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Minimum No. of Skills Required<span class="text-danger">*</span> </label>
 <div class="col-sm-1 no-padding-right"><input name="max_skills" type="text" id="max_skills" maxlength="8" onKeyUp="validatephone(this)" class="form-control" required value="<?PHP echo $t_max_skills ?>" /></div> 
    </div>
	
 
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Location<span class="text-danger">*</span></label>
 <div class="col-sm-5"><input name="location" type="text" id="location"  maxlength="500" class="form-control" required value="<?PHP echo $t_location ?>"  /></div> 
    </div>
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Percentage<span class="text-danger">*</span> </label>
 <div class="col-sm-1 no-padding-right"><input name="percentage" type="text" id="percentage" maxlength="8" onKeyUp="validatephone(this)" class="form-control" required value="<?PHP echo $t_percentage ?>" /></div> 
    </div>
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Experience<span class="text-danger">*</span> </label>
 <div class="col-sm-1 no-padding-right"><input name="exp_year" type="text" id="exp_year" maxlength="10" onKeyUp="validatephone(this)" class="form-control" required value="<?PHP echo $t_exp_year ?>" /></div>
 <div class="col-sm-1">(months)</div> 
    </div>
<div class="form-group"  id="f_status">
     <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Save">Save</button>
                                             
											  <input type="hidden" name="edit_row_id" value="<?PHP  echo $edit_row_id ?>" />  
											    </div>
            </div>
  
                            <?PHP } else { ?>
	
	<div class="form-group ">
 <label for="username" class="control-label col-sm-2">Request ID </label>
 <div class="col-sm-5"><?PHP echo 'APJ'.str_pad($edit_row_id,3,'0',STR_PAD_LEFT); ?></div>
</div>
						
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Job for </label>
 <div class="col-sm-5"><?PHP echo implode(',',$t_job_type); if($t_job_sub_type) echo " ($t_job_sub_type)"; ?></div>
</div>
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Job Title </label>
 <div class="col-sm-5"><?PHP echo $t_job_title ?></div>
</div>
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Skills Required </label>
 <div class="col-sm-5"><?PHP echo $t_job_skill_web ?></div>
      </div>
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Open Positions </label>
 <div class="col-sm-1 no-padding-right"><?PHP echo $t_vacancy ?></div>
  </div>
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Experience </label>
 <div class="col-sm-5 no-padding-right"><?PHP echo $t_exp_year_web ?> (months)</div> 
    </div>
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Job Description </label>
 <div class="col-sm-8"><?PHP echo $t_job_description ?></div>
    </div> 
<h4>Filter Key Words </h4> 
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Qualification </label>
 <div class="col-sm-5"><?PHP echo $t_job_qualification ?></div>
    </div>
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Skills </label>
 <div class="col-sm-5"><?PHP echo $t_job_skill ?></div> 
    </div>
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Minimum No. of Skills Required </label>
 <div class="col-sm-1 no-padding-right"><?PHP echo $t_max_skills ?></div> 
    </div>
	
 
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Location </label>
 <div class="col-sm-5"><?PHP echo $t_location ?></div> 
    </div>
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Percentage </label>
 <div class="col-sm-1 no-padding-right"><?PHP echo $t_percentage ?> 
</div> 
    </div>
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Experience </label>
 <div class="col-sm-5 no-padding-right"><?PHP echo $t_exp_year ?> (months)</div> 
    </div>
							
							<?PHP } ?>
									  <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.$_REQUEST['page'].'&search='.$_REQUEST['search'] ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>
								
                                  </form>
                              </div>
							   <?PHP  } echo $report ?>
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

   <?PHP  echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'].$basic_js_details_array['date_range'].$basic_js_details_array['text_editor'].$basic_js_details_array['advance'];  ?>
<script>
 $(document).ready(function() {  
$('.job_datepicker').datepicker({startDate: "01-01-1940",   format: "dd-mm-yyyy", autoclose: true });
 });
</script>
   
   



  </body>
</html>
