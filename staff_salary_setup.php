<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/payroll_statutory_lib.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
  if($_POST['delete']=='Confirm')
  {
  $confirm=$_POST['confirm'];
  $st_id=$_POST['st_id'];
  $sql_query='UPDATE salary_tb SET
  	del= "0",
  	updated_dt= "'.$a_user_dt.'",
  	updated_ip= "'.$a_user_ip.'",
  	updated_by= "'.$a_username.'"
  	where id="'.$confirm.'" AND staff_id = "'.$st_id.'" ';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  if($result)
  {
  $report='<div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are deleted...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref, 'Delete', 'Successful', $st_id.' - '.$confirm, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
  insert_log($log_object);
  }
  else
  {
  $report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Delete', 'Unsuccessful', $st_id.' - '.$confirm, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
  insert_log($log_object);
  }
  }
  else if($_POST['Submit']=='Update')
  {

    $st_id=$_POST['st_id'];
    $g_id=$_POST['g_id'];
    $from_date=$_POST['from_date'];
    $to_date=$_POST['to_date'];

    $basic_pay=$_POST['basic_pay'];
    $basic_margin=$_POST['basic_margin'];
    $d_allowance=$_POST['d_allowance'];
    $spl_allowance=$_POST['spl_allowance'] ?? null;   // Special Allowance (database_updates/005); only present when the column exists
    $hra_allowance=$_POST['hra_allowance'];
    $m_allowance=$_POST['m_allowance'];
    $c_allowance=$_POST['c_allowance'];
    $total_amount=$_POST['total_amount'];
    $pf_calculation=$_POST['pf_calculation'];
    $esi_calculation=$_POST['esi_calculation'];


    $b_ac_no=$_POST['b_ac_no'];
    $b_ac_name=$_POST['b_ac_name'];
    $b_name=$_POST['b_name'];
    $b_branch=$_POST['b_branch'];
    $b_ifsc=$_POST['b_ifsc'];
    $pan_no=$_POST['pan_no'];
    $pfa_no=$_POST['pfa_no'];
    $pf_uan=$_POST['pf_uan'];  
    $esi_no=$_POST['esi_no'];


    $b_ac_no=addslashes($b_ac_no);
    $b_ac_name=addslashes($b_ac_name);
    $b_name=addslashes($b_name);
    $b_branch=addslashes($b_branch);
    $b_ifsc=addslashes($b_ifsc);
    $pan_no=addslashes($pan_no);
    $pfa_no=addslashes($pfa_no);
    $pf_uan=addslashes($pf_uan); 
    $esi_no=addslashes($esi_no);  
     



    if($st_id){

         $update_query="UPDATE staff_profile_tb SET
         b_ac_no ='".$b_ac_no."',
         b_ac_name ='".$b_ac_name."',
         b_name ='".$b_name."',
         b_branch ='".$b_branch."',
         b_ifsc ='".$b_ifsc."',
         pan_no='".$pan_no."',
         pf_ac_no='".$pfa_no."',
         pf_uan='".$pf_uan."',
         esi_no='".$esi_no."', 
         updated_dt='".$a_user_dt."',
         updated_ip='".$a_user_ip."',
         updated_by='".$a_username."'
         WHERE id='".$st_id."'"; 
         $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $update_query);

    for($i=0;$i<sizeof($from_date);$i++)
    {

      $from_date_ref='';
      if($from_date[$i])
      $from_date_ref=date('Y-m-d',strtotime('01-'.$from_date[$i]));
      $to_date_ref='';
      if($to_date[$i])
      $to_date_ref=date('Y-m-d',strtotime('01-'.$to_date[$i]));

      $basic_pay_ref=addslashes($basic_pay[$i]);
      $basic_margin_ref=addslashes($basic_margin[$i]);
      $d_allowance_ref=addslashes($d_allowance[$i]);
      $hra_allowance_ref=addslashes($hra_allowance[$i]);
      $m_allowance_ref=addslashes($m_allowance[$i]);
      $c_allowance_ref=addslashes($c_allowance[$i]);
      $total_amount_ref=addslashes($total_amount[$i]);
      $pf_calculation_ref=addslashes($pf_calculation[$i]);
      $esi_calculation_ref=addslashes($esi_calculation[$i]);
      $g_id_ref=addslashes($g_id[$i]);



        if($g_id_ref=='')
        {
          $sql="INSERT INTO salary_tb( staff_id, from_date, to_date, basic_pay, basic_margin, d_allowance, hra_allowance, m_allowance, c_allowance, total_amount, pf_calculation, esi_calculation, created_dt, created_ip, created_by) VALUES ('$st_id', '$from_date_ref', '$to_date_ref', '$basic_pay_ref', '$basic_margin_ref', '$d_allowance_ref', '$hra_allowance_ref', '$m_allowance_ref', '$c_allowance_ref', '$total_amount_ref', '$pf_calculation_ref', '$esi_calculation_ref', '$a_user_dt', '$a_user_ip', '$a_username')";
           $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
        }
        else if(is_numeric($g_id_ref))
        {
          $sql = 'UPDATE salary_tb SET
        	staff_id= "'.$st_id.'",
        	from_date= "'.$from_date_ref.'",
        	to_date= "'.$to_date_ref.'",
        	basic_pay= "'.$basic_pay_ref.'",
        	basic_margin= "'.$basic_margin_ref.'",
        	d_allowance= "'.$d_allowance_ref.'",
          hra_allowance= "'.$hra_allowance_ref.'",
        	m_allowance= "'.$m_allowance_ref.'",
        	c_allowance= "'.$c_allowance_ref.'",
        	total_amount= "'.$total_amount_ref.'",
        	pf_calculation= "'.$pf_calculation_ref.'",
        	esi_calculation= "'.$esi_calculation_ref.'",
        	del="1",
        	updated_dt= "'.$a_user_dt.'",
        	updated_ip= "'.$a_user_ip.'",
        	updated_by= "'.$a_username.'"
        	where id = "'.$g_id_ref.'"';
        $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
        }
        // Special Allowance is written on its own so this page still works before database_updates/005 has been applied.
        if($result && is_array($spl_allowance) && cis_spl_columns_exist()['salary'])
        {
          $spl_row_id=($g_id_ref=='') ? mysqli_insert_id($GLOBALS["__CIS_MYSQLI"]) : (is_numeric($g_id_ref) ? (int)$g_id_ref : 0);
          $spl_ref=addslashes(trim((string)($spl_allowance[$i] ?? '')));
          if($spl_row_id>0)
          mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE salary_tb SET spl_allowance="'.($spl_ref===''?'0':$spl_ref).'" WHERE id="'.$spl_row_id.'"');
        }

    }
  }


  if($result)
  {

  ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful',$st_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
  }
  else
  {

   ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Unsuccessful',$st_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Please try again...</div>';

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


?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>
     <style>
     .dtime {
          padding: 5px 3px !important;
          width: 57px;
     }
     .calendar {
          padding: 5px !important;
          width: 90px;
          cursor:pointer !important;
     }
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
      <div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
      <div class="modal-dialog">
      <div class="modal-content">
      <div class="modal-header">
      <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
      <h4 class="modal-title">Confirm</h4>
      </div>
      <div class="modal-body">

      Are you sure to delete...

      </div>
      <div class="modal-footer">
      <button data-dismiss="modal" class="btn btn-default" type="button">Close</button>
      <input type="hidden" id="confirm" name="confirm" value=""/>
      <button class="btn btn-warning" type="submit" value="Confirm" name="delete" >Confirm</button>
      </div>
      </div>
      </div>
      </div>

    <div class="col-sm-3">
      <?PHP
        $search_by_ref=$_POST['search_by'];
        $c1=$c2=$c3='';

        if($search_by_ref=='category')
        $c3='checked';
        else if($search_by_ref=='staff_id')
        $c2='checked';
        else
        $c1='checked';


        $hide_1=$hide_2=' style="display:none;" ';
        if($search_by_ref=='category')
        $hide_2='';
        else
        $hide_1='';
      ?>
      <section class="panel">
      <header class="panel-heading">
      Filter
      </header>
      <div class="col-sm-12">
      <div class="form">
      <div class="form-group ">
      <label  class="control-label col-sm-12">
      Search By
      </label>
      <div class="col-sm-12">
        <label>    <input name="search_by" type="radio" value="name" <?PHP echo $c1 ?>  onclick="callSearchOption()"/>
           Name</label>
        <label>  <input name="search_by" type="radio" value="staff_id" <?PHP echo $c2 ?>  onclick="callSearchOption()"/>
           Staff ID </label>
        <label>  <input name="search_by" type="radio" value="category" <?PHP echo $c3 ?> onclick="callSearchOption()"/>
            Category </label>
      </div>
      </div>
      <div class="form-group ">
       <div class="col-xs-10" id="rollno_search" <?PHP echo $hide_1 ?>><input name="search_input" type="text" class="form-control" id="search_input"  value="<?PHP echo $_POST['search_input']; ?>" /></div> <div class="col-xs-10" id="category_search" <?PHP echo $hide_2 ?>><select name="search_category" id="search_category" class="form-control" >
       <option value="">--Select--</option> <?PHP
       $sql_c_academic="Select DISTINCT(B.id),B.category_name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1 AND (A.releaving_date > DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.category='Category' ORDER BY A.job_category ASC ";
       $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
       while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
       {
         $ct_id=$row_c_academic[0];
         $category_name=$row_c_academic[1];
         if(($ct_id==$_POST['search_category']))
         echo '<option value="'.$ct_id.'"  selected>'.$category_name.'</option>';
         else
         echo '<option value="'.$ct_id.'"  >'.$category_name.'</option>';
       }
       ?>
        </select></div>      <div class="col-xs-2"><input name="Submit" type="button" class="btn btn-info btn-sm pull-right" value="Go" onclick="callstaffDetails()"  /> </div> </div>




      <div class="form-group" id="sResult_pane">
      <?PHP
      $final_search_result=array();
        $search_opt=0;
          $st_id=$_POST['st_id'];
        if($_SERVER['REQUEST_METHOD']=='POST')
        {
          $search_string=$_POST['search_input'];
          if($search_by_ref=='category')
          {
            $search_opt=3;
            $search_string=$_POST['search_category'];
          }
          else if($search_by_ref=='staff_id')
            $search_opt=2;
          else
            $search_opt=1;
          if($search_string && $search_opt)
          {
            include_once("staff_salary_setup_more.php");
            $temp_result=searchByStaffId($search_string, $search_opt,  $st_id);
            $final_search_result=explode('^^^^^',$temp_result);
          }
          else
            $search_opt=0;
          echo $final_search_result[0];
        }
       if($search_opt==0){
            $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) ORDER BY staff_name ASC, staff_initial ASC LIMIT 0,50";
            $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
            while(($row_section=mysqli_fetch_array($result_sub))!=false)
              {
                  $s_id=$row_section['id'];
            			$staff_id=$row_section['staff_id'];
            			$staff_title=$row_section['staff_title'];
            			$staff_name=$row_section['staff_name'];
            			$staff_initial=$row_section['staff_initial'];

          				if($staff_title)$staff_title.='. ';
            			$staff_name=stripslashes(trim($staff_title.$staff_name.' '.$staff_initial));
                  $st_color='';
                  $st_class='';
            			if($st_id==$s_id)
            			{
                  include_once("staff_salary_setup_more.php");
            			$final_search_result[1]=staff_profile_details($s_id);
                  $st_color=' style="color:#7AB12C;"';
            			}
                  else {
                    $row_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM salary_tb  WHERE del=1 AND staff_id='$s_id' AND (to_date>=DATE(NOW()) OR to_date='0000-00-00')"));
                    if($row_count==0){
                    $st_color=' style="color:#ff0000;"';
                    $st_class=' pending';
                    }
                  }

            			echo '<button type="button" onclick="getStaff(\''.$s_id.'\')" id="st_'.$s_id.'" class="btn_result'.$st_class.'" '.$st_color.'>'.$staff_id.' - '.$staff_name.'</button>';
              }
        }
      ?>
      </div>

      </div>
      </div>
      </section>
    </div>
      <div class="col-sm-9" id="form_details_pane">
    <?PHP   if($final_search_result[1])echo $final_search_result[1];
    echo $report; ?>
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
   <script src="staff_salary_setup.js?v=2" type="text/javascript"></script>
 <?PHP if($final_search_result[1]) echo '<script>$(document).ready(function() { callDatepicker() });</script>'; ?>
  </body>
</html>
