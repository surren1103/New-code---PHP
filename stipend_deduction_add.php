<?PHP 
session_start();
if(empty($_SESSION['empusername_login'])){
header("location:logout");
exit;   // stop here: without exit the script went on and returned the page with its data to requests without a session
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST'){

     /*** F5 ****/
       $form_reset=$_POST['form_reset'];
       if($_SESSION['check_form_submit']!=$form_reset)
       {
       $_SESSION['check_form_submit']=$form_reset;
     /*** F5 ****/
       if($_POST['Submit']=='Submit')
       {


     $t_payroll_month=$_POST['salary_month'];
     $t_staff_id=$_POST['staff_id'];
     $t_tds_id=$_POST['tds_id'];
     $t_d_amount=$_POST['d_amount'];
     $t_d_reason=$_POST['d_reason'];

     $t_payroll_month=addslashes($t_payroll_month);
     if($t_payroll_month)
     {

     for($i=0;$i<sizeof($t_staff_id);$i++)
     {
          $t_staff_id[$i]=addslashes($t_staff_id[$i]);
          $t_d_amount[$i]=addslashes($t_d_amount[$i]);
          $t_d_reason[$i]=addslashes($t_d_reason[$i]);
          $t_tds_id[$i]=addslashes($t_tds_id[$i]);
          if($t_tds_id[$i]=='' && trim($t_d_amount[$i]))
          {
          $sql_query="INSERT INTO stipend_deductions( salary_month, staff_id , d_amount, d_reason, created_dt, created_ip, created_by) VALUES ('$t_payroll_month', '$t_staff_id[$i]', '$t_d_amount[$i]', '$t_d_reason[$i]', '$a_user_dt', '$a_user_ip', '$a_username') ";
          $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
          }
          else if($t_tds_id[$i])
          {
          $sql_query='UPDATE stipend_deductions SET
          salary_month= "'.$t_payroll_month.'",
          staff_id = "'.$t_staff_id[$i].'",
          d_amount = "'.$t_d_amount[$i].'",
          d_reason = "'.$t_d_reason[$i].'",
          del= "1",
          updated_by= "'.$a_username.'",
          updated_ip= "'.$a_user_ip.'",
          updated_dt = "'.$a_user_dt.'"
          where id ="'.$t_tds_id[$i].'"';
          $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
          }
     }

          $search_category=$_POST['search_category'];
          $payroll_month=$_POST['payroll_month'];
     if($result)
     {
     $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
     ///////////////Update Log////////////////
     $log_object=array($url_ref,'Update','Successful',$search_category.'__'.$payroll_month,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
     insert_log($log_object);
     }
     else
     {
     $report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
     ///////////////Update Log////////////////
     $log_object=array($url_ref,'Update','Unsuccessful',$search_category.'__'.$payroll_month,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
     insert_log($log_object);
     }


     }
     }

     }//f5




          $search_category=$_POST['search_category'];
          $payroll_month=$_POST['payroll_month'];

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
	<?PHP   echo $basic_style_details_array['basic']; ?>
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

      <section class="panel">
      <div class="panel-body">
<div class="form">

  <div class="form-group ">
    <label  class="control-label col-sm-2"> Month </label>
    <div class="col-sm-3">
     <select name="payroll_month" id="payroll_month"  class="form-control" required onchange="callClear()"  >
       <option value="">-Select Month-</option>
     <?PHP
     $payroll_month_ref='';
     $tmp_pmonth_ref='';
     $pFrom=strtotime(date('Y-m').'-01');
     $pTo=strtotime(ATT_MONTH_FROM); 
     $pCurrent=date('Y-m-d',$pFrom);
    
     
     for($m=$pFrom;$m>=$pTo;$m=strtotime(date('Y-m-d',strtotime($pCurrent.' -1 month'))))
     {
      $pCurrent=date('Y-m-d',$m); 
      $year_list_1=date('Y',$m);
      $month_list_1=date('m',$m);
      $month_start_date=$pCurrent;  
      $pmonth_start_date=date('Y-m-d',strtotime($month_start_date));
      $generated_color=''; 
      $result_pcal=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM  stipend_payroll_log WHERE del=1 AND payroll_month="'.$month_start_date.'" AND payroll_complete=1 '));
      if($result_pcal==0)
      {
      if(ATT_MONTH_SHOW=='1')
           $mlabel=date('F Y',strtotime($month_start_date));
      else
      {
           $mlabel=date('F',strtotime($month_start_date."-1 month")).' - '.date('F Y',strtotime($month_start_date));
           if(date('m',strtotime($month_start_date))=='01')
           $mlabel=date('M y',strtotime($month_start_date."-1 month")).' - '.date('F Y',strtotime($month_start_date));
      }
      if($payroll_month==$month_list_1.'-'.$year_list_1)
      {
        $payroll_month_ref=date('Y-m-d',strtotime($month_start_date));
        echo '<option value = "'.$month_list_1.'-'.$year_list_1.'" '.$generated_color.' selected="selected" title="'.$payroll_month_ref.'">'.$mlabel.'</option>';
      }
      else
      echo '<option value = "'.$month_list_1.'-'.$year_list_1.'" '.$generated_color.'  >'.$mlabel.'</option>';
      if($tmp_pmonth_ref=='')$tmp_pmonth_ref=date('Y-m-d',strtotime($month_start_date));
      }

      }
      ?>
     </select>


  </div>
  </div>



       <div class="form-group ">
        <label  class="control-label col-sm-2">
        Category
        </label>
        <div class="col-sm-3">
          <select name="search_category" id="search_category"  class="form-control"  required>
              <option value="">--Select Category--</option>
          <?PHP
          
          
          $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
        $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
        $row_c_academic=mysqli_fetch_array($result_c_academic);
        $academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
        $academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
        $academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year']; 
        
        $ug_ac_year=$row_c_academic['ug_academic_year'];;
        $pg_ac_year=$row_c_academic['pg_academic_year'];
        
        echo '<optgroup label="UG '.$academic_year_array['U.G']['regular'].'" >';
        $ug_option="ug_5_".$ug_ac_year;
        $selected="";
        if($ug_option==$search_category)
        {
           $selected="selected";
        }
         echo '<option value="'.$ug_option.'" '.$selected.'>CRRI</option>';    
        echo '</optgroup>';
        
        $pg_options_array=array("I Year-PG"=>"pg_1_$pg_ac_year","II Year-PG"=>"pg_2_$pg_ac_year","III Year-PG"=>"pg_3_$pg_ac_year");
        
        echo '<optgroup label="PG '.$academic_year_array['P.G']['regular'].'" >';
        foreach($pg_options_array as $pgy=>$pgv)
        {
           $selected="";
            if($pgv==$search_category)
            {
               $selected="selected";
            } 
            echo '<option value="'.$pgv.'" '.$selected.'>'.$pgy.'</option>';
        }
        
        // <option value="pg_2_'.$pg_ac_year.'" >II Year-PG</option>
        // <option value="pg_3_'.$pg_ac_year.'" >III Year-PG</option>
        echo '</optgroup>';
        
          
          $generated_cat_list='';
        //   $sql_student="Select DISTINCT(B.id),B.category_name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1 AND (A.releaving_date > '$payroll_month_ref' OR A.releaving_date='0000-00-00') AND B.category='Category'  ORDER BY B.category_order ASC";
        //   $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
        //   while(($rows_student=mysqli_fetch_array($result_student))!=false)
        //   {
        //   $class_course_id=$rows_student[0];
        //   $class_course_ref=$rows_student[1];


        //   if(mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM  staff_payroll_log WHERE del=1 AND payroll_month="'.$payroll_month_ref.'" AND payroll_type="'.$class_course_id.'"'))>0)
        //   $generated_cat_list.=" value=='$class_course_id' ||";

        //   if(in_array($class_course_id,$search_category)==true)
        //   echo "<option value='".$class_course_id."' selected>".$class_course_ref."</option>";
        //   else
        //   echo "<option value='".$class_course_id."' >".$class_course_ref."</option>";
        //   }

       ?>
       </select>




        </div>
      </div>

      <div class="form-group " id="generate_btn"  >
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-3">
        <button type="submit" name="Submit" value="Generate" class="btn btn-info">Go</button> </div>
      </div>
<?PHP if($payroll_month_ref && $search_category){
    echo '<input name="salary_month" type="hidden" value="'.$payroll_month_ref.'" />';
 ?>

     <div class="form-group " id="f_content">
     <div class="col-sm-6">
    <table class="table table-bordered">
    <thead><tr>
         <th width="10%">#</th>
         <th width="15%">Register No.</th>
         <th width="30%">Student Name</th>
         <th width="15%">Amount</th>
         <th width="30%">Reason</th>
    </tr></thead><tbody>
     <?PHP
     
     
     $course_details=explode('_',$search_category);
      
      $course_name=$course_details[0];
      $current_year=$course_details[1];
      $course_acyear=$course_details[2];
      
     
      if($course_name=='ug')
      {
          $course_id_res=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT id FROM `basic_setup_course_tb` WHERE course_name='U.G' AND del=1"));
          $course_id=$course_id_res[0];
          
          $sql_sub='SELECT A.register_no,B.id, B.student_title, B.student_name, B.student_initial FROM student_academic_tb AS A INNER JOIN student_profile_tb AS B ON A.register_no=B.register_no WHERE A.del=1 AND B.del=1 AND A.course_id="'.$course_id.'" AND A.academic_year="'.$course_acyear.'"  AND A.current_year="'.$current_year.'" AND (B.releaving_date="0000-00-00" OR B.releaving_date>"'.$payroll_month_ref.'")  ORDER BY A.academic_year DESC, A.register_no ASC';
         
      }
      
      if($course_name=='pg')
      {
          
          $course_id_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT id FROM `basic_setup_course_tb` WHERE course_name='P.G' AND del=1");
          
          $course_id_str='';
          while(($course_id_res=mysqli_fetch_array($course_id_sel))!=false)
          {
              $course_id=$course_id_res[0];
              
              $course_id_str.=' A.course_id="'.$course_id.'" OR ';
          }
          
          if($course_id_str)
          {
              $course_id_str=' AND ('.substr($course_id_str,0,-3).')';
          }
          
          
          $sql_sub='SELECT  A.register_no,B.id, B.student_title, B.student_name, B.student_initial FROM student_academic_tb AS A INNER JOIN student_profile_tb AS B ON A.register_no=B.register_no WHERE A.del=1 AND B.del=1 AND A.academic_year="'.$course_acyear.'"  AND A.current_year="'.$current_year.'"  '.$course_id_str.' AND (B.releaving_date="0000-00-00" OR B.releaving_date>"'.$payroll_month_ref.'") ORDER BY A.academic_year DESC, A.register_no ASC';
      }


     $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
     $counter=0;
     while(($rows=mysqli_fetch_array($result))!=false)
     {
         $s_id = $rows[1];
         $staff_id=$rows[0];
         $name_title=$rows[2];
         $staff_name=$rows[3];
         $staff_initial=$rows[4];
         


         if(trim($name_title))
         $name_title.='. ';
         $staff_name=$name_title.trim($staff_name.' '.$staff_initial);

         $sql_rent=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  stipend_deductions WHERE del=1 AND staff_id="'.$s_id.'" AND salary_month="'.$payroll_month_ref.'" ');
         $rows_rent=mysqli_fetch_array($sql_rent);
         $tds_id = $rows_rent['id'];
         $d_amount = $rows_rent['d_amount'];
         $d_reason = $rows_rent['d_reason'];
         $d_reason = stripslashes($d_reason);

    echo '<tr>
    <td>'.(++$counter).'</td>
    <td>'.$staff_id.'</td>
    <td>'.$staff_name.'</td>
    <td>
    <input name="staff_id[]" type="hidden" value="'.$s_id.'" />
    <input name="tds_id[]" type="hidden" value="'.$tds_id.'" />
    <input name="d_amount[]" type="text" class="form-control" id="d_amount[]"  value="'.$d_amount.'" onkeyup="validateamount(this)" autocomplete="off"/></td>
    <td><input name="d_reason[]" type="text" class="form-control" id="d_reason[]"  value="'.$d_reason.'" autocomplete="off"/></td>
    </tr>';
    }
    ?>
    </tbody></table>
    </div>
    </div>

    <div class="form-group"  id="f_status">
    <div class="col-sm-offset-2 col-sm-10">
     <?PHP   if($counter>0) { ?>
     <button class="btn btn-danger  btn-lg" name="Submit" type="submit" value="Submit">Update</button>
    <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
    <?PHP } ?>
      </div>
    </div>

 <?PHP
 }
 else {
      ?>
 <div  id="f_content"></div>
 <div  id="f_status"></div>
      <?PHP
 } ?>


  <?PHP   echo $report ?>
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
   <?PHP 
    echo $basic_js_details_array['basic']; ?>
    <script>
    function callClear()
    {
         $("#f_content").html('');
         $("#f_status").html('');
         $("#f_content").css('display','none');
         $("#f_status").css('display','none');
    }
    </script>

  </body>
</html>
