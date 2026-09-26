<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$file = file_get_contents('assets/json/uploadconfig.json', true);
$output_config=(array) json_decode($file, true);
$attachment_config=array();
$attachment_config=$output_config['attachment'];
$attachment_config_label = join($attachment_config,", ");
if($_SERVER['REQUEST_METHOD']=='POST')
{
if($_POST['Submit']=='Save')
{
$upload_flag=1;
$attach_condition1 = $_FILES['client_logo']['name'];
/*********************Upload Condition One*********************/
if( $attach_condition1 !="")
{
$path_info = pathinfo($_FILES['client_logo']['name']);
// remove escape characters from $_POST array
$fileSize = $_FILES['client_logo']['size'];
$fileSize= $fileSize/1024;
if($fileSize<10240)
{
if (!in_array(strtolower($path_info['extension']),$attachment_config))//array('jpeg','gif','jpg')
{
//  die ("Cannot Upload This Type of File:: Only MS Word Format");
$upload_flag="0";
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please Upload '.$attachment_config_label.'...</div>';

}else{
// remove escape characters from $_POST array
$fileName = $_FILES['client_logo']['name'];
//generate random number
$random_digit=date('dmyHis').rand('1000','9999').'.';
$new_file_name=$random_digit.strtolower($path_info['extension']);
$path= "img/client/".$new_file_name;
if(copy($_FILES['client_logo']['tmp_name'], $path))
{
$attachment =$new_file_name;
//echo $attachment;
}
else
{
$upload_flag="0";
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> File upload error try again....</div>';
}
}//else condition for jpeg document file
}
else
{
$upload_flag="0";
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please Upload less than 10 MB file...</div>';
}
}
else
{

$attachment="";
//echo $attachment;
}





if($upload_flag="1"){
$client_id =$_POST['client_id'];
$client_name =$_POST['client_name'];

$client_start1 =$_POST['client_start'];
$client_start = date("Y-m-d",strtotime ($client_start1));
$client_type =$_POST['client_type'];
$client_industry =$_POST['client_industry'];
$client_address=$_POST['client_address'];
$client_country=$_POST['client_country'];
$client_location =$_POST['client_location'];
$client_phone =$_POST['client_phone'];
$client_fax =$_POST['client_fax'];
$client_email =$_POST['client_email'];
$client_skype =$_POST['client_skype'];
$client_website =$_POST['client_website'];
$client_bankinfo =$_POST['client_bankinfo'];
$client_anniversary1 =$_POST['client_anniversary'];
$client_anniversary = date("Y-m-d",strtotime ($client_anniversary1));
$client_about=$_POST['client_about'];


$client_username =$_POST['client_username'];
$client_password =$_POST['client_password'];


$client_name=addslashes($client_name);
$client_about=addslashes($client_about);
$client_address=addslashes($client_address);

//$query_username="SELECT client_username FROM t_client_master WHERE client_username='$client_username' ";
//$result_username=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_username);
$count_username=0;//mysqli_num_rows($result_username);
if($count_username==0)
{/*
//echo $client_username ."--".$client_password ;
// Retrieve data from table where row that match this name and email
$sql1="SELECT * FROM t_client_master WHERE client_id ='$client_id' ";
$result1=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql1);

// If successfully queried
if($result1){

// Count how many row has this name and email
$count=mysqli_num_rows($result1);

// if  not found this name and email in our database, then it will insert
if($count == 0){*/
$client_id=date('dmY').rand(1001,9999);
$sql="INSERT INTO t_client_master (client_start, client_type, client_id, client_name, client_logo, client_industry, client_address, client_country, client_location, client_phone, client_fax, client_email,client_skype, client_website, client_bankinfo, client_anniversary, client_about, client_username,client_password, created_dt, created_ip, created_by)
VALUES
('$client_start','$client_type','$client_id','$client_name','$attachment','$client_industry','$client_address','$client_country','$client_location','$client_phone','$client_fax','$client_email','$client_skype','$client_website','$client_bankinfo','$client_anniversary','$client_about','$client_username','$client_password',
'$a_user_dt', '$a_user_ip', '$a_username') ";

$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
if($result)
{
/* $contact_title=$_POST['contact_title'];
$contact_person=$_POST['contact_person'];
$department=$_POST['department'];
$designation=$_POST['designation'];
$phone=$_POST['phone'];
$extension=$_POST['extension'];
$mobile=$_POST['mobile'];
$email=$_POST['email'];
$skype=$_POST['skype'];
$im_address=$_POST['im_address'];

$count_rel=sizeOf($contact_title);
for($i=0;$i<$count_rel;$i++){
    //your insert query here example:
	$query_insert="INSERT INTO t_client_master_related(client_id, contact_title, contact_person, department, designation, phone, extension, mobile, email,skype, im_address, created_dt, created_ip, created_by) VALUES ('$client_id', '$contact_title[$i]','$contact_person[$i]', '$department[$i]', '$designation[$i]', '$phone[$i]', '$extension[$i]', '$mobile[$i]', '$email[$i]', '$skype[$i]', '$im_address[$i]',
    '$a_user_dt', '$a_user_ip', '$a_username') ";
	$result_insert=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_insert);
    // then execute the query
} */
$report='<br><div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are added...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Successful',$client_name,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

}
else
{
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Unsuccessful',$client_name,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
/*}else
{
  $report='<br><div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Short Name  Already exists</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Unsuccessful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}*/
}
else
{
$report='<br><div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Username Already exists</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Unsuccessful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

}

else
{
$report='<br><div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Unsuccessful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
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
}

/*$sql_query="SELECT CONCAT('iGC',LPAD((substr(client_id,4)+1),4,'0')) FROM client_master WHERE del=1 ORDER BY substr(client_id,4)+0 DESC LIMIT 0,1";
$results=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
$rows=mysqli_fetch_array($results);
$client_id=$rows[0];
if($client_id=='')
$client_id='iGC0001';*/
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP  echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'] ?>
   
  </head>


  <body>
  <section id="container" class="">
      <!--header start-->
      <?PHP  require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
      <?PHP  require('sidebar.php'); ?>
     <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		   <?PHP  echo $breadcrumb_details ?>
              <div class="row">
                <?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.'<aside class="profile-info col-lg-9">';
			  else
			  echo '<aside class="profile-info col-lg-12">';
			   ?>
			     <div class="col-lg-12"><section class="panel">
						<div class="panel-body">
						 <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" action="#f_status" enctype="multipart/form-data">


									
									<div class="form-group " style="display:none;">
                                          <label for="client_id" class="control-label col-sm-2"> ID<span class="text-danger" >*</span></label>
                                          <div class="col-sm-2">
                                          <input name="client_id" type="text" id="client_id" class="form-control" title="Enter Client Id" size="5" onblur="CalUsername()"/> </div> <div class="col-sm-2"><button  type="button" class="btn btn-info"  onclick="chkShortName()" style="cursor:pointer">Check Availablity</button>
                                          </div> <div class="col-sm-4" id="spanSName"></div>

                                    </div>
                                        <div class="form-group ">

										  <label for="client_name" class="control-label col-sm-2"> Name  <span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                              <input class="form-control" id="client_name" name="client_name" type="text" required maxlength="70" onKeyUp="dodacheck(this)"/>
                                          </div>

                                    </div>
                                      
									    <div class="form-group " style="display:none;">
                                          <label for="client_id" class="control-label col-sm-2">Client Start</label>
                                          <div class="col-sm-2">
                                          <input name="client_start" type="text" id="client_start" class="form-control" size="10" title="Select Calendar"/>

                                          </div>
										  <label for="client_shortname" class="control-label col-sm-2">Client Type </label>
                                          <div class="col-sm-3">
                                              <input name="client_type" type="text" id="client_type" class="form-control" title="Enter Client Type" size="25"/>
                                          </div>
                                    </div>
							           <div class="form-group " style="display:none;">
                                          <label for="client_logo" class="control-label col-sm-2">Client Logo</label>
                                          <div class="col-sm-5">
                                          <input name="client_logo" type="file" id="client_logo" size="15" class="form-control" title="Enter Client Logo"/>     <span class="help-block"> <br>Support: <?PHP   echo $attachment_config_label ?></span>

                                          </div>
                                         </div>
      							           <div class="form-group " style="display:none;">
										  <label for="client_industry" class="control-label col-sm-2">Industry </label>
                                          <div class="col-sm-3">
                                              <input name="client_industry" type="text" id="client_industry" class="form-control" title="Select Industry" size="25"/>
                                          </div>
                                    </div>
							    <div class="form-group " style="display:none;">
                                          <label for="client_address" class="control-label col-sm-2">Address</label>
                                          <div class="col-sm-3">
                                          <textarea name="client_address" cols="25" rows="3" id="client_address" class="form-control" title="Enter Address"></textarea>
                                          </div>
										  <label for="client_country" class="control-label col-sm-2">Country </label>
                                          <div class="col-sm-3">
                                              <input name="client_country" type="text" id="client_country" class="form-control" title="Enter Country" size="25"/>
                                          </div>
                                    </div>
								<div class="form-group " style="display:none;">
                                          <label for="client_phone" class="control-label col-sm-2">Phone</label>
                                          <div class="col-sm-3">
                                          <input name="client_phone" type="text" class="form-control" id="client_phone" title="Enter Phone No." size="25" />
                                          </div>
										  <label for="client_fax" class="control-label col-sm-2">Fax </label>
                                          <div class="col-sm-3">
                                              <input name="client_fax" type="text" id="client_fax" class="form-control" title="Enter Fax" size="25"/>
                                          </div>
                                    </div>
									<div class="form-group " style="display:none;">
                                          <label for="client_email" class="control-label col-sm-2">Email</label>
                                          <div class="col-sm-3">
                                          <input name="client_email" type="text" class="form-control" id="client_email" title="Enter Email" size="25" />
                                          </div>
										  <label for="client_website" class="control-label col-sm-2">Website </label>
                                          <div class="col-sm-3">
                                              <input name="client_website" type="text" id="client_website" class="form-control" title="Enter Website" size="25"/>
                                          </div>
                                    </div>
									<div class="form-group " style="display:none;">
                                          <label for="client_skype" class="control-label col-sm-2">Skype</label>
                                          <div class="col-sm-5">
                                          <input name="client_skype" type="text" class="form-control" id="client_skype" title="Enter Skype Address" size="25" />
                                          </div>

                                    </div>
<?PHP /*
                                    <div class="form-group ">

                                    <label for="client_location" class="control-label col-sm-2">Location Map </label>
                                                        <div class="col-sm-3">
                                                            <input name="client_location" type="text" id="client_location" class="form-control" title="Enter Location Map" size="25"/>
                                                        </div>
                                                                                            </div>
									<div class="form-group ">
                                          <label for="client_anniversary" class="control-label col-sm-2">Anniversary</label>
                                          <div class="col-sm-2">
                                          <input name="client_anniversary" type="text" id="client_anniversary" class="form-control" size="10" title="Select Calendar"/>
                                          </div>
										  <label for="client_bankinfo" class="control-label col-sm-2">Bank Info </label>
                                          <div class="col-sm-3">
                                              <input name="client_bankinfo" type="text" class="form-control" id="client_bankinfo" title="Enter Bank Info" size="25" />
                                          </div>
                                    </div>
									<div class="form-group ">
                                          <label for="client_username" class="control-label col-sm-2">Username</label>
                                          <div class="col-sm-2">
                                          <input name="client_username" type="text" class="form-control" id="client_username" title="Enter username" size="25" />
                                          </div>
										  <label for="client_password" class="control-label col-sm-2">Password</label>
                                          <div class="col-sm-3">
                                              <input name="client_password" type="password" class="form-control" id="client_password" title="Enter Password" size="25" />
                                          </div>
                                    </div>
									<div class="form-group ">
                                          <label for="client_about" class="control-label col-sm-2">About</label>
                                          <div class="col-sm-2">
                                          <textarea name="client_about" cols="70" rows="5" id="client_about" class="form-control" title='Enter About Company'></textarea>
                                          </div>

                                    </div>

									<div class="form-group"  id="f_status"><div  class="col-sm-12" >
                                                <table class="table table-hover" id="mySampleTable">
                                                  <thead>
                                                    <tr>
                                                      <th>S.No</th>
                                                      <th>Title</th>
                                                      <th>Contact Person </th>
                                                      <th>Department</th>
                                                      <th>Designation</th>
                                                      <th>Phone</th>
                                                      <th>Ext. </th>
                                                      <th>Mobile</th>
                                                      <th>Email</th>
													  <th>Skype</th>
                                                      <th>IM Address</th>
                                                      <th></th>
                                                    </tr>
                                                  </thead>
                                                  <tbody>
                                                    <tr class="odd gradeX">
                                                      <td>1</td>
                                                      <td ><input type="text" name="contact_title[]" id="contact_title1"   size="8"   class="form-control"/></td>
                                                      <td  ><input type="text" name="contact_person[]" id="contact_person1"   size="30"   class="form-control"/></td>
                                                      <td  ><input type="text" name="department[]" id="department1"   size="20"  class="form-control" />
                                                      </td>
                                                      <td ><input type="text" name="designation[]" id="designation1"   size="20" class="form-control" /></td>
                                                      <td ><input type="text" name="phone[]" id="phone1"   size="20"  class="form-control"/></td>
                                                      <td ><input type="text" name="extension[]" id="extension1"   size="10" class="form-control" /></td>
                                                      <td ><input type="text" name="mobile[]" id="mobile1"   size="20"  class="form-control"/></td>
                                                      <td  ><input type="text" name="email[]" id="email1"   size="20" class="form-control"/></td>
													   <td  ><input type="text" name="skype[]" id="skype1"   size="20" class="form-control"/></td>
                                                      <td  ><input type="text" name="im_address[]" id="im_address1"   size="20" class="form-control"/></td>
                                                      <td><input name="button" id="button_1" type="button" class="btn btn-info" onClick="addRow()" value="+" /></td>
                                                    </tr>
                                                  </tbody>
                                                </table>
                                              </div></div>
*/ ?>
								   <div class="form-group"  id="f_status">
                                     <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Save">Save</button>
                                              <button class="btn btn-default" type="reset">Reset</button>

                                          </div>

                                    </div>

                                  </form>
                              </div>
						 <?PHP  echo $report ?>
						   </div>
                      </section></div>

				  </aside>

              </div>



          </section>
      </section>
      <!--main content end-->
  </section>

   <?PHP  echo $basic_js_details_array['basic'] .$basic_js_details_array['date_picker']?>
<script>
$(document).ready(function() {
$('#client_start').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0, startDate: ''});
$('#client_anniversary').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0, startDate: ''});
 });


function chkShortName()
{

var short_name=document.getElementById("client_id").value;
if(short_name!='')
{
 
$.ajax({
		type:"GET",
		url:"t_client_related.php?short_name="+short_name,
		cache:false,
		async: false,
		success:function(rsponse)
		{

			var array_return = rsponse.split( "^" );
			//alert(array_return[0]);
			document.getElementById('spanSName').innerHTML=array_return[0];

				}
	});
}
}
/**************************************Row Insert in Table ***************************/

 function addRow()
     {

          var tbl = document.getElementById('mySampleTable');
          var lastRow = tbl.rows.length;

          var iteration = lastRow;
          var row = tbl.insertRow(lastRow);
		  row.style.verticalAlign ='top';

          var cellOne = row.insertCell(0);
          var textNode = document.createTextNode(iteration);
		  cellOne.appendChild(textNode);


		   var cellTwo = row.insertCell(1);
		   var el = document.createElement('input');
		   el.type = 'text';
           el.name = 'contact_title[]';
		   el.align = 'left';
		   el.className = 'form-control';
           // the exact same thing with a unique id
           el.id = 'contact_title' + iteration;
		   el.size = 8;
           cellTwo.appendChild(el);


		   var cellThree = row.insertCell(2);
		   var el = document.createElement('input');
		   el.type = 'text';
           el.name = 'contact_person[]';
		   el.align = 'left';
		   el.className = 'form-control';
           // the exact same thing with a unique id
           el.id = 'contact_person' + iteration;
		   el.size = 30;
           cellThree.appendChild(el);



		   var cellFour = row.insertCell(3);
		   var el = document.createElement('input');
		   el.type = 'text';
           el.name = 'department[]';
		   el.align = 'left';
		   el.className = 'form-control';
           // the exact same thing with a unique id
           el.id = 'department' + iteration;
		   el.size = 20;
           cellFour.appendChild(el);


		   var cellFive = row.insertCell(4);
		   var el = document.createElement('input');
		   el.type = 'text';
           el.name = 'designation[]';
		   el.align = 'left';
		   el.className = 'form-control';
           // the exact same thing with a unique id
           el.id = 'designation' + iteration;
		   el.size = 20;
           cellFive.appendChild(el);


		   var cellSix = row.insertCell(5);
		   var el = document.createElement('input');
		   el.type = 'text';
           el.name = 'phone[]';
		   el.align = 'left';
		   el.className = 'form-control';
           // the exact same thing with a unique id
           el.id = 'phone' + iteration;
		   el.size = 20;
           cellSix.appendChild(el);


		   var cellSeven = row.insertCell(6);
		   var el = document.createElement('input');
		   el.type = 'text';
           el.name = 'extension[]';
		   el.align = 'left';
		   el.className = 'form-control';
           // the exact same thing with a unique id
           el.id = 'extension' + iteration;
		   el.size = 10;
           cellSeven.appendChild(el);


		   var cellEight = row.insertCell(7);
		   var el = document.createElement('input');
		   el.type = 'text';
           el.name = 'mobile[]';
		   el.align = 'left';
		   el.className = 'form-control';
           // the exact same thing with a unique id
           el.id = 'mobile' + iteration;
		   el.size = 20;
           cellEight.appendChild(el);


		   var cellNine = row.insertCell(8);
		   var el = document.createElement('input');
		   el.type = 'text';
           el.name = 'email[]';
		   el.align = 'left';
		   el.className = 'form-control';
           // the exact same thing with a unique id
           el.id = 'email' + iteration;
		   el.size = 20;
           cellNine.appendChild(el);

		     var cellEleven = row.insertCell(9);
		   var el = document.createElement('input');
		   el.type = 'text';
           el.name = 'skype[]';
		   el.align = 'left';
		   el.className = 'form-control';
           // the exact same thing with a unique id
           el.id = 'skype' + iteration;
		   el.size = 20;
           cellEleven.appendChild(el);


 		   var cellTen = row.insertCell(10);
		   var el = document.createElement('input');
		   el.type = 'text';
           el.name = 'im_address[]';
		   el.align = 'left';
		   el.className = 'form-control';
           // the exact same thing with a unique id
           el.id = 'im_address' + iteration;
		   el.size = 20;
           cellTen.appendChild(el);

		  document.getElementById('button_add').style.display='none';
		  var btnid='button_'+(iteration-1);
		  document.getElementById(btnid).style.display='none';



     }

     function removeRow()
     {

          // grab the element again!
          var tbl = document.getElementById('mySampleTable');
          // grab the length!
          var lastRow = tbl.rows.length;
          // delete the last row if there is more than one row!
          if (lastRow > 2) tbl.deleteRow(lastRow - 1);
     }

  function CalUsername()
  {
 document.getElementById('client_username').value = document.getElementById('client_id').value;
  }

</script>

  </body>
</html>
