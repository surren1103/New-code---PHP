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
/*** F5 ****/
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
/*** F5 ****/
  if($_POST['Submit']=='Submit')
  {

       $id=$_POST['id'];
       $r_hd_banner_image=$_POST['hd_banner_image'];
       for($i=0;$i<sizeof($id);$i++)
       {
      $attach_file_1='';
       $attach_condition = $_FILES['banner_image']['name'][$i];
      /*********************Upload Condition One*********************/
      if($attach_condition !="")
      {
      $path_info = pathinfo($_FILES['i_logo']['name'][$i]);
      if (!in_array(strtolower($path_info['extension']),array('jpeg','gif','jpg','png')))//array('jpeg','gif','jpg')
      {
      $fileName = $_FILES['banner_image']['name'][$i];
      // if(!get_magic_quotes_gpc())
      // {
      $fileName = addslashes($fileName);
      //}
      //generate random number
      $random_digit=rand(0000,9999);
      $new_file_name=$random_digit.$fileName;
      $path= "img/global_images/".$new_file_name;
      // ***********************************
      if(copy($_FILES['banner_image']['tmp_name'][$i], $path))
      { $attach_file_1 =str_replace(" ","%20",$new_file_name); }
      }
      }
      else // attachment condition
      {
      $attach_file_1 =$r_hd_banner_image[$i];
      }

       if($id[$i])
       {
            $sql_query='UPDATE payroll_cover_page SET
            banner_image= "'.$attach_file_1.'",
            updated_by= "'.$a_username.'",
            updated_ip= "'.$a_user_ip.'",
            updated_dt = "'.$a_user_dt.'"
            where id ="'.$id[$i].'"';
            $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
       }


       }

       if($result)
       {

        $log_object=array($url_ref,'Update','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
        insert_log($log_object);
          $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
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
                         <div class="col-sm-7">
                         <table width="31%" border="0" cellspacing="0" cellpadding="0" class="table table-bordered" id="mySampleTable">
                            <tr>
                              <td width="12%" bgcolor="#CCCCCC" >S. No. </td>
                              <td width="31%" height="30" bgcolor="#CCCCCC" >Title</td>
                              <td width="31%" height="30" bgcolor="#CCCCCC" >Image</td>
                              <td width="31%" height="30" bgcolor="#CCCCCC" > </td>
                              </tr>
                    		  <?PHP
                    		  $sql_select="SELECT * FROM  payroll_cover_page WHERE  del=1 ORDER BY id";
                    $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
                    if(mysqli_num_rows($result_select)>0)
                    {
                    $count=1;
                    while(($row_select=mysqli_fetch_array($result_select))!=false)
                    {
                    $r_banner_name=$row_select['banner_name'];
                    $r_banner_image=$row_select['banner_image'];
                    $r_id=$row_select['id'];
                    $r_banner_name=stripslashes($r_banner_name);
                    $r_banner_image_link='';
                    if($r_banner_image)
                    $r_banner_image_link='<img src="img/global_images/'.$r_banner_image.'" width="100" height="40" />';
                    echo '<tr>
                              <td >'.$count.'</td>
                              <td height="30">
                               '.$r_banner_name.'
                               <input name="id[]" type="hidden" class="input" id="id[]" value="'.$r_id.'" /></td>

                              <td height="30">
                              <input name="banner_image[]" type="file" class="form-control" id="banner_image[]" size="25" />
                              <input name="hd_banner_image[]" type="hidden"   id="hd_banner_image[]" size="25" value="'.$r_banner_image.'" /> </td>
                              <td height="30"> '.$r_banner_image_link.' </td>
                              </tr>';
                    		  $count++;
                    }
                    }

                    		  ?>
                          </table>
                          <br>Note: Image Size A4 (W:8.2 inch & H:11.6 inch)<br>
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
