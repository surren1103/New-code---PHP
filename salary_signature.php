<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['delete']=='Confirm')
  {
  $confirm=$_POST['confirm'];
  $sql_query='UPDATE signature_setup SET
  	del= "0",
  	updated_dt= "'.$a_user_dt.'",
  	updated_ip= "'.$a_user_ip.'",
  	updated_by= "'.$a_username.'"
  	where id = "'.$confirm.'"';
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

  $category=$_POST['category'];
  $s_id=$_POST['s_id'];
  $s_order=$_POST['s_order'];
  $s_designation=$_POST['s_designation'];
  $hd_s_signature=$_POST['hd_s_signature'];
  $s_ref_name=$_POST['ref_name'];




  $sql_change="UPDATE signature_setup SET
  del=0 WHERE del=1 AND category='$category'  ";
  mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change);

  for($i=0;$i<sizeof($s_designation);$i++)
  {
  $s_order[$i]=addslashes($s_order[$i]);
  $s_designation[$i]=addslashes($s_designation[$i]);
  $s_id[$i]=addslashes($s_id[$i]);
  $s_ref_name[$i]=addslashes($s_ref_name[$i]);


  $attach_condition1 = $_FILES['s_signature']['name'][$i];
  $attachment=addslashes($hd_s_signature[$i]);
  /*********************Upload Condition One*********************/
  if( $attach_condition1 !="")
  {
  $path_info = pathinfo($_FILES['s_signature']['name'][$i]);
  $fileSize = $_FILES['s_signature']['size'][$i];
  $fileSize= $fileSize/1024;
  if($fileSize<2048)
  {
  if (in_array(strtolower($path_info['extension']),array('jpeg','gif','jpg', 'png'))==true)
  {
  //generate random number
  $random_digit=date('dmyHis').rand('1000','9999').'.';
  $new_file_name=$random_digit.strtolower($path_info['extension']);
  $path= "files/stf_signature/".$new_file_name;
  if(copy($_FILES['s_signature']['tmp_name'][$i], $path))
  {
  $attachment =$new_file_name;
  }
  }
  }
  }


  if($s_id[$i]=='')
  {
  $sql_query="INSERT INTO signature_setup( category, ref_name, staff_name, staff_designation, staff_order,  created_dt, created_ip, created_by) VALUES ('$category', '$s_ref_name[$i]', '$attachment', '$s_designation[$i]', '$s_order[$i]', '$a_user_dt', '$a_user_ip', '$a_username') ";
  }
  else
  {
  $sql_query='UPDATE signature_setup SET
  category= "'.$category.'",
  ref_name= "'.$s_ref_name[$i].'",
  staff_name= "'.$attachment.'",
  staff_designation= "'.$s_designation[$i].'",
  staff_order= "'.$s_order[$i].'",
  del= "1",
  updated_by= "'.$a_username.'",
  updated_ip= "'.$a_user_ip.'",
  updated_dt = "'.$a_user_dt.'"
  where id ="'.$s_id[$i].'"';
  }
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  if($result)
  {
   ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are Updated...</div>';
  }
  }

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
          <label for="course_name" class="control-label col-sm-2">Category <span class="text-danger" >*</span></label>
          <div class="col-sm-3">
          <select name="category" id="category" class="form-control" onchange="this.form.submit()" >
          <option value="">--Select--</option>
          <option value="progress card" <?PHP if($_POST['category']=="progress card") echo 'selected'; ?>>Progress Card</option>
          </select>
          </div>
          </div>
    <?PHP
    $category=$_POST['category'];
    if($category)
    {
    ?>
    <div class="form-group ">
    <div class="col-sm-7">
    <?PHP
     $subject_details='<table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
      <tr bgcolor="#CCCCCC">
      <td width="10%">Enable</td>
      <td width="20%"> Ref.ID</td>
      <td width="30%"> Designation</td>
      <td width="30%"> Signature</td>
      <td width="10%"></td>
      </tr>';
     $sql_section='SELECT * FROM  signature_setup WHERE category="'.$category.'"  AND del!=0 ORDER BY ref_name ASC';
       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
       if((mysqli_num_rows($result_section))==0)
       {
       $subject_details.='<tr>
        <td><input name="s_order[0]" type="checkbox"  id="s_order[]"  value="1" checked /></td>
        <td><input name="ref_name[]" type="text" class="form-control" id="ref_name[]" maxlength="70" /></td>
        <td><input name="s_designation[]" type="text" class="form-control" id="s_designation[]" maxlength="155" /></td>
        <td><input name="s_signature[]" type="file" class="form-control" id="s_signature[]" /></td>
        <td></td>
        </tr>';
       }
       else
       {
       $count=0;
    	   while(($row_section=mysqli_fetch_array($result_section))!=false)
    	   {
    		  $s_id=$row_section['id'];
    			$staff_name=$row_section['staff_name'];
    			$staff_designation=$row_section['staff_designation'];
    			$staff_order=$row_section['staff_order'];
    			$ref_name=$row_section['ref_name'];
    			$del=$row_section['del'];
    			$staff_name=stripslashes($staff_name);
    			$staff_designation=stripslashes($staff_designation);
    			$sub_category=stripslashes($sub_category);
    			$ref_name=stripslashes($ref_name);



    		$subject_details.='<tr>
           <td>
           <input name="s_id[]" type="hidden" value="'.$s_id.'"  />
           <input name="s_order['.$count.']" type="checkbox"  id="s_order[]"  value="1" '.($staff_order==1?'checked':'').' /></td>
           <td><input name="ref_name[]" type="text" class="form-control" id="ref_name[]" maxlength="70" value="'.$ref_name.'" /></td>

           <td><input name="s_designation[]" type="text" class="form-control" id="s_designation[]" maxlength="155" value="'.$staff_designation.'" /></td>

           <td><input name="s_signature[]" type="file" class="form-control" id="s_signature[]"  />
           <input name="hd_s_signature[]" type="hidden" value="'.$staff_name.'"  /> '.
           ($staff_name?'<img src="files/stf_signature/'.$staff_name.'" width="30" height="20"/>':'').' </td>

           <td><a class="btn btn-sm btn-danger padding_8" title="Trash" data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$s_id.'\'"><i class="icon-trash " ></i></a> </td>
    		  </tr>';
    		$count++;
    	   }
    	   }
     $subject_details.='</table>';

    echo $subject_details;
?>

                                          </div>

                                                             <div class="col-sm-6 text-right">
                                    <input name="button3" type="button" class="btn btn-sm btn-info" onclick="subject_addRow()" value="+" />  </div>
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
     el.type = 'checkbox';
     el.name = 's_order['+i+']';
     el.value =1;
     el.checked =true;
     cellTwo.appendChild(el);

     var cellTwo = row.insertCell(1);
     var el = document.createElement('input');
     el.type = 'text';
     el.className = 'form-control';
     el.name = 'ref_name[]';
     el.id = 'ref_name[]';
     cellTwo.appendChild(el);

     var cellTwo = row.insertCell(2);
     var el = document.createElement('input');
     el.type = 'text';
     el.className = 'form-control';
     el.name = 's_designation[]';
     el.id = 's_designation[]';
     cellTwo.appendChild(el);

     var cellTwo = row.insertCell(3);
     var el = document.createElement('input');
     el.type = 'file';
     el.className = 'form-control';
     el.name = 's_signature[]';
     el.id = 's_signature[]';
     cellTwo.appendChild(el);

     var cellTwo = row.insertCell(4);
}

</script>
  </body>
</html>
