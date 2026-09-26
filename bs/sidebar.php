<?PHP 
session_start();
if(!$_SESSION['bsusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE);
$a_username=$_SESSION['bsusername_login'];
include('config.php');
$url_ref=$_SERVER['REQUEST_URI'];
$url_tref=explode('/',$url_ref);
$url=$url_tref[sizeof($url_tref)-1];

 
$website_link_1[0]=array('basic_setup.php','admin_menu.php', 'menu_category.php', 'admin_menu_category.php', 'rightwidget_config.php', 'basic_banner_setup.php' );
$website_link_1[1]=array('Basic Setup','Admin Menu','Admin Menu Category','Admin Menu Config', 'Right Widget Config', 'Banner Setup' );


$website_link_2[0]=array('basic_setup_attendance.php','event_setup.php', 'report_authority.php' );
$website_link_2[1]=array('Att. Type','Staff Att. Event','Staff Authority' );

$website_link_3[0]=array('basic_staff_menu.php','basic_student_menu.php');
$website_link_3[1]=array('Staff Menu','Student Menu' );

  
 
$title='';
$page_bottom_style_ref=' ';
?>
 
<aside>
<div id="sidebar"  class="nav-collapse ">
              <!-- sidebar menu start-->
              <ul class="sidebar-menu">
			 <?PHP  
			 ///////////////////////Dashboard/////////////////////////
			  if($url=='dashboard.php')
			  {
                  echo '<li class="active"><a class="" href="dashboard.php"><i class="icon-dashboard"></i><span>Dashboard</span></a></li>';
				  $title='Dashboard';
			  }
			  else
			     echo '<li class=""><a class="" href="dashboard.php"><i class="icon-dashboard"></i><span>Dashboard</span></a></li>';
			  ////////////////////////Basic Setup/////////////////////////////////			  
			  if(in_array($url,$website_link_1[0]))
				echo '<li class="sub-menu active"><a href="javascript:;" class=""> <i class="icon-cogs"></i> <span>Basic Setup</span><span class="arrow"></span> </a><ul class="sub">';
			  else
			  echo '<li class="sub-menu"><a href="javascript:;" class=""> <i class="icon-cogs"></i> <span>Basic Setup</span><span class="arrow"></span> </a><ul class="sub">';			  
			  foreach($website_link_1[0] as $key => $value)
			  {
			  if($url==$value)
			  {
			  echo '<li class="active"><a href="'.$value.'">'.$website_link_1[1][$key].'</a></li>';
			    $title=$website_link_1[1][$key];
			  }
			  else
			  echo '<li><a class="" href="'.$value.'">'.$website_link_1[1][$key].'</a></li>';			  
			  }			  
			  echo '</ul> </li>';
			  
			   ////////////////////////Menu Setup/////////////////////////////////			  
			  if(in_array($url,$website_link_2[0]))
				echo '<li class="sub-menu active"><a href="javascript:;" class=""> <i class="icon-tasks"></i> <span>Attendance</span><span class="arrow"></span> </a><ul class="sub">';
			  else
			  echo '<li class="sub-menu"><a href="javascript:;" class=""> <i class="icon-tasks"></i> <span>Attendance</span><span class="arrow"></span> </a><ul class="sub">';			  
			  foreach($website_link_2[0] as $key => $value)
			  {
			  if($url==$value)
			  {
			  echo '<li class="active"><a  href="'.$value.'">'.$website_link_2[1][$key].'</a></li>';
			   $title=$website_link_2[1][$key];
			  }
			  else
			  echo '<li><a class="" href="'.$value.'">'.$website_link_2[1][$key].'</a></li>';			  
			  }
echo '</ul> </li>';
			////////////////////////Theme Setup/////////////////////////////////			  
			  if(in_array($url,$website_link_3[0]))
				echo '<li class="sub-menu active"><a href="javascript:;" class=""> <i class="icon-tasks"></i> <span>Menu</span><span class="arrow"></span> </a><ul class="sub">';
			  else
			  echo '<li class="sub-menu"><a href="javascript:;" class=""> <i class="icon-tasks"></i> <span>Menu</span><span class="arrow"></span> </a><ul class="sub">';			  
			  foreach($website_link_3[0] as $key => $value)
			  {
			  if($url==$value)
			  {
			  echo '<li class="active"><a  href="'.$value.'">'.$website_link_3[1][$key].'</a></li>';
			   $title=$website_link_3[1][$key];
			  }
			  else
			  echo '<li><a class="" href="'.$value.'">'.$website_link_3[1][$key].'</a></li>';			  
			  }
echo '</ul> </li>'; 
			  
			 ?>
			                      
                  
                  <li>
                      <a class="" href="index.php">
                          <i class="icon-off"></i>
                          <span>Logout</span>
                      </a>
                  </li>
              </ul>
              <!-- sidebar menu end-->
          </div>
</aside>
    <title><?PHP  echo $title ?></title>
