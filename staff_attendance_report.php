<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
} 
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST'){
  $search_category=$_POST['search_category'];
  $from_date_ref=$_POST['from_date'];
  $to_date_ref=$_POST['to_date'];
 $postdata=addslashes(implode(',',$search_category).' __ '.$from_date_ref.' __ '.$to_date_ref);
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Generate','Successful',$postdata,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
}
else {
$from_date_ref=date('d-m-Y', strtotime('-1 month +1 day'));
$to_date_ref=date('d-m-Y');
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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>
<style>
.att_vtext{
  -webkit-transform-origin: 100% 100%;
  -webkit-transform: rotate(270deg);
  -moz-transform: rotate(270deg);
  -o-transform: rotate(270deg);
  width: 5px;
  height: 7px;
  font-size:10px;
}
.att_report_span table { background: #FFF;  }
</style>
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
    <div class="col-sm-12 student_container2">
      <?PHP
        $search_by_ref=$_POST['search_by'];
        $c1=$c2='';
        if($search_by_ref=='year')
        $c2='checked';
        else
        $c1='checked';
      ?>
      <section class="panel">
      <header class="panel-heading">
      Filter
      </header>
      <div class="panel-body">
<div class="form">
        <div class="form-group ">
        <label  class="control-label col-sm-2">
        Category
        </label>
        <div class="col-sm-3">
          <select name="search_category[]" id="search_category" multiple class="form-control"  required>
          <?PHP


          $sql_student="Select DISTINCT(B.id),B.category_name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1 AND (A.releaving_date > DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.category='Category' ORDER BY B.category_order ASC ";
          $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
          while(($rows_student=mysqli_fetch_array($result_student))!=false)
          {
          $class_course_id=$rows_student[0];
          $class_course_ref=$rows_student[1];
          if(in_array($class_course_id,$search_category??[])==true)
          echo "<option value='".$class_course_id."' selected>".$class_course_ref."</option>";
          else
          echo "<option value='".$class_course_id."' >".$class_course_ref."</option>";
          }

          $c1=$c2='';
          if($report_type=='Overall')
          $c2='checked';
          else
          $c1='checked';

  	   ?>
  	   </select>

        </div>
      </div>


      <div class="form-group ">
        <label  class="control-label col-sm-2"> Date </label>
        <div class="col-sm-2">
          <input name="from_date" type="text" class="form-control calendar" id="from_date"  value="<?PHP echo $from_date_ref ?>" /></div>
        <div class="col-sm-2">
          <input name="to_date" type="text" class="form-control calendar" id="to_date"  value="<?PHP echo $to_date_ref ?>" />  </div>
      </div>

      <div class="form-group ">
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-8">
        <button type="submit" name="Submit" value="Generate" class="btn btn-lg btn-danger">Go</button>
        <?PHP
          if($_POST['Submit']=='Generate' && sizeof($search_category??[])>0   && $from_date_ref && $to_date_ref)
          { ?>
      &nbsp; &nbsp; &nbsp; <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('form_details_panel','','')" />
      <?PHP } ?>
     </div>
      </div>
    </div>
        </div>

</section>
<div id="form_details_panel">

      <?PHP
        if($_POST['Submit']=='Generate' && sizeof($search_category??[])>0   && $from_date_ref && $to_date_ref)
        {
          include_once('staff_attendance.php');
          $search_input_list='';
          for($i=0;$i<sizeof($search_category??[] );$i++)
          {
          $search_category[$i]=trim($search_category[$i]);
          if($search_category[$i]!='')
          $search_input_list.= ' job_category="'.$search_category[$i].'" OR';
          }
          if($search_input_list){
          $search_input_list=substr($search_input_list,0,-2);
          $search_input_list=" AND ( $search_input_list ) ";
          }
          $from_date_ref=date('Y-m-d',strtotime($from_date_ref));
          $to_date_ref=date('Y-m-d',strtotime($to_date_ref));
          $from_date_str=strtotime($from_date_ref);
          $to_date_str=strtotime($to_date_ref);
          $att_from_date=$from_date_str;
          $att_to_date=$to_date_str;

         $department_array=array();
         $designation_array=array();
         $sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
         $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
         while(($row_section=mysqli_fetch_array($result_section))!=false)
         {
         $c_id=$row_section['id'];
         $category_name=$row_section['name'];
         $category_name=stripslashes($category_name);
         $department_array[$c_id]=$category_name;
         }
         $sql_section='SELECT * FROM  staff_desg_master WHERE  del=1 ORDER BY d_order ASC';
         $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
         while(($row_section=mysqli_fetch_array($result_section))!=false)
         {
         $c_id=$row_section['id'];
         $category_name=$row_section['name'];
         $category_name=stripslashes($category_name);
         $designation_array[$c_id]=$category_name;
         }

         $staff_order=getstaffOrder();
         $staff_order_str="";
         if($staff_order)
         $staff_order_str=" ORDER BY FIELD(id, $staff_order)";
          $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>'$from_date_ref') $search_input_list $staff_order_str";
          $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
          $counter=0;
          $attendance_body='<div class="row">';
          while(($row_section=mysqli_fetch_array($result_sub))!=false)
          {
            $s_id=$row_section['id'];
            $staff_id=$row_section['staff_id'];
            $name_title=$row_section['staff_title'];
            $staff_name=$row_section['staff_name'];
            $staff_initial=$row_section['staff_initial'];
            $att_category=$row_section['att_category'];
            if(trim($name_title))
            $name_title.='. ';
            $staff_name=$name_title.trim($staff_name.' '.$staff_initial);
            $late_permission=getLPTime($att_category);

            $department='';
            $designation='';
            $sql_search="SELECT * FROM staff_designation_tb WHERE del=1 AND staff_id='$s_id'  AND is_academic=1 ORDER BY id DESC";
            $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
            if(mysqli_num_rows($result_search)>0)
            {
            $row_search=mysqli_fetch_array($result_search);
            $e_department=$row_search['department'];
            $e_designation=$row_search['designation'];

            $designation=$designation_array[$e_designation];
            $department=$department_array[$e_department];

            }




            $total_att_no_of_days=0;
            $total_att_working_days=0;
            $total_att_present=0;
            $total_att_absent=0;
            $total_att_permission=0;
            $total_att_late=0;
            $total_authorised_leave=array();
              $att_current_date=date('Y-m-d',$att_from_date);
              for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
              {
                $att_current_date=date('Y-m-d',$m);
                $attendance_status=getAttendance($s_id,$staff_id,$att_current_date,$late_permission);
                $total_att_no_of_days++;
                $total_att_working_days+=$attendance_status['total'];
                $mauth_leave=0;
                $eauth_leave=0;
                $eauth_permission=0;
                $req_sql=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT r_session FROM att_leave_request_more WHERE del=1 AND req_date='$att_current_date' AND staff_id='$s_id' AND status=1");
                while(($row_l=mysqli_fetch_array($req_sql))!=false)
                {
                    $auth_ses=$row_l['r_session'];
                    if($auth_ses=='fullday')
                    {
                      $attendance_status['m']='a';
                      $attendance_status['e']='a';
                      $mauth_leave=$eauth_leave=1;
                    }
                    else if($auth_ses=='forenoon')
                    {
                      $attendance_status['m']='a';
                      $mauth_leave=1;
                    }
                    else if($auth_ses=='afternoon')
                    {
                      $attendance_status['e']='a';
                      $eauth_leave=1;
                    }
                }
                $req_sql=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.leave_stype, B.r_session, B.m_att, B.e_att FROM att_defaulter AS A INNER JOIN att_defaulter_more AS B ON A.id=B.request_id WHERE A.del=1 AND B.del=1 AND B.req_date='$att_current_date' AND B.staff_id='$s_id' AND B.status=1");
                while(($row_l=mysqli_fetch_array($req_sql))!=false)
                {
                    $auth_styp=$row_l[0];
                    $auth_ses=$row_l[1];
                    $auth_m_att=$row_l[2];
                    $auth_e_att=$row_l[3];
                    if($auth_m_att=='p')
                    {
                        $attendance_status['m']='p';
                    }
                    else if($auth_m_att=='la')
                    {
                        $attendance_status['m']='la';
                    }
                    else if($auth_m_att=='pe')
                    {
                        $attendance_status['m']='pe';
                        $total_authorised_leave[$auth_styp]++;
                        $mauth_permission=1;
                    }
                    else if($auth_m_att=='LOP' || $auth_m_att=='CL' || $auth_m_att=='EL' || $auth_m_att=='OD') {
                      if($auth_ses=='fullday')
                      $mauth_leave=$eauth_leave=1;
                      else if($auth_ses=='forenoon')
                      $mauth_leave=1;
                      else if($auth_ses=='afternoon')
                      $eauth_leave=1;
                      $attendance_status['m']='a';
                    }

                    if($auth_e_att=='p')
                    {
                        $attendance_status['e']='p';
                    }
                    else if($auth_e_att=='la')
                    {
                        $attendance_status['e']='la';
                    }
                    else if($auth_e_att=='pe')
                    {
                        $attendance_status['e']='pe';
                        if($auth_styp=='Persional')
                        $atyp='persional';
                        else
                        $atyp='official';
                        $total_authorised_leave['per'][$atyp]++;
                        $eauth_permission=1;
                    }
                    else if($auth_e_att=='LOP' || $auth_e_att=='CL' || $auth_e_att=='EL' || $auth_e_att=='OD') {
                      if($auth_ses=='fullday')
                      $mauth_leave=$eauth_leave=1;
                      else if($auth_ses=='forenoon')
                      $mauth_leave=1;
                      else if($auth_ses=='afternoon')
                      $eauth_leave=1;
                      $attendance_status['e']='a';
                    }
                }

                if($attendance_status['m']=='pe' && $mauth_permission==0)
                $total_authorised_leave['per']['unauth']++;
                if($attendance_status['e']=='pe' && $eauth_permission==0)
                $total_authorised_leave['per']['unauth']++;
                if($attendance_status['m']=='a' && $aauth_leave==0)
                $total_authorised_leave['unauth']['m']++;
                if($attendance_status['e']=='a' && $eauth_leave==0)
                $total_authorised_leave['unauth']['e']++;

                if($attendance_status['m']=='p') $total_att_present+=0.5;
                if($attendance_status['e']=='p') $total_att_present+=0.5;
                if($attendance_status['m']=='a') $total_att_absent+=0.5;
                if($attendance_status['e']=='a') $total_att_absent+=0.5;
                if($attendance_status['m']=='la'){ $total_att_late++; $total_att_present+=0.5;}
                if($attendance_status['e']=='la'){ $total_att_late++; $total_att_present+=0.5;}
                if($attendance_status['m']=='pe'){ $total_att_permission++; $total_att_present+=0.5;}
                if($attendance_status['e']=='pe'){ $total_att_permission++; $total_att_present+=0.5;}

              }

            $row_l=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT sum(cl_days), sum(el_days), sum(od_days), sum(lop_days) FROM att_leave_request_more WHERE del=1 AND req_date>='$from_date_ref' AND req_date<='$to_date_ref' AND staff_id='$s_id' AND status=1"));
            $total_authorised_leave['cl']+=$row_l[0];
            $total_authorised_leave['el']+=$row_l[1];
            $total_authorised_leave['od']+=$row_l[2];
            $total_authorised_leave['lop']+=$row_l[3];

            $row_l=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT sum(cl_days), sum(el_days), sum(od_days), sum(lop_days) FROM att_defaulter_more WHERE del=1 AND req_date>='$from_date_ref' AND req_date<='$to_date_ref' AND staff_id='$s_id' AND status=1"));
            $total_authorised_leave['cl']+=$row_l[0];
            $total_authorised_leave['el']+=$row_l[1];
            $total_authorised_leave['od']+=$row_l[2];
            $total_authorised_leave['lop']+=$row_l[3];


            $row_l=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT count(id)  FROM att_permission_request WHERE del=1 AND date(from_date)>='$from_date_ref' AND date(from_date)<='$to_date_ref' AND staff_id='$s_id' AND status=1 AND p_type='personal'"));
            $total_authorised_leave['per']['persional']+=$row_l[0];


            $row_l=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT count(id)  FROM att_permission_request WHERE del=1 AND date(from_date)>='$from_date_ref' AND date(from_date)<='$to_date_ref' AND staff_id='$s_id' AND status=1 AND p_type='official'"));
            $total_authorised_leave['per']['official']+=$row_l[0];

            $attendance_body.='
            <div class="col-sm-3">
            <section class="panel ">
            <div class="panel-body">
            <table >
            <tr><td><h4>'.$staff_id.'</h4>
            <p><strong>'.$staff_name.'</strong></br>
            '.$designation.'<br>'.$department.'</p></td>
            </tr>
            </table>';


            $attendance_body.='
            <table class="table table-bordered">
            <tr><td>Working Days</td><td>'.$total_att_working_days.'</td></tr>
            <tr><td>Present</td><td>'.$total_att_present.'</td></tr>

            <tr><td colspan="2"><strong>Absent</strong></td> </tr>
            <tr><td>CL</td><td>'.$total_authorised_leave['cl'].'</td></tr>
            <tr><td>EL</td><td>'.$total_authorised_leave['el'].'</td></tr>
            <tr><td>LOP</td><td>'.$total_authorised_leave['lop'].'</td></tr>
            <tr><td>Unauthorized</td><td>F: '.$total_authorised_leave['unauth']['m'].', A: '.$total_authorised_leave['unauth']['e'].'</td></tr>

            <tr><td colspan="2"><strong>Permission</strong></td></tr>
            <tr><td>Personal</td><td>'.($total_authorised_leave['per']['persional']+0).'</td></tr>
            <tr><td>Official</td><td>'.($total_authorised_leave['per']['official']+0).'</td></tr>
            <tr><td>Unauthorized</td><td>'.($total_att_permission['per']['unauth']+0).'</td></tr>
            <tr><td>OD</td><td>'.$total_authorised_leave['od'].'</td></tr>
            <tr><td>Late</td><td>'.$total_att_late.'</td></tr>

            </table> </div></section> </div>';
            $counter++;

            if($counter%4==0)
            $attendance_body.='</div><div class="row">';


          }
          echo $attendance_body.'</div>';
        }



      ?>

          </div>
    </div>


    </form>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span>
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'].$basic_js_details_array['date_picker']; ?>
   <script>

   $(function(){
     $('#search_category').change(function(){}).multipleSelect({ });
     setDatepicker("#from_date","#to_date");
   });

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
startDate: "'"+frval+"'"  , endDate: "<?PHP echo date('d-m-Y') ?>" });
}
else {
  $( trange ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0 , endDate: "<?PHP echo date('d-m-Y') ?>"   });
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
startDate: "'"+frval+"'" , endDate: "<?PHP echo date('d-m-Y') ?>"  });
}
});

}

   </script>
  </body>
</html>
