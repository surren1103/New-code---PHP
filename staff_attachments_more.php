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
 // $imageData=$GLOBALS['HTTP_RAW_POST_DATA'];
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
  if($search_input_temp[$i]!='')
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
  			$staff_releving=$row_section['releaving_date'];
            			
            $rstr='';
            if($staff_releving!='0000-00-00' && strtotime(date('Y-m-d'))>strtotime($staff_releving))
            $rstr='<span style="color:red;font-style: italic;font-size: 10px;">Resigned</span>';

				if($staff_title)$staff_title.='. ';
  			$staff_name=stripslashes(trim($staff_title.$staff_name.' '.$staff_initial)).' &nbsp;'.$rstr;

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



/*
    $sql_search="SELECT  department, designation FROM staff_designation_tb WHERE del=1 AND staff_id='$u_sid'    ORDER BY id ASC";

    $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
    $row_list_str='';
    $staff_filter='';
    while(($row_search=mysqli_fetch_array($result_search))!=false)
    {
    $e_department=$row_search[0];
    $e_designation=$row_search[1];
    $staff_filter.='(department="'.$e_department.'" AND  designation="'.$e_designation.'") OR';
    $row_list_str.=$temp_designation_details[$e_designation] . ( $temp_department_details[$e_department]? ' ( '.$temp_department_details[$e_department].' ) ' : '' ).', ';
    }
	  if($row_list_str)
    $row_list_str=substr($row_list_str,0,-2);
    if($staff_filter)
    $staff_filter=" AND (".substr($staff_filter,0,-2).")";
*/    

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
  $final_staff_profile='  <div class="row"><div class="col-sm-12 staff_container2">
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

  ////////////////////////////////Register //////////////////////////////
 $final_staff_profile.='<div class="row"><div class="col-sm-12 staff_container">
 <section class="panel">
   <div class="col-sm-12">
 <div class="form"> ';
 
 

 $sql_att='SELECT A.id, A.attach_file, A.attach_id, A.attach_no, B.scategory, B.mscategory  FROM  staff_attachment_tb AS A INNER JOIN staff_attachment_setup AS B ON A.attach_id = B.id WHERE A.del=1 AND B.del=1  AND  A.s_id="'.$s_id.'"';
/// echo $sql_att;
$result_att=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_att);

$final_attached_details=array();
$attach_order_str='';
 $uploaded_files=array();
 while(($row_att=mysqli_fetch_array($result_att))!=false)
 {  
    $res=array();
    $res['id']=$row_att[0];
    $res['attach_file']=$row_att[1];
    
    $pres=array();
    $pres['id']=$row_att[0];
    $pres['attach_file']=$row_att[1]; 
    $pres['attach_id']=$row_att[2];
    $pres['attach_no']=$row_att['attach_no'];
    $msxid=$row_att[5];
    $attach_id=$row_att[2];
    $attach_no=$row_att['attach_no'];
    $uploaded_files[]=$row_att[4].'__'.$row_att[5];
    $final_attached_details[$attach_id]=$res;
    $previous_attached_details[$msxid]=$pres;
    $attach_order_str.="'$attach_id', ";
 }
 if($attach_order_str)$attach_order_str=", FIELD(id, ".substr($attach_order_str,0,-2).")";
 
//// print_r($previous_attached_details);
 
 $sql_section='SELECT * FROM  staff_attachment_setup  WHERE del=1 AND department="'.$e_department.'" AND  designation="'.$e_designation.'"   ORDER BY mcategory ASC'.$attach_order_str;
 $sql_result =mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
 $act=0;
 $attachment_counter=0;
 $prev_title_str='';
 while(($row_section=mysqli_fetch_array($sql_result))!=false)
 {
 $a_id=$row_section['id'];
 $mandatory=$row_section['mandatory'];
 $mcategory=$row_section['mcategory'];
 $scategory=$row_section['scategory'];
 $mscategory=$row_section['mscategory'];
 $notes=$row_section['notes'];
 $ref_id=$scategory.'__'.$mscategory;
 $fdata=$final_attached_details[$a_id];
 $att_id=$fdata['id'];
 $attach_file=$fdata['attach_file'];
 $attach_no=$fdata['attach_no'];
  

 
     $uploaded_files[]=$ref_id;
 if($act%2==0)
 $bgc=' class="inner_content_bg2" ';
 else
 $bgc='';
 $act++;



 $attach_link='';
 $attach_del='';
 if($att_id && $attach_file)
 {
  $attach_del="<input type='button' name='Submit' class='btn btn-sm btn-danger' value='Del' onclick='callDelete(".$attachment_counter.")'/>";
   $attach_link="<a href='staff_document_download.php?f=".rawurlencode($attach_file)."' target='_blank'>$attach_file</a>";
   
   $attach_data='<input name="a_id[]" type="hidden" value="'.$a_id.'" />
 <input name="att_id[]" type="hidden" value="'.$att_id.'" />
 <input name="attached_file[]" type="hidden" id="attached_file_'.$attachment_counter.'" value="'.$attach_file.'"  />';
 }
  else
 {
    $fxdata=$previous_attached_details[$mscategory];
//    $att_id=$fxdata['id'];
//    $a_id=$fxdata['attach_id'];
    $attach_file=$fxdata['attach_file'];
    $attach_no=$fxdata['attach_no'];
 
   $attach_del="<input type='button' name='Submit' class='btn btn-sm btn-danger' value='Del' onclick='callDelete(".$attachment_counter.")'/>";
   $attach_link="<a href='staff_document_download.php?f=".rawurlencode($attach_file)."' target='_blank'>$attach_file</a>";
 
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
 //echo $temp_mcat_str;
//<div class="col-sm-1">'.$notes_disp.' </div>
 $final_staff_profile.='  
 <div class="form-group ">'.$temp_mcat_str.'
 <label   class="control-label col-sm-3">'.$scategory_array[$scategory].' - '.$mscategory_array[$mscategory].' '.$mand_star.'
 <input name="a_id[]" type="hidden" value="'.$a_id.'" />
 <input name="att_id[]" type="hidden" value="'.$att_id.'" />
 <input name="attached_file[]" type="hidden" id="attached_file_'.$attachment_counter.'" value="'.$attach_file.'"  />
 </label>
   <div class="col-sm-3">
 <input name="attached_no[]" type="text" id="attached_no_'.$attachment_counter.'" class="form-control" value="'.$attach_no.'" autocomplete="off"/>
 </div>
  <div class="col-sm-2">
 <input name="attachment[]" type="file" id="fattach_'.$attachment_counter.'" class="form-control" />
 </div>
 <div class="col-sm-1 no-padding-center">
 <progress id="progress_'.$attachment_counter.'" value="0" style="display:none; width:100%;"></progress>
 <p id="attachf_'.$attachment_counter.'"><strong>'.$attach_link.'</strong></p>
 </div>
 <div class="col-sm-1 ">
 <span id="attachi_'.$attachment_counter.'" >'.$attach_del.'</span>
 <span id="attachd_'.$attachment_counter.'" ></span></div>
  </div> ';
 $attachment_counter++;
 
 }

 $final_staff_profile.='
 <p class="text-danger">Note: Support jpg, png, gif, doc, docx, pdf only </p>
 </div>
 </div>
 </section>
 </div>


 </div>

 <div class="row">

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
