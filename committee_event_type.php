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

  if($_POST['delete']=='Confirm')
  {
  $confirm=$_POST['confirm'];
  $sql_query='UPDATE master_setup SET
  	del= "0",
  	updated_dt= "'.$a_user_dt.'",
  	updated_ip= "'.$a_user_ip.'",
  	updated_by= "'.$a_username.'"
  	where id = "'.$confirm.'" AND category="Event Type" '; 
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  if($result)
  {
  $report='<div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are deleted...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Delete','Successful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
  else
  {
  $report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Delete','Unsuccessful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
  }
  else if($_POST['Submit']=='Update')
  {
  $id=$_POST['id'];
  $dept_name_ref=$_POST['dept_name_ref'];
  $dept_name=$_POST['dept_name'];
  $dept_order=$_POST['dept_order'];
  $etype_tmp=$_POST['etype']; 
  $dept_name=addslashes(trim($dept_name));
  $etype_name=implode(',', $etype_tmp);
  
  if($dept_name_ref=='add_new')
  {
      $sql_query="INSERT INTO master_setup(category, category_name, category_order, sub_category, created_dt, created_ip, created_by) VALUES 
      ('Event Type', '$dept_name', '$dept_order', '$etype_name', '$a_user_dt', '$a_user_ip', '$a_username') ";
      $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);  
  }
  else if($dept_name_ref && is_numeric($dept_name_ref))
  {
      $sql_change="UPDATE master_setup SET
      category_name= '".$dept_name."',
      category_order= '".$dept_order."',
      sub_category= '".$etype_name."',
      updated_by= '".$a_username."',
      updated_ip= '".$a_user_ip."',
      updated_dt = '".$a_user_dt."'
       WHERE del =1 AND id= '".$dept_name_ref."' AND category='Event Type' ";
      $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change);  
  } 
  if($result)
  {
  $log_object=array($url_ref,'Update','Successful',$dept_name,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
    $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are Updated...</div>';
  } 
  }
  }
if($dept_name_ref==''){
$dept_name=$_POST['dept_name_ref'];
$dept_name=addslashes($dept_name);
$dept_name_ref=$dept_name;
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
              <label for="course_name" class="control-label col-sm-2">Event Type <span class="text-danger" >*</span></label>
              <div class="col-sm-3">
                  <select name="dept_name_ref" type="text" class="form-control" id="dept_name_ref"    onchange="this.form.submit()" >
                      <option value="">--Select One--</option>
                      <?PHP
            		$r_dept_name='';
            		$r_dept_cat=array();
            		$r_dept_order='';
            		$r_dept_id='';
                    $sql_section='SELECT * FROM  master_setup WHERE category="Event Type"  AND del=1 ORDER BY category_order ASC'; 
                    $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                    while(($row_section=mysqli_fetch_array($result_section))!=false)
            	    {
            	 	 	$dept_id=$row_section['id'];
            			$dept_name=$row_section['category_name'];
                        $dept_order=$row_section['category_order']; 
                        $sub_category=$row_section['sub_category'];
            			$dept_name=stripslashes($dept_name); 
                		if(stripslashes($dept_name_ref)==$dept_id)
                		{
                		$r_dept_name=$dept_name;
                		$r_dept_order=$dept_order;
                		$r_dept_id=$dept_id;
                		$r_dept_cat=explode(',',$sub_category);
                		echo '<option value="'.$dept_id.'" selected="selected" >'.$dept_name.'</option>';
                		}
                		else
                		echo '<option value="'.$dept_id.'" >'.$dept_name.'</option>';
            	    }
            	    if($dept_name_ref=="add_new"){
            		    echo '<option value="add_new" selected="selected" >Add New</option>';
            	    }
            	    else
            		    echo '<option value="add_new" >Add New</option>';

            ?>
                  </select>
              </div>
              <div class="col-sm-3"><input name="dept_name" type="text" class="form-control" id="dept_name" size="25" value="<?PHP echo $r_dept_name ?>" /> </div>
          </div>


          <div class="form-group ">
              <label for="course_name" class="control-label col-sm-2">Order <span class="text-danger" >*</span></label>
              <div class="col-sm-2"><input name="dept_order" type="text" class="form-control" id="dept_order" size="5" value="<?PHP echo $r_dept_order ?>" /> </div>
          </div> 
    <?PHP 
        if($r_dept_id || $dept_name_ref=="add_new")
        { 
    ?>
    <div class="form-group ">
    <div class="col-sm-6">
    <?PHP 
        $event_type_list=array("Participants", "Sponsors", "Budget", "To-Do List", "Circular", "Chief Guest", "Agenda", "Meeting Agenda", 
        "Minutes of Meeting", "Media Content", "Gallery", "Resources", "Status", "Event Logo" , "Attendance", "Certificate");
        $subject_details='<table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
        <tr bgcolor="#CCCCCC">
        <td width="10%" bgcolor="#CCCCCC" >S. No.</td>
        <td width="60%" height="30" bgcolor="#CCCCCC" >Type</td>
        <td width="30%" height="30" bgcolor="#CCCCCC" > Enable</td>   </tr>';
        $count=0;
        foreach($event_type_list as $etype)
        {  
           $subject_details.='<tr>
          <td height="30">'.(++$count).'</td> 
          <td>'.$etype.'</td>
          <td><label> <input name="etype[]" type="checkbox"  id="etype[]" value="'.$etype.'" '.(in_array($etype,$r_dept_cat)==true?'checked':'').' /> Enable </label> </td> 
          </tr>'; 
        } 
        $subject_details.='</table>';
    
        echo $subject_details;
    ?> 
    </div>        
        </div>
	   <div class="form-group"  id="f_status">
            <div class="col-sm-offset-2 col-sm-10">
                <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>
                <?PHP  if($r_dept_id){ ?> 
                 &nbsp; &nbsp; <a class="btn btn-sm btn-danger padding_8" title="Trash"  data-toggle="modal" href="#myModal2" onClick="document.getElementById('confirm').value='<?PHP echo $r_dept_id ?>'">Delete</a>
                <?PHP } ?>
				<input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
            </div>
        </div>
<?PHP } ?>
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
<?PHP   echo $basic_js_details_array['basic']; ?>
 
  </body>
</html>
