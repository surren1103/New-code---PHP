<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE);
$a_username=$_SESSION['empusername_login'];
require('widget.php');

$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);



$cRefresh=$_POST['cRefresh'];
$academic_date=$_POST['attendance_date'];
if($academic_date=='')
$academic_date=date('d-m-Y');
else
$academic_date=date('d-m-Y',strtotime($academic_date));

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP  echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'] ?>
  <style>
  .table td, .table th{ padding:5px 10px 0px 5px !important; border-color:rgba(120, 47, 47, 0.1) !important;}
 .table td p{ margin: 6px 0px 3px !important; }
.att_in_header{ background: #DA0000; color:#FFF; text-align:center;}
.att_in_body{ background: #F80000; color:#FFF; text-align:right; }
.att_out_header{ background: #FCB322; color:#000; text-align:center;}
.att_out_body{ background: #F8D347; color:#000; text-align:right; }
.att_work_header{ background: #EF410A; text-align:right; }
.att_work_body{ background: #EF5829; text-align:right; }
.att_in_header.ar, .att_out_header.ar{ text-align:right;}
.att_in_body.trans{background:rgba(255, 24, 24, 0.9);}
.att_out_body.trans{background: rgba(248,211,71,0.7); }
.dashboard-panel{padding: 0 15px;overflow-y: auto;/* height: 79px; */margin-top:10px;}
  </style>

  </head>

  <body>

  <section id="container" class="">
      <!--header start-->
      <?PHP  require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP  require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
      <section class=" wrapper">
      <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
		   <?PHP   echo $breadcrumb_details ?>
     </form>
     <div class="row">
<?PHP echo   $pageloader ?>
	 <aside class="profile-info container col-lg-12 page_container">

                  <div class="col-lg-12">

<?PHP

$dashboard_list=array(
"staff_unit" => "Faculty Structure" ,
"staff_unit_1" => "Faculty - Unit I" ,
"staff_unit_2" => "Faculty - Unit II");

$academic_date=strtotime($academic_date);


$sql_check='SELECT * FROM  web_account_setup WHERE member_id="'.$a_username.'"  AND del=1';
$result_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_check);
$row_check=mysqli_fetch_array($result_check);
$a_username_id=$row_check['id'];

$widget_call_details=array();
$widget_url_string='';
$widget_content_string='';
$sql_select="SELECT * FROM dashboard_access WHERE del=1 AND status=1 AND user_id='$a_username_id' ORDER BY widget_order ASC";
$result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
while(($row_select=mysqli_fetch_array($result_select))!=false)
{
  $cat_name=$row_select['widget_name'];
if($dashboard_list[$cat_name]){
  $widget_content_string.='<div id="'.$cat_name.'" class="widget_container"><div class="col-sm-6 dashboard-container" style="opacity: 0.2;">
    <section class="panel">
    <div class="revenue-head">
        <span>

        </span>
        <h3>'.$dashboard_list[$cat_name].'</h3>
    </div>
    <div class="dashboard-panel-unit no-padding text-center">
     </div>
    </section>
  </div></div>';

  if($cat_name=='student_details' || $cat_name=='student_scholarship' || $cat_name=='student_firstgraduate')
    $widget_call_details['student'][]=$cat_name;
  else if($cat_name=='student_attendance' || $cat_name=='internship_attendance' || $cat_name=='internship_attendance_batch' || $cat_name=='internship_leave_absent' || $cat_name=='internship_permission')
    $widget_call_details['student_att'][]=$cat_name;
  else if($cat_name=='staff_attendance' || $cat_name=='staff_attendance_incampus' || $cat_name=='staff_leave_absent')
    $widget_call_details['staff_att'][]=$cat_name;
  else if($cat_name=='student_hostel' || $cat_name=='gents_hostel_attendance' || $cat_name=='ladies_hostel_attendance')
    $widget_call_details['student_hostel'][]=$cat_name;
  else
    $widget_call_details[$cat_name][]=$cat_name;
}
}

foreach($widget_call_details as $wcat => $warray)
$widget_url_string.='
$.ajax({
  type: "GET",
  url: "dashboard_unit_more.php?w='.implode(',',$warray).'&d='.$academic_date.'&cRefresh='.$cRefresh.'&flag=1",
  cache:true,
  success:function(responseText)
  {
  var obj = JSON.parse(responseText);
  var len=obj[0];
  for(var i=0;i<len;i++)
  {
    var w_id=obj[1][i];
    var w_content=obj[2][i];
    if(w_id)
    $("#"+w_id).hide().html(w_content).fadeIn("slow");
  }
  },

    beforeSend: function(jqXHR) {
        $.xhrPool.push(jqXHR);
    },
    complete: function(jqXHR) {
        var index = $.xhrPool.indexOf(jqXHR);
        if (index > -1) {
            $.xhrPool.splice(index, 1);
        }
    }
})';



if($widget_content_string)
{

echo '<section class="panel" id="loading_message">

<div class="panel-body">
 Dashboard Loading start from <span id="dload">10</span> sec...
 &nbsp; &nbsp; <a href="#" class="btn btn-primary" onclick="callSkip()"> Skip </a>



</div>
</section>';
echo $widget_content_string;
}


?>




                  </div> </aside></div>
          </section>
      </section>
      <!--main content end-->
  </section>
<input type="hidden" id="setSkip" value="0" />
  <?PHP   echo $basic_js_details_array['basic'] . $basic_js_details_array['color_picker'] . $basic_js_details_array['date_picker']; ?>
 <script>
 $(document).ready(function(){

$.xhrPool = [];
$( "#signupForm .navbar a" ).on( "click", function() {
$.xhrPool.abortAll = function() {
    $(this).each(function(idx, jqXHR) {
        jqXHR.abort();
    });
    $.xhrPool = [];
return false;
}
});


 $( "#attendance_date" ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0, endDate:"<?PHP echo date('d-m-Y'); ?>"   });
 callBRGenrate(2);
});
function callreport()
{
     if($("#setSkip").val()==0)
     {
        <?PHP echo $widget_url_string ?>
     }
}
function callBRGenrate(id)
{
     $("#dload").html(id);
     id--;
     if($("#setSkip").val()==0)
     {
     if(id==0)
     {
     $("#loading_message").css('display','none');
     $(".widget_container").css('display','block');
     callreport()
     }
     else {
          $("#loading_message").css('display','block');
          $(".widget_container").css('display','none');
          setTimeout("callBRGenrate("+id+")", 999);
     }
     }

}

function callSkip()
{
     $("#setSkip").val(1);
     $("#loading_message").css('display','none');
     $(".widget_container").css('display','none');
}
function callattendance(course,ayear,cdate,rtype)
{
	var url="dashboard_report.php?course="+course+"&ayear="+ayear+"&cdate="+cdate+"&rtype="+rtype+"&flag=1";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();
}
function callstudent(course,ayear,cdate,rtype,rcat)
{
	var url="dashboard_report.php?course="+course+"&ayear="+ayear+"&cdate="+cdate+"&rtype="+rtype+"&rcat="+rcat+"&flag=2";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();
}
function callstudent1(course,ayear,cdate,rtype,ropt,tcat)
{
	var url="dashboard_report.php?course="+course+"&ayear="+ayear+"&cdate="+cdate+"&rtype="+rtype+"&ropt="+ropt+"&tcat="+tcat+"&flag=3";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();
}
function callstaff(cat,cdate)
{
	var url="dashboard_report_v1.php?cat="+cat+"&cdate="+cdate+"&flag=4";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();
}
function callstaffatt(cat,cdate,atype)
{
	var url="dashboard_report.php?cat="+cat+"&cdate="+cdate+"&atype="+atype+"&flag=5";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();
}
function callstaffpermission(cat,cdate,atype)
{
	var url="dashboard_report.php?cat="+cat+"&cdate="+cdate+"&atype="+encodeURIComponent(atype)+"&flag=6";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();
}

function  call_stuattendance( c_id, a_year, cx, c_date, period)
{
	var url = "dashboard_report.php?c_id="+c_id+"&a_year="+a_year+"&cx="+cx+"&c_date="+c_date+"&period="+period+"&flag=7";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();
}

function  call_internatt(dept, c_date, c_type)
{
  var url = "dashboard_report.php?c_date="+c_date+"&c_type="+encodeURIComponent(c_type)+"&dept="+dept+"&flag=8";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();
}

function callstudentH(course,ayear,cdate,rtype,rcat)
{
	var url="dashboard_report.php?course="+course+"&ayear="+ayear+"&cdate="+cdate+"&rtype="+rtype+"&rcat="+rcat+"&flag=9";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();
}

function callhostelatt(course,cdate,cat,gen)
{
	var url="dashboard_report.php?cat="+cat+"&gen="+gen+"&cdate="+cdate+"&flag=10";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();
}
function callinternpermission(cat,cdate,atype)
{
	var url="dashboard_report.php?cat="+cat+"&cdate="+cdate+"&atype="+encodeURIComponent(atype)+"&flag=11";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();
}
function callStaffCurrent()
{
  var attendance_date=document.getElementById('attendance_date').value;
  var attendance_time=document.getElementById('attendance_time').value;
  if(attendance_time && attendance_date)
  {
  $.ajax({
    type: "GET",
    url: "dashboard_unit_more.php?w=staff_current&d="+encodeURIComponent(attendance_date)+"&t="+encodeURIComponent(attendance_time)+"&c=1&flag=1",
    cache:true,
    success:function(responseText)
    {
    var obj = JSON.parse(responseText);
    var len=obj[0];
    for(var i=0;i<len;i++)
    {
      var w_id=obj[1][i];
      var w_content=obj[2][i];
      if(w_id)
      $("#"+w_id).hide().html(w_content).fadeIn("slow");
    }
    },

      beforeSend: function(jqXHR) {
          $.xhrPool.push(jqXHR);
      },
      complete: function(jqXHR) {
          var index = $.xhrPool.indexOf(jqXHR);
          if (index > -1) {
              $.xhrPool.splice(index, 1);
          }
      }
  });
  }

}

</script>
  </body>
</html>
