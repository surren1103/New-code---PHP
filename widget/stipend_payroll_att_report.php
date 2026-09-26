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
  $r_payroll_month=$payroll_month;
  $g_staff_list=$_POST['g_staff_list'];
  $r_report_type=$_POST['report_type'];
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

     $sql_month="SELECT DISTINCT(payroll_month) FROM stipend_payroll_log where del=1 AND payroll_month>='".ATT_MONTH_FROM."' GROUP BY payroll_month  ORDER BY payroll_month DESC";
     $result_month=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_month);
     while(($row_month=mysqli_fetch_array($result_month))!=false)
     {
     $payroll_month=$row_month['payroll_month'];
     if(ATT_MONTH_SHOW=='1')
          $mlabel=date('F Y',strtotime($payroll_month));
     else
     {
          $mlabel=date('F',strtotime($payroll_month."-1 month")).' - '.date('F Y',strtotime($payroll_month));
          if(date('m',strtotime($payroll_month))=='01')
          $mlabel=date('M y',strtotime($payroll_month."-1 month")).' - '.date('F Y',strtotime($payroll_month));
     }

     if($r_payroll_month==($payroll_month))
     {
     echo '<option value = "'.$payroll_month.'" selected="selected">'.$mlabel.'</option>';
     $payroll_month_ref=date('Y-m-d',strtotime($payroll_month));
     }
     else
     echo '<option value = "'.$payroll_month.'">'.$mlabel.'</option>';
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
        
        $c1=$c2='';
          if($r_report_type=='Report')
               $c2='checked';
          else
          {
               $r_report_type='Statement';
               $c1='checked';
          }

       ?>
       </select>




        </div>
      </div>
      
      <div class="form-group ">
        <label  class="control-label col-sm-2"> Show </label>
        <div class="col-sm-8">
          <label ><input name="report_type" type="radio" id="report_type" value="Statement" <?PHP echo $c1 ?> /> Statement &nbsp; </label>
          <label ><input name="report_type" type="radio" id="report_type" value="Report" <?PHP echo $c2 ?> /> Report &nbsp; </label> </div>
      </div>
      
       <div class="form-group " style="display:none">
        <label  class="control-label col-sm-2">
        Staff ID
        </label>
        <div class="col-sm-3">
            <textarea name="g_staff_list"  class="form-control"><?PHP echo $g_staff_list ?></textarea>
            
        </div>
      </div>
      
      <div class="form-group " id="generate_btn"
      <?PHP  if($search_details_input_list) echo "style='display:none;'"; ?> >
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-3">
        <button type="submit" name="Submit" value="Generate" class="btn btn-lg btn-danger">Generate</button> </div>
        
            
            

<?PHP
//  echo $payroll_month_ref;
if($_POST['Submit']=='Generate' && sizeof($search_category)>0 && $payroll_month_ref)
{
?>
<div class="col-sm-3">
  <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','salary_style_id')" /></div>
          <?PHP
          $att_header=array();
          $print_setup=callPrintSetup(2);
          if($r_report_type=='Report')
          $att_header[0]=$print_setup['title'];
          else
          $att_header[0]='Attendance Statement';
          $att_header[1]=$print_setup['sub_title'];
          $att_header[2]=date('F Y',strtotime($payroll_month_ref));
         callPrintHeader($att_header,$print_setup,'');

        
        ?>
      
      </div>
      <br>
<?PHP
    $firstDayDateTime = new DateTime($payroll_month_ref);

// Get the last day of the month
$lastDayOfMonth = $firstDayDateTime->format('Y-m-t');

// $lastDayOfMonth =date('Y-m-d');
    
  $search_input_list='';
  $search_details_input_list='
  <input type="hidden" id="pmonth" name="pmonth" value="'.strtotime($payroll_month_ref).'"/>
  <input type="hidden" id="tmonth" name="tmonth" value="'.strtotime($lastDayOfMonth).'"/>
  <input type="hidden" name="s_cate" id="s_cate" value="'.implode(',',$search_category).'" />
  <input type="hidden" id="report_type1" name="report_type1" value="'.$r_report_type.'" />
  ';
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
          
          $sql_sub='SELECT A.register_no FROM student_academic_tb AS A INNER JOIN student_profile_tb AS B ON A.register_no=B.register_no WHERE A.del=1 AND B.del=1 AND A.course_id="'.$course_id.'" AND A.academic_year="'.$course_acyear.'"  AND A.current_year="'.$current_year.'" AND (B.releaving_date="0000-00-00" OR B.releaving_date>"'.$payroll_month_ref.'")  ORDER BY A.academic_year DESC, A.register_no ASC';
          $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub); 
          while(($row_section=mysqli_fetch_array($result_sub))!=false)
          {
              $sid=trim($row_section[0]);
              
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
          
          
          $sql_sub='SELECT A.register_no FROM student_academic_tb AS A INNER JOIN student_profile_tb AS B ON A.register_no=B.register_no WHERE A.del=1 AND B.del=1 AND A.academic_year="'.$course_acyear.'"  AND A.current_year="'.$current_year.'"  '.$course_id_str.' AND (B.releaving_date="0000-00-00" OR B.releaving_date>"'.$payroll_month_ref.'") ORDER BY A.academic_year DESC, A.register_no ASC';
        //   echo $sql_sub;
          $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub); 
          while(($row_section=mysqli_fetch_array($result_sub))!=false)
          {
              $sid=trim($row_section[0]);
              
              $search_details_input_list.='
                <input type="hidden" name="s_student[]" value="'.$sid.'" />';
          }
          
      }
      
      
  }

}
  ?>

      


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
          <th width="200">Student Name</th>';
          $att_from_date=strtotime($payroll_month_ref);
          $att_to_date=strtotime($lastDayOfMonth);
          
          if($r_report_type=='Statement')
          {
            $att_current_date=date('Y-m-d',$att_from_date);
             for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
             {
               $att_current_date=date('Y-m-d',$m);
               echo '
               <th width="20" nowrap class="valign_btm"><div class="att_vtext">'.date('d-m-y | D',$m).'</div></th>';
             }
            
          }
          
         echo '<th width="40">T.D</th>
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
  <textarea id="salary_style_id" style="display:none;"><?PHP $style_txt="<link href='css/salary.css?v=".date('dmyHis')."' rel='stylesheet' type='text/css' />"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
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
     var report_type=document.getElementById('report_type1').value;
     console.log(report_type);
     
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
     url:"stipend_payroll_att_report_more.php?pmonth="+pmonth+"&ac_year="+ac_year+"&report_type="+report_type+"&tmonth="+tmonth+"&id="+i+"&s_staff="+s_staff[i].value+"&flag=1",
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
   else
   {
       $('#att_report_span').css('display','block');
         $('#generate_btn').css('display','block');
         $('#gen-container').css('display','none');
   }
   
   }
//   function callCupdate()
//   {

//       var s_cate=document.getElementById('s_cate').value;
//       var pmonth=document.getElementById('pmonth').value;
//       var tmonth=document.getElementById('tmonth').value;
//       $('#gen-text').html('Updating please wait...');
//      $.ajax({
//      type:"GET",
//      url:"stipend_payroll_att_report_more.php?pmonth="+pmonth+"&tmonth="+tmonth+"&s_cate="+s_cate+"&flag=2",
//      cache:false,
//      success:function(responseText)
//       {
//          $('#att_report_span').css('display','block');
//          $('#generate_btn').css('display','block');
//          $('#gen-container').css('display','none');
//       }
//      });
//   }
   </script>

  </body>
</html>
