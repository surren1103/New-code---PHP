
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
  document.getElementById("print_btn").style.display='none';
  $("#signupForm").trigger('reset');
  callDays();
}

function callDays()
{

  document.getElementById("odtype_ref").style.display='none';
  document.getElementById("leaveday_ref").style.display='none';
  document.getElementById("todate_ref").style.display='none';
  document.getElementById("session_ref").style.display='none';
  document.getElementById("fromdate_ref").style.display='none';
  document.getElementById("leavetype_ref").style.display='none';
  document.getElementById("dategp_ref").style.display='none';

  var leave_types=document.getElementsByName('leave_types');
  if(leave_types[0].checked==true || leave_types[1].checked==true || leave_types[2].checked==true)
  {
  var odt_count=document.getElementById('odt_count').value;
  var odtchk=0;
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
  if(odtchk==1){
  var leave_day=document.getElementsByName('leave_day');
  document.getElementById("leaveday_ref").style.display='block';
  if(leave_day[0].checked==true)
  {
    document.getElementById("fromdate_txt").innerHTML='Date';
    document.getElementById("todate_ref").style.display='none';
    document.getElementById("session_ref").style.display='block';
    document.getElementById("fromdate_ref").style.display='block';
    document.getElementById("leavetype_ref").style.display='block';
    document.getElementById("dategp_ref").style.display='block';
  }
  else if(leave_day[1].checked==true) {
    document.getElementById("fromdate_txt").innerHTML='From Date';
    document.getElementById("todate_ref").style.display='block';
    document.getElementById("session_ref").style.display='none';
    document.getElementById("fromdate_ref").style.display='block';
    document.getElementById("leavetype_ref").style.display='block';
    document.getElementById("dategp_ref").style.display='block';
  }
  }
  }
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

 function npdate(dateString,dopt)
 {
    var eurDate = dateString.substr(6)+ "-" + dateString.substr(3,2) + "-" + dateString.substr(0,2) ;
    var myDate = new Date(eurDate);
    //add a day to the date
    if(dopt=='n')
    myDate.setDate(myDate.getDate() + 1);
    else
    myDate.setDate(myDate.getDate() - 1);
    var y = myDate.getFullYear(),
    m = myDate.getMonth() + 1, // january is month 0 in javascript
    d = myDate.getDate();
    var pad = function(val) { var str = val.toString(); return (str.length < 2) ? "0" + str : str};
    dateString = [pad(d), pad(m), y ].join("-");
    return dateString;
 }

var leaverequestURL='';
function callformValidation()
{
 document.getElementById("print_btn").style.display='none';
  var leave_day_list=document.getElementsByName("leave_day");
  var leave_session_list=document.getElementsByName("leave_session");
  var leave_type_list=document.getElementsByName('leave_types');
  var from_date=document.getElementById("from_date").value;
  var to_date=document.getElementById("to_date").value;
  var leave_day='', leave_session='',leave_type='';
  for(var i=0; i<leave_day_list.length;i++)
  {
    if(leave_day_list[i].checked==true)
    leave_day=leave_day_list[i].value;
  }
  for(var i=0; i<leave_type_list.length;i++)
  {
    if(leave_type_list[i].checked==true)
    leave_type=leave_type_list[i].value;
  }
  var other_option=1;
  if(leave_day=='lessone')
  {
  for(var i=0; i<leave_session_list.length;i++)
  {
    if(leave_session_list[i].checked==true)
    leave_session=leave_session_list[i].value;
  }
  if(leave_session=='')
  other_option=0;
  }
  else if(to_date=='')
  other_option=0;
  if(leave_day && from_date && other_option==1)
  {
    dataString="leave="+leave_day+"&fdate="+from_date+"&tdate="+to_date+"&leave_type="+leave_type+"&lsession="+leave_session+"&flag=1";
    if(leaverequestURL!=dataString){
      leaverequestURL=dataString;
    document.getElementById("leavetype_ref").innerHTML = '';
    document.getElementById("req_emsg").innerHTML = '';
    document.getElementById("submit_ref").style.display='none';
  $.ajax({
    type: "POST",
    url: "leave_request_more.php",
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
           //callLValid(0,'lop');
         }
       }
 });
}
else
setfromtodate();
}
}


 function generate_lrequest() {
  document.getElementById("req_emsg").innerHTML = '';
  document.getElementById("print_btn").style.display='none';
  //if(elValid()==1)

   var leave_day_list=document.getElementsByName("leave_day");
   var leave_session_list=document.getElementsByName("leave_session");
   var from_date=document.getElementById("from_date").value;
   var to_date=document.getElementById("to_date").value;
   var leave_day='', leave_session='';
   for(var i=0; i<leave_day_list.length;i++)
   {
     if(leave_day_list[i].checked==true)
     leave_day=leave_day_list[i].value;
   }

   var other_option=1;
   if(leave_day=='lessone')
   {
   for(var i=0; i<leave_session_list.length;i++)
   {
     if(leave_session_list[i].checked==true)
     leave_session=leave_session_list[i].value;
   }
   if(leave_session=='')
   other_option=0;
   }
   else if(to_date=='')
   other_option=0;
   if(leave_day && from_date && other_option==1)
   {
     dataString = $("#signupForm").serialize();
     dataString=dataString+"&f_leave="+leave_day+"&f_fdate="+from_date+"&f_tdate="+to_date+"&f_lsession="+leave_session+"&flag=2";
     req_submit_busy(true);
     document.getElementById("req_emsg").innerHTML = req_alert('info', 'Processing...');
   $.ajax({
     type: "POST",
     url: "leave_request_more.php",
     data: dataString,
      cache:false,
      async: false,
      success:function(response_text)
        {
          var response_arr=response_text.split( "^^^^^" );
          if(response_arr[0]==1)
          {
          document.getElementById("print_container").innerHTML = response_arr[1];
          //document.getElementById("print_btn").style.display='block';
          //document.getElementById("submit_ref").style.display='none';
          //document.getElementById("request_form").style.display='none';
          formResets();
          //print_receipt(0);
          // the server answers 1 only after the request and its day rows are saved (staff_leave_lib.php cis_leave_submit)
          document.getElementById("req_emsg").innerHTML = req_alert('success', 'Request raised successfully.');
          }
          else {
          document.getElementById("req_emsg").innerHTML = response_arr[1];
          setTimeout(function(){ req_submit_busy(false); }, 800);
          }
        },
      error:function(xhr)
        {
          var body=xhr.responseText||'';
          var parts=body.split( "^^^^^" );
          document.getElementById("req_emsg").innerHTML = parts.length>1 ? parts[1] : req_alert('danger', 'Could not submit the request. Please reload the page and try again.');
          setTimeout(function(){ req_submit_busy(false); }, 800);
        }
  });
 }
 else {
   document.getElementById("req_emsg").innerHTML=req_alert('danger', 'Please fill all fields...');
 }

 }

 function callLValid(cid,clabel)
 {
   var ava_cl=document.getElementById("ava_cl").value;
   var ava_el=document.getElementById("ava_el").value;
   var min_el=document.getElementById("min_el").value;
   var ava_od=document.getElementById("ava_od").value;
   var t_cl=0, t_el=0, t_od=0, t_lop=0, inc_val=0;
   var leave_dt=document.getElementsByName('leave_dt[]');
   var leave_session=document.getElementsByName('leave_session[]');
   for(var i=0;i<leave_dt.length;i++)
   {
     var leave_type=document.getElementsByName('leave_type_'+i);
     inc_val=1;
     if(leave_session[i].value!='fullday')
     inc_val=0.5;

     for(var j=0;j<leave_type.length;j++)
     {
       if(leave_type[j].checked==true && leave_type[j].value=='CL')
       t_cl+=inc_val;
       else if(leave_type[j].checked==true && leave_type[j].value=='OD')
       t_od+=inc_val;
       else if(leave_type[j].checked==true && leave_type[j].value=='EL')
       {
        var prev_length=$('#leave_type_'+(i-1)+'_el').length;
        var next_length=$('#leave_type_'+(i+1)+'_el').length;

        if(((prev_length==1 && document.getElementById('leave_type_'+(i-1)+'_el').checked==true) || prev_length==0) ||
        ((next_length==1 && document.getElementById('leave_type_'+(i+1)+'_el').checked==true) || next_length==0) )
        t_el+=inc_val;
        else
        document.getElementById('leave_type_'+i+'_lop').checked=true;
       }
       else if(leave_type[j].checked==true && leave_type[j].value=='LOP')
         t_lop+=inc_val;
     }
   }

   inc_val=1;
   if(leave_session[cid].value!='fullday')
   inc_val=0.5;
   if(clabel=='cl' && ava_cl!='Unlimited' && parseFloat(ava_cl)<parseFloat(t_cl))
   {
      document.getElementById('leave_type_'+cid+'_lop').checked=true;
      t_cl-=inc_val;
      t_lop+=inc_val;
   }
   if(clabel=='od' && ava_od!='Unlimited' && parseFloat(ava_od)<parseFloat(t_od))
   {
      document.getElementById('leave_type_'+cid+'_lop').checked=true;
      t_od-=inc_val;
      t_lop+=inc_val;
   }
   if(clabel=='el' && ava_el!='Unlimited' && parseFloat(ava_el)<parseFloat(t_el))
   {
      document.getElementById('leave_type_'+cid+'_lop').checked=true;
      t_el-=inc_val;
      t_lop+=inc_val;
   }

   $('#cl_take').html(t_cl);
   $('#el_take').html(t_el);
   $('#od_take').html(t_od);
   $('#lop_take').html(t_lop);
   $('#total_take').html(t_cl+t_el+t_od+t_lop);

 }


function elValid()
{
var min_el=document.getElementById("min_el").value;
var t_cl=0, t_el=0, t_od=0, t_lop=0;
var leave_dt=document.getElementsByName('leave_dt[]');
var valid_el=1, p_el=0, k=0;
for(var i=0;i<leave_dt.length;i++)
{
if($('#leave_type_'+(i)+'_el').length==1 && document.getElementById('leave_type_'+(i)+'_el').checked==true)
{
  k=i;
  if(p_el!=0)
  k=i-p_el;
 for(var j=0;j<min_el;j++)
 {
   if(($('#leave_type_'+(k)+'_el').length==1 && document.getElementById('leave_type_'+(k)+'_el').checked==false) || $('#leave_type_'+(k)+'_el').length==0)
   valid_el=0;
   k++;
 }
 p_el++;
}
else {
  p_el=0;
}
}
if(valid_el==1)
return 1;
else
return 0;
}
