function ex_addRow()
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
  cellTwo.innerHTML='<select name="staff_category[]" id="staff_category_'+i+'"   class="form-control" onchange="callStaff('+i+', this.value)"><option value="">--Select--</option>'+document.getElementById('hd_category_str').value+'</select>';


  var cellTwo = row.insertCell(2);
	cellTwo.id="staff_span_"+i
	cellTwo.innerHTML='<select name="staff_id_'+i+'[]" id="staff_id_'+i+'" multiple class="form-control"></select>';

	var cellTwo = row.insertCell(3);
	cellTwo.innerHTML='<input name="g_id[]" id="g_id[]" type="hidden" /><input name="group_id[]" id="group_id[]" type="hidden" /><input name="from_date[]" id="from_date_'+i+'" class="form-control calendar" type="text" size="10" maxlength="10" placeholder="dd-mm-yyyy"   />';

	var cellTwo = row.insertCell(4);
	cellTwo.innerHTML='<input name="to_date[]" id="to_date_'+i+'" class="form-control calendar" type="text" size="10" maxlength="10" placeholder="dd-mm-yyyy"   />';

	var cellTwo = row.insertCell(5);
	cellTwo.innerHTML='<select name="att_days_'+i+'[]" id="att_days_'+i+'" multiple class="form-control" ><option value="sunday">Sunday</option><option value="monday">Monday</option><option value="tuesday">Tuesday</option><option value="wednesday">Wednesday</option><option value="thursday">Thursday</option><option value="friday">Friday</option><option value="saturday">Saturday</option></select>';

	var cellTwo = row.insertCell(6);
	cellTwo.innerHTML='<input name="from_time[]" id="from_time_'+i+'" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM" />';

	var cellTwo = row.insertCell(7);
	cellTwo.innerHTML='<input name="to_time[]" id="to_time_'+i+'" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM" />';

	var cellTwo = row.insertCell(8);
	cellTwo.innerHTML='<input type="checkbox" name="off_cal_'+i+'" id="off_cal_'+i+'" value="1" class="form-control" />';

  $('#att_days_'+i).multipleSelect({ });
  $('#staff_id_'+i).multipleSelect({ });
  var fdate="#from_date_"+i;
  var tdate="#to_date_"+i;
  setDatepicker(fdate,tdate)

}


function callDatepicker()
{
	var from_date=document.getElementsByName('from_date[]');
		setDatepicker("#h_from_date","#h_to_date");
for(var i=0;i<from_date.length;i++)
{
var fdate="#from_date_"+i;
var tdate="#to_date_"+i;
setDatepicker(fdate,tdate);
  $('#att_days_'+i).multipleSelect({ });
  $('#staff_id_'+i).multipleSelect({ });
}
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



function callStaff(rid,cate)
{
	var dspan="staff_span_"+rid;
  var h_from_date=document.getElementById("h_from_date").value
document.getElementById(dspan).innerHTML='<select name="staff_id_'+rid+'[]" id="staff_id_'+rid+'"  class="form-control"  ></select>';
	$.ajax({
			type:"GET",
			url:  "staff_holiday_roster_more.php?id="+encodeURIComponent(cate)+"&fdate="+encodeURIComponent(h_from_date)+"&flag=1",
			cache:false,
			success:function(rsponse)
				{
				    document.getElementById(dspan).innerHTML='<select name="staff_id_'+rid+'[]" id="staff_id_'+rid+'"    multiple class="form-control">'+rsponse+'</select>';
              $('#staff_id_'+rid).multipleSelect({filter: true});
				}
			});
}
