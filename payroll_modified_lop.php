<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/payroll_period_lib.php');   // resignation eligibility by payroll period
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

//if(strtolower($a_username)!='ramesh' && strtolower($a_username)!='igrapix' )
//header("location:payroll_dashboard.php");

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
     $t_pay_id=$_POST['pay_id'];
     $t_f_llp=$_POST['f_llp'];
     $t_t_llp=$_POST['t_llp'];
      
    
    
    
     $u_flag=0;
     $t_payroll_month=addslashes($t_payroll_month);
     if($t_payroll_month)
     {

     for($i=0;$i<sizeof($t_staff_id);$i++)
     {
          $t_staff_id[$i]=addslashes($t_staff_id[$i]); 
          $t_f_llp[$i]=addslashes($t_f_llp[$i]);
          $t_t_llp[$i]=addslashes($t_t_llp[$i]);
          $t_pay_id[$i]=addslashes($t_pay_id[$i]);
           if($t_pay_id[$i] && $t_staff_id[$i] && $t_t_llp[$i]!=$t_f_llp[$i])
          {
          $sql_query='UPDATE staff_payroll_tb SET
          f_llp= "'.$t_f_llp[$i].'", 
          del= "1",
          updated_by= "'.$a_username.'",
          updated_ip= "'.$a_user_ip.'",
          updated_dt = "'.$a_user_dt.'"
          where id ="'.$t_pay_id[$i].'" AND  staff_id ="'.$t_staff_id[$i].'"';
          $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
          $u_flag++;
          }
     }

          $search_category=$_POST['search_category'];
          $payroll_month=$_POST['payroll_month'];
     if($result)
     {
     $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> '.$u_flag.' row(s) updated...</div>';
     ///////////////Update Log////////////////
     $log_object=array($url_ref,'Update','Successful',$search_category.'__'.$payroll_month,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
     insert_log($log_object);
     }
     else
     {
         if($u_flag==0)
         $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>0</strong> row updated...</div>';
         else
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

          $search_category=$_REQUEST['search_category'];
          $payroll_month=$_REQUEST['payroll_month'];
}


?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP    echo $basic_style_details_array['basic']; ?>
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
     <select name="payroll_month" id="payroll_month"  class="form-control" required onChange="callClear()"  >
       <option value="">-Select Month-</option>
     <?PHP 
     $payroll_month_ref='';
     $current_date=date('Y-m-d');
     for($i=1;$i<=3;$i++)
     {
     $tbl_name='punchtimedetails_'.date('Y',strtotime($current_date)).$i;
      $sql_month="SELECT DISTINCT(YEAR(p_date)), MONTH(p_date) FROM $tbl_name where  DATE(p_date)>='2026-05-01' ORDER BY p_date DESC";
     // $tbl_name='staff_payroll_tb';
      //$sql_month="SELECT DISTINCT(YEAR(payroll_month)), MONTH(payroll_month) FROM $tbl_name where  DATE(payroll_month)>='2026-05-01'  ORDER BY payroll_month DESC";
      $result_month=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_month);
      while(($row_month=mysqli_fetch_array($result_month))!=false)
      {
      $year_list_1=$row_month[0];
      $month_list_1=$row_month[1];
      $month_start_date=$year_list_1.'-'.$month_list_1.'-01';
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
      }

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
          <select name="search_category" id="search_category"  class="form-control"  required onChange="callClear()" >
               <option value="">-Select Category-</option>
          <?PHP 
          $search_category_ref='';
          $sql_student="Select DISTINCT(B.id),B.category_name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1 AND (A.releaving_date > DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.category='Category'  ORDER BY B.category_order ASC";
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
    <?PHP  if($payroll_month_ref && $search_category_ref){
        echo '<input name="salary_month" type="hidden" value="'.$payroll_month_ref.'" />';
     ?> 


<div class="form-group ">

    <div class="col-sm-6">

    </div>

    <div  class="col-sm-6">
    <ul class="pagination pagination-sm pull-right">
    <?PHP 

    $sql_section_region="Select  A.id   from staff_profile_tb AS A  INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id where A.del=1 AND ".cis_resign_eligible_sql($payroll_month_ref)['eligible']." AND A.job_category='$search_category_ref' AND B.del=1 AND  B.payroll_month = '$payroll_month_ref' AND (B.a_llp+0)>0";
    $total_pages=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region));
    $limit=150;
    $start=0;
    $page=$_REQUEST['page']; 
    $news_link_details='payroll_month='.$payroll_month.'&search_category='.$search_category_ref.'&';
    $pagenation_details=call_pagenation($total_pages,$url,$page,$news_link_details,$limit);
    if($pagenation_details[1])
    $start=$pagenation_details[1];

    if(($start+$limit)>$total_pages)
    $current_count=$total_pages;
    else
    $current_count=($start+$limit);
    if($total_pages>0)
    echo 'Showing '.($start+1).' to '.($current_count).' of '.$total_pages.' entries';
    else
    echo 'Showing 0 to 0 of 0 entries';
    ?>
    </ul>
    </div>
    </div>

     <div class="form-group " id="f_content">
     <div class="col-sm-6">
    <table class="table table-bordered">
    <thead><tr>
        <th height="30" width="30">S.No</th>
        <th width="50" nowrap>Staff ID</th>
        <th width="200">Staff Name</th>
        <th width="80">Department</th>
        <th width="80">Designation</th>
        <th width="40">T.D</th>
        <th width="40">W.D</th>
        <th width="40">LOP</th> 
        <th width="40">Modified LOP</th> 
    </tr></thead><tbody>
     <?PHP 
   // $staff_order=getStaffDOrder();
    $staff_order_str="";
    if($staff_order)
    $staff_order_str=" ORDER BY FIELD(A.id, $staff_order)";


  $sql_section='SELECT * FROM  staff_dept_master WHERE  del=1 ORDER BY d_order ASC';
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
      
    $sql="Select  A.id , A.staff_id, A.staff_name, A.staff_initial, A.staff_title, A.att_category, B.id, B.total_days, B.working_days, B.designation,B.a_llp, B.f_llp, B.join_releave from staff_profile_tb AS A  INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id where A.del=1 AND ".cis_resign_eligible_sql($payroll_month_ref)['eligible']." AND A.job_category='$search_category_ref' AND B.del=1 AND  B.payroll_month = '$payroll_month_ref'  AND (B.a_llp+0)>0 ".$staff_order_str." LIMIT ".$start.",".$limit; //, B.department,, B.p_remarks
    // echo $sql;
     $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
     $counter=0;
     $scount=$start;
     while(($row_section=mysqli_fetch_array($result))!=false)
     {
          $s_id=$row_section[0];
          $staff_id=$row_section[1];
          $staff_name=$row_section[2];
          $staff_initial=$row_section[3];
          $name_title=$row_section[4];
          $att_category=$row_section[5];
          $p_id=$row_section[6];
          $total_days=$row_section[7];
          $working_days=$row_section[8]; 
          $a_designation=$row_section[9];
          //$a_department=$row_section[10]; 
          $a_llp=$row_section[10];
          $f_llp=$row_section[11];
          $join_releave=$row_section[12];
          //$jr_remarks=$row_section[14];


         if(trim($name_title))
         $name_title.='. ';
         $staff_name=$name_title.trim($staff_name.' '.$staff_initial);
 
          $designation=$designation_array[$a_designation];
          $department=$department_array[$a_department];
        

    echo '<tr> 
    <td height="25">'.($counter+1).'</td>
    <td>'.$staff_id.'</td>
    <td nowrap>'.$staff_name.($jr_remarks?' <small style="color:#FF0000;">'.$jr_remarks.'</small>':'').'</td>
    <td>'.$department.'</td>
    <td>'.$designation.'</td>
    <td class="text-right">'.((float)$total_days-(float)$join_releave).'</td>
    <td class="text-right">'.$working_days.'</td>
    <td class="text-right">'.$a_llp.' </td>
    <td>
    <input name="staff_id['.$counter.']" type="hidden" value="'.$s_id.'" />
    <input name="pay_id['.$counter.']" type="hidden" value="'.$p_id.'" /> 
    <input name="t_llp['.$counter.']" type="hidden" value="'.$f_llp.'" /> 
    <input name="f_llp['.$counter.']" type="text" class="form-control"  value="'.$f_llp.'" autocomplete="off"/></td>
    </tr>';
   
$counter++;
    }
    ?>
    </tbody></table>
    </div>
    </div>

    <div class="form-group"  id="f_status">
    <div class="col-sm-offset-2 col-sm-10">
     <?PHP     if($counter>0) { ?>
     <button class="btn btn-danger  btn-lg" name="Submit" type="submit" value="Submit">Update</button>
    <input type="hidden" name="form_reset" value="<?PHP  echo date('His').rand(0000,1111);?>" />
    <?PHP  } ?>
      </div></div>
<div class="col-sm-12">
                 <div  class="text-center">
                  <?PHP  echo  $pagenation_details[0] ?>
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


  <?PHP    echo $report ?>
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
