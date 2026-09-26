var Script = function () {

    $.validator.setDefaults({
       // submitHandler: function() { alert("submitted!"); }
    });

    $().ready(function() {
        // validate the comment form when it is submitted
        $("#commentForm").validate();
		
		  $("#fm_validation").validate();
		  $("#fm_validation1").validate();
		  $("#fm_validation2").validate();
		  

        // validate signup form on keyup and submit
        $("#signupForm").validate({
            rules: {
                firstname: "required",
                lastname: "required",
                username: {
                    required: true,
                    minlength: 2
                },
                password: {
                    required: true,
                    minlength: 5
                },
                confirm_password: {
                    required: true,
                    minlength: 5,
                    equalTo: "#password"
                },
                email: {
                    required: true,
                    email: true
                },
                topic: {
                    required: "#newsletter:checked",
                    minlength: 2
                },
                agree: "required"
            },
            messages: {
                firstname: "Please enter your firstname",
                lastname: "Please enter your lastname",
                username: {
                    required: "Please enter a username",
                    minlength: "Your username must consist of at least 2 characters"
                },
                password: {
                    required: "Please provide a password",
                    minlength: "Your password must be at least 5 characters long"
                },
                confirm_password: {
                    required: "Please provide a password",
                    minlength: "Your password must be at least 5 characters long",
                    equalTo: "Please enter the same password as above"
                },
                email: "Please enter a valid email address",
                agree: "Please accept our policy"
            }
        });

        // propose username by combining first- and lastname
        $("#username").focus(function() {
            var firstname = $("#firstname").val();
            var lastname = $("#lastname").val();
            if(firstname && lastname && !this.value) {
                this.value = firstname + "." + lastname;
            }
        });

        //code to hide topic selection, disable for demo
        var newsletter = $("#newsletter");
        // newsletter topics are optional, hide at first
        var inital = newsletter.is(":checked");
        var topics = $("#newsletter_topics")[inital ? "removeClass" : "addClass"]("gray");
        var topicInputs = topics.find("input").attr("disabled", !inital);
        // show when newsletter is checked
        newsletter.click(function() {
            topics[this.checked ? "removeClass" : "addClass"]("gray");
            topicInputs.attr("disabled", !this.checked);
        });
    });


}();


/*****************************Character**********************************/
<!-- Begin
var mikExp = /[$\\@\\\#%\^\&\*\(\)\[\]\+\_\{\}\`\~\=\|\/\,\>\<\?\:\;\'\"\-\'0'\'1'\'2'\'3'\'4'\'5'\'6'\'7'\'8'\'9'\!]/;
function dodacheck(val) {
	
var strPass = val.value;
var strLength = strPass.length;
var lchar = val.value.charAt((strLength) - 1);
if(lchar.search(mikExp) != -1) {
var tst = val.value.substring(0, (strLength) - 1);
val.value = tst;
   }
}

var mikExpln = /[$\\@\\\#%\^\&\*\(\)\[\]\+\_\{\}\`\~\=\|\/\>\<\?\:\;\'\"\!]/;
function dodacheckalphanum(val) {
	
var strPass = val.value;
var strLength = strPass.length;
var lchar = val.value.charAt((strLength) - 1);
if(lchar.search(mikExpln) != -1) {
var tst = val.value.substring(0, (strLength) - 1);
val.value = tst;
   }
}

function FileUploadStatus(id) {

var form=document.getElementById(id);
var inputs = form.getElementsByTagName('input');
var sizeinbytes =0;
for (var i = 0; i < inputs.length; i++)
{
if(inputs[i].type=='file')
{
var fc=document.getElementById(inputs[i].id);	
for(var j=0;j<fc.files.length;j++)
sizeinbytes+= fc.files[j].size;
}
}
if(sizeinbytes>0)
{
fSize = sizeinbytes;  
var size=(Math.round(fSize*100)/100);
FileUploadProcess(size); 
}
return true;
}
function FileUploadProcess(size) 
{
var average = 0,
index = 0,
iterations1=size;

	var xhr = new XMLHttpRequest(),
	url = '?cache=' + Math.floor( Math.random() * 10000 ),
	data = getRandomString( 1 ),
	startTime,
	speed = 0;
	xhr.onreadystatechange = function ( event ) {
		if( xhr.readyState == 4 ) {
		speed = Math.round( 1024 / ( ( new Date() - startTime ) / 1000 ) );
		average == 0 
		? average = speed 
		: average = Math.round( ( average + speed ) / 2 );
		
		//var comp=iterations1-size;
		$("#progressbar_wrapper").fadeIn();
		
		
	};
	};
	xhr.open( 'POST', url, true );
	startTime = new Date();
	xhr.send( data );
	
timer = window.setInterval( checkFileUploadProcess, 1 );
checkFileUploadProcess();
	
function checkFileUploadProcess() {
size=size-average;
var pre=(size/iterations1)*100;
if(pre<=1)
pre=1;
pre=100-pre;
$("#progressbar").css("width",pre+"%");	
if( size<= 0 ) {
	window.clearInterval( timer );
};
};


function getRandomString( sizeInMb ) {
	var chars = "ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789~!@#$%^&*()_+`-=[]\{}|;':,./<>?",
	iterations = sizeInMb * 1024 * 1024, 
	result = '';
	for( var index = 0; index < iterations; index++ ) {
	result += chars.charAt( Math.floor( Math.random() * chars.length ) );
	}; 
	return result;
};
};


/**************** Validation only numbers**********/
function validatenumber(xxxxx) {
     var maintainplus = '';
    var numval = xxxxx.value;
    curphonevar = numval.replace(/[\\A-Za-z!"$%^&+\- *_={};:'@#~,\/<>?|`\]\[]/g,'');
    xxxxx.value = maintainplus + curphonevar;
    var maintainplus = '';
    xxxxx.focus;
}
/**************** Validation only numbers**********/
function validatephone(xxxxx) {
     var maintainplus = '';
    var numval = xxxxx.value
    if ( numval.charAt(0)=='+' ){ var maintainplus = '+';}
    curphonevar = numval.replace(/[\\A-Za-z!"$%^&+*_={};:'@#~,\/<>?|`\]\[]/g,'');
    xxxxx.value = maintainplus + curphonevar;
    var maintainplus = '';
    xxxxx.focus;
}
/**************** Validation only numbers**********/
function validateincome(xxxxx) {
     var maintainplus = '';
    var numval = xxxxx.value
    curphonevar = numval.replace(/[\\A-Za-z!"$%^&+*_={};:'@#~\/<>?|`\]\[]/g,'');
    xxxxx.value = maintainplus + curphonevar;
    var maintainplus = '';
    xxxxx.focus;
}
function validateamount(xxxxx) {
     var maintainplus = '';
    var numval = xxxxx.value;
    curphonevar = numval.replace(/[\\A-Za-z!"$%^&+*_={};'@#~,\/<>?|`\]\[]/g,'');
    xxxxx.value = maintainplus + curphonevar;
    var maintainplus = '';
    xxxxx.focus;
}
/******************NAME**********************/
var mikExp = /[$\\@\\\#%\^\&\*\(\)\[\]\+\_\{\}\`\~\=\|\/\,\>\<\?\:\;\'\"\-\'0'\'1'\'2'\'3'\'4'\'5'\'6'\'7'\'8'\'9'\!]/;
function dodacheck(val) {
	
var strPass = val.value;
var strLength = strPass.length;
var lchar = val.value.charAt((strLength) - 1);
if(lchar.search(mikExp) != -1) {
var tst = val.value.substring(0, (strLength) - 1);
val.value = tst;
   }
}

function validate_required(field)
{
with (field)
{
if (value==null||value=="")
  {
   field.style.background='#FFD9D9';
   field.focus();
   return false;
  }
else {
		return true}
}
}
function validate_required_select(field)
{
if (field.options[field.selectedIndex].value=="")
  {
   field.style.background='#FFD9D9';
   field.focus();
   return false;
  }
else {
		return true}
}
