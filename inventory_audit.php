<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');  
$a_username=$_SESSION['empusername_login']; 

$product_count=$_REQUEST['product_count'];  
if($product_count=='')$product_count=10;
 
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
 
  
					
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP  echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>
 
  </head>

  <body>

  <section id="container" class="">
      <!--header start-->
      <?PHP  require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->      
         <?PHP  require('sidebar.php'); ?>      
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		     <?PHP  echo $breadcrumb_details ;	?>			 
              <div class="row">
			  <?PHP 			  
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.'<aside class="profile-info col-lg-9">';
			  else
			  echo '<aside class="profile-info container col-lg-12">';
			   ?>
	  

	  
                  <div class="col-lg-12">
				  <section class="panel">
							 
                          <div class="panel-body"> 					  
							  
						  <div class="form"> 
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post">
								  
								 
				  
				   <div class="form-group" >
                    <label for="from_date" class="control-label col-sm-2">No. of Product</label>
				    <div class="col-sm-1">
				    
	<input name="product_count" id="product_count" type="text" class="form-control" value="<?PHP echo $product_count ?>" required >
</div>

  
 <div class="col-sm-1">  <button class="btn btn-danger" name="Submit" type="submit" value="Go" >Go</button> </div><?PHP  if($_SERVER['REQUEST_METHOD']=='POST')
				{
				echo '<div class="col-sm-1"><button type="button" name="print" class="btn btn-info" value="Print" onClick="callPrintContent(\'print_content\',\'1\',\'\');" ><i class="icon-print"></i> Print</button></div> '; 
				} 
 

					$search_final_label_ref[0]='Material Audit';
               		$search_final_label_ref[1]='Date: '.date('d-m-Y');
               		$header_text1=callPrintHeader($search_final_label_ref);


				 ?> 
                  </div>
				  
				   <div class="form-group" >
                      <div class="col-sm-12" id="print_content">  
					  <?PHP if($_POST['Submit']=='Go' && $product_count ){ 
						$sql_select="SELECT * FROM `inventory_unit` WHERE  del=1 ORDER BY u_order ASC";
						$result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
						$product_unit_array=array();
						while(($row_select=mysqli_fetch_array($result_select))!=false)
						{
						$c_id=$row_select['id'];
						$c_title=$row_select['title'];  
						$c_title=stripslashes($c_title);
						$product_unit_array[$c_id]=$c_title; 
						} 

						$sql_select="SELECT * FROM inventory_tb WHERE  del=1  ORDER BY RAND() LIMIT ".($product_count+0);
						$result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
						$counter=0;
						 $final_task_data_comments='
					    <table class="table table-bordered"  width="100%" cellpadding="5" >
                            <thead>
                              <tr>
							    <th width="10%" class="border_right border_bottom border_left border_top">#</th>  
                                <th width="10%" nowrap class="border_right border_bottom border_top">Product ID</th>
								<th width="60%" class="border_right border_bottom border_top">Product</th>
								<th width="10%" class="border_right border_bottom border_top">Quantity</th>
								<th width="10%" class="border_right border_bottom border_top">Physical Quantity</th> 
                              </tr>
                            </thead>
                            <tbody> 
					  ';

						while(($row_select=mysqli_fetch_array($result_select))!=false)
						{
							$p_id=$row_select['id'];
							$p_p_ref_no=stripslashes($row_select['p_ref_no']);
							$p_product_name=stripslashes($row_select['product_name']);
							$p_sub_name=stripslashes($row_select['p_sub_name']);
							$p_make=stripslashes($row_select['p_make']);
							$p_brand=stripslashes($row_select['p_brand']);
							$p_model_no=stripslashes($row_select['p_model_no']);
							$p_quan=stripslashes($row_select['p_quan']);
							$p_unit=stripslashes($row_select['p_unit']);

							$p_unit=$product_unit_array[$p_unit];
					        $p_make=trim($p_make.' '.$p_brand);

							if($pro_cat[$p_sub_name]=='')
					        {
					        $sql_rpro=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.title, B.title, C.title  FROM inventory_master_subproduct AS A INNER JOIN inventory_master_product AS B ON A.p_id=B.id INNER JOIN inventory_category AS C ON A.c_id=C.id WHERE A.del=1  AND B.del=1  AND C.del=1  AND A.id='".$p_sub_name."' "));  
					        $pst_title=$sql_rpro[0];
					        $pd_title=$sql_rpro[1];  
					        $category_id=$sql_rpro[2];    
					        $ct_title=stripslashes(trim($category_id));
					        $pro_cat[$p_sub_name]=$ct_title.' / '.$pd_title.' / '.$pst_title;

					        }

					        $f_prod_cat=$pro_cat[$p_sub_name].($p_make?' / '.$p_make:'');

					        $final_task_data_comments.=' 
					        <tr><td align="right" valign="top" class="border_right border_bottom border_left" >'.($counter+1).'
					          </td>   
					          <td align="left" valign="top" class="border_right border_bottom">'.$p_p_ref_no.'</td> 
					          <td align="left" valign="top" class="border_right border_bottom">'.$f_prod_cat.'</td>
					          <td align="right" valign="top" class="border_right border_bottom">'.($p_quan+0).'<small> '.$p_unit.'</small></td>
					          <td align="left" valign="top" class="border_right border_bottom"> </td> 
					          </tr> ';
					         $counter++;  
						}
					    
					    $final_task_data_comments.='</table>'; 
 
						echo $final_task_data_comments;
						} ?>
					  </div>
                  </div>
                    </form>
                  </div>
			    <?PHP  echo $report ?> 
			   </div>
          </section></div> 
		 </aside>    	  
      </div>  
          </section>
      </section>
      <!--main content end-->
  </section>

   <?PHP  echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'].$basic_js_details_array['drop_down'];  ?>
<script type="text/javascript">
 
 
$(document).ready(function() { 
$('#task_status').multipleSelect({ }); 
$('#from_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0, 
endDate: "<?PHP echo date('d-m-Y') ?>"});
 $('#to_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0, startDate: "<?PHP echo date('d-m-Y') ?>"}); 
			
$('#from_date').change(function() {var fdt=$('#from_date').val();if(fdt){$('#to_date').datepicker('remove');$('#to_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1, autoclose: 1, todayHighlight: 1, startView: 0, startDate: fdt });}});
$('#to_date').change(function() {var fdt=$('#to_date').val();if(fdt){$('#from_date').datepicker('remove');$('#from_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0, endDate: fdt });}});
});
 
  function call_print()
{
var content=document.getElementById('print_content').innerHTML;
var pwin=window.open('','print_content',"scrollbars=yes");
pwin.document.open();
pwin.document.write('<html><link href="css/style_print.css" rel="stylesheet"><body onload="window.print()" style="margin:50px;">'+content+'</body></html>');
pwin.document.close(); 
setTimeout(function(){},1000);
}
  
</script>
<?PHP 
function CalculateRemainingDays($targetDate,$currentDate)
{
$days=0;
$diff = abs(strtotime($targetDate) - strtotime($currentDate));  
$days = floor(($diff/(60*60*24))); 
return $days;
}
?>
 
  </body>
</html>