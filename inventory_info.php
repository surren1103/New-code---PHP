<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include_once('widget.php');

function getProductInfo($r_id,  $r_type)
{
    $final_product_details='';
   
    	$r_id=addslashes($r_id);
    	//$r_id=str_pad($r_id,4,"0",STR_PAD_LEFT);
       /* if(strstr($r_id,'https://ritchennai.org//purchase/info?id=')==true){
            $r_id=str_replace('https://ritchennai.org//purchase/info?id=','',$r_id);
            if($r_id)
            $sql_prod=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM `inventory_tb` WHERE  del=1 AND p_ref_no='$r_id' "));
        }
        else
        { 
            $sql_prod=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM `inventory_tb` WHERE  del=1 AND MD5(CONCAT('iG', TRIM(LEADING '0' FROM p_ref_no)))  "));
         }*/
        if($r_type=='id')
        {
           $sql_prod=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM `inventory_tb` WHERE  del=1 AND id='$r_id' ")); 
        }
        else{
           $sql_prod=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM `inventory_tb` WHERE  del=1 AND MD5(CONCAT('iG', p_ref_no))='$r_id' ")); 
        }
    	
        if($sql_prod['id'])
        {
            $bs_site_url=ADMIN_PATH;
            $brand_details='';
            $brand_details1='';
             if($sql_prod['p_make'])
            $brand_details.=stripslashes($sql_prod['p_make']);
             if($sql_prod['p_brand'])
            $brand_details.=' '.stripslashes($sql_prod['p_brand']);
             if($sql_prod['p_model_no'])
            $brand_details.=' '.stripslashes($sql_prod['p_model_no']);
            $p_product_name=$sql_prod['product_name'];
            $p_sub_name=$sql_prod['p_sub_name'];
            $sql_pro=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT title FROM inventory_master_product WHERE  del=1 AND id="'.$p_product_name.'"'));
            $sql_prod['product_name']=stripslashes($sql_pro[0]);

            $sql_pro=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT title FROM inventory_master_subproduct WHERE  del=1 AND id="'.$p_sub_name.'"'));
            $sql_prod['p_sub_name']=stripslashes($sql_pro[0]);

             
            $share_text=stripslashes($sql_prod['product_name'])
            .($sql_prod['p_sub_name']?" | ".stripslashes($sql_prod['p_sub_name']):'')
            .($sql_prod['p_make']?"_SPLIT_Make: ".stripslashes($sql_prod['p_make']):'')
            .($sql_prod['p_brand']?"_SPLIT_Brand: ".stripslashes($sql_prod['p_brand']):'')
            .($sql_prod['p_model_no']?"_SPLIT_Model: ".stripslashes($sql_prod['p_model_no']):'');
             
            $final_product_details='<section class="panel"> <div class="panel-body"> 
                                  <div class="task-thumb-details">
                                      <h1 style="line-height:25px;"><a href="#"><strong> '.stripslashes($sql_prod['p_ref_no'].'</strong>
                                      <br>'.$sql_prod['product_name']).($sql_prod['p_sub_name']?'<br>'.stripslashes($sql_prod['p_sub_name']):'').'</a></h1>
                                       
                                      <h4>'.$brand_details.'</h4> 
                                  </div></div>
                              <table class="table table-hover personal-task">
                                  <tbody>';
          
          if($sql_prod['p_date'] && $sql_prod['p_date']!='0000-00-00')
          {
              $share_text.="_SPLIT_Purchase Date: ".date('d-m-Y', strtotime($sql_prod['p_date']));
              
            $final_product_details.='<tr> <td width="10%" nowrap> Purchase Date </td> <td width="90%">'.date('d-m-Y', strtotime($sql_prod['p_date'])).'</td> <td> </td> </tr>';
          }
            
          
         
          if($sql_prod['p_serial_no']){
              $share_text.="_SPLIT_Serial No.: ".stripslashes($sql_prod['p_serial_no']);
            $final_product_details.='<tr> <td width="10%" nowrap> Serial No. </td> <td width="90%">'.stripslashes($sql_prod['p_serial_no']).'</td> <td> </td> </tr>';
          }
    
            $sql_att='SELECT * FROM  inventory_addon_tb WHERE del=1 AND p_id="'.$sql_prod['id'].'" ORDER BY id ASC';
            $result_att=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_att);
            $addon_counter=1;
            while(($row_att=mysqli_fetch_array($result_att))!=false)
            {
            	$addon_maintain=($row_att['p_maintain']==1?' (M:Yes)':'');
            	$share_text.="_SPLIT_Addon $addon_counter: ".stripslashes($row_att['p_add_on']).$addon_maintain.")";
            	$final_product_details.='<tr> 
            	<td width="10%" nowrap> Addon '.$addon_counter.' </td> 
            	<td width="90%">'.stripslashes($row_att['p_add_on']).$addon_maintain.'</td> <td> </td> </tr>'; 
            	$addon_counter++;
            }
             
            
          if($sql_prod['p_reg_mobile'])
          {
            $share_text.="_SPLIT_Reg. Mobile: ".stripslashes($sql_prod['p_reg_mobile']);
            $mob_list=explode(',',stripslashes($sql_prod['p_reg_mobile']));
            $mob_str='';
            foreach($mob_list as $mobno){
                $mobno=trim($mobno);
                if($mobno){
                   $mob_str.='<a href="tel:'.$mobno.'">'.$mobno.'</a>&nbsp;, '; 
                }
            } 
            
            $final_product_details.='<tr> <td width="10%" nowrap> Reg. Mobile</td> <td width="90%">'.substr($mob_str,0,-2).'</td> <td> </td> </tr>';
          }
    
          if($sql_prod['p_reg_email'])
          { 
            $share_text.="_SPLIT_Reg. Email: ".stripslashes(strtolower($sql_prod['p_reg_email'])); 
            $mob_list=explode(',',stripslashes(strtolower($sql_prod['p_reg_email'])));
            $mob_str='';
            foreach($mob_list as $mobno){
                $mobno=trim($mobno);
                if($mobno){
                   $mob_str.='<a href="mailto:'.$mobno.'">'.$mobno.'</a>&nbsp;, '; 
                }
            }
            $final_product_details.='<tr> <td width="10%" nowrap> Reg. Email</td> <td width="90%">'.substr($mob_str,0,-2).'</td> <td> </td> </tr>';
          }
    
            
          if($sql_prod['p_cust_mobile'])
          { 
            $share_text.="_SPLIT_Cust. Mobile: ".stripslashes($sql_prod['p_cust_mobile']); 
            $mob_list=explode(',',stripslashes($sql_prod['p_cust_mobile']));
            $mob_str='';
            foreach($mob_list as $mobno){
                $mobno=trim($mobno);
                if($mobno){
                   $mob_str.='<a href="tel:'.$mobno.'">'.$mobno.'</a>&nbsp;, '; 
                }
            }
            $final_product_details.='<tr> <td width="10%" nowrap> Cust. Mobile</td> <td width="90%">'.substr($mob_str,0,-2).'</td> <td> </td> </tr>';
          }
            
          if($sql_prod['p_cust_email'])
          { 
            $share_text.="_SPLIT_Cust. Email: ".stripslashes(strtolower($sql_prod['p_cust_email'])); 
            $mob_list=explode(',',stripslashes(strtolower($sql_prod['p_cust_email'])));
            $mob_str='';
            foreach($mob_list as $mobno){
                $mobno=trim($mobno);
                if($mobno){
                   $mob_str.='<a href="mailto:'.$mobno.'">'.$mobno.'</a>&nbsp;, '; 
                }
            }
            $final_product_details.='<tr> <td width="10%" nowrap> Cust. Email</td> <td width="90%">'.substr($mob_str,0,-2).'</td> <td> </td> </tr>';
          }
           
          if($sql_prod['p_ref_link']){
            $share_text.="_SPLIT_Ref. Link: ".stripslashes($sql_prod['p_ref_link']);
            $lnk_str=str_replace('/', '/ ',stripslashes($sql_prod['p_ref_link']));
            $lnk_str=str_replace('/ / ','//',$lnk_str);
            $final_product_details.='<tr> <td width="10%" nowrap> R.Link</td> <td width="90%"><a target="_blank" href="'.$bs_site_url.'/redirect.php?url='.urlencode(stripslashes($sql_prod['p_ref_link'])).'" >'.strtolower($lnk_str).'</a></td> <td> </td> </tr>';
          }
    
          if($sql_prod['p_cust_id']){
            $share_text.="_SPLIT_Cust. ID: ".stripslashes($sql_prod['p_cust_id']);
            $final_product_details.='<tr> <td width="10%" nowrap> Cust. ID</td> <td width="90%">'.stripslashes($sql_prod['p_cust_id']).'</td> <td> </td> </tr>';
          }
          
          if($sql_prod['p_amount']){
            $share_text.="_SPLIT_Price: ".stripslashes($sql_prod['p_amount']);
            $final_product_details.='<tr> <td width="10%" nowrap> Price</td> <td width="90%">&#x20B9; '.stripslashes($sql_prod['p_amount']).'</td> <td> </td> </tr>';
          }
            
          if($sql_prod['p_wg_type'])
          {
            
             
            $w_str='';
            if($sql_prod['p_wg_type']!='none'){
            if($sql_prod['p_wg_mvo']) 
            $w_str=' | '.$sql_prod['p_wg_mvo']; 
            if($sql_prod['p_warranty']) 
            $w_str.=' | '.$sql_prod['p_warranty'].' months'; 
            if($sql_prod['p_warranty_dt'] && $sql_prod['p_warranty_dt']!='0000-00-00')
            {
            if(strtotime($sql_prod['p_warranty_dt'])<strtotime(date('Y-m-d')))
            $w_str.='<span style="color:#FF0000;"> (expired)</span>';
            else
            $w_str.=' | '.date('d-m-Y', strtotime($sql_prod['p_warranty_dt']));
            }  
            }
            $share_text.="_SPLIT_W/G: ".stripslashes($sql_prod['p_wg_type']).strip_tags($w_str); 
            $final_product_details.='<tr> <td width="10%" nowrap> W/G </td> <td width="90%">'.stripslashes(ucwords($sql_prod['p_wg_type']).$w_str).'</td> <td> </td> </tr>';
            
            
           }
           
           
          if($sql_prod['p_description']){ 
              
             $final_product_details.='<tr> 
            <td colspan="2" align="left"><p>Description:</p> '.stripslashes(nl2br($sql_prod['p_description'])).'</td> <td> </td>
            </tr>';
          }
          
          
          if($share_text)
          {
          $final_product_details.='<tr >
                      <td height="30" colspan="3" style="text-align:left;"> 
                      <p><a href="share:'.$share_text.'" class="btn btn-sucess"><img src="img/share.png" width="20" /> Share </a> </p>
                      </td> 
                    </tr>';
          } 


          if($sql_prod['p_category'] && strtolower($_SESSION['empusername_login'])=='igrapix'){
          $sql_cred="SELECT * FROM  inventory_cmaster WHERE  del=1 AND c_id='".$sql_prod['p_category']."' ORDER BY c_order ASC";
          $result_cred=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cred); 
          $final_product_details1='';
          while(($row_cred=mysqli_fetch_array($result_cred))!=false)
          { 
              $r_c_name=$row_cred['title']; 
              $r_c_type=$row_cred['c_type'];
              $r_c_id=$row_cred['id'];
            
 
              $sql_fld=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  inventory_credential WHERE  del=1 AND p_id='".$sql_prod['id']."' AND f_id='$r_c_id' AND c_id='".$sql_prod['p_category']."' "));
              $field_data=$sql_fld['f_data'];
              if($field_data!='')
              {
                $field_data=trim(decryptCreInventory($field_data));

                $final_product_details1.='<tr> <td width="10%" nowrap> '.$r_c_name.'</td> <td width="90%">
                <button type="button" value="'.$field_data.'" title="'.$r_c_name.'" onclick="showbtnCredential(this.value,this.title)" class="btn btn-xs btn-info">Show</button></td> <td> </td> </tr>';
              }
 

          }
          if($final_product_details1)
          $final_product_details.='<tr> 
            <td colspan="2" align="left"><p><strong>Credential</strong></p></td> <td> </td>
            </tr>'.$final_product_details1; 
         }

          
            
            $sql_att='SELECT * FROM  inventory_attach WHERE del=1 AND p_id="'.$sql_prod['id'].'" ORDER BY a_order ASC';
            $result_att=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_att);
            $attach_counter=0;
            while(($row_att=mysqli_fetch_array($result_att))!=false)
            {
                $aid=$row_att['id'];
                $atitle=$row_att['title'];
                $afile=trim($row_att['attachment']);
                $aorder=$row_att['a_order'];
                
                $ufilename_list=explode('.',$afile);
                $file_ext=$ufilename_list[(sizeof($ufilename_list)-1)];
                
                $share_text='<a href="share:'.$bs_site_url.'/files/inventory/'.$afile.'"><img src="img/share.png" width="30" /></a> ';
                
                if($file_ext=='mp4') 
                {
                    $final_product_details.='<tr >
                      <td height="30" colspan="3" style="text-align:left;"> 
                      <video width="100%" height="200" controls id="player_'.$attach_counter.'"  ><source src="'.$bs_site_url.'/files/inventory/'.$afile.'" type="video/mp4"></video>
                      <p>'.$share_text.$atitle.'</p>
                      </td> 
                    </tr>'; 
                    $attach_counter++;
                }
                else if($file_ext=='mp3') 
                {
                    $final_product_details.='<tr >
                      <td height="30" colspan="3" style="text-align:left;">   
                      <audio width="100%" height="40" controls id="player_'.$attach_counter.'"><source src="'.$bs_site_url.'/files/inventory/'.$afile.'" type="audio/mpeg"></audio> 
                      <p>'.$share_text.$atitle.'</p>
                      </td> 
                    </tr>'; 
                    $attach_counter++;
                }
                else if($file_ext=='m4a') 
                {
                    $final_product_details.='<tr >
                      <td height="30" colspan="3" style="text-align:left;">   
                      <audio width="100%" height="40" controls id="player_'.$attach_counter.'"><source src="'.$bs_site_url.'/files/inventory/'.$afile.'" type="audio/mpeg"></audio> 
                      <p>'.$share_text.$atitle.'</p>
                      </td> 
                    </tr>'; 
                    $attach_counter++;
                }
                else if($file_ext=='gif') 
                {
                    $final_product_details.='<tr >
                      <td height="30" colspan="3" style="text-align:left;">   
                      <audio width="100%" height="40" controls id="player_'.$attach_counter.'"><source src="'.$bs_site_url.'/files/inventory/'.$afile.'" type="audio/mpeg"></audio> 
                      <p>'.$share_text.$atitle.'</p>
                      </td> 
                    </tr>'; 
                    $attach_counter++;
                }
                else{
                   $final_product_details.='<tr >
                      <td height="30" colspan="3" style="text-align:left;">   
                      <img  src="'.$bs_site_url.'/files/inventory/'.$afile.'" width="100%" />
                      <p>'.$share_text.$atitle.'</p>
                      </td> 
                    </tr>'; 
                } 
            }                    
            $final_product_details.='</tbody>
                              </table>
                              <input type="hidden" id="total_player" value="'.$attach_counter.'" />  
              </section>'; 
        }
        else
        {
            $final_product_details='<section class="panel"> <div class="panel-body"> 
                                  <div class="task-thumb-details">
                                      <h1><a href="#">No Data Found...</a></h1> 
                                  </div>
                              </div>
              </section>';
        }
        if($final_product_details1){

          $final_product_details.='<div class="modal fade" id="credModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
               <div class="modal-dialog" >
                   <div class="modal-content">
                       <div class="modal-header">
                           <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                           <h4 class="modal-title">Credential</h4>
                       </div>
                       <div class="modal-body">
                           <div class="form-group"><div class="col-sm-12"><table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
                            <tr><td width="40%" id="cred_title_id"></td><td width="60%" id="cred_data_id"></td></tr>
                           </table>
                           </div>
                       </div> 
                   </div>
               </div>
            </div>
            <script>
            function showbtnCredential(c_val, c_title){
             $("#cred_title_id").html(c_title);
             $("#cred_data_id").html(c_val);
             $("#credModal").modal("show"); 
            }
            </script>';
        }

  
    return $final_product_details;
}

function decryptCreInventory($encoded_64){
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

function productSubscription($ref_product_id,$a_user_dt,$a_user_ip,$a_username)
{

  $sql_att='SELECT * FROM  inventory_sub_master WHERE del=1 AND p_id="'.$ref_product_id.'" ORDER BY sub_from ASC';
  $result_att=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_att);
  $subscribe_details=array();
  $counter=0;
  while(($row_att=mysqli_fetch_array($result_att))!=false)
  {
    $ps_id=$row_att['id'];
    $ps_sub_from=$row_att['sub_from'];  
    $ps_b_interval=$row_att['b_interval'];
    $ps_b_interval_type=$row_att['b_interval_type'];
    $ps_t_amount=$row_att['t_amount'];
    $ps_b_currency=$row_att['b_currency'];
    $subscribe_details[$counter]['id']=$ps_id;
    $subscribe_details[$counter]['from']=strtotime($ps_sub_from);
    $subscribe_details[$counter]['period']=stripslashes(($ps_b_interval?$ps_b_interval:1));
    $subscribe_details[$counter]['type']=stripslashes($ps_b_interval_type);
    $subscribe_details[$counter]['amt']=stripslashes($ps_t_amount);
    $subscribe_details[$counter]['currency']=stripslashes($ps_b_currency);
    $counter++;
  }
  for($i=0;$i<$counter;$i++)
  {
    $sub_id=$subscribe_details[$i]['id'];
    $sub_from=$subscribe_details[$i]['from'];
    $sub_period=$subscribe_details[$i]['period']; 
    $sub_type=$subscribe_details[$i]['type']; 
    $sub_amount=$subscribe_details[$i]['amt']; 
    $sub_currency=$subscribe_details[$i]['currency']; 

    $sub_to_id=$subscribe_details[($i+1)]['id'];
    $sub_to=$subscribe_details[($i+1)]['from'];

    $f_sub_from=$sub_from;
    $f_sub_to='';
    if($sub_to_id && $sub_to)
    { 
      $f_sub_to=$sub_to;
    }
    else
    {
      $tmp_fdt=date('Y-m-d',$f_sub_from);
      $tmp_cdt=date('Y-m-d');
      $tmp_multi=5;
      $comp_flag=0;
      do
      { 
        $tmp_prd=$sub_period*$tmp_multi; 
        $tmp_check_month=strtotime(date('Y-m-d',strtotime($tmp_cdt.' +'.($sub_period*2).' '.$sub_type)));
        $f_sub_to=strtotime(date('Y-m-d',strtotime($tmp_fdt.' +'.$tmp_prd.' '.$sub_type)));
        if($f_sub_to>$tmp_check_month) 
          $comp_flag=1; 
        else
          $tmp_multi+=5;

      }while($comp_flag==0);
      
    }
      
      mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE inventory_subscribe SET
      del= "0",
      updated_dt= "'.$a_user_dt.'",
      updated_ip= "'.$a_user_ip.'",
      updated_by= "'.$a_username.'"
      where p_id = "'.$ref_product_id.'" AND sub_id="'.$sub_id.'" AND del=1');

      $sub_cur_date=date('Y-m-d',$f_sub_from);
      for($m=$f_sub_from;$m<$f_sub_to;$m=strtotime(date('Y-m-d',strtotime($sub_cur_date.' +'.$sub_period.' '.$sub_type))))
      {
        $sub_cur_date=date('Y-m-d',$m);

        $sql_att=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM  inventory_subscribe WHERE del=0 AND p_id="'.$ref_product_id.'" AND sub_id="'.$sub_id.'"  AND d_date="'.$sub_cur_date.'"  ORDER BY id ASC'));
        $srow_id=$sql_att['id'];
        if($srow_id=='')
        {
          $sql_att=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM  inventory_subscribe WHERE del=0 AND p_id="'.$ref_product_id.'" AND sub_id="'.$sub_id.'"  ORDER BY id ASC'));
          $srow_id=$sql_att['id'];
        }  

        if($srow_id && is_numeric($srow_id))
        { 

          mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE inventory_subscribe SET 
            d_date= "'.$sub_cur_date.'", 
            d_amount= "'.$sub_amount.'",  
            p_currency= "'.$sub_currency.'",  
            del= "1",
            updated_by= "'.$a_username.'",
            updated_ip= "'.$a_user_ip.'",
            updated_dt = "'.$a_user_dt.'"
            where id ="'.$srow_id.'"');
        }
        else
        {
            mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO inventory_subscribe(p_id, sub_id, d_date, d_amount, p_currency, created_dt, created_ip, created_by, updated_dt) VALUES ( '$ref_product_id', '$sub_id', '$sub_cur_date', '$sub_amount', '$sub_currency', '$a_user_dt', '$a_user_ip', '$a_username', '$a_user_dt') ");
        }
 
      }
     
  }

}

                          
