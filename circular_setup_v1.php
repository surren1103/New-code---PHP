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
  $sql_query='UPDATE circular_setup SET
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
    $copyto=$_POST['copyto']; 
    $a_id=$_POST['a_id'];
    $c_order=$_POST['c_order']; 
    $category=$_POST['category'];
    $sg_image=$_POST['sg_image'];
    $category=addslashes($category);
    if($category){
       for($i=0;$i<sizeof($copyto);$i++)
        {
        $copyto[$i]=addslashes($copyto[$i]); 
        $c_order[$i]=addslashes($c_order[$i]);
        $sg_image[$i]=addslashes($sg_image[$i]);

        if($a_id[$i]=='')
        {
        if($copyto[$i]!='')
        {
            $sql_update="INSERT INTO circular_setup (c_type, name, attach, c_order, created_dt ,created_ip ,created_by ) VALUES ( '$category', '$copyto[$i]', '$sg_image[$i]', '$c_order[$i]', '$a_user_dt', '$a_user_ip', '$a_username');";
            $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_update);
        } 
        }
        else
        {
            $sql_update="UPDATE circular_setup SET
            del=1,
            c_type='$category',
            name='$copyto[$i]',
            attach='$sg_image[$i]', 
            c_order='$c_order[$i]', 
            updated_dt='$a_user_dt',
            updated_ip='$a_user_ip',
            updated_by='$a_username'
            WHERE id='$a_id[$i]'";
            $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_update);
        } 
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
          <label for="course_name" class="control-label col-sm-1">Category <span class="text-danger" >*</span></label>
          <div class="col-sm-2">
          <select name="category" id="category" class="form-control" onchange="this.form.submit()" >
          <option value="">--Select--</option>
          <option value="copyto" <?PHP if($_POST['category']=="copyto") echo 'selected'; ?>>Copy to</option>
          <option value="signature" <?PHP if($_POST['category']=="signature") echo 'selected'; ?>>Signature</option> 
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
            if($category=='copyto'){
             $subject_details='<table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
                  <tr bgcolor="#CCCCCC">
                  <td width="20%" nowrap="nowrap" >Order </td>
                  <td width="40%" nowrap="nowrap" >Copy to</td> 
                  <td  width="10%" ></td>
                      </tr>';
              $sql_section='SELECT * FROM  circular_setup WHERE del=1 AND c_type="copyto" ORDER BY c_order ASC';
               $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
               if((mysqli_num_rows($result_section))==0)
               {

                  $subject_details.='<tr>
                  <td ><input name="c_order[]" type="text" class="form-control" id="c_order[]"   maxlength="2" value="1" /></td>
                  <td ><input name="copyto[]" type="text" class="form-control" id="copyto[]"   maxlength="155" /></td> 
                  <td  ></td>
                  </tr>';
               }
               else
               {
               $count=0;
                   while(($row_section=mysqli_fetch_array($result_section))!=false)
                   {

                      $s_id=$row_section['id'];
                    $copyto=$row_section['name'];  
                    $c_order=$row_section['c_order'];
                        $copyto=stripslashes($copyto);
                        $fee_sname=stripslashes($fee_sname);
                        $c_order=stripslashes($c_order);


                    $subject_details.='<tr>
                    <td ><input name="a_id[]" type="hidden"  id="a_id[]"  value="'.$s_id.'" />
                    <input name="c_order[]" type="text" class="form-control" id="c_order[]"   maxlength="2" value="'.$c_order.'" /></td>
                    <td ><input name="copyto[]" type="text" class="form-control" id="copyto[]"   maxlength="155"  value="'.$copyto.'"  /></td>  
                    <td  ><a class="btn btn-sm btn-danger padding_8" title="Trash" data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$s_id.'\'"><i class="icon-trash " ></i></a></td>
                    </tr>';

                    $count++;
                   }
                   }
             $subject_details.='</table>';
            }
            else if($category=='signature'){
                
             $subject_details='<table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
                  <tr bgcolor="#CCCCCC">
                  <td width="20%" nowrap="nowrap" >Order </td>
                  <td width="40%" nowrap="nowrap" >Name</td> 
                  <td width="40%" nowrap="nowrap" >Attach</td> 
                  <td  width="10%" ></td>
                      </tr>';
              $sql_section='SELECT * FROM  circular_setup WHERE del=1 AND c_type="signature" ORDER BY c_order ASC';
               $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
               if((mysqli_num_rows($result_section))==0)
               {

                  $subject_details.='<tr>
                  <td ><input name="c_order[]" type="text" class="form-control" id="c_order[]"   maxlength="2" value="1" /></td>
                  <td ><input name="copyto[]" type="text" class="form-control" id="copyto[]"   maxlength="155" /></td>
                  
                  <td><input name="sg_file" type="file" class="form-control" id="ticon_0" />
                    <input name="sg_image[]" type="hidden" class="input" id="hd_ticon_0" />
                    <span id="panel_ticon_0" > </span>
                    </td> 
                    
                  <td  ></td>
                  </tr>';
               }
               else
               {
               $count=0;
                   while(($row_section=mysqli_fetch_array($result_section))!=false)
                   {

                    $s_id=$row_section['id'];
                    $copyto=$row_section['name']; 
                    $attach=$row_section['attach'];  
                    $c_order=$row_section['c_order'];
                    $copyto=stripslashes($copyto);
                    $fee_sname=stripslashes($fee_sname);
                    $c_order=stripslashes($c_order);
                    $a_files='';   
                    if($attach){
                    $a_files="<a href='files/certificate/sign/".$attach."' target='_blank'>View</a>/<a href='#' onclick='callARemove(\"ticon_".$count."\")'>Remove</a>"; 
                    }
                       


                    $subject_details.='<tr>
                    <td ><input name="a_id[]" type="hidden"  id="a_id[]"  value="'.$s_id.'" />
                    <input name="c_order[]" type="text" class="form-control" id="c_order[]"   maxlength="2" value="'.$c_order.'" /></td>
                    <td ><input name="copyto[]" type="text" class="form-control" id="copyto[]"   maxlength="155"  value="'.$copyto.'"  /></td>  
                    <td><input name="sg_file" type="file" class="form-control" id="ticon_'.$count.'" />
                    <input name="sg_image[]" type="hidden" class="input" id="hd_ticon_'.$count.'" value="'.$attach.'" />
                    <span id="panel_ticon_'.$count.'" >'.$a_files.'</span>
                    </td> 
                    <td  ><a class="btn btn-sm btn-danger padding_8" title="Trash" data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$s_id.'\'"><i class="icon-trash " ></i></a></td>
                    </tr>';

                    $count++;
                   }
                   }
             $subject_details.='</table>';
            }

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
<script type="text/javascript" src="js/fileUploader.js"></script> 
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
    cellTwo.innerHTML='<input name="c_order[]" type="text" class="form-control" id="c_order[]"   maxlength="2" value="'+iteration+'" />';

    var cellTwo = row.insertCell(1);
    cellTwo.innerHTML='<input name="copyto[]" type="text" class="form-control" id="copyto[]"   maxlength="155" />';

    var cellTwo = row.insertCell(2); 
    <?PHP
        if($category=='signature'){
     ?>
    cellTwo.innerHTML='<input name="sg_file" type="file" class="form-control" id="ticon_'+i+'" /> <input name="sg_image[]" type="hidden" class="input" id="hd_ticon_'+i+'"   /> <span id="panel_ticon_'+i+'" ></span>';
    
    var cellTwo = row.insertCell(3); 
    autoUploader('ticon_'+i);
    <?PHP } ?>
}
<?PHP
        if($category=='signature'){
     ?>
    
    $(document).ready(function() { 
    var tlen=$("input[name='sg_image[]']").length;
    for(var i=0;i<tlen;i++){
        autoUploader('ticon_'+i);
    } 
});

    function callARemove(fId){ $('#panel_'+fId).html(""); $('#hd_'+fId).val("");  }
    function autoUploader(fId){ 

            $('#'+fId).change(function(){

                $(this).simpleUpload("file_upload.php", {

                    allowedExts: ["jpg", "jpeg", "jpe", "jif", "jfif", "jfi", "png", "gif"],
                    allowedTypes: ["image/pjpeg", "image/jpeg", "image/png", "image/x-png", "image/gif", "image/x-gif"],
                    maxFileSize: 5000000, //5MB in bytes

                    start: function(file){
                        //upload started 
                        $('#panel_'+fId).html(""); 
                    },

                    progress: function(progress){
                        //received progress
                        $('#panel_'+fId).html("Progress: " + Math.round(progress) + "%"); 
                    },

                    success: function(data){
                        //upload successful
                        $('#hd_'+fId).val(data.files);
                        $('#panel_'+fId).html("<a href='files/certificate/sign/"+data.files+"' target='_blank'>View</a>/<a href='#' onclick='callARemove(\""+fId+"\")'>Remove</a>"); 
                    },

                    error: function(error){
                        //upload failed
                        $('#panel_'+fId).html("Failure!<br>" + error.name + ": " + error.message);
                    }

                });

            }); 
    }
    
    <?PHP } ?>
</script>
  </body>
</html>
