<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
ini_set('max_execution_time', 300);
if($_SERVER['REQUEST_METHOD']=='POST'){
  $from_date_ref=$_POST['from_date'];
  $to_date_ref=$_POST['to_date'];
  $show_photo=$_POST['show_photo'];
  
  $category_type_ref=$_REQUEST['cat_search_type'];
  
 $postdata=addslashes(implode(',',$search_subject).' __ '.$report_type.' __ '.$from_date_ref.' __ '.$to_date_ref);
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Generate','Successful',$postdata,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
}
else {
$from_date_ref=date('d-m-Y', strtotime('-1 month +1 day'));
$to_date_ref=date('d-m-Y');
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$ug_academic_year=$row_c_academic['ug_academic_year'];
$pg_academic_year=$row_c_academic['pg_academic_year'];
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>
  <style>
  .att_vtext{
    -webkit-transform-origin: 100% 100%;
    -webkit-transform: rotate(270deg);
    -moz-transform: rotate(270deg);
    -o-transform: rotate(270deg);
    width: 5px;
    height: 7px;
    font-size:10px;
  }
  .att_report_span table { background: #FFF;  }
  .progress-striped{ height:25px; margin-bottom: 3px;}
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
    <div class="col-sm-12 student_container2">
      <?PHP
        $search_by_ref=$_POST['search_by'];
        $c1=$c2='';
        if($search_by_ref=='year')
        $c2='checked';
        else
        $c1='checked';
      ?>
      <section class="panel">
      <header class="panel-heading">
      Filter
      </header>
      <div class="panel-body">
<div class="form">
        <div class="form-group ">
        <label  class="control-label col-sm-2">
        Department
        </label>
        <div class="col-sm-2">
          <select name="department_id" id="department_id" class="form-control" >
     <option value="">--Select Department--</option>
     <?PHP
     $ref_department_id='';
     $ref_course_id='';
     $department_id_ref=$_POST['department_id'];
     $selected_department_name='';
     $current_date=date('Y-m-d');


          $sql_staff="SELECT * FROM staff_dept_master WHERE del=1  $reg_no_str ORDER BY d_order ASC";
          $result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
          while(($row_staff=mysqli_fetch_array($result_staff))!=false)
          {
                $a_st_id=$row_staff['id'];
                $a_category_name=$row_staff['name'];
                $c_st_id=$row_staff['course_id'];


                $a_category_name=stripslashes($a_category_name);

                if($department_id_ref==$a_st_id){
                echo '<option value="'.$a_st_id.'" selected>'.$a_category_name.'</option>';
                $ref_department_id=$a_st_id;
                $ref_course_id=$c_st_id;
                $selected_department_name=$a_category_name;
                }
                else
                echo '<option value="'.$a_st_id.'">'.$a_category_name.'</option>';
          }
          
         ?>
       </select>
        </div>
        <label><input type="checkbox" name="show_photo" value="1" <?PHP if($show_photo==1) echo 'checked'; ?> >Pl chk with Photo</label>
      </div>
      <?PHP
       if($category_type_ref=='PGStudent'){
           $s2=' checked ';
           $output_show=2;
           $cat_type.='AND B.subject_category!=4';
         }
           else {
           $s1=' checked ';
           $output_show=1;
           $cat_type.='AND B.subject_category=4';
           }
           ?>
<div class="form-group">
             <div>
                 <label for="course_name" class="control-label col-sm-3">Category</label>
                 <div class="col-sm-8">
             <label><input name="cat_search_type" type="radio" id="cat_search_type1" <?PHP echo $s1 ?>  value="Faculty" /> Faculty</label>
              <label><input name="cat_search_type" type="radio" id="cat_search_type2" <?PHP echo $s2 ?>  value="PGStudent" /> PG Students</label></div></div></div>

     

      <div class="form-group "  >
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-3">
        <button type="submit" name="Submit" value="Generate" class="btn btn-lg btn-danger">Go</button> </div>

        <?PHP
        if($_POST['Submit']=='Generate' && $ref_department_id && $ref_course_id)
        { ?>
        <div class="col-sm-3">
      <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','')" /></div>
          <?PHP

 
       //   $att_header=array();
          $att_header[0]='Attendance Sheet';
       //   $att_header[1]=$from_date_ref.' to '.$to_date_ref;
          callPrintHeader($att_header,'0');
        

        }
        ?>

      </div>


      <?PHP
     if($_POST['Submit']=='Generate' && $ref_department_id && $ref_course_id)
     {

          ?>
           <div class="form-group ">
                   <div class="col-sm-12" id="att_report_span">
                     
<?PHP
  
  
if($output_show==1){  
$department_array=array();
  $sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
  while(($row_section=mysqli_fetch_array($result_section))!=false)
  {
  $c_id=$row_section['id'];
  $category_name=$row_section['name'];
  $category_name=stripslashes($category_name);
  $department_array[$c_id]=$category_name;
  }
  $designation_array=array();
  $sql_section='SELECT * FROM  staff_desg_master WHERE  del=1 ORDER BY d_order ASC';
  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
  while(($row_section=mysqli_fetch_array($result_section))!=false)
  {
  $c_id=$row_section['id'];
  $category_name=$row_section['name'];
  $category_name=stripslashes($category_name);
  $designation_array[$c_id]=$category_name;
  }

$apdch_logo_file="img/global_images/5997apdch_logo_50.jpg";
$apdch_logo =  "<img src='".$apdch_logo_file."'  width='230'/>";	
  
  if($show_photo==1){
  $table_head='<th width="150" rowspan="2">Photograph</th>';
  $logo_col='colspan="3"';$dept_heading='colspan="5"';}
  else {
  $logo_col='colspan="2"';$dept_heading='colspan="4"';}
  
        
 $staff_order=getstaffOrder();
     $staff_order_str="";
     if($staff_order)
     $staff_order_str=" ORDER BY FIELD(A.id,13,451,406,592,648,245,295,296,449,646,665,649,645,740,198,64,644,281,246,494,656,657,661,699,721,693,500,33,501,658,664,446,598,659,663,711,496,31,655,30,666,713,477,411,476,499,516,668,728,742,416,701,66,392,652,671,303,434,653,653,651,734,743)";


     $sql_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  A.id , A.staff_id, A.att_category, A.staff_title, A.staff_name, A.staff_initial, B.department, B.designation  FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.department='$ref_department_id' AND (A.releaving_date ='0000-00-00' OR A.releaving_date>DATE(NOW())) AND A.job_category=255 AND B.del=1 AND B.is_academic=1  $staff_order_str ");


$id_cards_details.='<div id=total>
        
        <table width="100%" border="0" cellpadding="5" cellspacing="0" class="table-bordered" >
        <thead>
        <tr></tr>
        <tr>
        <th '.$logo_col.' style="text-align: left;border: 0;padding-bottom: 20px;
">'.$apdch_logo.'</th>
        <th colspan="2"  style="text-align: right;font-size: 18px;verticle-align: bottom;border: 0;padding-bottom: 20px;
"><h4>Faculty Attendance Sheet</h4></th>
        </tr>
        <tr>
        <th '.$dept_heading.'><h4 style="text-align: center;">Department of '.$selected_department_name.' '.$ref_department_id.'</h4></th></tr>
        <tr>
        <th height="20" width="50" rowspan="2">S.No</th>
        <th width="270" nowrap rowspan="2">Name</th>
        '.$table_head.'
        <th colspan="2">Signature</th>
        </tr>
        <tr>
        <th width="200">Day 1</th>
        <th width="200">Day 2</th>
        </tr>
        </thead>
        <tbody>
        ';
     $counter=0;
 while(($row_staff=mysqli_fetch_array($sql_staff))!=false)
    {
                $st_id=$row_staff['id'];
    			$staff_id=$row_staff['staff_id'];
    			$name_title=$row_staff['staff_title'];
    			$staff_name=$row_staff['staff_name'];
    			$staff_initial=$row_staff['staff_initial'];
    			$staff_designation=$row_staff['designation'];
    			$staff_departmet=$row_staff['department'];
    			$level=$row_staff['class_type'];
    			
    			
        $e_designation=$designation_array[$staff_designation];
    			
    			if($level='U.G,P.G')
    			$sty="MDS";
    			elseif($level='U.G')
    			$sty="BDS";
    			
    			
    $s_photo_link='';
    $file_name='';
    $file_name1="files/staff_idcard/".strtoupper(strtolower($staff_id)).".png";
    $file_name2="files/staff_idcard/".strtoupper(strtolower($staff_id)).".JPG";
    if(file_exists($file_name1))
    $file_name=$file_name1;
    else if(file_exists($file_name2))
    $file_name=$file_name2;		
    			
    $s_photo_link =  "<img src='".$file_name."'  width='120'/>";			
    	
    	if($show_photo==1){
    	$table_data='<td align="center"><p style="width: 111px;height: 120px;overflow: hidden;text-align: center;background: grey;">'.$s_photo_link.'</p></td>';
    	$line_height='height="140"';
    	}
    	else
    	$line_height='height="60"';
        
    	
    			
                $id_cards_details.='
                <tr>
                <td '.$line_height.' valign="top">'.(++$counter).'</td>
                <td valign="top"><p style="padding-left: 10px;"><font style="font-size: 15px;font-weight: bold;">'.$name_title.' '.$staff_initial.' '.$staff_name.', '.$sty.'</font></br>'.$e_designation.' '.$st_id.'</p></td>
                '.$table_data.'
                <td valign="top"></td>
                <td valign="top" class="text-right"></td>
                
                </tr>';
                
}
      
      $id_cards_details.='</tbody></table></div>';
      
 echo $id_cards_details;
}

if($output_show==2){  
    
$apdch_logo_file="img/global_images/5997apdch_logo_50.jpg";
$apdch_logo =  "<img src='".$apdch_logo_file."'  width='230'/>";	
  
  if($show_photo==1){
  $table_head='<th width="150" rowspan="2">Photograph</th>';
  $logo_col='colspan="3"';$dept_heading='colspan="5"';}
  else {
  $logo_col='colspan="2"';$dept_heading='colspan="4"';}

     $sql_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  A.id , A.admission_no, A.course_id, A.uregister_no, A.register_no, A.student_name, A.student_initial, B.current_year, A.student_title FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND A.course_id='$ref_course_id' AND B.del=1 AND B.academic_year='$pg_academic_year' AND B.academic_batch='regular' ORDER BY B.current_year ASC, A.academic_year DESC,  A.register_no ASC");


$id_cards_details.='<div id=total>
        
        <table width="100%" border="0" cellpadding="5" cellspacing="0" class="table-bordered" >
        <thead>
        <tr></tr>
        <tr>
        <th '.$logo_col.' style="text-align: left;border: 0;padding-bottom: 20px;
">'.$apdch_logo.'</th>
        <th colspan="2"  style="text-align: right;font-size: 18px;verticle-align: bottom;border: 0;padding-bottom: 20px;
"><h4>Post Graduate Attendance Sheet</h4></th>
        </tr>
        <tr>
        <th '.$dept_heading.'><h4 style="text-align: center;">Department of '.$selected_department_name.'</h4></th></tr>
        <tr>
        <th height="20" width="50" rowspan="2">S.No</th>
        <th width="270" nowrap rowspan="2">Name</th>
        '.$table_head.'
        <th colspan="2">Signature</th>
        </tr>
        <tr>
        <th width="200">Day 1</th>
        <th width="200">Day 2</th>
        </tr>
        </thead>
        <tbody>
        ';
     $counter=0;
 while(($row_stu=mysqli_fetch_array($sql_student))!=false)
    {
               
               $u_sid=$row_stu[0];
      $u_admission_no=$row_stu[1];
      $u_course_id=$row_stu[2];
      $u_uregister_no=$row_stu[3];
      $u_register_no=$row_stu[4];
      $u_student_name=$row_stu[5];
      $u_student_initial=$row_stu[6];
      $u_cyear=$row_stu[7];
      $u_student_title=$row_stu[8];
               
               
    			
    	/*		if($level='U.G,P.G')
    			$sty="MDS";
    			elseif($level='U.G')
    			$sty="BDS";  */
    			
    			
    $s_photo_link='';
    $file_name='';
    $file_name1="files/student_idcard/".strtoupper(strtolower($u_register_no)).".png";
    $file_name2="files/student_idcard/".strtoupper(strtolower($u_register_no)).".JPG";
    if(file_exists($file_name1))
    $file_name=$file_name1;
    else if(file_exists($file_name2))
    $file_name=$file_name2;		
    			
    $s_photo_link =  "<img src='".$file_name."' style='margin-left: -12px;' width='120'/>";			
    	
    	if($show_photo==1){
    	$table_data='<td align="center"><p style="width: 100px;height: 100px;overflow: hidden;text-align: center;background: grey;border: 2px solid #333;">'.$s_photo_link.'</p></td>';
    	$line_height='height="120"';
    	}
    	else
    	$line_height='height="60"';
        
    	
    			
                $id_cards_details.='
                <tr>
                <td '.$line_height.' valign="top">'.(++$counter).'</td>
                <td valign="top"><p style="padding-left: 10px;"><font style="font-size: 15px;font-weight: bold;">'.$u_student_title.' '.$u_student_initial.' '.$u_student_name.'</font></br>'.$u_cyear.' Year</p></td>
                '.$table_data.'
                <td valign="top"></td>
                <td valign="top" class="text-right"></td>
                
                </tr>';
                
}
      
      $id_cards_details.='</tbody></table></div>';
      
 echo $id_cards_details;    
    
    

}
?>
</div>
</div>
<?PHP }
?>

    </div>
    </div>
      </section>
    </div>


    </form>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span>
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker']; ?>
   <script>

   $(function(){
     setDatepicker("#from_date","#to_date");
   });


   </script>
  </body>
</html>
