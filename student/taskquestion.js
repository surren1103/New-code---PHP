function timeout(flag)
{
$("#question_window").html('<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Timeout...</div>');
if(flag==1)
{
getQuestion(1);
setTimeout("pagereload()",3000);
}
}

function invalid()
{
$("#question_window").html('<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Invalid Link Please Try later...</div>');
setTimeout("pagereload()",3000);
}

function completed()
{
$("#question_window").html('<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Exam</strong> Completed...</div>');
setTimeout("pagereload()",3000);
}

function pagereload()
{
window.location.href="task.php";
}

function openModal()
{
	$('#myModal2').modal('show'); 
}

function closeModal()
{
	$('#myModal2').modal('hide');
}

function autosize(){
  var el = this; 
  setTimeout(function(){
    el.style.cssText = 'height:auto;  line-height: 30px;  padding: 3px 5px;'; 
    el.style.cssText = 'height:' + el.scrollHeight + 'px; line-height: 30px; padding: 3px 5px;';
  },0);
}

var mikExp = /[$\\@\\\#%\^\&\*\(\)\[\]\+\_\{\}\`\~\=\|\/\,\>\<\?\:\;\'\"\-\'0'\'1'\'2'\'3'\'4'\'5'\'6'\'7'\'8'\'9'\!]/;
function docheckalpha(val) {
	
var strPass = val.value;
var strLength = strPass.length;
var lchar = val.value.charAt((strLength) - 1);
if(lchar.search(mikExp) != -1) {
var tst = val.value.substring(0, (strLength) - 1);
val.value = tst;
   }
}

var mikExpln = /[$\\@\\\#%\^\&\*\(\)\[\]\+\_\{\}\`\~\=\|\/\>\<\?\:\;\'\"\!]/;
function docheckalphanum(val) {
	
var strPass = val.value;
var strLength = strPass.length;
var lchar = val.value.charAt((strLength) - 1);
if(lchar.search(mikExpln) != -1) {
var tst = val.value.substring(0, (strLength) - 1);
val.value = tst;
   }
}
function dochecknumeric(xxxxx) { 
    var numval = xxxxx.value
    curphonevar = numval.replace(/[\\A-Za-z!"$%^&+*._={};:'@#~\/<>?|`\]\[]/g,'');
    xxxxx.value =  curphonevar; 
    xxxxx.focus;
}
function docheckfloat(xxxxx) { 
    var numval = xxxxx.value;
    curphonevar = numval.replace(/[\\A-Za-z!"$%^&+*_={};'@#~,\/<>?|`\]\[]/g,'');
    xxxxx.value =  curphonevar; 
    xxxxx.focus;
}



function CheckTimer(){
if(total_seconds <=0){
timeout(1);
document.getElementById("test-time-left").innerHTML='';}
else{
if(total_sseconds<total_seconds)total_seconds=total_sseconds;
total_seconds = total_seconds -1;
var c_hour = parseInt(total_seconds/(60*60))+0;
var c_minutes = parseInt((total_seconds/60)%60)+0;
var c_seconds = parseInt(total_seconds%60)+0;
document.getElementById("test-time-left").innerHTML= PadString(new String(c_hour), 2, '0') + ':' + PadString(new String(c_minutes), 2, '0') + ':' + PadString(new String(c_seconds), 2, '0');
setTimeout("CheckTimer()",999);
}
}
function PadString(source, desiredStringLength, padChar)
{
 var numPadChars = desiredStringLength - source.length;
 if( numPadChars <= 0 )
	 return source;
 var paddedString = '';
 for( var x = 1; x <= numPadChars; x++ )
	 paddedString += padChar;
 return paddedString + source;
}

function getQuestion(ID)
{
$('#submit_status').html('');
if(ID)
{
$('#question_inner_window').html('<div  style="text-align:center;"><img src="img/load.gif"></div>');
var regno=$("#e_regno").val();
var school=$("#e_exam").val();
var student=$("#e_student").val();
var checksum=$("#checksum").val();
$.ajax({
type:"GET",
async: false,
url:"taskquestion.php?id="+ID+"&e_regno="+regno+"&e_exam="+school+"&e_student="+student+"&checksum="+encodeURIComponent(checksum)+"&flag=1",
cache:false,
success:function(responseText)
{
if(responseText=='')
invalid();
else
{
  var obj = JSON.parse(responseText);
	if(obj[0]==1)
	{
		$('#question_window').html(obj[1]);
		$('#next_prev_button').html(obj[2]);
		$('#question_no_list').html(obj[3]);
		$('#question_attend_status').html(obj[4]);
		total_sseconds=obj[5]; 
	    $(".problem_answer").focus();
    	var textarea = document.querySelector('textarea#pa_textarea'); 
	    if(textarea) textarea.addEventListener('keydown', autosize);
	}
	else if(obj[0]=='timeout'){
    	    total_sseconds=obj[5];
        	timeout();
    }
	else if(obj[0]=='completed')
	completed();
	else if(obj[0]==0) 
	invalid();
}
}
});
}
}
function callCompleted()
{
	$('#submit_status').html('');
	$('#question_inner_window').html('<div  style="text-align:center;"><img src="img/load.gif"></div>');
	var school=$("#e_exam").val();
	var regno=$("#e_regno").val();
	var student=$("#e_student").val();
	var checksum=$("#checksum").val();
	closeModal();
	$.ajax({
	type:"GET",
	async: false,
	url:"taskquestion.php?e_exam="+school+"&e_regno="+regno+"&e_student="+student+"&checksum="+encodeURIComponent(checksum)+"&flag=2",
	cache:false,
	success:function(responseText)
	{
	if(responseText=='')
	invalid();
	else
	{
	  var obj = JSON.parse(responseText);
		if(obj[0]==1)
		completed();
		else if(obj[0]==0)
		invalid();
	}
	}
	});
}

function submitAnswer(flag)
{
$('#submit_status').html('');
var problem_answer=document.getElementsByName('problem_answer');
  
var answer='';
if(problem_answer.length>1)
{
for(var a=0;a<problem_answer.length;a++)
{
if(problem_answer[a].checked==true)
{
answer=problem_answer[a].value;
break;
}
}
}
else
{
answer=problem_answer[0].value.trim();
}
 
dataString = $("#form1").serialize();
$('#question_inner_window').html('<div  style="text-align:center;"><img src="img/load.gif"></div>');
if(flag==1){
$.ajax({
type: "POST",
url: "taskquestion.php",
async: false,
data: dataString+"&Save=Save",
success: function(responseText)
{
	if(responseText=='')
	invalid();
	else
	{
	  var obj = JSON.parse(responseText);
		if(obj[0]==1)
		{
			$('#question_window').html(obj[1]);
    		$('#next_prev_button').html(obj[2]);
    		$('#question_no_list').html(obj[3]);
    		$('#question_attend_status').html(obj[4]);
		    total_sseconds=obj[5]; 
	    	$(".problem_answer").focus();
	    	var textarea = document.querySelector('textarea#pa_textarea'); 
		    if(textarea) textarea.addEventListener('keydown', autosize);
		}
		else if(obj[0]=='timeout'){
    	    total_sseconds=obj[5];
        	timeout();
    	}
		else if(obj[0]=='completed')
		completed();
		else if(obj[0]==0)
		invalid();
	}
}
});
}
else if(flag==2){
$.ajax({
type: "POST",
url: "taskquestion.php",
async: false,
data: dataString+"&Save=SaveComplete",
success:function(responseText)
{
    closeModal();
    if(responseText=='')
    invalid();
    else
    {
      var obj = JSON.parse(responseText);
    	if(obj[0]==1)
    	completed();
    	else if(obj[0]==0)
    	invalid();
    }
}
});
}

 
} 

 
function anSelected(id){
    $('.ansOpt').removeClass('active');
    $('#aAns_'+id).addClass('active');
    
}