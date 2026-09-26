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
    $current_date=date('Y-m-d');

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
     $row_found_count=1;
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
    
    include_once("files/certificate/barcode1.inc.php");
    $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
    $counter=0;
    $t_count=mysqli_num_rows($result_sub);
    while(($row_section=mysqli_fetch_array($result_sub))!=false)
      {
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
          $c_district=$row_section['c_district'];
          $c_pincode=$row_section['c_pincode'];
          $c_post=$row_section['c_post'];
          $c_state=$row_section['c_state'];
          $c_street=$row_section['c_street'];
          $c_taluk=$row_section['c_taluk'];
          $c_door_no=$row_section['c_door_no'];



    $staff_name=stripslashes($staff_name);
    $staff_initial=stripslashes($staff_initial);

    $door_no=trim(stripslashes($door_no));
    $street=trim(stripslashes($street));
    $post=trim(stripslashes($post));
    $taluk=trim(stripslashes($taluk));
    $district=trim(stripslashes($district));
    $state=trim(stripslashes($state));
    $pincode=trim(stripslashes($pincode));
    
    $c_door_no=trim(stripslashes($c_door_no));
    $c_street=trim(stripslashes($c_street));
    $c_post=trim(stripslashes($c_post));
    $c_taluk=trim(stripslashes($c_taluk));
    $c_district=trim(stripslashes($c_district));
    $c_state=trim(stripslashes($c_state));
    $c_pincode=trim(stripslashes($c_pincode));    


    if(trim(strtolower($name_title))=='dr' || substr(trim(strtolower($name_title)),0,4)=='prof')
    $name_title='<span class="n_title">'.$name_title.'. </span>';
    else
    $name_title='';
    if(trim($staff_initial)!='')	$staff_initial='. '.trim($staff_initial);
    $staff_name=trim($staff_name.$staff_initial);

    $department='';
    $designation='';
    $sql_search="SELECT * FROM staff_designation_tb WHERE del=1 AND staff_id='$s_id'  AND is_academic=1 ORDER BY id DESC";
    $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
    if(mysqli_num_rows($result_search)>0)
    {
    $row_search=mysqli_fetch_array($result_search);
    $e_department=$row_search['department'];
    $e_designation=$row_search['designation'];

    $designation=$designation_array[$e_designation];
    $department=$department_array[$e_department];

    //if($designation)
    //$designation='<h4 class="emp_id">'.$designation.'</h4>';
    if($department)
    $department='<h4 class="emp_dept">'.$department.'</h4>';
    }


    $s_photo_link='';
    $s_photo_link1='';
    $file_name='';
    $file_name1="files/staff_idcard/".strtoupper(strtolower($staff_id)).".png";
    $file_name2="files/staff_idcard/".strtoupper(strtolower($staff_id)).".JPG";
    if(file_exists($file_name1))
    $file_name=$file_name1;
    else if(file_exists($file_name2))
    $file_name=$file_name2;

    if(file_exists($file_name) && $designation)
    {



      $address_details='';

      if($door_no) 
      $address_details=$door_no.' ';
   
      if($street)
      {
      if(substr($street,-1)==',')
      $address_details.=$street.' ';
      else
      $address_details.=$street.', ';
      }
      if($post)
      {
      if(substr($post,-1)==',')
      $address_details.=$post.' ';
      else
      $address_details.=$post.', ';
      }
      if($taluk)
      {
      if(substr($taluk,-1)==',')
      $address_details.=$taluk.' ';
      else
      $address_details.=$taluk.', ';
      }
      if($district)
      {
      if(substr($district,-1)==',')
      $address_details.='<br>'.substr($district,0,-1).' Dist., ';
      else
      $address_details.='<br>'.$district.' Dist., ';
      }
      $address_details=trim($address_details);
      if(substr(trim($address_details),-1)==',')
      {
      $address_details=substr($address_details,0,-1);
      }
      if($pincode!='' && $address_details!='')
      {
      $address_details.=' - '.$pincode;
      }
      
      $c_address_details='';

      if($c_door_no) 
      $c_address_details=$c_door_no.' ';
   
      if($c_street)
      {
      if(substr($c_street,-1)==',')
      $c_address_details.=$c_street.' ';
      else
      $c_address_details.=$c_street.', ';
      }
      if($c_post)
      {
      if(substr($c_post,-1)==',')
      $c_address_details.=$c_post.' ';
      else
      $c_address_details.=$c_post.', ';
      }
      if($c_taluk)
      {
      if(substr($c_taluk,-1)==',')
      $c_address_details.=$c_taluk.' ';
      else
      $c_address_details.=$c_taluk.', ';
      }
      if($c_district)
      {
      if(substr($c_district,-1)==',')
      $c_address_details.='<br>'.substr($c_district,0,-1).' Dist., ';
      else
      $c_address_details.='<br>'.$c_district.' Dist., ';
      }
      $c_address_details=trim($c_address_details);
      if(substr(trim($c_address_details),-1)==',')
      {
      $c_address_details=substr($c_address_details,0,-1);
      }
      if($c_pincode!='' && $c_address_details!='')
      {
      $c_address_details.=' - '.$c_pincode;
      }


    $staff_dob_details='';
    if($staff_dob!='0000-00-00')
    $staff_dob_details='<h5 class="address_content"><strong>DOB:</strong> '.date('d-m-Y',strtotime($staff_dob)).'</h5>';

    if($mobile)
    $staff_mobile_details='<h5 class="address_content"><strong>Mobile:</strong> '.$mobile.'</h5>';
    $staff_address_details='';

    if($address_details!='')
    $address_details='<h5 class="address_content"><strong>Permananent Address:</strong><br />
              '.$address_details.'.</h5>';
    if($c_address_details!='')
    $c_address_details='<h5 class="address_content"><strong>Communication Address:</strong><br />
              '.$c_address_details.'.</h5>';
    $sql_section_bg='SELECT * FROM  master_setup WHERE category="BloodGroup"  AND del!=0 AND id="'.$staff_bg.'" ';
    $result_section_bg=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_bg);
    $row_section_bg=mysqli_fetch_array($result_section_bg);
    $staff_bg=$row_section_bg['category_name'];
    if($staff_bg)
    $staff_bg_details='<h5 class="address_content"><strong>Blood Group:</strong> '.$staff_bg.'</h5>';




    $b_data=$staff_id;
    $bar= new BARCODE();
    if($bar==false)
    {
    die($bar->error());
    }
    $barnumber='APDS'.$b_data;  // Data
    $encode='CODE128';
    $bar->setSymblogy($encode);
    $bar->setHeight(25);  // Height
    $bar->setScale(3);    // Scale
    $bar->setHexColor('#230000','#FFFFFF');  // Font Color && Bg Color
    $return = $bar->genBarCode($barnumber,'png',$b_data); //file_type, File Name
    $barcode_image="<img src='files/certificate/images/$b_data.png' class='barcode' />";
    $accre_image="<img src='files/certificate/accre_logo.png' width=300 height=90 />";


    $s_photo_link =  "<img src='".$file_name."'  width='420'/>";
    $s_photo_link1 =  "<img src='".$file_name."'  width='355' />";
    $staff_name=ucwords(strtolower($staff_name));
    $s_name_length=strlen($staff_name);
    if($s_name_length<14)
    $staff_name_final="<span style='font-size:43px'>".ucwords(strtolower($staff_name))."</span>";
    else if($s_name_length<20)
    $staff_name_final="<span style='font-size:40px'>".ucwords(strtolower($staff_name))."</span>";
    else if($s_name_length<24)
    $staff_name_final="<span style='font-size:35px'>".ucwords(strtolower($staff_name))."</span>";
    else
    $staff_name_final="<span style='font-size:30px'>".ucwords(strtolower($staff_name))."</span>";
    if($qualification)
    $staff_name_final.='<span style="font-size:25px;">, '.$qualification.'</span>';

    if(strstr(strtolower($designation),'principal')==true || strstr(strtolower($designation),'principal & hod')==true){
    $front_bg='files/certificate/principal_idcard_front.jpg';
    }
    else{
    $front_bg='files/certificate/staff_idcard_front.jpg';
    $a_principal_signature_image='<img src="files/certificate/apdch_principal_sign_new.png" width="150"/>';}
    $back_bg='files/certificate/staff_idcard_back.jpg';
    $front_line='files/certificate/staff_front_line.png';
    $back_line='files/certificate/staff_back_line.png';
 



    if($front_enable==1)
    {
    //<h4 class="valid">Valid upto May '.$validity.'</h4>

    $id_cards_details.='
    <div id="idcard">
    <div id="id_container"><img src="'.$front_bg.'" height="1063" width="685" /><div id="name">
      <h2 class="id_student_name">'.$name_title.$staff_name_final.'</h2> 
      <h4 class="emp_id">'.$staff_id.($designation?' | '.$designation:'').'</h4> '.$department.'
    </div>
    <div id="sign2"><table width="100%" height="100%" border="0" cellspacing="0" cellpadding="0"> <tr><td valign="bottom">'.$a_principal_signature_image.'</td> </tr></table></div>
    <div id="barcode">
      <table width="140%" height="100%" border="0" cellspacing="0" cellpadding="0">
        <tr>
          <th scope="col">'.$barcode_image.'</th>
          
          <th class="trust_name">A unit of Adhiparsakthi </br>Charitable, Medical,</br> Educational & Cultural</br>Trust</th>
        </tr>
      </table>
    </div>
        
    <div id="line_layer"><img src="'.$front_line.'" ></div>
    <div id="photo_div">'.$s_photo_link.'</div>
    <div id="if_bottom_con">
      <table width="110%" height="100%" border="0" cellspacing="0" cellpadding="0">
        <tr>
          <th id="accred_image">'.$accre_image.'</th>
          
          <th class="trust_name">Melmaruvathur - 603 319, Chengalpattu Dist.</br>T:+91-44-2752 8082/83 | www.apdch.edu.in</br>E: info@apdch.edu.in</th>
        </tr>
      </table>
    </div>
    </div></div>';
//<div id="if_bottom_con">Melmaruvathur - 603 319, Chengalpattu Dist.</br>T:+91-44-2752 8082/83 | www.apdch.edu.in</br>E: info@apdch.edu.in</div>
    }
    if($back_enable==1)
    {


      $id_cards_details.='
      <div id="idcard">
      <div id="id_container"><img src="'.$back_bg.'"  height="1063" width="685" style="position:absolute;" /><div id="back_content">
        <table width="100%" height="100%" border="0" cellpadding="0" cellspacing="0">
          <tr>
            <td valign="top">'.$staff_dob_details.$staff_bg_details.$staff_mobile_details.$address_details.$c_address_details.'</td>
          </tr>
        </table>
      </div>
      <div id="if_bottom_content">
<p class="if_found">if found, please return this card to</p>
<p class="addr_title">
ADmin Office, <br>
Adhiparasakthi Dental College & Hospital</p>
<p class="addr_text">
Melmaruvathur, Tamilnadu - 603 319</p>
      </div>
      <div id="bphoto_div">'.$s_photo_link1.'</div>
      <div id="bline_layer"><img src="'.$back_line.'" ></div>
      </div></div>';

    }
          if($front_enable==1 && $back_enable==1){
              if($row_found_count % 4 == 0){
                $id_cards_details.='<div style="page-break-before:always">&nbsp;</div> ';
               }  
            }else{
               if($row_found_count % 9 == 0){
                $id_cards_details.='<div style="page-break-before:always">&nbsp;</div> ';
               } 
            }
    $result_found_count++;
    $row_found_count++;

    }

    			$counter++;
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

 		   if($_SERVER['REQUEST_METHOD']=='POST')
 		   {
 		   if($_POST['front_enable']==1)
 		   $check_11='checked="checked"';
 		   else
 		   $check_11='';
 		   if($_POST['back_enable']==1)
 		   $check_12='checked="checked"';
 		   else
 		   $check_12='';
 		   }
 		   else
 		   {
 		   $check_11='checked="checked"';
 		   $check_12='checked="checked"';
 		   }
      ?>
      <section class="panel">
      <header class="panel-heading">
      Filter
      </header>
      <div class="col-sm-12">
      <div class="form">
        <div class="form-group ">
        <label  class="control-label col-sm-12">
        Option
        </label>
        <div class="col-sm-12">
          <label>    <input name="front_enable" type="checkbox" value="1" <?PHP echo $check_11 ?> />
             Front</label>
          <label>  <input name="back_enable" type="checkbox" value="1" <?PHP echo $check_12 ?> />
              Back </label>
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
           <p class="text-danger">Search results : '.($result_found_count+0).' found...</p>
           '.($id_cards_details?' <p>
             Idcard generated successfully. Press "Print" button for preview or print.
             </p>':"").'
           </div>
            <div class="col-sm-4">
             '.($id_cards_details?'<input name="Submit2" type="button" class="btn btn-info" id="Submit" onclick="callPrintContent(\'idcard_details_span\',\'0\',\'idcard_style_id\')" value="Print" />':"").'
            </div>
        </div>
        </div>
        </section>
        </div></div>';
        if($id_cards_details)
        echo '<div class="col-sm-12" id="idcard_details_span" style="display:none;">'.$id_cards_details.'</div>';

  }   ?>
      </div>
    </form>
    <textarea id="idcard_style_id" style="display:none;"><?PHP $style_txt="<link href='css/staff_id_card.css?v=1' rel='stylesheet' type='text/css' />"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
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
