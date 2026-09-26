<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
/*** F5 ****/
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
/*** F5 ****/
  if($_POST['Submit']=='Submit')
  {

$supplier_name=$_POST['supplier_name']; 
$contact_name=$_POST['contact_name']; 
$contact_no=$_POST['contact_no']; 
$contact_address=$_POST['contact_address'];  
  
$supplier_name=addslashes($supplier_name);
$contact_name=addslashes($contact_name);
$contact_no=addslashes($contact_no);
$contact_address=addslashes($contact_address);  

   $sql_query="INSERT INTO book_supplier( supplier_name, contact_person, contact_no, address, created_dt, created_ip, created_by) VALUES 
( '$supplier_name', '$contact_name', '$contact_no', '$contact_address', '$a_user_dt', '$a_user_ip', '$a_username')";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
if($result)
{
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are added...</div>';
  $log_object=array($url_ref,'Add','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
}

}//f5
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
			   <!-- Popup message-->
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                     <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

                    <div class="form-group ">
                   		 <label for="supplier_name" class="control-label col-sm-2">Supplier Name  <span class="text-danger">*</span></label>
                   		 <div class="col-sm-3"><input name="supplier_name" type="text" class="form-control" id="supplier_name" required  />
                   		 </div>
                    </div>
                     <div class="form-group ">
                     		<label for="contact_name" class="control-label col-sm-2">Contact Person  </label>
                     		<div class="col-sm-3">
                     		<input name="contact_name" type="text" class="form-control" id="contact_name" />
                       		</div>
                       </div>

                     <div class="form-group ">
                       <label for="contact_no" class="control-label col-sm-2">Contact No</label>
                             <div class="col-sm-3">
							<input name="contact_no" type="text" class="form-control" id="contact_no"  />	
                                         </div>
                                      </div>
                <div class="form-group "> 
				 <label for="contact_address" class="control-label col-sm-2">Address </label>
				 <div class="col-sm-3"><textarea name="contact_address"   class="form-control" id="contact_address"></textarea></div>
					  </div>


                    

                   		   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">


                                              <button class="btn btn-danger" name="Submit" type="submit" value="Submit">Save</button>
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



   <?PHP   echo $basic_js_details_array['basic'];?>

  </body>
</html>
