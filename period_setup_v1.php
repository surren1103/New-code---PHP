<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{

  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['Submit']=='Update')
  {
    $cyear=$_POST['cyear'];
    $acyear=$_POST['acyear'];
    $syear=$_POST['syear'];
    $cou_id=$_POST['cou_id'];
    $cname=$_POST['cname'];
    $cacademic=$_POST['cacademic'];

    $cou_id=addslashes($cou_id);
    $cname=addslashes($cname);
    $acyear=addslashes($acyear);
    $cyear=addslashes($cyear);
    $syear=addslashes($syear);
    $cacademic=addslashes($cacademic);

    $sql_query='UPDATE period_config_tb_v1 SET
    del= "0",
    updated_dt= "'.$a_user_dt.'",
    updated_ip= "'.$a_user_ip.'",
    updated_by= "'.$a_username.'"
    where del=1 AND
    course_name = "'.$cname.'" AND
    course_id = "'.$cou_id.'" AND
    academic_year = "'.$acyear.'" AND
    year_year = "'.$cyear.'" AND
    semester_year = "'.$syear.'" AND
    academic_type = "'.$cacademic.'"';
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);

   $sql_query='UPDATE period_set_up_v1 SET
    del= "0",
    updated_dt= "'.$a_user_dt.'",
    updated_ip= "'.$a_user_ip.'",
    updated_by= "'.$a_username.'"
    where del=1 AND 
    course_name = "'.$cname.'" AND
    course_id = "'.$cou_id.'" AND
    academic_year = "'.$acyear.'" AND
    year_year = "'.$cyear.'" AND
    semester_year = "'.$syear.'" AND
    academic_type = "'.$cacademic.'"';
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);

    $day_id=$_POST['day_id'];
    $period_day=$_POST['period_day'];
    $period_combined=$_POST['period_combined'];

    $break_period=$_POST['break_period'];
    $period_per_day=$_POST['period_per_day'];
    $c_period_day=$_POST['c_period_day'];
    $c_period_list=implode(',',$c_period_day);


    $break_period=addslashes($break_period);
    $period_per_day=addslashes($period_per_day);
    $c_period_list=addslashes($c_period_list);
    for($i=0;$i<sizeof($period_day);$i++)
    {
        $day_id[$i]=addslashes($day_id[$i]);
        $period_day[$i]=addslashes($period_day[$i]);
        $period_combined[$i]=addslashes($period_combined[$i]);
        $sql_query='';
        if($day_id[$i]=='')
        {
          $sql_query="INSERT INTO period_config_tb_v1(course_name,course_id, academic_year, year_year, semester_year, academic_type,  period_day, 	period_combine, 	period_list, period_per_day, period_break,  created_dt, created_ip, created_by) VALUES ('$cname', '$cou_id', '$acyear', '$cyear', '$syear',  '$cacademic', '$period_day[$i]', '$period_combined[$i]', '$c_period_list', '$period_per_day', '$break_period',  '$a_user_dt', '$a_user_ip', '$a_username') ";
        }
        else if($day_id[$i] && is_numeric($day_id[$i]))
        {
          $sql_query='UPDATE period_config_tb_v1 SET
          period_day= "'.$period_day[$i].'",
          period_combine= "'.$period_combined[$i].'",
          period_list= "'.$c_period_list.'",
          period_per_day= "'.$period_per_day.'",
          period_break= "'.$break_period.'",
          del= "1",
          updated_by= "'.$a_username.'",
          updated_ip= "'.$a_user_ip.'",
          updated_dt = "'.$a_user_dt.'"
          where id ="'.$day_id[$i].'"';
        }
        if($sql_query)
        {
              $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);

              $t_prd_no='prd_no_'.$i;
              $t_f_time='f_time_'.$i;
              $t_t_time='t_time_'.$i;
              $t_prd_no=$_POST[$t_prd_no];
              $t_f_time=$_POST[$t_f_time];
              $t_t_time=$_POST[$t_t_time];
              $c_prd_day=$period_day[$i];
              $p_order=1;
              for($p=0;$p<sizeof($t_prd_no);$p++)
              {
                $t_prd_no[$p]=trim($t_prd_no[$p]);
                if(str_replace(',','',$t_prd_no[$p])!='')
                {
                  $c_prd_list=explode(',',$t_prd_no[$p]);
                  $prd_ses_tmp='prd_ses_'.$i.'_'.$p;
                  $c_prd_ses=$_POST[$prd_ses_tmp];
                  $c_f_time=addslashes($t_f_time[$p]);
                  $c_t_time=addslashes($t_t_time[$p]);
                  $c_prd_ses=addslashes($c_prd_ses);
                  $p_combined=0;
                  for($j=0;$j<sizeof($c_prd_list);$j++)
                  {
                    $c_prd_no=$c_prd_list[$j];
                    if($c_prd_no)
                    {
                      $sql_query=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM period_set_up_v1  WHERE del=0 AND
                      course_name = "'.$cname.'" AND
                      course_id = "'.$cou_id.'" AND
                      academic_year = "'.$acyear.'" AND
                      year_year = "'.$cyear.'" AND
                      semester_year = "'.$syear.'" AND
                      academic_type = "'.$cacademic.'" AND p_days="'.$c_prd_day.'" AND period_no="'.$c_prd_no.'" '));
                      $prd_id=$sql_query['id'];
                      $sql_query='';
                      if($prd_id=='')
                      {
                      $sql_query="INSERT INTO period_set_up_v1(p_days, course_name, course_id, academic_year, year_year, semester_year, academic_type,  period_no, 	from_time, 	to_time, p_order, session, p_combined, created_dt, created_ip, created_by) VALUES ( '$c_prd_day', '$cname', '$cou_id', '$acyear', '$cyear', '$syear',  '$cacademic', '$c_prd_no', '$c_f_time', '$c_t_time', '$p_order', '$c_prd_ses', '$p_combined', '$a_user_dt', '$a_user_ip', '$a_username') ";
                      }
                      else if($prd_id && is_numeric($prd_id))
                      {
                      $sql_query='UPDATE period_set_up_v1 SET
                      p_days= "'.$c_prd_day.'",
                      period_no= "'.$c_prd_no.'",
                      from_time= "'.$c_f_time.'",
                      to_time= "'.$c_t_time.'",
                      p_order= "'.$p_order.'",
                      session= "'.$c_prd_ses.'",
                      p_combined= "'.$p_combined.'",
                      del= "1",
                      updated_by= "'.$a_username.'",
                      updated_ip= "'.$a_user_ip.'",
                      updated_dt = "'.$a_user_dt.'"
                      where id ="'.$prd_id.'"';
                      }
                      if($sql_query)
                      {
                        $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
                        $p_combined=1;
                        $p_order++;
                      }
                    }
                  }
                }
              }



        }

    }


  if($result)
  {
   ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are Updated...</div>';
  }
  }
}

}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

$semester_name_ref=$_POST['semester_name'];
$category_type_ref=$_REQUEST['acd_year'];

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];


?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>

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

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

            <div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
            <div class="modal-dialog">
            <div class="modal-content">
            <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
            <h4 class="modal-title">Confirm</h4>
            </div>
            <div class="modal-body">

            Are you sure to delete...

            </div>
            <div class="modal-footer">
            <button data-dismiss="modal" class="btn btn-default" type="button">Close</button>
            <input type="hidden" id="confirm" name="confirm" value=""/>
            <button class="btn btn-warning" type="submit" value="Confirm" name="delete" >Confirm</button>
            </div>
            </div>
            </div>
            </div>
   
        <?PHP  ///echo $academic_year_array['U.G']['regular']  ;
    ///    echo (substr($academic_year_array['U.G']['regular'],0,4)+1).'-'.(substr($academic_year_array['U.G']['regular'],5,8)+1);
        ?>
                   <div class="form-group ">
             <label for="course_id" class="control-label col-sm-2">Course<span class="text-danger" >*</span></label>
             <div class="col-sm-3">
               <select name="course_id" id="course_id" class="form-control"  onchange="<?PHP echo $bstr ?> this.form.submit();">
          <option value="">--Select Course--</option>
          <?PHP
            $ref_course_id='';
            $ref_academic_year='';
            $ref_current_year='';
            $ref_course_name='';
            $ref_academic_type='';
            $course_list_string='';
            $selected_course_name='';
            $ref_subject_id='';

            $course_id_ref=$_POST['course_id'];
            $subject_id_ref=$_POST['subject_id'];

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
            $semester_duration=$row_section['semester_per_year'];
            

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


            $ac_year=$academic_year_array[$course_name]['regular'];//$i.'-'.($i+1);
         
       
           
            echo '<optgroup label="'.$degree_name.$department_name.' | '.$ac_year.' | Regular" />';
            for($i=1;$i<=$course_duration;$i++)
            {
            $cyear=$i;
            $cyear_label=convertNYear($cyear, $course_name);
           
                 
                 
            if($course_id_ref==$c_id.'___'.$course_name.'___'.$ac_year.'___'.$cyear.'___regular')
            {
                 $ref_course_id=$c_id;
                 $ref_academic_year=$ac_year;
                 $ref_course_name=$course_name;
                 $ref_current_year=$cyear;
                 $ref_academic_type='Regular';
                 $ref_sem_year=$syear;
                 $selected_course_name=$cyear_label.'  '.$degree_name.$department_name;
                 
                 
                   
                 $course_list_string=$ref_course_id.'___'.$ref_course_name.'___'.$ref_academic_year.'___'.$ref_current_year.'___'.$ref_academic_type;
                 echo '<option value="'.$c_id.'___'.$course_name.'___'.$ac_year.'___'.$cyear.'___regular" selected="selected">'.$cyear_label.' Year</option>';
            }
            else
               echo '<option value="'.$c_id.'___'.$course_name.'___'.$ac_year.'___'.$cyear.'___regular">'.$cyear_label.' Year</option>';
            }
           
           
            echo '</optgroup>';
                
            if($academic_year_array[$course_name]['additional']){
                $ac_year=$academic_year_array[$course_name]['additional'];//$i.'-'.($i+1);
            //    $ac_year=(date('Y')+1).'-'.(date('Y')+2);
                echo '<optgroup label="'.$degree_name.$department_name.' | '.$ac_year.' | Additional" />';
                for($i=1;$i<=$course_duration;$i++)
            {
            $cyear=$i;
            $cyear_label=convertNYear($cyear, $course_name);
           
                 
                 
            if($course_id_ref==$c_id.'___'.$course_name.'___'.$ac_year.'___'.$cyear.'___additional')
            {
                 $ref_course_id=$c_id;
                 $ref_academic_year=$ac_year;
                 $ref_course_name=$course_name;
                 $ref_current_year=$cyear;
                 $ref_academic_type='additional';
                 $ref_sem_year=$syear;
                 $selected_course_name=$cyear_label.'  '.$degree_name.$department_name;
                 
                 
                   
                 $course_list_string=$ref_course_id.'___'.$ref_course_name.'___'.$ref_academic_year.'___'.$ref_current_year.'___'.$ref_academic_type;
                 echo '<option value="'.$c_id.'___'.$course_name.'___'.$ac_year.'___'.$cyear.'___additional" selected="selected">'.$cyear_label.' Year</option>';
            }
            else
               echo '<option value="'.$c_id.'___'.$course_name.'___'.$ac_year.'___'.$cyear.'___additional">'.$cyear_label.' Year</option>';
            }
                echo '</optgroup>';
        
        
        $ac_year=(substr($academic_year_array[$course_name]['regular'],0,4)+1).'-'.(substr($academic_year_array[$course_name]['regular'],5,8)+1);;
       
           
            echo '<optgroup label="'.$degree_name.$department_name.' | '.$ac_year.' | Regular" />';
            for($i=1;$i<=$course_duration;$i++)
            {
            $cyear=$i;
            $cyear_label=convertNYear($cyear, $course_name);
           
                 
                 
            if($course_id_ref==$c_id.'___'.$course_name.'___'.$ac_year.'___'.$cyear.'___regular')
            {
                 $ref_course_id=$c_id;
                 $ref_academic_year=$ac_year;
                 $ref_course_name=$course_name;
                 $ref_current_year=$cyear;
                 $ref_academic_type='Regular';
                 $ref_sem_year=$syear;
                 $selected_course_name=$cyear_label.'  '.$degree_name.$department_name;
                 
                 
                   
                 $course_list_string=$ref_course_id.'___'.$ref_course_name.'___'.$ref_academic_year.'___'.$ref_current_year.'___'.$ref_academic_type;
                 echo '<option value="'.$c_id.'___'.$course_name.'___'.$ac_year.'___'.$cyear.'___regular" selected="selected">'.$cyear_label.' Year</option>';
            }
            else
               echo '<option value="'.$c_id.'___'.$course_name.'___'.$ac_year.'___'.$cyear.'___regular">'.$cyear_label.' Year</option>';
            }
           
           
            echo '</optgroup>';
            
             $ac_year=(substr($academic_year_array[$course_name]['additional'],0,4)+1).'-'.(substr($academic_year_array[$course_name]['additional'],5,8)+1);;
       
           
            echo '<optgroup label="'.$degree_name.$department_name.' | '.$ac_year.' | additional | '.$t.'" />';
            for($i=1;$i<=$course_duration;$i++)
            {
            $cyear=$i;
            $cyear_label=convertNYear($cyear, $course_name);
           
                 
                 
            if($course_id_ref==$c_id.'___'.$course_name.'___'.$ac_year.'___'.$cyear.'___additional')
            {
                 $ref_course_id=$c_id;
                 $ref_academic_year=$ac_year;
                 $ref_course_name=$course_name;
                 $ref_current_year=$cyear;
                 $ref_academic_type='additional';
                 $ref_sem_year=$syear;
                 $selected_course_name=$cyear_label.'  '.$degree_name.$department_name;
                 
                 
                   
                 $course_list_string=$ref_course_id.'___'.$ref_course_name.'___'.$ref_academic_year.'___'.$ref_current_year.'___'.$ref_academic_type;
                 echo '<option value="'.$c_id.'___'.$course_name.'___'.$ac_year.'___'.$cyear.'___additional" selected="selected">'.$cyear_label.' Year</option>';
            }
            else
               echo '<option value="'.$c_id.'___'.$course_name.'___'.$ac_year.'___'.$cyear.'___additional">'.$cyear_label.' Year</option>';
            }
           
           
            echo '</optgroup>';
            }
            }

            ?>
           </select>
             </div>
         </div>
          
         
          
             <?PHP

          $course_id_temp=$_POST['course_id'];
         // $course_name_temp=$_POST['course_name'];
          $period_day_temp=$_POST['c_period_day'];
          $period_per_day_temp=$_POST['period_per_day'];
          $break_period_temp=$_POST['break_period'];
          $period_combined_list=$_POST['period_combined'];
          $f_save_all=0;
          
       ///   echo "^^^^".$semester_name_ref;
          
          if($course_id_temp)
          {
             ?>   <div class="form-group ">
             <label   class="control-label col-sm-2">Term<span class="text-danger" >*</span></label>
             <div class="col-sm-10">
               <?PHP

             $sql_section='SELECT * FROM basic_setup_course_tb WHERE id="'.$ref_course_id.'"  AND del=1 ORDER BY course_name ASC';
             $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
             $row_section=mysqli_fetch_array($result_section);
              $c_id=$row_section['id'];
              $total_semester=$row_section['semester_per_year'];
              for($i=1;$i<=($total_semester+1);$i++)
              {
                  if($i>$total_semester)$t='Ext';
                else $t=$i;
              if($semester_name_ref==$i)
              echo '<label><input name="semester_name" type="radio" id="semester_name"  value="'.$i.'" onclick="'.$bstr.' this.form.submit();" checked> '.$t.' &nbsp; </label>';
              else
              echo '<label><input name="semester_name" type="radio" id="semester_name"  value="'.$i.'" onclick="'.$bstr.' this.form.submit()"> '.$t.' &nbsp; </label>';
              }
               ?>
             </div>
         </div>
          <?PHP     
            $course_id_array=explode('___',$course_id_temp);
            $course_id=$course_id_array[0];
            $course_name_temp=$course_id_array[1];
            $course_acyear=$course_id_array[2];
            $course_year=$course_id_array[3];
            $academic_type=$course_id_array[4];
          //    $sem_year=$course_id_array[5];
          $sem_year=$semester_name_ref;



            if($_POST['Submit']!='Change')
            {
              $sql_query=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM period_config_tb_v1  WHERE del=1 AND course_id = "'.$course_id.'" AND academic_year = "'.$course_acyear.'" AND year_year = "'.$course_year.'" AND academic_type = "'.$academic_type.'" AND semester_year="'.$sem_year.'" LIMIT 0,1'));
              
         //     echo 'SELECT * FROM period_config_tb_v1  WHERE del=1 AND course_id = "'.$course_id.'" AND academic_year = "'.$course_acyear.'" AND year_year = "'.$course_year.'" AND academic_type = "'.$academic_type.'" AND semester_year="'.$sem_year.'" LIMIT 0,1';

              $period_list_temp=$sql_query['period_list'];
              $period_per_day_temp=$sql_query['period_per_day'];
              $break_period_temp=$sql_query['period_break'];
              $period_day_temp=explode(',',$period_list_temp);
            }

          ?>
          <div class="form-group ">
              <label for="c_period_day" class="control-label col-sm-2"> Days <span class="text-danger" >*</span></label>
              <div class="col-sm-3">
                <select name="c_period_day[]" id="c_period_day" class="form-control multiple_check" multiple>
                <?PHP
                  $final_day_list = array(
                  'sun' => 'sunday',
                  'mon' => 'monday',
                  'tue' => 'tuesday',
                  'wed' => 'wednesday',
                  'thu' => 'thursday',
                  'fri' => 'friday',
                  'sat' => 'saturday');
                 foreach($final_day_list as  $d_label)
                 {
                  if(in_array($d_label,$period_day_temp)==true)
                    echo '<option value="'.$d_label.'" selected>'.ucwords($d_label).'</option>';
                  else
                    echo '<option value="'.$d_label.'" >'.ucwords($d_label).'</option>';
                 }
                ?>
              </select>
            </div>
        </div>
        <div class="form-group ">
            <label for="period_per_day" class="control-label col-sm-2"> Period per day <span class="text-danger" >*</span></label>
            <div class="col-sm-2">
              <input name="period_per_day" type="text" class="form-control" id="period_per_day"  maxlength="5" value="<?PHP echo $period_per_day_temp ?>" />
          </div>
      </div>
      <div class="form-group ">
          <label for="period_per_day" class="control-label col-sm-2"> Break Period(, seperated) </label>
          <div class="col-sm-2">
            <input name="break_period" type="text" class="form-control" id="break_period"   value="<?PHP echo $break_period_temp ?>" />
        </div>
        <div class="col-sm-2">E.g: 3,6,9 </div>
    </div>


<?PHP if(sizeof($period_day_temp)>0 && $period_per_day_temp) { ?>


    <div class="form-group ">
    <div class="col-sm-10">
    <?PHP
      echo '
      <input type="hidden" name="cou_id" value="'.$course_id.'" />
       <input type="hidden" name="cname" value="'.$course_name_temp.'" />
        <input type="hidden" name="acyear" value="'.$course_acyear.'" />
      <input type="hidden" name="cyear" value="'.$course_year.'" />
      <input type="hidden" name="syear" value="'.$sem_year.'" />
      
      <input type="hidden" name="cacademic" value="'.$academic_type.'" />
      <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" >
      <thead>
	    <tr bgcolor="#CCCCCC">
      <th width="120" height="30" nowrap="nowrap" >Days </th>
      <th width="80" >Combined <br><small>E.g:(1,2,3)(3,4)</small> </th>
      ';
      for($p=1;$p<=$period_per_day_temp;$p++)
      echo '<th width="30" nowrap="nowrap" >'.$p.' </th>';
      echo '</tr>
      </thead><tbody>';
      $counter=0;

      $period_break_list=explode(',',$break_period_temp);
      foreach($final_day_list as $day)
      {
       if(in_array($day,$period_day_temp)==true)
       {
         $bgcolor='';
         if($counter%2==1)
         $bgcolor=' bgcolor="#F4F4F4" ';
         $cmb_list=$period_combined_list[$counter];
         $cmb_id='';
         if($_POST['Submit']!='Change')
         {
           $sql_query=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, period_combine FROM period_config_tb_v1  WHERE del=1 AND
           course_id = "'.$course_id.'" AND
           semester_year = "'.$sem_year.'" AND
           year_year = "'.$course_year.'" AND
           academic_type = "'.$academic_type.'" AND period_day="'.$day.'"'));
           $cmb_id=$sql_query['id'];
           $cmb_list=$sql_query['period_combine'];
         }
         else
         {
           $t_prd_no='prd_no_'.$counter;
           $t_f_time='f_time_'.$counter;
           $t_t_time='t_time_'.$counter;

           $c_prd_no=$_POST[$t_prd_no];
           $c_f_time=$_POST[$t_f_time];
           $c_t_time=$_POST[$t_t_time];
         }
         echo '
         <tr '.$bgcolor.'>
         <td height="100" >'.ucwords($day).' </td>
         <td >
         <input name="day_id[]" type="hidden" value="'.$cmb_id.'"  />
         <input name="period_day[]" type="hidden" value="'.$day.'"  />
         <input name="period_combined[]" type="text" class="form-control" value="'.$cmb_list.'" autocomplete="off"/>
         </td>
         ';
         $combined_list=getCombinedList($cmb_list);
         $period=1;
         $pcount=0;

         for($p=1;$p<=$period_per_day_temp;$p++){
           $prd_list='';
           $colspan='';
           $st_prd='';
           if(in_array($p,$combined_list['start'])==true &&  $combined_list['size'][$p]>1)
           {
             $prd_list='';
             $size=$combined_list['size'][$p];
             $st_prd=$period;
             for($pl=0;$pl<$size;$pl++)
             {
             $prd_list.=$period.',';
             $period++;
             $p++;
             }
             $p--;
             $prd_list=substr($prd_list,0,-1);
             $colspan=' colspan="'.$size.'" ';
           }
           else if(in_array($p,$period_break_list)==true){
             $prd_list='Break';
             $st_prd='Break';
           }
           else {
             $prd_list=$period;
             $st_prd=$period;
             $period++;
           }
           $prd_id='';
           $prd_ses='';
           $prd_ftime='';
           $prd_ttime='';
           if($_POST['Submit']=='Change')
           {
             $prd_ses_tmp='prd_ses_'.$counter.'_'.$pcount;
             $prd_ses=$_POST[$prd_ses_tmp];
             $prd_ftime=$c_f_time[$pcount];
             $prd_ttime=$c_t_time[$pcount];
           }
           else {


             $sql_query=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM period_set_up_v1  WHERE del=1 AND
             course_id = "'.$course_id.'" AND
             year_year = "'.$course_year.'" AND
             academic_type = "'.$academic_type.'" AND p_days="'.$day.'" AND period_no="'.$st_prd.'" '));
             $prd_ses=$sql_query['session'];
             $prd_ftime=$sql_query['from_time'];
             $prd_ttime=$sql_query['to_time'];
             if($prd_ftime && $prd_ftime!='00:00:00')
             $prd_ftime=substr($prd_ftime,0,5);
             else
             $prd_ftime='';

             if($prd_ttime && $prd_ttime!='00:00:00')
             $prd_ttime=substr($prd_ttime,0,5);
             else
             $prd_ttime='';

           }

           $c1=$c2='';
           if(strtolower($prd_ses)=='afternoon')
           $c2=' checked ';
           else
           $c1=' checked ';


         echo '<td nowrap="nowrap" '.$colspan.'>
         <strong>P: '.$prd_list.'</strong>

         <input class="form-control" type="hidden" name="prd_no_'.$counter.'[]" value="'.$prd_list.'">

<div class="col-sm-12 row" style="color:#999; font-size:10px;">
      <label>   <input type="radio" name="prd_ses_'.$counter.'_'.$pcount.'" value="forenoon" '.$c1.'> FN </label>
      <label>   <input type="radio" name="prd_ses_'.$counter.'_'.$pcount.'" value="afternoon" '.$c2.'> AN </label>
</div>


         <div class="input-group input-group-sm col-sm-1 row">
           <span class="input-group-addon">F</span>
           <input class="form-control" placeholder="HH:MM" type="text" name="f_time_'.$counter.'[]" style="width:45px; padding:3px; font-size:10px;" value="'.$prd_ftime.'"  autocomplete="off">
           </div>
           <div style="width:100%;clear:both; padding:2px; margin:0px;"></div>
           <div class="input-group input-group-sm col-sm-1 row">
               <span class="input-group-addon">T</span>
              <input class="form-control" placeholder="HH:MM" type="text" name="t_time_'.$counter.'[]" style="width:45px; padding:3px; font-size:10px;" value="'.$prd_ttime.'"  autocomplete="off">
             </div>
         </td>
         ';
         $pcount++;
         }
         $counter++;
         echo '</tr> ';
       }
      }


     echo '
     </tbody>
     </table>';
$f_save_all=1;
?>

                                          </div>


</div>

<?PHP } ?>

<div class="form-group"  id="f_status">
                       <div class="col-sm-offset-2 col-sm-10">
                         <?PHP if($f_save_all==1) { ?>

                           <button class="btn btn-danger btn-lg" name="Submit" type="submit" value="Update">  Save All   </button>

                           <?PHP } ?>
                            &nbsp; &nbsp; &nbsp;
                           <button class="btn btn-info btn-lg" name="Submit" type="submit" value="Change">   Change   </button>


     <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                       </div>
                   </div>
<?PHP } ?>


                                  </form>
                              </div>
						  <?PHP   echo $report ?>
						   </div>
                      </section></div>    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>
  <?PHP

  function getCombinedList($c_list_tmp)
  {
    $c_list_tmp=str_replace(' ','',$c_list_tmp);
    $g_list=explode(')',$c_list_tmp);
    $f_results=array();
    foreach($g_list as $group)
    {
      $group=str_replace('(','',$group);
      if($group)
      {
        $group_list=explode(',',$group);
        if(sizeof($group_list)>1)
        {
          $fcount=0;
          $ftmp='';
          $prev_no='';
          $fstatus=0;
          foreach($group_list as $group_no)
          {
            if($ftmp==''){
              $ftmp=$group_no;
            }
            if($prev_no=='' || $prev_no==($group_no-1))
            {
              $prev_no=$group_no;
              $fcount++;
              $fstatus=1;
            }
            else {
              $fstatus=0;
              break;
            }
          }

          if($fstatus==1)
          {
            $f_results['start'][]=$ftmp;
            $f_results['size'][$ftmp]=$fcount;
            foreach($group_list as $group_no)
            $f_results['list'][]=$group_no;
          }
        }
      }
    }
    return $f_results;
  }
  ?>


   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down']; ?>
<script>
$(document).ready(function() {
$('.multiple_check').change(function(){}).multipleSelect({ });
});
//////////////////////////Row Add//////////////////////////
function subject_addRow()
     {
          var tbl = document.getElementById('mySampleTable');
          var lastRow = tbl.rows.length;


          var iteration = lastRow;
          var row = tbl.insertRow(lastRow);
		  row.style.verticalAlign ='top';

     	  var i=iteration-1;


      var cellTwo = row.insertCell(0);
        cellTwo.innerHTML='<input name="p_order[]" type="text" class="form-control" id="p_order[]"  maxlength="2"   />';

		  var cellTwo = row.insertCell(1);
      	cellTwo.innerHTML='<select name="prd_days_'+i+'[]" id="prd_days_'+i+'" multiple class="form-control" ><option value="sunday">Sunday</option><option value="monday">Monday</option><option value="tuesday">Tuesday</option><option value="wednesday">Wednesday</option><option value="thursday">Thursday</option><option value="friday">Friday</option><option value="saturday">Saturday</option></select>';

      var cellTwo = row.insertCell(2);
      cellTwo.innerHTML='<input name="period[]" type="text" class="form-control" id="period[]"  maxlength="5"  />';

		   var cellTwo = row.insertCell(3);
       cellTwo.innerHTML='<input name="f_time[]" type="text" class="form-control" id="f_time[]"  maxlength="5" placeholder="HH:MM" />';

		  var cellTwo = row.insertCell(4);
      cellTwo.innerHTML='<input name="t_time[]" type="text" class="form-control" id="t_time[]"  maxlength="5" placeholder="HH:MM"/>';

      var cellTwo = row.insertCell(5);
      cellTwo.innerHTML='<label><input type="radio" name="p_session['+i+']" value="forenoon" checked> FN</label> <label><input type="radio" name="p_session['+i+']" value="afternoon"  > AN</label>';

      var cellTwo = row.insertCell(6);
      cellTwo.innerHTML='<label><input type="checkbox" name="p_combined['+i+']" value="1" > Combined</label>';

      var cellTwo = row.insertCell(7);
      $('#prd_days_'+i).multipleSelect({ });



     }

</script>
  </body>
</html>
