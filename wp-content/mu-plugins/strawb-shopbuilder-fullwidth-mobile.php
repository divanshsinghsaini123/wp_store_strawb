<?php
/**
 * Remove ShopBuilder's hardcoded 15px left/right padding on #rtsb-builder-content
 * below 1025px (which shrinks announcement-bar and site-header on Shop/Product/Cart/Checkout),
 * while keeping 12px horizontal breathing room on inner WooCommerce sections.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'wp_head',
	function () {
		if ( ! defined( 'RTSB_VERSION' ) ) {
			return;
		}
		?>
		<style id="strawb-shopbuilder-fullwidth-mobile">
		@media (max-width: 1024px) {
			body.rtsb_theme_hello-elementor #rtsb-builder-content,
			body.rtsb_theme_hello-elementor .rtsb-builder-content {
				padding-left: 0 !important;
				padding-right: 0 !important;
			}
			body.rtsb_theme_hello-elementor #rtsb-builder-content .elementor > section.elementor-top-section {
				padding-left: 12px;
				padding-right: 12px;
			}
		}
		</style>
		<?php
	},
	99
);
