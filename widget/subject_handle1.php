<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
ini_set('max_execution_time', 90);
if($_SERVER['REQUEST_METHOD']=='POST'){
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
        <div class="col-sm-2">
          <select name="course_name" id="course_name" class="form-control" >
     <option value="">--Select Course--</option>
     <?PHP
     $ref_course_id='';
     $ref_academic_year='';
     $ref_current_year='';
     $ref_course_name='';
     $ref_academic_type='';
     $course_list_string='';
     $selected_course_name='';
     $course_name_ref=$_POST['course_name'];

      $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 ORDER BY c_order ASC';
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
          $a_year_temp1=explode('-',$academic_year_array[$course_name]);
          $a_year_1=$a_year_temp1[0];
           if($full_part_time=='Full Time')
          $full_part_time='FT';
          else
          $full_part_time='PT';


      $ac_year=$academic_year_array[$course_name];//$i.'-'.($i+1);
      echo '<optgroup label="'.$degree_name.$department_name.' | '.$ac_year.'" />';
      for($i=1;$i<=$course_duration;$i++)
     	{
      $cyear=$i;
      $cyear_label=convertNYear($cyear, $course_name);

      if($course_name_ref==$c_id.'___'.$ac_year.'___'.$cyear)
      {
      $ref_course_id=$c_id;
      $ref_academic_year=$ac_year;
      $ref_course_name=$course_name;
      $ref_current_year=$cyear;
      $ref_academic_type='Regular';

      $selected_course_name=$cyear_label.'  '.$degree_name.$department_name;

      $course_list_string=$ref_course_id.'___'.$ref_academic_year.'___'.$ref_current_year.'___'.$ref_academic_type.'___'.$ref_course_name;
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


      <div class="form-group "  >
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-3">
        <button type="submit" name="Submit" value="Generate" class="btn btn-lg btn-danger">Go</button> </div>

        <?PHP
        if($_POST['Submit']=='Generate' && $course_name_ref &&  $from_date_ref && $to_date_ref )
        { ?>
        <div class="col-sm-3">
      <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','')" /></div>
          <?PHP



          $att_header[0]='Teaching Schedule';
          $att_header[1]=$from_date_ref.' to '.$to_date_ref;
          callPrintHeader($att_header,'1');

        }
        ?>

      </div>


      <?PHP
     if($_POST['Submit']=='Generate' && $course_name_ref &&  $from_date_ref && $to_date_ref )
     {

          ?>
           <div class="form-group ">
                   <div class="col-sm-12" id="att_report_span">
<?PHP

       $a_year_temp=$ref_academic_year;
       $course_name=$ref_course_name;
       $degree_name=$ref_course_id;
       $current_year=$ref_current_year;
       $academic_type='Regular';

       $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM basic_subject_batch_tb WHERE
       course_id="'.$degree_name.'" AND academic_year="'.$a_year_temp.'" AND
       current_year="'.$current_year.'" AND academic_type="'.$academic_type.'" AND del=1 ORDER BY batch_no+0 DESC LIMIT 0,1'));

       $total_batch_ref=1;
       if($sql_batch[0]>0)
       $total_batch_ref=$sql_batch[0];

       $sub_batch=array();
       $bch_str='A';
       for($bch=1;$bch<=$total_batch_ref;$bch++)
       $sub_batch[$bch]=$bch_str++;


       include("timetable.php");
      $fresult=getTimeTable($course_name, $current_year, $academic_type);
      $max_period=$fresult['max'];
      $first_day=$fresult['first'];
      $final_period_array=$fresult['time'];
      $fmax_period=1;
      $f_period_time=array();
      foreach($final_period_array as $day => $day_period)
      {
           $a_prd=1;
           $p_ft=$p_tt='';
           for($i=1;$i<=$max_period;$i++)
           {
                $prd_no=$day_period[$i]['period'];
                $f_time=$day_period[$i]['ftime'];
                $t_time=$day_period[$i]['ttime'];
                $t_col=$day_period[$i]['col'];
                $p_ft=$f_period_time[$day][$a_prd-1]['f'];
                $p_tt=$day_period[$day][$a_prd-1]['t'];
                if(is_numeric($prd_no))
                {
                     if($p_ft!=$f_time && $p_tt!=$t_time)
                     {
                          $f_period_time[$day][$a_prd]['f']=$f_time;
                          $f_period_time[$day][$a_prd]['t']=$t_time;
                          $a_prd++;
                          if($a_prd>$fmax_period)
                          $fmax_period=$a_prd;
                     }
                }

           }
      }
     /* echo '<pre>';
      print_r($final_period_array);
      print_r($f_period_time);
      echo '</pre>';*/

       $from_date_ref=date('Y-m-d',strtotime($from_date_ref));
       $to_date_ref=date('Y-m-d',strtotime($to_date_ref));
       $from_date_str=strtotime($from_date_ref);
       $to_date_str=strtotime($to_date_ref);
       $f_total_array=array();



     $subject_list_array=array();
     $dept_list_string='';
     $subject_list_string='';
     $subject_list_string1='';
     $sql_sub="SELECT A.subject_id, A.subject_name, B.id, B.subject_id, B.subject_name, B.subject_category, B.s_batch, B.department, B.room_no FROM basic_setup_subject_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.id=B.rid WHERE A.del=1 AND A.academic_year='$a_year_temp' AND A.course_id='$degree_name' AND A.semester_no='$current_year' AND B.del=1 ORDER BY A.subject_order ASC";
     $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
     while(($row_tsection=mysqli_fetch_array($result_sub))!=false)
     {
         $subject_id=$row_tsection[0];
         $subject_name=$row_tsection[1];
         $t_sid=$row_tsection[2];
         $t_subject_id=$row_tsection[3];
         $t_subject_name=$row_tsection[4];
         $t_subject_cat=$row_tsection[5];
         $t_batch=$row_tsection[6];
         $t_dept=$row_tsection[7];
         $t_room_no=$row_tsection[8];

         $subject_id=stripslashes($subject_id);
         $subject_name=stripslashes($subject_name);
         $t_subject_id=stripslashes($t_subject_id);
         $t_subject_name=stripslashes($t_subject_name);
         $t_subject_cat=$subject_subcat_array[$t_subject_cat];

          $subject_id_tmp=$t_sid;
          $fname=$t_subject_name.$batch_str;
          $subject_list_array[$subject_id_tmp]['name']=$fname;
          $subject_list_array[$subject_id_tmp]['sid']=$subject_id;
          $subject_list_array[$subject_id_tmp]['batch']=$t_batch;
          $subject_list_array[$subject_id_tmp]['room']=$t_room_no;
          $dept_list_string.=$t_dept.',';

     }

     $sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, machine_id, room_name from  rooms_tb where del=1");
     $machine_array=array();
     $room_array=array();
     while(($row_room=mysqli_fetch_array($sql_query))!=false)
     {
       $room_id=$row_room[0];
       $machine_id=$row_room[1];
       $room_name=$row_room[2];
       $room_array[$room_id]=$room_name;

       $machine_array_string='';
       if($room_id && $machine_id)
       {
         $machine_id_list=explode(',',$machine_id);
         foreach($machine_id_list as $mid)
         {
           $mid=trim($mid);
           if($mid)
           $machine_array_string.=" flag='$mid' OR";
         }
       }
       if($room_id && $room_name)
       {
         $machine_id_list=explode(',',$room_name);
         foreach($machine_id_list as $mid)
         {
           $mid=trim($mid);
           if($mid)
           $machine_array_string.=" flag='$mid' OR";
         }
       }
       if($machine_array_string)
       {
         $machine_array_string=" AND ( ".substr($machine_array_string,0,-2)." )";
         $machine_array[$room_id]=$machine_array_string;
       }
     }

     $sql_staff="SELECT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date >= '$from_date_ref') AND B.del=1  AND B.is_academic=1 ORDER BY A.staff_id ASC";
     $result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
     while(($row_staff=mysqli_fetch_array($result_staff))!=false)
     {
      $st_id=$row_staff['id'];
      $staff_id=$row_staff['staff_id'];
      $name_title=$row_staff['staff_title'];
      $staff_name=$row_staff['staff_name'];
      $staff_initial=$row_staff['staff_initial'];
      $st_label=stripslashes(trim($name_title.'. '.$staff_initial.' '.$staff_name));
      $staff_list_array[$st_id]['id']=$staff_id;
      $staff_list_array[$st_id]['name']=$st_label;
     }


     echo '
     <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered">
     <tr bgcolor="#F4F4F4">
     <td width="10%" height="30" nowrap="nowrap" class="tt_time">Date/Period </td> ';
     for($i=1;$i<=$fmax_period;$i++)
     {
       echo '<td  class="tt_time" nowrap> '.$i.' </td>';
     }
     echo '</tr>';


     $att_from_date=$from_date_str;
     $att_to_date=$to_date_str;
     $att_current_date=date('Y-m-d',$att_from_date);
     for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
     {
      $att_current_date=date('Y-m-d',$m);
      $att_current_day=strtolower(date('l',$m));
      $day=strtolower($att_current_day);
      $tbl_name='punchtimedetails_'.date('Y',strtotime($att_current_date)).ceil(date('m',strtotime($att_current_date))/4);
      echo '
     <tr>
     <td height="30" nowrap="nowrap" class="tt_time">'.date('d-m-y\<\b\r\>l',strtotime($att_current_date)).' </td> ';
     $prd_date_time=$f_period_time[$day];
     for($i=1;$i<=$fmax_period;$i++)
     {

           $sql_tsub=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT subject_id, staff_id, id,  batch_no, from_date, to_date FROM timetable_tb WHERE del=1 AND course_id='$degree_name' AND academic_year='$a_year_temp' AND current_year='$current_year' AND academic_type='$academic_type' AND t_day='$day' AND period='$i' AND from_date!='0000-00-00' AND from_date<='$att_current_date' AND (to_date='0000-00-00' OR to_date>='$att_current_date' )  ORDER BY id ASC");


           $att_ftime=$att_ttime='';
           if($prd_date_time[$i]['f'] && $prd_date_time[$i]['t'])
           {
                $att_ftime=$att_current_date.' '.$prd_date_time[$i]['f'];
                $att_ttime=$att_current_date.' '.$prd_date_time[$i]['t'];

                $att_ftime=strtotime($att_ftime." -10 minutes");
                $att_ttime=strtotime($att_ttime);
                $att_ftime=date('Y-m-d H:i:s',$att_ftime);
                $att_ttime=date('Y-m-d H:i:s',$att_ttime);
           }

           $staff_id_list='';
           while(($row_tsub=mysqli_fetch_array($sql_tsub))!=false)
           {
                $subid=$row_tsub[0];
                $stfid=$row_tsub[1];
                $tt_batch_str='';

                $machine_id=$subject_list_array[$subid]['room'];
                $machine_id=$machine_array[$machine_id];

                if($subject_list_array[$subid]['batch']==1)
                {
                    $tt_batch_list=explode(',',$row_tsub[3]);
                    foreach($tt_batch_list as $btchno)
                    $tt_batch_str.=$sub_batch[$btchno].', ';

                    if($tt_batch_str)
                    $tt_batch_str=', #'.substr($tt_batch_str,0,-2);
                }
                $stfid_list=explode(',',$stfid);
                foreach($stfid_list as $st_id)
                {
                $st_id_0=$staff_list_array[$st_id]['id'];
                if($st_id_0)
                {
                $att_status='';
                if($machine_id)
                {
                    $st_id_1='0'.$st_id_0;
                    $sql_att=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT p_date  FROM $tbl_name WHERE (tktno='$st_id_0' OR tktno='$st_id_1') AND p_date>='$att_ftime' AND p_date<='$att_ttime'   $machine_id   ORDER BY p_date ASC");
                    if(mysqli_num_rows($sql_att)>0)
                    {
                         $row_att=mysqli_fetch_array($sql_att);
                         $att_status=date('h:i a',strtotime($row_att[0]));
                    }
                    else
                    $att_status="No FP";

               }
               else
                    $att_status="Room no. Empty";
                $staff_id_list.= '<span title="'."SELECT p_date  FROM $tbl_name WHERE (tktno='$st_id_0' OR tktno='$st_id_1') AND p_date>='$att_ftime' AND p_date<='$att_ttime'   $machine_id   ORDER BY p_date ASC".'">'.$subject_list_array[$subid]['sid'].$tt_batch_str.' ('.$st_id_0.'): '.$att_status.'</span><br>';
                }
                }
           }

       echo '<td  class="tt_time" nowrap> '.$staff_id_list.' </td>';
     }
     echo '</tr>';




     }

     echo '</table>';







?>
</div>
</div>
<?PHP }
?>

<?PHP



?>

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
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker']; ?>
   <script>

   $(function(){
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
