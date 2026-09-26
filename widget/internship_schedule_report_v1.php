<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
$course_name_ref=$_POST['course_name'];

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
             </div><div class="col-sm-3">
<input type="button" name="Submit" value="Posting Print" class="btn btn-info pull-right" onclick="callPrintContent('form_posting_panel','1','idcard_style_id')" />

</div>
         </div>




         <?PHP
         if($ref_academic_year!=''  && $ref_course_name!='' && $ref_course_id!=''   && $ref_semester_name!='' && $ref_academic_type!='')
         { 
             
             $batchstr=array('1' => 'A','2' => 'B','3' => 'C','4' => 'D','5' => 'E','6' => 'F','7' => 'G','8' => 'H','9' => 'I','10' => 'J','11' => 'K','12' => 'L','1,2' => 'A,B','3,4' => 'C,D','1,3' => 'A,C','2,4' => 'B,D');  
$final_department_str='';
$department_array=array();
$sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Internship Department"  AND del!=0 ORDER BY category_order ASC');
while(($row_section=mysqli_fetch_array($sql_section))!=false)
{
$a_id=$row_section['id'];
$category_name=$row_section['category_sname'];
$department_array[$a_id]=$category_name;
///$final_department_str.='<option value="'.$a_id.'">'.$category_name.'</option>';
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

$sql_section="SELECT batch_no FROM basic_subject_batch_tb  WHERE del=1 AND   course_id='$ref_course_id' AND academic_year='$ref_academic_year' AND current_year='$ref_semester_name' AND academic_type='$ref_academic_type'  ORDER BY id ASC";
//echo $sql_section;
         $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
         $batch_id_list=array();
         $ref_sub_allow=array();
         $subject_id_string='';
         $subject_id_string1='';
         $subject_id_string2='';
         while(($row_section=mysqli_fetch_array($result_section))!=false)
         {
     
          $c_batch_no=$row_section['batch_no'];
          $c_id=$row_section['id'];
    
     
          $batch_id_list[]=$c_batch_no;
           
            $subject_id_string1.='<th height="15" style="width: 70px;text-align: center;"> '.$c_batch_no.' </th>';

         }
$final_student_profile.='<div class="panel-body" id="form_posting_panel">
       <div class="form">';

  $att_header1=array();
          $att_header1[0]=' Posting Schedule';
          $att_header1[1]=$ref_final_course_name.' | '.$a_year_temp.' <small> as on '.date('d-m-Y').'</small>';
          callPrintHeader($att_header1,'1');
          
$final_student_profile.=' 
<p class="text_content" style="text-align:center;">Academic Year '.$ref_academic_year.' Batch</p> 



<div class="form-group ">
 <div class="col-sm-12">
 <table cellpadding="3" cellspacing="0" id="internshipTable" class="table table-bordered">
<tr bgcolor="#DDDDDD">
<th style="width: 200px;text-align: center;" nowrap="nowrap" >Posting Dates</th>
'.$subject_id_string1.'
</tr>';
/*<th width="10%"  valign="middle" nowrap="nowrap" >Sl.no</th>


*/
$sql_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(from_date),to_date  FROM internship_timetable_v1  WHERE del=1 AND   course_id='$ref_course_id' AND from_chk=1 AND to_chk=1 AND academic_year='$ref_academic_year'  AND current_year='$ref_semester_name' AND academic_type='$ref_academic_type' ORDER BY from_date ");
//echo $sql_group;
while(($row_group=mysqli_fetch_array($sql_group))!=false)
{
$g_id=$row_group['id'];
$g_department=$row_group['department'];
$g_from_date=$row_group['from_date'];
$g_to_date=$row_group['to_date'];



if($g_from_date && $g_from_date!='0000-00-00')
$y_from_date=date('d-m-Y',strtotime($g_from_date));
else
$y_from_date='';

if($g_to_date && $g_to_date!='0000-00-00')
$y_to_date=date('d-m-Y',strtotime($g_to_date));
else
$y_to_date='';









$final_student_profile.='<tr>
  <td style="padding: 7px;text-align: center;">'.$y_from_date.' - '.$y_to_date.'</td>';
//  print_r($batch_id_list);
  foreach($batch_id_list as $batid)
 {
$sql_marks='SELECT department FROM internship_timetable_v1 WHERE del=1 AND course_id="'.$ref_course_id.'"  AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_semester_name.'" AND academic_type="'.$ref_academic_type.'" AND batch_no="'.$batid.'" AND from_date="'.$g_from_date.'" ';
                   $result_marks=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_marks);
                   $row_marks=mysqli_fetch_array($result_marks);
                   $sch_batch=$row_marks['department'];
                 
                 $final_student_profile.='<td style="vertical-align: middle;text-align: center;">'.$department_array[$sch_batch].'</td>';
                 }
    
      $final_student_profile.='</tr>';
$ecounter++;

    
    
}





$final_student_profile.='</table></div></div></br>
             <table cellpadding="0" cellspacing="0" border="0" width="100%"  style="font-family: bookman antique;text-align: center;padding: 20px;height: 150px;">
             <tr>
             <td nowrap="nowrap" valign="bottom" >
    	      <p style="font-family: bookman antique;font-size: 15px;text-align: left;padding-left: 150px;padding-bottom: 50px;"><strong>Academic Cell Chairperson</strong></p></td>
    	      <td nowrap="nowrap" valign="bottom" >
    	      <p style="font-family: bookman antique;font-size: 15px;text-align: right;padding-right: 150px;padding-bottom: 50px;"><strong>Principal</strong></p></td>
    	      
    	      </tr>
    	      </table></div></div>';

echo $final_student_profile;

?>



      <div class="form-group ">
    <div class="col-sm-3">
<input type="button" name="Submit" value="Posting Print" class="btn btn-info pull-right" onclick="callPrintContent('form_posting_panel','1','idcard_style_id')" />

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
<textarea id="idcard_style_id" style="display:none;"><?PHP $style_txt="<link href='css/timetable.css?v=1' rel='stylesheet' type='text/css' />"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
 <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker']; ?>
 <script src="internship_schedule.js"></script>

 <?PHP if($final_student_profile) echo '<script>$(document).ready(function() { callDatepicker() });</script>'; ?>
  </body>
</html>
