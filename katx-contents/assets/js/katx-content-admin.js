jQuery(window).load(function(){
    getTotalEngagements();
    showContentComments();
});

function getTotalEngagements() {
    jQuery(document).on( 'click', '.total_engagement', function(){
        let $this = jQuery(this);
        let postId = $this.attr('data-id');
        let engagementType = $this.attr('data-type');
        let postType = $this.attr('data-post');
        if ( '' !== postId ) {
            $this.text('Fetching...');
            jQuery.ajax(
				{
					method: "POST",
					url: ajaxurl,
					data: { post_id: postId, engagement_type: engagementType, post_type: postType, action: 'get_total_engagement_count' }
				}
			).done(
				function( response ) {
					if ( 'undefined' !== typeof response.engagement_type ) {
                        $this.parent().html(response.count + '<span class="total_votes total_engagement" data-id="'+postId+'" data-type="'+engagementType+'" data-post="'+postType+'">Get total ' + engagementType +' </span>');
                    }

                    $this.text('Get total ' + engagementType);
				}
			);
        }
    } );
}

function showContentComments() {
    if ( 'undefined' === typeof content_details ) {
        return;
    }

    if ( null === content_details.postID ) {
        jQuery('#content_comments').hide();
    }

    jQuery(document).on( 'click', '#show_comments_container', function(){
        let $this = jQuery(this);
        $this.text('Loading Comments.....');
        jQuery('.comments_container').removeClass('katx_no_display');
        getAllComments();
    });
    jQuery(document).on( 'click', '#add_new_comment', function(){
        let $this = jQuery(this);
        if (
            'undefined' !== typeof tinymce
            && 'undefined' !== typeof tinymce.get
        ) {
            let commentContent = tinymce.get('mycustomcontenteditor').getContent();
            if ( '' !== commentContent ) {
                $this.text('Posting Comment.....');
                addNewComment(commentContent);
            }
        }
    });
}

function getAllComments() {
    var settings = {
        "url": content_details.allCommentsEndpoint + content_details.postID,
        "method": "GET",
        "timeout": 0,
    };

    let comments = [];
      
    jQuery.ajax(settings).done(function (response) {
        if (
            'undefined' !== typeof response.success
            && 'undefined' !== typeof response.data
            && true === response.success
            && 0 < response.data.length
        ) {
            jQuery('#show_comments_container').hide();
            comments = response.data;
            let allComments   = comments.map(singleComment => '<tr id="comment-206" class="comment byuser comment-author-mentor3 bypostauthor even thread-even depth-1 approved"><td class="comment column-comment has-row-actions column-primary" data-colname="Comment"><p>'+ singleComment.comment +' – <b style="color:purple">By '+ singleComment.username +'</b> at '+ singleComment.createdAt +' </p></td></tr>').join('');
            let fullCommentsHtml = '<table class="widefat fixed striped table-view-list comments wp-list-table comments-box" style=""><tbody id="the-comment-list">'+allComments+'</tbody></table>';
            jQuery('.all_comments').html(fullCommentsHtml);
        } else {
            jQuery('#show_comments_container').hide();
            alert('No Comments!');
        }
    }).fail(function (response) {
        jQuery('#show_comments_container').text('Show Comments');
        alert('Some error occured! Please try again later.');
    });
}

function addNewComment(commentContent){
    var settings = {
        "url": content_details.singleCommentsEndpoint,
        "method": "POST",
        "timeout": 0,
        "headers": {
          "Authorization": "12345",
          "Content-Type": "application/json"
        },
        "data": JSON.stringify({
          "contentId": parseInt( content_details.postID ),
          "mentorName": content_details.mentorName,
          "mentorId": parseInt( content_details.mentorId ),
          "mentorProfileImage": content_details.mentorImage,
          "comment": commentContent,
          "commentBy": "Mentor"
        }),
      };
      
      jQuery.ajax(settings).done(function (response) {
        if (
            'undefined' !== typeof response.success
            && 'undefined' !== typeof response.data
            && true === response.success
        ) {
            tinymce.get('mycustomcontenteditor').setContent('');
            getAllComments();
            jQuery('#add_new_comment').text('Add New Comment');
        } else {
            alert('Some error occured! Please try again later.');
            jQuery('#add_new_comment').text('Add New Comment');
        }
      }).fail(function (response) {
        alert('Some error occured! Please try again later.');
        jQuery('#add_new_comment').text('Add New Comment');
    });
}