jQuery(document).ready(function($) {
    $('#custom-export-btn').on('click', function(e) {
        e.preventDefault();

        // Show loader
        $(this).addClass('loading');

        $.ajax({
            url: customExport.ajax_url,
            type: 'POST',
            data: {
                action: 'custom_export_action',
                nonce: customExport.nonce
            },
            success: function(response) {
                // Hide loader
                $('#custom-export-btn').removeClass('loading');

                if (response.success) {
                    var blob = new Blob([response.data], { type: 'text/csv;charset=utf-8;' });
                    var link = document.createElement("a");
                    var url = URL.createObjectURL(blob);
                    link.setAttribute("href", url);
                    link.setAttribute("download", "custom_post_export.csv");
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                } else {
                    alert('Export failed. Please try again.');
                }
            },
            error: function() {
                // Hide loader
                $('#custom-export-btn').removeClass('loading');
                alert('Export failed. Please try again.');
            }
        });
    });
});
