<?PHP 
session_start();
if(empty($_SESSION['empusername_login'])){
header("location:logout");
exit;   // stop here: without exit the script went on and returned the page with its data to requests without a session
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate('staff_affidavit_aicte.php');   // this page's own admin menu permission (the gate exits when denied)

if($_SERVER['REQUEST_METHOD']=='POST')
{
  if($_POST['Submit']=='Go')
  {
      
    $search_by=$_POST['search_by'];
    $search_input=$_POST['search_input'];
    $search_category=$_POST['search_category'];
    $pub_year=$_POST['pub_year'];
    $page_no=$_POST['page_no'];
    
    $p_affidavit=$_POST['affidavit'];
    
    $affidavit_str='';
    if($p_affidavit==1)
    {
       $affidavit_str=' AND p_main=1 '; 
    }
    else
    $affidavit_str='';
    
    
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
    $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND job_category='$search_category' AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) ORDER BY staff_id";
    }
    
    if($page_no==1)
    {
    $page1=' style="page-break-after:always;" ';
    $page2=' style="display:none;page-break-after:always;" ';
    $page3=' style="display:none;page-break-after:always;" ';
    $page4=' style="display:none;page-break-after:always;" ';
    $page5=' style="display:none;page-break-after:always;" ';    
    }
    else if($page_no==2)
    {
    $page1=' style="display:none;page-break-after:always;" ';
    $page2=' style="page-break-after:always;" ';
    $page3=' style="display:none;page-break-after:always;" ';
    $page4=' style="display:none;page-break-after:always;" ';
    $page5=' style="display:none;page-break-after:always;" ';    
    }
    else if($page_no==3)
    {
    $page1=' style="display:none;page-break-after:always;" ';
    $page2=' style="display:none;page-break-after:always;" ';
    $page3=' style="page-break-after:always;" ';
    $page4=' style="display:none;page-break-after:always;" ';
    $page5=' style="display:none;page-break-after:always;" ';    
    }
    else if($page_no==4)
    {
    $page1=' style="display:none;page-break-after:always;" ';
    $page2=' style="display:none;page-break-after:always;" ';
    $page3=' style="display:none;page-break-after:always;" ';
    $page4=' style="page-break-after:always;" ';
    $page5=' style="display:none;page-break-after:always;" ';    
    }
     else if($page_no==5)
    {
    $page1=' style="display:none;page-break-after:always;" ';
    $page2=' style="display:none;page-break-after:always;" ';
    $page3=' style="display:none;page-break-after:always;" ';
    $page4=' style="display:none;page-break-after:always;" ';  
    $page5=' style="page-break-after:always;" ';
    }
    else 
    {
    $page1=' style="page-break-after:always;" ';
    $page2=' style="page-break-after:always;" ';
    $page3=' style="page-break-after:always;" ';
    $page4=' style="page-break-after:always;" ';
    $page5=' style="page-break-after:always;" ';    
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
    	//	$staff_image="<img src='files/staff_idcard/$banner_image'  width='110px' height='135px'  />";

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
$pvt_clinic_name=$row_section['pvt_clinic_name'];
$pvt_clinic_city=$row_section['pvt_clinic_city'];
$pvt_clinic_remarks=$row_section['pvt_clinic_remarks'];
    
       
   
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
 $d_aadhar_no=stripslashes($d_aadhar_no);
$d_passport_no=stripslashes($d_passport_no);
$d_driving_lic=stripslashes($d_driving_lic);
$d_voter_id=stripslashes($d_voter_id);
$d_eb_proof=stripslashes($d_eb_proof);
$d_rental_agree=stripslashes($d_rental_agree);  

$pvt_clinic_name=stripslashes($pvt_clinic_name);
$pvt_clinic_city=stripslashes($pvt_clinic_city);
$pvt_clinic_remarks=stripslashes($pvt_clinic_remarks);

if($pvt_clinic_name==''){
    $private_clinic="I am not having private practice anywhere.";
}
else {
    $private_clinic="I am practicing at $pvt_clinic_name in the city of $pvt_clinic_city and my days and hours of practice are $pvt_clinic_remarks.";
}

    	$staff_name=stripslashes(trim($name_title.' '.$s_name.' '.$s_initial));
    	$s_dob_date=date('d/m/Y',strtotime($s_dob_date));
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
        
        $path1="files/staff_idcard/".$staff_id.".png";
        if(file_exists($path1))
        $staff_photo_link="<img src='$path1' width='110px' height='135px' />";

    	$address_details=$staff_name.',<br><font>'.$s_designation.',<br>'.$s_department.',<br>RIT & Hospital</font>';

$address_ref='';

if($door_no)
$address_ref=$door_no.' ';
if($street)
$address_ref.=$street;
if($post)
$address_ref.=', '.$post;
if($taluk)
$address_ref.=', '.$taluk;
if($district)
$address_ref.=',</br> '.$district;
if($state)
$address_ref.=', '.$state;
if($pincode)
$address_ref.=' - '.$pincode;
$staff_address=stripslashes($address_ref);

$c_address_ref='';

if($c_door_no)
$c_address_ref=$c_door_no.' ';
if($c_street)
$c_address_ref.=$c_street;
if($c_post)
$c_address_ref.=', '.$c_post;
if($c_taluk)
$c_address_ref.=', '.$c_taluk;
if($c_district)
$c_address_ref.=',</br> '.$c_district;
if($c_state)
$c_address_ref.=', '.$c_state;
if($c_pincode)
$c_address_ref.=' - '.$c_pincode;
$c_staff_address=stripslashes($c_address_ref);


if((trim(strtolower($staff_gender))=='female') ){
            $name_labe="D/o";}
        else{
            $name_labe="S/o";}

    	$id_cards_details.='<div id="total_con" '.$page1.'>
                <table  class="header_line" border="0" cellpadding="0" cellspacing="0" width="780px">
    	    <tr>
    	      <td nowrap="nowrap" valign="bottom" width="30%">
    	      <div style="padding-right:25px;width:100%;text-align:right">
                <p class="text_content""><p>(Appendix -1)</p></div>
                
                <div style=" text-align:center; font-size:20px;"><strong>AFFIDAVIT</strong></p></div></td>
    	    </tr>
    	  </table>
                
                
                
    	
<div id="mark_content">
    	   <table class="content_table" border="0" cellpadding="0" cellspacing="0" width="780px">
    	    <tr> <td valign="bottom" width="100%">
            <div style="float:left;width:80%;">
                <p class="text_content" style="text-align:justify;">1.  I, <strong>'.$staff_name.'</strong> '.$name_labe.' <strong>'.$s_father.'</strong></p>
    			<p class="text_content">2.  Date of Birth (DD/MM/YYYY)   :            <strong style="letter-spacing: 5px;">'.$s_dob_date.'</strong> </p>
    			<p class="text_content">3.  Residential Address of Faculty </p>
    			    <p style="padding-left: 50px;float: left;margin-top: 0px;">a. Present :</p><p style="padding-left: 160px;"><strong>'.$c_staff_address.'</strong> </p><p style="padding-left: 50px;float: left;margin-top: 0px;">b. Permanent :</p><p style="padding-left: 160px;"><strong>'.$staff_address.'</strong> </p>
    			<p class="text_content">4.  Contact Detials: </br><p style="padding-left: 50px;">Mobile No.: <strong style="padding-left: 150px;">'.$mobile_1.'  </strong></br> Resi. Tel. No. with STD Code: <strong style="padding-left: 30px;">'.$landline_no.' </strong></br> Email:<strong style="padding-left: 185px;"> '.$email_id.' </strong></p></div>
    		<div><p class="text_content">'.$staff_phto_link.'</p></div>
    			</td></tr>
    	  </table>
    	 <table class="content_table" border="0" cellpadding="0" cellspacing="0" width="780px" style="height: 120px;">
    	    <tr> <td valign="bottom" width="100%" style="height: 120px;">
    	    <div style="float:left;width:50%;">
                <p class="text_content" style="text-align:justify;">(Signature of Faculty)</p></div>
                <div style="float:right;width:50%;">
                <p class="text_content" style="text-align:right;">(Signature of Dean/Principal)</br></br>Contd/....2</p></div>
                </td></tr>
    	  </table>
</div>
</div>

<div id="total_con" '.$page2.'>
<div id="mark_content">
<p class="header_line_1" style="text-align:center;">--2--</p>    	   
<table class="content_table" border="0" cellpadding="0" cellspacing="0" width="780px" style="text-align:left;">
<tr>
<td valign="top"><div>
<p class="text_content">5.   Any one documents from 5a and 5b is mandatory:</p>
<table width="98%" cellpadding="3" cellspacing="0" class="table_border" border="1">
<tr>
<td width="20" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_dci"><strong>5a</strong></p></td>
<td width="140" valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content_dci"><strong>Proof of Photo ID</strong></p></td>
<td width="140" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_dci"><strong>Document No.</strong></p></td>
<td width="20" valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content_dci"><strong>5b</strong></p></td>
<td width="140" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_dci"><strong>Proof of Residence</strong></p></td>
<td width="140" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_dci"><strong>Document No.</strong></p></td>
</tr>
<tr>
<td   valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_proof">1</p></td>
<td   valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content_proof">Passport</p></td>
<td   valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_proof"><strong>'.$d_passport_no.'</strong></p></td>
<td   valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content_proof">1</p></td>
<td   valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_proof">Passport</p></td>
<td   valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_proof"></p></td></tr>
<tr>
<td   valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_proof">2</p></td>
<td   valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content_proof">Voter ID Card</p></td>
<td   valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_proof"><strong>'.$d_voter_id.'</strong></p></td>
<td   valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content_proof">2</p></td>
<td   valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_proof">Aadhaar Card</p></td>
<td   valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_proof"><strong>'.substr($d_aadhar_no, 0, 4) . ' ' . substr($d_aadhar_no, 4, 4). ' ' . substr($d_aadhar_no, 8).'</strong></p></td></tr>
<tr>
<td   valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_proof">3</p></td>
<td   valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content_proof">Driving License</p></td>
<td   valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_proof">'.$d_driving_lic.'</p></td>
<td   valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content_proof">3</p></td>
<td   valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_proof">Voter ID Card</p></td>
<td   valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_proof">'.$d_voer_id.'</p></td>
</tr>
<tr>
<td   valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_proof">4</p></td>
<td   valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content_proof">Aadhaar Card</p></td>
<td   valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_proof"><strong>'.substr($d_aadhar_no, 0, 4) . ' ' . substr($d_aadhar_no, 4, 4). ' ' . substr($d_aadhar_no, 8).'</strong></p></td>
<td   valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content_proof">4</p></td>
<td   valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_proof" style="line-height: 15px;">Bill - Electricity /</br> Landline Phone</p></td>
<td   valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_proof">'.$a.'</p></td></tr>
<tr>
<td   valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_proof">5</p></td>
<td   valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content_proof">'.$a.'</p></td>
<td   valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_proof">'.$a.'</p></td>
<td   valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content_proof">5</p></td>
<td width="100" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_proof">Regd. Rent Agreement</p></td>
<td width="100" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_proof">'.$d_rental_agree.'</p></td></tr>
</table></div>
<div style="padding-left: 40px;"><small>Note:- Original Documents are mandatory for verfication. All Documents/Certified Translation, must be in English.</small></div>
    	      <div><p class="text_content">6.   Pan Card No. <strong>'.$s_pan_no.'</strong><small style="padding-left: 25px;">Certified copy to be enclosed</small></p></div>
    	      <div><p class="text_content">7.   Aadhaar Card No. <strong>'.substr($d_aadhar_no, 0, 4) . ' ' . substr($d_aadhar_no, 4, 4). ' ' . substr($d_aadhar_no, 8).'</strong><small style="padding-left: 25px;">Certified copy to be enclosed</small></p></div>


</td></tr></table>   	 
</div>
</div>';
  
  
  $id_cards_details.='
<div id="total_con" '.$page3.'>
<div id="mark_content">
<p class="text_content1" style="text-align:center;">--3--</p> 
<div><p class="text_content">8.   QUALIFICATIONS:</p>
    	      ';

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
        <table width="98%" cellpadding="3" cellspacing="0" class="table_border" border="1">
<tr>
<td valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_dci">Degree</p></td>
<td valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content_dci">RIT of Study</p></td>
<td valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content_dci">University</p></td>
<td valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content_dci">Year & Month of Passing</p></td>
<td valign="middle"  height="35" class="mark_td_left_bottom_border"><p class="tab_text_content_dci">Speciality</p></td>
<td valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content_dci">Name of the State RIT Council</p></td>
<td valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content_dci">Reg. No. of UG & PG with date</p></td>

        </tr>';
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
        

  $registr_details=$g_regi_no.'<br><small>Dt: '.$g_regi_date.'</small>';

  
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
        	  
        	   <td valign="middle"    class="tab_text_content_dci" align="center"> '.$temp_dept_str.'</td>
            <td valign="middle"  style="font-size: 12px;" class="tab_text_content_dci" align="center">'.$g_institution.'</td>
             <td valign="middle" class="tab_text_content_dci" align="center">'.$temp_university_str.'</td>
        	   <td valign="middle" class="tab_text_content_dci"  align="center">'.$g_yop.'</td>
        	   <td valign="middle" class="tab_text_content_dci"  align="center">'.$temp_major_str.'</td>
        	   <td valign="middle" class="tab_text_content_dci" align="center">'.$temp_council_str.'</td>
        	   <td valign="middle" class="tab_text_content_dci" align="center">'.$registr_details.'</td>
             

              </tr>';
        $ecounter++;
        }
        }

$sql_section="SELECT * FROM staff_experience_tb  WHERE del=1 AND staff_id='$s_id'  ORDER BY id ASC";

       $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
        if(mysqli_num_rows($result_group)>0)
        {
        $ecounter=0;
        while(($row_section=mysqli_fetch_array($result_group))!=false)
        {
        $a_id=$row_section['id'];
      $ll_institution=$row_section['institution'];
      $ll_to_date=$row_section['to_date'];
      $ll_location=$row_section['location'];
      
      if($ll_to_date!="0000-00-00")
      $ll_to_date=date('d-m-Y',strtotime($ll_to_date));
        }
        }
        
        if($a_id='%a%')
     { 
         if($ll_to_date==0000-00-00)
         {
            $ll_todate=''; 
         }
         else
         {
             $ll_todate=$ll_to_date;
         }
        
      $ll_gwinstitution=$ll_institution;
      $ll_glocation=$ll_location; }
      else
    {  $ll_todate='Not Applicable';
      $ll_gwinstitution='Not Applicable';	
      $ll_glocation='Not Applicable';		}
$id_cards_details.='</table></div>
    	       <div style="padding-left: 40px;"><small>*Enclosed certified copy of the State Council Registration renewed till date.</small></div> 
    	      <div><p class="text_content">9.   Present Designation : <strong>'.$s_designation.'</strong></p></div>
    	      <div><p class="text_content" style="float:left;">10.   Name and Postal Address of RIT/Institution : </p><p ><strong>RIT AND HOSPITAL, Kuthambakkam,Chennai - 603319.</strong></p></div>
    	      <div><p class="text_content">11.   Present Institute Appointment Order No.:<strong> '.$appoi_order_no.', Date :'.$appoi_order_date.'</strong></p></div>
    	      <div><p class="text_content">12.   Before joining present institution I was working at <strong>'.$ll_gwinstitution.'</strong> as <strong>'.$ll_glocation.'</strong> and relieved on <strong>'.$ll_todate.'</strong> after resigning.
    	      <ol class="ol">
    				    <li>Appointment Order No. : <strong >'.$pre_app_no.'</strong> of the previous appointment. </li>
    				    <li>Relieving Order No. : <strong>'.$pre_reliv_no.'</strong> </li>
    				</ol>
    	      
    	      </p></div>
    	      <div><p class="text_content">13.   TEACHING EXPERIENCE:</p>
<table width="98%" cellpadding="3" cellspacing="0" class="table_border" border="1">
<tr>
<td valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_dci">Position</p></td>
<td valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content_dci">Name of Institution</p></td>
<td valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content_dci">From</p></td>
<td valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content_dci">To</p></td>
<td valign="middle"  height="35" class="mark_td_left_bottom_border"><p class="tab_text_content_dci">Total Experience Y-M-D</p></td>

        </tr>';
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
        	  
        	   <td valign="middle" height="40" class="tab_text_content_dci" > '.$g_location.'</td>
            <td valign="middle"  style="font-size: 12px;"  class="tab_text_content_dci" align="center">'.$g_winstitution.'</td>
             <td valign="middle" class="tab_text_content_dci" align="center" nowrap>'.$g_from_date_str.'</td>
        	   <td valign="middle" class="tab_text_content_dci"  align="center"nowrap>'.$g_to_date_str.'</td>
        	   <td valign="middle" class="tab_text_content_dci" nowrap="nowrap" align="center" >'.$years.' year(s) '.$months.' month(s) '.$days.' day(s) </td>
        	

              </tr>';
        }
          
        $ecounter++;
        }
        }

     $sql_group="SELECT from_date, to_date, designation FROM staff_designation_tb  WHERE del=1 AND staff_id='$s_id'  ORDER BY id ASC";
      // echo $sql_group;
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
       // $h_to_date_diff='2022-08-10';
       $h_to_date_diff=date('Y-m-d');
       }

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
        	  
        	   <td valign="middle" height="30" class="tab_text_content_dci" > '.$temp_design_str.'</td>
            <td valign="middle"  style="font-size: 12px;"  class="tab_text_content_dci" align="center"><label>RIT & Hospital</label></td>
             <td valign="middle" class="tab_text_content_dci" align="center" nowrap>'.$h_from_date.'</td>
        	   <td valign="middle" class="tab_text_content_dci"  align="center" nowrap>'.$h_to_date_str.'</td>
        	   <td valign="middle" class="tab_text_content_dci"  align="center" nowrap>'.$years.' year(s) '.$months.' month(s) '.$days.' day(s) </td>
        	   

              </tr>';
        $ecounter++;
        }
        }
  
   $diff_total_sum+= $diff_total+$diff_totals;
$years_s = floor($diff_total_sum / (365*60*60*24));
$months_s = floor(($diff_total_sum - $years_s * 365*60*60*24) / (30*60*60*24));
$days_s = floor(($diff_total_sum - $years_s * 365*60*60*24 - $months_s*30*60*60*24)/ (60*60*24)); 

    	
    	$id_cards_details.='<tr>
<td colspan="4" width="100" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_dci"><strong>Total Experience</strong></p></td>
<td width="200" valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content_dci"><strong>'.$years_s.' year(s) '.$months_s.' month(s) '.$days_s.' day(s) </strong></p></td></tr>
</table><div style="padding-left: 40px;"><small>* Less than one year teaching experience will not be considered. * Use separate box for each Institution.</small></div>
</div>
    	      <table class="content_table" border="0" cellpadding="0" cellspacing="0" width="780px">
    	    <tr> <td valign="bottom" width="100%" style="height: 120px;">
    	    <div style="float:left;width:50%;">
                <p class="text_content" style="text-align:justify;">(Signature of Faculty)</p></div>
                <div style="float:right;width:50%;">
                <p class="text_content" style="text-align:right;">(Signature of Dean/Principal)</br></br>Contd/....3</p></div>
                </td></tr>
    	  </table>

 </div>
</div>'; 
  
  
  
  
    								
    								

$id_cards_details.='
<div id="total_con" '.$page4.'>
<div id="mark_content">
<p class="text_content1" style="text-align:center;">--4--</p>    
<table class="content_table" border="0" cellpadding="0" cellspacing="0" width="780px"><tr><td valign="top">
<div><p class="text_content">14.   TOTAL SALARY DRAWN FROM THE RIT IN THE LAST SIX(6) MONTHS:(List enclosed)</p>
<table width="98%" cellpadding="3" cellspacing="0" class="table_border" border="1">
<tr>
<td width="10%" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_dci">S.No</p></td>
<td width="30%" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_dci">Month</p></td>
<td width="30%" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_dci">Amount Received</p></td>
<td width="30%" valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content_dci">Tax Deducted</p></td>

        </tr>';
           $sql_section="SELECT * FROM staff_payroll_tb  WHERE del=1 AND staff_id='$s_id'ORDER BY id DESC LIMIT 6";
       $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
        if(mysqli_num_rows($result_group)>0)
        {
        $ecounter=1;
        while(($row_section=mysqli_fetch_array($result_group))!=false)
        {
        $a_id=$row_section['id'];
      $payroll_month=$row_section['payroll_month'];
      $net_pay=$row_section['net_pay'];
      $tds_amount=$row_section['tds_amount'];
      // $salary_month=jdmonthname($payroll_month,0);
      $salary_month = date('F', mktime(0, 0, 0, (int)$payroll_month, 1));
      $payroll_month=date('F-Y',strtotime($payroll_month));
       $id_cards_details.='  
      <tr>
        	  
        	   <td valign="middle" height="30" class="tab_text_content_dci" > '.$ecounter++.'</td>
            <td valign="middle"    class="tab_text_content_dci" align="center">'.$payroll_month.'</td>
             <td valign="middle" class="tab_text_content_dci" align="center">'.IND_money_format("$net_pay").'</td>
        	   <td valign="middle" class="tab_text_content_dci"  align="center">'.IND_money_format("$tds_amount").'</td>
        	   
        	   

              </tr>';
       // $ecounter++;
      
      
        }
        }
           
           
    	
    	$id_cards_details.='</table><div style="padding-left: 40px;"><small>'.$cmonth.'(Last Six(6) months - Certified Copy of Bank Statement/Pass Book by the bank must be attached)</small></div></div>
<div><p class="text_content">15.   TDS FOR THE LAST THREE FINANCIAL YEARS:</p>
<table width="98%" cellpadding="3" cellspacing="0" class="table_border" border="1">
<tr>
<td width="10%" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_dci">S.No</p></td>
<td width="50%" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_dci">Financial Year</p></td>
<td width="40%" valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content_dci">Total Tax Deducted Yearly</p></td>

        </tr>';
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
        <td valign="middle" class="tab_text_content_dci" align="center">1</td>
        	  <td valign="middle" class="tab_text_content_dci" align="center">'.$fyear_1.' - '.$tyear_1.'</td>
        	   <td valign="middle" class="tab_text_content_dci" align="center">'.IND_money_format($t_tdstotal_1).'</td>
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
        <td valign="middle" class="tab_text_content_dci" align="center">2</td>
        	  <td valign="middle" class="tab_text_content_dci" align="center">'.$fyear_2.' - '.$tyear_2.'</td>
        	   <td valign="middle" class="tab_text_content_dci" align="center">'.IND_money_format($t_tdstotal_2).'</td>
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
        <td valign="middle" class="tab_text_content_dci" align="center">3</td>
        	  <td valign="middle" class="tab_text_content_dci" align="center">'.$fyear_3.' - '.$tyear_3.'</td>
        	   <td valign="middle" class="tab_text_content_dci" align="center">'.IND_money_format($t_tdstotal_3).'</td>
        	   </tr>';
        $ecounter++;
        }
        }
        

    	$id_cards_details.='</table><div style="padding-left: 40px;"><small>(Copy of Form 16 generated from TRACES for last three financial years to be attached)</small></div></div>
    	<div><p class="text_content">16.   DETAILS OF PUBLICATIONS:</p>
<table width="98%" cellpadding="3" cellspacing="0" class="table_border" border="1">
<tr>
<td width="10%" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_dci">S.No</p></td>
<td width="50%" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_dci">Title of the Articles</p></td>
<td width="30%" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content_dci">Journal Details</p></td>
<td width="10%" valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content_dci">Points</p></td>

        </tr>';
           $sql_section="SELECT * FROM staff_publication_tb  WHERE del=1 AND staff_id='$s_id' AND p_points>0 AND p_year>'$pub_year' $affidavit_str ORDER BY p_year DESC";
           //echo $sql_section;
       $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
        if(mysqli_num_rows($result_group)>0)
        {
        $ecounter=1;
        while(($row_section=mysqli_fetch_array($result_group))!=false)
        {
        $a_id=$row_section['id'];
      $p_journal_name=$row_section['p_journal_name'];
      $p_title_name=$row_section['p_title_name'];
      $p_month=$row_section['p_month'];
      $p_year=$row_section['p_year'];
      $p_volume=$row_section['p_volume'];
      $p_page=$row_section['p_page'];
      $p_points=$row_section['p_points'];
      //$p_mon_year=$row_section['p_mon_year'];
      //$p_mon_year=date('F-Y',strtotime($p_mon_year));
      
       $id_cards_details.='  
      <tr>
        	  
        	   <td valign="middle" height="30" class="tab_text_content_dci" > '.$ecounter++.'</td>
            <td valign="middle"    class="pub_text_content" align="center">'.$p_title_name.'</td>
             <td valign="middle" class="pub_text_content" align="center">'.$p_journal_name.'.<br> '.$p_year.'-'.$p_month.'; '.$p_volume.': '.$p_page.'</td>
        	   <td valign="middle" class="tab_text_content_dci"  align="center">'.$p_points.'</td>
        	   
        	   

              </tr>';
       // $ecounter++;
      
      
        }
        }
           
           
    	
    	$id_cards_details.='</table><div style="padding-left: 40px;"><small>Note: Submit certified clear Photocopies of all the documents mentioned in Serial No. 5, 6, 7, 8, 11, 12, 14 & 15 alongwith the Affidavit, Serial No. 13 & 16 to be submitted separately. All copies must be signed by the faculty member and counter signed by the Principal/Dean with date.</small></div></div>

</td></tr></table> 
<table class="content_table" border="0" cellpadding="0" cellspacing="0" width="780px">
    	    <tr> <td valign="bottom" width="100%" style="height: 120px;">
    	    <div style="float:left;width:50%;">
                <p class="text_content" style="text-align:justify;">(Signature of Faculty)</p></div>
                <div style="float:right;width:50%;">
                <p class="text_content" style="text-align:right;">(Signature of Dean/Principal)</br></br>Contd/....4</p></div>
                </td></tr>
    	  </table>
</div>
</div>';
/*$id_cards_details.='
<div id="total_con" style="page-break-after:always;">
<div id="mark_content">
<p class="text_content1" style="text-align:center;">--4--</p> </br>
<table class="content_table" border="0" cellpadding="0" cellspacing="0" width="100%">
<tr>
<td valign="top">




<table class="content_table" border="0" cellpadding="0" cellspacing="0" width="780px">
    	    <tr> <td valign="bottom" width="100%" style="height: 120px;">
    	    <div style="float:left;width:50%;">
                <p class="text_content" style="text-align:justify;">(Signature of Faculty)</p></div>
                <div style="float:right;width:50%;">
                <p class="text_content" style="text-align:right;">(Signature of Dean/Principal)</br></br>Contd/....3</p></div>
                </td></tr>
    	  </table>
</td></tr></table>   
</div>
</div> '; */

$id_cards_details.='<div id="total_con" '.$page5.'>
<div id="mark_content">
<p class="text_content1" style="text-align:center;">--5--</p> </br>
<p class="text_content1" style="text-align:center;"><strong>DECLARATION</strong></p>
<table class="content_table" border="0" cellpadding="0" cellspacing="0" width="100%">
<tr>
<td valign="top">
<div>
<p class="text_content" style="float: left;margin: 0px;">1</p>
<p class="text_content" style="padding-left: 30px;text-align:justify;">I, <strong>'.$staff_name.'</strong> '.$name_labe.' <strong>'.$s_father.'</strong> do hereby give an undertaking that I am working as a full time salaried employee (as per UGC Norms) designated as <strong>'.$s_designation.'</strong> in the Department of <strong>'.$s_department.'</strong> at <strong>RIT and Hospital</strong> on all working days, working Hours from 08:30 am to 03:30 pm.</p></div>
<div>
<p class="text_content" style="float: left;margin: 0px;">2</p>
<p class="text_content" style="padding-left: 30px;">I am working as a  Full Time/Part Time* faculty.</br>
(*As per Rule 16 of DCI, Master of RIT Surgery Course Regulations, 2017)
</p></div>
<div>
<p class="text_content" style="float: left;margin: 0px;">3</p>
<p class="text_content" style="padding-left: 30px;text-align:justify;">I have not presented myself to any other Institution as a faculty in the current academic year for the purpose of DCI Inspection.</p></div>
<div>
<p class="text_content" style="float: left;margin: 0px;">4</p>
<p class="text_content" style="padding-left: 30px;text-align:justify;">'.$private_clinic.'</p></div>
<div>
<p class="text_content" style="float: left;margin: 0px;">5</p>
<p class="text_content" style="padding-left: 30px;text-align:justify;">I, hereby, declare that the above information and documents provided by me are absolutely true, correct and authentic to the best of my knowledge.  In the event of any statement made in this declaration is found to be incorrect or false. I fully understand that I am liable for any necessary disciplinary/legal action.</p></div>
<table class="content_table" border="0" cellpadding="0" cellspacing="0" width="780px">
    	    <tr> <td valign="bottom" width="100%" style="height: 120px;">
    	    <div style="float:left;width:50%;">
                <p class="text_content" style="text-align:justify;">Date:</p></div>
                <div style="float:right;width:50%;">
                <p class="text_content" style="text-align:right;">Signature of the Depondent</p></div>
                </td></tr>
    	  </table>
<div><p class="text_content">This is to certify that the information given by the above deponent is correct and nothing has been concealed and deponent is working in the <strong>'.$s_department.'</strong> as <strong>'.$s_designation.'</strong> as a full-time teacher in our RIT and is not engaged in full-time private practice anywhere.</p></div>
    	    <table class="content_table" border="0" cellpadding="0" cellspacing="0" width="780px">
    	    <tr> <td valign="bottom" width="100%" style="height: 120px;">
    	    <div style="float:left;width:50%;">
                <p class="text_content" style="text-align:justify;">Signature of the Principal of the RIT</br>with seal and date</p></div>
                <div style="float:right;width:50%;">
                <p class="text_content" style="text-align:right;">Signature of the Chairman of the Trust</br>with seal and date</p></div>
                </td></tr>
    	  </table>  
    	      <div>
    	              <p style="border-top:dotted #666666 2px; margin:0px; padding:0px; ">&nbsp;</p>
    	              <p class="text_content1" style="text-align:center;"><strong>Attestation by Notary Public/Oath Commissioner</strong></p></div>
    	              <div><p class="text_content1" style="text-align:center;"><strong>CERTIFIED THAT THE DEPONENT</strong></p></div>
    	              <div><p class="text_content1" style="text-align:justify;">I, <strong>'.$staff_name.'</strong> '.$name_labe.' <strong>'.$s_father.'</strong>  Identified by __________________has solemnly affirmed before me at____________________on at Sl.No._____that the contents of the affidavit which have been read and explained to him/her are true and correct to his/her knowledge.</p></div></br>
    	              <div><p class="text_content1" style="text-align:center;"><strong>Signature Notary Public / Oath Commissioner</strong></p>
    	              <p style="border-top:dotted #666666 2px; margin:0px; padding:0px; ">&nbsp;</p></br></br>
    	              <p class="text_content1" style="text-align:center;"><strong>Counter Signature of the Deponent</br>
(On the day of Inspection)
</strong></p>
    	              <p class="text_content1" style="text-align:justify;">We have verified all the relevant documents and confirmed that information given is true to our knowledge and the above staff member was present during the inspection.</p></div>
    	      
    	      <table class="content_table" border="0" cellpadding="0" cellspacing="0" width="780px">
    	    <tr> <td valign="bottom" width="100%" style="height: 120px;">
    	    <div style="float:left;width:50%;">
                <p class="text_content" style="text-align:justify;">(Signature of Inspector – 1)</br>Dr. _________________________________________</br>Date ________________________</p></div>
                <div style="float:right;width:50%;">
                <p class="text_content" style="text-align:right;">(Signature of Inspector – 2)</br>Dr. _________________________________________</br>Date ________________________</p></div>
                </td></tr>
    	  </table>  
    <p class="text_content1" style="text-align:justify;">[N.B. Please note that making false statement in the affidavit will attract the relevant provisions of the Indian Penal Code etc.]</p>	      

</td></tr></table>   	 
</div>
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


$af_check='';
if($_POST['affidavit']==1)
{
  $af_check='checked';  
}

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
            
            <label>  <input name="affidavit" type="checkbox" value="1" <?PHP echo $af_check;?> />
            Affidavit </label>
            
            
            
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
             <div class="form-group ">
             <div class="col-sm-4"><input name="page_no" type="text" class="form-control" id="page_no" placeholder="Page No." value="'.$_POST['page_no'].'"/></div>
             
             <div class="col-sm-4"><input name="pub_year" type="text" class="form-control" id="pub_year" placeholder="Pub. Year" value="'.$_POST['pub_year'].'"/></div></div><div class="form-group "><div class="col-xs-12"><button class="btn btn-lg btn-danger pull-right" name="Submit" type="submit" value="Go">Go</button></div>';

/*<div style="width:10%;float:left;text-align: center;">1
					<input name="page_1" type="checkbox" class="form-control" id="page_1"  value="'.$_POST['page_1'].'"/>
					</div><div style="width:10%;float:left;text-align: center;">2
					<input name="page_2" type="checkbox" class="form-control" id="page_2"  value="'.$_POST['page_2'].'"/>
					</div><div style="width:10%;float:left;text-align: center;">3
					<input name="page_3" type="checkbox" class="form-control" id="page_3"  value="'.$_POST['page_3'].'"/>
					</div><div style="width:10%;float:left;text-align: center;">4
					<input name="page_4" type="checkbox" class="form-control" id="page_4"  value="'.$_POST['page_4'].'"/></div> */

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
