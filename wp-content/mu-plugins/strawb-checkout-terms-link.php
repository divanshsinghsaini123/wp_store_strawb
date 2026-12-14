<?php
/**
 * Prevent WooCommerce from dumping Elementor's header/SVG post_content snapshot
 * into the inline Checkout terms scrollbox; let "terms and conditions" open
 * /terms-of-service/ cleanly in a new tab like "privacy policy".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'woocommerce_checkout_terms_and_conditions',
	function () {
		remove_action( 'woocommerce_checkout_terms_and_conditions', 'wc_terms_and_conditions_page_content', 30 );
	},
	1
);
