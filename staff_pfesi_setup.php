<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['delete']=='Confirm')
  { 
  $academic_date_ref=$_POST['academic_date'];
  $sql_query='UPDATE basic_pfesi_setup SET
    del= "0",
    updated_dt= "'.$a_user_dt.'",
    updated_ip= "'.$a_user_ip.'",
    updated_by= "'.$a_username.'"
    where id = "'.$academic_date_ref.'"  ';



  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  if($result)
  {
  $report='<div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are deleted...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref, 'Delete', 'Successful', $academic_date_ref, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
  insert_log($log_object);
  }
  else
  {
  $report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Delete', 'Unsuccessful',  $academic_date_ref, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
  insert_log($log_object);
  }
  }
  else if($_POST['Submit']=='Update')
  {

    $f_academic_date=$_POST['academic_date'];
    $f_h_from_date=$_POST['h_from_date'];
    $f_h_to_date=$_POST['h_to_date'];
        
    $f_epf_er=$_POST['epf_er'];
    $f_eps=$_POST['eps'];
    $f_adm_charge=$_POST['adm_charge'];
    $f_edli=$_POST['edli'];
    $f_adli_add=$_POST['adli_add'];
    $f_esi_min=$_POST['esi_min']; 
    $f_esi_er=$_POST['esi_er'];

 

    if($f_academic_date=='Add New' && $f_h_from_date && $f_h_to_date)
    {
        $f_h_from_date=date('Y-m-d',strtotime('01-'.$f_h_from_date));
        $f_h_to_date=date('Y-m-d',strtotime('01-'.$f_h_to_date));
             
        $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO basic_pfesi_setup(  from_month, to_month,   epf_er, eps, adm_charge, edli, adli_add, esi_min,  esi_er, created_dt, created_ip, created_by) VALUES ('$f_h_from_date', '$f_h_to_date',   '$f_epf_er', '$f_eps', '$f_adm_charge', '$f_edli', '$f_adli_add', '$f_esi_min',   '$f_esi_er', '$a_user_dt', '$a_user_ip', '$a_username')");
        if($result)
        {
          $sql_row=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM basic_pfesi_setup  WHERE del=1 AND from_month='$f_h_from_date' AND to_month='$f_h_to_date' ORDER BY id DESC"));
          $academic_date_ref=$sql_row[0];
        }
    }
    else if(is_numeric($f_academic_date) && $f_h_from_date && $f_h_to_date)
    {
        $f_h_from_date=date('Y-m-d',strtotime('01-'.$f_h_from_date));
        $f_h_to_date=date('Y-m-d',strtotime('01-'.$f_h_to_date));
        $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE basic_pfesi_setup SET
        from_month= "'.$f_h_from_date.'",
        to_month= "'.$f_h_to_date.'", 
        epf_er= "'.$f_epf_er.'",
        eps= "'.$f_eps.'",
        adm_charge= "'.$f_adm_charge.'",
        edli= "'.$f_edli.'",
        adli_add= "'.$f_adli_add.'",
        esi_min= "'.$f_esi_min.'", 
        esi_er= "'.$f_esi_er.'",  
        updated_dt= "'.$a_user_dt.'",
        updated_ip= "'.$a_user_ip.'",
        updated_by= "'.$a_username.'"
        where id = "'.$f_academic_date.'"');
        if($result)
        $academic_date_ref=$f_academic_date;
    }  
  if($result)
  {

  ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful',$academic_date_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
  }
  else
  {

   ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Unsuccessful',$academic_date_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Please try again...</div>';

  }
  }


}
if($academic_date_ref=='')
$academic_date_ref=$_POST['academic_date'];
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}


function daycount($day, $startdate, $enddate) {
$counter=0;
  while($startdate <= $enddate){
    if(strtolower(date("l",$startdate))==$day){
        $counter++;
    }
    $pdate=date ("Y-m-d",$startdate);
    $startdate = strtotime(date ("Y-m-d", strtotime("+1 day ".$pdate)));
}
   return $counter;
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

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
              <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
                <div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                <div class="modal-dialog">
                <div class="modal-content">
                <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                <h4 class="modal-title">Confirm</h4>
                </div>
                <div class="modal-body">

                Are you sure to delete...

                </div>
                <div class="modal-footer">
                <button data-dismiss="modal" class="btn btn-default" type="button">Close</button>
                <input type="hidden" id="confirm" name="confirm" value=""/>
                <button class="btn btn-warning" type="submit" value="Confirm" name="delete" >Confirm</button>
                </div>
                </div>
                </div>
                </div>

              <div class="form-group ">
              <label for="course_name" class="control-label col-sm-2">Select <span class="text-danger" >*</span></label>
              <div class="col-sm-3"><select name="academic_date" id="academic_date" class="form-control" onchange="this.form.submit()" required >
              <option value="">--Select--</option>
              <?PHP
              $last_date_ref='';

              $sql_cat='SELECT * FROM basic_pfesi_setup WHERE del=1  order by from_month DESC';
              $result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
              if($academic_date_ref=='Add New')
              {
              echo "<option value='Add New' selected='selected'>Add New</option>";
              }
              else
              echo "<option value='Add New'>Add New</option>";
              while(($rows_cat = mysqli_fetch_array($result_cat)) != false)
              {
              $id_1=$rows_cat['id'];
              $from_date=$rows_cat['from_month'];
              $to_date=$rows_cat['to_month']; 
              $in_str=date('M Y',strtotime($from_date)).' to '.date('M Y',strtotime($to_date)); 
                  
              if($academic_date_ref==$id_1)
              {
                $ptStr['id']=$rows_cat['id'];     
                $ptStr['epf_er']=$rows_cat['epf_er']; 
                $ptStr['eps']=$rows_cat['eps']; 
                $ptStr['adm_charge']=$rows_cat['adm_charge']; 
                $ptStr['edli']=$rows_cat['edli']; 
                $ptStr['adli_add']=$rows_cat['adli_add']; 
                $ptStr['esi_min']=$rows_cat['esi_min'];  
                $ptStr['esi_er']=$rows_cat['esi_er']; 


                if($from_date && $from_date!='0000-00-00')
                $ptStr['from_date']=date('m-Y',strtotime($from_date));
                else
                $ptStr['from_date']='';

                if($to_date && $to_date!='0000-00-00')
                $ptStr['to_date']=date('m-Y',strtotime($to_date));
                else
                $ptStr['to_date']='';

                echo "<option value='$id_1' selected='selected'>$in_str</option>";
              }
              else
                echo "<option value='$id_1'>$in_str</option>";
              } 

               
              ?>
              </select>
              </div>
              </div>
              <?PHP
              if($academic_date_ref)
              {
              ?>
              <div class="form-group ">
              <label  for="h_from_date" class="control-label col-sm-2">From date<span class="text-danger">*</span>
              </label>
              <div class="col-sm-2">
              <input name="h_from_date" type="text" class="form-control calendar" required id="h_from_date"  maxlength="10" value="<?PHP echo stripslashes($ptStr['from_date'])?>"/>
              </div>
              <label  for="h_to_date" class="control-label col-sm-1">To date<span class="text-danger">*</span>
              </label>
              <div class="col-sm-2">
              <input name="h_to_date" type="text" class="form-control calendar" required id="h_to_date"  maxlength="10" value="<?PHP echo stripslashes($ptStr['to_date'])?>"/>
              </div>
              </div>

               

              <div class="form-group ">
                    <label for="epf_er" class="control-label col-sm-2">EPF Employer % <span class="text-danger">*</span> </label>
                    <div class="col-sm-2">  
                        <input name="epf_er"  onkeyup="validateamount(this)" type="text" class="form-control" id="epf_er" required value="<?PHP echo $ptStr['epf_er']; ?>"  placeholder="3.67"/> 
                    </div>
              </div>

              <div class="form-group ">
                    <label for="eps" class="control-label col-sm-2">EPS % <span class="text-danger">*</span> </label>
                    <div class="col-sm-2">  
                        <input name="eps"  onkeyup="validateamount(this)" type="text" class="form-control" id="eps" required value="<?PHP echo $ptStr['eps']; ?>"   placeholder="8.33"/> 
                    </div>
              </div>

              <div class="form-group ">
                    <label for="adm_charge" class="control-label col-sm-2">Admi. Charge % <span class="text-danger">*</span> </label>
                    <div class="col-sm-2">  
                        <input name="adm_charge"  onkeyup="validateamount(this)" type="text" class="form-control" id="adm_charge" required value="<?PHP echo $ptStr['adm_charge']; ?>"  placeholder="0.65" /> 
                    </div>
              </div>

              <div class="form-group ">
                    <label for="edli" class="control-label col-sm-2">EDLI % <span class="text-danger">*</span> </label>
                    <div class="col-sm-2">  
                        <input name="edli"  onkeyup="validateamount(this)" type="text" class="form-control" id="edli" required value="<?PHP echo $ptStr['edli']; ?>"   placeholder="0.5" /> 
                    </div>
              </div>

              <div class="form-group ">
                    <label for="adli_add" class="control-label col-sm-2">EDLI Ad. Charge % <span class="text-danger">*</span> </label>
                    <div class="col-sm-2">  
                        <input name="adli_add"  onkeyup="validateamount(this)" type="text" class="form-control" id="adli_add" required value="<?PHP echo $ptStr['adli_add']; ?>"   placeholder="0.01" /> 
                    </div>
              </div>
                   
              <div class="form-group ">
                    <label for="esi_min" class="control-label col-sm-2">ESI MIN Grosspay<span class="text-danger">*</span> </label>
                    <div class="col-sm-2">  
                        <input name="esi_min"  onkeyup="validateamount(this)" type="text" class="form-control" id="esi_min" required value="<?PHP echo $ptStr['esi_min']; ?>"  placeholder="4000"  /> 
                    </div>
              </div>
                   
               
                   
              <div class="form-group ">
                    <label for="esi_er" class="control-label col-sm-2">ESI Employer %<span class="text-danger">*</span> </label>
                    <div class="col-sm-2">  
                        <input name="esi_er"  onkeyup="validateamount(this)" type="text" class="form-control" id="esi_er" required value="<?PHP echo $ptStr['esi_er']; ?>"   placeholder="4.75"/> 
                    </div>
              </div>
                  
                  
                  
              


          <div class="form-group"  id="f_status">
                <div class="col-sm-offset-2 col-sm-10">
                    <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>
                    <button class="btn btn-default" type="reset">Reset</button>
									  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                                      </div>
                                  </div>
                                  <?PHP }
                                     echo $report; ?>
                                  </form>
                              </div>

						   </div>
                      </section></div>    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>

<textarea id="hd_category_str" style="display:none;"><?PHP echo htmlentities($final_department_str,ENT_QUOTES) ?></textarea>


   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker']; ?>
   <script>
       
function setDatepicker(frange,trange)
{

$( frange ).datepicker( "remove" );
$( trange ).datepicker( "remove" );

var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$(frange).datepicker({format: "mm-yyyy",	weekStart: 1, minViewMode: 1, autoclose: 1, startView: 0,
endDate: "'"+trval+"'" });
}
else{
  $(frange ).datepicker({format: "mm-yyyy",	weekStart: 1, minViewMode: 1, autoclose: 1, todayHighlight: 0, startView: 0  });
}
if(frval)
{
$(trange).datepicker({format: "mm-yyyy",	weekStart: 1, minViewMode: 1, autoclose: 1, startView: 0,
startDate: "'"+frval+"'"  });
}
else {
  $( trange ).datepicker({ format: "mm-yyyy",	weekStart: 1, minViewMode: 1, autoclose: 1, todayHighlight: 0, startView: 0   });
}


$(frange+", "+trange).change(function(){
var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$( frange ).datepicker( "remove" );
$(frange).datepicker({format: "mm-yyyy",	weekStart: 1, minViewMode: 1, autoclose: 1, startView: 0,
endDate: "'"+trval+"'" });
}
if(frval)
{
$( trange ).datepicker( "remove" );
$(trange).datepicker({format: "mm-yyyy",	weekStart: 1, minViewMode: 1, autoclose: 1, startView: 0,
startDate: "'"+frval+"'"  });
}
});
}

 <?PHP if($academic_date_ref) echo '$(document).ready(function() { setDatepicker("#h_from_date", "#h_to_date") });'; ?>   
       
</script>

  </body>
</html>
