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

  if($_POST['delete']=='Confirm')
  {
  $confirm=$_POST['confirm'];
  $sql_query='UPDATE hostel_blocks_tb SET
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
 $block=$_POST['block'];
$b_id=$_POST['b_id'];
$block_id=$_POST['block_id'];
$block_type=$_POST['block_type'];
$floor=$_POST['floor'];
for($d=0;$d<sizeof($block);$d++)
{
$block[$d]=addslashes($block[$d]);
$block_id[$d]=addslashes($block_id[$d]);
$block_type[$d]=addslashes($block_type[$d]);
$floor[$d]=addslashes($floor[$d]);
if($b_id[$d]=='' && $block_id[$d]!='')
{
$sql_query="INSERT INTO hostel_blocks_tb(block_id, block_type, floor,  block_name, created_dt, created_ip, created_by) VALUES ('$block_id[$d]', '$block_type[$d]', '$floor[$d]', '$block[$d]', '$a_user_dt', '$a_user_ip', '$a_username') ";
}
else
{
$sql_query='UPDATE hostel_blocks_tb SET
del= "1",
block_id= "'.$block_id[$d].'",
block_type= "'.$block_type[$d].'",
block_name= "'.$block[$d].'",
floor= "'.$floor[$d].'",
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
		  <td width="10%" nowrap="nowrap" >SNo.</td>
          <td width="20%" nowrap="nowrap" >Block Type </td>
          <td width="15%" nowrap="nowrap" >Block Id </td>
          <td width="15%" nowrap="nowrap" >Floor </td>
          <td width="30%" nowrap="nowrap" >Block Name </td>
            <td  width="10%" ></td>
              </tr>';
      $sql_section='SELECT * FROM hostel_blocks_tb WHERE  del=1 AND block_type!="Type"  ORDER BY block_type ASC, block_name ASC';
       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
       if((mysqli_num_rows($result_section))==0)
       {

          $subject_details.='<tr>
          <td >1</td>
          <td height="30" nowrap>
          <label> <input name="block_type[0]" type="radio" value="Hostel"  checked /> Hostel </label>
          <label> <input name="block_type[0]" type="radio" value="Quarters" /> Quarters </label>
          </td>
          <td ><input name="block_id[]" type="text" class="form-control" id="block_id[]" size="15" /></td>
          <td height="30" nowrap>
          <label> <input name="floor[0]" type="radio" value="Ground"  checked /> G </label>
          <label> <input name="floor[0]" type="radio" value="First" /> 1 </label>
          <label> <input name="floor[0]" type="radio" value="Second" /> 2 </label>
          </td>
            <td height="30"><input name="block[]" type="text" class="form-control" id="block[]" size="25" /></td>
          <td  ></td>
          </tr>';
       }
       else
       {
       $count=0;
    	   while(($row_section=mysqli_fetch_array($result_section))!=false)
    	   {

      		  $id=$row_section['id'];
		   $block_id=$row_section['block_id'];
		   $block_name=$row_section['block_name'];
		   $block_type=$row_section['block_type'];
		     $c1=$c2='';
             if($block_type=='Quarters')
             $c2=' checked ';
             else
             $c1=' checked ';
          $floor=$row_section['floor'];
             $g1=$g2=$g3='';
             if($floor=='Second')
             $g3=' checked ';
             else if($floor=='First')
             $g2=' checked ';
             else
             $g1=' checked ';

		$subject_details.=' <tr>
		   <td >'.($count+1).'</td>
             <td height="30" nowrap>
             <label> <input name="block_type['.$count.']" type="radio" value="Hostel"  '.$c1.' /> Hostel </label>
             <label> <input name="block_type['.$count.']" type="radio" value="Quarters"  '.$c2.' /> Quarters </label>
             
             </td>
             <td ><input name="block_id[]" type="text" class="form-control" id="block_id[]" size="15" value="'.stripslashes($block_id).'" /></td>
             <td height="30" nowrap>
             <label> <input name="floor['.$count.']" type="radio" value="Ground"  '.$g1.' /> G </label>
             <label> <input name="floor['.$count.']" type="radio" value="First"  '.$g2.' /> 1 </label>
             <label> <input name="floor['.$count.']" type="radio" value="Second"  '.$g3.' /> 2 </label>
             
             </td>
            <td height="30"><input name="block[]" type="text" class="form-control" id="block[]" size="25" value="'.stripslashes($block_name).'" />
			<input name="b_id[]" type="hidden" class="input" id="b_id[]" size="15" value="'.stripslashes($id).'" /></td>
			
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
		  row.style.verticalAlign ='top';
		  row.style.height ='30px';

     	  var i=iteration-1;
          var cellTwo =row.insertCell(0);
		  cellTwo.innerHTML=iteration;



            var cellTwo = row.insertCell(1);
            cellTwo.innerHTML='<label> <input name="block_type['+i+']" type="radio" value="Hostel"  checked /> Hostel </label> <label> <input name="block_type['+i+']" type="radio" value="Quarters" /> Quarters </label>'

		  var cellTwo = row.insertCell(2);
	      var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
          el.name = 'block_id[]';
		  el.id = 'block_id[]';
		  el.size = 15;
		  cellTwo.appendChild(el);
		  
		   var cellTwo = row.insertCell(3);
            cellTwo.innerHTML='<label> <input name="floor['+i+']" type="radio" value="Ground"  checked /> G </label> <label> <input name="floor['+i+']" type="radio" value="First" /> Quarters </label><label> <input name="floor['+i+']" type="radio" value="Second" /> 2 </label>'


		  var cellTwo = row.insertCell(4);
	      var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
          el.name = 'block[]';
		  el.id = 'block[]';
		  el.size = 25;
		  cellTwo.appendChild(el);

     }

</script>
  </body>
</html>
