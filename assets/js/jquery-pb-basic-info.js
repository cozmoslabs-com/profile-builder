// Installs and activates, activates or deactivates a recommended plugin on the Basic Information page
jQuery(document).ready(function() {

    // Remember each button's label so it can be restored after an error
    jQuery('.wppb-recommended-plugin-action').each( function() {
        jQuery(this).data( 'label', jQuery(this).text() );
    });

    jQuery('.wppb-recommended-plugin-action').on('click', function () {

        var $button  = jQuery(this);
        var $bottom  = $button.closest('.plugin-card-bottom');
        var $spinner = $bottom.find('.spinner');
        var $message = $bottom.find('.wppb-recommended-plugin-message');
        var action   = $button.data('action');

        if( $button.prop('disabled') || !action || typeof wppb_recommended_plugins === 'undefined' )
            return;

        $button.prop('disabled', true).text( wppb_recommended_plugins.working[action] );
        $spinner.addClass('is-active');

        jQuery.post( wppb_recommended_plugins.ajaxurl, {
            action        : 'wppb_recommended_plugin_action',
            nonce         : wppb_recommended_plugins.nonce,
            plugin        : $button.data('plugin'),
            plugin_action : action
        }).done( function( response ) {

            // Reload so the page shows the new state and the plugin can run its own first-run redirect
            if( response && response.success ) {
                window.location.reload();
                return;
            }

            wppb_recommended_plugin_error( $button, $spinner, $message, response && response.data ? response.data : {} );

        }).fail( function( xhr ) {

            wppb_recommended_plugin_error( $button, $spinner, $message, xhr.responseJSON && xhr.responseJSON.data ? xhr.responseJSON.data : {} );

        });

    });

    function wppb_recommended_plugin_error( $button, $spinner, $message, data ) {

        $spinner.removeClass('is-active');
        $button.prop('disabled', false).text( $button.data('label') );

        $message.siblings('.dashicons').attr( 'class', 'dashicons dashicons-warning wppb-recommended-plugin-error' );
        $message.addClass('wppb-recommended-plugin-error').text( data.message ? data.message : wppb_recommended_plugins.error );

        if( data.plugins_url )
            $message.append( ' ', jQuery('<a>').attr( 'href', data.plugins_url ).text( wppb_recommended_plugins.plugins_link ) );

    }

});
