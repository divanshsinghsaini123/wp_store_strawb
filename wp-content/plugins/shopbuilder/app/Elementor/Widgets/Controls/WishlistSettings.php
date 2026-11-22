<?php
/**
 *  WishlistSettings class.
 *
 * @package RadiusTheme\SB
 */

namespace RadiusTheme\SB\Elementor\Widgets\Controls;

use RadiusTheme\SB\Elementor\Helper\ControlHelper;
use RadiusTheme\SB\Elementor\Helper\WishlistDesign;

// Do not allow directly accessing this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit( 'This script cannot be accessed directly.' );
}

/**
 * Wishlist Table widget controls.
 *
 * Existing control IDs are kept so saved widgets keep their values; new
 * section controls have no defaults, so they emit no CSS until set.
 */
class WishlistSettings {
	/**
	 * Widget Field
	 *
	 * @param object $widget object.
	 * @return array
	 */
	public static function settings_field( $widget ) {
		$table = TableSettings::table_settings( $widget );

		// Re-emit the Table Items text-decoration with !important so it beats the framework
		// link reset ( .rtsb-elementor-container a { text-decoration:none !important } ) and the
		// per-module shields, making it apply to the Add to Cart, Buy Now and Partial Payment buttons.
		$table['table_item_typo']['fields_options'] = [
			'text_decoration' => [
				'selectors' => [
					$widget->selectors['table_item_text_decoration'] => 'text-decoration: {{VALUE}} !important;',
				],
			],
		];

		$table['table_heading_cell_padding']['label'] = esc_html__( 'Cell Padding', 'shopbuilder' );

		$fields = self::content_section( $widget );

		// Table.
		$fields['table_section_start']        = $table['table_section_start'];
		$fields['table_border']               = $table['table_border'];
		$fields['table_heading_cell_padding'] = $table['table_heading_cell_padding'];
		$fields                              += self::column_width( $widget );
		$fields                              += self::table_extras( $widget );

		foreach ( [ 'table_items_label', 'table_item_typo', 'table_item_align', 'table_item_color', 'table_item_bg_color' ] as $key ) {
			$fields[ $key ] = $table[ $key ];
		}

		$fields['table_items_label']['raw'] = sprintf( '<h3 class="rtsb-elementor-group-heading">%s</h3>', esc_html__( 'All Cells', 'shopbuilder' ) );
		$fields['table_heading_end']        = $table['table_heading_end'];

		// Table Header (existing control IDs, now in their own section).
		$fields['wl_header_section_start'] = $widget->start_section( esc_html__( 'Table Header', 'shopbuilder' ), 'style' );

		foreach ( [ 'table_header_typo', 'table_header_align', 'table_header_color', 'table_header_bg_color' ] as $key ) {
			$fields[ $key ] = $table[ $key ];
		}

		$fields += self::header_extras( $widget );

		$fields['wl_header_section_end'] = $widget->end_section();

		return $fields
			+ self::product_section( $widget )
			+ self::price_section( $widget )
			+ self::stock_section( $widget )
			+ self::button_section( $widget )
			+ self::remove_section( $widget )
			+ self::desc_toggle_section( $widget )
			+ self::empty_section( $widget );
	}

	/**
	 * Content: design marker and where to manage the visible fields.
	 *
	 * @param object $widget Widget.
	 *
	 * @return array
	 */
	private static function content_section( $widget ) {
		$fields = [
			'wl_content_section_start' => $widget->start_section( esc_html__( 'Wishlist Table', 'shopbuilder' ), 'content' ),
			// Saved only on widgets added after this design shipped (see WishlistDesign).
			WishlistDesign::SETTING    => [
				'type'         => 'hidden',
				'default'      => '',
				'prefix_class' => WishlistDesign::CLASS_PREFIX,
			],
			'wl_fields_note'           => [
				'type'            => 'html',
				'raw'             => sprintf(
					/* translators: %s: settings page link */
					esc_html__( 'The table columns and their order are managed in %s.', 'shopbuilder' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=rtsb-settings' ) ) . '" target="_blank">' . esc_html__( 'ShopBuilder → Settings → Modules → Wishlist → Page', 'shopbuilder' ) . '</a>'
				),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			],
			'wl_content_section_end'   => $widget->end_section(),
		];

		return $fields;
	}

	/**
	 * Column width (single control for header and body cells).
	 *
	 * @param object $widget Widget.
	 *
	 * @return array
	 */
	private static function column_width( $widget ) {
		// An HTML table column shares its width between header ( thead th ) and body ( tbody td )
		// cells, so one min-width control governs the whole column.
		return [
			'column_width' => [
				'label'     => esc_html__( 'Column Width', 'shopbuilder' ),
				'type'      => 'slider',
				'separator' => 'default',
				'range'     => [
					'px' => [
						'min' => 200,
						'max' => 500,
					],
				],
				'selectors' => [
					$widget->selectors['column_width'] => 'min-width: {{SIZE}}{{UNIT}};',
				],
			],
		];
	}

	/**
	 * Table background, outer border, radius, rows.
	 *
	 * @param object $widget Widget.
	 *
	 * @return array
	 */
	private static function table_extras( $widget ) {
		$s = $widget->selectors;

		return [
			'table_bg_color'          => [
				'label'     => esc_html__( 'Table Background', 'shopbuilder' ),
				'type'      => 'color',
				'separator' => 'before',
				'selectors' => [ $s['table_bg_color'] => 'background-color: {{VALUE}};' ],
			],
			'table_outer_border'      => [
				'mode'     => 'group',
				'type'     => 'border',
				'label'    => esc_html__( 'Outer Border', 'shopbuilder' ),
				'selector' => $s['table_outer_border'],
			],
			'table_radius'            => [
				'label'      => esc_html__( 'Border Radius', 'shopbuilder' ),
				'type'       => 'dimensions',
				'mode'       => 'responsive',
				'size_units' => [ 'px', '%' ],
				'selectors'  => [ $s['table_radius'] => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; overflow: hidden;' ],
			],
			'table_row_bg'            => [
				'label'     => esc_html__( 'Row Background', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [ $s['table_row_bg'] => 'background-color: {{VALUE}} !important;' ],
			],
			'table_row_hover_bg'      => [
				'label'     => esc_html__( 'Row Hover Background', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [ $s['table_row_hover_bg'] => 'background-color: {{VALUE}} !important;' ],
			],
			'table_row_divider_width' => [
				'label'      => esc_html__( 'Row Divider Width', 'shopbuilder' ),
				'type'       => 'slider',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 10,
					],
				],
				'selectors'  => [ $s['table_row_divider'] => 'border-bottom-width: {{SIZE}}{{UNIT}}; border-bottom-style: solid;' ],
			],
			'table_row_divider_color' => [
				'label'     => esc_html__( 'Row Divider Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [ $s['table_row_divider'] => 'border-bottom-color: {{VALUE}};' ],
			],
		];
	}

	/**
	 * Header padding and border.
	 *
	 * @param object $widget Widget.
	 *
	 * @return array
	 */
	private static function header_extras( $widget ) {
		return [
			'table_header_padding' => [
				'label'      => esc_html__( 'Padding', 'shopbuilder' ),
				'type'       => 'dimensions',
				'mode'       => 'responsive',
				'size_units' => [ 'px', 'em', '%' ],
				'separator'  => 'before',
				'selectors'  => [ $widget->selectors['table_header_padding'] => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			],
			'table_header_border'  => [
				'mode'     => 'group',
				'type'     => 'border',
				'label'    => esc_html__( 'Border', 'shopbuilder' ),
				'selector' => $widget->selectors['table_header_border'],
			],
		];
	}

	/**
	 * Product: image and title.
	 *
	 * @param object $widget Widget.
	 *
	 * @return array
	 */
	private static function product_section( $widget ) {
		$s      = $widget->selectors;
		$fields = self::builder(
			'wl_product_title',
			esc_html__( 'Product', 'shopbuilder' ),
			$widget,
			[
				'typography'  => $s['product_title'],
				'color'       => [ $s['product_title'] => 'color: {{VALUE}} !important;' ],
				'hover_color' => [ $s['product_title_hover'] => 'color: {{VALUE}} !important;' ],
			],
			[ 'alignment', 'bg_color', 'hover_bg_color', 'border_note', 'border', 'border_hover_color', 'spacing_note', 'padding', 'margin' ]
		);

		$image = [
			'wl_product_align'        => [
				'label'                => esc_html__( 'Alignment', 'shopbuilder' ),
				'type'                 => 'choose',
				'mode'                 => 'responsive',
				'options'              => array_intersect_key( ControlHelper::alignment(), array_flip( [ 'left', 'center', 'right' ] ) ),
				'selectors_dictionary' => [
					'left'   => 'text-align: left !important; justify-content: flex-start;',
					'center' => 'text-align: center !important; justify-content: center;',
					'right'  => 'text-align: right !important; justify-content: flex-end;',
				],
				'selectors'            => [
					$s['product_align']      => '{{VALUE}}',
					$s['product_align_flex'] => '{{VALUE}}',
				],
			],
			'wl_product_image_note'   => $widget->el_heading( esc_html__( 'Image', 'shopbuilder' ), 'before' ),
			'wl_product_image_width'  => [
				'label'      => esc_html__( 'Width', 'shopbuilder' ),
				'type'       => 'slider',
				'mode'       => 'responsive',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 20,
						'max' => 300,
					],
				],
				'selectors'  => [ $s['product_image'] => 'width: {{SIZE}}{{UNIT}}; max-width: none;' ],
			],
			'wl_product_image_height' => [
				'label'      => esc_html__( 'Height', 'shopbuilder' ),
				'type'       => 'slider',
				'mode'       => 'responsive',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 20,
						'max' => 300,
					],
				],
				'selectors'  => [ $s['product_image'] => 'height: {{SIZE}}{{UNIT}}; object-fit: cover;' ],
			],
			'wl_product_image_radius' => [
				'label'      => esc_html__( 'Border Radius', 'shopbuilder' ),
				'type'       => 'dimensions',
				'size_units' => [ 'px', '%' ],
				'selectors'  => [ $s['product_image'] => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			],
			'wl_product_image_gap'    => [
				'label'      => esc_html__( 'Space Between Image & Title', 'shopbuilder' ),
				'type'       => 'slider',
				'mode'       => 'responsive',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 60,
					],
				],
				'selectors'  => [
					$s['product_image_gap']        => 'gap: {{SIZE}}{{UNIT}};',
					$s['product_image_gap_legacy'] => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
			],
			'wl_product_title_note'   => $widget->el_heading( esc_html__( 'Title', 'shopbuilder' ), 'before' ),
		];

		return self::after( 'wl_product_title_style_section', $fields, $image );
	}

	/**
	 * Price: regular and sale.
	 *
	 * @param object $widget Widget.
	 *
	 * @return array
	 */
	private static function price_section( $widget ) {
		$s = $widget->selectors;

		return [
			'wl_price_section_start' => $widget->start_section( esc_html__( 'Price', 'shopbuilder' ), 'style' ),
			'wl_price_typo'          => [
				'mode'     => 'group',
				'type'     => 'typography',
				'label'    => esc_html__( 'Regular Price Typography', 'shopbuilder' ),
				'selector' => $s['price'],
			],
			'wl_price_color'         => [
				'label'     => esc_html__( 'Regular Price Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [ $s['price'] => 'color: {{VALUE}};' ],
			],
			'wl_price_sale_typo'     => [
				'mode'      => 'group',
				'type'      => 'typography',
				'label'     => esc_html__( 'Sale Price Typography', 'shopbuilder' ),
				'separator' => 'before',
				'selector'  => $s['price_sale'],
			],
			'wl_price_sale_color'    => [
				'label'     => esc_html__( 'Sale Price Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [ $s['price_sale'] => 'color: {{VALUE}};' ],
			],
			'wl_price_spacing'       => [
				'label'      => esc_html__( 'Space Between Prices', 'shopbuilder' ),
				'type'       => 'slider',
				'mode'       => 'responsive',
				'separator'  => 'before',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 40,
					],
				],
				'selectors'  => [ $s['price_spacing'] => 'margin-inline-end: {{SIZE}}{{UNIT}};' ],
			],
			'wl_price_section_end'   => $widget->end_section(),
		];
	}

	/**
	 * Stock status badge, with colors per stock state.
	 *
	 * @param object $widget Widget.
	 *
	 * @return array
	 */
	private static function stock_section( $widget ) {
		$s      = $widget->selectors;
		$fields = self::builder(
			'wl_stock',
			esc_html__( 'Stock Status', 'shopbuilder' ),
			$widget,
			[
				'typography' => $s['stock'],
				'color'      => [ $s['stock'] => 'color: {{VALUE}};' ],
				'bg_color'   => [ $s['stock'] => 'background-color: {{VALUE}};' ],
				'border'     => $s['stock'],
				'padding'    => [ $s['stock'] => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			],
			[ 'alignment', 'color_tabs', 'color_tab', 'color_tab_end', 'hover_color_tab', 'hover_color', 'hover_bg_color', 'hover_color_tab_end', 'color_tabs_end', 'border_hover_color', 'margin' ]
		);

		$states = [];

		foreach (
			[
				'in'        => [ esc_html__( 'In Stock', 'shopbuilder' ), $s['stock_in'] ],
				'out'       => [ esc_html__( 'Out of Stock', 'shopbuilder' ), $s['stock_out'] ],
				'backorder' => [ esc_html__( 'On Backorder', 'shopbuilder' ), $s['stock_backorder'] ],
			] as $key => $state
		) {
			$states[ 'wl_stock_' . $key . '_note' ]  = $widget->el_heading( $state[0], 'before' );
			$states[ 'wl_stock_' . $key . '_color' ] = [
				'label'     => esc_html__( 'Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [ $state[1] => 'color: {{VALUE}};' ],
			];
			$states[ 'wl_stock_' . $key . '_bg' ]    = [
				'label'     => esc_html__( 'Background Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [ $state[1] => 'background-color: {{VALUE}};' ],
			];
		}

		$states['wl_stock_radius'] = [
			'label'      => esc_html__( 'Border Radius', 'shopbuilder' ),
			'type'       => 'dimensions',
			'size_units' => [ 'px', '%' ],
			'separator'  => 'before',
			'selectors'  => [ $s['stock'] => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		];

		return self::after( 'wl_stock_padding', $fields, $states );
	}

	/**
	 * Add to Cart button (this table's link only).
	 *
	 * @param object $widget Widget.
	 *
	 * @return array
	 */
	private static function button_section( $widget ) {
		$fields = ButtonSettings::style_settings( $widget );

		$fields['button_section_start']['label'] = esc_html__( 'Add to Cart Button', 'shopbuilder' );

		// New to this widget: a default would add CSS to widgets saved before it existed.
		unset( $fields['button_border_radius']['default'] );

		return $fields;
	}

	/**
	 * Remove button.
	 *
	 * @param object $widget Widget.
	 *
	 * @return array
	 */
	private static function remove_section( $widget ) {
		$s      = $widget->selectors;
		$fields = self::builder(
			'wl_remove',
			esc_html__( 'Remove Button', 'shopbuilder' ),
			$widget,
			[
				'color'          => [ $s['remove'] => 'color: {{VALUE}} !important;' ],
				'bg_color'       => [ $s['remove'] => 'background-color: {{VALUE}};' ],
				'hover_color'    => [ $s['remove_hover'] => 'color: {{VALUE}} !important;' ],
				'hover_bg_color' => [ $s['remove_hover'] => 'background-color: {{VALUE}};' ],
				'border'         => $s['remove'],
			],
			[ 'typo_note', 'typography', 'alignment', 'border_hover_color', 'spacing_note', 'padding', 'margin' ]
		);

		$size = [
			'wl_remove_icon_size'   => [
				'label'      => esc_html__( 'Icon Size', 'shopbuilder' ),
				'type'       => 'slider',
				'mode'       => 'responsive',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 8,
						'max' => 40,
					],
				],
				'selectors'  => [ $s['remove_icon'] => 'font-size: {{SIZE}}{{UNIT}};' ],
			],
			'wl_remove_button_size' => [
				'label'      => esc_html__( 'Button Size', 'shopbuilder' ),
				'type'       => 'slider',
				'mode'       => 'responsive',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 16,
						'max' => 80,
					],
				],
				'selectors'  => [ $s['remove'] => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; display: inline-flex; align-items: center; justify-content: center;' ],
			],
			'wl_remove_radius'      => [
				'label'      => esc_html__( 'Border Radius', 'shopbuilder' ),
				'type'       => 'dimensions',
				'size_units' => [ 'px', '%' ],
				'selectors'  => [ $s['remove'] => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			],
		];

		return self::after( 'wl_remove_style_section', $fields, $size );
	}

	/**
	 * Description Read More button.
	 *
	 * No defaults: the design lives in _wishlist.scss, so saved widgets keep it without new CSS.
	 *
	 * @param object $widget Widget.
	 *
	 * @return array
	 */
	private static function desc_toggle_section( $widget ) {
		$s      = $widget->selectors;
		$fields = self::builder(
			'wl_desc_toggle',
			esc_html__( 'Read More Button', 'shopbuilder' ),
			$widget,
			[
				'typography'         => $s['desc_toggle'],
				'color'              => [ $s['desc_toggle'] => '--rtsb-wl-more-color: {{VALUE}};' ],
				'bg_color'           => [ $s['desc_toggle'] => '--rtsb-wl-more-bg: {{VALUE}};' ],
				'hover_color'        => [ $s['desc_toggle'] => '--rtsb-wl-more-hover-color: {{VALUE}};' ],
				'hover_bg_color'     => [ $s['desc_toggle'] => '--rtsb-wl-more-hover-bg: {{VALUE}};' ],
				'border'             => $s['desc_toggle'],
				'border_hover_color' => [ $s['desc_toggle_hover'] => 'border-color: {{VALUE}};' ],
				'padding'            => [ $s['desc_toggle'] => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
				'margin'             => [ $s['desc_toggle'] => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			],
			[ 'alignment' ]
		);

		$radius = [
			'wl_desc_toggle_radius' => [
				'label'      => esc_html__( 'Border Radius', 'shopbuilder' ),
				'type'       => 'dimensions',
				'size_units' => [ 'px', '%' ],
				'selectors'  => [ $s['desc_toggle'] => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			],
		];

		return self::after( 'wl_desc_toggle_border_hover_color', $fields, $radius );
	}

	/**
	 * Empty wishlist message.
	 *
	 * @param object $widget Widget.
	 *
	 * @return array
	 */
	private static function empty_section( $widget ) {
		$s = $widget->selectors;

		return self::builder(
			'wl_empty',
			esc_html__( 'Empty Wishlist', 'shopbuilder' ),
			$widget,
			[
				'typography' => $s['empty'],
				'alignment'  => [ $s['empty'] => 'text-align: {{VALUE}} !important;' ],
				'color'      => [ $s['empty'] => 'color: {{VALUE}} !important;' ],
				'bg_color'   => [ $s['empty'] => 'background-color: {{VALUE}} !important;' ],
				'padding'    => [ $s['empty'] => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			],
			[ 'color_tabs', 'color_tab', 'color_tab_end', 'hover_color_tab', 'hover_color', 'hover_bg_color', 'hover_color_tab_end', 'color_tabs_end', 'border_note', 'border', 'border_hover_color', 'margin' ]
		);
	}

	/**
	 * A section from ControlHelper::general_elementor_style() without the unused controls.
	 *
	 * @param string $id        Section id prefix.
	 * @param string $title     Section title.
	 * @param object $widget    Widget.
	 * @param array  $selectors Selectors per control.
	 * @param array  $unset     Control suffixes to drop.
	 *
	 * @return array
	 */
	private static function builder( $id, $title, $widget, $selectors, $unset ) {
		$fields = ControlHelper::general_elementor_style( $id, $title, $widget, [], $selectors );

		foreach ( $unset as $suffix ) {
			unset( $fields[ $id . '_' . $suffix ], $fields[ 'rtsb_el_' . $id . '_' . $suffix ] );
		}

		return $fields;
	}

	/**
	 * Inserts controls after a key.
	 *
	 * @param string $key    Existing key.
	 * @param array  $fields Fields.
	 * @param array  $insert Controls to insert.
	 *
	 * @return array
	 */
	private static function after( $key, $fields, $insert ) {
		$position = array_search( $key, array_keys( $fields ), true );

		if ( false === $position ) {
			return $fields + $insert;
		}

		return array_slice( $fields, 0, $position + 1, true ) + $insert + array_slice( $fields, $position + 1, null, true );
	}
}
