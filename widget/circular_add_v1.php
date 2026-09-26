<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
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
$course_name=$_POST['search_course'];
 
$course_list=implode(',',$course_name);
$course_list=addslashes($course_list);     
$u_copyto_dept=addslashes(implode(',',$t_copyto_dept));
$u_copyto_board=addslashes(implode(',',$t_copyto_board));
$u_cs_signature=addslashes(implode(',',$t_cs_signature));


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
 $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Wrong!</strong>Please Upload  PNG,JPEG,GIF Formats...</div>';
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
$path= "files/circular/".$new_file_name;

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
 $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Wrong!</strong> Image Size Must be less than 2 MB..</div>';
}
}

    
$sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO circular_tb_01062022(title, s_title, c_date, a_for, st_course_id, c_format, dear_include, address_type, description, to_date, c_from,c_attach, c_venue, to_dept, to_board, c_signature, c_status, created_dt, created_ip, created_by ) VALUES ('$u_c_title', '$u_cs_title',  '$u_from_date', '$u_c_for',  '$course_list', '$u_c_format', '$u_c_inc_dear', '$u_c_address', '$u_c_desc', '$u_to_date', '$u_circular_from','$attach_file_1', '$u_cs_venue', '$u_copyto_dept', '$u_copyto_board', '$u_cs_signature', '$c_status', '$a_user_dt', '$a_user_ip', '$a_username' )"); 
if($sql_query)
{
  ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful',1,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are added...</div>';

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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>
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

                  <div class="col-lg-9"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                     <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

                    <div class="form-group ">
                   		 <label for="c_title" class="control-label col-sm-2">Title  <span class="text-danger">*</span></label>
                   		 <div class="col-sm-3"> <input name="c_title" type="text" class="form-control" maxlength="40" required/>
                   		 </div>
                    
                   		 <label for="cs_title" class="control-label col-sm-2">Sub Title  <span class="text-danger">*</span></label>
                   		 <div class="col-sm-3"> <input name="cs_title" type="text" class="form-control" maxlength="255" required/>
                   		 </div>
                    </div>
					<div class="form-group ">
					<label for="i_date" class="control-label col-sm-2">Date <span class="text-danger" >*</span></label>
					<div class="col-sm-3">
					<input name="from_date" type="text"  class="form-control calendar"  id="from_date"  required value="<?PHP echo date('d-m-Y'); ?>"  maxlength="10" />
					</div> 
					
					 <label for="circular_from" class="control-label col-sm-2">From </label>
					 <div class="col-sm-3"> 
                         <select name="circular_from" id="circular_from" class="form-control" >
                             <option value="">--Select--</option>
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
					</div>
                         
                         
					<div class="form-group "> 
					 <label for="c_format" class="control-label col-sm-2">Format </label>
					 <div class="col-sm-8"> 
					 <label>  <input   name="c_format" type="radio" value="format1" /> Postal Letter </label> (<a href="img/circular_format_1.jpg" target="_blank">Preview</a>) 
					<!-- <label>  <input   name="c_format" type="radio" value="format2" /> Letter Head </label> (<a href="img/circular_format_2.jpg" target="_blank">Preview</a>) --> 
					 <label> <input   name="c_format" type="radio" checked value="format3" /> Letter Head Color </label> (<a href="img/circular_format_3.jpg" target="_blank">Preview</a>)  
					 </div>
					</div>
					
					<div class="form-group "> 
					 <label for="c_inc_dear" class="control-label col-sm-2">Include Dear </label>
					 <div class="col-sm-8"> 
					 <label>  <input   name="c_inc_dear" type="radio" value="father_name" /> Father Name / Staff Name  </label>
					<label>  <input   name="c_inc_dear" type="radio" value="student_name" /> Student Name / Staff Name  </label>
					<label>  <input   name="c_inc_dear" type="radio" checked value="none" /> None </label> 
					</div>
					</div>
					
					
					
					<div class="form-group "> 
					 <label for="c_address" class="control-label col-sm-2">Include Address </label>
					 <div class="col-sm-8"> 
					 <label>  <input   name="c_address" type="radio" checked value="permanent_address" /> Permanent Address  </label>
					<label>  <input   name="c_address" type="radio" value="communication_address" /> Communication Address  </label>
					<label>  <input   name="c_address" type="radio" value="none" /> None </label> 
					</div>
					</div>
                        
                    
                     
					<div class="form-group "> 
					 <label for="c_for" class="control-label col-sm-2">Copy to </label>
					 <div class="col-sm-5"> 
					 
					 <label >  <input  name="c_for" type="radio" value="all" /> All </label>
					 <label >  <input  name="c_for" type="radio" value="staff" /> Staff </label>
					 <label >  <input  name="c_for" type="radio" value="student" /> Student </label>
					 <label >  <input  name="c_for" type="radio" value=" " /> None </label>
					</div></div>
					<div class="form-group "> 
					<label for="c_for" class="control-label col-sm-2"> </label>
					<div class="col-sm-1">
					 <label>Course</label> </div>
					<div class="col-sm-3">
            <select name="search_course[]" id="search_course" class="form-control multiple" multiple>
            <?PHP
       
            $student_regno=array();
            $student_total_marks=array();
            $counter=0;
            $sms_sample_report='';
            $total_sms_template=array();
            $current_date=date('Y-m-d');  
             
            
            $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1  ORDER BY c_order ASC';
            $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
            while(($row_section=mysqli_fetch_array($result_section))!=false)
            {
            $c_id=$row_section['id'];
            $ref_course_name=$row_section['course_name'];
            $full_part_time=$row_section['full_part_time'];
            $degree_name=$row_section['degree_name'];
            $degree_short_name=$row_section['degree_short_name'];
            $department_name=$row_section['department_name'];
            $department_short_name=$row_section['department_short_name'];
            $year_of_start=$row_section['year_of_start'];
            $course_duration=$row_section['course_duration'];
            if($full_part_time=='Full Time')
            $full_part_time='FT';
            else
            $full_part_time='PT';
            $degree_name=stripslashes($degree_name);
            $course_duration=stripslashes($course_duration);
            $department_name=stripslashes($department_name);
            $full_part_time=stripslashes($full_part_time);
            if(trim($department_name)!='' && trim($department_name)!='-')
            $department_name=' - '.$department_name;
            else
            $department_name='';
            $acd_year=$academic_year_array[$ref_course_name]['regular'];
            $final_result_details.='<optgroup label="'.$ref_course_name.' | '.$degree_name.$r_section_name.$department_name.' | '.$full_part_time.' | Regular">';
            for($i=1;$i<=$course_duration;$i++)
            {
            $ac_year=convertNYear($i,$ref_course_name);
                
            if(in_array($c_id.'___'.$acd_year.'___'.$i.'___regular',$course_name)==true)
            {
            $final_result_details.='<option value="'.$c_id.'___'.$acd_year.'___'.$i.'___regular" selected> '.$ac_year.' - '.$degree_name.$department_name.'</option>';
            }
            else
            $final_result_details.='<option value="'.$c_id.'___'.$acd_year.'___'.$i.'___regular"> '.$ac_year.' - '.$degree_name.$department_name.'</option>';
            }
            $final_result_details.='</optgroup>';


            if($ref_course_name=='U.G'){
              $acd_year=$academic_year_array[$ref_course_name]['additional'];
              $final_result_details.='<optgroup label="'.$ref_course_name.' | '.$degree_name.$r_section_name.$department_name.' | '.$full_part_time.' | Additional">';
              for($i=1;$i<=$course_duration;$i++)
              {
              $ac_year=convertNYear($i,$ref_course_name);
                
                  
              if(in_array($c_id.'___'.$acd_year.'___'.$i.'___additional',$course_name)==true){
              $final_result_details.='<option value="'.$c_id.'___'.$acd_year.'___'.$i.'___additional" selected> '.$ac_year.' - '.$degree_name.$department_name.'</option>';
                 }
              else
              $final_result_details.='<option value="'.$c_id.'___'.$acd_year.'___'.$i.'___additional"> '.$ac_year.' - '.$degree_name.$department_name.'</option>';
              }
              $final_result_details.='</optgroup>';  
            }
            }
              
               
            $final_result_details.='</select> ';
 
            echo $final_result_details;
            ?>
          </div>
					
              
              
					<div class="col-sm-1">
					 <label>Department</label> </div>
                     <div class="col-sm-3">
                       <select name="copyto_dept[]" id="copyto_dept" class="form-control multiple" multiple> 
                             <?PHP 
                             echo $department_str; 
                           ?>
                         </select>
                     </div>
                     <div class="col-sm-2">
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


                                              <button class="btn btn-danger" name="Submit" type="submit" value="Submit">Save</button>
                                              <button class="btn btn-default" type="reset">Reset</button>
											  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                                          </div>
                                      </div>

                                  </form>
                              </div>
						  <?PHP   echo $report ?>
						   </div>
                      </section></div>    </aside>
                      <div class="col-sm-3">
              <section class="panel">
                      <header class="panel-heading">
              Last Approved
              </header>
              <div class="panel-body">
              <div class="col-sm-12">
              <div class="form">


              <div class="form-group" >

                <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
                 
                            <?PHP
                            
                            $editto_str='';
                            $sql_section='SELECT * FROM  circular_tb_01062022 WHERE del=1   order by created_dt DESC LIMIT 6';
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
						    
						 //   $edit_sttr.='<button class="btn btn-warning"><a href="https://www.cis.apdch.edu.in/circular_print_preview.php?cid='.$c_id.'" target=blank>Preview</a></button>'; <br><p style="text-align:center;font-size:13px;color:white;background-color:red">Not Approved</p>
						
                            $editto_str.='<tr><td>
                            Circular No: '.$c_id.'</br>
                            <strong><p style="font-size:18px;">'.$c_title.'</p></strong>
                            Dt: '.$c_date.' 
                            <button class="btn btn-primary"   title="Edit" name="update['.$counter.']"    value="'.$c_id.'" ><a href="https://www.cis.apdch.edu.in/circular_edit.php?page=&search='.$c_title.' "><i class="icon-pencil"></i></a></button>
                            <button class="btn btn-warning"  title="Preview"><a href="https://www.cis.apdch.edu.in/circular_print_preview.php?cid='.$c_id.'" target="_blank"><i class="icon-eye"></i></a></button> '.$c_status.' </td></tr>';
                            
                            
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
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>



   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker'].$basic_js_details_array['text_editor'].$basic_js_details_array['drop_down'];?>
<script>
$(document).ready(function() {
 $('.multiple').multipleSelect({ filter: true });
 $('.calendar').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
 
});
function callSMS(id)
{

  if(id)
  {
    dataString="sms_rid="+id+"&flag=1";
    $.ajax({
    type: "POST",
    url: "circular_edit_more_v1.php",
    data: dataString,
     cache:false,
     async: false,
     success:function(response_text)
       {

           var response_arr=response_text.split( "^^^^^" );		
          alert(response_arr[0]);
          //  document.getElementById("btnSMS_"+response_arr[0]).style.display='none';
	
       }
 });
}
  }
</script>
  </body>
</html>
