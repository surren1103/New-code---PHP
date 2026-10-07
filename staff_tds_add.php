<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/payroll_period_lib.php');   // resignation eligibility by payroll period
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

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
     $t_tds_amount=$_POST['tds_amount'];

     $t_payroll_month=addslashes($t_payroll_month);
     if($t_payroll_month)
     {

     for($i=0;$i<sizeof($t_staff_id);$i++)
     {
          $t_staff_id[$i]=addslashes($t_staff_id[$i]);
          $t_tds_amount[$i]=addslashes($t_tds_amount[$i]);
          $t_tds_id[$i]=addslashes($t_tds_id[$i]);
          if($t_tds_id[$i]=='' && trim($t_tds_amount[$i]))
          {
          $sql_query="INSERT INTO salary_tds( salary_month, staff_id , tds_amount ,  created_dt, created_ip, created_by) VALUES ('$t_payroll_month', '$t_staff_id[$i]', '$t_tds_amount[$i]', '$a_user_dt', '$a_user_ip', '$a_username') ";
          $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
          }
          else if($t_tds_id[$i])
          {
          $sql_query='UPDATE salary_tds SET
          salary_month= "'.$t_payroll_month.'",
          staff_id = "'.$t_staff_id[$i].'",
          tds_amount = "'.$t_tds_amount[$i].'",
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
      $result_pcal=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM  staff_payroll_log WHERE del=1 AND payroll_month="'.$month_start_date.'" AND payroll_complete=1 AND payroll_type="Salary"'));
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
          <select name="search_category" id="search_category"  class="form-control"  required onchange="callClear()" >
               <option value="">-Select Category-</option>
          <?PHP
          $search_category_ref='';
          $sql_student="Select DISTINCT(B.id),B.category_name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1 AND ".cis_resign_eligible_sql($tmp_pmonth_ref)['eligible']." AND B.category='Category'  ORDER BY B.category_order ASC";
          $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
          while(($rows_student=mysqli_fetch_array($result_student))!=false)
          {
          $class_course_id=$rows_student[0];
          $class_course_ref=$rows_student[1];

          if($class_course_id==$search_category){
          $search_category_ref=$class_course_id;
          echo "<option value='".$class_course_id."' selected>".$class_course_ref."</option>";
          }
          else
          echo "<option value='".$class_course_id."' >".$class_course_ref."</option>";
          }

       ?>
       </select>

        </div>
      </div>


      <div class="form-group " id="generate_btn"  >
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-3">
        <button type="submit" name="Submit" value="Generate" class="btn btn-info">Go</button> </div>
      </div>
<?PHP if($payroll_month_ref && $search_category_ref){
    echo '<input name="salary_month" type="hidden" value="'.$payroll_month_ref.'" />';
 ?>

     <div class="form-group " id="f_content">
     <div class="col-sm-6">
    <table class="table table-bordered">
    <thead><tr>
         <th width="10%">#</th>
         <th width="30%">Staff ID</th>
         <th width="40%">Name</th>
         <th width="20%">Amount</th>
    </tr></thead><tbody>
     <?PHP
     $staff_order=getstaffOrder();
     $staff_order_str="";
     if($staff_order)
     $staff_order_str=" ORDER BY FIELD(id, $staff_order)";

      $sql_cat='SELECT * FROM basic_setup_payroll_tb WHERE del=1 order by payroll_type ASC';
      $result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
      $payroll_type_array=array();
      while(($rows_cat = mysqli_fetch_array($result_cat)) != false)
      {
           $id_1=$rows_cat['id'];
           $tds_limit=$rows_cat['tds_limit'];
           $payroll_type_array[$id_1]=$tds_limit;
      }

     $sql="SELECT * FROM staff_profile_tb WHERE del=1 AND job_category='$search_category_ref' AND ".cis_resign_eligible_sql($payroll_month_ref, 'staff_profile_tb')['eligible']." $staff_order_str ";
     $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
     $counter=0;
     while(($rows=mysqli_fetch_array($result))!=false)
     {
         $s_id = $rows['id'];
         $staff_id=$rows['staff_id'];
         $name_title=$rows['staff_title'];
         $staff_name=$rows['staff_name'];
         $staff_initial=$rows['staff_initial'];
         $att_category=$rows['att_category'];

         $sql_sal=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT total_amount FROM  salary_tb WHERE del=1 AND staff_id="'.$s_id.'" AND from_date<="'.$payroll_month_ref.'" AND (to_date>="'.$payroll_month_ref.'" OR to_date="0000-00-00") ORDER BY from_date DESC'));
         $salary_amount=$sql_sal[0];
         if($payroll_type_array[$att_category]<=$salary_amount)
         {
         if(trim($name_title))
         $name_title.='. ';
         $staff_name=$name_title.trim($staff_name.' '.$staff_initial);

         $sql_rent=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  salary_tds WHERE del=1 AND staff_id="'.$s_id.'" AND salary_month="'.$payroll_month_ref.'" ');
         $rows_rent=mysqli_fetch_array($sql_rent);
         $tds_id = $rows_rent['id'];
         $tds_amount = $rows_rent['tds_amount'];

    echo '<tr>
    <td>'.(++$counter).'</td>
    <td>'.$staff_id.'</td>
    <td>'.$staff_name.'</td>
    <td>
    <input name="staff_id[]" type="hidden" value="'.$s_id.'" />
    <input name="tds_id[]" type="hidden" value="'.$tds_id.'" />
    <input name="tds_amount[]" type="text" class="form-control" id="tds_amount[]"  value="'.$tds_amount.'" onkeyup="validateamount(this)" autocomplete="off"/></td>
    </tr>';
    }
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
