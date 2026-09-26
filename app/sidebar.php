<?
session_start();
if(!$_SESSION['tvusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE);
$a_username=$_SESSION['bsusername_login'];
include('config.php');
$url_ref=$_SERVER['REQUEST_URI'];
$url_tref=explode('/',$url_ref);
$url=$url_tref[sizeof($url_tref)-1];

$scount=0;
$sidebar_menu[$scount][0]="dashboard_more.php?report=staff_attendance";
$sidebar_menu[$scount][1]="icon-group";
$sidebar_menu[$scount][2]="Staff<br>Attendance";
$sidebar_menu[$scount][3]="#39B2A9";
$scount++;
$sidebar_menu[$scount][0]="dashboard_more.php?report=intenship_attendance";
$sidebar_menu[$scount][1]="icon-group";
$sidebar_menu[$scount][2]="Internship<br>Attendance";
$sidebar_menu[$scount][3]="#6DBB4A";
$scount++;
$sidebar_menu[$scount][0]="dashboard_more.php?report=gents_hostel_attendance";
$sidebar_menu[$scount][1]="icon-male";
$sidebar_menu[$scount][2]="Gents Hostel<br>Attendance";
$sidebar_menu[$scount][3]="#53BEE6";
$scount++;
$sidebar_menu[$scount][0]="dashboard_more.php?report=ladies_hostel_attendance";
$sidebar_menu[$scount][1]="icon-female";
$sidebar_menu[$scount][2]="Ladies Hostel<br>Attendance";
$sidebar_menu[$scount][3]="#E4BA00";
$scount++;
$sidebar_menu[$scount][0]="dashboard_more.php?report=staff_current";
$sidebar_menu[$scount][1]="icon-ok";
$sidebar_menu[$scount][2]="Staff<br>Current";
$sidebar_menu[$scount][3]="#EC6459";
$scount++;
$sidebar_menu[$scount][0]="dashboard_more.php?report=staff_strength";
$sidebar_menu[$scount][1]="icon-signal";
$sidebar_menu[$scount][2]="Staff<br>Strength";
$sidebar_menu[$scount][3]="#39B2A9";
$scount++;
$sidebar_menu[$scount][0]="dashboard_more.php?report=student_strength";
$sidebar_menu[$scount][1]="icon-signal";
$sidebar_menu[$scount][2]="Student<br>Strength";
$sidebar_menu[$scount][3]="#6DBB4A";
$scount++;
$sidebar_menu[$scount][0]="dashboard_more.php?report=staff_incampus";
$sidebar_menu[$scount][1]="icon-building";
$sidebar_menu[$scount][2]="Staff<br>Att. (Incampus)";
$sidebar_menu[$scount][3]="#53BEE6";
$scount++;
$sidebar_menu[$scount][0]="dashboard_more.php?report=staff_leave_request";
$sidebar_menu[$scount][1]="icon-edit";
$sidebar_menu[$scount][2]="Staff<br>Leave Request";
$sidebar_menu[$scount][3]="#E4BA00";

  
 
$title='';
$page_bottom_style_ref=' ';
?>
  
<div id="sidebar"  class="collapse">
              <!-- sidebar menu start-->
              <ul class="sidebar-menu">
			 <?PHP 
			 ///////////////////////Dashboard/////////////////////////
			 
		      $active_btn='';
		      if($mdetails[0]==$url)
		      $active_btn=' class="active" '; 
              echo '<li '.$active_btn.'><a class="" href="dashboard"><i class="icon-home"></i><span>Home</span></a></li>';
                
		 
			  foreach($sidebar_menu as $mid => $mdetails)
			  {
			      $active_btn='';
			      if($mdetails[0]==$url)
			      $active_btn=' class="active" ';
			      
                  echo '<li '.$active_btn.'><a href="'.$mdetails[0].'"><i class="'.$mdetails[1].'"></i><span>'.str_replace('<br>',' ',$mdetails[2]).'</span></a></li>';
				  $title='Dashboard';
			  }
			    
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
 