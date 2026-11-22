<?php
/**
 * Main ProductDescription class.
 *
 * @package RadiusTheme\SB
 */

namespace RadiusTheme\SB\Elementor\Widgets\Single;

use RadiusTheme\SB\Helpers\Fns;
use RadiusTheme\SB\Abstracts\ElementorWidgetBase;
use RadiusTheme\SB\Elementor\Widgets\Controls\TextStyleSettings;

// Do not allow directly accessing this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit( 'This script cannot be accessed directly.' );
}

/**
 * Product Description class
 */
class ProductDescription extends ElementorWidgetBase {
	/**
	 * Construct function
	 *
	 * @param array $data default array.
	 * @param mixed $args default arg.
	 */
	public function __construct( $data = [], $args = null ) {
		$this->rtsb_name = esc_html__( 'Product Description', 'shopbuilder' );
		$this->rtsb_base = 'rtsb-product-description';
		parent::__construct( $data, $args );
	}
	/**
	 * Widget Field
	 *
	 * @return array
	 */
	public function widget_fields() {
		return TextStyleSettings::widget_fields( $this ) + $this->list_fields();
	}

	/**
	 * Lists inside the description: dash markers, color and item spacing.
	 * No defaults, so saved widgets keep the theme's list style.
	 *
	 * @return array
	 */
	private function list_fields() {
		$selectors = $this->selectors;

		if ( empty( $selectors['list_item'] ) ) {
			return [];
		}

		return [
			'list_style_section'     => [
				'mode'  => 'section_start',
				'tab'   => 'style',
				'label' => esc_html__( 'List', 'shopbuilder' ),
			],
			'list_dash_marker'       => [
				'label'       => esc_html__( 'Dash Markers', 'shopbuilder' ),
				'type'        => 'switch',
				'description' => esc_html__( 'Replaces the bullets with a short line before each item.', 'shopbuilder' ),
				'selectors'   => [
					$selectors['list']        => 'list-style: none; margin-left: 0; margin-right: 0; padding: 0;',
					$selectors['list_item']   => 'display: flex; align-items: center; gap: 14px;',
					$selectors['list_marker'] => 'content: ""; flex: 0 0 auto; width: 16px; height: 1px; background: currentColor;',
				],
			],
			'list_color'             => [
				'label'     => esc_html__( 'Item Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					$selectors['list_item'] => 'color: {{VALUE}};',
				],
			],
			'list_item_spacing'      => [
				'label'      => esc_html__( 'Item Spacing (px)', 'shopbuilder' ),
				'type'       => 'slider',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 30,
					],
				],
				'selectors'  => [
					$selectors['list_item'] => 'padding-top: {{SIZE}}{{UNIT}}; padding-bottom: {{SIZE}}{{UNIT}};',
				],
			],
			'list_style_section_end' => [
				'mode' => 'section_end',
			],
		];
	}
	/**
	 * Set Widget Keyword.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return [ 'Content' ] + parent::get_keywords();
	}
	/**
	 * Render Function
	 *
	 * @return void
	 */
	protected function render() {
		global $post, $product;
		$_post       = $post;
		$controllers = $this->get_settings_for_display();
		$this->theme_support();
		if ( $this->is_builder_mode() ) {
			// Overriding Global.
			$post = get_post( Fns::get_prepared_product_id() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		}
		$data = [
			'template'    => 'elementor/single-product/product-description',
			'controllers' => $controllers,
		];
		Fns::load_template( $data['template'], $data );
		$this->theme_support( 'render_reset' );
		$post = $_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	}
}
