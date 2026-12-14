<?php

$settings_sections = array(
	'dashboard' => array(
		'title'     => esc_html__( 'Dashboard', 'elementskit-lite' ),
		'sub-title' => esc_html__( 'General info', 'elementskit-lite' ),
		'icon'      => 'icon icon-home',
		'svg'       => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
		<path d="M10.9398 7.13563L13.7862 4.50451C15.4589 2.83179 19.0233 1.97655 21.9993 2.00049C21.9993 5.50049 21.1681 8.54101 19.4954 10.2137L16.8643 13.0601C16.6137 13.3312 16.5328 13.7183 16.654 14.067L17.088 15.3164C17.3396 16.0405 17.155 16.8448 16.613 17.3869L15.4993 18.5005L5.5 8.50049L6.61351 7.38698C7.15565 6.84484 7.96 6.66034 8.68422 6.91201L9.93277 7.34589C10.2815 7.46709 10.6687 7.38625 10.9398 7.13563Z" stroke-width="1.5" stroke-linejoin="round" stroke="#13151D"/>
		<path d="M17.4922 6.49414L17.4985 6.50049" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" stroke="#13151D"/>
		<path d="M2 22.0005L8 16M8 22.0005L11 19M2 16.0005L5 13" stroke-width="1.5" stroke-linecap="round" stroke="#13151D"/>
		</svg>',
		// 'view_path' => 'some path to the view file'
	),
	'widgets' => array(
		'title'     => esc_html__( 'Widgets', 'elementskit-lite' ),
		'sub-title' => esc_html__( 'Enable disable widgets', 'elementskit-lite' ),
		'icon'      => 'icon icon-magic-wand',
		'svg'       => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
		<path d="M9.5 3H4C3.44772 3 3 3.44772 3 4V11.5C3 12.0523 3.44772 12.5 4 12.5H9.5C10.0523 12.5 10.5 12.0523 10.5 11.5V4C10.5 3.44772 10.0523 3 9.5 3Z" stroke-width="1.5" stroke-linejoin="round" stroke="#13151D"/>
		<path d="M9.5 15.5H4C3.44772 15.5 3 15.9477 3 16.5V20C3 20.5523 3.44772 21 4 21H9.5C10.0523 21 10.5 20.5523 10.5 20V16.5C10.5 15.9477 10.0523 15.5 9.5 15.5Z" stroke-width="1.5" stroke-linejoin="round" stroke="#13151D"/>
		<path d="M20 11.5H14.5C13.9477 11.5 13.5 11.9477 13.5 12.5V20C13.5 20.5523 13.9477 21 14.5 21H20C20.5523 21 21 20.5523 21 20V12.5C21 11.9477 20.5523 11.5 20 11.5Z" stroke-width="1.5" stroke-linejoin="round" stroke="#13151D"/>
		<path d="M20 3H14.5C13.9477 3 13.5 3.44772 13.5 4V7.5C13.5 8.05228 13.9477 8.5 14.5 8.5H20C20.5523 8.5 21 8.05228 21 7.5V4C21 3.44772 20.5523 3 20 3Z" stroke-width="1.5" stroke-linejoin="round" stroke="#13151D"/>
		</svg>',
	),
	'modules' => array(
		'title'     => esc_html__( 'Modules', 'elementskit-lite' ),
		'sub-title' => esc_html__( 'Enable disable modules', 'elementskit-lite' ),
		'icon'      => 'icon icon-settings-2',
		'svg'       => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
		<path d="M20 3H4C2.89543 3 2 3.89543 2 5V19C2 20.1046 2.89543 21 4 21H20C21.1046 21 22 20.1046 22 19V5C22 3.89543 21.1046 3 20 3Z" stroke-width="1.5" stroke-linejoin="round" stroke="#13151D"/>
		<path d="M2 9H14C15.1046 9 16 9.89543 16 11V21" stroke-width="1.5" stroke="#13151D"/>
		<path d="M10 21V9" stroke-width="1.5" stroke="#13151D"/>
		</svg>',
	),
	'usersettings' => array(
		'title'     => esc_html__( 'User Settings', 'elementskit-lite' ),
		'sub-title' => esc_html__( 'Settings for fb, mailchimp etc', 'elementskit-lite' ),
		'icon'      => 'icon icon-settings1',
		'svg'       => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
		<path d="M2.66669 21.3333L6.06063 17.9394" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" stroke="#13151D"/>
		<path d="M18.4364 12.497L10.6545 4.71508C9.99178 4.05241 8.91733 4.05241 8.25461 4.71508L4.36365 8.60606V13.9882C4.36365 14.8882 4.72122 15.7515 5.35772 16.388L6.76352 17.7938C7.40002 18.4303 8.26327 18.7879 9.16341 18.7879H14.5455L18.4364 14.8969C19.0991 14.2342 19.0991 13.1597 18.4364 12.497Z" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" stroke="#13151D"/>
		<path d="M12.8484 6.06063L16.2424 2.66669M17.9394 11.1515L21.3333 7.7576" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" stroke="#13151D"/>
		</svg>',
	),
);

$settings_sections = apply_filters( 'elementskit/admin/settings_sections/list', $settings_sections );


$onboard_steps = array(
	'step-01' => array(
		'title'     => esc_html__( 'Configuration', 'elementskit-lite' ),
		'sub-title' => esc_html__( 'Configuration info', 'elementskit-lite' ),
		'icon'      => 'icon icon-ekit',
		// 'view_path' => 'some path to the view file'
	),
	'step-02' => array(
		'title'     => esc_html__( 'Sign Up', 'elementskit-lite' ),
		'sub-title' => esc_html__( 'Sign Up info', 'elementskit-lite' ),
		'icon'      => 'icon icon-user',
	),
	'step-03' => array(
		'title'     => esc_html__( 'Website Powerup', 'elementskit-lite' ),
		'sub-title' => esc_html__( 'Website Powerup info', 'elementskit-lite' ),
		'icon'      => 'icon icon-cog',
	),
	'step-04' => array(
		'title'     => esc_html__( 'Tutorial', 'elementskit-lite' ),
		'sub-title' => esc_html__( 'Tutorial info', 'elementskit-lite' ),
		'icon'      => 'icon icon-youtube-1',
	),
	'step-05' => array(
		'title'     => esc_html__( 'Surprise', 'elementskit-lite' ),
		'sub-title' => esc_html__( 'Surprise info', 'elementskit-lite' ),
		'icon'      => 'icon icon-gift1',
	),
	'step-06' => array(
		'title'     => esc_html__( 'Finalizing', 'elementskit-lite' ),
		'sub-title' => esc_html__( 'Finalizing info', 'elementskit-lite' ),
		'icon'      => 'icon icon-smile',
	),
);

$installed_date = strtotime( get_option( 'elementskit-lite_install_date' ) );
if ( ( 3600 * 24 ) < ( time() - $installed_date ) ) {
	unset( $onboard_steps['step-01'] );
}

if ( \ElementsKit_Lite::package_type() != 'free' ) {
	unset( $onboard_steps['step-05'] );
}

$onboard_steps = apply_filters( 'elementskit/admin/onboard_steps/list', $onboard_steps );

/**
 * We are checking the dashboard page on the Elementskit main page or onboard page and then we decide which template to show.
 * We are not saving any request data, just using it for checking.
 */


 // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checking current page type. The page only can access admin. So nonce verification is not required.
 $onboard_step   = isset( $_GET['ekit-onboard-steps'] ) ? sanitize_key( wp_unslash( $_GET['ekit-onboard-steps'] ) ) : '';
 $step_css_class = 'loaded' === $onboard_step ? 'ekit-onboard-dashboard' : '';
?>
<div class="ekit-wid-con <?php echo esc_attr( $step_css_class ) ?>">
    <div class="ekit_container">
        <form action="" method="POST" id="ekit-admin-settings-form">
            <?php 
                if( !empty( $step_css_class ) ) {
                    include 'layout-onboard.php'; 
                } else {
                    do_action('elementskit/admin/settings_sections/before');
                    include 'layout-settings.php';
                }
            ?>
        </form>
    </div>
</div>
