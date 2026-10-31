<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;   // stop here: without exit the page went on and ran its queries for requests without a session
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
require_once(dirname(__FILE__) . '/stipend_payroll_lib.php');
$stipend_log_ctx=array($a_user_dt,$a_user_ip,$a_user_os,$a_username);
$stipend_method=($_SERVER['REQUEST_METHOD']=='POST') ? 'Generate' : 'View';
// Only users who hold the stipend payroll right may open this page: its live rule, strict - while it has no enabled menu row (the stipend menu is disabled)
// only Global accounts pass, as for stipend_generate_payroll_more.php, which it calls. Refused before any query, form handling or output (audit entry).
if(!cis_admin_page_allowed('stipend_generate_payroll.php', true))
{
cis_stipend_log_blocked('Denied',$_SERVER['REQUEST_METHOD'].' (no stipend payroll permission)',$stipend_log_ctx,'stipend_generate_payroll.php',$stipend_method);
if(headers_sent()) echo '<script>window.location="welcome.php";</script>'; else header("location:welcome.php");
exit;
}

$report='';
$search_category=array();
$stipend_open_categories=array();   // the selected categories that are listed for generation (a completed category of the month is left out)
$stipend_blocked=false;             // a refused generation request: nothing is listed
// the completion status of the stipend payroll: when it cannot be read no month is offered (and nothing can be generated)
$stipend_probe=cis_stipend_month_state($GLOBALS["__CIS_MYSQLI"],date('Y-m-01'));
if($stipend_probe['error'])
$report.='<div class="alert alert-danger">The completion status of the stipend payroll could not be read: no month can be generated.</div>';

if($_SERVER['REQUEST_METHOD']=='POST'){
  // the form is checked before anything else (stipend_payroll_lib.php): categories of the page's list, a month the page offers, register numbers of letters
  // and digits; the values are bound as statement parameters below. A refused form is logged and nothing is listed.
  $stipend_bad=cis_stipend_page_invalid_param($_POST,cis_stipend_page_categories($GLOBALS["__CIS_MYSQLI"]),date('Y-m-01',strtotime(ATT_MONTH_FROM)),date('Y-m-01'));
  if($stipend_bad!=='')
  {
  $stipend_v=$_POST[$stipend_bad];
  if(is_array($stipend_v)) $stipend_v='array: '.implode(',',array_filter($stipend_v,'is_string'));
  cis_stipend_log_blocked('Unsuccessful','invalid '.$stipend_bad.': '.cis_stipend_log_value($stipend_v),$stipend_log_ctx,'stipend_generate_payroll.php');
  $report.='<div class="alert alert-danger">Not generated: invalid request ('.$stipend_bad.').</div>';
  $payroll_month='';
  $g_staff_list='';
  $stipend_blocked=true;
  }
  else
  {
  $search_category=isset($_POST['search_category']) ? array_values($_POST['search_category']) : array();
  $payroll_month=(string)($_POST['payroll_month'] ?? '');
  $g_staff_list=(string)($_POST['g_staff_list'] ?? '');
  $stipend_open_categories=$search_category;
  if(($_POST['Submit'] ?? '')=='Generate' && $search_category && $payroll_month)
  {
  // a completed stipend period is not generated: a completed month is refused as a whole, a completed category of the month is left out (audit entries)
  $stipend_ref=substr($payroll_month,3,4).'-'.substr($payroll_month,0,2).'-01';
  $stipend_label=date('F Y',strtotime($stipend_ref));
  $stipend_state=cis_stipend_month_state($GLOBALS["__CIS_MYSQLI"],$stipend_ref);
  $stipend_what=$stipend_ref.' categories '.cis_stipend_log_value(implode(',',$search_category));
  if($stipend_state['error'] || $stipend_state['month'])
  {
  cis_stipend_log_blocked('Closed',$stipend_what.($stipend_state['error'] ? ' (status unreadable)' : ' (month completed)'),$stipend_log_ctx,'stipend_generate_payroll.php');
  $report.='<div class="alert alert-danger">Not generated: '.($stipend_state['error'] ? 'the completion status of the stipend payroll of '.$stipend_label.' could not be read.' : 'the stipend payroll of '.$stipend_label.' is completed.').'</div>';
  $stipend_open_categories=array();
  $stipend_blocked=true;
  }
  else
  {
  $stipend_done=array_values(array_filter($search_category,function($c) use ($stipend_state){ return cis_stipend_type_in($c,$stipend_state['types']); }));
  if($stipend_done)
  {
  $stipend_open_categories=array_values(array_diff($search_category,$stipend_done));
  cis_stipend_log_blocked('Closed',$stipend_ref.' categories '.cis_stipend_log_value(implode(',',$stipend_done)).' (category completed, not listed)',$stipend_log_ctx,'stipend_generate_payroll.php');
  $report.='<div class="alert alert-'.($stipend_open_categories ? 'warning' : 'danger').'">'.($stipend_open_categories ? 'Not listed' : 'Not generated').': the stipend payroll of '.$stipend_label.' is completed for '.htmlspecialchars(implode(', ',$stipend_done)).'.</div>';
  if(!$stipend_open_categories) $stipend_blocked=true;
  }
  }
  }
  if(!$stipend_blocked)
  {
 $postdata=addslashes(implode(',',$search_category).' __ '.$payroll_month);
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Generate','Successful',$postdata,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
  }
}
else {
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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>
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
.progress-striped{ height:25px; margin-bottom: 3px;}
.ms-drop ul > li label {
    margin: 0px;
    padding: 3px 5px;
}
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

      <section class="panel">
      <div class="panel-body">
<div class="form">

  <div class="form-group ">
    <label  class="control-label col-sm-2"> Month </label>
    <div class="col-sm-3">
     <select name="payroll_month" id="payroll_month"  class="form-control" required onchange="this.form.submit()" >
       <option value="">-Select Month-</option>
     <?PHP
     $payroll_month_ref='';
     $pFrom=strtotime(date('Y-m').'-01');
     $pTo=strtotime(ATT_MONTH_FROM); 
     $pCurrent=date('Y-m-d',$pFrom);
     for($m=$pFrom;$m>=$pTo;$m=strtotime(date('Y-m-d',strtotime($pCurrent.' -1 month'))))
     {
      $pCurrent=date('Y-m-d',$m); 
      $year_list_1=date('Y',$m);
      $month_list_1=date('m',$m);
      $month_start_date=$pCurrent; 
      $pmonth_start_date=date('Y-m-d',strtotime($month_start_date));

// a completed month (its 'Salary' row) is not offered, nor a month whose completion status cannot be read; a month with a completed category is marked
$stipend_mstate=cis_stipend_month_state($GLOBALS["__CIS_MYSQLI"],$pmonth_start_date);
if(!$stipend_mstate['error'] && !$stipend_mstate['month']){
      $generated_color='';
      if($stipend_mstate['types'])
      {
      $generated_color='style="background-color:#96CD6D;"';
      }

      if(ATT_MONTH_SHOW=='1')
           $mlabel=date('F Y',strtotime($month_start_date));
      else
      {
           $mlabel=date('F',strtotime($month_start_date."-1 month")).' - '.date('F Y',strtotime($month_start_date));
           if(date('m',strtotime($month_start_date))=='01')
           $mlabel=date('M y',strtotime($month_start_date."-1 month")).' - '.date('F Y',strtotime($month_start_date));
      }
      if($payroll_month==$month_list_1.'-'.$year_list_1)
      {
        $payroll_month_ref=date('Y-m-d',strtotime($month_start_date));
        echo '<option value = "'.$month_list_1.'-'.$year_list_1.'" '.$generated_color.' selected="selected" title="'.$payroll_month_ref.'">'.$mlabel.'</option>';
      }
      else
      echo '<option value = "'.$month_list_1.'-'.$year_list_1.'" '.$generated_color.'  >'.$mlabel.'</option>';

}
      }
      ?>
     </select>


  </div>
  </div>

    <?PHP if($payroll_month_ref){ ?>

        <div class="form-group ">
        <label  class="control-label col-sm-2">
        Category
        </label>
        <div class="col-sm-3">
          <select name="search_category[]" id="search_category" multiple class="form-control"  required>
          <?PHP
          
          
          $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
        $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
        $row_c_academic=mysqli_fetch_array($result_c_academic);
        $academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
        $academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
        $academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year']; 
        
        $ug_ac_year=$row_c_academic['ug_academic_year'];;
        $pg_ac_year=$row_c_academic['pg_academic_year'];
        
        echo '<optgroup label="UG '.$academic_year_array['U.G']['regular'].'" >';
        $ug_option="ug_5_".$ug_ac_year;
        $selected="";
        if(in_array($ug_option,$search_category)==true)
        {
           $selected="selected";
        }
         echo '<option value="'.$ug_option.'" '.$selected.'>CRRI</option>';    
        echo '</optgroup>';
        
        $pg_options_array=array("I Year-PG"=>"pg_1_$pg_ac_year","II Year-PG"=>"pg_2_$pg_ac_year","III Year-PG"=>"pg_3_$pg_ac_year");
        
        echo '<optgroup label="PG '.$academic_year_array['P.G']['regular'].'" >';
        foreach($pg_options_array as $pgy=>$pgv)
        {
           $selected="";
            if(in_array($pgv,$search_category)==true)
            {
               $selected="selected";
            } 
            echo '<option value="'.$pgv.'" '.$selected.'>'.$pgy.'</option>';
        }
        
        // <option value="pg_2_'.$pg_ac_year.'" >II Year-PG</option>
        // <option value="pg_3_'.$pg_ac_year.'" >III Year-PG</option>
        echo '</optgroup>';
        
          
          $generated_cat_list='';
        //   $sql_student="Select DISTINCT(B.id),B.category_name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1 AND (A.releaving_date > '$payroll_month_ref' OR A.releaving_date='0000-00-00') AND B.category='Category'  ORDER BY B.category_order ASC";
        //   $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
        //   while(($rows_student=mysqli_fetch_array($result_student))!=false)
        //   {
        //   $class_course_id=$rows_student[0];
        //   $class_course_ref=$rows_student[1];


        //   if(mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM  staff_payroll_log WHERE del=1 AND payroll_month="'.$payroll_month_ref.'" AND payroll_type="'.$class_course_id.'"'))>0)
        //   $generated_cat_list.=" value=='$class_course_id' ||";

        //   if(in_array($class_course_id,$search_category)==true)
        //   echo "<option value='".$class_course_id."' selected>".$class_course_ref."</option>";
        //   else
        //   echo "<option value='".$class_course_id."' >".$class_course_ref."</option>";
        //   }

       ?>
       </select>




        </div>
      </div>
      
       <div class="form-group " >
        <label  class="control-label col-sm-2">
        Register No
        </label>
        <div class="col-sm-3">
            <textarea name="g_staff_list"  class="form-control"><?PHP echo htmlspecialchars((string)$g_staff_list, ENT_QUOTES, 'UTF-8') ?></textarea>
            
        </div>
      </div>
            
            

<?PHP
//  echo $payroll_month_ref;
if($_POST['Submit']=='Generate' && sizeof($stipend_open_categories)>0 && $payroll_month_ref && !$stipend_blocked)
{
   
    $firstDayDateTime = new DateTime($payroll_month_ref);

// Get the last day of the month
$lastDayOfMonth = $firstDayDateTime->format('Y-m-t');

// $lastDayOfMonth =date('Y-m-d');

// the Register No filter: one placeholder per register number (checked above), the numbers bound as statement parameters
$student_search_list=array();
  if($g_staff_list){
      $stf_list=explode(',',$g_staff_list);
      foreach($stf_list as $s_stid){
          $s_stid=trim($s_stid);
          if($s_stid){
              $student_search_list[]=$s_stid;
          }
          
      }
  }
$student_search_ph=$student_search_list ? " AND (".implode(' OR ',array_fill(0,count($student_search_list),'A.register_no=?')).")" : '';
    
  $search_input_list='';
  $search_details_input_list='
  <input type="hidden" id="pmonth" name="pmonth" value="'.strtotime($payroll_month_ref).'"/>
  <input type="hidden" id="tmonth" name="tmonth" value="'.strtotime($lastDayOfMonth).'"/>
  <input type="hidden" name="s_cate" id="s_cate" value="'.htmlspecialchars(implode(',',$stipend_open_categories), ENT_QUOTES, 'UTF-8').'" />';
  foreach($stipend_open_categories as $course)
  {
      
      $course_details=explode('_',$course);
      
      $course_name=$course_details[0];
      $current_year=$course_details[1];
      $course_acyear=$course_details[2];
      
      // each student is listed with the academic year of its own category (s_acyear[], read by generatePayroll() for that student): UG and PG categories
      // can have different academic years, and the endpoint looks the student's record up by that year
      if($course_name=='ug')
      {
          $course_id_res=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT id FROM `basic_setup_course_tb` WHERE course_name='U.G' AND del=1"));
          $course_id=$course_id_res[0];
          
          $stmt_params=array_merge(array((string)$course_id,$course_acyear,$current_year,$payroll_month_ref),$student_search_list);   // bound as text, as the quoted literals were
          $stmt_sub=mysqli_prepare($GLOBALS["__CIS_MYSQLI"], "SELECT A.register_no FROM student_academic_tb AS A INNER JOIN student_profile_tb AS B ON A.register_no=B.register_no WHERE A.del=1 AND B.del=1 AND A.course_id=? AND A.academic_year=?  AND A.current_year=? AND (B.releaving_date='0000-00-00' OR B.releaving_date>?) ".$student_search_ph."  ORDER BY A.academic_year DESC, A.register_no ASC");
          mysqli_stmt_bind_param($stmt_sub, str_repeat('s',count($stmt_params)), ...$stmt_params);
          mysqli_stmt_execute($stmt_sub);
          $result_sub=mysqli_stmt_get_result($stmt_sub);
          while(($row_section=mysqli_fetch_array($result_sub))!=false)
          {
              $sid=trim($row_section[0]);
            //   echo $sid."-".$course_name."<br>";
              
              $search_details_input_list.='
                <input type="hidden" name="s_student[]" value="'.htmlspecialchars($sid, ENT_QUOTES, 'UTF-8').'" /><input type="hidden" name="s_acyear[]" value="'.htmlspecialchars($course_acyear, ENT_QUOTES, 'UTF-8').'" />';
                
          }
      }
      
      if($course_name=='pg')
      {
          
          $course_id_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT id FROM `basic_setup_course_tb` WHERE course_name='P.G' AND del=1");
          
          $course_id_list=array();
          while(($course_id_res=mysqli_fetch_array($course_id_sel))!=false)
          {
              $course_id_list[]=(string)$course_id_res[0];
          }
          
          $course_id_ph=$course_id_list ? ' AND ('.implode(' OR ',array_fill(0,count($course_id_list),'A.course_id=?')).')' : '';
          
          
          $stmt_params=array_merge(array($course_acyear,$current_year),$course_id_list,array($payroll_month_ref),$student_search_list);
          $stmt_sub=mysqli_prepare($GLOBALS["__CIS_MYSQLI"], "SELECT A.register_no FROM student_academic_tb AS A INNER JOIN student_profile_tb AS B ON A.register_no=B.register_no WHERE A.del=1 AND B.del=1 AND A.academic_year=?  AND A.current_year=?  ".$course_id_ph." AND (B.releaving_date='0000-00-00' OR B.releaving_date>?) ".$student_search_ph." ORDER BY A.academic_year DESC, A.register_no ASC");
          mysqli_stmt_bind_param($stmt_sub, str_repeat('s',count($stmt_params)), ...$stmt_params);
          mysqli_stmt_execute($stmt_sub);
        //   echo $sql_sub;
          $result_sub=mysqli_stmt_get_result($stmt_sub);
          while(($row_section=mysqli_fetch_array($result_sub))!=false)
          {
              $sid=trim($row_section[0]);
              
            //   echo $sid."-".$course_name."<br>";
              
              $search_details_input_list.='
                <input type="hidden" name="s_student[]" value="'.htmlspecialchars($sid, ENT_QUOTES, 'UTF-8').'" /><input type="hidden" name="s_acyear[]" value="'.htmlspecialchars($course_acyear, ENT_QUOTES, 'UTF-8').'" />';
          }
          
      }
      
      
  }

}

  ?>
      <div class="form-group " id="generate_btn"
      <?PHP  if($search_details_input_list) echo "style='display:none;'"; ?> >
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-3">
        <button type="submit" name="Submit" value="Generate" class="btn btn-lg btn-danger">Generate</button> </div>
      </div>


<div class="form-group ">

    <div class="col-sm-12 att_report_span" id="att_report_span" style="display:none;">
      <?PHP
          if($search_details_input_list)
          echo '
          <table border="0" cellpadding="0" cellspacing="0" class="table table-bordered" id="payroll" >
          <thead>
          <tr>
          <th height="30" width="30">S.No</th>
          <th width="100" nowrap>Register No</th>
          <th width="200">Student Name</th>
          
          <th width="40">T.D</th>
          <th width="40">W.D</th>
          <th width="40">Pr</th>
          <th width="40">Ab</th>
          <th width="40">La</th>
          <th width="40">Pe</th>
          
          <th width="40">Le</th>
          <th width="40">LOP</th>
          
          <th width="40">%</th>
          
          </tr>
          </thead>
          <tbody> </tbody></table>';
      ?>
    </div>
<?PHP if($search_details_input_list){ echo $search_details_input_list; ?>
  <label  class="control-label col-sm-2"> </label>
  <div class="col-sm-6" id="gen-container">
     <div class="progress progress-striped active progress-sm">
       <div id="progress_counter" class="progress-bar progress-bar-success" role="progressbar" aria-valuenow="45" aria-valuemin="0" aria-valuemax="100" style=" width: 1%" > </div>
       </div>
       <p  id="gen-text">0/0 Generated...</p>
  </div>
  
  <div class="col-sm-1" >
<button id="generated_last_id" value="0" onclick="generatePayroll(this.value)" class="btn btn-default btn-xs" type="button" style="display:none;">Refresh</button>
  </div>
  <?PHP } ?>
    </div>
 <?PHP
 } ?>
    </div>
    </div>
      </section>
    </div>


    </form>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span>
   <?PHP 
    echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down']; ?>
   <script>

   $(function(){
     $('#search_category').change(function(){}).multipleSelect({
       <?PHP if($generated_cat_list)
       {
         $generated_cat_list=substr($generated_cat_list,0,-2);
         echo "styler: function(value) {
                    if ($generated_cat_list) {
                        return 'background-color: #96CD6D;';
                    }
                }";
       }


       ?>

          });
   });
   <?PHP if($search_details_input_list) echo "$(document).ready(function() { generatePayroll(0); $('#gen-container').css('display','block'); });"; ?>

   function generatePayroll(i)
   {
     i=parseInt(i);
     var s_staff=document.getElementsByName('s_student[]');
     var s_acyear=document.getElementsByName('s_acyear[]');   // the academic year of each student's own category (UG and PG years can differ)
    //  console.log(s_staff);
     var s_cate=document.getElementById('s_cate').value;
     var pmonth=document.getElementById('pmonth').value;
     var tmonth=document.getElementById('tmonth').value;
     var ac_year=(i<s_acyear.length) ? s_acyear[i].value : '';
     var slength=s_staff.length;
     var precentage=0;
     $('#generated_last_id').val(i);
     $('#gen-text').html(i+' of '+slength+' Generated...');
     if(slength>0)
     {
       var sid=i;
       if(sid==0)
       sid=0.5;
     $('#progress_counter').css('width',parseInt((sid/slength)*100)+'%');
     }
     if(i<slength && s_staff[i].value){
     $.ajax({
     type:"GET",
     url:"stipend_generate_payroll_more.php?pmonth="+pmonth+"&ac_year="+ac_year+"&tmonth="+tmonth+"&id="+i+"&s_staff="+s_staff[i].value+"&flag=1",
     cache:false,
     success:function(responseText)
       {
        //   console.log(responseText);
       var obj = JSON.parse(responseText);
       precentage=parseInt(i/slength);
       $(obj[0]).appendTo("table#payroll");
       $('#generated_last_id').css("display","none");
       generatePayroll(i+1);
       },
       error: function (jqXhr, textStatus, errorMessage) {
              $('#generated_last_id').css("display","block");
       }
     });
   } else if (i<slength && s_staff[i].value=='') {
     generatePayroll(i+1);
   }
   else {
     callCupdate();
   }
   }
   function callCupdate()
   {

      var s_cate=document.getElementById('s_cate').value;
      var pmonth=document.getElementById('pmonth').value;
      var tmonth=document.getElementById('tmonth').value;
      $('#gen-text').html('Updating please wait...');
     $.ajax({
     type:"GET",
     url:"stipend_generate_payroll_more.php?pmonth="+pmonth+"&tmonth="+tmonth+"&s_cate="+s_cate+"&flag=2",
     cache:false,
     success:function(responseText)
       {
         $('#att_report_span').css('display','block');
         $('#generate_btn').css('display','block');
         $('#gen-container').css('display','none');
       }
     });
   }
   </script>

  </body>
</html>
