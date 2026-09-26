<?PHP  
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}

include('widget.php');
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);//////////////Log////////////
//include_once('config.php');
//include_once('log.php');
//include_once('menu_widget.php');
date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_dt=date("Y-m-d H:i:s");
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
//$menu_details=menu_widget("stu_certificate_request.php");
$reg_no=$_SESSION['suclgusername_login'];
$session_id=$_SESSION['current_session'];
$sql_search="SELECT   A.course_id, C.course_name, A.first_graduate, A.admission_source,   A.scholar_ship, A.caste_scholar_ship, A.register_no,  A.academic_year, A.first_graduate,A.id,C.degree_name  FROM student_profile_tb AS A INNER JOIN basic_setup_course_tb AS C ON A.course_id=C.id  WHERE A.del=1 AND A.register_no='$reg_no' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00')  ";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
$row_search=mysqli_fetch_array($result_search);
$att_category=$row_search[0];
$att_course_type=$row_search[1];
$att_first_graduate=$row_search[2];
$admission_source=$row_search[3];
$scholar_ship=$row_search[4];
$caste_scholar_ship=($f_row_stu[8]==1?'firstgraduate':$f_row_stu[5]); 
$register_no=$row_search[6];
$admission_year=$row_search[7];
$st_id=$row_search[9];
$degree_name=$row_search[10];

// echo $sql_search;
// print_r($row_search);

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year']; 
$ac_year=$academic_year_array[$att_course_type]['regular'];
$ac_year_string=" AND academic_year='$ac_year' AND academic_batch='regular' ";
if($att_course_type=='U.G'){
    $ac_year_string=" AND ((academic_year='$ac_year' AND academic_batch='regular') OR (academic_year='".$academic_year_array[$att_course_type]['additional']."' AND academic_batch='additional'))"; 
}

 

$sql_subc="SELECT * FROM  student_academic_tb WHERE  del=1 AND s_id='$st_id' AND course_id='$att_category' $ac_year_string ORDER BY academic_year DESC, academic_batch DESC"; 
$result_subc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_subc);
$row_subc=mysqli_fetch_array($result_subc);
$r_current_year=$row_subc['current_year'];
$r_academic_year=$row_subc['academic_year'];
$r_academic_type=$row_subc['academic_batch'];


	$rtypes_srch='';
	  
	if($scholar_ship==1 && $caste_scholar_ship)
	{ 
		$rtypes_srch.=" AND (A.fee_caste='' OR 
		(A.fee_include!='except' AND ( A.fee_caste='".$caste_scholar_ship."' OR  A.fee_caste LIKE '".$caste_scholar_ship.",%' OR  A.fee_caste LIKE '%,".$caste_scholar_ship."' OR A.fee_caste LIKE '%,".$caste_scholar_ship.",%' ) )  OR 
		(A.fee_include='except' AND  A.fee_caste!='".$caste_scholar_ship."' AND  A.fee_caste NOT LIKE '".$caste_scholar_ship.",%' AND  A.fee_caste NOT LIKE '%,".$caste_scholar_ship."' AND A.fee_caste NOT LIKE '%,".$caste_scholar_ship.",%'   ) 
		)";
	}
	else
	{ 
		$rtypes_srch.=" AND (A.fee_caste='' OR (A.fee_include='except' AND A.fee_caste!='' ) )";
	}  
	
		$rtypes_srch.=" AND ( A.academic_type='".$r_academic_type."' OR  A.academic_type LIKE '".$r_academic_type.",%' OR  A.academic_type LIKE '%,".$r_academic_type."' OR A.academic_type LIKE '%,".$r_academic_type.",%' ) ";
		
	//////////////////////Get Fee List////////////////////////////////////
	$sql_fee="SELECT  A.id, A.fee_amount,  B.fee_name, B.id  from fee_name_master AS A INNER JOIN fee_label_master AS B ON A.fee_name=B.id  WHERE A.del=1 AND A.course_id='$att_category'  AND A.admission_year='$admission_year'  AND (A.fee_for='$admission_source' OR A.fee_for='') AND A.class_year>='$r_current_year' AND A.fee_amount>0 $rtypes_srch AND B.del=1 AND (B.fee_name LIKE 'Tution%' OR B.fee_name LIKE 'Tuition%') ";	 
    $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
    $rows_fee=mysqli_fetch_array($result_fee); 
    $a_fee_amount=$rows_fee[1]+0; 
    $f_name=$rows_fee[3];
     
    $paid_amount=0;
    $sql_fee_check=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT SUM(fee_amount) FROM student_fee WHERE register_no='$register_no' AND course_id='$att_category' AND admission_year='$admission_year' AND academic_year='$r_academic_year' AND class_year='$r_current_year' AND  del=1 AND fee_name='$f_name' "));
    $paid_amount+=$sql_fee_check[0];
    
    $sql_fee_check1=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT s_amount FROM student_fee_dme WHERE del=1 AND course_id='$att_category' AND academic_year='$r_academic_year' AND academic_batch='$r_academic_type' AND current_year='$r_current_year' AND s_id='$st_id' ")); 
    if($sql_fee_check[0]>0 && $r_current_year==1 && $r_academic_type='regular') 
    $paid_amount+=$sql_fee_check1[0];   
 	
   $sql_fee_check2=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT s_amount FROM student_fee_scholarship WHERE del=1 AND course_id='$att_category' AND academic_year='$r_academic_year' AND academic_batch='$r_academic_type' AND current_year='$r_current_year' AND s_id='$st_id' ")); 
 	$paid_amount+=$sql_fee_check2[0]; 
 	
    $allow_it_certificate=1;
    if($paid_amount==0)//if($a_fee_amount>$paid_amount)  request from prabhu. Display full amount if student pay partial amount 
    $allow_it_certificate=0; 
    	 
  
    
 	
 	
    


 
$is_hostel=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM student_hostel_tb where del =1 AND s_id='$st_id'  AND (to_month>=DATE(NOW()) OR to_month='0000-00-00') "));

$cert_degree_base='';
if($degree_name=='BDS')
{
   $cert_degree_base=' AND id!=7' ;
}
if($degree_name=='MDS')
{
   $cert_degree_base=' AND id!=5' ;
}
// echo $degree_name;
$sql_section='SELECT * FROM cer_category_tb WHERE  del=1 '.$cert_degree_base.'  ORDER BY c_order ASC';
// echo $sql_section;
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
$final_certificate_category='';
$final_certificate_subcategory='';
$counter=0;
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
 $dept_id=$row_section['id'];
 $category_name=$row_section['name'];
 $category_name=stripslashes($category_name);

 $sql_subc="SELECT * FROM  cer_subcategory_tb WHERE  del=1 AND c_id='$dept_id' ORDER BY c_order ASC";
 $result_subc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_subc);
 if((mysqli_num_rows($result_subc))>0)
 {

 $final_subcategory_temp='';
 $final_subcategory_temp1='';
 $scounter=0;
 while(($row_subc=mysqli_fetch_array($result_subc))!=false)
 {
   $r_certificate_name=$row_subc['name'];
   $r_id=$row_subc['id'];
   $c_format=$row_subc['c_format'];
   $r_certificate_name=stripslashes($r_certificate_name);
   
if($c_format=='photocopy')
{
    $final_subcategory_temp.='<span style="display:none;"><input type="radio" name="subcategory_'.$dept_id.'" id="scategory'.$counter.'_'.$scounter.'" value="'.$r_id.'" onclick="getCategory(1)" checked > <label  for="scategory'.$counter.'_'.$scounter.'">'.$r_certificate_name.'</label></span>';
    $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Attachment"  AND del!=0 ORDER BY category_order ASC'); 
    $pc_count=0;
    while(($row_section=mysqli_fetch_array($sql_section))!=false)
    {
     $a_id=$row_section['id'];
     $scategory_name=$row_section['category_name']; 
     
      $final_subcategory_temp1.='<div  class="copt col-xs-6"><input type="checkbox" name="pc_list[]" id="scategory'.$pc_count.'" value="'.$a_id.'" onclick="scategory'.$counter.'_'.$scounter.'.checked=true; getCategory(3);" > <label  for="scategory'.$pc_count.'">'.stripslashes($scategory_name).'</label></div>';
      $pc_count++;
    
    }
}
else
{ 
   if((($c_format=='firstgraduate' && $att_first_graduate==1) || $c_format!='firstgraduate') && (($c_format=='bonafidehosteller' && $is_hostel>0) || $c_format!='bonafidehosteller') && (($c_format=='it' && $allow_it_certificate==1) || $c_format!='it'))
   {
     $final_subcategory_temp.='<input type="radio" name="subcategory_'.$dept_id.'" id="scategory'.$counter.'_'.$scounter.'" value="'.$r_id.'" onclick="getCategory(1)" > <label  for="scategory'.$counter.'_'.$scounter.'">'.$r_certificate_name.'</label><br>';
     $scounter++;
   }
}
 }
if($final_subcategory_temp){
  $final_certificate_category.='<input type="radio" name="category" id="category'.$counter.'" value="'.$dept_id.'" onclick="getCategory(0)" > <label  for="category'.$counter.'">'.$category_name.'</label>';
 $final_certificate_subcategory.='
 <div class="form-group subcat_list" id="catcon_'.$dept_id.'">
<label class="control-label col-xs-12">Certificate For</label>
 <div  class="ropt col-xs-12">'.$final_subcategory_temp.'</div>
 <div  class="col-xs-12">'.$final_subcategory_temp1.'</div></div>';
 $counter++;
 }
 }
}


?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <?PHP    echo $basic_style_details_array['basic']; ?>
   <?PHP  echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker']; ?> 
<!--<link rel="stylesheet" type="text/css" href="assets/bootstrap-datepicker/css/datepicker.css" media="screen"/>-->
<!--<script type="text/javascript" src="assets/bootstrap-datepicker/js/bootstrap-datepicker.js"></script>-->
<!--<link rel="stylesheet" type="text/css" href="css/receipt.css?v=3" media="print"/>-->

<script type="text/javascript" src="stu_certificate_request.js?v=5"></script>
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
.ropt, .copt{ padding-bottom:10px;}
.ropt label, .copt label {
 display: inline-block;
 cursor: pointer;
 position: relative;
 padding-left: 35px;
 margin-right: 25px;
 font-size: 21px;
 font-weight:normal;
 color: #999;
}
.copt label { font-size: 18px; }
.ropt input[type=radio], .copt input[type=checkbox] {display: none;}
.ropt label:before, .copt label:before {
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
 top: 0;
}
.ropt label:before { border-radius: 12px;}
.ropt input[type=radio]:checked + label:before {
	 content: "\2022";
	 color: #f0f0f3;
	 font-size: 40px;
	 text-align: center;
	 line-height: 24px;
}

.copt label:before { border-radius: 0px;}
.copt input[type=checkbox]:checked + label:before {
	content: "\2714";
	color: #f0f0f3;
	font-size: 30px;
	text-align: center;
	line-height: 25px; 
}

#msession{ float:left; }
.subcat_list, #submit_ref{ display:none;}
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
             $row_stu=mysqli_fetch_array($result_search);
             $u_sid=$row_stu['id'];
             $u_admission_no=$row_stu['admission_no'];
             $u_course_id=$row_stu['course_id'];
             $u_uregister_no=$row_stu['uregister_no'];
             $u_register_no=$row_stu['register_no'];
             $u_student_name=$row_stu['student_name'];
             $u_student_initial=$row_stu['student_initial'];
			 
			 
			
			


             


             ?>


      <div class="col-xs-12">
    <section class="panel"><div class="col-xs-12">
   <div class="panel-body">
      <div class="form form-horizontal tasi-form">
      <div class="form-group ">
      <div class="row">

      <div class="col-xs-10 nopadding">
         <div class="col-xs-12" id="request_form" >
           <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
<h4><?PHP echo $menu_details[0] ?></h4>

             <div class="form-group ">
           <div class="ropt col-xs-12">
           <?PHP echo $final_certificate_category ?>
           </div>
         </div>
         <?PHP echo $final_certificate_subcategory ?>



           <div id="leavetype_ref">


             </div>
                    <div class="col-xs-12" id="req_emsg"></div>
         <div class="form-group " id="submit_ref">
         <div class="col-xs-12">
           <button class="btn btn-danger btn-lg btn-block" onclick="getCategory(2)" name="Submit" type="button" value="Save">Submit</button>
         </div>
       </div>

         </form>
           </div>
           <div class="col-xs-12" ><button class="btn btn-info btn-lg btn-block" id="print_btn" onclick="print_receipt(1)" name="Submit" type="button" value="Print" style="display:none;">Print Receipt</button></div>



        </div>

      </div>
      </div>
      </div>
        <?PHP  echo $report ?>
         </div></div>
                </section></div>

    
<?PHP echo $menu_details[3] ?>
</section>
  <!--<?PHP include('widget.php'); ?>-->
</div>
  <div id="print_container"></div>
</body>
</html>
