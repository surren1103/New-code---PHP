<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

$p_code_edit_option=0;
$p_scode_array=array();
if($_SERVER['REQUEST_METHOD']=='POST')
{
  $product_name_ref1=$_POST['product_name_ref'];
  if($product_name_ref1 && is_numeric($product_name_ref1))
  { 
    $sql_opt=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT GROUP_CONCAT( p_sub_name SEPARATOR ',') FROM `inventory_tb` WHERE  del=1 AND product_name='$product_name_ref1' "));  
    if($sql_opt[0])
    { 
      $p_code_edit_option=1;
      $p_scode_array=explode(',',$sql_opt[0]);
    } 
  }
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['delete']=='Confirm')
  {
  $confirm=$_POST['confirm'];
  $sql_query='UPDATE inventory_master_subproduct SET
  	del= "0",
  	updated_dt= "'.$a_user_dt.'",
  	updated_ip= "'.$a_user_ip.'",
  	updated_by= "'.$a_username.'"
  	where id = "'.$confirm.'"';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  if($result)
  {
  $report='<div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are deleted...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Delete','Successful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
  else
  {
  $report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Delete','Unsuccessful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
  }
  else if($_POST['Submit']=='Update')
  { 
  $invn_name_ref=$_POST['invn_name_ref']; 
  $invn_name_ref=addslashes(trim($invn_name_ref)); 

  if($invn_name_ref){

  $product_name_ref=$_POST['product_name_ref'];
  $id=$_POST['id'];
  $product_name=$_POST['product_name'];
  $product_code=$_POST['product_code'];
  $subtype_name=$_POST['subtype_name'];
  $subtype_code=$_POST['subtype_code'];
  $subtype_tax=$_POST['subtype_tax'];

  $p_preturn=$_POST['p_preturn'];
  $p_return=$_POST['p_return'];
  $p_consume=$_POST['p_consume'];
   $p_service=$_POST['p_service'];
  $p_install=$_POST['p_install'];
  






  $product_name=addslashes(trim($product_name));
  if($product_name_ref=='add_new')
  {
    $sql_query="INSERT INTO inventory_master_product(c_id, title, p_code, created_dt, created_ip, created_by) VALUES ('$invn_name_ref', '$product_name', '$product_code', '$a_user_dt', '$a_user_ip', '$a_username') ";
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
    if($result)
    {
    $sql_sel="SELECT id from inventory_master_product WHERE c_id='$invn_name_ref' AND title='$product_name' AND created_dt='$a_user_dt' AND created_ip='$a_user_ip' AND created_by='$a_username' AND del=1 ORDER BY created_dt DESC";
    $result_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sel);
    $row_sel=mysqli_fetch_array($result_sel);
    $product_name_ref=$row_sel[0];
    } 
  }
  else if($product_name_ref && is_numeric($product_name_ref))
  {
    $sql_change="UPDATE inventory_master_product SET
    c_id= '".$invn_name_ref."',
    title= '".$product_name."', 
    ".($p_code_edit_option==0?"p_code= '".$product_code."', ":"")."     
    updated_by= '".$a_username."',
    updated_ip= '".$a_user_ip."',
    updated_dt = '".$a_user_dt."'
    WHERE del =1 AND id= '".$product_name_ref."'";
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change); 
  }
  if($product_name_ref && is_numeric($product_name_ref))
  {
    for($i=0;$i<sizeof($subtype_name);$i++)
    {
    $subtype_name[$i]=addslashes(trim($subtype_name[$i]));
    $subtype_code[$i]=addslashes($subtype_code[$i]);
    $subtype_tax[$i]=addslashes($subtype_tax[$i]);


    $p_consume[$i]=addslashes($p_consume[$i]);
    $p_return[$i]=addslashes($p_return[$i]);
    $p_preturn[$i]=addslashes($p_preturn[$i]);
    $p_service[$i]=addslashes($p_service[$i]);
    $p_install[$i]=addslashes($p_install[$i]);

    $id[$i]=addslashes($id[$i]);
    if($id[$i]=='' && $subtype_code[$i])
    { 
    $sql_query="INSERT INTO inventory_master_subproduct(c_id, p_id, title, p_code, p_tax, p_consume, p_return, p_preturn, p_service, p_install,  created_dt, created_ip, created_by) VALUES ('$invn_name_ref', '$product_name_ref', '$subtype_name[$i]', '$subtype_code[$i]', '$subtype_tax[$i]', '$p_consume[$i]', '$p_return[$i]', '$p_preturn[$i]', '$p_service[$i]', '$p_install[$i]', '$a_user_dt', '$a_user_ip', '$a_username') ";
    mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
    }
    else if($id[$i])
    {
    $st_check=0;
    if(in_array($id[$i],$p_scode_array)==true)
    $st_check=1; 
    $sql_query='UPDATE inventory_master_subproduct SET
    title= "'.$subtype_name[$i].'", 
    p_tax= "'.$subtype_tax[$i].'", 
   '.($st_check==0?'p_code= "'.$subtype_code[$i].'", ':'').' 
    p_consume= "'.$p_consume[$i].'", 
    p_return= "'.$p_return[$i].'", 
    p_preturn= "'.$p_preturn[$i].'", 
	 p_service= "'.$p_service[$i].'", 
    p_install= "'.$p_install[$i].'",  
    del= "1",
    updated_by= "'.$a_username.'",
    updated_ip= "'.$a_user_ip.'",
    updated_dt = "'.$a_user_dt.'"
    where id ="'.$id[$i].'"';
	
    mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
    } 
    }
  }
  }
  if($result)
  {
  $log_object=array($url_ref,'Update','Successful',$product_name_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
    $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are Updated...</div>';
  }



  }
}
if($product_name_ref=='')
$product_name_ref=$_POST['product_name_ref']; 
if($invn_name_ref=='')
$invn_name_ref=$_POST['invn_name_ref']; 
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

            <div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
            <div class="modal-dialog">
            <div class="modal-content">
            <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
            <h4 class="modal-title">Confirm</h4>
            </div>
            <div class="modal-body">

            Are you sure to delete...

            </div>
            <div class="modal-footer">
            <button data-dismiss="modal" class="btn btn-default" type="button">Close</button>
            <input type="hidden" id="confirm" name="confirm" value=""/>
            <button class="btn btn-warning" type="submit" value="Confirm" name="delete" >Confirm</button>
            </div>
            </div>
            </div>
            </div>

            

            <div class="form-group ">
            <label  class="control-label col-sm-2">
            Category
            </label>
            <div class="col-sm-3">
              <select name="invn_name_ref" class="form-control" id="invn_name_ref" onChange="this.form.submit()" >
               <option value="">--Select One--</option>
               <?PHP 
               $ref_invn_id='';
               $sql_section='SELECT * FROM inventory_category WHERE  del=1   ORDER BY c_code ASC';
               $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
               while(($row_section=mysqli_fetch_array($result_section))!=false)
                 {
                  $invn_id=$row_section['id'];
                  $invn_name=$row_section['title']; 
                  $invn_icon=$row_section['c_icon']; 
                  $invn_code=$row_section['c_code'];

                  $invn_name=stripslashes($invn_name);

                if(stripslashes($invn_name_ref)==$invn_id)
                { 
                  $ref_invn_id=$invn_id;
                echo '<option value="'.$invn_id.'" selected="selected" >'.$invn_code.' - '.$invn_name.'</option>';
                }
                else
                echo '<option value="'.$invn_id.'" >'.$invn_code.' - '.$invn_name.'</option>';
                 }  
                 ?>
                </select>
          </div>
        </div> 

          <?PHP if($ref_invn_id){ ?>

          <div class="form-group ">
              <label for="product_name_ref" class="control-label col-sm-2">Product <span class="text-danger" >*</span></label>
              <div class="col-sm-3"> 

                  <select name="product_name_ref" type="text" class="form-control" id="product_name_ref"    onchange="this.form.submit()" >
                      <option value="">--Select One--</option>
                      <?PHP 
            		$r_product_name='';
            		$r_product_code='';
            		$r_product_id='';
                if($product_name_ref=="add_new")
             	  {
             		echo '<option value="add_new" selected="selected" >Add New</option>';
             		}
             		else
             		echo '<option value="add_new" >Add New</option>';

               $sql_section='SELECT * FROM inventory_master_product WHERE  del=1 AND c_id="'.$ref_invn_id.'"  ORDER BY p_code ASC';
               $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
               while(($row_section=mysqli_fetch_array($result_section))!=false)
            	   {
                    $product_id=$row_section['id'];
                    $product_name=$row_section['title'];
                    $product_code=$row_section['p_code'];

                    $product_name=stripslashes($product_name);

                    if(stripslashes($product_name_ref)==$product_id)
                    {
                    $r_product_name=$product_name;
                    $r_product_code=$product_code;
                    $r_product_id=$product_id;
                    echo '<option value="'.$product_id.'" selected="selected" >'.$product_code.' - '.$product_name.'</option>';
                    }
                    else
                    echo '<option value="'.$product_id.'" >'.$product_code.' - '.$product_name.'</option>';
            	   }


            ?>
                  </select>
              </div>
              <div class="col-sm-3"></div>
          </div>


          <div class="form-group ">
              <label for="course_name" class="control-label col-sm-2">Title <span class="text-danger" >*</span></label>
              <div class="col-sm-2"><input name="product_name" type="text" class="form-control" id="product_name" size="25" value="<?PHP echo $r_product_name ?>" />  </div>
              <label for="course_name" class="control-label col-sm-1">Code <span class="text-danger" >*</span></label>
              <div class="col-sm-2"><input name="product_code" type="text" class="form-control" id="product_code" size="5" value="<?PHP echo $r_product_code ?>" <?PHP echo ($p_code_edit_option==1?'readonly':'') ?> /> </div>
          </div>

    <?PHP

    if($r_product_id || $product_name_ref=="add_new")
    {

    ?>
    <div class="form-group ">
    <div class="col-sm-10">
    <?PHP 
        $subject_details='<table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
    	  <tr bgcolor="#CCCCCC">
          <td width="8%" bgcolor="#CCCCCC" >S. No.</td>
          <td width="10%" height="30" bgcolor="#CCCCCC" > Code</td>
          <td width="30%" height="30" bgcolor="#CCCCCC" >Subtype</td> 
          <td width="10%" height="30" bgcolor="#CCCCCC" >Tax (%)</td> 
          <td width="35%" height="30" bgcolor="#CCCCCC" >Type</td>  
          <td width="7%" height="30" bgcolor="#CCCCCC" >Del</td>
        </tr>';
    	  $sql_section="SELECT * FROM  inventory_master_subproduct WHERE  del=1 AND c_id='$ref_invn_id' AND p_id='$r_product_id' ORDER BY p_code ASC";
       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
       if((mysqli_num_rows($result_section))==0)
       {

          $subject_details.='<tr>
          <td height="30">1</td>
          <td><input name="subtype_code[]" type="text" class="form-control" id="subtype_code[]" size="5" /> </td>
          <td><input name="subtype_name[]" type="text" class="form-control" id="subtype_name[]" size="25"  /></td>
          <td><input name="subtype_tax[]" type="text" class="form-control" id="subtype_tax[]" size="5" /> </td>
          <td>
          <label> <input name="p_consume[0]" type="checkbox" value="1" /> Consumable </label>
          <label> <input name="p_return[0]" type="checkbox" value="1" /> Returnable </label>
          <label> <input name="p_preturn[0]" type="checkbox" value="1" /> P.Returnable </label>
		  <label> <input name="p_service[0]" type="checkbox" value="1" /> Service </label>
          <label> <input name="p_install[0]" type="checkbox" value="1" /> Installation </label>
          </td>
          <td>&nbsp;</td>
          </tr>';
       }
       else
       {
       $count=0;
    	   while(($row_section=mysqli_fetch_array($result_section))!=false)
    	   {

           $r_subtype_name=$row_section['title'];
           $r_subtype_code=$row_section['p_code'];
           $r_subtype_tax=$row_section['p_tax'];

           $r_p_preturn=$row_section['p_preturn'];
           $r_p_return=$row_section['p_return'];
           $r_p_consume=$row_section['p_consume']; 
           $r_p_service=$row_section['p_service'];
           $r_p_install=$row_section['p_install'];  

           $r_id=$row_section['id'];
           $r_subtype_name=stripslashes($r_subtype_name);


          $st_check=0;
          if(in_array($r_id,$p_scode_array)==true)
          $st_check=1;

          $p1=$p2=$p3='';
          if($r_p_consume==1)$p1=' checked ';
          if($r_p_return==1)$p2=' checked ';
          if($r_p_preturn==1)$p3=' checked ';
		  if($r_p_service==1)$p4=' checked ';
          if($r_p_install==1)$p5=' checked ';


    		   $subject_details.='<tr>
            <td height="30">'.($count+1).'</td>
            <td ><input name="subtype_code[]" type="text" class="form-control" id="subtype_code[]" size="5" value="'.$r_subtype_code.'" '.($st_check==1?'readonly="true"':'').' /></td>
            <td height="30"><input name="subtype_name[]" type="text" class="form-control" id="subtype_name[]" size="25" value="'.$r_subtype_name.'" /> <input name="id[]" type="hidden"  id="id[]" value="'.$r_id.'" /></td>
            <td><input name="subtype_tax[]" type="text" class="form-control" id="subtype_tax[]" size="5" value="'.$r_subtype_tax.'" /> </td>
            <td>
            <label> <input name="p_consume['.$count.']" type="checkbox" value="1" '.$p1.' /> Consumable </label>
            <label> <input name="p_return['.$count.']" type="checkbox" value="1" '.$p2.' /> Returnable </label>
            <label> <input name="p_preturn['.$count.']" type="checkbox" value="1" '.$p3.' /> P.Returnable </label>
			 <label> <input name="p_service['.$count.']" type="checkbox" value="1" '.$p4.' /> Service </label>
			  <label> <input name="p_install['.$count.']" type="checkbox" value="1" '.$p5.' /> Installation </label>
            </td>
            <td><a class="btn btn-sm btn-danger padding_8" title="Trash" data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$r_id.'\'"><i class="icon-trash " ></i></a> </td>
            </tr>';

    		$count++;
    	   }
    	   }
     $subject_details.='</table>';

    echo $subject_details;
?>
 </div>
       <div class="col-sm-8 text-right">
<input name="button3" type="button" class="btn btn-sm btn-info" onClick="subject_addRow()" value="+" />  </div>
</div>
								   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>
											  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                                          </div>
                                      </div>
<?PHP } } ?>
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
<?PHP   echo $basic_js_details_array['basic']; ?>
<script>
//////////////////////////Row Add//////////////////////////
function subject_addRow()
{
    var tbl = document.getElementById('mySampleTable');
    var lastRow = tbl.rows.length;

    var iteration = lastRow;
    var row = tbl.insertRow(lastRow);
    row.style.verticalAlign ='middle';
    row.style.height ='30px';
    var i=iteration-1;

    var cellLeft = row.insertCell(0);
    var textNode = document.createTextNode(iteration);
    cellLeft.appendChild(textNode);

    var cellThree = row.insertCell(1);
    var el = document.createElement('input');
    el.type = 'text';
    el.className = 'form-control';
    el.name = 'subtype_code[]';
    el.id = 'subtype_code[]'; 
    cellThree.appendChild(el);

    var cellTwo = row.insertCell(2);
    var el = document.createElement('input');
    el.type = 'text';
    el.className = 'form-control';
    el.name = 'subtype_name[]';
    el.id = 'subtype_name[]'; 
    cellTwo.appendChild(el);

    var cellThree = row.insertCell(3);
    var el = document.createElement('input');
    el.type = 'text';
    el.className = 'form-control';
    el.name = 'subtype_tax[]';
    el.id = 'subtype_tax[]'; 
    cellThree.appendChild(el);

    var cellThree = row.insertCell(4); 
    cellThree.innerHTML('<label> <input name="p_consume['+i+']" type="checkbox" value="1" /> Consumable </label><label> <input name="p_return['+i+']" type="checkbox" value="1" /> Returnable </label><label> <input name="p_preturn['+i+']" type="checkbox" value="1" /> P.Returnable </label><label> <input name="p_service['+i+']" type="checkbox" value="1" /> Service </label><label> <input name="p_install['+i+']" type="checkbox" value="1" /> Installation </label>');

    var cellTwo = row.insertCell(5);
}

</script>
  </body>
</html>
