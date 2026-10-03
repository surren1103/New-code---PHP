<?PHP  
session_start();
if(!$_SESSION['empusername_login'] ){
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

  if($_POST['delete']=='Confirm')
  {
  $confirm=$_POST['confirm'];
  $sql_query='UPDATE transport_stopping_tb SET
  	del= "0",
  	updated_dt= "'.$a_user_dt.'",
  	updated_ip= "'.$a_user_ip.'",
  	updated_by= "'.$a_username.'"
  	where id = "'.$confirm.'"';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  if($result)
  {
  $report='<div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are deleted...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Delete','Successful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
  else
  {
  $report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Delete','Unsuccessful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
  }
  else if($_POST['Submit']=='Update')
  {

$b_id=$_POST['b_id'];
$stopping_name=$_POST['stopping_name'];
$stopping_km=$_POST['stopping_km'];
// $stopping_mroute=$_POST['stopping_mroute'];
// $stopping_route=$_POST['stopping_route'];
$stopping_order=$_POST['stopping_order'];
for($d=0;$d<sizeof($stopping_name);$d++)
{

$stopping_name[$d]=addslashes($stopping_name[$d]);
$stopping_km[$d]=addslashes($stopping_km[$d]);
$stopping_mroute[$d]=addslashes($stopping_mroute[$d]);
$stopping_route[$d]=addslashes($stopping_route[$d]);
$stopping_order[$d]=addslashes($stopping_order[$d]);
if($b_id[$d]=='' && $stopping_name[$d]!='')
{
$sql_query="INSERT INTO transport_stopping_tb(stopping_name, stopping_km,  stopping_order,created_dt, created_ip, created_by) VALUES ('$stopping_name[$d]', '$stopping_km[$d]','$stopping_order[$d]','$a_user_dt', '$a_user_ip', '$a_username') ";
}
else
{
$sql_query='UPDATE transport_stopping_tb SET
stopping_order= "'.$stopping_order[$d].'",
stopping_name= "'.$stopping_name[$d].'",
stopping_km= "'.$stopping_km[$d].'",

updated_by= "'.$a_username.'",
updated_ip= "'.$a_user_ip.'",
updated_dt = "'.$a_user_dt.'"
where id ="'.$b_id[$d].'"';
}

$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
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
	<?PHP     echo $basic_style_details_array['basic']; ?>

  </head>

  <body>

  <section id="container" >

      <!--header start-->
      <?PHP     require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP     require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		  <?PHP     echo $breadcrumb_details ?>
              <div class="row">
				<?PHP  
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
         <div id="top_notification"><div class="top_notification_message"><?PHP   echo $report; ?></div></div>

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

            <div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
            <div class="modal-dialog">
            <div class="modal-content">
            <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
            <h4 class="modal-title">Confirm</h4>
            </div>
            <div class="modal-body">

            Are you sure to delete...

            </div>
            <div class="modal-footer">
            <button data-dismiss="modal" class="btn btn-default" type="button">Close</button>
            <input type="hidden" id="confirm" name="confirm" value=""/>
            <button class="btn btn-warning" type="submit" value="Confirm" name="delete" >Confirm</button>
            </div>
            </div>
            </div>
            </div>


    <div class="form-group ">
    <div class="col-sm-10">
<?PHP  

     $subject_details='<table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
    	  <tr bgcolor="#CCCCCC">
		  <td width="2%" nowrap="nowrap" >SNo.</td>
		   <td width="2%" nowrap="nowrap" >Order</td>
          <td width="20%" nowrap="nowrap" >Stopping Name </td>
          <td width="8%" nowrap="nowrap" >KM </td>
          
            <td  width="10%" ></td>
              </tr>';
              
    //  $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="SMRoute"  AND del!=0 ORDER BY category_order ASC');
    //   while(($row_section=mysqli_fetch_array($sql_section))!=false)
    //  {
    //   $s_id=$row_section['id'];
    //   $category_name=$row_section['category_name'];
    //   $category_sname=$row_section['category_sname'];
    //   $stopping_mroute_list.="<option value='$s_id'>".stripslashes($category_name)."</option>";
    //  }   
              
      $sql_section='SELECT * FROM transport_stopping_tb WHERE  del=1  ORDER BY id ASC';
       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
       if((mysqli_num_rows($result_section))==0)
       {

          $subject_details.='<tr>
          <td >1</td>
          <td ><input name="stopping_order[]" type="text" class="form-control" id="stopping_order[]" size="10" /></td>
          <td ><input name="stopping_name[]" type="text" class="form-control" id="stopping_name[]" size="100" /></td>
            <td height="30"><input name="stopping_km[]" type="text" class="form-control" id="stopping_km[]" size="15" /></td>
             
          <td  ></td>
          </tr>';
       }
       else
       {
       $count=0;
    	   while(($row_section=mysqli_fetch_array($result_section))!=false)
    	   {

      		  $id=$row_section['id'];
		      $stopping_name=$row_section['stopping_name'];
    		  $stopping_order=$row_section['stopping_order'];
    		  $stopping_km=$row_section['stopping_km'];
    		  
            
		$subject_details.=' <tr>
		   <td >'.($count+1).'</td>
            <td ><input name="stopping_order[]" type="text" class="form-control" id="stopping_order[]" size="10" value="'.$stopping_order.'" /></td>
             <td ><input name="stopping_name[]" type="text" class="form-control" id="stopping_name[]" size="100" value="'.stripslashes($stopping_name).'" /></td>
             <td height="30"><input name="stopping_km[]" type="text" class="form-control" id="stopping_km[]" size="15" value="'.stripslashes($stopping_km).'" /><input name="b_id[]" type="hidden" class="input" id="b_id[]" size="15" value="'.stripslashes($id).'" /></td>
             
			 <td><a class="btn btn-sm btn-danger padding_8" title="Trash" id="inline_delete_'.$count.'" data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$id.'\'"><i class="icon-trash " ></i></a> </td>
          </tr>';

    		$count++;
    	   }
    	   }
     $subject_details.='</table>';

    echo $subject_details;
?>

                                          </div>

                                                             <div class="col-sm-10 text-right">
<input name="button3" type="button" class="btn btn-sm btn-info" onClick="subject_addRow()" value="+" />  </div>
</div>
								   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>
											  <input type="hidden" name="form_reset" value="<?PHP   echo date('His').rand(0000,1111);?>" />
                                          </div>
                                      </div>

                                  </form>
                              </div>
						  <?PHP     echo $report ?>
						   </div>
                      </section></div>    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>



   <?PHP     echo $basic_js_details_array['basic']; ?>
<script>
//////////////////////////Row Add//////////////////////////
function subject_addRow()
     {
            var tbl = document.getElementById('mySampleTable');
          var lastRow = tbl.rows.length;

          var iteration = lastRow;
          var row = tbl.insertRow(lastRow);
		  row.style.verticalAlign ='top';
		  row.style.height ='30px';

     	  var i=iteration-1;
          var cellTwo =row.insertCell(0);
		  cellTwo.innerHTML=iteration;

            var cellTwo = row.insertCell(1);
	      var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
          el.name = 'stopping_order[]';
		  el.id = 'stopping_order[]';
		  el.size = 10;
		  cellTwo.appendChild(el);

          var cellTwo = row.insertCell(2);
	      var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
          el.name = 'stopping_name[]';
		  el.id = 'stopping_name[]';
		  el.size = 100;
		  cellTwo.appendChild(el);
		  

		  var cellTwo = row.insertCell(3);
	      var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
          el.name = 'stopping_km[]';
		  el.id = 'stopping_km[]';
		  el.size = 15;
		  cellTwo.appendChild(el);
		  
		  //var cellTwo = row.insertCell(4);
	   //   cellTwo.innerHTML='<select name="stopping_mroute[]" class="form-control" id="stopping_mroute[]" ><option value="">-Select-</option></select>';

    //       var cellTwo = row.insertCell(5);
	   //   var el = document.createElement('input');
		  //el.type = 'text';
		  //el.className = 'form-control';
    //       el.name = 'stopping_route[]';
		  //el.id = 'stopping_route[]';
		  //el.size = 15;
		  //cellTwo.appendChild(el);

     }

</script>
  </body>
</html>
