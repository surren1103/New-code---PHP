<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE);
$a_username=$_SESSION['empusername_login'];
require('widget.php');

$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND id=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array1['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array1['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array1['P.G']['regular']=$row_c_academic['pg_academic_year']; 

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP  echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'] ?>
  <style>
   .clevent{ cursor:pointer; }
   .dashboard-panel{ height:520px; }
    .panel-body-height{padding:15px;height: 150px;}
   .pie-foot.lib{width:100%; white-space:nowrap; overflow:hidden; text-overflow: ellipsis; }
      .library_count{ height:70px; }
      .library_count p{font-size: 20px; line-height: 20px; clear: both; color: #333; }
      .library_count p small{ font-size: 15px; color:#999;  }
      .library_count p.subFee{font-size: 15px; line-height:17px; clear: both; color: #333; font-weight: normal;  padding: 0px; margin:0px; }
      .library_count p.subFee small{ color:#999;  }
   </style>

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
      <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
		   <?PHP   echo $breadcrumb_details ?>
     </form>
     <div class="row">
<?PHP echo   $pageloader ?>
	 <aside class="profile-info container col-lg-12 page_container">
     <div class="col-lg-12"> 
         <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data"  method="post" >
         <div class="row">
             <div class="col-lg-7"></div>
          <div class="col-lg-5">
            <div class="input-group input-group-md">
                <span class="input-group-addon" id="sizing-addon1">U.G(R)</span>
                <select class="form-control" name="ug_regular" aria-describedby="sizing-addon1">
                    <?PHP 
                        $year_list=array('2017','2018','2018');
                        $academic_year_array=$academic_year_array1;
                        for($i=substr($academic_year_array1['U.G']['regular'],0,4);$i>=$year_list[0];$i--){
                            $ac_year=$i.'-'.($i+1);
                            if($ac_year==$_POST['ug_regular']){
                             $academic_year_array['U.G']['regular']=$ac_year;
                             echo '<option value="'.$ac_year.'" selected>'.$ac_year.'</option>';
                            }
                            else
                            echo '<option value="'.$ac_year.'">'.$ac_year.'</option>';
                        }
                    ?>
                </select>
                <span class="input-group-addon" id="sizing-addon2">U.G(A)</span>
                <select class="form-control" name="ug_additional" aria-describedby="sizing-addon2">
                    <?PHP 
                        for($i=substr($academic_year_array1['U.G']['additional'],0,4);$i>=$year_list[1];$i--){
                            $ac_year=$i.'-'.($i+1);
                            if($ac_year==$_POST['ug_additional']){
                             $academic_year_array['U.G']['additional']=$ac_year;
                             echo '<option value="'.$ac_year.'" selected>'.$ac_year.'</option>';
                            }
                            else
                            echo '<option value="'.$ac_year.'">'.$ac_year.'</option>';
                        }
                    ?>
                </select>
                <span class="input-group-addon" id="sizing-addon3">P.G</span>
                <select class="form-control" name="pg_regular" aria-describedby="sizing-addon3">
                    <?PHP 
                        for($i=substr($academic_year_array1['P.G']['regular'],0,4);$i>=$year_list[1];$i--){
                            $ac_year=$i.'-'.($i+1);
                            if($ac_year==$_POST['pg_regular']){
                             $academic_year_array['P.G']['regular']=$ac_year;
                             echo '<option value="'.$ac_year.'" selected>'.$ac_year.'</option>';
                            }
                            else
                            echo '<option value="'.$ac_year.'">'.$ac_year.'</option>';
                        }
                    ?>
                </select>
                
              <span class="input-group-btn">
                <button class="btn btn-info" type="submit" >Go</button>
              </span>
            </div><!-- /input-group -->
              <br>
          </div>
         </div>
         </form>
<?PHP

$sql_t="SELECT DISTINCT(A.fee_type), B.fee_id, B.fee_type from fee_name_master AS A INNER JOIN fee_type_master AS B ON A.fee_type=B.id WHERE A.del=1  ORDER BY  B.fee_order ASC,  A.fee_order ASC";
$result_t=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_t);
$fee_category_array=array();
$final_total_fee_amt[0]='<table class="table table-bordered" ><thead><tr><th width="20%">Course</th><th width="10%">Total</th>';
while(($rows_t=mysqli_fetch_array($result_t))!=false)
{
$ref_fee_type=$rows_t[0];
$rfee_id=$rows_t[1];
$rfee_type=$rows_t[2];
$fee_category_array[$ref_fee_type]=$rfee_type;
$final_total_fee_amt[0].='<th width="10%">'.$rfee_type.'</th>';
}
$final_total_fee_amt[0].='</tr></thead><tbody>';



$course_array=array("U.G___regular", "U.G___additional","P.G___regular");
$current_date=date('Y-m-d');
foreach($course_array as $crs_abatch)
{
    $crs_abatch_list=explode('___',$crs_abatch); 
    $crs_name = $crs_abatch_list[0];
    $crs_type = $crs_abatch_list[1]; 
    
     echo $crs_name;
     echo $crs_type;
    
	$sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND course_name="'.$crs_name.'" ORDER BY c_order ASC';
	$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section); 
	$final_course_wise_fee=array();
	$ac_year=$academic_year_array[$crs_name][$crs_type]; 
    
    $sql_adt=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT from_date FROM  basic_setup_academic WHERE course_name='$crs_name' AND academic_year='$ac_year' AND academic_batch='$crs_type' AND del=1"));
    $hf_date=$sql_adt[0];
    
    if($hf_date && $hf_date!='0000-00-00')
        $hf_date=date('Y-m-d',strtotime($hf_date));
    else
        $hf_date=substr($ac_year,0,4).'-06-01';
    
    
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
		 
 


		for($i=1;$i<=$course_duration;$i++)
		{
			$cyear=$i;
			$cyear_label=convertNYear($cyear, $course_name);
			
			$final_course_wise_fee[$cyear]['name']=$cyear_label.' Year ';
            
            
            
			
			$f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id, A.register_no, A.academic_year, A.admission_source, A.scholar_ship, A.caste_scholar_ship, A.first_graduate, A.acmec_trust, A.tf_amount, A.acmec_amount  FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND A.course_id='$c_id' AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$current_date')   AND B.del=1  AND B.course_id='$c_id' AND B.academic_year='$ac_year' AND B.current_year='$cyear' AND B.academic_batch='$crs_type'");
		
			$acmec_pending_amount=0;
			while(($f_row_stu=mysqli_fetch_array($f_result_stu))!=false)
			{
				$stu_id=$f_row_stu[0];
				$stu_rno=$f_row_stu[1];
				$stu_adm_year=$f_row_stu[2];
			    $stu_adm_src=$f_row_stu[3];
			    $stu_scholar=$f_row_stu[4];
			    $stu_scholar_com=($f_row_stu[6]==1?'firstgraduate':$f_row_stu[5]);
			    //$stu_scholar_com=($f_row_stu[7]==1?'acmec_tst':$f_row_stu[5]);
                $stu_tf_amount=$f_row_stu[8];
				$stu_acmec_amount=$f_row_stu[9];
			//	echo $stu_id."^^^".$stu_acmec_amount."<br>";
				
				$sql_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT academic_year, academic_type FROM student_academic_tb WHERE  del=1 AND s_id="'.$stu_id.'" AND course_id="'.$c_id.'" AND current_year="'.$cyear.'" AND academic_batch="'.$crs_type.'" ORDER BY academic_year DESC');
				$class_array_string=array();
				while(($row_academic=mysqli_fetch_array($sql_academic))!=false)
				{
					$stu_academic_year=$row_academic['academic_year']; 
					$stu_ac_type=$row_academic['academic_type'];
					$class_array_string[$stu_academic_year]=$stu_ac_type; 
					 
				}
				$stu_final_actype=$class_array_string[$ac_year];
              
            
				
				if($stu_final_actype)
				{
					
					$room_query="SELECT A.room_id, C.block_id FROM hostel_rooms_tb AS A INNER JOIN  student_hostel_tb AS B ON A.id=B.room_no INNER JOIN hostel_blocks_tb AS C ON B.block_no=C.id where  A.del =1 AND B.del =1 AND C.del =1 AND B.s_id='$stu_id' AND (B.to_month>='$hf_date' OR B.to_month='0000-00-00')  " ;
					$room_result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $room_query);
					$room_rows = mysqli_fetch_array($room_result);
					$room_id = $room_rows[0]; 

					
					$academic_search_string=" AND (admission_year='$stu_adm_year' AND class_year='$cyear'  AND (academic_type='".$stu_final_actype."' OR  academic_type LIKE '".$stu_final_actype.",%' OR  academic_type LIKE '%,".$stu_final_actype."' OR academic_type LIKE '%,".$stu_final_actype.",%' )) AND (fee_for='$stu_adm_src' OR fee_for='') ";
				
					
					
					$ind_paid_amt=array();
					foreach($fee_category_array as $ftype => $ftype_str)
					{ 
				  
						$sql_fee=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT sum(fee_amount), GROUP_CONCAT( id SEPARATOR ','), GROUP_CONCAT( fee_name SEPARATOR ','), GROUP_CONCAT( fee_amount SEPARATOR ','), GROUP_CONCAT( fee_scholarship SEPARATOR ',') from fee_name_master WHERE del=1  AND course_id='$c_id' AND fee_type='$ftype' $academic_search_string "));
						$stu_total_fee_amount=$sql_fee[0];
                         
                          
                            
                           
						$final_course_wise_fee[$cyear]['fee'][$ftype]+=$stu_total_fee_amount;
						$final_course_wise_fee[$cyear]['total']+=$stu_total_fee_amount; 
						
						
						$fee_regno_list=explode(',',$sql_fee[1]);
						$fee_id_tmp=implode("' OR fee_id='",$fee_regno_list);
						if(trim(str_replace("' OR fee_id='",'',$fee_id_tmp)))
						{
						 $fee_id_list=" AND (fee_id='$fee_id_tmp') "; 
						 $sql_paid_fee=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT sum(fee_amount) FROM student_fee  where  del =1 AND register_no='$stu_rno' $fee_id_list AND academic_year='$ac_year' AND academic_batch='$crs_type' "));
					
						 $final_course_wise_fee[$cyear]['paid'][$ftype]+=$sql_paid_fee[0]; 
						 $final_course_wise_fee[$cyear]['paid_total']+=$sql_paid_fee[0]; 
						
						} 
						 
					}
					 
					
                    
				} 
			} 
	 
 
		} 
	}
	
	$tmp_course_str='<tr bgcolor="#F4F4F4"><td nowrap colspan="10">'.$course_name.($crs_type=='regular'?' -Reg.':' -Add.').' ('.substr($ac_year,2,3).substr($ac_year,7,2).')</td>';

	$tmp_course_str.='</tr>';
	
	$final_total_fee_amt[0].=$tmp_course_str;

	
	
	foreach($final_course_wise_fee as $cyear => $clabel)
	{
		$final_total_fee_amt[0].='<tr><td>'.$clabel['name'].'</td><td align="right" class="clevent" nowrap> <i class="icon-inr"></i> '.IND_money_format($clabel['total']+0).'</td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td>';
	
	
	
		
		$final_total_fee_amt[0].='</tr>';
	
     
	}
	
} 
$final_total_fee_amt[0].='</tbody></table>';

	



           echo '
	  <div class="row">
		  <div class="col-sm-12 " >
             <section class="panel" >
             <header class="panel-heading">
                 <strong>Fee Amount</strong>
             </header>
             <div class="dashboard-panel">
			 '.$final_total_fee_amt[0].'
			 </div>
			 </section>
		  </div>
			 
		
             
           
           </div>';









?>



                  </div> </aside></div>
          </section>
      </section>
      <!--main content end-->
  </section>

  <?PHP   echo $basic_js_details_array['basic'] ?>
<script>
function callFeeReport(course,ayear,atype,cyear,ctype,fcat,hostel,examination,stationary)
{
	var url="fee_dashboard_report_1.php?course="+course+"&ayear="+ayear+"&atype="+atype+"&cyear="+cyear+"&ctype="+ctype+"&fcat="+fcat+"&hostel="+hostel+"&examination="+examination+"&stationary="+stationary+"&flag=1";
	var pwin=window.open(url,'Report','scrollbars=1');
	pwin.focus();
}
</script>
  </body>
</html>
