<?PHP 
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$sql_search="SELECT * FROM student_profile_tb WHERE del=1 AND register_no='$a_username' ";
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
    $p_jstype=$_POST['p_jstype'];
    $p_name=$_POST['p_name'];
    $p_location=$_POST['p_location'];
    $p_from_date=$_POST['p_from_date'];
    $p_to_date=$_POST['p_to_date'];
    $p_links=$_POST['p_links'];
    $p_links_1=$_POST['p_links_1'];
    $p_links_2=$_POST['p_links_2'];
    $attended=$_POST['attended'];


    $p_journal=addslashes($p_journal);
    $p_jstype=addslashes($p_jstype);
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



    $update_query="INSERT INTO student_seminar_tb (student_id, category,ntype, attend_conduct, s_name, s_location, s_from_date, s_to_date, p_download_link, p_download_link_1, p_download_link_2, created_dt, created_ip, created_by) VALUES('$st_id', '$p_journal', '$p_jstype', '$attended', '$p_name', '$p_location', '$p_from_date', '$p_to_date',  '$p_links', '$p_links_1', '$p_links_2', '$a_user_dt', '$a_user_ip', '$a_username')";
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

<!--
<div class="form-group ">
<label for="p_journal" class="control-label col-sm-2">Seminar/Workshop <span class="text-danger" >*</span></label>
<div class="col-sm-4">
  <select name="p_journal" id="p_journal" class="form-control" required>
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
</div> -->
<div class="form-group ">
<label for="p_journal" class="control-label col-sm-2">Type<span class="text-danger" >*</span></label>
<div class="col-sm-6">
    <label style="color:black;"><input name="p_journal" type="radio" id="p_journal1" value="Seminar" checked />&nbsp;Seminar&nbsp;&nbsp;</label>
    <label style="color:black;"><input name="p_journal" type="radio" id="p_journal2" value="Conference" />&nbsp;Conference&nbsp;&nbsp;</label>
    <label style="color:black;"><input name="p_journal" type="radio" id="p_journal3" value="Workshop" />&nbsp;Workshop&nbsp;&nbsp;</label>
    <label style="color:black;"><input name="p_journal" type="radio" id="p_journal4" value="Training" />&nbsp;Training&nbsp;&nbsp;</label>
    <label style="color:black;"><input name="p_journal" type="radio" id="p_journal5" value="Guest Lecture" />&nbsp;Guest Lecture&nbsp;&nbsp;</label>
    <label style="color:black;"><input name="p_journal" type="radio" id="p_journal6" value="Camp" />&nbsp;Camp&nbsp;&nbsp;</label>
</div>
</div>
<div class="form-group ">
<label for="p_jstype" class="control-label col-sm-2">Type<span class="text-danger" >*</span></label>
<div class="col-sm-6">
    <label style="color:black;"><input name="p_jstype" type="radio" id="p_jstype1" value="National" checked/>&nbsp;National&nbsp;&nbsp;</label>
    <label style="color:black;"><input name="p_jstype" type="radio" id="p_jstype2" value="International" />&nbsp;International&nbsp;&nbsp;</label>
</div>
</div>
<div class="form-group ">
<label for="p_name" class="control-label col-sm-2">Title <span class="text-danger" >*</span></label>
<div class="col-sm-4">
<input name="p_name" type="text" class="form-control" required id="p_name"  maxlength="255" />
</div>
</div>

<div class="form-group ">
<label for="attended" class="control-label col-sm-2">Status<span class="text-danger" >*</span></label>
<div class="col-sm-4">
  <label> <input name="attended" type="radio" id="attended1" value="Attended" checked="checked" >&nbsp;Attended&nbsp;&nbsp;</label>
  <label> <input name="attended" type="radio" id="attended2" value="Organized" >&nbsp;Organized&nbsp;&nbsp;</label>
  <label> <input name="attended" type="radio" id="attended3" value="Presenter" >&nbsp;Presenter&nbsp;&nbsp;</label>
</div>
</div>




<div class="form-group ">
<label for="p_location" class="control-label col-sm-2">Location  </label>
<div class="col-sm-4">  <input name="p_location" type="text" class="form-control" id="p_location"  maxlength="150"  /></div>
</div>

<div class="form-group ">
<label for="p_from_date" class="control-label col-sm-2">From Date <span class="text-danger" >*</span></label>
<div class="col-sm-3">
<input name="p_from_date" type="text" class="form-control calendar" required id="from_date"  maxlength="10" />
</div>
</div>
<div class="form-group ">
<label for="p_to_date" class="control-label col-sm-2">To Date <span class="text-danger" >*</span></label>
<div class="col-sm-3">
<input name="p_to_date" type="text" class="form-control calendar" required id="to_date"  maxlength="10" />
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
