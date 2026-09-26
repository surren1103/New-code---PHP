<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php'); 
if($_SERVER['REQUEST_METHOD']=='POST')
{
$button = $_POST['button'];
if($button=="Delete")
{ 
$id=$_POST['id'];
if(is_numeric($id))
{
$sql3='UPDATE resumes_tb SET  del = "0", dtupdated = "'.$a_user_dt.'" where id ="'.$_POST['id'].'"'; 
$result3=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql3);
}
if($result3)
{
$report='<br><div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are deleted...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Delete','Successful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
}

 
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
 
 

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP  echo $basic_style_details_array['basic']; ?>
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
						  <div class="form">	
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
								  <div class="form-group ">
                       <div class="col-sm-9">
					   <label class="control-label col-sm-1" for="find">Search</label>
					    <div class="col-sm-3">
								<input type="text" name="find"    id="find" class="form-control phone-control" value="<?PHP echo $_REQUEST['find'] ?>"/> 
						 </div><div class="col-sm-3">
						 <select name="field" id="field" class="form-control phone-control">
			  					<option value="all_field">--All--</option>
								<?PHP
								$field_array=array("first_name" => "FirstName", "last_name" => "LastName", "mobile" => "Mobile", "email_id" => "EmailId", "current_location" => "Location", "current_place" => "Place", "dtcreated" => "PostedOn", "dob" => "DOB Year", "branch4" => "Branch", "institution4" => "College", "technical_skill" => "Technical Skills", "extra_curricular" => "Certification", "co_curricular" => "Others", "exp_year" => "Experience", "cover_letter" => "Cover Letter", "filter_status" => "Rank", "del" => "Repeated", "first_post" => "First Posted");
								foreach($field_array as $key => $value)
								{
								 
											if($_REQUEST['field']==$key)
											 echo"<option value='$key' selected>$value</option>";
											else
											 echo"<option value='$key'>$value</option>";	
								}
								?> 
						  </select></div><div class="col-sm-3"><select name="job_ref_no" id="job_ref_no" class="form-control phone-control" >
                          <option value="show_all">--All--</option>
                          <?PHP
						  
 
	$job_title_div='';		
	$sql_sel = "SELECT DISTINCT job_ref_no FROM resumes_tb ORDER BY job_ref_no+0 ASC";
	//echo $sql;
	$result_sel = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sel);
 
	while (($rows_sel=mysqli_fetch_array($result_sel))!=false)
	{ 
	 $job_ref_no =$rows_sel['job_ref_no'];
	 $job_title='';
	 if(ctype_alnum($job_ref_no))
	 {
	 $sqlt = "SELECT job_title FROM job_post_tb WHERE del = 1 AND job_ref_no='$job_ref_no' "; 
 	 $resultt = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sqlt); 
	 $rowst=mysqli_fetch_array($resultt);
	 $job_title =$rowst['job_title']; 
	 if($job_title)
	 $job_title=' - ' .stripslashes($job_title);
	 }
		
		
	if($_REQUEST['job_ref_no']==$job_ref_no)
	{
	 echo"<option value='$job_ref_no' selected>$job_ref_no $job_title</option>";
	 $job_title_div=substr($job_title,3);
	 }
	else
	 echo"<option value='$job_ref_no'>$job_ref_no</option>";		
		}?>
            </select></div>
										   <div class="col-sm-1">
										   
										   <button class="btn  btn-info phone-control"   title="Search" id="searchbtn" name="searchbtn"  value="Search" >&nbsp;<i class="icon-search"></i>&nbsp;</button>  
										   
										   </div> 	
										                                     
                                          </div>
										  
										   <div  class="col-sm-3">
										   <ul class="pagination pagination-sm pull-right">
										   <?PHP
										
										if (ctype_alnum(str_replace(' ','',$_REQUEST['field'])) || ctype_alnum(str_replace('_','',$_REQUEST['field'])))
										{
										   $news_link_details.="field=".urlencode($_REQUEST['field'])."&";
										}
										if($_REQUEST['find'])
										{
										  $news_link_details.="find=".urlencode($_REQUEST['find'])."&";
										}
										if($_REQUEST['job_ref_no'])
										{
										  $news_link_details.="job_ref_no=".urlencode($_REQUEST['job_ref_no'])."&";
										}
										
										
										
$job_ref_no = $_REQUEST['job_ref_no'];
$find = $_REQUEST['find'];
$field = $_REQUEST['field']; 
// We preform a bit of filtering
$find = strtoupper($find);
$find = strip_tags($find);
$find = trim ($find); 
$find = addslashes($find);
$find = addslashes($find);
$find = addslashes($find); 
if ($field !='' && $find !='' )
{ 
if(($field == 'dtcreated')||($field == 'dtposted'))
{$find_date= date("Y-m-d",strtotime($find));

$addText_field=" and upper($field)  LIKE '$find_date%' ";
	
}

else if(($field=='exp_year')||($field=='filter_status')){
$addText_field=" and upper($field)  = '$find' ";
}
else if($field=='del')
{	
	$addText_field=" and del  = '2' ";
}
else if($field=='first_post')
{	
	$addText_field=" and del  = '1' ";
}
else if($field=='all_field'){
$addText_field=" and ((job_ref_no LIKE '%$find%')OR(job_title LIKE '%$find%')OR(title LIKE '%$find%')OR(first_name LIKE '%$find%')OR(last_name LIKE '%$find%')OR(mobile LIKE '%$find%')OR(email_id LIKE '%$find%')OR(current_location LIKE '%$find%')OR(current_place LIKE '%$find%')OR(dob LIKE '%$find%')OR(branch1 LIKE '%$find%')OR(board1 LIKE '%$find%')OR(institution1 LIKE '%$find%')OR(yop1 = '%$find%')OR(percentage1 LIKE '%$find%')OR(branch2 LIKE '%$find%')OR(board2 LIKE '%$find%')OR(institution2 LIKE '%$find%')OR(yop2 = '%$find%')OR(percentage2 LIKE '%$find%')OR(degree1 LIKE '%$find%')OR(branch3 LIKE '%$find%')OR(board3 LIKE '%$find%')OR(institution3 LIKE '%$find%')OR(yop3 = '%$find%')OR(percentage3 LIKE '%$find%')OR(degree LIKE '%$find%')OR(board4 LIKE '%$find%')OR(branch4 LIKE '%$find%')OR(institution4 LIKE '%$find%')OR(yop4 = '%$find%')OR(percentage4 LIKE '%$find%')OR(technical_skill LIKE '%$find%')OR(extra_curricular LIKE '%$find%')OR(co_curricular LIKE '%$find%')OR(exp_year = '%$find%')OR(exp_description LIKE '%$find%')OR(cover_letter LIKE '%$find%')OR(source LIKE '%$find%')OR(filter_status = '%$find%')) ";
}

else{
$addText_field=" and upper($field)  LIKE '%$find%' ";
}

}else {
	$addText_field=" ";
}	
	
//Now we search for our search term, in the field the user specified
 $job_id_div='';
	
if ($job_ref_no !='show_all')
{ 
	$addText_job_ref_no=" and job_ref_no = '$job_ref_no'  ";

	$job_id_div=$job_ref_no;

}else {
	$addText_job_ref_no=" ";
	
  
}	

										 
										
										 $sql_section_region='SELECT id FROM  resumes_tb WHERE (del=1 OR del=2)  '.$addText_job_ref_no.' '.$addText_field.' ORDER BY filter_status DESC';
										   $total_pages=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region));
										  $limit=50;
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
							   
							   <div class="form-group ">
							   <?PHP echo $report ?>
							    <div class="col-sm-9">
							     <div class="panel-group" id="accordion">
								 
								 <?PHP
								 
	$sql_section='SELECT * FROM  resumes_tb WHERE (del=1 OR del=2)  '.$addText_job_ref_no.' '.$addText_field.' ORDER BY filter_status DESC LIMIT '.$start.','.$limit;
	$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	$row_count= mysqli_num_rows($result_section);
	$counter=0; 
	$repeated_count=0;
	$tele_interview=0;
	   
	  $priority_array=array('Low','Medium','High');
	  if($row_count>0){
	  
 
		
	  echo '<div class="panel panel-default" style="margin: 0px;">
                    <div> 
					   <table width="99%" border="0" cellpadding="0" cellspacing="0" class="table" style="border-bottom-width: 0.03em;	border-bottom-style: solid;	border-bottom-color: #CCCCCC; margin:0px;">
<tr height="20">
   <td class="edit_title" bgcolor="#3399FF" nowrap="nowrap" height="27" width="10" title="Gender">G</td>
   <td class="edit_title" bgcolor="#3399FF" nowrap="nowrap" height="27" width="30" title="Name">N<img src="img/rejected_image.png" width="20" height="20" style="visibility:hidden;"/></td>
  <td class="edit_title" bgcolor="#3399FF" nowrap="nowrap" height="27" width="30" title="Qualification">Q<img src="img/rejected_image.png" width="20" height="20" style="visibility:hidden;"/></td>
  <td class="edit_title" bgcolor="#3399FF" nowrap="nowrap" height="27" width="30" title="Precentage">%<img src="img/rejected_image.png" width="20" height="20" style="visibility:hidden;"/></td>
    <td class="edit_title" bgcolor="#3399FF" nowrap="nowrap" height="27" width="30" title="Skills">S<img src="img/rejected_image.png" width="20" height="20" style="visibility:hidden;"/></td>		
	<td class="edit_title" bgcolor="#3399FF" nowrap="nowrap" height="27" width="30" title="Cover Letter">C<img src="img/rejected_image.png" width="20" height="20" style="visibility:hidden;"/></td>
	 <td class="edit_title" bgcolor="#3399FF" height="27" width="30" title="Repeat" >R<img src="img/rejected_image.png" width="20" height="20" style="visibility:hidden;"/></td>
  <td class="edit_title" bgcolor="#3399FF" height="27" width="50">C_ID</td>
  <td class="edit_title" bgcolor="#3399FF" height="27" width="200">Name</td>
  <td class="edit_title" bgcolor="#3399FF" height="27" width="20">%</td>
  <td class="edit_title" bgcolor="#3399FF" height="27" width="20">Ex</td>
  <td class="edit_title" bgcolor="#3399FF" height="27" width="100">Location</td>
   <td class="edit_title" bgcolor="#3399FF" height="27" width="30">Rank</td>
   <td class="edit_title" bgcolor="#3399FF" height="27" width="80">Postdate</td>
   
    </tr></table>
	</div></div>';
	  while(($rows=mysqli_fetch_array($result_section))!=false)
	   {			
		$id = $rows['id']; 
		$del= $rows['del'];
		$job_ref_no = $rows['job_ref_no']; 
		$j_id=$job_ref_no;
		$job_ref_no=strtoupper($job_ref_no);
		$job_title= $rows['job_title'];
		//$job_title=ucwords(strtolower($job_title));
		
		
		$title= $rows['title'];
		$first_name= $rows['first_name'];
		$last_name= $rows['last_name'];
		$name=$title." ".$first_name." ".$last_name;
		//$name=ucwords(strtolower($name));
		$dob= $rows['dob'];
		$dob = date("d-m-Y",strtotime ($dob));
		$mobile= $rows['mobile'];
		$email_id= $rows['email_id'];
		$current_location= $rows['current_location'];
		$current_place= $rows['current_place'];
		$place=$current_location." | ".$current_place;
		
		$board1 = $rows['board1']; 
		$institution1= $rows['institution1'];
		$yop1 = $rows['yop1'];
		$percentage1 = $rows['percentage1']; 
		
		$branch2 = $rows['branch2']; 
		$board2 = $rows['board2']; 
		$institution2= $rows['institution2'];
		$yop2 = $rows['yop2'];
		$percentage2= $rows['percentage2'];
		
		$degree1 = $rows['degree1'];
		$branch3 = $rows['branch3'];
		$board3 = $rows['board3'];  
		$institution3= $rows['institution3'];
		$yop3 = $rows['yop3'];
		$percentage3 = $rows['percentage3'];
		$percents=$percentage3[1];
		if($percents=='.')
		{
		$percentage3=$percentage3*10;
		}
		$degree = $rows['degree'];
		$branch4 = $rows['branch4']; 
		$board4 = $rows['board4']; 
		$institution4= $rows['institution4'];
		$yop4 = $rows['yop4'];
		$percentage4 = $rows['percentage4'];
		$percents=$percentage4[1];
		if($percents==".")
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
		
		$technical_skill = $rows['technical_skill'];
		$co_curricular = $rows['co_curricular']; 
		$extra_curricular = $rows['extra_curricular']; 
		$exp_year = $rows['exp_year']; 
		$exp_description= $rows['exp_description'];
		$cover_letter = $rows['cover_letter'];
		$source = $rows['source'];
		$created_dt= $rows['dtcreated'];
		$dtposted= $rows['dtposted'];
		//date_default_timezone_set('Asia/Kolkata');
		$post_date = date("d M y",strtotime ($created_dt));
		$confirm_date = date("d M Y H:i",strtotime ($created_dt));
		if($dtposted!='0000-00-00 00:00:00')
		$posted_date = date("d M Y H:i",strtotime ($dtposted));
		else
		$posted_date ='';
		
		$filter_presentation = $rows['filter_presentation'];
		$filter_qualification = $rows['filter_qualification']; 
		$filter_skills = $rows['filter_skills']; 
		$filter_precentage = $rows['filter_precentage']; 
		$cover_rank= $rows['filter_coverletter'];
		$overall_rank = $rows['filter_status'];
	
	/****************************Male or female****************************/
	$gender="";
	if($title=="Mr.")
	{
	$gender="M";	
	}
	if(($title=="Mrs.")||($title=="Miss."))
	{
	$gender="F";	
	}
	
if($filter_presentation == 1 )
{
$name_verify = "<img src='img/selected_image.png' width='20' height='20' alt='sel'/>";

}else{$name_verify = "<img src='img/rejected_image.png' width='20' height='20' alt='rej'/>";
}
if($filter_qualification == 1 )
{
$job_qulai_verify = "<img src='img/selected_image.png' width='20' height='20' alt='sel'/>";

}else{$job_qulai_verify = "<img src='img/rejected_image.png' width='20' height='20' alt='rej'/>";
}
if($filter_skills == 1 )
{
$tech_skill_verify = "<img src='img/selected_image.png' width='20' height='20' alt='sel'/>";

}else{$tech_skill_verify = "<img src='img/rejected_image.png' width='20' height='20' alt='rej'/>";
}
if($filter_precentage == 1 )
{
$per_verify = "<img src='img/selected_image.png' width='20' height='20' alt='sel'/>";

}else{$per_verify = "<img src='img/rejected_image.png' width='20' height='20' alt='rej'/>";
}
if($cover_rank == 1 )
{
$cover_verify = "<img src='img/selected_image.png' width='20' height='20' alt='sel'/>";

}else{$cover_verify = "<img src='img/rejected_image.png' width='20' height='20' alt='rej'/>";
}
 
/*******************check experience*************************/
$sql_year="SELECT exp_year FROM job_post_tb WHERE del = 1 AND job_ref_no='$job_ref_no' ";
		$result_year=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_year);
		if($result_year)
		{
			$result_year=mysqli_fetch_array($result_year);
			$job_exp_year=$result_year[0];			
		}	
	
$total_repeted='';
  $total_repeted1='';
  $job_id1='';
if($del == 1 )
{
$post_repeat = "<img src='img/selected_image.png' width='20' height='20' alt='sel'/>";

}else if($del == 2 )
{$post_repeat = "<img src='img/repeated_image.png' width='20' height='20' alt='rep'/>";
$repeated_count++;
$query_count="SELECT * FROM resumes_tb  where  (del=1 OR del=2) AND (mobile='$mobile' OR email_id='$email_id')   " ;
$result_count=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_count);
 $total_repeted=mysqli_num_rows($result_count);
while(($rows_count = mysqli_fetch_array($result_count)) != false)
{
$job_id = $rows_count['job_ref_no']; 
$job_id1.=$job_id." ";
}
 
 $job_id1.=" - ";
$query_count1="SELECT * FROM resumes_tb  where  (del=1 OR del=2) AND (mobile='$mobile' OR email_id='$email_id')   " ;
$result_count1=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_count1);
 $total_repeted1=mysqli_num_rows($result_count1);
while(($rows_count1 = mysqli_fetch_array($result_count1)) != false)
{
$job_id = $rows_count1['job_ref_no']; 
$job_id1.=$job_id." ";
}
 
//$total_repeted+=$total_repeted1;
}
 
if($overall_rank>3 && $del==1 && $current_location=='chennai')
{
$tele_interview+=1;
}
	
	
								 
				echo ' <div class="panel panel-default" style="margin: 0px;">
                    <div>
                       <a data-toggle="collapse"  href="#collapse'. $counter.'">
					   <table width="99%" border="0" cellpadding="0" cellspacing="0" class="table" style="border-bottom-width: 0.03em;	border-bottom-style: solid;	border-bottom-color: #CCCCCC; margin:0px;"><tr height="20" valign="top" bgcolor="#F9F8F2" title="'.$email.'">
	<td height="27" width="10" class="edit_row" nowrap="nowrap">'.$gender.'</td>
	<td height="27" width="20" class="edit_row" nowrap="nowrap">'.$name_verify.'</td>
	<td height="27" width="20" class="edit_row" nowrap="nowrap">'.$job_qulai_verify.'</td>
	<td height="27" width="20" class="edit_row" nowrap="nowrap">'.$per_verify.'</td>
	<td height="27" width="20" class="edit_row" nowrap="nowrap">'.$tech_skill_verify.'</td>
	<td height="27" width="20" class="edit_row" nowrap="nowrap">'.$cover_verify.'</td>
	<td height="27" width="20" class="edit_row" nowrap="nowrap">'.$post_repeat.'</td>
	
		<td height="27" width="50" class="edit_row" align="left" >CT'.$id.'</td>
		<td height="27"  width="200" class="edit_row" align="left" >'.$first_name.'</td>
		<td height="27" width="20" class="edit_row" align="left" >'.$percentage.'</td>
		<td height="27" width="20" class="edit_row" align="left" >'.$exp_year.'</td>
		<td height="27"  width="100" class="edit_row" align="left" >'.$current_place.'</td>
		<td height="27"  width="10" class="edit_row" align="right" >'.$overall_rank.'</td>
		<td height="27"  width="100" class="edit_row" align="right" >'.$post_date.'</td>
		
		</tr></table> </a>
                    </div>
                    <div id="collapse'. $counter.'" class="panel-collapse collapse">
                        <div class="panel-body">';
                      
					  echo "<form method='post' action='resume_confirm.php?".$news_link_details."page=".$_REQUEST['page']."' onSubmit='return validate_form(this)' enctype='multipart/form-data' >
		 <table width='700' border='0' cellspacing='4'>
		  <tr>
    <td  class='edit_row'>$job_ref_no - $job_title </td>  <td class='edit_row'> <strong>Posted:</strong> $posted_date <strong>| Confirm:</strong> $confirm_date </td>
  </tr>
  <tr>
    <td  align='left' bgcolor='#D6D6D6'><strong>Personal  </strong></td> <td  align='left' bgcolor='#D6D6D6'>$job_id1</td>
  </tr>
  <tr>
    <td colspan='2' align='left'><table width='700' border='0' cellspacing='0' cellpadding='0'>
      <tr>
        <td width='64'><strong>Name</strong></td>
        <td width='127'>$name</td>
        <td width='114'><strong>Mobile</strong></td>
        <td width='195'>$mobile</td>
      </tr>
      <tr>
        <td bgcolor='#EEEEEE'><strong>DOB</strong></td>
        <td bgcolor='#EEEEEE'>$dob</td>
        <td bgcolor='#EEEEEE'><strong>Email</strong></td>
        <td bgcolor='#EEEEEE'>$email_id</td>
      </tr>
      <tr>
        <td>&nbsp;</td>
        <td>&nbsp;</td>
        <td><strong>Current Location </strong></td>
        <td><a href='http://maps.google.co.in/maps?saddr=iGrapix+Solutions,+Chennai,+Tamil+Nadu&daddr=$place' target='_blank'>$place</a></td>
      </tr>
    </table></td>
  </tr>
  <tr>
    <td colspan='2' align='left' bgcolor='#D6D6D6'><strong>Education</strong></td>
  </tr>
  <tr>
    <td colspan='2' align='left'><table width='690' border='0' cellspacing='0' cellpadding='0'>
      <tr>
        <td width='61' bgcolor='#ECFBFF'><strong>Course</strong></td>
        <td width='99' bgcolor='#ECFBFF'><strong>Branch</strong></td>
        <td width='106' bgcolor='#ECFBFF'><strong>Board / university</strong></td>
        <td width='126' bgcolor='#ECFBFF'><strong>Institution</strong></td>
        <td width='52' bgcolor='#ECFBFF'><strong>YOP</strong></td>
        <td width='56' bgcolor='#ECFBFF'><strong>%</strong></td>
      </tr>
      <tr>
        <td>10th</td>
        <td>&nbsp;</td>
        <td>$board1</td>
        <td>$institution1</td>
        <td>$yop1</td>
        <td>$percentage1</td>
      </tr>
      <tr>
        <td bgcolor='#EEEEEE'>12th</td>
        <td bgcolor='#EEEEEE'>$branch2</td>
        <td bgcolor='#EEEEEE'>$board2</td>
        <td bgcolor='#EEEEEE'>$institution2</td>
        <td bgcolor='#EEEEEE'>$yop2</td>
        <td bgcolor='#EEEEEE'>$percentage2</td>
      </tr>
      <tr>
        <td>$degree1</td>
        <td>$branch3</td>
        <td>$board3</td>
        <td><a href='http://maps.google.co.in/maps?f=q&hl=en&q=$institution3' target='_blank'>$institution3</td>
        <td>$yop3</td>
        <td>$percentage3</td>
      </tr>
      <tr>
        <td bgcolor='#EEEEEE'>$degree</td>
        <td bgcolor='#EEEEEE'>$branch4</td>
        <td bgcolor='#EEEEEE'>$board4</td>
        <td bgcolor='#EEEEEE'><a href='http://maps.google.co.in/maps?f=q&hl=en&q=$institution4' target='_blank'>$institution4</a></td>
        <td bgcolor='#EEEEEE'>$yop4</td>
        <td bgcolor='#EEEEEE'>$percentage4 </td>
      </tr>
    </table></td>
  </tr>
  <tr>
    <td width='245' align='left' bgcolor='#D6D6D6'><strong>Skills</strong></td>
    <td width='249' colspan='-1' align='left' bgcolor='#D6D6D6'><strong>Experience</strong></td>
  </tr>
  <tr>
    <td align='left'><table width='350' border='0' cellspacing='0' cellpadding='0'>
      <tr>
        <td bgcolor='#EEEEEE' class='edit_row' width='350'><strong>Technical</strong><br>
          ".nl2br($technical_skill)."</td>
      </tr>
	  <tr>
        <td bgcolor='#EEEEEE' class='edit_row' width='350'><strong>Certification</strong><br>
          ".nl2br($extra_curricular)."</td>
      </tr>
      <tr>
        <td class='edit_row' width='350'><strong>Others</strong><br />
         ".nl2br($co_curricular)."</td>
      </tr>
    </table>      </td>
    <td align='left' valign='top'><table width='345' border='0' cellpadding='0' cellspacing='0'>
      <tr>
        <td bgcolor='#EEEEEE' width='345'><strong>Month of Experience</strong> $exp_year</td>
      </tr>
      <tr>
        <td class='edit_row' width='345'><strong>Job Description</strong><br />
          ".nl2br($exp_description)."</td>
      </tr>
    </table></td>
  </tr>
  <tr>
    <td colspan='2' align='left' valign='top' bgcolor='#D6D6D6' ><strong>Cover Letter </strong></td>
  </tr>
  <tr>
    <td colspan='2' align='left' valign='top' class='edit_row'>".nl2br($cover_letter)."</td>
  </tr>
  <tr>
    <td colspan='2' align='left' valign='top' bgcolor='#EEEEEE' ><strong>Source</strong> $source</td>
  </tr>
   <tr>
    <td colspan='2' valign='top' class='edit_row'><input name=\"id\" size=\"5\" type=\"hidden\" id=\"id\" class=\"style2\" title=\"".$id."\" value=\"".$id."\"/>       
 <button class=\"btn btn-danger\" name=\"button\" type=\"submit\" value=\"Delete\">Delete</button>	
	<input name=\"j_id\" size=\"5\" type=\"hidden\" id=\"j_id\" class=\"style2\" value=\"".$j_id."\"/>
	
	</td>
  </tr>
</table> 
</form>";     
						   
       echo '</div>
                    </div>
                </div>';
				$counter++;
			}
			}	
				?>
								 
							     </div>
								 </div>
								 <div class="col-sm-3">
								 	<?PHP if($job_id_div!='') { ?>
								 <div class="col-lg-12">
						<section class="panel">
							<header class="panel-body progress-panel">
								<div class="task-progress">
									<h1 style="margin-bottom:10px;">Overview</h1>              
								</div> 
							</header>
							<div class="list-group">
								<table width="197" border="0" cellspacing="0" cellpadding="0" class="table">
            <tr>
              <td colspan="2" >Job ID</td>
            </tr>
            <tr>
              <td colspan="2" ><h4><?PHP echo $job_id_div; ?></h4></td>
              </tr>
            <tr>
              <td colspan="2" >Job Title</td>
            </tr>
            <tr>
              <td colspan="2" ><h3><?PHP echo $job_title_div; ?></h3></td>
              </tr> 
          </table>
							</div>
						</section>
						</div>
						
						
						<div class="col-lg-12">
						<section class="panel">
							<header class="panel-body progress-panel">
								<div class="task-progress">
									<h1 style="margin-bottom:10px;">Rating</h1>              
								</div> 
							</header>
							<div class="list-group">
							<?PHP
 $over_all5=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM  resumes_tb WHERE (del=1 OR del=2) AND job_ref_no="'.$job_id_div.'" AND filter_status=5 '));
 $over_all4=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM  resumes_tb WHERE (del=1 OR del=2) AND job_ref_no="'.$job_id_div.'" AND filter_status=4 '));
 $over_all3=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM  resumes_tb WHERE (del=1 OR del=2) AND job_ref_no="'.$job_id_div.'" AND filter_status=3 '));
 $over_all2=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM  resumes_tb WHERE (del=1 OR del=2) AND job_ref_no="'.$job_id_div.'" AND filter_status=2 '));
 $over_all1=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM  resumes_tb WHERE (del=1 OR del=2) AND job_ref_no="'.$job_id_div.'" AND filter_status=1 '));
 $over_all0=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM  resumes_tb WHERE (del=1 OR del=2) AND job_ref_no="'.$job_id_div.'" AND filter_status=0 '));
 ?>
								<table width="197" border="0" cellspacing="0" cellpadding="0" class="table table-bordered">
      <tr>
        <td width="108">
		<img src="img/star.png" width="14" height="14" />
		<img src="img/star.png" width="14" height="14" />
		<img src="img/star.png" width="14" height="14" />
		<img src="img/star.png" width="14" height="14" />
		<img src="img/star.png" width="14" height="14" /></td>
        <td width="89"><?PHP echo $over_all5; ?></td>
      </tr>
	  
      <tr>
        <td>
		<img src="img/star.png" width="14" height="14" />
		<img src="img/star.png" width="14" height="14" />
		<img src="img/star.png" width="14" height="14" />
		<img src="img/star.png" width="14" height="14" /></td>
        <td><?PHP echo $over_all4; ?></td>
      </tr>
      <tr>
        <td>
		<img src="img/star.png" width="14" height="14" />
		<img src="img/star.png" width="14" height="14" />
		<img src="img/star.png" width="14" height="14" /></td>
        <td><?PHP echo $over_all3; ?></td>
      </tr>
      <tr>
        <td>
		<img src="img/star.png" width="14" height="14" />
		<img src="img/star.png" width="14" height="14" /></td>
        <td><?PHP echo $over_all2; ?></td>
      </tr>
      <tr>
        <td>
		<img src="img/star.png" width="14" height="14" /></td>
        <td><?PHP echo $over_all1; ?></td>
      </tr>
      <tr>
        <td>
		<img src="img/empty_star.png" width="14" height="14" /></td>
        <td><?PHP echo $over_all0; ?></td>
      </tr>
    </table>
							</div>
						</section>
						</div>
						
						
						<?PHP } ?>
								 </div>
							   </div>
							   
							   <div class="form-group ">
							   <div class="col-sm-12">
						   <div  class="text-center">
								<?PHP echo  $pagenation_details[0] ?>
                          </div>
						  </div>
						    </div>
                                  </form>
                          </div>
						  <?PHP  echo $report ?>
						   </div>
                   </section>
				</div> 
				 </aside>   
							  
              </div>
			  
			  
            
          </section>
      </section>
      <!--main content end-->
  </section>

  <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['advance']; ?>

 

  </body>
</html>