$(document).ready(function() { resetCalendar() });

function call_course_name()
{
var a_year=$("#a_year").val();
var course_name=$("#course_name").val();
$("#degree_span").html('<select name="degree_name" id="degree_name" class="form-control" required><option value="">--Select one--</option></select>');
if(a_year && course_name)
{
$.ajax({
type:"GET",
url:"student_profile_add_more.php?a_year="+a_year+"&course_name="+course_name+"&flag=1",
cache:false,
success:function(rsponse)
  {
   $('#degree_span').html(rsponse);
  }
});
}
}

function call_scholarship_type()
{
    if(document.getElementById("scholar_ship").checked==true)
    {
      $("#sc_type").css("display","block");
      if((document.getElementById("c_sship1").checked==true || document.getElementById("c_sship2").checked==true) && document.getElementById("first_graduate").checked==true)
      document.getElementById("first_graduate").checked=false
    }
    else
      $("#sc_type").css("display","none");
}
//////////////////////////Academic Row Add//////////////////////////
function addNewRow()
{
	var tbl = document.getElementById('markSheetTable');
	var lastRow = tbl.rows.length;
	var iteration = lastRow;
	var row = tbl.insertRow(lastRow);
	row.style.verticalAlign ='top';
	row.style.height ='30px';

	var i=iteration-1;
	var cellTwo = row.insertCell(0);
	cellTwo.innerHTML = iteration;

  var cellTwo = row.insertCell(1);
cellTwo.innerHTML='<select name="prgm_name[]" id="prgm_name[]" class="form-control"><option value="">--Select--</option><option value="X">10th</option><option value="XII">12th</option><option value="NEET">NEET</option><option value="U.G">U.G</option><option value="P.G">P.G</option><option value="Other">Other</option> </select>';

  var cellTwo = row.insertCell(2);
cellTwo.innerHTML='<input name="pgm_board[]" id="pgm_board[]" class="form-control" type="text"  maxlength="155" />';

	var cellTwo = row.insertCell(3);
	var el = document.createElement('input');
	el.type = 'text';
	el.className = 'form-control';
	el.name = 'creg_no[]';
	el.id = 'creg_no[]';
	el.maxLength=70;
	cellTwo.appendChild(el);

  var cellTwo = row.insertCell(4);
  cellTwo.innerHTML='<input name="passed_out[]" id="passed_out[]" placeholder="YYYY" class="form-control" type="text"  maxlength="4" />';


	var cellTwo = row.insertCell(5);
	var el = document.createElement('input');
	el.type = 'text';
	el.className = 'form-control';
	el.name = 'ctotal[]';
	el.id = 'ctotal[]';
	el.maxLength=5;
	cellTwo.appendChild(el);

}
function msRemoveRow(id)
{
  var tbl = document.getElementById('markSheetTable');
  var r=confirm("Confirm to remove!");
  if (r==true)
	tbl.deleteRow(id);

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
function call_acmec_sship()
{
  if(document.getElementById('acmec_scholorship').checked==true)
    document.getElementById('acmecsch').style.display='block';
  else
    document.getElementById('acmecsch').style.display='none';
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
  url:"student_profile_temp_edit_more.php?search_str="+search_str+"&flag="+flag,
  cache:false,
  success:function(rsponse)
    {
      rsponse_array=rsponse.split("^^^^^")
     $('#sResult_pane').html(rsponse_array[0]);
    $('#form_details_pane').html(rsponse_array[1]);
    resetCalendar();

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
  url:"student_profile_temp_edit_more.php?sid="+sid+"&flag=3",
  cache:false,
  success:function(rsponse)
    {
      $('#form_details_pane').html(rsponse);
      resetCalendar();
    }
  });
  }
}
function getStudentaff(sid)
{
   // alert(sno);
  $(".btn_result").css("color","#000");
  if(sid!='')
  {
   $("#st_"+sid).css("color","#7AB12C");
   $('#form_details_panel').html('<img src="img/loading.gif" width="20" /> Loading...');
  $.ajax({
  type:"GET",
  url:"student_profile_temp_affidavit_more.php?sid="+sid+"&flag=3",
  cache:false,
  success:function(rsponse)
    {
      $('#form_details_panel').html(rsponse);
     // callDatepicker();
    }
  });
  }
}
function resetCalendar()
{
   $('#joined_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
   $('#d_o_b').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
   $('#tf_receipt_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
   $('.rcal').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
}
