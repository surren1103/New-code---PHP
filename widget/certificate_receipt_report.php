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

  $search_type=$_POST['search_type'];
  $course_details_details='';
  if( $search_type)
  {
  $course_details_details=" AND apply_for='$search_type'   ";
  }


   if($from_date=='' && $to_date=='')
   $from_date=date('d-m-Y');

   if($from_date!='')
  {
   $search_final_label.=' From  '.$from_date.' ';
  $from_date=date('Y-m-d',strtotime($from_date));
  $from_date_details="AND date(application_date)>='$from_date'";

  if($to_date=='')
   $search_final_label.=' to now ';
  }

  if($to_date!='')
  {
  if($from_date=='')
  $search_final_label.=' Up';
   $search_final_label.=' to  '.$to_date.' ';
  $to_date=date('Y-m-d',strtotime($to_date));
  $to_date_details="AND date(application_date)<='$to_date'";
  }



  $final_report_details="<table cellpadding='3' cellspacing='0' class='table'>
  <thead>
  <tr> <th class='label' colspan='11' nowrap style='background:none; border:none;'> </th></tr>
  <tr bgcolor='#CCCCCC'>
  <th nowrap align='center' height='30'  width='10' >#</th>
  <th nowrap align='center' width='80' >Receipt</th>
  <th nowrap align='center' width='80' >Date</th>
  <th nowrap align='center' width='80' >Reg.No.</th>
  <th nowrap align='center' width='150' >Name</th>
  <th nowrap align='center' width='150' >Course</th>
  <th nowrap align='center' width='150' >Apply For</th>
  <th nowrap align='center' width='150' >Reason</th>
  <th nowrap align='center' width='80' >Amount</th>
  </tr> </thead><tbody>";

  $total_amount=0;
  $row_counter=0;
  $sql_date="SELECT application_no, application_date, register_no, apply_for, application_fee, apply_reason  FROM certificate_receipt_tb where del =1   $course_details_details $from_date_details $to_date_details ORDER BY application_no ASC";
  $result_date=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_date);
  while(($row_date=mysqli_fetch_array($result_date))!=false)
  {
  $application_no=$row_date[0];
  $application_date=$row_date[1];
  $register_no=$row_date[2];
  $apply_for=$row_date[3];
  $application_fee=$row_date[4];
  $apply_reason=$row_date[5];

  $student_name='';
  $degree_name='';

  $result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT B.student_name,  B.student_initial, C.degree_name, C.department_name   FROM  student_profile_tb AS B INNER JOIN basic_setup_course_tb AS C ON B.course_id=C.id  where  B.del =1 AND C.del =1  AND B.register_no='$register_no' ");
  if(mysqli_num_rows($result_stu)>0)
  {
  $row_stu=mysqli_fetch_array($result_stu);
  $student_name=$row_stu[0];
  $student_initial=$row_stu[1];
  $degree_name=$row_stu[2];
  $department_name=$row_stu[3];
  $section_name=$row_stu[4];
  if(trim($department_name))$department_name=' - '.$department_name;
  $student_name=trim(stripslashes($student_name." ".$student_initial));
  $degree_name=trim(stripslashes($degree_name.$department_name));
  }



  $apply_reason=str_replace('^^^^^',' - ',$apply_reason);
  $apply_reason=str_replace('^^^',', ',$apply_reason);
  if(substr($apply_reason,0,3)==' - ')
  $apply_reason=substr($apply_reason,3);


  $final_report_details.="
  <tr>
  <td nowrap height='30' valign='top'>".(++$row_counter)."&nbsp;</td>
  <td nowrap valign='top'>".$application_no."&nbsp;</td>
  <td nowrap valign='top'>".date('d-m-Y',strtotime($application_date))."&nbsp;</td>
  <td nowrap valign='top'>".strtoupper(strtolower($register_no))."&nbsp;</td>
  <td nowrap valign='top'>".$student_name."&nbsp;</td>
  <td nowrap valign='top'>".$degree_name."&nbsp;</td>
  <td  valign='top'>".stripslashes($apply_for)."&nbsp;</td>
  <td  valign='top'>".stripslashes($apply_reason)."&nbsp;</td>
  <td nowrap align='right'  valign='top'>".$application_fee."&nbsp;</td>
  </tr>";
  $total_amount+=$application_fee;
  }

  $final_report_details.="
  <tr>
  <td nowrap class='border_left  border_bottom' >&nbsp;</td>
  <td nowrap class=' border_bottom' >&nbsp;</td>
  <td nowrap class=' border_bottom' >&nbsp;</td>
  <td nowrap class=' border_bottom' >&nbsp;</td>
  <td nowrap class=' border_bottom' >&nbsp;</td>
  <td nowrap class=' border_bottom' >&nbsp;</td>
  <td nowrap class=' border_bottom' >&nbsp;</td>
  <td nowrap >Total Amount</td>
  <td nowrap align='right'  ><strong>".$total_amount."</strong>&nbsp;</td>
  </tr>
  </tbody></table>";




  if( $search_final_label)
  {
   $search_final_label=substr( $search_final_label,0,-1);

    $search_final_label1=" ".$search_final_label." ";
    }

///////////////Update Log////////////////
$log_object=array($url_ref,'Generate','Successful',$search_final_label,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);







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
  <link href="css/receipt_new.css" rel="stylesheet" type="text/css" />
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
      ?>
      <section class="panel">
      <header class="panel-heading">
      Filter
      </header>
      <div class="col-sm-12">
      <div class="form">

      <div class="form-group ">
      <label  class="control-label col-sm-3">
      Search By
      </label>
      <div class="col-sm-8">
        <select name="search_type" class="form-control" id="search_type">
        <option value="">--All--</option>
        <?PHP
            $receipt=array("Bonafide","Course", "Conduct", "Attendance", "Fee", "Fine",  "Others");
            foreach($receipt as $val)
            {
            if($search_type_ref==$val)
            echo "<option value='$val' selected>$val</option>";
            else
            echo "<option value='$val' $sel>$val</option>";
            }
         ?>
        </select>
      </div>
      </div>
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
             <?PHP echo  $final_search_result[0]; ?>
             </div>
              <div class="col-sm-2">
                <?PHP
                if($final_report_details){ ?>
                  <button class="btn btn-info" name="Printbtn" type="button" value="print" onclick="callPrintContent('form_details_panel','1','')"> Print</button>
                  <?PHP } ?>
              </div>
          </div>
          </div>
          </section>
          </div></div>
          <?PHP
          if($final_report_details){
          $att_header=array();
          $att_header[0]='Miscellaneous';
          $att_header[1]=$search_final_label;
          callPrintHeader($att_header);
          ?>
          <div class="row"><div class="col-sm-12 student_container2">
          <section class="panel">
          <div class="row col-sm-12">
          <div class="form">
             <div class="form-group ">
            <div class="col-sm-12" id="form_details_panel">
               <?PHP echo $final_report_details ?>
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
