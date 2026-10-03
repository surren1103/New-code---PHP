<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
$a_username=$_SESSION['stclgusername_login'];
//////////////Log////////////
include('config.php');
include('log.php');
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
//////////////Set Time Zone/////////////////

date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_dt=date("Y-m-d H:i:s");
//////////////Set USer True Name/////////////////
$sql_log="SELECT staff_name, id  from  staff_profile_tb where staff_id ='$a_username' AND del=1";
$result_log=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_log);
if($result_log)
{
$rows_log = mysqli_fetch_array($result_log);
$bs_client_name = $rows_log[0];
$bs_username_id=$rows_log[1];
$bs_member_photo=$rows_log[2];
}
$bs_path='../files/staff_idcard/'.$a_username.'.png';
if(file_exists($bs_path) && $bs_member_photo)
$bs_member_photo=$bs_path;
else
$bs_member_photo='img/profile-avatar.jpg';









$basic_style_details_array=array();
$basic_js_details_array=array();
//<link href="assets/font-awesome/css/font-awesome.css" rel="stylesheet" />
$basic_style_details_array['basic']='
<meta http-equiv="cache-control" content="private">
<meta http-equiv="X-UA-Compatible" content="IE=edge, chrome=1" />
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
 
        <!-- Bootstrap Css -->
        <link href="assets/css/bootstrap.min.css" id="bootstrap-style" rel="stylesheet" type="text/css" />
        <!-- Icons Css -->
        <link href="assets/css/icons.min.css" rel="stylesheet" type="text/css" />
        <!-- App Css-->
        <link href="assets/css/app.min.css" id="app-style" rel="stylesheet" type="text/css" />
        <style>
 body[data-layout="horizontal"] .page-content {
  margin-top: calc(85px - 55px);
  padding: 22px 0 60px 0;
    padding-top: 22px;
}
       .dashboard-text{ font-size:0.85rem; }
       .dashboard-icon{ font-size:28px; }
       .dashboard-width{ width:132px;height:125px; }
       .mobile-block { display:none; }
       
      @media (max-width: 991.98px) {
        .dashboard-text{ font-size:12px; }
        .dashboard-icon{ font-size:24px; }
        .mobile-block { display: block;padding-left:10px; }
       
      }
       @media (min-device-width: 760px) and (max-device-width: 915px)  {
        .dashboard-width{ width:120px; height:110px;}
        .dashboard-text{ font-size:14px; }
        .dashboard-icon{ font-size:24px; }
        .mobile-block { display: block;padding-left:10px; }
        
      }
      @media (min-device-width: 340px) and (max-device-width: 760px)  {
        .dashboard-width{ width:100px;height:120px; }
        .dashboard-text{ font-size:15px; }
      }
      .form-check-input{
      border: 1px solid #766acf;
      }
      </style>
<link href="assets/css/staff-theme.css?v='.@filemtime(dirname(__FILE__).'/assets/css/staff-theme.css').'" rel="stylesheet" type="text/css" />';
$basic_style_details_array['color_picker']='
<link rel="stylesheet" type="text/css" href="assets/bootstrap-colorpicker/css/colorpicker.css" />';
$basic_style_details_array['date_picker']='
<link rel="stylesheet" type="text/css" href="assets/bootstrap-datepicker/css/datepicker.css" />';
$basic_style_details_array['time_picker']='
<link rel="stylesheet" type="text/css" href="assets/timepicker/css/timepicker.min.css" />';
$basic_style_details_array['datetime_picker']='
<link rel="stylesheet" type="text/css" href="assets/datetimepicker/datetimepicker.min.css" />';
$basic_style_details_array['date_range']='
<link rel="stylesheet" type="text/css" href="assets/bootstrap-daterangepicker/daterangepicker.css" />';
$basic_style_details_array['drop_down']='
<link rel="stylesheet" type="text/css" href="assets/dropdown/multiple-select.css" />';
$basic_js_details_array['basic']='
<!-- js placed at the end of the document so the pages load faster -->
<!-- JAVASCRIPT -->
    <script src="assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="assets/libs/metismenujs/metismenujs.min.js"></script>
    <script src="assets/libs/simplebar/simplebar.min.js"></script>
    <script src="assets/libs/feather-icons/feather.min.js"></script>

   
    <!-- Vector map-->
    <script src="assets/libs/jsvectormap/js/jsvectormap.min.js"></script>
    <script src="assets/libs/jsvectormap/maps/world-merc.js"></script>

    <!-- swiper js -->
    <script src="assets/libs/swiper/swiper-bundle.min.js"></script>
    <script src="assets/js/app.js"></script>
     <script src="js/jquery.js"></script>
<script src="email_notification.js'.$style_cache.'" type="text/javascript"></script>
<script src="image_uploader.js'.$style_cache.'" language="javascript"> </script>';

$basic_js_details_array['advance']='
<!--script for this page-->
<script src="js/form-component.js"></script>  ';
$basic_js_details_array['color_picker']='
<script type="text/javascript" src="assets/bootstrap-colorpicker/js/bootstrap-colorpicker.js"></script>';
$basic_js_details_array['date_picker']='
<script type="text/javascript" src="assets/bootstrap-datepicker/js/bootstrap-datepicker.js"></script>';
$basic_js_details_array['date_range']='
<script type="text/javascript" src="assets/bootstrap-daterangepicker/date.js"></script>
<script type="text/javascript" src="assets/bootstrap-daterangepicker/daterangepicker.js"></script>';

$basic_js_details_array['text_editor']='
<script type="text/javascript" src="assets/texteditor/jquery.tinymce.min.js"></script>
<script type="text/javascript" src="assets/texteditor/texteditor.min.js"></script>
<script type="text/javascript" src="assets/texteditor/texteditor.js"></script>';

$basic_js_details_array['text_editor_small']='
<script type="text/javascript" src="assets/texteditor/jquery.tinymce.min.js"></script>
<script type="text/javascript" src="assets/texteditor/texteditor.min.js"></script>
<script type="text/javascript" src="assets/texteditor/teclass.js"></script>';



$basic_js_details_array['text_editor_full']='
<script type="text/javascript" src="assets/texteditor/jquery.tinymce.min.js"></script>
<script type="text/javascript" src="assets/texteditor/rte_script.js"></script>
<script type="text/javascript" src="assets/texteditor/texteditor.min.js"></script>
<script type="text/javascript" src="assets/texteditor/full_texteditor.js"></script>';

$basic_js_details_array['drop_down']='
<script src="assets/dropdown/multiple-select.js"></script>';
$basic_js_details_array['date_time_picker']='
<link rel="stylesheet" type="text/css" href="assets/datetimepicker/css/bootstrap-datetimepicker.css" />
<script src="assets/datetimepicker/js/moment.js"></script>
<script src="assets/datetimepicker/js/bootstrap-datetimepicker.min.js"></script>';

$basic_js_details_array['time_picker']='
<script src="assets/timepicker/js/timepicker.min.js"></script>';


$basic_js_details_array['datetime_picker']='
<script src="assets/datetimepicker/datetimepicker.min.js"></script>';
$basic_js_details_array['jcolor']='
<script src="assets/jscolor/jscolor.js"></script>';


$basic_js_details_array['printelement']='
<script src="js/jquery.printElement.js"></script>
<script src="js/jquery-migrate-1.0.0.js"></script>';



/***********Theme Customizer***********/


$basic_theme_details_array['theme']='
<nav class="navbar fixed-bottom navbar-expand-lg navbar-light bg-light mobile-block" >
    <!-- Navbar content -->
     <a href="dashboard.php" class=" col-sm-1"><button type="button" class="btn btn-dark-subtle"><i class="uil uil-dashboard dashboard-icon" ></i><br>
     <span class="dashboard-text"> D-Board</span></button></a>
     
     <a href="leave_request.php" class="  col-sm-1"><button type="button" class="btn btn-dark-subtle"><i class="uil uil-file-edit-alt dashboard-icon" ></i><br>
     <span class="dashboard-text">&nbsp;&nbsp; Pre-L &nbsp;&nbsp;</span></button></a>
     
      <a href="defaulter_request.php" class="  col-sm-1"><button type="button" class="btn btn-dark-subtle"><i class="uil uil-file-info-alt dashboard-icon" ></i><br>
     <span class="dashboard-text"> &nbsp;&nbsp;Post-L&nbsp;&nbsp;</span></button></a>
     
      
     
     <a href="logout.php" class="  col-sm-1"><button type="button" class="btn btn-dark-subtle"><i class="uil uil-sign-out-alt  dashboard-icon " ></i><br>
       <span class="dashboard-text"> Logout</span></button></a>
</nav>



<!-- Right Sidebar -->
    <div class="right-bar">
        <div data-simplebar class="h-100">
            <div class="rightbar-title d-flex align-items-center p-3">

                <h5 class="m-0 me-2">Theme Customizer</h5>

                <a href="javascript:void(0);" class="right-bar-toggle-close ms-auto">
                    <i class="mdi mdi-close noti-icon"></i>
                </a>
            </div>

            <!-- Settings -->
            <hr class="m-0" />

            <div class="p-4">
                <!--<h6 class="mb-3">Layout</h6>-->
                <!--<div class="form-check form-check-inline">-->
                <!--    <input class="form-check-input" type="radio" name="layout"-->
                <!--        id="layout-vertical" value="vertical">-->
                <!--    <label class="form-check-label" for="layout-vertical">Vertical</label>-->
                <!--</div>-->
                <!--<div class="form-check form-check-inline">-->
                <!--    <input class="form-check-input" type="radio" name="layout"-->
                <!--        id="layout-horizontal" value="horizontal">-->
                <!--    <label class="form-check-label" for="layout-horizontal">Horizontal</label>-->
                <!--</div>-->

                <h6 class="mt-4 mb-3">Layout Mode</h6>

                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="layout-mode"
                        id="layout-mode-light" value="light">
                    <label class="form-check-label" for="layout-mode-light">Light</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="layout-mode"
                        id="layout-mode-dark" value="dark">
                    <label class="form-check-label" for="layout-mode-dark">Dark</label>
                </div>

                <h6 class="mt-4 mb-3">Layout Width</h6>

                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="layout-width"
                        id="layout-width-fluid" value="fluid" onchange="document.body.setAttribute(\'data-layout-size\', \'fluid\')">
                    <label class="form-check-label" for="layout-width-fluid">Fluid</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="layout-width"
                        id="layout-width-boxed" value="boxed" onchange="document.body.setAttribute(\'data-layout-size\', \'boxed\')">
                    <label class="form-check-label" for="layout-width-boxed">Boxed</label>
                </div>

                <h6 class="mt-4 mb-3">Topbar Color</h6>

                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="topbar-color"
                        id="topbar-color-light" value="light" onchange="document.body.setAttribute(\'data-topbar\', \'light\')">
                    <label class="form-check-label" for="topbar-color-light">Light</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="topbar-color"
                        id="topbar-color-dark" value="dark" onchange="document.body.setAttribute(\'data-topbar\', \'dark\')">
                    <label class="form-check-label" for="topbar-color-dark">Dark</label>
                </div>

                <div id="sidebar-setting">
                <h6 class="mt-4 mb-3 sidebar-setting">Sidebar Size</h6>

                <div class="form-check sidebar-setting mt-1">
                    <input class="form-check-input" type="radio" name="sidebar-size"
                        id="sidebar-size-default" value="default" onchange="document.body.setAttribute(\'data-sidebar-size\', \'lg\')">
                    <label class="form-check-label" for="sidebar-size-default">Default</label>
                </div>
                <div class="form-check sidebar-setting mt-1">
                    <input class="form-check-input" type="radio" name="sidebar-size"
                        id="sidebar-size-compact" value="compact" onchange="document.body.setAttribute(\'data-sidebar-size\', \'md\')">
                    <label class="form-check-label" for="sidebar-size-compact">Compact</label>
                </div>
                <div class="form-check sidebar-setting mt-1">
                    <input class="form-check-input" type="radio" name="sidebar-size"
                        id="sidebar-size-small" value="small" onchange="document.body.setAttribute(\'data-sidebar-size\', \'sm\')">
                    <label class="form-check-label" for="sidebar-size-small">Small (Icon View)</label>
                </div>

                <h6 class="mt-4 mb-3 sidebar-setting">Sidebar Color</h6>

                <div class="form-check sidebar-setting mt-1">
                    <input class="form-check-input" type="radio" name="sidebar-color"
                        id="sidebar-color-light" value="light" onchange="document.body.setAttribute(\'data-sidebar\', \'light\')">
                    <label class="form-check-label" for="sidebar-color-light">Light</label>
                </div>
                <div class="form-check sidebar-setting mt-1">
                    <input class="form-check-input" type="radio" name="sidebar-color"
                        id="sidebar-color-dark" value="dark" onchange="document.body.setAttribute(\'data-sidebar\', \'dark\')">
                    <label class="form-check-label" for="sidebar-color-dark">Dark</label>
                </div>
                <div class="form-check sidebar-setting mt-1">
                    <input class="form-check-input" type="radio" name="sidebar-color"
                        id="sidebar-color-brand" value="brand" onchange="document.body.setAttribute(\'data-sidebar\', \'brand\')">
                    <label class="form-check-label" for="sidebar-color-brand">Brand</label>
                </div>
            </div>

            

            </div>

        </div> <!-- end slimscroll-menu-->
    </div>
    <!-- /Right-bar -->

    <!-- Right bar overlay-->
    <div class="rightbar-overlay"></div>';
    
    
if(!function_exists('call_pagenation'))
{
function call_pagenation($total_pages,$first_link_ref,$page,$news_link_details,$limit)
{
				$adjacents = 3;
				/* Setup vars for query. */
				$targetpage = $first_link_ref ; 	//your file name  (the name of this file)
				$limit = $limit; 								//how many items to show per page
				$page = $page;
				if($page)
				$start = ($page - 1) * $limit; 			//first item to display on this page
				else
				$start = 0;
				if($start>$total_pages)
				{
				$start = 0;
				$page=0;
				}							//if no page var is given, set start to 0

				/* Setup page vars for display. */
				if ($page == 0) $page = 1;					//if no page var is given, default to 1.
				$prev = $page - 1;							//previous page is page - 1
				$next = $page + 1;							//next page is page + 1
				$lastpage = ceil($total_pages/$limit);		//lastpage is = total pages / items per page, rounded up.
				$lpm1 = $lastpage - 1;						//last page minus 1

				/*
				Now we apply our rules and draw the pagination object.
				We're actually saving the code to a variable in case we want to draw it more than once.
				*/
				$pagination = "";
				if($lastpage > 1)
				{
				$pagination .= "<ul class='pagination pagination-rounded mb-sm-0'>";
				//previous button
				if ($page > 1)
				$pagination.= "<li class='page-item' ><a href='$targetpage?".$news_link_details."page=$prev' class='page-link'><i class='mdi mdi-chevron-left'></i></a></li>";
				else
				$pagination.= "<li class='page-item'><a href='#' class='page-link'><i class='mdi mdi-chevron-left'></i></a></li>";

				//pages
				if ($lastpage < 7 + ($adjacents * 2))	//not enough pages to bother breaking it up
				{
				for ($counter = 1; $counter <= $lastpage; $counter++)
				{
				if ($counter == $page)
				$pagination.= "<li class='page-item active'><a href='#' class='page-link'>$counter</a></li>";
				else
				$pagination.= "<li class='page-item'><a href=\"$targetpage?".$news_link_details."page=$counter\" class='page-link'>$counter</a></li>";
				}
				}
				elseif($lastpage > 5 + ($adjacents * 2))	//enough pages to hide some
				{
				//close to beginning; only hide later pages
				if($page < 1 + ($adjacents * 2))
				{
				for ($counter = 1; $counter < 4 + ($adjacents * 2); $counter++)
				{
				if ($counter == $page)
				$pagination.= "<li class='page-item active'><a href='#' class='page-link'>$counter</a></li>";
				else
				$pagination.= "<li class='page-item'><a href=\"$targetpage?".$news_link_details."page=$counter\" class='page-link'>$counter</a></li>";
				}
				$pagination.= "<li class='page-item'><a href='#' class='page-link'>...</a></li>";
				$pagination.= "<li class='page-item' ><a href=\"$targetpage?".$news_link_details."page=$lpm1\" class='page-link'>$lpm1</a></li>";
				$pagination.= "<li class='page-item'><a href=\"$targetpage?".$news_link_details."page=$lastpage\" class='page-link'>$lastpage</a></li>";
				}
				//in middle; hide some front and some back
				elseif($lastpage - ($adjacents * 2) > $page && $page > ($adjacents * 2))
				{
				$pagination.= "<li class='page-item'><a href=\"$targetpage?".$news_link_details."page=1\" class='page-link'>1</a></li>";
				$pagination.= "<li class='page-item'><a href=\"$targetpage?".$news_link_details."page=2\" class='page-link'>2</a></li>";
				$pagination.= "<li class='page-item'><a href='#' class='page-link'>...</a></li>";
				for ($counter = $page - $adjacents; $counter <= $page + $adjacents; $counter++)
				{
				if ($counter == $page)
				$pagination.= "<li class='page-item active'><a href='#' class='page-link'>$counter</a></li>";
				else
				$pagination.= "<li class='page-item'><a href=\"$targetpage?".$news_link_details."page=$counter\" class='page-link'>$counter</a></li>";
				}
				$pagination.= "<li class='page-item'><a href='#' class='page-link'>...</a></li>";
				$pagination.= "<li class='page-item'><a href=\"$targetpage?".$news_link_details."page=$lpm1\" class='page-link'>$lpm1</a></li>";
				$pagination.= "<li class='page-item'><a href=\"$targetpage?".$news_link_details."page=$lastpage\" class='page-link'>$lastpage</a></li>";
				}
				//close to end; only hide early pages
				else
				{
				$pagination.= "<li class='page-item'><a href=\"$targetpage?".$news_link_details."page=1\" class='page-link'>1</a></li>";
				$pagination.= "<li class='page-item'><a href=\"$targetpage?".$news_link_details."page=2\" class='page-link'>2</a></li>";
				$pagination.= "<li class='page-item'><a href='#' class='page-link'>...</a></li>";
				for ($counter = $lastpage - (2 + ($adjacents * 2)); $counter <= $lastpage; $counter++)
				{
				if ($counter == $page)
				$pagination.= "<li class='page-item active'><a href='#' class='page-link'>$counter</a></li>";
				else
				$pagination.= "<li class='page-item'><a href=\"$targetpage?".$news_link_details."page=$counter\" class='page-link'>$counter</a></li>";
				}
				}
				}

				//next button
				if ($page < $counter - 1)
				$pagination.= "<li class='page-item' ><a href=\"$targetpage?".$news_link_details."page=$next\" class='page-link'><i class='mdi mdi-chevron-right'></i></a></li>";
				else
				$pagination.= "<li class='page-item'><a href='#' class='page-link'><i class='mdi mdi-chevron-right'></i></a></li>";
				$pagination.= "</ul>";
				}
				$results[0]=$pagination;
				$results[1]=$start;
				return $results;
			}
}




if(!function_exists('parseString'))
{

function parseString($str,$minChars)
{
$m_menu_name_link=strtolower(trim($str));
$m_menu_name_link=preg_replace('/\s/', '_', $m_menu_name_link);
$m_menu_name_link=mb_convert_encoding($m_menu_name_link, 'HTML-ENTITIES', 'UTF-8');
$h_link= preg_replace('/[^A-Z\_a-z\_0-9]/', '', $m_menu_name_link);
$h_link_2=str_replace('_','',$h_link);
if(is_numeric($h_link_2))
$minChars+=30;

        $charCount=0;
        $prev_char_count=0;
        $output="";
        $token = explode(" ", $str);
        for( $i=0,$limit=count($token); $i<$limit; ++$i)
        {
                if($charCount < $minChars)
                {
                        $output.=$token[$i] . " " ;
                        $charCount += strlen($token[$i]);
                        $prev_char_count= strlen($token[$i])+1;
                }
                else
                {
                        $output =trim(substr($output,0,-($prev_char_count)))."...";
                        break;
                }
        }
if($output=='')
$output=$token[0];
return $output;
}
}
if(!function_exists('callPrintHeader'))
{
	function callPrintHeader($header_content, $htype='large', $hvisible='none', $type='print')
	{
	$sql_c_academic='SELECT * FROM basic_banner_tb WHERE del=1 AND id=1';
	$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
	$row_c_academic=mysqli_fetch_array($result_c_academic);
	$banner_image=$row_c_academic['banner_image'];
	if($banner_image && $htype='large')
	$i_logo_link="<img src='../img/global_images/$banner_image' height='90'  />";
	else if($banner_image)
	$i_logo_link="<img src='../img/global_images/$banner_image' width='70'  />";
	$fcontent='<div id="printingHeader" style="display:'.$hvisible.';"><table class="header_table" height="90" border="0" cellpadding="0" cellspacing="0" width="100%" >
	    <tbody>
	<tr> <td align="center" height="5" colspan="2"><small></small></td></tr>
	<tr>
	      <td height="95" valign="middle" width="70%">'.$i_logo_link.'</td>
	      <td nowrap="" valign="top" width="30%"><div class="promote_card"> '.$header_content.'</div></td>
	    </tr>
	  </tbody></table></div>';

	if($type=='pass')
	return $fcontent;
	else
	echo $fcontent;

	}
}

if(!function_exists('convertNYear'))
{
function convertNYear($year, $ctype='1')
{
if(strtolower($ctype)=="u.g")
$year_label_array=array('','I','II','III','IV','Int.','VI','VII','VIII','IX','X');
else if(strtolower($ctype)=="p.g")
$year_label_array=array('','I','II','III','IV','V','VI','VII','VIII','IX','X');
else
$year_label_array=array('','I','II','III','IV','V','VI','VII','VIII','IX','X');

return $year_label_array[$year];
}
}

if (!function_exists('convertNumberToWords')) {
    function convertNumberToWords($number)
    {
        $words = array(
            '0'  => '',        '1'  => 'one',       '2'  => 'two',       '3'  => 'three',
            '4'  => 'four',    '5'  => 'five',      '6'  => 'six',       '7'  => 'seven',
            '8'  => 'eight',   '9'  => 'nine',      '10' => 'ten',       '11' => 'eleven',
            '12' => 'twelve',  '13' => 'thirteen',  '14' => 'fourteen',  '15' => 'fifteen',
            '16' => 'sixteen', '17' => 'seventeen', '18' => 'eighteen',  '19' => 'nineteen',
            '20' => 'twenty',  '30' => 'thirty',    '40' => 'forty',     '50' => 'fifty',
            '60' => 'sixty',   '70' => 'seventy',   '80' => 'eighty',    '90' => 'ninety'
        );
 
        // ---- Clean the input so only whole-number digits remain ----
        if (is_float($number)) {
            $number = number_format($number, 2, '.', '');   // avoid 1.0E+10 style strings
        }
        $number = trim((string) $number);
        $number = explode('.', $number)[0];                 // drop decimals (paise)
        $number = preg_replace('/\D/', '', $number);        // remove commas, spaces, signs
        $number = ltrim($number, '0');
 
        if ($number === '') {
            return 'Zero Only';
        }
        if (strlen($number) > 9) {
            return '';                                      // supports up to 99,99,99,999
        }
 
        // ---- Split into a fixed 9-slot array of integers ----
        $number_length         = strlen($number);
        $number_array          = array(0, 0, 0, 0, 0, 0, 0, 0, 0);
        $received_number_array = array();
 
        for ($i = 0; $i < $number_length; $i++) {
            $received_number_array[$i] = (int) substr($number, $i, 1);
        }
        for ($i = 9 - $number_length, $j = 0; $i < 9; $i++, $j++) {
            $number_array[$i] = $received_number_array[$j];
        }
 
        // ---- Merge 10-19 into a single slot ----
        for ($i = 0, $j = 1; $i < 9; $i++, $j++) {
            if ($i == 0 || $i == 2 || $i == 4 || $i == 7) {
                if ($number_array[$i] == 1) {
                    $number_array[$j] = 10 + $number_array[$j];
                    $number_array[$i] = 0;
                }
            }
        }
 
        // ---- Build the words ----
        $number_to_words_string = '';
 
        for ($i = 0; $i < 9; $i++) {
            if ($i == 0 || $i == 2 || $i == 4 || $i == 7) {
                $value = $number_array[$i] * 10;
            } else {
                $value = $number_array[$i];
            }
 
            if ($value != 0) {
                $number_to_words_string .= $words[(string) $value] . ' ';
            }
 
            if (($i == 1 && $value != 0) || ($i == 0 && $value != 0 && $number_array[$i + 1] == 0)) {
                $number_to_words_string .= 'Crore ';
            }
            if (($i == 3 && $value != 0) || ($i == 2 && $value != 0 && $number_array[$i + 1] == 0)) {
                $number_to_words_string .= 'Lakh ';
            }
            if (($i == 5 && $value != 0) || ($i == 4 && $value != 0 && $number_array[$i + 1] == 0)) {
                $number_to_words_string .= 'Thousand ';
            }
            if ($i == 6 && $value != 0) {
                if ($number_array[7] != 0 || $number_array[8] != 0) {
                    $number_to_words_string .= 'Hundred and ';
                } else {
                    $number_to_words_string .= 'Hundred ';
                }
            }
        }
 
        // ---- Tidy up spacing and capitalisation ----
        $number_to_words_string = trim(preg_replace('/\s+/', ' ', $number_to_words_string));
 
        if (substr($number_to_words_string, -4) == ' and') {
            $number_to_words_string = substr($number_to_words_string, 0, -4);
        }
 
        return ucwords(strtolower($number_to_words_string)) . ' Only';
    }
}
if(!function_exists('convertNumberFormat'))
{
function convertNumberFormat($amount){

    setlocale(LC_MONETARY, 'en_IN');
    if (ctype_digit($amount) ) {
         // is whole number
         // if not required any numbers after decimal use this format
         $amount = money_format('%!.0n', $amount);
    }
    else {
         // is not whole number
         $amount = money_format('%!i', $amount);
    }

      return $amount;

}
}

if(!function_exists('IND_money_format'))
{
function IND_money_format($number){    	
        $decimal = (string)($number - floor($number));
        $money = floor($number);
        $length = strlen($money);
        $delimiter = '';
        $money = strrev($money);
 
        for($i=0;$i<$length;$i++){
            if(( $i==3 || ($i>3 && ($i-1)%2==0) )&& $i!=$length){
                $delimiter .=',';
            }
            $delimiter .=$money[$i];
        }
 
        $result = strrev($delimiter);
        $decimal = preg_replace("/0\./i", ".", $decimal);
        $decimal = substr($decimal, 0, 3);
 
        if( $decimal != '0'){
            $result = $result.$decimal;
        }
 
        return $result;
    }
}

function getstaffOrder()
{
 $staff_order=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT GROUP_CONCAT( s_order SEPARATOR ', ') FROM staff_order "));
 $result=trim($staff_order[0]);
 if(substr($result,-1)==',')
 $result=substr($result,0,-1);
 return $result;
}


function call_rnumber($digits=4)
{
    $min = str_pad('1', $digits, '0');
    $max = str_pad('', $digits, '9');
    return str_pad(rand((int)$min, (int)$max), $digits, '0', STR_PAD_LEFT);
}

?>
