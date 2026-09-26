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

  $bt_course=$_POST['bt_course'];
  $bt_ayear=$_POST['bt_ayear'];
  $bt_cyear=$_POST['bt_cyear']; 
  $bt_cbatch=$_POST['bt_cbatch']; 
  $sid=$_POST['sid'];
  $samount=$_POST['samount'];
  
  $bt_course=addslashes($bt_course);
  $bt_ayear=addslashes($bt_ayear);
  $bt_cyear=addslashes($bt_cyear);
  
  if($bt_course && $bt_ayear && $bt_cyear){
     

    mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE student_fee_acmec SET del=0,  updated_by= '$a_username', updated_ip= '$a_user_ip', updated_dt = '$a_user_dt' WHERE del=1 AND course_id='$bt_course' AND academic_year='$bt_ayear' AND academic_batch='$bt_cbatch' AND current_year='$bt_cyear' ");
    for($i=0;$i<=sizeof($sid);$i++)
    {
    
    $fsid=addslashes($sid[$i]);
    $fsamount=addslashes($samount[$i]);

    $sql_tsub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM student_fee_acmec WHERE del=0 AND course_id='$bt_course' AND academic_year='$bt_ayear' AND current_year='$bt_cyear' AND academic_batch='$bt_cbatch' AND s_id='$fsid'"));
    $rid=$sql_tsub[0];
    if($rid=='' && $fsid && $fsamount)
    {
    $sql_query="INSERT INTO student_fee_acmec(course_id, academic_year, academic_batch, current_year, s_id,	s_amount, created_dt, created_ip, created_by) VALUES ('$bt_course', '$bt_ayear', '$bt_cbatch', '$bt_cyear', '$fsid',  '$fsamount', '$a_user_dt', '$a_user_ip', '$a_username') ";
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
    }
    else if($rid) {
    $sql_query='UPDATE student_fee_acmec SET
    course_id= "'.$bt_course.'",
    academic_year= "'.$bt_ayear.'",
    academic_batch= "'.$bt_cbatch.'",
    current_year= "'.$bt_cyear.'",
    s_id= "'.$fsid.'",
    s_amount= "'.$fsamount.'", 
    del= "1",
    updated_by= "'.$a_username.'",
    updated_ip= "'.$a_user_ip.'",
    updated_dt = "'.$a_user_dt.'"
    where id ="'.$rid.'"';
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
    }
    }
  }
  
   
  
  if($result)
  {
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are added...</div>';
  $log_object=array($url_ref,'Update','Successful',$bt_course.'__'.$bt_ayear.'__'.$bt_cbatch.'__'.$bt_cyear,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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
$semester_name_ref=$_POST['semester_name']; 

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
	<?PHP   echo $basic_style_details_array['basic']; ?>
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
       <div class="panel-body">
       <div class="form">
         <div class="form-group ">
             <label for="course_name" class="control-label col-sm-2">Course & Academic year <span class="text-danger" >*</span></label>
             <div class="col-sm-3">
               <select name="course_name" id="course_name" class="form-control"  onchange="this.form.submit();">
          <option value="">--Select Course--</option>
          <?PHP
          $ref_course_id='';
          $ref_academic_year='';
          $ref_course_name='';
          $ref_academic_type='';

           $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 ORDER BY c_order ASC';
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
                 
                 
                 
                 echo '<optgroup label="'.$course_name.' | '.$degree_name.$department_name.' | '.$full_part_time.$self_finance_label.' | Regular">'; 
                 
                $a_year_temp1=explode('-',$academic_year_array[$course_name]['regular']);
                $a_year_1=$a_year_temp1[0];
                for($i=$a_year_1;$i>=$year_of_start;$i--)
                {
                    $ac_year=$i.'-'.($i+1); 
                    if($course_name_ref==$c_id.'___'.$ac_year.'___regular')
                    {
                    $ref_course_id=$c_id;
                    $ref_academic_year=$ac_year;
                    $ref_course_name=$course_name;
                    $ref_academic_batch='regular';
                    echo '<option value="'.$c_id.'___'.$ac_year.'___regular" selected="selected">'.$degree_name.$department_name.' | '.$ac_year.' | Regular</option>';
                    }
                    else
                    echo '<option value="'.$c_id.'___'.$ac_year.'___regular">'.$degree_name.$department_name.' | '.$ac_year.'</option>'; 
                }
                 
            echo '</optgroup>';
                 
                 if($academic_year_array[$course_name]['additional']){
                     echo '<optgroup label="'.$course_name.' | '.$degree_name.$department_name.' | '.$full_part_time.$self_finance_label.' | Additional">';  
                    $a_year_temp1=explode('-',$academic_year_array[$course_name]['additional']);
                    $a_year_1=$a_year_temp1[0];
                    for($i=$a_year_1;$i>=$year_of_start;$i--)
                    {
                        $ac_year=$i.'-'.($i+1); 
                        if($course_name_ref==$c_id.'___'.$ac_year.'___additional')
                        {
                        $ref_course_id=$c_id;
                        $ref_academic_year=$ac_year;
                        $ref_course_name=$course_name;
                        $ref_academic_batch='additional';
                        echo '<option value="'.$c_id.'___'.$ac_year.'___additional" selected="selected">'.$degree_name.$department_name.' | '.$ac_year.' | Additional</option>';
                        }
                        else
                        echo '<option value="'.$c_id.'___'.$ac_year.'___additional">'.$degree_name.$department_name.' | '.$ac_year.'</option>'; 
                    }
                 }

            echo '</optgroup>';
                 
                 
               }
               ?>
           </select>
             </div>
         </div>
         <?PHP
         if($ref_academic_year!='' && $ref_course_id!='' && $ref_academic_batch!='')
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
              $total_semester=$row_section['course_duration'];
              for($i=1;$i<=$total_semester;$i++)
              {
              if($semester_name_ref==$i)
              echo '<label><input name="semester_name" type="radio" id="semester_name"  value="'.$i.'" onclick="this.form.submit();" checked> '.$i.' &nbsp; </label>';
              else
              echo '<label><input name="semester_name" type="radio" id="semester_name"  value="'.$i.'" onclick="this.form.submit()"> '.$i.' &nbsp; </label>';
              }
               ?>
             </div>
         </div>


         <?PHP
         if($ref_academic_year!=''  && $ref_course_name!='' && $ref_course_id!='' && $ref_academic_batch!=''  && $semester_name_ref!='' )
         {

         $a_year_temp=$ref_academic_year;
         $course_name=$ref_course_name;
         $degree_name=$ref_course_id;
         $semester_name=$semester_name_ref; 



          ?>
       <div class="form-group ">
       <div class="col-sm-6">
         <?PHP
         echo '
     <input type="hidden" name="bt_course" value="'.$degree_name.'" />
     <input type="hidden" name="bt_ayear" value="'.$a_year_temp.'" />
     <input type="hidden" name="bt_cyear" value="'.$semester_name.'" /> 
     <input type="hidden" name="bt_cbatch" value="'.$ref_academic_batch.'" /> 
     <table cellpadding="3" cellspacing="0" id="form_details_pane" class="table-bordered">
     <tr>
     <td width="10%" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" hr=eignt="30">#</td>
     <td width="15%" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">Roll.No.</td>
     <td width="30%" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">Student Name</td>
     <td width="30%"  valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" > Amount  </td>
     <td width="15%"  valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" >  Approved Amount  </td>
       </tr>';


           



         $sql_sub="SELECT A.id, A.academic_year, A.register_no, A.student_name, A.student_initial, A.course_id, A.acmec_amount FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND B.del=1 AND A.course_id='$degree_name' AND A.acmec_scholorship=1 AND B.course_id='$degree_name' AND B.academic_year='$a_year_temp' AND B.academic_batch='$ref_academic_batch' AND B.academic_type='$ref_academic_batch' AND B.current_year='$semester_name' ORDER BY A.student_name ASC, A.student_initial ASC";

         $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
         $counter=0;
         while(($row_section=mysqli_fetch_array($result_sub))!=false)
           {
               $s_id=$row_section[0];
         			$academic_year=$row_section[1];
         			$register_no=$row_section[2];
         			$student_name=$row_section[3];
         			$student_initial=$row_section[4];
         			$course_id=$row_section[5];
         			$st_acmec_amount=$row_section[6];
         			$student_name=stripslashes($student_name);
         			$student_initial=stripslashes($student_initial);
         			
 		$sql_tsub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT s_amount FROM student_fee_acmec WHERE del=1 AND course_id='$degree_name' AND academic_year='$a_year_temp' AND academic_batch='$ref_academic_batch' AND current_year='$semester_name' AND s_id='$s_id' "));
 		 
        $s_amount=$sql_tsub[0];
    
              echo ' <tr>
              <td valign="top" nowrap="nowrap">'.($counter+1).'</td>
                <td valign="top" nowrap="nowrap">'.$register_no.'
                <input type="hidden" name="sid[]" value="'.$s_id.'" /></td>
                <td valign="top" nowrap="nowrap">'.$student_name.' '.$student_initial.'</td>
                <td valign="top" >'.$st_acmec_amount.'</td>
                <td valign="top" > <input type="text"  name="samount[]" value="'.$s_amount.'"  class="form-control" autocomplete="off"/> </td>
                </tr>';
                $counter++;
              
              
           }

           echo '</table>';


         ?>
      </div>
      </div>
      <div class="form-group ">
    <div class="col-sm-offset-2 col-sm-10 padding-tb15">
<button class="btn  btn-danger" name="Submit" type="submit" value="Update">Save</button>
<input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111) ?>" />
</div>  </div>
<?PHP } } ?>
<?PHP   echo $report ?>
        </div>
       </div>
       </section>







                    </form>
                    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>
 <?PHP   echo $basic_js_details_array['basic']; ?>
 <script src="js/jquery.shiftcheckbox.js"></script>
<script>
function clearBatch()
{
 document.getElementById("total_batch").value='';
}
function callCheckAll(cval)
{
var cstatus=document.getElementById('call_batch_'+cval).checked;

var rno=document.getElementsByName('rollno[]');
for(var r=0;r<rno.length;r++)
{
var chk_list=document.getElementsByName('batch_'+r);
for(var i=0;i<chk_list.length;i++)
{
  if(cstatus==true && chk_list[i].disabled==false && chk_list[i].value==cval)
    chk_list[i].checked=true
  else if(cstatus==false && chk_list[i].value==cval)
    chk_list[i].checked=false
}
}
callCheckbox()
}
function callCheckbox()
{
  var rno=document.getElementsByName('rollno[]');
  for(var r=0;r<rno.length;r++)
  {
  var chk_list=document.getElementsByName('batch_'+r);
  var sel_val='';
  for(var i=0;i<chk_list.length;i++)
  {
    if(chk_list[i].checked==true)
    sel_val=chk_list[i].value;
    chk_list[i].disabled=false;
  }
  if(sel_val!=''){
  for(var i=0;i<chk_list.length;i++)
  {
    if(chk_list[i].value!=sel_val){
    chk_list[i].disabled=true;
    chk_list[i].checked=false;
    }
  }
  }
  }
}
<?PHP
if($total_batch_ref>0){
  echo "$(document).ready(function() { ";
for($i=1;$i<=$total_batch_ref;$i++)
{

  echo "$('#form_details_pane :checkbox.cbatch_$i').shiftcheckbox();";


}
 echo " callCheckbox(); });";
}
?>
</script>
  </body>
</html>
