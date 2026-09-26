<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');  
$a_username=$_SESSION['empusername_login']; 
if($_SERVER['REQUEST_METHOD']=='POST')
{
$from_date=$_REQUEST['from_date'];
$to_date=$_REQUEST['to_date']; 
$report_type=$_REQUEST['report_type'];
}
else{
$from_date=$to_date=date('d-m-Y');
}
if($report_type=='')$report_type='Issued';
 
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
								  
								 <div class="form-group " id="display_date2"  >
                                          <label for="from_date" class="control-label col-sm-1">From</label>
                                        
										  <div class="col-sm-2">
	 <input name="from_date" id="from_date" type="text" class="form-control calendar" value="<?PHP echo $from_date ?>"  autocomplete="off"> 
</div>
										  <label for="to_date" class="control-label col-sm-1" >To</label>
<div class="col-sm-2">
	 <input name="to_date" id="to_date" type="text" class="form-control calendar"  autocomplete="off"  value="<?PHP echo $to_date ?>" >   </div> 
	 
			 </div>
				  
				   <div class="form-group" >
                                          <label for="from_date" class="control-label col-sm-1">Type</label>
				    <div class="col-sm-5">
				    	<?PHP
				    		$c1=$c2=$c3=$c4='';
				    		if($report_type=='Receive Pending')
				    			$c4='checked';
				    		else if($report_type=='Issue Pending')
				    			$c3='checked';
				    		else if($report_type=='Received')
				    			$c2='checked';
				    		else 
				    			$c1='checked'; 
				    	?> 
	<label><input name="report_type" type="radio"  value="Issued" <?PHP echo $c1 ?> > Issued </label>
	<label><input name="report_type" type="radio"  value="Received" <?PHP echo $c2 ?> > Received </label>
	<label><input name="report_type" type="radio"  value="Issue Pending" <?PHP echo $c3 ?> > Issue Pending </label>
	<label><input name="report_type" type="radio"  value="Receive Pending" <?PHP echo $c4 ?> > Receive Pending </label>

</div>

  
 <div class="col-sm-1">  <button class="btn btn-danger" name="Submit" type="submit" value="Go" >Go</button> </div><?PHP  if($_SERVER['REQUEST_METHOD']=='POST')
				{
				echo '<div class="col-sm-1"><button type="button" name="print" class="btn btn-info" value="Print" onClick="callPrintContent(\'print_content\',\'1\',\'\');" ><i class="icon-print"></i> Print</button></div> '; 
				} 
                        if($from_date && $to_date){
						$date_search_label=$from_date; 
						if($from_date!=$to_date)
						$date_search_label.=" to ".$to_date;  
                        }

					$search_final_label_ref[0]='Material '.$report_type;
               		$search_final_label_ref[1]='Period: '. $date_search_label;
               		$header_text1=callPrintHeader($search_final_label_ref);


				 ?> 
                  </div>
				  
				   <div class="form-group" >
                      <div class="col-sm-12" id="print_content">  
					  <?PHP if($_POST['Submit']=='Go'  && $report_type ){ 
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
					   if($report_type=='Issued'){
                        if($from_date)
						$str_date_ref.=" AND C.a_date>='".date('Y-m-d',strtotime($from_date))."'";
						if($to_date)
						$str_date_ref.=" AND C.a_date<='".date('Y-m-d',strtotime($to_date))."'";
						 


						 $sql_fee="SELECT A.id, A.request_id, A.staff_id, B.staff_id, B.staff_name, B.staff_initial, B.staff_title, B.job_category, C.a_date, C.p_id, C.p_count, C.p_unit, C.a_quantity, C.r_date, C.p_usage, C.r_status, C.r_adate, C.r_quantity, C.p_cat FROM inventory_mr AS A INNER JOIN staff_profile_tb AS B ON A.staff_id=B.id INNER JOIN inventory_mr_more AS C ON A.id=C.request_id where A.del=1 AND B.del=1 AND C.del=1 AND C.status=1  $str_date_ref ORDER BY C.a_date ASC";
					   $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
					   if(mysqli_num_rows($result_fee)>0)
					   {

					    $final_task_data_comments='
					    <table class="table table-bordered"  width="100%" celpadding="3">
                            <thead>
                              <tr>
							    <th width="5%" class="border_right border_bottom border_left border_top">#</th>  
                                <th width="8%" nowrap class="border_right border_bottom border_top">Request ID</th>
								<th width="25%" class="border_right border_bottom border_top">Product</th>
								<th width="18%" class="border_right border_bottom border_top">Issued to</th>
								<th width="12%" class="border_right border_bottom border_top">Issue Date</th>
								<th width="10%" class="border_right border_bottom border_top">Quantity</th>
								<th width="10%" class="border_right border_bottom border_top">Usage Type</th>
								<th width="12%" class="border_right border_bottom border_top">Return</th> 
                              </tr>
                            </thead>
                            <tbody> 
					  ';

					      $pro_cat=array();
					      $counter=0;
					      while(($row_fee=mysqli_fetch_array($result_fee))!=false)
					      {
					         $r_id=$row_fee[0];
					         $request_id=$row_fee[1];
					         $st_id=$row_fee[2]; 
					         $staff_id=$row_fee[3];
					         $staff_name=$row_fee[4];
					         $staff_initial=$row_fee[5];
					         $staff_title=$row_fee[6];
					         $job_category=$row_fee[7];
					         $a_date=$row_fee[8];
					         $p_id=$row_fee[9];
					         $p_count=$row_fee[10];
					         $p_unit=$row_fee[11];
					         $a_quantity=$row_fee[12];
					         $r_date=$row_fee[13];
					         $p_usage=$row_fee[14];

					         $r_status=$row_fee[15];
					         $r_adate=$row_fee[16];
					         $r_quantity=$row_fee[17];
					         $req_p_cat=$row_fee[18];

					         $p_unit=$product_unit_array[$p_unit];
							 $staff_name=$staff_id.' | '.trim(addslashes($staff_initial.' '.$staff_name));


                             if($p_id){
					         $row_select_id=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "select p_quan, p_sub_name, p_ref_no, p_make, p_brand from inventory_tb where id='$p_id'"));  
					         $a_subid=$row_select_id[1];
					         $pst_code=$row_select_id[2];
					         $p_make=stripslashes(trim($row_select_id[3].' '.$row_select_id[4]));
                             }
                             else{
                              $p_make='';
                              $a_subid=$req_p_cat;
                              $pst_code='New'; 
                             }

					       
					        if($pro_cat[$a_subid]=='')
					        {
					        $sql_rpro=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.title, B.title, C.title  FROM inventory_master_subproduct AS A INNER JOIN inventory_master_product AS B ON A.p_id=B.id INNER JOIN inventory_category AS C ON A.c_id=C.id WHERE A.del=1  AND B.del=1  AND C.del=1  AND A.id='".$a_subid."' "));  
					        $pst_title=$sql_rpro[0];
					        $pd_title=$sql_rpro[1];  
					        $category_id=$sql_rpro[2];    
					        $ct_title=stripslashes(substr(trim($category_id),0,3));
					        $pro_cat[$a_subid]=$ct_title.' / '.$pd_title.' / '.$pst_title;

					        }
					        
					        $f_prod_cat='Pro.ID: '.$pst_code.'<small>
					        <br>'.$pro_cat[$a_subid].($p_make?' / '.$p_make:'').'  
					         #Q: '.($p_count+0).$p_unit.'</small>';


					        if($a_date && $a_date!='0000-00-00')
					          $a_date=date('d-m-Y',strtotime($a_date));
					        else
					          $a_date='';

					        if($r_date && $r_date!='0000-00-00')
					          $r_date=date('d-m-Y',strtotime($r_date));
					        else
					          $r_date='-';


					         
					        $final_task_data_comments.=' 
					        <tr><td align="right" valign="top" class="border_right border_bottom border_left" >'.($counter+1).'
					          </td> 
					          <td align="left" valign="top" class="border_right border_bottom">MR'.$request_id.'</td> 
					          <td align="left" valign="top" class="border_right border_bottom">'.$f_prod_cat.'</td> 
					          <td align="left" valign="top" class="border_right border_bottom">'.$staff_name.'</td>
					          <td align="left" valign="top" class="border_right border_bottom">'.$a_date.'</td>
					          <td align="left" valign="top" class="border_right border_bottom">'.($a_quantity+0).' <small>'.$p_unit.'</small></td>
					          <td align="left" valign="top" class="border_right border_bottom">'.$p_usage.'</td>
					          <td align="left" valign="top" class="border_right border_bottom">'.$r_date.'</td>   
					          </tr> ';
					         $counter++; 


					      }

					      $final_task_data_comments.='</table>';
					   }
						}
						else if($report_type=='Issue Pending'){

                        if($from_date)
						$str_date_ref.=" AND C.created_dt>='".date('Y-m-d',strtotime($from_date))."'";
                        if($to_date)
						$str_date_ref.=" AND C.created_dt<='".date('Y-m-d',strtotime($to_date))."'";
						 


						 $sql_fee="SELECT A.id, A.request_id, A.staff_id, B.staff_id, B.staff_name, B.staff_initial, B.staff_title, B.job_category, C.a_date, C.p_id, C.p_count, C.p_unit, C.a_quantity, C.r_date, C.p_usage, C.r_status, C.r_adate, C.r_quantity, C.created_dt, C.p_cat FROM inventory_mr AS A INNER JOIN staff_profile_tb AS B ON A.staff_id=B.id INNER JOIN inventory_mr_more AS C ON A.id=C.request_id where A.del=1 AND B.del=1 AND C.del=1 AND C.status=0  $str_date_ref ORDER BY C.created_dt ASC";
					   $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
					   if(mysqli_num_rows($result_fee)>0)
					   {

					    $final_task_data_comments='
					    <table class="table table-bordered"  width="100%" celpadding="3">
                            <thead>
                              <tr>
							    <th width="5%" class="border_right border_bottom border_left border_top">#</th>  
                                <th width="8%" nowrap class="border_right border_bottom border_top">Request ID</th>
								<th width="25%" class="border_right border_bottom border_top">Product</th>
								<th width="18%" class="border_right border_bottom border_top">Request by</th> 
								<th width="18%" class="border_right border_bottom border_top">Request on</th>
								<th width="10%" class="border_right border_bottom border_top">Quantity</th> 
                              </tr>
                            </thead>
                            <tbody> 
					  ';

					      $pro_cat=array();
					      $counter=0;
					      while(($row_fee=mysqli_fetch_array($result_fee))!=false)
					      {
					         $r_id=$row_fee[0];
					         $request_id=$row_fee[1];
					         $st_id=$row_fee[2]; 
					         $staff_id=$row_fee[3];
					         $staff_name=$row_fee[4];
					         $staff_initial=$row_fee[5];
					         $staff_title=$row_fee[6];
					         $job_category=$row_fee[7];
					         $a_date=$row_fee[8];
					         $p_id=$row_fee[9];
					         $p_count=$row_fee[10];
					         $p_unit=$row_fee[11];
					         $a_quantity=$row_fee[12];
					         $r_date=$row_fee[13];
					         $p_usage=$row_fee[14];

					         $r_status=$row_fee[15];
					         $r_adate=$row_fee[16];
					         $r_quantity=$row_fee[17];
					         $r_created_dt=$row_fee[18];
					         $req_p_cat=$row_fee[19];

					         $p_unit=$product_unit_array[$p_unit];
							 $staff_name=$staff_id.' | '.trim(addslashes($staff_initial.' '.$staff_name));



                             if($p_id){
					         $row_select_id=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "select p_quan, p_sub_name, p_ref_no, p_make, p_brand from inventory_tb where id='$p_id'"));  
					         $a_subid=$row_select_id[1];
					         $pst_code=$row_select_id[2];
					         $p_make=stripslashes(trim($row_select_id[3].' '.$row_select_id[4]));
					        }
                            else{
                              $p_make='';
                              $a_subid=$req_p_cat;
                              $pst_code='New'; 
                            }

					       
					        if($pro_cat[$a_subid]=='')
					        {
					        $sql_rpro=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.title, B.title, C.title  FROM inventory_master_subproduct AS A INNER JOIN inventory_master_product AS B ON A.p_id=B.id INNER JOIN inventory_category AS C ON A.c_id=C.id WHERE A.del=1  AND B.del=1  AND C.del=1  AND A.id='".$a_subid."' "));  
					        $pst_title=$sql_rpro[0];
					        $pd_title=$sql_rpro[1];  
					        $category_id=$sql_rpro[2];    
					        $ct_title=stripslashes(substr(trim($category_id),0,3));
					        $pro_cat[$a_subid]=$ct_title.' / '.$pd_title.' / '.$pst_title;

					        }
					        
					        $f_prod_cat='Pro.ID: '.$pst_code.'<small>
					        <br>'.$pro_cat[$a_subid].($p_make?' / '.$p_make:'').'</small>';

 

					        if($r_created_dt && $r_created_dt!='0000-00-00 00:00:00')
					          $r_created_dt=date('d-m-Y',strtotime($r_created_dt));
					        else
					          $r_created_dt='-';


					         
					        $final_task_data_comments.=' 
					        <tr><td align="right" valign="top" class="border_right border_bottom border_left" >'.($counter+1).'
					          </td> 
					          <td align="left" valign="top" class="border_right border_bottom">MR'.$request_id.'</td> 
					          <td align="left" valign="top" class="border_right border_bottom">'.$f_prod_cat.'</td> 
					          <td align="left" valign="top" class="border_right border_bottom">'.$staff_name.'</td>
					          <td align="left" valign="top" class="border_right border_bottom">'.$r_created_dt.'</td> 
					          <td align="left" valign="top" class="border_right border_bottom">'.($p_count+0).' <small>'.$p_unit.'</small></td> 
					          </tr> ';
					         $counter++; 


					      }

					      $final_task_data_comments.='</table>';
					   }
						}
						else if($report_type=='Received'){

                        if($from_date)
						$str_date_ref.=" AND C.r_adate>='".date('Y-m-d',strtotime($from_date))."'";
                        if($to_date)
						$str_date_ref.=" AND C.r_adate<='".date('Y-m-d',strtotime($to_date))."'";
						 


						 $sql_fee="SELECT A.id, A.request_id, A.staff_id, B.staff_id, B.staff_name, B.staff_initial, B.staff_title, B.job_category, C.a_date, C.p_id, C.p_count, C.p_unit, C.a_quantity, C.r_date, C.p_usage, C.r_status, C.r_adate, C.r_quantity, C.r_quality, C.p_cat FROM inventory_mr AS A INNER JOIN staff_profile_tb AS B ON A.staff_id=B.id INNER JOIN inventory_mr_more AS C ON A.id=C.request_id where A.del=1 AND B.del=1 AND C.del=1 AND C.r_status=1  $str_date_ref ORDER BY C.r_adate ASC";
					   $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
					   if(mysqli_num_rows($result_fee)>0)
					   {

					    $final_task_data_comments='
					    <table class="table table-bordered"  width="100%" celpadding="3">
                            <thead>
                              <tr>
							    <th width="5%" class="border_right border_bottom border_left border_top">#</th>  
                                <th width="8%" nowrap class="border_right border_bottom border_top">Request ID</th>
								<th width="20%" class="border_right border_bottom border_top">Product</th>
								<th width="18%" class="border_right border_bottom border_top">Issued to</th>
								<th width="10%" class="border_right border_bottom border_top">Issue Details</th>
								<th width="10%" class="border_right border_bottom border_top">Usage Type</th>
								<th width="8%" class="border_right border_bottom border_top">Return on</th>
								<th width="8%" class="border_right border_bottom border_top">Quantity</th>
								<th width="8%" class="border_right border_bottom border_top">Quality</th> 
                              </tr>
                            </thead>
                            <tbody> 
					  ';
					  	  $qlty_str=array('1' => 'Good', '2' => 'Bad');
					      $pro_cat=array();
					      $counter=0;
					      while(($row_fee=mysqli_fetch_array($result_fee))!=false)
					      {
					         $r_id=$row_fee[0];
					         $request_id=$row_fee[1];
					         $st_id=$row_fee[2]; 
					         $staff_id=$row_fee[3];
					         $staff_name=$row_fee[4];
					         $staff_initial=$row_fee[5];
					         $staff_title=$row_fee[6];
					         $job_category=$row_fee[7];
					         $a_date=$row_fee[8];
					         $p_id=$row_fee[9];
					         $p_count=$row_fee[10];
					         $p_unit=$row_fee[11];
					         $a_quantity=$row_fee[12];
					         $r_date=$row_fee[13];
					         $p_usage=$row_fee[14];

					         $r_status=$row_fee[15];
					         $r_adate=$row_fee[16];
					         $r_quantity=$row_fee[17];
					         $r_quality=$row_fee[18];
					         $req_p_cat=$row_fee[19];

					         $p_unit=$product_unit_array[$p_unit];
							 $staff_name=$staff_id.' | '.trim(addslashes($staff_initial.' '.$staff_name));



                             if($p_id){
					         $row_select_id=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "select p_quan, p_sub_name, p_ref_no, p_make, p_brand from inventory_tb where id='$p_id'"));  
					         $a_subid=$row_select_id[1];
					         $pst_code=$row_select_id[2];
					         $p_make=stripslashes(trim($row_select_id[3].' '.$row_select_id[4]));
					        }
                            else{
                              $p_make='';
                              $a_subid=$req_p_cat;
                              $pst_code='New'; 
                            }

					       
					        if($pro_cat[$a_subid]=='')
					        {
					        $sql_rpro=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.title, B.title, C.title  FROM inventory_master_subproduct AS A INNER JOIN inventory_master_product AS B ON A.p_id=B.id INNER JOIN inventory_category AS C ON A.c_id=C.id WHERE A.del=1  AND B.del=1  AND C.del=1  AND A.id='".$a_subid."' "));  
					        $pst_title=$sql_rpro[0];
					        $pd_title=$sql_rpro[1];  
					        $category_id=$sql_rpro[2];    
					        $ct_title=stripslashes(substr(trim($category_id),0,3));
					        $pro_cat[$a_subid]=$ct_title.' / '.$pd_title.' / '.$pst_title;

					        }
					        
					        $f_prod_cat='Pro.ID: '.$pst_code.'<small>
					        <br>'.$pro_cat[$a_subid].($p_make?' / '.$p_make:'').'  
					         #Q: '.($p_count+0).$p_unit.'</small>';


					        if($a_date && $a_date!='0000-00-00')
					          $a_date=date('d-m-Y',strtotime($a_date));
					        else
					          $a_date='';

					        if($r_date && $r_date!='0000-00-00')
					          $r_date=date('d-m-Y',strtotime($r_date));
					        else
					          $r_date='-';

					        if($r_adate && $r_adate!='0000-00-00')
					          $r_adate=date('d-m-Y',strtotime($r_adate));
					        else
					          $r_adate='-';
 
					         
					        $final_task_data_comments.=' 
					        <tr><td align="right" valign="top" class="border_right border_bottom border_left" >'.($counter+1).'
					          </td> 
					          <td align="left" valign="top" class="border_right border_bottom">MR'.$request_id.'</td> 
					          <td align="left" valign="top" class="border_right border_bottom">'.$f_prod_cat.'</td> 
					          <td align="left" valign="top" class="border_right border_bottom">'.$staff_name.'</td>
					          <td align="left" valign="top" class="border_right border_bottom">'.$a_date.'<br>
					          <small>#Q: '.($a_quantity+0).''.$p_unit.'</small></td>
					          <td align="left" valign="top" class="border_right border_bottom">'.$p_usage.'
					          <small>'.($r_date?'<br>Rdt:'.$r_date:'').'</small></td>
					          <td align="left" valign="top" class="border_right border_bottom">'.$r_adate.'</td>
					          <td align="left" valign="top" class="border_right border_bottom">'.($a_quantity+0).' <small>'.$p_unit.'</small></td>  
					          <td align="left" valign="top" class="border_right border_bottom">'.$qlty_str[$r_quality].'</td> 
					          </tr> ';
					         $counter++; 


							   



					      }

					      $final_task_data_comments.='</table>';
					   }
						}
						else if($report_type=='Receive Pending'){

                        if($from_date)
						$str_date_ref.=" AND C.r_date>='".date('Y-m-d',strtotime($from_date))."'";
                        if($to_date)
						$str_date_ref.=" AND C.r_date<='".date('Y-m-d',strtotime($to_date))."'";
						 


						 $sql_fee="SELECT A.id, A.request_id, A.staff_id, B.staff_id, B.staff_name, B.staff_initial, B.staff_title, B.job_category, C.a_date, C.p_id, C.p_count, C.p_unit, C.a_quantity, C.r_date, C.p_usage, C.r_status, C.r_adate, C.r_quantity, C.r_quality, C.p_cat FROM inventory_mr AS A INNER JOIN staff_profile_tb AS B ON A.staff_id=B.id INNER JOIN inventory_mr_more AS C ON A.id=C.request_id where A.del=1 AND B.del=1 AND C.del=1 AND C.status=1 AND C.p_usage!='Consumable' AND C.r_status=0  $str_date_ref ORDER BY C.r_adate ASC";
					
					   $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
					   if(mysqli_num_rows($result_fee)>0)
					   {

					    $final_task_data_comments='
					    <table class="table table-bordered"  width="100%" celpadding="3">
                            <thead>
                              <tr>
							    <th width="5%" class="border_right border_bottom border_left border_top">#</th>  
                                <th width="8%" nowrap class="border_right border_bottom border_top">Request ID</th>
								<th width="20%" class="border_right border_bottom border_top">Product</th>
								<th width="18%" class="border_right border_bottom border_top">Issued to</th>
								<th width="10%" class="border_right border_bottom border_top">Issue Details</th>
								<th width="8%" class="border_right border_bottom border_top">Quantity</th>
								<th width="10%" class="border_right border_bottom border_top">Usage Type</th>
								<th width="8%" class="border_right border_bottom border_top">Due Date</th> 
                              </tr>
                            </thead>
                            <tbody> 
					  ';
					  	  $qlty_str=array('1' => 'Good', '2' => 'Bad');
					      $pro_cat=array();
					      $counter=0;
					      while(($row_fee=mysqli_fetch_array($result_fee))!=false)
					      {
					         $r_id=$row_fee[0];
					         $request_id=$row_fee[1];
					         $st_id=$row_fee[2]; 
					         $staff_id=$row_fee[3];
					         $staff_name=$row_fee[4];
					         $staff_initial=$row_fee[5];
					         $staff_title=$row_fee[6];
					         $job_category=$row_fee[7];
					         $a_date=$row_fee[8];
					         $p_id=$row_fee[9];
					         $p_count=$row_fee[10];
					         $p_unit=$row_fee[11];
					         $a_quantity=$row_fee[12];
					         $r_date=$row_fee[13];
					         $p_usage=$row_fee[14];

					         $r_status=$row_fee[15];
					         $r_adate=$row_fee[16];
					         $r_quantity=$row_fee[17];
					         $r_quality=$row_fee[18];
					         $req_p_cat=$row_fee[19];

					         $p_unit=$product_unit_array[$p_unit];
							 $staff_name=$staff_id.' | '.trim(addslashes($staff_initial.' '.$staff_name));



                             if($p_id){
					         $row_select_id=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "select p_quan, p_sub_name, p_ref_no, p_make, p_brand from inventory_tb where id='$p_id'"));  
					         $a_subid=$row_select_id[1];
					         $pst_code=$row_select_id[2];
					         $p_make=stripslashes(trim($row_select_id[3].' '.$row_select_id[4]));
					        }
                            else{
                              $p_make='';
                              $a_subid=$req_p_cat;
                              $pst_code='New'; 
                            }

					       
					        if($pro_cat[$a_subid]=='')
					        {
					        $sql_rpro=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.title, B.title, C.title  FROM inventory_master_subproduct AS A INNER JOIN inventory_master_product AS B ON A.p_id=B.id INNER JOIN inventory_category AS C ON A.c_id=C.id WHERE A.del=1  AND B.del=1  AND C.del=1  AND A.id='".$a_subid."' "));  
					        $pst_title=$sql_rpro[0];
					        $pd_title=$sql_rpro[1];  
					        $category_id=$sql_rpro[2];    
					        $ct_title=stripslashes(substr(trim($category_id),0,3));
					        $pro_cat[$a_subid]=$ct_title.' / '.$pd_title.' / '.$pst_title;

					        }
					        
					        $f_prod_cat='Pro.ID: '.$pst_code.'<small>
					        <br>'.$pro_cat[$a_subid].($p_make?' / '.$p_make:'').'  
					         #Q: '.($p_count+0).$p_unit.'</small>';


					        if($a_date && $a_date!='0000-00-00')
					          $a_date=date('d-m-Y',strtotime($a_date));
					        else
					          $a_date='';

					        if($r_date && $r_date!='0000-00-00')
					          $r_date=date('d-m-Y',strtotime($r_date));
					        else
					          $r_date='-';

					        
 
					         
					        $final_task_data_comments.=' 
					        <tr><td align="right" valign="top" class="border_right border_bottom border_left" >'.($counter+1).'
					          </td> 
					          <td align="left" valign="top" class="border_right border_bottom">MR'.$request_id.'</td> 
					          <td align="left" valign="top" class="border_right border_bottom">'.$f_prod_cat.'</td> 
					          <td align="left" valign="top" class="border_right border_bottom">'.$staff_name.'</td>
					          <td align="left" valign="top" class="border_right border_bottom">'.$a_date.'</td>
					          <td align="left" valign="top" class="border_right border_bottom">'.($a_quantity+0).'<small>'.$p_unit.'</small></td>
					          <td align="left" valign="top" class="border_right border_bottom">'.$p_usage.'</td>
					          <td align="left" valign="top" class="border_right border_bottom">'.$r_date.'</td> 
					          </tr> ';
					         $counter++; 


							   



					      }

					      $final_task_data_comments.='</table>';
					   }
						}


					 
						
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