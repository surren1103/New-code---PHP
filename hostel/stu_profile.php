<?PHP
session_start();
if(!$_SESSION['myusername_login']){
header("location:logout");
}$a_username=$_SESSION['myusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);//////////////Log////////////
include_once('config.php');
include_once('log.php');
include_once('menu_widget.php');
date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_dt=date("Y-m-d H:i:s");
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
$menu_details=menu_widget("stu_profile.php");
$st_id=$_SESSION['current_staffid'];
$session_id=$_SESSION['current_session'];
?>
<!DOCTYPE html>
<html lang="en" oncontextmenu="return false;">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?PHP echo $menu_details[0] ?></title>
<?PHP echo $menu_details[1] ?>
<link rel="stylesheet" type="text/css" href="assets/bootstrap-datepicker/css/datepicker.css" media="screen"/>
<script type="text/javascript" src="assets/bootstrap-datepicker/js/bootstrap-datepicker.js"></script>


<link rel="stylesheet" type="text/css" href="assets/datetimepicker/datetimepicker.min.css" media="screen"/>
<script type="text/javascript" src="assets/datetimepicker/datetimepicker.min.js"></script>

<link rel="stylesheet" type="text/css" href="css/receipt.css?v=3" media="print"/>

<style>
.input-id{ padding:10px; font-size:26px; margin-bottom:15px; }
.datepicker.dropdown-menu th, .datepicker.dropdown-menu td { padding: 10px;}
.datepicker.dropdown-menu{ font-size:23px; line-height:30px; }
.datepicker.dropdown-menu .datepicker-months td,
.datepicker.dropdown-menu .datepicker-years td
{ width: 350px;}
@media screen  {
#print_container{ display:none; }
}
.ropt{ padding-bottom:10px;}
.ropt label {
 display: inline-block;
 cursor: pointer;
 position: relative;
 padding-left: 35px;
 margin-right: 25px;
 font-size: 21px;
 font-weight:normal;
 color: #999;
}
.ropt input[type=radio] {display: none;}
.ropt label:before {
 content: "";
 display: inline-block;
 width: 25px;
 height: 25px;
 margin-right: 30px;
 position: absolute;
 left: 0;
 bottom: 1px;
 background-color: #999;
 box-shadow: inset 0px 2px 3px 0px rgba(0, 0, 0, .3), 0px 1px 0px 0px rgba(255, 255, 255, .8);
}
.ropt label:before { border-radius: 12px;}
.ropt input[type=radio]:checked + label:before {
	 content: "\2022";
	 color: #f0f0f3;
	 font-size: 40px;
	 text-align: center;
	 line-height: 24px;
}
.student_container{
 background-color:#FFFFFF;
 }
 .student_container .panel{
 min-height: 350px;
  background-color:#F9F9F9;
}
</style>
<script>
</script>
<script>
$(document).ready(function(){
$("#clear_btn").on('click', function(event) {
  formResets()
});
});
function formResets()
{
  document.getElementById("print_btn").style.display='none';
  $("#signupForm").trigger('reset');
}

 function print_receipt()
 {
 window.print();
 }

</script>
</head>
<body>
  <div id="hidden_print">
  <section id="container" >
  <?PHP echo $menu_details[2] ?>

  <aside class="left-container">
    <?PHP
    if($menu_details[4])
    echo $menu_details[4]; ?>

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


            $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE del!=0 ORDER BY category_order ASC');
            $category_list=array();
            while(($row_section=mysqli_fetch_array($sql_section))!=false)
            {
            $s_id=$row_section['id'];
            $category_name=$row_section['category_name'];
            $category_sname=$row_section['category_sname'];
            $category_list[$s_id]=stripslashes($category_name);
            }


$sql_search="SELECT * FROM student_profile_tb WHERE del=1 AND id='$st_id' ";

$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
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
  $academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
  $academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
  $academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];

  $sql_course='SELECT course_name, degree_name, department_name FROM basic_setup_course_tb WHERE id="'.$u_course_id.'" ';
  $result_course=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_course);
  $row_course=mysqli_fetch_array($result_course);
  $bs_course_name=$row_course['course_name'];
  $bs_degree_name=$row_course['degree_name'];
  $bs_department_name=$row_course['department_name'];
  $bs_degree_name=stripslashes($bs_degree_name).(trim($bs_department_name)?" - ".stripslashes($bs_department_name):"");
  $ac_year=$academic_year_array[$bs_course_name]['regular'];
    
  $ac_year_string=" AND academic_year='$ac_year' AND academic_batch='regular' ";
  if($bs_course_name=='U.G'){
  $ac_year_string=" AND ((academic_year='$ac_year' AND academic_batch='regular') OR (academic_year='".$academic_year_array[$bs_course_name]['additional']."' AND academic_batch='additional'))";   
  }

  $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$u_sid' $ac_year_string AND course_id='$u_course_id' ORDER BY academic_year DESC, academic_batch DESC");
  $row_ac=mysqli_fetch_array($sql_ac);
  $ua_id =$row_ac['id'];
  $ua_current_year=$row_ac['current_year'];
  $ua_academic_type=$row_ac['academic_type'];
  $ua_academic_batch=$row_ac['academic_batch'];
  $ac_year=$row_ac['academic_year'];
  $u_current_year=convertNYear($ua_current_year,$bs_course_name);


/////////////////////////FORM////////////////////////////////////////////
$form_data='
<div class="row">';
////////////////////////////////Staff Detials //////////////////////////////
$form_data.='<div class="col-sm-6 student_container">
        <section class="panel">
        <header class="panel-heading">
        Student Details </header>
        <div class="panel-body">
        <div class="form">
        <div class="form-group ">
        <label for="staff_id" class="col-sm-4">
            Register No.    </label>
        <div class="col-sm-7">  <span style="font-size:16px; font-weight:bold;">'.$u_register_no.'</span>
          </div>
        </div>

       <div class="form-group ">
        <label for="staff_id" class="col-sm-4">
             Name      </label>
        <div class="col-sm-7">  <span style="font-size:16px; font-weight:bold;">'.stripslashes($u_student_title)." ".stripslashes($u_student_initial)." ".stripslashes($u_student_name).' </span>
          </div>
        </div>

       <div class="form-group ">
        <label for="staff_id" class="col-sm-4">
             Course      </label>
        <div class="col-sm-7"> '.$u_current_year.'  '.stripslashes($bs_degree_name).($ua_academic_batch=='additional'?"(Additional)":'').' 
          </div>
        </div>

       <div class="form-group ">
        <label for="staff_id" class="col-sm-4">
             Batch      </label>
        <div class="col-sm-7">   '.stripslashes($u_academic_year).'
          </div>
        </div>

       <div class="form-group ">
        <label for="staff_id" class="col-sm-4">
             Academic Year      </label>
        <div class="col-sm-7">   '.stripslashes($ac_year).'
          </div>
        </div>


        </div>
        </div>
        </section>
        </div>';

       ///////////////////////////////Job Details  //////////////////////////////
          $form_data.=' <div class="col-sm-6 student_container">
          <section class="panel">
          <header class="panel-heading">
    Personal 1
          </header>
            <div class="panel-body">
          <div class="form">
          <div class="form-group ">
          <label for="staff_gender" class="col-sm-4">
              Gender
          </label>
          <div class="col-sm-7">'.$u_student_gender.'
          </div>
          </div>

          <div class="form-group ">
          <label for="d_o_b" class="col-sm-4">
             DOB
          </label>
          <div class="col-sm-7">
           '.$u_student_dob.'
          </div>
          </div>
          <div class="form-group ">
          <label for="blood_group" class="col-sm-4">
           Blood Group
          </label>
          <div class="col-sm-7">'.stripslashes($category_list[$u_student_bg]).'</div>
          </div>

          <div class="form-group ">
            <label for="religion" class="col-sm-4">
              Religion
            </label>
            <div class="col-sm-7">'.stripslashes($category_list[$u_student_religion]).'</div>
          </div>
  <div class="form-group ">
          <label for="community" class="col-sm-4">
            Community
          </label>
          <div class="col-sm-7">'.stripslashes($category_list[$u_student_community]).'</div>
          </div>
  		<div class="form-group ">
          <label for="caste" class="col-sm-4">
            Caste
          </label>
          <div class="col-sm-7">
          '.stripslashes($u_student_caste).'
          </div>
          </div>




          </div>
          </div>
          </section>
          </div>

		 </div>
		 <div class="row">';



 ////////////////////////////////Personal 2 //////////////////////////////
        $form_data.='<div class="col-sm-6 student_container">
        <section class="panel">
        <header class="panel-heading">
        Personal 2
        </header>
          <div class="panel-body">
        <div class="form">

		<div class="form-group ">
        <label for="father_name" class="col-sm-5" id="father_name_label">
       Father\'s Name
        </label>
        <div class="col-sm-7">
		'.stripslashes($u_father_title)." ".stripslashes($u_father_name).'

        </div>
        </div>

		<div class="form-group ">
        <label for="father_name" class="col-sm-5" id="father_name_label">
       Mother\'s Name
        </label>
        <div class="col-sm-7">
		'.stripslashes($u_mother_title)." ".stripslashes($u_mother_name).'

        </div>
        </div>
        <div class="form-group ">
        <label for="mobile_1" class="col-sm-5">
           Mobile
        </label>
        <div class="col-sm-7">
         '.stripslashes($u_mobile_no).'
        </div>
        </div>

        <div class="form-group ">
        <label for="mobile_2" class="col-sm-5">
            Father\'s Mobile No.
        </label>
        <div class="col-sm-7">
        '.$u_father_mobile_1.'
        </div>
        </div><div class="form-group ">
        <label for="email_id" class="col-sm-5">
            Mother\'s Mobile No.
        </label>
        <div class="col-sm-7">
       '.$u_mother_mobile.'
        </div>
        </div>




        </div>
        </div>
        </section>
        </div>


        ';


        ////////////////////////////////Address  //////////////////////////////
           $form_data.='<div class="col-sm-6 student_container">
          <section class="panel">
          <header class="panel-heading">
          Permanent Address
          </header>
            <div class="panel-body">
          <div class="form">
          <div class="form-group ">
          <label for="door_no" class="col-sm-4">
              Door No.
          </label>
          <div class="col-sm-7">
            '.$u_door_no.'
          </div>
          </div>

          <div class="form-group ">
          <label for="street" class="col-sm-4">
              Street
          </label>
          <div class="col-sm-7">
            '.$u_street.'
          </div>
          </div>
          <div class="form-group ">
          <label for="post" class="col-sm-4">
            Post
          </label>
          <div class="col-sm-7">
         '.$u_post.'
          </div>
          </div>

          <div class="form-group ">
            <label for="taluk" class="col-sm-4">
              Taluk
            </label>
            <div class="col-sm-7">
              '.$u_taluk.'
          </div>
          </div>

          <div class="form-group ">
          <label for="district" class="col-sm-4">
            District
          </label>
          <div class="col-sm-7">
            '.$u_district.'
          </div>
          </div>

          <div class="form-group ">
          <label for="state" class="col-sm-4">
            State
          </label>
          <div class="col-sm-7"> '.$u_state.'</div>
          </div>

          <div class="form-group ">
          <label for="pincode" class="col-sm-4">
            Pincode
          </label>
          <div class="col-sm-7">
           '.$u_pincode.'
          </div>
          </div>

          </div>
          </div>
          </section>
          </div>

        </div>






';

echo $form_data;



 ?>
         </form>
           </div>


        <script>



        </script>

        </div>

      </div>
      </div>
      </div>
        <?PHP  echo $report ?>
         </div></div>
                </section>
          </div>
    </aside>

<?PHP echo $menu_details[3] ?>



  </section>
  <?PHP include('widget.php'); ?>
</div>
  <div id="print_container"></div>
</body>
</html>
