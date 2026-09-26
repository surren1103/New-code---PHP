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
    		$banner_image_small="<img src='img/global_images/$banner_image'  width='300'  />";
    		$banner_image="<img src='img/global_images/$banner_image'  width='400' height='80'  />";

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
    			$temp_password=$row_section['a_pin'];
    			$s_id=$row_section['id'];
    			$s_classtype=$row_section['class_type'];
    			$s_gender=$row_section['staff_gender'];
                $joined_date=$row_section['joined_date'];
                $created_date=$row_section['created_dt'];
$permanent_address=$row_section['permanent_address'];
$door_no=$row_section['door_no'];
$street=$row_section['street'];
$post=$row_section['post'];
$taluk=$row_section['taluk'];
$district=$row_section['district'];
$state=$row_section['state'];
$pincode=$row_section['pincode'];
$c_door_no=$row_section['c_door_no'];
$c_street=$row_section['c_street'];
$c_post=$row_section['c_post'];
$c_taluk=$row_section['c_taluk'];
$c_district=$row_section['c_district'];
$c_state=$row_section['c_state'];
$c_pincode=$row_section['c_pincode'];
$quarters=$row_section['communication_address'];
$quarters_date=$row_section['quarters_date'];

    	$staff_name=stripslashes(trim($name_title.' '.$s_name.' '.$s_initial));
        $s_gender=stripslashes($s_gender);
        $s_classtype=stripslashes($s_classtype);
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
        $quarters=trim(stripslashes($quarters));

    	$s_designation='';
    	$s_department='';
    	$sql_search="SELECT * FROM staff_designation_tb WHERE del=1 AND staff_id='$s_id' ORDER BY id ASC";
    	$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
    	if(mysqli_num_rows($result_search)>0)
    	{
    	$row_search=mysqli_fetch_array($result_search);
    	$e_department=$row_search['department'];
    	$e_designation=$row_search['designation'];

    	$s_designation=$designation_array[$e_designation];
    	$s_department=$department_array[$e_department];
    	}


   if($s_gender=='Female')
    {$f_gstr='her';$f_gstr1='she';}
    else if($s_gender=='Male')
    {$f_gstr='him';$f_gstr1='he';}
    else
    {$f_gstr='his/her';$f_gstr1='he/she';}

    if($s_classtype=='U.G,P.G')
    {$f_level='M.D.S.,';}
    else if($s_gender=='U.G')
    {$f_level='B.D.S.,';}
    else
    {$f_level='';}

if($joined_date!='' && $joined_date!='0000-00-00')
$joined_date=date('d-m-Y',strtotime($joined_date));
else
$joined_date='';

if($created_date!='' && $created_date!='0000-00-00')
$created_date=date('d-m-Y',strtotime($created_date));
else
$created_date='';

if($quarters_date!='' && $quarters_date!='0000-00-00')
$quarters_date=date('d-m-Y',strtotime($quarters_date));
else
$quarters_date='';
    	
$address_ref='';
if($door_no)
$address_ref=$door_no.' ';
if($street)
$address_ref.=$street;
if($post)
$address_ref.=',</br> '.$post;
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
$c_address_ref.=', '.$c_district;
if($c_state)
$c_address_ref.=', '.$c_state;
if($c_pincode)
$c_address_ref.=' - '.$c_pincode;
$c_staff_address=stripslashes($c_address_ref);
    	
    	$address_details=$staff_name.',<br><font>'.$s_designation.',<br>'.$s_department.',<br>Adhiparasakthi Dental College & Hospital</font>';


    	$id_cards_details.='

<div id="total_con" style="page-break-after:always;">

    	  <table border="0" cellpadding="0" cellspacing="0" height="196" width="100%">
    	    <tr>
    	    <td valign="bottom"><p class="app_content">Ref:APDCH/APP_ORD/'.$staff_id.'/'.$s_id.'</p></td>
    	    <td valign="bottom" style="text-align:right"><p class="app_content"><strong>Date:</strong> '.$created_date.' </p></td></tr>
    	    
    	    
    	      </table>

    	      <div class="header_card" nowrap="nowrap" valign="top" width:"100%">APPOINTMENT ORDER</div>
    	    
    	  
    	  
    	    
    	        <tr>
    	          <td valign="top">	  
    							   <p class="app_content" style="text-align:justify;text-indent:50px;" >On the recommendation of the staff selection committee, the undersigned is pleased to appoint <a nowrap="nowrap"><strong>'.$staff_name.', '.$f_level.'</strong></a> as <strong>'.$s_designation.'</strong> in the <a  nowrap="nowrap"><strong>Department of '.$s_department.'</strong></a> in our Institution. The remuneration payable to '.$f_gstr.' will be as per UGC norms. </p>
    								<p class="app_head">The appointment is subject to the following:</p>
    					            
    					            <ol class="ol">
    							      <li>Your appointment is on a temporary basis for a probationary period of one year. The management shall review the terms of employment at the end of probation as it deems fit.</li>
    							      <li>If any time the management comes to know that the antecedents of the employee is not conducive and or doubtful, you are liable for such action as the management deems fit.</li>
    							      <li>You will be governed by the Act, Statutes, Regulations and Rules of ACMEC Trust, and the circulars issued from time to time by the college.</li>
    							   	 <li>You have to give three - month’s notice to the management, in case you wants to resign and be relieved from your post. However the management retains the right to accept such resignation, depending on the situation that may prevail.</li>
    							      <li>You are advised to join the Institution immediately.</li>
    							      </ol></br>
    							    <p class="app_content"  style="text-align:right;padding-right:50px;"><strong>Principal</strong></p>
    							    <p class="app_foot">Copy to:</p>
    							    <ul class="ul">
    							      <li>Personal File</li>
    							      <li>Account Section</li></ul>
    							      <p class="app_foot">Encl: Annexure I</p>

    			    </td>
    	        </tr>
    	       
      </div>
 <div id="total_con" style="page-break-after:always;">
    	  <div align="left" height="95" valign="middle" height="80" width="80" style="float:left;">'.$banner_image.'</div>

    	      <div class="header_annexure" style="font-size:20px;" nowrap="nowrap" valign="top" height="80" width="80" style="float:right;">Annexure I</div></br>
    	      <div style="border-top:dotted #666666 2px; margin:0px; padding:0px; ">&nbsp;</div>
    	    <table class="content_table" border="0" cellpadding="0" cellspacing="0" width="100%">
    	    <tr><p class="app_content">To</br><strong>'.$staff_name.', '.$f_level.'</strong></br>'.$s_designation.'</br>Dept. of '.$s_department.'</p></tr></table>
    	  
    	  
    	      <table border="0" cellpadding="0" cellspacing="0" width="100%">
    	        <tr>
    	            <td width="40" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content">Degree</p></td>
                    <td width="200" valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content">College of Study</p>
                    </td>
                    </tr>
    				<tr>
    	            <td valign="top">	  
    							   <p class="app_content" style="text-align:justify;text-indent:50px;" >Salary</p></td>
    							   <td valign="top">	  
    							   <p class="app_content" style="text-align:justify;text-indent:50px;" >Salary</p></td></tr></td></tr></table></div>';



$id_cards_details.='
<div id="total_con" style="page-break-after:always;">
    	  <div align="left" height="95" valign="middle" height="80" width="80" style="float:left;">'.$banner_image.'</div>

    	      <div class="header_annexure" style="font-size:20px;" nowrap="nowrap" valign="top" height="80" width="80" style="float:right;">Joining Report Form</div></br>
    	      <div style="border-top:dotted #666666 2px; margin:0px; padding:0px; ">&nbsp;</div>
    	    <table class="content_table" border="0" cellpadding="0" cellspacing="0" width="100%">
    	    <tr><p class="app_texthead">From</p><p class="app_content2"><strong>'.$staff_name.', '.$f_level.'</strong></br>'.$staff_address.'</p></tr>
    	    <tr><p class="app_texthead">To</p><p class="app_content2"><strong>The Principal,</strong></br>Adhiparasakthi Dental College and Hospital</br>Melmaruvathur - 603319.</p></tr>
    	    <tr><p class="app_texthead">Respected Sir/Madam</p>
    	    <p class="app_content2">Sub: Joining Report - Reg.</br>Ref: Your Appointment No. <text>APDCH/APP_ORD/'.$staff_id.'/'.$s_id.', </text> Dt: '.$joined_date.' </p>
    	    <p class="app_content" style="text-align:justify;text-indent:50px;" >With reference to the above, I am reporting myself for duty as <strong> '.$s_designation.' Department of '.$s_department.'</strong> from i.e., ____________________ (Forenoon/Afternoon).</p>
    	    <p class="app_texthead">Thanking You</p>
    	    <p class="app_texthead">Yours Faithfully</p></br></br>
    	           <div style="float:left;width:33%;"><p class="app_content" style="text-align: left;">'.$staff_name.'</p></div>
    	            <div style="float:left;width:33%;"><p class="app_content" style="text-align: left;">Head of the Department</p></div>
    	            <div style="float:left;width:33%;"><p class="app_content" style="text-align:center;">Principal</p></div>
    	    
    	    </tr>
    	    </table>
    	  
    	  </div>';
    	  
    	  if($quarters=="1")
$id_cards_details.='
<div id="total_con" style="page-break-after:always;">
    	  <div align="left" height="95" valign="middle" height="80" width="80" style="float:left;">'.$banner_image.'</div>

    	      <div class="header_annexure" style="font-size:20px;" valign="top" height="80" width="80" style="float:right;">Quarters Allotment Order</div></br>
    	      <div style="border-top:dotted #666666 2px; margin:0px; padding:0px; ">&nbsp;</div>
    	   <table border="0" cellpadding="0" cellspacing="0" width="100%">
    	    <tr>
    	    <td valign="bottom"><p class="app_content">Ref:APDCH/QUARTERS_ORD/'.$staff_id.'</p></td>
    	    <td valign="bottom" style="text-align:right"><p class="app_content"><strong>Date:</strong> '.$quarters_date.' </p></td></tr>
    	    </table>
    	    <table class="content_table" border="0" cellpadding="0" cellspacing="0" width="100%">
    	    <tr><p class="app_texthead">To</p><p class="app_content2"><strong>'.$staff_name.', '.$f_level.'</strong></br>'.$staff_address.'</p></tr>
    	        	    <tr><p class="app_texthead">Respected Sir/Madam</p>
    	    <p class="app_content2">Ref: Your Appointment No. <text>APDCH/APP_ORD/'.$staff_id.'/'.$s_id.', </text> Dt: '.$created_date.' </p>
    	    <p class="app_content" style="text-align:justify;text-indent:50px;" >In continuation of our appointment order of even date, the management is pleased to provide you an accommodation in our Staff Quarters '.$c_staff_address.', is allotted to <strong>'.$staff_name.', '.$f_level.'</strong>, '.$s_designation.' Department of '.$s_department.'.</p>
    	    <p class="app_content" style="text-align:justify;text-indent:50px;" >The rules and regulations for staying in the quarters must be strictly adhered to during the period of stay.</p></br></br>
    	    <p class="app_content"  style="text-align:right;padding-right:50px;"><strong>Principal</strong></p>
    	    
    	    </tr>
    	    </table>
    	  
    	  </div>';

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

/*   	  <div id="total_con" style="page-break-after:always;">

    	  

    	      <div class="header_card" style="font-size:1em;" nowrap="nowrap" valign="top">Annexure I</div>
    	    <table class="content_table" border="0" cellpadding="0" cellspacing="0" width="100%">
    	    <tr><p class="app_content">To</br><strong>'.$staff_name.', '.$f_level.'</strong></br>'.$s_designation.'</br>Dept. of '.$s_department.'</p></tr></table>
    	  
    	  <table class="content_table" border="0" cellpadding="0" cellspacing="0" width="100%">
    	    <tr>
    	      <td valign="top"><table border="0" cellpadding="0" cellspacing="0" width="100%">
    	        <tr>
    	          <td width="40" valign="middle" class="mark_td_bottom_border"><p class="tab_text_content">Degree</p></td>
<td width="200" valign="middle" class="mark_td_left_bottom_border"><p class="tab_text_content">College of Study</p></td></tr>
    							   <tr>
    	          <td valign="top">	  
    							   <p class="app_content" style="text-align:justify;text-indent:50px;" >Salary</p></td>
    							   <td valign="top">	  
    							   <p class="app_content" style="text-align:justify;text-indent:50px;" >Salary</p></td></tr></td></tr></table></div>*/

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
      <?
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
      <?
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
    <textarea id="idcard_style_id" style="display:none;"><?PHP $style_txt="<link href='css/result.css' rel='stylesheet' type='text/css' /> <style>
    #total {
    height: 1300px;
    width: 780px;	
    padding-top: 25px;	
    padding-right: 25px;	
    padding-bottom: 0px;	
    padding-left: 35px;
    }
    #total_con {
    height: 1100px;
    width: 780px;	
    padding-top: 25px;	
    padding-right: 25px;	
    padding-bottom: 0px;	
    padding-left: 35px;
    }
    .content_table {	
    height: auto;	
    padding-left: 15px;
    }
    .header_card {
	font-size: 22px;
	padding:25px;
	text-align: center;
	text-decoration: underline;
	font-weight: Bold;
    }
    .header_annexure {
	font-size: 22px;
	padding:25px;
	text-align: right;
	font-weight: Bold;
    }    
    .ol {	
    padding: 0px;	
    margin-top: 5px;	
    margin-right: 0px;	
    margin-bottom: 0px;	
    margin-left: 45px;
    }
    .ol li {	
    font-family: Book Antiqua;	
    font-size: 18px;	
    list-style-position: outside;	
    list-style-type: lower-alpha;	
    padding-bottom: 22px;	
    padding-left: 10px;	
    line-height: 20px;
    text-align: justify;
    }
        .ul {	
 
   
    }
    .ul li {	
    font-family: Book Antiqua;	
    font-size: 14px;	
    list-style-position: outside;	
    list-style-type: decimal;	
    	
 
    }
    .hall_label_1 {	
    font-size: 18px;	
    font-family: Arial, Helvetica, sans-serif;	
    color: #333333;	
    margin: 0px;	
    padding: 0px;
    }
    .hall_label_1 font{	
    font-size:14px;
    }
    .from {	
    font-size: 18px;
    }
    .app_content {	
    font-family: Book Antiqua;	
    font-size: 18px;	
    padding-top: 8px;	
    padding-bottom: 8px;	
    line-height: 30px;
    }
    .app_content2 {	
    font-family: Book Antiqua;	
    font-size: 18px;	
    padding-top: 8px;	
    padding-left: 25px;	
    padding-bottom: 8px;	
    line-height: 30px;
    }
        .app_foot {	
    font-family: Book Antiqua;	
    font-size: 13px;	
    }
    .app_head {	
    font-family: Book Antiqua;	
    font-size: 18px;	
    padding-top: 8px;	
    padding-bottom: 8px;	
    line-height: 15px;
	text-align: left;
	text-decoration: underline;    
    }
    .app_texthead {	
    font-family: Book Antiqua;	
    font-size: 18px;	
	text-align: left;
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
{  var option_1=0;
  if(document.getElementById('option_1').checked==true)
  option_1=1;}
  {  var option_2=0;
  if(document.getElementById('option_2').checked==true)
  option_2=2;}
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

 <?
  if($id_cards_details) echo "$(document).ready(function() { callPrintContent('idcard_details_span','0','idcard_style_id') });";



 ?>
   </script>
  </body>
</html>
