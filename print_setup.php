<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['delete']=='Confirm')
  {
  $confirm=$_POST['confirm'];
  $sql_query='UPDATE print_signature_tb SET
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


     $p_page_name_ref=$_POST['page_name_ref'];
     $p_page_name=$_POST['page_name'];
     $p_page_sname=$_POST['page_sname'];
     $p_page_category=$_POST['page_category'];
     $p_print_order=$_POST['print_order'];
     $p_page_note=$_POST['page_note'];
     $p_page_no=$_POST['page_no'];
     $p_row_count=$_POST['row_count'];
     $p_generated_by=$_POST['generated_by'];
     $p_footer=$_POST['footer'];
     $p_right_text=$_POST['right_text'];
     $p_body_title=$_POST['body_title'];



     $p_approved_by=$_POST['approved_by'];
     $p_approved_id=$_POST['approved_id'];
     $p_approved_name=$_POST['approved_name'];
     $p_approved_desig=$_POST['approved_desig'];

     $p_checked_by=$_POST['checked_by'];
     $p_checked_id=$_POST['checked_id'];
     $p_checked_name=$_POST['checked_name'];
     $p_checked_desig=$_POST['checked_desig'];

     $p_verified_by=$_POST['verified_by'];
     $p_verified_id=$_POST['verified_id'];
     $p_verified_name=$_POST['verified_name'];
     $p_verified_desig=$_POST['verified_desig'];

     $p_signature=$_POST['signature'];

     $p_sig_order=$_POST['sig_order'];
     $p_sig_name=$_POST['sig_name'];
     $p_sig_desig=$_POST['sig_desig'];
     $p_sig_format=$_POST['sig_format'];
     $p_sig_id=$_POST['sig_id'];


     $p_page_name=addslashes($p_page_name);
     $p_page_sname=addslashes($p_page_sname);
     $p_page_category=addslashes($p_page_category);
     $p_page_note=addslashes($p_page_note);
     $p_page_no=addslashes($p_page_no);
     $p_row_count=addslashes($p_row_count);
     $p_generated_by=addslashes($p_generated_by);
     $p_approved_by=addslashes($p_approved_by);
     $p_checked_by=addslashes($p_checked_by);
     $p_verified_by=addslashes($p_verified_by);
     $p_signature=addslashes($p_signature);
     $p_footer=addslashes($p_footer);
     $p_right_text=addslashes($p_right_text);
     $p_print_order=addslashes($p_print_order);
     $p_body_title=addslashes($p_body_title);


     $p_home_header=$_POST['home_header'];
     $p_inner_header=$_POST['inner_header'];
     $p_home_height=$_POST['home_height'];
     $p_inner_height=$_POST['inner_height'];

     $p_home_header=addslashes($p_home_header);
     $p_inner_header=addslashes($p_inner_header);
     $p_home_height=addslashes($p_home_height);
     $p_inner_height=addslashes($p_inner_height);



  if($p_page_name_ref=='add_new')
  {
  $sql_query="INSERT INTO print_setup_tb(title, sub_title, body_title, category, page_note, generated_by, approved_by, checked_by, verified_by, page_no, row_count, signature, footer, right_text, p_order, home_header, inner_header, home_height, inner_height,  created_dt, created_ip, created_by) VALUES ('$p_page_name', '$p_page_sname', '$p_body_title', '$p_page_category', '$p_page_note', '$p_generated_by', '$p_approved_by', '$p_checked_by', '$p_verified_by', '$p_page_no', '$p_row_count', '$p_signature', '$p_footer', '$p_right_text', '$p_print_order', '$p_home_header', '$p_inner_header', '$p_home_height', '$p_inner_height', '$a_user_dt', '$a_user_ip', '$a_username') ";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  if($result)
  {
  $sql_sel="SELECT id from print_setup_tb WHERE title='$p_page_name' AND created_dt='$a_user_dt' AND created_ip='$a_user_ip' AND created_by='$a_username' AND del=1 ORDER BY created_dt DESC";
  $result_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sel);
  $row_sel=mysqli_fetch_array($result_sel);
  $p_page_name_ref=$row_sel[0];
  }

  }
  else if($p_page_name_ref && is_numeric($p_page_name_ref))
  {
  $sql_change="UPDATE print_setup_tb SET
  title= '".$p_page_name."',
  sub_title= '".$p_page_sname."',
  body_title= '".$p_body_title."',
  category= '".$p_page_category."',
  page_note= '".$p_page_note."',
  generated_by= '".$p_generated_by."',
  approved_by= '".$p_approved_by."',
  checked_by= '".$p_checked_by."',
  verified_by= '".$p_verified_by."',
  page_no= '".$p_page_no."',
  row_count= '".$p_row_count."',
  signature= '".$p_signature."',
  footer= '".$p_footer."',
  right_text= '".$p_right_text."',
  p_order= '".$p_print_order."',
  home_header= '".$p_home_header."',
  inner_header= '".$p_inner_header."',
  home_height= '".$p_home_height."',
  inner_height= '".$p_inner_height."',
  updated_by= '".$a_username."',
  updated_ip= '".$a_user_ip."',
  updated_dt = '".$a_user_dt."'
   WHERE del =1 AND id= '".$p_page_name_ref."'";
  mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change);

  $sql_change="UPDATE print_signature_tb SET
  del=0, category='signature',
  updated_by= '".$a_username."',
  updated_ip= '".$a_user_ip."',
  updated_dt = '".$a_user_dt."'
   WHERE del =1 AND print_id= '".$p_page_name_ref."'";
  mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change);
  }
  if($p_page_name_ref && is_numeric($p_page_name_ref))
  {

  $p_approved_name=addslashes($p_approved_name);
  $p_approved_desig=addslashes($p_approved_desig);
  $p_approved_id=addslashes($p_approved_id);
  if($p_approved_id=='' && ($p_approved_name || $p_approved_desig))
  {
  $sql_query="INSERT INTO print_signature_tb(print_id, category , staff_name, staff_designation,  created_dt, created_ip, created_by) VALUES ('$p_page_name_ref','approved', '$p_approved_name', '$p_approved_desig',  '$a_user_dt', '$a_user_ip', '$a_username') ";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  else if($p_approved_id)
  {
  $sql_query='UPDATE print_signature_tb SET
  staff_name= "'.$p_approved_name.'",
  staff_designation= "'.$p_approved_desig.'",
  updated_by= "'.$a_username.'",
  updated_ip= "'.$a_user_ip.'",
  updated_dt = "'.$a_user_dt.'"
  where id ="'.$p_approved_id.'"';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }


   $p_checked_name=addslashes($p_checked_name);
   $p_checked_desig=addslashes($p_checked_desig);
   $p_checked_id=addslashes($p_checked_id);
   if($p_checked_id=='' && ($p_checked_name || $p_checked_desig))
   {
   $sql_query="INSERT INTO print_signature_tb(print_id, category , staff_name, staff_designation,  created_dt, created_ip, created_by) VALUES ('$p_page_name_ref','checked', '$p_checked_name', '$p_checked_desig',  '$a_user_dt', '$a_user_ip', '$a_username') ";
   $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
   }
   else if($p_checked_id)
   {
   $sql_query='UPDATE print_signature_tb SET
   staff_name= "'.$p_checked_name.'",
   staff_designation= "'.$p_checked_desig.'",
   updated_by= "'.$a_username.'",
   updated_ip= "'.$a_user_ip.'",
   updated_dt = "'.$a_user_dt.'"
   where id ="'.$p_checked_id.'"';
   $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
   }

   $p_verified_name=addslashes($p_verified_name);
   $p_verified_desig=addslashes($p_verified_desig);
   $p_verified_id=addslashes($p_verified_id);
   if($p_verified_id=='' && ($p_verified_name || $p_verified_desig))
   {
   $sql_query="INSERT INTO print_signature_tb(print_id, category , staff_name, staff_designation,  created_dt, created_ip, created_by) VALUES ('$p_page_name_ref','verified', '$p_verified_name', '$p_verified_desig',  '$a_user_dt', '$a_user_ip', '$a_username') ";
   $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
   }
   else if($p_verified_id)
   {
   $sql_query='UPDATE print_signature_tb SET
   staff_name= "'.$p_verified_name.'",
   staff_designation= "'.$p_verified_desig.'",
   updated_by= "'.$a_username.'",
   updated_ip= "'.$a_user_ip.'",
   updated_dt = "'.$a_user_dt.'"
   where id ="'.$p_verified_id.'"';
   $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
   }


  for($i=0;$i<sizeof($p_sig_name);$i++)
  {
  $p_sig_name[$i]=addslashes(trim($p_sig_name[$i]));
  $p_sig_desig[$i]=addslashes($p_sig_desig[$i]);
  $p_sig_order[$i]=addslashes($p_sig_order[$i]);
  $p_sig_id[$i]=addslashes($p_sig_id[$i]);
  $p_sig_format[$i]=addslashes($p_sig_format[$i]);

  if($p_sig_id[$i]=='' && ($p_sig_name[$i] || $p_sig_desig[$i]))
  {
  $sql_query="INSERT INTO print_signature_tb(print_id, category , staff_name, staff_designation, staff_order, print_format, created_dt, created_ip, created_by) VALUES ('$p_page_name_ref','signature', '$p_sig_name[$i]', '$p_sig_desig[$i]', '$p_sig_order[$i]', '$p_sig_format[$i]', '$a_user_dt', '$a_user_ip', '$a_username') ";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  else if($p_sig_id[$i])
  {
  $sql_query='UPDATE print_signature_tb SET
  staff_name= "'.$p_sig_name[$i].'",
  staff_designation= "'.$p_sig_desig[$i].'",
  staff_order= "'.$p_sig_order[$i].'",
  print_format= "'.$p_sig_format[$i].'",
  del= "1",
  updated_by= "'.$a_username.'",
  updated_ip= "'.$a_user_ip.'",
  updated_dt = "'.$a_user_dt.'"
  where id ="'.$p_sig_id[$i].'"';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  }
  }
  if($result)
  {
  $log_object=array($url_ref,'Update','Successful',$page_name,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
    $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are Updated...</div>';
  }



  }
}
if($p_page_name_ref==''){
$page_name=$_POST['page_name_ref'];
$page_name=addslashes($page_name);
$p_page_name_ref=$page_name;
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

  <section id="container" >

      <!--header start-->
      <?PHP   require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP   require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		  <?PHP   echo $breadcrumb_details ?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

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

          <div class="form-group ">
              <label for="page_name_ref" class="control-label col-sm-2">Header Title<span class="text-danger" >*</span></label>
              <div class="col-sm-3">
                  <select name="page_name_ref" type="text" class="form-control" id="page_name_ref"    onchange="this.form.submit()" >
                      <option value="">--Select One--</option>
                      <?PHP

             	     if($p_page_name_ref=="add_new")
             	     {
             		echo '<option value="add_new" selected="selected" >Add New</option>';
             		}
             		else
             		echo '<option value="add_new" >Add New</option>';
                    $pArr=array();

                    $sql_cat='SELECT DISTINCT(category) FROM print_setup_tb WHERE  del=1   ORDER BY category ASC';
                    $result_cat=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
                    while(($row_cat=mysqli_fetch_array($result_cat))!=false)
                    {

                         $ref_cat_ref=$row_cat[0];
                         $sql_section='SELECT * FROM print_setup_tb WHERE  del=1  AND category="'.$ref_cat_ref.'" ORDER BY p_order ASC';
                         $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                         $ref_cat_ref=stripslashes($ref_cat_ref);
                         if(mysqli_num_rows($result_section)>0){
                              echo '<optgroup label="'.$ref_cat_ref.'">';
                         while(($row_section=mysqli_fetch_array($result_section))!=false)
                         {
                 	 	 	$page_id=$row_section['id'];
                 			$page_title=$row_section['title'];
                 			$page_title=stripslashes($page_title);
                      		if(stripslashes($p_page_name_ref)==$page_id)
                      		{
                                   $pArr['id']=$row_section['id'];
                                   $pArr['title']=$row_section['title'];
                                   $pArr['sub_title']=$row_section['sub_title'];
                                   $pArr['body_title']=$row_section['body_title'];
                                   $pArr['p_order']=$row_section['p_order'];
                                   $pArr['category']=$row_section['category'];
                                   $pArr['page_note']=$row_section['page_note'];
                                   $pArr['generated_by']=$row_section['generated_by'];
                                   $pArr['approved_by']=$row_section['approved_by'];
                                   $pArr['checked_by']=$row_section['checked_by'];
                                   $pArr['verified_by']=$row_section['verified_by'];
                                   $pArr['page_no']=$row_section['page_no'];
                                   $pArr['row_count']=$row_section['row_count'];
                                   $pArr['signature']=$row_section['signature'];
                                   $pArr['footer']=$row_section['footer'];
                                   $pArr['right_text']=$row_section['right_text'];
                                   $pArr['home_header']=$row_section['home_header'];
                                   $pArr['inner_header']=$row_section['inner_header'];
                                   $pArr['home_height']=$row_section['home_height'];
                                   $pArr['inner_height']=$row_section['inner_height'];


                      		    echo '<option value="'.$page_id.'" selected="selected" >'.$page_id.' | '.$page_title.'</option>';
                      		}
                      		else
                      		    echo '<option value="'.$page_id.'" >'.$page_id.' | '.$page_title.'</option>';
                         }
                              echo '</optgroup>';
                         }
                   }

            ?>
                  </select>
              </div>
              <?PHP

             if($pArr['id'] || $p_page_name_ref=="add_new")
             {

             ?>
              <div class="col-sm-3"><input name="page_name" type="text" class="form-control" id="page_name" size="25" value="<?PHP echo $pArr['title'] ?>" placeholder="Header Title" /> </div>
              <?PHP } ?>
          </div>
          <?PHP

          if($pArr['id'] || $p_page_name_ref=="add_new")
          {

               $sql_section='SELECT * FROM  print_signature_tb WHERE print_id="'.$pArr['id'].'" AND category!="signature"  AND del!=0 ORDER BY staff_order ASC';
                $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                $aBy=array();
                while(($row_section=mysqli_fetch_array($result_section))!=false)
                {
                       $staff_category=$row_section['category'];
                       $aBy[$staff_category]['id']=$row_section['id'];
                       $aBy[$staff_category]['name']=$row_section['staff_name'];
                       $aBy[$staff_category]['desig']=$row_section['staff_designation'];
                  }

          ?>
          <div class="form-group ">
              <label for="page_sname" class="control-label col-sm-2">Header Sub Title</label>
              <div class="col-sm-3"><input name="page_sname" type="text" class="form-control" id="page_sname" size="25" value="<?PHP echo $pArr['sub_title'] ?>" /> </div>
          </div>
          <div class="form-group ">
              <label for="body_title" class="control-label col-sm-2">Content Title</label>
              <div class="col-sm-3"><input name="body_title" type="text" class="form-control" id="body_title" size="25" value="<?PHP echo $pArr['body_title'] ?>" /> </div>
          </div>

          <div class="form-group ">
              <label for="page_category" class="control-label col-sm-2">Category</label>
              <div class="col-sm-3"><input name="page_category" type="text" class="form-control" id="page_category" value="<?PHP echo $pArr['category'] ?>" /> </div>
                 <label for="print_order" class="control-label col-sm-1">Order</label>
                 <div class="col-sm-1"><input name="print_order" type="text" class="form-control" id="print_order" value="<?PHP echo $pArr['p_order'] ?>" /> </div>
          </div>

          <div class="form-group ">
              <label for="page_note" class="control-label col-sm-2">Note</label>
              <div class="col-sm-5"><textarea name="page_note" class="form-control" id="page_note"><?PHP echo $pArr['page_note'] ?></textarea> </div>
          </div>

          <div class="form-group ">
              <label   class="control-label col-sm-2">Page No</label>
              <div class="col-sm-3">
                   <label> <input name="page_no" type="radio"  id="page_no" value="none" <?PHP if($pArr['page_no']!='css' && $pArr['page_no']!='php') echo 'checked'  ?>  /> None </label>
                   <label> <input name="page_no" type="radio"  id="page_no" value="css" <?PHP if($pArr['page_no']=='css') echo 'checked'  ?>  /> Page: x </label>
                   <label> <input name="page_no" type="radio"  id="page_no" value="php" <?PHP if($pArr['page_no']=='php') echo 'checked'  ?>  /> Page: x of y </label>
          </div>
          </div>

          <div class="form-group ">
              <label for="row_count" class="control-label col-sm-2">No. of Row Per page</label>
              <div class="col-sm-1"><input name="row_count" type="text" class="form-control" id="row_count" value="<?PHP echo $pArr['row_count'] ?>" /> </div>
              <div class="col-sm-4" style="display:none;">Note: Mandatory for (page x of y)  </div>
          </div>



          <div class="form-group ">
              <label for="home_height" class="control-label col-sm-2">Height First Page</label>
              <div class="col-sm-1"> <input name="home_height" class="form-control" type="text" id="home_height" value="<?PHP echo $pArr['home_height'] ?>" /> </div>

              <label for="inner_height" class="control-label col-sm-2">Height Inner Page</label>
              <div class="col-sm-1"> <input name="inner_height" class="form-control" type="text" id="inner_height" value="<?PHP echo $pArr['inner_height'] ?>" /> </div>
          </div>


          <div class="form-group ">
              <label for="home_header" class="control-label col-sm-2">Header First Page</label>
              <div class="col-sm-1"><label> <input name="home_header" type="checkbox" id="home_header" value="1" <?PHP if($pArr['home_header']=='1') echo 'checked'  ?> /> Yes </label> </div>

              <label for="inner_header" class="control-label col-sm-2">Header Inner Page</label>
              <div class="col-sm-1"><label> <input name="inner_header" type="checkbox" id="inner_header" value="1" <?PHP if($pArr['inner_header']=='1') echo 'checked'  ?> /> Yes </label> </div>
          </div>

          <div class="form-group ">
              <label for="footer" class="control-label col-sm-2">Footer</label>
              <div class="col-sm-1"><label> <input name="footer" type="checkbox" id="footer" value="1" <?PHP if($pArr['footer']=='1') echo 'checked'  ?> /> Yes </label> </div>

              <label for="generated_by" class="control-label col-sm-2">Right Text</label>
              <div class="col-sm-1"><label> <input name="right_text" type="checkbox" id="right_text" value="1" <?PHP if($pArr['right_text']=='1') echo 'checked'  ?> /> Yes </label> </div>
          </div>

          <div class="form-group ">
              <label for="generated_by" class="control-label col-sm-2">Generated By</label>
              <div class="col-sm-3"><label> <input name="generated_by" type="checkbox" id="generated_by" value="1" <?PHP if($pArr['generated_by']=='1') echo 'checked'  ?> /> Yes </label> </div>
          </div>

          <div class="form-group ">
              <label for="approved_by" class="control-label col-sm-2">Approved By</label>
              <div class="col-sm-1"><label> <input name="approved_by" type="checkbox" id="approved_by" value="1" <?PHP if($pArr['approved_by']=='1') echo 'checked'  ?> /> Yes </label> </div>
              <div class="col-sm-3">
                   <input name="approved_id" type="hidden" id="approved_id" value="<?PHP echo $aBy['approved']['id'] ?>"  />
                   <input name="approved_name" type="text" class="form-control" id="approved_name" value="<?PHP echo $aBy['approved']['name'] ?>" placeholder="Name" /> </div>
              <div class="col-sm-3">
                   <input name="approved_desig" type="text" class="form-control" id="approved_desig" value="<?PHP echo $aBy['approved']['desig'] ?>" placeholder="Designation" /> </div>
          </div>

          <div class="form-group ">
              <label for="checked_by" class="control-label col-sm-2">Checked By</label>
              <div class="col-sm-1"><label> <input name="checked_by" type="checkbox" id="checked_by" value="1" <?PHP if($pArr['checked_by']=='1') echo 'checked'  ?> /> Yes </label> </div>
              <div class="col-sm-3">
                   <input name="checked_id" type="hidden" id="checked_id" value="<?PHP echo $aBy['checked']['id'] ?>"  />
                   <input name="checked_name" type="text" class="form-control" id="checked_name" value="<?PHP echo $aBy['checked']['name'] ?>" placeholder="Name" /> </div>
              <div class="col-sm-3">
                   <input name="checked_desig" type="text" class="form-control" id="checked_desig" value="<?PHP echo $aBy['checked']['desig'] ?>" placeholder="Designation" /> </div>
          </div>

          <div class="form-group ">
              <label for="verified_by" class="control-label col-sm-2">Verified By </label>
              <div class="col-sm-1"><label> <input name="verified_by" type="checkbox" id="verified_by" value="1" <?PHP if($pArr['verified_by']=='1') echo 'checked'  ?> /> Yes </label> </div>
              <div class="col-sm-3">
                   <input name="verified_id" type="hidden" id="verified_id" value="<?PHP echo $aBy['verified']['id'] ?>"  />
                   <input name="verified_name" type="text" class="form-control" id="verified_name" value="<?PHP echo $aBy['verified']['name'] ?>" placeholder="Name" /> </div>
              <div class="col-sm-3">
                   <input name="verified_desig" type="text" class="form-control" id="verified_desig" value="<?PHP echo $aBy['verified']['desig'] ?>" placeholder="Designation" /> </div>
          </div>



          <div class="form-group ">
              <label for="signature" class="control-label col-sm-2">Signature </label>
              <div class="col-sm-1"><label> <input name="signature" type="checkbox" id="signature" value="1" <?PHP if($pArr['signature']=='1') echo 'checked'  ?> /> Yes </label> </div>
          </div>




    <div class="form-group ">
    <div class="col-sm-10">
     <?PHP

     $subject_details='<table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
     <tr bgcolor="#CCCCCC">
     <td width="10%">Order</td>
     <td width="40%"> Name</td>
     <td width="40%"> Designation</td>
     <td width="10%"> Designation</td>
     <td width="10%"></td>
     </tr>';
     $sql_section='SELECT * FROM  print_signature_tb WHERE print_id="'.$pArr['id'].'" AND category="signature"  AND del!=0 ORDER BY staff_order ASC';
      $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
      if((mysqli_num_rows($result_section))==0)
      {
      $subject_details.='<tr>
        <td><input name="sig_order[]" type="text" class="form-control" id="sig_order[]" maxlength="6" value="1" /></td>
        <td><input name="sig_name[]" type="text" class="form-control" id="sig_name[]" maxlength="155" /></td>
        <td><input name="sig_desig[]" type="text" class="form-control" id="sig_desig[]" maxlength="70" /></td>
        <td><select name="sig_format[]" class="form-control" id="sig_format[]"><option value="">Normal</option><option value="small">Small</option><option value="medium">Normal+</option><option value="large">Normal++</option></select></td>
        <td></td>
        </tr>';
      }
      else
      {
      $count=0;
      $format_array=array("small"=>"Small", "meduim"=>"Normal+", "large"=>"Normal++");
        while(($row_section=mysqli_fetch_array($result_section))!=false)
        {
               $s_id=$row_section['id'];
               $staff_name=$row_section['staff_name'];
               $staff_designation=$row_section['staff_designation'];
               $staff_order=$row_section['staff_order'];
               $print_format=$row_section['print_format'];
               $staff_name=stripslashes($staff_name);
               $staff_designation=stripslashes($staff_designation);
               //$sub_category=stripslashes($sub_category);
$sub_category = stripslashes($sub_category ?? '');
               $print_format_select='<select name="sig_format[]" class="form-control" id="sig_format[]"><option value="">Normal</option>';
               foreach($format_array as $format_name => $format_label)
               {
                    if($print_format==$format_name)
                    $print_format_select.='<option value="'.$format_name.'" selected >'.$format_label.'</option>';
                    else
                    $print_format_select.='<option value="'.$format_name.'" >'.$format_label.'</option>';
               }
               $print_format_select.='</select>';

          $subject_details.='<tr >
          <td  ><input name="sig_order[]" type="text" class="form-control" id="sig_order[]" size="10" maxlength="6" value="'.$staff_order.'" /></td>
              <td  ><input name="sig_name[]" type="text" class="form-control" id="sig_name[]" size="30" maxlength="155"  value="'.$staff_name.'" />
            <input name="sig_id[]" type="hidden" class="form-control" id="sig_id[]"  value="'.$s_id.'" /> </td>
            <td  ><input name="sig_desig[]" type="text" class="form-control" id="sig_desig[]" size="20" maxlength="70"  value="'.$staff_designation.'" />  </td>
            <td>'.$print_format_select.'</td>
                 <td><a class="btn btn-sm btn-danger padding_8" title="Trash" data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$s_id.'\'"><i class="icon-trash " ></i></a> </td>
            </tr>';
          $count++;
        }
        }
     $subject_details.='</table>';

     echo $subject_details;
     ?>

                                          </div>
                                                             <div class="col-sm-10 text-right">
                                             <input name="button3" type="button" class="btn btn-sm btn-info" onclick="subject_addRow()" value="+" />  </div>
                                             </div>
								   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>
											  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                                          </div>
                                      </div>
<?PHP } ?>
                                  </form>
                              </div>
						  <?PHP   echo $report ?>
						   </div>
                      </section></div>    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>
<?PHP   echo $basic_js_details_array['basic']; ?>
<script>
//////////////////////////Row Add//////////////////////////
function subject_addRow()
{
     var tbl = document.getElementById('mySampleTable');
     var lastRow = tbl.rows.length;
     var iteration = lastRow;
     var row = tbl.insertRow(lastRow);
     var i=iteration-1;

     var cellTwo = row.insertCell(0);
     var el = document.createElement('input');
     el.type = 'text';
     el.className = 'form-control';
     el.name = 'sig_order[]';
     el.id = 'sig_order[]';
     el.value =iteration;
     cellTwo.appendChild(el);

     var cellTwo = row.insertCell(1);
     var el = document.createElement('input');
     el.type = 'text';
     el.className = 'form-control';
     el.name = 'sig_name[]';
     el.id = 'sig_name[]';
     cellTwo.appendChild(el);

     var cellTwo = row.insertCell(2);
     var el = document.createElement('input');
     el.type = 'text';
     el.className = 'form-control';
     el.name = 'sig_desig[]';
     el.id = 'sig_desig[]';
     cellTwo.appendChild(el);

     var cellTwo = row.insertCell(3);
     cellTwo.innerHTML='<select name="sig_format[]" class="form-control" id="sig_format[]"><option value="">Normal</option><option value="small">Small</option><option value="medium">Normal+</option><option value="large">Normal++</option></select>';

     var cellTwo = row.insertCell(4);
}
</script>
  </body>
</html>