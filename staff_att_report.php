<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST'){
  $search_category=$_POST['search_category'];
  $staff_department=$_POST['staff_department'];
  $report_type=$_POST['report_type'];
  $from_date_ref=$_POST['from_date'];
  $to_date_ref=$_POST['to_date'];
 $postdata=addslashes(implode(',',$search_category).' __ '.$report_type.' __ '.$from_date_ref.' __ '.$to_date_ref);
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
        <label  class="control-label col-sm-2">
        Department
        </label>
        <div class="col-sm-3">
      <select name="staff_department[]" id="staff_department" multiple class="form-control"  required>
 	  <?PHP
 	  $staff_department_string='';
 	  $department_name_string='';
 	  $selected_dept_list=array();
 		$sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
 		$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
 		while(($row_section=mysqli_fetch_array($result_section))!=false)
 		{
 				$s_id=$row_section['id'];
 				$category_name=$row_section['name'];
 				$category_name=stripslashes($category_name);
 				
 			if(in_array($s_id,$staff_department??[])==true)
 			{
 			    echo "<option value='$s_id' selected>".htmlentities($category_name,ENT_QUOTES)."</option>";
 			    $staff_department_string.=" department='$s_id' OR";
 			    $department_name_string.=$category_name.', ';
 			    $selected_dept_list[$s_id]=$category_name;
 			}
 			else
 			echo "<option value='$s_id' >".htmlentities($category_name,ENT_QUOTES)."</option>";
 		}
 		if($staff_department_string)
 		$staff_department_string=" AND (".substr($staff_department_string,0,-2).") ";
 		
 	
    
 	?>
 	  </select>
 	  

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
        if($_POST['Submit']=='Generate' && sizeof($search_category??[])>0 && $report_type && $from_date_ref && $to_date_ref)
        {
          $search_input_list='';
          for($i=0;$i<sizeof($search_category??[]);$i++)
          {
          $search_category[$i]=trim($search_category[$i]);
          if($search_category[$i]!='')
          $search_input_list.= ' job_category="'.$search_category[$i].'" OR';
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
          <th width="20" style="display:none;"><div class="att_vtext">Ava. OD</div></th>
          <th width="20" style="display:none;"><div class="att_vtext">Ava. CL</div></th>
          <th width="20" style="display:none;"><div class="att_vtext">Ava. EL</div></th>
          <th width="40">T.D</th>
          <th width="40" style="display:none;">W.D</th>
          <th width="40">Pr</th>
          <th width="40">OD</th>
          <th width="40" style="display:none;">CL</th>
          <th width="40" style="display:none;">EL</th>
          <th width="40">Le</th>
          <th width="40">WO</th>
          <th width="40">Ab</th>
          <th width="40" style="display:none;">La</th>
          <th width="40" style="display:none;">Pe</th>
          <th width="40" style="display:none;">%</th>
          </tr>
          </thead>
          <tbody></tbody></table> ';
          
          $final_depart_table='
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
        ';
         
          
       
          


          $staff_order=getstaffOrder();
          $staff_order_str=""; 
          if($staff_order)
          $staff_order_str=" ORDER BY FIELD(id, $staff_order)";
          
            $srch_att_from_date=date('Y-m-d',$from_date_str);
            $srch_att_to_date=date('Y-m-d',$to_date_str);
            
            
          $sql_sub="SELECT id FROM staff_profile_tb WHERE del=1 AND (joined_date ='0000-00-00' OR joined_date<='$srch_att_to_date') AND (releaving_date ='0000-00-00' OR releaving_date>'$srch_att_from_date') $search_input_list $staff_order_str";
          
          $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
          $counter=0;
          $sno=array();
          while(($row_section=mysqli_fetch_array($result_sub))!=false)
          {
            $s_id=$row_section['id'];
            $sql_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, department FROM staff_designation_tb WHERE del=1  AND is_academic=1 AND staff_id='$s_id' AND (to_date>='$srch_att_from_date' OR to_date='0000-00-00')  $staff_department_string ");
             if(mysqli_num_rows($sql_check)>0)
            {  
             $row_check=mysqli_fetch_array($sql_check);  
             $dptid=$row_check[1];
             $sno[$dptid]++; 
            $search_details_input_list.='
            <input type="hidden" name="s_staff[]" value="'.$s_id.'" />
            <input type="hidden" name="s_dept[]" value="'.$dptid.'" />
            <input type="hidden" name="s_sno[]" value="'.$sno[$dptid].'" />'; 
            $counter++;
            }
          } 
          
          $scount=0;
           foreach($selected_dept_list as $deptid => $dept_name)
          {
             if($sno[$deptid]>0)
             {
                 $scount+=$sno[$deptid];
                $final_depart_table.='<p style="margin: 5px 0px;"><strong>Department:</strong> '.$dept_name.'</p>
                <table border="0" cellpadding="5" cellspacing="0" class="table table-bordered" id="payroll_'.$deptid.'" >'.$attendance_header;
                if($scount>10)
                {
                $final_depart_table.='<div style="width:100%;height:10px; clear:both; page-break-after:always;"> </div>';
                $scount=0;
                }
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
 /*
          $att_header=array();
          $att_header[0]=$report_type.' Report';
          $att_header[1]=$from_date_ref.' to '.$to_date_ref;
          callPrintHeader($att_header); */
          
          $att_header=array();
          $att_header[0]=$report_type.' Report - '.date('F',strtotime($from_date_ref));
          $att_header[1]=$from_date_ref.' to '.$to_date_ref;
          $print_setup=callPrintSetup(16);    
          callPrintHeader($att_header,$print_setup); 
//
        }
        ?>

      </div>
      <?PHP if($search_details_input_list){ ?>
<div class="form-group ">
    <div class="col-sm-12 att_report_span" id="att_report_span" style="display:none;">
 <?PHP echo $final_depart_table ?>
          </div>
          <?PHP echo $search_details_input_list; ?>
            <label  class="control-label col-sm-2"> </label>
            <div class="col-sm-6" id="gen-container">
               <div class="progress progress-striped active progress-sm">
                 <div id="progress_counter" class="progress-bar progress-bar-success" role="progressbar" aria-valuenow="45" aria-valuemin="0" aria-valuemax="100" style=" width: 1%" > </div>
                 </div>
                 <p  id="gen-text">0/0 Generated...</p>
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
     $('#staff_department').change(function(){}).multipleSelect({ });
     
     setDatepicker("#from_date","#to_date");
   });


   <?PHP if($search_details_input_list) echo "$(document).ready(function() { generateAttendance(0); $('#gen-container').css('display','block'); });"; ?>

   function generateAttendance(i)
   {
     var s_staff=document.getElementsByName('s_staff[]');
     var s_dept=document.getElementsByName('s_dept[]');
     var s_sno=document.getElementsByName('s_sno[]');
     var fmonth=document.getElementById('fmonth').value;
     var tmonth=document.getElementById('tmonth').value;
     var rtype=document.getElementById('rtype').value;
     var slength=s_staff.length;
     var precentage=0;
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
     url:"staff_att_report_more.php?fmonth="+fmonth+"&tmonth="+tmonth+"&rtype="+rtype+"&id="+s_sno[i].value+"&s_staff="+s_staff[i].value+"&flag=1",
     cache:false,
     success:function(responseText)
       {
       var obj = JSON.parse(responseText);
       precentage=parseInt(i/slength);
       $(obj[0]).appendTo("table#payroll_"+s_dept[i].value);
       generateAttendance(i+1);
       }
     });
   } else if (i<slength && s_staff[i].value=='') {
     generateAttendance(i+1);
   }
   else {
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
