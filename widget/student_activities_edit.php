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
$sql_query='UPDATE event_tb SET
	del= "0",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$confirm.'" and event_for="student" ';
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
if($result)
{
  mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE  event_participant_tb SET   del=0, updated_dt = "'.$a_user_dt.'", updated_ip = "'.$a_user_ip.'", updated_by = "'.$a_username.'" where event_id = "'.$confirm.'" and del =1');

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
$edit_row_id=$_POST['edit_row_id'];
$admission_number=$_POST['admission_number'];
$name_list=$_POST['name_list'];
$prize_name=$_POST['prize_name'];

$event_date=$_POST['event_date'];
$c_category=$_POST['c_category'];
$c_venue=$_POST['c_venue'];
$c_content1=$_POST['c_content1'];
$e_admission_number=$_POST['e_admission_number'];
$e_name_list=$_POST['e_name_list'];
$event_type=$_POST['event_type'];


$c_event=$_POST['c_event'];
$pid=$_POST['pid'];

$c_event=addslashes($c_event);
$c_category=addslashes($c_category);
$c_venue=addslashes($c_venue);
$c_content1=addslashes($c_content1);
$e_admission_number=addslashes($e_admission_number);
$e_name_list=addslashes($e_name_list);
$e_event_type=addslashes($event_type);
$event_date=date('Y-m-d',strtotime($event_date));

  $sql = 'UPDATE  event_tb SET
  event_name = "'.$c_event.'",
  event_type = "'.$e_event_type.'",
  event_category = "'.$c_category.'",
  event_date = "'.$event_date.'",
  event_venue = "'.$c_venue.'",
  event_participants_no = "'.$e_admission_number.'",
  event_participants_name = "'.$e_name_list.'",
  updated_dt = "'.$a_user_dt.'",
  updated_ip = "'.$a_user_ip.'",
  updated_by = "'.$a_username.'"
  where
  id = "'.$edit_row_id.'" and del =1 and event_for="student" ';
$result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);

if($result)
{
  mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE  event_participant_tb SET   del=0, updated_dt = "'.$a_user_dt.'", updated_ip = "'.$a_user_ip.'", updated_by = "'.$a_username.'" where seminar_id = "'.$edit_row_id.'" and del =1');

  for($s_i=0;$s_i<sizeof($prize_name);$s_i++)
  {
  $prize_name[$s_i]=addslashes($prize_name[$s_i]);
  $admission_number[$s_i]=addslashes($admission_number[$s_i]);
  $house_name[$s_i]=addslashes($house_name[$s_i]);
  if($pid[$s_i]!='')
  {
    $sql_insert2 = 'UPDATE  event_participant_tb SET
    prize_name = "'.$prize_name[$s_i].'",
    student_list = "'.$admission_number[$s_i].'",
    student_name_list = "'.$name_list[$s_i].'",
    del = "1",
    updated_dt = "'.$a_user_dt.'",
    updated_ip = "'.$a_user_ip.'",
    updated_by = "'.$a_username.'"
    where
    id = "'.$pid[$s_i].'"';
   }
   else
   {
  $sql_insert2="INSERT INTO event_participant_tb (event_id ,prize_name , student_list , student_name_list, created_dt, 	created_ip, 	created_by) VALUES('$edit_row_id', '$prize_name[$s_i]',  '$admission_number[$s_i]', '$name_list[$s_i]', '$a_user_dt', '$a_user_ip', '$a_username' )";
  }
  $result_2= mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_insert2);
  }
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
										  $search_string=" AND ( event_name LIKE '%".addslashes($_REQUEST['search'])."%' OR event_type LIKE '%".addslashes($_REQUEST['search'])."%' OR event_category LIKE '%".addslashes($_REQUEST['search'])."%' OR event_venue LIKE '%".addslashes($_REQUEST['search'])."%' OR event_date LIKE '%".addslashes($_REQUEST['search'])."%'  ) ";
                      $news_link_details="search=".addslashes($_REQUEST['search'])."&";
										}

										 $sql_section_region='SELECT id FROM  event_tb WHERE del=1 AND event_for="student"  '.$search_string.' ';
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
                                <th>Date </th>
                                <th>Event </th>
                                <th></th>

                              </tr>
                            </thead>
                            <tbody>
		<?PHP 
		$sql_section_region='SELECT * FROM  event_tb WHERE del=1 AND event_for="student" '.$search_string.' ORDER BY event_date DESC, event_name ASC LIMIT '.$start.','.$limit;
		$result_section_region=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region);
 $row_count= mysqli_num_rows($result_section_region);
 if($row_count>0){
		while(($row_section_region=mysqli_fetch_array($result_section_region))!=false)
	   {
			 $p_id = $row_section_region['id'];
			 $event_date= $row_section_region['event_date'];
			 $event_name= $row_section_region['event_name'];
			 $event_category= $row_section_region['event_category'];

			 $event_name=stripslashes($event_name);
			 $event_category=stripslashes($event_category);
       if(trim($event_category))
			$event_name .=' ('.$event_category.')';
      $event_date=date('d-m-Y',strtotime($event_date));


$position_name=substr($position_name,0,-2);
                    echo '<tr class="odd gradeX" >
                                <td >'.$event_date.'</td>
                                 <td >'.$event_name.'</td>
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


              $sql_section='SELECT * FROM event_tb WHERE  del=1 AND id="'.$edit_row_id.'"';
              $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
              $row_section=mysqli_fetch_array($result_section);
              $c_id=$row_section['id'];
              $event_name=$row_section['event_name'];
              $event_type=$row_section['event_type'];
              $event_category=$row_section['event_category'];
              $event_date=$row_section['event_date'];
              $event_venue=$row_section['event_venue'];
              $event_participants_no=$row_section['event_participants_no'];
              $event_participants_name=$row_section['event_participants_name'];


              $event_participants_no=stripslashes($event_participants_no);
              $event_participants_name=stripslashes($event_participants_name);
              $event_name=stripslashes($event_name);
              $event_type=stripslashes($event_type);
              $event_category=stripslashes($event_category);
              $event_venue=stripslashes($event_venue);
              if($event_date!='0000-00-00')
              $event_date=date('d-m-Y',strtotime($event_date));
              else
              $event_date='';
              if($event_type=='')
              $event_type='inter college';

					}


					  ?>

				   <div class="form">

								 <div class="form-group ">
                          <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.$_REQUEST['page'].'&search='.$_REQUEST['search'] ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                    </div>
                      <div class="row">
                      <section class="panel">
                          <div class="panel-body">
						  <div class="form">
              <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="fm_validation" method="post"  >
                <div class="form-group ">
                <label for="staff_id" class="control-label col-sm-2">
                   Title    <span class="text-danger" >*</span>    </label>
                <div class="col-sm-4">
                <input name="c_event" type="text" class="form-control" id="c_event"  maxlength="155" value="<?PHP echo $event_name ?>" />
                </div>
                </div>
                <div class="form-group ">
                <label for="staff_title" class="control-label col-sm-2">
                   Category <span class="text-danger" >*</span>
                </label>
                <div class="col-sm-4">
                 <input name="c_category" type="text" class="form-control"  id="c_category" maxlength="155" value="<?PHP echo $event_category ?>" />
                </div>
                </div>
                <div class="form-group ">
                <label for="staff_name" class="control-label col-sm-2">
                 Type
                </label>
                <div class="col-sm-4">
              <label> <input type="radio" name="event_type" value="inter college" <?PHP if($event_type=='inter college') echo "checked" ?> />&nbsp;Inter College&nbsp;</label>
              <label> <input type="radio" name="event_type" value="intra college" <?PHP if($event_type=='intra college') echo "checked" ?> />&nbsp;Intra College&nbsp;</label>
              <label> <input type="radio" name="event_type" value="national" <?PHP if($event_type=='national') echo "checked" ?> />&nbsp;National&nbsp;</label>
              <label> <input type="radio" name="event_type" value="international" <?PHP if($event_type=='international') echo "checked" ?> />&nbsp;International&nbsp;</label>
                </div>
                </div>

                <div class="form-group ">
                <label  class="control-label col-sm-2">
                  Date
                </label>
                <div class="col-sm-4">
                <input name="event_date" type="text" class="form-control calendar" id="event_date" size="10" maxlength="10" value="<?PHP echo $event_date ?>" />
                </div>
                </div>


            <div class="form-group ">
                <label  class="control-label col-sm-2">
                  Venue
                </label>
                <div class="col-sm-4">
               <input name="c_venue" type="text" class="form-control" id="c_venue" size="20" maxlength="155" value="<?PHP echo $event_venue ?>" />
                </div>
                </div>

            <div class="form-group ">
                <label  class="control-label col-sm-2">
                  Participants
                </label>
                <div class="col-sm-3">
            <textarea name="e_admission_number" id="admission_number_e" class="form-control" onkeyup="call_student_name('e')"><?PHP echo $event_participants_no ?></textarea>
          (Student Id seperate by comma(,))
                </div>
              <label  class="control-label col-sm-1">

                </label>
            <div class="col-sm-3">
           <textarea name="e_name_list" id="name_list_e" class="form-control" readonly><?PHP echo $event_participants_name ?></textarea>
           (Student Name for reference)
                </div>
                </div>
                <h3 >
                Attend / Organize / Winner
                </h3>
                <div class="form-group " >
                            <div class="col-sm-8">
														<p class="text-danger" id="report_span"></p>
                  <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="o_mySampleTable">
                   <tr bgcolor="#CCCCCC">
                   <td width="5%" >S.No.</td>
                   <td width="30%" > Type (Attend/Organize/winner)</td>
                   <td width="30%" >Student ID</td>
                   <td width="35%"  nowrap>Student Name (for reference)</td>
                   </tr>

                   <?PHP
                   $sql_section='SELECT * FROM event_participant_tb WHERE  del=1 AND event_id="'.$edit_row_id.'" ORDER BY id ASC';
                   $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                   if(mysqli_num_rows($result_section)>0)
                   {
                   $check=0;
                   while(($row_section=mysqli_fetch_array($result_section))!=false)
                   {
                   $p_id=$row_section['id'];
                   $prize_name=$row_section['prize_name'];
                   $student_list=$row_section['student_list'];
                   $student_name_list=$row_section['student_name_list'];


                   $prize_name=stripslashes($prize_name);
                   $student_list=stripslashes($student_list);
                   $student_name_list=stripslashes($student_name_list);

                   echo '<tr>
                   <td height="30" valign="middle" nowrap="nowrap" ><label>'.($check+1).'</label></td>
                   <td valign="middle" nowrap="nowrap">
                  <input name="pid[]" type="hidden" class="input" id="pid[]" value="'.$p_id.'" />
                  <input name="prize_name[]" type="text" class="form-control" id="prize_name[]" size="20" maxlength="155"  value="'.$prize_name.'" /> </td>
                   <td valign="middle" nowrap="nowrap"><textarea name="admission_number[]" cols="20" rows="3" class="form-control" id="admission_number_'.$check.'" onkeyup="call_student_name_check('.$check.')">'.$student_list.'</textarea></td>
                   <td valign="middle" nowrap="nowrap"><textarea name="name_list[]" cols="30" rows="3" class="form-control" id="name_list_'.$check.'" readonly>'.$student_name_list.'</textarea></td>
                   </tr>';
                   $check++;

                   }
                   }
                   else
                   {
                   echo '<tr>
                   <td height="30" valign="middle" nowrap="nowrap" ><label>1</label></td>
                   <td valign="middle" nowrap="nowrap"><input name="prize_name[]" type="text" class="form-control" id="prize_name[]" size="20" maxlength="155" /> </td>
                   <td valign="middle" nowrap="nowrap"><textarea name="admission_number[]" cols="20" rows="3" class="form-control" id="admission_number_0" onkeyup="call_student_name_check(0)"></textarea></td>
                   <td valign="middle" nowrap="nowrap"><textarea name="name_list[]" cols="30" rows="3" class="form-control" id="name_list_0" readonly></textarea></td>
                   </tr>';
                   }

                   ?>



                 </table>
                </div>
                <div class="col-sm-8 text-right">
                  <input name="button3" type="button" class="btn btn-sm btn-info"  onclick="o_subject_addRow()"  value="+" />
             <input name="button3" type="button" class="btn btn-sm btn-info"  onclick="o_subject_removeRow()"  value="-" />
                </div>
               </div>

               <div class="form-group " >
               <div class="col-sm-offset-2 col-sm-10 padding-tb15">
                     <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Update">Save</button>
                     <input type="hidden" name="edit_row_id" value="<?PHP   echo $edit_row_id ?>" />
                     <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
               </div>
              </div>

							</form></div>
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
<?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker'];?>

<script src="activities.js" language="javascript"> </script>
<script>
$(document).ready(function() {
$('#event_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });

});
</script>




  </body>
</html>
