jQuery(window).load(function(){
    disclaimerInputChanges();
    disclaimerValidations();
});

function disclaimerInputChanges(){
    jQuery( '#disclaimer_status select' ).change(function(){
        disclaimerValidations();
    });
}

function disclaimerValidations() {
    let currentStatus = jQuery( '#disclaimer_status select' ).val();
console.log(currentStatus);
    jQuery( '.status-validation' ).removeAttr('data-required');
    jQuery( '.status-validation' ).removeClass('is-required');
    jQuery( '.status-validation input' ).removeAttr('required');

    jQuery('#resolved_date').removeClass('is-required');
    jQuery('#resolved_date').attr('data-required','');
    jQuery('#resolved_date input').attr('required',false);
    if ( 'Closed' === currentStatus ) {
        jQuery('#resolved_date').addClass('is-required');
        jQuery('#resolved_date').attr('data-required','1');
        jQuery('#resolved_date input').attr('required','required');
    }
}