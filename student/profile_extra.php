<?PHP 
session_start();
if(!$_SESSION['suclgusername_login']){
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

  $student_id=$_POST['student_id'];
  $s_id=$_POST['st_id'];


  $student_id=addslashes($student_id);
  $s_id=addslashes($s_id);
  if($student_id  && $s_id)
  {
  $sql_validate="SELECT * FROM student_profile_tb WHERE del=1 AND student_id='$student_id' AND id!='$s_id'  ORDER BY created_dt DESC";
  $result_validate=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_validate);
  if(mysqli_num_rows($result_validate)==0)
  {
  
  $t_language_known=$_POST['language_known'];
  $language_known=implode(',',$t_language_known);
  
  $update_query="UPDATE student_profile_tb SET 
  language_known ='".$language_known."',
  updated_dt='".$a_user_dt."',
  updated_ip='".$a_user_ip."',
  updated_by='".$a_username."'
  WHERE id='".$s_id."'";

 $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $update_query);

  if($result)
  {

  ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful',$s_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';


  $r_id=$_POST['st_id'];
  if($r_id)
  {
   

   
    //////////////////////////Extra Curricular//////////////////////////////
    $extra_curricular=$_POST['extra_curricular'];
    $extra_curricular_type=$_POST['extra_curricular_type'];
    $ec_id=$_POST['ec_id'];
    mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE student_ecurricular_tb SET
    del='0',
    updated_dt='".$a_user_dt."',
    updated_ip='".$a_user_ip."',
    updated_by='".$a_username."'
    WHERE student_id='".$r_id."'");
    for($ec=0;$ec<sizeof($extra_curricular_type);$ec++)
    {
    $ec_activity=addslashes($extra_curricular[$ec]);
    $ec_type=addslashes($extra_curricular_type[$ec]);
    $tec_id=addslashes($ec_id[$ec]);
    $ec_loc_temp='extra_curricular_loc_'.$ec;
    $ec_loc=$_POST[$ec_loc_temp];

    $ec_loc_list=addslashes(implode(',',$ec_loc));
    if($ec_activity && $tec_id=='')
    {
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO student_ecurricular_tb(student_id, category, activity_name, activity_type, created_dt, created_ip, created_by ) VALUES ('$r_id','$ec_type', '$ec_activity', '$ec_loc_list', '$a_user_dt', '$a_user_ip', '$a_username')");
    }
    else if($tec_id)
    {
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE student_ecurricular_tb SET
    category='".$ec_type."',
    activity_name='".$ec_activity."',
    activity_type='".$ec_loc_list."',
    del='1',
    updated_dt='".$a_user_dt."',
    updated_ip='".$a_user_ip."',
    updated_by='".$a_username."'
    WHERE id='".$tec_id."' ");
    }
    }
    //////////////////////////award
    $aw_year=$_POST['aw_year'];
    $aw_title=$_POST['aw_title'];
    $aw_notes=$_POST['aw_notes'];
    $aw_id=$_POST['aw_id'];
    mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE student_award_tb SET
    del='0',
    updated_dt='".$a_user_dt."',
    updated_ip='".$a_user_ip."',
    updated_by='".$a_username."'
    WHERE student_id='".$r_id."'");
    for($e=0;$e<sizeof($aw_year);$e++)
    {
    $a_year=addslashes($aw_year[$e]);
    $a_title=addslashes($aw_title[$e]);
    $a_notes=addslashes($aw_notes[$e]);

    $a_id=addslashes($aw_id[$e]);
    if($a_year && $a_id=='')
    {
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO student_award_tb(student_id, award_year, award_title, award_notes, created_dt, created_ip, created_by ) VALUES ('$r_id','$a_year', '$a_title',  '$a_notes', '$a_user_dt', '$a_user_ip', '$a_username')");
    }
    else if($t_id)
    {
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE student_award_tb SET
    award_year='".$a_year."',
    award_title='".$a_title."',
    award_notes='".$a_notes."',
    del='1',
    updated_dt='".$a_user_dt."',
    updated_ip='".$a_user_ip."',
    updated_by='".$a_username."'
    WHERE id='".$a_id."' ");
    }
    }

  }



  }
  }
  else
  {

   ////////////Update Log///////////////
  $log_object=array($url_ref,'Add','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Roll number Already Exist...</div>';

  }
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






?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
		<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>
    <style>
    .swidget{ min-height:320px; }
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
			   <!-- Popup message-->


         <?PHP
       $sql_search="SELECT * FROM student_profile_tb WHERE del=1 AND register_no='$a_username' ";
       $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
       if(mysqli_num_rows($result_search)>0){

         $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE del!=0 ORDER BY category_order ASC');
         $category_list=array();
         while(($row_section=mysqli_fetch_array($sql_section))!=false)
         {
         $s_id=$row_section['id'];
         $category_name=$row_section['category_name'];
         $category_sname=$row_section['category_sname'];
         $category_list[$s_id]=stripslashes($category_name);
         }


       $row_stu=mysqli_fetch_array($result_search);

         $u_sid=$row_stu['id'];
         $u_admission_no=$row_stu['admission_no'];
         $u_admission_date=$row_stu['admission_date'];
         $u_academic_year=$row_stu['academic_year'];
         $u_admission_source=$row_stu['admission_source'];
         $u_course_id=$row_stu['course_id'];
         $u_uregister_no=$row_stu['uregister_no'];
         $u_register_no=$row_stu['register_no'];
         $u_student_name=$row_stu['student_name'];
         $u_student_initial=$row_stu['student_initial'];
		 
         $u_language_known=$row_stu['language_known'];
        $u_scholar_ship=$row_stu['scholar_ship'];

      
       $u_language_known=stripslashes($u_language_known);

$language_known=explode(',',$u_language_known);

         if($u_admission_date  && $u_admission_date!='0000-00-00')
         $u_admission_date=date('d-m-Y',strtotime($u_admission_date));
         else
         $u_admission_date='';

        $u_sid=stripslashes($u_sid);
         $u_admission_no=stripslashes($u_admission_no);
         $u_academic_year=stripslashes($u_academic_year);
         $u_admission_source=stripslashes($u_admission_source);
         $u_course_id=stripslashes($u_course_id);
         $u_uregister_no=stripslashes($u_uregister_no);
         $u_register_no=stripslashes($u_register_no);
         $u_student_title=stripslashes($u_student_title);
         $u_student_name=stripslashes($u_student_name);
         $u_student_initial=stripslashes($u_student_initial);
        




         $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
         $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
         $row_c_academic=mysqli_fetch_array($result_c_academic);
         $academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
         $academic_year_array['P.G']=$row_c_academic['pg_academic_year'];

         $sql_course='SELECT course_name, degree_name, department_name FROM basic_setup_course_tb WHERE id="'.$u_course_id.'" ';
         $result_course=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_course);
         $row_course=mysqli_fetch_array($result_course);
         $bs_course_name=$row_course['course_name'];
         $bs_degree_name=$row_course['degree_name'];
         $bs_department_name=$row_course['department_name'];
         $bs_degree_name=stripslashes($bs_degree_name).(trim($bs_department_name)?" - ".stripslashes($bs_department_name):"");
         $ac_year=$academic_year_array[$bs_course_name];

         $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$u_sid' AND academic_year='$ac_year' AND course_id='$u_course_id'");
         $row_ac=mysqli_fetch_array($sql_ac);
         $ua_id =$row_ac['id'];
         $ua_current_year=$row_ac['current_year'];
         $ua_academic_type=$row_ac['academic_type'];
         $u_current_year=convertNYear($ua_current_year,$bs_course_name);

         $student_photo_link='';
         if(file_exists("../files/student_idcard/$u_register_no.png"))
         $student_photo_link="<img src='../files/student_idcard/$u_register_no.png'  />";
         if($student_photo=='')
         $student_photo_link="<img src='img/profile-avatar.jpg'  />";


/************** Languages Known **************/
$language_known_div='<div class="col-sm-6 student_container1">
        <section class="panel">
        <header class="panel-heading">
      Languages Known
        </header>
          <div class="col-sm-12">
        <div class="form" style="overflow-y:scroll;overflow-x: hidden;height:320px;">';
$e_counter=0;
$sql_section='SELECT * FROM  edu_setup_tb WHERE category="Languages Known"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
	 $c_id=$row_section['id'];
	 $category_name=$row_section['category_name'];
	 $category_sname=$row_section['category_sname'];
	 $category_name=stripslashes($category_name);
	 $category_sname=stripslashes($category_sname);
	 if($e_counter%2==0)
	 $class_name='inner_content_bg2';
	 else
	 $class_name='';
	 if(in_array($c_id,$language_known)==true)
	 $checked='checked';
	 else
	 $checked='';

	 $language_known_div.="<div class='form-group '>
		 <div class='col-sm-4'>
    <label for='language_known_$e_counter'  title='".htmlentities($category_name,ENT_QUOTES)."'>".htmlentities($category_sname,ENT_QUOTES)."</label></div>
        <div class='col-sm-1'>
         <label><input type='checkbox' name='language_known[]' id='language_known_$e_counter' value='$c_id' class='form-control' $checked> </label></div>
            </div>";
	 $e_counter++;
}
$language_known_div.='</div>
        </div>
        </section>
        </div>';


       $form_data=' <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" ><div class="col-sm-9" id="form_details_pane">
  <div class="row">'.$language_known_div.'</div><div class="row">'.ec_activities($u_sid).'</div><div class="row">'.student_award($u_sid).'</div>
		
	    <div class="row">

          <div class="col-sm-12">
          <section class="panel">
          <div class="col-sm-offset-2 col-sm-10 padding-tb15">
                <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Update">Update Profile</button>
				 <input name="st_id" type="hidden" class="input"  value="'.$u_sid.'"/>
				  <input name="student_id" type="hidden" class="input"  value="'.$a_username.'"/>
				 <input type="hidden" name="form_reset" value="'.date('His').rand(0000,1111).'" />
          </div>
          </section>
          </div>
        </div> </div></form>';       





       echo $form_data;
       }




/******************************Awards and Recog ition*********************************/
function student_award($st_id)
{
$student_award_details='<div class="row">
          <div class="col-sm-12">
          <section class="panel">
          <header class="panel-heading">
      Awards & Recognitions
          </header>
            <div class="panel-body">
          <div class="form">
          <div class="form-group " id="profile_content"><div class="col-sm-12">
      <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="award_mySampleTable">
	   <tr bgcolor="#CCCCCC">
	 <td width="5%" >S.No.</td>
	    <td width="20%" >Year</td>
		 <td width="25%" >Appreciation Received</td>
		<td width="50%" >Summary</td>
      </tr>';
$sql_search="SELECT * FROM student_award_tb WHERE del=1 AND student_id='$st_id' ORDER BY id ASC";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
if(mysqli_num_rows($result_search)>0)
{
$ecounter=0;
while(($row_search=mysqli_fetch_array($result_search))!=false)
{
$a_id=$row_search['id'];
$a_year=$row_search['award_year'];
$a_title=$row_search['award_title'];
$a_notes=$row_search['award_notes'];


$a_year=stripslashes($a_year);
$a_title=stripslashes($a_title);
$a_notes=stripslashes($a_notes);


$student_award_details.='<tr>
	  <td height="30" valign="middle" nowrap="nowrap" ><label>'.($ecounter+1).'</label></td>
	  <td valign="middle" nowrap="nowrap"><input name="aw_id[]" id="aw_id[]" type="hidden" value="'.$a_id.'" />
	  <input name="aw_year[]" id="aw_year[]" class="form-control" type="text" size="3" maxlength="4" value="'.htmlentities($a_year,ENT_QUOTES).'" /></td>
	  <td valign="middle" nowrap="nowrap"><input name="aw_title[]" id="aw_title[]" class="form-control" type="text" size="30" maxlength="255" value="'.htmlentities($a_title,ENT_QUOTES).'" /></td>
	  	  <td valign="middle" nowrap="nowrap"><input name="aw_notes[]" id="aw_notes[]" class="form-control" type="text" size="30" maxlength="255" value="'.htmlentities($a_notes,ENT_QUOTES).'" /></td>
      </tr>';
$ecounter++;
}
}
else
{
$student_award_details.='<tr>
	  <td height="30" valign="middle" nowrap="nowrap" ><label>1</label></td>
	  <td valign="middle" nowrap="nowrap"><input name="aw_year[]" id="aw_year[]" class="form-control" type="text" size="3" maxlength="4" /></td>
	  <td valign="middle" nowrap="nowrap"><input name="aw_title[]" id="aw_title[]" class="form-control" type="text" size="30" maxlength="255" /></td>
	  <td valign="middle" nowrap="nowrap"><input name="aw_notes[]" id="aw_notes[]" class="form-control" type="text" size="30" maxlength="255" /></td>
      </tr>	 ';
}



$student_award_details.=' </table> </div>

          <div class="col-sm-12 text-right">
		     <input name="button3" type="button" class="btn btn-sm btn-info"   onclick="ex_award_addRow()"   value="+" />
			 <input name="button3" type="button" class="btn btn-sm btn-info"   onclick="ex_award_removeRow()"   value="-" />
          </div>
          </div>


          </div>
          </div>
          </section>
          </div>

        </div>';
return $student_award_details;
}
/******************************extra_curricular_activities*********************************/
function ec_activities($st_id)
{
$search_list['extra_skills']['name']="Skills";
$search_list['extra_skills']['label']="Add-on Skill Sets";
$search_list['extra_curricular']['name']="Extra Curricular";
$search_list['extra_curricular']['label']="Extension Activities";
$search_list['area_interest']['name']="Area of Interest";
$search_list['area_interest']['label']="Area of Specialization";
$search_list['area_interests']['name']="Area of Interests";
$search_list['area_interests']['label']="Sports";
$ec_counter=0;
$extra_curricular_div='';
foreach($search_list as $ec_activity_name => $ec_activity_temp)
{
$ec_activity_search_label=$search_list[$ec_activity_name]['name'];
$ec_activity_title_label=$search_list[$ec_activity_name]['label'];
$ec_activity_ref_label=$ec_activity_name;
$extra_curricular_div.='<div class="col-sm-6 student_container1">
        <section class="panel">
        <header class="panel-heading">
   '.$ec_activity_title_label.'
        </header>
          <div class="col-sm-12" >
        <div class="form" style="overflow-y:scroll;overflow-x: hidden;height:420px;"> ';
$c_counter=0;
$sql_section='SELECT * FROM  edu_setup_tb WHERE category="'.$ec_activity_search_label.'"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
		$c_id=$row_section['id'];
		$category_name=$row_section['category_name'];
		$category_sname=$row_section['category_sname'];
		$sub_category=$row_section['sub_category'];
		$category_name=stripslashes($category_name);
		$category_sname=stripslashes($category_sname);
		$sub_category=stripslashes($sub_category);
		if($c_counter%2==0)
		$class_name='inner_content_bg2';
		else
		$class_name='';
		$sql_ect='SELECT * FROM  student_ecurricular_tb WHERE student_id="'.$st_id.'" AND activity_name="'.$c_id.'" AND category="'.$ec_activity_ref_label.'" AND del=1';
		$result_ect=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_ect);
		if(mysqli_num_rows($result_ect)>0)
		{
		$row_ect=mysqli_fetch_array($result_ect);
		$ect_id=$row_ect['id'];
		$ect_atype=$row_ect['activity_type'];
		$checked='checked';
		}
		else
		{
		$checked='';
		$ect_id='';
		$ect_atype='';
		}
		$sub_category_str='';
		$ect_atype_list=array();
		if($sub_category)
		{
		$ect_atype_list=explode(',',$ect_atype);
		$sub_category_str='<select name="extra_curricular_loc_'.$ec_counter.'[]"  class="form-control multiple_check" id="extra_curricular_loc_'.$ec_counter.'" multiple >';
		$sub_category_list=explode(',',$sub_category);
		foreach($sub_category_list as $scat){
		$scat=trim($scat);
		if($scat)
		{
		if(in_array($scat,$ect_atype_list)==true)
		$sub_category_str.="<option value='".htmlentities($scat,ENT_QUOTES)."' selected>".htmlentities($scat,ENT_QUOTES)."</option>";
		else
		$sub_category_str.="<option value='".htmlentities($scat,ENT_QUOTES)."' >".htmlentities($scat,ENT_QUOTES)."</option>";
		}
		}
		$sub_category_str.="</select>";
		}
		else
		$sub_category_str='<input name="extra_curricular_loc_'.$ec_counter.'[]"  type="hidden">';


		$extra_curricular_div.="<div class='form-group ' >
		 <div class='col-sm-4'>
       <label for='extra_curricular_$ec_counter'  title='".htmlentities($category_name,ENT_QUOTES)."'>".htmlentities($category_sname,ENT_QUOTES)."</label></div>
        <div class='col-sm-1'>
        <input type='checkbox' name='extra_curricular[$ec_counter]' id='extra_curricular_$ec_counter' value='$c_id' class='form-control' $checked>		<input name='extra_curricular_type[$ec_counter]' value='$ec_activity_ref_label' type='hidden'><input name='ec_id[$ec_counter]' value='$ect_id' type='hidden'></label></div>
        <div class='col-sm-6'>".$sub_category_str."</div>
        </div>";
		$c_counter++;
		$ec_counter++;
}
$extra_curricular_div.='
        </div>
        </div>
        </section>
        </div>';
}
return $extra_curricular_div;
}
       	?>



                      </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>



   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'].$basic_js_details_array['date_picker'];;?>
<script>

   $(document).ready(function() {
     	$(function() {$('.multiple_check').change(function(){}).multipleSelect({ });});
      });
	  


///////////////Award////////////////////
function ex_award_addRow()
{
var tbl = document.getElementById('award_mySampleTable');
	var lastRow = tbl.rows.length;
	var iteration = lastRow;
	var row = tbl.insertRow(lastRow);
	row.style.verticalAlign ='top';
	row.style.height ='30px';

	var i=iteration-1;
	var cellTwo = row.insertCell(0);
	cellTwo.innerHTML = iteration;

	var cellTwo = row.insertCell(1);
	cellTwo.innerHTML='<input name="aw_year[]" id="aw_year[]" class="form-control" type="text"  maxlength="4" />';

	var cellTwo = row.insertCell(2);
	cellTwo.innerHTML='<input name="aw_title[]" id="aw_title[]" class="form-control" type="text"  maxlength="255" />';

	var cellTwo = row.insertCell(3);
	cellTwo.innerHTML='<input name="aw_notes[]" id="aw_notes[]" class="form-control" type="text"  maxlength="255" />';

}


/////////////////////Remove Row////////////////////////////
function ex_award_removeRow()
{
  var tbl = document.getElementById('award_mySampleTable');
  var lastRow = tbl.rows.length;
  if (lastRow > 2)
  {
	var r=confirm("Confirm to remove last row!");
	if (r==true)
	tbl.deleteRow(lastRow - 1);
 }
}


 </script>

  </body>
</html>
