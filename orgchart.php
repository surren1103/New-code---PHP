<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);


/*$bs_c_logo_url_path='../images/global_images/'.$bs_c_logo_url;
$c_name=explode(' ',$bs_logo_c_name);
$c_name_details='';
if(file_exists($bs_c_logo_url_path) && $bs_c_logo_url)
{
$c_name_details="<img src='$bs_c_logo_url_path'  />";
}
else
{*/
$c_name_details='<span style="font-family:Geneva, Arial, Helvetica, sans-serif; font-size: 60px;">'.$bs_logo_c_name.'</span>';
//}

				        $color_value=array("#1ABC9C", "#3498DB","#9B59B6","#34495E","#F39C12", "#D35400","#16A085", "#C0392B", "#2ECC71","#E67E22", "#1dd2af", "#27AE60", "#2980B9", "#8E44AD", "#2C3E50", "#E74C3C", "#19b698", "#4aa3df", "#40d47e","#3d566e", "#2cc36b", "#2e8ece", "#9b50ba", "#354b60", "#f2ca27", "#a66bbe","#f4a62a", "#a3b1b2", "#ec5e00", "#ea6153","#e98b39", "#d14233", "#8c9899");
							$emp_flag=$_REQUEST['emp'];
							 $json_string='';
							$designation_position_array=array();
							$designation_depart_array=array();
							$designation_depart_color=array();
              $d_level_desc_array=array();

              $dcount=0;
              $sql='SELECT id,name  FROM staff_dept_master WHERE del=1 ORDER BY d_order ASC';
              $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
              while(($row=mysqli_fetch_array($result))!=false)
              {
              $postion_id=$row[0];
              $position_name=$row[1];

              $sql1='SELECT id, name  FROM staff_desg_master WHERE del=1 AND d_id="'.$postion_id.'" ORDER BY d_order ASC';
              $result1=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql1);
              if(mysqli_num_rows($result1)>0)
              {
              $designation_position_array[$postion_id]=$position_name;
              while(($row1=mysqli_fetch_array($result1))!=false)
              {
              $d_id=$row1['id'];
              $depart=$row1['name'];
               $depart=stripslashes($depart);
              $designation_depart_array[$postion_id][$d_id]='<div style="padding-left:15px;">'.stripslashes($position_name).'<br><span style="font-size:11px;">('.$depart.')</span></div>';

              }
              $designation_depart_color[$postion_id]=$color_value[($postion_id%33)];
              $dcount++;
              }

              }




							    $height_counter=0;
								$width_counter=0;
								$max_heigth=80;
								$level_max_height=80;
								$plevel_max_height=80;
								$overall_height=0;

								$sql_cat = 'SELECT * FROM web_positions_level WHERE del="1" order by 	level_order ASC';
								$result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
								while(($rows_cat = mysqli_fetch_array($result_cat)) != false)
								{
								$level_id=$rows_cat['id'];
								$level_title_ref=$rows_cat['level_title'];
								$level_order_ref=$rows_cat['level_order'];
								$level_title_ref=stripslashes($level_title_ref);
								$height_counter++;
								$wtemp=0;
								$toverall_height=0;
								 if($plevel_max_height>$level_max_height)
                                 $level_max_height=$plevel_max_height;
						    $sql='SELECT * FROM  web_positions_dlevel WHERE del=1 and level_id="'.$level_id.'" ORDER BY id DESC';
							$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
							$total_counter=mysqli_num_rows($result);
							while(($row=mysqli_fetch_array($result))!=false)
							{
							$d_level_desc=$row['level_desc'];
							$d_level_head=$row['level_head'];
							$d_level_id=$row['id'];
							$wtemp++;
                            $node_start='';
							if($d_level_head=='')
							{
							$d_level_head='null';
							$node_start=',"nlevel":"1"';
							}
							else
							$d_level_head='[ "'.$d_level_head.'" ]';
							if($d_level_desc)
							{
							$d_level_desc_temp=array();
							$d_level_desc_temp=explode('___',$d_level_desc);
if($d_level_desc_array[$d_level_desc]>0)
{
$d_level_desc.='_'.$d_level_desc_array[$d_level_desc];
$d_level_desc_array[$d_level_desc]++;
}
$d_level_desc_array[$d_level_desc]++;
$color_value=$designation_depart_color[$d_level_desc_temp[0]];
$height=70;
$member_list='';
if($emp_flag==1)
{
$attendance_month=date('Y-m-d');
$dept_search='';
if($d_level_desc_temp[0]!='' && $d_level_desc_temp[0]!='0')
{
$dept_search=' AND subject_specialization="'.$d_level_desc_temp[0].'" OR subject_specialization LIKE "'.$d_level_desc_temp[0].'%" OR subject_specialization LIKE "%'.$d_level_desc_temp[0].'" OR subject_specialization LIKE "%'.$d_level_desc_temp[0].'%" ';
}
$sqlm='SELECT A.staff_id, A.staff_name, A.staff_initial, A.staff_title, A.staff_photo  FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id  WHERE A.del=1 AND B.del=1  AND B.is_academic=1 AND   (A.releaving_date="0000-00-00" OR A.releaving_date<"'.$attendance_month.'") AND B.department="'.$d_level_desc_temp[0].'" AND B.designation="'.$d_level_desc_temp[1].'" AND B.from_date<="'.$attendance_month.'" AND (B.to_date>="'.$attendance_month.'" OR  B.to_date="0000-00-00" )';


$resultm=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sqlm);
while(($rowm=mysqli_fetch_array($resultm))!=false)
{
$emp_id=$rowm[0];
$member_name=$rowm[1];
$member_initial=$rowm[2];
$member_title=$rowm[3];
$a_photo=$rowm[4];
$f_member_name=trim($member_title.' '.$member_initial.' '.$member_name);

$bs_path='files/staff_idcard/'.$emp_id.'.png';
if(file_exists($bs_path) )
$ref_user_photo='<img   src="'.$bs_path.'"  style=" border:solid 1px #666; width: 20px; height: 20px; overflow: hidden; vertical-align: middle;"/>';
else
$ref_user_photo='<span  class="emp_img" >'.ucwords(strtolower(substr(trim($member_name.$emp_id),0,1))).'</span>&nbsp;';


$member_list.='<li>'.$ref_user_photo.' '.stripslashes($f_member_name).' <span style="font-size:10px;">('.$emp_id.')</span></li>';
$height+=23;
}
if($member_list)
$member_list=addslashes('<div class="emp_list">'.$member_list.'</span>');
}
if($height_counter>1)
{
if($height>$plevel_max_height)
$plevel_max_height=$height;
}
if($height>$max_height)
$max_height=$height;
if($height>$toverall_height)
$toverall_height=$height;



$position_name=addslashes($designation_depart_array[$d_level_desc_temp[0]][$d_level_desc_temp[1]]);

 $json_string.=' {
    "id": "'.$d_level_desc.'",
    "name": "'.$position_name.$member_list.'",
    "data": {
      "name": "'.$position_name.'",
	  "height": "'.$height.'",
	  "color": "'.$color_value.'"'.$node_start.'

    },
    "adjacencies":
	'.$d_level_head.'

  },
  ';
	}}

                                         $overall_height+=$toverall_height;

								if($wtemp>$width_counter)
								$width_counter=$wtemp;
								}


                            $height_counter=($overall_height+($height_counter*$level_max_height));
					   $width_counter=((($width_counter+5 )*160));

					 if( $json_string)
					  $json_string='['. $json_string.' ]';
				if($json_string=='')
	{
	echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Organizational Structure</title></head><body style="font-family:Arial,sans-serif;padding:30px;"><h3>Organizational Structure</h3><p>No organization structure has been configured yet. Add levels and reporting lines under Org. Chart Config.</p></body></html>';
	exit;
	}
	$width_scale=1;
	$height_scale=1;
	/*if($width_counter>1024)
	$width_scale=number_format((1024/$width_counter),2);
    if($height_counter>1024)
	$height_scale=number_format((768/$height_counter),2);
*/
	$scale_details="
	-ms-transform: scale($width_scale,$height_scale);
	-ms-transform-origin: top left;
	-o-transform: scale($width_scale,$height_scale);
	-o-transform-origin: top left;
	-moz-transform: scale($width_scale,$height_scale);
	-moz-transform-origin: top left;
	-webkit-transform: scale($width_scale,$height_scale);
	-webkit-transform-origin: top left;
	transform: scale($width_scale,$height_scale);
	transform-origin: top left;
	";
						?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <style>
 .tip {
    color: #111;
    width: 139px;
    background-color: white;
    border:1px solid #ccc;
    opacity:0.9;
    filter:alpha(opacity=90);
    font-size:10px;
    font-family:Verdana, Geneva, Arial, Helvetica, sans-serif;
    padding:7px;
}
.emp_list{
	font-size:11px;
	text-align:left;
    width:100% ;
    padding-left:5px;
    padding-right:5px;
	border-top:1px solid #fff;
	padding-top: 5px;
}
.emp_list li{
	margin-left: 10px;
	padding: 0px;
	line-height: 22px;
	list-style: none;
        white-space: nowrap;
        overflow: hidden;
}
.emp_img{
width: 20px;
height: 20px;
font-weight: bold;
color: #fff;
border: solid 1px #666;
line-height: 20px;
font-size: 14px;
text-align: center;
float: left;
}

.org-name{
position:relative;
 top:7%;
 left:65%;
}
.banner-container{
position:relative;
width: 100%;
height: 30px;
background-color: #5EA406;
}
.banner-text{
position: absolute;
margin: -10px 0px 0px 10%;
height: 60px;
background-color: #FFF;
padding: 5px 45px;
font-family:Geneva, Arial, Helvetica, sans-serif;
font-size: 30px;
}
@media screen {
    body {
       <?PHP
	  echo $scale_details;
	?>
    }
}

@media print {
    body {
	-ms-transform: scale(1,1);
	-ms-transform-origin: top left;
	-o-transform: scale(1,1);
	-o-transform-origin: top left;
	-moz-transform: scale(1,1);
	-moz-transform-origin: top left;
	-webkit-transform: scale(1,1);
	-webkit-transform-origin: top left;
	transform: scale(1,1);
	transform-origin: top left;
    }
}
<?PHP if($_REQUEST['rbg']==1){ ?>
.node div{
    border:solid 1px #666;
    background-color: rgb(255, 255, 255) !important;
    background: none repeat scroll 0% 0% transparent;
    overflow: hidden;
    color:#333;
 }
.node div div{border:none;  }
.emp_img{ color: #333;   }
.emp_list{ border-top:1px solid #666666!important; }
.banner-container{  background: none repeat scroll 0% 0% transparent; border-top:solid 1px #666; border-bottom:solid 1px #666; }
<?PHP } ?>

    </style>
  </head>

  <body onLoad="window.print()" style="padding:20px; background-color: white;">


<div id="orgchart" style="width:<?PHP echo $width_counter ?>px; height:<?PHP echo $height_counter ?>px; background-color:#FFFFFF; ">
<div class="org-name" ><?PHP echo $c_name_details ?> </div>
<div class="banner-container" style="top:<?PHP echo floor(($height_counter/100)*90) ?>px;"><h3 class="banner-text">  Organizational Structure <?PHP echo date('F Y')?>  </h3></div></div>
<script src="js/jquery.js" type="text/javascript"></script>
<script language="javascript" type="text/javascript" src="js/jit.js"></script>
<script>
    // test data
    var json = <?PHP echo $json_string ?> ;



    var st = new $jit.ST({
      //id of viz container element
      orientation: 'top',
      injectInto: 'orgchart',
      //set duration for the animation
      duration: 0,
	  offsetY: <?PHP $offset=floor($height_counter/2)-$level_max_height; if($offset>300)echo $offset; else echo '350'; ?>,
	  offsetX: 0,
      //set distance between node and its children
      levelDistance: <?PHP echo $level_max_height ?>,
      levelsToShow: 30,
      constrained: false,
      //enable panning
      Navigation: {
        enable:true,
        panning:true
      },

      //set node and edge styles
      //set overridable=true for styling individual
      //nodes or edges
      Node: {
        height: 60,
        width: 200,
        type: 'rectangle',
        overridable: true,
      },
      Edge: {
        type: 'bezier',
        overridable: true,
		color:'#b1b1b1',
        lineWidth: 2
      },
      Tips: {
        enable: true,
        offsetX: 10,
        offsetY: 10,
        onShow: function(tip, node) {
          tip.innerHTML = node.data.name;
          tip.style.overflow = 'hidden';
        }
      },
      onBeforePlotNode: function(node){
        //add some color to the nodes in the path between the
        //root node and the selected node.

		if(node.data.height && node.data.nlevel)
		  node.data.$height = node.data.height;
          node.data.$color = "#fff";

      },
      onBeforePlotLine: function(adj){

<?PHP if($_REQUEST['rbg']==1){ ?>
adj.data.$color = "#666";
<?PHP }else{ ?>
        var keyval=adj['nodeTo']['data']['color'];
	if(keyval)
        adj.data.$color = keyval;
	else
	adj.data.$color = "#b1b1b1";
<?PHP } ?>
/*
        if (adj.nodeFrom.selected && adj.nodeTo.selected) {
          adj.data.$color = "#fff";
          adj.data.$lineWidth = 5;
        } else {
          delete adj.data.$color;
          delete adj.data.$lineWidth;
        } */
      },
      //This method is called on DOM label creation.
      //Use this method to add event handlers and styles to
      //your node.
      onCreateLabel: function(label, node){
        label.id = node.id;
		var ht=60;
		var bc="#b1b1b1";
		if(node.data.height)
		var ht=node.data.height;
		if(node.data.color)
		var bc=node.data.color;


        label.innerHTML = "<div style='background-color:"+bc+"; width:200px; height:"+ht+"px;  font-size:13px; padding-top:5px; color:#FFFFFF;  '>"+node.name+"</div>" ;
        //set label styles
        var style = label.style;
        style.width = 200 + 'px';
        style.height = ht + 'px';
        style.cursor = 'pointer';
      },


    });

    //load json data
    st.loadJSON(json);
    st.compute();
    st.onClick(st.root);


   </script>

  </body>
</html>
