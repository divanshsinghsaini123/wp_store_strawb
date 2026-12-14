<?php
/**
 * Auto-update WooCommerce Cart totals when quantity changes on /cart/.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'wp_footer',
	function () {
		if ( ! function_exists( 'is_cart' ) || ! is_cart() ) {
			return;
		}
		?>
		<script id="strawb-cart-auto-update">
		(function ($) {
			if (!$) {
				return;
			}
			var timer = null;

			function hasDirtyQty() {
				var dirty = false;
				$('.woocommerce-cart-form .cart_item input.qty').each(function () {
					if (String(this.value) !== String(this.defaultValue)) {
						dirty = true;
						return false;
					}
				});
				return dirty;
			}

			function scheduleCartUpdate() {
				clearTimeout(timer);
				timer = setTimeout(function () {
					var $form = $('.woocommerce-cart-form');
					if (!$form.length || $form.hasClass('processing') || !hasDirtyQty()) {
						return;
					}
					var $btn = $form.find(':input[name="update_cart"]');
					if ($btn.length) {
						$btn.prop('disabled', false).trigger('click');
					}
				}, 400);
			}

			$(document).on('change input', '.woocommerce-cart-form .cart_item input.qty', scheduleCartUpdate);
			$(document).on('rtsb_cart_quantity_change', scheduleCartUpdate);
		})(window.jQuery);
		</script>
		<?php
	},
	99
);
