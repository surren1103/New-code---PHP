<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$view_rid_ref='';
if($_SERVER['REQUEST_METHOD']=='POST')
{
 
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



      <div class="col-sm-12"  id="purchase_enter">
        <?PHP
          $from_date_ref=$_REQUEST['from_date'];
          $to_date_ref=$_REQUEST['to_date'];
          $status_ref1=$_REQUEST['a_status1'];
          $status_ref2=$_REQUEST['a_status2'];
          $status_ref3=$_REQUEST['a_status3'];
          $staffid_ref=$_REQUEST['a_staff'];
          $default_view_id='';
        
        ?>

          <div class="row"><div class="col-sm-12">
          <section class="panel" id="edit_container" style="display:none;">
          <div class="panel-body">
          <div class="form">
          <div class="form-group ">
              <div class="col-sm-6">Purchase Approval </div>
              <div class="col-sm-6" style="text-align:right;"><a onClick="callEditClose()" href="#" ><i class="icon-arrow-left"></i> Back</a></div>
         </div>
          <div   id="approve_content_data">

          </div>
          <div class="form-group "></div>
          <div class="form-group ">
          <div class="col-sm-offset-2 col-sm-2">
          <button class="btn btn-danger" type="submit" value="Confirm" name="update" >Confirm</button>
          </div>
           <div class="col-sm-8" style="text-align:right;"><a onClick="callEditClose()" href="#" ><i class="icon-arrow-left"></i> Back</a></div>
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
           if($status_ref3=='2')
           $c3=' checked ';
           if($status_ref2=='1')
           $c2=' checked ';
           if($status_ref1=='0')
           $c1=' checked ';
          ?>
          <label  class="control-label col-sm-1">
          Status
          </label>
            <div class="col-sm-5">
              <label><input name="a_status1" type="checkbox" id="a_status1" <?PHP echo $c1 ?>  value="0" /> Pending</label>
              <label><input name="a_status2" type="checkbox" id="a_status2" <?PHP echo $c2 ?>  value="1" /> Approved</label>
              <label><input name="a_status3" type="checkbox" id="a_status3" <?PHP echo $c3 ?>  value="2" /> Rejected</label>
           &nbsp; &nbsp; &nbsp; <input type="submit" name="Submit" value="Search"   class="btn btn-info"  />
                <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111); ?>" />
              </div>
            <?PHP


echo '<div class="col-sm-1"><button type="button" name="print" class="btn btn-info" value="Print" onClick="callPrintContent(\'print_content\',\'1\',\'\');" ><i class="icon-print"></i> Print</button></div> '; 

             $from_date=$from_date_ref;
             $to_date=$to_date_ref;
             $str_date_ref='';
             $status_ref_str='';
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

 if($from_date_ref && $to_date_ref){
						$date_search_label=$from_date_ref; 
						if($from_date_ref!=$to_date_ref)
						$date_search_label.=" to ".$to_date_ref;  
                        }
						
					
						if($status_ref3==2 && $status_ref3!="")
						{
						$report_type.="Rejected ";
                        $status_ref_str.=' A.status="'.$status_ref3.'" OR ';
						}
						if($status_ref2==1 && $status_ref2!="")
						{
						$report_type.="Approved ";
						 $status_ref_str.=' A.status="'.$status_ref2.'" OR ';
						}
						if($status_ref1==0 && $status_ref1!="")
						{
						$report_type.="Pending ";
						 $status_ref_str.=' A.status="'.$status_ref1.'" OR ';
						}
						 if($status_ref_str)
                         $status_ref_str=' AND ('.substr($status_ref_str,0,-3).' )';
						
                   
	$search_final_label_ref[0]='Purchase '.$report_type.' Report';
               		$search_final_label_ref[1]='Period: '. $date_search_label;
               		
               		$header_text1=callPrintHeader($search_final_label_ref);


             if( $status_ref3>=0 || $status_ref2>=0 || $status_ref1>=0)
             {
                 
                 
            ?>


               <div  class="col-sm-6">
               <ul class="pagination pagination-sm pull-right">
            <?PHP
             $sql_section_region="SELECT A.id FROM inventory_po AS A INNER JOIN staff_profile_tb AS B ON A.staff_id=B.id where A.del=1 AND B.del=1 AND A.app_amount!='' $status_ref_str $str_date_ref ORDER BY A.created_dt ASC";
              $total_pages=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region));
              $limit=20;
              $start=0;
              $page=$_REQUEST['page'];
              $news_link_details='a_status3='.$status_ref3.'&a_status2='.$status_ref2.'&a_status1='.$status_ref1.'&from_date='.$from_date_ref.'&to_date='.$to_date_ref.'&a_staff='.$staffid_ref.'&';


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
               <div class="col-sm-12"  id="print_content">
            <div class="col-sm-12" id="form_details_panel">
               <?PHP
//LIMIT  $start , $limit

               $s_no=1;
               $sql_fee="SELECT A.id, A.request_id, A.staff_id, A.staff_img, A.request_date, A.po_purpose, A.po_amount, A.po_type, A.comments, A.status, B.staff_id, B.staff_name, B.staff_initial, B.staff_title, B.job_category, B.att_category, A.pro_amount, A.mes_amount, A.app_amount, A.bal_amount, A.updated_dt, A.app_receive_name, A.app_comments FROM inventory_po AS A INNER JOIN staff_profile_tb AS B ON A.staff_id=B.id where A.del=1 AND B.del=1 AND A.app_amount!='' $status_ref_str $str_date_ref ORDER BY A.created_dt DESC ";
               $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
               if(mysqli_num_rows($result_fee)>0)
               {
                  include_once('staff_attendance.php');
               echo '
                   <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
                   <thead>
                   <tr bgcolor="#CCCCCC">
                   <th width="10%">SNo.</th>
                   <th width="10%">R.ID</th>
                   <th width="25%">Staff</th>
                   <th width="25%">Products</th>
                   <th width="20%">Purpose & Date</th>
                   <th width="10%">Status</th>
				    <th width="10%">Total Amount</th>
					 <th width="10%">Transport Charges </th>
					  <th width="10%">Approved Amount </th>
					    <th width="10%">Receiver Name & Comments </th>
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

   
     $l_pro_amount=$row_fee[16]; 
     $l_mes_amount=$row_fee[17];
     $l_app_amount=$row_fee[18];
     $l_bal_amount=$row_fee[19];
     $updated_dt=$row_fee[20];
     
     $app_comments=$row_fee[21];
     $app_rname=$row_fee[22];
     
     
     
    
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
                 <td height="35">'.($start+1).'</td>
                <td height="35">PR'.$request_id.'</td>
                <td><strong>'.$staff_name.'</strong><br>
                '.$staff_id.' | '.$job_designation.'<br>'.$job_category.'</td>
                <td>'.getPoductInfo($r_id).'</td>
                <td>P: '.$po_purpose.', M: '.$po_type.'<br>Rs.'.$po_amount.'<br>'.$created_dt1.'</td>
                <td>'.$status_name_array[$l_status].'</td>   
				<td>'.$l_pro_amount.'</td>  
				<td>'.$l_mes_amount.'</td> 
				<td>'.$l_app_amount.'</td> 
				<td>'.$app_rname.'<br>'.$app_comments.'  </td> 
				          
                </tr>';

               

$start++;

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
             <?PHP /* echo  $pagenation_details[0]; */ ?>
                       </div>
           </div>
</div>

          </div>
    </div>
          </section>
          </div></div>
        </div>


            <div class="col-sm-3" id="purchase_summary" style="display:none">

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
  <?PHP 
  
  function getPoductInfo($r_id)
{

  $sql_fee="SELECT A.id, A.request_id, A.staff_id, A.staff_img, A.request_date, A.po_purpose, A.po_amount, A.po_type, A.comments, 
  A.status, B.staff_id, B.staff_name, B.staff_initial, B.staff_title, B.job_category, B.att_category, 
  A.pro_amount, A.mes_amount, A.app_amount, A.bal_amount, A.updated_dt, A.app_receive_name, A.app_comments FROM inventory_po AS A INNER JOIN staff_profile_tb AS B ON A.staff_id=B.id where A.del=1 AND B.del=1 AND A.id='$r_id' ";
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
     
     
     
    
     if($updated_dt=='0000-00-00 00:00:00' && $l_app_amount=='')
     $l_app_amount=$po_amount;
 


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
    //  $product_category_array[$c_id]=$c_code.' - '.$c_title;
	$product_category_array[$c_id]=$c_title; 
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
 

         $readonly=' readonly ';
         $slectopt='';
         if($req_m_inventory!=1)
         {
          $readonly='';
          $slectopt='<option value="">--Select--</option>';
         }
        
      

       

       $sql_select=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id, B.id, C.id FROM inventory_master_subproduct AS A INNER JOIN inventory_master_product AS B ON A.p_id=B.id INNER JOIN inventory_category AS C ON A.c_id=C.id WHERE A.del=1  AND B.del=1  AND C.del=1  AND A.id='".$req_ap_id."' "));  
      $subtype_id=$sql_select[0];
      $product_id=$sql_select[1];  
      $category_id=$sql_select[2]; 

      foreach($product_category_array as $cat_id => $cat_label)
      {
       if($category_id==$cat_id)   
	     $category_str=$cat_label;
     
      }
 
    


      $pro_str='<select class="form-control" name="product_name[]" '.($req_m_inventory!=1?'onchange="callSubProductList('.$refc.')"':'').' >'.$slectopt;
      if($category_id){
      $sql_select="SELECT * FROM `inventory_master_product` WHERE  del=1  AND c_id='".$category_id."' ORDER BY p_code ASC";
      $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
      while(($row_select=mysqli_fetch_array($result_select))!=false)
      {
      $c_id=$row_select['id'];
      $c_title=$row_select['title'];  
      $c_code=$row_select['p_code']; 
       $c_title=stripslashes($c_title);
      if($product_id==$c_id)
      $pro_str.='<option value="'.$c_id.'" selected>'.$c_code.' - '.$c_title.'</option>'; 
      else if($req_m_inventory!=1)
      $pro_str.='<option value="'.$c_id.'">'.$c_code.' - '.$c_title.'</option>'; 
      }
      }
      $pro_str.='</select>';

      $spro_str='<select class="form-control" name="p_sub_name[]" '.($req_m_inventory!=1?'onchange="callProductValidate('.$refc.')"':'').'>'.$slectopt;
      if($product_id){
      $sql_select="SELECT * FROM `inventory_master_subproduct` WHERE  del=1  AND p_id='".$product_id."' ORDER BY p_code ASC";
      $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
      while(($row_select=mysqli_fetch_array($result_select))!=false)
      {
      $c_id=$row_select['id'];
      $c_title=$row_select['title'];  
      $c_code=$row_select['p_code']; 
       $c_title=stripslashes($c_title);
      if($subtype_id==$c_id)
      $spro_str.='<option value="'.$c_id.'" selected>'.$c_code.' - '.$c_title.'</option>'; 
      else if($req_m_inventory!=1)
      $spro_str.='<option value="'.$c_id.'">'.$c_code.' - '.$c_title.'</option>'; 
      }
      }
      $spro_str.='</select>';


      $upro_str='<select class="form-control" name="p_aunit[]"  >'; 
      foreach($product_unit_array as $c_id => $c_title)
      { 
      if($req_ap_unit==$c_id)
      $upro_str.='<option value="'.$c_id.'" selected>'.$c_title.'</option>'; 
      else if($req_m_inventory!=1)
      $upro_str.='<option value="'.$c_id.'">'.$c_title.'</option>'; 
      } 
      $upro_str.='</select>';

      
        if($req_a_tax===''){
          $sql_select="SELECT * FROM `inventory_master_subproduct` WHERE  del=1  AND id='".$subtype_id."' ";
          $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
          $row_select=mysqli_fetch_array($result_select);
          $req_a_tax=$row_select['p_tax'];
        } 

       
   $req_product_details=$pst_code.' - '.$ct_title.' / '.$pd_title.' / '.$pst_title.' - '.$req_p_count.' '.$product_unit_array[$req_p_unit];

  
       $leave_date_string.='
   
       <tr>
     
       <td>'.$pst_code.' - '.$category_str.'</td>
       <td >'.$pd_title.' </td>
       <td>'.$pst_title.'</td> 
       <td>'.$req_p_count.' '.$product_unit_array[$req_p_unit].'</td>   
	   <td>'.$req_a_pdate.'</td> 
	   <td>'.$req_a_quantity.'</td> 
	   <td>'.$req_a_unitprice.'</td> 
       <td>'.$req_a_amount.'</td>    
       <td>'.$req_a_tax.'</td> 
       <td>'.$req_a_total_amount.'</td>      
       </tr>
       ';
 
 

       $refc++;
     }
     if($leave_date_string)
     $leave_date_string=' 
     <div class="col-sm-12"> 
     <table class="table table-bordered" style="margin:0px;" id="ex_myTaskTable">
     <tr bgcolor="#F4F4F4">
 
     <th width="10%">Categroy</th> 
     <th width="10%">Product</th> 
     <th width="10%">Type</th> 
     <th width="12%">Units</th> 
     <th width="8%">Purchase Date</th> 
     <th width="8%">Quantity</th> 
     <th width="10%">Unit Price</th> 
     <th width="10%">Amount</th> 
     <th width="8%">Tax %</th> 
     <th width="10%">Total</th>       
     </tr>  
     '.$leave_date_string.' </table>
     </div>';


      $c1=$c2=$c3='';
      if($l_status=='2')
      $c3=' checked ';
      else if($l_status=='1')
      $c2=' checked ';
      else
      $c1=' checked ';



   $approve_html='<div class="form-group"> 
               <div class="col-sm-12">'.$leave_date_string.'</div></div>';
     return  $approve_html;
     }          
}
  ?>
   <script>
   setDatepicker("#from_date","#to_date");

 function call_print()
{
var content=document.getElementById('print_content').innerHTML;
var pwin=window.open('','print_content',"scrollbars=yes");
pwin.document.open();
pwin.document.write('<html><link href="css/style_print.css" rel="stylesheet"><body onload="window.print()" style="margin:50px;">'+content+'</body></html>');
pwin.document.close(); 
setTimeout(function(){},1000);
}
 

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
