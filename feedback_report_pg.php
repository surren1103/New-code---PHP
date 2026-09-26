<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $category_ref=$_POST['category'];
  $course_name_ref=$_POST['course_name'];
  $subject_name_ref=$_POST['subject_name'];
	
 
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}


$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_array['P.G']=$row_c_academic['pg_academic_year'];
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>

  </head>

  <body>

  <section id="container" >

      <!--header start-->
      <?PHP   require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP   require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		  <?PHP   echo $breadcrumb_details ?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
          <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
    

          <div class="form-group ">
          <label for="course_name" class="control-label col-sm-2">Feedback <span class="text-danger" >*</span></label>
          <div class="col-sm-3">
          <select name="category" id="category" class="form-control" onchange="this.form.submit()" >
          <option value="">--Select--</option>
		  <?PHP
			
			$final_feedback=array();
			
		 
			$sql_section='SELECT * FROM  feedback_master WHERE   del=1  AND course_id NOT LIKE "1___20%" ORDER BY from_date ASC';
			$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section); 
			while(($row_section=mysqli_fetch_array($result_section))!=false)
			{
				$f_id=$row_section['id'];
				$f_title=$row_section['title']; 
				$f_from_date=$row_section['from_date']; 
				$f_to_date=$row_section['to_date'];
				
				if($f_from_date && $f_from_date!='0000-00-00 00:00:00')
					$f_from_date=date('d-m-Y H:i',strtotime($f_from_date));
				else
					$f_from_date='';
				
				if($f_to_date && $f_to_date!='0000-00-00 00:00:00')
					$f_to_date=date('d-m-Y H:i',strtotime($f_to_date));
				else
					$f_to_date='';
				
				if($category_ref==$f_id)
				{
					$final_feedback['id']=$f_id;
					$final_feedback['from_date']=$f_from_date;
					$final_feedback['to_date']=$f_to_date;
					$final_feedback['title']=$f_title; 
					
					echo '<option value="'.$f_id.'" selected>'.stripslashes($f_title).'</option>';
				}
				else
					echo '<option value="'.$f_id.'" >'.stripslashes($f_title).'</option>';
			}   
	     ?> 
          </select>
          </div>
          </div>
		<?PHP if($final_feedback['id']) { 
		$c1=$c2='';
		$final_report_type=$_POST['report_type'];
		
		if($final_report_type=='pg-clinical') $c2=' checked '; 
		else { $c1=' checked ';  $final_report_type='subject'; }
		
		?>
<div class="form-group ">
        <label  class="control-label col-sm-2">
        Type <span class="text-danger" >*</span>
        </label>
        <div class="col-sm-8">
		<label> <input type="radio" name="report_type" value="subject" onclick="callReportType(this.value)" <?PHP echo $c1 ?> /> Subject </label>
		<label> <input type="radio" name="report_type" value="pg-clinical" onclick="callReportType(this.value)" <?PHP echo $c2 ?> /> Overall - PG-Clinical </label>
		</div>
</div>
		
		   <div class="form-group" <?PHP if($c1=='') echo 'style="display:none;"'; ?> id="classlistCon">
        <label  class="control-label col-sm-2">
        Course <span class="text-danger" >*</span>
        </label>
        <div class="col-sm-3">
        <select name="course_name" id="course_name" class="form-control" onchange="this.form.submit()" >  
		<option value="">--Course--</option>
     <?PHP
		$final_feedback_id=$final_feedback['id'];
		$selected_course=array();
        $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT DISTINCT(course_id) FROM feedback_subject WHERE  del=1 AND f_id="'.$final_feedback_id.'"');
		while(($row_section=mysqli_fetch_array($sql_section))!=false)
        {
			$selected_course[]=$row_section[0];
		}
		
  
		$final_course_id='';
		$final_academic_year='';
		$final_current_year='';
		$final_cid_str='';
		$final_course_list_array=array();
        $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 ORDER BY c_order ASC';
        $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section); 
        while(($row_section=mysqli_fetch_array($result_section))!=false)
        {
			$c_id=$row_section['id'];
			$course_name=$row_section['course_name'];
			$full_part_time=$row_section['full_part_time'];
			$degree_name=$row_section['degree_name'];
			$degree_short_name=$row_section['degree_short_name'];
			$department_name=$row_section['department_name'];
			$department_short_name=$row_section['department_short_name'];
			$year_of_start=$row_section['year_of_start'];
			$course_duration=$row_section['course_duration'];

			$degree_name=stripslashes($degree_name);
			$course_duration=stripslashes($course_duration);
			$department_name=stripslashes($department_name);
			$full_part_time=stripslashes($full_part_time);

			if($course_name=='U.G')
				$course_duration--;

			if(trim($department_name)!='' && trim($department_name)!='-')
			$department_name=' - '.$department_name;
			else
			$department_name='';
			$a_year_temp1=explode('-',$academic_year_array[$course_name]);
			$a_year_1=$a_year_temp1[0];
			if($full_part_time=='Full Time')
			$full_part_time='FT';
			else
			$full_part_time='PT';


			$ac_year=$academic_year_array[$course_name];//$i.'-'.($i+1); 
			$tmp_clist='';
			for($i=1;$i<=$course_duration;$i++)
			{
				$cyear=$i;
				$cyear_label=convertNYear($cyear, $course_name); 
				if(in_array($c_id.'___'.$ac_year.'___'.$cyear,$selected_course)==true)
				{
					$final_course_list_array[]=array($c_id,$ac_year,$cyear,$c_id.'___'.$ac_year.'___'.$cyear,$cyear_label.' Year '.$degree_name );
					if($c_id.'___'.$ac_year.'___'.$cyear==$course_name_ref) 
					{
						$tmp_clist.='<option value="'.$c_id.'___'.$ac_year.'___'.$cyear.'" selected="selected">'.$cyear_label.' Year </option>';  
						$final_course_id=$c_id;
						$final_academic_year=$ac_year;
						$final_current_year=$cyear;
						$final_cid_str=$c_id.'___'.$ac_year.'___'.$cyear;
						$course_name_str=$cyear_label.' Year '.$degree_name;
					}
					else
					 $tmp_clist.='<option value="'.$c_id.'___'.$ac_year.'___'.$cyear.'">'.$cyear_label.' Year </option>'; 
				}
			}
			if($tmp_clist)
			echo '<optgroup label="'.$degree_name.$department_name.' | '.$ac_year.'" />'.$tmp_clist.'</optgroup>'; 
        }
 
         ?>
       </select> 
        </div> 
        </div>
		
		<div class="form-group" <?PHP if($c1!='') echo 'style="display:none;"'; ?>  id="submitCon">
		<label  class="control-label col-sm-2"> 
		</label>
		<div class="col-sm-3"> 
			  <button class="btn btn-info" name="Submit" type="submit" value="Generate">Go</button>
			 <?PHP if($_POST['Submit']=='Generate')
		{ ?> 
			  <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('feedback_report_span','0','')" />
			  
		<?PHP } ?>
		</div> 
		</div>
		 <?PHP if($_POST['Submit']=='Generate')
		{ 
		if(sizeof($final_course_list_array)>0){
			
			$staff_order=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT GROUP_CONCAT( s_order SEPARATOR ', ') FROM staff_order "));
			$result_list=trim($staff_order[0]);
			$staff_order_list=explode(',',$result_list);
			
			$result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  subject_master WHERE del=1 AND category='Timetable' ORDER BY category_order ASC");
			while(($row_dept=mysqli_fetch_array($result_dept))!=false)
			{
			$r_department_name=$row_dept['category_name'];
			$r_id=$row_dept['id'];
			$r_department_name=stripslashes($r_department_name);
			$subject_subcat_array[$r_id]=$r_department_name;
			}
			$sql_section='SELECT * FROM  feedback_topic WHERE   del!=0 ORDER BY category ASC, t_order ASC';
		    $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section); 
		    $cat_topic_array=array();
		    while(($row_section=mysqli_fetch_array($result_section))!=false)
		    {
				$s_id=$row_section['id'];
				$category_name=$row_section['topic_name']; 
				$category_type=$row_section['category'];  
				$category_name=stripslashes($category_name); 
				$category_type=strtolower($category_type);
				$cat_topic_array[$category_type][$s_id]=$category_name; 
		    } 
			
			$department_array=array(); 
			$sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
			$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
			while(($row_section=mysqli_fetch_array($result_section))!=false)
			{
			$c_id=$row_section['id'];
			$category_name=$row_section['name'];
			$category_name=stripslashes($category_name);
			$department_array[$c_id]=$category_name;
			}
			
			$final_staff_details_array=array();
			$final_staff_id_array=array();
			$final_staff_department_array=array();
			foreach($final_course_list_array as $cid => $cdetails)
			{
				$final_course_id=$cdetails[0];
				$final_academic_year=$cdetails[1];
				$final_current_year=$cdetails[2];
				$final_cid_str=$cdetails[3];
				$course_name_str=$cdetails[4];
				
				$sql_sub="SELECT A.subject_id, A.subject_name, B.id, B.subject_id, B.subject_name, B.subject_category, B.s_batch, B.department, C.id, C.staff_id FROM basic_setup_subject_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.id=B.rid INNER JOIN feedback_subject AS C ON B.id=C.subject_id WHERE A.del=1 AND A.academic_year='$final_academic_year' AND A.course_id='$final_course_id' AND A.semester_no='$final_current_year' AND B.del=1 AND C.del=1 AND C.f_id='$final_feedback_id' AND C.course_id='$final_cid_str' AND C.staff_id!='' ORDER BY B.subject_category ASC, A.subject_order ASC"; 
				$result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
				while(($row_tsection=mysqli_fetch_array($result_sub))!=false)
				{
					$subject_id=$row_tsection[0];
					$subject_name=$row_tsection[1];
					$t_sid=$row_tsection[2];
					$t_subject_id=$row_tsection[3];
					$t_subject_name=$row_tsection[4];
					$t_subject_cat=$row_tsection[5];
					$t_batch=$row_tsection[6];
					$t_dept=$row_tsection[7];
					$t_fbrow=$row_tsection[8];
					$t_fbstaff=$row_tsection[9];
					
					$t_subject_id=stripslashes($t_subject_id);
					$t_subject_name=stripslashes($t_subject_name);
					$t_subject_category=$subject_subcat_array[$t_subject_cat];
					
		 
					
					 
					  $final_subject_type='pg-clinical';
					 
					 
					 
					 
					 
					 
					 
					 $stype_str=strtolower($final_subject_type);
					 $total_topic=sizeof($cat_topic_array[$category_type])*5;
					
					 
					 
					$staff_list=explode(',',$t_fbstaff);
					if($final_report_type=='overall'){
						foreach($staff_list as $stf_id)
						{
							$stf_id=trim($stf_id);
							if($stf_id)
							{ 
								$sql_rate=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT count(feedback_id), sum(total_rating) FROM  feedback_tb WHERE  feedback_id="'.$final_feedback_id.'" AND course_id="'.$final_cid_str.'" AND	 subject_id="'.$t_sid.'" AND staff_id="'.$stf_id.'" AND  del=1  '));
								if($sql_rate[0]>0){
								$final_staff_details_array[$stf_id][$stype_str]['s_count']+=$sql_rate[0];
								$final_staff_details_array[$stf_id][$stype_str]['s_total']+=$sql_rate[1];
								$final_staff_details_array[$stf_id][$stype_str]['t_total']=$total_topic;
								if($final_staff_id_array[$stf_id]['name']=='')
								{   
									$sql_staff="SELECT id, staff_id, staff_title, staff_name, staff_initial FROM staff_profile_tb  WHERE  del=1 AND id='$stf_id' ";
									$result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
									$row_staff=mysqli_fetch_array($result_staff);
									$st_id=$row_staff['id'];
									$staff_id=$row_staff['staff_id'];
									$name_title=$row_staff['staff_title'];
									$staff_name=$row_staff['staff_name'];
									$staff_initial=$row_staff['staff_initial'];
									$final_staff_id_array[$stf_id]=stripslashes(trim(($name_title?$name_title.'. ':'').$staff_initial.' '.$staff_name));  

									$sql_search="SELECT * FROM staff_designation_tb WHERE del=1 AND staff_id='$stf_id' AND is_academic=1 ORDER BY id DESC";
									$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search); 
									$row_search=mysqli_fetch_array($result_search);
									$e_department=$row_search['department'];   

									$key = array_search($stf_id, $staff_order_list);
									if($final_staff_department_array[$e_department][$key]=='')
									$final_staff_department_array[$e_department][$key]=$stf_id;
									else
									$final_staff_department_array[$e_department][$stf_id]=$stf_id; 
								}
								}
							}
						}
					}
					else{
						if($stype_str==$final_report_type)
						{
							foreach($staff_list as $stf_id)
							{
								$stf_id=trim($stf_id);
								if($stf_id)
								{ 
									foreach($cat_topic_array[$stype_str] as $cat_id => $cat_name)
									{
										$sql_rate=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT count(A.feedback_id), sum(B.t_rate) FROM  feedback_tb AS A INNER JOIN feedback_rate_tb AS B ON A.id=B.f_id WHERE A.feedback_id="'.$final_feedback_id.'" AND A.course_id="'.$final_cid_str.'" AND	A.subject_id="'.$t_sid.'" AND A.staff_id="'.$stf_id.'" AND  A.del=1 AND B.del=1 AND B.t_id="'.$cat_id.'" '));
										if($sql_rate[0]>0){ 
											$final_staff_details_array[$stf_id][$cat_id]['s_count']+=$sql_rate[0];
											$final_staff_details_array[$stf_id][$cat_id]['s_total']+=$sql_rate[1];
										}
									}
								}
							}
						}
					}					
				} 
			}
			
			
			$print_setup=callPrintSetup(17); 
			$g_payroll_generated_by='Generated by '.$a_username.' on '.date('d-m-Y').' at '.date('h:i a');
			echo '<div class="form-group "> <div class="col-sm-10" id="feedback_report_span"><style>
			.att_vtext{
			-webkit-transform: rotate(-90deg);
			-webkit-transform-origin: right bottom;
			-moz-transform: rotate(-90deg);
			-moz-transform-origin:  right bottom;
			-o-transform: rotate(-90deg);
			-o-transform-origin:  right bottom;
			transform: rotate(-90deg);
			transform-origin:  right bottom;
			width:20px;
			font-size:12px; 
			margin-top:105px;
			font-weight:normal;
			white-space:nowrap;
			} 
			.header_table{ width:800px;} 
			#printHeaderpanel .sub-title-1 { 
			margin: 0px 10px -10px 0; 
			}
			table th.vbottom { vertical-align:bottom!important; }
			</style>';
			
			$header_text=array();
			$header_text[0]=$print_setup['title'];
			$header_text[1]='Overall '.$final_feedback['title'];
			$header_text[2]=($final_report_type!='overall'?ucwords($final_report_type):'');
			$header_text['generated_by']=$g_payroll_generated_by;
			$print_setup['page_no']='manual';
			$print_setup['c_page_no']='';
			$print_setup['hstr_inner']=1;
			$print_setup['right_text']=0;
			$print_setup['home_header']=1;
			$print_setup['footer']=1;
			$g_page_height=$print_setup['home_height'];
			$header_text1=callPrintHeader($header_text,$print_setup,'large','pass');
			$cat_body='';
			
			
 
			if($final_report_type=='overall'){
				
				$cat_body='<table class="table table-bordered" cellpadding="5">
				<thead>
				<tr>
				<th width="200" height="30" >Department</th>
				<th width="300" >Faculty Name</th>
				<th width="50" >Feedback %</th>
				</tr>
				</thead>';
				$cat_total_average=0;
				$cat_count_avg=0;
				foreach($final_staff_department_array as $dept_id => $staff_details)
				{
					$row=''; 
					$rowspan='';
					if(sizeof($staff_details)>1)
					$rowspan=' rowspan="'.sizeof($staff_details).'" ';
					ksort($staff_details);
				    foreach($staff_details as $stfkey => $stfid){
					$cat_count=0;
					$cat_total=0;
					$tmp_txt='';
					foreach($final_staff_details_array[$stfid] as $catid => $ratedetails)
					{
						if($ratedetails['s_count']>0)
						{
							$cat_total+=round(((($ratedetails['s_total']/$ratedetails['s_count'])/$ratedetails['t_total'])*100),1);
							$cat_count++; 
						} 
					}
					if($cat_count>1)
					 $cat_total=round(($cat_total/$cat_count),1);
						
								 
								
								
					if($row=='')
					{
						$row='<tr>
					<td height="30" '.$rowspan.'>'.$department_array[$dept_id].'</td>
					<td>'.$final_staff_id_array[$stfid].'</td>
					<td align="right">'.$cat_total.'</td>
					</tr>';
					}
					else{
						$row.='<tr>
					<td height="30">'.$final_staff_id_array[$stfid].'</td>
					<td align="right">'.$cat_total.'</td>
					</tr>';
					}
						$cat_total_average+=$cat_total;	
						$cat_count_avg++;
					}
					$cat_body.=$row;
					
				
				
				}
				
		        	$cat_body.='<tr><td colspan="2" align="right">Average</td><td align="right">'.round($cat_total_average/$cat_count_avg,1).'</td></table>';
				
				//	$cat_body.='</table>';
				
			}
			else
			{
				$category_order_details=array();
		
				
				foreach($final_staff_details_array as $stf_id => $cat_details)
				{
					$sql_staff="SELECT id, staff_id, staff_title, staff_name, staff_initial FROM staff_profile_tb  WHERE  del=1 AND id='$stf_id' ";
					$result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
					$row_staff=mysqli_fetch_array($result_staff);
					$st_id=$row_staff['id'];
					$staff_id=$row_staff['staff_id'];
					$name_title=$row_staff['staff_title'];
					$staff_name=$row_staff['staff_name'];
					$staff_initial=$row_staff['staff_initial'];
					$final_staff_id_array[$stf_id]=stripslashes(trim(($name_title?$name_title.'. ':'').$staff_initial.' '.$staff_name)); 
									
					foreach($cat_details as $cat_id => $cat_count)
					{
						$s_total=$cat_count['s_total'];
						$s_count=$cat_count['s_count'];
						$total_rate=0;
						if($s_count>0) 
							$total_rate=round(($s_total/$s_count),1)*10;
						$category_order_details[$cat_id][$total_rate][$stf_id]=$s_total.'/'.$s_count;
					} 
				} 	
					$cat_body='<table class="table table-bordered" cellpadding="5">
					<thead>
					<tr> 
					<th width="30" height="30" >S.No.</th>
					<th width="200" >Topic</th>
					<th width="300" >Faculty Name</th>
					<th width="50" >Feedback</th>
					</tr>
					</thead>';
				    $cat_total_average=0;
				    $cat_count_avg=0;
					$totstf=sizeof($final_staff_details_array);
					if($totstf>5)
					$totstf=5;
					$rowspan='';
					if($totstf>1)
					$rowspan=' rowspan="'.$totstf.'" '; 
					$cat_count=0;
					foreach($cat_topic_array[$final_report_type] as $cat_id => $cat_name)
					{ 
						$row=''; 
						$cdetails=$category_order_details[$cat_id];
						krsort($cdetails);
						$row_count=1;
					
						foreach($cdetails as $rate_id => $staff_details)
						{
						    	$rate_id_avg=0;
							foreach($staff_details as $stfid => $stfidt)
							{
								
								
								if($row=='')
								{
									$row='<tr>
								<td height="30" '.$rowspan.'>'.(++$cat_count).'</td>
								<td '.$rowspan.'>'.$cat_name.'</td>
								<td>'.$final_staff_id_array[$stfid].'</td>
								<td align="right">'.($rate_id/10).'</td>
								</tr>';
								}
								else{
									$row.='<tr>
								<td height="30">'.$final_staff_id_array[$stfid].'</td>
								<td align="right">'.($rate_id/10).'</td>
								</tr>';
								}
								$rate_id_avg=$rate_id/10;
								 $cat_total_average+=$rate_id_avg;
									$cat_count_avg++;
								
								
								$row_count++;
								if($row_count>$totstf)
								break;
								
								
								 
							}
								if($row_count>$totstf)
								break;
								
					   
					
						}
						
						$cat_body.=$row;
					}
				//	$cat_body.='</table>';
					$cat_body.='<tr><td colspan="3" align="right">Average</td><td align="right">'.round($cat_total_average/$cat_count_avg,1).'</td></table>';
			} 
			if($cat_body)
				echo $header_text1[0].'<div class="printingBody" style="'.($g_page_height>0?'height:'.$g_page_height.'px;':'').'">'.$cat_body.'<br><br>'.$print_setup['signature'].'</div>'.$header_text1[1];
			
			echo '</div></div>';
				
		?> 
		
		
		
	  <?PHP }
       	}
		else if($final_feedback_id && $final_course_id && $final_academic_year && $final_current_year && $final_report_type=='subject') {

		$result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  subject_master WHERE del=1 AND category='Timetable' ORDER BY category_order ASC");
		while(($row_dept=mysqli_fetch_array($result_dept))!=false)
		{
		$r_department_name=$row_dept['category_name'];
		$r_id=$row_dept['id'];
		$r_department_name=stripslashes($r_department_name);
		$subject_subcat_array[$r_id]=$r_department_name;
		}
		
		?> 

		<div class="form-group hideopt">
		<label  class="control-label col-sm-2">
		Subject <span class="text-danger" >*</span>
		</label>
		<div class="col-sm-3">
		<select name="subject_name[]" id="subject_name" multiple="multiple" class="form-control"  >   
		<?PHP
			$sql_sub="SELECT A.subject_id, A.subject_name, B.id, B.subject_id, B.subject_name, B.subject_category, B.s_batch, B.department, C.id, C.staff_id FROM basic_setup_subject_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.id=B.rid INNER JOIN feedback_subject AS C ON B.id=C.subject_id WHERE A.del=1 AND A.academic_year='$final_academic_year' AND A.course_id='$final_course_id' AND A.semester_no='$final_current_year' AND B.del=1 AND C.del=1 AND C.f_id='$final_feedback_id' AND C.course_id='$final_cid_str' AND C.staff_id!='' ORDER BY B.subject_category ASC, A.subject_order ASC"; 
			$result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
			$final_subject_wise_list=array();
			$count=0;
			while(($row_tsection=mysqli_fetch_array($result_sub))!=false)
			{
				$subject_id=$row_tsection[0];
				$subject_name=$row_tsection[1];
				$t_sid=$row_tsection[2];
				$t_subject_id=$row_tsection[3];
				$t_subject_name=$row_tsection[4];
				$t_subject_cat=$row_tsection[5];
				$t_batch=$row_tsection[6];
				$t_dept=$row_tsection[7];
				$t_fbrow=$row_tsection[8];
				$t_fbstaff=$row_tsection[9];
				
				$t_subject_id=stripslashes($t_subject_id);
				$t_subject_name=stripslashes($t_subject_name);
				$t_subject_category=$subject_subcat_array[$t_subject_cat];
				
				
				if(in_array($t_sid,$subject_name_ref)==true)
				{
				 echo '<option value="'.$t_sid.'" selected>'.$t_subject_category.' | '.$t_subject_name.'</option>';	
				 $final_subject_wise_list[$count]['id']=$t_sid;
				 $final_subject_wise_list[$count]['name']=$t_subject_name; 
				 $final_subject_wise_list[$count]['category']=$t_subject_category; 
			
				  $final_subject_wise_list[$count]['type']='PG-Clinical';
				 
				 
				 
				 
				 $final_subject_wise_list[$count]['fb_row']=$t_fbrow;
				 $final_subject_wise_list[$count]['fb_staff']=$t_fbstaff;
			 
				 $count++;
				}
				else
				 echo '<option value="'.$t_sid.'">'.$t_subject_category.' | '.$t_subject_name.'</option>';
			}
		?>
		</select> 
		</div> 
		</div>
		
		<div class="form-group hideopt">
		<label  class="control-label col-sm-2"> 
		</label>
		<div class="col-sm-3"> 
			  <button class="btn btn-info" name="Submit" type="submit" value="Go">Go</button>
			 <?PHP if(sizeof($final_subject_wise_list)>0)
		{ ?> 
			  <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('feedback_report_span','0','')" />
			  
		<?PHP } ?>
		</div> 
		</div>
		<?PHP if(sizeof($final_subject_wise_list)>0)
		{ ?>
	
		<div class="form-group "> 
		<div class="col-sm-10" id="feedback_report_span"> 
		<?PHP
		
		$sql_section='SELECT * FROM  feedback_topic WHERE   del!=0 ORDER BY category ASC, t_order ASC';
		
       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section); 
	   $cat_topic_array=array();
	   while(($row_section=mysqli_fetch_array($result_section))!=false)
	   {
			$s_id=$row_section['id'];
			$category_name=$row_section['topic_name']; 
			$category_type=$row_section['category'];  
			$category_name=stripslashes($category_name); 
			$category_type=strtolower($category_type);
			$cat_topic_array[$category_type][$s_id]=$category_name; 
	   }
	   
	
			$print_setup=callPrintSetup(17); 
			$g_payroll_generated_by='Generated by '.$a_username.' on '.date('d-m-Y').' at '.date('h:i a');
			echo '<style>
        .att_vtext{
         -webkit-transform: rotate(-90deg);
          -webkit-transform-origin: right bottom;
          -moz-transform: rotate(-90deg);
          -moz-transform-origin:  right bottom;
          -o-transform: rotate(-90deg);
          -o-transform-origin:  right bottom;
          transform: rotate(-90deg);
          transform-origin:  right bottom;
          width:20px;
          font-size:12px; 
          margin-top:105px;
          font-weight:normal;
          white-space:nowrap;
        }
		
.header_table{ width:800px;}

#printHeaderpanel .sub-title-1 { 
    margin: 0px 10px -10px 0; 
}
table th.vbottom { vertical-align:bottom!important; }
</style>';
			foreach($final_subject_wise_list as $scount => $subject_details)
			{
				
				$header_text=array();
				$header_text[0]=$print_setup['title'];
				$header_text[1]=$course_name_str.' | '.$final_feedback['title'];
				$header_text[2]=$subject_details['name'].(strstr(strtolower($subject_details['name']),strtolower($subject_details['category']))==false?' - '.$subject_details['name']:'');
				$header_text['generated_by']=$g_payroll_generated_by;
				$print_setup['page_no']='manual';
				$print_setup['c_page_no']='';
				$print_setup['hstr_inner']=1;
				$print_setup['right_text']=0;
				$print_setup['home_header']=1;
				$print_setup['footer']=1;
				$g_page_height=$print_setup['home_height'];
				$header_text1=callPrintHeader($header_text,$print_setup,'large','pass');
				$sub_type=strtolower($subject_details['type']);
				
				
				
						
				$cat_body='<table class="table table-bordered" cellpadding="5">
				<thead>
				<tr>
				<th width="30" height="150" class="vbottom" >S.No.</th>
				<th width="400" class="vbottom">Topic</th> ';
				
				$staff_list=explode(',',$subject_details['fb_staff']);
				$final_staff_id=array();
				foreach($staff_list as $stf_id)
				{
					$stf_id=trim($stf_id);
					if($stf_id)
					{
						$sql_staff="SELECT id, staff_id, staff_title, staff_name, staff_initial FROM staff_profile_tb  WHERE  del=1 AND id='$stf_id' ";
						$result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
						while(($row_staff=mysqli_fetch_array($result_staff))!=false)
						{
						  $st_id=$row_staff['id'];
						  $staff_id=$row_staff['staff_id'];
						  $name_title=$row_staff['staff_title'];
						  $staff_name=$row_staff['staff_name'];
						  $staff_initial=$row_staff['staff_initial'];
						  $staff_name=stripslashes(trim(($name_title?$name_title.'. ':'').$staff_initial.' '.$staff_name)); 
						  $final_staff_id[$st_id]=$staff_id;
						  $cat_body.='<th width="40" nowrap><div class="att_vtext">'.$staff_name.'</div></th>';
						}
					}
				} 
				$cat_body.='</tr>
				</thead>
				<tbody>';
				$counter=0;
				$final_rate=array();
				foreach($cat_topic_array[$sub_type] as $cat_id => $cat_name)
				{
					$cat_body.='<tr>
					<td height="30">'.($counter+1).'</td>
					<td>'.$cat_name.'</td>';
					foreach($final_staff_id as $stfid => $staff_id){
						$sql_rate=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT count(A.feedback_id), sum(B.t_rate) FROM  feedback_tb AS A INNER JOIN feedback_rate_tb AS B ON A.id=B.f_id WHERE A.feedback_id="'.$final_feedback_id.'" AND A.course_id="'.$final_cid_str.'" AND	A.subject_id="'.$subject_details['id'].'" AND A.staff_id="'.$stfid.'" AND  A.del=1 AND B.del=1 AND B.t_id="'.$cat_id.'" '));
						$avg_score=($sql_rate[0]>0?round(($sql_rate[1]/$sql_rate[0]),1):0);
						$final_rate[$stfid][0]+=$avg_score;
						$final_rate[$stfid][1]+=5; 
						$cat_body.='<td align="right">'.$avg_score.'</td>';
					} 
					$cat_body.='</tr>';
					$counter++;
				}
				$cat_body.='<tr>
					<td height="30" colspan="2" align="right">Total</td>';
				$cat_body1='';
				foreach($final_staff_id as $stfid => $staff_id){
				 
						$avg_score=($final_rate[$stfid][1]>0?round((($final_rate[$stfid][0]/$final_rate[$stfid][1])*100),1):0);
						$cat_body.='<td align="right"><strong>'.$final_rate[$stfid][0].'</strong></td>';
						$cat_body1.='<td align="right"><strong>'.$avg_score.'%</strong></td>'; 
					} 
					$cat_body.='</tr>
					<tr bgcolor="#F4F4F4">
				<td height="30" colspan="2" align="right">Average</td>'.$cat_body1.'</tr>';
					
					
				$cat_body.='</table><br><br>';
				
				
				
				
				echo $header_text1[0].'<div class="printingBody" style="'.($g_page_height>0?'height:'.$g_page_height.'px;':'').'">'.$cat_body.$print_setup['signature'].'</div>'.$header_text1[1].'<div style="clear:both; width:100%; height:5px; page-break-after:always;"></div>';
				  
			}
		?>
		</div> 
		</div>
		
		
		<?PHP } } } ?>  
	
	
 
                                  </form>
                              </div>
						  <?PHP   echo $report ?>
						   </div>
                      </section></div>    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>



   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down']; ?>
<script>
   $(function(){
    $('#subject_name').change(function(){}).multipleSelect({ });  
   });
	function callReportType(rtype)
	{
		$('.hideopt').css("display","none");
		$('#course_name').val('');
		if(rtype=='subject')
		{
			$("#classlistCon").css("display","block");
			$("#submitCon").css("display","none");
		}
		else
		{
			$("#classlistCon").css("display","none");
			$("#submitCon").css("display","block");
		}
	}

</script>
  </body>
</html>
