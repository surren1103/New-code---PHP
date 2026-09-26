$(document).ready(function(){
$("#clear_btn").on('click', function(event) {
  formResets()
});
$("input").on('click, change', function(event) {
  var currentdate='<?PHP echo $current_date ?>', mhidden='<?PHP echo $morning_hidden ?>';
  var from_date=$("#from_date").val();
 // $("#msession").css('display','block');
 /* if(from_date==currentdate && mhidden==1)
  $("#msession").css('display','none');*/
  callformValidation()
});
callDays();
});


function formResets()
{
  document.getElementById("print_btn").style.display='none';
  $("#signupForm").trigger('reset');
  callDays();
}

function callDays()
{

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
function convertTime(from_time)
{
	
var time = from_time;
var hours = Number(time.match(/^(\d+)/)[1]);
var minutes = Number(time.match(/:(\d+)/)[1]);
var AMPM = time.match(/\s(.*)$/)[1];
if(AMPM == "PM" && hours<12) hours = hours+12;
if(AMPM == "AM" && hours==12) hours = hours-12;
var sHours = hours.toString();
var sMinutes = minutes.toString();
if(hours<10) sHours = "0" + sHours;
if(minutes<10) sMinutes = "0" + sMinutes;
var result = (sHours + ":" + sMinutes);
return result;
	}
	
function diffTime(from_date,to_diff)
{
to_time= to_diff.split(":");
toHour=to_time[0];
toMinute=to_time[1];
toTime = toHour * 60 * toMinute;
    if ( toHour*60*60 > 12*60*60) {
     alertMsg=1;	
     }else{
		 alertMsg=0;	 
			 }
return alertMsg;
}
function diffMTime(from_date,to_diff)
{
to_time= to_diff.split(":");
toHour=to_time[0];
toMinute=to_time[1];
toTime = toHour * 60 * toMinute;
    if ( toHour*60*60 > 20*60*60) {
     alertMsg=1;	
     }else{
		 alertMsg=0;	 
			 }
return alertMsg;
}

function callformValidation()
{
	
 document.getElementById("print_btn").style.display='none';
 var from_date1=document.getElementById("from_date").value;
 var to_date1=document.getElementById("from_date").value;
 var from_time=document.getElementById("from_time").value;
 var to_time=document.getElementById("to_time").value;
 from_date = from_date1+" "+from_time;
 to_date = to_date1+" "+to_time;
 
  var purpose_type_list=document.getElementsByName("purpose_type");
  var purpose_type='';
   for(var i=0; i<purpose_type_list.length;i++)
   {
     if(purpose_type_list[i].checked==true)
     purpose_type=purpose_type_list[i].value;
   }

  var other_option=1;

  if(to_date=='')
  other_option=0;
  if(from_date1 && from_time && purpose_type && other_option==1 )
  {  
    dataString="fdate="+from_date+"&tdate="+to_date+"&flag=1";
	console.log(dataString);
    if(leaverequestURL!=dataString){
    leaverequestURL=dataString;
    document.getElementById("leavetype_ref").innerHTML = '';
    document.getElementById("req_emsg").innerHTML = '';
	
    document.getElementById("submit_ref").style.display='none';
    $.ajax({
    type: "POST",
    url: "hostel_out_pass_request_more_v2.php",
    data: dataString,
     cache:false,
     async: false,
     success:function(response_text)
       {
            
           var response_arr=response_text.split( "^^^^^" );		
         		 document.getElementById("leavetype_ref").innerHTML = response_arr[1];
         		 
           if(response_arr[0]==1){
		  
           document.getElementById("submit_ref").style.display='block';
		  // document.getElementById("req_purpose").style.display='block';
           //callLValid(0,'lop');
         }
       }
 });
}
  }

}


 function generate_lrequest() {
  document.getElementById("req_emsg").innerHTML = '';
  document.getElementById("print_btn").style.display='none';

   var from_date1=document.getElementById("from_date").value;
   var to_date1=document.getElementById("from_date").value;
   var from_time=document.getElementById("from_time").value;
   var to_time=document.getElementById("to_time").value;
   from_date = from_date1+" "+from_time;
   to_date = to_date1+" "+to_time;
 
    var purpose_type_list=document.getElementsByName("purpose_type");
	 var purpose_type='';
   for(var i=0; i<purpose_type_list.length;i++)
   {
     if(purpose_type_list[i].checked==true)
     purpose_type=purpose_type_list[i].value;
   }
 if(to_date=='')
   other_option=0;
   if(from_date1 && from_time && purpose_type )
   {
     dataString = $("#signupForm").serialize();
     dataString=dataString+"&f_fdate="+from_date+"&f_tdate="+to_date+"&purpose_type="+purpose_type+"&flag=2";
     document.getElementById("req_emsg").innerHTML = '';
   $.ajax({
     type: "POST",
     url: "hostel_out_pass_request_more_v2.php",
     data: dataString,
      cache:false,
      async: false,
      success:function(response_text)
        {
          var response_arr=response_text.split( "^^^^^" );
          if(response_arr[0]==1)
          {
          //document.getElementById("print_container").innerHTML = response_arr[1];
          //document.getElementById("print_btn").style.display='block';
         document.getElementById("submit_ref").style.display='none';
          //document.getElementById("request_form").style.display='none'
          
          document.getElementById("req_emsg").innerHTML='<div class="alert alert-block alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>Your Out Pass Request Submitted Successfully </div>';
          
          formResets();
		   document.getElementById("req_emsg").innerHTML = response_arr[1];
        //  print_receipt(0);
          }
          else {
          document.getElementById("req_emsg").innerHTML = response_arr[1];
          }
        }
  });
 }
 else {
   document.getElementById("req_emsg").innerHTML='<div class="alert alert-block alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>Please fill all fields... </div>';
 }

 }

 function callLValid(cid,clabel)
 {
   /*var ava_cl=document.getElementById("ava_cl").value;
   var ava_el=document.getElementById("ava_el").value;
   var min_el=document.getElementById("min_el").value;
   var ava_od=document.getElementById("ava_od").value;
   var t_cl=0, t_el=0, t_od=0, t_lop=0, inc_val=0;*/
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
