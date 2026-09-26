<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

 $dept_name=$_POST['dept_name_ref'];
$dept_name=addslashes($dept_name);
$dept_name_ref=$dept_name;
$type_name_ref=$_POST['type_name'];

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

         

          <div class="form-group ">
   
              <div class="col-sm-3">
                  <select name="dept_name_ref" type="text" class="form-control" id="dept_name_ref"    >
                      <option value="">--Select Criteria--</option>
                      <?PHP
            		$r_dept_name='';
            		$r_dept_order='';
            		$r_dept_id='';
               $sql_section='SELECT * FROM naac_quan_main WHERE  del=1   ORDER BY d_order ASC';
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
            	   }
            	   if($dept_name_ref=="add_new")
            	   {
            		echo '<option value="add_new" selected="selected" >Add New</option>';
            		}
            	

            ?>
                  </select>
              </div>
                     <div class="col-sm-3">
                  <select name="type_name" type="text" class="form-control" id="type_name"    >
                      <option value="">--Select Document Type--</option>
                      <option value="QN" <?PHP echo ($type_name_ref=="QN"?'selected':'') ?>>QN</option>
                      <option value="QL" <?PHP echo ($type_name_ref=="QL"?'selected':'') ?>>QL</option>
                      <option value="DOC" <?PHP echo ($type_name_ref=="DOC"?'selected':'') ?>>DOC</option>
                  </select>
              </div>
              <div class="col-sm-3"><input name="dept_name" type="hidden" class="form-control" id="dept_name" size="25" value="<?PHP echo $r_dept_name ?>" /> </div>
         
          <div class="col-sm-3"><input type="submit" name="Submit" value="Search" class="btn btn-danger"  onclick="this.form.submit()" > 
          <input type="button" name="reset" value="Reset" class="btn btn-info"  onclick="this.form.reset()" >
          </div>
          </div>


    <div class="form-group ">
    <div class="col-sm-11">
<?PHP

     $subject_details='<table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
    	  <tr bgcolor="#CCCCCC">
          <td width="3%" bgcolor="#CCCCCC" >S.No</td>
           <td width="7%" height="30" bgcolor="#CCCCCC"  style="display:none;">Order</td>
          <td width="38%" height="30" bgcolor="#CCCCCC" >Title</td>
          <td width="10%" height="30" bgcolor="#CCCCCC" style="display:none;"> Order</td>
          <td width="30%" height="30" bgcolor="#CCCCCC" > URL Link </td>
          <td width="11%" height="30" bgcolor="#CCCCCC" > File Size </td>
          <td width="10%" height="30" bgcolor="#CCCCCC" >Doc.Type</td>
          <td width="10%" height="30" bgcolor="#CCCCCC" >Created By</td>
          <td width="10%" height="30" bgcolor="#CCCCCC" >Created Date</td>
          <td width="10%" height="30" bgcolor="#CCCCCC" >Updated By</td>
          <td width="10%" height="30" bgcolor="#CCCCCC" >Updated Date</td>
              </tr>';
               $dept_name_ref_str=$type_name_ref_str='';
              if($dept_name_ref)
              $dept_name_ref_str=' AND d_id="'.$r_dept_id.'"';
              
              if($type_name_ref)
              $type_name_ref_str=' AND doc_type="'.$type_name_ref.'"';
       $sql_section="SELECT * FROM  naac_quan_sub WHERE  del=1  $dept_name_ref_str $type_name_ref_str ORDER BY name ASC";
    	  //echo $sql_section;
       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
       if((mysqli_num_rows($result_section))!=0)
       {

      
       $count=0;
    	   while(($row_section=mysqli_fetch_array($result_section))!=false)
    	   {

           $r_desg_name=$row_section['name'];
           $r_doc_number=$row_section['doc_number'];
            $r_doc_type=$row_section['doc_type'];
           $r_desg_order=$row_section['d_order'];
           $r_id=$row_section['id'];
           $r_created_by=$row_section['created_by'];
           $r_created_dt=$row_section['created_dt'];
           $r_updated_by=$row_section['updated_by'];
           $r_updated_dt=$row_section['updated_dt'];
           $r_desg_name=stripslashes($r_desg_name);
           $photo_pictures=$row_section['attachment'];
        $photo_pictures_filesize=$row_section['attachment_size'];
        
$photo_pictures_li = '';
if ($photo_pictures != "") {
$photo_pictures_li = '
<div id="photo_gal_' . $count . '" class="attach_img" >
<input type="hidden" name="hd_photo_pictures_' . $count . '" value="' . $photo_pictures . '" /> 
<input type="hidden" name="hdfs_photo_pictures_' . $count . '" value="' . $photo_pictures_filesize . '" />
' . (trim($photo_pictures) ? '<a href="naac/' . $photo_pictures . '" onclick="window.open(this.href,\'targetWindow\', toolbar=\'no\',status=\'no\',menubar=\'no\', scrollbars=\'yes\', resizable=\'yes\', width=\'300\', height=\'300\');
 return false;">' . substr($photo_pictures,0,15) . '</a>'  : '') . '

</div>';
           }
           
          

    		$subject_details.='<tr>
                  <td >'.($count+1).'</td>
                  <td height="30"  style="display:none;">'.$r_doc_number.'</td>
        		  <td height="30" >'.$r_desg_name.'
        		  <input name="id[]" type="hidden"  id="id[]" value="'.$r_id.'" /></td>
        		  
                 <td height="30" style="display:none;">'.$r_desg_order.'</td>
                 <td >' . (trim($photo_pictures) ? '<a href="naac/' . $photo_pictures . '" onclick="window.open(this.href,\'targetWindow\', toolbar=\'no\',status=\'no\',menubar=\'no\', scrollbars=\'yes\', resizable=\'yes\', width=\'300\', height=\'300\');
 return false;">'.ADMIN_PATH.'/naac/' . $photo_pictures . '</a>'  : '') . '</td>
                  <td >' . $photo_pictures_filesize . '</td>
        		  <td height="30"> '.$r_doc_type.' </td>
        		  <td height="30"> '.($r_created_by=='igrapix'?'NAACSUPPORT':$r_created_by).' </td>
        		  <td height="30"> '.date('d-m-Y H:i',strtotime($r_created_dt)).' </td>
        		  <td height="30"> '.($r_updated_by=='igrapix'?'NAACSUPPORT':$r_updated_by).' </td>
        		  <td height="30"> '.date('d-m-Y H:i',strtotime($r_updated_dt)).' </td>
                  </tr>';

    		$count++;
    	   }
    	   }
     $subject_details.='</table>';

    echo $subject_details;
?>

                                          </div> 
                                                    
</div>
								 
<?PHP  ?>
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
<script src="js/fileUploader.js"></script>

  </body>
</html>
