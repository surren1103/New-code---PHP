<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
  if($_POST['Submit']=='Promote')
  {
    $form_reset=$_POST['form_reset'];
    if($_SESSION['check_form_submit']!=$form_reset)
    {
    $_SESSION['check_form_submit']=$form_reset;

    	$pr_from_a_year=$_POST['from_a_year'];
    	$pr_to_a_year=$_POST['to_a_year'];
    	$pr_from_class_tmp=explode('___',$_POST['from_class']);
    	$pr_to_class_tmp=explode('___',$_POST['to_class']);
        
        $pr_from_class=$pr_from_class_tmp[0];
        $pr_to_class=$pr_to_class_tmp[0];
        
        $p_from_abatch=$pr_from_class_tmp[1];
        $pr_to_abatch=$pr_to_class_tmp[1];
        


    	$pr_class_from_year=$_POST['class_from_year'];
    	$pr_class_to_year=$_POST['class_to_year'];
    	$pr_c_allow=$_POST['c_allow'];
    	$pr_fail_list=$_POST['fail_list'];
    	$p_count=0;
    	if($pr_from_a_year && $pr_to_a_year && $pr_from_class && $pr_to_class && $p_from_abatch && $pr_to_abatch)
    	{
    	for($p=0;$p<sizeof($pr_class_from_year);$p++)
    	{
        $ftmp=explode('___',$pr_class_from_year[$p]);
        $ttmp=explode('___',$pr_class_to_year[$p]);
    		$p_from_year=$ftmp[0];
      	$p_from_atype=$ftmp[1];
    		$p_to_year=$ttmp[0];
    		$p_to_atype=$ttmp[1];
    		$ref_fail_list=$pr_fail_list[$p];
    		if($pr_c_allow[$p]==1 && $p_from_year && $p_to_year)
    		{
    			$ref_fail_list=str_replace(' ','',$ref_fail_list);
    			$ref_fail_list=strtolower($ref_fail_list);
    			$fail_list=explode(',',$ref_fail_list);

    			$sql="Select A.id, A.register_no, B.id, B.student_activity, B.academic_type, B.student_boarding, B.student_transport  from student_profile_tb as A inner join student_academic_tb as B on A.id=B.s_id where A.course_id='$pr_from_class' AND B.course_id='$pr_from_class' AND B.academic_year='$pr_from_a_year' AND B.current_year='$p_from_year' AND B.academic_type='$p_from_atype' AND B.academic_batch='$p_from_abatch' AND A.releaving_date='0000-00-00' AND B.del=1 AND A.del=1  ORDER BY B.register_no ASC "; 
    		 $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
    		 while(($rows=mysqli_fetch_array($result))!=false)
    		 {
    			 $sid =$rows[0];
    			 $regno =$rows[1];
    			 $aid =$rows[2];
    			 $activity  =$rows[3];
    			 $academic_type  =$rows[4];
    			 $student_boarding  =$rows[5];
    			 $student_transport  =$rows[6];
    			 if(in_array(strtolower($regno),$fail_list)==false)
    			 {
    			 $promote_year=$p_to_year;
    			 $sql_check="SELECT * FROM student_academic_tb WHERE s_id='$sid' AND academic_year='$pr_to_a_year' AND academic_batch='$pr_to_abatch' AND del=1";
    			 $result_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_check);
    			 if(mysqli_num_rows($result_check)==0)
    			 {
    				 $pr_result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO student_academic_tb (s_id, course_id, register_no,  academic_year, academic_batch,   current_year, student_activity, academic_type, student_boarding, student_transport, created_dt, created_ip, created_by ) VALUES ('$sid',  '".$pr_to_class."',  '".$regno."', '".$pr_to_a_year."', '".$pr_to_abatch."', '".$promote_year."', '".$activity."',  '".$p_to_atype."',  '".$student_boarding."',  '".$student_transport."',  '$a_user_dt', '$a_user_ip', '$a_username')");
    				 if($pr_result)
    				 $p_count++;
    			 }
    		   }
    		 }
    		}
    	}
    	}
    if($result)
    {
    $log_object=array($url_ref,'Promote','Successful',$pr_from_class,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
    insert_log($log_object);
    $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> '.$p_count.' student(s) are promoted...</div>';
    }
    else
    {

     ////////////Update Log///////////////
    $log_object=array($url_ref,'Promote','Unsuccessful',$pr_from_class,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
    insert_log($log_object);
    $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Please try later..</div>';

    }



    }
  }


  $ref_from_a_year=$_POST['from_a_year'];
  $ref_to_a_year=$_POST['to_a_year'];
  $ref_from_class=$_POST['from_class'];
  $ref_to_class=$_POST['to_class'];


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
                     <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post"  >


                         <div class="form-group ">
                             <label for="from_a_year" class="control-label col-sm-2">From Academic<span class="text-danger" >*</span></label>
                             <div class="col-sm-3">
                               <select name="from_a_year" id="from_a_year" onchange="<?PHP if($ref_from_class) echo "from_class.value='';"; ?>to_a_year.value=''; this.form.submit();" class="form-control">
                              <option value="">Academic</option>
                              <?PHP
                              $final_from_academic='';
                              $final_from_course='';
                              $academic_year_ref='';
                              $to_academic_year='';
                              $to_ayear_list=array();
                              $sql_academic='SELECT DISTINCT(academic_year) FROM student_academic_tb WHERE del=1  AND academic_year!=""  ORDER BY academic_year DESC';
                              $result_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_academic);
                              while(($row_academic=mysqli_fetch_array($result_academic))!=false)
                              {
                              $a_year=$row_academic['academic_year'];

                              if($ref_from_a_year== $a_year)
                              {
                                $final_from_academic=$a_year;
                                $tyr=substr($a_year,-4);
                                $academic_year_ref=$tyr.'-'.($tyr+1);
                                echo '<option value="'.$a_year.'" selected="selected" >'.$a_year.'</option>';
                                if(sizeof($to_ayear_list)==0)
                                $to_ayear_list[]=$academic_year_ref;
                              }
                              else
                              echo '<option value="'.$a_year.'" >'.$a_year.'</option>';
                              
                              
                              $to_ayear_list[]=$a_year;

                              }
                              
                              foreach($to_ayear_list as $a_year){
                                   if($ref_to_a_year== $a_year || ($ref_to_a_year=='' && $academic_year_ref==$a_year))
                                  { 
                                   $to_academic_year.='<option value="'.$a_year.'" selected="selected" >'.$a_year.'</option>';
                                  }
                                  else
                                   $to_academic_year.='<option value="'.$a_year.'" >'.$a_year.'</option>'; 
                              }
                              
                              
                              
                              ?>
                                </select>
                             </div>
                             <label   class="control-label col-sm-2">To Academic<span class="text-danger" >*</span></label>
                             <div class="col-sm-3"><select class="form-control" name="to_a_year" id="to_a_year" ><option value="">Academic</option><?PHP echo $to_academic_year ?></select>
                             </div>
                         </div>

<?PHP if($final_from_academic){

?>


  <div class="form-group ">
      <label for="from_class" class="control-label col-sm-2">From Course<span class="text-danger" >*</span></label>
      <div class="col-sm-3">
        <select name="from_class" id="from_class" onchange="this.form.submit()" class="form-control">
        <option value="">Class</option>
        <?PHP
            $to_course_label='';
            $final_course_duration=0;
            $course_name_ref_label='';
            $final_course_type='';
            $final_to_class_list='';
            $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 ORDER BY c_order ASC';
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
            $cls_selected=0;
            if( $ref_from_class==$c_id.'___regular' )
            {
              $final_from_course=$c_id;
              $course_name_ref_label=$ref_course_name;
              $final_course_duration=$course_duration;
              $final_course_type='regular';
              echo '<option value="'.$c_id.'___regular" selected="selected">'.$degree_name. $department_name.' (Regular)</option>';
              $to_course_label=$degree_name. $department_name.' (Regular)';
              $cls_selected=$c_id.'___regular';
            }
            else
            echo '<option value="'.$c_id.'___regular">'.$degree_name.$department_name.' (Regular)</option>';
                
            if($ref_course_name=='U.G'){ 
                if( $ref_from_class==$c_id.'___additional' )
                {
                  $final_from_course=$c_id;
                  $course_name_ref_label=$ref_course_name;
                  $final_course_duration=$course_duration;
                  $final_course_type='additional';
                  echo '<option value="'.$c_id.'___additional" selected="selected">'.$degree_name. $department_name.' (Additional)</option>';
                  $to_course_label=$degree_name. $department_name.' (Additional)';
                  $cls_selected=$c_id.'___additional';
                }
                else
                echo '<option value="'.$c_id.'___additional">'.$degree_name.$department_name.' (Additional)</option>'; 
             }
             
             if($cls_selected!=0){
                 $final_to_class_list.='<option value="'.$c_id.'___regular" '.($cls_selected==$c_id.'___regular'?'selected':'').' >'.$degree_name. $department_name.' (Regular)</option>';
                 if($ref_course_name=='U.G')
                 $final_to_class_list.='<option value="'.$c_id.'___additional" '.($cls_selected==$c_id.'___additional'?'selected':'').' >'.$degree_name. $department_name.' (Additional)</option>';
             }
            }
        ?>
          </select>
      </div>
      <label   class="control-label col-sm-2">To Course<span class="text-danger" >*</span></label>
      <div class="col-sm-3"><select class="form-control" name="to_class" id="to_class" ><?PHP echo $final_to_class_list ?></select>
      </div>
  </div>

<?PHP if($final_from_course && $final_course_duration && $final_course_type){ ?>

      <div class="form-group ">
        <div class="col-sm-offset-2 col-sm-8">
        <table border="0" cellpadding="5" cellspacing="0" class="table table-bordered">
        	<tr  bgcolor="#F4F4F4">
        	<td height="10%" width="80"  ><strong>Promote</strong></td>
        	<td width="20%"  ><strong>From Year</strong></td>
        	<td width="20%"  ><strong>To Year</strong></td>
        	<td width="50%"  ><strong>Fails</strong></td>
        </tr>
        <?PHP
        $y=0;
        $year_list=array();
        for($i=1;$i<=$final_course_duration;$i++)
        {
        	$year_list[$i]=convertNYear($i,$course_name_ref_label).' Year';
        }
        $tmp_class_from_year=array();
        $tmp_class_to_year=array();
        $tmp_c_allow=array();
        $tmp_fail_list=array();

        if($_SERVER["REQUEST_METHOD"]=="POST" && $_POST['Submit']=='Promote')
        {
        $tmp_class_from_year=$_POST['class_from_year'];
        $tmp_class_to_year=$_POST['class_to_year'];
        $tmp_c_allow=$_POST['c_allow'];
        $tmp_fail_list=$_POST['fail_list'];
        }

        for($i=1;$i<$final_course_duration;$i++)
        {
        $ftmp=$i;
        $ttmp=$i+1;
        if($tmp_class_from_year[$y])
        $ftmp=$tmp_class_from_year[$y];
        if($tmp_class_to_year[$y])
        $ttmp=$tmp_class_to_year[$y];
        $from_year='<select name="class_from_year[]" id="class_from_year[]" class="form-control" >';
        $to_year='<select name="class_to_year[]" id="class_to_year[]" class="form-control" >';
        foreach($year_list as $yid => $ylabel)
        {

        	if($ftmp==$yid.'___regular')
        	$from_year.='<option value="'.$yid.'___regular" selected>'.$ylabel.' (Regular)</option>';
        	else
        	$from_year.='<option value="'.$yid.'___regular">'.$ylabel.' (Regular)</option>';

        	if($ttmp==$yid.'___regular')
        	$to_year.='<option value="'.$yid.'___regular" selected>'.$ylabel.' (Regular)</option>';
        	else
        	$to_year.='<option value="'.$yid.'___regular">'.$ylabel.' (Regular)</option>';


        	if($ftmp==$yid.'___additional')
        	$from_year.='<option value="'.$yid.'___additional" selected>'.$ylabel.' (Additional)</option>';
        	else
        	$from_year.='<option value="'.$yid.'___additional">'.$ylabel.' (Additional)</option>';

        	if($ttmp==$yid.'___additional')
        	$to_year.='<option value="'.$yid.'___additional" selected>'.$ylabel.' (Additional)</option>';
        	else
        	$to_year.='<option value="'.$yid.'___additional">'.$ylabel.' (Additional)</option>';


        	if($ftmp==$yid.'___break')
        	$from_year.='<option value="'.$yid.'___break" selected>'.$ylabel.' (Break)</option>';
        	else
        	$from_year.='<option value="'.$yid.'___break">'.$ylabel.' (Break)</option>';

        	if($ttmp==$yid.'___break')
        	$to_year.='<option value="'.$yid.'___break" selected>'.$ylabel.' (Break)</option>';
        	else
        	$to_year.='<option value="'.$yid.'___break">'.$ylabel.' (Break)</option>';

        }
        $from_year.='</select>';
        $to_year.='</select>';


        echo '	<tr >
        	<td height="35" valign="top"><input type="checkbox" name="c_allow['.$y.']" value="1" '.($tmp_c_allow[$y]==1?"checked":"").'></td>
        	<td  valign="top">'.$from_year.'</td>
        	<td  valign="top">'.$to_year.'</td>
        	<td  valign="top"><textarea name="fail_list[]" id="fail_list[]" class="form-control">'.$tmp_fail_list[$y].'</textarea></td>
        </tr>';
        $y++;
        }
        ?>

        </table>
       </div>
       </div>




      <div class="form-group"  id="f_status">
                             <div class="col-sm-offset-2 col-sm-10">
                                 <button class="btn btn-lg  btn-danger" name="Submit" type="submit" value="Promote">Promote</button>
           <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                             </div>
                         </div>
<?PHP } } ?>
                     </form>
                 </div>
 <?PHP   echo $report ?>
  </div>
         </section></div>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span>
   <?PHP   echo $basic_js_details_array['basic']; ?>

  </body>
</html>
