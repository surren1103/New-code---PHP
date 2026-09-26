<?PHP 
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');




if($_SERVER['REQUEST_METHOD']=='POST')
{


 $update_common= $_POST['update'];

 if($update_common=='update_permanent')
  {
$u_sid=$_POST['u_sid'];
$u_door_no=$_POST['u_door_no'];
$u_street=$_POST['u_street'];
$u_post=$_POST['u_post'];
$u_taluk=$_POST['u_taluk'];
$u_district=$_POST['u_district'];
$u_state=$_POST['u_state'];
$u_pincode=$_POST['u_pincode'];
$u_door_no=addslashes($u_door_no);
$u_street=addslashes($u_street);
$u_post=addslashes($u_post);
$u_taluk=addslashes($u_taluk);
$u_district=addslashes($u_district);
$u_state=addslashes($u_state);
$u_pincode=addslashes($u_pincode);

  $update_query="UPDATE student_profile_tb SET
  door_no='".$u_door_no."',
  street='".$u_street."',
  post='".$u_post."',
  taluk='".$u_taluk."',
  district='".$u_district."',
  state='".$u_state."',
  pincode='".$u_pincode."',
  updated_dt='".$a_user_dt."',
  updated_ip='".$a_user_ip."',
  updated_by='".$a_username."'
  WHERE id='".$u_sid."'";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $update_query);

if($result)
{
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
  $log_object=array($url_ref,'Edit','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
}else if($update_common=='update_communication')
  {
$u_sid=$_POST['u_sid'];
$u_c_door_no=$_POST['u_c_door_no'];
$u_c_street=$_POST['u_c_street'];
$u_c_post=$_POST['u_c_post'];
$u_c_taluk=$_POST['u_c_taluk'];
$u_c_district=$_POST['u_c_district'];
$u_c_state=$_POST['u_c_state'];
$u_c_pincode=$_POST['u_c_pincode'];
$u_c_door_no=addslashes($u_c_door_no);
$u_c_street=addslashes($u_c_street);
$u_c_post=addslashes($u_c_post);
$u_c_taluk=addslashes($u_c_taluk);
$u_c_district=addslashes($u_c_district);
$u_c_state=addslashes($u_c_state);
$u_c_pincode=addslashes($u_c_pincode);

  $update_query="UPDATE student_profile_tb SET
  c_door_no='".$u_c_door_no."',
  c_street='".$u_c_street."',
  c_post='".$u_c_post."',
  c_taluk='".$u_c_taluk."',
  c_district='".$u_c_district."',
  c_state='".$u_c_state."',
  c_pincode='".$u_c_pincode."',
  updated_dt='".$a_user_dt."',
  updated_ip='".$a_user_ip."',
  updated_by='".$a_username."'
  WHERE id='".$u_sid."'";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $update_query);

if($result)
{
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
  $log_object=array($url_ref,'Edit','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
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
		<?PHP   echo $basic_style_details_array['basic']; ?>
    <style>
    .swidget{ min-height:320px; }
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
       if(mysqli_num_rows($result_search)>0){

         $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE del!=0 ORDER BY category_order ASC');
         $category_list=array();
         while(($row_section=mysqli_fetch_array($sql_section))!=false)
         {
         $s_id=$row_section['id'];
         $category_name=$row_section['category_name'];
         $category_sname=$row_section['category_sname'];
         $category_list[$s_id]=stripslashes($category_name);
         }


       $row_stu=mysqli_fetch_array($result_search);

         $u_sid=$row_stu['id'];
         $u_admission_no=$row_stu['admission_no'];
         $u_admission_date=$row_stu['admission_date'];
         $u_academic_year=$row_stu['academic_year'];
         $u_admission_source=$row_stu['admission_source'];
         $u_course_id=$row_stu['course_id'];
         $u_uregister_no=$row_stu['uregister_no'];
         $u_register_no=$row_stu['register_no'];
         $u_student_name=$row_stu['student_name'];
         $u_student_initial=$row_stu['student_initial'];
         $u_father_name=$row_stu['father_name'];
         $u_father_occupation=$row_stu['father_occupation'];
         $u_father_income=$row_stu['father_income'];
         $u_mother_name=$row_stu['mother_name'];
         $u_mother_occupation=$row_stu['mother_occupation'];
         $u_mother_income=$row_stu['mother_income'];
         $u_student_gender=$row_stu['student_gender'];
         $u_student_dob=$row_stu['student_dob'];
         $u_student_bg=$row_stu['student_bg'];
         $u_student_religion=$row_stu['student_religion'];
         $u_student_caste=$row_stu['student_caste'];
         $u_student_community=$row_stu['student_community'];
         $u_student_nationality=$row_stu['student_nationality'];
         $u_door_no=$row_stu['door_no'];
         $u_street=$row_stu['street'];
         $u_post=$row_stu['post'];
         $u_taluk=$row_stu['taluk'];
         $u_district=$row_stu['district'];
         $u_state=$row_stu['state'];
         $u_pincode=$row_stu['pincode'];
         $u_mobile_no=$row_stu['mobile_no'];
         $u_contact_no=$row_stu['contact_no'];
         $u_father_mobile_1=$row_stu['father_mobile_1'];
         $u_institution_email=$row_stu['institution_email'];
         $u_personal_email=$row_stu['personal_email'];
         $u_comm_address=$row_stu['comm_address'];
         $u_guardian_name=$row_stu['guardian_name'];
         $u_guardian_no=$row_stu['guardian_no'];
         $u_guardian_email=$row_stu['guardian_email'];
         $u_guardian_address=$row_stu['guardian_address'];
         $u_guardian_city=$row_stu['guardian_city'];
         $u_first_graduate=$row_stu['first_graduate'];
         $u_student_photo =$row_stu['student_photo'];

        $u_scholar_ship=$row_stu['scholar_ship'];

         $u_application_no=$row_stu['application_no'];
         $u_father_title=$row_stu['father_title'];
         $u_mother_title=$row_stu['mother_title'];
         $u_donate_blood=$row_stu['donate_blood'];
         $u_staying_with=$row_stu['staying_with'];
         $u_guardian_relation=$row_stu['guardian_relation'];
         $u_guardian_pincode=$row_stu['guardian_pincode'];
         $u_mother_mobile=$row_stu['mother_mobile'];
         $u_father_email=$row_stu['father_email'];

         $u_c_door_no=$row_stu['c_door_no'];
         $u_c_street=$row_stu['c_street'];
         $u_c_post=$row_stu['c_post'];
         $u_c_taluk=$row_stu['c_taluk'];
         $u_c_district=$row_stu['c_district'];
         $u_c_state=$row_stu['c_state'];
         $u_c_pincode=$row_stu['c_pincode'];


         $releaving_date=$row_stu['releaving_date'];
         $releaving_info=$row_stu['releaving_info'];
         $releaving_year=$row_stu['releaving_year'];
         $persional_identification=$row_stu['persional_identification'];
         $persional_identification_1=$row_stu['persional_identification_1'];
         $student_character=$row_stu['student_character'];
         $tc_apply_date=$row_stu['tc_apply_date'];
         $tc_issue_date=$row_stu['tc_issue_date'];
         $tc_number=$row_stu['tc_number'];

        if($u_student_dob  && $u_student_dob!='0000-00-00')
         $u_student_dob=date('d-m-Y',strtotime($u_student_dob));
         else
         $u_student_dob='';

         if($u_admission_date  && $u_admission_date!='0000-00-00')
         $u_admission_date=date('d-m-Y',strtotime($u_admission_date));
         else
         $u_admission_date='';

        $u_sid=stripslashes($u_sid);
         $u_admission_no=stripslashes($u_admission_no);
         $u_academic_year=stripslashes($u_academic_year);
         $u_admission_source=stripslashes($u_admission_source);
         $u_course_id=stripslashes($u_course_id);
         $u_uregister_no=stripslashes($u_uregister_no);
         $u_register_no=stripslashes($u_register_no);
         $u_student_title=stripslashes($u_student_title);
         $u_student_name=stripslashes($u_student_name);
         $u_student_initial=stripslashes($u_student_initial);
         $u_father_name=stripslashes($u_father_name);
         $u_father_occupation=stripslashes($u_father_occupation);
         $u_father_income=stripslashes($u_father_income);
         $u_mother_name=stripslashes($u_mother_name);
         $u_mother_occupation=stripslashes($u_mother_occupation);
         $u_mother_income=stripslashes($u_mother_income);
         $u_student_gender=stripslashes($u_student_gender);
         $u_student_bg=stripslashes($u_student_bg);
         $u_student_religion=stripslashes($u_student_religion);
         $u_student_caste=stripslashes($u_student_caste);
         $u_student_community=stripslashes($u_student_community);
         $u_student_nationality=stripslashes($u_student_nationality);
         $u_door_no=stripslashes($u_door_no);
         $u_street=stripslashes($u_street);
         $u_post=stripslashes($u_post);
         $u_taluk=stripslashes($u_taluk);
         $u_district=stripslashes($u_district);
         $u_state=stripslashes($u_state);
         $u_pincode=stripslashes($u_pincode);
         $u_mobile_no=stripslashes($u_mobile_no);
         $u_contact_no=stripslashes($u_contact_no);
         $u_father_mobile_1=stripslashes($u_father_mobile_1);
         $u_institution_email=stripslashes($u_institution_email);
         $u_personal_email=stripslashes($u_personal_email);
         $u_guardian_name=stripslashes($u_guardian_name);
         $u_guardian_no=stripslashes($u_guardian_no);
         $u_guardian_email=stripslashes($u_guardian_email);
         $u_guardian_address=stripslashes($u_guardian_address);
         $u_guardian_city=stripslashes($u_guardian_city);
         $u_first_graduate=stripslashes($u_first_graduate);
         $u_student_photo=stripslashes($u_student_photo);
         $u_scholar_ship=stripslashes($u_scholar_ship);


         $u_c_door_no=stripslashes($u_c_door_no);
         $u_c_street=stripslashes($u_c_street);
         $u_c_post=stripslashes($u_c_post);
         $u_c_taluk=stripslashes($u_c_taluk);
         $u_c_district=stripslashes($u_c_district);
         $u_c_state=stripslashes($u_c_state);
         $u_c_pincode=stripslashes($u_c_pincode);

         $u_application_no=stripslashes($u_application_no);
         $u_father_title=stripslashes($u_father_title);
         $u_mother_title=stripslashes($u_mother_title);
         $u_donate_blood=stripslashes($u_donate_blood);
         $u_staying_with=stripslashes($u_staying_with);
         $u_guardian_relation=stripslashes($u_guardian_relation);
         $u_guardian_pincode=stripslashes($u_guardian_pincode);
         $u_mother_mobile=stripslashes($u_mother_mobile);
         $u_father_email=stripslashes($u_father_email);
        $persional_identification=stripslashes($persional_identification);
         $persional_identification_1=stripslashes($persional_identification_1);






         $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
         $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
         $row_c_academic=mysqli_fetch_array($result_c_academic);
         $academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
         $academic_year_array['P.G']=$row_c_academic['pg_academic_year'];

         $sql_course='SELECT course_name, degree_name, department_name FROM basic_setup_course_tb WHERE id="'.$u_course_id.'" ';
         $result_course=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_course);
         $row_course=mysqli_fetch_array($result_course);
         $bs_course_name=$row_course['course_name'];
         $bs_degree_name=$row_course['degree_name'];
         $bs_department_name=$row_course['department_name'];
         $bs_degree_name=stripslashes($bs_degree_name).(trim($bs_department_name)?" - ".stripslashes($bs_department_name):"");
         $ac_year=$academic_year_array[$bs_course_name];

         $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$u_sid' AND academic_year='$ac_year' AND course_id='$u_course_id'");
         $row_ac=mysqli_fetch_array($sql_ac);
         $ua_id =$row_ac['id'];
         $ua_current_year=$row_ac['current_year'];
         $ua_academic_type=$row_ac['academic_type'];
         $u_current_year=convertNYear($ua_current_year,$bs_course_name);

         $staff_photo_link='';
         if(file_exists("../files/student_idcard/$u_register_no.png"))
         $staff_photo_link="<img src='../files/student_idcard/$u_register_no.png'  />";
         if($staff_photo=='')
         $staff_photo_link="<img src='img/profile-avatar.jpg'  />";




       $form_data='
       <div class="row">
       <div class="col-sm-4">

       <section class="panel swidget">
         <div class="panel-body">
             <a href="#" class="task-thumb">
                 '.$staff_photo_link.'
             </a>
             <div class="task-thumb-details">
                 <h1><a href="#">'.stripslashes($u_student_title)." ".stripslashes($u_student_initial)." ".stripslashes($u_student_name).' </a></h1>
                 <p>'.$u_register_no.'</p>
             </div>
         </div>
         <table class="table table-hover personal-task">
             <tbody>

             <tr>
                 <td> Register No. </td>
                 <td><strong>'.$u_uregister_no.'</strong></td>
                 <td></td>
             </tr>
               <tr>
                   <td> Course </td>
                   <td><strong>'.$u_current_year.'  '.stripslashes($bs_degree_name).'</strong></td>
                   <td></td>
               </tr>
               <tr>
                   <td> Batch </td>
                   <td><strong>'.stripslashes($u_academic_year).'</strong></td>
                   <td></td>
               </tr>
               <tr>
                   <td> Academic Year </td>
                   <td><strong>'.stripslashes($ac_year).'</strong></td>
                   <td></td>
               </tr>
             </tbody>
         </table>
     </section>
      </div>



      <div class="col-sm-4">
      <section class="panel swidget">
      <header class="panel-heading"> Personal     </header>
        <table class="table table-hover personal-task">
            <tbody>
              <tr>
                  <td> Gender </td>
                  <td><strong>'.$u_student_gender.'</strong></td>
                  <td></td>
              </tr>
              <tr>
                  <td> DOB </td>
                  <td><strong>'.$u_student_dob.'</strong></td>
                  <td></td>
              </tr>
              <tr>
                  <td> Blood Group </td>
                  <td><strong>'.stripslashes($category_list[$u_student_bg]).'</strong></td>
                  <td></td>
              </tr>
              <tr>
                  <td> Religion </td>
                  <td><strong>'.stripslashes($category_list[$u_student_religion]).'</strong></td>
                  <td></td>
              </tr>
              <tr>
                  <td> Community </td>
                  <td><strong>'.stripslashes($category_list[$u_student_community]).'</strong></td>
                  <td></td>
              </tr>
              <tr>
                  <td> Caste </td>
                  <td><strong>'.$u_student_caste.'</strong></td>
                  <td></td>
              </tr>

            </tbody>
        </table>
    </section>
     </div>

     <div class="col-sm-4">
     <section class="panel swidget">
     <header class="panel-heading"> Personal  </header>
       <table class="table table-hover personal-task">
           <tbody>

             <tr>
                 <td> Father\'s Name </td>
                 <td><strong>'.stripslashes($u_father_title)." ".stripslashes($u_father_name).'</strong></td>
                 <td></td>
             </tr>
             <tr>
                 <td> Mother\'s Name </td>
                 <td><strong>'.stripslashes($u_mother_title)." ".stripslashes($u_mother_name).'</strong></td>
                 <td></td>
             </tr>
             <tr>
                 <td> Mobile </td>
                 <td><strong>'.stripslashes($u_mobile_no).'</strong></td>
                 <td></td>
             </tr>
             <tr>
                 <td> Father\'s Mobile No. </td>
                 <td><strong>'.$u_father_mobile_1.'</strong></td>
                 <td></td>
             </tr>
             <tr>
                 <td> Mother\'s Mobile No. </td>
                 <td><strong>'.$u_mother_mobile.'</strong></td>
                 <td></td>
             </tr>
           </tbody>
       </table>
     </section>
     </div>

</div>


<div class="row">
<form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" action="#f_status">
<div class="col-sm-4">
<section class="panel swidget">
<header class="panel-heading">Communication Address      <span style="float:right"> <a class="btn btn-sm btn-primary" id="inline_edit_c" onclick="call_edit(\'c\')"><i class="icon-pencil"></i></a> &nbsp;<button class="btn btn-sm btn-primary" id="inline_save_c" name="update"  value="update_communication" disabled="disabled" ><i class="icon-save"></i></button> <input class="form-control "  name="u_sid" type="hidden"  value="'.htmlentities($u_sid, ENT_QUOTES) .'" /> </span></header>
  <table class="table table-hover personal-task">
      <tbody>
             <tr >
               <td>Door No.</td>
               <td><span class="data_label_c1"><strong>'. htmlentities($u_c_door_no, ENT_QUOTES) .'</strong></span>
				<input class="form-control " style="display:none;" id="u_c_door_no" name="u_c_door_no" type="text"  value="'.htmlentities($u_c_door_no, ENT_QUOTES) .'" /></td>
               <td></td>
             </tr>
             <tr >
               <td>Street</td>
               <td><span class="data_label_c2"><strong>'. htmlentities($u_c_street, ENT_QUOTES) .'</strong></span>
				<input class="form-control " style="display:none;" id="u_c_street" name="u_c_street" type="text"  value="'.htmlentities($u_c_street, ENT_QUOTES) .'" /></td>
               <td></td>
             </tr>
             <tr >
               <td>Post</td>
               <td><span class="data_label_c3"><strong>'. htmlentities($u_c_post, ENT_QUOTES) .'</strong></span>
				<input class="form-control " style="display:none;" id="u_c_post" name="u_c_post" type="text"  value="'.htmlentities($u_c_post, ENT_QUOTES) .'" /></td>
               <td></td>
             </tr>
             <tr>
               <td>Taluk</td>
               <td><span class="data_label_c4"><strong>'. htmlentities($u_c_taluk, ENT_QUOTES) .'</strong></span>
				<input class="form-control " style="display:none;" id="u_c_taluk" name="u_c_taluk" type="text"  value="'.htmlentities($u_c_taluk, ENT_QUOTES) .'" /></td>
               <td></td>
             </tr>
             <tr >
               <td>District</td>
               <td><span class="data_label_c5"><strong>'. htmlentities($u_c_district, ENT_QUOTES) .'</strong></span>
				<input class="form-control " style="display:none;" id="u_c_district" name="u_c_district" type="text"  value="'.htmlentities($u_c_district, ENT_QUOTES) .'" /></td>
               <td></td>
             </tr>
             <tr>
               <td>State</td>
               <td><span class="data_label_c6"><strong>'. htmlentities($u_c_state, ENT_QUOTES) .'</strong></span>
			
				 <select name="u_c_state" class="form-control" id="u_c_state"  style="display:none;">
      <option value="">-- Select one --</option>';
	  
      $dist_array=array( "Andaman and Nicobar Islands", "Andhra Pradesh", "Arunachal Pradesh", "Assam", "Bihar", "Chandigarh", "Chhattisgarh", "Dadra and Nagar Haveli", "Daman and Diu", "Delhi", "Goa", "Gujarat", "Haryana", "Himachal Pradesh", "Jammu and Kashmir", "Jharkhand", "Karnataka", "Kerala", "Lakshadweep", "Madhya Pradesh", "Maharashtra", "Manipur", "Meghalaya", "Mizoram", "Nagaland", "Odisha", "Puducherry", "Punjab", "Rajasthan", "Sikkim", "Tamil Nadu", "Telangana", "Tripura", "Uttar Pradesh", "Uttarakhand", "West Bengal");
      foreach($dist_array as $dist)
      {
        if(strtolower(trim($u_c_state))==strtolower(trim($dist)))
           $form_data.='<option value="'.trim($dist).'" selected>'.trim($dist).'</option>';
        else
           $form_data.='<option value="'.trim($dist).'">'.trim($dist).'</option>';
      }  
	   $form_data.='</select>
				</td>
               <td></td>
             </tr>
			 
			
             <tr >
               <td>Pincode</td>
               <td><span class="data_label_c7"><strong>'. htmlentities($u_c_pincode, ENT_QUOTES) .'</strong></span>
				<input class="form-control " style="display:none;" id="u_c_pincode" name="u_c_pincode" type="text"  value="'.htmlentities($u_c_pincode, ENT_QUOTES) .'" /></td>
               <td></td>
             </tr>
           </tbody>
       </table>
     </section>
     </div>
	 </form>
	<form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" action="#f_status">
<div class="col-sm-4">
<section class="panel swidget">
<header class="panel-heading">Permanent Address   <span style="float:right"> <a class="btn btn-sm btn-primary" id="inline_edit_p" onclick="call_edit(\'p\')"><i class="icon-pencil"></i></a> &nbsp;<button class="btn btn-sm btn-primary" id="inline_save_p" name="update"  value="update_permanent" disabled="disabled" ><i class="icon-save"></i></button> <input class="form-control "  name="u_sid" type="hidden"  value="'.htmlentities($u_sid, ENT_QUOTES) .'" /> </span></header>
  <table class="table table-hover personal-task">
      <tbody>
             <tr >
               <td>Door No.</td>
               <td><span class="data_label_p1"><strong>'. htmlentities($u_door_no, ENT_QUOTES) .'</strong></span>
				<input class="form-control " style="display:none;" id="u_door_no" name="u_door_no" type="text"  value="'.htmlentities($u_door_no, ENT_QUOTES) .'" /></td>
               <td></td>
             </tr>
             <tr >
               <td>Street</td>
               <td><span class="data_label_p2"><strong>'. htmlentities($u_street, ENT_QUOTES) .'</strong></span>
				<input class="form-control " style="display:none;" id="u_street" name="u_street" type="text"  value="'.htmlentities($u_street, ENT_QUOTES) .'" /></td>
               <td></td>
             </tr>
             <tr >
               <td>Post</td>
               <td><span class="data_label_p3"><strong>'. htmlentities($u_post, ENT_QUOTES) .'</strong></span>
				<input class="form-control " style="display:none;" id="u_post" name="u_post" type="text"  value="'.htmlentities($u_post, ENT_QUOTES) .'" /></td>
               <td></td>
             </tr>
             <tr>
               <td>Taluk</td>
               <td><span class="data_label_p4"><strong>'. htmlentities($u_taluk, ENT_QUOTES) .'</strong></span>
				<input class="form-control " style="display:none;" id="u_taluk" name="u_taluk" type="text"  value="'.htmlentities($u_taluk, ENT_QUOTES) .'" /></td>
               <td></td>
             </tr>
             <tr >
               <td>District</td>
               <td><span class="data_label_p5"><strong>'. htmlentities($u_district, ENT_QUOTES) .'</strong></span>
				<input class="form-control " style="display:none;" id="u_district" name="u_district" type="text"  value="'.htmlentities($u_district, ENT_QUOTES) .'" /></td>
               <td></td>
             </tr>
             <tr>
               <td>State</td>
               <td><span class="data_label_p6"><strong>'. htmlentities($u_state, ENT_QUOTES) .'</strong></span>
	  <select name="u_state" class="form-control" id="u_state"  style="display:none;">
      <option value="">-- Select one --</option>';	 
      foreach($dist_array as $dist)
      {
        if(strtolower(trim($u_state))==strtolower(trim($dist)))
           $form_data.='<option value="'.trim($dist).'" selected>'.trim($dist).'</option>';
        else
           $form_data.='<option value="'.trim($dist).'">'.trim($dist).'</option>';
      }  
	   $form_data.='</select>
				
				</td>
               <td></td>
             </tr>
             <tr >
               <td>Pincode</td>
               <td><span class="data_label_p7"><strong>'. htmlentities($u_pincode, ENT_QUOTES) .'</strong></span>
				<input class="form-control " style="display:none;" id="u_pincode" name="u_pincode" type="text"  value="'.htmlentities($u_pincode, ENT_QUOTES) .'" /></td>
               <td></td>
             </tr>
           </tbody>
       </table>
     </section>
     </div>

</form>


</div>
                 ';





       echo $form_data;
       }


       	?>



                      </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>



   <?PHP   echo $basic_js_details_array['basic'];?>
<script>
 function call_edit(id)
{

if($("#inline_save_"+id).is(":disabled"))
{
$("#inline_save_"+id).prop("disabled",false);
$("#inline_save_"+id).removeClass("btn-primary");
$("#inline_save_"+id).addClass("btn-success");
$("#inline_edit_"+id+" i").removeClass("icon-pencil");
$("#inline_edit_"+id+" i").addClass("icon-reply");

if(id == "p")
{
$(".data_label_p1").css("display","none");
$(".data_label_p2").css("display","none");
$(".data_label_p3").css("display","none");
$(".data_label_p4").css("display","none");
$(".data_label_p5").css("display","none");
$(".data_label_p6").css("display","none");
$(".data_label_p7").css("display","none");
$("#u_door_no").css("display", "block");
$("#u_street").css("display", "block");
$("#u_post").css("display", "block");
$("#u_taluk").css("display", "block");
$("#u_district").css("display", "block");
$("#u_state").css("display", "block");
$("#u_pincode").css("display", "block");
}
if(id == "c")
{
$(".data_label_c1").css("display","none");
$(".data_label_c2").css("display","none");
$(".data_label_c3").css("display","none");
$(".data_label_c4").css("display","none");
$(".data_label_c5").css("display","none");
$(".data_label_c6").css("display","none");
$(".data_label_c7").css("display","none");
$("#u_c_door_no").css("display", "block");
$("#u_c_street").css("display", "block");
$("#u_c_post").css("display", "block");
$("#u_c_taluk").css("display", "block");
$("#u_c_district").css("display", "block");
$("#u_c_state").css("display", "block");
$("#u_c_pincode").css("display", "block");
}


}
else
{
$("#inline_save_"+id).prop("disabled",true);
$("#inline_save_"+id).removeClass("btn-success");
$("#inline_save_"+id).addClass("btn-primary");
$("#inline_edit_"+id+" i").removeClass("icon-reply");
$("#inline_edit_"+id+" i").addClass("icon-pencil");
if(id == "p")
{
$(".data_label_p1").css("display","block");
$(".data_label_p2").css("display","block");
$(".data_label_p3").css("display","block");
$(".data_label_p4").css("display","block");
$(".data_label_p5").css("display","block");
$(".data_label_p6").css("display","block");
$(".data_label_p7").css("display","block");
$("#u_door_no").css("display", "none");
$("#u_street").css("display", "none");
$("#u_post").css("display", "none");
$("#u_taluk").css("display", "none");
$("#u_district").css("display", "none");
$("#u_state").css("display", "none");
$("#u_pincode").css("display", "none");
}
if(id == "c")
{
$(".data_label_c1").css("display","block");
$(".data_label_c2").css("display","block");
$(".data_label_c3").css("display","block");
$(".data_label_c4").css("display","block");
$(".data_label_c5").css("display","block");
$(".data_label_c6").css("display","block");
$(".data_label_c7").css("display","block");
$("#u_c_door_no").css("display", "none");
$("#u_c_street").css("display", "none");
$("#u_c_post").css("display", "none");
$("#u_c_taluk").css("display", "none");
$("#u_c_district").css("display", "none");
$("#u_c_state").css("display", "none");
$("#u_c_pincode").css("display", "none");
}


}

}
 </script>

  </body>
</html>
