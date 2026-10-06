<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include_once('widget.php');
if($_SERVER['REQUEST_METHOD']=="GET")
{
$flag=$_GET['flag'];
$search_str=$_GET['search_str'];
if($flag==1)
{
echo searchByStaffId($search_str, 1, '');
}
else if($flag==2)
{
echo searchByStaffId($search_str, 2, '');
}
else if($flag==3)
{
echo searchByStaffId($search_str, 3, '');
}
else if($flag==4)
{
$s_id=$_GET['sid'];
$student_subject_details=staff_profile_details($s_id);
if($student_subject_details=='')
$student_subject_details="<p class='wrong'>No details found...</p>";
echo $student_subject_details;
}
else if($flag==5)
{
  $department_id=$_REQUEST['id'];
    $designation_details='<select name="designation[]" id="designation[]"  class="form-control" ><option value="">--Select--</option>';
  if($department_id && is_NUMERIC($department_id))
  {
    $sql_section='SELECT * FROM  staff_desg_master WHERE d_id="'.$department_id.'"  AND del=1 ORDER BY d_order ASC';
    $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
    while(($row_section=mysqli_fetch_array($result_section))!=false)
    {
        $s_id=$row_section['id'];
        $category_name=$row_section['name'];
        $category_name=stripslashes($category_name);
      $designation_details.= "<option value='$s_id' >".htmlentities($category_name,ENT_QUOTES)."</option>";

    }
  }
  $designation_details.='</select>';
  echo $designation_details;

}

}


function searchByStaffId($search_input, $soption, $student_id)
{
  $sql_sub='';
	$search_input=addslashes($search_input);
  if($soption==2 && $search_input)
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
  $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1  $search_input_list ORDER BY staff_id ASC, staff_name ASC, staff_initial ASC";
  }
  }
  else if($soption==1 && $search_input)
  {
  $search_input_list= ' AND staff_name LIKE "%'.$search_input.'%" ';
  $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1  $search_input_list ORDER BY staff_name ASC, staff_initial ASC";
  }
  else if($soption==3 && $search_input)
  {
  $search_input_list= ' AND job_category LIKE "%'.$search_input.'%" ';
  $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1  $search_input_list ORDER BY staff_name ASC, staff_initial ASC";
  }
  $student_subject_details='';
  if($sql_sub)
  {
  $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
  $counter=0;
  while(($row_section=mysqli_fetch_array($result_sub))!=false)
    {
        $s_id=$row_section['id'];
  			$staff_id=$row_section['staff_id'];
  			$staff_title=$row_section['staff_title'];
  			$staff_name=$row_section['staff_name'];
  			$staff_initial=$row_section['staff_initial'];

				if($staff_title)$staff_title.='. ';
  			$staff_name=stripslashes(trim($staff_title.$staff_name.' '.$staff_initial));

        $st_color='';
  			if(($counter==0 && $student_id=='') || ($student_id==$s_id))
  			{
  			$student_subject_details=staff_profile_details($s_id);
        $st_color=' style="color:#7AB12C;"';
  			}
  			$subject_details.='<button type="button" onclick="getStaff(\''.$s_id.'\')" id="st_'.$s_id.'" class="btn_result" '.$st_color.'>'.$staff_id.' - '.$staff_name.'</button>';
  			$counter++;
    }
  }
  if($student_subject_details=='')
  $student_subject_details="<p class='text-danger'>No details found...</p>";
  return $subject_details."^^^^^".$student_subject_details;
}


function staff_profile_details($s_id)
{
$sql_stu="SELECT * FROM staff_profile_tb WHERE del=1 and id='$s_id' ";
$result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_stu);

if(mysqli_num_rows($result_stu)>0)
{
  $row_search=mysqli_fetch_array($result_stu);
  $st_id=$row_search['id'];
  $staff_id=$row_search['staff_id'];
  $staff_name=$row_search['staff_name'];
  $staff_initial=$row_search['staff_initial'];
  $staff_title=$row_search['staff_title'];
  $releaving_date=$row_search['releaving_date'];
  $releaving_info=$row_search['releaving_info'];
  $releaving_attachment=$row_search['releaving_attachment'];
 

  $st_id=stripslashes($st_id);
  $staff_id=stripslashes($staff_id);
  $staff_name=stripslashes($staff_name);
  $staff_initial=stripslashes($staff_initial);
  $staff_title=stripslashes($staff_title);
  if($staff_title)$staff_title.='. ';
  if($releaving_attachment!='')
  $releaving_attachment_link="<a href='staff_document_download.php?f=".rawurlencode($releaving_attachment)."' target='_blank'>$releaving_attachment</a>"; 
  if($releaving_date!='' && $releaving_date!='0000-00-00')
  $releaving_date=date('d-m-Y',strtotime($releaving_date));
  else
  $releaving_date='';
  $releaving_info=stripslashes($releaving_info);




  $path1="files/staff_idcard/".$staff_id.".png";
  if(file_exists($path1))
  $student_photo_link="<img src='$path1' width=80 height=100 />";


  ////////////////////////////////Admission //////////////////////////////
  $final_student_profile='  <div class="row"><div class="col-sm-12 student_container2">
'.$hd_input_value.'
<section class="panel">
  <header class="panel-heading">
  Staff
  </header>
  <div class="row col-sm-12">
  <div class="form">
     <div class="col-sm-6">
     <div class="form-group ">
    <label class="control-label col-sm-4">
      Name
    </label>
    <div class="col-sm-7">
       '.trim($staff_title.$staff_name.' '.$staff_initial).'
    </div>
    </div>

    <div class="form-group ">
    <label class="control-label col-sm-4">
      Staff ID<br><br>
    </label>
    <div class="col-sm-7">
      '.$staff_id.'
    </div>
    </div>
    
    <div class="form-group ">
        <label for="releaving_date" class="control-label col-sm-4">
         Discontinued
        </label>
        <div class="col-sm-7">
      <input name="releaving_date" type="text" class="form-control calendar" id="releaving_date"  maxlength="10" onKeyUp="validatephone(this)" value="'.$releaving_date.'" />
        </div>
        </div>
		<div class="form-group ">
        <label for="releaving_attachment" class="control-label col-sm-4">
        Attachment
        </label>
        <div class="col-sm-7">
      <input name="releaving_attachment" type="file" class="form-control" id="releaving_attachment" size="15" style="width:200px;"/>
			 <input name="hd_releaving_attachment" type="hidden" class="form-control" id="hd_releaving_attachment" size="15"  value="'.$releaving_attachment.'" />
		 '.$releaving_attachment_link.'
        </div>
        </div>
		<div class="form-group ">
        <label for="releaving_info" class="control-label col-sm-4">
         Reason
        </label>
        <div class="col-sm-7">
     <textarea name="releaving_info"  class="form-control" id="releaving_info">'.$releaving_info.'</textarea>
        </div>
        </div>
        <br>
    </div>



    <div class="col-sm-6 text-center">
      '.$student_photo_link.'

    </div>
        </div>

  </div>
  </section>
  </div></div>';

  $department_str='';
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
	$department_str.='<option value="'.$c_id.'">'.htmlentities($category_name,ENT_QUOTES).'</option>';
	}

  ////////////////////////////////Register //////////////////////////////
 $final_student_profile.='<div class="row"><div class="col-sm-12">
 <section class="panel">
 <header class="panel-heading">
 Designation
 </header>
 <div class="panel-body">
 <div class="form">
  <div class="form-group ">
    <div class="col-sm-12">
    <table width="200" cellpadding="3" cellspacing="0" id="ex_mySampleTable" class="table table-bordered">
  <tr>
   <td width="40" height="30" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">S.No.</td>
    <td width="150" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" >Department</td>
    <td width="150" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">Designation</td>
    <td width="150" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">Unit</td>
    <td width="100" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" >From</td>
    <td width="100" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" >To</td>
    <td width="100" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" >Main</td>
    </tr>


 ';
 $sql_search="SELECT * FROM staff_designation_tb WHERE del=1 AND staff_id='$st_id' ORDER BY id ASC";
 $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
 if(mysqli_num_rows($result_search)>0)
 {
 $ecounter=0;
 while(($row_search=mysqli_fetch_array($result_search))!=false)
 {
 $e_id=$row_search['id'];
 $e_department=$row_search['department'];
 $e_designation=$row_search['designation'];
 $e_unit_type=$row_search['unit_type'];
 $e_from_date=$row_search['from_date'];
 $e_to_date=$row_search['to_date'];
 $e_is_academic=$row_search['is_academic'];

 if($e_from_date && $e_from_date!='0000-00-00')
 $e_from_date=date('d-m-Y',strtotime($e_from_date));
 else
 $e_from_date='';

 if($e_to_date && $e_to_date!='0000-00-00')
 $e_to_date=date('d-m-Y',strtotime($e_to_date));
 else
 $e_to_date='';

 $e_department=stripslashes($e_department);
 $e_designation=stripslashes($e_designation);
 $e_unit_type=stripslashes($e_unit_type);

  $temp_dept_str='';
 foreach($department_array as $d_id => $dlabel)
 {
 if($e_department==$d_id)
 $temp_dept_str.='<option value="'.$d_id.'"  selected>'.$dlabel.'</option>';
 else
 $temp_dept_str.='<option value="'.$d_id.'" >'.$dlabel.'</option>';
 }


 $designation_detail='';
 if($e_department){
 $sql_section='SELECT * FROM  staff_desg_master WHERE d_id="'.$e_department.'"  AND del=1 ORDER BY d_order ASC';
 $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
 while(($row_section=mysqli_fetch_array($result_section))!=false)
 {
 $c_id=$row_section['id'];
 $category_name=$row_section['name'];
 $category_name=stripslashes($category_name);
 if( $c_id ==$e_designation)
 $designation_detail.='<option value="'.$c_id.'" selected="selected"  >'.htmlentities($category_name,ENT_QUOTES).'</option>';
 else
 $designation_detail.='<option value="'.$c_id.'"  >'.htmlentities($category_name,ENT_QUOTES).'</option>';
 }
 }

$unit_type_dels='<option value="I">I</option>
							 <option value="II">II</option>';
$unit_type_details='';
if(trim(strtolower($e_unit_type))=='i')
{
$unit_type_details='<select name="unit_type[]" id="unit_type[]" class="form-control" ><option value="I" selected="selected" >I</option>
							 <option value="II">II</option></select>';
	 }
else
{
$unit_type_details='<select name="unit_type[]" id="unit_type[]" class="form-control" ><option value="I">I</option>
							 <option value="II" selected="selected" >II</option></select>';
}


 $final_student_profile.='<tr>
 	  <td height="30" valign="middle" nowrap="nowrap">'.($ecounter+1).'</td>
 	   <td valign="middle" nowrap="nowrap"><select name="department[]" id="department[]" class="form-control"  onchange="call_designation('.$ecounter.',this.value)"><option value="">--Select--</option>'.$temp_dept_str.'</select><input name="ex_id[]" id="ex_id[]" type="hidden" value="'.$e_id.'" /></td>
 	   <td valign="middle" nowrap="nowrap" id="designation_span_'.$ecounter.'"><select name="designation[]" id="designation[]" class="form-control" ><option value="">--Select--</option>'.$designation_detail.'</select></td>
 	   <td valign="middle" nowrap="nowrap" id="unit_type_span_'.$ecounter.'">'.$unit_type_details.'</td>
 	   <td valign="middle" nowrap="nowrap"><input name="from_date[]" id="from_date_'.$ecounter.'" class="form-control calendar" type="text" size="10" maxlength="10"  value="'.$e_from_date.'" /></td>
      <td valign="middle" nowrap="nowrap"><input name="to_date[]" id="to_date_'.$ecounter.'" class="form-control calendar" type="text" size="10" maxlength="10"  value="'.$e_to_date.'" /></td>
      <td valign="middle" nowrap="nowrap"><input name="is_academic['.$ecounter.']" id="is_academic_'.$ecounter.'" class="form-control isacademic" type="checkbox" onclick="callIsAcademic(this.id)" value="1" '.($e_is_academic==1?'checked':'').'  /></td>
       </tr>';
 $ecounter++;
 }
 }
 else
 {
 $final_student_profile.='<tr>
 	  <td height="30" valign="middle" nowrap="nowrap">1</td>
 	   <td valign="middle" nowrap="nowrap"><select name="department[]" id="department[]" class="form-control"  onchange="call_designation(0,this.value)"><option value="">--Select--</option>'.$department_str.'</select></td>
 	   <td valign="middle" nowrap="nowrap" id="designation_span_0"><select name="designation[]" id="designation[]" class="form-control" ><option value="">--Select--</option></select></td>
 	   <td valign="middle" nowrap="nowrap" id="unit_type_span_0">'.$unit_type_details.'</td>
 	  <td valign="middle" nowrap="nowrap"><input name="from_date[]" id="from_date_0" class="form-control calendar" type="text" size="10" maxlength="10"  /></td>
 	  <td valign="middle" nowrap="nowrap"><input name="to_date[]" id="to_date_0" class="form-control calendar" type="text" size="10" maxlength="10"   /></td>
 	  <td valign="middle" nowrap="nowrap"><input name="is_academic[0]" id="is_academic_0" class="form-control" type="checkbox isacademic" onclick="callIsAcademic(this.id)" value="1"   /></td>
       </tr>	 ';
 }
 $final_student_profile.='
 </table>
 </div>

    <div class="col-sm-12 text-right">
    <input name="button3" class="btn btn-sm btn-info" onclick="ex_subject_addRow()" title="Add Row" value="+" type="button">
	   <input name="button3" class="btn btn-sm btn-info" onclick="ex_subject_removeRow()" title="Delete Row" value="-" type="button">

    </div>
    </div>



 </div>
 </div>
 </section>
 </div>


 </div>

 <div class="row">

   <div class="col-sm-12">
   <section class="panel">  <div class="form">
     <div class="form-group ">
   <div class="col-sm-offset-2 col-sm-10 padding-tb15">
         <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Update">Save</button>
         <input type="hidden" name="form_reset" value="'.date('His').rand(0000,1111).'" />
         	<input name="st_id" type="hidden" class="input"  value="'.$st_id.'"/>
   </div>  </div>  </div>
   </section>
   </div>
 </div>

 ';

return $final_student_profile;

}



return  '';
}


?>
