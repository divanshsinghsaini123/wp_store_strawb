<?php
/**
 * Main ProductDescription class.
 *
 * @package RadiusTheme\SB
 */

namespace RadiusTheme\SB\Elementor\Widgets\Controls;

use Elementor\Controls_Manager;
use RadiusTheme\SB\Elementor\Helper\ControlHelper;

// Do not allow directly accessing this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit( 'This script cannot be accessed directly.' );
}

/**
 * Product Description class
 */
class ProductTaxSettings {
	/**
	 * Widget Field
	 *
	 * @param object $widget Widget.
	 *
	 * @return array
	 */
	public static function widget_fields( $widget ) {
		$alignment = ControlHelper::alignment();
		unset( $alignment['justify'] );
		$fields = [
			'meta_content'                   => [
				'mode'  => 'section_start',
				'label' => esc_html__( 'Styles', 'shopbuilder' ),
				'tab'   => 'content',
			],
			'show_label'                     => [
				'label'        => esc_html__( 'Label', 'shopbuilder' ),
				'type'         => 'switch',
				'label_on'     => esc_html__( 'Show', 'shopbuilder' ),
				'label_off'    => esc_html__( 'Hide', 'shopbuilder' ),
				'default'      => 'yes',
				'return_value' => 'yes',
				'separator'    => 'default',
			],
			'align'                          => [
				'mode'      => 'responsive',
				'label'     => esc_html__( 'Alignment', 'shopbuilder' ),
				'type'      => 'choose',
				'options'   => $alignment,
				'selectors' => [
					$widget->selectors['align'] => 'text-align: {{VALUE}};',
				],
			],
			'meta_label_heading'             => [
				'type'            => 'html',
				'raw'             => sprintf(
					'<h3 class="rtsb-elementor-group-heading">%s</h3>',
					esc_html__( 'Label', 'shopbuilder' )
				),
				'content_classes' => 'elementor-panel-heading-title',
				'separator'       => 'before',
				'condition'       => [
					'show_label' => 'yes',
				],
			],
			'label_typo'                     => [
				'mode'      => 'group',
				'type'      => 'typography',
				'selector'  => $widget->selectors['label_typo'],
				'condition' => [
					'show_label' => 'yes',
				],
			],
			'meta_label_color'               => [
				'label'     => esc_html__( 'Label Color', 'shopbuilder' ),
				'type'      => 'color',
				'condition' => [
					'show_label' => 'yes',
				],
				'selectors' => [
					$widget->selectors['meta_label_color'] => 'color: {{VALUE}};',
				],
			],
			'shopbuilder_meta_value_heading' => [
				'type'            => 'html',
				'raw'             => sprintf(
					'<h3 class="rtsb-elementor-group-heading">%s</h3>',
					esc_html__( 'Value', 'shopbuilder' )
				),
				'content_classes' => 'elementor-panel-heading-title',
				'separator'       => 'before',
			],
			'value_typo'                     => [
				'mode'     => 'group',
				'type'     => 'typography',
				'selector' => $widget->selectors['value_typo'],
			],
			'meta_value_color'               => [
				'label'     => esc_html__( 'Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					$widget->selectors['meta_value_color'] => 'color: {{VALUE}};',
				],
			],
			'meta_value_hover_color'         => [
				'label'     => esc_html__( 'Hover Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					$widget->selectors['meta_value_hover_color'] => 'color: {{VALUE}};',
				],
			],
			'sec_general_end'                => [
				'mode' => 'section_end',
			],
		];
		return $fields;
	}

	/**
	 * Tag pill style section, used by the Product Meta and Product Tags widgets.
	 *
	 * @param object $widget Widget.
	 *
	 * @return array
	 */
	public static function tag_pills( $widget ) {
		return self::pill_fields(
			$widget,
			'tag',
			[
				'section'     => esc_html__( 'Tags', 'shopbuilder' ),
				'style'       => esc_html__( 'Tag Style', 'shopbuilder' ),
				'description' => esc_html__( 'Pills show each tag as a rounded chip, without commas.', 'shopbuilder' ),
			]
		);
	}

	/**
	 * Category pill style section, used by the Product Categories widget.
	 *
	 * @param object $widget Widget.
	 *
	 * @return array
	 */
	public static function category_pills( $widget ) {
		return self::pill_fields(
			$widget,
			'cat',
			[
				'section'     => esc_html__( 'Categories', 'shopbuilder' ),
				'style'       => esc_html__( 'Category Style', 'shopbuilder' ),
				'description' => esc_html__( 'Pills show each category as a rounded chip, without separators.', 'shopbuilder' ),
			]
		);
	}

	/**
	 * Pill style section for a term list. Control IDs are "{$key}_display" and
	 * "{$key}_pill_*", styled through the "{$key}_pill", "{$key}_pill_hover" and
	 * "{$key}_pill_gap" selectors.
	 *
	 * @param object $widget Widget.
	 * @param string $key    Control ID prefix: 'tag' or 'cat'.
	 * @param array  $labels Section label, style label and description.
	 *
	 * @return array
	 */
	private static function pill_fields( $widget, $key, $labels ) {
		$condition = [ "{$key}_display" => 'pill' ];
		$pill      = $widget->selectors[ "{$key}_pill" ];
		$hover     = $widget->selectors[ "{$key}_pill_hover" ];

		return [
			"{$key}_pill_section"        => [
				'mode'  => 'section_start',
				'tab'   => 'style',
				'label' => $labels['section'],
			],
			"{$key}_display"             => [
				'label'       => $labels['style'],
				'type'        => 'select',
				'options'     => [
					''     => esc_html__( 'Default', 'shopbuilder' ),
					'pill' => esc_html__( 'Pills', 'shopbuilder' ),
				],
				'description' => $labels['description'],
			],
			"{$key}_pill_typo"           => [
				'mode'      => 'group',
				'type'      => 'typography',
				'label'     => esc_html__( 'Typography', 'shopbuilder' ),
				'selector'  => $pill,
				'condition' => $condition,
			],
			"{$key}_pill_color"          => [
				'label'     => esc_html__( 'Color', 'shopbuilder' ),
				'type'      => 'color',
				'condition' => $condition,
				'selectors' => [
					$pill => 'color: {{VALUE}};',
				],
			],
			"{$key}_pill_bg_color"       => [
				'label'     => esc_html__( 'Background Color', 'shopbuilder' ),
				'type'      => 'color',
				'condition' => $condition,
				'selectors' => [
					$pill => 'background-color: {{VALUE}};',
				],
			],
			"{$key}_pill_hover_color"    => [
				'label'     => esc_html__( 'Hover Color', 'shopbuilder' ),
				'type'      => 'color',
				'condition' => $condition,
				'selectors' => [
					$hover => 'color: {{VALUE}};',
				],
			],
			"{$key}_pill_hover_bg_color" => [
				'label'     => esc_html__( 'Hover Background Color', 'shopbuilder' ),
				'type'      => 'color',
				'condition' => $condition,
				'selectors' => [
					$hover => 'background-color: {{VALUE}};',
				],
			],
			"{$key}_pill_padding"        => [
				'label'      => esc_html__( 'Padding', 'shopbuilder' ),
				'type'       => 'dimensions',
				'mode'       => 'responsive',
				'size_units' => [ 'px', 'em' ],
				'condition'  => $condition,
				'selectors'  => [
					$pill => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			],
			"{$key}_pill_radius"         => [
				'label'      => esc_html__( 'Border Radius', 'shopbuilder' ),
				'type'       => 'slider',
				'size_units' => [ 'px', '%' ],
				'condition'  => $condition,
				'selectors'  => [
					$pill => 'border-radius: {{SIZE}}{{UNIT}};',
				],
			],
			"{$key}_pill_gap"            => [
				'label'      => esc_html__( 'Gap', 'shopbuilder' ),
				'type'       => 'slider',
				'mode'       => 'responsive',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 40,
					],
				],
				'condition'  => $condition,
				'selectors'  => [
					$widget->selectors[ "{$key}_pill_gap" ] => 'gap: {{SIZE}}{{UNIT}};',
				],
			],
			"{$key}_pill_section_end"    => [
				'mode' => 'section_end',
			],
		];
	}
}
