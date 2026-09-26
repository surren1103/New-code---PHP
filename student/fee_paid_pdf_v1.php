<?PHP 
session_start();
if(!$_SESSION['suclgusername_login']){
    header("location:logout.php");
    }
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');


$ref_receipt_no=$_GET['id'];



/*include("../assets/mpdf/mpdf.php");
$mpdf=new mPDF('c','A4','','',0,0,0,0,0,0);*/
require_once __DIR__ . '/assets/mpdf/vendor/autoload.php';  
$mpdf = new \Mpdf\Mpdf([
	'mode' => 'c',
	'format' => 'A4',
	'margin_left' => 0,
	'margin_right' => 0,
	'margin_top' => 0,
	'margin_bottom' => 0,
	'margin_header' => 0,
	'margin_footer' => 0
]);

$mpdf->displayDefaultOrientation = true;



$stylesheet = file_get_contents('/home/rit/public_html/cis/css/event_pdf.css');
$mpdf->WriteHTML($stylesheet,1);


/////////////////////Student Profile//////////////////////////
$sql_search="SELECT * FROM student_profile_tb WHERE del=1 AND register_no='$a_username'";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"],  $sql_search);
$row_search=mysqli_fetch_array($result_search);
$student_name=$row_search['student_name'];
$student_initial=$row_search['student_initial'];
$father_name=$row_search['father_name'];
$father_initial=$row_search['father_initial'];
$course_id=$row_search['course_id'];
$admission_year=$row_search['academic_year'];

///////////////////////Course/////////////////////////////////
$sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND id="'.$course_id.'"';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"],  $sql_section);
$row_section=mysqli_fetch_array($result_section);
$ref_course_name=$row_section['course_name'];
$full_part_time=$row_section['full_part_time'];
$degree_name=$row_section['degree_name'];
$department_name=$row_section['department_name'];
$course_duration=$row_section['course_duration'];


$final_fee_name_details=array(); 
                $sql="SELECT * FROM  fee_label_master WHERE  del=1 ORDER BY fee_order ASC";
                $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
                while(($rows=mysqli_fetch_array($result))!=false)
                {
                $id=$rows['id'];
                $category_name=$rows['fee_name'];
                $final_fee_name_details[$id]=stripslashes($category_name); 
                }

$student_name=ucwords($student_name).' '.strtoupper($student_initial);
$degree_name=ucwords($degree_name).' '.strtoupper($department_name).$section_name.' '.$admission_year;
//////////////////Student Fee/////////////////////////////

$sql_dreceipt="SELECT * FROM student_fee WHERE receipt_no='$ref_receipt_no' AND del=1";
$result_dreceipt=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_dreceipt);
$f=0;
$ref_total_discount_amount=0;
$ref_total_fee_amount=0;
$fees_list_details='';
$note_book_fee_name='';
$note_book_fee_amount='';
$abacus_fee_name='';
$abacus_fee_amount='';
$special_fee_amount=0;
$fee_type_name_arr=array();
$final_payment_label=array();
$receipt_replace='';
$payment_type_label='-';
$transaction_mode='';
$transaction_slip_no='';
$transaction_date='';
while(($row_dreceipt=mysqli_fetch_array($result_dreceipt))!=false)
{
$paid_date=$row_dreceipt['paid_date'];
$fee_id=$row_dreceipt['fee_id'];
$fee_type=$row_dreceipt['fee_name'];
$fee_amount=$row_dreceipt['fee_amount'];
$fine_amount=$row_dreceipt['fine_amount'];
$discount_amount=$row_dreceipt['discount_amount'];
$payment_no=$row_dreceipt['payment_no'];
$fee_odd_even=$row_dreceipt['odd_even_sem'];
$amount_type=$row_dreceipt['amount_type'];
$amount_details=$row_dreceipt['amount_details'];
$admission_year=$row_dreceipt['admission_year'];
$academic_year=$row_dreceipt['academic_year'];
$academic_batch=$row_dreceipt['academic_batch'];  	
$class_year=$row_dreceipt['class_year']; 
$created_by=$row_dreceipt['created_by'];
$transaction_date=$row_dreceipt['created_dt'];
$slip_id=$row_dreceipt['slip_id'];
    

if($receipt_replace=='')
{
$sqlft=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.fee_id, A.fee_type FROM fee_type_master AS A INNER JOIN fee_name_master AS B ON A.id=B.fee_type WHERE A.del=1 AND B.del=1 AND B.id='$fee_id'");
$rowft=mysqli_fetch_array($sqlft);
$receipt_replace=$rowft[0];
$receipt_fee_type=$rowft[1];
}

if($transaction_mode=='')
{
$transaction_mode=$amount_type;
    
$amount_details_temp=explode('^^^',$amount_details);
$cheque_no=$amount_details_temp[0];
$cheque_date=$amount_details_temp[1];
$cheque_amount=$amount_details_temp[2];
$cheque_bank_name=$amount_details_temp[3];
  
if($cheque_no &&  $amount_type=='Bank' )
$payment_type_label='T.No: '.$cheque_no; 
if($amount_type=='Online' && $slip_id)
$payment_type_label='Challan No: '.($cheque_no?$cheque_no.'/':'APS').$slip_id;
    
if($amount_type=='Cheque' && $cheque_no)
$payment_type_label='Cheque No: '.$cheque_no;
if($amount_type=='D.D' && $cheque_no)
$payment_type_label='D.D No: '.$cheque_no;

if($cheque_date )
$payment_type_label.='<br>Date: '.$cheque_date;
if($cheque_bank_name)
$payment_type_label.='<br>Bank: '.$cheque_bank_name;
if($cheque_amount)
$payment_type_label.='<br>Amount: '.$cheque_amount;	
 
$check_bill=1;   
if(strtolower($amount_type)=='online'){
$sql_ref=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT txn_no FROM `online_payment_tb` WHERE customer_id='APS".$slip_id."' ")); 
$transaction_slip_no=$sql_ref[0];
if($transaction_slip_no)
$check_bill=0;
}
if($check_bill==1){ 
$sql_ref=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT group_id, GROUP_CONCAT(CONCAT(bank_id,'__',receipt_no) SEPARATOR ','), register_no  FROM  fee_slip_tb WHERE del=1  AND group_id='$slip_id'   GROUP BY group_id "));
$bank_receipt_id=$sql_ref[1];
$bank_receipt_list=explode(',',$bank_receipt_id);
$f_receipt_list='';
foreach($bank_receipt_list as $br_list)
{
     $br_tmp=explode('__',$br_list);
     $f_receipt_list.=$fee_bank_details[$br_tmp[0]]['ptxt'].str_pad($br_tmp[1], 4,"0",STR_PAD_LEFT).', ';
}
$transaction_slip_no=substr($f_receipt_list,0,-2);
}
    
}
$fee_name_post_str=' : <strong>'.IND_money_format($fee_amount).'</strong>';
$fee_type_name='<span style="color:#999;">'.substr($academic_year,2,2).substr($academic_year,7,2).strtoupper(substr($academic_batch,0,1)).$year_name_array[$class_year].'</span> - '.stripslashes($final_fee_name_details[$fee_type]);
$sql_tfee="SELECT * FROM fee_name_master  where  del =1 AND 	id='$fee_id'";
$result_tfee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_tfee);
$row_tfee=mysqli_fetch_array($result_tfee);
$tfee_amount=$row_tfee['fee_amount'];
$ref_total_fee_amount+=$fee_amount;
if($payment_no==1 && $tfee_amount<=$fee_amount && $final_fee_label[$fee_odd_even]=='')
$fee_type_name_arr[]=$fee_type_name.$fee_name_post_str;
else if($payment_no==1 && $tfee_amount>$fee_amount && $final_payment_label[$fee_odd_even]!=' Balance Payment')
$fee_type_name_arr[]=$fee_type_name.' - Part Payment'.$fee_name_post_str;
else if($payment_no>1)
$fee_type_name_arr[]=$fee_type_name.' - Balance Payment'.$fee_name_post_str;
 

}
if($fine_amount>0)
{
$ref_total_fee_amount+=$fine_amount;
$fee_type_name_arr[]='Late Fee Fine  : <strong>'.IND_money_format($fine_amount).'</strong>'; 
}
if($discount_amount>0)
{
$ref_total_fee_amount-=$discount_amount;
$fee_type_name_arr[]='Concession : <strong>(-)'.IND_money_format($discount_amount).'</strong>'; 
}

//////////////////////Print Format////////////////////////////
$application_format_array=array(); 
$sql_c_academic='SELECT * FROM basic_banner_tb WHERE del=1 AND id=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"],  $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$banner_image=$row_c_academic['banner_image'];
if($banner_image)
{
$application_format_array['header_format']="<img src='../img/global_images/$banner_image'  width='45%' />";
}

////////////////Barcode///////////////////////////////////
include_once("../files/certificate/barcode.inc.php"); 
$bar= new BARCODE();
	if($bar==false)
	{
		die($bar->error());
	}
	$barnumber=$ref_receipt_no;  // Data
	$encode='CODE128';
	$bar->setSymblogy($encode);
	$bar->setHeight(30);  // Height
	$bar->setScale(1);    // Scale
	$bar->setHexColor('#230000','#FFFFFF');  // Font Color && Bg Color
	$return = $bar->genBarCode($barnumber,'png',$b_data); //file_type, File Name

$barcode_image="<img src='../files/certificate/images/$b_data.png' />";
////////////////////////////////////////////////////////////////////

$fee_name_str_label='FEE RECEIPT';

$feename_string=implode('<br>',$fee_type_name_arr);
///////////////////////////////////////////////////////////////////


$print='<div id="container" style="min-height:512px;width:100%; height:auto;padding:40px;">
  <table align="center" border="0" cellpadding="2" cellspacing="2" width="100%">
	<tbody>
	<tr>
	  <td colspan="2" valign="top">
	  <div id="top">
	  <table border="0" cellpadding="2" cellspacing="2" width="100%" >
  <tbody><tr>
	  <td height="92" valign="middle"  ><h2>'.$application_format_array['header_format'].'</h2></td>
	  <td colspan="3"  align="center"  valign="middle" ><p class="receipt"   style="font-size:16px;"><strong>'.$fee_name_str_label.'</strong></p></td>
	  </tr>
</tbody></table>
	  </div></td>
	</tr>
	<tr>
	  <td colspan="2" height="81"><table border="0" cellpadding="2" cellspacing="2" width="85%"  align="center" >
		<tbody>
		  <tr>
			<td valign="top"><table align="right" border="0" cellpadding="2" cellspacing="2" width="100%">
			  <tbody>
			  
			
			<tr>
				  <td align="left" valign="middle" width="40%" ><p class="content3"  ><strong>Receipt No:</strong> '.str_replace($receipt_replace,$receipt_replace.'',$ref_receipt_no).'</p></td>
				  
				  <td align="left" valign="middle"  ><p class="content3"  ><strong>-</strong>'.$challan_no.'</p></td>
				  <td align="left" valign="middle" width="30%" ><p class="content3"  ><strong>Date:</strong> '.date('d-m-Y', strtotime($paid_date)).'</p></td>
				</tr>
					<tr>
				  <td align="left" valign="middle" colspan="3" ><p class="content3"  ><strong>Student Name:</strong> '.$student_name.'</p></td>
				</tr>
					<tr>
				  <td align="left" valign="middle" colspan="3" ><p class="content3"  ><strong></strong> '.$a_username.' | '.$degree_name.'</p></td>
				</tr>
			  </tbody>
			</table></td>
		  </tr>
	  </tbody></table></td>
	</tr>
	<tr>
	  <td colspan="2"><table class="fees_table" align="right" border="0" cellpadding="0" cellspacing="0"  width="85%"  align="center" >
		<tbody>
		 <tr>
			<td class="fees_table_td" align="center" bgcolor="#F0F0F0"   valign="middle" width="37%" style="border-bottom:thin solid #d4d4d4;border-right:thin solid #d4d4d4;"><p class="name"> Particulars
			</p></td>
			<td class="fees_table_td" align="center" bgcolor="#F0F0F0" valign="middle" width="21%" style="border-bottom:thin solid #d4d4d4"><p class="name">Amount (Rs.)</p>
			  </td>
		  </tr>
		  <tr>
			<td class="fees_table_td" align="left" padding-left="15px" bgcolor="#FFFFFF" valign="middle"  width="37%"  style="padding-top:15px;padding-bottom:15px;border-bottom:thin solid #d4d4d4;border-right:thin solid #d4d4d4"><p class="name">
			 '.$feename_string.'</p></td>
			<td class="fees_table_td" align="center" bgcolor="#FFFFFF" valign="middle" width="21%" style="border-bottom:thin solid #d4d4d4;" ><p class="name"><strong>'.IND_money_format($ref_total_fee_amount).'</strong></p>
			  </td>

		  </tr>
		  <tr>
		  <td colspan="2" class="fees_table_td" align="left" bgcolor="#FFFFFF" valign="middle" height="50">	<p class="name">In words: ' . ucwords(convertNumberToWords($ref_total_fee_amount)) . ' Rupees only. </p></td></tr>
		  </tbody>
	  </table></td>
	</tr>
	
	<tr>
	  <td height="115">
	  <table border="0" cellpadding="0" cellspacing="0" width="85%"  align="center">
		<tbody>
		 <tr height="45" width="100%">
		<td class="fees_table_td" align="left" bgcolor="#FFFFFF" valign="middle" height="50"><p class="name"><strong>Received by: </strong>'.(($amount_type=='Online' && $slip_id!='')?'Online':$amount_type).'<br> '.$payment_type_label.'<br>'.(($amount_type=='Online')?'Transaction No: ':$amount_type).' '.$transaction_slip_no.'</p></td>
		<td align="center" width="37%"><img src="img/seal.png" class="seal" style="margin-left:160px;"></td>
			
		  </tr>
		

	
		<tr>
		  <td height="67" align="left" colspan="2" style="padding-left:5px;font-size:11px;display:none;"> Note: Parents are requested to preserve this receipt for future clarifications in respect of fee paid by you.  Fee once paid will not be refunded or transferred.  Cheque subject to realization.Its a computer generated receipt.</td>
		  
		  </tr>
	  </tbody></table></td>
	</tr>
	<tr><td style="border-bottom:thin solid #d4d4d4;" width=100%></td></tr>
  </tbody></table>
</div>

';
$mpdf->WriteHTML($print);

/*	<tr>
		  <td>&nbsp; '.$barcode_image.' </td>
		  <td height="23" align="center"><p class="content">Principal</p></td>
		</tr>*/


// Output a PDF file directly to the browser
//$mpdf->Output('');
// Output a PDF file download
$mpdf->Output($a_username.'_'.$ref_receipt_no.'.pdf', 'D');

?>