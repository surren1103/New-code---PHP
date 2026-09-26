<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST'){
  $search_subject=$_POST['search_subject'];
  $report_type=$_POST['report_type'];
  $from_date_ref=$_POST['from_date'];
  $to_date_ref=$_POST['to_date'];
 $postdata=addslashes(implode(',',$search_subject).' __ '.$report_type.' __ '.$from_date_ref.' __ '.$to_date_ref);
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


function studAuthentication($preTxt)
{
  $staff_id_search_str='';
  if($preTxt){
  $a_username=$_SESSION['empusername_login'];
  $sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.dept_student FROM  dept_authentication AS A INNER JOIN web_account_setup AS B ON A.user_id=B.id WHERE A.del=1 AND B.del=1 AND B.member_id="'.$a_username.'" '));
  $sql_staff_list=explode(',', $sql_desig[0]);
  foreach($sql_staff_list as $a_sid)
  {
    $a_sid=trim($a_sid);
    if($a_sid){
      $staff_id_search_str.=' '.$preTxt.'="'.$a_sid.'" OR '.$preTxt.' LIKE "'.$a_sid.',%" OR '.$preTxt.' LIKE "%,'.$a_sid.'" OR '.$preTxt.' LIKE "%,'.$a_sid.',%" OR';
    }
  }
  if($staff_id_search_str)
    $staff_id_search_str=' AND ('.substr($staff_id_search_str,0,-2).') ';
  }
  return $staff_id_search_str;
}

function pgAuthentication($preTxt)
{
  $staff_id_search_str='';
  
  $a_username=$_SESSION['empusername_login'];
  $sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.dept_pg FROM  dept_authentication AS A INNER JOIN web_account_setup AS B ON A.user_id=B.id WHERE A.del=1 AND B.del=1 AND B.member_id="'.$a_username.'" '));
  $sql_staff_list=explode(',', $sql_desig[0]);
  foreach($sql_staff_list as $a_sid)
  {
    $a_sid=trim($a_sid);
    if($a_sid){
      $staff_id_search_str.=' '.$preTxt.'="'.$a_sid.'" OR '.$preTxt.' LIKE "'.$a_sid.',%" OR '.$preTxt.' LIKE "%,'.$a_sid.'" OR '.$preTxt.' LIKE "%,'.$a_sid.',%" OR';
    }
  }
  if($staff_id_search_str)
    $staff_id_search_str=' AND ('.substr($staff_id_search_str,0,-2).') ';
  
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
        Academic Year
        </label>
        <div class="col-sm-2">
          <select name="academic_year" id="academic_year" class="form-control"  onchange="this.form.submit()" >
     <option value="">--Select Year--</option>
	 <?PHP
	 $final_academic_year=$_POST['academic_year'];
	 if($final_academic_year=='')
	 $final_academic_year=$academic_year_array['P.G']['regular'];
     
	 $sql_sub="SELECT DISTINCT(academic_year) FROM basic_setup_subject_tb  WHERE del=1 ORDER BY academic_year DESC";
      $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
	  if(mysqli_num_rows($result_sub)>0)
	  {
		 while(($row_sub=mysqli_fetch_array($result_sub))!=false)
         {
			 $academic_year=$row_sub[0];
			 if($final_academic_year==$academic_year)
				echo '<option value="'.$academic_year.'" selected>'.$academic_year.' </option>';
			else
				echo '<option value="'.$academic_year.'">'.$academic_year.' </option>';
				 
		 }
	  }
	 ?>
	 </select>
	 </div>
	 </div>
        <div class="form-group ">
        <label  class="control-label col-sm-2">
        Course
        </label>
        <div class="col-sm-3">
        <select name="course_name[]" id="course_name" class="form-control" multiple>  
     <?PHP
     $ref_course_id='';
     $ref_academic_year='';
     $ref_current_year='';
     $ref_course_name='';
     $ref_academic_type='';
     $course_list_string='';
     $course_name_ref=$_POST['course_name'];
     $search_subject_ref=$_POST['search_subject'];
	 $final_course_name_ref=array();
//	 $pg_authetication_str=pgAuthentication('course_department'); 
	 

      $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND course_name="P.G" '.$pg_authetication_str.' ORDER BY c_order ASC';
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
          if($course_name=='U.G')
          $course_duration--;

          if(trim($department_name)!='' && trim($department_name)!='-')
          $department_name=' - '.$department_name;
          else
          $department_name='';
          
            
           if($full_part_time=='Full Time')
          $full_part_time='FT';
          else
          $full_part_time='PT';


          $ac_year=$final_academic_year;//$i.'-'.($i+1);
          echo '<optgroup label="'.$degree_name.$department_name.' | '.$ac_year.($course_name=='U.G'?' | Regular':'').'" />';
          for($i=1;$i<=$course_duration;$i++)
          {
                $cyear=$i;
                $cyear_label=convertNYear($cyear, $course_name);
                $cstr=$c_id.'___'.$ac_year.'___'.$cyear.'___regular';
                if(in_array($cstr,$course_name_ref)==true)
                {
                $final_course_name_ref[$cstr]['id']=$cstr.'___'.$course_name;
                $final_course_name_ref[$cstr]['name']=$cyear_label.' Year '.$degree_name.$department_name;
                $final_course_name_ref[$cstr]['sname']=$cyear_label.' - '.$degree_name.$department_name;
                $final_course_name_ref[$cstr]['year']=$ac_year; 
                echo '<option value="'.$cstr.'" selected="selected">'.$cyear_label.' Year </option>';
                }
                else
                echo '<option value="'.$cstr.'">'.$cyear_label.' Year </option>';

          }
          echo '</optgroup>';
            
          if($course_name=='U.G'){
            echo '<optgroup label="'.$degree_name.$department_name.' | '.$ac_year.' | Additional " />';
            for($i=1;$i<=$course_duration;$i++)
            {
                $cyear=$i;
                $cyear_label=convertNYear($cyear, $course_name);
                $cstr=$c_id.'___'.$ac_year.'___'.$cyear.'___additional';
                if(in_array($cstr,$course_name_ref)==true)
                {
                $final_course_name_ref[$cstr]['id']=$cstr.'___'.$course_name;
                $final_course_name_ref[$cstr]['name']=$cyear_label.' Year '.$degree_name.$department_name;
                $final_course_name_ref[$cstr]['sname']=$cyear_label.' - '.$degree_name.$department_name;
                $final_course_name_ref[$cstr]['year']=$ac_year; 
                echo '<option value="'.$cstr.'" selected="selected">'.$cyear_label.' Year </option>';
                }
                else
                echo '<option value="'.$cstr.'">'.$cyear_label.' Year </option>'; 
            }
            echo '</optgroup>';
          } 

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
<?PHP if(sizeof(final_course_name_ref)>0){ ?>
     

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
        if($_POST['Submit']=='Generate' && $report_type && $from_date_ref && $to_date_ref && sizeof($final_course_name_ref)>0  )
        {
		$search_details_input_list='
            <input type="hidden" id="fmonth" name="fmonth" value="'.strtotime($from_date_ref).'"/>
            <input type="hidden" id="tmonth" name="tmonth" value="'.strtotime($to_date_ref).'"/>
            <input type="hidden" id="rtype" name="rtype" value="'.($report_type).'"/> 
            ';
		$table_flag=0;
		  $attendance_header='';
		$bstr='A';
      for($b=1;$b<=26;$b++)
        $f_batch_str[$b]=$bstr++;
        $single_course_header='';
        $t_course_count=sizeof($final_course_name_ref);
        
        
		foreach($final_course_name_ref as $crs_id => $course_array)
		{
			
		$course_id=$course_array['id'];
		$course_name_str=$course_array['name'];
		$course_sname_str=$course_array['sname'];
		$course_year=$course_array['year'];
		$course_array_tmp=explode('___',$course_id);
		$degree_name=$course_array_tmp[0];
		$a_year_temp=$course_array_tmp[1];
		$current_year=$course_array_tmp[2];
		$ref_academic_type=$course_array_tmp[3];
		$course_name=$course_array_tmp[4];
	 
      

          $from_date_ref=date('Y-m-d',strtotime($from_date_ref));
          $to_date_ref=date('Y-m-d',strtotime($to_date_ref));
          $from_date_str=strtotime($from_date_ref);
          $to_date_str=strtotime($to_date_ref);


          $batch_string='';
          $batch_list_tmp=array();
           
          $sql_sub='SELECT register_no FROM student_academic_tb WHERE del=1 AND course_id="'.$degree_name.'" AND academic_year="'.$a_year_temp.'" AND academic_batch="'.$ref_academic_type.'" AND current_year="'.$current_year.'"  ORDER BY academic_year DESC, register_no ASC';
          $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub); 
          $s_id_tmp=$row_section[0];
          

 
          if(mysqli_num_rows($result_sub)>0){
             

            $search_details_input_list.=' 
            <input type="hidden" id="rcourse_'.$table_flag.'" name="rcourse[]" value="'.($course_id).'"/>
            <input type="hidden" id="rsubject_'.$table_flag.'" name="rsubject[]" value="'.($subject_list_string1[$crs_id]).'"/>
			 		
            ';
            
            if($t_course_count==1)
            {
                $single_course_header= $course_sname_str ;
			} 
            else
            {
                $attendance_header.='
        		  <p style="margin: 5px 0px;"><strong>Course:</strong> '.$course_sname_str.'</p> ';
			}
          
		  
		  $attendance_header.='<style>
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
        
          <table border="0" cellpadding="5" cellspacing="0" class="table table-bordered"  id="payroll_'.$table_flag.'">
          <thead>
          <tr>
          <th height="100" width="30">S.No</th>
          <th width="100" nowrap>Roll No</th>
          <th width="200">Student Name</th>';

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
              $att_current_day=strtolower(date('l',$m));

                
              $attendance_header.='
              <th width="20" nowrap><div class="att_vtext">'.substr(date('d-m-y | D',$m),0,-1).'</div></th>';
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
          <tbody>
          </tbody></table>';


          $counter=0;
          $sid_fill=array(); 
          
          while(($row_section=mysqli_fetch_array($result_sub))!=false)
          {
              $sid=trim($row_section[0]);
              if(in_array($sid,$sid_fill)==false)
              {
                $sid_fill[]=$sid;
                $search_details_input_list.='
                <input type="hidden" name="s_student[]" value="'.$sid.'" />
                <input type="hidden" name="s_flag[]" value="'.$table_flag.'" />
                <input type="hidden" name="s_count[]" value="'.$counter.'" />
				';
                $counter++;
              } 
          }
		  
		$table_flag++;
		
		if($table_flag%3==0)
                $attendance_header.='<div style="width:100%;height:10px; clear:both; page-break-after:always;"> </div>';

        }
		 }
		 
      }
       
	  ?>

      <div class="form-group " id="generate_btn"
      <?PHP  if($search_details_input_list) echo "style='display:none;'"; ?>>
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-2">
        <button type="submit" name="Submit" value="Generate" class="btn btn-lg btn-danger">Generate</button> </div>

        <?PHP
        if($search_details_input_list)
        { ?>
        <div class="col-sm-1">
      <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','')" /></div>
          <?PHP



          /*$att_header=array();
          $att_header[0]=$report_type.' Attendance Report';
          $att_header[1]=$from_date_ref.' to '.$to_date_ref;
          callPrintHeader($att_header); */
          
          $att_header=array(); 
          $att_header[0]=$report_type.' Attendance Report';
          if($single_course_header)
          $att_header[1]=$single_course_header.$course_year; 
          else
          $att_header[1]='Academic Year: '.$course_year;  
          $att_header[2]=date('d-m-Y',strtotime($from_date_ref)).' to '.date('d-m-Y',strtotime($to_date_ref));
          $print_setup=callPrintSetup(16);    
          callPrintHeader($att_header,$print_setup); 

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

<?PHP } } ?>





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
     $('#course_name').change(function(){}).multipleSelect({ });
     $('#search_subject').change(function(){}).multipleSelect({ });
     setDatepicker("#from_date","#to_date");
   });

      <?PHP if($search_details_input_list) echo "$(document).ready(function() { generateAttendance(0); $('#gen-container').css('display','block'); });"; ?>

      function generateAttendance(i)
      {
        var s_student=document.getElementsByName('s_student[]');
		var s_flag=document.getElementsByName('s_flag[]');
		var s_count=document.getElementsByName('s_count[]');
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
		var s_flag_id=s_flag[i].value
        var rcourse=document.getElementById('rcourse_'+s_flag_id).value;
        var rsubject=document.getElementById('rsubject_'+s_flag_id).value;
		
        $.ajax({
        type:"GET",
        url:"pg_stipend_attn_report_more.php?fmonth="+fmonth+"&tmonth="+tmonth+"&rtype="+rtype+"&icache="+icache+"&id="+s_count[i].value+"&s_student="+s_student[i].value+"&rcourse="+encodeURIComponent(rcourse)+"&rsubject="+encodeURIComponent(rsubject)+"&flag=1",
        cache:false,
        success:function(responseText)
          {
          var obj = JSON.parse(responseText);
          precentage=parseInt(i/slength);
          $(obj[0]).appendTo("table#payroll_"+s_flag_id);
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
