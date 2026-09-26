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
  $sql_query='UPDATE fee_label_master SET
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
    $fee_name=$_POST['fee_name'];
    $fee_sname=$_POST['fee_sname'];
    $a_id=$_POST['a_id'];
    $fee_order=$_POST['fee_order'];
    $fee_scholar=$_POST['fee_scholar'];
    $fee_valid=$_POST['fee_valid'];

    $sql_update="UPDATE fee_label_master SET
    del=0,
    updated_dt='$a_user_dt',
    updated_ip='$a_user_ip',
    updated_by='$a_username'
    WHERE del=1";
    mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_update);

    for($i=0;$i<sizeof($fee_name);$i++)
    {
    $fee_name[$i]=addslashes($fee_name[$i]);
    $fee_sname[$i]=addslashes($fee_sname[$i]);
    $fee_scholar[$i]=addslashes($fee_scholar[$i]);
    $fee_valid[$i]=addslashes($fee_valid[$i]);

    if($a_id[$i]=='')
    {
    if($fee_name[$i]!='')
    {
     $sql_update="INSERT INTO fee_label_master (fee_name, fee_sname, fee_order, is_scholar, is_valid, created_dt ,created_ip ,created_by ) VALUES 
     ( '$fee_name[$i]', '$fee_sname[$i]',  '$fee_order[$i]', '$fee_scholar[$i]', '$fee_valid[$i]', '$a_user_dt', '$a_user_ip', '$a_username');";
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_update);
    }

    }
    else
    {
    $sql_update="UPDATE fee_label_master SET
    del=1,
    fee_name='$fee_name[$i]',
    fee_sname='$fee_sname[$i]',
    fee_order='$fee_order[$i]',
    is_scholar='$fee_scholar[$i]',
    is_valid='$fee_valid[$i]',
    updated_dt='$a_user_dt',
    updated_ip='$a_user_ip',
    updated_by='$a_username'
    WHERE id='$a_id[$i]'";
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_update);
    }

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
    <div class="col-sm-8">
<?PHP

     $subject_details='<table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
    	  <tr bgcolor="#CCCCCC">
          <td width="20%" nowrap="nowrap" >Order </td>
          <td width="30%" nowrap="nowrap" >Fee Name </td>
          <td width="20%" height="30" >Fee Short Name</td>
          <td width="10%" height="30" >Scholarship Option</td>
          <td width="20%" height="30" >Enable if Previous Fee Paid</td>
          <td  width="10%" ></td>
              </tr>';
      $sql_section='SELECT * FROM  fee_label_master WHERE del=1 ORDER BY fee_order ASC';
       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
       if((mysqli_num_rows($result_section))==0)
       {

          $subject_details.='<tr>
          <td ><input name="fee_order[]" type="text" class="form-control" id="fee_order[]"   maxlength="2" value="1" /></td>
          <td ><input name="fee_name[]" type="text" class="form-control" id="fee_name[]"   maxlength="155" /></td>
          <td ><input name="fee_sname[]" type="text" class="form-control" id="fee_sname[]"   maxlength="70" /></td>
          <td ><input name="fee_scholar[0]" type="checkbox"  id="fee_scholar[0]"   value="1" /></td>
          <td ><input name="fee_valid[0]" type="checkbox"  id="fee_valid[0]"   value="1" /></td>
          <td  ></td>
          </tr>';
       }
       else
       {
       $count=0;
    	   while(($row_section=mysqli_fetch_array($result_section))!=false)
    	   {

      		  $s_id=$row_section['id'];
          	$fee_name=$row_section['fee_name'];
          	$fee_sname=$row_section['fee_sname'];
          	$is_scholar=$row_section['is_scholar'];
          	$is_valid=$row_section['is_valid'];
          	$fee_order=$row_section['fee_order'];
      			$fee_name=stripslashes($fee_name);
      			$fee_sname=stripslashes($fee_sname);
      			$fee_order=stripslashes($fee_order);


            $subject_details.='<tr>
            <td ><input name="a_id[]" type="hidden"  id="a_id[]"  value="'.$s_id.'" />
            <input name="fee_order[]" type="text" class="form-control" id="fee_order[]"   maxlength="2" value="'.$fee_order.'" /></td>
            <td ><input name="fee_name[]" type="text" class="form-control" id="fee_name[]"   maxlength="155"  value="'.$fee_name.'"  /></td>
            <td ><input name="fee_sname[]" type="text" class="form-control" id="fee_sname[]"   maxlength="70"  value="'.$fee_sname.'"  /></td>
            <td ><input name="fee_scholar['.$count.']" type="checkbox"  id="fee_scholar['.$count.']"   value="1" '.($is_scholar==1?'checked':'').' /></td>
          <td ><input name="fee_valid['.$count.']" type="checkbox"  id="fee_valid['.$count.']"   value="1" '.($is_valid==1?'checked':'').' /></td>
            <td  ><a class="btn btn-sm btn-danger padding_8" title="Trash" data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$s_id.'\'"><i class="icon-trash " ></i></a></td>
            </tr>';

    		$count++;
    	   }
    	   }
     $subject_details.='</table>';

    echo $subject_details;
?>

                                          </div>
                            
                                                             <div class="col-sm-7 text-right">
<input name="button3" type="button" class="btn btn-sm btn-info" onclick="subject_addRow()" value="+" />  </div>
</div>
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
		  row.style.verticalAlign ='top';

     	  var i=iteration-1;

		  var cellTwo = row.insertCell(0);
      cellTwo.innerHTML='<input name="fee_order[]" type="text" class="form-control" id="fee_order[]"   maxlength="2" value="'+iteration+'" />';

      var cellTwo = row.insertCell(1);
      cellTwo.innerHTML='<input name="fee_name[]" type="text" class="form-control" id="fee_name[]"   maxlength="155" />';

		   var cellTwo = row.insertCell(2);
       cellTwo.innerHTML='<input name="fee_sname[]" type="text" class="form-control" id="fee_sname[]"   maxlength="70" />';
         
        var cellTwo = row.insertCell(3);
       cellTwo.innerHTML='<input name="fee_scholar['+i+']" type="checkbox" id="fee_scholar['+i+']"    value="1" />';
       
        var cellTwo = row.insertCell(4);
       cellTwo.innerHTML='<input name="fee_valid['+i+']" type="checkbox" id="fee_valid['+i+']"    value="1" />';
         
          
         


     }

</script>
  </body>
</html>
