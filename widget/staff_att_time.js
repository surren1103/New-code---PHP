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

function ex_subject_addRow()
{
	var tbl = document.getElementById('ex_mySampleTable');
	var lastRow = tbl.rows.length;
	var iteration = lastRow-1;
	var row = tbl.insertRow(lastRow);
	row.style.verticalAlign ='top';
	row.style.height ='30px';

	var i=iteration-1;
	var cellTwo = row.insertCell(0);
	cellTwo.innerHTML = iteration;

	var cellTwo = row.insertCell(1);
	cellTwo.innerHTML='<input name="g_id[]" id="g_id[]" type="hidden" /><input name="group_id[]" id="group_id[]" type="hidden" /><input name="from_date[]" id="from_date_'+i+'" class="form-control calendar" type="text"  maxlength="10" placeholder="dd-mm-yyyy"   />';

	var cellTwo = row.insertCell(2);
	cellTwo.innerHTML='<input name="to_date[]" id="to_date_'+i+'" class="form-control calendar" type="text"  maxlength="10" placeholder="dd-mm-yyyy"   />';

	var cellTwo = row.insertCell(3);
	cellTwo.innerHTML='<select name="att_days_'+i+'[]" id="att_days_'+i+'" multiple class="form-control" ><option value="sunday">Sunday</option><option value="monday">Monday</option><option value="tuesday">Tuesday</option><option value="wednesday">Wednesday</option><option value="thursday">Thursday</option><option value="friday">Friday</option><option value="saturday">Saturday</option></select>';

	var cellTwo = row.insertCell(4);
	cellTwo.innerHTML='<input name="from_time[]" id="from_time_'+i+'" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM" />';

	var cellTwo = row.insertCell(5);
	cellTwo.innerHTML='<input name="to_time[]" id="to_time_'+i+'" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM" />';

	var cellTwo = row.insertCell(6);

  $('#att_days_'+i).multipleSelect({ });
  setDatepicker("#from_date_"+i,"#to_date_"+i);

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

function callDatepicker()
{
  var from_date=document.getElementsByName('from_date[]');
  for(var i=0;i<from_date.length;i++)
  setDatepicker("#from_date_"+i,"#to_date_"+i);
	$('.multiple_check').change(function(){}).multipleSelect({ });
	$('#defaulter_auth').multipleSelect({filter: true, single:true});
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
  url:"staff_att_time_more.php?search_str="+search_str+"&flag="+flag,
  cache:false,
  success:function(rsponse)
    {
      rsponse_array=rsponse.split("^^^^^")
      $('#sResult_pane').html(rsponse_array[0]);
      $('#form_details_pane').html(rsponse_array[1]);
      callDatepicker();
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
  url:"staff_att_time_more.php?sid="+sid+"&flag=4",
  cache:false,
  success:function(rsponse)
    {
      $('#form_details_pane').html(rsponse);
      callDatepicker();
    }
  });
  }
}
