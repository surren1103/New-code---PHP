<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST'){
  $course_name=$_POST['course_name']; 
  $from_date_ref=$_POST['from_date'];
  $to_date_ref=$_POST['to_date']; 
 $postdata=addslashes(implode(',',$course_name).' __ '.$from_date_ref.' __ '.$to_date_ref);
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
$academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_array['P.G']=$row_c_academic['pg_academic_year'];
 
 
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
        Course
        </label>
        <div class="col-sm-3">
        <select name="course_name[]" id="course_name" class="form-control" multiple>  
     <?PHP
     $final_academic_year=$academic_year_array['P.G'];
     
     
     $ref_course_id='';
     $ref_academic_year='';
     $ref_current_year='';
     $ref_course_name='';
     $ref_academic_type='';
     $course_list_string='';
     $course_name_ref=$_POST['course_name'];
     $search_subject_ref=$_POST['search_subject'];
	 $final_course_name_ref=array();

      $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND course_name="P.G" ORDER BY c_order ASC';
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
          $a_year_temp1=explode('-',$academic_year_array[$course_name]);
          $a_year_1=$a_year_temp1[0];
           if($full_part_time=='Full Time')
          $full_part_time='FT';
          else
          $full_part_time='PT';


      $ac_year=$final_academic_year;//$i.'-'.($i+1);
      echo '<optgroup label="'.$degree_name.$department_name.' | '.$ac_year.'" >';
      for($i=1;$i<=$course_duration;$i++)
     	{
      $cyear=$i;
      $cyear_label=convertNYear($cyear, $course_name);

      if(in_array($c_id.'___'.$ac_year.'___'.$cyear,$course_name_ref)==true)
      {
		  $final_course_name_ref[$c_id.'___'.$ac_year.'___'.$cyear]['id']=$c_id.'___'.$ac_year.'___'.$cyear.'___regular___'.$course_name;
		  $final_course_name_ref[$c_id.'___'.$ac_year.'___'.$cyear]['name']=$cyear_label.' Year '.$degree_name.$department_name;
		  $final_course_name_ref[$c_id.'___'.$ac_year.'___'.$cyear]['sname']=$cyear_label.$department_name;
		  $final_course_name_ref[$c_id.'___'.$ac_year.'___'.$cyear]['year']=$ac_year;
       
        echo '<option value="'.$c_id.'___'.$ac_year.'___'.$cyear.'" selected="selected">'.$cyear_label.' Year </option>';
      }
      else
      echo '<option value="'.$c_id.'___'.$ac_year.'___'.$cyear.'">'.$cyear_label.' Year </option>';




     	}
      echo '</optgroup>';


         }
 
         ?>
       </select> 
        </div> 
      </div>
      
             <div class="form-group ">
        <label  class="control-label col-sm-2"> Date </label>
        <div class="col-sm-2">
          <input name="from_date" type="text" class="form-control calendar" id="from_date"  value="<?PHP echo $from_date_ref ?>" /></div>
        <div class="col-sm-2">
          <input name="to_date" type="text" class="form-control calendar" id="to_date"  value="<?PHP echo $to_date_ref ?>" />  </div>
      </div>
      
       <div class="form-group ">
           <label class="col-sm-2"></label>
      <div class="col-sm-3">
        <button type="submit" name="Submit" value="Generate" class="btn btn-lg btn-danger">Go</button> </div>
        <?PHP if(sizeof($final_course_name_ref)>0 && $from_date_ref && $to_date_ref && $_POST['Submit']=='Generate'){ 
        
        $att_header=array();
          $att_header[0]='P.G Punch Report';
          $att_header[1]=date('d-m-Y',strtotime($from_date_ref)).' to '.date('d-m-Y',strtotime($to_date_ref));
          $att_header[2]='Academic Year: '.$final_academic_year;
          $print_setup=callPrintSetup(16);    
          callPrintHeader($att_header,$print_setup); 
          
          ?>
        <div class="col-sm-3">
      <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','')" /></div>
      <?PHP } ?>
         </div>
        
      
     <?PHP if(sizeof($final_course_name_ref)>0 && $from_date_ref && $to_date_ref && $_POST['Submit']=='Generate'){ 
     
     $from_date_ref=date('Y-m-d',strtotime($from_date_ref));
     $to_date_ref=date('Y-m-d',strtotime($to_date_ref));
     
     ?>
       <div class="form-group ">
           <div class="col-sm-8" id="att_report_span">
           
                  
        <?PHP
        $counter=0;
        $final_student_att=array(); 
        
        echo '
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
        <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" >
                 <thead>  <tr bgcolor="#CCCCCC">
                  <th width="30" height="100">#</th>
                  <th width="200" nowrap>Student Name</th> ';
            ksort($f_punch_array);
            $colspan=2;
            
            $att_from_date=strtotime($from_date_ref);
            $att_to_date=strtotime($to_date_ref);
            $att_current_date=date('Y-m-d',$att_from_date);
            for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
            { 
                $att_current_date=date('Y-m-d',$m);
                $final_student_att[]=$m;
             
                echo '<th width="20" nowrap><div class="att_vtext">'.date('d-m-y | D',$m).'</div></th>';
                $colspan++;
            }
            echo '</tr></thead>';
    
            $t_from_date=strtotime(date('Y-m',$att_from_date).'-01');
            $t_to_date=strtotime(date('Y-m',$att_to_date).'-01');
            $t_current_date=$t_from_date;
            $t_punchtime_list=array();
            for($pt=$t_from_date;$pt<=$t_to_date;$pt=strtotime(date('Y-m-d',strtotime($t_current_date.' +1 day')))){
            $t_current_date=date('Y-m-d',$pt);
            $ptxt='punchtimedetails_'.date('Y',$pt).ceil(date('m',$pt)/4);
            $t_punchtime_list[$ptxt]=$ptxt;
            }
    
            
        foreach($final_course_name_ref as $cid => $cdetails)
        {
            $csplit=explode('___',$cid);
            
            $course_id=$csplit[0];
            $a_year=$csplit[1]; 
            $c_year=$csplit[2];
            
            $sql_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id, A.register_no, A.student_name, A.student_initial  FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id AND A.course_id=B.course_id AND A.register_no=B.register_no WHERE A.del=1 AND B.del=1 AND A.course_id='$course_id' AND B.current_year='$c_year' AND B.academic_year='$a_year'  AND (A.releaving_date='0000-00-00' OR A.releaving_date>='$from_date_ref') ORDER BY A.register_no ASC ");
            if(mysqli_num_rows($sql_stu)>0)
            {
            
            echo ' <tr bgcolor="#F4F4F4">
                  <td colspan="'.$colspan.'">'.$cdetails['sname'].'</td> 
                  </tr>'; 
                  
             while(($row_stu=mysqli_fetch_array($sql_stu))!=false)
             {
                 $stu_id=$row_stu[0];
                 $reg_no=$row_stu[1];
                 $stu_name=trim(stripslashes($row_stu[2].' '.$row_stu[3]));
                 
                 
                 $f_punch_array=array();
                 foreach($t_punchtime_list as $tbl_name){
                     $sql_punch=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT p_date  FROM $tbl_name WHERE DATE(p_date)>='$from_date_ref'  AND DATE(p_date)<='$to_date_ref' AND tktno='$reg_no' ORDER BY p_date ASC ");   
                     while(($row_punch=mysqli_fetch_array($sql_punch))!=false)
                     {
                         $sdt=strtotime(date('Y-m-d',strtotime($row_punch[0])));
                         $f_punch_array[$sdt][]=date('h:ia',strtotime($row_punch[0]));
                     }
                 }
                 
                 echo '<tr><td>'.(++$counter).'</td>
                  <td>'.$reg_no.'<br>'.$stu_name.'</td> ';
                  foreach($final_student_att as $adt)
                  echo '<td>'.implode(', ',$f_punch_array[$adt]).'</td>'; 
                  echo '</tr>';
             }
             
            }
             
             
        } 
         echo '
        </table>';
              
        ?>
        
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

   $(document).ready(function() {
       
     $('#course_name').change(function(){}).multipleSelect({ });
     setDatepicker("#from_date","#to_date");
   });
 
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
