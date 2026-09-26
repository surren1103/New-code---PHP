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
$u_direct_live=$_POST['direct_live']; 

$u_e_option=$_POST['e_option']; 
$u_description=$_POST['description']; 
$u_w_image=$_POST['hd_w_image']; 

$path_info = pathinfo($_FILES['w_image']['name']);
$fileName = $_FILES['w_image']['name'];
if (in_array(strtolower($path_info['extension']),array('png','jpeg','gif','jpg')))
{
$random_digit=rand(1000,9999);
$new_file_name=$random_digit.str_replace(' ','',$fileName);
$path= "files/announcement/".$new_file_name;
if( copy($_FILES['w_image']['tmp_name'], $path))
{ 
$u_w_image =str_replace(" ","%20",$new_file_name);
}
}

 


$u_page_title=addslashes($u_page_title);
$u_page_desc=addslashes($u_page_desc);
$u_direct_live=addslashes($u_direct_live); 

$u_e_option=addslashes($u_e_option); 
$u_description=addslashes($u_description); 
$u_w_image=addslashes($u_w_image); 

$u_a_for=addslashes($u_a_for);
if($u_from_date)
$u_from_date=date('Y-m-d H:i:s',strtotime($u_from_date));
if($u_to_date)
$u_to_date=date('Y-m-d H:i:s',strtotime($u_to_date));

$sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE live_setup_tb SET 
      event_title= "'.$u_page_title.'", 
      player_widget= "'.$u_page_desc.'",
      direct_live= "'.$u_direct_live.'",
      from_timestamp= "'.$u_from_date.'",
      to_timestamp= "'.$u_to_date.'",
      e_option= "'.$u_e_option.'",
      description= "'.$u_description.'",
      w_image= "'.$u_w_image.'",
      updated_dt= "'.$a_user_dt.'",
      updated_ip= "'.$a_user_ip.'",
      updated_by= "'.$a_username.'"
      where  id="1"');
      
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
$sql_live=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM `live_setup_tb` WHERE id=1"));
$f_event_title=$sql_live['event_title']; 	
$f_player_widget=$sql_live['player_widget'];
$f_direct_live=$sql_live['direct_live'];
$f_from_timestamp=$sql_live['from_timestamp'];
$f_to_timestamp=$sql_live['to_timestamp'];

$f_e_option=$sql_live['e_option'];
$f_description=$sql_live['description'];
$f_w_image=$sql_live['w_image'];




				
 
      
$f_event_title=stripslashes($f_event_title);
$f_player_widget=stripslashes($f_player_widget);
if($f_from_timestamp && $f_from_timestamp!='0000-00-00 00:00:00')
$f_from_timestamp=date('d-m-Y H:i',strtotime($f_from_timestamp));
else
$f_from_timestamp=date('d-m-Y H:i');

if($f_to_timestamp && $f_to_timestamp!='0000-00-00 00:00:00')
$f_to_timestamp=date('d-m-Y H:i',strtotime($f_to_timestamp));
else
$f_to_timestamp=date('d-m-Y H:i',strtotime("+1 day"));

$c1=$c2=$c3='';
$s1=$s2=$s3='style="display:none;"';
if($f_e_option==3)
{
  $c3=' checked '; 
  $s3='';
}
else if($f_e_option==2)
{
  $c2=' checked '; 
  $s2='';
}
else
{
  $c1=' checked '; 
  $s1='';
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
                   		 <label for="page_title" class="control-label col-sm-2">Title  <span class="text-danger">*</span></label>
                   		 <div class="col-sm-3"> <input name="page_title" type="text" class="form-control" maxlength="255" value="<?PHP echo $f_event_title ?>" required/>
                   		 </div>
                    </div>
 
                    
                    
                     <div class="form-group ">
                     		<label for="i_date" class="control-label col-sm-2">Schedule From <span class="text-danger" >*</span></label>
                     		<div class="col-sm-2">
                     		 <input name="from_date" type="text"  class="form-control dtcalendar"  id="from_date"  required value="<?PHP echo $f_from_timestamp; ?>"  maxlength="16" />
                       		</div>
							 <label for="i_category" class="control-label col-sm-1">To<span class="text-danger" >*</span></label>
                             <div class="col-sm-3">
							 <input name="to_date" type="text"  class="form-control dtcalendar"  id="to_date"  required value="<?PHP echo $f_to_timestamp; ?>"  maxlength="16" />	
                     </div>
                    </div> 
                    
                    

                    <div class="form-group ">
                   		 <label for="direct_live" class="control-label col-sm-2">Direct Live </label>
                   		 <div class="col-sm-3"> <label> <input name="direct_live" id="direct_live" type="checkbox" value="1" <?PHP echo ($f_direct_live==1?' checked ':''); ?>/> Yes </label>
                   		 </div>
                    </div>

                    <div class="form-group ">
                   		 <label for="direct_live" class="control-label col-sm-2"> Live Option</label>
                   		 <div class="col-sm-8"> 
                   		 <label> <input name="e_option"  type="radio" value="1" <?PHP echo $c1; ?> onclick="callLopt(this.value)"/> Youtube </label>
                   		 <label> <input name="e_option"  type="radio" value="2" <?PHP echo $c2; ?> onclick="callLopt(this.value)"/> Text </label>
                   		 <label> <input name="e_option"  type="radio" value="3" <?PHP echo $c3; ?> onclick="callLopt(this.value)"/> Image </label>
                   		 </div>
                    </div>
                  
                    
                    
                    <div class="form-group " id="yt_con" <?PHP echo $s1; ?>>
                    <label for="page_desc" class="control-label col-sm-2">API <span class="text-danger">*</span></label>
                    <div class="col-sm-5"><textarea name="page_desc" class="form-control" rows="5"  id="page_desc"  ><?PHP echo $f_player_widget ?></textarea>
                    </div>
                    </div>
                    
                    
                    <div class="form-group " id="tx_con" <?PHP echo $s2; ?>>
                    <label for="page_desc" class="control-label col-sm-2">Description  </label>
                    <div class="col-sm-5"><textarea name="description" class="form-control" rows="5"  id="elm2" required><?PHP    echo htmlentities($f_description, ENT_QUOTES) ?></textarea>
                    </div>
                    </div>
                    
                    <div class="form-group "  id="im_con" <?PHP echo $s3; ?>>
                    <label for="page_desc" class="control-label col-sm-2">Image  </label>
                    <div class="col-sm-3">
                        
							 <input name="w_image" type="file"  class="form-control"  id="w_image"   />	
							 <input name="hd_w_image" type="hidden"  class="form-control"  id="hd_w_image"  value="<?PHP echo $f_w_image; ?>" />
							 
                    </div>
                    <div class="col-sm-3">
                        <?PHP if($f_w_image){ 
                            echo "<a href='files/announcement/$f_w_image' target='_blank'>Attachment</a>";
                        }
                        
                        ?>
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



   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_time_picker_1'].$basic_js_details_array['text_editor'];?>
<script>
$(document).ready(function() {
setDatepicker("#from_date","#to_date");
});

 function callLopt(lopt){
   if(lopt==3)
   {
    $("#yt_con").css("display","none");
    $("#tx_con").css("display","none");
    $("#im_con").css("display","block");
   }
   else if(lopt==2)
   {
    $("#yt_con").css("display","none");
    $("#tx_con").css("display","block");
    $("#im_con").css("display","none");
   }
   else
   {
    $("#yt_con").css("display","block");
    $("#tx_con").css("display","none");
    $("#im_con").css("display","none");
   }
}
                   
function setDatepicker(frange,trange)
{

$( frange ).datetimepicker( "remove" );
$( trange ).datetimepicker( "remove" );

var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$(frange).datetimepicker({format: "dd-mm-yyyy hh:ii",	weekStart: 1,  autoclose: 1, startView: 2, endDate: "'"+trval+"'", forceParse: 0 });
}
else{
$(frange ).datetimepicker({format: "dd-mm-yyyy hh:ii",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 2, forceParse: 0  });
}
if(frval)
{
$(trange).datetimepicker({format: "dd-mm-yyyy hh:ii",	weekStart: 1,  autoclose: 1, startView: 2, startDate: "'"+frval+"'", forceParse: 0  });
}
else {
$( trange ).datetimepicker({ format: "dd-mm-yyyy hh:ii",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 2, forceParse: 0   });
}


$(frange+", "+trange).change(function(){
var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$( frange ).datetimepicker( "remove" );
$(frange).datetimepicker({format: "dd-mm-yyyy hh:ii",	weekStart: 1,  autoclose: 1, startView: 2, forceParse: 0, endDate: "'"+trval+"'" });
}
if(frval)
{
$( trange ).datetimepicker( "remove" );
$(trange).datetimepicker({format: "dd-mm-yyyy hh:ii",	weekStart: 1,  autoclose: 1, startView: 2, forceParse: 0, startDate: "'"+frval+"'"  });
}
});
}
</script>
  </body>
</html>
