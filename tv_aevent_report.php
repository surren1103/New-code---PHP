<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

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


?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>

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



      <div class="col-sm-12" >
        <?PHP
          $from_date_ref=$_POST['from_date'];
          $to_date_ref=$_POST['to_date'];
          if($_SERVER['REQUEST_METHOD']!="POST")
          {
            $from_date_ref=$to_date_ref=date('d-m-Y');
          }
        ?>

          <div class="row"><div class="col-sm-12 student_container2">
          <section class="panel">

            <header class="panel-heading">
            Filter
            </header>
          <div class="panel-body">
          <div class="form">
            <div class="form-group ">
                
            <div class="col-sm-10">
                 <table cellpadding="0" cellspacing="0" border="0" width="100%"  > 
                   <tr >
                   <td width="5%">Date</td>
                   <td width="10%"><input name="from_date" type="text" class="form-control calendar" id="from_date"  value="<?PHP echo $from_date_ref ?>" placeholder="From Date" required /></td>
                   <td width="10%"><input name="to_date" type="text" class="form-control calendar" id="to_date"  value="<?PHP echo $to_date_ref ?>" placeholder="To Date" required/></td>
                   <td width="25%"><input type="submit" name="Submit" value="Search"   class="btn btn-info"  /></td>
                   <td width="25%"><input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('form_details_panel','1','')" />
                <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111); ?>" /></td> 
                   </tr>
                   </table>
                   </div>
          
            </div>
            <?PHP

             $from_date=$from_date_ref;
             $to_date=$to_date_ref;
             $str_date_ref='';
             $str_label_ref='';
            if($from_date!='')
            {
            $str_label_ref=$from_date;
            $from_date=date('Y-m-d',strtotime($from_date));
            $str_date_ref="AND  date(	event_date )>='$from_date' ";
            }
            if($to_date!='')
            {
            if($str_label_ref && $str_label_ref!=$to_date)
            $str_label_ref.=' to '.$to_date;
            else
            $str_label_ref=$to_date;

            $to_date=date('Y-m-d',strtotime($to_date));
            $str_date_ref.="AND   date(	event_date )<='$to_date' ";
            }

             if( $str_date_ref )
             {
                 
                $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Event Type"  AND del!=0 ORDER BY category_order ASC'); 
                $event_type_array=array();
                while(($row_section=mysqli_fetch_array($sql_section))!=false)
                {
                $s_id=$row_section['id'];
                $category_name=$row_section['category_name'];
                $category_sname=$row_section['category_sname'];
                $event_type_array[$s_id]=$category_name; 
                } 


                $att_header=array();
                $att_header[0]='Event Status';
                $att_header[1]=$str_label_ref;
                callPrintHeader($att_header);

                ?>




             <div class="form-group ">
               <div class="col-sm-12">
            <div class="col-sm-12" id="form_details_panel">
               <?PHP

               echo '
                   <table cellpadding="5" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
                   <thead>
                   <tr bgcolor="#CCCCCC">
                   <th width="30">#</th>
                   <th width="80">E.ID</th>
                   <th width="100">Type</th>
                   <th width="250">Title</th>
                   <th width="250">Date</th>
                   <th width="250">Status</th>
                   <th width="200">Remarks</th>
                   </tr></thead> ';

               $job_category_array=array();
               $counter=0;

               ///////////////////////////LEave Request////////////////////
               $sql_fee="SELECT * FROM 	tv_academic_event  where del=1  $str_date_ref  ORDER BY event_id ASC";
               $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
               if(mysqli_num_rows($result_fee)>0)
               {
 
               while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
               {
                    $g_id=$row_fee['id'];
                	$g_event_id=$row_fee['event_id'];
                	$g_title=$row_fee['title'];
                	$g_from_date=$row_fee['from_date'];
                	$g_to_date=$row_fee['to_date'];
                	$g_e_type=$row_fee['e_type'];
                	$g_e_department=$row_fee['e_department']; 
                	
                	
                	$date_f_string='';
                	if($g_from_date && $g_from_date!='0000-00-00 00:00:00')
                	{
                		$date_f_string=date('d-m-Y h:i a',strtotime($g_from_date)); 
                	} 
                		
                	if($g_to_date && $g_to_date!='0000-00-00 00:00:00')
                	{
                	    if($g_from_date && $g_to_date && $g_from_date!=$g_to_date)
                	    {
                	        if(date('d-m-Y',strtotime($g_from_date))==date('d-m-Y',strtotime($g_to_date)))
                	        $date_f_string.=' - '.date('h:i a',strtotime($g_to_date));
                	        else
                	        $date_f_string.=' - '.date('d-m-Y h:i a',strtotime($g_to_date));
                	    }
                	    else 
                	        $date_f_string.=($date_f_string?' - ':'').date('d-m-Y h:i a',strtotime($g_to_date)); 
                		
                	}

              
               echo  '
                <tr >
                <td>'.(++$counter).'</td>
                <td height="35">'.$g_event_id.'</td>
                <td>'.$event_type_array[$g_e_type].'</td>
                <td>'.stripslashes($g_title).'</td>
               	<td>'.$date_f_string.'</td>
               	<td nowrap>
               	<div style="white-space:nowrap;">
               	 <span style="border:solid 1px #333; width:10px; padding:0px 6px; margin:0 5px;"></span> Completed 
               	 <span style="border:solid 1px #333; width:10px; padding:0px 6px; margin:0 5px;"></span> Pending
               	 <span style="border:solid 1px #333; width:10px; padding:0px 6px; margin:0 5px;"></span> Inprogress </div>
               	</div>
               	</td>
               	<td> </td>
                </tr>';
               }
             }
 
             echo '</table>';
               ?>
            </div>
            </div>
            </div>
            <?PHP } ?>
            <div class="form-group ">
            <div class="col-sm-12">
            <div  class="text-center"> 
                       </div>
           </div>
</div>

          </div>
    </div>
          </section>
          </div></div>
        </div>



  </form>
  <?PHP echo $approve_content_data ?>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span> <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'] ?>
   <script>
   setDatepicker("#from_date","#to_date");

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
