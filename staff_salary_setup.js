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
	cellTwo.innerHTML='<input name="g_id[]" id="g_id[]" type="hidden" /><input name="from_date[]" id="from_date_'+i+'" class="form-control calendar" type="text"  maxlength="10" placeholder="mm-yyyy"   readonly />';

	var cellTwo = row.insertCell(2);
	cellTwo.innerHTML='<input name="to_date[]" id="to_date_'+i+'" class="form-control calendar" type="text"  maxlength="10" placeholder="mm-yyyy" readonly  />';

	var pf_type=document.getElementById('t_pf').value;
	var cellTwo = row.insertCell(3);
	cellTwo.innerHTML='<input name="pf_calculation['+i+']" id="pf_calculation_'+i+'" type="'+pf_type+'" '+(pf_type=='checkbox'?'value="1"':'')+' />';

	var esi_type=document.getElementById('t_esi').value;
	var cellTwo = row.insertCell(4);
	cellTwo.innerHTML='<input name="esi_calculation['+i+']" id="esi_calculation_'+i+'" type="'+esi_type+'" '+(esi_type=='checkbox'?'value="1"':'')+' />';

	var cellTwo = row.insertCell(5);
	cellTwo.align="center";
	cellTwo.innerHTML='<input name="basic_pay[]" class="form-control dtime" type="'+document.getElementById('t_bp').value+'" maxlength="10"  onkeyup="validateamount(this); callTotal('+i+');" />';

	var cellTwo = row.insertCell(6);
	cellTwo.align="center";
	cellTwo.innerHTML='<input name="basic_margin[]" class="form-control dtime" type="'+document.getElementById('t_bm').value+'" maxlength="10" onkeyup="validateamount(this); callTotal('+i+');" autocomplete="off" />';

	var cellTwo = row.insertCell(7);
	cellTwo.align="center";
	cellTwo.innerHTML='<input name="d_allowance[]" class="form-control dtime" type="'+document.getElementById('t_da').value+'" maxlength="10" onkeyup="validateamount(this); callTotal('+i+');" autocomplete="off" />';

	var splCol = document.getElementById('t_spl') ? 1 : 0;   // Special Allowance column exists only after database_updates/005
	if(splCol)
	{
	var cellTwo = row.insertCell(8);
	cellTwo.align="center";
	cellTwo.innerHTML='<input name="spl_allowance[]" class="form-control dtime" type="'+document.getElementById('t_spl').value+'" maxlength="10" onkeyup="validateamount(this); callTotal('+i+');" autocomplete="off" />';
	}

	var cellTwo = row.insertCell(8+splCol);
	cellTwo.align="center";
	cellTwo.innerHTML='<input name="hra_allowance[]" class="form-control dtime" type="'+document.getElementById('t_hra').value+'" maxlength="10" onkeyup="validateamount(this); callTotal('+i+');" autocomplete="off" />';

	var cellTwo = row.insertCell(9+splCol);
	cellTwo.align="center";
	cellTwo.innerHTML='<input name="m_allowance[]" class="form-control dtime" type="'+document.getElementById('t_ma').value+'" maxlength="10" onkeyup="validateamount(this); callTotal('+i+');" autocomplete="off" />';

	var cellTwo = row.insertCell(10+splCol);
	cellTwo.align="center";
	cellTwo.innerHTML='<input name="c_allowance[]" class="form-control dtime" type="'+document.getElementById('t_ca').value+'" maxlength="10" onkeyup="validateamount(this); callTotal('+i+');" autocomplete="off" />';

	var cellTwo = row.insertCell(11+splCol);
	cellTwo.align="center";
	cellTwo.innerHTML='<input name="total_amount[]" class="form-control dtime" type="text" maxlength="10"  readonly />';


	var cellTwo = row.insertCell(12+splCol);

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
  url:"staff_salary_setup_more.php?search_str="+search_str+"&flag="+flag,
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
  url:"staff_salary_setup_more.php?sid="+sid+"&flag=4",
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

function callTotal(id)
{
	var b_pay=document.getElementsByName('basic_pay[]');
     var b_margin=document.getElementsByName('basic_margin[]');
     var d_a=document.getElementsByName('d_allowance[]');
     var hra=document.getElementsByName('hra_allowance[]');
     var m_a=document.getElementsByName('m_allowance[]');
     var c_a=document.getElementsByName('c_allowance[]');
     var spl_a=document.getElementsByName('spl_allowance[]');
     var total_amount=document.getElementsByName('total_amount[]');
	var tot_amount=0;
	if(b_pay[id].value && !isNaN(b_pay[id].value))	tot_amount+=parseFloat(b_pay[id].value);
	if(b_margin[id].value && !isNaN(b_margin[id].value)) tot_amount+=parseFloat(b_margin[id].value);
	if(d_a[id].value && !isNaN(d_a[id].value))	tot_amount+=parseFloat(d_a[id].value);
	if(hra[id].value && !isNaN(hra[id].value))	tot_amount+=parseFloat(hra[id].value);
	if(m_a[id].value && !isNaN(m_a[id].value))	tot_amount+=parseFloat(m_a[id].value);
	if(c_a[id].value && !isNaN(c_a[id].value))	tot_amount+=parseFloat(c_a[id].value);
	if(spl_a.length && spl_a[id].value && !isNaN(spl_a[id].value))	tot_amount+=parseFloat(spl_a[id].value);   // Special Allowance
	total_amount[id].value=tot_amount;
}

 
