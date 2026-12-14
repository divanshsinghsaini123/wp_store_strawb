<?php
/**
 * Shopify-consistent Add to Cart & Quantity display on Single Product pages:
 * 1. Keep the - [1] + quantity selector visible when stock = 1 (instead of hiding it).
 * 2. Show a disabled - [1] + quantity selector + "Sold out" button for out-of-stock products
 *    and out-of-stock variations instead of leaving blank space.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Check if ShopBuilder's ProductAddToCart already hooked its quantity wrapper.
 */
function strawb_has_rtsb_qty_wrapper() {
	global $wp_filter;
	if ( empty( $wp_filter['woocommerce_before_quantity_input_field'] ) ) {
		return false;
	}
	foreach ( $wp_filter['woocommerce_before_quantity_input_field']->callbacks as $priority => $callbacks ) {
		if ( (int) $priority !== 10 ) {
			continue;
		}
		foreach ( $callbacks as $cb ) {
			$fn = $cb['function'] ?? null;
			if ( is_array( $fn ) && isset( $fn[1] ) && in_array( $fn[1], array( 'quantity_wrapper_start', 'quantity_wrapper_with_inner_border' ), true ) ) {
				return true;
			}
		}
	}
	return false;
}

add_filter(
	'woocommerce_quantity_input_type',
	function ( $type ) {
		if ( function_exists( 'is_product' ) && is_product() && 'hidden' === $type ) {
			return 'number';
		}
		return $type;
	},
	20
);

add_action(
	'woocommerce_before_quantity_input_field',
	function () {
		if ( ! function_exists( 'is_product' ) || ! is_product() || strawb_has_rtsb_qty_wrapper() ) {
			return;
		}
		echo '<!-- Strawb Qty Fallback Start --><div class="rtsb-quantity-box-group rtsb-quantity-box-group-style-2">'
			. '<button type="button" class="rtsb-quantity-btn rtsb-quantity-minus" aria-label="Decrease quantity">'
			. '<i aria-hidden="true" class="rtsb-icon rtsb-icon-minus"></i></button>';
	},
	5
);

add_action(
	'woocommerce_after_quantity_input_field',
	function () {
		if ( ! function_exists( 'is_product' ) || ! is_product() || strawb_has_rtsb_qty_wrapper() ) {
			return;
		}
		echo '<button type="button" class="rtsb-quantity-btn rtsb-quantity-plus" aria-label="Increase quantity">'
			. '<i aria-hidden="true" class="rtsb-icon rtsb-icon-plus"></i></button></div>';
	},
	95
);

/**
 * Render disabled quantity + "Sold out" button markup matching ShopBuilder layout.
 */
function strawb_render_sold_out_controls() {
	?>
	<form class="cart strawb-oos-cart" onsubmit="return false;">
		<div class="quantity">
			<div class="rtsb-quantity-box-group rtsb-quantity-box-group-style-2">
				<button type="button" class="rtsb-quantity-btn rtsb-quantity-minus" disabled aria-disabled="true" aria-label="Decrease quantity">
					<i aria-hidden="true" class="rtsb-icon rtsb-icon-minus"></i>
				</button>
				<label class="screen-reader-text">Product quantity</label>
				<input type="number" class="input-text qty text" value="1" min="1" max="1" disabled readonly aria-label="Product quantity" />
				<button type="button" class="rtsb-quantity-btn rtsb-quantity-plus" disabled aria-disabled="true" aria-label="Increase quantity">
					<i aria-hidden="true" class="rtsb-icon rtsb-icon-plus"></i>
				</button>
			</div>
		</div>
		<button type="button" class="single_add_to_cart_button button alt disabled strawb-sold-out-btn" disabled aria-disabled="true"><?php esc_html_e( 'Sold out', 'woocommerce' ); ?></button>
	</form>
	<?php
}

add_action(
	'woocommerce_simple_add_to_cart',
	function () {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		global $product;
		if ( $product instanceof WC_Product && $product->is_type( 'simple' ) && $product->is_purchasable() && ! $product->is_in_stock() ) {
			strawb_render_sold_out_controls();
		}
	},
	35
);

add_action(
	'woocommerce_after_variations_form',
	function () {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		global $product;
		if ( $product instanceof WC_Product && $product->is_type( 'variable' ) && ! $product->is_in_stock() ) {
			strawb_render_sold_out_controls();
		}
	},
	20
);

add_action(
	'wp_head',
	function () {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		?>
		<style id="strawb-product-qty-and-soldout-css">
		.rtsb-product-add-to-cart .strawb-oos-cart .rtsb-quantity-box-group,
		.rtsb-product-add-to-cart .strawb-oos-cart .rtsb-quantity-btn,
		.rtsb-product-add-to-cart .strawb-oos-cart input.qty {
			opacity: 0.55;
			cursor: not-allowed;
		}
		.rtsb-product-add-to-cart .cart .strawb-sold-out-btn,
		.rtsb-product-add-to-cart .cart .strawb-sold-out-btn:hover,
		.rtsb-product-add-to-cart .cart .strawb-sold-out-btn:focus {
			background-color: #f3f3f3 !important;
			color: #757575 !important;
			border: 1px solid #d9d9d9 !important;
			opacity: 1 !important;
			cursor: not-allowed !important;
			text-transform: none !important;
		}
		</style>
		<?php
	},
	99
);

add_action(
	'wp_footer',
	function () {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		?>
		<script id="strawb-variation-soldout-js">
		(function ($) {
			if (!$) {
				return;
			}
			$(document).on('found_variation', 'form.variations_form', function (e, variation) {
				var $form = $(this);
				var $btn = $form.find('.single_add_to_cart_button');
				if (!$btn.data('strawb-orig-text')) {
					$btn.data('strawb-orig-text', $btn.text());
				}
				if (variation && variation.is_in_stock === false) {
					$btn.addClass('strawb-sold-out-btn').text('Sold out');
				} else {
					$btn.removeClass('strawb-sold-out-btn').text($btn.data('strawb-orig-text'));
				}
			});
			$(document).on('reset_data', 'form.variations_form', function () {
				var $btn = $(this).find('.single_add_to_cart_button');
				if ($btn.data('strawb-orig-text')) {
					$btn.removeClass('strawb-sold-out-btn').text($btn.data('strawb-orig-text'));
				}
			});
		})(window.jQuery);
		</script>
		<?php
	},
	99
);
