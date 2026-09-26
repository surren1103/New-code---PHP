<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
 
if($_SERVER['REQUEST_METHOD']=='POST')
{ 
$invn_name_ref=$_POST['invn_name_ref']; 
///////////////Update Log////////////////
$log_object=array($url_ref,'Generate','Successful',implode(',',$invn_name_ref),$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object); 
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
            <label  class="control-label col-sm-2">
            Category
            </label>
            <div class="col-sm-3">
              <select name="invn_name_ref[]" class="form-control" id="invn_name_ref"  >
               <option value="">--Select One--</option>
               <?PHP 
               $ref_invn_id='';
               $sql_section='SELECT * FROM inventory_category WHERE  del=1   ORDER BY c_code ASC';
               $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
               while(($row_section=mysqli_fetch_array($result_section))!=false)
                 {
                    $invn_id=$row_section['id'];
                    $invn_name=$row_section['title']; 
                    $invn_icon=$row_section['c_icon']; 
                    $invn_code=$row_section['c_code']; 
                    $invn_name=stripslashes($invn_name); 
                    if(in_array($invn_id,$invn_name_ref)==true)
                    {  
                    $ref_invn_id.=" C.id='$invn_id' OR";
                    echo '<option value="'.$invn_id.'" selected="selected" >'.$invn_code.' - '.$invn_name.'</option>';
                    }
                    else
                    echo '<option value="'.$invn_id.'" >'.$invn_code.' - '.$invn_name.'</option>';
                 }  
                 ?>
                </select>
          </div>
                <div class="col-sm-2">
        <button type="submit" name="Submit" value="Generate" class="btn btn-danger">Go</button> </div>
                 <?PHP 
        if($_POST['Submit']=='Generate' )
        { 
                
                $att_header=array();
               $att_header[0]='Inventory Master Report';
               $att_header[1]='';
               callPrintHeader($att_header);
                
                ?>
        <div class="col-sm-1">
  <input type="button" name="Submit" value="Print" class="btn btn-info" onClick="callPrintContent('att_report_span','1','')" /></div>
                <?PHP } ?>
              </div>
                                      
       

          <?PHP if($_POST['Submit']=='Generate'){ ?>

           
 
    <div class="form-group ">
    <div class="col-sm-10" id="att_report_span">
    <?PHP 
    
      
    
        $subject_details='<table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
    	  <tr bgcolor="#CCCCCC">
          <td width="10%" rowspan="2" >S. No.</td>
          <td width="26%" colspan="2" height="30" bgcolor="#CCCCCC" align="center"> Category</td>
          <td width="26%" colspan="2" height="30" bgcolor="#CCCCCC" align="center">Product</td> 
          <td width="26%" colspan="2" height="30" bgcolor="#CCCCCC" align="center">Subtype</td> 
          <td width="12%" height="30" bgcolor="#CCCCCC" rowspan="2" align="center">Type</td>   
        </tr>
    	<tr bgcolor="#CCCCCC">
          <td width="13%" align="center" > Code </td>
          <td width="13%" align="center" > Name </td>
          <td width="13%" align="center" > Code </td>
          <td width="13%" align="center" > Name </td>
          <td width="13%" align="center" > Code </td>
          <td width="13%" align="center" > Name </td>
        </tr>
        ';
    if($ref_invn_id)$ref_invn_id=" AND (".substr($ref_invn_id,0,-2).")";
    
     
    	  $sql_section="SELECT A.title, A.p_code, A.p_preturn, A.p_return, A.p_consume, B.title, B.p_code, C.title, C.c_code, A.p_service, A.p_install FROM  inventory_master_subproduct AS A INNER JOIN inventory_master_product AS B ON A.p_id=B.id INNER JOIN inventory_category AS C ON A.c_id=C.id WHERE  A.del=1 AND B.del=1 AND C.del=1  $ref_invn_id ORDER BY C.c_code ASC, B.p_code ASC, A.p_code ASC";
          $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section); 
          $count=0;
    	   while(($row_section=mysqli_fetch_array($result_section))!=false)
    	   {

           $r_subtype_name=$row_section[0];
           $r_subtype_code=$row_section[1];  
           $r_p_preturn=$row_section[2];
           $r_p_return=$row_section[3];
           $r_p_consume=$row_section[4]; 
               
           $r_p_name=$row_section[5];
           $r_p_code=$row_section[6]; 
               
           $r_c_name=$row_section[7];
           $r_c_code=$row_section[8]; 
           $r_p_service=$row_section[9];
           $r_p_install=$row_section[10];   
 
           $r_subtype_name=stripslashes($r_subtype_name);
           $r_p_name=stripslashes($r_p_name);
           $r_c_name=stripslashes($r_c_name);


          

          $p1='';
          if($r_p_consume==1)$p1.='Consumable, ';
          if($r_p_return==1)$p1.='Returnable, ';
          if($r_p_preturn==1)$p1.='P.Returnable, ';
		  if($r_p_service==1)$p1.='Service, ';
          if($r_p_install==1)$p1.='Installation, ';


    		   $subject_details.='<tr>
            <td height="20">'.($count+1).'</td>
            <td >'.$r_c_code.'</td>
            <td >'.$r_c_name.'</td>
            <td >'.$r_p_code.'</td>
            <td >'.$r_p_name.'</td>
            <td >'.$r_subtype_code.'</td>
            <td >'.$r_subtype_name.'</td>
            <td >'.substr($p1,0,-2).'</td> 
            </tr>';

    		$count++;
    	   } 
     $subject_details.='</table>';

    echo $subject_details;
?>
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
         $('#invn_name_ref').multipleSelect({ });

     
     });
    </script>
  </body>
</html>
