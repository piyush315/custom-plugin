jQuery(window).load(function(){
    showCourseComments();
    addWysiwygTitle();
});

function showCourseComments() {
    jQuery( document ).on('click', '#get_course_reviews', function(){
        jQuery( '#get_course_reviews .acf-input' ).html(course_data.course_reviews_html);
    });
}

function addWysiwygTitle() {
    jQuery('.post-type-courses #wp-content-editor-tools').prepend('<div class="acf-label"><h3 style="font-weight:bold;">Description</h3></div>')
}
