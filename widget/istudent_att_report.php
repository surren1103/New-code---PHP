<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST'){
  $search_category=$_POST['search_category'];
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

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year']; 

function internAuthentication($preTxt)
{
  $staff_id_search_str='';
  if($preTxt){
  $a_username=$_SESSION['empusername_login'];
  $sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.dept_intern FROM  dept_authentication AS A INNER JOIN web_account_setup AS B ON A.user_id=B.id WHERE A.del=1 AND B.del=1 AND B.member_id="'.$a_username.'" '));
  $sql_staff_list=explode(',', $sql_desig[0]);
  foreach($sql_staff_list as $a_sid)
  {
    $a_sid=trim($a_sid);
    if($a_sid){
      $staff_id_search_str.=' '.$preTxt.'="'.$a_sid.'" OR';
    }
  }
  if($staff_id_search_str)
    $staff_id_search_str=' AND ('.substr($staff_id_search_str,0,-2).') ';
  }
  return $staff_id_search_str;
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

             $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND course_name="U.G" ORDER BY c_order ASC';
               $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);

               while(($row_section=mysqli_fetch_array($result_section))!=false)
                 {
                  $c_id=$row_section['id'];
                  $course_name=$row_section['course_name'];
                  $full_part_time=$row_section['full_part_time'];
                  $degree_name=$row_section['degree_name'];
                  $degree_short_name=$row_section['degree_short_name'];
                  $department_name=$row_section['department_name'];
                  $department_short_name=$row_section['department_short_name'];
                  $year_of_start=$row_section['year_of_start'];
                  $course_duration=$row_section['course_duration'];

                  $degree_name=stripslashes($degree_name);
                  $course_duration=stripslashes($course_duration);
                  $department_name=stripslashes($department_name);
                  $full_part_time=stripslashes($full_part_time);

                  if(trim($department_name)!='' && trim($department_name)!='-')
                  $department_name=' - '.$department_name;
                  else
                  $department_name='';
                   if($full_part_time=='Full Time')
                  $full_part_time='FT';
                  else
                  $full_part_time='PT';
                  if($year_of_start<ATT_EOS)
                  $year_of_start=ATT_EOS;


                $a_year_temp1=explode('-',$academic_year_array[$course_name]['regular']);
                $a_year_1=$a_year_temp1[0];
                echo '<optgroup label="Regular Batch CRRI" >';
                for($i=$a_year_1;$i>=$year_of_start;$i--)
                {
                    $ac_year=$i.'-'.($i+1); 
                    if(in_array($c_id.'___'.$ac_year.'___regular',$search_category)==true )
                    {
                    echo '<option value="'.$c_id.'___'.$ac_year.'___regular" selected="selected">'.$degree_name.$department_name.' | '.$ac_year.'</option>';
                    $subject_list_string_report.='Regular Batch CRRI | '.$ac_year.', ';
                    }
                    else
                    echo '<option value="'.$c_id.'___'.$ac_year.'___regular">'.$degree_name.$department_name.' | '.$ac_year.'</option>'; 
                }
                echo '</optgroup>';
                   
                
                $a_year_temp1=explode('-',$academic_year_array[$course_name]['additional']);
                $a_year_1=$a_year_temp1[0];
                echo '<optgroup label="Additional Batch CRRI" >';
                for($i=$a_year_1;$i>=$year_of_start;$i--)
                {
                    $ac_year=$i.'-'.($i+1); 
                    if(in_array($c_id.'___'.$ac_year.'___additional',$search_category)==true )
                    {
                    echo '<option value="'.$c_id.'___'.$ac_year.'___additional" selected="selected">'.$degree_name.$department_name.' | '.$ac_year.'</option>';
                    $subject_list_string_report.='Additional Batch CRRI | '.$ac_year.', ';
                    }
                    else
                    echo '<option value="'.$c_id.'___'.$ac_year.'___additional">'.$degree_name.$department_name.' | '.$ac_year.'</option>'; 
                }
                echo '</optgroup>';
                    
                   

            }
            
            
            ////<label ><input name="report_type" type="radio" id="report_type" value="Overall" <?PHP echo $c2 ?> /> Over All &nbsp; </label>
                 ?>
  	   </select>

        </div>
      </div>

      <div class="form-group ">
        <label  class="control-label col-sm-2"> Show </label>
        <div class="col-sm-8">
          <label ><input name="report_type" type="radio" id="report_type" value="Monthly" <?PHP echo $c1 ?> /> Monthly &nbsp; </label><label ><input name="report_type" type="radio" id="report_type" value="Overall" <?PHP echo $c2 ?> /> Over All &nbsp; </label>
           </div>
      </div>

      <div class="form-group ">
        <label  class="control-label col-sm-2"> Date </label>
        <div class="col-sm-2">
          <input name="from_date" type="text" class="form-control calendar" id="from_date"  value="<?PHP echo $from_date_ref ?>" /></div>
        <div class="col-sm-2">
          <input name="to_date" type="text" class="form-control calendar" id="to_date"  value="<?PHP echo $to_date_ref ?>" />  </div>
      </div>
      <?PHP
        if($_POST['Submit']=='Generate' && sizeof($search_category)>0 && $report_type && $from_date_ref && $to_date_ref)
        {
          $search_input_list='';
          $s_id_tmp='';
          for($i=0;$i<sizeof($search_category);$i++)
          {
          $search_category[$i]=trim($search_category[$i]);
          if($search_category[$i]!='')
          $csplit=explode('___',$search_category[$i]);
          $search_input_list.= ' (course_id="'.$csplit[0].'" AND academic_year="'.$csplit[1].'" AND academic_type="'.$csplit[2].'" AND current_year="5") OR';
          }
          if($search_input_list){
          $search_input_list=substr($search_input_list,0,-2);
          $search_input_list=" AND ( $search_input_list ) ";
          
          $fdt_str=date('Y-m-d',strtotime($from_date_ref));
          $tdt_str=date('Y-m-d',strtotime($to_date_ref));
          
          
          
          $sql_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT GROUP_CONCAT( id SEPARATOR ", ") FROM  master_setup WHERE  del=1 AND category="Internship Department" ORDER BY category_order ASC'));
          $department_details=stripslashes($sql_cat[0]);
           
          if($department_details)
          $department_details=" ORDER BY FIELD(department, $department_details) ";
  
          
          
         $search_input_list1=internAuthentication('department'); 
         $batch_order='';
         $final_batch_search='';
         if($search_input_list1)
         {

          


            $sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no, course_id, academic_year, academic_type  FROM  internship_timetable WHERE del=1 '.$search_input_list.$search_input_list1.' AND 
            (( from_date>="'.$fdt_str.'" AND to_date<="'.$tdt_str.'" ) OR 
            ( from_date<="'.$fdt_str.'" AND to_date>="'.$tdt_str.'" ) OR 
            ( from_date<="'.$fdt_str.'" AND to_date>="'.$fdt_str.'" AND to_date<="'.$tdt_str.'" ) OR 
            ( from_date>="'.$fdt_str.'" AND from_date<="'.$tdt_str.'" AND to_date>="'.$tdt_str.'" ))  '.$department_details);
            while(($row_btch=mysqli_fetch_array($sql_query))!=false)
            {
              $final_batch_search.= ' (course_id="'.$row_btch[1].'" AND academic_year="'.$row_btch[2].'" AND academic_type="'.$row_btch[3].'" AND current_year="5" AND batch_no="'.$row_btch[0].'") OR';

            if($row_btch[0])
            $batch_order.="'".$row_btch[0]."', ";
            }

            if($final_batch_search) 
          $final_batch_search=" AND ( ".substr($final_batch_search,0,-2)." ) ";


         }
         else
         {
            $final_batch_search=$search_input_list;
            $sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM  internship_timetable WHERE del=1 '.$search_input_list.' AND 
            (( from_date>="'.$fdt_str.'" AND to_date<="'.$tdt_str.'" ) OR 
            ( from_date<="'.$fdt_str.'" AND to_date>="'.$tdt_str.'" ) OR 
            ( from_date<="'.$fdt_str.'" AND to_date>="'.$fdt_str.'" AND to_date<="'.$tdt_str.'" ) OR 
            ( from_date>="'.$fdt_str.'" AND from_date<="'.$tdt_str.'" AND to_date>="'.$tdt_str.'" ))  '.$department_details);
            while(($row_btch=mysqli_fetch_array($sql_query))!=false)
            {
            if($row_btch[0])
            $batch_order.="'".$row_btch[0]."', ";
            }
         }

		     if($batch_order)
			   $batch_order=" ORDER BY FIELD(batch_no , ".substr($batch_order,0,-2).") ";
		    		   
          $sql_sub="SELECT  roll_no  FROM basic_subject_batch_tb WHERE del=1 $final_batch_search $batch_order "; 
       
          $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
          while(($row_section=mysqli_fetch_array($result_sub))!=false)
          {
            if($row_section[0])
            $s_id_tmp.=$row_section[0].',';
          }
          
          }
          $search_input_list='';
          if($s_id_tmp){
              $s_id_tmp=substr($s_id_tmp,0,-1);
            $s_id_list=explode(',',$s_id_tmp);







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
          margin-top:65px
        }</style>
          <table border="0" cellpadding="5" cellspacing="0" class="table table-bordered" id="payroll" >
          <thead>
          <tr>
          <th height="100" width="30">S.No</th>
          <th width="100" nowrap>Roll No</th>
          <th width="200">Name</th>
          <th width="100">Batch</th>
          <th width="200">Department</th>';

          if($report_type=='Overall')
          {
          /*  $att_from_date=strtotime(date('Y-m',$from_date_str).'-01');
            $att_to_date=strtotime(date('Y-m',$to_date_str).'-01');
            $att_current_date=date('Y-m-d',$att_from_date);
            for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 month'))))
            {
              $att_current_date=date('Y-m-d',$m);
              $attendance_header.='
              <th width="20" nowrap><div class="att_vtext">'.date('M Y',$m).'</div></th>';
            }  */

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
          <th width="40">T.D</th>
          <th width="40">W.D</th>
          <th width="40">Pr</th>
          <th width="40">Ab</th>
          <th width="40">La</th>
          <th width="40">Pe</th>
          <th width="40">%</th> 
          </tr>
          </thead>
          <tbody></tbody></table> ';



          $counter=0;
          $sid_fill=array();
          foreach($s_id_list as $sid)
          {
              $sid=trim($sid);
              if(in_array($sid,$sid_fill)==false)
              {
                $sid_fill[]=$sid;
                $search_details_input_list.='
                <input type="hidden" name="s_student[]" value="'.$sid.'" />';
                $counter++;
              }
          }

        }
        }
      ?>

      <div class="form-group " id="generate_btn"
      <?PHP  if($search_details_input_list) echo "style='display:none;'"; ?>>
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-2">
        <button type="submit" name="Submit" value="Generate" class="btn btn-lg btn-danger">Go</button> </div>

        <?PHP
        if($search_details_input_list)
        { ?>
        <div class="col-sm-1">
  <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','')" /></div>
          <?PHP



               $att_header=array();
               $att_header[0]=$report_type.' Attendance Report';
               $att_header[1]=substr($subject_list_string_report,0,-2);
               $att_header[2]=$from_date_ref.' to '.$to_date_ref;
               callPrintHeader($att_header,'1'); 

        }
        ?>

        <div class="col-sm-4">
         <label><input type="checkbox" name="cleariCache"  id="cleariCache" value="1" <?PHP if($_REQUEST['cleariCache']==1) echo 'checked'; ?>  /> Clear Cache</label> 
         <label><input type="checkbox" name="hideAbinfo" onclick="callHideAbinfo()" id="hideAbinfo" value="1" <?PHP if($_REQUEST['hideAbinfo']==1) echo 'checked'; ?>  /> Hide Attendance Info</label> </div>

      </div>
      <?PHP if($search_details_input_list){ ?>
<div class="form-group ">
    <div class="col-sm-12 att_report_span" id="att_report_span" style="display:none;">
 <?PHP echo $attendance_header ?>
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
     setDatepicker("#from_date","#to_date");
   });


   <?PHP if($search_details_input_list) echo "$(document).ready(function() { generateAttendance(0); $('#gen-container').css('display','block'); });"; ?>

   function generateAttendance(i)
   {
     var s_student=document.getElementsByName('s_student[]');
     var fmonth=document.getElementById('fmonth').value;
     var tmonth=document.getElementById('tmonth').value;
     var rtype=document.getElementById('rtype').value;
     var icache=(document.getElementById('cleariCache').checked==true?1:0);
     var slength=s_student.length;
     var precentage=0;
     $('#gen-text').html(i+' of '+slength+' Generated...');
     if(slength>0)
     {
       var sid=i;
       if(sid==0)
       sid=0.5;
     $('#progress_counter').css('width',parseInt((sid/slength)*100)+'%');
     }
     if(i<slength && s_student[i].value){
     $.ajax({
     type:"GET",
     url:"istudent_att_report_more.php?fmonth="+fmonth+"&tmonth="+tmonth+"&rtype="+rtype+"&icache="+icache+"&id="+i+"&s_student="+s_student[i].value+"&flag=1",
     cache:false,
     success:function(responseText)
       {
       var obj = JSON.parse(responseText);
       precentage=parseInt(i/slength);
       $(obj[0]).appendTo("table#payroll");
       generateAttendance(i+1);
       }
     });
   } else if (i<slength && s_student[i].value=='') {
     generateAttendance(i+1);
   }
   else {
            $('#att_report_span').css('display','block');
            $('#generate_btn').css('display','block');
            $('#gen-container').css('display','none');
            callHideAbinfo()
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


function callHideAbinfo()
{
   // callsortingData();
  $(".hide_abinfo").css("display","block");
  if(document.getElementById('hideAbinfo').checked==true)
  $(".hide_abinfo").css("display","none");
}
   </script>
  </body>
</html>
