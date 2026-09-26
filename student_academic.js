function callSearchOption()
{
  var sopt=document.getElementsByName('search_by');
  if(sopt[0].checked==true){
    document.getElementById('rollno_search_span').style.display='block';
    document.getElementById('year_search_span').style.display='none';
    document.getElementById('pending_search_span').style.display='none';
  }
  else if(sopt[1].checked==true){
    document.getElementById('rollno_search_span').style.display='none';
    document.getElementById('year_search_span').style.display='block';
    document.getElementById('pending_search_span').style.display='none';
  }
  else{
    document.getElementById('rollno_search_span').style.display='none';
    document.getElementById('year_search_span').style.display='none';
    document.getElementById('pending_search_span').style.display='block';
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
  url:"student_academic_more.php?search_str="+search_str+"&flag="+flag,
  cache:false,
  success:function(rsponse)
    {
      rsponse_array=rsponse.split("^^^^^")
     $('#sResult_pane').html(rsponse_array[0]);
    $('#form_details_pane').html(rsponse_array[1]);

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
  url:"student_academic_more.php?sid="+sid+"&flag=4",
  cache:false,
  success:function(rsponse)
    {
      $('#form_details_pane').html(rsponse);
    }
  });
  }
}
