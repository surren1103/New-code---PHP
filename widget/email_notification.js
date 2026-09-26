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
$(document).ready(function() {call_new_email_notification();
document.onkeyup=function(e){resetnoAction();}
document.onreadystatechange = function(){if(document.readyState === 'complete'){$(".pageloader").css("display","none"); $(".page_container").fadeIn(); }};

var w = window,
    d = document,
    e = d.documentElement,
    g = d.getElementsByTagName('body')[0],
    x = w.innerWidth || e.clientWidth || g.clientWidth;
// if(x>767)
// $(".navbar-nav li").btooltip({placement : 'top'});
});
function resetnoAction(){ enoteCount=0;}
function backNavigation(id)
 {
   if(id!='')
   history.go(id);
   else
   history.go(-1);
   return false;
 }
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

/*//////////////////////////////////////////////
////////////Local Search///////////////////////
$(document).ready(function() {

$('#top_notification').fadeIn(200).delay(5000).fadeOut(1500);
$(document).unbind('keypress', 'ctrl+f',function (evt){return false;});
$(document).bind('keydown', function(event) {
    if (event.ctrlKey || event.metaKey) {
        switch (String.fromCharCode(event.which).toLowerCase()) {
		case 'f':
            $('#innersearch').focus();
	    return false;
            break;
        }
    }
});
$('#innersearch').focus(function() { $('#innersearch').css("width","120px");});



});

function doHighlight(bodyText, searchTerm, highlightStartTag, highlightEndTag, searchid)
{
  var newText = "";
  var i = -1;
  var lcSearchTerm = searchTerm.toLowerCase();
  var lcBodyText = bodyText.toLowerCase();
  var scount=0;
  while (bodyText.length > 0) {
    i = lcBodyText.indexOf(lcSearchTerm, i+1);
    if (i < 0) {
      newText += bodyText;
      bodyText = "";
    } else {
      // skip anything inside an HTML tag
      if (bodyText.lastIndexOf(">", i) >= bodyText.lastIndexOf("<", i)) {
        // skip anything inside a <script> block
        if ((lcBodyText.lastIndexOf("/script>", i) >= lcBodyText.lastIndexOf("<script", i)) && (lcBodyText.lastIndexOf("/textarea>", i) >= lcBodyText.lastIndexOf("<textarea", i))) {
          newText += bodyText.substring(0, i) + highlightStartTag+' id="igrapix_isearch_'+scount+'">' + bodyText.substr(i, searchTerm.length) + highlightEndTag;
          scount++;
          bodyText = bodyText.substr(i + searchTerm.length);
          lcBodyText = bodyText.toLowerCase();
          i = -1;
        }
      }
    }
  }
  if(scount>0)
  document.getElementById(searchid).style.background='transparent url("img/search-icon.png") no-repeat scroll 5px 4px';
  else
  document.getElementById(searchid).style.background='#CC0024 url("img/search-icon.png") no-repeat scroll 5px 4px';

  return newText;
}



function highlightSearchTerms(searchText, treatAsPhrase, warnOnFailure, highlightStartTag, highlightEndTag, searchid, selector)
{

  if (treatAsPhrase) {
    searchArray = [searchText];
  } else {
    searchArray = searchText.split(" ");
  }

  if (!document.getElementById(selector) || typeof(document.getElementById(selector).innerHTML) == "undefined") {
    if (warnOnFailure) {
      alert("Sorry, for some reason the text of this page is unavailable. Searching will not work.");
    }
    return false;
  }

  var bodyText = document.getElementById(selector).innerHTML;
  for (var i = 0; i < searchArray.length; i++) {
    bodyText = doHighlight(bodyText, searchArray[i], highlightStartTag, highlightEndTag, searchid);
  }
  document.getElementById(selector).innerHTML = bodyText;
  return true;
}

function searchPrompt(event, searchText, treatAsPhrase, textColor, bgColor, searchid, selector)
{
if(event.keyCode!=13)
{
  clearsearch();
 document.getElementById('innersearch_index').value='0';
}


  if(searchText!='' && searchText){
	 document.getElementById(searchid).style.width='120px';
	  document.getElementById('innersearch_next').style.display='block';
		if(event.keyCode!=13){
  if ((!textColor) || (!bgColor)) {
    highlightStartTag = "";
    highlightEndTag = "";
  } else {
    highlightStartTag = "<datafind style='color:" + textColor + "; background-color:" + bgColor + ";' ";
    highlightEndTag = "</datafind>";
  }
  highlightSearchTerms(searchText, treatAsPhrase, true, highlightStartTag, highlightEndTag, searchid, selector);

  }
 inner_search_goto();
  }
  else
  {
          if(!$("#"+searchid).is(":focus"))
	  document.getElementById(searchid).style.width='30px';
	  document.getElementById('innersearch_next').style.display='none';

  }
}

function clearsearch()
{
var b = document.getElementsByTagName('datafind');

while(b.length) {
    var parent = b[ 0 ].parentNode;
    while( b[ 0 ].firstChild ) {
        parent.insertBefore(  b[ 0 ].firstChild, b[ 0 ] );
    }
     parent.removeChild( b[ 0 ] );
}
}
function inner_search_goto()
{
var sindex=parseInt(document.getElementById('innersearch_index').value);
if(sindex=='')
sindex=0;
var divID='#igrapix_isearch_'+sindex;
if ($(divID).length > 0){
sindex++;
document.getElementById('innersearch_index').value=sindex;
  $('html, body').animate({
        scrollTop: $(divID).offset().top-100
    }, 10);

}
else
document.getElementById('innersearch_index').value=0;
}
*/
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
