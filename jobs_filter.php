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

if(sizeof($_POST['filter_confirm'])>0)
{
 
$update=$_POST['filter_confirm'];

foreach($update as $edit_row_id)
break;  
 

$sql_sel = "SELECT DISTINCT job_ref_no FROM job_post_tb WHERE del = 1 AND id='$edit_row_id' "; 
//echo $sql_sel;
$result_sel = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sel); 
$rows_sel=mysqli_fetch_array($result_sel);
$job_id =$rows_sel['job_ref_no']; 

$sql1="SELECT * FROM resumes_tb WHERE job_ref_no ='".$job_id."'";
//echo $sql1;
$result1=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql1);
while(($rows=mysqli_fetch_array($result1))!=false)

{
	$id=$rows['id'];
	$job_ref_no=$rows['job_ref_no'];
	$job_title=$rows['job_title'];
	$title=$rows['title'];
	$first_name=$rows['first_name'];
	$last_name=$rows['last_name'];
	$mobile=$rows['mobile'];
	$email_id=$rows['email_id'];
	$current_location=$rows['current_location'];
	$current_place=$rows['current_place'];
	$dob=$rows['dob'];
	$dob = date("Y-m-d",strtotime ($dob));
	
	$branch1=$rows['branch1'];
	$board1=$rows['board1'];
	$institution1=$rows['institution1'];
	$yop1=$rows['yop1'];
	$percentage1=$rows['percentage1'];
	$branch2=$rows['branch2'];
	$board2=$rows['board2'];
	$institution2=$rows['institution2'];
	$yop2=$rows['yop2'];
	$percentage2=$rows['percentage2'];
	$degree1=$rows['degree1'];
	$branch3=$rows['branch3'];
	$board3=$rows['board3'];
	$institution3=$rows['institution3'];
	$yop3=$rows['yop3'];
	$percentage3=$rows['percentage3'];
    $degree=$rows['degree'];
	$board4=$rows['board4'];
	$branch4=$rows['branch4'];
	$institution4=$rows['institution4'];
	$yop4=$rows['yop4'];
	$percentage4=$rows['percentage4'];
	$technical_skill=$rows['technical_skill'];
	$extra_curricular=$rows['extra_curricular'];
	$co_curricular=$rows['co_curricular'];
	$exp_year=$rows['exp_year'];
	$exp_description=$rows['exp_description'];
	$cover_letter=$rows['cover_letter'];
    $source=$rows['source'];
	

/*******************Get Filter key***************************/
$query_post="SELECT * FROM job_post_tb  where  del =1 AND job_ref_no = '".$job_ref_no."' " ;
//echo $query_post;
		$result_post=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_post);
		if($result_post)
		{
		$rows_post = mysqli_fetch_array($result_post);
		$job_qualification = $rows_post["job_qualification"];
		$job_skill = $rows_post["job_skill"];
		$job_percentage = $rows_post["percentage"];
		$max_skills = $rows_post["max_skills"];
		$job_cover_letter = $rows_post["job_cover_letter"];
		$job_cover_letter_content = $rows_post["job_cover_letter_content"];
		}
/*******************Percentage Calculation*********************/
$percents=$percentage3[1];
		if($percents=='.')
		{
		$percentage3=$percentage3*10;
		}
$percents1=$percentage4[1];
		if($percents1==".")
		{
		$percentage4=$percentage4*10;
		}
		if($percentage3<=0)
		{
		$precent= ($percentage1+$percentage2+$percentage4)/3;
		}
		else if($percentage4<=0)
		{
		$precent= ($percentage1+$percentage2+$percentage3)/3;
		}
		else if($percentage2<=0)
		{
		$precent= ($percentage1+$percentage3+$percentage4)/3;
		}
		else
		{
		$precent= ($percentage1+$percentage2+$percentage3+$percentage4)/4;
		}
		$percentage=round($precent);
/**************************Percentage Filter*********************/
if(($percentage <= $job_percentage)||($percentage == 0) )
{
$per_rank=0;
}else
{
$per_rank=1;
}

/***********************Last Name************************/	

$pos = strstr($first_name, ".");
if(strlen(trim($last_name)) >= 1  && ($pos=="") && (strlen(trim($first_name)) >= 3))
{

$name_rank=1;
}else{
$name_rank=0;}

/***********************Job Qualification************************/	
$job_rank=0;


$job_qualification_a=explode(",",trim($job_qualification));

$job_qualification_hverify=0;
for($i=0; $i<sizeof($job_qualification_a); $i++)        
{
$branch4 = strtolower($branch4);
$branch4 = trim($branch4);
$branch3 = strtolower($branch3);
$branch3 = trim($branch3);
$job_qualification_a[$i]=strtolower($job_qualification_a[$i]);
$job_qualification_a[$i]=trim($job_qualification_a[$i]);
if(strstr($branch4,$job_qualification_a[$i]))
{
	$job_qualification_hverify = $job_qualification_hverify+1;
	
}else if(strstr($branch3,$job_qualification_a[$i]))
{
   $job_qualification_hverify = $job_qualification_hverify+1;
}

}

if($job_qualification_hverify!=0)
{
$job_rank=1;
}else
{

$job_rank=0;
}
/***********************Technical Skill************************/	

$job_skill_a=explode(",",trim($job_skill));
$skill_rank=0;
$tech_skill_hverify=0;
for($i=0; $i<sizeof($job_skill_a); $i++)        
{
$technical_skill = strtolower($technical_skill);
$technical_skill = trim($technical_skill);
$job_skill_a[$i] = strtolower($job_skill_a[$i]);
$job_skill_a[$i]=trim($job_skill_a[$i]);
if(strstr($technical_skill,$job_skill_a[$i]))
{
	$tech_skill_hverify = $tech_skill_hverify+1;
	$technical_skill = str_replace($job_skill_a[$i],'', $technical_skill);
}


}


if($max_skills  <= $tech_skill_hverify)
{

$skill_rank=1;
}else if($tech_skill_hverify==0)
{
$skill_rank=0;
}
else
{
$skill_rank=0;
}

/***********************Cover Letter************************/
$cover_letter_hverify=0;
$cover_rank=1;
$cover_letter_a=explode(",",trim($job_cover_letter));
for($i=0; $i<sizeof($cover_letter_a); $i++)        
{
$cover_letter_a[$i]=trim($cover_letter_a[$i]);
if(stristr($cover_letter,$cover_letter_a[$i]))
{
	$cover_letter_hverify=$cover_letter_hverify+1;
}
}
if($cover_letter_hverify==0)
{
$cover_rank=1;
}
else
{
$cover_rank=0;
}


$cover_letter_hverify1=0;
if($cover_rank==1)
{
$cover_letter_a1=explode(",",trim($job_cover_letter_content));
for($i=0; $i<sizeof($cover_letter_a1); $i++)        
{
$cover_letter_a1[$i]=trim($cover_letter_a1[$i]);
if(stristr($cover_letter,$cover_letter_a1[$i]))
{
	$cover_letter_hverify1=$cover_letter_hverify1+1;
}
}
if($cover_letter_hverify1!=0)
{
$cover_rank=1;
}
else
{
$cover_rank=0;
}
}
$overall_rank=$per_rank+$name_rank+$job_rank+$skill_rank+$cover_rank;

/******************************UPDATE****************************************/

// UPDATE Rank in respective job id
$sql2='UPDATE resumes_tb SET 
filter_presentation="'.$name_rank.'",
filter_qualification="'.$job_rank.'",
filter_skills="'.$skill_rank.'",
filter_precentage="'.$per_rank.'",
filter_coverletter="'.$cover_rank.'",
filter_status="'.$overall_rank.'",
dtupdated = NOW() WHERE
id = "'.$id.'"';
 //echo $sql2;
$result2=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql2);
}

if($result2)
{
$report='<br><div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Filter Confirm','Successful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<br><div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Filter Confirm','Unsuccessful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

}
else if(sizeof($_POST['filter_temp'])>0)
{
$update=$_POST['filter_temp'];
foreach($update as $edit_row_id)
break;  
$sql_sel = "SELECT DISTINCT job_ref_no FROM job_post_tb WHERE del = 1 AND id='$edit_row_id' "; 
$result_sel = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sel); 
$rows_sel=mysqli_fetch_array($result_sel);
$job_id =$rows_sel['job_ref_no']; 
 
$sql1="SELECT * FROM resumes_temp_tb WHERE job_ref_no ='".$job_id."'";
$result1=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql1);
while(($rows=mysqli_fetch_array($result1))!=false)
{
	$id=$rows['confirm_code'];
	$job_ref_no=$rows['job_ref_no'];
	$job_title=$rows['job_title'];
	$title=$rows['title'];
	$first_name=$rows['first_name'];
	$last_name=$rows['last_name'];
	$mobile=$rows['mobile'];
	$email_id=$rows['email_id'];
	$current_location=$rows['current_location'];
	$current_place=$rows['current_place'];
	$dob=$rows['dob'];
	$dob = date("Y-m-d",strtotime ($dob));
	
	$branch1=$rows['branch1'];
	$board1=$rows['board1'];
	$institution1=$rows['institution1'];
	$yop1=$rows['yop1'];
	$percentage1=$rows['percentage1'];
	$branch2=$rows['branch2'];
	$board2=$rows['board2'];
	$institution2=$rows['institution2'];
	$yop2=$rows['yop2'];
	$percentage2=$rows['percentage2'];
	$degree1=$rows['degree1'];
	$branch3=$rows['branch3'];
	$board3=$rows['board3'];
	$institution3=$rows['institution3'];
	$yop3=$rows['yop3'];
	$percentage3=$rows['percentage3'];
    $degree=$rows['degree'];
	$board4=$rows['board4'];
	$branch4=$rows['branch4'];
	$institution4=$rows['institution4'];
	$yop4=$rows['yop4'];
	$percentage4=$rows['percentage4'];
	$technical_skill=$rows['technical_skill'];
	$extra_curricular=$rows['extra_curricular'];
	$co_curricular=$rows['co_curricular'];
	$exp_year=$rows['exp_year'];
	$exp_description=$rows['exp_description'];
	$cover_letter=$rows['cover_letter'];
    $source=$rows['source'];
	

/*******************Get Filter key***************************/
$query_post="SELECT * FROM job_post_tb  where  del =1 AND job_ref_no = '".$job_ref_no."' " ;
		$result_post=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_post);
		if($result_post)
		{
		$rows_post = mysqli_fetch_array($result_post);
		$job_qualification = $rows_post["job_qualification"];
		$job_skill = $rows_post["job_skill"];
		$job_percentage = $rows_post["percentage"];
		$max_skills = $rows_post["max_skills"];
		$job_cover_letter = $rows_post["job_cover_letter"];
		$job_cover_letter_content = $rows_post["job_cover_letter_content"];
		
/*******************Percentage Calculation*********************/
$percents=$percentage3[1];
		if($percents=='.')
		{
		$percentage3=$percentage3*10;
		}
$percents1=$percentage4[1];
		if($percents1==".")
		{
		$percentage4=$percentage4*10;
		}
		if($percentage3<=0)
		{
		$precent= ($percentage1+$percentage2+$percentage4)/3;
		}
		else if($percentage4<=0)
		{
		$precent= ($percentage1+$percentage2+$percentage3)/3;
		}
		else if($percentage2<=0)
		{
		$precent= ($percentage1+$percentage3+$percentage4)/3;
		}
		else
		{
		$precent= ($percentage1+$percentage2+$percentage3+$percentage4)/4;
		}
		$percentage=round($precent);
/**************************Percentage Filter*********************/
if(($percentage <= $job_percentage)||($percentage == 0) )
{
$per_rank=0;
}else
{
$per_rank=1;
}

/***********************Last Name************************/	

$pos = strstr($first_name, ".");
if(strlen(trim($last_name)) >= 1  && ($pos=="") && (strlen(trim($first_name)) >= 3))
{

$name_rank=1;
}else{
$name_rank=0;}

/***********************Job Qualification************************/	
$job_rank=0;


$job_qualification_a=explode(",",trim($job_qualification));

$job_qualification_hverify=0;
for($i=0; $i<sizeof($job_qualification_a); $i++)        
{
$branch4 = strtolower($branch4);
$branch4 = trim($branch4);
$branch3 = strtolower($branch3);
$branch3 = trim($branch3);
$job_qualification_a[$i]=strtolower($job_qualification_a[$i]);
$job_qualification_a[$i]=trim($job_qualification_a[$i]);
if(strstr($branch4,$job_qualification_a[$i]))
{
	$job_qualification_hverify = $job_qualification_hverify+1;
	
}else if(strstr($branch3,$job_qualification_a[$i]))
{
   $job_qualification_hverify = $job_qualification_hverify+1;
}

}

if($job_qualification_hverify!=0)
{
$job_rank=1;
}else
{

$job_rank=0;
}
/***********************Technical Skill************************/	

$job_skill_a=explode(",",trim($job_skill));
$skill_rank=0;
$tech_skill_hverify=0;
for($i=0; $i<sizeof($job_skill_a); $i++)        
{
$technical_skill = strtolower($technical_skill);
$technical_skill = trim($technical_skill);
$job_skill_a[$i] = strtolower($job_skill_a[$i]);
$job_skill_a[$i]=trim($job_skill_a[$i]);
if(strstr($technical_skill,$job_skill_a[$i]))
{
	$tech_skill_hverify = $tech_skill_hverify+1;
	$technical_skill = str_replace($job_skill_a[$i],'', $technical_skill);
	
}


}


if($max_skills  <= $tech_skill_hverify)
{

$skill_rank=1;
}
else if($tech_skill_hverify==0)
{
$skill_rank=0;
}
else
{
$skill_rank=0;
}

/***********************Cover Letter************************/
$cover_letter_hverify=0;
$cover_rank=1;
$cover_letter_a=explode(",",trim($job_cover_letter));
for($i=0; $i<sizeof($cover_letter_a); $i++)        
{
$cover_letter_a[$i]=trim($cover_letter_a[$i]);
if(stristr($cover_letter,$cover_letter_a[$i]))
{
	$cover_letter_hverify=$cover_letter_hverify+1;
}
}
if($cover_letter_hverify==0)
{
$cover_rank=1;
}
else
{
$cover_rank=0;
}


$cover_letter_hverify1=0;
if($cover_rank==1)
{
$cover_letter_a1=explode(",",trim($job_cover_letter_content));
for($i=0; $i<sizeof($cover_letter_a1); $i++)        
{
$cover_letter_a1[$i]=trim($cover_letter_a1[$i]);
if(stristr($cover_letter,$cover_letter_a1[$i]))
{
	$cover_letter_hverify1=$cover_letter_hverify1+1;
}
}
if($cover_letter_hverify1!=0)
{
$cover_rank=1;
}
else
{
$cover_rank=0;
}
}
$overall_rank=$per_rank+$name_rank+$job_rank+$skill_rank+$cover_rank;

/******************************UPDATE****************************************/

// UPDATE Rank in respective job id
	$sql2='UPDATE resumes_temp_tb SET 
filter_presentation="'.$name_rank.'",
filter_qualification="'.$job_rank.'",
filter_skills="'.$skill_rank.'",
filter_precentage="'.$per_rank.'",
filter_coverletter="'.$cover_rank.'",
filter_status="'.$overall_rank.'",
dtupdated = NOW() WHERE
confirm_code = "'.$id.'"';
//echo $sql2;
$result2=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql2);
}
}
if($result2)
{
$report='<br><div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Filter Temp','Successful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<br><div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Filter Tem','Unsuccessful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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
										
						  
										
										 $sql_section_region='SELECT * FROM  job_post_tb WHERE del=1 AND job_enable=1  '.$search_string.' ORDER BY job_enable ASC';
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
											
	  $sql_section='SELECT * FROM  job_post_tb WHERE del=1 AND job_enable=1  '.$search_string.' ORDER BY job_enable ASC LIMIT '.$start.','.$limit;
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
								<button class="btn btn-sm btn-primary"   name="filter_confirm[]"  value="'.$p_id.'" >Filter Confirm</button> 
								<button class="btn btn-sm btn-danger"   name="filter_temp[]"  value="'.$p_id.'" >Filter Temp</button> 
														  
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

   <?PHP  echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'].$basic_js_details_array['date_range'].$basic_js_details_array['advance'];  ?>
<script>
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
 
</script>
   
   



  </body>
</html>
