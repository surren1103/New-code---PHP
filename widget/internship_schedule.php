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
  if($_POST['Submit']=='Update')
  {

  $int_course=$_POST['int_course'];
  $int_ayear=$_POST['int_ayear'];
  $int_cyear=$_POST['int_cyear'];
  $int_cacademic=$_POST['int_cacademic'];
  $int_batch=$_POST['int_batch'];
  $int_course=addslashes($int_course);
  $int_ayear=addslashes($int_ayear);
  $int_cyear=addslashes($int_cyear);
  $int_cacademic=addslashes($int_cacademic);
  $int_batch=addslashes($int_batch);


    if($int_course && $int_ayear && $int_cyear && $int_cacademic && $int_batch){
      mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE internship_timetable SET del=0,  updated_by= '$a_username', updated_ip= '$a_user_ip', updated_dt = '$a_user_dt' WHERE del=1 AND course_id ='$int_course' AND academic_year ='$int_ayear' AND current_year ='$int_cyear' AND academic_type ='$int_cacademic' AND batch_no='$int_batch' ");

      $department=$_POST['department'];
      $from_date=$_POST['from_date'];
      $to_date=$_POST['to_date'];
      $from_time=$_POST['from_time'];
      $to_time=$_POST['to_time'];
      $room_no=$_POST['room_no'];
      $g_id=$_POST['g_id'];
      for($i=0;$i<=sizeof($department);$i++)
      {
      $final_dept=$department[$i];
      $final_fdate=$from_date[$i];
      $final_tdate=$to_date[$i];

      $final_ftime=$from_time[$i];
      $final_ttime=$to_time[$i];
      $final_rno=$room_no[$i];
      $final_gid=$g_id[$i];
      $final_dept=addslashes($final_dept);
      $final_rno=addslashes($final_rno);
      $final_gid=addslashes($final_gid);
      if($final_ftime)$final_ftime=addslashes($final_ftime.':00');
      if($final_ttime)$final_ttime=addslashes($final_ttime.':00');
      if($final_fdate)
      $final_fdate=date('Y-m-d',strtotime($final_fdate));
      if($final_tdate)
      $final_tdate=date('Y-m-d',strtotime($final_tdate));


            if($final_dept ){
            if($final_gid=='')
            {
            $sql_query="INSERT INTO internship_timetable(course_id, academic_year, current_year, academic_type, batch_no, department, from_date, to_date, from_time, to_time,  room_no, created_dt, created_ip, created_by) VALUES ('$int_course', '$int_ayear', '$int_cyear', '$int_cacademic', '$int_batch', '$final_dept', '$final_fdate', '$final_tdate', '$final_ftime', '$final_ttime', '$final_rno',  '$a_user_dt', '$a_user_ip', '$a_username') ";
            $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);



            }
            else {
            $sql_query='UPDATE internship_timetable SET
            course_id= "'.$int_course.'",
            academic_year= "'.$int_ayear.'",
            current_year= "'.$int_cyear.'",
            academic_type="'.$int_cacademic.'",
            batch_no= "'.$int_batch.'",
            department= "'.$final_dept.'",
            from_date= "'.$final_fdate.'",
            to_date= "'.$final_tdate.'",
            from_time= "'.$final_ftime.'",
            to_time= "'.$final_ttime.'",
            room_no= "'.$final_rno.'",
            del= "1",
            updated_by= "'.$a_username.'",
            updated_ip= "'.$a_user_ip.'",
            updated_dt = "'.$a_user_dt.'"
            where id ="'.$final_gid.'"';
            $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
            }
          }
    }

    }



  if($result)
  {
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are added...</div>';
  $log_object=array($url_ref,'Update','Successful',$int_course.', '.$int_ayear.', '.$int_cyear.', '.$int_cacademic.', '.$int_batch,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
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
$course_name_ref=$_POST['course_name'];
$batch_no_ref=$_POST['batch_no'];

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>
<style>
.marks{ width:50px; padding-left:5px; padding-right:2px;}
.ms-drop {width: 250px; }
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
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>


    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >


       <section class="panel">
       <header class="panel-heading">
       <?PHP echo $fbatch_no ?>
       </header>
       <div class="panel-body">
       <div class="form">

         <div class="form-group ">
             <label for="course_name" class="control-label col-sm-2">Course & Academic year <span class="text-danger" >*</span></label>
             <div class="col-sm-3">
               <select name="course_name" id="course_name" class="form-control" style="width:250px;" onchange="<?PHP echo $bstr ?> this.form.submit();">
          <option value="">--Select Course--</option>
          <?PHP
          $ref_course_id='';
          $ref_academic_year='';
          $ref_course_name='';
          $ref_academic_type='';
          $ref_semester_name='';
          $ref_batch_no='';

           $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND course_name="U.G" ORDER BY c_order ASC';
             $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);

             while(($row_section=mysqli_fetch_array($result_section))!=false)
               {
                $c_id=$row_section['id'];
                $course_name=$row_section['course_name'];
                $full_part_time=$row_section['full_part_time'];
                $degree_name=$row_section['degree_name'];
                $degree_short_name=$row_section['degree_short_name'];
                $department_name=$row_section['department_name'];
                $department_short_name=$row_section['department_short_name'];
                $year_of_start=$row_section['year_of_start'];
                $course_duration=$row_section['course_duration'];

                $degree_name=stripslashes($degree_name);
                $course_duration=stripslashes($course_duration);
                $department_name=stripslashes($department_name);
                $full_part_time=stripslashes($full_part_time);

                if(trim($department_name)!='' && trim($department_name)!='-')
                $department_name=' - '.$department_name;
                else
                $department_name='';
                 if($full_part_time=='Full Time')
                $full_part_time='FT';
                else
                $full_part_time='PT';
                if($year_of_start<ATT_EOS)
                $year_of_start=ATT_EOS;
                 
                 
                $a_year_temp1=explode('-',$academic_year_array[$course_name]['regular']);
               $a_year_1=$a_year_temp1[0];
                 echo '<optgroup label="'.$course_name.' | '.$degree_name.$department_name.' | '.$full_part_time.$self_finance_label.' | Regular">';

                 for($i=$a_year_1;$i>=$year_of_start;$i--)
                 {
                    $ac_year=$i.'-'.($i+1);

                    if($course_name_ref==$c_id.'___'.$ac_year.'___regular')
                    {
                    $ref_course_id=$c_id;
                    $ref_academic_year=$ac_year;
                    $ref_course_name=$course_name;
                    $ref_academic_type='regular';
                    $ref_semester_name=$course_duration;
                    echo '<option value="'.$c_id.'___'.$ac_year.'___regular" selected="selected">'.$degree_name.$department_name.' | '.$ac_year.' | Regular</option>';
                    }
                    else
                    echo '<option value="'.$c_id.'___'.$ac_year.'___regular">'.$degree_name.$department_name.' | '.$ac_year.'</option>'; 
                } 
                echo '</optgroup>';
                 
                 
                 
                 
                 
                 $a_year_temp1=explode('-',$academic_year_array[$course_name]['additional']);
                 $a_year_1=$a_year_temp1[0];
                 echo '<optgroup label="'.$course_name.' | '.$degree_name.$department_name.' | '.$full_part_time.$self_finance_label.' | Additional">';

                 for($i=$a_year_1;$i>=$year_of_start;$i--)
                 {
                    $ac_year=$i.'-'.($i+1);

                    if($course_name_ref==$c_id.'___'.$ac_year.'___additional')
                    {
                    $ref_course_id=$c_id;
                    $ref_academic_year=$ac_year;
                    $ref_course_name=$course_name;
                    $ref_academic_type='additional';
                    $ref_semester_name=$course_duration;
                    echo '<option value="'.$c_id.'___'.$ac_year.'___additional" selected="selected">'.$degree_name.$department_name.' | '.$ac_year.' | Additional</option>';
                    }
                    else
                    echo '<option value="'.$c_id.'___'.$ac_year.'___additional">'.$degree_name.$department_name.' | '.$ac_year.'</option>'; 
                } 
                echo '</optgroup>';
                 
                 
               }
               ?>
           </select>
             </div>
         </div>




         <?PHP
         if($ref_academic_year!=''  && $ref_course_name!='' && $ref_course_id!=''   && $ref_semester_name!='' && $ref_academic_type!='')
         {

         $a_year_temp=$ref_academic_year;
         $course_name=$ref_course_name;
         $degree_name=$ref_course_id;
         $semester_name=$ref_semester_name;
         $academic_type=$ref_academic_type;

         $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM basic_subject_batch_tb WHERE course_id="'.$degree_name.'" AND academic_year="'.$a_year_temp.'" AND current_year="'.$semester_name.'" AND academic_type="'.$academic_type.'" AND del=1 ORDER BY batch_no+0 DESC LIMIT 0,1'));
         $total_batch_ref=1;
         if($sql_batch[0]>0)
         $total_batch_ref=$sql_batch[0];
         else
         $total_batch_ref=1;

         ?>
           <div class="form-group ">
               <label   class="control-label col-sm-2">Batches <span class="text-danger" >*</span></label>
               <div class="col-sm-10">
                 <?PHP
                 $batch='A';
                 $fbatch_no='';
                  for($i=1;$i<=$total_batch_ref;$i++)
                  {
                  if($batch_no_ref==$i){
                 $fbatch_no='Batch '.$batch;
                 $ref_batch_no=$i;
                  echo '<label><input name="batch_no" type="radio" id="batch_no"  value="'.$i.'" onclick="this.form.submit();" checked> '.$batch.' &nbsp; </label> ';
               }
                  else
                  echo '<label><input name="batch_no" type="radio" id="batch_no"  value="'.$i.'" onclick="this.form.submit()"> '.$batch.' &nbsp; </label> ';
                 $batch++;
                  }
                 ?>

               </div>
       </div>



         <?PHP  }
         ?>
         <?PHP if($ref_batch_no) { ?>

<?PHP
$final_department_str='';
$department_array=array();
$sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Internship Department"  AND del!=0 ORDER BY category_order ASC');
while(($row_section=mysqli_fetch_array($sql_section))!=false)
{
$a_id=$row_section['id'];
$category_name=$row_section['category_name'];
$department_array[$a_id]=$category_name;
$final_department_str.='<option value="'.$a_id.'">'.$category_name.'</option>';
}
$sql_section='SELECT * FROM blocks_tb WHERE  del=1   ORDER BY block_name ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
$block_details_array=array();
$block_details_string='';
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
   $block_id=$row_section['id'];
   $blocks_name=$row_section['block_name'];
   $blocks_name=stripslashes($blocks_name);
   $sql_sroom='SELECT * FROM rooms_tb WHERE  del=1  AND block_id="'.$block_id.'" ORDER BY room_name ASC';
   $result_sroom=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sroom);
   if(mysqli_num_rows($result_sroom)>0){
   $block_details_array[$block_id]['name']=$blocks_name;
   $block_details_string.='<optgroup label="'.$blocks_name.'">';
   while(($row_sroom=mysqli_fetch_array($result_sroom))!=false)
   {
     $r_room_id=$row_sroom['id'];
     $r_room_name= $row_sroom['room_name'];
     $r_room_name=stripslashes($r_room_name);
     $block_details_array[$block_id]['room'][$r_room_id]=$r_room_name;
     $block_details_string.='<option value="'.$r_room_id.'">'.$r_room_name.'</option>';
   }
   $block_details_string.='</optgroup>';
   }

}


$final_student_profile.='
<input type="hidden" name="int_course" value="'.$degree_name.'" />
<input type="hidden" name="int_ayear" value="'.$a_year_temp.'" />
<input type="hidden" name="int_cyear" value="'.$semester_name.'" />
<input type="hidden" name="int_cacademic" value="'.$academic_type.'" />
<input type="hidden" name="int_batch" value="'.$ref_batch_no.'" />
 <div class="form-group ">
 <div class="col-sm-9"><table width="700" cellpadding="3" cellspacing="0" id="internshipTable" class="table table-bordered">
<tr bgcolor="#DDDDDD">
<td width="5%" valign="middle" nowrap="nowrap" rowspan="2">S.No.</td>
<td width="30%"  valign="middle" nowrap="nowrap" rowspan="2">Department</td>
<td width="15%" valign="middle" nowrap="nowrap" rowspan="2">From</td>
<td width="15%"  height="15" valign="middle" nowrap="nowrap" rowspan="2">To</td>
<td width="20%" colspan="2">Timings (24 hrs format)</td>
<td width="10%" valign="middle" nowrap="nowrap" rowspan="2">Room No</td>
<td width="5%" rowspan="2"></td>
</tr>
<tr bgcolor="#DDDDDD">
<td width="10%" valign="middle" nowrap="nowrap">In</td>
<td width="10%"  height="15" valign="middle" nowrap="nowrap">Out</td>
</tr>
';
$sql_group="SELECT * FROM internship_timetable  WHERE del=1 AND   course_id='$degree_name' AND academic_year='$a_year_temp' AND current_year='$semester_name' AND academic_type='$academic_type' AND batch_no='$ref_batch_no' ORDER BY from_date ASC";
$result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
if(mysqli_num_rows($result_group)>0)
{
$ecounter=0;
while(($row_group=mysqli_fetch_array($result_group))!=false)
{
$g_id=$row_group['id'];
$g_department=$row_group['department'];
$g_from_date=$row_group['from_date'];
$g_to_date=$row_group['to_date'];
$g_from_time=$row_group['from_time'];
$g_to_time=$row_group['to_time'];
$g_room_no=$row_group['room_no'];


if($g_from_date && $g_from_date!='0000-00-00')
$g_from_date=date('d-m-Y',strtotime($g_from_date));
else
$g_from_date='';

if($g_to_date && $g_to_date!='0000-00-00')
$g_to_date=date('d-m-Y',strtotime($g_to_date));
else
$g_to_date='';
$g_from_time=substr($g_from_time,0,-3);
$g_to_time=substr($g_to_time,0,-3);



$temp_dept_str='';
foreach($department_array as  $d_id => $d_label)
{
if($d_id==$g_department)
$temp_dept_str.='<option value="'.$d_id.'"  selected>'.stripslashes($d_label).'</option>';
else
$temp_dept_str.='<option value="'.$d_id.'" >'.stripslashes($d_label).'</option>';
}


 $temp_grade_str='';
foreach($grade as  $d_label)
{
if(in_array($d_label,$g_grade_array)==true)
$temp_grade_str.='<option value="'.$d_label.'"  selected>'.ucwords($d_label).'</option>';
else
$temp_grade_str.='<option value="'.$d_label.'" >'.ucwords($d_label).'</option>';
}

$room_details='';
foreach($block_details_array as $block_id => $block_details)
{
  $room_details.='<optgroup label="'.$block_details['name'].'">';
  foreach($block_details['room'] as $room_id => $room_name)
  {
  if($g_room_no==$room_id)
  $room_details.='<option value="'.$room_id.'" selected >'.$room_name.'</option>';
  else
  $room_details.='<option value="'.$room_id.'">'.$room_name.'</option>';
 }
  $room_details.='</optgroup>';
}

$final_student_profile.='<tr>
    <td height="30" valign="middle" nowrap="nowrap" >'.($ecounter+1).'</td>
     <td valign="middle" nowrap="nowrap">
     <input name="g_id[]" id="g_id[]" type="hidden" value="'.$g_id.'" />
  <select name="department[]" id="department_'.$ecounter.'"  class="form-control" style="width:150px;"><option value="">--Select--</option>'.$temp_dept_str.'</select></td>
  <td valign="middle" ><input name="from_date[]" id="from_date_'.$ecounter.'" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy"  value="'.$g_from_date.'" /></td>
  <td valign="middle" ><input name="to_date[]" id="to_date_'.$ecounter.'" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy" value="'.$g_to_date.'" /></td>
  <td valign="middle" ><input name="from_time[]" id="from_time_'.$ecounter.'" class="form-control dtime" type="text" maxlength="5" value="'.$g_from_time.'"  /></td>
  <td valign="middle" ><input name="to_time[]" id="to_time_'.$ecounter.'" class="form-control dtime" type="text" maxlength="5" value="'.$g_to_time.'"  /></td>
    <td valign="middle" nowrap="nowrap"><select name="room_no[]" id="room_no_'.$ecounter.'"  class="form-control" style="width:100px;"><option value="">--Select--</option>'.$room_details.'</select></td>
<td><a class="btn btn-sm btn-danger padding_8" title="Trash"   data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$g_id.'\'"><i class="icon-trash " ></i></a></td>
      </tr>';
$ecounter++;
}
}
else
{


$final_student_profile.='<tr>
<td height="30" valign="middle" nowrap="nowrap" >1</td>
<td valign="middle" nowrap="nowrap">
<select name="department[]" id="department_0"  class="form-control" style="width:150px;"><option value="">--Select--</option> '.$final_department_str.'</select></td>
<td valign="middle" ><input name="from_date[]" id="from_date_0" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy"  /></td>
<td valign="middle" ><input name="to_date[]" id="to_date_0" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy" /></td>
<td valign="middle" ><input name="from_time[]" id="from_time_0" class="form-control dtime" type="text" maxlength="5"   /></td>
<td valign="middle" ><input name="to_time[]" id="to_time_0" class="form-control dtime" type="text" maxlength="5"   /></td>
<td><select name="room_no[]" id="room_no_0"  class="form-control" style="width:100px;"><option value="">--Select--</option>'.$block_details_string.'</select></td>
<td></td>
    </tr>';
 }



$final_student_profile.='</table></div></div>
 <div class="form-group ">
  <div class="col-sm-9 text-right">
  <input name="button3" class="btn btn-sm btn-info " onclick="ex_subject_addRow()" title="Add Row" value="+" type="button">
</div></div>';

echo $final_student_profile;
?>



      <div class="form-group ">
    <div class="col-sm-offset-2 col-sm-10 padding-tb15">
<button class="btn  btn-danger" name="Submit" type="submit" value="Update">Save</button>
<input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111) ?>" />
</div>  </div>
<?PHP } ?>
        </div>
       </div>
       </section>




<?PHP   echo $report ?>

                    </form>
                    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>
<textarea id="hd_dept_str" style="display:none;"><?PHP echo htmlentities($final_department_str,ENT_QUOTES); ?></textarea>
<textarea id="hd_room_str" style="display:none;"><?PHP echo htmlentities($block_details_string,ENT_QUOTES); ?></textarea>
 <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker']; ?>
 <script src="internship_schedule.js"></script>

 <?PHP if($final_student_profile) echo '<script>$(document).ready(function() { callDatepicker() });</script>'; ?>
  </body>
</html>
