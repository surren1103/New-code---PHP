<?PHP 
// session_start();
// if(!$_SESSION['empusername_login']){
// header("location:logout");
// }
include_once('widget.php');
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
if($_SERVER['REQUEST_METHOD']=='GET')
{
$search_str=$_GET['search_str'];
$flag=$_GET['flag'];

if($flag==1)
{
echo searchByRollNo($search_str, 1,  $student_id);
}
else if($flag==2)
{
echo searchByRollNo($search_str, 2,  $student_id);
}
else if($flag==3)
{
echo searchByRollNo($search_str, 3,  $student_id);
}
else if($flag==4)
{
$s_id=$_GET['sid'];
$sql_sub="SELECT A.id,  B.course_name FROM student_profile_tb AS A INNER JOIN basic_setup_course_tb AS B ON A.course_id=B.id WHERE A.del=1  AND A.id='$s_id' AND B.id";
$result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
while(($row_section=mysqli_fetch_array($result_sub))!=false)
{
$s_id=$row_section[0];
$course_name=$row_section[1];
$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];
$student_subject_details=call_student_details($s_id,$academic_year_array[$course_name]);
}
if($student_subject_details=='')
$student_subject_details="<p class='wrong'>No details found...</p>";
echo $student_subject_details;
}
else if($flag==5)
{
  $block_no=$_GET['block_no'];
//$t_result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $t_sql);
$t_result = false;
if (!empty($t_sql)) {
    $t_result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $t_sql);
}

if ($t_result && mysqli_num_rows($t_result) > 0) {
    // ... use the rows
}
$t_location='<select name="room_no[]" id="room_no[]" class="form-control"  ><option value="">---Select---</option>';
if($block_no && is_numeric($block_no)){
$room_query="SELECT * FROM hostel_rooms_tb  where  del =1 AND block_id='$block_no' ORDER BY room_id ASC" ;
$room_result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $room_query);
while(($room_rows = mysqli_fetch_array($room_result)) != false)
  {
  $rmid = $room_rows['id'];
  $room_id = $room_rows['room_id'];
  $room_name = $room_rows['room_name'];

  $t_location.='<option value="'.$rmid.'">'.trim(($room_id?$room_id.":":"").' '.$room_name).'</option>';
}}

$t_location.='</select>';
  echo $t_location;
}
}

function searchByRollNo($search_input, $soption, $student_id)
{
  $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
  $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
  $row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];
  $course_name_array=array();
  $sql_course='SELECT id, course_name FROM basic_setup_course_tb WHERE  del=1   ORDER BY c_order ASC';
  $result_course=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_course);
  while(($row_course=mysqli_fetch_array($result_course))!=false)
  {
  $course_ref_id=$row_course['id'];
  $course_name_ref=$row_course['course_name'];
  $course_name_array[$course_ref_id]=$academic_year_array[$course_name_ref];
  }

  $sql_sub='';
  if($soption==1 && $search_input)
  {
  $search_input_temp=explode(',',$search_input);
  for($i=0;$i<sizeof($search_input_temp);$i++)
  {
  $search_input_temp[$i]=trim($search_input_temp[$i]);
  if($search_input_temp[$i]!='')
  {
  $search_input_list.= ' register_no="'.$search_input_temp[$i].'" OR';
  }
  }
  if($search_input_list)
  {
  $search_input_list=substr($search_input_list,0,-2);
  $search_input_list=" AND ( $search_input_list ) ";
  $sql_sub="SELECT id, academic_year, register_no, student_name, student_initial, course_id FROM student_profile_tb WHERE del=1  $search_input_list ORDER BY student_name ASC, student_initial ASC";
  }
  }
  else if($soption==2 && $search_input)
  {
    $ref_search_course_temp=explode('___',$search_input);
    $search_course=$ref_search_course_temp[0];
    $s_admission_year=$ref_search_course_temp[1];
    $s_admission_batch=$ref_search_course_temp[2]; 
    $academic_year_ref=$course_name_array[$search_course][$s_admission_batch];
    if($search_course && $s_admission_year && $s_admission_batch)
    {

      $sql_sub="SELECT A.id, A.academic_year, A.register_no, A.student_name, A.student_initial, A.course_id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND B.del=1 AND A.course_id='$search_course' AND B.course_id='$search_course' AND B.academic_year='$academic_year_ref' AND B.academic_batch='$s_admission_batch' AND B.current_year='$s_admission_year' ORDER BY   A.student_name ASC, A.student_initial ASC";

    }
  }
  else if($soption==3 && $search_input)
  {
    $ref_search_course_temp=explode('___',$search_input);
    $search_course=$ref_search_course_temp[0];
    $s_admission_year=$ref_search_course_temp[1];
    if($search_course && $s_admission_year)
    {
      $sql_sub="SELECT id, academic_year, register_no, student_name, student_initial, course_id FROM student_profile_tb WHERE del=1 AND course_id='$search_course' AND academic_year='$s_admission_year' ORDER BY   student_name ASC, student_initial ASC";
    }
  }

  $student_subject_details='';
  if($sql_sub)
  {
  //$result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
  $result_sub = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub ?? '');
  $counter=0;
  while(($row_section=mysqli_fetch_array($result_sub))!=false)
    {
        $s_id=$row_section[0];
  			$academic_year=$row_section[1];
  			$register_no=$row_section[2];
  			$student_name=$row_section[3];
  			$student_initial=$row_section[4];
  			$course_id=$row_section[5];
  			$student_name=stripslashes($student_name);
  			$student_initial=stripslashes($student_initial);
        $st_color=$bclass='';
        $pcheck=checkstudentacademic($s_id,$course_name_array[$course_id]);
if( $pcheck==1 ) $bclass=' filled';
        /*if( $pcheck==1 )
        {*/
  			if(($counter==0 && $student_id=='') || ($student_id==$s_id))
  			{
  			$student_subject_details=call_student_details($s_id,$course_name_array[$course_id]);
        $st_color=' style="color:#7AB12C;"';
  			}
  			$subject_details.='<button type="button" onclick="getStudent(\''.$s_id.'\')" id="st_'.$s_id.'" class="btn_result'.$bclass.'" '.$st_color.'>'.$register_no.' - '.trim($student_name.' '.$student_initial).'</button>';
  			$counter++;
      //}
    }
  }

  if($student_subject_details=='')
  $student_subject_details="<p class='text-danger'>No details found...</p>";
  return $subject_details."^^^^^".$student_subject_details;
}

function checkstudentacademic($s_id,$academic_year_ref)
{
$sql_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_hostel_tb WHERE s_id='$s_id' AND del=1"));
  //$sql_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND B.del=1 AND A.id='$s_id' AND B.academic_year='$academic_year_ref' AND  B.student_boarding=1"))+0;
  if($sql_count==0)
  return "0";
  else
  return "1";
}
function call_student_details($s_id,$academic_year_ref)
{
$sql_stu="SELECT * FROM student_profile_tb WHERE del=1 and id='$s_id' ";
$result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_stu);

if(mysqli_num_rows($result_stu)>0)
{
  $row_stu=mysqli_fetch_array($result_stu);
  $u_sid=$row_stu['id'];
  $u_admission_no=$row_stu['admission_no'];
  $u_admission_date=$row_stu['admission_date'];
  $u_academic_year=$row_stu['academic_year'];
  $u_admission_source=$row_stu['admission_source'];
  $u_course_id=$row_stu['course_id'];
  $u_uregister_no=$row_stu['uregister_no'];
  $u_register_no=$row_stu['register_no'];
  $u_student_photo =$row_stu['student_photo'];
  $u_student_name=$row_stu['student_name'];
  $u_student_initial=$row_stu['student_initial'];
  $u_sms_mobile=$row_stu['sms_mobile'];
/*
  $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$s_id' AND academic_year='$academic_year_ref' AND course_id='$u_course_id'");
  $row_ac=mysqli_fetch_array($sql_ac);
  $ua_id =$row_ac['id'];
  $ua_current_year=$row_ac['current_year'];
  $ua_student_activity=$row_ac['student_activity'];
  $ua_student_boarding=$row_ac['student_boarding'];
  $ua_student_transport=$row_ac['student_transport'];
  $ua_academic_type=$row_ac['academic_type'];
  $u_student_activity=explode(',', $ua_student_activity);
*/
$ua_student_boarding=1;
 if($ua_student_boarding==1)
{
  $sql_course=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT degree_name, department_name, course_duration FROM basic_setup_course_tb WHERE  del=1 AND id="'.$u_course_id.'"');
  $row_course=mysqli_fetch_array($sql_course);
  $degree_name=$row_course['degree_name'];
  $department_name=$row_course['department_name'];
  $course_duration=$row_course['course_duration'];
  $course_name_ref=$row_course['course_name'];
  $degree_name=stripslashes($degree_name);
  $department_name=stripslashes($department_name);
  if(trim($department_name)!='' && trim($department_name)!='-')
  $department_name=' - '.$department_name;
  else
  $department_name='';
  $u_course_name=$degree_name.$department_name;
  $path1="files/student_idcard/".$u_register_no.".png";
  if(file_exists($path1))
  $student_photo_link="<img src='$path1' width=80 height=100 />";

  ////////////////////////////////Admission //////////////////////////////
  $final_student_profile='
  <input type="hidden" name="student_id"  class="input" value="'.$u_sid.'"/>
  <div class="row"><div class="col-sm-12 student_container2">
'.$hd_input_value.'
<section class="panel">
  <header class="panel-heading">
  Student
  </header>
  <div class="row col-sm-12">
  <div class="form">
     <div class="col-sm-6">
     <div class="form-group ">
    <label class="control-label col-sm-4">
      Name
    </label>
    <div class="col-sm-7">
       '.$u_student_name.' '.$u_student_initial.'
    </div>
    </div>

    <div class="form-group ">
    <label class="control-label col-sm-4">
      Roll No
    </label>
    <div class="col-sm-7">
      '.$u_register_no.'
    </div>
    </div>

    <div class="form-group ">
    <label  class="control-label col-sm-4">
      Course <br><br>
    </label>
    <div class="col-sm-8">'.$u_academic_year.' | '.$u_course_name.' </div>
    </div>
    
    <div class="form-group " >
    <label  class="control-label col-sm-4">
      SMS Mobile No. <br><br>
    </label>
    <div class="col-sm-4"> <input name="sms_mobile" type="text" class="form-control" id="sms_mobile" value="'.$u_sms_mobile.'"/></div>
    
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
  Hostel
  </header>
    <div class="panel-body">
  <div class="form">
  <div class="form-group "><div class="col-sm-12">
  <table  id="transportTable" class="table table-bordered">
    <tr bgcolor="#CCCCCC">
        <td width="10%" height="30" nowrap >Join</td>
        <td width="20%" nowrap >Year</td>
        <td width="25%" nowrap >Block No </td>
        <td width="15%" nowrap >Room No</td>
        <td width="10%" nowrap >From  </td>
        <td width="10%" nowrap >To  </td>
        <td width="5%" nowrap >Discon. </td>
        <td width="10%" nowrap >Reason </td>
        <td width="5%" nowrap >Del </td>
    </tr>
      ';
  $t_sql="select * from hostel_blocks_tb where del=1 AND block_type='Hostel' ORDER BY block_name ASC";
  $t_result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $t_sql);
  $block_name_array=array();
  while(($t_row=mysqli_fetch_array($t_result)))
  {
  $t_bid=$t_row['id'];
  $t_b_id=$t_row['block_id'];
  $t_b_name=$t_row['block_name'];
  $block_name_array[0][]=$t_bid;
  $block_name_array[1][]=trim(($t_b_id?$t_b_id.":":"").' '.$t_b_name);
  }
  $discontinue_reason_array=array('Shifting','Rejoin');
  $to_month_limit='';
  $transport_result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_hostel_tb WHERE s_id='$u_sid' AND del=1 ORDER BY from_month ASC");
  $tot_count=mysqli_num_rows($transport_result);
  if($tot_count>0)
  {
    $bno=0;
    $rcounter=1;

    while(($transport_rows=mysqli_fetch_array($transport_result))!=false)
    {
      $t_id=$transport_rows['id'];
      $t_stay_year=$transport_rows['stay_year'];
      $t_block_no=$transport_rows['block_no'];
      $t_room_no=$transport_rows['room_no'];
      $t_from_month=$transport_rows['from_month'];
      $t_to_month=$transport_rows['to_month'];
      $t_hostel_discontinue=$transport_rows['hostel_discontinue'];
      $t_discontinue_reason=$transport_rows['discontinue_reason'];
      $join_reason=$transport_rows['join_reason'];

      $label_name_array=array();
      $label_name_array=array($join_reason, $t_block_no, $t_room_no, date('d-m-Y',strtotime($t_from_month)), date('d-m-Y',strtotime($t_to_month)), $t_hostel_discontinue, $t_discontinue_reason,);
      if($t_hostel_discontinue==1)
      $label_name_array[5]='Yes';
      else
      $label_name_array[5]='-';
      if($t_hostel_discontinue==1 || $tot_count!=($bno+1))
      {
      $disable_option='display:none;';
      }
      else
      {
      $disable_option='';
      $label_name_array[5]='';
      $label_name_array[6]='';
      }
$fee_paid_month=$fee_month_details_array[$t_from_month];

if($disable_option!='' || $tot_count!=$rcounter)
$hide_option=' display:none;';
else {
  $hide_option='';
  $label_name_array[0]='';
  $label_name_array[1]='';
  $label_name_array[2]='';
}
///////////////////////////Year/////////////////////////////
$year_details='<select name="curr_year[]" id="curr_year[]" class="form-control"  >
<option value="">---Select---</option>';
for($y=1;$y<=5;$y++)
{
if($y==$t_stay_year)
{
  $year_details.='<option value="'.$y.'" selected="selected">'.$y.' Year</option>';
}
else
$year_details.='<option value="'.$y.'" >'.$y.' Year</option>';
}
$year_details.='</select>';

////////////////////Bus Details////////////////////////////
$block_name_details='<select name="block_no[]" id="block_no[]" class="form-control"  style="width:100px;'.$hide_option.'" onchange="CallHostelDetail(this.value , '.$bno.')" >
<option value="">---Select---</option>';
for($b=0;$b<sizeof($block_name_array[0]);$b++)
{
if(trim(strtolower($block_name_array[0][$b]))==trim(strtolower($t_block_no)))
{
  if($label_name_array[1])
  $label_name_array[1]=$block_name_array[1][$b];
  $block_name_details.='<option value="'.$block_name_array[0][$b].'" selected="selected">'.$block_name_array[1][$b].'</option>';
}
else
$block_name_details.='<option value="'.$block_name_array[0][$b].'">'.$block_name_array[1][$b].'</option>';
}
$block_name_details.='</select>';
//////////////////Stopping Details///////////////////////////
$stop_sql="select stoping_details, trip_count from transport_tb where del=1 AND transport_number='$t_block_no'";
$stop_result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $stop_sql);
$t_row=mysqli_fetch_array($stop_result);
$t_s_name=$t_row['stoping_details'];
$t_s_count=$t_row['trip_count'];
$room_name_details='<select name="room_no[]" id="room_no[]" class="form-control"  style="width:100px;'.$hide_option.'">
<option value="">---Select---</option>';
$room_query="SELECT * FROM hostel_rooms_tb  where  del =1 AND block_id='$t_block_no' ORDER BY room_id ASC" ;
$room_result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $room_query);
while(($room_rows = mysqli_fetch_array($room_result)) != false)
  {
  $rmid = $room_rows['id'];
  $room_id = $room_rows['room_id'];
  $room_name = $room_rows['room_name'];
  if($t_room_no==$rmid)
  {
    if($label_name_array[2])
    $label_name_array[2]=trim(($room_id?$room_id.":":"").' '.$room_name);
  $room_name_details.='<option value="'.$rmid.'" selected="selected">'.trim(($room_id?$room_id.":":"").' '.$room_name).'</option>';
}
  else
  $room_name_details.='<option value="'.$rmid.'">'.trim(($room_id?$room_id.":":"").' '.$room_name).'</option>';
}

$room_name_details.='</select>';
////////////////Up AND Down/////////////////////////////
$t_hostel_discontinue_details='';
if($t_hostel_discontinue==1)
$t_hostel_discontinue_details=' checked="checked" ';

////////////////////From and To Month////////////////////////////////////////////
$from_month_details='';
$to_month_details='';
if($t_from_month!='0000-00-00' && $t_from_month)
$t_from_month=date('d-m-Y',strtotime($t_from_month));
else
$t_from_month='';
if($t_to_month!='0000-00-00' && $t_to_month)
{
  $to_month_limit=date('d-m-Y',strtotime($t_to_month));
  $t_to_month=date('d-m-Y',strtotime($t_to_month));
}
else
$t_to_month='';

$from_month_details='<input name="from_month[]" id="from_month_'.($rcounter-1).'" class="form-control calendar" size="10" value="'.$t_from_month.'" >';
$to_month_details='<input name="to_month[]" id="to_month_'.($rcounter-1).'" class="form-control calendar" size="10" value="'.$t_to_month.'" >';


if($bno==0)
$join_reason_details='<input type="hidden" name="join_reason[]" id="join_reason[]"/>';
else
{
    $join_reason_details='<select name="join_reason[]" id="join_reason[]" class="form-control" style="width:50px; '.$hide_option.'">';
    if($t_hostel_discontinue_ref==1)
    {
    if($join_reason=='Rejoin')
    $join_reason_details.='<option value="Rejoin" selected="selected">Rejoin</option>';
    else
    $join_reason_details.='<option value="Rejoin">Rejoin</option>';
    }
    else
    {
    if($join_reason=='Shifting')
    $join_reason_details.='<option value="Shifting" selected="selected">Shifting</option>';
    else
    $join_reason_details.='<option value="Shifting">Shifting</option>';
    }
    $join_reason_details.='</select>';
}
$t_hostel_discontinue_ref=$t_hostel_discontinue;
$discontinue_reason_details='';
$style_option='';

if($t_hostel_discontinue==0)
$style_option=' style="visibility:hidden;"';




if($bno%2==1)
$bgcolors=' bgcolor="#F4F4F4" ';
else
$bgcolors='';





//  $sql_feepay="SELECT id FROM   student_fee_academic_tb WHERE del=1 AND academic_year='$a_year' AND admission_no='$s_admin_no' AND fee_id LIKE 't_%' AND fee_type='$fee_paid_month' ORDER BY id DESC ";
//  $row_feepay=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_feepay));
//  if($row_feepay==0)
//  {
if($rcounter==$tot_count)
$row_feepay_delete='	<a class="btn btn-sm btn-danger padding_8" title="Trash"  data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$t_id.'\'"><i class="icon-trash " ></i></a> ';
//}
//  else
//  {
//  $row_feepay_delete='';
//  }



$rcounter++;
$final_student_profile.='<tr '.$bgcolors.'>
 <td height="40"  id="join_reason_span_'.$bno.'"  nowrap>'.$join_reason_details.$label_name_array[0].'<input name="t_id[]" type="hidden" class="form-control" id="t_id[]" value="'.$t_id.'"/></td>
 <td >'.$year_details.'</td>
          <td height="30" >'.$block_name_details.$label_name_array[1].'</td>
          <td id="room_no_span_'.$bno.'"  nowrap>'.$room_name_details.$label_name_array[2].'</td>
          <td nowrap>'.$from_month_details.'</td>
          <td nowrap>'.$to_month_details.'</td>
          <td nowrap align="center"><input  name="hostel_discontinue['.$bno.']"  id="hostel_discontinue['.$bno.']" type="checkbox" value="1" '.$t_hostel_discontinue_details.' onclick="call_discon('.$bno.')"  style="'.$disable_option.'"/> '.$label_name_array[5].'</td>
          <td id="discontinu_span_'.$bno.'" '.$style_option.' nowrap><input type="text" name="discontinue_reason[]" id="discontinue_reason[]" class="form-control" value="'.$t_discontinue_reason.'" size="20"  style="'.$disable_option.'"/>'.$label_name_array[6].'</td>
      <td>'.$row_feepay_delete.'</td>
        </tr>';
    $bno++;
  }

   }
   else
   {
////////////////////Bus Details////////////////////////////
$block_name_details='<select name="block_no[]" id="block_no[]" class="form-control"   onchange="CallHostelDetail(this.value , 0)"><option value="">---Select---</option>';
for($b=0;$b<sizeof($block_name_array[0]);$b++)
$block_name_details.='<option value="'.$block_name_array[0][$b].'">'.$block_name_array[1][$b].'</option>';
$block_name_details.='</select>';
//////////////////Stopping Details///////////////////////////
$room_name_details='<select name="room_no[]" id="room_no[]" class="form-control"  ><option value="">---Select---</option> </select>';
////////////////////From and To Month////////////////////////////////////////////
$from_month_details='';
$to_month_details='';

$from_month_details='<input name="from_month[]" id="from_month_0" class="form-control calendar" size="10" >';
$to_month_details='<input name="to_month[]" id="to_month_0" class="form-control calendar" size="10" >';





$final_student_profile.='<tr>
          <td height="40" id="join_reason_span_0"><input type="hidden" name="join_reason[]" id="join_reason[]"/></td>
          <td>'.$year_details.'</td>
          <td height="30">'.$block_name_details.'</td>
          <td id="room_no_span_0">'.$room_name_details.'</td>
          <td>'.$from_month_details.'</td>
          <td>'.$to_month_details.'</td>
      <td><input  name="hostel_discontinue[0]" id="hostel_discontinue[0]" type="checkbox" value="1"  onclick="call_discon(0)" /></td>
     <td id="discontinu_span_0"  style="visibility:hidden;" nowrap>
     <input type="text" name="discontinue_reason[]" id="discontinue_reason[]" class="form-control" size="20" /></td>
     <td></td>
        </tr>';

   }



////////////////////Bus Details////////////////////////////
$transport_name_temp='<option value="">---Select---</option>';
for($b=0;$b<sizeof($block_name_array[0]);$b++)
$transport_name_temp.='<option value="'.$block_name_array[0][$b].'">'.$block_name_array[1][$b].'</option>';
$transport_name_temp.='</select>';



  $final_student_profile.='
</table>
  <textarea name="blockname_details" id="blockname_details" style="width:10px; height:10px; display:none;">'.htmlentities($transport_name_temp).'</textarea>
  <textarea name="monthname_details" id="monthname_details" style="width:10px; height:10px; display:none;">'.htmlentities($month_details_temp).'</textarea>

    <div class="col-sm-12 text-right">
    ';
if($to_month_limit!='')
$final_student_profile.='<input name="button" type="button" class="btn btn-sm btn-info" onclick="addRow()" value="+" />';
    $final_student_profile.='
  </div>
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
    </div>  </div>  </div>
    </section>
    </div>
  </div>

  ';


return  $final_student_profile;

}

}



return  '';
}








?>
