<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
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
  $attendance_type_ref=$_POST['attendance_type'];
  $staff_category=$_POST['staff_category'];
  $morning_in=$_POST['morning_in'];
  $morning_late=$_POST['morning_late'];
  $morning_permission=$_POST['morning_permission'];
  $morning_out=$_POST['morning_out'];
  $evening_in=$_POST['evening_in'];
  $evening_late=$_POST['evening_late'];
  $evening_permission=$_POST['evening_permission'];
  $evening_out=$_POST['evening_out'];

  $attendance_type_ref=addslashes($attendance_type_ref);
  $staff_category=addslashes($staff_category);
  $morning_in=addslashes($morning_in);
  $morning_late=addslashes($morning_late);
  $morning_permission=addslashes($morning_permission);
  $morning_out=addslashes($morning_out);
  $evening_in=addslashes($evening_in);
  $evening_late=addslashes($evening_late);
  $evening_permission=addslashes($evening_permission);
  $evening_out=addslashes($evening_out);

  if($morning_in) $morning_in=$morning_in.":00"; else $morning_in='00:00:00';
  if($morning_in) $morning_late=$morning_late.":00"; else $morning_late='00:00:00';
  if($morning_permission) $morning_permission=$morning_permission.":00"; else $morning_permission='00:00:00';
  if($morning_out) $morning_out=$morning_out.":00"; else $morning_out='00:00:00';
  if($evening_in) $evening_in=$evening_in.":00"; else $evening_in='00:00:00';
  if($evening_late) $evening_late=$evening_late.":00"; else $evening_late='00:00:00';
  if($evening_permission) $evening_permission=$evening_permission.":00"; else $evening_permission='00:00:00';
  if($evening_out) $evening_out=$evening_out.":00"; else $evening_out='00:00:00';

  if($attendance_type_ref=='Add New Time')
  {
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO basic_attendance_setup_tb(staff_category, morning_in, morning_late, morning_permission, morning_out, evening_in, evening_late, evening_permission, evening_out,  created_dt, created_ip, created_by) VALUES ('$staff_category', '$morning_in', '$morning_late', '$morning_permission', '$morning_out', '$evening_in', '$evening_late', '$evening_permission', '$evening_out',   '$a_user_dt', '$a_user_ip', '$a_username')");

  if($result)
  {
  $sql='SELECT id FROM basic_attendance_setup_tb WHERE del=1 AND staff_category="'.$staff_category.'" AND created_dt="'.$a_user_dt.'" AND created_ip="'.$a_user_ip.'" AND created_by="'.$a_username.'"  ORDER BY id DESC';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
  $row=mysqli_fetch_array($result);
  $attendance_type_ref=$row[0];
  }
  }
  else if(is_numeric($attendance_type_ref))
  {
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE basic_attendance_setup_tb SET
  staff_category= "'.$staff_category.'",
  morning_in= "'.$morning_in.'",
  morning_late= "'.$morning_late.'",
  morning_permission= "'.$morning_permission.'",
  morning_out= "'.$morning_out.'",
  evening_in= "'.$evening_in.'",
  evening_late= "'.$evening_late.'",
  evening_permission= "'.$evening_permission.'",
  evening_out= "'.$evening_out.'",
  updated_by= "'.$a_username.'",
  updated_ip= "'.$a_user_ip.'",
  updated_dt = "'.$a_user_dt.'"
  where id ="'.$attendance_type_ref.'"');
  }
  if($result)
  {
  ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful',$attendance_type_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are Updated...</div>';
  }
  }

}
if($attendance_type_ref=='')
$attendance_type_ref=$_POST['attendance_type'];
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



          <div class="form-group ">
              <label for="course_name" class="control-label col-sm-2">Category <span class="text-danger" >*</span></label>
              <div class="col-sm-3">
                <select name="attendance_type" id="attendance_type" class="form-control" onchange="this.form.submit()" >
            	  <option value="">--Select--</option>
            	  <?PHP
            	    $sql_cat='SELECT * FROM basic_attendance_setup_tb WHERE del=1 order by staff_category ASC';
            		$result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
            		if($attendance_type_ref=='Add New Time')
            		{
            		echo "<option value='Add New Time' selected='selected'>Add New Time</option>";
            		}
            		else
            		echo "<option value='Add New Time'>Add New Time</option>";
            		$ptStr=array();
            		while(($rows_cat = mysqli_fetch_array($result_cat)) != false)
            		{
            			$id_1=$rows_cat['id'];
            			$staff_category_1=$rows_cat['staff_category'];
            			$morning_in_1=$rows_cat['morning_in'];
            			$evening_in_1=$rows_cat['evening_in'];
            			$staff_category_1=stripslashes($staff_category_1);
            			$in_str=' ('.substr($morning_in_1,0,-3).'-'.substr($evening_in_1,0,-3).')';
            			if($attendance_type_ref==$id_1)
            			{
            			$ptStr['staff_category']=$rows_cat['staff_category'];
            			$ptStr['morning_in']=$rows_cat['morning_in'];
            			$ptStr['morning_late']=$rows_cat['morning_late'];
            			$ptStr['morning_permission']=$rows_cat['morning_permission'];
            			$ptStr['morning_out']=$rows_cat['morning_out'];
            			$ptStr['evening_in']=$rows_cat['evening_in'];
            			$ptStr['evening_late']=$rows_cat['evening_late'];
            			$ptStr['evening_permission']=$rows_cat['evening_permission'];
            			$ptStr['evening_out']=$rows_cat['evening_out'];

            			echo "<option value='$id_1' selected='selected'>$staff_category_1 $in_str</option>";
            			}
            			else
            			echo "<option value='$id_1'>$staff_category_1 $in_str</option>";
            		}

            		?>
                  </select>
              </div>
          </div>
    <?PHP

    if($attendance_type_ref)
    {

    ?>
	<div class="form-group "> <label for="staff_category" class="control-label col-sm-2">Category <span class="text-danger">*</span> </label> <div class="col-sm-3"> <input name="staff_category" type="text" class="form-control" id="staff_category" size="25" value="<?PHP echo stripslashes($ptStr['staff_category'])?>" /></div> </div>

	<div class="form-group "> <label for="morning_in" class="control-label col-sm-2">Morning In  </label> <div class="col-sm-1"><input name="morning_in" type="text" onkeyup="validateamount(this)" class="form-control" id="morning_in" size="5" value="<?PHP echo substr($ptStr['morning_in'],0,-3) ?>" placeholder="HH:MM"/></div></div>

	<div class="form-group "> <label for="morning_late" class="control-label col-sm-2">Morning late </label> <div class="col-sm-1"> <input name="morning_late" type="text" onkeyup="validateamount(this)" class="form-control" id="morning_late" size="5" value="<?PHP echo substr($ptStr['morning_late'],0,-3) ?>" placeholder="HH:MM"/></div> </div>

  <div class="form-group "> <label for="morning_permission" class="control-label col-sm-2">Morning Permission   </label> <div class="col-sm-1"> <input name="morning_permission" type="text" class="form-control" id="morning_permission" onkeyup="validateamount(this)" size="5" value="<?PHP echo substr($ptStr['morning_permission'],0,-3) ?>" placeholder="HH:MM"/></div> </div>

	<div class="form-group "> <label for="morning_out" class="control-label col-sm-2">Morning Out  </label> <div class="col-sm-1"> <input name="morning_out" type="text" class="form-control" id="morning_out" onkeyup="validateamount(this)" size="5" value="<?PHP echo substr($ptStr['morning_out'],0,-3) ?>" placeholder="HH:MM"/> </div> </div>

	<div class="form-group "> <label for="evening_in" class="control-label col-sm-2">Evening In  </label> <div class="col-sm-1"><input name="evening_in" type="text" onkeyup="validateamount(this)" class="form-control" id="evening_in" size="5" value="<?PHP echo substr($ptStr['evening_in'],0,-3) ?>" placeholder="HH:MM"/> </div> </div>

  <div class="form-group "> <label for="evening_late" class="control-label col-sm-2">Evening late  </label> <div class="col-sm-1"><input name="evening_late" type="text" onkeyup="validateamount(this)" class="form-control" id="evening_late" size="5" value="<?PHP echo substr($ptStr['evening_late'],0,-3) ?>" placeholder="HH:MM"/></div> </div>

	<div class="form-group "> <label for="evening_permission" class="control-label col-sm-2">Evening Permission  </label> <div class="col-sm-1"> <input name="evening_permission" type="text" class="form-control" id="evening_permission" onkeyup="validateamount(this)" size="5" value="<?PHP echo substr($ptStr['evening_permission'],0,-3) ?>" placeholder="HH:MM"/></div> </div>

	<div class="form-group "> <label for="evening_out" class="control-label col-sm-2">Evening Out </label> <div class="col-sm-1"> <input name="evening_out" type="text" class="form-control" id="evening_out" onkeyup="validateamount(this)" size="5" value="<?PHP echo substr($ptStr['evening_out'],0,-3) ?>" placeholder="HH:MM"/> </div> </div>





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
<script>
//////////////////////////Row Add//////////////////////////
function subject_addRow()
     {
          var tbl = document.getElementById('mySampleTable');
          var lastRow = tbl.rows.length;
          var iteration = lastRow;
          var row = tbl.insertRow(lastRow);
		  var i=iteration-1;
		  var cellTwo = row.insertCell(0);
	      var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
      el.name = 'act_order[]';
		  el.id = 'act_order[]';
		  el.value =iteration;
		  cellTwo.appendChild(el);


		  var cellTwo = row.insertCell(1);
	    var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
      el.name = 'act_name[]';
		  el.id = 'act_name[]';
		  cellTwo.appendChild(el);

		  var cellTwo = row.insertCell(2);
	    var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
      el.name = 'act_sname[]';
		  el.id = 'act_sname[]';
		  cellTwo.appendChild(el);

		  var cellTwo = row.insertCell(3);
	    var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
      el.name = 'sact_name[]';
		  el.id = 'sact_name[]';
		  cellTwo.appendChild(el);

      var cellTwo = row.insertCell(4);

 }

</script>
  </body>
</html>
