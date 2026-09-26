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
    $s_id=$_POST['s_id'];
    $r_id=$_POST['r_id'];
    $df_id=$_POST['df_id'];
    $incharge_staff=$_POST['incharge_staff'];
    for($i=0;$i<sizeof($s_id);$i++){

      $f_s_id=addslashes($s_id[$i]);
      $f_r_id=addslashes($r_id[$i]);
	  $f_df_id=addslashes($df_id[$i]);
 
	
     // $f_trans_yn=addslashes($trans_yn[$i]);
      $f_incharge_staff=addslashes($incharge_staff[$i]);
  
    if($f_s_id)
    {
      if($f_df_id)
      {
		
        $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE student_incharge_tb SET
                incharge_staff= "'.$f_incharge_staff.'",
                updated_dt= "'.$a_user_dt.'",
                updated_ip= "'.$a_user_ip.'",
                updated_by= "'.$a_username.'"
                where id = "'.$f_df_id.'"');
                 $url_update_add="Update";
      }
      else if( $f_incharge_staff ) {
		 
        $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO student_incharge_tb( course_id, current_year, incharge_staff,  created_dt, created_ip, created_by) VALUES ('$f_s_id', '$f_r_id', '$f_incharge_staff','$a_user_dt', '$a_user_ip', '$a_username')");
         $url_update_add="Add";
      }
    }



  }
  if($result)
  {

  ////////////Update Log///////////////
  $log_object=array($url_ref,$url_update_add,'Successful',$st_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
  }
  else
  {

   ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Unsuccessful',$st_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Please try again...</div>';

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
	<?PHP    echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>

  </head>
  <body>
    <section id="container" class="">
        <!--header start-->
        <?PHP    require('header.php'); ?>
        <!--header end-->
        <!--sidebar start-->
           <?PHP    require('sidebar.php'); ?>
        <!--sidebar end-->
        <!--main content start-->
        <section id="main-content">
            <section class=" wrapper">
           <?PHP    echo $breadcrumb_details ;	?>
                <div class="row">
          <?PHP 
          if($bs_sidebar_details !='')
          echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
          else
          echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
           ?>
           <div id="top_notification"><div class="top_notification_message"><?PHP  echo $report; ?></div></div>
                    <div class="col-lg-12">
            <section class="panel">
                        <div class="panel-body">


            <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
              <div class="col-sm-12 student_container ">
<div class="row ">
 <div class="col-sm-12">
  <div class="form">       
       <?PHP
$last_sreport='';
$url_1=explode('?',$url_ref);
$url_2=explode('/',$url_1[0]);
$url_3=$url_2[sizeof($url_2)-1];
$sql_last_add="SELECT log_timestamp, log_username FROM log_tb WHERE del=1 AND log_page='".$url_3."' AND log_operation='Add'  ORDER BY log_timestamp DESC LIMIT 0,1";
$result_last_add=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_last_add);
if(mysqli_num_rows($result_last_add)>0)
{
 $row_last_add=mysqli_fetch_array($result_last_add);
 $last_add_date=date("d-m-Y H:i",strtotime($row_last_add[0]));
 $last_add_by=$row_last_add[1];
 $last_sreport.= ' Last Added by <span style="color:#e44">'.ucfirst(strtolower($last_add_by)).'</span> on <span style="color:#e44">'.$last_add_date.'</span>';
}
$sql_last_search="SELECT log_timestamp, log_username FROM log_tb WHERE del=1 AND log_page='".$url_3."' AND log_operation='Update'  ORDER BY log_timestamp DESC LIMIT 0,1";

$result_last_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_last_search);
if(mysqli_num_rows($result_last_search)>0)
{
 $row_last_search=mysqli_fetch_array($result_last_search);
 $last_search_date=date("d-m-Y H:i",strtotime($row_last_search[0]));
 $last_search_by=$row_last_search[1];
 $last_sreport.= ' Last Updated by <span style="color:#e44">'.ucfirst(strtolower($last_search_by)).'</span> on <span style="color:#e44">'.$last_search_date.'</span>';
}
?>
 <div class="form-group " style=" text-align:right;padding-right:20px;">
    <?PHP echo $last_sreport ?>
     </div> 
       </div></div>                
           </div></div>  


                 <div class="form-group ">

                                            <div class="col-sm-6">

                                            </div>

                         <div  class="col-sm-6">
                         <ul class="pagination pagination-sm pull-right">
                         <?PHP 

                      $sql_section_region='SELECT * FROM basic_setup_class WHERE del=1 AND academic_year="'.$academic_year_ref.'"  ORDER BY c_order ASC';
                      $total_pages=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region));
                      $limit=50;
                      $start=0;
                      $page=$_REQUEST['page'];
                      $pagenation_details=call_pagenation($total_pages,$url,$page,$news_link_details,$limit);
                      if($pagenation_details[1])
                      $start=$pagenation_details[1];

                      if(($start+$limit)>$total_pages)
                      $current_count=$total_pages;
                      else
                      $current_count=($start+$limit);
                      if($total_pages>0)
                      echo 'Showing '.($start+1).' to '.($current_count).' of '.$total_pages.' entries';
                      else
                      echo 'Showing 0 to 0 of 0 entries';
                                      ?>
                      </ul>
                                  </div>
                                 </div>

    <div class="form-group ">
                               <div class="col-sm-7">
                            <table class="table table-hover" id="sample_1">
                              <thead>
                                <tr>
                                  <th nowrap width="10%">#</th>
                                  <th nowrap width="10%">Class </th>
                                  <th nowrap width="10%">Section </th>
                                 
                                  <th nowrap width="20%">Class Teacher</th>
                                 

                                </tr>
                              </thead>
                              <tbody>
      <?PHP 
	  
  $sql_section_region='SELECT * FROM basic_setup_class WHERE del=1 AND academic_year="'.$academic_year_ref.'"  ORDER BY c_order ASC LIMIT  '.$start.','.$limit;
  $result_section_region=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region);
  $row_count= mysqli_num_rows($result_section_region);
  if($row_count>0){
  $counter=$start;
  while(($row_section_region=mysqli_fetch_array($result_section_region))!=false)
  {
         $course_id=$row_section_region['id'];
          $course_name=$row_section_region['name'];


   $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT name FROM  basic_setup_section WHERE c_id="'.$course_id.'"  AND del=1 ORDER BY c_order ASC');
         
          while(($row_section=mysqli_fetch_array($sql_section))!=false)
          {
               $r_sec_name=$row_section['name'];
  $sql_cat='SELECT * FROM class_teacher_setup WHERE del=1 AND class="'.$course_id.'" AND section="'.$r_sec_name.'"  ';
  $result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
  $rows_cat = mysqli_fetch_array($result_cat);
  $df_id=$rows_cat['id'];
  $class_teacher=$rows_cat['class_teacher'];
 
              	 
  echo '<tr class="odd gradeX" >
  <td>'.(++$counter).'</td>
  <td> '.$course_name.'
  <input name="s_id[]" type="hidden" value="'.$course_id.'" />
  <input name="r_id[]" type="hidden" value="'.$r_sec_name.'" />
   <input name="df_id[]" type="hidden" value="'.$df_id.'" /></td>
  <td>'.$r_sec_name.'</td>
  
  <td><select name="class_teacher[]" class="form-control" ><option value="">---Select Staff---</option>';
  $sql_check="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date > DATE(NOW()) OR releaving_date='0000-00-00') ORDER BY staff_id ASC";
$result_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_check);
   while(($row_check=mysqli_fetch_array($result_check))!=false)
												   {			
														$trans_id=$row_check['id'];	
														$trans_sid=$row_check['staff_id'];														
														$trans_no=$row_check['staff_name'];
														 $staff_initial=$row_check['staff_initial'];
                                                     $staff_title=$row_check['staff_title'];														
														if($trans_id==$class_teacher)
														echo '<option value="'.$trans_id.'" selected>'.$trans_sid.' - '.$staff_title.' '.stripslashes($trans_no).' '.$staff_initial.'</option>';
														else
														echo '<option value="'.$trans_id.'">'.$trans_sid.' - '.$staff_title.' '.stripslashes($trans_no).' '.$staff_initial.'</option>';
														
												 }
  
  
  echo '</select></td>

  </tr>';
		  }
		  }
 

  }else{
  echo '<tr class="odd gradeX"><td colspan="5">No data available</td> </tr>';
  }
  ?>



                              </tbody>
                            </table>
                          </div>
                          </div>
                          <div class="form-group ">
                        <div class="col-sm-offset-2 col-sm-10 padding-tb15">
                              <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Update">Save</button>
                              <input type="hidden" name="form_reset" value="<?PHP  echo date('His').rand(0000,1111) ?>" />
                        </div>  </div>
                 <div class="col-sm-12">
                 <div  class="text-center">
                  <?PHP  echo  $pagenation_details[0] ?>
                            </div>
                </div>
                </form>
                <?PHP 
              echo $report ?>
              </div>
                    </section>
                    </div>
                  </aside>


                </div>



            </section>
        </section>
        <!--main content end-->
    </section>

  <span id="update_script">  </span> <?PHP    echo $basic_js_details_array['basic'] ?>
   <script>


   </script>

  </body>
</html>