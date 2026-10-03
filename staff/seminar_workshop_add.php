<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_staff_page_gate(basename(__FILE__)); // deny before any POST/write below runs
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

    $p_journal=$_POST['p_journal'];
    $p_name=$_POST['p_name'];
    $p_location=$_POST['p_location'];
    $p_from_date=$_POST['p_from_date'];
    $p_to_date=$_POST['p_to_date'];
    $p_links=$_POST['p_links'];
    $p_links_1=$_POST['p_links_1'];
    $p_links_2=$_POST['p_links_2'];
    $attended=$_POST['attended'];


    $p_journal=addslashes($p_journal);
    $p_name=addslashes($p_name);
    $p_location=addslashes($p_location);
    $p_from_date=addslashes($p_from_date);
    $p_to_date=addslashes($p_to_date);
    $p_links=addslashes($p_links);
    $p_links_1=addslashes($p_links_1);
    $p_links_2=addslashes($p_links_2);

    if($p_from_date!='')
    $p_from_date=date('Y-m-d',strtotime($p_from_date));

    if($p_to_date!='')
    $p_to_date=date('Y-m-d',strtotime($p_to_date));



    $update_query="INSERT INTO staff_seminar_tb (staff_id, seminar_type, attend_conduct, s_name, s_location, s_from_date, s_to_date, p_download_link, p_download_link_1, p_download_link_2,  created_dt, created_ip, created_by) VALUES('$st_id', '$p_journal', '$attended', '$p_name',  '$p_location', '$p_from_date', '$p_to_date',  '$p_links', '$p_links_1', '$p_links_2',  '$a_user_dt', '$a_user_ip', '$a_username' )";
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $update_query);

    if($result)
    {
    ////////////Update Log///////////////
    $log_object=array($url_ref,'Update','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$ad_username);
    insert_log($log_object);
    $report='<div class="alert alert-success alert-dismissible fade show" role="alert"><i class="uil uil-user-check  me-2"></i><strong>Success!</strong> Your details are added... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>

  </head>

  <body data-layout="horizontal" data-topbar="dark" >

    <!-- <body data-layout="horizontal"> -->

    <!-- Begin page -->
    <div id="layout-wrapper">

      <!--header start-->
      <?PHP     require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <!--<?PHP    /* require('sidebar.php'); */?>-->
      <!--sidebar end-->
      <!--main content start-->
     <div class="hori-overlay"></div>
    


        <!-- ============================================================== -->
        <!-- Start right Content here -->
        <!-- ============================================================== -->
        <div class="main-content">
            <div class="page-content">
                <div class="container-fluid">
		  <?PHP   echo $breadcrumb_details ?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-12 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
			   <!-- Popup message-->
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>

                  <div class="col-lg-12"><section class="card">
                       <div class="card-body">

						  <div class="form">
<form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >


<div class="form-group mt-3 col-sm-4">
<label for="p_journal" class="control-label col-sm-12">Seminar/Workshop <span class="text-danger" >*</span></label>
<div class="col-sm-12">
  <select name="p_journal" id="p_journal" class="form-select" required>
      <option value="">--Select--</option>
  	  <option value="National Seminar">National Seminar</option>
  	  <option value="International Seminar">International Seminar</option>
  	  <option value="National Workshop">National Workshop</option>
  	  <option value="International Workshop">International Workshop</option>
  	  <option value="National Conference">National Conference</option>
  	  <option value="International Conference">International Conference</option>
  	  <option value="Short Term Course">Short Term Course</option>
  	  <option value="Training">Training</option>
  	  <option value="Guest Lecture">Guest Lecture</option>
  	  <option value="Other">Other</option>
    </select>
</div>
</div>

<div class="form-group mt-3 col-sm-4">
<label for="p_name" class="control-label col-sm-12">Name of Seminar/Workshop  <span class="text-danger" >*</span></label>
<div class="col-sm-12">
<input name="p_name" type="text" class="form-control" required id="p_name"  maxlength="255" />
</div>
</div>

<div class="form-group mt-3 col-sm-4">
<label for="attended" class="control-label col-sm-12">Attended / Organized  <span class="text-danger" >*</span></label>
<div class="col-sm-12">
  <label> <input class="form-check-input" name="attended" type="radio" id="attended" value="Attended" checked="checked" > Attended</label>
  <label> <input class="form-check-input" name="attended" type="radio"  value="Organized" > Organized</label>
</div>
</div>




<div class="form-group mt-3 col-sm-4">
<label for="p_location" class="control-label col-sm-12">Location  </label>
<div class="col-sm-12">  <input name="p_location" type="text" class="form-control" id="p_location"  maxlength="150"  /></div>
</div>

<div class="form-group mt-3 col-sm-4">
<label for="p_from_date" class="control-label col-sm-12">From Date <span class="text-danger" >*</span></label>
<div class="col-sm-12">
<input name="p_from_date" type="text" class="form-control calendar" required id="from_date"  maxlength="10" />
</div>
</div>
<div class="form-group mt-3 col-sm-4">
<label for="p_to_date" class="control-label col-sm-12">To Date <span class="text-danger" >*</span></label>
<div class="col-sm-12">
<input name="p_to_date" type="text" class="form-control calendar" required id="to_date"  maxlength="10" />
</div>
</div>


<div class="form-group mt-3 col-sm-4">
<label for="p_links" class="control-label col-sm-12">Web Link 1  </label>
<div class="col-sm-12"> <input name="p_links" type="text" class="form-control" id="p_links"  maxlength="1024" />
</div>
</div>
<div class="form-group mt-3 col-sm-4">
<label for="p_links_1" class="control-label col-sm-12">Web Link 2  </label>
<div class="col-sm-12"> <input name="p_links_1" type="text" class="form-control" id="p_links_1"  maxlength="1024" />
</div>
</div>
<div class="form-group mt-3 col-sm-4">
<label for="p_links_1" class="control-label col-sm-12">Web Link 3  </label>
<div class="col-sm-12"> <input name="p_links_2" type="text" class="form-control" id="p_links_2"  maxlength="1024" />
</div>
</div>


    <div class="form-group mt-3 mb-3"  id="f_status">
                      <div class="col-sm-offset-2 col-sm-10">
                      <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Save"><i class="uil uil-database  me-2"></i>   Save  </button> &nbsp; &nbsp;
                    <button class="btn btn-lg btn-secondary" type="reset"><i class="uil uil-refresh  me-2"></i>   Reset  </button>
											  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                      </div>
          </div>
  </form>
         </div>
						  <?PHP   echo $report ?>
						   </div>
                      </section></div>    </aside>
				<!-- last div container-->	 
	
		 </div>
      </div>
      </div>
      <!--main content end-->
  </div>
  
  
  
  
  
            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            <script>document.write(new Date().getFullYear())</script> &copy; <?PHP  echo ADMIN_TITLE ?>.
                        </div>
                   
                    </div>
                </div>
            </footer>
        </div>
        <!-- end main content-->

    </div>
    <!-- END layout-wrapper -->
    <?PHP     echo $basic_theme_details_array['theme']; ?>
<span id="update_script">  </span>



   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'];?>

   <script>
   $(document).ready(function() {setDatepicker("#from_date","#to_date");  });

   function setDatepicker(frange,trange)
   {

   $( frange ).datepicker( "remove" );
   $( trange ).datepicker( "remove" );

   var frval=$(frange).val();
   var trval=$(trange).val();

   if(trval)
   {
   $(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
   endDate: "'"+trval+"'" });
   }
   else{
     $(frange ).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0  });
   }
   if(frval)
   {
   $(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
   startDate: "'"+frval+"'"  });
   }
   else {
     $( trange ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0   });
   }


   $(frange+", "+trange).change(function(){
   var frval=$(frange).val();
   var trval=$(trange).val();
   if(trval)
   {
   $( frange ).datepicker( "remove" );
   $(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
   endDate: "'"+trval+"'" });
   }
   if(frval)
   {
   $( trange ).datepicker( "remove" );
   $(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
   startDate: "'"+frval+"'"  });
   }
   });
   }
   </script>

  </body>
</html>
