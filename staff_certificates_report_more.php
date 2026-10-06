<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
include_once('widget.php');
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
if($_SERVER['REQUEST_METHOD']=='POST')
{
$flag=$_REQUEST['flag'];
if($flag==7)
{
  $filename_temp=$_REQUEST['filename'];
  $file_array=array("jpg","jpeg","png","gif","doc","docx","pdf");
  $fname=explode('.',$filename_temp);

  if(in_array(strtolower($fname[1]),$file_array)==true)
  {
//   $imageData=$GLOBALS['HTTP_RAW_POST_DATA'];
  $imageData=file_get_contents("php://input");
  $imageData1=explode('base64,',$imageData);
  $data = base64_decode($imageData1[1]);
  $file_name='';
  $replace_string=array("(",")","[", "]", " ");
  $filename=str_replace($replace_string,'_',$filename_temp);
  $file_name='files/staff_documents/'.$filename;

  if(file_exists($file_name))
  {
  $filename=rand(1000,9999).$filename;
  $file_name='files/staff_documents/'.$filename;
  }
  file_put_contents($file_name, $data);
  echo $filename;
}
else
echo 0;
}
}
else if($_SERVER['REQUEST_METHOD']=='GET')
{


$flag=$_GET['flag'];
$search_str=$_GET['search_str'];
if($flag==1)
{
echo searchByStaffId($search_str, 1, '');
}
else if($flag==2)
{
echo searchByStaffId($search_str, 2, '');
}
else if($flag==3)
{
echo searchByStaffId($search_str, 3, '');
}
else if($flag==4)
{
$s_id=$_GET['sid'];
$student_subject_details=staff_profile_details($s_id);
if($student_subject_details=='')
$student_subject_details="<p class='wrong'>No details found...</p>";
echo $student_subject_details;
}
}


function searchByStaffId($search_input, $soption, $student_id)
{
  $sql_sub='';
	$search_input=addslashes($search_input);
  if($soption==2 && $search_input)
  {
  $search_input_temp=explode(',',$search_input);
  for($i=0;$i<sizeof($search_input_temp);$i++)
  {
  $search_input_temp[$i]=trim($search_input_temp[$i]);
  if($search_input_temp[$i]!=='')
  {
  $search_input_list.= ' staff_id="'.$search_input_temp[$i].'" OR';
  }
  }
  if($search_input_list)
  {
  $search_input_list=substr($search_input_list,0,-2);
  $search_input_list=" AND ( $search_input_list ) ";
  $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1  $search_input_list ORDER BY staff_name ASC, staff_initial ASC";
  }
  }
  else if($soption==1 && $search_input)
  {
  $search_input_list= ' AND staff_name LIKE "%'.$search_input.'%" ';
  $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1  $search_input_list ORDER BY staff_name ASC, staff_initial ASC";
  }
  else if($soption==3 && $search_input)
  {
  $search_input_list= ' AND job_category LIKE "%'.$search_input.'%" ';
  $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 $search_input_list ORDER BY staff_name ASC, staff_initial ASC";
  }
  
  $student_subject_details='';
  if($sql_sub)
  {
  $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
  $counter=0;
  while(($row_section=mysqli_fetch_array($result_sub))!=false)
    {
        $s_id=$row_section['id'];
  			$staff_id=$row_section['staff_id'];
  			$staff_title=$row_section['staff_title'];
  			$staff_name=$row_section['staff_name'];
  			$staff_initial=$row_section['staff_initial'];

				if($staff_title)$staff_title.='. ';
  			$staff_name=stripslashes(trim($staff_title.$staff_name.' '.$staff_initial));

        $st_color='';
  			if(($counter==0 && $student_id=='') || ($student_id==$s_id))
  			{
  			$student_subject_details=staff_profile_details($s_id);
        $st_color=' style="color:#7AB12C;"';
  			}
  			$subject_details.='<button type="button" onclick="getStaff(\''.$s_id.'\')" id="st_'.$s_id.'" class="btn_result" '.$st_color.'>'.$staff_id.' - '.$staff_name.'</button>';
  			$counter++;
    }
  }
  if($student_subject_details=='')
  $student_subject_details="<p class='text-danger'>No details found...</p>";
  return $subject_details."^^^^^".$student_subject_details;
}




function staff_profile_details($s_id)
{
$temp_department_details=array();
$temp_designation_details=array();
 $mcategory_str='';
    $scategory_str='';
    $mscategory_str='';
	$mcategory_array=array();
	$scategory_array=array();
	$mscategory_array=array();
$sql_section='SELECT * FROM  staff_dept_master WHERE  del=1 ORDER BY d_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
$c_id=$row_section['id'];
$category_name=$row_section['name'];
$category_name=stripslashes($category_name);
$temp_department_details[$c_id]=htmlentities($category_name,ENT_QUOTES);
}
$sql_section='SELECT * FROM  staff_desg_master WHERE  del=1 ORDER BY d_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
$c_id=$row_section['id'];
$category_name=$row_section['name'];
$category_name=stripslashes($category_name);
$temp_designation_details[$c_id]=htmlentities($category_name,ENT_QUOTES);
}

   $sql_section='SELECT * FROM  staff_attachment_mcategory WHERE   del=1 ORDER BY d_order ASC';
	$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	while(($row_section=mysqli_fetch_array($result_section))!=false)
	{
	$c_id=$row_section['id'];
	$category_name=$row_section['name'];
	$category_name=stripslashes($category_name);
	$mcategory_array[$c_id]=htmlentities($category_name,ENT_QUOTES);
	
	}
	
	$sql_section='SELECT * FROM  staff_attachment_scategory WHERE   del=1 ORDER BY d_order ASC';
	$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	while(($row_section=mysqli_fetch_array($result_section))!=false)
	{
	$c_id=$row_section['id'];
	$category_name=$row_section['name'];
	$category_name=stripslashes($category_name);
	$scategory_array[$c_id]=htmlentities($category_name,ENT_QUOTES);
	}
	
    $sql_section='SELECT * FROM  staff_attachment_mscategory WHERE   del=1 ORDER BY category_order ASC';
	$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	while(($row_section=mysqli_fetch_array($result_section))!=false)
	{
	$c_id=$row_section['id'];
	$category_name=$row_section['category_name'];
	$category_name=stripslashes($category_name);
	$mscategory_array[$c_id]=htmlentities($category_name,ENT_QUOTES);
	}
	
$sql_stu="SELECT * FROM staff_profile_tb WHERE del=1 and id='$s_id' ";
$result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_stu);

if(mysqli_num_rows($result_stu)>0)
{
  $row_stu=mysqli_fetch_array($result_stu);
  $u_sid=$row_stu['id'];
  $joined_date=$row_stu['joined_date'];
$staff_id=$row_stu['staff_id'];
$staff_name=$row_stu['staff_name'];
$staff_initial=$row_stu['staff_initial'];
$staff_title=$row_stu['staff_title'];
$staff_photo=$row_stu['staff_photo'];


  $hd_input_value='
  <input type="hidden" name="staff_id"  class="input" value="'.$s_id.'"/>

  ';

$current_date=date('Y-m-d');


$staff_id=stripslashes($staff_id);
$staff_name=stripslashes($staff_name);
$staff_photo=stripslashes($staff_photo);
if($staff_photo!='')
$staff_photo_link="<img src='files/staff_images/$staff_photo' width=98 height=119 />";




$sql_search="SELECT  department, designation FROM staff_designation_tb WHERE del=1 AND staff_id='$u_sid'  AND from_date<='$current_date' AND (to_date>='$current_date' OR  to_date='0000-00-00') ORDER BY id ASC";

    $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
    $row_list_str='';
    while(($row_search=mysqli_fetch_array($result_search))!=false)
    {
    $e_department=$row_search[0];
    $e_designation=$row_search[1];
    $row_list_str=$temp_designation_details[$e_designation] . ( $temp_department_details[$e_department]? ' ( '.$temp_department_details[$e_department].' ) ' : '' ).', ';
    }
	  if($row_list_str)
    $row_list_str=substr($row_list_str,0,-2);
	
  ////////////////////////////////Admission //////////////////////////////
  $final_staff_profile='  <div class="row"><div class="col-sm-12 staff_container2" style="display:none">
'.$hd_input_value.'
<section class="panel">
  <header class="panel-heading">
  Staff
  </header>
  <div class="row col-sm-12">
  <div class="form">
     <div class="col-sm-12">
         <div class="form-group ">
        <label class="control-label col-sm-4">
          Name
        </label>
        <div class="col-sm-7">
           '.$staff_name.' '.$staff_initial.'
        </div>
    </div>

    <div class="form-group ">
    <label class="control-label col-sm-4">
      Department
    </label>
    <div class="col-sm-7">
      '.$row_list_str.' 
    </div>
    </div>

  


    <div class="col-sm-6 text-center" style ="display:none">
      '.$staff_photo_link.'

    </div>
        </div>

  </div>
  </section>
  </div></div>';
  
  if($joined_date)
  {
      $joined_date=date('d-m-Y',strtotime($joined_date));
  }
$sql_c_academic='SELECT * FROM basic_banner_tb WHERE del=1 AND id=1'; 
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$banner_image=$row_c_academic['banner_image'];


$i_logo_link="<img src='/img/global_images/$banner_image'  />";
  ////////////////////////////////Register //////////////////////////////
 $final_staff_profile.='<div class="row">
 
 
 <div class="col-sm-12 staff_container" style="margin:20px 0px" id="staff_container">
 <section class="panel">
 
 


  <div class="row col-sm-12">
  
            <div class="col-sm-12" style="margin:10px" id="print_btn">
              <input type="button"  value="Print" onclick="print_content()" class="btn btn-success" style="padding:5px 20px;color:black;border:1px solid black;float:right;"> 
            </div>
        <div class="col-sm-12"  id="logo_div">
  
  <table class="header_table"  border="0" cellpadding="0" cellspacing="0" width="100%" >
    <tbody>
<tr> <td align="center" height="5" colspan="2"><small>Belive In Possibilities</small></td></tr>
<tr>
      <td height="70" valign="middle" width="30%">'.$i_logo_link.'</td>
      <td nowrap="" align="right" valign="top" width="70%"><div class="promote_card"><p class="pc_title title" style="font-weight:bold;font-size:20px">STAFF CERTIFICATE REPORT</p></div></td>
    </tr>
  </tbody></table>
  
  <hr>
  </div>
             <div class="col-sm-12 " style="margin:10px">
                 <b>Name : </b> '.$staff_name.' '.$staff_initial.'
            </div>
            <div class="col-sm-12 m-2" style="margin:10px">
                 <b>Department : </b> '.$temp_department_details[$e_department].' | <b>Designation : </b>'.$temp_designation_details[$e_designation].'
            </div>
            <div class="col-sm-12 m-2" style="margin:10px">
                 <b>Joined Date : </b> '.$joined_date.'
            </div>
        
            
        
      
    
    
       
        

  </div>
 
 

 
   
 
 
 
 ';
 $final_staff_profile1='';
 $sql_section='SELECT * FROM  staff_attachment_setup  WHERE department="'.$e_department.'" AND  designation="'.$e_designation.'"  AND del!=0 ORDER BY mcategory ASC';
 //echo $sql_section;
 $sql_result =mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
 $act=0;
 $attachment_counter=0;
 $received_count=0;
 $prev_title_str='';
 while(($row_section=mysqli_fetch_array($sql_result))!=false)
 {
 $a_id=$row_section['id'];
 $mandatory=$row_section['mandatory'];
 $mcategory=$row_section['mcategory'];
 $scategory=$row_section['scategory'];
 $mscategory=$row_section['mscategory'];
 $notes=$row_section['notes'];
 
 if($act%2==0)
 $bgc=' class="inner_content_bg2" ';
 else
 $bgc='';
 $act++;


 $sql_att=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  staff_attachment_tb WHERE del=1 AND attach_id="'.$a_id.'"  AND  s_id="'.$s_id.'"');
 $row_att=mysqli_fetch_array($sql_att);
 $att_id=$row_att['id'];
 $attach_file=$row_att['attach_file'];
 $attach_link='';
 $attach_del='';
 $status="Pending";
 
 $created_date=$row_att['created_dt'];
 $updated_date=$row_att['updated_dt'];
 $uploaded_date="";
 
 if($updated_date && $updated_date!="0000-00-00 00:00:00")
 {
    $uploaded_date=date('d-m-Y',strtotime($updated_date)) ;
 }
 else if($created_date && $created_date!="0000-00-00 00:00:00")
 {
    $uploaded_date=date('d-m-Y',strtotime($created_date)) ; 
 }
 
 if($att_id && $attach_file)
 {
     $status="Received";
     $received_count++;
   $attach_del="<input type='button' name='Submit' class='btn btn-sm btn-danger' value='Del' onclick='callDelete(".$attachment_counter.")'/>";
   $attach_link="<a href='staff_document_download.php?f=".rawurlencode($attach_file)."' target='_blank'>View</a>";
 }
 
 if ($mandatory==1)
 {
  $mand_req='required';
  $mand_star='<span style="color:red">*</span>';
}
 else
 {
 $mand_req='';
 $mand_star='';
 }
 if($notes == '0') $notes_disp = '(Xerox)'  ; else $notes_disp='(Original)';

$temp_mcat_str='';
 if($mcategory!=$prev_title_str) {
 $temp_mcat_str='<div  class="panel-heading">'.$mcategory_array[$mcategory].'</div>';
 $prev_title_str=$mcategory;
 } 
 
 $attachment_counter++;
 
 $final_staff_profile1.='<tr>
    <td style="border: 1px solid #000;padding:5px">'.$attachment_counter.'</td>
    <td style="border: 1px solid #000;padding:5px">'.$mcategory_array[$mcategory].'</td>
    <td style="border: 1px solid #000;padding:5px">'.$scategory_array[$scategory].'- '.$mscategory_array[$mscategory].'</td>
    <td style="border: 1px solid #000;padding:5px">'.$uploaded_date.'</td>
    <td style="border: 1px solid #000;padding:5px">'.$status.'</td>
    <td style="border: 1px solid #000;padding:5px">'.$attach_link.'</td>
 ';
 //echo $temp_mcat_str;

//  $final_staff_profile.='  
//  <div class="form-group ">'.$temp_mcat_str.'
//  <label   class="control-label col-sm-3">'.$scategory_array[$scategory].' - '.$mscategory_array[$mscategory].' '.$mand_star.'
//  <input name="a_id[]" type="hidden" value="'.$a_id.'" />
//  <input name="att_id[]" type="hidden" value="'.$att_id.'" />
//  <input name="attached_file[]" type="hidden" id="attached_file_'.$attachment_counter.'" value="'.$attach_file.'"  />
//  </label>
//  <div class="col-sm-3">
//  <input name="attachment[]" type="file" id="fattach_'.$attachment_counter.'" class="form-control" /> </div>
//  <div class="col-sm-3">'.$notes_disp.' </div>
//  <div class="col-sm-3 no-padding-right">
//  <progress id="progress_'.$attachment_counter.'" value="0" style="display:none; width:100%;"></progress>
//  <p id="attachf_'.$attachment_counter.'">'.$attach_link.'</p>
//  </div>
//  <div class="col-sm-1 ">
//  <span id="attachi_'.$attachment_counter.'" >'.$attach_del.'</span>
//  <span id="attachd_'.$attachment_counter.'" ></span></div>
//   </div> ';
 
 }
 
 $pending_count=$attachment_counter-$received_count;
 
  
 
 
 
 
 

 $final_staff_profile.='<div class="col-sm-12" style="margin:10px">
 <div class="form">
 <br>
 <h4>Certificates Report</h4>
 <b>Total Certificates to Submit : </b> '.$attachment_counter.' &nbsp; <b>Received Certificates : </b> '.$received_count.'&nbsp; <b>Pending Certificates : </b> '.$pending_count.'
 <table style="border: 1px solid #000;margin:20px">
 <tr>
 <th style="border: 1px solid #000;padding:5px">S.NO</th>
 <th style="border: 1px solid #000;padding:5px">Category</th>
 <th style="border: 1px solid #000;padding:5px">Certificate Name</th>
 <th style="border: 1px solid #000;padding:5px">Uploaded Date</th>
 <th style="border: 1px solid #000;padding:5px">Status</th>
 <th style="border: 1px solid #000;padding:5px">View</th>
 </tr>
 '.$final_staff_profile1.'
 </table><br>
 <p class="text-danger" style="display:none">Note: Support jpg, png, gif, doc, docx, pdf only </p>
 </div>
 </div>
 </section>
 </div>


 </div>

 <div class="row" style="display:none">

   <div class="col-sm-12">
   <section class="panel">  <div class="form">
     <div class="form-group ">
   <div class="col-sm-offset-2 col-sm-10 padding-tb15">
         <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Update">Save</button>
         <input type="hidden" name="form_reset" value="'.date('His').rand(0000,1111).'" />
   </div>  </div>  </div>
   </section>
   </div>
 </div>

 ';

return $final_staff_profile;

}



return  '';
}








?>
