<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
include('files/qr/qrlib.php');
if($_SERVER['REQUEST_METHOD']=='POST')
{
  if($_POST['Submit']=='Go')
  {
    $search_by=$_POST['search_by'];
    $search_input=$_POST['search_input'];
    $search_course=$_POST['search_course'];
    $front_enable=$_POST['front_enable'];
    $back_enable=$_POST['back_enable'];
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
    $search_input_list.= ' alumni_regno ="'.$search_input_temp[$i].'" OR';
    }
    }
    if($search_input_list)
    {
    $search_input_list=substr($search_input_list,0,-2);
    $search_input_list=" AND ( $search_input_list ) ";
    }
    $sql_sub="SELECT * FROM alumni_tb WHERE del=1   $search_input_list ORDER BY alumni_regno";
    }
    else if($search_by=='batch')
    {
    $search_input_temp=explode('___',$search_course);
    $search_course=$search_input_temp[0];
    $s_admission_year=$search_input_temp[1];
    $sql_sub="SELECT * FROM alumni_tb WHERE del=1  AND alumni_dept='$search_course' AND alumni_yop='$s_admission_year' ORDER BY alumni_regno";
    }

    if($sql_sub)
    {
    $a_principal_signature_image='<img src="files/certificate/apdch_issuing_authority_sign.png" width="100" />';
    include_once("files/certificate/barcode1.inc.php");
    $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
    $counter=1;
    $t_count=mysqli_num_rows($result_sub);
    while(($row_section=mysqli_fetch_array($result_sub))!=false)
    {
          $s_id=$row_section['id'];
    // 			$admission_no=$row_section['admission_no'];
    // 			$academic_year=$row_section['academic_year'];
    // 			$register_no=$row_section['register_no'];
    // 			$uregister_no=$row_section['uregister_no'];
    // 			$student_name=$row_section['student_name'];
    // 			$student_initial=$row_section['student_initial'];
    // 			$course_id=$row_section['course_id'];
    //       $staff_bg=$row_section['student_bg'];
    //       $staff_dob=$row_section['student_dob'];
    //       $mobile_1=$row_section['father_mobile_1'];
    //       $district=$row_section['district'];
    //       $pincode=$row_section['pincode'];
    //       $post=$row_section['post'];
    //       $state=$row_section['state'];
    //       $street=$row_section['street'];
    //       $taluk=$row_section['taluk'];
    //       $door_no=$row_section['door_no'];
    //       $mobile_no=$row_section['mobile_no'];
    
    $register_no=$row_section['alumni_regno'];
    $student_name=$row_section['alumni_name'];
    $mobile_no=$row_section['alumni_mobile'];
    $address=$row_section['alumni_address'];
    $staff_dob=$row_section['alumni_dob'];
    $course_id=$row_section['alumni_dept'];
    $academic_year=$row_section['alumni_yop'];
    
    $address=trim(stripslashes($address));
    $a_image=$row_section['alumni_file'];

          $student_name=stripslashes($student_name);
          $student_name1=$student_name;
        //   $student_initial=stripslashes($student_initial);
        //   if(trim($student_initial)!='')	$student_initial='. '.trim($student_initial);
        //   $student_name=trim($student_name.$student_initial);

        //   $door_no=trim(stripslashes($door_no));
        //   $street=trim(stripslashes($street));
        //   $post=trim(stripslashes($post));
        //   $taluk=trim(stripslashes($taluk));
        //   $district=trim(stripslashes($district));
        //   $state=trim(stripslashes($state));
        //   $pincode=trim(stripslashes($pincode));


        $a_file =str_replace("%20"," ",$a_image);
          
          if(trim($mobile_no)=='-')
          $mobile_no='';

          $s_photo_link='';
          $s_photo_link1='';
          $file_name='';
          $file_name3="alumni/alumni_photos/".$a_file;
          $file_name1="files/student_idcard/".strtoupper(strtolower($register_no)).".png";
          $file_name2="files/student_idcard/".strtoupper(strtolower($register_no)).".jpg";
          if(file_exists($file_name3) && $a_file)
          $file_name=$file_name3;
          else if(file_exists($file_name1))
          $file_name=$file_name1;
          else if(file_exists($file_name2))
          $file_name=$file_name2;
          if(file_exists($file_name))
          {
              $address_details='';
              
              if($address)
              {
                $address_details= $address; 
              }
              
              
              $staff_dob_details='';
              if($staff_dob!='0000-00-00')
              $staff_dob_details= date('d-m-Y',strtotime($staff_dob));

              $staff_mobile_details='';
              if($mobile_no)
              $staff_mobile_details= $mobile_no;
            //   if($mobile_1 && $mobile_no!=$mobile_1)
            //   $staff_mobile_details.='<h5 class="address_content"><strong>Father\'s Mobile:</strong> '.$mobile_1.'</h5>';


            //   $staff_address_details='';
            //   if($address_details!='')
            //   $address_details='<h5 class="address_content"><strong>Address:</strong><br />
            //   '.$address_details.'.</h5>';

            //   $sql_section_bg='SELECT * FROM  master_setup WHERE category="BloodGroup"  AND del!=0 AND id="'.$staff_bg.'" ';
            //   $result_section_bg=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_bg);
            //   $row_section_bg=mysqli_fetch_array($result_section_bg);
            //   $staff_bg=$row_section_bg['category_name'];
            //   $staff_bg_details='';
            //   if($staff_bg)
            //   $staff_bg_details='<h5 class="address_content"><strong>Blood Group:</strong> '.$staff_bg.'</h5>';


              $sql_section='SELECT id, course_name, degree_name, department_name, course_duration, full_part_time, total_semester, semester_per_year, course_duration, course_department FROM basic_setup_course_tb WHERE id="'.$course_id.'"   AND del=1';
              $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
              $row_section=mysqli_fetch_array($result_section);
              $c_id=$row_section['id'];
              $course_name=$row_section['course_name'];
              $degree_name=$row_section['degree_name'];
              $department_name=$row_section['department_name'];
              $course_duration=$row_section['course_duration'];
              $full_part_time=$row_section['full_part_time'];
              $total_semester=$row_section['total_semester'];
              $semester_per_year=$row_section['semester_per_year'];
              $course_duration=$row_section['course_duration'];
              $course_department=$row_section['course_department'];

              $course_name=stripslashes($course_name);
              $degree_name=stripslashes($degree_name);
              $department_name=stripslashes($department_name);
              $course_duration=stripslashes($course_duration);
              $full_part_time=stripslashes($full_part_time);
              $total_semester=stripslashes($total_semester);
              if($department_name)
              $department_name=' - ' .$department_name;
              $degree_name=$degree_name;//.''.$department_name;
              $name_title='';
              if($course_name=='P.G')
              { 
              $degree_name.="<span style='font-size:21px;'>".$department_name."</span>";
              $name_title="<span style='font-size: 30px; text-transform: none;'>Dr. </span>";
              }
              $academic_year_temp=explode('-',$academic_year);
              $validity=$academic_year_temp[0]+$course_duration;

              $b_data='APS'.$register_no;
              $bar= new BARCODE();
              if($bar==false)
              {
              die($bar->error());
              }
              $barnumber=$b_data;  // Data
              $encode='CODE128';
              $bar->setSymblogy($encode);
              $bar->setHeight(25);  // Height
              $bar->setScale(3);    // Scale
              $bar->setHexColor('#230000','#FFFFFF');  // Font Color && Bg Color
              $return = $bar->genBarCode($barnumber,'png',$b_data); //file_type, File Name
              $barcode_image="<img src='files/certificate/images/$b_data.png' class='barcode' />";
    $accre_image="<img src='files/certificate/accre_logo.png' width=300 height=90 />";
              $s_photo_link =  "<img src='".$file_name."'  width='100%' height='100%' style='position: absolute;bottom: -10%;' />";
              $s_photo_link1 =  "<img src='".$file_name."'  width='355'/>";


              $student_name=ucwords(strtolower($student_name));
              $s_name_length=strlen($student_name);
              if($s_name_length<14)
              $student_name_final="<span style='font-size:43px'>".ucwords(strtolower($student_name))."</span>";
              else if($s_name_length<20)
              $student_name_final="<span style='font-size:40px'>".ucwords(strtolower($student_name))."</span>";
              else if($s_name_length<24)
              $student_name_final="<span style='font-size:35px'>".ucwords(strtolower($student_name))."</span>";
              else
              $student_name_final="<span style='font-size:30px'>".ucwords(strtolower($student_name))."</span>";

              if($course_name=='U.G')
              {
            //   $front_bg='files/certificate/ug_idcard_front.jpg';
            $front_bg='files/certificate/AASSET_idcard_front_bg.jpg';
            //   $back_bg='files/certificate/idcard_back.jpg';
            $back_bg='files/certificate/AASSET_id_card_back_bg.jpg';
              $front_line='files/certificate/idcard_front_line.png';
              $back_line='files/certificate/idcard_back_line.png';
              }
              else
              {
            //   $front_bg='files/certificate/pg_idcard_front.jpg';
            $front_bg='files/certificate/AASSET_idcard_front_bg.jpg';
            //   $back_bg='files/certificate/idcard_back_pg.jpg';
            $back_bg='files/certificate/AASSET_id_card_back_bg.jpg';
              $front_line='files/certificate/idcard_front_line.png';
              $back_line='files/certificate/idcard_back_line.png';
              }

              if($front_enable==1)
              {

                $id_cards_details.='
                <div id="idcard">
                <div id="id_container"><img src="'.$front_bg.'" height="685" width="1063" />
                <div id="line_layer" style="display:none"><img src="'.$front_line.'" ></div>
                <div id="photo_div">'.$s_photo_link.'</div>
                <div id="name">
                  <h2 class="id_student_name">NAME: '.$name_title.$student_name_final.'</h2>
                  <h4 class="emp_id">Membership No: '.$register_no.'</h4>
                  
                  <h4 class="emp_id">Year: '.substr($academic_year,0,5).substr($academic_year,-4).'</h4>
                  <h4 class="emp_id">Degree: '.($degree_name?$degree_name:'').'</h4>
                  <h4 class="emp_id">Date of Birth: '.$staff_dob_details.' </h4>
                  <h4 class="emp_id">Mobile: '.$staff_mobile_details.'</h4>
                </div>
    <div id="sign2" style="display:none;"><table width="100%" height="100%" border="0" cellspacing="0" cellpadding="0"> <tr><td valign="bottom">'.$a_principal_signature_image.'</td> </tr></table></div>
    <div id="barcode" style="display:none">
      <table width="140%" height="100%" border="0" cellspacing="0" cellpadding="0">
        <tr>
          <th scope="col">'.$barcode_image.'</th>
          
          <th class="trust_name">A unit of Adhiparsakthi </br>Charitable, Medical,</br> Educational & Cultural</br>Trust</th>
        </tr>
      </table>
    </div>
        
    
    <div id="if_bottom_con" style="display:none">
      <table width="110%" height="100%" border="0" cellspacing="0" cellpadding="0">
        <tr>
          <th id="accred_image">'.$accre_image.'</th>
          
          <th class="trust_name">Melmaruvathur - 603 319, Chengalpattu Dist.</br>T:+91-44-2752 8082/83 | www.apdch.edu.in</br>E: info@apdch.edu.in</th>
        </tr>
      </table>
    </div>
    </div></div>';

              }
              if($back_enable==1)
              {
                  
                  $qrcode_image='';
                   
                    $QRcode_data="Membership.No.: $register_no \n Name: $student_name1 \n Year: ".substr($academic_year,0,5).substr($academic_year,-4)." ";
                    $filename = 'files/qr/alumni_qr_img/'.$register_no.'.png';
                    QRcode::png($QRcode_data, $filename, "M", "10", 2);
                    $qrcode_image="<img src='$filename' width='320px' height='310px' >";
                    
                  

                $id_cards_details.='
                <div id="idcard">
                <div id="id_container"><img src="'.$back_bg.'"  height="685" width="1063" style="position:absolute;" /><div id="back_content" style="display:none">
                  <table width="100%" height="100%" border="0" cellpadding="0" cellspacing="0">
                    <tr>
                      <td valign="top">'.$staff_dob_details.$staff_bg_details.$staff_mobile_details.$address_details.'</td>
                    </tr>
                  </table>
                </div>
                
                <div style="float: right;padding-right: 30px;padding-top: 57px;position: absolute;top: 133px;left: 555px;">  '.$qrcode_image.' </div>
                
                <div id="if_bottom_content" style="display:none">
          <p class="if_found">if found, please return this card to</p>
          <p class="addr_title">
          ADmin Office, <br>
          Adhiparasakthi Dental College & Hospital</p>
          <p class="addr_text">
          Melmaruvathur, Tamilnadu - 603 319</p>
                </div>
                <div id="bphoto_div" style="display:none">'.$s_photo_link1.'</div>
                <div id="bline_layer" style="display:none"><img src="'.$back_line.'" ></div>
                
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
  <link href='css/alumni_id_card.css?id=<?PHP echo date('dmyHis') ?>' rel='stylesheet' media="print" type='text/css' />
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
           Register No</label>
        <label>  <input name="search_by" type="radio" value="batch" <?PHP echo $c2 ?> onclick="callSearchOption()"/>
            Batch </label>
      </div>
      </div>
      <div class="form-group ">
      <?PHP
      $hide_1=$hide_2=' style="display:none;" ';
      if($search_by_ref=='batch')
      $hide_2='';
      else
      $hide_1='';

          $final_result_details='<div  id="rollno_search" '.$hide_1.'> <div class="col-xs-12"><input name="search_input" type="text" class="form-control" id="search_input" placeholder="Register No. seperated by ," value="'.$_POST['search_input'].'"/></div>   </div>';

          $final_result_details.='<div class="col-sm-12" id="batch_search" '.$hide_2.'> <select name="search_course" id="search_course" class="form-control" >
          <option value="">--Select--</option>';
          $sql_section='SELECT A.id,A.course_name,A.full_part_time,A.degree_name,A.degree_short_name,A.department_name,A.department_short_name,A.year_of_start,A.course_duration FROM basic_setup_course_tb AS A INNER JOIN alumni_tb AS B ON B.alumni_dept=A.id WHERE  A.del=1 AND B.del=1  GROUP BY A.id   ORDER BY A.c_order ASC';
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
          $a_year_temp1=explode('-',$academic_year_array[$ref_course_name]);
          $a_year_1=$a_year_temp1[0];
          $final_result_details.='<optgroup label="'.$ref_course_name.' | '.$degree_name.$r_section_name.$department_name.' | '.$full_part_time.'">';
          for($i=$a_year_1;$i>=$year_of_start;$i--)
          {
          $ac_year=$i.'-'.($i+1);
          if($_POST['search_course']==$c_id.'___'.$ac_year)
          $final_result_details.='<option value="'.$c_id.'___'.$ac_year.'" selected>'.$degree_name.$department_name.' |  '.$ac_year.' </option>';
          else
          $final_result_details.='<option value="'.$c_id.'___'.$ac_year.'">'.$degree_name.$department_name.' |  '.$ac_year.' </option>';
          }
          $final_result_details.='</optgroup>';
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
    <textarea id="idcard_style_id" style="display:none;"><?PHP $style_txt="<link href='css/alumni_id_card.css?id=".date('dmyHis')."' rel='stylesheet' type='text/css' />"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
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
