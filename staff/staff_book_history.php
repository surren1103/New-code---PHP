<?PHP  
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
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
		<?PHP     echo $basic_style_details_array['basic']; ?>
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

  <body data-layout="horizontal" data-topbar="dark" >

<!-- <body data-layout="horizontal"> -->

<!-- Begin page -->
<div id="layout-wrapper">

  <!--header start-->
  <?PHP     require('header.php'); ?>
  <!--header end-->
  <!--sidebar start-->
     <!--<?PHP    /* require('sidebar.php'); */?>-->
  <!--sidebar end-->
  <!--main content start-->
 <div class="hori-overlay"></div>
    <!-- ============================================================== -->
    <!-- Start right Content here -->
    <!-- ============================================================== -->
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
		  <?PHP     echo $breadcrumb_details ?>
              <div class="row">
				<?PHP  
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
			   <!-- Popup message-->


         <?PHP  
       $sql_search="SELECT * FROM staff_profile_tb WHERE del=1 AND staff_id='$a_username' ";
       $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
       if(mysqli_num_rows($result_search)>0){ 
       $sql_cat='SELECT * FROM  edu_setup_tb WHERE  del=1 ';
       $result_cat=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
       $category_name_array=array();
       while(($row_cat=mysqli_fetch_array($result_cat))!=false)
       {
       	 $category_id=$row_cat['id'];
       	 $category_name=$row_cat['category_name'];
       	 $category_name_array[$category_id]=stripslashes($category_name);
       }
       $department_array=array();
       $designation_array=array();
       $sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
       while(($row_section=mysqli_fetch_array($result_section))!=false)
       {
       $c_id=$row_section['id'];
       $category_name=$row_section['name'];
       $category_name=stripslashes($category_name);
       $department_array[$c_id]=$category_name;
       }
       $sql_section='SELECT * FROM  staff_desg_master WHERE  del=1 ORDER BY d_order ASC';
       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
       while(($row_section=mysqli_fetch_array($result_section))!=false)
       {
       $c_id=$row_section['id'];
       $category_name=$row_section['name'];
       $category_name=stripslashes($category_name);
       $designation_array[$c_id]=$category_name;
       }


       $row_search=mysqli_fetch_array($result_search);
       $st_id=$row_search['id'];
       $joined_date=$row_search['joined_date'];
       $staff_id=$row_search['staff_id'];
       $staff_name=$row_search['staff_name'];
       $staff_initial=$row_search['staff_initial'];
       $staff_title=$row_search['staff_title'];
       $staff_photo=$row_search['staff_photo'];
       $staff_gender=$row_search['staff_gender'];
   


 

       if($joined_date!='' && $joined_date!='0000-00-00')
       $joined_date=date('d-m-Y',strtotime($joined_date));
       else
       $joined_date='';
       $releaving_info=stripslashes($releaving_info);

       $staff_id=stripslashes($staff_id);
       $staff_name=stripslashes($staff_name);
       $staff_photo=stripslashes($staff_photo);
       if($staff_photo!='')
       $staff_photo_link="<img src='staff_images/$staff_photo' width=98 height=119 />";
       $staff_gender=stripslashes($staff_gender);
       $staff_dob=stripslashes($staff_dob);
       if($staff_dob!=''&& $staff_dob!='0000-00-00')
       $staff_dob=date('d-m-Y',strtotime($staff_dob));
       else
       $staff_dob='';
 


       $staff_photo_link='';
       if(file_exists("../files/staff_idcard/$staff_id.png"))
       $staff_photo_link="<img src='../files/staff_idcard/$staff_id.png' width='80' height='100' />";
       else if(file_exists("../files/staff_idcard/$staff_id.jpg"))
       $staff_photo_link="<img src='../files/staff_idcard/$staff_id.jpg' width='80' height='100'  />";
       else
       $staff_photo_link="<img src='img/profile-avatar.jpg'  />";





       $final_designation_string='';
       $sql_search="SELECT department, designation FROM staff_designation_tb WHERE del=1 AND staff_id='$st_id' AND (to_date='0000-00-00' OR to_date>DATE(NOW())) ORDER BY id ASC";
       $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
       if(mysqli_num_rows($result_search)>0)
       {
       while(($row_search=mysqli_fetch_array($result_search))!=false)
       {
       $e_department=$row_search['department'];
       $e_designation=$row_search['designation'];

       $e_department=stripslashes($department_array[$e_department]);
       $e_designation=stripslashes($designation_array[$e_designation]);
       $final_designation_string.=$e_designation.' <small>('.$e_department.')</small><br>';

       }
       $final_designation_string=substr($final_designation_string,0,-4);
       }



    
   $query2="SELECT A.register_no, A.book_id, A.check_out_date, A.due_date, A.check_in_date, B.course_type, B.resource_type, B.resource_name, B.author_name,A.is_damage,C.staff_name FROM library_transaction_tb AS A INNER JOIN book_tb AS B ON A.book_id=B.accession_no INNER JOIN staff_profile_tb AS C ON C.staff_id=A.register_no where  A.del =1 AND B.del=1  AND A.register_no ='$staff_id' AND A.check_in_date='0000-00-00 00:00:00'  ORDER BY A.check_in_date='' DESC";
    //echo $query2;
      $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query2);
      if(mysqli_num_rows($result)>0)
      {
 $final_student_profile.='<div class="row"><div class="col-sm-12">
 <section class="card">
 <div class="card-body">
 <div class="form">
  <div class="form-group ">
    <div class="col-sm-12">
    <table width="200" cellpadding="3" cellspacing="0" id="ex_mySampleTable" class="table table-bordered">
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
         </thead>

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

   $d_status='<div class="blink_me"><span style="color:#FF0000">Overdue</span></div>';
   $d_status_bg='style="background-color:#fbdbc8"';
}
elseif ((strtotime($today) < strtotime($lib_due_date)) && $lib_check_in_date=='')
{
   $d_status ='Staff Account';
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
      $res=staff_profile_details($lib_register_no);
      $student_details_array[$lib_register_no]['name']=$res[0];
      $student_details_array[$lib_register_no]['designation']=$res[1];
      }
      $s_name=$student_details_array[$lib_register_no]['name'];
      $s_designation=$student_details_array[$lib_register_no]['designation'];


 $final_student_profile.='<tr '.$d_status_bg.'>
      	<td height="25" align="left" >'.(++$counter).'&nbsp;</td>
      	<td align="left" >'.$lib_resource_type.'&nbsp;</td>
      	<td align="left" >'.$lib_book_id.'&nbsp;</td>
      	<td align="left" >'.$lib_resource_name.'&nbsp;</td>
      	<td align="left" >'.$lib_author_name.'&nbsp;</td>
      	<td align="left" >'.$lib_check_out_date.'&nbsp;</td>
      	<td align="left" >'.$lib_due_date.'&nbsp;</td>
      	<td align="left" style="display:none" >'.$lib_check_in_date.'&nbsp;</td>
      	<td align="left" >'.$d_status.'&nbsp;</td>
      </tr>	 ';
 }
 $final_student_profile.='
 </table>
 </div>
    </div>



 </div>
 </div>
 </section>
 </div>


 </div>


 ';
}
 $search_final_label="<p class='text-danger'>$search_final_label : $counter results found... </p>";



       $form_data='
       <div class="row">
       <div class="col-sm-4">

       <section class="card swidget">
         <div class="card-body">
             <a href="#" class="task-thumb">
                 '.$staff_photo_link.'
             </a>
             <div class="task-thumb-details">
                 <h1><a href="#">'.trim($staff_title.' '.$staff_name.' '.$staff_initial).'</a></h1>
                 <p>'.$staff_id.'</p>
             </div>
         </div>
         <table class="table table-hover personal-task">
             <tbody>
               <tr>
                   <td> DoJ </td>
                   <td><strong>'.$joined_date.'</strong></td>
                   <td></td>
               </tr>
               <tr>
                   <td> Category </td>
                   <td><strong>'.$job_category.'</strong></td>
                   <td></td>
               </tr>
               <tr>
                   <td> Designation </td>
                   <td><strong>'.$final_designation_string.'</strong></td>
                   <td></td>
               </tr>
               <tr>
                   <td> Levels </td>
                   <td><strong>'.$t_class_type.'</strong></td>
                   <td></td>
               </tr>
             </tbody>
         </table>
     </section>
      </div>



      <div class="col-sm-4">
      <section class="card swidget">
      <header class="card-heading"> Personal     </header>
        <table class="table table-hover personal-task">
            <tbody>
            
            </tbody>
        </table>
    </section>
     </div>

    

</div>


                 ';





       //echo $form_data;
       echo $final_student_profile;
       }

       function exp_calculator($months)
       {
       $tyears=floor($months/12);
       $tmonth=$months%12;
       $exp_str='';
       if($tyears==1)
       $exp_str=$tyears.' y ';
       else if($tyears>1)
       $exp_str=$tyears.' y ';
       if($tmonth==1)
       $exp_str.=$tmonth.' m ';
       else if($tmonth>1)
       $exp_str.=$tmonth.' m ';
       return $exp_str;
       }
       	?>



                      </aside>
				<!-- last div container-->	 
	
		 </div>
      </div>
      </div>
      <!--main content end-->
  </div>
  
  
  
  
  
            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            <script>document.write(new Date().getFullYear())</script> &copy; <?PHP  echo ADMIN_TITLE ?>.
                        </div>
                   
                    </div>
                </div>
            </footer>
        </div>
        <!-- end main content-->

    </div>
    <!-- END layout-wrapper -->
    <?PHP     echo $basic_theme_details_array['theme']; ?>
<span id="update_script">  </span>



   <?PHP  
   function staff_profile_details($staff_id)
{
    ///Category
	 $sql_dpt='SELECT * FROM  edu_setup_tb WHERE category="Category"  AND del!=0 ORDER BY category_order ASC';
 	$result_dpt=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_dpt);
	while(($row_dpt=mysqli_fetch_array($result_dpt))!=false)
	{
         $cat_id=$row_dpt['id'];
          $category_name=$row_dpt['category_name'];
         $job_category_arr[$cat_id]=$category_name;
		 }
    
$sql_stu="SELECT * FROM staff_profile_tb WHERE del=1 and id='$s_id' ";
$result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_stu);

if(mysqli_num_rows($result_stu)>0)
{
  $row_search=mysqli_fetch_array($result_stu);
  $st_id=$row_search['id'];
  $staff_id=$row_search['staff_id'];
  $staff_name=$row_search['staff_name'];
  $staff_initial=$row_search['staff_initial'];
  $staff_title=$row_search['staff_title'];
  $releaving_date=$row_search['releaving_date'];
  $releaving_info=$row_search['releaving_info'];
  $releaving_attachment=$row_search['releaving_attachment'];
  $joined_date=$row_search['joined_date'];
  $job_category=$row_search['job_category'];





  $department_str='';
	$department_array=array();
	$designation_array=array();
	$sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
	$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	while(($row_section=mysqli_fetch_array($result_section))!=false)
	{
	$c_id=$row_section['id'];
	$category_name=$row_section['name'];
	$category_name=stripslashes($category_name);
	$department_array[$c_id]=$category_name;
	$department_str.='<option value="'.$c_id.'">'.htmlentities($category_name,ENT_QUOTES).'</option>';
	}


      }
return $final_student_profile;

}
   echo $basic_js_details_array['basic'];?>

  </body>
</html>
