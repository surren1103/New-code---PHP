<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE);
$a_username=$_SESSION['empusername_login'];
require('widget.php');

$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

$academic_date=$_POST['attendance_date'];
if($academic_date=='')
$academic_date=date('d-m-Y');
else
$academic_date=date('d-m-Y',strtotime($academic_date));
$current_date=date('Y-m-d',strtotime($academic_date));
function LibraryBook($current_date)
{
     $attendance_details='<div class="col-sm-12">';
     $dcount=0;

       $department_not_like="";
        $sql_section='SELECT * FROM  book_category_tb WHERE category="Department"  AND del=1 ORDER BY category_order ASC';
       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
       $f_total=0;
       while(($row_section=mysqli_fetch_array($result_section))!=false)
       {
       	  $s_id=$row_section['id'];
       	  $category_name=$row_section['category_name'];
            $department_not_like.=" AND resource_department!='$s_id' AND resource_department NOT LIKE '$s_id%,' AND resource_department NOT LIKE ',%$s_id' AND resource_department NOT LIKE ',%$s_id%,' ";
            $query2=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM  book_tb  where  del =1  AND (resource_department='$s_id'
            OR resource_department LIKE '$s_id%,' OR resource_department LIKE ',%$s_id' OR resource_department LIKE ',%$s_id%,') ") ;
            $total_books_count=mysqli_num_rows($query2);

            if($total_books_count>0){
            $attendance_details.=' <div class="col-sm-2">
                 <section class="panel cinfo" onclick="callbooks(\''.$s_id.'\',\''.$current_date.'\')">
                     <div class="panel-body">
                       <div class="row"> <div class="col-xs-12">
                         <div class="library_count">'.($total_books_count+0).'</div>
                       </div> </div>
                     </div>
                     <footer class="pie-foot lib" style="background:#ff7a00;">
                       <small>'.stripslashes($category_name).'</small>
                     </footer>
                 </section>
             </div> ';
            $dcount++;
            if($dcount%6==0)
            $attendance_details.='</div> <div class="col-sm-12">';
            }


      }
      if($department_not_like){
      $query2=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM  book_tb  where  del =1  $department_not_like ") ;
      $total_books_count=mysqli_num_rows($query2);
      if($total_books_count>0){
      $f_total+=$total_books_count;

      $attendance_details.=' <div class="col-sm-2">
           <section class="panel cinfo" onclick="callbooks(\'Other\',\''.$current_date.'\')">
               <div class="panel-body">
                <div class="row"> <div class="col-xs-12">
                   <div class="library_count">'.($total_books_count+0).'</div>
                </div> </div>
               </div>
               <footer class="pie-foot lib"  style="background:#ff7a00;">
                       <small>Other</small>
               </footer>
           </section>
       </div> ';
      $dcount++;
      if($dcount%6==0)
      $attendance_details.='</div> <div class="col-sm-12">';
      }



     }

         $attendance_details.='</div>';

        return $attendance_details;
}
function staffLibraryAttendance($current_date)
{
  $total_staff_count=0;
  $total_in_count=0;
  $total_out_count=0;
  $last_atime=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT log_timestamp FROM log_tb WHERE log_page='cron_library' AND log_operation='Sync' ORDER BY log_timestamp DESC LIMIT 0,1"));


  $attendance_details='
  <div class="col-sm-4 dashboard-container">
    <section class="panel">
        <div class="revenue-head">
            <span>
                <i class="icon-users"></i>
            </span>
            <h3>Staff  </h3>
        </div>
  <div class="dashboard-panel"><table width="283" cellpadding="0" cellspacing="0" class="table table-bordered staff_attendance">
  <tr class="td_head_color">
    <th width="60%" >Cat.</th>
    <th width="20%" class="text-center att_in_header" height="30" >In</th>
    <th width="20%" class="text-center att_out_header">Out</th>
    </tr>';

    $transaction_details='
    <div class="col-sm-4 dashboard-container"><section class="panel">
        <div class="revenue-head">
            <span>
                <i class="icon-notebook"></i>
            </span>
            <h3>Staff  Book Issue/Return </h3>
        </div>
  <div class="dashboard-panel"><table class="table table-bordered staff_attendance" cellspacing="0" cellpadding="0" width="283">
  <tbody><tr class="td_head_color">
    <th  width="55%">Cat.</th>
    <th class="att_work_header" width="15%">Issued</th>
    <th class="att_in_header" height="30" width="15%">Return</th>
    <th class="att_out_header" width="15%">Due</th>
    </tr>';

    $total_att_array=array();
    $sql_c_academic="Select DISTINCT(B.id),B.category_sname from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1 AND (A.releaving_date > '$current_date' OR A.releaving_date='0000-00-00') AND B.category='Category'  AND B.category_name!='hostel'
    AND B.category_name!='Teaching Basic Science'
    AND B.category_name!='College Support' ORDER BY A.job_category ASC ";
    $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
    while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
    {
      $cid=$row_c_academic[0];
      $category_name=$row_c_academic[1];
      $category_wise_att=array();
      $sql_in=$sql_out=0;
      $ref_inout=array();
    $sql_aresult=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id, B.id FROM staff_profile_tb AS A INNER JOIN library_attendance AS B ON (A.staff_id=B.tktno OR CONCAT('0',A.staff_id)=B.tktno) WHERE A.del=1 AND A.job_category='$cid' AND date(B.p_date)='$current_date' GROUP BY B.id");
    while(($sql_arows=mysqli_fetch_array($sql_aresult))!=false)
    {
      $a_sid=$sql_arows[0];
      $ref_inout[$a_sid]++;
      if($ref_inout[$a_sid]%2==1)
      $sql_in++;
      else
      $sql_out++; 
    }
      //$sql_out=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.id), B.id FROM staff_profile_tb AS A INNER JOIN library_attendance AS B ON (A.staff_id=B.tktno OR CONCAT('0',A.staff_id)=B.tktno) WHERE A.del=1 AND A.job_category='$cid' AND date(B.p_date)='$current_date' AND mod(B.sno,2)=0"))+0;


       

      $sql_issued=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.id), B.id FROM staff_profile_tb AS A INNER JOIN library_transaction_tb AS B ON A.staff_id=B.register_no WHERE A.del=1 AND A.job_category='$cid' AND B.del=1 AND B.check_out_date='$current_date'  "))+0;

      $sql_return=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.id), B.id FROM staff_profile_tb AS A INNER JOIN library_transaction_tb AS B ON A.staff_id=B.register_no WHERE A.del=1 AND A.job_category='$cid' AND B.del=1 AND B.check_in_date='$current_date'  "))+0;

      $sql_due=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.id), B.id FROM staff_profile_tb AS A INNER JOIN library_transaction_tb AS B ON A.staff_id=B.register_no WHERE A.del=1 AND A.job_category='$cid' AND B.del=1 AND B.due_date='$current_date' AND B.check_in_date='0000-00-00' "))+0;



       $total_att_array['in']+=$sql_in;
       $total_att_array['out']+=$sql_out;

       $total_att_array['issued']+=$sql_issued;
       $total_att_array['return']+=$sql_return;
       $total_att_array['due']+=$sql_due;



      $attendance_details.='<tr class="td_bottom_border">
      <td nowrap><p class="class_name" > '.$category_name.' </p></td>
      <td class="att_in_body"><p class="class_name cinfo" onclick="callstaffattendance(\''.$cid.'\',\''.$current_date.'\',\'In\')"><strong>'.($sql_in).'</strong></p></td>
      <td class="att_out_body trans"><p class="class_name cinfo" onclick="callstaffattendance(\''.$cid.'\',\''.$current_date.'\',\'Out\')">'.($sql_out).'</p></td>
      </tr>';

      $transaction_details.='<tr class="td_bottom_border">
      <td nowrap=""><p class="class_name"> '.$category_name.'</p></td>
      <td class="att_work_body"><p class="class_name cinfo" onclick="callstafftrans(\''.$cid.'\',\''.$current_date.'\',\'Issued\')"><strong>'.$sql_issued.'</strong></p></td>
      <td class="att_in_body"><p class="class_name cinfo" onclick="callstafftrans(\''.$cid.'\',\''.$current_date.'\',\'Return\')"><strong>'.$sql_return.'</strong></p></td>
      <td class="att_out_body"><p class="class_name cinfo" onclick="callstafftrans(\''.$cid.'\',\''.$current_date.'\',\'Due\')"><strong>'.$sql_due.'</strong></p></td>
      </tr>';

    }

    $attendance_details.='<tr class="td_bottom_border" bgcolor="#F4F4F4">
    <td nowrap><p class="class_name" > Total </p></td>
    <td class="att_in_header ar"><p class="class_name cinfo" onclick="callstaffattendance(\'\',\''.$current_date.'\',\'In\')"><strong>'.($total_att_array['in']+0).'</strong></p></td>
    <td class="att_out_header ar"><p class="class_name cinfo" onclick="callstaffattendance(\'\',\''.$current_date.'\',\'Out\')"><strong>'.($total_att_array['out']+0).'</strong></p></td>
    </tr>
   </table></div></section> </div>';

   $transaction_details.='<tr class="td_bottom_border" bgcolor="#F4F4F4">
    <td nowrap=""><p class="class_name"> Total </p></td>
    <td class="att_work_header"><p class="class_name cinfo" onclick="callstafftrans(\'\',\''.$current_date.'\',\'Issued\')"><strong>'.($total_att_array['issued']+0).'</strong></p></td>
    <td class="att_in_header ar"><p class="class_name cinfo" onclick="callstafftrans(\'\',\''.$current_date.'\',\'Return\')"><strong>'.($total_att_array['return']+0).'</strong></p></td>
    <td class="att_out_header ar"><p class="class_name cinfo" onclick="callstafftrans(\'\',\''.$current_date.'\',\'Due\')"><strong>'.($total_att_array['due']+0).'</strong></p></td>
    </tr>
   </tbody>
 </table></div></section> </div>';


   $attendance_details1='<div class="col-sm-4 dashboard-container">
      <section class="panel">
      <div class="revenue-head">
          <span>
              <i class="icon-user"></i>
          </span>
          <h3>Staff </h3>
      </div>
      <div class="dashboard-panel no-padding">
      <div class="weather-bg">
          <div class="panel-body">
              <div class="row">
                  <div class="col-xs-6">
                     In
                     <div class="degree cinfo" onclick="callstaffattendance(\'\',\''.$current_date.'\',\'In\')">
                         '.($total_att_array['in']+0).'
                     </div>
                  </div>
                  <div class="col-xs-6 border-left">
                    Out
                     <div class="degree cinfo" onclick="callstaffattendance(\'\',\''.$current_date.'\',\'Out\')">
                         '.($total_att_array['out']+0).'
                     </div>
                  </div>
              </div>
          </div>
      </div>
      <footer class="weather-category">
          <ul>
              <li>
                  <small style="font-size:11px; color:#333; line-height:30px;"> <br> Last sync: '.date('d-m-Y h:i a',strtotime($last_atime[0])).'</small>
              </li>
          </ul>
      </footer>
       </div>
      </section>
   </div>';
$fresult=array($attendance_details1,$attendance_details,$transaction_details);
return $fresult;
}



function studentLibraryAttendance($current_date,$course_name)
{

 $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
 $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
 $row_c_academic=mysqli_fetch_array($result_c_academic);
 $academic_year_ref['U.G']=$row_c_academic['ug_academic_year'];
 $academic_year_ref['P.G']=$row_c_academic['pg_academic_year'];
 $ac_year=$academic_year_ref[$course_name];
 $course_id_str='';
 $sql_section="SELECT * FROM basic_setup_course_tb WHERE  del=1 AND course_name='$course_name' ORDER BY c_order ASC";
 $tyear=0;
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
$c_id=$row_section['id'];
$course_duration=$row_section['course_duration'];
if($course_duration>$tyear)
$tyear=$course_duration;
$course_id_str.=' A.course_id="'.$c_id.'" OR';
}




  $total_staff_count=0;
  $total_in_count=0;
  $total_out_count=0;
  $last_atime=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT log_timestamp FROM log_tb WHERE log_page='cron_library' AND log_operation='Sync' ORDER BY log_timestamp DESC LIMIT 0,1"));


  $attendance_details='
  <div class="col-sm-4 dashboard-container">
    <section class="panel">
        <div class="revenue-head">
            <span>
                <i class="icon-users"></i>
            </span>
            <h3>'.$course_name.' Student </h3>
        </div>
  <div class="dashboard-panel"><table width="283" cellpadding="0" cellspacing="0" class="table table-bordered staff_attendance">
  <tr class="td_head_color">
    <th width="60%" >Class</th>
    <th width="20%" class="text-center att_in_header" height="30" >In</th>
    <th width="20%" class="text-center att_out_header">Out</th>
    </tr>';

    $transaction_details='
    <div class="col-sm-4 dashboard-container"><section class="panel">
        <div class="revenue-head">
            <span>
                <i class="icon-notebook"></i>
            </span>
            <h3>'.$course_name.' Book Issue/Return </h3>
        </div>
  <div class="dashboard-panel"><table class="table table-bordered staff_attendance" cellspacing="0" cellpadding="0" width="283">
  <tbody><tr class="td_head_color">
    <th  width="55%">Year</th>
    <th class="att_work_header" width="15%">Issued</th>
    <th class="att_in_header" height="30" width="15%">Return</th>
    <th class="att_out_header" width="15%">Due</th>
    </tr>';

    $total_att_array=array();
    if($course_id_str){
    $course_id_str=' AND ('.substr($course_id_str,0,-2).') ';
    for($i=1;$i<=$tyear;$i++)
    {
        if($course_name=='U.G' && $i==$tyear)
        {
              $c_year=convertNYear($i,$course_name);
              $f_course_id_str=$course_id_str;
        }
       else
       {
               $c_year=convertNYear($i,$course_name).' Year ';
               $f_course_id_str=$course_id_str." AND A.academic_year='$ac_year' ";
       }


    //  $sql_in=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.id), B.id FROM student_academic_tb AS A INNER JOIN library_attendance AS B ON A.register_no=B.tktno WHERE A.del=1 $f_course_id_str AND A.current_year='$i' AND date(B.p_date)='$current_date'  AND mod(B.sno,2)=1"))+0;

    //  $sql_out=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.id), B.id FROM student_academic_tb AS A INNER JOIN library_attendance AS B ON A.register_no=B.tktno WHERE A.del=1 $f_course_id_str AND A.current_year='$i' AND date(B.p_date)='$current_date'  AND mod(B.sno,2)=0"))+0;
        
        $sql_in=$sql_out=0;
      $ref_inout=array();
    $sql_aresult=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id, B.id FROM student_academic_tb AS A INNER JOIN library_attendance AS B ON A.register_no=B.tktno WHERE A.del=1 $f_course_id_str AND A.current_year='$i' AND date(B.p_date)='$current_date' GROUP BY B.id");
    while(($sql_arows=mysqli_fetch_array($sql_aresult))!=false)
    {
      $a_sid=$sql_arows[0];
      $ref_inout[$a_sid]++;
      if($ref_inout[$a_sid]%2==1)
      $sql_in++;
      else
      $sql_out++; 
    }
    

      $sql_issued=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.id), B.id FROM student_academic_tb AS A INNER JOIN library_transaction_tb AS B ON A.register_no=B.register_no WHERE A.del=1 $f_course_id_str AND A.current_year='$i' AND B.del=1 AND B.check_out_date='$current_date'  "))+0;

      $sql_return=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.id), B.id FROM student_academic_tb AS A INNER JOIN library_transaction_tb AS B ON A.register_no=B.register_no WHERE A.del=1  $f_course_id_str AND A.current_year='$i' AND B.del=1 AND B.check_in_date='$current_date'  "))+0;

      $sql_due=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.id), B.id FROM student_academic_tb AS A INNER JOIN library_transaction_tb AS B ON A.register_no=B.register_no WHERE A.del=1  $f_course_id_str AND A.current_year='$i' AND B.del=1 AND B.due_date='$current_date'  AND B.check_in_date='0000-00-00' "))+0;



      $total_att_array['in']+=$sql_in;
      $total_att_array['out']+=$sql_out;

      $total_att_array['issued']+=$sql_issued;
      $total_att_array['return']+=$sql_return;
      $total_att_array['due']+=$sql_due;





      $attendance_details.='<tr class="td_bottom_border">
      <td nowrap><p class="class_name" > '.$c_year.' </p></td>
      <td class="att_in_body"><p class="class_name cinfo" onclick="callstudentattendance(\''.$course_name.'\',\''.$i.'\',\''.$current_date.'\',\'In\')"><strong>'.($sql_in).'</strong></p></td>
      <td class="att_out_body trans"><p class="class_name cinfo" onclick="callstudentattendance(\''.$course_name.'\',\''.$i.'\',\''.$current_date.'\',\'Out\')">'.($sql_out).'</p></td>
      </tr>';


       $transaction_details.='<tr class="td_bottom_border">
       <td nowrap=""><p class="class_name"> '.$c_year.'</p></td>
       <td class="att_work_body"><p class="class_name cinfo" onclick="callstudenttrans(\''.$course_name.'\',\''.$i.'\',\''.$current_date.'\',\'Issued\')"><strong>'.$sql_issued.'</strong></p></td>
       <td class="att_in_body"><p class="class_name cinfo" onclick="callstudenttrans(\''.$course_name.'\',\''.$i.'\',\''.$current_date.'\',\'Return\')"><strong>'.$sql_return.'</strong></p></td>
       <td class="att_out_body"><p class="class_name cinfo" onclick="callstudenttrans(\''.$course_name.'\',\''.$i.'\',\''.$current_date.'\',\'Due\')"><strong>'.$sql_due.'</strong></p></td>
       </tr>';
    }

    $attendance_details.='<tr class="td_bottom_border" bgcolor="#F4F4F4">
    <td nowrap><p class="class_name" > Total </p></td>
    <td class="att_in_header ar"><p class="class_name cinfo" onclick="callstudentattendance(\''.$course_name.'\',\'\',\''.$current_date.'\',\'In\')"><strong>'.($total_att_array['in']+0).'</strong></p></td>
    <td class="att_out_header ar"><p class="class_name cinfo" onclick="callstudentattendance(\''.$course_name.'\',\'\',\''.$current_date.'\',\'Out\')"><strong>'.($total_att_array['out']+0).'</strong></p></td>
    </tr>
   ';

      $transaction_details.='<tr class="td_bottom_border" bgcolor="#F4F4F4">
       <td nowrap=""><p class="class_name"> Total </p></td>
       <td class="att_work_header"><p class="class_name cinfo" onclick="callstudenttrans(\''.$course_name.'\',\'\',\''.$current_date.'\',\'Issued\')"><strong>'.($total_att_array['issued']+0).'</strong></p></td>
       <td class="att_in_header ar"><p class="class_name cinfo" onclick="callstudenttrans(\''.$course_name.'\',\'\',\''.$current_date.'\',\'Return\')"><strong>'.($total_att_array['return']+0).'</strong></p></td>
       <td class="att_out_header ar"><p class="class_name cinfo" onclick="callstudenttrans(\''.$course_name.'\',\'\',\''.$current_date.'\',\'Due\')"><strong>'.($total_att_array['due']+0).'</strong></p></td>
       </tr> ';
   }
   $attendance_details.='</table></div></section> </div>';
   $transaction_details.='</table></div></section> </div>';
   $attendance_details1='<div class="col-sm-4 dashboard-container">
      <section class="panel">
      <div class="revenue-head">
          <span>
              <i class="icon-user"></i>
          </span>
          <h3>'.$course_name.' Student</h3>
      </div>
      <div class="dashboard-panel no-padding">
      <div class="weather-bg">
          <div class="panel-body">
              <div class="row">
                  <div class="col-xs-6">
                     In
                     <div class="degree cinfo" onclick="callstudentattendance(\''.$course_name.'\',\'\',\''.$current_date.'\',\'In\')">
                         '.($total_att_array['in']+0).'
                     </div>
                  </div>
                  <div class="col-xs-6 border-left">
                    Out
                     <div class="degree cinfo" onclick="callstudentattendance(\''.$course_name.'\',\'\',\''.$current_date.'\',\'Out\')">
                         '.($total_att_array['out']+0).'
                     </div>
                  </div>
              </div>
          </div>
      </div>
      <footer class="weather-category">
          <ul>
              <li>
                  <small style="font-size:11px; color:#333; line-height:30px;"> <br> Last sync: '.date('d-m-Y h:i a',strtotime($last_atime[0])).'</small>
              </li>
          </ul>
      </footer>
       </div>
      </section>
   </div>';
$fresult=array($attendance_details1,$attendance_details,$transaction_details);
return $fresult;
}


function ssAttendance($current_date)
{

 $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
 $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
 $row_c_academic=mysqli_fetch_array($result_c_academic);
 $academic_year_ref['U.G']=$row_c_academic['ug_academic_year'];
 $academic_year_ref['P.G']=$row_c_academic['pg_academic_year'];
 $course_name_array=array('U.G', 'P.G');
 
  $attendance_details='
  <div class="col-sm-4 dashboard-container">
    <section class="panel">
        <div class="revenue-head">
            <span>
                <i class="icon-users"></i>
            </span>
            <h3> Attendance </h3>
        </div>
  <div class="dashboard-panel"><table width="283" cellpadding="0" cellspacing="0" class="table table-bordered staff_attendance">
  <tr class="td_head_color">
    <th width="60%" >Class</th>
    <th width="20%" class="text-center att_in_header" height="25" >In</th>
    <th width="20%" class="text-center att_out_header">Out</th>
    </tr>';
    $total_att_array=array();
     
     
foreach($course_name_array as $course_name){
 $ac_year=$academic_year_ref[$course_name];
 $course_id_str='';
 $sql_section="SELECT * FROM basic_setup_course_tb WHERE  del=1 AND course_name='$course_name' ORDER BY c_order ASC";
 $tyear=0;
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
$c_id=$row_section['id'];
$course_duration=$row_section['course_duration'];
if($course_duration>$tyear)
$tyear=$course_duration;
$course_id_str.=' A.course_id="'.$c_id.'" OR';
}

 

    if($course_id_str){
    $course_id_str=' AND ('.substr($course_id_str,0,-2).') ';
    for($i=1;$i<=$tyear;$i++)
    {
        if($course_name=='U.G' && $i==$tyear)
        {
              $c_year=convertNYear($i,$course_name).' '.$course_name;
              $f_course_id_str=$course_id_str;
        }
       else
       {
               $c_year=convertNYear($i,$course_name).' '.$course_name;
               $f_course_id_str=$course_id_str." AND A.academic_year='$ac_year' ";
       }


    //  $sql_in=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.id), B.id FROM student_academic_tb AS A INNER JOIN library_attendance AS B ON A.register_no=B.tktno WHERE A.del=1 $f_course_id_str AND A.current_year='$i' AND date(B.p_date)='$current_date'  AND mod(B.sno,2)=1"))+0;

    //  $sql_out=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.id), B.id FROM student_academic_tb AS A INNER JOIN library_attendance AS B ON A.register_no=B.tktno WHERE A.del=1 $f_course_id_str AND A.current_year='$i' AND date(B.p_date)='$current_date'  AND mod(B.sno,2)=0"))+0;
        
    $sql_in=$sql_out=0;
    $ref_inout=array();
    $sql_aresult=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id, B.id FROM student_academic_tb AS A INNER JOIN library_attendance AS B ON A.register_no=B.tktno WHERE A.del=1 $f_course_id_str AND A.current_year='$i' AND date(B.p_date)='$current_date' GROUP BY B.id");
    while(($sql_arows=mysqli_fetch_array($sql_aresult))!=false)
    {
    $a_sid=$sql_arows[0];
    $ref_inout[$a_sid]++;
    if($ref_inout[$a_sid]%2==1)
    $sql_in++;
    else
    $sql_out++; 
    }
    
    $total_att_array['in']+=$sql_in;
    $total_att_array['out']+=$sql_out;
    $attendance_details.='<tr class="td_bottom_border">
    <td nowrap><p class="class_name" > '.$c_year.' </p></td>
    <td class="att_in_body"><p class="class_name cinfo" onclick="callstudentattendance(\''.$course_name.'\',\''.$i.'\',\''.$current_date.'\',\'In\')"><strong>'.($sql_in).'</strong></p></td>
    <td class="att_out_body trans"><p class="class_name cinfo" onclick="callstudentattendance(\''.$course_name.'\',\''.$i.'\',\''.$current_date.'\',\'Out\')">'.($sql_out).'</p></td>
    </tr>';
 
    }
 
   }
}

$sql_c_academic="Select DISTINCT(B.id),B.sub_category from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1 AND (A.releaving_date > '$current_date' OR A.releaving_date='0000-00-00') AND B.category='Category'  ORDER BY A.job_category ASC ";
    $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
    $scat_inout=array();
    while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
    {
      $cid=$row_c_academic[0];
      $category_name=$row_c_academic[1];
      $category_wise_att=array();
      $sql_in=$sql_out=0;
      $ref_inout=array();
    $sql_aresult=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id, B.id FROM staff_profile_tb AS A INNER JOIN library_attendance AS B ON (A.staff_id=B.tktno OR CONCAT('0',A.staff_id)=B.tktno) WHERE A.del=1 AND A.job_category='$cid' AND date(B.p_date)='$current_date' GROUP BY B.id");
    while(($sql_arows=mysqli_fetch_array($sql_aresult))!=false)
    {
      $a_sid=$sql_arows[0];
      $ref_inout[$a_sid]++;
      if($ref_inout[$a_sid]%2==1)
      $sql_in++;
      else
      $sql_out++; 
    }
     
       $total_att_array['in']+=$sql_in;
       $total_att_array['out']+=$sql_out;
       
       $scat_inout[$category_name]['in']+=$sql_in;
       $scat_inout[$category_name]['out']+=$sql_out;
 
      
   

    }
    foreach($scat_inout as $cat_name => $io_details)
    {
      $attendance_details.='<tr class="td_bottom_border">
      <td nowrap><p class="class_name" > '.$cat_name.' </p></td>
      <td class="att_in_body"><p class="class_name cinfo" onclick="callstaffattendance(\''.$cat_name.'\',\''.$current_date.'\',\'In\')"><strong>'.($io_details['in']+0).'</strong></p></td>
      <td class="att_out_body trans"><p class="class_name cinfo" onclick="callstaffattendance(\''.$cat_name.'\',\''.$current_date.'\',\'Out\')">'.($io_details['out']+0).'</p></td>
      </tr>';  
    }
    


    

 $attendance_details.='<tr class="td_bottom_border" bgcolor="#F4F4F4">
    <td nowrap><p class="class_name" > Total </p></td>
    <td class="att_in_header ar"><p class="class_name cinfo" onclick="calltotalattendance(\''.$current_date.'\',\'In\')"><strong>'.($total_att_array['in']+0).'</strong></p></td>
    <td class="att_out_header ar"><p class="class_name cinfo" onclick="calltotalattendance(\''.$current_date.'\',\'Out\')"><strong>'.($total_att_array['out']+0).'</strong></p></td>
    </tr>
   ';
   $attendance_details.='</table></div></section> </div>'; 
  
return $attendance_details;

}

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP  echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>
     <style>

     .table td, .table th{ padding:3px 10px 0px 5px !important; border-color:rgba(120, 47, 47, 0.1) !important;}
    .table td p{ margin: 1px 0px  !important; }
   .att_in_header{ background: #DA0000; color:#FFF; text-align:center;}
   .att_in_body{ background: #F80000; color:#FFF; text-align:right; }
   .att_out_header{ background: #FCB322; color:#000; text-align:center;}
   .att_out_body{ background: #F8D347; color:#000; text-align:right; }
   .att_work_header{ background: #EF410A; text-align:right; }
   .att_work_body{ background: #EF5829; text-align:right; }
   .att_in_header.ar, .att_out_header.ar{ text-align:right;}
   .att_in_body.trans{background:rgba(255, 24, 24, 0.9);}
   .att_out_body.trans{background: rgba(248,211,71,0.7); }
   .pie-foot.lib{width:100%; white-space:nowrap; overflow:hidden; text-overflow: ellipsis; }
    .cinfo{cursor:pointer;}
    .dashboard-panel { height:316px; }
     </style>
  </head>

  <body>

  <section id="container" class="">
      <!--header start-->
      <?PHP  require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP  require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
      <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
		   <?PHP   echo $breadcrumb_details ?>
</form>
		      <div class="row">
<?PHP echo   $pageloader ?>
	 <aside class="profile-info container col-lg-12 page_container">

 
<div class="col-sm-12">

<div class="col-sm-4 dashboard-container"><section class="panel">
        <div class="revenue-head">
            <span>
                <i class="icon-notebook"></i>
            </span>
            <h3> Total Summary </h3>
        </div>
  <div class="dashboard-panel"><table class="table table-bordered staff_attendance" cellspacing="0" cellpadding="0" width="283">
  <tbody><tr class="td_head_color">
    <th  width="80%" height="30"> Resources</th>
    <th  width="20%">Total</th> 
    </tr>
    <?PHP
        $sql_section='SELECT * FROM  book_category_tb WHERE category="Resource"  AND del=1 ORDER BY category_order ASC LIMIT 0,6';
		$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section); 
		while(($row_section=mysqli_fetch_array($result_section))!=false)
		{
				$s_id=$row_section['id'];
				$category_name=$row_section['category_name'];  
				$rcount=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM  book_tb  where  del =1  AND resource_type='$s_id'"))+0;
				
                echo '<tr class="td_bottom_border">
                <td nowrap="" height="30"><p class="class_name"> '.stripslashes($category_name).' </p></td>
                <td align="right"><p class="class_name" ><strong>'.$rcount.'</strong></p></td> 
                </tr>';
           
		}
    ?>
       </table></div></section> </div>
       
       
     <div class="col-sm-4 dashboard-container"><section class="panel">
        <div class="revenue-head">
            <span>
                <i class="icon-notebook"></i>
            </span>
            <h3> Issue/Return </h3>
        </div>
  <div class="dashboard-panel"><table class="table table-bordered staff_attendance" cellspacing="0" cellpadding="0" width="283">
  <tbody><tr class="td_head_color">
    <th  width="55%">Days </th>
    <th class="att_work_header" width="15%">I</th>
    <th class="att_in_header" height="30" width="15%">R</th>
    <th class="att_out_header" width="15%">D</th>
    </tr>
    <?PHP
    $this_week_from=$this_week_to='';
    $last_week_from=$last_week_to='';
    $this_month_from=$this_month_to='';
    $last_month_from=$last_month_to='';
    $yesterday=date('Y-m-d',strtotime($current_date." -1 day "));
    
    $this_month_from=date('Y-m',strtotime($current_date)).'-01';
    $this_month_to=$current_date;
    
    $last_month_from=date('Y-m',strtotime($this_month_from.' -1 month')).'-01';
    $last_month_to=date('Y-m-t',strtotime($last_month_from));
    
    if(date('w',strtotime($current_date))=='1')
    {
        $this_week_from=$this_week_to=$current_date;
    }
    else
    {
        $this_week_from=date('Y-m-d',strtotime($current_date." Last Monday "));
        $this_week_to=$current_date;
    }
    $last_week_from=date('Y-m-d',strtotime($this_week_from." -7 day "));
    $last_week_to=date('Y-m-d',strtotime($this_week_from." -1 day "));
    
    $day_list=array(
        "Today" => array( "I" => " AND A.check_out_date = '".$current_date."' ",  "R" => " AND A.check_in_date = '".$current_date."' ",  "D" => " AND A.due_date = '".$current_date."' "), 
        "Yesterday" => array( "I" => " AND A.check_out_date = '".$yesterday."' ",  "R" => " AND A.check_in_date = '".$yesterday."' ",  "D" => " AND A.due_date = '".$yesterday."' "), 
        "This Week" => array( "I" => " AND A.check_out_date >= '".$this_week_from."' AND A.check_out_date <= '".$this_week_to."' ", 
                              "R" => " AND A.check_in_date >= '".$this_week_from."' AND A.check_in_date <= '".$this_week_to."' ", 
                              "D" => " AND A.due_date >= '".$this_week_from."' AND A.due_date <= '".$this_week_to."' " ),
                              
        "Last Week" => array( "I" => " AND A.check_out_date >= '".$last_week_from."' AND A.check_out_date <= '".$last_week_to."' ", 
                              "R" => " AND A.check_in_date >= '".$last_week_from."' AND A.check_in_date <= '".$last_week_to."' ", 
                              "D" => " AND A.due_date >= '".$last_week_from."' AND A.due_date <= '".$last_week_to."' " ), 
                              
        "This Month" => array( "I" => " AND A.check_out_date >= '".$this_month_from."' AND A.check_out_date <= '".$this_month_to."' ", 
                               "R" => " AND A.check_in_date >= '".$this_month_from."' AND A.check_in_date <= '".$this_month_to."' ", 
                               "D" => " AND A.due_date >= '".$this_month_from."' AND A.due_date <= '".$this_month_to."' " ), 
                              
        "Last Month" => array( "I" => " AND A.check_out_date >= '".$last_month_from."' AND A.check_out_date <= '".$last_month_to."' ",  
                               "R" => " AND A.check_in_date >= '".$last_month_from."' AND A.check_in_date <= '".$last_month_to."' ", 
                               "D" => " AND A.due_date >= '".$last_month_from."' AND A.due_date <= '".$last_month_to."' " ), 
                              
        "Total" => array( "I" => "",  
                               "R" => "", 
                               "D" => "" )
        );
        
        foreach($day_list as $c_day => $srch_str)
        { 
            $query2=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM library_transaction_tb AS A INNER JOIN book_tb AS B ON A.book_id=B.accession_no  
            where  A.del =1 ".$srch_str["I"]." AND B.del=1  ") ;
            $total_check_out=mysqli_num_rows($query2);
            $query2=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM library_transaction_tb AS A INNER JOIN book_tb AS B ON A.book_id=B.accession_no  
            where  A.del =1 ".$srch_str["R"]." AND B.del=1  ") ;
            $total_check_in=mysqli_num_rows($query2);
            $query2=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM library_transaction_tb AS A INNER JOIN book_tb AS B ON A.book_id=B.accession_no  
            where  A.del =1 AND A.check_in_date='0000-00-00' ".$srch_str["D"]." AND B.del=1  ") ;
            $total_due_date=mysqli_num_rows($query2);


            echo '<tr class="td_bottom_border">
           <td nowrap="" height="30"><p class="class_name"> '.$c_day.'</p></td>
           <td class="att_work_body" align="right"><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'I\')"><strong>'.$total_check_out.'</strong></p></td>
           <td class="att_in_body" align="right"><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'R\')"><strong>'.$total_check_in.'</strong></p></td>
           <td class="att_out_body" align="right"><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'D\')"><strong>'.$total_due_date.'</strong></p></td>
           </tr>';
        }
    
    ?>
    
     
       </table></div></section> </div>
       
       
       
<?PHP echo ssAttendance($current_date) ?>

 


 




 
   </div>
 
<?PHP echo LibraryBook($current_date); ?>

 </aside></div>
          </section>
      </section>
      <!--main content end-->
  </section>

   <?PHP  echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker']; ?>
<script>
$(document).ready(function() {
 $( "#attendance_date" ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0, endDate:"<?PHP echo date('d-m-Y'); ?>"   });
});



function callstaffattendance(cat,cdate,ctype)
{
     var url="dashboard_lib_report.php?cat="+encodeURIComponent(cat)
     +"&cdate="+encodeURIComponent(cdate)
     +"&ctype="+encodeURIComponent(ctype)
     +"&flag=1";
     var pwin=window.open(url,'Report','scrollbars=1');
     pwin.focus();
}


function callstudentattendance(course,cyear,cdate,ctype)
{
     var url="dashboard_lib_report.php?course="+encodeURIComponent(course)
     +"&cyear="+encodeURIComponent(cyear)
     +"&cdate="+encodeURIComponent(cdate)
     +"&ctype="+encodeURIComponent(ctype)
     +"&flag=2";
     var pwin=window.open(url,'Report','scrollbars=1');
     pwin.focus();
}

function callstafftrans(cat,cdate,ctype)
{
     var url="dashboard_lib_report.php?cat="+encodeURIComponent(cat)+
     +"&cdate="+encodeURIComponent(cdate)
     +"&ctype="+encodeURIComponent(ctype)
     +"&flag=3";
     var pwin=window.open(url,'Report','scrollbars=1');
     pwin.focus();
}

function callstudenttrans(course,cyear,cdate,ctype)
{
     var url="dashboard_lib_report.php?course="+encodeURIComponent(course)
     +"&cyear="+encodeURIComponent(cyear)
     +"&cdate="+encodeURIComponent(cdate)
     +"&ctype="+encodeURIComponent(ctype)
     +"&flag=4";
     var pwin=window.open(url,'Report','scrollbars=1');
     pwin.focus();
}

function calltrans(cat,cdate,ctype)
{
     var url="dashboard_lib_report.php?&cat="+encodeURIComponent(cat)
     +"&cdate="+encodeURIComponent(cdate)
     +"&ctype="+encodeURIComponent(ctype)
     +"&flag=5";
     var pwin=window.open(url,'Report','scrollbars=1');
     pwin.focus();
}
function callbooks(ctype, cdate)
{
     var url="dashboard_lib_report.php?&cdate="+encodeURIComponent(cdate)
     +"&ctype="+encodeURIComponent(ctype)
     +"&flag=6";
     var pwin=window.open(url,'Report','scrollbars=1');
     pwin.focus();
}
function calltotalattendance(cdate, ctype)
{
     var url="dashboard_lib_report.php?&cdate="+encodeURIComponent(cdate)
     +"&ctype="+encodeURIComponent(ctype)
     +"&flag=7";
     var pwin=window.open(url,'Report','scrollbars=1');
     pwin.focus();
}
</script>
  </body>
</html>
