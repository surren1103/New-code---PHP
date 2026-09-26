var enoteCount=0;
function call_new_email_notification()
{
$.ajax({
	type:"GET",
	url:"email_notification.php?nc="+(enoteCount++),
	success:function(rsponse)
	{
                if(rsponse=='0' || rsponse=='')
		window.location="logout?status=AC";
		else
                {
                var rsponse_array=rsponse.split('^^^^^');
		$('#header_notification_bar').html(rsponse_array[0]);
                }
	}
});
setTimeout("call_new_email_notification()", 30000);
}
$(document).ready(function() {call_new_email_notification(); });

$(document).ready(function() {
$(document).bind('keydown', function(event) {

    if (event.altKey ) {
        switch (String.fromCharCode(event.which).toLowerCase()) {
		case 'x':
           location.href="logout";
			return false;
            break;
        }
    }
});
}); 

 
 $(document).ready(function(){
 $(".ig-load-icon").fadeOut("slow");
 $( "a" ).on( "click", function() { $(".ig-load-icon").fadeIn(); }); 
 $( ".ig-load-icon" ).on( "click", function() { $(".ig-load-icon").fadeOut(); });
  $( "form" ).submit(function( event ) {  $(".ig-load-icon").fadeIn(); });

 });
//////////////////CallPrinting////////////////////
/* 1 -> print container id, 2 -> hedaer ebale or not, 3 -> Style textarea id */
function callPrintContent(body_data,header_enable,style_id)
{
var html_content='';
if(header_enable==1)
html_content=html_content+document.getElementById("printingHeader").innerHTML;
if(body_data!='')
html_content=html_content+document.getElementById(body_data).innerHTML;
if(html_content!=''){
if(style_id=='')
{
var custom_style='<link href="css/bootstrap.min.css" rel="stylesheet"><link href="assets/font-awesome/css/font-awesome.css" rel="stylesheet" /><link href="assets/simple-line-icons/css/simple-line-icons.css" rel="stylesheet" /><link href="css/style.css" rel="stylesheet"><link href="css/print_style.css?v=1" rel="stylesheet">';
}
else
var custom_style=document.getElementById(style_id).value;

var pwin=window.open('','print_content',"scrollbars=yes");
pwin.document.open();
pwin.document.write('<html>'+custom_style+'<body onload="window.print()">'+html_content+'</body></html>');
pwin.document.close();
setTimeout(function(){},10000);
}

}
