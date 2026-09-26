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
  $bs_post_data = print_r($_REQUEST, true);
  $bs_post_data =addslashes($bs_post_data);
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Generate','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);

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
    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
    <div class="col-sm-3">
      <?PHP
        $search_by_ref=$_POST['search_by'];
        $search_by_course_ref=$_POST['search_course'];
        $search_by_year_ref=$_POST['search_year'];
        $ref_display_opt=$_POST['display_opt'];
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
      <div class="col-sm-12">
      <div class="form">
      <div class="form-group ">
      <label  class="control-label col-sm-12">
      Search By
      </label>
      <div class="col-sm-12">
        <label title="Batch">
          <input name="search_by" type="radio" value="batch" <?PHP echo $c1 ?> onclick="callSearchOption()"/>
           Batch </label>
        <label title="Year">  <input name="search_by" type="radio" value="year" <?PHP echo $c2 ?> onclick="callSearchOption()"/>
            Year </label>
      </div>
      </div>
      <div class="form-group ">
      <?PHP
      $hide_1=$hide_2=' style="display:none;" ';
      if($search_by_ref=='year')
      $hide_2='';
      else
      $hide_1='';

      $final_result_details.='<div class="col-sm-12" id="batch_search_span" '.$hide_1.'> <select name="search_course[]" multiple="multiple" id="search_course" class="form-control multiple_check" > ';
      $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1  ORDER BY c_order ASC';
      $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
      while(($row_section=mysqli_fetch_array($result_section))!=false)
      {
      $c_id=$row_section['id'];
      $ref_course_name=$row_section['course_name'];
      $full_part_time=$row_section['full_part_time'];
      $degree_name=$row_section['degree_name'];
      $degree_short_name=$row_section['degree_short_name'];
      $department_name=$row_section['department_name'];
      $department_short_name=$row_section['department_short_name'];
      $year_of_start=$row_section['year_of_start'];
      $course_duration=$row_section['course_duration'];
      if($full_part_time=='Full Time')
      $full_part_time='FT';
      else
      $full_part_time='PT';
      $degree_name=stripslashes($degree_name);
      $course_duration=stripslashes($course_duration);
      $department_name=stripslashes($department_name);
      $full_part_time=stripslashes($full_part_time);
      if(trim($department_name)!='' && trim($department_name)!='-')
      $department_name=' - '.$department_name;
      else
      $department_name='';
      $a_year_temp1=explode('-',$academic_year_array[$ref_course_name]['regular']);
      $a_year_1=$a_year_temp1[0];
      $final_result_details.='<optgroup label="'.$ref_course_name.' | '.$degree_name.$r_section_name.$department_name.' | '.$full_part_time.'">';
      for($i=$a_year_1;$i>=$year_of_start;$i--)
      {
      $ac_year=$i.'-'.($i+1);
      $cacyear=$c_id.'___'.$ac_year;
      if(in_array($cacyear,$search_by_course_ref)==true)
      $final_result_details.='<option value="'.$c_id.'___'.$ac_year.'" selected>'.$degree_name.$department_name.' |  '.$ac_year.' </option>';
      else
      $final_result_details.='<option value="'.$c_id.'___'.$ac_year.'">'.$degree_name.$department_name.' |  '.$ac_year.' </option>';
      }
      $final_result_details.='</optgroup>';
      }
      $final_result_details.='</select></div>';

      $final_result_details.='<div class="col-sm-12" id="year_search_span" '.$hide_2.'> <select name="search_year[]" id="search_year" multiple="multiple" class="form-control multiple_check"> ';
      $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1  ORDER BY c_order ASC';
      $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
      while(($row_section=mysqli_fetch_array($result_section))!=false)
      {
      $c_id=$row_section['id'];
      $ref_course_name=$row_section['course_name'];
      $full_part_time=$row_section['full_part_time'];
      $degree_name=$row_section['degree_name'];
      $degree_short_name=$row_section['degree_short_name'];
      $department_name=$row_section['department_name'];
      $department_short_name=$row_section['department_short_name'];
      $year_of_start=$row_section['year_of_start'];
      $course_duration=$row_section['course_duration'];
      if($full_part_time=='Full Time')
      $full_part_time='FT';
      else
      $full_part_time='PT';
      $degree_name=stripslashes($degree_name);
      $course_duration=stripslashes($course_duration);
      $department_name=stripslashes($department_name);
      $full_part_time=stripslashes($full_part_time);
      if(trim($department_name)!='' && trim($department_name)!='-')
      $department_name=' - '.$department_name;
      else
      $department_name='';

      $final_result_details.='<optgroup label="'.$ref_course_name.' | '.$degree_name.$r_section_name.$department_name.' | '.$full_part_time.' | Regular">';
      for($i=1;$i<=$course_duration;$i++)
      {
      $ac_year=convertNYear($i,$ref_course_name);
      $cacyear=$c_id.'___'.$i.'___regular';
      if(in_array($cacyear,$search_by_year_ref)==true)
      $final_result_details.='<option value="'.$c_id.'___'.$i.'___regular" selected> '.$ac_year.' - '.$degree_name.$department_name.'</option>';
      else
      $final_result_details.='<option value="'.$c_id.'___'.$i.'___regular"> '.$ac_year.' - '.$degree_name.$department_name.'</option>';
      }
      $final_result_details.='</optgroup>';
          
      if($ref_course_name=="U.G"){
           $final_result_details.='<optgroup label="'.$ref_course_name.' | '.$degree_name.$r_section_name.$department_name.' | '.$full_part_time.' | Additional">';
          for($i=1;$i<=$course_duration;$i++)
          {
          $ac_year=convertNYear($i,$ref_course_name);
          $cacyear=$c_id.'___'.$i.'___additional';
          if(in_array($cacyear,$search_by_year_ref)==true)
          $final_result_details.='<option value="'.$c_id.'___'.$i.'___additional" selected> '.$ac_year.' - '.$degree_name.$department_name.'</option>';
          else
          $final_result_details.='<option value="'.$c_id.'___'.$i.'___additional"> '.$ac_year.' - '.$degree_name.$department_name.'</option>';
          }
          $final_result_details.='</optgroup>'; 
      }
      }
      $final_result_details.='</select></div>';

      echo $final_result_details;

      $d1=$d2=$d3='';
      if($ref_display_opt=='All')
      $d3=' checked ';
      else if($ref_display_opt=='Discontinue')
      $d2=' checked ';
      else
      $d1=' checked ';
      ?>
      </div>
      <div class="form-group ">
        <label  class="control-label col-sm-12"> Show </label>
        <div class="col-sm-12">
          <label ><input name="display_opt" type="radio" value="Regular" <?PHP echo $d1 ?>/> Regular &nbsp; </label>
          <label ><input name="display_opt" type="radio" value="Discontinue" <?PHP echo $d2 ?> /> Discontinue &nbsp; </label>
          <label ><input name="display_opt" type="radio" value="All" <?PHP echo $d3 ?> /> All &nbsp; </label>
        </div>
      </div>
      <div class="form-group ">
        <div class="col-sm-offset-2  col-sm-8">
        <button class="btn btn-danger" name="Submit" type="submit" value="Update">Go</button>
           </div>
      </div>

      <div class="form-group" id="sResult_pane">

      </div>

      </div>
      </div>
      </section>
    </div>
      <div class="col-sm-9" id="form_details_pane">
        <?PHP
          $search_opt=0;
          $search_string=array();
          $ref_filter_string='';
        if($_SERVER['REQUEST_METHOD']=='POST')
        {
          if($search_by_ref=='year')
          {
            $search_string=$search_by_year_ref;
            $search_opt=2;
            if($ref_display_opt=='Regular')
            $ref_filter_string=" AND (A.releaving_date='0000-00-00' OR A.releaving_date>DATE(NOW())) ";
            else if($ref_display_opt=='Discontinue')
            $ref_filter_string=" AND (A.releaving_date!='0000-00-00' AND A.releaving_date<=DATE(NOW())) ";
          }
          else
          {
            $search_string=$search_by_course_ref;
            $search_opt=1;
            if($ref_display_opt=='Regular')
            $ref_filter_string=" AND (releaving_date='0000-00-00' OR releaving_date>DATE(NOW())) ";
            else if($ref_display_opt=='Discontinue')
            $ref_filter_string=" AND (releaving_date!='0000-00-00' AND releaving_date<=DATE(NOW())) ";
          }
        }
        if($search_opt>0 && sizeof($search_string)>0)
        {
        ?>
        <div class="row"><div class="col-sm-12  padding-tb15">
        <section class="panel">
          <div class="row col-sm-12  padding-tb15">
          <div class="form">
          <div class="form-group">
             <div class="col-sm-8">
             </div>
              <div class="col-sm-4">
               <input name="Submit2" type="button" class="btn btn-info" id="Submit" onclick="callPrintContent('printContent','0','label_print_id')" value="Print" />
              </div>
           </div>
           <div class="form-group" id="printContent">
              <div class="col-sm-12">
             <?PHP
         		$cols=3;
            $tno_rows=8;
         //<thead><tr><th height="10" colspan="'.$cols.'"  style=" border:none; ">&nbsp;</th></tr></thead>
         		$header='<table width="850" border="8" cellpadding="10" cellspacing="10" style="page-break-after:always; table-layout: fixed; border:none;">
         		<tbody ><tr>';
         		$stcount=0;
         		$rcount=0;
          echo $header;
         		foreach($search_string as $course)
         		{
         		  $course_ref=array();
         		  if($course)
         		  {
         		  	$course_ref=explode('___',$course);

         			$sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1  AND id="'.$course_ref[0].'" ORDER BY c_order ASC';
               $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
               $row_section=mysqli_fetch_array($result_section);
         	 	 	$c_id=$row_section['id'];
         			$ref_course_name=$row_section['course_name'];
         			$degree_name=$row_section['degree_name'];
         			$department_name=$row_section['department_name'];
         			$degree_name=stripslashes($degree_name);
         			$department_name=stripslashes($department_name);
         			if(trim($department_name))
         			$department_name=' - '.$department_name;

         			$course_name='<strong>'.$degree_name.'</strong>';

         			 



         			 $lf='border-left:solid 1px #000; ';

              if($search_opt==1)
              {
              $sql_stu="SELECT register_no, uregister_no, course_id, student_name, student_initial, district, pincode, post, state, street, taluk, door_no, father_name, student_gender, father_mobile_1 FROM student_profile_tb WHERE del=1 AND course_id='".$course_ref[0]."' AND academic_year='".$course_ref[1]."' ".$ref_filter_string." ORDER BY student_name ASC, student_initial ASC";
              }
              else if($search_opt==2)
              {
              $sql_stu="SELECT A.register_no, A.uregister_no, A.course_id, A.student_name, A.student_initial, A.district, A.pincode, A.post, A.state, A.street, A.taluk, A.door_no, A.father_name, A.student_gender, A.father_mobile_1 FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND A.course_id='".$course_ref[0]."' AND B.academic_year='".$academic_year_array[$ref_course_name][$course_ref[2]]."' AND B.current_year='".$course_ref[1]."' AND B.academic_batch='".$course_ref[2]."' ORDER BY A.student_name ASC, A.student_initial ASC";
              }
                       

         			$result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_stu);
         			while(($row_stu=mysqli_fetch_array($result_stu))!=false)
         			{
         				$register_no=$row_stu[0];
                 $uregister_no=$row_stu[1];
         				$course_id=$row_stu[2];
         				$student_name=$row_stu[3];
         			  $student_initial=$row_stu[4];
         			  $district=$row_stu[5];
         				$pincode=$row_stu[6];
         				$post=$row_stu[7];
         				$state=$row_stu[8];
         				$street=$row_stu[9];
         				$taluk=$row_stu[10];
         				$door_no=$row_stu[11];
         			  $u_father_name=$row_stu[12];
         			  $u_student_gender=$row_stu[13];
         			  $u_father_mobile_1=$row_stu[14];


         				if($u_father_name)
         				if(strtolower($u_student_gender)=='female')
         				$u_father_name="D/O. ".$u_father_name.",<br>";
         				else
         				$u_father_name="S/O. ".$u_father_name.",<br>";
         				if($u_father_mobile_1)
         				$u_father_mobile_1="<br>M: ".$u_father_mobile_1;


         			    $student_name=trim(stripslashes($student_name.' '.$student_initial));

         				$street=trim(stripslashes($street));
         				$post=trim(stripslashes($post));
         				$taluk=trim(stripslashes($taluk));
         				$district=trim(stripslashes($district));
         				$state=trim(stripslashes($state));
         				$pincode=trim(stripslashes($pincode));
         				$door_no=trim(stripslashes($door_no));

         				$address_details='';
         if($door_no)
         {
         if(substr(trim($door_no),-1)==',')
         $address_details=$door_no.' ';
         else
         $address_details=$door_no.', ';
         }
         if($street)
         {
         if(substr($street,-1)==',')
         $address_details.=$street.'<br>';
         else
         $address_details.=$street.',<br>';
         }
         if($post)
         {
         if(substr($post,-1)==',')
         $address_details.=$post.'<br>';
         else
         $address_details.=$post.',<br>';
         }
         if($taluk)
         {
         if(substr($taluk,-1)==',')
         $address_details.=$taluk.'<br>';
         else
         $address_details.=$taluk.',<br>';
         }
         if($district)
         {
         if(substr($district,-1)==',')
         $address_details.=substr($district,0,-1).'<br>';
         else
         $address_details.=$district.',<br>';
         }
         $address_details=trim($address_details);
         if(substr(trim($address_details),-5)==',<br>')
         {
         $address_details=substr($address_details,0,-5);
         }
         else if(substr(trim($address_details),-4)=='<br>')
         {
         $address_details=substr($address_details,0,-4);
         }
         if($pincode!='' && $address_details!='')
         {
         $address_details.=' - '.$pincode.'.';
         }

         		//if($uregister_no)$uregister_no=' Reg. No. '.$uregister_no;

         			   echo '<td style="'.$lf.'border-right:solid 1px #000; border-bottom:solid 1px #000; font-family: Arial, Helvetica, sans-serif; color:#333333; font-size:0.8em; 	padding: 5px 10px; width:32%; height:135px;" valign="top"><strong>'.$student_name.'</strong><br><span style="font-size:0.85em; ">'.$course_name.' | '.$uregister_no.'</span><br> '.$u_father_name.$address_details.$u_father_mobile_1.'</td>';
         			   $lf='';
         			   if($stcount%$cols==($cols-1))
         			   {
         			   echo '</tr><tr>';
         			    $lf='border-left:solid 1px #000; ';
         				$rcount++;
         				if($rcount%$tno_rows==0)
         				{
         				echo '</tr></tbody></table>';
         				 echo $header;
         				}
         			   }
         			   $stcount++;


         			}

         		  }
         		}
         		if($stcount%$cols!=0)
         		{
         			$lmt=$stcount%$cols;
         			$width=(100/$cols);
         			for($i=$lmt;$i<$cols;$i++)
         			echo '<td style=" font-family: Arial, Helvetica, sans-serif; color:#333333; font-size:0.8em; margin: 2px; 	padding: 5px 10px; width: '.$width.'%" valign="top"> </td>';
         		}


         				  echo '</tr></tbody></table>';





            ?>
           </div>
           </div>
          </div>
          </div>
          </section>
          </div></div>
        <?PHP }

        ?>

      </div>
    </form>
    <textarea id="label_print_id" style="display:none;"><?PHP $style_txt="<style>body{margin:0px; padding:0px; font-family: 'Open Sans', sans-serif;} </style>"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span>
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down']; ?>
   <script>
       function callSearchOption()
       {
         var sopt=document.getElementsByName('search_by');
         if(sopt[0].checked==true){
           document.getElementById('batch_search_span').style.display='block';
           document.getElementById('year_search_span').style.display='none';
         }
         else {
           document.getElementById('batch_search_span').style.display='none';
           document.getElementById('year_search_span').style.display='block';

         }
       }
      $(document).ready(function() {$('.multiple_check').change(function(){}).multipleSelect({filter: true});
        callSearchOption(); });
   </script>
  </body>
</html>
