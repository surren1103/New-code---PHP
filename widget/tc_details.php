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
    $s_id=$_POST['s_id'];
    $admission_no=$_POST['admission_no'];
    $admission_date=$_POST['admission_date'];
    $leaving_date=$_POST['leaving_date'];
    $issue_date=$_POST['issue_date'];
    $leaving_reason=$_POST['leaving_reason'];
    $discontinued_year=$_POST['discontinued_year'];
    $cri_status=$_REQUEST['cri_status'];
    $course_ref=$_REQUEST['search_course'];

    $ref_course_temp=explode('___',$course_ref);
    $f_course=$ref_course_temp[0];
    $f_ayear=$ref_course_temp[1];

    for($i=0;$i<sizeof($s_id);$i++){

      $f_s_id=addslashes($s_id[$i]);
      $f_admission_no=addslashes($admission_no[$i]);
      $f_leaving_reason=addslashes($leaving_reason[$i]);
      $f_discontinued_year=addslashes($discontinued_year[$i]);
      $f_cri_status=addslashes($cri_status[$i]);
      $f_admission_date=$f_leaving_date=$f_issue_date='';
      if($admission_date[$i]!='')
      $f_admission_date=date('Y-m-d',strtotime($admission_date[$i]));
      if($leaving_date[$i]!='')
      $f_leaving_date=date('Y-m-d',strtotime($leaving_date[$i]));
      if($issue_date[$i]!='')
      $f_issue_date=date('Y-m-d',strtotime($issue_date[$i]));

      if(strtolower($f_leaving_reason)=='completed')
      $f_discontinued_year='';

    if($f_s_id)
    {
                $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE student_profile_tb SET
                admission_no= "'.$f_admission_no.'",
                admission_date= "'.$f_admission_date.'",
                releaving_date= "'.$f_leaving_date.'",
                tc_issue_date= "'.$f_issue_date.'",
                releaving_info= "'.$f_leaving_reason.'",
                releaving_year= "'.$f_discontinued_year.'",
                cri_status= "'.$f_cri_status.'",
                updated_dt= "'.$a_user_dt.'",
                updated_ip= "'.$a_user_ip.'",
                updated_by= "'.$a_username.'"
                where id = "'.$f_s_id.'" AND course_id = "'.$f_course.'" AND academic_year = "'.$f_ayear.'"');

    }

  }
  if($result)
  {

  ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful',$st_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
  }
  else
  {

   ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Unsuccessful',$st_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Please try again...</div>';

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


$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_array['P.G']=$row_c_academic['pg_academic_year'];
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>

  </head>
  <body>
    <section id="container" class="">
        <!--header start-->
        <?PHP   require('header.php'); ?>
        <!--header end-->
        <!--sidebar start-->
           <?PHP   require('sidebar.php'); ?>
        <!--sidebar end-->
        <!--main content start-->
        <section id="main-content">
            <section class=" wrapper">
           <?PHP   echo $breadcrumb_details ;	?>
                <div class="row">
          <?PHP 
          if($bs_sidebar_details !='')
          echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
          else
          echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
           ?>
           <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>
                    <div class="col-lg-12">
            <section class="panel">
                        <div class="panel-body">


            <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >

<div class="form-group">
<label  class="control-label col-sm-2">
Course
</label>
<div  class="col-sm-3">
  <select name="search_course" id="search_course" class="form-control" onchange="this.form.submit()">
  <option value="">--Select--</option>
  <?PHP
  $search_course_ref=$_REQUEST['search_course'];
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
  $a_year_temp1=explode('-',$academic_year_array[$ref_course_name]);
  $a_year_1=$a_year_temp1[0];
  $final_result_details.='<optgroup label="'.$ref_course_name.' | '.$degree_name.$r_section_name.$department_name.' | '.$full_part_time.'">';
  for($i=$a_year_1;$i>=$year_of_start;$i--)
  {
  $ac_year=$i.'-'.($i+1);
  if($search_course_ref==$c_id.'___'.$ac_year)
  $final_result_details.='<option value="'.$c_id.'___'.$ac_year.'" selected>'.$degree_name.$department_name.' |  '.$ac_year.' </option>';
  else
  $final_result_details.='<option value="'.$c_id.'___'.$ac_year.'">'.$degree_name.$department_name.' |  '.$ac_year.' </option>';
  }
  $final_result_details.='</optgroup>';
  }
  echo $final_result_details;
  ?>
 </select>
</div>
</div>
 <?PHP
  if($search_course_ref){
  $ref_search_course_temp=explode('___',$search_course_ref);
  $search_course=$ref_search_course_temp[0];
  $s_admission_year=$ref_search_course_temp[1];
 ?>
    <div class="form-group ">
                               <div class="col-sm-12">
                                <p class="text-right"> <?PHP
                              $sql_section_region="SELECT id FROM student_profile_tb WHERE del=1 AND course_id='$search_course' AND academic_year='$s_admission_year' ";
                              $total_pages=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region));
                              $limit=50;
                              $start=0;
                              $page=$_REQUEST['page'];
                              $news_link_details='search_course='.$search_course_ref.'&';
                              $pagenation_details=call_pagenation($total_pages,$url,$page,$news_link_details,$limit);
                              if($pagenation_details[1])
                              $start=$pagenation_details[1];

                              if(($start+$limit)>$total_pages)
                              $current_count=$total_pages;
                              else
                              $current_count=($start+$limit);
                              if($total_pages>0)
                              echo 'Showing '.($start+1).' to '.($current_count).' of '.$total_pages.' entries';
                              else
                              echo 'Showing 0 to 0 of 0 entries';
                                              ?>
                              </p>
                            <table class="table table-hover table-bordered" id="sample_1">
                              <thead>
                                <tr>
                                  <th nowrap width="10%">#</th>
                                  <th nowrap width="10%">Roll No </th>
                                  <th nowrap width="35%">Name </th>
                                  <th nowrap width="10%">Admission No.</th>
                                  <th nowrap width="10%">Admission Date</th>
                                  <th nowrap width="10%">Leaving Date</th>
                                  <th nowrap width="10%">Issue Date</th>
                                  <th nowrap width="20%">Reason</th>
                                  <th nowrap width="10%"> </th>
                                </tr>
                              </thead>
                              <tbody>
      <?PHP 
  $sql_section_region="SELECT * FROM student_profile_tb WHERE del=1 AND course_id='$search_course' AND academic_year='$s_admission_year' ORDER BY   student_name ASC, student_initial ASC LIMIT $start , $limit";
  $result_section_region=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region);
  $row_count= mysqli_num_rows($result_section_region);
  if($row_count>0){
  $counter=$start;
  $scount=0;
  while(($row_section=mysqli_fetch_array($result_section_region))!=false)
  {
  $s_id=$row_section['id'];
  $register_no=$row_section['register_no'];
  $u_student_title=$row_section['student_title'];
  $student_name=$row_section['student_name'];
  $student_initial=$row_section['student_initial'];
  $u_admission_no=$row_section['admission_no'];
  $u_admission_date=$row_section['admission_date'];
  $tc_issue_date=$row_section['tc_issue_date'];
  $releaving_date=$row_section['releaving_date'];
  $releaving_info=$row_section['releaving_info'];
  $releaving_year=$row_section['releaving_year'];
  $u_cri_status=$row_section['cri_status'];

  if($u_admission_date  && $u_admission_date!='0000-00-00')
  $u_admission_date=date('d-m-Y',strtotime($u_admission_date));
  else
  $u_admission_date='';

  if($tc_issue_date  && $tc_issue_date!='0000-00-00')
  $tc_issue_date=date('d-m-Y',strtotime($tc_issue_date));
  else
  $tc_issue_date='';

  if($releaving_date  && $releaving_date!='0000-00-00')
  $releaving_date=date('d-m-Y',strtotime($releaving_date));
  else
  $releaving_date='';

  $student_name=trim(addslashes($student_name.' '.$student_initial));
  $releaving_year_style=$c1=$c2='';
  if(strtolower($releaving_info)=="discontinued")
  {
  $c2=' checked ';
  $releaving_year_style='visible';
  }
  else
  {
  $c1=' checked ';
  $releaving_year='';
  $releaving_year_style='hidden';
  }


  $releaving_year_details='<select name="discontinued_year[]"  id="dcyear_'.$scount.'" class="form-control" style="visibility:'.$releaving_year_style.'; width:50px;" >';
  for($y=1;$y<5;$y++)
  {
  if($y==$releaving_year)
  {
  $releaving_year_details.='<option value="'.$y.'" selected="selected">'.$y.'</option>';
  }
  else
  {
  $releaving_year_details.='<option value="'.$y.'">'.$y.'</option>';
  }
  }
  $releaving_year_details.='</select>';

  echo '<tr class="odd gradeX" >
  <td>'.($counter+1).'</td>
  <td>'.$register_no.'
  <input name="s_id[]" type="hidden" value="'.$s_id.'" />
  <input name="cri_status[]" type="hidden" value="1" />
   </td>
  <td>'.($student_name).'</td>
  <td><input name="admission_no[]" class="form-control" type="text" value="'.$u_admission_no.'" /></td>
  <td><input name="admission_date[]" class="form-control calendar" type="text" value="'.$u_admission_date.'" autocomplete="off"/></td>
  <td><input name="leaving_date[]" class="form-control calendar" type="text" value="'.$releaving_date.'" autocomplete="off"/></td>
  <td><input name="issue_date[]" class="form-control calendar" type="text" value="'.$tc_issue_date.'" autocomplete="off"/></td>
  <td nowrap>
  <label><input name="leaving_reason['.$scount.']" type="radio" value="completed" '.$c1.' onclick="document.getElementById(\'dcyear_'.$scount.'\').style.visibility=\'hidden\'"> Comp. </label>
  <label> <input name="leaving_reason['.$scount.']" type="radio" id="leaving_reason" value="discontinued" '.$c2.' onclick="document.getElementById(\'dcyear_'.$scount.'\').style.visibility=\'visible\'"> Disc. </label></td>
  <td>'.$releaving_year_details.'</td>
  </tr>';
  $counter++;
  $scount++;
  }

  }else{
  echo '<tr class="odd gradeX"><td colspan="5">No data available</td> </tr>';
  }
  ?>



                              </tbody>
                            </table>
                          </div>
                          </div>
                          <div class="form-group ">
                        <div class="col-sm-offset-2 col-sm-10 padding-tb15">
                              <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Update">Save</button>
                              <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111) ?>" />
                        </div>  </div>
                 <div class="col-sm-12">
                 <div  class="text-center">
                  <?PHP echo  $pagenation_details[0] ?>
                            </div>
                </div>

                <?PHP } ?>
                </form>
                <?PHP 
              echo $report ?>
              </div>
                    </section>
                    </div>
                  </aside>


                </div>



            </section>
        </section>
        <!--main content end-->
    </section>

  <span id="update_script">  </span> <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker'] ?>
   <script>
   $(document).ready(function() {
    $('.calendar').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
   });

   </script>

  </body>
</html>
