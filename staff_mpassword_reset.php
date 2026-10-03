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
  if($_POST['Submit']=='Go')
  {
    $search_by=$_POST['search_by'];
    $search_input=$_POST['search_input'];
    $search_category=$_POST['search_category'];
    $current_date=date('Y-m-d');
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

    $sql_sub="SELECT id, a_pin FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) $search_input_list ORDER BY staff_id";
    }
    }
    else if($search_by=='category')
    {
    if($search_category=='All')
    $sql_sub="SELECT id, a_pin FROM staff_profile_tb WHERE del=1  AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) ORDER BY staff_id";
    else if($search_category)
    $sql_sub="SELECT id, a_pin FROM staff_profile_tb WHERE del=1 AND job_category='$search_category' AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) ORDER BY staff_id";
    }
    if($sql_sub)
    {
  				$result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
  				$counter=0;
  				$t_count=mysqli_num_rows($result_sub);
  				if($t_count>0)
  				{
  					while(($row_admin=mysqli_fetch_array($result_sub))!=false)
  					{
  					$sid=$row_admin['id'];
  					$a_pin=$row_admin['a_pin'];

  					$temp_password=generate_password(4);

  					$sql_insert="UPDATE staff_profile_tb SET
  					a_pin='$temp_password',
  					updated_dt='$a_user_dt',
  					updated_ip='$a_user_ip',
  					updated_by='$a_username'
  					WHERE id='".$sid."'";
  					$result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_insert);
  					}
  				}
        }
        if($result){
        ///////////////Update Log////////////////
        $bs_post_data=addslashes($search_by.', '.$search_input.', '.$search_category);
        $log_object=array($url_ref,'Reset','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
        insert_log($log_object);
        $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
        }
        else{
        ///////////////Update Log////////////////
        $bs_post_data=addslashes($search_by.', '.$search_input.', '.$search_category);
        $log_object=array($url_ref,'Reset','Unsuccessful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
        insert_log($log_object);
        $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Please try again...</div>';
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
function generate_password( $length = 6 ) {
$chars = "0123456789";
$password = substr( str_shuffle( $chars ), 0, $length );
if(strlen($password)==$length)
return $password;
else
generate_password( $length );
}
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
    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

      <div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                         <div class="modal-dialog">
                             <div class="modal-content">
                                 <div class="modal-header">
                                     <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                                     <h4 class="modal-title">Confirm</h4>
                                 </div>
                                 <div class="modal-body">

                                     Are you confirm to regenerate the pin...

                                 </div>
                                 <div class="modal-footer">
                                     <button data-dismiss="modal" class="btn btn-default" type="button">No</button>
               <input type="hidden" id="confirm" name="confirm" value=""/>
                                     <button class="btn btn-danger" type="submit" value="Go" name="Submit" >Yes</button>
                                 </div>
                             </div>
                         </div>
                     </div>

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
             <div class="form-group "><div class="col-xs-12">
             	<a class="btn btn-sm btn-danger padding_8" data-toggle="modal" href="#myModal2"  >Regenerate</a>
              </div>';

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

   <div class="row"><div class="col-sm-12  padding-tb15">
      <section class="panel">
        <div class="row col-sm-12  padding-tb15">
        <div class="form">
           <div class="col-sm-8">
             <?PHP echo $report ?>
           </div>
        </div>
        </div>
        </section>
        </div></div>
      </div>
    </form>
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


   </script>
  </body>
</html>
