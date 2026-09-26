<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$file = file_get_contents('assets/json/uploadconfig.json', true);
$output_config=(array) json_decode($file, true);
$attachment_config=array();
$attachment_config=$output_config['attachment'];
$attachment_config_label = join($attachment_config,", ");

$edit_row_id='';
if($_SERVER['REQUEST_METHOD']=='POST')
{
if($_POST['delete']=='Confirm')
{
$confirm=$_POST['confirm'];


$sql_query='UPDATE t_client_master SET
	del= "0",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$confirm.'"';
//echo $sql_query;
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);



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
$upload_flag=1;
$attach_condition1 = $_FILES['client_logo']['name'];
/*********************Upload Condition One*********************/
if( $attach_condition1 !="")
{
$path_info = pathinfo($_FILES['client_logo']['name']);
// remove escape characters from $_POST array
$fileSize = $_FILES['client_logo']['size'];
$fileSize= $fileSize/1024;
if($fileSize<10240)
{
if (!in_array(strtolower($path_info['extension']),$attachment_config))//array('jpeg','gif','jpg')
{
//  die ("Cannot Upload This Type of File:: Only MS Word Format");
$upload_flag="0";
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please Upload '.$attachment_config_label.'...</div>';

}else{
// remove escape characters from $_POST array
$fileName = $_FILES['client_logo']['name'];
//generate random number
$random_digit=date('dmyHis').rand('1000','9999').'.';
$new_file_name=$random_digit.strtolower($path_info['extension']);
$path= "img/client/".$new_file_name;
if(copy($_FILES['client_logo']['tmp_name'], $path))
{
$attachment =$new_file_name;
//echo $attachment;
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
else
{

$attachment=$_POST['hd_attachment'];
//echo $attachment;
}





if($upload_flag="1"){
$client_id =$_POST['client_id'];
$client_name =$_POST['client_name'];
$client_start1 =$_POST['client_start'];
$client_start = date("Y-m-d",strtotime ($client_start1));
$client_type =$_POST['client_type'];
$client_industry =$_POST['client_industry'];
$client_address=$_POST['client_address'];
$client_country=$_POST['client_country'];
$client_location =$_POST['client_location'];
$client_phone =$_POST['client_phone'];
$client_fax =$_POST['client_fax'];
$client_email =$_POST['client_email'];
$client_skype =$_POST['client_skype'];
$client_website =$_POST['client_website'];
$client_bankinfo =$_POST['client_bankinfo'];
$client_anniversary1 =$_POST['client_anniversary'];
$client_anniversary = date("Y-m-d",strtotime ($client_anniversary1));
$client_about=$_POST['client_about'];


$client_username =$_POST['client_username'];
$client_password =$_POST['client_password'];


$client_name=addslashes($client_name);
$client_about=addslashes($client_about);
$client_address=addslashes($client_address);







$sql_query='UPDATE t_client_master SET
client_start= "'.$client_start.'",
	client_type= "'.$client_type.'",
	client_name= "'.$client_name.'",
	client_logo= "'.$attachment.'",
	client_industry= "'.$client_industry.'",
	client_address= "'.$client_address.'",
	client_country= "'.$client_country.'",
	client_location= "'.$client_location.'",
	client_phone= "'.$client_phone.'",
	client_fax= "'.$client_fax.'",
	client_email= "'.$client_email.'",
	client_skype= "'.$client_skype.'",
	client_website= "'.$client_website.'",
	client_bankinfo= "'.$client_bankinfo.'",
	client_anniversary= "'.$client_anniversary.'",
	client_industry= "'.$client_industry.'",
	client_about= "'.$client_about.'",
	client_username= "'.$client_username.'",
	client_password= "'.$client_password.'",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$edit_row_id.'"';
//echo $sql_query;
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);

if($result)
{
	/*
$hd_hid=$_POST['hd_hid'];
$contact_title=$_POST['contact_title'];
$contact_person=$_POST['contact_person'];
$department=$_POST['department'];
$designation=$_POST['designation'];
$phone=$_POST['phone'];
$extension=$_POST['extension'];
$mobile=$_POST['mobile'];
$email=$_POST['email'];
$skype=$_POST['skype'];
$im_address=$_POST['im_address'];

$count_rel=sizeOf($contact_title);
for($i=0;$i<$count_rel;$i++){

if($hd_hid[$i]!="" && $contact_person[$i]!="")
{
$sql_query='UPDATE t_client_master_related SET
contact_title= "'.$contact_title[$i].'",
	contact_person= "'.$contact_person[$i].'",
	department= "'.$department[$i].'",
	designation= "'.$designation[$i].'",
	phone= "'.$phone[$i].'",
	extension= "'.$extension[$i].'",
	mobile= "'.$mobile[$i].'",
	email= "'.$email[$i].'",
	skype= "'.$skype[$i].'",
	im_address= "'.$im_address[$i].'",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$hd_hid[$i].'"';
	//echo $sql_query;

}
else if( $contact_person[$i]!=""){

$sql_query="INSERT INTO t_client_master_related(client_id, contact_title, contact_person, department, designation, phone, extension, mobile, email,skype, im_address, created_dt, created_ip, created_by) VALUES('$client_id', '$contact_title[$i]','$contact_person[$i]', '$department[$i]', '$designation[$i]', '$phone[$i]', '$extension[$i]', '$mobile[$i]', '$email[$i]', '$skype[$i]', '$im_address[$i]',  '$a_user_dt', '$a_user_ip', '$a_username')";
}

//echo $sql_query;
	$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);

    // then execute the query
}//for
*/
$report='<br><div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are added...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Successful',$client_name,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

}

else
{
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Unsuccessful',$client_name,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}





}

else
{
$report='<br><div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Attachement...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Unsuccessful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
else if(sizeof($_POST['update1'])>0)
{
$update=$_POST['update1'];
foreach($update as $edit_row_id)
break;
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Unsuccessful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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
    <!-- HTML5 shim and Respond.js IE8 support of HTML5 tooltipss and media queries -->
    <!--[if lt IE 9]>
      <script src="js/html5shiv.js"></script>
      <script src="js/respond.min.js"></script>
    <![endif]-->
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
			  echo $bs_sidebar_details.'<aside class="profile-info col-lg-9">';
			  else
			  echo '<aside class="profile-info col-lg-12">';
			   ?>

                  <div class="col-lg-12">

				  <section class="panel">

                      <div class="panel-body">

					  <?PHP 

					  if($edit_row_id=='')
					  {

						?>
					<form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" action="#f_status">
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
										  $search_string=" AND client_name LIKE '%".addslashes($_REQUEST['search'])."%'  ";
										   $news_link_details="search=".addslashes($_REQUEST['search'])."&";
										}

                                      //  $bs_region_search_str_src=str_replace('region','A.region',$bs_region_search_str);

										 $sql_section_region='SELECT  DISTINCT id,client_id,client_name FROM  t_client_master WHERE del=1  '.$search_string.' ORDER BY client_name ASC';
									//echo	  $sql_section_region;

										   $total_pages=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region));
										  $limit=15;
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
                        <div class="form-group">
    <div class="col-sm-6">

										<table class="table table-hover" id="sample_1">
                            <thead>

                              <tr>
                                <tr>
								  <th width="20%">S.No. </th> 
                                  <th width="60%"> Name </th> 
                                  <th width="20%"></th>

                              </tr>
                            </thead>
                            <tbody>
		<?PHP 

		  $sql_section='SELECT * FROM  t_client_master WHERE del=1  '.$search_string.' ORDER BY client_name ASC LIMIT '.$start.','.$limit;
      $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	  $row_count= mysqli_num_rows($result_section);
	  $counter=0;
	  $scount=$start+1;
	   if($row_count>0){
	  while(($row_section=mysqli_fetch_array($result_section))!=false)
	   {
			$p_id=$row_section['id'];
			$client_id=$row_section['client_id'];
			$client_name=$row_section['client_name'];


                    echo '<tr class="odd gradeX">
                                <td >'.$scount.'</td> 
                                <td nowrap >'.$client_name.'</td>


                                <td nowrap>
								<button class="btn btn-sm btn-primary" id="inline_save_'.$counter.'" name="update1[]"  value="'.$p_id.'" title="Edit" ><i class="icon-pencil"></i></button>
								<a class="btn btn-danger"  id="inline_delete_'.$counter.'" data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$p_id.'\'" title="Trash"><i class="icon-trash "></i></a>
								</td>
                           </tr>';


						   $counter++;
						   $scount++;
			}
}else{
			echo '<tr class="odd gradeX"><td colspan="3">No data available</td> </tr>';

			}

			?>



                            </tbody>
                          </table>
                        </div> 
</div>
                        <div class="form-group">
                          <div class="col-sm-12 text-center">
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


					   $sql_section='SELECT * FROM  t_client_master WHERE del=1 AND id="'.$edit_row_id.'"';
	  //echo  $sql_section;
      $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	  $counter=0;
	  while(($row_section=mysqli_fetch_array($result_section))!=false)
	   {

			$p_id=$row_section['id'];
			$client_id =$row_section['client_id'];
$client_name =$row_section['client_name'];
$client_start1 =$row_section['client_start'];
$client_type =$row_section['client_type'];
$client_logo =$row_section['client_logo'];
$client_industry =$row_section['client_industry'];
$client_address=$row_section['client_address'];
$client_country=$row_section['client_country'];
$client_location =$row_section['client_location'];
$client_phone =$row_section['client_phone'];
$client_fax =$row_section['client_fax'];
$client_email =$row_section['client_email'];
$client_skype =$row_section['client_skype'];
$client_website =$row_section['client_website'];
$client_bankinfo =$row_section['client_bankinfo'];
$client_anniversary1 =$row_section['client_anniversary'];

$client_about=$row_section['client_about'];


$client_username =$row_section['client_username'];
$client_password =$row_section['client_password'];


$client_name=stripslashes($client_name);
$client_about=stripslashes($client_about);
$client_address=stripslashes($client_address);


	        if($client_start1!='0000-00-00')
					  $client_start = date("d-m-Y",strtotime ($client_start1));
					   else
					   $client_start='';
		    if($client_anniversary1!='0000-00-00')
					  $client_anniversary = date("d-m-Y",strtotime ($client_anniversary1));
					   else
					   $client_anniversary='';

				 if($attachment!='')
					   $attachment_link="<a href='img/client/".$client_logo."' target='_blank'>$client_logo</a>";
					  }


					  ?>

				   <div class="form">

				   <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" action="#f_status" enctype="multipart/form-data">

                                     <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.$_REQUEST['page'].'&search='.$_REQUEST['search'] ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>
									<div class="form-group " style="display:none;">
                                          <label for="client_id" class="control-label col-sm-2"> ID<span class="text-danger" >*</span></label>
                                          <div class="col-sm-2">
                                          <input name="client_id" type="text" id="client_id" class="form-control" title="Enter Client Id" size="5" value="<?PHP   echo htmlentities($client_id, ENT_QUOTES) ?>"  readonly /> </div> <div class="col-sm-2"> 
                                          </div><div class="col-sm-4" id="spanSName"></div>


                                    </div>
									  <div class="form-group ">

										  <label for="client_name" class="control-label col-sm-2"> Name  <span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                              <input class="form-control" id="client_name" name="client_name" type="text" required maxlength="70" onKeyUp="dodacheck(this)" value="<?PHP   echo htmlentities($client_name, ENT_QUOTES) ?>"  />
                                          </div>


                                    </div>
									    <div class="form-group " style="display:none;">
                                          <label for="client_start" class="control-label col-sm-2">Client Start</label>
                                          <div class="col-sm-2">
                                          <input name="client_start" type="text" id="client_start" class="form-control" size="10" title="Select Calendar" value="<?PHP   echo htmlentities($client_start, ENT_QUOTES) ?>"  />

                                          </div>
										  <label for="client_type" class="control-label col-sm-2">Client Type </label>
                                          <div class="col-sm-3">
                                              <input name="client_type" type="text" id="client_type" class="form-control" title="Enter Client Type" size="25" value="<?PHP   echo htmlentities($client_type, ENT_QUOTES) ?>"  />
                                          </div>
                                    </div>
							           <div class="form-group " style="display:none;">
                                          <label for="client_logo" class="control-label col-sm-2">Client Logo</label>
                                          <div class="col-sm-5">
                                          <input name="client_logo" type="file" id="client_logo" size="15" class="form-control" title="Enter Client Logo"/>    <input  id="hd_attachment" name="hd_attachment" type="hidden" value="<?PHP   echo htmlentities($attachment, ENT_QUOTES) ?>" />

											  <span class="help-block"><?PHP   echo $attachment_link ?> <br>Support: <?PHP   echo $attachment_config_label ?></span>

									</div>
			 <div class="form-group ">
                                          </div>
										  <label for="client_industry" class="control-label col-sm-2">Industry </label>
                                          <div class="col-sm-3">
                                              <input name="client_industry" type="text" id="client_industry" class="form-control" title="Select Industry" size="25" value="<?PHP   echo htmlentities($client_industry, ENT_QUOTES) ?>"  />
                                          </div>
                                    </div>
							    <div class="form-group " style="display:none;">
                                          <label for="client_address" class="control-label col-sm-2">Address</label>
                                          <div class="col-sm-3">
                                          <textarea name="client_address" cols="25" rows="3" id="client_address" class="form-control" title="Enter Address"><?PHP   echo htmlentities($client_address, ENT_QUOTES) ?>  </textarea>
                                          </div>
										  <label for="client_country" class="control-label col-sm-2">Country </label>
                                          <div class="col-sm-3">
                                              <input name="client_country" type="text" id="client_country" class="form-control" title="Enter Country" size="25" value="<?PHP   echo htmlentities($client_country, ENT_QUOTES) ?>"  />
                                          </div>
                                    </div>
								<div class="form-group " style="display:none;">
                                          <label for="client_phone" class="control-label col-sm-2">Phone</label>
                                          <div class="col-sm-3">
                                          <input name="client_phone" type="text" class="form-control" id="client_phone" title="Enter Phone No." size="25" value="<?PHP   echo htmlentities($client_phone, ENT_QUOTES) ?>"  />
                                          </div>
										  <label for="client_fax" class="control-label col-sm-2">Fax </label>
                                          <div class="col-sm-3">
                                              <input name="client_fax" type="text" id="client_fax" class="form-control" title="Enter Fax" size="25" value="<?PHP   echo htmlentities($client_fax, ENT_QUOTES) ?>"  />
                                          </div>
                                    </div>
									<div class="form-group " style="display:none;">
                                          <label for="client_email" class="control-label col-sm-2">Email</label>
                                          <div class="col-sm-3">
                                          <input name="client_email" type="text" class="form-control" id="client_email" title="Enter Email" size="25" value="<?PHP   echo htmlentities($client_email, ENT_QUOTES) ?>"  />
                                          </div>
										  <label for="client_website" class="control-label col-sm-2">Website </label>
                                          <div class="col-sm-3">
                                              <input name="client_website" type="text" id="client_website" class="form-control" title="Enter Website" size="25" value="<?PHP   echo htmlentities($client_website, ENT_QUOTES) ?>"  />
                                          </div>
                                    </div>
									<div class="form-group " style="display:none;">
                                          <label for="client_skype" class="control-label col-sm-2">Skype</label>
                                          <div class="col-sm-5">
                                          <input name="client_skype" type="text" class="form-control" id="client_skype" title="Enter Skype Address" size="25" value="<?PHP   echo htmlentities($client_skype, ENT_QUOTES) ?>"  />
                                          </div>
                                    </div>

																		<?PHP /*
							           <div class="form-group ">
										  <label for="client_location" class="control-label col-sm-2">Location Map </label>
                                          <div class="col-sm-3">
                                              <input name="client_location" type="text" id="client_location" class="form-control" title="Enter Location Map" size="25" value="<?PHP   echo htmlentities($client_location, ENT_QUOTES) ?>"  />
                                          </div>
                                    </div>
									<div class="form-group ">
                                          <label for="client_anniversary" class="control-label col-sm-2">Anniversary</label>
                                          <div class="col-sm-2">
                                          <input name="client_anniversary" type="text" id="client_anniversary" class="form-control" size="10" title="Select Calendar" value="<?PHP   echo htmlentities($client_anniversary, ENT_QUOTES) ?>"  />
                                          </div>
										  <label for="client_bankinfo" class="control-label col-sm-2">Bank Info </label>
                                          <div class="col-sm-3">
                                              <input name="client_bankinfo" type="text" class="form-control" id="client_bankinfo" title="Enter Bank Info" size="25" value="<?PHP   echo htmlentities($client_bankinfo, ENT_QUOTES) ?>"  />
                                          </div>
                                    </div>
									<div class="form-group ">
                                          <label for="client_username" class="control-label col-sm-2">Username</label>
                                          <div class="col-sm-2">
                                          <input name="client_username" type="text" class="form-control" id="client_username" title="Enter username" size="25" value="<?PHP   echo htmlentities($client_username, ENT_QUOTES) ?>"  />
                                          </div>
										  <label for="client_password" class="control-label col-sm-2">Password</label>
                                          <div class="col-sm-3">
                                              <input name="client_password" type="password" class="form-control" id="client_password" title="Enter Password" size="25" value="<?PHP   echo htmlentities($client_password, ENT_QUOTES) ?>"  />
                                          </div>
                                    </div>
									<div class="form-group ">
                                          <label for="client_about" class="control-label col-sm-2">About</label>
                                          <div class="col-sm-2">
                                          <textarea name="client_about" cols="70" rows="5" id="client_about" class="form-control" title='Enter About Company'><?PHP   echo htmlentities($client_about, ENT_QUOTES) ?>  </textarea>
                                          </div>

                                    </div>

									<div class="form-group"  id="f_status"><div  class="col-sm-12" >
                                                <table class="table table-hover" id="mySampleTable">
                                                  <thead>
                                                    <tr>
                                                      <th>S.No</th>
                                                      <th>Title</th>
                                                      <th>Contact Person </th>
                                                      <th>Department</th>
                                                      <th>Designation</th>
                                                      <th>Phone</th>
                                                      <th>Ext. </th>
                                                      <th>Mobile</th>
                                                      <th>Email</th>
													  <th>Skype</th>
                                                      <th>IM Address</th>
                                                      <th></th>
                                                    </tr>
                                                  </thead>
                                                  <tbody>


									<?PHP 
									   $sql_section1="SELECT * FROM  t_client_master_related WHERE del=1 AND client_id='".$client_id."' ORDER BY id ASC";
				//	 echo $sql_section1;
					  $result_section1=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section1);
					  $counter_i=0;
					  while(($row_section1=mysqli_fetch_array($result_section1))!=false)
					   {
							$h_id=$row_section1['id'];
							$client_id=$row_section1['client_id'];
							$contact_title=$row_section1['contact_title'];
							$contact_person=$row_section1['contact_person'];
							$department=$row_section1['department'];
							$designation=$row_section1['designation'];
							$phone=$row_section1['phone'];
							$extension=$row_section1['extension'];
							$mobile=$row_section1['mobile'];
							$email=$row_section1['email'];
							$skype=$row_section1['skype'];
							$im_address=$row_section1['im_address'];
							?>

                                                    <tr class="odd gradeX">
                                                      <td><?PHP echo $counter_i+1 ?><input type="hidden" name="hd_hid[]" id="hd_hid<?PHP echo $counter_i ?>"   size="8"   class="form-control" value="<?PHP   echo htmlentities($h_id, ENT_QUOTES) ?>"/></td>
                                                      <td ><input type="text" name="contact_title[]" id="contact_title<?PHP echo $counter_i ?>"   size="8"   class="form-control" value="<?PHP   echo htmlentities($contact_title, ENT_QUOTES) ?>"/></td>
                                                      <td  ><input type="text" name="contact_person[]" id="contact_person<?PHP echo $counter_i ?>"   size="30"   class="form-control" value="<?PHP   echo htmlentities($contact_person, ENT_QUOTES) ?>"/></td>
                                                      <td  ><input type="text" name="department[]" id="department<?PHP echo $counter_i ?>"   size="20"  class="form-control" value="<?PHP   echo htmlentities($department, ENT_QUOTES) ?>"/>
                                                      </td>
                                                      <td ><input type="text" name="designation[]" id="designation<?PHP echo $counter_i ?>"   size="20" class="form-control" value="<?PHP   echo htmlentities($designation, ENT_QUOTES) ?>"/></td>
                                                      <td ><input type="text" name="phone[]" id="phone<?PHP echo $counter_i ?>"   size="20"  class="form-control" value="<?PHP   echo htmlentities($phone, ENT_QUOTES) ?>"/></td>
                                                      <td ><input type="text" name="extension[]" id="extension<?PHP echo $counter_i ?>"   size="10" class="form-control" value="<?PHP   echo htmlentities($extension, ENT_QUOTES) ?>"/></td>
                                                      <td ><input type="text" name="mobile[]" id="mobile<?PHP echo $counter_i ?>"   size="20"  class="form-control" value="<?PHP   echo htmlentities($mobile, ENT_QUOTES) ?>"/></td>
                                                      <td  ><input type="text" name="email[]" id="email<?PHP echo $counter_i ?>"   size="20" class="form-control" value="<?PHP   echo htmlentities($email, ENT_QUOTES) ?>"/></td>
													   <td  ><input type="text" name="skype[]" id="skype<?PHP echo $counter_i ?>"   size="20" class="form-control" value="<?PHP   echo htmlentities($skype, ENT_QUOTES) ?>"/></td>
                                                      <td  ><input type="text" name="im_address[]" id="im_address<?PHP echo $counter_i ?>"   size="20" class="form-control" value="<?PHP   echo htmlentities($im_address, ENT_QUOTES) ?>"/></td>
                                                      <td>
													  <?PHP if($counter_i==0){ ?><input name="button" id="button_1" type="button" class="btn btn-info" onClick="addRow()" value="+" />
													  <?PHP } ?></td>
                                                    </tr>

													<?PHP
													$counter_i++;
													 } ?>
                                                  </tbody>
                                                </table>
                                              </div></div>
*/ ?>
								   <div class="form-group" >
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Save">Save</button>
											   <input type="hidden" name="edit_row_id" value="<?PHP   echo $edit_row_id ?>" />

                                          </div>
                                      </div>
								<div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.$_REQUEST['page'].'&search='.$_REQUEST['search'] ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>
                                  </form>



                              </div>

				   	 <?PHP   }} ?>

					 </div>
					 <?PHP    echo $report ?>
                  </section>

                  </div>

				 </aside>

              </div>



          </section>

      </section>

      <!--main content end-->
  </section>


   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker']?>
<script>
$(document).ready(function() {
$('#client_start').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0, startDate: ''});
$('#client_anniversary').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0, startDate: ''});
 });

/**************************************Row Insert in Table ***************************/

 function addRow()
     {

          var tbl = document.getElementById('mySampleTable');
          var lastRow = tbl.rows.length;

          var iteration = lastRow;
          var row = tbl.insertRow(lastRow);
		  row.style.verticalAlign ='top';

          var cellOne = row.insertCell(0);
          var textNode = document.createTextNode(iteration);
		  cellOne.appendChild(textNode);


		   var cellTwo = row.insertCell(1);
		   var el = document.createElement('input');
		   el.type = 'text';
           el.name = 'contact_title[]';
		   el.align = 'left';
		   el.className = 'form-control';
           // the exact same thing with a unique id
           el.id = 'contact_title' + iteration;
		   el.size = 8;
           cellTwo.appendChild(el);


		   var cellThree = row.insertCell(2);
		   var el = document.createElement('input');
		   el.type = 'text';
           el.name = 'contact_person[]';
		   el.align = 'left';
		   el.className = 'form-control';
           // the exact same thing with a unique id
           el.id = 'contact_person' + iteration;
		   el.size = 30;
           cellThree.appendChild(el);



		   var cellFour = row.insertCell(3);
		   var el = document.createElement('input');
		   el.type = 'text';
           el.name = 'department[]';
		   el.align = 'left';
		   el.className = 'form-control';
           // the exact same thing with a unique id
           el.id = 'department' + iteration;
		   el.size = 20;
           cellFour.appendChild(el);


		   var cellFive = row.insertCell(4);
		   var el = document.createElement('input');
		   el.type = 'text';
           el.name = 'designation[]';
		   el.align = 'left';
		   el.className = 'form-control';
           // the exact same thing with a unique id
           el.id = 'designation' + iteration;
		   el.size = 20;
           cellFive.appendChild(el);


		   var cellSix = row.insertCell(5);
		   var el = document.createElement('input');
		   el.type = 'text';
           el.name = 'phone[]';
		   el.align = 'left';
		   el.className = 'form-control';
           // the exact same thing with a unique id
           el.id = 'phone' + iteration;
		   el.size = 20;
           cellSix.appendChild(el);


		   var cellSeven = row.insertCell(6);
		   var el = document.createElement('input');
		   el.type = 'text';
           el.name = 'extension[]';
		   el.align = 'left';
		   el.className = 'form-control';
           // the exact same thing with a unique id
           el.id = 'extension' + iteration;
		   el.size = 10;
           cellSeven.appendChild(el);


		   var cellEight = row.insertCell(7);
		   var el = document.createElement('input');
		   el.type = 'text';
           el.name = 'mobile[]';
		   el.align = 'left';
		   el.className = 'form-control';
           // the exact same thing with a unique id
           el.id = 'mobile' + iteration;
		   el.size = 20;
           cellEight.appendChild(el);


		   var cellNine = row.insertCell(8);
		   var el = document.createElement('input');
		   el.type = 'text';
           el.name = 'email[]';
		   el.align = 'left';
		   el.className = 'form-control';
           // the exact same thing with a unique id
           el.id = 'email' + iteration;
		   el.size = 20;
           cellNine.appendChild(el);

		     var cellEleven = row.insertCell(9);
		   var el = document.createElement('input');
		   el.type = 'text';
           el.name = 'skype[]';
		   el.align = 'left';
		   el.className = 'form-control';
           // the exact same thing with a unique id
           el.id = 'skype' + iteration;
		   el.size = 20;
           cellEleven.appendChild(el);


 		   var cellTen = row.insertCell(10);
		   var el = document.createElement('input');
		   el.type = 'text';
           el.name = 'im_address[]';
		   el.align = 'left';
		   el.className = 'form-control';
           // the exact same thing with a unique id
           el.id = 'im_address' + iteration;
		   el.size = 20;
           cellTen.appendChild(el);



		  document.getElementById('button_add').style.display='none';
		  var btnid='button_'+(iteration-1);
		  document.getElementById(btnid).style.display='none';


     }
 function chkShortName()
{

var short_name=document.getElementById("client_id").value;
if(short_name!='')
{
 
$.ajax({
		type:"GET",
		url:"t_client_related.php?short_name="+short_name,
		cache:false,
		async: false,
		success:function(rsponse)
		{

			var array_return = rsponse.split( "^" );
			//alert(array_return[0]);
			document.getElementById('spanSName').innerHTML=array_return[0];

				}
	});
}
}
 </script>
  </body>
</html>
