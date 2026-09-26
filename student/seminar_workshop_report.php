<?PHP 
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$sql_search="SELECT * FROM student_profile_tb WHERE del=1 AND course_id!=1 AND register_no='$a_username' ";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
$row_search=mysqli_fetch_array($result_search);
$st_id=$row_search['id'];


$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);




?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>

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
			   <!-- Popup message-->
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>

                  

						  <div class="form">
<form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
    <!--
<div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

<div class="form-group ">
<header class="panel-heading">
 Publications
 </header>
   <div class="col-sm-12">
 
 <table class="table table-bordered" width="100%">
    <tr>
        <th>Sl.No</th>
        <th>Journal</th>
        <th>Name of Publication & Title</th>
        <th>Title of the Paper & Authur Name</th>
        <th>Location</th>
        <th>Month & Year</th>
        <th>Volume & Page No</th>
        <th>Points</th>
        <th>Category</th>
        <th>Authorship</th>
        <th>Web Links</th>
        <th>Attachment</th>
    </tr>
    <?PHP
/*
$sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  student_publication_tb WHERE student_id='$st_id'  AND del!=0 ORDER BY p_year ASC,p_month ASC");
 $act=0;
 while(($rows=mysqli_fetch_array($sql_section))!=false)
 {
 $a_id=$row_section['id'];
$p_title=$rows['p_title_name'];
$p_author=$rows['p_author_name'];
$p_journal=$rows['p_journal'];
$p_name=$rows['p_journal_name'];
$p_location=$rows['p_location'];
$p_month=$rows['p_month'];
$p_year=$rows['p_year'];
$p_volume=$rows['p_volume'];
$p_main=$rows['p_main'];
$p_points=$rows['p_points'];
$p_abstract=$rows['p_abstract'];
$p_links=$rows['p_download_link'];
$p_links_1=$rows['p_download_link_1'];
$p_links_2=$rows['p_download_link_2'];
$p_page=$rows['p_page'];
$p_attachment=$rows['p_attachment'];

$p_category=$rows['p_category'];
$p_authorship=$rows['p_authorship'];

$p_title=stripslashes($p_title);
$p_author=stripslashes($p_author);
$p_journal=stripslashes($p_journal);
$p_name=stripslashes($p_name);
$p_location=stripslashes($p_location);
$p_month=stripslashes($p_month);
$p_year=stripslashes($p_year);
$p_volume=stripslashes($p_volume);
$p_main=stripslashes($p_main);
$p_points=stripslashes($p_points);
$p_abstract=stripslashes($p_abstract);
$p_links=stripslashes($p_links);
$p_links_1=stripslashes($p_links_1);
$p_links_2=stripslashes($p_links_2);
$p_page=stripslashes($p_page);

$attachment_link='';

if($p_attachment!='')
{
   $attachment_link='<a href="../files/publication_docs/'.$p_attachment.'" target="new">view</a>'; 
}


$links=$p_links?'<a href="'.$p_links.'" >Link1</a>&nbsp;':'';
$links.=$p_links_1?'<a href="'.$p_links_1.'" >Link2</a>&nbsp;':'';
$links.=$p_links_2?'<a href="'.$p_links_2.'" >Link3</a>':'';

$month_array=array( "1" => "Jan", "2" => "Feb", "3" => "Mar", "4" => "Apr", "5" => "May", "6" => "Jun", "7" => "Jul", "8" => "Aug", "9" => "Sep", "10" => "Oct", "11" => "Nov", "12" => "Dec" );

   echo ' 
 <tr>
    <td rowspan="2">'.($act+1).'</td>
    <td>'.$p_journal.'</td>
    <td>'.$p_name.'<br><b>'.$p_title.'</b></td>
    <td>'.$p_author.'</td>
    <td>'.$p_location.'</td>
    <td>'.$month_array[$p_month].'-'.$p_year.'</td>
    <td>'.$p_volume.'-'.$p_main.'</td>
    <td>'.$p_points.'</td>
    <td>'.$p_category.'</td>
    <td>'.$p_authorship.'</td>
    <td rowspan="2">'.$links.'</td>
    <td rowspan="2">'.$attachment_link.'</td>
 </tr><tr>
    <td colspan="9">'.$p_abstract.'</td>
 </tr>';
  
  

$act++;

// $attachment_counter++;
 }  */
?>
</table> </div>';
</div>
</div>
                      </section></div> -->
                      
                      
<div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

<div class="form-group ">
<header class="panel-heading">
 Seminars & Conference
 </header>
   <div class="col-sm-12">
 
 <table class="table table-bordered" width="100%">
    <tr>
        <th>Sl.No</th>
        <th>Particular</th>
        <th>Type</th>
        <th>Location</th>
        <th>From - To Date</th>
        <th>Web Links</th>
    </tr>
    <?PHP
 $c_type_array=array("National Seminar", "International Seminar", "National Workshop", "National Conference", "International Conference", "Short Term Course", "Training", "Guest Lecture", "Other");
 
 $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  student_seminar_tb WHERE student_id='$st_id'  AND del!=0 ORDER BY s_from_date ASC");
 $act=0;
 while(($rows=mysqli_fetch_array($sql_section))!=false)
 {
 $a_id=$row_section['id'];
$seminar_type=$rows['seminar_type'];
$s_name=$rows['s_name'];
$s_location=$rows['s_location'];
$s_from_date=$rows['s_from_date'];
$s_to_date=$rows['s_to_date'];
$p_links=$rows['p_download_link'];
$p_links_1=$rows['p_download_link_1'];
$p_links_2=$rows['p_download_link_2'];
$attend_conduct=$rows['attend_conduct'];

$seminar_type=stripslashes($seminar_type);
$s_name=stripslashes($s_name);
$s_location=stripslashes($s_location);
$s_from_date=stripslashes($s_from_date);
$s_to_date=stripslashes($s_to_date);

if($s_from_date!='' && $s_from_date!='0000-00-00')
$s_from_date=date('d M Y',strtotime($s_from_date));
else
$s_from_date='';
if($s_to_date!='' && $s_to_date!='0000-00-00')
$s_to_date=date('d M Y',strtotime($s_to_date));
else
$s_to_date='';


$links=$p_links?'<a href="'.$p_links.'" >Link1</a>&nbsp;':'';
$links.=$p_links_1?'<a href="'.$p_links_1.'" >Link2</a>&nbsp;':'';
$links.=$p_links_2?'<a href="'.$p_links_2.'" >Link3</a>':'';


   echo ' 
 <tr>
    <td>'.($act+1).'</td>
    <td>'.$seminar_type.'</td>
    <td>'.$s_name.'</td>
    <td>'.$s_location.'</td>
    <td>'.$s_from_date.' to '.$s_to_date.'</td>
    <td>'.$links.'</td>
 </tr>';
  
  

$act++;

// $attachment_counter++;
 }
?>
</table> </div>';
</div>
</div>
                      </section></div>

  </form>
         </div>
						  <?PHP   echo $report ?>
						       </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>



   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'];?>

   <script>
   $(document).ready(function() {setDatepicker("#from_date","#to_date");  });

   function setDatepicker(frange,trange)
   {

   $( frange ).datepicker( "remove" );
   $( trange ).datepicker( "remove" );

   var frval=$(frange).val();
   var trval=$(trange).val();

   if(trval)
   {
   $(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
   endDate: "'"+trval+"'" });
   }
   else{
     $(frange ).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0  });
   }
   if(frval)
   {
   $(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
   startDate: "'"+frval+"'"  });
   }
   else {
     $( trange ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0   });
   }


   $(frange+", "+trange).change(function(){
   var frval=$(frange).val();
   var trval=$(trange).val();
   if(trval)
   {
   $( frange ).datepicker( "remove" );
   $(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
   endDate: "'"+trval+"'" });
   }
   if(frval)
   {
   $( trange ).datepicker( "remove" );
   $(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
   startDate: "'"+frval+"'"  });
   }
   });
   }
   </script>

  </body>
</html>
