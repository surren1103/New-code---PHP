<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs
$p_code_edit_option=0;
if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];

  $invn_name_ref1=$_POST['invn_name_ref'];
  if($invn_name_ref1 && is_numeric($invn_name_ref1))
  { 
    $p_code_edit_option=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM `inventory_tb` WHERE  del=1 AND p_category='$invn_name_ref1' LIMIT 0,1"))+0; 
  }

  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['delete']=='Confirm')
  {
  $confirm=$_POST['confirm'];
  $sql_query='UPDATE inventory_cmaster SET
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
  
  $invn_name=$_POST['invn_name'];  
  $invn_code=$_POST['invn_code'];  

  $attachment=$_POST['hd_invn_icon'];
  $attach_condition1 = $_FILES['invn_icon']['name'];
  /*********************Upload Condition One*********************/
  if( $attach_condition1 !="")
  {
  $path_info = pathinfo($_FILES['invn_icon']['name']);
  // remove escape characters from $_POST array
  $fileSize = $_FILES['invn_icon']['size'];
  $fileSize= $fileSize/1024;
  if($fileSize<10240)
  {
  if (!in_array(strtolower($path_info['extension']),array('jpeg','gif','jpg','png') ))//
  {
  //  die ("Cannot Upload This Type of File:: Only MS Word Format"); 
  $report1='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please Upload jpg, gif, png...</div>';

  }else{
  // remove escape characters from $_POST array
  $fileName = $_FILES['invn_icon']['name'];
  //generate random number
  $random_digit=date('dmyHis').rand('1000','9999').'.';
  $new_file_name=$random_digit.strtolower($path_info['extension']);
  $path= "files/inventory/".$new_file_name;
  if(copy($_FILES['invn_icon']['tmp_name'], $path))
  {  
  $attachment =$new_file_name;  
  }
  else
  { 
  $report1='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> File upload error try again....</div>';    
  }
  }  
  }
  else
  { 
  $report1='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please Upload less than 10 MB file...</div>';
  } 
  }
 




  $invn_name_ref=$_POST['invn_name_ref'];
  $invn_name=addslashes(trim($invn_name));
  $invn_code=addslashes(trim($invn_code));
  if($invn_name_ref=='add_new')
  {
  $sql_query="INSERT INTO inventory_category(title, c_icon, c_code, created_dt, created_ip, created_by) VALUES ('$invn_name', '$attachment', '$invn_code', '$a_user_dt', '$a_user_ip', '$a_username') ";

  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  if($result)
  {
  $sql_sel="SELECT id from inventory_category WHERE title='$invn_name' AND created_dt='$a_user_dt' AND created_ip='$a_user_ip' AND created_by='$a_username' AND del=1 ORDER BY created_dt DESC";
  $result_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sel);
  $row_sel=mysqli_fetch_array($result_sel);
  $invn_name_ref=$row_sel[0];
  }

  }
  else if($invn_name_ref && is_numeric($invn_name_ref))
  {
  
       $sql_change="UPDATE inventory_category SET
        title= '".$invn_name."',
        c_icon= '".$attachment."', 
        ".($p_code_edit_option==0?"c_code= '".$invn_code."', ":"")."  
        updated_by= '".$a_username."',
        updated_ip= '".$a_user_ip."',
        updated_dt = '".$a_user_dt."'
        WHERE del =1 AND id= '".$invn_name_ref."'";
    
 
 $result= mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change);

  $sql_change="UPDATE inventory_cmaster SET
  del=0,
  updated_by= '".$a_username."',
  updated_ip= '".$a_user_ip."',
  updated_dt = '".$a_user_dt."'
   WHERE del =1 AND c_id= '".$invn_name_ref."'";
  mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change);
  }

  $ic_name=$_POST['ic_name'];
  $ic_order=$_POST['ic_order'];
  $ic_type=$_POST['ic_type'];
  $id=$_POST['id'];

   
 

  if($invn_name_ref && is_numeric($invn_name_ref))
  {
  for($i=0;$i<sizeof($ic_name);$i++)
  {
  $ic_name[$i]=addslashes(trim($ic_name[$i]));
  $ic_type[$i]=addslashes($ic_type[$i]);
  $ic_order[$i]=addslashes($ic_order[$i]);
  $id[$i]=addslashes($id[$i]);
  if($id[$i]=='' && $ic_name[$i])
  {
  $sql_query="INSERT INTO inventory_cmaster(c_id , title, c_type, c_order, created_dt, created_ip, created_by) VALUES ('$invn_name_ref', '$ic_name[$i]', '$ic_type[$i]', '$ic_order[$i]', '$a_user_dt', '$a_user_ip', '$a_username') ";
  mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  else if($id[$i] && is_numeric($id[$i]))
  {
  $sql_query='UPDATE inventory_cmaster SET
  title= "'.$ic_name[$i].'",
  c_type= "'.$ic_type[$i].'",
  c_order= "'.$ic_order[$i].'",
  del= "1",
  updated_by= "'.$a_username.'",
  updated_ip= "'.$a_user_ip.'",
  updated_dt = "'.$a_user_dt.'"
  where id ="'.$id[$i].'"';
  mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  } 
  }
  }
  if($result)
  {
  $log_object=array($url_ref,'Update','Successful',$invn_name,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
    $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are Updated...</div>';
  }



  }
}
if($invn_name_ref==''){
$invn_name=$_POST['invn_name_ref'];
$invn_name=addslashes($invn_name);
$invn_name_ref=$invn_name;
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
                  <select name="invn_name_ref" type="text" class="form-control" id="invn_name_ref"    onchange="this.form.submit()" >
                      <option value="">--Select One--</option>
                      <?PHP
            		$r_invn_name='';
            		$r_invn_icon='';
            		$r_invn_id=''; 
                $r_invn_code='';
 
               $sql_section='SELECT * FROM inventory_category WHERE  del=1   ORDER BY c_code ASC';
               $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
               while(($row_section=mysqli_fetch_array($result_section))!=false)
            	   {
            	 	 	$invn_id=$row_section['id'];
            			$invn_name=$row_section['title']; 
                        $invn_icon=$row_section['c_icon'];  
                        $invn_code=$row_section['c_code'];
            			$invn_name=stripslashes($invn_name);

            		if(stripslashes($invn_name_ref)==$invn_id)
            		{
            		$r_invn_name=$invn_name;
            		$r_invn_icon=$invn_icon;
                    $r_invn_id=$invn_id; 
                    $r_invn_code=$invn_code;
            		echo '<option value="'.$invn_id.'" selected="selected" >'.$invn_code.' - '.$invn_name.'</option>';
            		}
            		else
            		echo '<option value="'.$invn_id.'" >'.$invn_code.' - '.$invn_name.'</option>';
            	   }
            	   if($invn_name_ref=="add_new")
            	   {
            		echo '<option value="add_new" selected="selected" >Add New</option>';
            		}
            		else
            		echo '<option value="add_new" >Add New</option>';

            ?>
                  </select>
              </div>
              <div class="col-sm-3"><input name="invn_name" type="text" class="form-control" id="invn_name" size="25" value="<?PHP echo $r_invn_name ?>" /> </div>
          </div>

          <div class="form-group ">
              <label for="invn_code" class="control-label col-sm-2">  Code </label>
              <div class="col-sm-2">
                 <input name="invn_code" type="text" class="form-control" id="invn_code" value="<?PHP echo $r_invn_code ?>" <?PHP echo ($p_code_edit_option==1?'readonly':'') ?> /> 
                 </div> 
 
  </div> 

          <div class="form-group ">
              <label for="course_name" class="control-label col-sm-2"> Icon </label>
              <div class="col-sm-2">
                 <input name="invn_icon" type="file" class="form-control" id="invn_icon"  />Support: jpg, png, gif
                 </div>
<div class="col-sm-3">
                <span id="remove-attach"><span class="btn-white">  <input name="hd_invn_icon" type="hidden"  value="<?PHP echo $r_invn_icon ?>" /><?PHP if($r_invn_icon){  
                      echo "<br><a href='files/inventory/".$r_invn_icon."' target='_blank'>".$r_invn_icon."</a>"; ?> 
                 <i onClick="document.getElementById('remove-attach').innerHTML=''"  class="btn icon-remove-circle">&nbsp;Remove</i> <?PHP } ?> </span></span>

                 </div>

          </div>

    <?PHP

    if($r_invn_id || $invn_name_ref=="add_new")
    {

    ?>
    <div class="form-group ">
    <div class="col-sm-8">
<?PHP

     $subject_details='<table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
    	  <tr bgcolor="#CCCCCC">
          <td width="15%" bgcolor="#CCCCCC" >Order</td>
          <td width="50%" height="30" bgcolor="#CCCCCC" >Title</td>
          <td width="20%" height="30" bgcolor="#CCCCCC" >Secured Field</td>
          <td width="15%" height="30" bgcolor="#CCCCCC" >Del</td>
              </tr>';
    	  $sql_section="SELECT * FROM  inventory_cmaster WHERE  del=1 AND c_id='$r_invn_id' ORDER BY c_order ASC";
       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
       if((mysqli_num_rows($result_section))==0)
       {

          $subject_details.='<tr>
                    <td ><input name="ic_order[]" type="text" class="form-control" id="ic_order[]" value="1" /></td>
          		      <td height="30"><input name="ic_name[]" type="text" class="form-control" id="ic_name[]"  /></td>
                    <td height="30"><input name="ic_type[0]" type="checkbox"  value="password" /> </td>
          		      <td>&nbsp;</td>
                    </tr>';
       }
       else
       {
       $count=0;
    	   while(($row_section=mysqli_fetch_array($result_section))!=false)
    	   {

           $r_c_name=$row_section['title'];
           $r_c_order=$row_section['c_order'];
           $r_c_type=$row_section['c_type'];
           $r_id=$row_section['id'];
           $r_c_name=stripslashes($r_c_name);

    		$subject_details.='<tr>
          <td height="30"><input name="id[]" type="hidden"  id="id[]" value="'.$r_id.'" />
          <input name="ic_order[]" type="text" class="form-control" id="ic_order[]" value="'.$r_c_order.'" /> </td>
          <td><input name="ic_name[]" type="text" class="form-control" id="ic_name[]"  value="'.$r_c_name.'" /> </td>
          <td height="30"><input name="ic_type['.$count.']" type="checkbox"  value="password" '.($r_c_type=='password'?'checked':'').' /> </td>
        	<td><a class="btn btn-sm btn-danger padding_8" title="Trash"  data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$r_id.'\'"><i class="icon-trash " ></i></a> </td>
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
						  <?PHP   echo $report.$report1; ?>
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
    var i=iteration-1;

    var cellLeft = row.insertCell(0); 
    var el = document.createElement('input');
    el.type = 'text';
    el.className = 'form-control';
    el.name = 'ic_order[]';
    el.id = 'ic_order[]';
    el.value = iteration;
    cellLeft.appendChild(el);

    var cellTwo = row.insertCell(1);
    var el = document.createElement('input');
    el.type = 'text';
    el.className = 'form-control';
    el.name = 'ic_name[]';
    el.id = 'ic_name[]'; 
    cellTwo.appendChild(el);

    var cellThree = row.insertCell(2);
    var el = document.createElement('input');
    el.type = 'checkbox'; 
    el.name = 'ic_type['+i+']'; 
    el.value = 'password';
    cellThree.appendChild(el);

    var cellThree = row.insertCell(3);
}

</script>
  </body>
</html>
