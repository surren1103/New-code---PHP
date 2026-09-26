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
$images_config=array();
$images_config=$output_config['images'];
$images_config_label = join($images_config,", ");
 

$edit_row_id='';
if($_SERVER['REQUEST_METHOD']=='POST')
{
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
$host= 'localhost'; // Host name
$username_db= 'apdchedu_web'; // mysql username
$password_db='2yx0WOuwH+Z('; // mysql password
$db_name="apdchedu_web"; // Database name

$a_user_ip=$_SERVER['REMOTE_ADDR'];

//Connect to server and select database.
($GLOBALS["___mysqli_conn"] = mysqli_connect("$host",  "$username_db",  "$password_db"))or die("cannot connect to server");
mysqli_select_db($GLOBALS["___mysqli_conn"], $db_name)or die("cannot select DB");
          
          
if($_POST['delete']=='Confirm')
{
$confirm=$_POST['confirm'];

if($confirm)
{
$sql_query='UPDATE research_program SET
	del= "0",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$confirm.'"';
$result=mysqli_query($GLOBALS["___mysqli_conn"], $sql_query);

$sql_query_p='UPDATE research_photos SET
	del= "0",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where ref_id = "'.$confirm.'" AND photos_from = "Events"';
$result_p=mysqli_query($GLOBALS["___mysqli_conn"], $sql_query_p);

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
$research_data=$_POST['event_title'];
$from_date=$_POST['from_date'];
$description=$_POST['description'];
$venue=$_POST['venue'];
$registration_close=$_POST['registration_close'];
$prog_time=$_POST['prog_time'];
$research_topic=$_POST['research_topic'];
$presenter_dr_name=$_POST['presenter_dr_name'];
$presenter_dr_desig=$_POST['presenter_dr_desig'];
$presenter_dr_dept=$_POST['presenter_dr_dept'];
$presenter_dr_college=$_POST['presenter_dr_college'];
$presenter_dr_city=$_POST['presenter_dr_city'];
$target_link=$_POST['target_link'];
$region=$_POST['region'];
$member_view=$_POST['member_view'];
$web_view=$_POST['web_view'];
$event_status=$_POST['event_status'];
$event_types=$_POST['event_types']; 

$event_type_list=implode(',',$event_types);
$event_type_list=addslashes($event_type_list);
 


$research_data=addslashes($research_data);
$description=addslashes($description);
$venue=addslashes($venue);
$prog_time=addslashes($prog_time);
$research_topic=addslashes($research_topic);
$presenter_dr_name=addslashes($presenter_dr_name);
$presenter_dr_desig=addslashes($presenter_dr_desig);
$presenter_dr_dept=addslashes($presenter_dr_dept);
$presenter_dr_college=addslashes($presenter_dr_college);
$presenter_dr_city=addslashes($presenter_dr_city);
$target_link=addslashes($target_link);
$description=str_replace("../images/",$bs_site_url."/images/",$description);

if($from_date!='')
$from_date=date('Y-m-d',strtotime($from_date));

if($registration_close!='')
$registration_close=date('Y-m-d',strtotime($registration_close));


$upload_flag=1;
$attach_condition1 = $_FILES['attachment']['name'];
/*********************Upload Condition One*********************/
if( $attach_condition1 !="")
{
$path_info = pathinfo($_FILES['attachment']['name']);
// remove escape characters from $_POST array
$fileSize = $_FILES['attachment']['size'];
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
$fileName = $_FILES['attachment']['name'];
//generate random number
$random_digit=date('dmyHis').rand('1000','9999').'.';
$new_file_name=$random_digit.strtolower($path_info['extension']);
$path= "/home/apdchedu/public_html/download/events/".$new_file_name;
if(copy($_FILES['attachment']['tmp_name'], $path))
{
compressImage($path, $path, 90);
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
else
{
$attachment=$_POST['hd_attachment'];
}

if($upload_flag==1)
{

$sql_query="Update research_program SET
event_type='$event_type_list',
research_data='$research_data', 
from_date='$from_date',
description='$description',
attachment='$attachment',
venue='$venue',
prog_time='$prog_time',
research_topic='$research_topic',
presenter_dr_name='$presenter_dr_name',
presenter_dr_desig='$presenter_dr_desig',
presenter_dr_dept='$presenter_dr_dept',
presenter_dr_college='$presenter_dr_college',
presenter_dr_city='$presenter_dr_city',
target_link='$target_link',
web_view = '$web_view',
event_status = '$event_status',
updated_dt='$a_user_dt',
updated_ip='$a_user_ip',
updated_by='$a_username'
WHERE id='$edit_row_id' ";
$result=mysqli_query($GLOBALS["___mysqli_conn"], $sql_query);

if($result)
{

$news_id=$edit_row_id;
//echo "News".$news_id;
if($news_id!='')
{
$news_date=date('Y-m-d',strtotime($from_date));
$query_update = 'UPDATE research_photos SET
  p_date="'.$news_date.'",
  updated_dt = "'.$a_user_dt.'",
  updated_ip = "'.$a_user_ip.'",
  updated_by= "'.$a_username.'"
  where
 ref_id = "'.$news_id.'" and photos_from="Events"';

  $result=mysqli_query($GLOBALS["___mysqli_conn"], $query_update);

	$p_u_id=$_POST['p_u_id'];
$gcount=sizeof($p_u_id);

$gallery_array = sizeof($_FILES['gallery']['name']);
for($i=0;$i<$gallery_array;$i++)
{
$so_picture1= $_FILES['gallery']['name'][$i];
$path_info = pathinfo($_FILES['gallery']['name'][$i]);
if (in_array(strtolower($path_info['extension']),$images_config))
{
$fileName = $_FILES['gallery']['name'][$i];

//generate random number
$random_digit=date('dmyHis').rand('1000','9999').'.';
$new_file_name=$random_digit.strtolower($path_info['extension']);
$path= "/home/apdchedu/public_html/download/photos/".$new_file_name;
if(copy($_FILES['gallery']['tmp_name'][$i], $path))
{
	$attachment =$new_file_name;
	$compress_image="c_".$new_file_name;
	$src_file_name=$path;
	$dest_file_name="/home/apdchedu/public_html/download/photos/".$compress_image;
	compressImage($path, $path, 90);
	callImgResize($src_file_name,$dest_file_name);
	 $gcount++;

$sql_query="INSERT INTO research_photos(photos_from, ref_id, title, p_date,photo_order, attachment, c_attachment,  created_dt, created_ip, created_by) VALUES ('Events', '$news_id', '$research_data', '$news_date', '$gcount','$attachment', '$compress_image',  '$a_user_dt', '$a_user_ip', '$a_username') ";
$result=mysqli_query($GLOBALS["___mysqli_conn"], $sql_query);
}
}//If
}//for
}//If


$report='<br><div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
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
else
{
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Unsuccessful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
else if($_POST['Submit']=='Update Gallery'){

$p_u_id=$_POST['p_u_id'];
$p_title=$_POST['p_title'];
$photo_id=$_POST['photo_id'];
$edit_row_id=$_POST['edit_row_id'];
$p_order=$_POST['p_order'];
for($i=0;$i<sizeof($p_u_id);$i++)
{

$p_title[$i]=addslashes($p_title[$i]);
$p_order[$i]=addslashes($p_order[$i]);


$query_update = 'UPDATE research_photos SET
	title = "'.$p_title[$i].'",
	photo_order = "'.$p_order[$i].'",
  updated_dt = "'.$a_user_dt.'",
  updated_ip = "'.$a_user_ip.'",
  updated_by= "'.$a_username.'"
  where
 id = "'.$p_u_id[$i].'"';
  $result=mysqli_query($GLOBALS["___mysqli_conn"], $query_update);

}

  if($result)
  {
	$report='<br><div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
	///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Successful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
  }else
{
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...Whether you check the selected items.</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Unsuccessful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

}
else if ($_POST['Submit']=='Delete Gallery'){

$p_u_id=$_POST['p_u_id'];
$p_title=$_POST['p_title'];
$photo_id=$_POST['photo_id'];

$edit_row_id=$_POST['edit_row_id'];
for($i=0;$i<sizeof($p_u_id);$i++)
{
if($photo_id[$i] == true  ){
$query_update = 'UPDATE research_photos SET
   	del = 0,
  updated_dt = "'.$a_user_dt.'",
  updated_ip = "'.$a_user_ip.'",
  updated_by= "'.$a_username.'"
  where
 id = "'.$photo_id[$i].'"';

 $result=mysqli_query($GLOBALS["___mysqli_conn"], $query_update);
}

}

  if($result)
  {
	$report='<br><div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
	///////////////Update Log////////////////
$log_object=array($url_ref,'Delete','Successful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
  }else
{
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...Whether you check the selected items.</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Delete','Unsuccessful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP 
	error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
$host= 'localhost'; // Host name
$username_db= 'apdchedu_web'; // mysql username
$password_db='2yx0WOuwH+Z('; // mysql password
$db_name="apdchedu_web"; // Database name

$a_user_ip=$_SERVER['REMOTE_ADDR'];

//Connect to server and select database.
($GLOBALS["___mysqli_conn"] = mysqli_connect("$host",  "$username_db",  "$password_db"))or die("cannot connect to server");
mysqli_select_db($GLOBALS["___mysqli_conn"], $db_name)or die("cannot select DB");
	echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>
	
		<link rel="stylesheet" type="text/css" href="assets/dropdowncheck/css/jquery-ui-dropdown.css" /> 
<style>
    .edit_hidden{ display:block!important; } .ui-dropdownchecklist{width:200px;}
    </style>
  </head>

  <body>

  <section id="container" class="">
<?PHP   ?>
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

                  <div class="col-lg-12">

				  <section class="panel">

                      <div class="panel-body">

					  <?PHP  
					  
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
$host= 'localhost'; // Host name
$username_db= 'apdchedu_web'; // mysql username
$password_db='2yx0WOuwH+Z('; // mysql password
$db_name="apdchedu_web"; // Database name

$a_user_ip=$_SERVER['REMOTE_ADDR'];

//Connect to server and select database.
($GLOBALS["___mysqli_conn"] = mysqli_connect("$host",  "$username_db",  "$password_db"))or die("cannot connect to server");
mysqli_select_db($GLOBALS["___mysqli_conn"], $db_name)or die("cannot select DB");
					  
					  
					  if($edit_row_id=='')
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
										   $search_string=" AND (research_topic LIKE '%".addslashes($_REQUEST['search'])."%'  OR from_date LIKE '%".addslashes(date('Y-m-d',strtotime($_REQUEST['search'])))."%') ";
										  $news_link_details="search=".addslashes($_REQUEST['search'])."&";
										}


										 $sql_section_region='SELECT id FROM  research_program WHERE del=1   '.$search_string. ' ORDER BY created_dt DESC';
										  $total_pages=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_conn"], $sql_section_region));
										  $limit=10;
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

                                <th>Program Date </th>
								<th>Research Program</th>
                                <th>Presenter Name</th>
                                <th></th>

                              </tr>
                            </thead>
                            <tbody>
		<?PHP 

	  $sql_section='SELECT * FROM  research_program WHERE del=1   '.$search_string. ' ORDER BY from_date ASC LIMIT '.$start.','.$limit;
      $result_section=mysqli_query($GLOBALS["___mysqli_conn"], $sql_section);
	   $row_count= mysqli_num_rows($result_section);
	  $counter=0;
	   if($row_count>0){
	  while(($row_section=mysqli_fetch_array($result_section))!=false)
	   {
			$p_id=$row_section['id'];
			$from_date=$row_section['from_date'];
			$research_topic=$row_section['research_topic'];
			$presenter_dr_name=$row_section['presenter_dr_name'];


                    echo '<tr class="odd gradeX">
                                <td>'.date('d-m-Y',strtotime($from_date)).'</td>
								<td class="hidden-phone">'.stripslashes($research_topic).' </td>
                                <td>'.stripslashes($presenter_dr_name).' </td>
                                <td nowrap>

								<button class="btn btn-sm btn-primary" id="inline_save_'.$counter.'" name="update['.$counter.']"  value="'.$p_id.'" ><i class="icon-pencil"></i></button>

								<a class="btn btn-sm btn-danger padding_8"  id="inline_delete_'.$counter.'" data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$p_id.'\'"><i class="icon-trash "></i></a>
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
					      
					     

					   $sql_section='SELECT * FROM  research_program WHERE del=1 AND id="'.$edit_row_id.'" ORDER BY  created_dt DESC';
                       $result_section=mysqli_query($GLOBALS["___mysqli_conn"], $sql_section);
	                   $row_section=mysqli_fetch_array($result_section);

					   $id=$row_section['id'];
					   $event_type=$row_section['event_type'];
					   $title=$row_section['title'];
					   $from_date=$row_section['from_date'];
					   $to_date=$row_section['to_date'];
					   $description=$row_section['description'];
					   $attachment=$row_section['attachment'];
					   $venue=$row_section['venue'];
					   $prog_time=$row_section['prog_time'];
                        $research_topic=$row_section['research_topic'];
                        $presenter_dr_name=$row_section['presenter_dr_name'];
                        $presenter_dr_desig=$row_section['presenter_dr_desig'];
                        $presenter_dr_dept=$row_section['presenter_dr_dept'];
                        $presenter_dr_college=$row_section['presenter_dr_college'];
                        $presenter_dr_city=$row_section['presenter_dr_city'];
                        $target_link=$row_section['target_link'];
					   $tags=$row_section['tags'];
					    $web_view=$row_section['web_view'];
					    $event_status=$row_section['event_status']; 
					   if($attachment!='')
					   $attachment_link="<a href='https://www.apdch.edu.in/download/events/".$attachment."' target='_blank'>$attachment</a>";

					   if($from_date!='0000-00-00')
					   $from_date=date('d-m-Y',strtotime($from_date));
					   else
					   $from_date='';

					   if($to_date!='0000-00-00')
					   $to_date=date('d-m-Y',strtotime($to_date));
					   else
					   $to_date='';
					   $event_type_temp=explode(',',$event_type);


					   $title=stripslashes($title);
					   $description=stripslashes($description);
					   $venue=stripslashes($venue);
					   $prog_time=stripslashes($prog_time);
$research_topic=stripslashes($research_topic);
$presenter_dr_name=stripslashes($presenter_dr_name);
$presenter_dr_desig=stripslashes($presenter_dr_desig);
$presenter_dr_dept=stripslashes($presenter_dr_dept);
$presenter_dr_college=stripslashes($presenter_dr_college);
$presenter_dr_city=stripslashes($presenter_dr_city);
$target_link=stripslashes($target_link);

					   $tags=stripslashes($tags);





 
					   $wc1='';
					   $wc2='';
					   if($web_view==0)
					   $wc2=' checked="checked" ';
					   else
					   $wc1=' checked="checked" ';

                                           $ec1='';
					   $ec2='';					    $ec3='';
					   if($event_status==2)
					   $ec2=' checked="checked" ';
					   else if($event_status==3)
					   $ec3=' checked="checked" ';
					   else if($event_status==4)
					   $ec4=' checked="checked" ';
else
 $ec1=' checked="checked" ';

					  }


					  ?>

				   <div class="form">
                     <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" enctype="multipart/form-data">
                      

								   <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.$_REQUEST['page'].'&search='.$_REQUEST['search'] ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>

  <div class="form-group" style="display:none;">
                                          <label for="research_topic" class="control-label col-sm-2">Research Program Title<span class="text-danger" >*</span></label><div class="col-sm-8"> <strong><?PHP   echo $research_topic; ?> </strong>
                                          </div>
                                  </div>

									<div class="form-group " style="display:none;">
                                          <label for="research_topic" class="control-label col-sm-2">Select <span class="text-danger" >*</span></label><div class="col-sm-5"><select class="form-control" id="edit_option" name="edit_option" onChange="callEditOption(this.value)" >
										  <option value="">--Select--</option>
										  <option value="edit_option_1">Name</option>
                                           <option value="edit_option_9">Type</option> 
										  <option value="edit_option_2">Schedule</option>
										  <option value="edit_option_3">Venue</option>
										  <option value="edit_option_4">Description</option>
										  <option value="edit_option_5">Attachment</option>
										  <option value="edit_option_7">Status</option>
								          <option value="edit_option_8">Web View</option>
										  <option value="edit_option_10">Upload Gallery</option>
										  <option value="edit_option_11">Manage Gallery</option>
										  </select>
                                          </div>
                                  </div>

								  <div class="form-group edit_hidden" id="edit_option_1">
                                          <label for="research_topic" class="control-label col-sm-2">Research Program Title<span class="text-danger" >*</span></label><div class="col-sm-8">
                                            <input class="form-control" id="research_topic" name="research_topic"   type="text"  maxlength="225" required value="<?PHP   echo htmlentities($research_topic, ENT_QUOTES) ?>"/><input class="form-control" id="event_title" name="event_title"   type="hidden"  value="10"/>
                                          </div>
                                  </div>
					
                                    
                                    <div class="form-group edit_hidden" id="edit_option_2">
                                      <label class="control-label col-sm-2" for="from_date">Program Date, Time & Venue<span class="text-danger" >*</span></label> <div class="col-sm-2"> 
                                      <input id="from_date"   name="from_date" type="text" size="16"  maxlength="10" class="form-control" placeholder="program Date" autocomplete="off" required value="<?PHP   echo htmlentities($from_date, ENT_QUOTES) ?>" ></div>
                                      <div class="col-sm-3"><input class="form-control" name="prog_time" id="prog_time"  placeholder="Program Time"  type="text"  value="<?PHP   echo htmlentities($prog_time, ENT_QUOTES) ?>"></div>
                                      <div class="col-sm-3"><input class="form-control" name="venue" id="venue"  placeholder="Venue"  type="text"  value="<?PHP   echo htmlentities($venue, ENT_QUOTES) ?>">   
                                      </div>  </div>
                                    
                                <div class="form-group">
                                      <label class="control-label col-sm-2" for="presenter_dr_name">Presenter Name & Designation<span class="text-danger" >*</span></label> <div class="col-sm-3"> <input id="presenter_dr_name"   name="presenter_dr_name" type="text" size="16"  maxlength="120" class="form-control" autocomplete="off" placeholder="Presenter Name"  required value="<?PHP   echo htmlentities($presenter_dr_name, ENT_QUOTES) ?>" >

                                      </div>
                                      <div class="col-sm-2"> <input class="form-control" name="presenter_dr_desig" id="presenter_dr_desig" placeholder="Designation"    type="text" value="<?PHP   echo htmlentities($presenter_dr_desig, ENT_QUOTES) ?>" >
                                      </div>
                                      <div class="col-sm-3"> <input class="form-control" name="presenter_dr_dept" id="presenter_dr_dept"  placeholder="Department"   type="text" value="<?PHP   echo htmlentities($presenter_dr_dept, ENT_QUOTES) ?>" >
                                      </div>
                                      </div>
                                      
                                <div class="form-group">
                                      <label class="control-label col-sm-2" for="presenter_dr_college">Presenter Working Details<span class="text-danger" >*</span></label> <div class="col-sm-5"> <input id="presenter_dr_college"   name="presenter_dr_college" type="text" size="16"  maxlength="120" class="form-control" autocomplete="off" placeholder="Working Details Name"  required value="<?PHP   echo htmlentities($presenter_dr_college, ENT_QUOTES) ?>" >

                                      </div>
                                      <div class="col-sm-3"> <input class="form-control" name="presenter_dr_city" id="presenter_dr_city" placeholder="City"    type="text" value="<?PHP   echo htmlentities($presenter_dr_city, ENT_QUOTES) ?>" >
                                      </div></div>
                                    
                                    
								  


								  
								  <div class="form-group edit_hidden" id="edit_option_4">
                                          <label for="elm2" class="control-label col-sm-2">Description</label>
                                          <div class="col-sm-8">
                                               <textarea name="description" id="elm2" class="form-control" ><?PHP   echo htmlentities($description, ENT_QUOTES) ?></textarea>
                                          </div>
                                      </div>
<div class="form-group">
                                          <label for="target_link" class="control-label col-sm-2">Register Link</label>
                                          <div class="col-sm-8">
                                               <input name="target_link" id="target_link" class="form-control" ><?PHP   echo htmlentities($target_link, ENT_QUOTES) ?>
                                          </div>
                                      </div>

									  <div class="form-group edit_hidden" id="edit_option_10">

                                      <label class="control-label col-sm-2" for="gallery">Gallery</label>
                                      <div class="col-sm-5">
                         <input class="form-control" id="gallery" name="gallery[]" multiple="true" type="file"  />

											  <span class="help-block">Support: <?PHP echo $images_config_label ?></span>

                                   </div>
                                  </div>




									<div class="form-group edit_hidden" id="edit_option_5">

                                      <label class="control-label col-sm-2" for="attachment">Attachment</label>
                                      <div class="col-sm-5">
                        <input class="form-control" id="attachment" name="attachment" type="file"  />


                                   </div>
                                  </div>
								 <div class="form-group">

                                      <label class="control-label col-sm-2"  >&nbsp;</label>
                                      <div class="col-sm-9 help-block">
											<span id="remove-attach"><span class="btn-white">  <input class="form-control" id="hd_attachment" name="hd_attachment" type="hidden" value="<?PHP  echo htmlentities($attachment, ENT_QUOTES) ?>"  /><?PHP if($attachment){   echo "<a href='https://www.apdch.edu.in/download/events/".$attachment."' target='_blank'>".$bs_site_url."/download/events/".$attachment."</a>"; ?>
								 <i onClick="document.getElementById('remove-attach').innerHTML=''"  class="btn icon-remove-circle">&nbsp;Remove</i> <?PHP } ?> </span></span>  <br>Support: <?PHP  echo $attachment_config_label ?> </div>
                                  </div>

<div class="form-group  edit_hidden" id="edit_option_7">

                                      <label class="control-label col-sm-2" for="inputSuccess">Status</label>
                                      <div class="col-sm-8 radios">

						 <label class="label_radio" for="event_status1" style="float:left; padding-right:15px;">								  						    <input type="radio" name="event_status" id="event_status1"  class="col-sm-2"  value="1"  <?PHP echo $ec1 ?>>
						  Confirm
						  </label>
<label class="label_radio" for="event_status4" style="float:left; padding-right:15px;">
							 <input type="radio" name="event_status" id="event_status4" class="col-sm-2" value="4" <?PHP echo $ec4 ?> >
							 Not Yet Confirm
						  </label>
						  <label class="label_radio" for="event_status2" style="float:left; padding-right:15px;">
							 <input type="radio" name="event_status" id="event_status2" class="col-sm-2" value="2" <?PHP echo $ec2 ?> >
							 Postpone
						  </label>
<label class="label_radio" for="event_status3" style="float:left; padding-right:15px;">
							 <input type="radio" name="event_status" id="event_status3" class="col-sm-2" value="3" <?PHP echo $ec3 ?> >
							 Cancel
						  </label>
						  </div></div>



								  <div class="form-group  edit_hidden" id="edit_option_8">

                                      <label class="control-label col-sm-2" for="inputSuccess">Web View</label>
                                      <div class="col-sm-8 radios">

						  <label class="label_radio" for="web_view1" style="float:left; padding-right:15px;">								  						    <input type="radio" name="web_view" id="web_view1"  class="col-sm-2"  value="1"  <?PHP echo $wc1 ?>>
						  Yes
						  </label>
						  <label class="label_radio" for="web_view2" style="float:left; padding-right:15px;">
							 <input type="radio" name="web_view" id="web_view2" class="col-sm-2" value="0" <?PHP echo $wc2 ?> >
							 No
						  </label>
						  </div></div>

								  <br>

								   <div class="form-group edit_hidden" id="edit_button">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Save">Save</button>
											   <input type="hidden" name="edit_row_id" value="<?PHP   echo $id ?>" />

                                          </div>
                                      </div>

									<div class="form-group  edit_hidden" id="edit_option_11">
									  	<?PHP 
	if($edit_row_id!='')
	{
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
$host= 'localhost'; // Host name
$username_db= 'apdchedu_web'; // mysql username
$password_db='2yx0WOuwH+Z('; // mysql password
$db_name="apdchedu_web"; // Database name

$a_user_ip=$_SERVER['REMOTE_ADDR'];

//Connect to server and select database.
($GLOBALS["___mysqli_conn"] = mysqli_connect("$host",  "$username_db",  "$password_db"))or die("cannot connect to server");
mysqli_select_db($GLOBALS["___mysqli_conn"], $db_name)or die("cannot select DB");
          
   $query_photo_check = "SELECT * FROM research_photos WHERE  del=1 AND ref_id =".$edit_row_id." AND photos_from = 'Events' ORDER BY photo_order ASC";
	    $result_photo_check = mysqli_query($GLOBALS["___mysqli_conn"], $query_photo_check);
		$count_photo = mysqli_num_rows($result_photo_check);
		if($count_photo > 0)
		{
 echo " <div class='form-group'>
                       <div class='panel-info' >
                              <div class='panel-heading'>Gallery</div>
							</div>
 </div>
	 <div class='form-group '>";


		$counter=1;
		 while(($row_photo = mysqli_fetch_array($result_photo_check)) != false)
		{
		$photo_id=$row_photo['id'];
		$compress_image=$row_photo['c_attachment'];
		$photo_title=$row_photo['title'];
		$photo_order=$row_photo['photo_order'];
		$photo_tags=stripslashes($photo_tags);
		$photo_title=stripslashes($photo_title);
		$photo_order=stripslashes($photo_order);

		echo '<div class="col-sm-3" style=" border: 1px solid #d5d8df;">
	  <div class=" col-sm-12">
	      <label  class="control-label col-sm-12"><input name="photo_id[]" class="pull-left" type="checkbox"  value="'.$photo_id.'"/>&nbsp;&nbsp;'.$photo_order.'</label>
	</div>
	  <div class=" col-sm-12"> <img src="https://www.apdch.edu.in/download/photos/'.$compress_image.'" style="margin-top:5px;" width="100%" height="80px"  border="0" /></div>
	  <div  class="control-label col-sm-12">
	  Order:
	  <input name="p_order[]" type="text" class="form-control  input-sm " value="'.$photo_order.'" />
	  Title:
	  <input name="p_title[]" id="p_title[]" value="'.$photo_title.'" class="form-control  input-sm" size="10">

	   <input name="p_u_id[]" type="hidden" value="'.$photo_id.'" />

	  </div>
	</div>';

$counter++;

  }


	echo "</div> <div class='form-group'  id='f_status'>
                                          <div class='col-sm-offset-2 col-sm-10'>

                                              <button class='btn btn-info' name='Submit' type='submit' value='Update Gallery'>Update Gallery Title & Order</button>
											   <button class='btn btn-info' name='Submit' type='submit' value='Delete Gallery'>Delete Selected Gallery</button>

                                          </div>

</div>
";
	}
	}
	?>
	</div>

									   <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.$_REQUEST['page'].'&search='.$_REQUEST['search'] ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>

                                  </form>
                              </div>

				   	 <?PHP   } ?>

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


   <?PHP 
   error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
$host= 'localhost'; // Host name
$username_db= 'apdchedu_web'; // mysql username
$password_db='2yx0WOuwH+Z('; // mysql password
$db_name="apdchedu_web"; // Database name

$a_user_ip=$_SERVER['REMOTE_ADDR'];

//Connect to server and select database.
($GLOBALS["___mysqli_conn"] = mysqli_connect("$host",  "$username_db",  "$password_db"))or die("cannot connect to server");
mysqli_select_db($GLOBALS["___mysqli_conn"], $db_name)or die("cannot select DB");
   
   echo $basic_js_details_array['basic'].$basic_js_details_array['advance'].$basic_js_details_array['text_editor'].$basic_js_details_array['drop_down'];
   
   
   
   function compressImage($source, $destination, $quality=80) {

return $destination;
/*
$info = getimagesize($source);
$temp_file='temp/'.rand(10000,99999).date('dmyHis').substr($destination,strrpos($destination,'.',-1),strlen($destination));
$filecreated=0; 
if ($info['mime'] == 'image/jpeg') 
{
$image = imagecreatefromjpeg($source); 
imagejpeg($image, $temp_file, $quality); 
$filecreated=1;  
}
elseif ($info['mime'] == 'image/png'){
$image = imagecreatefrompng($source);  
imagealphablending($image , false);
imagesavealpha($image , true);
imagepng($image,$temp_file, ceil($quality/10));  
$filecreated=1;
} 
if($filecreated==1)
{
if(filesize($temp_file)<filesize($source))
copy($temp_file, $destination);
unlink($temp_file);
}
return $destination; */
}

function callImgResize($src_file_name,$dest_file_name)
{
	list($width, $height, $type) = getimagesize($src_file_name);
	$newwidth = 400;
	$newheight =300;
	// Load
	$thumb = imagecreatetruecolor($newwidth, $newheight);
	if($type==1)
	{
	$source = imagecreatefromgif($src_file_name);
	imagecopyresized($thumb, $source, 0, 0, 0, 0, $newwidth, $newheight, $width, $height);
	imagegif($thumb,$dest_file_name);
	}
	else if($type==2)
	{
	$source = imagecreatefromjpeg($src_file_name);
	imagecopyresized($thumb, $source, 0, 0, 0, 0, $newwidth, $newheight, $width, $height);
	imagejpeg($thumb,$dest_file_name);
	}
	else if($type==3)
	{
	$source = imagecreatefrompng($src_file_name);
	imagecopyresized($thumb, $source, 0, 0, 0, 0, $newwidth, $newheight, $width, $height);
	imagepng($thumb,$dest_file_name);
	}	
}

   
   ?>
   
   <script src="assets/dropdowncheck/js/ui.dropdownchecklist.js"></script>
<link rel="stylesheet" type="text/css" href="assets/bootstrap-datetimepicker/css/bootstrap-datetimepicker.css" />
<script src="assets/bootstrap-datetimepicker/js/bootstrap-datetimepicker.js"></script>

<script>
$(document).ready(function() {
//$("#departments").dropdownchecklist({firstItemChecksAll: true});
 $('#departments').change(function(){}).multipleSelect({ });
});
function callEditOption(id)
{
$(".edit_hidden").css("display","none");
$("#edit_button").css("display","none");
if(id!='')
{
$("#"+id).css("display","block");
if(id!='edit_option_11')
$("#edit_button").css("display","block");
}

}

$(function() {

  $('.datetimepicker').datetimepicker({
	format: "dd-mm-yyyy hh:ii",
	weekStart: 1,
	autoclose: 1,
	todayHighlight: 1,
	startView: 2,
    });


$('#from_date').datetimepicker({
format: "dd-mm-yyyy hh:ii",
	 weekStart: 1,
	todayBtn:  1,
	autoclose: 1,
	todayHighlight: 1,
	startView: 2,
	forceParse: 0
	<?PHP if($to_date)echo ',
	endDate: "'.$to_date.'" '; ?>
});
$('#to_date').datetimepicker({
format: "dd-mm-yyyy hh:ii",
	 weekStart: 1,
	todayBtn:  1,
	autoclose: 1,
	todayHighlight: 1,
	startView: 2,
	forceParse: 0
	<?PHP if($from_date)echo ',
	startDate: "'.$from_date.'" '; ?>
});
$('#from_date').change(function(){
if($('#from_date').val())
{
$('#to_date').datetimepicker('remove');
$('#to_date').datetimepicker({
format: "dd-mm-yyyy hh:ii",
	 weekStart: 1,
	todayBtn:  1,
	autoclose: 1,
	todayHighlight: 1,
	startView: 2,
	forceParse: 0,
	startDate: "'"+$('#from_date').val()+"'",
});
}
});
$('#to_date').change(function(){
if($('#to_date').val())
{
$('#from_date').datetimepicker('remove');
$('#from_date').datetimepicker({
format: "dd-mm-yyyy hh:ii",
	 weekStart: 1,
	todayBtn:  1,
	autoclose: 1,
	todayHighlight: 1,
	startView: 2,
	forceParse: 0,
	endDate: "'"+$('#to_date').val()+"'",
});
}
});
});


function call_guest_count()
{
if(document.getElementById('attendees_4').checked==true)
document.getElementById('guest_count_1').style.display="block";
else
document.getElementById('guest_count_1').style.display="none";
}


function call_register()
{
if(document.getElementById('reg_req1').checked==true)
$(".activity_details").css("display","block");
else
$(".activity_details").css("display","none");
}

function call_member_view()
{
if(document.getElementById('mem_view1').checked==true)
$("#mview").css("display","block");
else
$("#mview").css("display","none");
}
$(document).ready(function() {
call_register();
call_member_view();
});
</script>
</body>
</html>
