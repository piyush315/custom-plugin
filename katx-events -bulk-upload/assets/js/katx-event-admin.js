jQuery(window).load(function(){
    addWysiwygTitle();
});

function addWysiwygTitle() {
    jQuery('.post-type-event-management #wp-content-editor-tools').prepend('<div class="acf-label"><h3 style="font-weight:bold;">Description</h3></div>')
}