<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$from_date_ref=$to_date_ref='';
if($_SERVER['REQUEST_METHOD']=='POST')
{

    $_SESSION['check_form_submit']=$form_reset;
    $from_date_ref=$_POST['from_date'];
    $to_date_ref=$_POST['to_date'];
    $batch_id_ref=$_POST['batch_id'];

    $bs_post_data =$from_date_ref.' to '.$to_date_ref.' '.$batch_id_ref;
    ///////////////Update Log////////////////
    $log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
    insert_log($log_object);

}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}


if($from_date_ref=='')
$from_date_ref=date('d-m-Y');
if($to_date_ref=='')
$to_date_ref=date('d-m-Y');
if($batch_id_ref=='')
$batch_id_ref=$_REQUEST['b'];


?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>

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


    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" action="term_sheets_status.php" >

      <section class="panel">
       <div class="panel-body">

         <?PHP 
           $dt_str=strtotime($a_user_dt);
           $batch_start=($dt_str+(300-($dt_str%300)));
           $batch_start=date('h:i:s a',$batch_start);

           $search_string="";
           if($from_date_ref)
           $search_string.=" AND  DATE(created_dt)>='".date('Y-m-d',strtotime($from_date_ref))."' ";
           if($to_date_ref)
           $search_string.=" AND  DATE(created_dt)<='".date('Y-m-d',strtotime($to_date_ref))."' ";
           $search_string1='';
           if($batch_id_ref && is_numeric($batch_id_ref))
           $search_string1=" AND batch_id='$batch_id_ref' ";

           $exam_name_array=array();
          $sql_dept="SELECT * FROM  cia_exam_name WHERE del=1  ORDER BY exam_order ASC";
          $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_dept);
          while(($row_dept=mysqli_fetch_array($result_dept))!=false)
          {
          $r_e_name=$row_dept['exam_name'];
          $r_id=$row_dept['id'];
          $r_exam_month=$row_dept['exam_month'];
          $r_e_name=stripslashes($r_e_name).($r_exam_month?" ($r_exam_month)":''); 
          $exam_name_array[$r_id]=$r_e_name;
          }

           $invalid_sheet_list='';
           $invalid_sheet_count=0;
           $sheet_string_array=array();
           $sql_date="SELECT DISTINCT(DATE(created_dt)) FROM cia_omr_log_tb WHERE del=1 ".$search_string.$search_string1." ORDER BY created_dt DESC";
           $result_date=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_date);
           while(($row_date=mysqli_fetch_array($result_date))!=false)
           {
             $sheet_date=$row_date[0];
             $invalid_sheet_list.='<tr><td colspan="9" height="30" bgcolor="#F4F4F4"> '.date('d-m-Y',strtotime($sheet_date)).' </td></tr>';
           $sql_search="SELECT * FROM cia_omr_log_tb WHERE del=1 AND DATE(created_dt)='$sheet_date' $search_string1 ORDER BY created_dt DESC";
           $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
           $invalid_sheet_count+=mysqli_num_rows($result_search);
           while(($row_search=mysqli_fetch_array($result_search))!=false)
           {
             $sheet_id=$row_search['id'];
             $final_file_name=$row_search['upload_sheet'];
             $final_store_sheet=$row_search['store_sheet'];
             $created_dt=$row_search['created_dt'];
             $updated_dt=$row_search['updated_dt'];
             $sheet_status=$row_search['status'];

             $exam_name=$row_search['exam_name'];
             $course_id=$row_search['course_id'];
             $academic_year=$row_search['academic_year'];
             $current_year=$row_search['current_year'];
             $academic_type=$row_search['academic_type'];
             $subject_id=$row_search['subject_id'];
             $schedule_id=$row_search['schedule_id'];
             $mark_type=$row_search['mark_type'];
             $page_no=$row_search['page_no'];
             $foil_sheet_no=$row_search['foil_sheet_no'];
             $cron_c_flag=$row_search['c_flag'];
             $sheet_batch_id=$row_search['batch_id'];

             if($cron_c_flag==1)
             $sheet_status.='<span class="text-danger">In Queue: Process begin at <strong>'.$batch_start.'</strong></span>';



                //////////////////////Get Course Name///////////////////////
               if($sheet_string_array['d'][$course_id]=='' && $course_id)
               {
                 $sql_section='SELECT * FROM basic_setup_course_tb WHERE id="'.$course_id.'"  AND del=1 ';
                 $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                 $row_section=mysqli_fetch_array($result_section);
                 $course_name=$row_section['course_name'];
                 $degree_name=$row_section['degree_name'];
                 $department_name=$row_section['department_name'];

                 $degree_name=stripslashes($degree_name);
                 $department_name=stripslashes($department_name);
                 if(trim($department_name)!='' && trim($department_name)!='-')
                 $department_name=' - '.$department_name;
                 else
                 $department_name='';
                 $sheet_string_array['d'][$course_id]=$degree_name.$department_name;
                 $sheet_string_array['c'][$course_id]=$course_name;
               }
               $f_degree_name='';
              if($course_id)
              {
             $course_name=$sheet_string_array['c'][$course_id];
             $f_degree_name=convertNYear($current_year,$course_name).' - '.$sheet_string_array['d'][$course_id];
              }

             //////////////////////Get Exam Name///////////////////////
             if($sheet_string_array['e'][$exam_name]=='' && $exam_name)
             {
               $sql_exam=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT exam_name, course_name, exam_internal, exam_viva, exam_external, mark_option FROM cia_setup WHERE del=1 AND id="'.$exam_name.'"');
               $row_exam=mysqli_fetch_array($sql_exam);
               $e_name=$row_exam[0];
               $sheet_string_array['e'][$exam_name]=$exam_name_array[$e_name];
             }
             $f_exam_name=$sheet_string_array['e'][$exam_name];

             //////////////////////Get Subject Details//////////////////
             if($sheet_string_array['s'][$subject_id]=='' && $subject_id && $course_id && $academic_year && $current_year)
             {
             $sql_section="SELECT  A.subject_name, A.subject_category FROM basic_subject_marks_tb AS A INNER JOIN basic_setup_subject_tb AS B ON A.rid=B.id WHERE A.del=1  AND A.subject_id='$subject_id' AND B.del=1 AND B.academic_year='$academic_year' AND B.course_id='$course_id' AND B.semester_no='$current_year' AND B.subject_enable=1 ";
             $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
             $row_section=mysqli_fetch_array($result_section);
             $subject_name=$row_section[0];
             $subject_cat=$row_section[1];
             $subject_name=stripslashes($subject_name);

             $row_dept=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  subject_master WHERE del=1 AND id='$subject_cat'"));
             $subject_category=$row_dept['category_name'];


             $sheet_string_array['s'][$subject_id]=$subject_id.' - '.$subject_name.' ('.$subject_category.')';
             $sheet_string_array['scat'][$subject_id]=$subject_category;

             }
             $f_subject_name=$sheet_string_array['s'][$subject_id];

             if($mark_type=='I')
               $mark_type='Internal';
             else if($mark_type=='V')
               $mark_type='Viva';
             else if($mark_type=='E')
               $mark_type=$sheet_string_array['scat'][$subject_id];

              if($sheet_status=='' && $updated_dt!='0000-00-00 00:00:00' )
              {
                $sec_status=strtotime($a_user_dt)-strtotime($updated_dt);
                if($sec_status>90)
                $sheet_status="Qr Code not recognize";
                else
                $sheet_status="Processing";
              }


             $final_file_name=stripslashes($final_file_name);
             $invalid_sheet_list.='<tr>
             <td><a href="term_sheets_status.php?b='.$sheet_batch_id.'"> '.$sheet_batch_id.' </a></td>
             <td>'.$f_degree_name.'</td>
             <td>'.$f_exam_name.'</td>
             <td>'.$f_subject_name.'</td>
             <td>'.$mark_type.'</td>
             <td>'.$page_no.'</td>
             <td>'.$sheet_status.'</td>
             <td><a href="files/omr/'.date('ym',strtotime($created_dt)).'/'.$final_store_sheet.'" target="_blank">'.$final_file_name.'</a> </td>
             <td nowrap>'.date('h:i:s a',strtotime($created_dt)).'</td>
             </tr>';

           }
           }

           $sql_search="SELECT * FROM cia_omr_log_tb WHERE c_flag=1";
           $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
           $sheets_in_queue_count=mysqli_num_rows($result_search);

         ?>


       <div class="form">
         <div class="form-group ">
             <div class="col-sm-6">
              <h4> Sheets in Queue :  <strong><?PHP echo ($sheets_in_queue_count+0); ?></strong></h4>
             </div>
             <div class="col-sm-6 text-right">
               <table>
             <tr><td>Filter</td>
             <td>
               <input name="from_date" type="text" class="form-control calendar" id="from_date"placeholder="From"  value="<?PHP echo $from_date_ref ?>" />
             </td>
             <td>
               <input name="to_date" type="text" class="form-control calendar" id="to_date" placeholder="To" value="<?PHP echo $to_date_ref ?>" />
             </td>
             <td>
               <input name="batch_id" type="text" class="form-control dtime" id="batch_id" placeholder="Batch" value="<?PHP echo $batch_id_ref ?>" />
             </td>
             <td>
               <input type="submit" name="Submit" value="Go"   class="btn btn-info"  />
             </td>
           </tr>
         </table>
           </div>
         </div>


      <div class="form-group ">
      <div class="col-sm-12">
  <?PHP      echo '<p class="text-danger">Showing '.$invalid_sheet_count.' sheet'.($invalid_sheet_count>1?'s':'').'...</p>'; ?>
<?PHP if($invalid_sheet_count>0) { ?>
      <table class="table table-bordered">
        <tr>
        <td width="5%"  bgcolor="#CCCCCC"><strong>Batch</strong></td>
        <td width="10%"  bgcolor="#CCCCCC"><strong>Course</strong></td>
        <td width="10%"  bgcolor="#CCCCCC"><strong>Exam</strong></td>
        <td width="20%"  bgcolor="#CCCCCC"><strong>Subject</strong></td>
        <td width="10%"  bgcolor="#CCCCCC"><strong>Type</strong></td>
        <td width="10%"  bgcolor="#CCCCCC"><strong>Page</strong></td>
        <td width="20%"  bgcolor="#CCCCCC"><strong>Status</strong></td>
        <td width="20%"  bgcolor="#CCCCCC"><strong>Sheet</strong></td>
        <td width="10%" height="35" bgcolor="#CCCCCC"><strong>Time</strong></td>
        </tr>
      <?PHP echo $invalid_sheet_list ?>
    </table><?PHP } ?>
              </div>
            </div>





        </div>
       </div>
       </section>
      </form>
      </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>

  <?PHP echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker']; ?>
  <script>
  setDatepicker("#from_date","#to_date");
  function setDatepicker(frange,trange)
  {

  $( frange ).datepicker( "remove" );
  $( trange ).datepicker( "remove" );

  var frval=$(frange).val();
  var trval=$(trange).val();
  if(trval)
  {
  $(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
  endDate: "'"+trval+"'" });
  }
  else{
    $(frange ).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0  });
  }
  if(frval)
  {
  $(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
  startDate: "'"+frval+"'"  });
  }
  else {
    $( trange ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0   });
  }


  $(frange+", "+trange).change(function(){
  var frval=$(frange).val();
  var trval=$(trange).val();
  if(trval)
  {
  $( frange ).datepicker( "remove" );
  $(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
  endDate: "'"+trval+"'" });
  }
  if(frval)
  {
  $( trange ).datepicker( "remove" );
  $(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
  startDate: "'"+frval+"'"  });
  }
  });

  }
  </script>
  </body>
</html>
</html>
