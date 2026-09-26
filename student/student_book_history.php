<?PHP 
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
$a_username=$_SESSION['suclgusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);




?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
		<?PHP    echo $basic_style_details_array['basic']; ?>
    <style>
    .swidget{ min-height:320px; }
     .blink_me {
  animation: blinker 0.5s linear infinite;
}

@keyframes blinker {
  50% {
    opacity: 0;
  }
}
    </style>
  </head>

  <body>

  <section id="container" >

      <!--header start-->
      <?PHP    require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP    require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		  <?PHP    echo $breadcrumb_details ?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
			   <!-- Popup message-->


         <?PHP        $sql_search="SELECT * FROM student_profile_tb WHERE del=1 AND register_no='$a_username' ";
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
         
        if($u_student_dob  && $u_student_dob!='0000-00-00')
         $u_student_dob=date('d-m-Y',strtotime($u_student_dob));
         else
         $u_student_dob='';

         if($u_admission_date  && $u_admission_date!='0000-00-00')
         $u_admission_date=date('d-m-Y',strtotime($u_admission_date));
         else
         $u_admission_date='';

        $u_sid=stripslashes($u_sid);
         $u_admission_no=stripslashes($u_admission_no);
         $u_academic_year=stripslashes($u_academic_year);
         $u_admission_source=stripslashes($u_admission_source);
         $u_course_id=stripslashes($u_course_id);
         //$u_uregister_no=stripslashes($u_uregister_no);
         $u_register_no=stripslashes($u_register_no);
         $u_student_title=stripslashes($u_student_title);
         $u_student_name=stripslashes($u_student_name);
         $u_student_initial=stripslashes($u_student_initial);

    if(INSTITUTION_TYPE=='school'){
         $ac_year=SCH_ACADEMIC_YEAR;
      
    	 $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.section_name, B.name FROM student_academic_tb AS A INNER JOIN 
       basic_setup_class AS B ON A.course_id=B.id 
        WHERE A.del=1 AND  A.s_id='$u_sid'  AND A.academic_year='$ac_year' ");
    	 $row_ac=mysqli_fetch_array($sql_ac); 
    	 $class_name=$row_ac[1];
    	 $section_name=$row_ac[0]; 
    }
    else{
             $sql_course='SELECT course_name, degree_name, department_name FROM basic_setup_course_tb WHERE id="'.$u_course_id.'" ';
     $result_course=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_course);
     $row_course=mysqli_fetch_array($result_course);
     $bs_course_name=$row_course['course_name'];
     $bs_degree_name=$row_course['degree_name'];
     $bs_department_name=$row_course['department_name'];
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
     
     $u_current_year=convertNYear($ua_current_year,$bs_course_name);
     
     $class_name=$u_current_year.' Year '.stripslashes($bs_degree_name).($ua_academic_batch=='additional'?"(Additional)":'');
     
    }

         
        /* $staff_photo_link='';
         if(file_exists("../files/student_idcard/$u_register_no.png"))
         $staff_photo_link="<img src='../files/student_idcard/$u_register_no.png&sflg=1&size=80x100'  />";
         if($staff_photo_link=='')
         $staff_photo_link="<img src='img/profile-avatar.jpg'  />";*/
         
       $staff_photo_link='';
       if(file_exists("../files/student_idcard/$u_register_no.png"))
       $staff_photo_link="<img src='../files/student_idcard/$u_register_no.png' width='80' height='100' />";
       else if(file_exists("../files/student_idcard/$u_register_no.jpg"))
       $staff_photo_link="<img src='../files/student_idcard/$u_register_no.jpg' width='80' height='100'  />";
       else
       $staff_photo_link="<img src='img/profile-avatar.jpg'  />";
//////////////////////////////////////////////
   
 $query2="SELECT A.register_no, A.book_id, A.check_out_date, A.due_date, A.check_in_date, B.course_type, B.resource_type, B.resource_name, B.author_name,A.is_damage,C.student_name FROM library_transaction_tb AS A INNER JOIN book_tb AS B ON A.book_id=B.accession_no INNER JOIN student_profile_tb AS C ON C.register_no=A.register_no where  A.del =1 AND B.del=1 AND C.del=1 AND A.register_no ='$u_register_no' ORDER BY A.check_out_date DESC   LIMIT 0,10";
 //AND A.check_in_date='0000-00-00 00:00:00' ORDER BY A.check_in_date='' DESC 
 //A.fine_amount,A.fine_status,
  //echo $query2;
      $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query2);
      if(mysqli_num_rows($result)>0)
      {
 $final_student_profile.=' <div class="row">

   <div class="col-sm-12">
   <section class="panel">  <table width="895" border="0" cellpadding="4" cellspacing="0" class="table table-bordered">
       <thead>
          <tr>
           <th width="5%" height="35" align="left" nowrap="nowrap" bgcolor="#F4F4F4" >S.No. </th>
          <th width="8%" align="left" nowrap="nowrap" bgcolor="#F4F4F4" >Resource </th>
          <th width="8%" align="left" nowrap="nowrap" bgcolor="#F4F4F4" >Accession No </th>
          <th width="13%" align="left" nowrap="nowrap" bgcolor="#F4F4F4" >Title&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</th>
          <th width="7%" align="center" nowrap="nowrap" bgcolor="#F4F4F4" >Author &nbsp;&nbsp;</th>
          <th width="7%" align="center" nowrap="nowrap" bgcolor="#F4F4F4" >Issue Date&nbsp;&nbsp; </th>
          <th width="7%" align="center" nowrap="nowrap" bgcolor="#F4F4F4" >Due Date&nbsp;&nbsp;</th>
           <th width="7%" align="center" nowrap="nowrap" bgcolor="#F4F4F4" style="display:none;">Return Date&nbsp;&nbsp;</th>
          <th width="7%" align="center" nowrap="nowrap" bgcolor="#F4F4F4" >Status&nbsp;&nbsp;</th>
          

        </tr>
         </thead>';
        /* <th width="7%" align="center" nowrap="nowrap" bgcolor="#F4F4F4" >Fine Amount &nbsp;&nbsp;</th>
          <th width="7%" align="center" nowrap="nowrap" bgcolor="#F4F4F4" >Fine Status &nbsp;&nbsp;</th>*/

 $final_student_profile.='
 </div>
 </div>
 </section>
 </div>


 </div>




 ';
  $counter = 0;

      $resource_type_array=array();
      $sql_section='SELECT * FROM  book_category_tb WHERE category="Resource"  AND del=1 ORDER BY category_order ASC';
      $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
      while(($row_section=mysqli_fetch_array($result_section))!=false)
      {
      		$s_id=$row_section['id'];
      		$category_name=$row_section['category_name'];
      		$category_name=stripslashes($category_name);
      		$resource_type_array[$s_id]=stripslashes($category_name);
      }
      $student_details_array=array();
      while(($rows = mysqli_fetch_array($result)) != false)
      {
      $lib_register_no= $rows['register_no'];
      $lib_book_id= $rows['book_id'];
      $lib_check_out_date= $rows['check_out_date'];
      $lib_due_date= $rows['due_date'];
      $lib_check_in_date= $rows['check_in_date'];
      $lib_course_type= $rows['course_type'];
      $lib_resource_type= $rows['resource_type'];
      $lib_resource_name= $rows['resource_name'];
      $lib_author_name= $rows['author_name'];
      $lib_is_damaged= $rows['is_damage'];
      $lib_fine_amount= $rows['fine_amount'];
      $lib_fine_status= $rows['fine_status'];

      $lib_resource_name=stripslashes($lib_resource_name);
      $lib_author_name=stripslashes($lib_author_name);
      $lib_resource_type=$resource_type_array[$lib_resource_type];
      $lib_check_out_date=date('d-m-Y',strtotime($lib_check_out_date));
      $lib_due_date=date('d-m-Y',strtotime($lib_due_date));
      if($lib_check_in_date && $lib_check_in_date!='0000-00-00 00:00:00')
      $lib_check_in_date=date('d-m-Y',strtotime($lib_check_in_date));
      else
      $lib_check_in_date='';
   $today=date('d-m-Y');
    $lib_due_date;
     
if ((strtotime($today) > strtotime($lib_due_date)) && $lib_check_in_date==''){
   //$d_status='<span style="color:#FF0000">Overdue</span>';
   $d_sta_str='overdue';
    $d_status='<div class="blink_me"><span style="color:#FF0000">Overdue</span></div>';
   $d_status_bg='style="background-color:#fbdbc8"';
}
elseif ((strtotime($today) < strtotime($lib_due_date)) && $lib_check_in_date=='')
{
   $d_status ='Student Account';
   $d_status_bg='';
}
else
{
   $d_status ='Returned';
   $d_status_bg='';
}


  
      $lib_register_no=trim($lib_register_no);
      if(sizeof($student_details_array[$lib_register_no])==0)
      {
      $res=array();
      $res=student_details($lib_register_no);
      $student_details_array[$lib_register_no]['name']=$res[0];
      $student_details_array[$lib_register_no]['designation']=$res[1];
      }
      $s_name=$student_details_array[$lib_register_no]['name'];
      $s_designation=$student_details_array[$lib_register_no]['designation'];



       $final_student_profile.='
      <tr '.$d_status_bg.'>
      	<td height="25" align="left" >'.(++$counter).'&nbsp;</td>
      	<td align="left" >'.$lib_resource_type.'&nbsp;</td>
      	<td align="left" >'.$lib_book_id.'&nbsp;</td>
      	<td align="left" >'.$lib_resource_name.'&nbsp;</td>
      	<td align="left" >'.$lib_author_name.'&nbsp;</td>
      	<td align="left" >'.$lib_check_out_date.'&nbsp;</td>
      	<td align="left" >'.$lib_due_date.'&nbsp;</td>
      	<td align="left" style="display:none;">'.$lib_check_in_date.'&nbsp;</td>
      	<td align="left">'.$d_status.'&nbsp;</td>
      </tr>';
/*	<td align="left">'.$lib_fine_amount.'&nbsp;</td>
      	<td align="left">'.($lib_fine_amount>0?($lib_fine_status>0 ?'<strong style="color:green">Paid</strong>':'<strong style="color:red">Unpaid</strong>'):'--').'&nbsp;</td>*/

      }
      $final_student_profile.='</table>   </section>
   </div>
 </div>';
      }
      $search_final_label="<p class='text-danger'>$search_final_label : $counter results found... </p>"; 

       $form_data='
       <div class="row">
       <div class="col-sm-4">

       <section class="panel swidget">
         <div class="panel-body">
             <a href="#" class="task-thumb">
                 '.$staff_photo_link.'
             </a>
             <div class="task-thumb-details">
                 <h1><a href="#">'.stripslashes($u_student_title)." ".stripslashes($u_student_initial)." ".stripslashes($u_student_name).' </a></h1>
                 <p>'.$u_register_no.'</p>
             </div>
         </div>
     </section>
      </div>



  



</div>


                 ';





      // echo $form_data;
     echo $final_student_profile;
       }


       	?>



                      </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>



   <?PHP 
   function student_details($u_register_no)
{
$student_details=array();
if(INSTITUTION_TYPE=='school'){
  $academic_year_ref=SCH_ACADEMIC_YEAR;
  $sql_student="select  A.admission_no, A.student_name, A.student_initial, C.name, B.section_name, B.course_id from student_profile_tb as A inner join student_academic_tb as B on A.admission_no=B.register_no  
INNER JOIN basic_setup_class AS C ON C.id=B.course_id
where B.academic_year='$academic_year_ref' AND A.del=1 AND B.del=1 AND C.del=1 AND  A.admission_no='$u_register_no' ";
    
}
else{
$sql_student="Select A.register_no, A.student_name, A.student_initial,  B.degree_name, B.department_name  from student_profile_tb as A inner join basic_setup_course_tb as B on A.course_id=B.id where A.register_no='$u_register_no' AND B.del=1 AND A.del=1";
}
$result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
if(mysqli_num_rows($result_student)==1)
{
$rows_student=mysqli_fetch_array($result_student);
$register_no=$rows_student[0];
$student_name=$rows_student[1];
$student_initial=$rows_student[2]; 
$degree_name=$rows_student[3];
$department_name=$rows_student[4]; 
if(trim($department_name))
$degree_name.=' - '.$department_name;

$student_details[0]=trim(ucwords(stripslashes($student_name)).' '.strtoupper(stripslashes($student_initial)));
$student_details[1]=stripslashes($degree_name);
}
else
{
$sql_student="Select staff_id, staff_name, staff_initial, staff_photo,  job_category  from staff_profile_tb where staff_id='$u_register_no'  AND del=1";
$result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
if(mysqli_num_rows($result_student)==1)
{
$rows_student=mysqli_fetch_array($result_student);
$staff_id=$rows_student[0];
$staff_name=$rows_student[1];
$staff_initial=$rows_student[2];
$staff_photo=$rows_student[3];
$job_category=$rows_student[4];

$student_details[0]=trim(stripslashes($staff_name).' '.stripslashes($staff_initial));
$student_details[1]=stripslashes($job_category);
}
}

return $student_details;
}
echo $basic_js_details_array['basic'];?>

  </body>
</html>
