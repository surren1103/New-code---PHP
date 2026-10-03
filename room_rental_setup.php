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
/*** F5 ****/
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
/*** F5 ****/
  if($_POST['Submit']=='Submit')
  {


$t_block_id=$_POST['block_id'];
$t_room_id=$_POST['room_id'];
$t_rental_id=$_POST['rental_id'];
$t_rental_amount=$_POST['rental_amount'];
$t_block_id=addslashes($t_block_id);
if($t_block_id)
{
$sql_change="UPDATE hostel_rental_tb SET
del=0 WHERE del=1 AND block_id='$t_block_id'  ";
mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change);

for($i=0;$i<sizeof($t_room_id);$i++)
{

     $t_room_id[$i]=addslashes($t_room_id[$i]);
     $t_rental_amount[$i]=addslashes($t_rental_amount[$i]);
     $t_rental_id[$i]=addslashes($t_rental_id[$i]);
     if($t_rental_id[$i]=='')
     {
     $sql_query="INSERT INTO hostel_rental_tb( block_id, room_id, rental_amount,  created_dt, created_ip, created_by) VALUES ('$t_block_id', '$t_room_id[$i]', '$t_rental_amount[$i]', '$a_user_dt', '$a_user_ip', '$a_username') ";
     $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
     }
     else if($t_rental_id[$i])
     {
     $sql_query='UPDATE hostel_rental_tb SET
     block_id= "'.$t_block_id.'",
     room_id= "'.$t_room_id[$i].'",
     rental_amount= "'.$t_rental_amount[$i].'",
     del= "1",
     updated_by= "'.$a_username.'",
     updated_ip= "'.$a_user_ip.'",
     updated_dt = "'.$a_user_dt.'"
     where id ="'.$t_rental_id[$i].'"';
     $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
     }
}
if($result)
{
$report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Successful',$t_block_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Unsuccessful',$t_block_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}


}
}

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

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND id=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_ref=$row_c_academic['class_academic_year'];
$di_semester_enable=$row_c_academic['odd_even_sem'];

$room_sql=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT room_id FROM hostel_rooms_tb WHERE  del=1 ORDER BY  room_id+0 DESC');
$row_sql=mysqli_fetch_array($room_sql);
$final_roomid=$row_sql[0];
$final_roomid++;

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
			   <!-- Popup message-->
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                     <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

                    <div class="form-group ">
                   		 <label for="block_id" class="control-label col-sm-2">Block <span class="text-danger" >*</span></label>
                   		 <div class="col-sm-3"> <select name="block_id" class="form-control" id="block_id" style="width:210px;" required onchange="this.form.submit()"><option value="">--Select--</option>
			<?PHP
               $block_id_tmp=$_POST['block_id'];
               $block_id_ref='';
               $sql_btype='SELECT DISTINCT(block_type) FROM hostel_blocks_tb WHERE  del=1  ORDER BY block_type ASC';
               $result_btype=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_btype);
               while(($row_btype=mysqli_fetch_array($result_btype))!=false)
               {
                   $block_type_ref=$row_btype[0];

			   $sql_section_1='SELECT * FROM hostel_blocks_tb WHERE  del=1 AND block_type="'.$block_type_ref.'"  ORDER BY block_name ASC';
			   $result_section_1=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_1);
                  if(mysqli_num_rows($result_section_1)>0)
                  {
                       echo '<optgroup label="'.$block_type_ref.'">';
			   while(($row_section_1=mysqli_fetch_array($result_section_1))!=false)
			   {
				   $id=$row_section_1['id'];
				   $block_id=$row_section_1['block_id'];
				   $block_name=$row_section_1['block_name'];
                       if($block_id_tmp==$id)
                       {
                         $block_id_ref=$id;
    				     echo '<option value="'.$id.'" selected>'.stripslashes($block_id).' : '.stripslashes($block_name).'</option>';
                       }
                       else
				     echo '<option value="'.$id.'">'.stripslashes($block_id).' : '.stripslashes($block_name).'</option>';
			  }
                      echo '</optgroup>';
                 }
               }

			?>
			</select>
                   		 </div>
                    </div>
<?PHP if($block_id_ref){ ?>
                     <div class="form-group ">
				 <div class="col-sm-6">
                    <table class="table table-bordered">
                    <thead><tr>
                         <th width="10%">#</th>
                         <th width="30%">Room No</th>
                         <th width="40%">Name</th>
                         <th width="20%">Amount</th>
                    </tr></thead><tbody>
                     <?PHP
                     $sql='SELECT * FROM  hostel_rooms_tb WHERE del=1 AND block_id="'.$block_id_ref.'" ORDER BY  room_id ASC ';
                     $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
                     $counter=0;
                     while(($rows=mysqli_fetch_array($result))!=false)
                     {
                         $r_id = $rows['id'];
                         $room_id = $rows['room_id'];
                     	$room_name = $rows['room_name'];
                     	$floor_name = $rows['floor_name'];
                         $sql_rent=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  hostel_rental_tb WHERE del=1 AND block_id="'.$block_id_ref.'" AND room_id="'.$r_id.'" ');
                         $rows_rent=mysqli_fetch_array($sql_rent);
                         $rental_id = $rows_rent['id'];
                         $rental_amount = $rows_rent['rental_amount'];

                    echo '<tr>
                    <td>'.(++$counter).'</td>
                    <td>'.$room_id.'</td>
                    <td>'.$room_name.($floor_name?' ('.$floor_name.')':'').'</td>
                    <td>
                    <input name="room_id[]" type="hidden" value="'.$r_id.'" />
                    <input name="rental_id[]" type="hidden" value="'.$rental_id.'" />
                    <input name="rental_amount[]" type="text" class="form-control" id="rental_amount[]"  value="'.$rental_amount.'" onkeyup="validateamount(this)" autocomplete="off"/></td>
                    </tr>';
                    }
                    ?>
               </tbody></table>
                </div>
			     </div>

                 <div class="form-group"  id="f_status">
                  <div class="col-sm-offset-2 col-sm-10">
                     <button class="btn btn-danger" name="Submit" type="submit" value="Submit">Update</button>
				<input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                      </div>
                 </div>
                 <?PHP } ?>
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



   <?PHP   echo $basic_js_details_array['basic'];?>


  </body>
</html>
