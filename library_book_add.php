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
  $accession_no=$_POST['accession_no'];
$accession_no=addslashes($accession_no);

$sql_check=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM book_tb WHERE del=1 AND accession_no='$accession_no'"));
if($sql_check==0)
{

$course_type=$_POST['course_type'];
$resource_type=$_POST['resource_type'];
$resource_name=$_POST['resource_name'];
$convert_title=$_POST['convert_title'];
$convert_name=$_POST['convert_name'];
$call_number=$_POST['call_number'];
$copy_no=$_POST['copy_no'];
$resource_department=$_POST['resource_department'];
$author_name=$_POST['author_name'];
$publisher_name=$_POST['publisher_name'];
$resource_subname=$_POST['resource_subname'];
$resource_subject=$_POST['resource_subject'];
$isbn_number=$_POST['isbn_number'];
$issn_month=$_POST['$issn_month'];
$resource_edition=$_POST['resource_edition'];
$revised_edition=$_POST['revised_edition'];
$reference_copy=$_POST['reference_copy'];
$publish_year=$_POST['publish_year'];
$publish_volume=$_POST['publish_volume'];
$shelf_no=$_POST['shelf_no'];
$rack_no=$_POST['rack_no'];
$page_no=$_POST['page_no'];
$resource_price=$_POST['resource_price'];
$resource_source=$_POST['resource_source'];
$resource_remarks=$_POST['resource_remarks'];
$disc_no=$_POST['disc_no'];
$bill_no=$_POST['bill_no'];
$bill_date=$_POST['bill_date'];
$resource_supplier=$_POST['resource_supplier'];





$resource_department1=implode(',',$resource_department);


$course_type=addslashes($course_type);
$resource_type=addslashes($resource_type);
$accession_no=addslashes($accession_no);
$resource_name=addslashes($resource_name);

$convert_title=addslashes($convert_title);
$convert_name=addslashes($convert_name);
$call_number=addslashes($call_number);
$copy_no=addslashes($copy_no);
$resource_department1=addslashes($resource_department1);
$author_name=addslashes($author_name);
$publisher_name=addslashes($publisher_name);
$no_of_book=addslashes($no_of_book);
$transfer_to=addslashes($transfer_to);
$rack_self=addslashes($rack_self);




$resource_subname=addslashes($resource_subname);
$resource_subject=addslashes($resource_subject);
$isbn_number=addslashes($isbn_number);
$issn_month=addslashes($issn_month);
$resource_edition=addslashes($resource_edition);
$revised_edition=addslashes($revised_edition);
$publish_year=addslashes($publish_year);
$publish_volume=addslashes($publish_volume);
$shelf_no=addslashes($shelf_no);
$rack_no=addslashes($rack_no);
$page_no=addslashes($page_no);
$resource_price=addslashes($resource_price);
$resource_source=addslashes($resource_source);
$resource_remarks=addslashes($resource_remarks);
$disc_no=addslashes($disc_no);
$bill_no=addslashes($bill_no);
$resource_supplier=addslashes($resource_supplier);

if($bill_date)
$bill_date=date('Y-m-d',strtotime($bill_date));
else
$bill_date='';

$ebook_attachment="";
if($resource_type==1)
{
    $ebook_file=$_FILES['ebook'];
    // print_r($ebook_file);
    // exit;
    $attach_condition1 = $_FILES['ebook']['name'];
    /*********************Upload Condition One*********************/
    if( $attach_condition1 != "")
    {
        $path_info = pathinfo($_FILES['ebook']['name']);
        
            
                $fileName = $_FILES['ebook']['name'];
                
                $random_digit=date('dmyHis').rand('1000','9999').'.';
                $new_file_name=$random_digit.strtolower($path_info['extension']);
                $path= "files/library_ebook/".$new_file_name;
                
                if(strtolower($path_info['extension'])=='pdf')
                {
                    if(copy($_FILES['ebook']['tmp_name'], $path))
                    { 
                        $ebook_attachment =$new_file_name;	
                    
                    }
                }
                
               
                
    }
}

$insert_query="INSERT INTO book_tb( course_type, resource_type, accession_no, resource_name, convert_title, convert_name, call_number, copy_no,  resource_department, author_name, publisher_name, resource_subname, resource_subject, isbn_no,issn_month, edition, redition, year, volume, shelf_no, rack_no, page_no, price, source, remarks, disc, billno, billdate, supplier_code, created_dt, created_ip, created_by,ebook_attachment,reference_copy) VALUES
( '$course_type', '$resource_type', '$accession_no', '$resource_name', '$convert_title', '$convert_name', '$call_number', '$copy_no',   '$resource_department1', '$author_name', '$publisher_name', '$resource_subname', '$resource_subject', '$isbn_number', '$issn_month', '$resource_edition', '$revised_edition', '$publish_year', '$publish_volume', '$shelf_no', '$rack_no', '$page_no', '$resource_price', '$resource_source', '$resource_remarks', '$disc_no', '$bill_no', '$bill_date', '$resource_supplier',   '$a_user_dt', '$a_user_ip', '$a_username','$ebook_attachment','$reference_copy')";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $insert_query);
  if($result)
  {

  ////////////Update Log///////////////
  $log_object=array($url_ref,'Add','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are added...</div>';
  }
  }
  else
  {

   ////////////Update Log///////////////
  $log_object=array($url_ref,'Add','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Accession no. Already Exists....</div>';

  $post_details['course_type']=$_POST['course_type'];
$post_details['resource_type']=$_POST['resource_type'];
$post_details['resource_name']=$_POST['resource_name'];
$post_details['convert_title']=$_POST['convert_title'];
$post_details['convert_name']=$_POST['convert_name'];
$post_details['call_number']=$_POST['call_number'];
$post_details['resource_department']=$_POST['resource_department'];
$post_details['author_name']=$_POST['author_name'];
$post_details['publisher_name']=$_POST['publisher_name'];
$post_details['resource_subname']=$_POST['resource_subname'];
$post_details['resource_subject']=$_POST['resource_subject'];
$post_details['isbn_number']=$_POST['isbn_number'];
$post_details['issn_month']=$_POST['issn_month'];
$post_details['resource_edition']=$_POST['resource_edition'];
$post_details['revised_edition']=$_POST['revised_edition'];
$post_details['publish_year']=$_POST['publish_year'];
$post_details['publish_volume']=$_POST['publish_volume'];
$post_details['shelf_no']=$_POST['shelf_no'];
$post_details['rack_no']=$_POST['rack_no'];
$post_details['page_no']=$_POST['page_no'];
$post_details['resource_price']=$_POST['resource_price'];
$post_details['resource_source']=$_POST['resource_source'];
$post_details['resource_remarks']=$_POST['resource_remarks'];
$post_details['disc_no']=$_POST['disc_no'];
$post_details['bill_no']=$_POST['bill_no'];
$post_details['bill_date']=$_POST['bill_date'];
$post_details['resource_supplier']=$_POST['resource_supplier'];
$post_details['reference_copy']=$_POST['reference_copy'];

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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down'].$basic_style_details_array['date_picker']; ?>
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

                  <div class="col-sm-12">
        <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
        <div class="row">
        <?PHP //////////////////////////////// Resource / Assession No. / Title ////////////////////////////// ?>
        <div class="col-sm-8 student_container">
        <section class="panel">
        <header class="panel-heading">
        Resource / Accession No. / Title
        </header>
          <div class="col-sm-12">
        <div class="form">
		<div class="form-group " style="display:none">
        <label for="course_type" class="control-label col-sm-4">
            Type
        </label>
        <div class="col-sm-7">
         <input name="course_type" type="radio" value="day" <?PHP echo $c1 ?> /> Day
		  <input name="course_type" type="radio" value="evening" <?PHP echo $c2 ?> /> Evening
        </div>
        </div>
        <div class="form-group ">
        <label for="resource_type" class="control-label col-sm-3">
           Resource <span class="text-danger" >*</span>
        </label>
        <div class="col-sm-7">
         <select name="resource_type" class="form-control" id="resource_type" style="width:205px;" required onchange="callISSNLabel(this)">
              <?PHP
				$sql_section='SELECT * FROM  book_category_tb WHERE category="Resource"  AND del=1 ORDER BY category_order ASC';
				$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
			
				while(($row_section=mysqli_fetch_array($result_section))!=false)
				{
						$s_id=$row_section['id'];
						$category_name=$row_section['category_name'];
						if($post_details['resource_type']==$s_id){
						echo "<option value='$s_id' selected>$category_name</option>";
						   
						}
						else
						echo "<option value='$s_id'>$category_name</option>";
				}
		     ?>
            </select>
        </div>
        </div>

        <div class="form-group ">
        <label for="accession_no" class="control-label col-sm-3">
           Accession No <span class="text-danger" >*</span>
        </label>
        <div class="col-sm-5" style="float:left;">
		  <input class="form-control" id="accession_no" name="accession_no" maxlength="20"   type="text" required  value="<?PHP echo $post_details['accession_no'] ?>" />
		  </div>
		   <div class="col-sm-2" ><img src="img/check_availability.jpg" width="90" height="30" onClick="checkavailable()" /></div>
		  <div class="col-sm-1"> <span  id="available_details"></span></div>

        </div>
        <div class="form-group ">
        <label for="joined_date" class="control-label col-sm-3">
         Title<span class="text-danger" >*</span>
        </label>
        <div class="col-sm-7">
         <input name="resource_name" type="text"class="form-control" id="resource_name" required onKeyUp="convert_name.value=this.value;" value="<?PHP echo $post_details['resource_name'] ?>" />
        </div>
        </div>

        <div class="form-group ">
        <label  class="control-label col-sm-3">
         Sub Title
        </label>
        <div class="col-sm-7">
        <input name="resource_subname" type="text" class="form-control" id="resource_subname"  value="<?PHP echo $post_details['resource_subname'] ?>" />
        </div>
        </div>

        <div class="form-group ">
        <label for="convert_title" class="control-label col-sm-3">
          Convert Title <span class="text-danger" >*</span>
        </label>
        <div class="col-sm-7">
         <select name="convert_title"class="form-control" id="convert_title" style="width:205px;" onChange="call_ondropdown(this.value,'resource_name','transliterateTextarea')">
		  <option value=''>- Sel -</option>
		  <option value='ta' <?PHP if($post_details['convert_title']=='ta') echo 'selected'; ?>>Tamil</option>
		  <option value='ur' <?PHP if($post_details['convert_title']=='ur') echo 'selected'; ?>>Urdu</option>
		  <option value='ar' <?PHP if($post_details['convert_title']=='ar') echo 'selected'; ?>>Arabic</option>
		  <option value='hi' <?PHP if($post_details['convert_title']=='hi') echo 'selected'; ?>>Hindi</option>
		  </select>
        </div>
        </div>

        <div class="form-group ">
        <label for="convert_name" class="control-label col-sm-3">
          Title
        </label>
        <div class="col-sm-7">
          <input name="convert_name" type="text"class="form-control" id="transliterateTextarea" value="<?PHP echo $post_details['convert_name'] ?>" />
        </div>
        </div>
        
        <?PHP
        // if($post_details['resource_type']==1)
        // {
        
        ?>
        
        <div class="form-group " style="display:none" id="ebook_div">
        <label for="ebook" class="control-label col-sm-3">
          E-Book Upload
        </label>
        <div class="col-sm-7">
          <input name="ebook" type="file"class="form-control" id="ebook" accept=".pdf" />
        </div>
        </div>
        
        <?PHP
        // }
        ?>
        
        <div class="form-group ">
        <label   for="reference_copy" class="control-label col-sm-3">
        Reference Copy
        </label>
        <div class="col-sm-4">
         <input type="checkbox" name="reference_copy" value="1"  <?PHP if($post_details['reference_copy']==1) echo 'checked'; ?>/> Yes
        </div>
        </div>




        </div>
        </div>
        </section>
        </div>

        <?PHP ////////////////////////////////Author / Publisher / Supplier ////////////////////////////// ?>
        <div class="col-sm-4 student_container">
        <section class="panel">
        <header class="panel-heading">
        Author / Publisher / Supplier </header>
        <div class="col-sm-12">
        <div class="form">
        <div class="form-group ">
        <label for="author_name" class="control-label col-sm-4">
            Author <span class="text-danger" >*</span>
        </label>
        <div class="col-sm-7">
          <input name="author_name" type="text" class="form-control" id="author_name"  required  value="<?PHP echo $post_details['author_name'] ?>" />
        </div>
        </div>

        <div class="form-group ">
        <label for="publisher_name" class="control-label col-sm-4">
           Publisher
        </label>
        <div class="col-sm-7">
		  <input class="form-control" id="publisher_name" name="publisher_name"   type="text"   value="<?PHP echo $post_details['publisher_name'] ?>"/>
        </div>
        </div>
        <div class="form-group ">
        <label for="resource_supplier" class="control-label col-sm-4">
          Supplier
        </label>
        <div class="col-sm-5">
      <select name="resource_supplier" id="resource_supplier"   class="form-control">
              <?PHP

$sql_section='SELECT * FROM  book_supplier WHERE del=1 ORDER BY supplier_name ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
		$s_id=$row_section['id'];
		$supplier_name=$row_section['supplier_name'];
		$supplier_address=$row_section['address'];
		$supplier_name=stripslashes($supplier_name);
		$supplier_address=urlencode(stripslashes($supplier_address));
		if($post_details['resource_supplier']==$s_id)
		echo "<option value='$s_id' title='$supplier_address' selected>$supplier_name</option>";
		else
		echo "<option value='$s_id' title='$supplier_address'>$supplier_name</option>";
}


		  ?>
            </select>

        </div>
        </div>

        <div class="form-group ">
          <label for="resource_source" class="control-label col-sm-4">
         Source
          </label>
          <div class="col-sm-5">
              <select name="resource_source" id="resource_source"  class="form-control">
		  <option value=''>- Sel -</option>
            <?PHP
			$sql_section='SELECT * FROM  book_category_tb WHERE category="Source"  AND del=1 ORDER BY category_order ASC';
			$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
			while(($row_section=mysqli_fetch_array($result_section))!=false)
			{
					$s_id=$row_section['id'];
					$category_name=$row_section['category_name'];
					if($post_details['resource_source']==$s_id)
					echo "<option value='$s_id' selected>$category_name</option>";
					else
					echo "<option value='$s_id'>$category_name</option>";
			}
		  ?>
          </select>

        </div>
        </div>


        </div>
        </div>
        </section>
        </div>
    </div>

		 <?PHP ////////////////////////////////Category Details ////////////////////////////// ?>

        <div class="row">
        <div class="col-sm-8 student_container">
        <section class="panel">
        <header class="panel-heading">
       Category Details
        </header>
          <div class="col-sm-12">
        <div class="form">
        <div class="form-group ">
        <label  for="resource_subject" class="control-label col-sm-3">
         Subject
        </label>
        <div class="col-sm-7">
         <select name="resource_subject" id="resource_subject"  class="form-control"  >
		  <option value=''>- Sel -</option>
		  <?PHP

$sql_section='SELECT * FROM  book_category_tb WHERE category="Subject"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
		$s_id=$row_section['id'];
		$category_name=$row_section['category_name'];
		if($post_details['resource_subject']==$s_id)
		echo "<option value='$s_id' selected>$category_name</option>";
		else
		echo "<option value='$s_id'>$category_name</option>";
}


		  ?>
		  </select>
        </div>
        </div>

        <div class="form-group ">
        <label for="resource_department" class="control-label col-sm-3">
          Branch
        </label>
        <div class="col-sm-7">
          <select name="resource_department[]" class="multiple_check form-control" id="resource_department" multiple="multiple"   >
		  <?PHP

$sql_section='SELECT * FROM  book_category_tb WHERE category="Department"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
		$s_id=$row_section['id'];
		$category_name=$row_section['category_name'];
		if(in_array($s_id,$post_details['resource_department'])==true)
		echo "<option value='$s_id' selected>$category_name</option>";
		else
		echo "<option value='$s_id'>$category_name</option>";
}


		  ?>
		  </select>
        </div>
        </div>
        <div class="form-group ">
        <label for="call_number" class="control-label col-sm-3">
       Call No
        </label>
        <div class="col-sm-3">
          <input name="call_number" type="text" class="form-control" id="call_number" size="25" maxlength="70" onKeyUp="validatephone(this)"  value="<?PHP echo $post_details['call_number'] ?>"/>
        </div>
         
        <label for="copy_no" class="control-label col-sm-1" style="white-space:nowrap;">
       Copy No
        </label>
        <div class="col-sm-3">
          <input name="copy_no" type="text" class="form-control" id="copy_no" size="25" maxlength="70" onKeyUp="dodacheckalphanum(this)"  value="<?PHP echo $post_details['copy_no'] ?>"/>
        </div>
        </div>
        
        <?PHP 
        
				$sql_section='SELECT * FROM  book_category_tb WHERE category="Resource"  AND del=1 ORDER BY category_order ASC';
				$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
				while(($row_section=mysqli_fetch_array($result_section))!=false)
				{
						$s_id=$row_section['id'];
				}
        ?>

        <div class="form-group ">
        <label  for="isbn_number" class="control-label col-sm-3">
        <span id="span_isbn">ISBN No</span>
        <span id="span_issn"  style="display:none">ISSN No</span>
        </label>
        <div class="col-sm-4">
         <input name="isbn_number" type="text" class="form-control" id="isbn_number"  maxlength="70"   value="<?PHP echo $post_details['isbn_number'] ?>"/>
        </div>
        </div>
        
        <div class="form-group " id="div_issn_month" style="display:none">
        <label  for="issn_month" class="control-label col-sm-3">
        Month
        </label>
        <div class="col-sm-4">
         <input name="issn_month" type="text" class="form-control" id="issn_month"  maxlength="70"   value="<?PHP echo $post_details['issn_month'] ?>"/>
        </div>
        </div>

        <div class="form-group ">
        <label for="resource_edition" class="control-label col-sm-3">
         Edition
        </label>
        <div class="col-sm-4">
          <input name="resource_edition" type="text" class="form-control" id="resource_edition" maxlength="10"   value="<?PHP echo $post_details['resource_edition'] ?>"/>
        </div>
        </div>

        <div class="form-group ">
        <label   for="revised_edition" class="control-label col-sm-3">
        Revised Edition
        </label>
        <div class="col-sm-4">
         <input type="checkbox" name="revised_edition" value="1"  <?PHP if($post_details['revised_edition']==1) echo 'checked'; ?>/> Yes
        </div>
        </div>

        <div class="form-group ">
        <label for="publish_year" class="control-label col-sm-3">
          Published Year
        </label>
        <div class="col-sm-4">
            <input name="publish_year" type="text" class="form-control" id="publish_year" maxlength="70" onKeyUp="validatephone(this)"  value="<?PHP echo $post_details['publish_year'] ?>"/>
        </div>
        </div>

		<div class="form-group ">
        <label for="publish_volume" class="control-label col-sm-3">
         Volume
        </label>
        <div class="col-sm-4">
            <input name="publish_volume" type="text" class="form-control" id="publish_volume" size="25" maxlength="70"   value="<?PHP echo $post_details['publish_volume'] ?>"/>
        </div>
        </div>

		<div class="form-group ">
		</div>

        </div>
        </div>
        </section>
        </div>


        <?PHP ////////////////////////////////Location / Price ////////////////////////////// ?>
        <div class="col-sm-4 student_container1">
        <section class="panel">
        <header class="panel-heading">
      Location / Price
        </header>
          <div class="col-sm-12">
        <div class="form">
        <div class="form-group ">
        <label for="shelf_no" class="control-label col-sm-4">
            Shelf No
        </label>
        <div class="col-sm-7">
        <input name="shelf_no" type="text" class="form-control" id="shelf_no" size="25" maxlength="70"  value="<?PHP echo $post_details['shelf_no'] ?>"/>
        </div>
        </div>

        <div class="form-group ">
        <label for="rack_no" class="control-label col-sm-4">
            Rack No
        </label>
        <div class="col-sm-7">
          <input name="rack_no" type="text" class="form-control" id="rack_no" size="25" maxlength="70"   value="<?PHP echo $post_details['rack_no'] ?>"/>
        </div>
        </div>
        <div class="form-group ">
        <label for="page_no" class="control-label col-sm-4">
         Page No
        </label>
        <div class="col-sm-7">
          <input name="page_no" type="text" class="form-control" id="page_no" size="25" maxlength="70"  value="<?PHP echo $post_details['page_no'] ?>"/>
        </div>
        </div>

        <div class="form-group ">
          <label for="donate_blood" class="control-label col-sm-4">
           No. of Disk
          </label>
          <div class="col-sm-7">
            <input name="disc_no" type="text" class="form-control" id="disc_no" size="25" maxlength="10"  value="<?PHP echo $post_details['disc_no'] ?>"/>

        </div>
        </div>

        <div class="form-group ">
        <label for="bill_no" class="control-label col-sm-4">
          Bill No
        </label>
        <div class="col-sm-7">
          <input name="bill_no" type="text" class="form-control" id="bill_no" size="25" maxlength="70"  value="<?PHP echo $post_details['bill_no'] ?>"/>
        </div>
        </div>

        <div class="form-group ">
        <label for="community" class="control-label col-sm-4">
          Bill Date
        </label>
        <div class="col-sm-7">
          <input name="bill_date" type="text" class="form-control calendar" id="bill_date" size="25" maxlength="10" placeholder="dd-mm-yyyy"  value="<?PHP echo $post_details['bill_date'] ?>"/>
        </div>
        </div>

        <div class="form-group ">
        <label for="caste" class="control-label col-sm-4">
          Price
        </label>
        <div class="col-sm-7">
          <input name="resource_price" type="text" class="form-control" id="resource_price" size="25" maxlength="70"  value="<?PHP echo $post_details['resource_price'] ?>"/>
        </div>
        </div>

        <div class="form-group ">
        <label for="caste" class="control-label col-sm-4">
          Remarks
        </label>
        <div class="col-sm-7">
          <input name="resource_remarks" type="text" class="form-control" id="resource_remarks" size="25"  value="<?PHP echo $post_details['resource_remarks'] ?>" />
        </div>
        </div>


        </div>
        </div>
        </section>
        </div>


        </div>
        <div class="row">

          <div class="col-sm-12">
          <section class="panel">
          <div class="col-sm-offset-2 col-sm-10 padding-tb15">
                <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Update">Add</button>
                <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
          </div>
          </section>
          </div>
        </div>
        </form>
  </div>
  <?PHP   echo $report ?>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span>
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'].$basic_js_details_array['date_picker']; ?>
<script type="text/javascript" src="https://www.google.com/jsapi"></script>

   <script type="text/javascript">

   var t_language="ta",t_source_name="resource_name",t_destination="transliterateTextarea",translation_control;
   google.load("elements", "1", { packages: "transliteration" });
   function onLoad() {
   var options = {sourceLanguage: 'en', destinationLanguage:['ta', 'ar', 'hi', 'ur'],shortcutKey: 'ctrl+g', transliterationEnabled: true};
   translation_control=new google.elements.transliteration.TransliterationControl(options);
   translation_control.makeTransliteratable([t_destination]);
   }
   google.setOnLoadCallback(onLoad);
   google.load("language", "1");
   function call_ondropdown(t_lang,t_text,trans_text) {
   if(t_lang)
   {
   t_language=t_lang;
   t_source_name=t_text;
   t_destination=trans_text;
   var resource_name=document.getElementById(t_source_name).value.trim();
   google.language.transliterate([resource_name], "en", t_language, function(result) {
   if (!result.error) {
   var container = document.getElementById(t_destination);
   if (result.transliterations && result.transliterations.length > 0 &&
   result.transliterations[0].transliteratedWords.length > 0) {
   container.value = result.transliterations[0].transliteratedWords[0]; } } });
   translation_control.setLanguagePair('en',t_language);
   }
   }

</script>
   <script>
   $(document).ready(function() {
$("#accession_no").on('change',function(e){checkavailable()});
 $('#bill_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });

});
$(function() {
		$( "#bill_date" ).datepicker({
			yearRange: "c-3:c+3",
			changeMonth: true,
			changeYear: true,
			numberOfMonths: 1
		});

	});

function checkavailable()
{

var accession_no=document.getElementById('accession_no').value;

document.getElementById('available_details').innerHTML='';
if(accession_no)
{
document.getElementById('available_details').innerHTML='Checking...';
 $.ajax({
		type:"GET",
		url: "library_book_more?accession_no="+encodeURIComponent(accession_no)+"&flag=1",
		cache:false,
		success:function(rsponse)
			{
			  document.getElementById('available_details').innerHTML=rsponse;
			}
		});
}
}

var resource_type=document.getElementById('resource_type').value;
if(resource_type=='1')
{
   document.getElementById("ebook_div").style.display="block"; 
}


function callISSNLabel(sel){
    // console.log(sel.value);
    if(sel.value=='1')
    {
       document.getElementById("ebook_div").style.display="block"; 
    }
    else
    {
      document.getElementById("ebook_div").style.display="none";  
    }
  var resource_type= sel.options[sel.selectedIndex].text;
  var n = resource_type.indexOf("Journal");
  if( n !=-1)
  {
      document.getElementById("div_issn_month").style.display="block";
       document.getElementById("span_issn").style.display="block";
        document.getElementById("span_isbn").style.display="none";
      
  }
  else{
      document.getElementById("div_issn_month").style.display="none"; 
       document.getElementById("span_issn").style.display="none";
       document.getElementById("span_isbn").style.display="block";
  }
    
}
   </script>
   <script>
    $(function() {$('.multiple_check').change(function(){}).multipleSelect({ });});
</script>
  </body>
</html>
