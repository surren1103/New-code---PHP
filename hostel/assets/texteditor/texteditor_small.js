tinymce.init({
	selector: ".rte-small",
    theme: "modern",
    statusbar: false,
    plugins: [
        "advlist autolink lists link image charmap print preview hr anchor pagebreak",
        "searchreplace wordcount visualblocks visualchars code fullscreen",
        "insertdatetime media nonbreaking save table contextmenu directionality",
        "template paste textcolor colorpicker textpattern"
    ],
    toolbar1: "styleselect | bold italic | alignleft aligncenter alignright alignjustify  ",
    toolbar2: "bullist numlist | forecolor backcolor emoticons | link image image_resize code fullscreen", 
	menubar: false,
    toolbar_items_size: 'small' ,
	 valid_elements : '*[*]', 
	 setup: function(editor) {
         editor.addButton('image_resize', {
         title : 'Img Resize',
         image : 'assets/texteditor/skins/lightgray/img/resize.png',
         onclick : function() {
			tinyMCE.get('rte-small').setContent(tinyMCE.get('rte-small').getContent().replace(/ height="55" width="55"/gi,""));
			tinyMCE.get('rte-small').setContent(tinyMCE.get('rte-small').getContent().replace(/ width="55" height="55"/gi,""));
         }
        }); 		
    }
});