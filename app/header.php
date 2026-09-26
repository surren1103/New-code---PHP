<?PHP
session_start();
if(!$_SESSION['tvusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
 
$c_name=explode(' ',"APDCH");
$c_name_details='';
/*if(file_exists($bs_c_logo_url_path) && ADMIN_IMAGE)
{
$c_name_details="<img src='$bs_c_logo_url_path' height='40' />";
} */
$count=0;
foreach($c_name as $key =>$value)
{
if($count%2==1)
$c_name_details.='<span>'.$value.'</span> ';
else
$c_name_details.=$value.' ';
$count++;
}
?>
<div class="ig-load-icon"></div>
<header class="header black-bg">
          <div class="sidebar-toggle-box col-sx-1" data-toggle="collapse" data-target="#sidebar">
              <div  data-original-title="Toggle Navigation" data-placement="right" class="icon-reorder tooltips"></div>
          </div>
          <div class="col-sx-10 text-center" >
              <a href="#"  class="logo"><?PHP   echo $c_name_details ?></a> 
		      <li id="header_notification_bar" style="display:none;"> </li> 
          </div> 
</header>
