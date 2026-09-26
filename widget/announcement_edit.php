<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$edit_row_id='';

if($_SERVER['REQUEST_METHOD']=='POST')
{
if($_POST['delete']=='Confirm')
{
$confirm=$_POST['confirm'];
$sql_query='UPDATE staff_announcement SET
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
else if($_POST['Submit']=='Save')
{
$edit_row_id=$_POST['edit_row_id'];
$u_page_title=$_POST['page_title'];
$u_page_desc=$_POST['page_desc'];
$u_from_date=$_POST['from_date'];
$u_to_date=$_POST['to_date'];
$u_a_for=$_POST['a_for'];
$u_tv_widget=$_POST['tv_widget'];
$u_tv_flash=$_POST['tv_flash'];
$u_page_title=addslashes($u_page_title);
$u_page_desc=addslashes($u_page_desc);
$u_a_for=addslashes($u_a_for);
$u_tv_widget=addslashes($u_tv_widget);
$u_tv_flash=addslashes($u_tv_flash);

if($u_from_date)
  $u_from_date=date('Y-m-d',strtotime($u_from_date));
if($u_to_date)
  $u_to_date=date('Y-m-d',strtotime($u_to_date));



//the submit button has been pressed
$sql_update='UPDATE staff_announcement SET
title = "'.$u_page_title.'",
description = "'.$u_page_desc.'",
from_date = "'.$u_from_date.'",
to_date = "'.$u_to_date.'",
a_for = "'.$u_a_for.'",
tv_widget = "'.$u_tv_widget.'",
tv_flash = "'.$u_tv_flash.'",
updated_dt= "'.$a_user_dt.'",
updated_ip= "'.$a_user_ip.'",
updated_by= "'.$a_username.'"
where id ="'.$edit_row_id.'"';

$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_update);
if($result)
{
$report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Successful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Unsuccessful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
else if(sizeof($_POST['update'])>0)
{
$update=$_POST['update'];
foreach($update as $edit_row_id)
break;

///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>

	<script>


	</script>
  </head>

  <body>

  <section id="container" class="">
      <!--header start-->
      <?PHP   require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP   require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		     <?PHP   echo $breadcrumb_details ;	?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>
                  <div class="col-lg-12">
				  <section class="panel">
                      <div class="panel-body">

					  <?PHP   if($edit_row_id=='')
					  { ?>
					<form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >


							 <div class="form-group ">

                                          <div class="col-sm-6">

										  <div class="col-sm-6">

										   <input class="form-control " id="search" name="search" type="text" autocomplete="off" value="<?PHP echo $_REQUEST['search']; ?>" onKeyUp="dodacheckalphanum(this)"  />
										   </div>
										   <div class="col-sm-2" style="padding-left:0px;">

										   <button class="btn btn-sm btn-info icon-search"   title="Search" id="searchbtn" name="searchbtn"  value="Search" >
										 </button>
										   </div>
                                          </div>

										   <div  class="col-sm-6">
										   <ul class="pagination pagination-sm pull-right">
										   <?PHP

										if (ctype_alnum(str_replace(' ','',$_REQUEST['search'])) || ctype_alnum(str_replace(',','',$_REQUEST['search'])) || ctype_alnum(str_replace('-','',$_REQUEST['search'])) || ctype_alnum(str_replace('.','',$_REQUEST['search'])))
										{
										  
										   $search_string=" AND ( title LIKE '%".addslashes($_REQUEST['search'])."%'  OR description LIKE '%".addslashes($_REQUEST['search'])."%' ) ";
										  
										
 $news_link_details="search=".addslashes($_REQUEST['search'])."&";
										}

										 $sql_section_region='SELECT * FROM staff_announcement  where  del =1  '.$search_string.' ';
										 //echo $sql_section_region;
										  $total_pages=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region));
										  $limit=20;
										  $start=0;
										  $page=$_REQUEST['page'];
										  $pagenation_details=call_pagenation($total_pages,$url,$page,$news_link_details,$limit);
										  if($pagenation_details[1])
										  $start=$pagenation_details[1];

										if(($start+$limit)>$total_pages)
										$current_count=$total_pages;
										else
										$current_count=($start+$limit);
										if($total_pages>0)
										echo 'Showing '.($start+1).' to '.($current_count).' of '.$total_pages.' entries';
										else
										echo 'Showing 0 to 0 of 0 entries';
	                                  ?>
									  </ul>
                                </div>




                               </div>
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
                          <table class="table table-hover" id="sample_1">
                            <thead>
                              <tr>

                                <th>Title </th>
								 <th>For </th>
								 <th>From Date</th>
								 <th>Display </th>
								 <th></th>
                              </tr>
                            </thead>
                            <tbody>
		<?PHP 
		

	 
		$sql='SELECT * FROM  staff_announcement WHERE del=1 '.$search_string.' ORDER BY from_date DESC LIMIT '.$start.','.$limit;
		$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
 $row_count= mysqli_num_rows($result);
 if($row_count>0){
		while(($rows=mysqli_fetch_array($result))!=false)
	   {
            $p_id = $rows['id'];
            $p_title= $rows['title'];
            $p_from_date= $rows['from_date'];
            $p_a_for= $rows['a_for'];
            $p_tv_widget= $rows['tv_widget'];
            $p_tv_flash= $rows['tv_flash'];

$p_from_date = date("d-m-Y",strtotime ($p_from_date)); 
                    echo '<tr class="odd gradeX" >
					      <td >'.ucwords($p_title).'</td>
                                
								 <td >'.ucwords($p_a_for).'</td>
								 <td >'.$p_from_date.'</td>
								 <td >'.substr(($p_tv_widget==1?'Widget, ':'').($p_tv_flash==1?'Flash, ':''),0,-2).'</td>
								<td nowrap>

								<button class="btn btn-sm btn-primary"   title="Edit" id="inline_save_'.$counter.'" name="update['.$counter.']"  value="'.$p_id.'" ><i class="icon-pencil"></i></button>

								<a class="btn btn-sm btn-danger padding_8" title="Trash" id="inline_delete_'.$counter.'" data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$p_id.'\'"><i class="icon-trash " ></i></a>
								</td>
                           </tr>';
						   $counter++;
			}

			}else{
			echo '<tr class="odd gradeX"><td colspan="3">No data available</td> </tr>';

			}



			?>



                            </tbody>
                          </table>

						   <div class="col-sm-12">
						   <div  class="text-center">
								<?PHP echo  $pagenation_details[0] ?>
                          </div>
						  </div>
						  </form>
				      <?PHP 
					  }
					  else
					  {
          		
					  if($edit_row_id!='')
					  {
   
	
$afor_array=array('all', 'student', 'staff');

    $sql='SELECT * FROM  staff_announcement WHERE del=1 and id="'.$edit_row_id.'" ';
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
    $rows=mysqli_fetch_array($result);
    $p_id = $rows['id'];
    $p_title= $rows['title'];
    $p_description= $rows['description'];
    $p_from_date= $rows['from_date'];
    $p_to_date= $rows['to_date'];
    $p_a_for= $rows['a_for'];
    $p_tv_widget= $rows['tv_widget'];
    $p_tv_flash= $rows['tv_flash'];

 $p_title=stripslashes($p_title);
  $p_description=stripslashes($p_description);
  if($p_from_date!='0000-00-00' && $p_from_date)
  $p_from_date=date('d-m-Y',strtotime($p_from_date));
  else
  $p_from_date='';
  if($p_to_date!='0000-00-00' && $p_to_date)
  $p_to_date=date('d-m-Y',strtotime($p_to_date));
  else
  $p_to_date='';

	$afor_str='';
	foreach($afor_array as $afor)
	{
		$tchecked='';
		if($afor==$p_a_for)
		$tchecked='checked'; 
		$afor_str.='<label><input name="a_for" type="radio"    value="'.$afor.'" '.$tchecked.' />&nbsp; '.ucwords($afor).' &nbsp; </label>';
	}
					}


					  ?>

				   <div class="form">

								 <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.$_REQUEST['page'].'&search='.$_REQUEST['search'] ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>


                      <div class="row">
                      <section class="panel">

                          <div class="panel-body bio-graph-info">

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

                    <div class="form-group ">
                   		 <label for="page_title" class="control-label col-sm-2">Title  <span class="text-danger">*</span></label>
                   		 <div class="col-sm-3"> <input name="page_title" type="text" class="form-control" maxlength="255" required value="<?PHP    echo htmlentities($p_title, ENT_QUOTES) ?>" />
                   		 </div>
                    </div>
                     <div class="form-group ">
                     		<label for="i_date" class="control-label col-sm-2">From Date <span class="text-danger" >*</span></label>
                     		<div class="col-sm-3">
                     		 <input name="from_date" type="text"  class="form-control calendar"  id="from_date"  required value="<?PHP echo $p_from_date; ?>"  maxlength="10" />
                       		</div>
							 <label for="i_category" class="control-label col-sm-2">To Date<span class="text-danger" >*</span></label>
                             <div class="col-sm-3">
							 <input name="to_date" type="text"  class="form-control calendar"  id="to_date"  required value="<?PHP echo $p_to_date; ?>"  maxlength="10" />	
                                         </div>
                       </div>

                     
                <div class="form-group "> 
				 <label for="a_for" class="control-label col-sm-2">For </label>
				 <div class="col-sm-3"> <?PHP echo $afor_str ?></div>
					  </div>

<div class="form-group "> 
				 <label for="a_for" class="control-label col-sm-2">Show </label>
				 <div class="col-sm-3"> 
				 <label>  <input   name="tv_widget" type="checkbox" id="tv_widget"   value="1" <?PHP echo ($p_tv_widget==1?'checked':'') ?> /> TV Screen </label>
                <label>  <input   name="tv_flash" type="checkbox" id="tv_flash"  value="1" <?PHP echo ($p_tv_flash==1?'checked':'') ?> /> TV Flash </label>
                </div>
					  </div>
					  
                    <div class="form-group ">
                    <label for="page_desc" class="control-label col-sm-2">Description <span class="text-danger">*</span></label>
                    <div class="col-sm-5"><textarea name="page_desc" class="form-control" rows="5"  id="elm2" required><?PHP    echo htmlentities($p_description, ENT_QUOTES) ?></textarea>
                    </div>
                    </div>

                   		   <div class="form-group">
                                          <div class="col-sm-offset-2 col-sm-10">
										  <input type="hidden" name="edit_row_id" value="<?PHP   echo $edit_row_id ?>" />
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Save">Save</button>
                                              <button class="btn btn-default" type="reset">Reset</button>
                                          </div>
                                      </div>

                                  </form>
                              </div>
                          </div>
                      </section>
					  </div>





									  <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.$_REQUEST['page'].'&search='.$_REQUEST['search'] ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>


                              </div>
							   <?PHP   } echo $report ?>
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
<span id="update_script">  </span>

 <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker'].$basic_js_details_array['text_editor'];?>
<script>
$(document).ready(function() {
 $('#from_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
  $('#to_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
  callDatepicker();
});


function callDatepicker()
{
  var from_date=document.getElementsByName('from_date');
    var to_date=document.getElementsByName('to_date');
  setDatepicker("#from_date","#to_date");
}

function setDatepicker(frange,trange)
{

$( frange ).datepicker( "remove" );
$( trange ).datepicker( "remove" );

var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
endDate: "'"+trval+"'" });
}
else{
  $(frange ).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0  });
}
if(frval)
{
$(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
startDate: "'"+frval+"'"  });
}
else {
  $( trange ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0   });
}


$(frange+", "+trange).change(function(){
var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$( frange ).datepicker( "remove" );
$(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
endDate: "'"+trval+"'" });
}
if(frval)
{
$( trange ).datepicker( "remove" );
$(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
startDate: "'"+frval+"'"  });
}
});
}
</script>



  </body>
</html>
