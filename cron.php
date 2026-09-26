<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);

/* Backup DB only – punch data from rit_cisapp_backup */
require_once __DIR__ . '/config/container.php';
$backup_db_name = env_value('DB_BACKUP_NAME', "rit_cisapp_backup");
$GLOBALS["__CIS_MYSQLI_BACKUP"] = @mysqli_connect(
    $host,
    env_value('DB_BACKUP_USER', $username_db),     // default: same user as main connection
    env_value('DB_BACKUP_PASSWORD', $password_db), // default: same password as main connection
    $backup_db_name
);
$backup_available = (bool) $GLOBALS["__CIS_MYSQLI_BACKUP"];

if($_SERVER['REQUEST_METHOD']=='POST')
{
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
	<?PHP   echo $basic_style_details_array['basic']; ?>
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
  <?PHP if (!$backup_available): ?>
  <div class="alert alert-danger">Cannot connect to backup database <b><?PHP echo htmlspecialchars($backup_db_name); ?></b>. Create the database in cPanel and assign the same user to it.</div>
  <?PHP endif; ?>
  <?PHP if ($backup_available): ?>
  <div class="alert alert-info">Data from backup database only: <b><?PHP echo htmlspecialchars($backup_db_name); ?></b></div>
  <?PHP endif; ?>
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
        $from_date_ref=$_POST['from_date'];
        $to_date_ref=$_POST['to_date'];
        $roll_no_ref=$_POST['roll_no'];
        $machine_id_ref=$_POST['machine_id'];
        if($_SERVER['REQUEST_METHOD']!="POST")
        $from_date_ref=date('d-m-Y H:i',strtotime('-2 hour'));
      ?>
      <section class="panel">
      <header class="panel-heading">
      Filter
      </header>
      <div class="panel-body">
      <div class="col-sm-12">
      <div class="form">

        <div class="form-group ">
        <label  class="control-label col-sm-3">
        Staff ID
        </label>
        <div class="col-sm-8">
          <input name="roll_no" type="text" class="form-control" id="roll_no"  value="<?PHP echo $roll_no_ref ?>" />
        </div>
        </div>

      <div class="form-group ">
      <label  class="control-label col-sm-3">
      From
      </label>
      <div class="col-sm-8">
        <input name="from_date" type="text" class="form-control dtcalendar" id="from_date"  value="<?PHP echo $from_date_ref ?>" />
      </div>
      </div>
      <div class="form-group ">
      <label  class="control-label col-sm-3">
      To
      </label>
      <div class="col-sm-8">
        <input name="to_date" type="text" class="form-control dtcalendar" id="to_date"  value="<?PHP echo $to_date_ref ?>" />
      </div>
      </div>
<div class="form-group ">
      <label  class="control-label col-sm-3">
      Machine ID
      </label>
      <div class="col-sm-8">
          <input name="machine_id" type="text" class="form-control" id="machine_id"  value="<?PHP echo $machine_id_ref ?>" /> 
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
      </div>
      </section>
    </div>
      <div class="col-sm-9" >


          <div class="row"><div class="col-sm-12 student_container2">
          <section class="panel">
          <div class="panel-body">
          <div class="col-sm-12">
          <div class="form">
             <div class="form-group ">
               <div class="col-sm-12 padding-tb15">
               </div>
             </div>

             <div class="form-group ">
               <div class="col-sm-12">
            <div class="col-sm-12" id="form_details_panel">
               <?PHP if($_SERVER['REQUEST_METHOD']=='POST')
               {

                $from_date=$from_date_ref;
                $to_date=$to_date_ref;
                $str_date_ref='';
               $t_from_date=$t_to_date=date('Y-m');
               if($from_date!='')
               {
               $from_date=date('Y-m-d H:i:s',strtotime($from_date));
               $str_date_ref="  (	p_date )>='$from_date' AND";
               $t_from_date=date('Y-m',strtotime($from_date));
               }
               if($to_date!='')
               {
               $to_date=date('Y-m-d H:i:s',strtotime($to_date));
               $str_date_ref.="   (	p_date )<='$to_date' AND";
               $t_to_date=date('Y-m',strtotime($to_date));
               }
               $roll_no_str='';
               if($roll_no_ref!='')
               {
                 $roll_no_list=explode(',',$roll_no_ref);
                 foreach($roll_no_list as $rno)
                 {
                   $rno=trim($rno);
                   if($rno)
                   $roll_no_str.=" tktno LIKE '$rno' OR";
                 }
                 if($roll_no_str)
                 $roll_no_str=" AND (".substr($roll_no_str,0,-3).")";
               }
               if($machine_id_ref)
               $roll_no_str.=" AND flag='".addslashes($machine_id_ref)."' ";

               if($str_date_ref || $roll_no_str )
               {

                 $str_date_ref=substr($str_date_ref,0,-3);
               $t_from_date=strtotime($t_from_date.'-01');
               $t_to_date=strtotime($t_to_date.'-01');
               $t_current_date=$t_from_date;
               $t_punchtime_list=array();
               for($pt=$t_from_date;$pt<=$t_to_date;$pt=strtotime(date('Y-m-d',strtotime($t_current_date.' +1 day')))){
                   $t_current_date=date('Y-m-d',$pt);
                   $ptxt='punchtimedetails_'.date('Y',$pt).ceil(date('m',$pt)/4);
                   $t_punchtime_list[$ptxt]=$ptxt;
               } 
                   
                   

               $s_no=1;
               $t_header=0;  
               foreach($t_punchtime_list as $tbl_name){
               $sql_fee="SELECT * FROM 	$tbl_name  where $str_date_ref $roll_no_str  ORDER BY id ASC" ;
               $result_fee = $backup_available ? mysqli_query($GLOBALS["__CIS_MYSQLI_BACKUP"], $sql_fee) : false;
               if ($result_fee && mysqli_num_rows($result_fee)>0)
               {
               if($t_header==0){
               echo '
               		 <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
               		 <thead>
               		 <tr   bgcolor="#CCCCCC">
               		 <th width="5%" >S.No.</th>
               		 <th width="5%" >Staff ID</th>
               		 <th width="20%" >Name</th>
                     <th width="20%" >Punch Date & Time</th>
                     <th width="20%" >Upload Date & Time</th>
               		 <th width="20%" >Machine</th>
               		 <th width="5%" >sno</th>
               		 
                       </tr></thead>
               		';
               $t_header=1;
               }
               while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
               {
               $aid=$row_fee['id'];
               $p_date=$row_fee['p_date'];
               $ptid=$row_fee['ptid'];
               $tktno=$row_fee['tktno'];
               $hhmm=$row_fee['hhmm'];
               $tmmm=$row_fee['tmmm'];
               $hh_mm=$row_fee['hh_mm'];
               $flag=$row_fee['flag'];
               $sno=$row_fee['sno'];
               $in_out=$row_fee['in_out'];
               $upload_date=$row_fee['upload_dt'];


               if($p_date!='0000-00-00 00:00:00' && $p_date)
               $p_date=date('d-m-Y h:i:s a',strtotime($p_date));
               else
               $p_date='';
               
               if($upload_date!='0000-00-00 00:00:00' && $upload_date)
               $upload_date=date('d-m-Y h:i:s a',strtotime($upload_date));
               else
               $upload_date='';

               $s_id=ltrim($tktno,'0');
               $row_name=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT staff_name, staff_initial, staff_title, 'Staff' FROM staff_profile_tb WHERE del=1 AND (staff_id='$tktno' OR staff_id='$s_id') "));

               $fname=stripslashes(trim($row_name[0].' '.$row_name[1]));
               $fcat=$row_name[3];

               if($fcat)
               {
               echo  '
                <tr >
                <td height="35">'.$s_no.'</td>
                <td>'.$tktno.'</td>
                <td>'.$fname.'</td>
                <td><small>'.$p_date.'</small></td>
                <td><small>'.$upload_date.'</small></td>
               	<td>'.$flag.'</td>
               	<td>'.$sno.'</td>
               	
                </tr>';
               $s_no++;
               }
               }
             }
                   }
                if($t_header==1)   
               echo '</table>';  
             else {
               echo "<p class='text-danger'> No data found...</p>";
             } 

               }

               } ?>
            </div>
            </div>
            </div>
                </div>
          </div>
    </div>
          </section>
          </div></div>
        </div>


  </form>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span> <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_time_picker'] ?>
   <script>

$(function () {
    $('#from_date').datetimepicker({
  	format: "DD-MM-YYYY HH:mm"});
    $('#to_date').datetimepicker({
  	format: "DD-MM-YYYY HH:mm",
        useCurrent: false
    });
    $("#from_date").on("dp.change", function (e) {
        $('#to_date').data("DateTimePicker").minDate(e.date);
    });
    $("#to_date").on("dp.change", function (e) {
        $('#from_date').data("DateTimePicker").maxDate(e.date);
    });
});

   </script>

  </body>
</html>