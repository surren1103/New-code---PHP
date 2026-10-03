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
  $rid=$_POST['rid'];

  $view_rid_ref=$rid;
  $att_status=addslashes($att_status);
  $l_comments=addslashes($l_comments);


  $rid=addslashes($rid); 
  if($rid && is_numeric($rid)){  

  $i_m_return=$_POST['m_return'];
  $i_r_quantity=$_POST['r_quantity'];
  $i_return_date=$_POST['return_date'];
  $i_r_quality=$_POST['r_quality'];
  $i_r_comments=$_POST['r_comments'];

 

  $i_p_id=$_POST['p_id'];
  $ip_issue_date=date('Y-m-d'); 


  for($p=0;$p<sizeof($i_r_quantity);$p++)
  {
      $ip_m_return=addslashes($i_m_return[$p]);
      $ip_r_quantity=addslashes($i_r_quantity[$p]); 
      $ip_r_quality=addslashes($i_r_quality[$p]);
      $ip_r_comments=addslashes($i_r_comments[$p]);
      $ip_id=addslashes($i_p_id[$p]);

      $ip_return_date='';
      if($i_return_date[$p])
        $ip_return_date=date('Y-m-d',strtotime($i_return_date[$p]));

      $move_option=0;

      if($ip_id && is_numeric($ip_id))
      {
        $sql_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, p_id, a_quantity FROM inventory_mr_more WHERE del=1 AND status=1 AND r_status=0 AND p_usage!='Consumable' AND id='$ip_id'");
        if(mysqli_num_rows($sql_check)>0)
        { 
          $sql_crow=mysqli_fetch_array($sql_check); 
          $f_pid=$sql_crow['p_id'];
          $app_quan=$sql_crow['p_id'];

          $row_select_id=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "select p_quan from inventory_tb where id='$f_pid'")); 
          $a_quan=$row_select_id[0]+0;

          if(($app_quan>=$ip_r_quantity && $ip_m_return==1) || $f_pid==0)
          {
            $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE inventory_mr_more  SET 
            r_adate= "'.$ip_return_date.'",  
            r_status= "'.$ip_m_return.'",   
            r_quantity= "'.$ip_r_quantity.'",  
            r_quality= "'.$ip_r_quality.'",
            comments= "'.$ip_r_comments.'",
            updated_dt= "'.$a_user_dt.'",
            updated_ip= "'.$a_user_ip.'",
            updated_by= "'.$a_username.'"
            where id = "'.$ip_id.'"');
            if($result)
            {
              $f_quantity=$a_quan+$ip_r_quantity;
              if($f_pid>0)
               mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE inventory_tb SET p_quan= "'.$f_quantity.'" where id ="'.$f_pid.'"'); 
               
               mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO inventory_consume (p_id, t_quantity, ref_id, p_type, p_quantity, created_dt, created_ip, created_by) VALUES ('$f_pid', '$f_quantity', '$ip_id', 'Return', '$ip_r_quantity', '$a_user_dt', '$a_user_ip', '$a_username' )");
               $log_object=array($url_ref, 'Return', 'Successful', $f_pid.' - '.$f_quantity, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
               insert_log($log_object);
            } 
         } 
        //if($ip_minv==1 && $att_status==1) 
        //  movetoInventory($ip_id,$a_user_dt,$a_user_ip,$a_username); 
        }
      } 
  }
  
  if($result){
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
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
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
          $staffid_ref=$_REQUEST['a_staff'];
          $default_view_id='';
           
        ?>

          <div class="row"><div class="col-sm-12">
          <section class="panel" id="edit_container" style="display:none;">
          <div class="panel-body">
          <div class="form">
          <div class="form-group ">
              <div class="col-sm-6">MST Approval </div>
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

            <div class="col-sm-2">
           <input type="submit" name="Submit" value="Search"   class="btn btn-info"  />
                <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111); ?>" />
            </div>
          </div>
          <div class="form-group ">
           
            <div class="col-sm-5"> 
           &nbsp; &nbsp; &nbsp; 
              </div>
            <?PHP

             $from_date=$from_date_ref;
             $to_date=$to_date_ref;
             $str_date_ref='';
            if($from_date!='')
            {
            $from_date=date('Y-m-d',strtotime($from_date));
            $str_date_ref="AND  date( A.created_dt )>='$from_date' ";
            }
            if($to_date!='')
            {
            $to_date=date('Y-m-d',strtotime($to_date));
            $str_date_ref.="AND   date( A.created_dt )<='$to_date' ";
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

             
            ?>


               <div  class="col-sm-6">
               <ul class="pagination pagination-sm pull-right">
            <?PHP
             $sql_section_region="SELECT A.id FROM inventory_mr AS A INNER JOIN staff_profile_tb AS B ON A.staff_id=B.id where A.del=1 AND B.del=1 AND A.status=1  $str_date_ref ORDER BY A.created_dt ASC";
              $total_pages=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region));
              $limit=20;
              $start=0;
              $page=$_REQUEST['page'];
              $news_link_details='from_date='.$from_date_ref.'&to_date='.$to_date_ref.'&a_staff='.$staffid_ref.'&';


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
               $sql_fee="SELECT A.id, A.request_id, A.staff_id, A.staff_img, A.created_dt, A.po_purpose, A.comments, A.status, B.staff_id, B.staff_name, B.staff_initial, B.staff_title, B.job_category, B.att_category FROM inventory_mr AS A INNER JOIN staff_profile_tb AS B ON A.staff_id=B.id where A.del=1 AND B.del=1 AND A.status=1  $str_date_ref ORDER BY A.created_dt DESC LIMIT  $start , $limit";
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

 
               while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
               {
               $r_id=$row_fee[0];
               $request_id=$row_fee[1];
               $st_id=$row_fee[2];
               $staff_img=$row_fee[3];
               $created_dt=$row_fee[4];
               $po_purpose=$row_fee[5]; 
               
               $l_comments=$row_fee[6];
               $l_status=$row_fee[7];
               $staff_id=$row_fee[8];
               $staff_name=$row_fee[9];
               $staff_initial=$row_fee[10];
               $staff_title=$row_fee[11];
               $job_category=$row_fee[12];
               $att_category=$row_fee[13];


               $l_comments=stripslashes($l_comments);
               $created_dt1='';
               $created_dt2=date('Y-m-d');
               if($created_dt!='0000-00-00 00:00:00' && $created_dt){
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

               $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM inventory_mr_more WHERE del=1 AND request_id='$r_id' AND p_usage!='Consumable' ");
               $leave_date_string1='';
               $leave_date_string2='';
               $status_array=array();
               $refc=0;
               while(($row_leave=mysqli_fetch_array($sql_leave))!=false)
               {
                 $ref_id=$row_leave['id'];
                 $req_p_id=$row_leave['p_id'];
                 $req_p_count=$row_leave['p_count']; 
                 $req_p_status=$row_leave['status'];
                 $req_r_status=$row_leave['r_status'];
                 $req_p_unit=$row_leave['p_unit']; 
				  $req_p_usage=$row_leave['p_usage'];
                 $r_m_att=strtolower($m_att); 

                 if($req_r_status==1)
                 $status_array['Received']++;
                 else if($req_p_status==1)
                 $status_array['Issued']++;
                 else if($req_p_status==0)
                 $status_array['Pending']++; 
                $p_make='';
                if($req_p_id){
                $row_select_id=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "select p_quan, p_sub_name, p_ref_no, p_make, p_brand from inventory_tb where id='$req_p_id'")); 
                $a_quan=$row_select_id[0]+0;
                $a_subid=$row_select_id[1];
                $pst_code=$row_select_id[2];
                $p_make=stripslashes(trim($row_select_id[3].' '.$row_select_id[4]));  
                }
                else
                $pst_code='New';

                
                $app_pro_details=$pst_code.' - <small>'.$p_make.' ('.$req_p_count.' '.$product_unit_array[$req_p_unit].')</small></br>Type: '.$req_p_usage;
 

 
                
 
                $leave_date_string.=$app_pro_details.', ';
 
               }

               if($status_array['Pending']>0)
                $leave_date_string2.="P:".$status_array['Pending'].', ';
               if($status_array['Issued']>0)
                $leave_date_string2.="I:".$status_array['Issued'].', ';
               if($status_array['Received']>0)
                $leave_date_string2.="R:".$status_array['Received'].', ';
                

              

             }
 
 


               echo  '
                <tr >
                <td height="35">MR'.$request_id.'</td>
                <td><strong>'.$staff_name.'</strong><br>
                '.$staff_id.' | '.$job_designation.'<br>'.$job_category.'</td>
                <td>'.substr($leave_date_string,0,-2).'</td>
                <td>P: '.$po_purpose.'<br>'.$created_dt1.'</td>
                <td>'.substr($leave_date_string2,0,-2).'</td>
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
                   $sql_report=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT r_status, count(r_status) FROM inventory_mr_more WHERE del=1 AND status=1 AND p_usage!='Consumable' GROUP BY r_status order by r_status ASC");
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
                   <tr><td>Issued</td><td>'.$total_req.'</td></tr>
                   <tr><td>Received</td><td>'.($status_array[1]+0).'</td></tr>
                   <tr><td>Pending</td><td>'.($status_array[0]+0).'</td></tr>';

                  ?>

              </table>
              </div>

              </div>
              </div>
              </div>
              </section>
            </div>
  </form> 
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span> <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'] ?>
   <script>
 
function callReturnReq(req_id)
{ 
  $(".returnInfo_"+req_id).css("display","none");
  if(document.getElementById("m_return_"+req_id).checked==true)
  $(".returnInfo_"+req_id).css("display","block");  
}

function validate_limit(rid)
{
  var a_quantity=document.getElementsByName('a_quantity[]');
  var ava_quan=document.getElementsByName('ava_quan[]');


  if(parseFloat(a_quantity[rid].value)>parseFloat(ava_quan[rid].value))
    a_quantity[rid].value=ava_quan[rid].value

}


setDatepicker("#from_date","#to_date"); 

function callApprove(appid)
{
  $.ajax({
  type:"GET",
  url:"inventory_mreceived_more.php?id="+appid+"&flag=1",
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
