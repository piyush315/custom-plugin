jQuery(window).load(function(){
    getActiveSubscriptionCount();
});

function getActiveSubscriptionCount() {
    jQuery(document).on( 'click', '.active_subscription_count', function(){
        let $this = jQuery(this);
        let postId = $this.attr('data-id');
        if ( '' !== postId ) {
            $this.text('Fetching...');
            jQuery.ajax(
				{
					method: "POST",
					url: ajaxurl,
					data: { post_id: postId, action: 'get_active_subscription_count' }
				}
			).done(
				function( response ) {
					if ( 'undefined' !== typeof response.active_subscription_count ) {
                        $this.parent().html(response.active_subscription_count + '<span class="total_votes active_subscription_count" data-id="'+postId+'">Get subscription count</span>');
                    }

                    $this.text('Get subscription count');
				}
			);
        }
    } );
}