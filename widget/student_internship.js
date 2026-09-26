//////////////////////////Academic Row Add//////////////////////////
function ex_addRow()
{
	var tbl = document.getElementById('internshipTable');
	var lastRow = tbl.rows.length;
	var iteration = lastRow;
	var row = tbl.insertRow(lastRow);
	row.style.height ='30px';

	var i=iteration-1;
	var cellTwo = row.insertCell(0);
	cellTwo.innerHTML = iteration;

 var cellTwo = row.insertCell(1);
  cellTwo.innerHTML='<select name="department[]" id="department_'+i+'"   class="form-control" style="width:200px;"><option value="">--Select--</option>'+document.getElementById('hd_category_str').value+'</select>';
  
 var cellTwo = row.insertCell(2);
  cellTwo.innerHTML='<select name="el_department[]" id="el_department_'+i+'"   class="form-control" style="width:200px;"><option value="">--Select--</option>'+document.getElementById('hd_category_str').value+'</select>';
  
	var cellTwo = row.insertCell(3);
	cellTwo.innerHTML='<input name="g_id[]" id="g_id[]" type="hidden" /><input name="from_date[]" id="from_date_'+i+'" class="form-control " type="text" size="10" placeholder="dd-mm-yyyy"  onchange="callPeriod(\'from_date_'+i+'\' ,\'to_date_'+i+'\',\'total_period_'+i+'\' )"   />';

	var cellTwo = row.insertCell(4);
	cellTwo.innerHTML='<input name="to_date[]" id="to_date_'+i+'" class="form-control " type="text" size="10" placeholder="dd-mm-yyyy"  onchange="callPeriod(\'from_date_'+i+'\' ,\'to_date_'+i+'\',\'total_period_'+i+'\' )" />';

	var cellTwo = row.insertCell(5);
	cellTwo.innerHTML='<select name="total_period[]" id="total_period_'+i+'" class="form-control" style="width:100px;"><option value="">--Select--</option><option value="1 Month">1 Month</option><option value="1 &frac12; Months">1 &frac12; Months</option><option value="3 Months">3 Months</option><option value="15 Days">15 Days</option></select>';

	var cellTwo = row.insertCell(6);
	cellTwo.innerHTML='<select name="grade[]" id="grade_'+i+'"  class="form-control" style="width:100px;"><option value="">--Select--</option><option value="Excellent">Excellent</option><option value="Good">Good</option><option value="Above Average">Above Average</option><option value="Average">Average</option></select>';


  	var cellTwo = row.insertCell(7);

  //setDatepicker("#from_date_"+i,"#to_date_"+i)
}

function callAddressCopy()
{
	if(document.getElementById('sameas_pa').checked==true)
	{
		document.getElementById('c_door_no').value=document.getElementById('door_no').value;
		document.getElementById('c_street').value=document.getElementById('street').value;
		document.getElementById('c_post').value=document.getElementById('post').value;
		document.getElementById('c_taluk').value=document.getElementById('taluk').value;
		document.getElementById('c_district').value=document.getElementById('district').value;
		document.getElementById('c_state').value=document.getElementById('state').value;
		document.getElementById('c_pincode').value=document.getElementById('pincode').value;
	}
}
function callStayWithG()
{
  if(document.getElementById('staying_with').checked==true)
    document.getElementById('styg').style.display='block';
  else
    document.getElementById('styg').style.display='none';
}
function callSearchOption()
{
  var sopt=document.getElementsByName('search_by');
  if(sopt[0].checked==true){
    document.getElementById('rollno_search').style.display='block';
    document.getElementById('batch_search').style.display='none';
  }
  else{
    document.getElementById('rollno_search').style.display='none';
    document.getElementById('batch_search').style.display='block';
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
  else {
    search_str=$("#search_course").val();
    flag=2;
  }
  if(flag>0 && search_str!='')
  {
   $('#sResult_pane').html('<img src="img/loading.gif" width="20" /> Loading...');
  $.ajax({
  type:"GET",
  url:"student_internship_more.php?search_str="+search_str+"&flag="+flag,
  cache:false,
  success:function(rsponse)
    {
      rsponse_array=rsponse.split("^^^^^")
     $('#sResult_pane').html(rsponse_array[0]);
     $('#form_details_pane').html(rsponse_array[1]);
    callDatepicker();
$('#fil_year').datepicker({format: "mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
    }
  });
  }
}
function getStudent(sid)
{
  $(".btn_result").css("color","#000");
  if(sid!='')
  {
   $("#st_"+sid).css("color","#7AB12C");
   $('#form_details_pane').html('<img src="img/loading.gif" width="20" /> Loading...');
  $.ajax({
  type:"GET",
  url:"student_internship_more.php?sid="+sid+"&flag=3",
  cache:false,
  success:function(rsponse)
    {
      $('#form_details_pane').html(rsponse);
      callDatepicker();
      $('#fil_year').datepicker({format: "mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
    }
  });
  }
}
function callDatepicker()
{
  var from_date=document.getElementsByName('from_date[]');
  for(var i=0;i<from_date.length;i++)
 // setDatepicker("#from_date_"+i,"#to_date_"+i);
  setDatepicker("#leave_fdate","#leave_tdate")
  $( ".datepick" ).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0
  });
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
function callPeriod(fdate,tdate,tperiod)
{

total_period="";
if($("#"+fdate).val()!='' && $("#"+tdate).val()!='')
{
        var day1 = $("#"+fdate).datepicker('getDate').getDate();
        var month1 = $("#"+fdate).datepicker('getDate').getMonth() + 1;
        var year1 = $("#"+fdate).datepicker('getDate').getFullYear();


		var day2 = $("#"+tdate).datepicker('getDate').getDate();
        var month2 = $("#"+tdate).datepicker('getDate').getMonth() + 1;
        var year2 = $("#"+tdate).datepicker('getDate').getFullYear();


		var from_date= year1+"-"+month1+"-"+day1;
		var to_date= year2+"-"+month2+"-"+day2;



var e = new Date(to_date);
var b = new Date(from_date);
var bMonth = b.getMonth();
var bYear = b.getFullYear();
var eYear = e.getFullYear();
var eMonth = e.getMonth();
var bDay = b.getDate();
var eDay = e.getDate() + 1;

if ((eMonth == 0)||(eMonth == 2)||(eMonth == 4)|| (eMonth == 6) || (eMonth == 7) ||(eMonth == 9)||(eMonth == 11))
{
var eDays =  31;
}
if ((eMonth == 3)||(eMonth == 5)||(eMonth == 8)|| (eMonth == 10))
{
var eDays = 30;
}
if (eMonth == 1&&((eYear % 4 == 0) && (eYear % 100 != 0)) || (eYear % 400 == 0))
{
var eDays = 29;
}
if (eMonth == 1&&((eYear % 4 != 0) || (eYear % 100 == 0)))
{
var eDays = 28;
}
if ((bMonth == 0)||(bMonth == 2)||(bMonth == 4)|| (bMonth == 6) || (bMonth == 7) ||(bMonth == 9)||(bMonth == 11))

{
var bDays =  31;
}
if ((bMonth == 3)||(bMonth == 5)||(bMonth == 8)|| (bMonth == 10))
{
var bDays = 30;
}
if (bMonth == 1&&((bYear % 4 == 0) && (bYear % 100 != 0)) || (bYear % 400 == 0))
{
var bDays = 29;
}
if (bMonth == 1&&((bYear % 4 != 0) || (bYear % 100 == 0)))
{
var bDays = 28;
}
var FirstMonthDiff = bDays - bDay + 1;
if (eDay - bDay < 0)
{
eMonth = eMonth - 1;
eDay = eDay + eDays;
}
var daysDiff = eDay - bDay;
if(eMonth - bMonth < 0)
{
eYear = eYear - 1;
eMonth = eMonth + 12;
}
var monthDiff = eMonth - bMonth;
var yearDiff = eYear - bYear;
if (daysDiff == eDays)
{
daysDiff = 0;
monthDiff = monthDiff + 1;
if (monthDiff == 12)
{
monthDiff = 0;
yearDiff = yearDiff + 1;
}
}
if ((FirstMonthDiff != bDays)&&(eDay - 1 == eDays))
{
daysDiff = FirstMonthDiff;
}
//alert(yearDiff + " Year(s)" + " " + monthDiff + " month(s) " + daysDiff + " days(s)")

if(monthDiff > 0)
total_period = monthDiff +" Month"+(monthDiff >1?"s":"")+" ";
if(daysDiff > 0)
total_period = total_period+ daysDiff +" Day"+(daysDiff >1?"s":"");
total_period=total_period.trim();

 /*
var diff_date = ( Date.parse(to_date) -Date.parse( from_date));
var num_years = diff_date/31536000000;
var num_months = (diff_date % 31536000000)/2628000000;
var num_days = ((diff_date % 31536000000) % 2628000000)/86400000;


ny = Math.floor(num_years);
nm = Math.floor(num_months);
nd = Math.floor(num_days);

if(nm > 0)
total_period = nm+" Month"+(nm>1?"s":"")+" ";
if(nd > 0)
total_period = total_period+ nd  +" Day"+(nd >1?"s":"");
total_period=total_period.trim();
*/


//total_period =nm+" Month "+nd+" Days";

//alert(total_period);

}
document.getElementById(tperiod).value = total_period;

	}


