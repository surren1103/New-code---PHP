<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  // Leave & Permission Lock: the dates / employees posted AND the stored rows being replaced or deleted decide; a locked payroll period (or a lock / period that cannot be verified) refuses the change
  require_once(dirname(__FILE__) . '/leave_lock_lib.php');
  $plock=cis_plock_guard_calendar($GLOBALS["__CIS_MYSQLI"]);
  $plock_blocked=!$plock['ok'];
  if($plock_blocked)
  {
       $report=cis_plock_alert($plock['message']);
       cis_plock_log_blocked('working day calendar',$plock);
  }
  if($_SESSION['check_form_submit']!=$form_reset && !$plock_blocked)
  {
  $_SESSION['check_form_submit']=$form_reset;
  if($_POST['Submit']=='Update')
{
    $a_date    = $_POST['a_date']        ?? [];
    $a_events  = $_POST['a_events']      ?? [];
    $a_comment = $_POST['a_comment']     ?? [];
    $a_id      = $_POST['a_id']          ?? [];
    $a_month   = $_POST['calendar_month'] ?? '';

    $saved_ok = false;

    for ($i = 0; $i < sizeof($a_date); $i++)
    {
        $d_date = trim($a_date[$i] ?? '');
        if ($d_date === '') { continue; }          // skip blank rows

        $d_event = trim($a_events[$i] ?? '');
        if ($d_event === '') { $d_event = '-'; }

        $d_comment = addslashes($a_comment[$i] ?? '');
        $d_id      = trim($a_id[$i] ?? '');

        $t_ctype     = 'a_ctype_' . $i;
        $t_ctype_tmp = $_POST[$t_ctype] ?? [];
        $t_ctype_ref = implode(',,,', (array)$t_ctype_tmp);

        if ($d_id === '')
        {
            $sql_update = "INSERT INTO calendar_tb (
                academic_date, academic_events, academic_category, comments,
                created_dt, created_ip, created_by
            ) VALUES (
                '$d_date', '$d_event', '$t_ctype_ref', '$d_comment',
                '$a_user_dt', '$a_user_ip', '$a_username'
            )";
        }
        else
        {
            $sql_update = 'UPDATE calendar_tb SET
                academic_date="'    . $d_date      . '",
                academic_events="'  . $d_event     . '",
                academic_category="'. $t_ctype_ref . '",
                comments="'         . $d_comment   . '",
                updated_dt="'       . $a_user_dt   . '",
                updated_ip="'       . $a_user_ip   . '",
                updated_by="'       . $a_username  . '"
                WHERE id="'         . $d_id        . '"';
        }

        $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_update);
        if ($result) { $saved_ok = true; }
    }//for

    if ($saved_ok)
    {
        $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
        $log_object=array($url_ref,'Update','Successful',$a_month,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
        insert_log($log_object);
    }
}

    if($result)
    {
    $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
    $log_object=array($url_ref,'Update','Successful',$a_month,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
    insert_log($log_object);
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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>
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

      <section class="panel">
      <header class="panel-heading">
      Filter
      </header>
      <div class="col-sm-12">
      <div class="form">


      <div class="form-group ">
      <label  class="control-label col-sm-12">
      Month
      </label>


         <div class="col-sm-12">
         <select name="calendar_month" id="calendar_month" class="form-control" onchange="this.form.submit()">
           <option value="">--Select Month--</option>
        <?PHP
          $calendar_month_ref='';
          $end_month='2016-01-01';
          $start_month=date('Y-m-d',strtotime("+6 month"));
          $att_current_date=date('Y-m-d',$att_from_date);
          $att_from_date=strtotime($start_month);
          $att_to_date=strtotime($end_month);
          //$att_current_date=date('Y-m-d',$start_month);
          $att_current_date=date('Y-m-d',strtotime($start_month));
          $pervious_year='';
          for($m=$att_from_date;$m>$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' -1 month'))))
          {
            $att_current_date=date('Y-m-d',$m);
            $current_year=date('Y',$m);
            if($pervious_year!=$current_year)
            {
              if($pervious_year=='')
              echo '<optgroup label="'.$current_year.'">';
              else
              echo '</optgroup> <optgroup label="'.$current_year.'">';
              $pervious_year=$current_year;
            }
            $c_month_str=date('F',$m);
            if(($m==$_POST['calendar_month']))
            {
            $calendar_month_ref=$att_current_date;
            echo '<option value="'.$m.'"  selected>'.$c_month_str.'</option>';
            }
            else
            echo '<option value="'.$m.'"  >'.$c_month_str.'</option>';
          }
          if($pervious_year!='')
          echo '</optgroup>';
      ?>

       </select></div></div>
      <div class="form-group" id="sResult_pane">

      </div>

      </div>
      </div>
      </section>
    </div>
      <div class="col-sm-9" id="form_details_pane">

 <div class="row"><div class="col-sm-12  padding-tb15">
      <section class="panel">
        <div class="panel-body">
        <div class="form">

<?PHP if($calendar_month_ref){ ?>
          <div class="form-group ">
              <label for="course_name" class="control-label col-sm-2">Month  </label>
              <div class="col-sm-3"> <?PHP echo date('F Y',strtotime($calendar_month_ref)); ?>
              </div>
          </div>
          <div class="form-group ">
              <div class="col-sm-10">
                <?PHP 
                $a_month=date('m',strtotime($calendar_month_ref));
                $a_year=date('Y',strtotime($calendar_month_ref));
                $total_no_days=date('t',strtotime($calendar_month_ref));
                $academic_list_details='<table border="0" cellpadding="0" cellspacing="0" class="table table-bordered">
                <tr>
                <td bgcolor="#999999" height="35" width="15%">Date</td>
                <td bgcolor="#999999" width="25%">Event</td>
                <td bgcolor="#999999" width="30%">Category</td>
                <td bgcolor="#999999" width="30%">Comment</td>
                </tr>';
                $counter=0;
                $sql_select="SELECT event_name FROM  basic_cal_event WHERE  del=1  ORDER BY event_name ASC";
                $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
                while(($row_select=mysqli_fetch_array($result_select))!=false)
                {
                $r_exam_name=$row_select['event_name'];
                $holiday_list_array[]=$r_exam_name;
                }
                
                $sql_c_academic='SELECT * FROM  edu_setup_tb WHERE category="Category"  AND del!=0 ORDER BY category_order ASC';
                $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
                $class_list_str='';
                $class_list_array=array();
                while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
                {
                $s_id=$row_c_academic['id'];    
                $category_name=$row_c_academic['category_name'];
                $class_list_array[$s_id]=$category_name;
                $class_list_str.='<option value="'.$s_id.'"  >'.$category_name.'</option>';
                }
						
                for($i=1;$i<=$total_no_days;$i++)
                {
                if($i%2==0)
                $bg_color='class="td_bottom_border_color"';
                else
                $bg_color='class="td_bottom_border"';

                $a_date=$a_year.'-'.$a_month.'-'.$i;
                $a_date=date('Y-m-d',strtotime($a_date));
                $sql_academic="SELECT * FROM  calendar_tb where academic_date='$a_date' AND del=1";
                $result_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_academic);
                if($result_academic && mysqli_num_rows($result_academic)==1)
                {
                $row_academic=mysqli_fetch_array($result_academic);
                $academic_id=$row_academic['id'];
                $academic_date=$row_academic['academic_date'];
                $academic_events=$row_academic['academic_events'];
                $comments=$row_academic['comments'];
				$academic_category=$row_academic['academic_category'];
                $comments=stripslashes($comments);
                $academic_date_1=date('d-m-Y l',strtotime($academic_date));
				$class_type_list=explode(',,,',$academic_category);

                $events_details='<select name="a_events[]" id="a_events[]"  class="form-control" >
                	<option>--Events--</option>';
                	for($y=0;$y<sizeof($holiday_list_array??[]);$y++)
                	{
                	if($holiday_list_array[$y]==$academic_events)
                	$events_details.="<option value='$holiday_list_array[$y]' selected='selected'>$holiday_list_array[$y]</option>";
                	else
                	$events_details.="<option value='$holiday_list_array[$y]'>$holiday_list_array[$y]</option>";
                	}
                $events_details.="</select>";
                
                $a_dclass_details='<select name="a_ctype_'.$counter.'[]" id="a_ctype_'.$counter.'"  multiple class="form-control multicbox" > '; 
                	foreach($class_list_array as $ctid => $ctname)
                	{
                	if(in_array($ctid,$class_type_list)==true)
                	$a_dclass_details.="<option value='$ctid' selected='selected'>$ctname</option>";
                	else
                	$a_dclass_details.="<option value='$ctid'>$ctname</option>";
                	}
                $a_dclass_details.="</select>";
                
                $academic_list_details.='<tr '.$bg_color.'>
                        <td nowrap="nowrap" height="30">'.$academic_date_1.'
                        <input type="hidden" name="a_date[]" id="a_date[]" value="'.$academic_date.'"></td>
                		<td>'.$events_details.'</td>
                        <td>'.$a_dclass_details.'</td>
                        <td><input type="text" name="a_comment[]" id="a_comment[]" value="'.$comments.'"  class="form-control" size="20" maxlength="155">
                		<input type="hidden" name="a_id[]" id="a_id[]" value="'.$academic_id.'">

                		</td>
                      </tr>';

                }
                else
                {
                $a_date_1=date('d-m-Y l',strtotime($a_date));
                $a_date_2=date('N',strtotime($a_date));
                //if($a_date_2==6 || $a_date_2==7)
                //$academic_events_temp='Holiday-Weekly';
                //else
                $academic_events_temp='Working';

                $event_list='<select name="a_events[]" id="a_events[]"  class="form-control">';
                for($y=0;$y<sizeof($holiday_list_array??[]);$y++)
                	{
                	if($holiday_list_array[$y]==$academic_events_temp)
                	$event_list.="<option value='$holiday_list_array[$y]' selected='selected'>$holiday_list_array[$y]</option>";
                	else
                	$event_list.="<option value='$holiday_list_array[$y]'>$holiday_list_array[$y]</option>";
                	}
                	$event_list.='</select>';
                	
                $a_dclass_details='<select name="a_ctype_'.$counter.'[]" id="a_ctype_'.$counter.'"  multiple class="form-control multicbox" > '.$class_list_str."</select>";
                
                $academic_list_details.='<tr '.$bg_color.'>
                        <td  nowrap="nowrap">'.$a_date_1.'
                        <input type="hidden" name="a_date[]" id="a_date[]" value="'.$a_date.'"></td>
                	    <td>'.$event_list.'</td>
                        <td>'.$a_dclass_details.'</td>
                        <td><input type="text" name="a_comment[]" id="a_comment[]"  class="form-control" size="20" maxlength="155">
                		</td>
                      </tr>';

                $save_update_flag=1;

                }
                $counter++;
                }//for

                echo $academic_list_details.'</table>';

                if($save_update_flag==1)
                $slabel='Save';
                else
                $slabel='Update';

?>

              </div>
          </div>

          <div class="form-group"  id="f_status">
                                 <div class="col-sm-offset-2 col-sm-10">


                                     <button class="btn btn-danger" name="Submit" type="submit" value="Update"><?PHP echo $slabel ?></button>
               <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                                 </div>
                             </div>

<?PHP } echo $report; ?>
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
  <span id="update_script">  </span>
    <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down']; ?>
   <?PHP if($calendar_month_ref){ ?>
	<script>
	$('.multicbox').multipleSelect({ });
	</script>
   <?PHP } ?> 
  </body>
</html>
