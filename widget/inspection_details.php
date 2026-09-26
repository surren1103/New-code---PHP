<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
     $form_reset=$_POST['form_reset'];
     if($_SESSION['check_form_submit']!=$form_reset)
     {
     $_SESSION['check_form_submit']=$form_reset;
     if($_POST['Submit']=='Update')
     {
          $e_m_inspection_for=$_POST['m_inspection_for'];
          $e_m_course_id=$_POST['m_course_id'];
          $e_m_ayear=$_POST['m_ayear'];
          $e_m_atype=$_POST['m_atype'];
          
          $e_m_inspection_for=addslashes($e_m_inspection_for);
          $e_m_course_id=addslashes($e_m_course_id);
          $e_m_ayear=addslashes($e_m_ayear);
          $e_m_atype=addslashes($e_m_atype);
         
          $estr="$e_m_inspection_for : $e_m_course_id : $e_m_ayear : $e_m_atype";
          
    //      echo "^^^".$e_m_inspection_for."^^^".$e_m_course_id."^^^".$e_m_ayear."^^^".$e_m_atype;
          if($e_m_inspection_for && $e_m_course_id && $e_m_ayear && $e_m_atype)
          {


               mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE inspection_tb SET
          	del= "0",
          	updated_dt= "'.$a_user_dt.'",
          	updated_ip= "'.$a_user_ip.'",
          	updated_by= "'.$a_username.'"
          	where del = "1" AND inspection_for="'.$e_m_inspection_for.'" AND course_id="'.$e_m_course_id.'" AND academic_year="'.$e_m_ayear.'" AND academic_type="'.$e_m_atype.'"');
               
               
            //   $e_inspection_title=$_POST['e_inspection_title'];
               
               $e_m_inspector_type=$_POST['m_inspector_type'];
               $e_ins_name=$_POST['e_ins_name'];
               $e_ins_desig=$_POST['e_ins_desig'];
               $e_ins_working=$_POST['e_ins_working'];
               $e_ins_mobile=$_POST['e_ins_mobile'];
               $e_ins_email=$_POST['e_ins_email'];
               $e_m_rid=$_POST['m_rid'];
               for($i=0;$i<sizeof($e_m_inspector_type);$i++)
               {
               $f_m_rid=$e_m_rid[$i];
               $f_m_rid=addslashes($f_m_rid);
           //    $f_m_inspection_title=addslashes($e_inspection_title);
               
               $f_m_inspector_type=addslashes($e_m_inspector_type[$i]);
               $f_ins_name=addslashes($e_ins_name[$i]);
               $f_ins_desig=addslashes($e_ins_desig[$i]);
               $f_ins_working=addslashes($e_ins_working[$i]);
               $f_ins_mobile=addslashes($e_ins_mobile[$i]);
               $f_ins_email=addslashes($e_ins_email[$i]);



               if($f_m_rid=='')
               {
               $sql_uquery="INSERT INTO inspection_tb(inspection_for, course_id, academic_year, academic_type, inspector_type, ins_name, ins_desig, ins_working, ins_mobile, ins_email, created_dt, created_ip, created_by) VALUES ('$e_m_inspection_for', '$e_m_course_id', '$e_m_ayear',  '$e_m_atype',  '$f_m_inspector_type', '$f_ins_name', '$f_ins_desig', '$f_ins_working', '$f_ins_mobile', '$f_ins_email', '$a_user_dt', '$a_user_ip','$a_username')";
               $result_uquery=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_uquery);
               }
               else
               {
               $sql_uquery="UPDATE inspection_tb SET
               inspection_for='".$e_m_inspection_for."',
               course_id='".$e_m_course_id."',
               academic_year='".$e_m_ayear."',
               academic_type='".$e_m_atype."',
            
               inspector_type='".$f_m_inspector_type."',
               ins_name='".$f_ins_name."',
               ins_desig='".$f_ins_desig."',
               ins_working='".$f_ins_working."',
               ins_mobile='".$f_ins_mobile."',
               ins_email='".$f_ins_email."',               
               del='1',
               updated_dt='$a_user_dt',
               updated_ip='$a_user_ip',
               updated_by='$a_username'
               where
               id='$f_m_rid' ";
               $result_uquery=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_uquery);
               }
               }

          }
          if($result_uquery)
          {
          $report='<div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
          ///////////////Update Log////////////////
          $log_object=array($url_ref,'Update','Successful',$estr,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
          insert_log($log_object);
          }
          else
          {
          $report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
          ///////////////Update Log////////////////
          $log_object=array($url_ref,'Update','Unsuccessful',$estr,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
          insert_log($log_object);
          }
     }
     }
     
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
$inspection_for_ref=$_POST['inspection_for'];
$course_name_ref=$_POST['course_name'];
$subject_name_ref=$_POST['subject_name'];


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
.marks{ width:50px; padding-left:5px; padding-right:2px;}
.dtime {width: 60px; text-align:right; }
.dtimer{width: 60px; text-align:right; border:none; background: rgba(255,255,255,0)!important;}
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

      <section class="panel">
       <div class="panel-body">
       <div class="form">
         <div class="form-group ">
             <label for="course_name" class="control-label col-sm-3">Inspection Department <span class="text-danger" >*</span></label>
             <div class="col-sm-3">
          <select name="inspection_for" id="inspection_for" class="form-control"  onchange="this.form.submit();">
          <option value="">--Select Inspection Department--</option>
          <?PHP
          $ref_academic_year='';
          $ref_course_name='';
          $ref_academic_type='';
          $ref_inspection_for='';
          $ref_course_id='';
          $ref_current_year='';
          $ref_subject_name='';
          $ref_mark_option='';
          $ref_exam_label=array();
          $ref_exam_option=array();

          $inspection_for_array=array();
         $sql_dept="SELECT * FROM  inspection_name WHERE del=1  ORDER BY inspection_order ASC";
         $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_dept);
         while(($row_dept=mysqli_fetch_array($result_dept))!=false)
         {
         $r_ins_for=$row_dept['inspection_for'];
         $r_id=$row_dept['id'];
         $r_ins_for=stripslashes($r_ins_for);
         $inspection_for_array[$r_id]=$r_ins_for;
         }

           $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 ORDER BY c_order ASC';
             $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
             $atype_array=array('regular' => 'Regular');
             while(($row_section=mysqli_fetch_array($result_section))!=false)
               {
                $c_id=$row_section['id'];
                $course_name=$row_section['course_name'];
                $degree_name=$row_section['degree_name'];
                $department_name=$row_section['department_name'];

                $department_name=stripslashes($department_name);
                
                if(trim($department_name)!='' && trim($department_name)!='-')
                $department_name=' - '.$department_name;
                else
                $department_name='';
                foreach($atype_array as $atype => $alabel)
                {
                  $sql_acyear=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT DISTINCT(academic_year) FROM  inspection_config_tb WHERE del=1 AND course_id="'.$c_id.'" AND academic_type="'.$atype.'" AND i_enable="0" ORDER BY academic_year DESC');
                  while(($row_acyear=mysqli_fetch_array($sql_acyear))!=false)
                  {
                    $ac_year=$row_acyear[0];

                   
                    $sql_inspection=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, inspection_for,course_id FROM  inspection_config_tb WHERE del=1 AND course_id="'.$c_id.'" AND academic_year="'.$ac_year.'"  AND i_enable="0" ORDER BY id ASC');
                    
                    echo '<optgroup label="'.$degree_name.$department_name.' | '.$ac_year.'">';
                    while(($row_inspection=mysqli_fetch_array($sql_inspection))!=false)
                    {
                      $ins_id=$row_inspection[0];
                      $inspection_for=$row_inspection[1];
                      $inspection_course=$row_inspection[2];
                 	$inspection_for=$inspection_for_array[$inspection_for];
                      if($inspection_for_ref==$ins_id)
                    {
                     $ref_academic_year=$ac_year;
                     $ref_course_id=$inspection_course;
                     $ref_course_name=$course_name;
                     $ref_academic_type=$atype;
                     $ref_inspection_for=$ins_id;
                     $ref_exam_label['inspection_for']=$inspection_for;
                     echo '<option value="'.$ins_id.'" selected="selected">'.$inspection_for.' </option>';
                    }
                    else
                   echo '<option value="'.$ins_id.'">'.$inspection_for.' </option>';
                     }
                    echo '</optgroup>';
                  
                  }
                }

               }
               ?>
           </select>
             </div>
             
         </div>
         <?PHP
     
           if($ref_academic_year!='' && $ref_course_id!='' &&  $ref_inspection_for!='')
                               { ?>
<div class="form-group "><label for="course_name" class="control-label col-sm-3"><span class="text-danger" >*</span></label>
<div class="col-sm-1">
<button class="btn  btn-danger" name="Submit" type="submit" value="Update">Save</button>
<input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111) ?>" />
</div> <div class="col-sm-1">
    <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','0','marks_style_id')" /></div></div>

<?PHP
$inspection_details_str='';
$department_array=array();

$sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Inspection Inspector Type"  AND del!=0 ORDER BY category_order ASC');
while(($row_section=mysqli_fetch_array($sql_section))!=false)
{
$a_id=$row_section['id'];
$category_name=$row_section['category_name'];
$department_array[$a_id]=$category_name;
$inspection_details_str.='<option value="'.$a_id.'">'.$category_name.'</option>';
}

$inspection_details_profile.='<div class="form-group ">
 <div class="col-sm-12"><table cellpadding="3" cellspacing="0" id="internshipTable" class="table table-bordered">
<tr bgcolor="#DDDDDD">
                <th width="50">S.No</th>
                <th width="100">Type</th>
                <th width="250">Examiner Name</th>
                <th width="100">Designation</th>
                <th width="200">College</th>
                <th width="100">Mobile No.</th>
                <th width="150">E-Mail ID</th>
                <th width="50">
<input type="hidden" name="m_inspection_for" id="m_inspection_for" value="'.$ref_inspection_for.'" />
<input type="hidden" name="m_course_id" id="m_course_id" value="'.$ref_course_id.'" />
<input type="hidden" name="m_ayear" id="m_ayear" value="'.$ref_academic_year.'" />
<input type="hidden" name="m_atype" id="m_atype" value="'.$ref_academic_type.'" /></th>
</tr>';
 $sql_inspection='SELECT * FROM inspection_tb WHERE del=1 AND inspection_for="'.$ref_inspection_for.'" AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'"  ';
                $result_inspection=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_inspection);
                
if(mysqli_num_rows($result_inspection)>0)
{
$ecounter=0;
while(($row_inspection=mysqli_fetch_array($result_inspection))!=false)
{
                $e_m_rid=$row_inspection['id'];
                $ref_ins_type=$row_inspection['inspector_type'];
                $ref_ins_name=$row_inspection['ins_name'];
                $ref_ins_desig=$row_inspection['ins_desig'];
                $ref_ins_working=$row_inspection['ins_working'];
                $ref_ins_mobile=$row_inspection['ins_mobile'];
                $ref_ins_email=$row_inspection['ins_email']; 


$temp_dept_str='';
foreach($department_array as  $d_id => $d_label)
{
if($d_id==$ref_ins_type)
$temp_dept_str.='<option value="'.$d_id.'"  selected>'.stripslashes($d_label).'</option>';
else
$temp_dept_str.='<option value="'.$d_id.'" >'.stripslashes($d_label).'</option>';
}


$inspection_details_profile.='<tr>
    <td height="30" valign="middle" nowrap="nowrap" >'.($ecounter+1).'<input type="hidden" name="m_rid[]" name="m_rid[]" value="'.$e_m_rid.'" /></td>
     <td valign="middle" >
            <select name="m_inspector_type[]" id="m_inspector_type_'.$ecounter.'"  class="form-control" style="width:250px;"><option value="">--Select--</option>'.$temp_dept_str.'</select></td>
            <td valign="middle" >
            <input type="text" name="e_ins_name[]" id="e_ins_name_'.$ecounter.'" class="form-control" value="'.$ref_ins_name.'" placeholder="Examiner Name" /></td>
            <td valign="middle" ><input type="text" name="e_ins_desig[]" id="e_ins_desig_'.$ecounter.'" class="form-control" value="'.$ref_ins_desig.'" placeholder="Designation" /></td>
            <td valign="middle" ><textarea name="e_ins_working[]" id="e_ins_working_'.$ecounter.'" class="form-control" placeholder="College Name with Address"  >'.$ref_ins_working.'</textarea></td>
            <td valign="middle" ><input type="text" name="e_ins_mobile[]" id="e_ins_mobile_'.$ecounter.'" class="form-control" value="'.$ref_ins_mobile.'" placeholder="Mobile No" /></td>
            <td valign="middle" ><input type="text" name="e_ins_email[]" id="e_ins_email_'.$ecounter.'" class="form-control" value="'.$ref_ins_email.'" placeholder="E-Mail" /></td>
  
  <td><a class="btn btn-sm btn-danger padding_8" title="Trash"   data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$e_m_rid.'\'"><i class="icon-trash " ></i></a></td>
      </tr>';
$ecounter++;
}
}
else
{


$inspection_details_profile.='<tr>
<td height="30" valign="middle" nowrap="nowrap" >1</td>
<td valign="middle" >
            <select name="m_inspector_type[]" id="m_inspector_type_0"  class="form-control" style="width:250px;"><option value="">--Select--</option>'.$inspection_details_str.'</select></td>
            <td valign="middle" nowrap="nowrap">
            <input type="text" name="e_ins_name[]" id="e_ins_name_0" class="form-control" placeholder="Examiner Name" /></td>
            <td valign="middle" nowrap="nowrap"><input type="text" name="e_ins_desig[]" id="e_ins_desig_0" class="form-control" placeholder="Designation" /></td>
            <td valign="middle" nowrap="nowrap"><textarea name="e_ins_working[]" id="e_ins_working_0" class="form-control" placeholder="College Name with Address"  ></textarea></td>
            <td valign="middle" nowrap="nowrap"><input type="text" name="e_ins_mobile[]" id="e_ins_mobile_0" class="form-control" placeholder="Mobile No" /></td>
            <td valign="middle" nowrap="nowrap"><input type="text" name="e_ins_email[]" id="e_ins_email_0" class="form-control" placeholder="E-Mail" /></td>
            <td valign="middle" nowrap="nowrap"></td>
    </tr>';
 }



$inspection_details_profile.='</table></div></div>
 <div class="form-group ">
  <div class="col-sm-9 text-right">
  <input name="button3" class="btn btn-sm btn-info " onclick="ex_subject_addRow()" title="Add Row" value="+" type="button">
</div></div>';

echo $inspection_details_profile;
?>

         <div class="col-sm-8" id="att_report_span">
         <?PHP
 $inspection_for_array=array();
         $inspection_for_select_details='';
         $sql_dept="SELECT * FROM  inspection_name WHERE del=1  ORDER BY inspection_order ASC";
         $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_dept);
         while(($row_dept=mysqli_fetch_array($result_dept))!=false)
         {
         $r_ins_for=$row_dept['inspection_for'];
         $r_id=$row_dept['id'];
         $r_ins_for=stripslashes($r_ins_for);
         $inspection_for_array[$r_id]=$r_ins_for;
            }
 $inspection_dept_array=array();
         $inspection_for_select_details='';
         $sql_dept="SELECT * FROM  basic_setup_course_tb WHERE del=1  ORDER BY c_order ASC";
         $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_dept);
         while(($row_dept=mysqli_fetch_array($result_dept))!=false)
         {
         $d_ins_for=$row_dept['department_name'];
         $d_id=$row_dept['id'];
         $d_ins_for=stripslashes($d_ins_for);
         $inspection_dept_array[$d_id]=$d_ins_for;
            }

$sql_print='SELECT * FROM inspection_tb WHERE del=1 AND inspection_for="'.$ref_inspection_for.'" AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'"';
//echo $sql_examiners;
  if($sql_print)
  {
  $result_print=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_print);
  $counter=0;
  while(($row_print=mysqli_fetch_array($result_print))!=false)
    {
                $s_id=$row_print['id'];
                $ref_uie_name=$row_print['ins_name'];
                $ref_uie_desig=$row_print['ins_desig'];
                $ref_uie_working=$row_print['ins_working'];
                $ref_uie_mobile=$row_print['ins_mobile'];
                $ref_uie_email=$row_print['ins_email'];
                $ins_type=$row_print['inspector_type'];
            

if($ref_course_id=1)
$year_words = array(" ", "First", "Second", "Third", "Final"); 
else
$year_words = array(" ", "First", "Second", "Final"); 

$text_line = explode(",",$ref_uie_working);

for ($start=0;$start<count($text_line);$start++) 
{
$address_ref1=$text_line[0] . "<br>";
$address_ref2=$text_line[1] . "<br>";
$address_ref3=$text_line[2] . "<br>";
$address_ref4=$text_line[3] . "<br>";
$address_ref4=$text_line[4] . "<br>";
$address_ref4=$text_line[5] . "<br>";
}

$sql_group="SELECT * FROM inspection_config_tb WHERE del=1  AND academic_year ='$ref_academic_year'  AND course_id ='$inspection_course' ";

$result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
$row_group=mysqli_fetch_array($result_group);

$ins_id=$row_group['id'];
$ins_dept=$row_group['course_id'];
$ins_from_date=$row_group['from_date'];
$ins_to_date=$row_group['to_date'];
$ins_ac_year=$row_group['ins_academic_year'];
$ins_seats=$row_group['seats'];
$ins_for=$row_group['inspection_for'];
$ins_letter=$row_group['ref_letter_no'];

$ins_from_date=date('d-m-Y',strtotime($ins_from_date));
$ins_to_date=date('d-m-Y',strtotime($ins_to_date));

   if($ins_from_date==$ins_to_date) 
   $dates="on $ins_to_date";
   else
   $dates="$ins_from_date to $ins_to_date";
   
   
          $subject_details='
         <div id="total_con" style="page-break-after:always;">

    	  <table border="0" cellpadding="0" cellspacing="0" height="6" width="100%">
    	    <tr>
    	    <td valign="bottom"><p class="app_content">Ref:APDCH/ATTN_CERT/'.$ins_id.'/'.$ref_academic_year.'/'.$s_id.'</p></td>
    	    <td valign="bottom" style="text-align:right"><p class="app_content"><strong>Date:</strong> '.$ins_to_date.' </p></td></tr>
    	    
    	    
    	      </table>

    	      <div class="header_card" nowrap="nowrap" valign="top" width:"100%">ATTENDANCE CERTIFICATE</div>
    	    
    	      	        <tr>
    	          <td valign="top">	  
    							   <p class="app_content" style="text-align:justify;text-indent:50px;" >This is to certify that <strong>'.$ref_uie_name.'</strong> '.$ref_uie_desig.', '.$ref_uie_working.', attended as '.$department_array[$ins_type].' to carry out for '.$inspection_for_array[$ins_for].' in the speciality of '.$inspection_dept_array[$ins_dept].' with '.$ins_seats.' Seats for the academic year '.$ins_ac_year.' at <strong>Adhiparasakthi Dental College and Hospital, Melmaruvathur - 603319</strong> on '.$dates.' as per the DCI Letter No '.$ins_letter.'.</p>
    								</br></br>
    							    <p class="app_content"  style="text-align:right;padding-right:90px;"><strong>Principal</strong></p>
    							   
    							     

    			    </td>
    	        </tr>
    	       
      </div>
      <div id="total_address" style="page-break-after:always;">

    	  <table border="0" cellpadding="0" cellspacing="0" height="6" width="100%">
    	    <tr><p class="app_content_rotate">To</br><strong>'.$ref_uie_name.'</strong></br>'.$ref_uie_desig.'</br>'.$address_ref1.' '.$address_ref2.' '.$address_ref3.' '.$address_ref4.'</p></tr></table></div>';


          echo $subject_details;
$counter++;
  }
  } ?> </div>

      <div class="form-group ">
    <div class="col-sm-3 padding-tb15">
<button class="btn  btn-danger" name="Submit" type="submit" value="Update">Save</button>
<input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111) ?>" />
</div> </div>
<?PHP } ?>
        </div>
       </div>
       </section>




<?PHP   echo $report ?>


                      </form>
                    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>
<textarea id="hd_dept_str" style="display:none;"><?PHP echo htmlentities($inspection_details_str,ENT_QUOTES); ?></textarea>
<textarea id="hd_room_str" style="display:none;"><?PHP echo htmlentities($block_details_string,ENT_QUOTES); ?></textarea>
<textarea id="marks_style_id" style="display:none;"><?PHP $style_txt="<link href='css/result.css' rel='stylesheet' type='text/css' /> <style>
    #total {
    height: 1300px;
    width: 780px;	
    padding-top: 25px;	
    padding-right: 25px;	
    padding-bottom: 0px;	
    padding-left: 35px;
    }
    #total_con {
    height: 1010px;
    width: 780px;	
    padding-top: 210px;	
    padding-right: 25px;	
    padding-bottom: 0px;	
    padding-left: 35px;
    }
     #total_address {
    height: 500px;
    width: 500px;	
    padding-top: 162px;	
    padding-left: 250px;
    }
    .content_table {	
    height: auto;	
    padding-left: 15px;
    }
    .header_card {
	font-size: 22px;
	padding:25px;
	text-align: center;
	text-decoration: underline;
	font-weight: Bold;
	padding-left:55px;
    }
    .header_annexure {
	font-size: 22px;
	padding:25px;
	text-align: right;
	font-weight: Bold;
    }    
    .ol {	
    padding: 0px;	
    margin-top: 5px;	
    margin-right: 0px;	
    margin-bottom: 0px;	
    margin-left: 45px;
    }
    .ol li {	
    font-family: Book Antiqua;	
    font-size: 18px;	
    list-style-position: outside;	
    list-style-type: lower-alpha;	
    padding-bottom: 22px;	
    padding-left: 10px;	
    line-height: 20px;
    text-align: justify;
    }
        .ul {	
 
   
    }
    .ul li {	
    font-family: Book Antiqua;	
    font-size: 14px;	
    list-style-position: outside;	
    list-style-type: decimal;	
    	
 
    }
    .hall_label_1 {	
    font-size: 18px;	
    font-family: Arial, Helvetica, sans-serif;	
    color: #333333;	
    margin: 0px;	
    padding: 0px;
    }
    .hall_label_1 font{	
    font-size:14px;
    }
    .from {	
    font-size: 18px;
    }
    .app_content {	
    font-family: Book Antiqua;	
    font-size: 18px;	
    padding-top: 8px;	
    padding-bottom: 8px;	
    line-height: 45px;
    }
    .app_content_rotate {	
    font-family: Book Antiqua;	
    font-size: 20px;	
    padding-left: 25px;	
    padding-bottom: 8px;	
    line-height: 30px;
    transform: rotate(270deg);
    }
    .app_content2 {	
    font-family: Book Antiqua;	
    font-size: 18px;	
    padding-top: 8px;	
    padding-left: 25px;	
    padding-bottom: 8px;	
    line-height: 30px;
    }
        .app_foot {	
    font-family: Book Antiqua;	
    font-size: 13px;	
    }
    .app_head {	
    font-family: Book Antiqua;	
    font-size: 18px;	
    padding-top: 8px;	
    padding-bottom: 8px;	
    line-height: 15px;
	text-align: left;
	text-decoration: underline;    
    }
    .app_texthead {	
    font-family: Book Antiqua;	
    font-size: 18px;	
	text-align: left;
    }
    </style>"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
 <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker']; ?>
 <script src="inspection_details.js"></script>

 <?PHP if($inspection_details_profile) echo '<script>$(document).ready(function() { callDatepicker() });</script>'; ?>
  </body>
</html>
