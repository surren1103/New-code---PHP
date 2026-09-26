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
          $e_m_exam_id=$_POST['m_exam_id'];
          $e_m_course_id=$_POST['m_course_id'];
          $e_m_ayear=$_POST['m_ayear'];
          $e_m_cyear=$_POST['m_cyear'];
          $e_m_atype=$_POST['m_atype'];
          $e_m_sub_id=$_POST['m_sub_id'];
        $e_m_exam_date=$_POST['m_exam_date'];
          $e_m_exam_id=addslashes($e_m_exam_id);
          $e_m_course_id=addslashes($e_m_course_id);
          $e_m_ayear=addslashes($e_m_ayear);
          $e_m_cyear=addslashes($e_m_cyear);
          $e_m_atype=addslashes($e_m_atype);
          $e_m_sub_id=addslashes($e_m_sub_id);
          $e_m_exam_date=addslashes($e_m_exam_date);
          $estr="$e_m_exam_id : $e_m_course_id : $e_m_ayear : $e_m_cyear : $e_m_atype : $e_m_sub_id";
          if($e_m_exam_id && $e_m_course_id && $e_m_ayear && $e_m_cyear && $e_m_atype && $e_m_sub_id && $e_m_exam_date)
          {


               mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE cia_att_examiners_tb SET
          	del= "0",
          	updated_dt= "'.$a_user_dt.'",
          	updated_ip= "'.$a_user_ip.'",
          	updated_by= "'.$a_username.'"
          	where del = "1" AND exam_name="'.$e_m_exam_id.'" AND course_id="'.$e_m_course_id.'" AND academic_year="'.$e_m_ayear.'" AND current_year="'.$e_m_cyear.'" AND academic_type="'.$e_m_atype.'" AND subject_id="'.$e_m_sub_id.'" AND exam_date="'.$e_m_exam_date.'"');
               $e_m_examiner_type=$_POST['m_examiner_type'];
               $e_m_rid=$_POST['m_rid'];
               
               $e_ext_name=$_POST['e_ext_name'];
               $e_ext_desig=$_POST['e_ext_desig'];
               $e_ext_working=$_POST['e_ext_working'];
               $e_ext_mobile=$_POST['e_ext_mobile'];
               $e_ext_email=$_POST['e_ext_email'];

               for($i=0;$i<sizeof($e_m_examiner_type);$i++)
               {
               $f_m_examiner_type=addslashes($e_m_examiner_type[$i]);
               $f_m_rid=addslashes($e_m_rid[$i]);
                 
               $f_ext_name=addslashes($e_ext_name[$i]);
               $f_ext_desig=addslashes($e_ext_desig[$i]);
               $f_ext_working=addslashes($e_ext_working[$i]);
               $f_ext_mobile=addslashes($e_ext_mobile[$i]);
               $f_ext_email=addslashes($e_ext_email[$i]);

  if($s_exam_date)
  $s_exam_date=date('Y-m-d',strtotime($s_exam_date));

               if($f_m_rid=='')
               {
               $sql_uquery="INSERT INTO cia_att_examiners_tb(exam_name, course_id, academic_year, current_year, academic_type, subject_id, exam_date, examiner_type, ext_name, ext_desig, ext_working, ext_mobile, ext_email, created_dt, created_ip, created_by) VALUES ('$e_m_exam_id', '$e_m_course_id', '$e_m_ayear', '$e_m_cyear', '$e_m_atype', '".$e_m_sub_id."', '".$e_m_exam_date."', '$f_m_examiner_type', '$f_ext_name', '$f_ext_desig', '$f_ext_working', '$f_ext_mobile', '$f_ext_email', '$a_user_dt', '$a_user_ip','$a_username')";
               $result_uquery=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_uquery);
               }
               else
               {
               $sql_uquery="UPDATE cia_att_examiners_tb SET
               exam_name='".$e_m_exam_id."',
               course_id='".$e_m_course_id."',
               academic_year='".$e_m_ayear."',
               current_year='".$e_m_cyear."',
               academic_type='".$e_m_atype."',
               subject_id='".$e_m_sub_id."',
            exam_date= '".$e_m_exam_date."',
               examiner_type='".$f_m_examiner_type."',
               ext_name='".$f_ext_name."',
               ext_desig='".$f_ext_desig."',
               ext_working='".$f_ext_working."',
               ext_mobile='".$f_ext_mobile."',
               ext_email='".$f_ext_email."',               
               del='1',
               updated_dt='$a_user_dt',
               updated_ip='$a_user_ip',
               updated_by='$a_username'
               where
               id='$f_m_rid' ";
               $result_uquery=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_uquery);
               }
               }


          }
          if($result_uquery)
          {
          $report='<div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
          ///////////////Update Log////////////////
          $log_object=array($url_ref,'Update','Successful',$estr,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
          insert_log($log_object);
          }
          else
          {
          $report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
          ///////////////Update Log////////////////
          $log_object=array($url_ref,'Update','Unsuccessful',$estr,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
          insert_log($log_object);
          }
     }
     }
     if($_POST['Submit']=='Go')
     {

          $exam_name_ref=$_POST['exam_name'];
          $course_name_ref=$_POST['course_name'];
          $subject_name_ref=$_POST['subject_name'];
          ///////////////Update Log////////////////
          $log_object=array($url_ref,'View','Successful',$exam_name_ref.' : '.$course_name_ref.' : '.$subject_name_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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
$exam_name_ref=$_POST['exam_name'];
$course_name_ref=$_POST['course_name'];
$subject_name_ref=$_POST['subject_name'];


$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];
$academic_year_exam=$row_c_academic['exam_academic_year'];
$academic_year_array['EXAM']=explode(',',$academic_year_exam);

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic']; ?>
<style>
.marks{ width:50px; padding-left:5px; padding-right:2px;}
.dtime {width: 60px; text-align:right; }
.dtimer{width: 60px; text-align:right; border:none; background: rgba(255,255,255,0)!important;}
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

      <section class="panel">
       <div class="panel-body">
       <div class="form">
         <div class="form-group ">
             <label for="course_name" class="control-label col-sm-3">Exam <span class="text-danger" >*</span></label>
             <div class="col-sm-3">
          <select name="exam_name" id="exam_name" class="form-control"  onchange="this.form.submit();">
          <option value="">--Select Exam--</option>
          <?PHP
          $ref_academic_year='';
          $ref_course_name='';
          $ref_academic_type='';
          $ref_exam_id='';
          $ref_course_id='';
          $ref_current_year='';
          $ref_subject_name='';
          $ref_mark_option='';
          $ref_exam_label=array();
          $ref_exam_option=array();

          $exam_name_array=array();
         $sql_dept="SELECT * FROM  cia_exam_name WHERE del=1  ORDER BY exam_order ASC";
         $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_dept);
         while(($row_dept=mysqli_fetch_array($result_dept))!=false)
         {
         $r_e_name=$row_dept['exam_name'];
         $r_id=$row_dept['id'];
         $r_exam_month=$row_dept['exam_month'];
         $r_e_name=stripslashes($r_e_name).($r_exam_month?" ($r_exam_month)":'');
         $exam_name_array[$r_id]=$r_e_name;
         }

           $sql_section='SELECT DISTINCT(course_name) FROM basic_setup_course_tb WHERE  del=1 ORDER BY c_order ASC';
             $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
             $atype_array=array('regular' => 'Regular', 'additional' => 'Additional');
             while(($row_section=mysqli_fetch_array($result_section))!=false)
               {
                $course_name=$row_section['course_name'];

                foreach($atype_array as $atype => $alabel)
                {
                  $sql_acyear=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT DISTINCT(academic_year) FROM  cia_setup WHERE del=1 AND course_name="'.$course_name.'" AND academic_type="'.$atype.'" AND exam_status="0" ORDER BY academic_year DESC');
                  while(($row_acyear=mysqli_fetch_array($sql_acyear))!=false)
                  {
                    $ac_year=$row_acyear[0];

                    if($academic_year_array[$course_name][$atype]==$ac_year || in_array($ac_year,$academic_year_array['EXAM'])==true)
                    {
                    $sql_exam=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, exam_name FROM  cia_setup WHERE del=1 AND course_name="'.$course_name.'" AND academic_year="'.$ac_year.'"  AND academic_type="'.$atype.'" AND exam_status="0" ORDER BY id ASC');
                    echo '<optgroup label="'.$course_name.' | '.$ac_year.' ('.$alabel.')">';
                    while(($row_exam=mysqli_fetch_array($sql_exam))!=false)
                    {
                      $exam_id=$row_exam[0];
                      $exam_name=$row_exam[1];
                 	$exam_name=$exam_name_array[$exam_name];
                      if($exam_name_ref==$exam_id)
                    {
                     $ref_academic_year=$ac_year;
                     $ref_course_name=$course_name;
                     $ref_academic_type=$atype;
                     $ref_exam_id=$exam_id;
                     $ref_exam_label['exam_name']=$exam_name;
                     echo '<option value="'.$exam_id.'" selected="selected">'.$exam_name.' </option>';
                    }
                    else
                   echo '<option value="'.$exam_id.'">'.$exam_name.' </option>';
                     }
                    echo '</optgroup>';
                  }
                  }
                }

               }
               ?>
           </select>
             </div>
         </div>
         <?PHP
         if($ref_academic_year && $ref_course_name && $ref_academic_type && $ref_exam_id)
         {
         ?>
         <div class="form-group ">
               <?PHP

             $sql_section='SELECT * FROM basic_setup_course_tb WHERE course_name="'.$ref_course_name.'"  AND del=1 ORDER BY course_name ASC';
             $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
             while(($row_section=mysqli_fetch_array($result_section))!=false)
             {
              $c_id=$row_section['id'];
              $total_semester=$row_section['total_semester'];
              $degree_name=$row_section['degree_name'];
              $degree_short_name=$row_section['degree_short_name'];
              $department_name=$row_section['department_name'];
              $department_short_name=$row_section['department_short_name'];
              $course_name=$row_section['course_name'];

              $degree_name=stripslashes($degree_name);
              $department_name=stripslashes($department_name);
              if(trim($department_name)!='' && trim($department_name)!='-')
              $department_name=' - '.$department_name;
              else
              $department_name='';
              echo '<label for="course_name" class="control-label col-sm-3">'.$degree_name.' | '.$department_short_name.' | '.$ref_academic_year.'</label><div class="col-sm-8">';
              for($i=1;$i<=$total_semester;$i++)
              {
              if($course_name_ref==$c_id.'___'.$i)
              {
              $ref_course_id=$c_id;
              $ref_current_year=$i;
              $ref_exam_label['course']=convertNYear($i, $course_name).' - '.$degree_name;
              echo '<label><input type="radio" name="course_name" onclick="this.form.submit();"  value="'.$c_id.'___'.$i.'" checked> '.$i.' Year </label> ';
              }
              else
              echo '<label><input type="radio" name="course_name" onclick="this.form.submit();"  value="'.$c_id.'___'.$i.'"> '.$i.' Year </label> ';
              }
              echo '</div>';
             }
               ?>
         </div>



     <?PHP
          } ?>


          <?PHP
          if($ref_academic_year && $ref_course_name && $ref_academic_type  && $ref_exam_id && $ref_course_id && $ref_current_year)
          {
          ?>
            <div class="form-group ">
               <label for="course_name" class="control-label col-sm-3">Exam <span class="text-danger" >*</span></label>
               <div class="col-sm-3">
            <select name="subject_name" id="subject_name" class="form-control" >
            <option value="">--Select Subject--</option>

               <?PHP

               $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, category_name  FROM  subject_master WHERE del=1 ");
               while(($row_dept=mysqli_fetch_array($result_dept))!=false)
               {
               $r_department_name=$row_dept['category_name'];
               $r_id=$row_dept['id'];
               $r_department_name=stripslashes($r_department_name);
               $subject_category_array[$r_id]=$r_department_name;
               }
             //  $entry_marks_option=array('I' => 0 , 'V' => 0, 'E' => 0, 'T' =>0);

               $sql_section="SELECT DISTINCT(B.subject_id), B.subject_name, B.subject_category, C.subject_id, C.subject_name FROM cia_schedule_tb AS A INNER JOIN basic_subject_marks_tb  AS B ON A.subject_id=B.subject_id INNER JOIN basic_setup_subject_tb AS C ON C.id=B.rid  WHERE A.del=1  AND B.del=1  AND A.academic_year ='$ref_academic_year'  AND A.current_year ='$ref_current_year'  AND A.academic_type ='$ref_academic_type'  AND A.course_id ='$ref_course_id' AND  A.exam_name='$ref_exam_id' AND C.del=1 AND C.academic_year='$ref_academic_year' AND C.course_id='$ref_course_id' AND C.semester_no='$ref_current_year' AND C.subject_enable=1";
               $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
               $counter=0;
               while(($row_section=mysqli_fetch_array($result_section))!=false)
               {

                 $c_subject_id=$row_section[0];
                 $c_subject_name=$row_section[1];
                 $c_subject_cat=$row_section[2];
                 $c_subject_mainid=$row_section[3];
                 $c_subject_main=$row_section[4];
                 $c_exam_date=$row_section[5];


                 $c_subject_id=stripslashes($c_subject_id);
                 $c_subject_name=stripslashes($c_subject_name);
                 $c_subject_main=stripslashes($c_subject_main);
                 //$c_exam_date=stripslashes($c_exam_date);



                 $sql_check=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM cia_att_examiners_tb WHERE del=1 AND exam_name="'.$ref_exam_id.'" AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND subject_id="'.$c_subject_id.'" LIMIT 0,2'));
                 $bgcolor=$fil_txt="";
                 if($sql_check>0)
                 {
                    $bgcolor=" style='background:#9ABB44;' ";
                    $fil_txt=" *";
                 }

                 if($subject_name_ref==$c_subject_id)
                 {
                     
                      $entry_marks_option['SCAT']=$subject_category_array[$c_subject_cat];
                      $entry_marks_option['SUB']=$c_subject_id;
                      $entry_marks_option['DATE']=$c_exam_date;
                      $entry_marks_option['SUBJECT']=$c_subject_name;

                      echo '<option value="'.$c_subject_id.'" selected '.$bgcolor.'>'.$c_subject_id.' | '.$subject_category_array[$c_subject_cat].' | '.$c_subject_name.$fil_txt.'</option>';
                 }
                 else {
                      echo '<option value="'.$c_subject_id.'" '.$bgcolor.'>'.$c_subject_id.' | '.$subject_category_array[$c_subject_cat].' | '.$c_subject_name.$fil_txt.'</option>';
                 }


                 $counter++;


               }
               ?>
          </select>
          </div>
          <div class="col-sm-2">

                  <button class="btn btn-danger" name="Submit" type="submit" value="Go"> Go </button>
          </div>
              
          </div>
          
          <?PHP }
          
          
          if(($_POST['Submit']=='Go' || $_POST['Submit']=='Update') && $entry_marks_option['SUB'])
          {
              $c_exam_sub_id=$entry_marks_option['SUB']; 
              $c_exam_subject=$entry_marks_option['SUBJECT'];
              ?>
              <div class="form-group "><label class="col-sm-3"></label> <div class="col-sm-3">
    <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','0','marks_style_id')" /></div></div>
    <?PHP
       callPrintHeader($att_header,'');
          }  
          if($ref_academic_year && $ref_course_name && $ref_academic_type  && $ref_exam_id && $ref_course_id && $ref_current_year)
         {
          ?>
         <div class="form-group ">
         <div class="col-sm-10" id="att_report_span">
         <?PHP

$sql_examiners='SELECT * FROM cia_att_examiners_tb WHERE del=1 AND exam_name="'.$ref_exam_id.'" AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND subject_id="'.$c_exam_sub_id.'" ';
//echo $sql_examiners;
  if($sql_examiners)
  {
  $result_examiners=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_examiners);
  $counter=0;
  while(($row_examiners=mysqli_fetch_array($result_examiners))!=false)
    {
                $s_id=$row_examiners['id'];
                $ref_uie_name=$row_examiners['ext_name'];
                $ref_uie_desig=$row_examiners['ext_desig'];
                $ref_uie_working=$row_examiners['ext_working'];
                $ref_uie_mobile=$row_examiners['ext_mobile'];
                $ref_uie_email=$row_examiners['ext_email'];
                $ref_current_year=$row_examiners['current_year'];
                $ref_course_id=$row_examiners['course_id'];
  
if($c_exam_date_id!='' && $c_exam_date_id!='0000-00-00')
$c_exam_date_id=date('d-m-Y',strtotime($c_exam_date_id));
else
$c_exam_date_id=''; 
if($ref_course_id=1)
$year_words = array(" ", "First", "Second", "Third", "Final"); 
else
$year_words = array(" ", "First", "Second", "Final"); 

$text_line = explode(",",$ref_uie_working);

for ($start=0;$start<count($text_line);$start++) 
{
$address_ref1=$text_line[0] . "<br>";
$address_ref2=$text_line[1] . "<br>";
$address_ref3=$text_line[2] . "<br>";
$address_ref4=$text_line[2] . "<br>";
}

$sql_group="SELECT min( exam_date ) , max( exam_date ) FROM cia_schedule_tb WHERE del=1  AND academic_year ='$ref_academic_year'  AND current_year ='$ref_current_year'  AND academic_type ='$ref_academic_type'  AND course_id ='$ref_course_id' AND  exam_name='$ref_exam_id' AND subject_id='$c_exam_sub_id'" ;

$result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
$row_group=mysqli_fetch_array($result_group);
if($row_group[0] && $row_group[0]!='00-00-0000')
$fdate_inter=date('d-m-Y',strtotime($row_group[0]));
if($row_group[1] && $row_group[1]!='00-00-0000')
$tdate_inter=date('d-m-Y',strtotime($row_group[1]));

   if($fdate_inter==$tdate_inter) 
   $dates="on $tdate_inter";
   else
   $dates="from $fdate_inter to $tdate_inter";
   
   
          $subject_details='
         <div id="total_con" style="page-break-after:always;">

    	  <table border="0" cellpadding="0" cellspacing="0" height="6" width="100%">
    	    <tr>
    	    <td valign="bottom"><p class="app_content">Ref:APDCH/Attn_Cert/'.$c_exam_sub_id.'/'.$ref_academic_year.'/'.$s_id.'</p></td>
    	    <td valign="bottom" style="text-align:right"><p class="app_content"><strong>Date:</strong> '.$tdate_inter.' </p></td></tr>
    	    
    	    
    	      </table>

    	      <div class="header_card" nowrap="nowrap" valign="top" width:"100%">ATTENDANCE CERTIFICATE</div>
    	    
    	      	        <tr>
    	          <td valign="top">	  
    							   <p class="app_content" style="text-align:justify;text-indent:50px;" >This is to certify that '.$ref_uie_name.' '.$ref_uie_desig.', Department of '.$c_exam_subject.', '.$ref_uie_working.', as an External Examiner, conducted the Tamil Nadu Dr.M.G.R Medical University Oral / Practical Examination in the subject of '.$c_exam_subject.' for '.$year_words[$ref_current_year].' Year '.$degree_name.' students '.$dates.' at our Institution.</p>
    								</br></br>
    							    <p class="app_content"  style="text-align:right;padding-right:90px;"><strong>Principal</strong></p>
    							   
    							      

    			    </td>
    	        </tr>
    	       
      </div>
      <div id="total_address" style="page-break-after:always;">

    	  <table border="0" cellpadding="0" cellspacing="0" height="6" width="100%">
    	    <tr><p class="app_content_rotate">To</br><strong>'.$ref_uie_name.'</strong></br>'.$ref_uie_desig.'</br>'.$address_ref1.' '.$address_ref2.' '.$address_ref3.' '.$address_ref4.'</p></tr></table></div>';


          echo $subject_details;
$counter++;
  }
  }

            if($final_chart_subject){

                 }

          } ?>
<?PHP   echo $report ?>
           <div class="form-group" >
       </div>
        </div>
       </div>
       </section>  </form>
                    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="mark_sheet_container" style="display:none;"><?PHP echo $print_container ?></span>
<textarea id="marks_style_id" style="display:none;"><?PHP $style_txt="<link href='css/result.css' rel='stylesheet' type='text/css' /> <style>
    #total {
    height: 1300px;
    width: 780px;	
    padding-top: 25px;	
    padding-right: 25px;	
    padding-bottom: 0px;	
    padding-left: 35px;
    }
    #total_con {
    height: 1010px;
    width: 780px;	
    padding-top: 210px;	
    padding-right: 25px;	
    padding-bottom: 0px;	
    padding-left: 35px;
    }
     #total_address {
    height: 500px;
    width: 360px;	
    padding-top: 162px;	
    padding-left: 250px;
    }
    .content_table {	
    height: auto;	
    padding-left: 15px;
    }
    .header_card {
	font-size: 22px;
	padding:25px;
	text-align: center;
	text-decoration: underline;
	font-weight: Bold;
	padding-left:55px;
    }
    .header_annexure {
	font-size: 22px;
	padding:25px;
	text-align: right;
	font-weight: Bold;
    }    
    .ol {	
    padding: 0px;	
    margin-top: 5px;	
    margin-right: 0px;	
    margin-bottom: 0px;	
    margin-left: 45px;
    }
    .ol li {	
    font-family: Book Antiqua;	
    font-size: 18px;	
    list-style-position: outside;	
    list-style-type: lower-alpha;	
    padding-bottom: 22px;	
    padding-left: 10px;	
    line-height: 20px;
    text-align: justify;
    }
        .ul {	
 
   
    }
    .ul li {	
    font-family: Book Antiqua;	
    font-size: 14px;	
    list-style-position: outside;	
    list-style-type: decimal;	
    	
 
    }
    .hall_label_1 {	
    font-size: 18px;	
    font-family: Arial, Helvetica, sans-serif;	
    color: #333333;	
    margin: 0px;	
    padding: 0px;
    }
    .hall_label_1 font{	
    font-size:14px;
    }
    .from {	
    font-size: 18px;
    }
    .app_content {	
    font-family: Book Antiqua;	
    font-size: 18px;	
    padding-top: 8px;	
    padding-bottom: 8px;	
    line-height: 45px;
    }
    .app_content_rotate {	
    font-family: Book Antiqua;	
    font-size: 20px;	
    padding-left: 25px;	
    padding-bottom: 8px;	
    line-height: 30px;
    rotate: 270deg;
    }
    .app_content2 {	
    font-family: Book Antiqua;	
    font-size: 18px;	
    padding-top: 8px;	
    padding-left: 25px;	
    padding-bottom: 8px;	
    line-height: 30px;
    }
        .app_foot {	
    font-family: Book Antiqua;	
    font-size: 13px;	
    }
    .app_head {	
    font-family: Book Antiqua;	
    font-size: 18px;	
    padding-top: 8px;	
    padding-bottom: 8px;	
    line-height: 15px;
	text-align: left;
	text-decoration: underline;    
    }
    .app_texthead {	
    font-family: Book Antiqua;	
    font-size: 18px;	
	text-align: left;
    }
    </style>"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
<?PHP
   echo $basic_js_details_array['basic']; ?>
  </body>
</html>
