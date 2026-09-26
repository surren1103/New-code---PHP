<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
  if($_POST['Submit']=='Update')
  {

    $journal_ref_id=$_POST['journal_ref_id'];
    $journal_title=$_POST['journal_title'];
    $short_title=$_POST['short_title'];
    $j_about=$_POST['j_about'];
    $j_volume=$_POST['j_volume'];
   $j_issue=$_POST['j_issue'];
    $j_editor=$_POST['j_editor'];
    $j_edit_team=$_POST['j_edit_team'];
    $hd_j_up_file = $_POST['hd_j_up_file'];
   
$j_up_file_list = addslashes(implode(',', $hd_j_up_file));//combine 
    $hd_j_cover_pic = $_POST['hd_j_cover_pic'];
    
    
 /*********combine from and to date*************/
if($j_issue!=''){
$date_temp=explode(' to ',$j_issue);
$from_date=$date_temp[0];
$to_date=$date_temp[1];
$j_from_date=date('Y-m-d',strtotime($from_date));
$j_to_date=date('Y-m-d',strtotime($to_date));
}         

    $journal_ref_id=addslashes($journal_ref_id);
    $journal_title=addslashes($journal_title);
    $short_title=addslashes($short_title);
    $j_about=addslashes($j_about);
    $j_volume=addslashes($j_volume);
    $j_editor=addslashes($j_editor);
    $j_edit_team=addslashes($j_edit_team);

 
   if($j_issue!=''){
$date_temp=explode(' to ',$j_issue);
$from_date=$date_temp[0];
$to_date=$date_temp[1];
$from_date=date('Y-m-d',strtotime($from_date));
$to_date=date('Y-m-d',strtotime($to_date));
}

  $insert_query="INSERT INTO journal_tb(journal_ref_id,journal_title,short_title,j_about,j_volume,j_issue_from,j_issue_to,j_editor,j_edit_team,j_up_file,j_cover_pic,created_dt, created_ip, created_by) VALUES ('$journal_ref_id','$journal_title','$short_title','$j_about','$j_volume','$j_from_date','$j_to_date','$j_editor','$j_edit_team','$j_up_file_list','$hd_j_cover_pic','$a_user_dt', '$a_user_ip', '$a_username')";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $insert_query);
  if($result)
  {

  ////////////Update Log///////////////
  $log_object=array($url_ref,'Add','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are added...</div>';

  $sql_section='SELECT id FROM journal_tb WHERE journal_ref_id="'.$journal_ref_id.'"  AND created_dt="'.$a_user_dt.'"  AND created_ip="'.$a_user_ip.'"  AND created_by="'.$a_username.'"  AND del=1';
  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
  $row_section=mysqli_fetch_array($result_section);
  $r_id=$row_section['id'];

  if($r_id)
  {
 

  $j_art_type=$_POST['j_art_type'];
  $j_art_title=$_POST['j_art_title'];
  $j_art_author=$_POST['j_art_author'];
  $j_art_team=$_POST['j_art_team'];
 

  for($x=0;$x<sizeof($j_art_type);$x++)
  {
  $j_art_type[$x]=addslashes($j_art_type[$x]);
  $j_art_title[$x]=addslashes($j_art_title[$x]);
  $j_art_author[$x]=addslashes($j_art_author[$x]);
  $j_art_team[$x]=addslashes($j_art_team[$x]);
    $j_art_file =addslashes($_POST['hd_j_art_file_'.$x]);
 
  if($prgm_name[$x] || $j_art_title[$x] || $j_art_author[$x])
  {
  $sql_insert="INSERT INTO  journal_related_tb(journal_id, j_art_type, j_art_title, j_art_author, j_art_team, j_art_file,  created_dt, created_ip, created_by)values('$r_id', '$j_art_type[$x]', '$j_art_title[$x]', '$j_art_author[$x]', '$j_art_team[$x]', '$j_art_file', '$a_user_dt', '$a_user_ip', '$a_username')";
  mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_insert);
  }
  }
  }
  }
  }
  else
  {

   ////////////Update Log///////////////
  $log_object=array($url_ref,'Add','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Register number Already Exist...</div>';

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

function generate_pin( $length = 4 ) {
$chars = "0123456789";
$password = substr( str_shuffle( $chars ), 0, $length );
if(strlen($password)==$length)
return $password;
else
generate_pin( $length );
}

$staff_dropdown_details='';
 $sql_cat="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) ORDER BY staff_id ASC";

  $result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
  while(($rows_cat = mysqli_fetch_array($result_cat)) !=false)
  {

        $d_cat_id=$rows_cat['id'];
  			$d_cat_staff_id=$rows_cat['staff_id'];
  			$d_cat_staff_title=$rows_cat['staff_title'];
  			$d_cat_staff_name=$rows_cat['staff_name'];
  			$d_cat_staff_initial=$rows_cat['staff_initial'];
				if($d_cat_staff_title)$d_cat_staff_title.='.';
  			$d_cat_staff_name=stripslashes(trim($d_cat_staff_title.$d_cat_staff_name.' '.$d_cat_staff_initial.' ' .'|'.' '.$d_cat_staff_id));
  	$staff_dropdown_details.='<option value='.$d_cat_id.' >'.htmlentities($d_cat_staff_name,ENT_QUOTES).'</option>';
  }
                                
   $temp_dropdown_details='';
$sql_section='SELECT * FROM  edu_setup_tb WHERE category="Article Type"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
		$s_id=$row_section['id'];
		$category_name=$row_section['category_name'];
		$category_sname=$row_section['category_sname'];
		$category_name=stripslashes($category_name);
		$category_sname=stripslashes($category_sname);
		$temp_dropdown_details.='<option value='.$s_id.' >'.htmlentities($category_name,ENT_QUOTES).'</option>';
}                             
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['date_range']; ?>
      <style>
      .student_container > .panel.r1 {
    min-height: 1000px;
}

        .attach_img{ position:relative; float:left;width:80px; height:80px; border:solid 1px #ccc; margin:3px; padding:10px; }
        .attach_img .a_remove { position: absolute; top:1px; right:1px; color:#fff; background:#4d4d4d; padding:0 5px; font-size:10px; cursor:pointer; }
        .attach_img img{ width:60px; height:60px; }    
      </style>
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

                  <div class="col-sm-12">
        <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
        <div class="row">
        <?PHP ////////////////////////////////Admission ////////////////////////////// ?>
        <div class="col-sm-12 student_container">
        <section class="panel r1">
        <header class="panel-heading">
       Journal
        </header>
        <div class="col-sm-6">
        <div class="form">
        <div class="form-group ">
        <label for="journal_ref_id" class="control-label col-sm-4">
            Journal Ref ID
        </label>
        <div class="col-sm-7">
          <input class="form-control" id="journal_ref_id" name="journal_ref_id" maxlength="20"  type="text"   />
        </div>
        </div>

        <div class="form-group ">
        <label for="journal_title" class="control-label col-sm-4">
            Journal Title
        </label>
        <div class="col-sm-7">
          <input class="form-control" id="journal_title" name="journal_title" maxlength="25"   type="text"  />
        </div>
        </div>
         <div class="form-group ">
        <label for="short_title" class="control-label col-sm-4">
            Journal Short Title
        </label>
        <div class="col-sm-7">
          <input class="form-control" id="short_title" name="short_title" maxlength="25"   type="text"  />
        </div>
        </div>
         <div class="form-group ">
                    <label for="j_about" class="control-label col-sm-4">About Journal <span class="text-danger">*</span></label>
                    <div class="col-sm-8"><textarea name="j_about" class="form-control" rows="5"  id="elm2" required></textarea>
                    </div>
                </div>
       
         <div class="form-group ">
        <label for="j_volume " class="control-label col-sm-4">
            Journal Volume </label>
        <div class="col-sm-2">
          <input class="form-control" id="j_volume" name="j_volume" maxlength="5"   type="text"  />
        </div>
        </div>

      <div class="form-group ">
                     	<label for="i_from_to_date" class="control-label col-sm-4">Journal Issue<span class="text-danger" >*</span></label>
                     	<div class="col-sm-4"> 
                            <input name="j_issue" type="text"  class="form-control daterange_picker"  id="j_issue"  required value="<?PHP  echo date('d-m-Y').' to '.date('d-m-Y'); ?>" autocomplete="off"   />
                       	</div>
                    </div>
        <div class="form-group ">
        <label for="j_editor" class="control-label col-sm-4">
         Journal Editor<span class="text-danger" >*</span>
        </label>
         <div class="col-sm-3">
						<select name="j_editor" id="j_editor" class="form-control " style="width:250px;"  required>
	                     <option value="" >--Select--</option>
                                <?PHP 
                                    $sql_cat="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) ORDER BY staff_id ASC";
  $result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
  while(($rows_cat = mysqli_fetch_array($result_cat)) !=false)
  {

        $d_cat_id=$rows_cat['id'];
  			$d_cat_staff_id=$rows_cat['staff_id'];
  			$d_cat_staff_title=$rows_cat['staff_title'];
  			$d_cat_staff_name=$rows_cat['staff_name'];
  			$d_cat_staff_initial=$rows_cat['staff_initial'];
				if($d_cat_staff_title)$d_cat_staff_title.='.';
  			$d_cat_staff_name=stripslashes(trim($d_cat_staff_title.$d_cat_staff_name.' '.$d_cat_staff_initial.' ' .'|'.' '.$d_cat_staff_id));
  			 echo "<option value='$d_cat_id' >".htmlentities($d_cat_staff_name,ENT_QUOTES)."</option>";
                                    $req_str.="<option value='$d_cat_id' >".htmlentities($d_cat_staff_name,ENT_QUOTES)."</option>";
                                }
                                ?>
                            </select>
                             </div>
                    </div>
         <div class="form-group ">
        <label for="j_edit_team" class="control-label col-sm-4">
           Journal Editorial Team
        </label>
        <div class="col-sm-7">
     <textarea name="j_edit_team" class="form-control" id="j_edit_team"></textarea>
        </div>
        </div>
           <div class="form-group ">
                    <label for="j_up_file" class="control-label col-sm-4">Journal Upload
</label>
                    <div class="col-sm-7">
                    <input name="tattach" type="file" class="form-control multi_upload" id="j_up_file"  multiple="true"  /><span id="progress_j_up_file" ></span><span id="panel_j_up_file"></span>
                    </div>
                </div>
        <div class="form-group ">
                    <label for="j_cover_pic" class="control-label col-sm-4">Journal Cover Page Upload
</label>
                    <div class="col-sm-7">
                    <input name="tattach" type="file" class="form-control single_upload" id="j_cover_pic"  /><span id="progress_j_cover_pic"></span><span id="panel_j_cover_pic"></span>
                    </div>
                </div>
          </div>
          </div>
          </section>
          </div>

        </div>
        
        <div class="row">
          <?PHP ////////////////////////////////Mark Sheet ////////////////////////////// ?>
          <div class="col-sm-12 student_container2">
          <section class="panel">
          <header class="panel-heading">
          Journal Articles
          </header>
            <div class="col-sm-12">
          <div class="form">
          <div class="form-group ">
            <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="articleTable">
             <tr bgcolor="#CCCCCC">
             <td width="5%" >S.No.</td>
             <td width="20%" > Article Type</td>
             <td width="30%" > Article Title</td>
             <td width="15%"  nowrap> Article Author</td>
             <td width="15%"  nowrap>Article Team</td>
             <td width="15%"  nowrap>Article Upload</td>
             </tr>
             <tr>
             <td height="30" valign="middle" nowrap="nowrap">1</td>
             <td valign="middle" nowrap="nowrap"><select name="j_art_type[]" id="j_art_type[]" class="form-control"><option value="">--Sel--</option><?PHP echo $temp_dropdown_details; ?></select></td>
             <td valign="middle" nowrap="nowrap"><input name="j_art_title[]" id="j_art_title[]" class="form-control" type="text" maxlength="155" /></td>
             <td valign="middle" nowrap="nowrap"><select name="j_art_author[]" id="j_art_author[]" class="form-control"><option value="">--Sel--</option><?PHP echo $staff_dropdown_details; ?></select></td>
             <td valign="middle" nowrap="nowrap"><textarea name="j_art_team[]" id="j_art_team[]" class="form-control"></textarea></td>
             <td valign="middle" nowrap="nowrap"> <input type="file" name="tattach" id="j_art_file_0" class="form-control single_pdf_upload" /><span id="progress_j_art_file_0"></span></td>
              <td id="panel_j_art_file_0"></td>
               </tr>
           </table>

          <div class="col-sm-12 text-right">
            <input name="button3" type="button" class="btn btn-sm btn-info" onclick="addNewRow()" value="+" />
          </div>
          </div>



          <div class="form-group ">
          <label  class="control-label col-sm-5">
          </label>
          </div>

          </div>
          </div>
          </section>
          </div>

            
        </div>
        <div class="row">

          <div class="col-sm-12">
          <section class="panel">
          <div class="col-sm-offset-2 col-sm-10 padding-tb15">
                <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Update">Save</button>
                <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
          </div>
          </section>
          </div>
        </div>
        <input type="hidden" id="e_hd_article" value="<?PHP echo $temp_dropdown_details ?> "/> 
         <input type="hidden" id="e_hd_staff"  value="<?PHP echo $staff_dropdown_details ?> "/>
        </form>
        
  </div>
  <?PHP   echo $report ?>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span>
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'].$basic_js_details_array['text_editor'].$basic_js_details_array['date_range']; ?>
 <script src="js/fileUploader.js"></script>
   <script>
   $(function() {
    /***from & to combine******/ 
    $('#j_issue').daterangepicker({
    });
    callFileUploaderInit();

 });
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
       
      function addNewRow()
{
	var tbl = document.getElementById('articleTable');
	var lastRow = tbl.rows.length;
	var iteration = lastRow;
	var row = tbl.insertRow(lastRow);
	row.style.verticalAlign ='top';
	row.style.height ='30px';

	var i=iteration-1;
	var cellTwo = row.insertCell(0);
	cellTwo.innerHTML = iteration;

var cellTwo = row.insertCell(1);
	cellTwo.innerHTML='<select name="j_art_type[]" id="j_art_type[]" class="form-control edu_select"><option value="">--Sel--</option>'+document.getElementById('e_hd_article').value+'</select>';

  var cellTwo = row.insertCell(2);
cellTwo.innerHTML='<input name="j_art_title[]" id="j_art_title[]" class="form-control" type="text"  maxlength="155" />';

var cellTwo = row.insertCell(3);
cellTwo.innerHTML='<select name="j_art_author[]" id="j_art_author[]" class="form-control edu_select"><option value="">--Sel--</option>'+document.getElementById('e_hd_staff').value+'</select>';


  var cellTwo = row.insertCell(4);
  cellTwo.innerHTML='<textarea name="j_art_team[]" id="j_art_team[]" class="form-control" ></textarea>';

 var cellTwo = row.insertCell(5);
    cellTwo.innerHTML = '<input type="file" name="tattach" id="j_art_file_' + i + '" class="form-control single_pdf_upload" /><span id="progress_j_art_file_' + i + '"></span>';
    
  var cellTwo = row.insertCell(6);
    cellTwo.id='panel_j_art_file_' + i;
    cellTwo.innerHTML = '';
    
      callFileautoUploaderPDF('j_art_file_'+i,'single');

} 
       
           
        function callFileUploaderInit() { 
            $( ".single_upload" ).each(function( index ) {
              var fId = $( this ).attr('id');
              callFileautoUploader(fId,'single');
            });
             $( ".single_pdf_upload" ).each(function( index ) {
              var fId = $( this ).attr('id');
              callFileautoUploaderPDF(fId,'single');
            });
         /*   $( ".multi_upload" ).each(function( index ) {
              var fId = $( this ).attr('id');
              callFileautoUploader(fId,'multi');
            });*/
          //  callFileautoUploader1("mattach",'multi')
            callFileautoUploaderPDF('j_up_file','multiple');
            //callFileautoUploaderPDF(fId,'single');

        }
        function callFileUploaderRemove(fId) {
            $('#' + fId).remove();
        }
        function callFileautoUploader(fId,ftype) {

        $('#' + fId).change(function () {

        $(this).simpleUpload("journal_upload_more.php", {

            allowedExts: ["jpg", "jpeg", "png", "gif" ], 
            maxFileSize: 51000000, //5MB in bytes 
            data: {   flag: 2  },
            start: function (file) { 
                $('#progress_' + fId).html(""); 
            }, 
            progress: function (progress) { 
                if(progress<100)
                $('#progress_' + fId).html("<p class='text-loading'>Uploading: " + Math.round(progress) + "%</p>");
                else
                $('#progress_' + fId).html("<p class='text-loading'>Loading...</p>");
            }, 
            success: function (data) { 
                $('#progress_' + fId).html("");
                var fid = 'success_' + parseInt(Math.random() * (99999 - 10001) + 10001);
                if (data.success == true) {    
                    var tdata = ' <div id="' +fid+ '" class="attach_img" >' +
                     '<input type="hidden" name="hd_' +fId + (ftype=='single'?'':'[]')+ '" value="' + data.fileUrl+ '" /> ' +
                     '<span class="a_remove" onclick="callRemoveWGI(\'' + fid + '\')"><i class="icon-remove"></i></span>' +
                     '<img src="files/journal/' + data.fileUrl+ '"  width="120px" height="120px" />' +
                     '</div>'; 
                    if(ftype=='single') 
                        $('#panel_' + fId).html(tdata); 
                    else
                        $('#panel_' + fId).append(tdata);  
                  } else if (data.success == false) {
                      var tdata='<div id="' + fid + '" class="template-gallery"><span style="color:#FF0000;">' + data.error + ": " + data.message + " <a href='#' onclick='callFileUploaderRemove(\"" + fid + "\")'>Clear</a></span></div>";
                      if(ftype=='single') 
                        $('#panel_' + fId).html(tdata); 
                      else
                        $('#panel_' + fId).append(tdata);
                }
            }, 
            error: function (error) {  
                 var fid = 'error_' + parseInt(Math.random() * (99999 - 10001) + 10001);
                 var tdata='<div id="' + fid + '" class="template-gallery"><span style="color:#FF0000;">' + error.name + ": " + error.message + " <a href='#' onclick='callFileUploaderRemove(\"" + fid + "\")'>Clear</a></span></div>";
                 if(ftype=='single') 
                    $('#panel_' + fId).html(tdata); 
                 else
                    $('#panel_' + fId).append(tdata); 
            } 
        }); 
    });
}

function callRemoveWGI(gid) {
            $('#' + gid).remove();
        }

        function callFileautoUploaderPDF(fId,ftype) {

        $('#' + fId).change(function () {

        $(this).simpleUpload("journal_upload_more.php", {

            allowedExts: ["doc", "docx", "pdf" ], 
            maxFileSize: 5242881, //5MB in bytes 
            data: {   flag: 3  },
            start: function (file) { 
                $('#progress_' + fId).html(""); 
            }, 
            progress: function (progress) { 
                if(progress<100)
                $('#progress_' + fId).html("<p class='text-loading'>Uploading: " + Math.round(progress) + "%</p>");
                else
                $('#progress_' + fId).html("<p class='text-loading'>Loading...</p>");
            }, 
            success: function (data) { 
                $('#progress_' + fId).html("");
                var fid = 'success_' + parseInt(Math.random() * (99999 - 10001) + 10001);
                if (data.success == true) {    
                    var tdata = ' <div id="' +fid+ '" class="attach_img" >' +
                     '<input type="hidden" name="hd_' +fId + (ftype=='single'?'':'[]')+ '" value="' + data.fileUrl+ '" /> ' +
                     '<a href="files/journal/' + data.fileUrl+ '" target="_blank" >Click Here <br> to view file</a>' +
                     '<span class="a_remove" onclick="callFileUploaderRemove(\'' + fid + '\')"><i class="icon-remove">remove</i></span>' +
                     '</div>'; 
                    if(ftype=='single') 
                        $('#panel_' + fId).html(tdata); 
                    else
                        $('#panel_' + fId).append(tdata);  
                  } else if (data.success == false) {
                      var tdata='<div id="' + fid + '" class="template-gallery"><span style="color:#FF0000;">' + data.error + ": " + data.message + " <a href='#' onclick='callFileUploaderRemove(\"" + fid + "\")'>Clear</a></span></div>";
                      if(ftype=='single') 
                        $('#panel_' + fId).html(tdata); 
                      else
                        $('#panel_' + fId).append(tdata);
                }
            }, 
            error: function (error) { 
                 $('#progress_' + fId).html("");
                 var fid = 'error_' + parseInt(Math.random() * (99999 - 10001) + 10001);
                 var tdata='<div id="' + fid + '" class="template-gallery"><span style="color:#FF0000;">' + error.name + ": " + error.message + " <a href='#' onclick='callFileUploaderRemove(\"" + fid + "\")'>Clear</a></span></div>";
                 if(ftype=='single') 
                    $('#panel_' + fId).html(tdata); 
                 else
                    $('#panel_' + fId).append(tdata); 
            } 
        }); 
    });
}  
   </script>
  </body>
</html>