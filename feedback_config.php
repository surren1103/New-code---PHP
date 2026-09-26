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
  $course_name_ref=$_POST['course_name'];
	
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['Submit']=='Delete')
  {
	  $category_ref=addslashes($category_ref);
	  $sql_query='UPDATE feedback_master SET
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
	  $course_name=$_POST['course_name'];
	  $to_date=$_POST['to_date'];
	  $from_date=$_POST['from_date'];
	  $feedback_title=$_POST['feedback_title'];
	  $category_ref=$_POST['category'];
	    
	  $category_ref=addslashes(trim($category_ref)); 
	  $course_name=addslashes(trim($course_name)); 
	  $feedback_title=addslashes(trim($feedback_title));
	  if($from_date)$from_date=date('Y-m-d H:i:s',strtotime($from_date));
	  if($to_date)$to_date=date('Y-m-d H:i:s',strtotime($to_date));
	   


 
	  if($category_ref=='add_new' && $course_name)
	  {
		  $sql_query="INSERT INTO feedback_master(title, course_id, from_date, to_date,  created_dt, created_ip, created_by) VALUES 
		  ('$feedback_title',  '$course_name',  '$from_date', '$to_date', '$a_user_dt', '$a_user_ip', '$a_username') ";
		  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
		  if($result)
		  {
			  $sql_sel="SELECT id from feedback_master WHERE title='$feedback_title' AND created_dt='$a_user_dt' AND created_ip='$a_user_ip' AND created_by='$a_username' AND del=1 ORDER BY created_dt DESC";
			  $result_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sel);
			  $row_sel=mysqli_fetch_array($result_sel);
			  $category_ref=$row_sel[0];
		  } 
	  }
	  else if($category_ref && is_numeric($category_ref) && $course_name)
	  {
		  $sql_change="UPDATE feedback_master SET
		  title= '".$feedback_title."', 
		  course_id= '".$course_name."', 
		  from_date= '".$from_date."',
		  to_date= '".$to_date."',
		  updated_by= '".$a_username."',
		  updated_ip= '".$a_user_ip."',
		  updated_dt = '".$a_user_dt."'
		   WHERE del =1 AND id= '".$category_ref."'";
		  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change); 
	  } 
 
  if($result)
  {
	  if($category_ref && is_numeric($category_ref) && $course_name)
	  {
		$sql_query='UPDATE feedback_subject SET
		del= "0",
		updated_dt= "'.$a_user_dt.'",
		updated_ip= "'.$a_user_ip.'",
		updated_by= "'.$a_username.'"
		where f_id = "'.$category_ref.'" AND course_id="'.$course_name.'" AND del=1';
		
		$f_subject_id=$_POST['subject_id'];
		$f_srow_id=$_POST['srow_id'];
		for($c=0;$c<sizeof($f_subject_id);$c++)
        {
		
			$temp_selstf='selected_staff_'.$c;
			$final_selstf_list=$_POST[$temp_selstf];
			$final_staff_id=implode(',',$final_selstf_list);
            $final_subject_id=addslashes($f_subject_id[$c]);
            $final_srow_id=addslashes($f_srow_id[$c]);
            $final_staff_id=addslashes($final_staff_id);
			if($final_srow_id && is_numeric($final_srow_id))
			{
				$sql_change="UPDATE feedback_subject SET
				  course_id = '".$course_name."', 
				  subject_id = '".$final_subject_id."', 
				  staff_id = '".$final_staff_id."',
				  del= '1',
				  updated_by= '".$a_username."',
				  updated_ip= '".$a_user_ip."',
				  updated_dt = '".$a_user_dt."'
				   WHERE   id= '".$final_srow_id."'";
				  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change); 
			}
			else if($final_staff_id){ 
				$sql_query="INSERT INTO feedback_subject(f_id, course_id, subject_id, staff_id,  created_dt, created_ip, created_by) VALUES 
				  ('$category_ref',  '$course_name',   '$final_subject_id', '$final_staff_id', '$a_user_dt', '$a_user_ip', '$a_username') ";
				  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query); 
			} 
		} 
	    } 
   ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful',$category_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are Updated...</div>';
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
				
				$final_feedback['feedback_title']=$_POST['feedback_title'];
				$final_feedback['from_date']=($_POST['from_date']?$_POST['from_date']:date('d-m-Y H:i'));
				$final_feedback['to_date']=($_POST['to_date']?$_POST['to_date']:date('d-m-Y H:i',strtotime("+1 day"))); 
			}
			else
				echo '<option value="add_new" >Add New</option>'; 
			$sql_section='SELECT * FROM  feedback_master WHERE   del=1 AND course_id LIKE "1___20%" ORDER BY from_date ASC';
			$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section); 
			while(($row_section=mysqli_fetch_array($result_section))!=false)
			{
				$f_id=$row_section['id'];
				$f_title=$row_section['title']; 
				$f_from_date=$row_section['from_date']; 
				$f_to_date=$row_section['to_date'];
				
				if($f_from_date && $f_from_date!='0000-00-00 00:00:00')
					$f_from_date=date('d-m-Y H:i',strtotime($f_from_date));
				else
					$f_from_date='';
				
				if($f_to_date && $f_to_date!='0000-00-00 00:00:00')
					$f_to_date=date('d-m-Y H:i',strtotime($f_to_date));
				else
					$f_to_date='';
				
				if($category_ref==$f_id)
				{
					$final_feedback['id']=$f_id;
					$final_feedback['from_date']=$f_from_date;
					$final_feedback['to_date']=$f_to_date;
					$final_feedback['title']=$f_title;
					$final_feedback['course_id']=$row_section['course_id'];
					
					echo '<option value="'.$f_id.'" selected>'.stripslashes($f_title).' | '.$f_from_date.' to '.$f_to_date.'</option>';
				}
				else
					echo '<option value="'.$f_id.'" >'.stripslashes($f_title).' | '.$f_from_date.' to '.$f_to_date.'</option>';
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
	  <label for="course_name" class="control-label col-sm-2">Title<span class="text-danger" >*</span></label>
	  <div class="col-sm-4"><input name="feedback_title" type="text" class="form-control" id="feedback_title"  value="<?PHP echo $final_feedback['title'] ?>" /> </div>
  </div>
  
  <div class="form-group ">
		<label for="i_date" class="control-label col-sm-2">From Date<span class="text-danger" >*</span></label>
		<div class="col-sm-2">
		 <input name="from_date" type="text"  class="form-control dtcalendar"  id="from_date"  required value="<?PHP echo $final_feedback['from_date'] ?>"  maxlength="16" />
		</div>
		 <label for="i_category" class="control-label col-sm-1">To Date<span class="text-danger" >*</span></label>
		 <div class="col-sm-2">
		 <input name="to_date" type="text"  class="form-control dtcalendar"  id="to_date"  required value="<?PHP echo $final_feedback['to_date'] ?>"  maxlength="16" />
        </div>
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
		$final_academic_year='';
		$final_current_year='';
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

			if($course_name=='U.G')
				$course_duration--;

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


			$ac_year=$academic_year_array[$course_name];//$i.'-'.($i+1);
			echo '<optgroup label="'.$degree_name.$department_name.' | '.$ac_year.'" />';
				for($i=1;$i<=$course_duration;$i++)
				{
					$cyear=$i;
					$cyear_label=convertNYear($cyear, $course_name); 
					if($c_id.'___'.$ac_year.'___'.$cyear==$course_name_ref) 
					{
						echo '<option value="'.$c_id.'___'.$ac_year.'___'.$cyear.'" selected="selected">'.$cyear_label.' Year </option>';  
						$final_course_id=$c_id;
						$final_academic_year=$ac_year;
						$final_current_year=$cyear;
					}
					else
					 echo '<option value="'.$c_id.'___'.$ac_year.'___'.$cyear.'">'.$cyear_label.' Year </option>'; 
				}
			echo '</optgroup>'; 
        }
 
         ?>
       </select>


        </div>

        </div>
		 <?PHP
    if($final_course_id && $final_academic_year && $final_current_year)
    {
		$final_feedback_id=$final_feedback['id'];
		
		
		
		
		
		$result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  subject_master WHERE del=1 AND category='Timetable' ORDER BY category_order ASC");
		while(($row_dept=mysqli_fetch_array($result_dept))!=false)
		{
		$r_department_name=$row_dept['category_name'];
		$r_id=$row_dept['id'];
		$r_department_name=stripslashes($r_department_name);
		$subject_subcat_array[$r_id]=$r_department_name;
		} 	
		
		 $sql_staff="SELECT id, staff_id, staff_title, staff_name, staff_initial FROM staff_profile_tb  WHERE  del=1  ORDER BY staff_name ASC, staff_initial ASC";
		$result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
		while(($row_staff=mysqli_fetch_array($result_staff))!=false)
		{
		  $st_id=$row_staff['id'];
		  $stf_id=$row_staff['staff_id'];
		  $name_title=$row_staff['staff_title'];
		  $staff_name=$row_staff['staff_name'];
		  $staff_initial=$row_staff['staff_initial'];
		  $final_staff_name_list[$st_id]=stripslashes(trim($stf_id.' | '.$name_title.'. '.$staff_initial.' '.$staff_name)); 
		}
					
    ?>
	  <div class="form-group "> 
        <div class="col-sm-8">
		<table class="table table-bordered" >
		<thead>
		<tr>
		<th width="5%">S.No.</th>
		<th width="15%">Type</th>
		<th width="40%">Subject</th>
		<th width="40%">Staff</th>
		</tr>
		</thead>
		<tbody>
		
	<?PHP
			$sql_sub="SELECT A.subject_id, A.subject_name, B.id, B.subject_id, B.subject_name, B.subject_category, B.s_batch, B.department FROM basic_setup_subject_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.id=B.rid WHERE A.del=1 AND A.academic_year='$final_academic_year' AND A.course_id='$final_course_id' AND A.semester_no='$final_current_year' AND B.del=1 ORDER BY B.subject_category ASC, A.subject_order ASC";
			$result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
			$counter=0;
			while(($row_tsection=mysqli_fetch_array($result_sub))!=false)
			{
			$subject_id=$row_tsection[0];
			$subject_name=$row_tsection[1];
			$t_sid=$row_tsection[2];
			$t_subject_id=$row_tsection[3];
			$t_subject_name=$row_tsection[4];
			$t_subject_cat=$row_tsection[5];
			$t_batch=$row_tsection[6];
			$t_dept=$row_tsection[7];

			$subject_id=stripslashes($subject_id);
			$subject_name=stripslashes($subject_name);
			$t_subject_id=stripslashes($t_subject_id);
			$t_subject_name=stripslashes($t_subject_name);
			$t_subject_category=$subject_subcat_array[$t_subject_cat];
			
			$sel_cls_id='';
			$sel_stf_id=array();
			if($final_feedback_id>0)
			{
			 $result_fb=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  feedback_subject WHERE del=1 AND f_id ='$final_feedback_id' AND  course_id='$course_name_ref' AND subject_id='$t_sid' ");	
			 $row_fb=mysqli_fetch_array($result_fb);
			 $sel_cls_id=$row_fb['id'];
			 $sel_stf_id=explode(',',$row_fb['staff_id']);
			}
			
			$dept_list=explode(',',$t_dept);
			$staff_search_str='';
			foreach($dept_list as $stf_str){
			    $stf_str=trim($stf_str);
			    if($stf_str)
			    $staff_search_str.=" B.department='$stf_str' OR";
			}
			$tt_staff_id='';
			if($staff_search_str){
			    $staff_search_str=" AND (".substr($staff_search_str,0,-2).")";
			    $sql_tsub="SELECT A.id FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id  WHERE A.del=1 AND B.del=1 AND B.is_academic=1 AND A.releaving_date='0000-00-00' $staff_search_str ORDER BY A.staff_id ASC";
			     $result_tsub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_tsub); 
    			while(($row_tt=mysqli_fetch_array($result_tsub))!=false)
    			{ 
    			$tt_staff_id.=$row_tt[0].',';
    			}  
			}
			else{
			$sql_tsub="SELECT  DISTINCT(staff_id) FROM timetable_tb WHERE del=1 AND course_id='$final_course_id' AND academic_year='$final_academic_year' AND current_year='$final_current_year'   AND subject_id='$t_sid' ORDER BY id ASC";
			$result_tsub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_tsub); 
			while(($row_tt=mysqli_fetch_array($result_tsub))!=false)
			{ 
			$tt_staff_id.=$row_tt['staff_id'].',';
			}
			}
			$final_staff_name_select='';
			$tt_staff_list=explode(',',$tt_staff_id);
			if(sizeof($tt_staff_list)>0)
			{
				$tt_staff_list=array_unique($tt_staff_list);
				foreach($tt_staff_list as $staff_id)
				{
					$staff_id=trim($staff_id);
					if($staff_id && $final_staff_name_list[$staff_id])
					{ 
						if(in_array($staff_id,$sel_stf_id)==true)
						$final_staff_name_select.='<option value="'.$staff_id.'" selected>'.$final_staff_name_list[$staff_id].'</option>';
						else
						$final_staff_name_select.='<option value="'.$staff_id.'">'.$final_staff_name_list[$staff_id].'</option>'; 
					}
				}
				
			}
		
			echo '<tr>
			<td height="30">'.($counter+1).'</td>
			<td>'.$t_subject_category.'</td>
			<td>'.$t_subject_name.'
			<input type="hidden" name="subject_id[]" id="subject_id_'.$counter.'"  value="'.$t_sid.'" />
			<input type="hidden" name="srow_id[]" id="srow_id_'.$counter.'"  value="'.$sel_cls_id.'" /></td>
			<td><select name="selected_staff_'.$counter.'[]" id="selected_staff_'.$counter.'" class="form-control multiple_check" multiple="multiple">'.$final_staff_name_select.'</select></td>';
			 $counter++;
			}
	?>
	</tbody>
	</table>
	 
		</div>
		</div>
		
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
	 setDatepicker("#from_date","#to_date");
   });

function setDatepicker(frange,trange)
{

$( frange ).datetimepicker( "remove" );
$( trange ).datetimepicker( "remove" );

var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$(frange).datetimepicker({format: "dd-mm-yyyy hh:ii",	weekStart: 1,  autoclose: 1, startView: 2, endDate: "'"+trval+"'", forceParse: 0 });
}
else{
$(frange ).datetimepicker({format: "dd-mm-yyyy hh:ii",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 2, forceParse: 0  });
}
if(frval)
{
$(trange).datetimepicker({format: "dd-mm-yyyy hh:ii",	weekStart: 1,  autoclose: 1, startView: 2, startDate: "'"+frval+"'", forceParse: 0  });
}
else {
$( trange ).datetimepicker({ format: "dd-mm-yyyy hh:ii",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 2, forceParse: 0   });
}


$(frange+", "+trange).change(function(){
var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$( frange ).datetimepicker( "remove" );
$(frange).datetimepicker({format: "dd-mm-yyyy hh:ii",	weekStart: 1,  autoclose: 1, startView: 2, forceParse: 0, endDate: "'"+trval+"'" });
}
if(frval)
{
$( trange ).datetimepicker( "remove" );
$(trange).datetimepicker({format: "dd-mm-yyyy hh:ii",	weekStart: 1,  autoclose: 1, startView: 2, forceParse: 0, startDate: "'"+frval+"'"  });
}
});
}


</script>
  </body>
</html>
