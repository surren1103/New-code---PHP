<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
$url_ref=$_SERVER['REQUEST_URI'];
$url_1=explode('?',$url_ref);
$url_tref=explode('/',$url_1[0]);
$url1=$url_tref[sizeof($url_tref)-1];
if(substr($url1,strlen($url1)-4,4)!='.php')
$url=$url1.'.php';
else
$url=$url1;

if (!file_exists($url))
$url='dashboard.php';

 


$title='';
$authentication_allow=1;
$allowed_links=array(); // links the logged-in staff may open (filled by the menu loop below)
// $bs_c_logo_url_path='../img/global_images/'.ADMIN_IMAGE;
// $c_name=explode(' ',ADMIN_TITLE);
// $c_name_details='';
// /*if(file_exists($bs_c_logo_url_path) && ADMIN_IMAGE)
// {
// $c_name_details="<img src='$bs_c_logo_url_path' height='40' />";
// } */
// $count=0;
// foreach($c_name as $key =>$value)
// {
// if($count%2==1)
// $c_name_details.='<span>'.$value.'</span> ';
// else
// $c_name_details.=$value.' ';
// $count++;
// }
?>


  <a class="portal-skip" href="#portal-main">Skip to main content</a>
  <header id="page-topbar" class="portal-topbar">
            <div class="navbar-header">
                <div class="portal-topbar__group">
                    <button type="button" class="portal-iconbtn" id="portal-nav-btn" aria-label="Open navigation menu" aria-controls="portal-nav" aria-expanded="false">
                        <svg class="portal-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                    </button>
                    <a href="dashboard.php" class="portal-brand">
                        <span class="portal-brand__logo"><img src="assets/images/logo.png?v2" alt="<?PHP echo htmlspecialchars(defined('ADMIN_TITLE') ? ADMIN_TITLE : '', ENT_QUOTES); ?> logo"></span>
                        <span class="portal-brand__title">Staff Portal</span>
                    </a>

                    <div class="portal-navwrap">
                        <nav class="portal-nav" id="portal-nav" aria-label="Staff Portal navigation">
                            <div class="portal-nav__scroll" id="topnav-menu-content">
                                <ul class="navbar-nav portal-menu">
                                    
                                    <?PHP 
                                   
$url_check=$url;
$query1="SELECT DISTINCT id,category_name,menu_icon FROM admin_staff_menu_category_tb WHERE del = 1 ORDER BY category_order ASC  " ;
$result1=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query1);
$counter1 = 0;
$counter=1;
$breadcrumb_details=$bs_sidebar_details='';
$breadcrumb_details_1='';
$gallery_bar_id=''; 
$in_access_details='';
$in_acount=0;
$total_menu_category=mysqli_num_rows($result1);
while(($rows1 = mysqli_fetch_array($result1)) !=false)
{
$category= $rows1["category_name"];
$category_id= $rows1["id"];
$bs_menu_icon=$rows1["menu_icon"];
$highligh_level_1='';
$highligh_level_3='';

$sql_main_menu="SELECT DISTINCT(main_menu_name) FROM basic_st_admin_menu_ui_tb WHERE menu_enable=1 AND category_id='$category_id' ORDER BY main_menu_order ASC";

$access_limit=0;
$access_details='';
$m_access_details='';
$n_access_details='';
$result_main_menu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_main_menu);
while(($row_main_menu=mysqli_fetch_array($result_main_menu))!=false)
{
$b_main_menu_name=$row_main_menu['main_menu_name'];
$access_details_temp='';
$access_details_temp1='';
$highligh_level_2='';
$sql_sub_menu="SELECT * FROM basic_st_admin_menu_ui_tb WHERE main_menu_name='$b_main_menu_name'  AND menu_enable=1 ORDER BY sub_menu_order ASC ";
$result_sub_menu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub_menu);
$sub_menu_counter=mysqli_num_rows($result_sub_menu);
$sub_counter=0;
$bs_sidebar_details_temp='';
while(($row_sub_menu=mysqli_fetch_array($result_sub_menu))!=false)
{
$m_id =$row_sub_menu['id'];
$sub_menu_name =$row_sub_menu['sub_menu_name'];
$sub_menu_link =$row_sub_menu['sub_menu_link'];
$menu_icon=$row_sub_menu['menu_icon'];
$staff_menu=$row_sub_menu['staff_menu'];
$del=$row_sub_menu['del'];
if($sub_menu_link!='' && $fauthentication_allow==0 )
{
 if($staff_menu==1 && $_SESSION['accessid_login']!='staff' && strtolower($_SESSION['stclgusername_login'])!='igrapix')
  $a_authentication=0;
  else if(($staff_menu==1 && ($_SESSION['accessid_login']=='staff' || strtolower($_SESSION['stclgusername_login'])=='igrapix')) || $_SESSION['empuserauth_login']=='Global') 
  {
 if($staff_menu==1 &&  strtolower($_SESSION['stclgusername_login'])=='igrapix' && $category_id!=23 && $category_id!=24)
  $a_authentication=0;
 else
  $a_authentication=1;
  }
  else
  {
  $sql_check='SELECT * FROM `admin_staff_authentication_tb` WHERE menu_id="'.$m_id.'"  AND del=1 AND  staff_id="'.$_SESSION['stclguserid_login'].'" ORDER BY authentication DESC';

  $result_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_check);
  $row_check=mysqli_fetch_array($result_check);
  $auth_id=$row_check['id'];
  $a_authentication=$row_check['authentication'];
  }

if($url_check==$sub_menu_link && $a_authentication==0 && $url_check!='dashboard.php')
{
$authentication_allow=0;
}


if($a_authentication==1)
{
$allowed_links[$sub_menu_link]=1;

if($access_details_temp1=='')
{
if($sub_menu_link!='#')
{
$access_details_temp1=$sub_menu_link;
$m_access_details=$sub_menu_link;
}
}


if($url_check==$sub_menu_link)
{
$gallery_bar_id=$m_id;
if($sub_menu_name!='')
$title=$b_main_menu_name.' <i class="uil-angle-double-right text-danger  me-2"></i> '.$sub_menu_name;
else
{
$title=$b_main_menu_name;
}

//if($b_main_menu_name && $b_main_menu_name!=$title)
// $breadcrumb_details_1='<li class="breadcrumb-item page-head active"><a  href="#" id="topnav-dashboard" > <span data-key="t-'.$title.'">'.$title.'</span></a></li>';
//'.$breadcrumb_details_1.'

if($sub_menu_counter>0)
{
//$breadcrumb_icon_details='<i class="'.$bs_menu_icon.'"></i>';
if($category!=$title && $category!=$b_main_menu_name)
$breadcrumb_details='<div class="page-title-right">
                                    <ol class="breadcrumb m-0">
                                        <li class="breadcrumb-item page-head"><a  href="'.$access_details_temp1.'" id="topnav-dashboard" > <span data-key="t-'.$category.'">'.$category.($category!=$bs_sub_menu_name?'  '.$bs_sub_menu_name:'').'</span></a></li>'.$breadcrumb_details_1.'
                                        
                                    </ol>
                                </div>';
                                else{
    $breadcrumb_details='<div class="page-title-right">
                                    <ol class="breadcrumb m-0">
                                        <li class="breadcrumb-item page-head"><a  href="'.$access_details_temp1.'" id="topnav-dashboard" > <span data-key="t-'.$category.'">'.$category.($category!=$bs_sub_menu_name?'  '.$bs_sub_menu_name:'').'</span></a></li>
                                        
                                    </ol>
                                </div>';
}
}
if($b_main_menu_name && $b_main_menu_name!=$title)
$breadcrumb_details_1='<li class="breadcrumb-item page-head active"><a  href="#" id="topnav-dashboard" > <span data-key="t-'.$b_main_menu_name.'">'.$b_main_menu_name.'</span></a></li>';

//Top Submenu
$bs_sidebar_details_temp.='<a href="'.$sub_menu_link.'" class="btn btn-info" style="white-space: nowrap;"> '.stripslashes($sub_menu_name).' </a>';
$highligh_level_1=' active';
$highligh_level_2=' active';
$highligh_level_3=' open';
}
else
{
//Top Submenu
$bs_sidebar_details_temp.='<a href="'.$sub_menu_link.'"  class="btn btn-secondary" style="white-space: nowrap;"> '.stripslashes($sub_menu_name).' </a>';

}
$sub_counter++;
}
}
}


if($highligh_level_2==' active' && $sub_counter>1 && $del==1)
{
//Top Submenu
$bs_sidebar_details='<div class="fc-header-toolbar fc-toolbar fc-toolbar-rtl  row mb-3" style="text-align: right;"><div class="fc-toolbar-chunk" style="float:left" ><div class="btn-group">'.$bs_sidebar_details_temp.'</div></div></div>';

}

if($access_details_temp1!='' && $del==1)
{
$access_details.='<a href="'.$access_details_temp1.'" class="dropdown-item portal-link'.($highligh_level_2==' active'?' active':'').'"'.($highligh_level_2==' active'?' aria-current="page"':'').' data-key="t-'.$b_main_menu_name.'"><span class="portal-link__label">'.$b_main_menu_name.'</span></a>';

$n_access_details.='<li class="nav-item '.$highligh_level_2.'"><a href="'.$access_details_temp1.'" class=""> <i class="'.$menu_icon.'"></i> <span class="pl8">'.$b_main_menu_name.'</span></a> </li>';

$in_access_details.='<li class="nav-item '.$highligh_level_2.'"><a href="'.$access_details_temp1.'" class=""> <i class="'.$bs_menu_icon.'"></i> <p class="nav_menu_title">'.$b_main_menu_name.'</p></a> </li>';

$in_acount++;
$access_limit++;
}
}//while
if($access_limit<=1 && $m_access_details!='' && $del==1)
{

echo '<li class="nav-item portal-single'.$highligh_level_1.'"><a class="nav-link portal-link'.($highligh_level_1==' active'?' active':'').'" href="'.$m_access_details.'"'.($highligh_level_1==' active'?' aria-current="page"':'').'>
     <i class="'.$bs_menu_icon.' portal-cat-icon" aria-hidden="true"></i>
     <span class="portal-link__label" data-key="t-'.$category.'">'.$category.'</span></a></li>';
     
$dash_active='';
if($m_access_details=='edashboard.php' && $url=='dashboard.php')
$dash_active=' active';
$top_nav_details.='<li  id="menu'.$category_id.'" class="nav-item '.$highligh_level_1.$dash_active.' inmenu"><a class="nav-link dropdown-toggle arrow-none" href="'.$m_access_details.'" id="topnav-dashboard" role="button"  data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
     <i class="'.$menu_icon.'"></i>
     <span data-key="t-'.$category.'">'.$category.'</span></a></li>';

}
else if($access_limit>1 && $del==1)
{
//////////////////DropDown Menu/////////////////////

echo '<li class="nav-item dropdown portal-group'.$highligh_level_1.'"><span class="portal-group__title" id="portal-grp-'.$category_id.'"><i class="'.$bs_menu_icon.' portal-cat-icon" aria-hidden="true"></i><span class="portal-group__label" data-key="t-'.$category.'">'.$category.'</span></span>
      <div class="portal-group__items" role="group" aria-labelledby="portal-grp-'.$category_id.'">
      '.$access_details.'
      </div>
      </li>';

if($counter1>5 && $counter1>($total_menu_category-2) && $del==1)
$ddstyle=' style="left:auto; right: 0px;" ';


$top_nav_details.='<li id="menu'.$category_id.'" class="nav-item dropdown inmenu'.$highligh_level_1.'">
                <a href="#" class="dropdown-toggle text-center" data-toggle="dropdown" role="button" aria-expanded="false"><i class="'.$bs_menu_icon.' nav_menu_icon" ></i> <p class="nav_menu_title">'.$category.' <i class="icon-caret-down"></i></p></a>
                <ul class="dropdown-menu" role="menu" '.$ddstyle.'>
				'.$n_access_details.'
                </ul>
              </li>';


}
$counter++;
//}
++$counter1;

}// Menu

                
     //Top Nav
if(($title=='Dashboard' && ($url=='dashboard.php' || $url=='dashboard_task.php')) || ($title=='Student Dashboard' && $url=='dashboard_student.php' ) || ($title=='Dashboard' && $url=='internship_dashboard.php' ))
$bs_sidebar_details.='<div class="row col-sm-12 mb-3" style="text-align:right"><div class="row col-sm-10"></div><div class="row col-sm-2"><input name="attendance_date" type="text" class="form-control calendar text-right mb-3" id="attendance_date" style="font-size: 23px; width: 180px;" value="'.($_POST['attendance_date']?$_POST['attendance_date']:date('d-m-Y')).'" onchange="this.form.submit()" readonly /></div></div>';
else
$breadcrumb_details='<div class="row col-sm-12"><div class="profile-info"><div class="col-sm-12  header_panel" ><div class="col-sm-6 no-padding-left">'.$breadcrumb_details.'<h3 class="title_h3">'.$title.'</h3></div><div class="col-sm-6"></div></div></div></div> ';
//'.$bs_sidebar_details.'
//<div class="col-sm-12 no-padding">'.$top_nav_details.'</div>
        if($title=='')
{
$title='Dashboard';
$breadcrumb_details='<ul class="breadcrumb"><li class="breadcrumb-item page-head active">Welcome !</li></ul>';
//<ul class="breadcrumb"><li class="active">Home</li></ul>
}
else
{
    $title=$title;
$breadcrumb_details='<ul class="breadcrumb">'.$breadcrumb_details.'</ul>';
}           
                   
                                   ?>
                                    
                                    
                                  
                                  
        
                                </ul>
                            </div>
                        </nav>

                    </div>

                </div>

                <div class="portal-topbar__right">


                    <div class="dropdown d-inline-block portal-legacy-hidden" hidden>
                        <button type="button" class="btn header-item noti-icon right-bar-toggle" id="right-bar-toggle" onclick="<?PHP  echo $_SERVER['PHP_SELF']; ?>">              <i class="bx bx-cog icon-sm"></i>
					
                        </button>
                    </div>
<?PHP  
$file_name1="../files/staff_idcard/".strtoupper(strtolower($a_username)).".png";
    $file_name2="../files/staff_idcard/".strtoupper(strtolower($a_username)).".JPG";
    $staff_photo_link='';
    if(file_exists($file_name1))
    $staff_photo_link="../files/staff_idcard/$a_username.png";
    else
    $staff_photo_link="data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 36 36%27%3E%3Crect width=%2736%27 height=%2736%27 fill=%27%23e7eff7%27/%3E%3Ccircle cx=%2718%27 cy=%2714%27 r=%276%27 fill=%27%23123b5e%27 fill-opacity=%27.55%27/%3E%3Cpath d=%27M6 33c1.5-6 6.5-9 12-9s10.5 3 12 9z%27 fill=%27%23123b5e%27 fill-opacity=%27.55%27/%3E%3C/svg%3E"; // img/profile-avatar.jpg does not exist in staff/
    ?>
                    <div class="dropdown d-inline-block portal-user">
                        <button type="button" class="portal-userbtn" id="page-header-user-dropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Account menu for <?PHP echo htmlspecialchars((string)$bs_client_name, ENT_QUOTES); ?>">
                            <?PHP $portal_avatar_fallback = "data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 36 36%27%3E%3Crect width=%2736%27 height=%2736%27 fill=%27%23e7eff7%27/%3E%3Ccircle cx=%2718%27 cy=%2714%27 r=%276%27 fill=%27%23123b5e%27 fill-opacity=%27.55%27/%3E%3Cpath d=%27M6 33c1.5-6 6.5-9 12-9s10.5 3 12 9z%27 fill=%27%23123b5e%27 fill-opacity=%27.55%27/%3E%3C/svg%3E"; ?>
                            <img class="portal-avatar" src="<?PHP echo htmlspecialchars((string)$staff_photo_link, ENT_QUOTES); ?>" alt="" width="36" height="36" onerror="this.onerror=null;this.src='<?PHP echo $portal_avatar_fallback; ?>'">
                            <span class="portal-userbtn__text">
                                <span class="portal-userbtn__name"><?PHP echo htmlspecialchars((string)$bs_client_name, ENT_QUOTES); ?></span>
                                <span class="portal-userbtn__id">Staff ID <?PHP echo htmlspecialchars((string)$a_username, ENT_QUOTES); ?></span>
                            </span>
                            <svg class="portal-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end pt-0 portal-usermenu" aria-labelledby="page-header-user-dropdown">
                            <h6 class="dropdown-header" style="display:none;">Welcome <?PHP     echo $bs_client_name ?>!</h6>
<?PHP if($allowed_links['profile_update.php']){ ?>                            <a class="dropdown-item" href="profile_update.php"><i class="mdi mdi-account-circle-outline text-muted font-size-16 align-middle me-1"></i> <span class="align-middle">Profile</span></a><?PHP } ?>
                            <a class="dropdown-item" href="dashboard.php"><i class="mdi mdi-home-outline text-muted font-size-16 align-middle me-1"></i> <span class="align-middle">Dashboard</span></a>
<?PHP if($allowed_links['att_report.php']){ ?>                            <a class="dropdown-item" href="att_report.php"><i class="mdi mdi-newspaper-variant-multiple-outline text-muted font-size-16 align-middle me-1"></i> <span class="align-middle">Attendance </span></a><?PHP } ?>
<?PHP if($allowed_links['att_schedule.php']){ ?>                             <a class="dropdown-item" href="att_schedule.php"><i class="mdi mdi-newspaper-variant-multiple-outline text-muted font-size-16 align-middle me-1"></i> <span class="align-middle">Schedule </span></a><?PHP } ?>
<?PHP if($allowed_links['payslip.php']){ ?>                              <a class="dropdown-item" href="payslip.php"><i class="mdi mdi-newspaper-variant-multiple-outline text-muted font-size-16 align-middle me-1"></i> <span class="align-middle">Payslip </span></a><?PHP } ?>
<?PHP if($allowed_links['circular.php']){ ?>                             <a class="dropdown-item" href="circular.php"><i class="mdi mdi-newspaper-variant-multiple-outline text-muted font-size-16 align-middle me-1"></i> <span class="align-middle">Circular & MOM </span></a><?PHP } ?>
                             <div class="dropdown-divider"></div>
                             <a class="dropdown-item" href=""><i class="mdi mdi-file-refresh-outline text-muted font-size-16 align-middle me-1"></i> <span class="align-middle">Refresh</span></a>
<?PHP if($allowed_links['account_edit.php']){ ?>                            <a class="dropdown-item" href="account_edit.php"><i class="mdi mdi-account-cog-outline text-muted font-size-16 align-middle me-1"></i> <span class="align-middle">Settings</span></a><?PHP } ?>
<?PHP if($allowed_links['help.php']){ ?>                            <a class="dropdown-item" href="help.php"><i class="mdi mdi-calendar-check-outline text-muted font-size-16 align-middle me-1"></i> <span class="align-middle">Help</span></a><?PHP } ?>
                            <a class="dropdown-item" href="logout.php"><i class="mdi mdi-logout text-muted font-size-16 align-middle me-1"></i> <span class="align-middle">Logout</span></a>
                           
                           
                        </div>
                    </div>
                </div>
            </div>

            <div class="collapse show dash-content" id="dashtoggle" style="display:none">
                <div class="container-fluid">
                    <!-- start page title -->
                    <div class="row">
                        <div class="col-12">
                            <div class="page-title-box d-flex align-items-center justify-content-between">
                                <h4 class="mb-0 sub-title">Welcome !</h4>


  <div class="page-title-right">
                       
   <span  class="btn btn-xs dont-show" style=" color:#ccc;" >
<?PHP 
$last_login_sql=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT log_timestamp FROM staff_log_tb WHERE del=1 AND log_username='$a_username' AND log_page='index' AND log_operation='login' AND log_status='Successful' order by log_timestamp DESC LIMIT 1,1"));
$log_timestamp=$last_login_sql[0];
if($log_timestamp)
echo 'Last Logged in '.date('d M y, h:i a',strtotime($log_timestamp));

?>
</span>
                      

                    </div>
                                <div class="page-title-right">
                                    <ol class="breadcrumb m-0">
                                        <li class="breadcrumb-item page-head"><a href="javascript: void(0);">Dashboard</a></li>
                                        <li class="breadcrumb-item page-head active">Welcome !</li>
                                    </ol>
                                </div>

                            </div>
                        </div>
                    </div>
                    <!-- end page title -->

                   
                </div>
            </div>

              <!-- start dash troggle-icon -->
              <div style="display:none">
                <a class="dash-troggle-icon" id="dash-troggle-icon" data-bs-toggle="collapse" href="#dashtoggle" aria-expanded="true" aria-controls="dashtoggle">
                    <i class="bx bx-up-arrow-alt"></i>
                </a>
            </div>
          <!-- end dash troggle-icon -->

        </header>
        <div class="portal-backdrop" id="portal-backdrop" hidden></div>
        <script src="assets/js/staff-shell.js" defer></script>
        <?PHP


 if($authentication_allow==0)
{
echo '<script>window.location="dashboard.php";</script>';
header("location:dashboard.php");
exit;
}
if($fauthentication_allow==1)
{
//echo '<script>window.location="dashboard.php";</script>';
//header("location:dashboard.php"); 
echo '<script>window.location="dashboard.php";</script>';
header("location:dashboard.php");
exit;
}
?>
        <title><?PHP echo $title ?></title>



