<?PHP
session_start();
if(!$_SESSION['myusername_login']){
header("location:logout");
}$a_username=$_SESSION['myusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);//////////////Log////////////
include_once('config.php');
include_once('log.php');
include_once('menu_widget.php');
date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_dt=date("Y-m-d H:i:s");
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
$menu_details=menu_widget("stu_schedule.php");
$st_id=$_SESSION['current_staffid'];
$session_id=$_SESSION['current_session'];
?>
<!DOCTYPE html>
<html lang="en" oncontextmenu="return false;">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?PHP echo $menu_details[0] ?></title>
<?PHP echo $menu_details[1] ?>
<link rel="stylesheet" type="text/css" href="assets/bootstrap-datepicker/css/datepicker.css" media="screen"/>
<script type="text/javascript" src="assets/bootstrap-datepicker/js/bootstrap-datepicker.js"></script>


<link rel="stylesheet" type="text/css" href="assets/datetimepicker/datetimepicker.min.css" media="screen"/>
<script type="text/javascript" src="assets/datetimepicker/datetimepicker.min.js"></script>

<link rel="stylesheet" type="text/css" href="css/receipt.css?v=3" media="print"/>

<style>
.input-id{ padding:10px; font-size:26px; margin-bottom:15px; }
.datepicker.dropdown-menu th, .datepicker.dropdown-menu td { padding: 10px;}
.datepicker.dropdown-menu{ font-size:23px; line-height:30px; }
.datepicker.dropdown-menu .datepicker-months td,
.datepicker.dropdown-menu .datepicker-years td
{ width: 350px;}
@media screen  {
#print_container{ display:none; }
}
.ropt{ padding-bottom:10px;}
.ropt label {
 display: inline-block;
 cursor: pointer;
 position: relative;
 padding-left: 35px;
 margin-right: 25px;
 font-size: 21px;
 font-weight:normal;
 color: #999;
}
.ropt input[type=radio] {display: none;}
.ropt label:before {
 content: "";
 display: inline-block;
 width: 25px;
 height: 25px;
 margin-right: 30px;
 position: absolute;
 left: 0;
 bottom: 1px;
 background-color: #999;
 box-shadow: inset 0px 2px 3px 0px rgba(0, 0, 0, .3), 0px 1px 0px 0px rgba(255, 255, 255, .8);
}
.ropt label:before { border-radius: 12px;}
.ropt input[type=radio]:checked + label:before {
	 content: "\2022";
	 color: #f0f0f3;
	 font-size: 40px;
	 text-align: center;
	 line-height: 24px;
}
.student_container{
 background-color:#FFFFFF;
 }
 .student_container .panel{
 min-height: 350px;
  background-color:#F9F9F9;
}
</style>
<script>
</script>
<script>
$(document).ready(function(){
$("#clear_btn").on('click', function(event) {
  formResets()
});
});
function formResets()
{
  document.getElementById("print_btn").style.display='none';
  $("#signupForm").trigger('reset');
}

 function print_receipt()
 {
 window.print();
 }

</script>
</head>
<body>
  <div id="hidden_print">
  <section id="container" >
  <?PHP echo $menu_details[2] ?>

  <aside class="left-container">
    <?PHP
    if($menu_details[4])
    echo $menu_details[4]; ?>

          <div class="col-xs-12">
    <section class="panel">
          <div class="col-xs-12">
   <div class="panel-body">
      <div class="form form-horizontal tasi-form">
      <div class="form-group ">
      <div class="row">

      <div class="col-xs-12 nopadding">
         <div class="col-xs-12" id="request_form" >
           <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >

<h4><?PHP echo $menu_details[0] ?></h4>
            <?PHP 
             $sql_search="SELECT * FROM student_profile_tb WHERE del=1 AND id='$st_id' ";
             $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
             $row_stu=mysqli_fetch_array($result_search);
             $u_sid=$row_stu['id'];
             $u_admission_no=$row_stu['admission_no'];
             $u_course_id=$row_stu['course_id'];
             $u_uregister_no=$row_stu['uregister_no'];
             $u_register_no=$row_stu['register_no'];
             $u_student_name=$row_stu['student_name'];
             $u_student_initial=$row_stu['student_initial'];

             $sql_course='SELECT course_name, degree_name, department_name, course_duration FROM basic_setup_course_tb WHERE id="'.$u_course_id.'" ';
             $result_course=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_course);
             $row_course=mysqli_fetch_array($result_course);
             $bs_course_name=$row_course['course_name'];
             $bs_degree_name=$row_course['degree_name'];
             $bs_department_name=$row_course['department_name'];
             $bs_course_duration=$row_course['course_duration'];
             $bs_degree_name=stripslashes($bs_degree_name).(trim($bs_department_name)?" - ".stripslashes($bs_department_name):"");
             $ua_current_year='';
             $ua_academic_type='';
             $ua_academic_year='';

             $ref_student_batch='';
             $ref_academic_year='';
             $ref_course_name='';
             $ref_course_id='';
             $ref_current_year='';
             $ref_academic_type='';


             if($bs_course_name=='U.G')
             {
               $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$u_sid' AND current_year='$bs_course_duration' AND course_id='$u_course_id'");
               $row_ac=mysqli_fetch_array($sql_ac);
               $ua_id =$row_ac['id'];
               $ua_current_year=$row_ac['current_year'];
               $ua_academic_type=$row_ac['academic_batch'];
               $ua_academic_year=$row_ac['academic_year'];
               if($ua_current_year)
               {
               $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM basic_subject_batch_tb WHERE course_id="'.$u_course_id.'" AND academic_year="'.$ua_academic_year.'" AND current_year="'.$ua_current_year.'" AND academic_type="'.$ua_academic_type.'" AND ( roll_no="'.$u_register_no.'" OR roll_no LIKE "'.$u_register_no.',%" OR roll_no LIKE "%,'.$u_register_no.'" OR roll_no LIKE "%,'.$u_register_no.',%") AND del=1'));
                $ref_student_batch=$sql_batch[0];
                $ref_academic_year=$ua_academic_year;
                $ref_course_name=$bs_course_name;
                $ref_course_id=$u_course_id;
                $ref_current_year=$ua_current_year;
                $ref_academic_type=$ua_academic_type;
               }
             }


             if($ref_student_batch && $ref_academic_year && $ref_course_name && $ref_course_id && $ref_current_year && $ref_academic_type)
             {  
                include_once('student_attendance.php');
                $late_permission=getLPTime();
                $row_btch=array('course_id' => $ref_course_id, 'academic_year' => $ref_academic_year, 'current_year' => $ref_current_year, 'academic_type' => $ref_academic_type, 'batch_no' => $ref_student_batch);

                $department_array=array();
                $department_sarray=array();
                $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Internship Department"  AND del!=0 ORDER BY category_order ASC');
                while(($row_section=mysqli_fetch_array($sql_section))!=false)
                {
                $a_id=$row_section['id'];
                $category_name=$row_section['category_name'];
                $category_sname=$row_section['category_sname'];
                $department_array[$a_id]=$category_name; 
                $department_sarray[$a_id]=$category_sname; 
                }

                $sql_section='SELECT * FROM blocks_tb WHERE  del=1   ORDER BY block_name ASC';
                $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                $room_details_array=array(); 
                while(($row_section=mysqli_fetch_array($result_section))!=false)
                {
                   $block_id=$row_section['id'];
                   $blocks_name=$row_section['block_name'];
                   $blocks_name=stripslashes($blocks_name);
                   $sql_sroom='SELECT * FROM rooms_tb WHERE  del=1  AND block_id="'.$block_id.'" ORDER BY room_name ASC';
                   $result_sroom=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sroom);
                   if(mysqli_num_rows($result_sroom)>0){  
                   while(($row_sroom=mysqli_fetch_array($result_sroom))!=false)
                   {
                     $r_room_id=$row_sroom['id'];
                     $r_room_name= $row_sroom['room_name'];
                     $r_room_name=stripslashes($r_room_name);
                     $room_details_array[$r_room_id]=$r_room_name; 
                   } 
                   } 
                }

                $final_student_profile.=' 
                 <div class="form-group ">
                 <div class="col-sm-12"><table width="100%" cellpadding="3" cellspacing="0" id="internshipTable" class="table table-bordered">
                <tr bgcolor="#F4F4F4">
                <td width="5%" valign="middle" nowrap="nowrap" >S.No.</td>
                <td width="20%"  valign="middle" nowrap="nowrap" >Department</td>
                <td width="15%" valign="middle" nowrap="nowrap" >From</td>
                <td width="15%"  height="15" valign="middle" nowrap="nowrap"  >To</td> 
                <td width="5%"  >Days</td>
                </tr> 
                ';

                $sql_group="SELECT * FROM internship_timetable  WHERE del=1 AND   course_id='$ref_course_id' AND academic_year='$ref_academic_year' AND current_year='$ref_current_year' AND academic_type='$ref_academic_type' AND batch_no='$ref_student_batch' ORDER BY from_date ASC";
                $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
                if(mysqli_num_rows($result_group)>0)
                {
                $ecounter=0;
                $cdt=date('Y-m-d');
                $department_attendance=array();
                while(($row_group=mysqli_fetch_array($result_group))!=false)
                {
                $g_id=$row_group['id'];
                $g_department=$row_group['department'];
                $g_from_date=$row_group['from_date'];
                $g_to_date=$row_group['to_date'];
                $g_from_time=$row_group['from_time'];
                $g_to_time=$row_group['to_time'];
                $g_room_no=$row_group['room_no'];

                $day_schedule=0;
                $day_completed=0;
                $day_attended=0;
                $day_absent=0;
                if($g_from_date && $g_from_date!='0000-00-00' && $g_to_date && $g_to_date!='0000-00-00')
                {
                  $date1 = new DateTime($g_from_date);
                  $date2 = new DateTime($g_to_date);
                  $interval = $date1->diff($date2);
                  $day_schedule=$interval->d+1;

                  $att_from_date=strtotime($g_from_date);
                  $att_to_date=strtotime($g_to_date);
                  if(strtotime($g_to_date)>strtotime($cdt))
                  $att_to_date=strtotime($cdt);
 
                  $cur_date=date('Y-m-d',$att_from_date);
                  for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($cur_date.' +1 day'))))
                  {
                    $cur_date=date('Y-m-d',$m);
                    $day_completed++;

                    $attendance_status1=getIAttendance($u_sid,$u_register_no,$cur_date,$row_btch,$late_permission);
                    $attendance_status=modifiedAttendance($u_sid,$u_register_no,$cur_date,$row_btch,$late_permission,$attendance_status1,0);


                    if($attendance_status['m']=='le' || $attendance_status['m']=='a')
                    $day_absent+=0.5;
                    else if($attendance_status['m']!='')
                    $day_attended+=0.5;

                    if($attendance_status['e']=='le' || $attendance_status['e']=='a')
                    $day_absent+=0.5;
                    else if($attendance_status['e']!='')
                    $day_attended+=0.5;  
                  }



                 $department_attendance[$g_department]['total']+=$day_schedule;
                 $department_attendance[$g_department]['complete']+=$day_completed;
                 $department_attendance[$g_department]['attended']+=$day_attended;

                 $department_attendance['total']['total']+=$day_schedule;
                 $department_attendance['total']['complete']+=$day_completed;
                 $department_attendance['total']['attended']+=$day_attended;


                if($g_from_date && $g_from_date!='0000-00-00')
                $g_from_date=date('d-m-Y',strtotime($g_from_date));
                else
                $g_from_date='';

                if($g_to_date && $g_to_date!='0000-00-00')
                $g_to_date=date('d-m-Y',strtotime($g_to_date));
                else
                $g_to_date='';

                $g_from_time=date('h:i a',strtotime($cdt.' '.$g_from_time));
                $g_to_time=date('h:i a',strtotime($cdt.' '.$g_to_time));

 
                $final_student_profile.='<tr>
                  <td height="30" valign="middle" nowrap="nowrap" >'.($ecounter+1).'</td>
                  <td valign="middle" >'.$department_array[$g_department].'</td>
                  <td valign="middle" > '.$g_from_date.' </td>
                  <td valign="middle" > '.$g_to_date.' </td> 
                  <td valign="middle" align="right">'.$day_schedule.'</td>
                  </tr>';
                $ecounter++;
                }

                }
                }

                $final_student_profile.='</table></div></div>';
                $dept_label_str='';
                $dept_total_str='';
                $dept_comp_str='';
                $dept_att_str='';
                $c_height=50;
                foreach($department_sarray as $dept_id => $dept_label)
                {
                  if($department_attendance[$dept_id]['total']>0)
                  { 
                    $dept_label_str.='"'.$dept_label.'", ';
                    $dept_total_str.=$department_attendance[$dept_id]['total'].', ';
                    $dept_comp_str.=$department_attendance[$dept_id]['complete'].', ';
                    $dept_att_str.=$department_attendance[$dept_id]['attended'].', '; 
                    $c_height+=60;
                  }
                }
 
                 if($dept_label_str){
                echo '
                <table><tr><td width="30%" valign="top">
                 <canvas id="pie" height="100" width="100"  style="max-width:150px; max-height:150px;" ></canvas>
                 </td> 
                 <td width="70%"  valign="top">
                 <canvas id="bar" height="'.$c_height.'" width="500" style="max-width:100%" ></canvas>
                 </td></tr></table>';
                  $att_pre=0;
                  $att_notatt=100;
                 if($department_attendance['total']['total']>0)
                 {

                 $att_pre=round(($department_attendance['total']['attended']/$department_attendance['total']['total'])*100);
                  $att_notatt=100-$att_pre;

                 }

    ?>
            <script src='js/jquery.js'></script>
            <script src="assets/chart-master/Chart.js?v=2"></script>
           <script>
           $(document).ready(function() {
              var ctxpie = document.getElementById("pie").getContext("2d");
              var piedata = {
              datasets: [{
              data: [ <?PHP echo $att_pre+0 ?>, <?PHP echo $att_notatt+0 ?>],
              backgroundColor: [
              "rgba(34,206,206,1)",
              "rgba(22, 160, 133,1)",
              ],
              label: 'Internship Schedule'
              // These labels appear in the legend and in the tooltips when hovering different arcs

              }],
              labels: [
              'Total (<?PHP echo $department_attendance['total']['total']+0 ?> days)',
              'Attended (<?PHP echo $department_attendance['total']['attended']+0 ?> days)' 
              ]
              };

              var myBar = new Chart(ctxpie, { 
              type: 'pie',
              data: piedata,
              options: {
              responsive: true
              }
              });


              var barChartData = {
                   labels : [<?PHP echo substr($dept_label_str,0,-2) ?>],
                   datasets : [
                   {
                            label: "Total Days",
                            backgroundColor : "rgba(34,206,206,0.8)",
                            borderColor : "rgba(34,206,206,1.0)",
                            borderWidth: 1,
                            data : [<?PHP echo substr($dept_total_str,0,-2); ?>]
                    },
                   {
                            label: "Completed",
                            backgroundColor : "rgba(5,155,255,0.8)",
                            borderColor : "rgba(5,155,255,1.0)",
                            borderWidth: 1,
                            data : [<?PHP echo substr($dept_comp_str,0,-2); ?>]
                    },
                   {
                            label: "Attended",
                            backgroundColor : "rgba(22, 160, 133,0.8)",
                            borderColor : "rgba(22, 160, 133,1.0)",
                            borderWidth: 1,
                            data : [<?PHP echo substr($dept_att_str,0,-2); ?>]
                    }
                   ]
               };
               var ctx = document.getElementById("bar").getContext("2d");
                var myBar = new Chart(ctx, { 
                    type: 'horizontalBar',
                    data: barChartData,
                    options: {
                      animation: {
                 onComplete: function () {
                   var ctx = this.chart.ctx;
                   ctx.textAlign = "center";
                   ctx.textBaseline = "middle";
                   var chart = this;
                   var datasets = this.config.data.datasets;
                   datasets.forEach(function (dataset, i) {
                           ctx.font = "12px Arial";
                           ctx.fillStyle = "Black";
                           chart.getDatasetMeta(i).data.forEach(function (p, j) {
                           ctx.fillText(datasets[i].data[j], p._model.x+15, p._model.y );
                         });

                   });
                 }
               },
                        tooltips: {
                            mode: "label"
                        },
                        scales: {
                      yAxes: [{
                          ticks: {
                              max: 100,
                              min: 0,
                              stepSize: 10
                          }
                      }]
                  },
                        responsive: false,
                    }
                });

              });

          </script>

    <?PHP
  }
                echo $final_student_profile;
             }





 ?>
         </form>
           </div>


        <script>



        </script>

        </div>

      </div>
      </div>
      </div>
        <?PHP  echo $report ?>
         </div></div>
                </section>
          </div>
    </aside>

<?PHP echo $menu_details[3] ?>



  </section>
  <?PHP include('widget.php'); ?>
</div>
  <div id="print_container"></div>
</body>
</html>
