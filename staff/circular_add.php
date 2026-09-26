<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
/*** F5 ****/
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
/*** F5 ****/
  if($_POST['Submit']=='Submit')
  {
$u_page_title=$_POST['page_title'];
$u_page_desc=$_POST['page_desc'];
$u_from_date=$_POST['from_date'];
$u_to_date=$_POST['to_date'];
$u_a_for=$_POST['a_for'];

$u_c_desc=$_POST['c_desc'];
$u_c_inc_dear=$_POST['c_inc_dear'];
$u_c_address=$_POST['c_address'];
$u_c_format=$_POST['c_format'];
$u_c_for=$_POST['c_for'];
$u_from_date=$_POST['from_date'];
$u_to_date=$_POST['to_date'];
$u_cs_title=$_POST['cs_title'];
$u_c_title=$_POST['c_title'];
$u_c_attach=$_POST['c_attach'];
$u_circular_from=$_POST['circular_from'];
$t_copyto_dept=$_POST['copyto_dept'];
$t_copyto_board=$_POST['copyto_board'];
$t_cs_signature=$_POST['cs_signature'];
$u_cs_venue=$_POST['cs_venue'];

$t_copyto_staff=$_POST['copyto_staff'];
$u_c_acknowledge=$_POST['c_ack'];

      
$u_copyto_dept=addslashes(implode(',',$t_copyto_dept));
$u_copyto_board=addslashes(implode(',',$t_copyto_board));
$u_cs_signature=addslashes(implode(',',$t_cs_signature));
$u_copyto_staff=addslashes(implode(',',$t_copyto_staff));


$u_c_title=addslashes($u_c_title);
$u_c_attach=addslashes($u_c_attach);
$u_cs_title=addslashes($u_cs_title);
$u_c_for=addslashes($u_c_for);
$u_c_format=addslashes($u_c_format);
$u_c_address=addslashes($u_c_address);
$u_c_inc_dear=addslashes($u_c_inc_dear);
$u_c_desc=addslashes($u_c_desc);
      
$u_circular_from=addslashes($u_circular_from);
$u_cs_venue=addslashes($u_cs_venue);
if($u_from_date)
$u_from_date=date('Y-m-d',strtotime($u_from_date));
if($u_to_date)
$u_to_date=date('Y-m-d',strtotime($u_to_date));
$c_status=0;
if($u_cs_signature==''){
$c_status=1;
}

/************File Attachment****************/
$insert_count=0;
$attach_condition1 = $_FILES['c_attach']['name'];
/*********************Upload Condition One*********************/
if( $attach_condition1 !="")
{
$path_info = pathinfo($_FILES['c_attach']['name']);
// remove escape characters from $_POST array
$fileSize = $_FILES['c_attach']['size'];
$fileSize= $fileSize/1024;
if($fileSize<2048)
{
if (!in_array(strtolower($path_info['extension']),array('pdf','jpeg','gif','jpg','png')))//array('jpeg','gif','jpg')
{
//  die ("Cannot Upload This Type of File:: Only Image Format");
$insert_count="1";
 $report='<div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="uil uil-user-check  me-2"></i><strong>Wrong!</strong> Please Upload  PNG,JPEG,GIF Formats...<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
}else{

// remove escape characters from $_POST array
$fileName = $_FILES['c_attach']['name'];
$tmpName  = $_FILES['c_attach']['tmp_name'];
$fileSize = $_FILES['c_attach']['size'];
$fileType = $_FILES['c_attach']['type'];

$fp      = fopen($tmpName, 'r');
$content = fread($fp, filesize($tmpName));
$content = addslashes($content);
fclose($fp);

if(!get_magic_quotes_gpc())
{
$fileName = addslashes($fileName);
}
//generate random number
$random_digit=rand(0000,9999);
$new_file_name=$random_digit.$fileName;
//echo "New_file_name".$new_file_name;
$path= "../files/circular/".$new_file_name;

// ***********************************
//if(copy($HTTP_POST_FILES['p_picture']['tmp_name'], $path))(some timesthis code  works in some servers)
if(copy($_FILES['c_attach']['tmp_name'], $path))//(some times this code works in some servers)
{ }
else
{
echo "Error";
}
}//else condition for jpeg document file
$attach_file_1 =str_replace(" ","%20",$new_file_name);


}else
{
$insert_count="1";
 $report='<div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="uil uil-user-check  me-2"></i><strong>Wrong!</strong>  Image Size Must be less than 2 MB...<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
}
}

    
$sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO circular_tb(title, s_title, c_date, a_for, c_format, dear_include, address_type, c_acknowledge, description, to_date, c_from,c_attach, c_venue, to_dept,to_staff, to_board, c_signature, c_status, created_dt, created_ip, created_by ) VALUES ('$u_c_title', '$u_cs_title',  '$u_from_date', '$u_c_for', '$u_c_format', '$u_c_inc_dear', '$u_c_address','$u_c_acknowledge', '$u_c_desc', '$u_to_date', '$u_circular_from','$attach_file_1', '$u_cs_venue', '$u_copyto_dept','$u_copyto_staff', '$u_copyto_board', '$u_cs_signature', '$c_status', '$a_user_dt', '$a_user_ip', '$a_username' )"); 
if($sql_query)
{
  ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful',1,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success alert-dismissible fade show" role="alert"><i class="uil uil-user-check  me-2"></i><strong>Success!</strong> Your details are added... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';

}
}

}//f5
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}


?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>
	<style>
	   #staff_span {display:none};
	</style>
  </head>

  <body data-layout="horizontal" data-topbar="dark" >

    <!-- <body data-layout="horizontal"> -->

    <!-- Begin page -->
    <div id="layout-wrapper">

      <!--header start-->
      <?PHP     require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <!--<?PHP    /* require('sidebar.php'); */?>-->
      <!--sidebar end-->
      <!--main content start-->
     <div class="hori-overlay"></div>
    


        <!-- ============================================================== -->
        <!-- Start right Content here -->
        <!-- ============================================================== -->
        <div class="main-content">
            <div class="page-content">
                <div class="container-fluid">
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

                  <div class="col-lg-9"><section class="card">
                       <div class="card-body">

						  <div class="form">
                     <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

                    <div class="form-group ">
                   		 <label for="c_title" class="control-label col-sm-2">Title  <span class="text-danger">*</span></label>
                   		 <div class="col-sm-3"> <input name="c_title" type="text" class="form-control" maxlength="40" required/>
                   		 </div>
                    </div>
					<div class="form-group ">
                   		 <label for="cs_title" class="control-label col-sm-2">Sub Title  <span class="text-danger">*</span></label>
                   		 <div class="col-sm-3"> <input name="cs_title" type="text" class="form-control" maxlength="255" required/>
                   		 </div>
                    </div>
					<div class="form-group ">
					<label for="i_date" class="control-label col-sm-2">Date <span class="text-danger" >*</span></label>
					<div class="col-sm-3">
					<input name="from_date" type="text"  class="form-control calendar"  id="from_date"  required value="<?PHP echo date('d-m-Y'); ?>"  maxlength="10" />
					</div> 
					</div>  
                     
					<div class="form-group "> 
					 <label for="circular_from" class="control-label col-sm-2">From </label>
					 <div class="col-sm-3"> 
                         <select name="circular_from" id="circular_from" class="form-select" >
                             <option value="">--Select--</option>
                             <?PHP
                             
                             $a_username=$_SESSION['stclgusername_login'];
                              $sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.dept_id FROM  dept_auth AS A INNER JOIN staff_profile_tb AS B ON A.dept_hod=B.id WHERE A.del=1 AND B.del=1 AND B.staff_id="'.$a_username.'" '));
                              $sql_staff_list=explode(',', $sql_desig[0]);
                            $department_str='';  
                            $sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
                            $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                            while(($row_section=mysqli_fetch_array($result_section))!=false)
                            {
                            $c_id=$row_section['id'];
                            $category_name=$row_section['name'];
                            $category_name=stripslashes($category_name); 
                            if(in_array($c_id,$sql_staff_list))
                            {
                              $department_str.='<option value="'.$c_id.'">'.htmlentities($category_name,ENT_QUOTES).'</option>';  
                            }
                            
                            }
                             echo $department_str;
                             
                           ?>
                         </select>
                          
                        
                    </div>
					</div>
                         
                         
					<div class="form-group "> 
					 <label for="c_format" class="control-label col-sm-2">Format </label>
					 <div class="col-sm-8"> 
					 <label>  <input  class="form-check-input" name="c_format" type="radio" value="format1" /> Postal Letter </label> (<a href="../img/circular_format_1.jpg" target="_blank">Preview</a>) 
					<!-- <label>  <input   name="c_format" type="radio" value="format2" /> Letter Head </label> (<a href="img/circular_format_2.jpg" target="_blank">Preview</a>) --> 
					 <label> <input  class="form-check-input" name="c_format" type="radio" checked value="format3" /> Letter Head Color </label> (<a href="../img/circular_format_3.jpg" target="_blank">Preview</a>)  
					 </div>
					</div>
					
					<div class="form-group "> 
					 <label for="c_inc_dear" class="control-label col-sm-2">Include Dear </label>
					 <div class="col-sm-8"> 
					 <label>  <input class="form-check-input"  name="c_inc_dear" type="radio" value="father_name" /> Father Name / Staff Name  </label>
					<label>  <input class="form-check-input"  name="c_inc_dear" type="radio" value="student_name" /> Student Name / Staff Name  </label>
					<label>  <input  class="form-check-input" name="c_inc_dear" type="radio" checked value="none" /> None </label> 
					</div>
					</div>
					
					
					
					<div class="form-group "> 
					 <label for="c_address" class="control-label col-sm-2">Include Address </label>
					 <div class="col-sm-8"> 
					 <label>  <input class="form-check-input"  name="c_address" type="radio" checked value="permanent_address" /> Permanent Address  </label>
					<label>  <input  class="form-check-input" name="c_address" type="radio" value="communication_address" /> Communication Address  </label>
					<label>  <input class="form-check-input"  name="c_address" type="radio" value="none" /> None </label> 
					</div>
					</div>
                        
                    
                     
					<div class="form-group "> 
					 <label for="c_for" class="control-label col-sm-2">Copy to </label>
					 <div class="col-sm-2"> 
					 <label>  <input class="form-check-input" name="c_for" type="radio" value="all" onclick="stafflist('all')" /> All </label>
					<label>  <input class="form-check-input"  name="c_for" type="radio" value="student" onclick="stafflist('student')" /> Student </label>
					<label>  <input class="form-check-input"  name="c_for" type="radio" value="staff"  onclick="stafflist('staff')" /> Staff </label></div>
					
                     <div class="col-sm-3">
                         <label>Department</label>
                       <select name="copyto_dept[]" id="copyto_dept" class="form-control multiple" multiple onchange="call_scategory(0,this.value)"> 
                             <?PHP 
                             $department_str='';  
                            $sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
                            $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                            while(($row_section=mysqli_fetch_array($result_section))!=false)
                            {
                            $c_id=$row_section['id'];
                            $category_name=$row_section['name'];
                            $category_name=stripslashes($category_name); 
                            
                              $department_str.='<option value="'.$c_id.'">'.htmlentities($category_name,ENT_QUOTES).'</option>';  
                            
                            
                            }
                             echo $department_str; 
                           ?>
                         </select>
                     </div>
                     
                     
                   
                     <div class="col-sm-2" id="staff_span">
                         <label>Staff</label>
                       <select name="copyto_staff[]" id="copyto_staff" class="form-control multiple" multiple> 
                            
                         </select>
                     </div>
                     
                     <div class="col-sm-2">
                         <label>Board</label>
                         <select name="copyto_board[]" id="copyto_board" class="form-control multiple" multiple> 
                            <?PHP
                             
                            $copyto_str='';
                            $sql_section='SELECT * FROM  circular_setup WHERE del=1 AND c_type="copyto" ORDER BY c_order ASC';
                            $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                            while(($row_section=mysqli_fetch_array($result_section))!=false)
                            {
                            $c_id=$row_section['id'];
                            $category_name=$row_section['name'];
                            $category_name=stripslashes($category_name); 
                            $copyto_str.='<option  value="'.$c_id.'"> '.htmlentities($category_name,ENT_QUOTES).' </option>';
                            }
                             echo $copyto_str;
                             
                           ?>
                         </select>
                     </div>
                             
</div>   

                    <div class="form-group ">
                        <label for="page_desc" class="control-label col-sm-2">Circular Acknowledge </label>
                        <div class="col-sm-8"> 
    					 <label>  <input class="form-check-input"  name="c_ack" type="radio"  value="1" /> Acknowledge  </label>
    					<label>  <input class="form-check-input"  name="c_ack" type="radio" value="2" /> Acknowledge & Reply  </label>
    					<label>  <input class="form-check-input"  name="c_ack" type="radio" checked value="0" /> None </label> 
    					</div>
					</div>
					
                    <div class="form-group ">
                    <label for="page_desc" class="control-label col-sm-12">Description <span class="text-danger">*</span></label>
                    <div class="col-sm-7"><textarea name="c_desc" class="form-control" rows="5"  id="elm2" required></textarea>
                    </div>
					<div class="col-sm-5">References:  
					<table class="table table-bordered" style="font-size:11px;">
					<tr><td>_insert_student_staff_name_ <td>Student or staff name display</td></tr>
					<tr><td>_insert_parent_name_ <td>Parent name display</td></tr>
					<tr><td>_insert_parent_relation_ <td>Parent relation (S/o or D/o) display</td></tr>
					<tr><td>_insert_he_she_ <td>he or she display</td></tr>
					<tr><td>_insert_his_her_ <td>his / her display</td></tr>
					<tr><td>_insert_he_she_tc_ <td>He or She title case display</td></tr>
					<tr><td>_insert_his_her_tc_ <td>His / Her title case display</td></tr>
					<tr><td>_insert_register_no_ <td>Student Register No. display</td></tr>
					<tr><td>_insert_course_name_ <td>BDS / MDS display</td></tr>
					<tr><td>_insert_current_year_ <td>I year/ II year display</td></tr>
					<tr><td>_insert_staff_id_ <td>Staff ID display</td></tr>
					<tr><td>_insert_staff_designation_ <td>Staff Designation display</td></tr>
					<tr><td>_insert_staff_department_ <td>Staff Department display</td></tr> 
					</table>  
					</div>
                    </div>

					 <div class="form-group ">
                      <label for="c_attach" class="control-label col-sm-2">Circular Attachments</label>
                      <div class="col-sm-4">
                            <input type="file" name="c_attach" id="c_attach" multiple class="form-control" />
                            <span>Support: jpg, jpeg, png, gif, pdf, doc, docx, xls, xlsx ppt, pptx, zip </span>
                      </div> 
                      <div class="col-sm-3"><span id="progress_c_attach" ></span><span id="error_c_attach" ></span></div>
                    </div>
                         <div class="form-group "> 
					 <label for="c_address" class="control-label col-sm-2">Venue </label>
					 <div class="col-sm-3"> 
					  <input name="cs_venue" type="text" class="form-control" maxlength="255"  />
					</div>
					</div>
                     <div class="form-group "> 
					 <label for="c_address" class="control-label col-sm-2">Signature </label>
					 <div class="col-sm-3"> 
					  
                         <select name="cs_signature[]" id="cs_signature" class="form-control multiple" multiple> 
                            <?PHP
                             
                            $copyto_str='';
                            $sql_section='SELECT * FROM  circular_setup WHERE del=1 AND c_type="signature" ORDER BY c_order ASC';
                            $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                            while(($row_section=mysqli_fetch_array($result_section))!=false)
                            {
                            $c_id=$row_section['id'];
                            $category_name=$row_section['name'];
                            $category_name=stripslashes($category_name); 
                            $copyto_str.='<option  value="'.$c_id.'"> '.htmlentities($category_name,ENT_QUOTES).' </option>';
                            }
                             echo $copyto_str;
                             
                           ?>
                         </select>
					</div>
					</div> 
                         
					<div class="form-group ">
					<label for="to_date" class="control-label col-sm-2">Validity date for display in Staff/Student login <span class="text-danger" >*</span></label>
					<div class="col-sm-3">
					<input name="to_date" type="text"  class="form-control calendar"  id="to_date"  required value="<?PHP echo date('d-m-Y',strtotime("+1 day")); ?>"  maxlength="10" />
					</div> 
					</div>  
                   		   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">


                                              <button class="btn btn-danger" name="Submit" type="submit" value="Submit"><i class="uil uil-database  me-2"></i> Save</button>
                                              <button class="btn btn-secondary" type="reset"><i class="uil uil-refresh  me-2"></i> Reset</button>
											  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                                          </div>
                                      </div>

                                  </form>
                              </div>
						  <?PHP   echo $report ?>
						   </div>
                      </section></div>    </aside>
                      <div class="col-sm-3" >
              <section class="card">
                      <header class="card-heading">
              Last Approved
              </header>
              <div class="card-body">
              <div class="col-sm-12">
              <div class="form">


              <div class="form-group" >

                <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
                 
                            <?PHP
                            
                            $department_id_str='';
                            foreach($sql_staff_list as $did)
                            {
                               $department_id_str.=' c_from="'.$did.'" OR '; 
                            }
                            
                            
                            
                            if($department_id_str)
                            {
                                $department_id_str=$department_id_str?substr($department_id_str,0,-3):"";
                                $department_id_str=" AND (".$department_id_str.")";
                            }
                            
                            $editto_str='';
                            $sql_section='SELECT * FROM  circular_tb WHERE del=1 '.$department_id_str.'   order by created_dt DESC LIMIT 6';
                            $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                            while(($row_section=mysqli_fetch_array($result_section))!=false)
                            {
                            $c_id=$row_section['id'];
                            $c_title=$row_section['title'];
                            $c_date=$row_section['c_date'];
                            $c_status=$row_section['c_status'];
                            
                            if($c_status=="1"){$c_status='<p style="text-align:center;font-size:13px;color:white;background-color:green">Approved</p>';}
                            else {$c_status='<button class="btn btn-success" title="Send SMS"  id="btnSMS"  onClick="callSMS('.$c_id.')"><i class="icon-plane"></i></button>';}
                            
                            if($c_date!='0000-00-00' && $c_date)
						    $c_date=date('d-m-Y',strtotime($c_date));
						    
						 //   $edit_sttr.='<button class="btn btn-warning"><a href="https://www.ritchennai.org/circular_print_preview.php?cid='.$c_id.'" target=blank>Preview</a></button>'; <br><p style="text-align:center;font-size:13px;color:white;background-color:red">Not Approved</p>
						
                            $editto_str.='<tr><td>
                            Circular No: '.$c_id.'</br>
                            <strong><p style="font-size:18px;">'.$c_title.'</p></strong>
                            Dt: '.$c_date.' 
                            <button class="btn btn-primary"   title="Edit" name="update['.$counter.']"    value="'.$c_id.'" ><a href="https://www.ritchennai.org/staff/circular_edit.php?page=&search='.$c_title.' "><i class="icon-pencil"></i></a></button>
                            <button class="btn btn-warning"  title="Preview"><a href="https://www.ritchennai.org/staff/circular_print_preview.php?cid='.$c_id.'" target="_blank"><i class="icon-eye"></i></a></button> '.$c_status.' </td></tr>';
                            
                            
                          //  $editto_str.='<option  value="'.$c_id.'"> '.htmlentities($category_name,ENT_QUOTES).' </option>';
                            }
                             echo $editto_str;
                             
                           ?>
                         
                         

              </table>
              </div>

              </div>
              </div>
              </div>
              
              </section>
            </div>
				<!-- last div container-->	 
	
		 </div>
      </div>
      </div>
      <!--main content end-->
  </div>
  
  
  
  
  
            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            <script>document.write(new Date().getFullYear())</script> &copy; <?PHP  echo ADMIN_TITLE ?>.
                        </div>
                   
                    </div>
                </div>
            </footer>
        </div>
        <!-- end main content-->

    </div>
    <!-- END layout-wrapper -->
    <?PHP     echo $basic_theme_details_array['theme']; ?>
<span id="update_script">  </span>



   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker'].$basic_js_details_array['text_editor'].$basic_js_details_array['drop_down'];?>
<script type="text/javascript">
$(document).ready(function() {
    // $("#staff_span").css('display', 'none');
 $('.multiple').multipleSelect({ filter: true });
 $('.calendar').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
 
});

function stafflist(val1)
{
    // console.log(val);
    document.getElementById("staff_span").style.display="none";
    if(val1=="staff")
    {
        document.getElementById("staff_span").style.display="block";
    }
}


function call_scategory(rid,d_name)
{
    var dspan="staff_span";
    // var dspan="designation_"+rid;
    // console.log(rid);
    // console.log(typeof(d_name));
    
    if(d_name=="")
    {
        // console.log("working");
        document.getElementById(dspan).innerHTML=' <label>Staff</label><select name="copyto_staff[]" id="copyto_staff" class="form-control multiple" multiple></select>';
        $('#copyto_staff').change(function(){}).multipleSelect({ });
    }
    
    var selectedValues = [];
      var selectElement = document.getElementById("copyto_dept");
      for (var i = 0; i < selectElement.options.length; i++) {
        if (selectElement.options[i].selected) {
          selectedValues.push(selectElement.options[i].value);
        }
      }
      if (selectedValues.length > 0) {
        //   console.log(selectedValues);
        //   var selectedValuesString = encodeURIComponent(JSON.stringify(selectedValues));
        var selectedValuesString = selectedValues.join(',');
          console.log(selectedValuesString);
        
        $.ajax({
    			type:"GET",
    			url:  "circular_edit_more.php?flag=4&rid="+rid+"&selectedValues="+selectedValuesString,
    			cache:false,
    			success:function(rsponse)
    				{
    				    
    				    // console.log(rsponse);
    				    if(rsponse)
    				    document.getElementById(dspan).innerHTML=rsponse;
    				    
    				    
    				    // $('#designation_'+rid).change(function(){}).multipleSelect({ });
    				    $('#copyto_staff').change(function(){}).multipleSelect({ });
    				}
    			});
      }
      
}


function callSMS(id)
{

  if(id)
  {
    dataString="sms_rid="+id+"&flag=1";
    $.ajax({
    type: "POST",
    url: "circular_edit_more.php",
    data: dataString,
     cache:false,
     async: false,
     success:function(response_text)
       {

           var response_arr=response_text.split( "^^^^^" );		
          //alert(response_arr[0]);
          //  document.getElementById("btnSMS_"+response_arr[0]).style.display='none';
	
       }
 });
}
  }
</script>
  </body>
</html>
