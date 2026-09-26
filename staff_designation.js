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
	var iteration = lastRow;
	var row = tbl.insertRow(lastRow);
	row.style.verticalAlign ='top';
	row.style.height ='30px';

	var i=iteration-1;
	var cellTwo = row.insertCell(0);
	cellTwo.innerHTML = iteration;

	var cellTwo = row.insertCell(1);
	cellTwo.innerHTML='<select name="department[]" id="department[]" class="form-control"   onchange="call_designation('+i+',this.value)"><option value="">--Select--</option>'+document.getElementById('e_hd_department').value+'</select>';

	var cellTwo = row.insertCell(2);
	cellTwo.id="designation_span_"+i
	cellTwo.innerHTML='<select name="designation[]" id="designation[]" class="form-control" ><option value="">--Select--</option></select>';

	var cellTwo = row.insertCell(3);
	cellTwo.id="designation_span_"+i
	cellTwo.innerHTML='<select name="unit_type[]" id="unit_type[]" class="form-control" ><option value="">--Select--</option></select>';

	var cellTwo = row.insertCell(4);
	cellTwo.innerHTML='<input name="from_date[]" id="from_date_'+i+'" class="form-control calendar" type="text" size="10" maxlength="10"  />';

	var cellTwo = row.insertCell(5);
	cellTwo.innerHTML='<input name="to_date[]" id="to_date_'+i+'" class="form-control calendar" type="text" size="10" maxlength="10"  />';
  
  var cellTwo = row.insertCell(6);
	cellTwo.innerHTML='<input name="is_academic['+i+']" id="is_academic_'+i+'" class="form-control isacademic" onclick="callIsAcademic(this.id)" type="checkbox" value="1"   />';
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

function callIsAcademic(aid){
  var clen=$(".isacademic").length;
  for(var i=0;i<clen;i++){
    if(aid=='is_academic_'+i)
    $("#is_academic_"+i).prop('checked',true).attr('checked');
    else
    $("#is_academic_"+i).prop('checked',false).removeAttr('checked');
  }
}

function call_designation(rid,d_name)
{
	var dspan="designation_span_"+rid;
document.getElementById(dspan).innerHTML='<select name="designation" id="designation"  class="form-control"   ><option value="">--Select--</option></select>';
	$.ajax({
			type:"GET",
			url:  "staff_designation_edit_more.php?id="+d_name+"&flag=5",
			cache:false,
			success:function(rsponse)
				{
				    if(rsponse)
				    document.getElementById(dspan).innerHTML=rsponse;
				}
			});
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
  url:"staff_designation_edit_more.php?search_str="+search_str+"&flag="+flag,
  cache:false,
  success:function(rsponse)
    {
      rsponse_array=rsponse.split("^^^^^")
      $('#sResult_pane').html(rsponse_array[0]);
      $('#form_details_pane').html(rsponse_array[1]);
      callDatepicker();
	  $('#releaving_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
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
  url:"staff_designation_edit_more.php?sid="+sid+"&flag=4",
  cache:false,
  success:function(rsponse)
    {
      $('#form_details_pane').html(rsponse);
      callDatepicker();
      $('#releaving_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
    }
  });
  }
}
