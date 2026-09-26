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
	var iteration = lastRow-1;
	var row = tbl.insertRow(lastRow);
	row.style.verticalAlign ='top';
	row.style.height ='30px';

	var i=iteration-1;
	var cellTwo = row.insertCell(0);
	cellTwo.innerHTML = iteration;


	var cellTwo = row.insertCell(1);
	cellTwo.innerHTML=' <input name="comp_date[]" id="comp_date_'+i+'" class="form-control calendar" type="text" size="10" maxlength="10" placeholder="dd-mm-yyyy"   />';

	var cellTwo = row.insertCell(2);
	cellTwo.innerHTML='<input name="from_time[]" id="from_time_'+i+'" class="form-control dtime" type="text" size="5" maxlength="5" placeholder="HH:MM" />';

	var cellTwo = row.insertCell(3);
	cellTwo.innerHTML='<input name="to_time[]" id="to_time_'+i+'" class="form-control dtime" type="text" size="5" maxlength="5" placeholder="HH:MM" />';

	var cellTwo = row.insertCell(4);
	cellTwo.innerHTML='<input name="att_date[]" id="att_date_'+i+'" class="form-control calendar" type="text" size="10" maxlength="10" placeholder="dd-mm-yyyy"   />';

	var cellTwo = row.insertCell(5);

	$('#comp_date_'+i).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0  });
	$('#att_date_'+i).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0 });


}


function callDatepicker()
{
  var from_date=document.getElementsByName('comp_date[]');
  for(var i=0;i<from_date.length;i++)
	{
		$('#comp_date_'+i).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0 });
		$('#att_date_'+i).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0 });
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
  url:"staff_compensation_more.php?search_str="+search_str+"&flag="+flag,
  cache:false,
  success:function(rsponse)
    {
      rsponse_array=rsponse.split("^^^^^")
      $('#sResult_pane').html(rsponse_array[0]);
      $('#form_details_pane').html(rsponse_array[1]);
      callDatepicker();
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
  url:"staff_compensation_more.php?sid="+sid+"&flag=4",
  cache:false,
  success:function(rsponse)
    {
      $('#form_details_pane').html(rsponse);
      callDatepicker();
    }
  });
  }
}
