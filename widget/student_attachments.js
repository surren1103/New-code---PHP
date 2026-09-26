
function callSearchOption()
{
  var sopt=document.getElementsByName('search_by');
  if(sopt[0].checked==true){
    document.getElementById('rollno_search').style.display='block';
    document.getElementById('batch_search').style.display='none';
  }
  else{
    document.getElementById('rollno_search').style.display='none';
    document.getElementById('batch_search').style.display='block';
  }
}

function callstudentDetails()
{
  var sopt=document.getElementsByName('search_by');
  $('#sResult_pane').html('');
  $('#form_details_pane').html('');
  var flag=0, search_str='';
  if(sopt[0].checked==true){
  search_str=$("#search_input").val();
  flag=1;
  }
  else {
    search_str=$("#search_course").val();
    flag=2;
  }
  if(flag>0 && search_str!='')
  {
   $('#sResult_pane').html('<img src="img/loading.gif" width="20" /> Loading...');
  $.ajax({
  type:"GET",
  url:"student_attachments_more.php?search_str="+search_str+"&flag="+flag,
  cache:false,
  success:function(rsponse)
    {
      rsponse_array=rsponse.split("^^^^^")
     $('#sResult_pane').html(rsponse_array[0]);
    $('#form_details_pane').html(rsponse_array[1]);
    add_listner();

    }
  });
  }
}
function getStudent(sid)
{
  $(".btn_result").css("color","#000");
  if(sid!='')
  {
   $("#st_"+sid).css("color","#7AB12C");
   $('#form_details_pane').html('<img src="img/loading.gif" width="20" /> Loading...');
  $.ajax({
  type:"GET",
  url:"student_attachments_more.php?sid="+sid+"&flag=3",
  cache:false,
  success:function(rsponse)
    {
      $('#form_details_pane').html(rsponse);
      add_listner();
    }
  });
  }
}

function add_listner()
{
  var att_id=document.getElementsByName('attachment[]')
  alimit=att_id.length;
  for(var lmt=0;lmt<alimit;lmt++)
  document.getElementById('fattach_'+lmt).addEventListener('change', function handleFileSelect(evt) {

   var files = evt.target.files; // FileList object
   var file_id=this.id;
   var fsplit=file_id.split("_");
   var rowid=fsplit[1];
     // Loop through the FileList and render image files as thumbnails.
      for (var i = 0, f; f = files[i]; i++) {

        var reader = new FileReader();
        // Closure to capture the file information.
        reader.onload = (function(theFile) {
          return function(e) {
            // Render thumbnail.
         document.getElementById("attached_file_"+rowid).value="";
         document.getElementById("attachf_"+rowid).innerHTML="";
         document.getElementById("attachi_"+rowid).innerHTML="";
         document.getElementById("attachd_"+rowid).innerHTML="";
         document.getElementById("progress_"+rowid).style.display="block";
         var file_name="student_attachments_more.php?flag=7&filename="+escape(theFile.name);
         var data= e.target.result;
         var ajax = new XMLHttpRequest();
         ajax.open("POST",file_name,true);
         ajax.upload.onprogress = function(e) {
         if (e.lengthComputable) {
         document.getElementById("progress_"+rowid).max = e.total;
         document.getElementById("progress_"+rowid).value = e.loaded;
         document.getElementById("attachd_"+rowid).innerHTML = Math.floor((e.loaded / e.total) * 100) + '%';
         }
         }
         ajax.upload.onloadstart = function(e) {
         document.getElementById("progress_"+rowid).value = 0;
         document.getElementById("attachd_"+rowid).innerHTML = '0%';
         }
         ajax.setRequestHeader('Content-Type', 'application/upload');
         ajax.send(data);
         ajax.onload = function(e) {
         var response_text=ajax.responseText;
         document.getElementById("progress_"+rowid).style.display="none";
         document.getElementById("attachd_"+rowid).innerHTML="";
         if(response_text==0)
         {
         document.getElementById("attachf_"+rowid).innerHTML="Invalid file format...";
         document.getElementById("fattach_"+rowid).value="";
         document.getElementById("attachi_"+rowid).innerHTML="";
         }
         else if(response_text)
         {
         document.getElementById("attached_file_"+rowid).value=response_text;
         document.getElementById("fattach_"+rowid).value="";
         document.getElementById("attachi_"+rowid).innerHTML="<input type='button' name='Submit' class='btn btn-sm btn-danger' value='Del' onclick='callDelete("+rowid+")'/>";
         document.getElementById("attachf_"+rowid).innerHTML="<a href='files/student_attachment/"+response_text+"' target='_blank'>"+response_text.substring(0,30)+"</a>";
         }
         else {
         document.getElementById("attachi_"+rowid).innerHTML="Try again...";
         }
       }

          };
        })(f);
        // Read in the image file as a data URL.
        reader.readAsDataURL(f);
      }


}, false);
}

function callDelete(rowid) {
document.getElementById("attached_file_"+rowid).value="";
document.getElementById("fattach_"+rowid).value="";
document.getElementById("attachf_"+rowid).innerHTML="";
document.getElementById("attachi_"+rowid).innerHTML="";

}


function getStudent1(sid)
{
  $(".btn_result").css("color","#000");
  if(sid!='')
  {
   $("#st_"+sid).css("color","#7AB12C");
   $('#form_details_pane').html('<img src="img/loading.gif" width="20" /> Loading...');
  $.ajax({
  type:"GET",
  url:"student_attachments_report_more.php?sid="+sid+"&flag=3",
  cache:false,
  success:function(rsponse)
    {
      $('#form_details_pane').html(rsponse);
      add_listner();
    }
  });
  }
}


function callstudentDetails1()
{
  var sopt=document.getElementsByName('search_by');
  $('#sResult_pane').html('');
  $('#form_details_pane').html('');
  var flag=0, search_str='';
  if(sopt[0].checked==true){
  search_str=$("#search_input").val();
  flag=1;
  }
  else {
    search_str=$("#search_course").val();
    flag=2;
  }
  if(flag>0 && search_str!='')
  {
   $('#sResult_pane').html('<img src="img/loading.gif" width="20" /> Loading...');
  $.ajax({
  type:"GET",
  url:"student_attachments_report_more.php?search_str="+search_str+"&flag="+flag,
  cache:false,
  success:function(rsponse)
    {
      rsponse_array=rsponse.split("^^^^^")
     $('#sResult_pane').html(rsponse_array[0]);
    $('#form_details_pane').html(rsponse_array[1]);
    add_listner();

    }
  });
  }
}
