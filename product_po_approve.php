<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs
$view_rid_ref='';
if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
  if($_POST['update']=='Confirm')
  {
  $att_status=$_POST['att_status'];
  $l_comments=$_POST['l_comments'];
  $rid=$_POST['rid'];
  $f_pro_amount=$_POST['f_pro_amount'];
  $f_transport_amount=$_POST['f_transport_amount'];
  $f_approved_amount=$_POST['f_approved_amount'];
  $f_remain_amount=$_POST['f_remain_amount'];

  $view_rid_ref=$rid;
  $att_status=addslashes($att_status);
  $l_comments=addslashes($l_comments);

  $f_pro_amount=addslashes($f_pro_amount);
  $f_transport_amount=addslashes($f_transport_amount);
  $f_approved_amount=addslashes($f_approved_amount);
  $f_remain_amount=addslashes($f_remain_amount);

  $rid=addslashes($rid); 
  if($rid && is_numeric($rid)){ 
  $sql_query='UPDATE inventory_po  SET
    pro_amount= "'.$f_pro_amount.'",
    mes_amount= "'.$f_transport_amount.'",
    bal_amount= "'.$f_remain_amount.'", 
    comments= "'.$l_comments.'",
    status= "'.$att_status.'",
    updated_dt= "'.$a_user_dt.'",
    updated_ip= "'.$a_user_ip.'",
    updated_by= "'.$a_username.'"
    where id = "'.$rid.'"';
    // app_amount= "'.$f_approved_amount.'",

  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  if($result)
  {  
  $i_p_category=$_POST['p_category'];
  $i_product_name=$_POST['product_name'];
  $i_p_sub_name=$_POST['p_sub_name'];
  $i_unit_quantity=$_POST['unit_quantity'];
  $i_unit_amount=$_POST['unit_amount'];
  $i_unit_total=$_POST['unit_total'];
  $i_unit_tax=$_POST['unit_tax'];
  $i_unit_gtotal=$_POST['unit_gtotal'];
  $i_p_id=$_POST['p_id'];
  $ip_stid=$_POST['stid'];
  $ip_purchase_date=$_POST['purchase_date'];
  $ip_p_aunit=$_POST['p_aunit'];
  $ip_m_inventory=$_POST['m_inventory'];

  for($p=0;$p<sizeof($i_product_name);$p++)
  {
      $ip_p_sub_name=addslashes($i_p_sub_name[$p]);
      $ip_unit_quantity=addslashes($i_unit_quantity[$p]);
      $ip_unit_amount=addslashes($i_unit_amount[$p]);
      $ip_unit_total=addslashes($i_unit_total[$p]);
      $ip_unit_tax=addslashes($i_unit_tax[$p]);
      $ip_unit_gtotal=addslashes($i_unit_gtotal[$p]);
      $ip_id=addslashes($i_p_id[$p]);
      $ip_unit_app=addslashes($ip_p_aunit[$p]);
      $ip_minv=addslashes($ip_m_inventory[$p]);
      $ip_pdate='';
      if($ip_purchase_date[$p])
        $ip_pdate=date('Y-m-d',strtotime($ip_purchase_date[$p]));

      $move_option=0;

      if($ip_id && is_numeric($ip_id))
      {
        $sql_check=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM inventory_po_more WHERE del=1 AND m_inventory=0 AND id='$ip_id'"))+0;
        if($sql_check>0)
        {
        mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE inventory_po_more  SET 
        ap_id= "'.$ip_p_sub_name.'",  
        ap_unit= "'.$ip_unit_app.'",  
        p_date= "'.$ip_pdate.'",  
        a_quantity= "'.$ip_unit_quantity.'",
        a_unitprice= "'.$ip_unit_amount.'",
        a_amount= "'.$ip_unit_total.'",
        a_tax= "'.$ip_unit_tax.'",
        a_total_amount= "'.$ip_unit_gtotal.'",
        status= "'.$att_status.'",
        updated_dt= "'.$a_user_dt.'",
        updated_ip= "'.$a_user_ip.'",
        updated_by= "'.$a_username.'"
        where id = "'.$ip_id.'"');
 
        if($ip_minv==1 && $att_status==1) 
          movetoInventory($ip_id,$a_user_dt,$a_user_ip,$a_username); 
        }
      }
      else{
        $res=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO inventory_po_more(request_id, staff_id, p_id, p_unit, ap_id, ap_unit, p_date, a_quantity, a_unitprice, a_amount, a_tax, a_total_amount, status, created_dt, created_ip, created_by) 
        VALUES ('$rid', '$ip_stid', '$ip_p_sub_name', '$ip_unit_app', '$ip_p_sub_name', '$ip_unit_app', '$ip_pdate',  '$ip_unit_quantity',  '$ip_unit_amount',  '$ip_unit_total',  '$ip_unit_tax',  '$ip_unit_gtotal',  '$att_status', '$a_user_dt', '$a_user_ip', '$a_username')");

        if($ip_minv==1 && $att_status==1 && $res) {
          $sql_select_id="select id from inventory_po_more where request_id='$rid' AND p_id='$ip_p_sub_name' AND created_dt='$a_user_dt' AND created_by='$a_username' AND created_ip='$a_user_ip' AND del=1 ORDER BY id DESC";
          $result_select_id=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select_id);
          $row_select_id=mysqli_fetch_array($result_select_id);
          $ip_mid=$row_select_id['id']; 
          movetoInventory($ip_mid,$a_user_dt,$a_user_ip,$a_username); 
        }
      } 
  }
   
  $report='<div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref, 'Update', 'Successful', $rid.' - '.$att_status, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
  insert_log($log_object);
  }
  else
  {
  $report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Update', 'Unsuccessful', $rid.' - '.$att_status, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
  insert_log($log_object);
  }
  }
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

function movetoInventory($ip_mid,$a_user_dt,$a_user_ip,$a_username)
{
  $sql_pro=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM inventory_po_more WHERE del=1 AND m_inventory=0 AND id='$ip_mid'"));
  $f_id=$sql_pro['id'];
  if($f_id)
  {
  $f_request_id=$sql_pro['request_id'];
  $f_ap_id=$sql_pro['ap_id'];
  $f_ap_unit=$sql_pro['ap_unit'];
  $f_p_date=$sql_pro['p_date'];
  $f_a_quantity=$sql_pro['a_quantity'];
  $f_a_total_amount=$sql_pro['a_total_amount'];

 
 
  $sql_rpro=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id, B.id, C.id, A.p_code, B.p_code, C.c_code FROM inventory_master_subproduct AS A INNER JOIN inventory_master_product AS B ON A.p_id=B.id INNER JOIN inventory_category AS C ON A.c_id=C.id WHERE A.del=1  AND B.del=1  AND C.del=1  AND A.id='".$f_ap_id."' "));  
  $p_sub_name=$sql_rpro[0];
  $product_name=$sql_rpro[1];  
  $p_category=$sql_rpro[2]; 
  $pst_code=$sql_rpro[5].$sql_rpro[4].$sql_rpro[3];

  $row_select=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM `inventory_tb` WHERE  del=1 AND p_category='$p_category' AND product_name='$product_name' AND p_sub_name='$p_sub_name' ORDER BY p_code+0 DESC ")); 
  $p_code=$row_select['p_code'];
  $p_code++;
  $p_code=str_pad($p_code, 2,0,STR_PAD_LEFT);

  $sql_check=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM `inventory_tb` WHERE  del=1  AND p_category='$p_category' AND product_name='$product_name' AND p_sub_name='$p_sub_name' AND p_code='$p_code' ")); 
  if($sql_check==0 && $p_category && $product_name && $p_sub_name && $p_code) 
  { 
    $pst_code.=$p_code;
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO inventory_tb(p_ref_no, product_name, p_sub_name, p_category, p_code, p_date,  p_quan, p_unit,  p_amount, p_wg_type, p_reqid, created_dt, created_by, created_ip) VALUES ('$pst_code', '$product_name', '$p_sub_name', '$p_category', '$p_code', '$f_p_date', '$f_a_quantity', '$f_ap_unit', '$f_a_total_amount', 'none', '$f_request_id', '$a_user_dt', '$a_username', '$a_user_ip')  ");
 
    if($result)
    {
      mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE inventory_po_more  SET  
        m_inventory= "1",
        updated_dt= "'.$a_user_dt.'",
        updated_ip= "'.$a_user_ip.'",
        updated_by= "'.$a_username.'"
        where id = "'.$f_id.'"');
    }

  }

  }




}
 
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>
<style>.camt{text-align: right; }</style>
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



      <div class="col-sm-9"  id="purchase_enter">
        <?PHP
          $from_date_ref=$_REQUEST['from_date'];
          $to_date_ref=$_REQUEST['to_date'];
          $status_ref=$_REQUEST['a_status'];
          $staffid_ref=$_REQUEST['a_staff'];
          $default_view_id='';
          if($status_ref==="")
          {
            $status_ref='0';
          }
        ?>

          <div class="row"><div class="col-sm-12">
          <section class="panel" id="edit_container" style="display:none;">
          <div class="panel-body">
          <div class="form">
          <div class="form-group ">
              <div class="col-sm-6">Purchase Approval </div>
              <div class="col-sm-6" style="text-align:right;"><a onclick="callEditClose()" href="#" ><i class="icon-arrow-left"></i> Back</a></div>
         </div>
          <div   id="approve_content_data">

          </div>
          <div class="form-group "></div>
          <div class="form-group ">
          <div class="col-sm-offset-2 col-sm-2">
          <button class="btn btn-danger" type="submit" value="Confirm" name="update" >Confirm</button>
          </div>
           <div class="col-sm-8" style="text-align:right;"><a onclick="callEditClose()" href="#" ><i class="icon-arrow-left"></i> Back</a></div>
          </div>
          </div>
          </div>
          </section>

          <section class="panel"  id="view_container" >
          <header class="panel-heading">
            Filter
          </header>
          <div class="panel-body">
          <div class="form">

              <div class="form-group ">
              <label  class="control-label col-sm-1">
              Staff
              </label>
              <div class="col-sm-3">
                <input name="a_staff" type="text" class="form-control" id="a_staff"  value="<?PHP echo $staffid_ref ?>" placeholder="Staff ID" />
              </div>
            <label  class="control-label col-sm-1">
            Date
            </label>
            <div class="col-sm-2">
              <input name="from_date" type="text" class="form-control calendar" id="from_date"  value="<?PHP echo $from_date_ref ?>" placeholder="From Date" />
            </div>

            <div class="col-sm-2">
              <input name="to_date" type="text" class="form-control calendar" id="to_date"  value="<?PHP echo $to_date_ref ?>" placeholder="To Date"/>
            </div>
          </div>
          <div class="form-group ">
          <?PHP
           $c1=$c2=$c3='';
           if($status_ref=='2')
           $c3=' checked ';
           else if($status_ref=='1')
           $c2=' checked ';
           else
           $c1=' checked ';
          ?>
          <label  class="control-label col-sm-1">
          Status
          </label>
            <div class="col-sm-5">
              <label><input name="a_status" type="radio" id="a_status1" <?PHP echo $c1 ?>  value="0" /> Pending</label>
              <label><input name="a_status" type="radio" id="a_status2" <?PHP echo $c2 ?>  value="1" /> Approved</label>
              <label><input name="a_status" type="radio" id="a_status3" <?PHP echo $c3 ?>  value="2" /> Rejected</label>
           &nbsp; &nbsp; &nbsp; <input type="submit" name="Submit" value="Search"   class="btn btn-info"  />
                <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111); ?>" />
              </div>
            <?PHP

             $from_date=$from_date_ref;
             $to_date=$to_date_ref;
             $str_date_ref='';
            if($from_date!='')
            {
            $from_date=date('Y-m-d',strtotime($from_date));
            $str_date_ref="AND  date( A.request_date )>='$from_date' ";
            }
            if($to_date!='')
            {
            $to_date=date('Y-m-d',strtotime($to_date));
            $str_date_ref.="AND   date( A.request_date )<='$to_date' ";
            }
            if($staffid_ref)
            {
              $staffid_ref_list=explode(',',$staffid_ref);
              $staff_str='';
              foreach($staffid_ref_list as $stfid)
              {
                $stfid=trim($stfid);
                if($stfid)
                $staff_str.=' B.staff_id="'.$stfid.'" OR ';
              }
              if($staff_str)
              $str_date_ref.=' AND ('.substr($staff_str,0,-3).' )';
            }

             if( $status_ref>=0 )
             {
            ?>


               <div  class="col-sm-6">
               <ul class="pagination pagination-sm pull-right">
            <?PHP
             $sql_section_region="SELECT A.id FROM inventory_po AS A INNER JOIN staff_profile_tb AS B ON A.staff_id=B.id where A.del=1 AND B.del=1 AND A.app_amount!='' AND A.status='$status_ref' $str_date_ref ORDER BY A.created_dt ASC";
              $total_pages=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region));
              $limit=20;
              $start=0;
              $page=$_REQUEST['page'];
              $news_link_details='a_status='.$status_ref.'&from_date='.$from_date_ref.'&to_date='.$to_date_ref.'&a_staff='.$staffid_ref.'&';


              $pagenation_details=call_pagenation($total_pages,$url,$page,$news_link_details,$limit);
              if($pagenation_details[1])
              $start=$pagenation_details[1];

            if(($start+$limit)>$total_pages)
            $current_count=$total_pages;
            else
            $current_count=($start+$limit);
            if($total_pages>0)
            echo 'Showing '.($start+1).' to '.($current_count).' of '.$total_pages.' entries';
            else
            echo 'Showing 0 to 0 of 0 entries';
                            ?>
            </ul>
                        </div>
             </div>

             <div class="form-group ">
               <div class="col-sm-12">
            <div class="col-sm-12" id="form_details_panel">
               <?PHP


               $s_no=1;
               $sql_fee="SELECT A.id, A.request_id, A.staff_id, A.staff_img, A.request_date, A.po_purpose, A.po_amount, A.po_type, A.comments, A.status, B.staff_id, B.staff_name, B.staff_initial, B.staff_title, B.job_category, B.att_category FROM inventory_po AS A INNER JOIN staff_profile_tb AS B ON A.staff_id=B.id where A.del=1 AND B.del=1 AND A.app_amount!='' AND A.status='$status_ref' $str_date_ref ORDER BY A.created_dt DESC LIMIT  $start , $limit";
               $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
               if(mysqli_num_rows($result_fee)>0)
               {
                  include_once('staff_attendance.php');
               echo '
                   <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
                   <thead>
                   <tr bgcolor="#CCCCCC">
                   <th width="10%">R.ID</th>
                   <th width="25%">Staff</th>
                   <th width="25%">Product</th>
                   <th width="20%">Purpose & Date</th>
                   <th width="10%">Status</th>
                   <th width="10%"></th>
                   </tr></thead> ';
               $job_category_array=array();
               $counter=0;
               $status_name_array=array('Pending','Approved','Rejected');
               $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM staff_profile_tb WHERE del=1 ORDER BY staff_name ASC, staff_initial ASC");
               $staff_name_list_array=array();
               $staff_name_list_str='';
               while(($row_section=mysqli_fetch_array($result_sub))!=false)
               {
                    $s_id=$row_section['id'];
                    $staff_id=$row_section['staff_id'];
                    $staff_title=$row_section['staff_title'];
                    $staff_name=$row_section['staff_name'];
                    $staff_initial=$row_section['staff_initial'];

                    $staff_name=stripslashes(trim($staff_name.' '.$staff_initial));
                    $staff_name_list_str.='<option value="'.$s_id.'">'.$staff_name.' | '.$staff_id.'</option>';
                    $staff_name_list_array[$s_id]=$staff_name.' | '.$staff_id;
               }
 
               while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
               {
               $r_id=$row_fee[0];
               $request_id=$row_fee[1];
               $st_id=$row_fee[2];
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
               $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  B.name FROM staff_designation_tb AS A INNER JOIN  staff_desg_master AS B ON A.designation=B.id WHERE A.del=1 AND A.staff_id='$st_id'  AND A.from_date<='$created_dt2' AND (A.to_date>='$created_dt2' OR  A.to_date='0000-00-00') AND B.del=1 ORDER BY A.id ASC"));
               $job_designation=$row_cat[0];
               if($job_category_array[$job_category]=='' && $job_category)
               {
                 $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  edu_setup_tb WHERE category="Category"  AND id="'.$job_category.'" ORDER BY category_order ASC'));          
                 $job_category=$row_cat['category_name'];
                 $job_category_array[$job_category]=$job_category;
               }
               $job_category=$job_category_array[$job_category];  

               $number_of_days=0;
               $leave_date_string='';

               if($r_id)
               { 

               $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM inventory_po_more WHERE del=1 AND request_id='$r_id' ");
               $leave_date_string1='';
               $refc=0;
               while(($row_leave=mysqli_fetch_array($sql_leave))!=false)
               {
                 $ref_id=$row_leave['id'];
                 $req_p_id=$row_leave['p_id'];
                 $req_p_count=$row_leave['p_count'];
                 $req_ap_id=$row_leave['ap_id']; 
                 $r_m_att=strtolower($m_att); 

                 $sql_select=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id, A.title, A.p_code, B.p_code, C.c_code, B.title, C.title FROM inventory_master_subproduct AS A INNER JOIN inventory_master_product AS B ON A.p_id=B.id INNER JOIN inventory_category AS C ON A.c_id=C.id WHERE A.del=1  AND B.del=1  AND C.del=1  AND A.id='".$req_p_id."' "));  
                $st_title=$sql_select[1];  
                $st_code=$sql_select[4].$sql_select[3].$sql_select[2];  
                $pd_title=$sql_select[5];  
                $ct_title=$sql_select[6]; 
                $ct_title=stripslashes(substr(trim($ct_title),0,3));
                $pd_title=stripslashes(trim($pd_title));  
                $st_title=stripslashes(trim($st_title));
                $req_pro_details=$app_pro_details=$pd_title.' '.$st_title;

                if($req_p_id!=$req_ap_id)
                {
                  $sql_select=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id, A.title, A.p_code, B.p_code, C.c_code, B.title, C.title FROM inventory_master_subproduct AS A INNER JOIN inventory_master_product AS B ON A.p_id=B.id INNER JOIN inventory_category AS C ON A.c_id=C.id WHERE A.del=1  AND B.del=1  AND C.del=1  AND A.id='".$req_p_id."' "));  
                  $st_title=$sql_select[1];  
                  $st_code=$sql_select[4].$sql_select[3].$sql_select[2];  
                  $pd_title=$sql_select[5];  
                  $ct_title=$sql_select[6]; 
                  $ct_title=stripslashes(substr(trim($ct_title),0,3));
                  $pd_title=stripslashes(trim($pd_title));  
                  $st_title=stripslashes(trim($st_title));
                  $app_pro_details=$pd_title.' '.$st_title;

                  $leave_date_string.=$app_pro_details.' (<span style="text-decoration: line-through;">'.$req_pro_details.'</span>), ';
                }
                else
                $leave_date_string.=$app_pro_details.', ';

 
               }
                

              

             }
 
 


               echo  '
                <tr >
                <td height="35">PR'.$request_id.'</td>
                <td><strong>'.$staff_name.'</strong><br>
                '.$staff_id.' | '.$job_designation.'<br>'.$job_category.'</td>
                <td>'.substr($leave_date_string,0,-2).'</td>
                <td>P: '.$po_purpose.', M: '.$po_type.'<br>Rs.'.$po_amount.'<br>'.$created_dt1.'</td>
                <td>'.$status_name_array[$l_status].'</td>
                <td>'.($r_id?'<button type="button" class="btn btn-sm btn-danger padding_8" title="Trash"    onClick="callApprove(\''.$r_id.'\')"> Approve / Reject</button>':'').'</td>
                </tr>';

               



               $counter++;
               }
               echo '</table>';
             }
             else {
               echo "<p class='text-danger'> No data found...</p>";
             }


               ?>
            </div>
            </div>
          </div>
          <?PHP }
          else { ?>
          </div>
          <?PHP } ?>
            <div class="form-group ">
            <div class="col-sm-12">
            <div  class="text-center">
             <?PHP echo  $pagenation_details[0]; ?>
                       </div>
           </div>
</div>

          </div>
    </div>
          </section>
          </div></div>
        </div>


            <div class="col-sm-3" id="purchase_summary">

              <section class="panel">
              <header class="panel-heading">
              Report
              </header>
              <div class="panel-body">
              <div class="col-sm-12">
              <div class="form">


              <div class="form-group" id="sResult_pane">

                <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
                  <?PHP
                   $sql_report=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT status, count(status) FROM inventory_po WHERE del=1 AND status<4 GROUP BY status order by status ASC");
                   $status_array=array();
                   $total_req=0;
                   while(($row_report=mysqli_fetch_array($sql_report))!=false)
                   {
                     $status_id=$row_report[0];
                     $status_count=$row_report[1];
                     $status_array[$status_id]=$status_count;
                     $total_req+=$status_count;
                   }
                   echo '
                   <tr><td>Total</td><td>'.$total_req.'</td></tr>
                   <tr><td>Approved</td><td>'.($status_array[1]+0).'</td></tr>
                   <tr><td>Pending</td><td>'.($status_array[0]+0).'</td></tr>
                   <tr><td>Rejected</td><td>'.($status_array[2]+0).'</td></tr>
                   <tr><td>Cancelled</td><td>'.($status_array[3]+0).'</td></tr>';

                  ?>

              </table>
              </div>

              </div>
              </div>
              </div>
              </section>
            </div>
  </form>
  <?PHP 

   $sql_select="SELECT * FROM `inventory_category` WHERE  del=1 ORDER BY c_code+0 ASC";
      $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select); 
      $product_category_ref_str='';
      while(($row_select=mysqli_fetch_array($result_select))!=false)
      {
      $c_id=$row_select['id'];
      $c_title=$row_select['title']; 
      $c_code=$row_select['c_code']; 
      $c_title=stripslashes($c_title); 
      $product_category_ref_str.='<option value="'.$c_id.'">'.$c_code.' - '.$c_title.'</option>';
      } 
      
       $sql_select="SELECT * FROM `inventory_unit` WHERE  del=1 ORDER BY u_order ASC";
      $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
      $product_unit_ref_str='';
      while(($row_select=mysqli_fetch_array($result_select))!=false)
      {
      $c_id=$row_select['id'];
      $c_title=$row_select['title'];  
      $c_title=stripslashes($c_title);
      $product_unit_ref_str.='<option value="'.$c_id.'">'.$c_title.'</option>';
      } 

      echo '<textarea id="product_category_list" style="display:none;">'.$product_category_ref_str.'</textarea>
      <textarea id="product_unit_list" style="display:none;">'.$product_unit_ref_str.'</textarea>
 <textarea id="staff_name_list" style="display:none;">'.htmlentities($staff_name_list_str, ENT_QUOTES).'</textarea>'.$approve_content_data ?>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span> <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'] ?>
   <script>
   function callProductList(id)
   {
     var p_category=document.getElementsByName('p_category[]');
     var p_id=p_category[id].value;
     $("#procontainer_"+id).html('<select class="form-control" name="product_name[]"  ></select>');  
     $("#subprocontainer_"+id).html('<select class="form-control" name="p_sub_name[]"  ></select>');  
     if(p_id)
     {
        $.ajax({
          type:"GET",
          url:"product_po_approve_more.php?id="+p_id+"&c="+id+"&flag=2",
          cache:false,
          success:function(rsponse)
          {
            $("#procontainer_"+id).html(rsponse);  
          }
        });
     }
   }

   function callSubProductList(id)
   {
     var product_name=document.getElementsByName('product_name[]');
     var p_id=product_name[id].value;
     $("#subprocontainer_"+id).html('<select class="form-control" name="p_sub_name[]"  ></select>');  
     if(p_id)
     {
        $.ajax({
          type:"GET",
          url:"product_po_approve_more.php?id="+p_id+"&c="+id+"&flag=3",
          cache:false,
          success:function(rsponse)
          {
            $("#subprocontainer_"+id).html(rsponse); 
          }
        });
     }
   }

   function callProductValidate(id)
   {
      var product_name=document.getElementsByName('p_sub_name[]');
      var unit_tax=document.getElementsByName('unit_tax[]');
      var p_id=product_name[id].value;
      if(p_id)
     {
        $.ajax({
          type:"GET",
          url:"product_po_approve_more.php?id="+p_id+"&flag=4",
          cache:false,
          success:function(rsponse)
          {
            unit_tax[id].value=rsponse.trim(); 
          }
        });
     }
   }

   function calcualtePAmount(id)
   {
      var list_quantity=document.getElementsByName('unit_quantity[]');
      var list_amount=document.getElementsByName('unit_amount[]');
      var list_total=document.getElementsByName('unit_total[]');
      var list_tax=document.getElementsByName('unit_tax[]');
      var list_gtotal=document.getElementsByName('unit_gtotal[]');

      var unit_quantity=list_quantity[id].value;
      var unit_amount=list_amount[id].value;
      var unit_tax=list_tax[id].value;
      var unit_total=0, unit_gtotal=0;

      var f_f1=unit_quantity.split('.').join(''); 
      var f_f2=unit_amount.split('.').join('');  
      var f_f3=unit_tax.split('.').join('');  
      if(f_f1 && !isNaN(f_f1) && f_f2 && !isNaN(f_f2))
      {
        unit_total=parseFloat(unit_quantity)*parseFloat(unit_amount);
        unit_gtotal=unit_total;
        if(f_f3 && !isNaN(f_f3) && unit_tax>0)
        {
          unit_gtotal=parseFloat(unit_total)+((unit_total/100)*parseFloat(unit_tax));
        }  
        if(unit_total%1!=0)
        unit_total=unit_total.toFixed(2);
        if(unit_gtotal%1!=0) 
        unit_gtotal=unit_gtotal.toFixed(2);
      } 

      list_total[id].value=unit_total;
      list_gtotal[id].value=unit_gtotal;
      var pro_total=0;
      for(var i=0;i<list_gtotal.length;i++){
        var tmp_amt=list_gtotal[i].value;
        var tmp_amt1=tmp_amt.split('.').join(''); 
        if(tmp_amt1 && !isNaN(tmp_amt1)) 
         pro_total=pro_total+parseFloat(tmp_amt);
      } 

        if(pro_total%1!=0) 
        pro_total=pro_total.toFixed(2);
      document.getElementById("f_pro_amount").value=pro_total;
      calcualteAAmount();

 
   }
   function calcualteAAmount()
   {

    var f_approved_amount=document.getElementById("f_approved_amount").value;
    var f_transport_amount=document.getElementById("f_transport_amount").value;
    var f_pro_amount=document.getElementById("f_pro_amount").value;
    var f_remain_amount=0;

    var f_f1=f_pro_amount.split('.').join(''); 
    var f_f2=f_transport_amount.split('.').join(''); 
    var f_f3=f_approved_amount.split('.').join('');  
     if(f_f1 && !isNaN(f_f1))
      f_remain_amount=f_remain_amount+parseFloat(f_pro_amount);
     if(f_f2 && !isNaN(f_f2))
      f_remain_amount=f_remain_amount+parseFloat(f_transport_amount);

     if(f_f3 && !isNaN(f_f3))
      f_remain_amount=parseFloat(f_approved_amount)-f_remain_amount;

    if(f_remain_amount%1!=0) 
     f_remain_amount=f_remain_amount.toFixed(2);

      document.getElementById("f_remain_amount").value=f_remain_amount;
   }

   function task_addRow()
   {
        var tbl = document.getElementById('ex_myTaskTable');
    var lastRow = tbl.rows.length;
    var iteration = lastRow-1;
    var row = tbl.insertRow(lastRow);
    row.style.verticalAlign ='top';
    row.style.height ='30px';
  
    var i=iteration/2;

     var cellTwo = row.insertCell(0);
    cellTwo.innerHTML=(lastRow+1)/2;
    cellTwo.rowSpan=2;
     var cellTwo = row.insertCell(1);
    cellTwo.colSpan=11;


    var row = tbl.insertRow(lastRow+1);

     var cellTwo = row.insertCell(0);
  cellTwo.innerHTML='<select class="form-control" name="p_category[]"  onchange="callProductList('+i+')"><option value="">--Select--</option>'+document.getElementById('product_category_list').value+'</select>';

     var cellTwo = row.insertCell(1);
     cellTwo.id='procontainer_'+i;
  cellTwo.innerHTML='<select class="form-control" name="p_name_tmp"></select>';

     var cellTwo = row.insertCell(2);
     cellTwo.id='subprocontainer_'+i;
  cellTwo.innerHTML='<select class="form-control" name="p_name_tyep"></select>';

     var cellTwo = row.insertCell(3);
  cellTwo.innerHTML='<select class="form-control" name="p_aunit[]" >'+document.getElementById('product_unit_list').value+'</select>';


 var cellTwo = row.insertCell(4);
  cellTwo.innerHTML='<input type="text" class="form-control calendar" name="purchase_date[]" id="purchase_date_'+i+'"  readonly />';

     var cellTwo = row.insertCell(5);
  cellTwo.innerHTML='<input type="text" class="form-control camt" name="unit_quantity[]" id="unit_quantity[]" onkeyup="validateamount(this); calcualtePAmount('+i+')" />';

     var cellTwo = row.insertCell(6);
  cellTwo.innerHTML='<input type="text" class="form-control camt" name="unit_amount[]" id="unit_amount[]"  onkeyup="validateamount(this); calcualtePAmount('+i+')" />';

     var cellTwo = row.insertCell(7);
  cellTwo.innerHTML='<input type="text" class="form-control camt" name="unit_total[]" id="unit_total[]"  onkeyup="validateamount(this);" readonly/>';

     var cellTwo = row.insertCell(8);
  cellTwo.innerHTML='<input type="text" class="form-control camt" name="unit_tax[]" id="unit_tax[]"  onkeyup="validateamount(this); calcualtePAmount('+i+')" />';

     var cellTwo = row.insertCell(9);
  cellTwo.innerHTML='<input type="text" class="form-control camt" name="unit_gtotal[]" id="unit_gtotal[]"  onkeyup="validateamount(this);" readonly/>';

     
     var cellTwo = row.insertCell(10);
     cellTwo.innerHTML='<input type="checkbox" value="1" name="m_inventory['+i+']" />';

     $("#purchase_date_"+i ).datepicker({format: "dd-mm-yyyy", weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0  });
 


   }

function deleteRow(rowid)
{
    var row = document.getElementById(rowid);
    var table = row.parentNode;
    while ( table && table.tagName !='TABLE' )
        table = table.parentNode;
    if ( !table )
        return;
    table.deleteRow(row.rowIndex);
}

   setDatepicker("#from_date","#to_date");

 

function callApprove(appid)
{
  $.ajax({
  type:"GET",
  url:"product_po_approve_more.php?id="+appid+"&flag=1",
  cache:false,
  success:function(rsponse)
    {
     $("#approve_content_data").html(rsponse);
     $("#edit_container").css("display","block");
     $("#view_container").css("display","none"); 
     $("#purchase_summary").css("display","none");

     $("#purchase_enter").removeClass('col-sm-9');
     $("#purchase_enter").addClass('col-sm-12'); 

     $(".pdate").datepicker( "remove" );
     $(".pdate").datepicker({ format: "dd-mm-yyyy", weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0  });

    }
  }); 
}
function callEditClose()
{
   $("#approve_content_data").html('');
   $("#edit_container").css("display","none");
   $("#view_container").css("display","block");
   $("#purchase_enter").removeClass('col-sm-12');
   $("#purchase_enter").addClass('col-sm-9'); 

   $("#purchase_summary").css("display","block");

}
function setDatepicker(frange,trange)
{

$( frange ).datepicker( "remove" );
$( trange ).datepicker( "remove" );

var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$(frange).datepicker({format: "dd-mm-yyyy", weekStart: 1,  autoclose: 1, startView: 0,
endDate: "'"+trval+"'" });
}
else{
  $(frange ).datepicker({format: "dd-mm-yyyy",  weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0  });
}
if(frval)
{
$(trange).datepicker({format: "dd-mm-yyyy", weekStart: 1,  autoclose: 1, startView: 0,
startDate: "'"+frval+"'"  });
}
else {
  $( trange ).datepicker({ format: "dd-mm-yyyy",  weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0   });
}


$(frange+", "+trange).change(function(){
var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$( frange ).datepicker( "remove" );
$(frange).datepicker({format: "dd-mm-yyyy", weekStart: 1,  autoclose: 1, startView: 0,
endDate: "'"+trval+"'" });
}
if(frval)
{
$( trange ).datepicker( "remove" );
$(trange).datepicker({format: "dd-mm-yyyy", weekStart: 1,  autoclose: 1, startView: 0,
startDate: "'"+frval+"'"  });
}
});

}
<?PHP if($_POST['rid']) echo '$(document).ready(function() { callApprove("'.$_POST['rid'].'") }); '; ?>
   </script>

  </body>
</html>
