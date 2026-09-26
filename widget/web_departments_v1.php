<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
 
include('widget.php');
 $page_type_ref='Page2';  
 
$file = file_get_contents($bs_site_url.'/dpart/', true);
 
$file_config=(array) json_decode($file, true); 
$department_config=$file_config['department'];

 

if($_SERVER['REQUEST_METHOD']=='POST')
{
     error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
          $host="localhost"; // Host name
          $username_db="apdchedu_webapp"; // mysqli username
          $password_db="Qw4)u[cdgTSE"; // mysqli password
          $db_name="apdchedu_webapp"; // Database name
          //Connect to server and select database.
          mysqli_connect("$host", "$username_db", "$password_db")or die("cannot connect to server");
          mysqli_select_db("$db_name")or die("cannot select DB");
       
if($_POST['Submit']=='Save')
{
$page_type=$page_type_ref;
$page_title=$_POST['page_title'];
$new_page_title=$_POST['new_page_title'];
$page_order=$_POST['page_order'];
$description=$_POST['description'];
$post_option=$_POST['post_option'];
$department=$_POST['department'];
$post_on=$_POST['post_on'];


$page_type=addslashes($page_type);
$page_title=addslashes($page_title);
$new_page_title=addslashes($new_page_title);
$page_order=addslashes($page_order);
$description=addslashes($description);
$department=addslashes($department); 
$description=str_replace("../images/",$bs_site_url."/images/",$description);
	

if($post_on!='')
$post_on=date('Y-m-d',strtotime($post_on));

//$h_link=parseurlString($new_page_title); 
$link_flag=0;
$counter=1;
$page_link='';
$page_link1=$h_link;
if($page_title!='' && $page_title!='Add New Page')
$title_srch=' AND id!="'.$page_title.'" ';
else
$title_srch='';

do
{
$sql_check = 'SELECT id FROM web_pages WHERE del=1 AND page_link="'.$page_link1.'" AND page_type="'.$page_type.'" '.$title_srch.' ';
$result_check = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_check);
if(mysqli_num_rows($result_check)==0)
{
$link_flag=1;
$page_link=$page_link1;
}
else
{
$page_link1=$h_link.$counter;
$counter++;
}
}while($link_flag!=1);


if($page_title=='Add New Page')
{


$sql_query="INSERT INTO web_pages(page_type, page_title, page_order, page_link, page_content, post_now, page_enable, page_ref, created_dt, created_ip, created_by) VALUES ('$page_type', '$new_page_title', '$page_order', '$page_link','$description', '$post_on', '$post_option', '$department', '$a_user_dt', '$a_user_ip', '$a_username') ";
$opt='Add';
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
$sql_cat= 'SELECT id FROM web_pages WHERE del=1 AND page_link="'.$page_link.'" AND page_type="'.$page_type.'" AND created_dt="'.$a_user_dt.'" AND created_ip="'.$a_user_ip.'" AND created_by="'.$a_username.'" ';
$result_cat= mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
$rows_cat = mysqli_fetch_array($result_cat);
$page_title_ref=$rows_cat['id'];	
}
else
{
$sql_query='UPDATE web_pages SET 
	page_title= "'.$new_page_title.'",
	page_order= "'.$page_order.'",
	page_content= "'.$description.'",
        page_link= "'.$page_link.'",	
	post_now="'.$post_on.'",
	page_enable= "'.$post_option.'",
	page_ref= "'.$department.'",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$page_title.'"';
$opt='Update';
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
$page_title_ref=$page_title;
}
 
if($result)
{
$report='<br><div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,$opt,'Successful',$new_page_title,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,$opt,'Unsuccessful',$new_page_title,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}							  

}
else
{
 
$page_title_ref=$_POST['page_title'];
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$page_title_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);	
}
}
else
{
if($_SERVER['REQUEST_METHOD']=='GET' && $_REQUEST['r']=='config' && $_REQUEST['i'] && is_numeric($_REQUEST['i']) )
$page_title_ref=$_REQUEST['i'];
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
          $host="localhost"; // Host name
          $username_db="apdchedu_webapp"; // mysqli username
          $password_db="Qw4)u[cdgTSE"; // mysqli password
          $db_name="apdchedu_webapp"; // Database name
          //Connect to server and select database.
          mysqli_connect("$host", "$username_db", "$password_db")or die("cannot connect to server");
          mysqli_select_db("$db_name")or die("cannot select DB");

	echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>
	
	<link rel="stylesheet" type="text/css" href="assets/dropdowncheck/css/jquery-ui-dropdown.css" /> 
  </head>

  <body>

  <section id="container" class="">
      <!--header start-->
      <?PHP 
      error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
$host="localhost"; // Host name
$username_db="apdchedu_cisapp"; // mysqli username
$password_db="Qw4)u[cdgTSE"; // mysqli password
$db_name="apdchedu_cisapp"; // Database name
mysqli_connect($host, $username_db, $password_db)or die("cannot connect to server");
mysqli_select_db($db_name)or die("cannot select DB");


require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP  require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		     <?PHP  echo $breadcrumb_details ;	?>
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

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post"  enctype="multipart/form-data">


									<div class="form-group ">
                                          <label for="page_title" class="control-label col-sm-2">Page Title<span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
										  <select class="form-control  input-sm" name="page_title" id="page_title"  required  onchange="this.form.submit()">
										  
			<option value="">--Page Name--</option>
			<?PHP  
												 
			   error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
          $host="localhost"; // Host name
          $username_db="apdchedu_webapp"; // mysqli username
          $password_db="Qw4)u[cdgTSE"; // mysqli password
          $db_name="apdchedu_webapp"; // Database name
          //Connect to server and select database.
          mysqli_connect("$host", "$username_db", "$password_db")or die("cannot connect to server");
          mysqli_select_db("$db_name")or die("cannot select DB");
          
			$page_name_ref='';
			$page_link_ref='';
			$page_order_ref='';
			$page_content_ref='';
			$page_dept_ref='';
			$c1=' checked="checked" ';
			$c2='';
			$c3='';
			$style_display=' display:none; ';
			$post_option_ref=date('d-m-Y');
			$save_draft_ref='';			 
			if($page_type_ref!='')
			{	
				
			$sql_cat = 'SELECT * FROM web_pages WHERE page_type="'.$page_type_ref.'" order by page_order ASC ';
			$result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
			while(($rows_cat = mysqli_fetch_array($result_cat)) != false)
			{
				$id_1=$rows_cat['id'];	
				$page_title_1=$rows_cat['page_title'];
				$page_title_1=stripslashes($page_title_1);
				if($page_title_ref==$id_1)
				{
				
				$page_order_1=$rows_cat['page_order'];
				$page_link_1=$rows_cat['page_link'];
				$page_content_1=$rows_cat['page_content'];
				$post_now_1=$rows_cat['post_now'];
				$page_enable_1=$rows_cat['page_enable'];
				$page_dept_ref=$rows_cat['page_ref'];
				
				$page_name_ref=$page_title_1;
				$page_order_ref=$page_order_1;
				$page_link_ref=$page_link_1;
				$page_content_ref=stripslashes($page_content_1);
				$save_draft_ref=$page_enable_1;
				
				if($post_now_1!='0000-00-00')
				$post_option_ref=date('d-m-Y',strtotime($post_now_1));
				
				if($save_draft_ref==0)
				{
				$c2=' checked="checked" ';
				$c1='';
				$style_display=' display:none; ';
}

							
				echo "<option value='$id_1' selected='selected'>$page_title_1</option>";
				}
				else
				echo "<option value='$id_1'>$page_title_1</option>";
			    }
				if($page_title_ref=='Add New Page')
				{	
					echo "<option value='Add New Page' selected='selected'>Add New Page</option>";
					$page_order_ref=mysqli_num_rows($result_cat)+1;
				}
				else
					echo "<option value='Add New Page'>Add New Page</option>";
			}
			?>
			</select>
			
			
                                              
                                          </div>
										  <div class="col-sm-6"  id="submit_button"><input class="form-control" id="new_page_title" name="new_page_title" type="test" required value="<?PHP  echo $page_name_ref ?>" autocomplete="off" /> </div> 
                                      </div>
									  <div class="form-group ">
                                          <label for="page_link" class="control-label col-sm-2">Page Order<span class="text-danger" >*</span></label>
                                          <div class="col-sm-2">
                                              <input class="form-control" id="page_order" name="page_order" type="test" autocomplete="off" value="<?PHP  echo $page_order_ref ?>" required />
                                          </div>
										  
                                      </div>

																			
									   <div class="form-group ">
                    <label for="department" class="control-label col-sm-2">Department </label>
                    <div class="col-sm-3">
									 
											<select class="form-control  input-sm" name="department" id="department"  required >
										   	<option value="">--Department--</option>
												<?PHP
												   error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
$host="localhost"; // Host name
$username_db="apdchedu_cisapp"; // mysqli username
$password_db="Qw4)u[cdgTSE"; // mysqli password
$db_name="apdchedu_cisapp"; // Database name
mysqli_connect($host, $username_db, $password_db)or die("cannot connect to server");
mysqli_select_db($db_name)or die("cannot select DB");
												foreach($department_config as $d_list)
												{
													if($page_dept_ref==$d_list['id'])
													echo '<option value="'.$d_list['id'].'" selected>'.$d_list['title'].'</option>';
													else
													echo '<option value="'.$d_list['id'].'">'.$d_list['title'].'</option>';
												}
												?>
											</select>
                    </div>
                </div>
																			
									   <div class="form-group ">
                                          <label for="elm2" class="control-label col-sm-2">Description</label>
                                          <div class="col-sm-10">
                                               <textarea name="description" id="elm2" class="form-control" ><?PHP  echo $page_content_ref ?></textarea>
                                          </div>
                                      </div>
									   
									  	<div class="form-group">
									
                                      <label class="control-label col-sm-2" for="inputSuccess">Post</label>
                                      <div class="col-sm-8 radios">                         
                            
						  <label class="label_radio" for="post_option1" style="float:left; padding-right:15px;">								  						    <input type="radio" name="post_option" id="post_option1"  class="col-sm-2"  value="1"  <?PHP  echo $c1?> > 
						  Enable
						  </label>
						  <label class="label_radio" for="post_option2" style="float:left; padding-right:15px;">
							 <input type="radio" name="post_option" id="post_option2" class="col-sm-2" value="0" <?PHP  echo $c2 ?> >
						 Draft
						  </label>
						
									 
                                   </div>
                                  </div>	
											
								   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Save">Save</button>
                                              <button class="btn btn-default" type="reset">Reset</button>
<div class="btn-group dropup">
                                 <button class="btn btn-white" type="button">Preview</button>
                                 <button data-toggle="dropdown" class="btn btn-white dropdown-toggle" type="button"><span class="caret"></span></button>
                                 <ul role="menu" class="dropdown-menu">
                                     <li><a href="#" onclick="call_web_preview(1,'page')">Single Column</a></li>
                                     <li><a href="#" onclick="call_web_preview(2,'page')">Two Column</a></li>
                                     <li><a href="#" onclick="call_web_preview(3,'page')">Three Column</a></li>
                                 </ul>
                             </div>
                                          </div>
                                      </div>
								
                                  </form>
                              </div>
						  <?PHP  echo $report ?>
						   </div>
                      </section></div>
          
			     
				 </aside>   
							  
              </div>
			  
			  
            
          </section>
      </section>
      <!--main content end-->
  </section>

   <?PHP    
 
			   error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
          $host="localhost"; // Host name
          $username_db="apdchedu_webapp"; // mysqli username
          $password_db="Qw4)u[cdgTSE"; // mysqli password
          $db_name="apdchedu_webapp"; // Database name
          //Connect to server and select database.
          mysqli_connect("$host", "$username_db", "$password_db")or die("cannot connect to server");
          mysqli_select_db("$db_name")or die("cannot select DB");
   
   
     echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'].$basic_js_details_array['date_range'].$basic_js_details_array['advance'].$basic_js_details_array['text_editor'];  ?>
 
  </body>
</html>