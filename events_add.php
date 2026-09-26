<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
/*** F5 ****/
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
/*** F5 ****/

}//f5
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
		<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>
    <style>
    .shide{ display:none; }
    </style>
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
			   <!-- Popup message-->
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                     <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
<div class="row">
        <?PHP //////////////////////////////// Event Creation ////////////////////////////// ?>
        <div class="col-sm-12 student_container">
        <section class="panel">
        <header class="panel-heading">
       Event  </header>
        <div class="form">
        <div class="form-group ">
        <label for="event_title" class="control-label col-sm-2">
           Title    <span class="text-danger" >*</span>    </label>
        <div class="col-sm-5">
        <input name="event_title" type="text" class="form-control" id="event_title"  maxlength="155" />
        </div>
        </div>
        <div class="form-group ">
        <label for="from_date" class="control-label col-sm-2">
          From Date  <span class="text-danger" >*</span>
        </label>
        <div class="col-sm-2">
          <input name="from_date" type="text" class="form-control dtcalendar" id="from_date" value="<?PHP echo date('d-m-Y h:i') ?>"  />
        </div>
        <label for="to_date" class="control-label col-sm-1">
          To Date  <span class="text-danger" >*</span>
        </label>
        <div class="col-sm-2">
          <input name="to_date" type="text" class="form-control dtcalendar" id="to_date" value="<?PHP echo date('d-m-Y h:i',strtotime("+1 hour")) ?>" />
        </div>
        </div>
        <span class="q_view">
        <div class="form-group ">
        <label class="control-label col-sm-2">
         Website
        </label>
        <div class="col-sm-2">
        <label> <input type="checkbox" name="web_view" value="1" checked="checked" /> &nbsp; Yes &nbsp;
        </div>
        </div>


        <div class="form-group ">
        <label  class="control-label col-sm-2">
        Venue
        </label>
        <div class="col-sm-3">
        <label> <input type="checkbox" name="event_venue[]" value="intra" onclick="callBtnView()" /> &nbsp; Institution &nbsp; </label>
        <label> <input type="checkbox" name="event_venue[]" value="inter" onclick="callBtnView()" /> &nbsp; Other &nbsp; </label>
        </div>
        <div class="col-sm-3 shide" id="venue_span">
        <select name="venue_list[]" id="venue_list[]" type="text" class="form-control" ></select>
        </div>
        </div>


        <div class="form-group ">
        <label  class="control-label col-sm-2">
        Participant
        </label>
        <div class="col-sm-6">
        <label> <input type="checkbox" name="view_individual" id="view_individual" value="1"  /> &nbsp; Individual &nbsp; </label>
        <label> <input type="checkbox" name="view_whole" id="view_whole" value="1" /> &nbsp; Whole &nbsp; </label>
        <label> <input type="checkbox" name="view_class" id="view_class" value="1" /> &nbsp; Class &nbsp; </label>
        <label> <input type="checkbox" name="view_group" id="view_group" value="1" /> &nbsp; Groups &nbsp; </label>
        </div>
        <div class="col-sm-3">

        </div>
        </div>

        <div class="form-group ">
        <label  class="control-label col-sm-2">
        Need
        </label>
        <div class="col-sm-8">
    <label> <input type="checkbox" name="view_agenda" id="view_agenda" value="1" onclick="callBtnView()" /> &nbsp; Agenda &nbsp; </label>
    <label> <input type="checkbox" name="view_price" id="view_price" value="1" onclick="callBtnView()" /> &nbsp; Selection &nbsp; </label>
    <label> <input type="checkbox" name="view_status" id="view_status" value="1" onclick="callBtnView()" /> &nbsp; Status &nbsp; </label>
    <label> <input type="checkbox" name="view_heads" id="view_heads" value="1" onclick="callBtnView()" /> &nbsp; Heads &nbsp; </label>

        </div>
        </div>

    <div class="form-group shide" id="e_head">
    <label  class="control-label col-sm-2">
    Heads
    </label>
    <div class="col-sm-2">
    <label> <input type="checkbox" name="event_heads[]" value="staff"  /> &nbsp; Staff &nbsp; </label>
    <label> <input type="checkbox" name="event_heads[]" value="student"  /> &nbsp; Student &nbsp; </label>
    </div></div>

<div class="form-group ">
<label  class="control-label col-sm-2">

</label>
    <div class="col-sm-6">
      <button name="a_btn" id="a_btn" class="btn btn-sm btn-primary shide" type="button" onclick="callContainer('agenta_container')"> Agenta </button> &nbsp;

      <button name="p_btn" id="p_btn" class="btn btn-sm btn-primary shide" type="button" onclick="callContainer('prize_container')"> Selection </button> &nbsp;

      <button name="sp_btn" id="sp_btn" class="btn btn-sm btn-primary shide" type="button" onclick="callContainer('status_container')"> Status </button>
    </div>
    </div>



        <div class="form-group " >
                    <div class="col-sm-8">
                    <p class="text-danger" id="report_span"></p>
          <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="o_mySampleTable">
           <tr bgcolor="#CCCCCC">
           <td width="5%" >S.No.</td>
           <td width="30%" >Event Title</td>
           <td width="30%" >Head</td>
           <td width="35%">schedule</td>
           </tr>


        <tr>
        <td height="30" valign="middle" nowrap="nowrap" ><label>1</label></td>
        <td valign="middle" nowrap="nowrap"><input name="event_name[]" type="text" class="form-control" id="event_name[]" size="20" maxlength="155" /> </td>
        <td valign="middle" nowrap="nowrap"><input name="head_sid[]" id="head_sid[]" type="text" class="form-control" /></td>
        <td valign="middle" nowrap="nowrap"> <button name="s_btn" class="btn btn-sm btn-primary" type="button" onclick="callSchdeule(0)"> Schedule </button> </td>
        </tr>
         </table>
        </div>
        <div class="col-sm-8 text-right">
          <input name="button3" type="button" class="btn btn-sm btn-info"  onclick="o_addRow()"  value="+" />
     <input name="button3" type="button" class="btn btn-sm btn-info"  onclick="o_removeRow()"  value="-" />
        </div>
       </div>



       <div class="form-group " >
       <div class="col-sm-offset-2 col-sm-10 padding-tb15">
             <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Submit">Save</button>
             <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
       </div>
      </div>
  </span>

    <div class="form-group shide con_block" id="g_back">
    <div class="col-sm-offset-2 col-sm-6 text-right">
          <button class="btn  btn-primary" name="back" type="button" onclick="callContainer('back')" ><< Back</button>
    </div>
   </div>

      <div  id="schedule_append" >

         <div class="form-group shide con_block" id="schedule_tr_0">
          <div class="col-sm-8">
             <h3 > Schedule: <span id="sc_title_txt_0"></span> </h3>
        <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="sc_mySampleTable_0">
         <tr bgcolor="#CCCCCC">
         <td width="5%" >S.No.</td>
         <td width="15%" >Date</td>
         <td width="10%" >From Time</td>
         <td width="10%">To Time</td>
         <td width="15%">Venue</td>
         <td width="15%">Class</td>
         <td width="15%">Participants</td>
         <td width="15%">Notes</td>
         </tr>
      <tr>
      <td height="30" valign="middle" nowrap="nowrap" ><label>1</label></td>
      <td valign="middle" nowrap="nowrap"><input name="s_date_0[]" type="text" class="form-control calendar" id="s_date_0[]" maxlength="10" /> </td>
      <td valign="middle" nowrap="nowrap"><input name="s_ftime_0[]" id="s_ftime_0[]" type="text" class="form-control" /></td>
      <td valign="middle" nowrap="nowrap"><input name="s_ttime_0[]" id="s_ttime_0[]" type="text" class="form-control" /></td>
      <td valign="middle" nowrap="nowrap"><select name="s_venue_0[]" id="s_venue_0[]" type="text" class="form-control" ></select></td>
      <td valign="middle" nowrap="nowrap"><select name="s_class_0[]" id="s_class_0[]" type="text" class="form-control" ></select></td>
      <td valign="middle" nowrap="nowrap"><input name="s_persion_0[]" id="s_persion_0[]" type="text" class="form-control" /></td>
      <td valign="middle" nowrap="nowrap"><button name="sn_btn" class="btn btn-sm btn-primary" type="button" onclick="callNote(0,0)"> Note </button></td>
      </tr>
       </table>
      </div>
      <div class="col-sm-8 text-right">
        <input name="button3" type="button" class="btn btn-sm btn-info"  onclick="sc_addRow(0)"  value="+" />
      <input name="button3" type="button" class="btn btn-sm btn-info"  onclick="sc_removeRow(0)"  value="-" />
      </div>
    </div>
      </div>



      <div class="form-group shide con_block" id="agenta_container">
                  <div class="col-sm-8">
                  <h3 > Agenta </h3>
        <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="a_mySampleTable">
         <tr bgcolor="#CCCCCC">
         <td width="5%" >S.No.</td>
         <td width="15%" >Date</td>
         <td width="10%" >From Time</td>
         <td width="10%">To Time</td>
         <td width="15%">Institution/Other</td>
         <td width="15%">Person</td>
         <td width="15%">Description</td>
         </tr>
      <tr>
      <td height="30" valign="middle" nowrap="nowrap" ><label>1</label></td>
      <td valign="middle" nowrap="nowrap"><input name="a_date[]" type="text" class="form-control calendar" id="a_date[]" maxlength="10" /> </td>
      <td valign="middle" nowrap="nowrap"><input name="a_ftime[]" id="a_ftime[]" type="text" class="form-control" /></td>
      <td valign="middle" nowrap="nowrap"><input name="a_ttime[]" id="a_ttime[]" type="text" class="form-control" /></td>
      <td valign="middle" nowrap="nowrap">
      <label> <input type="radio" name="a_ptype_0" value="in" checked /> &nbsp; I &nbsp; </label>
      <label> <input type="radio" name="a_ptype_0" value="out"  /> &nbsp; O &nbsp; </label></td>
      <td valign="middle" nowrap="nowrap"><input name="a_persion[]" id="a_persion[]" type="text" class="form-control" /></td>
      <td valign="middle" nowrap="nowrap"><input name="a_description[]" id="a_description[]" type="text" class="form-control" /></td>
      </tr>
       </table>
      </div>
      <div class="col-sm-8 text-right">
        <input name="button3" type="button" class="btn btn-sm btn-info"  onclick="a_addRow()"  value="+" />
   <input name="button3" type="button" class="btn btn-sm btn-info"  onclick="a_removeRow()"  value="-" />
      </div>
     </div>



     <div class="form-group shide con_block"  id="prize_container">
                 <div class="col-sm-8">
                 <h3 > Selection </h3>
       <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="p_mySampleTable">
        <tr bgcolor="#CCCCCC">
        <td width="5%" >S.No.</td>
        <td width="30%" >Event</td>
        <td width="30%" >Participants</td>
        <td width="15%" >Selected</td>
        </tr>
     <tr>
     <td height="30" valign="middle" nowrap="nowrap" ><label>1</label></td>
     <td valign="middle" nowrap="nowrap"><input name="p_ename[]" id="p_ename[]" type="text" class="form-control" /></td>
     <td valign="middle" nowrap="nowrap"><input name="p_person[]" id="p_person[]" type="text" class="form-control" /></td>
     <td valign="middle" nowrap="nowrap"><button name="pst_btn" class="btn btn-sm btn-primary" type="button" onclick="callSelected(0)"> Selected </button></td>
     </tr>
      </table>
     </div>
     <div class="col-sm-8 text-right">
       <input name="button3" type="button" class="btn btn-sm btn-info"  onclick="p_addRow()"  value="+" />
  <input name="button3" type="button" class="btn btn-sm btn-info"  onclick="p_removeRow()"  value="-" />
     </div>
    </div>


    <div class="form-group shide con_block"  id="status_container" >
                <div class="col-sm-8">
                <h3 > Status </h3>
      <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="s_mySampleTable">
       <tr bgcolor="#CCCCCC">
       <td width="5%" >S.No.</td>
       <td width="30%" >Status</td>
       <td width="30%" >Description</td>
       <td width="15%" ></td>
       <td width="15%" ></td>
       </tr>
    <tr>
    <td height="30" valign="middle" nowrap="nowrap" ><label>1</label></td>
    <td valign="middle" nowrap="nowrap"><select name="s_status[]" id="s_status[]"  class="form-control"> <option value="">--Sel--</option><option value="Completed">Completed</option><option value="Postponed">Postponed</option><option value="Cancelled ">Cancelled </option> </select></td>
    <td valign="middle" nowrap="nowrap"><input name="s_description[]" id="s_description[]" type="text" class="form-control" /></td>
    <td valign="middle" nowrap="nowrap"> </td>
    <td valign="middle" nowrap="nowrap"> </td>
    </tr>
     </table>
    </div>
    <div class="col-sm-8 text-right">
      <input name="button3" type="button" class="btn btn-sm btn-info"  onclick="s_addRow()"  value="+" />
      <input name="button3" type="button" class="btn btn-sm btn-info"  onclick="s_removeRow()"  value="-" />
    </div>
   </div>


        </div>

        </section>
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



   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_time_picker'];?>
<script>
function callSchdeule(id)
{
  $(".con_block").css('display','none');
  $(".q_view").css('display','none');
  $("#schedule_tr_"+id).fadeIn();
  $("#g_back").fadeIn();
  var ename=document.getElementsByName('event_name[]');
  $("#sc_title_txt_"+id).html(ename[id].value);

}
function callContainer(c_type)
{
  $(".con_block").css('display','none');
  $(".q_view").fadeIn();
  if(c_type=='agenta_container')
  {
    $("#agenta_container").fadeIn();
    $("#g_back").css('display','block');
    $(".q_view").css('display','none');
  }
  else if(c_type=='prize_container')
  {
    $("#prize_container").fadeIn();
    $("#g_back").css('display','block');
    $(".q_view").css('display','none');
  }
  else if(c_type=='status_container')
  {
    $("#status_container").fadeIn();
    $("#g_back").css('display','block');
    $(".q_view").css('display','none');
  }

}

function callBtnView()
{
  $("#a_btn").css('display','none');
  $("#p_btn").css('display','none');
  $("#sp_btn").css('display','none');
  $("#e_head").css('display','none');
  $("#venue_span").css('display','none');
  if(document.getElementById('view_agenda').checked==true)
  $("#a_btn").css('display','inline');
  if(document.getElementById('view_price').checked==true)
  $("#p_btn").css('display','inline');
  if(document.getElementById('view_status').checked==true)
  $("#sp_btn").css('display','inline');
  if(document.getElementById('view_heads').checked==true)
  $("#e_head").css('display','block');
  var evenue=document.getElementsByName('event_venue[]')
  if(evenue[0].checked==true || evenue[1].checked==true)
  $("#venue_span").css('display','block');
}

//////////////////////////Overview Row Add//////////////////////////
function o_addRow()
{
  var tbl = document.getElementById('o_mySampleTable');
  var lastRow = tbl.rows.length;

  var iteration = lastRow;
  var row = tbl.insertRow(lastRow);
  row.style.verticalAlign ='top';

  var i=iteration-1;
  var cellTwo = row.insertCell(0);
  cellTwo.innerHTML = iteration;

  var cellTwo = row.insertCell(1);
  cellTwo.innerHTML= '<input name="event_name[]" type="text" class="form-control" id="event_name[]" size="20" maxlength="155" />';

  var cellTwo = row.insertCell(2);
  cellTwo.innerHTML= '<input name="head_sid[]" id="head_sid[]" type="text" class="form-control" />';

  var cellTwo = row.insertCell(3);
  cellTwo.innerHTML= '<button name="s_btn" class="btn btn-sm btn-primary" type="button" onclick="callSchdeule('+i+')"> Schedule </button>';
   addSchedule(i)
 }
 function addSchedule(i)
 {
  var schedule_str='<div class="form-group shide con_block" id="schedule_tr_'+i+'"> <div class="col-sm-8"> <h3 > Schedule: <span id="sc_title_txt_'+i+'"></span> </h3> <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="sc_mySampleTable_'+i+'"> <tr bgcolor="#CCCCCC"> <td width="5%" >S.No.</td> <td width="15%" >Date</td> <td width="10%" >From Time</td> <td width="10%">To Time</td> <td width="15%">Class</td><td width="15%">Venue</td> <td width="15%">Participants</td> <td width="15%">Notes</td> </tr> <tr> <td height="30" valign="middle" nowrap="nowrap" ><label>1</label></td> <td valign="middle" nowrap="nowrap"><input name="s_date_'+i+'[]" type="text" class="form-control calendar" id="s_date_'+i+'[]" maxlength="10" /> </td> <td valign="middle" nowrap="nowrap"><input name="s_ftime_'+i+'[]" id="s_ftime_'+i+'[]" type="text" class="form-control" /></td> <td valign="middle" nowrap="nowrap"><input name="s_ttime_'+i+'[]" id="s_ttime_'+i+'[]" type="text" class="form-control" /></td><td valign="middle" nowrap="nowrap"><select name="s_venue_'+i+'[]" id="s_venue_'+i+'[]" type="text" class="form-control" ></select></td> <td valign="middle" nowrap="nowrap"><select name="s_class_'+i+'[]" id="s_class_'+i+'[]" type="text" class="form-control" ></select></td> <td valign="middle" nowrap="nowrap"><input name="s_persion_'+i+'[]" id="s_persion_'+i+'[]" type="text" class="form-control" /></td> <td valign="middle" nowrap="nowrap"><button name="sn_btn" class="btn btn-sm btn-primary" type="button" onclick="callNote('+i+',0)"> Note </button></td> </tr> </table> </div> <div class="col-sm-8 text-right"> <input name="button3" type="button" class="btn btn-sm btn-info"  onclick="sc_addRow('+i+')"  value="+" /> <input name="button3" type="button" class="btn btn-sm btn-info"  onclick="sc_removeRow('+i+')"  value="-" /> </div> </div>';
  $("#schedule_append").append(schedule_str);
}
   /////////////////////Overview Remove Row////////////////////////////
      function o_removeRow()
     {

          // grab the element again!
          var tbl = document.getElementById('o_mySampleTable');
          // grab the length!
          var lastRow = tbl.rows.length;
          // delete the last row if there is more than one row!
		  	var r=confirm("Confirm to remove last row!");
			if (r==true)
			  {
          if (lastRow > 2){
            var i=lastRow-2;
            tbl.deleteRow(lastRow - 1); 
          $("#schedule_tr_"+i).remove(); }
			  }
     }// JavaScript Document

     //////////////////////////Schedule Row Add//////////////////////////
     function sc_addRow(id)
     {
       var tbl = document.getElementById('sc_mySampleTable_'+id);
       var lastRow = tbl.rows.length;

       var iteration = lastRow;
       var row = tbl.insertRow(lastRow);
       row.style.verticalAlign ='top';

       var i=iteration-1;
       var cellTwo = row.insertCell(0);
       cellTwo.innerHTML = iteration;

       var cellTwo = row.insertCell(1);
       cellTwo.innerHTML= '<input name="s_date_'+id+'[]" type="text" class="form-control calendar" id="s_date_'+id+'[]" maxlength="10" />';

       var cellTwo = row.insertCell(2);
       cellTwo.innerHTML= '<input name="s_ftime'+id+'[]" id="s_ftime'+id+'[]" type="text" class="form-control" />';

       var cellTwo = row.insertCell(3);
       cellTwo.innerHTML= '<input name="s_ttime'+id+'[]" id="s_ttime'+id+'[]" type="text" class="form-control" />';

       var cellTwo = row.insertCell(4);
       cellTwo.innerHTML= '<select name="s_venue_'+id+'[]" id="s_venue_'+id+'[]" type="text" class="form-control" ></select>';

       var cellTwo = row.insertCell(5);
       cellTwo.innerHTML= '<select name="s_class_'+id+'[]" id="s_class_'+id+'[]" type="text" class="form-control" ></select>';

       var cellTwo = row.insertCell(6);
       cellTwo.innerHTML= '<input name="s_persion_'+id+'[]" id="s_persion_'+id+'[]" type="text" class="form-control" />';

       var cellTwo = row.insertCell(7);
       cellTwo.innerHTML= '<button name="sn_btn" class="btn btn-sm btn-primary" type="button" onclick="callNote('+id+','+i+')"> Note </button>';

      }
      /////////////////////Schedule Remove Row////////////////////////////
           function sc_removeRow(i)
          {

               // grab the element again!
               var tbl = document.getElementById('sc_mySampleTable_'+i);
               // grab the length!
               var lastRow = tbl.rows.length;
               // delete the last row if there is more than one row!
            var r=confirm("Confirm to remove last row!");
          if (r==true)
            {
               if (lastRow > 2) tbl.deleteRow(lastRow - 1);
            }
          }// JavaScript Document



     //////////////////////////Agenta Row Add//////////////////////////
     function a_addRow()
     {
       var tbl = document.getElementById('a_mySampleTable');
       var lastRow = tbl.rows.length;

       var iteration = lastRow;
       var row = tbl.insertRow(lastRow);
       row.style.verticalAlign ='top';

       var i=iteration-1;
       var cellTwo = row.insertCell(0);
       cellTwo.innerHTML = iteration;

       var cellTwo = row.insertCell(1);
       cellTwo.innerHTML= '<input name="a_date[]" type="text" class="form-control calendar" id="a_date[]" maxlength="10" />';

       var cellTwo = row.insertCell(2);
       cellTwo.innerHTML= '<input name="a_ftime[]" id="a_ftime[]" type="text" class="form-control" />';

       var cellTwo = row.insertCell(3);
       cellTwo.innerHTML= '<input name="a_ttime[]" id="a_ttime[]" type="text" class="form-control" />';

       var cellTwo = row.insertCell(4);
       cellTwo.innerHTML= '<label> <input type="radio" name="a_ptype_'+i+'" value="in" checked /> &nbsp; I &nbsp; </label> <label> <input type="radio" name="a_ptype_'+i+'" value="out"  /> &nbsp; O &nbsp; </label>';

       var cellTwo = row.insertCell(5);
       cellTwo.innerHTML= '<input name="a_persion[]" id="a_persion[]" type="text" class="form-control" />';

       var cellTwo = row.insertCell(6);
       cellTwo.innerHTML= '<input name="a_description[]" id="a_description[]" type="text" class="form-control" />';

      }
      /////////////////////Agenta Remove Row////////////////////////////
           function a_removeRow()
          {

               // grab the element again!
               var tbl = document.getElementById('a_mySampleTable');
               // grab the length!
               var lastRow = tbl.rows.length;
               // delete the last row if there is more than one row!
     		  	var r=confirm("Confirm to remove last row!");
     			if (r==true)
     			  {
               if (lastRow > 2) tbl.deleteRow(lastRow - 1);
     			  }
          }// JavaScript Document


          //////////////////////////Prize Row Add//////////////////////////
          function p_addRow()
          {
            var tbl = document.getElementById('p_mySampleTable');
            var lastRow = tbl.rows.length;

            var iteration = lastRow;
            var row = tbl.insertRow(lastRow);
            row.style.verticalAlign ='top';

            var i=iteration-1;
            var cellTwo = row.insertCell(0);
            cellTwo.innerHTML = iteration;

            var cellTwo = row.insertCell(1);
            cellTwo.innerHTML= '<input name="p_ename[]" type="text" class="form-control" id="p_ename[]" size="20" maxlength="155" />';

            var cellTwo = row.insertCell(2);
            cellTwo.innerHTML= '<input name="p_person[]" id="p_person[]" type="text" class="form-control" />';

            var cellTwo = row.insertCell(3);
            cellTwo.innerHTML= '<button name="pst_btn" class="btn btn-sm btn-primary" type="button" onclick="callSelected('+i+')"> Selected </button>';


           }
           /////////////////////Prize Remove Row////////////////////////////
                function p_removeRow()
               {

                    // grab the element again!
                    var tbl = document.getElementById('p_mySampleTable');
                    // grab the length!
                    var lastRow = tbl.rows.length;
                    // delete the last row if there is more than one row!
          		  	var r=confirm("Confirm to remove last row!");
          			if (r==true)
          			  {
                    if (lastRow > 2) tbl.deleteRow(lastRow - 1);
          			  }
               }// JavaScript Document



           //////////////////////////Prize Row Add//////////////////////////
             function s_addRow()
             {
               var tbl = document.getElementById('s_mySampleTable');
               var lastRow = tbl.rows.length;

               var iteration = lastRow;
               var row = tbl.insertRow(lastRow);
               row.style.verticalAlign ='top';

               var i=iteration-1;
               var cellTwo = row.insertCell(0);
               cellTwo.innerHTML = iteration;

               var cellTwo = row.insertCell(1);
               cellTwo.innerHTML= '<select name="s_status[]" id="s_status[]"  class="form-control"> <option value="">--Sel--</option><option value="Completed">Completed</option><option value="Postponed">Postponed</option><option value="Cancelled ">Cancelled </option> </select>';

               var cellTwo = row.insertCell(2);
               cellTwo.innerHTML= '<input name="s_description[]" id="s_description[]" type="text" class="form-control" />';

               var cellTwo = row.insertCell(3);

               var cellTwo = row.insertCell(4);


              }
              /////////////////////Prize Remove Row////////////////////////////
                   function s_removeRow()
                  {

                       // grab the element again!
                       var tbl = document.getElementById('s_mySampleTable');
                       // grab the length!
                       var lastRow = tbl.rows.length;
                       // delete the last row if there is more than one row!
             		  	var r=confirm("Confirm to remove last row!");
             			if (r==true)
             			  {
                       if (lastRow > 2) tbl.deleteRow(lastRow - 1);
             			  }
                  }// JavaScript Document


$(function () {
    $('#from_date').datetimepicker({
  	format: "DD-MM-YYYY HH:mm",sideBySide: true});
    $('#to_date').datetimepicker({
  	format: "DD-MM-YYYY HH:mm", useCurrent: false,sideBySide: true
    });
    $("#from_date").on("dp.change", function (e) {
        $('#to_date').data("DateTimePicker").minDate(e.date);
    });
    $("#to_date").on("dp.change", function (e) {
        $('#from_date').data("DateTimePicker").maxDate(e.date);
    });
});
</script>
  </body>
</html>
