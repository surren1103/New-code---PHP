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
$u_page_title=$_POST['page_title'];
$u_page_desc=$_POST['page_desc'];
$u_from_date=$_POST['from_date'];
$u_to_date=$_POST['to_date'];
$u_a_for=$_POST['a_for'];

$u_tv_widget=$_POST['tv_widget'];
$u_tv_flash=$_POST['tv_flash'];

$u_page_title=addslashes($u_page_title);
$u_page_desc=addslashes($u_page_desc);
$u_a_for=addslashes($u_a_for);
$u_tv_widget=addslashes($u_tv_widget);
$u_tv_flash=addslashes($u_tv_flash);
if($u_from_date)
$u_from_date=date('Y-m-d',strtotime($u_from_date));
if($u_to_date)
$u_to_date=date('Y-m-d',strtotime($u_to_date));
$sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO staff_announcement(title, description, from_date, to_date, a_for, tv_widget, tv_flash, created_dt, created_ip, created_by ) VALUES ('$u_page_title', '$u_page_desc', '$u_from_date', '$u_to_date', '$u_a_for',  '$u_tv_widget',  '$u_tv_flash', '$a_user_dt', '$a_user_ip', '$a_username' )");
if($sql_query)
{
  ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful',1,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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

$hidden_to_date=date('d-m-Y');

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>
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
                   		 <label for="page_title" class="control-label col-sm-2">Title  <span class="text-danger">*</span></label>
                   		 <div class="col-sm-3"> <input name="page_title" type="text" class="form-control" maxlength="255" required/>
                   		 </div>
                    </div>
                     <div class="form-group ">
                     		<label for="i_date" class="control-label col-sm-2">From Date <span class="text-danger" >*</span></label>
                     		<div class="col-sm-3">
                     		 <input name="from_date" type="text"  class="form-control calendar"  id="from_date"  required value="<?PHP echo date('d-m-Y'); ?>"  maxlength="10" />
                       		</div>
							 <label for="i_category" class="control-label col-sm-2">To Date<span class="text-danger" >*</span></label>
                             <div class="col-sm-3">
							 <input name="to_date" type="text"  class="form-control calendar"  id="to_date"  required value="<?PHP echo date('d-m-Y'); ?>"  maxlength="10" />	
                                         </div>
                       </div>

                     
                <div class="form-group "> 
				 <label for="a_for" class="control-label col-sm-2">For </label>
				 <div class="col-sm-3"> <label>  <input   name="a_for" type="radio" id="a_for" checked value="all" /> All </label>
<label>  <input   name="a_for" type="radio" id="a_for"  value="student" /> Student </label>
<label>  <input   name="a_for" type="radio" id="a_for"  value="staff" /> Staff </label></div>
					  </div>
					  
					  <div class="form-group "> 
				 <label for="a_for" class="control-label col-sm-2">Show </label>
				 <div class="col-sm-3"> 
				 <label>  <input   name="tv_widget" type="checkbox" id="tv_widget"   value="1" /> TV Screen </label>
                <label>  <input   name="tv_flash" type="checkbox" id="tv_flash"  value="1" /> TV Flash </label>
                </div>
					  </div>


 

                    <div class="form-group ">
                    <label for="page_desc" class="control-label col-sm-2">Description <span class="text-danger">*</span></label>
                    <div class="col-sm-5"><textarea name="page_desc" class="form-control" rows="5"  id="elm2" required></textarea>
                    </div>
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



   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker'].$basic_js_details_array['text_editor'];?>
<script>
$(document).ready(function() {
 $('#from_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
  $('#to_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
  callDatepicker();
});


function callDatepicker()
{
  var from_date=document.getElementsByName('from_date');
    var to_date=document.getElementsByName('to_date');
  setDatepicker("#from_date","#to_date");
}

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
