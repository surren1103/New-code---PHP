<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include_once('widget.php');
$flag=$_GET['flag'];
if($flag==1)
{
$register_no=$_GET['register_no'];
$results=getstudentDetails($register_no);
if($results[2])
echo $results[2];
else
echo '<span class="text-danger">Invalid roll number...</span>';
}
else if($flag==2)
{
  $from_date=$_GET['from_date'];
  $to_date=$_GET['to_date'];
  $search_word=$_GET['search_str'];
  $search_by=$_GET['search_by'];
  echo getstudentList($from_date,$to_date,$search_word,$search_by,'');
}
else if($flag==3)
{
$a_id=$_GET['a_id'];
$final_results=getReceiptDetails($a_id);
echo  $final_results;
}

function getstudentList($from_date,$to_date,$search_word,$search_by,$application_id)
{

  if($search_word!='' && $search_by!='')
  {
  $search_label.='for "<strong>'.$search_word.'</strong>" ';
  $search_srt.='AND '.$search_by.' LIKE "'.$search_word.'%"';
  }

  if($from_date!='')
  {
  $search_label='from '.$from_date.' ';
  $from_date=date('Y-m-d',strtotime($from_date));
  $search_srt.='AND application_date>="'.$from_date.'"';
  }
  if($to_date!='')
  {
  $search_label.='to '.$to_date.' ';
  $to_date=date('Y-m-d',strtotime($to_date));
  $search_srt.='AND application_date<="'.$to_date.'"';
  }

$application_first_id='';
  if($search_srt)
  {
  $sql_app='SELECT * FROM certificate_receipt_tb WHERE del=1  '.$search_srt.' ORDER BY id ASC';
  $result_app=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_app);
  $counter=0;
  while(($row_app=mysqli_fetch_array($result_app))!=false)
  {
  $a_id=$row_app['id'];
  $apply_reason =$row_app['apply_reason'];
  $application_fee=$row_app['application_fee'];
  $apply_for =$row_app['apply_for'];
  $register_no=$row_app['register_no'];
  $application_date=$row_app['application_date'];
  $application_no=$row_app['application_no'];

  $a_id=stripslashes($a_id);
  $apply_reason =stripslashes($apply_reason);
  $application_fee =stripslashes($application_fee);
  $apply_for =stripslashes($apply_for);
  $register_no=stripslashes($register_no);
  $application_date=stripslashes($application_date);
  $sname=getstudentDetails($register_no);
  $application_no=stripslashes($application_no);
  if(($counter==0 && $application_id=='') || ($application_id==$a_id))
  {
  $application_first_id=$a_id;
  }
  $form_results.="<input type='button' id='st_".$a_id."' onclick='call_application_details(\"$a_id\")' class='btn_result' value='$register_no - ".$sname[0]." (".$application_no.")' title='".$sname[1].'-'.$apply_for."'/><br>";

  $counter++;
  }
  }
  $report="<p class='text-danger'>Search results $search_label: $counter found...</p>";
  if($application_first_id!='')
  $final_results=getReceiptDetails($application_first_id);
  $results=$report."^^^^^".$form_results."^^^^^".$final_results;
  return $results;
}

function getstudentDetails($register_no)
{
  $results=array('','','');
  $register_no=addslashes($register_no);
  $sql_sub="SELECT A.student_name, A.student_initial, A.register_no, A.course_id, A.academic_year, B.degree_name, B.department_name, B.course_duration, B.course_name , A.id   FROM student_profile_tb AS A INNER JOIN basic_setup_course_tb AS B ON A.course_id=B.id WHERE A.del=1 AND B.del=1   AND  A.register_no='$register_no' ";
  $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
  if(mysqli_num_rows($result_sub)>0)
  {
  $row_section=mysqli_fetch_array($result_sub);
  $student_name=$row_section[0];
  $student_initial=$row_section[1];
  $register_no=$row_section[2];
  $course_id=$row_section[3];
  $academic_year =$row_section[4];
  $degree_name=$row_section[5];
  $department_name=$row_section[6];
  $course_duration=$row_section[7];
  $ref_course_name=$row_section[8];
  $ref_sid=$row_section[9];


  $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
  $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
  $row_c_academic=mysqli_fetch_array($result_c_academic);
  $academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
  $academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
  $academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year']; 
  $ac_year=$academic_year_array[$ref_course_name]['regular'];
  $ac_year_string=" AND academic_year='$ac_year' AND academic_batch='regular' ";
  if($ref_course_name=='U.G'){
        $ac_year_string=" AND ((academic_year='$ac_year' AND academic_batch='regular') OR (academic_year='".$academic_year_array[$ref_course_name]['additional']."' AND academic_batch='additional'))"; 
  } 
  $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$ref_sid'   AND course_id='$course_id' $ac_year_string  ORDER BY academic_year DESC, academic_batch DESC");
  $row_ac=mysqli_fetch_array($sql_ac);
  $ua_current_year=$row_ac['current_year'];
  $academic_year_ref=$row_ac['current_year'];
  $academic_type_ref=$row_ac['academic_batch'];
  $s_year='';
  if($ua_current_year)
  $s_year=convertNYear($ua_current_year).' Year';



  $degree_name=stripslashes($degree_name);
  if(trim($department_name)!='' && trim($department_name)!='-')
  $department_name=' - '.$department_name;
  else
  $department_name='';

  $student_name=trim(stripslashes($student_name).' '.stripslashes($student_initial));
  $course_name_details=$student_name.'<br>'.$register_no.' | '.$s_year.' | '.$degree_name.$department_name.($academic_type_ref=='additional'?' (Additional)':'')." | ";
  $results[0]=$student_name;
  $results[1]=$s_year.' | '.$degree_name.$department_name.($academic_type_ref=='additional'?' (Additional)':'');
  $results[2]=substr($course_name_details,0,-3);
  }
  return $results;
}

function getReceiptDetails($id)
{

$sql_app='SELECT * FROM certificate_receipt_tb WHERE del=1 AND id="'.$id.'"';
$result_app=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_app);
$row_app=mysqli_fetch_array($result_app);
$a_id=$row_app['id'];
$apply_reason =$row_app['apply_reason'];
$application_fee=$row_app['application_fee'];
$apply_for =$row_app['apply_for'];
$register_no=$row_app['register_no'];
$application_date=$row_app['application_date'];
$application_no=$row_app['application_no'];

$a_id=stripslashes($a_id);
$apply_reason =stripslashes($apply_reason);
$application_fee =stripslashes($application_fee);
$apply_for =stripslashes($apply_for);
$register_no=stripslashes($register_no);
$application_date=stripslashes($application_date);

$apply_reason_split=array();
$apply_reason_split1=array();
$apply_reason_split2=array();

$apply_reason_split=explode("^^^^^",$apply_reason);
if($apply_reason_split[0])
{
$apply_reason_split[0]=strtolower($apply_reason_split[0]);
$apply_reason_split1=explode("^^^",$apply_reason_split[0]);
$apply_reason_split2=explode("^^^",$apply_reason_split[0]);
}




$sname=getstudentDetails($register_no);

if($application_date!='' && $application_date!='0000-00-00')
$application_date=date('d-m-Y',strtotime($application_date));
else
$application_date='';

 $count_id = $application_no;
$bonafide_hide=" style='display:none;' ";
$fee_hide=" style='display:none;' ";
$others_hide=" style='display:none;' ";
if(strtolower($apply_for)=='bonafide')
{
$bonafide_hide='';
$apply_reason_split2=array();
}
else if(strtolower($apply_for)=='fee')
{
$fee_hide="";
$apply_reason_split=array();
$apply_reason_split1=array();
}
else if(strtolower($apply_for)=='others')
{
$others_hide="";
$apply_reason_split1=array();
}
else
{
$apply_reason_split=array();
$apply_reason_split1=array();
$apply_reason_split2=array();
}

 $receipt=array("Bonafide","Course", "Conduct", "Attendance", "Fee", "Miscellaneous", "Others");
$certificate_name_details='<select name="certificate_name" id="certificate_name" class="form-control" onchange="call_fee_options(this.value)">
					<option value="">--Select--</option>';

					  foreach($receipt as $val)
					  {
					      if(strtolower($val)==strtolower($apply_for))
						  $certificate_name_details.="<option value='$val' selected>$val</option>";
						  else
						  $certificate_name_details.="<option value='$val'>$val</option>";
					  }

		  			$certificate_name_details.="</select>";

	$receipt_forarr=array("Bus Pass","Scholarship", "Passport");
	$apply_for_details='';
	foreach($receipt_forarr as $val)
	{
	    if(in_array(strtolower($val),$apply_reason_split1)==true)
		$apply_for_details.="<label><input type='checkbox' name='apply_for[]' id='apply_for[]' value='$val' checked /> $val</label> <br />";
		else
		$apply_for_details.="<label><input type='checkbox' name='apply_for[]' id='apply_for[]' value='$val' /> $val </label><br />";
	}
	if((trim($apply_reason_split[1]) || sizeof($apply_reason_split)==2) && strtolower($apply_for)=='bonafide')
	{
	$apply_for_details.='<label> <input type="checkbox" name="apply_others" id="apply_others" value="Others" checked onclick="call_apply_other()" /> Others </label><input type="text" class="form-control" name="apply_for_name" id="apply_for_name" value="'.stripslashes($apply_reason_split[1]).'" style="width:150px;" />';
	}
	else
	{
	$apply_for_details.='<label> <input type="checkbox" name="apply_others" id="apply_others" value="Others" onclick="call_apply_other()" /> Others </label>
		              <input type="text" class="form-control" name="apply_for_name" id="apply_for_name" size="15" style="visibility:hidden; width:150px;" />';
	}


		$receipt_forarr=array("Academic","Admission","IT","Balance");
	$apply_for_details1='';
	foreach($receipt_forarr as $val)
	{
	    if(in_array(strtolower($val),$apply_reason_split2)==true)
		$apply_for_details1.="<label><input type='radio' name='fee_apply[]' id='fee_apply[]' value='$val' checked /> $val </label><br />";
		else
		$apply_for_details1.="<label><input type='radio' name='fee_apply[]' id='fee_apply[]' value='$val' /> $val </label><br />";
	}


	$receipt_forarr=array("Laboratory Breakage","Library Fine","General Maintenance","Scrap Sale","Others");
	$apply_for_details2='';
	foreach($receipt_forarr as $val)
	{
	    if(in_array(strtolower($val),$apply_reason_split2)==true)
		$apply_for_details2.="<label><input type='radio' name='other_apply[]' id='other_apply[]' value='$val' checked onclick='call_apply_other1(this.value)'/> $val </label><br />";
		else
		$apply_for_details2.="<label><input type='radio' name='other_apply[]' id='other_apply[]' value='$val' onclick='call_apply_other1(this.value)'/> $val </label><br />";
	}

	if( strtolower($apply_reason_split[0])=="others"   && strtolower($apply_for)=='others')
	{
	$apply_for_details2.='  <input type="text" class="form-control" name="other_apply_name" id="other_apply_name" size="15"  value="'.stripslashes($apply_reason_split[1]).'" style="width:150px;" />';
	}
	else
	{
	$apply_for_details2.=' <input type="text" class="form-control" name="other_apply_name" id="other_apply_name" size="15" style="visibility:hidden; width:150px;" />';
	}



$results='

<div class="row"><div class="col-sm-10 student_container">
<section class="panel">
<header class="panel-heading">
Receipt
</header>
<div class="col-sm-12">
<div class="form">
<div class="form-group ">
<label  for="app_no" class="control-label col-sm-2">Receipt No<span class="text-danger">*</span>
</label>
<div class="col-sm-3">
<input name="app_no" type="text" class="form-control" required id="app_no"  maxlength="6"  readonly="true" value="'.$count_id.'" />
</div>
<label  for="a_date" class="control-label col-sm-2">Date<span class="text-danger">*</span>
</label>
<div class="col-sm-3">
<input name="a_date" type="text" class="form-control calendar" required id="a_date"  maxlength="10" value="'.$application_date.'"/>
</div>
</div>

<div class="form-group ">
<label  for="register_no" class="control-label col-sm-2">Roll No<span class="text-danger">*</span>
</label>
<div class="col-sm-3">
<input name="register_no" type="text" class="form-control" required id="register_no" maxlength="20" onblur="call_student_name();" value="'.$register_no.'" autocomplete="off"/>
</div>
<div class="col-sm-6" id="sutdent_name_list">'.$sname[0].'<br>'.$register_no.'<br>'.$sname[1].'</div>
</div>

<div class="form-group ">
<label  for="certificate_name" class="control-label col-sm-2">Apply For<span class="text-danger">*</span>
</label>
<div class="col-sm-3">
'.$certificate_name_details.'
</div>
</div>


<div class="form-group ">
<label   class="control-label col-sm-2">Reason<span class="text-danger">*</span>
</label>
<div class="col-sm-5">
<span id="bonafide_certificate" '.$bonafide_hide.'>'.$apply_for_details.'</span><span id="fee_certificate" '.$fee_hide.'>'.$apply_for_details1.'</span> <span id="others_certificate" '.$others_hide.'>'.$apply_for_details2.'</span><span id="fill_status" style="color:#FF0000;"></span>
</div>
</div>

<div class="form-group ">
<label  for="certificate_name" class="control-label col-sm-2">App. Fee
</label>
<div class="col-sm-3">
<input name="application_fee" type="text" class="form-control" id="application_fee" placeholder="0" size="10" onkeyup="validatephone(this);" maxlength="5"  value="'.$application_fee.'"/>
</div>
</div>

<div class="form-group ">
<div class="col-sm-offset-2 col-sm-8 padding-tb15">
<button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Update">Update</button>
 &nbsp; &nbsp; &nbsp;
<button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Update_Print">Update &  Print</button>
  &nbsp; &nbsp; &nbsp;
	<input name="a_id" type="hidden" class="form-control" id="a_id" size="50" maxlength="155"  value="'.$a_id.'"/>
	<a class="btn btn-lg btn-warning padding_8" title="Trash" data-toggle="modal" href="#myModal1" >Delete</a>

</div>
<input type="hidden" name="form_reset" value="'.date('His').rand(0000,1111).'" />
</div>

</div>
</div>
</section>
</div>
</div>';
  return $results;
}

?>
