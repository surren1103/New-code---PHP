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
$images_config=array();
$images_config=$output_config['images'];
$images_config_label = join($images_config,", ");

if($_SERVER['REQUEST_METHOD']=='POST')
{
/*** F5 ****/
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
/*** F5 ****/
  if($_POST['Submit']=='Submit')
  {
$u_page_title=$_POST['page_title'];
$u_page_desc=$_POST['page_desc'];
$u_page_category=implode(',', $_POST['page_category']); 
$u_page_title=addslashes($u_page_title);
$u_page_desc=addslashes($u_page_desc);
$u_page_category=addslashes($u_page_category); 

$upload_flag=1;
$attach_condition1 = $_FILES['attachment']['name'];
$attachment='';
/*********************Upload Condition One*********************/
if( $attach_condition1 !="")
{
$path_info = pathinfo($_FILES['attachment']['name']);
// remove escape characters from $_POST array
$fileSize = $_FILES['attachment']['size'];
$fileSize= $fileSize/1024;
if($fileSize<2050)
{
if (!in_array(strtolower($path_info['extension']),$images_config))//array('jpeg','gif','jpg')
{
//  die ("Cannot Upload This Type of File:: Only MS Word Format");
$upload_flag="0";
$report='<br><div class="alert alert-block alert-danger fade in"  id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please Upload '.$images_config_label.'...</div>';

}else{
// remove escape characters from $_POST array
$fileName = $_FILES['attachment']['name'];
//generate random number
$random_digit=date('dmyHis').rand('1000','9999').'.';
$new_file_name=$random_digit.strtolower($path_info['extension']);
$path= "files/committee/".$new_file_name;
if(copy($_FILES['attachment']['tmp_name'], $path))
{ 
$attachment =$new_file_name;
}
else
{
$upload_flag="0";
$report='<br><div class="alert alert-block alert-danger fade in"  id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> File upload error try again....</div>';
}
}//else condition for jpeg document file
}
else
{
$upload_flag="0";
$report='<br><div class="alert alert-block alert-danger fade in"  id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please Upload less than 2 MB file...</div>';
}
}
 
if($upload_flag==1){
$sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO t_committee(title, description, c_logo, c_category,  created_dt, created_ip, created_by ) VALUES ('$u_page_title', '$u_page_desc', '$attachment', '$u_page_category',  '$a_user_dt', '$a_user_ip', '$a_username' )");
if($sql_query)
{
  ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful',1,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are added...</div>';

}
}
}

}//f5
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

$hidden_to_date=date('d-m-Y');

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
			   <!-- Popup message-->
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                     <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

                    <div class="form-group ">
                   		 <label for="page_title" class="control-label col-sm-2">Name  <span class="text-danger">*</span></label>
                   		 <div class="col-sm-3"> <input name="page_title" type="text" class="form-control" maxlength="255" required/>
                   		 </div>
                    </div>  
					  
					   
                    <div class="form-group ">
                    <label for="page_desc" class="control-label col-sm-2">Activities <span class="text-danger">*</span></label>
                    <div class="col-sm-5"><textarea name="page_desc" class="form-control" rows="5"  id="elm2" required></textarea>
                    </div>
                    </div>

                    <div class="form-group">

                          <label class="control-label col-sm-2" for="attachment">Logo</label>
                          <div class="col-sm-5">
            <input class="form-control" id="attachment" name="attachment" type="file"  />
                    <span class="help-block">Support: <?PHP  echo $images_config_label ?></span>

                       </div>
                      </div>
                                  
                <div class="form-group "> 
				 <label  class="control-label col-sm-2">Category </label>
				 <div class="col-sm-8"> 
				 <?PHP 
				 	$sql_section = 'SELECT * FROM  t_client_master WHERE del=1  ORDER BY client_name ASC';
			$result_section = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
			$event_cat_list = '';
			$event_cat_array = array();
			while (($row_section = mysqli_fetch_array($result_section)) != false) {
				$c_id = $row_section['id'];
				$category_name = $row_section['client_name'];
				$category_name = stripslashes($category_name); 
				echo '<label>  <input   name="page_category[]" type="checkbox"    value="'.$c_id.'" /> '.$category_name.' </label> ';
			}
			?> 
                </div>
					  </div>
					  
                   		   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">


                                              <button class="btn btn-danger" name="Submit" type="submit" value="Submit">Save</button>
                                              <button class="btn btn-default" type="reset">Reset</button>
											  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                                          </div>
                                      </div>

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
 
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['text_editor'];?>
 
  </body>
</html>
