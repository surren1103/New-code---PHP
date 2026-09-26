tinymce.init({
    selector: "#elm2",
    theme: "modern",
    statusbar: false,
    paste_data_images: true,
    plugins: "paste",
    paste_retain_style_properties: "all",
    paste_webkit_styles: "all",
    paste_merge_formats: false,
     
    plugins: [
                "advlist autolink link image lists charmap print preview hr anchor pagebreak ",
                "searchreplace wordcount visualblocks visualchars code fullscreen insertdatetime media nonbreaking",
                "table contextmenu directionality emoticons template textcolor paste fullpage textcolor colorpicker textpattern"
        ],

        toolbar1: " pagebreak insertfile undo redo  | bold italic underline strikethrough | alignleft aligncenter alignright alignjustify |     styleselect formatselect fontselect fontsizeselect",
        toolbar2: "cut copy paste | searchreplace | bullist numlist | outdent indent blockquote |  link unlink anchor image media code image_resize  | forecolor backcolor",
        toolbar3: "table | hr  | subscript superscript | ltr rtl | charmap | removeformat fullscreen ", 
        toolbar_items_size: 'small', 
valid_elements : '*[*]',

    content_css: "assets/texteditor/rte_style.css",
    style_formats: texteditor_style,
    
	 setup: function(editor) {
        editor.addButton('image_resize', {
         title : 'Img Resize',
         image : 'assets/texteditor/skins/lightgray/img/resize.png',
         onclick : function() {
			tinyMCE.get('elm2').setContent(tinyMCE.get('elm2').getContent().replace(/ height="55" width="55"/gi,""));
			tinyMCE.get('elm2').setContent(tinyMCE.get('elm2').getContent().replace(/ width="55" height="55"/gi,""));
         }
        });
	editor.on('keyup', function(e) { 
            resetnoAction();
        });
	editor.on('FullscreenStateChanged', function(e) {  
	 	 var elm2="elm2_ifr";
		 if(e.state==true) 
		 $('iframe#'+elm2).contents().find('body#tinymce').addClass('editorresize'); 
		 else 
		 $('iframe#'+elm2).contents().find('body#tinymce').removeClass('editorresize'); 
      });	
		
    }
	


});
 
 