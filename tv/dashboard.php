<?PHP 
session_start();
if(!$_SESSION['tvusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_ref['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_ref['P.G']=$row_c_academic['pg_academic_year'];
$academic_date=date('Y-m-d'); 

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
		<?PHP  echo $basic_style_details_array['basic']; ?>
		<link rel="stylesheet" href="css/animation.css"/>
		<link rel="stylesheet" href="slider/assets/css/settings.css" type="text/css"> 
		<link rel="stylesheet" href="css/slider.css?v=<?PHP  echo date('dmyHi') ?>"/>
 
    <script>
        
var w = window,
    d = document,
    e = d.documentElement,
    g = d.getElementsByTagName('body')[0],
    x = w.innerWidth || e.clientWidth || g.clientWidth,
    y = w.innerHeight|| e.clientHeight|| g.clientHeight;
document.write("<style>.rev_slider, .rev_slider_wrapper{height:"+y+"px !important;}</style>");


    </script>
  </head>

<body>
<div id="header_notification_bar" class="shide"></div>
<div style="position:fixed; height:30px; background:#6B2D40; top:0px; right:5px; margin:0px; padding:5px 10px 10px; border-radius: 0 0 5px 5px ; z-index:10000; display:none;">
    <a href="#" style=" color:#FFF;"  onclick="toggleFullScreen(document.body,1)"><i class="icon-size-fullscreen"></i></i> Fullscreen </a> |
	<a href="logout" style=" color:#FFF;"><i class="icon-key"></i> Log Out</a>
</div>
 <?PHP  
    include_once("tv_widget.php");
    $final_call_option='callPlaySlider(); callPlayLVideo(0);';
    $video_udt='';
    $marquee_content='';
    $slider_content=''; 
    $dreslt=getlivevideoContent(); 
    if($dreslt[0] && $dreslt[1])
    { 
        $video_udt=$dreslt[0];
        $slider_content=$dreslt[1];
        $marquee_content=$dreslt[2];
        $final_call_option='callPlayLVideo(0); ';
    }
    else
    {
        $dreslt=getFinalDashboardContent();
        $slider_content=$dreslt[0].$dreslt[1];
        $marquee_content=$dreslt[2];
    }
    
?>  
<div id="app-logo"><div id="ainlogo"><span style="color:#6B2D40;"><img src="img/apdch_logo.png" style="height:55px;float:left;padding:9px 0px;" /><img src="img/apdch_logo_name.png" style="height:50px;float:left;padding:9px 0px;" />||<?PHP  echo date('h:i a'); ?>||<?PHP  echo getWeatherData(); ?></span></div>


<input type="hidden" id="last_vid" value="<?PHP  echo $video_udt ?>" />             
<div id="app-announcement"><p id="ann-marquee">
<?PHP 
echo $marquee_content;
?>
</p>
</div>
</div>

 
        
  <section id="container" >
         
         <?PHP  echo $slider_content;  ?>       
 
  </section>

<!-- jquery js --> 
<script type="text/javascript" src="slider/js/jquery.min.js"></script> 

<!-- bootstrap js --> 
<script type="text/javascript" src="slider/js/bootstrap.min.js"></script> 
<script type="text/javascript" src="js/slider.js"></script>
<script type="text/javascript" src="js/textamin.js"></script>
<script type="text/javascript" src="js/marquee.js"></script>
 
<!-- Slider Js --> 
<script type="text/javascript" src="slider/assets/js/jquery.themepunch.tools.min.js"></script> 
<script type="text/javascript" src="slider/assets/js/jquery.themepunch.revolution.min.js"></script> 


<script type="text/javascript" src="slider/assets/js/extensions/revolution.extension.actions.min.js"></script> 
<script type="text/javascript" src="slider/assets/js/extensions/revolution.extension.carousel.min.js"></script> 
<script type="text/javascript" src="slider/assets/js/extensions/revolution.extension.kenburn.min.js"></script> 
<script type="text/javascript" src="slider/assets/js/extensions/revolution.extension.layeranimation.min.js"></script> 
<script type="text/javascript" src="slider/assets/js/extensions/revolution.extension.migration.min.js"></script> 
<script type="text/javascript" src="slider/assets/js/extensions/revolution.extension.navigation.min.js"></script> 
<script type="text/javascript" src="slider/assets/js/extensions/revolution.extension.parallax.min.js"></script> 
<script type="text/javascript" src="slider/assets/js/extensions/revolution.extension.slideanims.min.js"></script> 
<script type="text/javascript" src="slider/assets/js/extensions/revolution.extension.video.min.js"></script>

    

<script>
var splashScreen;
var yt_palyers;
var reloadindex=0;
$(document).ready(function(){ 
   <?PHP  echo $final_call_option ?>
  $('#ainlogo').cycleText(); 
  

var currenttime = "<?PHP  echo date("F d, Y H:i:s") ?>";
var serverdate=new Date(currenttime);
setInterval(drawClock, 999);
function drawClock() {
serverdate.setSeconds(serverdate.getSeconds()+1) ;
var hrs=serverdate.getHours();
var ampm='am';
if(hrs>12)
{
   ampm='pm'; 
   hrs=hrs%12;
}
if(hrs==0)
hrs=12;
$(".ropt_1").html(padlength(hrs)+":"+padlength(serverdate.getMinutes())+" "+ampm); 
}
function padlength(what){
var output=(what.toString().length==1)? "0"+what : what
return output
} 
});
 
function onYouTubePlayerAPIReady(id, vedioid) { 
if(vedioid!==undefined){   
yt_palyers = new YT.Player(id, {
  height: '768',
  width: '1366',
  videoId: vedioid,
  playerVars: {rel: 0, controls: 0, showinfo:0, origin:'https://cis.apdch.edu.in'},
  events: {
    'onReady': onPlayerReady,
    'onStateChange': onPlayerStateChange
  }
}); 
}
}
function onPlayerReady(event) {
  event.target.playVideo(); 
}

function onPlayerStateChange(event) {        
	if(event.data === 0) {  
		splashScreen.startAuto(); 
	}
} 

function callGetSliderData()
{  
    $("#last_vid").val("");
    $.ajax({
	  type: "GET",
	  url: "tv_widget.php?flag=1",
	  cache:true,
	  success:function(responseText)
	  {
	  var obj = JSON.parse(responseText); 
	  if(obj[0]==1)
	  {
	      $("#container").html(obj[1]);
	      $("#ann-marquee").html(obj[2]);
	      callPlaySlider();
	  } 
	  } 
	});
        	
}
function playMarquee()
{ 
  $('#ann-marquee').marquee('destroy');
  $('#ann-marquee').marquee({ 
    duration: 20000, 
    gap: 10, 
    delayBeforeStart: 0, 
    direction: 'left', 
    duplicated: true
  });   
}
function callPlayLVideo(id)
{
    
    if(id==0)
    {  
        setTimeout("callPlayLVideo(1)", 60000);
    }
    else
    {
        var  lastuid=$("#last_vid").val();
        $.ajax({
    	  type: "GET",
    	  url: "tv_widget.php?flag=2",
    	  cache:true,
    	  success:function(responseText)
    	  {
    	  var obj = JSON.parse(responseText); 
    	  if(obj[0]==1)
    	  {
    	      if(obj[1] && obj[2] && lastuid!=obj[1])
    	      { 
        	          $("#last_vid").val(obj[1]);
        	          $("#container").html(obj[2]);
        	          $("#ann-marquee").html(obj[3]);  
    	      }  
    	  }
    	  else if(obj[0]==0 && lastuid!=''){
    	        callGetSliderData();   
    	  } 
    	  }
    	});  
        setTimeout("callPlayLVideo(1)", 60000);
    }
}

function callPlaySlider()
{
    //var list_counter=document.getElementById("list_counter").value;
    reloadindex=0; 
    playMarquee();
  /*  splashScreen=$(".web-slider").igsSlider({
        <?PHP  if($_REQUEST['d']==1) { ?>
    auto: false,
    pause: 50000,
    slideWidth: 3000,
    pager: false,
    controls:true,
        <?PHP  } else { ?>
    auto: true,
    pause: 5000,
    slideWidth: 3000,
    pager: false,
    controls:false,
    <?PHP  } ?>
    onSlideAfter: function (currentSlideNumber, totalSlideQty, currentSlideHtmlObject) {
    $(".web-slider .igap").removeClass("igap");
    $(".web-slider > li").eq(currentSlideHtmlObject ).addClass("igap");
    },
    onSliderLoad: function (currentIndex) {
        $(".web-slider > li").eq(0).addClass("igap")
    },
    onSlideNext: function (currentSlideNumber, oldIndex, newIndex){
        if(list_counter==newIndex) reloadindex++; 
        if(reloadindex==10){ reloadindex=0;  callGetSliderData(); }
       if ($('.web-slider > li').eq((newIndex+1)).find('yvtag').length > 0) {
    	var getFrame = $('.web-slider > li').eq((newIndex+1)).find('yvtag').attr('id');
    	var vedioid=$("#"+getFrame).html();   
        if(vedioid && getFrame){ 
            $("#con_"+getFrame).html('<div id="play_'+getFrame+'" class="video_player"></div>');  
            splashScreen.stopAuto(); 
            onYouTubePlayerAPIReady('play_'+getFrame, vedioid);  
        } 
      } 
    }
    });
*/ 

var w = window,
    d = document,
    e = d.documentElement,
    g = d.getElementsByTagName('body')[0],
    x = w.innerWidth || e.clientWidth || g.clientWidth,
    y = w.innerHeight|| e.clientHeight|| g.clientHeight;
var loops = 0;    
var revapi1 = $('#rev_slider_apdch').revolution(
  {
      jsFileLocation:"//cis.apdch.edu.in/tv/slider/assets/js/",
      delay:9000,
      gridwidth:x,
      gridheight:y,
      hideThumbs:10, 							
      navigationStyle:"preview1",

      hideArrowsOnMobile:"on",
      
      touchenabled:"on",
      onHoverStop:"on",
      spinner:"spinner4"
  }); 
  
  	var slider = revapi1.on('revolution.slide.onchange', function(e, data) {
	
		if(data.slideIndex === slider.revmaxslide()) {
		
			loops++;
			if(loops === 5) { 
				setTimeout(function() {
					
				location.reload();
					
				}, 1000);
				
			} 	
		}
		
	});
	
  
    var wupdt=document.getElementsByName("widgetUpdate[]");
    for(var i=0;i<wupdt.length;i++)
    { 
        if(wupdt[i].value!=''){
        	$.ajax({
        	  type: "GET",
        	  url: "dashboard_more.php?flag=1"+wupdt[i].value,
        	  cache:true,
        	  success:function(responseText)
        	  {
        	  var obj = JSON.parse(responseText);
        	  var len=obj[0];
        	  for(var i=0;i<len;i++)
        	  {
        		var w_id=obj[1][i];
        		var w_content=obj[2][i];
        		if(w_id)
        		$("#"+w_id).hide().html(w_content).fadeIn("slow");
        	  }
        	  } 
        	});
        }
    } 	
}



function toggleFullScreen(elem,copt) {
    // ## The below if statement seems to work better ## if ((document.fullScreenElement && document.fullScreenElement !== null) || (document.msfullscreenElement && document.msfullscreenElement !== null) || (!document.mozFullScreen && !document.webkitIsFullScreen)) {
    if ((document.fullScreenElement !== undefined && document.fullScreenElement === null) || (document.msFullscreenElement !== undefined && document.msFullscreenElement === null) || (document.mozFullScreen !== undefined && !document.mozFullScreen) || (document.webkitIsFullScreen !== undefined && !document.webkitIsFullScreen)) {
        if (elem.requestFullScreen) {
            elem.requestFullScreen();
        } else if (elem.mozRequestFullScreen) {
            elem.mozRequestFullScreen();
        } else if (elem.webkitRequestFullScreen) {
            elem.webkitRequestFullScreen(Element.ALLOW_KEYBOARD_INPUT);
        } else if (elem.msRequestFullscreen) {
            elem.msRequestFullscreen();
        }
    } else if(copt==1) {
        if (document.cancelFullScreen) {
            document.cancelFullScreen();
        } else if (document.mozCancelFullScreen) {
            document.mozCancelFullScreen();
        } else if (document.webkitCancelFullScreen) {
            document.webkitCancelFullScreen();
        } else if (document.msExitFullscreen) {
            document.msExitFullscreen();
        }
    }
}

 

</script>
</body>
</html>
