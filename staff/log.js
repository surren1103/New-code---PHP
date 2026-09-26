// JavaScript Document
/**********************************Ajax********************************/
 
function getXmlHttpRequestObject() {
   if (window.XMLHttpRequest) {
      return new XMLHttpRequest();
   } else if(window.ActiveXObject) {
      return new ActiveXObject("Microsoft.XMLHTTP");
   } else {
      alert("Please upgrade your browser to gain full functionality.");
   }
}
 
//Our XmlHttpRequest object
var AJAXObject = getXmlHttpRequestObject();
var AJAXObject1 = getXmlHttpRequestObject();
 
function ajaxcall(url,functionname){
   if (AJAXObject.readyState == 4 || AJAXObject.readyState == 0) {
      AJAXObject.open("GET", url, true);
      AJAXObject.onreadystatechange = functionname;
      AJAXObject.send(null);
   }
}

document.onkeyup=function(e){
 var e=window.event || e
if(e.keyCode==44)
{
var doc_url=document.URL;

var url="log?flag=1&p_k=true&url="+doc_url;
ajaxcall(url,callPrintScreen);
			
}
}

function print_log(log_details)
{
var doc_url=document.URL;	
var url="log?flag=2&p_k="+log_details+"&url="+doc_url;
ajaxcall(url,callPrintScreen);
}

	 function callPrintScreen(){
   if(AJAXObject.readyState == 4){     
      var SplitOption =AJAXObject.responseText;

	}
}