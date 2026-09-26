<style>
      @media print {
            #print_button  {
                display: none !important;
            }
        }
  </style>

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
  $imageData=$GLOBALS['HTTP_RAW_POST_DATA'];
  $imageData1=explode('base64,',$imageData);
  $data = base64_decode($imageData1[1]);
  $file_name='';
  $replace_string=array("(",")","[", "]", " ");
  $filename=str_replace($replace_string,'_',$filename_temp);
  $file_name='files/student_attachment/'.$filename;

  if(file_exists($file_name))
  {
  $filename=rand(1000,9999).$filename;
  $file_name='files/student_attachment/'.$filename;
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
$search_str=$_GET['search_str'];
$flag=$_GET['flag'];
$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_array['P.G']=$row_c_academic['pg_academic_year'];
if($flag==1)
{
echo searchByRollNo($search_str, 1,  $student_id);
}
else if($flag==2)
{
echo searchByRollNo($search_str, 2,  $student_id);
}
else if($flag==3)
{
$s_id=$_GET['sid'];
$student_subject_details=call_exam_subject_details($s_id);
if($student_subject_details=='')
$student_subject_details="<p class='wrong'>No details found...</p>";
echo $student_subject_details;
}
}

function searchByRollNo($search_input, $soption, $student_id)
{
  $sql_sub='';
  if($soption==1 && $search_input)
  {
  $search_input_temp=explode(',',$search_input);
  for($i=0;$i<sizeof($search_input_temp);$i++)
  {
  $search_input_temp[$i]=trim($search_input_temp[$i]);
  if($search_input_temp[$i]!='')
  {
  $search_input_list.= ' register_no="'.$search_input_temp[$i].'" OR';
  }
  }
  if($search_input_list)
  {
  $search_input_list=substr($search_input_list,0,-2);
  $search_input_list=" AND ( $search_input_list ) ";
  $sql_sub="SELECT * FROM student_profile_tb WHERE del=1 AND course_id!=1 $search_input_list ORDER BY student_name ASC, student_initial ASC";
  }
  }
  else if($soption==2 && $search_input)
  {
    $ref_search_course_temp=explode('___',$search_input);
    $search_course=$ref_search_course_temp[0];
    $s_admission_year=$ref_search_course_temp[1];
    if($search_course && $search_course)
    {
      $sql_sub="SELECT * FROM student_profile_tb WHERE del=1 AND course_id='$search_course' AND academic_year='$s_admission_year' ORDER BY   student_name ASC, student_initial ASC";
    }
  }
  $student_subject_details='';
  if($sql_sub)
  {
  $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
  $counter=0;
  while(($row_section=mysqli_fetch_array($result_sub))!=false)
    {
        $s_id=$row_section['id'];
  			$admission_no=$row_section['admission_no'];
  			$academic_year=$row_section['academic_year'];
  			$register_no=$row_section['register_no'];
  			$student_name=$row_section['student_name'];
  			$student_initial=$row_section['student_initial'];
  			$student_name=stripslashes($student_name);
  			$student_initial=stripslashes($student_initial);
        $st_color='';
  			if(($counter==0 && $student_id=='') || ($student_id==$s_id))
  			{
  			$student_subject_details=call_exam_subject_details($s_id);
        $st_color=' style="color:#7AB12C;"';
  			}
  			$subject_details.='<button type="button" onclick="getStudent(\''.$s_id.'\')" id="st_'.$s_id.'" class="btn_result" '.$st_color.'>'.$register_no.' - '.$student_name.' '.$student_initial.'</button>';
  			$counter++;
    }
  }

  if($student_subject_details=='')
  $student_subject_details="<p class='text-danger'>No details found...</p>";
  return $subject_details."^^^^^".$student_subject_details;
}


function call_exam_subject_details($s_id)
{
$sql_stu="SELECT * FROM student_profile_tb WHERE del=1 and id='$s_id' ";
$result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_stu);

if(mysqli_num_rows($result_stu)>0)
{
  $row_stu=mysqli_fetch_array($result_stu);
  $u_sid=$row_stu['id'];
  $u_admission_no=$row_stu['admission_no'];
  $u_admission_date=$row_stu['admission_date'];
  $u_academic_year=$row_stu['academic_year'];
  $u_admission_source=$row_stu['admission_source'];
  $u_course_id=$row_stu['course_id'];
  $u_uregister_no=$row_stu['uregister_no'];
  $u_register_no=$row_stu['register_no'];
  $u_student_photo =$row_stu['student_photo'];
  $u_student_name=$row_stu['student_name'];
  $u_student_initial=$row_stu['student_initial'];



  $hd_input_value='
  <input type="hidden" name="student_id"  class="input" value="'.$s_id.'"/>
  <input type="hidden" name="ac_course"  class="input" value="'.$u_course_id.'"/>
  <input type="hidden" name="acd_year"  class="input" value="'.$academic_year_ref.'"/>
  <input type="hidden" name="acd_reg_no"  class="input" value="'.$u_register_no.'"/>
  ';


  $sql_course=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT degree_name, department_name, course_duration FROM basic_setup_course_tb WHERE  del=1 AND id="'.$u_course_id.'"');
  $row_course=mysqli_fetch_array($sql_course);
  $degree_name=$row_course['degree_name'];
  $department_name=$row_course['department_name'];
  $course_duration=$row_course['course_duration'];
  $degree_name=stripslashes($degree_name);
  $department_name=stripslashes($department_name);
  if(trim($department_name)!='' && trim($department_name)!='-')
  $department_name=' - '.$department_name;
  else
  $department_name='';
  $u_course_name=$degree_name.$department_name;


  $path1="files/student_idcard/".$u_register_no.".png";
  if(file_exists($path1))
  $student_photo_link="<img src='$path1' width=80 height=100 />";


  ////////////////////////////////Admission //////////////////////////////
  $final_student_profile='  <div class="row"><div class="col-sm-12 student_container2" >
'.$hd_input_value.'


<section class="panel" >

  <header class="panel-heading" >
  <div style="text-align: left;">
  Student
  </div>
  <div style="text-align: right;">
      <input 
            type="button" 
            name="Submit" 
            id="print_button"
            value="Print" 
            class="btn btn-info"  
            onclick="printSection()"  
            style="background-color: red; margin-right: 10px; margin-top: -10px; " 
        />
  </div>
  </header>
  
  <div class="row col-sm-12">
  <div class="form">
     <div class="col-sm-6">
     <div class="form-group ">
    <label class="control-label col-sm-4">
      Name
    </label>
    <div class="col-sm-7">
       '.$u_student_name.' '.$u_student_initial.'
    </div>
    </div>

    <div class="form-group ">
    <label class="control-label col-sm-4">
      Roll No
    </label>
    <div class="col-sm-7">
      '.$u_register_no.'
    </div>
    </div>

    <div class="form-group ">
    <label  class="control-label col-sm-4">
      Course <br><br>
    </label>
    <div class="col-sm-8">'.$u_academic_year.' | '.$u_course_name.' </div>
    </div>
    </div>



    <div class="col-sm-6 text-center">
      '.$student_photo_link.'

    </div>
        </div>

  </div>
  </section>
  </div></div>';

  /////////////////////////Seminar & Workshops///////////////////////
 $final_student_profile.='<div class="row"><div class="col-sm-12 student_container">
 <section class="panel" style="min-height: 180px;">
 
 <div class="form" >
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
    </tr>';
 $c_type_array=array("National Seminar", "International Seminar", "National Workshop", "National Conference", "International Conference", "Short Term Course", "Training", "Guest Lecture", "Other");
 
 $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  student_seminar_tb WHERE student_id='$u_sid'  AND del!=0 ORDER BY s_from_date ASC");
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


   $final_student_profile.=' 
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

 $final_student_profile.='</table> </div> </section> </div> </div>';
 
   /////////////////////////Publications///////////////////////
 $final_student_profile.='<div class="row"><div class="col-sm-12 student_container">
 <section class="panel" style="min-height: 180px;">
 
 <div class="form" >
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
    </tr>';

 
 $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  student_publication_tb WHERE student_id='$u_sid'  AND del!=0 ORDER BY p_year ASC,p_month ASC");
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

   $final_student_profile.=' 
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
 }

 $final_student_profile.='</table> </div> </section> </div> </div> </div>';

return $final_student_profile;

}



return  '';
}








?>
