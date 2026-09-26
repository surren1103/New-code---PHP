<?PHP 
session_start();
if(!$_SESSION['suclgusername_login']){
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

}//f5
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
		<?PHP   echo $basic_style_details_array['basic']; ?>
    <style>
    .shide{ display:none; }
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
$a_colspan='12';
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
     $academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
     $academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
     $academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];
                  
     $ac_year=$academic_year_array[$bs_course_name]['regular'];

     $ac_year_string=" AND academic_year='$ac_year' AND academic_batch='regular' ";
     if($bs_course_name=='U.G'){
     $ac_year_string=" AND ((academic_year='$ac_year' AND academic_batch='regular') OR (academic_year='".$academic_year_array[$bs_course_name]['additional']."' AND academic_batch='additional'))";   
     }
                  
	 $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$u_sid' $ac_year_string AND course_id='$u_course_id' ORDER BY academic_year DESC, academic_batch DESC ");
	 $row_ac=mysqli_fetch_array($sql_ac);
	 $ua_id =$row_ac['id'];
	 $ua_current_year=$row_ac['current_year'];
	 $ua_academic_type=$row_ac['academic_type'];
     $ua_academic_batch=$row_ac['academic_batch'];
     $ac_year=$row_ac['academic_year'];

	 $ref_academic_year=$ac_year;
	 $ref_course_name=$bs_course_name;
	 $ref_course_id=$u_course_id;
	 $ref_current_year=$ua_current_year;
	 $ref_academic_type=strtolower($ua_academic_batch);
	 $ref_student_no=$u_register_no;
	 $cid_str=$ref_course_id.'___'.$ref_academic_year.'___'.$ref_current_year;
	 $current_dt=date('Y-m-d H:i:s');

			 
			 
	if( $ref_academic_year && $ref_course_name && $ref_academic_type=='regular'  && $ref_course_id && $ref_current_year && $ref_student_no) { 
	
	$result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  subject_master WHERE del=1 AND category='Timetable' ORDER BY category_order ASC");
	while(($row_dept=mysqli_fetch_array($result_dept))!=false)
	{
	$r_department_name=$row_dept['category_name'];
	$r_id=$row_dept['id'];
	$r_department_name=stripslashes($r_department_name);
	$subject_subcat_array[$r_id]=$r_department_name;
	}
	
 
		 

				$sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT DISTINCT(A.id), A.title FROM  feedback_master AS A INNER JOIN feedback_subject AS B ON A.id=B.f_id WHERE A.del=1 AND A.from_date<="'.$current_dt.'" AND A.to_date>="'.$current_dt.'" AND B.del=1 AND B.course_id="'.$cid_str.'"  ORDER BY A.from_date ASC'); 
				if(mysqli_num_rows($sql_section)>0)
				{
				$row_section=mysqli_fetch_array($sql_section);
				$ref_feedback_id=$row_section[0];
				$ref_feedback_title=$row_section[1];
                $a_colspan='6';
				echo '<div class="col-sm-6"> 
                      <section class="panel">
                          <div class="panel-body progress-panel">
                              <div class="task-progress">
                                  <h1>Feedback <span style="color:#CCC; font-size:14px; font-weight:normal;">'.$ref_feedback_title.'</span></h1>  
                              </div> 
                          </div>
                          <table class="table table-hover personal-task"><tbody>';
				$final_feedback_array=array();
				$sql_staff="SELECT id, staff_id, staff_title, staff_name, staff_initial FROM staff_profile_tb  WHERE  del=1 ORDER BY staff_name ASC, staff_initial ASC";
				$result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
				while(($row_staff=mysqli_fetch_array($result_staff))!=false)
				{
				  $st_id=$row_staff['id'];
				  $stf_id=$row_staff['staff_id'];
				  $name_title=$row_staff['staff_title'];
				  $staff_name=$row_staff['staff_name'];
				  $staff_initial=$row_staff['staff_initial'];
				  $final_staff_name_list[$st_id]=stripslashes(trim($name_title.'. '.$staff_initial.' '.$staff_name)); 
				}
				
			 



				$sql_sub="SELECT A.subject_id, A.subject_name, B.id, B.subject_id, B.subject_name, B.subject_category, B.s_batch, B.department, C.id, C.staff_id FROM basic_setup_subject_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.id=B.rid INNER JOIN feedback_subject AS C ON B.id=C.subject_id WHERE A.del=1 AND A.academic_year='$ref_academic_year' AND A.course_id='$ref_course_id' AND A.semester_no='$ref_current_year' AND B.del=1 AND C.del=1 AND C.f_id='$ref_feedback_id' AND C.course_id='$cid_str' AND C.staff_id!='' ORDER BY B.subject_category ASC, A.subject_order ASC"; 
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
				$t_fbrow=$row_tsection[8];
				$t_fbstaff=$row_tsection[9];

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
				
			    $tt_staff_list=explode(',',$t_fbstaff);
			 
			 if(sizeof($tt_staff_list)>0)
			{
				$tt_staff_list=array_unique($tt_staff_list);
				foreach($tt_staff_list as $staff_id)
				{
					$staff_id=trim($staff_id);
					if($staff_id && $final_staff_name_list[$staff_id])
					{ 
				 
				  $sql_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, s_comments FROM  feedback_tb WHERE del=1 AND feedback_id='$ref_feedback_id' AND course_id='$cid_str' AND subject_id='$t_sid' AND staff_id='$staff_id' AND student_id='$ref_student_no'");
				 if(mysqli_num_rows( $sql_sel)==0)
				 {		

					$final_feedback_array['pending'].='<tr>  
					<td>'.$t_subject_name.' <small style="color:#CCC;">'.$t_subject_category.'</small></td> 
					<td>'.$final_staff_name_list[$staff_id].'</td> 
					<td><a href="feedback?fid='.$t_fbrow.'&staff='.$staff_id.'&ref='.md5($t_fbrow.'_'.$staff_id).'" class="badge bg-info"> Pending </a></td>  
					</tr>';	 
				 }
				 else
				 {
					$final_feedback_array['completed'].='<tr> 
					<td>'.$t_subject_name.' <small style="color:#CCC;">'.$t_subject_category.'</small></td> 
					<td>'.$final_staff_name_list[$staff_id].'</td> 
					<td><span class="badge bg-success">Completed</span></td>  
					</tr>';	 
				 }
				 }
				} 
			    } 
				} 
				
				echo $final_feedback_array['pending'].$final_feedback_array['completed'].'</tbody>
                          </table>
                      </section> 
                  </div>';
				}
			 
				  
				


	}
?>

<div class="col-sm-<?PHP echo $a_colspan ?>">
         <section class="panel">
                         <div class="panel-body progress-panel">
                             <div class="task-progress">
                                 <h1>Announcements</h1>
                             </div>
                             <div class="task-option">
                             </div>
                         </div>
                         <table class="table table-hover personal-task">
                             <tbody>

                               <?PHP
                               $today_date=date('Y-m-d');
                               $sql_chapter='SELECT title, description, from_date FROM  staff_announcement WHERE del=1  AND (a_for="all" or a_for="student") AND from_date<="'.$today_date.'" AND to_date>="'.$today_date.'" ORDER BY from_date DESC, id ASC';
                               $result_chapter=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_chapter);
                               if(mysqli_num_rows($result_chapter)>0)
                               {

                               while(($row_chapter=mysqli_fetch_array($result_chapter))!=false)
                               {
                                $event_title=$row_chapter['title'];
                                $event_description=$row_chapter['description'];
                                $event_from_date=$row_chapter['from_date'];
                                $event_from_date=date('d-m-Y',strtotime($event_from_date));

                                echo '
                                <tr>
                                    <td>
                                    <h4>'.stripslashes(utf8_decode($event_title)).'</h4>
                                    <div style="font-size:11px;">on '.stripslashes($event_from_date).'</div>
                                    '.stripslashes($event_description).'

                                    </td>
                                        <td> </td>
                                </tr>

                                ';
                               }
                               }

                               ?>





                             </tbody>
                         </table>
                     </section>
</div>

                      </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>



   <?PHP   echo $basic_js_details_array['basic'];?>

  </body>
</html>
