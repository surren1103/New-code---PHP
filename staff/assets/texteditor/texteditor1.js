tinymce.init({
    selector: "#elm1",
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
                "table contextmenu directionality emoticons template textcolor paste textcolor colorpicker textpattern"
        ],

        toolbar1: "bold italic | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | insertfile undo redo  | link image media image_resize | styleselect | forecolor backcolor fullscreen",
        toolbar_items_size: 'small', 
        valid_elements : '*[*]',

   
    
	 setup: function(editor) {
        editor.addButton('image_resize', {
         title : 'Img Resize',
         image : 'assets/texteditor/skins/lightgray/img/resize.png',
         onclick : function() {
			tinyMCE.get('elm1').setContent(tinyMCE.get('elm1').getContent().replace(/ height="55" width="55"/gi,""));
			tinyMCE.get('elm1').setContent(tinyMCE.get('elm1').getContent().replace(/ width="55" height="55"/gi,""));
         }
        });
	editor.on('keyup', function(e) { 
            resetnoAction();
        });
	editor.on('FullscreenStateChanged', function(e) {  
	 	 var elm1="elm1_ifr";
		 if(e.state==true) 
		 $('iframe#'+elm1).contents().find('body#tinymce').addClass('editorresize'); 
		 else 
		 $('iframe#'+elm1).contents().find('body#tinymce').removeClass('editorresize'); 
      });	
		
    }
	


});
 
 