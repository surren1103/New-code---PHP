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
$dept_name_ref=$_POST['dept_name_ref'];
$user_name_ref=$_POST['user_name_ref'];
$form_reset=$_POST['form_reset'];
if($_SESSION['check_form_submit']!=$form_reset)
{
  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['Submit']=='Save' && $dept_name_ref && $user_name_ref)
  {
   
  $f_r_id=$_POST['r_id'];
  $t_dept_staff=$_POST['dept_staff'];
  $t_dept_hod=$_POST['dept_hod'];
  $t_dept_student=$_POST['dept_student'];
  $t_dept_pg=$_POST['dept_pg'];
  $t_dept_internship=$_POST['dept_internship'];
  $t_course=$_POST['course_id'];
  
  $f_r_id=addslashes($f_r_id);
  $user_name_ref=addslashes($user_name_ref);
  $dept_name_ref=addslashes($dept_name_ref);
  $f_dept_head=addslashes($f_dept_head);
  //$f_dept_staff=addslashes(implode(',',$t_dept_staff));
  $f_dept_staff = addslashes(implode(',', $t_dept_staff ?? []));
  $f_dept_hod=addslashes(implode(',',$t_dept_hod));
  //$f_dept_student=addslashes(implode(',',$t_dept_student));
  $f_dept_student=addslashes(is_array($t_dept_student) ? implode(',',$t_dept_student) : (string)$t_dept_student);
  //$f_dept_pg=addslashes(implode(',',$t_dept_pg));
  $f_dept_pg = addslashes(implode(',', $t_dept_pg ?? []));
  //$f_course=addslashes(implode(',',$t_course));
  $f_course=addslashes(implode(',',(array)$t_course));
  //$f_dept_internship=addslashes(implode(',',$t_dept_internship));
  $f_dept_internship = addslashes(implode(',', $t_dept_internship ?? []));
  if($f_r_id && is_numeric($f_r_id))
  {
    $sql_query='UPDATE dept_authentication SET
	dept_id= "'.$dept_name_ref.'",
	user_id="'.$user_name_ref.'",
	dept_staff="'.$f_dept_staff.'",
	dept_hod="'.$f_dept_hod.'",
	dept_student="'.$f_dept_student.'",
	dept_pg="'.$f_dept_pg.'",
	dept_intern="'.$f_dept_internship.'",
	course_id="'.$f_course.'",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$f_r_id.'"';
	$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  else{
    $sql_query="INSERT INTO dept_authentication(dept_id, user_id, dept_hod, dept_staff, dept_student, dept_pg, dept_intern, course_id, created_dt, created_ip, created_by) VALUES 
    ('$dept_name_ref', '$user_name_ref', '$f_dept_hod', '$f_dept_staff', '$f_dept_student', '$f_dept_pg', '$f_dept_internship', '$f_course', '$a_user_dt', '$a_user_ip', '$a_username') ";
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
                
                        $sql_section_region='SELECT * FROM  web_account_setup WHERE del=1 AND member_id!="iGrapix" ORDER BY member_id ASC';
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
                    		 $dept_auth=mysqli_fetch_assoc(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, user_id, dept_id, dept_hod, dept_staff, dept_student, dept_intern, dept_pg, course_id FROM  dept_authentication WHERE del=1 AND user_id="'.$p_id.'"'));
                    		 if($dept_name_ref=='')
                    		 $dept_name_ref=$dept_auth['dept_id'];
                    		 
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
              <label for="dept_name_ref" class="control-label col-sm-2">Department <span class="text-danger" >*</span></label>
              <div class="col-sm-3">
                  <select name="dept_name_ref"  class="form-control" id="dept_name_ref"    onchange="this.form.submit()" >
                      <option value="">--Select department--</option>
                      <?PHP
            		$r_dept_name='';
            		$r_dept_order='';
            		$r_dept_id='';
                $current_dt=date('Y-m-d');
                $staff_head_opt='';
                $staff_allocate_opt='';
                $staff_allocate_hod_opt=''; 
                $staff_dept_opt=''; 
                 
                
                $dept_staff_list=explode(',',$dept_auth['dept_staff']);
                $dept_hod_list=explode(',',$dept_auth['dept_hod']);
                $dept_student_list=explode(',',$dept_auth['dept_student']);
                $dept_pg_list=explode(',',$dept_auth['dept_pg']);
                $dept_intern_list=explode(',',$dept_auth['dept_intern']);
                $dept_course_list=explode(',',$dept_auth['course_id']);

               $sql_section='SELECT * FROM staff_dept_master WHERE  del=1   ORDER BY d_order ASC';
               $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
               while(($row_section=mysqli_fetch_array($result_section))!=false)
               {
                    $dept_id=$row_section['id'];
                    $dept_name=$row_section['name'];
                    $dept_order=$row_section['d_order'];
                    
                    $dept_name=stripslashes($dept_name);
                    
                    if(stripslashes($dept_name_ref)==$dept_id)
                    {
                    $r_dept_name=$dept_name;
                    $r_dept_order=$dept_order;
                    $r_dept_id=$dept_id;
                    echo '<option value="'.$dept_id.'" selected="selected" >'.$dept_name.'</option>';
                    }
                    else
                    echo '<option value="'.$dept_id.'" >'.$dept_name.'</option>';
                    
                    if(in_array($dept_id,$dept_student_list)==true) 
                    $staff_dept_opt.='<option value="'.$dept_id.'" selected="selected" >'.$dept_name.'</option>'; 
                    else
                    $staff_dept_opt.='<option value="'.$dept_id.'" >'.$dept_name.'</option>';
                    
                    if($dept_name_ref)
                    {
                      $sql_staff="SELECT DISTINCT(A.id), A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date>'$current_dt') AND B.del=1  AND B.is_academic=1 AND B.department='$dept_id'  AND (B.to_date>'$current_dt' OR B.to_date='0000-00-00') ORDER BY A.staff_id ASC";
                      $result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
                      if(mysqli_num_rows($result_staff)>0){
                        $staff_allocate_tmp='';
                        $staff_allocate_tmp1='';
                        while(($row_staff=mysqli_fetch_array($result_staff))!=false)
                        {
                          $st_id=$row_staff['id'];
                          $staff_id=$row_staff['staff_id'];
                          $name_title=$row_staff['staff_title'];
                          $staff_name=$row_staff['staff_name'];
                          $staff_initial=$row_staff['staff_initial'];
                          $st_label=stripslashes(trim($staff_id." | ".$name_title.'. '.$staff_name.' '.$staff_initial));
                          if(in_array($st_id,$dept_staff_list)==true){
                          $staff_allocate_tmp.='<option value="'.$st_id.'" selected>'.$st_label.'</option>';
                          
                          }
                          else {
                          $staff_allocate_tmp.='<option value="'.$st_id.'">'.$st_label.'</option>';
                          
                          }
                          
                        } 
                        $staff_allocate_opt.='<optgroup label="'.$dept_name.'">'.$staff_allocate_tmp.'</optgroup>';
                        
                      }
                      
                      $sql_hod="SELECT DISTINCT(A.id), A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date>'$current_dt') AND B.del=1  AND B.is_academic=1 AND B.department='$dept_id'  AND (B.to_date>'$current_dt' OR B.to_date='0000-00-00') ORDER BY A.staff_id ASC";
                      $result_hod=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_hod);
                      if(mysqli_num_rows($result_hod)>0){
                        $staff_allocate_tmp1='';
                        while(($row_hod=mysqli_fetch_array($result_hod))!=false)
                        {
                          $st_id=$row_hod['id'];
                          $staff_id=$row_hod['staff_id'];
                          $name_title=$row_hod['staff_title'];
                          $staff_name=$row_hod['staff_name'];
                          $staff_initial=$row_hod['staff_initial'];
                          $st_label=stripslashes(trim($staff_id." | ".$name_title.'. '.$staff_name.' '.$staff_initial));
                          if(in_array($st_id,$dept_hod_list)==true){
                          $staff_allocate_tmp1.='<option value="'.$st_id.'" selected>'.$st_label.'</option>';
                          
                          }
                          else {
                          $staff_allocate_tmp1.='<option value="'.$st_id.'">'.$st_label.'</option>';
                          
                          }
                          
                        } 
                        $staff_allocate_hod_opt.='<optgroup label="'.$dept_name.'">'.$staff_allocate_tmp1.'</optgroup>';
                        
                      }
                    }
            	}  
            ?>
             </select>
              </div>
          </div>
    <?PHP
    if($r_dept_id )
    {  
    ?>
    <div class="form-group ">
              <label for="dept_hod" class="control-label col-sm-2">Dept HOD <span class="text-danger" >*</span></label>
              <div class="col-sm-4">
                <select name="dept_hod[]" class="form-control" id="dept_hod"> 
                <?PHP echo $staff_allocate_hod_opt ?>
              </select> </div>
    </div>  
    <div class="form-group ">
              <label for="dept_staff" class="control-label col-sm-2">Staffs <span class="text-danger" >*</span></label>
              <div class="col-sm-4">
                <select name="dept_staff[]" class="form-control mcheck" id="dept_staff" multiple> 
                <?PHP echo $staff_allocate_opt ?>
              </select> </div>
    </div> 
    <div class="form-group ">
              <label for="dept_student" class="control-label col-sm-2">U.G <span class="text-danger" >*</span></label>
              <div class="col-sm-4">
                <select name="dept_student[]" class="form-control mcheck" id="dept_student" multiple> 
                <?PHP echo $staff_dept_opt ?>
              </select> </div>
    </div> 
    <div class="form-group ">
              <label for="dept_internship" class="control-label col-sm-2">Internship <span class="text-danger" >*</span></label>
              <div class="col-sm-4">
                <select name="dept_internship[]" class="form-control mcheck" id="dept_internship" multiple> 
                <?PHP 
              $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Internship Department"  AND del!=0 ORDER BY category_order ASC');
              while(($row_section=mysqli_fetch_array($sql_section))!=false)
              {
              $a_id=$row_section['id'];
              $category_name=$row_section['category_name'];
              $department_array[$a_id]=$category_name;
              if(in_array($a_id,$dept_intern_list)==true)
              echo '<option value="'.$a_id.'" selected>'.$category_name.'</option>';
              else
              echo '<option value="'.$a_id.'">'.$category_name.'</option>';
              }

              ?>
              </select> </div>
    </div>
    <div class="form-group ">
              <label for="dept_internship" class="control-label col-sm-2">P.G <span class="text-danger" >*</span></label>
              <div class="col-sm-4">
                <select name="dept_pg[]" class="form-control mcheck" id="dept_pg" multiple> 
                <?PHP 
              $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Department"  AND del!=0 ORDER BY category_order ASC');
              while(($row_section=mysqli_fetch_array($sql_section))!=false)
              {
              $a_id=$row_section['id'];
              $category_name=$row_section['category_name'];
              $department_array[$a_id]=$category_name;
              if(in_array($a_id,$dept_pg_list)==true)
              echo '<option value="'.$a_id.'" selected>'.$category_name.'</option>';
              else
              echo '<option value="'.$a_id.'">'.$category_name.'</option>';
              }

              ?>
              </select> </div>
    </div> 
     <div class="form-group ">
              <label for="course_id" class="control-label col-sm-2">Course <span class="text-danger" >*</span></label>
              <div class="col-sm-4">
                <select name="course_id[]" class="form-control mcheck" id="course_id" multiple>
                
                <?PHP 
              $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM basic_setup_course_tb WHERE del!=0 ORDER BY c_order ASC');
              while(($row_section=mysqli_fetch_array($sql_section))!=false)
              {
              $a_id=$row_section['id'];
              $category_name=$row_section['department_name'];
              $department_array[$a_id]=$category_name;
              if(in_array($a_id,$dept_course_list)==true) 
              echo '<option value="'.$a_id.'" selected="selected">'.$category_name.'</option>';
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

              <a href="authentication_add.php?uid=<?PHP echo $user_name_ref ?>" class="btn btn-success" target="_blank" >Menu Authentication</a>   <a href="dashboard_access.php?uid=<?PHP echo $user_name_ref ?>" class="btn btn-success" target="_blank" >Dashboard Access</a>
          </div>
      </div>


<?PHP } } ?>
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
