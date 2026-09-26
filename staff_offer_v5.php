<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $category_ref=$_POST['category'];
  $course_name_ref=$_POST['category_sname'];
	
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['Submit']=='Delete')
  {
	  $category_ref=addslashes($category_ref);
	  $sql_query='UPDATE staff_offer_tb SET
		del= "0",
		updated_dt= "'.$a_user_dt.'",
		updated_ip= "'.$a_user_ip.'",
		updated_by= "'.$a_username.'"
		where id = "'.$category_ref.'"';
	  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
	  if($result)
	  {
	  $report='<div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are deleted...</div>';
	  ///////////////Update Log////////////////
	  $log_object=array($url_ref,'Delete','Successful',$category_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
	  insert_log($log_object);
	  }
	  else
	  {
	  $report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
	  ///////////////Update Log////////////////
	  $log_object=array($url_ref,'Delete','Unsuccessful',$category_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
	  insert_log($log_object);
	  }
  }
  else if($_POST['Submit']=='Update')
  { 
//	  $course_name=$_POST['course_name'];
	  $offer_date=$_POST['offer_date'];
	  $joined_date=$_POST['joined_date'];
	  $offer_staffname=$_POST['offer_staffname'];
	  $mobile_no=$_POST['mobile_no'];
	  $category_ref=$_POST['category'];
	    
	  $category_ref=addslashes(trim($category_ref)); 
	  $course_name=addslashes(trim($course_name)); 
	  $offer_staffname=addslashes(trim($offer_staffname));
	  $mobile_no=addslashes(trim($mobile_no));
	  if($joined_date)$joined_date=date('Y-m-d',strtotime($joined_date));
	  if($offer_date)$offer_date=date('Y-m-d',strtotime($offer_date));
	   


 
	  if($category_ref=='add_new' && $course_name)
	  {
		  $sql_query="INSERT INTO staff_offer_tb(staff_name, joined_date, offer_date,  mobile_1, created_dt, created_ip, created_by) VALUES 
		  ('$offer_staffname',  '$joined_date', '$offer_date', '$mobile_no', '$a_user_dt', '$a_user_ip', '$a_username') ";
		  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
		  if($result)
		  {
			  $sql_sel="SELECT id from staff_offer_tb WHERE staff_name='$offer_staffname' AND created_dt='$a_user_dt' AND created_ip='$a_user_ip' AND created_by='$a_username' AND del=1 ORDER BY created_dt DESC";
			  $result_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sel);
			  $row_sel=mysqli_fetch_array($result_sel);
			  $category_ref=$row_sel[0];
		  } 
	  }
	  else if($category_ref && is_numeric($category_ref) && $course_name)
	  {
		  $sql_change="UPDATE staff_offer_tb SET
		  staff_name= '".$offer_staffname."', 
		  joined_date= '".$joined_date."',
		  offer_date= '".$offer_date."',
		  mobile_1= '".$mobile_no."',
		  updated_by= '".$a_username."',
		  updated_ip= '".$a_user_ip."',
		  updated_dt = '".$a_user_dt."'
		  WHERE del =1 AND id= '".$category_ref."'";
		  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change); 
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

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_array['P.G']=$row_c_academic['pg_academic_year'];
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>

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

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
          <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
    

          <div class="form-group ">
          <label for="course_name" class="control-label col-sm-2">Feedback <span class="text-danger" >*</span></label>
          <div class="col-sm-3">
          <select name="category" id="category" class="form-control" onchange="this.form.submit()" >
          <option value="">--Select--</option>
		  <?PHP
			
			$final_feedback=array();
			
			if($category_ref=="add_new")
			{
				echo '<option value="add_new" selected="selected" >Add New</option>'; 
				
				$final_feedback['offer_staffname']=$_POST['offer_staffname'];
				$final_feedback['mobile_no']=$_POST['mobile_no'];
				$final_feedback['joined_date']=($_POST['joined_date']?$_POST['joined_date']:date('d-m-Y'));
				$final_feedback['offer_date']=($_POST['offer_date']?$_POST['offer_date']:date('d-m-Y'));
			}
			else
				echo '<option value="add_new" >Add New</option>'; 
			$sql_section='SELECT * FROM  staff_offer_tb WHERE   del=1 ORDER BY offer_date ASC';
			$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section); 
			while(($row_section=mysqli_fetch_array($result_section))!=false)
			{
				$f_id=$row_section['id'];
				$f_staff_name=$row_section['staff_name'];
				$f_mobile_no=$row_section['mobile_1']; 
				$f_joined_date=$row_section['joined_date']; 
				$f_offer_date=$row_section['offer_date'];
				
				if($f_joined_date && $f_joined_date!='0000-00-00')
					$f_joined_date=date('d-m-Y',strtotime($f_joined_date));
				else
					$f_joined_date='';
				
				if($f_offer_date && $f_offer_date!='0000-00-00')
					$f_offer_date=date('d-m-Y',strtotime($f_offer_date));
				else
					$f_offer_date='';
				
				if($category_ref==$f_id)
				{
					$final_feedback['id']=$f_id;
					$final_feedback['joined_date']=$f_joined_date;
					$final_feedback['offer_date']=$f_offer_date;
					$final_feedback['staff_name']=$f_staff_name;
					$final_feedback['mobile_1']=$f_mobile_no;
					$final_feedback['course_id']=$row_section['course_id'];
					
					echo '<option value="'.$f_id.'" selected>'.stripslashes($f_staff_name).' | '.$f_offer_date.' </option>';
				}
				else
					echo '<option value="'.$f_id.'" >'.stripslashes($f_staff_name).' | '.$f_offer_date.' </option>';
			}   
	     ?> 
          </select>
          </div>
         </div>
    <?PHP
    if($category_ref)
    {
    ?>
	
  <div class="form-group ">
	 
		<label for="i_date" class="control-label col-sm-1">Offer Date<span class="text-danger" >*</span></label>
		<div class="col-sm-2">
		 <input name="offer_date" type="text"  class="form-control dtcalendar"  id="offer_date"  required value="<?PHP echo $final_feedback['offer_date'] ?>"  maxlength="16" />
		</div>
		 
   </div>
	
	<div class="form-group ">
        
        
        
	  <label for="course_name" class="control-label col-sm-2">staff_name<span class="text-danger" >*</span></label>
	  
	  <div class="col-sm-2">
          <?PHP
            $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  edu_setup_tb WHERE category="Staff Name Title"  AND del!=0 ORDER BY category_order ASC');
            $fchecked=' checked ';
            while(($row_section=mysqli_fetch_array($sql_section))!=false)
           {
            $s_id=$row_section['id'];
            $category_name=$row_section['category_name'];
            $category_sname=$row_section['category_sname'];
            echo "<label><input type='radio'  name='staff_title' $fchecked value='$category_name'> ".stripslashes($category_name)."  </label> ";
            $fchecked='';
           }
           ?>
        </div>
	  <div class="col-sm-4"><input name="offer_staffname" type="text" placeholder="Staff Name" class="form-control" id="offer_staffname"  value="<?PHP echo $final_feedback['staff_name'] ?>" /> 
	  </div>
        <div class="col-sm-1">
         <input name="staff_initial" type="text" placeholder="Initial" class="form-control" id="staff_initial" size="10" maxlength="6" onkeyup="dodacheck(this);"/>
        </div>
        <div class="col-sm-1">
        
          <select name="class_type[]" id="class_type" class="form-control multiple_check"  multiple="multiple">
	  <?PHP
	$sql_c_academic='SELECT DISTINCT(course_name) FROM basic_setup_course_tb WHERE del=1 ORDER BY id ASC';
	$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
	while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
	{
	$class_type=$row_c_academic['course_name'];
	echo '<option value="'.$class_type.'"  >'.$class_type.'</option>';
	}


	?>
	  </select>
        </div>
        </div>
 
 <div class="form-group ">
        <label for="job_category" class="control-label col-sm-2">
            Category
        </label>
        <div class="col-sm-2">
         <select name="job_category" class="form-control" id="job_category"  >
            <option value="">-- Category --</option>
						<?PHP
						$sql_c_academic='SELECT * FROM  edu_setup_tb WHERE category="Category"  AND del!=0 ORDER BY category_order ASC';
						$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
						while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
						{
                                                          $s_id=$row_c_academic['id'];                                                                      $category_name=$row_c_academic['category_name'];
						echo '<option value="'.$s_id.'"  >'.$category_name.'</option>';
						}
						?>
          </select>
        </div>
        
        
        <div class="col-sm-2">
          <select name="subject_specialization" id="subject_specialization"  class="form-control"  onchange="call_designation()"><option value="">--Department--</option>
 	  <?PHP
 		$sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
 		$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
 		while(($row_section=mysqli_fetch_array($result_section))!=false)
 		{
 				$s_id=$row_section['id'];
 				$category_name=$row_section['name'];
 				$category_name=stripslashes($category_name);
 			echo "<option value='$s_id' >".htmlentities($category_name,ENT_QUOTES)."</option>";
 		}
 	?>
 	  </select>
        </div>
        
          
          <div class="col-sm-2" id="designation_span">
            <select name="designation" id="designation"  class="form-control"  ><option value="">--Designation--</option>

  	  </select>
        </div>
        </div>

       <div class="form-group ">
        <label for="staff_gender" class="control-label col-sm-2">
            Gender<span class="text-danger" >*</span>
        </label>
        <div class="col-sm-2">
          <label>    <input name="staff_gender" type="radio" value="Male" checked="checked"  onclick="call_name_title()"/>
             Male</label>
          <label>  <input name="staff_gender" id="staff_gender" type="radio" value="Female"  onclick="call_name_title()"/>
              Female </label>
           <label>  <input name="staff_gender" type="radio" value="Transgender"  onclick="call_name_title()"/>
               Trans </label>
        </div>
        
        
        <div class="col-sm-2">
         <input name="mobile_1" type="text" placeholder="Mobile No" class="form-control" id="mobile_1" size="25" maxlength="10" onkeyup="validatephone(this)"/>
        </div>
        
        
        <div class="col-sm-3">
       <input name="email_id" type="text" placeholder="Email Id" class="form-control" id="email_id" size="25" maxlength="155" />
        </div>
        </div>
	 
	 <div class="form-group ">
        <label for="permanent_address" class="control-label col-sm-2">
            Permanent Address
        </label>
		<div class="col-sm-1">
            <input name="door_no" type="text" placeholder="Door No" class="form-control" id="door_no"  maxlength="155" />
          </div>
         <div class="col-sm-2">
            <input name="street" type="text" placeholder="Street" class="form-control" id="street" maxlength="255" />
          </div>
         
          <div class="col-sm-2">
          <input name="post" type="text" placeholder="Post" class="form-control" id="post" maxlength="70" />
          </div>
          
            <div class="col-sm-2">
              <input name="taluk" type="text" placeholder="Taluk" class="form-control" id="taluk" maxlength="70" onKeyUp="dodacheck(this);"/>
          </div>
          </div>

       <div class="form-group ">
           <label class="control-label col-sm-2">    </label>
          <div class="col-sm-2">
            <input name="district" type="text" placeholder="District" class="form-control" id="district" maxlength="70" onKeyUp="dodacheck(this);"/>
          </div>
          
          <div class="col-sm-2">
            <select name="state" class="form-control" id="state" >
              <option value="">-- State --</option>
              <option value="Andaman and Nicobar Islands">Andaman and Nicobar Islands</option>
    <option value="Andhra Pradesh">Andhra Pradesh</option>
    <option value="Arunachal Pradesh">Arunachal Pradesh</option>
    <option value="Assam">Assam</option>
    <option value="Bihar">Bihar</option>
    <option value="Chandigarh">Chandigarh</option>
    <option value="Chhattisgarh">Chhattisgarh</option>
    <option value="Dadra and Nagar Haveli">Dadra and Nagar Haveli</option>
    <option value="Daman and Diu">Daman and Diu</option>
    <option value="Delhi">Delhi</option>
    <option value="Goa">Goa</option>
    <option value="Gujarat">Gujarat</option>
    <option value="Haryana">Haryana</option>
    <option value="Himachal Pradesh">Himachal Pradesh</option>
    <option value="Jammu and Kashmir">Jammu and Kashmir</option>
    <option value="Jharkhand">Jharkhand</option>
    <option value="Karnataka">Karnataka</option>
    <option value="Kerala">Kerala</option>
    <option value="Lakshadweep">Lakshadweep</option>
    <option value="Madhya Pradesh">Madhya Pradesh</option>
    <option value="Maharashtra">Maharashtra</option>
    <option value="Manipur">Manipur</option>
    <option value="Meghalaya">Meghalaya</option>
    <option value="Mizoram">Mizoram</option>
    <option value="Nagaland">Nagaland</option>
    <option value="Odisha">Odisha</option>
    <option value="Puducherry">Puducherry</option>
    <option value="Punjab">Punjab</option>
    <option value="Rajasthan">Rajasthan</option>
    <option value="Sikkim">Sikkim</option>
    <option value="Tamil Nadu">Tamil Nadu</option>
    <option value="Telangana">Telangana</option>
    <option value="Tripura">Tripura</option>
    <option value="Uttar Pradesh">Uttar Pradesh</option>
    <option value="Uttarakhand">Uttarakhand</option>
    <option value="West Bengal">West Bengal</option>
            </select>
          </div>
          
          <div class="col-sm-1">
            <input name="pincode" type="text" placeholder="Pincode" class="form-control" id="pincode" maxlength="6" onKeyUp="validatephone(this)"/>
          </div>
          </div>
          
          	 <div class="form-group ">
        <label for="terms_conditions" class="control-label col-sm-2">
            Term & Conditions
        </label>
        <div class="col-sm-2">
            <select name="probation_period" class="form-control" id="probation_period" >
                <option value="">-- Probation Period --</option>
                <option value="One Month">One Month</option>
                <option value="Two Month">Two Month</option>
                <option value="3 Month's">Three Month</option>
                <option value="One Year">One Year</option>
                            </select>
          </div>
    <div class="form-group ">
        <label  class="control-label col-sm-2">
        Course
        </label>
        <div class="col-sm-3">
        <select name="course_name" id="course_name" class="form-control" onchange="this.form.submit()">  
		<option value="">--Course--</option>
     <?PHP
		$final_course_id='';
	    $sql_section='SELECT * FROM  edu_setup_tb WHERE category="Category"  AND del!=0 ORDER BY category_order ASC';
        $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section); 
        while(($row_section=mysqli_fetch_array($result_section))!=false)
        {
			$c_id=$row_section['id'];
			$course_name=$row_section['category_sname'];
			$full_part_time=$row_section['full_part_time'];
			$degree_name=$row_section['degree_name'];
			$degree_short_name=$row_section['degree_short_name'];
			$department_name=$row_section['category_name'];
			$department_short_name=$row_section['department_short_name'];
			$year_of_start=$row_section['year_of_start'];
			$course_duration=$row_section['course_duration'];

			$degree_name=stripslashes($degree_name);
			$course_duration=stripslashes($course_duration);
			$department_name=stripslashes($department_name);
			$full_part_time=stripslashes($full_part_time);

			
		
			


	//		$ac_year=$academic_year_array[$course_name];//$i.'-'.($i+1);
			  echo "<option value='$c_id'>".stripslashes($department_name)."</option>";
        }
 
         ?>
       </select>


        </div>

        </div>
		 <?PHP
    if($final_course_id)
    {
		$final_feedback_id=$final_feedback['id'];
		
		
		
		
		
		
					
    ?>
	  
		
		<div class="form-group"  id="f_status">
		  <div class="col-sm-offset-2 col-sm-10">
			  <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>
			  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
		  </div>
		</div>
	<?PHP }
	} ?>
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


   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'].$basic_js_details_array['date_time_picker_1']; ?>
<script>
//////////////////////////Row Add//////////////////////////
  $(function(){
    $('.multiple_check').change(function(){}).multipleSelect({ }); 
	 setDatepicker("#joined_date","#offer_date");
   });

function setDatepicker(frange,trange)
{

$( frange ).datetimepicker( "remove" );
$( trange ).datetimepicker( "remove" );

var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$(frange).datetimepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 2, endDate: "'"+trval+"'", forceParse: 0 });
}
else{
$(frange ).datetimepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 2, forceParse: 0  });
}
if(frval)
{
$(trange).datetimepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 2, startDate: "'"+frval+"'", forceParse: 0  });
}
else {
$( trange ).datetimepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 2, forceParse: 0   });
}


$(frange+", "+trange).change(function(){
var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$( frange ).datetimepicker( "remove" );
$(frange).datetimepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 2, forceParse: 0, endDate: "'"+trval+"'" });
}
if(frval)
{
$( trange ).datetimepicker( "remove" );
$(trange).datetimepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 2, forceParse: 0, startDate: "'"+frval+"'"  });
}
});
}
function call_designation()
{
var d_name=document.getElementById('subject_specialization').value;
document.getElementById('designation_span').innerHTML='<select name="designation" id="designation"  class="form-control"   ><option value="">--Select--</option></select>';
	$.ajax({
			type:"GET",
			url:  "staff_profile_add_more.php?id="+d_name+"&flag=2",
			cache:false,
			success:function(rsponse)
				{
				    if(rsponse)
				    document.getElementById('designation_span').innerHTML=rsponse;
				}
			});
}

</script>
  </body>
</html>
