<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include_once('widget.php'); 
if($_SERVER['REQUEST_METHOD']=="GET")
{
$flag=$_GET['flag'];
$p_id=$_GET['id'];
$p_id=addslashes($p_id);
if($flag==1)
{
echo getPoductInfo($p_id);

} 
}


function getPoductInfo($r_id)
{

  $sql_fee="SELECT A.id, A.request_id, A.staff_id, A.staff_img, A.created_dt, A.po_purpose, A.po_amount, A.po_type, A.comments, A.status, B.staff_id, B.staff_name, B.staff_initial, B.staff_title, B.job_category, B.att_category, A.pro_amount, A.mes_amount, A.app_amount, A.bal_amount, A.updated_dt FROM inventory_mr AS A INNER JOIN staff_profile_tb AS B ON A.staff_id=B.id where A.del=1 AND B.del=1 AND A.id='$r_id' ";
  $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
  $row_fee=mysqli_fetch_array($result_fee);

     $r_id=$row_fee[0];
  if($r_id){
     $request_id=$row_fee[1];
     $stf_id=$row_fee[2];
     $staff_img=$row_fee[3];
     $created_dt=$row_fee[4];
     $po_purpose=$row_fee[5];
     $po_amount=$row_fee[6];
     $po_type=$row_fee[7];
     
     $l_comments=$row_fee[8];
     $l_status=$row_fee[9];
     $staff_id=$row_fee[10];
     $staff_name=$row_fee[11];
     $staff_initial=$row_fee[12];
     $staff_title=$row_fee[13];
     $job_category=$row_fee[14];
     $att_category=$row_fee[15];
     
     $l_pro_amount=$row_fee[16]; 
     $l_mes_amount=$row_fee[17];
     $l_app_amount=$row_fee[18];
     $l_bal_amount=$row_fee[19];
     $updated_dt=$row_fee[20];
     
     if($updated_dt=='0000-00-00 00:00:00' && $l_app_amount=='')
     $l_app_amount=$po_amount;
 


     $l_comments=stripslashes($l_comments);
     $created_dt1='';
     $created_dt2=date('Y-m-d');
     if($created_dt!='0000-00-00' && $created_dt){
       $created_dt1=date('d-m-y | l',strtotime($created_dt));
       $created_dt2=date('Y-m-d',strtotime($created_dt));
       $created_dt=date('d-m-Y',strtotime($created_dt)); 
     }
     else
       $created_dt='';

     if($staff_title)$staff_title.='. ';
     $staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));
     $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  B.name FROM staff_designation_tb AS A INNER JOIN  staff_desg_master AS B ON A.designation=B.id WHERE A.del=1 AND A.staff_id='$stf_id'  AND A.from_date<='$created_dt2' AND (A.to_date>='$created_dt2' OR  A.to_date='0000-00-00') AND B.del=1 ORDER BY A.id ASC"));
     $job_designation=$row_cat[0];
     if($job_category_array[$job_category]=='' && $job_category)
     {
       $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  edu_setup_tb WHERE category="Category"  AND id="'.$job_category.'" ORDER BY category_order ASC'));          
       $job_category=$row_cat['category_name'];
       $job_category_array[$job_category]=$job_category;
     }
     $job_category=$job_category_array[$job_category];  


      $sql_select="SELECT * FROM `inventory_category` WHERE  del=1 ORDER BY c_code+0 ASC";
      $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
      $product_category_array=array();
      $product_category_ref_str='';
      while(($row_select=mysqli_fetch_array($result_select))!=false)
      {
      $c_id=$row_select['id'];
      $c_title=$row_select['title']; 
      $c_code=$row_select['c_code']; 
      $c_title=stripslashes($c_title);
      $product_category_array[$c_id]=$c_code.' - '.$c_title; 
      $product_category_ref_str.='<option value="'.$c_id.'">'.$c_code.' - '.$c_title.'</option>';
      } 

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


       

     $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM inventory_mr_more WHERE del=1 AND request_id='$r_id' AND status=1 AND p_usage!='Consumable' ");
     $leave_date_string='';
     $refc=0;
     while(($row_leave=mysqli_fetch_array($sql_leave))!=false)
     {
       $ref_id=$row_leave['id'];
       $req_p_id=$row_leave['p_id'];
       $req_p_cat=$row_leave['p_cat'];
       $req_p_count=$row_leave['p_count']; 
       $req_p_unit=$row_leave['p_unit']; 

  
       $req_a_quantity=$row_leave['a_quantity'];  
       $req_a_date=$row_leave['a_date'];   
       $req_r_date=$row_leave['r_date']; 
       $req_status=$row_leave['status'];

       $req_r_status=$row_leave['r_status']; 
       $req_r_adate=$row_leave['r_adate']; 
       $req_r_quantity=$row_leave['r_quantity']; 
       $req_r_quality=$row_leave['r_quality']; 
       $req_comments=$row_leave['comments'];
 

       if($req_r_date && $req_r_date!='0000-00-00')
        $req_r_date=date('d-m-Y',strtotime($req_r_date));
      else
        $req_r_date='';

      if($req_a_date && $req_a_date!='0000-00-00')
        $req_a_date=date('d-m-Y',strtotime($req_a_date));
      else
        $req_a_date='';

      if($req_r_adate && $req_r_adate!='0000-00-00')
        $req_r_adate=date('d-m-Y',strtotime($req_r_adate));
      else
        $req_r_adate='';

       $req_a_quantity=strtolower($req_a_quantity); 
       $req_r_status=strtolower($req_r_status); 
       $req_r_quantity=strtolower($req_r_quantity); 
       $req_r_quality=strtolower($req_r_quality); 
       $req_comments=strtolower($req_comments); 
       $req_status=strtolower($req_status); 

            

   
        if($req_p_id){
        $row_select_id=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "select p_quan, p_sub_name, p_ref_no, p_make, p_brand from inventory_tb where id='$req_p_id'")); 
        $a_quan=$row_select_id[0]+0;
        $a_subid=$row_select_id[1];
        $pst_code=$row_select_id[2];
        $p_make=stripslashes(trim($row_select_id[3].' '.$row_select_id[4]));
        }
        else{
          $p_make='';
          $a_subid=$req_p_cat;
          $pst_code='New';
          //$req_status=1;
        } 

       
       
        $sql_rpro=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.title, B.title, C.title  FROM inventory_master_subproduct AS A INNER JOIN inventory_master_product AS B ON A.p_id=B.id INNER JOIN inventory_category AS C ON A.c_id=C.id WHERE A.del=1  AND B.del=1  AND C.del=1  AND A.id='".$a_subid."' "));  
        $pst_title=$sql_rpro[0];
        $pd_title=$sql_rpro[1];  
        $category_id=$sql_rpro[2];    
        $ct_title=stripslashes(substr(trim($category_id),0,3));
        $app_pro_details=$pst_code.' - '.$ct_title.' / '.$pd_title.' / '.$pst_title.'<br>'.
        $p_make.'- '.$req_p_count.' '.$product_unit_array[$req_p_unit];

  
       
         if($req_r_status!=1)
		 {
         $req_r_quantity=$req_a_quantity; 
		  $hide_receive_data=' style="display:none;" ';  
		 }else{
		  $hide_receive_data='';
		 }

         $rec_details="Issued on: ".$req_a_date." | Quantity: ".$req_a_quantity." ".$product_unit_array[$req_p_unit]."<br>Return on: ".$req_r_date;

         $rqty_str='';
         $q1=$q2='';
		 $r1='';
         if($req_r_quality=='1'){ $rqty_str='Good'; $q1='checked'; }
         else if($req_r_quality=='1'){ $rqty_str='Bad'; $q2='checked'; }
         
          if($req_r_status=='1'){  $r1='checked'; }else{ $r1=''; }

    /*   if($req_r_status!=1)
        {*/
          $leave_date_string.='
           <tr>
           <td >'.($refc+1).' <input type="hidden" name="p_id[]" value="'.$ref_id.'" /></td> 
           <td ><small>'.$app_pro_details.'</small></td> 
           <td ><small>'.$rec_details.'</small></td>  

           <td>

           <input type="hidden" name="ava_quan[]" id="ava_quan[]" value="'.$req_a_quantity.'" />
           <input type="checkbox"  name="m_return['.$refc.']" id="m_return_'.$refc.'" value="1" '.$r1.' onclick="callReturnReq('.$refc.')" /></td> 

           

           <td><input type="text" class="form-control camt returnInfo_'.$refc.'" name="r_quantity[]" id="r_quantity[]"  onkeyup="validateamount(this); validate_limit('.$refc.')" value="'.$req_r_quantity.'" '.$hide_receive_data.' /></td>  

             

           <td><input type="text" class="form-control calendar pdate returnInfo_'.$refc.'" name="return_date[]" id="return_date[]"  readonly value="'.$req_r_adate.'" '.$hide_receive_data.' />
           </td>   

           <td nowrap>
           <span class="returnInfo_'.$refc.'" '.$hide_receive_data.'>
           <label><input type="radio" name="r_quality['.$refc.']" value="1" '.$q1.' /> Good </label>
           <label><input type="radio" name="r_quality['.$refc.']" value="2" '.$q2.' /> Bad </label>
           </span>
           </td>  

           <td><input type="text" class="form-control returnInfo_'.$refc.'" name="r_comments[]" id="r_comments[]" value="'.$req_comments.'" '.$hide_receive_data.' /></td> 

           </tr>
           ';  
      /* }
        else
        {
          $leave_date_string.='
           <tr>
           <td >'.($refc+1).' <input type="hidden" name="p_id[]" value="'.$ref_id.'" /></td> 
           <td nowrap><small>'.$app_pro_details.'</small></td> 
           <td nowrap><small>'.$rec_details.'</small></td>  

           <td>
           <input type="hidden" name="ava_quan[]" id="ava_quan[]" value="'.$req_a_quantity.'" />
           <input type="hidden"  name="m_issue['.$refc.']" id="m_issue[]" value="1" /> Received</td> 

           <td>
           <input type="hidden" name="a_quantity[]" id="a_quantity[]" value="'.$req_r_quantity.'" />'.$req_r_quantity.'</td>   
           <td>
           <input type="hidden" name="return_date[]" id="return_date[]" value="'.$req_r_adate.'" />'.$req_r_adate.' 
           </td>  
           <td>
           <input type="hidden" name="r_quantity[]" id="r_quantity[]" value="'.$req_r_quality.'" />'.$rqty_str.' 
           </td> 
           <td>
           <input type="hidden" name="return_date[]" id="return_date[]" value="'.$req_comments.'" />'.$req_comments.' 
           </td> 

           </tr>
           ';  
        }
  */

       $refc++;
     }
     if($leave_date_string)
     $leave_date_string=' 
     <div class="col-sm-12"> 
     <table class="table table-bordered" style="margin:0px;" id="ex_myTaskTable">
     <tr bgcolor="#F4F4F4">
     <th width="5%"></th> 
     <th width="25%">Product</th> 
     <th width="25%">Issued Details</th>  

     <th width="5%">Received</th> 
     <th width="10%">Received Quantity</th>  
     <th width="8%">Received On</th>  
     <th width="10%">Quality</th> 
     <th width="10%">Commments</th>  
     </tr>  
     '.$leave_date_string.' </table>
     </div> 
';


      $c1=$c2=$c3='';
      if($l_status=='2')
      $c3=' checked ';
      else if($l_status=='1')
      $c2=' checked ';
      else
      $c1=' checked ';



   $approve_html='<div class="form-group">
               <label class="control-label col-sm-2">Request ID </label>
               <div class="col-sm-3">MR'.$request_id.'</div></div>

               <div class="form-group">
               <label class="control-label col-sm-2">Staff </label>
               <div class="col-sm-8"><strong>'.$staff_name.'</strong><br>
               '.$staff_id.' | '.$job_designation.' | '.$job_category.'</div></div>

               <div class="form-group">
               <label class="control-label col-sm-2">Date</label>
               <div class="col-sm-8">'.$created_dt1.'</div></div>

               <div class="form-group">
               <label class="control-label col-sm-2">Purpose</label>
               <div class="col-sm-8">'.$po_purpose.'</div></div>

               <div class="form-group"> 
               <div class="col-sm-12">'.$leave_date_string.'

               <input type="hidden" name="rid" value="'.$r_id.'" />
               <input type="hidden" name="stid" value="'.$stf_id.'" /> </div></div>

               
                ';

 


               return  $approve_html;
     }          
}
?>