$(document).ready(function() { resetCalendar() });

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
  url:"student_acmec_config_more.php?search_str="+search_str+"&flag="+flag,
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
  url:"student_acmec_config_more.php?sid="+sid+"&flag=3",
  cache:false,
  success:function(rsponse)
    {
      $('#form_details_pane').html(rsponse);
      resetCalendar();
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
