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
$counter=$_GET['sno'];

$student_subject_details=call_exam_subject_details($s_id,$counter);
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
  $search_input_list.= ' application_no="'.$search_input_temp[$i].'" OR';
  }
  }
  if($search_input_list)
  {
  $search_input_list=substr($search_input_list,0,-2);
  $search_input_list=" AND ( $search_input_list ) ";
  $sql_sub="SELECT * FROM student_profile_temp_tb WHERE del=1  $search_input_list ORDER BY application_no ASC";
  }
  }
  else if($soption==2 && $search_input)
  {
    $ref_search_course_temp=explode('___',$search_input);
    $search_course=$ref_search_course_temp[0];
    $s_admission_year=$ref_search_course_temp[1];
    if($search_course && $search_course)
    {
      $sql_sub="SELECT * FROM student_profile_temp_tb WHERE del=1 AND course_id='$search_course' AND academic_year='$s_admission_year' AND (join_status=0 OR join_status=1) ORDER BY   student_name ASC";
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
  			$register_no=$row_section['application_no'];
  			$student_name=$row_section['student_name'];
  			$student_initial=$row_section['student_initial'];
  			$student_name=stripslashes($student_name);
  			$student_initial=stripslashes($student_initial);
        
  			$student_subject_details.=call_exam_subject_details($s_id,($counter+1));

  			$subject_details.='<button type="button" onclick="getStudent(\''.$s_id.'\',\''.($counter+1).'\')" id="st_'.$s_id.'" class="btn_result" >'.$register_no.' - '.$student_name.' '.$student_initial.'</button>';
  			$counter++;
    }
    echo '<div style="font-size: 15px;font-family: monospace;padding: 10px;padding-left: 17px;background-color: bisque;font-weight: bold;">Total Students: '.$counter.'/100</div> ';
  }

  if($student_subject_details=='')
  $student_subject_details="<p class='text-danger'>No details found...</p>";
  return $subject_details."^^^^^".$student_subject_details;
}


function call_exam_subject_details($s_id,$serial_no)
{
$sql_stu="SELECT * FROM student_profile_temp_tb WHERE del=1 and id='$s_id' ";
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
  $u_student_title=$row_stu['student_title'];
  $u_student_name=$row_stu['student_name'];
  $u_student_initial=$row_stu['student_initial'];
  $u_father_title=$row_stu['father_title'];
  $u_father_name=$row_stu['father_name'];
  $u_door_no=$row_stu['father_name'];
  $u_admission_date=$row_stu['admission_date'];
  
  
       $district=$row_stu['district'];
     $pincode=$row_stu['pincode'];
     $post=$row_stu['post'];
     $state=$row_stu['state'];
     $street=$row_stu['street'];
     $taluk=$row_stu['taluk'];
     $door_no=$row_stu['door_no'];
     
  $student_caste=$row_stu['student_caste'];
  $student_community=$row_stu['student_community'];

  if($u_admission_date  && $u_admission_date!='0000-00-00')
  $u_admission_date=date('d-m-Y',strtotime($u_admission_date));
 
  
  else
  $u_admission_date='';


     $street=trim(stripslashes($street));
     $post=trim(stripslashes($post));
     $taluk=trim(stripslashes($taluk));
     $district=trim(stripslashes($district));
     $state=trim(stripslashes($state));
     $pincode=trim(stripslashes($pincode));
     $door_no=trim(stripslashes($door_no));

     $address_details='';
if($door_no)
{
if(substr(trim($door_no),-1)==',')
$address_details=$door_no.' ';
else
$address_details=$door_no.', ';
}
if($street)
{
if(substr($street,-1)==',')
$address_details.=$street.'<br>';
else
$address_details.=$street.',<br>';
}
if($post)
{
if(substr($post,-1)==',')
$address_details.=$post.'<br>';
else
$address_details.=$post.',<br>';
}
if($taluk)
{
if(substr($taluk,-1)==',')
$address_details.=$taluk.'<br>';
else
$address_details.=$taluk.',<br>';
}
if($district)
{
if(substr($district,-1)==',')
$address_details.=substr($district,0,-1).'<br>';
else
$address_details.=$district.',<br>';
}
$address_details=trim($address_details);
if(substr(trim($address_details),-5)==',<br>')
{
$address_details=substr($address_details,0,-5);
}
else if(substr(trim($address_details),-4)=='<br>')
{
$address_details=substr($address_details,0,-4);
}
if($pincode!='' && $address_details!='')
{
$address_details.=' - '.$pincode.'.';
}

$address_details=$address_details;

  $a_year_temp0=explode('-',$u_academic_year);
  $a_year_1=$a_year_temp0[0];
$year_from='AUG-'.$a_year_1;
$year_to='AUG-'.( $a_year_1+4);

$student_name="<strong>strtoupper($u_student_name)strtoupper($u_student_initial)</strong>";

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
  $u_course_name=$degree_name;
  
  $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE id="'.$student_community.'"  AND del!=0');
 $row_section=mysqli_fetch_array($sql_section);
       $community_name=$row_section['category_name'];
       $community_sname=$row_section['category_sname'];
       $community_name=stripslashes($community_name);

    if(strtolower($u_student_title)=='ms')
    {
    $f_relation='D/o';
    $f_relation1='daughter';
    $f_gstr='her';
    $f_gstr1='she';
    $f_gstr2='Ladies';
    $f_gstr3='herself';
    }
    else if(strtolower($u_student_title)=='mr')
    {
    $f_relation='S/o';
    $f_relation1='son';
    $f_gstr='his';
    $f_gstr1='he';
    $f_gstr2='Gents';
    $f_gstr3='himself';
    }
    else
    {
    $f_relation='D/o (or) S/o';
    $f_gstr='his/her';
    $f_gstr1='he/she';
    }


$final_student_profile='


<div id="total_con" style="page-break-after:always;">
<div id="mark_content">
    	      <div class="header_card" nowrap="nowrap" style="text-align: center;">ANNEXURE - IX</br>AGREEMENT BOND FORM FOR CANDIDATES ADMITTED FOR</br>'.$u_course_name.' COURSE FOR THE ACADEMIC YEAR '.$u_academic_year.'</div>
<div>
<tr>
    	          <td valign="top">	  
    							   <p class="app_content" style="text-align:justify;" >This  agreement  made on this 	day of 	2022 between the Governor of Tamil Nadu (hereinafter called the Governor which expression shall, where the context so admits include his successor in Office) of the one  part and '.$f_relation1.' of 	 resident of 	in the Taluk of district (hereinafter called the candidate) which expression shall, where the context  so  admits  include '.$f_gstr.' theirs, executors, administrators and representatives of the other part.</p><p class="app_content" style="text-align:justify;" > WHEREAS the candidate has, on '.$f_gstr.' application been selected to undergo training for the '.$u_course_name.' Course in the Self Financing Dental College (hereinafter referred to as the said College).</p><p class="app_content" style="text-align:justify;" >AND WHEREAS the candidate has agreed to complete '.$f_gstr.' training for the said course, at the said College, subject to the condition hereinafter appearing.</p><p class="app_content" style="text-align:justify;" >Now THEREFORE, this agreement witnesses and it is hereby agreed as follows :</p>
    					            
    					            <ol class="ol">
    							      <li>The candidate shall diligently complete '.$f_gstr.' training for the said course at the said College, shall abide by the rules of the said College for the time being in force regulating the conduct of students at the said College and shall pass all the  examinations  prescribed for the said Course by the University or the Dental Institution concerned.</li>
    							      <li>Upon passing the final '.$u_course_name.' Examination the candidate shall serve as ‘Internship’ for the prescribed period as laid down by the Dental Council Act.</li>
    							      <li>(i) The candidate shall, on demand made by the Government within two years from the date on which '.$f_gstr1.' registers '.$f_gstr3.' as a Dental Practitioner, serve for a period of not less than five years and in such rural areas as the Government may by General or Special orders specify.</br>(ii) Those candidates who fail to comply with clause 3 (i) shall have to pay a sum of   5,00,000/- (Rupees Five Lakhs only) or as the Government may direct as penalty for having breached the contract in the bond.</li>
    							      <li>During the period of Internship under clause (2) and while in service under clause (3) the candidate shall faithfully, diligently and with skill and ability perform '.$f_gstr.' duties and observe the rules for the time being in force made by the Governor or the President as  the case may be for regulating the conduct of Government Servants.</li>
    							      <li>While in service under clause (3) the pay and allowances and other conditions of service of the candidate shall be regulated by the rules and orders of the Government  for the  time being in force, for the post to which '.$f_gstr1.' is appointed.</li>
    							      <li>Candidates who discontinue the course between  ……….2020 and	2020 are bound by the bond and thereby they shall have to pay a sum of  1,00,000/- (Rupees One Lakh only ) as penalty for having breached the contract in the bond and the candidates who discontinue the course   on  or  after   .    .2020 and in any date of  the subsequent years  shall have to pay a sum of   10,00,000/- ( Rupees Ten Lakhs only) as penalty.</li>
    							      <li>Any sum falling due from the candidate under this agreement shall be recovered from him/her as an arrear of land revenue .</li>
    							      <li>If any dispute shall arise between the parties hereto in respect of  this agreement or any  of the provisions herein contained or anything arising hereunto except in respect  of matters on which decision of the Government under clause (6) is declared to be final and binding, the same shall be referred to the arbitration of Director of Medical Education whose decision thereon shall be final and binding on the parties.</li>
    							      <li>The witness shall bear the stamp duty payable in respect of this agreement if required. In witness whereof the parties hereto have appended their signature hereunto on the   dates respectively mentioned against the signature.</li>
    							      </ol></br>
    							    <p></p>
    							    </td></tr></div>



<table width="100%" cellpadding="0" cellspacing="0" >
    <tr>
   <td valign="top" height="200" style="width: 30%;"><p class="app_foot">WITNESS :</br></br>1.</br></br>2.</p>       </td>
    <td valign="bottom" align="right" ><p class="app_foot" style=" text-align:center;">Signature of the Candidate with date</br></br></br>
Signature of the Parent / </br>Guardian with date (If the Candidate is minor)</br> and full address</br></br></br>
Signature of the Head of the Institution with date </br>for and on behalf of the Governor.
</p>
    </td>
    </tr>
  </table>
</div>
</div>
<div id="total_con" style="page-break-after:always;">
<div id="mark_content">
    	      <div class="to_gov_head" nowrap="nowrap" >To</br>The Governor of Tamil Nadu</div>
<div>
<tr>
    	          <td valign="top">	  
    							   <p class="app_content2" style="text-align:justify;" >WHEREAS, the Governor has, in order to secure due performance of the above  agreement, demanded security from the candidate.</p><p class="app_content2" style="text-align:justify;" >Now, THEREFORE, in consideration of the admission of the candidate to the said college and '.$f_gstr.' continuance there, for training as aforesaid and at the request  of  the  candidate.</p>
    					            
    					            <ul class="ul">
    							      <li>(i)	 	 S/o D/o 		Resident of 	in the Taluk of 		District of 		( Parent/Guardian of the
candidate)
</li>
    							      <li> 	 S/o D/o 	Resident of 	in the Taluk of 		District of  		</li>
    							      <li> 	 S/o D/o 	Resident of 	in the Taluk of 		District of  		</li>
    							      
    							      </ul></br>
    							    <p class="app_content2" style="text-align:justify;" >hereinafter called “the sureties” on behalf of the candidate do hereby jointly and severally agree that in the event of the candidate committing any breach of any term of the above agreement to which breach the decision of the Government shall be final and binding on the sureties, we shall pay  the  Government  on  demand  and  without  demur  the  sum  of     5,00,000/- (Rupees Five lakhs only) /    10,00,000/- (Rupees Ten lakhs only) as the case may be; or as the Government may direct and we hereby bind ourselves and representatives for such payment. We further  agree that any sum due hereunder shall be recovered as an arrear of land revenue.</p>
    							    <p class="app_content2" style="text-align:justify;" >We also agree that notwithstanding the provision of Section 133 and 135 of the India Contract  Act, 1872 (Central Act IX of 1872) or any other rule of law or equity in that  behalf,  any  indulgence of forbearance shown by the Government to the candidates or any variance in the terms of the contract with the candidate whether with or without the consent of the sureties or either of this shall not operate as a discharge of the sureties obligations under this bond.</p>
    							    <p class="app_content2" style="text-align:justify;" >Signed by us this '.$u_admission_date.'	day of 	2019.</p>
    							    </td></tr></div>



<table width="100%" cellpadding="0" cellspacing="0" >
    <tr>
   <td valign="top" height="200" style="width: 50%;"><p class="app_foot">WITNESS :</br></br>1.</br></br></br></br>2.</br></br></br></br>3.</p>       </td>
    <td valign="bottom" align="left" ><p class="app_foot" style=" text-align:left;">1. Signature of First Surety
Parent / </br>Guardian of Candidate Full Address :
</br></br></br></br></br>2. Signature of Second Surety
Full Address :
</br></br></br></br></br>
3.	Signature of Third Surety Full Address :
</p>
    </td>
    </tr>
  </table>
</div>
</div>
<div id="total_con" style="page-break-after:always;">
<div id="mark_content">
    	      <div class="header_card" nowrap="nowrap" >SWORN AFFIDAVIT REGARDING NATIVITY UNDERTAKING</div>
<div>
<tr>
    	          <td valign="top">	  
    							   <p class="app_content2" style="text-align:justify;text-indent:20px" >              I,  <strong> '.strtoupper($u_student_initial).' '.strtoupper($u_student_name).'</strong>, '.ucfirst($f_relation.' '.$u_father_title).' '.strtoupper($u_father_name).', residing at '.$address_details.'  do hereby solemnly affirm and sincerely state as follows:
</p>
    							   <p class="app_content2" style="text-align:justify;text-indent:20px" >              I,  <strong> '.strtoupper($u_student_initial).' '.strtoupper($u_student_name).'</strong>,  have applied for '.$u_course_name.' course in the State of Tamil Nadu for the academic year '.$u_academic_year.'.
</p>
    							   <p class="app_content2" style="text-align:justify;text-indent:20px" >I agree that if it is found later that I have applied as a native of any other State, other than Tamil Nadu, I acknowledge and agree that my admission will be cancelled at any stage including after commencement of the course.
</p>
                                        <p class="app_content2" style="text-align:justify;text-indent:20px" >              I assure that, I have not applied for any Educational Institution in any other State, claiming the nativity of that State for admission in '.$u_course_name.' course.
</p>
    					            <p class="app_content2" style="text-align:justify;text-indent:20px" >              Further, during the course of study even if it is subsequently found that I have produced a false nativity certificate or given a false undertaking, it will result in expulsion of my candidature from the course and also initiation of criminal proceedings against me as well as my parents as per provision of the law.
</p>
    							   <p class="app_content2" style="text-align:justify;text-indent:20px" >              I am also aware that my nativity certificate will be reconfirmed with relevant Revenue authorities at any time during or after admission.
</p>
    							   <p class="app_content2" style="text-align:justify;text-indent:20px" >              I hereby declare that I have not claimed nativity in any other State, other than Tamil Nadu.
</p>
    					      <p></p>     <p></p><p></p><p></p> 
    							    </td></tr></div>



<table width="100%" cellpadding="0" cellspacing="0" >
    <tr height=200>
   <td valign="bottom" style="width: 50%;"><p class="app_foot">Confirmed by Parent with signature</br></br>Solemnly affirmed and signed at 
</br>Chennai on the _____________
</br>day of _______________2020.</td>
    <td valign="bottom" ><p class="app_foot"  style="text-align: right;">Signature of the candidate with date
</br></br></br></br></br>In the Presence of NOTARY PUBLIC</p>
    </td>
    </tr>
  </table>
</div>
</div>
<div id="total_con" style="page-break-after:always;">
<div id="mark_content">
    	      <div class="header_card" nowrap="nowrap" >UNDERTAKING REGARDING COMMUNITY CERTIFICATE</div>
<div>
<tr>
    	          <td valign="top">	  
    							   <p class="app_content2" style="text-align:justify;text-indent:20px" >I,  <strong> '.strtoupper($u_student_initial).' '.strtoupper($u_student_name).'</strong>, '.ucfirst($f_relation.' '.$u_father_title).' '.strtoupper($u_father_name).', residing at '.$address_details.'  do hereby solemnly affirm and sincerely state as follows:
</p>
    							   <p class="app_content2" style="text-align:justify;text-indent:20px" >I, <strong> '.strtoupper($u_student_initial).' '.strtoupper($u_student_name).'</strong>,  have applied for '.$u_course_name.' course in the State of Tamil Nadu for the academic year '.$u_academic_year.'.
</p>
    							   <p class="app_content2" style="text-align:justify;text-indent:20px" >I belong to '.$community_sname.', '.$student_caste.' community and I am aware of the fact that my Community Certificate will be verified with relevant authorities at any time, during or after admission.

</p>
    					            <p class="app_content2" style="text-align:justify;text-indent:20px" >I agree that at the time of verification or at a later date, if it is found that the Community Certificate provided by me is false (or) incorrect and was based on false undertaking / information, my admission is liable to be cancelled immediately without any notice and that thereafter legal action will also be initiated against me.

</p></td></tr></div>
<table width="100%" cellpadding="0" cellspacing="0" >
    <tr height=100>
       <td valign="bottom" style="width: 50%;"><p class="app_foot">Confirmed by Parent Signature with Date</td>
    <td valign="bottom" ><p class="app_foot" style="text-align: right;">Signature of the candidate with date</td>
    </tr>
    </table>
</div>
<div id="mark_content">
    	      <div class="header_card" nowrap="nowrap" >UNDERTAKING</div>
<div>
<tr>
    	          <td valign="top">	  
    							   <p class="app_content2" style="text-align:justify;text-indent:20px" >I, <strong> '.strtoupper($u_student_initial).' '.strtoupper($u_student_name).'</strong> hereby solemnly give my undertaking that I have not taken up any seat either in All India Quota Government College or in the Deemed Universities in the Counselling conducted by the Medical Counselling Committee and the Additional Director General of Medical Education of Directorate General of Health Services or in ANY State Counselling other than Tamil Nadu. 

</p>
</p>
    							   <p class="app_content2" style="text-align:justify;text-indent:20px" >I am aware of the Hon’ble Supreme Court Judgement in DAR – US - SLAM case W.P.No.(C) 267 of 2017.

</p>
    							   <p class="app_content2" style="text-align:justify;text-indent:20px" >I am well aware of the fact that if my statement is found to be false, my allotment will be cancelled without any notice and I am liable for legal action.

</p></td></tr></div>



<table width="100%" cellpadding="0" cellspacing="0" >
    <tr height=100>
   <td valign="bottom" style="width: 50%;"><p class="app_foot">Date</td>
    <td valign="bottom" ><p class="app_foot" style="text-align: right;">Signature of the candidate</td>
    </tr>
  </table>
</div>
<div id="mark_content">
    	      <div class="header_card" nowrap="nowrap" >NATIVITY UNDERTAKING</div>
<div>
<tr>
    	          <td valign="top">	  
    							   <p class="app_content2" style="text-align:justify;text-indent:20px" >I, <strong> '.strtoupper($u_student_initial).' '.strtoupper($u_student_name).'</strong>,  have applied for '.$u_course_name.' course in the State of Tamil Nadu for the academic year '.$u_academic_year.'.

</p>

    							   <p class="app_content2" style="text-align:justify;text-indent:20px" >I assure that I have not claimed nativity in any other state other than Tamil Nadu.

</p>
                                <p class="app_content2" style="text-align:justify;text-indent:20px" >I am also aware that my nativity certificate will be reconfirmed with relevant revenue authorities at any time during or after admission.

</p>
    							   <p class="app_content2" style="text-align:justify;text-indent:20px" >At the time of verification or at a later date, if it is found that I had obtained nativity based on false undertaking and false faculty information or that I have obtained dual nativity certificate, my admission is liable to be cancelled without any notice and also I am liable for legal action.

</p></td></tr></div>



<table width="100%" cellpadding="0" cellspacing="0" >
    <tr height=100>
   <td valign="bottom" style="width: 50%;"><p class="app_foot">Date</td>
<td valign="bottom" ><p class="app_foot" style="text-align: right;">Signature of the candidate</td>
    </tr>
  </table>
</div>
</div>
';
return $final_student_profile;
}


return  '';
}








?>
