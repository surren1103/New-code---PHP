<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs
include('pre_txt_config.php');
require_once(dirname(__FILE__) . '/salary_arrear_lib.php');
$edit_row_id='';

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['delete']=='Confirm')
  {
  $confirm=$_POST['confirm'];
  $sql_query='UPDATE salary_arrear SET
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

  $upload_flag=1;
  $attach_condition1 = $_FILES['release_document']['name'];
  $f_a_close=$_POST['a_close'];
  $attachment=$_POST['existing_attachment'];
  /*********************Upload Condition One*********************/
  if( $attach_condition1 !="" && $f_a_close==1)
  {
  $path_info = pathinfo($_FILES['release_document']['name']);
  $fileSize = $_FILES['release_document']['size'];
  $fileSize= $fileSize/1024;
  if($fileSize<10240)
  {
  if (!in_array(strtolower($path_info['extension']),array('jpeg','gif','jpg', 'png', 'pdf')))
  {
  $upload_flag="0";
  $report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please Upload jpeg, gif, jpg, png, pdf...</div>';
  }
  else
  {
  $random_digit=date('dmyHis').rand('1000','9999').'.';
  $new_file_name=$random_digit.strtolower($path_info['extension']);
  $path= "files/salary_arrear/".$new_file_name;
  if(copy($_FILES['release_document']['tmp_name'], $path))
  {
  $attachment =$new_file_name;
  }
  else
  {
  $upload_flag="0";
  $report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> File upload error try again....</div>';
  }
  }
  }
  else
  {
  $upload_flag="0";
  $report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please Upload less than 10 MB file...</div>';
  }
  }

  if($upload_flag==1 && $edit_row_id)
  {
  $arrear_amount=$_POST['arrear_amount'];
  $arrear_type=$_POST['arrear_type'];
  $staff_id=$_POST['staff_id'];
  $arrear_from=$_POST['arrear_from'];
  $arrear_reason=$_POST['arrear_reason'];

  $arrear_error=cis_arrear_validate($staff_id,$arrear_type,$arrear_amount,$arrear_reason);
  $edit_row_id=addslashes($edit_row_id);
  $arrear_amount=addslashes($arrear_amount);
  $arrear_type =addslashes($arrear_type);
  $staff_id=addslashes($staff_id);
  $arrear_from=addslashes($arrear_from);
  $arrear_reason=addslashes($arrear_reason);
  if($arrear_from)
  $arrear_from='01-'.$arrear_from;
  else
  $arrear_from='01-'.date('m-Y');
  $arrear_from=date('Y-m-d',strtotime($arrear_from));

  $release_amount=$_POST['release_amount'];
  $release_from=$_POST['release_from'];
  $release_approved=$_POST['release_approved'];

  if($f_a_close==1 && $release_amount && $release_from)
  {
  	if($release_from)
  	$release_from='01-'.$release_from;
  	else
  	$release_from='01-'.date('m-Y');
  	$release_to=$release_from=date('Y-m-d',strtotime($release_from));
  	$r_m_total=1;
  	$r_close_amount=0;
  	if($release_amount>0)
  	$r_m_total=ceil($arrear_amount/$release_amount);

  	$r_close_amount=($release_amount*($r_m_total-1));
  	$r_close_amount=($arrear_amount-$r_close_amount);
  	if($r_m_total>1)
  	$release_to=date('Y-m-d',strtotime($release_from." +".($r_m_total-1)." month"));
  }
  else
  {
  	$release_amount=$release_approved=$attachment='';
  	$r_m_total=$r_close_amount=$release_from=$release_to='';
  }

  // r_m_amount, updated_ip, updated_by are NOT NULL with no default,
  // matching the same gap fixed in salary_arrear_add.php - '' supplied
  // here for consistency since this edit form does not collect them either.
  $sql_query='UPDATE salary_arrear SET
  staff_id="'.$staff_id.'",
  a_type="'.$arrear_type.'",
  a_amount="'.$arrear_amount.'",
  a_deduct_from="'.$arrear_from.'",
  a_reason="'.$arrear_reason.'",
  a_status="'.$f_a_close.'",
  r_amount="'.$release_amount.'",
  r_form_month="'.$release_from.'",
  r_to_month="'.$release_to.'",
  r_m_total="'.$r_m_total.'",
  r_close_amount="'.$r_close_amount.'",
  r_approved="'.$release_approved.'",
  r_attach="'.$attachment.'",
  updated_dt="'.$a_user_dt.'",
  updated_ip="'.$a_user_ip.'",
  updated_by="'.$a_username.'"
  where id="'.$edit_row_id.'"';

  // Only report success when the arrear really exists and the UPDATE ran: an UPDATE that matches no row
  // (unknown/deleted id) also returns true, which used to show "Success!" while nothing was stored.
  $result=false;
  $arrear_exists=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM salary_arrear WHERE del=1 AND id="'.$edit_row_id.'"'))==1;
  if($arrear_error)
  $report='<div class="alert alert-block alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Wrong!</strong> '.$arrear_error.'</div>';
  else if(!$arrear_exists)
  $report='<div class="alert alert-block alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Wrong!</strong> This arrear no longer exists.</div>';
  else
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);

  if($result)
  {
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
  ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
  else
  {
  if(!$arrear_error && $arrear_exists)
  $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Please try again...</div>';
  ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Unsuccessful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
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
    <style>
    .calendar{ cursor: pointer!important;}
    </style>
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
                  <div class="col-lg-12">
				  <section class="panel">
                      <div class="panel-body">

					  <?PHP   if($edit_row_id=='')
					  { ?>
					<form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >

							 <div class="form-group ">
                                      <div class="col-sm-6">
										  <div class="col-sm-6">
										   <input class="form-control " id="search" name="search" type="text" autocomplete="off" value="<?PHP echo $_REQUEST['search']; ?>" placeholder="Staff ID or Account Number" onKeyUp="dodacheckalphanum(this)"  />
										   </div>
										   <div class="col-sm-2" style="padding-left:0px;">
										   <button class="btn btn-sm btn-info icon-search"   title="Search" id="searchbtn" name="searchbtn"  value="Search" >
										 </button>
										   </div>
                                      </div>
										   <div  class="col-sm-6">
										   <ul class="pagination pagination-sm pull-right">
										   <?PHP
										$search_string='';
										$news_link_details='';
										if (ctype_alnum(str_replace(array(' ',',','-','.'),'',$_REQUEST['search'])))
										{
										   $search_string=" AND ( staff_id LIKE '%".addslashes($_REQUEST['search'])."%' OR receipt_id LIKE '%".addslashes($_REQUEST['search'])."%' OR a_reason LIKE '%".addslashes($_REQUEST['search'])."%' )  ";
										   $news_link_details="search=".addslashes($_REQUEST['search'])."&";
										}

										 $sql_section_region='SELECT * FROM salary_arrear  where  del =1  '.$search_string.' ';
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
                                <th>Account Number</th>
								 <th>Staff ID</th>
								 <th>Amount</th>
								 <th>Status</th>
								 <th></th>
                              </tr>
                            </thead>
                            <tbody>
	<?PHP
	$counter=0;
	$sql='SELECT * FROM  salary_arrear WHERE del=1 '.$search_string.' ORDER BY receipt_id DESC LIMIT '.$start.','.$limit;
	$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
	$row_count= mysqli_num_rows($result);
	if($row_count>0){
	while(($rows=mysqli_fetch_array($result))!=false)
	{
		$p_id = $rows['id'];
		$p_receipt_id= SALARY_ARREAR.$rows['receipt_id'];
		$p_staff_id= $rows['staff_id'];
		$p_amount= $rows['a_amount'];
		$p_status=$rows['a_status'];

		$row_staff=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT staff_id, staff_name, staff_initial FROM staff_profile_tb WHERE id='$p_staff_id'"));
		$p_staff_label=$row_staff ? $row_staff['staff_id'].' - '.stripslashes(trim($row_staff['staff_name'].' '.$row_staff['staff_initial'])) : $p_staff_id;

			echo '<tr class="odd gradeX" >
				      <td >'.$p_receipt_id.'</td>
					 <td >'.$p_staff_label.'</td>
					 <td >'.$p_amount.'</td>
					 <td >'.($p_status==1?'Closed':'Open').'</td>
					<td nowrap>
					<button class="btn btn-sm btn-primary"   title="Edit" id="inline_save_'.$counter.'" name="update['.$counter.']"  value="'.$p_id.'" ><i class="icon-pencil"></i></button>
					<a class="btn btn-sm btn-danger padding_8" title="Trash" id="inline_delete_'.$counter.'" data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$p_id.'\'"><i class="icon-trash " ></i></a>
					</td>
	               </tr>';
				   $counter++;
	}
	}else{
	echo '<tr class="odd gradeX"><td colspan="5">No data available</td> </tr>';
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
						$sql='SELECT * FROM  salary_arrear WHERE del=1 and id="'.$edit_row_id.'" ';
						$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
						$rows=mysqli_fetch_array($result);
						$p_id = $rows['id'];
						$p_receipt_id= SALARY_ARREAR.$rows['receipt_id'];
						$p_staff_id= $rows['staff_id'];
						$p_arrear_type= $rows['a_type'];
						$p_arrear_amount= $rows['a_amount'];
						$p_arrear_from= $rows['a_deduct_from'];
						$p_arrear_reason= $rows['a_reason'];
						$p_a_status= $rows['a_status'];
						$p_release_amount= $rows['r_amount'];
						$p_release_from= $rows['r_form_month'];
						$p_release_approved= $rows['r_approved'];
						$p_release_attach= $rows['r_attach'];

						if($p_id)
						{
						$p_arrear_from_disp=($p_arrear_from && $p_arrear_from!='0000-00-00')?date('m-Y',strtotime($p_arrear_from)):'';
						$p_release_from_disp=($p_release_from && $p_release_from!='0000-00-00')?date('m-Y',strtotime($p_release_from)):'';
						$p_arrear_reason=stripslashes($p_arrear_reason);
						$c_status_view=($p_a_status==1)?'':' style="display:none;" ';
						?>
                <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

                  <div class="form-group ">
                      <label for="arrear_no" class="control-label col-sm-2">Account Number </label>
                      <div class="col-sm-2"><input name="arrear_no" type="text" class="form-control" id="arrear_no" required readonly value="<?PHP echo $p_receipt_id ?>" />
                      </div>
                  </div>

				   <div class="form-group "> <label for="staff_id" class="control-label col-sm-2">Staff ID  </label> <div class="col-sm-3"><select name="staff_id" id="staff_id" class="form-control" required>
                        <option value="">--Select--</option>
                       <?PHP
                       $current_date=date('Y-m-d');
                       $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>'$current_date' OR id='$p_staff_id') ORDER BY staff_name ASC, staff_initial ASC");
                      while(($row_section=mysqli_fetch_array($result_sub))!=false)
                      {
                         $s_id=$row_section['id'];
            			$staff_id=$row_section['staff_id'];
            			$staff_title=$row_section['staff_title'];
            			$staff_name=$row_section['staff_name'];
            			$staff_initial=$row_section['staff_initial'];
            			$staff_name=stripslashes(trim($staff_name.' '.$staff_initial));
            			$sel=($s_id==$p_staff_id)?' selected':'';
                         echo '<option value="'.$s_id.'" '.$sel.'>'.$staff_name.' | '.$staff_id.'</option>';
                      }
                       ?>
                  </select>  </div></div>

                  <div class="form-group ">
                   <label for="arrear_type" class="control-label col-sm-2"> Type  </label>
                   <div class="col-sm-3"> <select name="arrear_type" id="arrear_type" class="form-control" required>
                    <option value="">--Select--</option>
                   <?PHP
                   $sql_section='SELECT * FROM  edu_setup_tb WHERE category="Salary Arrear"  AND del=1 ORDER BY category_order ASC';
                   $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                   while(($row_section=mysqli_fetch_array($result_section))!=false)
                   {
                          $s_id=$row_section['id'];
                          $category_name=$row_section['category_name'];
                          $category_name=stripslashes($category_name);
                          $sel=($s_id==$p_arrear_type)?' selected':'';
                          echo "<option value='$s_id' $sel> ".htmlentities($category_name,ENT_QUOTES)." </option>";
                   }
                   ?>
                  </select></div>
                   </div>

                	<div class="form-group "> <label for="arrear_amount" class="control-label col-sm-2">Amount </label>  <div class="col-sm-2"> <input name="arrear_amount" type="text" class="form-control" id="arrear_amount" required maxlength="11" value="<?PHP echo $p_arrear_amount ?>" onkeyup="validatenumber(this)" /></div> </div>

                     <div class="form-group ">
                      <label for="arrear_from" class="control-label col-sm-2">Detection Month </label>
                      <div class="col-sm-2"> <input name="arrear_from" type="text" class="form-control month_picker calendar" id="arrear_from"   maxlength="155" value="<?PHP echo $p_arrear_from_disp ?>" placeholder="mm-yyyy" required readonly />
                      </div>
                      </div>

                    <div class="form-group ">
                    <label for="arrear_reason" class="control-label col-sm-2">Reason</label>
                    <div class="col-sm-3"> <textarea name="arrear_reason" type="text" class="form-control" id="arrear_reason"><?PHP echo $p_arrear_reason ?></textarea>
                    </div>
                    </div>

                    <div class="form-group ">
      		    <label for="approved_by" class="control-label col-sm-2">Release</label>
      		    <div class="col-sm-3"> <label> <input name="a_close" type="checkbox"   id="a_close"  value="1" <?PHP echo ($p_a_status==1?'checked':'') ?> onclick="callCloseBalance()" /> Yes </label>
      		    </div>
      		    </div>

      		    <div class="form-group close_statement"  <?PHP echo $c_status_view ?> >
      		    <label for="release_amount" class="control-label col-sm-2"> Release Amount </label>
      		    <div class="col-sm-2"> <input name="release_amount" type="text" class="form-control  " id="release_amount"     maxlength="11" value="<?PHP echo $p_release_amount ?>" onkeyup="validatenumber(this)" />
      		    </div>
      		    </div>

      		    <div class="form-group close_statement"  <?PHP echo $c_status_view ?> >
      		    <label for="release_from" class="control-label col-sm-2"> Release Month </label>
      		    <div class="col-sm-2"> <input name="release_from" type="text" class="form-control month_picker calendar" id="release_from"     placeholder="mm-yyyy"  value="<?PHP echo $p_release_from_disp ?>" readonly />
      		    </div>
      		    </div>

      	 		<div class="form-group close_statement"  <?PHP echo $c_status_view ?>>
      	 		   <label for="release_document" class="control-label col-sm-2"> Documents </label>
      	 		   <div class="col-sm-3"><input name="release_document" type="file" class="form-control" id="release_document"   />
      	 		   <input type="hidden" name="existing_attachment" value="<?PHP echo $p_release_attach ?>" />
      	 		   </div>
      	 		   <div class="col-sm-3">
      	 			   <?PHP if($p_release_attach) echo '<a href="files/salary_arrear/'.$p_release_attach.'" target="_blank">View current file</a>'; ?>
      	 			   Supported files: pdf, jpg, png, gif. Size should be less than 10 MB.
      	 		   </div>
      	 		   </div>

      			<div class="form-group close_statement"  <?PHP echo $c_status_view ?> >
      			<label for="release_approved" class="control-label col-sm-2"> Release Aproved By </label>
      			<div class="col-sm-3"> <input name="release_approved" type="text" class="form-control  " id="release_approved" value="<?PHP echo $p_release_approved ?>" />
      			</div>
      			</div>

			    <div class="form-group"  id="f_status">
                   <div class="col-sm-offset-2 col-sm-10">
                     <input type="hidden" name="edit_row_id" value="<?PHP echo $p_id ?>" />
                     <button class="btn btn-danger" name="Submit" type="submit" value="Save">Save</button>
                     <button class="btn btn-default" type="reset">Reset</button>
					 <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                   </div>
                   </div>

                </form>
						<?PHP
						}
						else
						{
						  echo "<p class='text-danger'> No data found</p>";
						}
					  }
					  ?>
					   </div>
                      </section></div>    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>

   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker']; ?>
   <script>
   $('.month_picker').datepicker({
    format: "mm-yyyy",
    minViewMode: 1
});
function callCloseBalance()
{
     var a_close=document.getElementById("a_close").checked;
     if(a_close==true)
     {
          $(".close_statement").css("display","block");
     }
     else
          $(".close_statement").css("display","none");
}
</script>
  </body>
</html>
