jQuery(window).load(function(){
    addMobilePattern();
    telegramSessionApi();
});

function addMobilePattern() {
    jQuery( '#mobile_validation input' ).attr('pattern','[7-9]{1}[0-9]{9}');
}

function telegramSessionApi() {
    if ( 0 < jQuery( '#telegram_session_key' ).length ) {
        let originalLinkText = 'Get Telegram Token';
        let originalButtonText = 'Submit OTP';

        jQuery( '#telegram_session_key' ).append( '<a href="javascript:void(0);" id="telegram_user_auth">'+originalLinkText+'</a>' );

        jQuery( document ).on( 'click', '#telegram_user_auth', function() {

            // Check if telegram oauth is enabled. If its enabled then get the telegram oauth password.
            let telegramOauthPassword = '';
            if (
                0 < jQuery( '#telegram_oauth_enabled' ).length
                && 0 < jQuery( '#telegram_two_oauth_password' ).length
            ) {
                let telegram_oauth_enabled = acf.getField(jQuery( '#telegram_oauth_enabled' ).attr('data-key')).val();
                telegramOauthPassword = acf.getField(jQuery( '#telegram_two_oauth_password' ).attr('data-key')).val();

                if (
                    false !== telegram_oauth_enabled
                    && (
                        '' === telegramOauthPassword
                        || null === telegramOauthPassword
                    )
                ) {
                    alert('Telegram Two-factor authentication password is required!');
                    return false;
                }
            }

            jQuery( '.telegram_otp_container' ).remove();
            let $this = jQuery(this);
            $this.text('Fetching OTP...');
            if (
                'undefined' !== typeof user_details
                && 'undefined' !== typeof user_details.phone_number
                && '' !== user_details.phone_number
            ) {
                let jsonData = {action: 'get_telegram_auth', phone_number: user_details.phone_number,mentor_id:user_details.mentor_id, api_key: user_details.api_key, telegram_oauth_password: telegramOauthPassword};
                jQuery.ajax(
                    {
                        method: "POST",
                        url: ajaxurl,
                        data: jsonData
                    }
                ).done(
                    function( response ) {
                        console.log('success');
                        console.log(response);
                        $this.text(originalLinkText);
                        $this.remove();
                        if ( true === response.success ) {
                            jQuery( '#telegram_session_key' ).append( '<div class="telegram_otp_container"><input type="text" id="telegram_otp" placeholder="Enter OTP"/><span id="telegram_submit_otp">'+originalButtonText+'</span></div>' );
                        }
                    }
                ).fail(
                    function (jqXHR, textStatus) {
                        console.log('fail');
                        console.log(jqXHR);
                        console.log(textStatus);
                });
            } else {
                alert( 'Please save your Mobile Number First!' );
            }
        } );

        jQuery( document ).on( 'click', '#telegram_submit_otp', function() {
            let $this = jQuery(this);
            let otpValue = jQuery('#telegram_otp').val();
            if ( '' !== otpValue ) {
                $this.text('Fetching Telegram Token...');
                if (
                    'undefined' !== typeof user_details
                    && 'undefined' !== typeof user_details.phone_number
                    && '' !== user_details.phone_number
                ) {
                    let jsonData = {action: 'get_telegram_session_key', phone_code: otpValue,mentor_id:user_details.mentor_id};
                    jQuery.ajax(
                        {
                            method: "POST",
                            url: ajaxurl,
                            data: jsonData
                        }
                    ).done(
                        function( response ) {
                            console.log('success');
                            console.log(response);
                            $this.text(originalButtonText);
                            if ( true === response.success ) {
                                jQuery( '#telegram_session_key input' ).val( response.telegram_session_key );
                                jQuery('#telegram_user_auth').remove();
                                jQuery('.telegram_otp_container').remove();
                                alert('Success');
                            }
                        }
                    ).fail(
                        function (jqXHR, textStatus) {
                            console.log('fail');
                            console.log(jqXHR);
                            console.log(textStatus);
                    });
                } else {
                    alert( 'Please save your Mobile Number First!' );
                }
            } else {
                alert('Please Enter Telegram OTP');
            }
        } );
    }
}