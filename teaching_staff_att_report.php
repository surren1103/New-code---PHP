<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // the same page right sidebar.php applies, now before any lookup below runs
require_once(dirname(__FILE__) . '/teaching_staff_att_report_lib.php');

/* Staff filter: the employees the report would list for the chosen categories and dates (read-only JSON for the Staff drop-down). */
if($_SERVER['REQUEST_METHOD']=='GET' && ($_GET['staff_list'] ?? '')==='1')
{
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
  $tsar_rows=cis_tsar_eligible($GLOBALS["__CIS_MYSQLI"],$_GET['cat'] ?? array(),cis_tsar_date($_GET['from'] ?? ''),cis_tsar_date($_GET['to'] ?? ''));
  echo json_encode(array('ok'=>true,'staff'=>$tsar_rows));
  exit;
}
$tsar_cats=array(); $tsar_eligible=array(); $tsar_sel=array('restrict'=>false,'ids'=>array(),'ignored'=>0,'error'=>''); $tsar_posted=array(); $tsar_log='';

if($_SERVER['REQUEST_METHOD']=='POST'){
  $search_category=$_POST['search_category'];
  $report_type=$_POST['report_type'];
  $from_date_ref=$_POST['from_date'];
  $to_date_ref=$_POST['to_date'];
  // optional Staff filter: narrows the report to the ticked employees; nothing ticked (or everybody ticked) = the report exactly as before
  $tsar_cats=cis_tsar_category_ids($search_category);
  $tsar_eligible=cis_tsar_eligible($GLOBALS["__CIS_MYSQLI"],$tsar_cats,cis_tsar_date($from_date_ref),cis_tsar_date($to_date_ref));
  $tsar_sel=cis_tsar_parse_selection($_POST['search_staff'] ?? null,$tsar_eligible);
  if(is_array($_POST['search_staff'] ?? null)) { foreach($_POST['search_staff'] as $tsar_v) { if(is_string($tsar_v) && ctype_digit($tsar_v)) $tsar_posted[(int)$tsar_v]=true; } }
  $tsar_log=$tsar_sel['restrict'] ? ' __ staff='.count($tsar_sel['ids']).' selected ('.implode(',',$tsar_sel['ids']).')' : '';
  if($tsar_sel['error']) $report=cis_tsar_alert('err','<strong>Not generated.</strong> '.htmlspecialchars($tsar_sel['error'],ENT_QUOTES));
  elseif($tsar_sel['ignored']>0) $report=cis_tsar_alert('warn','<strong>Note.</strong> '.(int)$tsar_sel['ignored'].' selected staff member(s) are not in the chosen categories / date range and were left out.');
 $postdata=addslashes(implode(',',$search_category).' __ '.$report_type.' __ '.$from_date_ref.' __ '.$to_date_ref.$tsar_log);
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
.progress-striped{ height:25px; margin-bottom: 3px;}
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
        if (in_array((string) $class_course_id, array_map('strval', (array) ($search_category ?? [])), true))
    echo "<option value='" . $class_course_id . "' selected>" . $class_course_ref . "</option>";
else
    echo "<option value='" . $class_course_id . "'>" . $class_course_ref . "</option>";
          }

          $c1=$c2='';
          if($report_type=='Overall')
          $c2='checked';
          else
          $c1='checked';

  	   ?>
  	   </select>

        </div>
        <label  class="control-label col-sm-1">
        Staff
        </label>
        <div class="col-sm-4">
          <select name="search_staff[]" id="search_staff" multiple class="form-control">
          <?PHP
          // after a Generate the list is rebuilt for the posted categories / dates with the ticked staff kept; otherwise the script fills it from the chosen category
          foreach($tsar_eligible as $tsar_e)
          echo '<option value="'.(int)$tsar_e['id'].'"'.(isset($tsar_posted[$tsar_e['id']]) ? ' selected' : '').'>'.htmlspecialchars($tsar_e['code'].' - '.$tsar_e['name'],ENT_QUOTES).'</option>';
          ?>
          </select>
          <span class="help-block" id="search_staff_info" style="margin-bottom:0;">None selected = all staff of the chosen category.</span>
        </div>
      </div>

      <div class="form-group ">
        <label  class="control-label col-sm-2"> Show </label>
        <div class="col-sm-8">
          <label ><input name="report_type" type="radio" id="report_type" value="Monthly" <?PHP echo $c1 ?> /> Monthly &nbsp; </label>
          <label ><input name="report_type" type="radio" id="report_type" value="Overall" <?PHP echo $c2 ?> /> Over All &nbsp; </label> </div>
      </div>

      <div class="form-group ">
        <label  class="control-label col-sm-2"> Date </label>
        <div class="col-sm-2">
          <input name="from_date" type="text" class="form-control calendar" id="from_date"  value="<?PHP echo $from_date_ref ?>" /></div>
        <div class="col-sm-2">
          <input name="to_date" type="text" class="form-control calendar" id="to_date"  value="<?PHP echo $to_date_ref ?>" />  </div>
      </div>
      <?PHP
        if($_POST['Submit']=='Generate' && sizeof($search_category??[])>0 && $report_type && $from_date_ref && $to_date_ref && $tsar_sel['error']==='')
        {
          $search_input_list='';
          for($i=0;$i<sizeof($search_category??[]);$i++)
          {
          $search_category[$i]=trim($search_category[$i]);
          // numbers only go into the SQL (the raw text used to be pasted in); a value that is not a category number matches nothing, as it always did
          if($search_category[$i]!='')
          $search_input_list.= ctype_digit($search_category[$i]) ? ' job_category="'.(int)$search_category[$i].'" OR' : ' 1=0 OR';
          }
          if($search_input_list){
          $search_input_list=substr($search_input_list,0,-2);
          $search_input_list=" AND ( $search_input_list ) ";
          }

          $search_details_input_list='
          <input type="hidden" id="fmonth" name="fmonth" value="'.strtotime($from_date_ref).'"/>
          <input type="hidden" id="tmonth" name="tmonth" value="'.strtotime($to_date_ref).'"/>
          <input type="hidden" id="rtype" name="rtype" value="'.($report_type).'"/>
          ';
          $from_date_str=strtotime($from_date_ref);
          $to_date_str=strtotime($to_date_ref);

          $attendance_header='
        <style>
        .att_vtext{
          -webkit-transform: rotate(-90deg);
          -webkit-transform-origin: center bottom;
          -moz-transform: rotate(-90deg);
          -moz-transform-origin:  center bottom;
          -o-transform: rotate(-90deg);
          -o-transform-origin:  center bottom;
          transform: rotate(-90deg);
          transform-origin:  center bottom;
          width:20px;
          font-size:10px;
          white-space: nowrap;
          margin-top:50px
        }</style>
          <table border="0" cellpadding="5" cellspacing="0" class="table table-bordered" id="payroll" >
          <thead>
          <tr>
          <th height="100" width="30">S.No</th>
          <th width="100" nowrap>Staff ID</th>
          <th width="200">Staff Name</th>';

          if($report_type=='Overall')
          {
            $att_from_date=strtotime(date('Y-m',$from_date_str).'-01');
            $att_to_date=strtotime(date('Y-m',$to_date_str).'-01');
            $att_current_date=date('Y-m-d',$att_from_date);
            for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 month'))))
            {
              $att_current_date=date('Y-m-d',$m);
              $attendance_header.='
              <th width="20" nowrap><div class="att_vtext">'.date('M Y',$m).'</div></th>';
            }

          }
          else {
            $att_from_date=$from_date_str;
            $att_to_date=$to_date_str;
            $att_current_date=date('Y-m-d',$att_from_date);
            for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
            {
              $att_current_date=date('Y-m-d',$m);
              $attendance_header.='
              <th width="20" nowrap><div class="att_vtext">'.date('d-m-y | D',$m).'</div></th>';
            }
          }

          $attendance_header.='
          <th width="20"><div class="att_vtext">Ava. OD</div></th>
          <th width="20"><div class="att_vtext">Ava. CL</div></th>
          <th width="20"><div class="att_vtext">Ava. EL</div></th>
          <th width="40">T.D</th>
          <th width="40">W.D</th>
          <th width="40">Pr</th>
          <th width="40">OD</th>
          <th width="40">CL</th>
          <th width="40">EL</th>
          <th width="40">Ab</th>
          <th width="40">La</th>
          <th width="40">Pe</th>
          <th width="40">%</th>
          <th width="40"> </th>
          </tr>
          </thead>
          <tbody></tbody></table> ';

            $to_date_ref1=date('Y-m-d',strtotime($to_date_ref));
            $from_date_ref1=date('Y-m-d',strtotime($from_date_ref));
            
          //$staff_order=getstaffOrder();
          $staff_order_str="";
          if($staff_order)
          $staff_order_str=" ORDER BY FIELD(id, $staff_order)";
          $sql_sub="SELECT id FROM staff_profile_tb WHERE del=1 AND (joined_date ='0000-00-00' OR joined_date<='$to_date_ref1') AND (releaving_date ='0000-00-00' OR releaving_date>'$from_date_ref1') $search_input_list $staff_order_str";
         
          $counter=0;
          if($tsar_sel['restrict'])
          {
            // narrowed by the Staff filter: only the ticked employees (already inside the category / date range), validated and looked up with prepared statements
            foreach($tsar_sel['ids'] as $s_id)
            {
              $search_details_input_list.='
            <input type="hidden" name="s_staff[]" value="'.(int)$s_id.'" />';
              $counter++;
            }
          }
          else
          {
          $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
          while(($row_section=mysqli_fetch_array($result_sub))!=false)
          {
            $s_id=$row_section['id'];
            $search_details_input_list.='
            <input type="hidden" name="s_staff[]" value="'.$s_id.'" />';

            $counter++;
          }
          }

        }
      ?>

      <div class="form-group " id="generate_btn"
      <?PHP  if($search_details_input_list) echo "style='display:none;'"; ?>>
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-3">
        <button type="submit" name="Submit" value="Generate" class="btn btn-lg btn-danger">Go</button> </div>

        <?PHP
        if($search_details_input_list)
        { ?>
        <div class="col-sm-3">
  <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','')" /></div>
          <?PHP 
          $att_header=array();
          $att_header[0]=$report_type.' Attendance Report';
          $att_header[1]=$from_date_ref.' to '.$to_date_ref.($tsar_sel['restrict'] ? ' | Selected staff: '.count($tsar_sel['ids']) : '');
          }
          callPrintHeader($att_header,'1');

        ?>

      </div>
      <?PHP if($search_details_input_list){ ?>
<div class="form-group ">
    <div class="col-sm-12 att_report_span" id="att_report_span" style="display:none;">
 <div id="gen-incomplete" class="alert alert-warning" role="alert" style="display:none;"></div>
 <?PHP echo $attendance_header ?>
          </div>
          <?PHP echo $search_details_input_list; ?>
            <label  class="control-label col-sm-2"> </label>
            <div class="col-sm-6" id="gen-container">
               <div class="progress progress-striped active progress-sm">
                 <div id="progress_counter" class="progress-bar progress-bar-success" role="progressbar" aria-valuenow="45" aria-valuemin="0" aria-valuemax="100" style=" width: 1%" > </div>
                 </div>
                 <p  id="gen-text">0/0 Generated...</p>
                 <div id="gen-error" class="alert alert-danger" role="alert" style="display:none;"></div>
            </div><div class="col-sm-3" >
<button id="generated_last_id" value="0" onclick="generateAttendance(this.value)" class="btn btn-default btn-xs" type="button" style="display:none;">Retry</button>
<button id="gen-skip" value="0" onclick="skipAttendance(this.value)" class="btn btn-warning btn-xs" type="button" style="display:none;">Skip this employee (report will be marked incomplete)</button>
  </div>

              </div>

              <?PHP } ?>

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
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'].$basic_js_details_array['date_picker']; ?>
   <script>

   $(function(){
     $('#search_category').change(function(){}).multipleSelect({ });
     setDatepicker("#from_date","#to_date");
     initStaffFilter();
   });

   // ---- Staff filter ----
   // Staff = the employees the report would list for the chosen category and dates. Choosing none, or ticking everybody, gives the whole category as before.
   var staffTimer=null, staffKeep={};
   function staffInfo()
   {
     var total=$('#search_staff option').length, n=($('#search_staff').multipleSelect('getSelects')||[]).length;
     $('#search_staff_info').text(total==0 ? 'Choose a category and dates to list staff.' : (n==0 || n==total ? 'All '+total+' staff of the chosen category will be included.' : n+' of '+total+' staff selected: only these will be in the report.'));
   }
   function initStaffFilter()
   {
     staffKeep={};
     $('#search_staff option:selected').each(function(){ staffKeep[this.value]=1; });
     $('#search_staff').multipleSelect({ filter:true, selectAll:true, placeholder:'All staff (none selected)', selectAllText:'Select all staff', allSelected:'All staff selected', countSelected:'# of % staff selected', minimumCountSelected:2, onClose:staffInfo, onCheckAll:staffInfo, onUncheckAll:staffInfo });
     staffInfo();
     $('#search_category').on('change', loadStaffSoon);
     $('#from_date, #to_date').on('change changeDate', loadStaffSoon);
     if($('#search_staff option').length==0 && ($('#search_category').val()||[]).length>0) loadStaff();
   }
   function loadStaffSoon(){ clearTimeout(staffTimer); staffTimer=setTimeout(loadStaff,350); }
   function loadStaff()
   {
     var cats=$('#search_category').val()||[];
     var keep={}; ($('#search_staff').multipleSelect('getSelects')||[]).forEach(function(v){ keep[v]=1; });
     $.each(staffKeep,function(k){ keep[k]=1; }); staffKeep={};
     if(cats.length==0 || !$('#from_date').val() || !$('#to_date').val()){ $('#search_staff').empty().multipleSelect('refresh'); staffInfo(); return; }
     $.getJSON(location.pathname,{staff_list:1,'cat[]':cats,from:$('#from_date').val(),to:$('#to_date').val()},function(r){
       var s=$('#search_staff').empty();
       $.each(r.staff||[],function(i,e){ s.append($('<option>').val(e.id).text(e.code+' - '+e.name).prop('selected',!!keep[e.id])); });
       s.multipleSelect('refresh'); staffInfo();
     }).fail(function(){ $('#search_staff_info').text('The staff list could not be loaded. The report will include all staff of the chosen category.'); });
   }


   <?PHP if($search_details_input_list) echo "$(document).ready(function() { generateAttendance(0); $('#gen-container').css('display','block'); });"; ?>

   // One request at a time: genBusy stops a second click on Retry (or a double call) from sending the same entry twice.
   // The endpoint only reads data, so repeating a failed entry is safe; genDone also guarantees a row is added to the table once.
   var genBusy=false;
   var genDone={};
   var genSkipped=[];

   function genFail(i, kind, status)
   {
     var n=document.getElementsByName('s_staff[]').length;
     var what=(kind=='http')?('HTTP error '+status):(kind=='timeout'?'the request timed out':(kind=='parse'?'the server sent an unreadable (not valid report) response':'the server returned no data'));
     $('#gen-error').text('Entry '+(i+1)+' of '+n+' (request index '+i+') failed: '+what+'. The report is NOT complete. Retry this entry, or skip it explicitly.').css('display','block');
     $('#generated_last_id').val(i).css('display','inline-block');
     $('#gen-skip').val(i).css('display','inline-block');
     $('#progress_counter').removeClass('progress-bar-success').addClass('progress-bar-danger');
     $('#gen-text').attr('data-failed-index',i);
   }

   function skipAttendance(i)
   {
     i=parseInt(i);
     if(genBusy) return;
     genSkipped.push(i+1);
     genFailClear();
     generateAttendance(i+1);
   }

   function genFailClear()
   {
     $('#gen-error').css('display','none').text('');
     $('#generated_last_id').css('display','none');
     $('#gen-skip').css('display','none');
     $('#progress_counter').removeClass('progress-bar-danger').addClass('progress-bar-success');
     $('#gen-text').removeAttr('data-failed-index');
   }

   function generateAttendance(i)
   {
     i=parseInt(i);
     if(genBusy) return;
     var s_staff=document.getElementsByName('s_staff[]');
     var fmonth=document.getElementById('fmonth').value;
     var tmonth=document.getElementById('tmonth').value;
     var rtype=document.getElementById('rtype').value;
     var slength=s_staff.length;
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
     genBusy=true;
     genFailClear();
     $.ajax({
     type:"GET",
     url:"teaching_staff_att_report_more.php?fmonth="+fmonth+"&tmonth="+tmonth+"&rtype="+rtype+"&id="+i+"&s_staff="+s_staff[i].value+"&flag=1",
     cache:false,
     dataType:"text",
     timeout:180000,
     success:function(responseText)
       {
       var obj=null;
       try { obj = JSON.parse(responseText); } catch (e) { obj=null; genBusy=false; genFail(i,'parse',200); return; }
       if(!obj || typeof obj[0]!=='string' || obj[0]==='') { genBusy=false; genFail(i,'empty',200); return; }
       if(!genDone[i]) { $(obj[0]).appendTo("table#payroll"); genDone[i]=true; }
       genBusy=false;
       generateAttendance(i+1);
       },
     error: function (jqXhr, textStatus, errorMessage) {
       genBusy=false;
       genFail(i, textStatus=='timeout'?'timeout':'http', jqXhr.status);
       }
     });
   } else if (i<slength && s_staff[i].value=='') {
     generateAttendance(i+1);
   }
   else {
            if(genSkipped.length>0)
            $('#gen-incomplete').text('INCOMPLETE REPORT: '+genSkipped.length+' employee entr'+(genSkipped.length==1?'y was':'ies were')+' skipped after an error (entry '+genSkipped.join(', ')+' of '+slength+'). Do not use this report as final.').css('display','block');
            $('#att_report_span').css('display','block');
            $('#generate_btn').css('display','block');
            $('#gen-container').css('display','none');
   }
   }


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
