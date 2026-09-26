<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
  if($_POST['Submit']=='Update')
  { 
      $w_id=$_POST['w_id'];
      $w_name=$_POST['w_name'];
      $bg_image=$_POST['bg_image'];
      $bg_color=$_POST['bg_color'];
      $title_color=$_POST['title_color'];
      $stitle_color=$_POST['stitle_color'];
      $text_color=$_POST['text_color'];  
      $stext_color=$_POST['stext_color']; 
      
      
      $title_size=$_POST['title_size'];
      $stitle_size=$_POST['stitle_size'];
      $text_size=$_POST['text_size'];  
      $stext_size=$_POST['stext_size']; 
      $slide_effect=$_POST['slide_effect']; 
      $slide_delay=$_POST['slide_delay']; 
      
       
          for($i=0;$i<sizeof($bg_color);$i++)
          {
              $t_w_id=addslashes($w_id[$i]); 
              $t_bg_image=addslashes($bg_image[$i]);
              $t_bg_color=addslashes($bg_color[$i]);
              $t_title_color=addslashes($title_color[$i]);
              $t_stitle_color=addslashes($stitle_color[$i]); 
              $t_text_color=addslashes($text_color[$i]); 
              $t_stext_color=addslashes($stext_color[$i]); 
              $t_font_size=addslashes($title_size[$i].','.$stitle_size[$i].','.$text_size[$i].','.$stext_size[$i]);
              $t_slide_effect=addslashes($slide_effect[$i]); 
              $t_slide_delay=addslashes($slide_delay[$i]); 
                
              if($t_w_id && is_numeric($t_w_id))
              {  
                  $sql_query='UPDATE tv_setup_tb SET 
                  bg_image= "'.$t_bg_image.'",
                  bg_color= "'.$t_bg_color.'",
                  title_color= "'.$t_title_color.'",
                  stitle_color= "'.$t_stitle_color.'", 
                  text_color= "'.$t_text_color.'", 
                  stext_color= "'.$t_stext_color.'",
                  font_size= "'.$t_font_size.'",
                  slide_effect= "'.$t_slide_effect.'",
                  slide_delay= "'.$t_slide_delay.'",
                  del= "1",
                  updated_by= "'.$a_username.'",
                  updated_ip= "'.$a_user_ip.'",
                  updated_dt = "'.$a_user_dt.'"
                  where id ="'.$t_w_id.'"';
                  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
              }
             /* else if($t_w_name)
              { 
                  $sql_query="INSERT INTO tv_setup_tb(   bg_image, bg_color, title_color, stitle_color, text_color,  created_dt, created_ip, created_by)
                  VALUES (  '$t_bg_image', '$t_bg_color', '$t_title_color', '$t_stitle_color', '$t_text_color',  '$a_user_dt', '$a_user_ip', '$a_username') ";
                  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
              } */
          }  
      if($result)
      {
       ////////////Update Log///////////////
      $log_object=array($url_ref,'Update','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
      insert_log($log_object);
      $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are Updated...</div>';
      }
  } 
}
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
} 
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic']; ?>
  <style>.color{ width:50px; font-size:8px; }</style>
  </head>

  <body>

  <section id="container" >

      <!--header start-->
      <?PHP   require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP   require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		  <?PHP   echo $breadcrumb_details ?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
          <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
   
         
     
    <div class="form-group ">
    <div class="col-sm-12">
    <?PHP
    
    $arrTransition = array(
			"notselectable1"=>"BASICS",
			"notransition"=>"No Transition",
			"fade"=>"Fade",
			"crossfade"=>"Fade Cross",
			"fadethroughdark"=>"Fade Through Black",
			"fadethroughlight"=>"Fade Through Light",
			"fadethroughtransparent"=>"Fade Through Transparent",
					
			"notselectable2"=>"SLIDE SIMPLE",
			"slideup"=>"Slide To Top",
			"slidedown"=>"Slide To Bottom",
			"slideright"=>"Slide To Right",
			"slideleft"=>"Slide To Left",
			"slidehorizontal"=>"Slide Horizontal (Next/Previous)",
			"slidevertical"=>"Slide Vertical (Next/Previous)",

			"notselectable21"=>"SLIDE OVER",
			"slideoverup"=>"Slide Over To Top",
			"slideoverdown"=>"Slide Over To Bottom",
			"slideoverright"=>"Slide Over To Right",
			"slideoverleft"=>"Slide Over To Left",
			"slideoverhorizontal"=>"Slide Over Horizontal (Next/Previous)",
			"slideoververtical"=>"Slide Over Vertical (Next/Previous)",		

			"notselectable22"=>"SLIDE REMOVE",
			"slideremoveup"=>"Slide Remove To Top",
			"slideremovedown"=>"Slide Remove To Bottom",
			"slideremoveright"=>"Slide Remove To Right",
			"slideremoveleft"=>"Slide Remove To Left",
			"slideremovehorizontal"=>"Slide Remove Horizontal (Next/Previous)",
			"slideremovevertical"=>"Slide Remove Vertical (Next/Previous)",		

			"notselectable26"=>"SLIDING OVERLAYS",
			"slidingoverlayup"=>"Sliding Overlays To Top",
			"slidingoverlaydown"=>"Sliding Overlays To Bottom",
			"slidingoverlayright"=>"Sliding Overlays To Right",
			"slidingoverlayleft"=>"Sliding Overlays To Left",
			"slidingoverlayhorizontal"=>"Sliding Overlays Horizontal (Next/Previous)",
			"slidingoverlayvertical"=>"Sliding Overlays Vertical (Next/Previous)",			
			
			"notselectable23"=>"SLOTS AND BOXES",
			"boxslide"=>"Slide Boxes",
			"slotslide-horizontal"=>"Slide Slots Horizontal",
			"slotslide-vertical"=>"Slide Slots Vertical",
			"boxfade"=>"Fade Boxes",
			"slotfade-horizontal"=>"Fade Slots Horizontal",
			"slotfade-vertical"=>"Fade Slots Vertical",
			
			"notselectable31"=>"FADE & SLIDE",
			"fadefromright"=>"Fade and Slide from Right",
			"fadefromleft"=>"Fade and Slide from Left",
			"fadefromtop"=>"Fade and Slide from Top",
			"fadefrombottom"=>"Fade and Slide from Bottom",
			"fadetoleftfadefromright"=>"To Left From Right",
			"fadetorightfadefromleft"=>"To Right From Left",
			"fadetotopfadefrombottom"=>"To Top From Bottom",
			"fadetobottomfadefromtop"=>"To Bottom From Top",
			
			"notselectable4"=>"PARALLAX",
			"parallaxtoright"=>"Parallax to Right",
			"parallaxtoleft"=>"Parallax to Left",
			"parallaxtotop"=>"Parallax to Top",
			"parallaxtobottom"=>"Parallax to Bottom",
			"parallaxhorizontal"=>"Parallax Horizontal",
			"parallaxvertical"=>"Parallax Vertical",			

			"notselectable5"=>"ZOOM TRANSITIONS",
			"scaledownfromright"=>"Zoom Out and Fade From Right",
			"scaledownfromleft"=>"Zoom Out and Fade From Left",
			"scaledownfromtop"=>"Zoom Out and Fade From Top",
			"scaledownfrombottom"=>"Zoom Out and Fade From Bottom",
			"zoomout"=>"ZoomOut",
			"zoomin"=>"ZoomIn",
			"slotzoom-horizontal"=>"Zoom Slots Horizontal",
			"slotzoom-vertical"=>"Zoom Slots Vertical",
			
			"notselectable6"=>"CURTAIN TRANSITIONS",
			"curtain-1"=>"Curtain from Left",
			"curtain-2"=>"Curtain from Right",
			"curtain-3"=>"Curtain from Middle",

			"notselectable8"=>"FILTER TRANSITIONS",
			"grayscale"=>"Grayscale Transition",
			"grayscalecross"=>"Grayscale Cross Transition",
			"brightness"=>"Brightness Transition",
			"brightnesscross"=>"Brightness Cross Transition",
			"blurlight"=>"Blur Light Transition",
			"blurlightcross"=>"Blur Light Cross Transition",
			"blurstrong"=>"Blur Strong Transition",
			"blurstrongcross"=>"Blur Strong Cross Transition",
			
			
			"notselectable7"=>"PREMIUM TRANSITIONS",
			"3dcurtain-horizontal"=>"3D Curtain Horizontal",
			"3dcurtain-vertical"=>"3D Curtain Vertical",
			"cube"=>"Cube Vertical",
			"cube-horizontal"=>"Cube Horizontal",
			"incube"=>"In Cube Vertical",
			"incube-horizontal"=>"In Cube Horizontal",
			"turnoff"=>"TurnOff Horizontal",
			"turnoff-vertical"=>"TurnOff Vertical",
			"papercut"=>"Paper Cut",
			"flyin"=>"Fly In",	

			"notselectable1a"=>"RANDOM",
			"random-selected"=>"Random of Selected",
			"random-static"=>"Random Flat",
			"random-premium"=>"Random Premium",
			"random"=>"Random Flat and Premium"	
		);
		
    
     $subject_details='<table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
      <tr bgcolor="#CCCCCC">
      <td width="5%" rowspan="2">S.no</td>
      <td width="15%" rowspan="2"> Widget </td> 
      <td width="20%" rowspan="2"> Effects </td> 
      <td width="15%" rowspan="2"> Time (Sec) </td> 
      <td width="25%" rowspan="2"> BG Image</td> 
      <td width="8%"  rowspan="2" style="text-align:center;"> Bg Color</td>  
      <td  width="8%" colspan="2" style="text-align:center;">Title</td>
      <td  width="8%" colspan="2" style="text-align:center;">Sub Title</td>
      <td  width="8%" colspan="2" style="text-align:center;">Content</td>
      <td  width="8%" colspan="2" style="text-align:center;">Sub Content</td>
      </tr>
      <tr bgcolor="#CCCCCC">
          <td>Color</td>
          <td>Size(px)</td> 
          <td>Color</td>
          <td>Size(px)</td> 
          <td>Color</td>
          <td>Size(px)</td>  
          <td>Color</td>
          <td>Size(px)</td> 
      </tr>';
      $counter=0;
      $final_style_content_details='';
       $sql_select="SELECT * FROM  tv_setup_tb WHERE  del=1 ORDER BY widget_name ASC";
            $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select); 
      while(($wtxt=mysqli_fetch_array($result_select))!=false){
          
          
           
            $wlabel=$wtxt['widget_name'];
            $r_bg_image=$wtxt['bg_image'];
            $r_bg_color=$wtxt['bg_color'];
            $r_title_color=$wtxt['title_color'];
            $r_stitle_color=$wtxt['stitle_color'];
            $r_text_color=$wtxt['text_color']; 
            $r_stext_color=$wtxt['stext_color']; 
            $r_tfont=explode(',',$wtxt['font_size']); 
            $r_id=$wtxt['id'];
            $r_slide_effect=$wtxt['slide_effect']; 
            $r_slide_delay=$wtxt['slide_delay']; 
      
            
            $a_files='';
            $bg_style=''; 
            $r_slide_effect=($r_slide_effect?$r_slide_effect:'$r_slide_effect');
            $r_slide_delay=($r_slide_delay?$r_slide_delay:9);
            $r_title_size=($r_tfont[0]?$r_tfont[0]:'30');
            $r_stitle_size=($r_tfont[1]?$r_tfont[1]:'20');
            $r_text_size=($r_tfont[2]?$r_tfont[2]:'16');
            $r_stext_size=($r_tfont[3]?$r_tfont[3]:'14');
            
            
            if($r_bg_color=='')$r_bg_color='ff3100';
            if($r_title_color=='')$r_title_color='F4F4F4';
            if($r_stitle_color=='')$r_stitle_color='EEEEEE';
            if($r_text_color=='')$r_text_color='FFFFFF';
            if($r_stext_color=='')$r_stext_color='FFFFFF';
            if($r_bg_image){
            $a_files="<a href='tv/img/slider/".$r_bg_image."' target='_blank'>View</a>/<a href='#' onclick='callARemove(\"ticon_".$counter."\")'>Remove</a>";
            //$bg_style="background: url('../img/slider/".$r_bg_image."') 100% 100% no-repeat; background-position: left top; background-size: cover;";
            $bg_style="background:transparent;";
            }
            else{
              $bg_style="background:#".$r_bg_color."; ";  
            }
            
            
            $final_style_content_details.="
            .tv_con_".$r_id." { $bg_style height:900px; }
            .tv_con_".$r_id." .tv_title1 { color:#".$r_title_color."; font-size:".$r_title_size."px; line-height:".($r_title_size+2)."px; }
            .tv_con_".$r_id." .tv_title2 { color:#".$r_stitle_color."; font-size:".$r_stitle_size."px; line-height:".($r_stitle_size+2)."px; }
            .tv_con_".$r_id." .tv_text1 { color:#".$r_text_color."; font-size:".$r_text_size."px; line-height:".($r_text_size+2)."px; }
            .tv_con_".$r_id." .tv_text2 { color:#".$r_stext_color."; font-size:".$r_stext_size."px; line-height:".($r_stext_size+2)."px; }
            ";
            $r_effects_str='';
            foreach($arrTransition as $s_str => $s_label){
                if($s_str==$r_slide_effect)
                $r_effects_str.='<option value="'.$s_str.'" selected>'.$s_label.'</option>';
                else
                $r_effects_str.='<option value="'.$s_str.'">'.$s_label.'</option>';
            }
  

          $subject_details.='
                <tr>
                <td>'.($counter+1).'</td>
                <td>
                <input name="w_id[]" type="hidden"  value="'.$r_id.'" />  '.$wlabel.' </td>  
                
                <td><select name="slide_effect[]" type="text" class="form-control" id="slide_effect[]">'.$r_effects_str.'</select></td> 
                
                <td><input name="slide_delay[]" type="text" class="form-control input-sm" id="slide_delay[]" maxlength="7" value="'.$r_slide_delay.'"/></td> 
                
                <td><input name="bg_file" type="file" class="form-control" id="ticon_'.$counter.'" />
                <input name="bg_image[]" type="hidden" class="input" id="hd_ticon_'.$counter.'" value="'.$r_bg_image.'" />
                <span id="panel_ticon_'.$counter.'" >'.$a_files.'</span>
                </td>
                <td><input name="bg_color[]" type="text" class="form-control input-sm color" id="bg_color[]" maxlength="7" value="'.$r_bg_color.'"/></td>
                <td><input name="title_color[]" type="text" class="form-control input-sm color" id="title_color[]" maxlength="7" value="'.$r_title_color.'"/></td>
                <td><input name="title_size[]" type="text" class="form-control input-sm" id="title_size[]" maxlength="3" value="'.$r_title_size.'"/></td> 
                <td><input name="stitle_color[]" type="text" class="form-control input-sm color" id="stitle_color[]" maxlength="7" value="'.$r_stitle_color.'"/></td> 
                <td><input name="stitle_size[]" type="text" class="form-control input-sm" id="stitle_size[]" maxlength="3" value="'.$r_stitle_size.'"/></td> 
                <td><input name="text_color[]" type="text" class="form-control input-sm color" id="text_color[]" maxlength="7" value="'.$r_text_color.'"/></td>  
                <td><input name="text_size[]" type="text" class="form-control input-sm" id="text_size[]" maxlength="3" value="'.$r_text_size.'"/></td> 
                <td><input name="stext_color[]" type="text" class="form-control input-sm color" id="stext_color[]" maxlength="7" value="'.$r_stext_color.'"/></td> 
                <td><input name="stext_size[]" type="text" class="form-control input-sm" id="stext_size[]" maxlength="3" value="'.$r_stext_size.'"/></td> 
                 </tr>';
                
          $counter++;
      }
  
  if($_POST['Submit']=='Update')
file_put_contents('tv/css/slider.css', utf8_encode($final_style_content_details)); 

     $subject_details.='</table>';

    echo $subject_details;
        
        
            
?>

                                          </div>
                                      
                                    </div>
								   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>
											  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                                          </div>
                                      </div>
 
                                  </form>
                              </div>
						  <?PHP   echo $report ?>
						   </div>
                      </section></div>    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>


 
    
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['jcolor']; ?>
   
<script type="text/javascript" src="js/fileUploader.js"></script>  
<script>
$(document).ready(function() { 
    var tlen=$("input[name='bg_image[]']").length;
    for(var i=0;i<tlen;i++){
        autoUploader('ticon_'+i);
    } 
});

    function callARemove(fId){ $('#panel_'+fId).html(""); $('#hd_'+fId).val("");  }
    function autoUploader(fId){ 

            $('#'+fId).change(function(){

                $(this).simpleUpload("tv_upload.php", {

                    allowedExts: ["jpg", "jpeg", "jpe", "jif", "jfif", "jfi", "png", "gif"],
                    allowedTypes: ["image/pjpeg", "image/jpeg", "image/png", "image/x-png", "image/gif", "image/x-gif"],
                    maxFileSize: 5000000, //5MB in bytes

                    start: function(file){
                        //upload started 
                        $('#panel_'+fId).html(""); 
                    },

                    progress: function(progress){
                        //received progress
                        $('#panel_'+fId).html("Progress: " + Math.round(progress) + "%"); 
                    },

                    success: function(data){
                        //upload successful
                        $('#hd_'+fId).val(data.files);
                        $('#panel_'+fId).html("<a href='tv/img/slider/"+data.files+"' target='_blank'>View</a>/<a href='#' onclick='callARemove(\""+fId+"\")'>Remove</a>"); 
                    },

                    error: function(error){
                        //upload failed
                        $('#panel_'+fId).html("Failure!<br>" + error.name + ": " + error.message);
                    }

                });

            }); 
    }
    
</script>
 
  </body>
</html>
