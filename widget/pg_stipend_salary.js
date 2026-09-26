function callSearchOption()
{
  var sopt=document.getElementsByName('search_by');
  if(sopt[0].checked==true){
    document.getElementById('rollno_search_span').style.display='block';
    document.getElementById('year_search_span').style.display='none';
    document.getElementById('batch_search_span').style.display='none';
  }
  else if(sopt[1].checked==true){
    document.getElementById('rollno_search_span').style.display='none';
    document.getElementById('year_search_span').style.display='block';
    document.getElementById('batch_search_span').style.display='none';
  }
  else{
    document.getElementById('rollno_search_span').style.display='none';
    document.getElementById('year_search_span').style.display='none';
    document.getElementById('batch_search_span').style.display='block';
  }
}

function callstudentDetails()
{
  var sopt=document.getElementsByName('search_by');
  $('#sResult_pane').html('');
  $('#form_details_pane').html('');
  var flag=0, search_str='';
  if(sopt[0].checked==true){
  search_str=$("#search_input").val();
  flag=1;
  }
  else if(sopt[1].checked==true){
  search_str=$("#search_year").val();
  flag=2;
  }
  else {
    search_str=$("#search_course").val();
    flag=3;
  }
  if(flag>0 && search_str!='')
  {
   $('#sResult_pane').html('<img src="img/loading.gif" width="20" /> Loading...');
  $.ajax({
  type:"GET",
  url:"pg_stipend_salary_more.php?search_str="+search_str+"&flag="+flag,
  cache:false,
  success:function(rsponse)
    {
      rsponse_array=rsponse.split("^^^^^")
     $('#sResult_pane').html(rsponse_array[0]);
    $('#form_details_pane').html(rsponse_array[1]);
    callDatepicker();
      callWdDetails();

    }
  });
  }
}
function getStudent(sid)
{
  $(".btn_result").css("color","#000");
  $(".btn_result.filled").css("color","#913600");
  if(sid!='')
  {
   $("#st_"+sid).css("color","#7AB12C");
   $('#form_details_pane').html('<img src="img/loading.gif" width="20" /> Loading...');
  $.ajax({
  type:"GET",
  url:"pg_stipend_salary_more.php?sid="+sid+"&flag=4",
  cache:false,
  success:function(rsponse)
    {
      $('#form_details_pane').html(rsponse);
      callDatepicker();
      callWdDetails();
    }
  });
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
	cellTwo.innerHTML='<input name="g_id[]" id="g_id[]" type="hidden" /><input name="from_date[]" id="from_date_'+i+'" class="form-control calendar" type="text"  maxlength="10" placeholder="mm-yyyy"   readonly />';

	var cellTwo = row.insertCell(2);
	cellTwo.innerHTML='<input name="to_date[]" id="to_date_'+i+'" class="form-control calendar" type="text"  maxlength="10" placeholder="mm-yyyy" readonly  />';

	var cellTwo = row.insertCell(3);
	cellTwo.align="center";
	cellTwo.innerHTML='<input name="basic_pay[]" id="basic_pay_'+i+'" class="form-control dtime" maxlength="10"  onkeyup="validateamount(this); callTotal('+i+');" />';

	var cellTwo = row.insertCell(4);
	cellTwo.align="center";
	cellTwo.innerHTML='<input name="basic_margin[]" id="basic_margin_'+i+'" class="form-control dtime" maxlength="10" onkeyup="validateamount(this); callTotal('+i+');" autocomplete="off" />';

	var cellTwo = row.insertCell(5);
	cellTwo.align="center";
	cellTwo.innerHTML='<input name="total_amount[]" class="form-control dtime" type="text" maxlength="10"  readonly />';


	var cellTwo = row.insertCell(6);

     setDatepicker("#from_date_"+i,"#to_date_"+i);
callDatepicker();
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

function callTotal(id)
{
	var b_pay=document.getElementsByName('basic_pay[]');
     var b_margin=document.getElementsByName('basic_margin[]');
     var total_amount=document.getElementsByName('total_amount[]');
	var tot_amount=0;
	if(b_pay[id].value && !isNaN(b_pay[id].value))	tot_amount+=parseFloat(b_pay[id].value);
	if(b_margin[id].value && !isNaN(b_margin[id].value)) tot_amount+=parseFloat(b_margin[id].value);
	total_amount[id].value=tot_amount;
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
$(frange).datepicker({format: "mm-yyyy", minViewMode: 1, weekStart: 1,  autoclose: 1, startView: 0,
endDate: "'"+trval+"'" });
}
else{
  $(frange ).datepicker({format: "mm-yyyy", minViewMode: 1, weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0  });
}
if(frval)
{
$(trange).datepicker({format: "mm-yyyy", minViewMode: 1, weekStart: 1,  autoclose: 1, startView: 0,
startDate: "'"+frval+"'"  });
}
else {
  $( trange ).datepicker({ format: "mm-yyyy", minViewMode: 1, weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0   });
}


$(frange+", "+trange).change(function(){
var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$( frange ).datepicker( "remove" );
$(frange).datepicker({format: "mm-yyyy", minViewMode: 1, weekStart: 1,  autoclose: 1, startView: 0,
endDate: "'"+trval+"'" });
}
if(frval)
{
$( trange ).datepicker( "remove" );
$(trange).datepicker({format: "mm-yyyy", minViewMode: 1, weekStart: 1,  autoclose: 1, startView: 0,
startDate: "'"+frval+"'"  });
}
});
}


