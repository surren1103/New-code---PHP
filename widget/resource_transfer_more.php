<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('config.php');
if($_SERVER['REQUEST_METHOD']=='GET')
{
$flag=$_GET['flag'];
if($flag==1)
{
$book_id=$_GET['book_id'];
$sql_book="Select * from book_tb where accession_no='$book_id' AND del=1";
$result_book=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_book);
if(mysqli_num_rows($result_book)==1)
{
$rows_book=mysqli_fetch_array($result_book);
$resource_type=$rows_book['resource_type'];
$resource_name=$rows_book['resource_name'];
$author_name=$rows_book['author_name'];
$accession_no=$rows_book['accession_no'];

$resource_name=stripslashes($resource_name);
$author_name=stripslashes($author_name);
$sql_section='SELECT category_name FROM  book_category_tb WHERE id="'.$resource_type.'"';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
$row_section=mysqli_fetch_array($result_section);
$book_genre=$row_section['category_name'];
$resource_type=stripslashes($book_genre);

$sql_lib="SELECT register_no FROM  library_transaction_tb WHERE book_id='$accession_no' AND (check_in_date='0000-00-00' OR check_in_date='') AND del=1";
$result_lib=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_lib);
$number_of_books=mysqli_num_rows($result_lib);
if($number_of_books==0)
{
$sql_lib="SELECT * FROM  book_transfer WHERE accession_no='$accession_no' AND (receive_date='0000-00-00' OR receive_date='') AND del=1";
$result_lib=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_lib);
$number_of_books=mysqli_num_rows($result_lib);
if($number_of_books>0)
{
$row_lib=mysqli_fetch_array($result_lib);
$t_id=$row_lib['id'];
$transfer_to=$row_lib['transfer_to'];
$transfer_date =$row_lib['transfer_date'];

$sql_section='SELECT * FROM  book_category_tb WHERE id="'.$transfer_to.'" ';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
$row_section=mysqli_fetch_array($result_section);
$transfer_to=$row_section['category_name'];
$transfer_to=stripslashes($transfer_to);
$transfer_date=date('d-m-Y',strtotime($transfer_date));


 $book_sub_details="
 <div class='form-group '>
 <label class='control-label col-sm-2'>Transfer to</label>
 <div class='col-sm-8'>".$transfer_to."</div>
 </div>
 <div class='form-group '>
 <label class='control-label col-sm-2'>Transfer on</label>
 <div class='col-sm-8'>".$transfer_date."</div>
 </div>
 <div class='form-group '>
 <label class='control-label col-sm-2'>Received on<span class='text-danger'>*</span></label>
 <div class='col-sm-8'><input name='receive_date' type='text' class='form-control calendar' id='receive_date' size='10' maxlength='10' value='".date('d-m-Y')."' required /></div>
 </div>

 <div class='form-group '>
 <div class='col-sm-6 col-sm-offset-1'>
	  <input type='hidden' name='tid' value='".$t_id."' />
	   <input type='submit' name='Submit' value='Return' class='btn btn-lg btn-danger' onclick='b_trans.value=1' /></div>
     </div>
	";

}
else
{
$transfer_to='<select name="transfer_to" id="transfer_to" class="form-control" required><option value="">- Sel -</option>';
$sql_section='SELECT * FROM  book_category_tb WHERE category="Transfer"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
		$s_id=$row_section['id'];
		$category_name=$row_section['category_name'];
		$transfer_to.="<option value='$s_id'>$category_name</option>";
}
$transfer_to.="</select>";

 $book_sub_details="
 <div class='form-group '>
 <label class='control-label col-sm-2'>Transfer to</label>
 <div class='col-sm-3'>".$transfer_to."</div>
 </div>
 <div class='form-group '>
 <label class='control-label col-sm-2'>Transfer on<span class='text-danger'>*</span></label>
 <div class='col-sm-8'><input name='tansfer_date' type='text' class='form-control calendar' id='tansfer_date' size='10' maxlength='10' value='".date('d-m-Y')."' required /></div>
 </div>
 <div class='form-group '>
  <div class='col-sm-6 col-sm-offset-1'>
     <input type='submit' name='Submit' value='Transfer' class='btn btn-lg btn-danger' onclick='b_trans.value=1' /></div>
      </div>
	";

}
}
else
{
$rows_clid=mysqli_fetch_array($result_lib);
$resource_id=$rows_clid[0];
$book_sub_details.="<div class='form-group '>
 <div class='col-sm-6 text-danger'>Resource not available. Issued to  $resource_id </div>
     </div>";
}

}
else
{
$book_sub_details.="<div class='form-group '>
 <div class='col-sm-6 text-danger'>Invalid Resource ID...</div>
     </div>";
}
 $book_details="

 <div class='form-group '>
 <label class='control-label col-sm-2'>Title</label>
 <div class='col-sm-8'>".$resource_name."</div>
 </div>

 <div class='form-group '>
 <label class='control-label col-sm-2'>Resource</label>
 <div class='col-sm-8'>".$resource_type."</div>
 </div>

 <div class='form-group '>
 <label class='control-label col-sm-2'>Resource</label>
 <div class='col-sm-8'>".$author_name." ".$author_name_2."</div>
 </div>
 ".$book_sub_details."
	  <input type='hidden' name='accession_no' value='".$accession_no."' />";




echo $book_details;
}



}
?>
