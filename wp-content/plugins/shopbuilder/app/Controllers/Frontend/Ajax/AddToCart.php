<?php
/**
 * Add to Cart Ajax Class.
 *
 * @package RadiusTheme\SB
 */

namespace RadiusTheme\SB\Controllers\Frontend\Ajax;

use WC_AJAX;
use RadiusTheme\SB\Helpers\Fns;
use RadiusTheme\SB\Traits\SingletonTrait;

// Do not allow directly accessing this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit( 'This script cannot be accessed directly.' );
}

/**
 * Add to Cart Ajax Class.
 */
class AddToCart {
	/**
	 * Singleton.
	 */
	use SingletonTrait;

	/**
	 * Class Constructor.
	 *
	 * @return void
	 */
	private function __construct() {
		\add_action( 'wp_ajax_rtsb_ajax_add_to_cart', [ $this, 'response' ] );
		\add_action( 'wp_ajax_nopriv_rtsb_ajax_add_to_cart', [ $this, 'response' ] );
	}

	/**
	 * Ajax Response.
	 *
	 * @return void
	 */
	public function response() {
		if ( ! wp_verify_nonce( Fns::get_nonce(), rtsb()->nonceText ) ) {
			wp_send_json_error();
		}

		$product_id        = apply_filters( 'woocommerce_add_to_cart_product_id', ( isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : null ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$quantity          = empty( $_POST['quantity'] ) ? 1 : apply_filters( 'woocommerce_stock_amount', absint( $_POST['quantity'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$variation_id      = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$passed_validation = apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, $quantity );
		$raw_variation     = isset( $_POST['variation'] ) ? wp_unslash( $_POST['variation'] ) : []; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated by Fns::sanitize_cart_variation().
		$variation         = Fns::sanitize_cart_variation( $product_id, $variation_id, $raw_variation );

		if ( $passed_validation && is_wp_error( $variation ) ) {
			wc_add_notice( $variation->get_error_message(), 'error' );
		}

		if ( $passed_validation && ! is_wp_error( $variation ) && WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $variation ) ) {
			do_action( 'woocommerce_ajax_added_to_cart', $product_id );
			WC_AJAX::get_refreshed_fragments();
		} else {
			// Only expose a permalink for a genuine, published WooCommerce product.
			// $product_id is caller-supplied: returning get_permalink() for an
			// arbitrary post leaks internal URLs (e.g. a gift card post whose slug
			// is its code). Non-products and non-published posts get no URL.
			$product     = wc_get_product( $product_id );
			$product_url = '';

			if ( $product && 'publish' === get_post_status( $product->get_id() ) ) {
				$product_url = apply_filters( 'woocommerce_cart_redirect_after_error', get_permalink( $product->get_id() ), $product_id );
			}

			$data = [
				'error'       => true,
				'product_url' => $product_url,
			];

			wp_send_json( $data );
		}

		wp_send_json(
			[
				'error' => true,
				'msg'   => esc_html__( 'WooCommerce not installed', 'shopbuilder' ),
			]
		);
	}
}
