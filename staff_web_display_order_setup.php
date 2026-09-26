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
  $sql_query='UPDATE staff_web_desg_order SET
  	del= "0",
  	updated_dt= "'.$a_user_dt.'",
  	updated_ip= "'.$a_user_ip.'",
  	updated_by= "'.$a_username.'"
  	where id = "'.$confirm.'"';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_query);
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
   $dept_id=$_POST['dept_name_ref'];
   $staff_id=$_POST['staff_name'];
   $desg_id=$_POST['desg_name'];
   $desg_order=$_POST['desg_order'];
  

  if($dept_id && is_numeric($dept_id))
  {
   
  for($i=0;$i<sizeof($staff_id);$i++)
  {
  $staff_id[$i]=addslashes(trim($staff_id[$i]));
  $desg_id[$i]=addslashes(trim($desg_id[$i]));
  $desg_order[$i]=addslashes($desg_order[$i]);

  if($id[$i]!="")
  {
  $sql_query='UPDATE staff_web_desg_order SET
  dept_id= "'.$dept_id.'",
  staff_id= "'.$staff_id[$i].'",
  desg_id= "'.$desg_id[$i].'",
  d_order= "'.$desg_order[$i].'",
  del= "1",
  updated_by= "'.$a_username.'",
  updated_ip= "'.$a_user_ip.'",
  updated_dt = "'.$a_user_dt.'"
  where id ="'.$id[$i].'"';
  }
  else
  {
  $sql_query="INSERT INTO staff_web_desg_order(dept_id , staff_id,desg_id, d_order, created_dt, created_ip, created_by) VALUES ('$dept_id', '$staff_id[$i]','$desg_id[$i]', '$desg_order[$i]','$a_user_dt', '$a_user_ip', '$a_username') ";
  }
  
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_query);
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
		  <div class="col-sm-12 student_container ">
           <div class="row ">
          <div class="col-sm-12">
       <div class="form">       
       <?PHP 
$last_sreport='';
$url_1=explode('?',$url_ref);
$url_2=explode('/',$url_1[0]);
$url_3=$url_2[sizeof($url_2)-1];
$sql_last_search="SELECT log_timestamp, log_username FROM log_tb WHERE del=1 AND log_page='".$url_3."' AND log_operation='Update'  ORDER BY log_timestamp DESC LIMIT 0,1";

$result_last_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_last_search);
if(mysqli_num_rows($result_last_search)>0)
{
 $row_last_search=mysqli_fetch_array($result_last_search);
 $last_search_date=date("d-m-Y H:i",strtotime($row_last_search[0]));
 $last_search_by=$row_last_search[1];
 $last_sreport.= ' Last Updated by <span style="color:#e44">'.ucfirst(strtolower($last_search_by)).'</span> on <span style="color:#e44">'.$last_search_date.'</span>';
}
?>
 <div class="form-group " style=" text-align:right;padding-right:20px;">
    <?PHP  echo $last_sreport ?>
     </div> 
       </div></div>
        </div></div>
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
              <label for="course_name" class="control-label col-sm-2">Department <span class="text-danger" >*</span></label>
              <div class="col-sm-3">
                  <select name="dept_name_ref" type="text" class="form-control" id="dept_name_ref"    onchange="this.form.submit()" >
                      <option value="">--Select Department--</option>
                      <?PHP
            		$r_dept_name='';
            		$r_dept_order='';
            		$r_dept_id='';
               $sql_section="SELECT * FROM staff_dept_master WHERE  del=1   ORDER BY d_order ASC";
               echo $sql_section;
               $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_section);
               while(($row_section=mysqli_fetch_array($result_section))!=false)
            	   {
            	 	 	$dept_id=$row_section['id'];
            	 	 	print_r($dept_id);
            			$dept_name=$row_section['name'];
                  $dept_order=$row_section['d_order'];

            			$dept_name=stripslashes($dept_name);

            		if(stripslashes($dept_name_ref)==$dept_id)
            		{
            		$r_dept_name=$dept_name;
            		$r_dept_order=$dept_order;
            		$r_dept_id=$dept_id;
            		echo '<option value='.$dept_id.' selected="selected" >'.$dept_id.' - '.$dept_name.'</option>';
            		}
            		else
            		echo '<option value='.$dept_id.' >'.$dept_id.' - '.$dept_name.'</option>';
            	   }
            	   

            ?>
                  </select>
              </div>
            
          </div>


    <?PHP

    if($r_dept_id )
    {

    ?>
    <div class="form-group ">
    <div class="col-sm-8">
<?PHP

     $subject_details='<table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
    	  <tr bgcolor="#CCCCCC">
          <td width="5%" bgcolor="#CCCCCC" >ID</td> 
           <td width="35%" height="30" bgcolor="#CCCCCC" >Staff</td>
          <td width="35%" height="30" bgcolor="#CCCCCC" >Designation</td>
          <td width="10%" height="30" bgcolor="#CCCCCC" >Order</td>
        
              </tr>';
  
    	 $sql_section="SELECT A.id,A.staff_name,B.id,B.name,A.staff_initial,A.staff_id FROM  staff_designation_tb AS C INNER JOIN staff_profile_tb AS A ON A.id=C.staff_id INNER JOIN staff_desg_master AS B ON B.id=C.designation  WHERE  A.del=1 AND B.del=1 AND C.del=1 AND C.department='$r_dept_id' AND is_academic=1 AND (A.job_category='255' OR A.job_category='257') AND  (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') ORDER BY B.d_order ASC";
    	//OR A.job_category='253'
       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_section);
       $count=0;
    	   while(($row_section=mysqli_fetch_array($result_section))!=false)
    	   {
           $staff_id=$row_section[0];
           $staff_name=$row_section[1];
           $desg_id=$row_section[2];
           $desg_name=$row_section[3];
        $staff_initial=$row_section[4];
           $staffid_id=$row_section[5];
           $r_id=$row_section[6];
           $staff_name=stripslashes($staffid_id.' - '.$staff_initial.'  '.$staff_name);
           $desg_name=stripslashes($desg_name);

 $sql_section_tb="SELECT id,d_order FROM  staff_web_desg_order  WHERE del=1 AND dept_id='$r_dept_id' AND desg_id='$desg_id'  AND staff_id='$staff_id' ";
 $result_section_tb=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_section_tb);
 $row_section_tb=mysqli_fetch_array($result_section_tb);
 $r_id=$row_section_tb[0];
 $r_order=$row_section_tb[1];


    		$subject_details.='<tr>
      <td>'.($count+1).'</td> 
      <td height="30"><input name="staff_name[]" type="hidden" class="form-control" id="staff_name[]" size="25" value="'.$staff_id.'" />'.$staff_name.'</td>
       <td height="30"><input name="desg_name[]" type="hidden" class="form-control" id="desg_name[]" size="25" value="'.$desg_id.'" />'.$desg_name.'
         <input name="id[]" type="hidden"  id="id[]" value="'.$r_id.'" /></td>
        <td height="30"><input name="desg_order[]" type="text" class="form-control" id="desg_order[]" size="5" value="'.$r_order.'" />
        		 </td>
        		  
                  </tr>';

    		$count++;
    	   }
    	  
     $subject_details.='</table>';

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
<script>


</script>
  </body>
</html>
