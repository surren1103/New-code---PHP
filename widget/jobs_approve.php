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
$update_type=$_POST['update_type']; 
$job_cover_letter=$_POST['job_cover_letter'];
$job_cover_letter_content=$_POST['job_cover_letter_content'];
$last_date=$_POST['last_date'];
$post_date=$_POST['post_date'];
$job_salary=$_POST['job_salary'];
$advertisement=$_POST['advertisement'];
$interview_type=$_POST['interview_type'];
$job_id=$_POST['job_id'];
$job_note=$_POST['job_note'];
$job_enable=$_POST['job_enable'];
$job_close=$_POST['job_close'];

$update_type=addslashes($update_type);
$job_cover_letter=addslashes($job_cover_letter);
$job_cover_letter_content=addslashes($job_cover_letter_content);
$job_salary=addslashes($job_salary);
$advertisement=addslashes($advertisement);

$interview_type=addslashes($interview_type);
$job_id=addslashes($job_id); 
$job_note=addslashes($job_note); 
if($post_date)
$post_date = date("Y-m-d",strtotime ($post_date));
if($last_date)
$last_date = date("Y-m-d",strtotime ($last_date)); 




if($update_type==0)
{
if($interview_type!='walkin')
{
$last_date='';
$post_date='';
$job_salary='';
$job_cover_letter='';
$job_cover_letter_content='';
} 

$sql_strings='';
if($job_enable=='3')
{
$sql_strings=" 
job_enable='$job_enable', 
";
}
else
{
$query_select="SELECT id FROM job_post_tb WHERE job_ref_no='".$job_id."'";
$result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_select); 
$count=mysqli_num_rows($result_select); 
if($count==0 && trim($job_id)!='')
{
$sql_strings="
job_ref_no='$job_id', 
job_enable='$job_enable', 
";
}
else
{
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Job ID already exists...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Approve','Unsuccessful',$job_ref_no,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
} 
$sql_query="Update job_post_tb SET 
$sql_strings
job_note='$job_note', 
recruitment_type='$interview_type', 

post_date='$post_date', 
last_date='$last_date', 
job_salary='$job_salary',  
job_cover_letter_content ='$job_cover_letter_content', 
job_cover_letter='$job_cover_letter', 
advertisement='$advertisement', 
updated_dt='$a_user_dt', 
updated_ip='$a_user_ip', 
updated_by='$a_username'
WHERE id='$edit_row_id' "; 
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}  
else if($update_type==1)
{
$sql_strings='';
if($job_close==1)
$sql_strings="job_enable='2', ";

$sql_query="Update job_post_tb SET    
$sql_strings

post_date='$post_date', 
last_date='$last_date', 
job_salary='$job_salary',  
job_cover_letter_content ='$job_cover_letter_content', 
job_cover_letter='$job_cover_letter', 
advertisement='$advertisement', 
updated_dt='$a_user_dt', 
updated_ip='$a_user_ip', 
updated_by='$a_username'
WHERE id='$edit_row_id' "; 
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
} 
if($result)
{
if($report=='')
{
$report='<br><div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
}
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
				 	 
					  
					  <?PHP  if($edit_row_id=='')
					  { ?> 
					<form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
					 <section class="panel">
                      <div class="panel-body"> 	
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
										   <?PHP
										
										if (ctype_alnum(str_replace(' ','',$_REQUEST['search'])) || ctype_alnum(str_replace(',','',$_REQUEST['search'])) || ctype_alnum(str_replace('-','',$_REQUEST['search'])) || ctype_alnum(str_replace('.','',$_REQUEST['search'])))
										{
										 
										  $search_string=" AND (job_ref_no LIKE '%".addslashes($_REQUEST['search'])."%'  OR job_title LIKE '%".addslashes($_REQUEST['search'])."%'  OR job_skill LIKE '%".addslashes($_REQUEST['search'])."%' OR created_by LIKE '%".addslashes($_REQUEST['search'])."%') ";
										  
										   $news_link_details="search=".addslashes($_REQUEST['search'])."&";
										}
										
				 
										
										 
										
										
	                                  ?>   
                                </div> 
                               </div>
					
							  </div></section>
							  
							  				  
                        
		<?PHP  
	  $limits=12;									
	  $sql_section='SELECT * FROM  job_post_tb WHERE del=1  '.$search_string.' ORDER BY job_enable ASC LIMIT 0,'.$limits;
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
			
                    echo ' 
									  <div class="col-sm-3 grid_box" id="'.$counter.'" > 
                              <section class="panel" > 
                                      <div class="panel-body  grid_box_body text-center"> 
                                            <h3 class="color-purple">'.$t_job_ref_no.'</h3>
                                            <h5><strong>'.stripslashes($job_title).'</strong></h5> 
											<p> by '.stripslashes($created_by).'</p> 
											<p><strong>'.$job_enable.'</strong></p>
                                      </div>
									   <div class="grid_box_footer text-center">   
									   <button class="btn btn-sm btn-primary" id="inline_save_'.$counter.'" name="update['.$counter.']"  value="'.$p_id.'" ><i class="icon-pencil"></i> Edit</button> 
                                  </div>
                              </section> 
                          </div>  ';
						   $counter++;
			}
			}else{
			echo '<section class="panel">
                      <div class="panel-body"> 	
					<div class="form-group ">
                       <div class="col-sm-6">No data available</p> </div> 
                               </div>
					
							  </div></section>';
			
			}
			?>
                    <div id="grid_loader" class="text-center" style="clear:both;"></div>       
                           
						   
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
					   $t_job_ref_no=$row_section['job_ref_no'];
					   $t_job_title=$row_section['job_title'];
					   $t_job_skill=$row_section['job_skill'];
					   $t_post_date=$row_section['post_date'];
					   $t_last_date=$row_section['last_date'];
					   $t_job_salary=$row_section['job_salary'];
					   $t_exp_year=$row_section['exp_year'];
					   $t_job_description=$row_section['job_description'];
					   $t_job_qualification=$row_section['job_qualification'];
					   $t_percentage=$row_section['percentage'];
					 
						
						$t_vacancy=$row_section['vacancy'];
						$t_max_skills=$row_section['max_skills'];
						$t_job_cover_letter_content=$row_section['job_cover_letter_content'];
						$t_job_cover_letter=$row_section['job_cover_letter'];
						$t_advertisement=$row_section['advertisement'];
						$t_job_skill_web=$row_section['job_skill_web'];
						$t_exp_year_web=$row_section['exp_year_web']; 
			            $t_job_enable=$row_section['job_enable']; 
						$t_recruitment_type=$row_section['recruitment_type']; 
					
						$t_job_note=$row_section['job_note']; 
					    $t_created_by=$row_section['created_by']; 
					   
					   $t_job_ref_no=stripslashes($t_job_ref_no);
					   $t_job_title=stripslashes($t_job_title);
					   $t_job_skill=stripslashes($t_job_skill); 
					   $t_job_salary=stripslashes($t_job_salary);
					   $t_exp_year=stripslashes($t_exp_year);
					   $t_job_description=stripslashes($t_job_description);
					   $t_job_qualification=stripslashes($t_job_qualification);
					   $t_percentage=stripslashes($t_percentage);
					 
					   $t_vacancy=stripslashes($t_vacancy);
					   $t_max_skills=stripslashes($t_max_skills);
					   $t_job_cover_letter_content=stripslashes($t_job_cover_letter_content);
					   $t_job_cover_letter=stripslashes($t_job_cover_letter);
					   $t_advertisement=stripslashes($t_advertisement);
					   $t_job_skill_web=stripslashes($t_job_skill_web);
					   $t_exp_year_web=stripslashes($t_exp_year_web); 
					   $t_job_note=stripslashes($t_job_note); 
					 
				 
					   if($t_post_date!='0000-00-00')
					   $t_post_date=date('d-m-Y',strtotime($t_post_date));
					   else
					   $t_post_date='';
					   if($t_last_date!='0000-00-00')
					   $t_last_date=date('d-m-Y',strtotime($t_last_date));
					   else
					   $t_last_date='';
					   $t_job_status=''; 
					   $d1=$d2=$d3=$d4='style="display:none;"'; 
					   $update_type='';
					   if($t_job_enable==1)
					   {
					   $t_job_status='Approved'; 
					   $d1='';
					   }
					   else if($t_job_enable==2)
					   {
					   $t_job_status='Closed';  
					   $d1='';
					   }
					   else if($t_job_enable==3)
					   {
					   $t_job_status='Rejected';  
					   $d2='';
					   }
					   $update_type=$t_job_enable;
				 
			 
					   $sql_section='SELECT job_ref_no FROM  job_post_tb WHERE del=1 AND job_ref_no!=""   ORDER BY (job_ref_no+0) DESC';
                       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	                   $row_section=mysqli_fetch_array($result_section); 
					   $last_job_ref_no=$row_section['job_ref_no'];
					   
					  
					  }
					  
					  
					  ?>
				    <section class="panel">
                      <div class="panel-body"> 	
				   <div class="form">
                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post"  enctype="multipart/form-data">
						 
								 <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.$_REQUEST['page'].'&search='.$_REQUEST['search'] ?>"   ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div> 
   <div class="panel-heading " style="border-bottom:1px solid #ccc; background-color: #D9EDF7;">
    <h4> <a data-toggle="collapse" data-parent="#accordion" href="#job_details" class="btn-block">  <i class="icon-plus pull-right"></i>   Job Details </a></h4>
	</div>
	<div class="panel-body">
	<div class="form-group panel-collapse collapse <?PHP if($t_job_status=='') echo 'in'; ?>" id="job_details">
	<table width="592" height="114" border="0" cellpadding="0" cellspacing="6" class="table"> 
    <tr>
      <td width="116" height="19">Created By</td>
      <td colspan="4"><?PHP echo $t_created_by ?></td>
    </tr>
    <tr>
      <td width="116" height="19">Job Title</td>
      <td colspan="4"><?PHP echo $t_job_title ?></td>
    </tr>
    <tr>
      <td height="19">Skills</td>
      <td width="150"><?PHP echo $t_job_skill_web ?></td>
      <td width="77">Vacancy</td>
      <td width="97"><?PHP echo $t_vacancy ?></td>
      <td width="116">&nbsp;</td>
    </tr>
    <tr>
      <td>Experience</td>
      <td><?PHP echo $t_exp_year_web ?></td>
      <td>&nbsp;</td>
      <td>&nbsp;</td>
      <td>&nbsp;</td>
    </tr>
    <tr>
      <td height="19">Description</td>
      <td colspan="4"><?PHP echo $t_job_description ?></td>
    </tr>
    <tr>
      <td colspan="5" class="title1"><h4>Job Details</h4></td>
    </tr>
    <tr>
      <td>Qualification</td>
      <td colspan="4"><?PHP echo $t_job_qualification ?></td>
    </tr>
    <tr>
      <td height="19">Skills</td>
      <td colspan="2"><?PHP echo $t_job_skill ?></td>
      <td>Max Skills </td>
      <td><?PHP echo $t_max_skills ?></td>
    </tr>
    <tr>

      <td>Percentage</td>
      <td><?PHP echo $t_percentage ?></td>
    </tr>
    <tr>
      <td>Experience </td>
      <td><?PHP echo $t_exp_year ?></td>
	  
      <td>&nbsp;</td>
      <td>&nbsp;</td>
      <td>&nbsp;</td>
    </tr>
    
  </table>

   </div>
   </div>
	  <h4>
	  HR Approval</h4>
	<div class="form-group "> <label  class="control-label col-sm-2">Approve <span class="text-danger" >*</span></label><div class="col-sm-5">
<?PHP	if($t_job_status) echo $t_job_status;
	else{ ?> <input name="job_enable" id="job_enable" type="radio" value="1"  onClick="call_approve()"> Approve <input name="job_enable" id="job_enable1" type="radio" value="3"  onClick="call_approve()"> Reject  <?PHP } ?></div>  </div>
	
	<div id="job_rejected" <?PHP echo $d2 ?>>
	<div class="form-group "> 
	<label for="job_note" class="control-label col-sm-2">Reason</label>
	<div class="col-sm-5">
	<?PHP if($t_job_status=='Rejected') echo $t_job_note; else {  ?>
	<textarea name="job_note"  id="job_note" class="form-control"   ><?PHP echo $t_job_note ?></textarea> <?PHP } ?> </div>  
	</div>
	</div>
	<?PHP if($t_job_status!='Rejected' && $t_job_status!='Closed') { ?>
	<div id="job_approved" <?PHP echo $d1 ?>>
	<div class="form-group "> 
	<label for="job_id" class="control-label col-sm-2">Job ID<span class="text-danger">*</span></label>
	<div class="col-sm-5">
	<?PHP if($t_job_status=='Approved') echo $t_job_ref_no; else {  ?>
	<input name="job_id" type="text" id="job_id" maxlength="155" class="form-control" required value="<?PHP echo $t_job_ref_no ?>" /><?PHP } ?></div>
	<div class="col-sm-3"><?PHP if($t_job_ref_no=='') echo "Last job ID: ".$last_job_ref_no; ?></div>  
	</div>
	<div class="form-group "> 
	<label for="interview_type" class="control-label col-sm-2">Interview Type<span class="text-danger">*</span> </label>
	<div class="col-sm-5">
	<?PHP if($t_job_status=='Approved') echo $t_recruitment_type; else {  ?>
	<select name="interview_type" id="interview_type" class="form-control" onChange="call_interview_type()" required>
	  <option value="">Select</option>
	  <option value="oncampus" <?PHP if($t_recruitment_type=='oncampus') echo 'selected'; ?>>On Campus</option>
	  <option value="offcampus" <?PHP if($t_recruitment_type=='offcampus') echo 'selected'; ?>>Off Campus</option>
	  <option value="walkin" <?PHP if($t_recruitment_type=='walkin') echo 'selected'; ?>>Walkin</option>
      </select> <?PHP } ?></div>  
	</div>
    <div id="job_type_details"  <?PHP if($t_recruitment_type=='') echo $d3 ?>>
	
	<div class="form-group "> 
	<label for="advertisement" class="control-label col-sm-2">Description</label>
	<div class="col-sm-5"><textarea name="advertisement" id="advertisement" class="form-control"   ><?PHP echo $t_advertisement ?></textarea></div>  
	</div>
	<div id="job_walkin"  <?PHP if($t_recruitment_type!='walkin') echo $d4 ?>>
	<h4>Web Site Content</h4>
	<div class="form-group "> 
	<label for="job_salary" class="control-label col-sm-2">Salary</label>
	<div class="col-sm-5"><input name="job_salary" type="text" id="job_salary"  maxlength="500" class="form-control" required value="<?PHP echo $t_job_salary ?>"  /></div>  
	</div>
	<div class="form-group "> 
	<label for="page_title" class="control-label col-sm-2">Post Date<span class="text-danger">*</span> </label>
	<div class="col-sm-3"><input name="post_date" type="text" id="post_date" maxlength="10" class="form-control job_datepicker" required value="<?PHP echo $t_post_date ?>" />  </div> 
	<label for="page_title" class="control-label col-sm-2">End Date<span class="text-danger">*</span></label>
	<div class="col-sm-3"><input name="last_date" type="text" id="last_date"  maxlength="10" class="form-control job_datepicker" required value="<?PHP echo $t_last_date ?>" /> </div>   
	</div>	
	<div class="form-group "> 
	<label for="page_title" class="control-label col-sm-2">Cover Letter Include</label>
	<div class="col-sm-5"><textarea name="job_cover_letter_content" cols="50" rows="3" id="job_cover_letter_content" class="form-control"   ><?PHP echo $t_job_cover_letter_content ?></textarea></div>  
	</div>
	<div class="form-group "> 
	<label for="page_title" class="control-label col-sm-2">Cover Letter Exclude</label>
	<div class="col-sm-5"><textarea name="job_cover_letter" cols="50" rows="3" id="job_qualification3" class="form-control"   ><?PHP echo $t_job_cover_letter ?></textarea></div>  
	</div>	
	</div>		
	</div>	
	<?PHP	if($t_job_status=='Approved')
	{ ?>
	<div class="form-group "> <label  class="control-label col-sm-2">Close</label><div class="col-sm-5">
 <input name="job_close" id="job_close" type="checkbox" value="1"  > Yes  </div>  </div> 
  <?PHP } ?>
	
				  
    </div> 
    <div class="form-group"  id="f_status">
	  <div class="col-sm-offset-2 col-sm-10"><br>

	  <button class="btn btn-danger" name="Submit" type="submit" value="Save">Save</button>
	  <input type="hidden" name="edit_row_id" value="<?PHP  echo $edit_row_id ?>" />
	  <input type="hidden" name="update_type" value="<?PHP  echo $update_type ?>" /> 
	  </div>
  </div>
   <?PHP }
    else if($t_job_status=='Closed'){
	?> 
	<div id="job_approved" >
	<div class="form-group "> 
	<label for="job_id" class="control-label col-sm-2">Job ID<span class="text-danger">*</span></label>
	<div class="col-sm-5">
	<?PHP echo $t_job_ref_no;?>
	</div> 
	</div>
	<div class="form-group "> 
	<label for="interview_type" class="control-label col-sm-2">Interview Type<span class="text-danger">*</span> </label>
	<div class="col-sm-5">
	<?PHP  echo $t_recruitment_type;  ?></div>  
	</div>
    <div id="job_type_details">
	
	<div class="form-group "> 
	<label for="advertisement" class="control-label col-sm-2">Description</label>
	<div class="col-sm-5"><?PHP echo $t_advertisement ?></div>  
	</div>
	 <?PHP if($t_recruitment_type=='walkin')  { ?>
	<div id="job_walkin" >
	<h4>Web Site Content</h4>
	<div class="form-group "> 
	<label for="job_salary" class="control-label col-sm-2">Salary</label>
	<div class="col-sm-5"><?PHP echo $t_job_salary ?></div>  
	</div>
	<div class="form-group "> 
	<label for="page_title" class="control-label col-sm-2">Post Date<span class="text-danger">*</span> </label>
	<div class="col-sm-3"><?PHP echo $t_post_date ?></div> 
	<label for="page_title" class="control-label col-sm-2">End Date<span class="text-danger">*</span></label>
	<div class="col-sm-3"><?PHP echo $t_last_date ?> </div>   
	</div>	
	<div class="form-group "> 
	<label for="page_title" class="control-label col-sm-2">Cover Letter Include</label>
	<div class="col-sm-5"><?PHP echo $t_job_cover_letter_content ?></div>  
	</div>
	<div class="form-group "> 
	<label for="page_title" class="control-label col-sm-2">Cover Letter Exclude</label>
	<div class="col-sm-5"><?PHP echo $t_job_cover_letter ?></div>  
	</div>	
	</div>	
	<?PHP } ?>	
	</div>	
 
	<div class="form-group "> <label  class="control-label col-sm-2">Close</label><div class="col-sm-5">
  Yes  </div>  </div> 
 
	
				  
    </div> 
 
   
   
	<?PHP
	} ?>
  <?PHP echo $report ?>
								
 
							
							 
									  <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.$_REQUEST['page'].'&search='.$_REQUEST['search'] ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>
								
                                  </form>
                              </div>
							  </div>	 
                  </section>
							   <?PHP  } ?>
						
                  </div>
                
				  </aside>   
							  
              </div>
			  
			  
            
          </section>
      </section>
      <!--main content end-->
  </section>

 
     </section>

   <?PHP  echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'].$basic_js_details_array['date_range'].$basic_js_details_array['advance'];  ?>
<script>
  <?PHP  if($edit_row_id=='')
  { ?> 
  var scrollLoadingID=0;	
  $(document).ready(function(){
			
		function last_msg_funtion() 
		{ 
		var ID=$(".grid_box:last").attr("id");
		if(ID && scrollLoadingID!=ID)
		{ 
		scrollLoadingID=ID;  
		if(ID%<?PHP echo ($limits-1) ?>==0)
		$('#grid_loader').html('<img src="img/loading.gif" width="25">');
		$.ajax({
		type:"GET",
		url:"jobs_approve_more.php?id="+ID+"&limit=<?PHP echo $limits ?>&flag=1<?PHP echo $news_link_details ?>",
		cache:false,
		success:function(rsponse)
			{			
			 $(".grid_box:last").after(rsponse);
			 $('#grid_loader').empty();	
			}
		});
		}
	
		
		};  
		
 

if(window.addEventListener){
    window.addEventListener('scroll',scroll)
}else if(window.attachEvent){
    window.attachEvent('onscroll',scroll);
}

function scroll(ev){
    var st = Math.max(document.documentElement.scrollTop,document.body.scrollTop);  
    if((!st) || ((st+document.documentElement.clientHeight)>=document.documentElement.scrollHeight )) 
    return true;
    else
	last_msg_funtion(); 
} 
		
	});
  
  <?PHP } else { ?>
 $(document).ready(function() {  
$('.job_datepicker').datepicker({startDate: "01-01-1940",   format: "dd-mm-yyyy", autoclose: true });
 });
 function call_approve()
 {
 $('#job_rejected').css("display","none");
 $('#job_approved').css("display","none"); 
 if(document.getElementById('job_enable').checked==true)
 $('#job_approved').css("display","block");
 else if(document.getElementById('job_enable1').checked==true)
 $('#job_rejected').css("display","block");
 }
 function call_interview_type()
 {
 $('#job_type_details').css("display","none");
 $('#job_walkin').css("display","none"); 
 var interview_type=$('#interview_type').val();
 if(interview_type!='')
 $('#job_type_details').css("display","block");
 if(interview_type=='walkin')
 $('#job_walkin').css("display","block"); 
 }

	<?PHP }  ?>				  
</script>
   
   



  </body>
</html>
