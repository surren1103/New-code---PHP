<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

if($_SERVER['REQUEST_METHOD']=='POST')
{ 
$user_name_ref=$_POST['user_name_ref'];
$form_reset=$_POST['form_reset'];
if($_SESSION['check_form_submit']!=$form_reset)
{
  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['Submit']=='Save'  && $user_name_ref)
  {
   
  $f_r_id=$_POST['r_id'];
  $t_event_committee=$_POST['event_committee']; 
  
  $f_r_id=addslashes($f_r_id);
  $user_name_ref=addslashes($user_name_ref); 
  $f_event_committee=addslashes(implode(',',$t_event_committee)); 
  if($f_r_id && is_numeric($f_r_id))
  {
    $sql_query='UPDATE dept_authentication SET
	event_committee= "'.$f_event_committee.'", 
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$f_r_id.'"';
	$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  else{
    $sql_query="INSERT INTO dept_authentication(event_committee, user_id, created_dt, created_ip, created_by) VALUES 
    ('$f_event_committee', '$user_name_ref', '$a_user_dt', '$a_user_ip', '$a_username') ";
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);   
  }

 

  if($result)
  {
  $log_object=array($url_ref,'Update','Successful',$dept_name_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
    $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are Updated...</div>';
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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>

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

          <div class="form-group ">
              <label for="user_name_ref" class="control-label col-sm-2">User <span class="text-danger" >*</span></label>
              <div class="col-sm-3">
                  
                  <select name="user_name_ref"  class="form-control" id="user_name_ref"    onchange="this.form.submit()" >
                      <option value="">--Select user--</option>
                      <?PHP
                        $f_user_list=array(); 
                        $sql_query=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT GROUP_CONCAT( user_id SEPARATOR ',')  FROM dept_authentication WHERE  del=1"));
                        $f_user_list=explode(',',$sql_query[0]);  
                
                        $sql_section_region='SELECT * FROM  web_account_setup WHERE del=1 AND member_id!="iGrapix1" ORDER BY member_id ASC';
                        $result_section_region=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region);
                        $row_count= mysqli_num_rows($result_section_region); 
                        while(($row_section_region=mysqli_fetch_array($result_section_region))!=false)
                        { 
                            $p_id=$row_section_region['id'];
                            $member_id=$row_section_region['member_id'];
                            $member_name=$row_section_region['member_name'];
                            $f_status='';
                            if(in_array($p_id,$f_user_list)==true)
                            $f_status='*';
                            
                            if(stripslashes($user_name_ref)==$p_id) 
                            {
                    		 echo '<option value="'.$p_id.'" selected="selected" >'.$member_id.' ('.$member_name.')'.$f_status.'</option>';  
                    		 $dept_auth=mysqli_fetch_assoc(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, event_committee FROM  dept_authentication WHERE del=1 AND user_id="'.$p_id.'"'));
                    		   
                            }
                    		else
                    		echo '<option value="'.$p_id.'" >'.$member_id.' ('.$member_name.')'.$f_status.'</option>';
                    		
                        } 
                      ?>
                  </select>
                  <input type="hidden" name="r_id" value="<?PHP echo $dept_auth['id']; ?>" />
              </div>
          </div>
          <?PHP if($user_name_ref){ ?>
      
      
    <div class="form-group ">
              <label for="dept_internship" class="control-label col-sm-2">Committee <span class="text-danger" >*</span></label>
              <div class="col-sm-4">
                <select name="event_committee[]" class="form-control mcheck" id="event_committee" multiple> 
                <?PHP 
                $event_committee_list=explode(',',$dept_auth['event_committee']);
              $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  t_committee WHERE   del=1 ORDER BY title ASC');
              while(($row_section=mysqli_fetch_array($sql_section))!=false)
              {
              $a_id=$row_section['id'];
              $category_name=$row_section['title'];  
              if(in_array($a_id,$event_committee_list)==true)
              echo '<option value="'.$a_id.'" selected>'.$category_name.'</option>';
              else
              echo '<option value="'.$a_id.'">'.$category_name.'</option>';
              }

              ?>
              </select> </div>
    </div> 
    <div class="form-group"  id="f_status">
          <div class="col-sm-offset-2 col-sm-10">
              <button class="btn btn-danger btn-lg" name="Submit" type="submit" value="Save">Save</button>
              <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />

                 </div>
      </div>


<?PHP }   ?>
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
<?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down']; ?>
<script>
$(document).ready(function() {
$('.mcheck').multipleSelect({filter: true});
});
</script>
</body>
</html>
