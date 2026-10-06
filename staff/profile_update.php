<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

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
    .swidget{ min-height:320px; }
    </style>
  </head>

  <body data-layout="horizontal" data-topbar="dark" >

    <!-- <body data-layout="horizontal"> -->

    <!-- Begin page -->
    <div id="layout-wrapper">

      <!--header start-->
      <?PHP     require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <!--<?PHP    /* require('sidebar.php'); */?>-->
      <!--sidebar end-->
      <!--main content start-->
     <div class="hori-overlay"></div>
    


        <!-- ============================================================== -->
        <!-- Start right Content here -->
        <!-- ============================================================== -->
        <div class="main-content">
            <div class="page-content">
                <div class="container-fluid">
		  <?PHP   echo $breadcrumb_details ?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
			   <!-- Popup message-->

<div class="row">

         <?PHP
       $sql_search="SELECT * FROM staff_profile_tb WHERE del=1 AND staff_id='$a_username' ";
       $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
       if(mysqli_num_rows($result_search)>0){
       /////////////AICET_council/////////////////////////
       $sql_cat='SELECT * FROM  edu_setup_tb WHERE  del=1 ';
       $result_cat=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
       $category_name_array=array();
       while(($row_cat=mysqli_fetch_array($result_cat))!=false)
       {
       	 $category_id=$row_cat['id'];
       	 $category_name=$row_cat['category_name'];
       	 $category_name_array[$category_id]=stripslashes($category_name);
       }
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


       $row_search=mysqli_fetch_array($result_search);
       $st_id=$row_search['id'];
       $joined_date=$row_search['joined_date'];
       $staff_id=$row_search['staff_id'];
       $staff_name=$row_search['staff_name'];
       $staff_initial=$row_search['staff_initial'];
       $staff_title=$row_search['staff_title'];
       $staff_photo=$row_search['staff_photo'];
       $staff_gender=$row_search['staff_gender'];
       $staff_dob=$row_search['staff_dob'];
       $staff_bg=$row_search['staff_bg'];
       $staff_religion=$row_search['staff_religion'];
       $staff_community=$row_search['staff_community'];
       $staff_caste =$row_search['staff_caste'];
       $qualification =$row_search['qualification'];
       $mobile_1=$row_search['mobile_1'];
       $mobile_2=$row_search['mobile_2'];
       $email_id=$row_search['email_id'];
       $permanent_address=$row_search['permanent_address'];
       $street=$row_search['street'];
       $post=$row_search['post'];
       $taluk=$row_search['taluk'];
       $district=$row_search['district'];
       $state=$row_search['state'];
       $country=$row_search['country'];
       $pincode=$row_search['pincode'];
       $t_class_type=$row_search['class_type'];
       $t_subject_specialization=$row_search['subject_specialization'];
       $t_language_known=$row_search['language_known'];
       $job_category=$row_search['job_category'];
       $designation=$row_search['designation'];
       $job_type=$row_search['job_type'];
       $att_category=$row_search['att_category'];
       $s_payroll_type=$row_search['payroll_type'];
       $releaving_date=$row_search['releaving_date'];
       $releaving_info=$row_search['releaving_info'];
       $releaving_attachment=$row_search['releaving_attachment'];

       $b_ac_no=$row_search['b_ac_no'];
       $b_ac_name =$row_search['b_ac_name'];
       $b_name =$row_search['b_name'];
       $b_branch=$row_search['b_branch'];
       $b_ifsc=$row_search['b_ifsc'];
       $marital_status=$row_search['marital_status'];
       $father_name=$row_search['father_name'];


       $s_pan_no=$row_search['pan_no'];
       $s_reg_no=$row_search['reg_no'];
       $s_reg_date=$row_search['reg_date'];
       $s_AICET_council=$row_search['AICET_council'];
       $s_address_proof=$row_search['address_proof'];
       $s_address_proof_id=$row_search['address_proof_id'];
       $s_identity_proof=$row_search['identity_proof'];
       $s_identity_proof_id=$row_search['identity_proof_id'];


       $s_pan_no=stripslashes($s_pan_no);
       $s_reg_no=stripslashes($s_reg_no);
       $s_AICET_council=stripslashes($s_AICET_council ?? '');
$s_address_proof=stripslashes($s_address_proof ?? '');
$s_address_proof_id=stripslashes($s_address_proof_id ?? '');
$s_identity_proof=stripslashes($s_identity_proof ?? '');
$s_identity_proof_id=stripslashes($s_identity_proof_id ?? '');



       if($s_reg_date!='' && $s_reg_date!='0000-00-00')
       $s_reg_date=date('d-m-Y',strtotime($s_reg_date));
       else
       $s_reg_date='';

       if($joined_date!='' && $joined_date!='0000-00-00')
       $joined_date=date('d-m-Y',strtotime($joined_date));
       else
       $joined_date='';
       $releaving_info=stripslashes($releaving_info);

       $staff_id=stripslashes($staff_id);
       $staff_name=stripslashes($staff_name);
       $staff_photo=stripslashes($staff_photo);
       if($staff_photo!='')
       $staff_photo_link="<img src='staff_images/$staff_photo' width=98 height=119 />";
       $staff_gender=stripslashes($staff_gender);
       $staff_dob=stripslashes($staff_dob);
       if($staff_dob!=''&& $staff_dob!='0000-00-00')
       $staff_dob=date('d-m-Y',strtotime($staff_dob));
       else
       $staff_dob='';
       $staff_bg=stripslashes($staff_bg?? '');
       $qualification =stripslashes($qualification?? '');
       $mobile_1=stripslashes($mobile_1 ?? '');
       $mobile_2=stripslashes($mobile_2 ?? '');
       $email_id=stripslashes($email_id ?? '');
       $permanent_address=stripslashes($permanent_address ?? '');
       $street=stripslashes($street ?? '');
       $post=stripslashes($post ?? '');
       $taluk=stripslashes($taluk ?? '');
       $district=stripslashes($district ?? '');
       $state=stripslashes($state ?? '');
       $country=stripslashes($country ?? '');
       $pincode=stripslashes($pincode ?? '');


       $b_ac_no=stripslashes($b_ac_no ?? '');
       $b_ac_name=stripslashes($b_ac_name ?? '');
       $b_name=stripslashes($b_name ?? '');
       $b_branch=stripslashes($b_branch ?? '');
       $b_ifsc=stripslashes($b_ifsc ?? '');
       $staff_caste=stripslashes($staff_caste ?? '');


       $t_language_known=stripslashes($t_language_known ?? '');

       $language_known=explode(',',$t_language_known);


    //   $staff_photo_link='';
    //   if(file_exists("../files/staff_idcard/$staff_id.png"))
    //   $staff_photo_link="<img src='../files/staff_idcard/$staff_id.png'  />";
    //   if($staff_photo!='')
    //   $staff_photo_link="<img src='../files/staff_images/$staff_photo'  />";
    //   else
    //   $staff_photo_link="<img src='img/profile-avatar.jpg'  />";

 $file_name1="../files/staff_idcard/".strtoupper(strtolower($staff_id)).".png";
  $staff_photo_link='';
    if(file_exists($file_name1))
    $staff_photo_link="../files/staff_idcard/$staff_id.png";
    else
    $staff_photo_link="data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 36 36%27%3E%3Crect width=%2736%27 height=%2736%27 fill=%27%23e7eff7%27/%3E%3Ccircle cx=%2718%27 cy=%2714%27 r=%276%27 fill=%27%23123b5e%27 fill-opacity=%27.55%27/%3E%3Cpath d=%27M6 33c1.5-6 6.5-9 12-9s10.5 3 12 9z%27 fill=%27%23123b5e%27 fill-opacity=%27.55%27/%3E%3C/svg%3E"; // img/profile-avatar.jpg does not exist in staff/


       if((trim(strtolower($staff_gender))=='female') && (trim(strtolower($marital_status))=='married'))
       {
       $father_name_label="Spouse's Name";
       }
       else
       {
       $father_name_label="Father's Name";
       }


       $final_designation_string='';
       $sql_search="SELECT department, designation FROM staff_designation_tb WHERE del=1 AND staff_id='$st_id' AND (to_date='0000-00-00' OR to_date>DATE(NOW())) ORDER BY id ASC";
       $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
       if(mysqli_num_rows($result_search)>0)
       {
       while(($row_search=mysqli_fetch_array($result_search))!=false)
       {
       $e_department=$row_search['department'];
       $e_designation=$row_search['designation'];

       $e_department=stripslashes($department_array[$e_department]);
       $e_designation=stripslashes($designation_array[$e_designation]);
       $final_designation_string.=$e_designation.' <small>('.$e_department.')</small><br>';

       }
       $final_designation_string=substr($final_designation_string,0,-4);
       }

       $final_education_string='';
       $sql_search="SELECT * FROM staff_education_tb WHERE del=1 AND staff_id='$st_id' ORDER BY id ASC";
       $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
       if(mysqli_num_rows($result_search)>0)
       {
       $ecounter=0;
       while(($row_search=mysqli_fetch_array($result_search))!=false)
       {
       $e_degree_name=$row_search['degree_name'];
       $e_major_name=$row_search['major_name'];
       $e_degree_name=$category_name_array[$e_degree_name];
       $e_major_name=$category_name_array[$e_major_name];
       if($e_major_name)$e_major_name=' <small>'.$e_major_name.'</small>';
       $final_education_string.=$e_major_name.$e_major_name.'.,<br>';
       }
       $final_education_string=substr($final_education_string,0,-4);
       }


       $final_experience_string='';
       $sql_search="SELECT * FROM staff_experience_tb WHERE del=1 AND staff_id='$st_id' ORDER BY id ASC";
       $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
       if(mysqli_num_rows($result_search)>0)
       {
       while(($row_search=mysqli_fetch_array($result_search))!=false)
       {
       $e_institution=$row_search['institution'];
       $e_from_date=$row_search['from_date'];
       $e_to_date=$row_search['to_date'];


       $current_exp=(int)abs((strtotime($e_from_date) - strtotime($e_to_date))/(60*60*24*30));
       $current_exp=exp_calculator($current_exp);
       if($current_exp)$current_exp=" ($current_exp)";
       $final_experience_string.=stripslashes($e_institution).' ('.$current_exp.'),<br>';

       }
       $final_experience_string=substr($final_experience_string,0,-5);
       }




       $form_data='
       <div class="col-xl-4">
  <div class="card">
    <div class="card-body p-0" style="height: 345px;">
       <div class="user-profile-img">
            <img src="assets/images/pattern-bg.jpg" class="profile-img profile-foreground-img rounded-top" style="height: 120px;" alt="">
      <div class="overlay-content rounded-top">
       <div>
     </div>
     </div><!--rounded-->
    </div>
   <!-- end user-profile-img -->
    <div class="mt-n5 position-relative">
      <div class="text-center">
        <img src=" '.$staff_photo_link.'" alt="" class="avatar-xl rounded-circle img-thumbnail">
         <div class="mt-3">
             <h5 class="mb-1">'.trim($staff_title.' '.$staff_name.' '.$staff_initial).'</h5>
              <p>'.$staff_id.'</p>
               <p>DOJ:'.$joined_date.'</p>
           <div>
            <a href="#" class="badgebg-success-subtle text-success m-1">'.stripslashes($scategory_list[$job_category]?? '').'</a><br>
            <a href="#" class="badgebg-success-subtle text-success m-1">'.$final_designation_string.'</a><br>
              <a href="#" class="badgebg-success-subtle text-success m-1">'.$t_class_type.'</a><br>
            
             </div>
      </div>
   </div>
   </div><!-- end position relative -->
 </div>
 </div><!-- end card body -->
 </div>



    <div class="col-xl-4">
<div class="card  border border-primary">
   <div class="card-header bg-transparent border-primary">
 <h5 class="my-0 text-primary">Personal</h5>
 </div>
  <div class="card-body pt-1" style="height: 300px;overflow-y:scroll">
   <div class="table-responsive">
   <table class="table table-striped  table-hover align-middle table-nowrap mb-0">
    <tbody>
              <tr>
                  <td> Gender </td>
                  <td><strong>'.$staff_gender.'</strong></td>
                  <td></td>
              </tr>
              <tr>
                  <td> DOB </td>
                  <td><strong>'.$staff_dob.'</strong></td>
                  <td></td>
              </tr>
              <tr>
                  <td> Blood Group </td>
                  <td><strong>'.stripslashes($category_list[$staff_bg]??'').'</strong></td>
                  <td></td>
              </tr>
              <tr>
                  <td> Father Name </td>
                  <td><strong>'.$father_name.'</strong></td>
                  <td></td>
              </tr>
              <tr>
                  <td> Spouse Name </td>
                  <td><strong>'.$spouse_name.'</strong></td>
                  <td></td>
              </tr>
            </tbody>
   </table>
  </div>
  </div>
  </div> <!-- end card body -->
 </div>


<div class="col-xl-4">
<div class="card border border-success">
   <div class="card-header bg-transparent border-success">
 <h5 class="my-0 text-success">Education & Experience</h5>
 </div>
  <div class="card-body pt-1" style="height: 300px;overflow-y:scroll">
   <div class="table-responsive">
   <table class="table table-striped  table-hover align-middle table-nowrap mb-0">
    <tbody>
    <tr>
                 <td> Education </td>
                 <td><strong>'.$final_education_string.'</strong></td>
                 <td></td>
             </tr>
             <tr>
                 <td> Experience </td>
                 <td><strong>'.$final_experience_string.'</strong></td>
                 <td></td>
             </tr>
     
     </tbody>
   </table>
  </div>
  </div>
  </div> <!-- end card body -->
 </div>

<div class="col-xl-4">
<div class="card  border border-info">
   <div class="card-header bg-transparent border-info">
 <h5 class="my-0 text-info">Identity Details</h5>
 </div>
  <div class="card-body pt-1" style="height: 300px;overflow-y:scroll">
   <div class="table-responsive">
   <table class="table table-striped  table-hover align-middle table-nowrap mb-0">
    <tbody>
  <tr>
   <tr>
            <td> Reg. No. </td>
            <td><strong>'.$s_reg_no.'</strong></td>
            <td></td>
        </tr>
        <tr>
            <td> Reg. Date </td>
            <td><strong>'.$s_reg_date.'</strong></td>
            <td></td>
        </tr>
        <tr>
            <td> State Dental Council </td>
            <td><strong>'.$category_name_array[$s_AICET_council].'</strong></td>
            <td></td>
        </tr>
            <td>Address Proof </td>
            <td><strong>'.$category_name_array[$s_address_proof].'</strong></td>
            <td></td>
        </tr>
        <tr>
            <td> Address Proof ID </td>
            <td><strong>'.$s_address_proof_id.'</strong></td>
            <td></td>
        </tr>
        <tr>
            <td> Identity Proof </td>
            <td><strong>'.$category_name_array[$s_identity_proof].'</strong></td>
            <td></td>
        </tr>
        <tr>
            <td> Identity Proof ID </td>
            <td><strong>'.$s_identity_proof_id.'</strong></td>
            <td></td>
        </tr>
     </tbody>
   </table>
  </div>
  </div>
  </div> <!-- end card body -->
 </div>


<div class="col-xl-4">
<div class="card border border-warning">
   <div class="card-header bg-transparent border-warning">
 <h5 class="my-0 text-warning"> Address Details</h5>
 </div>
  <div class="card-body pt-1" style="height: 300px;overflow-y:scroll">
   <div class="table-responsive">
   <table class="table table-striped  table-hover align-middle table-nowrap mb-0">
    <tbody>
    <tr>
               <td>Mobile 1 </td>
               <td><strong>'.$mobile_1.'</strong></td>
               <td></td>
             </tr>
             <tr >
               <td>Mobile 2</td>
               <td><strong>'.$mobile_2.'</strong></td>
               <td></td>
             </tr>
             <tr>
               <td>Email</td>
               <td><strong>'.$email_id.'</strong></td>
               <td></td>
             </tr>
             <tr >
               <td>Street & Post</td>
               <td><strong>'.$street.' '.$post.'</strong></td>
               <td></td>
             </tr>
             <tr>
               <td>Taluk</td>
               <td><strong>'.$taluk.'</strong></td>
               <td></td>
             </tr>
             <tr >
               <td>District</td>
               <td ><strong>'.$district.'</strong></td>
             </tr>
             <tr>
               <td>State</td>
               <td><strong>'.$state.'</strong></td>
               <td></td>
             </tr>
             <tr >
               <td>Pincode</td>
               <td><strong>'.$pincode.'</strong></td>
               <td></td>
             </tr>
     </tbody>
   </table>
  </div>
  </div>
  </div> <!-- end card body -->
 </div>




    <div class="col-xl-4">
<div class="card border border-danger">
   <div class="card-header  bg-transparent border-danger">
 <h5 class="my-0 text-danger"> Bank Details </h5>
 </div>
  <div class="card-body pt-1" style="height: 300px;overflow-y:scroll">
   <div class="table-responsive">
   <table class="table table-striped  table-hover align-middle table-nowrap mb-0">
    <tbody>
     <tr>
               <td>A/c No. </td>
               <td><strong>'.$b_ac_no.'</strong></td>
               <td></td>
             </tr>
             <tr >
               <td>A/c Name</td>
               <td><strong>'.$b_ac_name.'</strong></td>
               <td></td>
             </tr>
             <tr>
               <td>Bank Name</td>
               <td><strong>'.stripslashes($scategory_list[$b_name]?? '').'</strong></td>
               <td></td>
             </tr>
             <tr >
               <td>Branch</td>
               <td><strong>'.$b_branch.' </strong></td>
               <td></td>
             </tr>
             <tr>
               <td>IFSC Code</td>
               <td><strong>'.$b_ifsc.'</strong></td>
               <td></td>
             </tr>
             <tr >
               <td>PAN No.</td>
               <td><strong>'.$s_pan_no.'</strong></td>
               <td></td>
             </tr>
     </tbody>
   </table>
  </div>
  </div>
  </div> <!-- end card body -->
 </div>
                 ';





     echo '<div class="row" >'.$form_data.'</div>';
       }

       function exp_calculator($months)
       {
       $tyears=floor($months/12);
       $tmonth=$months%12;
       $exp_str='';
       if($tyears==1)
       $exp_str=$tyears.' y ';
       else if($tyears>1)
       $exp_str=$tyears.' y ';
       if($tmonth==1)
       $exp_str.=$tmonth.' m ';
       else if($tmonth>1)
       $exp_str.=$tmonth.' m ';
       return $exp_str;
       }
       	?>

</div>

                      </aside>
				<!-- last div container-->	 
	
		 </div>
      </div>
      </div>
      <!--main content end-->
  </div>
  
  
  
  
  
            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            <script>document.write(new Date().getFullYear())</script> &copy; <?PHP  echo ADMIN_TITLE ?>.
                        </div>
                   
                    </div>
                </div>
            </footer>
        </div>
        <!-- end main content-->

    </div>
    <!-- END layout-wrapper -->
    <?PHP     echo $basic_theme_details_array['theme']; ?>
<span id="update_script">  </span>



   <?PHP   echo $basic_js_details_array['basic'];?>

  </body>
</html>
