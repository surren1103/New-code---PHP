<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{

  if($_POST['Submit']=='Search')
  {



     $from_date=$_POST['from_date'];
     $to_date=$_POST['to_date'];
     $photo_enable=$_POST['photo_enable'];
     $staff_enable=$_POST['staff_enable'];
     $student_enable=$_POST['student_enable'];
     $m_absent=$_POST['m_absent'];
     $e_absent=$_POST['e_absent'];

     if($from_date!='')
    {
     $search_final_label.=' from <strong>'.$from_date.'</strong>,';
    $from_date=date('Y-m-d',strtotime($from_date));
    $from_date_details="AND date(entry_date_time)>='$from_date'";

    if($to_date=='')
     $search_final_label.=' to now ';
    }

    if($to_date!='')
    {
    if($from_date=='')
    $search_final_label.=' up';
     $search_final_label.=' to <strong>'.$to_date.'</strong>,';
    $to_date=date('Y-m-d',strtotime($to_date));
    $to_date_details="AND date(entry_date_time)<='$to_date'";
    }

    $sql_c_academic='SELECT * FROM  basic_setup_library_tb WHERE id=1';
    $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
    $row_c_academic=mysqli_fetch_array($result_c_academic);
    $live_attendance_enable=$row_c_academic['live_attendance'];
    $live_att_photo_enable=$row_c_academic['live_att_photo'];


    $s_no=0;
    $morning_in_counter=0;
    $evening_in_counter=0;
    $morning_out_counter=0;
    $evening_out_counter=0;
    $job_cate_list='';
    if($staff_enable==1 && $student_enable==1)
    {
    $job_cate_list="";
    }
    else if($staff_enable==1)
    {
    $job_cate_list=" AND s_id LIKE 'IC%' ";
    $job_cate_list_label=" Staff";
    }
    else if($student_enable==1)
    {
    $job_cate_list=" AND  s_id NOT LIKE 'IC%' ";
    $job_cate_list_label=" Student";
    }

    $sql_date1="SELECT DISTINCT(DATE(entry_date_time)) FROM library_image_att_tb  where  del =1  $from_date_details  $to_date_details $job_cate_list AND entry_in_out='In' ORDER BY entry_date_time ASC";
    //echo $sql_date;
    $result_date1=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_date1);
    while(($row_date1=mysqli_fetch_array($result_date1))!=false)
    {
    $u_date=$row_date1[0];

    $colspan+=5;

    	if($live_att_photo_enable==1 && $photo_enable==1)
    	{
    	$colspan+=2;
    	}
    if($photo_enable==1)
    {
           $colspan+=1;
    }
     $student_academic_fee_details.= '
     <tr >
     <td   align="left" height="30" class="border_left border_bottom border_right" colspan="'.$colspan.'"><p class="pri_heading cursor_pointer"><strong>'.date('d-m-Y',strtotime($u_date)).'</strong></p></td></tr>';

    $sql_date="SELECT * FROM library_image_att_tb  where  del =1 AND  date(entry_date_time)='$u_date'  $job_cate_list AND entry_in_out='In' ORDER BY entry_date_time ASC";
    //echo $sql_date;
    $result_date=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_date);
    while(($row_date=mysqli_fetch_array($result_date))!=false)
    {
    $ref_s_id=$row_date['s_id'];
    $ref_m_staff_image=$row_date['staff_image'];
    $ref_entry_date_time=$row_date['entry_date_time'];
    $ref_entry_in_out=$row_date['entry_in_out'];
    $morning_in_counter++;

    $ref_entry_date_time_1=date('Y-m-d',strtotime($ref_entry_date_time));
    $ref_m_entry_in_out=date('h:i a',strtotime($ref_entry_date_time));

    $sql_date_1="SELECT * FROM library_image_att_tb  where  del =1 AND entry_in_out='Out' AND s_id='$ref_s_id' AND DATE(entry_date_time)='$ref_entry_date_time_1' AND entry_date_time>='$ref_entry_date_time' ORDER BY entry_date_time ASC";
    $result_date_1=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_date_1);
    if(mysqli_num_rows($result_date_1)>0)
    {
    $row_date_1=mysqli_fetch_array($result_date_1);
    $ref_out_entry_date_time1=$row_date_1['entry_date_time'];
    $ref_e_entry_in_out=date('h:i a',strtotime($ref_out_entry_date_time1));
    $ref_e_staff_image=$row_date_1['staff_image'];
    $morning_out_counter++;
    }
    else
    {
    $ref_e_entry_in_out='-';
    $ref_e_staff_image='';
    }
    $s_photo_link='';
    $staff_name='';
    $designation='';
    $sql_search="SELECT * FROM staff_profile_tb WHERE del=1 AND  staff_id='$ref_s_id' AND  (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW()))  ORDER BY created_dt DESC";
    $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
    if(mysqli_num_rows($result_search)>0)
    {
    $row_search=mysqli_fetch_array($result_search);
    $st_id=$row_search['id'];
    $staff_id_ref=$row_search['staff_id'];
    $staff_photo_ref=$row_search['staff_photo'];
    $staff_name=$row_search['staff_name'];
    $staff_initial=$row_search['staff_initial'];
    $job_category=$row_search['job_category'];
    $designation=$row_search['designation'];
    $staff_name=trim(stripslashes($staff_name).' '.stripslashes($staff_initial));

    $s_photo_link='';
    /*if($s_photo!='')
    {
    $s_path="files/staff_idcard/".$staff_photo_ref;
    if(file_exists($s_path))
    {
    $s_photo_link='<img src="'.$s_path.'" width="80" height="60"/>';
    }
    }*/
    if($s_photo_link=='')
    {
    $virtual_path="files/staff_idcard/".$staff_id_ref.".png";
    if(file_exists($virtual_path))
    {
    $s_photo_link='<img src="'.$virtual_path.'" width="80" height="60" />';
    }
    }

    }
    else
    {
    $sql_sub="SELECT * FROM student_profile_tb WHERE del=1 AND  register_no='$ref_s_id'";
    $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
    if(mysqli_num_rows($result_search)>0)
    {
    $row_search=mysqli_fetch_array($result_search);
    $staff_id_ref=$row_search['register_no'];
    $staff_name=$row_search['student_name'];
    $staff_initial=$row_search['student_initial'];
    $academic_year=$row_search['academic_year'];
    $course_id=$row_search['course_id'];
    $student_photo_ref=$row_search['student_photo'];
    $staff_name=trim(stripslashes($staff_name).' '.stripslashes($staff_initial));


    $s_photo_link='';
    $file_path_1="files/student_idcard/".$staff_id_ref.".png";
    if(file_exists($file_path_1))
    {
    $s_photo_link='<img src="files/student_idcard/'.$staff_id_ref.'.png"  width="80" height="60"/>';
    }





    $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND id="'.$course_id.'"';
    $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
    $row_section=mysqli_fetch_array($result_section);
    $degree_name=$row_section['degree_name'];
    $department_name=$row_section['department_name'];
    $degree_name=stripslashes($degree_name);
    $department_name=stripslashes($department_name);
    if(trim($department_name)!='' && trim($department_name)!='-')
    $department_name=' '.$department_name;
    else
    $department_name='';

    $designation=$academic_year.' | '.$degree_name.$department_name;

    }

    }

    //onClick="call_staff_attendance(\''.$ref_s_id.'\',\''.$from_date.'\',\''.$to_date.'\')"

     $student_academic_fee_details.= '
     <tr >
     <td  valign="top"  >'.($s_no+1).'</td>
     <td valign="top" nowrap >'.$staff_name.' / '.$ref_s_id.'<br>'.$designation.'</td>
     <td align="center" valign="top" nowrap >'.$ref_m_entry_in_out.'</td>
     <td align="center" valign="top" nowrap >'.$ref_e_entry_in_out.'</td>';
    	if($live_att_photo_enable==1 && $photo_enable==1)
    	{
    	 if($ref_m_staff_image!='')
           $student_academic_fee_details.=' <td valign="top" ><img src="files/library_att/'.$ref_m_staff_image.'" width="80" height="60"/></td>';
    	   else
    	   $student_academic_fee_details.=' <td valign="top"  >-</td>';
    	   if($ref_e_staff_image!='')
           $student_academic_fee_details.=' <td valign="top" ><img src="files/library_att/'.$ref_e_staff_image.'" width="80" height="60"/></td>';
    	   else
    	   $student_academic_fee_details.=' <td valign="top" >-</td>';



    	}
    if($photo_enable==1)
    {
            $student_academic_fee_details.=' <td valign="top"  >'.$s_photo_link.'&nbsp;</td>';
    }
    	$student_academic_fee_details.='<td align="center" valign="top" nowrap>&nbsp;</td></tr>';
    $s_no++;


    }
    }
    if($student_academic_fee_details)
    {
    if($live_att_photo_enable==1 && $photo_enable==1)
    {
     	$staff_attendance_details='
    		 <table cellspacing="0" border="0"  class="table table-bordered" width="90%" >
    		 <thead>
    		 </tr>
    	<tr >
          <th  valign="top" nowrap="nowrap" colspan="6" height="30" class="noborder nobg">&nbsp;</th>

        </tr>
    <tr bgcolor="#F0F0F0">
    <th width="25" valign="top" align="left"  rowspan="2"><strong>S.No.</strong></th>
    <th width="140" valign="top" align="left"   rowspan="2"><strong>Staff Name</strong></th>
    <th width="140" valign="top" align="center"  class="noborder"  colspan="2"><strong>Time</strong></th>
    <th width="70" valign="top" align="left"   rowspan="2"><strong> IN ('.$morning_in_counter.')</strong></th>
    <th width="70" valign="top" align="left"  rowspan="2" ><strong> OUT ('.$morning_out_counter.')</strong></th>
    <th  width="100" valign="top" align="left"  rowspan="2"  ><strong>Image</strong></th>
    <th valign="top" align="left"  rowspan="2" ><strong>Comments</strong></th> </tr>

    <tr bgcolor="#F0F0F0" class="td_bottom_border" >
          <th width="70" valign="top" nowrap="nowrap"><strong>IN</strong></th>
          <th width="70" valign="top" nowrap="nowrap"><strong>OUT</strong></th>
        </tr>
    	</thead>'.$student_academic_fee_details.'</table>';
    }
    else if($photo_enable==1)
    {

    $staff_attendance_details='
    		 <table cellpadding="0" cellspacing="0" border="0" width="100%"   class="table table-bordered">
    		 <thead>
    		 </tr>
    	<tr >
          <th  valign="top" nowrap="nowrap" colspan="4" height="30" class="noborder nobg">&nbsp;</th>

        </tr>
    <tr bgcolor="#F0F0F0">
    <th width="25" valign="top" align="left"  rowspan="2"><strong>S.No.</strong></th>
    <th width="140" valign="top" align="left"   rowspan="2"><strong>Staff Name</strong></th>
    <th width="140" valign="top" align="center"  class="noborder" colspan="2"><strong>Time</strong></th>
    <th  width="100" valign="top" align="left"  rowspan="2"  ><strong>Image</strong></th>
    <th valign="top" align="left"  rowspan="2" ><strong>Comments</strong></th>
     </tr>

    <tr bgcolor="#F0F0F0"  >
          <th width="70" valign="top" nowrap="nowrap"><strong>IN ('.$morning_in_counter.')</strong></th>
          <th width="70" valign="top" nowrap="nowrap"><strong>Out ('.$morning_out_counter.')</strong></th>
        </tr>
    	</thead>'.$student_academic_fee_details.'</table>';
    }
    else
    {

    $staff_attendance_details='
    		 <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
    		 <thead>
    		 </tr>
    	<tr >
          <th  valign="top" nowrap="nowrap" colspan="4" height="30" class="noborder nobg">&nbsp;</th>

        </tr>
    <tr bgcolor="#F0F0F0">
    <th width="25" valign="top" align="left"  rowspan="2"><strong>S.No.</strong></th>
    <th width="140" valign="top" align="left"   rowspan="2"><strong>Staff Name</strong></th>
    <th width="140" valign="top" align="center" class="noborder"  colspan="2"><strong>Time</strong></th>
    <th valign="top" align="left"  rowspan="2"  ><strong>Comments</strong></th>
     </tr>

    <tr bgcolor="#F0F0F0"  >
          <th width="70" valign="top" nowrap="nowrap"><strong>IN ('.$morning_in_counter.')</strong></th>
          <th width="70" valign="top" nowrap="nowrap"><strong>Out ('.$morning_out_counter.')</strong></th>
        </tr>
    	</thead>'.$student_academic_fee_details.'</table>';
    }

    }







    $hidden_from_date=$_POST['from_date'];
    $hidden_to_date=$_POST['to_date'];


    $search_final_label_ref='';
    if( $search_final_label)
    {
     $search_final_label=substr( $search_final_label,0,-1);
     $search_final_label_ref=$search_final_label;

      $search_final_label=" for ".$search_final_label." ";
      }

    	$search_final_label="<p class='text-danger'>Search results $search_final_label: ".$s_no." found...</p>"	;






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
    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >



    <div class="col-sm-3">
      <?PHP
        $search_type_ref=$_POST['search_type'];
        $from_date_ref=$_POST['from_date'];
        $to_date_ref=$_POST['to_date'];
        if($_SERVER['REQUEST_METHOD']!="POST")
        $from_date_ref=date('d-m-Y');

        if($_SERVER['REQUEST_METHOD']=="POST")
        {
      $staff_enable=$_POST['staff_enable'];
      $student_enable=$_POST['student_enable'];
      $photo_enable=$_POST['photo_enable'];
      if($photo_enable==1)
      $check=' checked="checked" ';
      else
      $check='';

      if($staff_enable==1)
      $check_1=' checked="checked" ';
      else
      $check_1='';

      if($student_enable==1)
      $check_2=' checked="checked" ';
      else
      $check_2='';




      }
      else
      {
       $check=' checked="checked" ';
         $check_1=' checked="checked" ';
         $check_2=' checked="checked" ';
       $check_3='';
       $check_4='';
      }

      ?>
      <section class="panel">
      <header class="panel-heading">
      Filter
      </header>
      <div class="col-sm-12">
      <div class="form">


      <div class="form-group ">
      <label  class="control-label col-sm-3">
      From
      </label>
      <div class="col-sm-8">
        <input name="from_date" type="text" class="form-control calendar" id="from_date"  value="<?PHP echo $from_date_ref ?>" />
      </div>
      </div>
      <div class="form-group ">
      <label  class="control-label col-sm-3">
      To
      </label>
      <div class="col-sm-8">
        <input name="to_date" type="text" class="form-control calendar" id="to_date"  value="<?PHP echo $to_date_ref ?>" />
      </div>
      </div>

      <div class="form-group ">
      <label for="photo_enable"  class="control-label col-sm-3"> Photo </label>
      <div class="col-sm-8"><label>	<input type="checkbox" name="photo_enable" id="photo_enable" value="1" <?PHP echo $check ?> /> Yes </label>
      </div>
      </div>

      <div class="form-group ">
      <label for="staff_enable"  class="control-label col-sm-3"> Staff </label>
      <div class="col-sm-8"><label>	<input name="staff_enable" type="checkbox" id="staff_enable" value="1" <?PHP echo $check_1 ?> /> Yes </label>
      </div>
      </div>

      <div class="form-group ">
      <label for="student_enable"  class="control-label col-sm-3"> Student </label>
      <div class="col-sm-8"><label>	<input name="student_enable" type="checkbox" id="student_enable" value="1" <?PHP echo $check_2 ?> /> Yes </label>
      </div>
      </div>

      <div class="form-group ">
        <label  class="control-label col-sm-3">
        </label>
        <div class="col-sm-8"> <input type="submit" name="Submit" value="Search"   class="btn btn-danger"  />
        </div>
      </div>
      <div class="form-group" id="sResult_pane">

      </div>

      </div>
      </div>
      </section>
    </div>


      <div class="col-sm-9" >
        <div class="row"><div class="col-sm-12 student_container2">
        <section class="panel">
        <div class="row col-sm-12 padding-tb15">
          <div class="form">
             <div class="col-sm-8" id="report_panel">
             <?PHP echo  $search_final_label; ?>
             </div>
              <div class="col-sm-2">
                <?PHP
                if($staff_attendance_details){ ?>
                  <button class="btn btn-info" name="Printbtn" type="button" value="print" onclick="callPrintContent('form_details_panel','1','')"> Print</button>
                  <?PHP } ?>
              </div>
          </div>
          </div>
          </section>
          </div></div>
          <?PHP
          if($staff_attendance_details){
               $att_header=array();
               $att_header[0]='Attendance Report';
               $att_header[1]=$search_final_label_ref;
               callPrintHeader($att_header);
 
          ?>
          <div class="row"><div class="col-sm-12 student_container2">
          <section class="panel">
          <div class="row col-sm-12">
          <div class="form">
             <div class="form-group ">
            <div class="col-sm-12" id="form_details_panel">
               <?PHP echo $staff_attendance_details ?>
            </div>
            </div>
                </div>
          </div>
          </section>
          </div></div>
          <?PHP } ?>
        </div>


  </form>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span> <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'] ?>
      <script src="certificate_receipt.js" type="text/javascript"></script>
   <script>
   setDatepicker("#from_date","#to_date");
   $( "#a_date" ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0   });
   <?PHP
   if($print_content){ echo "$(document).ready(function() {printReceipt() });"; } ?>
   </script>

  </body>
</html>
