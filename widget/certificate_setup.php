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
  $sql_query='UPDATE cer_subcategory_tb SET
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
  $category_name=$_POST['category_name'];
  $category_order=$_POST['category_order'];
  $certificate_name=$_POST['certificate_name'];
  $certificate_order=$_POST['certificate_order'];
  $category_name_ref=$_POST['category_name_ref'];
  $certificate_text=$_POST['certificate_text'];
  $template_name=$_POST['template_name'];
  $category_name=addslashes(trim($category_name));
  if($category_name_ref=='add_new')
  {
  $sql_query="INSERT INTO cer_category_tb(name , c_order,  created_dt, created_ip, created_by) VALUES ('$category_name', '$category_order', '$a_user_dt', '$a_user_ip', '$a_username') ";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  if($result)
  {
  $sql_sel="SELECT id from cer_category_tb WHERE name='$category_name' AND created_dt='$a_user_dt' AND created_ip='$a_user_ip' AND created_by='$a_username' AND del=1 ORDER BY created_dt DESC";
  $result_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sel);
  $row_sel=mysqli_fetch_array($result_sel);
  $category_name_ref=$row_sel[0];
  }

  }
  else if($category_name_ref && is_numeric($category_name_ref))
  {
  $sql_change="UPDATE cer_category_tb SET
  name= '".$category_name."',
  c_order= '".$category_order."',
  updated_by= '".$a_username."',
  updated_ip= '".$a_user_ip."',
  updated_dt = '".$a_user_dt."'
   WHERE del =1 AND id= '".$category_name_ref."'";
  mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change);

  $sql_change="UPDATE cer_subcategory_tb SET
  del=0,
  updated_by= '".$a_username."',
  updated_ip= '".$a_user_ip."',
  updated_dt = '".$a_user_dt."'
   WHERE del =1 AND c_id= '".$category_name_ref."'";
  mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change);
  }

  if($category_name_ref && is_numeric($category_name_ref))
  {
  for($i=0;$i<sizeof($certificate_name);$i++)
  {
  $certificate_name[$i]=addslashes(trim($certificate_name[$i]));
  $certificate_order[$i]=addslashes($certificate_order[$i]);
  $certificate_text[$i]=addslashes(trim($certificate_text[$i]));
  if($id[$i]=='' && $certificate_name[$i])
  {
  $sql_query="INSERT INTO cer_subcategory_tb(c_id , name, c_format, c_order, c_details, created_dt, created_ip, created_by) VALUES ('$category_name_ref', '$certificate_name[$i]', '$template_name[$i]', '$certificate_order[$i]', '$certificate_text[$i]', '$a_user_dt', '$a_user_ip', '$a_username') ";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  else if($id[$i])
  {
  $sql_query='UPDATE cer_subcategory_tb SET
  name= "'.$certificate_name[$i].'",
  c_format= "'.$template_name[$i].'",
  c_order= "'.$certificate_order[$i].'",
  c_details= "'.$certificate_text[$i].'",
  del= "1",
  updated_by= "'.$a_username.'",
  updated_ip= "'.$a_user_ip.'",
  updated_dt = "'.$a_user_dt.'"
  where id ="'.$id[$i].'"';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  }
  }
  if($result)
  {
  $log_object=array($url_ref,'Update','Successful',$category_name,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
    $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are Updated...</div>';
  }



  }
}
if($category_name_ref==''){
$category_name=$_POST['category_name_ref'];
$category_name=addslashes($category_name);
$category_name_ref=$category_name;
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
                  <select name="category_name_ref" type="text" class="form-control" id="category_name_ref"    onchange="this.form.submit()" >
                      <option value="">--Select One--</option>
                      <?PHP
            		$r_category_name='';
            		$r_category_order='';
            		$r_dept_id='';
               $sql_section='SELECT * FROM cer_category_tb WHERE  del=1   ORDER BY c_order ASC';
               $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
               while(($row_section=mysqli_fetch_array($result_section))!=false)
            	   {
            	 	 	$dept_id=$row_section['id'];
            			$category_name=$row_section['name'];
                  $category_order=$row_section['c_order'];

            			$category_name=stripslashes($category_name);

            		if(stripslashes($category_name_ref)==$dept_id)
            		{
            		$r_category_name=$category_name;
            		$r_category_order=$category_order;
            		$r_dept_id=$dept_id;
            		echo '<option value="'.$dept_id.'" selected="selected" >'.$category_name.'</option>';
            		}
            		else
            		echo '<option value="'.$dept_id.'" >'.$category_name.'</option>';
            	   }
            	   if($category_name_ref=="add_new")
            	   {
            		echo '<option value="add_new" selected="selected" >Add New</option>';
            		}
            		else
            		echo '<option value="add_new" >Add New</option>';

            ?>
                  </select>
              </div>
              <div class="col-sm-3"><input name="category_name" type="text" class="form-control" id="category_name" size="25" value="<?PHP echo $r_category_name ?>" /> </div>
          </div>


          <div class="form-group ">
              <label for="course_name" class="control-label col-sm-2">Order <span class="text-danger" >*</span></label>
              <div class="col-sm-2"><input name="category_order" type="text" class="form-control" id="category_order" size="5" value="<?PHP echo $r_category_order ?>" /> </div>
          </div>

    <?PHP
  $template_list=array('bonafide' => 'Bonafide', 'bonafidehosteller' => 'Bonafide Hosteller', 'bankloan' => 'Bank Loan',  'bankloantuition' => 'Bank Loan - Tuition', 'bankloanfgra' => 'Bank Loan - First Graduate',  
  'bankloanhostel' => 'Bank Loan - Hosteller', 'firstgraduate' => 'First Graduate', 'it' => "IT", 'photocopy' => 'Photocopy', 'medicalcounsel' => 'Medical Counsel', 'generalbonafide' => 'General Bonafide', 'swornaffidavit' => 'Sworn Affidavit','attemptcertificate'=>'Attempt Certificate','coursecompletion'=>'Course Completion');
  $template_details='<select name="template_name[]" class="form-control">';
  foreach($template_list as $template => $template_label)
  $template_details.='<option value="'.$template.'">'.$template_label.'</option>';
  $template_details.='</select>';

    if($r_dept_id || $category_name_ref=="add_new")
    {

    ?>
    <div class="form-group ">
    <div class="col-sm-11">
<?PHP

     $subject_details='<table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
    	  <tr bgcolor="#CCCCCC">
          <td width="10%" height="30" bgcolor="#CCCCCC" > Order</td>
          <td width="15%" height="30" bgcolor="#CCCCCC" >Certificate</td>
          <td width="15%" height="30" bgcolor="#CCCCCC" >Format</td>
          <td width="50%" height="30" bgcolor="#CCCCCC" >Apply text</td>
          <td width="10%" height="30" bgcolor="#CCCCCC" >Del</td>
              </tr>';
    	  $sql_section="SELECT * FROM  cer_subcategory_tb WHERE  del=1 AND c_id='$r_dept_id' ORDER BY c_order ASC";
       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
       if((mysqli_num_rows($result_section))==0)
       {

          $subject_details.='<tr>
                  <td height="30"><input name="certificate_order[]" type="text" class="form-control" id="certificate_order[]" size="5" /></td>
                  <td><input name="certificate_name[]" type="text" class="form-control" id="certificate_name[]" size="25" /></td>
                  <td>'.$template_details.'</td>
                  <td><textarea name="certificate_text[]" class="form-control" id="certificate_text[]"></textarea></td>
                  <td>&nbsp;</td>
                  </tr>';
       }
       else
       {
       $count=0;
    	   while(($row_section=mysqli_fetch_array($result_section))!=false)
    	   {

           $r_certificate_name=$row_section['name'];
           $r_certificate_order=$row_section['c_order'];
           $r_id=$row_section['id'];
           $r_format=$row_section['c_format'];
           $rc_details=$row_section['c_details'];
           $r_certificate_name=stripslashes($r_certificate_name);
           $rc_details=stripslashes($rc_details);


           $format_details='<select name="template_name[]" class="form-control">';
           foreach($template_list as $template => $template_label){
             if($r_format==$template)
              $format_details.='<option value="'.$template.'" selected>'.$template_label.'</option>';
             else
              $format_details.='<option value="'.$template.'">'.$template_label.'</option>';
           }
           $format_details.='</select>';

    		$subject_details.='<tr>
                  <td height="30"><input name="certificate_order[]" type="text" class="form-control" id="certificate_order[]" size="5" value="'.$r_certificate_order.'" /> </td>
                  <td><input name="certificate_name[]" type="text" class="form-control" id="certificate_name[]" size="25" value="'.$r_certificate_name.'" /> <input name="id[]" type="hidden"  id="id[]" value="'.$r_id.'" /></td>
                  <td>'.$format_details.'</td>
                  <td><textarea name="certificate_text[]" class="form-control" id="certificate_text[]">'.$rc_details.'</textarea></td>
                  <td><a class="btn btn-sm btn-danger padding_8" title="Trash" id="inline_delete_'.$count.'" data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$r_id.'\'"><i class="icon-trash " ></i></a> </td>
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
<textarea id="template_format" style="display:none;" ><?PHP echo $template_details ?></textarea>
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
 
    var cellThree = row.insertCell(0);
    var el = document.createElement('input');
    el.type = 'text';
    el.className = 'form-control';
    el.name = 'certificate_order[]';
    el.id = 'certificate_order[]';
    el.size = 5;
    el.value ==iteration;
    cellThree.appendChild(el);
    

    var cellTwo = row.insertCell(1);
    var el = document.createElement('input');
    el.type = 'text';
    el.className = 'form-control';
    el.name = 'certificate_name[]';
    el.id = 'certificate_name[]';
    el.size = 25;
    cellTwo.appendChild(el);

    var cellTwo = row.insertCell(2);
    cellTwo.innerHTML=document.getElementById('template_format').value;

    var cellThree = row.insertCell(3);
    var el = document.createElement('textarea'); 
    el.className = 'form-control';
    el.name = 'certificate_text[]';
    el.id = 'certificate_text[]'; 
    cellThree.appendChild(el); 

    var cellThree = row.insertCell(4);
}

</script>
  </body>
</html>
