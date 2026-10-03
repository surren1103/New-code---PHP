<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;


  if($_POST['Submit']=='Update')
  {
  $i_name=$_POST['i_name'];
  $i_name_2 =$_POST['i_name_2'];
  $i_short_name=$_POST['i_short_name'];
  $i_address=$_POST['i_address'];
  $i_phone =$_POST['i_phone'];
  $i_email=$_POST['i_email'];
  $ug_academic_year=$_POST['ug_academic_year'];
  $uga_academic_year=$_POST['uga_academic_year'];
  $ug_odd_even_sem=$_POST['ug_odd_even_sem'];
  $pg_academic_year=$_POST['pg_academic_year'];
  $pg_odd_even_sem=$_POST['pg_odd_even_sem'];
  $exam_academic_year_list=$_POST['exam_academic_year'];

  $exam_academic_year=implode(',',$exam_academic_year_list);


  $hd_id=$_POST['hd_id'];
  $i_name=addslashes($i_name);
  $i_address=addslashes($i_address);
  $i_phone =addslashes($i_phone);
  $i_email=addslashes($i_email);
  $i_name_2=addslashes($i_name_2);
  $i_short_name=addslashes($i_short_name);

  $update_condition=0;
  $attach_condition = $_FILES['i_logo']['name'];
  /*********************Upload Condition One*********************/
  if($attach_condition !="")
  {
  $path_info = pathinfo($_FILES['i_logo']['name']);
   $fileSize = $_FILES['i_logo']['size'];
    $fileSize= round($fileSize/1024);

    	if($fileSize<512)
  	{

  	if (!in_array(strtolower($path_info['extension']),array('jpeg','gif','jpg','png')))//array('jpeg','gif','jpg')
  		{
  			$update_condition="1";
  		echo "<script>alert('Image support png, jpg, jpeg, gif only.')</script>";
  		$report = "<p class='wrong'>Image support png, jpg, jpeg, gif only.</p>";

          }else{
  	// remove escape characters from $_POST array
      $fileName = $_FILES['i_logo']['name'];
  	$tmpName  = $_FILES['i_logo']['tmp_name'];
  	$fileSize = $_FILES['i_logo']['size'];
  	$fileType = $_FILES['i_logo']['type'];

  	$fp      = fopen($tmpName, 'r');
  	$content = fread($fp, filesize($tmpName));
  	$content = addslashes($content);
  	fclose($fp);

  	
  			$fileName = addslashes($fileName);
  		
  //generate random number
  $random_digit=rand(0000,9999);
  $new_file_name=$random_digit.$fileName;
  $path= "img/global_images/".$new_file_name;
  // ***********************************


  			if( copy($_FILES['i_logo']['tmp_name'], $path))
  				{				 }
  			else
  				{
  					echo "Error";
  				}

  		$attach_file_1 =str_replace(" ","%20",$new_file_name);
      }
  	}
  	else
  		{

  		$update_condition="1";
  	echo '<script language="javascript">alert("Image Size Must be less than 512 KB.")</script>';
  	 $report = "<p class='wrong'>Image Size Must be less than 512 KB.</p>";
  	}
  }//else condition for jpeg document file
  	else
  	{
  	$attach_file_1 =$_POST['hd_i_logo'];
  	}





  if($hd_id=='')
  {
  $sql_query="INSERT INTO basic_setup_tb(institution_name, institution_name_2, institution_short_name, institution_logo, instution_address, instution_phone, instution_email,  ug_academic_year,  ug_odd_even_sem, uga_academic_year,  pg_academic_year,  pg_odd_even_sem,  exam_academic_year, created_dt, created_ip, created_by) VALUES ('$i_name', '$i_name_2', '$i_short_name', '$attach_file_1', '$i_address', '$i_phone', '$i_email', '$ug_academic_year',   '$ug_odd_even_sem', '$uga_academic_year',   '$pg_academic_year',   '$pg_odd_even_sem', '$exam_academic_year',  '$a_user_dt', '$a_user_ip', '$a_username') ";
  }
  else
  {

  $sql_duplicate="INSERT INTO basic_setup_tb ( institution_name, institution_name_2, institution_short_name, institution_logo, instution_address, instution_phone, instution_email, ug_academic_year, ug_odd_even_sem, uga_academic_year, pg_academic_year, pg_odd_even_sem, exam_academic_year, created_dt, created_by, created_ip, updated_dt, updated_by, updated_ip, del) SELECT  institution_name, institution_name_2, institution_short_name, institution_logo, instution_address, instution_phone, instution_email, ug_academic_year, ug_odd_even_sem, uga_academic_year, pg_academic_year, pg_odd_even_sem, exam_academic_year, created_dt, created_by, created_ip, updated_dt, updated_by, updated_ip, 0 FROM basic_setup_tb WHERE id=1";

  $result_duplicate=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_duplicate);

  $sql_query='UPDATE basic_setup_tb SET
  institution_name= "'.$i_name.'",
  institution_name_2= "'.$i_name_2.'",
  institution_short_name= "'.$i_short_name.'",
  institution_logo= "'.$attach_file_1.'",
  instution_address= "'.$i_address.'",
  instution_phone= "'.$i_phone.'",
  instution_email= "'.$i_email.'",
  ug_academic_year= "'.$ug_academic_year.'",
  ug_odd_even_sem="'.$ug_odd_even_sem.'",
  uga_academic_year= "'.$uga_academic_year.'",
  pg_academic_year= "'.$pg_academic_year.'",
  pg_odd_even_sem="'.$pg_odd_even_sem.'",
  exam_academic_year= "'.$exam_academic_year.'",
  del= "1",
  updated_by= "'.$a_username.'",
  updated_ip= "'.$a_user_ip.'",
  updated_dt = "'.$a_user_dt.'"
  where id ="'.$hd_id.'"';
  }
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);



  if($result)
  {
	  
  $sql_change="UPDATE basic_setup_academic SET
  del=0 WHERE del=1 AND ((course_name='U.G' AND academic_year='$ug_academic_year' AND academic_batch='regular') OR (course_name='P.G' AND academic_year='$pg_academic_year' AND academic_batch='regular') OR (course_name='U.G' AND academic_year='$uga_academic_year' AND academic_batch='additional'))  ";
  mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change);
	
	$f_ac_course[0]='U.G';
	$f_ac_year[0]=$ug_academic_year;
	$f_ac_id[0]=$_POST['ug_ac_id'];
	$f_from_date[0]=$_POST['ug_from_date'];
	$f_to_date[0]=$_POST['ug_to_date'];
	$f_ac_type[0]="regular"; 
      
	$f_ac_course[1]='P.G';
	$f_ac_year[1]=$pg_academic_year;
	$f_ac_id[1]=$_POST['pg_ac_id'];
	$f_from_date[1]=$_POST['pg_from_date'];
	$f_to_date[1]=$_POST['pg_to_date'];
	$f_ac_type[1]="regular";
      
	
	$f_ac_course[2]='U.G';
	$f_ac_year[2]=$uga_academic_year;
	$f_ac_id[2]=$_POST['uga_ac_id'];
	$f_from_date[2]=$_POST['uga_from_date'];
	$f_to_date[2]=$_POST['uga_to_date'];
	$f_ac_type[2]="additional";
	
	for($i=0;$i<sizeof($f_ac_course);$i++)
	{
		
    $f_ac_id[$i]=addslashes($f_ac_id[$i]); 
    if($f_from_date[$i])$f_from_date[$i]=date('Y-m-d',strtotime($f_from_date[$i]));
    if($f_to_date[$i])$f_to_date[$i]=date('Y-m-d',strtotime($f_to_date[$i]));
  
  
	if($f_ac_id[$i]=='')
	{
        $sql_query="INSERT INTO basic_setup_academic(course_name, academic_year, academic_batch, from_date, to_date, created_dt, created_ip, created_by) VALUES ('$f_ac_course[$i]', '$f_ac_year[$i]', '$f_ac_type[$i]', '$f_from_date[$i]', '$f_to_date[$i]', '$a_user_dt', '$a_user_ip', '$a_username') ";
        mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
	}
	else if($f_ac_id[$i])
	{
        $sql_query='UPDATE basic_setup_academic SET
        course_name= "'.$f_ac_course[$i].'",
        academic_year= "'.$f_ac_year[$i].'",
        academic_batch= "'.$f_ac_type[$i].'",
        from_date= "'.$f_from_date[$i].'",
        to_date= "'.$f_to_date[$i].'", 
        del= "1",
        updated_by= "'.$a_username.'",
        updated_ip= "'.$a_user_ip.'",
        updated_dt = "'.$a_user_dt.'"
        where id ="'.$f_ac_id[$i].'"';
        mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
	}
	}
  
	
	


    $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
	$log_object=array($url_ref,'Update','Successful',$hd_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
	insert_log($log_object);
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



  $sql_select="SELECT * FROM  basic_setup_tb WHERE id=1 AND del=1";
  $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
  $row_select=mysqli_fetch_array($result_select);
  $i_id=$row_select['id'];
  $institution_name=$row_select['institution_name'];
  $institution_name_2=$row_select['institution_name_2'];
  $institution_logo=$row_select['institution_logo'];
  $institution_short_name=$row_select['institution_short_name'];
  $instution_address =$row_select['instution_address'];
  $instution_phone =$row_select['instution_phone'];
  $instution_email=$row_select['instution_email'];
  $ug_academic_year=$row_select['ug_academic_year'];
  $uga_academic_year=$row_select['uga_academic_year'];
  $ug_odd_even_sem=$row_select['ug_odd_even_sem'];


  $pg_academic_year=$row_select['pg_academic_year'];
  $pg_odd_even_sem=$row_select['pg_odd_even_sem'];
  $exam_academic_year=$row_select['exam_academic_year'];
  $exam_academic_year_list=explode(',',$exam_academic_year);


  $institution_name =stripslashes($institution_name);
  $instution_address =stripslashes($instution_address);
  $instution_phone =stripslashes($instution_phone);
  $instution_email=stripslashes($instution_email);
  $institution_name_2=stripslashes($institution_name_2);
  $institution_short_name=stripslashes($institution_short_name);
  $academic_activities=stripslashes($academic_activities);

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down'].$basic_style_details_array['date_picker']; ?>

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
								  <h4>Academic Year</h4>


                                      <div class="form-group ">
                                          <label for="member_name" class="control-label col-sm-2">U.G Academic Year<span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                            <select name="ug_academic_year" id="ug_academic_year" class="form-control" onchange="callAcDate('ug',this.value)">
                                        	<?PHP
                                        	 $sql_academic='SELECT * FROM basic_setup_course_tb WHERE del=1 AND course_name="U.G" ORDER BY year_of_start ASC';
                                        	  $result_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_academic);
                                        	  $row_academic=mysqli_fetch_array($result_academic);
                                        	  $e_year=$row_academic['year_of_start'];
											 
                                        	  for($i=(date('Y'));$i>=$e_year;$i--)
                                        	  {
                                        	  $a_year=$i.'-'.($i+1);
                                        	  if($ug_academic_year==$a_year) 
                                        	  echo '<option value="'.$a_year.'" selected="selected" >'.$a_year.'</option>'; 
                                        	  else
                                        	  echo  '<option value="'.$a_year.'">'.$a_year.'</option>'; 
                                        	  }
											  
											  $sql_select="SELECT * FROM  basic_setup_academic WHERE course_name='U.G' AND academic_year='$ug_academic_year' AND academic_batch='regular' AND del=1";
											  $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
											  $row_select=mysqli_fetch_array($result_select);
											  $ug_ac_id=$row_select['id'];
											  $ug_from_date=$row_select['from_date'];
											  $ug_to_date=$row_select['to_date'];
											   
											  if($ug_from_date && $ug_from_date!='0000-00-00') $ug_from_date=date('d-m-Y',strtotime($ug_from_date));
											  else $ug_from_date='';
											   
											  if($ug_to_date && $ug_to_date!='0000-00-00') $ug_to_date=date('d-m-Y',strtotime($ug_to_date));
											  else $ug_to_date='';
  
                                        	?>


                                        	</select>
											<input name="ug_ac_id" type="hidden"  id="ug_ac_id" value="<?PHP echo $ug_ac_id ?>" />
                                          </div>
										  
                                          <label for="ug_from_date" class="control-label col-sm-1"> From </label>
										  <div class="col-sm-2"><input name="ug_from_date" type="text" class="form-control calendar" id="ug_from_date" value="<?PHP echo $ug_from_date ?>" /></div> 
                                          <label for="ug_to_date" class="control-label col-sm-1"> To </label>
										  <div class="col-sm-1"><input name="ug_to_date" type="text" class="form-control calendar" id="ug_to_date" value="<?PHP echo $ug_to_date ?>" /></div>
										  
										  
										  
                                          <label for="member_name" class="control-label col-sm-2 edit_hidden">Odd/Even Semester</label>
                                          <div class="col-sm-3 edit_hidden">
                                            <input name="ug_odd_even_sem" type="radio" value="1" <?PHP if($ug_odd_even_sem==1) echo 'checked="checked"'; ?> />
                                              Odd
                                              <input name="ug_odd_even_sem" type="radio" value="2" <?PHP if($ug_odd_even_sem==2) echo 'checked="checked"'; ?>/>
                                              Even

                                          </div>
                                      </div>

                                      <div class="form-group ">
                                          <label for="member_name" class="control-label col-sm-2">U.G Additional Academic Year<span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                            <select name="uga_academic_year" id="uga_academic_year" class="form-control" onchange="callAcDate('uga',this.value)">
                                        	<?PHP
                                        	 $sql_academic='SELECT * FROM basic_setup_course_tb WHERE del=1 AND course_name="U.G" ORDER BY year_of_start ASC';
                                        	  $result_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_academic);
                                        	  $row_academic=mysqli_fetch_array($result_academic);
                                        	  $e_year=$row_academic['year_of_start'];
											 
                                        	  for($i=(date('Y'));$i>=$e_year;$i--)
                                        	  {
                                        	  $a_year=$i.'-'.($i+1);
                                        	  if($uga_academic_year==$a_year) 
                                        	  echo '<option value="'.$a_year.'" selected="selected" >'.$a_year.'</option>'; 
                                        	  else
                                        	  echo  '<option value="'.$a_year.'">'.$a_year.'</option>'; 
                                        	  }
											  
											  $sql_select="SELECT * FROM  basic_setup_academic WHERE course_name='U.G' AND academic_year='$uga_academic_year' AND academic_batch='additional' AND del=1";
											  $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
											  $row_select=mysqli_fetch_array($result_select);
											  $uga_ac_id=$row_select['id'];
											  $uga_from_date=$row_select['from_date'];
											  $uga_to_date=$row_select['to_date'];
											   
											  if($uga_from_date && $uga_from_date!='0000-00-00') 
                                                  $uga_from_date=date('d-m-Y',strtotime($uga_from_date));
											  else $uga_from_date='';
											   
											  if($uga_to_date && $uga_to_date!='0000-00-00') 
                                                  $uga_to_date=date('d-m-Y',strtotime($uga_to_date));
											  else $uga_to_date='';
  
                                        	?>


                                        	</select>
											<input name="ug_ac_id" type="hidden"  id="uga_ac_id" value="<?PHP echo $uga_ac_id ?>" />
                                          </div>
										  
                                          <label for="uga_from_date" class="control-label col-sm-1"> From </label>
										  <div class="col-sm-2"><input name="uga_from_date" type="text" class="form-control calendar" id="uga_from_date" value="<?PHP echo $uga_from_date ?>" /></div> 
                                          <label for="uga_to_date" class="control-label col-sm-1"> To </label>
										  <div class="col-sm-1"><input name="uga_to_date" type="text" class="form-control calendar" id="uga_to_date" value="<?PHP echo $uga_to_date ?>" /></div>
										  
										  
										  
                                           
                                      </div>
                                      
                                      <div class="form-group ">
                                          <label for="member_name" class="control-label col-sm-2">P.G Academic Year<span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                            <select name="pg_academic_year" id="pg_academic_year" class="form-control" onchange="callAcDate('pg',this.value)">
                                              <?PHP
                                            	 $sql_academic='SELECT * FROM basic_setup_course_tb WHERE del=1 AND course_name="P.G" ORDER BY year_of_start ASC';
                                            	  $result_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_academic);
                                            	  $row_academic=mysqli_fetch_array($result_academic);
                                            	  $e_year=$row_academic['year_of_start'];
                                            	  for($i=(date('Y'));$i>=$e_year;$i--)
                                            	  {
                                            	  $a_year=$i.'-'.($i+1);
                                            	  if($pg_academic_year==$a_year)
                                            	  echo '<option value="'.$a_year.'" selected="selected" >'.$a_year.'</option>';
                                            	  else
                                            	  echo  '<option value="'.$a_year.'">'.$a_year.'</option>';
 
                                            	  }
											  
											  $sql_select="SELECT * FROM  basic_setup_academic WHERE course_name='P.G' AND academic_year='$pg_academic_year' AND academic_batch='regular' AND del=1";
											  $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
											  $row_select=mysqli_fetch_array($result_select);
											  $pg_ac_id=$row_select['id'];
											  $pg_from_date=$row_select['from_date'];
											  $pg_to_date=$row_select['to_date'];
											   
											  if($pg_from_date && $pg_from_date!='0000-00-00') $pg_from_date=date('d-m-Y',strtotime($pg_from_date));
											  else $pg_from_date='';
											   
											  if($pg_to_date && $pg_to_date!='0000-00-00') $pg_to_date=date('d-m-Y',strtotime($pg_to_date));
											  else $pg_to_date='';

                                            	?>


                                          </select>
											<input name="pg_ac_id" type="hidden"  id="pg_ac_id" value="<?PHP echo $pg_ac_id ?>" />
                                          </div>
										  
                                          <label for="pg_from_date" class="control-label col-sm-1"> From </label>
										  <div class="col-sm-2"><input name="pg_from_date" type="text" class="form-control calendar" id="pg_from_date" value="<?PHP echo $pg_from_date ?>" /></div> 
                                          <label for="pg_to_date" class="control-label col-sm-1"> To </label>
										  <div class="col-sm-1"><input name="pg_to_date" type="text" class="form-control calendar" id="pg_to_date" value="<?PHP echo $pg_to_date ?>" /></div>
										  
                                          <label for="member_name" class="control-label col-sm-2 edit_hidden">Odd/Even Semester</label>
                                          <div class="col-sm-3 edit_hidden">
                                            <input name="pg_odd_even_sem" type="radio" value="1" <?PHP if($pg_odd_even_sem==1) echo 'checked="checked"'; ?> />
                                              Odd
                                              <input name="pg_odd_even_sem" type="radio" value="2" <?PHP if($pg_odd_even_sem==2) echo 'checked="checked"'; ?>/>
                                              Even

                                          </div>
                                      </div>

                                      <div class="form-group ">
                                         <label for="member_name" class="control-label col-sm-2">Exam Academic Year<span class="text-danger" >*</span></label>
                                         <div class="col-sm-3">
                                           <select name="exam_academic_year[]" id="exam_academic_year" class="form-control" multiple>
                                            <?PHP
                                             $sql_academic='SELECT * FROM basic_setup_course_tb WHERE del=1 AND course_name="U.G" ORDER BY year_of_start ASC';
                                              $result_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_academic);
                                              $row_academic=mysqli_fetch_array($result_academic);
                                              $e_year=$row_academic['year_of_start'];
                                              for($i=(date('Y')-1);$i>=$e_year;$i--)
                                              {
                                              $a_year=$i.'-'.($i+1);
                                              if(in_array($a_year,$exam_academic_year_list)==true)
                                              echo '<option value="'.$a_year.'" selected="selected" >'.$a_year.'</option>';
                                              else
                                              echo  '<option value="'.$a_year.'">'.$a_year.'</option>';
                                              }

                                            ?>


                                            </select>

                                         </div>
                                     </div>




								   <div class="form-group "> <label for="address_mobile" class="control-label col-sm-2">Institution Name </label> <div class="col-sm-3"><input name="i_name" type="text" class="form-control" id="i_name" size="30" maxlength="155" value="<?PHP echo $institution_name ?>" /> </div> </div>


								   <div class="form-group "> <label for="address_email" class="control-label col-sm-2"> </label> <div class="col-sm-3"><input name="i_name_2" type="text" class="form-control" id="i_name_2" size="30" maxlength="155" value="<?PHP echo $institution_name_2 ?>" /> </div></div>

                   <div class="form-group ">
                    <label for="username" class="control-label col-sm-2"> Institution Short Name  </label>
                    <div class="col-sm-3">  <input name="i_short_name" type="text" class="form-control" id="i_short_name" size="30" maxlength="155" value="<?PHP echo $institution_short_name ?>" />
                    </div>
                    </div>

                    <div class="form-group ">
                     <label for="username" class="control-label col-sm-2"> Institution Logo   </label>
                     <div class="col-sm-3"> <input name="i_logo" type="file" class="form-control" id="i_logo" />
                       <input name="hd_i_logo" type="hidden"  id="hd_i_logo" value="<?PHP echo $institution_logo ?>" />
                     </div><div class="col-sm-3"><img src="img/global_images/<?PHP echo $institution_logo ?>" height="50" width="70" /></div>
                     </div>

                    <div class="form-group ">
                    <label for="username" class="control-label col-sm-2"> Institution Address  </label>
                    <div class="col-sm-3">  <textarea name="i_address" class="form-control" cols="30" rows="3" id="i_address"><?PHP echo $instution_address ?></textarea>
                    </div>
                    </div>

                    <div class="form-group ">
                    <label for="username" class="control-label col-sm-2"> Institution Phone No.  </label>
                    <div class="col-sm-3"> <input name="i_phone" type="text" class="form-control"  id="i_phone" size="30" maxlength="155" value="<?PHP echo $instution_phone ?>" />
                    </div>
                    </div>

                    <div class="form-group ">
                    <label for="username" class="control-label col-sm-2"> Institution Email ID </label>
                    <div class="col-sm-3"> <input name="i_email" type="text" class="form-control"  id="i_email" size="30" maxlength="255" value="<?PHP echo $instution_email ?>" />
                    </div>
                    </div>





								   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">
                                        	<input name="hd_id" type="hidden" class="input" id="hd_id" value="<?PHP echo $i_id ?>" />

                                              <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>
                                              <button class="btn btn-default" type="reset">Reset</button>
											  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                                          </div>
                                      </div>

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



   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'].$basic_js_details_array['date_picker']; ?>
   <script>
   $(function(){
    $('#exam_academic_year').change(function(){}).multipleSelect({ }); 
	$('.calendar').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0 });
 });
 
 function callAcDate(ctype, acyear)
{
    $("#"+ctype+"_ac_id").val("");
	$("#"+ctype+"_from_date").val("");
	$("#"+ctype+"_to_date").val(""); 
	if(ctype && acyear){
		$.ajax({
			type:"GET",
			url:"academic_more.php?ctype="+ctype+"&acyear="+acyear+"&flag=1",
			cache:false,
			async: false,
			success:function(responseText)
			{ 	
				var obj = JSON.parse(responseText); 
				if(obj[0]==1)
				{ 
					$("#"+ctype+"_ac_id").val(obj[1]);
					$("#"+ctype+"_from_date").val(obj[2]);
					$("#"+ctype+"_to_date").val(obj[3]); 
				} 
			}
		});
	}	
}

 </script>
  </body>
</html>
