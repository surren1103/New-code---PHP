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
  $bt_academic=$_POST['bt_academic'];
  $typeexaminer=$_POST['typeexaminer'];
  $total_batch=$_POST['total_batch'];
  $bt_course=addslashes($bt_course);
  $bt_ayear=addslashes($bt_ayear);
  $bt_cyear=addslashes($bt_cyear);
  $bt_academic=addslashes($bt_academic);
  $total_batch=addslashes($total_batch);
  if($bt_course && $bt_ayear && $bt_cyear && $bt_academic && $total_batch){
    $typeexaminer_list=array();
    for($i=0;$i<sizeof($typeexaminer);$i++)
    {
    if($typeexaminer[$i]){
    $batch_tmp='batch_'.$i;
    $batch_sel=$_POST[$batch_tmp];
    $typeexaminer_list[$batch_sel].=$typeexaminer[$i].',';
    }
    }

    mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE cia_att_examiner_batch SET del=0,  updated_by= '$a_username', updated_ip= '$a_user_ip', updated_dt = '$a_user_dt' WHERE del=1 AND course_id='$bt_course' AND academic_year='$bt_ayear' AND current_year='$bt_cyear' AND academic_type='$bt_academic'");
    for($i=1;$i<=$total_batch;$i++)
    {
    $roll_list='';
    if($typeexaminer_list[$i])
    $roll_list=substr($typeexaminer_list[$i],0,-1);

    $sql_tsub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM cia_att_examiner_batch WHERE del=0 AND course_id='$bt_course' AND academic_year='$bt_ayear' AND current_year='$bt_cyear' AND academic_type='$bt_academic' AND batch_no='$i' AND updated_dt='$a_user_dt' AND updated_ip='$a_user_ip' AND updated_by='$a_username'"));
    $batch_id=$sql_tsub[0];
    if($batch_id=='' && $roll_list)
    {
    $sql_query="INSERT INTO cia_att_examiner_batch(course_id, academic_year, current_year, academic_type,	batch_no, 	type_examiner, created_dt, created_ip, created_by) VALUES ('$bt_course', '$bt_ayear', '$bt_cyear', '$bt_academic',  '$i', '$roll_list',  '$a_user_dt', '$a_user_ip', '$a_username') ";
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
    }
    else {
    $sql_query='UPDATE cia_att_examiner_batch SET
    course_id= "'.$bt_course.'",
    academic_year= "'.$bt_ayear.'",
    current_year= "'.$bt_cyear.'",
    academic_type= "'.$bt_academic.'",
    batch_no= "'.$i.'",
    type_examiner= "'.$roll_list.'",
    del= "1",
    updated_by= "'.$a_username.'",
    updated_ip= "'.$a_user_ip.'",
    updated_dt = "'.$a_user_dt.'"
    where id ="'.$batch_id.'"';
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
    }
    }
  }
  if($result)
  {
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are added...</div>';
  $log_object=array($url_ref,'Update','Successful',$subject_name,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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
$subject_name_ref=$_POST['subject_name'];
$total_batch_ref=$_POST['total_batch'];

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];
$academic_year_exam=$row_c_academic['exam_academic_year'];
$academic_year_array['EXAM']=explode(',',$academic_year_exam);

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

        $bstr='';
        if($total_batch_ref || $semester_name_ref)
        $bstr="clearBatch();  ";

			   ?>
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>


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

                 
                 
                $a_year_temp1=explode('-',$academic_year_array[$course_name]['regular']);
                $a_year_1=$a_year_temp1[0]; 
                 echo '<optgroup label="'.$course_name.' | '.$degree_name.$department_name.' | '.$full_part_time.$self_finance_label.' | Regular">';

                for($i=$a_year_1;$i>=$year_of_start;$i--)
                {
                    $ac_year=$i.'-'.($i+1);
                    if($academic_year_array[$course_name]['regular']==$ac_year || in_array($ac_year,$academic_year_array['EXAM'])==true)
                    {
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


 
                    }
                } 
                 echo '</optgroup>';
                 
                 if($course_name=='U.G'){ 
                 $a_year_temp1=explode('-',$academic_year_array[$course_name]['additional']);
                $a_year_1=$a_year_temp1[0]; 
                 echo '<optgroup label="'.$course_name.' | '.$degree_name.$department_name.' | '.$full_part_time.$self_finance_label.' | Additional">';

                for($i=$a_year_1;$i>=$year_of_start;$i--)
                {
                    $ac_year=$i.'-'.($i+1);
                    if($academic_year_array[$course_name]['additional']==$ac_year || in_array($ac_year,$academic_year_array['EXAM'])==true)
                    { 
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
                } 
                 echo '</optgroup>';
                 }
                 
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
              $total_semester=$row_section['course_duration'];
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
         if($ref_academic_year!=''  && $ref_course_name!='' && $ref_course_id!=''   && $semester_name_ref!='' && $ref_academic_type!='')
         {

         $a_year_temp=$ref_academic_year;
         $course_name=$ref_course_name;
         $degree_name=$ref_course_id;
         $semester_name=$semester_name_ref;
         $academic_type=$ref_academic_type;



         if($total_batch_ref==''){
         $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM cia_att_examiner_batch WHERE course_id="'.$degree_name.'" AND academic_year="'.$a_year_temp.'" AND current_year="'.$semester_name.'" AND academic_type="'.$academic_type.'" AND del=1 ORDER BY batch_no+0 DESC LIMIT 0,1'));
         $total_batch_ref=1;
         if($sql_batch[0]>0)
         $total_batch_ref=$sql_batch[0];
         }
         ?>
           <div class="form-group ">
               
               
                <input type="hidden" name="total_batch" id="total_batch" type="text" class="form-control"  value="1"  >
               
                   
       </div> 

         <?PHP  }
         }
         ?>
         <?PHP if($total_batch_ref) { ?>
       <div class="form-group ">
       <div class="col-sm-12">
         <?PHP
         echo '
     <input type="hidden" name="bt_course" value="'.$degree_name.'" />
     <input type="hidden" name="bt_ayear" value="'.$a_year_temp.'" />
     <input type="hidden" name="bt_cyear" value="'.$semester_name.'" />
     <input type="hidden" name="bt_academic" value="'.$academic_type.'" />
     <table cellpadding="3" cellspacing="0" id="form_details_pane" class="table-bordered">
     <tr>
     <td width="10%" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">#</td>
     
     <td width="70%" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">Examiner Type</td>';
     $batch_list_details=array();
    
     for($i=1;$i<=$total_batch_ref;$i++)
     {
       echo '<td width="30"  valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" ><label><input type="checkbox" id="call_batch_'.$i.'" class="callbatch_'.$i.'" value="1" onchange="callCheckAll('.$i.')"/> Select</label></td>';
       $sql_batch='SELECT * FROM cia_att_examiner_batch WHERE course_id="'.$degree_name.'" AND academic_year="'.$a_year_temp.'" AND current_year="'.$semester_name.'" AND academic_type="'.$academic_type.'" AND batch_no="'.$i.'" AND del=1';
       $result_batch=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_batch);
       $row_batch=mysqli_fetch_array($result_batch);
       $type_examiner=$row_batch['type_examiner'];
       $batch_list_details[$i]=explode(',',$type_examiner);
       
     }
     echo '</tr>';


         
$current_date=date('Y-m-d');

   $sql_sub="SELECT id, examiner_type, examiner_name, course_id FROM cia_att_examiners_type WHERE del=1 ORDER BY id ASC";

         $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
         $counter=0;
         while(($row_section=mysqli_fetch_array($result_sub))!=false)
           {
               $s_id=$row_section[0];
         			$register_no=$row_section[1];
         			$student_name=$row_section[2];
         			$student_name=stripslashes($student_name);
         		
              echo ' <tr>
              <td valign="top" nowrap="nowrap">'.($counter+1).'</td>
          
          <td valign="top" nowrap="nowrap"><input type="hidden" name="typeexaminer[]" value="'.$register_no.'" />'.$student_name.'</td>';
          for($i=1;$i<=$total_batch_ref;$i++)
          {
            $checked='';
            if(in_array($register_no,$batch_list_details[$i])==true)
            $checked=' checked ';
            echo '<td valign="top" >
                  <input type="checkbox" class="cbatch_'.$i.'" name="batch_'.$counter.'" value="'.$i.'" '.$checked.' onchange="callCheckbox()"/>
                  </td>';
          }
          echo '</tr>';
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
<?PHP } ?>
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

var rno=document.getElementsByName('typeexaminer[]');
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
  var rno=document.getElementsByName('typeexaminer[]');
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
