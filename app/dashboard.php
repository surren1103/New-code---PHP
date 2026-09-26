<?PHP
session_start();
if(!$_SESSION['tvusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysql_query($sql_c_academic);
$row_c_academic=mysql_fetch_array($result_c_academic);
$academic_year_ref['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_ref['P.G']=$row_c_academic['pg_academic_year'];
$academic_date=date('Y-m-d'); 

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
		<?PHP echo $basic_style_details_array['basic']; ?>
	 
  </head>

<body> 
  <section id="container" class="">
<!--header start-->
<?PHP  require('header.php'); ?> 
<?PHP  require('sidebar.php'); ?> 
<section class=" wrapper"> 
<div class="row"> 
<aside class="profile-info container row">  

    <div class="state-overview">
        <?
              foreach($sidebar_menu as $mid => $mdetails)
			  {
			      $active_btn='';
			      if($mdetails[0]==$url1)
			      $active_btn=' class="active" ';
			      
                  echo '<div class="col-lg-3 col-sm-6">
                        <a href="'.$mdetails[0].'">
                            <section class="panel">
                                <div class="symbol" style="background:'.$mdetails[3].';">
                                    <i class="'.$mdetails[1].'"></i>
                                </div>
                                <div class="value"> 
                                    <p>'.$mdetails[2].'</p>
                                </div>
                            </section>
                        </a>
                        </div>';
			  }
			  
			  ?>
     
    
    
    
    </div>   


</aside>   
</div>      
</section>   
</section>      
<?
echo $basic_js_details_array['basic'];?> 
</body>
</html>
