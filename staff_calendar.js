

function callDatepicker()
{
  setDatepicker("#from_date","#to_date");
	$('#staff_category').change(function(){}).multipleSelect({ });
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

function call_staff_id()
{
var staff_category=document.getElementById("staff_category");
var staff_id_list='';
for(var c=0;c<staff_category.length;c++)
{
 if(staff_category.options[c].selected ==true){
var cat=staff_category.options[c].value;
if(cat!='All')
{
var s_id=document.getElementById(cat).value;
if(s_id!='')
{
if(staff_id_list!='')
staff_id_list=staff_id_list+','+s_id;
else
staff_id_list=s_id;
}
}
}
}
document.getElementById('staff_id').value=staff_id_list;
}

function fill_staff_id(s_id)
{
var staff_id_list_temp = document.getElementById('staff_id').value;
var staff_id_list_temp_1=staff_id_list_temp.split(',');
var allow=1;
for(var i=0;i<staff_id_list_temp_1.length;i++)
{
if(staff_id_list_temp_1[i]==s_id)
{
allow=0;
break;
}
}
$(".btn_result").css("color","#000");
for(var i=0;i<staff_id_list_temp_1.length;i++)
{
 if(staff_id_list_temp_1[i].trim())
 $("#st_"+staff_id_list_temp_1[i]).css("color","#7AB12C");
}

if(allow==1)
{
var staff_id_list = document.getElementById('staff_id');
if(staff_id_list.value=='')
staff_id_list.value +=s_id;
else
staff_id_list.value +=','+s_id;
document.getElementById("st_"+s_id).style.color="#FF0000";
}
}

function validate_staffid(thisform)
{
with (thisform)
{
document.getElementById("fresult").value='';
if (validate_complete_data()==false)
  {return false;}
if (validate_required(fresult)==false)
  {return false;}
}
}


function validate_complete_data()
{
	document.getElementById("fresult").value='';
	var staff_id=document.getElementById("staff_id").value;
	var from_date=document.getElementById("from_date").value;
	var to_date=document.getElementById("to_date").value;
	var from_time=document.getElementById("from_time").value;
	var to_time=document.getElementById("to_time").value;
	var eid=document.getElementById("eid").value;
	var permission_time=document.getElementsByName("permission_time");
	var p_time='';
	for(var p=0;p<permission_time.length;p++)
	{
	if(permission_time[p].checked==true)
	{
	p_time=permission_time[p].value;
	}
	}
	document.getElementById("hvalidate").innerHTML="Validating...";
	$.ajax({
	type:"GET",
	url:"staff_calendar_more.php?staff_id="+staff_id+"&from_date="+from_date+"&to_date="+to_date+"&from_time="+from_time+"&to_time="+to_time+"&p_time="+p_time+"&eid="+eid+"&flag=1",
	cache:false,
	async: false,
	success:function(rsponse)
	{
	var array_return = rsponse.split( "^" );
	if(array_return[0]==1)
	{
	document.getElementById("hvalidate").innerHTML="";
	document.getElementById("fresult").value='1';
	return true;
	}
	else
	{
	document.getElementById("hvalidate").innerHTML=array_return[0];
	return false;
	}
	}
	});
}
function call_month_details(sid)
{
  if(sid!='')
  {
   $('#myModal2').modal('show');
   $('#attendance_data').html('<img src="img/loading.gif" width="20" /> Loading...');
  $.ajax({
  type:"GET",
  url:"staff_calendar_more.php?id="+sid+"&flag=2",
  cache:false,
  success:function(rsponse)
    {
      $('#attendance_data').html(rsponse);
      callDatepicker();
    }
  });
  }
}
