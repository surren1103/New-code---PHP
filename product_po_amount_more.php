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
else if($flag==2)
{
 
$refc=$_GET['c'];
$refc=addslashes($refc);

 $tabref_string='<select class="form-control" name="product_name[]"  onchange="callSubProductList('.$refc.')"><option value="">--Select--</option>';
 if($p_id){
  $sql_select="SELECT * FROM `inventory_master_product` WHERE  del=1  AND c_id='".$p_id."' ORDER BY p_code ASC";
  $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
  while(($row_select=mysqli_fetch_array($result_select))!=false)
  {
  $c_id=$row_select['id'];
  $c_title=$row_select['title'];  
  $c_code=$row_select['p_code']; 
   $c_title=stripslashes($c_title);
  $tabref_string.='<option value="'.$c_id.'" class="soption">'.$c_code.' - '.$c_title.'</option>'; 
  } 
  }
  $tabref_string.='</select>';
  echo $tabref_string;

}
else if($flag==3)
{

$refc=$_GET['c'];
$refc=addslashes($refc);

 $tabref_string='<select class="form-control" name="p_sub_name[]"   onchange="callProductValidate('.$refc.')"><option value="">--Select--</option>';
 if($p_id){
  $sql_select="SELECT * FROM `inventory_master_subproduct` WHERE  del=1  AND p_id='".$p_id."' ORDER BY p_code ASC";
  $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
  while(($row_select=mysqli_fetch_array($result_select))!=false)
  {
  $c_id=$row_select['id'];
  $c_title=$row_select['title'];  
  $c_code=$row_select['p_code']; 
  $c_title=stripslashes($c_title);
  $tabref_string.='<option value="'.$c_id.'" class="soption">'.$c_code.' - '.$c_title.'</option>'; 
  } 
  }
  $tabref_string.='</select>';
  echo $tabref_string;

}
else if($flag==4)
{ 
  if($p_id){
  $sql_select="SELECT * FROM `inventory_master_subproduct` WHERE  del=1  AND id='".$p_id."' ";
  $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
  $row_select=mysqli_fetch_array($result_select);
  $r_p_tax=$row_select['p_tax'];
  } 
  echo $r_p_tax;  
} 
}


function getPoductInfo($r_id)
{

  $sql_fee="SELECT A.id, A.request_id, A.staff_id, A.staff_img, A.request_date, A.po_purpose, A.po_amount, A.po_type, A.comments, A.status, 
  B.staff_id, B.staff_name, B.staff_initial, B.staff_title, B.job_category, B.att_category, A.pro_amount, A.mes_amount, 
  A.app_amount, A.bal_amount, A.updated_dt, A.app_comments, A.app_receive_name FROM inventory_po AS A INNER JOIN staff_profile_tb AS B ON A.staff_id=B.id where A.del=1 AND B.del=1 AND A.id='$r_id' ";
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
     
     $app_comments=$row_fee[21];
     $app_rname=$row_fee[22];
     
    // if($updated_dt=='0000-00-00 00:00:00' && $l_app_amount=='')
    // $l_app_amount=$po_amount;
 


     $l_comments=stripslashes($l_comments);
     $app_comments=stripslashes($app_comments);
     $app_rname=stripslashes($app_rname);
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


       

     $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM inventory_po_more WHERE del=1 AND request_id='$r_id' ");
     $leave_date_string='';
     $refc=0;
     while(($row_leave=mysqli_fetch_array($sql_leave))!=false)
     {
       $ref_id=$row_leave['id'];
       $req_p_id=$row_leave['p_id'];
       $req_p_count=$row_leave['p_count']; 
       $req_p_unit=$row_leave['p_unit']; 


       $req_ap_id=$row_leave['ap_id'];
       $req_ap_unit=$row_leave['ap_unit'];

       $req_a_quantity=$row_leave['a_quantity'];  
       $req_a_unitprice=$row_leave['a_unitprice']; 
       $req_a_amount=$row_leave['a_amount']; 
       $req_a_tax=$row_leave['a_tax']; 
       $req_a_total_amount=$row_leave['a_total_amount']; 
       $req_a_pdate=$row_leave['p_date']; 
       $req_m_inventory=$row_leave['m_inventory'];
       if($req_a_pdate && $req_a_pdate!='0000-00-00')
        $req_a_pdate=date('d-m-Y',strtotime($req_a_pdate));
      else
        $req_a_pdate='';

       $r_m_att=strtolower($m_att); 
   
        

       
       
        $sql_rpro=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.title, B.title, C.title, A.p_code, B.p_code, C.c_code FROM inventory_master_subproduct AS A INNER JOIN inventory_master_product AS B ON A.p_id=B.id INNER JOIN inventory_category AS C ON A.c_id=C.id WHERE A.del=1  AND B.del=1  AND C.del=1  AND A.id='".$req_p_id."' "));  
        $pst_title=$sql_rpro[0];
        $pd_title=$sql_rpro[1];  
        $category_id=$sql_rpro[2]; 
        $pst_code=$sql_rpro[5].$sql_rpro[4].$sql_rpro[3];  
        $ct_title=stripslashes(substr(trim($category_id),0,3));
        $req_product_details=$pst_code.' - '.$ct_title.' / '.$pd_title.' / '.$pst_title.' - '.$req_p_count.' '.$product_unit_array[$req_p_unit];
  
       
  

  
       $leave_date_string.='
       <tr>
       <td >'.($refc+1).' <input type="hidden" name="p_id[]" value="'.$ref_id.'" /></td> 
       <td >'.$req_product_details.'</td>
       </tr> 
       ';

 

       $refc++;
     }
     if($leave_date_string)
     $leave_date_string=' 
     <div class="col-sm-12"> 
     <table class="table table-bordered" style="margin:0px;" id="ex_myTaskTable">
     <tr bgcolor="#F4F4F4">
     <th width="5%"></th>   
     <th width="95%">Details</th> 
 
     </tr>  
     '.$leave_date_string.' </table>
     </div> 
';

 



   $approve_html='<div class="form-group">
               <label class="control-label col-sm-2">Request ID </label>
               <div class="col-sm-3">PR'.$request_id.'</div></div>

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
               <label class="control-label col-sm-2">Purchase Mode</label>
               <div class="col-sm-8">'.$po_type.'</div></div>


               <div class="form-group"> 
               <div class="col-sm-12">'.$leave_date_string.'</div></div>

             
               <div class="form-group">
               <label class="control-label col-sm-2">Tentative Amount</label>
               <div class="col-sm-8">Rs.'.$po_amount.'</div></div>


               <div class="form-group">
               <label class="control-label col-sm-2">Approved Amount </label>
               <div class="col-sm-1">
               <input type="text" class="form-control camt" name="f_approved_amount" id="f_approved_amount"  onkeyup="validateamount(this);" value="'.$l_app_amount.'" />
               <input type="hidden" name="rid" value="'.$r_id.'" />
               <input type="hidden" name="stid" value="'.$stf_id.'" /> </div></div>
             
               <div class="form-group">
               <label class="control-label col-sm-2">Receiver Name</label>
               <div class="col-sm-4">
               <input type="text" class="form-control" name="f_receiver_name" id="f_receiver_name" value="'.$app_rname.'" /></div></div>
               
               <div class="form-group">
               <label class="control-label col-sm-2">Comments</label>
               <div class="col-sm-4">
               <textarea class="form-control" name="f_approved_comment" id="f_approved_comment">'.$app_comments.'</textarea></div></div>

               
                ';

 
     $app_comments=stripslashes($app_comments);
     $app_rname=stripslashes($app_rname);


               return  $approve_html;
     }          
}
?>