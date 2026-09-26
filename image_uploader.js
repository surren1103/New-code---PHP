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
////////////////////Image Upload////////////////////////////
function CalImageUpload()
{

  window.open('image_uploader.php','welcome','width=599,height=120,left=300px, top=350px,menubar=no,status=no,location=no,toolbar=no,scrollbars=no');
}
///////////////////////Remove Image///////////////////////////////
function callRemove(image_id)
{
var r=confirm("Confirm to remove photo!");
if (r==true)
  {
var url = "./image_remove.php?image_id="+image_id;
   ajaxcall(url,checkGenerate);
     }
else
  {
  
  }
}
function checkGenerate(){
   if(AJAXObject.readyState == 4){     
      var SplitOption =AJAXObject.responseText;
	  //var array_return = new Array();
	  var array_return = SplitOption.split( "^" );
		document.getElementById('page_refresh').innerHTML=array_return[0];
	  
   }
}


function callRemoveAll()
{
var r=confirm("Confirm Clear All photos!");
if (r==true)
  {
  callRemove_All();
  }
else
  {
  
  }
}


function callRemove_All()
{
 var url = "./image_remove_all.php";
   ajaxcall(url,checkGenerate_All);
}
function checkGenerate_All(){
   if(AJAXObject.readyState == 4){     
      var SplitOption =AJAXObject.responseText;
	  //var array_return = new Array();
	  var array_return = SplitOption.split( "^" );
	  
	document.getElementById('page_refresh').innerHTML=array_return[0];

	  
   }
}
function call_gallery_expand()
{


if(document.getElementById('right_gallery_check').checked==true)
{
document.getElementById('rightGalleryDiv').style.display='none';
document.getElementById('right_gallery_check').checked=false;
document.getElementById("right_gallery_check").className = "icon-chevron-left";
}
else
{
document.getElementById('rightGalleryDiv').style.display='block';	
document.getElementById('right_gallery_check').checked=true;
document.getElementById("right_gallery_check").className = "icon-chevron-right";
}

}
$(document).ready(function() {
if($('textarea').length > 0)
$('#rightGallery').css('display','block');
});