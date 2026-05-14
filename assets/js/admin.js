jQuery(document).ready(function($) {
    $('#fif_upload_image').on('click', function(e) {
        e.preventDefault();
        
        var frame = wp.media({
            title: 'Select Default Fallback Image',
            button: { text: 'Use this image' },
            multiple: false
        });

        frame.on('select', function() {
            var attachment = frame.state().get('selection').first().toJSON();
            $('#fif_default_image_id').val(attachment.id);
            
            $('#fif_image_preview').html('<img src="' + attachment.url + '" style="max-width:300px; height:auto;">');
            $('#fif_remove_image').show();
        });

        frame.open();
    });

    $('#fif_remove_image').on('click', function() {
        $('#fif_default_image_id').val('');
        $('#fif_image_preview').html('');
        $(this).hide();
    });
});