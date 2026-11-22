<?php
/**
 * Main ProductDescription class.
 *
 * @package RadiusTheme\SB
 */

namespace RadiusTheme\SB\Elementor\Widgets\Archive;

use RadiusTheme\SB\Abstracts\ElementorWidgetBase;
use RadiusTheme\SB\Elementor\Widgets\Controls\ArchiveCountSettings;
use RadiusTheme\SB\Helpers\BuilderFns;
use RadiusTheme\SB\Helpers\Fns;

// Do not allow directly accessing this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit( 'This script cannot be accessed directly.' );
}


/**
 * Product Description class
 */
class ArchiveResultCount extends ElementorWidgetBase {
	/**
	 * Construct function
	 *
	 * @param array $data default array.
	 * @param mixed $args default arg.
	 */
	public function __construct( $data = [], $args = null ) {
		$this->rtsb_name = esc_html__( 'Result Count', 'shopbuilder' );
		$this->rtsb_base = 'rtsb-archive-result-count';
		parent::__construct( $data, $args );
	}
	/**
	 * Widget Field
	 *
	 * @return array
	 */
	public function widget_fields() {
		return ArchiveCountSettings::widget_fields( $this );
	}

	/**
	 * Render Function
	 *
	 * @return void
	 */
	protected function render() {
		$controllers = $this->get_settings_for_display();

		$this->theme_support();

		$data = [
			'template'    => 'elementor/archive/result-count',
			'controllers' => $controllers,
		];

		if ( BuilderFns::is_builder_preview() ) {
			echo '<div class="rtsb-archive-result-count">';
			$this->preview_result_count();
			echo '</div>';
		} else {
			Fns::load_template( $data['template'], $data );
		}

		$this->theme_support( 'render_reset' );
	}

	/**
	 * Print the result count for the builder preview.
	 *
	 * The preview is a single template post, so the WooCommerce loop props are
	 * empty. Count the products the Products Archive preview lists instead.
	 *
	 * @return void
	 */
	private function preview_result_count() {
		$per_page = apply_filters( 'loop_shop_per_page', wc_get_default_products_per_row() * wc_get_default_product_rows_per_page() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- woocommerce default hooks used.
		$query    = new \WP_Query(
			[
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => false,
			]
		);

		ob_start();
		wc_get_template(
			'loop/result-count.php',
			[
				'total'     => (int) $query->found_posts,
				'per_page'  => (int) $per_page,
				'current'   => 1,
				'orderedby' => '',
			]
		);
		// WooCommerce template output (already escaped); only static number spans are added.
		echo Fns::wrap_result_count_numbers( ob_get_clean() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
