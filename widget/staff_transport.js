// function callSearchOption()
// {
//   var sopt=document.getElementsByName('search_by');
//   if(sopt[0].checked==true){
//     document.getElementById('rollno_search').style.display='block';
//     document.getElementById('batch_search').style.display='none';
//   }
//   else{
//     document.getElementById('rollno_search').style.display='none';
//     document.getElementById('batch_search').style.display='block';
//   }
// }

// function callstudentDetails()
// {
//   var sopt=document.getElementsByName('search_by');
//   $('#sResult_pane').html('');
//   $('#form_details_pane').html('');
//   var flag=0, search_str='';
//   if(sopt[0].checked==true){
//   search_str=$("#search_input").val();
//   flag=1;
//   }
//   else {
//     search_str=$("#search_course").val();
//     flag=2;
//   }
//   if(flag>0 && search_str!='')
//   {
//   $('#sResult_pane').html('<img src="img/loading.gif" width="20" /> Loading...');
//   $.ajax({
//   type:"GET",
//   url:"student_transport_more.php?search_str="+search_str+"&flag="+flag,
//   cache:false,
//   success:function(rsponse)
//     {
//       rsponse_array=rsponse.split("^^^^^")
//      $('#sResult_pane').html(rsponse_array[0]);
//     $('#form_details_pane').html(rsponse_array[1]);
//   $(".multiple_check").multipleSelect({ });
  

//     }
//   });
//   }
// }
// function getStudent(sid,ayear)
// {
//   $(".btn_result").css("color","#000");
//   $(".btn_result.assigned").css("color","#0066FF");
//   if(sid!='')
//   {
//   $("#st_"+sid).css("color","#7AB12C");
//   $('#form_details_pane').html('<img src="img/loading.gif" width="20" /> Loading...');
//   $.ajax({
//   type:"GET",
//   url:"student_transport_more.php?sid="+sid+"&ayear="+ayear+"&flag=4",
//   cache:false,
//   success:function(rsponse)
//     {
//       $('#form_details_pane').html(rsponse);
//       $('.multiple_check').multipleSelect({ }); 
//     }
//   });
//   }
// }

// function CallTransportDetail(s_location,span_id)
// {  
//   $('#stopping_span_'+span_id).html('');
//   $('#trip_span_'+span_id).html(''); 
//   if(s_location!='')
//   { 
//   $('#stopping_span_'+span_id).html('<img src="img/loading.gif" width="20" /> Loading...');
//     $.ajax({
//         type:"GET",
//         url:"student_transport_more.php?s_location="+s_location+"&span_id="+span_id+"&flag=5",
//         cache:false,
//         success:function(rsponse)
//         {
//             var obj = JSON.parse(rsponse);
//             $('#stopping_span_'+span_id).html(obj[0]);
//             $('#trip_span_'+span_id).html(obj[1]);  
//         }
//     });
//   }
// }

// function trans_addRow()
// {
// 	var tbl = document.getElementById('mySampleTable');
// 	var lastRow = tbl.rows.length;
// 	var iteration = lastRow;
// 	var row = tbl.insertRow(lastRow);
// 	row.style.verticalAlign ='top';
// 	row.style.height ='30px';

// 	var i=iteration-1;
// 	var cellTwo = row.insertCell(0); 
// 	cellTwo.innerHTML='<select name="bus_no[]" id="bus_no[]" class="form-control" onchange="CallTransportDetail(this.value , '+i+')" > <option value="">---Select---</option>'+$("#busname_details").val()+'</select>';

// 	var cellTwo = row.insertCell(1);
// 	cellTwo.id='stopping_span_'+i; 
 
// 	var cellTwo = row.insertCell(2); 
//     cellTwo.id='trip_span_'+i; 
     
// 	var cellTwo = row.insertCell(3);
// 	cellTwo.innerHTML='<input name="journey_up['+i+']" type="checkbox" value="1"  />  ';

// 	var cellTwo = row.insertCell(4);
// 	cellTwo.innerHTML='<input name="journey_down['+i+']" type="checkbox" value="1"  />  ';
	 
// 	var cellTwo = row.insertCell(5); 
// 	cellTwo.innerHTML='<select name="trans_month_'+i+'[]" id="trans_month_'+i+'" multiple class="form-control multiple_check" >'+$("#monthname_details").val()+'</select>';

// 	var cellTwo = row.insertCell(6);
//     $('#trans_month_'+i).multipleSelect({ }); 
// }


// function resetCalendar()
// {
//   $('#joined_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
//   $('#d_o_b').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
//   $('#tf_receipt_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
//   $('.rcal').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
// }

$(document).ready(function() { resetCalendar() });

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
  url:"staff_transport_setup_more.php?search_str="+search_str+"&flag="+flag,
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
	$(".btn_result.pending").css("color","#ff0000");
  if(sid!='')
  {
   $("#st_"+sid).css("color","#7AB12C");
   $('#form_details_pane').html('<img src="img/loading.gif" width="20" /> Loading...');
  $.ajax({
  type:"GET",
  url:"staff_transport_setup_more.php?sid="+sid+"&flag=4",
  cache:false,
  success:function(rsponse)
    {
      $('#form_details_pane').html(rsponse);
      resetCalendar();
    }
  });
  }
}


function CallHostelDetail(block_no,span_id)
{
  if(block_no!='')
  {
   $("#room_no_span_"+span_id).html('');
  $.ajax({
  type:"GET",
  url:"student_hostel_more.php?block_no="+block_no+"&flag=5",
  cache:false,
  success:function(rsponse)
    {
      $("#room_no_span_"+span_id).html(rsponse);
    }
  });
  }
}

function addRow()
{


	var tbl = document.getElementById('transportTable');
	var lastRow = tbl.rows.length;
	var iteration = lastRow;
	var row = tbl.insertRow(lastRow);
	row.style.verticalAlign ='middle';
	row.style.height ='40px';
	var id=iteration-1;

	if(id%2==1)
	row.style.backgroundColor  ='#F4F4F4';


	var val='hostel_discontinue['+(id-1)+']';
	if(document.getElementById(val).checked==true)
	var dtxt='<select name="join_reason[]" id="join_reason[]" class="form-control"   ><option value="Rejoin">Rejoin</option></select>';
	else
	var dtxt='<select name="join_reason[]" id="join_reason[]" class="form-control"   ><option value="Shifting">Shifting</option></select>';


     var cellTwo = row.insertCell(0);
	cellTwo.innerHTML ='<select name="stay_type[]" id="stay_type[]" class="form-control" style="width:90px;" onchange="callStayType(this.value,'+id+')"><option value="Quarters">Quarters</option> </select><span style="display:none;"><span id="join_reason_span_'+id+'">'+dtxt+'</span></span>';

	var cellTwo = row.insertCell(1);
	cellTwo.innerHTML = '<input  name="rental_fee['+id+']"  id="rental_fee['+id+']" type="checkbox" value="1" />';


	var cellTwo = row.insertCell(2);
	cellTwo.innerHTML ='<select name="block_no[]" id="block_no_'+id+'" class="form-control"   onchange="CallHostelDetail(this.value , '+id+')">'+unescape(document.getElementById('blockname_details').value);



	var cellTwo = row.insertCell(3);
	cellTwo.id = 'room_no_span_'+id ;
	cellTwo.innerHTML = '<select name="room_no[]" id="room_no[]" class="form-control"  ><option value="">---Select---</option> </select>';




	var cellTwo = row.insertCell(4);
	cellTwo.innerHTML = '<input name="from_month[]" id="from_month_'+id+'" class="form-control calendar" size="10" readonly >';

	var cellTwo = row.insertCell(5);
	cellTwo.innerHTML = '<input name="to_month[]" id="to_month_'+id+'" class="form-control calendar" size="10" readonly >';

	var cellTwo = row.insertCell(6);
  cellTwo.align="center";
	var el = document.createElement('span');
	el.innerHTML = '<input  name="hostel_discontinue['+id+']"  id="hostel_discontinue['+id+']" type="checkbox" value="1" onclick="call_discon('+id+')" />';
	cellTwo.appendChild(el);


	var cellTwo = row.insertCell(7);
	var el = document.createElement('span');
	el.id = 'discontinu_span_'+id ;
	el.style.visibility ='hidden';
	el.innerHTML = '<input type="text" name="discontinue_reason[]" id="discontinue_reason[]" class="form-control" size="20" />';
	cellTwo.appendChild(el)

  resetCalendar();
	document.getElementById('transport_yes_id1').style.visibility='hidden';
 }

function removeRow()
{
 // grab the element again!
  var tbl = document.getElementById('transportTable');
  // grab the length!
  var lastRow = tbl.rows.length;
  // delete the last row if there is more than one row!
  if (lastRow > 2) tbl.deleteRow(lastRow - 1);
}

function callStayType(sval,id)
{
	var block_no=document.getElementsByName('block_no[]');
	var room_no=document.getElementsByName('room_no[]');
	block_no[id].value="";
	room_no[id].value="";
	if(sval=='Quarters')
	{
		$('#block_no_'+id+' .bcat_hostel').css("display","none");
		$('#block_no_'+id+' .bcat_quarters').css("display","block");
	}
	else
	{
		$('#block_no_'+id+' .bcat_hostel').css("display","block");
		$('#block_no_'+id+' .bcat_quarters').css("display","none");
	}
}

function call_discon(id)
{
var val='hostel_discontinue['+id+']';
var id1=id+1;

if(document.getElementById(val).checked==true)
{
document.getElementById('discontinu_span_'+id).style.visibility='visible';
document.getElementById('join_reason_span_'+id1).innerHTML='<select name="join_reason[]" id="join_reason[]" class="form-control"  ><option value="Rejoin">Rejoin</option></select>';
}
else
{
document.getElementById('discontinu_span_'+id).style.visibility='hidden';
document.getElementById('join_reason_span_'+id1).innerHTML='<select name="join_reason[]" id="join_reason[]" class="form-control"  ><option value="Shifting">Shifting</option></select>';
}
}

function setdate()
{
var from_month=document.getElementsByName('to_month[]');
var to_month=document.getElementsByName('to_month[]');
for(var i=0;i<to_month.length;i++)
{
var frange="#from_month_"+i;
var trange="#to_month_"+i;
$( frange ).datepicker( "remove" );
$( trange ).datepicker( "remove" );
$( trange ).datepicker({ format: "mm-yyyy", minViewMode: 1,  autoclose: 1 });
$(frange ).datepicker({format: "mm-yyyy", minViewMode: 1, autoclose: 1 });
}
}


function resetCalendar()
{
   $('.calendar').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
   
}


function ex_subject_addRow()
{
	var tbl = document.getElementById('transportTable');
	var lastRow = tbl.rows.length;
	var iteration = lastRow;
	var row = tbl.insertRow(lastRow);
	row.style.verticalAlign ='top';
	row.style.height ='30px';

	var i=iteration-1;
	var cellTwo = row.insertCell(0);
	cellTwo.innerHTML = iteration;
    
    var cellTwo = row.insertCell(1);
	cellTwo.innerHTML='<input name="enable_disable['+i+']" id="enable_disable_'+i+'" class="form-control isacademic" onclick="callIsAcademic(this.id)" type="checkbox" value="1"   />';
    
	var cellTwo = row.insertCell(2);
	cellTwo.innerHTML='<select name="vehicle_no[]" id="vehicle_no[]" class="form-control"   onchange="callStopsTrip('+i+',this.value)"><option value="">--Select--</option>'+document.getElementById('e_hd_department').value+'</select>';

	var cellTwo = row.insertCell(3);
	cellTwo.id="stops_span_"+i
	cellTwo.innerHTML='<select name="stops[]" id="stops[]" class="form-control" ><option value="">--Select--</option></select>';
	
	var cellTwo = row.insertCell(4);
	cellTwo.id="trip_span_"+i
	cellTwo.innerHTML='<select name="trip[]" id="trip[]" class="form-control" ><option value="">--Select--</option></select>';

	var cellTwo = row.insertCell(5);
	cellTwo.innerHTML='<input type="checkbox" name="pickup[]" value="1" >';
	
	var cellTwo = row.insertCell(6);
	cellTwo.innerHTML='<input type="checkbox" name="drop[]" value="1" >';

	var cellTwo = row.insertCell(7);
	cellTwo.innerHTML='<input type="checkbox" name="discontinue[]" id="discontinue_'+i+'" value="1"  onclick="discontineCheck(this.id)"><input name="disc_date[]" type="text" class="calendar form-control" id="disc_date_'+i+'"    style="display:none"  />';
	
	 resetCalendar();
	
//   setDatepicker("#from_date_"+i,"#to_date_"+i);

}
/////////////////////Remove Row////////////////////////////
function ex_subject_removeRow()
{
  var tbl = document.getElementById('transportTable');
  var lastRow = tbl.rows.length;
  if (lastRow > 2)
  {
	var r=confirm("Confirm to remove last row!");
	if (r==true)
	tbl.deleteRow(lastRow - 1);
 }
}

function callIsAcademic(aid){
  var clen=$(".isacademic").length;
  for(var i=0;i<clen;i++){
    if(aid=='enable_disable_'+i)
    $("#enable_disable_"+i).prop('checked',true).attr('checked');
    else
    $("#enable_disable_"+i).prop('checked',false).removeAttr('checked');
  }
}

function callStopsTrip(rid,d_name)
{
    var dspan="stops_span_"+rid;
    
    var tspan="trip_span_"+rid;
    
// document.getElementById(dspan).innerHTML='<select name="designation" id="designation"  class="form-control"   ><option value="">--Select--</option></select>';
	$.ajax({
			type:"GET",
			url:  "staff_transport_setup_more.php?id="+d_name+"&flag=5",
			cache:false,
			success:function(rsponse)
				{
				    var responseParts = rsponse.split('^^^^');
				    if(responseParts[0])
				    document.getElementById(dspan).innerHTML=responseParts[0];
				    
				    if(responseParts[1])
				    document.getElementById(tspan).innerHTML=responseParts[1];
				}
			});
}
 

 
