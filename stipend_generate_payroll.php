<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST'){
  $search_category=$_POST['search_category'];
  $payroll_month=$_POST['payroll_month'];
  $g_staff_list=$_POST['g_staff_list'];
 $postdata=addslashes(implode(',',$search_category).' __ '.$payroll_month);
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Generate','Successful',$postdata,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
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

$sql_mcheck=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM stipend_payroll_log where del=1 AND payroll_month='$pmonth_start_date' AND payroll_type='Salary' AND payroll_complete=1"));
if($sql_mcheck==0){
      $generated_color='';
      $result_pcal=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT DISTINCT(payroll_type) FROM  stipend_payroll_log WHERE del=1 AND payroll_month="'.$month_start_date.'" AND payroll_complete=1'));
      if($result_pcal>0)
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
            <textarea name="g_staff_list"  class="form-control"><?PHP echo $g_staff_list ?></textarea>
            
        </div>
      </div>
            
            

<?PHP
//  echo $payroll_month_ref;
if($_POST['Submit']=='Generate' && sizeof($search_category)>0 && $payroll_month_ref)
{
   
    $firstDayDateTime = new DateTime($payroll_month_ref);

// Get the last day of the month
$lastDayOfMonth = $firstDayDateTime->format('Y-m-t');

// $lastDayOfMonth =date('Y-m-d');

$student_search_str='';
  if($g_staff_list){
      $stf_list=explode(',',$g_staff_list);
      foreach($stf_list as $s_stid){
          $s_stid=trim($s_stid);
          if($s_stid){
              $student_search_str.=" A.register_no='$s_stid' OR";
          }
          
      }
      if($student_search_str)
      {
          $student_search_str=" AND (".substr($student_search_str,0,-2).")";
      }
  }
    
  $search_input_list='';
  $search_details_input_list='
  <input type="hidden" id="pmonth" name="pmonth" value="'.strtotime($payroll_month_ref).'"/>
  <input type="hidden" id="tmonth" name="tmonth" value="'.strtotime($lastDayOfMonth).'"/>
  <input type="hidden" name="s_cate" id="s_cate" value="'.implode(',',$search_category).'" />';
  foreach($search_category as $course)
  {
      
      $course_details=explode('_',$course);
      
      $course_name=$course_details[0];
      $current_year=$course_details[1];
      $course_acyear=$course_details[2];
      
      $search_details_input_list.='<input type="hidden" id="ac_year" value="'.$course_acyear.'" />';
      if($course_name=='ug')
      {
          $course_id_res=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT id FROM `basic_setup_course_tb` WHERE course_name='U.G' AND del=1"));
          $course_id=$course_id_res[0];
          
          $sql_sub='SELECT A.register_no FROM student_academic_tb AS A INNER JOIN student_profile_tb AS B ON A.register_no=B.register_no WHERE A.del=1 AND B.del=1 AND A.course_id="'.$course_id.'" AND A.academic_year="'.$course_acyear.'"  AND A.current_year="'.$current_year.'" AND (B.releaving_date="0000-00-00" OR B.releaving_date>"'.$payroll_month_ref.'") '.$student_search_str.'  ORDER BY A.academic_year DESC, A.register_no ASC';
          $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub); 
          while(($row_section=mysqli_fetch_array($result_sub))!=false)
          {
              $sid=trim($row_section[0]);
            //   echo $sid."-".$course_name."<br>";
              
              $search_details_input_list.='
                <input type="hidden" name="s_student[]" value="'.$sid.'" />';
                
          }
      }
      
      if($course_name=='pg')
      {
          
          $course_id_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT id FROM `basic_setup_course_tb` WHERE course_name='P.G' AND del=1");
          
          $course_id_str='';
          while(($course_id_res=mysqli_fetch_array($course_id_sel))!=false)
          {
              $course_id=$course_id_res[0];
              
              $course_id_str.=' A.course_id="'.$course_id.'" OR ';
          }
          
          if($course_id_str)
          {
              $course_id_str=' AND ('.substr($course_id_str,0,-3).')';
          }
          
          
          $sql_sub='SELECT A.register_no FROM student_academic_tb AS A INNER JOIN student_profile_tb AS B ON A.register_no=B.register_no WHERE A.del=1 AND B.del=1 AND A.academic_year="'.$course_acyear.'"  AND A.current_year="'.$current_year.'"  '.$course_id_str.' AND (B.releaving_date="0000-00-00" OR B.releaving_date>"'.$payroll_month_ref.'") '.$student_search_str.' ORDER BY A.academic_year DESC, A.register_no ASC';
        //   echo $sql_sub;
          $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub); 
          while(($row_section=mysqli_fetch_array($result_sub))!=false)
          {
              $sid=trim($row_section[0]);
              
            //   echo $sid."-".$course_name."<br>";
              
              $search_details_input_list.='
                <input type="hidden" name="s_student[]" value="'.$sid.'" />';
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
    //  console.log(s_staff);
     var s_cate=document.getElementById('s_cate').value;
     var pmonth=document.getElementById('pmonth').value;
     var tmonth=document.getElementById('tmonth').value;
     var ac_year=document.getElementById('ac_year').value;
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
