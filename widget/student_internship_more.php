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
  $search_input_list.= ' A.register_no="'.$search_input_temp[$i].'" OR';
  }
  }
  if($search_input_list)
  {
  $search_input_list=substr($search_input_list,0,-2);
  $search_input_list=" AND ( $search_input_list ) ";
  $sql_sub="SELECT A.id, A.admission_no, A.academic_year, A.register_no, A.student_name, A.student_initial  FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1  $search_input_list AND B.del=1 AND B.current_year=5 ORDER BY A.student_name ASC, A.student_initial ASC";
  }
  }
  else if($soption==2 && $search_input)
  {
    $ref_search_course_temp=explode('___',$search_input);
    $search_course=$ref_search_course_temp[0];
    $s_admission_year=$ref_search_course_temp[1];
    if($search_course && $search_course)
    {
      $sql_sub="SELECT A.id, A.admission_no, A.academic_year, A.register_no, A.student_name, A.student_initial  FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1  AND A.course_id='$search_course' AND A.academic_year='$s_admission_year' AND B.del=1 AND B.current_year=5 ORDER BY A.student_name ASC, A.student_initial ASC";

    }
  }
  $student_subject_details='';
  if($sql_sub)
  {
  $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
  $counter=0;
  while(($row_section=mysqli_fetch_array($result_sub))!=false)
    {
        $s_id=$row_section[0];
  			$admission_no=$row_section[1];
  			$academic_year=$row_section[2];
  			$register_no=$row_section[3];
  			$student_name=$row_section[4];
  			$student_initial=$row_section[5];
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

  $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$s_id' AND academic_year='$academic_year_ref' AND course_id='$u_course_id'");
  $row_ac=mysqli_fetch_array($sql_ac);
  $ua_id =$row_ac['id'];
  $ua_current_year=$row_ac['current_year'];
  $ua_student_activity=$row_ac['student_activity'];
  $ua_student_boarding=$row_ac['student_boarding'];
  $ua_student_transport=$row_ac['student_transport'];
  $ua_academic_type=$row_ac['academic_type'];
  $u_student_activity=explode(',', $ua_student_activity);





  $hd_input_value='
  <input type="hidden" name="student_id" value="'.$u_sid.'"/>
  <input type="hidden" name="ac_course" value="'.$u_course_id.'"/>
  <input type="hidden" name="acd_year" value="'.$academic_year_ref.'"/>
  <input type="hidden" name="acd_reg_no" value="'.$u_register_no.'"/>
  ';


  $sql_course=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT degree_name, department_name, course_duration FROM basic_setup_course_tb WHERE  del=1 AND id="'.$u_course_id.'"');
  $row_course=mysqli_fetch_array($sql_course);
  $degree_name=$row_course['degree_name'];
  $department_name=$row_course['department_name'];
  $course_duration=$row_course['course_duration'];
  $course_name_ref=$row_course['course_name'];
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
  $ua_from_year=0;
  $ua_to_year=0;



  for($i=$ua_from_year;$i<=($ua_to_year);$i++)
  {
    if($i>0){
  $ac_year=convertNYear($i,$course_name_ref);
  if($ua_current_year==$i)
  $current_year_str.='<label><input name="current_year" id="current_year" type="radio" value="'.$i.'" checked="checked"> &nbsp; '.$ac_year.' &nbsp; </label>';
  else
  $current_year_str.='<label><input name="current_year" id="current_year" type="radio" value="'.$i.'"  > &nbsp; '.$ac_year.' &nbsp; </label>';}
  }




  ////////////////////////////////Admission //////////////////////////////
  $final_student_profile='  <div class="row"><div class="col-sm-12 student_container2">
'.$hd_input_value.'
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
  </div></div>';

   ////////////////////////////////Register //////////////////////////////
  $final_student_profile.='<div class="row"><div class="col-sm-12">
  <section class="panel">
  <header class="panel-heading">
  Internship
  </header>
    <div class="panel-body">
  <div class="form">
  <div class="form-group ">
    <div class="col-sm-12">';
  $final_department_str='';
	$department_array=array();
  $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Internship Department"  AND del!=0 ORDER BY category_order ASC');
  while(($row_section=mysqli_fetch_array($sql_section))!=false)
  {
  $a_id=$row_section['id'];
  $category_name=$row_section['category_name'];
  $department_array[$a_id]=$category_name;
  $final_department_str.='<option value="'.$a_id.'">'.$category_name.'</option>';
  }
  $grade = array('Excellent', 'Good', 'Above Average', 'Average');
  $period = array('1 Month', '1 1/2 Months', '3 Months', '15 Days');
  $final_student_profile.='<table width="700" cellpadding="3" cellspacing="0" id="internshipTable" class="table table-bordered">
<tr bgcolor="#DDDDDD">
  <td width="5%" valign="middle" nowrap="nowrap">S.No.</td>
  <td width="20%"  valign="middle" nowrap="nowrap">Department</td>
  <td width="10%"  valign="middle" nowrap="nowrap">El:Department</td>
  <td width="15%" valign="middle" nowrap="nowrap">From</td>
  <td width="15%"  height="15" valign="middle" nowrap="nowrap">To</td>
  <td width="10%" valign="middle" nowrap="nowrap">Period</td>
  <td width="10%"  height="15" valign="middle" nowrap="nowrap">Grade</td>
  <td width="5%"></td>
  </tr>';
  $sql_group="SELECT department, total_period, from_date, to_date, grade, id,el_department FROM student_internship_tb  WHERE del=1 AND s_id='$u_sid'  ORDER BY id ASC";
  $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
  if(mysqli_num_rows($result_group)>0)
  {
  $ecounter=0;
  while(($row_group=mysqli_fetch_array($result_group))!=false)
  {
  $g_department=$row_group[0];
  $g_period=$row_group[1];
  $g_from_date=$row_group[2];
  $g_to_date=$row_group[3];
  $g_grade=$row_group[4];
  $g_id=$row_group[5];
  $g_el_department=$row_group[6];
/*
  if($g_from_date && $g_from_date!='0000-00-00')
  $g_from_date=date('d-m-Y',strtotime($g_from_date));
  else
  $g_from_date='';

  if($g_to_date && $g_to_date!='0000-00-00')
  $g_to_date=date('d-m-Y',strtotime($g_to_date));
  else
  $g_to_date='';*/

  $g_grade_array=explode(',',$g_grade);
  $g_period_array=explode(',',$g_period);
  $g_id_array=explode(',',$g_id);


   $temp_dept_str='';
      foreach($department_array as  $d_id => $d_label)
      {
      if($d_id==$g_department)
      $temp_dept_str.='<option value="'.$d_id.'"  selected>'.stripslashes($d_label).'</option>';
      else
      $temp_dept_str.='<option value="'.$d_id.'" >'.stripslashes($d_label).'</option>';
      }
      
 $temp_el_dept_str='';
      foreach($department_array as  $d_id => $d_label)
      {
      if($d_id==$g_el_department)
      $temp_el_dept_str.='<option value="'.$d_id.'"  selected>'.stripslashes($d_label).'</option>';
      else
      $temp_el_dept_str.='<option value="'.$d_id.'" >'.stripslashes($d_label).'</option>';
      }


   $temp_grade_str='';
  foreach($grade as  $d_label)
  {
  if(in_array($d_label,$g_grade_array)==true)
  $temp_grade_str.='<option value="'.$d_label.'"  selected>'.ucwords($d_label).'</option>';
  else
  $temp_grade_str.='<option value="'.$d_label.'" >'.ucwords($d_label).'</option>';
  }
    $temp_period_str='';
  foreach($period as  $d_label)
  {
  if(in_array($d_label,$g_period_array)==true)
  $temp_period_str.='<option value="'.$d_label.'"  selected>'.($d_label=='1 1/2 Months'?'1 &frac12 Months':ucwords($d_label)).'</option>';
  else
  $temp_period_str.='<option value="'.$d_label.'" >'.($d_label=='1 1/2 Months'?'1 &frac12 Months':ucwords($d_label)).'</option>';
  }

  $final_student_profile.='<tr>
  	  <td height="30" valign="middle" nowrap="nowrap" >'.($ecounter+1).'</td>
  	   <td valign="middle" nowrap="nowrap">
       <input name="g_id[]" id="g_id[]" type="hidden" value="'.$g_id.'" />
    <select name="department[]" id="department_'.$ecounter.'"  class="form-control" style="width:200px;"><option value="">--Select--</option>'.$temp_dept_str.'</select></td>
      <td valign="middle" nowrap="nowrap">
    <select name="el_department[]" id="el_department_'.$ecounter.'"  class="form-control" style="width:200px;"><option value="">--Select--</option>'.$temp_el_dept_str.'</select></td>
         	 <td valign="middle" nowrap="nowrap"><input name="from_date[]" id="from_date_'.$ecounter.'" class="form-control" type="text" size="10" placeholder="dd-mm-yyyy"  value="'.$g_from_date.'" /></td>
  	   <td valign="middle" nowrap="nowrap"><input name="to_date[]" id="to_date_'.$ecounter.'" class="form-control" type="text" size="10" placeholder="dd-mm-yyyy"  value="'.$g_to_date.'" /></td>
  	    
  	    <td valign="middle" nowrap="nowrap">
  	    <select name="total_period[]" id="total_period_'.$ecounter.'" class="form-control"><option value="">--Select--</option>'.$temp_period_str.'</select></td>
      
      <td valign="middle" nowrap="nowrap">
      <select name="grade[]" id="grade_'.$ecounter.'"  class="form-control"><option value="">--Select--</option>'.$temp_grade_str.'</select></td>
<td><a class="btn btn-sm btn-danger padding_8" title="Trash" id="inline_delete_'.$counter.'" data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$g_id.'\'"><i class="icon-trash " ></i></a></td>
        </tr>';
  $ecounter++;
  }
  }
  else
  {
    $temp_grade_str='';
   foreach($grade as  $d_label)
   {
   $temp_grade_str.='<option value="'.$d_label.'" >'.ucwords($d_label).'</option>';
   }
   $temp_period_str='';
   foreach($period as  $d_label)
   {
   $temp_period_str.='<option value="'.$d_label.'" >'.ucwords($d_label).'</option>';
   }

  $final_student_profile.='<tr>
  	  <td height="30" valign="middle" nowrap="nowrap" >1</td>
      <td valign="middle" nowrap="nowrap">
      <input name="g_id[]" id="g_id[]" type="hidden" />

  <select name="department[]" id="department_0"  class="form-control" style="width:200px;"><option value="">--Select--</option> '.$final_department_str.'</select></td>
        <td valign="middle" nowrap="nowrap">
  <select name="el_department[]" id="el_department_0"  class="form-control" style="width:200px;"><option value="">--Select--</option> '.$final_department_str.'</select></td>
      <td valign="middle" nowrap="nowrap"><input name="from_date[]" id="from_date_0" class="form-control" type="text" size="10"  placeholder="dd-mm-yyyy"  /></td>
      <td valign="middle" nowrap="nowrap"><input name="to_date[]" id="to_date_0" class="form-control" type="text" size="10"  placeholder="dd-mm-yyyy" /></td>
  	 <td valign="middle" nowrap="nowrap"><select name="total_period[]" id="total_period_0" class="form-control" style="width:100px;"> <option value="">--Select--</option>'.$temp_period_str.'</select>
  	 </td>
      <td valign="middle" nowrap="nowrap"><select name="grade[]" id="grade_0"  class="form-control" style="width:100px;"> <option value="">--Select--</option>'.$temp_grade_str.'</select></td>
<td></td>
      </tr>';
  }


  $final_student_profile.='</table></div>

    <div class="col-sm-12 text-right">
    <input name="button3" class="btn btn-sm btn-info " onclick="ex_addRow()" title="Add Row" value="+" type="button">
  </div>
  </div>
<textarea id="hd_category_str" style="display:none;">'.$final_department_str.'</textarea>
  </div>
  </div>
  </section>
  </div>';
  
  $sql_group="SELECT leave_fdate, leave_tdate, leave_reason, lrno1, lrdate1, lrno2,lrdate2,conduct_character,id, leave_date, study_date, final_year FROM student_internship_related_tb  WHERE del=1 AND s_id='$u_sid'  ORDER BY id ASC";
$result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
$row_group=mysqli_fetch_array($result_group);
$i_leave_fdate=$row_group[0];
$i_leave_tdate=$row_group[1];
$i_leave_reason=$row_group[2];
$i_lrno1=$row_group[3];
$i_lrdate1=$row_group[4];
$i_lrno2=$row_group[5];
$i_lrdate2=$row_group[6];
$i_character=$row_group[7];
$i_id=$row_group[8];
$i_leave_date=$row_group[9];
$i_study_date=$row_group[10];
$i_final_year=$row_group[11];

if($i_leave_fdate && $i_leave_fdate!='0000-00-00')
$i_leave_fdate=date('d-m-Y',strtotime($i_leave_fdate));
else
$i_leave_fdate='';

if($i_leave_tdate && $i_leave_tdate!='0000-00-00')
$i_leave_tdate=date('d-m-Y',strtotime($i_leave_tdate));
else
$i_leave_tdate='';

if($i_lrdate1 && $i_lrdate1!='0000-00-00')
$i_lrdate1=date('d-m-Y',strtotime($i_lrdate1));
else
$i_lrdate1='';

if($i_lrdate2 && $i_lrdate2!='0000-00-00')
$i_lrdate2=date('d-m-Y',strtotime($i_lrdate2));
else
$i_lrdate2='';
 /* if($i_final_year!='')
  $i_final_year=date('m-Y',strtotime($i_final_year));
  else
  $i_final_year='';*/


    $final_student_profile.='

  <div class="col-sm-12 student_container">
  <section class="panel">
  <header class="panel-heading">
  Leave
  </header>
    <div class="col-sm-12">
  <div class="form">

    <table   cellpadding="2" cellspacing="0" class="table table-bordered">
     <tr bgcolor="#F4F4F4">
     <td  height="35" ><input name="i_id" id="i_id" class="form-control" type="hidden"   value="'.$i_id.'" /> Leave taken </td>
    <td colspan="4" ><input name="leave_date" id="leave_date" size="40" class="form-control" type="text"   value="'.$i_leave_date.'" /></td>
    </tr>
    <tr>
    <td height="35" >Reason for Extenesion of C.R.R.I.     </td>
    <td colspan="4"> <input name="leave_reason" id="leave_reason" size="40" class="form-control" type="text"   value="'.$i_leave_reason.'" /></td>
    </tr>
    <tr bgcolor="#F4F4F4"><td height="35" >Permission of the University is issued in    (to do C.R.R.I. other than other Parent Institution)</td>
    <td >Lr.No.</td>
    <td>  <input name="lrno1" id="lrno1" class="form-control" type="text"   value="'.$i_lrno1.'" /> </td><td> dated</td>
    <td>
    <input name="lrdate1" id="lrdate1" class="form-control calendar datepick" type="text" size="10" maxlength="10" placeholder="dd-mm-yyyy"  value="'.$i_lrdate1.'" /></td>
     </tr>
    <tr><td height="35" >Permission of the University is issued in  (Order of Condonation of break of study). </td>
    <td height="35" >Lr.No.</td><td>
    <input name="lrno2" id="lrno2" class="form-control" type="text"   value="'.$i_lrno2.'" /></td><td>  dated</td><td>
    <input name="lrdate2" id="lrdate2" class="form-control calendar datepick" type="text" size="10" maxlength="10" placeholder="dd-mm-yyyy"  value="'.$i_lrdate2.'" /></td>
    </tr>
    <tr bgcolor="#F4F4F4">
    <td height="35" colspan="5" >He/She is eligible for B.D.S. degree.</td>
    </tr>
    <tr><td height="35" >During the above period his/her conduct and character has been
    </td>
    <td  colspan="4"> <input name="character" id="character" class="form-control" type="text"   value="'.$i_character.'" /> </td>
    </tr>
    
   
    
    </table>



  </div>
  </div>
  </section>
  </div>
  
  
 <div class="col-sm-12 student_container2">
  <section class="panel">
  <header class="panel-heading">
  Additional Details
  </header>
    <div class="col-sm-12">
  <div class="form"> 
      <table   cellpadding="2" cellspacing="0" class="table table-bordered">
        <tr bgcolor="#F4F4F4">
     <th  height="35" >CRI Start & End Date</th>
     <th  height="35" >  ...     </th>
     <th  height="35" >Final Year Exam Completion Month</th>
    
    </tr>
    <tr>
     <td><input name="study_date" id="study_date" size="40" class="form-control" type="text"   value="'.$i_study_date.'" /></td>
     <td></td>
    <td>
    <input name="final_year" id="final_year" size="40" type="text"  class="form-control" value="'.$i_final_year.'" />
    

    </td>
    </tr>
    
    </table>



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


return  $final_student_profile;



}



return  '';
}








?>
