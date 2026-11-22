<?php
/**
 * Order Item Variation Guard.
 *
 * @package RadiusTheme\SB
 */

namespace RadiusTheme\SB\Controllers\Frontend;

use WC_Product;
use WC_Product_Attribute;
use WC_Order_Item_Product;
use RadiusTheme\SB\Traits\SingletonTrait;

// Do not allow directly accessing this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit( 'This script cannot be accessed directly.' );
}

/**
 * Keeps cart variation data off order lines whose product is not a variation.
 *
 * WooCommerce copies a cart item's variation array to order item meta for every
 * product type, but only validates it for variations. Runs for Classic and
 * Block Checkout, before any other line item writer and before the item is saved.
 */
class OrderItemVariationGuard {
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
		add_action( 'woocommerce_checkout_create_order_line_item', [ $this, 'remove_variation_meta' ], PHP_INT_MIN, 3 );
	}

	/**
	 * Remove the meta that set_variation() added from the cart item's variation array.
	 *
	 * Only entries whose key and value both match a variation entry are removed,
	 * so other item meta is untouched. An entry naming a taxonomy attribute of the
	 * product with one of its own terms is kept, as WooCommerce "Order again"
	 * rebuilds those for simple products.
	 *
	 * @param WC_Order_Item_Product $item          Order item, not yet saved.
	 * @param string                $cart_item_key Cart item key.
	 * @param array                 $values        Cart item values.
	 *
	 * @return void
	 */
	public function remove_variation_meta( $item, $cart_item_key, $values ) {
		if ( ! $item instanceof WC_Order_Item_Product || empty( $values['variation'] ) || ! is_array( $values['variation'] ) ) {
			return;
		}

		$product = $values['data'] ?? null;

		if ( $product instanceof WC_Product && $product->is_type( 'variation' ) ) {
			return;
		}

		$own_terms = $product instanceof WC_Product ? $this->product_attribute_terms( $product ) : [];

		foreach ( $values['variation'] as $key => $value ) {
			$meta_key = str_replace( 'attribute_', '', (string) $key );

			if ( isset( $own_terms[ $meta_key ] ) && in_array( $value, $own_terms[ $meta_key ], true ) ) {
				continue;
			}

			$this->remove_meta_entry( $item, $meta_key, $value );
		}
	}

	/**
	 * Term slugs of the product's taxonomy attributes, keyed by the item meta key
	 * set_variation() writes ("Order again" sends it with or without "attribute_").
	 *
	 * @param WC_Product $product Product.
	 *
	 * @return array
	 */
	private function product_attribute_terms( $product ) {
		$terms = [];

		foreach ( $product->get_attributes() as $attribute ) {
			if ( $attribute instanceof WC_Product_Attribute && $attribute->is_taxonomy() ) {
				$terms[ str_replace( 'attribute_', '', wc_variation_attribute_name( $attribute->get_name() ) ) ] = wc_get_product_terms( $product->get_id(), $attribute->get_name(), [ 'fields' => 'slugs' ] );
			}
		}

		return $terms;
	}

	/**
	 * Remove one meta entry by key and exact value, leaving same-key entries with other values.
	 *
	 * WooCommerce 7.7+ provides delete_meta_data_value(). Older versions rebuild the
	 * key's entries without the matching value; the item is unsaved, so no entry has an ID.
	 *
	 * @param WC_Order_Item_Product $item  Order item.
	 * @param string                $key   Meta key.
	 * @param mixed                 $value Meta value to remove.
	 *
	 * @return void
	 */
	private function remove_meta_entry( $item, $key, $value ) {
		if ( method_exists( $item, 'delete_meta_data_value' ) ) {
			$item->delete_meta_data_value( $key, $value );
			return;
		}

		$kept = [];

		$found = false;

		foreach ( $item->get_meta_data() as $meta ) {
			if ( $key !== $meta->key ) {
				continue;
			}

			if ( $value === $meta->value ) {
				$found = true;
			} else {
				$kept[] = $meta->value;
			}
		}

		if ( ! $found ) {
			return;
		}

		$item->delete_meta_data( $key );

		foreach ( $kept as $kept_value ) {
			$item->add_meta_data( $key, $kept_value );
		}
	}
}
