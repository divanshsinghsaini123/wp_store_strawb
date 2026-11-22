<?php
/**
 * Template: List Layout 2.
 *
 * @package RadiusTheme\SB
 */

/**
 * Template variables:
 *
 * @var $grid                    string
 * @var $class                   string
 * @var $p_id                    int
 * @var $img_args                array
 * @var $p_link                  string
 * @var $items                   array
 * @var $rating_args             array
 * @var $add_to_cart             string
 * @var $title_tag               string
 * @var $excerpt_limit           string
 * @var $excerpt                 string
 * @var $title_class             string
 * @var $title_link              bool
 * @var $title                   string
 * @var $badge_class             string
 * @var $action_btn_preset       string
 * @var $action_btn_position     string
 * @var $swatch_position         string
 * @var $swatch_type             string
 * @var $has_attributes          bool
 * @var $raw_settings            array
 */

use RadiusTheme\SB\Helpers\Fns;

// Do not allow directly accessing this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit( 'This script cannot be accessed directly.' );
}

global $product;

$classes            = esc_attr( $grid ) . ' ' . esc_attr( $class );
$swatch_title_class = $has_attributes && in_array( 'swatches', $items, true ) && 'title' === $swatch_position ? ' title-with-swatch' : '';
$swatch_price_class = $has_attributes && in_array( 'swatches', $items, true ) && 'price' === $swatch_position ? ' price-with-swatch' : '';
$has_featured_img   = $raw_settings['show_featured_image'] ? 'show-feature-img' : 'hide-feature-img';
?>

<div <?php wc_product_class( $classes, $product ); ?> data-id="<?php echo absint( $p_id ); ?>">
	<?php
	/**
	 * Before product items hook.
	 */
	do_action( 'rtsb/before/shop/product/item' );
	?>

	<div class="rtsb-list-item <?php echo esc_attr( $has_featured_img ); ?>">
		<div class="rtsb-product-img">
			<?php
			/**
			 * Before product image hook.
			 */
			do_action( 'rtsb/before/shop/product/image' );

			/**
			 * Product image hook.
			 *
			 * @hooked RadiusTheme\SB\Controllers\Hooks\ActionHooks::render_image 10
			 */
			do_action( 'rtsb/shop/product/image', $img_args, $raw_settings );

			/**
			 * Sale Badge.
			 */
			if ( ! empty( $p_sale ) ) {
				?>
				<div class="rtsb-promotion">
					<?php
					Fns::get_badge_html( $p_sale, $badge_class );
					?>
				</div>
				<?php
			}

			/**
			 * After product image hook.
			 */
			do_action( 'rtsb/after/shop/product/image', $raw_settings );
			?>
		</div><!-- .rtsb-product-img -->

		<div class="rtsb-product-content">
			<?php
			/**
			 * Before product content hook.
			 */
			do_action( 'rtsb/before/shop/product/content' );

			/**
			 * Product Categories.
			 */
			if ( in_array( 'categories', $items, true ) ) {
				?>
				<div class="rtsb-product-category">
					<?php
					Fns::get_categories_list( $p_id, 'rtsb-category-text' );
					?>
				</div>
				<?php
			}
			/**
			 * Product Brands.
			 */
			if ( in_array( 'brands', $items, true ) ) {
				?>
				<div class="rtsb-brand-category">
					<?php
					Fns::get_brands_list( $p_id );
					?>
				</div>
				<?php
			}

			/**
			 * Product Swatches.
			 */
			if ( in_array( 'swatches', $items, true ) ) {
				Fns::get_product_swatches( $swatch_type );
			}
			?>

			<div class="product-title-with-price">
				<?php
				/**
				 * Before product title hook.
				 */
				do_action( 'rtsb/before/shop/product/title' );

				/**
				 * Product Title.
				 */
				if ( in_array( 'title', $items, true ) ) {
					?>
					<div class="rtsb-product-title-wrapper">
						<<?php Fns::print_validated_html_tag( $title_tag ); ?> class="<?php echo esc_attr( $title_class ); ?>">
							<?php
							if ( $title_link ) {
								?>
									<a class="woocommerce-LoopProduct-link" href="<?php echo esc_url( $p_link ); ?>"><?php Fns::print_html( $title ); ?></a>
									<?php
							} else {
								Fns::print_html( $title );
							}
							?>
						</<?php Fns::print_validated_html_tag( $title_tag ); ?>>
					</div>
					<?php
				}

				/**
				 * After product title hook.
				 *
				 * Captured and printed after the rating: inside this title + price
				 * row the notes (BOGO, bulk discount, partial pay) sat inline.
				 */
				ob_start();
				do_action( 'rtsb/after/shop/product/title' );
				$after_title_html = trim( (string) ob_get_clean() );

				/**
				 * Product Price.
				 */
				if ( in_array( 'price', $items, true ) ) {
					?>
					<div class="product-price<?php echo esc_attr( $swatch_price_class ); ?>">
						<div class="price-wrapper">
							<?php
							woocommerce_template_single_price();
							?>
						</div>
					</div>
					<?php
				}
				?>
			</div>

			<?php
			// With custom element ordering the content is a grid, so the rating and
			// the notes share one wrapper (one grid row) to stay together.
			$group_rating = '' !== $after_title_html && rtsb()->has_pro() && ! empty( $raw_settings['custom_ordering'] );

			if ( $group_rating ) {
				?>
				<div class="rtsb-rating-with-notes">
				<?php
			}

			/**
			 * Product Rating.
			 */
			if ( in_array( 'rating', $items, true ) ) {
				Fns::get_product_rating_html( $rating_args );
			}

			if ( '' !== $after_title_html ) {
				?>
				<div class="rtsb-product-after-rating">
					<?php
					// Same filter the hooked callbacks already printed through.
					Fns::print_html( $after_title_html, true );
					?>
				</div>
				<?php
			}

			if ( $group_rating ) {
				?>
				</div>
				<?php
			}

			/**
			 * Product Short Description.
			 */
			if ( in_array( 'excerpt', $items, true ) && '' !== trim( $excerpt ) ) {
				?>
				<div class="product-short-description rtsb-text-limit limit-<?php echo esc_attr( $excerpt_limit ); ?>">
					<?php
					Fns::print_html( $excerpt );
					?>
				</div>
				<?php
			}

			/**
			 * Action buttons after content.
			 */
			Fns::print_html( Fns::get_formatted_action_buttons( $items, $add_to_cart, 'preset1', 'after', 'bottom' ) );

			/**
			 * After product content hook.
			 */
			do_action( 'rtsb/after/shop/product/content', $raw_settings );
			?>
		</div><!-- .rtsb-product-content -->
	</div><!-- .rtsb-list-item -->

	<?php
	/**
	 * After product item hook.
	 */
	do_action( 'rtsb/after/shop/product/item' );
	?>
</div><!-- .rtsb-product -->
