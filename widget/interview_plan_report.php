<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php'); 
$job_ref_no=$_REQUEST['job_ref_no'];
if($job_ref_no)
$bs_post_data =$job_ref_no;
else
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
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post"  enctype="multipart/form-data">
								  <div class="form-group ">
                                          <label for="news_title" class="control-label col-sm-2">Select Job<span class="text-danger" >*</span></label>
										  <div class="col-sm-3"> 
										  <select class="form-control  input-sm" name="job_ref_no" id="job_ref_no" >
                                              <option value="">--Select--</option>
											   <?PHP 
      $job_id_ref='';
	 $sql_sel = "SELECT DISTINCT A.id, A.job_ref_no, A.job_title FROM job_post_tb AS A INNER JOIN interview_stage AS B ON A.id=B.job_id  WHERE A.del = 1 AND A.job_ref_no!='' AND A.job_enable=1 AND B.del=1   ORDER BY A.id DESC"; 
	$result_sel = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sel); 
	while (($rows_sel=mysqli_fetch_array($result_sel))!=false)
	{ 
	 $job_id =$rows_sel[0];
	 $job_ref_no =$rows_sel[1];
	 $job_title =$rows_sel[2];
	 $job_title=stripslashes($job_title);
	if($_REQUEST['job_ref_no']==$job_id)
	{ 
	 echo"<option value='$job_id' selected>$job_ref_no - $job_title</option>"; 
	 $job_id_ref=$job_id;
	 }
	else
	 echo"<option value='$job_id'>$job_ref_no - $job_title</option>";		
		}
											  ?>
                                            </select>
                                          </div>
                                  </div>	
								  
								      <div class="form-group">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger"  name="Submit" type="submit" value="Go" >Generate</button>
                                             <?PHP  
											       if($_SERVER['REQUEST_METHOD']=='POST' && $job_id_ref )
													{
													 echo '<button type="button" name="print" class="btn btn-info" value="Print" onClick="call_print();" ><i class="icon-print"></i> Print</button> '; 
													} 
											 ?>
                                          </div>
                                      </div>
									  
									    <div id="print_content" >
										
			<?PHP if($job_id_ref && is_numeric($job_id_ref)){ 					  
						
						 $sql_section='SELECT * FROM  job_post_tb WHERE del=1 AND id="'.$job_id_ref.'"  ORDER BY id ASC';
                       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	                   $row_section=mysqli_fetch_array($result_section); 
					   $t_job_title=$row_section['job_title'];
					   $t_job_skill=$row_section['job_skill'];  
					   $t_exp_year=$row_section['exp_year'];
					   $t_job_description=$row_section['job_description'];
					   $t_job_qualification=$row_section['job_qualification'];
					   $t_percentage=$row_section['percentage'];
					   $t_location=$row_section['location'];
						 $job_ref_no =$row_section['job_ref_no'];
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
					   
					 
	//	$rows=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT email_header FROM  basic_email_template_tb WHERE id=2')); 
//$header_content=$rows['email_header'];
//$header_content=stripslashes($header_content);			   
	$header_content="APDCH";				   
					
					?>
<div class="form-group ">
 <div class="col-sm-10">
 <strong> <?PHP echo $header_content ?> </strong>
 </div>
 <div class="col-sm-10">
<table  border="0" cellpadding="0"  class="table table-bordered"> 
 <tr>
 <td height="30">Request ID </td>
 <td><?PHP echo 'APJ'.str_pad($job_id_ref,3,'0',STR_PAD_LEFT); ?></td>
</tr> 						
 <tr>
 <td height="30">Job for </td>
 <td><?PHP echo implode(',',$t_job_type); if($t_job_sub_type) echo " ($t_job_sub_type)"; ?></td>
</tr>
 <tr>
 <td height="30">Job Title </td>
 <td><?PHP echo $job_ref_no." : ".$t_job_title ?></td>
</tr> 
 <tr>
 <td height="30">Open Positions </td>
 <td><?PHP echo $t_vacancy ?></td>
  </tr>
 <tr>
 <td height="30">Experience </td>
 <td><?PHP echo $t_exp_year_web ?> (months)</td> 
    </tr>
 <tr>
 <td height="30">Skills Required </td>
 <td><?PHP echo $t_job_skill_web ?></td>
      </tr>
	</table>
 
<table  border="0" cellpadding="0"  class="table table-bordered"> 
<tr><td colspan="3"><h4>Interview Plan</h4></td></tr>
<?PHP
$sql_section='SELECT * FROM  interview_stage WHERE del=1  AND job_id="'.$job_id_ref.'" ORDER BY s_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section); 
while(($row_section=mysqli_fetch_array($result_section))!=false)
{			
$s_id=$row_section['id'];
$stage_name=$row_section['stage_name'];
$stage_order=$row_section['s_order'];
$stage_name=stripslashes($stage_name); 
echo '<tr><td colspan="3" bgcolor="#F4F4F4"><h4><strong>'.$stage_name.'</strong></h4></td></tr> ';
$sql_chapter='SELECT * FROM  interview_substage WHERE del=1 AND stage_id= "'.$s_id.'" ORDER BY s_order ASC';
$result_chapter=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_chapter); 
while(($row_chapter=mysqli_fetch_array($result_chapter))!=false)
 {			
			$sub_id=$row_chapter['id'];
			$sub_stage=$row_chapter['sub_stage'];
			$sub_order=$row_chapter['s_order'];
			$from_date=$row_chapter['from_date'];
			$to_date=$row_chapter['to_date'];
			$location=$row_chapter['location'];
			$position_head=$row_chapter['position_head'];
			$position=$row_chapter['position'];
			$description=$row_chapter['description'];
			$location=stripslashes($location);
			$sub_stage=stripslashes($sub_stage);
			$description=stripslashes($description);
			$final_date_string='';
			if($from_date!='0000-00-00 00:00:00' && $to_date!='0000-00-00 00:00:00' && $from_date && $to_date)
			{
			if(date('d-m-Y',strtotime($from_date))==date('d-m-Y',strtotime($to_date))) 
			$final_date_string.=date('d-m-Y h:i a',strtotime($from_date)).' to '.date('h:i a',strtotime($to_date));   
			else 
			$final_date_string.=date('d-m-Y h:i a',strtotime($from_date)).' to '.date('d-m-Y h:i a',strtotime($to_date)); 
	 
			}
			
			
			$position_search_str='';
			$position_ref=array();
			$position_ref=explode(',',$position);
			
			if(sizeof($position_ref)>0)
			{
		     $position_list=$position_ref;
		     foreach($position_list as $val)
		     {
		    if($val)
			{
			
				/*$val_arr=array();
				$val_arr=explode('D',$val);
				if($val_arr[1])*/
				$position_search_str.=' (staff_id="'.$val.'" )  OR';
				/* else			  
				$position_search_str.=' (job_category="'.$val_arr[0].'")  OR'; */
			}
		   }
		     if($position_search_str)
		     $position_search_str=' AND ('.substr($position_search_str,0,-2).') ';
 		    }
			$member_id_details='';

			if($position_search_str)
			{
			// $sql='SELECT DISTINCT(A.member_id),A.id, A.member_name, A.karmic_name   FROM web_account_setup AS A INNER JOIN web_account_postion AS B ON A.member_id=B.member_id WHERE A.del=1 AND B.del=1 AND from_date<="'.date('Y-m-d').'" AND (to_date>="'.date('Y-m-d').'" OR to_date="0000-00-00") '.$position_search_str.' ORDER BY A.member_id ASC';

			   $sql="Select staff_id,id, staff_name, staff_initial from staff_profile_tb  where del=1 AND (releaving_date > DATE(NOW()) OR releaving_date='0000-00-00') ".$position_search_str." ORDER BY staff_id ASC ";

			$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
			while(($rows=mysqli_fetch_array($result))!=false)
			{
			   $member_id=$rows[0];
			   $m_id=$rows[1];	
			   $member_name=$rows[2];
			   $karmic_name=$rows[3];
			   $member_id_details.=$member_id.'-'.$member_name.' '.$karmic_name.', ';												
			} 
			if($member_id_details)
			  $member_id_details=substr($member_id_details,0,-2);									
			}
			
			$sql_head="Select staff_id,id, staff_name, staff_initial from staff_profile_tb  where del=1 AND (releaving_date > DATE(NOW()) OR releaving_date='0000-00-00') AND  staff_id =  ".$position_head." ";
			$result_head=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_head);
			if($result_head)
			{
			$rows_head=mysqli_fetch_array($result_head);
			$hmember_id=$rows_head[0];
			   $hm_id=$rows_head[1];	
			   $hmember_name=$rows_head[2];
			   $hkarmic_name=$rows_head[3];
			   $hmember_id_details=$hmember_id.'-'.$hmember_name.' '.$hkarmic_name;
			}
			
echo '<tr><td rowspan="4"><h5><strong>'.$sub_stage.'</strong></h5></td>
<td><strong>Date</strong></td><td>'.$final_date_string.'</td></tr>
<tr><td><strong>Place</strong></td><td>'.$location.'</td></tr>
<tr><td><strong>Head</strong></td><td>'.$hmember_id_details.'</td></tr>
<tr><td><strong>Incharge</strong></td><td>'.$member_id_details.'</td></tr>
<tr><td><strong>More Info</strong></td><td>'.$description.'</td></tr>

';
					
 } 					
} 
	  							
	?>
</table>	
</div>
</div>
<?PHP } ?>
	 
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
  <span id="update_script">  </span>
  <?PHP     echo $basic_js_details_array['basic']; ?>
 <script>
 function call_print()
{
var content=document.getElementById('print_content').innerHTML;
var pwin=window.open('','print_content',"scrollbars=yes");
pwin.document.open();
pwin.document.write('<html><link href="css/bootstrap.min.css" rel="stylesheet"><link href="css/bootstrap-reset.css" rel="stylesheet"><link href="css/style.css" rel="stylesheet"><style>@media print{@page{margin:.5cm} body { font-family: \'Open Sans\', sans-serif; }}</style><body onload="window.print()" ><section class="panel"><div class="panel-body"><div style="width:800px; margin-left:60px;">'+content+'</div></div></section></body></html>');
pwin.document.close(); 
setTimeout(function(){},1000);
}

 </script>
  </body>
</html>