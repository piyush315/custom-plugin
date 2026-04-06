jQuery(window).load(function(){
    disableQuestionTitle();
    showOldQuestions();
    showNewQuestions();
    removePublishAndCommentButtons();
    removeCommentRedis();
    checkNewQuestions();
});

function disableQuestionTitle() {
    if ( 0 < jQuery('#title').length ) {
        jQuery('#title').attr('readonly', true);
    }
}

function showNewQuestions() {
    let newQuestions = '';
    if ( 'undefined' !== typeof posts_data && 0 < posts_data.new_posts_ids.length ) {
        newQuestions = '<div style="text-align: center;font-size: 16px;font-weight: bold;margin-bottom: 20px;">You have new Questions!<br>';
        jQuery.each(posts_data.new_posts_ids, function(key,val){
            newQuestions = newQuestions + '<a target="_blank" href="'+posts_data.adminurl+'post='+val+'&action=edit">Click to View</a> | ';
        });
        newQuestions = newQuestions + '</div>';
        jQuery( '.wrap' ).prepend(newQuestions);
    }
}

function showOldQuestions() {
    let newQuestions = '';
    if ( 'undefined' !== typeof posts_data && 0 < posts_data.old_posts_ids.length ) {
        newQuestions = '<div style="text-align: center;font-size: 16px;font-weight: bold;margin-bottom: 20px;">You have new Comments on previousQuestions!<br>';
        jQuery.each(posts_data.old_posts_ids, function(key,val){
            newQuestions = newQuestions + '<a target="_blank" href="'+posts_data.adminurl+'post='+val+'&action=edit">Click to View</a> | ';
        });
        newQuestions = newQuestions + '</div>';
        jQuery( '.wrap' ).prepend(newQuestions);
    }
}

function removePublishAndCommentButtons() {
    if ( 'undefined' !== typeof posts_data && '1' === posts_data.is_question_closed ) {
        jQuery( '#publish' ).remove();
        jQuery( '#add-new-comment' ).remove();
    }
}

function removeCommentRedis() {
    jQuery(document).on( 'click', '.delete_comment', function(){
        let $this = jQuery(this);
        let commentId = $this.attr('data-comment-id');
        let postId = $this.attr('data-post-id');
        if ( '' !== commentId ) {
            jQuery.ajax(
                {
                    method: "POST",
                    url: ajaxurl,
                    data: { comment_id: commentId, post_id: postId, action: 'remove_comment_redis' }
                }
            ).done(
                function( response ) {
                    $this.remove();
                }
            );
        }
    } );
}

function checkNewQuestions() {

    if ( 0 < jQuery( '#question_status' ).length ) {
        jQuery.ajax(
            {
                method: "POST",
                url: ajaxurl,
                data: { action: 'check_new_question_before_question_submit' }
            }
        ).done(
            function( response ) {
                console.log( 'success' );
            }
        );
    }

    // var isSubmit = false;
    // jQuery(document).on('submit','#post',function(){
    //     var $thisform = jQuery(this);
    //     if ( false === isSubmit ) {
    //         isSubmit = true;
    //         jQuery.ajax(
    //             {
    //                 method: "POST",
    //                 url: ajaxurl,
    //                 data: { action: 'check_new_question_before_question_submit' }
    //             }
    //         ).done(
    //             function( response ) {
    //                 location.reload();
    //             }
    //         );
    //     }
    //     return false;
    // });
}