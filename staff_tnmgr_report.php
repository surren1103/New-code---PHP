<?PHP 
session_start();
if(empty($_SESSION['empusername_login'])){
header("location:logout");
exit;   // stop here: without exit the script went on and returned the page with its data to requests without a session
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate('staff_tnmgr_report.php');   // this page's own admin menu permission (the gate exits when denied)

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;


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

       <section class="panel">
         <div class="panel-body">
           <div class="form">
    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
   <div class="form-group ">
      <div class="col-xs-3" id="category_search" <?PHP echo $hide_2 ?>>
          <label>Department</label>
      <select name="search_category[]" id="search_category" class="form-control" multiple >  <?PHP
       $sql_c_academic="Select DISTINCT(D.id),D.name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id INNER JOIN staff_designation_tb AS C ON C.staff_id=A.id INNER JOIN staff_dept_master AS D ON D.id=C.department  where A.del=1 AND B.del=1 AND C.del=1 AND D.del=1 AND (A.releaving_date > DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.category='Category' AND(A.job_category='255' OR A.job_category='271' OR  A.job_category='357') AND C.is_academic=1 ORDER BY A.job_category ASC ";
       $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
       $cat_array=array();
       while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
       {
         $ct_id=$row_c_academic[0];
         $category_name=$row_c_academic[1];
         $cat_array[$ct_id]=$category_name;
         
         //if(in_array($ct_id,$_POST['search_category'])==true)
         if (in_array($ct_id, (array)($_POST['search_category'] ?? [])))
         echo '<option value="'.$ct_id.'"  selected>'.$category_name.'</option>';
         else
         echo '<option value="'.$ct_id.'"  >'.$category_name.'</option>';
       }
       ?>
        </select></div>      <div class="col-xs-1"><input name="Submit" type="submit" class="btn btn-lg btn-info btn-sm pull-right" value="Go"   /> </div>
	<?PHP if($_POST['search_category']){ ?>	<div class="col-xs-6  text-right">
            <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('form_details_span','1','')" />

          </div> <?PHP } ?></div>
<?PHP
$att_header=array();
$att_header[0]='TnMGR Report';
callPrintHeader($att_header,'1');  ?>
<div class="form-group ">
      <div class="col-sm-12" id="form_details_span">

      <?PHP
if($_SERVER['REQUEST_METHOD']=='POST')
        {


    //           $search_string=$_POST['search_category'];

			 // if ($search_string!='All')
			 // $search_input_list= ' AND C.department LIKE "%'.$search_string.'%" ';
		  //    else
    //           $search_input_list='';
    
    $search_string=$_POST['search_category'];
              
              $search_input_list='';
              
              foreach($search_string as $did)
              {
                $search_input_list.=' C.department='.$did.' OR' ; 
              }

			  if ($search_input_list)
			  {
			      $search_input_list=substr($search_input_list,0,-2);
			      $search_input_list= ' AND ( '.$search_input_list.')';
			  }


  $final_student_profile='<div class="row" id="print_content"><div class="col-sm-12 student_container2" >
'.$hd_input_value.'
<table cellpadding="3" cellspacing="0" class="table table-bordered" style="background-color:#fff;">
<thead>
<tr bgcolor="#DDDDDD">
<th width="5%" align="center" height="35">S.No.</th>
<th width="15%" align="center" height="35">Designation</th>
<th width="10%" align="center" height="35">Faculty Name</th>
<th width="5%" align="center">Date of Birth</th>
<th width="5%" align="center" >Original Affidavit with date</th>
<th width="5%" align="center">DCI UID(if available & Aadhar No)</th>
<th>Form 16</th>
<th>Total Service RIT wise in the all previous institutes(attach appendix)</th>
<th>Joined Date</th>
<th>Experience in Present Institute</th>
<th>Total Experience as on 15th june of current year</th>
<th>Present during Inspection with signature or absent</th>

</tr>


</thead><tbody>';
$staff_order=getstaffOrder();
$staff_order_str="";
if($staff_order)
$staff_order_str=" ORDER BY FIELD(A.id, $staff_order)";

$designation_arr=array();
 $sql_section='SELECT * FROM  staff_desg_master WHERE  del=1 ORDER BY d_order ASC';
 $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
 while(($row_section=mysqli_fetch_array($result_section))!=false)
 {
 $c_id=$row_section['id'];
 $category_name=$row_section['name'];
 $category_name=stripslashes($category_name);
 $designation_arr[$c_id]=$category_name;
 
 }
 
 $sql_c_academic="Select DISTINCT(D.id),D.name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id INNER JOIN staff_designation_tb AS C ON C.staff_id=A.id INNER JOIN staff_dept_master AS D ON D.id=C.department  where A.del=1 AND B.del=1 AND C.del=1 AND D.del=1 AND (A.releaving_date > DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.category='Category' AND(A.job_category='255' OR A.job_category='271' OR  A.job_category='357') AND C.is_academic=1 $search_input_list  ";
       $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
       
     if(mysqli_num_rows($result_c_academic)>0)
     {
        while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
       {
         $ct_id=$row_c_academic[0];
         $category_name=$row_c_academic[1];
         $cat_array[$ct_id]=$category_name;
         
          if(mysqli_num_rows($result_c_academic)>0)
            {
             $final_student_profile.='<tr>
             <td colspan="12" style="font-weight:bold">'.$category_name.'</td>
             </tr>';
            }
         
        // $sql_stu="SELECT A.id,A.staff_id,A.staff_name,A.staff_initial,A.staff_title,A.job_category,A.staff_dob,A.joined_date ,A.aadhar_no FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id INNER JOIN edu_setup_tb AS C ON A.job_category=C.id WHERE A.del=1 AND B.del=1 AND C.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date>DATE(NOW())) AND B.is_academic=1 AND C.category='Category' AND(A.job_category='255' OR A.job_category='271' OR  A.job_category='357') AND B.department='$ct_id'  ";
        
        $sql_stu="SELECT A.id,A.staff_id,A.staff_name,A.staff_initial,A.staff_title,A.job_category,A.staff_dob,A.joined_date,A.aadhar_no FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id INNER JOIN edu_setup_tb AS C ON A.job_category=C.id INNER JOIN staff_desg_master AS D ON D.id=B.designation WHERE A.del=1 AND B.del=1 AND C.del=1 AND D.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date>DATE(NOW())) AND B.is_academic=1 AND C.category='Category' AND(A.job_category='255' OR A.job_category='271' OR  A.job_category='357') AND B.department='$ct_id' ORDER BY D.d_order,A.joined_date ASC  ";
        
             //echo $sql_stu;
            //$sql_stu="SELECT * FROM staff_profile_tb WHERE del=1";
            $result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_stu);
            
            if(mysqli_num_rows($result_stu)>0)
            {
            $wcounter=0;
             while(($row_search=mysqli_fetch_array($result_stu))!=false)
                {
             // $row_search=mysqli_fetch_array($result_stu);
              $st_id=$row_search['id'];
              $staff_id=$row_search['staff_id'];
              $staff_name=$row_search['staff_name'];
              $staff_initial=$row_search['staff_initial'];
              $staff_title=$row_search['staff_title'];
              $job_category=$row_search['job_category'];
              $dob=$row_search['staff_dob'];
              $joined_date=$row_search['joined_date'];
              $joined_date=date("d-m-Y",strtotime($joined_date));
              $aadhar_no=$row_search['aadhar_no'];
            
              $st_id=stripslashes($st_id);
              $staff_id=stripslashes($staff_id);
              $staff_name=stripslashes($staff_name);
              $staff_initial=stripslashes($staff_initial);
              $staff_title=stripslashes($staff_title);
              if($staff_title)$staff_title.='. ';
            
            
            
            
            $final_student_profile_temp='';
            $final_student_profile_temp1='';
            //  $sql_group="SELECT * FROM salary_tb  WHERE del=1 AND staff_id='".$st_id."'  ORDER BY from_date ASC";
            //  $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
            //  $ecounter=0;
            //  if(mysqli_num_rows($result_group)>0)
            //  {
            //  while(($row_group=mysqli_fetch_array($result_group))!=false)
            //  {
            //       $g_id=$row_group['id'];
            //       $g_from_date=$row_group['from_date'];
            //       $g_to_date=$row_group['to_date'];
            
            //       $g_basic_pay=$row_group['basic_pay'];
            //       $g_basic_margin=$row_group['basic_margin'];
            //       $g_d_allowance=$row_group['d_allowance'];
            //       $g_hra_allowance=$row_group['hra_allowance'];
            //       $g_m_allowance=$row_group['m_allowance'];
            //       $g_c_allowance=$row_group['c_allowance'];
            //       $g_total_amount=$row_group['total_amount'];
            
            //       if($g_from_date && $g_from_date!='0000-00-00')
            //       $g_from_date=date('m-Y',strtotime($g_from_date));
            //       else
            //       $g_from_date='';
            
            //       if($g_to_date && $g_to_date!='0000-00-00')
            //       $g_to_date=date('m-Y',strtotime($g_to_date));
            //       else
            //       $g_to_date='';
            
            
            // if($final_student_profile_temp=='')
            // $final_student_profile_temp='
            //  	   <td valign="middle" nowrap="nowrap">'.$g_from_date.'</td>
            //  	   <td valign="middle" nowrap="nowrap">'.$g_to_date.'</td>
            //  	    ';
            // else
            // $final_student_profile_temp1.='<tr>
            //  	   <td valign="middle" nowrap="nowrap">'.$g_from_date.'</td>
            //  	   <td valign="middle" nowrap="nowrap">'.$g_to_date.'</td>
            //  	    </tr>';
            //  $ecounter++;
            //  }
            //  }
            $total_exp=0;
            $total_pexp=0;
            $sql_search2="SELECT * FROM staff_experience_tb WHERE del=1 AND staff_id='$st_id' and from_date!='0000-00-00' ORDER BY id ASC";
            $result_search2=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search2);
            if(mysqli_num_rows($result_search2)>0)
            {
            $ecounter=0;
            while(($row_search2=mysqli_fetch_array($result_search2))!=false)
            {
            $e_id=$row_search2['id'];
            $e_institution_type=$row_search2['institution_type'];
            $e_institution=$row_search2['institution'];
            $e_location=$row_search2['location'];
            $e_experience_type=$row_search2['experience_type'];
            $e_description=$row_search2['description'];
            $e_from_date=$row_search2['from_date'];
            $e_to_date=$row_search2['to_date'];
            
            if($e_from_date && $e_from_date!='0000-00-00')
            $e_from_date=date('d-m-Y',strtotime($e_from_date));
            else
            $e_from_date='';
            
            if($e_to_date && $e_to_date!='0000-00-00')
            $e_to_date=date('d-m-Y',strtotime($e_to_date));
            else
            $e_to_date='';
            
            $from_date = new DateTime($e_from_date); // Example start date
            $to_date = new DateTime($e_to_date); // Example end date
            
            $interval = $from_date->diff($to_date);
            $days_diff=$from_date->diff($to_date)->days;
            $total_exp+=$days_diff;
            $total_pexp+=$days_diff;
            
            // $years = $interval->y;
            // $months = $interval->m;
            // $days = $interval->d;
            
            // // Construct the result string
            // $result = '';
            
            // if ($years > 0) {
            //     $result .= $years . ' year' . ($years > 1 ? 's ' : ' ');
            // }
            
            // if ($months > 0) {
            //     $result .= $months . ' month' . ($months > 1 ? 's ' : ' ');
            // }
            
            // if ($days > 0) {
            //     $result .= $days . ' day' . ($days > 1 ? 's' : '');
            // }
            
            // $e_institution=stripslashes($e_institution);
            // $e_location=stripslashes($e_location);
            // $e_experience=stripslashes($e_experience);
            // $e_description=stripslashes($e_description);

            $e_institution = stripslashes($e_institution ?? '');
$e_location    = stripslashes($e_location ?? '');
$e_experience  = stripslashes($e_experience ?? '');
$e_description = stripslashes($e_description ?? '');
            
            // if($final_student_profile_temp=='')
            // $final_student_profile_temp='
            //     <td valign="middle" nowrap="nowrap">'.$e_location.'</td>
            //  	   <td valign="middle" nowrap="nowrap">'.$e_institution.'</td>
            //  	   <td valign="middle" nowrap="nowrap">'.$e_from_date.'</td>
            //  	   <td valign="middle" nowrap="nowrap">'.$e_to_date.'</td>
            //  	   <td valign="middle" nowrap="nowrap">'.$result.'</td>
            //  	    ';
            // else
            // $final_student_profile_temp1.='<tr>
            // <td valign="middle" nowrap="nowrap">'.$e_location.'</td>
            //  	   <td valign="middle" nowrap="nowrap">'.$e_institution.'</td>
            //  	   <td valign="middle" nowrap="nowrap">'.$e_from_date.'</td>
            //  	   <td valign="middle" nowrap="nowrap">'.$e_to_date.'</td>
            //  	   <td valign="middle" nowrap="nowrap">'.$result.'</td>
            //  	    </tr>';
            $ecounter++;
            }
            }
            
            $cur_date="15-06-".date('Y');
            $from_date = new DateTime($joined_date); // Example start date
            $to_date = new DateTime($cur_date); // Example end date
            
            $interval = $from_date->diff($to_date);
            $days_diff=$from_date->diff($to_date)->days;
            $total_exp+=$days_diff;
            
            $years = $interval->y;
            $months = $interval->m;
            $days = $interval->d;
            
            // Construct the result string
            $result = '';
            
            if ($years > 0) {
                $result .= $years . ' year' . ($years > 1 ? 's ' : ' ');
            }
            
            if ($months > 0) {
                $result .= $months . ' month' . ($months > 1 ? 's ' : ' ');
            }
            
            if ($days > 0) {
                $result .= $days . ' day' . ($days > 1 ? 's' : '');
            }
            
            
            
            $sql_desc="SELECT * FROM staff_designation_tb WHERE del=1 AND staff_id='$st_id' AND is_academic=1 ORDER BY id ASC LIMIT 0,1";
            	 $result_desc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_desc);
            	 $row_desc=mysqli_fetch_array($result_desc);
            	 $e_department=$row_desc['department'];
            	 $e_designation=$row_desc['designation'];
            
            // if($final_student_profile_temp1)
            // {
            //     $final_student_profile_temp1.='<tr>
            // <td valign="middle" nowrap="nowrap">'.$designation_arr[$e_designation].'</td>
            //  	   <td valign="middle" nowrap="nowrap">ARIT & Hospital</td>
            //  	   <td valign="middle" nowrap="nowrap">'.$joined_date.'</td>
            //  	   <td valign="middle" nowrap="nowrap">Till Date</td>
            //  	   <td valign="middle" nowrap="nowrap">'.$result.'</td>
            //  	    </tr>';
            //  $ecounter++;
            // }
            
            // $rowspan='';
            // if($ecounter>1)
            // $rowspan=" rowspan='$ecounter' ";
            // if($final_student_profile_temp=='')
            // $final_student_profile_temp='
            //  	   <td valign="middle" nowrap="nowrap"> '.$designation_arr[$e_designation].'</td>
            //  	   <td valign="middle" nowrap="nowrap"> ARIT & Hospital</td>
            //  	   <td valign="middle" nowrap="nowrap">'.$joined_date.' </td>
            //  	   <td valign="middle" nowrap="nowrap">Till Date </td>
            //         <td valign="middle" nowrap="nowrap"><strong>'.$result.' </strong></td>
            //          ';
            
            if($dob!="0000-00-00")
            {
                $dob=date("d-m-Y",strtotime($dob));
            }
            
            	 
            // $sql_search1="SELECT * FROM staff_education_tb WHERE del=1 AND staff_id='$st_id' ORDER BY id DESC limit 0,1";
            // $result_search1=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search1);
            // if(mysqli_num_rows($result_search1)>0)
            // {
            // $ecounter=0;
            // $row_search1=mysqli_fetch_array($result_search1);
            
            // $e_id=$row_search1['id'];
            // $e_course_name=$row_search1['course_name'];
            // $e_degree_name=$row_search1['degree_name'];
            // $e_major_name=$row_search1['major_name'];
            // $e_yop=$row_search1['yop'];
            // $e_precentage=$row_search1['precentage'];
            // $e_institution=$row_search1['institution'];
            // $e_university=$row_search1['university'];
            // }
            
            // $degree_res=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],'select category_name from edu_setup_tb where del=1 and id='.$e_degree_name.' '));
            // $degree_name=$degree_res[0];
            
            // $degree_subj_res=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],'select category_name from edu_setup_tb where del=1 and id='.$e_major_name.' '));
            // $degree_subj_name=$degree_subj_res[0];
            
            // if($degree_subj_name)
            // {
            //     $degree_subj_name="-".$degree_subj_name;
            // }
            
            // $university_res=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],'select category_name from edu_setup_tb where del=1 and id='.$e_university.' '));
            // $university_name=$university_res[0];	
            
            $total_pexp_res='';
            if($total_pexp>0)
            {
                $years = floor($total_pexp / 365);
            
                // Calculate the remaining days after subtracting the years
                $remaining_days = $total_pexp % 365;
                
                // Calculate months
                $months = floor($remaining_days / 30);
                
                // Calculate the remaining days after subtracting the months
                $remaining_days %= 30;
                
                // Output the result
                $total_pexp_res= "$years Years $months Months $remaining_days Days";
            }
            
            
            $result1='';
            // Calculate years
            $years = floor($total_exp / 365);
            
            // Calculate the remaining days after subtracting the years
            $remaining_days = $total_exp % 365;
            
            // Calculate months
            $months = floor($remaining_days / 30);
            
            // Calculate the remaining days after subtracting the months
            $remaining_days %= 30;
            
            // Output the result
            $result1= "$years Years $months Months $remaining_days Days";
            
             ////////////////////////////////Admission //////////////////////////////
             $final_student_profile.='<tr>
             <td  height="30"   >'.($wcounter+1).'</td>
             <td >'.$designation_arr[$e_designation].' </td>
            
            <td >'.trim($staff_title.$staff_name.' '.$staff_initial).'</td>
            
            <td >'.$dob.'</td>
            <td></td>
            <td >'.$aadhar_no.'</td>
            <td></td>
            <td >'.$total_pexp_res.'</td>
            <td >'.$joined_date.'</td>
            <td >'.$result.'</td>
            <td >'.$result1.'</td>
            <td></td>
            </tr>'
            ;
            
            // $years = $total_exp->y;
            // $months = $total_exp->m;
            // $days = $total_exp->d;
            
            // // Construct the result string
            // $result = '';
            
            // if ($years > 0) {
            //     $result .= $years . ' year' . ($years > 1 ? 's ' : ' ');
            // }
            
            // if ($months > 0) {
            //     $result .= $months . ' month' . ($months > 1 ? 's ' : ' ');
            // }
            
            // if ($days > 0) {
            //     $result .= $days . ' day' . ($days > 1 ? 's' : '');
            // }
            
            
            
            // if($final_student_profile_temp1)
            // {
            //     $final_student_profile.='<tr>
            //     <td valign="middle" nowrap="nowrap"></td>
            //  	   <td valign="middle" nowrap="nowrap"></td>
            //  	   <td valign="middle" nowrap="nowrap"></td>
            //  	   <td valign="middle" nowrap="nowrap"></td>
            //  	   <td valign="middle" nowrap="nowrap"></td>
            //  	   <td valign="middle" nowrap="nowrap"></td>
            //  	   <td valign="middle" nowrap="nowrap"></td>
            //  	   <td valign="middle" nowrap="nowrap"></td>
            //  	   <td valign="middle" nowrap="nowrap" colspan="4" style="text-align:center"><strong>Total Experience</strong></td>
            //  	   <td valign="middle" nowrap="nowrap"><strong>'.$result.'</strong></td>
            //     </tr>';
            // }
             $wcounter++;
            
            }//last while
            
            
            }//last if 
       }//while ending
        $final_student_profile.='</tbody></table>';
            echo $final_student_profile;
     }//if block ending


 



echo '';
}//post if

      ?>
      </div>
      </div>
    </form>

            </div>
          </div>
        </section>
  </aside>
  </div>

  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span>
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down']; ?>

<script>
    $(document).ready(function() {
         $('#search_category').multipleSelect({ });
    });
</script>
  </body>
</html>
