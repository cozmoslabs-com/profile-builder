<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
/**
 * Function that creates the "Basic Information" submenu page
 *
 * @since v.2.0
 *
 * @return void
 */
function wppb_register_basic_info_submenu_page() {
	add_submenu_page( 'profile-builder', __( 'Basic Information', 'profile-builder' ), __( 'Basic Information', 'profile-builder' ), 'manage_options', 'profile-builder-basic-info', 'wppb_basic_info_content' );
}
add_action( 'admin_menu', 'wppb_register_basic_info_submenu_page', 2 );

/**
 * Function that adds content to the "Basic Information" submenu page
 *
 * @since v.2.0
 *
 * @return string
 */
function wppb_basic_info_content() {

	$version = 'Free';
	$version = ( ( PROFILE_BUILDER == 'Profile Builder Pro' ) ? 'Pro' : $version );
	$version = ( ( PROFILE_BUILDER == 'Profile Builder Agency' ) ? 'Agency' : $version );
	$version = ( ( PROFILE_BUILDER == 'Profile Builder Unlimited' ) ? 'Unlimited' : $version );
	$version = ( ( PROFILE_BUILDER == 'Profile Builder Basic' ) ? 'Basic' : $version );

?>
	<div class="wrap wppb-wrap wppb-info-wrap cozmoslabs-wrap">

        <h1></h1>
        <!-- WordPress Notices are added after the h1 tag -->

        <div class="cozmoslabs-page-header">
            <div>
                <h1 class="cozmoslabs-page-title"><?php echo wp_kses_post( sprintf( __( '<strong>Profile Builder </strong> %s', 'profile-builder' ), esc_html( $version ) ) ); ?></h1>
                <p class="cozmoslabs-description"><?php esc_html_e( 'The best way to add front-end registration, edit profile and login forms.', 'profile-builder' ); ?></p>
            </div>
            <div class="wppb-badge <?php echo esc_attr( $version ); ?>"><span><?php printf( esc_html__( 'Version %s', 'profile-builder' ), esc_html( PROFILE_BUILDER_VERSION ) ); ?></span></div>
        </div>


        <div class="cozmoslabs-form-subsection-wrapper" id="basic-info-shortcodes">
            <h2 class="cozmoslabs-subsection-title"><?php esc_html_e( 'Shortcodes', 'profile-builder' ); ?></h2>

            <div class="cozmoslabs-form-field-wrapper">
                <label class="cozmoslabs-form-field-label"><?php esc_html_e( 'Login Form', 'profile-builder'  ); ?></label>
                <strong>[wppb-login]</strong>
                <p class="cozmoslabs-description cozmoslabs-description-space-left">
                    <?php esc_html_e( 'Friction-less login using this shortcode or a widget.', 'profile-builder'  ); ?>
                </p>
            </div>

            <div class="cozmoslabs-form-field-wrapper">
                <label class="cozmoslabs-form-field-label"><?php esc_html_e( 'Registration Form', 'profile-builder'  ); ?></label>
                <strong>[wppb-register]</strong>
                <p class="cozmoslabs-description cozmoslabs-description-space-left">
                    <?php esc_html_e( 'Beautiful and fully customizable Registration Forms.', 'profile-builder'  ); ?>
                </p>
            </div>

            <div class="cozmoslabs-form-field-wrapper">
                <label class="cozmoslabs-form-field-label"><?php esc_html_e( 'Edit Profile Form', 'profile-builder'  ); ?></label>
                <strong>[wppb-edit-profile]</strong>
                <p class="cozmoslabs-description cozmoslabs-description-space-left">
                    <?php esc_html_e( 'Straight forward Edit Profile Forms.', 'profile-builder'  ); ?>
                </p>
            </div>

            <?php
            $wppb_pages_created    = get_option( 'wppb_pages_created' );
            $shortcode_pages_query = new WP_Query( array( 'post_type' => 'page', 's' => '[wppb-' ) );
            if( empty( $wppb_pages_created ) && !$shortcode_pages_query->have_posts() ){
                ?>
                <div class="cozmoslabs-form-field-wrapper">
                    <p class="cozmoslabs-description cozmoslabs-notice-message"><?php esc_html_e( 'Speed up the setup process by automatically creating the form pages:', 'profile-builder' ); ?></p>
                    <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=profile-builder-basic-info&wppb_create_pages=true' ), 'wppb_create_pages' ) ) ?>" class="button button-primary"><?php esc_html_e( 'Create Form Pages', 'profile-builder' ); ?></a>
                </div>
            <?php }else{ ?>
                <div class="cozmoslabs-form-field-wrapper">
                    <p class="cozmoslabs-description cozmoslabs-notice-message"><?php esc_html_e( 'You can see all the pages with Profile Builder form shortcodes here:', 'profile-builder' ); ?></p>
                    <a href="<?php echo esc_url( admin_url( 'edit.php?s=%5Bwppb-&post_status=all&post_type=page&action=-1&m=0&paged=1&action2=-1' ) ) ?>" class="button button-secondary"><?php esc_html_e( 'View Form Pages', 'profile-builder' ); ?></a>
                </div>
            <?php } ?>

        </div>


        <div class="cozmoslabs-form-subsection-wrapper" id="basic-info-extra-features">
            <h2 class="cozmoslabs-subsection-title"><?php esc_html_e( 'Extra Features', 'profile-builder' );?></h2>
            <p class="cozmoslabs-description"><?php esc_html_e( 'Features that give you more control over your users, increased security and help you fight user registration spam.', 'profile-builder' ); ?></p>
            <a href="admin.php?page=profile-builder-general-settings" class="button button-secondary"><?php esc_html_e( 'Enable extra features', 'profile-builder' ); ?></a>

            <div id="basic-info-extra-features-list">
                <div class="cozmoslabs-form-field-wrapper">
                    <label class="cozmoslabs-form-field-label"><?php esc_html_e( 'Recover Password', 'profile-builder' ); ?></label>
                    <p class="cozmoslabs-description cozmoslabs-description-align-right"><?php printf( esc_html__( 'Allow users to recover their password in the front-end using the %s.', 'profile-builder' ), '<strong class="nowrap">[wppb-recover-password]</strong>' ); ?></p>
                </div>

                <div class="cozmoslabs-form-field-wrapper" id="basic-info-admin-approval">
                    <label class="cozmoslabs-form-field-label">
                        <?php esc_html_e( 'Admin Approval', 'profile-builder' ); ?>

                        <?php if ($version == 'Free'){ ?>
                            <span class="cozmoslabs-version-notice cozmoslabs-description-upsell"><?php printf( esc_html__( 'Only available in %1$s BASIC & PRO %2$s versions', 'profile-builder' ) ,'<a href="https://www.cozmoslabs.com/wordpress-profile-builder/?utm_source=pb-basic-info&utm_medium=client-site&utm_campaign=pb-admin-approval#pricing" target="_blank">', '</a>' );?></span>
                        <?php } ?>
                    </label>
                    <p class="cozmoslabs-description cozmoslabs-description-align-right"><?php esc_html_e( 'You decide who is a user on your website. Get notified via email or approve multiple users at once from the WordPress UI.', 'profile-builder' ); ?></p>
                </div>

                <div class="cozmoslabs-form-field-wrapper">
                    <label class="cozmoslabs-form-field-label"><?php esc_html_e( 'Email Confirmation', 'profile-builder' ); ?></label>
                    <p class="cozmoslabs-description cozmoslabs-description-align-right"><?php esc_html_e( 'Make sure users sign up with genuine emails. On registration users will receive a notification to confirm their email address.', 'profile-builder' ); ?></p>
                </div>

                <div class="cozmoslabs-form-field-wrapper">
                    <label class="cozmoslabs-form-field-label"><?php esc_html_e( 'Content Restriction', 'profile-builder' ); ?></label>
                    <p class="cozmoslabs-description cozmoslabs-description-align-right"><?php esc_html_e( 'Restrict users from accessing certain pages, posts or custom post types based on user role or logged-in status.', 'profile-builder' ); ?></p>
                </div>

                <div class="cozmoslabs-form-field-wrapper">
                    <label class="cozmoslabs-form-field-label"><?php esc_html_e( 'Email Customizer', 'profile-builder' ); ?></label>
                    <p class="cozmoslabs-description cozmoslabs-description-align-right"><?php esc_html_e( 'Personalize all emails sent to your users or admins. On registration, email confirmation, admin approval / un-approval.', 'profile-builder' ); ?></p>
                </div>

                <div class="cozmoslabs-form-field-wrapper">
                    <label class="cozmoslabs-form-field-label"><?php esc_html_e( 'Minimum Password Length and Strength Meter', 'profile-builder' ); ?></label>
                    <p class="cozmoslabs-description cozmoslabs-description-align-right"><?php esc_html_e( 'Eliminate weak passwords altogether by setting a minimum password length and enforcing a certain password strength.', 'profile-builder' ); ?></p>
                </div>

                <div class="cozmoslabs-form-field-wrapper">
                    <label class="cozmoslabs-form-field-label"><?php esc_html_e( 'Login with Email or Username', 'profile-builder' ); ?></label>
                    <p class="cozmoslabs-description cozmoslabs-description-align-right"><?php esc_html_e( 'Allow users to log in with their email or username when accessing your site.', 'profile-builder' ); ?></p>
                </div>

                <div class="cozmoslabs-form-field-wrapper">
                    <label class="cozmoslabs-form-field-label"><?php esc_html_e( 'Roles Editor', 'profile-builder' ); ?></label>
                    <p class="cozmoslabs-description cozmoslabs-description-align-right"><?php esc_html_e( 'Add, remove, clone and edit roles and also capabilities for these roles.', 'profile-builder' ); ?></p>
                </div>
            </div>
        </div>



		<div class="cozmoslabs-form-subsection-wrapper" id="basic-info-customize-forms">
            <h2 class="cozmoslabs-subsection-title">
                <?php esc_html_e( 'Customize Your Forms The Way You Want', 'profile-builder' ); ?>

                <?php if ($version == 'Free'){ ?>
                    <span class="cozmoslabs-version-notice cozmoslabs-description-upsell"><?php printf( esc_html__( 'Only available in %1$s BASIC & PRO %2$s versions', 'profile-builder' ) ,'<a href="https://www.cozmoslabs.com/wordpress-profile-builder/?utm_source=pb-basic-info&utm_medium=client-site&utm_campaign=pb-extra-fields#pricing" target="_blank">', '</a>' );?></span>
                <?php } ?>
            </h2>
            <p class="cozmoslabs-description"><?php esc_html_e( 'With Extra Profile Fields you can create the exact Registration Form your project needs.', 'profile-builder' ); ?></p>

            <?php if ($version == 'Free'){ ?>
                <a href="https://www.cozmoslabs.com/wordpress-profile-builder/?utm_source=pb-basic-info&utm_medium=client-site&utm_campaign=pb-extra-fields#pricing" target="_blank" class="button button-primary wppb-button-free"><?php esc_html_e( 'Extra Profile Fields are available in Basic or PRO versions', 'profile-builder' ); ?></a>
            <?php } else {?>
                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=wppb-rf-cpt' ) ); ?>" class="button button-secondary"><?php esc_html_e( 'Get started with extra fields', 'profile-builder' ); ?></a>
            <?php } ?>

			<div class="cozmoslabs-form-field-wrapper" id="basic-info-extra-fields-list">
                <ul>
                    <li><?php esc_html_e( 'Generic Uploads', 'profile-builder' ); ?></li>
                    <li><?php esc_html_e( 'Agree To Terms', 'profile-builder' ); ?></li>
                    <li><?php esc_html_e( 'Datepicker', 'profile-builder' ); ?> </li>
                    <li><?php esc_html_e( 'Timepicker', 'profile-builder' ); ?> </li>
                    <li><?php esc_html_e( 'Colorpicker', 'profile-builder' ); ?> </li>
                    <li><?php esc_html_e( 'Country Select', 'profile-builder' ); ?></li>
                    <li><?php esc_html_e( 'Currency Select', 'profile-builder' ); ?></li>
                    <li><?php esc_html_e( 'Timezone Select', 'profile-builder' ); ?></li>
                    <li><?php esc_html_e( 'Map', 'profile-builder' ); ?></li>
                    <li><?php esc_html_e( 'Select 2 (Multiple)', 'profile-builder' ); ?></li>
                    <li><?php esc_html_e( 'Phone', 'profile-builder' ); ?></li>
                    <li><?php esc_html_e( 'Hidden Input', 'profile-builder' ); ?></li>
                    <li><?php esc_html_e( 'Number', 'profile-builder' ); ?></li>
                    <li><?php esc_html_e( 'Validation', 'profile-builder' ); ?></li>
                    <li><?php esc_html_e( 'Select CPT', 'profile-builder' ); ?></li>
                    <li><?php esc_html_e( 'HTML', 'profile-builder' ); ?></li>
                </ul>

                <img src="<?php echo esc_url( WPPB_PLUGIN_URL ); ?>assets/images/pb_fields.png" alt="Profile Builder Extra Fields" class="wppb-fields-image" />
			</div>
		</div>

        <div class="cozmoslabs-form-subsection-wrapper" id="basic-info-add-ons">
            <h2 class="cozmoslabs-subsection-title">
                <?php esc_html_e( 'Powerful Add-ons', 'profile-builder' );?>

                <?php if ($version == 'Free'){ ?>
                    <span class="cozmoslabs-version-notice cozmoslabs-description-upsell"><?php printf( esc_html__( 'Only available in %1$s BASIC & PRO %2$s versions', 'profile-builder' ), '<a href="https://www.cozmoslabs.com/wordpress-profile-builder/?utm_source=pb-basic-info&utm_medium=client-site&utm_campaign=pb-pro-addons-upsell#pricing" target="_blank">', '</a>' );?></span>
                <?php } ?>
            </h2>
            <p class="cozmoslabs-description"><?php esc_html_e( 'Everything you will need to manage your users is probably already available using the Pro Add-ons.', 'profile-builder' ); ?></p>

            <?php if( defined('WPPB_PAID_PLUGIN_DIR') && file_exists ( WPPB_PAID_PLUGIN_DIR.'/add-ons/add-ons.php' ) ): ?>
                <a href="admin.php?page=profile-builder-add-ons" class="button button-secondary"><?php esc_html_e( 'Enable your add-ons', 'profile-builder' ); ?></a>
            <?php endif; ?>
            <?php if ($version == 'Free'){ ?>
                <a href="https://www.cozmoslabs.com/wordpress-profile-builder/?utm_source=pb-basic-info&utm_medium=client-site&utm_campaign=pb-pro-addons-upsell#pricing" target="_blank" class="button button-primary wppb-button-free"><?php esc_html_e( 'Find out more about PRO Modules', 'profile-builder' ); ?></a>
            <?php }?>

            <?php
            $wppb_featured_addons = wppb_basic_info_get_featured_addons();

            // Same editions as the Pro and Basic sections of the Add-ons page
            $wppb_has_pro_addons   = in_array( PROFILE_BUILDER, array( 'Profile Builder Pro', 'Profile Builder Agency', 'Profile Builder Unlimited' ), true );
            $wppb_has_basic_addons = in_array( PROFILE_BUILDER, array( 'Profile Builder Pro', 'Profile Builder Hobbyist', 'Profile Builder Basic', 'Profile Builder Agency', 'Profile Builder Unlimited' ), true );
            ?>

            <div class="cozmoslabs-form-field-wrapper wppb-basic-info-cards-heading">
                <label class="cozmoslabs-form-field-label"><?php esc_html_e( 'Pro Add-ons', 'profile-builder' ); ?></label>
            </div>

            <div class="wppb-basic-info-cards">
                <?php
                foreach( $wppb_featured_addons['pro'] as $wppb_addon )
                    /* translators: %s: comma-separated list of the plans that include the add-on */
                    wppb_basic_info_output_addon_card( $wppb_addon, sprintf( __( 'Included in: %s', 'profile-builder' ), __( 'Pro', 'profile-builder' ) ) );
                ?>
            </div>

            <div class="wppb-basic-info-cards-cta">
                <?php if( $wppb_has_pro_addons ) : ?>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=profile-builder-add-ons' ) ); ?>" class="button button-primary"><?php esc_html_e( 'Activate Pro Add-ons', 'profile-builder' ); ?></a>
                <?php else : ?>
                    <a href="https://www.cozmoslabs.com/wordpress-profile-builder/?utm_source=pb-basic-info&utm_medium=client-site&utm_campaign=pb-pro-addons-upsell#pricing" target="_blank" class="button button-primary"><?php esc_html_e( 'Get Pro Add-ons', 'profile-builder' ); ?></a>
                <?php endif; ?>
            </div>

            <div class="cozmoslabs-form-field-wrapper wppb-basic-info-cards-heading">
                <label class="cozmoslabs-form-field-label"><?php esc_html_e( 'Basic Add-ons', 'profile-builder' ); ?></label>
            </div>

            <div class="wppb-basic-info-cards">
                <?php
                foreach( $wppb_featured_addons['basic'] as $wppb_addon )
                    /* translators: %s: comma-separated list of the plans that include the add-on */
                    wppb_basic_info_output_addon_card( $wppb_addon, sprintf( __( 'Included in: %s', 'profile-builder' ), implode( ', ', array( __( 'Basic', 'profile-builder' ), __( 'Pro', 'profile-builder' ) ) ) ) );
                ?>
            </div>

            <div class="wppb-basic-info-cards-cta">
                <?php if( $wppb_has_basic_addons ) : ?>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=profile-builder-add-ons' ) ); ?>" class="button button-primary"><?php esc_html_e( 'Activate Basic Add-ons', 'profile-builder' ); ?></a>
                <?php else : ?>
                    <a href="https://www.cozmoslabs.com/wordpress-profile-builder/?utm_source=pb-basic-info&utm_medium=client-site&utm_campaign=pb-basic-addons-upsell#pricing" target="_blank" class="button button-primary"><?php esc_html_e( 'Get Basic Add-ons', 'profile-builder' ); ?></a>
                <?php endif; ?>
            </div>
        </div>




        <div class="cozmoslabs-form-subsection-wrapper" id="basic-info-recommended-plugins">
            <h2 class="cozmoslabs-subsection-title"><?php esc_html_e( 'Recommended Plugins', 'profile-builder' );?></h2>

            <div class="wppb-basic-info-cards">
                <?php
                foreach( array_keys( wppb_basic_info_get_recommended_plugins() ) as $wppb_plugin_slug )
                    wppb_basic_info_output_recommended_plugin_card( $wppb_plugin_slug );
                ?>
            </div>

        </div>

	</div>
<?php
}


/**
 * Returns the add-ons featured on the Basic Information page, grouped by the plan that includes them
 *
 * @return array 'pro' and 'basic' lists of 'name', 'url', 'image' (relative to assets/images/), 'banner_color', 'description'
 */
function wppb_basic_info_get_featured_addons() {

    $url = '%s?utm_source=pb-basic-info&utm_medium=client-site&utm_campaign=%s';

    return array(
        'pro'   => array(
            array(
                'name'         => __( 'User Listing', 'profile-builder' ),
                'url'          => sprintf( $url, 'https://www.cozmoslabs.com/docs/profile-builder/modules/user-listing/', 'pb-user-listing-addon' ),
                'image'        => 'add-ons/pb-add-on-userlisting-logo.png',
                'banner_color' => '#33A152',
                'description'  => __( 'Easy to edit templates for listing your users as well as creating single user pages.', 'profile-builder' ),
            ),
            array(
                'name'         => __( 'Custom Redirects', 'profile-builder' ),
                'url'          => sprintf( $url, 'https://www.cozmoslabs.com/docs/profile-builder/modules/custom-redirects/', 'pb-custom-redirects-addon' ),
                'image'        => 'add-ons/pb-add-on-custom-redirects-logo.png',
                'banner_color' => '#33A152',
                'description'  => __( 'Redirect users after login, after they first register or when they try to access the default WordPress dashboard, login, lost password and registration forms.', 'profile-builder' ),
            ),
            array(
                'name'         => __( 'Multiple Registration Forms', 'profile-builder' ),
                'url'          => sprintf( $url, 'https://www.cozmoslabs.com/docs/profile-builder/modules/multiple-registration-forms/', 'pb-multiple-registration-addon' ),
                'image'        => 'add-ons/pb-add-on-multiple-registration-forms-logo.png',
                'banner_color' => '#662E57',
                'description'  => __( 'Set up multiple registration forms with different fields for certain user roles. Capture different information from different types of users.', 'profile-builder' ),
            ),
            array(
                'name'         => __( 'Multiple Edit-profile Forms', 'profile-builder' ),
                'url'          => sprintf( $url, 'https://www.cozmoslabs.com/docs/profile-builder/modules/multiple-edit-profile-forms/', 'pb-multiple-edit-profile-addon' ),
                'image'        => 'add-ons/pb-add-on-multiple-edit-profile-forms-icon.png',
                'banner_color' => '#662E57',
                'description'  => __( 'Allow different user roles to edit their specific information. Set up multiple edit-profile forms with different fields for certain user roles.', 'profile-builder' ),
            ),
            array(
                'name'         => __( 'Files Restriction', 'profile-builder' ),
                'url'          => sprintf( $url, 'https://www.cozmoslabs.com/add-ons/files-restriction/', 'pb-files-restriction-addon' ),
                'image'        => 'add-ons/pb-add-on-file-restriction-logo.png',
                'banner_color' => '#0765FE',
                'description'  => __( 'Protect your Media Library by restricting direct links to media files according to user roles.', 'profile-builder' ),
            ),
            array(
                'name'         => __( 'Repeater Fields', 'profile-builder' ),
                'url'          => sprintf( $url, 'https://www.cozmoslabs.com/docs/profile-builder/modules/repeater-fields/', 'pb-repeater-fields-addon' ),
                'image'        => 'add-ons/pb-add-on-repeater-fields-logo.png',
                'banner_color' => '#F5782A',
                'description'  => __( 'The Repeater Field Module makes it really easy to add repeater front-end fields or groups of fields to your user profile. Integration with both the Email Customizer and User Listing modules, makes creating advanced user profiles possible.', 'profile-builder' ),
            ),
            array(
                'name'         => __( 'BuddyPress', 'profile-builder' ),
                'url'          => sprintf( $url, 'https://www.cozmoslabs.com/add-ons/buddypress/', 'pb-buddypress-addon' ),
                'image'        => 'add-ons/pb-add-on-buddypress-logo.png',
                'banner_color' => '#D84D27',
                'description'  => __( 'This integration add-on allows extending BuddyPress user profiles with Profile Builder user fields.', 'profile-builder' ),
            ),
        ),
        'basic' => array(
            array(
                'name'         => __( 'Form Fields in Columns', 'profile-builder' ),
                'url'          => sprintf( $url, 'https://www.cozmoslabs.com/add-ons/form-fields-in-columns/', 'pb-field-columns-addon' ),
                'image'        => 'add-ons/pb-add-on-form-fields-in-columns-logo.png',
                'banner_color' => '#E76054',
                'description'  => __( 'Extends the functionality of Profile Builder by adding the possibility to organize fields in columns.', 'profile-builder' ),
            ),
            array(
                'name'         => __( 'Social Connect', 'profile-builder' ),
                'url'          => sprintf( $url, 'https://www.cozmoslabs.com/add-ons/social-connect/', 'pb-social-connect-addon' ),
                'image'        => 'add-ons/pb-add-on-social-connect-logo.png',
                'banner_color' => '#0765FE',
                'description'  => __( 'Easily configure and enable social login on your website. Users can login with social platforms like Facebook, Google or X.', 'profile-builder' ),
            ),
            array(
                'name'         => __( 'WooCommerce Sync', 'profile-builder' ),
                'url'          => sprintf( $url, 'https://www.cozmoslabs.com/add-ons/woocommerce-sync/', 'pb-woo-sync-addon' ),
                'image'        => 'add-ons/pb-add-on-woocommerce-logo.png',
                'banner_color' => '#873EFF',
                'description'  => __( 'Syncs Profile Builder with WooCommerce, allowing you to manage the user Shipping and Billing fields from WooCommerce with Profile Builder.', 'profile-builder' ),
            ),
            array(
                'name'         => __( 'Multi Step Forms', 'profile-builder' ),
                'url'          => sprintf( $url, 'https://www.cozmoslabs.com/add-ons/multi-step-forms/', 'pb-multi-step-addon' ),
                'image'        => 'add-ons/pb-add-on-multi-step-forms-logo.png',
                'banner_color' => '#F5782A',
                'description'  => __( 'Extends the functionality of Profile Builder by adding the possibility of having multi-page registration and edit-profile forms.', 'profile-builder' ),
            ),
            array(
                'name'         => __( 'MailChimp', 'profile-builder' ),
                'url'          => sprintf( $url, 'https://www.cozmoslabs.com/add-ons/profile-builder-mailchimp/', 'pb-mailchimp-addon' ),
                'image'        => 'add-ons/pb-add-on-mailchimp-logo.png',
                'banner_color' => '#FDD93B',
                'description'  => __( 'Easily associate MailChimp list fields with Profile Builder fields and set advanced settings for each list.', 'profile-builder' ),
            ),
            array(
                'name'         => __( 'bbPress', 'profile-builder' ),
                'url'          => sprintf( $url, 'https://www.cozmoslabs.com/add-ons/bbpress/', 'pb-bbpress-addon' ),
                'image'        => 'add-ons/pb-add-on-bbpress-logo.png',
                'banner_color' => '#8DC770',
                'description'  => __( 'This add-on allows you to integrate Profile Builder with the popular forums plugin, bbPress.', 'profile-builder' ),
            ),
            array(
                'name'         => __( 'Campaign Monitor', 'profile-builder' ),
                'url'          => sprintf( $url, 'https://www.cozmoslabs.com/add-ons/profile-builder-campaign-monitor/', 'pb-campaign-monitor-addon' ),
                'image'        => 'add-ons/pb-add-on-campaign-monitor-logo.png',
                'banner_color' => '#7856FF',
                'description'  => __( 'Easily associate Campaign Monitor client list fields with Profile Builder fields. Use Profile Builder Campaign Monitor Widget to add more subscribers to your lists.', 'profile-builder' ),
            ),
            array(
                'name'         => __( 'Field Visibility', 'profile-builder' ),
                'url'          => sprintf( $url, 'https://www.cozmoslabs.com/add-ons/field-visibility/', 'pb-field-visibility-addon' ),
                'image'        => 'add-ons/pb-add-on-field-visibility-logo.png',
                'banner_color' => '#33A152',
                'description'  => __( 'Extends the functionality of Profile Builder by allowing you to change visibility options for the extra fields.', 'profile-builder' ),
            ),
            array(
                'name'         => __( 'Edit Profile Approved by Admin', 'profile-builder' ),
                'url'          => sprintf( $url, 'https://www.cozmoslabs.com/add-ons/edit-profile-approved-by-admin/', 'pb-profile-approved-admin-addon' ),
                'image'        => 'add-ons/pb-add-on-edit-profile-updates-approved-by-admins-logo.png',
                'banner_color' => '#33A152',
                'description'  => __( 'Extends the functionality of Profile Builder by allowing administrators to approve profile changes made by users on individual fields.', 'profile-builder' ),
            ),
            array(
                'name'         => __( 'Custom Profile Menus', 'profile-builder' ),
                'url'          => sprintf( $url, 'https://www.cozmoslabs.com/add-ons/custom-profile-menus/', 'pb-custom-profile-menus-addon' ),
                'image'        => 'add-ons/pb-add-on-custom-profile-menus-logo.png',
                'banner_color' => '#00BBB2',
                'description'  => __( 'Add custom menu items like Login/Logout or just Logout button and Login/Register/Edit Profile in iFrame Popup.', 'profile-builder' ),
            ),
            array(
                'name'         => __( 'MailPoet', 'profile-builder' ),
                'url'          => sprintf( $url, 'https://www.cozmoslabs.com/add-ons/mailpoet/', 'pb-mailpoet-addon' ),
                'image'        => 'add-ons/pb-add-on-mailpoet-logo.png',
                'banner_color' => '#F8EDDB',
                'description'  => __( 'Allow users to subscribe to your MailPoet lists directly from the Register and Edit Profile forms.', 'profile-builder' ),
            ),
            array(
                'name'         => __( 'Progress Bar', 'profile-builder' ),
                'url'          => sprintf( $url, 'https://www.cozmoslabs.com/docs/profile-builder/add-ons/progress-bar/', 'pb-progress-bar-addon' ),
                'image'        => 'add-ons/pb-add-on-progress-bar-logo.png',
                'banner_color' => '#33A152',
                'description'  => __( 'Display a live completion progress bar on your Register and Edit Profile forms.', 'profile-builder' ),
            ),
        ),
    );

}


/**
 * Returns the free wordpress.org plugins recommended on the Basic Information page, keyed by their wordpress.org slug
 *
 * Only the free plugin's file is listed: paid editions are add-ons that require it.
 *
 * @return array 'file', 'name', 'url', 'image' (relative to assets/images/), 'banner_color', 'description'
 */
function wppb_basic_info_get_recommended_plugins() {

    return array(
        'paid-member-subscriptions'   => array(
            'file'         => 'paid-member-subscriptions/index.php',
            'name'         => 'Paid Member Subscriptions',
            'url'          => admin_url( 'admin.php?page=profile-builder-pms-promo' ),
            'image'        => 'pms-banner.png',
            'banner_color' => '#E7F4EC',
            'description'  => __( 'Unlock the Subscriptions Field in Profile Builder and offer paid memberships for your site. With Paid Member Subscriptions your registration forms will allow your users to sign up for paid accounts.', 'profile-builder' ),
        ),
        'translatepress-multilingual' => array(
            'file'         => 'translatepress-multilingual/index.php',
            'name'         => 'TranslatePress',
            'url'          => 'https://translatepress.com/?utm_source=pb-basic-info&utm_medium=client-site&utm_campaign=pb-tp-upsell',
            'image'        => 'pb-trp-cross-promotion.svg',
            'banner_color' => '#006C9B',
            'description'  => __( 'Translate your Profile Builder forms with a WordPress translation plugin that anyone can use.', 'profile-builder' ) . ' ' . __( 'It offers a simpler way to translate WordPress sites, with full support for WooCommerce and site builders.', 'profile-builder' ),
        ),
        'wp-webhooks'                 => array(
            'file'         => 'wp-webhooks/wp-webhooks.php',
            'name'         => 'WP Webhooks',
            'url'          => 'https://wp-webhooks.com/?utm_source=pb-basic-info&utm_medium=client-site&utm_campaign=pb-wpwh-upsell',
            'image'        => 'wp-webhooks-banner.svg',
            'banner_color' => '#00DC9E',
            'description'  => __( 'Easily create powerful no-code automations that connect your WordPress website, plugins and apps together.', 'profile-builder' ),
        ),
    );

}


/**
 * Returns whether a recommended plugin is not installed, inactive, active or network active
 *
 * @param string $slug wordpress.org slug of the plugin
 *
 * @return array 'state' and 'file'
 */
function wppb_basic_info_get_recommended_plugin_state( $slug ) {

    $plugins = wppb_basic_info_get_recommended_plugins();
    $file    = $plugins[ $slug ]['file'];

    if( !function_exists( 'get_plugins' ) )
        require_once ABSPATH . 'wp-admin/includes/plugin.php';

    $installed_plugins = get_plugins();

    if( !isset( $installed_plugins[ $file ] ) )
        return array( 'state' => 'not_installed', 'file' => $file );

    if( is_plugin_active_for_network( $file ) )
        return array( 'state' => 'network_active', 'file' => $file );

    if( is_plugin_active( $file ) )
        return array( 'state' => 'active', 'file' => $file );

    return array( 'state' => 'inactive', 'file' => $file );

}


/**
 * Whether other active plugins require the given plugin, e.g. a paid edition requiring the free plugin
 *
 * @param string $file Plugin file, relative to the plugins directory
 *
 * @return bool
 */
function wppb_basic_info_plugin_has_active_dependents( $file ) {

    // Plugin dependencies were added in WordPress 6.5
    if( !class_exists( 'WP_Plugin_Dependencies' ) )
        return false;

    WP_Plugin_Dependencies::initialize();

    return WP_Plugin_Dependencies::has_active_dependents( $file );

}


/**
 * Returns the button the current user gets for a recommended plugin, an empty array when they can't act on it
 * (the card links to the plugin's site instead) or null when the card should only show the status
 *
 * @param string $slug wordpress.org slug of the plugin
 *
 * @return array|null
 */
function wppb_basic_info_get_recommended_plugin_button( $slug ) {

    $state = wppb_basic_info_get_recommended_plugin_state( $slug );

    switch( $state['state'] ) {

        case 'not_installed':
            if( !current_user_can( 'install_plugins' ) || !current_user_can( 'activate_plugins' ) )
                return array();

            return array( 'action' => 'install_activate', 'label' => __( 'Install & Activate', 'profile-builder' ), 'class' => 'button-primary', 'disabled' => false );

        case 'inactive':
            if( !current_user_can( 'activate_plugin', $state['file'] ) )
                return array();

            return array( 'action' => 'activate', 'label' => __( 'Activate', 'profile-builder' ), 'class' => 'button-primary', 'disabled' => false );

        case 'active':
            // Like the Plugins screen, don't offer to deactivate a plugin that other active plugins require
            if( wppb_basic_info_plugin_has_active_dependents( $state['file'] ) )
                return null;

            if( !current_user_can( 'deactivate_plugin', $state['file'] ) )
                return array();

            return array( 'action' => 'deactivate', 'label' => __( 'Deactivate', 'profile-builder' ), 'class' => 'button-secondary', 'disabled' => false );

        default:
            return array( 'action' => '', 'label' => __( 'Network Active', 'profile-builder' ), 'class' => 'button-secondary', 'disabled' => true );

    }

}


/**
 * Outputs the top of a Basic Information card: banner, name, plan label and description
 *
 * @param array  $card  'name', 'url', 'image' (relative to assets/images/), 'banner_color', 'description'
 * @param string $label Plan that includes the plugin or add-on, e.g. Free or Pro
 */
function wppb_basic_info_output_card_top( $card, $label ) {

    // Links to other sites open in a new tab
    $target = strpos( $card['url'], admin_url() ) === 0 ? '' : ' target="_blank"';

    echo '<div class="plugin-card-top">';
        echo '<a class="wppb-basic-info-card-banner" href="' . esc_url( $card['url'] ) . '"' . $target . ' style="background-color: ' . esc_attr( $card['banner_color'] ) . ';">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed string
            echo '<img src="' . esc_url( WPPB_PLUGIN_URL . 'assets/images/' . $card['image'] ) . '" alt="' . esc_attr( $card['name'] ) . '" />';
        echo '</a>';
        echo '<h3 class="wppb-basic-info-card-title"><a href="' . esc_url( $card['url'] ) . '"' . $target . '>' . esc_html( $card['name'] ) . '</a></h3>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed string
        echo '<p class="wppb-basic-info-card-label">' . esc_html( $label ) . '</p>';
        echo '<p class="wppb-basic-info-card-description">' . esc_html( $card['description'] ) . '</p>';
    echo '</div>';

}


/**
 * Outputs a Powerful Add-ons card
 *
 * @param array  $addon An item from wppb_basic_info_get_featured_addons()
 * @param string $label Plan that includes the add-on
 */
function wppb_basic_info_output_addon_card( $addon, $label ) {

    echo '<div class="plugin-card wppb-basic-info-card">';

        wppb_basic_info_output_card_top( $addon, $label );

        echo '<div class="plugin-card-bottom">';
            echo '<span class="wppb-basic-info-card-actions">';
                echo '<a class="button button-secondary" href="' . esc_url( $addon['url'] ) . '" target="_blank">' . esc_html__( 'Learn More', 'profile-builder' ) . '</a>';
            echo '</span>';
        echo '</div>';

    echo '</div>';

}


/**
 * Outputs a Recommended Plugins card with its status and Install & Activate / Activate / Deactivate button
 *
 * @param string $slug wordpress.org slug of the plugin
 */
function wppb_basic_info_output_recommended_plugin_card( $slug ) {

    $plugins = wppb_basic_info_get_recommended_plugins();
    $plugin  = $plugins[ $slug ];
    $state   = wppb_basic_info_get_recommended_plugin_state( $slug );
    $button  = wppb_basic_info_get_recommended_plugin_button( $slug );

    if( $state['state'] === 'not_installed' ) {
        $icon    = 'dashicons-yes';
        $message = esc_html__( 'Compatible with Profile Builder.', 'profile-builder' );
    } elseif( $state['state'] === 'inactive' ) {
        $icon    = 'dashicons-no-alt';
        $message = wp_kses_post( __( 'Plugin is <strong>inactive</strong>', 'profile-builder' ) );
    } else {
        $icon    = 'dashicons-yes';
        $message = wp_kses_post( __( 'Plugin is <strong>active</strong>', 'profile-builder' ) );
    }

    echo '<div class="plugin-card wppb-basic-info-card">';

        wppb_basic_info_output_card_top( $plugin, __( 'Free', 'profile-builder' ) );

        echo '<div class="plugin-card-bottom">';
            echo '<span class="dashicons ' . esc_attr( $icon ) . '"></span>';
            echo '<span class="wppb-recommended-plugin-message" aria-live="polite">' . $message . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above
            echo '<span class="wppb-basic-info-card-actions">';
                echo '<span class="spinner"></span>';

                // A null button means the card only shows the plugin's status
                if( is_array( $button ) && empty( $button ) )
                    echo '<a class="button button-secondary" href="' . esc_url( $plugin['url'] ) . '" target="_blank">' . esc_html__( 'Learn More', 'profile-builder' ) . '</a>';
                elseif( is_array( $button ) )
                    echo '<button type="button" class="button ' . esc_attr( $button['class'] ) . ' wppb-recommended-plugin-action" data-plugin="' . esc_attr( $slug ) . '" data-action="' . esc_attr( $button['action'] ) . '"' . disabled( $button['disabled'], true, false ) . '>' . esc_html( $button['label'] ) . '</button>';

            echo '</span>';
        echo '</div>';

    echo '</div>';

}


/**
 * Loads the Recommended Plugins script on the Basic Information page
 *
 * @param string $hook Current admin page
 */
function wppb_basic_info_enqueue_scripts( $hook ) {

    if( $hook !== 'profile-builder_page_profile-builder-basic-info' )
        return;

    wp_enqueue_script( 'wppb-basic-info', WPPB_PLUGIN_URL . 'assets/js/jquery-pb-basic-info.js', array( 'jquery' ), PROFILE_BUILDER_VERSION, true );

    wp_localize_script( 'wppb-basic-info', 'wppb_recommended_plugins', array(
        'ajaxurl' => admin_url( 'admin-ajax.php' ),
        'nonce'   => wp_create_nonce( 'wppb_recommended_plugin_action' ),
        'working' => array(
            'install_activate' => __( 'Installing...', 'profile-builder' ),
            'activate'         => __( 'Activating...', 'profile-builder' ),
            'deactivate'       => __( 'Deactivating...', 'profile-builder' ),
        ),
        'error'        => __( 'Something went wrong. Please try again from the Plugins page.', 'profile-builder' ),
        'plugins_link' => __( 'Install it from the Plugins page.', 'profile-builder' ),
    ) );

}
add_action( 'admin_enqueue_scripts', 'wppb_basic_info_enqueue_scripts' );


/**
 * AJAX handler that installs and activates, activates or deactivates a recommended plugin
 *
 * Plugins are installed from wordpress.org through the core plugin installer.
 */
function wppb_basic_info_recommended_plugin_action() {

    check_ajax_referer( 'wppb_recommended_plugin_action', 'nonce' );

    $slug    = isset( $_POST['plugin'] ) ? sanitize_key( $_POST['plugin'] ) : '';
    $action  = isset( $_POST['plugin_action'] ) ? sanitize_key( $_POST['plugin_action'] ) : '';
    $plugins = wppb_basic_info_get_recommended_plugins();

    if( !isset( $plugins[ $slug ] ) || !in_array( $action, array( 'install_activate', 'activate', 'deactivate' ), true ) )
        wp_send_json_error( array( 'message' => __( 'Invalid request.', 'profile-builder' ) ), 400 );

    if( !current_user_can( 'activate_plugins' ) )
        wp_send_json_error( array( 'message' => __( 'You are not allowed to manage this plugin.', 'profile-builder' ) ), 403 );

    $state = wppb_basic_info_get_recommended_plugin_state( $slug );

    if( $action === 'install_activate' ) {

        if( !current_user_can( 'install_plugins' ) )
            wp_send_json_error( array( 'message' => __( 'You are not allowed to install plugins.', 'profile-builder' ) ), 403 );

        if( $state['state'] === 'not_installed' ) {

            $installed = wppb_basic_info_install_recommended_plugin( $slug );

            if( is_wp_error( $installed ) )
                wp_send_json_error( array( 'message' => $installed->get_error_message(), 'plugins_url' => admin_url( 'plugin-install.php?s=' . $slug . '&tab=search&type=term' ) ) );

            $state = wppb_basic_info_get_recommended_plugin_state( $slug );

        }

        $action = 'activate';

    }

    if( $action === 'activate' && $state['state'] === 'inactive' ) {

        if( !current_user_can( 'activate_plugin', $state['file'] ) )
            wp_send_json_error( array( 'message' => __( 'You are not allowed to activate this plugin.', 'profile-builder' ) ), 403 );

        $activated = activate_plugin( $state['file'] );

        if( is_wp_error( $activated ) )
            wp_send_json_error( array( 'message' => $activated->get_error_message() ) );

    } elseif( $action === 'deactivate' && $state['state'] === 'active' ) {

        if( !current_user_can( 'deactivate_plugin', $state['file'] ) )
            wp_send_json_error( array( 'message' => __( 'You are not allowed to deactivate this plugin.', 'profile-builder' ) ), 403 );

        if( wppb_basic_info_plugin_has_active_dependents( $state['file'] ) )
            wp_send_json_error( array( 'message' => __( 'You cannot deactivate this plugin as other plugins require it.', 'profile-builder' ) ) );

        deactivate_plugins( $state['file'] );

    }

    wp_send_json_success();

}
add_action( 'wp_ajax_wppb_recommended_plugin_action', 'wppb_basic_info_recommended_plugin_action' );


/**
 * Installs a plugin from wordpress.org
 *
 * @param string $slug wordpress.org slug of the plugin
 *
 * @return true|WP_Error
 */
function wppb_basic_info_install_recommended_plugin( $slug ) {

    if( !current_user_can( 'install_plugins' ) )
        return new WP_Error( 'wppb_install_not_allowed', __( 'You are not allowed to install plugins.', 'profile-builder' ) );

    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
    require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

    $api = plugins_api( 'plugin_information', array(
        'slug'   => $slug,
        'fields' => array( 'sections' => false ),
    ) );

    if( is_wp_error( $api ) )
        return $api;

    $skin     = new WP_Ajax_Upgrader_Skin();
    $upgrader = new Plugin_Upgrader( $skin );
    $result   = $upgrader->install( $api->download_link );

    if( is_wp_error( $result ) )
        return $result;

    if( is_wp_error( $skin->result ) )
        return $skin->result;

    if( $skin->get_errors()->has_errors() )
        return new WP_Error( 'wppb_install_failed', $skin->get_error_messages() );

    if( !$result )
        return new WP_Error( 'wppb_install_failed', __( 'Unable to connect to the filesystem. Please install the plugin from the Plugins page.', 'profile-builder' ) );

    wp_clean_plugins_cache();

    return true;

}
