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
$menu_details=menu_widget("staff_profile.php");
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
$sql_search="SELECT * FROM staff_profile_tb WHERE del=1 AND id='$st_id' ";

$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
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
$door_no=$row_search['door_no'];
$street=$row_search['street'];
$post=$row_search['post'];
$taluk=$row_search['taluk'];
$district=$row_search['district'];
$state=$row_search['state'];
$country=$row_search['country'];
$pincode=$row_search['pincode'];
$t_class_type=$row_search['class_type'];
$t_subject_specialization=$row_search['subject_specialization'];
$class_type=explode(',',$t_class_type);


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
$s_RIT_council=$row_search['RIT_council'];
$s_address_proof=$row_search['address_proof'];
$s_address_proof_id=$row_search['address_proof_id'];
$s_identity_proof=$row_search['identity_proof'];
$s_identity_proof_id=$row_search['identity_proof_id'];


$s_pan_no=stripslashes($s_pan_no);
$s_reg_no=stripslashes($s_reg_no);
$s_RIT_council=stripslashes($s_RIT_council);
$s_address_proof=stripslashes($s_address_proof);
$s_address_proof_id=stripslashes($s_address_proof_id);
$s_identity_proof=stripslashes($s_identity_proof);
$s_identity_proof_id=stripslashes($s_identity_proof_id);



if($releaving_attachment!='')
$releaving_attachment_link="<a href='files/staff_documents/$releaving_attachment' target='_blank'>$releaving_attachment</a>";
if($s_reg_date!='' && $s_reg_date!='0000-00-00')
$s_reg_date=date('d-m-Y',strtotime($s_reg_date));
else
$s_reg_date='';
if($releaving_date!='' && $releaving_date!='0000-00-00')
$releaving_date=date('d-m-Y',strtotime($releaving_date));
else
$releaving_date='';

if($joined_date!='' && $joined_date!='0000-00-00')
$joined_date=date('d-m-Y',strtotime($joined_date));
else
$joined_date='';
$releaving_info=stripslashes($releaving_info);

$staff_id=stripslashes($staff_id);
$staff_name=stripslashes($staff_name);
$staff_photo=stripslashes($staff_photo);
if($staff_photo!='')
$staff_photo_link="<img src='files/staff_images/$staff_photo' width=98 height=119 />";
$staff_gender=stripslashes($staff_gender);
$staff_dob=stripslashes($staff_dob);
if($staff_dob!=''&& $staff_dob!='0000-00-00')
$staff_dob=date('d-m-Y',strtotime($staff_dob));
else
$staff_dob='';
$staff_bg=stripslashes($staff_bg);
$qualification =stripslashes($qualification);
$mobile_1=stripslashes($mobile_1);
$mobile_2=stripslashes($mobile_2);
$email_id=stripslashes($email_id);
$permanent_address=stripslashes($permanent_address);
$door_no=stripslashes($door_no);
$street=stripslashes($street);

$post=stripslashes($post);
$taluk=stripslashes($taluk);
$district=stripslashes($district);
$state=stripslashes($state);
$country=stripslashes($country);
$pincode=stripslashes($pincode);


$b_ac_no=stripslashes($b_ac_no);
$b_ac_name=stripslashes($b_ac_name);
$b_name=stripslashes($b_name);
$b_branch=stripslashes($b_branch);
$b_ifsc=stripslashes($b_ifsc);
$staff_caste=stripslashes($staff_caste);


$t_language_known=stripslashes($t_language_known);

$language_known=explode(',',$t_language_known);


/***********Staff Religion***************************/

              $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Religion"  AND del!=0 ORDER BY category_order ASC');
              while(($row_section=mysqli_fetch_array($sql_section))!=false)
             {
              $s_id=$row_section['id'];
              $category_name=$row_section['category_name'];
              $category_sname=$row_section['category_sname'];
            if($staff_religion==$s_id)
             $religion_details=stripslashes($category_name);
			 }



/***********Staff Community***************************/



              $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Community"  AND del!=0 ORDER BY category_order ASC');
              while(($row_section=mysqli_fetch_array($sql_section))!=false)
             {
              $s_id=$row_section['id'];
              $category_name=$row_section['category_name'];
              $category_sname=$row_section['category_sname'];
			   if($staff_community==$s_id)
              $community_details=stripslashes($category_name);

             }



/***********Job Type***************************/

if($job_type=='Part Time')
{
$job_type_details='<label>Part Time</label>';
}
else
{
$job_type_details='<label>Full Time</label>';
}
/*****************Category****************/
/*$job_cat_array=array("Administration","Office","Teaching","Non Teaching","Special Teaching","IT Department","Library","RIT Support","RIT Transport");*/
$job_category_details='';
		 $sql_dpt=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  edu_setup_tb WHERE category="Category"  AND del!=0 ORDER BY category_order ASC');
		 while(($row_dept=mysqli_fetch_array($sql_dpt))!=false)
		 {
$s_id=$row_dept['id'];
                                                                  $category_name=$row_dept['category_name'];

	 if($s_id==$job_category)
	 {
	 $job_category_details.=$category_name.' ';
	 }

	 }


/*****************Blood Group ****************/


            $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="BloodGroup"  AND del!=0 ORDER BY category_order ASC');
            while(($row_section=mysqli_fetch_array($sql_section))!=false)
           {
            $s_id=$row_section['id'];
            $category_name=$row_section['category_name'];
            $category_sname=$row_section['category_sname'];
          if($staff_bg==$s_id)
          $blood_group_details=stripslashes($category_name);

           }





 $staff_title=trim(strtolower($staff_title));

	         $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  edu_setup_tb WHERE category="Staff Name Title"  AND del!=0 ORDER BY category_order ASC');
			  $fchecked=' checked ';
            while(($row_section=mysqli_fetch_array($sql_section))!=false)
           {
            $s_id=$row_section['id'];
            $category_name=$row_section['category_name'];

			if(trim(strtolower($staff_title))==strtolower($category_name))
            $title_details='<label>'.stripslashes($category_name).'</label>';

            $fchecked='';
           }





 $class_type_detail='';
 $sql_c_academic='SELECT DISTINCT(course_name) FROM basic_setup_course_tb WHERE del=1 ORDER BY id ASC';
 $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
 while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
 {
 $r_class_type=$row_c_academic['course_name'];
 if(in_array($r_class_type,$class_type)==true)
 $class_type_detail.=''.$r_class_type.', ';

 }


	 $sql_desc="SELECT * FROM staff_designation_tb WHERE del=1 AND staff_id='$st_id' AND is_academic=1 ORDER BY id ASC LIMIT 0,1";
	 $result_desc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_desc);
	 $row_desc=mysqli_fetch_array($result_desc);
	 $e_department=$row_desc['department'];
	 $e_designation=$row_desc['designation'];



 $sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
 $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
 while(($row_section=mysqli_fetch_array($result_section))!=false)
 {
 $c_id=$row_section['id'];
 $category_name=$row_section['name'];
 $category_name=stripslashes($category_name);
 if($c_id==$e_department)
 $subject_specialization_detail=htmlentities($category_name,ENT_QUOTES);

 }



 if($e_department){
 $sql_section='SELECT * FROM  staff_desg_master WHERE d_id="'.$e_department.'"  AND del=1 ORDER BY d_order ASC';
 $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
 while(($row_section=mysqli_fetch_array($result_section))!=false)
 {
 $c_id=$row_section['id'];
 $category_name=$row_section['name'];
 $category_name=stripslashes($category_name);
 if( $c_id ==$e_designation)
 $designation_detail=htmlentities($category_name,ENT_QUOTES);

 }
 }







if((trim(strtolower($staff_gender))=='female') && (trim(strtolower($marital_status))=='married'))
{
$father_name_label="Spouse's Name";
}
else
{
$father_name_label="Father's Name";
}



$sql_section='SELECT * FROM  edu_setup_tb WHERE category="RIT Council"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
$c_id=$row_section['id'];
$category_name=$row_section['category_name'];
$category_sname=$row_section['category_sname'];
$category_name=stripslashes($category_name);
$category_sname=stripslashes($category_sname);
if( $c_id ==$s_RIT_council)
$RIT_council_detail=htmlentities($category_sname,ENT_QUOTES);

}




 $sql_section='SELECT * FROM  edu_setup_tb WHERE category="Address Proof"  AND del=1 ORDER BY category_order ASC';
 $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
 while(($row_section=mysqli_fetch_array($result_section))!=false)
 {
 $c_id=$row_section['id'];
 $category_name=$row_section['category_name'];
 $category_sname=$row_section['category_sname'];
 $category_name=stripslashes($category_name);
 $category_sname=stripslashes($category_sname);
 if( $c_id ==$s_address_proof)
 $address_proof_detail=htmlentities($category_sname,ENT_QUOTES);

 }

	 $sql_section='SELECT * FROM  edu_setup_tb WHERE category="Identity Proof"  AND del=1 ORDER BY category_order ASC';
	 $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	 while(($row_section=mysqli_fetch_array($result_section))!=false)
	 {
	 $c_id=$row_section['id'];
	 $category_name=$row_section['category_name'];
	 $category_sname=$row_section['category_sname'];
	 $category_name=stripslashes($category_name);
	 $category_sname=stripslashes($category_sname);
	 if( $c_id ==$s_identity_proof)
	 $identity_proof_detail=htmlentities($category_sname,ENT_QUOTES);

	 }






/////////////////////////FORM////////////////////////////////////////////
$form_data='
<div class="row">';
////////////////////////////////Staff Detials //////////////////////////////
$form_data.='<div class="col-sm-6 student_container">
        <section class="panel">
        <header class="panel-heading">
        Staff Details </header>
        <div class="panel-body">
        <div class="form">
        <div class="form-group ">
        <label for="staff_id" class="col-sm-4">
            Staff ID    </label>
        <div class="col-sm-7">  <span style="font-size:16px; font-weight:bold;">'.$staff_id.'</span>
          </div>
        </div>

       <div class="form-group ">
        <label for="staff_id" class="col-sm-4">
            Staff Name      </label>
        <div class="col-sm-7">  <span style="font-size:16px; font-weight:bold;">'.$title_details.' '.$staff_initial.' '.$staff_name.' </span>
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
       Job Details
        </header>
          <div class="panel-body">
        <div class="form">
        <div class="form-group ">
        <label  for="joined_date" class="col-sm-4">
           Date of Joining
        </label>
        <div class="col-sm-7">'.$joined_date.'</div>
        </div>

        <div class="form-group ">
        <label for="job_category" class="col-sm-4">
            Category
        </label>
        <div class="col-sm-7">'.$job_category_details.'</div>
        </div>
        <div class="form-group ">
        <label for="subject_specialization" class="col-sm-4">
        Department
        </label>
        <div class="col-sm-7">'.$subject_specialization_detail.'</div>
        </div>

        <div class="form-group ">
          <label for="designation" class="col-sm-4">
            Designation
          </label>
          <div class="col-sm-7" id="designation_span">'.$designation_detail.'</div>
        </div>

        <div class="form-group ">
        <label for="class_type" class="col-sm-4">
          Levels
        </label>
        <div class="col-sm-7">'.$class_type_detail.'</div>
        </div>

        <div class="form-group " style="display:none;">
        <label for="job_type" class="col-sm-4">
          Type
        </label>
        <div class="col-sm-7"> '.$job_type_details.'</div>
        </div>

        <div class="form-group "  style="display:none;">
        <label for="payroll_type" class="col-sm-4">
        Att. Type
        </label>
        <div class="col-sm-7">'.$payroll_type_detail.'</div>
        </div>



        </div>
        </div>
        </section>
        </div>

		 </div>
		 <div class="row">';


       ////////////////////////////////Personal Details 1//////////////////////////////
        $form_data.='<div class="col-sm-6 student_container">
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
        <div class="col-sm-7">'.$staff_gender.'
        </div>
        </div>

        <div class="form-group ">
        <label for="d_o_b" class="col-sm-4">
           DOB
        </label>
        <div class="col-sm-7">
         '.$staff_dob.'
        </div>
        </div>
        <div class="form-group ">
        <label for="blood_group" class="col-sm-4">
         Blood Group
        </label>
        <div class="col-sm-7">'.$blood_group_details.'</div>
        </div>

        <div class="form-group ">
          <label for="religion" class="col-sm-4">
            Religion
          </label>
          <div class="col-sm-7">'.$religion_details.'</div>
        </div>
<div class="form-group ">
        <label for="community" class="col-sm-4">
          Community
        </label>
        <div class="col-sm-7">'.$community_details.'</div>
        </div>
		<div class="form-group ">
        <label for="caste" class="col-sm-4">
          Caste
        </label>
        <div class="col-sm-7">
        '.$staff_caste.'
        </div>
        </div>

		<div class="form-group ">
        <label for="marital_status" class="col-sm-4">
        Marital Status
        </label>
        <div class="col-sm-7">
           '.$marital_status.'
        </div>
        </div>



        </div>
        </div>
        </section>
        </div>';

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
       '.$father_name_label.'
        </label>
        <div class="col-sm-7">
		'.$father_name.'

        </div>
        </div>
        <div class="form-group ">
        <label for="mobile_1" class="col-sm-5">
           Mobile1
        </label>
        <div class="col-sm-7">
         '.$mobile_1.'
        </div>
        </div>

        <div class="form-group ">
        <label for="mobile_2" class="col-sm-5">
            Mobile2
        </label>
        <div class="col-sm-7">
        '.$mobile_2.'
        </div>
        </div><div class="form-group ">
        <label for="email_id" class="col-sm-5">
           Email
        </label>
        <div class="col-sm-7">
       '.$email_id.'
        </div>
        </div>




        </div>
        </div>
        </section>
        </div>


        </div>
<div class="row">';

       ////////////////////////////////Identity Details //////////////////////////////
       $form_data.='  <div class="col-sm-6 student_container">
        <section class="panel">
        <header class="panel-heading">
       Identity Details
        </header>
          <div class="panel-body">
        <div class="form">
        <div class="form-group ">
        <label for="reg_no"  class="col-sm-5">
        Reg. No.
        </label>
        <div class="col-sm-7">
          '.$s_reg_no.'
        </div>
        </div>

        <div class="form-group ">
        <label for="reg_date" class="col-sm-5">
          Reg. Date
        </label>
        <div class="col-sm-7">
       '.$s_reg_date.'
        </div>
        </div>
        <div class="form-group ">
        <label for="RIT_council" class="col-sm-5">
      State RIT Council
        </label>
        <div class="col-sm-7">'.$RIT_council_detail.'</div>
        </div>

        <div class="form-group ">
        <label  for="address_proof" class="col-sm-5">
          Address Proof
        </label>
        <div class="col-sm-7">'.$address_proof_detail.'</div>
        </div>

        <div class="form-group ">
        <label for="address_proof_id" class="col-sm-5">
          Address Proof ID
        </label>
        <div class="col-sm-7">
         '.$s_address_proof_id.'
        </div>
        </div>

        <div class="form-group ">
        <label  for="identity_proof" class="col-sm-5">
         Identity Proof
        </label>
        <div class="col-sm-7">'.$identity_proof_detail.'</div>
        </div>

        <div class="form-group ">
        <label for="identity_proof_id" class="col-sm-5">
         Identity Proof ID
        </label>
        <div class="col-sm-7">
           '.$s_identity_proof_id.'
        </div>
        </div>

        </div>
        </div>
        </section>
        </div>';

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
            '.$door_no.'
          </div>
          </div>

          <div class="form-group ">
          <label for="street" class="col-sm-4">
              Street
          </label>
          <div class="col-sm-7">
            '.$street.'
          </div>
          </div>
          <div class="form-group ">
          <label for="post" class="col-sm-4">
            Post
          </label>
          <div class="col-sm-7">
         '.$post.'
          </div>
          </div>

          <div class="form-group ">
            <label for="taluk" class="col-sm-4">
              Taluk
            </label>
            <div class="col-sm-7">
              '.$taluk.'
          </div>
          </div>

          <div class="form-group ">
          <label for="district" class="col-sm-4">
            District
          </label>
          <div class="col-sm-7">
            '.$district.'
          </div>
          </div>

          <div class="form-group ">
          <label for="state" class="col-sm-4">
            State
          </label>
          <div class="col-sm-7"> '.$state.'</div>
          </div>

          <div class="form-group ">
          <label for="pincode" class="col-sm-4">
            Pincode
          </label>
          <div class="col-sm-7">
           '.$pincode.'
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
