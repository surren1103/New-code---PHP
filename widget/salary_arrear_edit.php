<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
include('pre_txt_config.php');
$edit_row_id='';

if($_SERVER['REQUEST_METHOD']=='POST')
{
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
$form_reset=$_POST['form_reset'];
if($_SESSION['check_form_submit']!=$form_reset)
{
$_SESSION['check_form_submit']=$form_reset;

$f_a_close=$_POST['a_close'];
$upload_flag=1;
$attach_condition1 = $_FILES['release_document']['name'];
$attachment=addslashes($_POST['hd_release_document']);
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

}else{
//generate random number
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
}//else condition for jpeg document file
}
else
{
$upload_flag="0";
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please Upload less than 10 MB file...</div>';
}
}

if($upload_flag==1)
{

	$arrear_amount=$_POST['arrear_amount'];
	$arrear_type=$_POST['arrear_type'];
	$staff_id=$_POST['staff_id'];
	$arrear_from=$_POST['arrear_from'];
	$arrear_reason=$_POST['arrear_reason'];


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



if($f_a_close==1)
{

	$release_amount=$_POST['release_amount'];
	$release_from=$_POST['release_from'];
	$release_approved=$_POST['release_approved'];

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




$sql_query='UPDATE salary_arrear SET
	a_type= "'.$arrear_type.'",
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
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$edit_row_id.'"';

$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);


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

	<style>

	.calendar{ cursor: pointer!important;}
	</style>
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

                                          <div class="col-sm-8">

										  <div class="col-sm-3">
										   <input class="form-control " id="a_search" name="a_search" type="text" autocomplete="off" value="<?PHP echo $_REQUEST['a_search']; ?>" onKeyUp="dodacheckalphanum(this)" placeholder="Account No"  />
										   </div>

 										  <div class="col-sm-3">
 										   <input class="form-control " id="s_search" name="s_search" type="text" autocomplete="off" value="<?PHP echo $_REQUEST['s_search']; ?>" onKeyUp="dodacheckalphanum(this)" placeholder="staff ID" />
 										   </div>

										   <div class="col-sm-3">
  										   <input class="form-control calendar month_picker" id="m_search" name="m_search" type="text" autocomplete="off" value="<?PHP echo $_REQUEST['m_search']; ?>" placeholder="Month" />
  										   </div>

										   <div class="col-sm-3" style="padding-left:0px;">

										   <button class="btn btn-sm btn-info icon-search"   title="Search" id="searchbtn" name="searchbtn"  value="Search" >
										 </button>
										   </div>
                                          </div>

		   <div  class="col-sm-4">
		   <ul class="pagination pagination-sm pull-right">
			 <?PHP
			 $a_search=$_REQUEST['a_search'];
			 $s_search=$_REQUEST['s_search'];
			 $m_search=$_REQUEST['m_search'];
			 $news_link_details='a_search='.urlencode($a_search).'&s_search='.urlencode($s_search).'&m_search='.urlencode($m_search).'&';
			 $a_search=str_ireplace(salary_arrear,'',$a_search);
			 $a_search=addslashes($a_search);
			 $s_search=addslashes($s_search);
			 $m_search=addslashes($m_search);
			 if($m_search)
			 {

				 $m_search='01-'.$m_search;
				 $m_search=date('Y-m-d');
			 }
			 $search_string='';
			 if($a_search)
				 $search_string.=" AND A.receipt_id='$a_search' ";
			 if($s_search)
				 $search_string.=" AND B.id='$s_search' ";
			 if($m_search)
				 $search_string.=" AND a_deduct_from<='$m_search' ";




			 $sql_section_region='SELECT A.id FROM  salary_arrear AS A INNER JOIN staff_profile_tb AS B ON A.staff_id=B.id WHERE A.del=1 AND B.del=1  '.$search_string.' ';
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

                                <th>Receipt ID </th>
						  <th>Staff ID </th>
						  <th>Staff Name </th>
						  <th>D.Amount </th>
						  <th>D.Month </th>
						  <th>R.Amount </th>
						  <th>R.Month </th>
                                <th></th>
                              </tr>
                            </thead>
                            <tbody>
		<?PHP 


		$sql_section_region='SELECT A.id, A.receipt_id, A.a_amount, A.a_deduct_from, A.r_amount, A.r_form_month, B.staff_id, B.staff_name, B.staff_initial FROM  salary_arrear AS A INNER JOIN staff_profile_tb AS B ON A.staff_id=B.id WHERE A.del=1 AND B.del=1  '.$search_string.' ORDER BY A.receipt_id ASC LIMIT '.$start.','.$limit;
		$result_section_region=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region);
 $row_count= mysqli_num_rows($result_section_region);
 if($row_count>0){
		while(($row_section_region=mysqli_fetch_array($result_section_region))!=false)
	   {
			 $r_id = $row_section_region[0];
			 $receipt_id= $row_section_region[1];
			 $r_amount= $row_section_region[2];
			 $r_fmonth= $row_section_region[3];
			 $r_ramount= $row_section_region[4];
			 $r_rfmonth= $row_section_region[5];
			 $staff_id= $row_section_region[6];
			 $staff_name= $row_section_region[7];
			 $staff_initial= $row_section_region[8];



			 $staff_name=stripslashes($staff_name.' '.$staff_initial);
			 $staff_id=stripslashes($staff_id);
			 $r_amount=stripslashes($r_amount);
			 $receipt_id=SALARY_ARREAR.stripslashes($receipt_id);
			 $r_fmonth=date('M Y',strtotime($r_fmonth));
			 if($r_rfmonth && $r_rfmonth!='0000-00-00')
			 $r_rfmonth=date('M Y',strtotime($r_rfmonth));
			 else
			 $r_rfmonth='';


                    echo '<tr class="odd gradeX" >
                                <td >'.$receipt_id.'</td>
		                      <td >'.$staff_id.'</td>
                                <td >'.$staff_name.'</td>
                                <td >'.$r_amount.'</td>
                                <td >'.$r_fmonth.'</td>
						  <td >'.$r_ramount.'</td>
						  <td >'.$r_rfmonth.'</td>
                                <td nowrap>

								<button class="btn btn-sm btn-primary"   title="Edit"  name="update['.$counter.']"  value="'.$r_id.'" ><i class="icon-pencil"></i></button>

								<a class="btn btn-sm btn-danger padding_8" title="Trash"  data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$r_id.'\'"><i class="icon-trash " ></i></a>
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


					$sql='SELECT * FROM  salary_arrear WHERE del=1 and id="'.$edit_row_id.'" ';
					$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
					$rows=mysqli_fetch_array($result);

					$r_id = $rows['id'];
					$r_receipt_id= $rows['receipt_id'];
					$r_staff_id= $rows['staff_id'];
					$d_a_type= $rows['a_type'];
					$d_a_amount= $rows['a_amount'];
					$d_a_deduct_from= $rows['a_deduct_from'];
					$d_a_reason= $rows['a_reason'];

					$e_a_status= $rows['a_status'];
					$e_r_amount= $rows['r_amount'];
					$e_r_form_month= $rows['r_form_month'];
					$e_r_approved= $rows['r_approved'];
					$e_r_attach= $rows['r_attach'];




					$d_a_type=stripslashes($d_a_type);
					$d_a_amount=stripslashes($d_a_amount);
					$d_a_reason=stripslashes($d_a_reason);
					if($d_a_deduct_from && $d_a_deduct_from!='0000-00-00')
					$d_a_deduct_from=date('m-Y',strtotime($d_a_deduct_from));
					else
					$d_a_deduct_from='';

					$e_a_status=stripslashes($e_a_status);
					$e_r_amount=stripslashes($e_r_amount);
					$e_r_approved=stripslashes($e_r_approved);
					$e_r_attach=stripslashes($e_r_attach);
					if($e_r_form_month && $e_r_form_month!='0000-00-00')
					$e_r_form_month=date('m-Y',strtotime($e_r_form_month));
					else
					$e_r_form_month='';





					}


					  ?>

				   <div class="form">

								 <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.$_REQUEST['page'].'&a_search='.urlencode($_REQUEST['a_search']).'&s_search='.urlencode($_REQUEST['s_search']).'&m_search='.urlencode($_REQUEST['m_search']) ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>



       <div class="row">
       <section class="panel">

           <div class="panel-body bio-graph-info">
			 <div class="form" id="f_status0">
			<form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="fm_validation" method="post"  >
		<input type="hidden" name="a_search" value="<?PHP echo $_REQUEST['a_search'] ?>" />
		<input type="hidden" name="s_search" value="<?PHP echo $_REQUEST['s_search'] ?>" />
		<input type="hidden" name="m_search" value="<?PHP echo $_REQUEST['m_search'] ?>" />
			 <div class="form-group ">
	 		    <label for="advance_no" class="control-label col-sm-2">Account Number </label>
	 		    <div class="col-sm-2"><input name="advance_no" type="text" class="form-control" id="advance_no" required readonly value="<?PHP echo SALARY_ARREAR.$r_receipt_id ?>" />
	 		    </div>
	 		</div>


	 		     <div class="form-group "> <label for="staff_id" class="control-label col-sm-2">Staff ID  </label> <div class="col-sm-3"><select name="staff_id" id="staff_id" class="form-control" required>
	 		     <?PHP
	 		     $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM staff_profile_tb WHERE del=1 AND id='$r_staff_id' ORDER BY staff_name ASC, staff_initial ASC");
	 		     $row_section=mysqli_fetch_array($result_sub);
	 			  $s_id=$row_section['id'];
	 			  $staff_id=$row_section['staff_id'];
	 			  $staff_title=$row_section['staff_title'];
	 			  $staff_name=$row_section['staff_name'];
	 			  $staff_initial=$row_section['staff_initial'];
	 			  $staff_name=stripslashes(trim($staff_name.' '.$staff_initial));


	 			  echo '<option value="'.$s_id.'" selected>'.$staff_name.' | '.$staff_id.'</option>';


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
			    if($d_a_type==$s_id)
			    echo "<option value='$s_id' selected> ".htmlentities($category_name,ENT_QUOTES)." </option>";
			    else
			    echo "<option value='$s_id' > ".htmlentities($category_name,ENT_QUOTES)." </option>";
			 }
			 ?>
			</select></div>
			 </div>

 			<div class="form-group "> <label for="arrear_amount" class="control-label col-sm-2">Amount </label>  <div class="col-sm-2"> <input name="arrear_amount" type="text" class="form-control" id="arrear_amount" required maxlength="11" onkeyup="validatenumber(this)" value="<?PHP echo $d_a_amount ?>"/></div> </div>

			<div class="form-group ">
			 <label for="arrear_from" class="control-label col-sm-2"> Detection Month </label>
			 <div class="col-sm-2"> <input name="arrear_from" type="text" class="form-control month_picker calendar" id="arrear_from"   maxlength="155" palceholder="mm-yyyy" required readonly value="<?PHP echo $d_a_deduct_from ?>" />
			 </div>
			 </div>

		    <div class="form-group ">
		    <label for="arrear_reason" class="control-label col-sm-2">Reason</label>
		    <div class="col-sm-3"> <textarea name="arrear_reason" type="text" class="form-control" id="arrear_reason"><?PHP echo $d_a_reason ?></textarea>
		    </div>
		    </div>


		    <?PHP
		    $c_status_view=' style="display:none;" ';
		    $c1='';
		    if($e_a_status==1)
		    {
		    	$c1=' checked ';
		    	$c_status_view='';
		    }

		    ?>
		    <div class="form-group ">
		    <label for="approved_by" class="control-label col-sm-2">Release</label>
		    <div class="col-sm-3"> <label> <input name="a_close" type="checkbox"   id="a_close"  value="1" onclick="callCloseBalance()"  <?PHP echo $c1 ?> /> Yes </label>
		    </div>
		    </div>

		    <div class="form-group close_statement"  <?PHP echo $c_status_view ?> >
		    <label for="release_amount" class="control-label col-sm-2"> Release Amount </label>
		    <div class="col-sm-2"> <input name="release_amount" type="text" class="form-control  " id="release_amount"     maxlength="11" onkeyup="validatenumber(this)"  value="<?PHP echo $e_r_amount?>"/>
		    </div>
		    </div>

		    <div class="form-group close_statement"  <?PHP echo $c_status_view ?> >
		    <label for="release_from" class="control-label col-sm-2"> Release Month </label>
		    <div class="col-sm-2"> <input name="release_from" type="text" class="form-control month_picker calendar" id="release_from"     palceholder="mm-yyyy"   readonly value="<?PHP echo $e_r_form_month ?>" />
		    </div>
		    </div>


	 		<div class="form-group close_statement"  <?PHP echo $c_status_view ?>>
	 		   <label for="release_document" class="control-label col-sm-2"> Documents </label>
	 		   <div class="col-sm-3"><input name="release_document" type="file" class="form-control" id="release_document"   />
				<input name="hd_release_document" type="hidden"  id="hd_release_document"    value="<?PHP echo $e_r_attach ?>"  />

				<?PHP if($e_r_attach){
				echo "<a href='files/salary_arrear/".$e_r_attach."' target='_blank'>".$e_r_attach."</a>"; ?>
	 			<i onClick="document.getElementById('remove-attach').innerHTML=''"  class="btn icon-remove-circle">&nbsp;Remove</i> <?PHP } ?>
	 		   </div>
	 		   <div class="col-sm-3">
	 			   Supported files: pdf, jpg, png, gif. Size should be less than 10 MB.
	 		   </div>
	 		   </div>



			<div class="form-group close_statement"  <?PHP echo $c_status_view ?> >
			<label for="release_approved" class="control-label col-sm-2"> Release Aproved By </label>
			<div class="col-sm-3"> <input name="release_approved" type="text" class="form-control  " id="release_approved"  value="<?PHP echo $e_r_approved?>"/>
			</div>
			</div>






                     <div class="form-group">
                           <div class="col-sm-offset-2 col-sm-10">
							  <input type="hidden" name="edit_row_id" value="<?PHP   echo $edit_row_id ?>" />
                               <button class="btn btn-danger" name="Submit" type="submit" value="Save">Save</button>
                               <button class="btn btn-default" type="reset">Reset</button>
						 <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                           </div>
                       </div>

				</form></div>
           </div>
       </section>
		  </div>





									  <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.$_REQUEST['page'].'&a_search='.urlencode($_REQUEST['a_search']).'&s_search='.urlencode($_REQUEST['s_search']).'&m_search='.urlencode($_REQUEST['m_search']) ?>" ><i class="icon-arrow-left"></i> Back</a></div>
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
  <?PHP     echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker']; ?>

  <script>
  $(document).ready(function() {
  $('.month_picker').datepicker({
   format: "mm-yyyy",
   minViewMode: 1
 });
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
