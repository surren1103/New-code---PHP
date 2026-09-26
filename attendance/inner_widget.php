<?PHP 

  function inner_widget($widget_case)
  {
 

    			$slider_widget=' 
<ul class="web-slider">';
$active=' active ';
$query2="SELECT * FROM slider_animation_tb  where  del!=0 AND  widget_enable=1 ORDER BY order_no ASC" ;
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query2);
$counter=0;
$ref_interval_sec=60;
while(($rows = mysqli_fetch_array($result)) != false)
{
$a_image_enable = $rows['image_enable']; 
$a_attach = $rows['image_name']; 
$object_type = $rows['object_type']; 
$i_content_enable= $rows['content_enable']; 
$i_fore_color= $rows['fore_color']; 
$i_bg_color= $rows['bg_color'];  
$i_content_message= $rows['content_message'];  
$i_content_title= $rows['content_title'];  
$i_content_link= $rows['content_link'];   
$ref_interval_sec= $rows['interval_sec']; 
$i_content_message_details='';
if($i_content_title)
{
if($i_fore_color)
$i_fore_color='style="color:#'.$i_fore_color.';"';

$i_content_title='<h1 class="ig-animation" '.$i_fore_color.'>'.stripslashes($i_content_title).'</h1>';
}
$i_content_link_ref=array();
if($i_content_link)
{
$i_content_link_ref[0]='<a href="'.$i_content_link.'" >';
$i_content_link_ref[1]='</a>';
}

if($a_attach!='' && $a_image_enable==1)
{
if($i_content_enable==1)
{
if($i_bg_color)
{
$hex = str_replace("#", "", $i_bg_color);
if(strlen($hex) == 3) {
      $r = hexdec(substr($hex,0,1).substr($hex,0,1));
      $g = hexdec(substr($hex,1,1).substr($hex,1,1));
      $b = hexdec(substr($hex,2,1).substr($hex,2,1));
} else {
      $r = hexdec(substr($hex,0,2));
      $g = hexdec(substr($hex,2,2));
      $b = hexdec(substr($hex,4,2));
} 
$i_bg_color=' background-color:rgba('.$r.','.$g.','.$b.',0.8);';
} 
}
$i_content_message_details='';
if($i_content_enable)
{ 
$i_content_message='<div class="ig-animation igac-fadeinright"  style="padding:20px;">'.stripslashes($i_content_message).'</div>';
if($i_content_message || $i_content_title)
$i_content_message_details='<div class="web-slider-content wsc_'.$counter.'" style="'.$i_bg_color.'" >'.$i_content_title.$i_content_message.'</div>'; 
}

if($object_type=='video')
$slider_widget.=" <li>".$i_content_link_ref[0].stripslashes($a_attach).$i_content_link_ref[1]."</li>";
else if($object_type=='imageapi')
$slider_widget.=" <li >".$i_content_link_ref[0]."<img src='".stripslashes($a_attach)."' width='100%' height='100%' >".$i_content_message_details.$i_content_link_ref[1]."</li>";
else
$slider_widget.=" <li >".$i_content_link_ref[0]."<img src='img/".stripslashes($a_attach)."' width='100%' height='100%' >".$i_content_message_details.$i_content_link_ref[1]."</li>";
$active='';
}
else if($i_content_enable==1)
{ 
if($i_bg_color) 
$i_bg_color=' background-color:#'.$i_bg_color.';';

$i_content_message='<div style="'.$i_bg_color.';padding:20px;">'.stripslashes($i_content_message).'</div>';
if($i_content_message || $i_content_title)
$slider_widget.='<li class="ig-animation iga-flipx">'.$i_content_link_ref[0].'<div class="web-slider-content1 wsc_'.$counter.'" style="height:'.$box_height.'px;">'.$i_content_title.$i_content_message.'</div>'.$i_content_link_ref[1].'</li>';

}
$counter++;		
}

//if($box_width && !is_numeric($box_width))
$box_width=3000;
$slider_widget.='</ul> 
<script> 
var splashScreen;
$(document).ready(function(){
splashScreen=$(".web-slider").igsSlider({  
auto: true,
pause: 5000,
slideWidth: '.$box_width.', 
pager: false,
controls:false,
nextText: "",
prevText: "",
nextSelector: "igs-next icon-arrow-right",
prevSelector: "igs-prev icon-arrow-left",
onSlideAfter: function (currentSlideNumber, totalSlideQty, currentSlideHtmlObject) {
$(".web-slider .igap").removeClass("igap");
$(".web-slider > li").eq(currentSlideHtmlObject ).addClass("igap");
},
onSliderLoad: function () {$(".web-slider > li").eq(0).addClass("igap") } });
}); 

var screenSplashInterval='.($ref_interval_sec).';
var screenSplashCounter=0;
var screenSplashrlFlag=1;
window.onkeyup=function(e){ 
 screenSplashCounter=0;
}
window.onclick=function(e){ 
 screenSplashCounter=0;
}
function splashScreenCheck()
{
if(screenSplashInterval<=screenSplashCounter)
{
document.getElementById("home_slider_widget").style.display="block";
document.getElementById("container").style.display="none";
if(screenSplashrlFlag==1)
{
splashScreen.reloadSlider();
screenSplashrlFlag=0;
}
}
else
{
document.getElementById("home_slider_widget").style.display="none";
document.getElementById("container").style.display="block";
if(document.getElementById("staff_id"))
document.getElementById("staff_id").focus();
screenSplashrlFlag=1;
}
screenSplashCounter++; 
setTimeout("splashScreenCheck()", 1000);
} 
setTimeout("splashScreenCheck()", 1000);
 
</script>
';
return $slider_widget;

    
    }
    ?>