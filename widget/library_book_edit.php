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
$sql_query='UPDATE book_tb SET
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
$course_type=$_POST['course_type'];
$resource_type=$_POST['resource_type'];
$accession_no=$_POST['accession_no'];
$resource_name=$_POST['resource_name'];
$convert_title=$_POST['convert_title'];
$convert_name=$_POST['convert_name'];
$call_number=$_POST['call_number'];
$copy_no=$_POST['copy_no'];
$resource_department=$_POST['resource_department'];
$author_name=$_POST['author_name'];
$publisher_name=$_POST['publisher_name'];

$resource_subname=$_POST['resource_subname'];
$resource_subject=$_POST['resource_subject'];
$isbn_number=$_POST['isbn_number'];
$issn_month=$_POST['issn_month'];
$resource_edition=$_POST['resource_edition'];
$revised_edition=$_POST['revised_edition'];
$publish_year=$_POST['publish_year'];
$publish_volume=$_POST['publish_volume'];
$shelf_no=$_POST['shelf_no'];
$rack_no=$_POST['rack_no'];
$page_no=$_POST['page_no'];
$resource_price=$_POST['resource_price'];
$resource_source=$_POST['resource_source'];
$resource_remarks=$_POST['resource_remarks'];
$disc_no=$_POST['disc_no'];
$bill_no=$_POST['bill_no'];
$bill_date=$_POST['bill_date'];
$resource_supplier=$_POST['resource_supplier'];
$is_damage=$_POST['is_damage'];


$resource_department1=implode(',',$resource_department);
$course_type=addslashes($course_type);
$resource_type=addslashes($resource_type);
$accession_no=addslashes($accession_no);
$resource_name=addslashes($resource_name);
$convert_title=addslashes($convert_title);
$convert_name=addslashes($convert_name);
$call_number=addslashes($call_number);
$copy_no=addslashes($copy_no);
$resource_department1=addslashes($resource_department1);
$author_name=addslashes($author_name);
$publisher_name=addslashes($publisher_name);
$no_of_book=addslashes($no_of_book);
$transfer_to=addslashes($transfer_to);
$rack_self=addslashes($rack_self);

$resource_subname=addslashes($resource_subname);
$resource_subject=addslashes($resource_subject);
$isbn_number=addslashes($isbn_number);
$resource_edition=addslashes($resource_edition);
$revised_edition=addslashes($revised_edition);
$publish_year=addslashes($publish_year);
$publish_volume=addslashes($publish_volume);
$shelf_no=addslashes($shelf_no);
$rack_no=addslashes($rack_no);
$page_no=addslashes($page_no);
$resource_price=addslashes($resource_price);
$resource_source=addslashes($resource_source);
$resource_remarks=addslashes($resource_remarks);
$disc_no=addslashes($disc_no);
$bill_no=addslashes($bill_no);
$resource_supplier=addslashes($resource_supplier);
$is_damage=addslashes($is_damage);

if($bill_date)
$bill_date=date('Y-m-d',strtotime($bill_date));
else
$bill_date='';

$reference_copy=$_POST['reference_copy'];

$ebook_attachment="";
if($resource_type==1)
{
    $ebook_file=$_FILES['ebook'];
    // print_r($ebook_file);
    // exit;
    $attach_condition1 = $_FILES['ebook']['name'];
    /*********************Upload Condition One*********************/
    if( $attach_condition1 != "")
    {
        $path_info = pathinfo($_FILES['ebook']['name']);
        
            
                $fileName = $_FILES['ebook']['name'];
                
                $random_digit=date('dmyHis').rand('1000','9999').'.';
                $new_file_name=$random_digit.strtolower($path_info['extension']);
                $path= "files/library_ebook/".$new_file_name;
                
                if(strtolower($path_info['extension'])=='pdf')
                {
                    if(copy($_FILES['ebook']['tmp_name'], $path))
                    { 
                        $ebook_attachment =$new_file_name;	
                    
                    }
                }
                
               
                
    }
    else
    {
       $ebook_attachment =$_POST['ebook_attachment']; 
    }
}


$sql_update='UPDATE book_tb SET
course_type= "'.$course_type.'",
resource_type= "'.$resource_type.'",
resource_name= "'.$resource_name.'",
convert_title= "'.$convert_title.'",
convert_name= "'.$convert_name.'",
call_number= "'.$call_number.'",
copy_no= "'.$copy_no.'",
resource_department= "'.$resource_department1.'",
author_name= "'.$author_name.'",
publisher_name= "'.$publisher_name.'",
resource_subname= "'.$resource_subname.'",
resource_subject= "'.$resource_subject.'",
isbn_no= "'.$isbn_number.'",
issn_month= "'.$issn_month.'",
edition= "'.$resource_edition.'",
redition= "'.$revised_edition.'",
year= "'.$publish_year.'",
volume= "'.$publish_volume.'",
shelf_no= "'.$shelf_no.'",
rack_no= "'.$rack_no.'",
page_no= "'.$page_no.'",
price= "'.$resource_price.'",
source= "'.$resource_source.'",
remarks= "'.$resource_remarks.'",
disc= "'.$disc_no.'",
billno= "'.$bill_no.'",
billdate= "'.$bill_date.'",
supplier_code= "'.$resource_supplier.'",
is_damage= "'.$is_damage.'",
updated_dt= "'.$a_user_dt.'",
updated_ip= "'.$a_user_ip.'",
updated_by= "'.$a_username.'",
ebook_attachment="'.$ebook_attachment.'",
reference_copy="'.$reference_copy.'"
where
 id ="'.$edit_row_id.'"';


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
}else if($_POST['addbooks']=="Add Book")
{
$copy_book_id=$_POST['copy_book_id'];
$new_accession_no=$_POST['new_accession_no'];
$new_copy_no=$_POST['new_copy_no'];
$edit_row_id=$_POST['edit_row_id'];
if($copy_book_id && sizeof($new_accession_no)>0)
{
for($i=0;$i<sizeof($new_accession_no);$i++)
{
$accno=addslashes(trim($new_accession_no[$i]));
$acpyno=addslashes(trim($new_copy_no[$i]));
if($accno)
{
$sql_query = "INSERT INTO book_tb(course_type, resource_type, accession_no, resource_code, resource_name, resource_subname, convert_title, convert_name, call_number, copy_no, resource_subject, resource_department, author_name, publisher_name, isbn_no, issn_month,edition, redition, year, volume, shelf_no, rack_no, page_no, price, status, position, source, remarks, disc, billno, billdate, supplier_code, no_of_book, transfer_to, rack_self, created_dt, created_ip, created_by) SELECT course_type, resource_type, '$accno', resource_code, resource_name, resource_subname, convert_title, convert_name, call_number, '$acpyno', resource_subject, resource_department, author_name, publisher_name, isbn_no,issn_month, edition, redition, year, volume, shelf_no, rack_no, page_no, price, status, position, source, remarks, disc, billno, billdate, supplier_code, no_of_book, transfer_to, rack_self, '$a_user_dt', '$a_user_ip', '$a_username' FROM book_tb WHERE id='$copy_book_id' ";

$resultinsert=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}
}
}

if($resultinsert)
{
$report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Resource added...</div>';
///////////////Update Log////////////////=
$log_object=array($url_ref,'Add','Successful',$copy_book_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down'].$basic_style_details_array['date_picker']; ?>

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

					  <?PHP 
						$ref_search_name=$_REQUEST['search'];
						$ref_search_by=$_REQUEST['search_by'];
						$ref_search_type=$_REQUEST['search_type'];
						$ref_search_department=$_REQUEST['search_department'];
						$ref_page=$_REQUEST['page'];
						$news_link_details='search='.urlencode($ref_search_name).'&search_by='.urlencode($ref_search_by).'&search_type='.urlencode($ref_search_type).'&search_department='.urlencode($ref_search_department).'&';
						$hd_input_details='
						<input type="hidden" name="search" value="'.$ref_search_name.'" />
						<input type="hidden" name="search_by" value="'.$ref_search_by.'" />
						<input type="hidden" name="search_type" value="'.$ref_search_type.'" />
						<input type="hidden" name="search_department" value="'.$ref_search_department.'" />
						<input type="hidden" name="page" value="'.$ref_page.'" />
						';


						   if($edit_row_id=='')
					  { ?>
					<form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >


							 <div class="form-group ">

                                          <div class="col-sm-12">

										  <div class="col-sm-2">


										   <input class="form-control " id="search" name="search" type="text" autocomplete="off" value="<?PHP echo $ref_search_name; ?>" onKeyUp="dodacheckalphanum(this)"  />
										   </div><div class="col-sm-2">
											 <select name="search_by"  class="form-control" id="search_by"  >
						 					 <option value="" >--All--</option>

						 	  <option value="resource_name" <?PHP if($ref_search_by=='resource_name') echo 'selected'; ?> >Title</option>
						 	  <option value="accession_no" <?PHP if($ref_search_by=='accession_no') echo 'selected'; ?> >Accession No.</option>
						 	  <option value="convert_name" <?PHP if($ref_search_by=='convert_name') echo 'selected'; ?> >Convert Title</option>
						 	  <option value="call_number" <?PHP if($ref_search_by=='call_number') echo 'selected'; ?> >Call Number</option>
						 	  <option value="author_name" <?PHP if($ref_search_by=='author_name') echo 'selected'; ?> >Author</option>
						 	  <option value="publisher_name" <?PHP if($ref_search_by=='publisher_name') echo 'selected'; ?> >Publisher</option>

						       </select>
</div>
<div class="col-sm-2">
	<select name="search_type" class="form-control" id="search_type" >
	<option value="" >--All Resource--</option>
			  <?PHP
				$resource_type_array=array();
			    $sql_section='SELECT * FROM  book_category_tb WHERE category="Resource"  AND del=1 ORDER BY category_order ASC';
				$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
				while(($row_section=mysqli_fetch_array($result_section))!=false)
				{
						$s_id=$row_section['id'];
						$category_name=$row_section['category_name'];
						$category_name=stripslashes($category_name);
						if($ref_search_type==$s_id)
						echo "<option value='$s_id' selected>$category_name</option>";
						else
						echo "<option value='$s_id'>$category_name</option>";
						$resource_type_array[$s_id]=stripslashes($category_name);
				}
			  ?>

			  </select>
			</div>
			<div class="col-sm-2">
				<select name="search_department"  class="form-control" id="search_department" >
				<option value="" >--All Department--</option>
						  <?PHP
							$resource_department_array=array();
						    $sql_section='SELECT * FROM  book_category_tb WHERE category="Department"  AND del=1 ORDER BY category_order ASC';
							$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
							while(($row_section=mysqli_fetch_array($result_section))!=false)
							{
									$s_id=$row_section['id'];
									$category_name=$row_section['category_name'];
									$category_name=stripslashes($category_name);
									if($ref_search_department==$s_id)
									echo "<option value='$s_id' selected>$category_name</option>";
									else
									echo "<option value='$s_id'>$category_name</option>";
									$resource_department_array[$s_id]=stripslashes($category_name);
							}


						  ?>

						  </select>
						</div>
										   <div class="col-sm-2" style="padding-left:0px;">

										   <button class="btn btn-sm btn-info icon-search"   title="Search" id="searchbtn" name="searchbtn"  value="Search" >
										 </button>
										   </div>
                                          </div>

										   <div  class="col-sm-12">
										   <ul class="pagination pagination-sm pull-right">
										   <?PHP

											 $search_name=addslashes($ref_search_name);
											 $search_by=addslashes($ref_search_by);
											 $search_type=addslashes($ref_search_type);
											 $search_department=addslashes($ref_search_department);
											 $search_string_ref='';
											 if($search_name!='')
											 {
											 if($search_by!='')
											 {
											 $search_string_ref="AND $search_by LIKE '%$search_name%' ";
											 }
											 else
											 {
											 $search_string_ref="AND (course_type LIKE '%$search_name%' OR resource_name LIKE '%$search_name%' OR accession_no LIKE '%$search_name%' OR convert_name LIKE '%$search_name%' OR call_number LIKE '%$search_name%' OR author_name LIKE '%$search_name%' OR publisher_name LIKE '%$search_name%' ) ";
											 }
											 $search_label='  "<strong>'.$search_name.'</strong>" & ';
											 }

											 if($search_type!='')
											 {
											 $search_string_ref.=" AND resource_type='$search_type' ";
											 $search_label.=' Resource = "<strong>'.$resource_type_array[$search_type].'</strong>" & ';
											 }
											 if($search_department!='')
											 {
											 $search_string_ref.=" AND (resource_department='$search_department'
											 OR resource_department LIKE '$search_department%,'
											 OR resource_department LIKE ',%$search_department'
											 OR resource_department LIKE ',%$search_department%,') ";
											 $search_label.=' Department = "<strong>'.$resource_department_array[$search_department].'</strong>" & ';
											 }


										 $sql_section_region='SELECT * FROM book_tb  where  del =1  '.$search_string_ref.' ';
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

                                <th>Resource </th>
								 <th>Status </th>
								  <th>Accession </th>
								  <th>Title </th>
								 <th></th>
                              </tr>
                            </thead>
                            <tbody>
		<?PHP 



		$sql='SELECT * FROM  book_tb WHERE del=1 '.$search_string_ref.' ORDER BY resource_name ASC LIMIT '.$start.','.$limit;
		$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
 $row_count= mysqli_num_rows($result);
 	$counter = 0;

 if($row_count>0){
		while(($rows=mysqli_fetch_array($result))!=false)
	   {
			$p_id = $rows['id'];
$lib_resource_type= $rows['resource_type'];
$lib_accession_no= $rows['accession_no'];
$lib_resource_name= $rows['resource_name'];

$lib_resource_type=stripslashes($lib_resource_type);
$lib_accession_no=stripslashes($lib_accession_no);
$lib_resource_name=stripslashes($lib_resource_name);

$bookstatus='Library';
$sql_lib="SELECT B.category_name FROM  book_transfer AS A INNER JOIN book_category_tb AS B ON A.transfer_to=B.id WHERE A.accession_no='$lib_accession_no' AND (A.receive_date='0000-00-00' OR A.receive_date='') AND A.del=1 AND B.del=1";
$result_lib=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_lib);
if(mysqli_num_rows($result_lib)>0)
{
$row_lib=mysqli_fetch_array($result_lib);
$bookstatus=$row_lib[0];
}
else
{
$sql_lib="SELECT * FROM  library_transaction_tb WHERE book_id='$lib_accession_no' AND (check_in_date='0000-00-00' OR check_in_date='') AND del=1";
$result_lib=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_lib);
$number_of_books=mysqli_num_rows($result_lib);
if($number_of_books==1)
$bookstatus='Issued';
}

                  echo '<tr class="odd gradeX" >
                                <td >'.$resource_type_array[$lib_resource_type].'</td>
								 <td >'.$bookstatus.'</td>
								  <td >'.$lib_accession_no.'</td>
								   <td >'.$lib_resource_name.'</td>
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




$resource_type_array=array();
		    $sql_section='SELECT * FROM  book_category_tb WHERE category="Resource"  AND del=1 ORDER BY category_order ASC';
			$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
			while(($row_section=mysqli_fetch_array($result_section))!=false)
			{
					$s_id=$row_section['id'];
					$category_name=$row_section['category_name'];
					$category_name=stripslashes($category_name);
					$resource_type_array[$s_id]=stripslashes($category_name);
			}
		    $resource_source_array=array();
		    $resource_subject_array=array();
		    $resource_supplier_array=array();
			$resource_department_array=array();
			$convert_title_array=array('ta'=>'Tamil','ur'=>'Urdu','ar'=>'Arabic','hi'=>'Hindi');
		    $sql_section='SELECT * FROM  book_category_tb WHERE category="Department"  AND del=1 ORDER BY category_order ASC';
			$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
			while(($row_section=mysqli_fetch_array($result_section))!=false)
			{
					$s_id=$row_section['id'];
					$category_name=$row_section['category_name'];
					$category_name=stripslashes($category_name);
					$resource_department_array[$s_id]=stripslashes($category_name);
			}

			 $sql_section='SELECT * FROM  book_category_tb WHERE category="Source"  AND del=1 ORDER BY category_order ASC';
			$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
			while(($row_section=mysqli_fetch_array($result_section))!=false)
			{
					$s_id=$row_section['id'];
					$category_name=$row_section['category_name'];
					$category_name=stripslashes($category_name);
					$resource_source_array[$s_id]=stripslashes($category_name);
			}

			$sql_section='SELECT * FROM  book_category_tb WHERE category="Subject"  AND del=1 ORDER BY category_order ASC';
			$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
			while(($row_section=mysqli_fetch_array($result_section))!=false)
			{
					$s_id=$row_section['id'];
					$category_name=$row_section['category_name'];
					$category_name=stripslashes($category_name);
					$resource_subject_array[$s_id]=stripslashes($category_name);
			}

			$sql_section='SELECT * FROM  book_supplier WHERE del=1 ORDER BY supplier_name ASC';
			$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
			while(($row_section=mysqli_fetch_array($result_section))!=false)
			{
					$s_id=$row_section['id'];
					$supplier_name=$row_section['supplier_name'];
					$supplier_address=$row_section['address'];
					$supplier_name=stripslashes($supplier_name);
					$resource_supplier_array[$s_id]=stripslashes($supplier_name);
			}


	 $sql='SELECT * FROM  book_tb WHERE del=1 and id="'.$edit_row_id.'" ';
	 $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
	 $rows=mysqli_fetch_array($result);
$p_id = $rows['id'];
$lib_course_type= $rows['course_type'];
$lib_resource_type= $rows['resource_type'];
$lib_accession_no= $rows['accession_no'];
$lib_resource_name= $rows['resource_name'];
$lib_convert_title= $rows['convert_title'];
$lib_convert_name= $rows['convert_name'];
$lib_call_number= $rows['call_number'];
$lib_copy_no= $rows['copy_no'];
$lib_resource_department= $rows['resource_department'];
$lib_author_name= $rows['author_name'];
$lib_publisher_name= $rows['publisher_name'];
$lib_no_of_book= $rows['no_of_book'];
$lib_transfer_to= $rows['transfer_to'];
$lib_rack_self= $rows['rack_self'];

$lib_resource_subname= $rows['resource_subname'];
$lib_resource_subject= $rows['resource_subject'];
$lib_isbn_no= $rows['isbn_no'];
$lib_issn_month= $rows['issn_month'];

$lib_edition= $rows['edition'];
$lib_redition= $rows['redition'];
$lib_year= $rows['year'];
$lib_volume= $rows['volume'];
$lib_shelf_no= $rows['shelf_no'];
$lib_rack_no= $rows['rack_no'];
$lib_page_no= $rows['page_no'];
$lib_price= $rows['price'];
$lib_source= $rows['source'];
$lib_remarks= $rows['remarks'];
$lib_disc= $rows['disc'];
$lib_billno= $rows['billno'];
$lib_billdate= $rows['billdate'];
$lib_supplier_code= $rows['supplier_code'];
$lib_is_damage=$rows['is_damage'];

$lib_ebook_attachment=$rows['ebook_attachment'];

$lib_reference_copy=$rows['reference_copy'];

$lib_course_type=stripslashes($lib_course_type);
$lib_resource_type=stripslashes($lib_resource_type);
$lib_accession_no=stripslashes($lib_accession_no);
$lib_resource_name=stripslashes($lib_resource_name);
$lib_convert_title=stripslashes($lib_convert_title);
$lib_convert_name=stripslashes($lib_convert_name);
$lib_call_number=stripslashes($lib_call_number);
$lib_copy_no=stripslashes($lib_copy_no);
$lib_resource_department=stripslashes($lib_resource_department);
$lib_author_name=stripslashes($lib_author_name);
$lib_publisher_name=stripslashes($lib_publisher_name);
$lib_no_of_book=stripslashes($lib_no_of_book);
$lib_transfer_to=stripslashes($lib_transfer_to);
$lib_rack_self=stripslashes($lib_rack_self);



$lib_resource_subname= stripslashes($lib_resource_subname);
$lib_resource_subject= stripslashes($lib_resource_subject);
$lib_isbn_no= stripslashes($lib_isbn_no);
$lib_issn_month= stripslashes($lib_issn_month);

$lib_edition= stripslashes($lib_edition);
$lib_redition= stripslashes($lib_redition);
$lib_year= stripslashes($lib_year);
$lib_volume= stripslashes($lib_volume);
$lib_shelf_no= stripslashes($lib_shelf_no);
$lib_rack_no= stripslashes($lib_rack_no);
$lib_page_no= stripslashes($lib_page_no);
$lib_price= stripslashes($lib_price);
$lib_source= stripslashes($lib_source);
$lib_remarks= stripslashes($lib_remarks);
$lib_disc= stripslashes($lib_disc);
$lib_billno= stripslashes($lib_billno);
$lib_supplier_code= stripslashes($lib_supplier_code);

if($lib_billdate && $lib_billdate!='0000-00-00')
$lib_billdate=date('d-m-Y',strtotime($lib_billdate));
else
$lib_billdate='';

$c1=$c2='checked';
if($lib_course_type=='evening')
$c1='';
else
$c2='';


$resource_type_details='<select name="resource_type" class="form-control" id="resource_type"  required onchange="callISSNLabel(this)">';
$resource_issn_name='';
foreach( $resource_type_array as $bid => $bname)
{
if($bid==$lib_resource_type){
$resource_type_details.='<option value="'.$bid.'" selected="selected" >'.$bname.'</option>';
$resource_issn_name=$bname;
}
else
$resource_type_details.='<option value="'.$bid.'" >'.$bname.'</option>';
}
$resource_type_details.='</select>';


$convert_title_details="<select name='convert_title' class='form-control' id='convert_title'  onChange=\"call_ondropdown(this.value,'resource_name','transliterateTextarea')\"><option value=''>- Sel -</option>";
foreach( $convert_title_array as $bid => $bname)
{
if($bid==$lib_convert_title)
{
$convert_title_details.='<option value="'.$bid.'" selected="selected" >'.$bname.'</option>';
}
else
$convert_title_details.='<option value="'.$bid.'" >'.$bname.'</option>';
}
$convert_title_details.='</select>';



$source_details="<select name='resource_source' class='form-control' id='resource_source'   > <option value=''>- Sel -</option>";
foreach($resource_source_array as $bid => $bname)
{
if($bid==$lib_source)
$source_details.='<option value="'.$bid.'" selected="selected" >'.$bname.'</option>';
else
$source_details.='<option value="'.$bid.'" >'.$bname.'</option>';
}
$source_details.='</select>';

$subject_details="<select name='resource_subject' class='form-control' id='resource_subject'   > <option value=''>- Sel -</option>";
foreach($resource_subject_array as $bid => $bname)
{
if($bid==$lib_resource_subject)
$subject_details.='<option value="'.$bid.'" selected="selected" >'.$bname.'</option>';
else
$subject_details.='<option value="'.$bid.'" >'.$bname.'</option>';
}
$subject_details.='</select>';


$supplier_details="<select name='resource_supplier' class='form-control' id='resource_supplier'  >";
foreach($resource_supplier_array as $bid => $bname)
{
if($bid==$lib_supplier_code)
$supplier_details.='<option value="'.$bid.'" selected="selected" >'.$bname.'</option>';
else
$supplier_details.='<option value="'.$bid.'" >'.$bname.'</option>';
}
$supplier_details.='</select>';



$resource_department_details='<select name="resource_department[]" class="form-control multiple_check" id="resource_department" multiple="multiple" >';

$book_department_list=array();
$book_department_list=explode(',',$lib_resource_department);

foreach( $resource_department_array as $bid => $bname)
{
if(in_array($bid,$book_department_list)==true)
$resource_department_details.='<option value="'.$bid.'" selected="selected" >'.$bname.'</option>';
else
$resource_department_details.='<option value="'.$bid.'" >'.$bname.'</option>';
}
$resource_department_details.='</select>';

if($lib_redition==1)
$lib_redition='checked';
else
$lib_redition='';

if($lib_reference_copy==1)
$lib_reference_copy='checked';
else
$lib_reference_copy='';


$bookstatus='Library';
$sql_lib="SELECT B.category_name FROM  book_transfer AS A INNER JOIN book_category_tb AS B ON A.transfer_to=B.id WHERE A.accession_no='$lib_accession_no' AND (A.receive_date='0000-00-00' OR A.receive_date='') AND A.del=1 AND B.del=1";
$result_lib=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_lib);
if(mysqli_num_rows($result_lib)>0)
{
$row_lib=mysqli_fetch_array($result_lib);
$bookstatus=$row_lib[0];
}
else
{
$sql_lib="SELECT * FROM  library_transaction_tb WHERE book_id='$lib_accession_no' AND (check_in_date='0000-00-00' OR check_in_date='') AND del=1";
$result_lib=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_lib);
$number_of_books=mysqli_num_rows($result_lib);
if($number_of_books==1)
$bookstatus='Issued';
}
					  ?>



				   <div class="form">

								 <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?'.$news_link_details.'page='.$_REQUEST['page']; ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>


                      <div class="row">
                      <section class="panel">

                          <div class="panel-body bio-graph-info">

						  <div class="form">
						  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
							<?PHP echo	$hd_input_details ?>
								<div class="modal fade" id="myModal3" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
																 <div class="modal-dialog">
																			 <div class="modal-content">
																					 <div class="modal-header">
																							 <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
																							 <h4 class="modal-title">Add New Accession No. </h4>
																					 </div>
																					 <div class="modal-body">
		<input name="copy_book_id" type="hidden"  id="copy_book_id" value="<?PHP echo $edit_row_id ?>"  />


		<table   border="0" cellpadding="0" cellspacing="0" class="table table-bordered">
			 <tr>  <td valign="top" height="30" bgcolor="#CCf"><strong> Accession No.: </strong> <?PHP echo $lib_accession_no ?> </td> </tr>
			 <tr>  <td valign="top"  height="30" bgcolor="#CCf"> <?PHP echo $lib_resource_name ?></td> </tr>
		 </table>
		 <table  class="table table-bordered" border="0" cellspacing="0" cellpadding="0" id="mySampleTable">
			 <tr><td width="15%" bgcolor="#CCCCCC">S. No. </td>
			 <td width="50%"  bgcolor="#CCCCCC" height="30" >Accession No.</td>
			 <td width="35%"  bgcolor="#CCCCCC" height="30" >Copy No.</td></tr>
			 <tr><td >1</td>
				 <td height="30"><input name="new_accession_no[]" type="text" class="form-control" id="new_accession_no[]" size="25"  /></td> 
				 <td height="30"><input name="new_copy_no[]" type="text" class="form-control" id="new_copy_no[]"   /></td> 
				 </tr> </table>

				 <table   border="0" cellpadding="0" cellspacing="0" class="table ">
					 <tr>
				   <td valign="top" class="text-right"><input name="button3" type="button" class="btn btn-sm btn-info" onClick="addRow()" value="+" /> <input name="button3" type="button" class="btn btn-sm btn-info" onClick="removeRow()" value="-" /></td></tr> </table>




																					 </div>
																					 <div class="modal-footer">
												 <input   type="submit" name="addbooks"  class="btn btn-danger" id="addbooks"  value="Add Book" />
														 <button data-dismiss="modal" class="btn btn-default" type="button">Close</button>
																					 </div>
																			 </div>
																	 </div>
															 </div>

        <div class="row">
        <?PHP //////////////////////////////// Resource / Assession No. / Title ////////////////////////////// ?>
        <div class="col-sm-8 student_container">
        <section class="panel">
        <header class="panel-heading">
        Resource / Accession No. / Title
        </header>
          <div class="col-sm-12">
        <div class="form">
		<div class="form-group " style="display:none">
        <label for="course_type" class="control-label col-sm-4">
            Type
        </label>
        <div class="col-sm-7">
         <input name="course_type" type="radio" value="day" checked="checked" /> Day
		  <input name="course_type" type="radio" value="evening"  /> Evening
        </div>
        </div>
        <div class="form-group ">
        <label for="resource_type" class="control-label col-sm-3">
           Resource <span class="text-danger" >*</span>
        </label>
        <div class="col-sm-7">
        <?PHP    echo $resource_type_details ?>
        </div>
        </div>

        <div class="form-group ">
        <label for="accession_no" class="control-label col-sm-3">
           Accession No <span class="text-danger" >*</span>
        </label>
        <div class="col-sm-5" style="float:left;">
		  <input class="form-control" id="accession_no" name="accession_no" maxlength="20"   type="text" required value="<?PHP echo htmlentities($lib_accession_no,ENT_QUOTES) ?>"  />
		  </div>
		   <div class="col-sm-2" >
				 	<a class="btn btn-sm btn-danger padding_8" title="Add New"  onClick="call_accesion_details('<?PHP echo $lib_id ?>','<?PHP echo $lib_accession_no ?>')" data-toggle="modal" href="#myModal3" ><i class="icon-plus" ></i> &nbsp;&nbsp;Add new Accession No</a>
				</div>
        </div>
        <div class="form-group ">
        <label for="joined_date" class="control-label col-sm-3">
         Title<span class="text-danger" >*</span>
        </label>
        <div class="col-sm-7">
         <input name="resource_name" type="text"class="form-control" id="resource_name" required onKeyUp="convert_name.value=this.value;"  value="<?PHP echo htmlentities($lib_resource_name,ENT_QUOTES)?>"  />
        </div>
        </div>

        <div class="form-group ">
        <label  class="control-label col-sm-3">
         Sub Title
        </label>
        <div class="col-sm-7">
        <input name="resource_subname" type="text" class="form-control" id="resource_subname"  value="<?PHP echo htmlentities($lib_resource_subname,ENT_QUOTES) ?>" />
        </div>
        </div>

        <div class="form-group ">
        <label for="convert_title" class="control-label col-sm-3">
          Convert Title <span class="text-danger" >*</span>
        </label>
        <div class="col-sm-7">
          <?PHP echo $convert_title_details; ?>
        </div>
        </div>

        <div class="form-group ">
        <label for="convert_name" class="control-label col-sm-3">
          Title
        </label>
        <div class="col-sm-7">
      <input name='convert_name' type='text' class='form-control' id='transliterateTextarea'    value="<?PHP echo htmlentities($lib_convert_name,ENT_QUOTES) ?>" />
        </div>
        </div>
        
        <div class="form-group " style="display:none" id="ebook_div">
        <label for="ebook" class="control-label col-sm-3">
          E-Book Upload
        </label>
        <div class="col-sm-7">
          <input name="ebook" type="file"class="form-control" id="ebook" accept=".pdf" />
          <input type="hidden" name="ebook_attachment" value="<?PHP echo $lib_ebook_attachment;?>">
          <?PHP
          if($lib_ebook_attachment)
          {
              echo '<a href="https://www.cis.apdch.edu.in/files/library_ebook/'.$lib_ebook_attachment.'" target="_blank">View</a>';
          }
          ?>
        </div>
        </div>
        
         <div class="form-group ">
        <label   for="reference_copy" class="control-label col-sm-3">
        Reference Copy
        </label>
        <div class="col-sm-4">
         <input type="checkbox" name="reference_copy" value="1"  <?PHP echo $lib_reference_copy; ?>/> Yes
        </div>
        </div>




        </div>
        </div>
        </section>
        </div>

        <?PHP ////////////////////////////////Author / Publisher / Supplier ////////////////////////////// ?>
        <div class="col-sm-4 student_container">
        <section class="panel">
        <header class="panel-heading">
        Author / Publisher / Supplier </header>
        <div class="col-sm-12">
        <div class="form">
        <div class="form-group ">
        <label for="author_name" class="control-label col-sm-4">
            Author <span class="text-danger" >*</span>
        </label>
        <div class="col-sm-7">
          <input name="author_name" type="text" class="form-control" id="author_name"  required  value="<?PHP echo htmlentities($lib_author_name,ENT_QUOTES) ?>" />
        </div>
        </div>

        <div class="form-group ">
        <label for="publisher_name" class="control-label col-sm-4">
           Publisher
        </label>
        <div class="col-sm-7">
		  <input class="form-control" id="publisher_name" name="publisher_name"   type="text"   value="<?PHP echo htmlentities($lib_publisher_name,ENT_QUOTES) ?>"/>
        </div>
        </div>
        <div class="form-group ">
        <label for="resource_supplier" class="control-label col-sm-4">
          Supplier
        </label>
        <div class="col-sm-5">
       <?PHP echo $supplier_details; ?>

        </div>
        </div>

        <div class="form-group ">
          <label for="resource_source" class="control-label col-sm-4">
         Source
          </label>
          <div class="col-sm-5">
                <?PHP		echo $source_details; ?>

        </div>
        </div>

        <div class="form-group ">
          <label for="is_damage" class="control-label col-sm-4">
         Damaged
          </label>
          <div class="col-sm-5">
             
		  <label>  <input  id="is_damage" name="is_damage"   type="checkbox" <?PHP echo ($lib_is_damage==1?'checked':''); ?>  value="1"/> Yes </label> 

        </div>
        </div>



        </div>
        </div>
        </section>
        </div>
    </div>

		 <?PHP ////////////////////////////////Category Details ////////////////////////////// ?>

        <div class="row">
        <div class="col-sm-8 student_container">
        <section class="panel">
        <header class="panel-heading">
       Category Details
        </header>
          <div class="col-sm-12">
        <div class="form">
        <div class="form-group ">
        <label  for="resource_subject" class="control-label col-sm-3">
         Subject
        </label>
        <div class="col-sm-7">
          <?PHP         echo $subject_details; ?>
        </div>
        </div>

        <div class="form-group ">
        <label for="resource_department" class="control-label col-sm-3">
          Branch
        </label>
        <div class="col-sm-7">
          		  <?PHP echo $resource_department_details;		  ?>
        </div>
        </div>
        <div class="form-group ">
        <label for="call_number" class="control-label col-sm-3">
       Call No
        </label>
        <div class="col-sm-3">
          <input name="call_number" type="text" class="form-control" id="call_number" size="25" maxlength="70" onKeyUp="validatephone(this)" value="<?PHP echo htmlentities($lib_call_number,ENT_QUOTES)?>"/>
        </div>
        <label for="copy_no" class="control-label col-sm-1" style="white-space:nowrap;">
       Copy No
        </label>
        <div class="col-sm-3">
          <input name="copy_no" type="text" class="form-control" id="copy_no" size="25" maxlength="70" onKeyUp="dodacheckalphanum(this)"  value="<?PHP echo htmlentities($lib_copy_no) ?>"/>
        </div>
        
        </div>
        
        

        <div class="form-group ">
        <label  for="isbn_number" class="control-label col-sm-3">
            <?PHP if (strripos($resource_issn_name, 'journal') != false) { ?>
        <span id="span_issn"  >ISSN No</span>
        <span id="span_isbn"  style="display:none" >ISBN No</span>
    <?PHP } else{ ?>
       <span id="span_issn" style="display:none" >ISSN No</span>
        <span id="span_isbn">ISBN No</span>
        <?PHP } ?>
       
        </label>
        <div class="col-sm-4">
         <input name="isbn_number" type="text" class="form-control" id="isbn_number"  maxlength="70"  value="<?PHP echo htmlentities($lib_isbn_no,ENT_QUOTES) ?>"/>
        </div>
        </div>
        <?PHP if (strripos($resource_issn_name, 'journal') != false) { ?>
        <div class="form-group " id="div_issn_month">
        <label  for="issn_month" class="control-label col-sm-3">
        Month
        </label>
        <div class="col-sm-4">
         <input name="issn_month" type="text" class="form-control" id="issn_month"  maxlength="70"   value="<?PHP echo htmlentities($lib_issn_month,ENT_QUOTES) ?>"/>
        </div>
        </div>
 <?PHP } else { ?>
  <div class="form-group " id="div_issn_month" style="display:none" >
        <label  for="issn_month" class="control-label col-sm-3">
        Month
        </label>
        <div class="col-sm-4">
         <input name="issn_month" type="text" class="form-control" id="issn_month"  maxlength="70"   value="<?PHP echo htmlentities($lib_issn_month,ENT_QUOTES) ?>"/>
        </div>
        </div>
 <?PHP } ?>
        <div class="form-group ">
        <label for="resource_edition" class="control-label col-sm-3">
         Edition
        </label>
        <div class="col-sm-4">
          <input name="resource_edition" type="text" class="form-control" id="resource_edition" maxlength="10"   value="<?PHP echo htmlentities($lib_edition,ENT_QUOTES) ?>"/>
        </div>
        </div>

        <div class="form-group ">
        <label   for="revised_edition" class="control-label col-sm-3">
        Revised Edition
        </label>
        <div class="col-sm-4">
         <input type="checkbox" name="revised_edition" value="1"  <?PHP echo $lib_redition ?>/> Yes
        </div>
        </div>

        <div class="form-group ">
        <label for="publish_year" class="control-label col-sm-3">
          Published Year
        </label>
        <div class="col-sm-4">
            <input name="publish_year" type="text" class="form-control" id="publish_year" maxlength="70" onKeyUp="validatephone(this)"  value="<?PHP echo htmlentities($lib_year,ENT_QUOTES) ?>"/>
        </div>
        </div>

		<div class="form-group ">
        <label for="publish_volume" class="control-label col-sm-3">
         Volume
        </label>
        <div class="col-sm-4">
            <input name="publish_volume" type="text" class="form-control" id="publish_volume" size="25" maxlength="70"   value="<?PHP echo htmlentities($lib_volume,ENT_QUOTES)?>"/>
        </div>
        </div>

		<div class="form-group ">
		</div>

        </div>
        </div>
        </section>
        </div>


        <?PHP ////////////////////////////////Location / Price ////////////////////////////// ?>
        <div class="col-sm-4 student_container1">
        <section class="panel">
        <header class="panel-heading">
      Location / Price
        </header>
          <div class="col-sm-12">
        <div class="form">
        <div class="form-group ">
        <label for="shelf_no" class="control-label col-sm-4">
            Shelf No
        </label>
        <div class="col-sm-7">
        <input name="shelf_no" type="text" class="form-control" id="shelf_no" size="25" maxlength="70"  value="<?PHP echo htmlentities($lib_shelf_no,ENT_QUOTES) ?>"/>
        </div>
        </div>

        <div class="form-group ">
        <label for="rack_no" class="control-label col-sm-4">
            Rack No
        </label>
        <div class="col-sm-7">
          <input name="rack_no" type="text" class="form-control" id="rack_no" size="25" maxlength="70"   value="<?PHP echo htmlentities($lib_rack_no,ENT_QUOTES) ?>"/>
        </div>
        </div>
        <div class="form-group ">
        <label for="page_no" class="control-label col-sm-4">
         Page No
        </label>
        <div class="col-sm-7">
          <input name="page_no" type="text" class="form-control" id="page_no" size="25" maxlength="70"  value="<?PHP echo htmlentities($lib_page_no,ENT_QUOTES) ?>"/>
        </div>
        </div>

        <div class="form-group ">
          <label for="donate_blood" class="control-label col-sm-4">
           No. of Disk
          </label>
          <div class="col-sm-7">
            <input name="disc_no" type="text" class="form-control" id="disc_no" size="25" maxlength="10"  value="<?PHP echo htmlentities($lib_disc,ENT_QUOTES) ?>"/>

        </div>
        </div>

        <div class="form-group ">
        <label for="bill_no" class="control-label col-sm-4">
          Bill No
        </label>
        <div class="col-sm-7">
          <input name="bill_no" type="text" class="form-control" id="bill_no" size="25" maxlength="70"  value="<?PHP echo htmlentities($lib_billno,ENT_QUOTES) ?>"/>
        </div>
        </div>

        <div class="form-group ">
        <label for="community" class="control-label col-sm-4">
          Bill Date
        </label>
        <div class="col-sm-7">
          <input name="bill_date" type="text" class="form-control calendar" id="bill_date" size="25" maxlength="10" placeholder="dd-mm-yyyy"  value="<?PHP echo htmlentities($lib_billdate,ENT_QUOTES) ?>"/>
        </div>
        </div>

        <div class="form-group ">
        <label for="caste" class="control-label col-sm-4">
          Price
        </label>
        <div class="col-sm-7">
          <input name="resource_price" type="text" class="form-control" id="resource_price" size="25" maxlength="70"  value="<?PHP echo htmlentities($lib_price,ENT_QUOTES) ?>"/>
        </div>
        </div>

        <div class="form-group ">
        <label for="caste" class="control-label col-sm-4">
          Remarks
        </label>
        <div class="col-sm-7">
          <input name="resource_remarks" type="text" class="form-control" id="resource_remarks" size="25"  value="<?PHP echo htmlentities($lib_remarks,ENT_QUOTES) ?>" />
        </div>
        </div>


        </div>
        </div>
        </section>
        </div>


        </div>
        <div class="row">

          <div class="col-sm-12">
          <section class="panel">
          <div class="col-sm-offset-2 col-sm-10 padding-tb15">
                <input type="hidden" name="edit_row_id" value="<?PHP   echo $edit_row_id ?>" />
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Save">Save</button>
                                              <button class="btn btn-default" type="reset">Reset</button>
          </div>
          </section>
          </div>
        </div>
        </form>

                              </div>
                          </div>
                      </section>
					  </div>





									  <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?'.$news_link_details.'page='.$_REQUEST['page']; ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>


                              </div>

							    <?PHP     } ?>

	                             <?PHP   }  echo $report ?>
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

   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'].$basic_js_details_array['date_picker']; 

	 if($edit_row_id){ ?>
<script>
 var resource_type1=document.getElementById('resource_type').value;
        if(resource_type1=='1')
        {
           document.getElementById("ebook_div").style.display="block"; 
        }
        
    $(function() {$('.multiple_check').change(function(){}).multipleSelect({ });});
$(document).ready(function() {
 $('#bill_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });

});
$(function() {
		$( "#bill_date" ).datepicker({
			yearRange: "c-3:c+3",
			changeMonth: true,
			changeYear: true,
			numberOfMonths: 1
		});

	});
</script>
<script type="text/javascript" src="http://www.google.com/jsapi"></script>
  <script type="text/javascript">

	var t_language="ta",t_source_name="resource_name",t_destination="transliterateTextarea",translation_control;
	google.load("elements", "1", { packages: "transliteration" });
	function onLoad() {
	var options = {sourceLanguage: 'en', destinationLanguage:['ta', 'ar', 'hi', 'ur'],shortcutKey: 'ctrl+g', transliterationEnabled: true};
	translation_control=new google.elements.transliteration.TransliterationControl(options);
	translation_control.makeTransliteratable([t_destination]);
	}
	google.setOnLoadCallback(onLoad);
	google.load("language", "1");
	function call_ondropdown(t_lang,t_text,trans_text) {
	if(t_lang)
	{
	t_language=t_lang;
	t_source_name=t_text;
	t_destination=trans_text;
	var resource_name=document.getElementById(t_source_name).value.trim();
	google.language.transliterate([resource_name], "en", t_language, function(result) {
	if (!result.error) {
	var container = document.getElementById(t_destination);
	if (result.transliterations && result.transliterations.length > 0 &&
	result.transliterations[0].transliteratedWords.length > 0) {
	container.value = result.transliterations[0].transliteratedWords[0]; } } });
	translation_control.setLanguagePair('en',t_language);
	}
	}



	function addRow()
     {


	      var tbl = document.getElementById('mySampleTable');
          var lastRow = tbl.rows.length;


          var iteration = lastRow;
          var row = tbl.insertRow(lastRow);
		  row.style.verticalAlign ='middle';
		   row.style.height ='30px';

       	  var cellLeft = row.insertCell(0);
          var textNode = document.createTextNode(iteration);
		  cellLeft.appendChild(textNode);




		   var cellTwo = row.insertCell(1);
          var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
          el.name = 'new_accession_no[]';
		  el.id = 'new_accession_no[]';
		  el.size = 25;
          cellTwo.appendChild(el);

		   var cellTwo = row.insertCell(2);
          var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
          el.name = 'new_copy_no[]';
		  el.id = 'new_copy_no[]'; 
          cellTwo.appendChild(el);


     }

     function removeRow()
     {

          var tbl = document.getElementById('mySampleTable');
          var lastRow = tbl.rows.length;
          if (lastRow > 2) tbl.deleteRow(lastRow - 1);
     }
     
     
    
     
function callISSNLabel(sel){
    if(sel.value=='1')
    {
       document.getElementById("ebook_div").style.display="block"; 
    }
    else
    {
      document.getElementById("ebook_div").style.display="none";  
    }
    
  var resource_type= sel.options[sel.selectedIndex].text;
  var n = resource_type.indexOf("Journal");
  if( n !=-1)
  {
      document.getElementById("div_issn_month").style.display="block";
       document.getElementById("span_issn").style.display="block";
        document.getElementById("span_isbn").style.display="none";
      
  }
  else{
      document.getElementById("div_issn_month").style.display="none"; 
       document.getElementById("span_issn").style.display="none";
       document.getElementById("span_isbn").style.display="block";
  }
    
}

</script>
<?PHP } ?>
  </body>
</html>
