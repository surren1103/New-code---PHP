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
if($_POST['delete']=='Confirm')
{
$confirm=$_POST['confirm'];
$sql_query='UPDATE circular_tb SET
	del= "0",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$confirm.'"';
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



$u_c_desc=$_POST['c_desc'];
$u_c_inc_dear=$_POST['c_inc_dear'];
$u_c_address=$_POST['c_address'];
$u_c_format=$_POST['c_format'];
$u_c_for=$_POST['c_for'];
$u_from_date=$_POST['from_date'];
$u_to_date=$_POST['to_date'];
$u_cs_title=$_POST['cs_title'];
$u_c_title=$_POST['c_title'];


$u_circular_from=$_POST['circular_from'];
$t_copyto_dept=$_POST['copyto_dept'];
$t_copyto_board=$_POST['copyto_board'];
$t_cs_signature=$_POST['cs_signature'];
$u_cs_venue=$_POST['cs_venue'];
$t_copyto_staff=$_POST['copyto_staff'];

$u_c_acknowledge=$_POST['c_ack'];
      
$u_copyto_dept=addslashes(implode(',',$t_copyto_dept));
$u_copyto_board=addslashes(implode(',',$t_copyto_board));
$u_cs_signature=addslashes(implode(',',$t_cs_signature));


if($u_c_for=="staff")
{
  $u_copyto_staff=addslashes(implode(',',$t_copyto_staff));  
}
else
{
   $u_copyto_staff=""; 
}
    
$edit_row_id=addslashes($edit_row_id);
$u_c_title=addslashes($u_c_title);
$u_cs_title=addslashes($u_cs_title);
$u_c_for=addslashes($u_c_for);
$u_c_format=addslashes($u_c_format);
$u_c_address=addslashes($u_c_address);
$u_c_inc_dear=addslashes($u_c_inc_dear);
$u_c_desc=addslashes($u_c_desc);
if($u_from_date)
$u_from_date=date('Y-m-d',strtotime($u_from_date));
if($u_to_date)
$u_to_date=date('Y-m-d',strtotime($u_to_date));

$u_circular_from=addslashes($u_circular_from);
$u_cs_venue=addslashes($u_cs_venue);

$attach_condition1 = $_FILES['c_attach']['name'];
$attach_file_1=addslashes($_POST['hd_c_attach']);
/*********************Upload Condition One*********************/
if( $attach_condition1 !="")
{
$path_info = pathinfo($_FILES['c_attach']['name']);
// remove escape characters from $_POST array
$fileSize = $_FILES['c_attach']['size'];
$fileSize= $fileSize/1024;
if($fileSize<2048)
{
if (!in_array(strtolower($path_info['extension']),array('pdf','jpeg','gif','jpg','png')))//array('jpeg','gif','jpg')
{
//  die ("Cannot Upload This Type of File:: Only MS Word Format");
$insert_count="1";
$report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong>Please Upload  PDF,PNG,JPEG,GIF Formats...</div>';
}else{

// remove escape characters from $_POST array
$fileName = $_FILES['c_attach']['name'];
$tmpName  = $_FILES['c_attach']['tmp_name'];
$fileSize = $_FILES['c_attach']['size'];
$fileType = $_FILES['c_attach']['type'];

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
$path= "../files/circular/".$new_file_name;

// ***********************************
//if(copy($HTTP_POST_FILES['p_picture']['tmp_name'], $path))
if(copy($_FILES['c_attach']['tmp_name'], $path))
{ }
else
{
echo "Error";
}
}//else condition for jpeg document file
$attach_file_1 =str_replace(" ","%20",$new_file_name);


}else
{
$insert_count="1";
$report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Image Size Must be less than 2 MB...</div>';
}
}

if($insert_count==0)
{    
  
    
//the submit button has been pressed
$sql_update='UPDATE circular_tb SET
title = "'.$u_c_title.'",
s_title = "'.$u_cs_title.'",
c_date = "'.$u_from_date.'",
a_for = "'.$u_c_for.'",
c_format = "'.$u_c_format.'",
dear_include = "'.$u_c_inc_dear.'",
address_type = "'.$u_c_address.'",
c_acknowledge="'.$u_c_acknowledge.'",
description = "'.$u_c_desc.'",
to_date = "'.$u_to_date.'",
c_from = "'.$u_circular_from.'",
c_attach = "'.$attach_file_1.'",
c_venue = "'.$u_cs_venue.'",
to_dept = "'.$u_copyto_dept.'",
to_staff="'.$u_copyto_staff.'",
to_board = "'.$u_copyto_board.'",
c_signature = "'.$u_cs_signature.'", 
updated_dt= "'.$a_user_dt.'",
updated_ip= "'.$a_user_ip.'",
updated_by= "'.$a_username.'"
where id ="'.$edit_row_id.'"';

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

 $a_username=$_SESSION['stclgusername_login'];
 $sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.dept_id FROM  dept_auth AS A INNER JOIN staff_profile_tb AS B ON A.dept_hod=B.id WHERE A.del=1 AND B.del=1 AND B.staff_id="'.$a_username.'" '));
$sql_staff_list=explode(',', $sql_desig[0]);


$department_id_str1='';
foreach($sql_staff_list as $did)
{
    $department_id_str1.=' c_from="'.$did.'" OR '; 
}
if($department_id_str1)
{
    $department_id_str1=$department_id_str1?substr($department_id_str1,0,-3):"";
    $department_id_str1=" AND (".$department_id_str1.")";
}
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>
	
	<style>
/*	    #staff_span {*/
/*    visibility: hidden;*/
/*}*/
	</style>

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
			   ?>
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>
                  <div class="col-lg-12">
				  <section class="card">
                      <div class="card-body">

					  <?PHP   if($edit_row_id=='')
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
										  $status_src='';
                                            if(strtolower($_REQUEST['search'])=='approved')
                                            $status_src='OR status=1 '; 
                                            else if(strtolower($_REQUEST['search'])=='pending')
                                            $status_src='OR status=0 ';  
                                              
										   $search_string=" AND ( title LIKE '%".addslashes($_REQUEST['search'])."%'  OR s_title LIKE '%".addslashes($_REQUEST['search'])."%' OR a_for LIKE '%".addslashes($_REQUEST['search'])."%' OR description LIKE '%".addslashes($_REQUEST['search'])."%'  $status_src )  ";
										  
										
 $news_link_details="search=".addslashes($_REQUEST['search'])."&";
										}

										 $sql_section_region='SELECT * FROM circular_tb  where  del =1 '.$department_id_str1.'  '.$search_string.' ';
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

                               
						 <!-- sample modal content -->
   <div id="myModal2" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
      <div class="modal-dialog">
         <div class="modal-content">
             <div class="modal-header">
                 <h5 class="modal-title" id="myModalLabel">Confirm</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"
                                                            aria-label="Close">
        </button>
            </div>
       <div class="modal-body">
        <div class="modal-body">
            Are you sure to delete...
          </div>
 </div>
  <div class="modal-footer">
     <button type="button" class="btn btn-light"  data-bs-dismiss="modal">Close</button>
     <input type="hidden" id="confirm" name="confirm" value=""/> &nbsp; &nbsp;
             <button type="button" class="btn btn-primary " type="submit" value="Confirm" name="delete" >Confirm </button>
            </div>
</div><!-- /.modal-content -->
</div><!-- /.modal-dialog -->
 </div><!-- /.modal -->
                          <table class="table table-hover" id="sample_1">
                            <thead>
                              <tr>

                                <th>Title </th>
								 <th>For</th>
								 <th>Date</th>
                                  <th>Status</th>
								 <th></th>
                              </tr>
                            </thead>
                            <tbody>
		<?PHP 
		

	 
		$sql='SELECT * FROM  circular_tb WHERE del=1 '.$department_id_str1.' '.$search_string.' ORDER BY c_date DESC LIMIT '.$start.','.$limit;
		$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
 $row_count= mysqli_num_rows($result);
 if($row_count>0){
		while(($rows=mysqli_fetch_array($result))!=false)
	   {
			$p_id = $rows['id'];
			 $p_title= $rows['title'];
			  $p_from_date= $rows['c_date'];
			 $p_a_for= $rows['a_for'];
            $p_c_status=$rows['c_status'];

			$p_from_date = date("d-m-Y",strtotime ($p_from_date)); 
                    echo '<tr class="odd gradeX" >
					      <td >'.ucwords($p_title).'</td>
                                
								 <td >'.ucwords($p_a_for).'</td>
								 <td >'.$p_from_date.'</td>
								 <td >'.($p_c_status==1?'Approved':'Pending').'</td>
                                 
								<td nowrap>

								<button class="btn btn-sm btn-primary"   title="Edit" id="inline_save_'.$counter.'" name="update['.$counter.']"  value="'.$p_id.'" ><i class="icon-pencil"></i></button>

								<a class="btn btn-sm btn-danger padding_8" title="Trash" id="inline_delete_'.$counter.'" data-bs-toggle="modal" data-bs-target="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$p_id.'\'"><i class="icon-trash " ></i></a>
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
						$sql='SELECT * FROM  circular_tb WHERE del=1 and id="'.$edit_row_id.'" ';
						$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
						$rows=mysqli_fetch_array($result);
						$p_id = $rows['id'];
						$p_title= $rows['title'];
						$p_s_title= $rows['s_title'];
						$p_c_date= $rows['c_date'];
						$p_to_date= $rows['to_date'];
						$p_a_for= $rows['a_for'];
						$p_c_format= $rows['c_format'];
						$p_dear_include= $rows['dear_include'];
						$p_address_type= $rows['address_type'];
						$p_description= $rows['description'];
                        $p_c_attach= $rows['c_attach'];     
						$p_c_from= $rows['c_from'];
						$p_c_venue= $rows['c_venue'];
						$p_to_dept= $rows['to_dept'];
						$p_to_staff=$rows['to_staff'];
						$p_to_board= $rows['to_board'];
						$p_c_signature= $rows['c_signature'];
                        $p_c_status= $rows['c_status'];
                             
                        $p_to_dept_list=explode(',',$p_to_dept);   
                        $p_to_board_list=explode(',',$p_to_board);
                        $p_c_signature_list=explode(',',$p_c_signature);
                        $p_to_staff_list=explode(',',$p_to_staff);

						$p_title=stripslashes($p_title);
						$p_s_title=stripslashes($p_s_title);
						$p_a_for=stripslashes($p_a_for);
						$p_c_format=stripslashes($p_c_format);
						$p_dear_include=stripslashes($p_dear_include);
						$p_address_type=stripslashes($p_address_type);
						$p_description=stripslashes($p_description);
						$p_c_from=stripslashes($p_c_from);
						$p_c_venue=stripslashes($p_c_venue);
						if($p_c_date!='0000-00-00' && $p_c_date)
						$p_c_date=date('d-m-Y',strtotime($p_c_date));
						else
						$p_c_date='';
						if($p_to_date!='0000-00-00' && $p_to_date)
						$p_to_date=date('d-m-Y',strtotime($p_to_date));
						else
						$p_to_date='';
				
					

					 
					}


					  ?>

				   <div class="form">

								 <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.$_REQUEST['page'].'&search='.$_REQUEST['search'] ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>


                      <div class="row">
                      <section class="card">

                          <div class="card-body bio-graph-info">

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
 
                      
                    <div class="form-group ">
                   		 <label for="c_title" class="control-label col-sm-2">Title  <span class="text-danger">*</span></label>
                   		 <div class="col-sm-3"> <input name="c_title" type="text" class="form-control" maxlength="40" required value="<?PHP    echo htmlentities($p_title, ENT_QUOTES) ?>"/>
                   		 </div>
                    </div>
					<div class="form-group ">
                   		 <label for="cs_title" class="control-label col-sm-2">Sub Title  <span class="text-danger">*</span></label>
                   		 <div class="col-sm-3"> <input name="cs_title" type="text" class="form-control" maxlength="255" required value="<?PHP    echo htmlentities($p_s_title, ENT_QUOTES) ?>"/>
                   		 </div>
                    </div>
					<div class="form-group ">
					<label for="i_date" class="control-label col-sm-2">Date <span class="text-danger" >*</span></label>
					<div class="col-sm-3">
					<input name="from_date" type="text"  class="form-control calendar"  id="from_date"  required value="<?PHP echo $p_c_date; ?>"  maxlength="10" />
					</div> 
					</div>  
                                      
                    <div class="form-group "> 
					 <label for="circular_from" class="control-label col-sm-2">From </label>
					 <div class="col-sm-3"> 
                         <select name="circular_from" id="circular_from" class="form-select" >
                             <option value="">--Select--</option>
                             <?PHP 
                            
                           $department_array=array();
                            $sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
                            $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                            while(($row_section=mysqli_fetch_array($result_section))!=false)
                            {
                            $c_id=$row_section['id'];
                            $category_name=$row_section['name'];
                            $category_name=stripslashes($category_name);
                            $department_array[$c_id]=$category_name;
                                if(in_array($c_id,$sql_staff_list))
                                {
                                    if($p_c_from==$c_id)
                                     echo '<option value="'.$c_id.'" selected >'.htmlentities($category_name,ENT_QUOTES).'</option>';
                                    else
                                     echo '<option value="'.$c_id.'">'.htmlentities($category_name,ENT_QUOTES).'</option>';
                                }
                            }
                              
                             
                           ?>
                         </select>
                          
                        
                    </div>
					</div>
                     
                                      
					
					
					<div class="form-group "> 
					 <label for="c_format" class="control-label col-sm-2">Format </label> 
					 <?PHP $c1=$c2=$c3=''; 
					 if($p_c_format=='format3') $c3=' checked ';
					 else if($p_c_format=='format2') $c2=' checked ';
					 else $c1=' checked ';
					 
					 
					 ?>
					 
					 <div class="col-sm-8">  
					 <label>  <input class="form-check-input"  name="c_format" type="radio" value="format1" <?PHP echo $c1 ?> /> Postal Letter </label> (<a href="img/circular_format_1.jpg" target="_blank">Preview</a>) 
					 <label>  <input class="form-check-input"  name="c_format" type="radio" value="format2" <?PHP echo $c2 ?> /> Letter Head </label> (<a href="img/circular_format_2.jpg" target="_blank">Preview</a>) 
					 <label>  <input class="form-check-input"  name="c_format" type="radio" value="format3" <?PHP echo $c3 ?> /> Letter Head Color </label> (<a href="img/circular_format_3.jpg" target="_blank">Preview</a>)  
					 
					 </div>
					</div>
					
					<div class="form-group "> 
					 <label for="c_inc_dear" class="control-label col-sm-2">Include Dear </label>
					 <?PHP 
					 $c1=$c2=$c3=''; 
					 if($p_dear_include=='none') $c3=' checked ';
					 else if($p_dear_include=='student_name') $c2=' checked ';
					 else $c1=' checked '; 
					 ?>
					 <div class="col-sm-8"> 
					 <label>  <input class="form-check-input"  name="c_inc_dear" type="radio" <?PHP echo $c1 ?> value="father_name" /> Father Name / Staff Name  </label>
					<label>  <input class="form-check-input"  name="c_inc_dear" type="radio" <?PHP echo $c2 ?> value="student_name" /> Student Name / Staff Name  </label>
					<label>  <input class="form-check-input"  name="c_inc_dear" type="radio" <?PHP echo $c3 ?> value="none" /> None </label> 
					</div>
					</div>
					
					
					
					<div class="form-group "> 
					 <label for="c_address" class="control-label col-sm-2">Include Address </label>
					 <?PHP 
					 $c1=$c2=$c3=''; 
					 if($p_address_type=='none') $c3=' checked ';
					 else if($p_address_type=='communication_address') $c2=' checked ';
					 else $c1=' checked '; 
					 ?>
					 <div class="col-sm-8"> 
					 <label>  <input class="form-check-input"  name="c_address" type="radio" <?PHP echo $c1 ?> value="permanent_address" /> Permanent Address  </label>
					<label>  <input class="form-check-input"  name="c_address" type="radio" <?PHP echo $c2 ?> value="communication_address" /> Communication Address  </label>
					<label>  <input  class="form-check-input" name="c_address" type="radio" <?PHP echo $c3 ?> value="none" /> None </label> 
					</div>
					</div>
                    
                     <div class="form-group "> 
					 <label for="c_for" class="control-label col-sm-2">Copy to </label>
					 <?PHP 
					 $c1=$c2=$c3=''; 
					 if($p_a_for=='staff') $c3=' checked ';
					 else if($p_a_for=='student') $c2=' checked ';
					 else $c1=' checked '; 
					 ?>
					 <div class="col-sm-2"> <label>  <input class="form-check-input"  name="c_for" type="radio" <?PHP echo $c1 ?> value="all" onclick="stafflist('all')"  /> All </label>
					<label>  <input  class="form-check-input" name="c_for" type="radio" <?PHP echo $c2 ?> value="student" onclick="stafflist('student')"  /> Student </label>
					<label>  <input  class="form-check-input" name="c_for" type="radio" <?PHP echo $c3 ?> value="staff" onclick="stafflist('staff')"  /> Staff </label>
					<input type="hidden" value="<?PHP echo $p_a_for;?>" id="copy_to" >
					</div>
                    
                         <div class="col-sm-3">
                             <label>Department</label>
                         <select name="copyto_dept[]" id="copyto_dept" class="form-control multiple" multiple onchange="call_scategory(0,this.value)"> 
                             <?PHP 
                             
                            foreach($department_array as $c_id => $category_name){
                                if(in_array($c_id,$p_to_dept_list)==true)
                                 echo '<option value="'.$c_id.'" selected >'.htmlentities($category_name,ENT_QUOTES).'</option>';
                                else
                                 echo '<option value="'.$c_id.'">'.htmlentities($category_name,ENT_QUOTES).'</option>';
                            }
                            
                          
                           ?>
                         </select>
                     </div>
                     
                     <?PHP
                     $display="";
                     $desigantion_options="";
                     if($p_a_for=='staff')
                     {
                        $display="display:block";
                        if(sizeof($p_to_dept_list)>0)
                        {
                            $department_id_str='';
                            foreach($p_to_dept_list as $did)
                            {
                                $department_id_str.=' B.department="'.$did.'" OR';  
                            }
                            if($department_id_str)
                            {
                                $department_id_str=" AND (".substr($department_id_str,0,-2).")";
                            }
                            
                            $current_date=date("Y-m-d");
                    $sql_section='select A.id,A.staff_name,A.staff_initial,A.staff_id FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON B.staff_id=A.id WHERE  A.del=1 AND B.del=1 AND (A.releaving_date="0000-00-00" or A.releaving_date>"'.$current_date.'") '.$department_id_str.' ';
                    // echo $sql_section;
                                $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                                while(($row_section=mysqli_fetch_array($result_section))!=false)
                                {
                                    $s_id=$row_section['id'];
                                    $category_name=$row_section['staff_name'];
                                    $staff_initial=$row_section['staff_initial'];
                                    $staff_id=$row_section['staff_id'];
                                  $subject_id_tmp=$s_id;
                                    $category_name=stripslashes($category_name)." ".$staff_initial." | ".$staff_id;
                                //  if($ref_sub_category==$s_id)
                				  
                				  if(in_array($s_id,$p_to_staff_list)==true)
                				  {
                				     $desigantion_options.= "<option value='$s_id' selected>".htmlentities($category_name,ENT_QUOTES)."</option>"; 
                				  }
                				  else
                				  {
                				      $desigantion_options.= "<option value='$s_id' >".htmlentities($category_name,ENT_QUOTES)."</option>";
                				  }
                                  
                
                                }
                            
                        }
                     }
                     ?>
                     
                     <div class="col-sm-2" id="staff_span"  >
                         <label>Staff</label>
                       <select name="copyto_staff[]" id="copyto_staff" class="form-control" multiple> 
                            <?PHP echo $desigantion_options;?>
                         </select>
                     </div>
                     
                     <div class="col-sm-3">
                         <label>Board</label>
                         <select name="copyto_board[]" id="copyto_board" class="form-control multiple" multiple> 
                            <?PHP
                             
                            $copyto_str='';
                            $sql_section='SELECT * FROM  circular_setup WHERE del=1 AND c_type="copyto" ORDER BY c_order ASC';
                            $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                            while(($row_section=mysqli_fetch_array($result_section))!=false)
                            {
                            $c_id=$row_section['id'];
                            $category_name=$row_section['name'];
                            $category_name=stripslashes($category_name); 
                                
                            if(in_array($c_id,$p_to_board_list)==true)
                            echo '<option  value="'.$c_id.'" selected> '.htmlentities($category_name,ENT_QUOTES).' </option>';
                            else
                            echo '<option  value="'.$c_id.'"> '.htmlentities($category_name,ENT_QUOTES).' </option>';
                            } 
                             
                           ?>
                         </select>
                     </div>
                         
					</div>
                    
                    <div class="form-group ">
                        <?PHP
                        $a1=$a2=$a3="";
                        if($p_c_acknowledge==1)
                        {
                            $a1="checked";
                        }
                        else if($p_c_acknowledge==2)
                        {
                            $a2="checked";
                        }
                        else
                        {
                           $a3="checked"; 
                        }
                        ?>
                        
                        <label for="page_desc" class="control-label col-sm-2">Circular Acknowledge </label>
                        <div class="col-sm-8"> 
    					 <label>  <input  class="form-check-input" name="c_ack" type="radio"  value="1" <?PHP echo $a1 ?> /> Acknowledge  </label>
    					<label>  <input  class="form-check-input" name="c_ack" type="radio" value="2" <?PHP echo $a2 ?> /> Acknowledge & Reply  </label>
    					<label>  <input class="form-check-input"  name="c_ack" type="radio"  value="0" <?PHP echo $a3 ?> /> None </label> 
    					</div>
					</div>                   

                    <div class="form-group ">
                    <label for="page_desc" class="control-label col-sm-12">Description <span class="text-danger">*</span></label>
                    <div class="col-sm-7"><textarea name="c_desc" class="form-control" rows="5"  id="elm2" required><?PHP    echo htmlentities($p_description, ENT_QUOTES) ?></textarea>
                    </div>
					<div class="col-sm-5">References:  
					<table class="table table-bordered" style="font-size:11px;">
					<tr><td>_insert_student_staff_name_ <td>Student or staff name display</td></tr>
					<tr><td>_insert_parent_name_ <td>Parent name display</td></tr>
					<tr><td>_insert_parent_relation_ <td>Parent relation (S/o or D/o) display</td></tr>
					<tr><td>_insert_he_she_ <td>he or she display</td></tr>
					<tr><td>_insert_his_her_ <td>his / her display</td></tr>
					<tr><td>_insert_he_she_tc_ <td>He or She title case display</td></tr>
					<tr><td>_insert_his_her_tc_ <td>His / Her title case display</td></tr>
					<tr><td>_insert_register_no_ <td>Student Register No. display</td></tr>
					<tr><td>_insert_course_name_ <td>BDS / MDS display</td></tr>
					<tr><td>_insert_current_year_ <td>I year/ II year display</td></tr>
					<tr><td>_insert_staff_id_ <td>Staff ID display</td></tr>
					<tr><td>_insert_staff_designation_ <td>Staff Designation display</td></tr>
					<tr><td>_insert_staff_department_ <td>Staff Department display</td></tr> 
					</table>  
					</div>
                    </div>
                    <div class="form-group ">
	 		   <label for="c_attach" class="control-label col-sm-2"> Circular Attachments </label>
	 		   <div class="col-sm-3"><input name="c_attach" type="file" class="form-control" id="c_attach" />
				<input name="hd_c_attach" type="hidden"  id="hd_c_attach"    value="<?PHP echo $p_c_attach ?>" 	/>

				<?PHP if($p_c_attach)
				echo "<a href='../files/circular/".$p_c_attach."' target='_blank'>".$p_c_attach. "</a>"; ?> 
			
                    </div>
					</div>
                    <div class="form-group "> 
					 <label for="c_address" class="control-label col-sm-2">Venue </label>
					 <div class="col-sm-3"> 
					  <input name="cs_venue" type="text" class="form-control" maxlength="255" value="<?PHP    echo htmlentities($p_c_venue, ENT_QUOTES) ?>" />
					</div>
					</div>
                     <div class="form-group "> 
					 <label for="c_address" class="control-label col-sm-2">Signature </label>
					 <div class="col-sm-3"> 
					  
                         <select name="cs_signature[]" id="cs_signature" class="form-control multiple" multiple> 
                            <?PHP
                             
                            $copyto_str='';
                            $sql_section='SELECT * FROM  circular_setup WHERE del=1 AND c_type="signature" ORDER BY c_order ASC';
                            $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                            while(($row_section=mysqli_fetch_array($result_section))!=false)
                            {
                            $c_id=$row_section['id'];
                            $category_name=$row_section['name'];
                            $category_name=stripslashes($category_name);  
                            if(in_array($c_id,$p_c_signature_list)==true)
                            echo '<option  value="'.$c_id.'" selected> '.htmlentities($category_name,ENT_QUOTES).' </option>';
                            else
                            echo '<option  value="'.$c_id.'"> '.htmlentities($category_name,ENT_QUOTES).' </option>';
                            } 
                             
                           ?>
                         </select>
					</div>
					</div> 
                                      
					
					<div class="form-group ">
					<label for="to_date" class="control-label col-sm-2">Validity date for display in Staff/Student login <span class="text-danger" >*</span></label>
					<div class="col-sm-3">
					<input name="to_date" type="text"  class="form-control calendar"  id="to_date"  required value="<?PHP echo $p_to_date; ?>"  maxlength="10" />
					</div> 
					</div>  
					
					
                   		   <div class="form-group">
                                          <div class="col-sm-offset-2 col-sm-10">
										  <input type="hidden" name="edit_row_id" value="<?PHP   echo $edit_row_id ?>" />
                                            <?PHP if($p_c_status!=1) { ?> 
                                            <button class="btn btn-danger" name="Submit" type="submit" value="Save"><i class="uil uil-database  me-2"></i> Save</button>
                                            <?PHP } ?>
                                               <button class="btn btn-warning" name="Preview" type="button" value="Preview" onclick="callPreview(<?PHP   echo $edit_row_id ?>)"><i class="uil uil-process  me-2"></i> Preview</button>
                                             <button type="button" class="btn btn-sm btn-success padding_8" title="Trash"  id="btnSMS"  onClick="callSMS(<?PHP echo $edit_row_id?> )"><i class="uil uil-fast-mail  me-2"></i>  Send SMS </button> 
                                              
                                              <button class="btn btn-default" type="reset">Reset</button>
                                          </div>
                                      </div>

                                  </form>
                              </div>
                          </div>
                      </section>
					  </div>





									  <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.$_REQUEST['page'].'&search='.$_REQUEST['search'] ?>" ><i class="icon-arrow-left"></i> Back</a></div>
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

 <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker'].$basic_js_details_array['text_editor'].$basic_js_details_array['drop_down'];
  if($edit_row_id) { ?>
<script>
$(document).ready(function() {
    var copyto=$('#copy_to').val();
    console.log(copyto);
    if(copyto=="staff")
    {
        document.getElementById("staff_span").style.display="block"; 
    }
    else
    {
         document.getElementById("staff_span").style.display="none";
    }
 $('.multiple').multipleSelect({ filter: true });
 $('#copyto_staff').multipleSelect({  });
 
 $('.calendar').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
 
});
function callPreview(cid)
{
    window.open('circular_print_preview.php?cid='+cid,'popUpWindow','height=700,width=1000,top=o,left=0');
    
}

function stafflist(val1)
{
    // console.log(val);
    document.getElementById("staff_span").style.display="none";
    if(val1=="staff")
    {
        document.getElementById("staff_span").style.display="block";
    }
}

function call_scategory(rid,d_name)
{
    var dspan="staff_span";
    // var dspan="designation_"+rid;
    // console.log(rid);
    // console.log(typeof(d_name));
    
    if(d_name=="")
    {
        // console.log("working");
        document.getElementById(dspan).innerHTML=' <label>Staff</label><select name="copyto_staff[]" id="copyto_staff" class="form-control" multiple></select>';
        $('#copyto_staff').change(function(){}).multipleSelect({ });
    }
    
    var selectedValues = [];
      var selectElement = document.getElementById("copyto_dept");
      for (var i = 0; i < selectElement.options.length; i++) {
        if (selectElement.options[i].selected) {
          selectedValues.push(selectElement.options[i].value);
        }
      }
      if (selectedValues.length > 0) {
        //   console.log(selectedValues);
        //   var selectedValuesString = encodeURIComponent(JSON.stringify(selectedValues));
        var selectedValuesString = selectedValues.join(',');
          console.log(selectedValuesString);
        
        $.ajax({
    			type:"GET",
    			url:  "circular_edit_more.php?flag=4&rid="+rid+"&selectedValues="+selectedValuesString,
    			cache:false,
    			success:function(rsponse)
    				{
    				    
    				    // console.log(rsponse);
    				    if(rsponse)
    				    document.getElementById(dspan).innerHTML=rsponse;
    				    
    				    
    				    // $('#designation_'+rid).change(function(){}).multipleSelect({ });
    				    $('#copyto_staff').change(function(){}).multipleSelect({ });
    				}
    			});
      }
      
}

function callSMS(id)
{

  if(id)
  {
    dataString="sms_rid="+id+"&flag=1";
    $.ajax({
    type: "POST",
    url: "circular_edit_more.php",
    data: dataString,
     cache:false,
     async: false,
     success:function(response_text)
       {

           var response_arr=response_text.split( "^^^^^" );		
          alert(response_arr[0]);
          //  document.getElementById("btnSMS_"+response_arr[0]).style.display='none';
	
       }
 });
}
  }
 
</script>
  <?PHP } ?>


  </body>
</html>
