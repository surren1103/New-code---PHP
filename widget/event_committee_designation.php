<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$category_ref="Committee Designation";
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
 
  $act_name=$_POST['act_name'];
  $act_sname=$_POST['act_sname'];
  $act_id=$_POST['act_id'];
  $act_order=$_POST['act_order']; 

  $sql_change="UPDATE master_setup SET
  del=0 WHERE del=1 AND category='$category_ref'  ";
  mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change);

  for($i=0;$i<sizeof($act_name);$i++)
  {
  $act_order[$i]=addslashes($act_order[$i]);
  $act_name[$i]=addslashes($act_name[$i]);
  $act_sname[$i]=addslashes($act_sname[$i]); 
  if($act_id[$i]=='')
  {
  $sql_query="INSERT INTO master_setup( category, category_name, category_sname, category_order,   created_dt, created_ip, created_by) VALUES ('$category_ref', '$act_name[$i]', '$act_sname[$i]', '$act_order[$i]',   '$a_user_dt', '$a_user_ip', '$a_username') ";
  }
  else
  {
  $sql_query='UPDATE master_setup SET
  category= "'.$category_ref.'",
  category_name= "'.$act_name[$i].'",
  category_sname= "'.$act_sname[$i].'",
  category_order= "'.$act_order[$i].'", 
  del= "1",
  updated_by= "'.$a_username.'",
  updated_ip= "'.$a_user_ip.'",
  updated_dt = "'.$a_user_dt.'"
  where id ="'.$act_id[$i].'"';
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
 
    <?PHP 
    if($category_ref)
    {
    ?>
    <div class="form-group ">
    <div class="col-sm-8">
    <?PHP
     $subject_details='<table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
      <tr bgcolor="#CCCCCC">
      <td width="10%" >Order</td>
      <td width="50%" > Name</td>
      <td width="30%" > Short Name</td> 
      <td  width="10%"></td>
      </tr>';
     $sql_section='SELECT * FROM  master_setup WHERE category="'.$category_ref.'"  AND del!=0 ORDER BY category_order ASC';
       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
       if((mysqli_num_rows($result_section))==0)
       {
       $subject_details.='<tr>
        <td><input name="act_order[]" type="text" class="form-control" id="act_order[]" maxlength="6" value="1" /></td>
        <td><input name="act_name[]" type="text" class="form-control" id="act_name[]" maxlength="155" /></td>
        <td><input name="act_sname[]" type="text" class="form-control" id="act_sname[]" maxlength="70" /></td> 
        <td></td>
        </tr>';
       }
       else
       {
       $count=0;
    	   while(($row_section=mysqli_fetch_array($result_section))!=false)
    	   {
    		  $s_id=$row_section['id'];
    			$category_name=$row_section['category_name'];
    			$category_sname=$row_section['category_sname'];
    			$category_order=$row_section['category_order']; 
    			$del=$row_section['del'];
    			$category_name=stripslashes($category_name);
    			$category_sname=stripslashes($category_sname);
    			$sub_category=stripslashes($sub_category);
    			if($del==1)
    			$del_check=' checked="checked"';
    			else
    			$del_check='';
    		$subject_details.='<tr>
    		<td  ><input name="act_order[]" type="text" class="form-control" id="act_order[]" size="10" maxlength="6" value="'.$category_order.'" /></td>
              <td  ><input name="act_name[]" type="text" class="form-control" id="act_name[]" size="30" maxlength="155"  value="'.$category_name.'" />
    		  <input name="act_id[]" type="hidden" class="form-control" id="act_id[]"  value="'.$s_id.'" /> </td>
    		  <td  ><input name="act_sname[]" type="text" class="form-control" id="act_sname[]" size="20" maxlength="70"  value="'.$category_sname.'" />  </td>
               
         		  <td><a class="btn btn-sm btn-danger padding_8" title="Trash" id="inline_delete_'.$count.'" data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$s_id.'\'"><i class="icon-trash " ></i></a> </td>
    		  </tr>';
    		$count++;
    	   }
    	   }
     $subject_details.='</table>';

    echo $subject_details;
?>

                                          </div>
                                     
                                                             <div class="col-sm-8 text-right">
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

 }

</script>
  </body>
</html>
