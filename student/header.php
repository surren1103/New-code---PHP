<?PHP 
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);

$bs_c_logo_url_path='../img/global_images/'.ADMIN_IMAGE;
$c_name=explode(' ',ADMIN_TITLE);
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
<header class="header black-bg">
          <div class="sidebar-toggle-box" style="display:none;">
              <div data-original-title="Toggle Navigation" data-placement="right" class="icon-reorder tooltips"></div>
          </div>
          <!--logo start-->
          <a href="#"  class="logo"><?PHP   echo $c_name_details ?></a>
          <!--logo end-->
          <div class="nav notify-row display_block" id="top_menu">
          <!--  notification start -->
          <ul class="nav top-menu">
              <!-- settings start -->
		<li id="header_notification_bar" class="dropdown">
                  <a data-toggle="dropdown" class="dropdown-toggle" href="#"  onclick="callchat()" style="display:none">
                      <i class="icon-bubbles" title="Chat"></i>

                  </a>
              </li>
          </ul>
          </div>
          <div class="top-nav ">
              <ul class="nav pull-right top-menu">
			   <li class="hidden-phone">

<span  class="btn btn-xs dont-show" style="margin-top:3px; color:#ccc;" >
<?PHP
$last_login_sql=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT log_timestamp FROM student_log_tb WHERE del=1 AND log_username='$a_username' AND log_page='index' AND log_operation='login' AND log_status='Successful' order by log_timestamp DESC LIMIT 1,1"));
$log_timestamp=$last_login_sql[0];
if($log_timestamp)
echo 'Last Logged in '.date('d M y, h:i a',strtotime($log_timestamp));
?></span>
                  </li>
				  <li class="edit_hidden">
                     <input class="search" id="innersearch" type="text"  onkeyup="searchPrompt(event, this.value, true, 'blue', 'yellow', 'innersearch', 'main-content')"><i id="innersearch_next" class="icon-arrow-right" style="font-size: 17px; margin-left: -25px; float: right; display: none; margin-top: 4px; cursor: pointer; position: relative;" onclick="inner_search_goto()">&nbsp;</i>
<input  id="innersearch_index" type="hidden" value="0" >
                  </li>
                  <li class="hidden-phone">
                      <a   href="<?PHP echo $_SERVER['PHP_SELF']; ?>" class="btn btn-sm btn-primary" style="margin-top:0px; height: 26px; padding: 3px 6px;" >
						<i class="icon-refresh"></i> </a>
                  </li>
                  <!-- user login dropdown start-->
                  <li class="dropdown">
                      <a data-toggle="dropdown" class="dropdown-toggle" href="#">
						  <img src="<?PHP echo 'thumb.php?src='.$bs_member_photo.'&size=20x21';?>"  height="21" width="20" />
                          <span class="username dont-show"><?PHP   echo $bs_client_name ?></span>
                          <b class="caret"></b>
                      </a>
                      <ul class="dropdown-menu extended logout" style="width:60px!important;">
                          <div class="log-arrow-up"></div>
                          <li class="edit_hidden"> </li>
                          <li class="edit_hidden"><a href="dashboard.php"><i class="icon-dashboard"></i> Dashboard</a></li>
                          <li style="width:100%;"><a href="logout"><i class="icon-key"></i> Log Out</a></li>
			  <li class="edit_hidden"><a href="task_add.php"><i class="icon-calculator"></i> Time Sheet</a></li>
                          <li class="edit_hidden"><a href="logout"><i class="icon-key"></i> Log Out</a></li>
                      </ul>
                  </li>

                  <!-- user login dropdown end -->
              </ul>
          </div>
      </header>
