function call_search_student()
{
var search_input=$("#search_input").val();
$("#sResult_pane").html('');
$("#form_details_panel").html('');
if(search_input )
{
 $('#sResult_pane').html('<img src="img/loading.gif" width="20" /> Loading...');
$.ajax({
type:"GET",
url:"certificate_generate_more.php?search_input="+search_input+"&flag=1",
cache:false,
success:function(rsponse)
  {
    var rsponse_array=rsponse.split("^^^^^");
   $('#sResult_pane').html(rsponse_array[0]);
   $('#form_details_panel').html(rsponse_array[1]);
  }
});
}
}


function get_certificate_list(s_id,s_id1)
{
$("#form_details_panel").html('');
  $(".btn_result").css("color","#000");
if(s_id!='' && s_id1!='' )
{
 $("#st_"+s_id).css("color","#7AB12C");
 $('#form_details_panel').html('<img src="img/loading.gif" width="20" /> Loading...');
$.ajax({
type:"GET",
url:"certificate_generate_more.php?s_id="+s_id+"&s_id1="+s_id1+"&flag=2",
cache:false,
success:function(rsponse)
  {
   $('#form_details_panel').html(rsponse);
  }
});
}
}


function print_bonafide_certificate()
{
 if(document.getElementById('fee_certificate').value=='')
 {
var content=document.getElementById('form_details_panel').innerHTML;
var pwin=window.open('','print_content',"scrollbars=yes");
      pwin.document.open();
      pwin.document.write('<html><link href="css/bonafide.css" rel="stylesheet" type="text/css" /> <body onload="window.print()">'+content+'</body></html>');
 pwin.document.close();
setTimeout(function(){},10000);
 }
 else
 {


	 var fee_amount=document.getElementById('fee_amount').value;
	 var fee_label=document.getElementById('fee_label').value;
	 var fee_paid=document.getElementById('fee_paid').value;
	 var cid=document.getElementById('cid').value;
	 var ctype=document.getElementById('ctype').value;

	 var url = "certificate_generate_more.php?fee_amount="+fee_amount+"&fee_label="+escape(fee_label)+"&fee_paid="+fee_paid+"&cid="+cid+"&ctype="+ctype+"&flag=3";
		ajaxcall(url,callPrintBonafide);
 }

 }

 function callPrintBonafide(){
   if(AJAXObject.readyState == 4){
      var results =AJAXObject.responseText;
	  document.getElementById('fee_name_label').innerHTML=results;

	  var content=document.getElementById('form_details_panel').innerHTML;
var pwin=window.open('','print_content',"scrollbars=yes");
      pwin.document.open();
      pwin.document.write('<html><link href="css/bonafide.css" rel="stylesheet" type="text/css" /> <body onload="window.print()">'+content+'</body></html>');
 pwin.document.close();
setTimeout(function(){},10000);
   }
}
