<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$final_fee_collection='';
if($_SERVER['REQUEST_METHOD']=='POST')
{
     if($_POST['Submit']=='Search')
     {

		$final_fee_name_details=array(); 
		$sql="SELECT * FROM  fee_label_master WHERE  del=1 ORDER BY fee_order ASC";
		$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
		while(($rows=mysqli_fetch_array($result))!=false)
		{
		$id=$rows['id'];
		$category_name=$rows['fee_name'];
		$final_fee_name_details[$id]=stripslashes($category_name); 
		}

     $from_date_ref=$_POST['from_date'];
     $to_date_ref=$_POST['to_date'];
     $mode_ref=$_POST['amount_type'];
      $student_id_ref=$_POST['student_id'];
 $fee_type_ref=$_POST['r_fee_type'];

      $from_date=$from_date_ref;
      $to_date=$to_date_ref;
      $mode_payment=$mode_ref;
      $fee_type=$fee_type_ref;

      $str_date_ref='';
      $str_mode_ref='';
      $str_fee_ref='';
      $search_string_id='';

     if($from_date!='')
     {
     $from_date=date('Y-m-d',strtotime($from_date));
     $str_date_ref=" AND date(paid_date) >= '$from_date' ";
     }
     if($to_date!='')
     {
     $to_date=date('Y-m-d',strtotime($to_date));
     $str_date_ref.="  AND date(paid_date) <= '$to_date' ";
     }
  if($student_id_ref!='')
      $search_string_id=" AND register_no='$student_id_ref' ";
  if($mode_ref!='')
        $str_mode_ref=" AND amount_type= '$mode_payment' ";
  if($fee_type_ref!='')
        $str_fee_ref=" AND fee_name = '$fee_type' ";
      
      
     //  echo "^^^".$a_username;  
        if($a_username==SHREE)
        $str_fee_user_ref=" AND fee_name =5 ";
 
     $sql_fetch="SELECT DISTINCT(fee_name) FROM fee_name_master WHERE del=1   ORDER BY id ASC";
     $result_fetch=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fetch);
     $course_fee_name_list=array();
     while(($row_fetch=mysqli_fetch_array($result_fetch))!=false)
     {
     $f_name=$row_fetch['fee_name'];
     $f_name=stripslashes($f_name); 
     $course_fee_name_list[$f_name]=$final_fee_name_details[$f_name];
     }
         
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
        $kval=$bank_ptxt;
        $fee_bank_details['key'][$kval]=$id; 
     }

     $student_wise_fee_list=array();
     $course_name_list=array();
     $overall_fee_total_array=array();
     $student_name_list=array();
     $sql_fee_1="SELECT DISTINCT(receipt_no) FROM  student_fee WHERE del=1  $str_date_ref $str_mode_ref $search_string_id $str_fee_ref  $str_fee_user_ref ORDER BY paid_date ASC, id ASC";
    // echo $sql_fee_1;
     $result_fee_1=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee_1);
     while(($row_fee_1=mysqli_fetch_array($result_fee_1))!=false)
     {
     $receipt_no=$row_fee_1['receipt_no'];
     $sql_fee="SELECT * FROM  student_fee WHERE  del=1 AND receipt_no='$receipt_no'";
     $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
     $f_row=0;
     while(($row_fee=mysqli_fetch_array($result_fee))!=false)
     {
     $register_no=$row_fee['register_no'];
     $paid_date=$row_fee['paid_date'];
     $course_id=$row_fee['course_id'];
     $admission_year=$row_fee['admission_year'];
     $academic_batch=$row_fee['academic_batch'];
     $class_year=$row_fee['class_year'];
     $fee_name=$row_fee['fee_name'];
     $fee_amount=$row_fee['fee_amount'];
     $ftee_total=$row_fee['amount'];
     $fine_amount=$row_fee['fine_amount'];
     $discount_amount=$row_fee['discount_amount'];
     $total_amount=$row_fee['total_amount'];
     $amount_type=$row_fee['amount_type'];
     $created_by=$row_fee['created_by'];
     $slip_id=$row_fee['slip_id'];

     $fee_label=stripslashes($fee_name); 
    // $g_fee_name_array=explode(',',$fee_name);

     $student_wise_fee_list[$receipt_no]['i'][$class_year][$fee_name]=$fee_amount;
     $overall_fee_total_array['i'][$fee_name]+=$fee_amount;

     if($course_fee_name_list[$fee_name]=='')
     $course_fee_name_list[$fee_name]=$final_fee_name_details[$fee_label];

     if($f_row==0)
     {
          if($student_name_list[$register_no]['Name']=='')
          {
          $sql_stu="SELECT * FROM  student_profile_tb WHERE  del=1 AND register_no='$register_no'";
          $result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_stu);
          $row_stu=mysqli_fetch_array($result_stu);
          $student_name=$row_stu['student_name'];
          $student_initial=$row_stu['student_initial'];
          $student_name=stripslashes($student_name).' '.stripslashes($student_initial);
          $student_name_list[$register_no]=$student_name;
          }
          if($course_name_list[$course_id]=='')
          {
               $sql_course='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND id="'.$course_id.'"';
               $result_course=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_course);
               $row_course=mysqli_fetch_array($result_course);
               $course_name=$row_course['course_name'];
               $degree_name=$row_course['degree_name'];
               $department_name=$row_course['department_short_name'];

               $degree_name=stripslashes($degree_name);
               $department_name=stripslashes($department_name);
               if(trim($department_name)!='' && trim($department_name)!='-')
               $department_name=' - '.$department_name;
               else
               $department_name='';
               $course_name_list[$course_id]['course_name']=$course_name;
               $course_name_list[$course_id]['degree_name']=$degree_name.$department_name;
          }

          $student_wise_fee_list[$receipt_no]['Class']=$course_name_list[$course_id]['degree_name'];
          $student_wise_fee_list[$receipt_no]['Rollno']=$register_no;
          $student_wise_fee_list[$receipt_no]['Receipt']=$receipt_no;
          $student_wise_fee_list[$receipt_no]['Date']=date('d-m-Y',strtotime($paid_date));
          $student_wise_fee_list[$receipt_no]['Fine']=$fine_amount;
          $student_wise_fee_list[$receipt_no]['Concession']=-$discount_amount;
          $student_wise_fee_list[$receipt_no]['overall_total']=$total_amount;
          $student_wise_fee_list[$receipt_no]['mode']=$amount_type;
          $student_wise_fee_list[$receipt_no]['batch']=$academic_batch;
          $student_wise_fee_list[$receipt_no]['approved']= $created_by ;
       


          $overall_fee_total_array['Fine']+=$fine_amount;
          $overall_fee_total_array['Concession']+=-$discount_amount;
          $overall_fee_total_array['overall_total']+=$total_amount;
          $f_row=1;
         if($slip_id){
             $check_bill=1;  
             if(strtolower($amount_type)=='online'){
                 
                 $sql_ref=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT txn_no FROM `online_payment_tb` WHERE customer_id='APS".$slip_id."' ")); 
                $student_wise_fee_list[$receipt_no]['remarks']=$sql_ref[0]; 
                if($sql_ref[0]) $check_bill=0;  
             }
             if($check_bill==1){ 
                $sql_ref=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT group_id, GROUP_CONCAT(CONCAT(bank_id,'__',receipt_no) SEPARATOR ','), register_no, pay_bank  FROM  fee_slip_tb WHERE del=1  AND group_id='$slip_id'   GROUP BY group_id "));
                $bank_receipt_id=$sql_ref[1];
                $pay_bank=$sql_ref[3];
                $bank_receipt_list=explode(',',$bank_receipt_id);
                $f_receipt_list='';
                foreach($bank_receipt_list as $br_list)
                {
                     $br_tmp=explode('__',$br_list);
                     $f_receipt_list.=$fee_bank_details[$br_tmp[0]]['ptxt'].str_pad($br_tmp[1], 4,"0",STR_PAD_LEFT).', ';
                }
                $student_wise_fee_list[$receipt_no]['remarks']=substr($f_receipt_list,0,-2);
                $student_wise_fee_list[$receipt_no]['mode'].=" (".strtoupper($pay_bank).")";
             } 
         } 
         
         
     }
     }

     }

     if(sizeof($student_wise_fee_list)>0)
     {
          $final_fee_list=array();
          $final_result='<table class="table table-bordered" cellpadding="3" cellspacing="0">
          <thead>
          <tr bgcolor="#CCC">
          <th height="35">#</th>
          <th>Receipt</th>
          <th>Date</th> 
          <th>Name</th> 
          <th>Year</th>
          ';
          $tfooter='<tr bgcolor="#F4F4F4"><td colspan="5" align="right"><strong>Total</strong></td>';
          foreach($course_fee_name_list as $fcode => $fee_name)
          {
           $o_total=$overall_fee_total_array['i'][$fcode];
           if($o_total>0)
           {
                $final_fee_list[$fcode]=$fee_name;
                $final_result.='<th><small>'.$fee_name.'</small></th>';
                $tfooter.='<td align="right"><strong>'.IND_money_format($o_total).'</strong></td>';
           }
          }

          ///////////Fine Header//////////
          $fine_hflag=$concession_hflag=0;
          $o_total=$overall_fee_total_array['Fine'];
          if($o_total>0)
          {
               $final_result.='<th><small>Fine</small></th>';
               $tfooter.='<td align="right"><strong>'.IND_money_format($o_total).'</strong></td>';
               $fine_hflag=1;
          }
          ////////////Discount Header///////////////
          $o_total=$overall_fee_total_array['Concession'];
          if($o_total>0)
          {
               $final_result.='<th><small>Concession</small></th>';
               $tfooter.='<td align="right"><strong>'.IND_money_format($o_total).'</strong></td>';
               $concession_hflag=1;
          }
          $tfooter.='<td align="right"><strong>'.IND_money_format($overall_fee_total_array['overall_total']).'</strong></td><td></td><td></td><td></td></tr>';
          $final_result.='
          
          <th><small>Total Amount</small></th>
          <th>Mode</th>
          <th>Approved/Paid</th>
          <th>Remarks</th>
          </thead>
          <tbody>';
          $scounter=0;
          foreach($student_wise_fee_list as $receipt_no => $stu_details)
          {
               $rowspan=sizeof($stu_details['i']);
               $rspan_txt='';
               if($rowspan>1)
                $rspan_txt=' rowspan="'.$rowspan.'" ';
                $reg_no=$stu_details['Rollno'];
          $final_result.='<tr>
           <td '.$rspan_txt.'>'.($scounter+1).'</td>
           <td '.$rspan_txt.'>'.$receipt_no.'</td>
           <td '.$rspan_txt.'>'.$stu_details['Date'].'</td>
           <td '.$rspan_txt.'>'.$student_name_list[$reg_no].'<br><strong>'.$reg_no.'</strong><small> | '.$stu_details['Class'].'</small></td> 
           
                ';
          $ycount=0;
          $row_tmp='';
          foreach($stu_details['i'] as $cyear => $fee_details)
          {
            $row_tmp1='<td  height="30" nowrap>'.convertNYear($cyear).' ('.strtoupper(substr($stu_details['batch'],0,1)).')</td>';
            foreach($final_fee_list as $fcode => $fee_name)
            {
                $row_tmp1.='<td align="right">'.($fee_details[$fcode]?IND_money_format($fee_details[$fcode]):'').'</td>';
            }
            if($ycount==0)
            $final_result.=$row_tmp1;
            else
            $row_tmp.='<tr>'.$row_tmp1.'</tr>';
            $ycount++;
          }
          if($fine_hflag==1)
          $final_result.='<td '.$rspan_txt.' align="right">'.IND_money_format($stu_details['Fine']).'</td>';
          if($concession_hflag==1)
          $final_result.='<td '.$rspan_txt.' align="right">'.IND_money_format($stu_details['Concession']).'</td>';

          $final_result.='
          <td '.$rspan_txt.' align="right">'.IND_money_format($stu_details['overall_total']).'</td>
          <td '.$rspan_txt.'>'.$stu_details['mode'].'</td>
          <td '.$rspan_txt.'>'.$stu_details['approved'].'</td>
          <td '.$rspan_txt.'>'.$stu_details['remarks'].'</td></tr>'.$row_tmp;
          $scounter++;
          }
          $final_result.=$tfooter.'
          </tbody>
          </table>';
          $final_fee_collection=$final_result;
     }

$search_str=addslashes($from_date_ref.' - '.$to_date_ref.' - '.$mode_ref.' - '.$student_id_ref);
  //   $strt=$from_date_ref.' to '.$to_date_ref;
     $log_object=array($url_ref,'Report','Successful',$search_str,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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

if($from_date_ref=='')
$from_date_ref=date('d-m-Y');
$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_array['P.G']=$row_c_academic['pg_academic_year'];
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>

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
    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >






          <div class="row"><div class="col-sm-12 student_container2">
          <section class="panel">
          <div class="panel-body">
          <div class="col-sm-12">
          <div class="form">
               <div class="form-group ">
                   <div class="col-sm-8">
              <table border="0" cellpadding="0" cellspacing="0"  align="left" width="100%">
                  <tr align="center">
                      <th class="col-sm-1" halign="middle" style="padding-left: 10px;">From Date</th>
                      <th class="col-sm-1" halign="middle" style="padding-left: 10px;">To Date</th>
                      <th class="col-sm-2" align="center" style="padding-left: 10px;">Account Head</th>
                      <th class="col-sm-2" align="center" style="padding-left: 10px;">Student ID</th>
                      <th class="col-sm-2" align="center" style="padding-left: 10px;">Mode</th>
                </tr>
                <tr>
                    <td style="padding-left: 10px;"><input name="from_date" type="text" class="form-control calendar" id="from_date"  value="<?PHP echo $from_date_ref ?>" /></td>
                    <td style="padding-left: 10px;"><input name="to_date" type="text" class="form-control calendar" id="to_date"  value="<?PHP echo $to_date_ref ?>" /></td>
                    <td style="width:15%;padding-left: 10px;"><select name="r_fee_type" id="r_fee_type" class="form-control">
                        <option value='' >Select Account</option>";
							  <?PHP
$sql="SELECT * FROM  fee_label_master WHERE  del=1 ORDER BY fee_order ASC";
                $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
                while(($rows=mysqli_fetch_array($result))!=false)
                {
                $id=$rows['id'];
                $category_name=$rows['fee_name'];
                echo "<option value='".$id."' >".$category_name."</option>";
              //  $final_fee_name_details[$id]=stripslashes($category_name); 
                }
          
  	   ?>
							 
						 </select></td>
                    <td style="padding-left: 10px;">
                        <input name="student_id" type="text" class="form-control" id="student_id"  value="<?PHP echo $student_id_ref ?>" /></td>
                    <td style="padding-left: 10px;"><select name="amount_type" class="form-control" onchange="call_mode(this.value)">
                        <option value="">All</option>
		  <option value="Bank" <?PHP if($mode_ref=='Bank') echo 'selected'; ?>>Bank</option>
		  <option value="Online" <?PHP if($mode_ref=='Online') echo 'selected'; ?>>Online</option>
		  <option value="RTGS/NEFT" <?PHP if($mode_ref=='RTGS/NEFT') echo 'selected'; ?>>RTGS/NEFT</option>
		  <option value="Cash" <?PHP if($mode_ref=='Cash') echo 'selected'; ?>>Cash</option>
		  <option value="Cheque" <?PHP if($mode_ref=='Cheque') echo 'selected'; ?>>Cheque</option>
		  <option value="D.D" <?PHP if($mode_ref=='D.D') echo 'selected'; ?>>D.D</option>
							 </select></td>
                    
                    
                </tr></table></div>
              
              
              
              
				
                <div class="col-sm-1"> <input type="submit" name="Submit" value="Search"   class="btn btn-danger"  />
                </div>
               <?PHP if($final_fee_collection)
               { ?> <div class="col-sm-1">
         <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('form_details_panel','1','fee_style_id')" /></div>
               <?PHP
                

               $att_header=array();
               $att_header[0]='Fee Collection';
               $att_header[1]=$from_date_ref.($to_date_ref?' to '.$to_date_ref:'');
               callPrintHeader($att_header,'1');

 } ?>

              </div>

             <div class="form-group ">
               <div class="col-sm-12"><br><br>
            <div class="col-sm-12" id="form_details_panel"><br>
               <?PHP echo $final_fee_collection;  ?>
            </div>
            </div>
            </div>
                </div>
          </div>
    </div>
          </section>
          </div>
        </div>


  </form>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>

  <textarea id="fee_style_id" style="display:none;"><?PHP $style_txt="<link href='css/exam.css?v=1' rel='stylesheet' type='text/css' />"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
  <span id="update_script">  </span> <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'] ?>
   <script>
   $(function(){
    $('.multiple_check').change(function(){}).multipleSelect({ });
  ////  $('#r_fee_type').change(function(){}).multipleSelect({ });
    setDatepicker("#from_date","#to_date");
 });
function setDatepicker(frange,trange)
{

$( frange ).datepicker( "remove" );
$( trange ).datepicker( "remove" );

var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
endDate: "'"+trval+"'" });
}
else{
  $(frange ).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0  });
}
if(frval)
{
$(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
startDate: "'"+frval+"'"  });
}
else {
  $( trange ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0   });
}


$(frange+", "+trange).change(function(){
var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$( frange ).datepicker( "remove" );
$(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
endDate: "'"+trval+"'" });
}
if(frval)
{
$( trange ).datepicker( "remove" );
$(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
startDate: "'"+frval+"'"  });
}
});

}

   </script>

  </body>
</html>
