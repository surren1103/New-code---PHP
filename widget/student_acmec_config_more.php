<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
include_once('widget.php');
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
if($_SERVER['REQUEST_METHOD']=='GET')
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
  $sql_sub="SELECT * FROM student_profile_tb WHERE del=1  $search_input_list ORDER BY student_name ASC, student_initial ASC";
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
  $u_register_no=$row_stu['register_no'];
  $u_academic_year=$row_stu['academic_year'];
  $u_student_name=$row_stu['student_name'];
  $u_student_initial=$row_stu['student_initial'];
  $u_first_graduate=$row_stu['first_graduate'];
  $u_acmec_trust=$row_stu['acmec_trust'];
  $u_student_photo =$row_stu['student_photo'];
  $u_acmec_scholorship=$row_stu['acmec_scholorship'];
  $u_scholar_ship=$row_stu['scholar_ship'];
  $u_caste_scholar_ship=$row_stu['caste_scholar_ship'];


  $u_tf_receipt_date=$row_stu['tf_receipt_date']; 
  $u_tf_receipt_no=$row_stu['tf_receipt_no']; 
  $u_tf_amount=$row_stu['tf_amount'];
  $u_acmec_amount=$row_stu['acmec_amount'];
  $u_acmec_approved=$row_stu['acmec_approved'];


  
  $u_tf_receipt_no=stripslashes($u_tf_receipt_no);
  $u_tf_amount=stripslashes($u_tf_amount);
  if($u_tf_receipt_date  && $u_tf_receipt_date!='0000-00-00')
  $u_tf_receipt_date=date('d-m-Y',strtotime($u_tf_receipt_date));
  else
  $u_tf_receipt_date='';
    


  $u_sid=stripslashes($u_sid);
  $u_register_no=stripslashes($u_register_no);
  $u_student_title=stripslashes($u_student_title);
  $u_student_name=stripslashes($u_student_name);
  $u_student_initial=stripslashes($u_student_initial);

  $u_first_graduate=stripslashes($u_first_graduate);
  $u_acmec_trust=stripslashes($u_acmec_trust);
  $u_student_photo=stripslashes($u_student_photo);
  $u_acmec_scholorship=stripslashes($u_acmec_scholorship);
  $u_scholar_ship=stripslashes($u_scholar_ship);
  $u_caste_scholar_ship=stripslashes($u_caste_scholar_ship);


  $sql_section='SELECT * FROM basic_setup_course_tb WHERE id="'.$u_course_id.'" ';
 $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
 $row_section=mysqli_fetch_array($result_section);
 $bs_course_name=$row_section['course_name'];

  $path1="files/student_idcard/".$u_register_no.".png";
  if(file_exists($path1))
  $student_photo_link="<img src='$path1' width=80 height=100 />";



$final_student_profile='<div class="row"><div class="col-sm-12 student_container2">
<input id="student_id" name="student_id" type="hidden" value="'.$u_sid.'"/>
<input id="roll_no" name="roll_no" type="hidden" value='.$u_register_no.'"/>
<section class="panel">
  <header class="panel-heading">
  Student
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
</div></div>
<div class="row">';
 ////////////////////////////////DME Fees //////////////////////////////
$final_student_profile.='<div class="col-sm-4 student_container">
<section class="panel r1">
<header class="panel-heading">
DME Fees
</header>
  <div class="col-sm-12">
<div class="form">




           <div class="form-group ">
        <label for="tf_receipt_date" class="control-label col-sm-4">
           Date
        </label>
        <div class="col-sm-7">
          <input class="form-control calendar" id="tf_receipt_date" name="tf_receipt_date" maxlength="10" type="text"  value="'.$u_tf_receipt_date.'" />
        </div>
        </div> 
            
            <div class="form-group ">
        <label for="tf_receipt_no" class="control-label col-sm-4">
            Receipt No.
        </label>
        <div class="col-sm-7">
          <input class="form-control" id="tf_receipt_no" name="tf_receipt_no" maxlength="20" type="text" value="'.$u_tf_receipt_no.'" />
        </div>
        </div>

        <div class="form-group ">
        <label for="tf_amount" class="control-label col-sm-4">
            Amount
        </label>
        <div class="col-sm-7">
          <input class="form-control" id="tf_amount" name="tf_amount" maxlength="20" type="text" value="'.$u_tf_amount.'"  />
        </div>
        </div>
        

</div>
</div>
</section>
</div>';
 ////////////////////////////////DME Tuition Fees //////////////////////////////
$final_student_profile.='<div class="col-sm-4 student_container">
<section class="panel r1">
<header class="panel-heading">
Scholarship
</header>
  <div class="col-sm-12">
<div class="form">

 
        
<div class="form-group ">
<label for="scholar_ship" class="control-label col-sm-4">
  Scholarship
</label>
<div class="col-sm-7">
  <label>  <input name="scholar_ship" id="scholar_ship" type="checkbox" value="1" '.($u_scholar_ship==1?"checked":"").' onclick="call_scholarship_type()"/>
Yes</label>
</div>
</div>


<div class="form-group " id="sc_type" '.($u_scholar_ship==1?"":'style="display:none;"').'>
  <label for="first_graduate" class="control-label col-sm-4">
    Scholarship Type
  </label>
  <div class="col-sm-7">
  <label> <input name="c_sship" id="c_sship1" type="radio" value="scst" onclick="call_scholarship_type()" '.($u_caste_scholar_ship=='scst'?"checked":"").'/>
  SC/ST</label>
  <label> <input name="c_sship" id="c_sship2" type="radio" value="sca" onclick="call_scholarship_type()" '.($u_caste_scholar_ship=='sca'?"checked":"").'/>
  SCA</label> 
  <label> <input name="c_sship" id="c_sship3" type="radio" value="bc" onclick="call_scholarship_type()" '.($u_caste_scholar_ship=='bc'?"checked":"").'/>
  BC</label>
  <label> <input name="c_sship" id="c_sship4" type="radio" value="mbc" onclick="call_scholarship_type()" '.($u_caste_scholar_ship=='mbc'?"checked":"").'/>
  MBC</label> <br>
   <label> <input name="first_graduate" id="first_graduate" type="checkbox" value="1" '.($u_first_graduate==1?"checked":"").' onclick="call_scholarship_type()"/>
  First Graduate</label>
  
</div>
</div>


</div>
</div>
</section>
</div>';
 ////////////////////////////ACMEC Scholorship ///////////////////////////
$final_student_profile.='<div class="col-sm-4 student_container">
<section class="panel r1">
<header class="panel-heading">
ACMEC Scholorship
</header>
  <div class="col-sm-12">
<div class="form">


<div class="form-group ">
<label for="acmec_scholorship" class="control-label col-sm-4">
  If Eligble (Yes/No)
</label>
<div class="col-sm-7">
  <label>    <input name="acmec_scholorship" id="acmec_scholorship" type="checkbox" value="1" onclick="call_acmec_sship()" '.($u_acmec_scholorship==1?'checked':'').'  />
     Yes </label>
</div>
</div>
<div>
<div class="form-group ">
<label for="acmec_amount" class="control-label col-sm-4">
    Amount:
</label>
<div class="col-sm-7">
  <input name="acmec_amount" type="text" class="form-control" id="acmec_amount"  maxlength="70" value="'.$u_acmec_amount.'" />
</div>
</div>
<div class="form-group ">
<label for="acmec_approved" class="control-label col-sm-4">
    Approved by:
</label>
<div class="col-sm-7">
  <input name="acmec_approved" type="text" class="form-control" id="acmec_approved"  maxlength="70" value="'.$u_acmec_approved.'" />
</div>
</div>
</div>

</div>
</div>
</section>
</div>';


  $final_student_profile.='</div>
<div class="row">

  <div class="col-sm-12">
  <section class="panel">  <div class="form">
    <div class="form-group ">
  <div class="col-sm-offset-2 col-sm-10 padding-tb15">
        <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Update">Update Profile</button>
        <input type="hidden" name="form_reset" value="'.date('His').rand(0000,1111).'" />
  </div>  </div>  </div>
  </section>
  </div>
</div>';

return  $final_student_profile;

}

return  '';
}


?>
