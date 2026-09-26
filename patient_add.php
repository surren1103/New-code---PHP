<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
/*** F5 ****/
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
/*** F5 ****/
  if($_POST['Submit']=='Submit' || $_POST['Submit']=='Submit_Print')
  {
      $patient_status=$_POST['patient_status'];
$patient_id=$_POST['patient_id'];
$sql_validate="SELECT * FROM patient_profile_tb WHERE del=1 AND patient_id='$patient_id'  ORDER BY created_dt DESC";
$result_validate=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_validate);

if(mysqli_num_rows($result_validate)==0)
{

$patient_name=$_POST['patient_name']; 
$patient_age=$_POST['patient_age']; 
$patient_sex=$_POST['patient_sex']; 
$contact_no=$_POST['contact_no']; 
$contact_address=$_POST['contact_address'];  
  
$patient_name=addslashes($patient_name);
$patient_age=addslashes($patient_age);
$patient_sex=addslashes($patient_sex);
$contact_no=addslashes($contact_no);
$contact_address=addslashes($contact_address);  

   $sql_query="INSERT INTO patient_profile_tb(patient_id, patient_name,patient_age, patient_sex, contact_no, contact_address, created_dt, created_ip, created_by) VALUES 
( '$patient_id', '$patient_name', '$patient_age', '$patient_sex', '$contact_no', '$contact_address', '$a_user_dt', '$a_user_ip', '$a_username')";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
if($result)
{
$sql_check='SELECT id FROM patient_profile_tb WHERE patient_id="'.$patient_id.'"  AND created_dt="'.$a_user_dt.'"  AND created_ip="'.$a_user_ip.'"  AND created_by="'.$a_username.'"  AND del=1 ORDER BY id DESC';
$result_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_check);
$row_check=mysqli_fetch_array($result_check);
$r_id=$row_check['id'];
  
  
    //////////////////////////Symtoms//////////////////////////////
$symptoms=$_POST['symptoms'];
$symptoms=implode(',',$symptoms);
$p_department=$_POST['department'];

  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO patient_profile_related_tb(patient_profile_id, department, symptoms,  created_dt, created_ip, created_by ) VALUES ('$r_id','$p_department', '$symptoms', '$a_user_dt', '$a_user_ip', '$a_username')");
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are added...</div>';
  $log_object=array($url_ref,'Add','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
}//patient Id already exists
 if($patient_status==2)
      {
      $hide_2='style="display:block;"';
      $hide_1='style="display:none;"';
        $old_checked="checked";
      }
      else
      {
      $hide_1='style="display:block;"';
      $hide_2='style="display:none;"';
        $new_checked="checked";
      }
}
else if($_POST['go']=='Go'){
$old_patient_id=$_POST['old_patient_id'];
$patient_status=$_POST['patient_status'];
$sql_search="SELECT * FROM patient_profile_tb WHERE del=1 AND patient_id='$old_patient_id' ";

$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
$row_search=mysqli_fetch_array($result_search);
if(mysqli_num_rows($result_search)>0)
{
$patient_profile_id=$row_search['id'];
$old_patient_name=$row_search['patient_name'];
$old_patient_age=$row_search['patient_age'];
$old_patient_sex=$row_search['patient_sex'];
$old_contact_no=$row_search['contact_no'];
$old_contact_address=$row_search['contact_address'];

$old_sex1=$old_sex2=$old_sex3='';
if($old_patient_sex=="Male")
$old_sex1='checked';
else if($old_patient_sex=="Female")
$old_sex2='checked';
else if($old_patient_sex=="Transgender")
$old_sex3='checked';
else
$old_sex1='checked';

$sql_pp='SELECT * FROM  patient_profile_related_tb WHERE patient_profile_id="'.$patient_profile_id.'" AND del=1 ORDER BY id ASC';
$result_pp=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_pp);
$symptoms_type_detail="<ol>";
$scounter=0;
while(($row_pp=mysqli_fetch_array($result_pp))!=false)
{
	 $pp_id=$row_pp['id'];
	 $old_symptoms=$row_pp['symptoms'];
	 $old_depart=$row_pp['department'];
     $old_created_dt=$row_search['created_dt'];
	 $symptoms_type=explode(',',$old_symptoms); 

	 
 $sql_dept='SELECT * FROM  staff_dept_master WHERE  del=1 AND id="'.$old_depart.'"';
 $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_dept);
 $row_dept=mysqli_fetch_array($result_dept);
 $c_id=$row_dept['id'];
 $old_department=$row_dept['name'];
 $old_department=stripslashes($old_department);
 
 $sql_sym='SELECT * FROM symptoms_tb WHERE del=1 ORDER BY id ASC';
 $result_sym=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sym);
 $symptoms_type1='';
 while(($row_sym=mysqli_fetch_array($result_sym))!=false)
 {
 $r_id=$row_sym['id'];
 $r_symptoms=$row_sym['title'];
 
 if(in_array($r_id,$symptoms_type)==true)
 $symptoms_type1.=$r_symptoms.', ';

 }
 $rsymptoms_type=substr($symptoms_type1,0,-2);
 $symptoms_type_detail.="<li><strong>Consulted On : </strong>".($old_created_dt?date('d-m-Y',strtotime($old_created_dt)):'')."</br><strong>Symptoms | Department :</strong>".$rsymptoms_type." | ".$old_department."</li>";
 
 $scounter++;
 
}//profile_related_whhile

$symptoms_type_detail.="</ol>";


} else{
$report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Wrong!</strong> Your details are not in our database...</div>';
 ///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);   
} //ifpatient
     
 if($patient_status==2)
      {
      $hide_2='style="display:block;"';
      $hide_1='style="display:none;"';
        $old_checked="checked";
      }
      else
      {
      $hide_1='style="display:block;"';
      $hide_2='style="display:none;"';
        $new_checked="checked";
      }
         
     
 }else if($_POST['OSubmit']=='OSubmit' || $_POST['OSubmit']=='OSubmit_Print'){
  
$old_patient_rid=$_POST['old_patient_related_id']; 
$patient_status=$_POST['patient_status'];  
$opatient_age=$_POST['old_patient_age']; 
$opatient_sex=$_POST['old_patient_sex']; 
$ocontact_no=$_POST['old_contact_no']; 
$ocontact_address=$_POST['old_contact_address'];  
  

$opatient_age=addslashes($opatient_age);
$opatient_sex=addslashes($opatient_sex);
$ocontact_no=addslashes($ocontact_no);
$ocontact_address=addslashes($ocontact_address);  

$insert_query="UPDATE patient_profile_tb SET
patient_age=	'$opatient_age',
patient_sex=	'$opatient_sex',
contact_no=	'$ocontact_no',
contact_address=	'$ocontact_address',
updated_dt=	'$a_user_dt',
updated_ip=	'$a_user_ip',
updated_by=	'$a_username'
where id='$old_patient_rid'"; 
 $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $insert_query); 

      //////////////////////////Symtoms//////////////////////////////
$osymptoms=$_POST['old_symptoms'];
$osymptoms=implode(',',$osymptoms);
$odepartment=$_POST['old_department'];

  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO patient_profile_related_tb(patient_profile_id, department, symptoms,  created_dt, created_ip, created_by ) VALUES ('$old_patient_rid','$odepartment', '$osymptoms', '$a_user_dt', '$a_user_ip', '$a_username')");
 if($result)
{
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are added...</div>';
  $log_object=array($url_ref,'Add','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
}
   if($patient_status==2)
      {
      $hide_2='style="display:block;"';
      $hide_1='style="display:none;"';
        $old_checked="checked";
      }
      else
      {
      $hide_1='style="display:block;"';
      $hide_2='style="display:none;"';
        $new_checked="checked";
      }
 }


//else

}//f5
}else
{
$academic_date=$_POST['attendance_date'];
if($academic_date=='')
$academic_date=date('d-m-Y');
else
$academic_date=date('d-m-Y',strtotime($academic_date)); 


 $patient_status=$_POST['patient_status'];
// $hide_1=$hide_2=' style="display:none;" ';
      if($patient_status==2)
      {
      $hide_2='style="display:block;"';
      $hide_1='style="display:none;"';
        $old_checked="checked";
      }
      else
      {
      $hide_1='style="display:block;"';
      $hide_2='style="display:none;"';
        $new_checked="checked";
      }
    
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

$academic_date=date('d-m-Y');
$current_date=date('Y-m-d');
            $sql_token='SELECT id FROM  patient_profile_related_tb WHERE created_dt LIKE "'.$current_date.'%"  AND del=1 ORDER BY id ASC';
            $result_token=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_token);
         	$token_id=mysqli_num_rows($result_token);
         	
         	              
 
    
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>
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
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                     <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
                      <div class="form-group "> 
                     <label for="current_date" class="control-label col-sm-2">
            Date<span class="text-danger" >*</span>
        </label> <div class="col-sm-2">
             <input name="attendance_date" type="text" class="form-control" id="attendance_date" style="text-transform: uppercase; width: 180px; font-size: 23px; line-height: 22px; float: left; height: 40px !important; font-weight: bold; " value="<?PHP echo $academic_date ?>"  readonly="">
             </div>
        <label for="token_id" class="control-label col-sm-1">
            Ref.No.<span class="text-danger" >*</span>
        </label><div class="col-sm-3"><input name="token_no" type="text" class="form-control" id="token_no"  style="text-transform: uppercase; width: 180px; font-size: 23px; line-height: 22px; float: left; height: 40px !important; font-weight: bold; " maxlength="10" value="<?PHP echo ($token_id+1) ?>" readonly="">
        </div>
        </div>
  <div class="form-group ">
        <label for="patient_sex" class="control-label col-sm-2">
            Patient<span class="text-danger" >*</span>
        </label>
        <div class="col-sm-3">
          <label>    <input name="patient_status" id="patient_status" type="radio" value="1" <?PHP echo   $new_checked ?> onclick="call_Patient(this.value)"  />
             New</label>
          <label>  <input name="patient_status" id="patient_status" type="radio" value="2" <?PHP echo   $old_checked ?> onclick="call_Patient(this.value)" />
              Old </label></div></div>
         <div id="div_new"  <?PHP echo  $hide_1  ?>>
<?PHP 
$sql_hint="SELECT  CONCAT('P',LPAD((substr(patient_id,5)+1),5,'0')) FROM patient_profile_tb WHERE del=1 ORDER BY  substr(patient_id,5)+0 DESC, patient_id DESC";
$result_hint=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_hint);
$row_hint=mysqli_fetch_array($result_hint);
$last_admission_no=$row_hint[0];
if($last_admission_no=='')
$patient_id_hint='P00001';
else
$patient_id_hint=$last_admission_no;
?>
                    <div class="form-group ">
                   		 <label for="patient_name" class="control-label col-sm-2">Patient Id  <span class="text-danger">*</span></label>
                   		 <div class="col-sm-2"><input name="patient_id" type="text" class="form-control" id="patient_id" style="text-transform: uppercase; width: 180px; font-size: 23px; line-height: 22px; float: left; height: 40px !important; font-weight: bold; " required  value="<?PHP echo $patient_id_hint ?>" readonly/>
                   		 </div>
                    </div>
                    <div class="form-group ">
                   		 <label for="patient_name" class="control-label col-sm-2">Patient Name  <span class="text-danger">*</span></label>
                   		 <div class="col-sm-3"><input name="patient_name" type="text" class="form-control" id="patient_name" required  />
                   		 </div>
                    </div>
                     <div class="form-group ">
                     		<label for="patient_age" class="control-label col-sm-2">Age  </label>
                     		<div class="col-sm-1">
                     		<input name="patient_age" type="text" class="form-control" id="patient_age" />
                       		</div>
                       </div>
   <div class="form-group ">
        <label for="patient_sex" class="control-label col-sm-2">
            Gender<span class="text-danger" >*</span>
        </label>
        <div class="col-sm-3">
          <label>    <input name="patient_sex" type="radio" value="Male" checked="checked"  />
             Male</label>
          <label>  <input name="patient_sex" id="patient_sex" type="radio" value="Female" />
              Female </label>
           <label>  <input name="patient_sex" type="radio" value="Transgender" />
               Trans </label>
        </div>
        </div>

                     <div class="form-group ">
                       <label for="contact_no" class="control-label col-sm-2">Contact No</label>
                             <div class="col-sm-3">
							<input name="contact_no" type="text" class="form-control" id="contact_no"  />	
                                         </div>
                                      </div>
                <div class="form-group " > 
				 <label for="contact_address" class="control-label col-sm-2">Address </label>
				 <div class="col-sm-3"><textarea name="contact_address"   class="form-control" id="contact_address"></textarea></div>
					  </div>
 <div class="form-group ">
        <label for="symptoms" class="control-label col-sm-2">
          Symptoms
        </label>
        <div class="col-sm-3">
          <select name="symptoms[]" id="symptoms" class="form-control multiple_check"  multiple="multiple">
	  <?PHP
	$sql_c_academic='SELECT * FROM symptoms_tb WHERE del=1 ORDER BY s_order ASC';
	$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
	while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
	{
	$sym_id=$row_c_academic['id'];
	$sym_type=$row_c_academic['title'];
	echo '<option value="'.$sym_id.'"  >'.$sym_type.'</option>';
	}


	?>
	  </select>
        </div>
        </div>
<div class="form-group ">
                       <label for="department" class="control-label col-sm-2">Department</label>
                             <div class="col-sm-3">
                                 <select name="department"  class="form-control" id="department"  >
                               <option value="">--Select--</option>
                                <?PHP 
	$sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
	$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	while(($row_section=mysqli_fetch_array($result_section))!=false)
	{
	$c_id=$row_section['id'];
	$category_name=$row_section['name'];
	$category_name=stripslashes($category_name);
	$department_array[$c_id]=$category_name;
	if($c_id==13)
echo '<option value="'.$c_id.'" selected>'.htmlentities($category_name,ENT_QUOTES).'</option>';
else
echo '<option value="'.$c_id.'">'.htmlentities($category_name,ENT_QUOTES).'</option>';
	}
          ?></select>                               </div>
                                      </div>
                  

                   		   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Submit">Save</button>
                                              <button class="btn btn-info" type="submit" name="Submit" value="Submit_Print">Save & Print</button>
											  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                                          </div>
                                      </div>
<!-- div newclose--></div> 
<div id="div_old" <?PHP echo  $hide_2  ?>>
    
    <div class="form-group "> 
		<label for="admission_no" class="control-label col-sm-2">Patient Id<span class="text-danger">*</span></label>
		<div class="col-sm-4">
		<input name="old_patient_id" type="text" class="form-control input-lg" id="old_patient_id" style="text-transform: uppercase; width: 180px; font-size: 23px; line-height: 22px; float: left; height: 40px !important; font-weight: bold; " maxlength="10"  value="<?PHP echo $old_patient_id ?>">
		<input name="go" type="submit" class="btn btn-lg btn-primary" id="go" value="Go" style="border-radius: 0px; height: 40px; padding: 0 20px; font-size: 23px;">
	<input name="old_patient_related_id" type="hidden" class="form-control" id="old_patient_related_id" value="<?PHP echo $patient_profile_id ?>" readonly/>
		</div>
</div>

                    <div class="form-group ">
                   		 <label for="old_patient_name" class="control-label col-sm-2">Patient Name  <span class="text-danger">*</span></label>
                   		 <div class="col-sm-3"><input name="old_patient_name" type="text" class="form-control" id="old_patient_name"   value="<?PHP echo $old_patient_name ?>"/>
                   		 </div>
                    </div>
                     <div class="form-group ">
                     		<label for="old_patient_age" class="control-label col-sm-2">Age  </label>
                     		<div class="col-sm-1">
                     		<input name="old_patient_age" type="text" class="form-control" id="old_patient_age" value="<?PHP echo $old_patient_age ?>" />
                       		</div>
                       </div>
   <div class="form-group ">
        <label for="old_patient_sex" class="control-label col-sm-2">
            Gender
        </label>
        <div class="col-sm-3">
          <label>    <input name="old_patient_sex" type="radio" value="Male" <?PHP echo $old_sex1; ?>  />
             Male</label>
          <label>  <input name="old_patient_sex" id="old_patient_sex" type="radio" value="Female" <?PHP echo $old_sex2; ?> />
              Female </label>
           <label>  <input name="old_patient_sex" type="radio" value="Transgender" <?PHP echo $old_sex3; ?>/>
               Trans </label>
        </div>
        </div>

                     <div class="form-group ">
                       <label for="old_contact_no" class="control-label col-sm-2">Contact No</label>
                             <div class="col-sm-3">
							<input name="old_contact_no" type="text" class="form-control" id="old_contact_no" value="<?PHP echo $old_contact_no ?>" />	
                                         </div>
                                      </div>
                <div class="form-group " > 
				 <label for="old_contact_address" class="control-label col-sm-2">Address </label>
				 <div class="col-sm-3"><textarea name="old_contact_address"   class="form-control" id="old_contact_address"><?PHP echo $old_contact_address  ?></textarea></div>
					  </div>
					   <div class="form-group ">
        <label for="previous_details" class="control-label col-sm-2">
         Previous Details
        </label><div class="col-sm-3"><?PHP echo $symptoms_type_detail; ?></div>
        </div>
 <div class="form-group ">
        <label for="old_symptoms" class="control-label col-sm-2">
          Symptoms
        </label>
        <div class="col-sm-3">
 <select name="old_symptoms[]" id="old_symptoms" class="form-control multiple_check"  multiple="multiple">
	  <?PHP
	$sql_c_academic='SELECT * FROM symptoms_tb WHERE del=1 ORDER BY s_order ASC';
	$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
	while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
	{
	$sym_id=$row_c_academic['id'];
	$sym_type=$row_c_academic['title'];
	echo '<option value="'.$sym_id.'"  >'.$sym_type.'</option>';
	}


	?>
	  </select>
        </div>
        </div>
<div class="form-group ">
                       <label for="old_department" class="control-label col-sm-2">Department</label>
                             <div class="col-sm-3">
                                 <select name="old_department"  class="form-control" id="old_department"  >
                               <option value="">--Select--</option>
                                <?PHP 
	$sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
	$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	while(($row_section=mysqli_fetch_array($result_section))!=false)
	{
	$c_id=$row_section['id'];
	$category_name=$row_section['name'];
	$category_name=stripslashes($category_name);
	$department_array[$c_id]=$category_name;
	if($c_id==13)
echo '<option value="'.$c_id.'" selected>'.htmlentities($category_name,ENT_QUOTES).'</option>';
else
echo '<option value="'.$c_id.'">'.htmlentities($category_name,ENT_QUOTES).'</option>';
	}
          ?></select>                               </div>
                                      </div>
                  

                   		   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="OSubmit" type="submit" value="OSubmit">Save</button>
                                              <button class="btn btn-info" type="submit" name="OSubmit" value="OSubmit_Print">Save & Print</button>
											  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                                          </div>
                                      </div>

                                  </form>
                              </div>
						  <?PHP   echo $report ?>
						   </div>
                      </section></div>    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>

<?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'].$basic_js_details_array['date_picker'];?>
<script>
$(document).ready(function(){
// $( "#attendance_date" ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0, endDate:"<?PHP echo date('d-m-Y'); ?>"   });
 $('.multiple_check').change(function(){}).multipleSelect({ });
});

function call_Patient(val){
  
   if(val==1)
   {
     document.getElementById("div_new").style.display="block";
     document.getElementById("div_old").style.display="none";
   }else{
     document.getElementById("div_new").style.display="none";
     document.getElementById("div_old").style.display="block";  
   }
    
}
</script>
  </body>
</html>
