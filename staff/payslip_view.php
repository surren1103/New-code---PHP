<?PHP 
session_start();
if(empty($_SESSION['stclgusername_login'])){
header("location:logout");
exit;   // stop here: without exit the script went on and returned the page with its data to requests without a session
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/../payroll_statutory_lib.php');

$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);


$ref_month=$_REQUEST['month'];
if(is_numeric($ref_month))
$payroll_month_ref=date('Y-m-d',$ref_month);
if($payroll_month_ref)
{

     $complete_check=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM staff_payroll_log  WHERE del=1 AND payroll_type='Salary' AND payroll_complete=1 AND payroll_month='$payroll_month_ref' "));

     if($complete_check==1)
     {
          $sql="SELECT DISTINCT(A.id), A.staff_id, A.staff_title, A.staff_name, A.staff_initial, A.att_category, A.joined_date, A.pf_uan, B.basic_pay, B.basic_margin, B.d_allowance, B.hra_allowance, B.m_allowance, B.c_allowance, B.total_amount, B.lop_amount, B.arrear_amount, B.gross_pay, B.pf_amount, B.esi_amount, B.loan_amount, B.other_deduction, B.rental_amount, B.tds_amount, B.total_deduction, B.net_pay, B.designation, B.pay_type, B.pay_bank, A.pan_no, B.id, B.prof_tax".(cis_spl_columns_exist()['payroll'] ? ', B.spl_allowance' : '')." FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1 AND B.total_amount>0  AND A.staff_id='$a_username'  AND B.payroll_month='$payroll_month_ref'  LIMIT 0,1 ";
         // echo $sql;
          $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
          $total_counter=mysqli_num_rows($result);
          if($total_counter==1)
          {
              $rows=mysqli_fetch_array($result);
              $s_id = $rows[0];
              $staff_id=$rows[1];
              $name_title=$rows[2];
              $staff_name=$rows[3];
              $staff_initial=$rows[4];
              $att_category=$rows[5];
              $joined_date=$rows[6];
              $pf_uan_no=$rows[7];
              $g_basic_pay=$rows[8];
              $g_basic_margin=$rows[9];
              $g_d_allowance=$rows[10];
              $g_spl_allowance=(float)($rows['spl_allowance'] ?? 0);   // Special Allowance paid in that month (stored with the processed payroll; 0 for months without it)
              $g_hra_allowance=$rows[11];
              $g_m_allowance=$rows[12];
              $g_c_allowance=$rows[13];
              $g_total_amount=$rows[14];
              $lop_deduction=$rows[15];
              $salary_arrear=$rows[16];
              $total_salary_sum1=$rows[17];
              $pf_amount=$rows[18];
              $esi_amount=$rows[19];
              $salary_advance=$rows[20];
              $other_deduction=$rows[21];
              $rental_deduction=$rows[22];
              $tds_deduction=$rows[23];
              $total_deduction_sum=$rows[24];
              $net_pay=$rows[25];
              $designation_id=$rows[26];
              $pay_type=$rows[27];
              $pay_bank=$rows[28];
              $e_pan_no=$rows[29];
              $e_ref_id=$rows[30];
              $ptax_deduction=$rows[31]+0;
              
              
  //////////////Rental Deduction//////////////
        $sql_arrear=mysqli_query($GLOBALS["__CIS_MYSQLI"], "Select A.rental_amount, A.room_id from hostel_rental_tb AS A INNER JOIN  staff_hostel_tb AS B ON A.room_id = B.room_no where A.del=1 AND B.del=1 AND B.s_id='$s_id' AND B.from_month<= '$payroll_month_ref' AND (B.to_month>='$payroll_month_ref' OR B.to_month='0000-00-00') AND B.stay_type='Quarters' AND B.rental_fee=1 ");
      
        while(($row_arrear=mysqli_fetch_array($sql_arrear))!=false)
        {
            $rental_deduction+=$row_arrear[0];
            $rental_ref_id.=$row_arrear[1].',';
        }
        if($rental_ref_id)$rental_ref_id=substr($rental_ref_id,0,-1);
		
		//////////////Hostel Deduction//////////////
        $sql_arrear=mysqli_query($GLOBALS["__CIS_MYSQLI"], "Select A.rental_amount, A.room_id from hostel_rental_tb AS A INNER JOIN  staff_hostel_tb AS B ON A.room_id = B.room_no where A.del=1 AND B.del=1 AND B.s_id='$s_id' AND B.from_month<= '$payroll_month_ref' AND (B.to_month>='$payroll_month_ref' OR B.to_month='0000-00-00') AND B.stay_type='Hostel' AND B.rental_fee=1 ");
        
        while(($row_arrear=mysqli_fetch_array($sql_arrear))!=false)
        {
            $rental_deduction+=$row_arrear[0];
            $m_rental_ref_id.=$row_arrear[1].',';
        }
        if($m_rental_ref_id)$m_rental_ref_id=substr($m_rental_ref_id,0,-1);

        //////////////Free Rental Deduction//////////////
        $sql_arrear=mysqli_query($GLOBALS["__CIS_MYSQLI"], "Select A.rental_amount, A.room_id from hostel_rental_tb AS A INNER JOIN  staff_hostel_tb AS B ON A.room_id = B.room_no where A.del=1 AND B.del=1 AND B.s_id='$s_id' AND B.from_month<= '$payroll_month_ref' AND (B.to_month>='$payroll_month_ref' OR B.to_month='0000-00-00')  AND B.rental_fee=0 ");
        while(($row_arrear=mysqli_fetch_array($sql_arrear))!=false)
        {
            $rental_deduction+=$row_arrear[0];
            $h_rental_ref_id.=$row_arrear[1].',';
        }
        if($h_rental_ref_id)$h_rental_ref_id=substr($h_rental_ref_id,0,-1);

///////////////////////////////////////////////////////////////////////////

              $f_gross_pay=$g_basic_pay+$g_basic_margin+$g_d_allowance+$g_spl_allowance+$g_hra_allowance+$g_m_allowance+$g_c_allowance+$salary_arrear;
              $f_total_deduction=$lop_deduction+$pf_amount+$esi_amount+$salary_advance+$other_deduction+$rental_deduction+$tds_deduction+$ptax_deduction;

              if(trim($name_title))
              $name_title.='. ';
              $staff_name=$name_title.trim($staff_name.' '.$staff_initial);
              $designation=$designation_array[$designation_id];

              $sql_section='SELECT * FROM  staff_desg_master WHERE  del=1 AND id="'.$designation_id.'"';
              $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
              $row_section=mysqli_fetch_array($result_section);
              $category_name=$row_section['name'];
              $designation=stripslashes($category_name);

              $sql_section='SELECT * FROM  edu_setup_tb WHERE id="'.$pay_bank.'"  AND del=1 ';
       	    $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
       	    $row_section=mysqli_fetch_array($result_section);
              $bank_name=$row_section['category_name'];
              $bank_name=stripslashes($bank_name);


              if($joined_date && $joined_date!='0000-00-00')
              $joined_date=date('d-m-Y',strtotime($joined_date));
              else
              $joined_date='';


              $sql_c_academic='SELECT * FROM basic_banner_tb WHERE del=1 AND id=1';
              $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
              $row_c_academic=mysqli_fetch_array($result_c_academic);
              $banner_image=$row_c_academic['banner_image'];
              $i_logo_link="<img src='../img/global_images/$banner_image' height='40'  />";
              $header_text='
              <table class="header_table" height="50" border="0" cellpadding="0" cellspacing="0" width="100%" >
                  <tbody>
              <tr> <td align="center" height="5" colspan="2" ><small></small></td></tr>
              <tr>
                <td height="50" align="left" width="70%">'.$i_logo_link.'</td>
                <td height="50" align="right" width="30%">
<p class="payslip_title">Payslip</p>
<p class="payslip_sub_title">'.date('F Y',strtotime($payroll_month_ref)).'</p> 
</td>
                  </tr>
               </tbody></table>
';

               include('../files/qr/qrlib.php');
               $qrcode_image='';
               $QRcode_data="Employee ID: $staff_id \nName: $staff_name \nMonth: ".date('F Y',strtotime($payroll_month_ref))." \nEarning Pay: ".IND_money_format("$f_gross_pay")." \nTotal Deduction: ".IND_money_format("$f_total_deduction")." \nNet Pay: ".IND_money_format("$net_pay");
               $filename = '../files/qr/img/'.$staff_id.'_'.date('dmyHis').'.png';
               QRcode::png($QRcode_data, $filename, "L", "8", 2);
               
               $qrcode_image="<img src='$filename' width='130' height='130' >";

              $table_header="
              <div id='container'>

              ".$header_text."
              <p class='header1'>Payslip for the month of ".date('F Y',strtotime($payroll_month_ref))."</p>
               ".'
             <table class="table-bordered" cellpadding="3" cellspacing="0" >
             <tbody>
             <tr>
              <td valign="top" height="25" nowrap="" width="120" class="label border_left border_top border_right border_bottom">
              EMPLOYEE ID  </td>
              <td valign="top" width="200" class="label_text border_top border_right border_bottom">
              '.$staff_id.'</td>
              <td valign="top" nowrap="" width="120" class="label border_top border_right border_bottom">
               NAME OF THE EMPLOYEE   </td>
              <td valign="top" width="200" class="label_text border_top border_right border_bottom">
              '.$staff_name.'</td>
             </tr>
            <tr>
              <td valign="top" height="25" nowrap="" class="label border_left border_right border_bottom">
               DESIGNATION  </td>
              <td valign="top" class="label_text border_right border_bottom">
              '.$designation.'</td>
              <td valign="top" nowrap="" class="label border_right border_bottom">
              JOINED DATE  </td>
              <td valign="top" class="label_text border_right border_bottom">
              '.$joined_date.'</td>
            </tr>
            <tr>
              <td valign="top" height="25" nowrap="" class="label border_left border_right border_bottom">
               PAN NO.  </td>
              <td valign="top" class="label_text border_right border_bottom">
              '.($e_pan_no?$e_pan_no:'-').'</td>
              <td valign="top" nowrap="" class="label border_right border_bottom">
              UAN NO.  </td>
              <td valign="top" class="label_text border_right border_bottom">
              '.($pf_uan_no?$pf_uan_no:'-').'</td>
            </tr>
              <tr>
              <td valign="top" height="25" nowrap="" class="label border_left border_right border_bottom">
               BENEFICIARY BANK  </td>
              <td valign="top" class="label_text border_right border_bottom">
              '.(strtolower($pay_type)!='cheque'?$bank_name:'-').'</td>
              <td valign="top" nowrap="" class="label border_right border_bottom">
              MODE OF PAYMENT  </td>
              <td valign="top" class="label_text border_right border_bottom">
              '.(strtolower($pay_type)=='cheque'?'Cheque':'Bank Transfer').'</td>
            </tr>
           <tr>
              <td valign="top" height="25" nowrap="" class="label border_left border_right border_bottom"> ACCOUNT NO.  </td>
              <td valign="top" class="label_text border_right border_bottom">
              '.(strtolower($pay_type)!='cheque'?$pay_type:'-').'</td>
              <td valign="top" nowrap="" class="label border_right border_bottom">
              NET PAY  </td>
              <td valign="top" class="label_text border_right border_bottom">
              Rs. '.IND_money_format("$net_pay").' </td>
            </tr>
            </td>
            </table>
            <table class="table-bordered" cellpadding="5" cellspacing="0" >
            <thead>
            <tr bgcolor="#F4F4F4">
               <th width="220" height="30" class="text-left header2 border_left border_top border_right border_bottom">
               Earnings </th>
               <th width="120" nowrap class="header2 border_top border_right border_bottom" >
               Amount (Rs) </th>
               <th width="220" class="text-left header2 border_top border_right border_bottom">
               Deductions </th>
               <th width="120" nowrap class="header2 border_top border_right border_bottom" >
               Amount (Rs) </th>
            </tr>
            </thead>


            <tr>
               <td height="25" class="text-left" class="label1 border_left border_right border_bottom">
               Basic Pay</td>
               <td class="text-right label_text1 border_right border_bottom">
               '.IND_money_format("$g_basic_pay").'</td>
               <td class="text-left" class="label1 border_right border_bottom">
               TDS </td>
               <td class="text-right label_text1 border_right border_bottom">
               '.IND_money_format("$tds_deduction").'</td>
            </tr>

            <tr>
               <td height="25" class="text-left" class="label1 border_left border_right border_bottom">
               Academic Grade Pay</td>
               <td class="text-right label_text1 border_right border_bottom">
               '.IND_money_format("$g_basic_margin").'</td>
               <td class="text-left" class="label1 border_right border_bottom">
               Professional Tax </td>
               <td class="text-right label_text1 border_right border_bottom">
               '.IND_money_format("$ptax_deduction").'</td>
            </tr>

            <tr>
               <td height="25" class="text-left" class="label1 border_left border_right border_bottom">
               DA </td>
               <td class="text-right label_text1 border_right border_bottom">
               '.IND_money_format("$g_d_allowance").'</td>
               <td class="text-left" class="label1 border_right border_bottom">
               P.F </td>
               <td class="text-right label_text1 border_right border_bottom">
               '.IND_money_format("$pf_amount").'</td>
            </tr>

            <tr>
               <td height="25" class="text-left" class="label1 border_left border_right border_bottom">
               HRA  </td>
               <td class="text-right label_text1 border_right border_bottom">
               '.IND_money_format("$g_hra_allowance").'</td>
               <td class="text-left" class="label1 border_right border_bottom">
               E.S.I.  </td>
               <td class="text-right label_text1 border_right border_bottom">
               '.IND_money_format("$esi_amount").'</td>
            </tr>

            <tr>
               <td height="25" class="text-left" class="label1 border_left border_right border_bottom">
               Ph.D Allowance  </td>
               <td class="text-right label_text1 border_right border_bottom">
               '.IND_money_format("$g_m_allowance").'</td>
               <td class="text-left" class="label1 border_right border_bottom">
               Loan </td>
               <td class="text-right label_text1 border_right border_bottom">
               '.IND_money_format("$salary_advance").'</td>
            </tr>

            <tr>
               <td height="25" class="text-left" class="label1 border_left border_right border_bottom">
               Conveyance  </td>
               <td class="text-right label_text1 border_right border_bottom">
               '.IND_money_format("$g_c_allowance").'</td>
               <td class="text-left" class="label1 border_right border_bottom">
               O.Deduction </td>
               <td class="text-right label_text1 border_right border_bottom">
               '.IND_money_format("$other_deduction").'</td>
            </tr>

            <tr>
               <td height="25" class="text-left" class="label1 border_left border_right border_bottom">
               Arrears  </td>
               <td class="text-right label_text1 border_right border_bottom">
               '.IND_money_format("$salary_arrear").'</td>
               <td class="text-left" class="label1 border_right border_bottom">
               Rental </td>
               <td class="text-right label_text1 border_right border_bottom">
               '.IND_money_format("$rental_deduction").'</td>
            </tr>

            <tr>
               <td height="25" class="text-left" class="label1 border_left border_right border_bottom">
               Special Allowance </td>
               <td class="text-right label_text1 border_right border_bottom">
               '.IND_money_format("$g_spl_allowance").'</td>
               <td class="text-left" class="label1 border_right border_bottom">
               LOP </td>
               <td class="text-right label_text1 border_right border_bottom">
               '.IND_money_format("$lop_deduction").'</td>
            </tr>

           
            </tbody>
            <tfoot>
            <tr>
               <th height="25" class="text-left" class="label1 border_left border_right border_bottom">
               Earning Pay  </th>
               <th class="text-right label_text1 border_right border_bottom">
               '.IND_money_format("$f_gross_pay").'</th>
               <th class="text-left" class="label1 border_right border_bottom">
               Total Deduction</th>
               <th class="text-right label_text1 border_right border_bottom">
               '.IND_money_format("$f_total_deduction").'</th>
            </tr>
            <tr>
               <th height="25" class="text-left" class="label1 border_left border_right border_bottom">
               Net Pay   </th>
               <th class="text-right label_text1 border_right border_bottom">
               '.IND_money_format("$net_pay").'</th>
               <th class="text-left label1 border_right border_bottom" > </th>
               <th class="text-left label1 border_right border_bottom" > </th>
            </tr>
            </tfoot>
            </table>

            <p class="label1"> Net pay in words <strong>'.convertNumberToWords($net_pay).'</strong>.  </p>

            <br>
            <br>
           '.$qrcode_image.'
            <br>
            <br>
            <br>


            <p class="label"> <strong>Note:</strong> This is a computer generated payslip and no signature is required. </p>

            </div>
             ';


           /*  include("assets/mpdf/mpdf.php");

             $mpdf=new mPDF('c','A4','','',5,5,5,5,0,0);
*/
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

               // LOAD a stylesheet
               $stylesheet = file_get_contents('css/payslip.css');
               $mpdf->WriteHTML($stylesheet,1);
               $mpdf->WriteHTML($table_header);
               $mpdf->Output();





             echo $table_header;
             }

         }


}










?>
<!DOCTYPE html>
<html lang="en">
  <head>
  <title>Payslip</title>
  </head>
  <body>
</body>
</html>
