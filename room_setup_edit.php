<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs
$edit_row_id='';

if($_SERVER['REQUEST_METHOD']=='POST')
{
if($_POST['delete']=='Confirm')
{
$confirm=$_POST['confirm'];
$sql_query='UPDATE hostel_rooms_tb SET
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
$room_no=$_POST['room_no'];
$hd_room_no=$_POST['hd_room_no'];
$room_name=$_POST['room_name'];
$room_type=$_POST['room_type'];
$block_id=$_POST['block_id'];
$floor_name=$_POST['floor_name'];
$edit_row_id=$_POST['edit_row_id'];
$bed_count=$_POST['bed_count'];
$room_no=addslashes($room_no);
$hd_room_no=addslashes($hd_room_no);
if($hd_room_no!=$room_no)
$row_count=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM hostel_rooms_tb WHERE  del=1 AND room_id="'.$room_no.'" ');
else
$row_count=0;

if($row_count==0)
{
$room_name =addslashes($room_name);
$room_type =addslashes($room_type);
$block_id =addslashes($block_id);
$floor_name =addslashes($floor_name);
$bed_count =addslashes($bed_count);

//the submit button has been pressed
$sql_update='UPDATE hostel_rooms_tb SET
room_id="'.$room_no.'",
room_name="'.$room_name.'",
room_type="'.$room_type.'",
block_id="'.$block_id.'",
floor_name="'.$floor_name.'",
bed_count="'.$bed_count.'",
updated_dt="'.$a_user_dt.'",
updated_ip="'.$a_user_ip.'",
updated_by="'.$a_username.'"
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
else
{
$report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Room No Already Exists ..</div>';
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


$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND id=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_ref=$row_c_academic['class_academic_year'];
$di_semester_enable=$row_c_academic['odd_even_sem'];


?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic']; ?>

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

										   $search_string=" AND ( room_id LIKE '%".addslashes($_REQUEST['search'])."%'  OR room_name LIKE '%".addslashes($_REQUEST['search'])."%'  OR floor_name LIKE '%".addslashes($_REQUEST['search'])."%' ) ";


 $news_link_details="search=".addslashes($_REQUEST['search'])."&";
										}

										 $sql_section_region='SELECT * FROM hostel_rooms_tb  where  del =1  '.$search_string.' ';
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

                                <th>Room Id </th>
								 <th>Room Name </th>
								 <th>Room Type </th>
								  <th>Block </th>
								   <th>Floor </th>
								 <th></th>
                              </tr>
                            </thead>
                            <tbody>
		<?PHP
		$block_details_array=array();
		$room_type_array=array();
			$sql_section_1='SELECT * FROM hostel_blocks_tb WHERE  del=1  ORDER BY block_name ASC';
			$result_section_1=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_1);
			while(($row_section_1=mysqli_fetch_array($result_section_1))!=false)
			{
			   $id=$row_section_1['id'];
			   $block_id=$row_section_1['block_id'];
			   $block_name=$row_section_1['block_name'];
			   $block_type=$row_section_1['block_type'];
			   $block_details_array[$id]= stripslashes($block_type).' : '.stripslashes($block_id).' : '.stripslashes($block_name);
			   $room_type_array[$id]= stripslashes($block_name);
			 }


$sql='SELECT * FROM  hostel_rooms_tb WHERE del=1 '.$search_string.' ORDER BY ABS(room_id) ASC  LIMIT '.$start.','.$limit;
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
$row_count= mysqli_num_rows($result);
if($row_count>0){
while(($rows=mysqli_fetch_array($result))!=false)
{
$p_id = $rows['id'];
$room_id = $rows['room_id'];
	$room_name = $rows['room_name'];
	$room_type = $rows['room_type'];
	$block_id = $rows['block_id'];
	$floor_name = $rows['floor_name'];

	$room_id=stripslashes($room_id);
	$room_name=stripslashes($room_name);
	$room_type=stripslashes($room_type);
	$block_id=$block_details_array[$block_id];
	$room_type1=$room_type_array[$room_type];
	$floor_name=stripslashes($floor_name);

       echo '<tr class="odd gradeX" >
       <td >'.$room_id.'</td>
		 <td >'.ucwords($room_name).'</td>
		 <td >'.ucwords($room_type1).'</td>
		<td >'.ucwords($block_id).'</td>
		 <td >'.ucwords($floor_name).'</td>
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

	 $sql='SELECT * FROM  hostel_rooms_tb WHERE del=1 and id="'.$edit_row_id.'" ';
	 $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
	 $rows=mysqli_fetch_array($result);
$p_id = $rows['id'];
$room_id=$rows['room_id'];
$room_name=$rows['room_name'];
$room_type=$rows['room_type'];
$block_id=$rows['block_id'];
$floor_name=$rows['floor_name'];
$bed_count=$rows['bed_count'];

$room_id=stripslashes($room_id);
$room_name=stripslashes($room_name);
$room_type=stripslashes($room_type);
$block_id=stripslashes($block_id);
$floor_name=stripslashes($floor_name);
$bed_count=stripslashes($bed_count);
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
                   		 <label for="block_id" class="control-label col-sm-2">Block <span class="text-danger" >*</span></label>
                   		 <div class="col-sm-3"> <select name="block_id" class="form-control" id="block_id" style="width:210px;" required><option value="">--Select--</option>
			<?PHP

			$sql_btype='SELECT DISTINCT(block_type) FROM hostel_blocks_tb WHERE  del=1 AND block_type!="Type" ORDER BY block_type ASC';
               $result_btype=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_btype);
               while(($row_btype=mysqli_fetch_array($result_btype))!=false)
               {
                   $block_type_ref=$row_btype[0];

			   $sql_section_1='SELECT * FROM hostel_blocks_tb WHERE  del=1 AND block_type="'.$block_type_ref.'"  ORDER BY block_name ASC';
			   $result_section_1=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_1);
                  if(mysqli_num_rows($result_section_1)>0)
                  {
                       echo '<optgroup label="'.$block_type_ref.'">';
			   while(($row_section_1=mysqli_fetch_array($result_section_1))!=false)
			   {
				   $id=$row_section_1['id'];
				   $block_idd=$row_section_1['block_id'];
				   $block_name=$row_section_1['block_name'];
				    if($id==$block_id)
				   echo '<option value="'.$id.'" selected>'.stripslashes($block_idd).' : '.stripslashes($block_name).'</option>';
				   else
				   echo '<option value="'.$id.'">'.stripslashes($block_idd).' : '.stripslashes($block_name).'</option>';

			  }
                      echo '</optgroup>';
                 }
               }



			?>
			</select>
                   		 </div>
                    </div>

                    <div class="form-group ">
                   		 <label for="room_type" class="control-label col-sm-2">Room Type<span class="text-danger" >*</span></label>
                   		 <div class="col-sm-3"> <select name="room_type" class="form-control" id="room_type" style="width:210px;" required><option value="">--Select--</option>
			<?PHP

			$sql_btype='SELECT DISTINCT(block_type) FROM hostel_blocks_tb WHERE  del=1 AND block_type="type" ORDER BY block_type ASC';
               $result_btype=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_btype);
               while(($row_btype=mysqli_fetch_array($result_btype))!=false)
               {
                   $block_type_ref=$row_btype[0];

			   $sql_section_1='SELECT * FROM hostel_blocks_tb WHERE  del=1 AND block_type="'.$block_type_ref.'"  ORDER BY block_name ASC';
			   $result_section_1=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_1);
                  if(mysqli_num_rows($result_section_1)>0)
                  {
                       echo '<optgroup label="'.$block_type_ref.'">';
			   while(($row_section_1=mysqli_fetch_array($result_section_1))!=false)
			   {
				   $id=$row_section_1['id'];
				   $block_idd1=$row_section_1['block_id'];
				   $block_name1=$row_section_1['block_name'];
				    if($id==$room_type)
				   echo '<option value="'.$id.'" selected>'.stripslashes($block_name1).'</option>';
				   else
				   echo '<option value="'.$id.'">'.stripslashes($block_name1).'</option>';

			  }
                      echo '</optgroup>';
                 }
               }



			?>
			</select>
                   		 </div>
                    </div>

                     <div class="form-group ">
                     		<label for="room_no" class="control-label col-sm-2">Room No <span class="text-danger" >*</span></label>
                     		<div class="col-sm-3">
                     		<input name="room_no" type="text" class="form-control" id="room_no" size="25" value="<?PHP  echo htmlentities($room_id, ENT_QUOTES) ?>" required />
			<input name="hd_room_no" type="hidden" id="hd_room_no" value="<?PHP  echo htmlentities($room_id, ENT_QUOTES) ?>" />
                       		</div>
                       </div>

                     <div class="form-group ">
                       <label for="room_name" class="control-label col-sm-2">Room Name</label>
                             <div class="col-sm-3">
							<input name="room_name" type="text" class="form-control" id="room_name" size="25" value="<?PHP  echo htmlentities($room_name, ENT_QUOTES) ?>" />
                                         </div>
                                      </div>
                <div class="form-group ">
				 <label for="floor_name" class="control-label col-sm-2">Floor </label>
				 <div class="col-sm-3"><input name="floor_name" type="text" class="form-control" id="floor_name" size="25" value="<?PHP  echo htmlentities($floor_name, ENT_QUOTES) ?>" /></div>
					  </div>
<div class="form-group ">
				 <label for="bed_count" class="control-label col-sm-2">Bed</label>
				 <div class="col-sm-3"> <input name="bed_count" type="text"  class="form-control" id="bed_count" size="15"  value="<?PHP  echo htmlentities($bed_count, ENT_QUOTES) ?>" /></div>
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

   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_time_picker'].$basic_js_details_array['text_editor'];?>
<script>
$(function() {

  $('#i_date').datetimepicker({
	format: "DD-MM-YYYY HH:mm"
    });
 });

 function SelectType()
{

var type=document.getElementById('c_type').value;

if(type == "Postal"){

document.getElementById('courier_details').style.display = 'none';
document.getElementById('hand_details').style.display = 'none';
}
if(type == "Courier"){

document.getElementById('courier_details').style.display = 'block';
document.getElementById('hand_details').style.display = 'none';
}
if(type == "Hand"){
document.getElementById('courier_details').style.display = 'none';
document.getElementById('hand_details').style.display = 'block';
}

}

</script>




  </body>
</html>
