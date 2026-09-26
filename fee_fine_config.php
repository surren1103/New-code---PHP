<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['Submit']=='Update')
  {
    $academic_year=$_POST['academic_year']; 
	
    $a_id=$_POST['a_id'];
    $a_course=$_POST['a_course'];
    $a_cyear=$_POST['a_cyear'];
    $a_batch=$_POST['a_batch'];
    $a_actype=$_POST['a_actype']; 
    $a_due_date=$_POST['a_due_date'];
    $a_fine_amount=$_POST['a_fine_amount'];
    $fine_type=$_POST['fine_type'];
	$a_ftype=$_POST['a_ftype'];
	
    $academic_year=addslashes($academic_year);
	$a_batch=addslashes($a_batch);
	$a_actype=addslashes($a_actype);
    if($academic_year)
    {
    for($i=0;$i<sizeof($a_course);$i++)
    {
    $a_id[$i]=addslashes($a_id[$i]);
    $a_course[$i]=addslashes($a_course[$i]);
    $a_cyear[$i]=addslashes($a_cyear[$i]); 
    $a_ftype[$i]=addslashes($a_ftype[$i]);
    $a_fine_amount[$i]=addslashes($a_fine_amount[$i]);
    $fine_type[$i]=addslashes($fine_type[$i]); 
	  
	if($a_due_date[$i])
    $a_due_date[$i]=date('Y-m-d',strtotime($a_due_date[$i])); 
	
 
    if($a_id[$i]=='')
    {
    if($a_fine_amount[$i]  && $a_due_date[$i])
    {
     $sql_update="INSERT INTO fee_fine_master (course_name, academic_year, academic_batch, academic_type, class_year, fee_type, fee_due_date, fee_fine_amount, fee_fine_type,  created_dt ,created_ip ,created_by ) VALUES ('$a_course[$i]', '$academic_year', '$a_batch', '$a_actype', '$a_cyear[$i]', '$a_ftype[$i]', '$a_due_date[$i]',  '$a_fine_amount[$i]', '$fine_type[$i]', '$a_user_dt', '$a_user_ip', '$a_username');";
     $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_update);
    }
    }
    else if($a_id[$i])
    {
       $sql_update="UPDATE fee_fine_master SET
      course_name='$a_course[$i]',
      academic_year='$academic_year',
      academic_batch='$a_batch', 
      academic_type='$a_actype', 
      class_year='$a_cyear[$i]', 
	  fee_type='$a_ftype[$i]', 
	  fee_due_date='$a_due_date[$i]',
	  fee_fine_amount='$a_fine_amount[$i]',
	  fee_fine_type='$fine_type[$i]', 
      updated_dt='$a_user_dt',
      updated_ip='$a_user_ip',
      updated_by='$a_username'
      WHERE id='$a_id[$i]'";
      $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_update);
    }

    }
    if($result)
      {
       ////////////Update Log///////////////
      $log_object=array($url_ref,'Update','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
      insert_log($log_object);
      $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are Updated...</div>';
      }else {
      ////////////Update Log///////////////
      $log_object=array($url_ref,'Update','Unsuccessful',$id,$a_user_dt,$a_user_ip,$a_user_os,$ad_username);
      insert_log($log_object);


      $report = "<div id='bottom_error_message'><p class='wrong'>Username Already Exist...</p></div>";
      	$report_top = "<p class='top_wrong'>Username Already Exist...</p>";

      }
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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>
	<style> .dorder{ width:50px; } </style>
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

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
 
  <div class="form-group ">
        <label  class="control-label col-sm-2">
        Academic Year
        </label>
        <div class="col-sm-2">
          <select name="academic_year_ref" id="academic_year_ref" class="form-control"  >
     <option value="">--Select Year--</option>
	 <?PHP
	 $final_academic_year=$_POST['academic_year_ref'];
     $f_academic_year=$f_academic_batch='';
     
	 $sql_sub="SELECT DISTINCT(admission_year) FROM fee_name_master  WHERE del=1 ORDER BY admission_year DESC";
      $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
	  if(mysqli_num_rows($result_sub)>0)
	  {
		 while(($row_sub=mysqli_fetch_array($result_sub))!=false)
         {
			 $academic_year=$row_sub[0];
			  
	  
			 if($final_academic_year==$academic_year.'___regular'){
                 $f_academic_year=$academic_year;
                 $f_academic_batch='regular';
				 echo '<option value="'.$academic_year.'___regular" selected>'.$academic_year.' (Regular)</option>';
             }
			else
				echo '<option value="'.$academic_year.'___regular">'.$academic_year.' (Regular)</option>'; 
	  
			 if($final_academic_year==$academic_year.'___additional'){
                 $f_academic_year=$academic_year;
                 $f_academic_batch='additional';
				echo '<option value="'.$academic_year.'___additional" selected>'.$academic_year.' (Additional)</option>';
             }
			else
				echo '<option value="'.$academic_year.'___additional">'.$academic_year.' (Additional)</option>'; 
		 }
	  }
	 ?>
	 </select>
	 </div>
	 </div>
	 
	<div class="form-group ">
		<label  class="control-label col-sm-2">
			Academic Type
		</label>
		<div class="col-sm-8">
			<?PHP 
				$a_actype_ref=$_POST['a_actype'];
				$c1=$c2=$c3='';
				if($a_actype_ref=='Break') $c3=' checked ';
				else if($a_actype_ref=='Additional') $c2=' checked ';
				else {  $c1=' checked '; $a_actype_ref='Regular';  }
			?> 
			<label> <input name="a_actype" type="radio" value="Regular" <?PHP echo $c1 ?> /> Regular </label> 
			<label> <input name="a_actype" type="radio" value="Additional" <?PHP echo $c2 ?>  /> Additional </label>
			<label> <input name="a_actype" type="radio" value="Break" <?PHP echo $c3 ?>  /> Break </label>  
		</div>
	</div>
	 
	<div class="form-group ">
	<label  class="control-label col-sm-2"> 
	</label>
	<div class="col-sm-8">
	<button class="btn btn-info" name="Go" type="submit" value="Go">Go</button>
	</div>
	</div>
		
		
	 
    <?PHP 
    if($f_academic_year && $f_academic_batch && $a_actype_ref)
    {
  
   
    $sql="SELECT * from fee_type_master WHERE del=1  ORDER BY fee_order ASC";
	$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
	while(($rows=mysqli_fetch_array($result))!=false)
	{
	$id=$rows['id'];
	$fee_id=$rows['fee_id'];
	$fee_type=$rows['fee_type'];
	$fee_order=$rows['fee_order'];
	$fee_type_details[$id]=stripslashes($fee_type); 
	}

 
	echo '
				<input name="academic_year" type="hidden"  value="'.$f_academic_year.'" /> 
				<input name="a_batch" type="hidden"  value="'.$f_academic_batch.'" />
                <div class="form-group"  >
                       <div class="col-sm-6"> 
	<table width="100%" border="0" cellspacing="0" cellpadding="2" class="table table-bordered" class="data_table" >
	<tr bgcolor="#CCCCCC">
	<td width="10%" nowrap="nowrap"> Type </td>
	<td width="20%" nowrap="nowrap"> Due Date </td>
	<td width="20%" nowrap="nowrap"> Amount </td>
	<td width="50%" nowrap="nowrap"> Fine Type </td>
	</tr>';

	$fee_actype=array('0' => 'Regular', '1' => 'Additional', '2' => 'Break');
	if($a_actype_ref=='Regular')
	$course_list=array("U.G" , "P.G");
	else
	$course_list=array("U.G");
	$counter=0;
	foreach($course_list as $course_name )
	{
		$sql_section=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT course_duration FROM basic_setup_course_tb WHERE  del=1 AND course_name="'.$course_name.'" ORDER BY course_duration DESC')); 
		$tot_year=$sql_section[0]; 
	 
			for($y=1;$y<=$tot_year;$y++)
			{
				$cyear_label=convertNYear($y, $course_name);
				echo '<tr bgcolor="#F4F4F4"><td colspan="4"><strong>'.$course_name.' | '.$cyear_label.' Year  | '.$a_actype_ref.'</strong></td></tr>';
				foreach($fee_type_details as $ftype_id => $ftype_label)
				{
				$sql=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * from fee_fine_master WHERE del=1 AND course_name='$course_name'  AND academic_year='$f_academic_year' AND academic_batch ='$f_academic_batch' AND academic_type ='$a_actype_ref' AND class_year='$y' AND fee_type='$ftype_id'  ");
				$rows=mysqli_fetch_array($sql);
				$id=$rows['id'];
				$fee_due_date=$rows['fee_due_date'];
				$fee_fine_amount=$rows['fee_fine_amount'];
				$fee_fine_type=$rows['fee_fine_type'];
				
				if($fee_due_date && $fee_due_date!='0000-00-00')
				$fee_due_date=date('d-m-Y',strtotime($fee_due_date));
				else
				$fee_due_date=''; 
				$o1=$o2='';
				if($fee_fine_type=='per_day') 
					$o2=' checked '; 
				else 
					$o1=' checked ';
				
				echo '<tr>
				<td nowrap="nowrap"> '.$ftype_label.'
				<input name="a_id[]" type="hidden"  value="'.$id.'" />
				<input name="a_course[]" type="hidden" value="'.$course_name.'" />
				<input name="a_cyear[]" type="hidden" value="'.$y.'" />
				<input name="a_ftype[]" type="hidden" value="'.$ftype_id.'" />
				</td>
				<td><input name="a_due_date[]" type="text" class="form-control calendar" id="a_due_date[]" maxlength="10" value="'.$fee_due_date.'" /></td>
				<td><input name="a_fine_amount[]" type="text" class="form-control" id="a_fine_amount[]" maxlength="10" value="'.$fee_fine_amount.'" /></td>
				<td nowrap>	
				<label><input type="radio" name="fine_type['.$counter.']"  value="one_time" '.$o1.'> One Time</label>
				<label><input type="radio" name="fine_type['.$counter.']"  value="per_day" '.$o2.'> Per Day</label></td>
				</tr>';
				$counter++;
				}
			} 
		  
	}
		 
	echo ' </table></div>
                  </div>
                      <div class="form-group"  >
                                             <div class="col-sm-offset-2 col-sm-10">
                                                 <button class="btn btn-danger btn-lg" name="Submit" type="submit" value="Update">Save</button>

                           <input type="hidden" name="form_reset" value="'.date('His').rand(0000,1111).'" />
                                             </div>
                                         </div>'; 
    } 
   ?>
				  </form>
			  </div>
		  <?PHP   echo $report ?>
		   </div>
	  </section></div>    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>

 

   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker']; ?>
<script>
$(document).ready(function() { 
	$('.calendar').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0 });
});
	
 
</script>
  </body>
</html>
