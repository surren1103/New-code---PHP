<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php'); 
 

 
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
								$field_array=array("last_name" => "LastName", "mobile" => "Mobile", "email_id" => "EmailId", "current_location" => "Location", "current_place" => "Place", "dtcreated" => "PostedOn", "dob" => "DOB Year", "branch4" => "Branch", "institution4" => "College", "technical_skill" => "Technical Skills", "extra_curricular" => "Certification", "co_curricular" => "Others", "exp_year" => "Experience", "cover_letter" => "Cover Letter", "filter_status" => "Rank");
								
								
									  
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
	$sql_sel = "SELECT DISTINCT job_ref_no, job_title FROM job_post_tb WHERE del = 1 AND job_ref_no!='' AND job_enable=1 ORDER BY id DESC"; 
	$result_sel = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sel); 
	while (($rows_sel=mysqli_fetch_array($result_sel))!=false)
	{ 
	 $job_ref_no =$rows_sel['job_ref_no'];
	 $job_title =$rows_sel['job_title'];
	 $job_title=stripslashes($job_title);
	if($_REQUEST['job_ref_no']==$job_ref_no)
	{
	 echo"<option value='$job_ref_no' selected>$job_ref_no - $job_title</option>";
	 $job_title_div=$job_title;
	 }
	else
	 echo"<option value='$job_ref_no'>$job_ref_no - $job_title</option>";		
		}
		?>
            </select></div>
										   <div class="col-sm-1">
										   
										   <button class="btn btn-info phone-control"   title="Search" id="searchbtn" name="searchbtn"  value="Search" >&nbsp;<i class="icon-search"></i>&nbsp;</button>  
										   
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
$field = addslashes($field);
$job_ref_no = addslashes($job_ref_no); 
if ($field !='' && $find !='' )
{ 
if(($field == 'dtcreated')||($field == 'dtposted'))
{$find_date= date("Y-m-d",strtotime($find));

$addText_field=" and upper($field)  LIKE '$find_date%' ";
	
}

else if(($field=='exp_year')||($field=='filter_status')){
$addText_field=" and upper($field)  = '$find' ";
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
	$job_title_div='';
if ($job_ref_no !='show_all')
{ 
	$addText_job_ref_no=" and job_ref_no = '$job_ref_no'  ";

	$job_id_div=$job_ref_no;

}else {
	$addText_job_ref_no=" ";
	
  
}	
 					 
										
										 $sql_section_region='SELECT id FROM  resumes_tb WHERE (del=1 OR del=2) AND w_select=1 AND id IN ( SELECT candidate_id FROM telephonic_interview_tb WHERE del =1 AND telephonic_sel=1 AND technical_schedule!="0000-00-00 00:00:00" AND technical_sel=1)  '.$addText_job_ref_no.' '.$addText_field.' ORDER BY filter_status DESC';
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
							    <div class="col-sm-12">
							     <div class="panel-group" id="accordion">
								 
								 <?PHP
								 
	$sql_section='SELECT * FROM  resumes_tb WHERE (del=1 OR del=2) AND w_select=1  AND id IN ( SELECT candidate_id FROM telephonic_interview_tb WHERE del =1 AND telephonic_sel=1  AND technical_schedule!="0000-00-00 00:00:00" AND technical_sel=1)  '.$addText_job_ref_no.' '.$addText_field.' ORDER BY filter_status DESC LIMIT '.$start.','.$limit;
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
<tr>
  <td width="50" bgcolor="#3399FF" >Job ID</td>
  <td width="90" bgcolor="#3399FF" >Name</td> 
  <td width="10" bgcolor="#3399FF" >Exp</td>  
   <td width="150" bgcolor="#3399FF" >Written</td>
   <td width="150" bgcolor="#3399FF" >Telephonic</td> 
	<td width="150" bgcolor="#3399FF" >status</td>
	<td width="100" bgcolor="#3399FF" >Schedule</td>
	<td width="50" bgcolor="#3399FF" >Selected</td>
      <td width="20" bgcolor="#3399FF" >Update</td>
   
    </tr></table>
	</div></div>';
	$input_counter++;
	  while(($rows=mysqli_fetch_array($result_section))!=false)
	   {			

		$id = $rows['id']; 
		$job_ref_no = $rows['job_ref_no']; 
		$job_title= $rows['job_title'];
		$job_title=ucwords(strtolower($job_title));
		$title= $rows['title'];
		$first_name= $rows['first_name'];
		$last_name= $rows['last_name'];
		$name=$title." ".$first_name;
		$name=ucwords(strtolower($name));
		$dob= $rows['dob'];
		$dob = date("d-m-Y",strtotime ($dob));
		$mobile= $rows['mobile'];
		$email_id= $rows['email_id'];
		$current_location= $rows['current_location'];
		$current_place= $rows['current_place'];
		$place=$current_place;
		$place1=" ".$current_location." | ".$current_place;
		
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
		$post_date = date("d-m-Y",strtotime ($created_dt));
		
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
	


/*******************check experience*************************/
$sql_written='SELECT job_ref_no, job_title, id, exp_year FROM  job_post_tb WHERE del=1 AND job_ref_no="'.$job_ref_no.'"';  
$result_written=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_written);	
$row_written=mysqli_fetch_array($result_written); 
$t_job_ref_no=$row_written['job_ref_no'];
$job_title=$row_written['job_title']; 
$edit_job_id=$row_written['id'];
$job_exp_year=$row_written['exp_year'];	
 
if($exp_year>=$job_exp_year)
{
if($overall_rank>=4)	
{
$over_all5=$over_all5+1;
}
$communication="";
$technical = ""; 
$personal="";
$decision_making="";
$t_selected="";
$tel_id="";

$mcq_marks=0;
$sq_marks=0; 
$pq_marks=0;
$fq_marks=0;
$total_marks=0;	
$wt_status='Pending';	
$wt_duration='-';	
 
$sql_written='SELECT * FROM  written_tests WHERE del=1 AND job_id="'.$edit_job_id.'" AND user_id="'.$id.'"';            
$result_written=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_written);	
$row_written=mysqli_fetch_array($result_written);  
$ref_user_test_id=$row_written['id']; 

if($ref_user_test_id)
{  
$t_completed=$row_written['completed'];
$t_start_time=$row_written['start_time']; 
$t_end_time=$row_written['end_time'];
if($t_end_time=='0000-00-00 00:00:00')
$t_end_time_temp=date('Y-m-d H:i:s');
else
$t_end_time_temp=$t_end_time;
$tduration=strtotime($t_end_time_temp)-strtotime($t_start_time);
$sql_written='SELECT * FROM  written_exam_setup WHERE del=1  AND job_id="'.$edit_job_id.'"';
$result_written=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_written);
$row_written= mysqli_fetch_array($result_written); 
$ref_exam_id=$row_written['id'];	
$ref_cutoff_score=$row_written['cutoff_score'];	
$ref_duration=$row_written['duration'];
$td=0;
$td=explode(':',$ref_duration);
$test_duration=($td[0]*60*60)+($td[1]*60)+$td[2];  
if($t_end_time=='0000-00-00 00:00:00' &&  $test_duration>$tduration)
$wt_status='Process';
else
{
if($t_completed==1)
{
$wt_status='Completed'; 
$hour=floor($tduration/(60*60));
$min=floor(($tduration/60)%60);
$sec=floor($tduration%60);
$wt_duration=str_pad($hour,2,'0',STR_PAD_LEFT).":".str_pad($min,2,'0',STR_PAD_LEFT).":".str_pad($sec,2,'0',STR_PAD_LEFT);	 
}
else
{
$wt_status='TimeOut';
$wt_duration=$ref_duration;	
} 
$mcq_sql=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "select SUM(B.total_marks) from written_exam_question AS A INNER JOIN written_test_answer AS B ON A.id=B.question_id  where A.del=1 AND B.del=1 AND A.job_id='$edit_job_id' AND A.question_type='MQ' AND B.test_id='$ref_user_test_id'"));
$sq_sql=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "select SUM(B.total_marks) from written_exam_question AS A INNER JOIN written_test_answer AS B ON A.id=B.question_id  where A.del=1 AND B.del=1 AND A.job_id='$edit_job_id' AND A.question_type='SQ' AND B.test_id='$ref_user_test_id'"));
$pq_sql=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "select SUM(B.total_marks) from written_exam_question AS A INNER JOIN written_test_answer AS B ON A.id=B.question_id  where A.del=1 AND B.del=1 AND A.job_id='$edit_job_id' AND A.question_type='PQ' AND B.test_id='$ref_user_test_id'"));
$fq_sql=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "select SUM(B.total_marks) from written_exam_question AS A INNER JOIN written_test_answer AS B ON A.id=B.question_id  where A.del=1 AND B.del=1 AND A.job_id='$edit_job_id' AND A.question_type='FQ' AND B.test_id='$ref_user_test_id'"));
$mcq_marks=$mcq_sql[0];
$sq_marks=$sq_sql[0];
$pq_marks=$pq_sql[0];
$fq_marks=$fq_sql[0];
$total_marks=$mcq_marks+$sq_marks+$pq_marks+$fq_marks;
}

if($total_marks>=$ref_cutoff_score)	
{
        $query_select1="SELECT * FROM telephonic_interview_tb WHERE candidate_id='".$id."'";
	    $result_select1=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_select1);
	 
			$rows3=mysqli_fetch_array($result_select1);
			$communication = $rows3['communication']; 
			$technical = $rows3['technical']; 
			$personal= $rows3['persional'];
			$decision_making= $rows3['decision_making'];	
			$total= $rows3['total'];
			$status= $rows3['status'];
			$tel_selected= $rows3['telephonic_sel']; 
			$technical_schedule= $rows3['technical_schedule']; 
			$technical_selected= $rows3['technical_sel'];
			$general_selected= $rows3['general_sel'];
			$tel_id= $rows3['id'];  
            $technical_schedule=date('d-m-Y H:i',strtotime($technical_schedule));
			if($general_selected!=1)
			{
			$sbutton_details='
			<input name="id" size="5" type="hidden" id="id-'.$input_counter.'" class="style2"  value="'.$id.'"/>  
	  <input name="job_no" size="5" type="hidden" id="job_no-'.$input_counter.'" class="style2"  value="'.$job_ref_no.'"/>
	  <button class="btn btn-danger" name="button" type="button" onclick="technicalInterview(\''.$input_counter.'\')" value="Save">Update</button>';
	        }
	        else
			{
			$sbutton_details=''; 
			}
			if($general_selected==1)
			$t_selected="checked";
			 
								 
				echo ' <div class="panel panel-default" style="margin: 0px;">
                    <div>
					<form method="post" action="resume_telephonic.php?'.$news_link_details.'page='.$_REQUEST['page'].'" onSubmit="return validate_form(this)" enctype="multipart/form-data" >
                     
					   <table width="99%" border="0" cellpadding="0" cellspacing="0" class="table" style="border-bottom-width: 0.03em;	border-bottom-style: solid;	border-bottom-color: #CCCCCC; margin:0px;">					   
		<tr height="20" style="border-bottom-width: 0.03em;	border-bottom-style: solid;	border-bottom-color: #CCCCCC;" bgcolor="#F9F8F2">
  		<td height="27" width="50" >'.$job_ref_no.'</td>
		<td height="27"  width="100" >'.$first_name.' <a data-toggle="collapse"  class="btn btn-primary dropdown-toggle btn-xs" href="#collapse'. $counter.'">Show&nbsp;Details</a></td> 
		<td height="27" width="10" >'.$exp_year.'</td> 
		<td height="27"  width="150" >'.$wt_status.' '.$wt_duration.' <br>'.$total_marks.' ('.$mcq_marks.'+'.$sq_marks.'+'.$pq_marks.'+'.$fq_marks.')</td>
	 <td height="30" width="150"  >'.($communication+$technical+$personal+$decision_making).' (C: '.$communication.' | T'.$technical.' | P:'.$personal.' | T:'.$decision_making.')</td> 
	  <td height="30" width="150" >'.$status.'</td>
	  <td height="30" width="100" >'.$technical_schedule.'</td>
	  <td height="30" width="50" ><input name="t_select" type="checkbox"  id="t_select-'.$input_counter.'" value="1" '.$t_selected.' > Yes</td>
	  <td height="30" width="20"  id="tcomplete-'.$input_counter.'">
	  '.$sbutton_details.'
	   </td> </tr>
	  
	  </table> </form>
                    </div>
                    <div id="collapse'. $counter.'" class="panel-collapse collapse">
                        <div class="panel-body">';
                      $input_counter++;
					  echo "
	<table width='600' border='0' cellpadding='0' cellspacing='0' >
		
	  <tr>
    <td colspan='2' align='left'><table width='600' border='0' cellspacing='0' cellpadding='0'>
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
        <td><a href='http://maps.google.co.in/maps?saddr=iGrapix+Solutions,+Chennai,+Tamil+Nadu&daddr=$place' target='_blank'>$place1</a></td>
      </tr>
    </table></td>
  </tr>
  <tr>
    <td colspan='2' align='left' bgcolor='#D6D6D6'><strong>Education</strong></td>
  </tr>
  <tr>
    <td colspan='2' align='left'><table width='600' border='0' cellspacing='0' cellpadding='0'>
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
        <td>$institution3</td>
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
    <td align='left'><table width='295' border='0' cellspacing='0' cellpadding='0'>
      <tr>
        <td bgcolor='#EEEEEE'><strong>Technical</strong><br>
          ".nl2br($technical_skill)."</td>
      </tr>
	  <tr>
        <td bgcolor='#EEEEEE'><strong>Certification</strong><br>
          ".nl2br($extra_curricular)."</td>
      </tr>
      <tr>
        <td><strong>Others</strong><br />
         ".nl2br($co_curricular)."</td>
      </tr>
    </table>      </td>
    <td align='left' valign='top'><table width='295' border='0' cellpadding='0' cellspacing='0'>
      <tr>
        <td bgcolor='#EEEEEE'><strong>Year of Experience</strong> $exp_year</td>
      </tr>
      <tr>
        <td><strong>Job Description</strong><br />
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
</table>";     
						   
       echo '</div>
                    </div>
                </div>';
				$counter++;
			}
			}
			}	
			}
			}
				?>
								 
							     </div>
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

 <script> 
function technicalInterview(ID) 
{  
if(ID)
{  
var t_select=document.getElementById('t_select-'+ID).checked?1:0;
var r_id=$('#id-'+ID).val(); 
$.ajax({
type:"GET",
url:"hr_interview_more.php?id="+r_id+"&t_select="+encodeURIComponent(t_select)+"&flag=1",
cache:false,
success:function(rsponse)
{	
if(rsponse==1)  
$('#tcomplete-'+ID).html('');	
}
});
} 
}  
</script>

  </body>
</html>