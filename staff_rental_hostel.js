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
  url:"staff_rental_hostel_more.php?search_str="+search_str+"&flag="+flag,
  cache:false,
  success:function(rsponse)
    {
      rsponse_array=rsponse.split("^^^^^")
      $('#sResult_pane').html(rsponse_array[0]);
      $('#form_details_pane').html(rsponse_array[1]);
      setdate();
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
  url:"staff_rental_hostel_more.php?sid="+sid+"&flag=4",
  cache:false,
  success:function(rsponse)
    {
      $('#form_details_pane').html(rsponse);
      setdate();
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


	var val='hostel_discontinue['+(id-1)+']';
	if(document.getElementById(val).checked==true)
	var dtxt='<select name="join_reason[]" id="join_reason[]" class="form-control"   ><option value="Rejoin">Rejoin</option></select>';
	else
	var dtxt='<select name="join_reason[]" id="join_reason[]" class="form-control"   ><option value="Shifting">Shifting</option></select>';


     var cellTwo = row.insertCell(0);
	cellTwo.innerHTML ='<select name="stay_type[]" id="stay_type[]" class="form-control" style="width:90px;" onchange="callStayType(this.value,'+id+')"> <option value="Hostel">Hostel</option> <option value="Quarters">Quarters</option> </select><span style="display:none;"><span id="join_reason_span_'+id+'">'+dtxt+'</span></span>';

	var cellTwo = row.insertCell(1);
	cellTwo.innerHTML = '<input  name="rental_fee['+id+']"  id="rental_fee['+id+']" type="checkbox" value="1" />';


	var cellTwo = row.insertCell(2);
	cellTwo.innerHTML ='<select name="block_no[]" id="block_no_'+id+'" class="form-control"   onchange="CallHostelDetail(this.value , '+id+')">'+unescape(document.getElementById('blockname_details').value);



	var cellTwo = row.insertCell(3);
	cellTwo.id = 'room_no_span_'+id ;
	cellTwo.innerHTML = '<select name="room_no[]" id="room_no[]" class="form-control"  ><option value="">---Select---</option> </select>';




	var cellTwo = row.insertCell(4);
	cellTwo.innerHTML = '<input name="from_month[]" id="from_month_'+id+'" class="form-control calendar" size="10" readonly >';

	var cellTwo = row.insertCell(5);
	cellTwo.innerHTML = '<input name="to_month[]" id="to_month_'+id+'" class="form-control calendar" size="10" readonly >';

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

function callStayType(sval,id)
{
	var block_no=document.getElementsByName('block_no[]');
	var room_no=document.getElementsByName('room_no[]');
	block_no[id].value="";
	room_no[id].value="";
	if(sval=='Quarters')
	{
		$('#block_no_'+id+' .bcat_hostel').css("display","none");
		$('#block_no_'+id+' .bcat_quarters').css("display","block");
	}
	else
	{
		$('#block_no_'+id+' .bcat_hostel').css("display","block");
		$('#block_no_'+id+' .bcat_quarters').css("display","none");
	}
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
$( trange ).datepicker({ format: "mm-yyyy", minViewMode: 1,  autoclose: 1 });
$(frange ).datepicker({format: "mm-yyyy", minViewMode: 1, autoclose: 1 });
}
}
