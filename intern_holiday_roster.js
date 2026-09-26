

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
	cellTwo.innerHTML='<select name="department[]" id="department_'+i+'"  class="form-control" style="width:150px;"><option value="">--Select--</option> '+document.getElementById('hd_dept_str').value+'</select>';

	var cellTwo = row.insertCell(2);
	cellTwo.innerHTML='<input name="from_date[]" id="from_date_'+i+'" class="form-control calendar" type="text"  maxlength="10" placeholder="dd-mm-yyyy"   />';

	var cellTwo = row.insertCell(3);
	cellTwo.innerHTML='<input name="to_date[]" id="to_date_'+i+'" class="form-control calendar" type="text"  maxlength="10" placeholder="dd-mm-yyyy"   />';

	var cellTwo = row.insertCell(4);
	cellTwo.innerHTML='<input name="from_time[]" id="from_time_'+i+'" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM" />';

	var cellTwo = row.insertCell(5);
	cellTwo.innerHTML='<input name="to_time[]" id="to_time_'+i+'" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM" />';

	var cellTwo = row.insertCell(6);
	cellTwo.innerHTML='<select name="room_no[]" id="room_no_'+i+'"  class="form-control" style="width:100px;"><option value="">--Select--</option> '+document.getElementById('hd_room_str').value+'</select>';

	var cellTwo = row.insertCell(7);

  setDatepicker("#from_date_"+i,"#to_date_"+i);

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

 function callGetRegno(){
        var course_list=$("#course_name").val();
        if(course_list){
            $.ajax({
              type:"GET",
              url:"intern_holiday_roster_more.php?cid="+course_list+"&flag=1",
              cache:false,
              success:function(responseText)
                {
                  var obj = JSON.parse(responseText); 
                  if(obj[0]==1)  
                  $('#student_list').val(obj[1]); 
                }
              });
        }
    }
