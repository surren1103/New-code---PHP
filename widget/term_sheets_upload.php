<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']!='POST')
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
	<?PHP   echo $basic_style_details_array['basic']; ?>
<style>
.style4 {
	color: #FF0000;
	font-weight: bold;
}


.icon-remove-circle{font-size:17px; color:#333;  float:right; margin: 0px;  position: absolute;    right: 5px; }
.file_list {clear:both; max-width:350px; width:100%; cursor:pointer; color:#FF0000; margin: 3px 5px; padding:3px 20px 3px 10px; border: solid 1px #FFB9B9;  position: relative;  }
.p_panel{	display:none;}
.p_panel .p_box {
	border: 1px solid #CAF2FF;
	padding: 1px;
	position:relative;
	width:200px;
	border-radius: 3px;
	margin: 10px;
	text-align:left;
	float:left;
}
.p_panel .p_bar {
	height:20px;
	border-radius: 3px;
	background-color: #CAF2FF;
	width:1%;
}
.p_panel .p_text {
	top:3px;
	left:50%;
	position:absolute;
	display:inline-block;
	color: #000;
}
.p_panel .p_cancel { float:left; margin: 10px 0px; }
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


    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

      <section class="panel">
       <div class="panel-body">
       <div class="form">
         <div class="form-group ">
             <label for="course_name" class="control-label col-sm-2">Attach Marksheet <span class="text-danger" >*</span></label>
             <div class="col-sm-3">
               <input type="file" name="multiple_upload[]" id="files" multiple class="form-control" />
             </div>
         </div>
         <div class="form-group"  id="f_status">
                  <div class="col-sm-offset-2 col-sm-10">
                    <span id="loading_span"></span>
                  <div class="p_panel" id="srcpanel">
                 <div class="p_box">
                 <div class="p_bar" id="srcbar"></div>
                 <div class="p_text" id="srctext">0%</div> </div>
                 <div class="p_cancel"><a href="#" id="srccancel">Cancel</a></div> </div>
                 <div id="srcoutput"></div>
                 <div id="srcoutputfile"></div>

                 </div>
       </div>
       <div class="form-group ">
           <label class="control-label col-sm-2"> </label>
           <div class="col-sm-8">
             <span class="style4">NOTE:</span><br />
             1. Upload *.gif, *.jpg format file only.<br />
             2. Individual files size should be less than 2 MB.<br />
             3. Sheet should be scanned in 300 dpi, black & white color.<br />
             4. Sheet should not be skew.
           </div>
       </div>



        </div>
       </div>
       </section>
      </form>
      </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>

  <?PHP echo $basic_js_details_array['basic']; ?>
  <script>
  window.onload = function(){
      var actual_filecounter=0, filecounter=0, total_files=0, total_filesize=0, uploaded_filesize=0,picReader;
  	  var files,batch_id='';
      //Check File API support
      if(window.File && window.FileList && window.FileReader)
      {
  		var filesInput = document.getElementById("files");
  		filesInput.addEventListener("change", function(event){
  		files = event.target.files; //FileList object
  		filecounter=0;
  		total_files=0;
  		total_filesize=0;
  		uploaded_filesize=0;
  		actual_filecounter=0;
  		$("#srcoutputfile").html('');
  		$.xhrPool.abortAll();
  		$('#srcbar').width('0%');
  		$('#srctext').html('0%');
  		$("#srcoutput").html('');

  		total_files=files.length;
  		var allow_upload=1;
  		for(var f=0;f<files.length;f++){
  			var fsize = files[f].size;
  			var fname = files[f].name;
  			total_filesize+=fsize
  			fname=fname.substring(fname.indexOf(".")+1).toLowerCase();
  			switch(fname)
  			{
  				case 'jpg':
  				case 'jpeg':
  				case 'gif':
  				break;
  				default:
  				{
  				$("#srcoutput").html('<span id="close_status"><p class="file_list text-danger">Unsupported file type!<i onClick="document.getElementById(\'close_status\').innerHTML=\'\'" class="pull-right icon-remove-circle"> </i><p></span>');
  				clearinputs();
  				$("#srcoutputfile").html('');
  				allow_upload=0;
  				}
  			}
  			if(fsize>10485760)
  			{
  				$("#srcoutput").html('<span id="close_status"><p class="file_list text-danger">File is too big, it should be less than 10 MB.<i onClick="document.getElementById(\'close_status\').innerHTML=\'\'" class="pull-right icon-remove-circle"> </i><p></span>');
  	 			clearinputs();
  				$("#srcoutputfile").html('');
  				allow_upload=0;
  			}
  		}
                       $('#srcpanel').show();
  		     fileUpload() ;


  		 });
      }
     else
  	{
  		$("#srcoutput").html('<span id="close_status"><p class="file_list text-danger">Please upgrade your browser, because your current browser lacks some new features we need!<i onClick="document.getElementById(\'close_status\').innerHTML=\'\'" class="pull-right icon-remove-circle"> </i><p></span>');clearinputs()

  		$("#srcoutputfile").html('');
  	}

      function fileUpload()
      {
       if(filecounter<total_files)
       {
                  var file = files[filecounter];
                  picReader = new FileReader();
                  picReader.onload = (function(theFile) {
                 return function(e) {
  			      //  var fin=(filecounter%1);
  					var file_name="termsheet.php?bid="+batch_id+"&ufilename="+escape(theFile.name);
  					var file_data= e.target.result;
  					$.ajax({
  						beforeSend: function(xhr){
  						xhr.setRequestHeader('Content-Type', 'application/upload');
  						},
  						type:"POST",
  						url:file_name,
  						processData:false,
  						data:file_data,
  						success:function(rsponse)
  						{
  						 var obj = JSON.parse(rsponse);
  						 if(obj[0]==1)
  						 {
                 if(batch_id=='' && obj[1]>0)
                 batch_id=obj[1];
                if(actual_filecounter<total_files){
  						  $("#srcoutput").html('<span id="close_status"><p class="file_list text-danger">'+(actual_filecounter+1)+' files uploaded. <a href="term_sheets_status.php?b='+batch_id+'" target="_blank">Click Here</a> to view the status... <i onClick="document.getElementById(\'close_status\').innerHTML=\'\'" class="pull-right icon-remove-circle"> </i><p></span>');
  						  uploaded_filesize+= files[actual_filecounter].size;
  						  precentage=((uploaded_filesize/total_filesize)*100).toFixed(0)
  						  if(precentage==100)
  						  clearinputs();
  						  $('#srcbar').width(precentage + '%');
  						  $('#srctext').html(precentage + '%');
  						  actual_filecounter++;
  						 }
  						 else
  						 clearinputs();
  						 if(actual_filecounter==total_files) clearinputs();
  						 }
  						 else{
  						$('#srcpanel').css("display","none");
  						$('#files').val('');
  						$("#srcoutput").html('<span id="close_status"><p class="file_list text-danger"><strong>Wrong!</strong> Please try again...<i onClick="document.getElementById(\'close_status\').innerHTML=\'\'" class="pull-right icon-remove-circle"> </i><p></span>');
  						}
  						},
  						error: function (textStatus, errorThrown) {
  						 $("#srcoutputfile").append('<span id="close_status_'+(actual_filecounter)+'"><p class="file_list text-danger"><strong>Wrong!</strong> '+theFile.name+' not upload try again... <i onClick="document.getElementById(\'close_status_'+(actual_filecounter)+'\').innerHTML=\'\'" class="pull-right icon-remove-circle"> </i><p></span>');
  						  actual_filecounter++;
                            if(actual_filecounter>=total_files)
  						  clearinputs();
  						}
  					});
  					};
                  })(file);
                  picReader.readAsDataURL(file);
  			   filecounter++;
  			   setTimeout(fileUpload,3000);
       }
      }
  	function clearinputs()
  	{
  	 $('#srcpanel').css("display","none");
  	 $('#files').val('');
  	 $.xhrPool.abortAll();
  	}
  	$('#srccancel').click(function() {
  	filecounter=total_files;
  	$('#srcpanel').css("display","none");
  	$('#files').val('');
  	$.xhrPool.abortAll();
  	 });

  }

   $(function() {
          $.xhrPool = [];
          $.xhrPool.abortAll = function() {
              $(this).each(function(i, jqXHR) {   //  cycle through list of recorded connection
                  jqXHR.abort();  //  aborts connection
                  $.xhrPool.splice(i, 1); //  removes from list by index
              });
          }
          $.ajaxSetup({
              beforeSend: function(jqXHR) { $.xhrPool.push(jqXHR); }, //  annd connection to list
              complete: function(jqXHR) {
                  var i = $.xhrPool.indexOf(jqXHR);   //  get index for current connection completed
                  if (i > -1) $.xhrPool.splice(i, 1); //  removes from list by index
              }
          });
      });
  </script>
  </body>
</html>
</html>
