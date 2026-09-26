function callSearchOption()
{
  var sopt=document.getElementsByName('search_by');
  if(sopt[0].checked==true){
    document.getElementById('batch_search_span').style.display='block';
    document.getElementById('year_search_span').style.display='none';
  }
  else{
    document.getElementById('batch_search_span').style.display='none';
    document.getElementById('year_search_span').style.display='block';
  }
}

$(function() {
  $( "#catalog" ).accordion();
  $( "#catalog li" ).draggable({
    appendTo: "body",
    helper: "clone"
  });
  $( "#cart ol" ).droppable({
    activeClass: "ui-state-default",
    hoverClass: "ui-state-hover",
    accept: ":not(.ui-sortable-helper)",
    drop: function( event, ui ) {
      $( this ).find( ".placeholder" ).remove();
      var lilen=$( "ol li" ).length;
      var text_1=ui.draggable.text()+"&nbsp;<img src='img/close.png' onclick='call_remove("+lilen+")' />";
      $( "<li></li>" ).html( text_1 ).appendTo( this );
        $("ol li:last-child").attr("id",lilen);

    }
  }).sortable({
    items: "li:not(.placeholder)",
    sort: function() {
      // gets added unintentionally by droppable interacting with sortable
      // using connectWithSortable fixes this, but doesn't allow you to customize active/hoverClass options
      $( this ).removeClass( "ui-state-default" );
    }
  });


});


function call_remove(r_li)
{
var lilen=$( "ol li" ).length;
var list_text="";
var i=0,id=0;
$("ol").find('li').each(function(){
if($(this).attr("id")!=r_li)
{
list_text+="<li id="+id+">"+$(this).text()+"<img src='img/close.png' onclick='call_remove("+id+")' /></li>";
id++;
}
   });
   $( "ol" ).html(list_text);
   }

function call_add(ad_name)
{
	 
ad_name=ad_name.replace('<span class="f_list" contenteditable="true">',"");
ad_name=ad_name.replace('</span>',"");


$( "ol" ).find( ".placeholder" ).remove();
var lilen=$( "ol li" ).length;
var text_1=ad_name+"&nbsp;<img src='img/close.png' onclick='call_remove("+lilen+")' />";
$( "<li></li>" ).html( text_1 ).appendTo( "ol" );
$("ol li:last-child").attr("id",lilen);
}

function call_category(id)
{
var label_temp=$("#"+id).val();
var label=label_temp.split(",");
var ad_name='';
for(var l=0;l<label.length;l++)
{

   ad_name=label[l];
  $( "ol" ).find( ".placeholder" ).remove();
var lilen=$( "ol li" ).length;
var text_1=ad_name+"&nbsp;<img src='img/close.png' onclick='call_remove("+lilen+")' />";
$( "<li></li>" ).html( text_1 ).appendTo( "ol" );
$("ol li:last-child").attr("id",lilen);
}

}


function call_export(format)
{
var list_text="";
$("ol").find('li').each(function(){
	list_text+=$(this).text().trim()+",";
});
if(list_text!='Place your fields,' && list_text!='')
{
var course_name=$("#search_course").val();
var search_by_temp=document.getElementsByName('search_by');
if(search_by_temp[0].checked==true){
var search_by=search_by_temp[0].value;
var academic_year=$("#course_batch").val();
}
else {
var search_by=search_by_temp[1].value;
var academic_year=$("#course_year").val();
}
var report_title=$("#report_title").val();
if($("#s_no").is(':checked'))
var s_no=1;
else
var s_no=0;

if($("#s_header").is(':checked'))
var header=1;
else
var header=0;
var discontinue=document.getElementsByName("discontinued");
for(var d=0;d<discontinue.length;d++)
{
if(discontinue[d].checked==true)
{
var discontinued=discontinue[d].value;
break;
}
}


if(format=='xls')
var url="student_profile_export_xls.php?t=ajax&course_name="+course_name+"&search_by="+search_by+"&academic_year="+academic_year+"&list_text="+list_text+"&report_title="+escape(report_title)+"&s_no="+s_no+"&header="+header+"&discontinued="+discontinued+"&flag=1";
else if(format=='box')
var url="student_profile_export_box.php?t=ajax&course_name="+course_name+"&search_by="+search_by+"&academic_year="+academic_year+"&list_text="+list_text+"&report_title="+escape(report_title)+"&s_no="+s_no+"&header="+header+"&discontinued="+discontinued+"&flag=1";
else
var url="student_profile_temp_export_more.php?t=ajax&course_name="+course_name+"&search_by="+search_by+"&academic_year="+academic_year+"&list_text="+list_text+"&report_title="+escape(report_title)+"&s_no="+s_no+"&header="+header+"&discontinued="+discontinued+"&flag=1";
 /****************************** To open new window and pass values*********************/
  window.open(url,'welcome','scrollbars=yes');


}
else
{
$('#report_id').html('<p class="wrong">Please select your fields.');
}


}

function call_clear(){

    $( "ol" ).html('<li class="placeholder">Place your fields</li>');
 
	}
