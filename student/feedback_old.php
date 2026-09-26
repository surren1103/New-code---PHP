<?PHP 
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$feedback_update_flag=0;
if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
  if($_POST['Submit']=='Update') 
  $feedback_update_flag=1;  
  }
}
if($feedback_update_flag==0)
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
		<?PHP   echo $basic_style_details_array['basic']; ?>
		
<link href="css/star-rating.css" rel="stylesheet" />
    <style>
    .shide{ display:none; }
	.caption .label{ padding:5px; }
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
             $row_stu=mysqli_fetch_array($result_search);
             $u_sid=$row_stu['id'];
             $u_admission_no=$row_stu['admission_no'];
             $u_course_id=$row_stu['course_id'];
             $u_uregister_no=$row_stu['uregister_no'];
             $u_register_no=$row_stu['register_no'];
             $u_student_name=$row_stu['student_name'];
             $u_student_initial=$row_stu['student_initial'];

             $sql_course='SELECT course_name, degree_name, department_name, course_duration FROM basic_setup_course_tb WHERE id="'.$u_course_id.'" ';
             $result_course=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_course);
             $row_course=mysqli_fetch_array($result_course);
             $bs_course_name=$row_course['course_name'];
             $bs_degree_name=$row_course['degree_name'];
             $bs_department_name=$row_course['department_name'];
             $bs_course_duration=$row_course['course_duration'];
             $bs_degree_name=stripslashes($bs_degree_name).(trim($bs_department_name)?" - ".stripslashes($bs_department_name):"");

             $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
             $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
             $row_c_academic=mysqli_fetch_array($result_c_academic);
             $academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
             $academic_year_array['P.G']=$row_c_academic['pg_academic_year'];
             $ac_year=$academic_year_array[$bs_course_name];
             $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$u_sid' AND academic_year='$ac_year' AND course_id='$u_course_id'");
             $row_ac=mysqli_fetch_array($sql_ac);
             $ua_id =$row_ac['id'];
             $ua_current_year=$row_ac['current_year'];
             $ua_academic_type=$row_ac['academic_type'];

             $ref_academic_year=$ac_year;
             $ref_course_name=$bs_course_name;
             $ref_course_id=$u_course_id;
             $ref_current_year=$ua_current_year;
             $ref_academic_type=$ua_academic_type;
             $ref_student_no=$u_sid;

			 
			 
if( $ref_academic_year && $ref_course_name && $ref_academic_type  && $ref_course_id && $ref_current_year && $ref_student_no) { 

if($_POST['Submit']=='Update' && $feedback_update_flag==1)
{
	$f_form_subject=$_POST['form_subject']; 
	$f_form_feedback=$_POST['form_feedback']; 
	$f_form_comments=$_POST['form_comments']; 
	$f_cid_str=$ref_course_id.'___'.$ref_academic_year.'___'.$ref_current_year;
	$f_form_feedback=addslashes($f_form_feedback);
	$f_form_subject=addslashes($f_form_subject);
	$f_form_comments=addslashes($f_form_comments);

	$sql_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM  feedback_tb WHERE del=1 AND feedback_id='$f_form_feedback' AND course_id='$f_cid_str' AND subject_id='$f_form_subject' AND student_id='$ref_student_no'");
	$stu_feedback_id='';
	if(mysqli_num_rows($sql_sel)>0)
	{ 
	  $row_sel=mysqli_fetch_array($sql_sel);
	  $stu_feedback_id=$row_sel[0];
	}
	if($stu_feedback_id && is_numeric($stu_feedback_id))
	{
		 $sql_query="UPDATE feedback_tb SET
		  s_comments= '".$f_form_comments."', 
		  updated_by= '".$a_username."',
		  updated_ip= '".$a_user_ip."',
		  updated_dt = '".$a_user_dt."'
		   WHERE del =1 AND id= '".$stu_feedback_id."'";
		  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);  
	}
	else {
		$sql_query="INSERT INTO feedback_tb(feedback_id, course_id, subject_id, student_id, s_comments, created_dt, created_ip, created_by) VALUES ('$f_form_feedback', '$f_cid_str', '$f_form_subject', '$ref_student_no', '$f_form_comments', '$a_user_dt', '$a_user_ip', '$a_username') ";
		$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
		if($result)
		{
			  $sql_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM  feedback_tb WHERE del=1 AND feedback_id='$f_form_feedback' AND course_id='$f_cid_str' AND subject_id='$f_form_subject' AND student_id='$ref_student_no'"); 
			  $row_sel=mysqli_fetch_array($sql_sel);
			  $stu_feedback_id=$row_sel[0];
		}  
	} 
	if($stu_feedback_id && is_numeric($stu_feedback_id))
	{ 
		 $sql_change="UPDATE feedback_rate_tb SET
		  del= '0', 
		  updated_by= '".$a_username."',
		  updated_ip= '".$a_user_ip."',
		  updated_dt = '".$a_user_dt."'
		   WHERE del =1 AND f_id= '".$stu_feedback_id."'";
		  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change); 

		 
		$f_fr_id=$_POST['fr_id']; 
		$f_frate=$_POST['frate']; 
		$total_rating=0;
		for($i=0;$i<sizeof($f_fr_id);$i++)
		{
			$ft_id=addslashes($f_fr_id[$i]);
			$ft_rate=addslashes($f_frate[$i]);
			$total_rating+=$ft_rate;
			$sql_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM  feedback_rate_tb WHERE del=0 AND f_id='$stu_feedback_id' AND t_id='$ft_id'");
		    $row_sel=mysqli_fetch_array($sql_sel);
		    $stu_rid=$row_sel[0];
			if($stu_rid && is_numeric($stu_rid))
			{	 
			   $sql_change="UPDATE feedback_rate_tb SET
			   t_rate = '".$ft_rate."', 
			   del = '1', 
			   updated_by= '".$a_username."',
			   updated_ip= '".$a_user_ip."',
			   updated_dt = '".$a_user_dt."'
			   WHERE  id= '".$stu_rid."'";
			   $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change);  
			}
			else{
				$sql_query="INSERT INTO feedback_rate_tb(f_id, t_id, t_rate,  created_dt, created_ip, created_by) VALUES ('$stu_feedback_id', '$ft_id', '$ft_rate', '$a_user_dt', '$a_user_ip', '$a_username') ";
				$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
			} 
		}
		  $sql_change="UPDATE feedback_tb SET total_rating= '".$total_rating."'  WHERE  id= '".$stu_feedback_id."'";
		  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change); 
		
	}
	  		 
}


             ?>
 <div class="form">
                 <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

             <div class="profile-nav col-sm-3">
               <section class="panel">
               <header class="panel-heading">
               Subject
               </header>
			   
   
  
                   <ul class="nav nav-pills nav-stacked">



                 <?PHP
				 
                 $subject_id_ref=$_POST['subject_id']; 
				 $ref_subject_id='';
				 $ref_subject_title='';
				 $ref_subject_category='';
				 $ref_department_name='';
				 $cid_str=$ref_course_id.'___'.$ref_academic_year.'___'.$ref_current_year;
				 $current_dt=date('Y-m-d H:i:s');
				 $ref_feedback_id='';
				 $stu_feedback_id='';
				 $stu_feedback_comment='';
				 
				 
				$sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, title FROM  feedback_master WHERE del=1 AND from_date<="'.$current_dt.'" AND to_date>="'.$current_dt.'" AND 
				(course_id="'.$cid_str.'" OR course_id LIKE "'.$cid_str.',%" OR course_id LIKE "%,'.$cid_str.'" OR course_id LIKE "%,'.$cid_str.',%") ORDER BY from_date ASC');
				if(mysqli_num_rows($sql_section)>0)
				{
				$row_section=mysqli_fetch_array($sql_section);
				$ref_feedback_id=$row_section[0];
				$ref_feedback_title=$row_section[1];

				$result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  subject_master WHERE del=1 AND category='Timetable' ORDER BY category_order ASC");
				while(($row_dept=mysqli_fetch_array($result_dept))!=false)
				{
				$r_department_name=$row_dept['category_name'];
				$r_id=$row_dept['id'];
				$r_department_name=stripslashes($r_department_name);
				$subject_subcat_array[$r_id]=$r_department_name;
				}



				$sql_sub="SELECT A.subject_id, A.subject_name, B.id, B.subject_id, B.subject_name, B.subject_category, B.s_batch, B.department FROM basic_setup_subject_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.id=B.rid WHERE A.del=1 AND A.academic_year='$ref_academic_year' AND A.course_id='$ref_course_id' AND A.semester_no='$ref_current_year' AND B.del=1 ORDER BY B.subject_category ASC, A.subject_order ASC";
				$result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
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
				if($t_batch==1)
				$t_total_batch=$total_batch_ref;
				else
				$t_total_batch=1;
				$subject_id_tmp=$t_sid;
			 
			    $sql_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, s_comments FROM  feedback_tb WHERE del=1 AND feedback_id='$ref_feedback_id' AND course_id='$cid_str' AND subject_id='$t_sid' AND student_id='$ref_student_no'");
				
		
		
				if($t_sid==$subject_id_ref){
					
				$sql_dept=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  staff_dept_master WHERE del=1 AND id='$t_dept'  ORDER BY d_order ASC"));
				$ref_department_name=$sql_dept['name']; 
				$ref_department_name=stripslashes($ref_department_name);
					 
					 
				 $ref_subject_id=$t_sid;
				 $ref_subject_title=$t_subject_name.' ('.$t_subject_category.')';
				 $ref_subject_category=$t_subject_cat;
			    $completed_flag='';
				if(mysqli_num_rows($sql_sel)>0)
				{ 
				  $row_sel=mysqli_fetch_array($sql_sel);
				  $stu_feedback_id=$row_sel[0];
				  $stu_feedback_comment=$row_sel[1];
			      $completed_flag=' ***';
				}
				 
				 
				echo '
                <li class="active"><a ><label style="cursor:pointer;">
                  <input name="subject_id" type="radio" value="'.$t_sid.'"  checked onclick="this.form.submit()" style="display:none;"/>
                   &nbsp; &nbsp; '.$t_subject_name.' ('.$t_subject_category.')'.$completed_flag.'</label></a></li>';
				}
				 else
                 {
					 $completed_flag='';
				if(mysqli_num_rows($sql_sel)>0) 
			      $completed_flag=' ***';
				 
				
                   echo '
                   <li><a><label style="cursor:pointer;">
                     <input name="subject_id" type="radio" value="'.$t_sid.'"    onclick="this.form.submit()" style="display:none;"/>
                    &nbsp; &nbsp;   '.$t_subject_name.' ('.$t_subject_category.')'.$completed_flag.'</label></a></li> ';
                 }  

				}

				}
				 
         
                 
				 

                  ?>
              </ul>
               
               </section>
               </div>
 <?PHP if($ref_subject_id) { ?>
<div class="col-sm-9">
 <section class="panel">
   <header class="panel-heading">
   <?PHP echo $ref_subject_title ?> 
   </header>
   <div class="panel-body">
   <?PHP
   
       


		$sql_tsub="SELECT  DISTINCT(staff_id) FROM timetable_tb WHERE del=1 AND course_id='$ref_course_id' AND academic_year='$ref_academic_year' AND current_year='$ref_current_year' AND academic_type='$ref_academic_type' AND subject_id='$ref_subject_id' ORDER BY id ASC";
		$result_tsub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_tsub); 
		$tt_staff_id='';
		while(($row_tt=mysqli_fetch_array($result_tsub))!=false)
		{ 
		$tt_staff_id.=$row_tt['staff_id'].',';
		}
		
		$final_staff_name_list='';
		$tt_staff_list=explode(',',$tt_staff_id);
		if(sizeof($tt_staff_list)>0)
		{
			$tt_staff_list=array_unique($tt_staff_list);
			foreach($tt_staff_list as $staff_id)
			{
				$staff_id=trim($staff_id);
				if($staff_id)
				{
					 $sql_staff="SELECT id, staff_id, staff_title, staff_name, staff_initial FROM staff_profile_tb  WHERE  del=1 AND id='$staff_id' ORDER BY staff_id ASC";
					$result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
					while(($row_staff=mysqli_fetch_array($result_staff))!=false)
					{
					  $st_id=$row_staff['id'];
					  $stf_id=$row_staff['staff_id'];
					  $name_title=$row_staff['staff_title'];
					  $staff_name=$row_staff['staff_name'];
					  $staff_initial=$row_staff['staff_initial'];
					  $final_staff_name_list.=stripslashes(trim($name_title.'. '.$staff_initial.' '.$staff_name)).', '; 
					}
				}
			}
			
		}
		
  if($ref_department_name)
  {
   ?>
   
     <div class="form-group ">
	  <label class="control-label col-sm-2">Department </label> 
	  <div class="col-sm-9"> <?PHP echo $ref_department_name; ?> </div>
     </div>
  <?PHP } ?>
     <div class="form-group ">
	  <label class="control-label col-sm-2">Staff </label>
	  <div class="col-sm-4"> <?PHP echo substr($final_staff_name_list,0,-2); ?> </div>
     </div>
  
    <div class="form-group ">
    <div class="col-sm-12">
	<table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
      <tr bgcolor="#CCCCCC">
      <td width="5%" >S.No</td>
      <td width="50%" >Topic</td> 
        <td width="45%">Feedback</td>
      </tr>
     <?PHP

       $sql_section='SELECT * FROM  feedback_topic WHERE category="'.$ref_subject_category.'"  AND del!=0 ORDER BY t_order ASC';
       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	   $count=0;
	   while(($row_section=mysqli_fetch_array($result_section))!=false)
	   {
			$s_id=$row_section['id'];
			$category_name=$row_section['topic_name']; 
			$category_order=$row_section['t_order'];  
			$category_name=stripslashes($category_name); 
			
			$srate=0;
			if($stu_feedback_id>0)
			{ 
			$sql_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT t_rate FROM  feedback_rate_tb WHERE del=1 AND f_id='$stu_feedback_id' AND t_id='$s_id'");
		    $row_sel=mysqli_fetch_array($sql_sel);
		    $srate=$row_sel[0]+0; 
			}
			echo '<tr>
			<td height="30"> '.($count+1).' </td>
			<td> '.$category_name.' </td> 
			<td>
			   <input name="fr_id[]" type="hidden"  id="fr_id[]"  value="'.$s_id.'" />  
			   <input id="frate_'.$count.'" name="frate['.$count.']" value="'.$srate.'" type="text" class="rating" data-min=0 data-max=5 data-step=1 data-size="sm" title="">
			</td>
			</tr>';
		$count++;
	   }
 

     ?>
	 </table>
	</div>

	</div>
	
	<div class="form-group ">
	  <label class="control-label col-sm-12">Any other sugestions for improvement </label>
	  <div class="col-sm-8"><textarea name="form_comments" class="form-control"><?PHP echo stripslashes($stu_feedback_comment) ?></textarea></div>
     </div>
	 
	  <div class="form-group"  id="f_status">
		  <div class="col-sm-offset-2 col-sm-10">
			  <button class="btn btn-danger btn-lg" name="Submit" type="submit" value="Update">Submit</button>
			  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
			  <input type="hidden" name="form_subject" value="<?PHP echo $ref_subject_id;?>" />
			  <input type="hidden" name="form_feedback" value="<?PHP echo $ref_feedback_id;?>" />
			  
			   

		  </div>
	  </div>
	 
   </div>
  </section>
  </div>

<?PHP } }?>
 </form>
				
	</div>

           </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>



   <?PHP  
     echo $basic_js_details_array['basic'];?>
	 
    <script src="js/star-rating.js" type="text/javascript"></script>

  </body>
</html>
