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


    $t_t_margin_fpage=$_POST['t_margin_fpage'];
    $t_t_margin_spage=$_POST['t_margin_spage'];
    $t_qr_top=$_POST['qr_top'];
    $t_qr_left=$_POST['qr_left'];
    $t_reg_top=$_POST['reg_top'];
    $t_reg_left=$_POST['reg_left'];
    $t_right_width=$_POST['right_width'];
    $t_shaded_per=$_POST['shaded_per'];

    $t_t_margin_fpage=addslashes($t_t_margin_fpage);
    $t_t_margin_spage=addslashes($t_t_margin_spage);
    $t_qr_top=addslashes($t_qr_top);
    $t_qr_left=addslashes($t_qr_left);
    $t_reg_top=addslashes($t_reg_top);
    $t_reg_left=addslashes($t_reg_left);
    $t_right_width=addslashes($t_right_width);
    $t_shaded_per=addslashes($t_shaded_per);


    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE cia_sheet_config SET
    t_margin_fpage='".$t_t_margin_fpage."',
    t_margin_spage='".$t_t_margin_spage."',
    qr_top='".$t_qr_top."',
    qr_left='".$t_qr_left."',
    reg_top='".$t_reg_top."',
    reg_left='".$t_reg_left."',
    right_width='".$t_right_width."',
    shaded_per='".$t_shaded_per."',
    updated_dt='$a_user_dt',
    updated_ip='$a_user_ip',
    updated_by='$a_username'
    WHERE
    id='1' ");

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
                       <div class="panel-body">

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >



                <?PHP 

                $sql_c_academic='SELECT * FROM cia_sheet_config WHERE id=1';
                $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
                $row_c_academic=mysqli_fetch_array($result_c_academic);
                $f_t_margin_fpage=$row_c_academic['t_margin_fpage'];
                $f_t_margin_spage=$row_c_academic['t_margin_spage'];
                $f_qr_top=$row_c_academic['qr_top'];
                $f_qr_left=$row_c_academic['qr_left'];
                $f_reg_top=$row_c_academic['reg_top'];
                $f_reg_left=$row_c_academic['reg_left'];
                $f_right_width=$row_c_academic['right_width'];
                $f_shaded_per=$row_c_academic['shaded_per'];


               ?>


            <div class="form-group "><h3 class="col-sm-12"> Design </h3>
             <label for="t_margin_fpage" class="control-label col-sm-2">Page 1 Top  </label> <div class="col-sm-2"><div class="input-group m-bot15"><input class="form-control" id="t_margin_fpage" name="t_margin_fpage"  maxlength="4"  type="text" value="<?PHP echo $f_t_margin_fpage ?>" placeholder="Top Space"required  /><span class="input-group-addon">px</span>
           </div> </div> </div>

            <div class="form-group "> <label for="t_margin_spage" class="control-label col-sm-2">Page 2 Top  </label> <div class="col-sm-2"><div class="input-group m-bot15"><input class="form-control" id="t_margin_spage" name="t_margin_spage"  maxlength="4"  type="text"  value="<?PHP echo $f_t_margin_spage ?>" placeholder="Top Space" required /><span class="input-group-addon">px</span>
          </div> </div> </div>

            <div class="form-group "> <label  class="control-label col-sm-2">QR Top & Left </label> <div class="col-sm-2"><div class="input-group m-bot15"><input class="form-control" id="qr_top" name="qr_top"  maxlength="4"  type="text"  value="<?PHP echo $f_qr_top ?>" placeholder="Top" required /><span class="input-group-addon">px</span>
          </div> </div> <div class="col-sm-2"><div class="input-group m-bot15"><input class="form-control" id="qr_left" name="qr_left"  maxlength="4"  type="text"  value="<?PHP echo $f_qr_left ?>" placeholder="Left" required /><span class="input-group-addon">px</span>
          </div> </div>  </div>

            <div class="form-group "> <label  class="control-label col-sm-2">Register No. Top & Left </label> <div class="col-sm-2"><div class="input-group m-bot15"> <input class="form-control" id="reg_top" name="reg_top"  maxlength="4"  type="text"  value="<?PHP echo $f_reg_top ?>" placeholder="Top" required /> <span class="input-group-addon">px</span>
          </div> </div> <div class="col-sm-2"><div class="input-group m-bot15"><input class="form-control" id="reg_left" name="reg_left"  maxlength="4"  type="text"  value="<?PHP echo $f_reg_left ?>" placeholder="Left" required /><span class="input-group-addon">px</span>
          </div> </div>  </div>


            <div class="form-group "> <label for="right_width" class="control-label col-sm-2">Right Width  </label> <div class="col-sm-2"><div class="input-group m-bot15"><input class="form-control" id="right_width" name="right_width"  maxlength="4"  type="text"  value="<?PHP echo $f_right_width ?>" placeholder="Width" required />
            <span class="input-group-addon">px</span>
          </div> </div> </div>


            <div class="form-group ">
            <h3 class="col-sm-12"> Reader </h3>
            <label for="shaded_per" class="control-label col-sm-2">Shaded Percentage  </label> <div class="col-sm-2">
            <div class="input-group m-bot15">
            <input class="form-control" id="shaded_per" name="shaded_per"  maxlength="4"  type="text"  value="<?PHP echo $f_shaded_per ?>" placeholder="Shaded %" required />
            <span class="input-group-addon">%</span>
          </div>
        </div> </div>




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
