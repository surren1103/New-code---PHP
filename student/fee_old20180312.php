<?PHP 
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
include_once('student_attendance.php');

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
		<?PHP   echo $basic_style_details_array['basic']; ?>
    <style>
    .shide{ display:none; }
   
    </style>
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
			   <!-- Popup message-->



             <?PHP
             $sql_search="SELECT * FROM student_profile_tb WHERE del=1 AND register_no='$a_username' ";
             $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
             $row_stu=mysqli_fetch_array($result_search);
             $u_sid=$row_stu['id'];
             $u_admission_no=$row_stu['admission_no'];
             $u_course_id=$row_stu['course_id'];
             $u_uregister_no=$row_stu['uregister_no'];
             $u_register_no=$row_stu['register_no'];
             $u_student_name=$row_stu['student_name'];
             $u_student_initial=$row_stu['student_initial'];
			 
			 
			
			

             $sql_course='SELECT course_name, degree_name, department_name, course_duration FROM basic_setup_course_tb WHERE id="'.$u_course_id.'" ';
             $result_course=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_course);
             $row_course=mysqli_fetch_array($result_course);
             $bs_course_name=$row_course['course_name'];
             $bs_degree_name=$row_course['degree_name'];
             $bs_department_name=$row_course['department_name'];
             $bs_course_duration=$row_course['course_duration'];
             $bs_degree_name=stripslashes($bs_degree_name).(trim($bs_department_name)?" - ".stripslashes($bs_department_name):"");

             $internship_flag=0;
             if($bs_course_name=='U.G')
             {
               $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$u_sid' AND current_year='$bs_course_duration' AND course_id='$u_course_id'");
               $row_ac=mysqli_fetch_array($sql_ac);
               $ua_id =$row_ac['id'];
               $ua_current_year=$row_ac['current_year'];
               $ua_academic_type=$row_ac['academic_type'];
               $ua_academic_year=$row_ac['academic_year'];
               if($ua_current_year)
               {
               $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM basic_subject_batch_tb WHERE course_id="'.$u_course_id.'" AND academic_year="'.$ua_academic_year.'" AND current_year="'.$ua_current_year.'" AND academic_type="'.$ua_academic_type.'" AND ( roll_no="'.$u_register_no.'" OR roll_no LIKE "'.$u_register_no.',%" OR roll_no LIKE "%,'.$u_register_no.'" OR roll_no LIKE "%,'.$u_register_no.',%") AND del=1'));
                $ref_student_batch=$sql_batch[0];
                $ref_academic_year=$ua_academic_year;
                $ref_course_name=$bs_course_name;
                $ref_course_id=$u_course_id;
                $ref_current_year=$ua_current_year;
                $ref_academic_type=$ua_academic_type;
                $ref_student_no=$u_sid;
                $internship_flag=1;

               }

             }

             if($internship_flag==0){



             $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
             $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
             $row_c_academic=mysqli_fetch_array($result_c_academic);
             $academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
             $academic_year_array['P.G']=$row_c_academic['pg_academic_year'];
             $ac_year=$academic_year_array[$bs_course_name];
             $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$u_sid' AND academic_year='$ac_year' AND course_id='$u_course_id'");
             $row_ac=mysqli_fetch_array($sql_ac);
             $ua_id =$row_ac['id'];
             $ua_current_year=$row_ac['current_year'];
             $ua_academic_type=$row_ac['academic_type'];

             $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM basic_subject_batch_tb WHERE course_id="'.$u_course_id.'" AND academic_year="'.$ac_year.'" AND current_year="'.$ua_current_year.'" AND academic_type="'.$ua_academic_type.'" AND ( roll_no="'.$u_register_no.'" OR roll_no LIKE "'.$u_register_no.',%" OR roll_no LIKE "%,'.$u_register_no.'" OR roll_no LIKE "%,'.$u_register_no.',%") AND del=1'));
             $ref_student_batch=$sql_batch[0];
             $ref_academic_year=$ac_year;
             $ref_course_name=$bs_course_name;
             $ref_course_id=$u_course_id;
             $ref_current_year=$ua_current_year;
             $ref_academic_type=$ua_academic_type;
             $ref_student_no=$u_sid;
             }


             ?>
             <div class="col-xs-12">
             <section class="panel">
             <div class="col-xs-12">
             <div class="panel-body">
             <div class="form form-horizontal tasi-form">
             <div class="form-group ">
             <div class="row">
             <div class="col-xs-12 nopadding">
             <div class="col-xs-12" id="request_form" >
              <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
               <h4><?PHP echo $menu_details[0] ?></h4>

             <?PHP
            if($ref_student_no)
			{ 
			$final_fee_name_details=array(); 
			$sql="SELECT * FROM  fee_label_master WHERE  del=1 ORDER BY fee_order ASC";
			$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
			while(($rows=mysqli_fetch_array($result))!=false)
			{
				$id=$rows['id'];
				$category_name=$rows['fee_name'];
				$final_fee_name_details[$id]=stripslashes($category_name); 
			}


			$paid_date_ref=strtotime(date('Y-m-d')); 
			$course_id=$row_stu['course_id'];
			$st_id=$row_stu['id'];
			$register_no=$row_stu['register_no'];
			$student_name=$row_stu['student_name'];
			$student_initial=$row_stu['student_initial'];
			$admission_date=$row_stu['admission_date'];
			$admission_year=$row_stu['academic_year'];
			$admission_source=$row_stu['admission_source'];
			$scholar_ship=$row_stu['scholar_ship'];
			$caste_scholar_ship=($row_stu['first_graduate']==1?'firstgraduate':$row_stu['caste_scholar_ship']);

	 
			$ref_course_name=$row_course['course_name'];
			$full_part_time=$row_course['full_part_time'];
			$degree_name=$row_course['degree_name'];
			$department_name=$row_course['department_name'];
			$course_duration=$row_course['course_duration'];
			$academic_year_ref=$ref_academic_year;
			$sql_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM student_academic_tb WHERE  del=1 AND s_id="'.$st_id.'" AND course_id="'.$course_id.'"');
			$academic_search_string='';
			$academic_search_string1='';
			$class_array_string=array();
			while(($row_academic=mysqli_fetch_array($sql_academic))!=false)
			{
				$stu_academic_year=$row_academic['academic_year'];
				$stu_class=$row_academic['current_year'];
				if(substr($academic_year_ref,0,4)>=substr($stu_academic_year,0,4))
				{
				$class_array_string[$stu_class]=$stu_academic_year;
				$academic_search_string.=" (admission_year='$admission_year' AND class_year='$stu_class') OR";
				$academic_search_string1.=" (A.admission_year='$admission_year' AND A.class_year='$stu_class') OR";
				}
			}
			if($academic_search_string)
			{
			$academic_search_string=" AND (".substr($academic_search_string,0,-2).") ";
			$academic_search_string1=" AND (".substr($academic_search_string1,0,-2).") ";
			$academic_search_string.=" AND (fee_for='$admission_source' OR fee_for='') ";
			$academic_search_string1.=" AND (A.fee_for='$admission_source' OR A.fee_for='') ";
			if($scholar_ship==1 && $caste_scholar_ship)
			{
				$academic_search_string.=" AND (fee_caste='' OR 
				(fee_include!='except' AND ( fee_caste='".$caste_scholar_ship."' OR  fee_caste LIKE '".$caste_scholar_ship.",%' OR  fee_caste LIKE '%,".$caste_scholar_ship."' OR fee_caste LIKE '%,".$caste_scholar_ship.",%' ) )  OR 
				(fee_include='except' AND  fee_caste!='".$caste_scholar_ship."' AND  fee_caste NOT LIKE '".$caste_scholar_ship.",%' AND  fee_caste NOT LIKE '%,".$caste_scholar_ship."' AND fee_caste NOT LIKE '%,".$caste_scholar_ship.",%'   ) 
				)";

				$academic_search_string1.=" AND (A.fee_caste='' OR 
				(A.fee_include!='except' AND ( A.fee_caste='".$caste_scholar_ship."' OR  A.fee_caste LIKE '".$caste_scholar_ship.",%' OR  A.fee_caste LIKE '%,".$caste_scholar_ship."' OR A.fee_caste LIKE '%,".$caste_scholar_ship.",%' ) )  OR 
				(A.fee_include='except' AND  A.fee_caste!='".$caste_scholar_ship."' AND  A.fee_caste NOT LIKE '".$caste_scholar_ship.",%' AND  A.fee_caste NOT LIKE '%,".$caste_scholar_ship."' AND A.fee_caste NOT LIKE '%,".$caste_scholar_ship.",%'   ) 
				)";
			}
			else
			{
				$academic_search_string.=" AND (fee_caste='' OR (fee_include='except' AND fee_caste!='' ) )";
				$academic_search_string1.=" AND (A.fee_caste='' OR (A.fee_include='except' AND A.fee_caste!='' ) )";
			} 


			$fee_counter=0;
			$ref_fee_header_details='';
			$ref_fee_details='';

			$sql_t="SELECT DISTINCT(A.fee_type), B.fee_id, B.fee_type from fee_name_master AS A INNER JOIN fee_type_master AS B ON A.fee_type=B.id WHERE A.del=1 AND A.course_id='$course_id' $academic_search_string1  ORDER BY  B.fee_order ASC,  A.fee_order ASC";
			$result_t=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_t);
			$form_data=array();
			$fee_type_array=array();
			while(($rows_t=mysqli_fetch_array($result_t))!=false)
			{
			$ref_fee_type=$rows_t[0];
			$rfee_id=$rows_t[1];
			$rfee_type=$rows_t[2];
			$fee_type_str=stripslashes($rfee_type);
			$fee_type_array[$ref_fee_type]=$rfee_type;
			$r_conter=0;

			$previous_class_year='';
			$sql="SELECT * from fee_name_master WHERE del=1  AND course_id='$course_id' AND fee_type='$ref_fee_type' $academic_search_string ORDER BY class_year ASC, fee_order ASC";
			$row_conter=0;
			$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
			while(($rows=mysqli_fetch_array($result))!=false)
			{
			$fee_id=$rows['id'];
			$fee_name=$rows['fee_name'];
			$fee_amount=$rows['fee_amount'];
			$fee_for=$rows['fee_for'];
			$f_class_year=$rows['class_year'];

			$fee_due_date=$rows['fee_due_date'];
			$fee_fine_amount=$rows['fee_fine_amount'];
			$fee_fine_type=$rows['fee_fine_type'];

			$total_fee_fine=0;
			if($fee_due_date  && $fee_due_date!='0000-00-00' && $fee_fine_amount && $paid_date_ref>strtotime($fee_due_date))
			{
			if($fee_fine_type=='one_time')
			$total_fee_fine=$fee_fine_amount;
			else
			{ 
			$start = strtotime($fee_due_date);
			$end = $paid_date_ref;
			$total_fine_days = ceil(abs($end - $start) / 86400);
			$total_fee_fine=$fee_fine_amount*$total_fine_days;
			}	   
			}



			$fee_name=stripslashes($fee_name);

		 

			$sql_student_fee="SELECT * FROM student_fee  where  del =1 AND fee_id='$fee_id' AND register_no='$register_no'  ORDER BY paid_date ASC";
			$paid_amount=0;
			$payment_no=0;
			$result_student_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student_fee);
			while(($row_student_fee=mysqli_fetch_array($result_student_fee))!=false)
			{
			$paid_date_1=$row_student_fee['paid_date'];
			$paid_amt_1=$row_student_fee['fee_amount'];
			$paid_amount+=$paid_amt_1;
			$payment_no++;
			}

			$fee_amt_total['total']+=$fee_amount;
			$fee_amt_total['paid']+=$paid_amount;
			if($paid_amount<$fee_amount)
			{

				
				 $total_amt=$fee_amount-$paid_amount;
				 $form_data[$f_class_year][$ref_fee_type][]=' 
					 <td class="academic_fee_type">'.$final_fee_name_details[$fee_name].'</td>
					 <td class="academic_fee_amount" align="right">'.IND_money_format($fee_amount).'</td>
					  <td class="academic_fee_amount" align="right" >'.IND_money_format($paid_amount).'</td>
					  <td class="academic_fee_amount" align="right" style="color:#FF0000;">'.IND_money_format($total_amt).'</td>
					  </tr>'; 
				$fee_amt_total['unpaid']+=$total_amt;

			}
			else if($academic_year_ref==$class_array_string[$f_class_year])
			{
				 
			$form_data[$f_class_year][$ref_fee_type][]='  
						 <td class="academic_fee_type">'.$final_fee_name_details[$fee_name].' </td>
						 <td class="academic_fee_amount"  align="right">'.IND_money_format($fee_amount).'</td>
						  <td class="academic_fee_amount"  align="right" >'.IND_money_format($paid_amount).'</td>  
						  <td class="academic_fee_amount"  align="right" style="color:#009933;" >Paid</td>  
					   </tr>';
								 $r_conter++;
			}
			}

			

			}
			
			if(sizeof($form_data)>0)
			{
			
				$ref_fee_details='
             <div class="col-sm-6"> <table width="100%" border="0" cellpadding="4" cellspacing="0" class="table table-bordered">
				<tr>
						<th height="30" width="10%" bgcolor="#CCCCCC" nowrap > # </th>
						<th width="45%" bgcolor="#CCCCCC"> Name </th>
						<th width="15%" bgcolor="#CCCCCC"> Amount </th>
						<th width="15%" bgcolor="#CCCCCC"> Paid </th>
						<th width="15%" bgcolor="#CCCCCC"> Pending </th>
				</tr>';
				$counter=0;
				foreach($form_data as $fyear => $ftype_details)
				{
					$ref_fee_details.='<tr bgcolor="#F0D8D3"><td colspan="5" class="database_content" height="25"><strong>'.convertNYear($f_class_year,$ref_course_name).' Year</strong> | '.$class_array_string[$f_class_year].' </td></tr>';
					foreach($ftype_details as $ftype => $fee_details)
					{
						$ref_fee_details.='<tr bgcolor="#F4F4F4"><td colspan="5" class="database_content" height="25">'.$fee_type_array[$ftype].' </td></tr>';
						foreach($fee_details as $fee_data)
						{
							$ref_fee_details.='<tr><td class="database_content" height="25">'.(++$counter).'</td>'.$fee_data;
						}
					}
				}
							
				if($counter>1)			
				$ref_fee_details.=' <tr>
						<td height="30" bgcolor="#DDD" nowrap colspan="2" align="right"> <strong>Total</strong> </td>
						<td bgcolor="#DDD" align="right"><strong>'.IND_money_format($fee_amt_total['total']).'</strong></td>
						<td bgcolor="#DDD" align="right"><strong>'.IND_money_format($fee_amt_total['paid']).'</strong></td>
						<td bgcolor="#DDD" align="right"><strong>'.IND_money_format($fee_amt_total['unpaid']).'</strong></td>
				</tr>';
				
				$ref_fee_details.='</table></div> ';
			}
			

			}
			else
			{
			$ref_fee_details="<span class='search_report'>Invalid Roll Number</span>"; 
			}
 
			}

			echo $ref_fee_details;
             ?>
          

            
 
             </form>
              </div>




             </div>

             </div>
             </div>
             </div>
             <?PHP  echo $report ?>
             </div></div>
                   </section>
             </div>

           </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>



   <?PHP function call_remarks($pass_status, $mark_per)
   {
   if($pass_status=='PASS')
   {
   if($mark_per>=95)
   {
   $grade='Outstanding Performance! Keep it up.';
   }
   else if($mark_per>=90)
   {
   $grade='Excellent Performance! Try to achieve outstanding scores.';
   }
   else if($mark_per>=75)
   {
   $grade='Very Good Performance!  Try to achieve more scores.';
   }
   else if($mark_per>=70)
   {
   $grade='Good Performance!  Try to achieve more scores.';
   }
   else
   {
   $grade='You have secured average scores, you can put in your potential to score more.';
   }
   }
   else
   $grade='You need to do well with writing to get good scores.';
   return $grade;
   }

     echo $basic_js_details_array['basic'];?>

  </body>
</html>
