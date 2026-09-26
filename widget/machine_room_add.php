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
  $blocks_name=$_POST['blocks_name'];
  $room_no=$_POST['room_no'];
  $machine_name=$_POST['machine_name'];
  $machine_ip=$_POST['machine_ip'];
  $room_description=$_POST['room_description'];
  $block_name_ref=$_POST['block_name_ref'];


  $blocks_name=addslashes($blocks_name);
  $room_no=addslashes($room_no);
  $machine_name=addslashes($machine_name);
  $machine_ip=addslashes($machine_ip);
  $room_description=addslashes($room_description);
  $block_name_ref=addslashes($block_name_ref);
  if($block_name_ref=='add_new')
  {
  $sql_query="INSERT INTO blocks_tb(block_name, created_dt, created_ip, created_by) VALUES ('$blocks_name', '$a_user_dt', '$a_user_ip', '$a_username') ";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  if($result)
  {
  $sql_sel="SELECT id from blocks_tb WHERE block_name='$blocks_name' AND created_dt='$a_user_dt' AND created_ip='$a_user_ip' AND created_by='$a_username' AND del=1 ORDER BY created_dt DESC";
  $result_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sel);
  $row_sel=mysqli_fetch_array($result_sel);
  $block_name_ref=$row_sel[0];
  }
  }
  else if($block_name_ref && is_numeric($block_name_ref))
  {
  $sql_change="UPDATE blocks_tb SET
  block_name= '".$blocks_name."',
  updated_by= '".$a_username."',
  updated_ip= '".$a_user_ip."',
  updated_dt = '".$a_user_dt."'
  WHERE del =1 AND id= '".$block_name_ref."'";
  mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change);
  }

  if($block_name_ref && is_numeric($block_name_ref) && $room_no && $machine_name)
  {
  $sql_query="INSERT INTO rooms_tb(block_id , room_name, machine_id, machine_ip, remarks, created_dt, created_ip, created_by) VALUES ('$block_name_ref', '$room_no', '$machine_name', '$machine_ip', '$room_description', '$a_user_dt', '$a_user_ip', '$a_username') ";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  if($result)
  {
  $log_object=array($url_ref,'Update','Successful',$block_name_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
    $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are Updated...</div>';
  }
  else
  {
  $log_object=array($url_ref,'Update','Unsuccessful',$block_name_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
    $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Please try later...</div>';
  }



  }
}
if($block_name_ref==''){
$blocks_name=$_POST['block_name_ref'];
$blocks_name=addslashes($blocks_name);
$block_name_ref=$blocks_name;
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
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

            <div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
            <div class="modal-dialog">
            <div class="modal-content">
            <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
            <h4 class="modal-title">Confirm</h4>
            </div>
            <div class="modal-body">

            Are you sure to delete...

            </div>
            <div class="modal-footer">
            <button data-dismiss="modal" class="btn btn-default" type="button">Close</button>
            <input type="hidden" id="confirm" name="confirm" value=""/>
            <button class="btn btn-warning" type="submit" value="Confirm" name="delete" >Confirm</button>
            </div>
            </div>
            </div>
            </div>

          <div class="form-group ">
              <label for="block_name_ref" class="control-label col-sm-2">Block <span class="text-danger" >*</span></label>
              <div class="col-sm-3">
                  <select name="block_name_ref" type="text" class="form-control" id="block_name_ref"    onchange="call_fillTitle()" >
                      <option value="">--Select One--</option>
                      <?PHP
            		$r_blocks_name='';
            		$r_dept_order='';
            		$r_block_id='';
            		$r_hd_block_name='';

                if($block_name_ref=="add_new")
                {
               echo '<option value="add_new" selected="selected" >Add New Block</option>';
               }
               else
               echo '<option value="add_new" >Add New Block</option>';
               $sql_section='SELECT * FROM blocks_tb WHERE  del=1   ORDER BY block_name ASC';
               $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
               while(($row_section=mysqli_fetch_array($result_section))!=false)
            	   {
            	 	 	$block_id=$row_section['id'];
            			$blocks_name=$row_section['block_name'];

            			$blocks_name=stripslashes($blocks_name);

                  $r_hd_block_name.='<input type="hidden" id="blk_id_'.$block_id.'" value="'.$blocks_name.'" />';

            		if(stripslashes($block_name_ref)==$block_id)
            		{
            		$r_blocks_name=$blocks_name;
            		$r_dept_order=$dept_order;
            		$r_block_id=$block_id;
            		echo '<option value="'.$block_id.'" selected="selected" >'.$blocks_name.'</option>';
            		}
            		else
            		echo '<option value="'.$block_id.'" >'.$blocks_name.'</option>';
            	   }

            ?>
                  </select>
              </div>
              <div class="col-sm-3"><input name="blocks_name" type="text" class="form-control" id="blocks_name" size="25" value="<?PHP echo $r_blocks_name ?>" /> </div>
          </div>
 
    <div class="form-group "> <label for="room_no" class="control-label col-sm-2">Hall/Room No. <span class="text-danger">*</span> </label> <div class="col-sm-3"> <input name="room_no" type="text" class="form-control" id="room_no" required maxlength="255" /></div> </div>


    <div class="form-group "> <label for="machine_name" class="control-label col-sm-2">Machine ID (, separated) </label> <div class="col-sm-3"><input name="machine_name" type="text" class="form-control" id="machine_name"  maxlength="255" /> </div></div>

    <div class="form-group "> <label for="machine_ip" class="control-label col-sm-2">IP Address </label> <div class="col-sm-3"><input name="machine_ip" type="text" class="form-control" id="machine_ip"  maxlength="15" /> </div></div>

    <div class="form-group "> <label for="room_description" class="control-label col-sm-2">Description </label> <div class="col-sm-3"><textarea name="room_description" class="form-control" id="room_description"></textarea></div></div>


								   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>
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
  <?PHP echo $r_hd_block_name ?>
<span id="update_script">  </span>
<?PHP   echo $basic_js_details_array['basic']; ?>

<script>
function call_fillTitle()
{
var cval=$("#block_name_ref").val();
$("#blocks_name").val('');
if(cval && cval!='add_new')
$("#blocks_name").val($("#blk_id_"+cval).val())


}
</script>
  </body>
</html>
