<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$edit_row_id='';

if($_SERVER['REQUEST_METHOD']=='POST')
{
	if($_POST['searchbtn']=='Search' ){
$ref_search_name=$_REQUEST['search'];
$ref_search_type=$_REQUEST['search_type'];
$ref_search_department=$_REQUEST['search_department'];
$news_link_details='search='.urlencode($ref_search_name).'&search_by='.urlencode($ref_search_by).'&search_type='.urlencode($ref_search_type).'&search_department='.urlencode($ref_search_department);

///////////////Update Log////////////////
$log_object=array($url_ref,'Generate','Successful',$news_link_details,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>

	<style> 
.bcol_1{width:150px; height:80px; margin:0px;float:left; }.bcol_2{width:150px; height:80px; margin:0px 5px 0px 0px;float:left;}.bcol_3{width:130px; height:90px; margin:0px 5px 0px 0px;float:left;}.btxt{width:33%; float:left; text-align:right; font-family:arial; font-size:10px; font-weight:bold;}
	</style>
  </head>

  <body>

  <section id="container" class="">
      <!--header start-->
      <?PHP   require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP   require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		     <?PHP   echo $breadcrumb_details ;	?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>
                  <div class="col-lg-12">
				  <section class="panel">
                      <div class="panel-body">


					<form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >


							 <div class="form-group ">
  						    <div class="col-sm-8">
                                
                                <table  border="0"  cellpadding="5" cellspacing="0" width="100%" >
	
                  <tr>
				   <td height="60" nowrap="nowrap" > Find </td>
                    <td colspan="4" valign="middle" nowrap="nowrap">
					 <?PHP 
					$ref_search_name=$_REQUEST['search_name'];
					$ref_search_by=$_REQUEST['search_by'];
					$ref_search_type=$_REQUEST['search_type'];
					$ref_search_department=$_REQUEST['search_department'];
                        
					$ref_search_fano=$_REQUEST['from_ano'];
					$ref_search_tano=$_REQUEST['to_ano'];
					
					$ref_no_copy=$_REQUEST['no_copy'];
					if(!$ref_no_copy)$ref_no_copy=4;
					
					 ?>
				    <input name="search_name" type="text" class="form-control" id="search_name" size="75" placeholder="Accession number separated by comma" value="<?PHP echo addslashes($ref_search_name) ?>">				 	</td>
					 
					<td rowspan="3" valign="middle" nowrap="nowrap"><input name="searchbtn" type="submit" value="Search" class="btn btn-success" style="padding: 25px;
font-size: 1.5em;">   </td>
                  </tr>
					<tr>
                    <td height="40" nowrap="nowrap" class="label" valign="middle"> By	  </td> 
					<td nowrap="nowrap" valign="middle">
				<select name="search_type" class="form-control" id="search_type" >
				<option value="" >--All Resource--</option>	
						  <?PHP 
							$resource_type_array=array();
							$sql_section='SELECT * FROM  book_category_tb WHERE category="Resource"  AND del=1 ORDER BY category_order ASC';
							$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
							while(($row_section=mysqli_fetch_array($result_section))!=false)
							{	 
									$s_id=$row_section['id'];
									$category_name=$row_section['category_name']; 
									$category_name=stripslashes($category_name); 
									if($ref_search_type==$s_id)
									echo "<option value='$s_id' selected>$category_name</option>";
									else
									echo "<option value='$s_id'>$category_name</option>";
									$resource_type_array[$s_id]=stripslashes($category_name);
							}  
						  ?>
					    </select>				    </td>
					<td nowrap="nowrap" valign="middle" class="label">	Department			    </td>
					<td  nowrap="nowrap" valign="middle">
				<select name="search_department" class="form-control" id="search_department" >
				<option value="" >--All Department--</option>	
						  <?PHP
							$resource_transfer_array=array();
							$resource_department_array=array(); 
							$sql_section='SELECT * FROM  book_category_tb WHERE category="Department"  AND del=1 ORDER BY category_order ASC';
							$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
							while(($row_section=mysqli_fetch_array($result_section))!=false)
							{	 
									$s_id=$row_section['id'];
									$category_name=$row_section['category_name']; 
									$category_name=stripslashes($category_name);
									if($ref_search_department==$s_id)
									echo "<option value='$s_id' selected>$category_name</option>";
									else					
									echo "<option value='$s_id'>$category_name</option>";
									$resource_department_array[$s_id]=stripslashes($category_name);
							} 
									if($ref_search_department=='others')
									echo "<option value='others' selected>Others</option>";
									else					
									echo "<option value='others'>Others</option>";
									$resource_department_array['others']='Others';
							 
						   
						  ?>
					    </select>				    </td> 
					<td nowrap="nowrap" valign="middle"> 	  </td>
					</tr>
                        
                    <tr>
                      <td height="40" nowrap="nowrap" valign="middle"> From A.No.	  </td>
                     <td height="40" nowrap="nowrap" valign="middle" > <input name="from_ano" type="text" class="form-control" id="from_ano" size="15" placeholder="From Accession number" value="<?PHP echo addslashes($ref_search_fano) ?>">  </td> 
                      <td height="40" nowrap="nowrap" valign="middle"> To A.No.	  </td>
                     <td height="40" nowrap="nowrap" valign="middle"  > <input name="to_ano" type="text" class="form-control" id="to_ano" size="15" placeholder="To Accession number" value="<?PHP echo addslashes($ref_search_tano) ?>">  </td> 
                     
                    </tr>
                    
                     <tr>
                      <td height="40" nowrap="nowrap" valign="middle"> No. of Copy	  </td>
                     <td height="40" nowrap="nowrap" valign="middle" >
                         <?PHP
                           for($i=4;$i>0;$i--){
                               echo ' <label> <input name="no_copy" type="radio"  id="no_copy"  value="'.$i.'" '.($i==$ref_no_copy?'checked':'').' > '.$i.' &nbsp; </label> ';
                           }
                         ?>  </td> 
                      <td height="40" nowrap="nowrap" valign="middle">  </td>
                     <td height="40" nowrap="nowrap" valign="middle"  >    </td> 
                     
                    </tr>
					</table>
                                
                                
	   

					
                                          </div>
                                   <div class="col-sm-4" > 
                                       <?PHP 	if($_POST['searchbtn']=='Search' ) { ?> <button class="btn btn-info btn-lg" name="Printbtn" type="button" value="print" onclick="callPrintContent('final_result_span','0','barcode_style_id')"> Print</button> <?PHP } ?> 
                                        <p  style="color:#999;"><strong style="color:#333;">Note:</strong><br> 
                                        Print using firefox only.<br>
                                     In Firefox Browser for printing<br>  
                                    <strong style="color:#333;">Print Setup </strong><br> 
                                    <strong>Orientation:</strong> Portrait<br>
                                    <strong>Scale:</strong> 100%<br>
                                    <strong>Uncheck :</strong> Shrink to fit page width<br>
                                    <strong>Checked:</strong> Print Background<br>
                                    <strong>Margin, header & Footer:</strong> 0 & Blank<br>
                                    </p>
										 
										   </div>

                               </div>

                  <div class="fom-group">
						   <div class="col-sm-6">
								 <?PHP 


 	$flag=0;


 	if($_POST['searchbtn']=='Search' )
 	{

	include("files/certificate/barcodelib.inc.php");


 	$search_name=$_POST['search_name'];
 	$search_type=$_POST['search_type'];
 	$search_department=$_POST['search_department'];
 	$search_name=addslashes($search_name);
 	$search_by=addslashes($search_by);
 	$search_type=addslashes($search_type);
 	$search_department=addslashes($search_department);
 	$search_string_ref='';
 	if($search_name!='')
 	{
		$search_input_temp=explode(',',$search_name);
	  for($i=0;$i<sizeof($search_input_temp);$i++)
	  {
	  $search_input_temp[$i]=trim($search_input_temp[$i]);
	  if($search_input_temp[$i]!='')
	  {
	  $search_input_list.= ' accession_no="'.$search_input_temp[$i].'" OR';
	  }
	  }
	  if($search_input_list)
	  {
	  $search_input_list=substr($search_input_list,0,-2);
	  $search_string_ref=" AND ( $search_input_list ) ";
	  }

 	$search_label='  "<strong>'.$search_name.'</strong>" & ';
 	}

 	if($search_type!='')
 	{
 	$search_string_ref.=" AND resource_type='$search_type' ";
 	$search_label.=' "<strong>'.$resource_type_array[$search_type].'</strong>" resource & ';
 	}
 	if($search_department!='')
 	{
 	if($search_department=='Others')
 	$search_string_ref.=$department_not_like;
 	else
 	$search_string_ref.=" AND (resource_department='$search_department'
 	OR resource_department LIKE '$search_department%,'
 	OR resource_department LIKE ',%$search_department'
 	OR resource_department LIKE ',%$search_department%,') ";
 	$search_label.=' "<strong>'.$resource_department_array[$search_department].'</strong>" department & ';
 	}
       
if($ref_search_fano && $ref_search_tano && is_numeric($ref_search_fano) && is_numeric($ref_search_tano)){
 
$search_string_ref.=" AND  accession_no  >= '$ref_search_fano' AND accession_no <= '$ref_search_tano' ";
        
}
        

 	if($search_label!='')
 	$search_label=substr($search_label,0,-2)." ";

 	if($search_string_ref)
 	{
 	$query2="SELECT id, accession_no, call_number, copy_no, author_name   FROM book_tb  where  del =1  $search_string_ref ORDER BY accession_no ASC" ;
  
 	$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query2);
 	$row_count=mysqli_num_rows($result);
 	if($row_count>0)
 	{
 	echo '<span class="label mendatory">Search results:  '.$search_label.' & <strong>'.(mysqli_num_rows($result)+0).'</strong> found...</span>
 	<span  id="final_result_span"><div style="width:587px; padding:10px 5px 5px;">';
 	$counter = 0;
 	$row_count = $row_count*$ref_no_copy;
 	
 	while(($rows = mysqli_fetch_array($result)) != false)
 	{
	$lib_id= $rows['id'];
	$lib_accession_no=$rows['accession_no'];
	$lib_call_number=$rows['call_number'];
	$lib_copy_no=$rows['copy_no'];
	$lib_author_name=$rows['author_name'];
	
	$lib_rdata='<div style="width:90%; clear:both;">
	<div class="btxt">'.$lib_call_number.'</div>
	<div class="btxt">'.strtoupper(strtolower(substr(str_replace(' ','',$lib_author_name),0,4))).'</div>
	<div class="btxt">'.($lib_copy_no>0?'C'.$lib_copy_no:'').'</div>
	</div>';
	$lib_rdata1=$lib_call_number.'<br>'.strtoupper(strtolower(substr(str_replace(' ','',$lib_author_name),0,4))).' - '.($lib_copy_no>0?'C'.$lib_copy_no:'');
	
	$b_data=trim($lib_accession_no);
	//$b_data=ltrim($lib_accession_no,'0');
if($b_data){
$bar= new BARCODE();
if($bar==false)
{
die($bar->error());
}
$barnumber=$b_data;  // Data
$encode='CODE128'; 
$bar->setSymblogy($encode);
 //$bar->setHeight(25);  Height
 //$bar->setScale(1.5);    // Scale
$bar->setHeight(30);  // Height
$bar->setScale(1);    // Scale
$bar->setHexColor('#230000','#FFFFFF');  // Font Color && Bg Color
$return = $bar->genBarCode($barnumber,'png',$b_data); //file_type, File Name

$table_data="<table width='100%' height='100%' cellpadding='0' cellspacing='0'><tr><td valign='middle' align='center'>
<p style='font-family:arial; font-size:14px; font-weight: bold; padding:0px; margin:0px;'>APDCH Library</p><img src='files/certificate/images/$b_data.png' class='bkbarcode' /><p style='font-family:arial; font-size:11px; font-weight: bold; padding:0px; margin:0px;'>".$lib_accession_no."</p>".$lib_rdata."</td></tr></table>";
for($i=0;$i<$ref_no_copy;$i++){
$divclose='';

$counter++;

if($counter%2==1)
$style='bcol_1'; 
else{
$style='bcol_2'; 
 
if($row_count!=$counter)
$divclose='</div><div style="width:587px; padding:5px; margin:0px; clear: both; page-break-before: always;">';
 

}
/*
if($counter%3==0)
$style='bcol_1';
else if($counter%3==1) 
$style='bcol_2'; 
else{
$style='bcol_3'; 
$divclose='</div><div style="width:740px; height:1px; padding:0px; margin:0px; page-break-before: always;clear: both;"></div><div style="width:440px; height:100px; padding:0px; margin:0px; clear: both;">';
} */
if($i==3)
echo "<div class='$style'><table width='100%' height='100%' cellpadding='0' cellspacing='0'><tr><td valign='middle' align='center'>
<p style='font-family:arial; font-size:14px; font-weight: bold; padding:0px; margin:0px;'>APDCH Library<br>".$lib_accession_no."<br>".$lib_rdata1."</p></td></tr></table></div>".$divclose;
else
echo "<div class='$style'>$table_data</div>".$divclose;
/*
echo "<div class='$style'>
<table width='100%' height='100%' cellpadding='0' cellspacing='0'><tr><td valign='middle' align='center'>
<font style='font-family:arial; font-size: 18px;'></br></font>
<img src='certificate/images/$b_data.png' class='bkbarcode' /></br>
<font style='font-family:arial; font-size:16px; font-weight: bold;'>$b_data</font></td></tr></table></div>"; */	

}
 
 }



}
 	echo '</div></span>';
 	}
 	else
 	{
 	echo "<p class='text-danger'>No records found...</p>";
 	}
 	}
 	else
 	{
 	echo "<p class='text-danger'>Please select search option...</p>";
 	}
 	}

 		?>
                          </div>
                           <div class="col-sm-6">
                               <p  style="color:#999;"><strong style="color:#333;">Note:</strong><br> 
Barcode Printer Preference refer following image<br>   
</p>

<img src="img/barcode_print.png" width="300" /> </div>
                          
                          
						  </div>
						  </form>
				      <?PHP 
					    echo $report ?>
						</div>
                  </section>
                  </div>
                </aside>


              </div>



          </section>
      </section>
      <!--main content end-->
  </section>


     </section>
		 <textarea id="barcode_style_id" style="display:none;"><?PHP $style_txt="<style>body{margin: 0px; padding: 0px;}.bcol_1{width:145px; height:80px; margin:0px;float:left; }.bcol_2{width:150px; height:80px; margin:0px 5px 0px 0px;float:left;}.bcol_3{width:130px; height:90px; margin:0px 5px 0px 0px;float:left;}.btxt{width:33%; float:left; text-align:right; font-family:arial; font-size:10px; font-weight:bold;} </style>"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
<span id="update_script">  </span>

   <?PHP   echo $basic_js_details_array['basic']; ?>
  </body>
</html>
