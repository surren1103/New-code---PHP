<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include_once('widget.php');

$p_ref_no=$_REQUEST['id'];
if($_REQUEST['flag']==1)
{
  $tabref=$_REQUEST['tabref'];
  echo getProduct($tabref, $p_ref_no);
}
else if($_REQUEST['flag']==2)
{
$ufilename=$_REQUEST['ufilename'];
$m_menu_name_link=strtolower(trim($ufilename));
$ufilename_list=explode('.',$m_menu_name_link);
$file_ext=$ufilename_list[(sizeof($ufilename_list)-1)];
$status=0;
if($file_ext=='jpg') 
  $final_file_name=rand(1000,9999).date('dmyhis').'.jpg';  
else if($file_ext=='jpeg') 
  $final_file_name=rand(1000,9999).date('dmyhis').'.jpeg'; 
else if($file_ext=='png') 
  $final_file_name=rand(1000,9999).date('dmyhis').'.png'; 
else if($file_ext=='gif') 
  $final_file_name=rand(1000,9999).date('dmyhis').'.gif'; 
else if($file_ext=='mp3') 
  $final_file_name=rand(1000,9999).date('dmyhis').'.mp3'; 
else if($file_ext=='mp4') 
  $final_file_name=rand(1000,9999).date('dmyhis').'.mp4'; 
else if($file_ext=='m4a') 
  $final_file_name=rand(1000,9999).date('dmyhis').'.m4a';  
  
if($final_file_name)
{ 
    $postdata = file_get_contents("php://input");
    $imageData1=explode('base64,',$postdata);
    $data = base64_decode($imageData1[1]);
     
    $path= "files/inventory/".$final_file_name; 
    $postdata = file_put_contents($path,$data);
    
    if(file_exists($path)){
        if(filesize($path)>0)
        {
            $status=1;
            echo $final_file_name; 
        }
    } 
}
if($status==0)
echo $status;
}
else if($_REQUEST['flag']==3)
{
  $tabref=$_REQUEST['id'];
  $tabref_string='<select class="form-control" name="product_name"  id="product_name" required  onchange="callSubProductList(this.value)">';
  if($tabref){
    $sql_select="SELECT A.id, A.title, A.p_code, COUNT(B.id) FROM `inventory_master_product` AS A LEFT JOIN inventory_tb AS B ON A.id=B.product_name WHERE A.del=1 AND A.c_id='".$tabref."' GROUP BY A.id ORDER BY A.p_code ASC";
    $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
    while(($row_select=mysqli_fetch_array($result_select))!=false)
    {
    $c_id=$row_select[0];
    $c_title=$row_select[1]; 
    $p_code=$row_select[2]; 
    $c_flag=$row_select[3]; 
    $c_flag=($c_flag>0?' *':'');
    $tabref_string.='<option value="'.$c_id.'">'.$p_code.' - '.$c_title.$c_flag.'</option>'; 
    } 
  }
  $tabref_string.='</select>';
  echo $tabref_string;
}
else if($_REQUEST['flag']==4)
{
  $tabref=$_REQUEST['id'];
  $tabref_string='<select class="form-control" name="p_sub_name"  id="p_sub_name" required onchange="callProductIdList(this.value)">';
  if($tabref){
    $sql_select="SELECT A.id, A.title, A.p_code, COUNT(B.id) FROM `inventory_master_subproduct` AS A LEFT JOIN inventory_tb AS B ON A.id=B.p_sub_name WHERE A.del=1 AND A.p_id='".$tabref."' GROUP BY A.id ORDER BY A.p_code ASC";
    $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
    while(($row_select=mysqli_fetch_array($result_select))!=false)
    {
    $c_id=$row_select[0];
    $c_title=$row_select[1]; 
    $p_code=$row_select[2]; 
    $c_flag=$row_select[3]; 
    $c_flag=($c_flag>0?' *':'');
    $tabref_string.='<option value="'.$c_id.'">'.$p_code.' - '.$c_title.$c_flag.'</option>'; 
    } 
  }
  $tabref_string.='</select>';
  echo $tabref_string;
}
else if($_REQUEST['flag']==5)
{
  $tabref=$_REQUEST['id'];
  $tabref_string='<select class="form-control" name="p_code"  id="p_code" required onchange="callRefValidation()"><option value="_add_new_"> Add New Product</option>';
  if($tabref){
    $sql_select="SELECT * FROM `inventory_tb` WHERE  del=1 AND p_sub_name='".$tabref."'  ORDER BY p_code+0 ASC";
    $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
    while(($row_select=mysqli_fetch_array($result_select))!=false)
    {
    $c_id=$row_select['id']; 
    $p_code=$row_select['p_code']; 
    $p_make=$row_select['p_make']; 
    $p_brand=$row_select['p_brand']; 
    $tabref_string.='<option value="'.$c_id.'">'.$p_code.' - '.$p_make.' '.$p_brand.'</option>'; 
    } 
  }
  $tabref_string.='</select>';
  echo $tabref_string;
}

  



function getProduct($active_tab, $product_id)
{
$ref_product_id='';
if($product_id && trim($product_id))
{ 
 $sql_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM `inventory_tb` WHERE  del=1 AND id='$product_id' "); 
 $row_prod=mysqli_fetch_array($sql_check);
 $ref_product_id=$row_prod['id'];
}
$active_ref=array();
$tactive_ref=array();
$nactive_limit=1;
if($active_tab=='Save6'){ $nactive_limit=6; $active_ref[5]=' active'; }
else if($active_tab=='Save5'){ $nactive_limit=5; $active_ref[4]=' active'; }
else if($active_tab=='Save4'){ $nactive_limit=4; $active_ref[3]=' active'; }
else if($active_tab=='Save3'){ $nactive_limit=3; $active_ref[2]=' active'; }
else if($active_tab=='Save2'){ $nactive_limit=2; $active_ref[1]=' active'; }
else { $nactive_limit=1; $active_ref[0]=' active'; }
for($l=0;$l<$nactive_limit;$l++)
{
$tactive_ref[$l]='nactive'.$active_ref[$l];
}


$final_form_data1='';

$final_form_array=array();
$final_form_title=array();
$formCount=0;
/*////////////////////General Info///////////////////////
$final_form_data1='<div class="form-group ">
<label for="p_category" class="control-label col-sm-2">Category<span class="text-danger" >*</span></label><div class="col-sm-5">

<select class="form-control  input-sm" name="p_category"  id="p_category" required onchange="callProductList(this.value)">
<option value="">--Select--</option>';

$sql_select="SELECT * FROM `inventory_category` WHERE  del=1 ORDER BY c_code ASC";
$result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
while(($row_select=mysqli_fetch_array($result_select))!=false)
{
$c_id=$row_select['id'];
$c_title=$row_select['title']; 
$c_code=$row_select['c_code']; 
if($row_prod['p_category']==$c_id)
$final_form_data1.='<option value="'.$c_id.'" selected>'.$c_code.' - '.$c_title.'</option>'; 
else
$final_form_data1.='<option value="'.$c_id.'">'.$c_code.' - '.$c_title.'</option>'; 
} 
 
$final_form_data1.='</select>
</div>
</div>                    


<div class="form-group"> 
<label class="control-label col-sm-2" for="product_name">Product<span class="text-danger" >*</span></label> 
<div class="col-sm-5" id="product_name_id"> 
<select class="form-control  input-sm" name="product_name"  id="product_name" required  onchange="callSubProductList(this.value)">
<option value="">--Select--</option>';
if($row_prod['p_category']){
  $sql_select="SELECT * FROM `inventory_master_product` WHERE  del=1  AND c_id='".$row_prod['p_category']."' ORDER BY p_code ASC";
  $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
  while(($row_select=mysqli_fetch_array($result_select))!=false)
  {
  $c_id=$row_select['id'];
  $c_title=$row_select['title']; 
  $p_code=$row_select['p_code']; 
  if($row_prod['product_name']==$c_id)
  $final_form_data1.='<option value="'.$c_id.'" selected>'.$p_code.' - '.$c_title.'</option>'; 
  else
  $final_form_data1.='<option value="'.$c_id.'">'.$p_code.' - '.$c_title.'</option>'; 
  } 
}


$final_form_data1.='</select>  
</div> 
<div class="col-sm-2">'.htmlentities(stripslashes($row_prod['r_product_name']), ENT_QUOTES).'</div>  
</div>

<div class="form-group"> 
<label class="control-label col-sm-2" for="p_sub_name">Sub Type<span class="text-danger" >*</span></label> 
<div class="col-sm-5" id="sub_product_name_id">
<select class="form-control  input-sm" name="p_sub_name"  id="p_sub_name" required>
<option value="">--Select--</option>';
if($row_prod['p_category'] && $row_prod['product_name']){
  $sql_select="SELECT * FROM `inventory_master_subproduct` WHERE  del=1 AND c_id='".$row_prod['p_category']."' AND p_id='".$row_prod['product_name']."'  ORDER BY p_code ASC";
  $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
  while(($row_select=mysqli_fetch_array($result_select))!=false)
  {
  $c_id=$row_select['id'];
  $c_title=$row_select['title']; 
  $p_code=$row_select['p_code'];
  if($row_prod['p_sub_name']==$c_id)
  $final_form_data1.='<option value="'.$c_id.'" selected>'.$p_code.' - '.$c_title.'</option>'; 
  else
  $final_form_data1.='<option value="'.$c_id.'">'.$p_code.' - '.$c_title.'</option>'; 
  } 
}
$final_form_data1.='</select> 
</div>  <div class="col-sm-2">'.htmlentities(stripslashes($row_prod['r_sub_name']), ENT_QUOTES).'</div>  
</div> <div class="form-group"> 
<label class="control-label col-sm-2" for="p_code">Product ID<span class="text-danger" >*</span></label> 
<div class="col-sm-2">
<input id="p_code" name="p_code" type="text"  maxlength="70" class="form-control" value="'.$row_prod['p_code'].'"  /> 
</div>   
</div>'; */

$f1=$f2=$f3='';
if($row_prod['p_fresh']=='replace') $f3=' checked ';
else if($row_prod['p_fresh']=='used') $f2=' checked ';
else $f1=' checked ';


 
$final_form_data1.='
<div class="form-group"> 
<label class="control-label col-sm-2" for="p_fresh">New/Used</label> 
<div class="col-sm-5">
<input type="hidden" name="proid" value="'.$ref_product_id.'"/>
<label> <input id="p_fresh" name="p_fresh" type="radio"  value="new" '.$f1.' /> New </label>
<label> <input id="p_fresh" name="p_fresh" type="radio"  value="used" '.$f2.' /> Used </label> 
<label> <input id="p_fresh" name="p_fresh" type="radio"  value="replace" '.$f3.' />  Replace </label>
</div>   
</div>





 <div class="form-group">
<label class="control-label col-sm-2" for="p_date">Purchase Date</label> 
<div class="col-sm-3">
<input id="p_date"   name="p_date" type="text"  maxlength="10" onfocus="this.blur()" class="form-control a_date calendar" readonly value="'.(($row_prod['p_date'] && $row_prod['p_date']!='0000-00-00')?date('d-m-Y',strtotime($row_prod['p_date'])):'').'"  /> 
</div> 
<label class="control-label col-sm-2" for="p_subscribe">Subscribe</label> 
<div class="col-sm-3"> <label> <input id="p_subscribe" name="p_subscribe" type="checkbox"  value="1" '.($row_prod['p_subscribe']?'checked':'').' />  Yes </label>
</div> 
</div>

<div class="form-group">
<label class="control-label col-sm-2" for="p_loan">Loan</label> 
<div class="col-sm-3"> <label> <input id="p_loan" name="p_loan" type="checkbox"  value="1" '.($row_prod['p_loan']?'checked':'').' />  Yes </label>
</div> 
<label class="control-label col-sm-2" for="p_insurance">Insurance</label> 
<div class="col-sm-3"> <label> <input id="p_insurance" name="p_insurance" type="checkbox"  value="1" '.($row_prod['p_insurance']?'checked':'').' />  Yes </label>
</div>
</div>



<div class="form-group"> 
<label class="control-label col-sm-2" for="p_make">Make/Name</label> 
<div class="col-sm-3"> <input id="p_make" name="p_make" type="text"   class="form-control" autocomplete="off" value="'.htmlentities(stripslashes($row_prod['p_make']), ENT_QUOTES).'" /> 
</div>   
<label class="control-label col-sm-2" for="p_brand">Brand</label> 
<div class="col-sm-3"> <input id="p_brand" name="p_brand" type="text"   class="form-control" autocomplete="off" value="'.htmlentities(stripslashes($row_prod['p_brand']), ENT_QUOTES).'" /> 
</div> 
</div>

<div class="form-group"> 
<label class="control-label col-sm-2" for="p_model_no">Model No.</label> 
<div class="col-sm-3"> <input id="p_model_no" name="p_model_no" type="text"   class="form-control" autocomplete="off" value="'.htmlentities(stripslashes($row_prod['p_model_no']), ENT_QUOTES).'" /> 
</div>   
<label class="control-label col-sm-2" for="p_serial_no">Serial No.</label> 
<div class="col-sm-3"> <input id="p_serial_no" name="p_serial_no" type="text"   class="form-control" autocomplete="off" style="text-transform:uppercase" value="'.htmlentities(stripslashes($row_prod['p_serial_no']), ENT_QUOTES).'" /> 
</div> 
</div>

<div class="form-group"> 
<label class="control-label col-sm-2" for="p_quan">Quantity</label> 
<div class="col-sm-3"> 



<div class="input-group m-bot15 input-group-sm">
<div class="input-group-btn">
  <button tabindex="-1" class="btn btn-white" type="button">'.(stripslashes($row_prod['p_quan'])+0).'</button>
  <button tabindex="-1"   class="btn btn-white dropdown-toggle" type="button">
      +
  </button> 
</div>
<input id="p_quan" name="p_quan" type="text"   class="form-control" autocomplete="off"   /> 
<input id="a_quan" name="a_quan" type="hidden"  value="'.htmlentities(stripslashes($row_prod['p_quan']), ENT_QUOTES).'" /> 
</div>
                                          
</div>   
<label class="control-label col-sm-2" for="p_unit">Unit</label> 
<div class="col-sm-2"><select class="form-control" name="p_unit"  id="p_unit" >'; 
  $sql_select="SELECT * FROM `inventory_unit` WHERE  del=1 ORDER BY u_order ASC";
  $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
  while(($row_select=mysqli_fetch_array($result_select))!=false)
  {
  $c_id=$row_select['id'];
  $c_title=$row_select['title'];  
  if($row_prod['p_unit']==$c_id)
  $final_form_data1.='<option value="'.$c_id.'" selected>'.$c_title.'</option>'; 
  else
  $final_form_data1.='<option value="'.$c_id.'">'.$c_title.'</option>'; 
  }  
$final_form_data1.='</select>  
</div> 
</div>
 
<div class="form-group"> 
<label class="control-label col-sm-2" for="p_amount">Amount</label> 
<div class="col-sm-3"> <input id="p_amount" name="p_amount" type="text"   class="form-control" autocomplete="off" value="'.htmlentities(stripslashes($row_prod['p_amount']), ENT_QUOTES).'" /> 
</div>   
<label class="control-label col-sm-2" for="p_cycle">Cycle</label> 
<div class="col-sm-3"> <input id="p_cycle" name="p_cycle" type="text"   class="form-control" autocomplete="off" value="'.htmlentities(stripslashes($row_prod['p_cycle']), ENT_QUOTES).'" /> 
</div> 
</div>


<div class="form-group ">
<label for="elm2" class="control-label col-sm-2">Description</label>
<div class="col-sm-8">
<textarea name="p_description" class="form-control" >'.htmlentities(stripslashes($row_prod['p_description']), ENT_QUOTES).'</textarea>
</div>
</div> 

<div class="form-group">   
<div class="col-sm-10"> 
<table class="table table-bordered"  id="t_add_on">
<tr>
<th width="10%">#</th>
<th width="80%">Add On</th>
<th width="10%">M</th> 
</tr>';

$addon_counter=0;
if($ref_product_id)
{
  $sql_att='SELECT * FROM  inventory_addon_tb WHERE del=1 AND p_id="'.$ref_product_id.'" ORDER BY id ASC';
  $result_att=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_att);
  while(($row_att=mysqli_fetch_array($result_att))!=false)
  {
    $a_id=$row_att['id'];
    $a_p_add_on=$row_att['p_add_on'];
    $a_p_maintain=$row_att['p_maintain'];
    $a_p_image=$row_att['p_image'];

    $final_form_data1.='<tr>
    <td>'.($addon_counter+1).'
    <input type="hidden" name="p_add_id[]" value="'.$a_id.'"/>
    </td>
    <td><input type="text" name="p_add_on[]"   class="form-control"  autocomplete="off" value="'.htmlentities(stripslashes($a_p_add_on), ENT_QUOTES).'"/></td>
    <td><input type="checkbox" name="p_addon_m['.$addon_counter.']" value="1" '.($a_p_maintain==1?'checked':'').'/></td> 
    </tr>';

    $addon_counter++;

  }
}

if($addon_counter==0){
$final_form_data1.='<tr>
<td>1</td>
<td><input type="text" name="p_add_on[]"   class="form-control"  autocomplete="off"/></td>
<td><input type="checkbox" name="p_addon_m[0]"   value="1"/></td> 
</tr>';
}


$final_form_data1.='</table> 
<table >
<tr>
<td colspan="6" align="right">
<input name="button" id="button_add1" type="button" class="btn btn-info fbutton_add" onClick="call_add_rows()" value="+" />
</td>
<td >&nbsp;

</td>
</tr>
</table>   
</div>  
</div> 

<div class="form-group"> 
<label class="control-label col-sm-2" for="p_reg_mobile">Reg. Mobile (, separated)</label> 
<div class="col-sm-3"> <input id="p_reg_mobile" name="p_reg_mobile" type="text"   class="form-control" autocomplete="off" value="'.htmlentities(stripslashes($row_prod['p_reg_mobile']), ENT_QUOTES).'" /> 
</div>   
<label class="control-label col-sm-2" for="p_reg_email">Email (, separated)</label> 
<div class="col-sm-3"> <input id="p_reg_email" name="p_reg_email" type="text"   class="form-control" autocomplete="off" value="'.htmlentities(stripslashes($row_prod['p_reg_email']), ENT_QUOTES).'" /> 
</div> 
</div> 

<div class="form-group"> 
<label class="control-label col-sm-2" for="p_cust_mobile">Cust. Care (, separated)</label> 
<div class="col-sm-3"> <input id="p_cust_mobile" name="p_cust_mobile" type="text"   class="form-control" autocomplete="off" value="'.htmlentities(stripslashes($row_prod['p_cust_mobile']), ENT_QUOTES).'" /> 
</div>   
<label class="control-label col-sm-2" for="p_cust_email">Email (, separated)</label> 
<div class="col-sm-3"> <input id="p_cust_email" name="p_cust_email" type="text"   class="form-control" autocomplete="off" value="'.htmlentities(stripslashes($row_prod['p_cust_email']), ENT_QUOTES).'" /> 
</div> 
</div>  

<div class="form-group"> 
<label class="control-label col-sm-2" for="p_cust_id">Cust. ID</label> 
<div class="col-sm-3"> <input id="p_cust_id" name="p_cust_id" type="text"   class="form-control" autocomplete="off" value="'.htmlentities(stripslashes($row_prod['p_cust_id']), ENT_QUOTES).'" /> 
</div> 

<label class="control-label col-sm-2" for="p_cust_id">Ref. Link</label> 
<div class="col-sm-3"> <input id="p_ref_link" name="p_ref_link" type="text"  placeholder="http://" class="form-control" autocomplete="off" value="'.htmlentities(stripslashes($row_prod['p_ref_link']), ENT_QUOTES).'" /> 
</div> 
</div> 

<div class="form-group"> 
<label class="control-label col-sm-2" for="p_username">Login Username</label> 
<div class="col-sm-3"> <input id="p_username" name="p_username" type="text"   class="form-control" autocomplete="off" value="'.htmlentities(stripslashes($row_prod['p_username']), ENT_QUOTES).'" /> 
</div>   
<label class="control-label col-sm-2" for="p_password">Password</label> 
<div class="col-sm-3"> <input id="p_password" name="p_password" type="text"   class="form-control" autocomplete="off" value="'.htmlentities(stripslashes($row_prod['p_password']), ENT_QUOTES).'" /> 
</div> 
</div>

 
';

$w1=$w2=$w3='';
$wt1=$wt2=$wt3='';
$hd_txt='';
if($row_prod['p_wg_type']=='guarantee')
{
  $w3='checked';
}
else if($row_prod['p_wg_type']=='warranty')
{
  $w2='checked';
}
else
{
  $w1='checked'; 
  $hd_txt='style="display:none"';
  $row_prod['p_warranty']='';
  $row_prod['p_warranty_dt']='';
}

if($row_prod['p_wg_mvo']=='others') 
  $wt3='checked'; 
else if($row_prod['p_wg_mvo']=='vendor') 
  $wt2='checked'; 
else 
  $wt1='checked';  
  
$final_form_data1.='<div class="form-group"> 
<label class="control-label col-sm-2" >Warranty/Guarantee </label> 
<div class="col-sm-8"> 
<label> <input name="p_wg_type" type="radio" value="none" '.$w1.' onclick="callWGType(\'none\')" >  None </label>
<label> <input name="p_wg_type" type="radio" value="warranty" '.$w2.'   onclick="callWGType(\'warranty\')" >  Warranty </label>
<label> <input name="p_wg_type" type="radio" value="guarantee" '.$w3.'   onclick="callWGType(\'guarantee\')">  Guarantee </label>
</div>  
</div>
<div class="form-group" '.$hd_txt.' id="WGType"> 
<label class="control-label col-sm-2" >WG Type </label> 
<div class="col-sm-8"> 
<label> <input name="p_wg_mvo" type="radio" value="manufacturer"  '.$wt1.' >  Manufacturer </label>
<label> <input name="p_wg_mvo" type="radio" value="vendor" '.$wt2.'  >  Vendor </label>
<label> <input name="p_wg_mvo" type="radio" value="others"  '.$wt3.' >  Others </label>
</div> 
</div>

<div class="form-group" '.$hd_txt.' id="WGType1"> 
<label class="control-label col-sm-2" for="p_warranty">W/G (in month) </label> 
<div class="col-sm-2"> <input id="p_warranty" name="p_warranty" type="text"   class="form-control" autocomplete="off" value="'.htmlentities(stripslashes($row_prod['p_warranty']), ENT_QUOTES).'" onkeyup="addMonths()"/>  
</div>   
<label class="control-label col-sm-2" for="p_warranty_dt">End Date</label> 
<div class="col-sm-2"> <input id="p_warranty_dt" name="p_warranty_dt" type="text" onfocus="this.blur()"  class="form-control a_date calendar" readonly  autocomplete="off" value="'.(($row_prod['p_warranty_dt'] && $row_prod['p_warranty_dt']!='0000-00-00')?date('d-m-Y',strtotime($row_prod['p_warranty_dt'])):'').'" /> 
</div> 
</div>';


if($final_form_data1)
{
  $formCount++;
  $final_form_title[$formCount]='Product';
  $final_form_array[$formCount]=$final_form_data1;
}
 
 
 /////////////////////////////Image Upload//////////////////////////////

$final_form_data1='';
$final_form_data1.='<div class="form-group">

<label class="control-label col-sm-2" for="files">Images</label>
<div class="col-sm-2">    
<label class="form-control btn btn-primary btn-file">
<input  id="files"  type="file"  name="attachment[]" multiple  />
</label>
</div> 
<div class="col-sm-4">  
<span class="help-block">Support: jpg, png, gif, mp3, mp4, m4a  Size: less than 10mb</span>

</div>
</div> 

<div class="form-group">
<div class="col-sm-8  "> 
<span id="loading_span"> </span>
<table width="700" border="0" cellspacing="0" cellpadding="5" class="table table-bordered"  id="answer_sheet_list">
<tr bgcolor="#F4F4F4">
<td width="20%" height="35" nowrap> <strong>Order</strong> </td>
<td width="70%" nowrap> <strong>Title & File</strong> </td> 
<td width="10%"  nowrap> <strong> </strong> </td> 
</tr>
';

$addon_counter=0;
if($ref_product_id)
{
  $sql_att='SELECT * FROM  inventory_attach WHERE del=1 AND p_id="'.$ref_product_id.'" ORDER BY a_order ASC';
  $result_att=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_att);
  while(($row_att=mysqli_fetch_array($result_att))!=false)
  {
    $a_id=$row_att['id'];
    $a_title=$row_att['title'];
    $a_attachment=$row_att['attachment'];
    $a_a_order=$row_att['a_order'];

   


    $final_form_data1.='<tr>
    <td><input type="text" name="an_order[]"   class="form-control"  autocomplete="off" value="'.$a_a_order.'"/>
    <input type="hidden" name="p_att_id[]" value="'.$a_id.'"/>
    <input type="hidden" name="file_name[]" value="'.$a_attachment.'"/>
    </td>
    <td><input type="text" name="an_title[]"   class="form-control"  autocomplete="off" value="'.htmlentities(stripslashes($a_title), ENT_QUOTES).'"/>
    <a href="'.ADMIN_PATH.'/redirect.php?url='.urlencode(ADMIN_PATH.'/files/inventory/'.$a_attachment).'" target="_blank">'.$a_attachment.'</a></td>
    <td><input type="button" class="btn btn-sm btn-danger" name="del[]" value="Del" onclick="removeRow(\''.$a_attachment.'\')" /></td> 
    </tr>';

    $addon_counter++; 
  }
}

  
   
$final_form_data1.='
</table>
</div>

</div>';

if($final_form_data1)
{
  $formCount++;
  $final_form_title[$formCount]='Image';
  $final_form_array[$formCount]=$final_form_data1;
}






 ////////////////////////////////Credential////////////////////
 $final_form_data1='';

if($row_prod['p_category'] && strtolower($_SESSION['empusername_login'])=='igrapix'){
    $sql_cred="SELECT * FROM  inventory_cmaster WHERE  del=1 AND c_id='".$row_prod['p_category']."' ORDER BY c_order ASC";
    $result_cred=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cred); 
    while(($row_cred=mysqli_fetch_array($result_cred))!=false)
    { 
        $r_c_name=$row_cred['title']; 
        $r_c_type=$row_cred['c_type'];
        $r_c_id=$row_cred['id'];
        if($r_c_type!='password')
        $r_c_type='text';

      


        $sql_fld=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  inventory_credential WHERE  del=1 AND p_id='$ref_product_id' AND f_id='$r_c_id' AND c_id='".$row_prod['p_category']."' "));
        $field_data=$sql_fld['f_data'];
        if($field_data!='')
          $field_data=trim(decryptInventory($field_data));

        


  
        $final_form_data1.='<div class="form-group"> 
        <label class="control-label col-sm-2" >'.$r_c_name.'</label> 
        <div class="col-sm-3"> 
        <input type="hidden" name="cf_id[]" value="'.$r_c_id.'"/>
        <input type="hidden" name="cf_rid[]" value="'.$sql_fld['id'].'"/>  
        <input id="cf_name[]" name="cf_name[]" type="'.$r_c_type.'"   class="form-control" autocomplete="off" value="'.htmlentities(stripslashes($field_data), ENT_QUOTES).'" /> 
        </div> 
        </div> ';

    }


}

if($final_form_data1)
{
  $formCount++;
  $final_form_title[$formCount]='Credential';
  $final_form_array[$formCount]=$final_form_data1;
}

///////////////////////////Subscription/////////////////////////////////
$final_form_data1='';
if($row_prod['p_subscribe']==1)
{

$final_form_data1='<div class="form-group">   
<div class="col-sm-10"> 
<table class="table table-bordered"  id="t_subscription">
<tr> 
<th width="10%">#</th>
<th width="15%">Sub.From</th> 
<th width="15%">Amount</th>
<th width="15%">Currency</th>
<th width="15%"># Preiod</th>
<th width="15%">Period Type</th>
<th width="15%"></th> 
</tr>';
$period_type_array=array('year'=>'Year', 'month'=>'Month', 'day'=>'Day');
$currency_type_array=array('inr'=>'INR', 'usd'=>'USD', 'kwd'=>'KWD');
$sub_counter=0;
if($ref_product_id)
{
  $sql_att='SELECT * FROM  inventory_sub_master WHERE del=1 AND p_id="'.$ref_product_id.'" ORDER BY sub_from ASC';
  $result_att=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_att);
  while(($row_att=mysqli_fetch_array($result_att))!=false)
  {
    $ps_id=$row_att['id'];
    $ps_sub_from=$row_att['sub_from'];
    $ps_b_date=$row_att['b_date'];
    $ps_t_amount=$row_att['t_amount'];
    $ps_b_interval=$row_att['b_interval'];
    $ps_b_interval_type=$row_att['b_interval_type'];
    $ps_status=$row_att['s_status'];
    $ps_b_currency=$row_att['b_currency'];

    $prd_final_str='';
    foreach($period_type_array as $d_str => $d_label){
      if($d_str==$ps_b_interval_type)
      $prd_final_str.='<option value="'.$d_str.'" selected>'.$d_label.'</option>';
      else
      $prd_final_str.='<option value="'.$d_str.'">'.$d_label.'</option>';
    }
    if($ps_sub_from && $ps_sub_from!='0000-00-00')
      $ps_sub_from=date('d-m-Y',strtotime($ps_sub_from));
    else
      $ps_sub_from='';

    if($ps_b_date && $ps_b_date!='0000-00-00')
      $ps_b_date=date('d-m-Y',strtotime($ps_b_date));
    else
      $ps_b_date='';

    $currency_final_str='';
    foreach($currency_type_array as $d_str => $d_label){
      if($d_str==$ps_b_currency)
      $currency_final_str.='<option value="'.$d_str.'" selected>'.$d_label.'</option>';
      else
      $currency_final_str.='<option value="'.$d_str.'">'.$d_label.'</option>';
    }


    $final_form_data1.='<tr> 
    <td>'.($sub_counter+1).'</td> 
    <td><input type="hidden" name="p_sub_id[]" value="'.$ps_id.'"/>
    '.($ps_status==1?$ps_sub_from:'').'
    <input name="ps_sub_from[]" '.($ps_status==1?'type="hidden"':'type="text" class="form-control subdate"').'  autocomplete="off" value="'.$ps_sub_from.'"/></td>  
    <td><input type="text" name="ps_t_amount[]" class="form-control"  autocomplete="off" value="'.$ps_t_amount.'"/></td>
    <td><select name="ps_b_currency[]" class="form-control">'.$currency_final_str.'</select></td> 
    <td><input type="text" name="ps_interval[]" class="form-control"  autocomplete="off" value="'.$ps_b_interval.'"/></td>
    <td><select name="ps_interval_type[]" class="form-control">'.$prd_final_str.'</select></td> 
    <td>
    <input type="hidden" name="p_sdel_opt[]" value="i_'.$ps_id.'"/><buttom type="button" class="btn btn-sm btn-danger" name="sub_del[]" value="'.$ps_id.'" onclick="removeSubRow(\'i_'.$ps_id.'\')">del</button></td> 

    </tr>'; 
    $sub_counter++; 
  }
}

if($sub_counter==0){

    $prd_final_str='';
    foreach($period_type_array as $d_str => $d_label){ 
      $prd_final_str.='<option value="'.$d_str.'">'.$d_label.'</option>';
    } 
    $currency_final_str='';
    foreach($currency_type_array as $d_str => $d_label){ 
      $currency_final_str.='<option value="'.$d_str.'">'.$d_label.'</option>';
    }


    $final_form_data1.='<tr> 
    <td>1</td> 
    <td><input type="text" name="ps_sub_from[]" class="form-control subdate"  autocomplete="off" /></td>  
    <td><input type="text" name="ps_t_amount[]" class="form-control"  autocomplete="off" /></td>
    <td><select name="ps_b_currency[]" class="form-control">'.$currency_final_str.'</select></td> 
    <td><input type="text" name="ps_interval[]" class="form-control"  autocomplete="off" /></td>
    <td><select name="ps_interval_type[]" class="form-control">'.$prd_final_str.'</select></td> 
    <td></td> 
    </tr>';
}


$final_form_data1.='</table> 
<table width="100%">
<tr>
<td   align="right" >
<input name="button" id="button_add1" type="button" class="btn btn-info fbutton_add" onClick="callAddSubrow()" value="+" />
</td>
<td >&nbsp;

</td>
</tr>
</table>   
</div>  
</div> ';

 
  if($final_form_data1)
  {
    $formCount++;
    $final_form_title[$formCount]='Subscription';
    $final_form_array[$formCount]=$final_form_data1;
  }

}




$final_form_header='<div class="form-group "> 
      <ul id="progressbar" class="nav nav-justified ">';
$final_form_body='<div class="tab-content tasi-tab">';

for($t=0;$t<$formCount;$t++)
{
  $fcount=$t+1;

  $final_form_header.='<li class="'.$tactive_ref[$t].'" id="pnav_'.$t.'" onclick="setProNav('.($fcount).')">
               <a href="#tabnav_'.$fcount.'" data-toggle="tab">'.$final_form_title[$fcount].'</a>  
          </li> '; 
  $final_form_body.='<div class="tab-pane'.$active_ref[$t].'" id="tabnav_'.$fcount.'"> 
  '.$final_form_array[$fcount].'
<div class="form-group">
<div class="col-sm-offset-2 col-sm-10">';
if($fcount>1)
  $final_form_body.='<a class="btn btn-primary" type="button"  href="#tabnav_'.($fcount-1).'" data-toggle="tab" onclick="setProNav('.($fcount-1).')" >Previous</a> ';
  $final_form_body.='<button class="btn btn-danger" name="SubmitProduct" type="submit" value="Save'.($fcount).'">Save</button> ';
  if($fcount<$formCount)
    $final_form_body.=' 
<a class="btn btn-primary" type="button"  href="#tabnav_'.($fcount+1).'" data-toggle="tab" onclick="setProNav('.($fcount+1).')" >Next</a>';
  $final_form_body.='
</div>
</div>
</div>';
}

$final_form_header.='  
      </ul>
  </div> ';

 

 $final_form_body.=' 
<input type="hidden" name="in_form_reset" value="'.date('His').rand(0000,1111).'" />

</div>';

$final_form_data=$final_form_header.$final_form_body;

return $final_form_data;

} 

function decryptInventory($encoded_64){
    $decoded_64=base64_decode($encoded_64);
    $key = "igpayrollkey17";// same as you used to encrypt
    $td = mcrypt_module_open('cast-256', '', 'ecb', '');
    $iv = mcrypt_create_iv (mcrypt_enc_get_iv_size($td), MCRYPT_RAND);
    mcrypt_generic_init($td, $key, $iv);
    $decrypted_data = mdecrypt_generic($td, $decoded_64);
    mcrypt_generic_deinit($td);
    mcrypt_module_close($td);
    return $decrypted_data;
}

?>