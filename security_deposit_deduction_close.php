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
$edit_row_id='';
if($_SERVER['REQUEST_METHOD']=='POST')
{
if($_POST['delete']=='Confirm')
{
$confirm=$_POST['confirm'];
$sql_query='UPDATE security_deposit SET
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

$upload_flag=1;
$attach_condition1 = $_FILES['advance_document']['name'];
$attachment=addslashes($_POST['hd_advance_document']);
/*********************Upload Condition One*********************/
if( $attach_condition1 != "")
{
$path_info = pathinfo($_FILES['advance_document']['name']);
$fileSize = $_FILES['advance_document']['size'];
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
$path= "files/security_deposit/".$new_file_name;
if(copy($_FILES['advance_document']['tmp_name'], $path))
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
$advance_amount=$_POST['advance_amount'];
$advance_type=$_POST['advance_type'];
$detection_from=$_POST['detection_from'];
$no_of_month=$_POST['no_of_month'];
$approved_by=$_POST['approved_by'];
$f_a_close=$_POST['a_close'];
$surity_list_tmp=$_POST['surity_list'];
$hmonth_list=$_POST['hmonth_list'];
$issued_month=$_POST['issued_month'];

$advance_amount=addslashes($advance_amount);
$advance_type =addslashes($advance_type);
$detection_from=addslashes($detection_from);
$no_of_month=addslashes($no_of_month);
$approved_by=addslashes($approved_by);

$surity_list=implode(',',$surity_list_tmp);
$surity_list=addslashes($surity_list);
if($issued_month)
$issued_month=date('Y-m-d',strtotime('01-'.$issued_month));
else
$issued_month=date('Y-m-d',strtotime('01-'.date('m-Y'))); 
  
if($detection_from)
$detection_from='01-'.$detection_from;
else
$detection_from='01-'.date('m-Y');
$detection_to=$detection_from=date('Y-m-d',strtotime($detection_from));
$hold_month_count=sizeof($hmonth_list);
$hold_month=implode(',',$hmonth_list);

if($f_a_close==1)
{

	$f_close_month=$_POST['close_month'];
	$f_close_amount=$_POST['close_amount'];
	$f_close_approved=$_POST['close_approved'];
	$f_from_salary=$_POST['from_salary'];
	$f_salary_month=$_POST['salary_month'];
	$f_salary_amount=$_POST['salary_amount'];
	$f_from_bank=$_POST['from_bank'];
	$f_d_date=$_POST['d_date'];
	$f_d_amount=$_POST['d_amount'];
	$f_bank_name=$_POST['bank_name'];

	if($f_close_month){
	$f_close_month='01-'.$f_close_month;
	$detection_to=date('Y-m-d',strtotime($f_close_month));
	}
	$a_deduct_amount=addslashes($f_close_amount);
	$f_close_amount=addslashes($f_close_amount);

	if($f_from_salary==1)
	{
		if($f_salary_month){
		$f_salary_month='01-'.$f_salary_month;
		$f_salary_month=date('Y-m-d',strtotime($f_salary_month));
		}
		$f_salary_amount=addslashes($f_salary_amount);
	}
	else {
		$f_salary_month='';
		$f_salary_amount='';
	}

	if($f_from_bank==1)
	{
		if($f_d_date)
		$f_d_date=date('Y-m-d',strtotime($f_d_date));
		$f_d_amount=addslashes($f_d_amount);
		$f_bank_name=addslashes($f_bank_name);
	}
	else {
		$f_d_date='';
		$f_d_amount='';
		$f_bank_name='';
	}
}
else
{
if($no_of_month>0)
{
     $a_deduct_amount=ceil($advance_amount/$no_of_month);
     $f_close_amount=($a_deduct_amount*($no_of_month-1));
     $f_close_amount=($advance_amount-$f_close_amount);
}
else
{
$a_deduct_amount=$f_close_amount=$advance_amount;
}
if($no_of_month>1)
$detection_to=date('Y-m-d',strtotime($detection_from." +".(($no_of_month+$hold_month_count)-1)." month"));

$f_a_close=0;
$f_close_approved='';
$f_from_salary=$f_salary_month=$f_salary_amount='';
$f_from_bank=$f_d_date=$f_d_amount=$f_bank_name='';
}

$sql_query='UPDATE security_deposit SET
	a_type= "'.$advance_type.'",
	a_issue_month="'.$issued_month.'",
	a_amount="'.$advance_amount.'",
	a_deduct_amount="'.$a_deduct_amount.'",
	a_open_month="'.$detection_from.'",
	a_deduct_month="'.$no_of_month.'",
	surity="'.$surity_list.'",
	hold_month="'.$hold_month.'",
	attachment="'.$attachment.'",
	open_approve_by="'.$approved_by.'",
	a_close_month="'.$detection_to.'",
	close_amount="'.$f_close_amount.'",
	close_approve_by="'.$f_close_approved.'",
	status="'.$f_a_close.'",
	from_salary="'.$f_from_salary.'",
	salary_month="'.$f_salary_month.'",
	salary_amount="'.$f_salary_amount.'",
	from_bank="'.$f_from_bank.'",
	dep_date="'.$f_d_date.'",
	dep_amount="'.$f_d_amount.'",
	bank_name="'.$f_bank_name.'",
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
	<?PHP    echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>

	<style>

	.calendar{ cursor: pointer!important;}
	</style>
  </head>

  <body>

  <section id="container" class="">
      <!--header start-->
      <?PHP    require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP    require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		     <?PHP    echo $breadcrumb_details ;	?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
         <div id="top_notification"><div class="top_notification_message"><?PHP  echo $report; ?></div></div>
                  <div class="col-lg-12">
				  <section class="panel">
                      <div class="panel-body">

					  <?PHP    if($edit_row_id=='')
					  { ?>
					<form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
					    <div class="col-sm-12 student_container ">
            <div class="row ">
           <div class="col-sm-12">
        <div class="form">
        
<?PHP
$last_report='';
//created_dt, created_by,updated_dt,updated_by
/*$sql_last_created="SELECT created_dt, created_by FROM security_deposit WHERE del=1 ORDER BY created_dt DESC LIMIT 0,1";
$result_last_created=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_last_created);
if(mysqli_num_rows($result_last_created)>0)
{
  $row_last_created=mysqli_fetch_array($result_last_created);
  $last_created_date=date("d-m-Y H:i",strtotime($row_last_created['created_dt']));
  $last_created_by=$row_last_created['created_by'];
  $last_report.= ' Last Added by <span style="color:#e44">'.ucfirst(strtolower($last_created_by)).'</span> on <span style="color:#e44">'.$last_created_date.'</span>';
}*/
    
$sql_last_update="SELECT updated_dt,updated_by FROM security_deposit WHERE del=1 ORDER BY updated_dt DESC LIMIT 0,1";
$result_last_update=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_last_update);
if(mysqli_num_rows($result_last_update)>0)
{
  $row_last_update=mysqli_fetch_array($result_last_update);
  $last_updated_date=date("d-m-Y H:i",strtotime($row_last_update['updated_dt']));
   $last_updated_by=$row_last_update['updated_by'];
   $last_report.= ' Last Updated by <span style="color:#e44">'.ucfirst(strtolower($last_updated_by)).'</span> on <span style="color:#e44">'.$last_updated_date.'</span>';

}
 ?>
  <div class="form-group " style=" text-align:right;padding-right:20px;">
     <?PHP echo $last_report ?>
</div>
  
 </div></div>     
                
</div></div>



							 <div class="form-group ">

                                          <div class="col-sm-8">

										  <div class="col-sm-3">
										   <input class="form-control " id="a_search" name="a_search" type="text" autocomplete="off" value="<?PHP  echo $_REQUEST['a_search']; ?>" onKeyUp="dodacheckalphanum(this)" placeholder="Enter Account No"  />
										   </div>

 										  <div class="col-sm-3">
 										   <input class="form-control " id="s_search" name="s_search" type="text" autocomplete="off" value="<?PHP  echo $_REQUEST['s_search']; ?>" onKeyUp="dodacheckalphanum(this)" placeholder=" Enter staff ID" />
 										   </div>

										   <div class="col-sm-3">
  										   <input class="form-control calendar month_picker" id="m_search" name="m_search" type="text" autocomplete="off" value="<?PHP  echo $_REQUEST['m_search']; ?>" placeholder="Select Month" />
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
			 //$news_link_details='a_search='.urlencode($a_search).'&s_search='.urlencode($s_search).'&m_search='.urlencode($m_search).'&';
			 $news_link_details='a_search='.urlencode($a_search ?? '').'&s_search='.urlencode($s_search ?? '').'&m_search='.urlencode($m_search ?? '').'&';
			 //$a_search=str_ireplace(SECURITY_DEPOSIT,'',$a_search);
			 $a_search=str_ireplace(SECURITY_DEPOSIT,'',$a_search ?? '');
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
				 $search_string.=" AND B.staff_id='$s_search' ";
			 if($m_search)
				 $search_string.=" AND A.a_open_month<='$m_search' AND A.a_close_month>='$m_search'  ";



			 $sql_section_region='SELECT A.id FROM  security_deposit AS A INNER JOIN staff_profile_tb AS B ON A.staff_id=B.id WHERE A.del=1 AND B.del=1  '.$search_string.' ';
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
						  <th>Amount </th>
						  <th>JOINED Month </th>
						  <th>Deduct From </th>
						  <th>#Month </th>
                                <th></th>
                              </tr>
                            </thead>
                            <tbody>
		<?PHP 
		$sql_section_region='SELECT A.id, A.receipt_id, A.a_amount, A.a_issue_month, A.a_open_month, A.a_deduct_month, B.staff_id, B.staff_name, B.staff_initial FROM  security_deposit AS A INNER JOIN staff_profile_tb AS B ON A.staff_id=B.id WHERE A.del=1 AND B.del=1  '.$search_string.' ORDER BY A.receipt_id DESC LIMIT '.$start.','.$limit;
		$result_section_region=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region);
 $row_count= mysqli_num_rows($result_section_region);
 if($row_count>0){
		while(($row_section_region=mysqli_fetch_array($result_section_region))!=false)
	   {
			 $r_id = $row_section_region[0];
			 $receipt_id= $row_section_region[1];
			 $r_amount= $row_section_region[2];
			 $r_imonth= $row_section_region[3];
			 $r_fmonth= $row_section_region[4];
			 $r_dmonth= $row_section_region[5];
			 $staff_id= $row_section_region[6];
			 $staff_name= $row_section_region[7];
			 $staff_initial= $row_section_region[8];


			 $staff_name=stripslashes($staff_name.' '.$staff_initial);
			 $staff_id=stripslashes($staff_id);
			 $r_amount=stripslashes($r_amount);
			 $receipt_id=SECURITY_DEPOSIT.stripslashes($receipt_id);
			 $r_fmonth=date('M Y',strtotime($r_fmonth));
			 $r_imonth=date('M Y',strtotime($r_imonth));


                    echo '<tr class="odd gradeX" >
                                <td >'.$receipt_id.'</td>
		                      <td >'.$staff_id.'</td>
                                <td >'.$staff_name.'</td>
                                <td >'.$r_amount.'</td>
                                <td >'.$r_imonth.'</td>
                                <td >'.$r_fmonth.'</td>
						  <td >'.$r_dmonth.'</td>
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
								<?PHP  echo  $pagenation_details[0] ?>
                          </div>
						  </div>
						  </form>
				      <?PHP 
					  }
					  else
					  {

					  if($edit_row_id!='')
					  {


					$sql='SELECT * FROM  security_deposit WHERE del=1 and id="'.$edit_row_id.'" ';
					$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
					$rows=mysqli_fetch_array($result);

					$r_id = $rows['id'];
					$r_receipt_id= $rows['receipt_id'];
					$r_staff_id= $rows['staff_id'];
					$r_a_type= $rows['a_type'];
					$r_a_issue_month= $rows['a_issue_month'];
					$r_a_amount= $rows['a_amount'];
					$r_a_open_month= $rows['a_open_month'];
					$r_a_deduct_month= $rows['a_deduct_month'];
					$r_attachment= $rows['attachment'];
					$r_open_approve_by= $rows['open_approve_by'];
					$r_a_close_month= $rows['a_close_month'];
					$r_close_amount= $rows['close_amount'];
					$r_surity=$rows['surity'];
					$r_hold_month=$rows['hold_month'];
					$r_surity_list=explode(',',$r_surity);
					$r_hold_month_list=explode(',',$r_hold_month);


					$r_close_approve_by= $rows['close_approve_by'];
					$r_a_status= $rows['status'];
					$r_from_salary= $rows['from_salary'];
					$r_salary_month= $rows['salary_month'];
					$r_salary_amount= $rows['salary_amount'];
					$r_from_bank= $rows['from_bank'];
					$r_dep_date= $rows['dep_date'];
					$r_dep_amount= $rows['dep_amount'];
					$r_bank_name= $rows['bank_name'];


					$r_close_approve_by=stripslashes($r_close_approve_by);
					$r_a_status=stripslashes($r_a_status);
					$r_from_salary=stripslashes($r_from_salary);
					if($r_a_issue_month && $r_a_issue_month!='0000-00-00')
					$r_a_issue_month=date('m-Y',strtotime($r_a_issue_month));
					else
					$r_a_issue_month='';
					
					if($r_salary_month && $r_salary_month!='0000-00-00')
					$r_salary_month=date('m-Y',strtotime($r_salary_month));
					else
					$r_salary_month='';
					$r_salary_amount=stripslashes($r_salary_amount);

					$r_from_bank=stripslashes($r_from_bank);
					if($r_dep_date && $r_dep_date!='0000-00-00')
					$r_dep_date=date('d-m-Y',strtotime($r_dep_date));
					else
					$r_dep_date='';
					$r_dep_amount=stripslashes($r_dep_amount);
					$r_bank_name=stripslashes($r_bank_name);





					$r_receipt_id=stripslashes($r_receipt_id);
					$r_staff_id=stripslashes($r_staff_id);
					$r_a_type=stripslashes($r_a_type);
					$r_a_amount=stripslashes($r_a_amount);
					if($r_a_open_month && $r_a_open_month!='0000-00-00')
					$r_a_open_month=date('m-Y',strtotime($r_a_open_month));
					else
					$r_a_open_month='';

					if($r_a_close_month && $r_a_close_month!='0000-00-00')
					$r_a_close_month=date('m-Y',strtotime($r_a_close_month));
					else
					$r_a_close_month='';

					$r_a_deduct_month=stripslashes($r_a_deduct_month);
					$r_attachment=stripslashes($r_attachment);
					$r_open_approve_by=stripslashes($r_open_approve_by);

					}


					  ?>

				   <div class="form">

								 <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP    echo $url.'?page='.$_REQUEST['page'].'&a_search='.urlencode($_REQUEST['a_search']).'&s_search='.urlencode($_REQUEST['s_search']).'&m_search='.urlencode($_REQUEST['m_search']) ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>



       <div class="row">
       <section class="panel">

           <div class="panel-body bio-graph-info">
			 <div class="form" id="f_status0">
			<form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="fm_validation" method="post"  >
		<input type="hidden" name="a_search" value="<?PHP  echo $_REQUEST['a_search'] ?>" />
		<input type="hidden" name="s_search" value="<?PHP  echo $_REQUEST['s_search'] ?>" />
		<input type="hidden" name="m_search" value="<?PHP  echo $_REQUEST['m_search'] ?>" />
			 <div class="form-group ">
	 		    <label for="advance_no" class="control-label col-sm-2">Account Number </label>
	 		    <div class="col-sm-2"><input name="advance_no" type="text" class="form-control" id="advance_no" required readonly value="<?PHP  echo SECURITY_DEPOSIT.$r_receipt_id ?>" />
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
	 			 <label for="advance_type" class="control-label col-sm-2"> Type  </label>
	 			 <div class="col-sm-3"> <select name="advance_type" id="advance_type" class="form-control" required>
	 			 
	 			 <?PHP 
	 			 $sql_section='SELECT * FROM  edu_setup_tb WHERE category="Salary Advance"  AND id=370 AND del=1 ORDER BY category_order ASC';
	 			 $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	 			 while(($row_section=mysqli_fetch_array($result_section))!=false)
	 			 {
	 				   $s_id=$row_section['id'];
	 				   $category_name=$row_section['category_name'];
	 				   $category_name=stripslashes($category_name);
					   if($r_a_type==$s_id)
	 				   echo "<option value='$s_id' selected> ".htmlentities($category_name,ENT_QUOTES)." </option>";
					   else
	 				   echo "<option value='$s_id' > ".htmlentities($category_name,ENT_QUOTES)." </option>";
	 			 }
	 			 ?>
	 		     </select></div>
	 			 </div>
	 			 
	 			 
                     <div class="form-group ">
                      <label for="issued_month" class="control-label col-sm-2"> Joined Month </label>
                      <div class="col-sm-2"> <input name="issued_month" type="text" class="form-control month_picker calendar" id="issued_month"  value="<?PHP  echo $r_a_issue_month ?>"  maxlength="155" palceholder="mm-yyyy" required readonly />
                      </div>
                      </div>



			<div class="form-group "> <label for="advance_amount" class="control-label col-sm-2">Security Amount </label>  <div class="col-sm-2"> <input name="advance_amount" type="text" class="form-control" id="advance_amount" required maxlength="11" onkeyup="validatenumber(this)" value="<?PHP  echo $r_a_amount ?>" /></div> </div>

	 		   <div class="form-group ">
	 		    <label for="detection_from" class="control-label col-sm-2"> Deduction from </label>
	 		    <div class="col-sm-2"> <input name="detection_from" type="text" class="form-control month_picker calendar" id="detection_from"   maxlength="155"   palceholder="mm-yyyy" required readonly value="<?PHP  echo $r_a_open_month ?>" onchange="callHoldMonth();" />
	 		    </div>
	 		    </div>
	 		 <div class="form-group ">
	 		  <label for="no_of_month" class="control-label col-sm-2"> Deduction </label>
	 		  <div class="col-sm-2">
	 		   <div class="input-group m-bot15">
	 		  <input name="no_of_month" type="text" class="form-control dtime" id="no_of_month"   maxlength="155"  required onkeyup="validatenumber(this); callHoldMonth();" value="<?PHP  echo $r_a_deduct_month ?>"/>
	 		   <span class="input-group-addon"> Months </span>
	 		  </div>
	 		  </div>
	 		  </div>

			  <div class="form-group "> <label for="hmonth_list" class="control-label col-sm-2">
			  Hold Month  </label> <div class="col-sm-3" id="hold_span"><select name="hmonth_list[]" id="hmonth_list" class="form-control" multiple onchange="callHoldMonth()" >
				 <?PHP 
				 if($r_a_open_month)
				 {
					 $hdate=date('Y-m-d',strtotime('01-'.$r_a_open_month));
					 if(in_array($hdate,$r_hold_month_list)==true)
					 echo '<option value="'.$hdate.'" selected>'.date('m-Y',strtotime($hdate)).'</option>';
					 else
					 echo '<option value="'.$hdate.'">'.date('m-Y',strtotime($hdate)).'</option>';
					 $tmonth=$r_a_deduct_month;
					 if($r_hold_month)
					 $tmonth+=sizeof($r_hold_month_list); 
					 for($i=1;$i<$tmonth;$i++)
					 {
						  $hdate=date('Y-m-d',strtotime($hdate.' +1 month'));
						 if(in_array($hdate,$r_hold_month_list)==true)
						 echo '<option value="'.$hdate.'" selected>'.date('m-Y',strtotime($hdate)).'</option>';
						 else
						 echo '<option value="'.$hdate.'">'.date('m-Y',strtotime($hdate)).'</option>';
					 }
				 }


				 ?>
			  </select>  </div></div>




			  <div class="form-group "style="display:none;"> <label for="surity_list" class="control-label col-sm-2">Surity Staff  </label> <div class="col-sm-3"><select name="surity_list[]" id="surity_list" class="form-control" multiple >
				  <?PHP 
				  $suid_str='';
				  foreach($r_surity_list as $suid)
				  $suid_str.=" id='$suid' OR";
				  if($suid_str)$suid_str=" OR (".substr($suid_str,0,-2).")";
				$current_date=date('Y-m-d');
  				$result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>'$current_date' $suid_str)  ORDER BY staff_name ASC, staff_initial ASC");
  				$cmonth=date('Y-m').'-01';
  			    while(($row_section=mysqli_fetch_array($result_sub))!=false)
  			    {
  				  $s_id=$row_section['id'];
  				  $staff_id=$row_section['staff_id'];
  				  $staff_title=$row_section['staff_title'];
  				  $staff_name=$row_section['staff_name'];
  				  $staff_initial=$row_section['staff_initial'];
  				  $staff_name=stripslashes(trim($staff_name.' '.$staff_initial));

				  if(in_array($s_id,$r_surity_list)==true)
  				  echo '<option value="'.$s_id.'" selected>'.$staff_name.' | '.$staff_id.'</option>';
  				  else if( mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT receipt_id   FROM security_deposit WHERE del=1 AND id!='$edit_row_id' AND (surity='$s_id' OR surity LIKE '$s_id,%' OR surity LIKE '%,$s_id' OR surity LIKE '%,$s_id,%') AND a_close_month>='$cmonth'"))<2)
  				  echo '<option value="'.$s_id.'" >'.$staff_name.' | '.$staff_id.'</option>';
  				  else
  				  echo '<option value="'.$s_id.'" disabled>'.$staff_name.' | '.$staff_id.' **</option>';

  			    }
  	  			?>
			  </select>  </div></div>


	 		  <div class="form-group ">
	 		   <label for="advance_document" class="control-label col-sm-2"> Documents </label>
	 		   <div class="col-sm-3"><input name="advance_document" type="file" class="form-control" id="advance_document"   />
				<input name="hd_advance_document" type="hidden"  id="hd_advance_document"    value="<?PHP  echo $r_attachment ?>"  />

				<?PHP  if($r_attachment){
				echo "<a href='files/security_deposit/".$r_attachment."' target='_blank'>".$r_attachment."</a>"; ?>
	 			<i onClick="document.getElementById('remove-attach').innerHTML=''"  class="btn icon-remove-circle">&nbsp;Remove</i> <?PHP  } ?>
	 		   </div>
	 		   <div class="col-sm-3">
	 			   Supported files: pdf, jpg, png, gif. Size should be less than 10 MB.
	 		   </div>
	 		   </div>


	 		  <div class="form-group ">
	 		  <label for="approved_by" class="control-label col-sm-2">Approved By </label>
	 		  <div class="col-sm-3"> <input name="approved_by" type="text" class="form-control" id="approved_by" required value="<?PHP  echo $r_open_approve_by ?>" />
	 		  </div>
	 		  </div>
			  <?PHP 
			  $c_status_view=' style="display:none;" ';
			  $c1='';
			  if($r_a_status==1)
			  {
				  $c1=' checked ';
				  $c_status_view='';
			  }
			  ?>
			  <div class="form-group ">
	 		  <label for="approved_by" class="control-label col-sm-2">Close </label>
	 		  <div class="col-sm-3"> <label> <input name="a_close" type="checkbox"   id="a_close"  value="1" onclick="callCloseBalance()"  <?PHP  echo $c1 ?> /> Yes </label>
	 		  </div>
	 		  </div>
		     <div class="form-group close_statement"  <?PHP  echo $c_status_view ?> >
			<label for="close_month" class="control-label col-sm-2"> Close Month </label>
			<div class="col-sm-2"> <input name="close_month" type="text" class="form-control month_picker calendar" id="close_month"     palceholder="mm-yyyy"   readonly value="<?PHP  echo $r_a_close_month ?>" onchange="getBalance()"/>
			</div>
			</div>

			<div class="form-group close_statement"  <?PHP  echo $c_status_view ?> >
			<label for="close_amount" class="control-label col-sm-2"> Close Amount </label>
			<div class="col-sm-2"> <input name="close_amount" type="text" class="form-control  " id="close_amount"     readonly value="<?PHP  echo $r_close_amount?>"/>
			</div>
			</div>


			<div class="form-group close_statement"  <?PHP  echo $c_status_view ?> >
			<label for="close_approved" class="control-label col-sm-2"> Close Aproved By </label>
			<div class="col-sm-3"> <input name="close_approved" type="text" class="form-control  " id="close_approved"  value="<?PHP  echo $r_close_approve_by?>"/>
			</div>
			</div>


		 	<div class="form-group close_statement"  <?PHP  echo $c_status_view ?> >
				<div class="col-sm-8">
			<table class="table table-bordered">
				<tr bgcolor="#CCC">
				<td height="25" width="20%">Source</td>
				<td width="20%">Month/Date</td>
				<td width="20%">Amount</td>
				<td width="40%">Bank Name</td>
			</tr>
			<?PHP 
			$c1=' checked ';
			if($r_from_salary==0)
			$r_salary_month=$r_salary_amount=$c1='';
			?>
				<tr>
				<td height="25"><label> <input name="from_salary" type="checkbox"   id="from_salary"  value="1" <?PHP  echo $c1 ?> /> Salary </label></td>
				<td><input name="salary_month" type="text" class="form-control month_picker calendar" id="salary_month" palceholder="mm-yyyy"  readonly value="<?PHP  echo $r_salary_month ?>" /></td>
				<td><input name="salary_amount" type="text" class="form-control" id="salary_amount"    value="<?PHP  echo $r_salary_amount ?>"/></td>
				<td> </td>
			     </tr>
				<?PHP 
				$c1=' checked ';
				if($r_from_bank==0)
				$r_dep_date=$r_dep_amount=$r_bank_name=$c1='';
				?>
				<tr>
				<td height="25"><label> <input name="from_bank" type="checkbox"   id="from_bank"  value="1" <?PHP  echo $c1 ?> /> Bank </label></td>
				<td><input name="d_date" type="text" class="form-control calendar" id="d_date" palceholder="dd-mm-yyyy"  readonly value="<?PHP  echo $r_dep_date ?>" /></td>
				<td><input name="d_amount" type="text" class="form-control" id="d_amount" value="<?PHP  echo $r_dep_amount ?>"/></td>
				<td><input name="bank_name" type="text" class="form-control" id="bank_name" value="<?PHP  echo $r_bank_name ?>"/> </td>
			</tr>

			</table>
			</div>
			</div>



                     <div class="form-group">
                           <div class="col-sm-offset-2 col-sm-10">
							  <input type="hidden" name="edit_row_id" value="<?PHP    echo $edit_row_id ?>" />
                               <button class="btn btn-danger" name="Submit" type="submit" value="Save">Save</button>
                               <button class="btn btn-default" type="reset">Reset</button>
						 <input type="hidden" name="form_reset" value="<?PHP  echo date('His').rand(0000,1111);?>" />
                           </div>
                       </div>

				</form></div>
           </div>
       </section>
		  </div>





									  <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP    echo $url.'?page='.$_REQUEST['page'].'&a_search='.urlencode($_REQUEST['a_search']).'&s_search='.urlencode($_REQUEST['s_search']).'&m_search='.urlencode($_REQUEST['m_search']) ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>


                              </div>
							   <?PHP    } echo $report ?>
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
  <?PHP      echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker'].$basic_js_details_array['drop_down']; ?>

  <script>
  function callHoldMonth()
  {
       var detection_from=$("#detection_from").val();
       var no_of_month=$("#no_of_month").val();
       var hmonth_list=$("#hmonth_list").val();
       var mlist='';
       if(no_of_month && no_of_month>0 && detection_from)
       {
		  if(hmonth_list)
            no_of_month=parseInt(no_of_month)+parseInt(hmonth_list.length);
            var dtlist=detection_from.split('-');
            var m=(dtlist[0]-1),y=dtlist[1];
            var dt = new Date(y,m,1);
            if(m<9)
            mlist='<option value="'+y+'-0'+(m+1)+'-01">0'+(m+1)+'-'+y+'</option>';
            else
            mlist='<option value="'+y+'-'+(m+1)+'-01">'+(m+1)+'-'+y+'</option>';

            for(var i=1;i<no_of_month;i++)
            {
                 dt = addMonths(dt, 1);
                 var m=dt.getMonth(),y=dt.getFullYear();
                 if(m<9)
                 mlist+='<option value="'+y+'-0'+(m+1)+'-01">0'+(m+1)+'-'+y+'</option>';
                 else
                 mlist+='<option value="'+y+'-'+(m+1)+'-01">'+(m+1)+'-'+y+'</option>';
            }

       }
       $("#hold_span").html('<select name="hmonth_list[]" id="hmonth_list" class="form-control" multiple onchange="callHoldMonth()" >'+mlist+'</select>');
       $("#hmonth_list").val(hmonth_list);
       $('#hmonth_list').multipleSelect({});
  }
  function addMonths (date, count) {
    if (date && count) {
      var m, d = (date = new Date(+date)).getDate()

      date.setMonth(date.getMonth() + count, 1)
      m = date.getMonth()
      date.setDate(d)
      if (date.getMonth() !== m) date.setDate(0)
    }
    return date
  }
  $(document).ready(function() {
	  $('#surity_list').multipleSelect({ selectAll:false,
		    onClick: function () {
		    var tmp=$("#surity_list").multipleSelect("getSelects");
		    if(tmp.length>2)
		    $("#surity_list").multipleSelect("setSelects", [tmp[0], tmp[1]]);
		  }
	  });

	  $('#hmonth_list').multipleSelect({});

  $('.month_picker').datepicker({
   format: "mm-yyyy",
   minViewMode: 1
 });
 $('#d_date').datepicker({  format: "dd-mm-yyyy", autoclose: true });
 });

 function callCloseBalance()
 {
	 var a_close=document.getElementById("a_close").checked;
	 if(a_close==true)
	 {
		 $(".close_statement").css("display","block");
		 getBalance();
	 }
	 else
		 $(".close_statement").css("display","none");
 }

 function monthDiff(d1, d2) {
	 var months;
      months = (d2.getFullYear() - d1.getFullYear()) * 12;
      months -= d1.getMonth() + 1;
      months += d2.getMonth();
      // edit: increment months if d2 comes later in its month than d1 in its month
      if (d2.getDate() >= d1.getDate())
          months++
      // end edit
      return months <= 0 ? 0 : months;
 }

 function getBalance()
 {
	 var advance_amount=parseInt((document.getElementById('advance_amount').value).trim())+0;
	 var detection_from=document.getElementById('detection_from').value;
	 var close_month=document.getElementById('close_month').value;
	 var no_of_month=parseInt(document.getElementById('no_of_month').value)+0;
	 var hmonth_list=$("#hmonth_list").val();
	 if(hmonth_list)
	 var hmonth=parseInt(hmonth_list.length);
	 var damount=0;
	 if(detection_from!='' && close_month!='' && advance_amount>0)
	 {
		 var fsplit=detection_from.split("-");
		 var tsplit=close_month.split("-");
		 var mdiff=monthDiff(
    			new Date(fsplit[1], fsplit[0], 1),
    			new Date(tsplit[1], tsplit[0], 1)
		);
		if(hmonth>0)
		mdiff=mdiff-hmonth;

	     var m_deduct_amount=advance_amount;
	     if(no_of_month>0 )
		{
		     m_deduct_amount=Math.ceil(advance_amount/no_of_month);
			var damount=(m_deduct_amount*(mdiff));
		}
	 }
	 document.getElementById('close_amount').value=(advance_amount-damount);
}
</script>





  </body>
</html>
