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
$sql_query='UPDATE journal_tb SET
	del= "0",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$confirm.'"  ';
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
if($result)
{
  mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE  journal_related_tb SET   del=0, updated_dt = "'.$a_user_dt.'", updated_ip = "'.$a_user_ip.'", updated_by = "'.$a_username.'" where event_id = "'.$confirm.'" and del =1');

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
 $journal_ref_id=$_POST['journal_ref_id'];
    $journal_title=$_POST['journal_title'];
    $short_title=$_POST['short_title'];
    $j_about=$_POST['j_about'];
    $j_volume=$_POST['j_volume'];
   $j_issue=$_POST['j_issue'];
    $j_editor=$_POST['j_editor'];
    $j_edit_team=$_POST['j_edit_team'];
    $hd_j_up_file = $_POST['hd_j_up_file'];
    
    $jid=$_POST['jid'];
    $j_art_type=$_POST['j_art_type'];
    $j_art_title=$_POST['j_art_title'];
    $j_art_author=$_POST['j_art_author'];
    $j_art_team=$_POST['j_art_team'];
   
$j_up_file_list = addslashes(implode(',', $hd_j_up_file));//combine 
    $hd_j_cover_pic = $_POST['hd_j_cover_pic'];
    
    
 /*********combine from and to date*************/
if($j_issue!=''){
$date_temp=explode(' to ',$j_issue);
$from_date=$date_temp[0];
$to_date=$date_temp[1];
$j_from_date=date('Y-m-d',strtotime($from_date));
$j_to_date=date('Y-m-d',strtotime($to_date));
}         

    $journal_ref_id=addslashes($journal_ref_id);
    $journal_title=addslashes($journal_title);
    $short_title=addslashes($short_title);
    $j_about=addslashes($j_about);
    $j_volume=addslashes($j_volume);
    $j_editor=addslashes($j_editor);
    $j_edit_team=addslashes($j_edit_team);

 
   if($j_issue!=''){
$date_temp=explode(' to ',$j_issue);
$from_date=$date_temp[0];
$to_date=$date_temp[1];
$from_date=date('Y-m-d',strtotime($from_date));
$to_date=date('Y-m-d',strtotime($to_date));
}

  $sql = 'UPDATE  journal_tb SET
  journal_ref_id = "'.$journal_ref_id.'",
  journal_title = "'.$journal_title.'",
  short_title = "'.$short_title.'",
  j_about = "'.$j_about.'",
  j_volume = "'.$j_volume.'",
  j_issue_from = "'.$j_from_date.'",
  j_issue_to = "'.$j_to_date.'",
  j_editor = "'.$j_editor.'",
  j_edit_team = "'.$j_edit_team.'", 
  j_up_file = "'.$j_up_file_list.'",
  j_cover_pic = "'.$hd_j_cover_pic.'",
  updated_dt = "'.$a_user_dt.'",
  updated_ip = "'.$a_user_ip.'",
  updated_by = "'.$a_username.'"
  where
  id = "'.$edit_row_id.'" and del =1  ';

$result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);

if($result)
{
    
  mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE  journal_related_tb SET   del=0, updated_dt = "'.$a_user_dt.'", updated_ip = "'.$a_user_ip.'", updated_by = "'.$a_username.'" where journal_id = "'.$edit_row_id.'" and del =1');
  

  for($x=0;$x<sizeof($j_art_type);$x++)
  {
      
 $j_art_type[$x]=addslashes($j_art_type[$x]);
  $j_art_title[$x]=addslashes($j_art_title[$x]);
  $j_art_author[$x]=addslashes($j_art_author[$x]);
  $j_art_team[$x]=addslashes($j_art_team[$x]);
    $j_art_file =addslashes($_POST['hd_j_art_file_'.$x]);
 
  if($jid[$x]!='')
  {
    $sql_insert2 = 'UPDATE  journal_related_tb SET
    j_art_type = "'.$j_art_type[$x].'",
    j_art_title = "'.$j_art_title[$x].'",
    j_art_author = "'.$j_art_author[$x].'",
    j_art_team = "'.$j_art_team[$x].'",
    j_art_file = "'.$j_art_file.'",
    del = "1",
    updated_dt = "'.$a_user_dt.'",
    updated_ip = "'.$a_user_ip.'",
    updated_by = "'.$a_username.'"
    where
    id = "'.$jid[$x].'"';
   }
   else
   {
  $sql_insert2="INSERT INTO journal_related_tb (journal_id ,j_art_type , j_art_title , j_art_author,j_art_team, j_art_file,created_dt, 	created_ip, 	created_by) VALUES('$edit_row_id', '$j_art_type[$x]',  '$j_art_title[$x]', '$j_art_author[$x]', '$j_art_team[$x]', '$j_art_file', '$a_user_dt', '$a_user_ip', '$a_username' )";
  }
 
  $result_2= mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_insert2);
  }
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
		<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['date_range']; ?>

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
										  $search_string=" AND ( journal_title LIKE '%".addslashes($_REQUEST['search'])."%' OR short_title LIKE '%".addslashes($_REQUEST['search'])."%' OR j_about LIKE '%".addslashes($_REQUEST['search'])."%' ) ";
                      $news_link_details="search=".addslashes($_REQUEST['search'])."&";
										}

										 $sql_section_region='SELECT id FROM  journal_tb WHERE del=1   '.$search_string.' ';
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
                                <th>Date </th>
                                <th>Journal RefId </th>
                                <th>Journal Title </th>
                                <th></th>

                              </tr>
                            </thead>
                            <tbody>
		<?PHP 
		$sql_section_region='SELECT * FROM  journal_tb WHERE del=1  '.$search_string.' ORDER BY id DESC LIMIT '.$start.','.$limit;
		$result_section_region=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region);
 $row_count= mysqli_num_rows($result_section_region);
 if($row_count>0){
		while(($row_section_region=mysqli_fetch_array($result_section_region))!=false)
	   {
			 $p_id = $row_section_region['id'];
			 $created_dt= $row_section_region['created_dt'];
			 $journal_ref_id= $row_section_region['journal_ref_id'];
			 $journal_title= $row_section_region['journal_title'];
			 $journal_title=stripslashes($journal_title);
		$journal_ref_id=stripslashes($journal_ref_id);
     
      $created_dt=date('d-m-Y',strtotime($created_dt));


$position_name=substr($position_name,0,-2);
                    echo '<tr class="odd gradeX" >
                                <td >'.$created_dt.'</td>
                                  <td >'.$journal_ref_id.'</td>
                                 <td >'.$journal_title.'</td>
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


              $sql_section='SELECT * FROM journal_tb WHERE  del=1 AND id="'.$edit_row_id.'"';
              $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
              $row_section=mysqli_fetch_array($result_section);
              $c_id=$row_section['id'];
              $journal_ref_id=$row_section['journal_ref_id'];
              $journal_title=$row_section['journal_title'];
              $short_title=$row_section['short_title'];
              $j_about=$row_section['j_about'];
              $j_volume=$row_section['j_volume'];
              $j_issue_from=$row_section['j_issue_from'];
              $j_issue_to=$row_section['j_issue_to'];
              $j_editor=$row_section['j_editor'];
              $j_edit_team=$row_section['j_edit_team'];
              $j_up_file=$row_section['j_up_file'];
              $j_cover_pic=$row_section['j_cover_pic'];


              $journal_ref_id=stripslashes($journal_ref_id);
              $journal_title=stripslashes($journal_title);
              $short_title=stripslashes($short_title);
              $j_about=stripslashes($j_about);
              $j_volume=stripslashes($j_volume);
              $j_edit_team=stripslashes($j_edit_team);
              
              
              if($j_issue_from!='0000-00-00')
              $j_issue_from=date('d-m-Y',strtotime($j_issue_from)).' to '.date('d-m-Y',strtotime($j_issue_to));
              else
              $j_issue_from='';
             

					}


					  ?>

				   <div class="form">

								 <div class="form-group ">
                          <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.$_REQUEST['page'].'&search='.$_REQUEST['search'] ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                    </div>
                      <div class="row">
                      <section class="panel">
                          <div class="panel-body">
						  <div class="form">
               <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
        <div class="row">
        <?PHP ////////////////////////////////Admission ////////////////////////////// ?>
        <div class="col-sm-12 student_container">
        <section class="panel r1">
        <header class="panel-heading">
       Journal
        </header>
        <div class="col-sm-6">
        <div class="form">
        <div class="form-group ">
        <label for="journal_ref_id" class="control-label col-sm-4">
            Journal Ref ID
        </label>
        <div class="col-sm-7">
          <input class="form-control" id="journal_ref_id" name="journal_ref_id" maxlength="20"  type="text" value="<?PHP     echo htmlentities($journal_ref_id, ENT_QUOTES) ?>"   />
        </div>
        </div>

        <div class="form-group ">
        <label for="journal_title" class="control-label col-sm-4">
            Journal Title
        </label>
        <div class="col-sm-7">
          <input class="form-control" id="journal_title" name="journal_title" maxlength="25"   type="text"  value="<?PHP     echo htmlentities($journal_title, ENT_QUOTES) ?>" />
        </div>
        </div>
         <div class="form-group ">
        <label for="short_title" class="control-label col-sm-4">
            Journal Short Title
        </label>
        <div class="col-sm-7">
          <input class="form-control" id="short_title" name="short_title" maxlength="25"   type="text" value="<?PHP     echo htmlentities($short_title, ENT_QUOTES) ?>"  />
        </div>
        </div>
         <div class="form-group ">
                    <label for="j_about" class="control-label col-sm-4">About Journal <span class="text-danger">*</span></label>
                    <div class="col-sm-8"><textarea name="j_about" class="form-control" rows="5"  id="elm2" required><?PHP     echo htmlentities($j_about, ENT_QUOTES) ?></textarea>
                    </div>
                </div>
       
         <div class="form-group ">
        <label for="j_volume " class="control-label col-sm-4">
            Journal Volume </label>
        <div class="col-sm-2">
          <input class="form-control" id="j_volume" name="j_volume" maxlength="5"   type="text" value="<?PHP     echo htmlentities($j_volume, ENT_QUOTES) ?>" />
        </div>
        </div>

      <div class="form-group ">
                     	<label for="i_from_to_date" class="control-label col-sm-4">Journal Issue<span class="text-danger" >*</span></label>
                     	<div class="col-sm-4"> 
                            <input name="j_issue" type="text"  class="form-control daterange_picker"  id="j_issue"  required value="<?PHP  echo $j_issue_from; ?>" autocomplete="off"   />
                       	</div>
                    </div>
        <div class="form-group ">
        <label for="j_editor" class="control-label col-sm-4">
         Journal Editor<span class="text-danger" >*</span>
        </label>
         <div class="col-sm-3">
						<select name="j_editor" id="j_editor" class="form-control " style="width:250px;"  required>
	                     <option value="" >--Select--</option>
                                <?PHP 
                                    $sql_cat="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) ORDER BY staff_id ASC";
  $result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
  while(($rows_cat = mysqli_fetch_array($result_cat)) !=false)
  {

        $d_cat_id=$rows_cat['id'];
  			$d_cat_staff_id=$rows_cat['staff_id'];
  			$d_cat_staff_title=$rows_cat['staff_title'];
  			$d_cat_staff_name=$rows_cat['staff_name'];
  			$d_cat_staff_initial=$rows_cat['staff_initial'];
				if($d_cat_staff_title)$d_cat_staff_title.='.';
  			$d_cat_staff_name=stripslashes(trim($d_cat_staff_title.$d_cat_staff_name.' '.$d_cat_staff_initial.' ' .'|'.' '.$d_cat_staff_id));
 if($d_cat_id==$j_editor)
 echo "<option value='$d_cat_id' selected>".htmlentities($d_cat_staff_name,ENT_QUOTES)."</option>";
else
 echo "<option value='$d_cat_id' >".htmlentities($d_cat_staff_name,ENT_QUOTES)."</option>";
  
                                }
                                ?>
                            </select>
                             </div>
                    </div>
         <div class="form-group ">
        <label for="j_edit_team" class="control-label col-sm-4">
           Journal Editorial Team
        </label>
        <div class="col-sm-7">
     <textarea name="j_edit_team" class="form-control" id="j_edit_team"><?PHP  echo $j_edit_team; ?></textarea>
        </div>
        </div>
           <div class="form-group ">
                    <label for="j_up_file" class="control-label col-sm-4">Journal Upload
</label>
                    <div class="col-sm-7">
                    <input name="tattach" type="file" class="form-control multi_upload" id="j_up_file"  multiple="true"  /><span id="progress_j_up_file" ></span><span id="panel_j_up_file"></span>
                    
              <?PHP 
          $f_general_attach_li = '';
       
               if ($j_up_file !="") {
               $f_general_attachment_lis = explode(',', j_up_file);
       for ($w = 0; $w < sizeof($f_general_attachment_lis); $w++) {
                   $f_general_attach_li .= '
<div id="f_general_att_' . $w . '" class="attach_img" >
<input type="hidden" name="hd_j_up_file[]" value="' . $f_general_attachment_lis[$w] . '" /> 
' . (trim($f_general_attachment_lis[$w]) ? '<a href="files/journal/' . $f_general_attachment_lis[$w] . '" target="_blank">' . substr($f_general_attachment_lis[$w],-8) . '</a>'  : '') . '
<span class="a_remove" onclick="callFileUploaderRemove(\'f_general_att_' . $w . '\')"><i class="icon-remove" >remove</i></span>
</div>';
               }
           }  echo $f_general_attach_li;   
  
            ?>                      
                    </div>
                </div>
        <div class="form-group ">
                    <label for="j_cover_pic" class="control-label col-sm-4">Journal Cover Page Upload
</label>
                    <div class="col-sm-7">
                        
                    <input name="tattach" type="file" class="form-control single_upload" id="j_cover_pic"  /><span id="progress_j_cover_pic"></span><span id="panel_j_cover_pic"></span>
                     <?PHP 
             if ($j_cover_pic !="") {
                echo '
<div id="photo_f" class="attach_img" >
<input type="hidden" name="hd_j_cover_pic" value="' . $j_cover_pic . '" /> 
<a href="files/journal/' . $j_cover_pic . '" target="_blank"> <img src="files/journal/' . $j_cover_pic . '" class="img_photo" width="90" height="60" /> </a>  
<span class="a_remove" onclick="callFileUploaderRemove(\'photo_f\')"><i class="icon-remove">remove</i></span> 
</div>';
         }
            ?>    
            
                    </div>
                </div>
          </div>
          </div>
          </section>
          </div>

        </div>
        
        <div class="row">
          <?PHP ////////////////////////////////Journal Articles ////////////////////////////// ?>
          <div class="col-sm-12 student_container2">
          <section class="panel">
          <header class="panel-heading">
          Journal Articles
          </header>
            <div class="col-sm-12">
          <div class="form">
          <div class="form-group ">
            <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="articleTable">
             <tr bgcolor="#CCCCCC">
             <td width="5%" >S.No.</td>
             <td width="20%" > Article Type</td>
             <td width="30%" > Article Title</td>
             <td width="15%"  nowrap> Article Author</td>
             <td width="15%"  nowrap>Article Team</td>
             <td width="15%"  nowrap>Article Upload</td>
             </tr>
             <?PHP   
$temp_dropdown_details='';
$temp_dropdown_details_array = array();
$sql_section='SELECT * FROM  edu_setup_tb WHERE category="Article Type"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
		$s_id=$row_section['id'];
		$category_name=$row_section['category_name'];
		$category_sname=$row_section['category_sname'];
		$category_name=stripslashes($category_name);
		$category_sname=stripslashes($category_sname);
		$temp_dropdown_details.='<option value='.$s_id.' >'.htmlentities($category_name,ENT_QUOTES).'</option>';
		 $temp_dropdown_details_array[$s_id] = $category_name;
} 

$staff_dropdown_details='';
$staff_dropdown_details_array= array();
 $sql_cat="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) ORDER BY staff_id ASC";

  $result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
  while(($rows_cat = mysqli_fetch_array($result_cat)) !=false)
  {
            $d_cat_id=$rows_cat['id'];
  			$d_cat_staff_id=$rows_cat['staff_id'];
  			$d_cat_staff_title=$rows_cat['staff_title'];
  			$d_cat_staff_name=$rows_cat['staff_name'];
  			$d_cat_staff_initial=$rows_cat['staff_initial'];
		if($d_cat_staff_title)$d_cat_staff_title.='.';
  			$d_cat_staff_name=stripslashes(trim($d_cat_staff_title.$d_cat_staff_name.' '.$d_cat_staff_initial.' ' .'|'.' '.$d_cat_staff_id));
  	$staff_dropdown_details.='<option value='.$d_cat_id.' >'.htmlentities($d_cat_staff_name,ENT_QUOTES).'</option>';
  		 $staff_dropdown_details_array[$d_cat_id] = $d_cat_staff_name;
  }

           
                   $sql_section='SELECT * FROM journal_related_tb WHERE  del=1 AND journal_id="'.$c_id.'" ORDER BY id ASC';
                   $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                   if(mysqli_num_rows($result_section)>0)
                   {
                   $check=0;
                   while(($row_section=mysqli_fetch_array($result_section))!=false)
                   {
                   $j_id=$row_section['id'];
                   $j_art_type=$row_section['j_art_type'];
                   $j_art_title=$row_section['j_art_title'];
                   $j_art_author=$row_section['j_art_author'];
                   $j_art_team=$row_section['j_art_team'];
                   $j_art_file=$row_section['j_art_file'];

                   $j_art_title=stripslashes($j_art_title);
                   $j_art_team=stripslashes($j_art_team);
                   
        /*************************articletype *************************/
              $temp_dropdown_details1 = '';
                foreach ($temp_dropdown_details_array as $oid => $otitle) {
                    if ($j_art_type == $oid)
                        $temp_dropdown_details1 .= '<option value="' . $oid . '" selected>' . $otitle . '</option>';
                    else
                        $temp_dropdown_details1 .= '<option value="' . $oid . '">' . $otitle . '</option>';
                }
     /*************************staff id *************************/
              $staff_dropdown_details1 = '';
            foreach ($staff_dropdown_details_array as $oid => $otitle) {
            if ($j_art_author == $oid)
                $staff_dropdown_details1 .= '<option value="' . $oid . '" selected>' . $otitle . '</option>';
            else
                $staff_dropdown_details1 .= '<option value="' . $oid . '">' . $otitle . '</option>';
                }
    /******************************attach********************************/
        if (trim($j_art_file) !='') {
                $journal_gallery = '
                     <div id="journal_link_'.$check.'" class="attach_img" >
                     <input type="hidden" name="hd_j_art_file_'.$check.'" value="' . $j_art_file . '" /> 
                     <span class="a_remove" onclick="callRemoveWGI(\'journal_link_'.$check.'\')"><i class="icon-remove"></i></span>
                     <a href="files/journal/'.$j_art_file.'" target="_blank" >Click Here <br> to view file</a>
                     </div>';
                }
                   
                   echo '<tr>
                   <td height="30" valign="middle" nowrap="nowrap" ><label>'.($check+1).'</label></td>
                   <td valign="middle" nowrap="nowrap">
                  <input name="jid[]" type="hidden" class="input" id="jid[]" value="'.$j_id.'" />
                  <select name="j_art_type[]" id="j_art_type_'.$check.'" class="form-control"><option value="">--Sel--</option>'.$temp_dropdown_details1.'</select></td>
                  <td valign="middle" nowrap="nowrap"><input name="j_art_title[]" id="j_art_title_'.$check.'" class="form-control" type="text" maxlength="155" value="'.$j_art_title.'" /></td>
                   <td valign="middle" nowrap="nowrap"><select name="j_art_author[]" id="j_art_author_'.$check.'" class="form-control"><option value="">--Sel--</option>'.$staff_dropdown_details1.'</select></td>
                    <td valign="middle" nowrap="nowrap"><textarea name="j_art_team[]" id="j_art_team_'.$check.'" class="form-control">'.$j_art_team.'</textarea></td>
                   <td valign="middle" nowrap="nowrap"> <input type="file" name="tattach" id="j_art_file_'.$check.'" class="form-control single_pdf_upload" /><span id="progress_j_art_file_'.$check.'"></span></td>
              <td id="panel_j_art_file_'.$check.'">'.$journal_gallery.'</td>
                   </tr>';
                   $check++;

                   }
                   }
                   else
                   {
                   echo '<tr>
                   <td height="30" valign="middle" nowrap="nowrap" ><label>1</label></td>
                   <td valign="middle" nowrap="nowrap"> <select name="j_art_type[]" id="j_art_type_0" class="form-control"><option value="">--Sel--</option>'.$temp_dropdown_details.'</select> </td>
                    <td valign="middle" nowrap="nowrap"><input name="j_art_title[]" id="j_art_title_0" class="form-control" type="text" maxlength="155"  /></td>
                   <td valign="middle" nowrap="nowrap"><select name="j_art_author[]" id="j_art_author_0" class="form-control"><option value="">--Sel--</option>'.$staff_dropdown_details.'</select></td>
                    <td valign="middle" nowrap="nowrap"><textarea name="j_art_team[]" id="j_art_team_0" class="form-control">0</textarea></td>
                  <td valign="middle" nowrap="nowrap"> <input type="file" name="tattach" id="j_art_file_0" class="form-control single_pdf_upload" /><span id="progress_j_art_file_0"></span></td>
            
                   </tr>';
                   }

                   ?>
            
           </table>

          <div class="col-sm-12 text-right">
            <input name="button3" type="button" class="btn btn-sm btn-info" onclick="addNewRow()" value="+" />
          </div>
          </div>



          <div class="form-group ">
          <label  class="control-label col-sm-5">
          </label>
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
                <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Update">Save</button>
                <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                <input type="hidden" name="edit_row_id" value="<?PHP   echo $edit_row_id ?>" />
          </div>
          </section>
          </div>
        </div>
        <input type="hidden" id="e_hd_article" value="<?PHP echo $temp_dropdown_details ?> "/> 
         <input type="hidden" id="e_hd_staff"  value="<?PHP echo $staff_dropdown_details ?> "/>
        </form>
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


              </div>



          </section>
      </section>
      <!--main content end-->
  </section>


     </section>
<span id="update_script">  </span>
<?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker'].$basic_js_details_array['text_editor'].$basic_js_details_array['date_range'];?>

<script src="js/fileUploader.js"></script>
   <script>
   $(function() {
    /***from & to combine******/ 
    $('#j_issue').daterangepicker({
    });
    callFileUploaderInit();

 });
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
       
      function addNewRow()
{
	var tbl = document.getElementById('articleTable');
	var lastRow = tbl.rows.length;
	var iteration = lastRow;
	var row = tbl.insertRow(lastRow);
	row.style.verticalAlign ='top';
	row.style.height ='30px';

	var i=iteration-1;
	var cellTwo = row.insertCell(0);
	cellTwo.innerHTML = iteration;

var cellTwo = row.insertCell(1);
	cellTwo.innerHTML='<select name="j_art_type[]" id="j_art_type[]" class="form-control edu_select"><option value="">--Sel--</option>'+document.getElementById('e_hd_article').value+'</select>';

  var cellTwo = row.insertCell(2);
cellTwo.innerHTML='<input name="j_art_title[]" id="j_art_title[]" class="form-control" type="text"  maxlength="155" />';

var cellTwo = row.insertCell(3);
cellTwo.innerHTML='<select name="j_art_author[]" id="j_art_author[]" class="form-control edu_select"><option value="">--Sel--</option>'+document.getElementById('e_hd_staff').value+'</select>';


  var cellTwo = row.insertCell(4);
  cellTwo.innerHTML='<textarea name="j_art_team[]" id="j_art_team[]" class="form-control" ></textarea>';

 var cellTwo = row.insertCell(5);
    cellTwo.innerHTML = '<input type="file" name="tattach" id="j_art_file_' + i + '" class="form-control single_pdf_upload" /><span id="progress_j_art_file_' + i + '"></span>';
    
  var cellTwo = row.insertCell(6);
    cellTwo.id='panel_j_art_file_' + i;
    cellTwo.innerHTML = '';
    
      callFileautoUploaderPDF('j_art_file_'+i,'single');

} 
       
           
        function callFileUploaderInit() { 
            $( ".single_upload" ).each(function( index ) {
              var fId = $( this ).attr('id');
              callFileautoUploader(fId,'single');
            });
             $( ".single_pdf_upload" ).each(function( index ) {
              var fId = $( this ).attr('id');
              callFileautoUploaderPDF(fId,'single');
            });
         /*   $( ".multi_upload" ).each(function( index ) {
              var fId = $( this ).attr('id');
              callFileautoUploader(fId,'multi');
            });*/
          //  callFileautoUploader1("mattach",'multi')
            callFileautoUploaderPDF('j_up_file','multiple');
            //callFileautoUploaderPDF(fId,'single');

        }
        function callFileUploaderRemove(fId) {
            $('#' + fId).remove();
        }
        function callFileautoUploader(fId,ftype) {

        $('#' + fId).change(function () {

        $(this).simpleUpload("journal_upload_more.php", {

            allowedExts: ["jpg", "jpeg", "png", "gif" ], 
            maxFileSize: 51000000, //5MB in bytes 
            data: {   flag: 2  },
            start: function (file) { 
                $('#progress_' + fId).html(""); 
            }, 
            progress: function (progress) { 
                if(progress<100)
                $('#progress_' + fId).html("<p class='text-loading'>Uploading: " + Math.round(progress) + "%</p>");
                else
                $('#progress_' + fId).html("<p class='text-loading'>Loading...</p>");
            }, 
            success: function (data) { 
                $('#progress_' + fId).html("");
                var fid = 'success_' + parseInt(Math.random() * (99999 - 10001) + 10001);
                if (data.success == true) {    
                    var tdata = ' <div id="' +fid+ '" class="attach_img" >' +
                     '<input type="hidden" name="hd_' +fId + (ftype=='single'?'':'[]')+ '" value="' + data.fileUrl+ '" /> ' +
                     '<span class="a_remove" onclick="callRemoveWGI(\'' + fid + '\')"><i class="icon-remove"></i></span>' +
                     '<img src="files/journal/' + data.fileUrl+ '"  width="120px" height="120px" />' +
                     '</div>'; 
                    if(ftype=='single') 
                        $('#panel_' + fId).html(tdata); 
                    else
                        $('#panel_' + fId).append(tdata);  
                  } else if (data.success == false) {
                      var tdata='<div id="' + fid + '" class="template-gallery"><span style="color:#FF0000;">' + data.error + ": " + data.message + " <a href='#' onclick='callFileUploaderRemove(\"" + fid + "\")'>Clear</a></span></div>";
                      if(ftype=='single') 
                        $('#panel_' + fId).html(tdata); 
                      else
                        $('#panel_' + fId).append(tdata);
                }
            }, 
            error: function (error) {  
                 var fid = 'error_' + parseInt(Math.random() * (99999 - 10001) + 10001);
                 var tdata='<div id="' + fid + '" class="template-gallery"><span style="color:#FF0000;">' + error.name + ": " + error.message + " <a href='#' onclick='callFileUploaderRemove(\"" + fid + "\")'>Clear</a></span></div>";
                 if(ftype=='single') 
                    $('#panel_' + fId).html(tdata); 
                 else
                    $('#panel_' + fId).append(tdata); 
            } 
        }); 
    });
}

function callRemoveWGI(gid) {
            $('#' + gid).remove();
        }

        function callFileautoUploaderPDF(fId,ftype) {

        $('#' + fId).change(function () {

        $(this).simpleUpload("journal_upload_more.php", {

            allowedExts: ["doc", "docx", "pdf" ], 
            maxFileSize: 5242881, //5MB in bytes 
            data: {   flag: 3  },
            start: function (file) { 
                $('#progress_' + fId).html(""); 
            }, 
            progress: function (progress) { 
                if(progress<100)
                $('#progress_' + fId).html("<p class='text-loading'>Uploading: " + Math.round(progress) + "%</p>");
                else
                $('#progress_' + fId).html("<p class='text-loading'>Loading...</p>");
            }, 
            success: function (data) { 
                $('#progress_' + fId).html("");
                var fid = 'success_' + parseInt(Math.random() * (99999 - 10001) + 10001);
                if (data.success == true) {    
                    var tdata = ' <div id="' +fid+ '" class="attach_img" >' +
                     '<input type="hidden" name="hd_' +fId + (ftype=='single'?'':'[]')+ '" value="' + data.fileUrl+ '" /> ' +
                     '<a href="files/journal/' + data.fileUrl+ '" target="_blank" >Click Here <br> to view file</a>' +
                     '<span class="a_remove" onclick="callFileUploaderRemove(\'' + fid + '\')"><i class="icon-remove">remove</i></span>' +
                     '</div>'; 
                    if(ftype=='single') 
                        $('#panel_' + fId).html(tdata); 
                    else
                        $('#panel_' + fId).append(tdata);  
                  } else if (data.success == false) {
                      var tdata='<div id="' + fid + '" class="template-gallery"><span style="color:#FF0000;">' + data.error + ": " + data.message + " <a href='#' onclick='callFileUploaderRemove(\"" + fid + "\")'>Clear</a></span></div>";
                      if(ftype=='single') 
                        $('#panel_' + fId).html(tdata); 
                      else
                        $('#panel_' + fId).append(tdata);
                }
            }, 
            error: function (error) { 
                 $('#progress_' + fId).html("");
                 var fid = 'error_' + parseInt(Math.random() * (99999 - 10001) + 10001);
                 var tdata='<div id="' + fid + '" class="template-gallery"><span style="color:#FF0000;">' + error.name + ": " + error.message + " <a href='#' onclick='callFileUploaderRemove(\"" + fid + "\")'>Clear</a></span></div>";
                 if(ftype=='single') 
                    $('#panel_' + fId).html(tdata); 
                 else
                    $('#panel_' + fId).append(tdata); 
            } 
        }); 
    });
}  
   </script>




  </body>
</html>
