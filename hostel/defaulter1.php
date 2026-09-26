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
$menu_details=menu_widget("defaulter.php");

?>
<!DOCTYPE html>
<html lang="en" oncontextmenu="return false;">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?PHP echo $menu_details[0] ?></title>
<?PHP echo $menu_details[1] ?>
<link rel="stylesheet" type="text/css" href="css/receipt.css?v=3" media="print"/>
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
document.getElementById("print_container").innerHTML = '';
  $("#signupForm").trigger('reset');
}
function generate_rrequest(r_row,r_date) {
 document.getElementById("print_btn").style.display='none';
 document.getElementById("print_container").innerHTML = '';

  if(r_row && r_date )
  {
    dataString="r_date="+r_date+"&flag=1";
  $.ajax({
    type: "POST",
    url: "defaulter_more.php",
    data: dataString,
     cache:false,
     async: false,
     success:function(response_text)
       {
         var response_arr=response_text.split( "^^^^^" );
         document.getElementById("a_status_"+r_row).innerHTML = response_arr[1];
         if(response_arr[0]==1)
         {
         document.getElementById("print_container").innerHTML = response_arr[2];
         print_receipt();
         }

       }
 });
}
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
        $attendance_details='';

            $st_id=$_SESSION['current_staffid'];
            $session_id=$_SESSION['current_session'];
            $staff_id='30119';
            $sql_search="SELECT A.staff_id, A.staff_name, A.staff_initial, A.staff_title, A.staff_gender, A.job_category, B.staff_image, B.created_dt, A.att_category, A.id FROM staff_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id WHERE A.del=1 AND A.id='$st_id' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1 AND B.staff_id='$st_id' AND B.id='$session_id' ";
            //$sql_search="SELECT A.staff_id, A.staff_name, A.staff_initial, A.staff_title, A.staff_gender, A.job_category,  A.att_category, A.id FROM staff_profile_tb AS A  WHERE A.del=1 AND A.staff_id='$staff_id' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00')   ";
            $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
            if(mysqli_num_rows($result_search)>0)
            {

              include_once('staff_attendance.php');
               $attendance_details='<div class="form-group" >
               <div class="col-xs-12">
                <table border="0" cellpadding="0" cellspacing="0" class="table table-bordered"  >
                <thead>
                <tr>
                <th width="30%">Date</th>
                <th height="20"  width="10%">Attendance</th>
                <th width="40%" >Status</th>
                <th width="20%" >Print Receipt</th>
                </tr>
                </thead>
                <tbody>';

            $row_search=mysqli_fetch_array($result_search);
            $staff_id=$row_search[0];
            $staff_name=$row_search[1];
            $staff_initial=$row_search[2];
            $staff_title=$row_search[3];
            $staff_gender=$row_search[4];
            $job_category=$row_search[5];
            $staff_image=$row_search[6];
            $created_dt=$row_search[7];
            $att_category=$row_search[8];
            if($staff_title)$staff_title.='. ';
            $staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));

            echo $staff_id.' | '.$staff_name;
            ////////////////Get Late Permission Time//////////////////////
            $req_month='2016-08-17';
            $late_permission=getLPTime($att_category);
            $att_from_date=strtotime($req_month);
            $att_to_date=strtotime(date('Y-m-d',strtotime('-1 day')));

            $att_current_date=date('Y-m-d',$att_from_date);
            $counter=0;
            $previous_attendance_status='';
            $att_satus='';
            for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
            {
              $att_current_date=date('Y-m-d',$m);
              $attendance_status=getAttendance($st_id,$staff_id,$att_current_date,$late_permission);
              if(strtolower($attendance_status['s'])!='h')
              {
                if(strtolower($attendance_status['m'])==$previous_attendance_status)
                {
                $att_satus['to']['date']=$att_current_date;
                $att_satus['to']['session']='FN';
                $att_satus['to']['type']=$previous_attendance_status;
                }
                else {
                  $attendance_details.=callDefaulters($st_id,$staff_id,$att_satus);
                  $previous_attendance_status=strtolower($attendance_status['m']);
                  $att_satus['from']['date']=$att_current_date;
                  $att_satus['from']['session']='FN';
                  $att_satus['type']=$previous_attendance_status;

                  $att_satus['to']['date']=$att_current_date;
                  $att_satus['to']['session']='FN';
                }
                if(strtolower($attendance_status['e'])==$previous_attendance_status)
                {

                $att_satus['to']['date']=$att_current_date;
                $att_satus['to']['session']='AN';
                }
                else {
                  $attendance_details.=callDefaulters($st_id,$staff_id,$att_satus);
                  $previous_attendance_status=strtolower($attendance_status['e']);
                  $att_satus['from']['date']=$att_current_date;
                  $att_satus['from']['session']='AN';
                  $att_satus['type']=$previous_attendance_status;

                  $att_satus['to']['date']=$att_current_date;
                  $att_satus['to']['session']='AN';
                }
              }

            /*  if(strtolower($attendance_status['s'])!='h' && strtolower($attendance_status['s'])!='x')
              {
                $sql_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, status  FROM att_defaulter WHERE del=1 AND staff_id="'.$st_id.'"  AND req_date="'.$att_current_date.'"');
                $row_check=mysqli_fetch_array($sql_check);
                $req_id=$row_check[0];
                $req_status=$row_check[1]+0;
                $app_status='';
                $print_button='<button type="button" id="print" onclick="generate_rrequest('.$counter.',\''.strtotime($att_current_date).'\')" class="btn btn-danger ">Print</button>';
                if($req_status==1 && $req_id)
                {
                $app_status='Approved';
                $print_button='';
                }
                else if($req_id )
                $app_status='Waiting for Approve';

              $attendance_details.='<tr >
                <td height="35">'.date('d-m-Y l',strtotime($att_current_date)).'</td>
                <td>'.($attendance_status['m']).'</td>
                <td>'.($attendance_status['e']).'</td>
                <td id="a_status_'.$counter.'">'.$app_status.'</td>
                <td>'.$print_button.'</td>
                </tr>';
                $counter++;

              }*/

            }
            $attendance_details.=callDefaulters($st_id,$staff_id,$att_satus);
            $attendance_details.='</tbody></table>
            <p class="text-danger">Note: p: Present | la: Late | pr: Premission | a: Absent | le: Leave</p></div>
          </div>';
            }

          function callDefaulters($st_id,$staff_id,$att_satus)
          {

            if($att_satus['type'] && $att_satus['type']!='p'){
              $date_label='';
              $fdate=$att_satus['from']['date'];
              $tdate=$att_satus['to']['date'];
              $fsession=$att_satus['from']['session'];
              $tsession=$att_satus['to']['session'];
              $session_label='';
              if($fdate==$tdate)
              {
              $date_label=date('d-m-Y',strtotime($fdate));
              if($fsession==$tsession)
              $date_label.=' ('.$fsession.')';
              }
              else if($fdate!=$tdate)
              {
                $fsn=$tsn='';
                if($fsession=='AN') $fsn=' ('.$fsession.')';
                if($asession=='FN') $asn=' ('.$asession.')';

                $date_label=date('d-m-Y',strtotime($fdate)).$fsn.' to '.date('d-m-Y',strtotime($tdate)).$asn;
              }

            $result='<tr >
              <td height="35">'.$date_label.' '.$session_label.'</td>
              <td>'.($att_satus['type']).'</td>
              <td id="a_status_'.$counter.'">'.$app_status.'</td>
              <td><button type="button" id="print" onclick="generate_rrequest('.$counter.',\''.strtotime($att_current_date).'\')" class="btn btn-danger "> Go </button></td>
              </tr>';

            }
            return $result;
          }

          echo $attendance_details;
        ?>



       <div class="col-xs-12" id="req_emsg"></div>
         </form>
           </div>


           <div class="col-xs-12" ><button class="btn btn-info btn-lg btn-block" id="print_btn" onclick="print_receipt()" name="Submit" type="button" value="Print" style="display:none;">Print Receipt</button></div>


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
