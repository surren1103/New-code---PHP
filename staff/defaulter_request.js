
// Messages as Bootstrap 5 alerts: the staff portal loads Bootstrap 5.3, where an alert with the old "fade in" classes (no "show") is fully
// transparent - the acknowledgement was written to the page but could not be seen. text: fixed text only (no user data).
function req_alert(kind, text)
{
  return '<div class="alert alert-'+kind+' alert-dismissible fade show" role="alert">'+text+' <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
}
// Submit stays disabled while a request is being saved, and after a save until the next preview (no second request from a repeated click)
function req_submit_busy(on)
{
  var b=document.querySelector('#submit_ref button');
  if(b) b.disabled=on;
}

function formResets()
{
document.getElementById("print_container").innerHTML = '';
  $("#signupForm").trigger('reset');
document.getElementById("odtype_ref").style.display='none';
document.getElementById("ltype_ref").style.display='none';
document.getElementById("submit_ref").style.display='none';
document.getElementById("leavetype_ref").innerHTML='';
}
function print_receipt(id)
{
 if(id==0)
 setTimeout("print_receipt(1)",3000)
 else
 window.print();
}
function callDays()
{
  document.getElementById("odtype_ref").style.display='none';
  document.getElementById("ltype_ref").style.display='none';
  document.getElementById("submit_ref").style.display='none';
  var leave_opt=document.getElementById('leave_opt').value;
  var leave_apply=document.getElementsByName('leave_apply');
  document.getElementById("leavetype_ref").innerHTML='';
  if(leave_apply[0].checked==true || leave_apply[1].checked==true)
  {
  var odtchk=0;
    if(leave_opt=='a'){
    var leave_types=document.getElementsByName('leave_types');
    document.getElementById("ltype_ref").style.display='block';
    if(leave_types[0].checked==true || leave_types[1].checked==true || leave_types[2].checked==true)
    {
    var odt_count=document.getElementById('odt_count').value;
    if(leave_types[1].checked==true && odt_count>0){
      document.getElementById("odtype_ref").style.display='block';
      var od_types=document.getElementsByName('od_types');
      for(var o=0;o<od_types.length;o++)
      {
        if(od_types[o].checked==true)  odtchk=1;
      }
    }
    else
      odtchk=1;
    }
    }
    else
      odtchk=1;

    if(odtchk==1)
    {
      var leave_day=document.getElementById("leave_day").value;
      var leave_opt=document.getElementById("leave_opt").value;
      var from_date=document.getElementById("from_date").value;
      var to_date=document.getElementById("to_date").value;
      var from_session=document.getElementById("from_session").value;
      var to_session=document.getElementById("to_session").value;
      var leave_apply_list=document.getElementsByName('leave_apply');
      var leave_type='';
      if(leave_opt=='a'){
      var leave_type_list=document.getElementsByName('leave_types');
      for(var i=0; i<leave_type_list.length;i++)
      {
        if(leave_type_list[i].checked==true)
        leave_type=leave_type_list[i].value;
      }
      }
      if(leave_apply && from_date && leave_opt && leave_day)
      {
        dataString="leave="+leave_day+"&fdate="+from_date+"&tdate="+to_date+"&leave_opt="+leave_opt+"&fsession="+from_session+"&tsession="+to_session+"&leave_type="+leave_type+"&flag=1";
        document.getElementById("leavetype_ref").innerHTML = '';
        document.getElementById("req_emsg").innerHTML = '';
        document.getElementById("submit_ref").style.display='none';
      $.ajax({
        type: "POST",
        url: "defaulter_request_more.php",
        data: dataString,
         cache:false,
         async: false,
         success:function(response_text)
           {
               var response_arr=response_text.split( "^^^^^" );
               document.getElementById("leavetype_ref").innerHTML = response_arr[1];
               if(response_arr[0]==1){
               document.getElementById("submit_ref").style.display='block';
               req_submit_busy(false);
             }
           }
     });
    }
    }
  }
}


function generate_lrequest() {

 document.getElementById("req_emsg").innerHTML = '';
 document.getElementById("print_btn").style.display='none';

    dataString = $("#signupForm").serialize();
    dataString=dataString+"&flag=2";
    req_submit_busy(true);
    document.getElementById("req_emsg").innerHTML = req_alert('info', 'Processing...');
  $.ajax({
    type: "POST",
    url: "defaulter_request_more.php",
    data: dataString,
     cache:false,
     async: false,
     success:function(response_text)
       {
         var response_arr=response_text.split( "^^^^^" );
         if(response_arr[0]==1)
         {
         formResets();
         document.getElementById("print_container").innerHTML = response_arr[1];
         //document.getElementById("print_btn").style.display='block';
         document.getElementById("submit_ref").style.display='none';
         //document.getElementById("request_form").style.display='none';
         //print_receipt(0);
         // the server answers 1 only after the request and its day rows are saved (staff_postleave_lib.php cis_pl_submit)
         document.getElementById("req_emsg").innerHTML = req_alert('success', 'Request raised successfully.');
         }
         else {
         document.getElementById("req_emsg").innerHTML = response_arr[1];
         setTimeout(function(){ req_submit_busy(false); }, 800);
         }
       },
     error:function(xhr)
       {
         var parts=(xhr.responseText||'').split( "^^^^^" );
         document.getElementById("req_emsg").innerHTML = parts.length>1 ? parts[1] : req_alert('danger', 'Could not submit the request. Please reload the page and try again.');
         setTimeout(function(){ req_submit_busy(false); }, 800);
       }
 });



}
function callReceipt(id)
{
  if(id){
  dataString="id="+id+"&flag=3";
  $.ajax({
    type: "POST",
    url: "defaulter_request_more.php",
    data: dataString,
     cache:false,
     async: false,
     success:function(response_text)
       {
         var response_arr=response_text.split( "^^^^^" );
         if(response_arr[0]==1)
         {
         document.getElementById("print_container").innerHTML = response_arr[1];
         //print_receipt(0);
         }
       }
 });
 }

}
