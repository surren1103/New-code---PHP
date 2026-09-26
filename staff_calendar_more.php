<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
if($_SERVER['REQUEST_METHOD']=="GET")
{
$flag=$_GET['flag'];
if($flag==1)
{
$staff_id=$_GET['staff_id'];
$from_date=$_GET['from_date'];
$to_date=$_GET['to_date'];
$from_time=$_GET['from_time'];
$to_time=$_GET['to_time'];
$p_time=$_GET['p_time'];
$eid=$_GET['eid'];
$from_date=date('Y-m-d',strtotime($from_date));
$to_date=date('Y-m-d',strtotime($to_date));
$staff_list=explode(',',$staff_id);
$staff_id_details='';
if($eid!='')
$eid=" AND id!='$eid' ";

for($s=0;$s<sizeof($staff_list);$s++)
{
$s_id=trim($staff_list[$s]);
$c_flag=0;
if($s_id!='')
{
$sql_select="SELECT * FROM staff_calendar_tb WHERE del=1 $eid AND staff_id LIKE '%$s_id%' AND (( from_academic_date<='$from_date' AND to_academic_date<='$to_date'  AND to_academic_date>='$from_date') OR (from_academic_date>='$from_date' AND from_academic_date<='$to_date' AND to_academic_date>='$to_date' ) OR (from_academic_date>='$from_date' AND to_academic_date<='$to_date'  )  OR (from_academic_date<='$from_date' AND to_academic_date>='$to_date'))";
$result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
if(mysqli_num_rows($result_select)==0)
{
$c_flag=1;
}
else
{
while(($row_select=mysqli_fetch_array($result_select))!=false)
{
$from_academic_date  =$row_select['from_academic_date'];
$to_academic_date  =$row_select['to_academic_date'];
$pre_time =$row_select['p_time'];
if($pre_time=='Full Day')
{
$staff_id_details.=$s_id.', ';
break;
}
else if($pre_time=='Morning' && $p_time=='Morning')
{
$staff_id_details.=$s_id.', ';
break;
}
else if($pre_time=='Evening' && $p_time=='Evening')
{
$staff_id_details.=$s_id.', ';
break;
}
else if(($pre_time=='Morning' || $pre_time=='Evening') && ($p_time=='Full Day'))
{
$staff_id_details.=$s_id.', ';
break;
}
}
}
}
}
if($staff_id_details!='')
{
$staff_id_details=substr($staff_id_details,0,-2);
echo "<p class='text-danger'>Error: Follow Staff ID Exist already exist in selected date:<br><strong>$staff_id_details</strong></p>";
}
else
{
echo '1';
}
}
else if($flag==2)
{
  $id=$_GET['id'];

$final_results='';
  if($id)
  {
  $sql_select="SELECT * FROM staff_calendar_tb WHERE del=1 AND id='$id'";
  $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
  $row_select=mysqli_fetch_array($result_select);
  $from_academic_date  =$row_select['from_academic_date'];
  $to_academic_date  =$row_select['to_academic_date'];
  $authority  =$row_select['authority'];
  $academic_year  =$row_select['academic_year'];
  $academic_events =$row_select['academic_events'];
  $comments =$row_select['comments'];
  $p_time =$row_select['p_time'];
  $from_time =$row_select['from_time'];
  $to_time =$row_select['to_time'];
  $staff_category =$row_select['staff_category'];
  $leave_staff_id=$row_select['staff_id'];
  $id=$row_select['id'];
  $created_by=$row_select['created_by'];
  $created_dt=$row_select['created_dt'];
  $updated_by=$row_select['updated_by'];
  $updated_dt=$row_select['updated_dt'];
  if($id)
  {

  $from_academic_date=date('d-m-Y',strtotime($from_academic_date));
  $to_academic_date=date('d-m-Y',strtotime($to_academic_date));

  $comments =stripslashes($comments);
  $staff_category_array=explode(',',$staff_category);
  if($p_time=='')
  $p_time='Full Day';
  $c1=$c2=$c3='';
  if($p_time=='Evening')
  $c3='checked';
  else if($p_time=='Morning')
  $c2='checked';
  else
  $c1='checked';
  if($from_time=='00:00:00' && $to_time=='00:00:00')
  {
  $from_time='';
  $to_time='';
  }
  else{
  $from_time=substr($from_time,0,-3);
  $to_time=substr($to_time,0,-3);
  }






  $final_results='
  <div class="row">
<div class="col-sm-8">

<div class="form-group ">
<label  for="from_date" class="control-label col-sm-3">From date<span class="text-danger">*</span>
</label>
<div class="col-sm-4">
<input name="from_date" type="text" class="form-control calendar" required id="from_date"  maxlength="10" value="'.$from_academic_date.'"/>
</div>
<label  for="to_date" class="control-label col-sm-1">To<span class="text-danger">*</span>
</label>
<div class="col-sm-3">
<input name="to_date" type="text" class="form-control calendar" required id="to_date"  maxlength="10" value="'.$to_academic_date.'"/>
</div>
</div>

<div class="form-group ">
<label  for="a_event" class="control-label col-sm-3">Event<span class="text-danger">*</span>
</label>
<div class="col-sm-6"><select name="a_event" id="a_event" class="form-control" required>
<option value="">--Select One--</option>';

$sql_student="Select * from basic_event_tb  where del=1 ORDER BY FIELD(event_option, 'Present','Late','Permission','Absent','Holiday'), event_name ASC ";
$result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
while(($rows_student=mysqli_fetch_array($result_student))!=false)
{
$event_name=$rows_student['event_name'];
if(trim(strtolower($event_name))==trim(strtolower($academic_events)))
$final_results.=" <option value='$event_name' selected>$event_name</option>";
else
$final_results.=" <option value='$event_name'>$event_name</option>";

}
$final_results.='</select>
</div>
</div>

<div class="form-group ">
<label  for="a_event" class="control-label col-sm-3">Time<span class="text-danger">*</span>
</label>
<div class="col-sm-9">
<label><input name="permission_time" type="radio" value="Full Day" '.$c1.' /> Full Day</label>
<label><input name="permission_time" type="radio" value="Morning" '.$c2.' />   Mor. </label>
<label><input name="permission_time" type="radio" value="Evening" '.$c3.' />  Eve. </label>
</div>
</div>

<div class="form-group ">
<label  for="from_time" class="control-label col-sm-3">From time
</label>
<div class="col-sm-4">
<input name="from_time" type="text" class="form-control dtime"   id="from_time"  maxlength="5" placeholder="HH:MM" value="'.$from_time.'" />
</div>
<label  for="from_time" class="control-label col-sm-1"> To
</label>
<div class="col-sm-4">
<input name="to_time" type="text" class="form-control dtime"   id="to_time"  maxlength="5" placeholder="HH:MM" value="'.$to_time.'" />
</div>
</div>

<div class="form-group ">
<label  for="authority" class="control-label col-sm-3">Authority<span class="text-danger">*</span>
</label>
<div class="col-sm-6"><select name="authority" id="authority" class="form-control" required>';

   $sql_student="Select * from report_authority_tb  where del=1 ORDER BY authority_name ASC ";
   $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
   while(($rows_student=mysqli_fetch_array($result_student))!=false)
   {
   $event_name=$rows_student['authority_name'];
   if(trim(strtolower($event_name))==trim(strtolower($authority)))
   $final_results.=" <option value='$event_name' selected>$event_name</option>";
   else
   $final_results.=" <option value='$event_name'>$event_name</option>";
   }

$final_results.='</select>
</div>
</div>

<div class="form-group ">
<label  for="staff_category" class="control-label col-sm-3">Category
</label>
<div class="col-sm-6">
 <select  class="form-control" name="staff_category[]" id="staff_category" multiple="multiple" onchange="call_staff_id()" >';

$staff_name_list_detail='';

$sql_c_academic='SELECT * FROM  edu_setup_tb WHERE category="Category"  AND del!=0 ORDER BY category_order ASC';
$result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
while(($rows_student=mysqli_fetch_array($result_student))!=false)
{
          $job_category=$rows_student['id'];
           $category_name=$rows_student['category_name'];


 $sql_staff_id="Select staff_id, staff_name, staff_initial from staff_profile_tb  where del=1 AND (releaving_date > DATE(NOW()) OR releaving_date='0000-00-00') AND job_category='$job_category' ORDER BY staff_id ASC ";
 $result_staff_id=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff_id);

$staff_id_list='';
 if(mysqli_num_rows( $result_staff_id)>0){
   $staff_name_list_detail.=' <h5><strong>'.$category_name.'</strong></h5>';
   if(in_array($job_category,$staff_category_array))
   $final_results.=" <option value='$job_category' selected='selected'>$category_name</option>";
     else
  $final_results.=" <option value='$job_category'>$category_name</option>";
 while(($rows_staff_id=mysqli_fetch_array($result_staff_id))!=false)
 {
 $staff_id=$rows_staff_id['staff_id'];
 $staff_name=$rows_staff_id['staff_name'];
 $staff_initial=$rows_staff_id['staff_initial'];
 if($staff_id)
 $staff_id_list.=$staff_id.',';

 $staff_name_list_detail.="<span  class='btn_result' id='st_$staff_id'  onclick='fill_staff_id(\"$staff_id\")'>$staff_id - ".stripslashes($staff_name)." ".stripslashes($staff_initial)." </span><br>";
 }

 if($staff_id_list)
 $staff_id_list=substr($staff_id_list,0,-1);

 $job_category_inputs.='<input type="hidden" name="'.$job_category.'" id="'.$job_category.'" value="'.$staff_id_list.'"/>';
}
 }

$final_results.='</select>
</div>
</div>

<div class="form-group ">
<label  for="staff_id" class="control-label col-sm-3">Staff ID<span class="text-danger">*</span>
</label>
<div class="col-sm-8">
 <textarea name="staff_id"  rows="2" id="staff_id" class="form-control" required>'.$leave_staff_id.'</textarea>
</div>
</div>

<div class="form-group ">
<label  for="authority" class="control-label col-sm-3">Reason/ Comments
</label>
<div class="col-sm-8">
 <textarea name="comments" cols="50" rows="1" id="comments" class="form-control">'.$comments.'</textarea>
</div>
</div>

<div class="form-group ">
<div class="col-sm-offset-2 col-sm-10">
<input name="eid" type="hidden" class="input" id="eid"  size="30"  value="'.$id.'"/>
<button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Update" onClick="return validate_staffid(this)" >Update</button> &nbsp;  &nbsp;
<button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Delete" >Delete</button>
    <input type="hidden" name="form_reset" value="'.date('His').rand(0000,1111).'" />
<input type="hidden" id="fresult" name="fresult"  />
<br>
Created: '.$created_by.' @ '.date('d-m-y h:i a',strtotime($created_dt)).'
'.($updated_by?'<br>Updated: '.$created_by.' @ '.date('d-m-y h:i a',strtotime($created_dt)):'').'
</div>
</div>

<div class="form-group ">
  <div class="col-sm-offset-2 col-sm-10 " id="hvalidate">&nbsp;</div>
</div>
</div>
<div class="col-sm-4" id="sResult_pane">
'.$staff_name_list_detail.$job_category_inputs.'
</div>
</div>
  	';

  echo   $final_results;
 }
}
if($final_results==''){
  echo "<p class='text-danger'> No data found</p>";
 }


}

}
?>
