<?PHP 
session_start();
if(empty($_SESSION['empusername_login'])){
header("location:logout");
exit;   // stop here: without exit the script went on and returned the page with its data to requests without a session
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
$academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];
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
text-align: center;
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
        Course
        </label>
        <div class="col-sm-6">
          <select name="search_course" id="search_course" class="form-control"  >
   <?PHP
   $sql_cname="SELECT DISTINCT(course_name) FROM basic_setup_course_tb WHERE  del=1  ORDER BY c_order ASC";
   $result_cname=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cname);
    $counter=0;
     $final_result_details_1.='<option value="All---All">All Courses</option>';
     while(($row_cname=mysqli_fetch_array($result_cname))!=false)
       {
        $ref_course_name=$row_cname['course_name'];
      $final_result_details_1.='<option value="'.$ref_course_name.'---All">'.$ref_course_name.' Courses</option>';
       $final_result_details.='<optgroup label="'.$ref_course_name.'">';

   $sql_section="SELECT * FROM basic_setup_course_tb WHERE  del=1 AND course_name='$ref_course_name' ORDER BY c_order ASC";
   $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
    $counter=0;
     while(($row_section=mysqli_fetch_array($result_section))!=false)
       {

        $c_id=$row_section['id'];
        $full_part_time=$row_section['full_part_time'];
        $degree_name=$row_section['degree_name'];
        $degree_short_name=$row_section['degree_short_name'];
        $department_name=$row_section['department_name'];
        $department_short_name=$row_section['department_short_name'];
        $year_of_start=$row_section['year_of_start'];
        $course_duration=$row_section['course_duration'];
        $ugc_aided=$row_section['ugc_aided'];
        $self_finance=$row_section['self_finance'];

        $degree_name=stripslashes($degree_name);
        $course_duration=stripslashes($course_duration);
        $department_name=stripslashes($department_name);
        $full_part_time=stripslashes($full_part_time);
        if($self_finance==1)
        $u_aided='(U)';
        else
        $u_aided='';

        if($full_part_time=='Part Time')
        $full_part_time=" (P)";
        else
        $full_part_time='';

        if(trim($department_name)!='' && trim($department_name)!='-')
        $department_name=' - '.$department_name;
        else
        $department_name='';
        $final_result_details.=' <option value="'.$ref_course_name.'---'.$c_id.'">'.$degree_name.$department_name.$full_part_time.$u_aided.'  </option>';
      }
        $final_result_details.='</optgroup>';
      }
      echo $final_result_details_1.$final_result_details;
       ?> </select>

        </div>
      </div>


      <div class="form-group ">
        <label  class="control-label col-sm-2">
        Search By
        </label>
        <div class="col-sm-6">
          <label title="Year">  <input name="search_by" type="radio" value="batch" <?PHP echo $c1 ?> onClick="callSearchOption()"/>
              Batch </label>
           <label title="Promotion Pending">  <input name="search_by" type="radio" value="year" <?PHP echo $c2 ?> onClick="callSearchOption()"/>
               Year </label>
        </div>

      </div>


      <div class="form-group ">
        <?PHP
            $hide_1=$hide_2=' style="display:none;" ';
            if($search_by_ref=='year')
            $hide_2='';
            else
            $hide_1='';



            $final_result_details='  <div id="batch_search_span" '.$hide_1.'>
            <label  class="control-label col-sm-2">
            Batch
            </label><div class="col-sm-6"> <select name="course_batch" id="course_batch" class="form-control" >
            <option value="All">--All Batch--</option>';
            $sql_hint="SELECT DISTINCT(academic_year) FROM student_profile_temp_tb WHERE del=1 ORDER BY academic_year DESC";
            $result_hint=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_hint);
            while(($row_hint=mysqli_fetch_array($result_hint))!=false)
            {
            $academic_year=$row_hint[0];
            $final_result_details.='<option  value="'.$academic_year.'">'.$academic_year.'</option>';
            }
            $final_result_details.='</select></div></div>';

            $final_result_details.='<div id="year_search_span" '.$hide_2.'><label  class="control-label col-sm-2">
            Year
            </label><div class="col-sm-6"> <select name="course_year" id="course_year" class="form-control" >
            <option value="All___">All Year</option>';
            $final_result_tmp='<option value="All___regular">All Regular</option>';
            $final_result_tmp1='<option value="All___additional">All Additional</option>';
            for($i=1;$i<=5;$i++)
            {
            $ac_year=convertNYear($i,'U.G');
            $final_result_tmp.='<option value="'.$i.'___regular"  > '.$ac_year.' Year (R)</option>';
            $final_result_tmp1.='<option value="'.$i.'___additional"  > '.$ac_year.' Year (A)</option>';
            }
            $final_result_details.=$final_result_tmp.$final_result_tmp1.'</select></div></div>';
            echo $final_result_details;
        ?>


      </div>
      </div>

            <div class="col-sm-6">
              <div class="form-group ">  <label  class="control-label col-sm-2"> Title </label>
                <div class="col-sm-8"><input name="report_title" id="report_title" class="form-control" /></div></div>
              <div class="form-group "><label  class="control-label col-sm-2"> Enable </label><div class="col-sm-8"><label ><input type="checkbox" name="s_header" id="s_header" value="1" /> Header &nbsp; </label> <label > &nbsp; <input type="checkbox" name="s_no" id="s_no" value="1" /> S.No. </label></div></div>

              <div class="form-group ">
                <label  class="control-label col-sm-2"> Show </label>
                <div class="col-sm-8">
                  <label ><input name="discontinued" type="radio" id="discontinued" value="Regular" checked="checked" /> Regular &nbsp; </label>
                  <label ><input name="discontinued" type="radio" id="discontinued" value="Discontinue" /> Discontinue &nbsp; </label>
                  <label ><input name="discontinued" type="radio" id="discontinued" value="All" /> All &nbsp; </label>
                <br><br> </div>
              </div>
            </div>

      </div>
    </div>
    </div>
      </section>
    </div>

    <div class="col-sm-3">
      <?PHP
        $search_by_ref=$_POST['search_by'];
        $c1=$c2=$c3='';
        if($search_by_ref=='pending')
        $c3='checked';
        else if($search_by_ref=='year')
        $c2='checked';
        else
        $c1='checked';
      ?>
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

$field_name_list['Admission Information']=array("Application No", "Admission No", "Admission Date", "Source", "Batch", "Course", "Year", "Academic Year", "AR Number", "Rank", "NEET Admit No", "NEET Roll No", "NEET Score");

$field_name_list['Register Information']=array("Roll No", "Register No", "Biometric R.No", "Student Full Name","Student Title", "Student Name",  "Student Initial" ); 

$field_name_list['DME Tuition Fees']=array("TF Receipt Date",  "TF Recipt No.", "TF Amount" );

$field_name_list['Personal1 Information']=array("Aadhar No", "Father's Name", "Mother's Name", "Gender", "DOB", "Blood Group", "Willingness to donate Blood");

$field_name_list['Personal2 Information']=array("Religion", "Community", "Caste", "Nationality", "Scholarship", "First Graduate", "Hostel");

$field_name_list['Parent Information']=array( "Father's Occupation", "Father's M.Income", "Mother's Occupation", "Mother's M.Incoome");

$field_name_list['Guardian']=array("Staying With Guardian",  "Relationship", "Guardian Name", "Guardian Mobile No", "Guardian Email", "Guardian Address", "Guardian City", "Guardian Pincode");

$field_name_list['Contact']=array("Student Mobile No",  "Father's Mobile No", "Mother's Mobile No", "Telephone No", "Student Email", "Father's Email", "SMS Mobile No");

$field_name_list['Permanet Address']=array("Permanet Address Fully","P.Door No",  "P.Street", "P.Post", "P.Taluk", "P.District", "P.State", "P.Pincode");

$field_name_list['Communication Address']=array("Communication Address Fully","C.Door No",  "C.Street", "C.Post", "C.Taluk", "C.District", "C.State", "C.Pincode");

$field_name_list['Identification Mark']=array("Personal Identification");

$field_name_list['Mark Sheet']=array("Mark Sheet");

 $sql_section_a=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Attachment"  AND del!=0 ORDER BY category_order ASC');
 $act=0;

 while(($row_section_a=mysqli_fetch_array($sql_section_a))!=false)
 {
 $a_id=$row_section_a['id'];
 $category_name=$row_section_a['category_name'];
 $category_sname=$row_section_a['category_sname'];
$attachment_name[]='CR_'.$a_id.'_'.$category_name;
$act++;
}


$field_name_list['Attachments']=$attachment_name;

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
   <script src="student_profile_temp_export.js" type="text/javascript"></script>
  </body>
</html>
