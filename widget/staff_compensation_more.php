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
  $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) $search_input_list ORDER BY staff_id ASC, staff_name ASC, staff_initial ASC";
  }
  }
  else if($soption==1 && $search_input)
  {
  $search_input_list= ' AND staff_name LIKE "%'.$search_input.'%" ';
  $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) $search_input_list ORDER BY staff_name ASC, staff_initial ASC";
  }
  else if($soption==3 && $search_input)
  {
  $search_input_list= ' AND job_category LIKE "%'.$search_input.'%" ';
  $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) $search_input_list ORDER BY staff_name ASC, staff_initial ASC";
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

  $st_id=stripslashes($st_id);
  $staff_id=stripslashes($staff_id);
  $staff_name=stripslashes($staff_name);
  $staff_initial=stripslashes($staff_initial);
  $staff_title=stripslashes($staff_title);
  if($staff_title)$staff_title.='. ';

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
    </div>
    <div class="col-sm-6 text-center">
      '.$student_photo_link.'
    </div>
        </div>
  </div>
  </section>
  </div></div>';
 ////////////////////////////////Register //////////////////////////////
 $final_student_profile.='<div class="row"><div class="col-sm-12">
 <section class="panel">
 <header class="panel-heading">
 Attendance Compensation
 </header>
 <div class="panel-body">
 <div class="form">
  <div class="form-group ">
    <div class="col-sm-12">
    <table cellpadding="3" cellspacing="0" id="ex_mySampleTable" class="table table-bordered">
<tr>
<td width="15%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">S.No.</td>
<td width="20%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">Date</td>
<td colspan="2" height="15" valign="middle" align="center" bgcolor="#DDDDDD">Timings (24 hrs format)</td>
<td width="20%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">Attendance</td>
<td width="15%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD"> </td>
</tr>
<tr>
<td width="15%" height="15" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">IN</td>
<td width="15%" height="15" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">OUT</td>
</tr>';
$sql_group="SELECT comp_date, att_date, from_time, to_time, id FROM staff_att_comp WHERE del=1 AND staff_id='$st_id'  ORDER BY comp_date ASC";
$result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
if(mysqli_num_rows($result_group)>0)
{
$ecounter=0;
while(($row_group=mysqli_fetch_array($result_group))!=false)
{
$g_comp_date=$row_group[0];
$g_att_date=$row_group[1];
$g_from_time=$row_group[2];
$g_to_time=$row_group[3];
$g_id=$row_group[4];

if($g_comp_date && $g_comp_date!='0000-00-00')
$g_comp_date=date('d-m-Y',strtotime($g_comp_date));
else
$g_comp_date='';

if($g_att_date && $g_att_date!='0000-00-00')
$g_att_date=date('d-m-Y',strtotime($g_att_date));
else
$g_att_date='';
$g_from_time=substr($g_from_time,0,-3);
$g_to_time=substr($g_to_time,0,-3);



$final_student_profile.='<tr>
   <td height="30" valign="middle" nowrap="nowrap" >'.($ecounter+1).'</td>
    <td valign="middle" nowrap="nowrap">
     <input name="g_id[]" id="g_id[]" type="hidden" value="'.$g_id.'" />
     <input name="comp_date[]" id="comp_date_'.$ecounter.'" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy"  value="'.$g_comp_date.'" /></td>
    <td valign="middle" nowrap="nowrap"><input name="from_time[]" id="from_time_'.$ecounter.'" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM"  value="'.$g_from_time.'" /></td>
    <td valign="middle" nowrap="nowrap"><input name="to_time[]" id="to_time_'.$ecounter.'" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM"  value="'.$g_to_time.'" /></td>
    <td valign="middle" nowrap="nowrap"><input name="att_date[]" id="att_date_'.$ecounter.'" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy"  value="'.$g_att_date.'" /></td>
    <td>	<a class="btn btn-sm btn-danger padding_8" title="Trash"  data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$g_id.'\'"><i class="icon-trash " ></i></a></td>
      </tr>';
$ecounter++;
}
}
else
{

$final_student_profile.='<tr>
   <td height="30" valign="middle" nowrap="nowrap" >1</td>
    <td valign="middle" nowrap="nowrap">
    <input name="g_id[]" id="g_id[]" type="hidden" />
    <input name="comp_date[]" id="comp_date_0" class="form-control calendar" type="text"  maxlength="10" placeholder="dd-mm-yyyy"   /></td>
    <td valign="middle" nowrap="nowrap"><input name="from_time[]" id="from_time_0" class="form-control dtime" type="text"  maxlength="5" placeholder="HH:MM" /></td>
    <td valign="middle" nowrap="nowrap"><input name="to_time[]" id="to_time_0" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM" /></td>
    <td valign="middle" nowrap="nowrap"><input name="att_date[]" id="att_date_0" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy"   /></td>
    </tr>';
}

 $final_student_profile.='
 </table>
 </div>

  <div class="col-sm-12 text-right">
  <input name="button3" class="btn btn-sm btn-info" onclick="ex_subject_addRow()" title="Add Row" value="+" type="button">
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
         	<input name="st_id" type="hidden" class="form-control"  value="'.$st_id.'"/>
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
