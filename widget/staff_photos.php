<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

 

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
     <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>
    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >



      <div class="col-sm-12" >


          <div class="row"><div class="col-sm-12 student_container2">
          <section class="panel">
          <div class="panel-body">
          <div class="col-sm-12">
          <div class="form">
             <div class="form-group ">
               <div class="col-sm-12 padding-tb15">
                   <input name="Submit2" type="button" class="btn btn-info" id="Submit" onclick="print_student_details()" value="Print" />
               </div>
             </div>

             <div class="form-group "  >
               <div class="col-sm-12">
            <div class="col-sm-12" id="form_details_panel">
                <style> 
                @font-face {
                  font-family: "droidsans";
                 src: url("https://www.apdch.edu.in/style/fonts/droidsans.ttf");
                src:url("https://www.apdch.edu.in/style/fonts/droidsans.woff") format("woff"), url("https://www.apdch.edu.in/style/fonts/droidsans.eot") format("eot");
                }
                 
                h1,h2,h3,h4,h5,h6,p,p a,ul li, ul li a,div,p img,img
                {
                font-family: droidsans,sans-serif;
                padding:0;
                margin:0;
                }
                
                .c_members{ width:907px; float:left; padding:0px; margin:0px 0px 0px 5px;  border-top:solid 1px #999;   border-left:solid 1px #999;  }
                                
                body{padding:0px; margin:0px;}
                .members_list {
                 width:150px;
                 height:220px;
                 float:left; 
                 border-right:solid 1px #999;
                }
                
                .members_image {
                 width:100%;
                 height:130px;
                 overflow:hidden;
                }
                .members_image img {
                 height:100%;
                 width:100%;
                }
                .members_details {
                 width:100%;
                 height:90px;
                 overflow:hidden; 
                 border:solid 0px #ccc;
                }
                .members_details .members_name {
                 font-size:0.94em;
                 color:#000;
                 line-height:18px;
                 padding:10px 5px 0px;
                 font-weight:bold;
                }
                .members_details .members_name.small {
                 font-size:0.8em;
                }
                .members_details .members_designation {
                 font-size:12px;
                 color:#333;
                 line-height:14px;
                  padding:0px 5px;
                }
                .members_details .members_company {
                 font-size:12px;
                 color:#666;
                 line-height:14px;
                }
                .members_details .members_designation.small {
                 font-size:11px;
                 line-height:14px;
                }
                .members_details .members_company.small {
                 font-size:11px;
                 line-height:14px;
                }
                .members_list .members_image img {
                 transform:scale(1);
                 transition:all 0.5s ease 0s;
                }
                 
                .members_details.member-1 {
                 background:rgba(16,168,63,0.2);
                }
                .members_details.member-2 {
                 background:rgba(249,179,22,0.3);
                }
                .members_details.member-3 {
                 background:rgba(242,105,38,0.3);
                }
                .members_details.member-4 {
                 background:rgba(238,40,38,0.4);
                }
                .members_details.member-5 {
                 background:rgba(248,23,148,0.4);
                }
                .members_details.member-6 {
                 background:rgba(246,13,255,0.2);
                } 
                </style>
               
               <?PHP 
                $bg_color=array('member-1','member-2','member-3','member-4','member-5','member-6');
                $counter=0;
                $limit=6;
                
                 $sql_section='SELECT * FROM  staff_desg_master WHERE  del=1 ORDER BY d_order ASC';
                $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                $designation_array=array();
                while(($row_section=mysqli_fetch_array($result_section))!=false)
                {
                    $s_id=$row_section['id'];
                    $category_name=$row_section['name'];
                    $designation_array[$s_id]=stripslashes($category_name);
                }
                
                
                $sql_order=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT GROUP_CONCAT( s_order SEPARATOR ', ') FROM staff_order"));
                $staff_order=trim($sql_order[0]);
                if(substr($staff_order,-1)==',')
                $staff_order=substr($staff_order,0,-1);
                 
                $staff_order_str='';
                if($staff_order)
                $staff_order_str="ORDER BY FIELD(A.id, $staff_order) ";
    
    
                $sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
            	$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
            	while(($row_section=mysqli_fetch_array($result_section))!=false)
            	{
            	$c_id=$row_section['id'];
            	$category_name=$row_section['name'];
            	$category_name=stripslashes($category_name);
            	 
                 $sql_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.id), A.staff_id, A.staff_name, A.staff_initial, A.staff_title, B.designation, A.staff_profile  
                 FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id  WHERE  A.del=1  
                 AND  (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1 AND B.is_academic=1 AND B.department='$c_id'  AND  (B.to_date>DATE(NOW()) 
                 OR B.to_date='0000-00-00') $staff_order_str");
                 $staff_data_tmp='';
                while(($row_search=mysqli_fetch_array($sql_search))!=false)
                {
                  $sid=$row_search[0];
                  $staff_id=$row_search[1];
                  $staff_name=$row_search[2];
                  $staff_initial=$row_search[3];
                  $staff_title=$row_search[4];
                  $staff_designation=$row_search[5];
                  $staff_profile=$row_search[6];
                  if($staff_title)$staff_title.='. ';
                  $staff_name=trim(stripslashes($staff_title.' '.$staff_initial.' '.$staff_name));
                  $staff_designation=$designation_array[$staff_designation];
                  
                  
                   if($staff_designation && strlen($staff_designation)>35)
                	{
                	$staff_designation=' <p class="members_designation small">'.$staff_designation.'</p>';  
                	}
                	else if($staff_designation )
                	{
                	
                	$staff_designation=' <p class="members_designation">'.$staff_designation.'</p>';  
                	}
                	 
                $picture_link='';
                $file_name1="files/staff_idcard/".strtoupper(strtolower($staff_id)).".png"; 
                if(file_exists($file_name1))
                $picture_link="<img src='$file_name1'  />";
                  
                  $bgcolor=$bg_color[$counter%$limit];
                  $staff_data_tmp.='  <div class="members_list"> <div class="members_image">'.$picture_link.'</div>
                	<div class="members_details '.$bgcolor.'">
                	<p class="members_name">'.$staff_name.'</p>
                	'.$staff_designation.'
                	</div>
                	</div> 
                	';
                	$counter++;  
                  
                }
                
                if($staff_data_tmp)
                echo '<div class="c_members1" ><h2 style="clear:both;  padding:20px 0px;">'.$category_name.'</h2>
                <div class="c_members" >'.$staff_data_tmp.'</div></div>';
            	
            	}
               
               ?>
               </div>
            </div>
            </div>
            </div>
                </div>
          </div>
    </div>
          </section>
          </div></div>
        </div>


  </form>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span> <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_time_picker'] ?>
   <script>


 function print_student_details()
{


 
  var content=document.getElementById('form_details_panel').innerHTML
  var pwin=window.open('','print_content',"scrollbars=yes");

  pwin.document.open();
  pwin.document.write('<html><body onload="window.print()">'+content+'</body></html>');
pwin.document.close();
 
setTimeout(function(){},1000);



}

   </script>

  </body>
</html>
