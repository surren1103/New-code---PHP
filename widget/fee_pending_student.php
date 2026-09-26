<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
  if($_POST['Submit']=='Go')
  {
    $search_by=$_POST['search_by'];
    $search_input=$_POST['search_input'];
    $search_course=$_POST['search_course'];
    $circular_id=$_POST['circular_id']; 
    $result_found_count=0;
    $sql_sub='';
	if($circular_id && is_numeric($circular_id))
	{
		
	$sql='SELECT * FROM  circular_tb WHERE del=1 and id="'.$circular_id.'" ';
	$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
	$rows=mysqli_fetch_array($result);
	$f_circular_id = $rows['id'];
	$f_circular_title= $rows['title'];
	$f_circular_s_title= $rows['s_title'];
	$f_circular_c_date= $rows['c_date'];
	$f_circular_to_date= $rows['to_date'];
	$f_circular_a_for= $rows['a_for'];
	$f_circular_c_format= $rows['c_format'];
	$f_circular_dear_include= $rows['dear_include'];
	$f_circular_address_type= $rows['address_type'];
	$f_circular_description= $rows['description'];
    $c_signature= $rows['c_signature'];
    $f_c_venue= $rows['c_venue'];
    $c_signature_list=explode(',',$c_signature);
	
	$f_circular_title=stripslashes($f_circular_title);
	$f_circular_s_title=stripslashes($f_circular_s_title);
	$f_circular_a_for=stripslashes($f_circular_a_for);
	$f_circular_c_format=stripslashes($f_circular_c_format);
	$f_circular_dear_include=stripslashes($f_circular_dear_include);
	$f_circular_address_type=stripslashes($f_circular_address_type);
	$f_circular_description=stripslashes($f_circular_description);
	$f_c_venue=($f_c_venue?'<p>Venue: '. stripslashes($f_c_venue).'</p><br>':'');
	if($f_circular_to_date && $f_circular_to_date!='0000-00-00')$f_circular_to_date=date('d M Y',strtotime($f_circular_to_date));
        
        
        $scount=sizeof($c_signature_list);
    $talign='center';
    $row_width=100;
    $signature_row='';
    if($scount>0){ 
    $row_width=floor(100/$scount);
    if($scount==1)$talign='right';
    foreach($c_signature_list as $sign_id){
        $sql_sign=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT name, attach FROM  circular_setup WHERE del=1 AND id="'.$sign_id.'"')); 
        $copyto=$sql_sign['name']; 
        $attach=$sql_sign['attach']; 
        $signature_row.='<td align="'.$talign.'" width="30%">
        '.($attach?'<img src="files/certificate/sign/'.$attach.'" class="asignimg" />':'').'
        <p class="asign">'.$copyto.'</p>
        </td>';

    }
    }
    if($signature_row){
        $signature_row='<table cellpadding="0" cellspacing="0" border="0" width="100%" ><tr>'.$signature_row.'</tr></table>';
    }
        
	
	if($f_circular_address_type=='communication_address')
	  $addrs_type_str=' A.c_door_no, A.c_street, A.c_post, A.c_taluk, A.c_district, A.c_state, A.c_pincode, ';
	else
	  $addrs_type_str=' A.door_no, A.street, A.post, A.taluk, A.district, A.state, A.pincode, ';
	  
	  if($f_circular_c_format=='format3')
	  $container_style='background: url(files/certificate/letterhead_color_circular.jpg?v=1);  background-size:  100%; ';
	  else if($f_circular_c_format=='format2')
	  $container_style='background: url(files/certificate/letterhead_bw_circular_bottom.jpg);  background-size:  100%; ';
	  else
	  $container_style='background: url(files/certificate/letterhead_bw_circular.jpg);  background-size:  100%; ';



						
    if($search_by=='roll_no')
    {
    $search_input_temp=explode(',',$search_input);
    for($i=0;$i<sizeof($search_input_temp);$i++)
    {
    $search_input_temp[$i]=trim($search_input_temp[$i]);
    if($search_input_temp[$i]!='')
    {
    $search_input_list.= ' A.register_no="'.$search_input_temp[$i].'" OR';
    }
    }
    if($search_input_list)
    {
    $search_input_list=substr($search_input_list,0,-2);
    $search_input_list=" AND ( $search_input_list ) ";
    }
    $sql_sub="SELECT A.id, A.register_no, A.uregister_no, A.student_name, A.student_initial, A.student_title, A.student_gender, A.father_mobile_1,  A.father_title, A.father_name,  $addrs_type_str  B.course_id, B.academic_year, B.current_year  FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id = B.s_id WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date>DATE(NOW())) $search_input_list AND B.del=1 ORDER BY  B.academic_year DESC, B.academic_batch ASC";
    }
    else if($search_by=='batch')
    {
    $search_input_temp=explode('___',$search_course);
    $search_course=$search_input_temp[0];
    $s_academic_year=$search_input_temp[1];
    $s_current_year=$search_input_temp[2];
    $s_academic_type=$search_input_temp[3];
	
	$sql_sub="SELECT  A.id,  A.register_no, A.uregister_no, A.student_name, A.student_initial, A.student_title, A.student_gender, A.father_mobile_1,  A.father_title, A.father_name,  $addrs_type_str  B.course_id, B.academic_year, B.current_year  FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id = B.s_id WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date>DATE(NOW())) AND B.del=1 AND B.course_id='$search_course'  AND B.academic_year='$s_academic_year'  AND B.current_year='$s_current_year' AND B.academic_batch='$s_academic_type' ";
 
    }

   if($sql_sub)
    {
 
    $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub); 
    $t_count=mysqli_num_rows($result_sub);
    $total_student_count=0;
 
	$final_course_id_ref=array();
	$filled_student_id_ref=array();
	
    while(($row_section=mysqli_fetch_array($result_sub))!=false)
    {
		$stu_id=$row_section[0];
		
		if(in_array($stu_id,$filled_student_id_ref)==false){
		$filled_student_id_ref[]=$stu_id;
		$total_student_count++;
		$register_no=$row_section[1];
		$uregister_no=$row_section[2];
		$student_name=$row_section[3];
		$student_initial=$row_section[4];
		$student_title=$row_section[5];
		$student_gender=$row_section[6];
		$father_mobile_1=$row_section[7];
		$father_title=$row_section[8];
		$father_name=$row_section[9];
		
		$addr['door_no']=$row_section[10];
		$addr['street']=$row_section[11];
		$addr['post']=$row_section[12];
		$addr['taluk']=$row_section[13];
		$addr['district']=$row_section[14];
		$addr['state']=$row_section[15];
		$addr['pincode']=$row_section[16];
		$addr['mobile']=$row_section[7];
		
		$course_id=$row_section[17];
		$academic_year=$row_section[18];
		$current_year=$row_section[19];
		
		if($student_title)$student_title.='. ';
		$student_name=trim(addslashes($student_title.' '.strtoupper(strtolower($student_name.' '.$student_initial))));
		if($father_title)$father_title.='. ';
		$father_name=trim(addslashes($father_title.' '.strtoupper(strtolower($father_name))));
		
		if(strtolower($student_gender)=='female')
		{
		$fr_so_do='D/o. ';
		$fr_his_her='her';
		$fr_he_she='she'; 
		}
		else if(strtolower($student_gender)=='male')
		{
		$fr_so_do='S/o. ';
		$fr_his_her='his';
		$fr_he_she='he'; 
		}
		else
		{
		$fr_so_do='';
		$fr_his_her='his / her';
		$fr_he_she='he / she';
		}
		$addr['student_name']=$student_name;
		$addr['father_name']=$father_name; 
		$addr['so_do']=$fr_so_do;
		$addr['his_her']=$fr_his_her;
		$addr['he_she']=$fr_he_she;
		
 	$student_address=formatAddress($addr);
		
 
	
 
		if($final_course_id_ref[$course_id]['course']==''){
	    $sql_course='SELECT id, course_name, degree_name, department_name, course_duration, full_part_time, total_semester, semester_per_year, course_duration, course_department FROM basic_setup_course_tb WHERE id="'.$course_id.'"   AND del=1';
		$result_course=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_course);
		$row_course=mysqli_fetch_array($result_course);
		$c_id=$row_course['id'];
		$course_name=$row_course['course_name'];
		$degree_name=$row_course['degree_name'];
		$department_name=$row_course['department_name'];
		$course_duration=$row_course['course_duration'];
		$full_part_time=$row_course['full_part_time'];
		$total_semester=$row_course['total_semester'];
		$semester_per_year=$row_course['semester_per_year'];
		$course_duration=$row_course['course_duration'];
		$course_department=$row_course['course_department'];

		$course_name=stripslashes($course_name);
		$degree_name=stripslashes($degree_name);
		$department_name=stripslashes($department_name);
		$course_duration=stripslashes($course_duration);
		$full_part_time=stripslashes($full_part_time);
		$total_semester=stripslashes($total_semester); 
		if($department_name)
		$department_name=' - ' .$department_name;
	 
		$final_course_id_ref[$course_id]['course']=$course_name;
		$final_course_id_ref[$course_id]['degree']=$degree_name;
		$final_course_id_ref[$course_id]['department']=$department_name; 
		}
		$dear_str='';
		if($f_circular_dear_include=='student_name')
			$dear_str='<p><strong> Dear '.$student_name.',</strong></p>';
		else if($f_circular_dear_include=='father_name')
			$dear_str='<p><strong> Dear '.$father_name.',</strong></p>';
			
		$f_replace=array( 
		"_insert_student_staff_name_" => $student_name, 
		"_insert_parent_name_" => $father_name, 
		"_insert_parent_relation_" => $fr_so_do, 
		"_insert_he_she_tc_" => ucwords($fr_he_she), 
		"_insert_his_her_tc_" => ucwords($fr_his_her), 
		"_insert_he_she_" => $fr_he_she, 
		"_insert_his_her_" => $fr_his_her, 
		"_insert_register_no_" => $uregister_no, 
		"_insert_course_name_" => 	$final_course_id_ref[$course_id]['degree'], 
		"_insert_current_year_" => convertNYear($current_year, "'".$final_course_id_ref[$course_id]['course']."'"), 
		"_insert_staff_id_" => "", 
		"_insert_staff_designation_" => "", 
		"_insert_staff_department_" => ""
		);
		foreach($f_replace as $find_str => $replace_str)
		{
		   $f_circular_description=str_replace($find_str,$replace_str,$f_circular_description);
		}
		
		
		$final_student_circular.='<div class="container" style="'.$container_style.'">
<div class="pheader">
<div class="circular_div">
<p class="top_heading">'.$f_circular_title.'</p>
<p class="top_content">'.$f_circular_s_title.'</p></div>
</div>
<div class="pbody"> 
 '.$dear_str.'
 '.$f_circular_description.$f_c_venue.$signature_row.'
 
  
</div>
<div class="pfooter">
<table width="100%" cellspacing="0" cellpadding="0" border="0" align="center">
<tbody>
<tr>
<td style="padding-left:23px;" width="45%" valign="top" align="left">
<div class="title_div" style=" margin-top:50px; padding:0px;">
<p class="top_heading">'.$f_circular_title.'</p>
<p class="top_content">'.$f_circular_s_title.'</p></div>




<div style=" margin-top:100px; width:100%; float:left;">
<p class="footer_company"><strong>From<br>Adhiparasakthi Dental College &amp; Hospital</strong>
<br>GST Road, Melmaruvathur - 603319.
<br>Ph: 044 - 2752 8082 &amp; 83.<br>https://www.apdch.edu.in</p>
</div>
</td>
<td width="55%" valign="top" align="left">
<table width="100%" border="0">
<tbody><tr>
<td height="50"><div style=" margin:30px 30px 0 0; float:right; border:dashed 1px #999; width:55px; height:65px; line-height:65px; font-size:11px; color:#999; text-align:center;"> Stamp </div></td>
</tr>
<tr>
<td align="center"> </td>
</tr>
<tr>
<td>&nbsp;</td>
</tr>
<tr>
<td>
<div style=" margin-top:10px;">
<p class="student_address"><strong>To</strong><br>'.$student_address.'</p></div></td>
</tr>
</tbody></table></td>
</tr> <tr>
<td colspan="2" style="padding-left:23px;" valign="top" align="left">
<p class="footer_message"> Knowledge coming from experience is more important than knowledge coming from education alone. - "AMMA"</p></td>
</tr>
</tbody>
</table>
</div></div>
  ';
		
 
               
		    }
               
          }
    	 
      }

    } 
	}

$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'Generate','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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


function formatAddress($addr)
{ 
     $door_no=$addr['door_no'];
     $street=$addr['street'];
     $post=$addr['post'];
     $taluk=$addr['taluk'];
     $district=$addr['district'];
     $state=$addr['state'];
     $pincode=$addr['pincode']; 
     $u_father_name=$addr['father_name']; 
     $u_father_mobile_1=$addr['mobile']; 
     $student_name=$addr['student_name'];  
     $so_do=$addr['so_do']; 
 
  
     if($u_father_name)  
     $u_father_name=$so_do.$u_father_name.",<br>"; 
     if($u_father_mobile_1)
     $u_father_mobile_1="<br>M: ".$u_father_mobile_1;

     $street=trim(stripslashes($street));
     $post=trim(stripslashes($post));
     $taluk=trim(stripslashes($taluk));
     $district=trim(stripslashes($district));
     $state=trim(stripslashes($state));
     $pincode=trim(stripslashes($pincode));
     $door_no=trim(stripslashes($door_no));
     
    if(substr(trim($door_no),-1)==',') $door_no=substr(trim($door_no),0,-1);
    if(substr(trim($street),-1)==',') $street=substr(trim($street),0,-1);
    if(substr(trim($post),-1)==',') $post=substr(trim($post),0,-1);
    if(substr(trim($taluk),-1)==',') $taluk=substr(trim($taluk),0,-1);
    if(substr(trim($district),-1)==',') $district=substr(trim($district),0,-1);
    if(substr(trim($state),-1)==',') $state=substr(trim($state),0,-1);
    if(substr(trim($pincode),-1)==',') $pincode=substr(trim($pincode),0,-1);

    $caddress='';
    $schar_remove=array('-',',','.','--');
    if(trim($door_no) && in_array(trim($door_no),$schar_remove)==false) $caddress.=trim($door_no).', ';
    if(trim($street) && in_array(trim($street),$schar_remove)==false)  $caddress.=trim($street).', ';
    if(trim($post) && in_array(trim($post),$schar_remove)==false) $caddress.=($caddress?'<br>':'').trim($post).', ';
    if(trim($taluk) && in_array(trim($taluk),$schar_remove)==false) $caddress.=($caddress && trim($post)==''?'<br>':'').trim($taluk).', ';
    if(trim($district) && in_array(trim($district),$schar_remove)==false) $caddress.=($caddress?'<br>':'').trim($district).', ';
    if(trim($state) && in_array(trim($state),$schar_remove)==false) $caddress.=($caddress && trim($district)==''?'<br>':'').trim($state).', ';
    if(trim($pincode) && in_array(trim($pincode),$schar_remove)==false) $caddress.=trim($pincode).', ';
	
	if($caddress)
    $caddress=stripslashes(substr($caddress,0,-2).'.');

   
 
	$address_details='<strong>'.$student_name.'</strong><br>'.$u_father_name.$caddress.$u_father_mobile_1;

return $address_details;
}

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic']; ?>
  <link href='css/student_id_card.css?id=<?PHP echo date('dmyHis') ?>' rel='stylesheet' media="print" type='text/css' />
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
        $c1=$c2='';
        if($search_by_ref=='batch')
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
        Circular
        </label>
        <div class="col-sm-12">
         <select name="circular_id" id="circular_id" class="form-control" >
          <option value="">--Select--</option>
		  <?PHP 
			$sql='SELECT * FROM  circular_tb WHERE del=1 AND (a_for!="staff") AND c_status=1 AND to_date >=DATE(NOW()) ORDER BY c_date DESC  ';
			$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
			$row_count= mysqli_num_rows($result); 
			while(($rows=mysqli_fetch_array($result))!=false)
			{
				$p_id = $rows['id'];
				$p_title= $rows['title']; 
				
				
				if($_POST['circular_id']==$p_id)
				echo '<option value="'.$p_id.'" selected="selected">'.$p_title.' </option>'; 
				else
				echo '<option value="'.$p_id.'">'.$p_title.' </option>'; 
				
			}
		  ?>
		  </select>
        </div>
        </div>

      <div class="form-group ">
      <label  class="control-label col-sm-12">
      Search By
      </label>
      <div class="col-sm-12">
        <label>    <input name="search_by" type="radio" value="roll_no" <?PHP echo $c1 ?> onclick="callSearchOption()"/>
           Roll No</label>
        <label>  <input name="search_by" type="radio" value="batch" <?PHP echo $c2 ?> onclick="callSearchOption()"/>
            Class </label>
      </div>
      </div>
      <div class="form-group ">
      <?PHP
      $hide_1=$hide_2=' style="display:none;" ';
      if($search_by_ref=='batch')
      $hide_2='';
      else
      $hide_1='';

          $final_result_details='<div  id="rollno_search" '.$hide_1.'> <div class="col-xs-12"><input name="search_input" type="text" class="form-control" id="search_input" placeholder="Roll No. seperated by ," value="'.$_POST['search_input'].'"/></div>   </div>';

          $final_result_details.='<div class="col-sm-12" id="batch_search" '.$hide_2.'> <select name="search_course" id="search_course" class="form-control" >
          <option value="">--Select--</option>';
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
          $acd_year=$academic_year_array[$ref_course_name]['regular'];
          $final_result_details.='<optgroup label="'.$ref_course_name.' | '.$degree_name.$r_section_name.$department_name.' | '.$full_part_time.' | Regular">';
          for($i=1;$i<=$course_duration;$i++)
          {
          $ac_year=convertNYear($i,$ref_course_name);
          if($_POST['search_course']==$c_id.'___'.$acd_year.'___'.$i.'___regular')
          $final_result_details.='<option value="'.$c_id.'___'.$acd_year.'___'.$i.'___regular" selected> '.$ac_year.' - '.$degree_name.$department_name.'</option>';
          else
          $final_result_details.='<option value="'.$c_id.'___'.$acd_year.'___'.$i.'___regular"> '.$ac_year.' - '.$degree_name.$department_name.'</option>';
          }
          $final_result_details.='</optgroup>';
          
          
          if($ref_course_name=='U.G'){
              $acd_year=$academic_year_array[$ref_course_name]['additional'];
              $final_result_details.='<optgroup label="'.$ref_course_name.' | '.$degree_name.$r_section_name.$department_name.' | '.$full_part_time.' | Additional">';
              for($i=1;$i<=$course_duration;$i++)
              {
              $ac_year=convertNYear($i,$ref_course_name);
              if($_POST['search_course']==$c_id.'___'.$acd_year.'___'.$i.'___additional')
              $final_result_details.='<option value="'.$c_id.'___'.$acd_year.'___'.$i.'___additional" selected> '.$ac_year.' - '.$degree_name.$department_name.'</option>';
              else
              $final_result_details.='<option value="'.$c_id.'___'.$acd_year.'___'.$i.'___additional"> '.$ac_year.' - '.$degree_name.$department_name.'</option>';
              }
              $final_result_details.='</optgroup>';  
          }
          }
                    
        
          $final_result_details.='</select></div></div>
             <div class="form-group "><div class="col-xs-12"><button class="btn btn-lg btn-danger pull-right" name="Submit" type="submit" value="Go">Go</button></div>';





          echo $final_result_details;


      ?>
      </div>
      <div class="form-group" id="sResult_pane">

      </div>

      </div>
      </div>
      </section>
    </div>
      <div class="col-sm-9" id="form_details_pane">
  <?PHP 
  if($_SERVER['REQUEST_METHOD']=='POST')
  {


      echo  '<div class="row"><div class="col-sm-12  padding-tb15">
      <section class="panel">
        <div class="row col-sm-12  padding-tb15">
        <div class="form">
           <div class="col-sm-8">
           <p class="text-danger">Search results : '.($total_student_count+0).' found...</p>
           '.($final_student_circular?' <p>
              Circular generated successfully. Press "Print" button for preview or print.
             </p>':"").'
           </div>
            <div class="col-sm-4">
             '.($final_student_circular?'<input name="Submit2" type="button" class="btn btn-info" id="Submit" onclick="callPrintContent(\'idcard_details_span\',\'0\',\'idcard_style_id\')" value="Print" />':"").'
            </div>


        </div>
        </div>
        </section>
        </div></div>';
        if($final_student_circular)
        echo '<div class="col-sm-12" id="idcard_details_span" style="display:none;">'.$final_student_circular.'</div>';

  }   ?>
      </div>
    </form>
    <textarea id="idcard_style_id" style="display:none;"><?PHP $style_txt="<link href='css/circular.css?id=".date('dmyHis')."' rel='stylesheet' type='text/css' />"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span>
   <?PHP   echo $basic_js_details_array['basic']; ?>
   <script type="text/javascript">

   function callSearchOption()
   {
     var sopt=document.getElementsByName('search_by');
     if(sopt[0].checked==true){
       document.getElementById('rollno_search').style.display='block';
       document.getElementById('batch_search').style.display='none';
     }
     else{
       document.getElementById('rollno_search').style.display='none';
       document.getElementById('batch_search').style.display='block';
     }
   }

 <?PHP
  if($id_cards_details) echo "$(document).ready(function() { callPrintContent('idcard_details_span','0','idcard_style_id') });";
 ?>
   </script>
  </body>
</html>
