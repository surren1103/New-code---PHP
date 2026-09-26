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
    
    // print_r($_POST);
    // exit;
   
    $tt_sch_course_id=$_POST['tt_sch_course_id'];
    $tt_sch_cyear=$_POST['tt_sch_cyear'];
    $tt_ayear=$_POST['tt_sch_ayear'];
    $tt_atype=$_POST['tt_sch_atype'];
    $sch_subject=$_POST['tt_sch_subject'];
    
 
    $f_tt_sch_course_id=$tt_sch_course_id;
    $f_tt_sch_cyear=$tt_sch_cyear;
    $f_tt_ayear=$tt_ayear;
    $f_tt_atype=$tt_atype;
    $f_sch_subject=$sch_subject;
   
//    echo $f_tt_id.'^^^'.$f_tt_sch_course_id.'&&&&'.$f_tt_sch_cyear.'^^^'.$f_tt_ayear.'&&&&&'.$f_tt_atype.'^^^'.$f_sch_subject;
    
 $tt_sch="$f_tt_sch_course_id : $f_tt_sch_cyear : $f_tt_ayear : $f_tt_atype : $f_sch_subject";
    
    
    if($f_tt_sch_course_id && $f_tt_sch_cyear && $f_tt_ayear && $f_tt_atype && $f_sch_subject)
    {
   $rowcount=$_POST['rowcount'];
    /*$tt_id=$_POST['tt_id'];
    $sch_id=$_POST['sch_id'];
    //echo "SCHID ".$sch_id;
    $tt_day=$_POST['tt_sch_day'];
    $tt_period=$_POST['tt_sch_period'];
    $tt_batch=$_POST['tt_sch_batch'];
    $sch_from_date=$_POST['tt_sch_fromdate'];
    $sch_to_date=$_POST['tt_sch_todate'];
    $tt_sch_staff_id=$_POST['tt_sch_staff_id'];
    $tt_sch_pg_id=$_POST['tt_sch_pg_id'];
    $tt_sch_topic_id=$_POST['tt_sch_topic_id'];*/
 //   $tt_sch_topic_id=implode(',',$tt_sch_topic);
  
    for($i=0;$i<$rowcount;$i++)
    {
      	$tt_id="tt_id_".$i;
		$tt_id_val=$_POST[$tt_id];
	 $sch_id=$_POST['sch_id_'.$i];
    $tt_day=$_POST['tt_sch_day_'.$i];
    $tt_period=$_POST['tt_sch_period_'.$i];
    $tt_batch=$_POST['tt_sch_batch_'.$i];
    $sch_from_date=$_POST['tt_sch_fromdate_'.$i];
    $sch_to_date=$_POST['tt_sch_todate_'.$i];
    $tt_sch_staff_id=$_POST['tt_sch_staff_id_'.$i];
    $tt_sch_pg_id=$_POST['tt_sch_pg_id_'.$i];
    $tt_sch_topic_id=$_POST['tt_sch_topic_id_'.$i];
   
 
      $f_tt_id=$tt_id_val;
	  $f_sch_id=$sch_id;
	  
	  $f_tt_day=$tt_day;
	  $f_tt_period=$tt_period;
	  $f_tt_batch=($tt_batch);
	 // $final_fdate=$final_tdate='';
      if($sch_from_date)
      $final_fdate=date('Y-m-d',strtotime($sch_from_date));
      if($sch_to_date)
      $final_tdate=date('Y-m-d',strtotime($sch_to_date));
      $f_tt_sch_staff_id=$tt_sch_staff_id;
      $f_tt_sch_pg_id=$tt_sch_pg_id;
      $f_tt_sch_topic_id=$tt_sch_topic_id;
//  print_r($final_fdate)."<br>";
  
    mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE timetable_tb SET
        del= "0",
        updated_dt= "'.$a_user_dt.'",
        updated_ip= "'.$a_user_ip.'",
        updated_by= "'.$a_username.'"
        where del = "1" AND tt_id="'.$f_tt_id.'" AND course_id="'.$f_tt_sch_course_id.'" AND academic_year="'.$f_tt_ayear.'" AND current_year="'.$f_tt_sch_cyear.'" AND t_day="'.$f_tt_day.'" AND period="'.$f_tt_period.'" AND batch_no="'.$f_tt_batch.'" AND from_date="'.$final_fdate.'" AND academic_type="'.$f_tt_atype.'" AND subject_id="'.$f_sch_subject.'"  ');  
        
        // if($i==36)
        // {
        //   echo $f_tt_sch_staff_id."testing"; 
        // }
    
      if($f_tt_sch_staff_id)
      {
		$sql_uquery="INSERT INTO timetable_tb( tt_id,course_id,academic_year, current_year,academic_type,t_day,batch_no,period,subject_id,staff_id,pg_std_id,from_date,to_date,topic_id,created_dt,created_ip, created_by) VALUES ('$f_tt_id','$f_tt_sch_course_id','$f_tt_ayear', '$f_tt_sch_cyear','$f_tt_atype','$f_tt_day','$f_tt_batch','$f_tt_period','$f_sch_subject', '$f_tt_sch_staff_id', '$f_tt_sch_pg_id', '$final_fdate', '$final_tdate','$f_tt_sch_topic_id','$a_user_dt', '$a_user_ip', '$a_username')";
// 	echo "INSERT".$sql_uquery;
	$result_uquery=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_uquery);
        
      }
      else 
      {
        $sql_uquery='UPDATE timetable_tb SET
                tt_id= "'.$f_tt_id.'",
                course_id= "'.$f_tt_sch_course_id.'",
                academic_year= "'.$f_tt_ayear.'",
                academic_type= "'.$f_tt_atype.'",
                current_year= "'.$f_tt_sch_cyear.'",
                t_day= "'.$f_tt_day.'",
                period= "'.$f_tt_period.'",
                batch_no= "'.$f_tt_batch.'",
                subject_id= "'.$f_sch_subject.'",
                staff_id= "'.$f_tt_sch_staff_id.'",
                pg_std_id= "'.$f_tt_sch_pg_id.'",
                topic_id= "'.$f_tt_sch_topic_id.'",
                from_date= "'.$final_fdate.'",
                to_date= "'.$final_tdate.'",
                updated_dt= "'.$a_user_dt.'",
                updated_ip= "'.$a_user_ip.'",
                updated_by= "'.$a_username.'"
                where id = "'.$f_sch_id.'"';
             //echo "UPDATE".$sql_uquery;
                $result_uquery=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_uquery);
             
      }
      
   //  echo $sql_uquery;
    }
    
  }
  if($result_uquery)
  {

  ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful',$tt_sch,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
  }
  else
  {

   ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Unsuccessful',$tt_sch,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Please try again...</div>';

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

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];


function staffAuthentication($opt='')
{
  $a_username=$_SESSION['empusername_login'];

  $sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.dept_student FROM  dept_authentication AS A INNER JOIN web_account_setup AS B ON A.user_id=B.id WHERE A.del=1 AND B.del=1 AND B.member_id="'.$a_username.'" '));
  $sql_staff_list=explode(',', $sql_desig[0]);
//  echo $sql_desig;
  $staff_id_search_str='';
  foreach($sql_staff_list as $a_sid)
  {
    $a_sid=trim($a_sid);
    if($a_sid){
      $staff_id_search_str.=' '.$opt.'department="'.$a_sid.'" OR';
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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down'];  ?>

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
             <?PHP
       
include_once('staff_attendance.php');
 $req_from_month=$_REQUEST['m'];
  $req_cid=$_REQUEST['cid'];
  $req_acyear=$_REQUEST['acy'];
  $req_cyear=$_REQUEST['cy'];
  $req_subid=$_REQUEST['suid'];

    if($_POST['course_name'])
    {
        $req_cid=$req_acyear=$req_cyear="";
    }
    $combine_request=$req_cid.'___'.$req_acyear.'___'.$req_cyear;
  //echo  "^^^".$combine_request;
    
    
             $current_date=date('Y-m-d');
               
                 if($req_from_month=='')
                 {
                   $req_from_month=date('Y-m').'-01';
                 }

                 $current_month=date('M Y',strtotime($req_from_month));


                 $pre_from_month=date('Y-m-d',strtotime($req_from_month.' -1 month'));
                 $next_from_month=date('Y-m-d',strtotime($req_from_month.' +1 month'));
                 $pre_month_link="m=".$pre_from_month;
                 $next_month_link="m=".$next_from_month;
                 $pre_month=date('M Y',strtotime($pre_from_month));
                 $next_month=date('M Y',strtotime($next_from_month));

               //  if(strtotime($pre_month) < strtotime('2016-11-01') )
               //   $pre_month_link='#';
              //   if(strtotime($next_from_month) >= strtotime($current_date.'+1 month') )
               //   $next_month_link='#';
                   
                $req_to_month=date('Y-m-d',strtotime($req_from_month.' +1 month'));
                          
              
                      



             $sql_search="SELECT * FROM staff_profile_tb WHERE del=1 AND staff_id='$a_username' ";
             $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
             $row_search=mysqli_fetch_array($result_search);
             $st_id=$row_search['id'];
             $att_category=$row_search['att_category'];                                      
             $late_permission=getLPTime($att_category);

             $course_name_array=array();
             $degree_name_array=array();
             $room_details_array=array();
             $subject_list_array=array();
             $subject_subcat_array=array();
             $period_list_array=array();
             
             ?>
             <div class="form-group ">
            <label  class="control-label col-sm-2">
            Course
            </label>
            <div class="col-sm-2">
             <select name="course_name" id="course_name" class="form-control" onchange="this.form.submit()" >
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
            
           if($combine_request=="______"){
            $course_name_ref=$_POST['course_name'];
             $subject_id_ref=$_POST['subject_id'];
           }
            else {
            $course_name_ref=$combine_request;
             $subject_id_ref=$req_subid;
            }
            
           

            $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1  ORDER BY c_order ASC';
            ////echo $sql_section;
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


            $ac_year=$academic_year_array[$course_name]['regular'];//$i.'-'.($i+1);
           // $ac_year1='2023-2024';
            echo '<optgroup label="'.$degree_name.$department_name.' | '.$ac_year.' | Regular" />';
            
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
            
            ///////////////////////temp 2023-2024//////////////////
            $a_year_temp1=explode('-',$academic_year_array['U.G']['regular']);
    $a_year_1=$a_year_temp1[0];
    $a_year_2=$a_year_temp1[1];
    $ac_year1=($a_year_1+1).'-'.($a_year_2+1);
            $ac_year_temp=$ac_year1;
            
            
            
            
            
            
           // $ac_year1='2023-2024';
            echo '<optgroup label="'.$degree_name.$department_name.' | '.$ac_year_temp.' | Regular" />';
            
            for($i=1;$i<=$course_duration;$i++)
            {
            $cyear=$i;
            $cyear_label=convertNYear($cyear, $course_name);

            if($course_name_ref==$c_id.'___'.$ac_year_temp.'___'.$cyear.'___regular')
            {
                 $ref_course_id=$c_id;
                 $ref_academic_year=$ac_year_temp;
                 $ref_course_name=$course_name;
                 $ref_current_year=$cyear;
                 $ref_academic_type='Regular';
                 $selected_course_name=$cyear_label.'  '.$degree_name.$department_name;
                 $course_list_string=$ref_course_id.'___'.$ref_academic_year.'___'.$ref_current_year.'___'.$ref_academic_type.'___'.$ref_course_name;
                 echo '<option value="'.$c_id.'___'.$ac_year_temp.'___'.$cyear.'___regular" selected="selected">'.$cyear_label.' Year </option>';
            }
            else
               echo '<option value="'.$c_id.'___'.$ac_year_temp.'___'.$cyear.'___regular">'.$cyear_label.' Year </option>';
           }
            echo '</optgroup>'; 
      
            ////////////////////////
            
            
            
            
                
            if($academic_year_array[$course_name]['additional']){
                $ac_year=$academic_year_array[$course_name]['additional'];//$i.'-'.($i+1);
                echo '<optgroup label="'.$degree_name.$department_name.' | '.$ac_year.' | Additional" />';
                for($i=1;$i<=$course_duration;$i++)
                {
                $cyear=$i;
                $cyear_label=convertNYear($cyear, $course_name);

                if($course_name_ref==$c_id.'___'.$ac_year.'___'.$cyear.'___additional')
                {
                     $ref_course_id=$c_id;
                     $ref_academic_year=$ac_year;
                     $ref_course_name=$course_name;
                     $ref_current_year=$cyear;
                     $ref_academic_type='Additional';
                     $selected_course_name=$cyear_label.'  '.$degree_name.$department_name;
                     $course_list_string=$ref_course_id.'___'.$ref_academic_year.'___'.$ref_current_year.'___'.$ref_academic_type.'___'.$ref_course_name;
                     echo '<option value="'.$c_id.'___'.$ac_year.'___'.$cyear.'___additional" selected="selected">'.$cyear_label.' Year </option>';
                }
                else
                   echo '<option value="'.$c_id.'___'.$ac_year.'___'.$cyear.'___additional">'.$cyear_label.' Year </option>';
               }
                echo '</optgroup>';
            } 
            
           /* if($course_name=='U.G')
            {
                $get_year=substr($academic_year_array[$course_name]['regular'],5,8);
   //   $ac_year=$get_year.'-'.($get_year+1);
   $ac_year='2022-2023';
                echo '<optgroup label="'.$degree_name.$department_name.' | '.$ac_year.' | Regular" />';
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
                   //  $course_list_string=$ref_course_id.'___'.$ref_academic_year.'___'.$ref_current_year.'___'.$ref_academic_type.'___'.$ref_course_name;
                     echo '<option value="'.$c_id.'___'.$ac_year.'___'.$cyear.'" selected="selected">'.$cyear_label.' Year </option>';
                }
                else
                   echo '<option value="'.$c_id.'___'.$ac_year.'___'.$cyear.'">'.$cyear_label.' Year </option>';
               }
                echo '</optgroup>';
            }*/
  /*   {
      $get_year=substr($academic_year_array[$course_name]['regular'],5,8);
      $ac_year=$get_year.'-'.($get_year+1);;
            
      if($course_name_ref==$c_id.'___'.$ac_year.'___regular')
      {
      $ref_course_id=$c_id;
      $ref_academic_year=$ac_year;
      $ref_course_name=$course_name;
      $ref_academic_type='regular';
      $ref_final_course_name=$degree_name.$department_name.' (Regular)';
        echo '<option value="'.$c_id.'___'.$ac_year.'___regular" selected="selected">'.$degree_name.$department_name.' | '.$ac_year.' (Regular)</option>';
      }
      else
      echo '<option value="'.$c_id.'___'.$ac_year.'___regular">'.$degree_name.$department_name.' | '.$ac_year.' (Regular)</option>';
     }  */
            }

            ?>
            </select>
            </div>
            </div>
            
            <div class="form-group ">
            <label  class="control-label col-sm-2">
            Subject
            </label>
            <div class="col-sm-3">
              <select name="subject_id" id="subject_id" class="form-control" onchange="this.form.submit()"  >
                  <option value="">--Select Subject--</option>
            <?PHP
            if($ref_course_id){
             $sql_section='SELECT * FROM blocks_tb WHERE  del=1   ORDER BY block_name ASC';
                $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                while(($row_section=mysqli_fetch_array($result_section))!=false)
                {
                  $block_id=$row_section['id'];
                  $blocks_name=$row_section['block_name'];
                  $blocks_name=stripslashes($blocks_name);
                   $sql_sroom='SELECT * FROM rooms_tb WHERE  del=1  AND block_id="'.$block_id.'" ORDER BY room_name ASC';
                   $result_sroom=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sroom);
                   if(mysqli_num_rows($result_sroom)>0){
                   while(($row_sroom=mysqli_fetch_array($result_sroom))!=false)
                   {
                      $r_room_id=$row_sroom['id'];
                     $r_room_name= $row_sroom['room_name'];
                      $r_room_name=stripslashes($r_room_name);
                      $room_details_array[$r_room_id]=$r_room_name;
                   }
                   }

                }
            
            
            
            
            $subject_subcat_array=array();
            $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  subject_master WHERE del=1 AND category='Timetable' ORDER BY category_order ASC");
            while(($row_dept=mysqli_fetch_array($result_dept))!=false)
            {
            $r_department_name=$row_dept['category_name'];
            $r_id=$row_dept['id'];
            $r_department_name=stripslashes($r_department_name);
            $subject_subcat_array[$r_id]=$r_department_name;
            }

            $subject_list_array=array();
            $subject_list_string='';
            $subject_list_string1='';
            $subject_list_string2='';
            $subject_batch_flag=0;

 $staff_authentication_str=staffAuthentication("B.");

$sql_sub="SELECT A.subject_id, A.subject_name, B.id, B.subject_id, B.subject_name, B.subject_category, B.s_batch, B.department FROM basic_setup_subject_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.id=B.rid WHERE A.del=1 AND A.academic_year='$ref_academic_year' AND A.course_id='$ref_course_id' AND A.semester_no='$ref_current_year'  AND B.del=1 $staff_authentication_str ORDER BY A.subject_order ASC";
//echo $sql_sub;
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

                $subject_id=stripslashes($subject_id);
                $subject_name=stripslashes($subject_name);
                $t_subject_id=stripslashes($t_subject_id);
                $t_subject_name=stripslashes($t_subject_name);
                $t_subject_cat=$subject_subcat_array[$t_subject_cat];

                  $fname=$t_subject_name.' | '.$t_subject_cat;
                  if($t_sid==$subject_id_ref)
                  {
                    echo '<option value="'.$t_sid.'" selected>'.$fname.'</option>';
                    $ref_subject_id=$t_sid;
                  }
                  else
                    echo '<option value="'.$t_sid.'">'.$fname.'</option>';
                 }
               }
            
            
            
            ?>
            
          </select>
          </div>
          <div class="col-sm-3">
    <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','marks_style_id')" /></div>
           
        </div> 

   
      
	  
<?PHP if($ref_course_id && $ref_academic_year && $ref_academic_type && $ref_current_year && $ref_subject_id)
{ 
$att_header=array();
          $att_header[0]='Subject Schedule';
          $att_header[1]='Academic Year: '.$ref_academic_year;
          callPrintHeader($att_header,'1');


?>



<div class="form-group ">
    <div class="col-sm-12">
<?PHP

          $sub_batch=array();
                $bch_str='A';
                for($bch=1;$bch<=26;$bch++)
                $sub_batch[$bch]=$bch_str++;
                
              //  $sql_dt=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT from_time FROM activity_time_tb WHERE id=1')); 
                $f_date=$sql_dt['from_time']; 
                $c_date=strtotime($a_user_dt);
                $today_date=strtotime(date('Y-m-d'));
                
                
                 ?>
               
               
                <div class="form-group" id="session_ref">
             <div class="col-xs-3 text-center"> <a href="subject_schedule.php?<?PHP echo $pre_month_link ?>&acy=<?PHP echo $ref_academic_year?>&cy=<?PHP echo $ref_current_year?>&cid=<?PHP echo $ref_course_id?>&suid=<?PHP echo $subject_id_ref?>" class="btn btn-default"> &lt; &lt; <?PHP echo $pre_month ?></a>
             </div>
               <div class="col-xs-6 text-center">
               <h4>  <?PHP echo $current_month ?> </h4>

               </div>
                 <div class="col-xs-3 text-center">
               <a href="subject_schedule.php?<?PHP echo $next_month_link ?>&acy=<?PHP echo $ref_academic_year?>&cy=<?PHP echo $ref_current_year?>&cid=<?PHP echo $ref_course_id?>&suid=<?PHP echo $subject_id_ref?>" class="btn btn-default">  <?PHP echo  $next_month  ?> &gt; &gt;</a>
             </div>
             </div>
             
             <?PHP
                
           $row_count=0;     
               /////<th width="20%" align="center" >Subject</th>             
             $time_table='
             <table width="100%"  id="mytable" border="0" cellpadding="0" cellspacing="0" class="table table-bordered">
             <thead>
             
             <tr>
               <th width="10%" height="35"  nowrap>Day</th>
               <th width="5%" align="center" >Period</th>
               <th width="15%" align="center" >Time</th>
               <th width="5%" align="center" >Type</th>
               <th width="5%" align="center" >Batch</th>
               <th width="15%" align="center" >Staff Name</th>
               <th width="15%" align="center" >PG</th>
               <th width="20%" align="center" >Topic
               <input name="tt_sch_course_id" id="tt_sch_course_id" type="hidden" value="'.$ref_course_id.'" />
<input name="tt_sch_cyear" id="tt_sch_cyear" type="hidden" value="'.$ref_current_year.'" />
<input name="tt_sch_ayear" id="tt_sch_ayear" type="hidden" value="'.$ref_academic_year.'" />
<input name="tt_sch_atype" id="tt_sch_atype" type="hidden" value="'.$ref_academic_type.'" />
<input name="tt_sch_subject" id="tt_sch_subject" type="hidden" value="'.$ref_subject_id.'" /></th>
               </tr>
               </thead>
               <tbody>';
               $day_str=array('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday');

               $att_from_date=strtotime($req_from_month);
               $att_to_date=strtotime($req_to_month);
               $cur_date=date('Y-m-d',$att_from_date);
               $counter=0;
       //     echo $req_from_month." &&& ".$req_to_month." &&& ".$cur_date;
            
               for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($cur_date.' +1 day'))))
               {
                 $cur_date=date('Y-m-d',$m);
                 $day=strtolower(date('l',$m));

               // timetable_tb :course_id, academic_year, current_year, academic_type, t_day, period, subject_id, batch_no, staff_id, from_date, to_date ;

           //    print_r(strtolower($atteandance_status[4]));

            //     if(1)//
             //    {

    $sql_tsub="SELECT  DISTINCT(subject_id) , course_id, academic_year, current_year, academic_type,  period, batch_no, id  FROM timetable_tb_new WHERE del=1 AND t_day='$day' AND academic_type='$ref_academic_type' AND subject_id='$ref_subject_id' AND current_year='$ref_current_year'  AND academic_year='$ref_academic_year' AND from_date<='$cur_date' AND from_date!='0000-00-00' AND (to_date>='$cur_date' OR to_date='0000-00-00')   ORDER BY period ASC";
 //echo $sql_tsub;
                   $result_tsub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_tsub);
                   $trow=mysqli_num_rows($result_tsub);
                   if($trow>0)
                   {
                   $bgcolor='';
                   $counter++;
                     if($counter%2==0)
                     $bgcolor=' bgcolor="#f4f4f4"';

 $rspan='';
                     if($trow>1)
                     $rspan=' rowspan="'.$trow4.'" ';
                     $tt_date=date('Y-m-d',$m);


   $row_academic_aca=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT academic_events, comments, course_type FROM  academic_calender_tb where  academic_date='$tt_date'   AND del=1"));
   $academic_events =strtolower($row_academic_aca['academic_events']);
   $academic_comments =$row_academic_aca['comments'];
   $academic_class_list=$row_academic_aca['course_type'];
   $academic_class_array=explode(',,,',$academic_class_list);
   
           $class_contain=0;
        if($academic_class_list=='' || in_array($course_name,$academic_class_array)==true)
        $class_contain=1;
        if($academic_events=='working' && $class_contain==1){
        $holiday=$bgcolor;
        $holi_dis=' ';    }
        else {
        $holiday=' bgcolor="#808080" disabled '; 
        $holi_dis=' disabled';    
        }
     
     
     //   $holiday=' bgcolor="#00FF00" ';



                   while(($row_tt=mysqli_fetch_array($result_tsub))!=false)
                   {

                     $tt_r_id=$row_tt['id'];
                     $tt_subject_id=$row_tt['subject_id'];
                     $tt_course_id=$row_tt['course_id'];
                     $tt_academic_year=$row_tt['academic_year'];
                     $tt_current_year=$row_tt['current_year'];
                     $tt_academic_type=$row_tt['academic_type'];
                     $tt_period=$row_tt['period'];
                     $tt_batch_no=$row_tt['batch_no'];
                     $tt_from_date=$row_tt['from_date'];
                     $tt_to_date=$row_tt['to_date'];
                     $cname=$course_name_array[$tt_course_id];
                     $ayear=convertNYear($tt_current_year, $cname);
                     
                    $pno_str=$cname.'_'.$tt_current_year.'_'.$tt_academic_type.'_'.$day.'_'.$tt_period;
                     if($period_list_array[$pno_str]==''){
                     $period_day_string=' AND (p_days="'.$day.'" OR p_days LIKE "'.$day.',%" OR p_days LIKE "%,'.$day.'" OR p_days LIKE "%,'.$day.',%")';
                     $sql_period=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT from_time, to_time FROM  period_set_up WHERE del!=0 AND period_no="'.$tt_period.'" AND course_name="'.$ref_course_name.'" AND academic_year="'.$tt_current_year.'" AND academic_type="'.$tt_academic_type.'"  '.$period_day_string.'  ORDER BY  period_no+0 ASC');
                     $row_period=mysqli_fetch_array($sql_period);
                     $from_time=$row_period[0];
                     $to_time=$row_period[1];
                     $ftime=$ttime='';
                     if($from_time!='00:00:00' && $from_time)
                     $ftime=date('h:i a',strtotime(date('d-m-Y').' '.$from_time));
                     if($to_time!='00:00:00' && $to_time)
                     $ttime=date('h:i a',strtotime(date('d-m-Y').' '.$to_time));
                     $period_list_array[$pno_str]=$ftime.' - '.$ttime;
                     }
                     $period_time=$period_list_array[$pno_str];
                    
                     $f_tt_link=$tt_course_id.'___'.$tt_academic_year.'___'.$tt_current_year.'___'.$tt_academic_type.'___'.$tt_subject_id.'___'.$tt_period.'___'.$m;
                     $f_tt_link=md5("apdch_test_".$f_tt_link).'_____'.$f_tt_link;
                     if($subject_list_array[$tt_subject_id]['id']=='')
                     {
                       $sql_sub="SELECT  subject_id, subject_category, subject_name,  room_no, s_batch,department FROM basic_subject_tt_tb WHERE del=1 AND id='$tt_subject_id' ";
                       $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
                       $row_tsection=mysqli_fetch_array($result_sub);
                       $t_subject_id=$row_tsection['subject_id'];
                       $t_subject_category=$row_tsection['subject_category'];
                       echo $t_subject_category;
                       $t_subject_name=$row_tsection['subject_name'];
                       $t_room_no=$row_tsection['room_no'];
                       $t_s_batch=$row_tsection['s_batch'];
                       $t_s_dept=$row_tsection['department'];
                       $subject_list_array[$tt_subject_id]['id']=$t_subject_id;
                       $subject_list_array[$tt_subject_id]['name']=stripslashes($t_subject_name);
                       $subject_list_array[$tt_subject_id]['cat']=$subject_subcat_array[$t_subject_category];
                       $subject_list_array[$tt_subject_id]['room']=$room_details_array[$t_room_no];
                       $subject_list_array[$tt_subject_id]['batch']=$t_s_batch;
                     }
                     $f_sub_name=$subject_list_array[$tt_subject_id]['name'];
                     $f_sub_cat=$subject_list_array[$tt_subject_id]['cat'];
                     $f_sub_room=$subject_list_array[$tt_subject_id]['room'];
                     $f_sub_batch=$subject_list_array[$tt_subject_id]['batch'];


        $sql_sch_staff=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM timetable_tb WHERE del=1 AND course_id='$tt_course_id' AND academic_year='$tt_academic_year' AND current_year='$tt_current_year' AND period='$tt_period' AND academic_type='$ref_academic_type' AND subject_id='$tt_subject_id' AND from_date='$tt_date' ORDER BY id DESC"));
                    $sch_id=$sql_sch_staff['id']; 
                  $sch_staff_id=$sql_sch_staff['staff_id']; 
                  $tt_topic=$sql_sch_staff['topic_id']; 
                  $sch_pg_id=$sql_sch_staff['pg_std_id']; 
                  
        // echo "SELECT * FROM timetable_tb WHERE del=1 AND course_id='$tt_course_id' AND academic_year='$tt_academic_year' AND current_year='$tt_current_year' AND period='$tt_period' AND academic_type='$ref_academic_type' AND subject_id='$tt_subject_id' AND from_date='$tt_date' ";
                      
                     $f_dt_str=strtotime($tt_date.' '.$f_date);
                     $tt_day=ucwords($day);

       if($f_sub_cat=='Lecture')
       $batch_sub='';
       else
       $batch_sub=$tt_batch_no;
       /////<td align="center" >'.$f_sub_name.'</td> 

$time_table.=$time_table_day.'<tr '.$holiday.' >
    
    <td '.$rspan.' nowrap   valign="top">'.date('d-m-Y',$m).'<br>'.ucwords($day).'
    </td>
    <td height="35" align="center" >'.$tt_period.'
        <input name="tt_id_'.$row_count.'" id="tt_id" type="hidden" value="'.$tt_r_id.'" />
        <input name="sch_id_'.$row_count.'" type="hidden" value="'.$sch_id.'" />
        <input name="tt_sch_day_'.$row_count.'" type="hidden" value="'.$tt_day.'" />
        <input name="tt_sch_batch_'.$row_count.'" type="hidden" value="'.$tt_batch_no.'" />
        <input name="tt_sch_period_'.$row_count.'" type="hidden" value="'.$tt_period.'" />
        <input name="tt_sch_fromdate_'.$row_count.'" type="hidden" value="'.$tt_date.'" />
        <input name="tt_sch_todate_'.$row_count.'" type="hidden" value="'.$tt_date.'" />
    </td>
    <td align="center" >'.$period_time.'</td>
    
    <td align="center" >'.$f_sub_cat.'</td>
    <td align="center" >'.$sub_batch[$batch_sub].'</td>
    <td><select name="tt_sch_staff_id_'.$row_count.'" '.$holi_dis.' class="form-control" ><option value="">---Select Staff---</option>';
    
    $staff_order=getstaffOrder();
    $staff_order_str="";
    if($staff_order)
    $staff_order_str=" ORDER BY FIELD(A.id, $staff_order)";
    
    $sql_check="SELECT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date>DATE(NOW())) AND (A.job_category=255 OR A.job_category=271) AND B.del=1 AND B.is_academic=1 AND B.department='$t_s_dept'  $staff_order_str";
    //echo $sql_check;
    $result_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_check);
    while(($row_check=mysqli_fetch_array($result_check))!=false)
		{			
		$trans_id=$row_check['id'];	
		$trans_sid=$row_check['staff_id'];							
		$trans_no=$row_check['staff_name'];
		$staff_initial=$row_check['staff_initial'];
        $staff_title=$row_check['staff_title'];														
		if($trans_id==$sch_staff_id)
		$time_table.='<option value="'.$trans_id.'" selected>'.$staff_title.' '.stripslashes($trans_no).' '.$staff_initial.' - '.$trans_sid.'</option>';
		else
		$time_table.='<option value="'.$trans_id.'">'.$trans_sid.' - '.$staff_title.' '.stripslashes($trans_no).' '.$staff_initial.'</option>';
		}
	$time_table.='</select></td>
	<td><select name="tt_sch_pg_id_'.$row_count.'" '.$holi_dis.' class="form-control" ><option value="">---Select PG---</option>';
    
    $sql_sch_dept=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  staff_dept_master WHERE del=1 AND id='$t_s_dept' ORDER BY d_order ASC"));
                  $sch_course_id=$sql_sch_dept['course_id']; 
    $sql_stu="SELECT  A.id , A.admission_no, A.course_id, A.uregister_no, A.register_no, A.student_name, A.student_initial, B.current_year, A.student_title FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>DATE(NOW())) AND B.del=1 AND B.academic_year='$tt_academic_year' AND A.course_id='$sch_course_id' ORDER BY B.current_year ASC, A.academic_year DESC,  A.register_no ASC";
     
      $result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_stu);
      while(($row_stu=mysqli_fetch_array($result_stu))!=false)
      {
      $u_sid=$row_stu[0];
      $u_admission_no=$row_stu[1];
      $u_course_id=$row_stu[2];
      $u_uregister_no=$row_stu[3];
      $u_register_no=$row_stu[4];
      $u_student_name=$row_stu[5];
      $u_student_initial=$row_stu[6];
      $u_cyear=$row_stu[7];
      $u_student_title=$row_stu[8];
      
		if($u_sid==$sch_pg_id)
		$time_table.='<option value="'.$u_sid.'" selected>'.$u_student_title.' '.stripslashes($u_student_name).' '.$u_student_initial.' - '.$u_cyear.' Year</option>';
		else
		$time_table.='<option value="'.$u_sid.'">'.$u_student_title.' '.stripslashes($u_student_name).' '.$u_student_initial.' - '.$u_cyear.' Year</option>';
		}
	$time_table.='</select></td>
	
	<td><select name="tt_sch_topic_id_'.$row_count.'" '.$holi_dis.' class="form-control" ><option value="">---Select Topic---</option>';
	  $sql_section='SELECT * FROM basic_subject_new_unit WHERE  del=1 AND department="'.$t_s_dept.'" AND academic_year="'.$ref_academic_year.'" AND sub_category="'.$f_sub_cat.'" AND current_year="'.$ref_current_year.'" ORDER BY u_order ASC';
echo $sql_section;
               $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
               while(($row_section=mysqli_fetch_array($result_section))!=false)
            	   {
            	 	 	$unit_id=$row_section['id'];
            			$unit_name=$row_section['name'];  
            			$unit_name=stripslashes($unit_name); 
            			$sqlc="SELECT * FROM  basic_subject_new_chapter WHERE  del=1 AND u_id='$unit_id' ORDER BY c_order ASC";
                        $resultc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sqlc); 
                        if(mysqli_num_rows($resultc)>0){
                            $time_table.='<optgroup label="'.$unit_name.'" >';
                            while(($rowc=mysqli_fetch_array($resultc))!=false)
                            { 
                                $r_chapter_name=$rowc['name']; 
                                $r_id=$rowc['id'];
                    			$r_chapter_name=stripslashes($r_chapter_name);
                    			if($r_id==$tt_topic)
                                $time_table.='<option value="'.$r_id.'" selected>'.strtoupper($r_chapter_name).'</option>';
                                else
                                $time_table.='<option value="'.$r_id.'" >'.strtoupper($r_chapter_name).'</option>';
                            }
                            $time_table.='</optgroup>';
                        } 
            	   } 
		$time_table.='</select></td></tr>';
		
 if($trow==2)$row_count++; 
 elseif($trow==3)$row_count++; 
 elseif($trow==4)$row_count++; 
 else $row_count++; 
 
                   }/////whil;e
                   
                   
                  if($trow==2)$row_count; 
                  elseif($trow==3)$row_count; 
                  elseif($trow==4)$row_count; 
                  else $row_count++; 
       
}
                 
           //    }
               }
               $time_table.='
             <input type="hidden" name="rowcount" value="'.$row_count.'" />  </tbody></table>';




               echo $time_table;

}
             ?> </div>
                     </div>		  
 

  



                              </tbody>
                            </table>
                          </div>
                          </div>
                          
                          </div>
                <div class="form-group ">
                <div class="col-sm-12" id="att_report_span" style="display:none;">
          <?PHP  
          
 
     
          $invigilator_string_ref='';
           $invigilator_input_ref='';
           $sql_invigilator='SELECT * FROM staff_profile_tb WHERE del=1 AND job_category=255  ';
           $result_invigilator=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_invigilator);
           while(($row_invigilator=mysqli_fetch_array($result_invigilator))!=false)
           {
           $e_st_id=$row_invigilator['id'];
           $e_staff_id=$row_invigilator['staff_id'];
           $e_staff_name=$row_invigilator['staff_name'];
           $e_staff_initial=$row_invigilator['staff_initial'];
           $e_staff_title=$row_invigilator['staff_title'];

           $e_staff_id=stripslashes($e_staff_id);
           $e_staff_name=stripslashes($e_staff_name);
           $e_staff_initial=stripslashes($e_staff_initial);
           $e_staff_title=stripslashes($e_staff_title);
           $e_staff_name=trim($e_staff_title.' '.$e_staff_name.' '.$e_staff_initial);
           $invigilator_array[$e_st_id]=$e_staff_name;
           $invigilator_string_ref.='<option value="'.$e_st_id.'" selected>'.$e_staff_name.'</option>';
           $invigilator_input_ref.=$e_st_id.',';
          
           }
          
          
          
          $sql_section='SELECT * FROM basic_setup_course_tb WHERE course_name="'.$ref_course_name.'"  AND del=1 ORDER BY course_name ASC';
           //  echo $sql_section;
             $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
             while(($row_section=mysqli_fetch_array($result_section))!=false)
             {
              $c_id=$row_section['id'];
              $total_semester=$row_section['total_semester'];
              $degree_name=$row_section['degree_name'];
              $degree_short_name=$row_section['degree_short_name'];
              $department_name=$row_section['department_name'];
              $department_short_name=$row_section['department_short_name'];

              $degree_name=stripslashes($degree_name);
              $department_name=stripslashes($department_name);
              
         $ref_exam_label['course']=$degree_name;
                  $ref_course_id=$c_id;
         //     $ref_current_year=$i;
             
             
             echo '<div class="col-sm-12">
                   <section>';
               
               
$result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, category_name  FROM  subject_master WHERE del=1 ");
         while(($row_dept=mysqli_fetch_array($result_dept))!=false)
         {
         $r_department_name=$row_dept['category_name'];
         $r_id=$row_dept['id'];
         $r_department_name=stripslashes($r_department_name);
         $subject_category_array[$r_id]=$r_department_name;
         }

$result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  basic_subject_new_chapter WHERE  del=1 ORDER BY c_order ASC");
         while(($row_dept=mysqli_fetch_array($result_dept))!=false)
         {
         $r_department_name=$row_dept['name'];
         $r_id=$row_dept['id'];
         $r_department_name=stripslashes($r_department_name);
         $topic_array[$r_id]=$r_department_name;
         }
       $frm_date=date('d-M-Y',strtotime($req_from_month));
       $tom_date=date('d-M-Y',strtotime($req_to_month));
          $subject_details='<div><p>Department : '.$f_sub_name.'</p><p>Class : '.$cyear_label.' Year - '.$ref_academic_type.'&nbsp&nbsp&nbsp     -|- &nbsp&nbsp&nbsp    From : '.$frm_date.' to '.$tom_date.'</p>
              </div>
          <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
           <thead>
           <tr bgcolor="#CCCCCC">
           
           <th width="15%" style="vertical-align: middle;" >Date</th>
           <th width="15%" style="vertical-align: middle;" >Period Time</th>
           <th width="45%" style="vertical-align: middle;" >Topic</th>
           <th width="20%" style="vertical-align: middle;" >Staff Incharge</th>
           </tr></thead><tbody>';

 $sql_tsub="SELECT  *  FROM timetable_tb WHERE del=1 AND academic_type='$ref_academic_type' AND subject_id='$ref_subject_id' AND current_year='$ref_current_year'  AND academic_year='$ref_academic_year' AND from_date>='$req_from_month' AND to_date<='$req_to_month' ORDER BY from_date ASC";
  $result_tsub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_tsub);
  while(($row_tt=mysqli_fetch_array($result_tsub))!=false)
                   {

                     $s_r_id=$row_tt['id'];
                     $s_subject_id=$row_tt['subject_id'];
                     $s_course_id=$row_tt['course_id'];
                     $s_academic_year=$row_tt['academic_year'];
                     $s_current_year=$row_tt['current_year'];
                     $s_academic_type=$row_tt['academic_type'];
                     $s_period=$row_tt['period'];
                     $s_batch_no=$row_tt['batch_no'];
                     $s_from_date=$row_tt['from_date'];
                     $s_to_date=$row_tt['to_date'];
                     $s_topic=$row_tt['topic_id'];
                     $s_staff=$row_tt['staff_id'];
                     $cname=$course_name_array[$tt_course_id];
                     $ayear=convertNYear($tt_current_year, $cname);
                     
                     $s_date=strtotime($s_from_date);
                     $sd_date=date('d-M-Y',$s_date);
                     $s_day=strtolower(date('l',$s_date));
               
     $sql_period=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT from_time, to_time FROM  period_set_up WHERE del!=0 AND period_no="'.$s_period.'" AND course_name="'.$ref_course_name.'" AND academic_year="'.$s_current_year.'" AND academic_type="'.$s_academic_type.'"  AND (p_days="'.$s_day.'" OR p_days LIKE "'.$day.',%" OR p_days LIKE "%,'.$day.'" OR p_days LIKE "%,'.$day.',%")  ORDER BY  period_no+0 ASC');
                     $row_period=mysqli_fetch_array($sql_period);
                     $from_time=$row_period[0];
                     $to_time=$row_period[1];
                     $ftime=$ttime='';
                     if($from_time!='00:00:00' && $from_time)
                     $ftime=date('h:i a',strtotime(date('d-m-Y').' '.$from_time));
                     if($to_time!='00:00:00' && $to_time)
                     $ttime=date('h:i a',strtotime(date('d-m-Y').' '.$to_time));
                     $period_list_array[$pno_str]=$ftime.' - '.$ttime;
                     
                     $period_time=$period_list_array[$pno_str];
     
     
     $sd_day=ucwords(date('l',$s_date));
     
               $subject_details.='<tr>
                 <td style="text-align: center;vertical-align: middle;    padding: 10px;">'.$sd_date.'<br>'.$sd_day.'</td>
                 <td nowrap style="text-align: center;vertical-align: middle;    padding: 10px;">'.$period_time.'</td>
                 <td style="text-align: center;vertical-align: middle;    padding: 10px;">'.strtoupper($topic_array[$s_topic]).'</td>
                 <td style="text-align: center;vertical-align: middle;    padding: 10px;">'.$invigilator_array[$s_staff].'</td>';
           } 
            



echo $subject_details.'</tr></table></div>';
            
              
              
             } 
            $batch_str++;
            $total_student+=$count;
            echo '</br>
            
             <table cellpadding="0" cellspacing="0" border="0" width="100%"  style="font-family: bookman antique;text-align: center;padding: 20px;height: 150px;">
             
             <tr>
             <td nowrap="nowrap" valign="bottom" >
    	      <p style="font-family: bookman antique;font-size: 15px;text-align: center;padding-bottom: 50px;"><strong><br></strong></p></td>
    	      <td nowrap="nowrap" valign="bottom" >
    	      <p style="font-family: bookman antique;font-size: 15px;text-align: right;padding-right: 150px;padding-bottom: 50px;"><strong>HOD</strong></p></td>
    	      
    	      </tr>
    	      </table>'
               ?>
               </section></div>
                </div>
                          
                          <div class="form-group ">
                        <div class="col-sm-offset-2 col-sm-10 padding-tb15">
                              <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Update">Save</button>
                              <input type="hidden" name="form_reset" value="<?PHP  echo date('His').rand(0000,1111) ?>" />
                        </div>  </div>
                        
                 <div class="col-sm-12">
                 <div  class="text-center">
                  <?PHP  echo  $pagenation_details[0] ?>
                            </div>
                
                
                
                
                </form>
                <?PHP 
              echo $report ?>
              </div>
                    </section>
                    </div>
                  </aside>


                </div>



            </section>
        </section>
        <!--main content end-->
    </section>

  <span id="update_script">  </span>
  <textarea id="marks_style_id" style="display:none;"><?PHP $style_txt="<link href='css/schedule.css?v=1' rel='stylesheet' type='text/css' />"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
  <?PHP    echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'].$basic_js_details_array['advance'].$basic_js_details_array['date_picker']; ?>
 <script>
/*        $(function(){
          
           	var tbl = document.getElementById('mytable');
          	var lastRow = tbl.rows.length;

for(var i=0;i<lastRow;i++)
{
 //  alert("#tt_sch_topic_id_"+i+"[]");
   console.log("#tt_sch_topic_id_"+i+"[]");
//alert("isi");
 $('#tt_sch_topic_id_'+i+'[]').change(function(){}).multipleSelect({ });
 //$("#tt_sch_topic_id_"+i+"[]").multipleSelect({ });
//alert("after");
}
});
        
*/
   </script>

  </body>
</html>
