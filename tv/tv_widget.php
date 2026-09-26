<?PHP 
session_start();
if(!$_SESSION['tvusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include_once('widget.php');
include_once('staff_attendance.php');


$gflag=$_REQUEST['flag'];

if($flag==1)
{
 $_REQUEST['flag']=3;
$final_result=array();
$final_result[0]=0;
$final_result[1]='';
$final_result[2]='';
$dreslt=getFinalDashboardContent();
if($dreslt[0])
{ 
$final_result[0]=1;
$final_result[1]=$dreslt[0].$dreslt[1];
$final_result[2]=$dreslt[2];
}
echo json_encode($final_result);
}
else if($flag==2)
{
 
    $final_result=array();
    $final_result[0]=0;
    $final_result[1]='';
    $final_result[2]='';
    $final_result[3]='';
    $dreslt=getlivevideoContent();
    if($dreslt[0])
    {
        $final_result[0]=1;
        $final_result[1]=$dreslt[0];
        $final_result[2]=$dreslt[1];
        $final_result[3]=$dreslt[2];
    }
    echo json_encode($final_result); 
}

function getFinalDashboardContent()
{
$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_ref['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_ref['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_ref['P.G']['regular']=$row_c_academic['pg_academic_year'];
$academic_date=date('Y-m-d');    
$finalDBContent='<div class="slider"><div class="rev_slider_wrapper fullscreen-container">
      <div id="rev_slider_apdch" class="rev_slider fullscreenbanner"  data-version="5.4.8" ><ul>';
$li_counter=0;
$finalQueryContent=''; 
$sql_section='SELECT id,  degree_name, course_name FROM basic_setup_course_tb WHERE  del=1';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_section);
$course_name_list=array();
while(($row_section= mysqli_fetch_array($result_section))!=false)
{
$degree_id=$row_section['id'];
$degree_name=$row_section['degree_name'];
$course_name=$row_section['course_name'];  
$degree_name=stripslashes($degree_name);
$course_name=stripslashes($course_name);
$course_name_list[$degree_id][0]=$degree_name;
$course_name_list[$degree_id][1]=$course_name;
}
require_once("tv_wconfig.php"); 
$sql_select="SELECT A.widget_name, B.bg_image, B.slide_effect, B.slide_delay  FROM tv_access_tb AS A INNER JOIN tv_setup_tb AS B ON A.widget_name=B.id WHERE A.del=1 AND A.status=1 AND A.user_id='".$_SESSION['tvuserid_login']."' AND B.del=1 ORDER BY A.widget_order ASC";
$result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_select);
$counter=0;
$stdata=array();
while(($row_select=mysqli_fetch_array($result_select))!=false)
{ 
	$cat_name=$row_select[0];
	$bg_image=$row_select[1];
	$other_input['effect']='data-transition="'.($row_select[2]?$row_select[2]:'fade').'"';
	$other_input['delay']=($row_select[3]?' data-delay="'.($row_select[3]*1000).'" ':'');
	$slider_bg_image='';
	if($bg_image){
	$slider_bg_image='<img src="img/slider/'.$bg_image.'" alt="slidebg1" data-bgfit="cover" data-bgposition="center center" data-bgrepeat="no-repeat">'; 
	}
	
	
	$wresult=inner_widget($cat_name,$course_name_list,$academic_year_ref,$slider_bg_image,$other_input);
 
	
	$finalDBContent.=$wresult;
	
}
                 

$finalDBContent.='</ul></div></div></div>';

$sql_chapter='SELECT title, description FROM  staff_announcement WHERE del=1 AND from_date<="'.$academic_date.'" AND to_date>="'.$academic_date.'" AND tv_flash=1  ORDER BY from_date DESC';
$result_chapter=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_chapter);
$ann_marquee='';
if(mysqli_num_rows($result_chapter)>0)
{ 
$ann_counter=0;
while(($row_chapter=mysqli_fetch_array($result_chapter))!=false)
{
$event_title=$row_chapter['title'];
$event_description=$row_chapter['description'];
$ann_marquee.= strtoupper(strtolower(stripslashes(strip_tags($event_title)))).' :  '.stripslashes(strip_tags($event_description)). ' &#9679; ';
 $ann_counter++;
}
}  

if($finalQueryContent=='')
$finalQueryContent='<input type="hidden" name="widgetUpdate[]" value="" />'; 
 
return array($finalDBContent, $finalQueryContent,$ann_marquee);
}

function getlivevideoContent(){
    $academic_date=date('Y-m-d H;i:s');
    $sql_chapter='SELECT * FROM  live_setup_tb WHERE id=1 AND ((from_timestamp<="'.$academic_date.'" AND to_timestamp>="'.$academic_date.'") OR direct_live=1) ';
    $result_chapter=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_chapter);
    $ann_marquee='';
    $lastupdate='';
    $live_video_content='';
    if(mysqli_num_rows($result_chapter)>0)
    {  
        $row_chapter=mysqli_fetch_array($result_chapter); 
        $event_title=$row_chapter['event_title'];
        $event_description=$row_chapter['player_widget'];
        $updated_dt=$row_chapter['updated_dt'];
        $event_option=$row_chapter['e_option'];
        $event_tdescription=$row_chapter['description'];
        $event_idescription=$row_chapter['w_image'];
        
          
        if($event_option==3) 
        $live_video_content="<img src='../files/announcement/$event_idescription' />";
        else if($event_option==2) 
        $live_video_content=stripslashes($event_tdescription);
        else
        $live_video_content=stripslashes($event_description);
        $lastupdate=strtotime($updated_dt);
        $ann_marquee=' LIVE :  '.stripslashes(strip_tags($event_title)); 
    }
    
   return array($lastupdate, $live_video_content, $ann_marquee);
}

function getWeatherData()
{
$url = 'https://weather-ydn-yql.media.yahoo.com/forecastrss';
$app_id = 'QnOuRn76';
$consumer_key = 'dj0yJmk9MW9OaFJDOTJVcThxJnM9Y29uc3VtZXJzZWNyZXQmc3Y9MCZ4PWNi';
$consumer_secret = '36cd8dc30d7367f20c83a2d23342582cc85538dd';

$query = array(
    'location' => "Melmaruvathur, Kancheepuram, Tamilnadu, India",
    'format' => 'json',
);

$oauth = array(
    'oauth_consumer_key' => $consumer_key,
    'oauth_nonce' => uniqid(mt_rand(1, 1000)),
    'oauth_signature_method' => 'HMAC-SHA1',
    'oauth_timestamp' => time(),
    'oauth_version' => '1.0'
);

$base_info = buildBaseString($url, 'GET', array_merge($query, $oauth));
$composite_key = rawurlencode($consumer_secret) . '&';
$oauth_signature = base64_encode(hash_hmac('sha1', $base_info, $composite_key, true));
$oauth['oauth_signature'] = $oauth_signature;

$header = array(
    buildAuthorizationHeader($oauth),
    'Yahoo-App-Id: ' . $app_id
);
$options = array(
    CURLOPT_HTTPHEADER => $header,
    CURLOPT_HEADER => false,
    CURLOPT_URL => $url . '?' . http_build_query($query),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false
);

$ch = curl_init();
curl_setopt_array($ch, $options);
$response = curl_exec($ch);
curl_close($ch);
$phpObj = json_decode($response,true);
 
$weather_icon =$phpObj['current_observation']['condition']['code'];
if($weather_icon=='')
$weather_icon='30';  
$weather_icon="<img src='img/weather/".$weather_icon.".png' width='60'>";
$final_datetime=$weather_icon." ".$phpObj['current_observation']['condition']['temperature']."&#8457;";
return $final_datetime;
}

function buildBaseString($baseURI, $method, $params) {
    $r = array();
    ksort($params);
    foreach($params as $key => $value) {
        $r[] = "$key=" . rawurlencode($value);
    }
    return $method . "&" . rawurlencode($baseURI) . '&' . rawurlencode(implode('&', $r));
}

function buildAuthorizationHeader($oauth) {
    $r = 'Authorization: OAuth ';
    $values = array();
    foreach($oauth as $key=>$value) {
        $values[] = "$key=\"" . rawurlencode($value) . "\"";
    }
    $r .= implode(', ', $values);
    return $r;
}

function t_to_m($time)
{
  $time_array=explode(':',$time);
  return (($time_array[0]*60)+$time_array[1])+0;
}

function staffAuthentication($preTxt)
{
  $a_username=$_SESSION['tvusername_login'];
  $sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT A.dept_staff FROM  dept_authentication AS A INNER JOIN web_account_setup AS B ON A.user_id=B.id WHERE A.del=1 AND B.del=1 AND B.member_id="'.$a_username.'" '));
  $sql_staff_list=explode(',', $sql_desig[0]);
  $staff_id_search_str='';
  foreach($sql_staff_list as $a_sid)
  {
    $a_sid=trim($a_sid);
    if($a_sid){
      $staff_id_search_str.=' '.$preTxt.'id="'.$a_sid.'" OR';
    }
  }
  if($staff_id_search_str)
    $staff_id_search_str=' AND ('.substr($staff_id_search_str,0,-2).') ';
  return $staff_id_search_str;
}

function internAuthentication($preTxt)
{
  $staff_id_search_str='';
  if($preTxt){
  $a_username=$_SESSION['tvusername_login'];
  $sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT A.dept_intern FROM  dept_authentication AS A INNER JOIN web_account_setup AS B ON A.user_id=B.id WHERE A.del=1 AND B.del=1 AND B.member_id="'.$a_username.'" '));
  $sql_staff_list=explode(',', $sql_desig[0]);
  foreach($sql_staff_list as $a_sid)
  {
    $a_sid=trim($a_sid);
    if($a_sid){
      $staff_id_search_str.=' '.$preTxt.'="'.$a_sid.'" OR';
    }
  }
  if($staff_id_search_str)
    $staff_id_search_str=' AND ('.substr($staff_id_search_str,0,-2).') ';
  }
  return $staff_id_search_str;
}

function pgAuthentication($preTxt)
{
  $staff_id_search_str='';
  
  $a_username=$_SESSION['tvusername_login'];
  $sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT A.dept_pg FROM  dept_authentication AS A INNER JOIN web_account_setup AS B ON A.user_id=B.id WHERE A.del=1 AND B.del=1 AND B.member_id="'.$a_username.'" '));
  $sql_staff_list=explode(',', $sql_desig[0]);
 
   
  return array($sql_desig[0], $sql_staff_list);
}

function studAuthentication($preTxt)
{
  $staff_id_search_str='';
  if($preTxt){
  $a_username=$_SESSION['tvusername_login'];
  $sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT A.dept_student FROM  dept_authentication AS A INNER JOIN web_account_setup AS B ON A.user_id=B.id WHERE A.del=1 AND B.del=1 AND B.member_id="'.$a_username.'" '));
  $sql_staff_list=explode(',', $sql_desig[0]);
  foreach($sql_staff_list as $a_sid)
  {
    $a_sid=trim($a_sid);
    if($a_sid){
      $staff_id_search_str.=' '.$preTxt.'="'.$a_sid.'" OR '.$preTxt.' LIKE "'.$a_sid.',%" OR '.$preTxt.' LIKE "%,'.$a_sid.'" OR '.$preTxt.' LIKE "%,'.$a_sid.',%" OR';
    }
  }
  if($staff_id_search_str)
    $staff_id_search_str=' AND ('.substr($staff_id_search_str,0,-2).') ';
  }
  return $staff_id_search_str;
}

function splitword($splitTxt,$tagOption='',$wordLimit)
{
   return wordwrap(strip_tags($splitTxt),$wordLimit,$tagOption);
}
?>
  