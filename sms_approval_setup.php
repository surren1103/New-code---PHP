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


    $aid=$_POST['aid'];
    $a_enable=$_POST['a_enable'];
    for($i=0;$i<sizeof($aid);$i++)
    {
      if($aid[$i])
      {
      $sql="UPDATE sms_config_tb SET
      c_status='".$a_enable[$i]."',
      updated_dt='$a_user_dt',
      updated_ip='$a_user_ip',
      updated_by='$a_username'
      WHERE
      id='".$aid[$i]."' ";
      $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
      }
    }
  if($result)
  {
  ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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
                    <header class="panel-heading"> Config </header>
                       <div class="panel-body">

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >



                <?PHP 
                $filter_string=array(
                'Staff' => ' AND c_title LIKE "Staff%"',
                'Student' => ' AND c_title LIKE "Student%"',
				'Hostel' => ' AND c_title LIKE "Hostel%"',
                'Others' => ' AND c_title NOT LIKE "Staff%" AND c_title NOT LIKE "Student%" AND c_title NOT LIKE "Hostel%"');
                $count=0;
                $rcount=0;
                foreach($filter_string as $src_label => $src_str)
                {

                $sql_c_academic='SELECT * FROM sms_config_tb WHERE del=1 '.$src_str;
               $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
               if(mysqli_num_rows($result_c_academic)>0)
               {
               echo '<div class="form-group ">
               <h4 class="col-sm-3"><label>
               <input   type="checkbox"  value="1" onclick="callCheckall(this.checked,'.$rcount.')" /> &nbsp; '.$src_label.'</label></h4>';
                $scount=0;
               while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
               {
                 $id=$row_c_academic['id'];
                 $c_title=$row_c_academic['c_title'];
                 $c_status=$row_c_academic['c_status'];
                 $app='';
                 if($c_status==1)
                 $app='checked';


          if($scount%4==0)
          echo '</div><div class="form-group">'; $scount++;
                 echo '
                       <div class="col-sm-3">
                       <label>
                       <input name="a_enable['.$count.']" type="checkbox" class="cgroup_'.$rcount.'"  value="1" '.$app.' />
                       <input name="aid['.$count.']" type="hidden"  value="'.$id.'"/> '.$c_title.'</label>
                       </div> ';
               		$count++;
               }
               echo '</div>';
               $rcount++;
               }
               }
               ?>





								   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>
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



   <?PHP   echo $basic_js_details_array['basic']; ?>
<script>
function callCheckall(c_status,gid)
{
     $(".cgroup_"+gid).prop("checked", c_status);
}
//////////////////////////Row Add//////////////////////////
function subject_addRow()
     {
          var tbl = document.getElementById('mySampleTable');
          var lastRow = tbl.rows.length;
          var iteration = lastRow;
          var row = tbl.insertRow(lastRow);
		  var i=iteration-1;
		  var cellTwo = row.insertCell(0);
	      var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
      el.name = 'act_order[]';
		  el.id = 'act_order[]';
		  el.value =iteration;
		  cellTwo.appendChild(el);


		  var cellTwo = row.insertCell(1);
	    var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
      el.name = 'act_name[]';
		  el.id = 'act_name[]';
		  cellTwo.appendChild(el);

		  var cellTwo = row.insertCell(2);
	    var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
      el.name = 'act_sname[]';
		  el.id = 'act_sname[]';
		  cellTwo.appendChild(el);

		  var cellTwo = row.insertCell(3);
	    var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
      el.name = 'sact_name[]';
		  el.id = 'sact_name[]';
		  cellTwo.appendChild(el);

      var cellTwo = row.insertCell(4);

 }

</script>
  </body>
</html>
