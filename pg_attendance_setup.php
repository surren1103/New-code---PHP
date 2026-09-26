<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');


$course_name_ref=$_POST['course_name'];
$semester_name_ref=$_POST['semester_name'];

if($_SERVER['REQUEST_METHOD']=='POST'){

     /*** F5 ****/
       $form_reset=$_POST['form_reset'];
       if($_SESSION['check_form_submit']!=$form_reset)
       {
       $_SESSION['check_form_submit']=$form_reset;
     /*** F5 ****/
      
  
       
		if($_POST['delete']=='Confirm')
		{
            $tt_course=$_POST['tt_course'];
            $tt_ayear=$_POST['tt_ayear'];
            $tt_cyear=$_POST['tt_cyear'];
            $tt_cacademic=$_POST['tt_cacademic'];
            
            $tt_course=addslashes($tt_course);
            $tt_ayear=addslashes($tt_ayear);
            $tt_cyear=addslashes($tt_cyear);
            $tt_cacademic=addslashes($tt_cacademic);
            
			$confirm=$_POST['confirm']; 
			$sql_query='UPDATE student_pgatt_time SET
			del= "0",
			updated_dt= "'.$a_user_dt.'",
			updated_ip= "'.$a_user_ip.'",
			updated_by= "'.$a_username.'"
			where course_id= "'.$tt_course.'" AND 
                academic_year= "'.$tt_ayear.'" AND 
                current_year= "'.$tt_cyear.'" AND 
                academic_type="'.$tt_cacademic.'" AND att_group = "'.$confirm.'"';
			$result=mysqli_query($GLOBALS["__CIS_MYSQLI"],  $sql_query);
			if($result)
			{
				$report='<div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are deleted...</div>';
				///////////////Update Log////////////////
				$log_object=array($url_ref, 'Delete', 'Successful',  $confirm, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
				insert_log($log_object);
			}
			else
			{
				$report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
				///////////////Update Log////////////////
				$log_object=array($url_ref,'Delete', 'Unsuccessful', $search_category.' - '.$confirm, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
				insert_log($log_object);
			}
		}
		else if($_POST['Submit']=='Update')
		{

		$g_id=$_POST['g_id'];
		$group_id=$_POST['group_id'];
		$from_date=$_POST['from_date'];
		$to_date=$_POST['to_date'];
		$from_time=$_POST['from_time'];
		$to_time=$_POST['to_time']; 
        $troom_no=$_POST['troom_no'];
            
        $tt_course=$_POST['tt_course'];
        $tt_ayear=$_POST['tt_ayear'];
        $tt_cyear=$_POST['tt_cyear'];
        $tt_cacademic=$_POST['tt_cacademic'];
            
        $tt_course=addslashes($tt_course);
        $tt_ayear=addslashes($tt_ayear);
        $tt_cyear=addslashes($tt_cyear);
        $tt_cacademic=addslashes($tt_cacademic);

	 

		if($tt_course && $tt_ayear && $tt_cyear && $tt_cacademic){

			for($i=0;$i<sizeof($group_id);$i++)
			{
				$att_group=addslashes($group_id[$i]);
				$from_date_ref='';
				if($from_date[$i])
				$from_date_ref=date('Y-m-d',strtotime($from_date[$i]));
				$to_date_ref='';
				if($to_date[$i])
				$to_date_ref=date('Y-m-d',strtotime($to_date[$i]));

				$from_time_ref=addslashes($from_time[$i]);
				$to_time_ref=addslashes($to_time[$i]);
				$room_no_ref=addslashes($troom_no[$i]);

                
				 


				$att_days_id="att_days_".$i;
				$att_days_list=$_POST[$att_days_id];
				$g_id_list=explode(',',addslashes($g_id[$i]));

				if($att_group=='')
				{
				$sql_row=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],  "SELECT att_group  FROM student_pgatt_time  WHERE del=1 ORDER BY att_group+0 DESC, att_group DESC"));
				$att_group=$sql_row[0]+1;
				}
				else {
				$sql = 'UPDATE student_pgatt_time SET
				del= "0",
				updated_dt= "'.$a_user_dt.'",
				updated_ip= "'.$a_user_ip.'",
				updated_by= "'.$a_username.'"
				where course_id= "'.$tt_course.'" AND 
                academic_year= "'.$tt_ayear.'" AND 
                current_year= "'.$tt_cyear.'" AND 
                academic_type="'.$tt_cacademic.'" AND 
                att_group = "'.$att_group.'" AND del=1';
                    
				$result=mysqli_query($GLOBALS["__CIS_MYSQLI"],  $sql);
				}
				for($a=0;$a<sizeof($att_days_list);$a++)
				{
				$att_days=addslashes($att_days_list[$a]);
				if($g_id_list[$a]=='')
				{
				$sql="INSERT INTO student_pgatt_time( course_id, academic_year, current_year, academic_type, att_group, from_date, to_date, days, from_time,  to_time, room_no, created_dt, created_ip, created_by) VALUES ('$tt_course', '$tt_ayear', '$tt_cyear', '$tt_cacademic','$att_group','$from_date_ref','$to_date_ref', '$att_days', '$from_time_ref', '$to_time_ref', '$room_no_ref', '$a_user_dt', '$a_user_ip', '$a_username')";
				$result=mysqli_query($GLOBALS["__CIS_MYSQLI"],  $sql);
				}
				else if(is_numeric($g_id_list[$a]))
				{
				$sql = 'UPDATE student_pgatt_time SET
                course_id= "'.$tt_course.'",
                academic_year= "'.$tt_ayear.'",
                current_year= "'.$tt_cyear.'",
                academic_type="'.$tt_cacademic.'",
				att_group= "'.$att_group.'",
				from_date= "'.$from_date_ref.'",
				to_date= "'.$to_date_ref.'",
				days= "'.$att_days.'",
				from_time= "'.$from_time_ref.'", 
				to_time= "'.$to_time_ref.'",
                room_no= "'.$room_no_ref.'",
				del="1",
				updated_dt= "'.$a_user_dt.'",
				updated_ip= "'.$a_user_ip.'",
				updated_by= "'.$a_username.'"
				where id = "'.$g_id_list[$a].'"';
				$result=mysqli_query($GLOBALS["__CIS_MYSQLI"],  $sql);
				}
				}
			}
		}


		if($result)
		{

		////////////Update Log///////////////
		$log_object=array($url_ref,'Update','Successful',$att_group,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
		insert_log($log_object);
		$report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
		}
		else
		{

		////////////Update Log///////////////
		$log_object=array($url_ref,'Update','Unsuccessful',$att_group,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
		insert_log($log_object);
		$report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Please try again...</div>';

		}
		}


     }//f5

 
         
}
else {
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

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
	<?PHP     echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>
	<style>
	.dtime {
    width: 60px;
	}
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
         <div id="top_notification"><div class="top_notification_message" id="top_tinfo"><?PHP echo $report; ?></div></div>


    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >




       <section class="panel">
       <div class="panel-body">
       <div class="form">
         <div class="form-group ">
             <label for="course_name" class="control-label col-sm-2">Course & Academic year <span class="text-danger" >*</span></label>
             <div class="col-sm-3">
               <select name="course_name" id="course_name" class="form-control"  onchange="<?PHP echo $bstr ?> this.form.submit();">
          <option value="">--Select Course--</option>
          <?PHP
          $ref_course_id='';
          $ref_academic_year='';
          $ref_course_name='';
          $ref_academic_type='';

           $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND course_name="P.G" ORDER BY c_order ASC';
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
                $a_year_temp1=explode('-',$academic_year_array[$course_name]);
               $a_year_1=$a_year_temp1[0];
                 if($full_part_time=='Full Time')
                $full_part_time='FT';
                else
                $full_part_time='PT';



              //   for($i=$a_year_1;$i>=$year_of_start;$i--)
         // 	{
            $ac_year=$academic_year_array[$course_name]['regular'];//$i.'-'.($i+1);

            if($course_name_ref==$c_id.'___'.$ac_year.'___regular')
          {
           $ref_course_id=$c_id;
           $ref_academic_year=$ac_year;
           $ref_course_name=$course_name;
           $ref_academic_type='regular';
            echo '<option value="'.$c_id.'___'.$ac_year.'___regular" selected="selected">'.$degree_name.$department_name.' | '.$ac_year.' (Regular)</option>';
          }
            else
            echo '<option value="'.$c_id.'___'.$ac_year.'___regular">'.$degree_name.$department_name.' | '.$ac_year.' (Regular)</option>';

          if($academic_year_array[$course_name]['additional']){
            $ac_year=$academic_year_array[$course_name]['additional']; 
            if($course_name_ref==$c_id.'___'.$ac_year.'___additional')
          {
           $ref_course_id=$c_id;
           $ref_academic_year=$ac_year;
           $ref_course_name=$course_name;
           $ref_academic_type='additional';
            echo '<option value="'.$c_id.'___'.$ac_year.'___additional" selected="selected">'.$degree_name.$department_name.' | '.$ac_year.' (Additional)</option>';
          }
            else
            echo '<option value="'.$c_id.'___'.$ac_year.'___additional">'.$degree_name.$department_name.' | '.$ac_year.' (Additional)</option>';
          }

          //	}

               }
               ?>
           </select>
             </div>
         </div>
         <?PHP
         if($ref_academic_year!='' && $ref_course_id!='')
         {
         ?>
         <div class="form-group ">
             <label   class="control-label col-sm-2">Year <span class="text-danger" >*</span></label>
             <div class="col-sm-10">
               <?PHP

             $sql_section='SELECT * FROM basic_setup_course_tb WHERE id="'.$ref_course_id.'"  AND del=1 ORDER BY course_name ASC';
             $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
             $row_section=mysqli_fetch_array($result_section);
              $c_id=$row_section['id'];
              $total_semester=$row_section['total_semester'];
              for($i=1;$i<=$total_semester;$i++)
              {
              if($semester_name_ref==$i)
              echo '<label><input name="semester_name" type="radio" id="semester_name"  value="'.$i.'" onclick="'.$bstr.' this.form.submit();" checked> '.$i.' &nbsp; </label>';
              else
              echo '<label><input name="semester_name" type="radio" id="semester_name"  value="'.$i.'" onclick="'.$bstr.' this.form.submit()"> '.$i.' &nbsp; </label>';
              }
               ?>
             </div>
         </div>



           <?PHP
   }
         ?>

         <?PHP 
           $show_js=0;
           if($ref_academic_year!=''  && $ref_course_name!='' && $ref_course_id!=''   && $semester_name_ref!='')
         {
           $a_year_temp=$ref_academic_year;
           $course_name=$ref_course_name;
           $degree_name=$ref_course_id;
           $semester_name=$semester_name_ref;
           $academic_type=$ref_academic_type;
    $show_js=1;
    
         echo ' <input type="hidden" name="tt_course" id="tt_course" value="'.$degree_name.'" />
         <input type="hidden" name="tt_ayear" id="tt_ayear" value="'.$a_year_temp.'" />
         <input type="hidden" name="tt_cyear" id="tt_cyear" value="'.$semester_name.'" />
         <input type="hidden" name="tt_cacademic" id="tt_cacademic" value="'.$academic_type.'" />'; 
        
?>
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
           
            <div class="form-group " id="f_content">
     <div class="col-sm-12">
	 <?PHP  echo $completed_schedule_str.'<input type="hidden" name="m_start" id="m_start" value="'.$payroll_month_start.'" />'; ?>
	 
    <table cellpadding="3" cellspacing="0" id="ex_mySampleTable" class="table table-bordered">
<tr>
<td width="1%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">S.No.</td>
<td width="15%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">From</td>
<td width="15%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">To</td>
<td width="20%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">Working Days</td>
<td colspan="2" height="15" valign="middle" align="center" bgcolor="#DDDDDD">Timings (24 hrs format)</td>
<td width="20%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">Room No.</td> 
<td width="10%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD"> </td>
</tr>
<tr>
<td width="10%" height="15" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">IN</td> 
<td width="15%" height="15" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">OUT</td>
</tr>
<?PHP  
               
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
               
 

 $days = array('sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday');
 $punch_type_array=array( 2=>'In & Out', 1=>'Single Punch', 0 => 'No Need to Punch');
 $sql_group="SELECT att_group, from_date, to_date, from_time, to_time, room_no, GROUP_CONCAT(days SEPARATOR ','), GROUP_CONCAT(id SEPARATOR ',')  FROM student_pgatt_time  WHERE del=1 AND course_id= '$degree_name' AND  academic_year= '$a_year_temp' AND  current_year= '$semester_name' AND academic_type='$academic_type' $payroll_search_from_str GROUP BY att_group ORDER BY att_group ASC";
 $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"],  $sql_group);
 if(mysqli_num_rows($result_group)>0)
 {
 $ecounter=0;
 while(($row_group=mysqli_fetch_array($result_group))!=false)
 {
 $g_group=$row_group[0];
 $g_from_date=$row_group[1];
 $g_to_date=$row_group[2];
 $g_from_time=$row_group[3];
 $g_to_time=$row_group[4]; 
 $g_room_no=$row_group[5];
 $g_days=$row_group[6];
 $g_id=$row_group[7]; 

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
 
  

 $g_days_array=explode(',',$g_days);
 $g_id_array=explode(',',$g_id);

  $temp_day_str='';
 foreach($days as  $d_label)
 {
 if(in_array($d_label,$g_days_array)==true)
 $temp_day_str.='<option value="'.$d_label.'"  selected>'.ucwords($d_label).'</option>';
 else
 $temp_day_str.='<option value="'.$d_label.'" >'.ucwords($d_label).'</option>';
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



echo '<tr>
 	  <td height="30" valign="middle" nowrap="nowrap">'.($ecounter+1).'</td>
 	   <td valign="middle" nowrap="nowrap">
      <input name="g_id[]" id="g_id[]" type="hidden" value="'.$g_id.'" />
      <input name="group_id[]" id="group_id[]" type="hidden" value="'.$g_group.'" />
      <input name="from_date[]" id="from_date_'.$ecounter.'" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy"  value="'.$g_from_date.'" '.(strtotime($payroll_month_start)>=strtotime($g_from_date)?'readonly':'').' /></td>
 	   <td valign="middle" nowrap="nowrap"><input name="to_date[]" id="to_date_'.$ecounter.'" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy"  value="'.$g_to_date.'" /></td>
      <td valign="middle" nowrap="nowrap"><select name="att_days_'.$ecounter.'[]" id="att_days_'.$ecounter.'" multiple class="multiple_check form-control" >'.$temp_day_str.'</select></td>
 	   <td valign="middle" nowrap="nowrap" bgcolor="#F4F4F4"><input name="from_time[]" id="from_time_'.$ecounter.'" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM"  value="'.$g_from_time.'" /></td>
	   
 	 
	   
 	   <td valign="middle" nowrap="nowrap" bgcolor="#F4F4F4"><input name="to_time[]" id="to_time_'.$ecounter.'" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM"  value="'.$g_to_time.'" /></td>
       
       
     <td><select name="troom_no[]" id="troom_no_'.$ecounter.'" class="form-control"><option value="">--Sel--</option>'.$room_details.' </select></td>
     
 
     <td>	<a class="btn btn-sm btn-danger padding_8" title="Trash"  data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$g_group.'\'"><i class="icon-trash " ></i></a></td>
       </tr>';
 $ecounter++;
 }
 }
 else
 {
   $temp_day_str='';
  foreach($days as  $d_label)
  {
  $temp_day_str.='<option value="'.$d_label.'" >'.ucwords($d_label).'</option>';
  }

echo '<tr>
 	  <td height="30" valign="middle" nowrap="nowrap">1</td>
     <td valign="middle" nowrap="nowrap">
     <input name="g_id[]" id="g_id[]" type="hidden" />
     <input name="group_id[]" id="group_id[]" type="hidden"  />
     <input name="from_date[]" id="from_date_0" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy"   /></td>
     <td valign="middle" nowrap="nowrap"><input name="to_date[]" id="to_date_0" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy"   /></td>
     <td valign="middle" nowrap="nowrap"><select name="att_days_0[]" id="att_days_0" multiple class="multiple_check form-control" > '.$temp_day_str.'</select></td>
     <td valign="middle" nowrap="nowrap" bgcolor="#F4F4F4"><input name="from_time[]" id="from_time_0" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM" value="08:30" /></td>
 
	 
     <td valign="middle" nowrap="nowrap" bgcolor="#F4F4F4"><input name="to_time[]" id="to_time_0" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM" value="15:30"  /></td>
     <td><select name="troom_no[]" id="troom_no_0" class="form-control"><option value="">--Sel--</option>'.$block_details_string.' </select></td>
     
     <td></td>
     </tr>';
 }


?>

   </table>
 </div>

  <div class="col-sm-12 text-right">
  <input name="button3" class="btn btn-sm btn-info" onClick="ex_subject_addRow()" title="Add Row" value="+" type="button">
  </div>
  </div>
  
     <div class="form-group"  id="f_status">
    <div class="col-sm-offset-2 col-sm-10"> 
     <button class="btn btn-danger  btn-lg" name="Submit" type="submit" value="Update">Update</button>
    <input type="hidden" name="form_reset" value="<?PHP   echo date('His').rand(0000,1111);?>" />
 
      </div>
    </div>
        

  <div id="update_message"></div>
<?PHP } ?>
<?PHP   echo $report ?>
        </div>
       </div>
       </section>





<?PHP echo $time_table_data ?>

                    </form>
                    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span> 
<textarea id="roomno_text" style="display:none; width:10px; height:10x" cols="1" rows="1"><?PHP echo htmlentities($block_details_string,ENT_QUOTES); ?></textarea> 
 
<?PHP     echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'].$basic_js_details_array['date_picker']; ?>
    <script>
    function callClear()
    {
         $("#f_content").html('');
         $("#f_status").html('');
         $("#f_content").css('display','none');
         $("#f_status").css('display','none');
    }
<?PHP   if($show_js) { ?>
	function ex_subject_addRow()
	{
	var tbl = document.getElementById('ex_mySampleTable');
	var lastRow = tbl.rows.length;
	var iteration = lastRow-1;
	var row = tbl.insertRow(lastRow);
	row.style.verticalAlign ='top';
	row.style.height ='30px';

	var i=iteration-1;
	var cellTwo = row.insertCell(0);
	cellTwo.innerHTML = iteration;

	var cellTwo = row.insertCell(1);
	cellTwo.innerHTML='<input name="g_id[]" id="g_id[]" type="hidden" /><input name="group_id[]" id="group_id[]" type="hidden" /><input name="from_date[]" id="from_date_'+i+'" class="form-control calendar" type="text"  maxlength="10" placeholder="dd-mm-yyyy"   />';

	var cellTwo = row.insertCell(2);
	cellTwo.innerHTML='<input name="to_date[]" id="to_date_'+i+'" class="form-control calendar" type="text"  maxlength="10" placeholder="dd-mm-yyyy"   />';

	var cellTwo = row.insertCell(3);
	cellTwo.innerHTML='<select name="att_days_'+i+'[]" id="att_days_'+i+'" multiple class="form-control" ><option value="sunday">Sunday</option><option value="monday">Monday</option><option value="tuesday">Tuesday</option><option value="wednesday">Wednesday</option><option value="thursday">Thursday</option><option value="friday">Friday</option><option value="saturday">Saturday</option></select>';

	var cellTwo = row.insertCell(4);
	cellTwo.style.background ='#F4F4F4';
	cellTwo.innerHTML='<input name="from_time[]" id="from_time_'+i+'" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM"  value="08:30"  />';

 

	var cellTwo = row.insertCell(5);
	cellTwo.style.background ='#F4F4F4';
	cellTwo.innerHTML='<input name="to_time[]" id="to_time_'+i+'" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM" value="15:30"  />';
     
        
    var cellTwo = row.insertCell(6);
    cellTwo.innerHTML='<select name="troom_no[]" id="troom_no_'+i+'" class="form-control"><option value="">--Sel--</option>'+document.getElementById('roomno_text').value+'  </select>';
        

 
	var cellTwo = row.insertCell(7);

    $('#att_days_'+i).multipleSelect({ });
    setDatepicker("#from_date_"+i,"#to_date_"+i);

	}
	/////////////////////Remove Row////////////////////////////
	function ex_subject_removeRow()
	{
	  var tbl = document.getElementById('ex_mySampleTable');
	  var lastRow = tbl.rows.length;
	  if (lastRow > 2)
	  {
		var r=confirm("Confirm to remove last row!");
		if (r==true)
		tbl.deleteRow(lastRow - 1);
	 }
	}

	function callDatepicker()
	{
	  var from_date=document.getElementsByName('from_date[]');
	  for(var i=0;i<from_date.length;i++)
	  setDatepicker("#from_date_"+i,"#to_date_"+i);
		$('.multiple_check').change(function(){}).multipleSelect({ });
		$('#defaulter_auth').multipleSelect({filter: true, single:true});
	}

	function setDatepicker(frange,trange)
	{ 
        $( frange ).datepicker( "remove" );
        $( trange ).datepicker( "remove" );
        var m_start=$("#m_start").val();
        var frval=$(frange).val();
        var trval=$(trange).val();
        var dallow=1;
        if(m_start && frval){ 
        var ms_split=m_start.split("-");
        var mf_split=frval.split("-");
        if(new Date(ms_split[2]+"-"+ms_split[1]+"-"+ms_split[0]) >= new Date(mf_split[2]+"-"+mf_split[1]+"-"+mf_split[0]))
        {
         $(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0, startDate: "'"+m_start+"'"  });   
         dallow=0;
        }
        }
        
        if(dallow==1)
        {
        if(trval)
        {
        $(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0, startDate: "'"+m_start+"'", endDate: "'"+trval+"'" });
        }
        else{
          $(frange ).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0, startDate: "'"+m_start+"'"  });
        }
        if(frval)
        {
        $(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0, startDate: "'"+frval+"'"  });
        }
        else {
          $( trange ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0, startDate: "'"+m_start+"'"   });
        }
        
        
        $(frange+", "+trange).change(function(){
        var frval=$(frange).val();
        var trval=$(trange).val();
        var m_start=$("#m_start").val();
        if(trval)
        {
        $( frange ).datepicker( "remove" );
        $(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0, startDate: "'"+m_start+"'", endDate: "'"+trval+"'" });
        }
        if(frval)
        {
        $( trange ).datepicker( "remove" );
        $(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0, startDate: "'"+frval+"'"  });
        }
        });
        }
    }
	 
	$(document).ready(function() { callDatepicker() });  
<?PHP   } ?>
</script>

  </body>
</html>