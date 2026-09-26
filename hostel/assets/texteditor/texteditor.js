tinymce.init({
    selector: "#elm2",
    theme: "modern",
    statusbar: false,
    paste_data_images: true,
    plugins: [
        "advlist autolink lists link image charmap print preview hr anchor pagebreak",
        "searchreplace wordcount visualblocks visualchars code fullscreen",
        "insertdatetime media nonbreaking save table contextmenu directionality",
        "emoticons template paste textcolor colorpicker textpattern"
    ],
    toolbar1: "bold italic | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | insertfile undo redo  | link image media image_resize | styleselect | forecolor backcolor fullscreen",
         valid_elements : '*[*]', 
	 setup: function(editor) {
         editor.addButton('image_resize', {
         title : 'Img Resize',
         image : 'assets/texteditor/skins/lightgray/img/resize.png',
         onclick : function() {
			tinyMCE.get('elm2').setContent(tinyMCE.get('elm2').getContent().replace(/ height="55" width="55"/gi,""));
			tinyMCE.get('elm2').setContent(tinyMCE.get('elm2').getContent().replace(/ width="55" height="55"/gi,""));
         }
        });

        editor.on('change', function(e) {
            callrteresize("elm2")
        });
		editor.on('keyup', function(e) {
            callrteresize("elm2");
            resetnoAction();
        });
		editor.on('load', function(e) {
            callrteresize("elm2")
        });
		editor.on('click', function(e) {
            callrteresize("elm2")
        });
				
		 editor.on('FullscreenStateChanged', function(e) {  
			
 var elm2="elm2_ifr";
	if(e.state==true)
{
	var mceheight=(window.innerHeight-50)+"px";
       document.getElementById(elm2).style.width="60%";
       document.getElementById(elm2).style.margin="2% 25% 1% 15%";
}

	else
{
	var mceheight="350px"; 
       document.getElementById(elm2).style.width="75%";
       document.getElementById(elm2).style.margin="2% 15% 1% 9%";
}
	var mcecols = document.getElementsByClassName("mce-edit-area");
    for(i=0; i<mcecols.length; i++) {
      mcecols[i].style.height = mceheight;
    }
	  callrteresize("elm2");
	
          });
    }
	


});

function callrteresize(elem)
{ 
elem+='_ifr';  
var the_height=document.getElementById(elem).contentWindow.document.body.scrollHeight;
document.getElementById(elem).style.height=(the_height+50)+'px'; 
}
 