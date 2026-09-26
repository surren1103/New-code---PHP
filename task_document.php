<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
include('task_config.php');
$a_username=$_SESSION['empusername_login']; 
$email_postion_search_str=getMemberCurrent($a_username);
$edit_row_id=''; 

if($_SERVER['REQUEST_METHOD']=='POST')
{
 if($_POST['delete']=='confirm')
{
$confirm=$_POST['confirm'];
$edit_row_id=$_POST['edit_row_id'];
$edit_row_id=addslashes($edit_row_id);
$confirm=addslashes($confirm);
if($confirm && $edit_row_id){
$sql_query='UPDATE t_document SET 
	del= "0",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$confirm.'" AND t_id = "'.$edit_row_id.'"';  
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"],  $sql_query);
}
if($result)
{
$report='<br><div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are deleted...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Delete','Successful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<br><div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Delete','Unsuccessful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
} 
}
else if($_POST['Submit']=='Save')
{
    
$edit_row_id=$_POST['edit_row_id'];
$t_d_type=$_POST['d_type'];
$t_d_order=$_POST['d_order'];
$t_d_id=$_POST['d_id'];
$t_d_title=$_POST['d_title'];
$edit_row_id=addslashes($edit_row_id);
if($edit_row_id){
    for($i=0;$i<sizeof($t_d_title);$i++){
        $f_d_type=addslashes($t_d_type[$i]);
        $f_d_order=addslashes($t_d_order[$i]);
        $f_d_id=addslashes($t_d_id[$i]);
        $f_d_title=addslashes($t_d_title[$i]);
        if($f_d_id && is_numeric($f_d_id)){
            $sql_query='UPDATE t_document SET  
            	title= "'.$f_d_title.'",
            	d_type= "'.$f_d_type.'",
            	d_order= "'.$f_d_order.'", 
            	
            	updated_dt= "'.$a_user_dt.'",
            	updated_ip= "'.$a_user_ip.'",
            	updated_by= "'.$a_username.'"
            	where id = "'.$f_d_id.'" AND t_id = "'.$edit_row_id.'"';	 
            $result=mysqli_query($GLOBALS["__CIS_MYSQLI"],  $sql_query);
        }
    }  
}
if($result)
{
$report='<br><div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are deleted...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Successful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<br><div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Unsuccessful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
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
$memresult=memberString($email_postion_search_str, $a_username, date('Y-m-d')); 
$member_name_filter_str=$memresult[0];
if($edit_row_id=='')$edit_row_id=$_REQUEST['id'];
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP  echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>
  </head>
  <body>
  <section id="container" class=""> 
      <?PHP  require('header.php'); ?>  
         <?PHP  require('sidebar.php'); ?>       
      <section id="main-content">
          <section class=" wrapper">
		     <?PHP  echo $breadcrumb_details ;	?>			 
              <div class="row">
	  	 <?PHP 			  
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.'<aside class="profile-info col-lg-9">';
			  else
			  echo '<aside class="profile-info container col-lg-12">';
			   ?>			  
                  <div class="col-lg-12">
				  <section >
				    <?PHP 
				 
				    if($edit_row_id=='') { ?>
	<div class="row">
	<form class="cmxform form-horizontal tasi-form" id="signupForm" method="post"   >     
	<div class="row">
	
	  <?PHP	  
 $sql_section='SELECT * FROM  t_client_master WHERE del=1  ORDER BY client_name ASC';
	$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	$row_count= mysqli_num_rows($result_section);
	$client_details=array();
	while(($row_section=mysqli_fetch_array($result_section))!=false)
	{			
    	$c_id=$row_section['id'];
    	$client_id=$row_section['client_id'];
    	$client_name=$row_section['client_name']; 
        $client_details[$c_id] = $client_name; 
	} 
	 $dept_auth_str=committeeAuthentication('e_department',  'c_');
	 $ref_id_str='';
	 $sql_section = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT ref_id  FROM  tv_academic_event WHERE del=1 '.$dept_auth_str.' ORDER BY event_date ASC '); 
     while(($row_section=mysqli_fetch_array($sql_section))!=false)
     {			
         $task_sid=$row_section['ref_id'];
         $ref_id_str.=" id='$task_sid' OR";
     }
     if($ref_id_str)$ref_id_str=" AND (".substr($ref_id_str,0,-2).")";
                
                
	
		$counter=0;											
 $sql_section='SELECT id, task_id, task_name, client_id, start_date, status FROM  
            t_task_allocation WHERE del=1 AND status="Open" '.$member_name_filter_str.$ref_id_str.' ORDER BY start_date ASC ';  
          $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
          $row_count= mysqli_num_rows($result_section);
          if($row_count>0){  
          while(($row_section=mysqli_fetch_array($result_section))!=false)
          {			
                $task_sid=$row_section['id'];
                $task_title=$row_section['task_name'];
                $task_id=$row_section['task_id'];
                $client_id=$row_section['client_id'];
                $start_date=$row_section['start_date'];
                
                
                
                echo '<div class="col-sm-3">
                
                <div class="ft-mtask"> 
                    <div class="ft-mtask-content"> 
                    <div class="row-wrapper">
                    <p class="mtask-categroy">' . $client_details[$client_id] . '</p>
                    <h2 class="mtask-title">' . $task_sid . ': ' . $task_title . '</h2>
                    </div>
                    <ul class="mtask-details">
                    <li class="mtask-details-item"><span class="title">Program Date</span><span class="value">' . date('d-m-Y H:i a', strtotime($start_date)) . '</span></li>
                    <li class="mtask-details-item"><span class="title"> &nbsp; </span><span class="value"> &nbsp; </span></li> 
                    </ul> 
                    <a  href="task_document.php?id='.$task_sid.'" class="btn btn-block btn-primary ft-submit-btn">Upload Document</a>  
                    </div>
                    </div>  
                          </div>';
			    $counter++;
			    if($counter%4==0) echo '</div><div class="row">';
          }     
          }
        
       
         
 
          
	   ?>
	  </div> 
          </form></div>
					
					<?PHP } else { ?>
					  <section class="panel"> 
                      <div class="panel-body">
                          <div class="form"> 
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post"  >         
                                       <div align="right"><a href="task_document.php"  class="btn btn-sm btn-default" ><i class="icon-arrow-left"></i> Back</a></div> 
                                       
                                        <div class="form-group ">
                                          <label for="task_document" class="control-label col-sm-2">Select Document</label>
                                          <div class="col-sm-4">
                                                <input type="file" name="tattach" id="tattach" multiple class="form-control" />
                                                <span>Support: jpg, jpeg, png, gif </span>
                                          </div> 
                                          <div class="col-sm-3"><span id="progress_tattach" ></span><span id="error_tattach" ></span></div>
                                        </div>
                                        
                                          <div class="form-group">
                                          <div class="col-sm-offset-2 col-sm-8">
                                              
                                              <table class="table table-bordered" id="panel_tattach">
                                                  <tr bgcolor="#ccc">
                                                    <td width="10%">S.No.</td>
                                                    <td width="30%">Title</td>
                                                    <td width="20%">Type</td>
                                                    <td width="30%">Attachment</td>
                                                    <td width="10%"></td>
                                                </tr>
                                                  <?PHP 
                                                  
                                                  	    $sql_chapter='SELECT id, title, t_order FROM  t_doc_type WHERE del=1 ORDER BY t_order ASC';
                                                        $result_chapter=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_chapter); 
                                                        $doc_category_str='<select class="form-control" name="d_type[]"><option value="">--Type--</option>';
                                                        $doc_categroy_array=array();
                                                        while(($row_chapter=mysqli_fetch_array($result_chapter))!=false)
                                                        {			
                                                        	$u_id=$row_chapter['id']; 
                                                        	$title=$row_chapter['title'];
                                                        	$t_order=$row_chapter['t_order'];
                                                        	$doc_categroy_array[$u_id]=stripslashes($title);
                                                        	$doc_category_str.='<option value="'.$u_id.'">'.stripslashes($title).'</option>';
                                                        }
                                                        $doc_category_str.='</select>';
	   
                                                      $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM t_document WHERE del=1 AND t_id="'.$edit_row_id.'" ORDER BY d_order ASC ');  
                                                      $row_count= mysqli_num_rows($result_section);
                                                      if($row_count>0){  
                                                          while(($row_section=mysqli_fetch_array($result_section))!=false)
                                                          {			
                                                                $d_id=$row_section['id'];
                                                                $d_title=$row_section['title'];
                                                                $d_type=$row_section['d_type'];
                                                                $d_attach=$row_section['d_attach'];
                                                                $d_order=$row_section['d_order'];
                                                                $dtype_str='';
                                                                if($d_type==''){
                                                                    $dtype_str=$doc_category_str;
                                                                }
                                                                else{
                                                                    $dtype_str='<select class="form-control" name="d_type[]"><option value="">--Type--</option>';
                                                                    foreach($doc_categroy_array as $cid => $clabel){ 
                                                        	            $dtype_str.='<option value="'.$cid.'" '.($cid==$d_type?'selected':'').' >'.$clabel.'</option>';
                                                                    }
                                                                    $dtype_str.='</select>';
                                                                }
                                                                $d_attach_label="";
                                                                if($d_attach){
                                                                    $d_attach_label="<a href='files/task_document/".$d_attach."' target='_blank'>Attachment</a>";
                                                                }
                                                                
                                                              echo '<tr>
                                                              <td><input type="text" class="form-control" name="d_order[]" value="'.$d_order.'" />
                                                              <input type="hidden"   name="d_id[]" value="'.$d_id.'" /></td>
                                                              <td><input type="text" class="form-control" name="d_title[]" value="'.$d_title.'" /></td>
                                                              <td>'.$dtype_str.'</td>
                                                              <td><input type="hidden" class="form-control" name="d_attach[]" value="'.$d_attach.'" />'.$d_attach_label.'</td>
                                                              <td><a class="btn btn-sm btn-danger padding_8" data-toggle="modal" href="#myModal3" onClick="document.getElementById(\'confirm\').value=\''.$d_id.'\'"><i class="icon-trash "></i></a></td>
                                                              </tr>';    
                                                          }
                                                      }
                                                  ?>
                                              </table>
                                              
                                          </div>
                                          </div>
                                        
                                        <div class="form-group">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Save">Save</button> 
											  <input type="hidden" name="edit_row_id" id="edit_row_id" value="<?PHP  echo $edit_row_id ?>" />
                                          </div>
                                      </div>
           						 
           						 <div class="modal fade" id="myModal3" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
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
                                              <button class="btn btn-warning" type="submit" value="confirm" name="delete" >Confirm</button>
                                          </div>
                                      </div>
                                  </div>
                              </div>
                              
           						 </form>
           						 </div>
        							  
							   <?PHP   echo $report ?>
						</div>	 
                  </section>
                  	  <?PHP } ?>
                  	  </section>
                  </div>
				</aside>   	  
              </div>
          </section>
      </section>
      <!--main content end-->
  </section>

 
     </section> 
<textarea id="doct_str_ref" style="display:none;"><?PHP echo htmlentities($doc_category_str, ENT_QUOTES); ?></textarea>
  <?PHP  echo $basic_js_details_array['basic'].$basic_js_details_array['advance'];?>

<?PHP if($edit_row_id){ ?>
    <script src="js/fileUploader.js"></script> 
<script>
$(document).ready(function () { 
    callFileautoUploader("tattach"); 
}); 
function callFileUploaderRemove(fId) {
    $('#' + fId).remove();
}
function callFileautoUploader(fId) {

    $('#' + fId).change(function () {

        $(this).simpleUpload("task_document_more.php", {

            allowedExts: ["jpg", "jpeg", "png", "gif" ], 
            maxFileSize: 51000000, //5MB in bytes 
            data: { tid : $("#edit_row_id").val(), flag: 1  },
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
                $('#progress_' + fId).html("");
                var fid = 'success_' + parseInt(Math.random() * (99999 - 10001) + 10001);
                if (data.success == true) {  
                    var tdata=data.rowdata[0]+"<td>"+$("#doct_str_ref").val()+"</td>"+data.rowdata[1]; 
                    $('#panel_' + fId).append(tdata); 
                  } else if (data.success == false) {
                    $('#error_' + fId).append('<div id="' + fid + '" class="template-gallery"><span style="color:#FF0000;">' + data.error + ": " + data.message + " <a href='#' onclick='callFileUploaderRemove(\"" + fid + "\")'>Clear</a></span></div>");
                }
            }, 
            error: function (error) {  
                var fid = 'error_' + parseInt(Math.random() * (99999 - 10001) + 10001);
                $('#error_' + fId).append('<div id="' + fid + '" class="template-gallery"><span style="color:#FF0000;">' + error.name + ": " + error.message + " <a href='#' onclick='callFileUploaderRemove(\"" + fid + "\")'>Clear</a></span></div>");
            } 
        }); 
    });
}
 
  
</script>
<?PHP } ?>
  </body>
</html>