<?PHP 
session_start();
if(empty($_SESSION['empusername_login'])){
header("location:logout");
exit;   // stop here: without exit the script went on and returned the page with its data to requests without a session
}

error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/payroll_statutory_lib.php');
require_once(dirname(__FILE__) . '/payroll_period_lib.php');   // resignation eligibility by payroll period

$a_username=$_SESSION['empusername_login'];
require_once 'assets/excel/PHPExcel.php';


// print_r($_GET);
// exit;

$objPHPExcel = new PHPExcel();

if($_GET['flag']==1)
{

$objPHPExcel->getProperties()->setCreator($a_username)
							 ->setLastModifiedBy($a_username)
							 ->setTitle("Payroll individual Bank Details")
							 ->setSubject("Payroll individual Bank Details")
							 ->setDescription("Payroll individual Bank Details")
							 ->setKeywords("Payroll individual Bank Details")
							 ->setCategory("Payroll individual Bank Details");
	
$objPHPExcel->setActiveSheetIndex(0);
$objPHPExcel->getActiveSheet()->setCellValue('A1', 'Type');

 $objPHPExcel->getActiveSheet()->setCellValue('B1', 'Amount');
 
 $objPHPExcel->getActiveSheet()->setCellValue('C1', 'Date');
 $objPHPExcel->getActiveSheet()->setCellValue('D1', 'Name');
 $objPHPExcel->getActiveSheet()->setCellValue('E1', 'Acc. No');
 $objPHPExcel->getActiveSheet()->setCellValue('F1', 'Email');
  $objPHPExcel->getActiveSheet()->setCellValue('G1', 'Reason');
  $objPHPExcel->getActiveSheet()->setCellValue('H1', 'From Bank');
 $objPHPExcel->getActiveSheet()->setCellValue('I1', 'Ref No');
 $objPHPExcel->getActiveSheet()->setCellValue('J1', 'IFSC');
 $objPHPExcel->getActiveSheet()->setCellValue('K1', 'Reason');
  $objPHPExcel->getActiveSheet()->setCellValue('L1', 'Cell No');
  
//   $objPHPExcel->getActiveSheet()->setCellValue('A1', 'Type');
// $objPHPExcel->getActiveSheet()->setCellValue('A1', 'Staff ID');
//  $objPHPExcel->getActiveSheet()->setCellValue('B1', 'Staff Name');
 
//  $objPHPExcel->getActiveSheet()->setCellValue('C1', 'A/C No.');
//  $objPHPExcel->getActiveSheet()->setCellValue('D1', 'Amount(Rs)');
//  $objPHPExcel->getActiveSheet()->setCellValue('E1', 'Mail ID');
//  $objPHPExcel->getActiveSheet()->setCellValue('F1', 'IFSC Code');
//   $objPHPExcel->getActiveSheet()->setCellValue('G1', 'Mobile No.');

// Auto-size columns A to L
for ($col = 'A'; $col <= 'L'; $col++) {
    $objPHPExcel->getActiveSheet()->getColumnDimension($col)->setAutoSize(true);
    // Make content in the column bold
    $objPHPExcel->getActiveSheet()->getStyle($col . '1')->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getStyle($col . '1')->getNumberFormat()->setFormatCode(PHPExcel_Style_NumberFormat::FORMAT_TEXT);
    
    // for ($row = 1; $row <= $objPHPExcel->getActiveSheet()->getHighestRow(); $row++) {
    //     $cell = $objPHPExcel->getActiveSheet()->getCell($col . $row);
    //     $cell->setValueExplicit($cell->getValue(), \PHPExcel_Cell_DataType::TYPE_STRING); // Set cell value as text
    // }
    
}

// Freeze the first row
$objPHPExcel->getActiveSheet()->freezePane('A2');

$objPHPExcel->getActiveSheet()->getStyle('A1:L1')->applyFromArray(
	array(
			'fill' => array(
	 			'type'       => PHPExcel_Style_Fill::FILL_SOLID,
	 			'color' => array(
	 				'argb' => 'F1B9AC'
	 			),
	 			
	 		)
		)
);



 
 
 //$objPHPExcel->getActiveSheet()->setCellValue('M1', 'Current Increment');
 //$objPHPExcel->getActiveSheet()->setCellValue('N1', 'New Gross Salary');
 
/********************Department List*******************************/
$sql_section2='SELECT * FROM  staff_dept_master WHERE  del=1 ORDER BY d_order ASC';

$result_section2=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section2);
while(($row_section2=mysqli_fetch_array($result_section2))!=false)
{
$c_id=$row_section2['id'];
$category_name=$row_section2['name'];
$category_name=stripslashes($category_name);
$department_array[$c_id]=htmlentities($category_name,ENT_QUOTES);
}


 ////////////////////// Designation List////////////////////
     $sql_section='SELECT * FROM  staff_desg_master WHERE  del=1 ORDER BY d_order ASC';
     $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
     while(($row_section=mysqli_fetch_array($result_section))!=false)
     {
         $c_id=$row_section['id'];
         $category_name=$row_section['name'];
         $category_name=stripslashes($category_name);
         $designation_array[$c_id]=$category_name;
     }

//////////////////////Get Category Order////////////////

     $sql_cat='SELECT * FROM basic_setup_payroll_tb WHERE del=1 order by payroll_type ASC';
     $result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
     $ptarray=array();

     while(($rows_cat = mysqli_fetch_array($result_cat)) !=false)
     {
          $id_1=$rows_cat['id'];

          $ptarray[$id_1]['id']=$rows_cat['id'];
          $ptarray[$id_1]['pf_calculation']=$rows_cat['pf_calculation'];
          $ptarray[$id_1]['pf_percentage']=$rows_cat['pf_percentage'];
          $ptarray[$id_1]['salary_limit']=$rows_cat['salary_limit'];
          $ptarray[$id_1]['pf_amount']=$rows_cat['pf_amount'];
          $ptarray[$id_1]['esi_calculation']=$rows_cat['esi_calculation'];
          $ptarray[$id_1]['esi_limit']=$rows_cat['esi_limit'];
          $ptarray[$id_1]['esi_amount']=$rows_cat['esi_amount'];

          $ptarray[$id_1]['basic_pay']=$rows_cat['basic_pay'];
          $ptarray[$id_1]['basic_margin']=$rows_cat['basic_margin'];
          $ptarray[$id_1]['hra_allowance']=$rows_cat['hra_allowance'];
          $ptarray[$id_1]['d_allowance']=$rows_cat['d_allowance'];
          $ptarray[$id_1]['m_allowance']=$rows_cat['m_allowance'];
          $ptarray[$id_1]['c_allowance']=$rows_cat['c_allowance'];
          $ptarray[$id_1]['tds_limit']=$rows_cat['tds_limit'];
          $ptarray[$id_1]['payroll_start']=$rows_cat['payroll_start'];

     }

$staff_order=getstaffOrder();
     $staff_order_str="";
     if($staff_order)
     $staff_order_str=" ORDER BY FIELD(A.id, $staff_order)";
     
     
     $payroll_month_ref=$_GET['payroll_month'];
     
     $search_category_ref='';
          if($payroll_month_ref)
          {
          $sql_student="Select DISTINCT(B.id),B.category_name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1 AND (A.releaving_date > DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.category='Category'  ORDER BY B.category_order ASC";
          $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
          while(($rows_student=mysqli_fetch_array($result_student))!=false)
          {
          $class_course_id=$rows_student[0];
          $class_course_ref=$rows_student[1];

          $sql_month=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM staff_payroll_log where del=1 AND payroll_month='$payroll_month_ref' AND payroll_type='$class_course_id'"));
          if($sql_month>0){

          if(in_array($class_course_id,$search_category??[])==true){
          $search_category_ref.=" A.job_category='$class_course_id' OR";
        //   echo "<option value='".$class_course_id."' selected>".$class_course_ref."</option>";
          }
        //   else
        //   echo "<option value='".$class_course_id."' >".$class_course_ref."</option>";
          }


          }
          }

          if($search_category_ref)
          {
               $search_category_ref=" AND (".substr($search_category_ref,0,-2).")";
          }

$report_for_ref=$_GET['title'];
    
    // $search_category_ref=$s_input['staff_catergory'];
    $row_per_page=25;
    // $staff_order_str=$s_input['staff_order'];

    // $ptarray=$s_input['payroll_setup'];
    // $designation_array=$s_input['designation'];
    $print_setup=$_GET['print_setup'];
   // $signature_table=$print_setup['signature'];
    $g_date_time='';
    $g_username='';
    $transfer_ref=$_GET['transfer_ref'];
    // $department_array=$s_input['department'];
    // $ref_copy_type=$s_input['copy_type'];
    // if($ref_copy_type)$ref_copy_type=' ('.$ref_copy_type.')';
    $total_row=array();
    $sub_total_row=array();
    $table_content_details='';
    $table_content_temp='';
    $final_total_details=array();



//      $sql_section='SELECT * FROM  edu_setup_tb WHERE category="Bank" '.($transfer_ref?'AND id="'.$transfer_ref.'"':'').' AND del=1 ORDER BY category_order ASC';

//      $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
//      $bank_name_list=array();
//      $ref_title='';
//      while(($row_section=mysqli_fetch_array($result_section))!=false)
//      {
//           $bank_id=$row_section['id'];
//           $bank_name=$row_section['category_name'];
//           $bank_short_name=$row_section['category_sname'];
//           $bank_name=stripslashes($bank_name);
//           $bank_short_name=stripslashes($bank_short_name);

//           $bank_name_list[$bank_id]=$bank_name;
//           $final_total_details[$bank_id]['name']=$bank_short_name;

//           $ref_title='Bank: '.$bank_name;
//      }
//      if($transfer_ref=='cheque' || $transfer_ref=='')
//      {
//           $bank_name_list['cheque']='Cheque';
//           $final_total_details['cheque']['name']='';
//           $ref_title='Mode of Payment: Cheque';
//      }

//      $header_text[0]=$print_setup['title'];
//      $header_text[1]=$ref_title;
//      $header_text[2]=date('F Y',strtotime($payroll_month_ref)).' '.$ref_copy_type;
//      $header_text['generated_by']='Generated by '.$g_username.' on '.$g_date_time;
//      $g_page_height=$print_setup['home_height'];
//      $g_page_height1=$print_setup['inner_height']; 
//      $header_text1=array();
//     //  if($print_setup['no_header']!=1)
//     //  $header_text1=callPrintHeader($header_text,$print_setup,'large','pass');


//   foreach($bank_name_list as $bank_id => $bank_name)
//   {


//      $table_header="
//      <p class='header1'>".$print_setup['body_title']." &nbsp;</p>".'
//      <table class="table-bordered" cellpadding="3" cellspacing="0" >
//      <thead><tr bgcolor="#e7e7e7">
//      <th width="50" height="35" valign="top" align="center">#</th>
//      <th width="60" valign="top" align="center">S.ID</th>
//      <th width="250" valign="top" align="center">Name</th>
//      <th width="150" valign="top" align="center">Department </th>
//      <th width="150" valign="top" align="center">Designation</th>
//      <th width="150" valign="top" align="center">A/C No.</th>
//      <th width="100" valign="top" align="center">Amount<br>(Rs)</th>
//      </tr></thead><tbody>';
// $total_search_str='';
// if($bank_id=='cheque')
// {
//      $total_search_str=" AND B.pay_type='Cheque' ";
//      $filter_results=array('cheque' => " AND B.pay_type='Cheque'");
// }
// else
// {
//      $total_search_str=" AND B.pay_type!='Cheque' AND B.pay_bank='$bank_id' ";
//      $filter_results=array('transfer' => " AND B.pay_type!='Cheque' AND B.pay_bank='$bank_id' ");
// }

// $counter=0;
// $wcounter=1;
// $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.id), A.staff_id, A.staff_title, A.staff_name, A.staff_initial, A.att_category,  B.net_pay, B.pay_bank FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref $total_search_str  AND B.payroll_month='$payroll_month_ref'  ");

// $total_counter=mysqli_num_rows($result);
// $total_page_counter=ceil($total_counter/$row_per_page);
// $f_page_counter=1;
// $p_counter=array();

// foreach($filter_results as $ft_type => $fstr)
// {

// $sql="SELECT DISTINCT(A.id), A.staff_id, A.staff_title, A.staff_name, A.staff_initial, A.att_category,  B.net_pay, B.pay_type, B.pay_bank, B.designation, B.department FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref $fstr  AND B.payroll_month='$payroll_month_ref'  $staff_order_str ";

// $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
// $trow=mysqli_num_rows($result);
// $t_row_count=0;
// while(($rows=mysqli_fetch_array($result))!=false)
// {
//     $g_s_id = $rows[0];
//     $g_staff_id=$rows[1];
//     $g_staff_title=$rows[2];
//     $g_staff_name=$rows[3];
//     $g_staff_initial=$rows[4];
//     $g_att_category=$rows[5];
//     $g_net_pay=$rows[6];
//     $g_pay_type=$rows[7];
//     $g_pay_bank=$rows[8];
//     $g_designation=$rows[9];
//     $g_department=$rows[10];
    
//     if($g_net_pay>0 || $g_net_pay<0)$p_counter[$ft_type]++;

//     if(trim($g_staff_title))
//     $g_staff_title.='. ';
//     $staff_name=$g_staff_title.trim($g_staff_name.' '.$g_staff_initial);
//     $designation=$designation_array[$g_designation];
//     $department=$department_array[$g_department];
// $wcounter++;
//     $table_content_temp.='<tr>
//     <td height="25">'.(++$counter).'</td>
//     <td nowrap>'.$g_staff_id.'</td>
//     <td nowrap>'.$staff_name.'</td>
//     <td nowrap>'.$department.'</td>
//     <td nowrap>'.$designation.'</td>
//     <td nowrap>'.$g_pay_type.'</td>
//     <td class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$g_net_pay").'</td>
//     </tr>';
    
//     // $test=123456789;//testing purpose
//     // $g_pay_type=$g_pay_type.$test;
//     //  $objPHPExcel->getActiveSheet()->setCellValue('A'.$wcounter, $g_staff_id)
//     //                           ->setCellValue('B'.$wcounter, $staff_name)
//     //                           ->setCellValue('C'.$wcounter, $department)
//     //                           ->setCellValue('D'.$wcounter, $designation)
//     //                           ->setCellValue('E'.$wcounter, $g_pay_type)
//     //                           ->setCellValue('F'.$wcounter, IND_money_format("$g_net_pay"));
    
//     $objPHPExcel->getActiveSheet()
//     ->setCellValueExplicit('A'.$wcounter, $g_staff_id, PHPExcel_Cell_DataType::TYPE_STRING)
//     ->setCellValueExplicit('B'.$wcounter, $staff_name, PHPExcel_Cell_DataType::TYPE_STRING)
//     ->setCellValueExplicit('C'.$wcounter, $department, PHPExcel_Cell_DataType::TYPE_STRING)
//     ->setCellValueExplicit('D'.$wcounter, $designation, PHPExcel_Cell_DataType::TYPE_STRING)
//     ->setCellValueExplicit('E'.$wcounter, $g_pay_type, PHPExcel_Cell_DataType::TYPE_STRING)
//     ->setCellValueExplicit('F'.$wcounter, IND_money_format("$g_net_pay"), PHPExcel_Cell_DataType::TYPE_STRING);

    
//     $total_row['net_pay']+=$g_net_pay;
//     $sub_total_row['net_pay']+=$g_net_pay;
//     $t_row_count++;
//     if($counter%$row_per_page==0)
//     {
//      $page_break_str='';
//      if($table_content_details)
//      $page_break_str='page-break-before:always; clear:both; ';

//      $table_content_details.='<div class="printingBody"  style="'.($g_page_height>0?'height:'.$g_page_height.'px; ':'').$page_break_str.'" >'.$table_header.$table_content_temp.'
//       </tbody><tfoot>';
//       $g_page_height=$g_page_height1;

//       if($t_row_count==$trow && $sub_total_row['net_pay']>0)
//       {
//           $ft_net_pay=$sub_total_row['net_pay'];
//           /* $table_content_details.='<tr>
//           <th height="30"  class="text-right" colspan="4" > Sub Total</th>
//           <th class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$ft_net_pay").'</th>
//           </tr>';*/
//           $final_total_details[$bank_id][$ft_type]=$ft_net_pay;
//           $sub_total_row=array();
//       }
//       if($total_counter==$counter){
//           $ft_net_pay=$total_row['net_pay'];
//           $table_content_details.='<tr>
//           <th height="30"  class="text-right" colspan="6" > Grand Total</th>
//           <th class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$ft_net_pay").'</th>
//           </tr>';
//           $final_total_details[$bank_id]['amount']=$ft_net_pay;
//           $total_row=array();
//       }
//       $table_content_details.='</tfoot></table>

//       ';
//       if($print_setup['page_no']=='php')
//       $table_content_details.='
//       <table border="0" cellpadding="3" cellspacing="0" width="100%">
//       <tr>
//       <td width="50%"><small></small></td>
//       <td width="50%" class="text-right"><small>'.($total_page_counter>1?'Page '.$f_page_counter.' of '.$total_page_counter:'Page '.$f_page_counter).'</small></td>
//       </tr></table>';
//       $table_content_details.='</div>';

//      $table_content_temp='';
//      $f_page_counter++;
//     }
//     else if($t_row_count==$trow && $sub_total_row['net_pay']>0) {
//               $ft_net_pay=$sub_total_row['net_pay'];
//             /*   $table_content_temp.='<tr>
//               <td height="30"  class="text-right" colspan="4" ><strong> Sub Total</strong></td>
//               <td class="text-right" bgcolor="#F4F4F4"><strong>'.IND_money_format("$ft_net_pay").'</strong></td>
//               </tr>'; */
//               $final_total_details[$bank_id][$ft_type]=$ft_net_pay;
//               $sub_total_row=array();
//     }
// }

// if($table_content_temp && $sub_total_row['net_pay']>0)
// {
//      $ft_net_pay=$sub_total_row['net_pay'];
//       /*$table_content_temp.='<tr>
//      <td height="30"  class="text-right" colspan="4" ><strong> Sub Total</strong></td>
//      <td class="text-right" bgcolor="#F4F4F4"><strong>'.IND_money_format("$ft_net_pay").'</strong></td>
//      </tr>';*/
//      $final_total_details[$bank_id][$ft_type]=$ft_net_pay;
//      $sub_total_row=array();
// }


// }


// if($table_content_temp)
// {


//      $page_break_str='';
//      if($table_content_details)
//      $page_break_str='page-break-before:always; clear:both; ';

//      $table_content_details.='<div class="printingBody"  style="'.($g_page_height>0?'height:'.$g_page_height.'px; ':'').$page_break_str.'" >'.$table_header.$table_content_temp.'
//      </tbody><tfoot>';
//      $g_page_height=$g_page_height1;


//           $ft_net_pay=$total_row['net_pay'];
//           $table_content_details.='<tr>
//           <th height="30"  class="text-right" colspan="6" > Grand Total</th>
//           <th class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$ft_net_pay").'</th>
//           </tr>';
//           $final_total_details[$bank_id]['amount']=$ft_net_pay;
//      $table_content_details.='</tfoot></table>

//      ';
//      if($print_setup['page_no']=='php')
//      $table_content_details.='
//      <table border="0" cellpadding="3" cellspacing="0" width="100%">
//      <tr>
//      <td width="50%"> </td>
//      <td width="50%" class="text-right"><small>'.($total_page_counter>1?'Page '.$f_page_counter.' of '.$total_page_counter:'Page '.$f_page_counter).'</small></td>
//      </tr></table>';
//      $table_content_details.='</div>';
//      $table_content_temp='';
//      $total_row=array();
// }
// if($counter>0)
// $table_content_details=substr(trim($table_content_details),0,-6).$signature_table.'</div>';
// $final_total_details[$bank_id]['counter']['cheque']+=$p_counter['cheque'];
// $final_total_details[$bank_id]['counter']['transfer']+=$p_counter['transfer'];
       
// }
// if($table_content_details)
// $f_result[0]=$header_text1[0].$table_content_details.$header_text1[1];
// $f_result[1]=$final_total_details;


$file_name_str='';
$sql_section='SELECT * FROM  edu_setup_tb WHERE category="Bank" '.($transfer_ref?'AND id="'.$transfer_ref.'"':'').' AND del=1 ORDER BY category_order ASC';

     $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
     $bank_name_list=array();
     $ref_title='';
     while(($row_section=mysqli_fetch_array($result_section))!=false)
     {
          $bank_id=$row_section['id'];
          $bank_name=$row_section['category_name'];
          $bank_short_name=$row_section['category_sname'];
          $bank_name=stripslashes($bank_name);
          $bank_short_name=stripslashes($bank_short_name);

          $bank_name_list[$bank_id]=$bank_name;
          $final_total_details[$bank_id]['name']=$bank_short_name;

          $ref_title='Bank: '.$bank_name;
          
          $file_name_str=$bank_name;
     }
     if($transfer_ref=='cheque' || $transfer_ref=='')
     {
          $bank_name_list['cheque']='Cheque';
          $final_total_details['cheque']['name']='';
          $ref_title='Mode of Payment: Cheque';
          $file_name_str='Cheque_payment';
     }

    
     


   foreach($bank_name_list as $bank_id => $bank_name)
   {


    //  $table_header=($print_setup['body_title']?"<p class='header1'>".$print_setup['body_title']." &nbsp;</p>":"").'
    //  <table class="table-bordered" cellpadding="3" cellspacing="0" >
    //  <thead><tr bgcolor="#e7e7e7">
    //  <th width="50" height="35" valign="top" align="center">#</th>
    //  <th width="60" valign="top" align="center">S.ID</th>
    //  <th width="100" valign="top" align="center">Amount<br>(Rs)</th>
    //  <th width="250" valign="top" align="center">Name</th>
    //  <th width="150" valign="top" align="center">A/C No.</th>
    //  <th width="150" valign="top" align="center">Mail Id</th>
    //  <th width="150" valign="top" align="center">IFSC Code</th>
    //  <th width="150" valign="top" align="center">Mobile No.</th>
    //  </tr></thead><tbody>';
        $total_search_str='';
        if($bank_id=='cheque')
        {
             $total_search_str=" AND B.pay_type='Cheque' ";
             $filter_results=array('cheque' => " AND B.pay_type='Cheque'");
        }
        else
        {
             $total_search_str=" AND B.pay_type!='Cheque' AND B.pay_bank='$bank_id' ";
             $filter_results=array('transfer' => " AND B.pay_type!='Cheque' AND B.pay_bank='$bank_id' ");
        }
        
        $counter=0;
        $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.id), A.staff_id, A.staff_title, A.staff_name, A.staff_initial, A.att_category,  B.net_pay, B.pay_bank FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref $total_search_str  AND B.payroll_month='$payroll_month_ref'  ");
        
        $total_counter=mysqli_num_rows($result);
        // $row_per_page=totalRowsPerPage($total_counter,$row_per_page);
        // $total_page_counter=ceil($total_counter/$row_per_page);
        $f_page_counter=1;
        $counter=0;
$wcounter=1;
        foreach($filter_results as $ft_type => $fstr)
        {
        
                $sql="SELECT DISTINCT(A.id), A.staff_id, A.staff_title, A.staff_name, A.staff_initial, A.att_category,  B.net_pay, B.pay_type, B.pay_bank,A.mobile_1,A.b_ifsc,A.email_id FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref $fstr  AND B.payroll_month='$payroll_month_ref'  $staff_order_str ";
                $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
                $trow=mysqli_num_rows($result);
                $t_row_count=0;
                while(($rows=mysqli_fetch_array($result))!=false)
                {
                    $g_s_id = $rows[0];
                    $g_staff_id=$rows[1];
                    $g_staff_title=$rows[2];
                    $g_staff_name=$rows[3];
                    $g_staff_initial=$rows[4];
                    $g_att_category=$rows[5];
                    $g_net_pay=$rows[6];
                    $g_pay_type=$rows[7];
                    $g_pay_bank=$rows[8];
                    $g_mobile_no=$rows[9];
                    $g_ifsc_code=$rows[10];
                    $g_mail_id=$rows[11];
                    
                
                    if(trim($g_staff_title))
                    $g_staff_title.='. ';
                    $staff_name=$g_staff_title.trim($g_staff_name.' '.$g_staff_initial);
                $wcounter++;
                    $table_content_temp.='<tr>
                    <td height="25">'.(++$counter).'</td>
                    <td nowrap>'.$g_staff_id.'</td>
                    <td class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$g_net_pay").'</td>
                    <td nowrap>'.$staff_name.'</td>
                    <td nowrap>'.$g_pay_type.'</td>
                    <td nowrap>'.$g_mail_id.'</td>
                    <td nowrap>'.$g_ifsc_code.'</td>
                    <td nowrap>'.$g_mobile_no.'</td>
                    </tr>';
                    
                        $objPHPExcel->getActiveSheet()
                                    ->setCellValueExplicit('A'.$wcounter, '', PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('B'.$wcounter,  IND_money_format("$g_net_pay"), PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('C'.$wcounter, '', PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('D'.$wcounter, $staff_name, PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('E'.$wcounter, $g_pay_type, PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('F'.$wcounter, $g_mail_id, PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('G'.$wcounter, '', PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('H'.$wcounter, '', PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('I'.$wcounter, '', PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('J'.$wcounter, $g_ifsc_code, PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('K'.$wcounter, '', PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('L'.$wcounter, $g_mobile_no, PHPExcel_Cell_DataType::TYPE_STRING)
                                    ;
                
                    
                }
        
        
        
        }





}


}//flag=1 block ending

else if($_GET['flag']==2)
{
    $objPHPExcel->getProperties()->setCreator($a_username)
							 ->setLastModifiedBy($a_username)
							 ->setTitle("Payroll individual PF Details")
							 ->setSubject("Payroll individual PF Details")
							 ->setDescription("Payroll individual PF Details")
							 ->setKeywords("Payroll individual PF Details")
							 ->setCategory("Payroll individual PF Details");
	


/********************Department List*******************************/
$sql_section2='SELECT * FROM  staff_dept_master WHERE  del=1 ORDER BY d_order ASC';

$result_section2=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section2);
while(($row_section2=mysqli_fetch_array($result_section2))!=false)
{
$c_id=$row_section2['id'];
$category_name=$row_section2['name'];
$category_name=stripslashes($category_name);
$department_array[$c_id]=htmlentities($category_name,ENT_QUOTES);
}


 ////////////////////// Designation List////////////////////
     $sql_section='SELECT * FROM  staff_desg_master WHERE  del=1 ORDER BY d_order ASC';
     $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
     while(($row_section=mysqli_fetch_array($result_section))!=false)
     {
         $c_id=$row_section['id'];
         $category_name=$row_section['name'];
         $category_name=stripslashes($category_name);
         $designation_array[$c_id]=$category_name;
     }

//////////////////////Get Category Order////////////////

     $sql_cat='SELECT * FROM basic_setup_payroll_tb WHERE del=1 order by payroll_type ASC';
     $result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
     $ptarray=array();

     while(($rows_cat = mysqli_fetch_array($result_cat)) !=false)
     {
          $id_1=$rows_cat['id'];

          $ptarray[$id_1]['id']=$rows_cat['id'];
          $ptarray[$id_1]['pf_calculation']=$rows_cat['pf_calculation'];
          $ptarray[$id_1]['pf_percentage']=$rows_cat['pf_percentage'];
          $ptarray[$id_1]['salary_limit']=$rows_cat['salary_limit'];
          $ptarray[$id_1]['pf_amount']=$rows_cat['pf_amount'];
          $ptarray[$id_1]['esi_calculation']=$rows_cat['esi_calculation'];
          $ptarray[$id_1]['esi_limit']=$rows_cat['esi_limit'];
          $ptarray[$id_1]['esi_amount']=$rows_cat['esi_amount'];

          $ptarray[$id_1]['basic_pay']=$rows_cat['basic_pay'];
          $ptarray[$id_1]['basic_margin']=$rows_cat['basic_margin'];
          $ptarray[$id_1]['hra_allowance']=$rows_cat['hra_allowance'];
          $ptarray[$id_1]['d_allowance']=$rows_cat['d_allowance'];
          $ptarray[$id_1]['m_allowance']=$rows_cat['m_allowance'];
          $ptarray[$id_1]['c_allowance']=$rows_cat['c_allowance'];
          $ptarray[$id_1]['tds_limit']=$rows_cat['tds_limit'];
          $ptarray[$id_1]['payroll_start']=$rows_cat['payroll_start'];

     }

$staff_order=getstaffOrder();
     $staff_order_str="";
     if($staff_order)
     $staff_order_str=" ORDER BY FIELD(A.id, $staff_order)";
     
     
     $payroll_month_ref=$_GET['payroll_month'];
     
     $search_category_ref='';
          if($payroll_month_ref)
          {
          $sql_student="Select DISTINCT(B.id),B.category_name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1 AND (A.releaving_date > DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.category='Category'  ORDER BY B.category_order ASC";
          $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
          while(($rows_student=mysqli_fetch_array($result_student))!=false)
          {
          $class_course_id=$rows_student[0];
          $class_course_ref=$rows_student[1];

          $sql_month=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM staff_payroll_log where del=1 AND payroll_month='$payroll_month_ref' AND payroll_type='$class_course_id'"));
          if($sql_month>0){

          //if(in_array($class_course_id,$search_category)==true){
          if (in_array($class_course_id, $search_category ?? [])) {
          $search_category_ref.=" A.job_category='$class_course_id' OR";
        //   echo "<option value='".$class_course_id."' selected>".$class_course_ref."</option>";
          }
        //   else
        //   echo "<option value='".$class_course_id."' >".$class_course_ref."</option>";
          }


          }
          }

          if($search_category_ref)
          {
               $search_category_ref=" AND (".substr($search_category_ref,0,-2).")";
          }
        $search_category_ref=$_GET['search_category'];
$report_for_ref=$_GET['title'];
    
    // $search_category_ref=$s_input['staff_catergory'];
    $row_per_page=25;
    // $staff_order_str=$s_input['staff_order'];

    // $ptarray=$s_input['payroll_setup'];
    // $designation_array=$s_input['designation'];
    $print_setup=$_GET['print_setup'];
    //$signature_table=$print_setup['signature'];
    $signature_table = is_array($print_setup) ? ($print_setup['signature'] ?? '') : '';
    $g_date_time='';
    $g_username='';
    $transfer_ref=$_GET['transfer_ref'];
 
    // $report_for_ref=$s_input['title'];
    // $payroll_month_ref=$s_input['payroll_month'];
    // $search_category_ref=$s_input['staff_catergory'];
    // $row_per_page=$s_input['row_per_page'];
    // $staff_order_str=$s_input['staff_order'];

    // $ptarray=$s_input['payroll_setup'];
    // $designation_array=$s_input['designation'];
    // $print_setup=$s_input['print_setup'];
    // $signature_table=$print_setup['signature'];
    // $g_date_time=$s_input['g_date'];
    // $g_username=$s_input['a_user'];

    $total_row=array();
    $sub_total_row=array();
    $table_content_details='';
    $table_content_temp='';
    
    $sql_esi=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT epf_er, eps, adm_charge, edli, adli_add FROM basic_pfesi_setup WHERE del=1 AND from_month<="'.$payroll_month_ref.'" AND to_month>="'.$payroll_month_ref.'" order by from_month DESC'));
    $f_epf_er=$sql_esi[0];
    $f_eps=$sql_esi[1];
    $f_adm_charge=$sql_esi[2];
    $f_edli=$sql_esi[3];
    $f_adli_add=$sql_esi[4];
    
    
    $objPHPExcel->setActiveSheetIndex(0);
$objPHPExcel->getActiveSheet()->setCellValue('A1', 'S.ID');

 $objPHPExcel->getActiveSheet()->setCellValue('B1', 'Name');
 
 $objPHPExcel->getActiveSheet()->setCellValue('C1', 'Designation');
 $objPHPExcel->getActiveSheet()->setCellValue('D1', 'DOJ');
 $objPHPExcel->getActiveSheet()->setCellValue('E1', 'UAN');
 $objPHPExcel->getActiveSheet()->setCellValue('F1', 'PF.A.No.');
  $objPHPExcel->getActiveSheet()->setCellValue('G1', 'Wages(RS)');
  $objPHPExcel->getActiveSheet()->setCellValue('H1', 'EPF 12%(RS)');
 $objPHPExcel->getActiveSheet()->setCellValue('I1', 'EPF '.$f_epf_er.'%(RS)');
 $objPHPExcel->getActiveSheet()->setCellValue('J1', 'EPF '.$f_eps.'%(RS)');
 $file_name_str='PF';
 
 // Auto-size columns A to L
for ($col = 'A'; $col <= 'J'; $col++) {
    $objPHPExcel->getActiveSheet()->getColumnDimension($col)->setAutoSize(true);
    // Make content in the column bold
    $objPHPExcel->getActiveSheet()->getStyle($col . '1')->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getStyle($col . '1')->getNumberFormat()->setFormatCode(PHPExcel_Style_NumberFormat::FORMAT_TEXT);
    
    // for ($row = 1; $row <= $objPHPExcel->getActiveSheet()->getHighestRow(); $row++) {
    //     $cell = $objPHPExcel->getActiveSheet()->getCell($col . $row);
    //     $cell->setValueExplicit($cell->getValue(), \PHPExcel_Cell_DataType::TYPE_STRING); // Set cell value as text
    // }
    
}

// Freeze the first row
$objPHPExcel->getActiveSheet()->freezePane('A2');

$objPHPExcel->getActiveSheet()->getStyle('A1:J1')->applyFromArray(
	array(
			'fill' => array(
	 			'type'       => PHPExcel_Style_Fill::FILL_SOLID,
	 			'color' => array(
	 				'argb' => 'F1B9AC'
	 			),
	 			
	 		)
		)
);



    //$header_text[0]=$print_setup['title'];
    $header_text[0] = is_array($print_setup) ? ($print_setup['title'] ?? '') : '';
    //$header_text[1]=$print_setup['sub_title'];
    $header_text[1] = is_array($print_setup) ? ($print_setup['sub_title'] ?? '') : '';
    $header_text[2]=date('F Y',strtotime($payroll_month_ref)).' '.$ref_copy_type;
    $header_text['generated_by']='Generated by '.$g_username.' on '.$g_date_time;
    //$g_page_height=$print_setup['home_height'];
    $g_page_height = is_array($print_setup) ? (float)($print_setup['home_height'] ?? 0) : 0;
    //$g_page_height1=$print_setup['inner_height'];
    if (is_array($print_setup)) {
    $g_page_height1 = $print_setup['inner_height'] ?? 0;
} else {
    $g_page_height1 = 0;
}
    
    $header_text1=array();
    $rheight="35";
   



        
//AND B.pf_amount>0

    $sql="SELECT DISTINCT(A.id), A.staff_id, A.staff_title, A.staff_name, A.staff_initial, A.att_category, A.pf_uan, A.joined_date,  B.designation, B.gross_pay,  B.pf_amount, A.pf_ac_no".cis_statutory_base_select('B')." FROM
    staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND ".cis_resign_eligible_sql($payroll_month_ref)['eligible']." AND B.del=1  $search_category_ref $fstr  AND B.payroll_month='$payroll_month_ref'AND B.pf_amount>0  ORDER BY SUBSTRING(A.pf_ac_no FROM 5) ASC,  A.pf_ac_no ASC,  A.pf_uan  ASC  ";


    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
    $total_counter=mysqli_num_rows($result);
    // $row_per_page=totalRowsPerPage($total_counter,$row_per_page);
    $total_page_counter=ceil($total_counter/$row_per_page)+1;
    $f_page_counter=1;
    $counter=0;
    $wcounter=1;
    while(($rows=mysqli_fetch_array($result))!=false)
    {
        $wcounter++;
        $g_s_id = $rows[0];
        $g_staff_id=$rows[1];
        $g_staff_title=$rows[2];
        $g_staff_name=$rows[3];
        $g_staff_initial=$rows[4];
        $g_att_category=$rows[5];
        $g_pf_uan=$rows[6];
        $g_staff_doj=$rows[7];
        $g_designation=$rows[8];
        $g_net_pay=$rows[9]+0;
        $g_pf_amount=$rows[10]+0;
        $g_pf_ac_no=$rows[11];
        $g_net_pay=cis_statutory_report_wages($rows[12] ?? '', $g_net_pay);   // EPF wages: the figure PF was calculated on (Payroll Setup: Statutory Calculation Basis); gross pay for older rows

        if($g_staff_doj && $g_staff_doj!='0000-00-00')
        $g_staff_doj=date('d-m-Y',strtotime($g_staff_doj));
        else
        $g_staff_doj='';

        if(trim($g_staff_title))
        $g_staff_title.='. ';
        $staff_name=$g_staff_title.trim($g_staff_name.' '.$g_staff_initial);
        $designation=$designation_array[$g_designation];

        $sal_limit=$ptarray[$g_att_category]['salary_limit'];
        if($g_pf_amount>0){
        if($g_net_pay>$sal_limit)
        $g_net_pay=$sal_limit; 
        $g_epf_pay=round((($g_net_pay/100)*$f_epf_er),0);
        $g_eps_pay=round((($g_net_pay/100)*$f_eps),0);
        }
        else
        {   
          $g_net_pay=$g_epf_pay=$g_eps_pay=0;
        }

        $table_content_temp.='<tr>
        <td height="'.$rheight.'">'.(++$counter).'</td>
        <td nowrap>'.$g_staff_id.'</td>
        <td nowrap>'.$staff_name.'</td>
        <td nowrap>'.$designation.'</td>
        <td nowrap>'.$g_staff_doj.'</td>
        <td nowrap>'.$g_pf_uan.'</td>
        <td nowrap>'.$g_pf_ac_no.'</td>
        <td class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$g_net_pay").'</td>
        <td class="text-right">'.IND_money_format("$g_pf_amount").'</td>
        <td class="text-right">'.IND_money_format("$g_epf_pay").'</td>
        <td class="text-right">'.IND_money_format("$g_eps_pay").'</td>
        </tr>';

        $total_row['net_pay']+=$g_net_pay;
        $total_row['net_pf']+=$g_pf_amount;
        $total_row['net_epf']+=$g_epf_pay;
        $total_row['net_eps']+=$g_eps_pay;
        
        $objPHPExcel->getActiveSheet()
                                    ->setCellValueExplicit('A'.$wcounter, $g_staff_id, PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('B'.$wcounter,  $staff_name, PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('C'.$wcounter, $designation, PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('D'.$wcounter, $g_staff_doj, PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('E'.$wcounter, $g_pf_uan, PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('F'.$wcounter, $g_pf_ac_no, PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('G'.$wcounter, IND_money_format("$g_net_pay"), PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('H'.$wcounter, IND_money_format("$g_pf_amount"), PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('I'.$wcounter, IND_money_format("$g_epf_pay"), PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('J'.$wcounter, IND_money_format("$g_eps_pay"), PHPExcel_Cell_DataType::TYPE_STRING)
                                    
                                    ;


       
    }

}//flag=2 pf block ended

else if($_GET['flag']==3)
{
    $objPHPExcel->getProperties()->setCreator($a_username)
							 ->setLastModifiedBy($a_username)
							 ->setTitle("Payroll individual ESI Details")
							 ->setSubject("Payroll individual ESI Details")
							 ->setDescription("Payroll individual ESI Details")
							 ->setKeywords("Payroll individual ESI Details")
							 ->setCategory("Payroll individual ESI Details");
	


/********************Department List*******************************/
$sql_section2='SELECT * FROM  staff_dept_master WHERE  del=1 ORDER BY d_order ASC';

$result_section2=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section2);
while(($row_section2=mysqli_fetch_array($result_section2))!=false)
{
$c_id=$row_section2['id'];
$category_name=$row_section2['name'];
$category_name=stripslashes($category_name);
$department_array[$c_id]=htmlentities($category_name,ENT_QUOTES);
}


 ////////////////////// Designation List////////////////////
     $sql_section='SELECT * FROM  staff_desg_master WHERE  del=1 ORDER BY d_order ASC';
     $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
     while(($row_section=mysqli_fetch_array($result_section))!=false)
     {
         $c_id=$row_section['id'];
         $category_name=$row_section['name'];
         $category_name=stripslashes($category_name);
         $designation_array[$c_id]=$category_name;
     }

//////////////////////Get Category Order////////////////

     $sql_cat='SELECT * FROM basic_setup_payroll_tb WHERE del=1 order by payroll_type ASC';
     $result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
     $ptarray=array();

     while(($rows_cat = mysqli_fetch_array($result_cat)) !=false)
     {
          $id_1=$rows_cat['id'];

          $ptarray[$id_1]['id']=$rows_cat['id'];
          $ptarray[$id_1]['pf_calculation']=$rows_cat['pf_calculation'];
          $ptarray[$id_1]['pf_percentage']=$rows_cat['pf_percentage'];
          $ptarray[$id_1]['salary_limit']=$rows_cat['salary_limit'];
          $ptarray[$id_1]['pf_amount']=$rows_cat['pf_amount'];
          $ptarray[$id_1]['esi_calculation']=$rows_cat['esi_calculation'];
          $ptarray[$id_1]['esi_limit']=$rows_cat['esi_limit'];
          $ptarray[$id_1]['esi_amount']=$rows_cat['esi_amount'];

          $ptarray[$id_1]['basic_pay']=$rows_cat['basic_pay'];
          $ptarray[$id_1]['basic_margin']=$rows_cat['basic_margin'];
          $ptarray[$id_1]['hra_allowance']=$rows_cat['hra_allowance'];
          $ptarray[$id_1]['d_allowance']=$rows_cat['d_allowance'];
          $ptarray[$id_1]['m_allowance']=$rows_cat['m_allowance'];
          $ptarray[$id_1]['c_allowance']=$rows_cat['c_allowance'];
          $ptarray[$id_1]['tds_limit']=$rows_cat['tds_limit'];
          $ptarray[$id_1]['payroll_start']=$rows_cat['payroll_start'];

     }

$staff_order=getstaffOrder();
     $staff_order_str="";
     if($staff_order)
     $staff_order_str=" ORDER BY FIELD(A.id, $staff_order)";
     
     
     $payroll_month_ref=$_GET['payroll_month'];
     
     $search_category_ref='';
          if($payroll_month_ref)
          {
          $sql_student="Select DISTINCT(B.id),B.category_name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1 AND (A.releaving_date > DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.category='Category'  ORDER BY B.category_order ASC";
          $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
          while(($rows_student=mysqli_fetch_array($result_student))!=false)
          {
          $class_course_id=$rows_student[0];
          $class_course_ref=$rows_student[1];

          $sql_month=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM staff_payroll_log where del=1 AND payroll_month='$payroll_month_ref' AND payroll_type='$class_course_id'"));
          if($sql_month>0){

          if(in_array($class_course_id,$search_category??[])==true){
          $search_category_ref.=" A.job_category='$class_course_id' OR";
        //   echo "<option value='".$class_course_id."' selected>".$class_course_ref."</option>";
          }
        //   else
        //   echo "<option value='".$class_course_id."' >".$class_course_ref."</option>";
          }


          }
          }

          if($search_category_ref)
          {
               $search_category_ref=" AND (".substr($search_category_ref,0,-2).")";
          }
        $search_category_ref=$_GET['search_category'];
$report_for_ref=$_GET['title'];
    
    // $search_category_ref=$s_input['staff_catergory'];
    $row_per_page=25;
    // $staff_order_str=$s_input['staff_order'];

    // $ptarray=$s_input['payroll_setup'];
    // $designation_array=$s_input['designation'];
    $print_setup = $_GET['print_setup'] ?? '';
    $signature_table = is_array($print_setup) ? ($print_setup['signature'] ?? '') : '';
    $g_date_time='';
    $g_username='';
    $transfer_ref=$_GET['transfer_ref'];
    
    $sql_esi=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT esi_er FROM basic_pfesi_setup WHERE del=1 AND from_month<="'.$payroll_month_ref.'" AND to_month>="'.$payroll_month_ref.'" order by from_month DESC'));
    $f_esi_er=$sql_esi[0];
    
    $objPHPExcel->setActiveSheetIndex(0);
$objPHPExcel->getActiveSheet()->setCellValue('A1', 'S.ID');

 $objPHPExcel->getActiveSheet()->setCellValue('B1', 'Name');
 
 $objPHPExcel->getActiveSheet()->setCellValue('C1', 'Designation');
 $objPHPExcel->getActiveSheet()->setCellValue('D1', 'ESI No.');
 $objPHPExcel->getActiveSheet()->setCellValue('E1', 'Present Days');
 $objPHPExcel->getActiveSheet()->setCellValue('F1', 'Wages(RS)');
  $objPHPExcel->getActiveSheet()->setCellValue('G1', 'Employee Cont. 1.75%(Rs)');
  $objPHPExcel->getActiveSheet()->setCellValue('H1', 'Employer Cont. '.$f_esi_er.'%(Rs)');
 $objPHPExcel->getActiveSheet()->setCellValue('I1', 'Total(Rs)');
 
  // Auto-size columns A to L
for ($col = 'A'; $col <= 'I'; $col++) {
    $objPHPExcel->getActiveSheet()->getColumnDimension($col)->setAutoSize(true);
    // Make content in the column bold
    $objPHPExcel->getActiveSheet()->getStyle($col . '1')->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getStyle($col . '1')->getNumberFormat()->setFormatCode(PHPExcel_Style_NumberFormat::FORMAT_TEXT);
    
    // for ($row = 1; $row <= $objPHPExcel->getActiveSheet()->getHighestRow(); $row++) {
    //     $cell = $objPHPExcel->getActiveSheet()->getCell($col . $row);
    //     $cell->setValueExplicit($cell->getValue(), \PHPExcel_Cell_DataType::TYPE_STRING); // Set cell value as text
    // }
    
}

// Freeze the first row
$objPHPExcel->getActiveSheet()->freezePane('A2');

$objPHPExcel->getActiveSheet()->getStyle('A1:I1')->applyFromArray(
	array(
			'fill' => array(
	 			'type'       => PHPExcel_Style_Fill::FILL_SOLID,
	 			'color' => array(
	 				'argb' => 'F1B9AC'
	 			),
	 			
	 		)
		)
);

$sql="SELECT DISTINCT(A.id), A.staff_id, A.staff_title, A.staff_name, A.staff_initial, A.att_category, A.pf_ac_no, B.designation, B.gross_pay, B.esi_amount, B.total_days, B.a_llp, B.esi_calculate,A.esi_no".cis_statutory_base_select('B')." FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref $fstr  AND B.payroll_month='$payroll_month_ref' AND B.esi_calculate>0  $staff_order_str ";


    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
    $total_counter=mysqli_num_rows($result);
    // $row_per_page=totalRowsPerPage($total_counter,$row_per_page);
    $total_page_counter=ceil($total_counter/$row_per_page);
    $f_page_counter=1;
    $counter=0;
    $wcounter=1;
    while(($rows=mysqli_fetch_array($result))!=false)
    {
        $wcounter++;
        $g_s_id = $rows[0];
        $g_staff_id=$rows[1];
        $g_staff_title=$rows[2];
        $g_staff_name=$rows[3];
        $g_staff_initial=$rows[4];
        $g_att_category=$rows[5];
        $g_pf_ac_no=$rows[6];
        $g_designation=$rows[7];
        $g_net_pay=$rows[8];
        $g_net_pay=cis_statutory_report_wages($rows[14] ?? '', $g_net_pay);   // ESI wages: the figure ESI was calculated on (Payroll Setup: Statutory Calculation Basis); gross pay for older rows
        $g_esi_amount=$rows[9];
        $g_total_days=$rows[10];
        $g_a_llp=$rows[11];
        $g_esi_cal=$rows[12];
        $g_esi_no=$rows[13];

        if(trim($g_staff_title))
        $g_staff_title.='. ';
        $staff_name=$g_staff_title.trim($g_staff_name.' '.$g_staff_initial);
        $designation=$designation_array[$g_designation];

        if($g_esi_cal==1){
           $g_esi_epay=round((($g_net_pay/100)*$f_esi_er),0);
           $g_esi_tot=$g_esi_amount+$g_esi_epay; 
        }
        else{
            $g_esi_amount=$g_esi_epay=$g_esi_tot=0;
        }
        

        $table_content_temp.='<tr>
        <td height="25">'.(++$counter).'</td>
        <td nowrap>'.$g_staff_id.'</td>
        <td nowrap>'.$staff_name.'</td>
        <td nowrap>'.$designation.'</td>
        <td nowrap>'.$g_esi_no.'</td>
        <td class="text-right">'.($g_total_days-$g_a_llp+0).'</td>
        <td class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$g_net_pay").'</td>
        <td class="text-right">'.IND_money_format("$g_esi_amount").'</td>
        <td class="text-right">'.IND_money_format("$g_esi_epay").'</td>
        <td class="text-right">'.IND_money_format("$g_esi_tot").'</td>
        </tr>';
        
        $objPHPExcel->getActiveSheet()
                                    ->setCellValueExplicit('A'.$wcounter, $g_staff_id, PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('B'.$wcounter,  $staff_name, PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('C'.$wcounter, $designation, PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('D'.$wcounter, $g_esi_no, PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('E'.$wcounter, ($g_total_days-$g_a_llp+0), PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('F'.$wcounter, IND_money_format("$g_net_pay"), PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('G'.$wcounter, IND_money_format("$g_esi_amount"), PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('H'.$wcounter, IND_money_format("$g_esi_epay"), PHPExcel_Cell_DataType::TYPE_STRING)
                                    ->setCellValueExplicit('I'.$wcounter, IND_money_format("$g_esi_tot"), PHPExcel_Cell_DataType::TYPE_STRING);
    }
  $file_name_str='ESI' ;     
}     


$current_datetime=date('YmdHis');

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="'.$file_name_str.'_copy_'.$current_datetime.'.xlsx"');  
$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
$objWriter->save('php://output');
exit;

?>



<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<!--	<script>-->
<!--window.close();-->
<!--</script>-->
  </head>
  <body>
 
 

  </body>
</html>
