<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_staff_page_gate(basename(__FILE__)); // deny before any POST/write below runs
$edit_row_id='';


$sql_search="SELECT * FROM staff_profile_tb WHERE del=1 AND staff_id='$a_username' ";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
$row_search=mysqli_fetch_array($result_search);
$st_id=$row_search['id'];

if($_SERVER['REQUEST_METHOD']=='POST')
{
if($_POST['delete']=='Confirm')
{
$confirm=$_POST['confirm'];
$sql_query='UPDATE staff_publication_tb SET
	del= "0",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$confirm.'" AND staff_id="'.$st_id.'"';
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
if($result)
{
$report='<div class="alert alert-success alert-dismissible fade show" role="alert"><i class="uil uil-user-check  me-2"></i><strong>Success!</strong> Your details are deleted... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Delete','Successful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="uil uil-exclamation-octagon me-2"></i><strong>Wrong!</strong> Please try again... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Delete','Unsuccessful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
else if($_POST['Submit']=='Save')
{
$edit_row_id=$_POST['edit_row_id'];
$p_title=$_POST['p_title'];
$p_author=$_POST['p_author'];
$p_journal=$_POST['p_journal'];
$p_name=$_POST['p_name'];
$p_location=$_POST['p_location'];
$p_month=$_POST['p_month'];
$p_year=$_POST['p_year'];
$p_volume=$_POST['p_volume'];
$p_main=$_POST['p_main'];
$p_points=$_POST['p_points'];
$p_abstract=$_POST['p_abstract'];
$p_links=$_POST['p_links'];
$p_links_1=$_POST['p_links_1'];
$p_links_2=$_POST['p_links_2'];
$p_page=$_POST['p_page'];
$p_authorship=$_POST['p_authorship'];
$p_category=$_POST['p_category'];

$p_title=addslashes($p_title);
$p_author=addslashes($p_author);
$p_journal=addslashes($p_journal);
$p_name=addslashes($p_name);
$p_location=addslashes($p_location);
$p_month=addslashes($p_month);
$p_year=addslashes($p_year);
$p_volume=addslashes($p_volume);
$p_main=addslashes($p_main);
$p_points=addslashes($p_points);
$p_abstract=addslashes($p_abstract);
$p_links=addslashes($p_links);
$p_links_1=addslashes($p_links_1);
$p_links_2=addslashes($p_links_2);
$p_page=addslashes($p_page);

$new_file_name=$_POST['public_attach'];
$insert_count=0;
    $attach_condition1 = $_FILES['p_attachment']['name'];
/*********************Upload Condition One*********************/
if( $attach_condition1 !="")
{
$path_info = pathinfo($_FILES['p_attachment']['name']);
// remove escape characters from $_POST array
$fileSize = $_FILES['p_attachment']['size'];
$fileSize= $fileSize/1024;
if($fileSize<500)
{
if (!in_array(strtolower($path_info['extension']),array('pdf','jpeg','gif','jpg','png')))//array('jpeg','gif','jpg')
{
//  die ("Cannot Upload This Type of File:: Only Image Format");
$insert_count="1";
 $report='<div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="uil uil-user-check  me-2"></i><strong>Wrong!</strong> Please Upload  PDF,PNG,JPEG,JPG Formats...<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
}else{

// remove escape characters from $_POST array
$fileName = $_FILES['p_attachment']['name'];
$tmpName  = $_FILES['p_attachment']['tmp_name'];
$fileSize = $_FILES['p_attachment']['size'];
$fileType = $_FILES['p_attachment']['type'];

$fp      = fopen($tmpName, 'r');
$content = fread($fp, filesize($tmpName));
$content = addslashes($content);
fclose($fp);

if(!get_magic_quotes_gpc())
{
$fileName = addslashes($fileName);
}
//generate random number
$random_digit=rand(0000,9999);
$new_file_name=$random_digit.$fileName;
//echo "New_file_name".$new_file_name;
$path= "../files/publication_docs/".$new_file_name;

// ***********************************
//if(copy($HTTP_POST_FILES['p_picture']['tmp_name'], $path))(some timesthis code  works in some servers)
if(copy($_FILES['p_attachment']['tmp_name'], $path))//(some times this code works in some servers)
{ }
else
{
echo "Error";
}
}//else condition for jpeg document file



}else
{
$insert_count="1";
 $report='<div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="uil uil-user-check  me-2"></i><strong>Wrong!</strong>  File Size Must be less than 500 KB..<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
}
}
if($insert_count==0)
{
    $sql_update='UPDATE  staff_publication_tb SET
    p_title_name= "'.$p_title.'",
    p_author_name= "'.$p_author.'",
    p_journal= "'.$p_journal.'",
    p_journal_name= "'.$p_name.'",
    p_location= "'.$p_location.'",
    p_month= "'.$p_month.'",
    p_year= "'.$p_year.'",
    p_volume= "'.$p_volume.'",
    p_main= "'.$p_main.'",
    p_points= "'.$p_points.'",
    p_page= "'.$p_page.'",
    p_abstract= "'.$p_abstract.'",
    p_download_link= "'.$p_links.'",
    p_download_link_1= "'.$p_links_1.'",
    p_download_link_2= "'.$p_links_2.'",
    p_attachment="'.$new_file_name.'",
    p_category="'.$p_category.'",
    p_authorship="'.$p_authorship.'",
    updated_by= "'.$a_username.'",
    updated_ip= "'.$a_user_ip.'",
    updated_dt = "'.$a_user_dt.'"
    where id ="'.$edit_row_id.'" AND staff_id="'.$st_id.'" ';



$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_update);

if($result)
{
$report='<div class="alert alert-success alert-dismissible fade show" role="alert"><i class="uil uil-user-check  me-2"></i><strong>Success!</strong> Your details are updated... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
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
	<?PHP   echo $basic_style_details_array['basic']; ?>

	<script>


	</script>
  </head>

  <body data-layout="horizontal" data-topbar="dark" >

<!-- <body data-layout="horizontal"> -->

<!-- Begin page -->
<div id="layout-wrapper">

  <!--header start-->
  <?PHP     require('header.php'); ?>
  <!--header end-->
  <!--sidebar start-->
     <!--<?PHP    /* require('sidebar.php'); */?>-->
  <!--sidebar end-->
  <!--main content start-->
 <div class="hori-overlay"></div>
    <!-- ============================================================== -->
    <!-- Start right Content here -->
    <!-- ============================================================== -->
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
		     <?PHP   echo $breadcrumb_details ;	?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-12 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>
                  <div class="col-lg-12">
				  <section class="card">
                      <div class="card-body">

					  <?PHP   if($edit_row_id=='')
					  { ?>
					<form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" enctype="multipart/form-data">

	 <div class="col-sm-12 mt-3 ">

                                          <div class="col-sm-6 row">

										  <div class="col-sm-6 mb-3">

										   <input class="form-control " id="search" name="search" type="text" autocomplete="off" value="<?PHP  echo $_REQUEST['search']; ?>" onKeyUp="dodacheckalphanum(this)"  />
										   </div>
										   <div class="col-sm-4 " style="padding-left:0px;" >

										   <button class="btn btn-lg btn-info icon-search mb-3"   title="Search" id="searchbtn" name="searchbtn"  value="Search" ><i class="uil uil-search  me-2"></i>Search
										 </button>
										   </div>
                                          </div>

										   <div  class="col-sm-6">
										   <ul class="float-sm-end">
										   <?PHP 



										if (ctype_alnum(str_replace(' ','',$_REQUEST['search'])) || ctype_alnum(str_replace(',','',$_REQUEST['search'])) || ctype_alnum(str_replace('-','',$_REQUEST['search'])) || ctype_alnum(str_replace('.','',$_REQUEST['search'])))
										{

										   $search_string=" AND ( p_title_name LIKE '%".addslashes($_REQUEST['search'])."%' OR p_author_name LIKE '%".addslashes($_REQUEST['search'])."%' OR p_journal LIKE '%".addslashes($_REQUEST['search'])."%' OR p_journal_name LIKE '%".addslashes($_REQUEST['search'])."%' OR p_location LIKE '%".addslashes($_REQUEST['search'])."%' OR p_year LIKE '%".addslashes($_REQUEST['search'])."%' OR p_abstract LIKE '%".addslashes($_REQUEST['search'])."%' ) ";


 $news_link_details="search=".addslashes($_REQUEST['search'])."&";
										}
										$search_string.=' AND staff_id="'.$st_id.'" ';

										 $sql_section_region='SELECT * FROM staff_publication_tb  where  del =1  '.$search_string.' ';
									//	 echo $sql_section_region;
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
							 <!-- sample modal content -->
                                        <div id="myModal2" class="modal fade" tabindex="-1" role="dialog"
                                            aria-labelledby="myModalLabel" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="myModalLabel">Confirm</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"
                                                            aria-label="Close">

                                                        </button>
                                                    </div>
                                                    <div class="modal-body">
                                      <h5 class="font-size-16">

                                              Are you sure to delete...

                                          </h5>

                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-light"
                                                            data-bs-dismiss="modal">Close</button>
                                                        <button type="button" class="btn btn-primary " type="submit" value="Confirm" name="delete" >Confirm changes</button>
                                                    </div>

                                                </div><!-- /.modal-content -->
                                            </div><!-- /.modal-dialog -->
                                        </div><!-- /.modal -->
        <div class=" col-sm-12 table-responsive mt-3">
                           

                          <table class="table table-hover" id="sample_1">
                            <thead>
                              <tr>
                                <th>Journal / Conference </th>
															  <th>Name of Publication </th>
								  							<th>Title of the Paper </th>
									  						<th>Year </th>
                                <th></th>

                              </tr>
                            </thead>
                            <tbody>
		<?PHP 



		$sql='SELECT * FROM  staff_publication_tb WHERE del=1 '.$search_string.' ORDER BY p_year DESC, p_month DESC LIMIT '.$start.','.$limit;
		$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
 $row_count= mysqli_num_rows($result);
 if($row_count>0){
		while(($row=mysqli_fetch_array($result))!=false)
	   {
			$p_id = $row['id'];
			$rc_p_journal=$row['p_journal'];
			$rc_p_journal_name=$row['p_journal_name'];
			$rc_p_title_name=$row['p_title_name'];
			$rc_p_year=$row['p_year'];

			$rc_p_journal=stripslashes($rc_p_journal);
			$rc_p_journal_name=stripslashes($rc_p_journal_name);
			$rc_p_title_name=stripslashes($rc_p_title_name);
			$rc_p_year=stripslashes($rc_p_year);

                    echo '<tr class="odd gradeX" >
                                <td >'.$rc_p_journal.'</td>
								 <td >'.($rc_p_journal_name).'</td>
								  <td >'.$rc_p_title_name.'</td>
								   <td >'.$rc_p_year.'</td>
                                <td nowrap>

								<button class="btn btn-sm btn-info"   title="Edit" id="inline_save_'.$counter.'" name="update['.$counter.']"  value="'.$p_id.'" ><i class="uil uil-edit"></i></button>

								<a class="btn btn-sm btn-danger padding_8" title="Trash" id="inline_delete_'.$counter.'" data-bs-toggle="modal" data-bs-target="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$p_id.'\'"><i class="uil uil-trash " ></i></a>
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
</div>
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


$c_type_array=array( "National Journal", "International Journal", "National Conference", "International Conference", "National Seminar", "International Seminar", "National Workshop", "International Workshop", "National Symposium", "International Symposium", "Book", "Patency", "Copyright", "Other" );

					  if($edit_row_id!='')
					  {



	 $sql='SELECT * FROM  staff_publication_tb WHERE del=1 and id="'.$edit_row_id.'" ';
	 $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
	 $rows=mysqli_fetch_array($result);
$p_id = $rows['id'];
$p_title=$rows['p_title_name'];
$p_author=$rows['p_author_name'];
$p_journal=$rows['p_journal'];
$p_name=$rows['p_journal_name'];
$p_location=$rows['p_location'];
$p_month=$rows['p_month'];
$p_year=$rows['p_year'];
$p_volume=$rows['p_volume'];
$p_main=$rows['p_main'];
$p_points=$rows['p_points'];
$p_abstract=$rows['p_abstract'];
$p_links=$rows['p_download_link'];
$p_links_1=$rows['p_download_link_1'];
$p_links_2=$rows['p_download_link_2'];
$p_page=$rows['p_page'];
$p_attachment=$rows['p_attachment'];

$p_category=$rows['p_category'];
$p_authorship=$rows['p_authorship'];

$p_title=stripslashes($p_title);
$p_author=stripslashes($p_author);
$p_journal=stripslashes($p_journal);
$p_name=stripslashes($p_name);
$p_location=stripslashes($p_location);
$p_month=stripslashes($p_month);
$p_year=stripslashes($p_year);
$p_volume=stripslashes($p_volume);
$p_main=stripslashes($p_main);
$p_points=stripslashes($p_points);
$p_abstract=stripslashes($p_abstract);
$p_links=stripslashes($p_links);
$p_links_1=stripslashes($p_links_1);
$p_links_2=stripslashes($p_links_2);
$p_page=stripslashes($p_page);

$attachment_link='';

if($p_attachment!='')
{
   $attachment_link='<a href="../files/publication_docs/'.$p_attachment.'" target="new">view</a>'; 
}

$afi_check="";

if($p_main==1)
{
   $afi_check='checked'; 
}




					}
					$c_type_details='<select name="p_journal" id="p_journal" class="form-select" onchange="call_publication_type()" required>
							<option value="">--Select--</option>';
					for($x=0;$x<sizeof($c_type_array);$x++)
					{
					if($c_type_array[$x]==$p_journal)
					 $c_type_details.='<option value="'.$c_type_array[$x].'" selected="selected" >'.$c_type_array[$x].'</option>';
					 else
					  $c_type_details.='<option value="'.$c_type_array[$x].'" >'.$c_type_array[$x].'</option>';
					}
					 $c_type_details.='</select>';

					  ?>

				   <div class="form">

								 <div class="form-group mt-3  mb-3">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.$_REQUEST['page'].'&search='.$_REQUEST['search'] ?>" ><button class="btn btn-primary btn-lg btn-block  w-lg"  type="button" value="Back"><i class="uil uil-arrow-circle-left  me-2"></i> Back</button></a>
																				<input name="page" type="hidden" value="<?PHP echo $_REQUEST['page']; ?>" />
																				<input name="search" type="hidden" value="<?PHP echo $_REQUEST['search']; ?>" />
																		</div>
                                  </div>


                      <div class="row">
                      <section class="card">

                          <div class="card-body bio-graph-info">

						  <div class="form">
          <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

						<div class="form-group col-sm-4 mt-3  ">
						<label for="p_journal" class="control-label col-sm-12">Journal / Conference <span class="text-danger" >*</span></label>
						<div class="col-sm-12">
						   <?PHP echo $c_type_details ?>
						</div>
						</div>

						<div class="form-group  col-sm-4 mt-3  ">
						<label for="p_name" class="control-label col-sm-12">Name of Publication  <span class="text-danger" >*</span></label>
						<div class="col-sm-12">
						<input name="p_name" type="text" class="form-control" required id="p_name"  maxlength="255" value="<?PHP    echo htmlentities($p_name, ENT_QUOTES) ?>" />
						</div>
						</div>

						<div class="form-group  col-sm-4 mt-3  ">
						<label for="p_title" class="control-label col-sm-12">Title of the Paper  <span class="text-danger" >*</span></label>
						<div class="col-sm-12">
						<input name="p_title" type="text" class="form-control" required id="p_title"  maxlength="500" value="<?PHP    echo htmlentities($p_title, ENT_QUOTES) ?>" />
						</div>
						</div>



						<div class="form-group  col-sm-4 mt-3  ">
						<label for="p_author" class="control-label col-sm-12">Author's Name  <span class="text-danger" >*</span></label>
						<div class="col-sm-12">
						<input name="p_author" type="text" class="form-control" required id="p_author"  maxlength="500" value="<?PHP    echo htmlentities($p_author, ENT_QUOTES) ?>" />
						</div>
						<div class="col-sm-12">
						  (Author's name separate multiple authors by comma)
						</div>
						</div>


						<div class="form-group  col-sm-4 mt-3  ">
						<label for="p_location" class="control-label col-sm-12">Location  </label>
						<div class="col-sm-12">  <input name="p_location" type="text" class="form-control" id="p_location"  maxlength="150" value="<?PHP    echo htmlentities($p_location, ENT_QUOTES) ?>" /></div>
						</div>


						<div class="form-group  col-sm-4 mt-3  ">
						<label for="p_month" class="control-label col-sm-12">Month &amp; Year <span class="text-danger">*</span> </label>
						<div class="col-sm-12">
						  <div class="input-group m-bot15">
						    <select name="p_month" id="p_month" required class="form-select" style="width:70px;">
						        <option value="">M</option>
										<?PHP
										 	$month_array=array( "1" => "Jan", "2" => "Feb", "3" => "Mar", "4" => "Apr", "5" => "May", "6" => "Jun", "7" => "Jul", "8" => "Aug", "9" => "Sep", "10" => "Oct", "11" => "Nov", "12" => "Dec" );
											foreach($month_array as $mid => $mname)
											{
												if($mid==$p_month)
												echo '<option value="'.$mid.'" selected>'.$mname.'</option>';
												else
												echo '<option value="'.$mid.'">'.$mname.'</option>';
											}
										?>
						      </select>
						       <span class="input-group-addon">-</span>
						       <input name="p_year" type="text" required class="form-control" id="p_year"   maxlength="4" onkeyup="validateincome(this)"  style="width:80px;" placeholder="YYYY" value="<?PHP    echo htmlentities($p_year, ENT_QUOTES) ?>"/>
						   </div>
						</div>

						</div>
						<div class="form-group  col-sm-4 mt-3  volume_span">
						<label for="department_short_name" class="control-label col-sm-12">Volume &amp; Page No. </label>
						<div class="col-sm-12">
						<div class="input-group m-bot15">
						  <input name="p_volume" type="text" class="form-control" id="p_volume" style="width:70px;" maxlength="10" value="<?PHP    echo htmlentities($p_volume, ENT_QUOTES) ?>"/>
						   <span class="input-group-addon"> & </span>
						      <input name="p_page" type="text" class="form-control" id="p_page" style="width:80px;" maxlength="70" value="<?PHP    echo htmlentities($p_page, ENT_QUOTES) ?>"/>
						</div>
						</div>
						<label class="control-label  col-sm-4 col-sm-2" style="text-align: right;">Points</label>
<div>
<input name="p_points" type="text" class="form-control" id="p_points" style="width:70px;" maxlength="10" value="<?PHP    echo htmlentities($p_points, ENT_QUOTES) ?>"/>
</div>
</div>


                        <div class="form-group  col-sm-4 mt-3  " >
                        <label for="p_category" class="control-label col-sm-12">Category <span class="text-danger"></span> </label>
                        <div class="col-sm-12"><select name="p_category" rows="5" class="form-select" id="p_category" >
                           <option value="">--Select Category--</option>
                           <?PHP
                            $category_arr=array("1"=>"I","2"=>"II","3"=>"III");
                            	foreach($category_arr as $cid => $cname)
											{
												if($cid==$p_category)
												echo '<option value="'.$cid.'" selected>'.$cname.'</option>';
												else
												echo '<option value="'.$cid.'">'.$cname.'</option>';
											}
                           ?>
                                <!--<option value="1">I</option>-->
                                <!--<option value="2">II</option>-->
                                <!--<option value="3">III</option> -->
                        </select></div>
                        </div>
                        <div class="form-group  col-sm-4 mt-3  " >
                        <label for="p_authorship" class="control-label col-sm-12">Authorship <span class="text-danger"></span> </label>
                        <div class="col-sm-12"><select name="p_authorship" rows="5" class="form-select" id="p_authorship" >
                           <option value="">--Select--</option>
                           <?PHP
                            $category_arr=array("1"=>"1st","2"=>"2nd","3"=>"3rd","4"=>"4th","5"=>"5th","6"=>"6th","7"=>"7th");
                            	foreach($category_arr as $cid => $cname)
											{
												if($cid==$p_authorship)
												echo '<option value="'.$cid.'" selected>'.$cname.'</option>';
												else
												echo '<option value="'.$cid.'">'.$cname.'</option>';
											}
                           ?>
                                <!--<option value="1">I</option>-->
                                <!--<option value="2">II</option>-->
                                <!--<option value="3">III</option> -->
                        </select></div>
                        </div>


						<div class="form-group  col-sm-4 mt-3  " >
						<label for="p_abstract" class="control-label col-sm-12">Abstract <span class="text-danger">*</span> </label>
						<div class="col-sm-12"><textarea name="p_abstract" rows="5" class="form-control" id="p_abstract" required><?PHP    echo htmlentities($p_abstract, ENT_QUOTES) ?></textarea></div>
						</div>
						<div class="form-group  col-sm-4 mt-3  " >
                            <label for="p_attachment" class="control-label col-sm-12">Attachment  </label>
                                <div class="col-sm-12"><input type="file" name="p_attachment" class="form-control" id="p_attachment" accept=".pdf,.png,.jpg,.jpeg" >
                                <span>Only supports pdf,image formats(max size 500 kb)</span>
                                </div>
                                <div class="col-sm-12"><?PHP echo $attachment_link;?>
                                <input type="hidden" name="public_attach" value="<?PHP echo $p_attachment;?>">
                                </div>
                        </div>
						<div class="form-group  col-sm-4 mt-3  ">
						<label for="p_links" class="control-label col-sm-12">Web Link 1  </label>
						<div class="col-sm-12"> <input name="p_links" type="text" class="form-control" id="p_links"  maxlength="1024" value="<?PHP    echo htmlentities($p_links, ENT_QUOTES) ?>"/>
						</div>
						</div>
						<div class="form-group  col-sm-4 mt-3  ">
						<label for="p_links_1" class="control-label col-sm-12">Web Link 2  </label>
						<div class="col-sm-12"> <input name="p_links_1" type="text" class="form-control" id="p_links_1"  maxlength="1024" value="<?PHP    echo htmlentities($p_links_1, ENT_QUOTES) ?>"/>
						</div>
						</div>
						<div class="form-group  col-sm-4 mt-3  ">
						<label for="p_links_1" class="control-label col-sm-12">Web Link 3  </label>
						<div class="col-sm-12"> <input name="p_links_2" type="text" class="form-control" id="p_links_2"  maxlength="1024" value="<?PHP    echo htmlentities($p_links_2, ENT_QUOTES) ?>"/>
						</div>
						</div>
						
						<div class="form-group  col-sm-4 mt-3  ">
                        <label for="p_main" class="control-label col-sm-12">Affidavit</label>
                        <div class="col-sm-12"> <input class="form-check-input" name="p_main" type="checkbox"  id="p_main" value="1" <?PHP echo $afi_check;?> /></div>
                        <div class="col-sm-12" style="color:red">Note:Click the checkbox only for Last three years publications
                        </div>
                        </div>
                        						




                   		   <div class="form-group mt-3 ">
                                          <div class="col-sm-offset-2 col-sm-10">
										  <input type="hidden" name="edit_row_id" value="<?PHP   echo $edit_row_id ?>" />
                                              <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Save">  <i class="uil uil-database  me-2"></i> Update  </button>
																							
                                          </div>
                                      </div>

                                  </form>
                              </div>
                          </div>
                      </section>
					  </div>





									  <div class="form-group mt-3 mb-3 ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.$_REQUEST['page'].'&search='.$_REQUEST['search'] ?>" ><button class="btn btn-primary btn-lg btn-block  w-lg"  type="button" value="Back"><i class="uil uil-arrow-circle-left  me-2"></i> Back</button></a></div>
                                  </div>


                              </div>
							   <?PHP   } echo $report ?>
						</div>
                  </section>
                  </div>
                </aside>


             	<!-- last div container-->	 
	
		 </div>
      </div>
      </div>
      <!--main content end-->
  </div>
  
  
  
  
  
            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            <script>document.write(new Date().getFullYear())</script> &copy; <?PHP  echo ADMIN_TITLE ?>.
                        </div>
                   
                    </div>
                </div>
            </footer>
        </div>
        <!-- end main content-->

    </div>
    <!-- END layout-wrapper -->
    <?PHP     echo $basic_theme_details_array['theme']; ?>
<span id="update_script">  </span>

   <?PHP   echo $basic_js_details_array['basic'];

	 if($edit_row_id){ ?>
	 <script>
	 /******************Publication**********************/
	 function call_publication_type()
	 {
	 var p_journal=document.getElementById('p_journal').value;
	 if(p_journal=='National Journal' || p_journal=='International Journal' || p_journal=='Book' || p_journal=='Patency' || p_journal=='Copyright')
	 {
	 $('.volume_span').css("display","block");
	 }
	 else
	 {
	 $('.volume_span').css("display","none");
	 }
	 }
	 $(document).ready(function() { call_publication_type() });
	 </script>
	 <?PHP } ?>



  </body>
</html>
