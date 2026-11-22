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
class AddInfoSettings {
	/**
	 * Widget Field
	 *
	 * @param object $widget Widget instance.
	 *
	 * @return array
	 */
	public static function widget_fields( $widget ) {
		$alignment = ControlHelper::alignment();
		unset( $alignment['justify'] );
		$fields = [
			'general_section'     => [
				'mode'  => 'section_start',
				'label' => esc_html__( 'General Section', 'shopbuilder' ),
				'tab'   => 'content',
			],
			'show_title'          => [
				'label'       => esc_html__( 'Show Title?', 'shopbuilder' ),
				'type'        => 'switch',
				'description' => esc_html__( 'Switch on to show Title.', 'shopbuilder' ),
				'default'     => 'yes',
				'separator'   => 'default',
			],
			'general_section_end' => [
				'mode' => 'section_end',
			],
			'style_section'       => [
				'mode'      => 'section_start',
				'label'     => esc_html__( 'Heading Style', 'shopbuilder' ),
				'tab'       => 'style',
				'condition' => [
					'show_title' => 'yes',
				],
			],
			'heading_typography'  => [
				'mode'     => 'group',
				'type'     => 'typography',
				'label'    => esc_html__( 'Typography', 'shopbuilder' ),
				'selector' => $widget->selectors['heading_typography'],
			],
			'heading_color'       => [
				'label'     => esc_html__( 'Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					$widget->selectors['heading_color'] => 'color: {{VALUE}}',
				],
			],
			'heading_margin'      => [
				'mode'       => 'responsive',
				'label'      => esc_html__( 'Margin', 'shopbuilder' ),
				'type'       => 'dimensions',
				'size_units' => [ 'px', '%', 'em' ],
				'default'    => [
					'top'      => '0',
					'right'    => '0',
					'bottom'   => '20',
					'left'     => '0',
					'unit'     => 'px',
					'isLinked' => false,
				],
				'selectors'  => [
					$widget->selectors['heading_margin'] => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			],
			'style_section_end'   => [
				'mode' => 'section_end',
			],
			'content_section'     => [
				'mode'  => 'section_start',
				'label' => esc_html__( 'Content', 'shopbuilder' ),
				'tab'   => 'style',
			],
			'content_typography'  => [
				'mode'     => 'group',
				'type'     => 'typography',
				'label'    => esc_html__( 'Typography', 'shopbuilder' ),
				'selector' => $widget->selectors['content_typography'],
			],
			'content_color'       => [
				'label'     => esc_html__( 'Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					$widget->selectors['content_color'] => 'color: {{VALUE}}',
				],
			],
			'content_border'      => [
				'mode'           => 'group',
				'type'           => 'border',
				'selector'       => $widget->selectors['content_border'],
				'size_units'     => [ 'px' ],
				'fields_options' => [
					'border' => [
						'default' => 'solid',
					],
					'width'  => [
						'default' => [
							'top'      => '1',
							'right'    => '1',
							'bottom'   => '1',
							'left'     => '1',
							'unit'     => 'px',
							'isLinked' => true,
						],
					],
					'color'  => [
						'default' => '#e5e7eb',
					],
				],
			],
			'content_padding'     => [
				'mode'       => 'responsive',
				'label'      => esc_html__( 'Padding', 'shopbuilder' ),
				'type'       => 'dimensions',
				'size_units' => [ 'px', '%', 'em' ],
				'default'    => [
					'top'      => '12',
					'right'    => '18',
					'bottom'   => '12',
					'left'     => '18',
					'unit'     => 'px',
					'isLinked' => false,
				],
				'selectors'  => [
					$widget->selectors['content_padding'] => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			],
			'content_section_end' => [
				'mode' => 'section_end',
			],
		];

		return Fns::insert_controls( 'content_section_end', $fields, self::cell_fields( $widget ) );
	}

	/**
	 * Separate label / value styling, label column width, cell background and the
	 * table border. No defaults: saved widgets keep the theme's table look.
	 *
	 * @param object $widget Widget object.
	 *
	 * @return array
	 */
	private static function cell_fields( $widget ) {
		$selectors = $widget->selectors;

		if ( empty( $selectors['label_cell'] ) ) {
			return [];
		}

		return [
			'label_cell_heading' => [
				'type'            => 'html',
				'raw'             => sprintf(
					'<h3 class="rtsb-elementor-group-heading">%s</h3>',
					esc_html__( 'Label & Value', 'shopbuilder' )
				),
				'content_classes' => 'elementor-panel-heading-title',
				'separator'       => 'before',
			],
			'label_typography'   => [
				'mode'     => 'group',
				'type'     => 'typography',
				'label'    => esc_html__( 'Label Typography', 'shopbuilder' ),
				'selector' => $selectors['label_cell'],
			],
			'label_color'        => [
				'label'     => esc_html__( 'Label Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					$selectors['label_cell'] => 'color: {{VALUE}};',
				],
			],
			'label_width'        => [
				'mode'       => 'responsive',
				'label'      => esc_html__( 'Label Column Width', 'shopbuilder' ),
				'type'       => 'slider',
				'size_units' => [ '%', 'px' ],
				'range'      => [
					'%'  => [
						'min' => 10,
						'max' => 80,
					],
					'px' => [
						'min' => 40,
						'max' => 400,
					],
				],
				'selectors'  => [
					$selectors['label_cell'] => 'width: {{SIZE}}{{UNIT}};',
				],
			],
			'value_typography'   => [
				'mode'     => 'group',
				'type'     => 'typography',
				'label'    => esc_html__( 'Value Typography', 'shopbuilder' ),
				'selector' => $selectors['value_cell'],
			],
			'value_color'        => [
				'label'     => esc_html__( 'Value Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					$selectors['value_cell'] => 'color: {{VALUE}};',
				],
			],
			'cell_bg_color'      => [
				'label'       => esc_html__( 'Cell Background', 'shopbuilder' ),
				'type'        => 'color',
				'description' => esc_html__( 'Also replaces the theme\'s striped rows.', 'shopbuilder' ),
				'separator'   => 'before',
				'selectors'   => [
					$selectors['cell_background'] => 'background: {{VALUE}};',
				],
			],
			'table_border'       => [
				'mode'     => 'group',
				'type'     => 'border',
				'label'    => esc_html__( 'Table Border', 'shopbuilder' ),
				'selector' => $selectors['table_border'],
			],
		];
	}
}
