<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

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

$t_number=$_POST['t_number'];
$t_stops=$_POST['t_stops'];
$t_type=$_POST['t_type'];
$reg_number=$_POST['reg_number'];
$t_capacity=$_POST['t_capacity'];
$t_route=$_POST['t_route'];
$t_contact=$_POST['t_contact'];
$trip_count=$_POST['trip_count'];

$t_route=addslashes($t_route);
$t_stops=$t_stops;
$t_stops_id=implode(',',$t_stops);
$created_dt=date("Y-m-d H:i:s");
$insert_count=0;
$attach_condition1 = $_FILES['t_photo']['name'];
/*********************Upload Condition One*********************/
if( $attach_condition1 !="")
{
$path_info = pathinfo($_FILES['t_photo']['name']);
// remove escape characters from $_POST array
$fileSize = $_FILES['t_photo']['size'];
$fileSize= $fileSize/1024;
if($fileSize<2048)
{
if (!in_array(strtolower($path_info['extension']),array('jpeg','gif','jpg','png')))//array('jpeg','gif','jpg')
{
//  die ("Cannot Upload This Type of File:: Only MS Word Format");
$insert_count="1";
 $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Wrong!</strong>Please Upload  PNG,JPEG,GIF Formats...</div>';
}else{

// remove escape characters from $_POST array
$fileName = $_FILES['t_photo']['name'];
$tmpName  = $_FILES['t_photo']['tmp_name'];
$fileSize = $_FILES['t_photo']['size'];
$fileType = $_FILES['t_photo']['type'];

$fp      = fopen($tmpName, 'r');
$content = fread($fp, filesize($tmpName));
$content = addslashes($content);
fclose($fp);

if(!get_magic_quotes_gpc())
{
$fileName = addslashes($fileName);
}
//generate random number
$random_digit=rand(0000,9999);
$new_file_name=$random_digit.$fileName;
//echo "New_file_name".$new_file_name;
$path= "files/transport/".$new_file_name;

// ***********************************
//if(copy($HTTP_POST_FILES['p_picture']['tmp_name'], $path))
if(copy($_FILES['t_photo']['tmp_name'], $path))
{ }
else
{
echo "Error";
}
}//else condition for jpeg document file
$attach_file_1 =str_replace(" ","%20",$new_file_name);


}else
{
$insert_count="1";
 $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Wrong!</strong> Image Size Must be less than 2 MB..</div>';
}
}
 if($insert_count==0)
{

$sql_check="SELECT * FROM transport_tb WHERE transport_number='$t_number'AND del=1";
$result_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_check);
if(mysqli_num_rows($result_check)==0)
{
   $sql_query="INSERT INTO  transport_tb (transport_number, 	transport_type, 	reg_number, 	transport_capacity, 	transport_image, 	transport_contact, 	transport_route, stoping_details, trip_count, created_dt, created_ip, created_by ) VALUES ('$t_number', '$t_type',  '$reg_number', '$t_capacity',  '$attach_file_1', '$t_contact',  '$t_route', '$t_stops_id', '$trip_count', '$a_user_dt', '$a_user_ip', '$a_username')";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
if($result)
{
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are added...</div>';
  $log_object=array($url_ref,'Add','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
  }
	else
	{
	 $report ='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Wrong!</strong> Vehicle ID Already Exists...</div>';
	 $log_object=array($url_ref,'Add','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
    insert_log($log_object);

	}
	}//insert_count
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
                   		 <label for="t_number" class="control-label col-sm-2">Vehicle Id  <span class="text-danger">*</span></label>
                   		 <div class="col-sm-3"><input name="t_number" type="text" class="form-control" id="t_number" size="20" maxlength="30" required  />
                   		 </div>
                    </div>
                     <div class="form-group ">
                     		<label for="reg_number" class="control-label col-sm-2">Vehicle No <span class="text-danger" >*</span></label>
                     		<div class="col-sm-3">
                     		 <input name="reg_number" type="text" class="form-control" id="reg_number" size="20" maxlength="20" required/>
                       		</div>
							<label for="t_type" class="control-label col-sm-2">Vehicle Type</label>
                     		 <div class="col-sm-3">
										   <input name="t_type" type="radio" value="Bus" checked="checked" />
    Bus
    <input name="t_type" type="radio" value="Van" />
    Van
    <input name="t_type" type="radio" value="Auto" />
    Auto
                                         </div>
                       </div>

                     <div class="form-group ">
                       <label for="t_capacity" class="control-label col-sm-2">Capacity<span class="text-danger" >*</span></label>
                             <div class="col-sm-3">
							<input name="t_capacity" type="number" class="form-control" id="t_capacity" size="20" maxlength="6"  required/>
                            </div>
							 <label for="t_photo" class="control-label col-sm-2">Photo</label>
                             <div class="col-sm-3">
							<input name="t_photo" type="file" class="form-control" id="t_photo"  />
                               </div>
                                      </div>
                <div class="form-group ">
				 <label for="t_route" class="control-label col-sm-2">Route </label>
				 <div class="col-sm-3"> <input name="t_route" type="text" class="form-control" id="t_route" size="20" maxlength="20" /></div>

				  <label for="t_contact" class="control-label col-sm-2">Contact </label>
				 <div class="col-sm-3"><input name="t_contact" type="text" class="form-control" id="t_contact" size="20" maxlength="15"  onkeyup="validatephone(this)"/></div>
					  </div>

					            <div class="form-group ">
                    <label for="trip_count" class="control-label col-sm-2">Trip <span class="text-danger">*</span></label>
                    <div class="col-sm-1"><select name="trip_count" id="trip_count" class="form-control">
    	<option value="1">1</option>
    	<option value="2">2</option>
    	<option value="3">3</option>
    	<option value="4">4</option>
    	<option value="5">5</option>
        </select>
                    </div>
                    </div>


                    <!--<div class="form-group ">-->
                    <!--<label for="t_stops" class="control-label col-sm-2">Stops <span class="text-danger">*</span></label>-->
                    <!--<div class="col-sm-3"><textarea name="t_stops" class="form-control"   id="t_stops" required></textarea>-->
                    <!--</div>-->
                    <!--</div>-->
                     <div class="form-group ">
                    <label for="t_stops" class="control-label col-sm-2">Stops <span class="text-danger">*</span></label>
                    <div class="col-sm-3">
                        <!--<textarea name="t_stops" class="form-control"   id="t_stops" required></textarea>-->
                        <?PHP 
                $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  transport_stopping_tb WHERE  del!=0 ORDER BY stopping_order ASC');
                      $act=0;
                      while(($row_section=mysqli_fetch_array($sql_section)))
                      {
                      $s_id=$row_section['id'];
                      $stopping_name=$row_section['stopping_name'];
                     
                      if($act%2==0)
                      $bgc=' class="inner_content_bg2" ';
                      else
                      $bgc='';
                      $act++;
                      $ckd='';
                    
                      echo '<div class="col-sm-6">
                      <label><input name="t_stops[]" type="checkbox" id="t_stops[]" value="'.$s_id.'" /> '.$stopping_name.' </label>
                    </div> ';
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



   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_time_picker'].$basic_js_details_array['text_editor'];?>
<script>
$(function() {

  $('#i_date').datetimepicker({
	format: "DD-MM-YYYY HH:mm"
    });
 });
</script>
  </body>
</html>
