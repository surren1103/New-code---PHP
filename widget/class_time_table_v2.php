<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $course_name_ref=$_POST['course_name'];
  $semester_name_ref=$_POST['semester_name'];
  $show_date_batch=$_POST['show_date_batch'];
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'View','Successful',$course_name_ref.'__'.$semester_name_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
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

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic']; ?>
  <link href='css/timetable.css?v=3' media="print" rel='stylesheet' type='text/css' />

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

        $bstr='';
        if($subject_name_ref)
        $bstr='clearBatch(); ';

			   ?>
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>


    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
<div class="col-sm-3">

  <section class="panel">
  <header class="panel-heading">
  Filter
  </header>
  <div class="col-sm-12">
  <div class="form">
      <div class="form-group ">
          <label for="course_name" class="control-label col-sm-12">Course & Academic year <span class="text-danger" >*</span></label>
          <div class="col-sm-12">
            <select name="course_name" id="course_name" class="form-control" style="width:150px;" onchange="<?PHP echo $bstr ?> this.form.submit();">
       <option value="">--Select Course--</option>
       <?PHP
       $ref_course_id='';
       $ref_academic_year='';
       $ref_course_name='';
       $ref_final_course_name='';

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

       			if(trim($department_name)!='' && trim($department_name)!='-')
       			$department_name=' - '.$department_name;
       			else
       			$department_name=''; 
       		   if($full_part_time=='Full Time')
       			$full_part_time='FT';
       			else
       			$full_part_time='PT';


 
      $ac_year=$academic_year_array[$course_name]['regular'];//$i.'-'.($i+1);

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

     if($academic_year_array[$course_name]['additional']){
            $ac_year=$academic_year_array[$course_name]['additional'];
      if($course_name_ref==$c_id.'___'.$ac_year.'___additional')
      {
      $ref_course_id=$c_id;
      $ref_academic_year=$ac_year;
      $ref_course_name=$course_name;
      $ref_academic_type='additional';
      $ref_final_course_name=$degree_name.$department_name.' (Additional)';
        echo '<option value="'.$c_id.'___'.$ac_year.'___additional" selected="selected">'.$degree_name.$department_name.' | '.$ac_year.' (Additional)</option>';
      }
      else
      echo '<option value="'.$c_id.'___'.$ac_year.'___additional">'.$degree_name.$department_name.' | '.$ac_year.' (Additional)</option>';
     }
        

       	   }
       	   ?>
      	 </select>
          </div>
      </div>
      <?PHP
      if($ref_academic_year!='' && $ref_course_id!='')
      {
      ?>
      <div class="form-group ">
          <label   class="control-label col-sm-12">Year <span class="text-danger" >*</span></label>
          <div class="col-sm-12">
            <?PHP

          $sql_section='SELECT * FROM basic_setup_course_tb WHERE id="'.$ref_course_id.'"  AND del=1 ORDER BY course_name ASC';
          $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
          $row_section=mysqli_fetch_array($result_section);
         	$c_id=$row_section['id'];
         	$total_semester=$row_section['total_semester'];
         	for($i=1;$i<=$total_semester;$i++)
         	{
         	if($semester_name_ref==$i){
          $ref_final_course_name=convertNYear($i, $ref_course_name).' '.$ref_final_course_name;
         	echo '<label><input name="semester_name" type="radio" id="semester_name"  value="'.$i.'" onclick="'.$bstr.'" checked> '.$i.' &nbsp; </label>';
          }
         	else
         	echo '<label><input name="semester_name" type="radio" id="semester_name"  value="'.$i.'" onclick="'.$bstr.'"> '.$i.' &nbsp; </label>';
         	}
         	 ?>
          </div>
      </div>


      <div class="form-group ">
          <div class="col-sm-12">
            <label><input type="checkbox" name="show_date_batch" value="1" <?PHP if($show_date_batch==1) echo 'checked'; ?> > Show Date&Batch</label>
         </div>
     </div>


           <div class="form-group ">
               <div class="col-sm-12 text-right">
                 <input type="submit" name="Submit" value="Go" class="btn btn-info pull-right"  />
              </div>
          </div>




        <?PHP
}
      ?>
<div class="form-group" id="sResult_pane">
</div></div>
      </div>
      </section>
    </div>
      <div class="col-sm-9" id="form_details_pane">



<?PHP if($ref_academic_year!=''  && $ref_course_name!='' && $ref_course_id!=''   && $semester_name_ref!='')
{
  $a_year_temp=$ref_academic_year;
  $course_name=$ref_course_name;
  $degree_name=$ref_course_id;
  $semester_name=$semester_name_ref;
  $academic_type=$ref_academic_type;

  $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM basic_subject_batch_tb WHERE course_id="'.$degree_name.'" AND academic_year="'.$a_year_temp.'" AND current_year="'.$semester_name.'" AND academic_type="'.$academic_type.'" AND del=1 ORDER BY batch_no+0 DESC LIMIT 0,1'));
  $total_batch_ref=1;
  if($sql_batch[0]>0)
  $total_batch_ref=$sql_batch[0];
  $sub_batch=array();
  $bch_str='A';
  for($bch=1;$bch<=$total_batch_ref;$bch++)
  $sub_batch[$bch]=$bch_str++;

  ?>
 <div class="row"><div class="col-sm-12">
       <section class="panel">
       <header class="panel-heading">
       Time Table
       <input type="button" name="Submit" value="Print" class="btn btn-info pull-right" onclick="callPrintContent('form_details_panel','1','idcard_style_id')" />
       </header>
                  <?PHP

          $att_header=array();
          $att_header[0]=' TimeTable';
          $att_header[1]=$ref_final_course_name.' | '.$a_year_temp.' <small> as on '.date('d-m-Y').'</small>';
          callPrintHeader($att_header,'1');

          ?>
       <div class="panel-body" id="form_details_panel">
       <div class="form">



         <div class="form-group ">
         <div class="col-sm-8">
       </div>
     </div>


       <div class="form-group ">
       <div class="col-sm-12">
         <?PHP

{
              //    $ref_course_id=$c_id;
            
             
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

         $sql_section="SELECT  DISTINCT(B.subject_id), B.short_subject_name, B.subject_category,B.id FROM timetable_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.subject_id=B.id  INNER JOIN basic_setup_subject_tb AS C ON C.id=B.rid WHERE A.del=1 AND B.del=1 AND A.academic_year ='$a_year_temp' AND A.current_year ='$semester_name'  AND A.academic_type ='$academic_type' AND B.subject_category!=11  AND A.course_id ='$degree_name' AND C.del=1 AND C.academic_year='$a_year_temp' AND C.course_id='$degree_name' AND C.semester_no='$semester_name' AND C.subject_enable=1 ORDER BY C.subject_order+0 ASC";
         $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
         $subject_id_list=array();
         $ref_sub_allow=array();
         $subject_id_string='';
         $subject_id_string1='';
         $subject_id_string2='';
         while(($row_section=mysqli_fetch_array($result_section))!=false)
         {
          $c_subject_id=$row_section[0];
          $c_subject_name=$row_section[1];
          $c_subject_cat=$row_section[2];
          $c_id=$row_section[3];
          

          $c_subject_id=stripslashes($c_subject_id);
          $c_subject_name=stripslashes($c_subject_name);
          $c_subject_category=$subject_category_array[$c_subject_cat];

          $subject_id_list[]=$c_id;
      
       $colspan=0;
            if($ref_exam_option['exam_internal']==1)
            {
              $ref_sub_allow[$c_subject_id]['I']=1;
             // $subject_id_string2.='<th height="15" align="center"> I<small><br>'.$c_internal_max.'</small> </th>';
              $colspan++;
            }
      
      
            $subject_id_string1.='<th height="15" style="width: 70px;"> '.$c_subject_name.' </th>';

         }
         $subject_details='<h4>'.$semester_name.' Year</h4>';
      
              $subject_details.='
          <table border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
           <thead><tr bgcolor="#CCCCCC">
           <th width="120" nowrap >Date/Subject</th>
           '.$subject_id_string1.'
           </tr></thead><tbody>';

           $f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.from_date),A.to_date FROM timetable_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.subject_id=B.id WHERE A.del=1 AND B.del=1 AND A.academic_year ='$a_year_temp' AND B.subject_category!=11 AND A.current_year ='$semester_name'  AND A.academic_type ='$academic_type'  AND A.course_id ='$degree_name'  ORDER BY from_date ASC");
           $student_regno=array();
           $counter=0;
           while(($row_stu=mysqli_fetch_array($f_result_stu))!=false)
           {
                 $y_from_date=$row_stu['from_date'];
                 $h_from_date=date('d-m-Y',strtotime($y_from_date));
                 
                 $y_to_date=$row_stu['to_date'];
                 $h_to_date=date('d-m-Y',strtotime($y_to_date));
                 
                   $subject_details.='<tr>
                 <td align="center">'.$h_from_date.' - '.$h_to_date.'</td>';
                 foreach($subject_id_list as $subid)
                 {
                //   $subject_details.='<td align="center">'.$subid.'</td>';   
                   $sql_marks='SELECT batch_no FROM timetable_tb WHERE del=1 AND course_id="'.$degree_name.'" AND from_date="'.$y_from_date.'" AND academic_year="'.$a_year_temp.'" AND current_year="'.$semester_name.'" AND academic_type="'.$academic_type.'" AND subject_id="'.$subid.'" ';
                   $result_marks=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_marks);
                   $row_marks=mysqli_fetch_array($result_marks);
                   $sch_batch=$row_marks['batch_no'];
                  $bstr=$sub_batch[$sch_batch];

                 //if($ref_sub_allow[$subid]>1)
                 $subject_details.='<td align="center">'.$bstr.'</td>';
                 } 
                 $subject_details.='</tr>';
                 $counter++;
           } 


echo $subject_details.'</tr></table></div>';
            
              }
              echo '</br>
             <table cellpadding="0" cellspacing="0" border="0" width="100%"  style="font-family: bookman antique;text-align: center;padding: 20px;height: 150px;">
             <tr>
             <td nowrap="nowrap" valign="bottom" >
    	      <p style="font-family: bookman antique;font-size: 15px;text-align: left;padding-left: 150px;padding-bottom: 50px;"><strong></strong></p></td>
    	      <td nowrap="nowrap" valign="bottom" >
    	      <p style="font-family: bookman antique;font-size: 15px;text-align: right;padding-right: 150px;padding-bottom: 50px;"><strong>Principal</strong></p></td>
    	      
    	      </tr>
    	      </table>';

         ?>
      </div>
      </div>


<?PHP   echo $report ?>
        </div>
       </div>
       </section>
       </div>
       </div>

<?PHP } ?>


<?PHP echo $time_table_data ?>
</div>
                    </form>
                    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>
<textarea id="idcard_style_id" style="display:none;"><?PHP $style_txt="<link href='css/timetable.css?v=1' rel='stylesheet' type='text/css' />"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
 <?PHP   echo $basic_js_details_array['basic']; ?>

  </body>
</html>
