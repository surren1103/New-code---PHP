<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs
include('pre_txt_config.php');
require_once(dirname(__FILE__) . '/salary_arrear_lib.php');


if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['Submit']=='Update')
  {


       $upload_flag=1;
       $attach_condition1 = $_FILES['release_document']['name'];
       $f_a_close=$_POST['a_close'];
       $attachment='';
       /*********************Upload Condition One*********************/
       if( $attach_condition1 !="" && $f_a_close==1)
       {
       $path_info = pathinfo($_FILES['release_document']['name']);
       $fileSize = $_FILES['release_document']['size'];
       $fileSize= $fileSize/1024;
       if($fileSize<10240)
       {
       if (!in_array(strtolower($path_info['extension']),array('jpeg','gif','jpg', 'png', 'pdf')))
       {
       $upload_flag="0";
       $report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please Upload jpeg, gif, jpg, png, pdf...</div>';

       }else{
       //generate random number
       $random_digit=date('dmyHis').rand('1000','9999').'.';
       $new_file_name=$random_digit.strtolower($path_info['extension']);
       $path= "files/salary_arrear/".$new_file_name;
       if(copy($_FILES['release_document']['tmp_name'], $path))
       {
       $attachment =$new_file_name;
       }
       else
       {
       $upload_flag="0";
       $report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> File upload error try again....</div>';
       }
       }//else condition for jpeg document file
       }
       else
       {
       $upload_flag="0";
       $report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please Upload less than 10 MB file...</div>';
       }
       }

if($upload_flag==1)
{
  $arrear_amount=$_POST['arrear_amount'];
  $arrear_type=$_POST['arrear_type'];
  $staff_id=$_POST['staff_id'];
  $arrear_from=$_POST['arrear_from'];
  $arrear_reason=$_POST['arrear_reason'];


  $arrear_error=cis_arrear_validate($staff_id,$arrear_type,$arrear_amount,$arrear_reason);
  $arrear_amount=addslashes($arrear_amount);
  $arrear_type =addslashes($arrear_type);
  $staff_id=addslashes($staff_id);
  $arrear_from=addslashes($arrear_from);
  $arrear_reason=addslashes($arrear_reason);
  if($arrear_from)
  $arrear_from='01-'.$arrear_from;
  else
  $arrear_from='01-'.date('m-Y');
  $arrear_from=date('Y-m-d',strtotime($arrear_from));


  $release_amount=$_POST['release_amount'];
  $release_from=$_POST['release_from'];
  $release_approved=$_POST['release_approved'];

  if($f_a_close==1 && $release_amount && $release_from)
  {


  	if($release_from)
  	$release_from='01-'.$release_from;
  	else
  	$release_from='01-'.date('m-Y');
  	$release_to=$release_from=date('Y-m-d',strtotime($release_from));
  	$r_m_total=1;
  	$r_close_amount=0;
  	if($release_amount>0)
  	$r_m_total=ceil($arrear_amount/$release_amount);

  	$r_close_amount=($release_amount*($r_m_total-1));
  	$r_close_amount=($arrear_amount-$r_close_amount);
  	if($r_m_total>1)
  	$release_to=date('Y-m-d',strtotime($release_from." +".($r_m_total-1)." month"));
  }
  else
  {
  	$release_amount=$release_approved=$attachment='';
  	$r_m_total=$r_close_amount=$release_from=$release_to='';
  }






  // r_m_amount, updated_ip, updated_by are NOT NULL with no default; not
  // collected by this form, so '' is supplied to satisfy the constraint,
  // matching the sibling salary_advance table's convention for unused fields.
  // The receipt number comes from an aggregate (MAX) so the SELECT returns exactly one row even when
  // salary_arrear has no active rows yet. The old "SELECT receipt_id+1 ... LIMIT 1" returned zero rows on
  // an empty table: the INSERT stored nothing yet mysqli_query() still returned true ("Success!").
  $sql_query="INSERT INTO salary_arrear(receipt_id, staff_id, a_type, a_amount, a_deduct_from,   a_reason, a_status, r_amount, r_form_month, r_to_month, r_m_total, r_m_amount, r_close_amount, r_approved, r_attach,  created_dt, created_ip, created_by, updated_ip, updated_by) SELECT (COALESCE(MAX(receipt_id),0)+1), '$staff_id', '$arrear_type', '$arrear_amount', '$arrear_from', '$arrear_reason', '$f_a_close', '$release_amount', '$release_from', '$release_to', '$r_m_total', '', '$r_close_amount', '$release_approved', '$attachment', '$a_user_dt', '$a_user_ip', '$a_username', '', '' FROM salary_arrear WHERE del=1";

  $result=false;
  if($arrear_error)
  $report='<div class="alert alert-block alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Wrong!</strong> '.$arrear_error.'</div>';
  else
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);

  if($result && mysqli_affected_rows($GLOBALS["__CIS_MYSQLI"])==1)
  {
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are added...</div>';
  $log_object=array($url_ref,'Add','Successful',$staff_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
  else
  {
  if(!$arrear_error)
  $report='<div class="alert alert-block alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> The arrear was not saved. Please try again...</div>';
  $log_object=array($url_ref,'Add','Unsuccessful',$staff_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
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
     <style>

     .calendar{ cursor: pointer!important;}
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

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >


                   <?PHP
                       $row_request= mysqli_fetch_array( mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT COALESCE(MAX(receipt_id),0)+1 FROM salary_arrear WHERE del=1"));
                       $receipt_id=SALARY_ARREAR.$row_request[0];

                   ?>
                  <div class="form-group ">
                      <label for="arrear_no" class="control-label col-sm-2">Account Number </label>
                      <div class="col-sm-2"><input name="arrear_no" type="text" class="form-control" id="arrear_no" required readonly value="<?PHP echo $receipt_id ?>" />
                      </div>
                  </div>

				   <div class="form-group "> <label for="staff_id" class="control-label col-sm-2">Staff ID  </label> <div class="col-sm-3"><select name="staff_id" id="staff_id" class="form-control" required>
                        <option value="">--Select--</option>
                       <?PHP
                       $current_date=date('Y-m-d');
                       $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>'$current_date') ORDER BY staff_name ASC, staff_initial ASC");
                       $cmonth=date('Y-m').'-01';
                      while(($row_section=mysqli_fetch_array($result_sub))!=false)
                      {
                         $s_id=$row_section['id'];
            			$staff_id=$row_section['staff_id'];
            			$staff_title=$row_section['staff_title'];
            			$staff_name=$row_section['staff_name'];
            			$staff_initial=$row_section['staff_initial'];
            			$staff_name=stripslashes(trim($staff_name.' '.$staff_initial));


                         echo '<option value="'.$s_id.'" >'.$staff_name.' | '.$staff_id.'</option>';

                      }

                       ?>
                  </select>  </div></div>

                  <div class="form-group ">
                   <label for="arrear_type" class="control-label col-sm-2"> Type  </label>
                   <div class="col-sm-3"> <select name="arrear_type" id="arrear_type" class="form-control" required>
                    <option value="">--Select--</option>
                   <?PHP
                   $sql_section='SELECT * FROM  edu_setup_tb WHERE category="Salary Arrear"  AND del=1 ORDER BY category_order ASC';
                   $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                   while(($row_section=mysqli_fetch_array($result_section))!=false)
                   {
                          $s_id=$row_section['id'];
                          $category_name=$row_section['category_name'];
                          $category_name=stripslashes($category_name);
                          echo "<option value='$s_id' > ".htmlentities($category_name,ENT_QUOTES)." </option>";
                   }
                   ?>
                  </select></div>
                   </div>


                   	<div class="form-group "> <label for="arrear_amount" class="control-label col-sm-2">Amount </label>  <div class="col-sm-2"> <input name="arrear_amount" type="text" class="form-control" id="arrear_amount" required maxlength="11" onkeyup="validatenumber(this)" /></div> </div>



                     <div class="form-group ">
                      <label for="arrear_from" class="control-label col-sm-2">Detection Month </label>
                      <div class="col-sm-2"> <input name="arrear_from" type="text" class="form-control month_picker calendar" id="arrear_from"   maxlength="155" palceholder="mm-yyyy" required readonly />
                      </div>
                      </div>



                    <div class="form-group ">
                    <label for="arrear_reason" class="control-label col-sm-2">Reason</label>
                    <div class="col-sm-3"> <textarea name="arrear_reason" type="text" class="form-control" id="arrear_reason"></textarea>
                    </div>
                    </div>


                    <?PHP
                    $c_status_view=' style="display:none;" ';
                    ?>

                    <div class="form-group ">
      		    <label for="approved_by" class="control-label col-sm-2">Release</label>
      		    <div class="col-sm-3"> <label> <input name="a_close" type="checkbox"   id="a_close"  value="1" onclick="callCloseBalance()" /> Yes </label>
      		    </div>
      		    </div>

      		    <div class="form-group close_statement"  <?PHP echo $c_status_view ?> >
      		    <label for="release_amount" class="control-label col-sm-2"> Release Amount </label>
      		    <div class="col-sm-2"> <input name="release_amount" type="text" class="form-control  " id="release_amount"     maxlength="11" onkeyup="validatenumber(this)" />
      		    </div>
      		    </div>

      		    <div class="form-group close_statement"  <?PHP echo $c_status_view ?> >
      		    <label for="release_from" class="control-label col-sm-2"> Release Month </label>
      		    <div class="col-sm-2"> <input name="release_from" type="text" class="form-control month_picker calendar" id="release_from"     palceholder="mm-yyyy"   readonly />
      		    </div>
      		    </div>


      	 		<div class="form-group close_statement"  <?PHP echo $c_status_view ?>>
      	 		   <label for="release_document" class="control-label col-sm-2"> Documents </label>
      	 		   <div class="col-sm-3"><input name="release_document" type="file" class="form-control" id="release_document"   />

      	 		   </div>
      	 		   <div class="col-sm-3">
      	 			   Supported files: pdf, jpg, png, gif. Size should be less than 10 MB.
      	 		   </div>
      	 		   </div>



      			<div class="form-group close_statement"  <?PHP echo $c_status_view ?> >
      			<label for="release_approved" class="control-label col-sm-2"> Release Aproved By </label>
      			<div class="col-sm-3"> <input name="release_approved" type="text" class="form-control  " id="release_approved"  />
      			</div>
      			</div>


			    <div class="form-group"  id="f_status">
                   <div class="col-sm-offset-2 col-sm-10">
                     <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>
                     <button class="btn btn-default" type="reset">Reset</button>
				 <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                   </div>
                   </div>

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
   $('.month_picker').datepicker({
    format: "mm-yyyy",
    minViewMode: 1
});
function callCloseBalance()
{
     var a_close=document.getElementById("a_close").checked;
     if(a_close==true)
     {
          $(".close_statement").css("display","block");
     }
     else
          $(".close_statement").css("display","none");
}
</script>
  </body>
</html>
