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
    $s_id=$_POST['s_id'];
    $r_id=$_POST['r_id'];
    $trans_yn=$_POST['trans_yn'];
    $trans_number=$_POST['trans_number'];
    for($i=0;$i<sizeof($s_id);$i++){

      $f_s_id=addslashes($s_id[$i]);
      $f_r_id=addslashes($r_id[$i]);
	  
	
	  if(isset( $trans_yn[$i]))
	  $f_trans_yn=1;
	  else
	  $f_trans_yn=0;
	  
	
     // $f_trans_yn=addslashes($trans_yn[$i]);
      $f_trans_number=addslashes($trans_number[$i]);
  
    if($f_s_id)
    {
      if($f_r_id)
      {
        $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE staff_transport SET
                trans_yn= "'.$f_trans_yn.'",
                trans_number= "'.$f_trans_number.'",
                updated_dt= "'.$a_user_dt.'",
                updated_ip= "'.$a_user_ip.'",
                updated_by= "'.$a_username.'"
                where id = "'.$f_r_id.'"');
      }
      else if($f_trans_yn || $f_trans_number ) {
        $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO staff_transport( staff_id, trans_yn, trans_number,  created_dt, created_ip, created_by) VALUES ('$f_s_id', '$f_trans_yn', '$f_trans_number','$a_user_dt', '$a_user_ip', '$a_username')");
      }
    }



  }
  if($result)
  {

  ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful',$st_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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


?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>

  </head>
  <body>
    <section id="container" class="">
        <!--header start-->
        <?PHP   require('header.php'); ?>
        <!--header end-->
        <!--sidebar start-->
           <?PHP   require('sidebar.php'); ?>
        <!--sidebar end-->
        <!--main content start-->
        <section id="main-content">
            <section class=" wrapper">
           <?PHP   echo $breadcrumb_details ;	?>
                <div class="row">
          <?PHP 
          if($bs_sidebar_details !='')
          echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
          else
          echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
           ?>
           <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>
                    <div class="col-lg-12">
            <section class="panel">
                        <div class="panel-body">


            <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >


                 <div class="form-group ">

                                            <div class="col-sm-6">

                                            </div>

                         <div  class="col-sm-6">
                         <ul class="pagination pagination-sm pull-right">
                         <?PHP

                      $sql_section_region="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date > DATE(NOW()) OR releaving_date='0000-00-00') ORDER BY staff_id ASC";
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
                                  <th nowrap width="10%">Staff ID </th>
                                  <th nowrap width="35%">Staff Name </th>
                                 
                                  <th nowrap width="10%">Transport No.</th>
                                 

                                </tr>
                              </thead>
                              <tbody>
      <?PHP 
  $sql_section_region='SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date > DATE(NOW()) OR releaving_date="0000-00-00") ORDER BY staff_id ASC LIMIT '.$start.','.$limit;
  $result_section_region=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region);
  $row_count= mysqli_num_rows($result_section_region);
  if($row_count>0){
  /*$job_category_array=array()
  $sql_cat=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, category_name FROM  edu_setup_tb WHERE category="Category" ORDER BY category_order ASC');
  while(($row_cat=mysqli_fetch_array($sql_cat))!=false)
  {
  $job_id=$row_cat['id'];
  $job_designation=$row_cat['category_name'];
  $job_category_array[$job_id]=stripslashes($job_designation);
  }*/
  $counter=$start;
  while(($row_section_region=mysqli_fetch_array($result_section_region))!=false)
  {
  $s_id=$row_section_region['id'];
  $staff_id=$row_section_region['staff_id'];
  $staff_name=$row_section_region['staff_name'];
  $staff_initial=$row_section_region['staff_initial'];
  $staff_title=$row_section_region['staff_title'];
  $job_category=$row_section_region['job_category'];
  $joined_date=$row_section_region['joined_date'];

  if($joined_date!='0000-00-00' && $joined_date)
  $joined_date=date('d-m-Y',strtotime($joined_date));
  else
  $joined_date='';

  if($staff_title)$staff_title.='. ';
  $staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));

  $sql_cat='SELECT * FROM staff_transport WHERE del=1 AND staff_id="'.$s_id.'"  ';
  $result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
  $rows_cat = mysqli_fetch_array($result_cat);
  $df_id=$rows_cat['id'];
  $trans_yn=$rows_cat['trans_yn'];
  $trans_number=$rows_cat['trans_number'];
  
  if($trans_yn==1)
  $trans_checked=' <input type="checkbox" name="trans_yn['.$counter.']" id="trans_yn['.$counter.']"  value="1"  checked="checked">';
	else
  $trans_checked=' <input type="checkbox" name="trans_yn['.$counter.']" id="trans_yn['.$counter.']"  value="0" >';

 
	 
  echo '<tr class="odd gradeX" >
  <td>'.(++$counter).'</td>
  <td>'.$staff_id.'
  <input name="s_id[]" type="hidden" value="'.$s_id.'" />
  <input name="r_id[]" type="hidden" value="'.$df_id.'" /></td>
  <td>'.($staff_name).'</td>
  
  <td><select name="trans_number[]" class="form-control" ><option value="">-Select-</option>';
  $sql_check="SELECT * FROM transport_tb WHERE  del=1";
$result_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_check);
   while(($row_check=mysqli_fetch_array($result_check))!=false)
												   {			
														$trans_id=$row_check['id'];														
														$trans_no=$row_check['transport_number'];
																												
														if($trans_id==$trans_number)
														echo '<option value="'.$trans_id.'" selected>'.stripslashes($trans_no).'</option>';
														else
														echo '<option value="'.$trans_id.'">'.stripslashes($trans_no).'</option>';
														
												 }
  
  
  echo '</select></td>

  </tr>';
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
                              <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111) ?>" />
                        </div>  </div>
                 <div class="col-sm-12">
                 <div  class="text-center">
                  <?PHP echo  $pagenation_details[0] ?>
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

  <span id="update_script">  </span> <?PHP   echo $basic_js_details_array['basic'] ?>
   <script>


   </script>

  </body>
</html>
