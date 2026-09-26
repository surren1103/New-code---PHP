<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
include('barchart_azuga.php');

 
if($_SERVER['REQUEST_METHOD']=="POST")
{ 
$job_id=$_POST['job_ref_no'];
$job_id_div=$job_id;
$log_object=array($url_ref,'View','Successful',$job_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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

 
//For first load
if($job_id=='')
{
/////////////////////////////Draw Chart//////////////////////////////////////
/////////////////////////////Draw Chart////////////////////////////////////// 
    $sql_chart_1 = "SELECT * FROM job_post_tb WHERE del=1 AND job_ref_no!='' AND job_enable<3 ORDER BY created_dt DESC LIMIT 0,4";
	$result_chart_1 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_chart_1);
	$counter=0;
	$job_id_chart=array();
	$posted_resume=array();
	while(($rows_chart_1=mysqli_fetch_array($result_chart_1))!=false)
	{
		$job_id_chart[$counter] =$rows_chart_1['job_ref_no']; 
		//get confirm resume information
		$sql_over_2 = "SELECT * FROM resumes_tb WHERE job_ref_no='$job_id_chart[$counter]' AND (del!=0)";
		$result_over_2 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_over_2);
		$resume_confirm[$counter]=mysqli_num_rows($result_over_2);
		//get temp resume information
		$sql_over_3 = "SELECT * FROM resumes_temp_tb WHERE job_ref_no='$job_id_chart[$counter]' AND (del!=0)";
		$result_over_3 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_over_3);
		$resume_temp[$counter]=mysqli_num_rows($result_over_3);
		//get Toal posted resume
		$posted_resume[$counter]=$resume_temp[$counter]+$resume_confirm[$counter];
		//echo "ID: ".$job_id_chart[$counter]."Posted ".$posted_resume[$counter];
		$x[$counter]=$posted_resume[$counter];
		$counter++;
		
		
	} 
	
	$max_val= max($posted_resume);
if($max_val<=100)
{
for($i=0;$i<=3;$i++)
{
$x[$i]=$x[$i];
}
}
else if($max_val<=1000)
{
for($i=0;$i<=3;$i++)
{
$x[$i]=$x[$i]/10;
}
}
else  if($max_val<=10000)
{
for($i=0;$i<=3;$i++)
{
$x[$i]=$x[$i]/100;

}
}
else if($max_val<=100000)
{
for($i=0;$i<=3;$i++)
{
$x[$i]=($x[$i]/1000);

}
}
else
{
for($i=0;$i<=3;$i++)
{
$x[$i]=($x[$i]/10000);

}
}
for($i=0;$i<=3;$i++)
{
$y[$i]= 390-$x[$i];
}




$yaxis=array();
$xaxis=$job_id_chart;
$points_count=2;
$points[0]=$x; 
$points_label[0]=$posted_resume; 
$points1=array('100','100','100','100'); 
$examname=array('');
$garph_title='';
$job_id_div='Posted Details';
$job_title_div='<img src="'.draw_barchart($garph_title,$examname,$yaxis,$xaxis,$points,$points1,$points_label,10,"img1.jpg").'" width="200"/>';
////////////////////////////OVERVIEW/////////////////////////////////////////
//Get Post and last date 
	 $over_post_date ='-';
	 
	 $over_last_date ='-';
	
	
	//get confirm resume information
	$sql_over_2 = "SELECT * FROM resumes_tb WHERE (del!=0)";
	$result_over_2 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_over_2);
	$resume_confirm=mysqli_num_rows($result_over_2);
	//get temp resume information
	$sql_over_3 = "SELECT * FROM resumes_temp_tb WHERE (del!=0)";
	$result_over_3 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_over_3);
	$resume_temp=mysqli_num_rows($result_over_3);
	//get Toal posted resume
	$posted_resume=$resume_temp+$resume_confirm;
	//get most source name
	$sql_over_4 = "SELECT DISTINCT(source) FROM resumes_tb WHERE (del!=0) ";
	$result_over_4 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_over_4);
	$i=0;
	while(($rows_over_4=mysqli_fetch_array($result_over_4))!=false)
	{
	 $source_ref[$i] =$rows_over_4['source'];
	 $sql_over_5 = "SELECT * FROM resumes_tb WHERE source='$source_ref[$i]' AND (del!=0)";
	 $result_over_5 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_over_5);
	 $source_count[$i]=mysqli_num_rows($result_over_5);
	 if($i==0)
	 {
	 $max_source_name=$source_ref[$i];
	 $total_Count=$source_count[$i];
	 }
	 else if($source_count[$i]>$total_Count)
	 {
	 $max_source_name=$source_ref[$i];
	 $total_Count=$source_count[$i];
	 }
	 //echo $source_ref[$i]."---".$source_count[$i]."----".$max_source_name."<br>";
	 $i++;
	}
}
else
{
	$sql_over_1 = "SELECT post_date, last_date, job_title FROM job_post_tb WHERE del = 1 AND job_ref_no='$job_id' AND job_enable<3 ORDER BY job_ref_no DESC";
	$result_over_1 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_over_1);
	if($result_over_1)
	
	{
	$rows_over_1=mysqli_fetch_array($result_over_1);
	 $over_post_date =$rows_over_1[0];
//echo $over_post_date;
          if($over_post_date!="" && $over_post_date!="0000-00-00")
	 $over_post_date=date('d M Y',strtotime($over_post_date));
         else
         $over_post_date="-";

	 $over_last_date =$rows_over_1[1];
         if($over_last_date!="" && $over_last_date!="0000-00-00")
	 $over_last_date=date('d M Y',strtotime($over_last_date));
         else
         $over_last_date="-";
	 $job_title =$rows_over_1[2];
	 $job_title_div='<h3>'.$job_id.'<h3><h4>'.ucwords(strtolower($job_title)).'</h4>';
	}
	//get confirm resume information
	$sql_over_2 = "SELECT * FROM resumes_tb WHERE job_ref_no='$job_id' AND del!=0";
	$result_over_2 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_over_2);
	$resume_confirm=mysqli_num_rows($result_over_2);
	//get temp resume information
	$sql_over_3 = "SELECT * FROM resumes_temp_tb WHERE job_ref_no='$job_id' AND del!=0";
	$result_over_3 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_over_3);
	$resume_temp=mysqli_num_rows($result_over_3);
	//get Toal posted resume
	$posted_resume=$resume_temp+$resume_confirm;
	//get most source name
	$sql_over_4 = "SELECT DISTINCT(source) FROM resumes_tb WHERE job_ref_no='$job_id' AND del!=0";
	$result_over_4 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_over_4);
	$i=0;
	while(($rows_over_4=mysqli_fetch_array($result_over_4))!=false)
	{
	 $source_ref[$i] =$rows_over_4['source'];
	 $sql_over_5 = "SELECT * FROM resumes_tb WHERE job_ref_no='$job_id' AND source='$source_ref[$i]' AND del!=0";
	 $result_over_5 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_over_5);
	 $source_count[$i]=mysqli_num_rows($result_over_5);
	 if($i==0)
	 {
	 $max_source_name=$source_ref[$i];
	 $total_Count=$source_count[$i];
	 }
	 else if($source_count[$i]>$total_Count)
	 {
	 $max_source_name=$source_ref[$i];
	 $total_Count=$source_count[$i];
	 }
	 //echo $source_ref[$i]."---".$source_count[$i]."----".$max_source_name."<br>";
	 $i++;
	}
}
//////////////////////////////////screening/////////////////////////
$per_90=0;
$per_85=0;
$per_80=0;
$per_75=0;
$per_70=0;
$per_65=0;
if($job_id)
$sql_screen_exp = "SELECT * FROM job_post_tb WHERE del!=0 AND job_ref_no!='$job_id'";
else
$sql_screen_exp = "SELECT * FROM job_post_tb WHERE del!=0 AND job_ref_no!='' AND job_enable<3";
$result_screen_exp = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_screen_exp);
while(($rows_screen_exp=mysqli_fetch_array($result_screen_exp))!=false)
{
$experience =$rows_screen_exp['exp_year'];
$job_id =$rows_screen_exp['job_ref_no'];
$job_title_ref =$rows_screen_exp['job_title'];
$job_no_id =$rows_screen_exp['id'];





////////////////////////////////////Rating/////////////////////////////////
//Get 5 Rating details
$sql_rating_5 = "SELECT * FROM resumes_tb WHERE job_ref_no='$job_id' AND filter_status=5 AND exp_year>='$experience'  AND del!=0";
$result_rating_5 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_rating_5);
$rating_star_5+=mysqli_num_rows($result_rating_5);
//Get 4 Rating details
$sql_rating_4 = "SELECT * FROM resumes_tb WHERE job_ref_no='$job_id' AND filter_status=4 AND exp_year>='$experience'  AND del!=0";
$result_rating_4 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_rating_4);
$rating_star_4+=mysqli_num_rows($result_rating_4);
//Get 3 Rating details
$sql_rating_3 = "SELECT * FROM resumes_tb WHERE job_ref_no='$job_id' AND filter_status=3 AND exp_year>='$experience'  AND del!=0";
$result_rating_3 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_rating_3);
$rating_star_3+=mysqli_num_rows($result_rating_3);
//Get 2 Rating details
$sql_rating_2 = "SELECT * FROM resumes_tb WHERE job_ref_no='$job_id' AND filter_status=2 AND exp_year>='$experience' AND del!=0";
$result_rating_2 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_rating_2);
$rating_star_2+=mysqli_num_rows($result_rating_2);
//Get 1 Rating details
$sql_rating_1 = "SELECT * FROM resumes_tb WHERE job_ref_no='$job_id' AND filter_status=1 AND exp_year>='$experience'  AND del!=0";
$result_rating_1 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_rating_1);
$rating_star_1+=mysqli_num_rows($result_rating_1);
//Get 0 Rating details
$sql_rating_0 = "SELECT * FROM resumes_tb WHERE job_ref_no='$job_id' AND filter_status=0 AND exp_year>='$experience'  AND del!=0";
$result_rating_0 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_rating_0);
$rating_star_0+=mysqli_num_rows($result_rating_0);

////////////////////////////////////percentage/////////////////////////////////
//24 month greater
$sql_per_5 = "SELECT * FROM resumes_tb WHERE job_ref_no='$job_id' AND exp_year>='$experience'  AND del!=0";
$result_per_5 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_per_5);

while(($rows_per=mysqli_fetch_array($result_per_5 ))!=false)
{
$percentage1 = $rows_per['percentage1']; 
$percentage2 = $rows_per['percentage2']; 
$percentage3 = $rows_per['percentage3']; 
$percents=$percentage3[1];
if($percents=='.')
	{
	$percentage3=$percentage3*10;
	}
$percentage4 = $rows_per['percentage4']; 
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
	
	if($percentage>=90)
	{
	$per_90+=1;
	}
	else if($percentage>=85)
	{
	$per_85+=1;
	}
	else if($percentage>=80)
	{
	$per_80+=1;
	}
	else if($percentage>=75)
	{
	$per_75+=1;
	}
	else if($percentage>=70)
	{
	$per_70+=1;
	}
	else if($percentage<70)
	{
	$per_65+=1;
	}


}



////////////////////////////////////Experience/////////////////////////////////
//24 month greater
$sql_exp_5 = "SELECT * FROM resumes_tb WHERE job_ref_no='$job_id' AND exp_year>='$experience' AND del!=0  AND exp_year > 24 ";
$result_exp_5 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_exp_5);
$exp_5+=mysqli_num_rows($result_exp_5);
//Between 18-24
$sql_exp_4 = "SELECT * FROM resumes_tb WHERE job_ref_no='$job_id' AND exp_year>='$experience' AND del!=0  AND exp_year BETWEEN 19 AND 24 ";
$result_exp_4 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_exp_4);
$exp_4+=mysqli_num_rows($result_exp_4);
//Between 12-18
$sql_exp_3 = "SELECT * FROM resumes_tb WHERE job_ref_no='$job_id' AND exp_year>='$experience' AND del!=0  AND exp_year BETWEEN 13 AND 18 ";
$result_exp_3 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_exp_3);
$exp_3+=mysqli_num_rows($result_exp_3);
//Between 06-12
$sql_exp_2 = "SELECT * FROM resumes_tb WHERE job_ref_no='$job_id' AND exp_year>='$experience' AND del!=0  AND exp_year BETWEEN 7 AND 12 ";
$result_exp_2 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_exp_2);
$exp_2+=mysqli_num_rows($result_exp_2);
//Between 03-06
$sql_exp_1 = "SELECT * FROM resumes_tb WHERE job_ref_no='$job_id' AND exp_year>='$experience' AND del!=0  AND exp_year BETWEEN 1 AND 6 ";
$result_exp_1 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_exp_1);
$exp_1+=mysqli_num_rows($result_exp_1);
//Between 00-03
$sql_exp_0 = "SELECT * FROM resumes_tb WHERE job_ref_no='$job_id' AND exp_year>='$experience' AND del!=0  AND exp_year LIKE 0 ";
$result_exp_0 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_exp_0);
$exp_0+=mysqli_num_rows($result_exp_0);

//get first time post
$sql_screen_total = "SELECT * FROM resumes_tb WHERE job_ref_no='$job_id' AND exp_year>='$experience'  AND del!=0";
$result_screen_total = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_screen_total);
$screen_total1=mysqli_num_rows($result_screen_total);
$screen_total+=$screen_total1; 

//get first time post
$sql_screen_1 = "SELECT * FROM resumes_tb WHERE job_ref_no='$job_id' AND exp_year>='$experience'  AND del=1";
$result_screen_1 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_screen_1);
$first_post+=mysqli_num_rows($result_screen_1);
//get repeated post
$sql_screen_3 = "SELECT * FROM resumes_tb WHERE job_ref_no='$job_id' AND exp_year>='$experience'   AND del=2";
$result_screen_3 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_screen_3);
$repeated_post+=mysqli_num_rows($result_screen_3); 
//get written interview candidate
$sql_screen_3 = "SELECT * FROM resumes_tb WHERE  `job_ref_no` = '$job_id' AND w_select=1 AND del!=0 ";
$result_screen_3 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_screen_3);
$written_test_candidate_temp=mysqli_num_rows($result_screen_3);
$written_test_candidate+=$written_test_candidate_temp;
//get other test candidate and final round
$sql_screen_4 = "SELECT sum(A.telephonic_sel), sum(A.technical_sel), sum(A.general_sel) FROM telephonic_interview_tb AS A INNER JOIN resumes_tb AS B ON A.candidate_id=B.id WHERE A.del=1 AND B.del!=0 AND B.job_ref_no='$job_id'";
$result_screen_4 = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_screen_4);
if($result_screen_4)
{
$rows_screen_4=mysqli_fetch_array($result_screen_4);
$telephonic_sel+=$rows_screen_4[0];
$technical_sel+=$rows_screen_4[1];
$general_sel+=$rows_screen_4[2]; 
}
$telephonic_sel+=0;
$technical_sel+=0;
$general_sel+=0;

/////////////////Written Test/////////////////////
$today_date=date('Y-m-d');
$total_written_attended_temp=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM written_tests AS A INNER JOIN resumes_tb AS B ON A.user_id=B.id  WHERE A.del=1 AND B.del!=0 AND A.job_id='$job_no_id'"));
$total_written_attended+=$total_written_attended_temp;
$today_written_attended+=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM written_tests AS A INNER JOIN resumes_tb AS B ON A.user_id=B.id  WHERE A.del=1 AND B.del!=0 AND A.job_id='$job_no_id' AND DATE(A.start_time)='$today_date'")); 
if($written_test_candidate_temp>$total_written_attended_temp)
$total_written_notattended+=($written_test_candidate_temp-$total_written_attended_temp); 
$total_written_completed+=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM written_tests AS A INNER JOIN resumes_tb AS B ON A.user_id=B.id  WHERE A.del=1 AND B.del!=0 AND A.job_id='$job_no_id' AND A.start_time!='0000-00-00 00:00:00' AND A.end_time!='0000-00-00 00:00:00' AND A.completed=1")); 
$total_written_timeout+=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM written_tests AS A INNER JOIN resumes_tb AS B ON A.user_id=B.id  WHERE A.del=1 AND B.del!=0 AND A.job_id='$job_no_id' AND (A.start_time='0000-00-00 00:00:00' OR A.end_time='0000-00-00 00:00:00' OR A.completed=0)"));  
$today_written_completed+=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM written_tests AS A INNER JOIN resumes_tb AS B ON A.user_id=B.id  WHERE A.del=1 AND B.del!=0 AND A.job_id='$job_no_id'  AND DATE(A.start_time)='$today_date' AND A.end_time!='0000-00-00 00:00:00' AND A.completed=1")); 
$today_written_timeout+=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM written_tests AS A INNER JOIN resumes_tb AS B ON A.user_id=B.id  WHERE A.del=1 AND B.del!=0 AND A.job_id='$job_no_id'  AND DATE(A.start_time)='$today_date' AND (A.end_time='0000-00-00 00:00:00' OR A.completed=0)")); 

/////////////////Telephonic Test/////////////////////
$total_telephonic_attended+=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM telephonic_interview_tb AS A INNER JOIN resumes_tb AS B ON A.candidate_id=B.id  WHERE A.del=1 AND B.del!=0 AND B.job_ref_no='$job_id'"));  
$today_telephonic_attended+=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM telephonic_interview_tb AS A INNER JOIN resumes_tb AS B ON A.candidate_id=B.id  WHERE A.del=1 AND B.del!=0 AND B.job_ref_no='$job_id' AND DATE(A.created_dt)='$today_date'"));  
$total_telephonic_selected+=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM telephonic_interview_tb AS A INNER JOIN resumes_tb AS B ON A.candidate_id=B.id  WHERE A.del=1 AND B.del!=0 AND B.job_ref_no='$job_id' AND A.telephonic_sel=1"));  
$today_telephonic_selected+=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM telephonic_interview_tb AS A INNER JOIN resumes_tb AS B ON A.candidate_id=B.id  WHERE A.del=1 AND B.del!=0 AND B.job_ref_no='$job_id' AND DATE(A.created_dt)='$today_date' AND A.telephonic_sel=1"));  
/////////////////Technical Test/////////////////////
$total_technical_attended+=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM telephonic_interview_tb AS A INNER JOIN resumes_tb AS B ON A.candidate_id=B.id  WHERE A.del=1 AND B.del!=0 AND B.job_ref_no='$job_id' AND A.technical_schedule!='0000-00-00 00:00:00'"));   
$today_technical_attended+=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM telephonic_interview_tb AS A INNER JOIN resumes_tb AS B ON A.candidate_id=B.id  WHERE A.del=1 AND B.del!=0 AND B.job_ref_no='$job_id' AND DATE(A.technical_schedule)='$today_date'")); 
$total_technical_selected+=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM telephonic_interview_tb AS A INNER JOIN resumes_tb AS B ON A.candidate_id=B.id  WHERE A.del=1 AND B.del!=0 AND B.job_ref_no='$job_id' AND A.telephonic_sel=1 AND A.technical_sel=1 AND 
A.technical_schedule!='0000-00-00 00:00:00'"));   
$today_technical_selected+=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM telephonic_interview_tb AS A INNER JOIN resumes_tb AS B ON A.candidate_id=B.id  WHERE A.del=1 AND B.del!=0 AND B.job_ref_no='$job_id' AND DATE(A.technical_schedule)='$today_date' AND A.technical_sel=1 AND A.telephonic_sel=1")); 


/////////////////HR Test///////////////////// 
$total_hr_selected+=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM telephonic_interview_tb AS A INNER JOIN resumes_tb AS B ON A.candidate_id=B.id  WHERE A.del=1 AND B.del!=0 AND B.job_ref_no='$job_id' AND A.telephonic_sel=1 AND A.technical_sel=1 AND 
A.technical_schedule!='0000-00-00 00:00:00' AND A.general_sel=1"));   
$today_hr_selected+=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM telephonic_interview_tb AS A INNER JOIN resumes_tb AS B ON A.candidate_id=B.id  WHERE A.del=1 AND B.del!=0 AND B.job_ref_no='$job_id' AND DATE(A.technical_schedule)='$today_date' AND A.technical_sel=1 AND A.telephonic_sel=1 AND A.general_sel=1"));

$total_hr_offer_send+=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM telephonic_interview_tb AS A INNER JOIN resumes_tb AS B ON A.candidate_id=B.id  WHERE A.del=1 AND B.del!=0 AND B.job_ref_no='$job_id' AND A.telephonic_sel=1 AND A.technical_sel=1 AND 
A.technical_schedule!='0000-00-00 00:00:00' AND A.general_sel=1 AND A.send_offer=1"));   
$today_hr_offer_send+=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM telephonic_interview_tb AS A INNER JOIN resumes_tb AS B ON A.candidate_id=B.id  WHERE A.del=1 AND B.del!=0 AND B.job_ref_no='$job_id' AND DATE(A.updated_by)='$today_date' AND A.technical_sel=1 AND A.telephonic_sel=1 AND A.general_sel=1 AND A.send_offer=1  AND A.join_date='0000-00-00'"));

$total_profile_created+=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM telephonic_interview_tb AS A INNER JOIN resumes_tb AS B ON A.candidate_id=B.id  WHERE A.del=1 AND B.del!=0 AND B.job_ref_no='$job_id' AND A.telephonic_sel=1 AND A.technical_sel=1 AND 
A.technical_schedule!='0000-00-00 00:00:00' AND A.general_sel=1 AND A.send_offer=1 AND A.profile_created=1"));   
$today_profile_created+=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM telephonic_interview_tb AS A INNER JOIN resumes_tb AS B ON A.candidate_id=B.id  WHERE A.del=1 AND B.del!=0 AND B.job_ref_no='$job_id' AND DATE(A.updated_by)='$today_date' AND A.technical_sel=1 AND A.telephonic_sel=1 AND A.general_sel=1 AND A.send_offer=1  AND A.profile_created=1"));

$total_profile_pending+=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM telephonic_interview_tb AS A INNER JOIN resumes_tb AS B ON A.candidate_id=B.id  WHERE A.del=1 AND B.del!=0 AND B.job_ref_no='$job_id' AND A.telephonic_sel=1 AND A.technical_sel=1 AND 
A.technical_schedule!='0000-00-00 00:00:00' AND A.general_sel=1 AND A.send_offer=1 AND A.profile_created=0"));    



}
 


?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP  echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['date_range']; ?>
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
			 				  
							  
						  <div class="form">
						  
		
			 <form method='post' action='#'  class="cmxform form-horizontal tasi-form" onSubmit='return validate_form(this)' enctype='multipart/form-data' >
	
	
	<div class="form-group ">
	<section class="panel">
                                          <label for="position" class="control-label col-sm-2">Position<span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
										  <select class="form-control  input-sm" name="job_ref_no" id="job_ref_no"  required  onchange="this.form.submit()">
										  
	
                                              <option value="">--Select One--</option>
											   <?PHP  
	  	$sql_sel = "SELECT id, job_ref_no, job_title,job_enable FROM job_post_tb WHERE del = 1 AND job_ref_no!='' AND job_enable>0 AND job_enable<3 ORDER BY job_enable ASC, job_ref_no DESC";
		//echo $sql_sel;
	$result_sel = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sel);
	while (($rows_sel=mysqli_fetch_array($result_sel))!=false)
	{ 
	 $id =$rows_sel[0];
	 $job_ref_no =$rows_sel[1];
         $job_title =$rows_sel[2];
		 $job_enable =$rows_sel[3];
         $job_title=stripslashes($job_title);
	  if($job_enable==2)
	  $bgcolor="style='background-color:#BDF4D5;' ";
	  else
	  $bgcolor="";
	 if($_POST['job_ref_no']==$job_ref_no)
	 echo"<option value='$job_ref_no' selected $bgcolor>$job_ref_no - $job_title</option>";	
	 else
	  echo"<option value='$job_ref_no' $bgcolor>$job_ref_no - $job_title</option>";	
		} ?>
											 
                                      
			</select>
			
			
                                              
                                          </div>
                               </section>       </div>
									  
						
							<div class="form-group ">
							 
						<div class="col-lg-3">
						<section class="panel job-widget">
							<header class="panel-body progress-panel">
								<div class="task-progress">
									<h1 style="margin-bottom:10px;">Job Details</h1>              
								</div> 
							</header>
							<div class="list-group text-center">
								<?PHP echo $job_title_div; ?>
							</div>
						</section>
						</div> 
						 
						<div class="col-lg-3">
						<section class="panel job-widget">
							<header class="panel-body progress-panel">
								<div class="task-progress">
									<h1 style="margin-bottom:10px;">Overview</h1>              
								</div> 
							</header>
							<div class="list-group">
								<table width="197" border="0" cellspacing="0" cellpadding="0" class="table table-bordered">
							<tr>
							<td width="108" >Posted Date</td>
							<td width="89" ><?PHP echo $over_post_date; ?></td>
							</tr>
							<tr>
							<td >End Date</td>
							<td ><?PHP echo $over_last_date; ?></td>
							</tr>
							<tr>
							<td ># of Posted </td>
							<td ><?PHP echo $posted_resume; ?></td>
							</tr>
							<tr>
							<td ># of Temp</td>
							<td ><?PHP echo $resume_temp; ?></td>
							</tr>
							<tr>
							<td ># of Confirmation</td>
							<td ><?PHP echo $resume_confirm; ?></td>
							</tr>
							<tr>
							<td >Source</td>
							<td ><?PHP echo $max_source_name; ?></td>
							</tr>
							</table>
							</div>
						</section>
						</div> 
						
						<div class="col-lg-3">
						<section class="panel job-widget">
							<header class="panel-body progress-panel">
								<div class="task-progress">
									<h1 style="margin-bottom:10px;">Rating</h1>              
								</div> 
							</header>
							<div class="list-group">
								<table width="197" border="0" cellspacing="0" cellpadding="0" class="table table-bordered">
      <tr>
        <td width="108">
		<img src="img/star.png" width="14" height="14" />
		<img src="img/star.png" width="14" height="14" />
		<img src="img/star.png" width="14" height="14" />
		<img src="img/star.png" width="14" height="14" />
		<img src="img/star.png" width="14" height="14" /></td>
        <td width="89"><?PHP echo $rating_star_5; ?></td>
      </tr>
	  
      <tr>
        <td>
		<img src="img/star.png" width="14" height="14" />
		<img src="img/star.png" width="14" height="14" />
		<img src="img/star.png" width="14" height="14" />
		<img src="img/star.png" width="14" height="14" /></td>
        <td><?PHP echo $rating_star_4; ?></td>
      </tr>
      <tr>
        <td>
		<img src="img/star.png" width="14" height="14" />
		<img src="img/star.png" width="14" height="14" />
		<img src="img/star.png" width="14" height="14" /></td>
        <td><?PHP echo $rating_star_3; ?></td>
      </tr>
      <tr>
        <td>
		<img src="img/star.png" width="14" height="14" />
		<img src="img/star.png" width="14" height="14" /></td>
        <td><?PHP echo $rating_star_2; ?></td>
      </tr>
      <tr>
        <td>
		<img src="img/star.png" width="14" height="14" /></td>
        <td><?PHP echo $rating_star_1; ?></td>
      </tr>
      <tr>
        <td>
		<img src="img/empty_star.png" width="14" height="14" /></td>
        <td><?PHP echo $rating_star_0; ?></td>
      </tr>
    </table>
							</div>
						</section>
						</div>
						
						<div class="col-lg-3">
						<section class="panel job-widget">
							<header class="panel-body progress-panel">
								<div class="task-progress">
									<h1 style="margin-bottom:10px;">Percentage</h1>              
								</div> 
							</header>
							<div class="list-group">
								<table width="197" border="0" cellspacing="0" cellpadding="0" class="table table-bordered">
      <tr>
        <td width="108">&gt;90</td>
        <td width="89"><?PHP echo $per_90; ?></td>
      </tr>
	  <tr>
        <td>&gt;85</td>
        <td><?PHP echo $per_85; ?></td>
      </tr>
      <tr>
        <td>&gt;80</td>
        <td><?PHP echo $per_80; ?></td>
      </tr>
      <tr>
        <td>&gt;75</td>
        <td><?PHP echo $per_75; ?></td>
      </tr>
      <tr>
        <td>&gt;70</td>
        <td><?PHP echo $per_70; ?></td>
      </tr>
      <tr>
        <td>&lt;70</td>
        <td><?PHP echo $per_65; ?></td>
      </tr>
    </table>
							</div>
						</section>
						</div>
				  			  
							</div>		
							
							
							<div class="form-group ">
							 
						<div class="col-lg-3">
						<section class="panel job-widget">
							<header class="panel-body progress-panel">
								<div class="task-progress">
									<h1 style="margin-bottom:10px;">Experience</h1>              
								</div> 
							</header>
							<div class="list-group">
								<table width="197" border="0" cellspacing="0" cellpadding="0" class="table table-bordered">
      <tr>
        <td width="108">&gt; 24</td>
        <td width="89"><?PHP echo $exp_5; ?></td>
      </tr>
      <tr>
        <td>19-24</td>
        <td><?PHP echo $exp_4; ?></td>
      </tr>
      <tr>
        <td>13-18</td>
        <td><?PHP echo $exp_3; ?></td>
      </tr>
      <tr>
        <td>07-12</td>
        <td><?PHP echo $exp_2; ?></td>
      </tr>
      <tr>
        <td>01-06</td>
        <td><?PHP echo $exp_1; ?></td>
      </tr>
      <tr>
        <td>0</td>
        <td><?PHP echo $exp_0; ?></td>
      </tr>
    </table>
							</div>
						</section>
						</div>
						<div class="col-lg-3">
						<section class="panel job-widget">
							<header class="panel-body progress-panel">
								<div class="task-progress">
									<h1 style="margin-bottom:10px;">Screening</h1>              
								</div> 
							</header>
							<div class="list-group">
							<table width="197" border="0" cellspacing="0" cellpadding="0" class="table table-bordered">
      <tr>
        <td width="108" >Total</td>
        <td width="89"><?PHP echo $screen_total+0; ?></td>
      </tr>
	  <tr>
        <td>First Time Post</td>
        <td><?PHP echo $first_post+0; ?></td>
      </tr>
      <tr>
        <td>Repeated</td>
        <td><?PHP echo $repeated_post+0; ?></td>
      </tr>
     
      <tr>
        <td>Written Test</td>
        <td><?PHP echo $written_test_candidate+0; ?></td>
      </tr>
	   <tr>
        <td>Telephonic Int</td>
        <td><?PHP echo $telephonic_sel+0; ?></td>
      </tr>
      <tr>
        <td>Technical</td>
        <td><?PHP echo $technical_sel+0; ?></td>
      </tr>
	  <tr>
        <td>HR</td>
        <td><?PHP echo $general_sel+0; ?></td>
      </tr>
    </table>
	 
								
							</div>
						</section>
						</div>
						<div class="col-lg-3">
						<section class="panel job-widget">
							<header class="panel-body progress-panel">
								<div class="task-progress">
									<h1 style="margin-bottom:10px;">Online Test</h1>              
								</div> 
							</header>
							<div class="list-group">
							<table width="199" border="0" cellspacing="0" cellpadding="0" class="table table-bordered">
      <tr>
        <td nowrap>&nbsp;</td>
        <td><strong>#</strong></td>
        <td><strong>Today</strong></td>
      </tr>
      <tr>
        <td width="108" nowrap>Approved</td>
        <td width="89"><?PHP echo $written_test_candidate; ?></td>
        <td width="89">-</td>
      </tr>
      <tr>
        <td nowrap>Attended</td>
        <td><?PHP echo $total_written_attended; ?></td>
        <td><?PHP echo $today_written_attended; ?></td>
      </tr>
      <tr>
        <td nowrap>Not Attended</td>
        <td><?PHP echo $total_written_notattended+0; ?></td>
        <td>-</td>
      </tr>
      <tr>
        <td nowrap>Completed</td>
        <td><?PHP echo $total_written_completed; ?></td>
        <td><?PHP echo $today_written_completed; ?></td>
      </tr>
      <tr>
        <td nowrap>TimeOut</td>
        <td><?PHP echo $total_written_timeout; ?></td>
        <td><?PHP echo $today_written_timeout; ?></td>
      </tr> 
    </table>
	 
								
							</div>
						</section>
						</div>
						
						<div class="col-lg-3">
						<section class="panel job-widget">
							<header class="panel-body progress-panel">
								<div class="task-progress">
									<h1 style="margin-bottom:10px;">Telephonic</h1>              
								</div> 
							</header>
							<div class="list-group">
								<table width="197" border="0" cellspacing="0" cellpadding="0" class="table table-bordered">
    <tr>
      <td width="108">&nbsp;</td>
      <td width="89"><strong>#</strong></td>
      <td width="89"><strong>Today</strong></td>
    </tr>
	<tr>
      <td>Attended</td>
      <td><?PHP echo $total_telephonic_attended; ?></td>
      <td><?PHP echo $today_telephonic_attended; ?></td>
	</tr>
    <tr>
      <td> Selected </td>
      <td><?PHP echo $total_telephonic_selected; ?></td>
      <td><?PHP echo $today_telephonic_selected; ?></td>
    </tr>
  </table>
 
							</div>
						</section>
						</div>
						 
							</div>  
							
								<div class="form-group ">
								<div class="col-lg-3">
						<section class="panel job-widget">
							<header class="panel-body progress-panel">
								<div class="task-progress">
									<h1 style="margin-bottom:10px;">Technical</h1>              
								</div> 
							</header>
							<div class="list-group">
								<table width="197" border="0" cellspacing="0" cellpadding="0" class="table table-bordered">
    <tr>
      <td>&nbsp;</td>
      <td><strong>#</strong></td>
      <td><strong>Today</strong></td>
    </tr>
    <tr>
      <td width="108">Attended</td>
      <td width="89"><?PHP echo $total_technical_attended; ?></td>
      <td width="89"><?PHP echo $today_technical_attended; ?></td>
    </tr>
    <tr>
      <td>Selected </td>
      <td><?PHP echo $total_technical_selected; ?></td>
      <td><?PHP echo $today_technical_selected; ?></td>
    </tr>
  </table>
   
							</div>
						</section>
						</div>
					        	<div class="col-lg-3">
						<section class="panel job-widget">
							<header class="panel-body progress-panel">
								<div class="task-progress">
									<h1 style="margin-bottom:10px;">HR</h1>              
								</div> 
							</header>
							<div class="list-group">
								<table width="197" border="0" cellspacing="0" cellpadding="0" class="table table-bordered">
    <tr>
      <td>&nbsp;</td>
      <td><strong>#</strong></td>
      <td><strong>Today</strong></td>
    </tr> 
	  <tr>
      <td>Attended </td>
      <td><?PHP echo $total_technical_selected; ?></td>
      <td><?PHP echo $today_technical_selected; ?></td>
    </tr>
    <tr>
      <td>Hr Selected </td>
      <td><?PHP echo $total_hr_selected; ?></td>
      <td><?PHP echo $today_hr_selected; ?></td>
    </tr>
	    
  </table>
  
 
							</div>
						</section>
						</div>
						
						<div class="col-lg-3">
						<section class="panel job-widget">
							<header class="panel-body progress-panel">
								<div class="task-progress">
									<h1 style="margin-bottom:10px;">Offers</h1>              
								</div> 
							</header>
							<div class="list-group">
								<table width="197" border="0" cellspacing="0" cellpadding="0" class="table table-bordered">
    <tr>
      <td>&nbsp;</td>
      <td><strong>#</strong></td>
      <td><strong>Today</strong></td>
    </tr> 
     <tr>
      <td>Offer Send </td>
      <td><?PHP echo $total_hr_offer_send; ?></td>
      <td><?PHP echo $today_hr_offer_send; ?></td>
    </tr>
    <tr>
      <td>Offered</td>
      <td><?PHP echo $total_profile_created; ?></td>
      <td><?PHP echo $today_profile_created; ?></td>
    </tr>
	<tr>
      <td>Pending</td>
      <td><?PHP echo $total_profile_pending; ?></td>
      <td>-</td>
    </tr>
  </table>
  
 
							</div>
						</section>
						</div>
								</div>
	</form>
  
  
  
  
                                  
                              </div>
						  <?PHP  echo $report ?>
						   </div>
       
			   
			     
				 </aside>   
							  
              </div>
			  
			  
            
          </section>
      </section>
      <!--main content end-->
  </section>

   <?PHP  echo $basic_js_details_array['basic'].$basic_js_details_array['date_time_picker'].$basic_js_details_array['advance']; ?>



  </body>
</html>