<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');


$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);


$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_array['P.G']=$row_c_academic['pg_academic_year'];
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic']; ?>
  <style>
.ui-widget-content {
background-color: #e4c2cf !important;
border-radius: 0px !important;
margin: 15px;}
#catalog ul{margin-left:0px;}
#catalog li{
list-style:none;
margin-top: 5px;
margin-right: 0px;
margin-bottom: 5px;
margin-left: -10px;
}
li {
list-style-type: none;
}
ol li {
list-style-type:decimal;
}
#catalog li:active{
list-style:none;
margin-top: 10px;
margin-right: 0px;
margin-bottom: 10px;
margin-left: 0px;
}
  .report_fields{padding: 30px 15px 30px 10px; }
.report_fields{padding-left:40px; height:100%; }
.report_fields:hover{
 -moz-box-shadow:    inset 0 0 10px #F89898;
 -webkit-box-shadow: inset 0 0 10px #F89898;
 box-shadow:         inset 0 0 10px #F89898;
 }
.report_fields li{
cursor:pointer;
font-family: Arial, Helvetica, sans-serif;
color:#333333;
font-size:0.9em;
margin: 0px;
padding-top: 0px;
padding-right: 0px;
padding-bottom: 0px;
padding-left: 8px;
}
</style>

<style type="text/css">
.f_list{
-moz-box-shadow:inset 0px 0px 0px 0px #ffffff;
-webkit-box-shadow:inset 0px 0px 0px 0px #ffffff;
box-shadow:inset 0px 0px 0px 0px #ffffff;
background:-webkit-gradient( linear, left top, left bottom, color-stop(0.05, #ededed), color-stop(1, #dfdfdf) );
background:-moz-linear-gradient( center top, #ededed 5%, #dfdfdf 100% );
filter:progid:DXImageTransform.Microsoft.gradient(startColorstr='#ededed', endColorstr='#dfdfdf');
background-color:#ededed;
-webkit-border-top-left-radius:0px;
-moz-border-radius-topleft:0px;
border-top-left-radius:0px;
-webkit-border-top-right-radius:0px;
-moz-border-radius-topright:0px;
border-top-right-radius:0px;
-webkit-border-bottom-right-radius:0px;
-moz-border-radius-bottomright:0px;
border-bottom-right-radius:0px;
-webkit-border-bottom-left-radius:0px;
-moz-border-radius-bottomleft:0px;
border-bottom-left-radius:0px;
text-indent:-13px;
border:1px solid #dcdcdc;
display:inline-block;
color:#777777;
font-family:Arial;
font-size:12px;
font-weight:bold;
font-style:normal;
line-height:18px;
text-decoration:none;
text-align:left;
text-shadow:1px 1px 0px #ffffff;
padding-top: 3px;
padding-right: 10px;
padding-bottom: 3px;
padding-left: 30px;
margin: 0px;
cursor:pointer;
width:80%;
}

.f_list1{

text-indent:-13px;
display:inline-block;
color:#FFFFFF;
font-family:Arial;
font-size:13px;
font-weight:bold;
line-height:18px;
text-decoration:none;
text-align:center;
padding-top: 3px;
padding-right: 10px;
padding-bottom: 3px;
padding-left: 25px;
margin: 0px;
cursor:pointer;
width:80%;
background-color:#B7677F;
}
.f_list:hover {
background:-webkit-gradient( linear, left top, left bottom, color-stop(0.05, #dfdfdf), color-stop(1, #ededed) );
background:-moz-linear-gradient( center top, #dfdfdf 5%, #ededed 100% );
filter:progid:DXImageTransform.Microsoft.gradient(startColorstr='#dfdfdf', endColorstr='#ededed');
background-color:#dfdfdf;
}
.f_list:active {
position:relative;
top:1px;
background-color:#F9F9F9;
}
.clicked_style{
background-color:#B9B9B9;
}
#catalog{
height:400px;
width:250px;
overflow-x:visible;
overflow-y:scroll;

}
</style>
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
    <div class="col-sm-12 student_container2">
      <?PHP
        $search_by_ref=$_POST['search_by'];
        $c1=$c2='';
        if($search_by_ref=='year')
        $c2='checked';
        else
        $c1='checked';
      ?>
      <section class="panel">
      <header class="panel-heading">
      Filter
      </header>
      <div class="form">
<div class="row">
        <div  class="col-sm-12">
        <div  class="col-sm-6">
        <div class="form-group ">
        <label  class="control-label col-sm-2">
        Category
        </label>
        <div class="col-sm-6">
          <select name="search_course" id="search_course" class="form-control"  >
  				<option value="">All</option>
          <?PHP

          $sql_student="Select DISTINCT(B.id),B.category_name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1 AND (A.releaving_date > DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.category='Category' ORDER BY A.job_category ASC ";
          $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
          while(($rows_student=mysqli_fetch_array($result_student))!=false)
          {
          $class_course_id=$rows_student[0];
          $class_course_ref=$rows_student[1];
          echo "<option value='".$class_course_id."' >".$class_course_ref."</option>";
          }

  	   ?>
  	   </select>

        </div>
      </div>


      <div class="form-group ">
        <label  class="control-label col-sm-2"> Show </label>
        <div class="col-sm-8">
          <label ><input name="discontinued" type="radio" id="discontinued" value="Regular" checked="checked" /> Regular &nbsp; </label>
          <label ><input name="discontinued" type="radio" id="discontinued" value="Discontinue" /> Discontinue &nbsp; </label>
          <label ><input name="discontinued" type="radio" id="discontinued" value="All" /> All &nbsp; </label>
        <br><br> </div>
      </div>



      </div>

            <div class="col-sm-6">
              <div class="form-group ">  <label  class="control-label col-sm-2"> Title </label>
                <div class="col-sm-8"><input name="report_title" id="report_title" class="form-control" /></div></div>
              <div class="form-group "><label  class="control-label col-sm-2"> Enable </label><div class="col-sm-8"><label ><input type="checkbox" name="s_header" id="s_header" value="1" /> Header &nbsp; </label> <label > &nbsp; <input type="checkbox" name="s_no" id="s_no" value="1" /> S.No. </label></div></div>


            </div>

      </div>
    </div>
    </div>
      </section>
    </div>

    <div class="col-sm-3">

      <section class="panel">
      <header class="panel-heading">
      Fields
      </header>
      <div class="col-sm-12">
      <div class="form">
        <div class="form-group ">
        <div class="col-sm-12">
        <div id="products">

	<div id="catalog" >
			<ul>
			<?PHP

	  
$field_name_list['Staff Details']=array("Staff ID",  "Staff Full Name","Staff Title", "Staff Name","Staff Initial","Staff Old ID","Staff Bio-ID"); 
	  
$field_name_list['Job Details']=array("Joined Date", "Category", "Department", "Designation", "Levels", "Payroll Type"); 

$field_name_list['Personal 1']=array("Gender", "DOB", "Blood Group", "Religion", "Community", "Caste", "Marital Status","Age"); 

$field_name_list['Personal 2']=array("Father Name", "Mobile1", "Mobile2", "Email", "Discontinued", "Reason"); 

$field_name_list['Proof of Residence & Photo ID']=array("Aadhar No", "Passport No", "Driving License", "Voter-ID No", "Electricity Service No.", "PAN No.", "Quarters/Rental Agreement");
$field_name_list['Experience']=array("Previous Experience", "RIT Experience", "Total Experience");

$field_name_list['Permanent Address']=array("Full Address", "Door No.", "Street",  "Post", "Taluk", "District", "State", "Pincode"); 

$field_name_list['Communication Address']=array("Full_Address", "Door_No.", "Street.",  "Post.", "Taluk.", "District.", "State.", "Pincode."); 

$field_name_list['Educational Qualification']=array("UG", "UG YOP", "UG RIT", "UG Reg", "PG", "PG YOP", "PG RIT", "PG Reg", "P.Hd", "P.Hd Year","UG University","PG University", "P.Hd University",  "Educational Qualification");


$field_name_list['Bank Details']=array("A/c No.", "A/c Name",  "Bank Name", "Branch", "IFSC Code", "PAN No.", "PF Acc.No.","ESI No.");

require_once(dirname(__FILE__).'/staff_profile_export_transport_lib.php');
$field_name_list['Staff Transport Details']=cis_spx_fields();


				$list_details='';
foreach($field_name_list as $key1=>$value1)
{
$list_details.='<input id="'.trim(str_replace(' ','',$key1)).'" type="hidden" value="'.implode(',',$field_name_list[$key1]).'"/>';
echo '<ul onclick="call_category(\''.trim(str_replace(' ','',$key1)).'\')"><span class="f_list1">'.$key1.'</span></ul>';
			foreach($field_name_list[$key1] as $key=>$value)
			{
			echo '<li onclick="call_add(\''.$value.'\')"><span class="f_list">'.$value.'</span></li>';
			}
}

			?>
				</ul>
					<?PHP echo $list_details; ?>
	</div>
</div>
</div>
</div>
      <div class="form-group ">
      <label  class="control-label col-sm-4">
      New Fields
      </label>
      <div class="col-sm-4">
        <input name="empty_field" id="empty_field" class="form-control">
      </div>
      <div class="col-sm-2">
        <input name="empty_Field" type="button" class="btn btn-sm btn-info" value="Add" onClick="call_add(form.empty_field.value)" />
      </div>
      </div>

      </div>
      </div>
      </section>
    </div>


      <div class="col-sm-9" id="form_details_pane">
        <div class="row"><div class="col-sm-12 student_container2">
      <section class="panel">
        <div class="col-sm-12">
        <div class="form">
          <div class="form-group">
            <div class="col-sm-12   padding-tb15"></div><div class="col-sm-3   padding-tb15">
            <input type="button" name="Submit" value="Print" class="btn btn-lg btn-danger" onClick="call_export('print')" />

          </div><div class="col-sm-3   padding-tb15">
            <input type="button" name="Submit" value="Export XLS" class="btn btn-lg btn-danger" onClick="call_export('xls')" />
          </div>
		  <div class="col-sm-3   padding-tb15">
            <input type="button" name="Submit" value="Clear" class="btn btn-lg btn-danger" onClick="call_clear()" />
          </div>
          </div>
        </div>
      </div>
      <div class="form-group ">
        <div id="cart">
        <div id="report_id"></div>

        <div class="ui-widget-content">
        <ol class="td_border report_fields">
        <li class="placeholder">Place your fields</li>
        </ol>
        </div>
        </div>
      </div>
        <div class="form-group ">
          <div class="col-sm-6 padding-tb15">&nbsp; &nbsp; &nbsp;  </div>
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
  <span id="update_script">  </span>
   <?PHP   echo $basic_js_details_array['basic']; ?>
   <script src="staff_profile_export.js?v=1" type="text/javascript"></script>
  </body>
</html>
