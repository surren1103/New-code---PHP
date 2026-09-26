function callSearchOption()
{
	var sopt=document.getElementsByName('search_by');
	if(sopt[2].checked==true){
		document.getElementById('rollno_search').style.display='none';
		document.getElementById('category_search').style.display='block';
	}
	else{
		document.getElementById('rollno_search').style.display='block';
		document.getElementById('category_search').style.display='none';
	}
}
function call_att_type(atttype)
{
if(atttype=='fixed')
document.getElementById('attendance_span').innerHTML=document.getElementById('att_type_fixed').value;
else
document.getElementById('attendance_span').innerHTML=document.getElementById('att_type_academic').value
}
function call_subtaskdetails(i)
{  
var tname=document.getElementById('event_title_'+i).value; 
var tdetails=document.getElementById('event_decription_'+i).value;  
document.getElementById('subtask_description_id').value=i;
document.getElementById('subtask_title_id').innerHTML="#"+(i+1)+":"+tname;
tinyMCE.get('elm2').setContent(tdetails);
}
///////////////////Subtask details update/////////////////////////
function call_subtask_update()
{
var ti=document.getElementById('subtask_description_id').value;
var term = tinyMCE.get('elm2').getContent();  
document.getElementById('event_decription_'+ti).value=term;  
$('#myModal2').modal('hide');
tinyMCE.get('elm2').setContent('');
document.getElementById('subtask_description_id').value='';

}
function edu_subject_addRow()
{
	var tbl = document.getElementById('edu_mySampleTable');
	var lastRow = tbl.rows.length;
	var row = tbl.insertRow(lastRow);
	var iteration = ((lastRow-1)/2)+1;
	row.style.verticalAlign ='top';
	row.style.height ='30px';

	var event_id=document.getElementById('f_event_dt').value+""+((iteration.toString().length==1)? "0"+iteration : iteration);
    var revent_dt=document.getElementById("revent_dt").value;

	var i=iteration-1;
	var cellTwo = row.insertCell(0);
	cellTwo.rowSpan="2";
	cellTwo.innerHTML = iteration;
	
	var cellTwo = row.insertCell(1); 
	cellTwo.innerHTML='<select name="event_type[]" id="event_type_'+i+'"   class="form-control" ><option value="">--Type--</option>'+document.getElementById('event_type_list').value+'</select>';

	var cellTwo = row.insertCell(2);
	cellTwo.innerHTML='<select name="dept_type_'+i+'[]" id="dept_type_'+i+'" onchange="getStaffList('+i+')" multiple class="multiple_check form-control" >'+document.getElementById('dept_type_list').value+'</select>';

	var cellTwo = row.insertCell(3);
	cellTwo.innerHTML='<select name="event_category[]" id="event_category_'+i+'"   class="form-control"  style="display:none;" ><option value="">--Category--</option>'+document.getElementById('event_cate_list').value+'</select><input type="hidden" name="event_id[]" id="event_id_'+i+'" value="'+event_id+'" /><input name="event_title[]" id="event_title_'+i+'" class="form-control" type="text" autocomplete="off" />';
 

	var cellTwo = row.insertCell(4);
	cellTwo.innerHTML='<input name="from_date[]" id="from_date_'+i+'" class="form-control dtcalendar" type="text" maxlength="16" placeholder="dd-mm-yyyy HH:MM" autocomplete="off" value="'+revent_dt.replace(' 00:00', ' 09:00')+'"/>';

	var cellTwo = row.insertCell(5);
	cellTwo.innerHTML='<input name="to_date[]" id="to_date_'+i+'" class="form-control dtcalendar" type="text" maxlength="16" placeholder="dd-mm-yyyy HH:MM" autocomplete="off" value="'+revent_dt.replace(' 00:00', ' 17:00')+'"/>';

	var cellTwo = row.insertCell(6);
	cellTwo.rowSpan="2"; 

  $('#dept_type_'+i).multipleSelect({ });
	setDatepicker("#from_date_"+i,"#to_date_"+i);
	

	var row = tbl.insertRow(lastRow+1);
	row.style.verticalAlign ='top';
	row.style.height ='30px'
	var cellTwo = row.insertCell(0);
	cellTwo.colSpan="5";
	cellTwo.className="no-padding"; 
	cellTwo.innerHTML='<table cellpadding="3" cellspacing="0"  class="no-margin table table-bordered">'+
	'<tr>'+
	'<td><a data-toggle="modal" href="#myModal2"  style="color:#0000CC; text-decoration:underline;" onclick="call_subtaskdetails('+i+')">Description</a><textarea name="event_decription[]" id="event_decription_'+i+'" style="display:none;"></textarea></td>'+
	'<td><label><input type="checkbox" name="e_icampus['+i+']" value="1"> In </label></td>'+
	'<td><select name="e_ilocation[]" id="e_ilocation_'+i+'"   class="form-control" ><option value="">--Location--</option> '+document.getElementById('event_location_list').value+'</select></td>'+
	'<td><label><input type="checkbox" name="e_ocampus['+i+']" value="1"> Out </label></td>'+
	'<td><input name="e_olocation[]" id="e_olocation_'+i+'" type="text"  class="form-control" /></td>'+
	'<td><label><input type="checkbox" name="e_task['+i+']" value="1"> Create Task </label></td>'+
	'<td id="towner_con_'+i+'"><select name="e_towner[]" id="e_towner_'+i+'"   style="width:180px;" class="form-control" ><option value="">--Task Owner--</option> </select></td>'+
	'</tr>'+
	'</table>';



}
/////////////////////Remove Row////////////////////////////
function edu_subject_removeRow()
{
  var tbl = document.getElementById('edu_mySampleTable');
  var lastRow = tbl.rows.length;
  if (lastRow > 1)
  {
	var r=confirm("Confirm to remove last row!");
	if (r==true)
	tbl.deleteRow(lastRow - 1);
 }
}
function a_subject_addRow()
{
	var tbl = document.getElementById('a_mySampleTable');
	var lastRow = tbl.rows.length;
	var iteration = lastRow;
	var row = tbl.insertRow(lastRow);
	row.style.verticalAlign ='top';
	row.style.height ='30px';


	var i=iteration-1;
	var cellTwo = row.insertCell(0);
	cellTwo.innerHTML = iteration;

	var cellTwo = row.insertCell(1);
	cellTwo.innerHTML='<select name="e_course_name[]" id="e_course_name[]" class="form-control edu_select"><option value="">--Sel--</option>'+document.getElementById('e_hd_course').value+'</select>';

	var cellTwo = row.insertCell(2);
	cellTwo.innerHTML='<select name="e_degree_name[]" id="e_degree_name[]" class="form-control edu_select" onchange="call_allied_subject('+i+')"><option value="">--Sel--</option>'+document.getElementById('e_hd_degree').value+'</select>';

	var cellTwo = row.insertCell(3);
	cellTwo.innerHTML='<select name="e_major_name[]" id="e_major_name[]" class="form-control edu_select" onchange="call_allied_subject('+i+')"><option value="">--Sel--</option>'+document.getElementById('e_hd_major').value+'</select>';

	var cellTwo = row.insertCell(4);
	cellTwo.innerHTML='<span id="e_allied_span_'+i+'" style="display:none;"><select name="e_allied_name_'+i+'[]" id="e_allied_name_'+i+'" class="multiple_check form-control"  multiple="multiple"></select></span>';


	var cellTwo = row.insertCell(5);
	cellTwo.innerHTML='<select name="e_course_type[]" id="e_course_type[]" class="form-control" ><option value="">--Sel--</option>'+document.getElementById('e_hd_course_type').value+'</select>';

	var cellTwo = row.insertCell(6);
	cellTwo.innerHTML='<input name="e_yop[]" id="e_yop[]" class="form-control" type="text"  maxlength="9"  />';

	var cellTwo = row.insertCell(7);
	cellTwo.innerHTML='<input name="e_precentage[]" id="e_precentage[]" class="form-control" type="text" size="3" maxlength="5" />';

	var cellTwo = row.insertCell(8);
	cellTwo.innerHTML='<input name="e_institution[]" id="e_institution[]" class="form-control edu_text" type="text"  maxlength="255" />';

	var cellTwo = row.insertCell(9);
	cellTwo.innerHTML='<select name="e_university[]" id="e_university[]" class="form-control edu_select"><option value="">--Sel--</option>'+document.getElementById('e_hd_university').value+'</select>';

	var cellTwo = row.insertCell(10);
	cellTwo.innerHTML='<input name="e_attempt[]" id="e_attempt[]" class="form-control" type="text"  maxlength="3" value="1" />';



}
/*
function a_subject_addRow()
{
	var tbl = document.getElementById('a_mySampleTable');
	var lastRow = tbl.rows.length;
	var row = tbl.insertRow(lastRow);
	var iteration = (lastRow-1/2)+1;
	row.style.verticalAlign ='top';
	row.style.height ='30px';


	var i=iteration-1;
	var cellTwo = row.insertCell(0);
	cellTwo.rowSpan="2";
	cellTwo.innerHTML = iteration;

	var cellTwo = row.insertCell(1);
	cellTwo.innerHTML='<select name="e_course_name[]" id="e_course_name[]" class="form-control edu_select"><option value="">--Sel--</option>'+document.getElementById('e_hd_course').value+'</select>';

	var cellTwo = row.insertCell(2);
	cellTwo.innerHTML='<select name="e_degree_name[]" id="e_degree_name[]" class="form-control edu_select" onchange="call_allied_subject('+i+')"><option value="">--Sel--</option>'+document.getElementById('e_hd_degree').value+'</select>';

	var cellTwo = row.insertCell(3);
	cellTwo.innerHTML='<select name="e_major_name[]" id="e_major_name[]" class="form-control edu_select" onchange="call_allied_subject('+i+')"><option value="">--Sel--</option>'+document.getElementById('e_hd_major').value+'</select>';

	var cellTwo = row.insertCell(4);
	cellTwo.innerHTML='<select name="e_course_type[]" id="e_course_type[]" class="form-control" ><option value="">--Sel--</option>'+document.getElementById('e_hd_course_type').value+'</select>';

	var cellTwo = row.insertCell(5);
	cellTwo.innerHTML='<input name="e_yop[]" id="e_yop[]" class="form-control" type="text"  maxlength="9"  />';

	var cellTwo = row.insertCell(6);
	cellTwo.innerHTML='<input name="e_precentage[]" id="e_precentage[]" class="form-control" type="text" size="3" maxlength="5" />';

	var cellTwo = row.insertCell(7);
	cellTwo.innerHTML='<input name="e_institution[]" id="e_institution[]" class="form-control" type="text"  maxlength="255" />';

	
	var cellTwo = row.insertCell(8);
	cellTwo.innerHTML='<input name="e_attempt[]" id="e_attempt[]" class="form-control" type="text"  maxlength="3" value="1" /></tr>';
	
	/*	var cellTwo = row.insertCell(9);
	cellTwo.rowSpan="2";

var cellTwo = row.insertCell(9);
	cellTwo.innerHTML='<select name="e_university[]" id="e_university[]" class="form-control"><option value="">--Sel--</option>'+document.getElementById('e_hd_university').value+'</select>';

var cellTwo = row.insertCell(10);
	cellTwo.innerHTML='<input name="e_reg_no[]" id="e_reg_no[]" class="form-control" type="text" size="3" maxlength="5" />';
	
	var cellTwo = row.insertCell(11);
	cellTwo.innerHTML='<input name="e_regi_date[]" id="e_regi_date_'+i+'" class="form-control calendar" type="text"  maxlength="10" onclick="displayCalendar(document.getElementById(\'e_regi_date_'+i+'\'),\'dd-mm-yyyy\',this);" placeholder="dd-mm-yyyy" />';
	
	var cellTwo = row.insertCell(12);
	cellTwo.innerHTML='<select name="e_reg_council[]" id="e_reg_council[]"><option value="">--Dental Council--</option> '+document.getElementById('temp_council_str').value+'</select>';


	
	var row = tbl.insertRow(lastRow+1);
	row.style.verticalAlign ='top';
	row.style.height ='30px'
	var cellTwo = row.insertCell(0);
	cellTwo.colSpan="7";
	cellTwo.className="no-padding"; 
	cellTwo.innerHTML='<tr><td><table cellpadding="3" cellspacing="0"  class="no-margin table table-bordered">'+
	'<tr>'+
	'<td><label>University:<select name="e_university[]" id="e_university[]" class="form-control" ><option value="">--University Name--</option> '+document.getElementById('e_hd_university').value+'</select></label></td>'+
  	       '<td><label> Reg.No.:<input type="e_reg_no[]" name="e_reg_no[]" value=""></label></td>'+
	   	   '<td><label> Reg.Date:<input name="e_regi_date[]" id="e_regi_date_'+i+'" class="form-control calendar " type="text"  maxlength="10" onclick="displayCalendar(document.getElementById(\'e_regi_date_'+i+'\'),\'dd-mm-yyyy\',this)" placeholder="dd-mm-yyyy" /></label></td>'+
	 '<td><select name="e_reg_council[]" id="e_reg_council[]" class="form-control"><option value="">--Dental Council--</option> '+document.getElementById('e_hd_council').value+'</select></td>'+  	   
    '</tr>'+
	'</table></td></tr>';
	
		
}*/
function callDatepicker()
{
  var from_date=document.getElementsByName('e_regi_date[]');
  for(var i=0;i<from_date.length;i++)
  setDatepicker("#e_regi_date_"+i);
}

function call_allied_subject(i)
{
var e_degree_name=document.getElementsByName('e_degree_name[]');
var e_major_name=document.getElementsByName('e_major_name[]');
var span_id='e_allied_span_'+i;
document.getElementById(span_id).innerHTML='<select name="e_allied_name_'+i+'[]" id="e_allied_name_'+i+'"  class="multiple_check form-control"  multiple="multiple"></select>';
document.getElementById(span_id).style.display="none";
if(e_degree_name[i].value!='' && e_major_name[i].value!='')
{
$.ajax({
		type:"GET",
		url:  "staff_profile_add_more.php?degree_name="+e_degree_name[i].value+"&major_name="+e_major_name[i].value+"&flag=1",
		cache:false,
		success:function(rsponse)
			{
			    if(rsponse)
				{
			    document.getElementById(span_id).innerHTML='<select name="e_allied_name_'+i+'[]" id="e_allied_name_'+i+'" class="multiple_check form-control"  multiple="multiple">'+rsponse+'</select>';
				document.getElementById(span_id).style.display="block";
				$('#e_allied_name_'+i).change(function(){}).multipleSelect({ });
				}
			}
		});

}
}
///////////////Award////////////////////
function ex_award_addRow()
{
var tbl = document.getElementById('award_mySampleTable');
	var lastRow = tbl.rows.length;
	var iteration = lastRow;
	var row = tbl.insertRow(lastRow);
	row.style.verticalAlign ='top';
	row.style.height ='30px';

	var i=iteration-1;
	var cellTwo = row.insertCell(0);
	cellTwo.innerHTML = iteration;

	var cellTwo = row.insertCell(1);
	cellTwo.innerHTML='<input name="aw_year[]" id="aw_year[]" class="form-control" type="text"  maxlength="4" />';

	var cellTwo = row.insertCell(2);
	cellTwo.innerHTML='<input name="aw_title[]" id="aw_title[]" class="form-control" type="text"  maxlength="255" />';

	var cellTwo = row.insertCell(3);
	cellTwo.innerHTML='<input name="aw_notes[]" id="aw_notes[]" class="form-control" type="text"  maxlength="255" />';

}
function call_quarters_status()
{
  if(document.getElementById('communication_address').checked==true)
    document.getElementById('quar').style.display='block';
  else
    document.getElementById('quar').style.display='none';
}
function call_spouse_status()
{
  if(document.getElementById('marital_status').checked==true)
    document.getElementById('marsta').style.display='block';
  else
    document.getElementById('marsta').style.display='none';
}
function call_name_title()
{
var gender = document.getElementById('staff_gender').checked;
var marital_status = document.getElementById('marital_status').checked;
if(gender==true && marital_status==false )
document.getElementById('father_name_label').innerHTML='Spouse\'s Name';
else
document.getElementById('father_name_label').innerHTML='Father\'s Name';
}
function ex_subject_addRow()
{
	var tbl = document.getElementById('ex_mySampleTable');
	var lastRow = tbl.rows.length;
	var iteration = lastRow;
	var row = tbl.insertRow(lastRow);
	row.style.verticalAlign ='top';
	row.style.height ='30px';

	var i=iteration-1;
	var cellTwo = row.insertCell(0);
	cellTwo.innerHTML = iteration;
/*
	var cellTwo = row.insertCell(1);
	cellTwo.innerHTML='<select name="ex_institution_type[]" id="ex_institution_type[]" class="form-control"><option value="">--Sel--</option>'+document.getElementById('e_hd_institution_type').value+'</select>'; */

	var cellTwo = row.insertCell(1);
	cellTwo.innerHTML='<input name="ex_institution[]" id="ex_institution[]" class="form-control" type="text"  maxlength="255" />';

	var cellTwo = row.insertCell(2);
	cellTwo.innerHTML='<input name="ex_location[]" id="ex_location[]" class="form-control" type="text" maxlength="255" />';
/*
	var cellTwo = row.insertCell(4);
	cellTwo.innerHTML='<select name="ex_type[]" id="ex_type[]" class="form-control" >'+document.getElementById('e_hd_experience_type').value+'</select>';
*/
	var cellTwo = row.insertCell(3);
	cellTwo.innerHTML='<input name="ex_from_month[]" id="ex_from_month_'+i+'" class="form-control calendar" type="text"  maxlength="10" onclick="displayCalendar(document.getElementById(\'ex_from_month_'+i+'\'),\'dd-mm-yyyy\',this);" placeholder="dd-mm-yyyy" />';

	var cellTwo = row.insertCell(4);
	cellTwo.innerHTML='<input name="ex_to_month[]" id="ex_to_month_'+i+'" class="form-control calendar" type="text" maxlength="10" onclick="displayCalendar(document.getElementById(\'ex_to_month_'+i+'\'),\'dd-mm-yyyy\',this);" placeholder="dd-mm-yyyy" />';

   	var cellTwo = row.insertCell(5);
	cellTwo.innerHTML='<input name="ex_description[]" id="ex_description[]" class="form-control" type="text"  maxlength="255" />';
	
	var cellTwo = row.insertCell(6);
	cellTwo.innerHTML='';
	
	var cellTwo = row.insertCell(7);
	cellTwo.innerHTML='';
}

/////////////////////Remove Row////////////////////////////
function a_subject_removeRow()
{
  var tbl = document.getElementById('a_mySampleTable');
  var lastRow = tbl.rows.length;
  if (lastRow > 3)
  {
	var r=confirm("Confirm to remove last row!");
	if (r==true)
	tbl.deleteRow(lastRow - 2);
 }
}
/////////////////////Remove Row////////////////////////////
function ex_subject_removeRow()
{
  var tbl = document.getElementById('ex_mySampleTable');
  var lastRow = tbl.rows.length;
  if (lastRow > 2)
  {
	var r=confirm("Confirm to remove last row!");
	if (r==true)
	tbl.deleteRow(lastRow - 1);
 }
}
/////////////////////Remove Row////////////////////////////
function ex_award_removeRow()
{
  var tbl = document.getElementById('award_mySampleTable');
  var lastRow = tbl.rows.length;
  if (lastRow > 2)
  {
	var r=confirm("Confirm to remove last row!");
	if (r==true)
	tbl.deleteRow(lastRow - 1);
 }
}


function call_designation()
{
var d_name=document.getElementById('subject_specialization').value;
document.getElementById('designation_span').innerHTML='<select name="designation" id="designation"  class="form-control"   ><option value="">--Select--</option></select>';
	$.ajax({
			type:"GET",
			url:  "staff_profile_add_more.php?id="+d_name+"&flag=2",
			cache:false,
			success:function(rsponse)
				{
				    if(rsponse)
				    document.getElementById('designation_span').innerHTML=rsponse;
				}
			});
}
function callDatepicker()
{
  var from_date=document.getElementsByName('ex_from_month[]');
  for(var i=0;i<from_date.length;i++)
  setDatepicker("#ex_from_month_"+i,"#ex_to_month_"+i);
}

function setDatepicker(frange,trange)
{

$( frange ).datepicker( "remove" );
$( trange ).datepicker( "remove" );

var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
endDate: "'"+trval+"'" });
}
else{
  $(frange ).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0  });
}
if(frval)
{
$(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
startDate: "'"+frval+"'"  });
}
else {
  $( trange ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0   });
}


$(frange+", "+trange).change(function(){
var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$( frange ).datepicker( "remove" );
$(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
endDate: "'"+trval+"'" });
}
if(frval)
{
$( trange ).datepicker( "remove" );
$(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
startDate: "'"+frval+"'"  });
}
});
}
/***************Staff Id Avalibilty*************/
function checkavailable()
{

var staff_id=document.getElementById('staff_id').value;

document.getElementById('available_details').innerHTML='';
if(staff_id)
{
document.getElementById('available_details').innerHTML='Checking...';
 $.ajax({
		type:"GET",
		url: "staff_profile_add_more.php?staff_id="+encodeURIComponent(staff_id)+"&flag=3",
		cache:false,
		success:function(rsponse)
			{

			  document.getElementById('available_details').innerHTML=rsponse;
			}
		});
}
}

function resetCalendar()
{
		$("#staff_id").on('change',function(e){checkavailable()});
		$('#d_o_b').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
		$('#joined_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
		$('#e_regi_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
		$('#quarters_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
		$('#appoi_order_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
		$('#releaving_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
		callDatepicker();
		$(function() {$('.multiple_check').change(function(){}).multipleSelect({ });});
}

function callstaffDetails()
{
  var sopt=document.getElementsByName('search_by');
  $('#sResult_pane').html('');
  $('#form_details_pane').html('');
  var flag=0,
  search_str=$("#search_input").val();
  if(sopt[0].checked==true)
  	flag=1;
  else if(sopt[1].checked==true)
    flag=2;
  else if(sopt[2].checked==true)
	{
		flag=3;
		search_str=$("#search_category").val();
	}
  if(flag>0 && search_str!='')
  {
   $('#sResult_pane').html('<img src="img/loading.gif" width="20" /> Loading...');
  $.ajax({
  type:"GET",
  url:"staff_profile_edit_more.php?search_str="+search_str+"&flag="+flag,
  cache:false,
  success:function(rsponse)
    {
      rsponse_array=rsponse.split("^^^^^")
      $('#sResult_pane').html(rsponse_array[0]);
      $('#form_details_pane').html(rsponse_array[1]);
      resetCalendar();
    }
  });
  }
}
function getStaff(sid)
{
  $(".btn_result").css("color","#000");
  if(sid!='')
  {
   $("#st_"+sid).css("color","#7AB12C");
   $('#form_details_pane').html('<img src="img/loading.gif" width="20" /> Loading...');
  $.ajax({
  type:"GET",
  url:"staff_profile_edit_more.php?sid="+sid+"&flag=4",
  cache:false,
  success:function(rsponse)
    {
      $('#form_details_pane').html(rsponse);
      resetCalendar();
    }
  });
  }
}

function callBankDetails()
{
     var b_name=document.getElementById('b_name');
     var b_title=b_name.options[b_name.selectedIndex].title;
     if(b_title!='')
     {
          var b_list=b_title.split('____');
          document.getElementById('b_branch').value=b_list[0];
          document.getElementById('b_ifsc').value=b_list[1];
     }
}
