<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$edit_row_id='';

if($_SERVER['REQUEST_METHOD']=='POST')
{
	if($_POST['searchbtn']=='Search' ){
$ref_search_name=$_REQUEST['search'];
$ref_search_by=$_REQUEST['search_by'];
$ref_search_type=$_REQUEST['search_type'];
$ref_search_department=$_REQUEST['search_department'];
$news_link_details='search='.urlencode($ref_search_name).'&search_by='.urlencode($ref_search_by).'&search_type='.urlencode($ref_search_type).'&search_department='.urlencode($ref_search_department);

///////////////Update Log////////////////
$log_object=array($url_ref,'Generate','Successful',$news_link_details,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>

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
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';

				$ref_search_name=$_REQUEST['search'];
				$ref_search_by=$_REQUEST['search_by'];
				$ref_search_type=$_REQUEST['search_type'];
				$ref_search_department=$_REQUEST['search_department'];
			   ?>
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>
                  <div class="col-lg-12">
				  <section class="card">
                      <div class="card-body">


					<form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >


						 <div class="form-group ">
  						    <div class="col-sm-12 row">
										<div class="col-sm-2">
										   <input class="form-control " id="search" name="search" type="text" autocomplete="off" value="<?PHP echo $ref_search_name; ?>" onKeyUp="dodacheckalphanum(this)"  />
										   </div>
										<div class="col-sm-2">
											 <select name="search_by"  class="form-select" id="search_by"  >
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
	<select name="search_type" class="form-select" id="search_type" >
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
				<select name="search_department"  class="form-select" id="search_department" >
				<option value="" >--All Department--</option>
						  <?PHP
							$resource_department_array=array();
							$department_not_like='';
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
									$department_not_like.=" AND resource_department!='$s_id' AND resource_department NOT LIKE '$s_id%,' AND resource_department NOT LIKE ',%$s_id' AND resource_department NOT LIKE ',%$s_id%,' ";
							}
							if($ref_search_department=='Others')
							echo "<option value='Others' selected>Others</option>";
							else
							echo "<option value='Others'>Others</option>";

							$resource_department_array['Others']=stripslashes('Others');

							$sql_section='SELECT * FROM  book_category_tb WHERE category="Transfer"  AND del=1 ORDER BY category_order ASC';
						 $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
						 while(($row_section=mysqli_fetch_array($result_section))!=false)
						 {
								 $s_id=$row_section['id'];
								 $category_name=$row_section['category_name'];
								 $category_name=stripslashes($category_name);
								 $resource_transfer_array[$s_id]=stripslashes($category_name);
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


						  ?>

						  </select>
						</div>
										<div class="col-sm-2" >

										   <button class="btn  btn-danger"   title="Search"  name="searchbtn"  value="Search" ><i class="uil uil-search"></i></button> </div>
                             </div>
                        </div>

                              

                  <div class="form-group">
						   <div class="col-sm-12">
								 <?PHP 


 	$flag=0;



 	$search_name=$_REQUEST['search'];
 	$search_by=$_REQUEST['search_by'];
 	$search_type=$_REQUEST['search_type'];
 	$search_department=$_REQUEST['search_department'];
 	$search_name=addslashes($search_name);
 	$search_by=addslashes($search_by);
 	$search_type=addslashes($search_type);
 	$search_department=addslashes($search_department);

	$news_link_details='search='.urlencode($search_name).'&search_by='.urlencode($search_by).'&search_type='.urlencode($search_type).'&search_department='.urlencode($search_department).'&';

 	$search_string_ref='';
 	if($search_name!='')
 	{
 	if($search_by!='')
 	{
 	$search_string_ref="AND $search_by LIKE '%$search_name%' ";
 	}
 	else
 	{
 	$search_string_ref="AND (course_type LIKE '%$search_name%' OR resource_name LIKE '%$search_name%' OR accession_no LIKE '%$search_name%' OR   call_number LIKE '%$search_name%' OR author_name LIKE '%$search_name%' OR publisher_name LIKE '%$search_name%' ) ";
 	}
 	$search_label='  "<strong>'.$search_name.'</strong>" & ';
 	}

 	if($search_type!='')
 	{
 	$search_string_ref.=" AND resource_type='$search_type' ";
 	$search_label.=' "<strong>'.$resource_type_array[$search_type].'</strong>" resource & ';
 	}
 	if($search_department!='')
 	{
 	if($search_department=='Others')
 	$search_string_ref.=$department_not_like;
 	else
 	$search_string_ref.=" AND (resource_department='$search_department'
 	OR resource_department LIKE '$search_department%,'
 	OR resource_department LIKE ',%$search_department'
 	OR resource_department LIKE ',%$search_department%,') ";
 	$search_label.=' "<strong>'.$resource_department_array[$search_department].'</strong>" department & ';
 	}

 	if($search_label!='')
 	$search_label=substr($search_label,0,-2)." ";

 	if($search_string_ref)
 	{
 	$sql_section_region="SELECT * FROM book_tb  where  del =1  $search_string_ref " ;
?>
<div  class="col-sm-12">
<ul class="pagination pagination-sm pull-right">
<?PHP

$total_pages=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region));
$limit=50;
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

<?PHP
	$query2='SELECT * FROM book_tb  where  del =1  '.$search_string_ref.' ORDER BY resource_name ASC LIMIT '.$start.','.$limit ;
 	$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query2);
 	if(mysqli_num_rows($result)>0)
 	{
 	echo '<span class="label mendatory">Search results:  '.$search_label.' </span>
 	<div  id="final_result_span">
 	<div class="table-responsive">
 	<table border="0" cellpadding="4" cellspacing="0" class="table table-bordered">
 	 <thead>

 	    <tr class="table-secondary">
 	    <th width="5%" height="35" align="left" nowrap="nowrap" bgcolor="#F4F4F4" >S.No. </th>
 	    <th width="10%" height="25" align="left" nowrap="nowrap" bgcolor="#F4F4F4" >Resource </th>
 		<th width="10%" height="25" align="center" nowrap="nowrap" bgcolor="#F4F4F4" >Status </th>
 	    <th width="10%" height="25" align="left" nowrap="nowrap" bgcolor="#F4F4F4" >Accession No </th>
 	    <th width="10%" height="25" align="left" nowrap="nowrap" bgcolor="#F4F4F4" >No. Available</th>
 	  
 	    <th width="30%" height="25" align="left" nowrap="nowrap" bgcolor="#F4F4F4" >Title&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;  </th>
 	    <th width="20%" height="25" align="center" nowrap="nowrap" bgcolor="#F4F4F4" >Sub Title &nbsp;&nbsp;</th>
 	      <th width="10%" height="25" align="left" nowrap="nowrap" bgcolor="#F4F4F4" >No. of Copies</th>
 	    <th width="10%" height="25" align="center" nowrap="nowrap" bgcolor="#F4F4F4" >Call No&nbsp;&nbsp; </th>
 	    <th width="10%" height="25" align="center" nowrap="nowrap" bgcolor="#F4F4F4" >Subject&nbsp;&nbsp; </th>
 	    <th width="10%" height="25" align="center" nowrap="nowrap" bgcolor="#F4F4F4" >Branch&nbsp;&nbsp; </th>
 	    <th width="10%" height="25" align="center" nowrap="nowrap" bgcolor="#F4F4F4" >Author </th>
 	    <th width="10%" height="25" align="center" nowrap="nowrap" bgcolor="#F4F4F4" >Publication </th>
 	    <th width="10%" height="25" align="center" nowrap="nowrap" bgcolor="#F4F4F4"  style="display:none;">Year / Volume/ Eidtion </th>
 		<th width="10%" height="25" align="center" nowrap="nowrap" bgcolor="#F4F4F4" >Shelf No </th>
 		<th width="10%" height="25" align="center" nowrap="nowrap" bgcolor="#F4F4F4" >Rack No </th>
 		<th width="10%" height="25" align="center" nowrap="nowrap" bgcolor="#F4F4F4" >Page No </th>
 		<th width="10%" height="25" align="center" nowrap="nowrap" bgcolor="#F4F4F4" >Disk No </th>
 	  </tr>
 	  ';
 	$counter = $start;
 	while(($rows = mysqli_fetch_array($result)) != false)
 	{

 	$lib_id= $rows['id'];
 	$lib_course_type= $rows['course_type'];
 	$lib_resource_type= $rows['resource_type'];
 	$lib_accession_no= $rows['accession_no'];
 	$lib_resource_name= $rows['resource_name'];
 	$lib_convert_title= $rows['convert_title'];
 	$lib_convert_name= $rows['convert_name'];
 	$lib_call_number= $rows['call_number'];
 	$lib_resource_department= $rows['resource_department'];
 	$lib_author_name= $rows['author_name'];
 	$lib_publisher_name= $rows['publisher_name'];


 	$lib_resource_subname= $rows['resource_subname'];
 	$lib_resource_subject= $rows['resource_subject'];
 	$lib_edition= $rows['edition'];
 	$lib_redition= $rows['redition'];
 	$lib_year= $rows['year'];
 	$lib_volume= $rows['volume'];
 	$lib_shelf_no= $rows['shelf_no'];
 	$lib_rack_no= $rows['rack_no'];
 	$lib_page_no= $rows['page_no'];
 	$lib_disc_no= $rows['disc'];
 	$lib_is_damaged= $rows['is_damage'];
 	
 
 	

 	$lib_resource_subname=stripslashes($lib_resource_subname);
 	$lib_edition=stripslashes($lib_edition);
 	$lib_redition=stripslashes($lib_redition);
 	$lib_year=stripslashes($lib_year);
 	$lib_volume=stripslashes($lib_volume);
 	if($lib_redition==1) $lib_redition=' (Revised)'; else $lib_redition='';
 	if(!$lib_edition)$lib_edition='-';
 	if(!$lib_year)$lib_year='-';
 	if(!$lib_volume)$lib_volume='-';



 	$lib_shelf_no=stripslashes($lib_shelf_no);
 	$lib_rack_no=stripslashes($lib_rack_no);
 	$lib_page_no=stripslashes($lib_page_no);
 	$lib_disc_no=stripslashes($lib_disc_no); 


 	$lib_course_type=stripslashes($lib_course_type);
 	$lib_resource_type=stripslashes($lib_resource_type);
 	$lib_accession_no=stripslashes($lib_accession_no);
 	$lib_resource_name=stripslashes($lib_resource_name);
 	$lib_convert_title=stripslashes($lib_convert_title);
 	$lib_convert_name=stripslashes($lib_convert_name);
 	$lib_call_number=stripslashes($lib_call_number);
 	$lib_resource_subject=stripslashes($lib_resource_subject);
 	$lib_resource_department=stripslashes($lib_resource_department);
 	$lib_author_name=stripslashes($lib_author_name);
 	$lib_publisher_name=stripslashes($lib_publisher_name);
 	$lib_no_of_book=stripslashes($lib_no_of_book);


 	$lib_resource_type=$resource_type_array[$lib_resource_type];
 	$lib_convert_title=$convert_title_array[$lib_convert_title];
 	$lib_resource_subject=$resource_subject_array[$lib_resource_subject];
 	$lib_department_details='';
 	$lib_department_list=array();
 	$lib_department_list=explode(',',$lib_resource_department);
 	foreach( $resource_department_array as $bid => $bname)
 	{
 	if(in_array($bid,$lib_department_list)==true)
 	$lib_department_details.=$bname.', ';
 	}
 	$lib_department_details=substr($lib_department_details,0,-2);

 	if($lib_convert_name)$lib_convert_name='<br>('.$lib_convert_name.')';

 	$a_bgcolor='';
 	$bookstatus='Available';
 	$sql_lib="SELECT B.category_name FROM  book_transfer AS A INNER JOIN book_category_tb AS B ON A.transfer_to=B.id WHERE A.accession_no='$lib_accession_no' AND (A.receive_date='0000-00-00' OR A.receive_date='') AND A.del=1 AND B.del=1";
 	$result_lib=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_lib);
 	if(mysqli_num_rows($result_lib)>0)
 	{
 	$row_lib=mysqli_fetch_array($result_lib);
 	$bookstatus=$row_lib[0];
 	$a_bgcolor=' style="background-color:#F6C3C3" ';

 	}
 	else
 	{
 	$sql_lib="SELECT * FROM  library_transaction_tb WHERE book_id='$lib_accession_no' AND (check_in_date='0000-00-00' OR check_in_date='') AND del=1";
 	$result_lib=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_lib);
 	$number_of_books=mysqli_num_rows($result_lib);
 	if($number_of_books==1)
 	{
 	$bookstatus='Issued';
 	$a_bgcolor=' style="background-color:#F6C3C3" ';
 	}

 	}


 	$total_book_available=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM book_tb WHERE del=1 AND resource_name='$lib_resource_name' "))+0;
 	$book_transfer=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM book_tb AS A INNER JOIN book_transfer AS B ON A.accession_no=B.accession_no WHERE A.del=1 AND B.del=1 AND A.resource_name='$lib_resource_name'  AND (B.receive_date='0000-00-00' OR B.receive_date='')"))+0;
 	$book_issued=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM book_tb AS A INNER JOIN library_transaction_tb AS B ON A.accession_no=B.book_id WHERE A.del=1 AND B.del=1 AND A.resource_name='$lib_resource_name'  AND (B.check_in_date='0000-00-00' OR B.check_in_date='')"))+0;
 	$remain_book=$total_book_available-($book_issued+$book_transfer);

 	 echo '
 	<tr>
 		<td height="25" align="left" >'.(++$counter).'&nbsp;</td>
 		<td align="left"  nowrap>'.$lib_resource_type.'&nbsp;</td>
 		<td align="left"  '.$a_bgcolor.'>'.$bookstatus.($lib_is_damaged==1?'(Damaged)':'').'&nbsp;</td>
 		<td align="left" >'.$lib_accession_no.'&nbsp;</td>
 		<td align="left" >'.$remain_book.' of '.$total_book_available.'&nbsp;</td>
 		<td align="left" >'.$lib_resource_name.$lib_convert_name.'&nbsp;</td>
 		<td align="left" >'.$lib_resource_subname.'&nbsp;</td>
 		<td align="left" >'.$total_book_available.'&nbsp;</td>
 		<td align="left" >'.$lib_call_number.'&nbsp;</td>
 		<td align="left" >'.$lib_resource_subject.'&nbsp;</td>
 		<td align="left" >'.$lib_department_details.'&nbsp;</td>
 		<td align="left" >'.$lib_author_name.'&nbsp;</td>
 		<td align="left" >'.$lib_publisher_name.'&nbsp;</td>
 		<td align="left"  nowrap style="display:none;">'.$lib_year.' / '.$lib_volume.' / '.$lib_edition.$lib_redition.'&nbsp;</td>
 		<td align="left" >'.$lib_shelf_no.'&nbsp;</td>
 		<td align="left" >'.$lib_rack_no.'&nbsp;</td>
 		<td align="left" >'.$lib_page_no.'&nbsp;</td>
 		<td align="left" >'.$lib_disc_no.'&nbsp;</td>
 	</tr>';


 	}
 	echo '</table></div></div>';
 	}
 	else
 	{
 	echo "<p class='text-danger'>No records found...</p>";
 	}
 	}
 	else
 	{
 	echo "<p class='text-danger'>Please select search option...</p>";
 	}

 		?>
                          </div>


						  </div>
							<div class="col-sm-12 mb-3 mt-3">
							<div  class="text-center">
							 <?PHP echo  $pagenation_details[0] ?>
												 </div>
						 </div>
						  </form>
				      <?PHP 
					    echo $report ?>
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

   <?PHP   echo $basic_js_details_array['basic']; ?>
  </body>
</html>
