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
$sql_query='UPDATE staff_seminar_tb SET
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

    $p_journal=$_POST['p_journal'];
    $p_name=$_POST['p_name'];
    $p_location=$_POST['p_location'];
    $p_from_date=$_POST['p_from_date'];
    $p_to_date=$_POST['p_to_date'];
    $p_links=$_POST['p_links'];
    $p_links_1=$_POST['p_links_1'];
    $p_links_2=$_POST['p_links_2'];
    $attended=$_POST['attended'];


    $p_journal=addslashes($p_journal);
    $p_name=addslashes($p_name);
    $p_location=addslashes($p_location);
    $p_from_date=addslashes($p_from_date);
    $p_to_date=addslashes($p_to_date);
    $p_links=addslashes($p_links);
    $p_links_1=addslashes($p_links_1);
    $p_links_2=addslashes($p_links_2);

    if($p_from_date!='')
    $p_from_date=date('Y-m-d',strtotime($p_from_date));

    if($p_to_date!='')
    $p_to_date=date('Y-m-d',strtotime($p_to_date));

$sql_update='UPDATE  staff_seminar_tb SET
seminar_type= "'.$p_journal.'",
attend_conduct= "'.$attended.'",
s_name= "'.$p_name.'",
s_location= "'.$p_location.'",
s_from_date= "'.$p_from_date.'",
s_to_date= "'.$p_to_date.'",
p_download_link= "'.$p_links.'",
p_download_link_1= "'.$p_links_1.'",
p_download_link_2= "'.$p_links_2.'",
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
					<form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >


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
                                <th>Seminar/Workshop </th>
															  <th>Name of Seminar/Workshop </th>
								  							<th>Attended / Organized </th>
									  						<th>Date </th>
                                <th></th>

                              </tr>
                            </thead>
                            <tbody>
		<?PHP 



		$sql='SELECT * FROM  staff_seminar_tb WHERE del=1 '.$search_string.' ORDER BY s_from_date DESC LIMIT '.$start.','.$limit;
		$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
 $row_count= mysqli_num_rows($result);
 if($row_count>0){
		while(($row=mysqli_fetch_array($result))!=false)
	   {
			$p_id = $row['id'];
			$rc_seminar_type=$row['seminar_type'];
			$rc_attend_conduct=$row['attend_conduct'];
			$rc_s_name=$row['s_name'];
			$rc_s_from_date=$row['s_from_date'];

			$rc_seminar_type=stripslashes($rc_seminar_type);
			$rc_s_name=stripslashes($rc_s_name);
			$rc_attend_conduct=stripslashes($rc_attend_conduct);
			if($rc_s_from_date && $rc_s_from_date!='0000-00-00')
			$rc_s_from_date=date('d-m-Y',strtotime($rc_s_from_date));
			else
			$rc_s_from_date='';

                    echo '<tr class="odd gradeX" >
                                <td >'.$rc_seminar_type.'</td>
								 <td >'.($rc_s_name).'</td>
								  <td >'.$rc_attend_conduct.'</td>
								   <td >'.$rc_s_from_date.'</td>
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


$c_type_array=array("National Seminar", "International Seminar", "National Workshop", "National Conference", "International Conference", "Short Term Course", "Training", "Guest Lecture", "Other");

					  if($edit_row_id!='')
					  {



	 $sql='SELECT * FROM  staff_seminar_tb WHERE del=1 and id="'.$edit_row_id.'" ';
	 $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
	 $rows=mysqli_fetch_array($result);
$p_id = $rows['id'];
$seminar_type=$rows['seminar_type'];
$s_name=$rows['s_name'];
$s_location=$rows['s_location'];
$s_from_date=$rows['s_from_date'];
$s_to_date=$rows['s_to_date'];
$p_links=$rows['p_download_link'];
$p_links_1=$rows['p_download_link_1'];
$p_links_2=$rows['p_download_link_2'];
$attend_conduct=$rows['attend_conduct'];



$seminar_type=stripslashes($seminar_type);
$s_name=stripslashes($s_name);
$s_location=stripslashes($s_location);
$s_from_date=stripslashes($s_from_date);
$s_to_date=stripslashes($s_to_date);

if($s_from_date!='' && $s_from_date!='0000-00-00')
$s_from_date=date('d-m-Y',strtotime($s_from_date));
else
$s_from_date='';
if($s_to_date!='' && $s_to_date!='0000-00-00')
$s_to_date=date('d-m-Y',strtotime($s_to_date));
else
$s_to_date='';





					}
					$c_type_details='<select name="p_journal" id="p_journal" class="form-select"  required>
							<option value="">--Select--</option>';
					for($x=0;$x<sizeof($c_type_array);$x++)
					{
					if($c_type_array[$x]==$seminar_type)
					 $c_type_details.='<option value="'.$c_type_array[$x].'" selected="selected" >'.$c_type_array[$x].'</option>';
					 else
					  $c_type_details.='<option value="'.$c_type_array[$x].'" >'.$c_type_array[$x].'</option>';
					}
					 $c_type_details.='</select>';

					 $attend_conduct=$rows['attend_conduct'];
					 $c1=$c2='';
					 if($attend_conduct=='Organized')
					 $c2='checked';
					 else
					 $c1='checked';


					  ?>

				   <div class="form">

								 <div class="form-group col-sm-12 mt-3  mb-3 ">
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
						<label for="p_journal" class="control-label col-sm-12">Seminar/Workshop <span class="text-danger" >*</span></label>
						<div class="col-sm-12">
						   <?PHP echo $c_type_details ?>
						</div>
						</div>


						<div class="form-group col-sm-4 mt-3  ">
						<label for="p_name" class="control-label col-sm-12">Name of Seminar/Workshop  <span class="text-danger" >*</span></label>
						<div class="col-sm-12">
						<input name="p_name" type="text" class="form-control" required id="p_name"  maxlength="255"  value="<?PHP    echo htmlentities($s_name, ENT_QUOTES) ?>" />
						</div>
						</div>

						<div class="form-group col-sm-4 mt-3  ">
						<label for="attended" class="control-label col-sm-12">Attended / Organized  <span class="text-danger" >*</span></label>
						<div class="col-sm-12">
						  <label> <input class="form-check-input" name="attended" type="radio" id="attended" value="Attended" <?PHP echo $c1 ?> > Attended</label>
						  <label> <input class="form-check-input" name="attended" type="radio"  value="Organized" <?PHP echo $c2 ?>  > Organized</label>
						</div>
						</div>



						<div class="form-group col-sm-4 mt-3  ">
						<label for="p_location" class="control-label col-sm-12">Location  </label>
						<div class="col-sm-12">  <input name="p_location" type="text" class="form-control" id="p_location"  maxlength="150" value="<?PHP    echo htmlentities($s_location, ENT_QUOTES) ?>"  /></div>
						</div>

						<div class="form-group col-sm-4 mt-3  ">
						<label for="p_from_date" class="control-label col-sm-12">From Date <span class="text-danger" >*</span></label>
						<div class="col-sm-12">
						<input name="p_from_date" type="text" class="form-control calendar" required id="from_date"  maxlength="10" value="<?PHP    echo htmlentities($s_from_date, ENT_QUOTES) ?>" />
						</div>
						</div>
						<div class="form-group col-sm-4 mt-3  ">
						<label for="p_to_date" class="control-label col-sm-12">To Date <span class="text-danger" >*</span></label>
						<div class="col-sm-12">
						<input name="p_to_date" type="text" class="form-control calendar" required id="to_date"  maxlength="10" value="<?PHP    echo htmlentities($s_to_date, ENT_QUOTES) ?>" />
						</div>
						</div>

						<div class="form-group col-sm-4 mt-3  ">
						<label for="p_links" class="control-label col-sm-12">Web Link 1  </label>
						<div class="col-sm-12"> <input name="p_links" type="text" class="form-control" id="p_links"  maxlength="1024" value="<?PHP    echo htmlentities($p_links, ENT_QUOTES) ?>"/>
						</div>
						</div>
						<div class="form-group col-sm-4 mt-3  ">
						<label for="p_links_1" class="control-label col-sm-12">Web Link 2  </label>
						<div class="col-sm-12"> <input name="p_links_1" type="text" class="form-control" id="p_links_1"  maxlength="1024" value="<?PHP    echo htmlentities($p_links_1, ENT_QUOTES) ?>"/>
						</div>
						</div>
						<div class="form-group col-sm-4 mt-3  ">
						<label for="p_links_1" class="control-label col-sm-12">Web Link 3  </label>
						<div class="col-sm-12"> <input name="p_links_2" type="text" class="form-control" id="p_links_2"  maxlength="1024" value="<?PHP    echo htmlentities($p_links_2, ENT_QUOTES) ?>"/>
						</div>
						</div>



                   		   <div class="form-group col-sm-4 mt-3 ">
                                          <div class="col-sm-offset-2 col-sm-10">
										  <input type="hidden" name="edit_row_id" value="<?PHP   echo $edit_row_id ?>" />
                                              <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Save">  <i class="uil uil-database  me-2"></i> Save  </button>
                                          </div>
                                      </div>

                                  </form>
                              </div>
                          </div>
                      </section>
					  </div>





									  <div class="form-group col-sm-12 mt-3  mb-3 ">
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

   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'];

	 if($edit_row_id){ ?>
	 <script>
	 $(document).ready(function() {setDatepicker("#from_date","#to_date");  });

	 function setDatepicker(frange,trange)
	 {

	 $( frange ).datepicker( "remove" );
	 $( trange ).datepicker( "remove" );

	 var frval=$(frange).val();
	 var trval=$(trange).val();

	 if(trval)
	 {
	 $(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
	 endDate: "'"+trval+"'" });
	 }
	 else{
		 $(frange ).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0  });
	 }
	 if(frval)
	 {
	 $(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
	 startDate: "'"+frval+"'"  });
	 }
	 else {
		 $( trange ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0   });
	 }


	 $(frange+", "+trange).change(function(){
	 var frval=$(frange).val();
	 var trval=$(trange).val();
	 if(trval)
	 {
	 $( frange ).datepicker( "remove" );
	 $(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
	 endDate: "'"+trval+"'" });
	 }
	 if(frval)
	 {
	 $( trange ).datepicker( "remove" );
	 $(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
	 startDate: "'"+frval+"'"  });
	 }
	 });
	 }
	 </script>
	 <?PHP } ?>



  </body>
</html>
