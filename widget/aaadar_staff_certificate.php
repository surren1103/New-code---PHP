<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST'){
  $search_category=$_POST['search_category'];
  $r_payroll_month=$_POST['payroll_month'];
  $staff_id_ref=$_POST['staff_id'];
  $postdata=addslashes(implode(',',$search_category).' __ '.$payroll_month);
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Generate','Successful',$postdata,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
}
else {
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
	<?PHP    echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>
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
.ms-drop ul > li label {
    margin: 0px;
    padding: 3px 5px;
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
     <div id="top_notification"><div class="top_notification_message"><?PHP  echo $report; ?></div></div>
    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
    <div class="col-sm-12 student_container2">

      <section class="panel">
      <div class="panel-body">
<div class="form">

    <div class="form-group ">  
    <label  class="control-label col-sm-2"> Month </label>
    <div class="col-sm-3">
     <select name="payroll_month" id="payroll_month"  class="form-control" required onChange="this.form.submit()" >
       <option value="">-Select Month-</option>
     <?PHP 
     $payroll_month_ref='';

     $sql_month="SELECT DISTINCT(payroll_month) FROM staff_payroll_log where del=1   ORDER BY payroll_month DESC";
     $result_month=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_month);
     while(($row_month=mysqli_fetch_array($result_month))!=false)
     {
     $payroll_month=$row_month['payroll_month'];
     

if(ATT_MONTH_SHOW=='1')
      $mlabel=date('F Y',strtotime($payroll_month));
else
{
      $mlabel=date('F',strtotime($payroll_month."-1 month")).' - '.date('F Y',strtotime($payroll_month));
     if(date('m',strtotime($payroll_month))=='01')
     $mlabel=date('M y',strtotime($payroll_month."-1 month")).' - '.date('F Y',strtotime($payroll_month));
}

     if($r_payroll_month==($payroll_month))
     {
     echo '<option value = "'.$payroll_month.'" selected="selected">'.$mlabel.'</option>';
     $payroll_month_ref=date('Y-m-d',strtotime($payroll_month));
     }
     else
     echo '<option value = "'.$payroll_month.'">'.$mlabel.'</option>';
     }
      ?>
     </select>


  </div>
  </div> 

    <?PHP  if($payroll_month_ref){ ?>

        <div class="form-group ">
        <label  class="control-label col-sm-2">Category</label>
        <div class="col-sm-3">
          <select name="search_category[]" id="search_category" multiple class="form-control"  required>
          <?PHP 
          $generated_cat_list='';
          $ref_label_details='';
          $sql_student="Select B.id, B.category_name from staff_payroll_log AS A INNER JOIN edu_setup_tb AS B ON A.payroll_type = B.id where A.del=1 AND A.payroll_month='$payroll_month_ref' AND B.category='Category' ORDER BY B.category_order ASC";
          $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
          while(($rows_student=mysqli_fetch_array($result_student))!=false)
          {
          $class_course_id=$rows_student[0];
          $class_course_ref=$rows_student[1];
          if(in_array($class_course_id,$search_category)==true)
          {

               $ref_label_details.=$class_course_ref.', ';
               echo "<option value='".$class_course_id."' selected>".$class_course_ref."</option>";
          }
          else
          echo "<option value='".$class_course_id."' >".$class_course_ref."</option>";
          } 
       ?>
       </select>
        </div>
      </div>
<div class="form-group ">
              <label for="course_name" class="control-label col-sm-2">Staff ID </label>
              <div class="col-sm-6"><textarea name="staff_id" id="staff_id" class="form-control"><?PHP echo $staff_id_ref ?></textarea> 
              </div> 
               
              </div>

      <div class="form-group " >
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-3">
        <button type="submit" name="Submit" value="Generate" class="btn  btn-danger">Go</button></div>
        <?PHP 
        if($_POST['Submit']=='Generate' && sizeof($search_category)>0 && $payroll_month_ref)
        { ?>
        <div class="col-sm-3">
  <input type="button" name="Submit" value="Print" class="btn btn-info" onClick="callPrintContent('att_report_span','0','cert_style_id')" /></div>
          <?PHP  
        }
        ?>
      </div>


<div class="form-group ">

    <div class="col-sm-12" id="att_report_span"  style="display:none;">

      <?PHP  

      if($_POST['Submit']=='Generate' && sizeof($search_category)>0 && $payroll_month_ref)
      {
      
        $search_input_list='';
        for($i=0;$i<sizeof($search_category);$i++)
        {
        $search_category[$i]=trim($search_category[$i]);
        if($search_category[$i]!='')
        {
          $search_input_list.= ' A.job_category="'.$search_category[$i].'" OR';
          $payroll_types=$search_category[$i];
        }
        }
        if($search_input_list){
        $search_input_list=substr($search_input_list,0,-2);
        $search_input_list=" AND ( $search_input_list ) ";
            
        $staff_id_list=explode(',',$staff_id_ref);
        $search_staff_list='';
         foreach($staff_id_list as $stid){
             $stid=trim($stid);
             if($stid){
                $search_staff_list.= ' A.staff_id="'.$stid.'" OR'; 
             }
         }   
        if($search_staff_list)  
        $search_input_list.=" AND ( ".substr($search_staff_list,0,-2)." ) ";
  
      $sql_cat='SELECT * FROM basic_setup_payroll_tb WHERE del=1 order by payroll_type ASC';
      $result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
      $ptarray=array(); 
      while(($rows_cat = mysqli_fetch_array($result_cat)) !=false)
      {
           $id_1=$rows_cat['id']; 
           $ptarray[$id_1]['id']=$rows_cat['id'];
           $ptarray[$id_1]['day_count']=$rows_cat['day_count'];

      }
            
      $sql_section='SELECT A.id, A.name, B.id, B.name FROM  staff_desg_master AS A INNER JOIN staff_dept_master AS B ON A.d_id=B.id WHERE A.del=1 AND B.del=1';
      $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
      while(($row_section=mysqli_fetch_array($result_section))!=false)
      {
          $c_id=$row_section[0];
          $de_name=$row_section[1]; 
          $dp_name=$row_section[3]; 
          
          $designation_array[$c_id]=stripslashes($de_name).(trim(strtolower($dp_name))!=trim(strtolower($de_name))?' - '.stripslashes($dp_name):'');
      }
            

        $staff_order=getstaffOrder();
        $staff_order_str="";
        if($staff_order)
        $staff_order_str=" ORDER BY FIELD(A.id, $staff_order)";

         $sql_sub="Select  A.id, A.staff_id, A.staff_name, A.staff_initial, A.staff_title, A.att_category,   B.designation,  B.a_llp from staff_profile_tb AS A  INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id where A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date>'$payroll_month_ref') AND B.a_llp=0 AND B.del=1 AND  B.payroll_month = '$payroll_month_ref' $search_input_list $staff_order_str ";

         $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
  

        $result_found_count=0;
        while(($row_section=mysqli_fetch_array($result_sub))!=false)
        {
          $s_id=$row_section[0];
          $staff_id=$row_section[1];
          $staff_name=$row_section[2];
          $staff_initial=$row_section[3];
          $name_title=$row_section[4];
          $att_category=$row_section[5];
          $s_designation=$row_section[6];
          $total_llp=$row_section[7]; 
          if($ptarray[$att_category]['working_day']!='nwd' || (in_array($staff_id, $staff_id_list )==true && $staff_id_ref)){
              
          if(trim($name_title)) $name_title.='. ';
          $staff_name=$name_title.trim(strtoupper(strtolower($staff_name.' '.$staff_initial)));
          $staff_designation=$designation_array[$s_designation];
              
          $file_name='';
          $file_name1="files/staff_idcard/".strtoupper(strtolower($staff_id)).".png"; 
          if(file_exists($file_name1))
            $file_name='<img src="'.$file_name1.'" width="450" />';

          $s_name_length=strlen($staff_name);
          if($s_name_length<20)
          $staff_name_final="<span style='font-size:40px'>".$staff_name."</span>";
          else if($s_name_length<24)
          $staff_name_final="<span style='font-size:35px'>".$staff_name."</span>";
          else
          $staff_name_final="<span style='font-size:30px'>".$staff_name."</span>";
 
              
               
          echo '<div class="certificate_total"><img src="files/certificate/APDCH_AAADAR_Certificate3.jpg?v=1" alt="Certificate bg" height="1110" width="790"> 
             <div class="photo">
              <table width="100%" height="100%" cellspacing="0" cellpadding="0" border="0">
                <tbody><tr> 
                  <td valign="bottom" align="center">'.$file_name.'</td>
                </tr>
              </tbody></table>
              </div> 
              <div class="content">
                <table width="100%" height="100%" cellspacing="0" cellpadding="0" border="0" align="center">
                  <tbody><tr>
                        <td valign="middle" height="62" align="left">
                            <p class="staff_desig2">This is to certify that</p>
                            <p class="staff_name2"> '.$staff_name_final.'</p>
                            <p class="staff_desig2">had completed Standard Dental Implant Competancy Programme</p>
                            <p class="staff_desig2">(10 months) at Adhiparasakthi Academy of Advanced Dentistry & Research</p>
                            <p class="staff_desig2">A  Unit Of Adhiparasakthi Dental College And Hospital, Melmaruvathur, Tamilnadu, India</p> </td>
                  </tr>
                </tbody></table>
              </div>
            </div>';
              
          $result_found_count++;    
          }
             
        }
        
        }

      }
        ?>


    </div>
    
    <div class="col-sm-8">
        <?PHP    if($_POST['Submit']=='Generate'){ echo '<p class="text-danger">Search results : '.($result_found_count+0).' found...</p>
           '.($result_found_count>0?' <p>
             Certificate generated successfully. Press "Print" button for preview or print.
             <br><br><small style="color:#999;">
For Printing: Use Firefox Browser<br>
Orientation: Portrait<br>
Scale: 100%<br> 
Uncheck : Shrink to fit page width<br>
Checked: Print Background<br>
Margin, header & Footer: 0 & Blank</small>
 
             </p>':""); } ?>
  </div>
    

    </div>
 <?PHP 
 } ?>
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
    <textarea id="cert_style_id" style="display:none;"><?PHP  $style_txt="<link href='css/att_certificate.css?v=1' rel='stylesheet' type='text/css' />"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
    
   <?PHP 
    echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down']; ?>
   <script>

   $(function(){
     $('#search_category').change(function(){}).multipleSelect({

          });
   });


   </script>

  </body>
</html>
