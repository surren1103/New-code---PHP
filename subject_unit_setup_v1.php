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

  if($_POST['delete']=='Confirm')
  {
  $confirm=$_POST['confirm'];
  $sql_query='UPDATE basic_subject_chapter SET
  	del= "0",
  	updated_dt= "'.$a_user_dt.'",
  	updated_ip= "'.$a_user_ip.'",
  	updated_by= "'.$a_username.'"
  	where id = "'.$confirm.'"';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  if($result)
  {
  $report='<div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are deleted...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Delete','Successful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
  else
  {
  $report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Delete','Unsuccessful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
  }
  else if($_POST['Submit']=='Update')
  {
  $cid_ref=$_POST['cid'];
  $c_ayear_ref=$_POST['c_ayear'];
  $c_cyear_ref=$_POST['c_cyear'];
  $c_sid_ref=$_POST['c_sid'];

  $cid_ref=addslashes(trim($cid_ref));
  $c_ayear_ref=addslashes(trim($c_ayear_ref));
  $c_cyear_ref=addslashes(trim($c_cyear_ref));
  $c_sid_ref=addslashes(trim($c_sid_ref));

  if($cid_ref && $c_ayear_ref && $c_cyear_ref && $c_sid_ref){
  $id=$_POST['id'];
  $unit_name=$_POST['unit_name'];
  $unit_order=$_POST['unit_order'];
  $chapter_name=$_POST['chapter_name'];
  $material_link=$_POST['material_link'];
  $chapter_order=$_POST['chapter_order'];
  $unit_name_ref=$_POST['unit_name_ref'];



  $unit_name=addslashes(trim($unit_name));
  if($unit_name_ref=='add_new')
  {
  $sql_query="INSERT INTO basic_subject_unit(course_id, academic_year, current_year, subject_id, name , u_order,  created_dt, created_ip, created_by) VALUES ('$cid_ref', '$c_ayear_ref', '$c_cyear_ref', '$c_sid_ref', '$unit_name', '$unit_order', '$a_user_dt', '$a_user_ip', '$a_username') ";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  if($result)
  {
  $sql_sel="SELECT id from basic_subject_unit WHERE course_id='$cid_ref' AND academic_year='$c_ayear_ref' AND current_year='$c_cyear_ref' AND subject_id='$c_sid_ref' AND name='$unit_name' AND created_dt='$a_user_dt' AND created_ip='$a_user_ip' AND created_by='$a_username' AND del=1 ORDER BY created_dt DESC";
  $result_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sel);
  $row_sel=mysqli_fetch_array($result_sel);
  $unit_name_ref=$row_sel[0];
  }

  }
  else if($unit_name_ref && is_numeric($unit_name_ref))
  {
  $sql_change="UPDATE basic_subject_unit SET
  course_id= '".$cid_ref."',
  academic_year= '".$c_ayear_ref."',
  current_year= '".$c_cyear_ref."',
  subject_id= '".$c_sid_ref."',

  name= '".$unit_name."',
  u_order= '".$unit_order."',
  updated_by= '".$a_username."',
  updated_ip= '".$a_user_ip."',
  updated_dt = '".$a_user_dt."'
   WHERE del =1 AND id= '".$unit_name_ref."'";
  mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change);

  $sql_change="UPDATE basic_subject_chapter SET
  del=0,
  updated_by= '".$a_username."',
  updated_ip= '".$a_user_ip."',
  updated_dt = '".$a_user_dt."'
   WHERE del =1 AND u_id= '".$unit_name_ref."'";
  mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change);
  }

  if($unit_name_ref && is_numeric($unit_name_ref))
  {
  for($i=0;$i<sizeof($chapter_name);$i++)
  {
  $chapter_name[$i]=addslashes(trim($chapter_name[$i]));
  $material_link[$i]=addslashes(trim($material_link[$i]));
  $chapter_order[$i]=addslashes($chapter_order[$i]);
  if($id[$i]=='')
  {
  $sql_query="INSERT INTO basic_subject_chapter(u_id , name, material_link, c_order, created_dt, created_ip, created_by) VALUES ('$unit_name_ref', '$chapter_name[$i]', '$material_link[$i]', '$chapter_order[$i]','$a_user_dt', '$a_user_ip', '$a_username') ";
  }
  else
  {
  $sql_query='UPDATE basic_subject_chapter SET
  name= "'.$chapter_name[$i].'",
  material_link= "'.$material_link[$i].'",
  c_order= "'.$chapter_order[$i].'",
  del= "1",
  updated_by= "'.$a_username.'",
  updated_ip= "'.$a_user_ip.'",
  updated_dt = "'.$a_user_dt.'"
  where id ="'.$id[$i].'"';
  }
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  }
  }
  if($result)
  {
  $log_object=array($url_ref,'Update','Successful',$unit_name,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
    $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are Updated...</div>';
  }



  }
}
if($unit_name_ref==''){
$unit_name=$_POST['unit_name_ref'];
$unit_name=addslashes($unit_name);
$unit_name_ref=$unit_name;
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
	<?PHP   echo $basic_style_details_array['basic']; ?>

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

            $course_name_ref=$_POST['course_name'];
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
                
            if($academic_year_array[$course_name]['additional']){
                $ac_year=$academic_year_array[$course_name]['additional'];//$i.'-'.($i+1);
                echo '<optgroup label="'.$degree_name.$department_name.' | '.$ac_year.' | Additional" />';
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

$sql_sub="SELECT A.subject_id, A.subject_name, B.id, B.subject_id, B.subject_name, B.subject_category, B.s_batch, B.department FROM basic_setup_subject_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.id=B.rid WHERE A.del=1 AND A.academic_year='$ref_academic_year' AND A.course_id='$ref_course_id' AND A.semester_no='$ref_current_year' AND B.del=1 $staff_authentication_str ORDER BY A.subject_order ASC";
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

                  $fname=$t_subject_id.' | '.$t_subject_name.' | '.$t_subject_cat;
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
        </div>



          <?PHP if($ref_course_id && $ref_academic_year && $ref_current_year && $ref_subject_id){ ?>

          <div class="form-group ">
              <label for="course_name" class="control-label col-sm-2">Unit <span class="text-danger" >*</span></label>
              <div class="col-sm-3">
                   <input type="hidden" name="cid" value="<?PHP echo $ref_course_id ?>" />
                   <input type="hidden" name="c_ayear" value="<?PHP echo $ref_academic_year ?>" />
                   <input type="hidden" name="c_cyear" value="<?PHP echo $ref_current_year ?>" />
                   <input type="hidden" name="c_sid" value="<?PHP echo $ref_subject_id ?>" />

                  <select name="unit_name_ref" type="text" class="form-control" id="unit_name_ref"    onchange="this.form.submit()" >
                      <option value="">--Select One--</option>
                      <?PHP


            		$r_unit_name='';
            		$r_unit_order='';
            		$r_unit_id='';
                  if($unit_name_ref=="add_new")
             	   {
             		echo '<option value="add_new" selected="selected" >Add New</option>';
             		}
             		else
             		echo '<option value="add_new" >Add New</option>';

               $sql_section='SELECT * FROM basic_subject_unit WHERE  del=1 AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND subject_id="'.$ref_subject_id.'" ORDER BY u_order ASC';
               $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
               while(($row_section=mysqli_fetch_array($result_section))!=false)
            	   {
            	 	 	$unit_id=$row_section['id'];
            			$unit_name=$row_section['name'];
                         $unit_order=$row_section['u_order'];

            			$unit_name=stripslashes($unit_name);

            		if(stripslashes($unit_name_ref)==$unit_id)
            		{
            		$r_unit_name=$unit_name;
            		$r_unit_order=$unit_order;
            		$r_unit_id=$unit_id;
            		echo '<option value="'.$unit_id.'" selected="selected" >'.$unit_name.'</option>';
            		}
            		else
            		echo '<option value="'.$unit_id.'" >'.$unit_name.'</option>';
            	   }


            ?>
                  </select>
              </div>
              <div class="col-sm-3"></div>
          </div>


         

    <?PHP
    
   
         $s1=$s2=$s3=$s4=$s5;
         if($unit_name_ref=='Test'){
         $s5=' checked ';
         $r_unit_order=5;     
         }
         elseif($unit_name_ref=='AAA') {
         $s4=' checked ';
         $r_unit_order=4;     
         }
         elseif($unit_name_ref=='Nice to Know') {
         $s3=' checked ';
         $r_unit_order=3;     
         }
         elseif($unit_name_ref=='Desirable to Know') {
         $s2=' checked ';
             $r_unit_order=2;     
         }
         else {
         $s1=' checked ';
             $r_unit_order=1;     
         }
           
         

    if($unit_name_ref=="add_new")
    {

    ?>
    
     <div class="form-group ">
              <label for="course_name" class="control-label col-sm-2">Unit Name <span class="text-danger" >*</span></label>
              <div class="col-sm-2">
                  <label><input name="unit_name" type="radio" id="unit_name1" <?PHP echo $s1 ?>  value="Must Know" />Must Know</label>
                  <label><input name="unit_name" type="radio" id="unit_name2" <?PHP echo $s2 ?>  value="Desirable to Know" />Desirable to Know</label>
                  <label><input name="unit_name" type="radio" id="unit_name3" <?PHP echo $s3 ?>  value="Nice to Know" />Nice to Know</label>
                  <label><input name="unit_name" type="radio" id="unit_name4" <?PHP echo $s4 ?>  value="AAA" />AAA</label>
                  <label><input name="unit_name" type="radio" id="unit_name5" <?PHP echo $s5 ?>  value="Test" />Test</label>
                  </div>
              <label for="course_name" class="control-label col-sm-1">Order <span class="text-danger" >*</span></label>
              <div class="col-sm-2"><input name="unit_order" type="text" class="form-control" id="unit_order" size="5" value="<?PHP echo $r_unit_order ?>" /> </div>
          </div>
          <?PHP
   }
   
   if($unit_name_ref!="add_new")
    {
   ?>
   <div class="form-group ">
    
        <input name="unit_name" type="hidden" class="form-control" id="unit_name" size="25" value="<?PHP echo $r_unit_name ?>" />
        <input name="unit_order" type="hidden" class="form-control" id="unit_order" size="5" value="<?PHP echo $r_unit_order ?>" />
   </div>
   <?PHP
    }
    if($r_unit_id!=" ")
    {

    ?>
   
    
    <div class="form-group ">
    <div class="col-sm-11">
        
<?PHP

     $subject_details='<table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
    	  <tr bgcolor="#CCCCCC">
          <td width="5%" bgcolor="#CCCCCC" >S.No.</td>
          <td width="50%" height="30" bgcolor="#CCCCCC" >Topic</td>
          <td width="30%" height="30" bgcolor="#CCCCCC" > Material Link</td>
          <td width="10%" height="30" bgcolor="#CCCCCC" > Order</td>
          <td width="5%" height="30" bgcolor="#CCCCCC" >Del</td>
              </tr>';
    	  $sql_section="SELECT * FROM  basic_subject_chapter WHERE  del=1 AND u_id='$r_unit_id' ORDER BY c_order ASC";
       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
       if((mysqli_num_rows($result_section))==0)
       {

          $subject_details.='<tr>
                    <td >1</td>
          		  <td height="30"><input name="chapter_name[]" type="text" class="form-control" id="chapter_name[]" size="25"  /></td>
          		  <td><input name="material_link[]" type="text" class="form-control" id="material_link[]" /></td>
          		  <td><input name="chapter_order[]" type="text" class="form-control" id="chapter_order[]" size="5" /></td>
          		  <td>&nbsp;</td>
                    </tr>';
       }
       else
       {
       $count=0;
    	   while(($row_section=mysqli_fetch_array($result_section))!=false)
    	   {

           $r_chapter_name=$row_section['name'];
           $r_chapter_order=$row_section['c_order'];
           $r_id=$row_section['id'];
           $r_material_link=$row_section['material_link'];
           $r_chapter_name=stripslashes($r_chapter_name);
           $r_material_link=stripslashes($r_material_link);

    		$subject_details.='<tr>
                  <td >'.($count+1).'</td>

        		  <td height="30"><input name="chapter_name[]" type="text" class="form-control" id="chapter_name[]" size="25" value="'.$r_chapter_name.'" />
        		  <input name="id[]" type="hidden"  id="id[]" value="'.$r_id.'" /></td>
        		  <td><input name="material_link[]" type="text" class="form-control" id="material_link[]" size="5" value="'.$r_material_link.'" /></td>
                 <td ><input name="chapter_order[]" type="text" class="form-control" id="chapter_order[]" size="5" value="'.$r_chapter_order.'" />
        		 </td>
        		  <td><a class="btn btn-sm btn-danger padding_8" title="Trash" data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$r_id.'\'"><i class="icon-trash " ></i></a> </td>
                  </tr>';

    		$count++;
    	   }
    	   }
     $subject_details.='</table>';

    echo $subject_details;
?>

                                          </div>
                                                             <div class="col-sm-8 text-right">
<input name="button3" type="button" class="btn btn-sm btn-info" onclick="subject_addRow()" value="+" />  </div>
</div>
								   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>
											  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                                          </div>
                                      </div>
<?PHP } } ?>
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
<?PHP   echo $basic_js_details_array['basic']; ?>
<script>
//////////////////////////Row Add//////////////////////////
function subject_addRow()
{
    var tbl = document.getElementById('mySampleTable');
    var lastRow = tbl.rows.length;

    var iteration = lastRow;
    var row = tbl.insertRow(lastRow);
    row.style.verticalAlign ='middle';
    row.style.height ='30px';

    var cellLeft = row.insertCell(0);
    var textNode = document.createTextNode(iteration);
    cellLeft.appendChild(textNode);

    var cellTwo = row.insertCell(1);
    var el = document.createElement('input');
    el.type = 'text';
    el.className = 'form-control';
    el.name = 'chapter_name[]';
    el.id = 'chapter_name[]';
    el.size = 25;
    cellTwo.appendChild(el);
    
    var cellTwo = row.insertCell(2);
    var el = document.createElement('input');
    el.type = 'text';
    el.className = 'form-control';
    el.name = 'material_link[]';
    el.id = 'material_link[]';
    cellTwo.appendChild(el);

    var cellThree = row.insertCell(3);
    var el = document.createElement('input');
    el.type = 'text';
    el.className = 'form-control';
    el.name = 'chapter_order[]';
    el.id = 'chapter_order[]';
    el.size = 5;
    cellThree.appendChild(el);
}

</script>
  </body>
</html>
