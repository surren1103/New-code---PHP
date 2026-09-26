function ex_subject_addRow()
{
	var tbl = document.getElementById('internshipTable');
	var lastRow = tbl.rows.length;
	var iteration = lastRow-1;
	var row = tbl.insertRow(lastRow);
	row.style.verticalAlign ='top';
	row.style.height ='30px';

	var i=iteration-1;
	var cellTwo = row.insertCell(0);
	cellTwo.innerHTML = iteration;

	var cellTwo = row.insertCell(1);
	cellTwo.innerHTML='<select name="m_inspector_type[]" id="m_inspector_type_'+i+'"  class="form-control" style="width:250px;"><option value="">--Select--</option> '+document.getElementById('hd_dept_str').value+'</select>';

	var cellTwo = row.insertCell(2);
	cellTwo.innerHTML='<input type="text" name="e_ins_name[]" id="e_ins_name_'+i+'" class="form-control" placeholder="Examiner Name" />';

	var cellTwo = row.insertCell(3);
	cellTwo.innerHTML='<input type="text" name="e_ins_desig[]" id="e_ins_desig_'+i+'" class="form-control" placeholder="Designation" />';

	var cellTwo = row.insertCell(4);
	cellTwo.innerHTML='<textarea name="e_ins_working[]" id="e_ins_working_'+i+'" class="form-control" placeholder="College Name with Address"  ></textarea>';

	var cellTwo = row.insertCell(5);
	cellTwo.innerHTML='<input type="text" name="e_ins_mobile[]" id="e_ins_mobile_'+i+'" class="form-control" placeholder="Mobile No" />';

	var cellTwo = row.insertCell(6);
	cellTwo.innerHTML='<input type="text" name="e_ins_email[]" id="e_ins_email_'+i+'" class="form-control" placeholder="E-Mail" />';

	var cellTwo = row.insertCell(7);


}
/////////////////////Remove Row////////////////////////////
function ex_subject_removeRow()
{
  var tbl = document.getElementById('internshipTable');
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
