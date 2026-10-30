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
$menu_details=menu_widget("cancel_request.php");

$st_id=$_SESSION['current_staffid'];
$session_id=$_SESSION['current_session'];
if($_SERVER['REQUEST_METHOD']=='POST')
{
// Leave & Permission Lock: the stored request's own dates decide (own requests only); nothing below runs when its payroll period is locked or the lock cannot be verified
if($_POST['ldelete']=='Confirm' || $_POST['pdelete']=='Confirm')
{
     require_once(dirname(__FILE__) . '/../leave_lock_lib.php');
     $plock=cis_plock_request($GLOBALS["__CIS_MYSQLI"],($_POST['ldelete']=='Confirm') ? 'leave' : 'permission',($_POST['ldelete']=='Confirm') ? $_POST['lconfirm'] : $_POST['pconfirm'],(int)$st_id,true);   // and a closed payroll period (Payroll Close): a cancellation is a status change too
     if(!$plock['ok'])
     {
          $report=cis_plock_alert($plock['message'],$plock['code']);
          cis_plock_log_blocked('cancel request '.(int)(($_POST['ldelete']=='Confirm') ? $_POST['lconfirm'] : $_POST['pconfirm']),$plock);
          $_POST['ldelete']='';
          $_POST['pdelete']='';
     }
}
if($_POST['ldelete']=='Confirm')
{
$confirm=$_POST['lconfirm'];
$confirm=addslashes($confirm);
if($confirm && is_numeric($confirm))
{
$sql_query='UPDATE att_leave_request SET
	status= "3",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$confirm.'" AND staff_id="'.$st_id.'"';
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
if($result)
{
     mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE att_leave_request_more SET
     	status= "3",
     	updated_dt= "'.$a_user_dt.'",
     	updated_ip= "'.$a_user_ip.'",
     	updated_by= "'.$a_username.'"
     	where request_id = "'.$confirm.'" AND staff_id="'.$st_id.'"');

$report='<div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Leave Request Cancelled...</div>';
///////////////Update Log////////////////
$log_object=array('Leave Request','cancel','Successful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$st_id);
insert_log($log_object);

}
else
{
$report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array('Leave Request','cancel','Unsuccessful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$st_id);
insert_log($log_object);
}
}
}
else if($_POST['pdelete']=='Confirm')
{
$confirm=$_POST['pconfirm'];
$confirm=addslashes($confirm);
if($confirm && is_numeric($confirm))
{
$sql_query='UPDATE att_permission_request SET
	status= "3",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$confirm.'" AND staff_id="'.$st_id.'"';
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
if($result)
{

$report='<div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Permission Request Cancelled...</div>';
///////////////Update Log////////////////
$log_object=array('Permission Request','cancel','Successful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$st_id);
insert_log($log_object);

}
else
{
$report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array('Permission Request','cancel','Unsuccessful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$st_id);
insert_log($log_object);
}
}
}

}

?>
<!DOCTYPE html>
<html lang="en" oncontextmenu="return false;">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?PHP echo $menu_details[0] ?></title>
<?PHP echo $menu_details[1] ?>
<link rel="stylesheet" type="text/css" href="css/receipt.css?v=5" media="print"/>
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
.ropt, .lopt{ padding-bottom:10px;}
.ropt label, .lopt {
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
#msession{ float:left; }
</style>
<script>
</script>
<script>
$(document).ready(function(){
$("#clear_btn").on('click', function(event) {
  formResets();
 <?PHP if($_POST['submit']!='') echo 'callDays();' ?>
});
<?PHP if($_POST['submit']!='') echo 'callDays();' ?>
});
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


<div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
     <div class="modal-dialog">
          <div class="modal-content">
               <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                    <h4 class="modal-title">Confirm</h4>
               </div>
               <div class="modal-body">
               Leave request (<span id="lreqid"></span>): are you confirm to cancel...
               </div>
               <div class="modal-footer">
                    <button data-dismiss="modal" class="btn btn-default btn-lg" type="button">Close</button>
                    <input type="hidden" id="lconfirm" name="lconfirm" value=""/> &nbsp; &nbsp;
                    <button class="btn btn-danger btn-lg" type="submit" value="Confirm" name="ldelete" >Confirm</button>
               </div>
          </div>
     </div>
</div>

<div class="modal fade" id="myModal3" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
     <div class="modal-dialog">
          <div class="modal-content">
               <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                    <h4 class="modal-title">Confirm</h4>
               </div>
               <div class="modal-body">
                    Permission request (<span id="preqid"></span>): are you confirm to cancel...
               </div>
               <div class="modal-footer">
                    <button data-dismiss="modal" class="btn btn-default btn-lg" type="button">Close</button>
                    <input type="hidden" id="pconfirm" name="pconfirm" value=""/> &nbsp; &nbsp;
                    <button class="btn btn-danger btn-lg" type="submit" value="Confirm" name="pdelete" >Confirm</button>
               </div>
          </div>
     </div>
</div>
            <h4><?PHP echo $menu_details[0] ?></h4>

<?PHP
echo $report;
        $attendance_details='';

            $st_id=$_SESSION['current_staffid'];
            $session_id=$_SESSION['current_session'];
            $current_date=date('Y-m-d');
            $sql_search="SELECT A.staff_id, A.staff_name, A.staff_initial, A.staff_title, A.staff_gender, A.job_category, B.staff_image, B.created_dt, A.att_category, A.id FROM staff_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id WHERE A.del=1 AND A.id='$st_id' AND (A.releaving_date>'$current_date' OR A.releaving_date='0000-00-00') AND B.del=1 AND B.staff_id='$st_id' AND B.id='$session_id' ";
            $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
            if(mysqli_num_rows($result_search)>0)
            {

              include_once('staff_attendance.php');
               $attendance_header='<div class="form-group" >
               <div class="col-xs-12">
                <table border="0" cellpadding="0" cellspacing="0" class="table table-bordered"  >
                <thead>
                <tr bgcolor="#F4F4F4">
                <th width="60%" height="35">Request Details</th>
                <th width="20%" >Status</th>
                <th width="20%" >Cancel</th>
                </tr>
                </thead>
                <tbody>';
                $status_string=array(
                  '0'=>'<span style="color:#FFF; background:#FD9000; padding:2px 5px; display:inline;">Pending</span>',
                  '1' => '<span style="color:#FFF; background:#337100; padding:2px 5px; display:inline;">Approved</span>',
                  '2' => '<span style="color:#FFF; background:#D20000; padding:2px 5px; display:inline;">Rejected</span>');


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
            $attendance_details='';
            require_once(dirname(__FILE__) . '/../leave_lock_lib.php');   // "Period Closed" indicator of the lists below
            ///////////////////////Leave Request///////////////////////
            $sql_fee="SELECT * FROM 	att_leave_request  where del=1 AND staff_id='$st_id' AND from_date>'$current_date' AND status<'3'  ORDER BY created_dt ASC";
            $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
            if(mysqli_num_rows($result_fee)>0)
            {
             $attendance_details.='<tr><td colspan="3" height="35"><h4><strong>Leave Request</strong></h4></td></tr>';
             while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
             {
               $r_id=$row_fee['id'];
               $request_id=$row_fee['request_id'];
               $from_date=$row_fee['from_date'];
               $to_date=$row_fee['to_date'];
               $leave_type=$row_fee['leave_type'];
               $l_comments=$row_fee['comments'];
               $l_status=$row_fee['status'];
               $req_session='';
               $leave_date_string='';
               $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM att_leave_request_more WHERE del=1 AND request_id='$r_id' ");
               while(($row_leave=mysqli_fetch_array($sql_leave))!=false)
               {
                  $req_date=$row_leave['req_date'];
                  $r_session=$row_leave['r_session'];
                  $r_att=$row_leave['r_att'];
                  $m_att=$row_leave['m_att'];

                  $leave_date_string.=date('d M y',strtotime($req_date)).(strtolower($r_session)!='fullday'?' ('.ucwords(substr($r_session,0,1)).')':'')." : ".(($r_att==$m_att || $l_status!=1)? $r_att.', ' : '<del>'.$r_att.'</del> '.$m_att.', ');
               }
               if($leave_date_string)
               $leave_date_string=substr($leave_date_string,0,-2);


               $pclose_note=cis_plock_closed_note($GLOBALS["__CIS_MYSQLI"],$st_id,$from_date,$to_date);   // "Period Closed" indicator (display only; the handler's own check decides)
               $attendance_details.='<tr>
               <td height="35"><strong>LR'.$request_id.(trim($leave_type)?' | '.$leave_type:'').'</strong>'.cis_plock_closed_badge($pclose_note).'<br> '.$leave_date_string.'
               '.(trim($l_comments)?'<br>'.$l_comments:'').'</td>
               <td>'.$status_string[$l_status].' </td>
               <td>'.($pclose_note!=='' ? cis_plock_closed_cancel($pclose_note) : '<a class="btn btn-lg btn-block btn-danger" title="Trash"  data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'lreqid\').innerHTML=\'LR'.$request_id.'\'; document.getElementById(\'lconfirm\').value=\''.$r_id.'\';"><i class="icon-trash " ></i> Cancel </a>').'</td>


               </tr>
               ';
             }
            }

            ///////////////////////Permission Request///////////////////////
            $sql_fee="SELECT * FROM att_permission_request  where del=1 AND staff_id='$st_id' AND DATE(from_date)>'$current_date' AND status<'3'  ORDER BY created_dt ASC";
            $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
            if(mysqli_num_rows($result_fee)>0)
            {
             $attendance_details.='<tr><td colspan="3" height="35"><h4><strong>Permission Request</strong></h4></td></tr>';
             while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
             {
               $r_id=$row_fee['id'];
               $request_id=$row_fee['request_id'];
               $from_date=$row_fee['from_date'];
               $to_date=$row_fee['to_date'];
               $leave_type=$row_fee['p_type'];
               $l_comments=$row_fee['comments'];
               $l_status=$row_fee['status'];


               $date_str=date('d M y',strtotime($from_date)).' : '.
               date('h:i a',strtotime($from_date)).' to '.date('h:i a',strtotime($to_date));




               $pclose_note=cis_plock_closed_note($GLOBALS["__CIS_MYSQLI"],$st_id,$from_date,$to_date);   // "Period Closed" indicator (display only; the handler's own check decides)
               $attendance_details.='<tr>
               <td height="35"><strong>PR'.$request_id.' | '.$leave_type.'</strong>'.cis_plock_closed_badge($pclose_note).'<br>'.$date_str.'
               '.(trim($l_comments)?'<br>'.$l_comments:'').'</td>
               <td>'.$status_string[$l_status].' </td>
               <td>'.($pclose_note!=='' ? cis_plock_closed_cancel($pclose_note) : '<a class="btn btn-lg btn-block btn-danger" title="Trash"  data-toggle="modal" href="#myModal3" onClick="document.getElementById(\'preqid\').innerHTML=\'PR'.$request_id.'\'; document.getElementById(\'pconfirm\').value=\''.$r_id.'\';"><i class="icon-trash " ></i> Cancel </a>').'</td>
               </tr>
               ';

             }
            }




            }
            if($attendance_details)
           echo $attendance_header.$attendance_details.'</tbody></table> </div>
         </div>';
         else
         echo '<p class="text-danger"> No request found...</p>';



        ?>



       <div class="col-xs-12" id="req_emsg"></div>
         </form>
           </div>


           <div class="col-xs-12" ><button class="btn btn-info btn-lg btn-block" id="print_btn" onclick="print_receipt(1)" name="Submit" type="button" value="Print" style="display:none;">Print Receipt</button></div>


        </div>

      </div>
      </div>
      </div> 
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
