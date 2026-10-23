<?PHP
session_start();
if(empty($_SESSION['empusername_login'])){
  header("location:logout");
  exit();
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

$report='';

$user_id=$_SESSION['empuserid_login'];
$sql_check='SELECT * FROM `authentication_tb` WHERE menu_id=(SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link="staff_special_day_override.php") AND del=1 AND user_id="'.$user_id.'" AND authentication=1';
$result_auth=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_check);
if(mysqli_num_rows($result_auth)==0) {
  header("location:logout");
  exit();
}

/* ---- One-time table fix: add staff_category column + date/category unique key ---- */
try
{
  $db_fix=$GLOBALS["__CIS_MYSQLI"];
  $chk=mysqli_query($db_fix, "SHOW COLUMNS FROM staff_special_day_override LIKE 'staff_category'");
  if(mysqli_num_rows($chk)==0)
  {
    mysqli_query($db_fix, "ALTER TABLE staff_special_day_override ADD COLUMN staff_category INT(11) NOT NULL DEFAULT 0 AFTER id");
  }
  $chk=mysqli_query($db_fix, "SHOW INDEX FROM staff_special_day_override WHERE Key_name='unique_override_date'");
  if(mysqli_num_rows($chk)>0)
  {
    mysqli_query($db_fix, "ALTER TABLE staff_special_day_override DROP INDEX unique_override_date");
  }
  $chk=mysqli_query($db_fix, "SHOW INDEX FROM staff_special_day_override WHERE Key_name='unique_override_date_category'");
  if(mysqli_num_rows($chk)==0)
  {
    mysqli_query($db_fix, "ALTER TABLE staff_special_day_override ADD UNIQUE KEY unique_override_date_category (override_date, staff_category)");
  }
}
catch(mysqli_sql_exception $e)
{
  // Table fix failed (e.g. no ALTER permission) - run the SQL manually in phpMyAdmin
}
/* ---- End table fix ---- */

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'] ?? '';
  // Leave & Permission Lock: the date posted AND the stored date of the override being edited / deleted decide; a locked payroll period (or a lock / period that cannot be verified) refuses the change
  require_once(dirname(__FILE__) . '/leave_lock_lib.php');
  $plock=cis_plock_guard_special_day($GLOBALS["__CIS_MYSQLI"]);
  $plock_blocked=!$plock['ok'];
  if($plock_blocked)
  {
       $report=cis_plock_alert($plock['message']);
       cis_plock_log_blocked('special day override',$plock);
  }
  if(($_SESSION['check_form_submit'] ?? '')!=$form_reset && !$plock_blocked)
  {
    $_SESSION['check_form_submit']=$form_reset;

    /* ---------------- DELETE ---------------- */
    if(($_POST['delete'] ?? '')=='Confirm')
    {
      $override_id=isset($_POST['delete_override_id']) ? intval($_POST['delete_override_id']) : 0;
      $sql_query='DELETE FROM staff_special_day_override WHERE id = '.$override_id;
      $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
      $affected_rows=mysqli_affected_rows($GLOBALS["__CIS_MYSQLI"]);

      if($result && $affected_rows > 0)
      {
        $report='<div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Override deleted...</div><script>setTimeout(function(){window.location.href=window.location.pathname;}, 1500);</script>';
        $log_object=array($url_ref, 'Delete', 'Successful', $override_id, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
        insert_log($log_object);
      }
      else
      {
        $report='<div class="alert alert-block alert-danger fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Wrong!</strong> ID not found or already deleted.</div>';
        $log_object=array($url_ref, 'Delete', 'Unsuccessful', $override_id, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
        insert_log($log_object);
      }
    }
    /* ---------------- SAVE (Add / Edit) ---------------- */
    else if(($_POST['Submit'] ?? '')=='Save')
    {
      $override_date=$_POST['override_date'] ?? '';
      $day_name=$_POST['day_name'] ?? '';
      $in_time=$_POST['in_time'] ?? '';
      $out_time=$_POST['out_time'] ?? '';
      $description=$_POST['description'] ?? '';
      $override_id=$_POST['override_id'] ?? 'Add New';
      $staff_categories=$_POST['staff_category'] ?? array();
      if(!is_array($staff_categories)) $staff_categories=array();

      if($override_date && $in_time && $out_time && count($staff_categories)>0)
      {
        $override_date=date('Y-m-d',strtotime($override_date));
        $day_name=addslashes($day_name);
        $in_time=addslashes($in_time);
        $out_time=addslashes($out_time);
        $description=addslashes($description);
        $result=false;

        if($override_id=='Add New')
        {
          $result=true;
          foreach($staff_categories as $staff_category)
          {
            $staff_category=intval($staff_category);
            $chk_sql='SELECT id FROM staff_special_day_override WHERE override_date="'.$override_date.'" AND staff_category="'.$staff_category.'"';
            $chk_result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $chk_sql);

            if(mysqli_num_rows($chk_result)>0)
            {
              $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Error!</strong> Override already exists for this category on this date. Please delete the existing one first.</div>';
              $result=false;
              break;
            }

            $sql="INSERT INTO staff_special_day_override(staff_category, override_date, day_name, in_time, out_time, description, created_dt, created_ip, created_by) VALUES ('$staff_category','$override_date','$day_name','$in_time','$out_time','$description', '$a_user_dt', '$a_user_ip', '$a_username')";
            $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
            if(!$result) break;
          }
        }
        else if(is_numeric($override_id))
        {
          // Remove only the row being edited + rows of the selected categories on this date
          $cat_list=implode(',', array_map('intval', $staff_categories));
          $sql='DELETE FROM staff_special_day_override WHERE id='.intval($override_id).' OR (override_date="'.$override_date.'" AND staff_category IN ('.$cat_list.'))';
          mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);

          $result=true;
          foreach($staff_categories as $staff_category)
          {
            $staff_category=intval($staff_category);
            $sql="INSERT INTO staff_special_day_override(staff_category, override_date, day_name, in_time, out_time, description, created_dt, created_ip, created_by) VALUES ('$staff_category','$override_date','$day_name','$in_time','$out_time','$description', '$a_user_dt', '$a_user_ip', '$a_username')";
            $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
            if(!$result) break;
          }
        }

        if($result)
        {
          $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Override saved...</div><script>setTimeout(function(){window.location.href=window.location.pathname;}, 2000);</script>';
          $log_object=array($url_ref,'Save','Successful',$override_date,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
          insert_log($log_object);
        }
        else
        {
          if($report=='')
          {
            $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Please try again...</div>';
          }
          $log_object=array($url_ref,'Save','Unsuccessful',$override_date,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
          insert_log($log_object);
        }
      }
      else
      {
        $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Error!</strong> Please select category, date, IN time and OUT time.</div>';
      }
    }
  }
}
else
{
  $bs_post_data = print_r($_REQUEST, true);
  $bs_post_data = addslashes($bs_post_data);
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
      <div class="modal fade" id="deleteModal" tabindex="-1" role="dialog" aria-labelledby="deleteModalLabel" aria-hidden="true">
      <div class="modal-dialog">
      <div class="modal-content">
      <div class="modal-header">
      <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
      <h4 class="modal-title">Confirm Delete</h4>
      </div>
      <div class="modal-body">
      Are you sure you want to delete this special day override?
      </div>
      <div class="modal-footer">
      <button data-dismiss="modal" class="btn btn-default" type="button">Cancel</button>
      <input type="hidden" id="delete_override_id" name="delete_override_id" value=""/>
      <button class="btn btn-danger" type="submit" value="Confirm" name="delete" >Delete</button>
      </div>
      </div>
      </div>
      </div>

    <div class="col-sm-4">
      <section class="panel">
      <header class="panel-heading">
      <strong>Add/Edit Special Day Override</strong>
      </header>
      <div class="col-sm-12">
      <div class="form">
      <div class="form-group ">
      <label  class="control-label col-sm-12">
      Category <span style="color:red;">*</span>
      </label>
      <div class="col-sm-12" style="max-height: 200px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; border-radius: 4px;">
        <?PHP
        $sql_category='SELECT * FROM edu_setup_tb WHERE category="Category" AND del!=0 ORDER BY category_order ASC';
        $result_category=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_category);
        while(($row_category=mysqli_fetch_array($result_category))!=false)
        {
          $cat_id=$row_category['id'];
          $cat_name=stripslashes($row_category['category_name'] ?? '');
          echo '<div style="margin-bottom: 8px;">
            <label style="display: inline-block; margin-bottom: 0;">
              <input type="checkbox" name="staff_category[]" value="'.$cat_id.'" class="staff-category-checkbox" />
              '.htmlentities($cat_name,ENT_QUOTES).'
            </label>
          </div>';
        }
        ?>
      </div>
      </div>

      <div class="form-group ">
      <label  class="control-label col-sm-12">
      Override Date <span style="color:red;">*</span>
      </label>
      <div class="col-sm-12">
        <input type="text" class="form-control" id="override_date" name="override_date" placeholder="Select Date" />
      </div>
      </div>

      <div class="form-group ">
      <label  class="control-label col-sm-12">
      Day Name
      </label>
      <div class="col-sm-12">
        <input type="text" class="form-control" id="day_name" name="day_name" readonly />
      </div>
      </div>

      <div class="form-group ">
      <label  class="control-label col-sm-12">
      IN Time (HH:MM) <span style="color:red;">*</span>
      </label>
      <div class="col-sm-12">
        <input type="text" class="form-control" id="in_time" name="in_time" placeholder="08:00" />
      </div>
      </div>

      <div class="form-group ">
      <label  class="control-label col-sm-12">
      OUT Time (HH:MM) <span style="color:red;">*</span>
      </label>
      <div class="col-sm-12">
        <input type="text" class="form-control" id="out_time" name="out_time" placeholder="17:00" />
      </div>
      </div>

      <div class="form-group ">
      <label  class="control-label col-sm-12">
      Description (Optional)
      </label>
      <div class="col-sm-12">
        <textarea class="form-control" id="description" name="description" rows="3" placeholder="e.g., Emergency closure, Special event"></textarea>
      </div>
      </div>

      <div class="form-group">
      <div class="col-sm-12">
        <input type="hidden" id="override_id" name="override_id" value="Add New" />
        <input type="hidden" name="form_reset" value="<?php echo date('YmdHis'); ?>" />
        <button type="submit" class="btn btn-success" name="Submit" value="Save" id="saveBtn">Save Override</button>
        <button type="button" class="btn btn-default" onclick="resetForm()">Clear</button>
      </div>
      </div>

      </div>
      </div>
      </section>
    </div>

    <div class="col-sm-8" id="form_details_pane">
      <style>
        .ovr-month{border:1px solid #e3e8ef;border-radius:6px;margin:0 10px 10px 10px;overflow:hidden;}
        .ovr-month-head{background:#f5f8fc;padding:10px 14px;cursor:pointer;display:flex;justify-content:space-between;align-items:center;user-select:none;}
        .ovr-month-head:hover{background:#eaf1f9;}
        .ovr-month-title{font-weight:600;font-size:14px;color:#1f3b5b;}
        .ovr-month-title .ovr-arrow{display:inline-block;width:14px;transition:transform .2s;}
        .ovr-month.open .ovr-arrow{transform:rotate(90deg);}
        .ovr-month-count{font-size:12px;color:#5b6b7d;}
        .ovr-month-count .badge{background:#1f5f9e;margin-left:6px;}
        .ovr-month-body{display:none;border-top:1px solid #e3e8ef;}
        .ovr-month.open .ovr-month-body{display:block;}
        .ovr-month-body table{margin-bottom:0;}
        .ovr-date-cell{font-weight:700;vertical-align:middle !important;}
        .ovr-table tr.ovr-g0 td{background:#ffffff;}
        .ovr-table tr.ovr-g1 td{background:#eef5ff;}
        .ovr-table tr.ovr-g0 td.ovr-date-cell{background:#f1f4f8;border-left:5px solid #1f5f9e;color:#1f3b5b;}
        .ovr-table tr.ovr-g1 td.ovr-date-cell{background:#d9e8fb;border-left:5px solid #2e9e6a;color:#1f3b5b;}
        .ovr-table tr.ovr-first td{border-top:2px solid #9bb8d9 !important;}
        .ovr-table tbody tr:first-child td{border-top:0 !important;}
        .ovr-empty{padding:20px;text-align:center;color:#888;}
      </style>
      <section class="panel">
      <header class="panel-heading">
      <strong>Special Day Overrides</strong>
      <button type="button" class="btn btn-sm btn-success" style="float:right; margin-right:10px;" onclick="addNewOverride()" title="Add new special day override">
        <i class="icon-plus"></i> Add Override
      </button>
      </header>
      <div style="padding-top:10px;">
      <?PHP
      // Load all overrides with category name in one query, grouped by month -> date
      $months=array();
      $sql="SELECT o.*, e.category_name FROM staff_special_day_override o LEFT JOIN edu_setup_tb e ON e.id=o.staff_category ORDER BY o.override_date DESC, e.category_order ASC";
      $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
      while(($row=mysqli_fetch_array($result))!=false)
      {
        $mkey=date('Y-m', strtotime($row['override_date']));
        $months[$mkey][$row['override_date']][]=$row;
      }

      // Safe values for the Edit button (quotes will not break JavaScript)
      $js=function($v){ return htmlspecialchars(json_encode((string)$v), ENT_QUOTES); };

      if(count($months)==0)
      {
        echo '<div class="ovr-empty">No special day overrides added yet.</div>';
      }

      $m_index=0;
      foreach($months as $mkey=>$dates)
      {
        $m_index++;
        $month_label=date('F Y', strtotime($mkey.'-01'));
        $total_rows=0;
        foreach($dates as $d) $total_rows+=count($d);
        $open_class=($m_index==1) ? ' open' : '';   // latest month opens by default

        echo '<div class="ovr-month'.$open_class.'" id="ovr_'.$mkey.'">';
        echo '<div class="ovr-month-head" onclick="toggleOvrMonth(\'ovr_'.$mkey.'\')">';
        echo '<span class="ovr-month-title"><span class="ovr-arrow">&#9656;</span> '.$month_label.'</span>';
        echo '<span class="ovr-month-count">'.count($dates).' date(s)<span class="badge">'.$total_rows.' override(s)</span></span>';
        echo '</div>';
        echo '<div class="ovr-month-body"><div class="table-responsive"><table class="table table-hover ovr-table">';
        echo '<thead><tr><th>Date</th><th>Day</th><th>Category</th><th>IN Time</th><th>OUT Time</th><th>Description</th><th>Created By</th><th>Action</th></tr></thead><tbody>';

        $g_index=0;
        foreach($dates as $date=>$rows)
        {
          $g_class='ovr-g'.($g_index%2);   // alternate colour for each date
          $g_index++;
          $first=true;
          foreach($rows as $row)
          {
            $row_override_id=intval($row['id']);
            $row_category_id=intval($row['staff_category']);
            $category_name=stripslashes($row['category_name'] ?? '');
            $row_day=stripslashes($row['day_name'] ?? '');
            $row_in=$row['in_time'] ?? '';
            $row_out=$row['out_time'] ?? '';
            $row_desc=stripslashes($row['description'] ?? '');
            $row_created_by=$row['created_by'] ?? '';

            echo '<tr class="'.$g_class.($first ? ' ovr-first' : '').'">';
            if($first)
            {
              echo '<td class="ovr-date-cell" rowspan="'.count($rows).'">'.date('d-m-Y', strtotime($date)).'</td>';
              echo '<td class="ovr-date-cell" rowspan="'.count($rows).'">'.htmlspecialchars($row_day, ENT_QUOTES).'</td>';
              $first=false;
            }
            echo '<td>'.htmlspecialchars($category_name, ENT_QUOTES).'</td>';
            echo '<td>'.htmlspecialchars($row_in, ENT_QUOTES).'</td>';
            echo '<td>'.htmlspecialchars($row_out, ENT_QUOTES).'</td>';
            echo '<td>'.htmlspecialchars($row_desc, ENT_QUOTES).'</td>';
            echo '<td>'.htmlspecialchars($row_created_by, ENT_QUOTES).'</td>';
            echo '<td style="white-space:nowrap;">
              <button type="button" class="btn btn-sm btn-info" onclick="editOverride('.$row_override_id.', '.$js($category_name).', '.$js($date).', '.$js($row_day).', '.$js($row_in).', '.$js($row_out).', '.$js($row_desc).', '.$row_category_id.')">Edit</button>
              <button type="button" class="btn btn-sm btn-danger" data-toggle="modal" data-target="#deleteModal" onclick="setDeleteId('.$row_override_id.')">Delete</button>
            </td>';
            echo '</tr>';
          }
        }
        echo '</tbody></table></div></div></div>';
      }
      ?>
      </div>
      </section>
      <script>
        function toggleOvrMonth(id){
          var el=document.getElementById(id);
          if(el){ el.classList.toggle('open'); }
        }
      </script>
    </div>

    </form>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker']; ?>
   <script src="staff_special_day_override.js" type="text/javascript"></script>
  </body>
</html>
