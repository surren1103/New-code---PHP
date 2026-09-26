<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
  if($_POST['Submit']=='Go')
  {
    $search_by=$_POST['search_by'];
    $search_input=$_POST['search_input'];
    $search_category=$_POST['search_category'];
    $payroll_month=$_POST['payroll_month'];
    $current_date=date('Y-m-d');
    $student_subject_details='';
    $result_found_count=0;
    $sql_sub='';
    if($search_by=='roll_no')
    {

    $search_input_temp=explode(',',$search_input);
    for($i=0;$i<sizeof($search_input_temp);$i++)
    {
    $search_input_temp[$i]=trim($search_input_temp[$i]);
    if($search_input_temp[$i]!='')
    {
    $search_input_list.= ' staff_id="'.$search_input_temp[$i].'" OR';
    }
    }
    if($search_input_list)
    {
    $search_input_list=substr($search_input_list,0,-2);
    $search_input_list=" AND ( $search_input_list ) ";

    $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 $search_input_list AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) ORDER BY staff_id";
    }
    }
    else if($search_by=='category')
    {
    if($search_category=='All')
    $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1  AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) ORDER BY staff_id";
    else if($search_category)
    $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND subject_specialization='$search_category' AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) ORDER BY staff_id";
    }

    if($sql_sub)
    {
    	$result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
    	$counter=0;
    	$t_count=mysqli_num_rows($result_sub);
    	if($t_count>0)
    	{

    		$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND id=1';
    		$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
    		$row_c_academic=mysqli_fetch_array($result_c_academic);
    		$di_semester_enable=$row_c_academic['di_semester_enable'];
    		$tri_semester_enable=$row_c_academic['tri_semester_enable'];
    		$i_name=$row_c_academic['institution_name'];
    		$i_name_2=$row_c_academic['institution_name_2'];
    		$i_logo=$row_c_academic['institution_logo'];
    		$i_address=$row_c_academic['instution_address'];
    		$academic_year_ref=$row_c_academic['academic_year'];

    		$i_name_str=stripslashes($i_name.' '.$i_name_2);
    		$a_signature_image_link='';
    		$a_signature_name='Principal';

    		$sql_c_academic='SELECT * FROM basic_banner_tb WHERE del=1 AND id=1';
    		$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
    		$row_c_academic=mysqli_fetch_array($result_c_academic);
    		$banner_image=$row_c_academic['banner_image'];
    	//	$banner_image_small="<img src='img/global_images/$banner_image'  width='300'  />";
    	//	$banner_image="<img src='img/global_images/$banner_image'  width='400' height='80'  />";

    		$department_array=array();
    		$designation_array=array();
    		$sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
    		$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
    		while(($row_section=mysqli_fetch_array($result_section))!=false)
    		{
    		$c_id=$row_section['id'];
    		$category_name=$row_section['name'];
    		$category_name=stripslashes($category_name);
    		$department_array[$c_id]=$category_name;
    		}
    		$sql_section='SELECT * FROM  staff_desg_master WHERE  del=1 ORDER BY d_order ASC';
    		$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
    		while(($row_section=mysqli_fetch_array($result_section))!=false)
    		{
    		$c_id=$row_section['id'];
    		$category_name=$row_section['name'];
    		$category_name=stripslashes($category_name);
    		$designation_array[$c_id]=$category_name;
    		}





    	while(($row_section=mysqli_fetch_array($result_sub))!=false)
    	  {
    			$name_title=$row_section['staff_title'];
    			$s_name=$row_section['staff_name'];
    			$s_initial=$row_section['staff_initial'];
    			$s_photo=$row_section['staff_photo'];
    			$staff_id=$row_section['staff_id'];
    			$job_category=$row_section['job_category'];
    			$job_department=$row_section['subject_specialization'];
    			$temp_password=$row_section['a_pin'];
    			$s_id=$row_section['id'];
    			$s_father=$row_section['father_name'];
                $s_dob_date=$row_section['staff_dob'];
                $marital_status=$row_section['marital_status'];
                $staff_gender=$row_section['staff_gender'];
                $reg_validity=$row_section['reg_validity'];
                $mobile_1=$row_section['mobile_1'];
$mobile_2=$row_section['mobile_2'];
$landline_no=$row_section['landline_no'];
$email_id=$row_section['email_id'];
$d_aadhar_no=$row_section['aadhar_no'];
$d_passport_no=$row_section['passport_no'];
$d_driving_lic=$row_section['driving_lic'];
$d_voter_id=$row_section['voter_id'];
$d_eb_proof=$row_section['eb_proof'];
$d_rental_agree=$row_section['rental_agree'];
$s_pan_no=$row_section['pan_no'];
$joined_date=$row_section['joined_date'];
                $permanent_address=$row_section['permanent_address'];
$door_no=$row_section['door_no'];
$street=$row_section['street'];
$post=$row_section['post'];
$taluk=$row_section['taluk'];
$district=$row_section['district'];
$state=$row_section['state'];
$country=$row_section['country'];
$pincode=$row_section['pincode'];
$communication_address=$row_section['communication_address'];
$c_door_no=$row_section['c_door_no'];
$c_street=$row_section['c_street'];
$c_post=$row_section['c_post'];
$c_taluk=$row_section['c_taluk'];
$c_district=$row_section['c_district'];
$c_state=$row_section['c_state'];
$c_country=$row_section['c_country'];
$c_pincode=$row_section['c_pincode'];

$appoi_order_no=$row_section['appoi_order_no'];
$appoi_order_date=$row_section['appoi_order_date'];
$pre_app_no=$row_section['pre_app_no'];
$pre_reliv_no=$row_section['pre_reliv_no'];
$pre_exp_no=$row_section['pre_exp_no'];
       
       
   
        $staff_gender=stripslashes($staff_gender);
    	$staff_name=stripslashes(trim($name_title.' '.$s_name.' '.$s_initial));
    $door_no=trim(stripslashes($door_no));
    $street=trim(stripslashes($street));
    $post=trim(stripslashes($post));
    $taluk=trim(stripslashes($taluk));
    $district=trim(stripslashes($district));
    $state=trim(stripslashes($state));
    $pincode=trim(stripslashes($pincode));
    $c_door_no=trim(stripslashes($c_door_no));
    $c_street=trim(stripslashes($c_street));
    $c_post=trim(stripslashes($c_post));
    $c_taluk=trim(stripslashes($c_taluk));
    $c_district=trim(stripslashes($c_district));
    $c_state=trim(stripslashes($c_state));
    $c_pincode=trim(stripslashes($c_pincode));	
    $mobile_1=stripslashes($mobile_1);
$mobile_2=stripslashes($mobile_2);
$landline_no=stripslashes($landline_no);
$email_id=stripslashes($email_id);	
$s_pan_no=stripslashes($s_pan_no);

$appoi_order_no=stripslashes($appoi_order_no);
$pre_app_no=stripslashes($pre_app_no);
$pre_reliv_no=stripslashes($pre_reliv_no);
$pre_exp_no=stripslashes($pre_exp_no);


    	$s_dob_date=date('d-m-Y',strtotime($s_dob_date));
    	$appoi_order_date=date('d-m-Y',strtotime($appoi_order_date));


    	$s_designation='';
    	$s_department='';
    	$sql_search="SELECT * FROM staff_designation_tb WHERE del=1 AND staff_id='$s_id' AND is_academic=1 ORDER BY id ASC";
    	$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
    	if(mysqli_num_rows($result_search)>0)
    	{
    	$row_search=mysqli_fetch_array($result_search);
    	$e_department=$row_search['department'];
    	$e_designation=$row_search['designation'];

    	$s_designation=$designation_array[$e_designation];
    	$s_department=$department_array[$e_department];
    	}
      ////&& (trim(strtolower($marital_status))=='married')  
///if($cyear==1 && $crs_type=='regular'){
        if((trim(strtolower($staff_gender))=='female') ){
            $name_labe="D/o";}
        else{
            $name_labe="S/o";}

if($joined_date!='' && $joined_date!='0000-00-00')
$joined_date=date('d-m-Y',strtotime($joined_date));
else
$joined_date='';

$address_ref='';

if($c_door_no)
$address_ref=$c_door_no.' ';
if($c_street)
$address_ref.=$c_street;
if($c_post)
$address_ref.=', '.$c_post;
if($c_taluk)
$address_ref.=', '.$c_taluk;
if($c_district)
$address_ref.=', '.$c_district;
if($c_state)
$address_ref.=', '.$c_state;
if($c_pincode)
$address_ref.=' - '.$c_pincode;
$staff_address=stripslashes($address_ref);

    //	$address_details=$staff_name.',<br><font>'.$s_designation.',<br>'.$s_department.',<br>Adhiparasakthi Dental College & Hospital</font>';


    	$id_cards_details.='

<div id="total_con" style="page-break-after:always;">
<div id="mark_content">
    	  <table  class="header_line" border="0" cellpadding="0" cellspacing="0" width="780px">
    	    <tr>
    	      <td nowrap="nowrap" valign="bottom" width="30%">
    	      <div><strong>AFFIDAVIT</strong></div></td>
    	    </tr>
    	  </table>
    	  
    	      <tr>
    	        <p class="text_con_page" style="text-align:justify;">I, <strong>'.$staff_name.'</strong> '.$name_labe.' <strong>'.$s_father.'</strong> presently working full-time as <strong>'.$s_designation.'</strong> in <strong>Adhiparasakthi Dental College & Hospital, Melmaruvathur – 603 319</strong>, solemnly affirm and declare that I am not working in any other institution in any capacity and not in full-time private practice. I also solemnly affirm and declare as under:-</p>
    			<p class="text_con_page">Date of Birth :<strong>'.$s_dob_date.'</strong> </p>
    					            
    	    </tr>
    	  </div></div>

<div id="total_con" style="page-break-after:always;">
<div id="mark_content">
<p class="text_content1" style="text-align:center;">--2--</p>
    	              </tr>
    	    <tr>
    	      <td valign="top">
    	        <div><p><strong>QUALIFICATIONS:</strong></p></div></td>
    	    </tr>';

  $sql_section='SELECT * FROM  edu_setup_tb WHERE del!=0 ORDER BY category_order ASC';
    	    
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
      $a_id=$row_section['id'];
      $category_sname=$row_section['category_sname'];
      $department_array1[$a_id]=$category_sname;
      $final_department_str.='<option value="'.$a_id.'">'.$category_sname.'</option>';
     }

  $id_cards_details.='



  <tr> <td valign="bottom" width="98%">
        <table width="780" cellpadding="3" cellspacing="0" class="table_border" border="1">
<tr>
<td width="40" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content">Degree</p></td>
<td width="200" valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content">College of Study</p></td>
<td width="200" valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content">University</p></td>
<td width="80" valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content">Year & Month of Passing</p></td>
<td width="100" valign="middle"  height="35" class="mark_td_left_bottom_border"><p class="tab_text_content">Speciality</p></td>
<td width="150" valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content">Registration No. of UG & PG with date</p></td>
<td width="200" valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content">Name of the State Dental Council</p></td>
        </tr> ';
        
     $sql_group="SELECT degree_name, institution, university, yop, major_name, id, regi_no, regi_date, reg_council FROM staff_education_tb  WHERE del=1 AND staff_id='$s_id'  ORDER BY id ASC";
      //  echo $sql_group;
        $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
        if(mysqli_num_rows($result_group)>0)
        {
        $ecounter=0;
        while(($row_group=mysqli_fetch_array($result_group))!=false)
        {
        $g_department=$row_group[0];
        $g_institution=$row_group[1];
        $g_university=$row_group[2];
        $g_yop=$row_group[3];
        $g_major=$row_group[4];
        $g_id=$row_group[5];
        $g_regi_no=$row_group[6];
        $g_regi_date=$row_group[7];
        $g_reg_council=$row_group[8];
      //  $g_el_department=$row_group[6];

      //  $g_grade_array=explode(',',$g_grade);
       // $g_id_array=explode(',',$g_id);

if($g_regi_date!='' && $g_regi_date!='0000-00-00')
$g_regi_date=date('d-m-Y',strtotime($g_regi_date));
else
$g_regi_date=''; 
        

  $registr_details=$g_regi_no.'<br><font>Date: '.$g_regi_date.'</font>';

  
         $temp_dept_str='';
            foreach($department_array1 as  $d_id => $d_label)
            {
            if($d_id==$g_department)
            $temp_dept_str=stripslashes($d_label);
            else
            $temp_dept_str.='';
            }
          $temp_university_str='';
            foreach($department_array1 as  $e_id => $e_label)
            {
            if($e_id==$g_university)
            $temp_university_str=stripslashes($e_label);
            else
            $temp_university_str.='';
            } 
        $temp_major_str='';
            foreach($department_array1 as  $e_id => $e_label)
            {
            if($e_id==$g_major)
            $temp_major_str=stripslashes($e_label);
            else
            $temp_major_str.='';
            }
        $temp_council_str='';
            foreach($department_array1 as  $e_id => $e_label)
            {
            if($e_id==$g_reg_council)
            $temp_council_str=stripslashes($e_label);
            else
            $temp_council_str.='';
            }          
          
         $id_cards_details.='  
        
        
        
        
        <tr>
        	  
        	   <td valign="middle"    class="tab_text_content" align="center"> '.$temp_dept_str.'</td>
            <td valign="middle"    class="tab_text_content" align="center">'.$g_institution.'</td>
             <td valign="middle" class="tab_text_content" align="center">'.$temp_university_str.'</td>
        	   <td valign="middle" class="tab_text_content"  align="center">'.$g_yop.'</td>
        	   <td valign="middle" class="tab_text_content"  align="center">'.$temp_major_str.'</td>
        	   <td valign="middle" class="tab_text_content" align="center">'.$registr_details.'</td>
             <td valign="middle" class="tab_text_content" align="center">'.$temp_council_str.'</td>

              </tr>';
        $ecounter++;
        }
        }

        
    	
    	$id_cards_details.='
    	</table></td></tr>';
       	    	
    	$id_cards_details.='
    	<tr>
    	      <td valign="top">
    	        <div><p><strong>TEACHING EXPERIENCE:</strong></p></div></td>
    	    </tr>
    	    
    	  
    	    <tr>
    	      <td valign="top">
    	        
    								<p class="text_content1" style="text-align:justify;">Details of the previous appointments/teaching experience after MDS Qualification only if employed on full-time basis as teaching experience on part-time/visiting basis or on daily wages basis are not acceptable and will not be taken into consideration for determining length of teaching experience:</p>
    								</td></tr>';
    								
    								
   $sql_section='SELECT * FROM  edu_setup_tb WHERE del!=0 ORDER BY category_order ASC';
    	    
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
      $a_id=$row_section['id'];
      $category_sname=$row_section['category_sname'];
      $department_array2[$a_id]=$category_sname;
      $final_department_str.='<option value="'.$a_id.'">'.$category_sname.'</option>';
     }
     
  $sql_section='SELECT * FROM  staff_desg_master WHERE del!=0 ORDER BY d_order ASC';
    	    
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
      $a_id=$row_section['id'];
      $category_desname=$row_section['name'];
      $department_array3[$a_id]=$category_desname;
      $final_department_str.='<option value="'.$a_id.'">'.$category_desname.'</option>';
     }

    
$id_cards_details.='

<tr> <td valign="bottom" width="98%" class="mark_content">
        <table width="780" cellpadding="3" cellspacing="0" class="table_border" border="1">
<tr>
<td width="100" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content">Position</p></td>
<td width="200" valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content">Name of Institution</p></td>
<td width="70" valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content">From</p></td>
<td width="70" valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content">To</p></td>
<td width="90" valign="middle"  height="35" class="mark_td_left_bottom_border"><p class="tab_text_content">Total Experience Y-M-D</p></td>

        </tr> ';
        
     $sql_group="SELECT institution_type, institution, from_date, to_date, location FROM staff_experience_tb  WHERE del=1 AND staff_id='$s_id'  ORDER BY id ASC";
      //  echo $sql_group;
        $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
        if(mysqli_num_rows($result_group)>0)
        {
        $ecounter=0;
        $diff_total=0;
        while(($row_group=mysqli_fetch_array($result_group))!=false)
        {
        $g_department=$row_group[0];
        $g_winstitution=$row_group[1];
        $g_from_date=$row_group[2];
        $g_to_date=$row_group[3];
      //  $g_major=$row_group[4];
        $g_location=$row_group[4];
      //  $g_el_department=$row_group[6];

    // 	$g_from_date=date('d-m-Y',strtotime($g_from_date));
    // 	$g_to_date=date('d-m-Y',strtotime($g_to_date));
    
        $g_from_date1=$g_from_date;
      
        if($g_from_date!="0000-00-00")
    	$g_from_date=date('d-m-Y',strtotime($g_from_date));
    	
    	if($g_to_date!="0000-00-00")
    	$g_to_date=date('d-m-Y',strtotime($g_to_date));

      //  $g_grade_array=explode(',',$g_grade);
      // $g_id_array=explode(',',$g_id);

        $g_from_date=explode(",",$g_from_date);
         $g_from_date_str='';
        for($i=0;$i<sizeof($g_from_date);$i++)
        {
        $g_from_date_str.=$g_from_date[$i]."<br>";
        $g_from_date_diff=date('Y-m-d',strtotime($g_from_date[$i]));
        }
        $g_to_date=explode(",",$g_to_date);
        $g_to_date_str='';
        for($i=0;$i<sizeof($g_to_date);$i++)
        {
        $g_to_date_str.=$g_to_date[$i]."</br>";
        $g_to_date_diff=date('Y-m-d',strtotime($g_to_date[$i]));      
        }
   
   
//$date1 =date("'.$g_from_date_diff.'");
//$date2 =date("'.$g_to_date_diff.'");

$diff = abs(strtotime($g_to_date_diff) - strtotime($g_from_date_diff));
$years = floor($diff / (365*60*60*24));
$months = floor(($diff - $years * 365*60*60*24) / (30*60*60*24));
$days = floor(($diff - $years * 365*60*60*24 - $months*30*60*60*24)/ (60*60*24));
$str_date+=$years+$months+$days;
$diff_total+= $diff;


         $temp_dept_str='';
            foreach($department_array2 as  $d_id => $d_label)
            {
            if($d_id==$g_department)
            $temp_dept_str=stripslashes($d_label);
            else
            $temp_dept_str.='';
            }
          
        
            
        if($g_from_date1!="0000-00-00")
        {
          $id_cards_details.=' 
        <tr>
        	  
        	   <td valign="middle" height="55" class="tab_text_content" > '.$g_location.'</td>
            <td valign="middle"    class="tab_text_content" align="center">'.$g_winstitution.'</td>
             <td valign="middle" class="tab_text_content" align="center">'.$g_from_date_str.'</td>
        	   <td valign="middle" class="tab_text_content"  align="center">'.$g_to_date_str.'</td>
        	   <td valign="middle" class="tab_text_content" nowrap="nowrap" align="center">'.$years.' years '.$months.' months '.$days.' days </td>
        	

              </tr>';
        }
        $ecounter++;
        }
        }

     $sql_group="SELECT from_date, to_date, designation FROM staff_designation_tb  WHERE del=1 AND staff_id='$s_id'  ORDER BY id ASC";
      //  echo $sql_group;
        $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
        if(mysqli_num_rows($result_group)>0)
        {
        $ecounter=0;
        $diff_total_sum=0;
        $diff_totals=0;
        while(($row_group=mysqli_fetch_array($result_group))!=false)
        {
        $h_from_date=$row_group[0];
        $h_to_date=$row_group[1];
        $h_designation=$row_group[2];


    	$h_from_date=date('d-m-Y',strtotime($h_from_date));
    	$h_from_date_diff=date('Y-m-d',strtotime($h_from_date));
        if($h_to_date>2){
    	$h_to_date_str=($h_to_date=date('d-m-Y',strtotime($h_to_date)));
    	$h_to_date_diff=date('Y-m-d',strtotime($h_to_date));}
    	else
    	{
    	$h_to_date_str='Till Date';
        $h_to_date_diff=date("Y-m-d");}

$diff = abs(strtotime($h_to_date_diff) - strtotime($h_from_date_diff));

$years = floor($diff / (365*60*60*24));
$months = floor(($diff - $years * 365*60*60*24) / (30*60*60*24));
$days = floor(($diff - $years * 365*60*60*24 - $months*30*60*60*24)/ (60*60*24));
$diff_totals+= $diff;



         $temp_design_str='';
            foreach($department_array3 as  $e_id => $e_label)
            {
            if($e_id==$h_designation)
            $temp_design_str=stripslashes($e_label);
            else
            $temp_design_str.='';
            }       
          
        
            

          $id_cards_details.='  
        
        
        
        
        <tr>
        	  
        	   <td valign="middle" height="55" class="tab_text_content" > '.$temp_design_str.'</td>
            <td valign="middle"    class="tab_text_content" align="center"><label>Adhiparasakthi Dental College & Hospital</label></td>
             <td valign="middle" class="tab_text_content" align="center">'.$h_from_date.'</td>
        	   <td valign="middle" class="tab_text_content"  align="center">'.$h_to_date_str.'</td>
        	   <td valign="middle" class="tab_text_content"  align="center">'.$years.' years '.$months.' months '.$days.' days </td>
        	   

              </tr>';
        $ecounter++;
        }
        }
  
   $diff_total_sum+= $diff_total+$diff_totals;
$years_s = floor($diff_total_sum / (365*60*60*24));
$months_s = floor(($diff_total_sum - $years_s * 365*60*60*24) / (30*60*60*24));
$days_s = floor(($diff_total_sum - $years_s * 365*60*60*24 - $months_s*30*60*60*24)/ (60*60*24)); 

    	
    	$id_cards_details.='<tr>
<td colspan="4" width="100" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content"><strong>Total Experience</strong></p></td>
<td width="200" valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content"><strong>'.$years_s.' years '.$months_s.' months '.$days_s.' days </strong></p></td></tr>


</table></td></tr>';
 	
     if($g_to_date_str>=1)
     { $todate=$g_to_date_str;
      $gwinstitution=$g_winstitution;
      $glocation=$g_location; }
      else
    {  $todate='Not Applicable';
      $gwinstitution='Not Applicable';	
      $glocation='Not Applicable';		}
    	$id_cards_details.='
    
    	        <tr>
    							</br>	<p class="text_content1" style="text-align:justify;">Before joining present institution I was working at <strong>'.$gwinstitution.'</strong> as <strong>'.$glocation.'</strong> and relieved on <strong>'.$todate.'</strong> after resigning.</p>
    								<ol class="ol">
    				    <li>Relieving Order No. & Date : <strong>'.$pre_reliv_no.'</strong></br>(Enclose copies of Relieving Order, Experience Certificates, and T.D.S. Certificate)</li></br>
    								<li>Appointment Order No. & Date of the previous appointment : <strong>'.$pre_app_no.'</strong></br>(Copy attached)</li></ol>
    					  
    							    <p class="text_content1" style="text-align:justify;">A certified copy of – (a) Appointment letter of the previous institutions, (b) Resignation to the previous Institutions or Relieving letter from the previous institutions are attached.</p>
    							    <p class="text_content1" style="text-align:justify;">I am not working in any other medical college/dental college in the State or outside the State in any capacity viz. full – time / part-time.</p>
    							    </tr>
    							   
    							   
    	        <div><p><strong>Deponent Signature:</br>Date:</strong></p></div>
    							    
    							    
    							   </div> </div>
    							    
<div id="total_con" style="page-break-after:always;">
<tr>
    	              <p class="text_content1" style="text-align:center;">--3--</p>
    	              </tr>

    	    <tr>
    	      <td valign="top">
    	        <div><p><strong>TDS Deduction yearly for last three years:</strong></p></div></td>
    	    </tr>

  <tr> <td valign="bottom" width="98%">
        <table width="650" cellpadding="3" cellspacing="0" class="table_border" border="1">
<tr>
<td width="20" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content">S.No</p></td>
<td width="100" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content">Financial Year</p></td>
<td width="100" valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content">Total Tax Deducted Yearly</p></td>
        </tr> ';
           $cmonth=date('m');
    $cyear=date('Y');
    if($cmonth>='4'){
    $fyear_1=($cyear-1);
    $tyear_1=$cyear;
    $date1_1=($tyear_1.'-03-01');
    $date2_1=($fyear_1.'-04-01');
    
    $fyear_2=($cyear-2);
    $tyear_2=($cyear-1);
    $date1_2=($tyear_2.'-03-01');
    $date2_2=($fyear_2.'-04-01');
    
    $fyear_3=($cyear-3);
    $tyear_3=($cyear-2);
    $date1_3=($tyear_3.'-03-01');
    $date2_3=($fyear_3.'-04-01');
        }
    else{
    $fyear_1=($cyear-2);
    $tyear_1=($cyear-1);
    $date1_1=($tyear_1.'-03-01');
    $date2_1=($fyear_1.'-04-01');
    
    $fyear_2=($cyear-3);
    $tyear_2=($cyear-2);
    $date1_2=($tyear_2.'-03-01');
    $date2_2=($fyear_2.'-04-01');
    
    $fyear_3=($cyear-4);
    $tyear_3=($cyear-3);
    $date1_3=($tyear_3.'-03-01');
    $date2_3=($fyear_3.'-04-01');
            }
     $sql_group="SELECT sum(tds_amount) FROM staff_payroll_tb  WHERE del=1 AND staff_id='$s_id' AND payroll_month BETWEEN '$date2_1' AND '$date1_1' ORDER BY id ASC";
    //  echo $sql_group;
        
        $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
        if(mysqli_num_rows($result_group)>0)
        {
        $ecounter=0;
        while(($row_group=mysqli_fetch_array($result_group))!=false)
        {
        $t_tdstotal_1=$row_group[0];
        
     //  echo $t_tdstotal;
        
         $id_cards_details.='<tr>
        <td valign="middle" class="tab_text_content" align="center">1</td>
        	  <td valign="middle" class="tab_text_content" align="center">'.$fyear_1.' - '.$tyear_1.'</td>
        	   <td valign="middle" class="tab_text_content" align="center">'.IND_money_format($t_tdstotal_1).'</td>
        	   </tr>';
        $ecounter++;
        }
        }
        
    
     $sql_group="SELECT sum(tds_amount) FROM staff_payroll_tb  WHERE del=1 AND staff_id='$s_id' AND payroll_month BETWEEN '$date2_2' AND '$date1_2' ORDER BY id ASC";
    //  echo $sql_group;
        
        $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
        if(mysqli_num_rows($result_group)>0)
        {
        $ecounter=0;
        while(($row_group=mysqli_fetch_array($result_group))!=false)
        {
        $t_tdstotal_2=$row_group[0];
        
     //  echo $t_tdstotal;
        
         $id_cards_details.='<tr>
        <td valign="middle" class="tab_text_content" align="center">2</td>
        	  <td valign="middle" class="tab_text_content" align="center">'.$fyear_2.' - '.$tyear_2.'</td>
        	   <td valign="middle" class="tab_text_content" align="center">'.IND_money_format($t_tdstotal_2).'</td>
        	   </tr>';
        $ecounter++;
        }
        }
    
    $sql_group="SELECT sum(tds_amount) FROM staff_payroll_tb  WHERE del=1 AND staff_id='$s_id' AND payroll_month BETWEEN '$date2_3' AND '$date1_3' ORDER BY id ASC";
    //  echo $sql_group;
        
        $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
        if(mysqli_num_rows($result_group)>0)
        {
        $ecounter=0;
        while(($row_group=mysqli_fetch_array($result_group))!=false)
        {
        $t_tdstotal_3=$row_group[0];
        
     //  echo $t_tdstotal;
        
         $id_cards_details.='<tr>
        <td valign="middle" class="tab_text_content" align="center">3</td>
        	  <td valign="middle" class="tab_text_content" align="center">'.$fyear_3.' - '.$tyear_3.'</td>
        	   <td valign="middle" class="tab_text_content" align="center">'.IND_money_format($t_tdstotal_3).'</td>
        	   </tr>';
        $ecounter++;
        }
        }
        
    	
    	$id_cards_details.='
    	</table></td></tr>';
    /*	 $id_cards_details.='   <tr> <td valign="bottom" width="98%" class="mark_content">
        <table width="650" cellpadding="3" cellspacing="0" class="table_border" border="1">
<tr>
<td width="20" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content">S.No</p></td>
<td width="100" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content">Financial Year</p></td>
<td width="100" valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content">Total Tax Deducted Yearly</p></td></tr>
<tr>
<td width="20" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content">1)</p></td>
<td width="100" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content">Last Financial Year</p></td>
<td width="100" valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content">XXXX</p></td></tr>
<tr>
<td width="20" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content">2)</p></td>
<td width="100" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content">Previous Last Financial Year</p></td>
<td width="100" valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content">XXXX</p></td></tr>
<tr>
<td width="20" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content">3)</p></td>
<td width="100" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content">Last 3rd Financial Year</p></td>
<td width="100" valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content">XXXX</p></td></tr>


        </table></td></tr>*/
    	   
    	  $id_cards_details.='  <tr>
    	      <td valign="top">
    	        <div><p><strong>PUBLICATION POINTS</strong></p></div></td>
    	    </tr>
    	    
    	     <tr> <td valign="bottom" width="98%" class="mark_content">
        <table width="400" cellpadding="3" cellspacing="0" class="table_border" border="1">
<tr>
<td width="100" valign="middle" class="mark_td_bottom_border"><p class="pub_text_content">Professor & HOD</p></td>
<td width="100" valign="middle" class="mark_td_left_bottom_border"><p class="pub_text_content" style="float: right;padding-right: 47px;">/ 40</p></td></tr>
<tr>
<td width="100" valign="middle" class="mark_td_bottom_border"><p class="pub_text_content">Professor</p></td>
<td width="100" valign="middle" class="mark_td_left_bottom_border"><p class="pub_text_content" style="float: right;padding-right: 47px;">/ 40</p></td></tr>
<tr>
<td width="100" valign="middle" class="mark_td_bottom_border"><p class="pub_text_content">Reader</p></td>
<td width="100" valign="middle" class="mark_td_left_bottom_border"><p class="pub_text_content" style="float: right;padding-right: 47px;">/ 20</p></td></tr>
</table></td></tr>
    				<tr>
    				
    							    
    							    <p class="text_content1">(A certified copy each of my Form 16 (TDS certificate) for financial years* - is attached)</br>* In the case of Professor last three financial years and in the case of Reader last one financial year.</p>
    							    <p class="text_content1">For proof of the residential Address please attach any one of the following documents:-</p>
    							    <ol class="ol">
    							      <li>Ration Card</li>
    							      <li>Telephone Bill in the name of Deponent</li>
    							      <li>Election Card</li>
    							      <li>Water Bill in the name of the Deponent</li>
    							      <li>Proof of Children Education</li>
    							      <li>Electricity Bill in the name of Deponent</li>
    							   	   </ol>
                           </tr></br>
    			   </tr>
    	             <table class="content_table" border="0" cellpadding="0" cellspacing="0" width="100%">
    	    <tr>
    	      
    	        
    	                  <td align="left" height="40" valign="top" width="33%" >Phone & Fax Number of Dental College</td>
    	                  <td align="left" valign="top" width="3%" > : </td>
    	                  <td align="left" valign="top" width="65%" ><strong>044 - 2752 9628,2752 8082,2752 8083</br>Telefax : 044 – 2752 8081</strong></td>
    	              </tr>
    	              <tr>
    	                  <td align="left" height="40" valign="top" width="33%" >Address of Office</td>
    	                  <td align="left" valign="top" width="3%" > : </td>
    	                  <td align="left" valign="top" width="65%" ><strong>Adhiparasakthi Dental College & Hospital, Melmaruvathur – 603 319.</strong></td>
    	              </tr>
    	              <tr>
    	                  <td align="left" height="40" valign="top" width="33%" >Address of Residence</td>
    	                  <td align="left" valign="top" width="3%" > : </td>
    	                  <td align="left" valign="top" width="65%" ><strong>'.$staff_address.'</strong></td>
    	              </tr>
    	              <tr>
    	                  <td align="left" height="40" valign="top" width="33%" >Phone No.</td>
    	                  <td align="left" valign="top" width="3%" > : </td>
    	                  <td align="left" valign="top" width="65%" ><strong>'.$mobile_1.'</strong></td>
    	                  </tr>
    	              <tr>
    	                  <td align="left" height="40" valign="top" width="33%" >E-Mail address</td>
    	                  <td align="left" valign="top" width="3%" > : </td>
    	                  <td align="left" valign="top" width="65%" ><strong>'.$email_id.'</strong></td>
    	                  </tr>
    	              <tr>
    	                  <td align="left" height="40" valign="top" width="33%" >Date of joining the present Institution</td>
    	                  <td align="left" valign="top" width="3%" > : </td>
    	                  <td align="left" valign="top" width="65%" ><strong>'.$joined_date.'</strong></td>
    	                  </tr>
    	                  <tr>
    	                  <td align="left" height="40" valign="top" width="33%" >PAN NO</td>
    	                  <td align="left" valign="top" width="3%" > : </td>
    	                  <td align="left" valign="top" width="65%" ><strong>'.$s_pan_no.'</strong></td>
    	                  </tr>
    	                  <tr>
    	                  <td align="left" height="40" valign="top" width="33%" >AADHAAR CARD</td>
    	                  <td align="left" valign="top" width="3%" > : </td>
    	                  <td align="left" valign="top" width="65%" ><strong>'.substr($d_aadhar_no, 0, 4) . ' ' . substr($d_aadhar_no, 4, 4). ' ' . substr($d_aadhar_no, 8).'</strong></td>
    	                  </tr>
    	                  <tr>
    	                  <td align="left" height="40" valign="top" width="33%" >State Council Registration renewed till current year</td>
    	                  <td align="left" valign="top" width="3%" > : </td>
    	                  <td align="left" valign="top" width="65%" ><strong>Copy attached</strong></td>
    	                  </tr>
    	                  <tr>
    	                  <td align="left" height="40" valign="top" width="33%" >Certified Copy of Bank Statement /</br>Pass Book by the bank (6 months)</td>
    	                  <td align="left" valign="top" width="3%" > : </td>
    	                  <td align="left" valign="top" width="65%" ><strong>Copy attached</strong></td>
    	                  </tr>
    	                  <tr>
    	                  <td align="left" height="40" valign="top" width="33%" >I.T. Circle </td>
    	                  <td align="left" valign="top" width="3%" > : </td>
    	                  <td align="left" valign="top" width="65%" >-</td>
    	                  </tr>
    	                  <tr>
    	                  <td align="left" height="40" valign="top" width="33%" >Full time / Part time</td>
    	                  <td align="left" valign="top" width="3%" > : </td>
    	                  <td align="left" valign="top" width="65%" >I have been appointed as full-time	<strong>'.$s_designation.'</strong> at the said college. </br><strong>Appointment Order No. '.$appoi_order_no.' </br>Date :'.$appoi_order_date.'(Copy attached)</strong></br>.</td>
    	                  </tr>
    	                  <tr>
    	                  <td align="left" height="40" valign="top" width="33%" >Salary offered on the U.G.C.</br>Pay-Scales</td>
    	                  <td align="left" valign="top" width="3%" > : </td>
    	                  <td align="left" valign="top" width="65%" >I have been offered UGC Pay-Scales for the above said post by the above college authority</td>
    	                  </tr>
    	                  <tr>
    	                  <td align="left" height="40" valign="top" width="33%" >Letter of Acceptance</td>
    	                  <td align="left" valign="top" width="3%" > : </td>
    	                  <td align="left" valign="top" width="65%" ><strong>I have accepted the above offer (a copy of the	 Letter of acceptance is enclosed).</strong></td>
    	                  </tr>
    	            

    	             </table></tr>
    	            
    	    <tr><p class="text_content1">I also solemnly declare that the information furnished herein is true to the best of my knowledge and nothing has been concealed and no statement made therein is false.</p></tr>
    	              
    	   <div><p><strong>Deponent Signature:</br>Date:</strong></p></div>
    							    
    							    
    							    </div>
    							    
<div id="total_con" style="page-break-after:always;">
<div id="mark_content">
    	              
    	              <tr>
    	              <p class="text_content1" style="text-align:center;">--4--</p>
    	              </tr></br></br>     
    	              <tr>
    	              <p class="text_content1" style="text-align:justify;">This is to certify that the information given by the above deponent is correct and nothing has been concealed there from and deponent is working in the Department of '.$temp_major_str.' as '.$s_designation.' as a full-time teacher in our college and is not engaged in full – time private practice anywhere.</p>
    	              </tr></br></br></br></br>
    	             <tr>
    	              <div style="float:left;width:33%;"><p class="text_content1" style="text-align: center;"><strong>Principal Signature</strong></p></div>
    	              <div style="float:left;width:33%;"><p class="text_content1" style="text-align: center;"><strong>Deponent Signature</strong></p></div>
    	              <div style="float:left;width:33%;"><p class="text_content1" style="text-align: center;"><strong>Trustee Signature</strong></p></div>
    	              </tr></br></br></br></br></br></br></br></br>
    	              <tr>
    	              <div>
    	              <p style="border-top:dotted #666666 2px; margin:0px; padding:0px; ">&nbsp;</p>
    	              <p class="text_content1" style="text-align:center;"><strong>Attestation by Notary Public/Oath Commissioner</strong></p></div>
    	              </tr>
    	               <tr>
    	              <p class="text_content1" style="text-align:center;"><strong>CERTIFIED THAT THE DEPONENT</strong></p>
    	              <tr>
    	              <p class="text_content1" style="text-align:justify;">I, <strong>'.$staff_name.'</strong> '.$name_labe.' <strong>'.$s_father.'</strong>  Identified by __________________has solemnly affirmed before me at____________________on at Sl.No._____that the contents of the affidavit which have been read and explained to him/her are true and correct to his/her knowledge.</p>
    	              </tr></br></br></br>
    	              <tr><p class="text_content1" style="text-align:center;"><strong>Signature Notary Public / Oath Commissioner</strong></p>
    	              <p class="text_content1" style="text-align:justify;">We have verified all the relevant documents and confirmed that information given is true to our knowledge and the above staff member was present during the inspection.</p>
    	              </tr>
    	              </tr>    
    	                   
    	                </table>                
    	                </td>
    	              </tr>
    	          </table></td>
    	        </tr>
    	      </table>
    	</div>



    	';


$result_found_count++;
    				$counter++;
    	  }
    		}
}

        $bs_post_data = print_r($_REQUEST, true);
        $bs_post_data =addslashes($bs_post_data);
        ///////////////Update Log////////////////
        $log_object=array($url_ref,'Generate','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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
	<?PHP   echo $basic_style_details_array['basic']; ?>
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
    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
    <div class="col-sm-3">
      <?PHP
        $search_by_ref=$_POST['search_by'];
        $c1=$c2='';
        if($search_by_ref=='category')
        $c2='checked';
        else
        $c1='checked';

 		   if($_SERVER['REQUEST_METHOD']=='POST')
 		   {
 		   if($_POST['front_enable']==1)
 		   $check_11='checked="checked"';
 		   else
 		   $check_11='';
 		   if($_POST['back_enable']==1)
 		   $check_12='checked="checked"';
 		   else
 		   $check_12='';
 		   }
 		   else
 		   {
 		   $check_11='checked="checked"';
 		   $check_12='checked="checked"';
 		   }
      ?>
      <section class="panel">
      <header class="panel-heading">
      Filter
      </header>
      <div class="col-sm-12">
      <div class="form">
      <div class="form-group ">
      <label  class="control-label col-sm-12">
      Search By
      </label>
      <div class="col-sm-12">
        <label>    <input name="search_by" type="radio" value="roll_no" <?PHP echo $c1 ?> onClick="callSearchOption()"/>
           Staff ID</label>
        <label>  <input name="search_by" type="radio" value="category" <?PHP echo $c2 ?> onClick="callSearchOption()"/>
            Category </label>
      </div>
      </div>
      <div class="form-group ">
      <?PHP
      $hide_1=$hide_2=' style="display:none;" ';
      if($search_by_ref=='category')
      $hide_2='';
      else
      $hide_1='';

          $final_result_details='<div  id="rollno_search" '.$hide_1.'> <div class="col-xs-12"><input name="search_input" type="text" class="form-control" id="search_input" placeholder="staff ID seperated by ," value="'.$_POST['search_input'].'"/></div>   </div>';

          $final_result_details.='<div class="col-sm-12" id="batch_search" '.$hide_2.'> <select name="search_category" id="search_category" class="form-control" >
          <option value="">--Select--</option>';
          $sql_c_academic='SELECT * FROM  edu_setup_tb WHERE category="Category"  AND del!=0 ORDER BY category_order ASC';
          $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
          while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
          {
        $s_id=$row_c_academic['id'];
                                                                  $category_name=$row_c_academic['category_name'];
          if(($s_id==$_POST['search_category']))
          $final_result_details.='<option value="'.$s_id.'"  selected>'.$category_name.'</option>';
          else
          $final_result_details.='<option value="'.$s_id.'"  >'.$category_name.'</option>';
          }
          $final_result_details.='</select></div></div>
             <div class="form-group "><div class="col-xs-12"><button class="btn btn-lg btn-danger pull-right" name="Submit" type="submit" value="Go">Go</button></div>';

          echo $final_result_details;
      ?>
      </div>
      <div class="form-group" id="sResult_pane">

      </div>

      </div>
      </div>
      </section>
    </div>
      <div class="col-sm-9" id="form_details_pane">
  <?PHP 
  if($result_found_count!='')
  {
      echo  '<div class="row"><div class="col-sm-12  padding-tb15">
      <section class="panel">
        <div class="row col-sm-12  padding-tb15">
        <div class="form">
           <div class="col-sm-8">
           <p class="text-danger">Search results : '.($result_found_count+0).' found...</p>
           '.($id_cards_details?' <p>
             Letter generated successfully. Press "Print" button for preview or print.
             </p>':"").'
           </div>
            <div class="col-sm-4">
             '.($id_cards_details?'<input name="Submit2" type="button" class="btn btn-info" id="Submit" onclick="callPrintContent(\'idcard_details_span\',\'0\',\'idcard_style_id\')" value="Print" />':"").'
            </div>
        </div>
        </div>
        </section>
        </div></div>';
        if($id_cards_details)
        echo '<div class="col-sm-12" id="idcard_details_span" style="display:none;">'.$id_cards_details.'</div>';

  }   ?>
      </div>
    </form>
    <textarea id="idcard_style_id" style="display:none;"><?PHP $style_txt="<link href='css/affidavit.css' rel='stylesheet' type='text/css' /> <style>
    #total {
    height: 1300px;
    width: 780px;	
    padding-top: 25px;	
    padding-right: 25px;	
    padding-bottom: 0px;	
    padding-left: 35px;
    }
    #total_con {
    height: 1300px;
    width: 780px;	
    padding: 35px;	
    }
    .absolute {
  position: absolute;
  width: 50%;
  bottom: 10px;
  
} 
    </style>"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span>
   <?PHP   echo $basic_js_details_array['basic']; ?>
   <script type="text/javascript">

   function callSearchOption()
   {
     var sopt=document.getElementsByName('search_by');
     if(sopt[0].checked==true){
       document.getElementById('rollno_search').style.display='block';
       document.getElementById('batch_search').style.display='none';
     }
     else{
       document.getElementById('rollno_search').style.display='none';
       document.getElementById('batch_search').style.display='block';
     }
   }

 <?PHP
  if($id_cards_details) echo "$(document).ready(function() { callPrintContent('idcard_details_span','0','idcard_style_id') });";



 ?>
   </script>
  </body>
</html>
