<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
/*** F5 ****/
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
/*** F5 ****/

}//f5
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
    <style>
    .shide{ display:none; }
    </style>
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
			   <!-- Popup message-->
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                     <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
<div class="row">
        <?PHP //////////////////////////////// Event Creation ////////////////////////////// ?>
        <div class="col-sm-12 student_container">
        <section class="panel">
        <header class="panel-heading">
          </header>
        <div class="form">
        <div class="form-group ">
        <label for="group_title" class="control-label col-sm-2">
           Title    <span class="text-danger" >*</span>    </label>
        <div class="col-sm-5">
        <input name="group_title" type="text" class="form-control" id="group_title"  maxlength="155" />
        </div>
        </div>

        <div class="form-group ">
        <label class="control-label col-sm-2">
          Category  <span class="text-danger" >*</span>
        </label>
        <div class="col-sm-8">
        <label> <input type="radio" name="group_cat" value="1"  checked/> &nbsp; Academic &nbsp; </label>
        <label> <input type="radio" name="group_cat" value="2"  /> &nbsp; Sports &nbsp; </label>
        <label> <input type="radio" name="group_cat" value="3"  /> &nbsp; Finearts &nbsp; </label>
        <label> <input type="radio" name="group_cat" value="4"  /> &nbsp; Association &nbsp; </label>
        <label> <input type="radio" name="group_cat" value="5"  /> &nbsp; Others &nbsp; </label>
        </div>
        </div>

        <div class="form-group ">
        <label for="gropu_title" class="control-label col-sm-2">
           Members    <span class="text-danger" >*</span>    </label>
        <div class="col-sm-4">
        <textarea name="master_list" class="form-control" id="master_list"></textarea>
        </div>
        </div>

        <div class="form-group ">
        <label class="control-label col-sm-2">
         Website
        </label>
        <div class="col-sm-2">
        <label> <input type="checkbox" name="web_view" value="1" checked="checked" /> &nbsp; Yes &nbsp;
        </div>
        </div>


        <div class="form-group " >
                    <div class="col-sm-8">
                    <p class="text-danger" id="report_span"></p>
          <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="o_mySampleTable">
           <tr bgcolor="#CCCCCC">
           <td width="5%" >S.No.</td>
           <td width="30%" >Designation</td>
           <td width="25%" >Register No.</td>
           <td width="20%">Period From</td>
           <td width="20%">Period To</td>
           </tr>


        <tr>
        <td height="30" valign="middle" nowrap="nowrap" ><label>1</label></td>
        <td valign="middle" nowrap="nowrap"><input name="d_name[]" type="text" class="form-control" id="d_name[]" size="20" maxlength="155" /> </td>
        <td valign="middle" nowrap="nowrap"><select name="d_rno[]" id="d_rno[]" class="form-control"></select></td>
        <td valign="middle" nowrap="nowrap"><input name="f_date[]" type="text" class="form-control calendar" id="f_date[]" size="20" maxlength="10" /> </td>
        <td valign="middle" nowrap="nowrap"><input name="t_date[]" type="text" class="form-control calendar" id="t_date[]" size="20" maxlength="10" /> </td>
        </tr>
         </table>
        </div>
        <div class="col-sm-8 text-right">
          <input name="button3" type="button" class="btn btn-sm btn-info"  onclick="o_addRow()"  value="+" />
     <input name="button3" type="button" class="btn btn-sm btn-info"  onclick="o_removeRow()"  value="-" />
        </div>
       </div>



       <div class="form-group " >
       <div class="col-sm-offset-2 col-sm-10 padding-tb15">
             <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Submit">Save</button>
             <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
       </div>
      </div>











        </div>

        </section>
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



   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_time_picker'];?>
<script>


//////////////////////////Overview Row Add//////////////////////////
function o_addRow()
{
  var tbl = document.getElementById('o_mySampleTable');
  var lastRow = tbl.rows.length;

  var iteration = lastRow;
  var row = tbl.insertRow(lastRow);
  row.style.verticalAlign ='top';

  var i=iteration-1;
  var cellTwo = row.insertCell(0);
  cellTwo.innerHTML = iteration;

  var cellTwo = row.insertCell(1);
  cellTwo.innerHTML= '<input name="d_name[]" type="text" class="form-control" id="d_name[]" size="20" maxlength="155" />';

  var cellTwo = row.insertCell(2);
  cellTwo.innerHTML= '<select name="d_rno[]" id="d_rno[]" class="form-control"></select>';

  var cellTwo = row.insertCell(3);
  cellTwo.innerHTML= '<input name="f_date[]" type="text" class="form-control calendar" id="f_date[]" size="20" maxlength="10" />';

  var cellTwo = row.insertCell(4);
  cellTwo.innerHTML= '<input name="t_date[]" type="text" class="form-control calendar" id="t_date[]" size="20" maxlength="10" />';

 }
   /////////////////////Overview Remove Row////////////////////////////
      function o_removeRow()
     {

          // grab the element again!
          var tbl = document.getElementById('o_mySampleTable');
          // grab the length!
          var lastRow = tbl.rows.length;
          // delete the last row if there is more than one row!
		  	var r=confirm("Confirm to remove last row!");
			if (r==true)
			  {
          if (lastRow > 2)
            tbl.deleteRow(lastRow - 1);
          }
     }// JavaScript Document



</script>
  </body>
</html>
