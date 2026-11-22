<?php
/**
 * Main ProductDescription class.
 *
 * @package RadiusTheme\SB
 */

namespace RadiusTheme\SB\Elementor\Widgets\Controls;

use Elementor\Controls_Manager;
use RadiusTheme\SB\Helpers\Fns;
use RadiusTheme\SB\Elementor\Helper\ControlHelper;

// Do not allow directly accessing this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit( 'This script cannot be accessed directly.' );
}

/**
 * Product Description class
 */
class ProductTabsSettings {
	/**
	 * Widget Control Selectors
	 *
	 * @var array
	 */
	private static $selectors = [];

	/**
	 * Widget Field
	 *
	 * @param object $widget Widget.
	 *
	 * @return array
	 */
	public static function widget_fields( $widget ) {
		self::$selectors = $widget->selectors;

		return self::general( $widget ) +
			   self::nav_style( $widget ) +
			   self::tab_content( $widget ) +
			   self::additional_info( $widget ) +
			   ReviewsSettings::widget_fields( $widget );
	}

	/**
	 * Widget Field
	 *
	 * @param object $widget Widget.
	 *
	 * @return array
	 */
	public static function general( $widget ) {
		$fields = [
			'general_section'                   => [
				'mode'  => 'section_start',
				'label' => esc_html__( 'General', 'shopbuilder' ),
			],
			'layout_style'                      => [
				'label'     => esc_html__( 'Layout', 'shopbuilder' ),
				'type'      => 'rtsb-image-selector',
				'options'   => ControlHelper::single_product_tab_layouts(),
				'default'   => 'default',
				'separator' => 'default',
			],
			'description_note'                  => $widget->el_heading( esc_html__( 'Description Tab', 'shopbuilder' ), 'before' ),
			'description'                       => [
				'label'       => esc_html__( 'Description', 'shopbuilder' ),
				'type'        => 'switch',
				'description' => esc_html__( 'Switch on to show description.', 'shopbuilder' ),
				'default'     => 'yes',
			],
			'description_nav_text'              => [
				'label'       => esc_html__( 'Custom Nav Text', 'shopbuilder' ),
				'type'        => 'text',
				'label_block' => true,
				'default'     => esc_html__( 'Description', 'shopbuilder' ),
				'description' => esc_html__( 'Leave empty for default text.', 'shopbuilder' ),
				'condition'   => [
					'description' => 'yes',
				],
			],
			'description_title_text'            => [
				'label'       => esc_html__( 'Custom Title', 'shopbuilder' ),
				'type'        => 'text',
				'default'     => __( 'Description', 'shopbuilder' ),
				'description' => esc_html__( 'Leave empty for hide the title.', 'shopbuilder' ),
				'label_block' => true,
				'condition'   => [
					'description' => 'yes',
				],
			],
			'additional_information_note'       => $widget->el_heading( esc_html__( 'Additional information Tab', 'shopbuilder' ), 'before' ),
			'additional_information'            => [
				'label'       => esc_html__( 'Additional information', 'shopbuilder' ),
				'type'        => 'switch',
				'description' => esc_html__( 'Switch on to show Additional information.', 'shopbuilder' ),
				'default'     => 'yes',
			],
			'additional_information_nav_text'   => [
				'label'       => esc_html__( 'Custom Nav Text', 'shopbuilder' ),
				'type'        => 'text',
				'label_block' => true,
				'default'     => esc_html__( 'Additional information', 'shopbuilder' ),
				'description' => esc_html__( 'Leave empty for default text.', 'shopbuilder' ),
				'condition'   => [
					'additional_information' => 'yes',
				],
			],
			'additional_information_title_text' => [
				'label'       => esc_html__( 'Custom Title', 'shopbuilder' ),
				'type'        => 'text',
				'default'     => __( 'Additional information', 'shopbuilder' ),
				'label_block' => true,
				'description' => esc_html__( 'Leave empty for hide the title.', 'shopbuilder' ),
				'condition'   => [
					'additional_information' => 'yes',
				],
			],
			'reviews_note'                      => $widget->el_heading( esc_html__( 'Reviews Tab', 'shopbuilder' ), 'before' ),
			'reviews'                           => [
				'label'       => esc_html__( 'Reviews', 'shopbuilder' ),
				'type'        => 'switch',
				'description' => esc_html__( 'Switch on to show Reviews.', 'shopbuilder' ),
				'default'     => '',
			],
			'reviews_nav_text'                  => [
				'label'       => esc_html__( 'Custom Nav Text', 'shopbuilder' ),
				'type'        => 'text',
				'label_block' => true,
				'default'     => __( 'Reviews', 'shopbuilder' ),
				'description' => esc_html__( 'Leave empty for default text.', 'shopbuilder' ),
				'condition'   => [
					'reviews' => 'yes',
				],
			],
			'reviews_show_count'                => [
				'label'       => esc_html__( 'Show Review Count?', 'shopbuilder' ),
				'type'        => 'switch',
				'description' => esc_html__( 'Show the number of reviews as a badge after the tab text. Style it in Nav Style › Review Count.', 'shopbuilder' ),
				'condition'   => [
					'reviews' => 'yes',
				],
			],
			// No Option Found for remove title Check: /woocommerce/templates/single-product-reviews.php
			// 'reviews_title_text' => [
			// 'label'     => esc_html__( 'Reviews title text', 'shopbuilder' ),
			// 'type'      => 'text',
			// 'default'   => __( 'Reviews', 'shopbuilder' ),
			// 'label_block'      => true,
			// 'condition' => [
			// 'reviews' => 'yes',
			// ],
			// ],
			// End of the disabled reviews_title_text control.
			'general_section_end'               => [
				'mode' => 'section_end',
			],
		];

		return $fields;
	}

	/**
	 * Widget Field
	 *
	 * @param object $widget Widget.
	 *
	 * @return array
	 */
	public static function nav_style( $widget ) {
		$fields = [
			'nav_style'                     => [
				'mode'      => 'section_start',
				'tab'       => 'style',
				'label'     => esc_html__( 'Nav Style', 'shopbuilder' ),
				'condition' => [
					'layout_style!' => [ 'custom-layout1' ],
				],
			],
			'nav_typography'                => [
				'mode'     => 'group',
				'type'     => 'typography',
				'label'    => esc_html__( 'Typography', 'shopbuilder' ),
				'selector' => $widget->selectors['nav_typography'],
			],
			'nav_position'                  => [
				'label'     => esc_html__( 'Position', 'shopbuilder' ),
				'mode'      => 'responsive',
				'type'      => 'slider',
				'range'     => [
					'px' => [
						'min' => 0,
						'max' => 300,
					],
				],
				'condition' => [
					'layout_style' => [ 'custom-layout2' ],
				],
				'selectors' => [
					$widget->selectors['nav_position'] => 'top: -{{SIZE}}{{UNIT}};',
				],
			],
			'nav_tabs_start'                => [
				'mode' => 'tabs_start',
			],
			// Tab For normal view.
			'nav_normal'                    => [
				'mode'  => 'tab_start',
				'label' => esc_html__( 'Normal', 'shopbuilder' ),
			],
			'nav_color'                     => [
				'label'     => esc_html__( 'Menu color', 'shopbuilder' ),
				'type'      => 'color',
				'separator' => 'default',
				'selectors' => [
					$widget->selectors['nav_color'] => 'color: {{VALUE}}',
				],
			],
			'nav_bg_color'                  => [
				'label'     => esc_html__( 'Background Color', 'shopbuilder' ),
				'type'      => 'color',
				'default'   => '',
				'alpha'     => true,
				'selectors' => [
					$widget->selectors['nav_bg_color'] => 'background: {{VALUE}};',
				],
			],

			'nav_border'                    => [
				'mode'       => 'group',
				'type'       => 'border',
				'selector'   => $widget->selectors['nav_border'],
				'size_units' => [ 'px' ],
			],

			'nav_active_color'              => [
				'label'     => esc_html__( 'Active Menu color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					$widget->selectors['nav_active_color'] => 'color: {{VALUE}}',
				],
			],

			'nav_active_bg_color'           => [
				'label'     => esc_html__( 'Active Background Color', 'shopbuilder' ),
				'type'      => 'color',
				'default'   => '',
				'alpha'     => true,
				'selectors' => [
					$widget->selectors['nav_active_bg_color'] => 'background: {{VALUE}};',
				],
			],

			'nav_active_border_color'       => [
				'label'     => esc_html__( 'Active Border color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					$widget->selectors['nav_active_border_color'] => 'border-color: {{VALUE}}',
				],
			],

			'nav_normal_end'                => [
				'mode' => 'tab_end',
			],
			'nav_hover'                     => [
				'mode'  => 'tab_start',
				'label' => esc_html__( 'Hover', 'shopbuilder' ),
			],
			'nav_hover_color'               => [
				'label'     => esc_html__( 'Menu color', 'shopbuilder' ),
				'type'      => 'color',

				'separator' => 'default',
				'selectors' => [
					$widget->selectors['nav_hover_color'] => 'color: {{VALUE}}',
				],
			],
			'nav_hover_bg_color'            => [
				'label'     => esc_html__( 'Background Color', 'shopbuilder' ),
				'type'      => 'color',
				'default'   => '',

				'selectors' => [
					$widget->selectors['nav_hover_bg_color'] => 'background: {{VALUE}};',
				],
			],
			'nav_active_hover_color'        => [
				'label'     => esc_html__( 'Active Menu color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					$widget->selectors['nav_active_hover_color'] => 'color: {{VALUE}}',
				],
			],
			'nav_active_hover_bg_color'     => [
				'label'     => esc_html__( 'Active Background Color', 'shopbuilder' ),
				'type'      => 'color',
				'default'   => '',

				'selectors' => [
					$widget->selectors['nav_active_hover_bg_color'] => 'background: {{VALUE}};',
				],
			],
			'nav_active_hover_border_color' => [
				'label'     => esc_html__( 'Active Border color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					$widget->selectors['nav_active_hover_border_color'] => 'border-bottom-color: {{VALUE}}',
				],
			],
			'nav_hover_end'                 => [
				'mode' => 'tab_end',
			],
			'nav_tabs_end'                  => [
				'mode' => 'tabs_end',
			],
			'nav_padding'                   => [
				'label'      => esc_html__( 'Padding', 'shopbuilder' ),
				'type'       => 'dimensions',
				'mode'       => 'responsive',
				'size_units' => [ 'px' ],
				'selectors'  => [
					$widget->selectors['nav_padding'] => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			],
			'nav_style_end'                 => [
				'mode' => 'section_end',
			],
		];

		return Fns::insert_controls( 'nav_style_end', $fields, self::tab_bar_fields( $widget ) );
	}

	/**
	 * Tab bar fields: tab gap, active typography, the underline bar and mobile scroll.
	 *
	 * They need the tab bar selectors and the free Product Tabs template. Widgets that
	 * reuse nav_style() with their own selectors (pro's Advanced Product Tabs) keep
	 * the original fields.
	 *
	 * @param object $widget Widget.
	 *
	 * @return array
	 */
	private static function tab_bar_fields( $widget ) {
		if ( ! isset( $widget->selectors['nav_item_gap'], $widget->selectors['nav_active_typography'], $widget->selectors['nav_bar_border_width'], $widget->selectors['nav_bar_border_color'] ) ) {
			return [];
		}

		return [
			'nav_item_gap'          => [
				'label'      => esc_html__( 'Tab Gap', 'shopbuilder' ),
				'type'       => 'slider',
				'mode'       => 'responsive',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 100,
					],
				],
				// `column-gap` covers the mobile scroll row, where the theme forces the tab margins to 0.
				'selectors'  => [
					$widget->selectors['nav_item_gap']['item'] => 'margin-inline-start: 0; margin-inline-end: {{SIZE}}{{UNIT}};',
					$widget->selectors['nav_item_gap']['bar']  => 'column-gap: {{SIZE}}{{UNIT}};',
				],
			],
			'nav_active_typography' => [
				'mode'     => 'group',
				'type'     => 'typography',
				'label'    => esc_html__( 'Active Typography', 'shopbuilder' ),
				'selector' => $widget->selectors['nav_active_typography'],
			],
			// Underline style: the bar sits under the tabs and the theme's own
			// top line and top active marker are turned off.
			'nav_bar_border_width'  => [
				'label'       => esc_html__( 'Tab Bar Line Width', 'shopbuilder' ),
				'description' => esc_html__( 'Draws a full-width line under the tabs and turns off the line and active marker some themes draw on top. Style the active underline with Border and Active Border color.', 'shopbuilder' ),
				'type'        => 'slider',
				'size_units'  => [ 'px' ],
				'range'       => [
					'px' => [
						'min' => 0,
						'max' => 10,
					],
				],
				'selectors'   => [
					$widget->selectors['nav_bar_border_width']['bar']   => 'border-bottom: {{SIZE}}{{UNIT}} solid var(--rtsb-tabs-bar-color, #e5e7eb); overflow: visible;',
					$widget->selectors['nav_bar_border_width']['item']  => 'margin-bottom: calc(-1 * {{SIZE}}{{UNIT}});',
					$widget->selectors['nav_bar_border_width']['theme'] => 'display: none;',
				],
			],
			'nav_bar_border_color'  => [
				'label'     => esc_html__( 'Tab Bar Line Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					$widget->selectors['nav_bar_border_color'] => '--rtsb-tabs-bar-color: {{VALUE}};',
				],
			],
			'nav_mobile_scroll'     => [
				'label'       => esc_html__( 'Scroll Tabs on Mobile', 'shopbuilder' ),
				'description' => esc_html__( 'Keep the tabs in one swipeable row on mobile instead of stacking them.', 'shopbuilder' ),
				'type'        => 'switch',
			],
		] + self::tab_bar_box_fields( $widget ) + self::review_count_fields( $widget );
	}

	/**
	 * Tab bar box fields: the tab list as one box (width, background, border,
	 * radius, padding and the space below it).
	 *
	 * Placed after the Tab Bar Line controls, so a box border wins over the line.
	 *
	 * @param object $widget Widget.
	 *
	 * @return array
	 */
	private static function tab_bar_box_fields( $widget ) {
		if ( ! isset( $widget->selectors['nav_bar_box'] ) ) {
			return [];
		}

		$box = $widget->selectors['nav_bar_box'];

		return [
			'nav_bar_box_heading' => $widget->el_heading( esc_html__( 'Tab Bar Box', 'shopbuilder' ), 'before' ),
			// Flex row: the tabs' theme margins are cleared so Tab Gap spaces them once, and
			// the line and active marker some themes draw are turned off.
			'nav_bar_layout'      => [
				'label'                => esc_html__( 'Tab Bar Width', 'shopbuilder' ),
				'description'          => esc_html__( 'Fit Content wraps the box around the tabs. Stretch Tabs makes the box full width and shares it between the tabs. Both turn off the line and active marker some themes draw.', 'shopbuilder' ),
				'type'                 => 'select',
				'mode'                 => 'responsive',
				'options'              => [
					''        => esc_html__( 'Default', 'shopbuilder' ),
					'fit'     => esc_html__( 'Fit Content', 'shopbuilder' ),
					'stretch' => esc_html__( 'Stretch Tabs', 'shopbuilder' ),
				],
				'selectors_dictionary' => [
					'fit'     => 'display: inline-flex; flex-wrap: wrap; width: auto; max-width: 100%; --rtsb-tab-grow: 0;',
					'stretch' => 'display: flex; flex-wrap: nowrap; width: 100%; --rtsb-tab-grow: 1;',
				],
				'selectors'            => [
					$box['bar']   => '{{VALUE}}',
					$box['item']  => 'flex: var(--rtsb-tab-grow, 0) 1 auto; margin-inline: 0; text-align: center;',
					$box['link']  => 'display: block;',
					$box['theme'] => 'display: none;',
				],
			],
			'nav_bar_bg_color'    => [
				'label'     => esc_html__( 'Background Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					$box['bar'] => 'background-color: {{VALUE}};',
				],
			],
			// Not "nav_bar_border": the group's generated _width/_color IDs would collide
			// with the Tab Bar Line Width/Color controls and Elementor would drop them.
			'nav_bar_box_border'  => [
				'mode'       => 'group',
				'type'       => 'border',
				'label'      => esc_html__( 'Border', 'shopbuilder' ),
				'selector'   => $box['bar'],
				'size_units' => [ 'px' ],
			],
			'nav_bar_radius'      => [
				'label'      => esc_html__( 'Border Radius', 'shopbuilder' ),
				'type'       => 'dimensions',
				'mode'       => 'responsive',
				'size_units' => [ 'px', '%' ],
				'selectors'  => [
					$box['bar'] => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			],
			'nav_bar_padding'     => [
				'label'      => esc_html__( 'Padding', 'shopbuilder' ),
				'type'       => 'dimensions',
				'mode'       => 'responsive',
				'size_units' => [ 'px' ],
				'selectors'  => [
					$box['bar'] => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			],
			// Nav Style › Border Radius only covers the custom layout 2 tabs.
			'nav_item_radius'     => [
				'label'      => esc_html__( 'Tab Border Radius', 'shopbuilder' ),
				'type'       => 'dimensions',
				'mode'       => 'responsive',
				'size_units' => [ 'px', '%' ],
				'selectors'  => [
					$box['item'] => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					$box['link'] => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			],
			'nav_bar_space_below' => [
				'label'      => esc_html__( 'Space Below (px)', 'shopbuilder' ),
				'type'       => 'slider',
				'mode'       => 'responsive',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 100,
					],
				],
				'selectors'  => [
					$box['bar'] => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
			],
		];
	}

	/**
	 * Review count badge fields, shown when "Show Review Count?" is on.
	 *
	 * @param object $widget Widget.
	 *
	 * @return array
	 */
	private static function review_count_fields( $widget ) {
		if ( ! isset( $widget->selectors['nav_count'], $widget->selectors['nav_count_active'] ) ) {
			return [];
		}

		$condition = [
			'reviews'            => 'yes',
			'reviews_show_count' => 'yes',
		];

		return [
			'nav_count_heading'         => $widget->el_heading( esc_html__( 'Review Count', 'shopbuilder' ), 'before', [], $condition ),
			'nav_count_typography'      => [
				'mode'      => 'group',
				'type'      => 'typography',
				'label'     => esc_html__( 'Typography', 'shopbuilder' ),
				'selector'  => $widget->selectors['nav_count'],
				'condition' => $condition,
			],
			'nav_count_color'           => [
				'label'     => esc_html__( 'Color', 'shopbuilder' ),
				'type'      => 'color',
				'condition' => $condition,
				'selectors' => [
					$widget->selectors['nav_count'] => 'color: {{VALUE}};',
				],
			],
			'nav_count_bg_color'        => [
				'label'     => esc_html__( 'Background Color', 'shopbuilder' ),
				'type'      => 'color',
				'condition' => $condition,
				'selectors' => [
					$widget->selectors['nav_count'] => 'background-color: {{VALUE}};',
				],
			],
			'nav_count_active_color'    => [
				'label'     => esc_html__( 'Active Color', 'shopbuilder' ),
				'type'      => 'color',
				'condition' => $condition,
				'selectors' => [
					$widget->selectors['nav_count_active'] => 'color: {{VALUE}};',
				],
			],
			'nav_count_active_bg_color' => [
				'label'     => esc_html__( 'Active Background Color', 'shopbuilder' ),
				'type'      => 'color',
				'condition' => $condition,
				'selectors' => [
					$widget->selectors['nav_count_active'] => 'background-color: {{VALUE}};',
				],
			],
		];
	}


	/**
	 * Widget Field
	 *
	 * @param object $widget Widget.
	 *
	 * @return array
	 */
	public static function tab_content( $widget ) {
		$fields = [
			'tab_content_style' => [
				'mode'  => 'section_start',
				'tab'   => 'style',
				'label' => esc_html__( 'Tab Content', 'shopbuilder' ),
			],
			'content_padding'   => [
				'label'      => esc_html__( 'Padding', 'shopbuilder' ),
				'type'       => 'dimensions',
				'mode'       => 'responsive',
				'separator'  => 'default',
				'size_units' => [ 'px' ],
				'selectors'  => [
					$widget->selectors['content_padding'] => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			],
		];

		$fields += self::content_box_fields( $widget );

		$fields += [
			'show_title'              => [
				'label'     => esc_html__( 'Show title', 'shopbuilder' ),
				'type'      => 'choose',
				'options'   => [
					'block' => [
						'title' => esc_html__( 'Show', 'shopbuilder' ),
						'icon'  => 'eicon-check-circle',
					],
					'none'  => [
						'title' => esc_html__( 'Hide', 'shopbuilder' ),
						'icon'  => 'eicon-editor-close',
					],
				],
				'default'   => 'block',
				'selectors' => [
					$widget->selectors['show_title'] => 'display: {{VALUE}} !important;',
				],
			],
			'tab_title_typography'    => [
				'mode'      => 'group',
				'type'      => 'typography',
				'separator' => 'before',
				'label'     => esc_html__( 'Title Typography', 'shopbuilder' ),
				'condition' => [
					'show_title' => 'block',
				],
				'selector'  => $widget->selectors['tab_title_typography'],
			],
			'tab_title_gap'           => [
				'label'      => esc_html__( 'Title Margin', 'shopbuilder' ),
				'type'       => 'dimensions',
				'mode'       => 'responsive',
				'size_units' => [ 'px' ],
				'condition'  => [
					'show_title' => 'block',
				],
				'selectors'  => [
					$widget->selectors['tab_title_gap'] => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			],
			'tab_content_title_color' => [
				'label'     => esc_html__( 'Title Color', 'shopbuilder' ),
				'type'      => 'color',

				'selectors' => [
					$widget->selectors['tab_content_title_color'] => 'color: {{VALUE}}',
				],
				'condition' => [
					'show_title' => 'block',
				],
			],
			'tab_content_style_end'   => [
				'mode' => 'section_end',
			],
		];

		return $fields;
	}

	/**
	 * Tab content box fields: background, border and radius of each tab panel.
	 *
	 * @param object $widget Widget.
	 *
	 * @return array
	 */
	private static function content_box_fields( $widget ) {
		if ( ! isset( $widget->selectors['content_box'] ) ) {
			return [];
		}

		return [
			'content_bg_color'      => [
				'label'     => esc_html__( 'Background Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					$widget->selectors['content_box'] => 'background-color: {{VALUE}};',
				],
			],
			'content_border'        => [
				'mode'       => 'group',
				'type'       => 'border',
				'label'      => esc_html__( 'Border', 'shopbuilder' ),
				'selector'   => $widget->selectors['content_box'],
				'size_units' => [ 'px' ],
			],
			'content_border_radius' => [
				'label'      => esc_html__( 'Border Radius', 'shopbuilder' ),
				'type'       => 'dimensions',
				'mode'       => 'responsive',
				'size_units' => [ 'px', '%' ],
				'selectors'  => [
					$widget->selectors['content_box'] => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			],
		];
	}

	/**
	 * Widget Field
	 *
	 * @param object $widget Widget.
	 *
	 * @return array
	 */
	public static function additional_info( $widget ) {
		$fields = [
			'additional_info_style'      => [
				'mode'      => 'section_start',
				'tab'       => 'style',
				'label'     => esc_html__( 'Additional info', 'shopbuilder' ),
				'condition' => [
					'additional_information' => 'yes',
				],
			],
			'additional_info_typography' => [
				'mode'     => 'group',
				'type'     => 'typography',
				'label'    => esc_html__( 'Typography', 'shopbuilder' ),
				'selector' => $widget->selectors['additional_info_typography'],
			],
			'attributes_gap'             => [
				'label'      => esc_html__( 'Cell Padding', 'shopbuilder' ),
				'type'       => 'dimensions',
				'mode'       => 'responsive',
				'size_units' => [ 'px' ],
				'selectors'  => [
					$widget->selectors['attributes_gap'] => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
				],
			],
			'additional_info_style_end'  => [
				'mode' => 'section_end',
			],
		];

		return Fns::insert_controls( 'additional_info_style_end', $fields, self::additional_info_fields( $widget ) );
	}

	/**
	 * Additional info table fields: label and value styles, the row border, the
	 * label column width and the table width.
	 *
	 * Only the free Product Tabs widget has their selectors. Widgets that reuse
	 * additional_info() with their own selectors (pro's Advanced Product Tabs) keep
	 * the original fields.
	 *
	 * @param object $widget Widget.
	 *
	 * @return array
	 */
	private static function additional_info_fields( $widget ) {
		$selectors = $widget->selectors;
		if ( ! isset( $selectors['additional_info_table'], $selectors['additional_info_cells'], $selectors['additional_info_label'], $selectors['additional_info_value'] ) ) {
			return [];
		}

		return [
			'additional_info_label_typo'  => [
				'mode'      => 'group',
				'type'      => 'typography',
				'label'     => esc_html__( 'Label Typography', 'shopbuilder' ),
				'selector'  => $selectors['additional_info_label'],
				'separator' => 'before',
			],
			'additional_info_label_color' => [
				'label'     => esc_html__( 'Label Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					$selectors['additional_info_label'] => 'color: {{VALUE}};',
				],
			],
			'additional_info_value_typo'  => [
				'mode'      => 'group',
				'type'      => 'typography',
				'label'     => esc_html__( 'Value Typography', 'shopbuilder' ),
				'selector'  => $selectors['additional_info_value'],
				'separator' => 'before',
			],
			'additional_info_value_color' => [
				'label'     => esc_html__( 'Value Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					$selectors['additional_info_value'] => 'color: {{VALUE}};',
				],
			],
			// Choosing a row border also removes the theme's own table border, so only
			// the cell borders show (e.g. a line under each row).
			'additional_info_row_border'  => [
				'mode'           => 'group',
				'type'           => 'border',
				'selector'       => $selectors['additional_info_cells'],
				'size_units'     => [ 'px' ],
				'separator'      => 'before',
				'fields_options' => [
					'border' => [
						'label'       => esc_html__( 'Row Border', 'shopbuilder' ),
						'description' => esc_html__( 'Replaces the theme\'s table borders. For a line under each row only, set the width to 0 0 1 0.', 'shopbuilder' ),
						'selectors'   => [
							'{{SELECTOR}}' => 'border-style: {{VALUE}};',
							$selectors['additional_info_table'] => 'border: 0;',
						],
					],
				],
			],
			'additional_info_label_width' => [
				'label'      => esc_html__( 'Label Column Width', 'shopbuilder' ),
				'type'       => 'slider',
				'mode'       => 'responsive',
				'size_units' => [ 'px', '%' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 500,
					],
					'%'  => [
						'min' => 0,
						'max' => 100,
					],
				],
				'separator'  => 'before',
				'selectors'  => [
					$selectors['additional_info_label'] => 'width: {{SIZE}}{{UNIT}};',
				],
			],
			'additional_info_table_width' => [
				'label'      => esc_html__( 'Table Max Width', 'shopbuilder' ),
				'type'       => 'slider',
				'size_units' => [ 'px', '%' ],
				'range'      => [
					'px' => [
						'min' => 200,
						'max' => 1600,
					],
					'%'  => [
						'min' => 10,
						'max' => 100,
					],
				],
				'selectors'  => [
					$selectors['additional_info_table'] => 'max-width: {{SIZE}}{{UNIT}};',
				],
			],
		];
	}
}
