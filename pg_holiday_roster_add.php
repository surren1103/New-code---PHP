<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

 

if($_SERVER['REQUEST_METHOD']=='POST'){

     /*** F5 ****/
       $form_reset=$_POST['form_reset'];
       if($_SESSION['check_form_submit']!=$form_reset)
       {
       $_SESSION['check_form_submit']=$form_reset;
     /*** F5 ****/ 
       
		if($_POST['Submit']=='Update')
		{
  
		$student_list=$_POST['student_list'];
		$from_date=$_POST['from_date'];
		$to_date=$_POST['to_date'];
		$from_time=$_POST['from_time'];
		$to_time=$_POST['to_time']; 
        $troom_no=$_POST['troom_no']; 
        $student_list=addslashes($student_list);
            
		if($student_list){
            $sql_row=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],  "SELECT ref_id  FROM student_pgatt_roster ORDER BY  ref_id DESC"));
            $att_ref_id=$sql_row[0]+1;
            

			for($i=0;$i<sizeof($from_date);$i++)
			{ 
				$from_date_ref='';
				if($from_date[$i])
				$from_date_ref=date('Y-m-d',strtotime($from_date[$i]));
				$to_date_ref='';
				if($to_date[$i])
				$to_date_ref=date('Y-m-d',strtotime($to_date[$i]));

				$from_time_ref=addslashes($from_time[$i]);
				$to_time_ref=addslashes($to_time[$i]);
				$room_no_ref=addslashes($troom_no[$i]);  
                if($from_date_ref && $to_date_ref && $room_no_ref){
                    $sql="INSERT INTO student_pgatt_roster(ref_id, student_list, from_date, to_date,  from_time,  to_time, room_no, created_dt, created_ip, created_by) VALUES ('$att_ref_id', '$student_list', '$from_date_ref','$to_date_ref', '$from_time_ref', '$to_time_ref', '$room_no_ref', '$a_user_dt', '$a_user_ip', '$a_username')";
                    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"],  $sql);  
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
             <label for="course_name" class="control-label col-sm-2">Course &  year <span class="text-danger" >*</span></label>
             <div class="col-sm-3">
        <select name="course_name[]" id="course_name" class="form-control" multiple onchange="callGetRegno()">   
          <?PHP 
                       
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
          
            
           if($full_part_time=='Full Time')
          $full_part_time='FT';
          else
          $full_part_time='PT';
            
          $final_academic_year=$academic_year_array[$course_name]['regular'];

          $ac_year=$final_academic_year;//$i.'-'.($i+1);
          echo '<optgroup label="'.$degree_name.$department_name.' | '.$ac_year.'" />';
          for($i=1;$i<=$course_duration;$i++)
          {
                $cyear=$i;
                $cyear_label=convertNYear($cyear, $course_name);
                $cstr=$c_id.'___'.$ac_year.'___'.$cyear; 
                echo '<option value="'.$cstr.'">'.$cyear_label.' Year </option>';

          }
          echo '</optgroup>'; 
         }
                       
 
               ?>
           </select>
             </div>
         </div>
         <div class="form-group ">
             <label for="course_name" class="control-label col-sm-2">Student List<span class="text-danger" >*</span></label>
             <div class="col-sm-3">
                 <textarea name="student_list" id="student_list" class="form-control" required ></textarea>
             </div>
           </div>
  <div class="form-group " id="f_content">
     <div class="col-sm-12"> 
	 
    <table cellpadding="3" cellspacing="0" id="ex_mySampleTable" class="table table-bordered">
<tr>
<td width="1%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">S.No.</td>
<td width="15%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">From</td>
<td width="15%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">To</td> 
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

 
   $temp_day_str='';
  foreach($days as  $d_label)
  {
  $temp_day_str.='<option value="'.$d_label.'" >'.ucwords($d_label).'</option>';
  }

echo '<tr>
 	  <td height="30" valign="middle" nowrap="nowrap">1</td>
     <td valign="middle" nowrap="nowrap"> 
     <input name="from_date[]" id="from_date_0" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy"   /></td>
     <td valign="middle" nowrap="nowrap"><input name="to_date[]" id="to_date_0" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy"   /></td> 
     <td valign="middle" nowrap="nowrap" bgcolor="#F4F4F4"><input name="from_time[]" id="from_time_0" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM" /></td> 
     <td valign="middle" nowrap="nowrap" bgcolor="#F4F4F4"><input name="to_time[]" id="to_time_0" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM" /></td>
     <td><select name="troom_no[]" id="troom_no_0" class="form-control"><option value="">--Sel--</option>'.$block_details_string.' </select></td>
     
     <td></td>
     </tr>';
 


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
    
   <script src="pg_holiday_roster.js" type="text/javascript"></script>
    <script>
        
    $(function(){
     $('#course_name').change(function(){}).multipleSelect({ }); 
     callDatepicker()
   }); 
   
	  
 
</script>

  </body>
</html>