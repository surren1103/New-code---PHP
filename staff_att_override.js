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
	cellTwo.innerHTML='<input name="g_id[]" id="g_id[]" type="hidden" /><input name="group_id[]" id="group_id[]" type="hidden" /><input name="from_date[]" id="from_date_'+i+'" class="form-control calendar" type="text" size="10" maxlength="10" placeholder="dd-mm-yyyy"   />';

	var cellTwo = row.insertCell(2);
	cellTwo.innerHTML='<input name="to_date[]" id="to_date_'+i+'" class="form-control calendar" type="text" size="10" maxlength="10" placeholder="dd-mm-yyyy"   />';

	var cellTwo = row.insertCell(3);
	cellTwo.innerHTML='<select name="att_days_'+i+'[]" id="att_days_'+i+'" multiple class="form-control" ><option value="sunday">Sunday</option><option value="monday">Monday</option><option value="tuesday">Tuesday</option><option value="wednesday">Wednesday</option><option value="thursday">Thursday</option><option value="friday">Friday</option><option value="saturday">Saturday</option></select>';

	var cellTwo = row.insertCell(4);
	cellTwo.innerHTML='<input name="from_time[]" id="from_time_'+i+'" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM" />';

	var cellTwo = row.insertCell(5);
	cellTwo.innerHTML='<input name="to_time[]" id="to_time_'+i+'" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM" />';

	var cellTwo = row.insertCell(6);
	cellTwo.innerHTML='<a class="btn btn-sm btn-danger padding_8" title="Trash"  data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\'\'"><i class="icon-trash " ></i></a>';

	$('#att_days_'+i).multipleSelect({ });
	var fdate="#from_date_"+i;
	var tdate="#to_date_"+i;
	setDatepicker(fdate,tdate)
}

function callDatepicker()
{
	var from_date=document.getElementsByName('from_date[]');
	setDatepicker("#ov_from_date","#ov_to_date");
	for(var i=0;i<from_date.length;i++)
	{
		var fdate="#from_date_"+i;
		var tdate="#to_date_"+i;
		setDatepicker(fdate,tdate);
		$('#att_days_'+i).multipleSelect({ });
	}
	autoSelectWeekday();
}

function setDatepicker(frange,trange)
{
	$(frange).datepicker("remove");
	$(trange).datepicker("remove");

	var frval=$(frange).val();
	var trval=$(trange).val();
	if(trval)
	{
		$(frange).datepicker({format: "dd-mm-yyyy", weekStart: 1, autoclose: 1, startView: 0, endDate: "'"+trval+"'"});
	}
	else{
		$(frange).datepicker({format: "dd-mm-yyyy", weekStart: 1, autoclose: 1, todayHighlight: 0, startView: 0});
	}
	if(frval)
	{
		$(trange).datepicker({format: "dd-mm-yyyy", weekStart: 1, autoclose: 1, startView: 0, startDate: "'"+frval+"'"});
	}
	else {
		$(trange).datepicker({format: "dd-mm-yyyy", weekStart: 1, autoclose: 1, todayHighlight: 0, startView: 0});
	}

	$(frange+", "+trange).change(function(){
		var frval=$(frange).val();
		var trval=$(trange).val();
		if(trval)
		{
			$(frange).datepicker("remove");
			$(frange).datepicker({format: "dd-mm-yyyy", weekStart: 1, autoclose: 1, startView: 0, endDate: "'"+trval+"'"});
		}
		if(frval)
		{
			$(trange).datepicker("remove");
			$(trange).datepicker({format: "dd-mm-yyyy", weekStart: 1, autoclose: 1, startView: 0, startDate: "'"+frval+"'"});
		}
		autoSelectWeekday();
	});
}

function autoSelectWeekday()
{
	var dayNames=['sunday','monday','tuesday','wednesday','thursday','friday','saturday'];
	var rowCount=document.getElementsByName('from_date[]').length;

	for(var i=0;i<rowCount;i++)
	{
		var fromDateVal=document.getElementById('from_date_'+i).value;
		var toDateVal=document.getElementById('to_date_'+i).value;

		if(fromDateVal && toDateVal && fromDateVal===toDateVal)
		{
			var dateObj=new Date(fromDateVal.split('-').reverse().join('-'));
			var dayOfWeek=dateObj.getDay();
			var dayName=dayNames[dayOfWeek];

			$('#att_days_'+i).multipleSelect('setSelects',[dayName]);
		}
	}
}
