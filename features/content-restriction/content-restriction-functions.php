<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

/* Verifies whether the current post or the post with the provided id has any restrictions in place */
function wppb_content_restriction_is_post_restricted( $post_id = null ) {

    //fixes some php warnings with Onfleek theme
    if( is_array( $post_id ) || empty( $post_id ) )
        $post_id = null;

    global $post, $wppb_show_content, $wppb_is_post_restricted_arr;

    // null is deprecated as an array offset in PHP 8.5
    $cache_key = get_current_blog_id() . '|' . ( is_null( $post_id ) ? '' : $post_id );

    // If we have a cached result, return it
    if( isset( $wppb_is_post_restricted_arr[$cache_key] ) ) {
        return $wppb_is_post_restricted_arr[$cache_key];
    }

    $post_obj = $post;

    if( ! is_null( $post_id ) ) {
        $post_obj = get_post( $post_id );
    }

    // This filter was added in order to take advantage of the existing functions that hook to the_content and check to see if the post is restricted or not
    $t = apply_filters( 'wppb_content_restriction_post_check', '', $post_obj );

    // Cache the result for further usage
    if( $wppb_show_content === false ) {
        $wppb_is_post_restricted_arr[$cache_key] = true;
    } else {
        $wppb_is_post_restricted_arr[$cache_key] = false;
    }

    return $wppb_is_post_restricted_arr[$cache_key];

}

function wppb_content_restriction_reset_post_restriction_cache() {
    global $wppb_is_post_restricted_arr;

    $wppb_is_post_restricted_arr = array();
}
add_action( 'set_current_user', 'wppb_content_restriction_reset_post_restriction_cache' );

function wppb_content_restriction_check_user_access( $user_status, $user_roles = array(), $user_id = 0 ) {

    $user_roles_without_logged_in_option = apply_filters( 'wppb_content_restriction_enable_user_roles_without_logged_in_option', true );

    if ( empty( $user_status ) && empty( $user_roles ) ) {
        return true;
    }

    if ( $user_status === 'loggedin' || ( $user_roles_without_logged_in_option && ! empty( $user_roles ) ) ) {
        if ( is_user_logged_in() ) {
            if ( ! empty( $user_roles ) ) {
                $user_data = get_userdata( $user_id );

                if ( empty( $user_data ) || empty( $user_data->roles ) ) {
                    return false;
                }

                foreach ( $user_roles as $restricted_role ) {
                    if ( in_array( $restricted_role, $user_data->roles, true ) ) {
                        return true;
                    }
                }

                return false;
            }

            return true;
        }

        return false;
    }

    return true;
}

/**
 * Whether an Elementor fallback template may be rendered to the current viewer.
 *
 * The template id comes from editor-controlled Elementor settings, so a draft or
 * private post is only rendered when it is published or the current user can read it.
 * This keeps a restricted visitor from being shown another user's unpublished page.
 */
function wppb_content_restriction_user_can_view_template( $id ) {
    $id = absint( $id );

    if ( empty( $id ) ) {
        return false;
    }

    if ( 'publish' === get_post_status( $id ) ) {
        return true;
    }

    return current_user_can( 'read_post', $id );
}

function wppb_content_restriction_get_restricted_term_for_post( $post_id ) {

    $post = get_post( $post_id );

    if ( empty( $post ) ) {
        return false;
    }

    $taxonomies = get_object_taxonomies( $post->post_type, 'names' );

    if ( empty( $taxonomies ) ) {
        return false;
    }

    // one query for all taxonomies, unless the restricted post list already primed the post with many others
    update_object_term_cache( array( $post->ID ), $post->post_type );

    $restricted_terms = array();

    foreach ( $taxonomies as $taxonomy ) {
        $terms = get_the_terms( $post, $taxonomy );

        if ( empty( $terms ) || is_wp_error( $terms ) ) {
            continue;
        }

        foreach ( $terms as $term ) {
            if ( wppb_content_restriction_term_has_rules( $term->term_id ) ) {
                $restricted_terms[] = $term;
            }
        }
    }

    if ( count( $restricted_terms ) < 2 ) {
        return empty( $restricted_terms ) ? false : $restricted_terms[0];
    }

    // of several restricted terms the first by name wins, in the database collation's order
    $terms = wp_get_post_terms( $post_id, $taxonomies );

    if ( is_wp_error( $terms ) ) {
        return $restricted_terms[0];
    }

    foreach ( $terms as $term ) {
        if ( wppb_content_restriction_term_has_rules( $term->term_id ) ) {
            return $term;
        }
    }

    return false;
}

function wppb_content_restriction_term_has_rules( $term_id ) {
    $user_status = get_term_meta( $term_id, 'wppb-content-restrict-user-status', true );
    $user_roles  = get_term_meta( $term_id, 'wppb-content-restrict-user-role' );

    return ! empty( $user_status ) || ! empty( $user_roles );
}

function wppb_content_restriction_get_restricted_term_from_query() {

    if ( ! is_category() && ! is_tag() && ! is_tax() ) {
        return false;
    }

    $term = get_queried_object();

    if ( empty( $term ) || empty( $term->term_id ) || empty( $term->taxonomy ) ) {
        return false;
    }

    $user_status = get_term_meta( $term->term_id, 'wppb-content-restrict-user-status', true );
    $user_roles  = get_term_meta( $term->term_id, 'wppb-content-restrict-user-role' );

    if ( empty( $user_status ) && empty( $user_roles ) ) {
        return false;
    }

    return $term;
}

/* Returns the restriction message added by the admin in the settings page or a default message if the first one is missing */
function wppb_get_restriction_content_message( $message_type = '', $post_id = 0 ) {

    $wppb_content_restriction_settings = get_option( 'wppb_content_restriction_settings', 'not_found' );
    $wppb_content_restriction_message  = '';

    if( $message_type == 'logged_out' ) {
        $wppb_content_restriction_message = ( ( $wppb_content_restriction_settings != 'not_found' && ! empty( $wppb_content_restriction_settings['message_logged_out'] ) ) ? $wppb_content_restriction_settings['message_logged_out'] : __( 'You must be logged in to view this content.', 'profile-builder' ) );
    } elseif ( $message_type == 'logged_in' ) {
        $wppb_content_restriction_message = ( ( $wppb_content_restriction_settings != 'not_found' && ! empty( $wppb_content_restriction_settings['message_logged_in'] ) ) ? $wppb_content_restriction_settings['message_logged_in'] : __( 'This content is restricted for your user role.', 'profile-builder' ) );
    } elseif ( $message_type == 'purchasing_restricted' ) {
        $wppb_content_restriction_message = ( ( $wppb_content_restriction_settings != 'not_found' && ! empty( $wppb_content_restriction_settings['purchasing_restricted'] ) ) ? $wppb_content_restriction_settings['purchasing_restricted'] : __( 'This product cannot be purchased by your user role.', 'profile-builder' ) );
    } else {
        $wppb_content_restriction_message = apply_filters( 'wppb_get_restriction_content_message_default', $wppb_content_restriction_message, $message_type, $wppb_content_restriction_settings );
    }

    $custom_message_enabled = get_post_meta( $post_id, 'wppb-content-restrict-messages-enabled', true );

    if( ! empty( $post_id ) && ! empty( $custom_message_enabled ) ) {
        $custom_message = get_post_meta( $post_id, 'wppb-content-restrict-message-' . $message_type, true );

        if( ! empty( $custom_message ) ) {
            $wppb_content_restriction_message = $custom_message;
        }
    }

    return wp_kses_post( $wppb_content_restriction_message );

}

function wppb_get_term_restriction_content_message( $message_type = '', $term_id = 0 ) {

    $wppb_content_restriction_settings = get_option( 'wppb_content_restriction_settings', 'not_found' );
    $wppb_content_restriction_message  = '';

    if( $message_type == 'logged_out' ) {
        $wppb_content_restriction_message = ( ( $wppb_content_restriction_settings != 'not_found' && ! empty( $wppb_content_restriction_settings['message_logged_out'] ) ) ? $wppb_content_restriction_settings['message_logged_out'] : __( 'You must be logged in to view this content.', 'profile-builder' ) );
    } elseif ( $message_type == 'logged_in' ) {
        $wppb_content_restriction_message = ( ( $wppb_content_restriction_settings != 'not_found' && ! empty( $wppb_content_restriction_settings['message_logged_in'] ) ) ? $wppb_content_restriction_settings['message_logged_in'] : __( 'This content is restricted for your user role.', 'profile-builder' ) );
    } else {
        $wppb_content_restriction_message = apply_filters( 'wppb_get_restriction_content_message_default', $wppb_content_restriction_message, $message_type, $wppb_content_restriction_settings );
    }

    $custom_message_enabled = get_term_meta( $term_id, 'wppb-content-restrict-messages-enabled', true );

    if( ! empty( $term_id ) && ! empty( $custom_message_enabled ) ) {
        $custom_message = get_term_meta( $term_id, 'wppb-content-restrict-message-' . $message_type, true );

        if( ! empty( $custom_message ) ) {
            $wppb_content_restriction_message = $custom_message;
        }
    }

    return wp_kses_post( $wppb_content_restriction_message );
}

/* Returns the restriction message with any tags processed */
function wppb_content_restriction_process_content_message( $type, $user_ID, $post_id = 0 ) {

    $message    = wppb_get_restriction_content_message( $type, $post_id );
    $user_info  = get_userdata( $user_ID );
    $message    = wppb_content_restriction_merge_tags( $message, $user_info, $post_id );

    return '<span class="wppb-frontend-restriction-message wppb-content-restriction-message">'. $message .'</span>';

}

function wppb_content_restriction_process_term_content_message( $type, $user_ID, $term_id = 0 ) {

    $message    = wppb_get_term_restriction_content_message( $type, $term_id );
    $user_info  = get_userdata( $user_ID );
    $message    = wppb_content_restriction_merge_term_tags( $message, $user_info, $term_id );

    return '<span class="wppb-frontend-restriction-message wppb-content-restriction-message">'. $message .'</span>';
}

/* Return the restriction message to be displayed to the user. If the current post is not restricted / it was not checked to see if it is restricted an empty string is returned */
function wppb_content_restriction_get_post_message( $post_id = 0 ) {

    global $post, $user_ID, $wppb_show_content;

    if( ! empty( $post_id ) ) {
        $post = get_post( $post_id );
    }

    // If the $wppb_show_content global is different than false then the post is either not restricted or not processed for restriction
    if( $wppb_show_content !== false ) {
        return '';
    }

    if( ! is_user_logged_in() ) {
        $message_type = 'logged_out';
    } else {
        $message_type = 'logged_in';
    }

    $message_type = apply_filters( 'wppb_get_restricted_post_message_type', $message_type );

    $message = wppb_content_restriction_process_content_message( $message_type, $user_ID, $post->ID );

    // Filter the restriction message before returning it
    $message = apply_filters( 'wppb_restriction_message_' . $message_type, $message, $post->post_content, $post, $user_ID );

    return do_shortcode( $message );

}

/* Checks to see if the current post is restricted and if any redirect URLs are in place the user is redirected to the URL with the highest priority */
function wppb_content_restriction_post_redirect() {
    // try not to overwrite $post. Can have side-effects with other plugins.
    global $post;
    $woo_shop_or_post = $post;

    if( function_exists( 'wc_get_page_id' ) ) {//redirect restriction for woocommerce shop page
        if ( !is_singular() && !( is_post_type_archive('product') || is_page(wc_get_page_id('shop')) ) ){
            return;
        }

        if( is_post_type_archive('product') || is_page(wc_get_page_id('shop')) ){
            $woo_shop_or_post = get_post( wc_get_page_id('shop') );
        }
    }
    else {
        if (!is_singular()) {
            return;
        }
    }

    if ( !($woo_shop_or_post instanceof WP_Post) ){
        return;
    }

    $woo_shop_or_post->ID = apply_filters( 'wppb_restricted_post_redirect_post_id', $woo_shop_or_post->ID );

    $redirect_url             = '';
    $post_restriction_type    = get_post_meta( $woo_shop_or_post->ID, 'wppb-content-restrict-type', true );
    $settings                 = get_option( 'wppb_content_restriction_settings', array() );
    $general_restriction_type = ( ! empty( $settings['restrict_type'] ) ? $settings['restrict_type'] : 'message' );

    if( $post_restriction_type !== 'redirect' && $general_restriction_type !== 'redirect' ) {
        return;
    }

    if( ! in_array( $post_restriction_type, array( 'default', 'redirect' ) ) ) {
        return;
    }

    if( ! wppb_content_restriction_is_post_restricted( $woo_shop_or_post->ID ) ) {
        return;
    }

    // Get the redirect URL from the post meta if enabled
    if( $post_restriction_type === 'redirect' ) {
        $post_redirect_url_enabled = get_post_meta( $woo_shop_or_post->ID, 'wppb-content-restrict-custom-redirect-url-enabled', true );
        $post_redirect_url         = get_post_meta( $woo_shop_or_post->ID, 'wppb-content-restrict-custom-redirect-url', true );

        $redirect_url = ( ! empty( $post_redirect_url_enabled ) && ! empty( $post_redirect_url ) ? $post_redirect_url : '' );
    }


    // If the post doesn't have a custom redirect URL set, get the default from the Settings page
    if( empty( $redirect_url ) ) {
        $redirect_url = ( ! empty( $settings['redirect_url'] ) ? $settings['redirect_url'] : '' );
    }

    if( empty( $redirect_url ) ) {
        return;
    }

    // To avoid a redirect loop we break in case the redirect URL is the same as the current page URL
    $current_url = wppb_curpageurl();

    if( $current_url == $redirect_url ) {
        return;
    }

    // Allow filtering whether to add the 'redirect_to' parameter
    $add_redirect_to = apply_filters( 'wppb_add_redirect_to_param', true, $current_url );

    // Build the query arguments
    $query_args = array( 'wppb_referer_url' => urlencode( wppb_curpageurl() ) );

    if ( $add_redirect_to ) {
        $query_args['redirect_to'] = $current_url;
    }
    // Pass the correct referer URL forward
        $redirect_url = add_query_arg( $query_args, wppb_add_missing_http( $redirect_url ) );
    // Redirect
    if ( wppb_content_restriction_safe_redirect( apply_filters( 'wppb_restricted_post_redirect_url', $redirect_url ), $redirect_url ) ) {
        exit;
    }

}
add_action( 'template_redirect', 'wppb_content_restriction_post_redirect' );

/* Checks to see if the current taxonomy archive is restricted and if any redirect URLs are in place the user is redirected to the URL with the highest priority */
function wppb_content_restriction_taxonomy_redirect() {

    $restricted_term = wppb_content_restriction_get_restricted_term_from_query();

    if ( ! $restricted_term ) {
        return;
    }

    $redirect_url             = '';
    $term_restriction_type    = get_term_meta( $restricted_term->term_id, 'wppb-content-restrict-type', true );
    $settings                 = get_option( 'wppb_content_restriction_settings', array() );
    $general_restriction_type = ( ! empty( $settings['restrict_type'] ) ? $settings['restrict_type'] : 'message' );

    if ( $term_restriction_type !== 'redirect' && $general_restriction_type !== 'redirect' ) {
        return;
    }

    if ( ! in_array( $term_restriction_type, array( 'default', 'redirect' ), true ) ) {
        return;
    }

    $term_user_status = get_term_meta( $restricted_term->term_id, 'wppb-content-restrict-user-status', true );
    $term_user_roles  = get_term_meta( $restricted_term->term_id, 'wppb-content-restrict-user-role' );

    if ( wppb_content_restriction_check_user_access( $term_user_status, $term_user_roles, get_current_user_id() ) ) {
        return;
    }

    if ( $term_restriction_type === 'redirect' ) {
        $term_redirect_url_enabled = get_term_meta( $restricted_term->term_id, 'wppb-content-restrict-custom-redirect-url-enabled', true );
        $term_redirect_url         = get_term_meta( $restricted_term->term_id, 'wppb-content-restrict-custom-redirect-url', true );

        $redirect_url = ( ! empty( $term_redirect_url_enabled ) && ! empty( $term_redirect_url ) ? $term_redirect_url : '' );
    }

    // If the taxonomy doesn't have a custom redirect URL set, get the default from the Settings page
    if ( empty( $redirect_url ) ) {
        $redirect_url = ( ! empty( $settings['redirect_url'] ) ? $settings['redirect_url'] : '' );
    }

    if ( empty( $redirect_url ) ) {
        return;
    }

    // To avoid a redirect loop we break in case the redirect URL is the same as the current page URL
    $current_url = wppb_curpageurl();

    if ( $current_url == $redirect_url ) {
        return;
    }

    // Allow filtering whether to add the 'redirect_to' parameter
    $add_redirect_to = apply_filters( 'wppb_add_redirect_to_param', true, $current_url );

    // Build the query arguments
    $query_args = array( 'wppb_referer_url' => urlencode( wppb_curpageurl() ) );

    if ( $add_redirect_to ) {
        $query_args['redirect_to'] = $current_url;
    }

    // Pass the correct referer URL forward
    $redirect_url = add_query_arg( $query_args, wppb_add_missing_http( $redirect_url ) );

    // Redirect
    if ( wppb_content_restriction_safe_redirect( apply_filters( 'wppb_restricted_term_redirect_url', $redirect_url, $restricted_term ), $redirect_url ) ) {
        exit;
    }
}
add_action( 'template_redirect', 'wppb_content_restriction_taxonomy_redirect' );

/* Same as wp_safe_redirect(), but falls back to the home page, also allows the host of $admin_redirect_url (the URL set in the admin before any filter ran), and does not redirect the front page to itself */
function wppb_content_restriction_safe_redirect( $location, $admin_redirect_url ) {
    $location            = wp_sanitize_redirect( $location );
    $admin_redirect_host = wp_parse_url( wp_sanitize_redirect( $admin_redirect_url ), PHP_URL_HOST );

    $allow_admin_redirect_host = function( $hosts ) use ( $admin_redirect_host ) {
        if ( ! empty( $admin_redirect_host ) ) {
            $hosts[] = $admin_redirect_host;
        }

        return $hosts;
    };

    add_filter( 'allowed_redirect_hosts', $allow_admin_redirect_host );
    $location = wp_validate_redirect( $location, home_url() );
    remove_filter( 'allowed_redirect_hosts', $allow_admin_redirect_host );

    if ( is_front_page() && untrailingslashit( $location ) === untrailingslashit( home_url() ) ) {
        return false;
    }

    nocache_headers();
    wp_redirect( $location );

    return true;
}

function wppb_content_restriction_can_store_offsite_redirect( $user_id ) {
    return user_can( $user_id, 'unfiltered_html' ) || user_can( $user_id, 'manage_options' );
}

/* The Custom Fields box and XML-RPC write the post meta directly, without the meta box check */
function wppb_content_restriction_auth_redirect_url_meta( $allowed, $meta_key, $post_id, $user_id ) {
    return $allowed && wppb_content_restriction_can_store_offsite_redirect( $user_id );
}
add_filter( 'auth_post_meta_wppb-content-restrict-custom-redirect-url', 'wppb_content_restriction_auth_redirect_url_meta', 10, 4 );

/* Function that searches and replaces merge tags with their values */
function wppb_content_restriction_merge_tags( $text, $user_info, $post_id = 0 ) {

    $merge_tags = apply_filters( 'wppb_content_restriction_merge_tags', array( 'display_name', 'unrestricted_user_roles', 'current_user_role' ) );

    if( ! empty( $merge_tags ) ) {
        foreach( $merge_tags as $merge_tag ) {
            $merge_tag_value = apply_filters( 'wppb_content_restriction_merge_tag_'. $merge_tag, '', $user_info, $post_id );
            $text = str_replace( '{{'. $merge_tag .'}}', wppb_disarm_shortcodes( esc_html( $merge_tag_value ) ), $text );
        }
    }

    return $text;

}

/* Function that searches and replaces merge tags with their values for taxonomy restriction messages */
function wppb_content_restriction_merge_term_tags( $text, $user_info, $term_id = 0 ) {

    $merge_tags = apply_filters( 'wppb_content_restriction_merge_tags', array( 'display_name', 'unrestricted_user_roles', 'current_user_role' ) );

    if( ! empty( $merge_tags ) ) {
        foreach( $merge_tags as $merge_tag ) {
            $merge_tag_value = apply_filters( 'wppb_term_content_restriction_merge_tag_'. $merge_tag, '', $user_info, $term_id );
            $text = str_replace( '{{'. $merge_tag .'}}', wppb_disarm_shortcodes( esc_html( $merge_tag_value ) ), $text );
        }
    }

    return $text;

}

/* Add functionality for display_name tag */
function wppb_content_restriction_tag_display_name( $value, $user_info, $post_id = 0 ) {

    if( ! empty( $user_info->display_name ) ) {
        return $user_info->display_name;
    } else if( ! empty( $user_info->user_login ) ) {
        return $user_info->user_login;
    } else {
        return '';
    }

}
add_filter( 'wppb_content_restriction_merge_tag_display_name', 'wppb_content_restriction_tag_display_name', 10, 3 );
add_filter( 'wppb_term_content_restriction_merge_tag_display_name', 'wppb_content_restriction_tag_display_name', 10, 3 );

/* Add functionality for unrestricted_user_roles tag */
function wppb_content_restriction_tag_unrestricted_user_roles( $value, $user_info, $post_id = 0 ) {

    if( $post_id != 0 ) {
        $unrestricted_user_roles = get_post_meta( $post_id, 'wppb-content-restrict-user-role' );

        if( ! empty( $unrestricted_user_roles ) ) {
            $unrestricted_user_roles = array_filter( $unrestricted_user_roles, 'wppb_content_restriction_is_valid_role' );

            return implode( ', ', $unrestricted_user_roles );
        } else {
            return '';
        }
    } else {
        return '';
    }

}
add_filter( 'wppb_content_restriction_merge_tag_unrestricted_user_roles', 'wppb_content_restriction_tag_unrestricted_user_roles', 10, 3 );

/* Add functionality for unrestricted_user_roles tag on taxonomy restriction messages */
function wppb_content_restriction_term_tag_unrestricted_user_roles( $value, $user_info, $term_id = 0 ) {

    if( $term_id != 0 ) {
        $unrestricted_user_roles = get_term_meta( $term_id, 'wppb-content-restrict-user-role' );

        if( ! empty( $unrestricted_user_roles ) ) {
            $unrestricted_user_roles = array_filter( $unrestricted_user_roles, 'wppb_content_restriction_is_valid_role' );

            return implode( ', ', $unrestricted_user_roles );
        } else {
            return '';
        }
    } else {
        return '';
    }

}
add_filter( 'wppb_term_content_restriction_merge_tag_unrestricted_user_roles', 'wppb_content_restriction_term_tag_unrestricted_user_roles', 10, 3 );

function wppb_content_restriction_is_valid_role( $role ) {
    return is_string( $role ) && wp_roles()->is_role( $role );
}

/* Add functionality for current_user_role tag */
function wppb_content_restriction_tag_current_user_role( $value, $user_info, $post_id = 0 ) {

    if( ! empty( $user_info ) && ! empty( $user_info->roles ) ) {
        $user_role = implode( ', ', $user_info->roles );

        return $user_role;
    } else {
        return '';
    }

}
add_filter( 'wppb_content_restriction_merge_tag_current_user_role', 'wppb_content_restriction_tag_current_user_role', 10, 3 );
add_filter( 'wppb_term_content_restriction_merge_tag_current_user_role', 'wppb_content_restriction_tag_current_user_role', 10, 3 );

/* Content restriction shortcode */
function wppb_content_restriction_shortcode( $atts, $content = null ) {

    $args = shortcode_atts(
        array(
            'user_roles'    => array(),
            'display_to'    => '',
            'message'       => '',
	        'users_id'       => array()
        ),
        $atts
    );

    // Message to replace the content of checks do not match
    if( ! empty( $args['message'] ) ) {
        $message = '<span class="wppb-shortcode-restriction-message">' . wp_kses_post( $args['message'] ) . '</span>';
    } else {
        $type = ( is_user_logged_in() ? 'logged_in' : 'logged_out' );
        $message = '<span class="wppb-content-restriction-message">' . wpautop( wppb_get_restriction_content_message( $type ) ) . '</span>';
    }

    /*
     * Filter the message
     *
     * @param string $message   - the current message, whether it is the default one from the settings or
     *                            the one set in the shortcode attributes
     * @param array  $args      - the shortcode attributes
     *
     */
    $message = apply_filters( 'wppb_content_restriction_shortcode_message', $message, $args );

    if( is_user_logged_in() ) {
        // Show for administrators
        if( current_user_can( 'manage_options' ) ) {
            return do_shortcode( $content );
        }

        if( $args['display_to'] == 'not_logged_in' ) {
            return $message;
        }

		if( ! empty($args['users_id'] ) ){
			$users_id=array_map('trim', explode(',', $args['users_id']));
			$current_user_id = get_current_user_id(); // the current id user
			if( ! empty($current_user_id)){
				if(in_array($current_user_id, $users_id))
				{
					return do_shortcode( $content );
				}
				else{
					return $message;
				}
			}
		}
        elseif ( $args['display_to'] == 'not_role' ){
            if( ! empty( $args['user_roles'] ) ){
                $user_roles = array_map( 'trim', explode( ',', $args['user_roles'] ) );
                $user_data = get_userdata( get_current_user_id() );

                if( ! empty( $user_data->roles ) ){
                    $common_user_roles = array_intersect( $user_roles, $user_data->roles );

                    if( ! empty( $common_user_roles ) ) {
                        return $message;
                    } else {
                        return do_shortcode( $content );
                    }
                }
            }
            else{
                return $message;
            }

        }
		elseif( ! empty( $args['user_roles'] ) && ( $args['display_to'] != 'not_role' || !isset( $args['display_to'] ) ) ) {
				$user_roles = array_map( 'trim', explode( ',', $args['user_roles'] ) );
				$user_data = get_userdata( get_current_user_id() );

				if( ! empty( $user_data->roles ) ) {
					$common_user_roles = array_intersect( $user_roles, $user_data->roles );

					if( ! empty( $common_user_roles ) ) {
						return do_shortcode( $content );
					} else {
						return $message;
					}
				}
			} else {

				return do_shortcode( $content );
			}

    } else {
        if( $args['display_to'] == 'not_logged_in' ) {
            return do_shortcode( $content );
        } else {
            return $message;
        }
    }

}
add_shortcode( 'wppb-restrict', 'wppb_content_restriction_shortcode' );


/*
 * The posts that content restriction hides from the current visitor, which queries leave out of listings and searches.
 * Checking a post costs about as much as showing it, so the list is stored for each visitor type and built again when a
 * restriction rule, or the terms of a post, change. A build stops after about 2 seconds and continues on the next request;
 * until it ends, the posts it has not checked yet count as restricted.
 * False when the posts that rules apply to couldn't be read: every post then counts as restricted.
 */
function wppb_content_restriction_get_restricted_post_ids() {
    static $lists = array();

    if ( current_user_can( 'manage_options' ) ) {
        return array();
    }

    $visitor_key = wppb_content_restriction_visitor_key();
    $version     = wppb_content_restriction_restricted_list_version();

    $request_key = get_current_blog_id() . '|' . $visitor_key . '|' . $version;

    if ( ! isset( $lists[ $request_key ] ) ) {
        $lists[ $request_key ] = wppb_content_restriction_load_restricted_post_list( md5( $visitor_key ), $version );
    }

    return $lists[ $request_key ];
}

/*
 * Visitors with the same key are restricted from the same posts: rules go by login status and roles.
 * Code that restricts posts by anything else has to give those visitors a key of their own.
 */
function wppb_content_restriction_visitor_key() {
    $user = wp_get_current_user();
    $key  = 'out';

    if ( $user->exists() ) {
        $roles = $user->roles;
        sort( $roles );

        $key = 'in|' . implode( ',', $roles );
    }

    return (string) apply_filters( 'wppb_content_restriction_visitor_key', $key, $user->ID );
}

function wppb_content_restriction_restricted_list_version() {
    $version = (string) get_option( 'wppb_content_restriction_list_version', '1' );

    if ( ! apply_filters( 'wppb_content_restriction_enable_user_roles_without_logged_in_option', true ) ) {
        $version .= '|roles-need-login';
    }

    return $version;
}

function wppb_content_restriction_load_restricted_post_list( $name, $version ) {
    $list = get_transient( 'wppb_cr_list_' . $name );

    if ( is_array( $list ) && isset( $list['version'], $list['ids'] ) && $list['version'] === $version ) {
        return $list['ids'];
    }

    // another request is building the list. Not atomic: two requests that check at the same moment both build it
    if ( false !== get_transient( 'wppb_cr_lock_' . $name ) ) {
        $progress = wppb_content_restriction_get_restricted_list_progress( $name, $version );

        // the building request stores its progress right after it reads the posts to check
        return $progress ? array_merge( $progress['ids'], $progress['todo'] ) : wppb_content_restriction_get_restrictable_post_ids();
    }

    set_transient( 'wppb_cr_lock_' . $name, 1, 30 );

    $progress = wppb_content_restriction_get_restricted_list_progress( $name, $version );

    if ( ! $progress ) {
        $post_ids = wppb_content_restriction_get_restrictable_post_ids();

        if ( false === $post_ids ) {
            delete_transient( 'wppb_cr_lock_' . $name );
            return false;
        }

        // stored before the checks, so that the next request continues if this one doesn't get to the end
        $progress = array( 'version' => $version, 'todo' => $post_ids, 'ids' => array() );
        set_transient( 'wppb_cr_progress_' . $name, $progress, HOUR_IN_SECONDS );
    }

    $progress = wppb_content_restriction_check_restrictable_posts( $progress, microtime( true ) + 2 );
    delete_transient( 'wppb_cr_lock_' . $name );

    if ( empty( $progress['todo'] ) ) {
        set_transient( 'wppb_cr_list_' . $name, array( 'version' => $version, 'ids' => $progress['ids'] ), 12 * HOUR_IN_SECONDS );
        delete_transient( 'wppb_cr_progress_' . $name );

        return $progress['ids'];
    }

    set_transient( 'wppb_cr_progress_' . $name, $progress, HOUR_IN_SECONDS );

    return array_merge( $progress['ids'], $progress['todo'] );
}

function wppb_content_restriction_get_restricted_list_progress( $name, $version ) {
    $progress = get_transient( 'wppb_cr_progress_' . $name );

    if ( ! is_array( $progress ) || ! isset( $progress['version'], $progress['todo'], $progress['ids'] ) || $progress['version'] !== $version ) {
        return false;
    }

    return $progress;
}

function wppb_content_restriction_check_restrictable_posts( $progress, $deadline ) {
    global $wppb_is_post_restricted_arr, $pms_is_post_restricted_arr, $pms_show_content, $wppb_show_content;

    // answers given earlier in this request can depend on what PMS checked, and PB leaves to PMS the posts PMS restricts
    $request_state = array( $wppb_is_post_restricted_arr, $pms_is_post_restricted_arr, $pms_show_content, $wppb_show_content );
    $wppb_is_post_restricted_arr = $pms_is_post_restricted_arr = array();
    $pms_show_content = null;

    while ( ! empty( $progress['todo'] ) && microtime( true ) < $deadline ) {
        $chunk = array_splice( $progress['todo'], 0, 100 );

        // posts this build loads are dropped after their check, so that a build holds one chunk of posts in memory
        $loaded = array();

        foreach ( $chunk as $post_id ) {
            if ( false === wp_cache_get( $post_id, 'posts' ) ) {
                $loaded[] = $post_id;
            }
        }

        _prime_post_caches( $chunk, false, true );
        update_object_term_cache( $chunk, array_filter( array_unique( array_map( 'get_post_type', $chunk ) ) ) );

        foreach ( $chunk as $post_id ) {
            $wppb_is_post_restricted_arr = array();

            // the check keeps the previous answer for a post that doesn't exist
            if ( get_post( $post_id ) && wppb_content_restriction_is_post_restricted( $post_id ) ) {
                $progress['ids'][] = $post_id;
            }
        }

        foreach ( $loaded as $post_id ) {
            wp_cache_delete( $post_id, 'posts' );
            wp_cache_delete( $post_id, 'post_meta' );
        }
    }

    list( $wppb_is_post_restricted_arr, $pms_is_post_restricted_arr, $pms_show_content, $wppb_show_content ) = $request_state;

    return $progress;
}

// posts with a restriction rule on themselves or on one of their terms, false when the query fails
function wppb_content_restriction_get_restrictable_post_ids() {
    global $wpdb;

    $meta_keys = "'wppb-content-restrict-user-status', 'wppb-content-restrict-user-role'";

    // get_col() returns an empty list for a failed query too
    $result = $wpdb->query( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key IN ( $meta_keys ) AND meta_value != ''
        UNION SELECT tr.object_id FROM {$wpdb->termmeta} tm
            INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = tm.term_id
            INNER JOIN {$wpdb->term_relationships} tr ON tr.term_taxonomy_id = tt.term_taxonomy_id
            WHERE tm.meta_key IN ( $meta_keys ) AND tm.meta_value != ''" );

    if ( false === $result ) {
        return false;
    }

    return array_map( 'intval', $wpdb->get_col() );
}

// a unique value, so that two changes at the same time can't leave a list built in between looking current
function wppb_content_restriction_flush_restricted_post_lists() {
    update_option( 'wppb_content_restriction_list_version', uniqid( '', true ) );
}

function wppb_content_restriction_flush_restricted_post_lists_on_meta( $meta_id, $object_id, $meta_key ) {
    if ( in_array( $meta_key, array( 'wppb-content-restrict-user-status', 'wppb-content-restrict-user-role' ), true ) ) {
        wppb_content_restriction_flush_restricted_post_lists();
    }
}

// a post joined or left a term that has a restriction rule
function wppb_content_restriction_flush_restricted_post_lists_on_post_terms( $object_id, $tt_ids, $taxonomy ) {
    global $wpdb;

    $tt_ids = array_filter( array_map( 'intval', (array) $tt_ids ) );

    if ( empty( $tt_ids ) ) {
        return;
    }

    $has_rule = $wpdb->get_var( "SELECT tm.meta_id FROM {$wpdb->termmeta} tm
        INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = tm.term_id
        WHERE tt.term_taxonomy_id IN ( " . implode( ',', $tt_ids ) . " )
        AND tm.meta_key IN ( 'wppb-content-restrict-user-status', 'wppb-content-restrict-user-role' ) AND tm.meta_value != '' LIMIT 1" );

    if ( $has_rule ) {
        wppb_content_restriction_flush_restricted_post_lists();
    }
}

foreach ( array( 'added', 'updated', 'deleted' ) as $wppb_meta_action ) {
    add_action( $wppb_meta_action . '_post_meta', 'wppb_content_restriction_flush_restricted_post_lists_on_meta', 10, 3 );
    add_action( $wppb_meta_action . '_term_meta', 'wppb_content_restriction_flush_restricted_post_lists_on_meta', 10, 3 );
}
add_action( 'added_term_relationship', 'wppb_content_restriction_flush_restricted_post_lists_on_post_terms', 10, 3 );
add_action( 'deleted_term_relationships', 'wppb_content_restriction_flush_restricted_post_lists_on_post_terms', 10, 3 );
