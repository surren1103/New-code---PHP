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
  $sql_query='UPDATE naac_quan_sub SET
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
  $dept_order=$_POST['dept_order'];
  $desg_name=$_POST['desg_name'];
  $desg_order=$_POST['desg_order'];
  $doc_number=$_POST['doc_number'];
  $doc_type=$_POST['doc_type'];

  
  $dept_name_ref=$_POST['dept_name_ref'];
  $dept_name=addslashes(trim($dept_name));
  if($dept_name_ref=='add_new')
  {
  $sql_query="INSERT INTO naac_quan_main(name , d_order,  created_dt, created_ip, created_by) VALUES ('$dept_name', '$dept_order', '$a_user_dt', '$a_user_ip', '$a_username') ";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  if($result)
  {
  $sql_sel="SELECT id from naac_quan_main WHERE name='$dept_name' AND created_dt='$a_user_dt' AND created_ip='$a_user_ip' AND created_by='$a_username' AND del=1 ORDER BY created_dt DESC";
  $result_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sel);
  $row_sel=mysqli_fetch_array($result_sel);
  $dept_name_ref=$row_sel[0];
  }

  }
  else if($dept_name_ref && is_numeric($dept_name_ref))
  {
  $sql_change="UPDATE naac_quan_main SET
  name= '".$dept_name."',
  d_order= '".$dept_order."',
  updated_by= '".$a_username."',
  updated_ip= '".$a_user_ip."',
  updated_dt = '".$a_user_dt."'
   WHERE del =1 AND id= '".$dept_name_ref."'";
  mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change);

  $sql_change="UPDATE naac_quan_sub SET
  del=0,
  updated_by= '".$a_username."',
  updated_ip= '".$a_user_ip."',
  updated_dt = '".$a_user_dt."'
   WHERE del =1 AND d_id= '".$dept_name_ref."'";
  mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change);
  }

  if($dept_name_ref && is_numeric($dept_name_ref))
  {
  for($i=0;$i<sizeof($desg_name);$i++)
  {
   
  $desg_name[$i]=addslashes(trim($desg_name[$i]));
  $desg_order[$i]=addslashes($desg_order[$i]);
  $doc_number[$i]=addslashes($doc_number[$i]);
  $doc_type_str=addslashes($doc_type[$i]);
  
        $hd_photo_pictures=$_POST['hd_photo_pictures_' . $i];
        $photo_pictures_list = addslashes(implode(',', $hd_photo_pictures)); 
        $hdfs_photo_pictures=$_POST['hdfs_photo_pictures_' . $i];
        $photo_pictures_filesize = addslashes(implode(',', $hdfs_photo_pictures)); 
       
       
  if($id[$i]=='')
  {
  $sql_query="INSERT INTO naac_quan_sub(d_id ,doc_number, name,doc_type, d_order,attachment,attachment_size, created_dt, created_ip, created_by) VALUES ('$dept_name_ref','$doc_number[$i]', '$desg_name[$i]','$doc_type_str', '$desg_order[$i]','$photo_pictures_list','$photo_pictures_filesize', '$a_user_dt', '$a_user_ip', '$a_username') ";
  }
  else
  {
  $sql_query='UPDATE naac_quan_sub SET
  name= "'.$desg_name[$i].'",
  d_order= "'.$desg_order[$i].'",
  attachment="'.$photo_pictures_list.'",
  attachment_size="'.$photo_pictures_filesize.'",
  doc_number= "'.$doc_number[$i].'",
  doc_type= "'.$doc_type_str.'",
  del= "1",
  updated_by= "'.$a_username.'",
  updated_ip= "'.$a_user_ip.'",
  updated_dt = "'.$a_user_dt.'"
  where id ="'.$id[$i].'"';
  }
  //echo $sql_query;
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
              <label for="course_name" class="control-label col-sm-2">Category <span class="text-danger" >*</span></label>
              <div class="col-sm-3">
                  <select name="dept_name_ref" type="text" class="form-control" id="dept_name_ref"    onchange="this.form.submit()" >
                      <option value="">--Select One--</option>
                      <?PHP
            		$r_dept_name='';
            		$r_dept_order='';
            		$r_dept_id='';
               $sql_section='SELECT * FROM naac_quan_main WHERE  del=1   ORDER BY d_order ASC';
               $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
               while(($row_section=mysqli_fetch_array($result_section))!=false)
            	   {
            	 	 	$dept_id=$row_section['id'];
            			$dept_name=$row_section['name'];
                  $dept_order=$row_section['d_order'];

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


          <div class="form-group ">
              <label for="course_name" class="control-label col-sm-2">Category Order<span class="text-danger" >*</span></label>
              <div class="col-sm-2"><input name="dept_order" type="text" class="form-control" id="dept_order" size="5" value="<?PHP echo $r_dept_order ?>" /> </div>
          </div>

    <?PHP

    if($r_dept_id || $dept_name_ref=="add_new")
    {

    ?>
    <div class="form-group ">
    <div class="col-sm-11">
<?PHP

     $subject_details='<table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
    	  <tr bgcolor="#CCCCCC">
          <td width="4%" bgcolor="#CCCCCC" >S.No</td>
           <td width="8%" height="30" bgcolor="#CCCCCC">Number</td>
          <td width="30%" height="30" bgcolor="#CCCCCC" >Title</td>
          <td width="15%" height="30" bgcolor="#CCCCCC" >Type</td>
          <td width="10%" height="30" bgcolor="#CCCCCC" style="display:none;"> Order</td>
          <td width="20%" height="30" bgcolor="#CCCCCC" > Attachment</td>
          <td width="15%" height="30" bgcolor="#CCCCCC" > View </td>
          <td width="15%" height="30" bgcolor="#CCCCCC" > Size </td>
          <td width="5%" height="30" bgcolor="#CCCCCC" >Del</td>
              </tr>';
    	  $sql_section="SELECT * FROM  naac_quan_sub WHERE  del=1 AND d_id='$r_dept_id' ORDER BY d_order ASC";
       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
       if((mysqli_num_rows($result_section))==0)
       {

          $subject_details.='<tr>
                    <td >1</td>
                    <td height="30"><input name="doc_number[]" type="text" class="form-control" id="doc_number[]" size="5" /></td>
          		  <td height="30"><input name="desg_name[]" type="text" class="form-control" id="desg_name[]" size="25"  /></td>
          		   <td height="30">
          		   <input name="doc_type[0]" id="doc_type_0" type="radio" value="QN" />&nbsp;QN&nbsp;
                   <input name="doc_type[0]" id="doc_type_0" type="radio" value="QL" />&nbsp;QL&nbsp;
 	                <input name="doc_type[0]" id="doc_type_0" type="radio" value="DOC" />&nbsp;DOC
          		   </td>
                  <td height="30" style="display:none;><input name="desg_order[]" type="text" class="form-control" id="desg_order[]" size="5" />
          		 </td>
          		 <td><input class="form-control multi_upload" name="tattach" id="photo_pictures_0" type="file" multiple="true">
                    <span id="progress_photo_pictures_0"></span>  </td>
                <td id="panel_photo_pictures_0"></td>
                <td id="panelsize_photo_pictures_0"></td>
          		  <td>&nbsp;</td>
                    </tr>';
       }
       else
       {
       $count=0;
    	   while(($row_section=mysqli_fetch_array($result_section))!=false)
    	   {

           $r_desg_name=$row_section['name'];
           $r_doc_number=$row_section['doc_number'];
            $r_doc_type=$row_section['doc_type'];
           $r_desg_order=$row_section['d_order'];
           $r_id=$row_section['id'];
           $r_desg_name=stripslashes($r_desg_name);
        $photo_pictures=$row_section['attachment'];
        $photo_pictures_filesize=$row_section['attachment_size'];
        
        
$photo_pictures_li = '';
               if ($photo_pictures != "") {
               $photo_pictures_lis = explode(',', $photo_pictures);
               $photo_picturesfs_lis = explode(',', $photo_pictures_filesize);
               for ($w = 0; $w < sizeof($photo_pictures_lis); $w++) {
                   $photo_pictures_li .= '
<div id="photo_gal_' . $count . '_' . $w . '" class="attach_img" >
<input type="hidden" name="hd_photo_pictures_' . $count . '[]" value="' . $photo_pictures_lis[$w] . '" /> 
<input type="hidden" name="hdfs_photo_pictures_' . $count . '[]" value="' . $photo_picturesfs_lis[$w] . '" />
<span class="a_remove" onclick="callFileUploaderRemove(\'photo_gal_' . $count . '_' . $w . '\')"><i class="icon-remove"></i></span> 
' . (trim($photo_pictures_lis[$w]) ? '<a href="naac/' . $photo_pictures_lis[$w] . '" onclick="window.open(this.href,\'targetWindow\', toolbar=\'no\',status=\'no\',menubar=\'no\', scrollbars=\'yes\', resizable=\'yes\', width=\'300\', height=\'300\');
 return false;">' . substr($photo_pictures_lis[$w],0,15) . '</a>'  : '') . '

</div>';
               }
           }
   
          

    		$subject_details.='<tr>
                  <td >'.($count+1).'</td>
                  <td height="30"><input name="doc_number[]" type="text" class="form-control" id="doc_number[]" size="5" value="'.$r_doc_number.'" />
        		  <td height="30"><input name="desg_name[]" type="text" class="form-control" id="desg_name[]" size="25" value="'.$r_desg_name.'" /></td>
        		  <input name="id[]" type="hidden"  id="id[]" value="'.$r_id.'" /></td>
        		  <td height="30">
        		  <input name="doc_type[' . $count . ']" id="doc_type_' . $count . '" type="radio" value="QN" '.($r_doc_type=="QN"?'checked':'').' />&nbsp;QN&nbsp;
 	            <input name="doc_type[' . $count . ']" id="doc_type_' . $count . '" type="radio" value="QL" '.($r_doc_type=="QL"?'checked':'').' />&nbsp;QL&nbsp;
 	           <input name="doc_type[' . $count . ']" id="doc_type_' . $count . '" type="radio" value="DOC" '.($r_doc_type=="DOC"?'checked':'').' />&nbsp;DOC
        		  </td>
              <td height="30" style="display:none;><input name="desg_order[]" type="text" class="form-control" id="desg_order[]" size="5" value="'.$r_desg_order.'" />
        		 </td>
        		 <td><input class="form-control multi_upload" name="tattach" id="photo_pictures_' . $count . '" type="file" multiple="true">
                    <span id="progress_photo_pictures_' . $count . '"></span>  </td>
                 <td id="panel_photo_pictures_' . $count . '">' . $photo_pictures_li . '</td>
                  <td id="panelsize_photo_pictures_' . $count . '">' . $photo_pictures_filesize . '</td>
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
<?PHP   echo $basic_js_details_array['basic']; ?>
<script src="js/fileUploader.js"></script>
<script>


$(document).ready(function() {  
     callFileUploaderInit();
});

//////////////////////////Row Add//////////////////////////
function subject_addRow()
{
    var tbl = document.getElementById('mySampleTable');
    var lastRow = tbl.rows.length;

    var iteration = lastRow;
     var i=iteration-1;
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
    el.name = 'doc_number[]';
    el.id = 'doc_number[]';
    el.size = 5;
    cellTwo.appendChild(el);

    var cellTwo = row.insertCell(2);
    var el = document.createElement('input');
    el.type = 'text';
    el.className = 'form-control';
    el.name = 'desg_name[]';
    el.id = 'desg_name[]';
    el.size = 25;
    cellTwo.appendChild(el);
    
    var cellTwo = row.insertCell(3);
    cellTwo.innerHTML='<input name="doc_type['+i+']" id="doc_type_'+i+'"  type="radio" value="QN"   />&nbsp;QN&nbsp;<input name="doc_type['+i+']" id="doc_type_'+i+'" type="radio" value="QL" />&nbsp;QL&nbsp;<input name="doc_type['+i+']" id="doc_type_'+i+'"  type="radio" value="DOC"   />&nbsp;DOC';
    
    var cellTwo = row.insertCell(4);
    cellTwo.innerHTML = '<input type="file" name="tattach" id="photo_pictures_' + i + '" class="form-control multi_upload" multiple="true" /><span id="progress_photo_pictures_' + i + '"></span>';
            
    var cellTwo = row.insertCell(5);
    cellTwo.id='panel_photo_pictures_' + i;
    cellTwo.innerHTML = '';
    
    var cellTwo = row.insertCell(6);
    cellTwo.id='panelsize_photo_pictures_' + i;
    cellTwo.innerHTML = '';


    /*var cellThree = row.insertCell(2);
    var el = document.createElement('input');
    el.type = 'text';
    el.className = 'form-control';
    el.name = 'desg_order[]';
    el.id = 'desg_order[]';
    el.size = 5;
    cellThree.appendChild(el);*/
    
callFileautoUploader('photo_pictures_'+i,'multi');
}
function callFileUploaderInit() { 
           $( ".multi_upload" ).each(function( index ) {
              var fId = $( this ).attr('id');
              callFileautoUploader(fId,'multi');
            });
        }
        function callFileUploaderRemove(fId) {
            $('#' + fId).remove();
        }
        function callFileautoUploader(fId,ftype) {

        $('#' + fId).change(function () {

        $(this).simpleUpload("naac_attachment.php", {
//"jpg", "jpeg", "png", "gif",
            allowedExts: ["pdf","doc","docx" ], 
            maxFileSize: 62000000, //62MB in bytes 
            data: {   flag: 2  },
            start: function (file) { 
                $('#progress_' + fId).html(""); 
            }, 
            progress: function (progress) { 
                if(progress<100)
                $('#progress_' + fId).html("<p class='text-loading'>Uploading: " + Math.round(progress) + "%</p>");
                else
                $('#progress_' + fId).html("<p class='text-loading'>Loading...</p>");
            }, 
            success: function (data) { 
              //  console.log(data);
                $('#progress_' + fId).html("");
                var fid = 'success_' + parseInt(Math.random() * (99999 - 10001) + 10001);
                if (data.success == true) {    
                    var tdata = ' <div id="' +fid+ '" class="attach_img" >' +
                     '<input type="hidden" name="hd_' +fId + (ftype=='single'?'':'[]')+ '" value="' + data.fileUrl+ '" /><input type="hidden" name="hdfs_' +fId + (ftype=='single'?'':'[]')+ '" value="' + data.fileSize+ '" />  ' +
                     '<a href="naac/' + data.fileUrl+ '" target="_blank" >' + data.fileName+ '</a>' +
                     '<span class="a_remove" onclick="callFileUploaderRemove(\'' + fid + '\')"><i class="icon-remove"></i></span>' +
                     '</div>'; 
                    if(ftype=='single') {
                        $('#panel_' + fId).html(tdata); 
                        $('#panelsize_' + fId).html(data.fileSize); 
                    }
                    else{
                        $('#panel_' + fId).append(tdata);
                        $('#panelsize_' + fId).append(data.fileSize); 
                    }
                        
                  } else if (data.success == false) {
                      var tdata='<div id="' + fid + '" class="template-gallery"><span style="color:#FF0000;">' + data.error + ": " + data.message + " <a href='#' onclick='callFileUploaderRemove(\"" + fid + "\")'>Clear</a></span></div>";
                      if(ftype=='single') 
                        $('#panel_' + fId).html(tdata); 
                      else
                        $('#panel_' + fId).append(tdata);
                }
            }, 
            error: function (error) { 
                 $('#progress_' + fId).html("");
                 var fid = 'error_' + parseInt(Math.random() * (99999 - 10001) + 10001);
                 var tdata='<div id="' + fid + '" class="template-gallery"><span style="color:#FF0000;">' + error.name + ": " + error.message + " <a href='#' onclick='callFileUploaderRemove(\"" + fid + "\")'>Clear</a></span></div>";
                 if(ftype=='single') 
                    $('#panel_' + fId).html(tdata); 
                 else
                    $('#panel_' + fId).append(tdata); 
            } 
        }); 
    });
}
</script>
  </body>
</html>
