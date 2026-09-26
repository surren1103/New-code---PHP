<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
$a_username=$_SESSION['empusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
date_default_timezone_set('Asia/Kolkata');
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_dt=date("Y-m-d H:i:s");
//////////////Log////////////
include('widget.php');
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
////////////////////HEADER///////////////////////

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];

$d_flag=$_GET['flag']; 
if($d_flag==1)
{
   $academic_course_name_label=' ';
    
  $f_course=$_GET['course']; 
  $f_ayear=$_GET['ayear'];
  $f_cyear=$_GET['cyear'];
  $f_ctype=$_GET['ctype'];
  $f_fcat=$_GET['fcat']; 
  $f_atype=$_GET['atype'];
  $f_hostel=$_GET['hostel']; 
  $f_exam=$_GET['examination']; 
  $f_stationary=$_GET['stationary']; 
  
  


 
  if($f_course  && $f_ayear && $f_cyear && $f_ctype && $f_atype)
{
$fee_type_str='';
      
if($f_fcat=='scholarship'){ 
    $f_hostel=0;
    $f_exam=0;
    $f_stationary=0;
}
  

if($f_hostel==2)
{
  if($f_fcat=='fine')
  $fee_category_array['fine']='Fine';  
  else if($f_fcat=='scholarshipreceived')
  $fee_category_array['scholarshipreceived']='Scholarship Received'; 
  else if($f_fcat=='discount')
  $fee_category_array['discount']='Discount';  
  else if($f_fcat=='dmerfee')
  $fee_category_array['dmerfee']='DME Tuition Fee Received'; 
  else if($f_fcat=='dmefee')
  $fee_category_array['dmefee']='DME Tuition Fee Pending';  
  else if($f_fcat=='acmecrfee')
  $fee_category_array['acmecrfee']='ACMEC Scholorship Received'; 
  else if($f_fcat=='acmecfee')
  $fee_category_array['acmecfee']='ACMEC Scholorship Pending';  
}
else{
  
    
if($f_fcat && $f_fcat!='scholarship')
{
$fee_type_str=" AND A.fee_type='$f_fcat' ";	
}
if($f_hostel==1)
$hostel_filter=" AND B.fee_type LIKE 'hostel%' ";
else
$hostel_filter=" AND B.fee_type NOT LIKE 'hostel%' ";

if($f_exam==1)
$exam_filter=" AND B.fee_type LIKE 'examination%' ";
else
$exam_filter=" AND B.fee_type NOT LIKE 'examination%' ";

if($f_stationary==1)
$stationary_filter=" AND B.fee_type LIKE 'stationary%' ";
else
$stationary_filter=" AND B.fee_type NOT LIKE 'stationary%' ";
      
$sql_adt=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT from_date FROM  basic_setup_academic WHERE course_name='$f_course' AND academic_year='$f_ayear' AND academic_batch='$f_atype' AND del=1"));
$hf_date=$sql_adt[0];

if($hf_date && $hf_date!='0000-00-00')
    $hf_date=date('Y-m-d',strtotime($hf_date));
else
    $hf_date=substr($f_ayear,0,4).'-06-01';
      
	
$sql_t="SELECT DISTINCT(A.fee_type), B.fee_id, B.fee_type from fee_name_master AS A INNER JOIN fee_type_master AS B ON A.fee_type=B.id WHERE A.del=1 $fee_type_str $hostel_filter $exam_filter $stationary_filter ORDER BY  B.fee_order ASC,  A.fee_order ASC";
$result_t=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_t);
$fee_category_array=array(); 
while(($rows_t=mysqli_fetch_array($result_t))!=false)
{
$ref_fee_type=$rows_t[0];
$rfee_id=$rows_t[1];
$rfee_type=$rows_t[2];
$fee_category_array[$ref_fee_type]=$rfee_type;
} 
$fee_scholar_array=array();  
$sql="SELECT * FROM  fee_label_master WHERE  del=1 ORDER BY fee_order ASC";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
while(($rows=mysqli_fetch_array($result))!=false)
{
$id=$rows['id']; 
$is_scholar=$rows['is_scholar']; 
if($is_scholar==1){  $fee_scholar_array[]=$id; } 
}


$sql="SELECT id FROM  fee_label_master WHERE  del=1 AND fee_name LIKE 'hostel%' ORDER BY fee_order ASC";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
$hostel_fee_name_except=''; 
while(($rows=mysqli_fetch_array($result))!=false)
{
$id=$rows['id']; 
$hostel_fee_name_except.=" AND fee_name!='$id' "; 
} 

$sql="SELECT id FROM  fee_label_master WHERE  del=1 AND fee_name LIKE 'examination%' ORDER BY fee_order ASC";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
$exam_fee_name_except=''; 
while(($rows=mysqli_fetch_array($result))!=false)
{
$id=$rows['id']; 
$exam_fee_name_except.=" AND fee_name!='$id' "; 
} 

$sql="SELECT id FROM  fee_label_master WHERE  del=1 AND fee_name LIKE 'stationary%' ORDER BY fee_order ASC";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
$stationary_fee_name_except=''; 
while(($rows=mysqli_fetch_array($result))!=false)
{
$id=$rows['id']; 
$stationary_fee_name_except.=" AND fee_name!='$id' "; 
} 
}

$current_date=date('Y-m-d'); 
$sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND course_name="'.$f_course.'" ORDER BY c_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section); 
$final_course_wise_fee=array(); 
$fee_name_course_array=array();
$fee_name_id_array=array();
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
	  
	$cyear_label=convertNYear($f_cyear, $course_name);
	$final_course_wise_fee[$f_cyear]['name']=$cyear_label.' Year ';
    
    $obStr=' ORDER BY A.student_name ASC, A.student_initial, A.admission_source ASC';
    if($f_fcat=='scholarshipreceived' ||  $f_fcat=='scholarship')
    $obStr=' ORDER BY A.caste_scholar_ship DESC, A.admission_source, A.first_graduate DESC,  A.student_name ASC, A.student_initial ASC';
        
			
	$f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id, A.register_no, A.academic_year, A.admission_source, A.scholar_ship, A.caste_scholar_ship, A.student_name, A.student_initial, A.uregister_no, A.first_graduate, A.tf_amount,A.ar_number,A.ar_rank, A.acmec_amount  FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND A.course_id='$c_id'    AND B.del=1  AND B.course_id='$c_id' AND B.academic_year='$f_ayear' AND B.current_year='$f_cyear' AND B.academic_batch='$f_atype' $obStr");
	
	////AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$current_date')
	
	while(($f_row_stu=mysqli_fetch_array($f_result_stu))!=false)
	{
		$stu_id=$f_row_stu[0];
		$stu_rno=$f_row_stu[1];
		$stu_adm_year=$f_row_stu[2];
		$stu_adm_src=$f_row_stu[3];
		$stu_scholar=$f_row_stu[4];
		$stu_scholar_com=($f_row_stu[9]==1?'firstgraduate':$f_row_stu[5]);
		$stu_name=$f_row_stu[6];
		$stu_initial=$f_row_stu[7];
		$stu_urno=$f_row_stu[8];
        $stu_tf_amount=$f_row_stu[10];
        $stu_ar_number=$f_row_stu[11];
        $stu_ar_rank=$f_row_stu[12];
		$stu_acmec_amount=$f_row_stu[13];
		
		$fee_name_course_array[$c_id][$stu_adm_year]=$stu_adm_year;
	 
		
	 
		$sql_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT academic_year, academic_type FROM student_academic_tb WHERE  del=1 AND s_id="'.$stu_id.'" AND course_id="'.$c_id.'" AND current_year="'.$f_cyear.'" AND academic_batch="'.$f_atype.'" ORDER BY academic_year DESC');
		$class_array_string=array();
		while(($row_academic=mysqli_fetch_array($sql_academic))!=false)
		{
			$stu_academic_year=$row_academic['academic_year'];
			$stu_class=$row_academic['current_year'];
			$stu_ac_type=$row_academic['academic_type'];
			 
			/*if(sizeof($class_array_string)==0){
			$class_array_string[$stu_academic_year]='Regular';  
			}
			else
			{*/
			$class_array_string[$stu_academic_year]=$stu_ac_type; 
			//}  
		}
		$stu_final_actype=$class_array_string[$f_ayear];
				
		if($stu_final_actype)
		{
            
			$final_course_wise_fee[$f_cyear]['stu'][$stu_rno][0]=trim($stu_name.' '.$stu_initial);
			$final_course_wise_fee[$f_cyear]['stu'][$stu_rno][1]=$stu_urno;
			$final_course_wise_fee[$f_cyear]['stu'][$stu_rno][2]=$stu_ar_number;
			$final_course_wise_fee[$f_cyear]['stu'][$stu_rno][3]=$stu_ar_rank;
			$sc_fee_amount=0;
            if($f_hostel==2)
            { 
                $sql_paid_fee=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT sum(fine_amount), sum(discount_amount) FROM student_fee  where  del =1 AND register_no='$stu_rno'   AND academic_year='$f_ayear' AND academic_batch='$f_atype' ")); 
                
                 if($f_fcat=='fine'){ 
                     $final_course_wise_fee[$f_cyear]['paid_total'][$stu_rno]+=$sql_paid_fee[0]; 
                 }
                 else if($f_fcat=='discount'){  
                     $final_course_wise_fee[$f_cyear]['paid_total'][$stu_rno]+=$sql_paid_fee[1]; 
                 }
                else if($f_fcat=='scholarshipreceived'){
                    $sql_tsub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT s_amount FROM student_fee_scholarship WHERE del=1 AND course_id='$c_id' AND academic_year='$f_ayear' AND academic_batch='$f_atype' AND current_year='$f_cyear' AND s_id='$stu_id' "));  
                    $final_course_wise_fee[$f_cyear]['paid_total'][$stu_rno]+=$sql_tsub[0]; 
                }
                else if(($f_fcat=='dmefee' || $f_fcat=='dmerfee') && $f_cyear==1){
                    $sql_tsub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT s_amount FROM student_fee_dme WHERE del=1 AND course_id='$c_id' AND academic_year='$f_ayear' AND academic_batch='$f_atype' AND current_year='$f_cyear' AND s_id='$stu_id' ")); 
                    $r_amount=$sql_tsub[0];
                    if($f_fcat=='dmerfee' && $r_amount>0)
                    $final_course_wise_fee[$f_cyear]['paid_total'][$stu_rno]+=$r_amount;
                    if($f_fcat=='dmefee' && $r_amount==0)
                    $final_course_wise_fee[$f_cyear]['paid_total'][$stu_rno]+=$stu_tf_amount;
                }
                else if($f_fcat=='acmecfee' || $f_fcat=='acmecrfee') {
                    $sql_tsub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT s_amount FROM student_fee_acmec WHERE del=1 AND course_id='$c_id' AND academic_year='$f_ayear' AND academic_batch='$f_atype' AND current_year='$f_cyear' AND s_id='$stu_id' ")); 
                    $r_amount=$sql_tsub[0];
                    if($f_fcat=='acmecrfee' && $r_amount>0)
                    $final_course_wise_fee[$f_cyear]['paid_total'][$stu_rno]+=$r_amount;
                    if($f_fcat=='acmecfee' && $r_amount==0)
                    $final_course_wise_fee[$f_cyear]['paid_total'][$stu_rno]+=$stu_acmec_amount;
                }
                
                  
            }
            else{ 
            $sql_tsub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT s_amount FROM student_fee_scholarship WHERE del=1 AND course_id='$c_id' AND academic_year='$f_ayear' AND academic_batch='$f_atype' AND current_year='$f_cyear' AND s_id='$stu_id' "));  
            $sc_fee_amount=$sql_tsub[0]; 
             $tf_fee_amount=0;
             if($f_cyear==1)  { 
            $sql_tsub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT s_amount FROM student_fee_dme WHERE del=1 AND course_id='$c_id' AND academic_year='$f_ayear' AND academic_batch='$f_atype' AND current_year='$f_cyear' AND s_id='$stu_id' "));  
            $tf_fee_amount=($sql_tsub[0]>0?$sql_tsub[0]:$stu_tf_amount+0);
             }
               $acmec_fee_amount=0;
               $sql_tsub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT s_amount FROM student_fee_acmec WHERE del=1 AND course_id='$c_id' AND academic_year='$f_ayear' AND academic_batch='$f_atype' AND current_year='$f_cyear' AND s_id='$stu_id' "));  
            $acmec_fee_amount=($sql_tsub[0]>0?$sql_tsub[0]:$stu_acmec_amount+0);
            $final_scholarship_amt=$sc_fee_amount+$tf_fee_amount+$acmec_fee_amount;
            $sc_fee_amount1=0;
                
			
			$room_query="SELECT A.room_id, C.block_id, A.room_type FROM hostel_rooms_tb AS A INNER JOIN  student_hostel_tb AS B ON A.id=B.room_no INNER JOIN hostel_blocks_tb AS C ON B.block_no=C.id where  A.del =1 AND B.del =1 AND C.del =1 AND B.s_id='$stu_id' AND (B.to_month>='$hf_date' OR B.to_month='0000-00-00')  " ;
			$room_result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $room_query);
			$room_rows = mysqli_fetch_array($room_result);
			$room_id = $room_rows[0];  
			$r_type = $room_rows[2];

			
			$academic_search_string=" AND (admission_year='$stu_adm_year' AND class_year='$f_cyear' AND (academic_type='".$stu_final_actype."' OR  academic_type LIKE '".$stu_final_actype.",%' OR  academic_type LIKE '%,".$stu_final_actype."' OR academic_type LIKE '%,".$stu_final_actype.",%' )) AND (fee_for='$stu_adm_src' OR fee_for='') ";
			if($room_id=='') 
				$academic_search_string.=$hostel_fee_name_except; 
			
			if($stu_scholar==1 && $stu_scholar_com)
			{
				$academic_search_string.=" AND (fee_caste='' OR 
				(fee_include!='except' AND ( fee_caste='".$stu_scholar_com."' OR  fee_caste LIKE '".$stu_scholar_com.",%' OR  fee_caste LIKE '%,".$stu_scholar_com."' OR fee_caste LIKE '%,".$stu_scholar_com.",%' ) )  OR 
				(fee_include='except' AND  fee_caste!='".$stu_scholar_com."' AND  fee_caste NOT LIKE '".$stu_scholar_com.",%' AND  fee_caste NOT LIKE '%,".$stu_scholar_com."' AND fee_caste NOT LIKE '%,".$stu_scholar_com.",%'   ) 
				)"; 
			}
			else
			{
				$academic_search_string.=" AND (fee_caste='' OR (fee_include='except' AND fee_caste!='' ) )"; 
			} 
			 
			foreach($fee_category_array as $ftype => $ftype_str)
			{ 
			    if($r_type=='55'){
$room_fee_string=" AND (fee_name NOT IN ('8','24','25'))"; }
else if($r_type=='56'){
$room_fee_string=" AND (fee_name NOT IN ('23','24','25'))"; }
else if($r_type=='57'){
$room_fee_string=" AND (fee_name NOT IN ('8','24','23'))"; }
else if($r_type=='58'){
$room_fee_string=" AND (fee_name NOT IN ('8','23','25'))"; }
				$sql_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  id, fee_amount, fee_name, fee_scholarship from fee_name_master WHERE del=1  AND course_id='$c_id' AND fee_type='$ftype' $academic_search_string $room_fee_string ");
				while(($frow_fee=mysqli_fetch_array($sql_fee))!=false)
				{
					$stu_fee_id=$frow_fee[0];
					$stu_fee_amount=$frow_fee[1];
					$stu_fee_name=$frow_fee[2];
					$stu_fee_scholar=$frow_fee[3];
					$fee_name_id_array[$ftype][$stu_fee_name]=$stu_fee_name;
					$stu_fee_amount1=$stu_fee_amount;
					
                    $fsc_amt=0;
                    if($f_ctype=='unpaid' || $f_fcat=='scholarship'){
                    if(in_array($stu_fee_name,$fee_scholar_array)==true){ 
                           if($sc_fee_amount==0 && $stu_fee_scholar>0){
                            $final_scholarship_amt+=$stu_fee_scholar;
                               $sc_fee_amount1+=$stu_fee_scholar;
                           } 
                           
                           if($final_scholarship_amt>0 && $stu_fee_amount>0){ 
                               if($stu_fee_amount>=$final_scholarship_amt){
                                $fsc_amt=$final_scholarship_amt;
                                $final_scholarship_amt=0; 
                               }
                               else if($stu_fee_amount<$final_scholarship_amt){
                                $fsc_amt=$stu_fee_amount;
                                $final_scholarship_amt=$final_scholarship_amt-$stu_fee_amount;
                               } 
                                  /*     
                               if($stu_fee_amount>=$final_scholarship_amt){
                                $stu_fee_amount=$stu_fee_amount-$final_scholarship_amt;
                                $final_scholarship_amt=0; 
                               }
                               else if($sc_famt<$final_scholarship_amt){
                                $stu_fee_amount=0;
                                $final_scholarship_amt=$final_scholarship_amt-$stu_fee_amount;
                               }    */ 
                           } 
                    }
                    $final_course_wise_fee[$f_cyear]['sc_fee'][$stu_rno][$ftype][$stu_fee_name]=$fsc_amt;
					$final_course_wise_fee[$f_cyear]['sc_total'][$stu_rno]+=$fsc_amt;
					
                    }
					if($f_fcat!='scholarship'){
					    
					$final_course_wise_fee[$f_cyear]['fee'][$stu_rno][$ftype][$stu_fee_name]=$stu_fee_amount1;
					$final_course_wise_fee[$f_cyear]['total'][$stu_rno]+=$stu_fee_amount1;
					
					if($f_ctype!='total'){
						$sql_paid_fee=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT sum(fee_amount), GROUP_CONCAT( CONCAT(amount_type, '_____', amount_details) SEPARATOR '+++++') FROM student_fee  where  del =1 AND register_no='$stu_rno' AND fee_id='$stu_fee_id' AND academic_year='$f_ayear' AND academic_batch='$f_atype' ")); 
						$final_course_wise_fee[$f_cyear]['paid'][$stu_rno][$ftype][$stu_fee_name]=$sql_paid_fee[0]; 
						$final_course_wise_fee[$f_cyear]['mode'][$stu_rno][$ftype][$stu_fee_name]=formatMode($sql_paid_fee[1]);
						$final_course_wise_fee[$f_cyear]['paid_total'][$stu_rno]+=$sql_paid_fee[0];
					} 
                    }
				}
			} 
                if($f_fcat=='scholarship') 
                $final_course_wise_fee[$f_cyear]['paid_total'][$stu_rno]+=$sc_fee_amount1; 
                
            
            }
            
            
		} 
	}		
}
$f_ctype_label=array('total' => 'Fee Amount', 'paid' => 'Fee Paid', 'unpaid' => 'Fee Pending');
      
if($f_fcat=='scholarship'){
   $fee_category_array=array();
   $fee_category_array['scholarship']='Scholarship';
    $f_hostel=2;
}
       
if($f_hostel==2){
   $f_report_title=$f_ctype_label[$f_ctype];
$f_report_title1=$f_course.' | '.$final_course_wise_fee[$f_cyear]['name'].' ('.$f_ayear.')';


$final_fee_header='<table class="table table-bordered" cellpadding="5"><thead><tr bgcolor="#F4F4F4">
<th width="40">#</th>
<th width="80">R.No</th>';
if($f_fcat=='dmerfee' || $f_fcat=='dmefee'){
   $final_fee_header.='
 <th width="80">AR No.</th> 
 <th width="80">Rank</th>';   
}

$final_fee_header.='
<th width="250">Name</th>
<th width="120">'.$fee_category_array[$f_fcat].'</th>
</tr></thead><tbody>';
    
$stu_counter=0;
$final_total_array=array();
foreach($final_course_wise_fee[$f_cyear]['stu'] as $roll_no => $stu_details)
{
	 
    $tot_amount=$final_course_wise_fee[$f_cyear]['paid_total'][$roll_no];
    if($tot_amount>0)
    {
        $final_total_array['total']+=$tot_amount;
        $final_fee_header.='<tr>
        <td nowrap align="center">'.(++$stu_counter).'</td>
        <td align="center">'.$roll_no.'</td>';
        if($f_fcat=='dmerfee' || $f_fcat=='dmefee'){
        $final_fee_header.='<td align="center">'.$stu_details[2].'</td>
        <td align="center">'.$stu_details[3].'</td>';
        }
         $final_fee_header.='<td style="padding-left: 15px;">'.$stu_details[0].'</td> 
        <td align="center">'.IND_money_format($tot_amount+0).'</td></tr>';
    } 
}
$colspan=0;
 if($f_fcat=='dmerfee' || $f_fcat=='dmefee') { $colspan='5'; }else {$colspan='3';  }
if($stu_counter>0){ 
	$final_fee_header.='<tr>
	<td colspan="'.$colspan.'" align="right"><strong>Total</strong></td> 
	<td align="center"><strong>'.IND_money_format($final_total_array['total']+0).'</strong></td>
    </tr>';	
}

			
 
 $final_fee_header.='</tbody></table>';
    
    
}
else{ 
$course_name_str='';
foreach($fee_name_course_array as $course_id => $ac_array){
foreach($ac_array as $ac_year)	
 $course_name_str.="(A.course_id='$course_id' AND A.admission_year='$ac_year' AND A.class_year='$f_cyear') OR";
}
if($course_name_str)
$course_name_str=" AND (".substr($course_name_str,0,-2).")";

$final_fee_name_details=array(); 
$sql="SELECT * FROM  fee_label_master WHERE  del=1 ORDER BY fee_order ASC";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
while(($rows=mysqli_fetch_array($result))!=false)
{
	$id=$rows['id'];
	$category_name=$rows['fee_name'];
	$final_fee_name_details[$id]=stripslashes($category_name); 
}
$f_report_title=$f_ctype_label[$f_ctype];
$f_report_title1=$f_course.' | '.$final_course_wise_fee[$f_cyear]['name'].' ('.$f_ayear.')';
$final_fee_header='<table class="table table-bordered" cellpadding="5"><thead><tr bgcolor="#F4F4F4">
<th rowspan="2" width="40">#</th>
<th rowspan="2" width="80">R.No</th>
<th rowspan="2" width="200">Name</th>
<th rowspan="2" width="80">Total</th>';
$final_fee_name_array=array();
$final_fee_header1='';
foreach($fee_category_array as $ftype => $ftype_str)
{
	$ar_size=0;
	if(sizeof($fee_name_id_array[$ftype])>0)
	{
		$last_fee_name='';
		$final_fee_header1_tmp='';
	    foreach($final_fee_name_details as $fid => $fname)
		{
			if(in_array($fid,$fee_name_id_array[$ftype])==true){
				$final_fee_header1_tmp.='<th  width="80">'.$fname.'</th>';
				$final_fee_name_array[$ftype][$fid]=$fname;
				$last_fee_name=$fname;
				$ar_size++;
			}
			
		}
		
		$colspan='';
		if($ar_size==1) 
		$final_fee_header.='<th rowspan="2"  width="80">'.$last_fee_name.'</th>';  
		else if($ar_size>1){
		$colspan=' colspan="'.$ar_size.'" ';
		$final_fee_header.='<th '.$colspan.'>'.$ftype_str.'</th>';
		$final_fee_header1.=$final_fee_header1_tmp;
		}
		
		
	}
	
}
$final_fee_header.='</tr><tr bgcolor="#F4F4F4">'.$final_fee_header1.'</tr></thead><tbody>';
$stu_counter=0;
$final_total_array=array();
foreach($final_course_wise_fee[$f_cyear]['stu'] as $roll_no => $stu_details)
{
	if($f_ctype=='total')
	{
		$tot_amount=$final_course_wise_fee[$f_cyear]['total'][$roll_no];
		if($tot_amount>0)
		{
			$final_total_array['total']+=$tot_amount;
			$final_fee_header.='<tr>
			<td nowrap>'.(++$stu_counter).'</td>
			<td>'.$roll_no.'</td>
			<td>'.$stu_details[0].'</td> 
			<td align="right">'.IND_money_format($tot_amount+0).'</td>';
			foreach($final_fee_name_array as $ftype => $fname_str)
			{
				foreach($fname_str as $fee_id => $fee_name){
				$fee_amount=$final_course_wise_fee[$f_cyear]['fee'][$roll_no][$ftype][$fee_id];
				$final_total_array['fee'][$ftype][$fee_id]+=$fee_amount;
				$final_fee_header.='<td align="right">'.IND_money_format($fee_amount+0).'</td>';
				}
			} 
			$final_fee_header.='</tr>';
		}
	}
	else if($f_ctype=='paid')
	{
		$tot_amount=$final_course_wise_fee[$f_cyear]['paid_total'][$roll_no];
		if($tot_amount>0)
		{
			$final_total_array['total']+=$tot_amount;
			$final_fee_header.='<tr>
			<td nowrap>'.(++$stu_counter).'</td>
			<td>'.$roll_no.'</td>
			<td>'.$stu_details[0].'</td> 
			<td align="right">'.IND_money_format($tot_amount+0).'</td>';
			foreach($final_fee_name_array as $ftype => $fname_str)
			{
				foreach($fname_str as $fee_id => $fee_name){
				$fee_amount=$final_course_wise_fee[$f_cyear]['paid'][$roll_no][$ftype][$fee_id];
                    $p_mode=$final_course_wise_fee[$f_cyear]['mode'][$roll_no][$ftype][$fee_id];
				$final_total_array['fee'][$ftype][$fee_id]+=$fee_amount;
				$final_fee_header.='<td align="right" title="O:'.$p_mode['O'].', C:'.$p_mode['C'].'">'.($p_mode['O']>0?'<u>'.IND_money_format($fee_amount+0).'</u>':IND_money_format($fee_amount+0)).'</td>';
				}
			} 
			$final_fee_header.='</tr>';
		}
	}
	else if($f_ctype=='unpaid')
	{
	 
			
			$tot_upamount=0;
			$tot_upamount_tmp='';
			$nfee=0;
			foreach($final_fee_name_array as $ftype => $fname_str)
			{
				foreach($fname_str as $fee_id => $fee_name){
				$fee_amount=$final_course_wise_fee[$f_cyear]['fee'][$roll_no][$ftype][$fee_id];
				$fee_pamount=$final_course_wise_fee[$f_cyear]['paid'][$roll_no][$ftype][$fee_id]+$final_course_wise_fee[$f_cyear]['sc_fee'][$roll_no][$ftype][$fee_id];
				$fee_upamount=$fee_amount-$fee_pamount;
				 
				$final_total_array['fee'][$ftype][$fee_id]+=$fee_upamount;
				$tot_upamount_tmp.='<td align="right">'.IND_money_format($fee_upamount+0).'</td>';
				if($fee_upamount<0)$nfee++;
				$tot_upamount+=$fee_upamount;
				}
			}
			if($tot_upamount!=0 || $nfee>0){
			    $final_total_array['total']+=$tot_upamount;
			$final_fee_header.='<tr>
			<td nowrap>'.(++$stu_counter).'</td>
			<td>'.$roll_no.'</td>
			<td>'.$stu_details[0].'</td> 
			<td align="right">'.IND_money_format($tot_upamount+0).'</td>'.$tot_upamount_tmp.'</tr>';
		} 
	}
}
if($stu_counter>0){ 
	$final_fee_header.='<tr>
	<td colspan="3" align="right"><strong>Total</strong></td> 
	<td align="right"><strong>'.IND_money_format($final_total_array['total']+0).'</strong></td>';
	foreach($final_fee_name_array as $ftype => $fname_str)
	{
		foreach($fname_str as $fee_id => $fee_name){
		$fee_amount=$final_total_array['fee'][$ftype][$fee_id]; 
		$final_fee_header.='<td align="right"><strong>'.IND_money_format($fee_amount+0).'<strong></td>';
		}
	} 
	$final_fee_header.='</tr>';	
}

			
 
 $final_fee_header.='</tbody></table>';
}
    
  
}

}

function formatMode($feelist){
    $payment_list=explode('+++++',$feelist);
    $p_mode=array('O'=>0, 'C' =>0);
    foreach($payment_list as $paytype_tmp){
        if($paytype_tmp){
            $paytype=explode('_____',$paytype_tmp);
            if(strtolower($paytype[0])=='online' && strstr($paytype[0],'^^')==false)
            $p_mode['O']++;
            else
            $p_mode['C']++;
        } 
    }
    return $p_mode;
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
<title>Student Report</title>
 <link href="css/style_print.css?v=<?PHP echo date('dmyH;is'); ?>" rel="stylesheet"> 
<style>
h1, h2, h3, h4, h5, h6, p {margin: 5px 0px; }
#printHeaderpanel, .header_table{ width:850px; } 
</style>
</head>
<body>
<div style="width:850px; margin:20px 10px 20px 30px;">
<?PHP 

$att_header=array();
$att_header[0]=$f_report_title;
$att_header[1]=$f_report_title1;
$print_setup=array();
$header_text1=callPrintHeader($att_header,$print_setup,'large','pass');
echo $header_text1[0]; 
          
?>
  <?PHP
echo $final_fee_header; 
 echo $field_name_list_label; ?>
</div>
</body>
</html>
