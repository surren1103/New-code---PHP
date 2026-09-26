<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$edit_row_id='';
$ref_t_type='worktype';

if($_SERVER['REQUEST_METHOD']=='POST')
{
if($_POST['delete1']=='Confirm')
{
$confirm=$_POST['confirm1'];
if($confirm)
{
$sql_query_del='UPDATE t_task_type SET 
	del= "0",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$confirm.'"';	
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query_del);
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
$m_title=$_POST['m_title']; 
$m_id=$_POST['m_id']; 
$m_name=$_POST['m_name']; 
$m_order=$_POST['m_order']; 
    
        

for($i=0;$i<sizeof($m_title);$i++)
{
$value=addslashes($m_title[$i]); 
$f_name=addslashes($m_name[$i]);
$f_order=addslashes($m_order[$i]);
$value=trim($value);
if($value && $m_id[$i]=='')
{
$sql_query="INSERT INTO t_task_type(t_type, title, s_name, t_order, created_dt, created_ip, created_by) VALUES ( '$ref_t_type', '$value', '$f_name', '$f_order', '$a_user_dt', '$a_user_ip', '$a_username') ";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}
else if(is_numeric($m_id[$i]) && $m_id[$i])
{
$sql_query='UPDATE t_task_type SET 
	t_type= "'.$ref_t_type.'",
	title= "'.$value.'",
	s_name= "'.$f_name.'",
	t_order= "'.$f_order.'",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$m_id[$i].'"';	 
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}
}

if($result)
{
$report='<br><div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,$opt,'Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<br><div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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
				  <section class="panel">
                      <div class="panel-body"> 		 
				   <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post">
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
											  <input type="hidden" id="confirm1" name="confirm1" value=""/> 							  
                                              <button class="btn btn-warning" type="submit" value="Confirm" name="delete1" >Confirm</button>
                                          </div>
                                      </div>
                                  </div>
                              </div>        
							  <div class="form-group ">
							  <div class="col-sm-6"> 
									   <table class="table table-hover" id="sample_1">
                            <thead>
                              <tr>
                                
                                <th width="15%">No.</th>
                                <th width="40%">Title</th>
                                <th width="30%">Short NAme</th>
								<th width="15%">&nbsp;&nbsp;&nbsp;&nbsp;</th> 
                              </tr>
                            </thead>
                            <tbody>
							<?PHP  
     
                                
	  $sql_chapter='SELECT id, title, s_name, t_order FROM  t_task_type WHERE del=1 AND t_type="'.$ref_t_type.'" ORDER BY t_order ASC';
      $result_chapter=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_chapter);
	  $counter_chapter=0; 
	  if(mysqli_num_rows($result_chapter)>0)
	  {
	  while(($row_chapter=mysqli_fetch_array($result_chapter))!=false)
	   {			
			$u_id=$row_chapter['id']; 
			$title=$row_chapter['title'];
			$s_name=$row_chapter['s_name'];
			$t_order=$row_chapter['t_order'];
          
        
     
            
					
		echo '<tr class="odd gradeX">                              
                                <td><input class="form-control " id="m_order'.$counter_chapter.'" name="m_order[]" type="text"  value="'.htmlentities($t_order, ENT_QUOTES) .'" /></td>
                                <td> 
								<input class="form-control " id="m_title'.$counter_chapter.'" name="m_title[]" type="text"  value="'.htmlentities($title, ENT_QUOTES) .'" /> 
								<input class="form-control "  name="m_id[]" type="hidden"  value="'.htmlentities($u_id, ENT_QUOTES) .'" />
								</td>
                                                            
                                <td>
                                <input class="form-control " id="m_name'.$counter_chapter.'" name="m_name[]" type="text"  value="'.htmlentities($s_name, ENT_QUOTES) .'" />  </td>
                               
								<td>								
								<a class="btn btn-sm btn-danger padding_8"  id="inline_delete_'.$counter_chapter.' " data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm1\').value=\''.$u_id.'\'"><i class="icon-trash "></i> Delete</a>
								</td> 
                              </tr>';
							 
							   $counter_chapter++;
						}
				}
				else
				{
				  	echo '<tr class="odd gradeX">                   
                                <td><input class="form-control " id="m_order'.$counter_chapter.'" name="m_order[]" type="text"  value="1" /></td>
                                <td> 
								<input class="form-control " id="m_title'.$counter_chapter.'" name="m_title[]" type="text" />  
								</td> 
                                <td><input class="form-control " id="m_name'.$counter_chapter.'" name="m_name[]" type="text"  /> </td>
								<td> </td> 
                              </tr>';
				} ?> 		 
                            
				  </tbody>
				  <tfoot>
				  <tr id="button_add">
				  <th></th>
				  <th></th>
				  <th></th>
				  <th><input name="button" id="button_add1" type="button" class="btn btn-info" onClick="call_add_rows()" value="+ Add New" /></th>
				  </tr>
				  </tfoot>
				  </table>
							  </div>
							  </div>											
								    <div class="form-group">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Save">Save</button>
											  <input type="hidden" name="edit_row_id" value="<?PHP  echo $edit_row_id ?>" />
                                          </div>
                                      </div>
                                  </form>
                              </div>
							   <?PHP   echo $report ?>
						</div>	 
                  </section>
                  </div>
				</aside>   	  
              </div>
          </section>
      </section>
      <!--main content end-->
  </section>

 
     </section>
<textarea id="format_str_ref" style="display:none;"><?PHP echo htmlentities($m_name_str, ENT_QUOTES); ?></textarea>
  <?PHP  echo $basic_js_details_array['basic'].$basic_js_details_array['advance'];?>

<script> 
//////////////////////////Row Add//////////////////////////
function call_add_rows()
{
	var tbl = document.getElementById('sample_1');
	var lastRow = (tbl.rows.length)-1;
	
	var iteration = lastRow; 
	var row = tbl.insertRow(lastRow);
	row.className='odd gradeX';
	
	var cellTwo = row.insertCell(0);	
	var el = document.createElement('input');
	el.type = 'text';
	el.className = 'form-control';
	el.name = 'm_order[]';
	el.id = 'm_order[]';
	el.value = iteration;
	cellTwo.appendChild(el); 
	
	var cellTwo = row.insertCell(1);	
	var el = document.createElement('input');
	el.type = 'text';
	el.className = 'form-control';
	el.name = 'm_title[]';
	el.id = 'm_title[]';
	cellTwo.appendChild(el); 
	
	var cellTwo = row.insertCell(2);	
	var el = document.createElement('input');
	el.type = 'text';
	el.className = 'form-control';
	el.name = 'm_name[]';
	el.id = 'm_name[]';
	cellTwo.appendChild(el);
                                                                                                 
	var cellTwo = row.insertCell(3);	
	 
}
/////////////////////Remove Row////////////////////////////
function call_remove_rows()
{ 
	var tbl = document.getElementById('sample_1'); 
	var lastRow = tbl.rows.length;
	var lastRow_count=parseInt(lastRow-2);
	var r=confirm("Confirm to remove last row!");
	if (r==true)
	{
	if (lastRow > 2) tbl.deleteRow(lastRow - 1);	 
	}
}  
</script>	 
  </body>
</html>