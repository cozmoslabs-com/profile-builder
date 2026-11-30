<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

/* Hijack the content when restrictions are set on a single post */
function wppb_content_restriction_filter_content( $content, $post = null ) {

    global $user_ID, $wppb_show_content, $pms_is_post_restricted_arr;

    if( is_null( $post ) ) {
        global $post;
    }

	if( empty( $post->ID ) )
		return $content;

    $user_ID = get_current_user_id();

    /*
     * Defining this variable:
     *
     * $wppb_show_content can have 3 states: null, true and false
     *
     * - if the state is "null" the $content is showed, but it did not go through any actual filtering
     * - if the state is "true" the $content is showed, but it did go through filters that explicitly said the $content should be shown
     * - if the state is "false" the $content is not showed, it is replaced with a restriction message, thus it explicitly says that it was filtered and access is denied to it
     *
     */
    $wppb_show_content = null;

    // Show for administrators
    if( current_user_can( 'manage_options' ) ) {
        return $content;
    }

    // wppb_content_restriction_is_post_restricted() only reads $wppb_show_content, so it gets no message (and no shortcodes run)
    $is_restriction_check = doing_filter( 'wppb_content_restriction_post_check' );

    // Check if any PMS restriction should take place. PMS restrictions have priority
    if( isset( $pms_is_post_restricted_arr[$post->ID] ) && $pms_is_post_restricted_arr[$post->ID] === true ) {
        return $content;
    }

    $restricted_term = wppb_content_restriction_get_restricted_term_for_post( $post->ID );

    if ( $restricted_term ) {
        $term_user_status = get_term_meta( $restricted_term->term_id, 'wppb-content-restrict-user-status', true );
        $term_user_roles  = get_term_meta( $restricted_term->term_id, 'wppb-content-restrict-user-role' );

        if ( ! wppb_content_restriction_check_user_access( $term_user_status, $term_user_roles, $user_ID ) ) {
            $wppb_show_content = false;

            if ( $is_restriction_check )
                return $content;

            if ( is_user_logged_in() ) {
                $message = wppb_content_restriction_process_term_content_message( 'logged_in', $user_ID, $restricted_term->term_id );

                return do_shortcode( apply_filters( 'wppb_content_restriction_message_logged_in', $message, $content, $post, $user_ID ) );
            }

            $message = wppb_content_restriction_process_term_content_message( 'logged_out', $user_ID, $restricted_term->term_id );

            return do_shortcode( apply_filters( 'wppb_content_restriction_message_logged_out', $message, $content, $post, $user_ID ) );
        }
    }

    // Get user roles that have access to this post
    if ( isset( $post ) && isset( $post->ID ) ) {
        $user_status = get_post_meta($post->ID, 'wppb-content-restrict-user-status', true);
        $post_user_roles = get_post_meta($post->ID, 'wppb-content-restrict-user-role');

        /**
         * Filter for disabling/enabling User Role based content restriction for Logged-Out users.
         * By default, restrictions apply even if logged in users is not selected. 
         * If this filter is set to false, restrictions will apply only if the logged in users option is selected alongside user roles.
         *
         * @param bool $user_roles_without_logged_in_option -> Defaults to TRUE.
         *
         */
        $user_roles_without_logged_in_option = apply_filters( 'wppb_content_restriction_enable_user_roles_without_logged_in_option', true );
    }

    if( empty( $user_status ) && empty( $post_user_roles ) ) {
		$wppb_show_content = true;
        return $content;
    } else if( $user_status == 'loggedin' || ( $user_roles_without_logged_in_option && !empty( $post_user_roles ) ) ) {
        if( is_user_logged_in() ) {
            if( ! empty( $post_user_roles ) ) {
                $user_data = get_userdata( $user_ID );

                foreach( $post_user_roles as $post_user_role ) {
                    foreach( $user_data->roles as $role ) {
                        if( $post_user_role == $role ) {
                            $wppb_show_content = true;
                            return $content;
                        }
                    }
                }

                $wppb_show_content = false;

                if( $is_restriction_check )
                    return $content;

                $message = wppb_content_restriction_process_content_message( 'logged_in', $user_ID, $post->ID );

                return do_shortcode( apply_filters( 'wppb_content_restriction_message_logged_in', $message, $content, $post, $user_ID ) );
            } else {
                return $content;
            }
        } else {
            // If user is not logged in prompt the correct message
            $wppb_show_content = false;

            if( $is_restriction_check )
                return $content;

            $message = wppb_content_restriction_process_content_message( 'logged_out', $user_ID, $post->ID );

            return do_shortcode( apply_filters( 'wppb_content_restriction_message_logged_out', $message, $content, $post, $user_ID ) );
        }
    }

    return $content;

}
add_filter( 'the_content', 'wppb_content_restriction_filter_content', 12, 2 );
add_filter( 'wppb_content_restriction_post_check', 'wppb_content_restriction_filter_content', 10, 2 );

/**
 * Function that checks if a post id is restricted with profile builder
 * @param $post_id
 * @return bool true for when the post is restricted and false for when it's not
 */
function wppb_check_content_restriction_on_post_id( $post_id ){
    global $user_ID;

    // Get user roles that have access to this post
    $user_status        = get_post_meta( $post_id, 'wppb-content-restrict-user-status', true );
    $post_user_roles    = get_post_meta( $post_id, 'wppb-content-restrict-user-role' );

    /**
     * Filter for disabling/enabling User Role based content restriction for Logged-Out users.
     * By default, restrictions apply even if logged in users is not selected. 
     * If this filter is set to false, restrictions will apply only if the logged in users option is selected alongside user roles.
     *
     * @param bool $user_roles_without_logged_in_option -> Defaults to TRUE.
     *
     */
    $user_roles_without_logged_in_option = apply_filters( 'wppb_content_restriction_enable_user_roles_without_logged_in_option', true );

    if( empty( $user_status ) && empty( $post_user_roles ) ) {
        return false;
    } else if( $user_status == 'loggedin' || ( $user_roles_without_logged_in_option && !empty( $post_user_roles ) ) ) {
        if( is_user_logged_in() ) {
            if( ! empty( $post_user_roles ) ) {
                $user_data = get_userdata( $user_ID );
                foreach( $post_user_roles as $post_user_role ) {
                    foreach( $user_data->roles as $role ) {
                        if( $post_user_role == $role ) {
                            return false;
                        }
                    }
                }
                return true;
            } else {
                return false;
            }
        } else {
            return true;
        }
    }

    return false;
}


/* Checks to see if the attachment image is restricted and returns false instead of the image if it is restricted */
function wppb_content_restriction_filter_attachment_image_src( $image, $attachment_id ) {

    if( is_admin() ) {
        return $image;
    }

    if( wppb_content_restriction_is_post_restricted( $attachment_id ) ) {
        return false;
    }

    return $image;

}
add_filter( 'wp_get_attachment_image_src', 'wppb_content_restriction_filter_attachment_image_src', 10, 2 );

/* Checks to see if the attachment is restricted and returns false instead of the metadata if it is restricted */
function wppb_content_restriction_filter_attachment_metadata( $data, $attachment_id ) {

    if( is_admin() ) {
        return $data;
    }

    if( wppb_content_restriction_is_post_restricted( $attachment_id ) ) {
        return false;
    }

    return $data;

}
add_filter( 'wp_get_attachment_metadata', 'wppb_content_restriction_filter_attachment_metadata', 10, 2 );

/* Checks to see if the attachment thumb is restricted and returns false instead of the thumb url if it is restricted */
function wppb_content_restriction_filter_attachment_thumb_url( $url, $attachment_id ) {

    if( is_admin() ) {
        return $url;
    }

    if( wppb_content_restriction_is_post_restricted( $attachment_id ) ) {
        return false;
    }

    return $url;

}
add_filter( 'wp_get_attachment_thumb_url', 'wppb_content_restriction_filter_attachment_thumb_url', 10, 2 );

/* Checks to see if the attachment is restricted and returns an empty string instead of the attachment url if it is restricted*/
function wppb_content_restriction_filter_attachment_url( $url, $attachment_id ) {

    if( is_admin() ) {
        return $url;
    }

    if( wppb_content_restriction_is_post_restricted( $attachment_id ) ) {
        return '';
    }

    return $url;

}
add_filter( 'wp_get_attachment_url', 'wppb_content_restriction_filter_attachment_url', 10, 2 );
add_filter( 'attachment_link', 'wppb_content_restriction_filter_attachment_url', 10, 2 );

/* Formats the error messages to display accordingly to the WYSIWYG editor */
function wppb_content_restriction_message_wpautop( $message = '' ) {

    if( ! empty( $message ) ) {
        $message = wpautop( $message );
    }

    return apply_filters( 'wppb_content_restriction_message_wpautop', $message );

}
add_filter( 'wppb_content_restriction_message_logged_in', 'wppb_content_restriction_message_wpautop', 30, 1 );
add_filter( 'wppb_content_restriction_message_logged_out', 'wppb_content_restriction_message_wpautop', 30, 1 );

function wppb_content_restriction_get_post_preview_allowed_html() {
    $allowed_post_html = wp_kses_allowed_html( 'post' );
    $allowed_tags      = array(
        'a',
        'abbr',
        'acronym',
        'b',
        'blockquote',
        'br',
        'cite',
        'code',
        'dd',
        'del',
        'details',
        'div',
        'dl',
        'dt',
        'em',
        'h1',
        'h2',
        'h3',
        'h4',
        'h5',
        'h6',
        'hr',
        'i',
        'ins',
        'kbd',
        'li',
        'mark',
        'ol',
        'p',
        'pre',
        'q',
        's',
        'samp',
        'small',
        'span',
        'strike',
        'strong',
        'sub',
        'summary',
        'sup',
        'table',
        'tbody',
        'td',
        'tfoot',
        'th',
        'thead',
        'tr',
        'u',
        'ul',
        'var',
    );
    $allowed_html      = array();

    foreach( $allowed_tags as $tag ) {
        if( isset( $allowed_post_html[ $tag ] ) ) {
            $allowed_html[ $tag ] = $allowed_post_html[ $tag ];
        }
    }

    return apply_filters( 'wppb_content_restriction_post_preview_allowed_html', $allowed_html );
}

function wppb_content_restriction_sanitize_post_preview_html( $html ) {
    $html = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', $html );

    return wp_kses( $html, wppb_content_restriction_get_post_preview_allowed_html() );
}

function wppb_content_restriction_get_text_count_units( $text, $offsets = false ) {
    if( str_starts_with( wp_get_word_count_type(), 'characters' ) && preg_match( '/^utf\-?8$/i', get_option( 'blog_charset' ) ) ) {
        $pattern = ( wp_get_word_count_type() === 'characters_excluding_spaces' ) ? '/[^\n\r\t ]/u' : '/./u';
    } else {
        $pattern = '/[^\n\r\t ]+/u';
    }

    preg_match_all( $pattern, $text, $units, ( $offsets ? PREG_OFFSET_CAPTURE : 0 ) );

    return $units[0];
}

function wppb_content_restriction_count_dom_node_words( $node ) {
    $count = 0;

    if( ! $node->hasChildNodes() ) {
        return $count;
    }

    foreach( $node->childNodes as $child ) {
        if( $child->nodeType === XML_TEXT_NODE || $child->nodeType === XML_CDATA_SECTION_NODE ) {
            $count += count( wppb_content_restriction_get_text_count_units( $child->nodeValue ) );
        } else {
            $count += wppb_content_restriction_count_dom_node_words( $child );
        }
    }

    return $count;
}

function wppb_content_restriction_trim_text_node_words( $text, &$remaining_words, $more, &$trimmed, &$last_text_node ) {
    $words = wppb_content_restriction_get_text_count_units( $text, true );

    if( empty( $words ) ) {
        return $text;
    }

    if( $remaining_words <= 0 ) {
        if( ! empty( $last_text_node ) ) {
            $last_text_node->nodeValue = rtrim( $last_text_node->nodeValue ) . $more;
        }

        $trimmed = true;

        return '';
    }

    $word_count = count( $words );

    if( $word_count < $remaining_words ) {
        $remaining_words -= $word_count;

        return $text;
    }

    $last_text_node = null;

    if( $word_count === $remaining_words ) {
        $remaining_words = 0;

        return $text;
    }

    $last_word       = $words[ $remaining_words - 1 ];
    $cut_position    = $last_word[1] + strlen( $last_word[0] );
    $remaining_words = 0;
    $trimmed         = true;

    return rtrim( substr( $text, 0, $cut_position ) ) . $more;
}

function wppb_content_restriction_trim_dom_node_words( $node, &$remaining_words, $more, &$trimmed, &$last_text_node ) {
    if( ! $node->hasChildNodes() ) {
        return;
    }

    $children = array();
    foreach( $node->childNodes as $child ) {
        $children[] = $child;
    }

    foreach( $children as $child ) {
        if( $trimmed ) {
            $node->removeChild( $child );
            continue;
        }

        if( $child->nodeType === XML_TEXT_NODE || $child->nodeType === XML_CDATA_SECTION_NODE ) {
            $child->nodeValue = wppb_content_restriction_trim_text_node_words( $child->nodeValue, $remaining_words, $more, $trimmed, $last_text_node );

            if( ! $trimmed && ! empty( wppb_content_restriction_get_text_count_units( $child->nodeValue ) ) ) {
                $last_text_node = $child;
            }

            if( $trimmed && $child->nodeValue === '' ) {
                $node->removeChild( $child );
            }
        } else {
            wppb_content_restriction_trim_dom_node_words( $child, $remaining_words, $more, $trimmed, $last_text_node );

            if( $trimmed && ! $child->hasChildNodes() ) {
                $node->removeChild( $child );
            }
        }
    }
}

function wppb_content_restriction_trim_html_words( $html, $num_words, $more = null ) {
    if( $more === null ) {
        $more = __( '&hellip;', 'profile-builder' );
    }

    $num_words = (int) $num_words;

    if( $num_words <= 0 || $html === '' ) {
        return '';
    }

    $html = wppb_content_restriction_sanitize_post_preview_html( $html );

    if( ! class_exists( 'DOMDocument' ) ) {
        return wpautop( wp_trim_words( $html, $num_words, $more ) );
    }

    $dom_flags = 0;
    if( defined( 'LIBXML_HTML_NOIMPLIED' ) ) {
        $dom_flags |= LIBXML_HTML_NOIMPLIED;
    }
    if( defined( 'LIBXML_HTML_NODEFDTD' ) ) {
        $dom_flags |= LIBXML_HTML_NODEFDTD;
    }

    $document = new DOMDocument();
    $previous_errors = libxml_use_internal_errors( true );
    $document->loadHTML( '<?xml encoding="UTF-8"><div id="wppb-content-restriction-preview-wrapper">' . $html . '</div>', $dom_flags );
    libxml_clear_errors();
    libxml_use_internal_errors( $previous_errors );

    $wrapper = $document->getElementById( 'wppb-content-restriction-preview-wrapper' );

    if( empty( $wrapper ) ) {
        return wpautop( wp_trim_words( $html, $num_words, $more ) );
    }

    $remaining_words = $num_words;
    $trimmed         = false;
    $last_text_node  = null;
    $more_text       = html_entity_decode( $more, ENT_QUOTES | ENT_HTML5, get_option( 'blog_charset' ) );

    if( wppb_content_restriction_count_dom_node_words( $wrapper ) <= $num_words ) {
        return $html;
    }

    wppb_content_restriction_trim_dom_node_words( $wrapper, $remaining_words, $more_text, $trimmed, $last_text_node );

    $preview = '';
    foreach( $wrapper->childNodes as $child ) {
        $preview .= $document->saveHTML( $child );
    }

    return $preview;
}

/* Adds a preview of the restricted post before the default restriction messages */
function wppb_content_restriction_add_post_preview( $message, $content, $post, $user_ID ) {

    $preview        = '';
    $settings       = get_option( 'wppb_content_restriction_settings' );
    $preview_option = ( ! empty( $settings['post_preview'] ) ? $settings['post_preview'] : '' );

    if( empty( $preview_option ) || $preview_option == 'none' ) {
        return $message;
    }

    $post_content = $content;

    // Trim the content
    if( $preview_option == 'trim-content' ) {
        $length = ( ! empty( $settings['post_preview_length'] ) ? (int) $settings['post_preview_length'] : 0 );

        if( $length !== 0 ) {
            // Do shortcodes on the content
            $post_content = do_shortcode( $post_content );

            // Trim the preview while preserving the post's HTML structure.
            $preview = wppb_content_restriction_trim_html_words( $post_content, $length, apply_filters( 'wppb_content_restriction_post_preview_more', __( '&hellip;', 'profile-builder' ) ) );
        }

        return $preview . $message;
    }

    // More tag
    if( $preview_option == 'more-tag' ) {
        $content_parts = get_extended( $post->post_content );

        if( ! empty( $content_parts['extended'] ) ) {
            if( function_exists( 'has_blocks' ) && has_blocks( $post->post_content ) )
                return wppb_content_restriction_close_restrict_shortcode_in_preview( wppb_content_restriction_restrict_saved_blocks_html( wppb_content_restriction_get_blocks_before_more_tag( $post->post_content ) ) ) . $message;

            $preview = wppb_content_restriction_close_restrict_shortcode_in_preview( $content_parts['main'] );
        }
    }

    // Return the preview
    return wpautop( $preview ) . $message;

}
add_filter( 'wppb_content_restriction_message_logged_in', 'wppb_content_restriction_add_post_preview', 30, 4 );
add_filter( 'wppb_content_restriction_message_logged_out', 'wppb_content_restriction_add_post_preview', 30, 4 );

/**
 * Closes the [wppb-restrict] and, when Paid Member Subscriptions is active, [pms-restrict] regions that open in the preview and close after the cut
 *
 * WordPress treats an enclosing shortcode without its closing tag as self-closing, so the restricted text
 * after the opening tag would print in full. One closing tag per shortcode is enough: the first open region holds the rest of the preview
 *
 * @param string $preview
 *
 * @return string
 */
function wppb_content_restriction_close_restrict_shortcode_in_preview( $preview ) {

    $prefixes = array( 'wppb' );

    if( shortcode_exists( 'pms-restrict' ) )
        $prefixes[] = 'pms';

    $prefixes = array_filter( $prefixes, function( $prefix ) use ( $preview ) {
        return strpos( $preview, '[' . $prefix . '-restrict' ) !== false;
    } );

    if( empty( $prefixes ) )
        return $preview;

    // do_shortcode() does not pair tags found inside HTML comments or HTML tags, so blank those out and keep the offsets.
    // The extra space joins the last part when the preview ends inside an unterminated comment, CDATA section or tag (a bare "<" starts one)
    $parts = array_filter( wp_html_split( $preview . ' ' ), 'strlen' );
    $text  = '';

    foreach( $parts as $part )
        $text .= $part[0] === '<' ? str_repeat( ' ', strlen( $part ) ) : $part;

    // A closing tag added inside that unterminated element would be skipped too, so end the element first
    $last     = end( $parts );
    $html_end = $last[0] !== '<' ? '' : ( strpos( $last, '<![CDATA[' ) === 0 ? ']]>' : '<!-- -->' );

    // Closing tags keyed by the offset of the region they close
    $closing_tags = array();

    foreach( $prefixes as $prefix ) {

        preg_match_all( '/' . get_shortcode_regex( array( $prefix . '-restrict' ) ) . '/', $text, $shortcodes, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );

        foreach( $shortcodes as $shortcode ) {

            $is_escaped     = $shortcode[1][0] === '[' && $shortcode[6][0] === ']';
            $is_self_closed = $shortcode[4][1] !== -1;
            $is_closed      = $shortcode[5][1] !== -1;

            if( $is_escaped || $is_self_closed || $is_closed )
                continue;

            $closing_tag = '[/' . $prefix . '-restrict]';

            // The Content Restriction Start block wraps its opening tag in a div, which the End block markup closes
            if( preg_match( '/<div [^>]*wp-block-' . $prefix . '-content-restriction-start[^>]*>$/', substr( $preview, 0, $shortcode[0][1] ) ) )
                $closing_tag = '<div class="wp-block-' . $prefix . '-content-restriction-end">' . $closing_tag . '</div>';

            $closing_tags[ $shortcode[0][1] ] = $closing_tag;

            break;

        }

    }

    if( empty( $closing_tags ) )
        return $preview;

    // A region opened inside another one must close first, or do_shortcode() pairs the outer tags around its unclosed opening tag
    krsort( $closing_tags );

    return $preview . $html_end . implode( '', $closing_tags );

}

/**
 * Returns the parsed top level blocks placed before the "more" tag, or an empty array if no block holds the tag
 *
 * The block holding the tag keeps its part before the tag only when it has no inner blocks: cutting the raw content
 * with get_extended() can leave a block open, and the WordPress 7.1 block parser builds a broken block tree from it
 *
 * @param string $post_content
 *
 * @return array
 */
function wppb_content_restriction_get_blocks_before_more_tag( $post_content ) {

    $blocks = array();

    foreach( parse_blocks( $post_content ) as $block ) {

        if( ! preg_match( '/<!--more(.*?)?-->/', serialize_block( $block ) ) ) {
            $blocks[] = $block;
            continue;
        }

        if( empty( $block['innerBlocks'] ) ) {
            $content_parts         = get_extended( $block['innerHTML'] );
            $block['innerHTML']    = $content_parts['main'];
            $block['innerContent'] = array( $content_parts['main'] );
            $blocks[]              = $block;
        }

        return $blocks;

    }

    return array();

}

/**
 * Builds the saved HTML of parsed blocks with block content restriction applied
 *
 * Block render callbacks are not run, because the post preview is built inside the post restriction check
 *
 * @param array $blocks Parsed blocks
 *
 * @return string
 */
function wppb_content_restriction_restrict_saved_blocks_html( $blocks ) {

    $output = '';

    foreach( $blocks as $block ) {

        $block_content = '';
        $inner_index   = 0;

        foreach( $block['innerContent'] as $chunk )
            $block_content .= is_string( $chunk ) ? $chunk : wppb_content_restriction_restrict_saved_blocks_html( array( $block['innerBlocks'][ $inner_index++ ] ) );

        $block_content = wppb_render_blocks( $block_content, $block );

        if( function_exists( 'pms_render_blocks' ) )
            $block_content = pms_render_blocks( $block_content, $block );

        $output .= $block_content;

    }

    return $output;

}

/* Drop a restricted post's manual excerpt so wp_trim_excerpt() builds it from the_content, which adds the restriction message and post preview */
function wppb_content_restriction_filter_excerpt( $excerpt, $post = null ) {

    $post = get_post( $post );

    if( ! empty( $excerpt ) && ! empty( $post ) && wppb_content_restriction_is_post_restricted( $post->ID ) )
        return '';

    return $excerpt;

}
add_filter( 'get_the_excerpt', 'wppb_content_restriction_filter_excerpt', 9, 2 );

/* if the Static Posts Page has a restriction on it hijack the query */
add_action( 'template_redirect', 'wppb_content_restriction_posts_page_handle_query', 1 );
function wppb_content_restriction_posts_page_handle_query(){
    if( is_home() ){
        $posts_page_id = get_option( 'page_for_posts' );
        if( $posts_page_id ) {
            if (wppb_check_content_restriction_on_post_id($posts_page_id)) {
                wppb_content_restriction_force_page($posts_page_id);
            }
        }
    }
}


/* if the Static Posts Page has a restriction on it hijack the template back to the Page Template */
add_filter( 'template_include', 'wppb_content_restriction_posts_page_template', 100 );
function wppb_content_restriction_posts_page_template( $template ){
    if( is_home() ){
        $posts_page_id = get_option( 'page_for_posts' );
        if( $posts_page_id ) {
            if (wppb_check_content_restriction_on_post_id($posts_page_id)) {
                $template = get_page_template();
            }
        }
    }
    return $template;
}

/* Change the query to a single post */
function wppb_content_restriction_force_page( $posts_page_id ){
    if( $posts_page_id ) {
        global $wp_query, $post;
        $post = get_post($posts_page_id);
        $wp_query->posts = array($post);
        $wp_query->post_count = 1;
        $wp_query->is_singular = true;
        $wp_query->is_singule = true;
        $wp_query->is_archive = false;
    }
}

// add callback to function that hides comments if post content is restricted
function wppb_comments_hide_callback_function( $args ) {
    global $post;

    if ( empty( $post->ID ) ) return $args;

    if( wppb_content_restriction_is_post_restricted( $post->ID ) )
        $args[ 'callback' ] = 'wppb_comments_restrict_view';

    return $args;
}

// display restriction message if post content is restricted
function wppb_comments_restrict_view( $comment, $args, $depth ) {
    static $message_shown = false;

    if ( !$message_shown ) {

        if ( is_user_logged_in() )
            printf( '<p>%s</p>', esc_html( apply_filters( 'wppb_comments_restriction_message_user_role', __( 'Comments are restricted for your user role.', 'profile-builder' ) ) ) );
        else
            printf( '<p>%s</p>', esc_html( apply_filters( 'wppb_comments_restriction_message_logged_out', __( 'You must be logged in to view the comments.', 'profile-builder' ) ) ) );

        $message_shown = true;
    }
}

// restrict replying for restricted posts
function wppb_comments_restrict_replying( $open, $post_id ) {
    // Show for administrators
    if( current_user_can( 'manage_options' ) && is_admin() )
        return $open;

    if( wppb_content_restriction_is_post_restricted( $post_id ) )
        return false;

    return $open;
}

$wppb_cr_settings = get_option( 'wppb_content_restriction_settings' );

// add filter to hide comments and replies if post content is restricted
if ( isset( $wppb_cr_settings[ 'contentRestriction' ] ) && $wppb_cr_settings[ 'contentRestriction' ] == 'yes' && apply_filters( 'wppb_enable_comment_restriction', true ) ) {
    add_filter( 'comments_open', 'wppb_comments_restrict_replying', 20, 2 );
    add_filter( 'wp_list_comments_args', 'wppb_comments_hide_callback_function', 999 );
}

if( !function_exists( 'pms_exclude_restricted_comments' ) )
    add_filter( 'the_comments', 'wppb_exclude_restricted_comments', 10, 2 );

function wppb_exclude_restricted_comments( $comments, $query ){
    if( !empty( $comments ) && !current_user_can( 'manage_options' ) ){
        foreach ( $comments as $key => $comment ){
            if( wppb_is_comment_post_restricted( $comment->comment_post_ID ) ){
                unset( $comments[$key] );
            }
        }
    }
    return $comments;
}

function wppb_is_comment_post_restricted( $post_id ){
    $post = get_post( $post_id );
    if( empty( $post ) )
        return false;

    return ( $post->post_type == 'private-page' && get_current_user_id() != (int)$post->post_author ) || ( function_exists( 'wppb_content_restriction_is_post_restricted' ) && wppb_content_restriction_is_post_restricted( $post->ID ) ) || ( function_exists( 'pms_is_post_restricted' ) && pms_is_post_restricted( $post->ID ) );
}

// WP_Comment_Query returns counts (the count argument, X-WP-Total) and comment IDs before the_comments runs,
// so a search narrowed to one restricted comment would reveal whether it holds the searched text
if( apply_filters( 'wppb_enable_comment_restriction', true ) )
    add_action( 'pre_get_comments', 'wppb_exclude_restricted_posts_from_comment_query' );

function wppb_exclude_restricted_posts_from_comment_query( $query ){
    // WP-CLI and cron act for the site, not a visitor, and delete or export comments by ID
    if( wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) )
        return;

    $vars = $query->query_vars;

    $exposes_unfiltered_results = !empty( $vars['count'] ) || $vars['fields'] == 'ids' || ( empty( $vars['no_found_rows'] ) && !empty( $vars['number'] ) );

    // get_comment_count(), behind wp_count_comments(), whose per-post cache all users share; a count without a search
    // reveals no comment text. The REST API repeats this count with no_found_rows false when a page is out of range
    $is_get_comment_count = !empty( $vars['count'] ) && $vars['orderby'] == 'none' && $vars['update_comment_meta_cache'] === false && !empty( $vars['no_found_rows'] ) && $vars['search'] === '';

    if( !$exposes_unfiltered_results || $is_get_comment_count || current_user_can( 'manage_options' ) )
        return;

    $post_ids    = array_filter( array_merge( wp_parse_id_list( $vars['post__in'] ), array( absint( $vars['post_id'] ) ) ) );
    $comment_ids = array_filter( wp_parse_id_list( $vars['comment__in'] ) );
    $parent_ids  = array_filter( array_merge( wp_parse_id_list( $vars['parent__in'] ), array( absint( $vars['parent'] ) ) ) );

    // post__in has no size limit, so only small sets are checked post by post; larger ones use the stored lists
    if( !empty( $post_ids ) && count( $post_ids ) <= 20 && empty( $comment_ids ) && empty( $parent_ids ) ){
        _prime_post_caches( $post_ids, true, true );

        $restricted_ids = array_filter( $post_ids, 'wppb_is_comment_post_restricted' );
    }
    else {
        $restricted_ids = wppb_get_restricted_comment_post_ids();

        // fail closed: the restricted posts couldn't be read, so no comment is visible
        if( false === $restricted_ids ){
            $query->query_vars['comment__in'] = array( 0 );
            return;
        }

        if( !empty( $restricted_ids ) && !empty( $post_ids ) )
            $restricted_ids = array_intersect( $restricted_ids, $post_ids );

        // narrowed to these comments' posts, so each per-comment reply query doesn't carry the whole list
        elseif( !empty( $restricted_ids ) && ( !empty( $comment_ids ) || !empty( $parent_ids ) ) ){
            $comment_post_ids = wppb_get_comment_post_ids( $comment_ids, $parent_ids );

            if( false !== $comment_post_ids )
                $restricted_ids = array_intersect( $restricted_ids, $comment_post_ids );
        }
    }

    // a query var, not comments_clauses: WP_Comment_Query builds its cache key from query vars, so the key differs per visitor
    if( !empty( $restricted_ids ) )
        $query->query_vars['post__not_in'] = array_merge( wp_parse_id_list( $vars['post__not_in'] ), $restricted_ids );
}

function wppb_get_comment_post_ids( $comment_ids, $parent_ids ){
    global $wpdb, $wppb_comment_reply_post_ids;

    $reply_post_ids = isset( $wppb_comment_reply_post_ids[get_current_blog_id()] ) ? $wppb_comment_reply_post_ids[get_current_blog_id()] : null;

    // the REST API counts replies of every comment it returns; wppb_prime_comment_reply_post_ids() already read their posts in one query
    if( empty( $comment_ids ) && is_array( $reply_post_ids ) && !array_diff( $parent_ids, array_keys( $reply_post_ids ) ) ){
        $post_ids = array();

        foreach( $parent_ids as $parent_id )
            $post_ids = array_merge( $post_ids, $reply_post_ids[$parent_id] );

        return $post_ids;
    }

    $conditions = array();

    if( !empty( $comment_ids ) )
        $conditions[] = 'comment_ID IN ( ' . implode( ',', $comment_ids ) . ' )';

    if( !empty( $parent_ids ) )
        $conditions[] = 'comment_parent IN ( ' . implode( ',', $parent_ids ) . ' )';

    if( false === $wpdb->query( "SELECT DISTINCT comment_post_ID FROM {$wpdb->comments} WHERE " . implode( ' OR ', $conditions ) ) )
        return false;

    return array_map( 'intval', $wpdb->get_col() );
}

if( apply_filters( 'wppb_enable_comment_restriction', true ) )
    add_filter( 'the_comments', 'wppb_prime_comment_reply_post_ids', 20 );

// core then counts replies of each listed comment (REST listings); read their posts in one query, only when the visitor's restricted list was needed
function wppb_prime_comment_reply_post_ids( $comments ){
    global $wpdb, $wppb_restricted_comment_post_ids, $wppb_comment_reply_post_ids;

    $blog_id = get_current_blog_id();

    if( empty( $comments ) || !is_array( $comments ) || !( reset( $comments ) instanceof WP_Comment ) || empty( $wppb_restricted_comment_post_ids[$blog_id . '|' . get_current_user_id()] ) )
        return $comments;

    $comment_ids = array_diff( array_map( 'intval', wp_list_pluck( $comments, 'comment_ID' ) ), isset( $wppb_comment_reply_post_ids[$blog_id] ) ? array_keys( $wppb_comment_reply_post_ids[$blog_id] ) : array() );

    if( empty( $comment_ids ) )
        return $comments;

    $replies = $wpdb->get_results( "SELECT DISTINCT comment_parent, comment_post_ID FROM {$wpdb->comments} WHERE comment_parent IN ( " . implode( ',', $comment_ids ) . ' )' );

    if( !is_array( $replies ) || $wpdb->last_error )
        return $comments;

    foreach( $comment_ids as $comment_id )
        $wppb_comment_reply_post_ids[$blog_id][$comment_id] = array();

    foreach( $replies as $reply )
        $wppb_comment_reply_post_ids[$blog_id][(int)$reply->comment_parent][] = (int)$reply->comment_post_ID;

    return $comments;
}

function wppb_get_restricted_comment_post_ids(){
    global $wpdb, $wppb_restricted_comment_post_ids;

    $user_id = get_current_user_id();
    $key     = get_current_blog_id() . '|' . $user_id;

    if( isset( $wppb_restricted_comment_post_ids[$key] ) )
        return $wppb_restricted_comment_post_ids[$key];

    // re-entrancy guard: a comment query run while the lists build sees false (no comment visible) instead of building them again
    $wppb_restricted_comment_post_ids[$key] = false;

    $restricted_ids    = wppb_content_restriction_get_restricted_post_ids();
    $pms_ids           = wppb_get_pms_restricted_post_ids();
    $private_page_ids  = wppb_get_commented_post_ids( array( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'private-page' AND post_author != %d", $user_id ) ) );

    if( false === $restricted_ids || false === $pms_ids || false === $private_page_ids )
        return $wppb_restricted_comment_post_ids[$key] = false;

    $restricted_ids = wppb_get_commented_post_ids_in( array_unique( array_merge( $restricted_ids, $pms_ids ) ) );

    if( false === $restricted_ids )
        return $wppb_restricted_comment_post_ids[$key] = false;

    return $wppb_restricted_comment_post_ids[$key] = array_values( array_unique( array_merge( $restricted_ids, $private_page_ids ) ) );
}

function wppb_get_pms_restricted_post_ids(){
    if( !function_exists( 'pms_is_post_restricted' ) )
        return array();

    // PMS 3.1.6+ keeps this list only while restricted posts are left out of listings
    if( function_exists( 'pms_query_restricted_post_ids' ) )
        return array_map( 'intval', (array)pms_query_restricted_post_ids( true ) );

    return wppb_get_pms_restricted_comment_post_list();
}

/*
 * For when PMS keeps no list: before 3.1.6, or when restricted posts stay in listings.
 * Fail closed: a post not checked yet counts as restricted.
 */
function wppb_get_pms_restricted_comment_post_list(){
    global $wpdb;

    $name    = md5( wppb_get_pms_visitor_key() );
    $version = (string)get_option( 'wppb_comment_pms_restriction_version', '1' );
    $stored  = get_transient( 'wppb_cr_pms_' . $name );
    $changed = false;

    if( is_array( $stored ) && isset( $stored['version'], $stored['expires'], $stored['comment_id'], $stored['todo'], $stored['restricted'], $stored['visible'] ) && $stored['version'] === $version && $stored['expires'] > time() ){
        $list = array( 'expires' => $stored['expires'], 'comment_id' => (int)$stored['comment_id'] );

        foreach( array( 'todo', 'restricted', 'visible' ) as $key )
            $list[$key] = wppb_unpack_post_ids( $stored[$key] );

        // re-read the last 100 IDs too: a comment can commit after one with a higher ID
        $commented = $wpdb->get_results( $wpdb->prepare( "SELECT comment_post_ID, MAX(comment_ID) AS comment_id FROM {$wpdb->comments} WHERE comment_ID > %d GROUP BY comment_post_ID", max( 0, $list['comment_id'] - 100 ) ) );

        if( !is_array( $commented ) || $wpdb->last_error )
            return false;

        $new_post_ids = array();

        foreach( $commented as $row ){
            $list['comment_id'] = max( $list['comment_id'], (int)$row->comment_id );
            $new_post_ids[]     = (int)$row->comment_post_ID;
        }

        $new_post_ids = array_diff( array_unique( $new_post_ids ), $list['todo'], $list['restricted'], $list['visible'] );
        $changed      = !empty( $new_post_ids ) || $list['comment_id'] > (int)$stored['comment_id'];
        $list['todo'] = array_merge( $list['todo'], array_values( $new_post_ids ) );
    }
    else {
        $comment_id = $wpdb->get_var( "SELECT MAX(comment_ID) FROM {$wpdb->comments}" );
        $candidates = $wpdb->last_error ? false : wppb_get_commented_post_ids( array_merge( array( wppb_get_restriction_meta_post_ids_sql( wppb_pms_restriction_meta_keys( 'rules' ) ) ), wppb_get_pms_rule_post_ids_sql() ) );

        if( false === $candidates )
            return false;

        $list    = array( 'expires' => time() + 12 * HOUR_IN_SECONDS, 'comment_id' => (int)$comment_id, 'todo' => $candidates, 'restricted' => array(), 'visible' => array() );
        $changed = true;
    }

    if( ( $changed || !empty( $list['todo'] ) ) && false === get_transient( 'wppb_cr_pms_lock_' . $name ) ){
        set_transient( 'wppb_cr_pms_lock_' . $name, 1, 30 );

        $list = wppb_check_pms_restricted_comment_posts( $list, microtime( true ) + 2 );

        // the TTL runs to the original expiry, so rewriting the list doesn't keep its earlier results longer
        set_transient( 'wppb_cr_pms_' . $name, array(
            'version'    => $version,
            'expires'    => $list['expires'],
            'comment_id' => $list['comment_id'],
            'todo'       => wppb_pack_post_ids( $list['todo'] ),
            'restricted' => wppb_pack_post_ids( $list['restricted'] ),
            'visible'    => wppb_pack_post_ids( $list['visible'] ),
        ), max( 1, $list['expires'] - time() ) );
        delete_transient( 'wppb_cr_pms_lock_' . $name );
    }

    return array_merge( $list['restricted'], $list['todo'] );
}

function wppb_check_pms_restricted_comment_posts( $list, $deadline ){
    global $pms_is_post_restricted_arr, $pms_show_content;

    $request_state = array( $pms_is_post_restricted_arr, $pms_show_content );
    $pms_show_content = null;

    while( !empty( $list['todo'] ) && microtime( true ) < $deadline ){
        $chunk = array_splice( $list['todo'], 0, 100 );

        $loaded = array();

        foreach( $chunk as $post_id ){
            if( false === wp_cache_get( $post_id, 'posts' ) )
                $loaded[] = $post_id;
        }

        _prime_post_caches( $chunk, false, true );
        update_object_term_cache( $chunk, array_filter( array_unique( array_map( 'get_post_type', $chunk ) ) ) );

        foreach( $chunk as $post_id ){
            $pms_is_post_restricted_arr = array();

            if( pms_is_post_restricted( $post_id ) )
                $list['restricted'][] = $post_id;
            else
                $list['visible'][] = $post_id;
        }

        foreach( $loaded as $post_id ){
            wp_cache_delete( $post_id, 'posts' );
            wp_cache_delete( $post_id, 'post_meta' );
        }
    }

    list( $pms_is_post_restricted_arr, $pms_show_content ) = $request_state;

    return $list;
}

// delta-encoded in base 36 so large lists fit in one object cache item
function wppb_pack_post_ids( $post_ids ){
    sort( $post_ids );

    $gaps     = array();
    $previous = 0;

    foreach( $post_ids as $post_id ){
        $gaps[]   = base_convert( $post_id - $previous, 10, 36 );
        $previous = $post_id;
    }

    return implode( ',', $gaps );
}

function wppb_unpack_post_ids( $packed ){
    $post_ids = array();
    $post_id  = 0;

    foreach( ( $packed === '' ? array() : explode( ',', $packed ) ) as $gap ){
        $post_id   += (int)base_convert( $gap, 36, 10 );
        $post_ids[] = $post_id;
    }

    return $post_ids;
}

// groups visitors as pms_restricted_visitor_cache_key() does, which PMS defines only while it keeps its own list
function wppb_get_pms_visitor_key(){
    $user = wp_get_current_user();
    $key  = 'out';

    if( $user->exists() ){
        $plans = array();

        if( function_exists( 'pms_get_member_subscriptions' ) ){
            foreach( pms_get_member_subscriptions( array( 'user_id' => $user->ID ) ) as $subscription ){
                if( $subscription->status !== 'active' && $subscription->status !== 'canceled' )
                    continue;

                $plans[] = (int)$subscription->subscription_plan_id . ( !empty( $subscription->expiration_date ) && time() > strtotime( $subscription->expiration_date ) ? ':lapsed' : '' );
            }
        }

        sort( $plans );

        $key = 'in|' . implode( ',', $plans ) . '|' . wppb_get_pms_unlocked_dripping_rules( $user->ID ) . ( current_user_can( apply_filters( 'pms_content_restriction_capability', 'pms_bypass_content_restriction' ) ) ? '|bypass' : '' );
    }

    /** This filter is documented in paid-member-subscriptions/includes/functions-content-restriction.php */
    return (string)apply_filters( 'pms_restricted_visitor_cache_key', $key, $user->ID );
}

function wppb_get_pms_unlocked_dripping_rules( $user_id ){
    if( !function_exists( 'pms_in_cd_filter_content' ) )
        return '';

    if( function_exists( 'pms_cd_unlocked_rules_signature' ) )
        return pms_cd_unlocked_rules_signature( $user_id );

    // a key per member when the start dates can't be read
    if( !function_exists( 'pms_get_member' ) )
        return 'member-' . $user_id;

    $unlocked = array();
    $member   = pms_get_member( $user_id );
    $sets     = get_posts( array( 'post_type' => 'pms-content-dripping', 'post_status' => 'active', 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true ) );

    foreach( $sets as $set_id ){
        $subscription = $member->get_subscription( get_post_meta( $set_id, 'pms_content_dripping_set_subscription_plan', true ) );
        $rules        = get_post_meta( $set_id, 'pms-content-dripping-rules', true );

        if( empty( $subscription ) || !in_array( $subscription['status'], array( 'active', 'canceled' ) ) || empty( $rules ) || !is_array( $rules ) )
            continue;

        foreach( $rules as $index => $rule ){
            $delay = ( isset( $rule['delay'] ) ? $rule['delay'] : '' ) . ' ' . ( isset( $rule['delay_unit'] ) ? $rule['delay_unit'] : '' );

            if( !( strtotime( $subscription['start_date'] . '+' . $delay ) > time() ) )
                $unlocked[] = $set_id . '.' . $index;
        }
    }

    return implode( ',', $unlocked );
}

function wppb_pms_restriction_meta_keys( $which = 'all' ){
    $keys = array( 'pms-content-restrict-user-status', 'pms-content-restrict-subscription-plan', 'pms-content-restrict-all-subscription-plans' );

    if( $which === 'all' )
        $keys = array_merge( $keys, array( 'pms_nr_of_rules', 'pms_subscription_plan_status', 'pms-content-dripping-rules', 'pms_content_dripping_set_subscription_plan', 'pms_content_dripping_set_status' ) );

    return $keys;
}

// a unique value, so two concurrent changes can't leave a list built between them looking current
function wppb_flush_pms_comment_restrictions(){
    global $wppb_restricted_comment_post_ids, $wppb_comment_reply_post_ids, $wppb_pms_rule_targets, $wppb_pms_rule_term_taxonomy_ids;

    $wppb_restricted_comment_post_ids = $wppb_comment_reply_post_ids = $wppb_pms_rule_targets = $wppb_pms_rule_term_taxonomy_ids = null;

    update_option( 'wppb_comment_pms_restriction_version', uniqid( '', true ) );
}

function wppb_flush_pms_comment_restrictions_on_meta( $meta_id, $object_id, $meta_key ){
    if( function_exists( 'pms_is_post_restricted' ) && ( in_array( $meta_key, wppb_pms_restriction_meta_keys(), true ) || strpos( (string)$meta_key, 'pms_content_rule_' ) === 0 ) )
        wppb_flush_pms_comment_restrictions();
}

function wppb_flush_pms_comment_restrictions_on_post_terms( $object_id, $tt_ids, $taxonomy ){
    $tt_ids = array_filter( array_map( 'intval', (array)$tt_ids ) );

    if( empty( $tt_ids ) || !function_exists( 'pms_is_post_restricted' ) )
        return;

    $rules = wppb_get_pms_rule_targets();
    $terms = wppb_get_pms_rule_term_taxonomy_ids();

    if( false === $terms || in_array( $taxonomy, $rules['taxonomies'], true ) || array_intersect( $tt_ids, $terms['named'] ) ){
        wppb_flush_pms_comment_restrictions();

        // PMS flushes its own list only for posts already on it and for terms with core restrictions
        if( function_exists( 'pms_flush_restricted_post_query_cache' ) )
            pms_flush_restricted_post_query_cache();
    }
    elseif( array_intersect( $tt_ids, $terms['restricted'] ) )
        wppb_flush_pms_comment_restrictions();
}

function wppb_get_pms_rule_term_taxonomy_ids(){
    global $wpdb, $wppb_pms_rule_term_taxonomy_ids;

    $blog_id = get_current_blog_id();

    if( isset( $wppb_pms_rule_term_taxonomy_ids[$blog_id] ) )
        return $wppb_pms_rule_term_taxonomy_ids[$blog_id];

    $rules = wppb_get_pms_rule_targets();
    $named = empty( $rules['term_ids'] ) ? '' : "SELECT term_taxonomy_id, 'named' AS terms FROM {$wpdb->term_taxonomy} WHERE term_id IN ( " . implode( ',', $rules['term_ids'] ) . ' ) UNION ';

    $rows = $wpdb->get_results( $named . "SELECT tt.term_taxonomy_id, 'restricted' AS terms FROM {$wpdb->termmeta} tm
        INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = tm.term_id
        WHERE tm.meta_key IN ( '" . implode( "', '", wppb_pms_restriction_meta_keys( 'rules' ) ) . "' ) AND tm.meta_value != ''" );

    if( !is_array( $rows ) || $wpdb->last_error )
        return $wppb_pms_rule_term_taxonomy_ids[$blog_id] = false;

    $term_taxonomy_ids = array( 'named' => array(), 'restricted' => array() );

    foreach( $rows as $row )
        $term_taxonomy_ids[$row->terms][] = (int)$row->term_taxonomy_id;

    return $wppb_pms_rule_term_taxonomy_ids[$blog_id] = $term_taxonomy_ids;
}

// PMS applies the rules of plans and Content Dripping sets only while they are active
function wppb_flush_pms_comment_restrictions_on_status( $new_status, $old_status, $post ){
    if( $new_status !== $old_status && in_array( $post->post_type, array( 'pms-subscription', 'pms-content-dripping' ), true ) && function_exists( 'pms_is_post_restricted' ) )
        wppb_flush_pms_comment_restrictions();
}

function wppb_flush_pms_comment_restrictions_on_post_type( $post_id, $post_after, $post_before ){
    if( $post_after->post_type !== $post_before->post_type && function_exists( 'pms_is_post_restricted' ) )
        wppb_flush_pms_comment_restrictions();
}

// a moved comment keeps its ID, so the stored lists, which read only newer IDs, miss the move. Flushed on edit_comment,
// after the save, so a list built in between can't keep the old post
function wppb_flush_pms_comment_restrictions_on_comment_move( $data, $comment ){
    if( isset( $data['comment_post_ID'], $comment['comment_post_ID'] ) && (int)$data['comment_post_ID'] !== (int)$comment['comment_post_ID'] && function_exists( 'pms_is_post_restricted' ) )
        add_action( 'edit_comment', 'wppb_flush_pms_comment_restrictions_after_comment_move' );

    return $data;
}

function wppb_flush_pms_comment_restrictions_after_comment_move(){
    remove_action( 'edit_comment', 'wppb_flush_pms_comment_restrictions_after_comment_move' );
    wppb_flush_pms_comment_restrictions();
}

// MySQL 5.7 and earlier reset AUTO_INCREMENT to MAX(id) + 1 on restart, so new comments can reuse IDs the stored lists already read past
function wppb_flush_pms_comment_restrictions_on_comment_delete( $comment_id ){
    global $wpdb;

    if( function_exists( 'pms_is_post_restricted' ) && (int)$wpdb->get_var( "SELECT MAX(comment_ID) FROM {$wpdb->comments}" ) <= (int)$comment_id )
        wppb_flush_pms_comment_restrictions();
}

if( apply_filters( 'wppb_enable_comment_restriction', true ) ){
    foreach( array( 'added', 'updated', 'deleted' ) as $wppb_meta_action ){
        add_action( $wppb_meta_action . '_post_meta', 'wppb_flush_pms_comment_restrictions_on_meta', 10, 3 );
        add_action( $wppb_meta_action . '_term_meta', 'wppb_flush_pms_comment_restrictions_on_meta', 10, 3 );
    }

    add_action( 'added_term_relationship', 'wppb_flush_pms_comment_restrictions_on_post_terms', 10, 3 );
    add_action( 'deleted_term_relationships', 'wppb_flush_pms_comment_restrictions_on_post_terms', 10, 3 );
    add_action( 'transition_post_status', 'wppb_flush_pms_comment_restrictions_on_status', 10, 3 );
    add_action( 'post_updated', 'wppb_flush_pms_comment_restrictions_on_post_type', 10, 3 );
    add_filter( 'wp_update_comment_data', 'wppb_flush_pms_comment_restrictions_on_comment_move', 10, 2 );
    add_action( 'deleted_comment', 'wppb_flush_pms_comment_restrictions_on_comment_delete' );
}

function wppb_get_restriction_meta_post_ids_sql( $meta_keys ){
    global $wpdb;

    $meta_keys = "'" . implode( "', '", $meta_keys ) . "'";

    return "SELECT post_id AS ID FROM {$wpdb->postmeta} WHERE meta_key IN ( $meta_keys ) AND meta_value != ''
        UNION SELECT tr.object_id FROM {$wpdb->termmeta} tm
            INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = tm.term_id
            INNER JOIN {$wpdb->term_relationships} tr ON tr.term_taxonomy_id = tt.term_taxonomy_id
            WHERE tm.meta_key IN ( $meta_keys ) AND tm.meta_value != ''";
}

function wppb_get_pms_rule_targets(){
    global $wppb_pms_rule_targets;

    $blog_id = get_current_blog_id();

    if( isset( $wppb_pms_rule_targets[$blog_id] ) )
        return $wppb_pms_rule_targets[$blog_id];

    $targets = array( 'post_types' => array(), 'taxonomies' => array(), 'term_ids' => array(), 'post_ids' => array() );

    if( class_exists( 'PMS_IN_Meta_Box_Subscription_Content_Restriction' ) && function_exists( 'pms_get_subscription_plans' ) ){
        foreach( pms_get_subscription_plans() as $plan ){
            $nr_of_rules = (int)get_post_meta( $plan->id, 'pms_nr_of_rules', true );

            for( $rule = 1; $rule <= $nr_of_rules; $rule++ ){
                $post_type       = get_post_meta( $plan->id, 'pms_content_rule_post_type_' . $rule, true );
                $rule_taxonomies = get_post_meta( $plan->id, 'pms_content_rule_taxonomies_' . $rule, true );

                if( empty( $post_type ) )
                    continue;

                if( empty( $rule_taxonomies ) ){
                    $targets['post_types'][] = $post_type;
                    continue;
                }

                foreach( explode( ',', $rule_taxonomies ) as $taxonomy ){
                    $rule_terms = get_post_meta( $plan->id, 'pms_content_rule_tax_terms_' . $post_type . '_' . $taxonomy, true );

                    if( empty( $rule_terms ) )
                        $targets['taxonomies'][] = $taxonomy;
                    else
                        $targets['term_ids'] = array_merge( $targets['term_ids'], wp_parse_id_list( $rule_terms ) );
                }
            }
        }
    }

    if( function_exists( 'pms_in_cd_filter_content' ) ){
        $sets = get_posts( array( 'post_type' => 'pms-content-dripping', 'post_status' => 'active', 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true ) );

        foreach( $sets as $set_id ){
            $rules = get_post_meta( $set_id, 'pms-content-dripping-rules', true );

            foreach( ( is_array( $rules ) ? $rules : array() ) as $rule ){
                if( empty( $rule['type'] ) || empty( $rule['content'] ) )
                    continue;

                if( $rule['type'] == 'pms_list_of_posts' )
                    $targets['post_ids'] = array_merge( $targets['post_ids'], wp_parse_id_list( $rule['content'] ) );
                else
                    $targets['term_ids'] = array_merge( $targets['term_ids'], wp_parse_id_list( $rule['content'] ) );
            }
        }
    }

    return $wppb_pms_rule_targets[$blog_id] = array_map( 'array_unique', $targets );
}

function wppb_get_pms_rule_post_ids_sql(){
    global $wpdb;

    $targets   = wppb_get_pms_rule_targets();
    $queries   = array();
    $relations = "SELECT tr.object_id AS ID FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id WHERE ";

    if( !empty( $targets['post_types'] ) )
        $queries[] = "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ( '" . implode( "', '", esc_sql( $targets['post_types'] ) ) . "' )";

    if( !empty( $targets['taxonomies'] ) )
        $queries[] = $relations . "tt.taxonomy IN ( '" . implode( "', '", esc_sql( $targets['taxonomies'] ) ) . "' )";

    if( !empty( $targets['term_ids'] ) )
        $queries[] = $relations . 'tt.term_id IN ( ' . implode( ',', $targets['term_ids'] ) . ' )';

    if( !empty( $targets['post_ids'] ) )
        $queries[] = "SELECT ID FROM {$wpdb->posts} WHERE ID IN ( " . implode( ',', $targets['post_ids'] ) . ' )';

    return $queries;
}

function wppb_get_commented_post_ids( $post_id_queries ){
    global $wpdb;

    if( empty( $post_id_queries ) )
        return array();

    // one derived table, read once; MySQL can run an IN ( ... UNION ... ) subquery again for every row
    // query() rather than get_col() alone, which returns an empty list for a failed query too
    if( false === $wpdb->query( "SELECT DISTINCT c.comment_post_ID FROM {$wpdb->comments} c INNER JOIN ( " . implode( ' UNION ', $post_id_queries ) . " ) candidates ON candidates.ID = c.comment_post_ID" ) )
        return false;

    return array_map( 'intval', $wpdb->get_col() );
}

function wppb_get_commented_post_ids_in( $post_ids ){
    global $wpdb;

    $commented_post_ids = array();

    foreach( array_chunk( array_unique( $post_ids ), 5000 ) as $chunk ){
        if( false === $wpdb->query( "SELECT DISTINCT comment_post_ID FROM {$wpdb->comments} WHERE comment_post_ID IN ( " . implode( ',', $chunk ) . ' )' ) )
            return false;

        $commented_post_ids = array_merge( $commented_post_ids, $wpdb->get_col() );
    }

    return array_map( 'intval', $commented_post_ids );
}

// comment feeds load their comments with their own query, which skips the_comments
if( apply_filters( 'wppb_enable_comment_restriction', true ) )
    add_action( 'wp', 'wppb_exclude_restricted_comments_from_feeds' );

function wppb_exclude_restricted_comments_from_feeds(){
    global $wp_query;

    if( !is_comment_feed() || empty( $wp_query->comments ) )
        return;

    $wp_query->comments      = array_values( wppb_exclude_restricted_comments( $wp_query->comments, $wp_query ) );
    $wp_query->comment_count = count( $wp_query->comments );
}

// the single-comment REST route loads its comment with get_comment(), which skips the_comments.
// Only reads are checked: core already limits edits and deletes to users who can moderate the comment.
if( apply_filters( 'wppb_enable_comment_restriction', true ) )
    add_filter( 'rest_request_before_callbacks', 'wppb_restrict_rest_single_comment', 10, 3 );

function wppb_restrict_rest_single_comment( $response, $handler, $request ){
    if( is_wp_error( $response ) || !in_array( $request->get_method(), array( 'GET', 'HEAD' ), true ) || !is_array( $handler['callback'] ) || !( $handler['callback'][0] instanceof WP_REST_Comments_Controller ) || empty( $request['id'] ) )
        return $response;

    $comment = get_comment( (int)$request['id'] );

    if( !empty( $comment ) && !current_user_can( 'edit_comment', $comment->comment_ID ) && empty( wppb_exclude_restricted_comments( array( $comment ), null ) ) )
        return new WP_Error( 'rest_cannot_read', __( 'Sorry, you are not allowed to read this comment.', 'profile-builder' ), array( 'status' => rest_authorization_required_code() ) );

    return $response;
}


/**
 * Clean the LearnDash post type slug before output
 * - displayed in Content Restriction Meta-box settings description
 */
function wppb_ld_handle_cr_settings_description_cpt( $post_type ) {

    if ( substr( $post_type, 0, 5 ) === "sfwd-" ) {
        $post_type = substr( $post_type, 5 );

        if ( substr( $post_type, -1 ) === "s" )
            $post_type = substr( $post_type, 0, -1 );

    }

    return $post_type;
}
add_filter( 'wppb_content_restrict_settings_description_cpt', 'wppb_ld_handle_cr_settings_description_cpt', 20 );


/**
 * WooCommerce specific filters
 */
if( function_exists( 'wc_get_page_id' ) ) {

    /**
     * Function that restricts product content
     *
     * @param $output What is returned
     * @return string
     */
    function wppb_woo_restrict_product_content( $output ){
        global $post, $user_ID;

        if ( strpos( $post->post_password, 'wppb_woo_product_restricted_' ) !== false ) {

            // user does not have access, filter the content
            $output = '';

            // check if restricted post preview is set
            $settings       = get_option( 'wppb_content_restriction_settings' );
            $preview_option = ( !empty( $settings['post_preview'] ) ? $settings['post_preview'] : '' );

            if ( !empty($preview_option) && ($preview_option != 'none') ) {
                // display product title

                ob_start();

                echo '<div class="summary entry-summary">';
                wc_get_template( 'single-product/title.php' );
                echo '</div>';

                $output = ob_get_clean();
            }

            if( !is_user_logged_in() )
                $message = wppb_content_restriction_process_content_message( 'logged_out', $user_ID, $post->ID );
            else if( !wppb_woo_is_product_purchasable() && !wppb_content_restriction_is_post_restricted() )
                $message = wppb_content_restriction_process_content_message( 'purchasing_restricted', $user_ID, $post->ID );
            else 
                $message = wppb_content_restriction_process_content_message( 'logged_in', $user_ID, $post->ID );
                
            $message = '<div class="woocommerce"><div class="woocommerce-info wppb-woo-restriction-message wppb-woo-restricted-product-purchasing-message">' . $message . '</div></div>';

            $output .= do_shortcode( $message );

            $post->post_password = null;

        }

        return $output;
    }

    /**
     * Function that checks if current user can purchase the product
     *
     * @param string|WC_Product $product The product
     * @return bool
     */
    function wppb_woo_is_product_purchasable( $product = '' ){
        global $user_ID, $post;

        if ( empty($product) )
            $product = wc_get_product( $post->ID );

        if( false == $product )
            return false;

        /**
         * Show "buy now" for the `manage_options` and `pms_bypass_content_restriction` capabilities
         */
        if( current_user_can( 'manage_options' ) )
            return true;

        // if is variation, use the id of the parent product
        if ( $product->is_type( 'variation' ) )
            $product_id = $product->get_parent_id();
        else
            $product_id = $product->get_id();

        // Get subscription plans that can purchase this product
        $user_status        = get_post_meta( $product_id, 'wppb-purchase-restrict-user-status', true );
        $product_user_roles = get_post_meta( $product_id, 'wppb-purchase-restrict-user-role' );

        if( empty( $user_status ) && empty( $product_user_roles ) ) {
            //everyone can purchase
            return true;

        } else if( !empty( $product_user_roles ) && is_user_logged_in() ) {

            $user_data = get_userdata( $user_ID );
            foreach( $product_user_roles as $product_user_role ) {
                foreach( $user_data->roles as $role ) {
                    if( $product_user_role == $role ) {
                        return true;
                    }
                }
            }

            return false;

        } else if ( !is_user_logged_in() && (
                    ( !empty( $user_status ) && $user_status == 'loggedin' ) || ( !empty( $product_user_roles ) )
                ) ) {

            return false;
        }

        return true;
    }

    /**
     * Restrict the Shop page
     *
     * @param $template The shop page template to return
     * @return string
     */
    function wppb_woo_restrict_shop_page($template){

        // check if we're on the Shop page (set under WooCommerce Settings -> Products -> Display)
        if (is_post_type_archive('product') || is_page(wc_get_page_id('shop'))) {

            // get the ID of the shop page
            $post_id = wc_get_page_id('shop');

            if (($post_id != -1) && wppb_check_content_restriction_on_post_id($post_id)) {

                $shop_page = get_post($post_id);

                setup_postdata($shop_page);

                $template = WPPB_PLUGIN_DIR . 'features/content-restriction/templates/archive-product.php';

                wp_reset_postdata();
            }

        }

        return $template;
    }
    add_filter( 'template_include', 'wppb_woo_restrict_shop_page', 40 );

    /**
     * Restrict single product view by marking restricted products as password-protected
     *
     * - Runs on 'template_redirect' so it executes early enough for both classic and block themes
     * - Applies only to 'message' restriction type. Redirect mode is handled separately
     */
    function wppb_woo_maybe_password_protect_product(){
        global $post;

        if ( ! is_singular( 'product' ) || empty( $post ) || empty( $post->ID ) )
            return;

        $post_restriction_type = get_post_meta( $post->ID, 'wppb-content-restrict-type', true );
        $settings              = get_option( 'wppb_content_restriction_settings', array() );

        if ( $post_restriction_type == 'default' || empty( $post_restriction_type ) )
            $post_restriction_type = ( ! empty( $settings['restrict_type'] ) ? $settings['restrict_type'] : 'message' );

        if ( $post_restriction_type !== 'message' )
            return;

        // if the product is restricted and doesn't already require a password, set a temporary password before Woo renders product templates
        if ( wppb_content_restriction_is_post_restricted( $post->ID ) && ! post_password_required() ) {
            $post->post_password = uniqid( 'wppb_woo_product_restricted_' );

            if ( ! has_filter( 'the_password_form', 'wppb_woo_restrict_product_content' ) )
                add_filter( 'the_password_form', 'wppb_woo_restrict_product_content' );
        }
    }
    add_action( 'template_redirect', 'wppb_woo_maybe_password_protect_product', 0 );


    /**
     * Function that hides the price for view-restricted products
     *
     * @param float $price The product price
     * @param WC_Product $product The product
     * @return string
     */
    function wppb_woo_hide_restricted_product_price( $price, WC_Product $product ){
        // check if current user can view this product, and if not, remove the price
        if ( wppb_woo_is_product_view_restricted( $product ) ) {

            $price = '';
        }

        return $price;
    }
    add_filter( 'woocommerce_get_price_html', 'wppb_woo_hide_restricted_product_price', 9, 2);


    /**
     * Function that checks if the current user can't view a product
     *
     * @param WC_Product $product The product
     * @return bool
     */
    function wppb_woo_is_product_view_restricted( $product ){
        $product_id = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();

        return ! empty( $product_id ) && wppb_content_restriction_is_post_restricted( $product_id );
    }

    /**
     * Function that returns the name of the WooCommerce Store API route that handles a REST request
     *
     * @param array $handler The REST route handler
     * @return string
     */
    function wppb_woo_get_store_api_route_name( $handler ){
        $namespace = 'Automattic\\WooCommerce\\StoreApi\\Routes\\V1\\';

        if ( empty( $handler['callback'] ) || ! is_array( $handler['callback'] ) || ! is_object( $handler['callback'][0] ) )
            return '';

        $route_class = get_class( $handler['callback'][0] );

        return strpos( $route_class, $namespace ) === 0 ? substr( $route_class, strlen( $namespace ) ) : '';
    }

    /**
     * Function that hides a view-restricted product's data in a Store API product response item
     *
     * @param array $item The Store API product data
     * @return array
     */
    function wppb_woo_hide_restricted_store_api_product( $item ){
        $product = empty( $item['id'] ) ? false : wc_get_product( $item['id'] );

        if ( ! $product || ! wppb_woo_is_product_view_restricted( $product ) )
            return $item;

        $item['description']       = '';
        $item['short_description'] = '';
        $item['prices']            = (object) array_merge( (array) $item['prices'], array( 'price' => '', 'regular_price' => '', 'sale_price' => '', 'price_range' => null ) );

        return $item;
    }

    /**
     * Function that hides view-restricted products' data in WooCommerce Store API product responses and cart cross-sells. It runs for
     * REST requests and for the Store API data WooCommerce blocks hydrate into pages, which skips the REST server hooks.
     *
     * @param WP_REST_Response|WP_Error|mixed $response The route response
     * @param array $handler The REST route handler
     * @return WP_REST_Response|WP_Error|mixed
     */
    function wppb_woo_hide_restricted_store_api_products( $response, $handler ){
        if ( ! $response instanceof WP_REST_Response || $response->is_error() || ! is_array( $response->get_data() ) )
            return $response;

        $data       = $response->get_data();
        $route_name = wppb_woo_get_store_api_route_name( $handler );

        if ( $route_name === 'Products' )
            $data = array_map( 'wppb_woo_hide_restricted_store_api_product', $data );
        else if ( in_array( $route_name, array( 'ProductsById', 'ProductsBySlug' ), true ) )
            $data = wppb_woo_hide_restricted_store_api_product( $data );
        else if ( $route_name !== '' && ! empty( $data['cross_sells'] ) )
            $data['cross_sells'] = array_map( 'wppb_woo_hide_restricted_store_api_product', $data['cross_sells'] );

        $response->set_data( $data );

        return $response;
    }
    add_filter( 'rest_request_after_callbacks', 'wppb_woo_hide_restricted_store_api_products', 10, 2 );
    add_filter( 'woocommerce_hydration_request_after_callbacks', 'wppb_woo_hide_restricted_store_api_products', 10, 2 );

    /**
     * Function that returns the IDs of the published products the current user can't view, together with their variations.
     * The restriction check only reads a product's restriction meta and restricted terms, so it runs once per group of products that share them.
     *
     * @return array
     */
    function wppb_woo_get_view_restricted_product_ids(){
        global $wpdb, $pms_is_post_restricted_arr;

        $restriction_meta_keys = array( 'wppb-content-restrict-user-status', 'wppb-content-restrict-user-role' );
        $facts                 = array();

        $meta_rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT pm.post_id, pm.meta_key, pm.meta_value FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
            WHERE pm.meta_key IN ( %s, %s ) AND p.post_type = 'product' AND p.post_status = 'publish'",
            $restriction_meta_keys
        ) );

        foreach ( $meta_rows as $row )
            $facts[ $row->post_id ][] = $row->meta_key . '=' . $row->meta_value;

        // The Profile Builder Taxonomy add-on picks a post's restricting term by wppb-content-restrict-type, which terms saved without
        // restriction rules also get, so such a term changes the check's answer for a product that is in it and in a restricted term
        $term_rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT tr.object_id, tr.term_taxonomy_id, tt.term_id IN ( SELECT term_id FROM {$wpdb->termmeta} WHERE meta_key IN ( %s, %s ) ) AS restricts
            FROM {$wpdb->term_relationships} tr
            INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
            INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id
            WHERE p.post_type = 'product' AND p.post_status = 'publish'
            AND tt.term_id IN ( SELECT term_id FROM {$wpdb->termmeta} WHERE meta_key IN ( %s, %s, %s ) )",
            array_merge( $restriction_meta_keys, $restriction_meta_keys, array( 'wppb-content-restrict-type' ) )
        ) );

        $term_facts = array();

        foreach ( $term_rows as $row ) {
            $term_facts[ $row->object_id ][] = 'term=' . $row->term_taxonomy_id;

            if ( $row->restricts )
                $facts += array( $row->object_id => array() );
        }

        // Only products with restriction meta or a restricted term can be restricted, so products whose terms merely have a type are skipped
        foreach ( $facts as $product_id => $product_facts ) {
            if ( isset( $term_facts[ $product_id ] ) )
                $facts[ $product_id ] = array_merge( $product_facts, $term_facts[ $product_id ] );
        }

        // The check lets through a product PMS already restricts without reading its rules, so it can't answer for products PMS doesn't restrict
        foreach ( (array) $pms_is_post_restricted_arr as $post_id => $is_restricted ) {
            if ( $is_restricted && isset( $facts[ $post_id ] ) )
                $facts[ $post_id ][] = 'pms';
        }

        $groups = array();

        foreach ( $facts as $product_id => $product_facts ) {
            sort( $product_facts );
            $groups[ wp_json_encode( $product_facts ) ][] = (int) $product_id;
        }

        $representatives = array();

        foreach ( $groups as $product_ids )
            $representatives[] = $product_ids[0];

        _prime_post_caches( $representatives, true, true );

        $restricted_ids = array();

        foreach ( $groups as $product_ids ) {
            if ( wppb_content_restriction_is_post_restricted( $product_ids[0] ) )
                $restricted_ids = array_merge( $restricted_ids, $product_ids );
        }

        if ( empty( $restricted_ids ) )
            return array();

        return array_merge( $restricted_ids, get_posts( array( 'post_type' => 'product_variation', 'post_status' => 'publish', 'posts_per_page' => -1, 'post_parent__in' => $restricted_ids, 'fields' => 'ids' ) ) );
    }

    /**
     * Function that answers a Store API products or collection data request without the products the current user can't view. Collection
     * data always leaves them out, since its counts and price range over a single included product reveal that product's data. The products
     * route leaves them out when Exclude Restricted Posts is on, and otherwise only when it filters or sorts by price, since whether a product
     * matches such a request reveals its hidden price. It runs for REST requests and for hydrated ones.
     *
     * @param mixed $result The dispatch result, null unless another filter answered the request
     * @param WP_REST_Request $request The request
     * @param string $route The matched route
     * @param array $handler The REST route handler
     * @return mixed
     */
    function wppb_woo_dispatch_store_api_product_request( $result, $request, $route, $handler ){
        global $wppb_woo_store_api_query_exclusions;

        if ( $result !== null )
            return $result;

        $route_name = wppb_woo_get_store_api_route_name( $handler );

        if ( $route_name === 'Products' ) {
            $settings = get_option( 'wppb_content_restriction_settings' );
            $applies  = ( isset( $settings['excludePosts'] ) && $settings['excludePosts'] == 'yes' ) || ! empty( $request['min_price'] ) || ! empty( $request['max_price'] ) || $request['orderby'] === 'price';
        } else {
            $applies = $route_name === 'ProductCollectionData';
        }

        if ( ! $applies )
            return $result;

        $restricted_ids = wppb_woo_get_view_restricted_product_ids();

        if ( empty( $restricted_ids ) )
            return $result;

        // WooCommerce caches collection data by query vars for all viewers, so the excluded IDs must be part of them, in a stable order.
        // Hydrated requests can carry the raw query string value. Keyed entries, such as the visibility tag Paid Member Subscriptions adds
        // for the same reason, stay as they are.
        if ( $route_name === 'ProductCollectionData' ) {
            sort( $restricted_ids );

            $exclude = empty( $request['exclude'] ) ? array() : $request['exclude'];
            $tags    = is_array( $exclude ) ? array_filter( $exclude, 'is_string', ARRAY_FILTER_USE_KEY ) : array();
            $ids     = is_array( $exclude ) ? array_diff_key( $exclude, $tags ) : $exclude;

            $request->set_param( 'exclude', array_merge( empty( $ids ) ? array() : wp_parse_id_list( $ids ), $restricted_ids ) + $tags );
        }

        $wppb_woo_store_api_query_exclusions[] = $restricted_ids;

        try {
            return call_user_func( $handler['callback'], $request );
        } finally {
            array_pop( $wppb_woo_store_api_query_exclusions );
        }
    }
    add_filter( 'rest_dispatch_request', 'wppb_woo_dispatch_store_api_product_request', 10, 4 );
    // After callbacks that only adjust the hydrated request, such as Paid Member Subscriptions' own exclusion, since this one answers it
    add_filter( 'woocommerce_hydration_dispatch_request', 'wppb_woo_dispatch_store_api_product_request', 20, 4 );

    /**
     * Function that leaves view-restricted products out of the queries run while a Store API products or collection data request is being answered.
     * The route's include and on_sale=true params become post__in, which makes WP_Query ignore post__not_in, so the products are excluded in SQL.
     *
     * @param string $where The WHERE clause of the query
     * @return string
     */
    function wppb_woo_exclude_restricted_products_from_store_api_queries( $where ){
        global $wpdb, $wppb_woo_store_api_query_exclusions;

        if ( empty( $wppb_woo_store_api_query_exclusions ) )
            return $where;

        $restricted_ids = array_unique( call_user_func_array( 'array_merge', $wppb_woo_store_api_query_exclusions ) );

        return $where . " AND {$wpdb->posts}.ID NOT IN (" . implode( ',', array_map( 'absint', $restricted_ids ) ) . ")";
    }
    add_filter( 'posts_where', 'wppb_woo_exclude_restricted_products_from_store_api_queries' );

    /**
     * Function that hides a view-restricted product's variation data that WooCommerce sends to the product page
     *
     * @param array $variation_data The variation data
     * @param WC_Product_Variable $product The variable product
     * @return array
     */
    function wppb_woo_hide_restricted_variation_data( $variation_data, $product ){
        if ( ! wppb_woo_is_product_view_restricted( $product ) )
            return $variation_data;

        $variation_data['variation_description'] = '';
        $variation_data['display_price']         = 0;
        $variation_data['display_regular_price'] = 0;

        return $variation_data;
    }
    add_filter( 'woocommerce_available_variation', 'wppb_woo_hide_restricted_variation_data', 10, 2 );


    /**
     * Function that hides the product image thumbnail for view-restricted products
     *
     */
    function wppb_woo_maybe_remove_product_thumbnail(){
        global $post, $wppb_woo_product_thumbnail_restricted;

        $wppb_woo_product_thumbnail_restricted = false;

        // skip if the product thumbnail is not shown anyway
        if ( ! has_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail' ) ) {
            return;
        }

        // if product is view restricted, do not display the product thumbnail
        if ( wppb_content_restriction_is_post_restricted($post->ID) ) {

            // indicate that we removed the product thumbnail
            $wppb_woo_product_thumbnail_restricted = true;

            // remove the product thumbnail and replace it with the placeholder image
            remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail' );
            add_action( 'woocommerce_before_shop_loop_item_title', 'wppb_woo_template_loop_product_thumbnail_placeholder', 10 );
        }

    }
    add_action( 'woocommerce_before_shop_loop_item_title', 'wppb_woo_maybe_remove_product_thumbnail', 5 );


    // return placeholder thumbnail instead of image for view-restricted products
    function wppb_woo_template_loop_product_thumbnail_placeholder(){
        if ( wc_placeholder_img_src() ) {

            echo wp_kses_post( wc_placeholder_img( 'shop_catalog' ) );
        }
    }

    // restore product thumbnail for the next product in the loop
    function wppb_woo_restore_product_thumbnail(){
        global $wppb_woo_product_thumbnail_restricted;

        if (  $wppb_woo_product_thumbnail_restricted
            && ! has_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail' ) ) {

            add_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10 );
            remove_action( 'woocommerce_before_shop_loop_item_title', 'wppb_woo_template_loop_product_thumbnail_placeholder' );
        }
    }
    add_action( 'woocommerce_after_shop_loop_item_title', 'wppb_woo_restore_product_thumbnail', 5 );


    /**
     * Function that restricts product purchasing
     *
     * @param boolean $purchasable Whether the product is purchasable or not
     * @param $product The product
     * @return bool
     */
    function wppb_woo_product_is_purchasable( $purchasable, $product ){

        // if the product is a variation, we need to grab the parent product before checking if it is purchasable
        if( $product->is_type( array( 'variation' ) ) ){
            $product = wc_get_product( $product->get_parent_id() );
        }

        if ( wppb_content_restriction_is_post_restricted( $product->get_id() ) || !wppb_woo_is_product_purchasable( $product ) )
            $purchasable = false;

        // double-check for variations; if parent is not purchasable, then neither should be the variation
        // NOTE: This was removed because it doesn't make sense for varations. We need to check if the product that we receive is a variation and go directly
        // to the parent product to check settings
        // if ( $purchasable && $product->is_type( array( 'variation' ) ) ) {

        //     $parent = wc_get_product( $product->get_parent_id() );

        //     if( !empty( $parent ) && is_object( $parent ) )
        //         $purchasable = $parent->is_purchasable();

        // }

        return $purchasable;

    }
    add_filter( 'woocommerce_is_purchasable', 'wppb_woo_product_is_purchasable', 10, 2 );
    add_filter( 'woocommerce_variation_is_purchasable', 'wppb_woo_product_is_purchasable', 10, 2 );

    /**
     * Function that shows the product purchasing restricted message
     *
     **/
    function wppb_woo_single_product_purchasing_restricted_message(){
        global $wppb_show_content, $post;

        if( empty( $post->ID ) )
            return;

        // View restrictions already render their own message
        if( wppb_content_restriction_is_post_restricted( $post->ID ) ) {
            return;
        }

        if ( !wppb_woo_is_product_purchasable() ) {

            // product purchasing is restricted
            $wppb_show_content = false;

            if( is_user_logged_in() )
                $message = wppb_content_restriction_process_content_message( 'purchasing_restricted', get_current_user_id(), $post->ID );
            else 
                $message = wppb_content_restriction_process_content_message( 'logged_out', get_current_user_id(), $post->ID );

            echo wp_kses_post( $message );
        }
    }
    add_action( 'woocommerce_single_product_summary', 'wppb_woo_single_product_purchasing_restricted_message', 30 );

    // Apply wpautop() to "purchasing restricted" messages as well
    add_filter( 'wppb_content_restriction_message_purchasing_restricted', 'wppb_content_restriction_message_wpautop', 30, 1 );

}

/**
 * Exclude Restricted Posts From Query
 */
 if( isset( $wppb_cr_settings['excludePosts'] ) && $wppb_cr_settings['excludePosts'] == 'yes' ) {
	 add_action( 'pre_get_posts', 'wppb_exclude_post_from_query', 40 );
	 function wppb_exclude_post_from_query( $query ) {

		 // WordPress searches for any term with a length, "0" included
		 $search          = $query->get( 's' );
		 $has_search_term = is_scalar( $search ) && strlen( (string) $search ) > 0;

		 // a search term turns the 404 of a singular request into an answer about the post's content
		 if( is_admin() || ( is_singular() && !$has_search_term ) )
			 return;

		 if( isset( $query->query_vars['wc_query'] ) && $query->query_vars['wc_query'] == 'product_query' )
			 return;

		 // Skip Ultimate Member queries, but not searches: any visitor can add these public query vars to one
		 if( !$has_search_term && ( isset( $query->query_vars['um_action'] ) || isset( $query->query_vars['um_user'] ) ) )
			 return;

		 if( $query->is_main_query() || $has_search_term )
			 $query->query_vars = wppb_exclude_restricted_posts_from_query_vars( $query->query_vars );
	 }

	 //Remove restricted forums from the main bbPress query
	 add_filter( 'bbp_after_has_forums_parse_args', 'wppb_exclude_restricted_forums_from_main_query' );
	 function wppb_exclude_restricted_forums_from_main_query( $vars ) {
		 return wppb_exclude_restricted_posts_from_query_vars( $vars );
	 }

	 //Alters the output of the query that displays the Category Archive (including Shop) pages, filtering the restricted products from the output
	 add_action( 'pre_get_posts', 'wppb_exclude_restricted_products_from_woocoommerce_category_queries', 11 );
	 function wppb_exclude_restricted_products_from_woocoommerce_category_queries( $query ) {

		 if( is_admin() || !function_exists('wppb_content_restriction_is_post_restricted') )
			 return;

		 if( isset( $query->query_vars['wc_query'] ) && $query->query_vars['wc_query'] == 'product_query' ){

			 remove_action( 'pre_get_posts', 'wppb_exclude_restricted_products_from_woocoommerce_category_queries', 11 );

			 $args = $query->query_vars;
			 $args['suppress_filters'] = true;
			 $args['posts_per_page'] = -1;

			 $previous_restricted_ids = $query->get( 'post__not_in' );
			 if ( ! is_array( $previous_restricted_ids ) ) {
				 $previous_restricted_ids = array();
			 }

			 $transient_key = 'wppb_cr_products_' . md5( serialize( $args ) );
			 if ( false === ( $products = get_transient( $transient_key ) ) ) {
				 $products = wc_get_products( $args );
				 set_transient( $transient_key, $products, 2 * HOUR_IN_SECONDS );
			 }

			 $product_ids = array();

			 foreach ($products as $product) {
				 $product_ids[] = $product->get_id();
			 }

			 $restricted_ids = array_filter( $product_ids, 'wppb_content_restriction_is_post_restricted' );

			 $updated_restricted_ids = array_merge( $previous_restricted_ids, $restricted_ids );
			 $query->set( 'post__not_in', $updated_restricted_ids );

		 }

	 }

	 //Alters the output of the [products] shortcode from WooCommerce, filtering restricted products from the output
	 add_filter( 'woocommerce_shortcode_products_query', 'wppb_exclude_restricted_products_from_woocoommerce_products_shortcode_queries' );
	 function wppb_exclude_restricted_products_from_woocoommerce_products_shortcode_queries( $query_args ) {
		 if( !is_admin() && function_exists('wppb_content_restriction_is_post_restricted') ) {
			 $posts_per_page = $query_args['posts_per_page'];

			 $query_args['suppress_filters'] = true;
			 $query_args['posts_per_page'] = '-1';

			 $products = wc_get_products($query_args);

			 $query_args['posts_per_page'] = $posts_per_page;

			 $product_ids = array();

			 foreach ($products as $product) {
				 $product_ids[] = $product->get_id();
			 }

			 $previous_restricted_ids = isset($query_args['post__not_in']) ? $query_args['post__not_in'] : array();

			 if ( ! is_array( $previous_restricted_ids ) ) {
				 $previous_restricted_ids = array();
			 }

			 $restricted_ids = array_filter( $product_ids, 'wppb_content_restriction_is_post_restricted' );
			 $updated_restricted_ids = array_merge( $previous_restricted_ids, $restricted_ids );

			 $query_args['post__not_in'] = $updated_restricted_ids;
		 }

		 return $query_args;
	 }

	 // Exclude restricted posts from Elementor
	 add_filter( 'elementor/query/query_args', 'wppb_exclude_posts_from_elementor' );
	 function wppb_exclude_posts_from_elementor( $query_args ) {

		 // check if the form is being displayed in the Elementor editor
		 $is_elementor_edit_mode = false;
		 if( class_exists ( '\Elementor\Plugin' ) ){
			 $is_elementor_edit_mode = \Elementor\Plugin::$instance->editor->is_edit_mode();
		 }

		 if ( !$is_elementor_edit_mode && !is_admin() )
			 $query_args = wppb_exclude_restricted_posts_from_query_vars( $query_args );

		 return $query_args;
	 }

	 /*
	  * Marks a query to leave out the posts restricted for the current visitor. The exclusion goes in its WHERE clause, so that
	  * it holds for every page, for the number of matches, and for a query by p or post__in, where post__not_in is ignored.
	  */
	 function wppb_exclude_restricted_posts_from_query_vars( $query_vars ) {
		 $query_vars['wppb_exclude_restricted_posts'] = true;

		 // posts_where and the_posts don't run on a query that suppresses filters
		 if( !empty( $query_vars['suppress_filters'] ) ) {
			 $restricted_ids = wppb_content_restriction_get_restricted_post_ids();

			 if( false === $restricted_ids ) {
				 $query_vars['p'] = $query_vars['page_id'] = $query_vars['attachment_id'] = 0;
				 $query_vars['post__in'] = array( 0 );

				 return $query_vars;
			 }

			 if( empty( $restricted_ids ) )
				 return $query_vars;

			 $query_vars['post__not_in'] = array_merge( isset( $query_vars['post__not_in'] ) ? wp_parse_id_list( $query_vars['post__not_in'] ) : array(), $restricted_ids );

			 // post__not_in is ignored when post__in or a post ID is set, and page_id replaces the whole WHERE clause
			 if( !empty( $query_vars['post__in'] ) )
				 $query_vars['post__in'] = array_values( array_diff( wp_parse_id_list( $query_vars['post__in'] ), $restricted_ids ) ) ?: array( 0 );

			 foreach( array( 'p', 'page_id', 'attachment_id' ) as $id_var ) {
				 if( !empty( $query_vars[$id_var] ) && is_scalar( $query_vars[$id_var] ) && in_array( absint( $query_vars[$id_var] ), $restricted_ids, true ) ) {
					 $query_vars['p'] = $query_vars['page_id'] = $query_vars['attachment_id'] = 0;
					 $query_vars['post__in'] = array( 0 );
				 }
			 }
		 }

		 return $query_vars;
	 }

	 add_filter( 'posts_where', 'wppb_exclude_restricted_posts_where', 20, 2 );
	 function wppb_exclude_restricted_posts_where( $where, $query ) {
		 global $wpdb;

		 if( !$query->get( 'wppb_exclude_restricted_posts' ) )
			 return $where;

		 $restricted_ids = wppb_content_restriction_get_restricted_post_ids();

		 if( false === $restricted_ids )
			 return $where . ' AND 1 = 0';

		 if( empty( $restricted_ids ) )
			 return $where;

		 return $where . " AND {$wpdb->posts}.ID NOT IN ( " . implode( ',', array_map( 'intval', $restricted_ids ) ) . ' )';
	 }

	 // the list misses a post restricted by other code, and core adds sticky posts to the results with a query of its own
	 add_filter( 'the_posts', 'wppb_remove_restricted_posts_from_results', 10, 2 );
	 function wppb_remove_restricted_posts_from_results( $posts, $query = null ) {
		 if( empty( $posts ) || !is_array( $posts ) || !$query instanceof WP_Query || !$query->get( 'wppb_exclude_restricted_posts' ) )
			 return $posts;

		 foreach( $posts as $key => $post ) {
			 if( isset( $post->ID ) && wppb_content_restriction_is_post_restricted( $post->ID ) )
				 unset( $posts[$key] );
		 }

		 return array_values( $posts );
	 }
 }
