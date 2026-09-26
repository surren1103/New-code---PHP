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
       
          for($i=0;$i<sizeof($bg_color);$i++)
          {
              $t_w_id=addslashes($w_id[$i]); 
              $t_bg_image=addslashes($bg_image[$i]);
              $t_bg_color=addslashes($bg_color[$i]);
              $t_title_color=addslashes($title_color[$i]);
              $t_stitle_color=addslashes($stitle_color[$i]); 
              $t_text_color=addslashes($text_color[$i]); 
              
                
              if($t_w_id && is_numeric($t_w_id))
              {  
                  $sql_query='UPDATE tv_setup_tb SET 
                  bg_image= "'.$t_bg_image.'",
                  bg_color= "'.$t_bg_color.'",
                  title_color= "'.$t_title_color.'",
                  stitle_color= "'.$t_stitle_color.'", 
                  text_color= "'.$t_text_color.'",   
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
                  VALUES (  '$t_bg_image', '$t_bg_color', '$t_title_color', '$t_stitle_color', '$t_text_color',   '$a_user_dt', '$a_user_ip', '$a_username') ";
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
  <style>.color{ width:80px }</style>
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
    <div class="col-sm-8">
    <?PHP
    
     $subject_details='<table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
      <tr bgcolor="#CCCCCC">
      <td width="5%" >S.no</td>
      <td width="30%" > Widget </td> 
      <td width="25%" > BG Image</td>
      
      <td width="10%"  > Bg Color</td>  
      <td  width="10%" >Title Color</td>
      <td  width="10%" >Sub Title Color</td>
      <td  width="10%" >Text Color</td>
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
            $r_id=$wtxt['id'];
            
            $a_files='';
            $bg_style='';
            
            
            if($r_bg_color=='')$r_bg_color='ff3100';
            if($r_title_color=='')$r_title_color='F4F4F4';
            if($r_stitle_color=='')$r_stitle_color='EEEEEE';
            if($r_text_color=='')$r_text_color='FFFFFF';
            if($r_bg_image){
            $a_files="<a href='tv/img/slider/".$r_bg_image."' target='_blank'>View</a>/<a href='#' onclick='callARemove(\"ticon_".$counter."\")'>Remove</a>";
            $bg_style="background: url('../img/slider/".$r_bg_image."') 100% 100% no-repeat; background-position: left top; background-size: cover;";
            }
            else{
              $bg_style="background:#".$r_bg_color."; ";  
            }
            
            
            $final_style_content_details.="
            .tv_".$wname." { $bg_style height:900px; }
            .tv_".$wname." .tv_title { color:#".$r_title_color."; }
            .tv_".$wname." .tv_stitle { color:#".$r_stitle_color."; }
            .tv_".$wname." .tv_text { color:#".$r_text_color."; }
            ";
  

          $subject_details.='
                <tr>
                <td>'.($counter+1).'</td>
                <td>
                <input name="w_id[]" type="hidden"  value="'.$r_id.'" />  '.$wlabel.' </td>  
                <td><input name="bg_file" type="file" class="form-control" id="ticon_'.$counter.'" />
                <input name="bg_image[]" type="hidden" class="input" id="hd_ticon_'.$counter.'" value="'.$r_bg_image.'" />
                <span id="panel_ticon_'.$counter.'" >'.$a_files.'</span>
                </td>
                <td><input name="bg_color[]" type="text" class="form-control color" id="bg_color[]" maxlength="7" value="'.$r_bg_color.'"/></td>
                <td><input name="title_color[]" type="text" class="form-control color" id="title_color[]" maxlength="7" value="'.$r_title_color.'"/></td> 
                <td><input name="stitle_color[]" type="text" class="form-control color" id="stitle_color[]" maxlength="7" value="'.$r_stitle_color.'"/></td> 
                <td><input name="text_color[]" type="text" class="form-control color" id="text_color[]" maxlength="7" value="'.$r_text_color.'"/></td> 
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
