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
  url:"student_hostel_more.php?search_str="+search_str+"&flag="+flag,
  cache:false,
  success:function(rsponse)
    {
      rsponse_array=rsponse.split("^^^^^")
     $('#sResult_pane').html(rsponse_array[0]);
    $('#form_details_pane').html(rsponse_array[1]);
    setdate()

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
  url:"student_hostel_more.php?sid="+sid+"&flag=4",
  cache:false,
  success:function(rsponse)
    {
      $('#form_details_pane').html(rsponse);
      setdate()
    }
  });
  }
}


function CallHostelDetail(block_no,span_id)
{
  if(block_no!='')
  {
   $("#room_no_span_"+span_id).html('');
  $.ajax({
  type:"GET",
  url:"student_hostel_more.php?block_no="+block_no+"&flag=5",
  cache:false,
  success:function(rsponse)
    {
      $("#room_no_span_"+span_id).html(rsponse);
    }
  });
  }
}


function addRow()
{


	var tbl = document.getElementById('transportTable');
	var lastRow = tbl.rows.length;
	var iteration = lastRow;
	var row = tbl.insertRow(lastRow);
	row.style.verticalAlign ='middle';
	row.style.height ='40px';
	var id=iteration-1;

	if(id%2==1)
	row.style.backgroundColor  ='#F4F4F4';

	var cellTwo = row.insertCell(0);
	var el = document.createElement('span');
	el.id = 'join_reason_span_'+id ;
	var val='hostel_discontinue['+(id-1)+']';
	if(document.getElementById(val).checked==true)
	el.innerHTML ='<select name="join_reason[]" id="join_reason[]" class="form-control"   ><option value="Rejoin">Rejoin</option></select>';
	else
	el.innerHTML ='<select name="join_reason[]" id="join_reason[]" class="form-control"   ><option value="Shifting">Shifting</option></select>';
	cellTwo.appendChild(el);
	
	var cellTwo = row.insertCell(1);
	var el = document.createElement('span');
	el.innerHTML = '<select name="curr_year[]" id="curr_year[]" class="form-control"  ><option value="">---Select---</option><option value="1">I Yr</option><option value="2">II Yr</option><option value="3">III Yr</option><option value="4">IV Yr</option><option value="5">V Yr</option></select>';
	cellTwo.appendChild(el);

	var cellTwo = row.insertCell(2);
	var el = document.createElement('span');
	el.innerHTML ='<select name="block_no[]" id="block_no[]" class="form-control"   onchange="CallHostelDetail(this.value , '+id+')">'+unescape(document.getElementById('blockname_details').value);
	cellTwo.appendChild(el);


	var cellTwo = row.insertCell(3);
	var el = document.createElement('span');
	el.id = 'room_no_span_'+id ;
	el.innerHTML = '<select name="room_no[]" id="room_no[]" class="form-control"  ><option value="">---Select---</option> </select>';
	cellTwo.appendChild(el);




	var cellTwo = row.insertCell(4);
	cellTwo.innerHTML = '<input name="from_month[]" id="from_month_'+id+'" class="form-control calendar" size="10" >';

	var cellTwo = row.insertCell(5);
	cellTwo.innerHTML = '<input name="to_month[]" id="to_month_'+id+'" class="form-control calendar" size="10" >';

	var cellTwo = row.insertCell(6);
  cellTwo.align="center";
	var el = document.createElement('span');
	el.innerHTML = '<input  name="hostel_discontinue['+id+']"  id="hostel_discontinue['+id+']" type="checkbox" value="1" onclick="call_discon('+id+')" />';
	cellTwo.appendChild(el);


	var cellTwo = row.insertCell(7);
	var el = document.createElement('span');
	el.id = 'discontinu_span_'+id ;
	el.style.visibility ='hidden';
	el.innerHTML = '<input type="text" name="discontinue_reason[]" id="discontinue_reason[]" class="form-control" size="20" />';
	cellTwo.appendChild(el)

  setdate();
	document.getElementById('transport_yes_id1').style.visibility='hidden';
 }

function removeRow()
{
 // grab the element again!
  var tbl = document.getElementById('transportTable');
  // grab the length!
  var lastRow = tbl.rows.length;
  // delete the last row if there is more than one row!
  if (lastRow > 2) tbl.deleteRow(lastRow - 1);
}

function call_discon(id)
{
var val='hostel_discontinue['+id+']';
var id1=id+1;

if(document.getElementById(val).checked==true)
{
document.getElementById('discontinu_span_'+id).style.visibility='visible';
document.getElementById('join_reason_span_'+id1).innerHTML='<select name="join_reason[]" id="join_reason[]" class="form-control"  ><option value="Rejoin">Rejoin</option></select>';
}
else
{
document.getElementById('discontinu_span_'+id).style.visibility='hidden';
document.getElementById('join_reason_span_'+id1).innerHTML='<select name="join_reason[]" id="join_reason[]" class="form-control"  ><option value="Shifting">Shifting</option></select>';
}
}

function setdate()
{
var from_month=document.getElementsByName('to_month[]');
var to_month=document.getElementsByName('to_month[]');
for(var i=0;i<to_month.length;i++)
{
var frange="#from_month_"+i;
var trange="#to_month_"+i;
$( frange ).datepicker( "remove" );
$( trange ).datepicker( "remove" );
$( trange ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0   });
$(frange ).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0  });
}
}

function setdate_old()
{
var from_month=document.getElementsByName('to_month[]');
var to_month=document.getElementsByName('to_month[]');
for(var i=0;i<to_month.length;i++)
{
var frange="#from_month_"+i;
var trange="#to_month_"+i;
$( frange ).datepicker( "destroy" );
$( trange ).datepicker( "destroy" );
if((i+1)==to_month.length)
{
    $( trange ).datepicker({
      yearRange: "c-3:c+3",
      changeMonth: true,
      changeYear: true,
      numberOfMonths: 1,
      onClose: function( selectedDate ) {
        $( frange ).datepicker( "option", "maxDate", selectedDate );
      }
    });
    $(frange ).datepicker({
      yearRange: "c-3:c+3",
      changeMonth: true,
      changeYear: true,
      numberOfMonths: 1,
      onClose: function( selectedDate ) {
        $( trange ).datepicker( "option", "minDate", selectedDate );
      }
    });

    if(from_month[i].value)
      $( trange ).datepicker(  "option", "minDate", from_month[i].value );
    if(to_month[i].value)
        $( frange ).datepicker(  "option", "maxDate", to_month[i].value );

    if(i>0)
    {
      if(to_month[i-1].value)
      $( frange ).datepicker( "option", "minDate", to_month[i-1].value );
    }
}
}
}
