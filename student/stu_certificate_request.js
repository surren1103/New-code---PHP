$(document).ready(function(){
$("#clear_btn").on('click', function(event) {
  formResets()
});
});


function formResets()
{
  document.getElementById("print_btn").style.display='none';
  $("#signupForm").trigger('reset');
  getCategory(0);
}


function print_receipt(id)
{
 if(id==0)
 setTimeout("print_receipt(1)",3000)
 else
 window.print();
}


function getCategory(t_id)
{
 document.getElementById("req_emsg").innerHTML = '';
 document.getElementById("print_btn").style.display='none';
  var category=document.getElementsByName('category');
  $('.subcat_list').css('display','none');
  $('#submit_ref').css('display','none');
  var category_ref=0;
  var scategory_ref=0;
  for(var i=0;i<category.length;i++){
    if(category[i].checked==true)
    {
      var category_ref=category[i].value;
      break;
    }
  }
  if(category_ref>0)
  {
    $('#catcon_'+category_ref).css('display','block');
    var subcategory=document.getElementsByName('subcategory_'+category_ref);
    if(t_id>0)
    {
    for(var i=0;i<subcategory.length;i++){
      if(subcategory[i].checked==true)
      {
        var scategory_ref=subcategory[i].value;
        break;
      }
    }
	 
	 if(t_id==3)
	 {
		scategory_ref=0;
		var pclist=document.getElementsByName('pc_list[]');
		for(var i=0;i<pclist.length;i++){
         if(pclist[i].checked==true)
         {
            var scategory_ref=pclist[i].value;
            break;
         }
        } 
	 }
	 
    if(scategory_ref>0)
    {
		 
     $('#submit_ref').css('display','block');
    }
    }
    else{
    for(var i=0;i<subcategory.length;i++){
      subcategory[i].checked=false;
    }
  }
  }
if(t_id==2)
{
if(category_ref>0 && scategory_ref>0)
{

  dataString = $("#signupForm").serialize();
  dataString=dataString+"&cat="+category_ref+"&scat="+scategory_ref+"&flag=1";
 $.ajax({
  type: "POST",
  url: "stu_certificate_request_more.php",
  data: dataString,
   cache:false,
   async: false,
   success:function(response_text)
     {
       var response_arr=response_text.split( "^^^^^" );
       if(response_arr[0]==1)
       {
           document.getElementById("req_emsg").innerHTML='<div class="alert alert-block alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>Your Request submitted successfully </div>';
       document.getElementById("print_container").innerHTML = response_arr[1];
       formResets();
       print_receipt(0);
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

}



 function generate_lrequest() {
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
     document.getElementById("req_emsg").innerHTML = '';
   $.ajax({
     type: "POST",
     url: "stu_leave_request_more.php",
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
          print_receipt(0);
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
