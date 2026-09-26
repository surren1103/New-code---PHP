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
    $a_year=$_POST['a_year'];
    $search_by=$_POST['search_by'];
    $search_input=$_POST['search_input'];
    $search_category=$_POST['search_category'];
    $front_enable=$_POST['front_enable'];
    $back_enable=$_POST['back_enable'];
    $circular_id=$_POST['circular_id']; 
    $current_date=date('Y-m-d');
    
    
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
        $signature_row.='<td align="'.$talign.'" width="'.$row_width.'">
        '.($attach?'<img src="files/certificate/sign/'.$attach.'" class="asignimg" />':'').'
        <p class="asign">'.$copyto.'</p>
        </td>';

    }
    }
    if($signature_row){
        $signature_row='<table cellpadding="0" cellspacing="0" border="0" width="100%" ><tr>'.$signature_row.'</tr></table>';
    }
	
	  
    if($f_circular_c_format=='format3')
    $container_style='background: url(files/certificate/letterhead_color_circular.jpg);  background-size:  100%; ';
    else if($f_circular_c_format=='format2')
    $container_style='background: url(files/certificate/letterhead_bw_circular_bottom.jpg);  background-size:  100%; ';
    else
    $container_style='background: url(files/certificate/letterhead_bw_circular.jpg);  background-size:  100%; ';
	  
    $department_array=array();
    $designation_array=array();
    $sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
    $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
    while(($row_section=mysqli_fetch_array($result_section))!=false)
    {
    $c_id=$row_section['id'];
    $category_name=$row_section['name'];
    $category_name=stripslashes($category_name);
    $department_array[$c_id]=$category_name;
    }
    $sql_section='SELECT * FROM  staff_desg_master WHERE  del=1 ORDER BY d_order ASC';
    $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
    while(($row_section=mysqli_fetch_array($result_section))!=false)
    {
    $c_id=$row_section['id'];
    $category_name=$row_section['name'];
    $category_name=stripslashes($category_name);
    $designation_array[$c_id]=$category_name;
    }
    $student_subject_details='';
    $result_found_count=0;
    $sql_sub='';
    if($search_by=='roll_no')
    {
    $search_input_temp=explode(',',$search_input);
    for($i=0;$i<sizeof($search_input_temp);$i++)
    {
    $search_input_temp[$i]=trim($search_input_temp[$i]);
    if($search_input_temp[$i]!='')
    {
    $search_input_list.= ' staff_id="'.$search_input_temp[$i].'" OR';
    }
    }
    if($search_input_list)
    {
    $search_input_list=substr($search_input_list,0,-2);
    $search_input_list=" AND ( $search_input_list ) ";
    }
    $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) $search_input_list ORDER BY staff_id";
    }
    else if($search_by=='category' && $search_category)
    {
    $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND job_category='$search_category' AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) ORDER BY staff_id";
    }

    if($sql_sub)
    {
    $final_student_circular='';
    $total_student_count=0;
    $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
    $counter=0;
    $t_count=mysqli_num_rows($result_sub);
    while(($row_section=mysqli_fetch_array($result_sub))!=false)
    {
        $total_student_count++;
        $s_id=$row_section['id'];
        $staff_id=$row_section['staff_id'];
        $name_title=$row_section['staff_title'];
        $staff_name=$row_section['staff_name'];
        $staff_initial=$row_section['staff_initial'];
        $staff_bg=$row_section['staff_bg'];
        $staff_dob=$row_section['staff_dob'];
        $mobile=$row_section['mobile_1'];
        $email_id=$row_section['email_id'];
        $father_name=$row_section['father_name'];
        $district=$row_section['district'];
        $pincode=$row_section['pincode'];
        $post=$row_section['post'];
        $state=$row_section['state'];
        $street=$row_section['street'];
        $taluk=$row_section['taluk'];
        $door_no=$row_section['door_no'];
        $staff_gender=$row_section['staff_gender'];
        
        $addr['door_no']=$door_no;
		$addr['street']=$street;
		$addr['post']=$post;
		$addr['taluk']=$taluk;
		$addr['district']=$district;
		$addr['state']=$state;
		$addr['pincode']=$pincode;
		$addr['mobile']=$mobile;
        



    $staff_name=stripslashes($staff_name);
    $staff_initial=stripslashes($staff_initial);

    $door_no=trim(stripslashes($door_no));
    $street=trim(stripslashes($street));
    $post=trim(stripslashes($post));
    $taluk=trim(stripslashes($taluk));
    $district=trim(stripslashes($district));
    $state=trim(stripslashes($state));
    $pincode=trim(stripslashes($pincode));
    
    if($name_title)$name_title.='. ';
    $staff_name=trim(addslashes($name_title.' '.strtoupper(strtolower($staff_name.' '.$staff_initial)))); 
    $father_name=trim(addslashes(strtoupper(strtolower($father_name))));
	if(strtolower($staff_gender)=='female')
	{
	$fr_so_do='D/o. ';
	$fr_his_her='her';
	$fr_he_she='she'; 
	}
	else if(strtolower($staff_gender)=='male')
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
    $addr['staff_name']=$staff_name;
    $addr['father_name']=$staff_name; 
    $addr['so_do']=$fr_so_do;
    $addr['his_her']=$fr_his_her;
    $addr['he_she']=$fr_he_she;
		 
    $department='';
    $designation='';
    $sql_search="SELECT * FROM staff_designation_tb WHERE del=1 AND staff_id='$s_id'  ORDER BY id DESC";
    $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
    if(mysqli_num_rows($result_search)>0)
    {
    $row_search=mysqli_fetch_array($result_search);
    $e_department=$row_search['department'];
    $e_designation=$row_search['designation'];

    $designation=$designation_array[$e_designation];
    $department=$department_array[$e_department]; 
    }
    
    $addr['designation']=$designation;
    $addr['department']=$department;
 	$student_address=formatAddress($addr);
 	
 			$dear_str='';
		if($f_circular_dear_include=='student_name')
			$dear_str='<p><strong> Dear '.$staff_name.',</strong></p>';
		else if($f_circular_dear_include=='father_name')
			$dear_str='<p><strong> Dear '.$staff_name.',</strong></p>';
			
		$f_replace=array( 
		"_insert_student_staff_name_" => $staff_name, 
		"_insert_parent_name_" => $staff_name, 
		"_insert_parent_relation_" => $fr_so_do, 
		"_insert_he_she_tc_" => ucwords($fr_he_she), 
		"_insert_his_her_tc_" => ucwords($fr_his_her), 
		"_insert_he_she_" => $fr_he_she, 
		"_insert_his_her_" => $fr_his_her, 
		"_insert_register_no_" => "", 
		"_insert_course_name_" => 	"", 
		"_insert_current_year_" => "", 
		"_insert_staff_id_" => $staff_id, 
		"_insert_staff_designation_" => $designation, 
		"_insert_staff_department_" => $department
		);
		foreach($f_replace as $find_str => $replace_str)
		{
		   $f_circular_description=str_replace($find_str,$replace_str,$f_circular_description);
		}
		
		
		$final_student_circular.='<div class="container" style="'.$container_style.'">
<div class="pheader">
<div class="title_div">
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
<div style=" margin-top:50px;">
<p class="student_address"><strong>To</strong><br>'.$student_address.'</p></div></td>
</tr>
</tbody></table></td>
</tr><tr>
<td colspan="2" style="padding-left:23px;" valign="top" align="left">
<p class="footer_message"> Knowledge coming from experience is more important than knowledge coming from education alone. - "AMMA"</p></td>
</tr>
</tbody>
</table>
</div></div>
  ';
	

 
 

    			$counter++;
      }


    }
	}

        $bs_post_data = print_r($_REQUEST, true);
        $bs_post_data =addslashes($bs_post_data);
        ///////////////Update Log////////////////
        $log_object=array($url_ref,'Generate','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
        insert_log($log_object);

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



function formatAddress($addr)
{ 
     $door_no=$addr['door_no'];
     $street=$addr['street'];
     $post=$addr['post'];
     $taluk=$addr['taluk'];
     $district=$addr['district'];
     $state=$addr['state'];
     $pincode=$addr['pincode']; 
     $designation=$addr['designation']; 
     $u_father_mobile_1=$addr['mobile']; 
     $staff_name=$addr['staff_name'];  
     $so_do=$addr['so_do']; 
 
  
     if($designation)  
     $designation=$designation.",<br>"; 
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

   
 
	$address_details='<strong>'.$staff_name.'</strong><br>'.$designation.$caddress.$u_father_mobile_1;

return $address_details;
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
	<?PHP   echo $basic_style_details_array['basic']; ?>
<link href='css/staff_id_card.css?v=1' rel='stylesheet' type='text/css' media="print" /> 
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
        if($search_by_ref=='category')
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
			$sql='SELECT * FROM  circular_tb WHERE del=1 AND (a_for!="student") AND c_status=1 AND to_date >=DATE(NOW()) ORDER BY c_date DESC  ';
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
           Staff ID</label>
        <label>  <input name="search_by" type="radio" value="category" <?PHP echo $c2 ?> onclick="callSearchOption()"/>
            Category </label>
      </div>
      </div>
      <div class="form-group ">
      <?PHP
      $hide_1=$hide_2=' style="display:none;" ';
      if($search_by_ref=='category')
      $hide_2='';
      else
      $hide_1='';

          $final_result_details='<div  id="rollno_search" '.$hide_1.'> <div class="col-xs-12"><input name="search_input" type="text" class="form-control" id="search_input" placeholder="staff ID seperated by ," value="'.$_POST['search_input'].'"/></div>   </div>';

          $final_result_details.='<div class="col-sm-12" id="batch_search" '.$hide_2.'> <select name="search_category" id="search_category" class="form-control" >
          <option value="">--Select--</option>';
          $sql_c_academic='SELECT * FROM  edu_setup_tb WHERE category="Category"  AND del!=0 ORDER BY category_order ASC';
          $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
          while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
          {
$s_id=$row_c_academic['id'];    
                                                                  $category_name=$row_c_academic['category_name'];	
         
          if(($s_id==$_POST['search_category']))
          $final_result_details.='<option value="'.$s_id.'"  selected>'.$category_name.'</option>';
          else
          $final_result_details.='<option value="'.$s_id.'"  >'.$category_name.'</option>';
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
    <textarea id="idcard_style_id" style="display:none;"><?PHP $style_txt="<link href='css/circular.css?v=1' rel='stylesheet' type='text/css' />"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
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
