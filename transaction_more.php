<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
if($_SERVER['REQUEST_METHOD']=='GET')
{
$flag=$_GET['flag'];
$a_year=$_GET['a_year'];
$current_date=date('d-m-Y');

$sql_c_academic='SELECT * FROM library_setup_tb WHERE id=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);

$ref_ug_limit=$row_c_academic['ug_limit'];
$ref_ug_duration=$row_c_academic['ug_duration'];
$ref_pg_limit=$row_c_academic['pg_limit'];
$ref_pg_duration=$row_c_academic['pg_duration'];
$ref_staff_limit=$row_c_academic['staff_limit'];
$ref_staff_duration=$row_c_academic['staff_duration'];

$high_due_date=$ref_ug_duration;
if($high_due_date<$ref_pg_duration)
$high_due_date=$ref_pg_duration;
if($high_due_date<$ref_staff_duration)
$high_due_date=$ref_staff_duration;
$due_date=date('d-m-Y', strtotime($high_due_date.' days', strtotime($current_date)));

if($flag==1)
{
$book_id=$_GET['book_id'];
$ref_transaction_type='';
$student_id_details='';
$student_details='';
$ref_resource_found=1;
 $sql_book="Select * from book_tb where accession_no='$book_id' AND del=1";
$result_book=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_book);
if(mysqli_num_rows($result_book)==1)
{
$rows_book=mysqli_fetch_array($result_book);
$resource_type=$rows_book['resource_type'];
$resource_name=$rows_book['resource_name'];
$author_name=$rows_book['author_name'];
$accession_no=$rows_book['accession_no'];
$is_damage=$rows_book['is_damage'];

$resource_name=stripslashes($resource_name);
$author_name=stripslashes($author_name);


$sql_section='SELECT category_name FROM  book_category_tb WHERE id="'.$resource_type.'"';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
$row_section=mysqli_fetch_array($result_section);
$book_genre=$row_section['category_name'];
$resource_type=stripslashes($book_genre);

 $sql_dtransfer="SELECT * FROM  book_transfer WHERE accession_no='$accession_no' AND (receive_date='0000-00-00' OR receive_date='') AND del=1";
$result_dtransfer=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_dtransfer);
if(mysqli_num_rows($result_dtransfer)==0)
{

 $sql_lib="SELECT * FROM  library_transaction_tb WHERE book_id='$book_id'  AND (check_in_date='0000-00-00' OR check_in_date='') AND del=1";
 $result_lib=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_lib);
 $number_of_books=mysqli_num_rows($result_lib);
 if($number_of_books==0)
 {

$student_id_details='
     <div class="form-group"> <label for="student_id" class="control-label col-sm-3">Student/Staff ID<span class="text-danger">*</span></label>
     <div class="col-sm-5"><input name="student_id" type="text" class="form-control input1 startext" id="student_id" size="20" maxlength="155" required autocomplete="off" onkeypress="RegBarcheck(event,this.id);"/></div>
     <div class="col-sm-2">
       <button name="searchbtn" type="button" class="btn btn-primary" onclick="call_student_details()"> Go </button>
     </div></div>  <div class="form-group"></div>';


	$issue_return_details='';
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button> Available...</div>';
 }
 else  if($number_of_books==1)
 {

  $rows_lib=mysqli_fetch_array($result_lib);
 $book_transaction_id=$rows_lib['id'];
 $student_id=$rows_lib['register_no'];
 $check_out_date=$rows_lib['check_out_date'];
 $due_date=$rows_lib['due_date'];

 $check_out_date=date('d-m-Y', strtotime($check_out_date));
 $due_date=date('d-m-Y', strtotime($due_date));

 $student_id_src=$student_id;
 if(STU_IDCARD_YEAR!='')
 {
 if(substr($student_id_src,0,STU_IDCARD_LEN)==STU_IDCARD_YEAR)
 $student_id_src=substr($student_id_src,STU_IDCARD_LEN);
 }
$sql_student="Select A.register_no, A.student_name, A.student_initial, A.student_photo, A.academic_year, B.degree_name, B.department_name  from student_profile_tb as A inner join basic_setup_course_tb as B on A.course_id=B.id where A.register_no='$student_id_src' AND B.del=1 AND A.del=1";
$result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
if(mysqli_num_rows($result_student)==1)
{
$rows_student=mysqli_fetch_array($result_student);

$register_no=$rows_student[0];
$student_name=$rows_student[1];
$student_initial=$rows_student[2];
$student_photo=$rows_student[3];
$academic_year=$rows_student[4];
$degree_name=$rows_student[5];
$department_name=$rows_student[6];
if(trim($department_name))
$degree_name.=' - '.$department_name;


$student_name=trim(ucwords(stripslashes($student_name)).' '.strtoupper(stripslashes($student_initial)));
$designation=stripslashes($degree_name);
if($register_no!='' && file_exists("files/student_idcard/$register_no.png"))
$student_photo_link="<img src='files/student_idcard/$register_no.png' width='70' height='80' />";
}
else
{
$student_id_src=$student_id;
if(IDCARD_YEAR!='')
{
if(substr($student_id_src,0,IDCARD_LEN)==IDCARD_YEAR)
$student_id_src=substr($student_id_src,IDCARD_LEN);
}
$sql_student="Select staff_id, staff_name, staff_initial, staff_photo, job_category from staff_profile_tb where staff_id='$student_id_src' AND del=1";
$result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
if(mysqli_num_rows($result_student)==1)
{
$rows_student=mysqli_fetch_array($result_student);
$staff_id=$rows_student[0];
$staff_name=$rows_student[1];
$staff_initial=$rows_student[2];
$staff_photo=$rows_student[3];
$designation=$rows_student[4];

$row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  edu_setup_tb WHERE category="Category"  AND id="'.$designation.'" ORDER BY category_order ASC'));
$designation=$row_cat['category_name'];

$student_name=trim(stripslashes($staff_name).' '.stripslashes($staff_initial));
$designation=stripslashes($designation);
if($staff_id!='' && file_exists("files/staff_idcard/$staff_id.png"))
$student_photo_link="<img src='files/staff_idcard/$staff_id.png' width='70' height='80' />";
}
}

if($student_photo_link=='')
$student_photo_link="<img src='img/empty_image.jpg' width='70' height='80' align='middle' />";

$student_id_details=
 '<div class="form-group"> <label class="control-label col-sm-5">Student/Staff ID<span class="text-danger">*</span></label>
 <div class="col-sm-5"><strong>'.$student_id.'</strong></div>
 </div>  <div class="form-group"></div>';
 $student_details='
 <div class="form-group"><div class="col-sm-12">
         <table class="table table-bordered" cellpadding="0" cellspacing="0">
         <tr >
         <td height="30" width="70%"><strong>'.$student_name.'</strong></td>
         <td width="30%" align="center" rowspan="3">'.$student_photo_link.'</td>
         </tr>
         <tr >
         <td height="30"><strong>'.$designation.'</strong></td>
         </tr>
         <tr >
         <td height="30"> </td>
         </tr>
         </table>
           </div>
           </div>
 ';
 $student_details.="
 <div class='form-group '>
 <label class='control-label col-sm-3'>Check out</label>
 <div class='col-sm-8'>".$check_out_date."</div>
 </div>
 <div class='form-group '>
 <label class='control-label col-sm-3'>Due Date</label>
 <div class='col-sm-8'>".$due_date."</div>
 </div>
 <div class='form-group '>
 <label for='return_date' class='control-label col-sm-3'>Return Date<span class='text-danger'>*</span></label>
 <div class='col-sm-8'><input name='return_date' type='text' class='form-control calendar' id='return_date' size='10' maxlength='10' value='$current_date' /> </div>
 </div> <div class='form-group '>
 <label for='return_damage' class='control-label col-sm-3'>Damaged</label>
 <div class='col-sm-8'><label> <input name='return_damage' type='checkbox'  id='return_damage'  value='1' /> Yes</label> </div>
 </div> ";

 $issue_return_details="<div class='form-group '>
 <div class='col-sm-6 col-sm-offset-3 padding-tb15'>
    <input type='submit' name='Submit' value='Return' class='btn btn-lg btn-danger' onclick='b_trans.value=1' />
   <input type='hidden' name='trans_id' value='".$book_transaction_id."' /></div>
     </div>";
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button> Issued...</div>';
  $ref_transaction_type='Return';
 }


}
else
{
$row_dtransfer=mysqli_fetch_array($result_dtransfer);
$transfer_to=$row_dtransfer['transfer_to'];

$sql_section='SELECT * FROM  book_category_tb WHERE id="'.$transfer_to.'" ';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
$row_section=mysqli_fetch_array($result_section);
$transfer_to=$row_section['category_name'];
$transfer_to=stripslashes($transfer_to);

$report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Resource trasfer to '.$transfer_to.'.....</div>';
$student_details="";
}

}
else
{
$report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Invalid Resource....</div>';
$student_details="";
$ref_resource_found=0;
}
if($ref_resource_found==1)
{
  $book_details=$ref_transaction_type.'^^^^^

  <div class="form-group ">
  <label class="control-label col-sm-3">Title</label>
  <div class="col-sm-8">'.$resource_name.'</div>
  </div>

  <div class="form-group ">
  <label class="control-label col-sm-3">Resource</label>
  <div class="col-sm-8">'.$resource_type.'</div>
  </div>

  <div class="form-group ">
  <label class="control-label col-sm-3">Author</label>
  <div class="col-sm-8">'.substr($author_name.', '.$author_name_2.',',0,-2).'</div>
  </div>
  '.($is_damage==1?'<div class="form-group ">
  <label class="control-label col-sm-3">Damaged</label>
  <div class="col-sm-8">Yes</div>
  </div>':'').'
  
  	  <input type="hidden" name="accession_no" value="'.$accession_no.'" />
      <div class="form-group ">
      <div class="col-sm-12">'.$report.'</div>
      </div>^^^^^'.$student_id_details.'^^^^^'.$student_details.$issue_return_details;
}
else {
  $book_details= $ref_transaction_type.'^^^^^
  <input type="hidden" name="accession_no" value="'.$accession_no.'" />
  <div class="form-group ">
  <div class="col-sm-12">'.$report.'</div>
  </div>^^^^^^^^^^';
}


		echo $book_details;
}
else if($flag==2)
{




$ug_due_date=date('d-m-Y', strtotime($ref_ug_duration.' days', strtotime($current_date)));
$pg_due_date=date('d-m-Y', strtotime($ref_pg_duration.' days', strtotime($current_date)));
$staff_due_date=date('d-m-Y', strtotime($ref_staff_duration.' days', strtotime($current_date)));


$student_id=$_GET['student_id'];
$ref_student_name='';
$ref_student_designation='';
$ref_student_photo="<img src='img/empty_image.jpg' width='70' height='80' align='middle' />";
$ref_student_issued='';
$profile_found=1;
$issue_return_details='';
$student_id_src=$student_id;
if(STU_IDCARD_YEAR!='')
{
if(substr($student_id_src,0,STU_IDCARD_LEN)==STU_IDCARD_YEAR)
$student_id_src=substr($student_id_src,STU_IDCARD_LEN);
}

 $sql_student="Select A.register_no, A.student_name, A.student_initial, A.student_photo, A.academic_year, B.degree_name, B.department_name,  B.course_name from student_profile_tb as A inner join basic_setup_course_tb as B on A.course_id=B.id where A.register_no='$student_id_src' AND (A.releaving_date='0000-00-00' OR A.releaving_date>DATE(NOW()))  AND B.del=1 AND A.del=1";
$result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
if(mysqli_num_rows($result_student)==1)
{
$rows_student=mysqli_fetch_array($result_student);
$register_no=$rows_student[0];
$student_name=$rows_student[1];
$student_initial=$rows_student[2];
$student_photo=$rows_student[3];
$academic_year=$rows_student[4];
$degree_name=$rows_student[5];
$department_name=$rows_student[6];
$course_name=$rows_student[7];
if(trim($department_name))
$degree_name.=' - '.$department_name;
$ref_student_name=trim(ucwords(stripslashes($student_name)).' '.strtoupper(stripslashes($student_initial)));
$ref_student_designation=stripslashes($degree_name);

if($register_no!='' && file_exists("files/student_idcard/$register_no.png"))
$ref_student_photo="<img src='files/student_idcard/$register_no.png' width='70' height='80' />";

$sql_lib="SELECT * FROM  library_transaction_tb WHERE 	register_no='$student_id'   AND (check_in_date='0000-00-00' OR check_in_date='') AND del=1";
$result_lib=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_lib);
$ref_student_issued=mysqli_num_rows($result_lib);

if(strtolower($course_name)=='u.g')
{
$ref_student_limit=$ref_ug_limit;
$due_date= $ug_due_date;
}
else
{
$ref_student_limit=$ref_pg_limit;
$due_date= $pg_due_date;
}

if($ref_student_limit>$ref_student_issued)
{

  $issue_return_details="<div class='form-group '>
  <div class='col-sm-6 col-sm-offset-2 padding-tb15'>
     <input type='submit' name='Submit' value='Issue' class='btn btn-lg btn-danger' onclick='b_trans.value=1' /><input type='hidden' name='student_id' value='".$register_no."' /></div>
      </div>";
}
else
$issue_return_details='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Issue Limit Exceed....</div>';
$ref_student_issued="Issued: <strong>".($ref_student_issued+0)."</strong>";
}
else
{
$student_id_src=$student_id;
if(IDCARD_YEAR!='')
{
if(substr($student_id_src,0,IDCARD_LEN)==IDCARD_YEAR)
$student_id_src=substr($student_id_src,IDCARD_LEN);
}
$sql_student="Select staff_id, staff_name, staff_initial, staff_photo, job_category  from staff_profile_tb where staff_id='$student_id_src'  AND (releaving_date='0000-00-00' OR  releaving_date >DATE(NOW())) AND del=1";
$result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
if(mysqli_num_rows($result_student)==1)
{
$rows_student=mysqli_fetch_array($result_student);
$staff_id=$rows_student[0];
$staff_name=$rows_student[1];
$staff_initial=$rows_student[2];
$staff_photo=$rows_student[3];
$designation=$rows_student[4];
$register_no=$staff_id;

$row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  edu_setup_tb WHERE category="Category"  AND id="'.$designation.'" ORDER BY category_order ASC'));
$designation=$row_cat['category_name'];

$ref_student_name=trim(stripslashes($staff_name).' '.stripslashes($staff_initial));
$ref_student_designation=stripslashes($designation);
$due_date= $staff_due_date;

if($staff_id!='' && file_exists("files/staff_idcard/$staff_id.png"))
$ref_student_photo="<img src='files/staff_idcard/$staff_id.png' width='70' height='80' />";

$sql_lib="SELECT * FROM  library_transaction_tb WHERE 	register_no='$student_id'  AND (check_in_date='0000-00-00' OR check_in_date='') AND del=1";
$result_lib=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_lib);
$ref_student_issued=mysqli_num_rows($result_lib);

if($ref_staff_limit>$ref_student_issued)
{
$issue_return_details="<div class='form-group '>
  <div class='col-sm-6 col-sm-offset-2 padding-tb15'>
     <input type='submit' name='Submit' value='Issue' class='btn btn-lg btn-danger' onclick='b_trans.value=1' /><input type='hidden' name='student_id' value='".$register_no."' /></div>
      </div>";
}
else
$issue_return_details='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Issue Limit Exceed....</div>';
$ref_student_issued="Issued: <strong>".($ref_student_issued+0)."</strong>";
}
else
{
  $ref_student_name='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Invalid Student/Staff ID....</div>';
  $profile_found=0;
}
}

if($profile_found==1)
{

  $student_details='<div class="form-group"><div class="col-sm-12">
          <table class="table table-bordered" cellpadding="0" cellspacing="0">
          <tr >
          <td height="30" width="70%"><strong>'.$ref_student_name.'</strong></td>
          <td width="30%" align="center" rowspan="3">'.$ref_student_photo.'</td>
          </tr>
          <tr >
          <td height="30"><strong>'.$ref_student_designation.'</strong></td>
          </tr>
          <tr >
          <td height="30">'.$ref_student_issued.'</td>
          </tr>
          </table>
            </div>
            </div>';

    if($issue_return_details)
    {
    $student_details.="
    <div class='form-group '>
    <label for='check_out_date' class='control-label col-sm-3'>Check out<span class='text-danger'>*</span></label>
    <div class='col-sm-8'><input name='check_out_date' type='text' class='form-control calendar' id='check_out_date' size='10' maxlength='10' value='$current_date' /></div>
    </div>

    <div class='form-group '>
    <label for='due_date' class='control-label col-sm-3'>Due Date<span class='text-danger'>*</span></label>
    <div class='col-sm-8'><input name='due_date' type='text' class='form-control calendar' id='due_date' size='10' maxlength='10' value='$due_date' /></div>
    </div> ".$issue_return_details;
    $ref_transaction_type='Issue';
  }
}
else {
  $student_details='<div class="form-group"><div class="col-sm-12">
         '.$ref_student_name.'
            </div>
            </div>'.$issue_return_details;
}


echo $ref_transaction_type."^^^^^".$student_details;
}


}
?>
