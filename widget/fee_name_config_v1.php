<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['delete']=='Confirm')
  {
  $confirm=$_POST['confirm'];
  $sql_query='UPDATE fee_name_master_042022 SET
  	del= "0",
  	updated_dt= "'.$a_user_dt.'",
  	updated_ip= "'.$a_user_ip.'",
  	updated_by= "'.$a_username.'"
  	where id = "'.$confirm.'"';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  if($result)
  {
  $report='<div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are deleted...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Delete','Successful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
  else
  {
  $report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Delete','Unsuccessful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
  }
  else if($_POST['Submit']=='Update')
  {
    $course_id=$_POST['c_id'];
    $admission_year=$_POST['admission_year'];
    $c_year=$_POST['c_year'];
    $a_fee_type=$_POST['a_fee_type'];
    $a_hostel_type=$_POST['a_hostel_type'];
    $a_fee_name=$_POST['a_fee_name'];
    $a_amount=$_POST['a_amount'];
    $a_fee_for=$_POST['a_fee_for'];
    $a_id=$_POST['a_id'];
    $a_bank_id=$_POST['a_bank_id'];
    $c_count=$_POST['c_count'];
    $a_fee_order=$_POST['a_fee_order']; 
    $a_fee_scholarship=$_POST['a_fee_scholarship']; 
 
 

    $course_id_ref=$course_id;
    $admission_year_ref=$admission_year;

    if($course_id && $admission_year_ref)
    {
    for($i=0;$i<sizeof($a_fee_name);$i++)
    {
    $a_fee_name[$i]=addslashes($a_fee_name[$i]);
    $a_amount[$i]=addslashes($a_amount[$i]);
    $a_fee_type[$i]=addslashes($a_fee_type[$i]);
    $a_hostel_type[$i]=addslashes($a_hostel_type[$i]);
    $c_year[$i]=addslashes($c_year[$i]);
    $a_fee_for[$i]=addslashes($a_fee_for[$i]);
    $a_bank_id[$i]=addslashes($a_bank_id[$i]);
    $a_fee_order[$i]=addslashes($a_fee_order[$i]);
    $a_fee_scholarship[$i]=addslashes($a_fee_scholarship[$i]);
	  
	
	$yrid=$c_year[$i].'_'.$c_count[$i];
	$caste_tmp='fee_caste_'.$yrid;
	$finc_tmp='fee_include_'.$yrid; 
	$fact_tmp='fee_actype_'.$yrid; 
	
	
	$fee_include=addslashes($_POST[$finc_tmp]);
	$fee_caste=addslashes(implode(',',$_POST[$caste_tmp])); 
	$a_fee_actype=addslashes(implode(',',$_POST[$fact_tmp])); 


    if($a_id[$i]=='')
    {
    if($a_amount[$i]  && $a_fee_name[$i])
    {
     $sql_update="INSERT INTO fee_name_master_042022 (hostel_type, fee_type, fee_for, fee_name, fee_amount,   course_id, admission_year, class_year, fee_include, fee_caste, fee_bank, fee_order, academic_type, fee_scholarship, created_dt ,created_ip ,created_by ) VALUES ('$a_hostel_type[$i]', '$a_fee_type[$i]', '$a_fee_for[$i]', '$a_fee_name[$i]', '$a_amount[$i]',  '$course_id_ref', '$admission_year_ref', '$c_year[$i]', '$fee_include', '$fee_caste',  '$a_bank_id[$i]', '$a_fee_order[$i]', '$a_fee_actype',  '$a_fee_scholarship[$i]',  '$a_user_dt', '$a_user_ip', '$a_username');";
     $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_update);
    }
    }
    else if($a_id[$i])
    {
      $sql_update="UPDATE fee_name_master_042022 SET
      fee_type='$a_fee_type[$i]',
      hostel_type='$a_hostel_type[$i]',
      fee_for='$a_fee_for[$i]',
      fee_name='$a_fee_name[$i]',
      fee_amount='$a_amount[$i]',
      class_year='$c_year[$i]',
	  fee_include='$fee_include',
	  fee_caste='$fee_caste',
	  fee_bank='$a_bank_id[$i]',
	  fee_order='$a_fee_order[$i]',
	  academic_type='$a_fee_actype', 
	  fee_scholarship='$a_fee_scholarship[$i]',
      updated_dt='$a_user_dt',
      updated_ip='$a_user_ip',
      updated_by='$a_username'
      WHERE id='$a_id[$i]'";
      $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_update);
    }

    }
    if($result)
      {
       ////////////Update Log///////////////
      $log_object=array($url_ref,'Update','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
      insert_log($log_object);
      $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are Updated...</div>';
      }else {
      ////////////Update Log///////////////
      $log_object=array($url_ref,'Update','Unsuccessful',$id,$a_user_dt,$a_user_ip,$a_user_os,$ad_username);
      insert_log($log_object);


      $report = "<div id='bottom_error_message'><p class='wrong'>Username Already Exist...</p></div>";
      	$report_top = "<p class='top_wrong'>Username Already Exist...</p>";

      }
    }


  }
}

$search_course_id_ref=$_POST['course_id'];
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
$ug1=$row_c_academic['ug_academic_year'];
$ug2=$row_c_academic['uga_academic_year'];
$academic_year_array['U.G']=($ug1>$ug2?$ug1:$ug2);
$academic_year_array['P.G']=$row_c_academic['pg_academic_year'];

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down'].$basic_style_details_array['date_picker']; ?>
	<style> .dorder{ width:50px; } </style>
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

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

            <div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
            <div class="modal-dialog">
            <div class="modal-content">
            <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
            <h4 class="modal-title">Confirm</h4>
            </div>
            <div class="modal-body">

            Are you sure to delete...

            </div>
            <div class="modal-footer">
            <button data-dismiss="modal" class="btn btn-default" type="button">Close</button>
            <input type="hidden" id="confirm" name="confirm" value=""/>
            <button class="btn btn-warning" type="submit" value="Confirm" name="delete" >Confirm</button>
            </div>
            </div>
            </div>
            </div>

          <div class="form-group ">
              <label for="course_name" class="control-label col-sm-2">Batch <span class="text-danger" >*</span></label>
              <div class="col-sm-3">
                <select name="course_id" id="course_id" class="form-control" onchange="this.form.submit()" >
                <option value="">--Select--</option>
                <?PHP
$ref_total_years=0;
$sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 ORDER BY c_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
$c_id=$row_section['id'];
$ref_course_name=$row_section['course_name'];
$full_part_time=$row_section['full_part_time'];
$degree_name=$row_section['degree_name'];
$department_name=$row_section['department_name'];
$course_duration=$row_section['course_duration'];
$total_semester=$row_section['total_semester'];
$degree_name=stripslashes($degree_name);
$course_duration=stripslashes($course_duration);
$department_name=stripslashes($department_name);
$full_part_time=stripslashes($full_part_time);

if(trim($department_name)!='' && trim($department_name)!='-')
$department_name=' - '.$department_name;
else
$department_name='';

$academic_year_ref=$academic_year_array[$ref_course_name];
echo '<optgroup label="'.$ref_course_name.' | '.$degree_name.$department_name.'">';
$a_year_temp1=explode('-',$academic_year_ref);
  $a_year_1=$a_year_temp1[0];
$a_year_2=$a_year_temp1[0]-$course_duration;

if(mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  DISTINCT(academic_year) FROM student_profile_tb WHERE del=1 AND course_id='$c_id' AND academic_year='$academic_year_ref'"))==0)
{
$admission_year=$academic_year_ref;
if($search_course_id_ref==$c_id.'___'.$admission_year)
{
echo '<option value="'.$c_id.'___'.$admission_year.'" title="'.$total_semester.'" selected="selected" >'.$degree_name.$department_name.$section_name.' | '.$admission_year.'</option>';
$ref_total_years=$course_duration;
}
else
{
echo '<option value="'.$c_id.'___'.$admission_year.'" title="'.$total_semester.'" >'.$degree_name.$department_name.$section_name.' | '.$admission_year.'</option>';
}
}

$sql_ac="SELECT  DISTINCT(academic_year) FROM student_profile_tb WHERE del=1 AND course_id='$c_id' ORDER BY academic_year DESC";
$result_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_ac);
while(($row_ac=mysqli_fetch_array($result_ac))!=false)
{
$admission_year=$row_ac[0];
  if($search_course_id_ref==$c_id.'___'.$admission_year)
{
echo '<option value="'.$c_id.'___'.$admission_year.'" title="'.$total_semester.'" selected="selected" >'.$degree_name.$department_name.$section_name.' | '.$admission_year.'</option>';
$ref_total_years=$course_duration;
}
else
{
echo '<option value="'.$c_id.'___'.$admission_year.'" title="'.$total_semester.'" >'.$degree_name.$department_name.$section_name.' | '.$admission_year.'</option>';
}
}
echo '</optgroup>';
}
?>
                </select>
              </div>
          </div>
    <?PHP

    if($search_course_id_ref)
    {
      $course_temp=explode('___',$search_course_id_ref);
      $course_id=$course_temp[0];
      $academic_year=$course_temp[1];

    ?>
<?PHP
if($course_id && $academic_year && $ref_total_years)
{
$fee_type_details=array();
$fee_type_str1='<select name="a_fee_type[]" id="a_fee_type[]" class="form-control">';
$sql="SELECT * from fee_type_master WHERE del=1  ORDER BY fee_order ASC";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
while(($rows=mysqli_fetch_array($result))!=false)
{
$id=$rows['id'];
$fee_id=$rows['fee_id'];
$fee_type=$rows['fee_type'];
$fee_order=$rows['fee_order'];
$fee_type_details[$id]=stripslashes($fee_type);
$fee_type_str1.='<option value="'.$id.'" >'.stripslashes($fee_type).'</option>';
}
$fee_type_str1.='</select>';

$hostel_type_details=array();
$hostel_type_str1='<select name="a_hostel_type[]" id="a_hostel_type[]" class="form-control"><option value="" >--Select--</option>';
$sql="SELECT * FROM  master_setup WHERE category='Hostel Type'  AND del!=0 ORDER BY category_order ASC";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
while(($rows=mysqli_fetch_array($result))!=false)
{
$id=$rows['id'];
$hostel_type=$rows['category_name'];
$hostel_type_details[$id]=stripslashes($hostel_type);
$hostel_type_str1.='<option value="'.$id.'" >'.stripslashes($hostel_type).'</option>';
}
$hostel_type_str1.='</select>';


$fee_bank_details=array();
$fee_bank_str1='<select name="a_bank_id[]" id="a_bank_id[]" class="form-control"><option value="" >--Select--</option>';
$sql="SELECT * from fee_bank_master WHERE del=1  ORDER BY bank_id ASC";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
while(($rows=mysqli_fetch_array($result))!=false)
{
$id=$rows['id'];
$bank_id=$rows['bank_id'];
$bank_name=$rows['bank_name']; 
$fee_bank_details[$id]=stripslashes($bank_name);
$fee_bank_str1.='<option value="'.$id.'" >'.stripslashes($bank_name).'</option>';
}
$fee_bank_str1.='</select>';
//'bc' => 'BC', 'mbc' => 'MBC', , 'gov_schl' => 'GQ Spl %', 'acmec_tst' => 'ACMEC Trust'
$fee_caste_details=array('scst' => 'SC/ST', 'sca' => 'SCA', 'firstgraduate' => 'First Graduate');
$fee_caste_str1=''; 
foreach($fee_caste_details as $caste_id => $caste_label)
{ 
$fee_caste_str1.='<option value="'.$caste_id.'" >'.stripslashes($caste_label).'</option>';
} 

$fee_academic_type_details=array('Regular' => 'Regular', 'Additional' => 'Additional', 'Break' => 'Break');
$fee_academic_type_str1=''; 
foreach($fee_academic_type_details as $act_id => $act_label)
{ 
$fee_academic_type_str1.='<option value="'.$act_id.'" >'.stripslashes($act_label).'</option>';
}  
  

$fee_for_details=array();
$fee_for_str1='<select name="a_fee_for[]" id="a_fee_for[]" class="form-control"><option value="" >All</option>';
$sql="SELECT * FROM  master_setup WHERE category='Quota'  AND del!=0 ORDER BY category_order ASC";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
while(($rows=mysqli_fetch_array($result))!=false)
{
$id=$rows['id'];
$category_name=$rows['category_name'];
$fee_for_details[$id]=stripslashes($category_name);
$fee_for_str1.='<option value="'.$id.'" >'.stripslashes($category_name).'</option>';
}
$fee_for_str1.='</select>';


$fee_name_details=array();
$fee_scholar_array=array(); 
$fee_name_str1='';
$sql="SELECT * FROM  fee_label_master WHERE  del=1 ORDER BY fee_order ASC";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
while(($rows=mysqli_fetch_array($result))!=false)
{
$id=$rows['id'];
$category_name=$rows['fee_name'];
$is_scholar=$rows['is_scholar'];
$fee_name_details[$id]=stripslashes($category_name);
if($is_scholar==1){  $fee_scholar_array[]=$id; }
$fee_name_str1.='<option value="'.$id.'" >'.stripslashes($category_name).'</option>';
} 




$ref_fee_header='';
$ref_fee_body='';

$fee_name_array=array();
$final_fee_name_list='
<input name="c_id" type="hidden" class="form-control" id="c_id"  value="'.$course_id.'" />
<input name="admission_year" type="hidden" class="form-control" id="admission_year"  value="'.$academic_year.'" />';

for($y=0;$y<$ref_total_years;$y++)
{
  $current_year=$y+1;

  $ss='';
  if($ref_fee_header=='')
  {
  $ref_fee_header='<li class="active"><a data-toggle="tab" href="#tab-'.$current_year.'">'.$current_year.' Year</a></li>';
  $ss=' active';
  }
  else
  $ref_fee_header.='<li><a data-toggle="tab" href="#tab-'.$current_year.'">'.$current_year.' Year</a></li>';


$ref_fee_body.='
<div id="tab-'.$current_year.'" class="tab-pane'.$ss.'">
<br><h4>'.$current_year.' Year</h4>
<table width="100%" border="0" cellspacing="0" cellpadding="2" class="table table-bordered" id="a_mySampleTable_'.$current_year.'" class="data_table" style="border: solid 1px #CCCCCC;"><tr bgcolor="#CCCCCC">
<td width="3%" nowrap="nowrap" > D.Order</td>
<td width="10%" nowrap="nowrap" > Type </td>
<td width="10%" nowrap="nowrap"> Bank </td>
<td width="10%" nowrap="nowrap" > Admission </td>
<td width="10%" nowrap="nowrap" > Academic Type </td>
<td width="10%" nowrap="nowrap" > Hostel Type </td>
<td width="3%" nowrap="nowrap" > Except </td>
<td width="10%" > Scholarship Community </td> 
<td width="10%" nowrap="nowrap" > Name </td>
<td width="10%" nowrap="nowrap"> Amount</td> 
<td width="10%" nowrap="nowrap"> Scholarship</td> 
<td width="4%" nowrap="nowrap" > </td> </tr>';

$sql="SELECT * from fee_name_master_042022 WHERE del=1 AND course_id='$course_id'  AND admission_year='$academic_year' AND class_year='$current_year' ORDER BY fee_order ASC";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
if(mysqli_num_rows($result)>0)
{
$ccount=0;
while(($rows=mysqli_fetch_array($result))!=false)
{
$id=$rows['id'];
$fee_name=$rows['fee_name'];
$fee_amount=$rows['fee_amount'];
$fee_type=$rows['fee_type'];
$hostel_type=$rows['hostel_type'];
$fee_for=$rows['fee_for'];
$fee_caste=$rows['fee_caste'];
$fee_bank=$rows['fee_bank'];
$fee_include=$rows['fee_include'];
$fee_order=$rows['fee_order'];

$fee_academic_type=$rows['academic_type']; 
$fee_scholarship=$rows['fee_scholarship']; 

$fee_name=stripslashes($fee_name);
$fee_caste_list=explode(',',$fee_caste);
$fee_academic_type_list=explode(',',$fee_academic_type);
$fee_caste_str='';
$fee_caste_label='';

 

foreach($fee_caste_details as $caste_id => $caste_label)
{
if(in_array($caste_id,$fee_caste_list)==true)
{ 
$fee_caste_label.=$caste_label.', ';
$fee_caste_str.='<option value="'.$caste_id.'" selected >'.$caste_label.'</option>';	
}
else
$fee_caste_str.='<option value="'.$caste_id.'" >'.$caste_label.'</option>';
}

$rcount_check=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id from student_fee_tb WHERE del=1 AND fee_id='$id'"));
if($rcount_check==0)
{

$fee_type_str='<select name="a_fee_type[]" id="a_fee_type[]" class="form-control">';
foreach($fee_type_details as $cid => $cname)
{
if($fee_type==$cid)
$fee_type_str.='<option value="'.$cid.'" selected >'.$cname.'</option>';
else
$fee_type_str.='<option value="'.$cid.'" >'.$cname.'</option>';
}
$fee_type_str.='</select>';


$hostel_type_str='<select name="a_hostel_type[]" id="a_hostel_type[]" class="form-control"><option value="" >--Select--</option>';
foreach($hostel_type_details as $cid => $cname)
{
if($hostel_type==$cid)
$hostel_type_str.='<option value="'.$cid.'" selected >'.$cname.'</option>';
else
$hostel_type_str.='<option value="'.$cid.'" >'.$cname.'</option>';
}
$hostel_type_str.='</select>';

$fee_for_str='<select name="a_fee_for[]" id="a_fee_for[]" class="form-control"><option value="" >All</option>';
foreach($fee_for_details as $cid => $cname)
{
if($fee_for==$cid)
$fee_for_str.='<option value="'.$cid.'" selected >'.$cname.'</option>';
else
$fee_for_str.='<option value="'.$cid.'" >'.$cname.'</option>';
}
$fee_for_str.='</select>';

$bank_type_str='<select name="a_bank_id[]" id="a_bank_id[]" class="form-control"><option value="" >--Select--</option>';
foreach($fee_bank_details as $cid => $cname)
{
if($fee_bank==$cid)
$bank_type_str.='<option value="'.$cid.'" selected >'.$cname.'</option>';
else
$bank_type_str.='<option value="'.$cid.'" >'.$cname.'</option>';
}
$bank_type_str.='</select>';

$fee_academic_type_str=''; 
foreach($fee_academic_type_details as $act_id => $act_label)
{ 
if(in_array($act_id,$fee_academic_type_list)==true)
$fee_academic_type_str.='<option value="'.$act_id.'" selected >'.$act_label.'</option>';
else
$fee_academic_type_str.='<option value="'.$act_id.'" >'.$act_label.'</option>';
} 

$scholarship_style='readonly="true"';
$fee_name_str='<select name="a_fee_name[]" id="a_fee_name[]" class="form-control" onchange="checkFeeScholar('.$ccount.')"><option value="" >--Select--</option>';
foreach($fee_name_details as $cid => $cname)
{
if($fee_name==$cid){
    if(in_array($cid,$fee_scholar_array)==true)
    $scholarship_style='';
    $fee_name_str.='<option value="'.$cid.'" selected >'.$cname.'</option>';
}
else
$fee_name_str.='<option value="'.$cid.'" >'.$cname.'</option>';
}
$fee_name_str.='</select>';


$c1='';
if($fee_include=='except') $c1=' checked '; 


$ref_fee_body.='<tr height="30">
<td ><input name="a_fee_order[]" type="text" class="form-control dorder" id="a_fee_order[]"  maxlength="3" value="'.$fee_order.'" /></td>
<td >'.$fee_type_str.'</td>
<td >'.$bank_type_str.'</td>
<td >'.$fee_for_str.'</td>
<td ><select name="fee_actype_'.$current_year.'_'.$ccount.'[]" id="fee_actype_'.$current_year.'_'.$ccount.'" class="form-control multiple_check" multiple>'.$fee_academic_type_str.'</select></td>
<td >'.$hostel_type_str.'</td>
<td nowrap>
<label><input type="checkbox" name="fee_include_'.$current_year.'_'.$ccount.'"  value="except" '.$c1.'> </label> 
</td> 
<td  ><select name="fee_caste_'.$current_year.'_'.$ccount.'[]" id="fee_caste_'.$current_year.'_'.$ccount.'" class="form-control multiple_check" multiple>'.$fee_caste_str.'</select></td> 
<td >'.$fee_name_str.'</td>
<td ><input name="a_amount[]" type="text" class="form-control" id="a_amount[]" size="10" maxlength="70" value="'.$fee_amount.'" />
<input name="c_year[]" type="hidden" class="form-control" id="c_year[]"  value="'.$current_year.'" />
<input name="c_count[]" type="hidden" class="form-control" id="c_count[]"  value="'.$ccount.'" />
<input name="a_id[]" type="hidden" class="form-control" id="a_id[]"  value="'.$id.'" /></td>
 <td ><input name="a_fee_scholarship[]" type="text" class="form-control" id="a_fee_scholarship[]" size="10" maxlength="70" value="'.$fee_scholarship.'" '.$scholarship_style.'/></td>

<td ><a class="btn btn-sm btn-danger padding_8" title="Trash"  data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$id.'\'"><i class="icon-trash " ></i></a> </td>
</tr>';
$ccount++;

 
}
else
{
$ref_fee_body.='<tr height="30">
<td >'.$fee_order.'</td>
<td >'.$fee_type_details[$fee_type].'</td>
<td >'.$fee_bank_details[$fee_bank].'</td>
<td >'.$fee_for_details[$fee_for].'</td>
<td >'.$fee_academic_type.'</td> 
<td >'.$hostel_type_details[$hostel_type].'</td> 
<td >'.substr($fee_caste_label,0,-2).'</td>
<td >'.$fee_name_details[$fee_name].'</td>
<td >'.$fee_amount.'</td> 
<td >'.$fee_scholarship.'</td> 
<td ></td>
</tr>';
}

}
}
else
{


$ref_fee_body.='<tr height="30">
<td ><input name="a_fee_order[]" type="text" class="form-control dorder" id="a_fee_order[]"  maxlength="3" value="1" /></td>
<td>'.$fee_type_str1.'</td>
<td>'.$fee_bank_str1.'</td>
<td>'.$fee_for_str1.'</td>
<td ><select name="fee_actype_'.$current_year.'_0[]" id="fee_actype_'.$current_year.'_0" class="form-control multiple_check" multiple>'.$fee_academic_type_str1.'</select></td>
<td>'.$hostel_type_str1.'</td>
<td nowrap> 
<label><input type="checkbox" name="fee_include_'.$current_year.'_0"  value="except"> </label>
</td> 
<td><select name="fee_caste_'.$current_year.'_0[]" id="fee_caste_'.$current_year.'_0" class="form-control multiple_check" multiple>'.$fee_caste_str1.'</select></td> 
<td><select name="a_fee_name[]" id="a_fee_name[]" class="form-control" onchange="checkFeeScholar(0)"><option value="" >--Select--</option>'.$fee_name_str1.'</select></td>
<td>
<input name="a_amount[]" type="text" class="form-control" id="a_amount[]" size="10" maxlength="70"  />
<input name="c_year[]" type="hidden" class="form-control" id="c_year[]"  value="'.$current_year.'" />
<input name="c_count[]" type="hidden" class="form-control" id="c_count[]"  value="0" />
<input name="a_id[]" type="hidden" class="form-control" id="a_id[]"  />
</td>
 <td ><input name="a_fee_scholarship[]" type="text" class="form-control" id="a_fee_scholarship[]" size="10" maxlength="70"  readonly="true" /></td>
<td ></td>
</tr>';

}

$ref_fee_body.=' </table>
                       <div class="col-sm-12 text-right">  <input name="button3" type="button" class="btn btn-sm btn-info" onclick="a_subject_addRow('.$current_year.')"  title="Add Row" value="+" />  </div>  </div>';
}


if($ref_fee_header)
{
echo '  <div class="form-group"  >
                       <div class="col-sm-11">  <section class="panel">
                          <header class="panel-heading tabs-bg">
                              <ul class="nav nav-tabs">  '.$final_fee_name_list.' '.$ref_fee_header.'</ul>
                          </header>
                          <div class="panel-body tabs-bg">
                              <div class="tab-content"> '.$ref_fee_body.'</div>
                          </div>
                      </section></div>
                  </div>
                      <div class="form-group"  >
                                             <div class="col-sm-offset-2 col-sm-10">
                                                 <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>

                           <input type="hidden" name="form_reset" value="'.date('His').rand(0000,1111).'" />
                                             </div>
                                         </div>  ';
}



}


  } ?>
                                  </form>
                              </div>
						  <?PHP   echo $report ?>
						   </div>
                      </section></div>    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>

<textarea id="fee_type_str" style="display:none;"><?PHP echo htmlentities($fee_type_str1, ENT_QUOTES) ?></textarea>
<textarea id="hostel_type_str" style="display:none;"><?PHP echo htmlentities($hostel_type_str1, ENT_QUOTES) ?></textarea>
<textarea id="fee_for_str" style="display:none;"><?PHP echo htmlentities($fee_for_str1, ENT_QUOTES) ?></textarea>
<textarea id="fee_caste_str" style="display:none;"><?PHP echo htmlentities($fee_caste_str1, ENT_QUOTES) ?></textarea>
<textarea id="fee_bank_str" style="display:none;"><?PHP echo htmlentities($fee_bank_str1, ENT_QUOTES) ?></textarea>
<textarea id="fee_name_str" style="display:none;"><?PHP echo htmlentities($fee_name_str1, ENT_QUOTES) ?></textarea>
<textarea id="fee_academic_type_str" style="display:none;"><?PHP echo htmlentities($fee_academic_type_str1, ENT_QUOTES) ?></textarea>


   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'].$basic_js_details_array['date_picker']; ?>
<script>
$(document).ready(function() {
	$('.multiple_check').change(function(){}).multipleSelect({ selectAll: false }); 
	$('.calendar').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0 });
});
	
 
function checkFeeScholar(id){
    var sList=[<?PHP echo implode(', ',$fee_scholar_array)?>];
    var flist=document.getElementsByName('a_fee_name[]');
    var fslbox=document.getElementsByName('a_fee_scholarship[]');
    var fname=parseInt(flist[id].value);
    if(fname){
        if(sList.indexOf(parseInt(fname))!=-1)
            fslbox[id].readOnly=false;
        else{
            fslbox[id].readOnly=true; 
            fslbox[id].value='';
        }
    } 
    else{
        fslbox[id].readOnly=true; 
        fslbox[id].value='';
    }
}
//////////////////////////Row Add//////////////////////////
//////////////////////////Academic Row Add//////////////////////////
function a_subject_addRow(fid)
{
	var tbl = document.getElementById('a_mySampleTable_'+fid);
	var lastRow = tbl.rows.length; 
	var iteration = lastRow;
	var row = tbl.insertRow(lastRow);
	row.style.verticalAlign ='top';
	var i=iteration-1;
	
	
	var cellTwo = row.insertCell(0);
	cellTwo.innerHTML='<input name="a_fee_order[]" type="text" class="form-control dorder" id="a_fee_order[]"  maxlength="3" value="'+iteration+'" />';
	 
	var cellTwo = row.insertCell(1);
	cellTwo.innerHTML=document.getElementById('fee_type_str').value+'<input name="c_year[]" type="hidden"  id="c_year[]"  value="'+fid+'" /><input name="c_count[]" type="hidden" class="form-control" id="c_count[]"  value="'+i+'" /><input name="a_id[]" type="hidden" class="form-control" id="a_id[]"  />';
	 
	var cellTwo = row.insertCell(2);
	cellTwo.innerHTML=document.getElementById('fee_bank_str').value;

	var cellTwo = row.insertCell(3);
	cellTwo.innerHTML=document.getElementById('fee_for_str').value;
	
	var cellTwo = row.insertCell(4);
	cellTwo.innerHTML='<select name="fee_actype_'+fid+'_'+i+'[]" id="fee_actype_'+fid+'_'+i+'" class="form-control multiple_check" multiple>'+document.getElementById('fee_academic_type_str').value+'</select>';
	
	var cellTwo = row.insertCell(5);
	cellTwo.innerHTML=document.getElementById('hostel_type_str').value;

	
	var cellTwo = row.insertCell(6);
	cellTwo.innerHTML='<label><input type="checkbox" name="fee_include_'+fid+'_'+i+'"  value="except" > </label>';
	 
	var cellTwo = row.insertCell(7);
	cellTwo.innerHTML='<select name="fee_caste_'+fid+'_'+i+'[]" id="fee_caste_'+fid+'_'+i+'" class="form-control multiple_check" multiple>'+document.getElementById('fee_caste_str').value+'</select>';
	
	var cellTwo = row.insertCell(8);
	cellTwo.innerHTML='<select name="a_fee_name[]" id="a_fee_name[]" class="form-control" onchange="checkFeeScholar('+i+')"><option value="" >--Select--</option>'+document.getElementById('fee_name_str').value+'</select>';

	var cellTwo = row.insertCell(9);
	var el = document.createElement('input');
	el.type = 'text';
	el.className = 'form-control';
	el.name = 'a_amount[]';
	el.id = 'a_amount[]';
	el.size = 10;
	el.maxLength=10;
	el.onkeyup=function () {javascript:validatephone(this);}
	cellTwo.appendChild(el);
	
	var cellTwo = row.insertCell(10);
	var el = document.createElement('input');
	el.type = 'text';
	el.className = 'form-control';
	el.name = 'a_fee_scholarship[]';
	el.id = 'a_fee_scholarship[]';
	el.size = 10;
	el.maxLength=10;
	el.onkeyup=function () {javascript:validatephone(this);}
	cellTwo.appendChild(el);
	
	 
	 
	 
	
	var cellTwo = row.insertCell(10); 
	 
	$('#fee_caste_'+fid+'_'+i).change(function(){}).multipleSelect({ selectAll: false }); 
	$('#fee_actype_'+fid+'_'+i).change(function(){}).multipleSelect({ selectAll: false }); 
 

 }

 

</script>
  </body>
</html>
