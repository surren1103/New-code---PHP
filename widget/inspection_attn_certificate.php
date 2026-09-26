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


    	$staff_name=stripslashes(trim($name_title.' '.$s_name.' '.$s_initial));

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


    	$address_details=$staff_name.',<br><font>'.$s_designation.',<br>'.$s_department.',<br>Adhiparasakthi Dental College & Hospital</font>';


    	$id_cards_details.='

    	<div id="total">
    	  <table class="header_table" border="0" cellpadding="0" cellspacing="0" height="96" width="100%">
    	    <tr>
    	      <td align="center" height="95" valign="middle" width="70%">'.$banner_image.'</td>

    	      <td nowrap="nowrap" valign="top" width="30%"><div class="promote_card" style="font-size:1em;">APDCH Self Service Machine <br> Login Details & User Policy</div></td>
    	    </tr>
    	  </table>
    	  <table class="content_table" border="0" cellpadding="0" cellspacing="0" width="100%">
    	    <tr>
    	      <td valign="top"><table border="0" cellpadding="0" cellspacing="0" width="100%">
    	        <tr>
    	          <td valign="top">	  <p class="fees_content"><strong>Date:</strong> '.date('d M Y').' </p>
    							  <p class="fees_content"><strong>Dear '.$staff_name.',</strong></p>
    					            <p class="fees_content"><strong>Subject: </strong>Self Service Machine Login details & User Policy<strong></strong></p>

    					            <p class="fees_content" style="text-align:justify;">The management has unanimously decided to henceforth use the  <strong>Self Service Machine</strong> to capture real-time attendance details, leave requests, absenteeism updates and such other details. This will enable smooth administrative functioning and error-free processing of data. The staff members and other employees are hereby informed that the system will be fully operational effective from  <strong>'.date('d M Y').'</strong> . The management expects cent percent co-operation from all the teaching, non-teaching and other staff members in using the <strong>Self Service Machine</strong> from the afore-mentioned date. All future attendance processing work, leave requests, absenteeism updates, etc. should be routed through <strong>Self Service Machine</strong>. Exemptions shall strictly not be entertained. Thank you very much for your overwhelming co-operation in executing the same. The system will prompt for the user id and pin number.</p>
    								<p class="fees_content">The following are the user credentials:</p>
    					            <p class="fees_content" style="padding-top:2px;"><strong>User id : </strong>'.$staff_id.'&nbsp;&nbsp;&nbsp;|&nbsp;&nbsp;&nbsp;
    					              <strong>PIN Number :</strong> <span style="font-family:times; font-size:18px;">'.$temp_password.'</span></p>
    								  <p style="border-top:dotted #666666 2px; margin:0px 0px 0px 0px; padding:0px; "></p>
    					            <p class="fees_content">
    					This is a temporary pin number and you must need to change your pin number once logged into the system. The management would like to request you to adhere to the following policies:</p>
    					            <ol class="ol">
    							      <li>Change your pin number periodically. The pin number should be 4 numbers.</li>
    							      <li>Never use the same last three used pin number. </li>
    							      <li>Never share your pin number with anyone.</li>
    							   	 <li>The management is not responsible for any misuse of the login id. The owner is responsible for all the data entered in the system.</li>
    							      <li>The users are responsible for the security and integrity of the system.</li>
    							      </ol>
    							    <p class="fees_content">For any further assistance, please mail at ao@apdch.edu.in. <br>
    							      Thanks for  your cooperation and continuous support.</p>

    			    </td>
    	        </tr>
    	        <tr>
    	          <td valign="top" style="padding-left:16px;"><table align="left" border="0" cellpadding="0" cellspacing="0" width="100%">
    	              <tr>
    	                  <td align="left" height="70" valign="bottom" width="33%" >'.$a_signature_image_link.' <img src="img/seal.png" class="seal" height="80" width="80" style="float:right;"></td>
    	                  <td width="67%" rowspan="2" align="right" valign="bottom">
    	                    &nbsp;</td>
    	                </tr>
    	                  <tr>
    	                    <td height="35" align="left" valign="top" nowrap><p class="sign_name">'.$a_signature_name.'<br>
    	                      <span class="note_content">'.$i_name_str.'</span></p><div style="margin-top:-80; margin-bottom:0px; margin-right:24px; position: relative; font-family:Arial, Helvetica, sans-serif; font-size:10px; color:#000000; text-align:center; float:right; line-height:12px;" ><strong>'.date('M').'<br>'.date('Y').'</strong></div></td>
    	                    </tr></table></td>
    	              </tr>
    	            <tr>
    	              <td valign="top">
    				 <p style="border-top:dotted #666666 2px; margin:0px; padding:0px; ">&nbsp;</p>



    				  <table border="0" cellpadding="0" cellspacing="0" width="100%">

    	                    <tr>
    	                      <td height="100" valign="top" nowrap="nowrap"><div class="promote_card" style="width:250px;">PRIVATE & CONFIDENTIAL</div></td>
    	                      <td rowspan="2" align="right" valign="top" width="38%">

    						  <table height="100%" width="100%">
    						  <tr>
    						  <td align="right" height="100" width="100%"><p style="text-align:left; vertical-align:top; margin-top:-50px;" class="note_content">&nbsp;</p></td>
    	                    </tr>
    	                    <tr>

    	                    <td width="100%" nowrap><span class="from">To
    	                      </span><span class="hall_label_1"><br>
    	                     '.$address_details.'   </span></td>
    	                  </tr>
    					 </table></td>
    	                    </tr>
    	                    <tr>
    	                    <td height="195" valign="bottom" width="62%"><p>'.$banner_image_small.' </p></td>
    	                    </tr>
    	                </table>                </td>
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


      
      <div class="form-group " style="padding: 15px;">
      <?PHP
     

         

          $final_result_details.='<div class="col-sm-12" id="batch_search" > <select name="search_category" id="search_category" class="form-control" >
          <option value="">--Select--</option>';
          $ref_academic_year='';
          $ref_course_name='';
          $ref_academic_type='';
          $ref_inspection_for='';
          $ref_course_id='';
          $ref_current_year='';
          $ref_subject_name='';
          $ref_mark_option='';
          $ref_exam_label=array();
          $ref_exam_option=array();

          $inspection_for_array=array();
         $sql_dept="SELECT * FROM  inspection_name WHERE del=1  ORDER BY inspection_order ASC";
         $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_dept);
         while(($row_dept=mysqli_fetch_array($result_dept))!=false)
         {
         $r_ins_for=$row_dept['inspection_for'];
         $r_id=$row_dept['id'];
         $r_ins_for=stripslashes($r_ins_for);
         $inspection_for_array[$r_id]=$r_ins_for;
         }

           $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 ORDER BY c_order ASC';
             $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
             $atype_array=array('regular' => 'Regular');
             while(($row_section=mysqli_fetch_array($result_section))!=false)
               {
                $c_id=$row_section['id'];
                $course_name=$row_section['course_name'];
                $degree_name=$row_section['degree_name'];
                $department_name=$row_section['department_name'];

                $department_name=stripslashes($department_name);
                
                if(trim($department_name)!='' && trim($department_name)!='-')
                $department_name=' - '.$department_name;
                else
                $department_name='';
                foreach($atype_array as $atype => $alabel)
                {
                  $sql_acyear=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT DISTINCT(academic_year) FROM  inspection_config_tb WHERE del=1 AND course_id="'.$c_id.'" AND academic_type="'.$atype.'" AND i_enable="0" ORDER BY academic_year DESC');
                  while(($row_acyear=mysqli_fetch_array($sql_acyear))!=false)
                  {
                    $ac_year=$row_acyear[0];

                   
                    $sql_inspection=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, inspection_for,course_id FROM  inspection_config_tb WHERE del=1 AND course_id="'.$c_id.'" AND academic_year="'.$ac_year.'"  AND i_enable="0" ORDER BY id ASC');
                    
                    $final_result_details.='<optgroup label="'.$degree_name.$department_name.' | '.$ac_year.'">';
                    while(($row_inspection=mysqli_fetch_array($sql_inspection))!=false)
                    {
                      $ins_id=$row_inspection[0];
                      $inspection_for=$row_inspection[1];
                      $inspection_course=$row_inspection[2];
                 	$inspection_for=$inspection_for_array[$inspection_for];
                      if($inspection_for_ref==$ins_id)
                    {
                     $ref_academic_year=$ac_year;
                     $ref_course_id=$inspection_course;
                     $ref_course_name=$course_name;
                     $ref_academic_type=$atype;
                     $ref_inspection_for=$ins_id;
                     $ref_exam_label['inspection_for']=$inspection_for;
                     $final_result_details.='<option value="'.$ins_id.'" selected="selected">'.$inspection_for.' </option>';
                    }
                    else
                   $final_result_details.='<option value="'.$ins_id.'">'.$inspection_for.' </option>';
                     }
                    $final_result_details.='</optgroup>';
                  
                  }
                }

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
    <textarea id="idcard_style_id" style="display:none;"><?PHP $style_txt="<link href='css/result.css' rel='stylesheet' type='text/css' /> <style>#total {	height: 1072px;	width: 733px;	padding-top: 25px;	padding-right: 25px;	padding-bottom: 0px;	padding-left: 35px;}.content_table {	height: auto;	padding-left: 15px;}.ol {	padding: 0px;	margin-top: 5px;	margin-right: 0px;	margin-bottom: 0px;	margin-left: 45px;}.ol li {	font-family: Arial, Helvetica, sans-serif;	font-size: 12px;	list-style-position: outside;	list-style-type: decimal;	padding-bottom: 2px;	color: #333333;}.fees_content {	font-size: 13px;	padding-top: 8px;	padding-bottom: 8px;	line-height: 20px;}.hall_label_1 {	font-size: 18px;	font-family: Arial, Helvetica, sans-serif;	color: #333333;	margin: 0px;	padding: 0px;}.hall_label_1 font{	font-size:14px;}.from {	font-size: 18px;}.fees_content {	font-size: 13px;	padding-top: 8px;	padding-bottom: 8px;	line-height: 17px;}</style>"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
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
