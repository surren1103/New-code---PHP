<?PHP 
session_start();
if(!$_SESSION['bsusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE);
$a_username=$_SESSION['bsusername_login'];
include('config.php');
$sql_log="SELECT a_name from  basic_admin_tb where a_username='$a_username' AND a_del=1";
$result_log=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_log);
if($result_log)
{
	$rows_log = mysqli_fetch_array($result_log);
	$client_name = $rows_log[0];
}
$query_select="SELECT * FROM basic_setup_tb Where del = 1" ;
$result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"],$query_select);
if($result_select)
{
$rows_select = mysqli_fetch_array($result_select);
$logo_c_name = $rows_select['institution_short_name'];
$logo_c_name=stripslashes($logo_c_name);
$c_name=explode(' ',$logo_c_name);
$c_name_details='';
$count=0;
foreach($c_name as $key =>$value)
{
if($count%2==1)
$c_name_details.='<span>'.$value.'</span> ';
else
$c_name_details.=$value.' ';
$count++;
}
}
?>
<header class="header white-bg">
          <div class="sidebar-toggle-box">
              <div data-original-title="Toggle Navigation" data-placement="right" class="icon-reorder tooltips"></div>
          </div>
          <!--logo start-->
          <a href="#" class="logo" style="color:#333!important;" ><?PHP  echo $c_name_details ?></a>
          <!--logo end-->
          <div class="nav notify-row" id="top_menu">
          <!--  notification start -->
          <ul class="nav top-menu">
              <!-- settings start -->
          </ul>
          </div>
          <div class="top-nav ">
              <ul class="nav pull-right top-menu">
                  <li>
                      <input type="text" class="form-control search" placeholder="Search">
                  </li>
                  <!-- user login dropdown start-->
                  <li class="dropdown">
                      <a data-toggle="dropdown" class="dropdown-toggle" href="#">
                          <img alt="" src="img/avatar1_small.jpg">
                          <span class="username"><?PHP  echo $client_name ?></span>
                          <b class="caret"></b>
                      </a>
                      <ul class="dropdown-menu extended logout">
                          <div class="log-arrow-up"></div>
                          <li><!--<a href="#"><i class=" icon-suitcase"></i>Profile</a>--></li>
                          <li><a href="account_edit.php"><i class="icon-cog"></i> Settings</a></li>
                          <li><a href="#"><i class="icon-bell-alt"></i> Notification</a></li>
                          <li><a href="index.php"><i class="icon-key"></i> Log Out</a></li>
                      </ul>
                  </li>
                  <!-- user login dropdown end -->
              </ul>
          </div>
      </header>
