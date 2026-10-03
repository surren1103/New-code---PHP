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
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['delete']=='Confirm')
  {
  $confirm=$_POST['confirm'];
  $sql_query='UPDATE basic_cron_email SET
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
  $id=$_POST['id'];
  $dept_name=$_POST['dept_name'];
  $c_status=$_POST['c_status'];
  $c_day=$_POST['c_day'];
  $desg_name=$_POST['desg_name'];
  $desg_mobile=$_POST['desg_mobile'];
  $dept_name_ref=$_POST['dept_name_ref'];


  $dept_name=addslashes(trim($dept_name));
  $c_status=addslashes(trim($c_status));
  $c_day=addslashes(trim($c_day));


  $sql_change="UPDATE basic_cron_tb SET
  c_title = '".$dept_name."',
  c_status = '".$c_status."',
  cron_day = '".$c_day."',
  updated_by= '".$a_username."',
  updated_ip= '".$a_user_ip."',
  updated_dt = '".$a_user_dt."'
   WHERE del =1 AND id= '".$dept_name_ref."'";
  mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change);

  $sql_change="UPDATE basic_cron_email SET
  del=0,
  updated_by= '".$a_username."',
  updated_ip= '".$a_user_ip."',
  updated_dt = '".$a_user_dt."'
   WHERE del =1 AND cron_id= '".$dept_name_ref."'";
  mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change);


  if($dept_name_ref && is_numeric($dept_name_ref))
  {
  for($i=0;$i<sizeof($desg_name);$i++)
  {
  $desg_name[$i]=addslashes(trim($desg_name[$i]));
  $desg_mobile[$i]=addslashes($desg_mobile[$i]);
  if($id[$i]=='')
  {
  $sql_query="INSERT INTO basic_cron_email(cron_id , email_name, mobile_no , updated_dt, updated_ip, updated_by)
  VALUES ('$dept_name_ref', '$desg_name[$i]', '$desg_mobile[$i]','$a_user_dt', '$a_user_ip', '$a_username') ";
  }
  else
  {
  $sql_query='UPDATE basic_cron_email SET
  email_name= "'.$desg_name[$i].'",
  mobile_no= "'.$desg_mobile[$i].'",
  del= "1",
  updated_by= "'.$a_username.'",
  updated_ip= "'.$a_user_ip.'",
  updated_dt = "'.$a_user_dt.'"
  where id ="'.$id[$i].'"';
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
              <label for="course_name" class="control-label col-sm-2">Cron Type <span class="text-danger" >*</span></label>
              <div class="col-sm-3">
                  <select name="dept_name_ref" type="text" class="form-control" id="dept_name_ref"    onchange="this.form.submit()" >
                      <option value="">--Select One--</option>
                      <?PHP
            		$r_dept_name='';
            		$r_c_status='';
            		$r_c_day='';
               $sql_section='SELECT * FROM basic_cron_tb WHERE  del=1  AND id!=1 ORDER BY id ASC';
               $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
               while(($row_section=mysqli_fetch_array($result_section))!=false)
            	   {
            	 	 	$dept_id=$row_section['id'];
            			$dept_name=$row_section['c_title'];
                  $d_c_status=$row_section['c_status'];
                  $d_cron_day=$row_section['cron_day'];





            			$dept_name=stripslashes($dept_name);

            		if(stripslashes($dept_name_ref)==$dept_id)
            		{
            		$r_dept_name=$dept_name;
            		$r_dept_id=$dept_id;
                $r_c_status=$d_c_status;
                $r_c_day=$d_cron_day;

            		echo '<option value="'.$dept_id.'" selected="selected" >'.$dept_name.'</option>';
            		}
            		else
            		echo '<option value="'.$dept_id.'" >'.$dept_name.'</option>';
            	   }

            ?>
                  </select>
              </div>
              <div class="col-sm-3"><input name="dept_name" type="text" class="form-control" id="dept_name" size="25" value="<?PHP echo $r_dept_name ?>" /> </div>
          </div>


          <div class="form-group ">
              <label for="c_status" class="control-label col-sm-2">Status <span class="text-danger" >*</span></label>
              <div class="col-sm-2">
                <input name="c_status" type="checkbox"   id="c_status"  value="1" <?PHP echo ($r_c_status==1?"checked":""); ?> /> Yes </div>
          </div>

          <div class="form-group ">
              <label for="c_day" class="control-label col-sm-2">Time <span class="text-danger" >*</span></label>
              <div class="col-sm-2">
                <select name="c_day" id="c_day" class="form-control">';
                <?PHP
                for($i=0;$i<24;$i++)
                {
                  $j=str_pad($i, 2, "0", STR_PAD_LEFT);
                  if($j==$r_c_day)
                  echo '<option value="'.$j.'" selected>'.$j.'</option>';
                  else
                  echo '<option value="'.$j.'">'.$j.'</option>';
                }
                ?> </select>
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
          <td width="10%" bgcolor="#CCCCCC" >S. No.</td>
          <td width="35%" height="30" bgcolor="#CCCCCC" >Name</td>
          <td width="35%" height="30" bgcolor="#CCCCCC" >Mobile</td>
          <td width="20%" height="30" bgcolor="#CCCCCC" >Del</td>
              </tr>';
    	  $sql_section="SELECT * FROM  basic_cron_email WHERE  del=1 AND cron_id='$r_dept_id' ORDER BY id ASC";
       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
       if((mysqli_num_rows($result_section))==0)
       {

          $subject_details.='<tr>
          <td height="30">1</td>
          <td><input name="desg_name[]" type="text" class="form-control" id="desg_name[]" size="255" /></td>
          <td><input name="desg_mobile[]" type="text" class="form-control" id="desg_mobile[]" size="255" /></td>
      	  <td>&nbsp;</td>
          </tr>';
       }
       else
       {
       $count=0;
    	   while(($row_section=mysqli_fetch_array($result_section))!=false)
    	   {

           $r_email_name=$row_section['email_name'];
           $r_mobile_no=$row_section['mobile_no'];
           $r_id=$row_section['id'];
           $r_email_name=stripslashes($r_email_name);
           $r_mobile_no=stripslashes($r_mobile_no);

    		$subject_details.='<tr>

        <td height="30">'.($count+1).'
        <input name="id[]" type="hidden"  id="id[]" value="'.$r_id.'" /></td>
        <td><input name="desg_name[]" type="text" class="form-control" id="desg_name[]" size="255" value="'.$r_email_name.'" /></td>
        <td><input name="desg_mobile[]" type="text" class="form-control" id="desg_mobile[]" size="255" value="'.$r_mobile_no.'" /></td>
        <td><a class="btn btn-sm btn-danger padding_8" title="Trash" data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$r_id.'\'"><i class="icon-trash " ></i></a> </td>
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
    row.style.verticalAlign ='middle';
    row.style.height ='30px';

    var cellLeft = row.insertCell(0);
    var textNode = document.createTextNode(iteration);
    cellLeft.appendChild(textNode);

    var cellTwo = row.insertCell(1);
    var el = document.createElement('input');
    el.type = 'text';
    el.className = 'form-control';
    el.name = 'desg_name[]';
    el.id = 'desg_name[]';
    el.size = 255;
    cellTwo.appendChild(el);

    var cellThree = row.insertCell(2);
    var el = document.createElement('input');
    el.type = 'text';
    el.className = 'form-control';
    el.name = 'desg_mobile[]';
    el.id = 'desg_mobile[]';
    el.size = 255;
    cellThree.appendChild(el);
}

</script>
  </body>
</html>
