<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$sql_search="SELECT * FROM staff_profile_tb WHERE del=1 AND staff_id='$a_username' ";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
$row_search=mysqli_fetch_array($result_search);
$st_id=$row_search['id'];

if($_SERVER['REQUEST_METHOD']=='POST')
{
/*** F5 ****/
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
/*** F5 ****/
  if($_POST['Submit']=='Save' && $st_id)
  {

    $award_name=$_POST['award_name'];
    $provider=$_POST['provider'];
    $p_location=$_POST['p_location'];
    $p_month=$_POST['p_month'];
    $p_year=$_POST['p_year'];
    $p_links=$_POST['p_links'];
    $p_links_1=$_POST['p_links_1'];
    $p_links_2=$_POST['p_links_2'];

    $award_name=addslashes($award_name);
    $provider=addslashes($provider);
    $p_location=addslashes($p_location);
    $p_month=addslashes($p_month);
    $p_year=addslashes($p_year);
    $p_links=addslashes($p_links);
    $p_links_1=addslashes($p_links_1);
    $p_links_2=addslashes($p_links_2);


    $update_query="INSERT INTO staff_awards_tb (staff_id, awards_name, a_provider, a_location, 	a_month, a_year, a_download_link, a_download_link_1, a_download_link_2, created_dt, created_ip, created_by) VALUES('$st_id', '$award_name', '$provider', '$p_location', '$p_month', '$p_year', '$p_links', '$p_links_1', '$p_links_2',  '$a_user_dt', '$a_user_ip', '$a_username' )";
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $update_query);

    if($result)
    {
    ////////////Update Log///////////////
    $log_object=array($url_ref,'Update','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$ad_username);
    insert_log($log_object);
    $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are added...</div>';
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
<label for="award_name" class="control-label col-sm-2">Award Name   <span class="text-danger" >*</span></label>
<div class="col-sm-4">
<input name="award_name" type="text" class="form-control" required id="award_name"  maxlength="500" />
</div>
</div>

<div class="form-group ">
<label for="provider" class="control-label col-sm-2">Provider <span class="text-danger" >*</span></label>
<div class="col-sm-4"><input name="provider" type="text" class="form-control" id="provider"  maxlength="500" required />
</div>
</div>

<div class="form-group ">
<label for="p_location" class="control-label col-sm-2">Location  </label>
<div class="col-sm-4">  <input name="p_location" type="text" class="form-control" id="p_location"  maxlength="150"  /></div>
</div>

<div class="form-group ">
<label for="p_month" class="control-label col-sm-2">Month &amp; Year <span class="text-danger">*</span> </label>
<div class="col-sm-2">
  <div class="input-group m-bot15">
    <select name="p_month" id="p_month" required class="form-control" style="width:70px;">
        <option value="">M</option>
        <option value="1">Jan</option>
        <option value="2">Feb</option>
        <option value="3">Mar</option>
        <option value="4">Apr</option>
        <option value="5">May</option>
        <option value="6">Jun</option>
        <option value="7">Jul</option>
        <option value="8">Aug</option>
        <option value="9">Sep</option>
        <option value="10">Oct</option>
        <option value="11">Nov</option>
        <option value="12">Dec</option>
      </select>
       <span class="input-group-addon">-</span>
       <input name="p_year" type="text" required class="form-control" id="p_year"   maxlength="4" onkeyup="validateincome(this)"  style="width:80px;" placeholder="YYYY"/>
   </div>
</div>

</div>




<div class="form-group ">
<label for="p_links" class="control-label col-sm-2">Web Link 1  </label>
<div class="col-sm-4"> <input name="p_links" type="text" class="form-control" id="p_links"  maxlength="1024" />
</div>
</div>
<div class="form-group ">
<label for="p_links_1" class="control-label col-sm-2">Web Link 2  </label>
<div class="col-sm-4"> <input name="p_links_1" type="text" class="form-control" id="p_links_1"  maxlength="1024" />
</div>
</div>
<div class="form-group ">
<label for="p_links_1" class="control-label col-sm-2">Web Link 3  </label>
<div class="col-sm-4"> <input name="p_links_2" type="text" class="form-control" id="p_links_2"  maxlength="1024" />
</div>
</div>


    <div class="form-group"  id="f_status">
                      <div class="col-sm-offset-2 col-sm-10">
                      <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Save">  Save  </button> &nbsp; &nbsp;
                    <button class="btn btn-lg btn-default" type="reset">  Reset  </button>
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
