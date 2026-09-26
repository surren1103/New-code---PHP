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
  $id=$_POST['id'];
  $dept_name=$_POST['dept_name'];
  $dept_order=$_POST['dept_order'];
  $task_type_id=$_POST['task_type_id'];
  $dept_name_ref=$_POST['dept_name_ref'];
  $dept_name=addslashes(trim($dept_name));
  if($dept_name_ref=='add_new')
  {
     $client_id=date('dmY').rand(1001,9999); 
  $sql_query="INSERT INTO t_client_master(client_name , client_id,  created_dt, created_ip, created_by) VALUES ('$dept_name', '$client_id', '$a_user_dt', '$a_user_ip', '$a_username') ";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  if($result)
  {
  $sql_sel="SELECT id from t_client_master WHERE client_name='$dept_name' AND created_dt='$a_user_dt' AND created_ip='$a_user_ip' AND created_by='$a_username' AND del=1 ORDER BY created_dt DESC";
  $result_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sel);
  $row_sel=mysqli_fetch_array($result_sel);
  $dept_name_ref=$row_sel[0];
  }

  }
  else if($dept_name_ref && is_numeric($dept_name_ref))
  {
  $sql_change="UPDATE t_client_master SET
  client_name= '".$dept_name."',
  updated_by= '".$a_username."',
  updated_ip= '".$a_user_ip."',
  updated_dt = '".$a_user_dt."'
   WHERE del =1 AND id= '".$dept_name_ref."'";
  mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change);

  $sql_change="UPDATE t_client_master_type SET
  del=0,
  updated_by= '".$a_username."',
  updated_ip= '".$a_user_ip."',
  updated_dt = '".$a_user_dt."'
   WHERE del =1 AND task_category_id= '".$dept_name_ref."'";
  mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change);
  }

  if($dept_name_ref && is_numeric($dept_name_ref))
  {
  for($i=0;$i<sizeof($task_type_id);$i++)
  {
 $sql_count=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id from t_client_master_type WHERE task_category_id='$dept_name_ref' AND task_type_id='$task_type_id[$i]'");
  $result_count=mysqli_num_rows($sql_count);
     if($result_count==0)
  {
  $sql_query="INSERT INTO t_client_master_type(task_category_id , task_type_id,  created_dt, created_ip, created_by) VALUES ('$dept_name_ref', '$task_type_id[$i]', '$a_user_dt', '$a_user_ip', '$a_username') ";
  }
  else
  {
  $sql_query='UPDATE t_client_master_type SET
  del= "1",
  updated_by= "'.$a_username.'",
  updated_ip= "'.$a_user_ip.'",
  updated_dt = "'.$a_user_dt.'"
  where task_category_id="'.$dept_name_ref.'" AND task_type_id="'.$task_type_id[$i].'"';
  }   

  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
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
              <label for="course_name" class="control-label col-sm-2">Task Category <span class="text-danger" >*</span></label>
              <div class="col-sm-3">
                  <select name="dept_name_ref" type="text" class="form-control" id="dept_name_ref"    onchange="this.form.submit()" >
                      <option value="">--Select One--</option>
                      <?PHP
            		$r_dept_name='';
            		$r_dept_order='';
            		$r_dept_id='';
               $sql_section='SELECT * FROM t_client_master WHERE  del=1   ORDER BY client_name ASC';
               $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
               while(($row_section=mysqli_fetch_array($result_section))!=false)
            	   {
            	 	 	$dept_id=$row_section['id'];
            			$dept_name=$row_section['client_name'];
                

            			$dept_name=stripslashes($dept_name);

            		if(stripslashes($dept_name_ref)==$dept_id)
            		{
            		$r_dept_name=$dept_name;
            		$r_dept_order=$dept_order;
            		$r_dept_id=$dept_id;
            		echo '<option value="'.$dept_id.'" selected="selected" >'.$dept_name.'</option>';
            		}
            		else
            		echo '<option value="'.$dept_id.'" >'.$dept_name.'</option>';
            	   }
            	   if($dept_name_ref=="add_new")
            	   {
            		echo '<option value="add_new" selected="selected" >Add New</option>';
            		}
            		else
            		echo '<option value="add_new" >Add New</option>';

            ?>
                  </select>
              </div>
              <div class="col-sm-3"><input name="dept_name" type="text" class="form-control" id="dept_name" size="25" value="<?PHP echo $r_dept_name ?>" /> </div>
          </div>


          <div class="form-group " style="display:none">
              <label for="course_name" class="control-label col-sm-2">Dept. Order <span class="text-danger" >*</span></label>
              <div class="col-sm-2"><input name="dept_order" type="text" class="form-control" id="dept_order" size="5" value="<?PHP echo $r_dept_order ?>" /> </div>
          </div>

    <?PHP

    if($r_dept_id || $dept_name_ref=="add_new")
    {

    ?>
    <div class="form-group ">
    <div class="col-sm-8">
<?PHP
//$task_type_array=array();
$sql_tt=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM t_client_master_type WHERE del=1  AND task_category_id = "'.$r_dept_id.'" '); 
while(($row_tt=mysqli_fetch_array($sql_tt))!=false)
{			
$tt_id=$row_tt['id']; 
$tt_type=$row_tt['task_type_id']; 
$task_type_array[].=$tt_type;
}
     $subject_details='<table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable"><tr><td>';
     
      $sql_academic='SELECT id, title FROM  t_task_type WHERE del=1 AND t_type="worktype" ORDER BY t_order ASC';
	  $result_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_academic);
	  $counter=0;
	  while(($row_academic=mysqli_fetch_array($result_academic))!=false)
	  {
    $type_id=$row_academic[0];
    $type_name=$row_academic[1];
    
$c1=''; 
if (in_array($type_id, $task_type_array)) 
$c1='checked';
else
$c1='';



		$subject_details.= "<div style='float:left;'><table width='200px'><tr><td width='10'><input id='task_type_id$counter' name='task_type_id[]' value='$type_id' type='checkbox' $c1 /></td>
		<td width='140'>$type_name</td></tr></table></div>";
		

   	++$counter;
	  }
     

     $subject_details.='</td></tr></table>';

    echo $subject_details;
?>

                                          </div> 
                              
</div>
								   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>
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
