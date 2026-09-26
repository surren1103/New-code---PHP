<?PHP
$a_username=$_SESSION['myusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include_once('config.php');
date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_dt=date("Y-m-d H:i:s");

if($_SERVER['REQUEST_METHOD']!='POST')
{
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
$log_object=array($url_ref,'View','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

function menu_widget($main_menu_url)
{
$a_username=$_SESSION['myusername_login'];
$a_current_stype=$_SESSION['current_stype'];


$sql_high="SELECT m_title FROM att_menu_tb WHERE m_url = '$main_menu_url' AND m_type='hostel' AND del =1  AND m_enable=1 ";

$result_high=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_high);
if(mysqli_num_rows($result_high)==0)
header("location:dashboard.php");
$row_high=mysqli_fetch_array($result_high);
$final_menu_name_ref=$row_high['m_title'];

if(ADMIN_IMAGE)
$i_logo_link="<img src='../img/global_images/".ADMIN_IMAGE."' width='350' height='103' style='margin-left:6px;margin-top:6px;margin-bottom:6px;'  />";


$c_name=explode(' ',ADMIN_TITLE);
$c_name_details='';
$count=0;
foreach($c_name as $key =>$value)
{
if($count%2==1)
$c_name_details.='<span>'.$value.'</span> ';
else
$c_name_details.=$value.' ';
if($count==0)
$c_name_details.='<font class="dont-show">';
$count++;
}
$c_name_details.='</font>';
$header_details='<header class="header white-bg">

          <!--logo start-->
          <a href="#" class="logo" >'.$c_name_details.'</a>
          <!--logo end-->
          <div class="nav notify-row display_block" id="top_menu">
          <!--  notification start -->
          <ul class="nav top-menu">


          </ul>
          </div>
          <div class="top-nav ">
              <ul class="nav pull-right top-menu">
			   <li>

                  </li>
              </ul>
          </div>
      </header>';


      $final_page_link='';
      $home_page_link='';
      $clear_button_link='<div class="col-xs-4"> <a href="https://cis.RIT.org/attendance/dashboard.php" class="btn btn-lg btn-m3 btn-block"><i class="icon-building"></i><br>RIT</a>   </div>';
///<button id="clear_btn" class="btn btn-lg btn-m3 btn-block" onclick="call_clear()" ><i class="icon-trash"></i><br>Clear</button>
      $get_staff=showAttendance();
      if($get_staff[0]==1)
      {
      $sql_auth='SELECT * FROM att_menu_tb  WHERE del=1 AND m_enable=1 AND m_type="hostel" ORDER BY m_order ASC';
      $result_auth=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_auth);
      while(($row_auth=mysqli_fetch_array($result_auth))!=false)
      {
      $bs_menu_id=$row_auth['id'];
      $bs_main_menu_name=$row_auth['m_title'];
      $bs_sub_menu_link=$row_auth['m_url'];
      $bs_icon_name=$row_auth['m_icon'];
      if($bs_sub_menu_link!='')
      {

        if($bs_icon_name)
        $bs_icon_name='<i class="'.$bs_icon_name.'"></i>';

        if($main_menu_url==$bs_sub_menu_link)
        $classname='active';
        else
        $classname='';

        $final_page_link.='
        <li  id="menu'.$bs_menu_id.'" class="'.$classname.'"><a href="'.$bs_sub_menu_link.'" class="text-center">'.$bs_icon_name.'<p class="nav_menu_title">'.$bs_main_menu_name.'</p></a></li> ';

      }

      }
      if($final_page_link)
      $final_page_link='<nav class="navbar navbar-default p-load">
                  <ul class="nav navbar-nav">'.$final_page_link.'</ul>
            </nav>';

    /*  $clear_button_link='
      <div class="col-xs-4">  <a  href="slogout.php" class="btn btn-lg btn-m3 btn-block"  >
      <i class="icon-signout"></i><br> Logout </a>  </div> ';*/

}

$menu_details='<aside class="right-panel p-load" >

<div class="col-xs-12" style="height:420px">'.$get_staff[1].'</div>

<div class="col-xs-4">  <a  href="dashboard.php" class="btn btn-lg  btn-m1 '.($main_menu_url=='dashbord.php'?'active':'').' btn-block"  >
<i class="icon-home"></i><br>Home</a> </div>

<div class="col-xs-4">
<a  href="'.$_SERVER['PHP_SELF'].'" class="btn btn-lg btn-m2 btn-block"  >
<i class="icon-refresh"></i><br>Refresh</a> </div>

'.$clear_button_link.'

  </aside>';







  $style_details='<meta http-equiv="cache-control" content="private">
  <meta http-equiv="X-UA-Compatible" content="IE=edge, chrome=1" />
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>'.$final_menu_name_ref.'</title>
  <link href="css/bootstrap.min.css" rel="stylesheet" media="screen">
  <link href="css/bootstrap-reset.css" rel="stylesheet" media="screen">
  <link href="assets/font-awesome/css/font-awesome.css" rel="stylesheet" media="screen"/>
  <link href="css/style.css?v='.date('dmyHi').'" rel="stylesheet" media="screen" />
  <link href="css/'.$_SESSION['current_stype'].'_menu.css" rel="stylesheet" media="screen" />
  <link href="css/style-responsive.css" rel="stylesheet" media="screen" />
  <link href="css/content.css" rel="stylesheet" media="screen" />
  <script src="js/jquery.js"></script>
  <script src="js/bootstrap.min.js"></script>
  <script src="js/content.js"></script>
  <script src="log.js"></script>';
$result[0]=$final_menu_name_ref;
$result[1]=$style_details;
$result[2]='<div class="ig-load-icon"></div>
<style>.ig-load-icon {
	position: fixed;
	left: 0px;
	top: 0px;
	width: 100%;
	height: 100%;
	z-index: 9999;
	background: url(img/pre_load.gif) center no-repeat #fff;
}
</style>
<script>
	$(window).load(function() {
		$(".ig-load-icon").fadeOut("slow");
	});
 $(document).ready(function(){
 $( ".p-load a" ).on( "click", function() { $(".ig-load-icon").fadeIn(); });
 $( ".ig-load-icon" ).on( "click", function() { $(".ig-load-icon").fadeOut(); });
 });
</script>';//$header_details;
$result[3]=$menu_details;
$result[4]='';
if($get_staff[0]==1)
$result[4]='<div class="col-xs-12 nopadding menu-panel">'.$final_page_link.'</div>';

return $result;
 }

 function showAttendance()
 {
   $final_results='';
   $f_status=0;
   $f_session_type='';
  if($_SESSION['current_staffid'] && $_SESSION['current_session'] && $_SESSION['current_stype'])
  {
    $st_id=$_SESSION['current_staffid'];
    $session_id=$_SESSION['current_session'];
    $session_type=$_SESSION['current_stype'];
    $f_session_type=$session_type;
    if($session_type=='staff')
    $sql_search="SELECT A.staff_id, A.staff_name, A.staff_initial, A.staff_title, A.staff_gender, A.job_category, B.staff_image, B.created_dt FROM staff_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id WHERE A.del=1 AND A.id='$st_id' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1 AND B.staff_id='$st_id' AND B.id='$session_id' ";
    else {
    $sql_search="SELECT A.register_no, A.student_name, A.student_initial, A.student_title, A.student_gender, A.course_id, B.staff_image, B.created_dt, A.academic_year FROM student_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id WHERE A.del=1 AND A.id='$st_id' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1 AND B.staff_id='$st_id' AND B.id='$session_id' ";
    }

   $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
   if(mysqli_num_rows($result_search)>0)
   {
   $row_search=mysqli_fetch_array($result_search);
   $staff_id=$row_search[0];
   $staff_name=$row_search[1];
   $staff_initial=$row_search[2];
   $staff_title=$row_search[3];
   $staff_gender=$row_search[4];
   $job_category=$row_search[5];
   $staff_image=$row_search[6];
   $created_dt=$row_search[7];
   $academic_year=$row_search[8];
   if($staff_title)$staff_title.='. ';
   $staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));

   $current_date=date("Y-m-d");
   if($session_type=='staff'){
   $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  B.name FROM staff_designation_tb AS A INNER JOIN  staff_desg_master AS B ON A.designation=B.id WHERE A.del=1 AND A.is_academic=1 AND A.staff_id='$st_id'  AND A.from_date<='$current_date' AND (A.to_date>='$current_date' OR  A.to_date='0000-00-00') AND B.del=1 ORDER BY A.id ASC"));
   $job_designation=$row_cat[0];
   if($job_designation=='')
   {
   $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  edu_setup_tb WHERE category="Category"  AND id="'.$job_category.'" ORDER BY category_order ASC'));
   $job_designation=$row_cat['category_name'];
   }
 }
 else {
   $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT degree_name, department_short_name FROM basic_setup_course_tb WHERE del=1 AND id="'.$job_category.'"'));
   $degree_name=$row_cat['degree_name'];
   $department_name=$row_cat['department_short_name'];
   if(trim($department_name))
   $department_name=' - '.$department_name;
   else
   $department_name='';
   $job_designation=$degree_name.$department_name;

 }
   $msg='';
   if($staff_image=='-')
 	{
      $path='../files/'.$session_type.'_idcard/'.$staff_id.'.png';
 	    if(file_exists($path))
 			 $msg =  $path;
 			 else
 			 {
 			 if($staff_gender=='Male')
 			$msg="img/empty_male.png";
 			else
 			$msg="img/empty_female.png";
 			}

 	}
 	else if($staff_image)
 	$msg='attimg/'.date('ym',strtotime($created_dt)).'/'.$staff_image;


    $final_results='
       <div class="col-xs-12 nopadding">
       <input class="form-control input-id" id="staff_id" name="staff_id" type="text" required  size="10" maxlength="10" onchange="this.disabled=true;" autocomplete="off" placeholder="Staff ID" autofocus disabled value="'.$staff_id.'"/>
       <input name="hide_staff_id" type="hidden" class="input" id="hide_staff_id"  />
       </div>
     <script>
       function call_clear()
       {
         return "";
       }
       </script>
       <div class="col-xs-12 nopadding" id="report_panel">
       <section class="panel">
       <div class="twt-feed blue-bg">
       <h1>'.stripslashes($staff_name).'</h1>
       <p>'.$staff_id.' | '.stripslashes($job_designation).'</p>
       <a href="#"><img src="'.$msg.'" ></a>
       </div><div class="weather-category twt-category">
       <ul class="nav nav-pills nav-stacked">
       <li> <i class="icon-time"></i> '.date('d M Y h:i a',strtotime($created_dt)).'</li>
       </ul>  </div></section>
       </div>
       ';
       $f_status=1;
     }


  }
  if($final_results==''){
   $sql_c_academic='SELECT * FROM  basic_setup_payroll_tb WHERE id=1';
   $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
   $row_c_academic=mysqli_fetch_array($result_c_academic);
   $live_attendance_enable=$row_c_academic['live_attendance'];
   $live_att_photo_enable=$row_c_academic['live_att_photo'];
$final_results='
   <div class="col-xs-12 nopadding"><span style="color:#FFF;">Staff ID</span>
   <input class="form-control input-id" id="staff_id" name="staff_id" type="text" required  size="10" maxlength="10" onchange="this.disabled=true;" autocomplete="off"  autofocus style="font-family: \'barcode\';"/>
   <input name="hide_staff_id" type="hidden" class="input" id="hide_staff_id"  />
   </div>';
    if($live_att_photo_enable==1) {
$final_results.='
<div class="col-xs-12 nopadding text-center" >
<video id="video" width="355" height="266" autoplay ></video>
<canvas id="canvas" width="300" height="255" style="display:none;"></canvas>
</div>
     <script>
     // Put event listeners into place
     window.addEventListener("DOMContentLoaded", function() {
       // Grab elements, create settings, etc.
       var canvas = document.getElementById("canvas"),
         context = canvas.getContext("2d"),
         video = document.getElementById("video"),
         videoObj = { "video": true },
         errBack = function(error) {
           console.log("Video capture error: ", error.code);
         };

       // Put video listeners into place
       if(navigator.webkitGetUserMedia) { // WebKit-prefixed
         navigator.webkitGetUserMedia(videoObj, function(stream){
           video.src = window.webkitURL.createObjectURL(stream);
           video.play();
         }, errBack);
       } else if(navigator.getUserMedia) { // Standard
         navigator.getUserMedia(videoObj, function(stream) {
           video.src = stream;
           video.play();
         }, errBack);
       } else if(navigator.mozGetUserMedia) { // WebKit-prefixed
         navigator.mozGetUserMedia(videoObj, function(stream){
           video.src = window.URL.createObjectURL(stream);
           video.play();
         }, errBack);
       }
            // Trigger photo take
            document.getElementById("staff_id").addEventListener("change", function() {

               document.getElementById("hide_staff_id").focus();
               var staff_id=document.getElementById("staff_id").value;
                 document.getElementById("staff_id").disabled=true;
                 document.getElementById("report_panel").innerHTML = "";
                 document.getElementById("pinNumber").value="";
                   if(staff_id!="")
                   {
              context.drawImage(video, 0, 0, 300, 255);
               var data= canvas.toDataURL("image/jpeg",0.2);
               var file_name="attendance_more.php?staff_id="+staff_id+"&msg=-&flag=1";
               var ajax = new XMLHttpRequest();
               ajax.open("POST",file_name,false);
               ajax.setRequestHeader("Content-Type", "application/upload");
               ajax.send(data);
               var response_text=ajax.responseText;
               if(response_text)
               {
                  if(response_text.trim()==1)
                  {
                   $("#myModal2").modal("show");
                  }
                  else{
                  call_clear();
                   document.getElementById("staff_id").value="";
                   document.getElementById("staff_id").disabled=false;
                   document.getElementById("staff_id").focus();
                  document.getElementById("report_panel").innerHTML =response_text;
                  }
               }
               }
               else {
                   document.getElementById("staff_id").disabled=false;
                   document.getElementById("staff_id").focus();
               }

            });
          }, false);
     ';
     //window.location ="'.$_SERVER['PHP_SELF'].'";
   }

     else
     {

     $final_results.='<script language="JavaScript">
     // Put event listeners into place
     window.addEventListener("DOMContentLoaded", function() {

       // Trigger photo take
       document.getElementById("staff_id").addEventListener("change", function() {
     document.getElementById("hide_staff_id").focus();
     var staff_id=document.getElementById("staff_id").value;
     document.getElementById("staff_id").disabled=true;
     document.getElementById("report_panel").innerHTML = "";
     document.getElementById("pinNumber").value="";
     if(staff_id!="")
     {

       var dataString="staff_id="+staff_id+"&msg=-&flag=1";
       $.ajax({
         type: "POST",
         url: "attendance_more.php",
         data: dataString,
        cache:false,
         async: false,
         success: function(responseText) {
            if(response_text.trim()==1)
            {
             $("#myModal2").modal("show");
            }
            else{
             call_clear();
             document.getElementById("staff_id").value="";
             document.getElementById("staff_id").disabled=false;
             document.getElementById("staff_id").focus();
             document.getElementById("report_panel").innerHTML =responseText;
            }
         }
         });

     }
     else {
         document.getElementById("staff_id").disabled=false;
         document.getElementById("staff_id").focus();
     }
                    });
     }, false); ';
     //   window.location ="'.$_SERVER['PHP_SELF'].'";
       }
    $final_results.='function call_clear()
    {
    document.getElementById("staff_id").value="";
    document.getElementById("report_panel").innerHTML = "";
    document.getElementById("pinNumber").value="";
     document.getElementById("staff_id").disabled=false;
     document.getElementById("staff_id").focus();
    }
     document.getElementById("staff_id").focus();

      $(document).ready(function(){
      $(document).on("click", function(event) {
      document.getElementById("staff_id").focus();
      });
      });

      $(document).ready(function () {
          $(".pass-num").click(function () {
              var num = $(this);
              var text = $.trim(num.find(".pass-txt").clone().children().remove().end().text());
              var pinNumber = $("#pinNumber");
              if(text=="C")
                $(pinNumber).val("");
              else if(text=="GO")
                checkPasscode();
              else if(pinNumber.val().length<4)
                $(pinNumber).val(pinNumber.val() + text);
          });
      });
      function checkPasscode()
      {
      var pinNumber=document.getElementById("pinNumber").value;
      var dataString="pinNumber="+pinNumber+"&flag=2";
      $.ajax({
        type: "POST",
        url: "attendance_more.php",
        data: dataString,
       cache:false,
        async: false,
        success: function(responseText) {
           document.getElementById("staff_id").value="";
           document.getElementById("staff_id").disabled=false;
           document.getElementById("staff_id").focus();
           if(responseText.trim()==1)
           {
             window.location ="'.$_SERVER['PHP_SELF'].'";
           }
           else
           {
           call_clear();
           document.getElementById("report_panel").innerHTML =responseText;
           }
           $("#myModal2").modal("hide");

        }
        });

      }
    </script>
    <div class="col-xs-12 nopadding" id="report_panel"></div>';
    }

    return array($f_status,$final_results,$f_session_type);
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
?>
