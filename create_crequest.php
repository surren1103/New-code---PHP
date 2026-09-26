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

  $category_ref=$_POST['category'];
  $category_temp='subcategory_'.$category_ref;
  $sub_category_ref=$_POST[$category_temp];
  $c_pc_list=$_POST['pc_list'];
  
  if($sub_category_ref)
  {
	$sql_subc="SELECT * FROM  cer_subcategory_tb WHERE  del=1 AND id='$sub_category_ref' ";
	$result_subc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_subc);
	$row_subc=mysqli_fetch_array($result_subc);
	$r_certificate_name=$row_subc['name'];
	$r_certificate_format=$row_subc['c_format'];
  }

  if($_POST['Submit']=='Update')
  {
 
    if($category_ref && $sub_category_ref && (($r_certificate_format=='photocopy' && sizeof($c_pc_list)>0) || $r_certificate_format!='photocopy') ){



      $register_no=$_POST['register_no'];

      $sql_sub="SELECT A.id   FROM student_profile_tb AS A INNER JOIN basic_setup_course_tb AS B ON A.course_id=B.id WHERE A.del=1 AND B.del=1   AND  A.register_no='$register_no' ";
      $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
      $row_section=mysqli_fetch_array($result_sub);
      $student_id=$row_section[0];


    if(mysqli_num_rows($result_sub)>0 && $student_id)
    {
      $sql_lcheck=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM certificate_receipt_tb WHERE del=1 AND apply_for='$sub_category_ref' AND student_id='$student_id' AND status=0");
      if(mysqli_num_rows($sql_lcheck)==0)
      {
      $a_date=date('Y-m-d');
	  
	  if($r_certificate_format=='photocopy') 
      $pc_list=addslashes(implode(',',$c_pc_list));
  
  $add_type=0;
  $char_str=substr(trim(strtolower($r_certificate_format)),0,4);
  if($char_str=='bona')
  $add_type=1;

   

      $sql_rel1="INSERT INTO certificate_receipt_tb(application_no, student_id, application_date, apply_for, address_type, apply_reason,  created_dt, created_ip, created_by) SELECT (application_no+1), '$student_id', '$a_date', '$sub_category_ref', '$add_type', '$pc_list', '$a_user_dt', '$a_user_ip', '$a_username' FROM certificate_receipt_tb WHERE del=1  ORDER BY application_no+0 DESC LIMIT 0,1";
      $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_rel1);

    if($result)
    {
        $category_ref=$sub_category_ref='';
        ////////////Update Log///////////////
        $log_object=array($url_ref,'Add','Successful',$student_id.'-'.$sub_category_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
        insert_log($log_object);
        $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
    }

  }
  else
  {
   ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Unsuccessful','Already Exists',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Request Already Exist..</div>';
  }

  }
  else
  {
   ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Unsuccessful','Invalid Roll No',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Invalid Roll Number..</div>';
  }
  }
else
{
 ////////////Update Log///////////////
$log_object=array($url_ref,'Update','Unsuccessful','Invalid Request',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
$report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Invalid Selection..</div>';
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

$rowstm=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  application_no, student_id, application_date, apply_for  FROM certificate_receipt_tb WHERE del=1 ORDER BY application_no +0 DESC LIMIT 0,1"));
$count_id =$rowstm[0];
$last_request=$rowstm;


?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>
 <style>
 .subcat_list, #submit_ref{ display:none;} </style>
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
<form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" onSubmit="return validate_form(this)">

    <div class="row">
      <div class="col-sm-8 student_container">
  <section class="panel">
  <header class="panel-heading">
  &nbsp;
  </header>

    <div class="col-sm-12">
  <div class="form">
   <div class="form-group ">
  <label  for="app_no" class="control-label col-sm-2">Request No<span class="text-danger">*</span>
  </label>
  <div class="col-sm-3">
    <input name="app_no" type="text" class="form-control" required id="app_no"    readonly="true" value="<?PHP echo 'CR'.($count_id+1) ?>"/>
  </div>
  </div>

  <div class="form-group ">
 <label  for="register_no" class="control-label col-sm-2">Roll No<span class="text-danger">*</span>
 </label>
 <div class="col-sm-3">
<input name="register_no" type="text" class="form-control" required id="register_no" maxlength="20"  autocomplete="off"  />

 </div>
 <div class="col-sm-2">
<input type="button" value="Go" onclick="call_student_name();" class="btn btn-sm btn-danger">
 </div>
 <div class="col-sm-5" id="sutdent_name_list"></div>
 </div>

 <?PHP
 $sql_section='SELECT * FROM cer_category_tb WHERE  del=1   ORDER BY id ASC';
 $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
 $final_certificate_category='';
 $final_certificate_subcategory='';
 $final_scat_array=array();
 $counter=0;
 while(($row_section=mysqli_fetch_array($result_section))!=false)
 {
  $dept_id=$row_section['id'];
  $category_name=$row_section['name'];
  $category_name=stripslashes($category_name);

  $sql_subc="SELECT * FROM  cer_subcategory_tb WHERE  del=1 AND c_id='$dept_id' ORDER BY c_order ASC";
  $result_subc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_subc);
  if((mysqli_num_rows($result_subc))>0)
  {
    $ckd='';
    if($category_ref==$dept_id)
    $ckd=' checked ';
  $final_certificate_category.=' <label  for="category'.$counter.'" id="cert_cat'.$counter.'" > <input type="radio" name="category" id="category'.$counter.'" value="'.$dept_id.'" onclick="getCategory(0)" '.$ckd.'>  '.$category_name.' </label> ';
  $final_subcategory_temp='';
  $scounter=0;
  while(($row_subc=mysqli_fetch_array($result_subc))!=false)
  {
    $r_certificate_name=$row_subc['name'];
    $r_id=$row_subc['id'];
    $c_format=$row_subc['c_format'];
    $r_certificate_name=stripslashes($r_certificate_name);
    $final_scat_array[$r_id]=$r_certificate_name;
    $ckd='';
    if($sub_category_ref==$r_id)
    $ckd=' checked ';
    if($c_format=='photocopy')
	{ 
		$ckd=' checked ';	
		$final_subcategory_temp.='<span style="display:none;"> <label  for="scategory'.$counter.'_'.$scounter.'"> <input type="radio" name="subcategory_'.$dept_id.'" id="scategory'.$counter.'_'.$scounter.'" value="'.$r_id.'" onclick="getCategory(1)" '.$ckd.'> '.$r_certificate_name.' </label> </span>';
		
		$sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Attachment"  AND del!=0 ORDER BY category_order ASC'); 
    $pc_count=0;
     $pc_list_ref=$_POST['pc_list'];
    while(($row_section=mysqli_fetch_array($sql_section))!=false)
    {
     $a_id=$row_section['id'];
     $scategory_name=$row_section['category_name']; 
	 $ckd1='';
	 if(in_array($a_id,$pc_list_ref)==true) $ckd1=' checked ';
      $final_subcategory_temp.='
	  <label  for="scategory_'.$pc_count.'"> <input type="checkbox" name="pc_list[]" id="scategory_'.$pc_count.'" value="'.$a_id.'" onclick="scategory'.$counter.'_'.$scounter.'.checked=true; getCategory(3);" '.$ckd1.'> '.$scategory_name.' </label><br>';
      $pc_count++;
    
    }
	
		
	}
	else{
    $final_subcategory_temp.=' <label  for="scategory'.$counter.'_'.$scounter.'"> <input type="radio" name="subcategory_'.$dept_id.'" id="scategory'.$counter.'_'.$scounter.'" value="'.$r_id.'" onclick="getCategory(1)" '.$ckd.'> '.$r_certificate_name.' </label> <br>';
	}
    $scounter++;
  }
  $final_certificate_subcategory.='
  <div class="form-group subcat_list" id="catcon_'.$dept_id.'">
 <label class="control-label col-xs-2">Certificate For</label>
  <div  class="ropt col-xs-8">'.$final_subcategory_temp.'</div></div>';

  $counter++;
  }
 }

 ?>


<div class="form-group " id="certificate" style="display:none">
<label   class="control-label col-sm-2">Certificate<span class="text-danger">*</span>
</label>
<div class="col-sm-8"> <?PHP echo $final_certificate_category ?> </div>
</div>

<?PHP echo $final_certificate_subcategory ?>


<div class="form-group " id="submit_ref">
<div class="col-sm-offset-2 col-sm-2 padding-tb15">
    <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Update">Save</button>
  </div >
    <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111) ?>" />
</div>


<?PHP   echo $report ?>
<p>&nbsp</p>

  </div>
  </div>
  </section>
  </div>

    <div class="col-sm-4">
      <section class="panel">
      <header class="panel-heading">
      Last Request
      </header>
        <div class="col-sm-12">
      <?PHP
      $l_app_no=$last_request[0];
      $l_student_id=$last_request[1];
      $l_app_date=$last_request[2];
      $l_app_for=$last_request[3];
      if($l_student_id)
      {
        $sql_sub="SELECT A.student_name, A.student_initial, A.register_no, A.course_id, A.academic_year, B.degree_name, B.department_name, B.course_duration, B.course_name , A.id   FROM student_profile_tb AS A INNER JOIN basic_setup_course_tb AS B ON A.course_id=B.id WHERE A.del=1 AND B.del=1   AND  A.id='$l_student_id' ";
        $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
        $row_section=mysqli_fetch_array($result_sub);
        $student_name=$row_section[0];
        $student_initial=$row_section[1];
        $register_no=$row_section[2];
        $course_id=$row_section[3];
        $academic_year =$row_section[4];
        $degree_name=$row_section[5];
        $department_name=$row_section[6];
        $course_duration=$row_section[7];
        $ref_course_name=$row_section[8];
        $ref_sid=$row_section[9];

        $student_name=trim(stripslashes($student_name).' '.stripslashes($student_initial));
        echo '<p><span style="font-size:16px; font-weight:bold;">CR'.$l_app_no.'</span><br>
        '.$final_scat_array[$l_app_for].' @ '.date('d-m-Y',strtotime($l_app_date)).'<br>
        <strong>'.$student_name.'</strong><br>'.$register_no.' |  '.$degree_name.$department_name."</p>";


      }


       ?><p>&nbsp</p><p>&nbsp</p>
      </div>
      </section
    </div>





                                  </form>

						   </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'].$basic_js_details_array['printelement']; ?>
      <script>

      function call_student_name()
      {
      var register_no=$("#register_no").val();
      if(register_no!='')
      {
      $.ajax({
      		type:"GET",
      		url:"certificate_receipt_more.php?register_no="+register_no+"&flag=1",
      		cache:false,
      		success:function(rsponse)
      			{
      			  document.getElementById("sutdent_name_list").innerHTML =rsponse;
      			  let result = rsponse.split('|');
                let result1=result[2];
                    // console.log(result);
                    let result2 = result1.split(" ")[1];
                    // console.log(result2)
                    if(result2=='BDS')
                    {
                        document.getElementById("cert_cat6").style.display="none";
                        document.getElementById("cert_cat4").style.display="block";
                    }
                    if(result2=='MDS')
                    {
                        document.getElementById("cert_cat4").style.display="none";
                        document.getElementById("cert_cat6").style.display="block";
                    }
                    
                    document.getElementById("certificate").style.display="block";
                    $('.subcat_list').css('display','none');

      			}
      	});
      }
      }

      function getCategory(t_id)
      {
        var category=document.getElementsByName('category');
        $('.subcat_list').css('display','none');
        $('#submit_ref').css('display','none');
        var category_ref=0;
        var scategory_ref=0;
        for(var i=0;i<category.length;i++){
          if(category[i].checked==true)
          {
            var category_ref=category[i].value;
            break;
          }
        }
        if(category_ref>0)
        {
          $('#catcon_'+category_ref).css('display','block');
          var subcategory=document.getElementsByName('subcategory_'+category_ref);
          if(t_id>0)
          {
          for(var i=0;i<subcategory.length;i++){
            if(subcategory[i].checked==true)
            {
              var scategory_ref=subcategory[i].value;
              break;
            }
          }
		  if(t_id==3)
		  {
			scategory_ref=0;
			var pclist=document.getElementsByName('pc_list[]');
			for(var i=0;i<pclist.length;i++){
			 if(pclist[i].checked==true)
			 {
				var scategory_ref=pclist[i].value;
				break;
			 }
			} 
		  }
	 
          if(scategory_ref>0)
          {
          $('#submit_ref').css('display','block');
          }
          }
          else{
          $('#catcon_'+category_ref).css('display','block');
          for(var i=0;i<subcategory.length;i++){
            subcategory[i].checked=false;
          }
        }
        }
      }

      <?PHP
      if($category_ref && $sub_category_ref){ echo "$(document).ready(function() { getCategory(1); });"; } ?>

      </script>
  </body>
</html>
