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
$sql_query='UPDATE basic_setup_course_tb SET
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
else if($_POST['Submit']=='Update')
{
$edit_row_id=$_POST['edit_row_id'];
$course_time=$_POST['course_time'];
$course_name=$_POST['course_name'];
$degree_name=$_POST['degree_name'];
$degree_short_name=$_POST['degree_short_name'];
$department_name=$_POST['department_name'];
$department_short_name=$_POST['department_short_name'];
$department_name_ref=$_POST['department_name_ref'];
$year_of_start=$_POST['year_of_start'];
$course_duration=$_POST['course_duration'];
$total_semester=$_POST['total_semester'];
$semester_per_year=$_POST['semester_per_year'];
$c_order=$_POST['c_order'];
$dept_sname=$_POST['dept_sname'];

$course_time=addslashes($course_time);
$course_name =addslashes($course_name);
$degree_name=addslashes($degree_name);
$degree_short_name=addslashes($degree_short_name);
$department_name=addslashes($department_name);
$department_name_ref=addslashes($department_name_ref);
$department_short_name=addslashes($department_short_name);
$year_of_start =addslashes($year_of_start);
$course_duration=addslashes($course_duration);
$total_semester=addslashes($total_semester);
$semester_per_year=addslashes($semester_per_year);
$c_order=addslashes($c_order);
$dept_sname=addslashes($dept_sname);

// start_number is NOT NULL with no default but is not collected by
// course_add.php either, never read/displayed anywhere in the
// application, and is 0 in every existing row - treated as an unused
// legacy column and intentionally left out of this UPDATE so its
// existing value is preserved unchanged.
$sql_query='UPDATE basic_setup_course_tb SET
full_part_time="'.$course_time.'",
course_name="'.$course_name.'",
degree_name="'.$degree_name.'",
degree_short_name="'.$degree_short_name.'",
course_department="'.$department_name_ref.'",
department_name="'.$department_name.'",
department_short_name="'.$department_short_name.'",
dept_sname="'.$dept_sname.'",
year_of_start="'.$year_of_start.'",
course_duration="'.$course_duration.'",
total_semester="'.$total_semester.'",
semester_per_year="'.$semester_per_year.'",
c_order="'.$c_order.'",
updated_dt="'.$a_user_dt.'",
updated_ip="'.$a_user_ip.'",
updated_by="'.$a_username.'"
where id="'.$edit_row_id.'"';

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
else if(isset($_POST['update']) && is_array($_POST['update']) && sizeof($_POST['update'])>0)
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
										   <input class="form-control " id="search" name="search" type="text" autocomplete="off" value="<?PHP echo htmlentities($_REQUEST['search'] ?? '', ENT_QUOTES); ?>" />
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
										$search_ref=$_REQUEST['search'] ?? '';
										if(ctype_alnum(str_replace(array(' ',',','-','.'),'',$search_ref)))
										{
										   $search_string=" AND ( degree_name LIKE '%".addslashes($search_ref)."%' OR department_name LIKE '%".addslashes($search_ref)."%' OR degree_short_name LIKE '%".addslashes($search_ref)."%' ) ";
										   $news_link_details="search=".addslashes($search_ref)."&";
										}

										 $sql_section_region='SELECT id FROM basic_setup_course_tb  where  del =1  '.$search_string.' ';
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
                                <th>Course</th>
								 <th>Degree</th>
								 <th>Major</th>
								 <th>Year of Start</th>
								 <th>Order</th>
								 <th></th>
                              </tr>
                            </thead>
                            <tbody>
		<?PHP
		$counter=0;
$sql='SELECT * FROM  basic_setup_course_tb WHERE del=1 '.$search_string.' ORDER BY c_order ASC, id ASC LIMIT '.$start.','.$limit;
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
$row_count= mysqli_num_rows($result);
if($row_count>0){
while(($rows=mysqli_fetch_array($result))!=false)
{
$p_id = $rows['id'];
$course_name = $rows['course_name'];
	$degree_name = $rows['degree_name'];
	$department_name = $rows['department_name'];
	$year_of_start = $rows['year_of_start'];
	$c_order = $rows['c_order'];

	$course_name=stripslashes($course_name);
	$degree_name=stripslashes($degree_name);
	$department_name=stripslashes($department_name);

       echo '<tr class="odd gradeX" >
       <td >'.htmlentities($course_name, ENT_QUOTES).'</td>
		 <td >'.htmlentities($degree_name, ENT_QUOTES).'</td>
		 <td >'.htmlentities($department_name, ENT_QUOTES).'</td>
		<td >'.htmlentities($year_of_start, ENT_QUOTES).'</td>
		 <td >'.htmlentities($c_order, ENT_QUOTES).'</td>
		<td nowrap>
								<button class="btn btn-sm btn-primary"   title="Edit" id="inline_save_'.$counter.'" name="update['.$counter.']"  value="'.$p_id.'" ><i class="icon-pencil"></i></button>
								<a class="btn btn-sm btn-danger padding_8" title="Trash" id="inline_delete_'.$counter.'" data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$p_id.'\'"><i class="icon-trash " ></i></a>
								</td>
                           </tr>';
						   $counter++;
			}
			}else{
			echo '<tr class="odd gradeX"><td colspan="6">No data available</td> </tr>';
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
	 $sql='SELECT * FROM  basic_setup_course_tb WHERE del=1 and id="'.$edit_row_id.'" ';
	 $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
	 $rows=mysqli_fetch_array($result);
	 }
	 if($rows)
	 {
$p_id = $rows['id'];
$course_time=$rows['full_part_time'];
$course_name=$rows['course_name'];
$degree_name=$rows['degree_name'];
$degree_short_name=$rows['degree_short_name'];
$department_name_ref=$rows['course_department'];
$department_name=$rows['department_name'];
$department_short_name=$rows['department_short_name'];
$dept_sname=$rows['dept_sname'];
$year_of_start=$rows['year_of_start'];
$course_duration=$rows['course_duration'];
$total_semester=$rows['total_semester'];
$semester_per_year=$rows['semester_per_year'];
$c_order=$rows['c_order'];

$course_time=stripslashes($course_time);
$course_name=stripslashes($course_name);
$degree_name=stripslashes($degree_name);
$degree_short_name=stripslashes($degree_short_name);
$department_name=stripslashes($department_name);
$department_short_name=stripslashes($department_short_name);
$dept_sname=stripslashes($dept_sname);
				  ?>
			   <div class="form">
							 <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.($_REQUEST['page'] ?? '').'&search='.($_REQUEST['search'] ?? '') ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>
                      <div class="row">
                      <section class="panel">
                          <div class="panel-body bio-graph-info">
						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

                                      <div class="form-group ">
                                          <label for="course_name" class="control-label col-sm-2">Course <span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                     	 <select name="course_name" id="course_name" class="form-control"  >
                                            <option value="U.G" <?PHP if($course_name=='U.G') echo 'selected'; ?>>U.G</option>
                                            <option value="P.G" <?PHP if($course_name=='P.G') echo 'selected'; ?>>P.G</option>
                                            <option value="Ph.D" <?PHP if($course_name=='Ph.D') echo 'selected'; ?>>Ph.D</option>
                                          </select>
                                          </div>
                                      </div>

                                      <div class="form-group ">
                                          <label for="member_name" class="control-label col-sm-2">Full Time/Part Time<span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                            <input name="course_time" type="radio" value="Full Time" <?PHP if($course_time=='Full Time') echo 'checked="checked"'; ?> />
                                              Full Time
                                              <input name="course_time" type="radio" value="Part Time" <?PHP if($course_time=='Part Time') echo 'checked="checked"'; ?> />
                                              Part Time
                                          </div>
                                      </div>

								   <div class="form-group "> <label for="degree_name" class="control-label col-sm-2">Degree <span class="text-danger">*</span> </label> <div class="col-sm-3"> <input name="degree_name" type="text" class="form-control" id="degree_name" required maxlength="255" value="<?PHP echo htmlentities($degree_name, ENT_QUOTES) ?>" /></div> </div>

								   <div class="form-group "> <label for="degree_short_name" class="control-label col-sm-2">Degree Short Name </label> <div class="col-sm-3"><input name="degree_short_name" type="text" class="form-control" id="degree_short_name"  maxlength="70" value="<?PHP echo htmlentities($degree_short_name, ENT_QUOTES) ?>" /> </div></div>

                   <div class="form-group ">
                    <label for="department_name" class="control-label col-sm-2"> Major <span class="text-danger">*</span></label>
                    <div class="col-sm-3"> <input name="department_name" type="text" class="form-control" id="department_name"   maxlength="155"  required value="<?PHP echo htmlentities($department_name, ENT_QUOTES) ?>"/>
                    </div>
                    </div>

                    <div class="form-group ">
                     <label for="department_short_name" class="control-label col-sm-2"> Major Short Name <span class="text-danger">*</span></label>
                     <div class="col-sm-3"><input name="department_short_name" type="text" class="form-control" id="department_short_name" required maxlength="70" value="<?PHP echo htmlentities($department_short_name, ENT_QUOTES) ?>" />
                     </div>
                     </div>

                    <div class="form-group ">
                     <label for="dept_sname" class="control-label col-sm-2"> Dept Short Name </label>
                     <div class="col-sm-3"><input name="dept_sname" type="text" class="form-control" id="dept_sname" maxlength="15" value="<?PHP echo htmlentities($dept_sname, ENT_QUOTES) ?>" />
                     </div>
                     </div>

                    <div class="form-group ">
                     <label for="department_name_ref" class="control-label col-sm-2"> Department Name  </label>
                     <div class="col-sm-3"> <select name="department_name_ref" id="department_name_ref" class="form-control">
                       <option value="">--Select--</option>
              				 <?PHP
              				 			 $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Department"  AND del!=0 ORDER BY category_order ASC');
              							 while(($row_section=mysqli_fetch_array($sql_section))!=false)
              							{
              							 $s_id=$row_section['id'];
              							 $category_name=$row_section['category_name'];
              							 $sel=($s_id==$department_name_ref)?' selected':'';
              							 echo "<option value='$s_id' $sel>".stripslashes($category_name)."</option>";
              						 }
              				 ?>
              		     </select></div>
                     </div>

                    <div class="form-group ">
                    <label for="year_of_start" class="control-label col-sm-2">Year of Start  <span class="text-danger">*</span>  </label>
                    <div class="col-sm-3"> <input name="year_of_start" type="text" class="form-control" id="year_of_start" required maxlength="5" onkeyup="validatenumber(this)" value="<?PHP echo htmlentities($year_of_start, ENT_QUOTES) ?>" />
                    </div>
                    </div>

                    <div class="form-group ">
                    <label for="course_duration" class="control-label col-sm-2"> Course Duration  (in years)  <span class="text-danger">*</span></label>
                    <div class="col-sm-3"> <input name="course_duration" type="text" class="form-control" id="course_duration" required maxlength="5" onkeyup="validatenumber(this)" value="<?PHP echo htmlentities($course_duration, ENT_QUOTES) ?>" />
                    </div>
                    </div>

                    <div class="form-group ">
                    <label for="total_semester" class="control-label col-sm-2">Total Semester  <span class="text-danger">*</span></label>
                    <div class="col-sm-3"> <input name="total_semester" type="text" class="form-control" id="total_semester" required maxlength="5" onkeyup="validatenumber(this)" value="<?PHP echo htmlentities($total_semester, ENT_QUOTES) ?>" />
                    </div>
                    </div>

                    <div class="form-group ">
                    <label for="semester_per_year" class="control-label col-sm-2">Semester Per Year  <span class="text-danger">*</span></label>
                    <div class="col-sm-3"> <input name="semester_per_year" type="text" class="form-control" id="semester_per_year" required maxlength="5" onkeyup="validatenumber(this)" value="<?PHP echo htmlentities($semester_per_year, ENT_QUOTES) ?>" />
                    </div>
                    </div>

                    <div class="form-group ">
                    <label for="c_order" class="control-label col-sm-2">Display Order  <span class="text-danger">*</span></label>
                    <div class="col-sm-3"><input name="c_order" type="text" class="form-control" id="c_order" required maxlength="5" onkeyup="validatenumber(this)" value="<?PHP echo htmlentities($c_order, ENT_QUOTES) ?>" />
                    </div>
                    </div>

                   		   <div class="form-group">
                                          <div class="col-sm-offset-2 col-sm-10">
										  <input type="hidden" name="edit_row_id" value="<?PHP   echo $edit_row_id ?>" />
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>
                                              <button class="btn btn-default" type="reset">Reset</button>
										 <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                                          </div>
                                      </div>
                                  </form>
                              </div>
                          </div>
                      </section>
					  </div>
									  <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.($_REQUEST['page'] ?? '').'&search='.($_REQUEST['search'] ?? '') ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>
                              </div>
							   <?PHP   } else { echo "<p class='text-danger'> No data found</p>"; } } echo $report; ?>
						</div>
                  </section>
                  </div>
                </aside>
              </div>
          </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>

   <?PHP   echo $basic_js_details_array['basic']; ?>

  </body>
</html>
