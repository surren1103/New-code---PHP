<?PHP 
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
include_once('student_attendance.php');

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
		<?PHP   echo $basic_style_details_array['basic']; ?>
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



             <?PHP
             $sql_search="SELECT * FROM student_profile_tb WHERE del=1 AND register_no='$a_username' ";
             $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
             $row_stu=mysqli_fetch_array($result_search);
             $u_sid=$row_stu['id'];
             $u_admission_no=$row_stu['admission_no'];
             $u_course_id=$row_stu['course_id'];
             $u_uregister_no=$row_stu['uregister_no'];
             $u_register_no=$row_stu['register_no'];
             $u_student_name=$row_stu['student_name'];
             $u_student_initial=$row_stu['student_initial'];
			 
			 
			
			


             


             ?>
             <div class="col-xs-12">
             <section class="panel">
             <div class="col-xs-12">
             <div class="panel-body">
             <div class="form form-horizontal tasi-form">
             <div class="form-group ">
             <div class="row">
             <div class="col-xs-12 nopadding">
             <div class="col-xs-12" id="request_form" > <?PHP echo $report ?>
              <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" > <h4><?PHP echo $menu_details[0] ?></h4> <?PHP
    
     
    
           
            
                 
                 
                 
            if($u_register_no)
			{  
                $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND id=1';
                $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
                $row_c_academic=mysqli_fetch_array($result_c_academic);
                $academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
                $academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
                $academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];  
                $final_fee_name_details=array(); 
                $sql="SELECT * FROM  fee_label_master WHERE  del=1 ORDER BY fee_order ASC";
                $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
                while(($rows=mysqli_fetch_array($result))!=false)
                {
                $id=$rows['id'];
                $category_name=$rows['fee_name'];
                $final_fee_name_details[$id]=stripslashes($category_name); 
                }

                $default_bank='';
                $fee_bank_details=array();
                $sql="SELECT * from fee_bank_master WHERE del=1  ORDER BY bank_id ASC";
                $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
                while(($rows=mysqli_fetch_array($result))!=false)
                {
                $id=$rows['id'];
                $bank_id=$rows['bank_id'];
                $bank_name=$rows['bank_name']; 
                $bank_ptxt=$rows['bank_ptext']; 
                $acc_no=$rows['cbi_acc_no']; 
                $fee_bank_details[$id]['name']=stripslashes($bank_name); 
                $fee_bank_details[$id]['ptxt']=stripslashes($bank_ptxt); 
                $fee_bank_details[$id]['acc_no']=stripslashes($acc_no); 
                if($default_bank=='')$default_bank=$id;
                }
                
			 
                $admission_no=$u_register_no; 
                $paid_date_ref=strtotime(date('Y-m-d'));

                $sql_search="SELECT * FROM student_profile_tb WHERE del=1 AND register_no='$admission_no' ORDER BY created_dt DESC";
                $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
                $row_search=mysqli_fetch_array($result_search);
                $report='';
                if(mysqli_num_rows($result_search)>0)
                {
                $course_id=$row_search['course_id'];
                $st_id=$row_search['id'];
                $register_no=$row_search['register_no'];
                $student_name=$row_search['student_name'];
                $student_initial=$row_search['student_initial'];
                $admission_date=$row_search['admission_date'];
                $admission_year=$row_search['academic_year'];
                $admission_source=$row_search['admission_source'];
                $scholar_ship=$row_search['scholar_ship'];
                $caste_scholar_ship=$row_search['caste_scholar_ship'];
                    
                    $student_name=trim(stripslashes($student_name).' '.stripslashes($student_initial));
                $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND id="'.$course_id.'"';
                $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                $row_section=mysqli_fetch_array($result_section);
                $ref_course_name=$row_section['course_name'];
                $full_part_time=$row_section['full_part_time'];
                $degree_name=$row_section['degree_name'];
                $department_name=$row_section['department_name'];
                $course_duration=$row_section['course_duration']; 
                    

                 
 $final_fee_receipt='<h3 class="student_name">'.$student_name.'</h3> 
 <p> '.$register_no .' | '.$degree_name.' '.$department_name.'
            
            <table class="table table-bordered">
            <tr bgcolor="#F4F4F4">
            <th height="35">#</th>
            <th>Date</th>
            <th>Receipt No.</th>
            <th>Fee Name</th>
            <th>Amount</th>
            <th>Mode</th>
            <th>Transaction/Slip No.</th>
            <th>Reference</th>
            <th>Status</th>
            <th>Download</th>
           
            </tr>';
 
 
$fees_color_array=array('FFFFFF','F0F0F0','E0E0E0','D8D8D8','CCCCCC','C0C0C0','C0C0C0','C0C0C0','C0C0C0','C0C0C0','C0C0C0','C0C0C0','C0C0C0','C0C0C0','C0C0C0','C0C0C0');
$year_name_array=array('1' => 'I', '2' => 'II', '3' => 'III', '4' => 'IV', '5' => 'V');               
                
                	$receipt_counter=0;
$sql_receipt="SELECT DISTINCT(receipt_no) FROM student_fee WHERE register_no='$admission_no' AND del=1   ORDER BY id DESC";
$result_receipt=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_receipt);
if(mysqli_num_rows($result_receipt)>0)
{
 

while(($row_receipt=mysqli_fetch_array($result_receipt))!=false)
{
$ref_receipt_no=$row_receipt['receipt_no'];

 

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
$payment_type_label='R.No: '.($cheque_no?$cheque_no.'/':'APS').$slip_id;
    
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
$fee_name_post_str=' : <strong>'.$fee_amount.'</strong>';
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
$fee_type_name_arr[]=$fee_type_name.' - Balance Amount'.$fee_name_post_str;
 


}
if($fine_amount>0)
{
$ref_total_fee_amount+=$fine_amount;
$fee_type_name_arr[]='Fine  : <strong>'.$fine_amount.'</strong>'; 
}
if($discount_amount>0)
{
$ref_total_fee_amount-=$discount_amount;
$fee_type_name_arr[]='Concession  : <strong>'.$discount_amount.'</strong>'; 
}

 
 
if($ref_total_fee_amount>0)
{
$feename_string=implode('<br>',$fee_type_name_arr);
    
  $final_fee_receipt_array[strtotime($transaction_date)][]='
                 <td>'.date('d-m-Y', strtotime($paid_date)).'</td>
                 <td>'.str_replace($receipt_replace,$receipt_replace.' ',$ref_receipt_no).'</td>
                 <td>'.$feename_string.'</td>
                 <td>'.$ref_total_fee_amount.'</td>
                 <td>'.$transaction_mode.'</td> 
                 <td>'.$transaction_slip_no.'</td>  
                 <td>'.$payment_type_label.'</td> 
                 <td>Success</td>
                 <td><a href="fee_paid_pdf_v1.php?id='.$ref_receipt_no .'" target="_blank"><input type="button" value=" PDF " id="download_pdf" name="download_pdf" class="btn btn-primary"/></a><input type="hidden" id="hd_receipt" name="hd_receipt" value="'.$ref_receipt_no.'" /><span id="suppInfo"></span></td>
                 </tr>';
    
    
 
}
 
}
}
                    
                    

  $result_receipt=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  receipt_no, paid_amount, slip_details, created_dt, f_status FROM  fee_slip_online WHERE del=1  AND register_no='$admission_no' AND f_status!='success' ");
if(mysqli_num_rows($result_receipt)>0)
{ 
  while(($row_receipt=mysqli_fetch_array($result_receipt))!=false){ 
    $customer_id=$row_receipt[0];
    $fee_amount=$row_receipt[1];
    $slip_details=$row_receipt[2];
    $transaction_date=$row_receipt[3];
    $f_status=$row_receipt[4];
      
    $fdata=json_decode($slip_details, true);   
    $fee_paid_details=$fdata['paid']; 
    $fee_profile_array=$fdata['profile'];
    $fine_amount='';
    $discount_amount='';
    $fee_type_name_arr=array(); 
    foreach($fee_paid_details as $ftype=>$ftype_details)
    {
        foreach($ftype_details as $feeid => $fee_details)
        { 
            
        $fee_type_name_arr[]='<span style="color:#999;">'.substr($fee_details['acyear'],2,2).substr($fee_details['acyear'],7,2).strtoupper(substr($fee_details['abatch'],0,1)).$year_name_array[$fee_details['cyear']].'</span> - '.stripslashes($final_fee_name_details[$fee_details['name']]).' : <strong>'.$fee_details['paid'].'</strong>';
         
        
        if($fee_details['fine']>0) $fine_amount+=$fee_details['fine'];
        if($fee_details['dis']>0) $discount_amount+=$fee_details['dis'];
        }
       
    }
      
    if($fine_amount>0)
    { 
        $fee_type_name_arr[]='Fine  : <strong>'.$fine_amount.'</strong>'; 
    }
    if($discount_amount>0)
    { 
        $fee_type_name_arr[]='Concession  : <strong>'.$discount_amount.'</strong>'; 
    }
      
   if($fee_amount>0)
    {
      
    $sql_ref=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT txn_no, error_desc FROM `online_payment_tb` WHERE customer_id='APS".$customer_id."'")); 
    $transaction_slip_no=$sql_ref[0]; 
    $transaction_error=$sql_ref[1]; 
        
      $feename_string=implode('<br>',$fee_type_name_arr);

      $final_fee_receipt_array[strtotime($transaction_date)][]='
                     <td>'.date('d-m-Y', strtotime($fee_profile_array['paid_date'])).'</td>
                     <td>-</td>
                     <td>'.$feename_string.'</td>
                     <td>'.$fee_amount.'</td>
                     <td>Online</td> 
                     <td>'.$transaction_slip_no.'</td>  
                     <td>R.No: APS'.$customer_id.($transaction_error?'<br>'.$transaction_error:'').'</td> 
                     <td>'.($f_status?$f_status:'Failed').'</td>
                     </tr>FT';



    }
      
      
  }
}

                    $r_counter=0;
                    if(sizeof($final_fee_receipt_array)>0){
                        krsort($final_fee_receipt_array);
                     foreach($final_fee_receipt_array as $datetime => $transaction_details ){
                        foreach($transaction_details as $transaction_row){
                            $bgcolor='';  
                            if(substr($transaction_row,-2)=='FT'){
                                $transaction_row=substr($transaction_row,0,-2);
                                $bgcolor='bgcolor="#FCC0C0"';
                            }
                             
                            $final_fee_receipt.='<tr '.$bgcolor.'><td height="35">'.(++$r_counter).'</td>'.$transaction_row;
                        } 
                     }
                    }
                    
                    echo $final_fee_receipt.'</table>';
              
                }
                else
                {
                $roll_report="<span class='search_report'>Invalid Roll Number</span>";
                $ref_fee_details='';
                } 
                  } ?> </form>
                
                  </div>

 
             </div>

             </div>
             </div>
             </div>
             <?PHP  echo $report ?>
             </div></div>
                   </section>
             </div>

           </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>



   <?PHP 
    

     echo $basic_js_details_array['basic'];?>
      <script src="student_fee_add.min.js?v=2" type="text/javascript"></script>

  </body>
</html>
