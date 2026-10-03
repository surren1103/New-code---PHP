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


$room_no=$_POST['room_no'];
$room_name=$_POST['room_name'];
$block_id=$_POST['block_id'];
$floor_name=$_POST['floor_name'];
$d_capacity=$_POST['d_capacity'];
$no_of_desk=$_POST['no_of_desk'];
$bed_count=$_POST['bed_count'];
$room_no=addslashes($room_no);
$row_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM hostel_rooms_tb WHERE  del=1 AND room_id="'.$room_no.'" '));
if($row_count==0)
{
$room_name =addslashes($room_name);
$block_id =addslashes($block_id);
$floor_name =addslashes($floor_name);
$bed_count =addslashes($bed_count);
$sql_query="INSERT INTO hostel_rooms_tb(room_id, room_name, block_id, 	floor_name, bed_count, created_dt, created_ip, created_by) VALUES ('$room_no', '$room_name', '$block_id', '$floor_name', '$bed_count', '$a_user_dt', '$a_user_ip', '$a_username') ";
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
 $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Wrong!</strong> Room No Already Exists...</div>';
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

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND id=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_ref=$row_c_academic['class_academic_year'];
$di_semester_enable=$row_c_academic['odd_even_sem'];

$room_sql=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT room_id FROM hostel_rooms_tb WHERE  del=1 ORDER BY  room_id+0 DESC');
$row_sql=mysqli_fetch_array($room_sql);
$final_roomid=$row_sql[0];
$final_roomid++;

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
                   		 <label for="block_id" class="control-label col-sm-2">Block <span class="text-danger" >*</span></label>
                   		 <div class="col-sm-3"> <select name="block_id" class="form-control" id="block_id" style="width:210px;" required><option value="">--Select--</option>
			<?PHP
               $sql_btype='SELECT DISTINCT(block_type) FROM hostel_blocks_tb WHERE  del=1 AND block_type IN ("hostel","quarters") ORDER BY block_type ASC';
               $result_btype=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_btype);
               while(($row_btype=mysqli_fetch_array($result_btype))!=false)
               {
                   $block_type_ref=$row_btype[0];

			   $sql_section_1='SELECT * FROM hostel_blocks_tb WHERE  del=1 AND block_type="'.$block_type_ref.'"  ORDER BY block_name ASC';
			   $result_section_1=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_1);
                  if(mysqli_num_rows($result_section_1)>0)
                  {
                       echo '<optgroup label="'.$block_type_ref.'">';
			   while(($row_section_1=mysqli_fetch_array($result_section_1))!=false)
			   {
				   $id=$row_section_1['id'];
				   $block_id=$row_section_1['block_id'];
				   $block_name=$row_section_1['block_name'];
				   echo '<option value="'.$id.'">'.stripslashes($block_id).' : '.stripslashes($block_name).'</option>';
			  }
                      echo '</optgroup>';
                 }
               }

			?>
			</select>
                   		 </div>
                    </div>
                     <div class="form-group ">
                     		<label for="room_no" class="control-label col-sm-2">Room No <span class="text-danger" >*</span></label>
                     		<div class="col-sm-3">
                     		<input name="room_no" type="text" class="form-control" id="room_no" size="25" value="<?PHP echo $final_roomid; ?>" required/>
                       		</div>
                       </div>

                     <div class="form-group ">
                       <label for="room_name" class="control-label col-sm-2">Room Name</label>
                             <div class="col-sm-3">
							<input name="room_name" type="text" class="form-control" id="room_name" size="25" value="" />
                                         </div>
                                      </div>
                <div class="form-group ">
				 <label for="floor_name" class="control-label col-sm-2">Floor </label>
				 <div class="col-sm-3"><input name="floor_name" type="text" class="form-control" id="floor_name" size="25" value="" /></div>
					  </div>
<div class="form-group ">
				 <label for="bed_count" class="control-label col-sm-2">Bed</label>
				 <div class="col-sm-3"> <input name="bed_count" type="text"  class="form-control" id="bed_count" size="15" value="" /></div>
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
